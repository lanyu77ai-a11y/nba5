<?php

/**
 * 排行榜单
 */
class Model_User_Arena extends Model_User_Base{

    /** @var Model_Redis_Tower $redis */

    const LEAGUE_TYPE_1 = 1;//小组赛
    const LEAGUE_TYPE_2 = 2;//淘汰赛

    const MAX_ROUND = 10;//冠军
    private $redis;
    private $bigServerId = 0;

    /**
     * 过期时间
     * @var int
     */
    private $expireTime = 86400 * 30;

    const SHOW_RANK_MAX_NUM = 100; // 展示前100名

    const MAX_MATCH_NUM = 100;//积分赛战报100名

    const DAY_REWARDED_1 = 1;//每日挑战次数
    const DAY_REWARDED_2 = 2;//每日人气
    const DAY_REWARDED_3 = 3;//单场人气
    const DAY_REWARDED_4 = 4;//每日连胜

    const SEASON_REWARD_TYPE_1 = 1;//积分赛类型奖励
    const SEASON_REWARD_TYPE_2 = 2;//热门挑战赛类型奖励
    const SEASON_REWARD_TYPE_3 = 3;//巅峰赛类型奖励

    public function __construct()
    {
        parent::__construct();
        $this->redis = Redis('Arena');
        $this->bigServerId = C('CENTER_CONFIG.server_id');
    }

    /**
     * 获取战力榜数据，跨服组装，生成竞技场段位
     * @return array|bool
     * @throws Exception
     */
    public function cronPlayerAbilityList() {
        $serverList = Static_Data::getServerList();
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ARENA, true);
        if (empty($config['season_level'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $nowTime = tt_time();
        $period = tt_month_third_monday();
        $preDay = date("Ymd",strtotime("-1 days",strtotime($period)));
        $day = date("Ymd");
        if($preDay != $day) {
            return false;
        }
        $periodIndex = $this->getPeriodIndex();

        $staticFunction = Static_Data::getFunctionInfo(Model_User_Function::SWITCH_ARENA);
        if(empty($staticFunction['state'])) {
            return false;
        }

        //加锁
        $lockKey = tt_create_rkey(['LOCK_ARENA_GET_PLAYER_LIST', $period, $periodIndex, $this->bigServerId, $day]);
        $lockResult = $this->addLock($lockKey, 86400, false);
        if(!$lockResult) {
            return false;
        }
        foreach ($serverList as $serverRow) {
            //本服赛季最高段位到达
            $seasonLevelList = Static_Data::getSeasonLevelList();
            $hasSeasonLevel = 0;
            foreach ($seasonLevelList as $seasonLevelId) {
                if($seasonLevelId < $config['season_level']) {
                    continue;
                }
                $hasList = Redis('Player')->getPlayerAbilityByLevelList($serverRow['id'], $seasonLevelId, 1);
                if(count($hasList) > 0) {
                    $hasSeasonLevel = 1;
                    break;
                }
            }
            if(empty($hasSeasonLevel)) {
                continue;
            }
            $start = 0;
            $count = 1000;
            while(true) {
                $playerList = Redis('Player')->getPlayerAbilityByLevelListBuyPage($serverRow['id'], 0, $start, $start + $count - 1);
                if(empty($playerList)) {
                    break;
                }
                //获取玩家名片信息，存入跨服缓存，战力
                $playerIds = array_values($playerList);
                $playerInfos = Redis('Player')->getPlayers($playerIds, array('expire_time', 'level'));
                $playerLineupTypeInfos = Redis('Lineup')->getPlayerLineupTypeInfos($playerIds, Model_User_Lineup::LINEUP_TYPE_STAGE, 0, ['lineup_id']);
                foreach ($playerIds as $k => $playerId) {
                    //过滤小于8天过期的玩家
                    if($playerInfos[$k]['expire_time'] - 8 * 86400 < $nowTime){
                        continue;
                    }

                    //球队等级
                    if($playerInfos[$k]['level'] < $staticFunction['type_param']){
                        continue;
                    }
                    $showPlayers = M('User_Season')->showPlayerInfoList(array($playerId), Model_User_Lineup::LINEUP_TYPE_STAGE, Model_User_Lineup::LINEUP_SUBTYPE_COMMON, array('society' => 1));
                    $showPlayer = $showPlayers[0];

                    if(empty($playerLineupTypeInfos[$k]['lineup_id'])) {
                        continue;
                    }
                    if(empty($showPlayer['society'])) {
                        $societyId = 0;
                    } else {
                        $societyId = $showPlayer['society']['society_id'];
                    }
                    $lineupInfo = M("User_Lineup")->setPlayerId($playerId)->copyLineupLoop(Model_User_Lineup::LINEUP_TYPE_STAGE, Model_User_Lineup::LINEUP_TYPE_ARENA_PVE);
                    if(empty($lineupInfo)) {
                        continue;
                    }
                    $showPlayer['lineup_id'] = $lineupInfo['lineup_info']['id'];
                    $this->redis->setPlayerInfo($this->bigServerId, $playerId, $showPlayer);
                    //写入战力
                    $lineupAbility = $lineupInfo['lineup_info']['ability'];
                    $lineupTypeAbility[0] = $lineupAbility;
                    $this->redis->addPlayerArenaLineupAbility($period, $periodIndex, $this->bigServerId, $playerId, Model_User_Lineup::LINEUP_TYPE_ARENA_PVE, json_encode($lineupTypeAbility));
                    //玩家阵容类型对应ID
                    $playerStr = $this->bigServerId . ':' . $playerId;
                    $this->redis->addLineupIdForLineupType($period, $periodIndex, $playerStr, Model_User_Lineup::LINEUP_TYPE_ARENA_PVE, Model_User_Lineup::LINEUP_SUBTYPE_COMMON, $showPlayer['lineup_id']);

                    //写入跨服 所有玩家战力集合
                    $playerSocietyKey = tt_create_rkey(array($this->bigServerId, $playerId, $societyId));
                    $this->redis->addAllPlayerList($period, $periodIndex, $playerSocietyKey, $lineupAbility);
                    Redis()->commitMulti();

                }
                $start += $count;
            }
        }

        //更新完成写入标识
        $this->redis->setArenaStatus($period, $periodIndex, array('cron_game_all_player_list_' . $this->bigServerId => tt_time()), $this->expireTime);
        Redis()->commitMulti();
        return true;

    }

    /**
     * 获取批次
     * @param $period
     * @return false|void
     */
    private function getPeriodIndex() {
        $periodIndex = 0;
        $templateList = $this->getTemplateList();
        if(!empty($templateList)){
            foreach ($templateList as $template){
                $templateServerList = json_decode($template['server_list'] , true);
                if(empty($templateServerList)){
                    continue;
                }
                if(in_array($this->bigServerId, $templateServerList)) {
                    $periodIndex = $template['period_index'];
                    break;
                }
            }
        }
        return $periodIndex;
    }

    public function getTemplateList(){
        $res = [];
        //生成模板
        $templateList = Static_CrossData::getArenaTemplateList();
        if(empty($templateList)){
            return $res;
        }

        //默认模版
        $defaultList = [];
        //指定时间范围模版
        $appointList = [];
        foreach ($templateList as $row){
            if (!empty($row['is_default'])){
                $defaultList[] = $row;
            }else{
                $appointList[] = $row;
            }
        }

        return !empty($appointList) ? $appointList : $defaultList;
    }

    /**
     * 竞技场首页
     * @return array
     * @throws Exception
     */
    public function getArenaIndex() {
        $this->getArenaStatus();
        $period = tt_month_third_monday();
        $startTime = strtotime($period);
        $endTime = strtotime("+6 days", strtotime($period)) + 86400 - 1;
        $day = date("Ymd");
        //消耗
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ARENA, true);
        if(empty($paramData['cost_item_id']) || empty($paramData['cost_num'])) {
            E(Constant_Status::CONFIG_ERROR);
        }
        //获取玩家道具数量
        $itemNum = M('User_PlayerBag')->getItemNum($paramData['cost_item_id'], $this->uid);

        $periodIndex = $this->getPeriodIndex();

        //获取积分
        $playerStr = tt_create_rkey(array($this->bigServerId, $this->uid));
        $playerArenaInfo = $this->redis->getPlayerArenaPeriodInfo($period, $periodIndex, $this->bigServerId, $this->uid, array('level', 'score', 'is_first_reward', 'reward_detail_id', 'pre_level', 'send_reward_time', 'view_reward_time'));
        $level = $playerArenaInfo['level'] ?: 1;
        $preLevel = $playerArenaInfo['pre_level'] ?: 1;
        $isFirstReward = $playerArenaInfo['is_first_reward'] ?: 0;
        $rewardDetailId = $playerArenaInfo['reward_detail_id']?: 0;
        $sendRewardTime = $playerArenaInfo['send_reward_time'] ?: 0;
        $viewRewardTime = $playerArenaInfo['view_reward_time'] ?: 0;
        $rewardInfo = [];
        if(!empty($rewardDetailId)) {
            $rewardInfo = Static_Data::getRewardDetailInfo($rewardDetailId);
            $rewardInfo = tt_get_view_rewards($rewardInfo['awards']);
        }

        //获取玩家免费次数
        $playerArenaDayInfo = $this->getArenaFreeTimesInfo($this->uid);
        //匹配的人
        $matchPlayerList = $this->redis->getMatchPlayer($period, $periodIndex, $day, $this->bigServerId, $this->uid);

        //玩家阵容信息
        $lineupId =  M('User_Lineup')->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_ARENA_PVE);
        $rank = $lineupAbility = 0;
        $newLineupInfo = array();
        if($day >= $period && $day <= $endTime) {
            if(empty($lineupId)){
                $lineupInfo = M("User_Lineup")->copyLineupLoop(Model_User_Lineup::LINEUP_TYPE_STAGE, Model_User_Lineup::LINEUP_TYPE_ARENA_PVE);
                if(empty($lineupInfo)) {
                    E(Constant_Status::LINEUP_NOT_FULL);
                }
                if(empty($lineupInfo['lineup_info']['id'])){
                    E(Constant_Status::LINEUP_NOT_EXIST);
                }
                //获取复制阵容格式化数据(返回给前端用)
                $newLineupInfo = M("User_Lineup")->getFormatCopyLineData($lineupInfo);
                $lineupId = $lineupInfo['lineup_info']['id'];
                $lineupAbility = $lineupInfo['lineup_info']['ability'];
            } else {
                $lineupInfo = Redis('Lineup')->getLineupInfo($lineupId, array('ability'));
                $lineupAbility = $lineupInfo['ability'];
            }
            //获取玩家段位排名
            $rank = $this->redis->getPlayerArenaRankLevel($period, $periodIndex, $level, $playerStr);
            if(empty($rank)) {
                $paramCrossData = Static_CrossData::getParam(Constant_Param::CROSS_SOLID_ARENA, true);
                $score = $paramCrossData['default_score'] + tt_rank_decimal(tt_time());
                //初始没加入匹配池子，现在加入，积分为0
                $this->redis->addArenaLevelRank($period, $periodIndex, $level, $playerStr, $score, $this->expireTime);
                //总榜
                $this->redis->addArenaLevelRank($period, $periodIndex, 0, $playerStr, $score, $this->expireTime);
                //玩家竞技场详情
                $playerArenaInfo['score'] = $paramCrossData['default_score'];
                $this->redis->setPlayerArenaPeriodInfo($period, $periodIndex, $this->bigServerId, $this->uid, array('level' => $level, 'score' => $paramCrossData['default_score']), $this->expireTime);
                $showPlayers = M('User_Season')->showPlayerInfoList(array($this->uid), Model_User_Lineup::LINEUP_TYPE_ARENA_PVE, Model_User_Lineup::LINEUP_SUBTYPE_COMMON);
                $showPlayer = $showPlayers[0];

                $showPlayer['lineup_id'] = $lineupId;
                $this->redis->setPlayerInfo($this->bigServerId, $this->uid, $showPlayer);

                //写入战力
                $lineupTypeAbility[0] = $lineupAbility;
                $this->redis->addPlayerArenaLineupAbility($period, $periodIndex, $this->bigServerId, $this->uid, Model_User_Lineup::LINEUP_TYPE_ARENA_PVE, json_encode($lineupTypeAbility));
                //玩家阵容类型对应ID
                $playerStr = $this->bigServerId . ':' . $this->uid;
                $this->redis->addLineupIdForLineupType($period, $periodIndex, $playerStr, Model_User_Lineup::LINEUP_TYPE_ARENA_PVE, Model_User_Lineup::LINEUP_SUBTYPE_COMMON, $showPlayer['lineup_id']);

            }

            //记录访问时间
            $this->redis->setPlayerArenaPeriodInfo($period, $periodIndex, $this->bigServerId, $this->uid, array('view_reward_time' => tt_time()), $this->expireTime);
        }
        //事件列表
        $eventList = $this->redis->getArenaEventList($periodIndex);
        if(empty($eventList)) {
            $eventIds = Static_CrossData::getArenaEventList();
            $eventId = current($eventIds);
        } else {
            if(empty($eventList[$period])) {
                $eventIds = array_values($eventList);
                $lastEventId = end($eventIds);
                $eventInfo = Static_CrossData::getArenaEventInfo($lastEventId);
                $eventId = $eventInfo['next_id'];
            } else {
                $eventId = $eventList[$period];
            }
        }

        $eventInfo = Static_CrossData::getArenaEventInfo($eventId);

        $periods = array_keys($eventList);
        $seasonIndex = array_search($period, $periods) + 1;

        //布阵巅峰赛第二阵容时间
        $lineupStartTime = strtotime($period) + 6 * 86400;
        $lineupEndTime = $lineupStartTime + $paramData['lineup_end_second'];

        //升降段
        list($fallScore, $fallRank, $riseScore, $riseRank) = $this->getRiseAndFallInfo($period, $periodIndex, $level);

        return array(
            'period' => $period,
            'list' => $matchPlayerList,
            'times_info' => $playerArenaDayInfo,
            'item_num' => $itemNum,
            'cost_item_id' => $paramData['cost_item_id'],
            'cost_item_num' => $paramData['cost_num'],
            'buy_item_cost_type' => $paramData['buy_item_cost_type'],
            'buy_item_cost_num' => $paramData['buy_item_cost_num'],
            'event_info' => $eventInfo,
            'score' => (int)$playerArenaInfo['score'],
            'level' => $level,
            'pre_level' => $preLevel,
            'reward_info' => $rewardInfo,
            'is_first_reward' => $isFirstReward,
            'send_reward_time' => $sendRewardTime,
            'view_reward_time' => $viewRewardTime,
            'rank' => $rank,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'lineup_id' => $lineupId,
            'lineup_info' => $newLineupInfo,
            'season_index' => $seasonIndex,
            'lineup_ability' => $lineupAbility,
            'lineup_start_time' => $lineupStartTime,
            'lineup_end_time' => $lineupEndTime,
            'fall_score' => $fallScore,
            'fall_rank' => $fallRank,
            'rise_score' => $riseScore,
            'rise_rank' => $riseRank,
        );
    }

    /**
     * 开关状态
     * @return true
     * @throws Exception
     */
    public function getArenaStatus() {
        $arenaPlayerStatus = M('User_Function')->isOpen(Model_User_Function::SWITCH_ARENA);
        $config = Static_CrossData::getParam(Constant_Param::CROSS_SOLID_ARENA, true);
        $arenaOpenState = $config['open_state'] ?? 0;
        $hasList = Redis('Player')->getPlayerAbilityByLevelList($this->serverId, $config['season_level'], 1);
        $hasSeasonLevel = empty($hasList) ? 0 : 1;
        if(empty($arenaOpenState) || empty($hasSeasonLevel) || empty($arenaPlayerStatus)) {
            E(Constant_Status::PARAM_ERROR);
        }
        return true;
    }

    /**
     * 匹配玩家
     * @return array
     * @throws Exception
     */
    public function matchPlayers() {
        $this->addLock();
        $this->getArenaStatus();
        $period = tt_month_third_monday();
        $this->checkOpen($period);

        //消耗
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ARENA, true);
        if(empty($paramData['cost_item_id']) || empty($paramData['cost_num'])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $day = date('Ymd');
        $periodIndex = $this->getPeriodIndex();
        //匹配的人
        $matchPlayerList = $this->redis->getMatchPlayer($period, $periodIndex, $day, $this->bigServerId, $this->uid);
        if(!empty($matchPlayerList)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $exchange = $exchangeRes = array();
        $arenaFreeTimesInfo = $this->getArenaFreeTimesInfo($this->uid);
        if($arenaFreeTimesInfo['remain_num'] > 0) {
            Redis('PlayerExtra')->setPlayerDate($this->uid, $day, ['arena_match_times' => (int)$arenaFreeTimesInfo['used_num'] + 1]);
            //更新红点
            M('User_Flag')->triggerFlag($this->uid, 'arena', array('remain_num' => 1));
        } else {
            tt_cost_to_exchange(array(array(Constant_Param::AWARD_TYPE_ITEM, $paramData['cost_item_id'], $paramData['cost_num'])), $exchange);
            $exchangeRes = M('User_Player')->exchange($exchange);
            //更新红点
            M('User_Flag')->triggerFlag($this->uid, 'arena', array('cost_num' => $paramData['cost_num']));
        }

        //获取玩家当前的竞技场段位
        $playerStr = $this->bigServerId . ':' . $this->uid;
        $playerArena = $this->redis->getPlayerArenaPeriodInfo($period, $periodIndex, $this->bigServerId, $this->uid, array('level'));
        $level = (int)$playerArena['level'];
        $playerLevelRank = $this->redis->getPlayerArenaRankLevel($period, $periodIndex, $level, $playerStr);
        $arenaList = Static_CrossData::getArenaList();
        $playerStrs = array();
        foreach ($arenaList as $type => $arenaId) {
            $arenaInfo = Static_CrossData::getArenaInfo($arenaId);
            $this->getMatchPlayerId($period, $periodIndex, $level, $playerLevelRank, $arenaInfo, $playerStrs);
        }
        if(count($playerStrs) < 3) {
            E(Constant_Status::PEV_MATCH_FAIL);
        }
        $list = array();
        if(!empty($playerStrs)) {
            foreach ($playerStrs as $playerStr => $arenaId) {
                $arenaInfo = Static_CrossData::getArenaInfo($arenaId);
                $info['id'] = $arenaInfo['id'];
                $info['type'] = $arenaInfo['type'];
                $info['difficulty_coefficient'] = $arenaInfo['difficulty_coefficient'];
                $info['player_str'] = $playerStr;
                list($bigServerId, $playerId) = explode(':', $playerStr);
                $info['player_info'] = $this->redis->getPlayerInfo($bigServerId, $playerId);
                //取战力
                $abilitys = $this->redis->getPlayerArenaLineupAbility($period, $periodIndex, $bigServerId, $playerId, Model_User_Lineup::LINEUP_TYPE_ARENA_PVE);
                if(!empty($abilitys)) {
                    $info['player_info']['ability'] = $abilitys[0];
                }
                $list[$arenaId] = $info;
            }
            //匹配的数据存入redis 挑战的时候验证
            $this->redis->setMatchPlayer($period, $periodIndex, $day, $this->bigServerId, $this->uid, json_encode($list));
        }

        return array(
            'exchange' => $exchangeRes,
            'list' => $list,
        );
    }

    /**
     * 购买积分赛匹配道具
     * @param $num
     * @return array
     * @throws Exception
     */
    public function buyArenaPveItem($num) {
        $this->addLock();
        $this->getArenaStatus();
        $period = tt_month_third_monday();
        $this->checkOpen($period);
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ARENA, true);
        if(empty($paramData['cost_item_id']) || empty($paramData['buy_item_cost_type']) || empty($paramData['buy_item_cost_num'])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $exchange = array();
        tt_reward_to_exchange(array(array(Constant_Param::AWARD_TYPE_ITEM, $paramData['cost_item_id'], $num)), $exchange);
        tt_cost_to_exchange(array(array($paramData['buy_item_cost_type'], 0, $paramData['buy_item_cost_num'] * $num)), $exchange);
        $exchangeRes = M('User_Player')->exchange($exchange);
        return array(
            'exchange' => $exchangeRes,
        );
    }

    /**
     * 获取竞技场匹配免费次数详情
     * @param $playerId
     * @return array
     */
    public function getArenaFreeTimesInfo($playerId){
        //次数
        $player = Redis('Player')->getPlayerById($playerId, ['id', 'vip']);
        $fightLimitNum = M('User_VipPrivilege')->vvip(Model_User_VipPrivilege::VIP_TYPE_ARENA_FREE_TIMES, $player['vip']);

        //每人每日限制次数上限
        $date = date('Ymd');
        $playerDateInfo = Redis('PlayerExtra')->getPlayerDate($playerId, $date, ['arena_match_times']);
        $times = !empty($playerDateInfo['arena_match_times']) ? $playerDateInfo['arena_match_times'] : 0;

        $remainNum = ($fightLimitNum - $times) > 0 ? $fightLimitNum - $times : 0;

        return array(
            'limit_num'  => $fightLimitNum,
            'used_num'   => $times,
            'remain_num' => $remainNum
        );
    }

    /**
     * 竞技场匹配
     * @param $period
     * @param $periodIndex
     * @param $level
     * @param $playerLevelRank
     * @param $arenaInfo
     * @return int|string
     */
    private function getMatchPlayerId($period, $periodIndex, $level, $playerLevelRank, $arenaInfo, &$playerStrs){
        //查找排名上下范围
        $minRank = $arenaInfo['min_rank'];
        $maxRank = $arenaInfo['max_rank'];
        //如果指定区间没有数据 则+-$rang 继续查找
        $expand = $arenaInfo['expand'];
        $range = 0;
        $matchPlayerStr = 0;
        $loop = 0;
        while(empty($matchPlayerStr)){
            $expandMinRank = $minRank - $range;
            $minRange = bcsub($playerLevelRank, $expandMinRank);
            $minRange = $minRange - 1 < 0 ? 0 : $minRange - 1;
            $maxRange = bcadd($maxRank + $range ,$playerLevelRank);
            $selectList = $this->redis->getArenaLevelRank($period, $periodIndex, $level, $minRange, $maxRange - 1, false);
            if(!empty($selectList)){
                shuffle($selectList);
                foreach($selectList as $playerStr){
                    list($serverId, $playerId) = explode(':', $playerStr);
                    //不能匹配自己
                    if($playerId == $this->uid && $serverId == $this->bigServerId){
                        continue;
                    }

                    if(!empty($playerStrs[$playerStr])) {
                        continue;
                    }

                    $playerStrs[$playerStr] = $arenaInfo['id'];
                    if(!empty($playerStrs)) {
                        break 2;
                    }
                    $matchPlayerStr = $playerStr;
                }
            }
            $range += $expand;
            if($loop >= 5) {
                break;
            }
            $loop ++;
        }
        return true;
    }


    public function checkOpen($period) {
        $lastDay = date("Ymd",strtotime("+6 days",strtotime($period)));
        $day = date("Ymd");
        //不在比赛时间段
        if($day < $period || $day > $lastDay) {
            E(Constant_Status::ARENA_OUT_OF_TIME);
        }
    }

    /**
     * 挑战
     * @param $arenaId
     * @return array
     * @throws Exception
     */
    public function arenaFight($arenaId) {
        $this->addLock();
        $this->getArenaStatus();
        $period = tt_month_third_monday();
        //检查时间
        $this->checkOpen($period);
        $periodIndex = $this->getPeriodIndex();
        $arenaInfo = Static_CrossData::getArenaInfo($arenaId);
        if(empty($arenaInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $matchPlayerList = $this->redis->getMatchPlayer($period, $periodIndex, date('Ymd'), $this->bigServerId, $this->uid);
        if(empty($matchPlayerList[$arenaId])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $otherPlayerStr = $matchPlayerList[$arenaId]['player_str'];

        /** @var Model_Center_Arena $centerArenaModel */
        $centerArenaModel = M('Center_Arena');
        $getRes = $centerArenaModel->arenaPveFight($period, $periodIndex, $this->bigServerId, $this->uid, $arenaId);
        $exchange = $exchangeResult = array();
        if($getRes['guest_score'] > $getRes['host_score']) {
            //胜利发奖
            $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ARENA, true);
            if(!empty($config['pve_win_reward'])) {
                $rewardDetailInfo = Static_Data::getRewardDetailInfo($config['pve_win_reward']);
                if (empty($rewardDetailInfo)){
                    E(Constant_Status::REWARD_NOT_EXISTS);
                }
                tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
                //胜利奖励
                $exchangeResult = M('User_Player')->exchange($exchange);
            }

        }

//        $url = C('CENTER_CONFIG.url')."/Arena/arenaFight";
//        $data = array(
//            'batch_no' => $period,
//            'period_index' => $periodIndex,
//            'big_server_id' => $this->bigServerId,
//            'player_id'=> $this->uid,
//            'arena_id'=>$arenaId,
//            'game_id'=>C('CENTER_CONFIG.game_id'),
//            'time'=>tt_time(),
//        );
//        $data['sign'] = tt_get_api_sign($data['game_id'], C('CENTER_CONFIG.app_key'), $data['time']);
//        $getRes = tt_send_post($url, $data);
//        $getRes = json_decode($getRes, true);
//        if(empty($getRes['result'])){
//            E(Constant_Status::CP_CARD_NATION_PLAYER_EMPTY);
//        }
        list($otherBIgServerId, $otherPlayerId) = explode(':', $otherPlayerStr);
        $getRes['host_player'] = $this->redis->getPlayerInfo($otherBIgServerId, $otherPlayerId);
        $getRes['guest_player'] = $this->redis->getPlayerInfo($this->bigServerId, $this->uid);
        if(empty($getRes['guest_player'])) {
            $showPlayers = M('User_Season')->showPlayerInfoList(array($this->uid), Model_User_Lineup::LINEUP_TYPE_ARENA_PVE, Model_User_Lineup::LINEUP_SUBTYPE_COMMON, array('society' => 1));
            $getRes['guest_player'] = $showPlayers[0];
            $this->redis->setPlayerInfo($this->bigServerId, $this->uid, $showPlayers[0]);
        }
        return array(
            'result' => $getRes,
            'exchange' => $exchangeResult,
        );
    }

    /**
     * 检查是否在竞技场巅峰赛列表
     * @return true
     * @throws Exception
     */
    public function checkInArenaTop($bigServerId, $playerId, $lineupSubType) {
        $period = tt_month_third_monday();
        $this->checkOpen($period);
        $periodIndex = $this->getPeriodIndex();
        $topPlayerStr = tt_create_rkey(array($bigServerId, $playerId, $lineupSubType));
        $score = $this->redis->getArenaTopPlayerScore($period, $periodIndex, $topPlayerStr);
        return $score;
    }

    /**
     * 获取布阵时间
     * @return array
     * @throws Exception
     */
    public function getArenaLineupTime() {
        $period = tt_month_third_monday();
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ARENA, true);
        $lineupStartTime = strtotime($period) + 6 * 86400;
        $lineupEndTime = $lineupStartTime + $config['lineup_end_second'];
        return array($lineupStartTime, $lineupEndTime);
    }

    /**
     * 更新玩家竞技场阵容战力
     * @param $type
     * @param $subType
     * @param $lineupAbility
     * @return true
     */
    public function updateArenaAbility($lineupType, $lineupSubType, $lineupAbility){
        $period = tt_month_third_monday();
        $periodIndex = $this->getPeriodIndex();
        $lastDay = date("Ymd",strtotime("+6 days",strtotime($period)));
        $day = date("Ymd");
        //比赛时间段
        if($day >= $period && $day <= $lastDay) {
            $lineupTypeAbility = $this->redis->getPlayerArenaLineupAbility($period, $periodIndex, $this->bigServerId, $this->uid, $lineupType);
            $lineupTypeAbility[$lineupSubType] = $lineupAbility;
            $this->redis->addPlayerArenaLineupAbility($period, $periodIndex, $this->bigServerId, $this->uid, $lineupType, json_encode($lineupTypeAbility));

            $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ARENA, true);
            $lineupStartTime = strtotime($period) + 6 * 86400;
            $lineupEndTime = $lineupStartTime + $config['lineup_end_second'];
            if($lineupType == Model_User_Lineup::LINEUP_TYPE_ARENA_TOP && tt_time() <= $lineupEndTime) {
                if(in_array($lineupSubType, array(Model_User_Lineup::LINEUP_SUBTYPE_ARENA_ONE, Model_User_Lineup::LINEUP_SUBTYPE_ARENA_TOW))) {
                    $topPlayerStr = tt_create_rkey(array($this->bigServerId, $this->uid, Model_User_Lineup::LINEUP_SUBTYPE_ARENA_ONE));
                    $score = $this->redis->getArenaTopPlayerScore($period, $periodIndex, $topPlayerStr);
                    if(!empty($score)) {
                        $topPlayerStr = tt_create_rkey(array($this->bigServerId, $this->uid, $lineupSubType));
                        //布阵第二套阵容的玩家需要写进巅峰赛列表
                        if($lineupAbility > 0) {
                            $this->redis->addArenaTopPlayerList($period, $periodIndex, $topPlayerStr, $lineupAbility);
                        }
                    }
                }
            }
        }
        return true;
    }

    /**
     * @desc 获取宣言列表
     * @return array
     * @throws Exception
     */
    public function getTauntList(){
        $playerArenaInfo = $this->redis->getPlayerArenaInfo($this->bigServerId, $this->uid, array('taunt_id'));
        $playerArenaInfo['taunt_id'] = !empty($playerArenaInfo['taunt_id']) ? $playerArenaInfo['taunt_id'] : 0;

        $tauntList = array();
        $tauntIdList = Static_Data::getTauntTeamList(0);
        if (!empty($tauntIdList)) {
            foreach ($tauntIdList as $tauntId) {
                $tauntInfo = Static_Data::getTauntInfo($tauntId);
                $tauntList[] = $tauntInfo;
                if (empty($playerArenaInfo['taunt_id'])){
                    $playerArenaInfo['taunt_id'] = $tauntId;
                }
            }
        }

        return array('player_arena_info' => $playerArenaInfo, 'taunt_list' => $tauntList);
    }

    /**
     * @desc 设置胜利宣言
     * @param $tauntId
     * @return mixed
     * @throws Exception
     */
    public function selectTaunt($tauntId){
        $this->addLock();
        $this->getArenaStatus();
        $period = tt_month_third_monday();
        $this->checkOpen($period);
        $staticTauntInfo = Static_Data::getTauntInfo($tauntId);
        if (empty($staticTauntInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $this->redis->setPlayerArenaInfo($this->bigServerId, $this->uid, array('taunt_id' => $tauntId));
        return $tauntId;
    }

    /**
     * @desc 获取热门球队
     * @param $offset
     * @param $limit
     * @return array
     */
    public function getPopularList($offset, $limit){
        $this->getArenaStatus();
        if ($limit >= 50){
            $limit = 50;
        }
        $period = tt_month_third_monday();
        $periodIndex = $this->getPeriodIndex();

        $lastFightPlayerInfo = array();
        $playerArenaPeriodInfo = $this->redis->getPlayerArenaPeriodInfo($period, $periodIndex, $this->bigServerId, $this->uid, array('popular_last_fight_big_server_id', 'popular_last_fight_player_id'));

        $list = array();
        $playerList = $this->redis->getPopularPlayerStrList($period, $periodIndex, $offset, $offset + $limit - 1);
        if(!empty($playerList)){
            foreach($playerList as $playerStr => $joinTime){
                $playerStrArr = explode(':', $playerStr);
                $bigServerId = $playerStrArr[0];
                $playerId = $playerStrArr[1];

                if (empty($bigServerId) || empty($playerId)) {
                    continue;
                }

                if ($bigServerId == $this->bigServerId && $playerId == $this->uid){
                    continue;
                }

                $row['player_info'] = $this->redis->getPlayerInfo($bigServerId, $playerId);
                $row['join_time'] = $joinTime;

                //取战力
                $abilitys = $this->redis->getPlayerArenaLineupAbility($period, $periodIndex, $bigServerId, $playerId, Model_User_Lineup::LINEUP_TYPE_ARENA_PVE);
                if(!empty($abilitys)) {
                    $row['player_info']['ability'] = $abilitys[0];
                }

                $playerArenaInfo = $this->redis->getPlayerArenaPeriodInfo($period, $periodIndex, $bigServerId, $playerId, ['level', 'max_streak_win']);
                $playerArenaInfo['big_server_id'] = $bigServerId;
                $playerArenaInfo['player_id'] = $playerId;
                $row['player_arena_info'] = $playerArenaInfo;

                if ($playerArenaPeriodInfo['popular_last_fight_big_server_id'] == $bigServerId && $playerArenaPeriodInfo['popular_last_fight_player_id'] == $playerId){
                    $lastFightPlayerInfo = $row;
                }

                $list[] = $row;
            }
        }

        $isLastPage = (count($list) < $limit) ? 1 : 0;

        if (empty($lastFightPlayerInfo) && !empty($playerArenaPeriodInfo['popular_last_fight_big_server_id']) && !empty($playerArenaPeriodInfo['popular_last_fight_player_id'])){
            $row['player_info'] = $this->redis->getPlayerInfo($playerArenaPeriodInfo['popular_last_fight_big_server_id'], $playerArenaPeriodInfo['popular_last_fight_player_id']);
            $row['join_time'] = $this->redis->getPopularScore($period, $periodIndex, $playerArenaPeriodInfo['popular_last_fight_big_server_id'].':'.$playerArenaPeriodInfo['popular_last_fight_player_id']);

            $playerArenaInfo = $this->redis->getPlayerArenaPeriodInfo($period, $periodIndex, $playerArenaPeriodInfo['popular_last_fight_big_server_id'], $playerArenaPeriodInfo['popular_last_fight_player_id'], ['level', 'max_streak_win']);
            $playerArenaInfo['big_server_id'] = $playerArenaPeriodInfo['popular_last_fight_big_server_id'];
            $playerArenaInfo['player_id'] = $playerArenaPeriodInfo['popular_last_fight_player_id'];
            $row['player_arena_info'] = $playerArenaInfo;
            $lastFightPlayerInfo = $row;
        }

        return array(
            'list'            => $list,
            'offset'          => $offset + $limit,
            'is_last_page'    => $isLastPage,
            'last_fight_info' => $lastFightPlayerInfo,
        );
    }

    /**
     * @desc 获取热门球队信息
     * @param $challengedBigServerId
     * @param $challengedPlayerId
     * @return array
     * @throws Exception
     */
    public function getPopularInfo($challengedBigServerId, $challengedPlayerId){
        $this->getArenaStatus();
        $period = tt_month_third_monday();
        $periodIndex = $this->getPeriodIndex();

        //挑战者是否存在
        $playerStr = $challengedBigServerId.':'.$challengedPlayerId;
        $joinTime = $this->redis->getPopularScore($period, $periodIndex, $playerStr);
        if (empty($joinTime)){
            E(Constant_Status::PARAM_ERROR);
        }

        //被挑战者每日被允许挑战次数
        if (empty($challengedBigServerId) || empty($challengedPlayerId)) {
            E(Constant_Status::PARAM_ERROR);
        }


        $config = Static_CrossData::getParam(Constant_Param::CROSS_SOLID_ARENA, true);
        if (empty($config)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //挑战奖励
        $res['popular_reward_info'] = array();
        if (!empty($config['popular_reward_detail_id'])){
            $reward =  Static_Data::getRewardDetailInfo($config['popular_reward_detail_id']);
            if(isset($reward['awards']) && $reward['awards']) {
                $res['popular_reward_info'] = tt_get_view_rewards($reward['awards']);
            }
        }

        for($i=1;$i<=3;$i++){
            $res['win_reward_info'.$i] = array();
            if (!empty($config['popular_win_reward_detail_id'.$i])){
                $reward =  Static_Data::getRewardDetailInfo($config['popular_win_reward_detail_id'.$i]);
                if(isset($reward['awards']) && $reward['awards']) {
                    $res['win_reward_info'.$i] = tt_get_view_rewards($reward['awards']);
                }
            }
        }

        $itemList = Static_Data::getItemListByType(Constant_Param::ITEM_TYPE_EXCHANGE, Constant_Param::ITEM_SUBTYPE_AREAN_POPULAR_TICKET);
        foreach($itemList as $itemId) {
            $res['has_item_list'][$itemId] = M('User_PlayerBag')->getItemNum($itemId);
        }

        $res['popular_type_cost_list'] = $config['popular_type_cost_list'];

        $playerId = $this->uid;
        $res['lineup_info'] = M('User_Nation')->getCenterLineupInfoByType($challengedBigServerId, $challengedPlayerId, Model_User_Lineup::LINEUP_TYPE_ARENA_PVE, Model_User_Lineup::LINEUP_SUBTYPE_COMMON);
        $this->setPlayerId($playerId);

        return $res;
    }

    /**
     * @desc 热门挑战
     * @param $challengedBigServerId
     * @param $challengedPlayerId
     * @param $type
     * @return array
     * @throws Exception
     */
    public function popularFight($challengedBigServerId, $challengedPlayerId, $type){
        $this->addLock();
        $this->getArenaStatus();
        $period = tt_month_third_monday();
        $this->checkOpen($period);
        $periodIndex = $this->getPeriodIndex();
        //挑战者是否存在
        $playerStr = $challengedBigServerId.':'.$challengedPlayerId;
        $joinTime = $this->redis->getPopularScore($period, $periodIndex, $playerStr);
        if (empty($joinTime)){
            E(Constant_Status::PARAM_ERROR);
        }

        //被挑战者每日被允许挑战次数
        if (empty($challengedBigServerId) || empty($challengedPlayerId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        if ($challengedBigServerId == $this->bigServerId && $challengedPlayerId == $this->uid){
            E(Constant_Status::PARAM_ERROR);
        }

        $bigServerId = $this->bigServerId;
        $playerId = $this->uid;

        $config = Static_CrossData::getParam(Constant_Param::CROSS_SOLID_ARENA, true);
        if (empty($config)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $costInfo = $config['popular_type_cost_list'][$type];
        //道具是否足够
        if ($costInfo['cost_num']){
            $hasItem = M('User_PlayerBag')->getItemNum($costInfo['item_id']);
            //道具不足
            if ($hasItem < $costInfo['cost_num']){
                $staticItemInfo = Static_Data::getItemInfo($costInfo['item_id']);
                M('Common_ErrorResult')->setErrorResult([$staticItemInfo['name']]);
                E(Constant_Status::COMMON_RESOURCE_NOT_ENOUGH);
            }
        }

        /** @var Model_Center_Arena $centerArenaModel */
        $centerArenaModel = M('Center_Arena');
        //请求中心服战斗
        $fightRes = $centerArenaModel->popularFight($bigServerId, $playerId, $challengedBigServerId, $challengedPlayerId, $type, $period, $periodIndex);

        if (empty($fightRes['report_id'])){
            E(Constant_Status::PARAM_ERROR);
        }

        //发放奖励
        $exchange = array();
        //扣除道具
        tt_cost_to_exchange(array(array(Constant_Param::AWARD_TYPE_ITEM, $costInfo["item_id"], $costInfo["cost_num"])), $exchange);
        //获取挑战奖励奖品
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($fightRes['gain_reward_list']['popular_reward_detail_id']);
        if (empty($rewardDetailInfo)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);

        //获取挑战胜利奖品
        if (!empty($fightRes['gain_reward_list']['popular_win_reward_detail_id'])){
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($fightRes['gain_reward_list']['popular_win_reward_detail_id']);
            if (empty($rewardDetailInfo)){
                E(Constant_Status::REWARD_NOT_EXISTS);
            }
            tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        }

        $upData = array(
            'popular_last_fight_big_server_id' => $challengedBigServerId,
            'popular_last_fight_player_id' => $challengedPlayerId,
            'cost_item_' . $type => $costInfo["cost_num"],
        );
        //最后一次挑战
        $this->redis->setPlayerArenaPeriodInfo($period, $periodIndex, $this->bigServerId, $this->uid, $upData, $this->expireTime);

        $exchangeRes = M('User_Player')->exchange($exchange);
        unset($fightRes['gain_reward_list']);

        $fightRes['host_player'] = $this->redis->getPlayerInfo($challengedBigServerId, $challengedPlayerId);
        $showPlayers = M('User_Season')->showPlayerInfoList(array($this->uid), Model_User_Lineup::LINEUP_TYPE_ARENA_PVE, Model_User_Lineup::LINEUP_SUBTYPE_COMMON);
        $fightRes['guest_player'] = $showPlayers[0];

        $result = array(
            'exchange'   => $exchangeRes,
            'match_info' => $fightRes,
        );

        return $result;
    }

    /**
     * @desc 被挑战者发放奖励
     * @param $playerId
     * @param $messageId
     * @return true
     * @throws Exception
     */
    public function popularChallengedReward($playerId, $messageId){
        $staticMessage = Static_Data::getMessageById($messageId);
        if (empty($staticMessage)){
            E(Constant_Status::PARAM_ERROR);
        }

        M('User_Message')->setPlayerId($playerId)->createPlayerMessage($staticMessage);
        return true;
    }

    /**
     * @desc 获取热门挑战奖励
     * @return array[]
     * @throws Exception
     */
    public function getPopularReward(){
        $this->getArenaStatus();
        $config = Static_CrossData::getParam(Constant_Param::CROSS_SOLID_ARENA, true);
        if (empty($config)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //挑战奖励
        $popularRewardInfo = array();
        if (!empty($config['popular_reward_detail_id'])){
            $reward =  Static_Data::getRewardDetailInfo($config['popular_reward_detail_id']);
            if(isset($reward['awards']) && $reward['awards']) {
                $popularRewardInfo = tt_get_view_rewards($reward['awards']);
            }
        }
        //热门球队，被挑战胜利奖励
        $challengedWinRewardInfo = array();
        if (!empty($config['popular_challenged_win_message_id'])){
            $message = Static_Data::getMessageById($config['popular_challenged_win_message_id']);
            if (!empty($message['reward_detail_id'])){
                $reward = Static_Data::getRewardDetailInfo($message['reward_detail_id']);
                if(isset($reward['awards']) && $reward['awards']) {
                    $challengedWinRewardInfo = tt_get_view_rewards($reward['awards']);
                }
            }
        }

        //热门球队，被挑战失败奖励
        $challengedLoseRewardInfo = array();
        if (!empty($config['popular_challenged_lose_message_id'])){
            $message = Static_Data::getMessageById($config['popular_challenged_lose_message_id']);
            if (!empty($message['reward_detail_id'])){
                $reward = Static_Data::getRewardDetailInfo($message['reward_detail_id']);
                if(isset($reward['awards']) && $reward['awards']) {
                    $challengedLoseRewardInfo = tt_get_view_rewards($reward['awards']);
                }
            }
        }

        return array(
            'popular_reward_info'          => $popularRewardInfo,
            'challenged_win_reward_info'   => $challengedWinRewardInfo,
            'challenged_lose_reward_info'  => $challengedLoseRewardInfo,
            'popular_challenged_day_limit' => $config['popular_challenged_day_limit'],
        );
    }

    /**
     * 获取段位奖励列表
     * @return array[]
     */
    public function getArenaLevelRewardList() {
        $this->getArenaStatus();
        $levelRewardList = Static_Data::getArenaLevelRewardList();
        $list = array();
        foreach ($levelRewardList as $level => $levelRewardInfo) {
            $info['level'] = $level;
            $rewardInfo = Static_Data::getRewardDetailInfo($levelRewardInfo['reward_detail_id']);
            $info['reward_info'] = tt_get_view_rewards($rewardInfo['awards']);
            $info['first_reward_info'] = array();
            if(!empty($levelRewardInfo['first_reward_detail_id'])) {
                $firstRewardInfo = Static_Data::getRewardDetailInfo($levelRewardInfo['first_reward_detail_id']);
                $info['first_reward_info'] = tt_get_view_rewards($firstRewardInfo['awards']);
            }
            $list[] = $info;
        }

        return array(
            'list' => $list,
        );

    }

    /**
     * 每日发送段位奖励
     * @return bool
     * @throws Exception
     */
    public function cronArenaLevelReward() {
        $period = tt_month_third_monday();
        $periodIndex = $this->getPeriodIndex();
        //榜单是否更新完毕
        $arenaStatus = $this->redis->getArenaStatus($period, $periodIndex, array('cron_rank_reward'));
        if(empty($arenaStatus['cron_rank_reward'])) {
            return false;
        }
        $day = date("Ymd");
        if($day != date("Ymd", $arenaStatus['cron_rank_reward'])) {
            return false;
        }

        $lastDay = date("Ymd",strtotime("+6 days", strtotime($period)));
        //发奖时间
        if($day <= $period || $day > $lastDay) {
            return false;
        }

        //加锁
        $lockKey = tt_create_rkey(['LOCK_ARENA_LEVEL_REWARD', $period, $periodIndex, $this->bigServerId, $day]);
        $lockResult = $this->addLock($lockKey, 86400, false);
        if(!$lockResult) {
            return false;
        }

        $rankList = $this->redis->getArenaLevelRank($period, $periodIndex, 0);
        if(empty($rankList)) {
            return false;
        }
        $nowTime = time();
        $levelRewardList = Static_Data::getArenaLevelRewardList();
        $playerStrs = array_keys($rankList);
        $playerArenaInfos = $this->redis->getPlayerArenaPeriodInfos($period, $periodIndex, $playerStrs, array('level', 'reward_levels'));
        foreach ($playerStrs as $index => $playerStr) {
            list($bigServerId, $playerId) = explode(':', $playerStr);
            if($bigServerId != $this->bigServerId) {
                continue;
            }
            //首次段位奖励记录
            $rewardLevels = array();
            if(!empty($playerArenaInfos[$index])) {
                if(!empty($playerArenaInfos[$index]['reward_levels'])) {
                    $rewardLevels = json_decode($playerArenaInfos[$index]['reward_levels'], true);
                }
            }

            //等级
            $level = $playerArenaInfos[$index]['level'];
            //1首次奖励 0普通段位奖励
            $isFirstReward = empty($rewardLevels[$level]) ? 1 : 0;
            $levelRewardInfo = $levelRewardList[$level];
            $rewardDetailId = $levelRewardInfo['reward_detail_id'];
            //首次段位奖励 如果没有首次段位奖励则默认普通奖励
            $updateData['is_first_reward'] = 0;
            $updateData['send_reward_time'] = $nowTime;
            if($isFirstReward) {
                $rewardLevels[$level] = $nowTime;
                if(!empty($levelRewardInfo['first_reward_detail_id'])) {
                    $rewardDetailId = $levelRewardInfo['first_reward_detail_id'];
                    $updateData['is_first_reward'] = 1;
                }
            }
            $updateData['reward_levels'] = json_encode($rewardLevels);
            $updateData['reward_detail_id'] = $rewardDetailId;
            //更新玩家领取首次段位奖励记录
            $this->redis->setPlayerArenaPeriodInfo($period, $periodIndex, $bigServerId, $playerId, $updateData, $this->expireTime);


//            M('User_Message')->setPlayerId($playerId);
            $exchange = array();
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($rewardDetailId);
            if (!empty($rewardDetailInfo)){
                tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
            }
            //修改玩家资源奖励
            if(!empty($exchange)) {
                M('User_Player')->setPlayerId($playerId)->exchange($exchange);
            }
//            $message = Static_Data::getMessageById($messageId);
//            //发送邮件
//            M('User_Message')->setPlayerId($playerId)->createPlayerMessage($message);


            Redis()->commitMulti();

        }
        return true;
    }

    /**
     * 获取竞技场排名
     * @return array[]
     * @throws Exception
     */
//    public function getArenaRankList($level = 0) {
//        $period = tt_month_third_monday();
//        $lastDay = date("Ymd",strtotime("+6 days", strtotime($period)));
//        $day = date("Ymd");
//        $diff = date_diff(date_create($day), date_create($lastDay));
//        $diffDay = $diff->days;
//        //发奖时间
//        if($diffDay >= 7) {
//            E(Constant_Status::PARAM_ERROR);
//        }
//
//        //获取批次
//        $periodIndex = $this->getPeriodIndex();
//        if(empty($periodIndex)) {
//            E(Constant_Status::CONFIG_ERROR);
//        }
//
//        $staticRankRewardMinLimitNumInfo = Static_Data::getRankRewardMinLimitNumInfo(Constant_Param::RANK_REWARD_TYPE_ARENA, $level);
//        $minRankScore = !empty($staticRankRewardMinLimitNumInfo['limit_num']) ? $staticRankRewardMinLimitNumInfo['limit_num'] : 1;
//
//        //玩家ID:玩家serverId
//        $currentPlayerStr = implode(':', array($this->bigServerId, $this->uid));
//        $scoreLimits = [];
//        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_ARENA, $level);
//
//        $baseRewardDetail = $rankRewardList = [];
//        $isBaseReward = false;
//        $maxRank = 0;
//        if(!empty($staticRankRewardList)) {
//            foreach ($staticRankRewardList as $rankReward) {
//                $rewardDetail = Static_Data::getRewardDetailInfo($rankReward['reward_detail_id']);
//                if($rankReward['min_rank'] == 0) {
//                    $baseRewardDetail = $rewardDetail;
//                    $isBaseReward = true;
//                } else {
//                    if($rankReward['max_rank'] > $maxRank) {
//                        $maxRank = $rankReward['max_rank'];
//                    }
//                    for($i = $rankReward['min_rank']; $i <= $rankReward['max_rank']; $i++) {
//                        $rankRewardList[$i] = ['id' => $rankReward['reward_detail_id'], 'rewards' => $rewardDetail];
//                        if(empty($scoreLimits[$i]) && !empty($rankReward['limit_num'])) {
//                            $scoreLimits[$i] = $rankReward['limit_num'];
//                        }
//                    }
//                }
//            }
//            //获取排行最小限制
//            $rankLimitList = array_values($scoreLimits);
//            sort($rankLimitList);
//            $minRankScore = current($rankLimitList);
//        } else {
//            //如果没有配置奖励,则展示前100
//            $maxRank = 100;
//            $rankReward = array('id' => 0, 'rewards' => []);
//            for($i = 1; $i <= $maxRank; $i++) {
//                $rankRewardList[$i] = $rankReward;
//                $scoreLimits[$i] = $minRankScore;
//            }
//        }
//        //榜单
//        $rankList = $this->redis->getArenaLevelRank($period, $periodIndex, 0, 0 , count($rankRewardList));
//        $myScore = (int)($rankList[$currentPlayerStr] ?? 0);
//        $list = $rankPlayerList = $playerRankList = [];
//        foreach ($rankRewardList as $rank => $rankReward) {
//            $intScore = $scoreLimits[$rank] ?? $minRankScore;
//            $minScore = $scoreLimits[$rank] ?? 0;
//            $currentScore = $rankList ? (int)current($rankList) : 0;
//            if($currentScore >= $minScore) {
//                $intScore = $currentScore;
//                foreach ($rankList as $playerStr => $score) {
//                    $playerRankList[$playerStr] = $rank;
//                    $rankPlayerList[$rank] = $playerStr;
//                    unset($rankList[$playerStr]);
//                    break;
//                }
//            }
//
//            $list[] = [
//                'score' => $intScore,
//                'rank' => $rank,
//                'reward_detail_id' => $rankReward['id'],
//                'reward_detail' => $rankReward['rewards'],
//            ];
//        }
//
//        $playerInfo = [];
//        if (!isset($playerRankList[$currentPlayerStr])) {
//            $playerRankList[$currentPlayerStr] = 0;
//            $rankPlayerList[0] = $currentPlayerStr;
//        }
//
//        foreach ($list as &$item) {
//            list($bigServerId, $playerId) = explode(':', $rankPlayerList[$item['rank']]);
//            //玩家信息列表
//            $itemPlayerInfo = $this->redis->getPlayerInfo($bigServerId, $playerId);
//            if ($rankPlayerList[$item['rank']] == $currentPlayerStr) {
//                $playerInfo = $itemPlayerInfo;
//            }
//            $item['player_info'] = $itemPlayerInfo;
//        }
//
//
//        if (!$playerInfo) {
//            $playerInfo = $this->redis->getPlayerInfo($this->bigServerId, $this->uid);
//        }
//
//        //获取当前玩家的排名
//        $playerRank = $playerRankList[$currentPlayerStr];
//        $myRank = [
//            'player_info' => $playerInfo,
//            'rank' => $playerRank,
//            'score' => $myScore,
//        ];
//
//        return [
//            'base_reward_detail' => $baseRewardDetail,
//            'rank_list' => $list,
//            'my_rank' => $myRank,
//            'min_score' => $minRankScore,
//            'base_rank' => $isBaseReward && $maxRank ? $maxRank : 0,
//        ];
//
//    }

    public function getArenaRankList($level = 0) {
        $period = tt_month_third_monday();
        //获取批次
        $periodIndex = $this->getPeriodIndex();
        if(empty($periodIndex)) {
            E(Constant_Status::CONFIG_ERROR);
        }
        //榜单
        $rankList = $this->redis->getArenaLevelRank($period, $periodIndex, $level, 0 , self::SHOW_RANK_MAX_NUM - 1);
        $list = array();
        $playerStrs = array_keys($rankList);
        $playerArenaInfos = $this->redis->getPlayerArenaPeriodInfos($period, $periodIndex, $playerStrs, array('level', 'reward_levels'));
        $playerInfos = $this->redis->getPlayerInfos($playerStrs);
        $currentPlayerStr = implode(':', array($this->bigServerId, $this->uid));
        $myRank = array();
        foreach ($playerStrs as $index => $playerStr) {
            $info['score'] = (int)$rankList[$playerStr];
            $info['rank'] = $index + 1;
            $info['player_info'] = $playerInfos[$index];
            $info['level'] = $playerArenaInfos[$index]['level'];
            if($currentPlayerStr == $playerStr) {
                $info['reward_levels'] = $playerArenaInfos[$index]['reward_levels'];
                $myRank = $info;
            }
            $list[] = $info;
        }


        $playerArenaPeriodInfo = $this->redis->getPlayerArenaPeriodInfo($period, $periodIndex, $this->bigServerId, $this->uid, array('level', 'score'));
        $playerLevel = (int)$playerArenaPeriodInfo['level'] ?: 1;

        if (empty($myRank)) {
            $playerInfo = $this->redis->getPlayerInfo($this->bigServerId, $this->uid);
            $myRank = $this->redis->getPlayerArenaRankLevel($period, $periodIndex, $level, $currentPlayerStr);
            $myRank = [
                'player_info' => $playerInfo,
                'rank' => $myRank,
                'score' => (int)$playerArenaPeriodInfo['score'],
                'level' => (int)$playerArenaPeriodInfo['level'] ?: 1,
            ];
        }

        //获取总榜排行
        $playerScore = (int)$playerArenaPeriodInfo['score'];
        $playerRank = $this->redis->getPlayerArenaRankLevel($period, $periodIndex, 0, $currentPlayerStr);
        $playerLevelRank = $this->redis->getPlayerArenaRankLevel($period, $periodIndex, $playerLevel, $currentPlayerStr);

        //升降段
        list($fallScore, $fallRank, $riseScore, $riseRank) = $this->getRiseAndFallInfo($period, $periodIndex, $playerLevel);

        $playerArenaInfo = $this->redis->getPlayerArenaInfo($this->bigServerId, $this->uid, array('history_max_score'));

        return [
            'rank_list' => $list,
            'my_rank' => $myRank,
            'player_score' => $playerScore,
            'player_rank' => $playerRank,
            'player_level_rank' => $playerLevelRank,
            'fall_score' => $fallScore,
            'fall_rank' => $fallRank,
            'rise_score' => $riseScore,
            'rise_rank' => $riseRank,
            'history_max_score' => (int)$playerArenaInfo['history_max_score'],
        ];

    }

    /**
     * 升降段信息
     * @param $period
     * @param $periodIndex
     * @param $playerLevel
     * @return array
     * @throws Exception
     */
    public function getRiseAndFallInfo($period, $periodIndex, $playerLevel) {
        $week = date("N") + 1;
        $rules = Static_CrossData::getArenaRulesList($week);
        $fallScore = $fallRank = $riseScore = $riseRank = 0;
        if(!empty($rules)) {
            $rulesInfo = $rules[$playerLevel];
            //降段线
            $levelRankList = $this->redis->getArenaLevelRank($period, $periodIndex, $playerLevel);
            //降段线
            if(!empty($rulesInfo['fall_num'])) {
                $fallList = array_slice($levelRankList, -$rulesInfo['fall_num'] - 1, 1, true);
                if(!empty($fallList)) {
                    $fallScore = array_values($fallList)[0];
                    $fallRank = $this->redis->getPlayerArenaRankLevel($period, $periodIndex, $playerLevel, array_keys($fallList)[0]);
                }
            }

            //升段线
            if(!empty($rulesInfo['rise_num'])) {
                $riseList = array_slice($levelRankList, $rulesInfo['rise_num'] - 1, 1, true);
                if(!empty($riseList)) {
                    $riseScore = array_values($riseList)[0];
                    $riseRank = $this->redis->getPlayerArenaRankLevel($period, $periodIndex, $playerLevel, array_keys($riseList)[0]);
                }
            }
        }

        return [
            (int)$fallScore,
            $fallRank,
            (int)$riseScore,
            $riseRank
            ];
    }

    /**
     *竞技场排行发奖
     * @return bool
     * @throws Exception
     */
    public function cronArenaRankReward() {
        $period = tt_month_third_monday();
        $lastDay = date("Ymd",strtotime("+7 days", strtotime($period)));
        $day = date("Ymd");
        //发奖时间
        if($day != $lastDay) {
            return false;
        }

        //获取批次
        $periodIndex = $this->getPeriodIndex();
        if(empty($periodIndex)) {
            return false;
        }

        //等级列表
//        $levelRewardList = Static_Data::getArenaLevelRewardList();
        //总榜
        $levelRewardList[0] = 'isALL';
        foreach ($levelRewardList as $level => $levelRewardInfo) {
            $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_ARENA, $level);
            if(empty($staticRankRewardList)) {
                continue;
            }
            list($rankRewardList, $messageList, $scoreLimits, $baseMessageId) = M('User_Rank')->getRankRewardList($staticRankRewardList);
            $lastRankReward = end($staticRankRewardList);
            //当天只能执行一次,加锁处理
            $lockKey = tt_create_rkey(['LOCK_ARENA_RANK_REWARD', $this->bigServerId, $level]);
            $lockResult = $this->addLock($lockKey, 86400 * 2, false);
            if(!$lockResult) {
                continue;
            }

            $rankList = $this->redis->getArenaLevelRank($period, $periodIndex, $level, 0 , $lastRankReward['max_rank'] - 1);
            foreach ($rankList as $playerStr => $score) {

                list($bigServerId, $playerId) = explode(':', $playerStr);
                //玩家已有的值
                $intScore = (int)$score;
                foreach ($rankRewardList as $rank => $rankMessageId){
                    unset($rankRewardList[$rank]);
                    //对应名次的限制条件
                    $rankLimitNum = !empty($scoreLimits[$rank]) ? $scoreLimits[$rank] : 0;
                    //上榜的玩家才有额外奖励(并且积分要大于系统配置的限制次数)
                    if ($intScore >= $rankLimitNum){
                        //判断是否是当前服务器玩家
                        if($bigServerId == $this->bigServerId) {
                            $messageIds = [$rankMessageId];
                            if ($baseMessageId) {
                                $messageIds[] = $baseMessageId;
                            }
                            M('User_Message')->setPlayerId($playerId);
                            foreach ($messageIds as $messageId) {
                                $message = $messageList[$messageId];
                                //发送邮件
                                M('User_Message')->createPlayerMessage($message);
                                Redis()->commitMulti();
                            }
                        }
                        break;
                    }
                }
            }

            Redis()->commitMulti();
        }

        return true;
    }

    /**
     * 公会榜单
     * @return array[]
     * @throws Exception
     */
    public function getArenaSocietyRankList() {
        $period = tt_month_third_monday();
        //获取批次
        $periodIndex = $this->getPeriodIndex();
        if(empty($periodIndex)) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $societyId = M('User_Society')->getPlayerSocietyId($this->uid);
        if(empty($societyId)) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }
        //榜单
        $rankList = $this->redis->getArenaSocietyRank($period, $periodIndex, $this->bigServerId, $societyId);

        $list = array();
        $playerIds = array_keys($rankList);
        $showPlayers = M('User_Season')->showPlayerInfoList($playerIds, Model_User_Lineup::LINEUP_TYPE_STAGE, Model_User_Lineup::LINEUP_SUBTYPE_COMMON, array('society' => 1));

        $playerStrs = array();
        foreach ($playerIds as $index => $playerId) {
            $playerStrs[] = tt_create_rkey(array($this->bigServerId, $playerId));
        }

        $playerArenaInfos = $this->redis->getPlayerArenaPeriodInfos($period, $periodIndex, $playerStrs, array('level'));
        foreach ($playerIds as $index => $playerId) {
            if(empty($showPlayers[$index])) {
                continue;
            }
            if(empty($showPlayers[$index]['society']['society_id'])) {
                continue;
            }
            if($showPlayers[$index]['society']['society_id'] != $societyId) {
                continue;
            }
            $info['player_info'] = $showPlayers[$index];
            $info['score'] = (int)$rankList[$playerId];
            $info['level'] = $playerArenaInfos[$index]['level'];
            $info['rank'] = $index + 1;
            $list[] = $info;
        }

        return array(
            'list' => $list,
        );
    }

    /**
     * @desc 获取玩家热门挑战战斗列表
     * @param $offset
     * @param $limit
     * @return array
     */
    public function getPopularFightList($offset, $limit){
        $period = tt_month_third_monday();
        $periodIndex = $this->getPeriodIndex();
        $bigServerId = $this->bigServerId;
        $playerId = $this->uid;

        $list = array();
        $matchList = $this->redis->getPlayerPopularFightList($period, $periodIndex, $bigServerId, $playerId, $offset, $offset + $limit - 1);
        if(!empty($matchList)){
            foreach($matchList as $matchId){

                $matchInfo = Redis("Nation")->getCenterMatchInfo($matchId);
                //主场玩家信息
                $matchInfo['host_player'] = $this->redis->getPlayerInfo($matchInfo['host_big_server_id'], $matchInfo['host_player_id']);
                //主场宣言
                $matchInfo['host_taunt'] = '';
                if (!empty($matchInfo['host_taunt_id'])){
                    $staticTauntInfo = Static_Data::getTauntInfo($matchInfo['host_taunt_id']);
                    $matchInfo['host_taunt'] = !empty($staticTauntInfo['message']) ? $staticTauntInfo['message'] : '';
                }

                //客场玩家信息
                $matchInfo['guest_player'] = $this->redis->getPlayerInfo($matchInfo['guest_big_server_id'], $matchInfo['guest_player_id']);
                //客场宣言
                $matchInfo['guest_taunt'] = '';
                if (!empty($matchInfo['guest_taunt_id'])){
                    $staticTauntInfo = Static_Data::getTauntInfo($matchInfo['guest_taunt_id']);
                    $matchInfo['guest_taunt'] = !empty($staticTauntInfo['message']) ? $staticTauntInfo['message'] : '';
                }

                $list[] = $matchInfo;
            }
        }

        return $list;
    }

    /**
     * 获取赛程列表
     * @param $period
     * @param $round
     * @param $leagueIndex
     * @return array
     * @throws Exception
     */
    public function getScheduleList($period, $round, $leagueIndex) {
        $currentPeriod = tt_month_third_monday();
        $period = $period ?: $currentPeriod;
        $periodIndex = $this->getPeriodIndex();
        $bigServerId = $this->bigServerId;
        $playerId = $this->uid;

        //比赛当前所在轮次
        $arenaPeriodInfo = $this->redis->getArenaPeriodInfo($period, $periodIndex, array('round'));
        if(empty($arenaPeriodInfo['round'])){
            E(Constant_Status::PARAM_ERROR);
        }

        //获取静态赛程列表
        $staticMatchList = Static_CrossData::getArenaMatchList();
        if(empty($round)) {
            $round = $arenaPeriodInfo['round'];
        }

        $staticMatchInfo = $staticMatchList[$round];

        //获取联盟列表
        $groupLeagueList = $this->redis->getArenaLeagueTemplateList($period, $periodIndex, $staticMatchInfo['type']);
        //获取玩家当前所在盟
        $playerAbilitys = $this->redis->getPlayerArenaLineupAbility($period, $periodIndex, $bigServerId, $playerId, Model_User_Lineup::LINEUP_TYPE_ARENA_TOP);
        $lineupSubTypes = $playerLeagueIndexList = array();
        $currentLeagueIndex = 1;
        if(!empty($playerAbilitys)) {
            foreach ($playerAbilitys as $lineupSubType => $ability) {
                $lineupSubTypes[] = $lineupSubType;
                $playerLeagueInfo = $this->redis->getPlayerArenaTeamInfo($period, $periodIndex, $bigServerId, $playerId, $lineupSubType, $staticMatchInfo['type'], array('round', 'out_round', 'league_id'));
                if(!empty($groupLeagueList[$playerLeagueInfo['league_id']])) {
                    $playerLeagueIndexList[] = $groupLeagueList[$playerLeagueInfo['league_id']];
                }
            }
            if(!empty($playerLeagueIndexList)) {
                $currentLeagueIndex = $playerLeagueIndexList[0];
            }
        }
        if(empty($leagueIndex)) {
            $leagueIndex = $currentLeagueIndex;
        } else {
            if($staticMatchInfo['type'] == self::LEAGUE_TYPE_2) {
                $leagueIndex = 1;
            }
        }
        $matchRes = array();
        if(!empty($groupLeagueList)) {
            foreach ($groupLeagueList as $leagueId => $leagueNo) {
                if($leagueIndex != $leagueNo) {
                    continue;
                }
                $matchList = $this->redis->getArenaLeagueMatchList($leagueId, $round);
                $matchInfos = $this->redis->getCenterMatchList($matchList, ['status', 'lineup_type', 'host_lineup_sub_type', 'guest_lineup_sub_type', 'host_big_server_id', 'host_player_id', 'guest_big_server_id', 'guest_player_id', 'round', 'start_time', 'host_score', 'guest_score', 'matches', 'report_id']);
                if (!empty($matchInfos)){
                    foreach ($matchInfos as $key => $match){

                        $match['match_id'] = $matchList[$key];

                        foreach (array('host', 'guest') as $position){
                            $match[$position.'_player_info'] = array();
                            if(!empty($position . '_player_id')) {
                                $match[$position.'_player_info'] = $this->redis->getPlayerInfo($match[$position . '_big_server_id'], $match[$position . '_player_id']);
                                $abilitys = $this->redis->getPlayerArenaLineupAbility($period, $periodIndex, $match[$position . '_big_server_id'], $match[$position . '_player_id'], $match['lineup_type']);
                                if(!empty($match[$position . '_lineup_sub_type'])) {
                                    $match[$position.'_player_info']['ability'] = $abilitys[$match[$position . '_lineup_sub_type']];
                                }
                            }
                        }
                        $matchRes[] = $match;
                    }
                }
            }
        }

        //事件列表
        $eventList = $this->redis->getArenaEventList($periodIndex);

        return array(
            'current_period' => $currentPeriod,
            'period' => $period,
            'current_round' => $arenaPeriodInfo['round'],
            'current_league_index' => $currentLeagueIndex,
            'league_index' => $leagueIndex,
            'list' => $matchRes,
            'lineup_sub_types' => $lineupSubTypes,
            'round' => $round,
            'event_list' => $eventList,
            'league_list' => $groupLeagueList,
            'player_league_index_list' => $playerLeagueIndexList,
        );

    }

    /**
     * 比赛数据对比(战前比赛详情)
     * @param $centerMatchId
     * @return array
     * @throws Exception
     */
    public function matchDiff($centerMatchId) {
        $matchInfo = $this->redis->getCenterMatchInfo($centerMatchId,
            array('type', 'round','start_time','host_big_server_id', 'host_player_id', 'host_lineup_sub_type', 'guest_big_server_id', 'guest_big_server_id', 'guest_player_id', 'guest_lineup_sub_type', 'period', 'period_index', 'host_score', 'guest_score',
                'winner', 'status', 'id','is_fight','report_id', 'host_odds', 'guest_odds', 'lineup_type'));
        if (!$matchInfo['host_player_id'] || !$matchInfo['guest_player_id'] || !$matchInfo['status']) {
            E(Constant_Status::PARAM_ERROR);
        }
        $showTeamInfoList = array();
        $lineupType = $matchInfo['lineup_type'];
        foreach (array('host', 'guest') as $side){
            $checkBigServerId = $matchInfo[$side.'_big_server_id'];
            $playerId = $matchInfo[$side.'_player_id'];
            $lineupSubType = $matchInfo[$side.'_lineup_sub_type'];
            if($checkBigServerId == $this->bigServerId){
                $showTeamInfoList[$side] = M('User_Nation')->getMatchPlayerInfo($playerId, $lineupType, $lineupSubType);
            }else{
                $centerPlayerInfo = $this->redis->getPlayerInfo($checkBigServerId, $playerId);
                if(empty($centerPlayerInfo['user_code'])){
                    E(Constant_Status::PARAM_ERROR);
                }
                $url = C('CENTER_CONFIG.url')."/Player/getNationMatchPlayer";
                $data = array(
                    'big_server_id'=>$checkBigServerId,
                    'user_code'=>$centerPlayerInfo['user_code'],
                    'lineup_type' => $lineupType,
                    'lineup_subtype' => $lineupSubType,
                    'game_id'=>C('CENTER_CONFIG.game_id'),
                    'time'=>tt_time(),
                );
                $data['sign'] = tt_get_api_sign($data['game_id'], C('CENTER_CONFIG.app_key'), $data['time']);
                $getRes = tt_send_post($url, $data);
                $getRes = json_decode($getRes, true);
                if(empty($getRes['result'])){
                    E(Constant_Status::CP_CARD_NATION_PLAYER_EMPTY);
                }
                $showTeamInfoList[$side] = $getRes['result'];
            }
        }
        $result =  array(
            'fight_type' => Model_User_Fight::FIGHT_TYPE_ARENA_TOP,
            'fight_stage' => $matchInfo['round'],
            'start_time' => $matchInfo['start_time'],
            'host' => $showTeamInfoList["host"],
            'guest' => $showTeamInfoList["guest"],
            'is_cross' => 1,
        );
        return $result;
    }

    /**
     * @desc 获取父比赛信息
     * @param $parentMatchId
     * @return void|array
     * @throws Exception
     */
    public function getParentMatchInfo($parentMatchId){
        $matchList = array();

        $parentMatchInfo = $this->redis->getCenterMatchInfo($parentMatchId);

        $period = tt_month_third_monday();
        //批次号验证
        if (empty($parentMatchInfo['period']) || $parentMatchInfo['period'] != $period) {
            E(Constant_Status::PARAM_ERROR);
        }

        //比赛类型验证
        if (empty($parentMatchInfo['type']) || $parentMatchInfo['type'] != Model_User_Fight::FIGHT_TYPE_ARENA_TOP) {
            E(Constant_Status::PARAM_ERROR);
        }

        $playerInfoList = array();
        foreach (array('host', 'guest') as $position){
            $parentMatchInfo[$position.'_player_info'] = $this->redis->getPlayerInfo($parentMatchInfo[$position . '_big_server_id'], $parentMatchInfo[$position . '_player_id']);
            $abilitys = $this->redis->getPlayerArenaLineupAbility($period, $parentMatchInfo['period_index'], $parentMatchInfo[$position . '_big_server_id'], $parentMatchInfo[$position . '_player_id'], $parentMatchInfo['lineup_type']);
            $parentMatchInfo[$position.'_player_info']['ability'] = $abilitys[$parentMatchInfo[$position . '_lineup_sub_type']];
            $playerInfoList[$parentMatchInfo[$position . '_big_server_id']][$parentMatchInfo[$position . '_player_id']][$parentMatchInfo[$position . '_lineup_sub_type']] = $parentMatchInfo[$position.'_player_info'];
        }

        $matchIds = json_decode($parentMatchInfo['matches'], true);
        if (!empty($matchIds)){
            $matchList = $this->redis->getCenterMatchList($matchIds, ['status', 'lineup_type', 'host_lineup_sub_type', 'guest_lineup_sub_type', 'host_big_server_id', 'host_player_id', 'guest_big_server_id', 'guest_player_id', 'round', 'start_time', 'host_score', 'guest_score', 'matches', 'report_id']);

            if (!empty($matchList)){
                foreach ($matchList as $key => &$match){
                    $match['match_id'] = $matchIds[$key];
                    foreach (array('host', 'guest') as $position){
                        $match[$position.'_player_info'] = $playerInfoList[$match[$position . '_big_server_id']][$match[$position . '_player_id']][$match[$position . '_lineup_sub_type']];
                    }
                }
            }
        }

        $parentMatchData = array(
            'league_id'                  => $parentMatchInfo['league_id'],
            'host_score'                 => $parentMatchInfo['host_score'],
            'guest_score'                => $parentMatchInfo['guest_score'],
            'status'                     => $parentMatchInfo['status'],
            'start_time'                 => $parentMatchInfo['start_time'],
            'host_player_info'           => $parentMatchInfo['host_player_info'],
            'guest_player_info'          => $parentMatchInfo['guest_player_info'],
            'subtype'                    => $parentMatchInfo['subtype'],
        );
        return array('parent_match_info' => $parentMatchData, 'match_list' => $matchList);
    }

    /**
     * @desc 获取战报积分详情
     * @param $reportId
     * @return mixed
     */
    public function getReportScoreInfo($reportId){

        $fightFinishTaskInfo = $this->redis->getPlayerArenaFightFinishTaskInfo($this->bigServerId, $this->uid, $reportId);
        $taskIds = !empty($fightFinishTaskInfo['task_ids']) ? json_decode($fightFinishTaskInfo['task_ids'], true) : [];
        $fightFinishTaskInfo['event_tasks'] = !empty($fightFinishTaskInfo['event_tasks']) ? json_decode($fightFinishTaskInfo['event_tasks'], true) : [];

        $taskList = array();

        if (!empty($taskIds)){
            foreach ($taskIds as $taskId){
                $staticArenaFightTaskInfo = Static_CrossData::getArenaFightTaskInfo($taskId);
                $taskList[$taskId] = array('sub_type' => $staticArenaFightTaskInfo['sub_type'], 'title' => $staticArenaFightTaskInfo['title'], 'score' => $staticArenaFightTaskInfo['score']);
            }
        }
        $fightFinishTaskInfo['task_list'] = $taskList;

        $fightFinishTaskInfo['event_name'] = '';
        if (!empty($fightFinishTaskInfo['event_id'])){
            $staticArenaEventInfo = Static_CrossData::getArenaEventInfo($fightFinishTaskInfo['event_id']);
            $fightFinishTaskInfo['event_name'] = !empty($staticArenaEventInfo['name']) ? $staticArenaEventInfo['name'] : '';
        }


        return $fightFinishTaskInfo;
    }

    /**
     * @desc 获取事件任务积分信息
     * @param $eventId
     * @return array[]
     * @throws Exception
     */
    public function getEventFightTaskInfo($eventId){
        $taskList = array();

        $staticArenaEventInfo = Static_CrossData::getArenaEventInfo($eventId);
        $fightTaskIdArr = !empty($staticArenaEventInfo['fight_task_ids']) ? json_decode($staticArenaEventInfo['fight_task_ids'], true) : [];

        if (!empty($fightTaskIdArr)){
            foreach ($fightTaskIdArr as $taskId => $score){
                $staticArenaFightTaskInfo = Static_CrossData::getArenaFightTaskInfo($taskId);
                $taskList[$taskId] = array('title' => $staticArenaFightTaskInfo['title'], 'score' => $score);
            }
        }

        unset($staticArenaEventInfo['sort'], $staticArenaEventInfo['fight_task_ids']);
        return array('task_list' => $taskList, 'event_info' => $staticArenaEventInfo);
    }

    /**
     * 发放轮次奖励
     * @param $period
     * @param $periodIndex
     * @param $round
     * @param $playerStr
     * @return true
     * @throws Exception
     */
    public function sendArenaOutReward($period, $periodIndex, $round, $playerId, $lineupSubType){
        $bigServerId = C('APP_INFO.server_id');
        $messageId = 0;
        //冠军
        if(self::MAX_ROUND == $round) {
            $type = self::LEAGUE_TYPE_2;
            $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ARENA, true);
            if(!empty($config['champion_reward']['message_id'])) {
                $messageId = $config['champion_reward']['message_id'];
            }
        } else {
            //轮次淘汰奖励
            $staticMatchList = Static_CrossData::getArenaMatchList();
            if(empty($staticMatchList[$round])) {
                E(Constant_Status::PARAM_ERROR);
            }
            $staticMatchInfo = $staticMatchList[$round];
            $messageId = $staticMatchInfo['message_id'];
            $type = $staticMatchInfo['type'];
        }
        if(!empty($messageId)) {
            $staticMessage = Static_Data::getMessageById($messageId);
            if (empty($staticMessage)){
                E(Constant_Status::PARAM_ERROR);
            }
            M('User_Message')->setPlayerId($playerId)->createPlayerMessage($staticMessage);
            //写入领奖记录
            $this->redis->setPlayerArenaTeamInfo($period, $periodIndex, $bigServerId, $playerId, $lineupSubType, $type, array('reward_time' => time(), 'message_id' => $messageId));
        }
        return true;
    }

    /**
     * 复制阵容
     * @param $period
     * @param $periodIndex
     * @param $playerId
     * @param $sourceLineupType
     * @param $targetLineupType
     * @param $targetLineupSubType
     * @return array
     * @throws Exception
     */
    public function copyLineup($period, $periodIndex, $playerId, $sourceLineupType, $targetLineupType, $targetLineupSubType) {
        //玩家阵容信息
        $lineupId =  M('User_Lineup')->getLineupIdByType($playerId, $targetLineupType, $targetLineupSubType);
        if(empty($lineupId)){
            $lineupInfo = M("User_Lineup")->setPlayerId($playerId)->copyLineup($sourceLineupType, $targetLineupType, Model_User_Lineup::LINEUP_SUBTYPE_COMMON, $targetLineupSubType);
            if(empty($lineupInfo['lineup_info']['id'])){
                E(Constant_Status::DATA_EXCEPTION);
            }
            $lineupAbility = $lineupInfo['lineup_info']['ability'];
            $lineupId = $lineupInfo['lineup_info']['id'];
        } else {
            $lineupInfo = Redis('Lineup')->getLineupInfo($lineupId, array('ability'));
            $lineupAbility = $lineupInfo['ability'];
        }
        //写入战力
        $lineupTypeAbility[$targetLineupSubType] = $lineupAbility;
        $this->redis->addPlayerArenaLineupAbility($period, $periodIndex, $this->bigServerId, $playerId, $targetLineupType, json_encode($lineupTypeAbility));
        //玩家阵容类型对应ID
        $playerStr = $this->bigServerId . ':' . $playerId;
        $this->redis->addLineupIdForLineupType($period, $periodIndex, $playerStr, $targetLineupType, $targetLineupSubType, $lineupId);

        return array(
            'lineup_id' => $lineupId,
            'lineup_ability' => $lineupAbility,
        );
    }

    /**
     * 积分赛战报列表
     * @return array
     */
    public function getPevMatchList() {
        $period = tt_month_third_monday();
        $periodIndex = $this->getPeriodIndex();
        $bigServerId = $this->bigServerId;
        $playerId = $this->uid;

        $list = array();
        $playerStr = $bigServerId . ':' . $playerId;
        $matchList = $this->redis->getPlayerPveMatchList($period, $periodIndex, $playerStr, self::MAX_MATCH_NUM - 1);
        if(!empty($matchList)){
            foreach($matchList as $matchId){

                $matchInfo = Redis("Nation")->getCenterMatchInfo($matchId);
                //主场玩家信息
                $matchInfo['host_player'] = $this->redis->getPlayerInfo($matchInfo['host_big_server_id'], $matchInfo['host_player_id']);

                $abilitys = $this->redis->getPlayerArenaLineupAbility($period, $periodIndex, $matchInfo['host_big_server_id'], $matchInfo['host_player_id'], Model_User_Lineup::LINEUP_TYPE_ARENA_PVE);
                if(!empty($abilitys)) {
                    $matchInfo['host_player']['ability'] = $abilitys[0];
                }
                //客场玩家信息
                $matchInfo['guest_player'] = $this->redis->getPlayerInfo($matchInfo['guest_big_server_id'], $matchInfo['guest_player_id']);
                $abilitys = $this->redis->getPlayerArenaLineupAbility($period, $periodIndex, $matchInfo['guest_big_server_id'], $matchInfo['guest_player_id'], Model_User_Lineup::LINEUP_TYPE_ARENA_PVE);
                if(!empty($abilitys)) {
                    $matchInfo['guest_player']['ability'] = $abilitys[0];
                }

                $list[] = $matchInfo;
            }
        }

        return $list;
    }

    /**
     * 获取每日奖励
     * @return array
     * @throws Exception
     */
    public function getArenaDayRewardList() {
        $period = tt_month_third_monday();
        $periodIndex = $this->getPeriodIndex();
        $bigServerId = $this->bigServerId;
        $playerId = $this->uid;

        $dayRewardList = Static_Data::getArenaDayRewardList();
        $list = array();
        $day = date('Ymd');
//        $playerArenaDayInfo = $this->redis->getPlayerArenaDayInfo($period, $periodIndex, $day, $bigServerId, $playerId, array('fight_num', 'max_streak_win', 'single_max_score', 'score'));
        $playerArenaDayInfo = $this->redis->getPlayerDateInfo($bigServerId, $playerId, $day, array('fight_num', 'max_streak_win', 'single_max_score', 'score'));
        $fightNum = (int)$playerArenaDayInfo['fight_num'] ?: 0;
        $score = (int)$playerArenaDayInfo['score'] ?: 0;
        $singleMaxScore = (int)$playerArenaDayInfo['single_max_score'] ?: 0;
        $maxStreakWin = (int)$playerArenaDayInfo['max_streak_win'] ?: 0;
        $dayArenaIds = array_keys($dayRewardList);
        //获取玩家每日奖励领取记录
        $playerDayRewardInfos = $this->redis->getPlayerDayRewardInfos($period, $periodIndex, $day, $playerId, $dayArenaIds, array('create_time'));
        foreach ($dayArenaIds as $index => $dayArenaId) {
            $dayRewardInfo = $dayRewardList[$dayArenaId];
            $info['id'] = $dayArenaId;
            $info['type'] = $dayRewardInfo['type'];
            $info['title'] = $dayRewardInfo['title'];
            $info['num'] = $dayRewardInfo['num'];
            $reward =  Static_Data::getRewardDetailInfo($dayRewardInfo['reward_detail_id']);
            $info['reward_info'] = array();
            if(!empty($reward['awards'])) {
                $info['reward_info'] = tt_get_view_rewards($reward['awards']);
            }
            $info['status'] = $playerNum = 0;
            switch ($dayRewardInfo['type']) {
                case self::DAY_REWARDED_1:
                    $playerNum = $fightNum;
                    break;
                case self::DAY_REWARDED_2:
                    $playerNum = $score;
                    break;
                case self::DAY_REWARDED_3:
                    $playerNum = $singleMaxScore;
                    break;
                case self::DAY_REWARDED_4:
                    $playerNum = $maxStreakWin;
                    break;

            }
            $info['has_num'] = $playerNum;
            if($playerNum >= $dayRewardInfo['num']) {
                $info['status'] = 1;
            }
            if(!empty($playerDayRewardInfos[$index]['create_time'])) {
                $info['status'] = 2;
            }
            $list[] = $info;
        }

        return array(
            'list' => $list,
            'fight_num' => $fightNum,
            'score' => $score,
            'single_max_score' => $singleMaxScore,
            'max_streak_win' => $maxStreakWin,
        );

    }

    /**
     * 领取每日奖励
     * @param $id
     * @return array
     * @throws Exception
     */
    public function receiveArenaDayReward($id) {
        $this->addLock();
        $period = tt_month_third_monday();
        $periodIndex = $this->getPeriodIndex();
        $bigServerId = $this->bigServerId;
        $playerId = $this->uid;

        $dayRewardList = Static_Data::getArenaDayRewardList();
        if(empty($dayRewardList[$id])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $dayRewardInfo = $dayRewardList[$id];

        $day = date('Ymd');
        $playerDayRewardInfo = $this->redis->getPlayerDayRewardInfo($period, $periodIndex, $day, $playerId, $id, array('create_time'));
        if(!empty($playerDayRewardInfo['create_time'])) {
            E(Constant_Status::ACTIVITY_REWARD_RECEIVED);
        }
//        $playerArenaDayInfo = $this->redis->getPlayerArenaDayInfo($period, $periodIndex, $day, $bigServerId, $playerId, array('fight_num', 'max_streak_win', 'single_max_score', 'score'));
        $playerArenaDayInfo = $this->redis->getPlayerDateInfo($bigServerId, $playerId, $day, array('fight_num', 'max_streak_win', 'single_max_score', 'score'));
        $fightNum = (int)$playerArenaDayInfo['fight_num'] ?: 0;
        $score = (int)$playerArenaDayInfo['score'] ?: 0;
        $singleMaxScore = (int)$playerArenaDayInfo['single_max_score'] ?: 0;
        $maxStreakWin = (int)$playerArenaDayInfo['max_streak_win'] ?: 0;

        $playerNum = 0;
        switch ($dayRewardInfo['type']) {
            case self::DAY_REWARDED_1:
                $playerNum = $fightNum;
                break;
            case self::DAY_REWARDED_2:
                $playerNum = $score;
                break;
            case self::DAY_REWARDED_3:
                $playerNum = $singleMaxScore;
                break;
            case self::DAY_REWARDED_4:
                $playerNum = $maxStreakWin;
                break;
        }

        if($playerNum < $dayRewardInfo['num']) {
            E(Constant_Status::ACTIVITY_NOT_ENOUGH);
        }
        $reward =  Static_Data::getRewardDetailInfo($dayRewardInfo['reward_detail_id']);
        if(empty($reward['awards'])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $exchange = array();
        tt_reward_to_exchange($reward['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        //写入玩家领奖记录
        $this->redis->setPlayerDayRewardInfo($period, $periodIndex, $day, $playerId, $id, array('create_time' => time()), $this->playerExpireTime);
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'arena', array('day_arena_id' => $id));
        return array(
          'exchange' => $exchangeResult,
        );
    }

    /**
     * 获取生涯奖励
     * @return array
     * @throws Exception
     */
    public function getArenaSeasonRewardList() {
        $period = tt_month_third_monday();
        $periodIndex = $this->getPeriodIndex();
        $bigServerId = $this->bigServerId;
        $playerId = $this->uid;

        $seasonRewardList = Static_Data::getArenaSeasonRewardList();
        if(empty($seasonRewardList)) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $list = array();
        $playerArenaInfo = $this->redis->getPlayerArenaPeriodInfo($period, $periodIndex, $bigServerId, $playerId, array('fight_num', 'max_streak_win', 'single_max_score', 'accumulation_score', 'cost_item_1', 'cost_item_2', 'cost_item_3'));
        $fightNum = (int)$playerArenaInfo['fight_num'] ?: 0;
        $score = (int)$playerArenaInfo['accumulation_score'] ?: 0;
        $singleMaxScore = (int)$playerArenaInfo['single_max_score'] ?: 0;
        $maxStreakWin = (int)$playerArenaInfo['max_streak_win'] ?: 0;
        $costItem1 = (int)$playerArenaInfo['cost_item_1'] ?: 0; //热门挑战普通挑战券消耗
        $costItem2 = (int)$playerArenaInfo['cost_item_2'] ?: 0;//热门挑战特级挑战券消耗
        $costItem3 = (int)$playerArenaInfo['cost_item_3'] ?: 0;//热门挑战顶级挑战券消耗

        //布阵数量
        $lineupTypeAbilitys = $this->redis->getPlayerArenaLineupAbility($period, $periodIndex, $bigServerId, $playerId, Model_User_Lineup::LINEUP_TYPE_ARENA_TOP);
        $lineupNum = count($lineupTypeAbilitys);

        //获取玩家淘汰轮次
        $outRound = $this->getPlayerArenaOutRound($period, $periodIndex, $bigServerId, $playerId, $lineupTypeAbilitys);

        $seasonArenaIds = array_keys($seasonRewardList);
        //获取玩家每日奖励领取记录
        $playerSeasonRewardInfos = $this->redis->getPlayerSeasonRewardInfos($period, $periodIndex, $playerId, $seasonArenaIds, array('create_time'));
        foreach ($seasonArenaIds as $index => $seasonArenaId) {
            $seasonRewardInfo = $seasonRewardList[$seasonArenaId];
            $info['id'] = $seasonArenaId;
            $info['type'] = $seasonRewardInfo['type'];
            $info['sub_type'] = $seasonRewardInfo['sub_type'];
            $info['title'] = $seasonRewardInfo['title'];
            $info['num'] = $seasonRewardInfo['num'];
            $reward =  Static_Data::getRewardDetailInfo($seasonRewardInfo['reward_detail_id']);
            $info['reward_info'] = array();
            if(!empty($reward['awards'])) {
                $info['reward_info'] = tt_get_view_rewards($reward['awards']);
            }
            $info['status'] = $playerNum = 0;
            if($seasonRewardInfo['type'] == self::SEASON_REWARD_TYPE_1) {
                switch ($seasonRewardInfo['sub_type']) {
                    case 1:
                        $playerNum = $maxStreakWin;
                        break;
                    case 2:
                        $playerNum = $fightNum;
                        break;
                    case 3:
                        $playerNum = $score;
                        break;
                    case 4:
                        $playerNum = $singleMaxScore;
                        break;
                }
            } else if($seasonRewardInfo['type'] == self::SEASON_REWARD_TYPE_2) {
                switch ($seasonRewardInfo['sub_type']) {
                    case 1:
                        $playerNum = $costItem1;
                        break;
                    case 2:
                        $playerNum = $costItem2;
                        break;
                    case 3:
                        $playerNum = $costItem3;
                        break;
                }
            } else if($seasonRewardInfo['type'] == self::SEASON_REWARD_TYPE_3) {
                switch ($seasonRewardInfo['sub_type']) {
                    case 1:
                        $playerNum = $lineupNum;
                        break;
                    case 2:
                        $playerNum = $outRound;
                        break;
                }
            }
            $info['has_num'] = $playerNum;
            if($playerNum >= $seasonRewardInfo['num']) {
                $info['status'] = 1;
            }
            if(!empty($playerSeasonRewardInfos[$index]['create_time'])) {
                $info['status'] = 2;
            }
            $list[] = $info;
        }

        return array(
            'list' => $list,
            'fight_num' => $fightNum,
            'score' => $score,
            'single_max_score' => $singleMaxScore,
            'max_streak_win' => $maxStreakWin,
            'cost_item_1' => $costItem1,
            'cost_item_2' => $costItem2,
            'cost_item_3' => $costItem3,
            'lineup_num' => $lineupNum,
            'out_round' => $outRound,
        );

    }

    /**
     * 领取生涯奖励
     * @param $id
     * @return array
     * @throws Exception
     */
    public function receiveArenaSeasonReward($id) {
        $this->addLock();
        $period = tt_month_third_monday();
        $periodIndex = $this->getPeriodIndex();
        $bigServerId = $this->bigServerId;
        $playerId = $this->uid;

        $seasonRewardList = Static_Data::getArenaSeasonRewardList();
        if(empty($seasonRewardList[$id])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $seasonRewardInfo = $seasonRewardList[$id];

        $playerDayRewardInfo = $this->redis->getPlayerSeasonRewardInfo($period, $periodIndex, $playerId, $id, array('create_time'));
        if(!empty($playerDayRewardInfo['create_time'])) {
            E(Constant_Status::ACTIVITY_REWARD_RECEIVED);
        }

        $playerArenaInfo = $this->redis->getPlayerArenaPeriodInfo($period, $periodIndex, $bigServerId, $playerId, array('fight_num', 'max_streak_win', 'single_max_score', 'accumulation_score', 'cost_item_1', 'cost_item_2', 'cost_item_3'));
        $fightNum = (int)$playerArenaInfo['fight_num'] ?: 0;
        $score = (int)$playerArenaInfo['accumulation_score'] ?: 0;
        $singleMaxScore = (int)$playerArenaInfo['single_max_score'] ?: 0;
        $maxStreakWin = (int)$playerArenaInfo['max_streak_win'] ?: 0;
        $costItem1 = (int)$playerArenaInfo['cost_item_1'] ?: 0; //热门挑战普通挑战券消耗
        $costItem2 = (int)$playerArenaInfo['cost_item_2'] ?: 0;//热门挑战特级挑战券消耗
        $costItem3 = (int)$playerArenaInfo['cost_item_3'] ?: 0;//热门挑战顶级挑战券消耗

        //布阵数量
        $lineupTypeAbilitys = $this->redis->getPlayerArenaLineupAbility($period, $periodIndex, $bigServerId, $playerId, Model_User_Lineup::LINEUP_TYPE_ARENA_TOP);
        $lineupNum = count($lineupTypeAbilitys);

        //获取玩家淘汰轮次
        $outRound = $this->getPlayerArenaOutRound($period, $periodIndex, $bigServerId, $playerId, $lineupTypeAbilitys);

        $playerNum = 0;
        if($seasonRewardInfo['type'] == self::SEASON_REWARD_TYPE_1) {
            switch ($seasonRewardInfo['sub_type']) {
                case 1:
                    $playerNum = $maxStreakWin;
                    break;
                case 2:
                    $playerNum = $fightNum;
                    break;
                case 3:
                    $playerNum = $score;
                    break;
                case 4:
                    $playerNum = $singleMaxScore;
                    break;
            }
        } else if($seasonRewardInfo['type'] == self::SEASON_REWARD_TYPE_2) {
            switch ($seasonRewardInfo['sub_type']) {
                case 1:
                    $playerNum = $costItem1;
                    break;
                case 2:
                    $playerNum = $costItem2;
                    break;
                case 3:
                    $playerNum = $costItem3;
                    break;
            }
        } else if($seasonRewardInfo['type'] == self::SEASON_REWARD_TYPE_3) {
            switch ($seasonRewardInfo['sub_type']) {
                case 1:
                    $playerNum = $lineupNum;
                    break;
                case 2:
                    $playerNum = $outRound;
                    break;
            }
        }

        if($playerNum < $seasonRewardInfo['num']) {
            E(Constant_Status::ACTIVITY_NOT_ENOUGH);
        }
        $reward =  Static_Data::getRewardDetailInfo($seasonRewardInfo['reward_detail_id']);
        if(empty($reward['awards'])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $exchange = array();
        tt_reward_to_exchange($reward['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        //写入玩家领奖记录
        $this->redis->setPlayerSeasonRewardInfo($period, $periodIndex, $playerId, $id, array('create_time' => time()), $this->playerExpireTime);
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'arena', array('season_arena_id' => $id));
        return array(
            'exchange' => $exchangeResult,
        );
    }

    /**
     * 获取玩家淘汰轮次
     * @param $period
     * @param $periodIndex
     * @param $bigServerId
     * @param $playerId
     * @param $lineupTypeAbilitys
     * @return int|mixed
     */
    public function getPlayerArenaOutRound($period, $periodIndex, $bigServerId, $playerId, $lineupTypeAbilitys) {

        $outRoundList = array();
        if(!empty($lineupTypeAbilitys)) {
            foreach ($lineupTypeAbilitys as $lineupSubType => $lineupAbility) {
                foreach (array(self::LEAGUE_TYPE_1, self::LEAGUE_TYPE_2) as $leagueType) {
                    $playerLeagueInfo = $this->redis->getPlayerArenaTeamInfo($period, $periodIndex, $bigServerId, $playerId, $lineupSubType, $leagueType, array('out_round'));
                    if(empty($playerLeagueInfo)) {
                        continue;
                    }

                    $outRoundList[] = $playerLeagueInfo['out_round'];
                }
            }
        }
        $outRound = 0;
        if(!empty($outRoundList)) {
            $outRound = max($outRoundList);
        }
        return (int)$outRound;
    }

    /**
     * 名人堂
     * @param $type
     * @param int $period
     * @return array[]
     * @throws Exception
     */
    public function getArenaHistoryData($type, $period = 0) {
        $periodIndex = $this->getPeriodIndex();
        $eventList = $this->redis->getArenaEventList($periodIndex);
        if(empty($period)) {
            $evenNum = count($eventList);
            if($evenNum == 1) {
                $historyPeriods = array_keys($eventList);
                $period = $historyPeriods[0];
            }
            if($evenNum > 1) {
                $period = tt_month_third_monday();
                $period = tt_month_third_monday(strtotime($period));
            }
        }
        $rules = Static_CrossData::getArenaRulesList(1);
        if(empty($rules)) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $list = $topList = $historyMaxScoreInfo = array();
        //lingking image = ''
        $currPlayer = Redis('Player')->getPlayerById($this->uid, ['channel']);
        if(!empty($eventList[$period])) {
            if($type == 1) {
                $rules = array_keys($rules);
                foreach ($rules as $level) {
                    $info = array();
                    $arenaHistoryPveData = $this->redis->getArenaHistoryPveData($period, $periodIndex, $level, 1);
                    if (empty($arenaHistoryPveData)) {
                        continue;
                    }
                    foreach ($arenaHistoryPveData as $playerStr => $score) {
                        $info['score'] = (int)$score;
                        $info['level'] = $level;
                        list($bigServerId, $playerId) = explode(':', $playerStr);
                        $info['player_info'] = $this->redis->getArenaHistoryPlayerInfo($bigServerId, $playerId);
                        if(!empty($info['player_info']['image']) && $currPlayer['channel'] == 'linking'){
                            $info['player_info']['image'] = '';
                        }
                        //获取阵容快照
                        $info['lineup_info'] = $this->redis->getArenaHistoryPlayerLineupInfo($period, $periodIndex, $bigServerId, $playerId, Model_User_Lineup::LINEUP_TYPE_ARENA_PVE, 0);
                        $info['out_round'] = 0;
                        $outRound = array();
                        foreach (array(Model_User_Lineup::LINEUP_SUBTYPE_ARENA_ONE, Model_User_Lineup::LINEUP_SUBTYPE_ARENA_TOW) as $lineupType) {
                            $levelInfo = $this->redis->getArenaHistoryPlayerLevelInfo($period, $periodIndex, $bigServerId, $playerId);
                            if(empty($levelInfo['out_round_' . $lineupType])) {
                                continue;
                            }
                            $outRound[] = $levelInfo['out_round_' . $lineupType];
                        }
                        if(!empty($outRound)) {
                            $info['out_round'] = max($outRound);
                        }

                        break;
                    }
                    if(!empty($info)) {
                        $list[] = $info;
                    }
                }
                //历史最大玩家信息+积分
                $arenaPve = $this->redis->getArenaPveInfo(array('history_max_score', 'player_str'));
                if(!empty($arenaPve)) {
                    $historyMaxScoreInfo['history_max_score'] = (int)$arenaPve['history_max_score'];
                    $historyMaxScoreInfo['player_info'] = array();
                    if(!empty($arenaPve['player_str'])) {
                        list($bigServerId, $playerId) = explode(':', $arenaPve['player_str']);
                        $hisPlayerInfo = $this->redis->getArenaHistoryPlayerInfo($bigServerId, $playerId);
                        if(!empty($hisPlayerInfo['image']) && $currPlayer['channel'] == 'linking'){
                            $hisPlayerInfo['image'] = '';
                        }
                        $historyMaxScoreInfo['player_info'] = $hisPlayerInfo;
                    }
                }
            }

            if($type == 2) {
                $staticMatchList = Static_CrossData::getArenaMatchList();
                $rounds = array_keys($staticMatchList);
                $maxRound = max($rounds);
                foreach ($staticMatchList as $round => $staticMatchInfo) {
                    if($staticMatchInfo['type'] != self::LEAGUE_TYPE_2) {
                        continue;
                    }
                    $arenaHistoryTopInfo = $this->redis->getArenaHistoryTopData($period, $periodIndex, $round);
                    foreach ($arenaHistoryTopInfo as $playerStr) {
                        list($bigServerId, $playerId, $lineupSubType) = explode(':', $playerStr);
                        $rowTopPlayer = $this->redis->getArenaHistoryPlayerInfo($bigServerId, $playerId);
                        if(!empty($rowTopPlayer['image']) && $currPlayer['channel'] == 'linking'){
                            $rowTopPlayer['image'] = '';
                        }
                        $topList[$round]['player_info'][] = $rowTopPlayer;
                        //获取阵容快照
                        $topList[$round]['lineup_info'][] = $this->redis->getArenaHistoryPlayerLineupInfo($period, $periodIndex, $bigServerId, $playerId, Model_User_Lineup::LINEUP_TYPE_ARENA_TOP, $lineupSubType);
                        //积分-段位
                        $topList[$round]['level_info'][] = $this->redis->getArenaHistoryPlayerLevelInfo($period, $periodIndex, $bigServerId, $playerId);
                    }
                }

                //冠军
                $arenaHistoryTopInfo = $this->redis->getArenaHistoryTopData($period, $periodIndex, $maxRound + 1);
                foreach ($arenaHistoryTopInfo as $playerStr) {
                    list($bigServerId, $playerId, $lineupSubType) = explode(':', $playerStr);
                    $rowChamPlayer = $this->redis->getArenaHistoryPlayerInfo($bigServerId, $playerId);
                    if(!empty($rowChamPlayer['image']) && $currPlayer['channel'] == 'linking'){
                        $rowChamPlayer['image'] = '';
                    }
                    $topList[$maxRound + 1]['player_info'][] = $rowChamPlayer;
                    //获取阵容快照
                    $topList[$maxRound + 1]['lineup_info'][] = $this->redis->getArenaHistoryPlayerLineupInfo($period, $periodIndex, $bigServerId, $playerId, Model_User_Lineup::LINEUP_TYPE_ARENA_TOP, $lineupSubType);
                    //积分-段位
                    $topList[$maxRound + 1]['level_info'][] = $this->redis->getArenaHistoryPlayerLevelInfo($period, $periodIndex, $bigServerId, $playerId);
                }
            }
        }

        return array(
            'current_period' => $period,
            'list' => $list,
            'top' => $topList,
            'event_list' => array_keys($eventList),
            'history_max_info' => $historyMaxScoreInfo,
        );
    }


    /**
     * 巅峰赛首页
     * @return array
     * @throws Exception
     */
    public function getArenaTopIndex() {
        $this->getArenaStatus();
        $period = tt_month_third_monday();
        $periodIndex = $this->getPeriodIndex();
        list($lineupStartTime, $lineupEndTime) = $this->getArenaLineupTime();

        $lastMonth = mktime(0, 0, 0, date("m", strtotime($period))-1, 1, date("Y"));
        $lastMonthPeriod = tt_month_third_monday($lastMonth);
        //冠军
        $arenaHistoryTopInfo = $this->redis->getArenaHistoryTopData($lastMonthPeriod, $periodIndex, 10);
        $championPlayerInfo = array();
        //lingking image = ''
        $currPlayer = Redis('Player')->getPlayerById($this->uid, ['channel']);
        if(!empty($arenaHistoryTopInfo)) {
            foreach ($arenaHistoryTopInfo as $playerStr) {
                list($bigServerId, $playerId) = explode(':', $playerStr);
                $championPlayerInfo = $this->redis->getArenaHistoryPlayerInfo($bigServerId, $playerId);
                if(!empty($championPlayerInfo['image']) && $currPlayer['channel'] == 'linking'){
                    $championPlayerInfo['image'] = '';
                }
                break;
            }
        }

        //获取静态赛程列表
        $staticMatchList = Static_CrossData::getArenaMatchList();
        if(empty($staticMatchList)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $list = array();
        foreach ($staticMatchList as $round => $staticMatchInfo) {
            $info['round'] = $round;
            $rewardInfo = Static_Data::getRewardDetailInfo($staticMatchInfo['reward_detail_id']);
            $info['reward_info'] = tt_get_view_rewards($rewardInfo['awards']);
            $list[] = $info;
        }

        //冠军奖励
        $championRewardInfo = array();
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ARENA, true);
        if(!empty($config['champion_reward']['reward_detail_id'])) {
            $rewardInfo = Static_Data::getRewardDetailInfo($config['champion_reward']['reward_detail_id']);
            $championRewardInfo = tt_get_view_rewards($rewardInfo['awards']);
        }

        //巅峰赛人数
        $topPlayerList = $this->redis->getArenaTopPlayerList($period, $periodIndex);
        $topPlayerStr = tt_create_rkey(array($this->bigServerId, $this->uid, Model_User_Lineup::LINEUP_SUBTYPE_ARENA_ONE));
        $isJoin = !empty($topPlayerList[$topPlayerStr]) ? 1 : 0;
        //布阵数量
        $lineupTypeAbilitys = $this->redis->getPlayerArenaLineupAbility($period, $periodIndex, $this->bigServerId, $this->uid, Model_User_Lineup::LINEUP_TYPE_ARENA_TOP);
        $lineupNum = count($lineupTypeAbilitys);

        //事件列表
        $eventList = $this->redis->getArenaEventList($periodIndex);
        $periodList = array_keys($eventList);
        $prePeriod = 0;
        $preTopPlayerList = array();
        if(count($eventList) > 1) {
            $prePeriod = $periodList[count($eventList) - 2];
            $preTopPlayerList = $this->redis->getArenaTopPlayerList($period, $periodIndex);
        }

        return array(
            'match_list' => $list,
            'lineup_start_time' => $lineupStartTime,
            'lineup_end_time' => $lineupEndTime,
            'champion_player_info' => $championPlayerInfo,
            'champion_reward_info' => $championRewardInfo,
            'top_player_num' => (int)count($topPlayerList),
            'lineup_num' => $lineupNum,
            'event_list' => $eventList,
            'period_list' => $periodList,
            'pre_period' => $prePeriod,
            'pre_top_player_num' => (int)count($preTopPlayerList),
            'is_join' => $isJoin,
        );
    }

    /**
     * 奖励红点
     * @param $data
     * @return int[]|void
     * @throws Exception
     */
    public function queueUpdateFlag($data = array())
    {
        $period = tt_month_third_monday();
        $periodIndex = $this->getPeriodIndex();
        //榜单是否更新完毕
        $day = date("Ymd");
        $lastDay = date("Ymd", strtotime("+6 days", strtotime($period)));
        //发奖时间
        $flagDay = $flagSeason = $isEnoughMatch = 0;
        $bigServerId = $this->bigServerId;
        $playerId = $this->uid;
        $receivedDayArenaId = $data['day_arena_id'] ?? 0;
        $receivedSeasonArenaId = $data['season_arena_id'] ?? 0;
        if ($day >= $period && $day <= $lastDay && M('User_Function')->isOpen(Model_User_Function::SWITCH_ARENA)) {
            $dayRewardList = Static_Data::getArenaDayRewardList();
            $playerArenaDayInfo = $this->redis->getPlayerDateInfo($bigServerId, $playerId, $day, array('fight_num', 'max_streak_win', 'single_max_score', 'score'));
            $fightNum = $playerArenaDayInfo['fight_num'] ?: 0;
            $score = $playerArenaDayInfo['score'] ?: 0;
            $singleMaxScore = $playerArenaDayInfo['single_max_score'] ?: 0;
            $maxStreakWin = $playerArenaDayInfo['max_streak_win'] ?: 0;
            $dayArenaIds = array_keys($dayRewardList);
            //获取玩家每日奖励领取记录
            $playerDayRewardInfos = $this->redis->getPlayerDayRewardInfos($period, $periodIndex, $day, $playerId, $dayArenaIds, array('create_time'));
            foreach ($dayArenaIds as $index => $dayArenaId) {
                if($receivedDayArenaId == $dayArenaId) {
                    continue;
                }
                if (!empty($playerDayRewardInfos[$index]['create_time'])) {
                    continue;
                }
                $dayRewardInfo = $dayRewardList[$dayArenaId];
                $playerNum = 0;
                switch ($dayRewardInfo['type']) {
                    case self::DAY_REWARDED_1:
                        $playerNum = $fightNum;
                        break;
                    case self::DAY_REWARDED_2:
                        $playerNum = $score;
                        break;
                    case self::DAY_REWARDED_3:
                        $playerNum = $singleMaxScore;
                        break;
                    case self::DAY_REWARDED_4:
                        $playerNum = $maxStreakWin;
                        break;

                }

                if ($playerNum >= $dayRewardInfo['num']) {
                    $flagDay = 1;
                    break;
                }
            }

            //生涯红点
            $seasonRewardList = Static_Data::getArenaSeasonRewardList();
            if (empty($seasonRewardList)) {
                E(Constant_Status::CONFIG_ERROR);
            }
            $playerArenaInfo = $this->redis->getPlayerArenaPeriodInfo($period, $periodIndex, $bigServerId, $playerId, array('fight_num', 'max_streak_win', 'single_max_score', 'accumulation_score', 'cost_item_1', 'cost_item_2', 'cost_item_3'));
            $fightNum = $playerArenaInfo['fight_num'] ?: 0;
            $score = (int)$playerArenaInfo['accumulation_score'] ?: 0;
            $singleMaxScore = $playerArenaInfo['single_max_score'] ?: 0;
            $maxStreakWin = $playerArenaInfo['max_streak_win'] ?: 0;
            $costItem1 = $playerArenaInfo['cost_item_1'] ?: 0; //热门挑战普通挑战券消耗
            $costItem2 = $playerArenaInfo['cost_item_2'] ?: 0;//热门挑战特级挑战券消耗
            $costItem3 = $playerArenaInfo['cost_item_3'] ?: 0;//热门挑战顶级挑战券消耗

            //布阵数量
            $lineupTypeAbilitys = $this->redis->getPlayerArenaLineupAbility($period, $periodIndex, $bigServerId, $playerId, Model_User_Lineup::LINEUP_TYPE_ARENA_TOP);
            $lineupNum = count($lineupTypeAbilitys);

            //获取玩家淘汰轮次
            $outRound = $this->getPlayerArenaOutRound($period, $periodIndex, $bigServerId, $playerId, $lineupTypeAbilitys);

            $seasonArenaIds = array_keys($seasonRewardList);
            //获取玩家每日奖励领取记录
            $playerSeasonRewardInfos = $this->redis->getPlayerSeasonRewardInfos($period, $periodIndex, $playerId, $seasonArenaIds, array('create_time'));
            foreach ($seasonArenaIds as $index => $seasonArenaId) {
                if($receivedSeasonArenaId == $seasonArenaId) {
                    continue;
                }
                if (!empty($playerSeasonRewardInfos[$index]['create_time'])) {
                    continue;
                }
                $seasonRewardInfo = $seasonRewardList[$seasonArenaId];
                $playerNum = 0;
                if ($seasonRewardInfo['type'] == self::SEASON_REWARD_TYPE_1) {
                    switch ($seasonRewardInfo['sub_type']) {
                        case 1:
                            $playerNum = $maxStreakWin;
                            break;
                        case 2:
                            $playerNum = $fightNum;
                            break;
                        case 3:
                            $playerNum = $score;
                            break;
                        case 4:
                            $playerNum = $singleMaxScore;
                            break;
                    }
                } else if ($seasonRewardInfo['type'] == self::SEASON_REWARD_TYPE_2) {
                    switch ($seasonRewardInfo['sub_type']) {
                        case 1:
                            $playerNum = $costItem1;
                            break;
                        case 2:
                            $playerNum = $costItem2;
                            break;
                        case 3:
                            $playerNum = $costItem3;
                            break;
                    }
                } else if ($seasonRewardInfo['type'] == self::SEASON_REWARD_TYPE_3) {
                    switch ($seasonRewardInfo['sub_type']) {
                        case 1:
                            $playerNum = $lineupNum;
                            break;
                        case 2:
                            $playerNum = $outRound;
                            break;
                    }
                }
                if ($playerNum >= $seasonRewardInfo['num']) {
                    $flagSeason = 1;
                    break;
                }

            }

            //免费的
            $remainNum = $data['remain_num'] ?? 0;
            $costNum = $data['cost_num'] ?? 0;
            //有可以挑战的
            $isEnoughMatch = 0;
            $arenaFreeTimesInfo = $this->getArenaFreeTimesInfo($this->uid);
            if($arenaFreeTimesInfo['remain_num'] - $remainNum > 0) {
                $isEnoughMatch = 1;
            } else {
                $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ARENA, true);
                if(!empty($paramData['cost_item_id']) && empty($paramData['cost_num'])) {
                    //获取玩家道具数量
                    $itemNum = M('User_PlayerBag')->getItemNum($paramData['cost_item_id'], $this->uid);
                    if($itemNum - $costNum >= $paramData['cost_num']) {
                        $isEnoughMatch = 1;
                    }
                }
            }

        }
        //更新红点
        Redis('Flag')->setPlayerFlag($this->uid, ['arena_day' => $flagDay, 'arena_season' => $flagSeason, 'arena_enough_match' => $isEnoughMatch], $this->playerExpireTime);
        Redis()->commitMulti();
        return array(
            'arena_day' => $flagDay,
            'arena_season' => $flagSeason,
        );
    }

    /**
     * 释放玩家阵容
     * @return true
     */
    public function cleanupArenaLineup($playerId) {
        $day = date("Ymd");
        $period = tt_month_third_monday();
        $startDay = date("Ymd", strtotime("-1 days", strtotime($period)));
        $endDay = date("Ymd", strtotime("+7 days", strtotime($period)));
        if($day < $startDay || $day > $endDay) {
            $lineupIds = array();
            //竞技场积分赛阵容
            $lineupId =  M('User_Lineup')->getLineupIdByType($playerId, Model_User_Lineup::LINEUP_TYPE_ARENA_PVE);
            if(!empty($lineupId)) {
                $lineupIds[$lineupId] = $lineupId;
            }
            //竞技场巅峰赛阵容
            foreach (array(Model_User_Lineup::LINEUP_SUBTYPE_ARENA_ONE, Model_User_Lineup::LINEUP_SUBTYPE_ARENA_TOW) as $lineupType) {
                $topLineupId =  M('User_Lineup')->getLineupIdByType($playerId, Model_User_Lineup::LINEUP_TYPE_ARENA_TOP, $lineupType);
                if(!empty($topLineupId)) {
                    $lineupIds[$topLineupId] = $topLineupId;
                }
            }
            if(!empty($lineupIds)) {
                foreach ($lineupIds as $lineupId) {
                    Redis('Lineup')->triggerReleaseLineup($playerId, $lineupId);
                }
            }
        }
        return true;
    }
}
