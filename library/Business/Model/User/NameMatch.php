<?php
/**
 * 冠名比赛
 */
class Model_User_NameMatch extends Model_User_Base{
    /** @var Model_Redis_SeasonLink $redis */
    private $redis;
    public function __construct() {
        parent::__construct();
        $this->redis = Redis('NameMatch');
    }
    //普通竞价
    const BID_TYPE_COMMON = 1;
    //一口价
    const BID_TYPE_FINAL = 2;


    /**
     * 冠名坑位列表
     */
    public function nameMatchList($isNext = 0){
        $nameConf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SEASON_NAME_PARAM, true);
        if(empty($nameConf['num'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $today = date("Ymd");
        $namePeriod = tt_monday_date_format();
        if($isNext){
            $nextDayTime = strtotime($today) + 86400;
            $nameDay = date("Ymd", $nextDayTime);
            if(date("N", $nextDayTime) == 7){
                $namePeriod = tt_monday_date_format(1);
            }
        }else{
            $nameDay = $today;
        }
        $list = array();
        for ($num =1; $num <=$nameConf['num']; $num ++){
            $nameDetail = $this->redis->getNameMatchInfo($this->serverId, $nameDay, $num);
            $tmp = array(
                'num'=>$num,
                'player_info'=>array(),
            );
            //有玩家竞价
            if(!empty($nameDetail['player_id'])){
                $tmp['player_info'] = M('User_Fight')->showPlayerInfo($nameDetail['player_id'], Model_User_Lineup::LINEUP_TYPE_SEASON);
                $tmp['cost'] = $nameDetail['cost'];
                $tmp['bid_type'] = $nameDetail['bid_type'];
                if(!empty($nameDetail['match_id'])){
                    $tmp['match_info'] = $this->buildMatchInfo($nameDetail['match_id']);
                }
            }
            $list[] = $tmp;
        }
        //是否加入赛季
        $seasonTeamId = Redis("Season")->getPlayerSeasonTeam($this->uid, Model_User_Season::COMMON_TYPE, $namePeriod);
        $seasonOut = 0;
        if(!empty($seasonTeamId)){
            $seasonTeamInfo = Redis("Season")->getSeasonTeamInfo($seasonTeamId, ['season_id', 'out_round', 'mid_out_round']);
            if(!empty($seasonTeamInfo['out_round']) && !empty($seasonTeamInfo['mid_out_round'])){
                $seasonOut = 1;
            }
        }
        $result = array(
            'list'=>$list,
            'name_day'=>$nameDay,
            'param_data'=>$nameConf,
            'name_period'=>$namePeriod,
            'season_team_id'=>(int)$seasonTeamId,
            'season_out'=>$seasonOut,
        );
        return $result;
    }

    /**
     * 单场比赛信息
     * @param $matchId
     * @return mixed
     */
    public function buildMatchInfo($matchId){
        $matchInfo = M('User_Season')->showMatchInfo($matchId);
        $today = date("Ymd");
        $matchInfo['is_subscribe'] = (int)$this->redis->getSubscribeScore($this->uid, $today, $matchId);
        return $matchInfo;
    }

    /**
     * 冠名竞价记录
     * @param $nameDay
     * @param $num
     * @return array
     */
    public function nameHistoryList($num, $isNext = 0){
        $list = array();
        $nameDay = $today = date("Ymd");
        if($isNext){
            $nameDay = date("Ymd", strtotime($today) + 86400);
        }
        $history = $this->redis->getNameMatchHistory($this->serverId, $nameDay, $num);
        if(!empty($history)){
            foreach ($history as $member){
                list($playerId, $cost, $bidType, $time) = explode(":", $member);
                $list[] = array(
                    'player_info'=>M('User_Fight')->showPlayerInfo($playerId, Model_User_Lineup::LINEUP_TYPE_SEASON),
                    'cost'=>$cost,
                    'bid_type'=>$bidType,
                    'time'=>$time,
                );
            }
        }
        $result = array(
            'list'=>$list,
        );
        return $result;
    }

    /**
     * 冠名竞价
     * @param $num
     * @param $bidType
     * @return array
     * @throws Exception
     */
    public function nameBid($num, $bidType){
        $nameConf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SEASON_NAME_PARAM, true);
        if(empty($nameConf['num']) || empty($nameConf['start_hour']) || empty($nameConf['end_hour'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        if(!tt_is_int($num) || $num <= 0 || $num > $nameConf['num']){
            E(Constant_Status::PARAM_ERROR);
        }
        if(!tt_is_int($bidType) || !in_array($bidType, array(self::BID_TYPE_COMMON, self::BID_TYPE_FINAL))){
            E(Constant_Status::PARAM_ERROR);
        }
        $today = date("Ymd");
        $nameDay = date("Ymd", strtotime($today) + 86400);
        $messageDay = date("Y/m/j", strtotime($nameDay));
        $dateH = date("H");
        if($dateH < $nameConf['start_hour']){
            E(Constant_Status::NAME_MATCH_BID_NOT_START);
        }
        if($dateH >= $nameConf['end_hour']){
            E(Constant_Status::NAME_MATCH_BID_END);
        }
        $nameDetail = $this->redis->getNameMatchInfo($this->serverId, $nameDay, $num);
        if(!empty($nameDetail['match_id'])){
            E(Constant_Status::NAME_MATCH_BID_END);
        }
        //当前竞价人为本人
        if(!empty($nameDetail['player_id']) && $nameDetail['player_id'] == $this->uid){
            E(Constant_Status::NAME_MATCH_LAST_BID_SELF);
        }
        //当前竞价已达最高价
        if((!empty($nameDetail['bid_type']) && $nameDetail['bid_type'] == self::BID_TYPE_FINAL) || (!empty($nameDetail['cost']) && $nameDetail['cost'] >= $nameConf['cost_max_num'])){
            E(Constant_Status::NAME_MATCH_LAST_BID_FINAL);
        }
        $times = empty($nameDetail['times'])?0:$nameDetail['times'];
        if($bidType == self::BID_TYPE_FINAL){
            $playerCostNum = $nameConf['cost_max_num'];
        }else{
            $playerCostNum = $nameConf['cost_init'] + $times * $nameConf['cost_raise'];
        }
        if(empty($playerCostNum) || $playerCostNum <= 0){
            E(Constant_Status::CONFIG_ERROR);
        }
        $nowTime = tt_time();
        //加锁
        $lockKey = tt_create_rkey(array($this->serverId, $nameDay, $num));
        $lockRes = $this->addLock($lockKey);
        if(!$lockRes){
            E(Constant_Status::PLAYER_LOCKED);
        }
        $exchange = array();
        tt_cost_to_exchange(array(array($nameConf['cost_type'], 0 , abs($playerCostNum))), $exchange);
        $updateArr = array(
            'player_id'=>$this->uid,
            'times'=>$times + 1,
            'cost'=>$playerCostNum,
            'bid_type'=>$bidType,
            'last_time'=>$nowTime,
        );
        //一口价 或者 系统最高竞价, 直接结算
        if($bidType == self::BID_TYPE_FINAL || $playerCostNum >= $nameConf['cost_max_num']){
            Yaf_Dispatcher::getInstance()->getRequest()->setActionName("finalNameBid");
            $updateArr['finish_time'] = $nowTime;
            if(!empty($nameConf['success_message'])){
                $successMessage = Static_Data::getMessageById($nameConf['success_message']);
                M('User_Message')->createPlayerMessage($successMessage, array($messageDay, $num, $playerCostNum));
            }
        }
        $exchangeResult = M('User_Player')->exchange($exchange);
        $expireSeconds = 86400 * 5;
        $this->redis->setNameMatchInfo($this->serverId, $nameDay, $num, $updateArr, $expireSeconds);
        $member = tt_create_rkey(array($this->uid, $playerCostNum, $bidType, $nowTime));
        //总消耗 + 时间戳排序
        $timeScore = tt_rank_decimal($nowTime);
        $addScore =  $playerCostNum + $timeScore;
        $this->redis->addNameMatchHistory($this->serverId, $nameDay, $num, $addScore, $member, $expireSeconds);
        //竞价日志++
        M('Common_Tracer')->trace(Model_Common_Tracer::NAME_MATCH_BID , $this->uid, $num, $this->serverId, array($nameDay, $bidType, $playerCostNum));
        $returnExchangeResult = array();
        //归还上一位竞价玩家消耗的钻石
        if(!empty($nameDetail['player_id'])){
            $returnMessage = Static_Data::getMessageById($nameConf['return_message']);
            M('User_Message')->setPlayerId($nameDetail['player_id'])->createPlayerMessage($returnMessage, array($messageDay, $num, $nameDetail['cost']));
            //扣除玩家资源
            $returnExchange = array();
            tt_reward_to_exchange(array(array($nameConf['cost_type'] , 0 , $nameDetail['cost'])), $returnExchange);
            $returnExchangeResult = M('User_Player')->setPlayerId($nameDetail['player_id'])->exchange($returnExchange, 1);
        }
        $result = array(
            'exchange' => $exchangeResult,
            'return_exchange'=>$returnExchangeResult,
        );
        return $result;
    }

    /**
     * 设置冠名位的比赛, 一旦添加不能修改
     * @param $matchId
     * @param $num
     * @return array
     * @throws Exception
     */
    public function setMatch($matchId, $num){
        $this->addLock();
        $nameConf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SEASON_NAME_PARAM, true);
        if(empty($nameConf['num']) || empty($nameConf['match_type']) || empty($nameConf['name_heat'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        if(!tt_is_int($num) || !tt_is_int($matchId) || $num <= 0 || $num > $nameConf['num']){
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        $nameDay = $today = date("Ymd");
        $nameDetail = $this->redis->getNameMatchInfo($this->serverId, $nameDay, $num);
        //查无冠名位
        if(empty($nameDetail['player_id']) || $nameDetail['player_id'] != $this->uid){
            E(Constant_Status::NAME_MATCH_POS_EMOPTY);
        }
        //已经添加过比赛后不能修改
        if(!empty($nameDetail['match_id'])){
            E(Constant_Status::NAME_MATCH_EXISTS);
        }
        $matchInfo = Redis("Match")->getMatchInfo($matchId, ['type', 'start_time', 'host_id', 'guest_id' ,'matches']);
        //只能自己参与的赛季的赛事，且已经生成的，比赛完 或没完都可以
        //比赛时间只能是今天
        if(empty($matchInfo['start_time']) || date("Ymd", $matchInfo['start_time']) != $today || !empty($matchInfo['matches'])){
            E(Constant_Status::NAME_MATCH_MATCH_ERROR);
        }
        if(empty($matchInfo['type']) ||  !in_array($matchInfo['type'], $nameConf['match_type'])){
            E(Constant_Status::NAME_MATCH_MATCH_ERROR);
        }
        //赛季比赛
        if($matchInfo['type'] == Model_User_Fight::FIGHT_TYPE_SEASON){
             $hostSeason = Redis("Season")->getSeasonTeamInfo($matchInfo['host_id'], array("player_id"));
             $guestSeason = Redis("Season")->getSeasonTeamInfo($matchInfo['guest_id'], array("player_id"));
             if($this->uid != $hostSeason['player_id'] && $this->uid != $guestSeason['player_id']){
                 E(Constant_Status::NAME_MATCH_MATCH_ERROR);
             }
        }
        $updateArr = array(
            'match_id'=>$matchId,
            'match_type'=>$matchInfo['type'],
        );
        $expireSeconds = 86400 * 5;
        $this->redis->setNameMatchInfo($this->serverId, $nameDay, $num, $updateArr, $expireSeconds);
        //增加比赛热度
        M("User_SeasonLink")->addHeat(Model_User_Fight::FIGHT_TYPE_SEASON, $matchId, $nameConf['name_heat'], $nowTime);
        //冠名比赛
        Redis('Match')->setMatchInfo($matchId, ['is_name_match' => $this->uid]);
        $result = array(
            'match_id'=>$matchId,
        );
        return $result;
    }

    /**
     * 订阅赛事大厅的比赛
     * @param $matchId
     * @return array
     * @throws Exception
     */
    public function subscribeMatch($matchId){
        $this->addLock();
        $nameConf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SEASON_NAME_PARAM, true);
        //单日上限
        if(empty($nameConf['max_subscribe'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $today = date("Ymd");
        $addList = $this->redis->getSubscribeMatchList($this->uid, $today, true);
        if(!empty($addList[$matchId])){
            E(Constant_Status::SUBSCRIBE_MATCH_EXISTS);
        }
        if(count($addList) >= $nameConf['max_subscribe']){
            E(Constant_Status::SUBSCRIBE_MATCH_MAX);
        }
        $matchInfo = Redis("Match")->getMatchInfo($matchId, ['start_time', 'matches']);
        //比赛时间只能是今天
        if(empty($matchInfo['start_time']) || date("Ymd", $matchInfo['start_time']) != $today || !empty($matchInfo['matches'])){
            E(Constant_Status::NAME_MATCH_MATCH_ERROR);
        }
        $expireSeconds = 86400 * 3;
        $this->redis->setSubscribeMatchList($this->uid, $today, $matchId, $expireSeconds);
        $result = array(
            'match_id'=>$matchId,
        );
        return $result;
    }

    /**
     * 取消订阅赛事大厅的比赛
     * @param $matchId
     * @return array
     * @throws Exception
     */
    public function unSubscribeMatch($matchId){
        $this->addLock();
        $today = date("Ymd");
        $addList = $this->redis->getSubscribeMatchList($this->uid, $today, true);
        if(empty($addList[$matchId])){
            E(Constant_Status::NAME_MATCH_MATCH_ERROR);
        }
        $this->redis->remSubscribeMatchList($this->uid, $today, $matchId);
        $result = array(
            'match_id'=>$matchId,
        );
        return $result;
    }

    /**
     * 一键取消全部订阅赛事大厅的比赛
     * @param $matchId
     * @return array
     * @throws Exception
     */
    public function oneKeyUnSubscribeMatch(){
        $this->addLock();
        $today = date("Ymd");
        $this->redis->delSubscribeMatchList($this->uid, $today);
        $result = array(
        );
        return $result;
    }

    /**
     * 我的订阅比赛列表
     * @return array
     * @throws Exception
     */
    public function subscribeMatchList(){
        $nameConf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SEASON_NAME_PARAM, true);
        //单日上限
        if(empty($nameConf['max_subscribe'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $list = array();
        $today = date("Ymd");
        $addList = $this->redis->getSubscribeMatchList($this->uid, $today, false);
        if(!empty($addList)){
            $matchInfos = Redis('SeasonLink')->getMatchInfos(Model_User_Fight::FIGHT_TYPE_SEASON, $addList, ['heat']);
            foreach ($addList as $k => $matchId){
                $matchInfo = $this->buildMatchInfo($matchId);
                $matchInfo['heat'] = (int)$matchInfos[$k]['heat'];
                $list[] = $matchInfo;
            }
        }
        $result = array(
            'list'=>$list,
            'max_num'=>$nameConf['max_subscribe'],
        );
        return $result;
    }

    /**
     * 分享比赛
     * @param $matchId
     * @return array
     * @throws Exception
     */
    public function getShareMatchCode($matchId){
        $this->addLock();
        $nowTime = tt_time();
        $today = date("Ymd");
        $todayTime = strtotime($today);
        $nameConf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SEASON_NAME_PARAM, true);
        if(empty($nameConf['max_share'])  || empty($nameConf['player_max_share'])  || !isset($nameConf['share_cd_seconds'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $dayList = $this->redis->getPlayerShareMatchList($this->uid, $today, true);
        $lastTime = !empty($dayList) ?current($dayList):0;
        $lastTime = intval($lastTime);
        $cdSeconds = $lastTime ?$lastTime + intval($nameConf['share_cd_seconds']) - $nowTime:0;
        if($cdSeconds < 0){
            $cdSeconds = 0;
        }
        $matchInfo = Redis("Match")->getMatchInfo($matchId, ['start_time', 'matches']);
        if(empty($matchInfo['start_time']) || date("Ymd", $matchInfo['start_time']) != $today || !empty($matchInfo['matches'])){
            E(Constant_Status::SHARE_MATCH_MAX);
        }
        //此分享码 不带分享的玩家信息，一场比赛唯一一个码
        $shareCode = tt_get_share_unique_code($matchId, 0);
        $str = tt_create_rkey(array($matchId, 0));
        $expireSeconds = 86400 * 3;
        $this->redis->addDayShareMatch($this->serverId, $today, $shareCode, $str, $expireSeconds);
        $result = array(
            'count'=>count($dayList),
            'max_count'=>$nameConf['player_max_share'],
            'cd_seconds' => $cdSeconds,
            'code'=>$shareCode,
        );
        return $result;
    }


    /**
     * 分享比赛
     * @param $matchId
     * @return array
     * @throws Exception
     */
    public function shareMatch($matchId, $type = 0){
        $this->addLock();
        $nowTime = tt_time();
        $today = date("Ymd");
        $todayTime = strtotime($today);
        $nameConf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SEASON_NAME_PARAM, true);
        if(empty($nameConf['max_share'])  || empty($nameConf['player_max_share'])  || !isset($nameConf['share_cd_seconds'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $dayList = $this->redis->getPlayerShareMatchList($this->uid, $today, true);
        //单日上限
        if(count($dayList) >= $nameConf['player_max_share']){
            E(Constant_Status::SHARE_MATCH_MAX);
        }
        $lastTime = !empty($dayList) ?current($dayList):0;
        //CD冷却中
        if($lastTime && $lastTime > $nowTime - $nameConf['share_cd_seconds']){
            E(Constant_Status::SHARE_MATCH_CD);
        }
        $matchInfo = Redis("Match")->getMatchInfo($matchId);
        if(empty($matchInfo['start_time']) || date("Ymd", $matchInfo['start_time']) != $today || !empty($matchInfo['matches'])){
            E(Constant_Status::NAME_MATCH_MATCH_ERROR);
        }
        $expireSeconds = 86400 * 3;
        $shareCode = tt_get_share_unique_code($matchId, $this->uid);
        //同一场比赛分享多次 次数算多次
        $playerMember = tt_create_rkey(array($shareCode, count($dayList)));
        $this->redis->addPlayerShareMatchList($this->uid, $today, $playerMember, $nowTime, $expireSeconds);
        if(!$type){
            //分享到赛事大厅
            $serverMember = $shareCode;
            $this->redis->addServerShareMatchList($this->serverId, $today, $serverMember, $nowTime, $nameConf['max_share'], $expireSeconds);
        }else{
            //分享到联盟频道
            $matchLinkInfo = Redis('SeasonLink')->getMatchInfo(Model_User_Fight::FIGHT_TYPE_SEASON, $matchId, ['heat']);
            M('User_Society')->chatShare($matchId, ['heat' => (int)$matchLinkInfo['heat']]);
        }
        $str = tt_create_rkey(array($matchId, $this->uid));
        $this->redis->addDayShareMatch($this->serverId, $today, $shareCode, $str, $expireSeconds);
        //分享比赛日志++
        M('Common_Tracer')->trace(Model_Common_Tracer::SHARE_MATCH , $this->uid, count($dayList) + 1, $matchId, array($this->serverId, $type));
        $result = array(
            'match_id'=>$matchId,
            'code'=>$shareCode,
        );
        return $result;
    }

    /**
     * 获取分享比赛列表
     * @return array
     */
    public function getShareMatchList($pageCount, $lastIndexId = ''){
        $today = date("Ymd");
        $list = array();
        $start = 0;
        $isLastPage = 1;
        if($lastIndexId){
            $start = $this->redis->getServerShareMatchRank($this->serverId, $today, $lastIndexId);
        }
        $lastId = '';
        $shareList = $this->redis->getServerShareMatchList($this->serverId, $today, $start, -1, true);
        if($shareList){
            foreach ($shareList as $code=>$shareTime){
                if(count($list) < $pageCount){
                    $str = $this->redis->getDayShareMatch($this->serverId, $today, $code);
                    if(empty($str)){
                        continue;
                    }
                    list($matchId, $sharePlayerId) = explode(":", $str);
                    if(empty($matchId) || empty($sharePlayerId)){
                        continue;
                    }
                    $matchInfo = $this->buildMatchInfo($matchId);
                    $matchLinkInfo = Redis('SeasonLink')->getMatchInfo(Model_User_Fight::FIGHT_TYPE_SEASON, $matchId, ['heat']);
                    $matchInfo['heat'] = (int)$matchLinkInfo['heat'];
                    $list[] = array(
                        'match_info'=>$matchInfo,
                        'share_player'=>M('User_Fight')->showPlayerInfo($sharePlayerId, Model_User_Lineup::LINEUP_TYPE_SEASON),
                        'share_time'=>$shareTime
                    );
                    $lastId = $code;
                }else{
                    $isLastPage = 0;
                    break;
                }
            }
        }
        $result = array(
            'list'=>$list,
            'last_id'=>$lastId,
            'is_last_page'=>$isLastPage,
        );
        return $result;
    }

    /**
     * 联盟赛事(玩家所在公会成员(除自己外)直播中的比赛)
     */
    public function seasonLiveMatchList(){
        $list = array();
        $societyId = M("User_Society")->getPlayerSocietyId();
        if(empty($societyId)){
            return $list;
        }
        $period = tt_monday_date_format();
        //获取联盟玩家列表
        $societyPlayerList = Redis('Society')->getSocietyPlayerList($societyId);
        if(empty($societyPlayerList)) {
            return $list;
        }
        $seasonTeamList = array();
        $playerSocietyList = Redis('Society')->getPlayerSocietyInfoMore($societyPlayerList, array('player_id'));
        if (!empty($playerSocietyList)){
            foreach ($playerSocietyList as $playerSocietyRow){
                //排除本人
                if (empty($playerSocietyRow['player_id']) || $playerSocietyRow['player_id'] == $this->uid){
                    continue;
                }
                $seasonTeamId = Redis("Season")->getPlayerSeasonTeam($playerSocietyRow['player_id'], Model_User_Season::COMMON_TYPE, $period);
                if (!$seasonTeamId) {
                    continue;
                }
                $seasonTeamList[] = $seasonTeamId;
            }
        }
        if(empty($seasonTeamList)){
            return $list;
        }
        $today = date("Ymd");
        $queueSeasonCount = C('DAEMON.services.queue_fight');
        for($queueCount = 0; $queueCount < $queueSeasonCount; $queueCount ++){
            $matchIds = Redis('Match')->getGroupMatchLiveList(Model_User_Fight::FIGHT_TYPE_SEASON, $queueCount);
            if(!empty($matchIds)){
                $matchList = Redis('Match')->getMatchList($matchIds, ['host_id', 'guest_id','start_time', 'status', 'report_id', 'is_fight', 'is_name_match']);
                //只看直播中的比赛
                foreach ($matchList as $idx => $matchInfo) {
                    if($matchInfo['status'] != Model_User_Season::MATCH_STATUS_2){
                        continue;
                    }
                    if(date("Ymd", $matchInfo['start_time']) != $today){
                        continue;
                    }
                    if(!in_array($matchInfo['host_id'], $seasonTeamList) && !in_array($matchInfo['guest_id'], $seasonTeamList)){
                        continue;
                    }
                    $matchInfo = $this->buildMatchInfo($matchIds[$idx]);
                    $matchLinkInfo = Redis('SeasonLink')->getMatchInfo(Model_User_Fight::FIGHT_TYPE_SEASON, $matchIds[$idx], ['heat']);
                    $matchInfo['heat'] = (int)$matchLinkInfo['heat'];
                    $list[] = array(
                        'match_info'=>$matchInfo,
                    );
                }
            }
        }
        $result = array(
            'list'=>$list,
        );
        return $result;
    }

    /**
     * 根据分享码获取比赛信息
     * 昨天 + 今天
     * @param $code
     * @return array
     * @throws Exception
     */
    public function getMatchByShareCode($code){
        $this->addLock();
        $today = date("Ymd");
        $lastDay = date("Ymd", strtotime($today) - 86400);
        $str = $this->redis->getDayShareMatch($this->serverId, $today, $code);
        if(empty($str)){
            $str = $this->redis->getDayShareMatch($this->serverId, $lastDay, $code);
            if(empty($str)){
                E(Constant_Status::SHARE_CODE_ERROR);
            }
        }
        list($matchId, $sharePlayerId) = explode(":", $str);
        if(empty($matchId)){
            E(Constant_Status::SHARE_CODE_ERROR);
        }
        $matchInfo = $this->buildMatchInfo($matchId);
        if(date("Ymd", $matchInfo['start_time']) != $today && date("Ymd", $matchInfo['start_time']) != $lastDay){
            E(Constant_Status::SHARE_CODE_ERROR);
        }
        $matchInfo['match_id'] = $matchId;
        $matchInfo['report_id'] = (int)$matchInfo['report_id'];
        $matchInfo['is_fight'] = (int)$matchInfo['is_fight'];
        $result = array(
            'match_info'=>$matchInfo,
            'share_player'=>$sharePlayerId?M('User_Fight')->showPlayerInfo($sharePlayerId, Model_User_Lineup::LINEUP_TYPE_SEASON):array(),
        );
        return $result;
    }

    /**
     * 结算昨日竞价
     */
    public function cronFinishNamebid(){
        $nameConf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SEASON_NAME_PARAM, true);
        if(empty($nameConf['num']) || empty($nameConf['cost_type']) || empty($nameConf['success_message'])){
            return false;
        }
        $successMessage = Static_Data::getMessageById($nameConf['success_message']);
        $nowTime = tt_time();
        $today = date("Ymd");
        //今天
        $nameDay = $today;
        $messageDay = date("Y/m/j", strtotime($nameDay));
        $openServerList = Static_Data::getOpenServerList();
        if(empty($openServerList) || empty($successMessage)){
            return false;
        }
        //结算锁
        $lockKey = tt_create_rkey(array('NAME_MATCH_DAY_FINISH_LOCK', $nameDay));
        $lockResult = $this->addLock($lockKey, 86400* 3, false);
        if(!$lockResult){
            return false;
        }
        $expireSeconds = 86400 * 5;
        foreach ($openServerList as $openServer) {
            $serverId = $openServer['id'];
            for ($num = 1; $num <= $nameConf['num']; $num ++){
                Redis()->clear();
                $nameDetail = $this->redis->getNameMatchInfo($serverId, $nameDay, $num);
                if(empty($nameDetail['player_id']) || empty($nameDetail['cost']) || !empty($nameDetail['finish_time'])){
                    continue;
                }
                //发送竞拍成功邮件
                M('User_Message')->setPlayerId($nameDetail['player_id'])->createPlayerMessage($successMessage, array($messageDay, $num, $nameDetail['cost']));
                //钻石消耗活动
                M('Common_Tracer')->resourceActivity(1, $nameConf['cost_type'], $nameDetail['player_id'], $nameDetail['cost'], $nowTime);
                $this->redis->setNameMatchInfo($serverId, $nameDay, $num, array('finish_time'=>$nowTime), $expireSeconds);
                Redis()->commitMulti();
            }
        }
        return true;
    }

}
