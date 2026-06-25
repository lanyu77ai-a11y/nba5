<?php
//全国大赛（跨服）
class Model_User_Nation extends Model_User_Base{
    private $redis;
    /**
     * @var int
     */
    private $period;

    private $bigServerId;

    /**
     * 县数量
     */
    const COUNTRY_NUM = 4;

    /**
     * 单个县参赛玩家数量
     */
    const COUNTRY_PLAYER = 2048;

    /**
     * 总参赛玩家数量
     */
    const ALL_PLAYER_NUM = 8192;

    /**
     * 每个县的种子球队数量
     */
    const SEED_PLAYER_NUM = 128;

    /**
     * 县大赛一共11轮
     */
    const COUNTRY_MATCH_ROUND = 11;

    /**
     * 比赛总轮数(县 + 全国)
     */
    const MAX_ROUND_NUM = 18;

    /**
     * 比赛类型：县大赛
     */
    const MATCH_TYPE_COUNTRY = 1;

    /**
     * 比赛类型：全国大赛
     */
    const MATCH_TYPE_NATION = 2;

    /**
     * 单个分区玩家数量
     */
    const AREA_PLAYER_NUM = 16;

    /**
     * 全国大赛总人数
     */
    const NATION_SEED_PLAYER_NUM = 128;

    /**
     * 进度:县大赛
     */
    const PROGRESS_COUNTRY =1;

    /**
     * 进度:抽签中
     */
    const PROGRESS_DRAW =2;

    /**
     * 进度:全国大赛
     */
    const PROGRESS_NATION =3;

    /**
     * 全国大赛开始轮数
     */
    const NATION_START_ROUND =12;

    /**
     * 第7轮开始进入全国大赛的轮数
     *
     */
    const START_ENETR_NATION_ROUND = 7;

    /**
     * 抽签结束时间
     */
    const DRAW_END_SECONDS =  511200;

    /**
     * 全国单个分区玩家数量
     */
    const NATION_AREA_PLAYER_NUM = 32;


    /**
     * 全国大赛跨服参数配置
     */
    const CROSS_SOLID_NATION_PARAMETER = 1;

    /**
     * 全国大赛128名玩家按等级分配
     * @var array
     */
    public $nationLevelPosList = array(
        1=>array(1),
        2=>array(5),
        3=>array(3,7),
        4=>array(2,4,6,8)
    );


    public function __construct() {
        parent::__construct();
        $this->period = tt_monday_date_format();
        $this->redis = Redis('Nation');
        $this->bigServerId = C('CENTER_CONFIG.server_id');
    }

    /**
     * 按段位过滤服务器
     * @param $selectSeasonLevel：有玩家达到此段位即可
     * @return array
     */
    public function selectAbleServerIds($selectSeasonLevel){
        $seasonSql = "SELECT DISTINCT(p.`server_id`) FROM  `player_season` ps  JOIN `player` p ON ps.`player_id` = p.id AND ps.`type` = 1  AND ps.`max_level` >= ".$selectSeasonLevel;
        $ableServerSqlList = Dao("Game_PlayerSeason")->querySql($seasonSql);
        $ableServerList = array();
        if($ableServerSqlList){
            foreach ($ableServerSqlList as $ableRow){
                $ableServerList[$ableRow['server_id']] = $ableRow['server_id'];
            }
        }
        return $ableServerList;
    }

    /**
     * 筛选规则优化 排序直取前8192名  玩家过期判断
     * 筛选本次全国大赛参赛玩家
     * 排序规则：1：最后一次参与并且战斗过的 赛季批次号 + 2：最大战力 + 3：vip等级
     * @param $nationPeriod
     * @param $bigServerId：大区服务器id
     * @param $startServerId: 服务器id连续开始
     * @param $endServerId: 服务器id连续结束
     * @param $allCount
     * @param $selectSeasonLevel
     * @return array
     */
    public function selectAblePlayer($nationPeriod, $bigServerId, $isAllServer, $startServerId, $endServerId, $allCount, $selectSeasonLevel){
        $list = $playerInfoList = array();
        $result = array(
            'list'=>array(),
            'able_server_list'=>array(),
        );
        //按段位过滤服务器
        $ableServerList = $this->selectAbleServerIds($selectSeasonLevel);
        $ableServerIds = $disAbleServerList = array();
        if($isAllServer){
            $ableServerIds = array_keys($ableServerList);
        }else{
            for ($subServerId = $startServerId; $subServerId <= $endServerId; $subServerId ++){
                //段位已达到
                if(isset($ableServerList[$subServerId])){
                    $ableServerIds[] = $subServerId;
                }else{
                    $disAbleServerList[] = $subServerId;
                }
            }
        }
        //满足条件的服务器
        $result['able_server_list'] = $ableServerIds;
        //没有符合条件的服务器
        if(empty($ableServerIds)){
            return $result;
        }
        $poss = [];
        for ($pos = 1; $pos <= Model_User_Lineup::MAX_POS; $pos++){
            $poss[] = $pos;
        }
        //玩家最早过期时间 赛季下周一之前不能过期
        $lastExpireTime = strtotime($nationPeriod) + 86400 * 8;
        $serverIdStr = implode(',', $ableServerIds);
        $start = 0;
        $pageSize = $allCount * 2;
        //排序直取前8192名 && 玩家过期判断,赛季下周一之前不能过期
        //TODO:: last_fight_period：按最近战斗过的赛季倒序
        $querysql = $sql = "SELECT  ps.`player_id`, p.`server_id`, ps.`last_fight_period`, ps.`level` , ps.`max_ability`, p.`vip_exp` FROM `player_season` ps  JOIN `player` p  ON  ps.`player_id` = p.id AND ps.`last_fight_period` > 0  AND ps.`type` = 1 AND p.`expire_time` > {$lastExpireTime}  AND p.`server_id` IN ( $serverIdStr )  ORDER BY ps.`last_fight_period` DESC, ps.`max_ability` DESC, p.`vip_exp` DESC  limit {$start}, {$pageSize}";
        $queryList = Dao("Game_SeasonTeam")->querySql($querysql);
        if (!$queryList) {
            return $result;
        }
        foreach ($queryList as $row){
            Redis()->clear();
            $player =  Redis("Player")->getPlayerById($row['player_id'], array('server_id', 'user_code', 'player_name','image','team_id','team_icon_id', 'vip', 'vip_exp', 'expire_time'));
            if(empty($player['server_id']) || !in_array($player['server_id'], $ableServerIds)){
                continue;
            }
            //检查玩家全国大赛阵容
            $nationLineupAbility = 0;
            $nationLineupId =  M('User_Lineup')->getLineupIdByType($row['player_id'], Model_User_Lineup::LINEUP_TYPE_NATION);
            if(empty($nationLineupId)){
                try {
                    $lineupInfo = M("User_Lineup")->setPlayerId($row['player_id'])->copyLineup(Model_User_Lineup::LINEUP_TYPE_STAGE, Model_User_Lineup::LINEUP_TYPE_NATION);
                    if(empty($lineupInfo['lineup_info']['id'])){
                        continue;
                    }
                    $nationLineupId = $lineupInfo['lineup_info']['id'];
                    $nationLineupAbility = $lineupInfo['lineup_info']['ability'];
                    Redis()->commitMulti();
                } catch (Exception $e) {}
            }else{
                $lineupInfo = Redis("Lineup")->getLineupInfo($nationLineupId);
                //阵容信息为空
                if(empty($lineupInfo) || empty($lineupInfo['ability'])){
                    continue;
                }
                $fullLineup = 1;
                //检查阵容卡牌数据是否完整
                $lineupCardsInfos = Redis("Lineup")->getLineupCardsInfos($nationLineupId, $poss, ['match_time', 'cards_id', 'yoke_level_id']);
                foreach ($lineupCardsInfos as $lineupCardsInfo) {
                    if(empty($lineupCardsInfo['cards_id'])){
                        $fullLineup = 0;
                        break;
                    }
                    $playerCardsInfo = Redis('Cards')->getPlayerCardsInfo($lineupCardsInfo['cards_id']);
                    if(empty($playerCardsInfo) || empty($playerCardsInfo['state']) || empty($playerCardsInfo['card_id'])){
                        $fullLineup = 0;
                        break;
                    }
                }
                if(!$fullLineup){
                    continue;
                }
                $nationLineupAbility = $lineupInfo['ability'];
            }
            //创建阵容失败
            if(empty($nationLineupId) || empty($nationLineupAbility)){
                continue;
            }
            //当前段位
            $player['level'] = !empty($row['level']) ?$row['level']: 1;
            $player['ability_'.Model_User_Lineup::LINEUP_TYPE_NATION] = $nationLineupAbility;
            $sort = (int)(sprintf("%08d", $row['last_fight_period']).sprintf("%05d", $row['max_ability']).sprintf("%02d", $player['vip']));
            $abilitySort = (int)(sprintf("%05d", $row['max_ability']).sprintf("%09d", $player['vip_exp']));
            $saveStr = tt_create_rkey(array($bigServerId, $player['server_id'], $row['player_id']));
            unset($player['vip'], $player['vip_exp']);
            $list[$saveStr] = array(
                'sort'=>$sort,
                'player'=>$player,
                'asort'=>$abilitySort,
            );
            if(count($list) >= $allCount){
                break ;
            }
        }
        $result = array(
            'list'=>$list,
            //符合开启条件的服务器id列表
            'able_server_list'=>$ableServerList,
        );
        return $result;
    }

    /**
     * 全国大赛首页
     * 本服没有参与 则不能观看
     */
    public function status($check = 0){
        $nowTime = tt_time();
        $openStatus = M('User_Function')->isOpen(Model_User_Function::SWITCH_NATION);
        //竞技场开关
        $arenaPlayerStatus = M('User_Function')->isOpen(Model_User_Function::SWITCH_ARENA);
        $config = Static_CrossData::getParam(Constant_Param::CROSS_SOLID_ARENA, true);
        $arenaOpenState = $config['open_state'] ?? 0;
        $seasonLevelList = Static_Data::getSeasonLevelList();
        $hasSeasonLevel = 0;
        foreach ($seasonLevelList as $seasonLevelId) {
            if($seasonLevelId < $config['season_level']) {
                continue;
            }
            $hasList = Redis('Player')->getPlayerAbilityByLevelList($this->serverId, $config['season_level'], 1);
            if(count($hasList) > 0) {
                $hasSeasonLevel = 1;
                break;
            }
        }
        if (!$openStatus) {
            return array(
                'server_join'=>0,
                'is_join'=>0,
                'open_status'=> $openStatus,
                'arena_open_state'=> $arenaOpenState,
                'has_season_level' => $hasSeasonLevel,
                'arena_player_status' => $arenaPlayerStatus,
                'arena_season_level' => (int)$config['season_level'],
            );
        }
        //玩家阵容信息
        $nationLineupId =  M('User_Lineup')->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_NATION);
        if(empty($nationLineupId)){
            $lineupInfo = M("User_Lineup")->copyLineup(Model_User_Lineup::LINEUP_TYPE_STAGE, Model_User_Lineup::LINEUP_TYPE_NATION);
            if(empty($lineupInfo['lineup_info']['id'])){
                E(Constant_Status::DATA_EXCEPTION);
            }
            $nationLineupId = $lineupInfo['lineup_info']['id'];
        }
        $result = array(
            'server_join'=>0,
            'is_join'=>0,
            'open_status'=>$openStatus,
            'arena_open_state'=> $arenaOpenState,
            'has_season_level' => $hasSeasonLevel,
            'arena_player_status' => $arenaPlayerStatus,
            'arena_season_level' => (int)$config['season_level'],
        );
        $joinStr = $this->redis->getServerPeriodIndex($this->bigServerId, $this->serverId);
        if(empty($joinStr)){
            //本服预计开启全国大赛的时间
            $config = Static_CrossData::getParam(Model_User_Nation::CROSS_SOLID_NATION_PARAMETER, true);
            $result['limit_level'] = $config['season_level'];
            //本小服的开服时间
            $serverInfo = Static_Data::getServerInfo($this->serverId);
            if(!empty($serverInfo['start_time'])){
                if(date('N', $serverInfo['start_time']) == 1) {
                    $exceptPeriod = date('Ymd', $serverInfo['start_time']);
                } else {
                    $exceptPeriod = date('Ymd', strtotime('last monday', $serverInfo['start_time']));
                }
                $exceptPeriod = date('Ymd', strtotime($exceptPeriod) + ($config['season_level'] - 1) * 7 * 86400);
                //直到当前周期仍未创建，延期至下周
                if($exceptPeriod <= $this->period){
                    $exceptPeriod = tt_monday_date_format(1);
                }
            }else{
                $exceptPeriod = tt_monday_date_format(1);
            }
            $result['except_time'] = strtotime($exceptPeriod);
            return $result;
        }
        list($joinPeriod, $periodIndex) = explode(":", $joinStr);
        //本周未参与
        if($joinPeriod < $this->period){
        //    return $result;
        }
        $centerNation = $this->redis->getCenterNationInfo($joinPeriod, $periodIndex);
        if(!$centerNation){
            E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        //当前轮数
        //$round = $centerNation['round'];
        //是否加入了本届全国大赛
        $isJoin = 0;
        $playerIdStr = tt_create_rkey(array($this->bigServerId, $this->serverId, $this->uid));
        $playerPeriodNation = $this->redis->getPlayerNationByPeriod($playerIdStr, $joinPeriod, $periodIndex);
        if(!empty($playerPeriodNation['country_id'])){
            $isJoin = 1;
        }

        //玩家县Id
        if($playerPeriodNation){
            $playerCountryId = $playerPeriodNation['country_id'];
        }else{
            $playerCountryId = 0;
        }
        //系统当前县Id(县大赛结束 = 0)
        $nationCountryId = $centerNation['progress'] == self::PROGRESS_COUNTRY ?$playerCountryId :0;
        //判断本轮比赛是否都结束
        //找出上一轮所有活人
        $liveList = $this->redis->getRoundPlayerPosListByScore($joinPeriod, $periodIndex, $nationCountryId, $centerNation['round'], 0, "+inf", true);
        //本县剩余球队数量
        $leftTeamNum = count($liveList);
      //  $drawTeamNum = 0;
    //    $showOutRound = 0;
   //     $isEnterNation = 0;
        if($centerNation['progress'] == self::PROGRESS_DRAW){
            $leftTeamNum = $this->redis->getNationSeedPlayerNum($joinPeriod, $periodIndex);
        //    $drawTeamNum = $this->redis->getRoundPlayerNum($joinPeriod, $periodIndex, 0, self::NATION_START_ROUND);
        }
//        if($centerNation['progress'] == self::PROGRESS_NATION){
//            $promotionRange = $leftTeamNum;
//        }
        $hasCountryReport = $hasNationReport = 0;
        //已领奖 未看战报
        if(!empty($playerPeriodNation['country_reward_time']) && empty($playerPeriodNation['country_report_time'])){
            $hasCountryReport = 1;
        }
        if(!empty($playerPeriodNation['out_round']) && $playerPeriodNation['out_round'] >= self::NATION_START_ROUND && !empty($playerPeriodNation['nation_reward_time']) && empty($playerPeriodNation['nation_report_time'])){
            $hasNationReport = 1;
        }
        $lastCheckTime = Redis("Player")->getPlayerCheckTime($this->uid, 'nation');
        $playerStatus = 0;
        if($lastCheckTime < $centerNation['create_time']){
            if(!$isJoin){
                //未获资格
                $playerStatus = 1;
            }else{
                //未淘汰
                if(empty($playerPeriodNation['out_round'])){
                    if($centerNation['progress'] == self::PROGRESS_COUNTRY){
                        $playerStatus = 2;
                    }else if($centerNation['progress'] == self::PROGRESS_NATION){
                        $playerStatus = 3;
                    }
                }
            }
        }else{
            //未淘汰
            if($isJoin && empty($playerPeriodNation['out_round'])){
                if($centerNation['progress'] == self::PROGRESS_NATION && $lastCheckTime < $centerNation['draw_finish_time']){
                    $playerStatus = 3;
                }
            }
        }
        if($check){
            //更新玩家查看全国大赛时间
            Redis("Player")->setPlayerCheckTime($this->uid, 'nation', $nowTime, $this->playerExpireTime);
            $playerFlagInfo = M('User_Flag')->getPlayerFlag($this->uid, ['nation']);
            if(!empty($playerFlagInfo['nation']) && $playerFlagInfo['nation'] == 1){
                //更新红点
                M("User_Flag")->triggerFlag($this->uid, 'nation');
            }
        }
        //全国大赛连带奖励发放
        M("User_Nation")->sendNationRelatedRewards();
        //抽签状态
        $drawState = 0;
        //抽签结果等级
        $drawLevel = $this->redis->getPlayerNationSeedLevel($joinPeriod, $periodIndex, $playerIdStr);
        //进入全国大赛
        if($drawLevel){
            $drawScore = $this->redis->getRoundPlayerPos($joinPeriod, $periodIndex, 0 , self::NATION_START_ROUND, $playerIdStr);
            if($drawScore !== false){
                //已抽签
                $drawState = 1;
            }else{
                //未抽签
                $drawState = 2;
            }
        }


        $result = array(
            'server_join'=>1,
            'open_status'=>$openStatus,
            //玩家是否加入本届全国大赛
            'is_join'=>$isJoin,
            'join_period'=>$joinPeriod,
            'period_index'=>$periodIndex,
            //所在县
            'country_id'=>!empty($playerPeriodNation['country_id'])?$playerPeriodNation['country_id']:0,
            //1=县大赛 2=抽签中 3=全国大赛
            'progress'=>$centerNation['progress'],
            'round'=>$centerNation['round'],
            //前N强
           // 'promotion_range'=>$promotionRange,
            //剩余球队数量(县大赛=本县剩余数量 ; 全国大赛=全国剩余数量)
            'left_team_num'=>$leftTeamNum,
            //全国等级
            'grade'=>isset($playerPeriodNation['grade'])?$playerPeriodNation['grade']:0,
            //是否被淘汰
            'out_round'=>isset($playerPeriodNation['out_round'])?$playerPeriodNation['out_round']:0,
            'country_out_round'=>isset($playerPeriodNation['country_out_round'])?$playerPeriodNation['country_out_round']:0,
            //县大赛状态:0=未晋级 1=存活中 2=已被淘汰
            'country_state'=>isset($playerPeriodNation['country_state'])?$playerPeriodNation['country_state']:0,
            //全国大赛状态: 0=未晋级 1=存活中 2=已被淘汰
            'nation_state'=>isset($playerPeriodNation['nation_state'])?$playerPeriodNation['nation_state']:0,
            //抽签:0=未晋级 1=已抽签 2=未抽签
            'draw_state'=>$drawState,
            //已抽签球队
         //   'draw_team_num'=>$drawTeamNum,
            //前端显示被淘汰轮次
           // 'show_out_round'=>$showOutRound,
            //进军全国
         //   'is_enter_nation'=>$isEnterNation,
            //待查看的战报
            'has_country_report'=>$hasCountryReport,
            'has_nation_report'=>$hasNationReport,
            'player_status'=>$playerStatus,
            'round_match_time'=>$centerNation['round_match_time'],
            'lineup_id'=>$nationLineupId,
            'country_flag'=>$this->getCountryFlag($centerNation['progress']),
            'arena_open_state'=> $arenaOpenState,
            'has_season_level' => $hasSeasonLevel,
            'arena_player_status' => $arenaPlayerStatus,
            'arena_season_level' => (int)$config['season_level'],
        );
        if($check){
            $result['resource'] = array();
            $playerResource = M("User_Resource")->getAllResource(array('nation_ticket', 'area_ticket', 'diamond', 'gold'));
            foreach ($playerResource as $field=>$value){
                $result['resource'][$field] =  (int)$value;
            }
        }
        return $result;
    }


    /**
     * 查看我的比赛列表
     * @param int $type:1=县大赛  2=全国
     * @return array
     * @throws Exception
     */
    public function myMatchList($type = 1){
        $nowTime = tt_time();
        $joinStr = $this->redis->getServerPeriodIndex($this->bigServerId, $this->serverId);
        if(empty($joinStr)){
            E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        list($joinPeriod, $periodIndex) = explode(":", $joinStr);
        //本周未参与
        if($joinPeriod < $this->period){
        //    E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        $centerNation = $this->redis->getCenterNationInfo($joinPeriod, $periodIndex);
        if(!$centerNation){
            E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        //是否加入了本届全国大赛
        $playerIdStr = tt_create_rkey(array($this->bigServerId, $this->serverId, $this->uid));
        $playerPeriodNation = $this->redis->getPlayerNationByPeriod($playerIdStr, $joinPeriod, $periodIndex);
        if(empty($playerPeriodNation['pos_list'])){
            E(Constant_Status::CP_CARD_NATION_NOT_JOIN);
        }
        $playerMaxRound = $centerNation['round'];
        if($type == 1){
            //县大赛1-11轮
            $playerMinRound = 1;
            if($playerMaxRound > self::COUNTRY_MATCH_ROUND){
                $playerMaxRound = self::COUNTRY_MATCH_ROUND;
            }
        }else{
            //全国大赛12轮开启
            $playerMinRound = self::NATION_START_ROUND;
            if(!empty($playerPeriodNation['out_round'])){
                $playerMaxRound = $playerPeriodNation['out_round'];
            }
            if($playerMaxRound < self::NATION_START_ROUND){
                $playerMaxRound = 0;
            }
        }
        $list = array();
        //玩家每一轮所在分区
        $posList = $playerPeriodNation['pos_list'];
        //查找玩家每一轮的比赛信息
        for ($checkRound = $playerMaxRound; $checkRound >= $playerMinRound; $checkRound --){
            $area = 1;
            $playerCountryId = $playerPeriodNation['country_id'];
            //县大赛要分区
            if($checkRound <= self::COUNTRY_MATCH_ROUND){
                if(isset($posList[$checkRound])){
                    $position = $posList[$checkRound] + 1;
                    $area = ceil($position  / self::AREA_PLAYER_NUM);
                }
                $rowList = $this->getRoundMatchMatchList($joinPeriod, $periodIndex , $checkRound , $playerCountryId , $area, $area , $playerIdStr);
            }else{
                $playerCountryId = 0;
                $rowList = $this->getRoundMatchMatchList($joinPeriod, $periodIndex , $checkRound , $playerCountryId , 0, 99 , $playerIdStr);
            }
            if(empty($rowList)){
                continue;
            }
            $leftNum = self::COUNTRY_PLAYER / pow(2 , $checkRound - 1);
            $maxArea = intval($leftNum / self::AREA_PLAYER_NUM);
            if(!$maxArea){
                $maxArea = 1;
            }
            $matchInfo = current($rowList);
            $matchInfo['player_area'] = $area;
            $matchInfo['max_area'] = $maxArea;
            unset($matchInfo['host_player_str'], $matchInfo['guest_player_str']);
            $list[] = $matchInfo;
        }
        $leftNum = 0;
        if($list){
            if($type ==1){
                $leftNum = self::COUNTRY_PLAYER / pow(2 , $list[0]['round'] - 1);
            }else{
                //全国大赛N强
                $leftNum = self::NATION_SEED_PLAYER_NUM / pow(2 , $list[0]['round']- self::NATION_START_ROUND);
            }
        }
        $countryFlag = $this->getCountryFlag($centerNation['progress']);
        if($type == 1 && $countryFlag){
            Redis("Player")->setPlayerCheckTime($this->uid, 'nation_country', $nowTime, $this->playerExpireTime);
            $countryFlag = 0;
        }
        $result = array(
            'list'=>$list,
            'lineup_id'=>M('User_Lineup')->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_NATION),
            //1=县大赛 2=抽签中 3=全国大赛
            'progress'=>$centerNation['progress'],
            'round'=>$centerNation['round'],
            'left_num'=>$leftNum,
            'my'=>array(
                'country_state'=>$playerPeriodNation['country_state'],
                'country_out_round'=>!empty($playerPeriodNation['country_out_round'])?$playerPeriodNation['country_out_round']:0,
                'out_round'=>$playerPeriodNation['out_round'],
                'ability'=>$playerPeriodNation['ability'],
            ),
            'country_flag'=>$countryFlag,
        );
        return $result;
    }

    /**
     * 县大赛回看按钮红点
     * @param $progress
     * @return int
     */
    public function getCountryFlag($progress){
        $countryFlag = 0;
        if($progress > self::PROGRESS_COUNTRY){
            $returnCheckCountry = Redis("Player")->getPlayerCheckTime($this->uid, 'nation_country');
            if(empty($returnCheckCountry)){
                $countryFlag = 1;
            }
        }
        return $countryFlag;
    }

    /**
     * 获取单轮比赛集合
     * @param $period
     * @param $checkRound
     * @param int $playerCountryId
     * @param int $area
     * @return array
     */
    public function getRoundMatchMatchList($period , $periodIndex, $checkRound , $playerCountryId , $minArea ,$maxArea, $selectPlayerIdStr = "", $selectServerId = 0, $sortField = "id"){
        $minScore = $checkRound * 1000 + $minArea;
        $maxScore = $checkRound * 1000 + $maxArea;
        $roundMatchList = $this->redis->getCountryMatchList($period, $periodIndex, $playerCountryId, $minScore, $maxScore);
        $matchList = $this->buildMatchList($period , $periodIndex, $roundMatchList, $checkRound, $selectPlayerIdStr, $selectServerId, $sortField);
        return $matchList;
    }

    /**
     * 构造比赛信息
     * @param $period
     * @param $periodIndex
     * @param $roundMatchList
     * @param $checkRound
     * @param $selectPlayerIdStr
     * @param int $selectServerId
     * @param string $sortField
     * @return array|mixed
     */
    public function buildMatchList($period, $periodIndex, $roundMatchList, $checkRound, $selectPlayerIdStr, $selectServerId = 0 , $sortField = 'id'){
        $matchList = array();
        foreach($roundMatchList as $centerMatchId){
            $matchLive = $this->redis->getCenterMatchInfo($centerMatchId,
                array('round','start_time','host_player_str', 'guest_player_str', 'period', 'period_index', 'host_score', 'guest_score', 'winner', 'status', 'id','is_fight','report_id', 'host_odds', 'guest_odds', 'host_giant_moment', 'guest_giant_moment'));
            if($selectPlayerIdStr){
                //查找指定玩家的比赛
                if($matchLive['host_player_str'] != $selectPlayerIdStr && $matchLive['guest_player_str'] != $selectPlayerIdStr){
                    continue;
                }
            }
            //筛选服务器比赛
            if($selectServerId){
                list($hostBserverId, $hostSServerId, $hostUid) = explode(":", $matchLive['host_player_str']);
                list($guestBserverId, $guestSServerId, $guestUid) = explode(":", $matchLive['guest_player_str']);
                if($hostSServerId != $selectServerId && $guestSServerId != $selectServerId){
                    continue;
                }
                //过滤已完赛的比赛
                if($matchLive['status'] > Model_User_Season::MATCH_STATUS_2){
                    continue;
                }
            }
            $hostGiant = !empty($matchLive['host_giant_moment'])?json_decode($matchLive['host_giant_moment'], true):array();
            $guestGiant = !empty($matchLive['guest_giant_moment'])?json_decode($matchLive['guest_giant_moment'], true):array();

            $matchLive['match_id'] = $centerMatchId;
            $matchLive['host_player_info'] = $this->getPlayerInfo($matchLive['host_player_str'], $period, $periodIndex);
            $matchLive['guest_player_info'] = $this->getPlayerInfo($matchLive['guest_player_str'] , $period, $periodIndex);
            foreach (array('host_player_info'=>$hostGiant, 'guest_player_info'=>$guestGiant) as $side=>$giantInfo){
                if(!empty($giantInfo)){
                    $matchLive[$side] = array_merge($matchLive[$side], $giantInfo);
                }else{
                    $matchLive[$side]['giant_moment_card_id'] = $matchLive[$side]['giant_moment_card_skin_id'] = $matchLive[$side]['giant_moment_card_skin_time'] = 0;
                }
            }
            unset($matchLive['host_giant_moment'], $matchLive['guest_giant_moment']);
            $matchLive['ability'] = $matchLive['host_player_info']['ability'] +  $matchLive['guest_player_info']['ability'];
            if($checkRound >= self::NATION_START_ROUND){
                $playerSupportInfo = $this->redis->getNationMatchOddsInfo($period, $periodIndex, $centerMatchId, $this->uid);
                foreach (array('host' ,'guest') as $side){
                    //当前玩家已支持数量
                    $matchLive[$side.'_support_num'] = 0;
                    if(!empty($playerSupportInfo[$matchLive[$side.'_player_str']])){
                        $supportInfo = json_decode($playerSupportInfo[$matchLive[$side.'_player_str']], true);
                        if(!empty($supportInfo['num'])){
                            $matchLive[$side.'_support_num'] = $supportInfo['num'];
                        }
                    }
                }
           }
            $matchList[] = $matchLive;
        }
        //比赛按id排序
        if($matchList){
            if($sortField =="ability"){
                $matchList = tt_array_sort($matchList, $sortField, 'SORT_DESC');
            }else{
                $matchList = tt_array_sort($matchList, $sortField, 'SORT_ASC');
            }
        }
        return $matchList;
    }

    /**
     * 获取跨服玩家信息
     * @param $playerIdStr
     * @return mixed
     */
    public function getPlayerInfo($playerIdStr, $joinPeriod, $periodIndex, $fillEmpty = 0){
        $playerInfo = $this->redis->getCenterPlayerInfo($playerIdStr);
        //补充已过期的跨服玩家信息
        if(empty($playerInfo) && !empty($fillEmpty)){
            list($emptyBigSId, $emptySId, $emptyUId) = explode(":", $playerIdStr);
            //是本服玩家
            if(!empty($emptyBigSId) && $emptyBigSId == $this->bigServerId){
                $playerInfo = M('User_Player')->showBasePlayerInfo($emptyUId);
                $this->redis->setCenterPlayerInfo($playerIdStr, $playerInfo);
            }
        }
        unset($playerInfo['vip_exp']);
        $playerInfo['is_self'] = 0;
        $myIdStr = tt_create_rkey(array($this->bigServerId, $this->serverId, $this->uid));
        if($playerIdStr == $myIdStr){
            $playerInfo['is_self'] = 1;
        }
        $playerNation = $this->redis->getPlayerNationByPeriod($playerIdStr, $joinPeriod, $periodIndex, array('grade', 'ability', 'country_seed', 'out_round', 'country_id'));
        //全国种子等级
        $playerInfo['grade'] = !empty($playerNation['grade'])?$playerNation['grade']:0;
        $playerInfo['ability'] = !empty($playerNation['ability'])?$playerNation['ability']:0;
        //县大赛种子排名
        $playerInfo['country_seed'] = !empty($playerNation['country_seed'])?$playerNation['country_seed']:0;
        $playerInfo['out_round'] = !empty($playerNation['out_round'])?$playerNation['out_round']:0;
        $playerInfo['country_id'] = !empty($playerNation['country_id'])?$playerNation['country_id']:0;
        //lingking image = ''
        $currPlayer = Redis('Player')->getPlayerById($this->uid, ['channel']);
        if($currPlayer['channel'] == 'linking'){
            $playerInfo['image'] = '';
        }
        return $playerInfo;
    }

    /**
     * 县种子队当前状态(只关注县大赛的状态)
     * @param $countryId
     * @return array
     * @throws Exception
     */
    public function countrySeedList($countryId){
        $joinStr = $this->redis->getServerPeriodIndex($this->bigServerId, $this->serverId);
        if(empty($joinStr)){
            E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        list($joinPeriod, $periodIndex) = explode(":", $joinStr);
        //本周未参与
        if($joinPeriod < $this->period){
         //   E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        $centerNation = $this->redis->getCenterNationInfo($joinPeriod, $periodIndex);
        if(!$centerNation){
            E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        $seedList = $this->redis->getCountrySeedList($joinPeriod, $periodIndex, $countryId);
        $list = array();
        $liveSeedCount = 0;
        if($seedList){
            foreach($seedList as $playerIdStr){
                $playerNation= $this->redis->getPlayerNationByPeriod($playerIdStr, $joinPeriod, $periodIndex);
                if(empty($playerNation)) {
                    continue;
                }
                $playerInfo =$this->getPlayerInfo($playerIdStr, $joinPeriod, $periodIndex);
                $playerInfo['out_round'] = $playerNation['out_round'];
                $playerInfo['is_alive'] = $playerNation['country_state'] == 1?1:0;
                $list[] = $playerInfo;
                if($playerInfo['is_alive']){
                    $liveSeedCount ++;
                }
            }
        }
        $result = array(
            'list'=>$list,
            'live_seed_num'=>$liveSeedCount
        );
        return $result;
    }

    /**
     * 全国大赛战斗扣除合同
     * @param $playerId
     * @return float|int
     */
    public function nationCostAgreement($playerId, $nationCostAgreementNum) {
        $playerResource = Redis('Resource')->getById($playerId, ['agreement']);
        $effect = 1;
        if ((int)$playerResource['agreement'] < $nationCostAgreementNum) {
            $cost = (int)$playerResource['agreement'];
            $effect = Model_User_Season::MIN_EFFECT;
        } else {
            $cost = $nationCostAgreementNum;
        }
        $exchange = [];
        tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_AGREEMENT, 0, $cost]], $exchange);
        try {
            M('User_Player')->setPlayerId($playerId)->exchange($exchange, 1);
        } catch (Exception $e) {}
        return $effect;
    }

    /**
     * 战斗前的debuff组装
     * @param $playerServerId
     * @param $playerId
     * @param int $lineupType
     * @param int $subType
     * @return mixed
     * @throws Exception
     */
    public function getFightPlayerDebuffIds($playerServerId, $playerId, $lineupType = Model_User_Lineup::LINEUP_TYPE_NATION, $subType = Model_User_Lineup::LINEUP_SUBTYPE_COMMON){
        $lineupId = M('User_Lineup')->getLineupIdByType($playerId, $lineupType, $subType);
        if(empty($lineupId)){
            E(Constant_Status::LINEUP_CARD_POS_EMPTY);
        }
        $lineupInfo = Redis('Lineup')->getLineupInfo($lineupId, ['type', 'player_id', 'max_ability', 'ability',
            'offense_tactic', 'defense_tactic', 'tactic_style']);
        $playerTacticsInfos = Redis('Tactics')->getPlayerTacticsInfos($playerId, [$lineupInfo['offense_tactic'], $lineupInfo['defense_tactic']], ['level']);
        foreach (['offense', 'defense'] as $idx2 => $field) {
            $lineupInfo[$field.'_tactic_level'] = $playerTacticsInfos[$idx2]['level'];
        }
        M('User_Lineup')->getFightLineupTactic($lineupInfo);
        //获取动态debuff
        $lineupInfo['object_id'] = $lineupId;
        $lineups = [$lineupInfo];
        $featureMatchBuffList = M('User_Feature')->getLineupFeatureCardMatchBuff($lineups, $lineupInfo['type']);
        if(!empty($featureMatchBuffList)){
            foreach ($featureMatchBuffList[0] as $featureMatchBuffInfo){
                foreach ($featureMatchBuffInfo as $buffIds){
                    foreach ($buffIds as $buffId){
                        $buffRow = Static_Data::getBuffInfo($buffId);
                        if($buffRow['is_debuff']){
                            if(!isset($lineupInfo['debuff_ids'])){
                                $lineupInfo['debuff_ids'] = [];
                            }
                            $lineupInfo['debuff_ids'][] = $buffId;
                        }
                    }
                }
            }
        }
        $result = array(
            'debuff_ids'=>$lineupInfo['debuff_ids'],
            'others' => !empty($featureMatchBuffList) ? $featureMatchBuffList[0] : [],//动态buff，需要提前取出，提供比赛前的组装
        );
        return $result;
    }

    /**
     * TODO::获取玩家战斗阵容
     * @param $playerServerId
     * @param $playerId
     * @param $isHost
     * @param $nationCostAgreementNum
     * @param $debuffIds
     * @param int $fightType
     * @param $lineupType
     * @param $fightStage int 相当于子类型(目前是公会战在使用)
     * @return array
     * @throws Exception
     */
      public function getPlayerFightInfo($playerServerId, $playerId, $isHost, $nationCostAgreementNum, $debuffIds, $fightType = Model_User_Fight::FIGHT_TYPE_CENTER_NATION, $lineupType = Model_User_Lineup::LINEUP_TYPE_NATION, $fightStage = 0, $lineupSubType = Model_User_Lineup::LINEUP_SUBTYPE_COMMON, $others=[]){
          $lineupId = M('User_Lineup')->getLineupIdByType($playerId, $lineupType, $lineupSubType);
          if(empty($lineupId)){
              E(Constant_Status::LINEUP_CARD_POS_EMPTY);
          }
          $showInfo = M('User_Fight')->showPlayerInfo($playerId, $lineupType, $lineupSubType);
          $lineupModel = M('User_Lineup');
          $lineupInfo = Redis('Lineup')->getLineupInfo($lineupId, ['type', 'player_id', 'max_ability', 'ability',
              'offense_tactic', 'defense_tactic', 'tactic_style']);
          //全国大赛扣除合同
          if ($fightType == Model_User_Fight::FIGHT_TYPE_CENTER_NATION && $nationCostAgreementNum) {
              $agreementEffect = $this->nationCostAgreement($playerId, $nationCostAgreementNum);
              if ($agreementEffect < 1) {
                  $lineupInfo['add_rate'] = $agreementEffect - 1;
              }
          }
          $playerTacticsInfos = Redis('Tactics')->getPlayerTacticsInfos($lineupInfo['player_id'], [$lineupInfo['offense_tactic'], $lineupInfo['defense_tactic']], ['level']);
          foreach (['offense', 'defense'] as $idx2 => $field) {
              $lineupInfo[$field.'_tactic_level'] = $playerTacticsInfos[$idx2]['level'];
          }
          $lineupInfo['object_id'] = $lineupId;
          $lineupModel->getFightLineupTactic($lineupInfo);
          $lineupInfo['object_show'] = $showInfo;
          //比赛双方战前buff处理
          if($lineupInfo['player_id']) {
              M('User_Lineup')->getBeforeFightBuffs($lineupInfo);
          }
          //加上对手的debuff
          if(!empty($debuffIds)){
              //$lineupInfo['buff_ids'] = array_merge($lineupInfo['buff_ids'], $debuffIds);
              foreach ($debuffIds as $buffId){
                  $lineupInfo['buff_ids'][] = array('id' => $buffId, 'multiple' => 1);
              }
          }
         //没有主场加成
          $lineupInfo['is_host'] = (int)$isHost;
          $lineupInfo['fight_type'] = $fightType;
          $lineupInfo['fight_stage'] = $fightStage;

          $lineupInfo['floor_id'] = 0;
          if ($fightType == Model_User_Fight::FIGHT_TYPE_CENTER_NATION) {
              //全国大赛地板
              $lineupInfo['floor_id'] = Model_User_Fight::NEUTRAL_FLOOR_ID;
          } else if ($fightType == Model_User_Fight::FIGHT_TYPE_SOCIETY_GVG) {
              if ($fightStage == Model_User_SocietyGvg::LEAGUE_TYPE_1) {
                  $lineupInfo['is_home_advantage'] = $isHost ? 1 : 0;
              } else {
                  //公会战也使用全国大赛中立地板
                  $lineupInfo['floor_id'] = Model_User_Fight::NEUTRAL_FLOOR_ID;
              }
          }

          $fightLineup = $lineupModel->getFightLineup($lineupId, $lineupInfo, $lineupInfo['buff_ids'], $others);
          if (empty($fightLineup['list'])) {
              E(Constant_Status::DATA_EXCEPTION);
          }
          //标识生效的特性比赛效果
          foreach ($fightLineup['list'] as &$lineupPlayerCardsInfo) {
              if(!empty($lineupPlayerCardsInfo['feature_info'])){
                  foreach ($lineupPlayerCardsInfo['feature_info'] as $idxx => $featureInfo){
                      $pos = $featureInfo['pos'];
                      if(isset($others[$lineupPlayerCardsInfo['id']][$pos])){//存在生效的特性
                          $lineupPlayerCardsInfo['feature_info'][$idxx]['card_enabled'] = 1;
                      }else{
                          $lineupPlayerCardsInfo['feature_info'][$idxx]['card_enabled'] = 0;
                      }
                  }
              }
          }
          $result = array(
              'fight_lineup'=>$fightLineup,
              'show_info'=>$showInfo,
          );
          return $result;
      }

    /**
     * 玩家历史参与记录
     * @return array
     */
      public function historyList(){
          $list = array();
          $playerIdStr = tt_create_rkey(array($this->bigServerId, $this->serverId, $this->uid));
          $joinList = $this->redis->getPlayerHisList($playerIdStr);
          if($joinList){
              foreach ($joinList as $joinStr){
                  list($joinPeriod, $periodIndex) = explode(":", $joinStr);
                  $playerNation = $this->redis->getPlayerNationByPeriod($playerIdStr, $joinPeriod, $periodIndex);
                  if(empty($playerNation)){
                      continue;
                  }
                  //尚未被淘汰
                  if(!$playerNation['out_round']){
                      continue;
                  }
                  $startTime = strtotime($playerNation['period']);
                  //第几届大赛
                  $periodRank = $this->redis->getServerHisPeriodRank($this->bigServerId, $this->serverId, $joinStr);
                  $playerInfo['ability'] = $playerNation['ability'];
                  $playerInfo['out_type'] = $playerNation['out_round'] >= self::NATION_START_ROUND?self::MATCH_TYPE_NATION:self::MATCH_TYPE_COUNTRY;
                  $playerInfo['out_round'] = $playerNation['out_round'];
                  //县大赛被淘汰轮次
                  $playerInfo['country_out_round'] = $playerNation['country_out_round'];
                  $list[] = array(
                      'period'=>$joinPeriod,
                      //第几届
                      'period_rank'=>$periodRank,
                      'start_time' => $startTime,
                      'end_time' => $startTime + 86400 * 7 - 1,
                      'player_info'=>$playerInfo,
                  );
              }
          }
          $result = array(
              'list'=>$list,
          );
          return $result;
      }

    /**
     * 历届冠军
     */
      public function championList(){
          $list = array();
          //本服历史参与期数:倒序
          $joinList = $this->redis->getServerHisList($this->bigServerId, $this->serverId);
          if($joinList){
              $rank = count($joinList) + 1;
              foreach ($joinList as $joinStr){
                  $rank--;
                  list($joinPeriod, $periodIndex) = explode(":", $joinStr);
                  $centerNation = $this->redis->getCenterNationInfo($joinPeriod, $periodIndex);
                  if(empty($centerNation['champion_id'])){
                      continue;
                  }
                  $playerNation = $this->redis->getPlayerNationByPeriod($centerNation['champion_id'], $joinPeriod, $periodIndex, array('ability', 'country_id'));
                  if(empty($playerNation['country_id'])){
                      continue;
                  }
                  $playerInfo = $this->getPlayerInfo($centerNation['champion_id'], $joinPeriod, $periodIndex, 1);
                  if(empty($playerInfo)){
                      $playerInfo = json_decode($centerNation['champion_player']);
                  }
                  //此处显示战力为玩家参加本届大赛时的战力
                  $playerInfo['ability'] = $playerNation['ability'];
                  $startTime = strtotime($joinPeriod);
                  $list[] = array(
                      'period'=>$joinPeriod,
                      'period_index'=>$periodIndex,
                      //第几届
                      'period_rank' => $rank,
                      'country_id'=>$playerNation['country_id'],
                      'start_time' =>$startTime,
                      'end_time' => $startTime + 86400 * 7 - 1,
                      'player_info' => $playerInfo,
                  );
              }
          }
          $result = array(
              'list'=>$list,
          );
          return $result;
      }

    /**
     * 查看淘汰报告
     * @return array
     * @throws Exception
     */
    public function scanOutReport(){
        $nowTime = tt_time();
        $result = array();
        $joinStr = $this->redis->getServerPeriodIndex($this->bigServerId, $this->serverId);
        if(empty($joinStr)){
            return $result;
        }
        list($joinPeriod, $periodIndex) = explode(":", $joinStr);
        //本周未参与
        if($joinPeriod < $this->period){
        //    return $result;
        }
        $centerNation = $this->redis->getCenterNationInfo($joinPeriod, $periodIndex);
        if(!$centerNation){
            return $result;
        }
        //是否加入了本届全国大赛
        $playerIdStr = tt_create_rkey(array($this->bigServerId, $this->serverId, $this->uid));
        $playerPeriodNation = $this->redis->getPlayerNationByPeriod($playerIdStr, $joinPeriod, $periodIndex);
        if(empty($playerPeriodNation)){
            return $result;
        }
        //县大赛战报
        if(!empty($playerPeriodNation['country_reward_time']) && empty($playerPeriodNation['country_report_time'])){
            $roundInfo = Static_CrossData::getNationRoundReward(1, $playerPeriodNation['country_out_round']);
            if(empty($roundInfo['reward_detail_id'])){
                return $result;
            }
            $rewardInfo = Static_Data::getRewardDetailInfo($roundInfo['reward_detail_id']);
            $result = array(
                'period'=>$joinPeriod,
                'period_time'=>strtotime($joinPeriod),
                //县大赛
                'report_type'=>1,
                'country_id'=>(int)$playerPeriodNation['country_id'],
                'out_round'=> (int)$playerPeriodNation['out_round'],
                'country_out_round'=> (int)$playerPeriodNation['country_out_round'],
                'reward_list'=>tt_get_view_rewards($rewardInfo['awards']),
                'player_info'=>M('User_Fight')->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_NATION),
            );
            // 记录查看时间
            $this->redis->setPlayerNationByPeriod($playerIdStr, $joinPeriod, $periodIndex, array('country_report_time' => $nowTime));
            //更新红点
            M("User_Flag")->triggerFlag($this->uid, 'nation');
            return $result;
        }
        if(!empty($playerPeriodNation['out_round']) && $playerPeriodNation['out_round'] >= self::NATION_START_ROUND && !empty($playerPeriodNation['nation_reward_time']) && empty($playerPeriodNation['nation_report_time'])){
            $nationRoundInfo = Static_CrossData::getNationRoundReward(2, $playerPeriodNation['out_round']);
            if(empty($nationRoundInfo['reward_detail_id'])){
                return $result;
            }
            $rewardInfo = Static_Data::getRewardDetailInfo($nationRoundInfo['reward_detail_id']);
            $result = array(
                'period'=>$joinPeriod,
                'period_time'=>strtotime($joinPeriod),
                //全国大赛
                'report_type'=>2,
                'country_id'=>(int)$playerPeriodNation['country_id'],
                'out_round'=> (int)$playerPeriodNation['out_round'],
                'country_out_round'=> (int)$playerPeriodNation['country_out_round'],
                'reward_list'=>tt_get_view_rewards($rewardInfo['awards']),
                'player_info'=>M('User_Fight')->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_NATION),
            );
            // 记录查看时间
            $this->redis->setPlayerNationByPeriod($playerIdStr,$joinPeriod, $periodIndex, array('nation_report_time' => $nowTime));
            //更新红点
            M("User_Flag")->triggerFlag($this->uid, 'nation');
            return $result;
        }
        return $result;
    }

    /**
     * 抽签首页
     */
    public function drawIndex(){
        $joinStr = $this->redis->getServerPeriodIndex($this->bigServerId, $this->serverId);
        if(empty($joinStr)){
            E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        list($joinPeriod, $periodIndex) = explode(":", $joinStr);
        //本周未参与
        if($joinPeriod < $this->period){
        //    E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        $centerNation = $this->redis->getCenterNationInfo($joinPeriod, $periodIndex);
        if(!$centerNation){
            E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        //是否加入了本届全国大赛
        $playerIdStr = tt_create_rkey(array($this->bigServerId, $this->serverId, $this->uid));
        $playerPeriodNation = $this->redis->getPlayerNationByPeriod($playerIdStr, $joinPeriod, $periodIndex);
        if(empty($playerPeriodNation)){
       //     E(Constant_Status::CP_CARD_NATION_NOT_JOIN);
        }
        //分组等级
        $playerLevel = $this->redis->getPlayerNationSeedLevel($joinPeriod, $periodIndex, $playerIdStr, true);
        $nationList = $this->redis->getRoundPlayerList($joinPeriod, $periodIndex, 0, self::COUNTRY_MATCH_ROUND +1);
        $myPos = -1;
        $isDraw = 0;
        if(isset($nationList[$playerIdStr]) || !empty($playerPeriodNation['draw_position'])){
            $isDraw = 1;
            $myPos = !empty($playerPeriodNation['draw_position'])?$playerPeriodNation['draw_position']:$nationList[$playerIdStr];
        }

        //种子数量不足， 抽签未开始
        $seedList = $this->redis->getNationSeedPlayerList($joinPeriod, $periodIndex);
        if(empty($seedList) || count($seedList) != self::NATION_SEED_PLAYER_NUM){
            E(Constant_Status::CP_CARD_NATION_DRAW_NOT_START);
        }

        //已抽签的位置
        $drawedPosList = array();
        foreach ($seedList as $seedUidStr => $seedLevel){
            $seedPlayerNation = $this->redis->getPlayerNationByPeriod($seedUidStr, $joinPeriod, $periodIndex);
            if(empty($seedPlayerNation['draw_position'])){
                continue;
            }
            $position = $seedPlayerNation['draw_position'];
            $drawedPosList[$position] = $seedUidStr;
        }

        $areaList = array();
        $position = 0;
        for($area = 1; $area <= self::COUNTRY_NUM; $area ++){
            for($areaPos = 1 ; $areaPos<=32 ; $areaPos++){
                $temp = array(
                    'area'=>$area,
                    'position'=>$position,
                    'is_taken'=>0,
                );
                if(!empty($drawedPosList[$position + 1])){
                    $temp['is_taken'] = 1;
                    $temp['player_info'] = $this->getPlayerInfo($drawedPosList[$position + 1], $joinPeriod, $periodIndex);
                }
                $areaList[$area][] = $temp;
                $position ++;
            }
        }
        $result = array(
            'list'=>$areaList,
            'area'=>0,
            'is_in_area'=>$playerLevel?1:0,
            'position'=>$myPos -1,
            'grade'=>$playerLevel,
            'draw_end_time'=>strtotime($joinPeriod) + self::DRAW_END_SECONDS,
        );
        if($playerLevel && $isDraw){
            $result['area'] = ceil($myPos / self::NATION_AREA_PLAYER_NUM);
        }
        return $result;
    }

    /**
     * 抽签详情
     */
    public function drawDetail($checkCountryId = 0, $odds = 0){
        $joinStr = $this->redis->getServerPeriodIndex($this->bigServerId, $this->serverId);
        if(empty($joinStr)){
            E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        list($joinPeriod, $periodIndex) = explode(":", $joinStr);
        //本周未参与
        if($joinPeriod < $this->period){
        //    E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        $centerNation = $this->redis->getCenterNationInfo($joinPeriod, $periodIndex);
        if(!$centerNation){
            E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        //是否加入了本届全国大赛
        $playerIdStr = tt_create_rkey(array($this->bigServerId, $this->serverId, $this->uid));
        $myPeriodNation = $this->redis->getPlayerNationByPeriod($playerIdStr, $joinPeriod, $periodIndex);
        if(empty($myPeriodNation)){
            //     E(Constant_Status::CP_CARD_NATION_NOT_JOIN);
        }
        //抽签未开始
        if($centerNation['progress'] < self::PROGRESS_DRAW){
            E(Constant_Status::CP_CARD_NATION_DRAW_NOT_START);
        }
        //种子集合：分组等级
        $seedList = $this->redis->getNationSeedPlayerList($joinPeriod, $periodIndex);
        if(!$seedList){
        //    return Constant_Status::CP_CARD_NATION_DRAW_END;
        }
        $championSupportList = array();
        if($odds){
            $championSupportList = $this->redis->getNationChampionOddsList($joinPeriod, $periodIndex, $this->uid);
        }
        $list = array();
        //已抽签人数
        $drawNum = $allSupport = 0;
        foreach($seedList as $uidStr => $level){
            $playerNation = $this->redis->getPlayerNationByPeriod($uidStr, $joinPeriod, $periodIndex);
            if(!$playerNation){
                continue;
            }
            //按县筛选
            if($checkCountryId && $playerNation['country_id'] != $checkCountryId){
                continue;
            }
            $area = $position = 0;
            if(!empty($playerNation['draw_position'])){
                $position = $playerNation['draw_position'];
                $area = ceil($position / self::NATION_AREA_PLAYER_NUM);
            }
            $playerInfo = $this->getPlayerInfo($uidStr, $joinPeriod, $periodIndex);
            $playerInfo['area'] = $area;
            $playerInfo['position'] = $position;
            if(empty($playerInfo['grade'])){
                $playerInfo['grade'] = $level;
            }
            //县种子(0:不是种子 >0:种子排名)
            $playerInfo['country_seed'] = $playerNation['country_seed'];
            $playerInfo['is_out'] = !empty($playerNation['out_round']) && $playerNation['out_round'] <= self::MAX_ROUND_NUM ?1:0;
            if($area){
                $drawNum ++;
            }
            $playerInfo['country_out_round'] = $playerNation['country_out_round'];
            $countrySeed = empty($playerNation['country_seed'])?990:$playerNation['country_seed'];
            if(!$odds){
                //单个县排序 : 县大赛被淘汰轮次 . 种子排名 . 入围战力
                $playerInfo['score'] =  sprintf("%02d", $playerNation['country_out_round']).sprintf("%03d", 999 - $countrySeed).sprintf("%03d", $playerNation['ability']);
            }else {
                //全国总冠军竞猜赔率:排序：1、等级 2、赔率 3、战力
                $playerInfo['nation_champion_odds'] = !empty($playerNation['nation_champion_odds']) ? $playerNation['nation_champion_odds'] : 0;
                $playerInfo['score'] = sprintf("%01d",  9 - $playerNation['grade']). sprintf("%06d", 999999 - intval($playerInfo['nation_champion_odds'] * 100)). sprintf("%04d", $playerNation['ability']);
                $playerInfo['nation_champion_support'] = isset($championSupportList[$uidStr])?$championSupportList[$uidStr]:0;
                $playerInfo['str'] = $uidStr;
                if(!empty($championSupportList[$uidStr])){
                    $allSupport += $championSupportList[$uidStr];
                }
            }
            $list[] = $playerInfo;
        }
        if($list){
            $list = tt_array_sort($list , 'score' , 'SORT_DESC');
        }
        $playerLevel = $this->redis->getPlayerNationSeedLevel($joinPeriod, $periodIndex, $playerIdStr, true);
        $myPos = -1;
        if(!empty($myPeriodNation['draw_position'])){
            $myPos = $myPeriodNation['draw_position'];
        }
        $config = Static_CrossData::getParam(Model_User_Nation::CROSS_SOLID_NATION_PARAMETER, true);
        $result = array(
            'list'=>$list,
            'country_id'=>$checkCountryId,
            'draw_num'=>$drawNum,
            'draw_end_time'=>strtotime($joinPeriod) + self::DRAW_END_SECONDS,
            'my'=>array(
                'in_area'=>$playerLevel?1:0,
                'position'=>$myPos,
                'grade'=>$playerLevel,
                'area'=>($playerLevel && $myPos)?ceil(($myPos) / self::NATION_AREA_PLAYER_NUM):0,
            ),
            'odds_cost_type'=>$config['odds_cost_type'],
            'odds_champion_cost'=>$config['odds_champion_cost'],
            'odds_champion_max'=>$config['odds_champion_max'],
            'all_support_num'=>$allSupport,
            'odds_champion_end_time'=>strtotime($joinPeriod) + $config['champion_start_time'],
        );
        return $result;
    }

    /**
     * 玩家抽签  全国大赛评级: 1=AAA 2=A  3=B 4=C
     * 只能抽本周
     */
    public function drawNationArea(){
        $this->addLock();
        $joinStr = $this->redis->getServerPeriodIndex($this->bigServerId, $this->serverId);
        if(empty($joinStr)){
            E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        list($joinPeriod, $periodIndex) = explode(":", $joinStr);
        //本周未参与
        if($joinPeriod < $this->period){
            E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        $centerNation = $this->redis->getCenterNationInfo($joinPeriod, $periodIndex);
        if(!$centerNation){
            E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        //是否加入了本届全国大赛
        $playerIdStr = tt_create_rkey(array($this->bigServerId, $this->serverId, $this->uid));
        $playerPeriodNation = $this->redis->getPlayerNationByPeriod($playerIdStr, $joinPeriod, $periodIndex);
        if(empty($playerPeriodNation)){
            E(Constant_Status::CP_CARD_NATION_NOT_JOIN);
        }
        $now = tt_time();
        //县大赛未结束 抽签未开始
        if(empty($centerNation['country_end_time']) || $centerNation['progress'] < self::PROGRESS_DRAW){
            E(Constant_Status::CP_CARD_NATION_DRAW_NOT_START);
        }
        //周六22点 截止抽签
        $drawEndTime = strtotime($joinPeriod) + self::DRAW_END_SECONDS;
        if($now > $drawEndTime || $centerNation['progress'] > self::PROGRESS_DRAW){
            E(Constant_Status::CP_CARD_NATION_DRAW_FINISH);
        }
        //抽签已完成
        if(!empty($centerNation['draw_finish_time'])){
            E(Constant_Status::CP_CARD_NATION_DRAW_END);
        }
        //未进入全国大赛
        $level = $this->redis->getPlayerNationSeedLevel($joinPeriod, $periodIndex, $playerIdStr);
        if(!$level){
            E(Constant_Status::CP_CARD_NATION_NOT_IN_FINAL);
        }
        $round = self::COUNTRY_MATCH_ROUND + 1;
        $drawScore = $this->redis->getRoundPlayerPos($joinPeriod, $periodIndex, 0 , $round, $playerIdStr);
        //已完成抽签
        if($drawScore || !empty($playerPeriodNation['draw_position'])){
            E(Constant_Status::CP_CARD_NATION_DRAWED);
        }
        //跨服单期抽签加锁
        $lockKey = tt_create_rkey(array('LOCK:NATION_DRAW', $joinPeriod, $periodIndex));
        $lockRes = CrossRedis()->addLock($lockKey, 5);
        if (!$lockRes){
            E(Constant_Status::PLAYER_LOCKED);
        }
        $levelList = $this->getNationLevelPos($level);
        $position = $this->allotNationMatchPod($joinPeriod , $periodIndex, $levelList , $round);
        if(!$position){
            E(Constant_Status::CP_CARD_NATION_DRAW_FAIL);
        }
        $this->redis->addRoundPlayerPos($joinPeriod, $periodIndex, 0, $round, $playerIdStr, $position -1 );
        $this->redis->setPlayerNationByPeriod($playerIdStr, $joinPeriod, $periodIndex, array(
            'nation_state'=>1,
            'grade'=>$level,
            //保存玩家抽签结果位置
            'draw_position'=>$position,
        ));
        //生涯++:全国大赛抽签等级
        $this->addNationCareerNum($joinPeriod, $periodIndex, array($this->uid), 3, $level);
        //更新红点
        M("User_Flag")->triggerFlag($this->uid, 'nation');
        $result =  array(
            'grade'=>$level,
            'position'=>$position,
            'area'=>ceil($position / self::NATION_AREA_PLAYER_NUM),
        );
        return $result;
    }

    /**
     * 按等级随机空位
     * @param $period
     * @param $levelPosList
     * @param $uid
     * @param int $round
     * @param array $takenList
     * @return int
     */
    public function allotNationMatchPod($period ,$periodIndex,  $levelPosList , $round){
        $position = 0;
        //随机一个空位
        shuffle($levelPosList);
        foreach($levelPosList as $pos){
            $userList = $this->redis->getRoundPlayerPosListByScore($period, $periodIndex, 0, $round, $pos -1, $pos -1);
            if(!$userList){
                $position = $pos;
                break;
            }
        }
        return $position;
    }

    /**
     * 根据Level查找可分配的位置集合
     * @param $level
     * @return array
     */
    public function getNationLevelPos($level){
        $levelList = array();
        $seedPosList = $this->nationLevelPosList[$level];
        foreach($seedPosList as $posId){
            for($i =1 ;$i<=16 ;$i++){
                $position = $posId + ($i-1)* 8;
                $levelList[$position] = $position;
            }
        }
        return $levelList;
    }

    /**
     * 各轮数奖励列表
     * @return array
     * @throws Exception
     */
    public function roundRewardList(){
        $list = array();
        foreach (array(1,2) as $type){
            if($type ==1){
                $start = 1;
                $end = self::COUNTRY_MATCH_ROUND + 1;
            }else{
                $start = self::NATION_START_ROUND;
                $end = self::MAX_ROUND_NUM + 1;
            }
            if(!isset($list[$type])){
                $list[$type] = array();
            }
            for ($round = $end; $round >= $start ; $round--){
                $roundInfo = Static_CrossData::getNationRoundReward($type, $round);
                if($roundInfo){
                    $reward = Static_Data::getRewardDetailInfo($roundInfo['reward_detail_id']);
                    $list[$type][] = array(
                        'round'=>$round,
                        'title'=>$roundInfo['title'],
                        'reward_list'=>tt_get_view_rewards($reward['awards']),
                        'score'=>$roundInfo['score'],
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
     * 按区筛选 抽签结果对阵
     * @param $area
     * @return array
     * @throws Exception
     */
    public function getDrawMatchList($area){
        $list = array();
        if(!tt_is_int($area) || $area < 1 || $area > 4){
            E(Constant_Status::PARAM_ERROR);
        }
        $joinStr = $this->redis->getServerPeriodIndex($this->bigServerId, $this->serverId);
        if(empty($joinStr)){
            E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        list($joinPeriod, $periodIndex) = explode(":", $joinStr);
        //本周未参与
        if($joinPeriod < $this->period){
        //    E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        $centerNation = $this->redis->getCenterNationInfo($joinPeriod, $periodIndex);
        if(!$centerNation){
            E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        //抽签未开始
        if($centerNation['progress'] < self::PROGRESS_DRAW){
            E(Constant_Status::CP_CARD_NATION_DRAW_NOT_START);
        }
        //已抽签位置列表
        $nationPosList = array();
        $seedList = $this->redis->getNationSeedPlayerList($joinPeriod, $periodIndex);
        foreach ($seedList as $seedUidStr => $seedLevel){
            $seedPlayerNation = $this->redis->getPlayerNationByPeriod($seedUidStr, $joinPeriod, $periodIndex);
            if(empty($seedPlayerNation['draw_position'])){
                continue;
            }
            //0-127
            $drawPosition = $seedPlayerNation['draw_position'] -1;
            $nationPosList[$drawPosition] = $seedUidStr;
        }

        $start = ($area - 1) * 32;
        $end =  $area * 32;
        $drawNum = 0;

        $allPosList = array();//1-128
        foreach ($this->nationLevelPosList as $level =>$seedPosList){
            foreach($seedPosList as $posId){
                for($i =1 ;$i<=16 ;$i++){
                    $position = $posId + ($i-1)* 8;
                    $allPosList[$position] = $level;
                }
            }
        }

        for ($i = $start; $i< $end; $i = $i+2){
           $hostPlayer = $guestPlayer = array();
           if(isset($nationPosList[$i])){
               $hostPlayer = $this->getPlayerInfo($nationPosList[$i], $joinPeriod, $periodIndex);
               $drawNum ++;
           }
            if(isset($nationPosList[$i + 1])){
                $guestPlayer = $this->getPlayerInfo($nationPosList[$i + 1], $joinPeriod, $periodIndex);
                $drawNum ++;
            }
            $matchInfo = array(
                'host_player_info'=>$hostPlayer,
                'guest_player_info'=>$guestPlayer,
                'host_grade'=>$allPosList[$i + 1],
                'guest_grade'=>$allPosList[$i+ 2],
            );
            $list[] = $matchInfo;
        }
        $result = array(
            'list'=>$list,
            'area'=>$area,
            'draw_num'=>$drawNum,
        );
        return $result;
    }

    /**
     * 按轮数筛选全国大赛比赛
     * @param $checkRound
     * @return array
     * @throws Exception
     */
    public function nationRoundMatchList($checkRound = 0){
        $joinStr = $this->redis->getServerPeriodIndex($this->bigServerId, $this->serverId);
        if(empty($joinStr)){
            E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        list($joinPeriod, $periodIndex) = explode(":", $joinStr);
        //本周未参与
        if($joinPeriod < $this->period){
        //    E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        $centerNation = $this->redis->getCenterNationInfo($joinPeriod, $periodIndex);
        if(!$centerNation){
            E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        if(!$checkRound){
            $checkRound = $centerNation['round'];
        }
        if(!tt_is_int($checkRound) || $checkRound <  self::NATION_START_ROUND || $checkRound > self::MAX_ROUND_NUM){
            E(Constant_Status::PARAM_ERROR);
        }
        $list = $this->getRoundMatchMatchList($joinPeriod, $periodIndex , $checkRound , 0 , 0, 99);
        $config = Static_CrossData::getParam(Model_User_Nation::CROSS_SOLID_NATION_PARAMETER, true);
        $result = array(
            'list'=>$list,
            'odds_cost_type'=>$config['odds_cost_type'],
            'odds_match_cost'=>$config['odds_match_cost'],
            'odds_match_max'=>$config['odds_match_max'],
            'curr_round'=>$centerNation['round'],
        );
        return $result;
    }

    /**
     * 全国大赛发奖
     * @param $bigServerId
     * @param $subServerId
     * @param $period
     * @param $periodIndex
     * @param $playerId
     * @param $outType
     * @return array
     * @throws Exception
     */
    public function sendNationReward($bigServerId, $subServerId, $period, $periodIndex, $playerId, $outType){
        $this->setPlayerId($playerId);
        $this->addLock();
        $nowTime = tt_time();
        $playerIdStr = tt_create_rkey(array($bigServerId, $subServerId, $playerId));
        $playerPeriodNation = $this->redis->getPlayerNationByPeriod($playerIdStr, $period, $periodIndex);
        if(empty($playerPeriodNation)){
            E(Constant_Status::PARAM_ERROR);
        }
        $player =  Redis("Player")->getPlayerById($playerId, array('server_id'));
        if(empty($player['server_id']) || $player['server_id'] != $subServerId){
            E(Constant_Status::PARAM_ERROR);
        }
        //县大赛
        if($outType == 1){
            $outRoundKey = 'country_out_round';
            $rewardKey = 'country_reward_time';
        }else if($outType == 2){
            //全国大赛
            $outRoundKey = 'out_round';
            $rewardKey = 'nation_reward_time';
            //县大赛淘汰的人 没有全国奖励
            if(empty($playerPeriodNation["out_round"]) || $playerPeriodNation["out_round"] < self::NATION_START_ROUND){
                E(Constant_Status::PARAM_ERROR);
            }
        }else{
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($playerPeriodNation[$outRoundKey])){
            E(Constant_Status::CP_CARD_NATION_NOT_FINISH);
        }
        if(!empty($playerPeriodNation[$rewardKey])){
            E(Constant_Status::CP_CARD_NATION_REWARD);
        }
        $roundInfo = Static_CrossData::getNationRoundReward($outType, $playerPeriodNation[$outRoundKey]);
        if(empty($roundInfo['reward_detail_id'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $exchange = array();
        $staticRewardDetail = Static_Data::getRewardDetailInfo($roundInfo['reward_detail_id']);
        tt_reward_to_exchange($staticRewardDetail['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange, 1);
        //更新领奖时间
        $this->redis->setPlayerNationByPeriod($playerIdStr, $period, $periodIndex, array($rewardKey => $nowTime));
        if(!empty($roundInfo['score'])){
            $this->redis->addPlayerNationByPeriodScore($playerIdStr, $period, $periodIndex, $roundInfo['score']);
        }
        //总冠军荣誉++
        if($outType == 2 && $playerPeriodNation['out_round'] == 19){
            //更新总冠军玩家所在公会id
            $societyId = M("User_Society")->getPlayerSocietyId($playerId);
            $centerNation = $this->redis->getCenterNationInfo($period, $periodIndex);
            $championPlayer = json_decode($centerNation['champion_player'], true);
            $championPlayer['society_id'] = $societyId;
            $this->redis->setCenterNationInfo($period, $periodIndex, array('champion_player'=>json_encode($championPlayer)));

            M('User_Honor')->triggerAddHonor($playerId, Model_User_Honor::HONOR_TYPE_NATION_CHAMPION, ['season' => $period], ['refer' => $period]);
            //生涯++:全国大赛冠军
            $this->addNationCareerNum($period, $periodIndex, array($playerId), $outType, $playerPeriodNation['out_round'],0);
            //夺冠时调用：type=2:全国大赛冠军
            M('User_Stadium')->buildChampionShop($playerId, $outType, $this->playerExpireTime);
        }
        //县大赛冠军荣誉++
        if($outType == 1 && $playerPeriodNation['country_out_round'] == 12){
            M('User_Honor')->triggerAddHonor($playerId, Model_User_Honor::HONOR_TYPE_NATION_COUNTRY_CHAMPION, ['season' => $period], ['refer' => $period]);
            //生涯++:县大赛冠军
            $this->addNationCareerNum($period, $periodIndex, array($playerId), $outType, $playerPeriodNation['country_out_round'], 0);
            //夺冠时调用：type=1:联赛冠军
            M('User_Stadium')->buildChampionShop($playerId, $outType, $this->playerExpireTime);
        }
        //更新玩家历史最好成绩
        if(!empty($playerPeriodNation['out_round'])){
            $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($playerId, ['nation_best_rank']);
            if(empty($playerExtra['nation_best_rank']) || $playerPeriodNation['out_round'] > $playerExtra['nation_best_rank']){
                Redis('PlayerExtra')->savePlayerExtra($playerId, array('nation_best_rank'=>$playerPeriodNation['out_round']), $this->playerExpireTime);
            }
        }
        //更新红点
        M("User_Flag")->triggerFlag($this->uid, 'nation');
        $result = array(
            'exchange' => $exchangeResult,
        );
        return $result;
    }

    /**
     * 按轮数 筛选 县大赛 比赛
     * @param $checkRound
     * @return array
     * @throws Exception
     */
    public function countryMatchList($countryId, $checkRound, $area){
        $nowTime = tt_time();
        $joinStr = $this->redis->getServerPeriodIndex($this->bigServerId, $this->serverId);
        if(empty($joinStr)){
            E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        list($joinPeriod, $periodIndex) = explode(":", $joinStr);
        //本周未参与
        if($joinPeriod < $this->period){
        //    E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        $centerNation = $this->redis->getCenterNationInfo($joinPeriod, $periodIndex);
        if(!$centerNation){
            E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        if(!$checkRound){
            $checkRound = $centerNation['round'] > self::COUNTRY_MATCH_ROUND ?self::COUNTRY_MATCH_ROUND:$centerNation['round'];
        }
        if(!tt_is_int($checkRound) || $checkRound <  0 || $checkRound > self::COUNTRY_MATCH_ROUND){
            E(Constant_Status::PARAM_ERROR);
        }
        if(!tt_is_int($countryId) || $countryId <  0 || $countryId > self::COUNTRY_NUM ){
            E(Constant_Status::PARAM_ERROR);
        }

        $list = $this->getRoundMatchMatchList($joinPeriod, $periodIndex , $checkRound , $countryId , $area, $area);
        $leftNum = self::COUNTRY_PLAYER / pow(2 , $checkRound - 1);
        $maxArea = ceil($leftNum / self::AREA_PLAYER_NUM);

        $countryFlag = $this->getCountryFlag($centerNation['progress']);
        if($countryFlag){
            Redis("Player")->setPlayerCheckTime($this->uid, 'nation_country', $nowTime, $this->playerExpireTime);
            $countryFlag = 0;
        }

        $myArea = 0;
        $playerIdStr = tt_create_rkey(array($this->bigServerId, $this->serverId, $this->uid));
        $playerPeriodNation = $this->redis->getPlayerNationByPeriod($playerIdStr, $joinPeriod, $periodIndex);
        if(!empty($playerPeriodNation['pos_list']) && !empty($playerPeriodNation['country_id']) && $playerPeriodNation['country_id'] == $countryId){
            //玩家每一轮所在分区
            $posList = $playerPeriodNation['pos_list'];
            if(isset($posList[$checkRound])){
                $position = $posList[$checkRound] + 1;
                $myArea = ceil($position  / self::AREA_PLAYER_NUM);
            }
        }

        $result = array(
            'list'=>$list,
            'max_area'=>$maxArea,
            'my_area'=>$myArea,
            'select_round'=>$checkRound,
            'curr_round'=>$centerNation['round'],
            'country_flag'=>$countryFlag,
        );
        return $result;
    }

    /**
     * 更新玩家全国大赛跨服战力
     * @param $lineupAbility
     * @return mixed
     */
    public function updateNationAbility($lineupAbility){
        $joinStr = $this->redis->getServerPeriodIndex($this->bigServerId, $this->serverId);
        if($joinStr){
            list($joinPeriod, $periodIndex) = explode(":", $joinStr);
            $playerIdStr = tt_create_rkey(array($this->bigServerId, $this->serverId, $this->uid));
            $playerPeriodNation = $this->redis->getPlayerNationByPeriod($playerIdStr, $joinPeriod, $periodIndex, array('period_index', 'pos_list', 'ability'));
            if(!empty($playerPeriodNation['pos_list']) && !empty($playerPeriodNation['period_index']) && $lineupAbility != $playerPeriodNation['ability']){
                $this->redis->setPlayerNationByPeriod($playerIdStr, $joinPeriod, $playerPeriodNation['period_index'], array('ability'=>$lineupAbility));
            }
            return $playerPeriodNation;
        }
    }

    /**
     * 更新玩家跨服球队信息
     * @param $teamId
     * @param $teamIconId
     * @return mixed
     */
    public function updateCenetrPlayerInfo($updateData, $playerId = 0){
        if(empty($playerId)){
            $playerId = $this->uid;
        }
        $player =  Redis("Player")->getPlayerById($playerId, array('server_id'));
        $playerIdStr = tt_create_rkey(array($this->bigServerId, $player['server_id'], $playerId));
        $playerInfo = $this->redis->getCenterPlayerInfo($playerIdStr);
        if(!empty($playerInfo)){
            $this->redis->setCenterPlayerInfo($playerIdStr, $updateData);
        }
    }

    /**
     * 竞猜冠军
     */
    public function supportChampion($supportStr, $supportNum = 1){
        $this->addLock();
        $config = Static_CrossData::getParam(Model_User_Nation::CROSS_SOLID_NATION_PARAMETER, true);
        if(empty($config)){
            E(Constant_Status::CONFIG_ERROR);
        }
        if(!tt_is_int($supportNum)){
            E(Constant_Status::PARAM_ERROR);
        }
        $joinStr = $this->redis->getServerPeriodIndex($this->bigServerId, $this->serverId);
        if(empty($joinStr)){
            E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        list($joinPeriod, $periodIndex) = explode(":", $joinStr);
        //本周未参与
        if($joinPeriod < $this->period){
            //    E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        $centerNation = $this->redis->getCenterNationInfo($joinPeriod, $periodIndex);
        if(!$centerNation){
            E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        if(empty($centerNation['country_end_time'])){
            E(Constant_Status::CP_CARD_NATION_COUNTRY_NOT_END);
        }
        //未淘汰的玩法无法参与竞猜
        $myIdStr = tt_create_rkey(array($this->bigServerId, $this->serverId, $this->uid));
        $myPeriodNation = $this->redis->getPlayerNationByPeriod($myIdStr, $joinPeriod, $periodIndex);
        if(!empty($myPeriodNation['pos_list']) && empty($myPeriodNation['out_round'])){
            E(Constant_Status::CP_CARD_NATION_CANNOT_ODDS);
        }
        $playerPeriodNation = $this->redis->getPlayerNationByPeriod($supportStr, $joinPeriod, $periodIndex);
        if(empty($playerPeriodNation['nation_champion_odds'])){
        //    E(Constant_Status::CP_CARD_NATION_NOT_IN_FINAL);
        }
        $nowTime = tt_time();
        if($centerNation['round'] >= self::NATION_START_ROUND){
            if(($centerNation['round'] == self::NATION_START_ROUND && $nowTime >= $centerNation['round_match_time']) || $centerNation['round'] > self::NATION_START_ROUND){
                E(Constant_Status::CP_CARD_NATION_ODDS_END);
            }
        }
        //未进入全国大赛
        $level = $this->redis->getPlayerNationSeedLevel($joinPeriod, $periodIndex, $supportStr);
        if(!$level){
        //    E(Constant_Status::CP_CARD_NATION_NOT_IN_FINAL);
        }
        $addOddsList = $this->redis->getNationChampionOddsList($joinPeriod, $periodIndex, $this->uid);
        $allNum = array_sum($addOddsList);
        if(empty($config['odds_champion_max']) || ($allNum + $supportNum) > $config['odds_champion_max']){
            E(Constant_Status::CP_CARD_NATION_ODDS_MAX);
        }
        $exchange = [];
        tt_cost_to_exchange([[$config['odds_cost_type'], 0, $config['odds_champion_cost'] * $supportNum]], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        $this->redis->addNationChampionOdds($joinPeriod, $periodIndex, $this->uid, $supportStr, $supportNum);
        $this->redis->addOddsPlayerList($joinPeriod, $periodIndex, 0, $this->uid, 2);
        $result = array(
            'all'=>$allNum,
            'max_num'=>$config['odds_champion_max'],
            'support_num'=>$supportNum,
            'exchange'=>$exchangeResult,
        );
        return $result;
    }

    /**
     * 竞猜全国大赛比赛胜者
     * 单场限制3注
     */
    public function supportNationMatch($matchId , $supportStr, $supportNum = 1){
        $this->addLock();
        $config = Static_CrossData::getParam(Model_User_Nation::CROSS_SOLID_NATION_PARAMETER, true);
        if(empty($config)){
            E(Constant_Status::CONFIG_ERROR);
        }
        if(!tt_is_int($supportNum) || !tt_is_int($matchId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $joinStr = $this->redis->getServerPeriodIndex($this->bigServerId, $this->serverId);
        if(empty($joinStr)){
            E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        list($joinPeriod, $periodIndex) = explode(":", $joinStr);
        //本周未参与
        if($joinPeriod < $this->period){
            //    E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        $centerNation = $this->redis->getCenterNationInfo($joinPeriod, $periodIndex);
        if(!$centerNation){
            E(Constant_Status::CP_CARD_NATION_NOT_EXISTS);
        }
        if($centerNation['progress'] < self::PROGRESS_NATION){
            E(Constant_Status::CP_CARD_NATION_ODDS_NOT_START);
        }
        //未淘汰的玩法无法参与竞猜
        $myIdStr = tt_create_rkey(array($this->bigServerId, $this->serverId, $this->uid));
        $myPeriodNation = $this->redis->getPlayerNationByPeriod($myIdStr, $joinPeriod, $periodIndex);
        if(!empty($myPeriodNation['pos_list']) && empty($myPeriodNation['out_round'])){
            E(Constant_Status::CP_CARD_NATION_CANNOT_ODDS);
        }
        $nowTime = tt_time();
        $matchInfo = $this->redis->getCenterMatchInfo($matchId);
        //比赛不存在
        if(empty($matchInfo) || $matchInfo['round'] < self::NATION_START_ROUND || $matchInfo['period'] != $joinPeriod || $matchInfo['period_index'] != $periodIndex){
            E(Constant_Status::PARAM_ERROR);
        }
        //比赛开始 竞猜截止
        if($nowTime >= $matchInfo['start_time']){
            E(Constant_Status::CP_CARD_NATION_ODDS_END);
        }
        if(empty($supportStr) || ($supportStr != $matchInfo['host_player_str'] && $supportStr != $matchInfo['guest_player_str'])){
            E(Constant_Status::CP_CARD_NATION_ODDS_END);
        }
        $addOddsList = $this->redis->getNationMatchOddsInfo($joinPeriod, $periodIndex, $matchId, $this->uid);
        $allNum = 0;
        $playerSupportInfo = array();
        foreach ($addOddsList as $addSupportStr =>$info){
            $info = json_decode($info, true);
            if(!empty($info['num'])){
                $allNum += $info['num'];
            }
            if($addSupportStr == $supportStr){
                $playerSupportInfo = $info;
            }
        }
        if(empty($config['odds_match_max']) || ($allNum + $supportNum) > $config['odds_match_max']){
            E(Constant_Status::CP_CARD_NATION_ODDS_MAX);
        }
        $exchange = [];
        tt_cost_to_exchange([[$config['odds_cost_type'], 0, $config['odds_match_cost'] * $supportNum]], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        if(empty($playerSupportInfo['num'])){
            $playerSupportInfo = array(
                'num'=>0,
            );
        }
        $playerSupportInfo['num'] += $supportNum;
        $this->redis->setNationMatchOddsInfo($joinPeriod, $periodIndex, $matchId,  $this->uid, $supportStr, $playerSupportInfo);
        $this->redis->addOddsPlayerList($joinPeriod, $periodIndex, $matchInfo['round'], $this->uid, 1);
        $result = array(
            'all'=>$allNum,
            'max_num'=>$config['odds_champion_max'],
            'support_num'=>$supportNum,
            'exchange'=>$exchangeResult,
        );
        return $result;
    }

    /**
     * 获取竞猜奖励
     * @return array
     * @throws Exception
     */
    public function getOddsReward($addLock = 1, $flag = 0){
        if($addLock){
            $this->addLock();
        }
        $result = array();
        $joinList = $this->redis->getServerHisList($this->bigServerId, $this->serverId);
        if(empty($joinList)){
            if($flag){
                return 0;
            }
            return $result;
        }
        $selectNation = array();
        $selectPeriod = $selectPeriodIndex = 0;
        foreach ($joinList as $joinStr){
            list($joinPeriod, $periodIndex) = explode(":", $joinStr);
            $centerNation = $this->redis->getCenterNationInfo($joinPeriod, $periodIndex);
            if(!empty($centerNation['round']) && $centerNation['round'] >= self::NATION_START_ROUND){
                $selectPeriod = $joinPeriod;
                $selectPeriodIndex = $periodIndex;
                $selectNation = $centerNation;
                break;
            }
        }
        if(empty($selectPeriod) || empty($selectPeriodIndex) || empty($selectNation)){
            if($flag){
                return 0;
            }
            return $result;
        }
        $exchange = [];
        $nowTime = tt_time();
        $config = Static_CrossData::getParam(Model_User_Nation::CROSS_SOLID_NATION_PARAMETER, true);
        //猜胜者
        for ($checkRound = self::NATION_START_ROUND ; $checkRound <= $selectNation['round']; $checkRound ++){
            $minScore = $checkRound * 1000 ;
            $maxScore = $checkRound * 1000 + 99;
            $roundMatchList = $this->redis->getCountryMatchList($selectPeriod, $selectPeriodIndex, 0, $minScore, $maxScore);
            foreach ($roundMatchList as $nationMatchId){
                $addOddsList = $this->redis->getNationMatchOddsInfo($selectPeriod, $selectPeriodIndex, $nationMatchId , $this->uid);
                if(empty($addOddsList)){
                    continue;
                }
                foreach ($addOddsList as $addStr =>$addInfo){
                    $addVal = json_decode($addInfo, true);
                    if(empty($addVal['num']) || !empty($addVal['reward_time'])){
                        continue;
                    }
                    $matchLive = $this->redis->getCenterMatchInfo($nationMatchId,
                        array('host_player_str', 'guest_player_str','winner', 'status', 'host_odds', 'guest_odds', 'winner'));
                    //比赛没打完
                    if($matchLive['status'] != Model_User_Season::MATCH_STATUS_3 && empty($matchLive['winner']) || $matchLive['winner'] != $addStr){
                        continue;
                    }
                    $matchOdds = $matchLive['winner'] == $matchLive['host_player_str']?$matchLive['host_odds']:$matchLive['guest_odds'];
                    if(empty($matchOdds)){
                        continue;
                    }
                    if($flag){
                        return 1;
                    }
                    //按倍率返还玩家下注金额(向下取整)
                    $returnNum = intval(strval($config['odds_match_cost'] * $addVal['num'] * $matchOdds));
                    tt_reward_to_exchange([[$config['odds_cost_type'], 0, $returnNum]], $exchange);
                    //保存玩家领奖时间
                    $addVal['reward_time'] = $nowTime;
                    $this->redis->setNationMatchOddsInfo($selectPeriod, $selectPeriodIndex, $nationMatchId,  $this->uid, $addStr, $addVal);
                }
            }
        }
        //猜冠军
        if(!empty($selectNation['champion_id'])){
            $oddsList = $this->redis->getNationChampionOddsList($selectPeriod, $selectPeriodIndex,$this->uid);
            $championPeriod = $this->redis->getPlayerNationByPeriod($selectNation['champion_id'], $selectPeriod, $selectPeriodIndex, array('nation_champion_odds'));
            if(!empty($oddsList[$selectNation['champion_id']]) && empty($oddsList["reward_time"]) && !empty($championPeriod['nation_champion_odds'])){
                if($flag){
                    return 1;
                }
                //按倍率返还玩家下注金额
                $returnChampionNum = intval(strval($config['odds_champion_cost'] * $oddsList[$selectNation['champion_id']] * $championPeriod['nation_champion_odds'] ));
                tt_reward_to_exchange([[$config['odds_cost_type'], 0, $returnChampionNum]], $exchange);
                //更新领奖时间
                $this->redis->addNationChampionOdds($selectPeriod, $selectPeriodIndex, $this->uid, "reward_time", $nowTime);
            }
        }
        if($flag){
            return 0;
        }
        $exchangeResult = array();
        if($exchange){
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        $result = array(
            'exchange'=>$exchangeResult,
        );
        //更新红点
        M("User_Flag")->triggerFlag($this->uid, 'nation');
        return $result;
    }

    /**
     * 参与列表
     * @param $selectType:1=本服 2=本县区 3=公会 4=全服
     * @param int $isLive:是否存活
     * @return array
     */
    public function joinList($selectType, $isLive = 0){
        $result = array(
            'list'=>array(),
        );
        $joinStr = $this->redis->getServerPeriodIndex($this->bigServerId, $this->serverId);
        if(empty($joinStr)){
            return $result;
        }
        list($joinPeriod, $periodIndex) = explode(":", $joinStr);
        $centerNation = $this->redis->getCenterNationInfo($joinPeriod, $periodIndex);
        if(!$centerNation){
            return $result;
        }
        //lingking image = ''
        $currPlayer = Redis('Player')->getPlayerById($this->uid, ['channel']);
        //筛选本服玩家列表
        $strList = $list = $seedList = array();
        if(in_array($selectType, array(1,2,4))){
            $countryList = array(1,2,3,4);
            $selectServerId = $selectType == 1?$this->serverId:0;
            //本县
            $myIdStr = tt_create_rkey(array($this->bigServerId, $this->serverId, $this->uid));
            $myPeriodNation = $this->redis->getPlayerNationByPeriod($myIdStr, $joinPeriod, $periodIndex);
            if($selectType == 2){
                //未参加的玩家没有县区
                if(empty($myPeriodNation['country_id']) ){
                    return $result;
                }
                $countryList = array($myPeriodNation['country_id']);
            }
            if($centerNation['progress'] == self::PROGRESS_COUNTRY){
                foreach($countryList as $countryId){
                    $countryList = $this->redis->getRoundPlayerList($joinPeriod, $periodIndex, $countryId, 1, false);
                    $strList = array_merge($strList, $countryList);
                }
            }else{
                //抽签开始，只展示进入全国大赛的玩家
                $seedList =  $this->redis->getNationSeedPlayerList($joinPeriod, $periodIndex);
                $strList = array_keys($seedList);
            }

            $playerPeriodNationList = $this->redis->getPlayerPeriodNationList($strList, $joinPeriod, $periodIndex, array('score', 'out_round', 'big_server_id', 'server_id', 'ability', 'country_id', 'country_seed', 'grade'));
            $playerList = $this->redis->getCenterPlayerList($strList);
            foreach ($playerPeriodNationList as $idx => $playerNation){
                $subServerId = $playerNation['server_id'];
                //只看本服
                if($selectServerId && $subServerId != $selectServerId){
                    continue;
                }
                //只看存活
                if($isLive && ($playerNation['out_round'] && $playerNation['out_round'] != 19)){
                    continue;
                }

                if($selectType == 2 && $playerNation['country_id'] != $myPeriodNation['country_id']){
                    continue;
                }
                $str = $strList[$idx];
                $playerInfo = $playerList[$idx];
                unset($playerInfo['lineup_ability_7'], $playerInfo['lineup_id_7']);
                //全国种子等级
                $playerInfo['grade'] = !empty($seedList[$str])?$seedList[$str]:0;
                $playerInfo['ability'] = !empty($playerNation['ability'])?$playerNation['ability']:0;
                //县大赛种子排名
                $playerInfo['country_seed'] = !empty($playerNation['country_seed'])?$playerNation['country_seed']:0;
                $playerInfo['out_round'] = !empty($playerNation['out_round'])?$playerNation['out_round']:0;
                $playerInfo['country_id'] = !empty($playerNation['country_id'])?$playerNation['country_id']:0;
                $outRound = $playerInfo['out_round']?$playerInfo['out_round']:99;
                if($selectType == 4){
                    $playerInfo['sort_score'] =  sprintf("%02d", $outRound). sprintf("%04d", $playerInfo['ability']);
                }else{
                    $playerInfo['sort_score'] = sprintf("%04d", $playerInfo['ability']);
                }
                $playerInfo['str'] = $str;
                if($currPlayer['channel'] == 'linking'){
                    $playerInfo['image'] = '';
                }
                $list[] = $playerInfo;
            }
        }else if($selectType == 3){
            //本公会玩家列表
            $societyId = M("User_Society")->getPlayerSocietyId();
            if(empty($societyId)){
                return $result;
            }
            $societyPlayerList = Redis('Society')->getSocietyPlayerList($societyId);
            if(empty($societyPlayerList)) {
                return $result;
            }
            $playerSocietyList = Redis('Society')->getPlayerSocietyInfoMore($societyPlayerList, array('player_id'));
            if (!empty($playerSocietyList)){
                foreach ($playerSocietyList as $playerSocietyRow){
                    $sociatyPlayerStr = tt_create_rkey(array($this->bigServerId, $this->serverId, $playerSocietyRow['player_id']));
                    $playerNation = $this->redis->getPlayerNationByPeriod($sociatyPlayerStr, $joinPeriod, $periodIndex, array('pos_list','out_round'));
                    if(empty($playerNation['pos_list'])){
                        continue;
                    }
                    //只看存活
                    if($isLive && ($playerNation['out_round'] && $playerNation['out_round'] != 19)){
                        continue;
                    }
                    //抽签开始，只展示进入全国大赛的玩家
                    if($centerNation['progress'] > self::PROGRESS_COUNTRY){
                        //未进入全国大赛
                        $level = $this->redis->getPlayerNationSeedLevel($joinPeriod, $periodIndex, $sociatyPlayerStr);
                        if(!$level){
                            continue;
                        }
                    }
                    $playerInfo = $this->getPlayerInfo($sociatyPlayerStr, $joinPeriod, $periodIndex);
                    $playerInfo['sort_score'] =  sprintf("%04d", $playerInfo['ability']);
                    $playerInfo['str'] = $sociatyPlayerStr;
                    $list[] = $playerInfo;
                }
            }
        }
        if($list){
            $list = tt_array_sort($list , 'sort_score' , 'SORT_DESC');
            if($centerNation['progress'] == self::PROGRESS_COUNTRY ||  $selectType != 4){
                $list = array_slice($list, 0,100);
            }
        }
        $result = array(
            'list'=>$list,
        );
        return $result;
    }

    /**
     * 服务器积分榜单
     * @return array
     */
    public function serverScoreRank(){
        $result = array(
            'list'=>array(),
        );
        $joinStr = $this->redis->getServerPeriodIndex($this->bigServerId, $this->serverId);
        if(empty($joinStr)){
            return $result;
        }
        list($joinPeriod, $periodIndex) = explode(":", $joinStr);
        $countryList = array(1,2,3,4);
        $strList = array();
        foreach($countryList as $countryId){
            $countryList = $this->redis->getRoundPlayerList($joinPeriod, $periodIndex, $countryId, 1);
            $strList += $countryList;
        }
        if($strList){
            $strList = array_keys($strList);
        }
        $list = array();
        $playerPeriodNationList = $this->redis->getPlayerPeriodNationList($strList,$joinPeriod, $periodIndex, array('score', 'out_round', 'big_server_id', 'server_id'));
        foreach ($playerPeriodNationList as $idx => $playerPeriodNation){
            if (empty($playerPeriodNation['server_id'])){
                continue;
            }
            if(!isset($list[$playerPeriodNation['server_id']])){
                $list[$playerPeriodNation['server_id']] = array(
                    'live'=>0,
                    'score'=>0,
                    'num'=>0,
                    'server_id'=>$playerPeriodNation['server_id'],
                    'big_server_id'=>$playerPeriodNation['big_server_id'],
                );
            }
            $list[$playerPeriodNation['server_id']]['num'] ++;
            $list[$playerPeriodNation['server_id']]['score'] += (int)$playerPeriodNation['score'];
            if(empty($playerPeriodNation['out_round']) || $playerPeriodNation['out_round'] == 19){
                $list[$playerPeriodNation['server_id']]['live'] ++;
            }
        }
        if($list){
            //积分相同的情况下 按照剩余人数降序排序
            foreach ($list as $serverId=>&$serverInfo){
                $serverInfo['sort_score'] = sprintf("%010d", $serverInfo['score']). sprintf("%04d", $serverInfo['live']);
            }
            $list = tt_array_sort($list , 'sort_score' , 'SORT_DESC');
        }
        $result = array(
            'list'=>$list
        );
        return $result;
    }

    /**
     * 获取玩家最近一场未结束的比赛
     * @param $playerIdStr
     * @return array|mixed
     */
    public function getPlayerNextMatch($playerIdStr){
        $result = array();
        $joinStr = $this->redis->getServerPeriodIndex($this->bigServerId, $this->serverId);
        if(empty($joinStr)){
            return $result;
        }
        list($joinPeriod, $periodIndex) = explode(":", $joinStr);
        $centerNation = $this->redis->getCenterNationInfo($joinPeriod, $periodIndex);
        if(!$centerNation || !empty($centerNation['end_time']) || $centerNation['progress'] == self::PROGRESS_DRAW){
            return $result;
        }
        $playerPeriodNation = $this->redis->getPlayerNationByPeriod($playerIdStr, $joinPeriod, $periodIndex);
        if(empty($playerPeriodNation['pos_list']) || !empty($playerPeriodNation['out_round'])){
            return $result;
        }
        $area = 1;
        $checkRound = $centerNation['round'];
        $playerCountryId = $playerPeriodNation['country_id'];
        //县大赛要分区
        if($checkRound < self::NATION_START_ROUND){
            if(isset($playerPeriodNation['pos_list'][$checkRound])){
                $position = $playerPeriodNation['pos_list'][$checkRound] + 1;
                $area = ceil($position  / self::AREA_PLAYER_NUM);
            }
            $rowList = $this->getRoundMatchMatchList($joinPeriod, $periodIndex , $checkRound , $playerCountryId , $area, $area , $playerIdStr);
        }else{
            $playerCountryId = 0;
            $rowList = $this->getRoundMatchMatchList($joinPeriod, $periodIndex , $checkRound , $playerCountryId , 0, 99 , $playerIdStr);
        }
        if(empty($rowList)){
            return $result;
        }
        $matchInfo = current($rowList);
        //比赛已结束
        if($matchInfo['status'] > Model_User_Season::MATCH_STATUS_2){
            return $result;
        }
        $matchInfo['player_area'] = $area;
        unset($matchInfo['host_player_str'], $matchInfo['guest_player_str']);
        $result = $matchInfo;
        return $result;
    }

    /**
     * 获取服务器最近未结束的3场推荐比赛（战力倒序）
     * @param $bigServerId
     * @param $subServerId
     * @return array|mixed
     */
    public function getServerNextMatch($bigServerId, $subServerId){
        $result = $matchList = array();
        $joinStr = $this->redis->getServerPeriodIndex($bigServerId, $subServerId);
        if(empty($joinStr)){
            return $result;
        }
        list($joinPeriod, $periodIndex) = explode(":", $joinStr);
        $centerNation = $this->redis->getCenterNationInfo($joinPeriod, $periodIndex);
        if(!$centerNation || !empty($centerNation['end_time']) || $centerNation['progress'] == self::PROGRESS_DRAW){
            return $result;
        }
        $checkRound = $centerNation['round'];
        //县大赛要分区
        $roundMatchList = $roundPlayerList = array();
        if($checkRound < self::NATION_START_ROUND){
            $minScore = $checkRound * 1000 + 1;
            $maxScore = $checkRound * 1000 + 128;
            foreach (array(1,2,3,4) as $countryId){
                $countryPlayerList =  $this->redis->getRoundPlayerList($joinPeriod, $periodIndex, $countryId, $checkRound,false);
                $countryMatchList = $this->redis->getCountryMatchList($joinPeriod, $periodIndex, $countryId, $minScore, $maxScore, false);
                $roundPlayerList = array_merge($roundPlayerList, $countryPlayerList);
                $roundMatchList = array_merge($roundMatchList, $countryMatchList);
            }
        }else{
            $playerCountryId = 0;
            $minScore = $checkRound * 1000 + 0;
            $maxScore = $checkRound * 1000 + 99;
            $roundMatchList = $this->redis->getCountryMatchList($joinPeriod, $periodIndex, $playerCountryId, $minScore, $maxScore, false);
            $roundPlayerList = $this->redis->getRoundPlayerList($joinPeriod, $periodIndex, $playerCountryId, $checkRound,false);
        }
        $playerNationList = $this->redis->getPlayerPeriodNationList($roundPlayerList ,$joinPeriod, $periodIndex, array('ability'));
        $playerInfoNationList = array();
        foreach ($playerNationList as $pindex=>$playerNation){
            $playerInfoNationList[$roundPlayerList[$pindex]] = $playerNation['ability'];
        }
        $matches = $this->redis->getCenterMatchList($roundMatchList, ['status', 'report_id', 'host_player_str', 'guest_player_str']);
        $matchAbilityList = array();
        foreach ($matches as $idx => $matchInfo) {
            //过滤已完赛的比赛
            if($matchInfo['status'] > Model_User_Season::MATCH_STATUS_2){
                continue;
            }
            list($hostBserverId, $hostSServerId, $hostUid) = explode(":", $matchInfo['host_player_str']);
            list($guestBserverId, $guestSServerId, $guestUid) = explode(":", $matchInfo['guest_player_str']);
            if($hostSServerId != $subServerId && $guestSServerId != $subServerId){
                continue;
            }
            $matchId = $roundMatchList[$idx];
            $matchAbilityList[$matchId] = $playerInfoNationList[$matchInfo['host_player_str']] + $playerInfoNationList[$matchInfo['guest_player_str']];
        }
        if($matchAbilityList){
            arsort($matchAbilityList);
            $sortList = array_slice($matchAbilityList,0, 3, true);
            $sortList = array_keys($sortList);
            $matchList = $this->buildMatchList($joinPeriod, $periodIndex, $sortList, $checkRound, "", 0 , "ability");
        }
        $result = array(
            'list'=>$matchList
        );
        return $result;
    }



    /**
     * 更新全国大赛红点
     * @return array
     * @throws Exception
     */
    public function queueUpdateFlag(){
        $nowTime = tt_time();
        $joinStr = $this->redis->getServerPeriodIndex($this->bigServerId, $this->serverId);
        if(empty($joinStr)){
            return 0;
        }
        list($joinPeriod, $periodIndex) = explode(":", $joinStr);
        $centerNation = $this->redis->getCenterNationInfo($joinPeriod, $periodIndex);
        if(empty($centerNation['create_time'])){
            return 0;
        }
        $lastCheckTime = Redis("Player")->getPlayerCheckTime($this->uid, 'nation');
        $playerFlagInfo = M('User_Flag')->getPlayerFlag($this->uid, ['nation']);
        if(empty($playerFlagInfo['nation'])){
            $playerFlagInfo['nation'] = 0;
        }
        $result = 0;
        $playerIdStr = tt_create_rkey(array($this->bigServerId, $this->serverId, $this->uid));
        $playerPeriodNation = $this->redis->getPlayerNationByPeriod($playerIdStr, $joinPeriod, $periodIndex);
        //生涯奖励红点
        $careerFlag = $this->careerList(1);
        if($careerFlag){
            $result = 4;
        }else{
            //新一期全国大赛生成： 更新红点
            if($lastCheckTime < $centerNation['create_time']){
                $result = 1;
            }else{
                //已领奖 未看战报
                if(!empty($playerPeriodNation['country_reward_time']) && empty($playerPeriodNation['country_report_time'])){
                    $result = 2;
                }
                if(!$result && !empty($playerPeriodNation['out_round']) && $playerPeriodNation['out_round'] >= self::NATION_START_ROUND && !empty($playerPeriodNation['nation_reward_time']) && empty($playerPeriodNation['nation_report_time'])){
                    $result = 3;
                }
            }
        }
        if(empty($result)){
            $result = $this->getOddsReward(0, 1);
            $result = !empty($result) ?1:0;
        }
        //待抽签红点
        $drawEndTime = strtotime($joinPeriod) + self::DRAW_END_SECONDS;
        if($centerNation['progress'] == self::PROGRESS_DRAW && empty($playerPeriodNation['draw_position']) && !empty($playerPeriodNation['country_out_round']) && $playerPeriodNation['country_out_round'] >= 7 && $nowTime < $drawEndTime){
            $level = $this->redis->getPlayerNationSeedLevel($joinPeriod, $periodIndex, $playerIdStr);
            if($level){
                $result += 100;
            }
        }
        //更新红点
        M('User_Flag')->setPlayerFlag(['nation' => $result]);
        Redis()->commitMulti();
        return array(
            'nation' => $result,
        );
    }

    /**
     * 连带奖励
     * @return array
     * @throws Exception
     */
    public function relatedRewardList(){
        $list = array();
        $rewardList = Static_CrossData::getNationRelatedRewardList();
        foreach ($rewardList as $type => $row){
            $message = Static_Data::getMessageById($row['message_id']);
            if(empty($message['reward_detail_id'])){
                continue;
            }
            $rewardDetail = Static_Data::getRewardDetailInfo($message['reward_detail_id']);
            $rewardInfo = tt_get_view_rewards($rewardDetail['awards']);
            $list[] = array(
                'type'=>$row['type'],
                'title'=>$row['title'],
                'reward_info'=>$rewardInfo,
            );
        }
        $result = array(
            'list'=>$list
        );
        return $result;
    }

    /**
     * 检查发放连带奖励邮件
     */
    public function sendNationRelatedRewards() {
        $rewardList = Static_CrossData::getNationRelatedRewardList();
        if(empty($rewardList)){
            return false;
        }
        $joinList = $this->redis->getServerHisList($this->bigServerId, $this->serverId);
        if(empty($joinList)){
            return false;
        }
        $selectNation = array();
        $selectPeriod = $selectPeriodIndex = 0;
        foreach ($joinList as $joinStr){
            list($joinPeriod, $periodIndex) = explode(":", $joinStr);
            $centerNation = $this->redis->getCenterNationInfo($joinPeriod, $periodIndex);
            if(!empty($centerNation['champion_id'])){
                $selectPeriod = $joinPeriod;
                $selectPeriodIndex = $periodIndex;
                $selectNation = $centerNation;
                break;
            }
        }
        if(empty($selectPeriod) || empty($selectPeriodIndex) || empty($selectNation)){
            return false;
        }
        $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, ['nation_related_period']);
        if(!empty($playerExtra['nation_related_period']) && $playerExtra['nation_related_period'] >= $selectPeriod){
            return false;
        }

        //加锁
        $lockKey = tt_create_rkey(['nation_related_message_send', $this->uid, $selectPeriod]);
        $lockResult = $this->addLock($lockKey, 86400 * 7, false);
        if(!$lockResult){
            return false;
        }
        $result = array();
        $serverScoreList = !empty($selectNation['server_score_list'])?json_decode($selectNation['server_score_list'], true):array();
        //1=所在服务器总积分第一 2=所在服玩家获得全国冠军 3=同县玩家获得全国冠军 4=同公会玩家获得全国冠军夺冠时所在公会+本周一之前加入
        if(!empty($serverScoreList[0]['server_id']) && $serverScoreList[0]['server_id'] == $this->serverId &&
            $serverScoreList[0]['big_server_id'] == $this->bigServerId && !empty($rewardList[1]['message_id'])){
            $type1Message = Static_Data::getMessageById($rewardList[1]['message_id']);
            M('User_Message')->createPlayerMessage($type1Message);
            $result[1] = $rewardList[1]['message_id'];
        }

        //2=所在服玩家获得全国冠军
        list($championBigSid, $championServerId, $championUid) = explode(":", $centerNation['champion_id']);
        $championServerPlayer =  Redis("Player")->getPlayerById($championUid, array('player_name'));
        $championPlayer = json_decode($centerNation['champion_player'], true);
        if($championBigSid ==  $this->bigServerId && $championServerId == $this->serverId && !empty($rewardList[2])){
            $type2Message = Static_Data::getMessageById($rewardList[2]['message_id']);
            M('User_Message')->createPlayerMessage($type2Message, array($championServerPlayer['player_name']));
            $result[2] = $rewardList[2]['message_id'];
        }

        $championPeriodNation = $this->redis->getPlayerNationByPeriod($centerNation['champion_id'], $joinPeriod, $periodIndex, array('country_id'));
        //3=同县玩家获得全国冠军
        $playerIdStr = tt_create_rkey(array($this->bigServerId, $this->serverId, $this->uid));
        $playerPeriodNation = $this->redis->getPlayerNationByPeriod($playerIdStr, $joinPeriod, $periodIndex, array('country_id'));
        if(!empty($playerPeriodNation['country_id']) && $championPeriodNation['country_id'] == $playerPeriodNation['country_id']){
            $type3Message = Static_Data::getMessageById($rewardList[3]['message_id']);
            if($championBigSid ==  $this->bigServerId){
                $championPlayerName = $championServerPlayer['player_name'];
            }else{
                $championCenter = $this->redis->getCenterPlayerInfo($centerNation['champion_id']);
                $championPlayerName = $championCenter['player_name'];
            }
            M('User_Message')->createPlayerMessage($type3Message, array($championPlayerName));
            $result[3] = $rewardList[3]['message_id'];
        }

        //4=同公会玩家获得全国冠军夺冠时所在公会+本周一之前加入
        if(!empty($championPlayer['society_id']) && $championBigSid ==  $this->bigServerId && $championServerId == $this->serverId){
            $playerSocietyMasterInfo = Redis('Society')->getPlayerSocietyMasterInfo($this->uid);
            if(!empty($playerSocietyMasterInfo['player_society_id'])){
                $playerSocietyInfo = Redis('Society')->getPlayerSocietyInfo($playerSocietyMasterInfo['player_society_id'], array('state', 'society_id', 'create_time'));
                if($playerSocietyInfo['state'] && $playerSocietyInfo['state'] == Model_User_Society::STATE_NORMAL && $playerSocietyInfo['society_id'] == $championPlayer['society_id'] && $playerSocietyInfo['create_time'] < strtotime($selectPeriod)){
                    $type4Message = Static_Data::getMessageById($rewardList[4]['message_id']);
                    M('User_Message')->createPlayerMessage($type4Message, array($championServerPlayer['player_name']));
                    $result[4] = $rewardList[4]['message_id'];
                }
            }
        }
        //保存玩家最后领奖期数
        Redis('PlayerExtra')->savePlayerExtra($this->uid, array('nation_related_period'=>$selectPeriod), $this->playerExpireTime);
        return $result;
    }

    /**
     * 获取跨服玩家名片信息
     * @param $checkBigServerId
     * @param $checkSubServerId
     * @param $userCode
     * @return mixed
     * @throws Exception
     */
    public function getCenterPlayerNameCard($checkBigServerId, $userCode, $lineupType = Model_User_Lineup::LINEUP_TYPE_NATION){
        //本服玩家
        if($checkBigServerId == $this->bigServerId){
            $result = M('User_Friends')->getPlayerNameCard($userCode, $lineupType);
        }else{
            $url = C('CENTER_CONFIG.url')."/Player/getCenterPlayerNameCard";
            $data = array(
                'big_server_id'=>$checkBigServerId,
                'user_code'=>$userCode,
                'game_id'=>C('CENTER_CONFIG.game_id'),
                'time'=>tt_time(),
                'lineup_type'=>$lineupType,
            );
            $data['sign'] = tt_get_api_sign($data['game_id'], C('CENTER_CONFIG.app_key'), $data['time']);
            $getRes = tt_send_post($url, $data);
            $getRes = json_decode($getRes, true);
            if(empty($getRes['result'])){
                E(Constant_Status::CP_CARD_NATION_PLAYER_EMPTY);
            }
            $result = $getRes['result'];
        }
        return $result;
    }

    /**
     * 获取跨服玩家阵容信息
     * @param $checkBigServerId
     * @param $checkSubServerId
     * @param $userCode
     * @return mixed
     * @throws Exception
     */
    public function getCenterLineupInfo($checkBigServerId, $lineupId){
        //本服玩家
        if($checkBigServerId == $this->bigServerId){
            $result = M('User_Lineup')->getOtherLineupInfo($lineupId);
        }else{
            $url = C('CENTER_CONFIG.url')."/Player/getCenterLineupInfo";
            $data = array(
                'big_server_id'=>$checkBigServerId,
                'lineup_id'=>$lineupId,
                'game_id'=>C('CENTER_CONFIG.game_id'),
                'time'=>tt_time(),
            );
            $data['sign'] = tt_get_api_sign($data['game_id'], C('CENTER_CONFIG.app_key'), $data['time']);
            $getRes = tt_send_post($url, $data);
            $getRes = json_decode($getRes, true);
            if(empty($getRes['result'])){
                E(Constant_Status::CP_CARD_NATION_PLAYER_EMPTY);
            }
            $result = $getRes['result'];
        }
        return $result;
    }

    /**
     * @desc 根据阵容类型获取跨服玩家阵容信息
     * @param $checkBigServerId
     * @param $playerId
     * @param $lineupType
     * @param $subtype
     * @return mixed
     * @throws Exception
     */
    public function getCenterLineupInfoByType($checkBigServerId, $playerId, $lineupType, $subtype){
        //本服玩家
        if($checkBigServerId == $this->bigServerId){
            $result = M('User_Lineup')->getOtherLineupInfoByType($playerId, $lineupType, $subtype);
        }else{
            $url = C('CENTER_CONFIG.url')."/Player/getCenterLineupInfoByType";
            $data = array(
                'big_server_id' => $checkBigServerId,
                'player_id'     => $playerId,
                'lineup_type'   => $lineupType,
                'subtype'       => $subtype,
                'game_id'       => C('CENTER_CONFIG.game_id'),
                'time'          => tt_time(),
            );
            $data['sign'] = tt_get_api_sign($data['game_id'], C('CENTER_CONFIG.app_key'), $data['time']);
            $getRes = tt_send_post($url, $data);
            $getRes = json_decode($getRes, true);
            if(empty($getRes['result'])){
                E(Constant_Status::CP_CARD_NATION_PLAYER_EMPTY);
            }
            $result = $getRes['result'];
        }
        return $result;
    }

    /**
     * 生涯奖励列表
     * @return array
     * @throws Exception
     */
    public function careerList($flag = 0){
        $list = array();
        $typeList = Static_CrossData::getNationCareerTypeList();
        foreach ($typeList as $type =>$subList){
            foreach ($subList as $subType){
                $playerCareer = $this->redis->getNationCareer($this->uid, $type, $subType);
                if(empty($playerCareer['num'])){
                    $playerCareer['num'] = 0;
                }
                $playerCareer['reward_list'] = !empty($playerCareer['reward_list'])?json_decode($playerCareer['reward_list'], true):array();
                $rowList = Static_CrossData::getNationCareerList($type,  $subType);
                foreach ($rowList as $row){
                    if(empty($playerCareer['reward_list'][$row['num']])){
                        if($flag && $playerCareer['num'] >= $row['num']){
                            return 1;
                        }
                        $reward = Static_Data::getRewardDetailInfo($row['reward_detail_id']);
                        $list[] = array(
                            'id' =>$row['id'],
                            'type'=>$row['type'],
                            'sub_type'=>$row['sub_type'],
                            'num'=>$row['num'],
                            'title'=>$row['title'],
                            'reward_list'=>tt_get_view_rewards($reward['awards']),
                            'player_num'=>$playerCareer['num'],
                        );
                        break;
                    }
                }
            }
        }
        if($flag){
            return 0;
        }
        $result = array(
            'list'=>$list,
        );
        return $result;
    }

    /**
     * 领取生涯奖励
     * @param $id
     * @return array
     * @throws Exception
     */
    public function rewardCareer($id){
        $this->addLock();
        $staticCareer = Static_CrossData::getNationCareer($id);
        if(empty($staticCareer['state'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $playerCareer = $this->redis->getNationCareer($this->uid, $staticCareer['type'], $staticCareer['sub_type']);
        if(empty($playerCareer['num']) || $playerCareer['num'] < $staticCareer['num']){
            E(Constant_Status::CP_CARD_NATION_CAREER_SHORT);
        }
        $playerCareer['reward_list'] = !empty($playerCareer['reward_list'])?json_decode($playerCareer['reward_list'], true):array();
        if(!empty($playerCareer['reward_list'][$staticCareer['num']])){
            E(Constant_Status::CP_CARD_NATION_CAREER_RECEIVE);
        }
        $exchange = array();
        $staticRewardDetail = Static_Data::getRewardDetailInfo($staticCareer['reward_detail_id']);
        tt_reward_to_exchange($staticRewardDetail['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        $playerCareer['reward_list'][$staticCareer['num']] = $playerCareer['num'];
        $this->redis->setNationCareer($this->uid, $staticCareer['type'], $staticCareer['sub_type'], array('reward_list'=>json_encode($playerCareer['reward_list'])), $this->playerExpireTime);
        $result = array(
            'exchange' => $exchangeResult,
        );
        //更新红点
        M("User_Flag")->triggerFlag($this->uid, 'nation');
        return $result;
    }

    /**
     * 一键领取生涯奖励
     */
    public function oneKeyReceiveCareerReward(){
        $this->addLock();
        $exchange = array();
        $typeList = Static_CrossData::getNationCareerTypeList();
        foreach ($typeList as $type =>$subList) {
            foreach ($subList as $subType) {
                $playerCareer = $this->redis->getNationCareer($this->uid, $type, $subType);
                if (empty($playerCareer['num'])) {
                    $playerCareer['num'] = 0;
                }
                $hasReward = 0;
                $playerCareer['reward_list'] = !empty($playerCareer['reward_list'])?json_decode($playerCareer['reward_list'], true):array();
                $rowList = Static_CrossData::getNationCareerList($type,  $subType);
                foreach ($rowList as $row){
                    if($playerCareer['num'] < $row['num']){
                        continue;
                    }
                    if(!empty($playerCareer['reward_list'][$row['num']])){
                        continue;
                    }
                    $staticRewardDetail = Static_Data::getRewardDetailInfo($row['reward_detail_id']);
                    tt_reward_to_exchange($staticRewardDetail['awards'], $exchange);
                    $playerCareer['reward_list'][$row['num']] = $playerCareer['num'];
                    $hasReward ++;
                }
                if($hasReward){
                    $this->redis->setNationCareer($this->uid, $type, $subType, array('reward_list'=>json_encode($playerCareer['reward_list'])), $this->playerExpireTime);
                }
            }
        }
        if(empty($exchange)){
            E(Constant_Status::CP_CARD_NATION_CAREER_RECEIVE_ALL);
        }
        $exchangeResult = M('User_Player')->exchange($exchange);
        $result = array(
            'exchange' => $exchangeResult,
        );
        //更新红点
        M("User_Flag")->triggerFlag($this->uid, 'nation');
        return $result;
    }

    /**
     * 获取单轮本大区服玩家id
     * @param $joinPeriod
     * @param $periodIndex
     * @param $round
     * @return array
     */
    public function getRoundServerPlayerIds($joinPeriod, $periodIndex, $round){
        if($round < self::NATION_START_ROUND){
            $countryList = array(1,2,3,4);
        }else{
            $countryList = array(0);
        }
        $playerList = array();
        foreach($countryList as $countryId){
            $countryPlayerList = $this->redis->getRoundPlayerList($joinPeriod, $periodIndex, $countryId, $round, false);
            foreach ($countryPlayerList as $playerStr){
                list($bigServerId, $subServerId, $serverPlayerId) = explode(":", $playerStr);
                if($bigServerId == $this->bigServerId){
                    $playerList[] = $serverPlayerId;
                }
            }
        }
        return $playerList;
    }

    /**
     * 玩家生涯数据++
     * @param $subServerId
     * @param $playerId
     * @param $type
     * @param $subType
     * @return int
     * @throws Exception
     */
    public function addNationCareerNum($period, $periodIndex, $playerIds, $type, $subType, $addFlag = 1){
        $isAdd = 0;
        $typeList = Static_CrossData::getNationCareerTypeList();
        if($type < 3){
            $lockKey = tt_create_rkey(array("ADD_NATION_CAREER_TYPE_LOCK", $period, $periodIndex, $type, $subType));
            $lockRes = $this->addLock($lockKey,  86400 * 7, false);
            if(!$lockRes){
                return $isAdd;
            }
            //淘汰轮数（等于关系）
            if(!empty($typeList[$type][$subType])){
                if(empty($playerIds)){
                   $playerIds = $this->getRoundServerPlayerIds($period, $periodIndex, $subType);
                }
                foreach ($playerIds as $playerId){
                    $player = Redis("Player")->getPlayerById($playerId, array('expire_time'));
                    $this->redis->addPlayerNationCareerNum($playerId, $type, $subType, $player['expire_time']);
                    //更新红点
                    if($addFlag){
                        M("User_Flag")->triggerFlag($playerId, 'nation');
                    }
                }
                $isAdd = 1;
            }
        }else if($type ==3){
            //抽签等级(包含关系) 1=AAA 2=A  3=B 4=C
            if(!empty($typeList[$type])){
                foreach ($typeList[$type] as $rowSubType){
                    if($subType <= $rowSubType){
                        foreach ($playerIds as $playerId){
                            $player = Redis("Player")->getPlayerById($playerId, array('expire_time'));
                            $this->redis->addPlayerNationCareerNum($playerId, $type, $rowSubType, $player['expire_time']);
                        }
                        $isAdd = 1;
                    }
                }
            }
            //抽签更新红点
            if($playerIds){
                foreach ($playerIds as $pid){
                    M("User_Flag")->triggerFlag($pid, 'nation');
                }
            }
        }
        return $isAdd;
    }

    /**
     * 获取战斗玩家详情
     * @param $playerId
     * @return mixed
     */
    public function getMatchPlayerInfo($playerId, $lineupType = Model_User_Lineup::LINEUP_TYPE_NATION, $lineupSubType = Model_User_Lineup::LINEUP_SUBTYPE_COMMON){
        $playerIds = array($playerId);
        $playerInfos = M("User_Season")->showPlayerInfoList($playerIds, $lineupType, $lineupSubType);
        $playerInfo = $playerInfos[0];
        $showLineupInfo = M('User_Lineup')->showLineupInfo($playerInfo['lineup_id'], [
            'ability' => $playerInfo['ability'],
            'giant_moment_card_id' => $playerInfo['giant_moment_card_id'],
            'giant_moment_card_skin_id' => $playerInfo['giant_moment_card_skin_id'],
            'giant_moment_card_skin_time' => $playerInfo['giant_moment_card_skin_time'],
        ]);
        $playerInfo['lineup_cards'] = $showLineupInfo['lineup_cards'];
        $playerInfo['coach'] = M('User_CoachLineup')->getFightCoach($playerInfo['lineup_id']);
        $lineupInfo = Redis("Lineup")->getLineupInfo($playerInfo['lineup_id'], array('offense_tactic','defense_tactic'));
        $playerInfo['tactics'] = array(
            Model_User_Season::DATA_STATIC_TYPE2 =>$lineupInfo['offense_tactic'],
            Model_User_Season::DATA_STATIC_TYPE3 =>$lineupInfo['defense_tactic'],
        );
        return $playerInfo;
    }

    /**
     * 获取玩家全国大赛比赛信息
     * @param $userCode
     * @return mixed
     * @throws Exception
     */
    public function getNationMatchPlayer($userCode, $lineupType, $lineupSubType){
        $otherPlayerId = Redis('Player')->getPlayerIdByCode($userCode);
        if (empty($otherPlayerId)) {
            E(Constant_Status::PLATFORM_PLAYER_NOT_EXISTS);
        }
        $result = $this->getMatchPlayerInfo($otherPlayerId, $lineupType, $lineupSubType);
        return $result;
    }


    /**
     * 比赛数据对比(战前比赛详情)
     * @param $centerMatchId
     * @return array
     * @throws Exception
     */
    public function matchDiff($centerMatchId) {
        $matchInfo = $this->redis->getCenterMatchInfo($centerMatchId,
            array('round','start_time','host_player_str', 'guest_player_str', 'period', 'period_index', 'host_score', 'guest_score',
                'winner', 'status', 'id','is_fight','report_id', 'host_odds', 'guest_odds'));
        if (!$matchInfo['host_player_str'] || !$matchInfo['guest_player_str'] || !$matchInfo['status']) {
            E(Constant_Status::PARAM_ERROR);
        }
        $showTeamInfoList = array();
        foreach (array('host'=>$matchInfo['host_player_str'], 'guest'=>$matchInfo['guest_player_str']) as $side=>$playerStr){
            list($checkBigServerId , $subServerId, $playerId) = explode(":", $playerStr);
            if($checkBigServerId == $this->bigServerId){
                $showTeamInfoList[$side] = $this->getMatchPlayerInfo($playerId);
            }else{
                $centerPlayerInfo = $this->redis->getCenterPlayerInfo($playerStr);
                if(empty($centerPlayerInfo['user_code'])){
                    E(Constant_Status::PARAM_ERROR);
                }
                $url = C('CENTER_CONFIG.url')."/Player/getNationMatchPlayer";
                $data = array(
                    'big_server_id'=>$checkBigServerId,
                    'user_code'=>$centerPlayerInfo['user_code'],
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
            'fight_type' => Model_User_Fight::FIGHT_TYPE_CENTER_NATION,
            'fight_stage' => $matchInfo['round'],
            'start_time' => $matchInfo['start_time'],
            'host' => $showTeamInfoList["host"],
            'guest' => $showTeamInfoList["guest"],
            'is_cross' => 1,
        );
        return $result;
    }

    /**
     * 通知玩家待抽签红点++
     * @param $joinPeriod
     * @param $periodIndex
     * @return array
     */
    public function addDraw($joinPeriod, $periodIndex){
        $seedList = $this->redis->getNationSeedPlayerList($joinPeriod, $periodIndex);
        $list = array();
        if($seedList){
            foreach ($seedList as $seedUidStr => $seedLevel){
                list($bigServerId, $subServerId, $serverPlayerId) = explode(":", $seedUidStr);
                if($this->bigServerId == $bigServerId){
                    M("User_Flag")->triggerFlag($serverPlayerId, 'nation');
                    $list[] = $serverPlayerId;
                }
            }
        }
        $result = array(
            'list'=>$list,
        );
        return $result;
    }
}
