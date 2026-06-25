<?php
//积分赛匹配挑战
class Model_User_FightPve extends Model_User_Base {
    /**
     * @var int
     */
    private $period;

    /** @var Model_Redis_Season $redis */
    private $redis;

    public function __construct(){
        parent::__construct();
        $this->period = tt_monday_date_format();
        /** @var Model_Redis_Season $redis */
        $this->redis = Redis('FightPve');
    }
    //PVE玩家状态0=待匹配对手
    const PVE_STATE_WAIT_MATCH = 0;
    //PVE玩家状态1=匹配到 等待刷新或确认发起挑战
    const PVE_STATE_MATCHED = 1;
    //PVE玩家状态 2=今日次数已满,可重置
    const PVE_STATE_DAY_NUM_LIMIT = 2;
    //PVE玩家状态 3=今日次数已满,不可重置
    const PVE_STATE_DAY_NUM_TOP = 3;

    //普通匹配类型
    const MATCH_TYPE_COMMON = 0;
    //匹配低战力
    const MATCH_TYPE_LOWER = 1;
    //匹配高战力
    const MATCH_TYPE_HIGHER = 2;

    //单匹配
    const PVE_TYPE_SINGLE = 0;
    //一键匹配
    const PVE_TYPE_ONEKEY  = 1;

    //PVE每日奖励:参与奖励
    const PVE_DAILY_REWARD_TYPE_JOIN = 1;
    //胜利奖励
    const PVE_DAILY_REWARD_TYPE_WIN = 2;
    //连胜奖励
    const PVE_DAILY_REWARD_TYPE_STREAK_WIN = 3;

    //一键匹配最大人数
    const ONE_KEY_MATCH_MAX = 5;

    const DAY_EXPIRE_SECONDS = 86400 * 3;
    const PERIOD_EXPIRE_SECONDS = 86400 * 10;

    //积分挑战赛消耗(1=刷新对手 2=购买挑战次数)
    const PVE_FRESH_COST =1;
    const PVE_BUY_TIMES_COST =2;


    /**
     * 积分赛首页
     * 积分赛阵容使用单独阵容
     */
    public function index(){
        $nowTime = tt_time();
        $newLineupInfo = array();
        //玩家阵容信息
            $lineupType = Model_User_Lineup::LINEUP_TYPE_PVE;
            $lineupId =  M('User_Lineup')->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_PVE);
            if(empty($lineupId)){
                $lineupInfo = M("User_Lineup")->copyLineup(Model_User_Lineup::LINEUP_TYPE_SEASON, Model_User_Lineup::LINEUP_TYPE_PVE);
                if(empty($lineupInfo['lineup_info']['id'])){
                    E(Constant_Status::DATA_EXCEPTION);
                }

                //获取复制阵容格式化数据(返回给前端用)
                $newLineupInfo = M("User_Lineup")->getFormatCopyLineData($lineupInfo);
                $lineupId = $lineupInfo['lineup_info']['id'];
                $isFull = 1;
                for ($_pos = 1; $_pos <= Model_User_Lineup::STARTERS_MAX_POS; $_pos++) {
                    if (empty($lineupInfo['lineup_cards'][$_pos]['cards_id'])){
                        $isFull = 0;
                        break;
                    }
                }
                //主力必须都布阵后才能加入战力分组
                if($isFull && !empty($lineupInfo['lineup_info']['ability'])){
                    M("User_Lineup")->updatePlayerAbilityRange($this->serverId, $this->uid, 0, $lineupInfo['lineup_info']['ability'], Model_User_Lineup::LINEUP_TYPE_PVE);
                }
            }
            $matchTypes = array(self::PVE_TYPE_SINGLE , self::PVE_TYPE_ONEKEY);
            $playerMaxAbility = M('User_Lineup')->getPlayerMaxAbility();
            $paramId = Constant_Param::SOLID_PARAMETER_PVE_MATCH_PARAM;


        $confParam = Static_Data::getParam($paramId, true);
        if(!$confParam || empty($confParam['day_max_num']) || empty($confParam['match_wait_sec']) || empty($confParam['points'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        $pointsConfig = $confParam['points'];
        //单日最大匹配次数
        $dayMaxMatchTimes = $confParam['day_max_num'];
        //匹配等待秒数
        $matchWaitSec = $confParam['match_wait_sec'];

        $today = date("Ymd");
        $todayTime = strtotime(date("Ymd"));
        //本周当前总积分  || 最近匹配dayId || 今日已挑战次数  || 购买挑战次数 || 今日积分
        $periodPoints = $lastMatchDay = 0;
        $playerPeriod = $this->redis->getPlayerPvePeriod($this->uid, $this->period);
        $playerPveDay = $matchedList = array();
        if($playerPeriod && isset($playerPeriod['last_day'])){
            //当前总积分
            $periodPoints = $playerPeriod['points'];
            //今日匹配 || 昨日匹配
            if($playerPeriod['last_day'] == $today){
                $playerPveDay = $this->redis->getPlayerPveDay($this->uid, $today);
            }else if($playerPeriod['last_day'] == date("Ymd" , $nowTime - 86400)){
                $playerPveDay = $this->redis->getPlayerPveDay($this->uid, $playerPeriod['last_day']);
                //昨天有效匹配(已经匹配到 && 尚未结束 && 没有过期)
                $leftType = -1;
                foreach ($matchTypes as $type){
                    $playerPveDayMatchType = $this->redis->getPlayerPveDayMatch($this->uid, $playerPeriod['last_day'], $type);
                    if($playerPveDayMatchType && empty($playerPveDayMatchType['finish_time']) && $playerPveDayMatchType['match_time'] && $nowTime < $playerPveDayMatchType['match_time'] + $matchWaitSec){
                        $leftType = $type;
                        break;
                    }
                }
                if($leftType < 0){
                    //昨天都结束了
                    $playerPveDay = array();
                }else{
                    //昨日的有效匹配 , 如果发起挑战 , 按今天num计算
                    $playerPveDay['num'] = $playerPveDay['reset_times'] = $playerPveDay['points'] = 0;
                }
            }
            if($playerPveDay){
                foreach ($matchTypes as $type){
                    $playerPveDayMatch = $this->redis->getPlayerPveDayMatch($this->uid, $playerPveDay['day'], $type);
                    //已匹配未过期
                    if(empty($playerPveDayMatch['finish_time']) && !empty($playerPveDayMatch['match_uid']) && $playerPveDayMatch['match_time'] && $nowTime < $playerPveDayMatch['match_time'] + $matchWaitSec){
                        $matchUids = json_decode($playerPveDayMatch['match_uid'], true);
                        $playerLineup = Redis('Lineup')->getLineupInfo($lineupId, array('ability'));
                        foreach ($matchUids as $index => $matchUidStr){
                            list($matchUid , $freshTimes) = explode(':', $matchUidStr);
                            $matchPlayer = M('User_Fight')->showPlayerInfo($matchUid, $lineupType);
                            //胜利获得积分（对方战力 - 我战力）
                            list($winAddPoints, $matchAddPoints) = $this->getWinAddPoints($playerLineup['ability'], $matchPlayer['ability'], $pointsConfig);
                            $matchPlayer['win_add_points'] = $winAddPoints;
                            //胜利获得挑战币
                            $matchPlayer['win_add_challenge'] = intval($matchPlayer['win_add_points'] / 10);
                           //下次刷新花费
                            $matchPlayer['fresh_cost'] = $this->getPveMatchFreshCost($freshTimes);
                            $matchedList[$type]['list'][] = $matchPlayer;
                        }
                        //剩余秒数
                        $matchedList[$type]['left_seconds'] = ($playerPveDayMatch['match_time'] + $matchWaitSec) - $nowTime;
                    }
                }
            }
        }
        //TODO::资源
        $playerResource = Redis('Resource')->getById($this->uid, array('challenge'));
        $playerPveToday = $this->redis->getPlayerPveDay($this->uid, $today, array('num', 'win' ,'streak_win','max_streak_win','buy_times','points', 'ad_times'));
        $buyTimes = (int)$playerPveToday['buy_times'];
        //看广告增加的次数
        $adTimes = (int)$playerPveToday['ad_times'];
        $dayPoints = (int)$playerPveToday['points'];
        $num = (int)$playerPveToday['num'];
        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('vip'));
        $playerVip = (int)$playerInfo['vip'];

        $maxBuyInfo = Static_Data::getPveBuyTimesMaxCost($playerVip);
        $maxBuyTimes = !empty($maxBuyInfo['times'])?$maxBuyInfo['times']:0;
        //更新积分赛玩家最后查看时间
        Redis("Player")->setPlayerCheckTime($this->uid, 'pve', $nowTime, $this->playerExpireTime);
        //更新红点
        $playerFlagInfo = M('User_Flag')->getPlayerFlag($this->uid, ['pve']);
        if(empty($playerFlagInfo['pve']['day']) && empty($playerFlagInfo['pve']['points']) && !empty($playerFlagInfo['pve']['flag'])){
            $unWatchNum = M('User_Ad')->unWatchNum(Model_User_Ad::AD_PVE_TYPE);
            $playerFlagInfo['pve']['flag'] = $unWatchNum;
            M("User_Flag")->triggerSetFlag($playerFlagInfo);
        }
        $buyTimesCost = Static_Data::getPveMatchCost(self::PVE_BUY_TIMES_COST, $buyTimes + 1);
        $result = array(
            //本周总积分
            'period_points'=>$periodPoints,
            //下一档位所需积分
            'next_points'=>$this->getNextPoints($periodPoints),
            //今日总积分
            'day_points'=>$dayPoints,
            //已挑战次数
            "num"=>$num,
            //剩余挑战次数(今日总次数 - 已挑战次数)
            'left_num'=>(($buyTimes + 1 + $adTimes) * $dayMaxMatchTimes) - $num,
            //今日最大次数(包含重置次数)
            'player_day_max_num'=> ($buyTimes +1)*  $dayMaxMatchTimes,
            'day_max_num'=>$dayMaxMatchTimes,
            //购买挑战次数消耗
            'buyed_times'=>$buyTimes,
            'max_buy_times'=>$maxBuyTimes,
            'buy_times_cost'=>!empty($buyTimesCost['cost'])?$buyTimesCost['cost']:array(),
            //周日23点截止匹配
            'can_match' =>(date("N") == 7 && date("G") >= 23) ?0:1,
            //用户最大战力值
            'player_max_ability'=> $playerMaxAbility,
            'matched_list'=>$matchedList,
            //挑战币
            'challenge'=>(int)$playerResource['challenge'],
            //阵容id
            'lineup_id'=>$lineupId,
            'win'=>!empty($playerPveToday['win'])?$playerPveToday['win']:0,
            'streak_win'=>!empty($playerPveToday['streak_win'])?$playerPveToday['streak_win']:0,
            'max_streak_win'=>!empty($playerPveToday['max_streak_win'])?$playerPveToday['max_streak_win']:0,
            'new_lineup_info' => $newLineupInfo,
        );
        return $result;
    }

    /**
     * TODO::玩法区分
     * 胜利获得积分(对方战力 - 我战力)
     */
    public function getWinAddPoints($myAbility, $otherAbility, $pointsConfig){
        $addPoints = $matchAddPoints = 0;
        $basic = $pointsConfig['ratio_1'] + intval($myAbility / $pointsConfig['ratio_2']);
        $abilityDiff = $otherAbility - $myAbility;
        //赢战力高于我
        if($abilityDiff > 0){
            //向上取整
            $addPoints = ceil($basic * (1 + $abilityDiff * $pointsConfig['high_ratio']));
            //最大战力/2
            if($addPoints > ($myAbility /2)){
                $addPoints = intval($myAbility /2);
            }
        }else if($abilityDiff == 0){
            //赢战力等于我
            $addPoints = $basic + $pointsConfig['equal'];
        }else{
            //赢战力低于我 =基础分 by 王云飞20231017
            $addPoints = $basic;//ceil($basic * (1 - abs($abilityDiff) * $pointsConfig['low_ratio']));
            //临界值
            if($addPoints < $pointsConfig['win_l_limit']){
                $addPoints = $pointsConfig['win_l_limit'];
            }
        }

        $matchAddPoints = -$addPoints;
        $absDiffAbility = abs($abilityDiff);
        //启动战力保护
        if(!empty($pointsConfig['protect_diff_ability']) && $absDiffAbility >= $pointsConfig['protect_diff_ability']){
            $matchAddPoints = 0;
        }
        return array($addPoints, $matchAddPoints);
    }

    /**
     * 刷新对手资源消耗
     * 超过最大次数按最大次数收费
     * @param $type
     * @param $currTimes
     * @return mixed
     * @throws Exception
     */
    public function getPveMatchFreshCost($currTimes){
        $costInfo = Static_Data::getPveMatchCost(self::PVE_FRESH_COST, $currTimes +1);
        if(empty($costInfo['cost'])){
            $costInfo = Static_Data::getPveFreshMaxCost();
        }
        if(empty($costInfo['cost'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        return $costInfo['cost'];
    }

    /**
     * 匹配PVE对手
     * 自己不能被匹配
     * 单日内不能多次匹配同一个玩家
     * 只有首次匹配 或者 有效期内的刷新对手 Num +1
     *  @param int $type:0=单匹配 1=一键匹配
     * @return array|bool|int
     * @throws Exception
     */
    public function matchPlayer($type) {
        $this->addLock();
        if($type != 0 && $type != 1) {
            E(Constant_Status::PARAM_ERROR);
        }

        $lineupType = Model_User_Lineup::LINEUP_TYPE_PVE;
        $paramId = Constant_Param::SOLID_PARAMETER_PVE_MATCH_PARAM;
        //周日23点截止匹配
        if(date("N") == 7 && date("G") >= 23){
            E(Constant_Status::PEV_MATCH_PERIOD_FINISH);
        }

        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_PVE)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $nowTime = tt_time();
        $confParam = Static_Data::getParam($paramId, true);
        if(!$confParam || empty($confParam['day_max_num']) || empty($confParam['match_wait_sec'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        //TODO::双倍活动
        //$this->activityParam($paramData);
        //单日最大匹配次数
        $dayMaxMatchTimes = $confParam['day_max_num'];
        //匹配最大等待时间
        $maxMatchSeconds = $confParam['match_wait_sec'];

        //玩家联赛阵容检测
        $lineupId = M('User_Lineup')->getLineupIdByType($this->uid, $lineupType);
        //没有联赛阵容
        if (empty($lineupId)){
            E(Constant_Status::SEASON_NOT_JOIN);
        }
        $today = date("Ymd");
        $playerDayPveMatch = $this->redis->getPlayerPveDayMatch($this->uid, $today, $type);
        //已匹配 && 未过期
        if($playerDayPveMatch && !$playerDayPveMatch['finish_time'] && !empty($playerDayPveMatch['match_uid']) && $playerDayPveMatch['match_time'] && $nowTime < ($playerDayPveMatch['match_time'] + $maxMatchSeconds)){
            E(Constant_Status::PVE_MATCH_NOT_FINISH);
        }

        //玩家今日匹配详情
        $playerDayPve = $this->redis->getPlayerPveDay($this->uid, $today);
        if(empty($playerDayPve)){
            $streakWinReward = array();
            $playerDayPve = array(
                "player_id"=>$this->uid,
                "day"=>$today,
                "period"=>$this->period,
                "num"=>0,
                "points"=>0,
                "buy_times"=>0,
                "ad_times"=>0,
                "streak_win"=>0,
                "win"=>0,
                "reward_join_times"=>0,
                "reward_win_times"=>0,
                "max_streak_win"=>0,
                "reward_streak_win"=>json_encode($streakWinReward),
                "create_time"=>$nowTime,
                "update_time"=>0,
            );
            $this->redis->setPlayerPveDay($this->uid, $today, $playerDayPve, self::DAY_EXPIRE_SECONDS);
        }
        $num = $buyTimes = $adTimes = 0;
        if($playerDayPve){
            $num = $playerDayPve['num'];
            $buyTimes = $playerDayPve['buy_times'];
            //广告奖励次数
            $adTimes = !empty($playerDayPve['ad_times']) ? $playerDayPve['ad_times'] * $dayMaxMatchTimes : 0;
        }
        //剩余挑战次数(今日总次数 - 已挑战次数)
        $leftNum = (($buyTimes + 1) * $dayMaxMatchTimes)+ $adTimes - $num ;
        //普通积分赛今日挑战次数已达上限
        if($leftNum <= 0){
            E(Constant_Status::PEV_MATCH_NUM_LIMIT);
        }
        //单匹配：匹配三个玩家(三选一挑战)
        if($type == 0){
            $matchNum = 1;
            $autoMatchNum = 3;
        }else{
            //一键匹配剩余次数
            if($leftNum >= self::ONE_KEY_MATCH_MAX){
                $autoMatchNum = self::ONE_KEY_MATCH_MAX;
            }else{
                $autoMatchNum = $leftNum;
            }
            $matchNum = $autoMatchNum;
        }
        //今日已匹配列表
        $dayReplaceList = $this->redis->getPveDayAgainstList($this->uid, $today);
        $pevMatchPlayerIds = $this->searchMatchPlayer($autoMatchNum, $dayReplaceList, $lineupId,$confParam['match_all_server']);
        //匹配玩家数量不等于匹配次数
        if(count($pevMatchPlayerIds) != $autoMatchNum) {
            E(Constant_Status::PEV_MATCH_FAIL);
        }

        //修改匹配玩家权重
        $matchUids = array();
        foreach ($pevMatchPlayerIds as $pevMatchPlayerId) {
            //匹配权重修改
            $matchWeightScore = isset($dayReplaceList[$pevMatchPlayerId])?$dayReplaceList[$pevMatchPlayerId]:0;
            if(!$matchWeightScore){
                $newScore = 99998;
            }else{
                $newScore = $matchWeightScore - 1;
            }
            $this->redis->addPveDayAgainstList($this->uid, $today, $pevMatchPlayerId, $newScore,self::DAY_EXPIRE_SECONDS);
            //刷新次数 = 0
            $matchUids[] = tt_create_rkey(array($pevMatchPlayerId, 0));
        }
        if(empty($playerDayPveMatch)){
            $playerDayPveMatch = array(
                "player_id"=>$this->uid,
                'day'=>$today,
                'type'=>$type,
                'period'=>$this->period,
                'extra'=>'',
                'create_time'=>$nowTime,
            );
        }
        $playerDayPveMatch['match_uid'] = json_encode($matchUids);
        $playerDayPveMatch['match_time'] = $nowTime;
        $playerDayPveMatch['finish_time'] = 0;
        $this->redis->setPlayerPveDayMatch($this->uid, $today, $type, $playerDayPveMatch , self::DAY_EXPIRE_SECONDS);

        //更新最近匹配天数Id
        $playerPeriod = $this->redis->getPlayerPvePeriod($this->uid, $this->period);
        if($playerPeriod){
            $playerPeriod['last_day'] = $today;
        }else{
            $playerPeriod = array(
                'player_id'=>$this->uid,
                'period'=>$this->period,
                'points'=>0,
                'last_day'=> $today,
                'win'=>0,
                'lose'=>0,
                'create_time'=>$nowTime,
                'update_time'=>0,
                'rank'=>0,
                'reward_time'=>0,
            );

        }
        $this->redis->setPlayerPvePeriod($this->uid, $this->period, $playerPeriod, self::PERIOD_EXPIRE_SECONDS);

        $result = array(
            'pve_num'=>$matchNum,
            'auto_match_num'=>$autoMatchNum,
            'day_max_num'=>$dayMaxMatchTimes,
        );
        return $result;
    }

    /**
     * 匹配玩家
     * @param $autoMatchNum
     * @param $dayReplaceList
     * @param $lineupId
     * @param array $filterUids
     * @return array
     * @throws Exception
     */
    public function searchMatchPlayer($autoMatchNum, $dayReplaceList, $lineupId, $matchAllServer, $filterUids = array()){
        $lineup = Redis('Lineup')->getLineupInfo($lineupId, array('ability', 'max_ability'));
        if(empty($lineup['ability'])){
            E(Constant_Status::LINEUP_NOT_FULL);
        }
        $playerMaxAbility = M('User_Lineup')->getPlayerMaxAbility();
        $lineupType = Model_User_Lineup::LINEUP_TYPE_PVE;
        //用户当前卡牌的最大战力值
        if($playerMaxAbility < $lineup['ability']){
            $playerMaxAbility = $lineup['ability'];
        }
        if(empty($playerMaxAbility)){
            E(Constant_Status::LINEUP_NOT_FULL);
        }
        //过滤玩家id
        if($filterUids){
            foreach ($filterUids as $filterUid){
                if(isset($dayReplaceList[$filterUid])){
                    unset($dayReplaceList[$filterUid]);
                }
            }
        }

        $matchServerIds = array();
        $serverMinAbility = $serverMaxAbility = 0;
        //是否全服匹配
        if(!$matchAllServer){
            $matchServerIds[$this->serverId] = $this->serverId;
            $boundary = Redis('Lineup')->getPlayerAbilityBoundary($this->serverId, $lineupType);
            $serverMinAbility = (int)$boundary['min'];
            $serverMaxAbility= (int)$boundary['max'];
        }else{
            $openServerList = Static_Data::getOpenServerList();
            foreach ($openServerList as $openServer){
                $matchServerIds[$openServer['id']] = $openServer['id'];
                $serverBoundary = Redis('Lineup')->getPlayerAbilityBoundary($openServer['id'], $lineupType);
                if(!$serverMinAbility || $serverBoundary['min'] < $serverMinAbility){
                    $serverMinAbility = $serverBoundary['min'];
                }
                if(!$serverMaxAbility || $serverBoundary['max'] > $serverMaxAbility){
                    $serverMaxAbility = $serverBoundary['max'];
                }
            }
        }

        //一次性找完所需数量，不循环了
        $pevMatchPlayerIds = array();
        // 新手玩家（领球队3天内）优先匹配战力比玩家低的其他战力,如无再往上匹配
        list($isNewComer) = M('User_Player')->checkNewComer(3);
        if($isNewComer){
            foreach (array(self::MATCH_TYPE_LOWER , self::MATCH_TYPE_HIGHER) as $matchType){
                $this->getMatchPlayerId($matchServerIds, $serverMinAbility, $serverMaxAbility, $autoMatchNum, $playerMaxAbility , $dayReplaceList,  $pevMatchPlayerIds,$matchType,  $filterUids);
                if(count($pevMatchPlayerIds) >= $autoMatchNum){
                    break;
                }
            }
        }else{
            $this->getMatchPlayerId($matchServerIds, $serverMinAbility, $serverMaxAbility, $autoMatchNum, $playerMaxAbility , $dayReplaceList,$pevMatchPlayerIds, self::MATCH_TYPE_COMMON, $filterUids);
        }
        $pevMatchPlayerIds = array_unique($pevMatchPlayerIds);

        //未匹配过的玩家查找完毕,开始找已经匹配过的玩家
        if(count($pevMatchPlayerIds) < $autoMatchNum){
            //今日匹配被置换的人
            foreach ($pevMatchPlayerIds as $matchedUid){
                //去除已匹配玩家
                if(isset($dayReplaceList[$matchedUid])){
                    unset($dayReplaceList[$matchedUid]);
                }
            }
            if($dayReplaceList){
                foreach ($dayReplaceList as $matchedUid =>$matchWeight){
                    $matchedPlayer = $playerInfo = Redis('Player')->getPlayerById($matchedUid, array('server_id'));
                    //不在可以匹配的服务器列表
                    if(!isset($matchServerIds[$matchedPlayer['server_id']])){
                        unset($dayReplaceList[$matchedUid]);
                    }
                }
                $leftNum = $autoMatchNum-count($pevMatchPlayerIds);
                for ($j = 1; $j <= $leftNum; $j++){
                    $matchPlayerId = tt_random_by_weight($dayReplaceList);
                    if($matchPlayerId > 0){
                        $pevMatchPlayerIds[] = $matchPlayerId;
                        unset($dayReplaceList[$matchPlayerId]);
                    }
                }
            }
        }
        //匹配失败
        if(count($pevMatchPlayerIds) < $autoMatchNum){
            E(Constant_Status::PEV_MATCH_FAIL);
        }
        return $pevMatchPlayerIds;
    }

    /**
     * 刷新对手
     * @param $type
     * @param $userCode
     * @return array
     * @throws Exception
     */
    public function fresh($type, $userCode){
        $this->addLock();
        if($type != 0 && $type != 1){
            E(Constant_Status::PARAM_ERROR);
        }
        $lineupType = Model_User_Lineup::LINEUP_TYPE_PVE;
        $paramId = Constant_Param::SOLID_PARAMETER_PVE_MATCH_PARAM;
        $playerPeriod = $this->redis->getPlayerPvePeriod($this->uid, $this->period);
        if(empty($playerPeriod['last_day'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        $today = date("Ymd");
        $yesterDay = date("Ymd", $nowTime - 86400);
        //只能是今天或者昨天
        if($playerPeriod['last_day'] != $today && $playerPeriod['last_day'] != $yesterDay){
            E(Constant_Status::PARAM_ERROR);
        }
        //看最后一次匹配数据
        $playerDayPveMatch = $this->redis->getPlayerPveDayMatch($this->uid, $playerPeriod['last_day'], $type);
        if(empty($playerDayPveMatch['match_uid'])){
            E(Constant_Status::PARAM_ERROR);
        }
        if(!empty($playerDayPveMatch['finish_time'])){
            E(Constant_Status::PEV_MATCH_FINISH);
        }
        $confParam = Static_Data::getParam($paramId, true);
        if(!$confParam || empty($confParam['match_wait_sec'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        //匹配最大等待时间
        $maxMatchSeconds = $confParam['match_wait_sec'];
        $nowTime = tt_time();
        //已匹配 && 未过期
        $isAble = 0;
        if($playerDayPveMatch['match_time'] && $nowTime < ($playerDayPveMatch['match_time'] + $maxMatchSeconds)){
            $isAble =1;
        }
        if(!$isAble){
            E(Constant_Status::PEV_MATCH_FINISH);
        }
        $matchUids = json_decode($playerDayPveMatch['match_uid'], true);
        if(empty($matchUids)){
            E(Constant_Status::PARAM_ERROR);
        }

        $playerId = Redis('Player')->getPlayerIdByCode($userCode);
        if(empty($playerId) || $playerId == $this->uid){
            E(Constant_Status::PARAM_ERROR);
        }
        $matchIndex = -1;
        $matchFreshTimes = -1;
        //过滤当前已匹配玩家
        $filterUids = array();
        foreach ($matchUids as $uidIndex => $matchUidStr){
            list($matchUid , $freshTimes) = explode(':', $matchUidStr);
            $filterUids[] = $matchUid;
            if($matchIndex < 0 && $matchUid == $playerId){
                $matchIndex = $uidIndex;
                $matchFreshTimes = $freshTimes;
            }
        }
        if($matchIndex < 0 ){
            E(Constant_Status::PARAM_ERROR);
        }

        $nextCost = $this->getPveMatchFreshCost($matchFreshTimes);
        $newMatchTimes = $matchFreshTimes + 1;
        //刷新玩家
        $lineupId = M('User_Lineup')->getLineupIdByType($this->uid, $lineupType);
        //没有联赛阵容
        if (empty($lineupId)){
            E(Constant_Status::SEASON_NOT_JOIN);
        }
        if($type == self::PVE_TYPE_ONEKEY){
            $autoMatchNum = 1;
            $newMatchUids = $matchUids;
        }else{
            //单匹配
            $autoMatchNum = 3;
            $newMatchUids = array();
        }
        //已匹配玩家列表
        $dayReplaceList = $this->redis->getPveDayAgainstList($this->uid, $playerPeriod['last_day']);
        $pevMatchPlayerIds = $this->searchMatchPlayer($autoMatchNum, $dayReplaceList, $lineupId, $confParam['match_all_server'], $filterUids);
        //匹配玩家数量不等于匹配次数
        if(count($pevMatchPlayerIds) != $autoMatchNum) {
            E(Constant_Status::PEV_MATCH_FAIL);
        }
        foreach ($pevMatchPlayerIds as $index => $pevMatchPlayerId){
            if(!$pevMatchPlayerId || in_array($pevMatchPlayerId, $filterUids)){
                E(Constant_Status::PEV_MATCH_FAIL);
            }
            //匹配权重修改
            $matchWeightScore = isset($dayReplaceList[$pevMatchPlayerId])?$dayReplaceList[$pevMatchPlayerId]:0;
            if(!$matchWeightScore){
                $newScore = 99998;
            }else{
                $newScore = $matchWeightScore - 1;
            }
            $this->redis->addPveDayAgainstList($this->uid, $playerPeriod['last_day'], $pevMatchPlayerId, $newScore,self::DAY_EXPIRE_SECONDS);
            //单匹配 ，全员刷新：已刷新次数 ++
            if($type == self::PVE_TYPE_SINGLE){
                $newMatchUids[] = tt_create_rkey(array($pevMatchPlayerId, $newMatchTimes));
            }else{
                //一键匹配刷新单个玩家
                $newMatchUids[$matchIndex] = tt_create_rkey(array($pevMatchPlayerId, $newMatchTimes));
            }
        }
        //消耗资源
        $exchange = array();
        tt_cost_to_exchange($nextCost, $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        //更新数据
        $this->redis->setPlayerPveDayMatch($this->uid, $playerPeriod['last_day'], $type ,array('match_uid'=>json_encode($newMatchUids)), self::DAY_EXPIRE_SECONDS);
        $result = array(
            'fresh_times'=>$newMatchTimes,
            'exchange'=>$exchangeResult,
        );
        return $result;
    }

    /**
     * 确认挑战
     */
    public function confirm($type, $userCode = ""){
        $this->addLock();
        if($type != 0 && $type != 1){
            E(Constant_Status::PARAM_ERROR);
        }

        $lineupType = Model_User_Lineup::LINEUP_TYPE_PVE;
        $paramId = Constant_Param::SOLID_PARAMETER_PVE_MATCH_PARAM;

        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_PVE)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $playerPeriod = $this->redis->getPlayerPvePeriod($this->uid, $this->period);
        if(empty($playerPeriod['last_day'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();

        $today = date("Ymd");
        $yesterDay = date("Ymd", $nowTime - 86400);
        //只能是今天或者昨天
        if($playerPeriod['last_day'] != $today && $playerPeriod['last_day'] != $yesterDay){
            E(Constant_Status::PARAM_ERROR);
        }

        $playerDayPveMatch = $this->redis->getPlayerPveDayMatch($this->uid, $playerPeriod['last_day'], $type);
        if(empty($playerDayPveMatch['match_uid'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $matchUids = json_decode($playerDayPveMatch['match_uid'], true);
        if(!empty($playerDayPveMatch['finish_time']) || empty($matchUids)){
            E(Constant_Status::PEV_MATCH_FINISH);
        }
        $confParam = Static_Data::getParam($paramId, true);
        if(!$confParam || empty($confParam['match_wait_sec']) || empty($confParam['points'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        //匹配最大等待时间
        $maxMatchSeconds = $confParam['match_wait_sec'];
        $pointsConfig = $confParam['points'];
        //已匹配 && 未过期
        $isAble = 0;
        if($playerDayPveMatch['match_time'] && $nowTime < ($playerDayPveMatch['match_time'] + $maxMatchSeconds)){
            $isAble = 1;
        }
        if(!$isAble){
            E(Constant_Status::PEV_MATCH_FINISH);
        }
        $updateMatch = $updatePeriod = $updateDay = array();
        $fightPlayerIds = array();
        if($type == 0){
            if(empty($userCode)){
                E(Constant_Status::PARAM_ERROR);
            }
            $playerId = Redis('Player')->getPlayerIdByCode($userCode);
            if(empty($playerId) || $playerId == $this->uid){
                E(Constant_Status::PARAM_ERROR);
            }
            foreach ($matchUids as $uidIndex => $matchUidStr){
                list($matchUid , $freshTimes) = explode(':', $matchUidStr);
                if($matchUid == $playerId){
                    $fightPlayerIds[$playerId] = $freshTimes;
                    //记住最终选择的玩家id
                    $updateMatch['extra'] = $playerId;
                    break;
                }
            }
        }else{
            foreach ($matchUids as $uidIndex => $matchUidStr) {
                list($matchUid, $freshTimes) = explode(':', $matchUidStr);
                $fightPlayerIds[$matchUid] = $freshTimes;
            }
        }
        if(empty($fightPlayerIds)){
            E(Constant_Status::PARAM_ERROR);
        }
        $playerLineupId = M('User_Lineup')->getLineupIdByType($this->uid, $lineupType);
        //没有联赛阵容
        if (empty($playerLineupId)){
            E(Constant_Status::SEASON_NOT_JOIN);
        }
        $allAddPoints = $winTimes = 0;
        //$allAddChallenge = 0;
        $matchResult = array();
        $playerPveDay = $this->redis->getPlayerPveDay($this->uid, $today);
        //昨天的匹配数据按今天次数计算
        if($playerPeriod['last_day'] == $yesterDay){
            if(!empty($playerPveDay)){
                E(Constant_Status::PARAM_ERROR);
            }
            $playerPveDay = array(
                "player_id"=>$this->uid,
                "day"=>$today,
                "period"=>$this->period,
                "num"=>0,
                "points"=>0,
                "buy_times"=>0,
                "ad_times"=>0,
                "streak_win"=>0,
                "win"=>0,
                "max_streak_win"=>0,
            );
        }
        $playerPeriod = $this->redis->getPlayerPvePeriod($this->uid, $this->period);
        $playerInfo = M('User_Fight')->showPlayerInfo($this->uid, $lineupType);
        $fightNum = $playerPveDay['num'];
        foreach ($fightPlayerIds as $fightUid => $freshTimes){
            if($fightUid == $this->uid){
                E(Constant_Status::PARAM_ERROR);
            }
            $fightLineupId = M('User_Lineup')->getLineupIdByType($fightUid, $lineupType);
            //没有联赛阵容
            if (empty($fightLineupId)){
                E(Constant_Status::SEASON_NOT_JOIN);
            }
            $fightPlayerInfo = M('User_Fight')->showPlayerInfo($fightUid, $lineupType);
            $newMatchId = Redis('Match')->getNewMatchId(1);
            //挑战者主场，被挑战者客场(by王云飞)
            //挑战玩家客场，被挑战者主场(by 刘智慧20231123)
            $fightResult =  M('User_Fight')->fight(Model_User_Fight::FIGHT_TYPE_PVE, 0, array($fightLineupId), array($playerLineupId), $fightPlayerInfo, $playerInfo, false, $newMatchId);

            if(!isset($fightResult['status']) || $fightResult['status'] != 1 || empty($fightResult['match_live'])){
                E(Constant_Status::PVE_MATCH_FIGHT_ERROR);
            }
            $fightNum ++;
            $newMatchInfo = array(
                'type' => Model_User_Fight::FIGHT_TYPE_PVE,
                'report_id'=>$fightResult['match_live']['report_id'],
                'match_id' => $newMatchId,
                'start_time'=>$nowTime,
                //今天得第几场比赛
                'num'=>$fightNum,
                'host_player_id'=>$fightUid,
                //玩家客场
                'guest_player_id'=>$this->uid,
                'host_score'=>$fightResult['match_live']['host_score'],
                'guest_score'=>$fightResult['match_live']['guest_score'],
                'host_ability'=>$fightPlayerInfo['ability'],
                //玩家客场
                'guest_ability'=>$playerInfo['ability'],
                'guest_points'=>0,
                'host_points'=>0,
            );

            //对方战力 - 我战力
            $abilityDiff = $fightPlayerInfo['ability'] - $playerInfo['ability'];
            $isWin = $fightResult['match_live']['guest_score'] > $fightResult['match_live']['host_score'] ?1:0;
            if($isWin){
                $winTimes++;
                $playerPveDay['win'] ++;
                $playerPveDay['streak_win'] ++;
                if ($playerPveDay['streak_win'] > $playerPveDay['max_streak_win']) {
                    $playerPveDay['max_streak_win'] = $playerPveDay['streak_win'];
                }
                $playerPeriod['win'] ++;
                //胜利获得积分
                list($addPoints, $matchAddPoints) = $this->getWinAddPoints($playerInfo['ability'], $fightPlayerInfo['ability'], $pointsConfig);
                //成就
                M('User_Achievement')->triggerAddAchievement($this->uid, Model_User_Achievement::SUBTYPE_POINT_RACE_CONSECUTIVE, 0, 0, ['is_success' => 1]);
            }else{
                $playerPveDay['streak_win'] = 0;
                $playerPeriod['lose'] ++;
                if($abilityDiff > 0){
                    //输战力高于我
                    $addPoints = $pointsConfig['lose_high'];
                }else if($abilityDiff == 0){
                    //输战力等于我
                    $addPoints = $pointsConfig['lose_equal'];
                }else{
                    //输战力低于我
                    $addPoints = $pointsConfig['lose_low'];
                }
                //成就
                M('User_Achievement')->triggerAddAchievement($this->uid, Model_User_Achievement::SUBTYPE_POINT_RACE_CONSECUTIVE, 0, 0, ['is_success' => 0]);
                $matchAddPoints = -$addPoints;
                //启动战力保护,不加分 也不减分
                $absDiffAbility = abs($fightPlayerInfo['ability'] - $playerInfo['ability']);
                if(!empty($pointsConfig['protect_diff_ability']) && $absDiffAbility >= $pointsConfig['protect_diff_ability']){
                    $addPoints = $matchAddPoints = 0;
                }
            }
            //保存比赛信息
            $newMatchInfo['points'] =  $addPoints;
            $newMatchInfo['guest_points'] =  $addPoints;
            $newMatchInfo['host_points'] =  $matchAddPoints;

            Redis('Match')->setMatchInfo($newMatchId, $newMatchInfo, self::PERIOD_EXPIRE_SECONDS);
            $this->redis->addDayMatchList($this->uid, $today, $newMatchId, $nowTime, self::PERIOD_EXPIRE_SECONDS);

            if($fightUid){
                list($beforePoints, $afterPoints) = $this->addFightPlayerPoints($fightUid, $today, $newMatchId, $nowTime, $confParam['init_points'], $matchAddPoints);
                //主客队玩家当前积分
                $newMatchInfo['host_current_points'] = $beforePoints;
                $newMatchInfo['guest_current_points'] = !empty($playerPeriod)?$playerPeriod['points']:$confParam['init_points'];
            }
            //一键挑战则修改战报为已查看
            if ($type == self::PVE_TYPE_ONEKEY) {
                Redis('Match')->setReport($this->uid, $newMatchInfo['report_id'], $nowTime, Constant_Param::FIGHT_REPORT_EXPIRE_SECONDS);
            }

            $allAddPoints += $addPoints;
            //$allAddChallenge += $addChallenge;

            $hostPlayerInfo = M('User_Fight')->showPlayerInfo($fightUid, $lineupType);
            $newMatchInfo['host_player'] = $hostPlayerInfo;
            $newMatchInfo['guest_player'] = $playerInfo;
            $newMatchInfo['add_points'] = $addPoints;
            //$newMatchInfo['add_challenge'] = $addChallenge;
            $matchResult[] = $newMatchInfo;
        }
        $updateMatch['finish_time'] = $nowTime;
        $this->redis->setPlayerPveDayMatch($this->uid, $playerPeriod['last_day'], $type ,$updateMatch, self::DAY_EXPIRE_SECONDS);

        $updatePeriod['win'] = $playerPeriod['win'];
        $updatePeriod['lose'] = $playerPeriod['lose'];
        $updatePeriod['update_time'] = $nowTime;
        $updatePeriod['points'] = $playerPeriod['points'] + $allAddPoints;
        $this->redis->setPlayerPvePeriod($this->uid, $this->period, $updatePeriod , self::PERIOD_EXPIRE_SECONDS);
        //本周排名++(积分一样，按时间)
        $periodDiffSec = strtotime($this->period) + 86400 * 7 - $nowTime;
        if($periodDiffSec <= 0){
            $periodDiffSec = 1;
        }
        $periodScore = sprintf("%07d", $updatePeriod['points']) . sprintf("%06d", $periodDiffSec);
        $periodScore = intval($periodScore);
        $this->redis->addPlayerPvePeriodWeekRank($this->serverId, $this->period, $this->uid, $periodScore, self::PERIOD_EXPIRE_SECONDS);
        $this->redis->addPlayerPvePeriodWeekRank(0, $this->period, $this->uid, $periodScore, self::PERIOD_EXPIRE_SECONDS);

        //昨天匹配。今天打比赛
        $updateDay['num'] = $playerPveDay['num'] + count($fightPlayerIds);
        $updateDay['win'] = $playerPveDay['win'];
        $updateDay['streak_win'] = $playerPveDay['streak_win'];
        $updateDay['max_streak_win'] = $playerPveDay['max_streak_win'];
        $updateDay['update_time']= $nowTime;
        $updateDay['points'] = $playerPveDay['points'] + $allAddPoints;
        if($playerPeriod['last_day'] == $yesterDay){
            $streakWinReward = array();
            $updateDay['player_id'] = $this->uid;
            $updateDay['day'] = $today;
            $updateDay['period'] = $this->period;
            $updateDay['buy_times'] = 0;
            $updateDay['reward_join_times'] =0;
            $updateDay['reward_win_times'] =0;
            $updateDay['reward_streak_win'] =json_encode($streakWinReward);
            $updateDay['create_time'] =$nowTime;
        }
        //算今天的数据
        $this->redis->setPlayerPveDay($this->uid, $today, $updateDay, self::DAY_EXPIRE_SECONDS);
        //今日排名++
        $dayDiffSec = strtotime($today) + 86400  - $nowTime;
        if($dayDiffSec <= 0){
            $dayDiffSec = 1;
        }
        $dayScore = sprintf("%05d", $updateDay['points']) . sprintf("%06d", $dayDiffSec);
        $dayScore = intval($dayScore);
        $this->redis->addPlayerPvePeriodDayRank($this->serverId, $today, $this->uid, $dayScore, self::DAY_EXPIRE_SECONDS);
        $this->redis->addPlayerPvePeriodDayRank(0, $today, $this->uid, $dayScore, self::DAY_EXPIRE_SECONDS);

        //清除另一种匹配方式数据
        if($type == self::PVE_TYPE_SINGLE || $type == self::PVE_TYPE_ONEKEY){
            $otherType = $type == self::PVE_TYPE_SINGLE ? self::PVE_TYPE_ONEKEY:self::PVE_TYPE_SINGLE;
            $otherDayMatch =  $this->redis->getPlayerPveDayMatch($this->uid, $today, $otherType);
            if($otherDayMatch && !empty($otherDayMatch['match_uid']) && !$otherDayMatch['finish_time'] && $otherDayMatch['match_time'] && $nowTime < ($otherDayMatch['match_time'] + $maxMatchSeconds)){
                $this->redis->setPlayerPveDayMatch($this->uid, $today, $otherType ,array('finish_time'=>$nowTime), self::DAY_EXPIRE_SECONDS);
            }
        }

        $exchangeResult = array();
        //活跃任务次数统计
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_FIGHT_PVE_TIMES => count($fightPlayerIds),
            Constant_Param::ACTIVITY_FIGHT_PVE_MAX_STREAK_WIN_TIMES => $playerPveDay['max_streak_win'],
            Constant_Param::ACTIVITY_FIGHT_PVE_WIN_TIMES => $winTimes,
        ], $this->uid, $nowTime, array(), tt_monday_date_format());
        //记录成就点数
        M('User_Achievement')->triggerAddAchievement($this->uid, Model_User_Achievement::SUBTYPE_POINT_RACE_SCORE, 0, 0, array('num' => $allAddPoints));

        //日志
        M('Common_Tracer')->trace(Model_Common_Tracer::PLAYER_PVE_FIGHT, $this->uid, count($fightPlayerIds), $type , array($winTimes, $allAddPoints));

        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'pve');
        $result = array(
            'num'=>$playerPveDay['num'] + count($fightPlayerIds),
            'add_points'=>$allAddPoints,
            //'add_challenge'=>$allAddChallenge,
            'match_result'=>$matchResult,
            //本周总积分
            'period_points'=>$updatePeriod['points'],
            //下一档位所需积分
            'next_points'=>$this->getNextPoints($updatePeriod['points']),
            'exchange'=>$exchangeResult,
        );
        return $result;
    }

    /**
     * 匹配玩家
     * @param $maxAbility
     * @param $serverMinAbility
     * @param $serverMaxAbility
     * @param $dayReplaceList
     * @param int $matchPlayerType
     * @return int|mixed
     */
    public function getMatchPlayerId($matchServerIds, $serverMinAbility, $serverMaxAbility, $matchNum, $playerMaxAbility, $dayReplaceList, &$pevMatchPlayerIds ,  $matchPlayerType = self::MATCH_TYPE_COMMON, $filterUids = array()){

        $nowTime = tt_time();
        //查找战力上下范围
        $startRang = $range = 10;
        //用户战力值向下取整
        $roundMaxAbility = tt_round_ability($playerMaxAbility);
        $abilityType = Model_User_Lineup::LINEUP_TYPE_PVE;
        if(!$serverMaxAbility){
            $serverMaxAbility = 1000;
        }
        $rangeMaxAdd = $range - 1;

        while(count($pevMatchPlayerIds) < $matchNum){
            $selectList = $selectScoreList = array();
            $min =  $roundMaxAbility - $range;
            $max =  $roundMaxAbility + $range;

            //已经找到临界值
            if($min + $rangeMaxAdd  < $serverMinAbility && $max > $serverMaxAbility){
                break;
            }
            //查找低战力到底
            if($min + $rangeMaxAdd < $serverMinAbility && $matchPlayerType == self::MATCH_TYPE_LOWER){
                break;
            }
            //查找高战力到底
            if($max > $serverMaxAbility && $matchPlayerType == self::MATCH_TYPE_HIGHER){
                break;
            }
            if($min + $rangeMaxAdd >= $serverMinAbility && $matchPlayerType != self::MATCH_TYPE_HIGHER){
                $minList = $this->getServerPlayerAbilityRangeList($matchServerIds, $abilityType, $min , $min + $rangeMaxAdd, true);
                if($minList){
                    $minKyesList = array_keys($minList);
                    $selectList = $minKyesList;
                    $selectScoreList = $minList;
                }
            }
            if($max != $min && $max <= $serverMaxAbility && $matchPlayerType != self::MATCH_TYPE_LOWER){
                $maxList = $this->getServerPlayerAbilityRangeList($matchServerIds, $abilityType, $max , $max + $rangeMaxAdd, true);
                if($maxList){
                    $maxKyesList = array_keys($maxList);
                    $selectList = array_merge($selectList , $maxKyesList);
                    $selectScoreList += $maxList;
                }
            }
            //首次循环,累加当前范围
            if($range == $startRang){
                $currList = $this->getServerPlayerAbilityRangeList($matchServerIds, $abilityType, $roundMaxAbility , $roundMaxAbility + $rangeMaxAdd, true);
                if($currList){
                    $currKyesList = array_keys($currList);
                    $selectList = array_merge($selectList , $currKyesList);
                    $selectScoreList += $currList;
                }
            }
            if(!empty($selectList)){
                shuffle($selectList);
                foreach($selectList as $userId){
                    if(!empty($pevMatchPlayerIds) && in_array($userId, $pevMatchPlayerIds)) {
                        continue;
                    }
                    //不能匹配自己
                    if($userId == $this->uid){
                        continue;
                    }
                    //过滤玩家id
                    if(!empty($filterUids) && in_array($userId, $filterUids)){
                        continue;
                    }
                    //过滤已过期的玩家
                    $playerInfo = Redis("Player")->getPlayerById($userId, array('expire_time', 'server_id', 'state', 'is_merge_out'));
                    if($playerInfo['expire_time'] < $nowTime){
                        //删除所在战力分组
                        if(!empty($selectScoreList[$userId]) && !empty($playerInfo['server_id'])){
                            M("User_Lineup")->removePlayerAbilityRange($playerInfo['server_id'], $userId, $selectScoreList[$userId], $abilityType);
                        }
                        continue;
                    }

                    //被删除的玩家
                    if(empty($playerInfo['state']) || $playerInfo['is_merge_out']){
                        continue;
                    }

                    //玩家阵容检测
                    $lineupId = M('User_Lineup')->getLineupIdByType($userId, $abilityType);
                    $lineup = Redis('Lineup')->getLineupInfo($lineupId, array('ability'));
                    //没有积分赛阵容 || 战力为空
                    if (empty($lineupId) || empty($lineup['ability'])){
                        continue;
                    }
                    //只找比自己战力低的
                    if($matchPlayerType == self::MATCH_TYPE_LOWER && $lineup['ability'] > $playerMaxAbility){
                        continue;
                    }
                    //只找比自己战力高的
                    if($matchPlayerType == self::MATCH_TYPE_HIGHER && $lineup['ability'] < $playerMaxAbility){
                        continue;
                    }
                    //今日已匹配的对手
                    if(isset($dayReplaceList[$userId])){
                        continue;
                    }
                    //服务器不匹配
                    if(empty($playerInfo['server_id']) || !isset($matchServerIds[$playerInfo['server_id']])){
                        continue;
                    }
                    $pevMatchPlayerIds[] = $userId;
                    if(count($pevMatchPlayerIds) >= $matchNum){
                        break;
                    }
                }
            }
            $range += $startRang;
        }
    }

    /**
     * 查找匹配玩家
     * @param $serverIds
     * @param $abilityType
     * @param $start
     * @param $end
     * @param bool $withScores
     * @return array
     */
    public function getServerPlayerAbilityRangeList($serverIds, $abilityType, $start, $end, $withScores = false){
        $list = array();
        foreach ($serverIds as $serverId){
           $serverList = Redis('Lineup')->getPlayerAbilityRangeList($serverId, $abilityType, $start , $end, $withScores);
           if(!empty($serverList)){
               $list += $serverList;
           }
        }
        return $list;
    }

    /**
     * 购买挑战次数
     * @return array|int
     * @throws Exception
     */
    public function buyTimes(){
        $this->addLock();
        $today = date("Ymd");
        //周日23点截止匹配
        if(date("N") == 7 && date("G") >= 23){
           E(Constant_Status::PEV_MATCH_PERIOD_FINISH);
        }
        $confParam = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_PVE_MATCH_PARAM, true);
        if(!$confParam || empty($confParam['day_max_num'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $nowTime = tt_time();
        $playerPveDay = $this->redis->getPlayerPveDay($this->uid, $today, array());
        if(empty($playerPveDay)){
            $streakWinReward = array();
            $playerPveDay = array(
                "player_id"=>$this->uid,
                "day"=>$today,
                "period"=>$this->period,
                "num"=>0,
                "points"=>0,
                "buy_times"=>0,
                "ad_times"=>0,
                "streak_win"=>0,
                "win"=>0,
                "reward_join_times"=>0,
                "reward_win_times"=>0,
                "max_streak_win"=>0,
                "reward_streak_win"=>json_encode($streakWinReward),
                "create_time"=>$nowTime,
                "update_time"=>0,
            );
        }
        $maxNum = ($playerPveDay['buy_times'] + 1) * $confParam['day_max_num'];
        //次数未用完
        if($playerPveDay['num'] < $maxNum){
        //    E(Constant_Status::PEV_MATCH_NO_NEED_RESET);
        }
        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('vip'));
        $maxBuyInfo = Static_Data::getPveBuyTimesMaxCost($playerInfo['vip']);
        if(empty($maxBuyInfo['times'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $maxBuyTimes = $maxBuyInfo['times'];
        //单日购买次数已达上限
        if(!empty($playerPveDay['buy_times']) && $playerPveDay['buy_times'] >= $maxBuyTimes){
            E(Constant_Status::PEV_MATCH_BUY_NUM_LIMIT);
        }
        $buyInfo = Static_Data::getPveMatchCost(self::PVE_BUY_TIMES_COST, $playerPveDay['buy_times'] + 1);
        if(empty($buyInfo['cost'])){
            E(Constant_Status::PEV_MATCH_BUY_NUM_LIMIT);
        }
        //vip等级不足
        if(!empty($buyInfo['limit_level']) && $playerInfo['vip'] < $buyInfo['limit_level']){
            E(Constant_Status::PEV_MATCH_BUY_NUM_LIMIT);
        }
        //消耗资源
        $exchange = array();
        tt_cost_to_exchange($buyInfo['cost'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        $playerPveDay['buy_times'] = $playerPveDay['buy_times'] + 1;
        $this->redis->setPlayerPveDay($this->uid, $today, $playerPveDay, self::DAY_EXPIRE_SECONDS);
        $result = array(
            'buy_times'=>$playerPveDay['buy_times'],
            'exchange'=>$exchangeResult,
            //剩余挑战次数
            'left_num'=>(($playerPveDay['buy_times'] + 1 ) * $confParam['day_max_num']) - $playerPveDay['num'],
        );
        return $result;
    }

    /**
     * 广告增加挑战次数
     * @return array|int
     * @throws Exception
     */
    public function rewardPveTimes($num){
        $today = date("Ymd");
        //周日23点截止匹配
        if(date("N") == 7 && date("G") >= 23){
            return false;
        }
        $confParam = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_PVE_MATCH_PARAM, true);
        if(!$confParam || empty($confParam['day_max_num'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $nowTime = tt_time();
        $playerPveDay = $this->redis->getPlayerPveDay($this->uid, $today);
        if(empty($playerPveDay)){
            $streakWinReward = array();
            $playerPveDay = array(
                "player_id"=>$this->uid,
                "day"=>$today,
                "period"=>$this->period,
                "num"=>0,
                "points"=>0,
                "buy_times"=>0,
                "ad_times"=>0,
                "streak_win"=>0,
                "win"=>0,
                "reward_join_times"=>0,
                "reward_win_times"=>0,
                "max_streak_win"=>0,
                "reward_streak_win"=>json_encode($streakWinReward),
                "create_time"=>$nowTime,
                "update_time"=>0,
            );
        }

        $playerPveDay['ad_times'] = $playerPveDay['ad_times'] + $num;
        $this->redis->setPlayerPveDay($this->uid, $today, $playerPveDay, self::DAY_EXPIRE_SECONDS);

        return true;
    }

    /**
     * 获取下一档位积分， 没有则取最大档位积分
     * @param $periodPoints
     * @return int
     * @throws Exception
     */
    public function getNextPoints($periodPoints){
        $nextPoints = 0;
        $maxPoints = 0;
        $rewardList = Static_Data::getPointsRewardList(Constant_Param::PVE_MATCH_POINTS_TYPE, $this->period);
        if($rewardList){
            foreach ($rewardList as $pointsId) {
                $pointsInfo = Static_Data::getPointsRewardInfo($pointsId);
                if(!$nextPoints && $pointsInfo['num'] > $periodPoints){
                    $nextPoints = $pointsInfo['num'];
                }
                if(!$maxPoints || $pointsInfo['num'] > $maxPoints){
                    $maxPoints = $pointsInfo['num'];
                }
            }
        }
        if(empty($nextPoints) && $maxPoints){
            $nextPoints = $maxPoints;
        }
        return $nextPoints;
    }

    /**
     * 积分奖励
     * @return array
     * @throws Exception
     */
    public function getPointsRewardList($flag = 0) {
        $list = array();
        $period = tt_monday_date_format();
        $rewardList = Static_Data::getPointsRewardList(Constant_Param::PVE_MATCH_POINTS_TYPE, $period);
        if(empty($rewardList)){
            if($flag){
                return 0;
            }
            E(Constant_Status::CONFIG_ERROR);
        }
        $playerPeriod = $this->redis->getPlayerPvePeriod($this->uid, $period);
        //已领奖状态
        $points = !empty($playerPeriod['points'])?$playerPeriod['points']:0;
        $rewardIds = !empty($playerPeriod['points_reward'])?json_decode($playerPeriod['points_reward'], true):array();
        foreach ($rewardList as $pointsId) {
            $pointsInfo = Static_Data::getPointsRewardInfo($pointsId);
            $rewardDetail = Static_Data::getRewardDetailInfo($pointsInfo['reward_detail_id']);
            //领取状态 0未达成 1可领取 2已领取
            $state = 0;
            if(!empty($rewardIds[$pointsId])) {
                $state = 2;
            } else {
                if($points >= $pointsInfo['num']) {
                    $state = 1;
                    if($flag){
                        return 1;
                    }
                }
            }
            $list[] = array(
                'id' => $pointsId,
                'num' => $pointsInfo['num'],
                'reward_list' => tt_get_view_rewards($rewardDetail['awards']),
                'state' => $state
            );
        }
        if($flag){
            return 0;
        }
        $result = array(
            'points' => $points,
            'list' => $list,
        );
        return $result;
    }

    /**
     * 领取积分奖励
     * @param $pointsId
     * @return array
     * @throws Exception
     */
    public function receivePointsReward($pointsId){
        $this->addLock();
        $playerPeriod = $this->redis->getPlayerPvePeriod($this->uid, $this->period);
        if(empty($playerPeriod['points'])){
            E(Constant_Status::PEV_MATCH_POINTS_SHORT);
        }
        //领奖状态
        $rewardIds = !empty($playerPeriod['points_reward'])?json_decode($playerPeriod['points_reward'], true):array();
        //奖励已领取
        if(!empty($rewardIds[$pointsId])){
            E(Constant_Status::PEV_MATCH_POINTS_REWARDED);
        }
        $pointsInfo = Static_Data::getPointsRewardInfo($pointsId);
        if(empty($pointsInfo['num'])){
            E(Constant_Status::PARAM_ERROR);
        }
        //积分不足
        if($playerPeriod['points'] < $pointsInfo['num']){
            E(Constant_Status::PEV_MATCH_POINTS_SHORT);
        }
        $exchange = array();
        $staticRewardDetail = Static_Data::getRewardDetailInfo($pointsInfo['reward_detail_id']);
        tt_reward_to_exchange($staticRewardDetail['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        $rewardIds[$pointsId] = $pointsInfo['num'];
        $this->redis->setPlayerPvePeriod($this->uid, $this->period, array('points_reward'=>json_encode($rewardIds)), self::PERIOD_EXPIRE_SECONDS);
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'pve');
        $result = array(
            'exchange' => $exchangeResult,
        );
        return $result;
    }

    /**
     * 一键领取积分奖励
     * @param $pointsId
     * @return array
     * @throws Exception
     */
    public function oneKeyReceivePointsReward(){
        $this->addLock();
        $playerPeriod = $this->redis->getPlayerPvePeriod($this->uid, $this->period);
        if(empty($playerPeriod['points'])){
            E(Constant_Status::PEV_MATCH_POINTS_SHORT);
        }
        //领奖状态
        $rewardIds = !empty($playerPeriod['points_reward'])?json_decode($playerPeriod['points_reward'], true):array();
        $exchange = array();
        $rewardList = Static_Data::getPointsRewardList(Constant_Param::PVE_MATCH_POINTS_TYPE, $this->period);
        foreach ($rewardList as $pointsId) {
            $pointsInfo = Static_Data::getPointsRewardInfo($pointsId);
            if(empty($pointsInfo['num'])){
                E(Constant_Status::PARAM_ERROR);
            }
            //奖励已领取
            if(!empty($rewardIds[$pointsId])){
                continue;
            }
            //积分不足
            if($playerPeriod['points'] < $pointsInfo['num']){
                break;
            }
            $rewardIds[$pointsId] = 1;
            $staticRewardDetail = Static_Data::getRewardDetailInfo($pointsInfo['reward_detail_id']);
            tt_reward_to_exchange($staticRewardDetail['awards'], $exchange);
        }
        if(empty($exchange)){
            E(Constant_Status::PEV_MATCH_POINTS_REWARDED);
        }

        $exchangeResult = M('User_Player')->exchange($exchange);
        $this->redis->setPlayerPvePeriod($this->uid, $this->period, array('points_reward'=>json_encode($rewardIds)), self::PERIOD_EXPIRE_SECONDS);
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'pve');
        $result = array(
            'reward_ids'=>$rewardIds,
            'exchange' => $exchangeResult,
        );
        return $result;
    }

    /**
     * 每日奖励列表
     */
    public function dailyRewardIndex($flag = 0){
        $today = date("Ymd");
        $playerPveDay = $this->redis->getPlayerPveDay($this->uid, $today, array('num', 'win' ,'streak_win','max_streak_win','reward_join_times',
            'reward_win_times', 'reward_streak_win'));
        $num = (int) $playerPveDay['num'];
        $win = (int) $playerPveDay['win'];
        $streakWin = (int) $playerPveDay['streak_win'];
        $maxStreakWin = (int) $playerPveDay['max_streak_win'];
        $rewardJoinTimes = (int) $playerPveDay['reward_join_times']; //参与领奖次数
        $rewardWinTimes = (int) $playerPveDay['reward_win_times'];//胜利领奖次数
        $streakWinRewardTimes = !empty($playerPveDay['reward_streak_win'])?json_decode($playerPveDay['reward_streak_win'], true):array();//最大连胜领奖
        //参与奖
        $joinReward = Static_Data::getPveDailyReward(self::PVE_DAILY_REWARD_TYPE_JOIN);
        if($joinReward) {
            $joinReward['reward_times'] = $rewardJoinTimes;
            $joinReward['left_times'] = $num  - $rewardJoinTimes * $joinReward['score'];
            $joinReward['left_reward_time'] = intval(($num  - $rewardJoinTimes * $joinReward['score']) / $joinReward['score']);
            if($flag && $joinReward['left_reward_time'] > 0){
                return 1;
            }
        }
        //胜利奖
        $winReward = Static_Data::getPveDailyReward(self::PVE_DAILY_REWARD_TYPE_WIN);
        if($winReward){
            $winReward['reward_times'] = $rewardWinTimes;
            $winReward['left_times'] = $win  - $rewardWinTimes * $winReward['score'];
            $winReward['left_reward_time'] =  intval(($win  - $rewardWinTimes * $winReward['score']) / $winReward['score']);
            if($flag && $winReward['left_reward_time'] > 0){
                return 1;
            }
        }
        //玩家单日连胜领奖详情
        $streakWinList = Static_Data::getPveDailyReward(self::PVE_DAILY_REWARD_TYPE_STREAK_WIN);
        if($streakWinList){
            foreach($streakWinList as &$row){
                $row['left_reward_time'] = 0;
                $row['left_times'] = $maxStreakWin;
                //未完成 未领奖
                $state = 1;
                if($maxStreakWin && $row['score'] <= $maxStreakWin && !isset($streakWinRewardTimes[$row['score']])){
                    $row['left_reward_time'] = 1;
                    if($flag){
                        return 1;
                    }
                    //已完成 未领奖
                    $state = 2;
                }
                //已完成 已领奖
                if($maxStreakWin >= $row['score'] && isset($streakWinRewardTimes[$row['score']])){
                    $state = 0;
                }

                //倒序
                $row['sort'] = intval($state . sprintf("%03d", 999 - $row['score']));
            }
            $streakWinList = tt_array_sort($streakWinList , 'sort' ,'SORT_DESC');
        }
        if($flag){
            return 0;
        }
        $result = array(
            'win'=>$win,
            'lose'=>$num - $win,
            'streak_win'=>$streakWin,
            'max_streak_win'=>$maxStreakWin,
            'list'=>array(
                'join_reward'=>$joinReward,
                'win_reward'=>$winReward,
                'streak_win_reward'=>$streakWinList,
            ),
        );
        return $result;
    }

    /**
     * 领取每日奖励
     * @param $type
     * @param int $id
     * @return array|int
     * @throws Exception
     */
    public function receiveDailyReward($type, $streakRewardNum = 0){
        $this->addLock();
        if(!tt_is_int($type) || !in_array($type, array(1,2,3))){
            E(Constant_Status::PARAM_ERROR);
        }
        $today = date("Ymd");
        //玩家单日匹配详情
        $playerPveDay = $this->redis->getPlayerPveDay($this->uid, $today);
        if(empty($playerPveDay['num'])){
            E(Constant_Status::PVE_MATCH_NOT_JOIN);
        }

        $typeReward = Static_Data::getPveDailyReward($type);
        if(empty($typeReward)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $leftTimes = 0;
        $exchange = array();
        if($type == self::PVE_DAILY_REWARD_TYPE_JOIN){
            $num = (int) $playerPveDay['num'];
            $rewardJoinTimes = (int) $playerPveDay['reward_join_times']; //参与领奖次数
            //参与奖, 剩余次数一次性领完
            $leftTimes = intval(($num  - $rewardJoinTimes * $typeReward['score']) / $typeReward['score']);
            if($leftTimes <= 0){
                E(Constant_Status::PVE_MATCH_NOT_JOIN);
            }
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($typeReward['reward_detail_id']);
            tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange, $leftTimes);
            $this->redis->setPlayerPveDay($this->uid, $today, array('reward_join_times' => $rewardJoinTimes + $leftTimes), self::DAY_EXPIRE_SECONDS);
        }else if($type == self::PVE_DAILY_REWARD_TYPE_WIN){
            //胜利奖
            $win = (int) $playerPveDay['win'];
            $rewardWinTimes = (int) $playerPveDay['reward_win_times'];//胜利领奖次数
            //剩余可领奖次数
            $leftTimes = intval(($win  - $rewardWinTimes * $typeReward['score']) / $typeReward['score']);
            if($leftTimes <= 0){
                E(Constant_Status::PVE_MATCH_NOT_JOIN);
            }
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($typeReward['reward_detail_id']);
            tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange, $leftTimes);
            $this->redis->setPlayerPveDay($this->uid, $today, array('reward_win_times' => $rewardWinTimes + $leftTimes), self::DAY_EXPIRE_SECONDS);
        }else if($type == self::PVE_DAILY_REWARD_TYPE_STREAK_WIN){
            if(!tt_is_int($streakRewardNum)){
                E(Constant_Status::PARAM_ERROR);
            }

            $maxStreakWin = (int) $playerPveDay['max_streak_win'];
            $streakWinRewardTimes = !empty($playerPveDay['reward_streak_win'])?json_decode($playerPveDay['reward_streak_win'], true):array();//最大连胜领奖
            //今日最大连胜次数
            if(!$maxStreakWin || $maxStreakWin < $streakRewardNum){
                E(Constant_Status::PVE_MATCH_NOT_JOIN);
            }
            //已领奖
            if(isset($streakWinRewardTimes[$streakRewardNum])){
                E(Constant_Status::PVE_MATCH_DAILY_REWARDED);
            }
            foreach ($typeReward as $row){
                if($row['score'] == $streakRewardNum){
                    $leftTimes = 1;
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($row['reward_detail_id']);
                    tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
                    $streakWinRewardTimes[$streakRewardNum] = $streakRewardNum;
                    $this->redis->setPlayerPveDay($this->uid, $today, array('reward_streak_win' => json_encode($streakWinRewardTimes)), self::DAY_EXPIRE_SECONDS);
                    break;
                }
            }
        }
        if(empty($exchange)){
            E(Constant_Status::PARAM_ERROR);
        }
        $exchangeResult = M('User_Player')->exchange($exchange);
        $result = array(
            'reward_info'=>$exchange,
            'reward_times'=>$leftTimes,
            'exchange' =>$exchangeResult,
        );
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'pve');
        //日志库记录领奖详情
        M('Common_Tracer')->trace(Model_Common_Tracer::RECEIVE_PVE_DAILY_REWARD , $this->uid , $leftTimes , $type, array($streakRewardNum));
        return $result;
    }

    /**
     * 一键领取每日奖励
     * @param $pointsId
     * @return array
     * @throws Exception
     */
    public function oneKeyReceiveDailyReward(){
        $this->addLock();
        $today = date("Ymd");
        $playerPveDay = $this->redis->getPlayerPveDay($this->uid, $today, array('num', 'win' ,'streak_win','max_streak_win','reward_join_times',
            'reward_win_times', 'reward_streak_win'));
        $num = (int) $playerPveDay['num'];
        $win = (int) $playerPveDay['win'];
        $streakWin = (int) $playerPveDay['streak_win'];
        $maxStreakWin = (int) $playerPveDay['max_streak_win'];
        $rewardJoinTimes = (int) $playerPveDay['reward_join_times']; //参与领奖次数
        $rewardWinTimes = (int) $playerPveDay['reward_win_times'];//胜利领奖次数
        $streakWinRewardTimes = !empty($playerPveDay['reward_streak_win'])?json_decode($playerPveDay['reward_streak_win'], true):array();//最大连胜领奖
        $updateArr = array();
        //参与奖
        $exchange = array();
        $joinReward = Static_Data::getPveDailyReward(self::PVE_DAILY_REWARD_TYPE_JOIN);
        if($joinReward) {
            $leftJoinTimes = intval(($num  - $rewardJoinTimes * $joinReward['score']) / $joinReward['score']);
            if($leftJoinTimes > 0){
                $rewardDetailInfo = Static_Data::getRewardDetailInfo($joinReward['reward_detail_id']);
                tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange, $leftJoinTimes);
                $updateArr['reward_join_times'] = $rewardJoinTimes + $leftJoinTimes;
            }
        }
        //胜利奖
        $winReward = Static_Data::getPveDailyReward(self::PVE_DAILY_REWARD_TYPE_WIN);
        if($winReward){
            $leftWinTimes =  intval(($win  - $rewardWinTimes * $winReward['score']) / $winReward['score']);
            if($leftWinTimes > 0){
                $rewardDetailInfo = Static_Data::getRewardDetailInfo($winReward['reward_detail_id']);
                tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange, $leftWinTimes);
                $updateArr['reward_win_times'] = $rewardWinTimes + $leftWinTimes;
            }
        }
        //玩家单日连胜领奖详情
        $updateStreakWin = array();
        $streakWinList = Static_Data::getPveDailyReward(self::PVE_DAILY_REWARD_TYPE_STREAK_WIN);
        if($streakWinList) {
            foreach ($streakWinList as &$row) {
                if ($maxStreakWin && $row['score'] <= $maxStreakWin && !isset($streakWinRewardTimes[$row['score']])) {
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($row['reward_detail_id']);
                    tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
                    $updateStreakWin[$row['score']] = $row['score'];
                    $streakWinRewardTimes[$row['score']] = $row['score'];
                }
            }
        }
        if(!empty($updateStreakWin)){
            $updateArr['reward_streak_win'] = json_encode($streakWinRewardTimes);
        }
        if(empty($exchange)){
            E(Constant_Status::PVE_MATCH_DAILY_REWARDED);
        }
        $this->redis->setPlayerPveDay($this->uid, $today, $updateArr, self::DAY_EXPIRE_SECONDS);

        $exchangeResult = M('User_Player')->exchange($exchange);
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'pve');
        $result = array(
            'reward_times'=>array(
                'join'=>$leftJoinTimes,
                'win'=>$leftWinTimes,
                'streak'=>$updateStreakWin,
            ),
            'exchange' =>$exchangeResult,
        );
        return $result;
    }


    /**
     * 积分排名
     * @param int $type 0=今日积分  1=本周积分
     * @return array
     * @throws Exception
     */
    public function pointsRankList($type = 0){
        $list = array();
        $today = date("Ymd");
        $period = $this->period;
        $lineupType = Model_User_Lineup::LINEUP_TYPE_PVE;

        $rankType = Constant_Param::RANK_REWARD_TYPE_PVE;
        $paramId = Constant_Param::SOLID_PARAMETER_PVE_MATCH_PARAM;

        $confParam = Static_Data::getParam($paramId, true);
        $staticRankRewardList = Static_Data::getRankRewardList($rankType, 0);
        if(empty($staticRankRewardList) || empty($confParam)) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $rankNum = 0;
        $minPointsList = array();
        foreach ($staticRankRewardList as $minRank =>$info){
            //最低积分
            for ($index =$info['min_rank'];$index<= $info['max_rank'];$index++){
                $minPointsList[$index] = $info['limit_num'];
            }
            if($info['max_rank'] > $rankNum){
                $rankNum = $info['max_rank'];
            }
        }
        if(empty($rankNum)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $rankServerId = $confParam['match_all_server']?0:$this->serverId;

        if($type){
            $scoreList = $this->redis->getPlayerPvePeriodWeekRank($rankServerId , $period, $rankNum - 1, false);
        }else{
            $scoreList = $this->redis->getPlayerPvePeriodDayRank($rankServerId, $today, $rankNum -1, false);
        }

        $rank = $myRank = 0;
        if($scoreList){
            foreach ($scoreList as $uid){
                $rank ++;
                //玩家单周详情
                if($type){
                    $playerPve = $this->redis->getPlayerPvePeriod($uid, $period);
                    $minPoints = $minPointsList[$rank];
                    //不满足最低积分
                    if($playerPve['points'] < $minPoints){
                        break;
                    }
                }else{
                    $playerPve = $this->redis->getPlayerPveDay($uid, $today);
                }
                if(empty($playerPve)){
                    $playerPve = array('points'=>0, 'win'=>0, 'num'=>0);
                }

                $playerInfo = M('User_Fight')->showPlayerInfo($uid, $lineupType);
                $playerInfo['points'] = $playerPve['points'];
                $playerInfo['win'] = $playerPve['win'];
                if($type){
                    $playerInfo['lose'] = $playerPve['lose'];
                }else{
                    $playerInfo['lose'] = $playerPve['num'] - $playerPve['win'];
                }
                //$playerInfo['max_ability'] = M('User_Lineup')->getPlayerMaxAbility();
                $playerInfo['is_self'] = $this->uid == $uid ?1:0;
                $playerInfo['rank'] = $rank;
                if($playerInfo['is_self']){
                    $myRank = $rank;
                }
                $list[] = $playerInfo;
                if(count($list) >= $rankNum){
                    break;
                }
            }
        }
        if(count($list) < $rankNum && $type){
            for ($add = count($list) +1; $add<= $rankNum;$add++){
                $list[] = array(
                    'rank'=>$add,
                    'min_points'=>$minPointsList[$add],
                );
            }
        }
        //玩家单日匹配详情
        if($type){
            $myPve = $this->redis->getPlayerPvePeriod($this->uid, $period);
        }else{
            $myPve = $this->redis->getPlayerPveDay($this->uid, $today);
        }
        $myInfo = M('User_Fight')->showPlayerInfo($this->uid, $lineupType);
        $myInfo['rank'] = $myRank;
        $myInfo['points'] = !empty($myPve['points'])?$myPve['points']:0;
        $myInfo['win'] = !empty($myPve['win'])?$myPve['win']:0;
        if($type){
            $myInfo['lose'] = !empty($myPve['lose'])?$myPve['lose']:0;
        }else{
            $myInfo['lose'] = !empty($myPve['num'])?$myPve['num']- $myInfo['win']:0;
        }
        $result = array(
            'list'=>$list,
            'my_info'=>$myInfo,
        );
        return $result;
    }

    /**
     * 单周排名奖励信息 type：0=今日 1=本周
     * @return array
     * @throws Exception
     */
    public function pointsRankRewardList($type){
        $list = array();
        $selectRankDay = $this->period;
        $today = date("Ymd");

        $rankType = Constant_Param::RANK_REWARD_TYPE_PVE;
        $paramId = Constant_Param::SOLID_PARAMETER_PVE_MATCH_PARAM;

        $staticRankRewardList = Static_Data::getRankRewardList($rankType, 0);
        $confParam = Static_Data::getParam($paramId, true);
        if(empty($staticRankRewardList) || empty($confParam)) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $rankServerId = $confParam['match_all_server']?0:$this->serverId;
        $playerPeriod = $this->redis->getPlayerPvePeriod($this->uid, $this->period);
        $myPoints = !empty($playerPeriod['points'])?$playerPeriod['points']:0;
        //我的排名
        $myRank = $this->redis->getPlayerPeriodRank($rankServerId, $selectRankDay, $this->uid);
        //排名奖励
        $myReward = array();
        foreach ($staticRankRewardList as $minRank => $info){
            $message = Static_Data::getMessageById($info['message_id']);
            $rewardDetail = Static_Data::getRewardDetailInfo($message['reward_detail_id']);
            if($myRank >= $info['min_rank'] && $myRank <= $info['max_rank'] && $myPoints >= $info['limit_num']){
                $myReward = tt_get_view_rewards($rewardDetail['awards']);
            }
            $list[] = array(
                'min_rank'=>$info['min_rank'],
                'max_rank'=>$info['max_rank'],
                'limit_num'=>$info['limit_num'],
                'reward_list' => tt_get_view_rewards($rewardDetail['awards']),
            );
        }
        if(empty($myReward)){
            $myRank = 0;
        }
        $result = array(
            'list'=>$list,
            //我的排名与奖励
            'my_info'=>array(
              'rank'=>$myRank,
              'points'=>$myPoints,
              'reward_list'=>$myReward,
            ),
        );
        return $result;
    }

    /**
     * 积分赛排名发奖
     */
    public function cronSendPvePointsReward(){
        $finishPeriod = tt_monday_date_format(-1);

        $rankType = Constant_Param::RANK_REWARD_TYPE_PVE;
        $paramId = Constant_Param::SOLID_PARAMETER_PVE_MATCH_PARAM;
        $confParam = Static_Data::getParam($paramId, true);
        $staticRankRewardList = Static_Data::getRankRewardList($rankType, 0);
        if(empty($staticRankRewardList) || empty($confParam)) {
            return false;
        }
        $rankNum = 0;
        $rewardList = $minPointsList = array();
        foreach ($staticRankRewardList as $minRank => $info){
            for ($i = $info['min_rank']; $i<= $info['max_rank']; $i++){
                $rewardList[$i] = $info['message_id'];
                $minPointsList[$i] = $info['limit_num'];
            }
            if($info['max_rank'] > $rankNum){
                $rankNum = $info['max_rank'];
            }
        }
        $finishServerList = array();
        if($confParam['match_all_server']){
            $finishServerList[0] = 0;
        }else{
            $openServerList = Static_Data::getOpenServerList();
            foreach ($openServerList as $openServer){
                $finishServerList[$openServer['id']] = $openServer['id'];
            }
        }
        $uniqueUids = array();
        foreach ($finishServerList as $rankServerId){
            $scoreList = $this->redis->getPlayerPvePeriodWeekRank($rankServerId, $finishPeriod, $rankNum,false);
            if(empty($scoreList) || empty($rewardList)) {
                continue;
            }
            $lockKey = tt_create_rkey(array('PVE_MATCH_PERIOD_FINISH_SERVER_LOCK', $finishPeriod, $rankServerId));
            $lockResult = $this->addLock($lockKey, 86400 * 8, false);
            if(!$lockResult){
                continue;
            }
            $rank = 0;
            $nowTime = tt_time();
            foreach ($scoreList as $uid){
                Redis()->clear();
                if(!empty($uniqueUids[$uid])){
                    continue;
                }
                $rank ++;
                if(empty($minPointsList[$rank])){
                    break;
                }
                $playerPve = $this->redis->getPlayerPvePeriod($uid, $finishPeriod);
                if(!empty($playerPve['reward_time']) || empty($playerPve['points'])){
                    continue;
                }
                //不满足最低积分
                if($playerPve['points'] < $minPointsList[$rank]){
                    break;
                }
                $uniqueUids[$uid] = $uid;
                if(!empty($rewardList[$rank])){
                    $staticMessage = Static_Data::getMessageById($rewardList[$rank]);
                    M('User_Message')->setPlayerId($uid)->createPlayerMessage($staticMessage);
                    $this->redis->setPlayerPvePeriod($uid, $finishPeriod, array('rank'=>$rank,'reward_time'=>$nowTime), self::PERIOD_EXPIRE_SECONDS);
                    Redis()->commitMulti();
                }
            }
        }
        return true;
    }

    /**
     * 获取单日比赛列表(按比赛场次倒序)
     * @param int $checkDay
     * @return array
     */
    public function matchList($checkDay = 0){
        if(!$checkDay){
            $checkDay = date("Ymd");
        }
        $nowTime = tt_time();
        $dayList = $list = array();
        for ($i = 0; $i <= 6; $i++){
            $dayTime = strtotime($this->period) + 86400 * $i;
            if($dayTime > $nowTime){
                break;
            }
            $day = date("Ymd", $dayTime);
            $dayList[$day] = $dayTime;
        }
        //按场次倒序
        $matchList = $this->redis->getDayMatchList($this->uid, $checkDay);
        if($matchList){
            $matchExpireTime = $nowTime - Constant_Param::FIGHT_REPORT_EXPIRE_SECONDS;
            foreach ($matchList as $matchId){
                $matchInfo = Redis('Match')->getMatchInfo($matchId);
                if(empty($matchInfo)){
                    continue;
                }
                $hostPlayerInfo = M('User_Fight')->showPlayerInfo($matchInfo['host_player_id'], Model_User_Lineup::LINEUP_TYPE_PVE);
                $guestPlayerInfo = M('User_Fight')->showPlayerInfo($matchInfo['guest_player_id'], Model_User_Lineup::LINEUP_TYPE_PVE);
                $matchInfo['host_player'] = $hostPlayerInfo;
                $matchInfo['guest_player'] = $guestPlayerInfo;
                //战报是否过期
                $matchInfo['is_fight'] = 0;
                if($matchInfo['start_time'] > $matchExpireTime){
                    $matchInfo['is_fight'] = 1;
                }
                $list[] = $matchInfo;
            }
        }
        $playerPveDay = $this->redis->getPlayerPveDay($this->uid, $checkDay, array("points"));
        $result = array(
            'list'=>$list,
            'day_list'=>$dayList,
            'select_day'=>$checkDay,
            'points'=>!empty($playerPveDay['points'])?$playerPveDay['points']:0,
        );
        return $result;
    }

    /**
     * @desc 更新积分赛红点
     * @return array
     * @throws Exception
     */
    public function queueUpdateFlag(){
        //功能未开启 没有红点
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_PVE)) {
            return false;
        }
        $lastCheckTime = Redis("Player")->getPlayerCheckTime($this->uid, 'pve');
        $todayTime = strtotime(date("Ymd"));
        $readFlag =  $lastCheckTime < $todayTime ?1:0;
        $result = array(
            'day'=>$this->dailyRewardIndex(1),
            'points'=>$this->getPointsRewardList(1),
        );
        $unWatchNum = M('User_Ad')->unWatchNum(Model_User_Ad::AD_PVE_TYPE);
        $result['flag'] = $readFlag + $result['day'] + $result['points'] + $unWatchNum;
        //更新红点
        M('User_Flag')->setPlayerFlag(['pve' => $result]);
        Redis()->commitMulti();
        return array(
            'pve' => $result,
        );
    }

    /**
     * 被匹配的玩家积分更新
     * @param $fightUid
     * @param $today
     * @param $newMatchId
     * @param $nowTime
     * @param $initPoints
     * @param $matchAddPoints
     * @return int
     * @throws Exception
     */
    public function addFightPlayerPoints($fightUid, $today, $newMatchId,$nowTime,$initPoints,$matchAddPoints){
        //单个 uid 积分加锁
        $lockKey = tt_create_rkey(array('pve_fight_uid_lock', $fightUid));
        $lockRes = $this->addLock($lockKey);
        if(!$lockRes){
            E(Constant_Status::PLAYER_LOCKED);
        }
        //更新被匹配玩家积分
        $fightPlayerPeriod = $this->redis->getPlayerPvePeriod($fightUid, $this->period, array());
        if($fightPlayerPeriod){
            $fightPlayerPeriod['last_day'] = $today;
        }else{
            $fightPlayerPeriod = array(
                'player_id'=>$fightUid,
                'period'=>$this->period,
                'points'=>$initPoints,
                'last_day'=> $today,
                'win'=>0,
                'lose'=>0,
                'create_time'=>$nowTime,
                'update_time'=>0,
                'rank'=>0,
                'reward_time'=>0,
            );
        }
        $beforePoints = $fightPlayerPeriod['points'];
        $fightPlayerPeriod['points'] += $matchAddPoints;
        if($fightPlayerPeriod['points'] < 0){
            $fightPlayerPeriod['points'] = 0;
        }
        $this->redis->setPlayerPvePeriod($fightUid, $this->period, $fightPlayerPeriod, self::PERIOD_EXPIRE_SECONDS);

        //本周排名++(积分一样，按时间)
        $periodDiffSec = strtotime($this->period) + 86400 * 7 - $nowTime;
        if($periodDiffSec <= 0){
            $periodDiffSec = 1;
        }
        $periodScore = sprintf("%07d", $fightPlayerPeriod['points']) . sprintf("%06d", $periodDiffSec);
        $periodScore = intval($periodScore);
        $this->redis->addPlayerPvePeriodWeekRank($this->serverId, $this->period, $fightUid, $periodScore, self::PERIOD_EXPIRE_SECONDS);
        $this->redis->addPlayerPvePeriodWeekRank(0, $this->period, $fightUid, $periodScore, self::PERIOD_EXPIRE_SECONDS);
        //玩家赛程++
        $this->redis->addDayMatchList($fightUid, $today, $newMatchId, $nowTime, self::PERIOD_EXPIRE_SECONDS);
        return array($beforePoints, $fightPlayerPeriod['points']);
    }

    //获取昨日排名奖励
    public function getLastDayRankReward($flag = 0){
        $nowTime = tt_time();
        $lastDay = date("Ymd", $nowTime - 86400);
        $lastRankDay = $lastDay."0";
        $playerPveDay = $this->redis->getPlayerPveDay($this->uid, $lastDay);
        $rankServerId = $this->serverId;
        $result = array(
            'reward_info'=>array(),
            'rank'=>0,
            'points'=>$this->redis->getPlayerPeriodScore($rankServerId, $lastRankDay, $this->uid),
        );
        $myRank = $this->redis->getPlayerPeriodRank($rankServerId, $lastRankDay, $this->uid);
        if(empty($myRank) || empty($result['points'])){
            if($flag){
                return 0;
            }
            return $result;
        }
        $result['rank'] = $myRank;
        $rewardId = array();
        foreach ($staticRankRewardList as $minRank => $info){
            for ($i = $info['min_rank']; $i<= $info['max_rank']; $i++){
                $rewardList[$i] = $info['reward_detail_id'];
                $minPointsList[$i] = $info['limit_num'];
                if($myRank == $i && $result['points'] >= $info['limit_num']){
                    $rewardId = $info['reward_detail_id'];
                    break 2;
                }
            }
        }
        if(empty($rewardId)){
            if($flag){
                return 0;
            }
            return $result;
        }
        //已领奖
        if(!empty($playerPveDay['rank_reward_time'])){
            if($flag){
                return 0;
            }
            return $result;
        }
        if($flag){
            return 1;
        }
        $reward = Static_Data::getRewardDetailInfo($rewardId);
        $result['reward_info'] = tt_get_view_rewards($reward['awards']);
        return $result;
    }

    //领取昨日排名奖励
    public function receiveLastDayRankReward(){
        $this->addLock();
        $nowTime = tt_time();
        $lastDay = date("Ymd", $nowTime - 86400);
        $lastRankDay = $lastDay."0";
        $playerPveDay = $this->redis->getPlayerPveDay($this->uid, $lastDay, array());
        //已领奖
        if(!empty($playerPveDay['rank_reward_time'])){
            E(Constant_Status::DEADLINE_TARGET_RECEIVED);
        }
        $rankServerId = $this->serverId;

        $myRank = $this->redis->getPlayerPeriodRank($rankServerId, $lastRankDay, $this->uid);
        $myPoints = $this->redis->getPlayerPeriodScore($rankServerId, $lastRankDay, $this->uid);
        if(empty($myRank) || empty($myPoints) || $myPoints <= 0){
            E(Constant_Status::DEADLINE_TARGET_SHORT);
        }
        $rewardId = array();
        foreach ($staticRankRewardList as $minRank => $info){
            for ($i = $info['min_rank']; $i<= $info['max_rank']; $i++){
                $rewardList[$i] = $info['reward_detail_id'];
                $minPointsList[$i] = $info['limit_num'];
                //满足排名最小积分
                if($myRank == $i && $myPoints >= $info['limit_num']){
                    $rewardId = $info['reward_detail_id'];
                    break 2;
                }
            }
        }
        if(empty($rewardId)){
            E(Constant_Status::DEADLINE_TARGET_SHORT);
        }
        $exchange = array();
        $staticRewardDetail = Static_Data::getRewardDetailInfo($rewardId);
        tt_reward_to_exchange($staticRewardDetail['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        //保存领奖信息
        $this->redis->setPlayerPveDay($this->uid, $lastDay, array('rank'=>$myRank,'period_day_points'=>$myPoints, 'rank_reward_time'=>$nowTime), self::DAY_EXPIRE_SECONDS);
        $result = array(
            'exchange' => $exchangeResult,
        );
        return $result;
    }


}
