<?php
/*
 * 巅峰竞技场
 */
class Model_User_PinnacleSports extends Model_User_Base {

    private $redis;
    private $batchNo;
    private $defaultTypeId;
    private $rankRevenue;
    const PERIOD_EXPIRE_SECONDS = 86400 * 15;
    const TYPE1V1 = 1;//普通1v1
    const TYPE1V1_SP = 2;//特定条件1v1
    const TYPE3V3 = 3;
    const FIGHT_PLAYER_LIMIT = 5;//刷新对手数量
    const PINNACLE_TASK_TYPE =[//任务奖励类型 1参与奖励 2胜利奖励 (循环)   3连胜奖励 4积分奖励 5胜利奖励 (总次数)
        1=>1,2=>2,3=>3,4=>4,5=>5
    ];

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('PinnacleSports');
        $this->batchNo = tt_monday_date_format();//周
        $this->dayBatch = date('Ymd');//日
        $this->defaultTypeId = 1;
        $this->rankRevenue = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_PINNACLES_SPORTS, true)['rank_revenue_time'];
    }

    /*
     * 是否在有效期内
     */
    private function checkIsOpen($typeRow){
        $now = tt_time();
        if($typeRow['type'] == self::TYPE1V1_SP){//时间戳
            if($now < $typeRow['start_time'] || $now > $typeRow['end_time']){
                E(Constant_Status::PINNACLE_SPORTS_NOT_OPEN);
            }
        }else{//小时
            $h = (int)date('H');
            if($h < $typeRow['start_time'] || $h > $typeRow['end_time']){
                E(Constant_Status::PINNACLE_SPORTS_NOT_OPEN);
            }
        }
    }

    //主页
    public function index(){
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_PINNACLE_SPORTS)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $now = tt_time();
        //获取类型列表
        $list = [];
        $typeIds = Static_Data::getPinnacleSportsTypeList();
        foreach ($typeIds as $typeId){
            $typeRow = Static_Data::getPinnacleSportsTypeInfo($typeId);
            if(empty($typeRow['state'])){
                continue;
            }
            if($typeRow['type'] == self::TYPE1V1_SP){//时间戳
                if($now > $typeRow['end_time']){//已过期
                    continue;
                }
            }
            $typeRow['is_open'] = 0;//状态是否开启
            if(!empty($typeRow['functions_id'])) {
                $functionRow = Static_Data::getFunctionRow($typeRow['functions_id']);
                if (M('User_Function')->isOpen($functionRow['identify'])) {
                    $typeRow['is_open'] = 1;
                }
            }

            $flag = 0;
            if($typeRow['is_open']){
                $sportRed = $this->queuePinnacleSportsRed($typeId,0,0);
                $flag = $sportRed['pinnacle_sports'];
                if($typeRow['type'] == 2){//按时间
                    if(!($typeRow['start_time'] < $now && $typeRow['end_time'] > $now)){
                        $flag = 0;
                    }
                }
            }

            $typeRow['flag'] = $flag;
            //获取排行榜第一名玩家信息和我的排行信息
            $typeRow['rank_player_info'] = $this->pointsRankList($typeId, 1);
            $list['type_list'][] = $typeRow;
        }
        //通行证红点
        $list['passport_flag'] = (int)M('User_PassportCommon')->getRed(Model_User_PassportCommon::TYPE_PASSPORT);
        //需要创建普通类型阵容
        $playerPinnacleLineupInfo = $this->redis->getPlayerPinnacleSportsLineupInfo($this->uid, $this->defaultTypeId, ['lineup1_id', 'lineup2_id', 'lineup3_id']);
        if(empty($playerPinnacleLineupInfo['lineup1_id'])){
            $typeRow = $this->getTypeRow($this->defaultTypeId, false);
            $lineupId = M('User_Lineup')->getLineupIdByType($this->uid, $typeRow['lineup_type'], 0);
            if(!empty($lineupId)){
                $this->redis->savePlayerPinnacleSportsLineupInfo($this->uid, $this->defaultTypeId, ['lineup1_id'=>$lineupId, 'create_time'=>$now], $this->playerExpireTime);
            }
        }
        //巅峰竞技场释放阵容
        M('User_PinnacleSports')->pinnacleSportsRelease();
        return $list;
    }

    /*
     * 类型详情
     */
    public function typeDetail($typeId){
        $typeRow = $this->getTypeRow($typeId, false);

        $now = tt_time();
        $result = [];
        $playerInfo = Redis('Player')->getPlayerById($this->uid, ['vip']);
        //配置信息
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_PINNACLES_SPORTS, true);
        unset($config['score'], $config['other_ranks'], $config['point_floors']);
        $config['open_time'] = $typeRow['start_time'].'-'.$typeRow['end_time'];
        //剩余挑战次数
        list($freeNum, $fightNum, $allNum) = $this->getFreeNum();
        $config['free_num'] = $freeNum;
        $config['fight_num'] = $fightNum;
        $config['all_num'] = $allNum;
        $config['intro'] = $typeRow['intro'];
        $result['config'] = $config;


        //获取榜单前三名玩家信息
        $result['player_rank_list'] = $this->pointsRankList($typeId, 3)['list'];

        //获取刷新的对手信息
        $flushPlayerList = [];
        //获取阵容是否完整，阵容完整才能获取刷新对手
        $lineupIsFull = 1;
        $playerPinnacleLineupInfo = $this->redis->getPlayerPinnacleSportsLineupInfo($this->uid, $typeId, ['lineup1_id', 'lineup2_id', 'lineup3_id']);
        try {
            if($typeRow['lineup_type'] == Model_User_Lineup::LINEUP_TYPE_PINNACLE_SPORTS_3V3){
                for($i=1; $i<=3; $i++){
                    M('User_Lineup')->checkLineupForId((int)$playerPinnacleLineupInfo['lineup'.$i.'_id']);
                }
            }else{
                M('User_Lineup')->checkLineupForId((int)$playerPinnacleLineupInfo['lineup1_id']);
            }
        }catch (Exception $e){
            if(!empty($e)){//阵容不完整
                $lineupIsFull = 0;
            }
        }

        //刷新对手
        $playerPinnacleBatchInfo = ['win'=>0, 'lose'=>0, 'points'=>0];
        if(!empty($lineupIsFull)){
            $playerPinnacleBatchInfo = $this->redis->getPlayerPinnacleSportsBatchInfo($this->uid, $typeId, $this->dayBatch, ['times', 'win', 'lose', 'points']);
            /*$field = ['flush_time'];
            for($i=1; $i<=5; $i++){
                array_push($field, 'other_player_id'.$i, 'other_npc_id'.$i, 'rank'.$i);
            }*/
            $flushPlayerList = $this->flushPlayer($typeId, 0)['flush_player_list'];
        }

        $result['flush_player_list'] = $flushPlayerList;
        //获取我的当前榜单排名信息
        $myRankInfo = $this->pointsRankList($typeId)['my_info'];
        $result['my_rank_info'] = ['rank'=>$myRankInfo['rank'], 'points'=>$myRankInfo['points']];
//TODO::删除my_all_rank_info
        $result['my_all_rank_info'] = [];
        //获取我的战报(胜负场次等信息)
        $result['my_fight_report_info'] = [
            'win'=>(int)$playerPinnacleBatchInfo['win'],
            'lose'=>(int)$playerPinnacleBatchInfo['lose'],
            'points'=>(int)$playerPinnacleBatchInfo['points']
        ];

        //阵容ID
        $saveData = [];
        $result['lineup_list'] = [];
        foreach ($playerPinnacleLineupInfo as $field => $lineupId){
            if($typeRow['lineup_type'] == Model_User_Lineup::LINEUP_TYPE_PINNACLE_SPORTS) {//非3v3只有阵容1
                if(empty($lineupId)){
                    //创建阵容(复制阵容)
                    $lineupData = M("User_Lineup")->getLineupByType(0, $typeRow['lineup_type'], $typeRow['lineup_sub_type']);
                    $lineupId = $lineupData['lineup_info']['id'];
                    if(empty($lineupId)) {
                        E(Constant_Status::CREATE_LINEUP_FAIL);
                    }
                    $saveData[$field] = $lineupId;
                    $result['lineup_list'][] = $lineupData;
                }else{
                    $result['lineup_list'][] = M('User_Lineup')->getLineupInfo($lineupId);
                }
                break;
            }else if($typeRow['lineup_type'] == Model_User_Lineup::LINEUP_TYPE_PINNACLE_SPORTS_ACTIVITY){//活动类型
                if(empty($playerPinnacleLineupInfo['lineup1_id'])){
                    //创建阵容
                    $lineupData = M("User_Lineup")->createPlayerLineup($typeRow['lineup_type'], $typeRow['lineup_sub_type']);
                    $lineupId = $lineupData['id'];
                    if(empty($lineupId)) {
                        E(Constant_Status::CREATE_LINEUP_FAIL);
                    }
                    $saveData[$field] = $lineupId;
                    $result['lineup_list'][] = ['lineup_info'=>$lineupData];
                }else{
                    $result['lineup_list'][] = M('User_Lineup')->getLineupInfo($playerPinnacleLineupInfo['lineup1_id']);
                }
                break;
            }else{//3v3
                if(empty($lineupId)){
                    //创建阵容
                    $lineupData = M("User_Lineup")->createPlayerLineup($typeRow['lineup_type'], $typeRow['lineup_sub_type']);
                    $lineupId = $lineupData['id'];
                    if(empty($lineupId)) {
                        E(Constant_Status::CREATE_LINEUP_FAIL);
                    }
                    $saveData[$field] = $lineupId;
                    $result['lineup_list'][] = ['lineup_info'=>$lineupData];
                }else{
                    $result['lineup_list'][] = M('User_Lineup')->getLineupInfo($lineupId);
                }
            }
        }
        $result['flag_list'] = $this->queuePinnacleSportsRed($typeId, 1, 0)['pinnacle_sports_map'];

        if(!empty($saveData)){
            $saveData['create_time'] = $now;
            $this->redis->savePlayerPinnacleSportsLineupInfo($this->uid, $typeId, $saveData, $this->playerExpireTime);
        }

        //巅峰竞技场释放阵容
        M('User_PinnacleSports')->pinnacleSportsRelease();
        return $result;
    }

    /*
     * 刷新对战玩家列表
     * 无限刷新
     */
    public function flushPlayer($typeId, $isLock=1, $compel=false){
        if($isLock){
            $this->addLock();
        }

        $typeRow = $this->getTypeRow($typeId, false);

        $lineupId = M('User_Lineup')->getLineupIdByType($this->uid, $typeRow['lineup_type'], $typeRow['lineup_sub_type']);
        //没有阵容
        if (empty($lineupId)){
            E(Constant_Status::LINEUP_CARD_POS_EMPTY);
        }

        //玩家刷新次数信息
        $playerPinnacleBatchInfo = $this->redis->getPlayerPinnacleSportsBatchInfo($this->uid, $typeRow['id'], $this->dayBatch, ['times']);
        $times = (int)$playerPinnacleBatchInfo['times'];
        //玩家刷新信息
        $field = ['fight_time','flush_time'];
        for($i=1; $i<=(int)$typeRow['flush_fight_num']; $i++){
            array_push($field, 'other_player_id'.$i, 'other_npc_id'.$i, 'rank'.$i);
        }
        $playerPinnacleBatchTimesInfo = $this->redis->getPlayerPinnacleSportsBatchTimesInfo($this->uid, $typeId, $this->dayBatch, $times, $field);
        if($compel || !empty($playerPinnacleBatchTimesInfo['fight_time']) || empty($playerPinnacleBatchTimesInfo['flush_time'])){//已挑战,刷新拿下一期
            //匹配列表
            //$this->searchMatchPlayer($times, $typeRow, $playerPinnacleBatchTimesInfo);
            $this->_searchMatchPlayer($times, $typeRow, $playerPinnacleBatchTimesInfo);
        }
        $flushPlayerList = [];
        //组装刷新的玩家数据

        $tmpOtherList = $this->_getOtherList($playerPinnacleBatchTimesInfo);
        foreach ($tmpOtherList as $otherInfo) {
            $playerLineupInfo = $npcRankInfo =$npcLineupInfo = $otherPlayerInfo=[];
            if(empty($otherInfo['is_npc'])) {
                //主场人积分(大小区无分别)
                $otherPoints = $this->redis->getPlayerPinnacleSportsPointsInfo(0, $typeRow['id'], $this->batchNo, $otherInfo['object_id']);
                $playerPinnacleLineupInfo = $this->redis->getPlayerPinnacleSportsLineupInfo($otherInfo['object_id'], $typeRow['id'], ['lineup1_id','lineup2_id','lineup3_id']);
                foreach($playerPinnacleLineupInfo as $field=>$lineupId){
                    if(!empty($lineupId)){
                        $showPlayerInfo = M('User_Fight')->getShowPlayerInfo($otherInfo['object_id'], $lineupId);
                        unset($showPlayerInfo['ability'], $showPlayerInfo['max_ability']);
                        $otherPlayerInfo = $showPlayerInfo;

                        $playerLineupInfo[] = M('User_Lineup')->showLineupInfo($lineupId);
                    }
                }
            } else {
                $otherPoints = 0;
                $npcRankInfo = Static_Data::getPinnacleSportsNpcInfo($otherInfo['object_id']);
                if($typeRow['lineup_type'] == Model_User_Lineup::LINEUP_TYPE_PINNACLE_SPORTS_3V3){
                    for($i=1; $i<=3; $i++){
                        $npcLineupInfo[] = M('User_Lineup')->getNPCLineup($npcRankInfo['npc'.$i.'_id'], [], $npcRankInfo['npc'.$i.'_float_attr_num']);
                    }
                }else{
                    $npcLineupInfo[] = M('User_Lineup')->getNPCLineup($npcRankInfo['npc1_id'], [], $npcRankInfo['npc1_float_attr_num']);
                }
                //unset($npcRankInfo['rank']);
            }
            $info = array(
                'rank' => $otherInfo['rank'],
                'is_npc' => (int)$otherInfo['is_npc'],
                'player_info' => $otherPlayerInfo,
                'player_lineup_info' => $playerLineupInfo,
                'npc_lineup_info' => $npcLineupInfo,
                'other_points' => $otherPoints,
            );
            $flushPlayerList[] = $info;
        }
        //刷新出来的对战玩家列表，
        return ['flush_player_list'=>$flushPlayerList];
    }

    /*
     * 挑战
     */
    public function fight($typeId, $pos){
        $this->addLock();

        $now = tt_time();
        $typeRow = $this->getTypeRow($typeId);
        $this->checkIsOpen($typeRow);
        //结算期
        if((date('N') == $this->rankRevenue[0] && date('H') >= $this->rankRevenue[1])){
            E(Constant_Status::PINNACLE_SPORTS_RECEIVE_TIME);
        }

        $playerPinnacleBatchInfo = $this->redis->getPlayerPinnacleSportsBatchInfo($this->uid, $typeId, $this->dayBatch, ['times','streak_win', 'points']);
        $playerPinnacleBatchInfo['times'] = (int)$playerPinnacleBatchInfo['times'];

        $field = ['finish_time'];
        for($i=1; $i<=(int)$typeRow['flush_fight_num']; $i++){
            array_push($field, 'other_player_id'.$i, 'other_npc_id'.$i, 'rank'.$i);
        }
        $playerPinnacleBatchTimesInfo = $this->redis->getPlayerPinnacleSportsBatchTimesInfo($this->uid, $typeId, $this->dayBatch, $playerPinnacleBatchInfo['times'], $field);
        //已经挑战过
        if(!empty($playerPinnacleBatchTimesInfo['finish_time'])) {
            E(Constant_Status::PINNACLE_SPORTS_FIGHTED);
        }

        $otherList = $this->_getOtherList($playerPinnacleBatchTimesInfo);
        if(empty($otherList[$pos - 1]['object_id'])) {
            E(Constant_Status::PINNACLE_SPORTS_FIGHT_NOT_EXIST);
        }

        //挑战次数
        list($freeNum, $fightNum, $allNum) = $this->getFreeNum();
        if($fightNum >= $allNum){
            E(Constant_Status::PINNACLE_SPORTS_FIGHT_NUM_LESS);
        }

        //组装战斗对象
        $hostFightTeamList = $guestFightTeamList = array();
        if(!empty($otherList[$pos - 1]['is_npc'])) {//NPC
            $pinnacleNpcRow = Static_Data::getPinnacleSportsNpcInfo($otherList[$pos - 1]['object_id']);
            if($typeRow['lineup_type'] == Model_User_Lineup::LINEUP_TYPE_PINNACLE_SPORTS_3V3){//3v3
                for($i=1; $i<=3; $i++){
                    if(!empty($pinnacleNpcRow['npc'.$i.'_id'])){
                        $staticNpcInfo = Static_Data::getNpcInfo($pinnacleNpcRow['npc'.$i.'_id']);
                        $hostFightTeamList[] = ['is_npc'=>1, 'lineup_id'=>$pinnacleNpcRow['npc'.$i.'_id'], 'fight_info'=>M('User_Fight')->showNpcInfo($pinnacleNpcRow['npc'.$i.'_id'], $staticNpcInfo['team_id'], ['float_attr_num' => $pinnacleNpcRow['npc'.$i.'_float_attr_num']])];
                    }
                }
            }else{//1v1
                if(!empty($pinnacleNpcRow['npc1_id'])){
                    $staticNpcInfo = Static_Data::getNpcInfo($pinnacleNpcRow['npc1_id']);
                    $hostFightTeamList[] = ['is_npc'=>1, 'lineup_id'=>$pinnacleNpcRow['npc1_id'], 'fight_info'=>M('User_Fight')->showNpcInfo($pinnacleNpcRow['npc1_id'], $staticNpcInfo['team_id'], ['float_attr_num' => $pinnacleNpcRow['npc1_float_attr_num']])];
                }
            }
            $otherPlayerId = $pinnacleNpcRow['id'];
            $isNpc = 1;
        } else {
            $isNpc = 0;
            $otherPlayerId = $otherList[$pos - 1]['object_id'];
            $otherPlayerLineupInfo = $this->redis->getPlayerPinnacleSportsLineupInfo($otherPlayerId, $typeId, ['lineup1_id','lineup2_id','lineup3_id']);
            if($typeRow['lineup_type'] == Model_User_Lineup::LINEUP_TYPE_PINNACLE_SPORTS_3V3){
                for($i=1; $i<=3; $i++){
                    if(!empty($otherPlayerLineupInfo['lineup'.$i.'_id'])){
                        $hostFightTeamList[] = ['is_npc'=>0, 'lineup_id'=>$otherPlayerLineupInfo['lineup'.$i.'_id'], 'fight_info'=>M('User_Fight')->getShowPlayerInfo($otherPlayerId, $otherPlayerLineupInfo['lineup'.$i.'_id'])];
                    }
                }
            }else{
                if(!empty($otherPlayerLineupInfo['lineup1_id'])){
                    $hostFightTeamList[] = ['is_npc'=>0, 'lineup_id'=>$otherPlayerLineupInfo['lineup1_id'], 'fight_info'=>M('User_Fight')->getShowPlayerInfo($otherPlayerId, $otherPlayerLineupInfo['lineup1_id'])];
                }
            }
        }

        //我的
        $playerLineupInfo = $this->redis->getPlayerPinnacleSportsLineupInfo($this->uid, $typeId, ['lineup1_id','lineup2_id','lineup3_id', 'create_time']);
        if($typeRow['lineup_type'] == Model_User_Lineup::LINEUP_TYPE_PINNACLE_SPORTS_3V3){
            for($i=1; $i<=3; $i++){
                if(!empty($playerLineupInfo['lineup'.$i.'_id'])){
                    $guestFightTeamList[] = ['is_npc'=>0, 'lineup_id'=>$playerLineupInfo['lineup'.$i.'_id'], 'fight_info'=>M('User_Fight')->getShowPlayerInfo($this->uid, $playerLineupInfo['lineup'.$i.'_id'])];
                }
            }
        }else{
            if($typeRow['type'] == self::TYPE1V1_SP && (int)$playerLineupInfo['create_time'] <strtotime(tt_monday_date_format())){//第二周阵容未清理
                E(Constant_Status::MUST_REFRESH);
            }
            if(!empty($playerLineupInfo['lineup1_id'])){
                $guestFightTeamList[] = ['is_npc'=>0, 'lineup_id'=>$playerLineupInfo['lineup1_id'], 'fight_info'=>M('User_Fight')->getShowPlayerInfo($this->uid, $playerLineupInfo['lineup1_id'])];
            }
        }

        if(empty($hostFightTeamList) || count($hostFightTeamList) != count($guestFightTeamList)) {
            E(Constant_Status::PARAM_ERROR);
        }
        //战斗
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_PINNACLES_SPORTS, true);
        $fightResults = [];
        $win = $lose = 0;
        foreach ($guestFightTeamList as $idx => $showGuess){
            $newMatchId = Redis('Match')->getNewMatchId(1);
            //自己客场，被挑战者是主场(BY:王云飞)
            $protectInfo = array();
            if($hostFightTeamList[$idx]['is_npc']){
                $hostArr = [0, $hostFightTeamList[$idx]['lineup_id']];
            }else{
                $hostArr = [$hostFightTeamList[$idx]['lineup_id'], 0];
            }
            $fightResult = M('User_Fight')->fight(Model_User_Fight::FIGHT_TYPE_PINNACLE_SPORTS, 0, $hostArr, [$showGuess['lineup_id'], 0], $hostFightTeamList[$idx]['fight_info'], $showGuess['fight_info'], false, 0, $protectInfo);
            if(!isset($fightResult['status']) || $fightResult['status'] != 1 || empty($fightResult['match_live'])){
                E(Constant_Status::PVE_MATCH_FIGHT_ERROR);
            }
            //开始对战
            $newMatchInfo = array(
                'type' => Model_User_Fight::FIGHT_TYPE_PINNACLE_SPORTS,
                'report_id'=>$fightResult['match_live']['report_id'],
                'match_id' => $newMatchId,
                'start_time'=>$now,
                'is_npc' => $isNpc,//主场是否是npc
                'host_player_id'=>$otherPlayerId,
                'points' => $playerPinnacleBatchInfo['times'],//用来根据战报获取分值
                //我客场
                'guest_player_id'=>$this->uid,
                'host_score'=>$fightResult['match_live']['host_score'],
                'guest_score'=>$fightResult['match_live']['guest_score'],
                'host_ability'=>$fightResult['host_ability'],
                'guest_ability'=>$fightResult['guest_ability'],
            );
            $isWin = $fightResult['match_live']['guest_score'] > $fightResult['match_live']['host_score'] ?1:0;
            if($isWin){
                $win ++;
            }else{
                $lose ++;
            }
            $newMatchInfo['is_win'] = $isWin;
            //比赛信息
            Redis('Match')->setMatchInfo($newMatchId, $newMatchInfo, self::PERIOD_EXPIRE_SECONDS);
            //比赛id集合
            $this->redis->addPlayerPinnacleSportsMatchList($this->uid, $typeId, $this->dayBatch, $newMatchId, $now, self::PERIOD_EXPIRE_SECONDS);

            $fightResults[] = $newMatchInfo;
        }

        $isWin = $win > $lose ? 1 : 0;
        //比赛积分
        $playerSeasonLevel = M('User_Season')->getLevel($this->uid);
        $score = $isWin ? $config['score']['win'] + ($config['score']['levels'][$playerSeasonLevel - 1]??0) : $config['score']['lose'];
        //加类型比赛次数
        $this->redis->incrPlayerPinnacleSportsBatchInfo($this->uid, $typeId, $this->dayBatch, 'times', 1, $this->playerExpireTime);
        //加类型积分
        $this->redis->incrPlayerPinnacleSportsBatchInfo($this->uid, $typeId, $this->dayBatch, 'points', $score, $this->playerExpireTime);
        //加比赛数据
        $this->redis->savePlayerPinnacleSportsBatchTimesInfo($this->uid, $typeId, $this->dayBatch, $playerPinnacleBatchInfo['times'], [
            'points' => $score,
            'is_win' => $isWin,
            'fight_time' => $now
        ], $this->playerExpireTime);

        $playerTotalInfo = $this->redis->getPlayerPinnacleSportsTotalInfo($this->uid, $typeId, $this->batchNo, ['max_streak_win','streak_win']);
        $maxStreakWin = (int)$playerTotalInfo['max_streak_win'];
        //连胜中断streak_win=0,max_streak_win不变
        //胜场
        if($isWin){
            $maxStreakWin ++;
            //+胜利次数
            $this->redis->incrPlayerPinnacleSportsBatchInfo($this->uid, $typeId, $this->dayBatch, 'win', 1, $this->playerExpireTime);
            $this->redis->incrPlayerPinnacleSportsBatchInfo($this->uid, $typeId, $this->dayBatch, 'streak_win', 1, $this->playerExpireTime);
            //累计连胜
            $this->redis->incrPlayerPinnacleSportTotalInfo($this->uid, $typeId, $this->batchNo, 'streak_win', 1, $this->playerExpireTime);
            //最大连胜次数
            if($playerTotalInfo['streak_win'] >= $maxStreakWin){
                $this->redis->incrPlayerPinnacleSportTotalInfo($this->uid, $typeId, $this->batchNo, 'max_streak_win', 1, $this->playerExpireTime);
            }
            //累计胜利次数
            $this->redis->incrPlayerPinnacleSportTotalInfo($this->uid, $typeId, $this->batchNo, 'win', 1, $this->playerExpireTime);
        }else{
            $maxStreakWin = 0;
            $this->redis->incrPlayerPinnacleSportsBatchInfo($this->uid, $typeId, $this->dayBatch, 'lose', 1, $this->playerExpireTime);
            $this->redis->savePlayerPinnacleSportsBatchInfo($this->uid, $typeId, $this->dayBatch, ['streak_win'=>0], $this->playerExpireTime);
            //累计连胜中断
            $this->redis->savePlayerPinnacleSportTotalInfo($this->uid, $typeId, $this->batchNo, ['streak_win'=>0], $this->playerExpireTime);
        }
        //累计类型战斗次数
        $this->redis->incrPlayerPinnacleSportTotalInfo($this->uid, $typeId, $this->batchNo, 'num', 1, $this->playerExpireTime);
        //累计类型积分
        $this->redis->incrPlayerPinnacleSportTotalInfo($this->uid, $typeId, $this->batchNo, 'points', $score, $this->playerExpireTime);
        //总比赛次数
        $this->redis->incrPlayerPinnacleSportsInfo($this->uid, $this->dayBatch, 'fight_num', 1, $this->playerExpireTime);

        //活跃任务次数统计
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_FIGHT_PINNACLE_TIMES => 1,
            Constant_Param::ACTIVITY_FIGHT_PINNACLE_MAX_STREAK_WIN_TIMES => $maxStreakWin,
            Constant_Param::ACTIVITY_FIGHT_PINNACLE_WIN_TIMES => $isWin,
        ], $this->uid, $now, array(), tt_monday_date_format());

 

        //本周排名++(积分一样，按时间)

        $periodDiffSec = strtotime($this->batchNo) + 86400 * 15 - $now;
        if($periodDiffSec <= 0){
            $periodDiffSec = 1;
        }
        $periodScore = $score .'.'. sprintf("%06d", $periodDiffSec);

        //本区排名 大区排名 总积分榜
        foreach([[$this->serverId, $typeId], [0, 0]] as $tmpRankInfo){
            if($typeRow['is_cross']){
                $tmpRankInfo[0] = 0;//区服变成0
            }
            $playerTypePoints = $this->redis->getPlayerPinnacleSportsPointsInfo($tmpRankInfo[0], $tmpRankInfo[1], $this->batchNo, $this->uid);
            $this->redis->addPlayerPinnacleSportsRank($tmpRankInfo[0], $tmpRankInfo[1], $this->batchNo, $this->uid, $periodScore+$playerTypePoints, self::PERIOD_EXPIRE_SECONDS);
        }

        $exchangeResult = array();

        if(empty($freeNum)){//没有免费次数需要扣道具
            $exchange = [];
            tt_cost_to_exchange([[$config['cost_type'], $config['cost_item_id'], $config['cost_num']]], $exchange);
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        //记录成就点数
        M('User_Achievement')->triggerAddAchievement($this->uid, Model_User_Achievement::SUBTYPE_POINT_PINNACLE_SPORT_SCORE, 0, 0, array('num' => $score));

        //日志
        M('Common_Tracer')->trace(Model_Common_Tracer::PINNACLE_SPORTS_FIGHT, $this->uid, $otherPlayerId, $typeId , array($isWin, $score));

        //红点
        M('User_Flag')->triggerFlag($this->uid, 'pinnacleSports');

        $hostPlayerInfo = $hostFightTeamList[0]['fight_info'];
        $guessPlayerInfo = $guestFightTeamList[0]['fight_info'];
        $result = array(
            'add_points'=>$score,//本次增加的积分
            'match_result'=>$fightResults,//比赛信息
            'period_points'=>(int)$playerPinnacleBatchInfo['points']+$score,//总积分
            'host_player_info'=>$hostPlayerInfo,//主队阵容
            'guess_player_info'=>$guessPlayerInfo,//客队阵容
            'exchange'=>$exchangeResult,//扣资源
        );
        return $result;
    }

    /*
     * 比赛明细
     */
    public function matchDetail($typeId){
        $typeList = [];
        $typeIds = Static_Data::getPinnacleSportsTypeList();
        foreach ($typeIds as $id){
            $typeRow = Static_Data::getPinnacleSportsTypeInfo($id);
            $typeList[] = $typeRow;
        }

        $typeRow = $this->getTypeRow($typeId, false);
        $dayList = $this->getDayList();
        $playerMatchIdList = $this->redis->pipePlayerPinnacleSportsMatchList($this->uid, $typeId, $dayList);
        $matchExpireTime = tt_time() - Constant_Param::FIGHT_REPORT_EXPIRE_SECONDS;
        $list = [];
        foreach ($playerMatchIdList as $idx => $matchIds){
            $list[$dayList[$idx]] = [];
            $mod = 0;
            $index = 0;
            foreach ($matchIds as $matchId){
                $mod ++;
                $matchInfo = Redis('Match')->getMatchInfo($matchId);
                if(empty($matchInfo)){
                    continue;
                }
                if(!empty($matchInfo['is_npc'])){//npc
                    $pinnacleRow = Static_Data::getPinnacleSportsNpcInfo($matchInfo['host_player_id']);
                    $staticNpcInfo = Static_Data::getNpcInfo($pinnacleRow['npc1_id']);
                    $hostPlayerInfo = M('User_Fight')->showNpcInfo($pinnacleRow['npc1_id'], $staticNpcInfo['team_id'], ['float_attr_num' => $pinnacleRow['npc1_float_attr_num']]);
                }else{
                    $hostPlayerInfo = M('User_Fight')->showPlayerInfo($matchInfo['host_player_id'], $typeRow['lineup_type'], $typeRow['lineup_sub_type']);
                }
                $guestPlayerInfo = M('User_Fight')->showPlayerInfo($matchInfo['guest_player_id'], $typeRow['lineup_type'], $typeRow['lineup_sub_type']);
                $matchInfo['host_player'] = $hostPlayerInfo;
                $matchInfo['guest_player'] = $guestPlayerInfo;
                //战报是否过期
                $matchInfo['is_fight'] = 0;
                if($matchInfo['start_time'] > $matchExpireTime){
                    $matchInfo['is_fight'] = 1;
                }
                $matchInfo['num'] = $matchInfo['points'];//轮次
                $playerPinnacleTimesInfo = $this->redis->getPlayerPinnacleSportsBatchTimesInfo($this->uid, $typeId, $dayList[$idx], $matchInfo['points'], ['points']);
                $points = (int)$playerPinnacleTimesInfo['points'];
                //实际积分
                $matchInfo['points'] = $points;
                //获取得分
                if($typeRow['type'] == self::TYPE3V3){
                    if($mod % 3 == 1){
                        $index ++;
                    }
                    $list[$dayList[$idx]][$index][] = $matchInfo;
                }else{
                    $list[$dayList[$idx]][] = $matchInfo;
                }
            }
        }
        return ['type_list'=>$typeList, 'type_info'=>$list];
    }

    /**
     * [checkOpen 是否开启]
     * @param $lineupType
     * @param $lineupSubType
     * @param $lineup3v3Id 3v3时，当前要更改的阵容
     * @param $playerCardsIdList 要上阵的玩家卡牌ID
     * @throws Exception
     * @Time: 2025/9/19   14:12
     */
    public function checkOpen($lineupType, $lineupSubType, $lineup3v3Id, $playerCardsIdList){
        $now = tt_time();
        $typeIds = Static_Data::getPinnacleSportsTypeList();
        if($lineupType == Model_User_Lineup::LINEUP_TYPE_PINNACLE_SPORTS){
            $tmpTypeRow = [];
            foreach ($typeIds as $typeId){
                $typeRow = Static_Data::getPinnacleSportsTypeInfo($typeId);
                if($typeRow['type'] == self::TYPE1V1){//普通1v1
                    $tmpTypeRow = $typeRow;
                    $h = date('H');
                    if($h < $tmpTypeRow['start_time'] || $h > $tmpTypeRow['end_time']){
                        E(Constant_Status::PINNACLE_SPORTS_NOT_OPEN);
                    }
                    break;
                }
            }
            if(empty($tmpTypeRow)){
                E(Constant_Status::LINEUP_NOT_EXIST);
            }
        }else if($lineupType == Model_User_Lineup::LINEUP_TYPE_PINNACLE_SPORTS_ACTIVITY){//活动类型
            $typeRow = Static_Data::getPinnacleSportsTypeInfo($lineupSubType);
            if ($typeRow['type'] != self::TYPE1V1_SP || empty($typeRow['limit_cond'])) {
                E(Constant_Status::CONFIG_ERROR);
            }

            $sameMemberIds = [];//同球员
            $sameQualitys = [];//同品质
            $sameShowQualitys = [];//同展示品质
            $sameSeasons = [];//同赛季
            $sameTeams = [];//同球队
            foreach ($playerCardsIdList as $pos => $playerCardId) {
                ///获取玩家卡牌信息
                $playerCardsInfoOther = Redis('Cards')->getPlayerCardsInfo($playerCardId);
                //获取静态卡牌信息
                $otherStaticCardInfo = Static_Data::getCardInfo($playerCardsInfoOther['card_id']);
                if (empty($otherStaticCardInfo)) {
                    E(Constant_Status::CARD_NOT_EXISTS);
                }
                $sameMemberIds[] = $otherStaticCardInfo['card_member_id'];
                if (!isset($sameQualitys[$otherStaticCardInfo['quality']])) {
                    $sameQualitys[] = $otherStaticCardInfo['quality'];
                }
                if (!isset($sameShowQualitys[$otherStaticCardInfo['show_quality']])) {
                    $sameShowQualitys[] = $otherStaticCardInfo['show_quality'];
                }
                if (!isset($sameSeasons[$otherStaticCardInfo['season']])) {
                    $sameSeasons[] = $otherStaticCardInfo['season'];
                }
                if (!isset($sameTeams[$otherStaticCardInfo['team_id']])) {
                    $sameTeams[] = $otherStaticCardInfo['team_id'];
                }
            }

            foreach ($typeRow['limit_cond'] as $limitField => $limitVal) {
                if ($limitField == 'quality') {//品质限定[401,501]
                    foreach ($sameQualitys as $quality) {
                        if (!in_array($quality, $limitVal)) {
                            E(Constant_Status::PINNACLE_SPORTS_LINEUP_LIMIT_COND);
                        }
                    }
                }
                if ($limitField == 'show_quality') {//展示品质限定[401,501]
                    foreach ($sameShowQualitys as $showQuality) {
                        if (!in_array($showQuality, $limitVal)) {
                            E(Constant_Status::PINNACLE_SPORTS_LINEUP_LIMIT_COND);
                        }
                    }
                }
                if ($limitField == 'season') {//赛季限定[5,6]
                    foreach ($sameSeasons as $season) {
                        if (!in_array($season, $limitVal)) {
                            E(Constant_Status::PINNACLE_SPORTS_LINEUP_LIMIT_COND);
                        }
                    }
                }
                if ($limitField == 'team_id') {//球队限定[1,2]
                    foreach ($sameTeams as $team) {
                        if (!in_array($team, $limitVal)) {
                            E(Constant_Status::PINNACLE_SPORTS_LINEUP_LIMIT_COND);
                        }
                    }
                }
            }
        }else{//直接取子类型
            foreach ($typeIds as $typeId){
                $typeRow = Static_Data::getPinnacleSportsTypeInfo($typeId);
                if($typeRow['type'] == self::TYPE3V3){
                    $h = date('H');
                    $sameMemberIds = [];
                    //球员互斥
                    $maxPos = Model_User_Lineup::MAX_POS;
                    $playerPinnacleLineupInfo = $this->redis->getPlayerPinnacleSportsLineupInfo($this->uid, $typeRow['id'], ['lineup1_id','lineup2_id','lineup3_id']);
                    foreach ([(int)$playerPinnacleLineupInfo['lineup1_id'], (int)$playerPinnacleLineupInfo['lineup2_id'], (int)$playerPinnacleLineupInfo['lineup3_id']] as $lineupId){
                        if(empty($lineupId)){
                            continue;
                        }

                        for ($_pos = 1; $_pos <= $maxPos; $_pos++) {
                            if($lineupId == $lineup3v3Id){
                                $cardsId = $playerCardsIdList[$_pos]??0;
                            }else{
                                $lineupCardsInfo = Redis('Lineup')->getLineupCardsInfo($lineupId, $_pos);
                                $cardsId = $lineupCardsInfo['cards_id']??0;
                                if(empty($cardsId)){//没有人退出
                                    break;
                                }
                            }

                            ///获取玩家卡牌信息
                            $playerCardsInfoOther = Redis('Cards')->getPlayerCardsInfo($cardsId);
                            if(empty($playerCardsInfoOther['card_id'])){
                                break;
                            }
                            //获取静态卡牌信息
                            $otherStaticCardInfo = Static_Data::getCardInfo($playerCardsInfoOther['card_id']);
                            if (empty($otherStaticCardInfo)){
                                E(Constant_Status::CARD_NOT_EXISTS);
                            }
                            //同样的球员不能出现在一套阵容中
                            if (in_array($otherStaticCardInfo['card_member_id'], $sameMemberIds)){
                                E(Constant_Status::PINNACLE_SPORTS_3V3_LINEUP_ERROR);
                            }
                            $sameMemberIds[] = $otherStaticCardInfo['card_member_id'];
                        }
                    }
                    break;
                }
            }
        }
    }

    /*
     * 更改出战阵容顺序
     */
    public function adjustLineupPos($lineup1, $lineup2, $lineup3, $typeId){
        $this->addLock();

        $typeRow = $this->getTypeRow($typeId, false);
        if(empty($typeRow) || $typeRow['type'] != self::TYPE3V3){
            E(Constant_Status::PARAM_ERROR);
        }

        $playerLineupInfo = $this->redis->getPlayerPinnacleSportsLineupInfo($this->uid, $typeId, ['lineup1_id', 'lineup2_id', 'lineup3_id']);
        $playerLineup1 = (int)$playerLineupInfo['lineup1_id'];
        $playerLineup2 = (int)$playerLineupInfo['lineup2_id'];
        $playerLineup3 = (int)$playerLineupInfo['lineup3_id'];
        foreach ([$lineup1, $lineup2, $lineup3] as $lineupId){//是否更改的是自己的阵容
            if(!in_array($lineupId, [$playerLineup1, $playerLineup2, $playerLineup3])){
                E(Constant_Status::LINEUP_NOT_EXIST);
            }
        }

        //保存阵容
        $saveData = ['lineup1_id'=>$lineup1, 'lineup2_id'=>$lineup2, 'lineup3_id'=>$lineup3];
        $this->redis->savePlayerPinnacleSportsLineupInfo($this->uid, $typeId, $saveData, $this->playerExpireTime);
        return $saveData;
    }

    /*
     * 组装对手信息
     */
    private function _getOtherList($playerPinnacleBatchTimesInfo) {
        $otherList = array();
        for($i = 1; $i <= 5; $i++) {
            foreach (array('other_player', 'other_npc') as $otherField) {
                if(!empty($playerPinnacleBatchTimesInfo[$otherField.'_id'.$i])) {
                    $info = array(
                        'object_id' => $playerPinnacleBatchTimesInfo[$otherField.'_id'.$i],
                        'is_npc' => $otherField == 'other_npc'?1:0,
                        'rank' => 0,
                    );

                    if(empty($info['is_npc'])) {
                        $info['rank'] = $playerPinnacleBatchTimesInfo['rank'.$i];
                    }

                    $otherList[] = $info;
                }
            }
        }

        return $otherList;
    }

    /*
     * 获取本周1-7天日期
     */
    private function getDayList(){
        $dayList = [];
        $week = tt_monday_date_format();
        for($i=0; $i<=6; $i++){
            $dayList[] = date('Ymd',strtotime($week)+$i*86400);
        }
        return $dayList;
    }

    /*
     * 获取剩余免费次数
     */
    private function getFreeNum(){
        $dayBatch = date('Ymd');
        $playerInfo = Redis('Player')->getPlayerById($this->uid, ['vip']);
        //vip免费次数
        $freeNum = M('User_VipPrivilege')->vvip(Model_User_VipPrivilege::VIP_TYPE_PINNACLE_SPORTS_FREE_NUM, (int)$playerInfo['vip']);
        $allNum = M('User_VipPrivilege')->vvip(Model_User_VipPrivilege::VIP_TYPE_PINNACLE_SPORTS_FIGHT_NUM, (int)$playerInfo['vip']);
        $leaveFreeNum = $freeNum;//剩余次数
        $playerPinnaclesInfo = $this->redis->getPlayerPinnacleSportsInfo($this->uid, $dayBatch, ['fight_num']);
        $leaveFreeNum -= (int)$playerPinnaclesInfo['fight_num'];
        if($leaveFreeNum < 0){
            $leaveFreeNum = 0;
        }
        //剩余免费次数，已战斗次数， 战斗次数上限
        return [(int)$leaveFreeNum, (int)$playerPinnaclesInfo['fight_num'], (int)$allNum];
    }


    /**
     * 匹配玩家根据排名
     * @param $autoMatchNum
     * @param $dayReplaceList
     * @param $lineupId
     * @param array $filterUids
     * @return array
     * @throws Exception
     */
    private function searchMatchPlayer($times, $typeRow, &$playerPinnacleBatchTimesInfo){
        $serverId = 0;
        if(!$typeRow['is_cross']){
            $serverId = $this->serverId;
        }
        //配置
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_PINNACLES_SPORTS, true);
        $staticOtherRanks = explode('|', $config['other_ranks']);

        //总排名
        $totalRank = $this->redis->getPlayerPinnacleSportsRankTotal($serverId, $typeRow['id'], $this->batchNo);
        //我的排名
        $playerRank = $this->redis->getPlayerPinnacleSportsRank($serverId, $typeRow['id'], $this->batchNo, $this->uid);
        if(empty($playerRank)){
            $playerRank = $totalRank + 1;
        }
        $minRank = 1;
        $maxRank = $totalRank;

        //定义前5名打法
        $outRuleRanks = array(
            1 => array(2, 3, 4, 5, 6),
            2 => array(1, 3, 4, 5, 6),
            3 => array(1, 2, 4, 5, 6),
            4 => array(1, 2, 3, 5, 6),
            5 => array(1, 2, 3, 4, 6),
        );

        $playerRanks = [];
        if(isset($outRuleRanks[$playerRank])) {
            foreach ($outRuleRanks[$playerRank] as $rank) {
                if($totalRank >= $rank) {
                    $playerRanks[$rank] = $rank;
                }
            }
        } else {
            $findRankLimits = array();
            foreach ($staticOtherRanks as $staticOtherRank) {
                list($findMinRate, $findMaxRate) = explode('-', $staticOtherRank);
                $findMinRank = max((int)($playerRank * $findMinRate), $minRank);
                $findMaxRank = min(max($minRank, ceil($playerRank * $findMaxRate)), $maxRank);
                $findRankLimits[] = array(min($findMinRank, $findMaxRank), max($findMinRank, $findMaxRank));
            }

            foreach ($findRankLimits as $findRanks) {
                $randRank = 0;
                if (array_sum(array(-$findRanks[0], $findRanks[1])) <= 10) {
                    $randRanks = array();
                    for ($rank = $findRanks[0]; $rank <= $findRanks[1]; $rank++) {
                        if (empty($playerRanks[$rank]) && $rank != $playerRank) {
                            $randRanks[] = $rank;
                        }
                    }
                    if(!empty($randRanks)) {
                        $randRankKey = array_rand($randRanks);
                        $randRank = $randRanks[$randRankKey];
                    }
                } else {
                    while (true) {
                        $randRank = mt_rand($findRanks[0], $findRanks[1]);
                        if (empty($playerRanks[$randRank]) && $randRank != $playerRank) {
                            break;
                        }
                    }
                }

                if(!empty($randRank)) {
                    $playerRanks[$randRank] = $randRank;
                }
            }
        }
        if(!empty($playerRanks)) {
            sort($playerRanks);
        }
        $npcList = array();
        $rankIdx = 0;

        $npcNum = $typeRow['flush_fight_num'] - count($playerRanks);
        if($npcNum > 0) {
            for($npcRank = 1; $npcRank <= $npcNum; $npcRank++) {
                $npcList[$npcRank] = $npcRank;
            }
        }
        $updateData = [];
        for($i=1; $i<=5; $i++){
            $updateData['other_player_id'.$i] = 0;
            $updateData['other_npc_id'.$i] = 0;
            $updateData['rank'.$i] = 0;
        }
        $updateData['flush_time'] = tt_time();
        foreach ($playerRanks as $otherPlayerRank) {
            $rankIdx++;
            $otherPlayerId = $this->redis->getPlayerPinnacleSportsByRank($serverId, $typeRow['id'], $this->batchNo, $otherPlayerRank);
            $updateData['other_player_id'.$rankIdx] = $otherPlayerId;
            $updateData['rank'.$rankIdx] = $otherPlayerRank;
        }

        //NPC对手
        foreach ($npcList as $npcRank) {
            $rankIdx ++;
            $npcRankIds = Static_Data::getPinnacleSportsNpcList($typeRow['id'], $rankIdx);
            $updateData['other_npc_id'.$rankIdx] = $npcRankIds[array_rand($npcRankIds)];
            $updateData['rank'.$rankIdx] = 0;
        }
        $this->redis->savePlayerPinnacleSportsBatchTimesInfo($this->uid, $typeRow['id'], $this->dayBatch, $times, $updateData, $this->playerExpireTime);
        $playerPinnacleBatchTimesInfo = array_merge($playerPinnacleBatchTimesInfo, $updateData);
    }

    /**
     * 匹配玩家 根据积分
     * @param $autoMatchNum
     * @param $dayReplaceList
     * @param $lineupId
     * @param array $filterUids
     * @return array
     * @throws Exception
     */
    private function _searchMatchPlayer($times, $typeRow, &$playerPinnacleBatchTimesInfo){
        $serverId = 0;
        if(!$typeRow['is_cross']){
            $serverId = $this->serverId;
        }
        //配置
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_PINNACLES_SPORTS, true);
        list($floorMin, $floorMax) = $config['point_floors'];

        //我的积分
        $myPoint = $this->redis->getPlayerPinnacleSportsPointsInfo($serverId, $typeRow['id'], $this->batchNo, $this->uid);

        $playerMaxPointsList = $this->redis->getPlayerPinnacleSportsPointsMaxList($serverId, $typeRow['id'], $this->batchNo, $myPoint, $floorMin);
        $playerMinPointsList = $this->redis->getPlayerPinnacleSportsPointsMinList($serverId, $typeRow['id'], $this->batchNo, $myPoint, $floorMax);
        $playerPointList = $playerMaxPointsList+$playerMinPointsList;
        if(!empty($playerPointList)){
            $tmpList = [];
            foreach ($playerPointList as $otherPlayerId => $score) {//需要剔除自己
                if($otherPlayerId == $this->uid){
                    continue;
                }
                $tmpList[$otherPlayerId] = $score;
            }
            $playerPointList = $tmpList;
            $list = [];
            $idxs = [];
            if(!empty($playerPointList)){
                $idxs = array_rand($playerPointList, min(5, count($playerPointList)));
            }
            if(!is_array($idxs)) {
                $idxs = [$idxs];
            }
            foreach ($idxs as $idx) {
                $list[$idx] = $playerPointList[$idx];
            }
            $playerPointList = $list;
        }

        $npcList = array();
        $rankIdx = 0;

        $npcNum = $typeRow['flush_fight_num'] - count($playerPointList);
        if($npcNum > 0) {
            for($npcRank = 1; $npcRank <= $npcNum; $npcRank++) {
                $npcList[$npcRank] = $npcRank;
            }
        }
        $updateData = [];
        for($i=1; $i<=5; $i++){
            $updateData['other_player_id'.$i] = 0;
            $updateData['other_npc_id'.$i] = 0;
            $updateData['rank'.$i] = 0;
        }
        $updateData['flush_time'] = tt_time();
        foreach ($playerPointList as $otherPlayerId => $score) {
            $rankIdx++;
            $updateData['other_player_id'.$rankIdx] = $otherPlayerId;
            $updateData['rank'.$rankIdx] = 0;
        }


        //NPC对手
        foreach ($npcList as $npcRank) {
            $rankIdx ++;
            $npcRankIds = Static_Data::getPinnacleSportsNpcList($typeRow['id'], $rankIdx);
            $updateData['other_npc_id'.$rankIdx] = $npcRankIds[array_rand($npcRankIds)];
            $updateData['rank'.$rankIdx] = 0;
        }
        $this->redis->savePlayerPinnacleSportsBatchTimesInfo($this->uid, $typeRow['id'], $this->dayBatch, $times, $updateData, $this->playerExpireTime);
        $playerPinnacleBatchTimesInfo = array_merge($playerPinnacleBatchTimesInfo, $updateData);
    }

    /**
     * 匹配玩家
     * @param $maxAbility
     * @param $serverMinAbility
     * @param $serverMaxAbility
     * @return int|mixed
     */
    private function getMatchPlayerId($matchServerIds, $typeRow, $serverMinAbility, $serverMaxAbility, $matchNum, $playerMaxAbility, &$pevMatchPlayerIds){
        $nowTime = tt_time();
        //查找战力上下范围
        $startRang = $range = 10;

        $roundMaxAbility = tt_round_ability($playerMaxAbility);
        $abilityType = Model_User_Lineup::LINEUP_TYPE_PINNACLE_SPORTS;
        if(!$serverMaxAbility){
            $serverMaxAbility = 1000;
        }
        $rangeMaxAdd = $range - 1;

        //获取已挑战过的玩家
        if(count($matchServerIds) > 1){
            $serverId = 0;
        }else{
            $serverId = key($matchServerIds);
        }
        //配置信息
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_PINNACLES_SPORTS, true);
        $validFightPlayerIds = $this->redis->getPlayerPinnacleSportsFightPlayerList($serverId, $typeRow['id'], $nowTime+$config['type_player_expired']);
        while(count($pevMatchPlayerIds) < $matchNum){
            $selectList = $selectScoreList = array();
            $min =  $roundMaxAbility - $range;
            $max =  $roundMaxAbility + $range;

            //已经找到临界值
            if($min + $rangeMaxAdd  < $serverMinAbility && $max > $serverMaxAbility){
                break;
            }

            if($min + $rangeMaxAdd >= $serverMinAbility){
                $minList = M('User_FightPve')->getServerPlayerAbilityRangeList($matchServerIds, $abilityType, $min , $min + $rangeMaxAdd, true);
                if($minList){
                    $minKeysList = array_keys($minList);
                    $selectList = $minKeysList;
                    $selectScoreList = $minList;
                }
            }
            if($max != $min && $max <= $serverMaxAbility){
                $maxList = M('User_FightPve')->getServerPlayerAbilityRangeList($matchServerIds, $abilityType, $max , $max + $rangeMaxAdd, true);
                if($maxList){
                    $minKeysList = array_keys($maxList);
                    $selectList = array_merge($selectList , $minKeysList);
                    $selectScoreList += $maxList;
                }
            }
            //首次循环,累加当前范围
            if($range == $startRang){
                $currList = M('User_FightPve')->getServerPlayerAbilityRangeList($matchServerIds, $abilityType, $roundMaxAbility , $roundMaxAbility + $rangeMaxAdd, true);
                if($currList){
                    $currKeysList = array_keys($currList);
                    $selectList = array_merge($selectList , $currKeysList);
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

                    //过滤已过期的玩家
                    $playerInfo = Redis("Player")->getPlayerById($userId, array('expire_time', 'server_id'));
                    if($playerInfo['expire_time'] < $nowTime){
                        //删除所在战力分组
                        if(!empty($selectScoreList[$userId]) && !empty($playerInfo['server_id'])){
                            M("User_Lineup")->removePlayerAbilityRange($playerInfo['server_id'], $userId, $selectScoreList[$userId], $abilityType);
                        }
                        continue;
                    }

                    $lineupId = M('User_Lineup')->getLineupIdByType($userId, $abilityType);
                    $lineup = Redis('Lineup')->getLineupInfo($lineupId, array('ability'));
                    //没有阵容 || 战力为空
                    if (empty($lineupId) || empty($lineup['ability'])){
                        continue;
                    }

                    //服务器不匹配
                    if(empty($playerInfo['server_id']) || !isset($matchServerIds[$playerInfo['server_id']])){
                        continue;
                    }

                    //已挑战过的玩家
                    if(in_array($userId, $validFightPlayerIds)){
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

    /*
     * 获取类型数据
     */
    private function getTypeRow($typeId, $validTime=true){
        //周日23点截止匹配
        /*if(date("N") == 7 && date("G") >= 23 && $validTime){
            E(Constant_Status::PEV_MATCH_PERIOD_FINISH);
        }*/
        $typeRow = Static_Data::getPinnacleSportsTypeInfo($typeId);
        if(empty($typeRow['state'])){
            E(Constant_Status::PARAM_ERROR);
        }

        if(in_array($typeRow['type'], [1,3])){//按时段
            $t = date('H');
        }else if($typeRow['type'] == 2){//按时间
            $t = tt_time();
        }else{
            E(Constant_Status::CONFIG_ERROR);
        }
        if(($typeRow['start_time'] > $t || $typeRow['end_time'] < $t) && $validTime){
            E(Constant_Status::PINNACLE_SPORTS_NOT_OPEN);
        }

        $typeRow['lineup_sub_type'] = 0;
        if($typeRow['type'] == 1){//1v1
            $typeRow['lineup_type'] = Model_User_Lineup::LINEUP_TYPE_PINNACLE_SPORTS;
        }else if($typeRow['type'] == 2){//活动
            $typeRow['lineup_type'] = Model_User_Lineup::LINEUP_TYPE_PINNACLE_SPORTS_ACTIVITY;
            $typeRow['lineup_sub_type'] = $typeRow['id'];
        }else if($typeRow['type'] == 3){//3v3
            $typeRow['lineup_type'] = Model_User_Lineup::LINEUP_TYPE_PINNACLE_SPORTS_3V3;
        }else{
            E(Constant_Status::CONFIG_ERROR);
        }
        return $typeRow;
    }

    /*
     * 排行榜奖励预览
     */
    public function rankRewardList($typeId){
        $list = array();
        $rankType = Constant_Param::RANK_REWARD_TYPE_PINNACLE_SPORTS;
        if(empty($typeId)){
            $typeRow = [
                'id' => $typeId,
                'is_cross' => 1,
                'lineup_type' => Model_User_Lineup::LINEUP_TYPE_PINNACLE_SPORTS,
                'lineup_sub_type' => $typeId,
            ];
        }else{
            $typeRow = $this->getTypeRow($typeId, false);
        }

        $staticRankRewardList = Static_Data::getRankRewardList($rankType, $typeRow['id']);
        if(empty($staticRankRewardList)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $rankServerId = $typeRow['is_cross']?0:$this->serverId;
        $myPoints = $this->redis->getPlayerPinnacleSportsPointsInfo($rankServerId, $typeId, $this->batchNo, $this->uid);
        //我的排名
        $myRank = $this->redis->getPlayerPinnacleSportsRank($rankServerId, $typeId, $this->batchNo, $this->uid);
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
            'receive' => ['w'=>$this->rankRevenue[0], 'h'=>$this->rankRevenue[1]]
        );
        return $result;
    }

    /*
     * 积分排行榜列表
     */
    public function pointsRankList($typeId, $rankNum=0, $pageCount=20, $lastIndexRank=0){
        if(empty($typeId)){//总榜
            $typeRow = [
                'id' => $typeId,
                'is_cross' => 1,
                'type'=> 0,
                'lineup_type' => Model_User_Lineup::LINEUP_TYPE_PINNACLE_SPORTS,
                'lineup_sub_type' => $typeId,
            ];
        }else{
            $typeRow = $this->getTypeRow($typeId, false);
        }
        $rankServerId = $typeRow['is_cross']?0:$this->serverId;
        $rankType = Constant_Param::RANK_REWARD_TYPE_PINNACLE_SPORTS;

        $staticRankRewardList = Static_Data::getRankRewardList($rankType, $typeRow['id']);
        if(empty($staticRankRewardList)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $scoreLimits = [];
        $rankRewardList = [];
        $maxRank = 0;
        foreach ($staticRankRewardList as $rankReward) {
            $rewardDetail = Static_Data::getRewardDetailInfo($rankReward['reward_detail_id']);

            if($rankReward['max_rank'] > $maxRank) {
                $maxRank = $rankReward['max_rank'];
            }
            for($i = $rankReward['min_rank']; $i <= $rankReward['max_rank']; $i++) {
                $rankRewardList[$i] = ['id' => $rankReward['reward_detail_id'], 'rewards' => $rewardDetail];
                if(empty($scoreLimits[$i]) && !empty($rankReward['limit_num'])) {
                    $scoreLimits[$i] = $rankReward['limit_num'];
                }
            }
        }
        $rankList = $this->redis->getPlayerPinnacleSportsRankList($rankServerId, $typeId, $this->batchNo, -1, true);
        //获取排行最小限制
        $rankLimitList = array_values($scoreLimits);
        sort($rankLimitList);
        $minRankScore = current($rankLimitList);

        $myScore = $this->redis->getPlayerPinnacleSportsPointsInfo($rankServerId, $typeId, $this->batchNo, $this->uid);
        $list = $rankPlayerList = $playerRankList = [];
        $isLastPage = 1;
        $lastRank = 0;
        foreach ($rankRewardList as $rank => $rankReward) {
            $intScore = $scoreLimits[$rank] ?? $minRankScore;
            $minScore = $scoreLimits[$rank] ?? 0;
            $currentScore = $rankList ? (int)current($rankList) : 0;
            if($currentScore >= $minScore) {
                $intScore = $currentScore;
                foreach ($rankList as $playerId => $score) {
                    $playerRankList[$playerId] = $rank;
                    $rankPlayerList[$rank] = $playerId;
                    unset($rankList[$playerId]);
                    break;
                }
            }
            if($rank <= $lastIndexRank){
                continue;
            }
            if(count($list) < $pageCount){
                $list[] = [
                    'points' => $intScore,
                    'rank' => $rank,
                ];
                $lastRank = $rank;
            }else{
                $isLastPage = 0;
            }
        }

        $playerInfo = [];
        if (!isset($playerRankList[$this->uid])) {
            $playerRankList[$this->uid] = 0;
            $rankPlayerList[0] = $this->uid;
        }

        foreach ($list as &$item) {
            $itemPlayerInfo = [];
            $playerLineupInfo = [];
            if (!empty($rankPlayerList[$item['rank']])) {
                $playerPinnacleLineupInfo = $this->redis->getPlayerPinnacleSportsLineupInfo($rankPlayerList[$item['rank']], $typeRow['id'], ['lineup1_id','lineup2_id','lineup3_id']);
                for($i=1; $i<=3; $i++){
                    if(!empty($playerPinnacleLineupInfo['lineup'.$i.'_id'])) {
                        $playerLineupInfo[] = M('User_Lineup')->showLineupInfo($playerPinnacleLineupInfo['lineup' . $i . '_id']);
                    }
                    if($typeRow['type'] != self::TYPE3V3){//非3v3只要1个
                        break;
                    }
                }

                //玩家信息列表
                $itemPlayerInfo = M('User_Fight')->showPlayerInfo($rankPlayerList[$item['rank']], $typeRow['lineup_type'], $typeRow['lineup_sub_type']);
                if ($rankPlayerList[$item['rank']] == $this->uid) {
                    $playerInfo = $itemPlayerInfo;
                }
            }
            $item['player_lineup_info'] = $playerLineupInfo;
            $item['player_info'] = $itemPlayerInfo;
        }
        if (!$playerInfo) {
            $playerInfo = M('User_Fight')->showPlayerInfo($this->uid, $typeRow['lineup_type'], $typeRow['lineup_sub_type']);
        }

        //玩家单日匹配详情
        $myScore = $this->redis->getPlayerPinnacleSportsPointsInfo($rankServerId, $typeId, $this->batchNo, $this->uid);
        $myInfo = M('User_Fight')->showPlayerInfo($this->uid, $typeRow['lineup_type'], $typeRow['lineup_sub_type']);
        $playerPinnacleLineupInfo = $this->redis->getPlayerPinnacleSportsLineupInfo($this->uid, $typeRow['id'], ['lineup1_id','lineup2_id','lineup3_id']);
        $ability = 0;
        for($i=1; $i<=3; $i++){
            if(!empty($playerPinnacleLineupInfo['lineup'.$i.'_id'])) {
                $playerLineupInfo = M('User_Lineup')->showLineupInfo($playerPinnacleLineupInfo['lineup' . $i . '_id']);
                $ability += $playerLineupInfo['lineup_info']['ability']??0;
            }
        }
        $myInfo['ability'] = $ability;
        $myInfo['rank'] = $playerRankList[$this->uid];
        $myInfo['points'] = $myScore;
        $result = array(
            'last_index_id'=>$lastRank,
            'is_last_page'=>$isLastPage,
            'list' => !empty($rankNum) ? array_splice($list, 0 ,$rankNum) : $list,
            'my_info' => $myInfo,
        );
        return $result;
    }

    /**
     * 积分奖励列表
     * @return array[]
     * @throws Exception
     */
    public function getPointsReward($typeId) {
        $typeRow = $this->getTypeRow($typeId, false);

        $serverId = $typeRow['is_cross']?0:$this->serverId;
        $playerPoints = $this->redis->getPlayerPinnacleSportsPointsInfo($serverId, $typeId, $this->batchNo, $this->uid);

        $pointsRewardList = Static_Data::getPointsRewardList(Constant_Param::POINT_REWARD_TYPE_PINNACLE, $typeRow['id']);
        $rewardList = array();
        foreach ($pointsRewardList as $pointsRewardId) {
            $scoreRewardInfo = Static_Data::getPointsRewardInfo($pointsRewardId);

            $rewardInfo = Static_Data::getRewardDetailInfo($scoreRewardInfo['reward_detail_id']);
            if(!empty($rewardInfo)){
                $scoreRewardInfo['reward_info'] = tt_get_view_rewards($rewardInfo['awards']);
            }
            //is_receive 0已领 1不可领 2可领
            //获取玩家领取状态
            $scoreRewardInfo['is_receive'] = 1;
            //获取领奖记录
            $hasReceived = Redis('PointsReward')->getPlayerPointsRewardInfo($this->uid, 0, $this->batchNo, $pointsRewardId,['create_time']);
            if(!empty($hasReceived['create_time'])) {
                $scoreRewardInfo['is_receive'] = 0;
            } else {
                if($playerPoints >= $scoreRewardInfo['num']) {
                    $scoreRewardInfo['is_receive'] = 2;
                }
            }
            $rewardList[] = $scoreRewardInfo;
        }

        return array(
            'list' => $rewardList,
            'points' => $playerPoints,
        );
    }

    /**
     * 领取奖励
     * @param $pointsRewardId
     * @return array|int
     * @throws Exception
     */
    public function receivePointsReward($typeId, $pointsRewardId) {
        $this->addLock();
        $typeRow = $this->getTypeRow($typeId, false);
        $pointsRewardInfo = Static_Data::getPointsRewardInfo($pointsRewardId);
        if(empty($pointsRewardInfo)) {
            E(Constant_Status::CONFIG_ERROR);
        }
        if($pointsRewardInfo['type'] != Constant_Param::POINT_REWARD_TYPE_PINNACLE) {
            E(Constant_Status::PARAM_ERROR);
        }

        //获取领奖记录
        $hasReceived = Redis('PointsReward')->getPlayerPointsRewardInfo($this->uid, 0, $this->batchNo, $pointsRewardId, ['create_time']);
        if(!empty($hasReceived['create_time'])) {
            E(Constant_Status::REWARD_HAS_DRAW);
        }

        $serverId = $typeRow['is_cross']?0:$this->serverId;
        $playerPoints = $this->redis->getPlayerPinnacleSportsPointsInfo($serverId, $typeId, $this->batchNo, $this->uid);
        if($playerPoints < $pointsRewardInfo['num']) {
            E(Constant_Status::ACTIVITY_NOT_ENOUGH);
        }

        // 发奖励
        $exchange = array();
        $reward = Static_Data::getRewardDetailInfo($pointsRewardInfo["reward_detail_id"]);
        tt_reward_to_exchange($reward["awards"], $exchange);
        $exchangeResult = M("User_Player")->exchange($exchange);

        //添加领取奖励记录
        Redis('PointsReward')->savePlayerPointsReward($this->uid, 0, $this->batchNo,$pointsRewardId, ['num'=>1,'create_time' => tt_time()], $this->playerExpireTime);

        //红点
        M('User_Flag')->triggerFlag($this->uid, 'pinnacleSports');
        return array(
            'exchange' => $exchangeResult,
        );
    }

    /*
     * 任务奖励列表
     */
    public function taskRewardList($typeId, $flag = 0){
        $typeRow = $this->getTypeRow($typeId, false);

        $playerTotalInfo = $this->redis->getPlayerPinnacleSportsTotalInfo($this->uid, $typeRow['id'], $this->batchNo, ['win','num','points','max_streak_win', 'streak_win','reward_join_num','reward_win_num','reward_points','reward_win','reward_streak_win']);
        $num = (int) $playerTotalInfo['num'];
        $win = (int) $playerTotalInfo['win'];
        $points = (int) $playerTotalInfo['points'];
        $streakWin = (int) $playerTotalInfo['streak_win'];
        $maxStreakWin = (int) $playerTotalInfo['max_streak_win'];
        $rewardJoinNum = (int) $playerTotalInfo['reward_join_num']; //参与领奖次数
        $rewardWinNum = (int) $playerTotalInfo['reward_win_num'];//胜利领奖次数
        $streakWinRewardTimes = !empty($playerTotalInfo['reward_streak_win'])?json_decode($playerTotalInfo['reward_streak_win'], true):array();//最大连胜领奖
        $winRewardTimes = !empty($playerTotalInfo['reward_win'])?json_decode($playerTotalInfo['reward_win'], true):array();//最大连胜领奖
        $pointsRewardTimes = !empty($playerTotalInfo['reward_points'])?json_decode($playerTotalInfo['reward_points'], true):array();//最大连胜领奖

        /*
         * 循环任务，只能每个类型有1个
         */
        //1 每挑战次数奖励
        $tmpJoinReward = [];
        $rewardIds = Static_Data::getPinnacleTaskRewardList($typeId, self::PINNACLE_TASK_TYPE[1]);
        if($rewardIds){
            $tmpRewardId = current($rewardIds);
            $tmpRewardRow = Static_Data::getPinnacleTaskRewardRow($tmpRewardId);
            $tmpRewardRow['reward_times'] = $rewardJoinNum;
            $tmpRewardRow['left_times'] = $num - $rewardJoinNum * $tmpRewardRow['score'];
            $tmpRewardRow['left_reward_times'] = intval(($num  - $rewardJoinNum * $tmpRewardRow['score']) / $tmpRewardRow['score']);
            if($flag && $tmpRewardRow['left_reward_times'] > 0){
                return 1;
            }
            $rewardRow = Static_Data::getRewardDetailInfo($tmpRewardRow['reward_detail_id']);
            $tmpRewardRow['reward_info'] = tt_get_view_rewards($rewardRow['awards']);
            $tmpJoinReward[] = $tmpRewardRow;
        }

        //2 每胜利次数奖励
        $tmpWinReward = [];
        $rewardIds = Static_Data::getPinnacleTaskRewardList($typeId, self::PINNACLE_TASK_TYPE[2]);
        if($rewardIds){
            $tmpRewardId = current($rewardIds);
            $tmpRewardRow = Static_Data::getPinnacleTaskRewardRow($tmpRewardId);
            $tmpRewardRow['reward_times'] = $rewardWinNum;
            $tmpRewardRow['left_times'] = $win  - $rewardWinNum * $tmpRewardRow['score'];
            $tmpRewardRow['left_reward_times'] = intval(($win  - $rewardWinNum * $tmpRewardRow['score']) / $tmpRewardRow['score']);
            if($flag && $tmpRewardRow['left_reward_times'] > 0){
                return 1;
            }
            $rewardRow = Static_Data::getRewardDetailInfo($tmpRewardRow['reward_detail_id']);
            $tmpRewardRow['reward_info'] = tt_get_view_rewards($rewardRow['awards']);
            $tmpWinReward[] = $tmpRewardRow;
        }

        /*
         * 累计任务
         */
        $list = [];
        //3 最大连胜次数
        $rewardIds = Static_Data::getPinnacleTaskRewardList($typeId, self::PINNACLE_TASK_TYPE[3]);
        if($rewardIds){
            foreach($rewardIds as $rewardId){
                $row = Static_Data::getPinnacleTaskRewardRow($rewardId);
                $row['left_reward_times'] = 0;
                $row['left_times'] = $maxStreakWin;

                //未完成 未领奖
                $state = 1;//0已领 1不可领 2可领
                if($maxStreakWin && $row['score'] <= $maxStreakWin && !isset($streakWinRewardTimes[$row['id']])){
                    $row['left_reward_times'] = 1;
                    if($flag){
                        return 1;
                    }
                    //已完成 未领奖
                    $state = 2;
                }
                //已完成 已领奖
                if($maxStreakWin >= $row['score'] && isset($streakWinRewardTimes[$row['id']])){
                    $state = 0;
                }
                $row['is_receive'] = $state;
                $rewardRow = Static_Data::getRewardDetailInfo($row['reward_detail_id']);
                $row['reward_info'] = tt_get_view_rewards($rewardRow['awards']);

                //倒序
                $row['sort'] = intval($state . sprintf("%03d", 999 - $row['sort']));

                $list[] = $row;
            }
        }
        //4 积分
        $rewardIds = Static_Data::getPinnacleTaskRewardList($typeId, self::PINNACLE_TASK_TYPE[4]);
        if($rewardIds){
            foreach($rewardIds as $rewardId){
                $row = Static_Data::getPinnacleTaskRewardRow($rewardId);
                $row['left_reward_times'] = 0;
                $row['left_times'] = $points;

                //未完成 未领奖
                $state = 1;//0已领 1不可领 2可领
                if($points && $row['score'] <= $points && !isset($pointsRewardTimes[$row['id']])){
                    $row['left_reward_times'] = 1;
                    if($flag){
                        return 1;
                    }
                    //已完成 未领奖
                    $state = 2;
                }
                //已完成 已领奖
                if($points >= $row['score'] && isset($pointsRewardTimes[$row['id']])){
                    $state = 0;
                }
                $row['is_receive'] = $state;
                $rewardRow = Static_Data::getRewardDetailInfo($row['reward_detail_id']);
                $row['reward_info'] = tt_get_view_rewards($rewardRow['awards']);

                //倒序
                $row['sort'] = intval($state . sprintf("%03d", 999 - $row['sort']));

                $list[] = $row;
            }
        }
        //5 胜利次数
        $rewardIds = Static_Data::getPinnacleTaskRewardList($typeId, self::PINNACLE_TASK_TYPE[5]);
        if($rewardIds){
            foreach($rewardIds as $rewardId){
                $row = Static_Data::getPinnacleTaskRewardRow($rewardId);
                $row['left_reward_times'] = 0;
                $row['left_times'] = $win;

                //未完成 未领奖
                $state = 1;//0已领 1不可领 2可领
                if($win && $row['score'] <= $win && !isset($winRewardTimes[$row['id']])){
                    $row['left_reward_times'] = 1;
                    if($flag){
                        return 1;
                    }
                    //已完成 未领奖
                    $state = 2;
                }
                //已完成 已领奖
                if($win >= $row['score'] && isset($winRewardTimes[$row['id']])){
                    $state = 0;
                }
                $row['is_receive'] = $state;
                $rewardRow = Static_Data::getRewardDetailInfo($row['reward_detail_id']);
                $row['reward_info'] = tt_get_view_rewards($rewardRow['awards']);

                //倒序
                $row['sort'] = intval($state . sprintf("%03d", 999 - $row['sort']));

                $list[] = $row;
            }
        }

        if(!empty($list)){
            $list = tt_array_sort($list , 'sort' ,'SORT_DESC');
        }

        if($flag){
            return 0;
        }
        $result = array(
            'win'=>$win,
            'lose'=>$num - $win,
            'streak_win'=>$streakWin,
            'max_streak_win'=>$maxStreakWin,
            'loop_list' => [
                'join_reward'=>$tmpJoinReward,
                'win_reward'=>$tmpWinReward,
            ],
            'list' => $list
        );
        return $result;
    }

    /**
     * 领取任务奖励
     * @param $type
     * @return array|int
     * @throws Exception
     */
    public function receiveTaskReward($typeId, $taskRewardId=0){
        $this->addLock();
        $typeRow = $this->getTypeRow($typeId, false);

        $taskRewardRow = Static_Data::getPinnacleTaskRewardRow($taskRewardId);
        if(empty($taskRewardRow['state'])){
            E(Constant_Status::PARAM_ERROR);
        }

        $playerTotalInfo = $this->redis->getPlayerPinnacleSportsTotalInfo($this->uid, $typeRow['id'], $this->batchNo, ['win','num','points','max_streak_win', 'streak_win','reward_join_num','reward_win_num', 'reward_streak_win','reward_points','reward_win']);
        $leftTimes = 0;//领取次数
        $exchange = array();
        //组装数据
        switch ($taskRewardRow['type']){
            case self::PINNACLE_TASK_TYPE[1]://循环 挑战次数奖励
                $num = (int) $playerTotalInfo['num'];
                $rewardJoinTimes = (int) $playerTotalInfo['reward_join_num']; //参与领奖次数
                //参与奖, 剩余次数一次性领完
                $leftTimes = intval(($num  - $rewardJoinTimes * $taskRewardRow['score']) / $taskRewardRow['score']);
                if($leftTimes <= 0){
                    E(Constant_Status::PINNACLE_MATCH_NOT_JOIN);
                }
                $rewardDetailInfo = Static_Data::getRewardDetailInfo($taskRewardRow['reward_detail_id']);
                tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange, $leftTimes);
                $this->redis->incrPlayerPinnacleSportTotalInfo($this->uid, $typeRow['id'], $this->batchNo, 'reward_join_num', $leftTimes, $this->playerExpireTime);
                break;
            case self::PINNACLE_TASK_TYPE[2]://循环 胜利次数奖励
                $win = (int) $playerTotalInfo['win'];
                $rewardWinTimes = (int) $playerTotalInfo['reward_win_num'];//胜利领奖次数
                //剩余可领奖次数
                $leftTimes = intval(($win  - $rewardWinTimes * $taskRewardRow['score']) / $taskRewardRow['score']);
                if($leftTimes <= 0){
                    E(Constant_Status::PINNACLE_MATCH_NOT_JOIN);
                }
                $rewardDetailInfo = Static_Data::getRewardDetailInfo($taskRewardRow['reward_detail_id']);
                tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange, $leftTimes);
                $this->redis->incrPlayerPinnacleSportTotalInfo($this->uid, $typeRow['id'], $this->batchNo, 'reward_win_num', $leftTimes, $this->playerExpireTime);
                break;
            case self::PINNACLE_TASK_TYPE[3]://累计连胜奖励
                $maxStreakWin = (int) $playerTotalInfo['max_streak_win'];
                $streakWinRewardTimes = !empty($playerTotalInfo['reward_streak_win'])?json_decode($playerTotalInfo['reward_streak_win'], true):array();//最大连胜领奖
                //今日最大连胜次数
                if(!$maxStreakWin || $maxStreakWin < $taskRewardRow['score']){
                    E(Constant_Status::PINNACLE_MATCH_NOT_JOIN);
                }
                //已领奖
                if(isset($streakWinRewardTimes[$taskRewardRow['id']])){
                    E(Constant_Status::REWARD_HAS_DRAW);
                }

                $leftTimes = 1;
                $rewardDetailInfo = Static_Data::getRewardDetailInfo($taskRewardRow['reward_detail_id']);
                tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
                $streakWinRewardTimes[$taskRewardRow['id']] = $taskRewardRow['id'];
                $this->redis->savePlayerPinnacleSportTotalInfo($this->uid, $typeRow['id'], $this->batchNo, ['reward_streak_win' => json_encode($streakWinRewardTimes)], $this->playerExpireTime);
                break;
            case self::PINNACLE_TASK_TYPE[4]://累计积分奖励
                $points = (int) $playerTotalInfo['points'];
                $pointsTimes = !empty($playerTotalInfo['reward_points'])?json_decode($playerTotalInfo['reward_points'], true):array();//最大连胜领奖
                //积分
                if($points < $taskRewardRow['score']){
                    E(Constant_Status::PINNACLE_MATCH_POINTS_NOT);
                }

                //已领奖
                if(isset($pointsTimes[$taskRewardRow['id']])){
                    E(Constant_Status::REWARD_HAS_DRAW);
                }

                $leftTimes = 1;
                $rewardDetailInfo = Static_Data::getRewardDetailInfo($taskRewardRow['reward_detail_id']);
                tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
                $pointsTimes[$taskRewardRow['id']] = $taskRewardRow['id'];
                $this->redis->savePlayerPinnacleSportTotalInfo($this->uid, $typeRow['id'], $this->batchNo, ['reward_points' => json_encode($pointsTimes)], $this->playerExpireTime);
                break;
            case self::PINNACLE_TASK_TYPE[5]://胜利次数奖励
                $wins = (int) $playerTotalInfo['win'];
                $pointsTimes = !empty($playerTotalInfo['reward_win'])?json_decode($playerTotalInfo['reward_win'], true):array();//最大连胜领奖
                //胜利次数
                if($wins < $taskRewardRow['score']){
                    E(Constant_Status::PINNACLE_MATCH_NOT_JOIN);
                }

                //已领奖
                if(isset($pointsTimes[$taskRewardRow['id']])){
                    E(Constant_Status::REWARD_HAS_DRAW);
                }

                $leftTimes = 1;
                $rewardDetailInfo = Static_Data::getRewardDetailInfo($taskRewardRow['reward_detail_id']);
                tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
                $pointsTimes[$taskRewardRow['id']] = $taskRewardRow['id'];
                $this->redis->savePlayerPinnacleSportTotalInfo($this->uid, $typeRow['id'], $this->batchNo, ['reward_win' => json_encode($pointsTimes)], $this->playerExpireTime);
                break;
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
        //红点
        M('User_Flag')->triggerFlag($this->uid, 'pinnacleSports');
        //日志库记录领奖详情
        M('Common_Tracer')->trace(Model_Common_Tracer::RECEIVE_PINNACLE_REWARD , $this->uid , $leftTimes , $taskRewardId);
        return $result;
    }

    /**
     * 一键领取任务奖励
     * @return array
     * @throws Exception
     */
    public function oneKeyReceiveTaskReward($typeId){
        $this->addLock();
        $typeRow = $this->getTypeRow($typeId, false);

        $playerTotalInfo = $this->redis->getPlayerPinnacleSportsTotalInfo($this->uid, $typeRow['id'], $this->batchNo, ['win','num','points','max_streak_win', 'streak_win','reward_join_num','reward_win_num', 'reward_streak_win','reward_points','reward_win']);

        $num = (int) $playerTotalInfo['num'];
        $win = (int) $playerTotalInfo['win'];
        $points = (int)$playerTotalInfo['points'];
        $streakWin = (int) $playerTotalInfo['streak_win'];
        $maxStreakWin = (int)$playerTotalInfo['max_streak_win'];
        $rewardJoinTimes = (int) $playerTotalInfo['reward_join_num']; //参与领奖次数
        $rewardWinTimes = (int) $playerTotalInfo['reward_win_num'];//胜利领奖次数
        $streakWinRewardTimes = !empty($playerTotalInfo['reward_streak_win'])?json_decode($playerTotalInfo['reward_streak_win'], true):array();//最大连胜领奖
        $winRewardTimes = !empty($playerTotalInfo['reward_win'])?json_decode($playerTotalInfo['reward_win'], true):array();//胜利领奖
        $pointsRewardTimes = !empty($playerTotalInfo['reward_points'])?json_decode($playerTotalInfo['reward_points'], true):array();//积分领奖
        $exchange = [];

        /*
         * 循环奖励（各类型只能配一个）
         */
        //1 每参与次数
        $taskRewardIds = Static_Data::getPinnacleTaskRewardList($typeId, self::PINNACLE_TASK_TYPE[1]);
        if(!empty($taskRewardIds)) {
            $taskRewardId = current($taskRewardIds);
            $taskRewardRow = Static_Data::getPinnacleTaskRewardRow($taskRewardId);
            if(!empty($taskRewardRow['state'])){
                //可领取次数
                $receiveTimes = intval(($num  - $rewardJoinTimes * $taskRewardRow['score']) / $taskRewardRow['score']);
                if($receiveTimes > 0){
                    //累加领取次数
                    $this->redis->incrPlayerPinnacleSportTotalInfo($this->uid, $typeId, $this->batchNo, 'reward_join_num', $receiveTimes, $this->playerExpireTime);

                    //发奖
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($taskRewardRow['reward_detail_id']);
                    tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange, $receiveTimes);
                }
            }
        }

        //2 每胜利次数
        $taskRewardIds = Static_Data::getPinnacleTaskRewardList($typeId, self::PINNACLE_TASK_TYPE[2]);
        if(!empty($taskRewardIds)) {
            $taskRewardId = current($taskRewardIds);
            $taskRewardRow = Static_Data::getPinnacleTaskRewardRow($taskRewardId);
            if(!empty($taskRewardRow['state'])){
                //可领取次数
                $receiveTimes = intval(($win  - $rewardWinTimes * $taskRewardRow['score']) / $taskRewardRow['score']);
                if($receiveTimes > 0){
                    //累加胜利次数
                    $this->redis->incrPlayerPinnacleSportTotalInfo($this->uid, $typeId, $this->batchNo, 'reward_win_num', $receiveTimes, $this->playerExpireTime);

                    //发奖
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($taskRewardRow['reward_detail_id']);
                    tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange, $receiveTimes);
                }
            }
        }

        //3 连胜奖励
        $taskRewardIds = Static_Data::getPinnacleTaskRewardList($typeId, self::PINNACLE_TASK_TYPE[3]);
        if(!empty($taskRewardIds)) {
            foreach ($taskRewardIds as $taskRewardId){
                $taskRewardRow = Static_Data::getPinnacleTaskRewardRow($taskRewardId);
                if(empty($taskRewardRow['state'])){
                    continue;
                }
                //满足领取条件且未领取的
                if ($maxStreakWin && $taskRewardRow['score'] <= $maxStreakWin && !isset($streakWinRewardTimes[$taskRewardRow['id']])) {
                    $streakWinRewardTimes[$taskRewardRow['id']] = $taskRewardRow['id'];
                    //发奖
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($taskRewardRow['reward_detail_id']);
                    tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
                }
            }
        }
        //4 积分奖励
        $taskRewardIds = Static_Data::getPinnacleTaskRewardList($typeId, self::PINNACLE_TASK_TYPE[4]);
        if(!empty($taskRewardIds)) {
            foreach ($taskRewardIds as $taskRewardId){
                $taskRewardRow = Static_Data::getPinnacleTaskRewardRow($taskRewardId);
                if(empty($taskRewardRow['state'])){
                    continue;
                }
                //满足领取条件且未领取的
                if ($points && $taskRewardRow['score'] <= $points && !isset($pointsRewardTimes[$taskRewardRow['id']])) {
                    $pointsRewardTimes[$taskRewardRow['id']] = $taskRewardRow['id'];
                    //发奖
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($taskRewardRow['reward_detail_id']);
                    tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
                }
            }
        }
        //5 胜利次数奖励
        $taskRewardIds = Static_Data::getPinnacleTaskRewardList($typeId, self::PINNACLE_TASK_TYPE[5]);
        if(!empty($taskRewardIds)) {
            foreach ($taskRewardIds as $taskRewardId){
                $taskRewardRow = Static_Data::getPinnacleTaskRewardRow($taskRewardId);
                if(empty($taskRewardRow['state'])){
                    continue;
                }
                //满足领取条件且未领取的
                if ($win && $taskRewardRow['score'] <= $win && !isset($winRewardTimes[$taskRewardRow['id']])) {
                    $winRewardTimes[$taskRewardRow['id']] = $taskRewardRow['id'];
                    //发奖
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($taskRewardRow['reward_detail_id']);
                    tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
                }
            }
        }
        foreach (['reward_streak_win'=>$streakWinRewardTimes, 'reward_points'=>$pointsRewardTimes, 'reward_win'=>$winRewardTimes] as $field => $rewardTimes){
            if(!empty($rewardTimes)){
                $this->redis->savePlayerPinnacleSportTotalInfo($this->uid, $typeId, $this->batchNo, [$field=>json_encode($rewardTimes)], $this->playerExpireTime);
            }
        }
        if(empty($exchange)){
            E(Constant_Status::REWARD_HAS_DRAW);
        }

        $exchangeResult = M('User_Player')->exchange($exchange);

        //红点
        M('User_Flag')->triggerFlag($this->uid, 'pinnacleSports');
        $result = array(
            'exchange' =>$exchangeResult,
        );
        return $result;
    }

    /*
     * 红点计算
     */
    public function queuePinnacleSportsRed($typeId=0, $detail=0, $passport=1){
        $map = [];
        $flag = 0;
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_PINNACLE_SPORTS)) {
            return ['pinnacle_sports'=>$flag];
        }
        if(!$flag){
            //是否有免费次数
            $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_PINNACLES_SPORTS, true);
            //剩余挑战次数
            list($freeNum, $fightNum, $allNum) = $this->getFreeNum();
            if($freeNum > 0){//存在免费
                $flag = 1;
                //$flag['free_num'] = 1;
            }
        }

        if(!$flag){
            //能否战斗，且未达到上限,有点怪不给红点了
            /*$playerItemNum = M('User_PlayerBag')->getItemNum($config['cost_item_id']);
            if($playerItemNum >= $config['cost_num'] && $fightNum < $allNum){
                $flag = 1;
                //$flag['fight_num'] = 1;
            }*/
        }

        if(!$flag && $passport){
            //通行证是否存在未领取
            $passportRed = M('User_PassportCommon')->getRed(Model_User_PassportCommon::TYPE_PASSPORT);
            if($passportRed){
                $flag = 1;
            }
        }

        if(!$flag){
            //奖励
            if(empty($typeId)){
                $typeIds = Static_Data::getPinnacleSportsTypeList();
            }else{
                $typeIds = [$typeId];
            }
            foreach ($typeIds as $tmpTypeId){
                $all[$tmpTypeId] = [];
                $typeRow = $this->getTypeRow($tmpTypeId, false);
                if(!empty($typeRow['functions_id'])) {
                    $functionRow = Static_Data::getFunctionRow($typeRow['functions_id']);
                    if (!M('User_Function')->isOpen($functionRow['identify'])) {
                        continue;
                    }
                }

                $playerTotalInfo = $this->redis->getPlayerPinnacleSportsTotalInfo($this->uid, $typeRow['id'], $this->batchNo, ['win','num','points','max_streak_win', 'streak_win','reward_join_num','reward_win_num', 'reward_streak_win','reward_points','reward_win']);

                //积分奖励
                $serverId = $typeRow['is_cross']?0:$this->serverId;
                $playerPoints = $this->redis->getPlayerPinnacleSportsPointsInfo($serverId, $tmpTypeId, $this->batchNo, $this->uid);

                $pointsRewardList = Static_Data::getPointsRewardList(Constant_Param::POINT_REWARD_TYPE_PINNACLE, $typeRow['id']);
                foreach ($pointsRewardList as $pointsRewardId) {
                    $scoreRewardInfo = Static_Data::getPointsRewardInfo($pointsRewardId);

                    //获取玩家领取状态
                    //获取领奖记录
                    $hasReceived = Redis('PointsReward')->getPlayerPointsRewardInfo($this->uid, 0, $this->batchNo, $pointsRewardId,['create_time']);
                    if(empty($hasReceived['create_time'])) {
                        if($playerPoints >= $scoreRewardInfo['num']) {
                            $flag = 1;
                            if($detail){
                                $map['points'] = $flag;
                            }
                            break;
                        }
                    }
                }

                //积分任务
                $num = (int) $playerTotalInfo['num'];
                $win = (int) $playerTotalInfo['win'];
                $rewardJoinTimes = (int) $playerTotalInfo['reward_join_num']; //参与领奖次数
                $rewardWinTimes = (int) $playerTotalInfo['reward_win_num']; //胜利领奖次数
                $pointsRewardTimes = json_decode($playerTotalInfo['reward_points'], true); //积分领奖次数
                $winRewardTimes = json_decode($playerTotalInfo['reward_win'], true); //胜利领奖次数

                foreach([self::PINNACLE_TASK_TYPE[1]=>'reward_join_times', self::PINNACLE_TASK_TYPE[2]=>'reward_win_times',self::PINNACLE_TASK_TYPE[4]=>['points','pointsRewardTimes','reward_points'], self::PINNACLE_TASK_TYPE[5]=>['win','winRewardTimes','reward_win']] as $type=>$field){
                    $taskRewardIds = Static_Data::getPinnacleTaskRewardList($tmpTypeId, $type);
                    if(empty($taskRewardIds)) {
                        continue;
                    }
                    if(in_array($type, [self::PINNACLE_TASK_TYPE[1], self::PINNACLE_TASK_TYPE[2]])){
                        $taskRewardId = current($taskRewardIds);
                        $taskRewardRow = Static_Data::getPinnacleTaskRewardRow($taskRewardId);
                        if(empty($taskRewardRow['state'])){
                            continue;
                        }
                        if($type == self::PINNACLE_TASK_TYPE[1]){
                            $receiveNum = $rewardJoinTimes;
                            $nums = $num;
                        }else{
                            $nums = $win;
                            $receiveNum = $rewardWinTimes;
                        }

                        //可领取次数
                        $receiveTimes = intval(($nums  - $receiveNum * $taskRewardRow['score']) / $taskRewardRow['score']);
                        if($receiveTimes > 0){
                            $flag = 1;
                            if($detail){
                                $map['task'] = $flag;
                            }
                            break;
                        }

                    }else{
                        list($f, $key, $fie) = $field;
                        $num = (int)$playerTotalInfo[$f];
                        foreach ($taskRewardIds as $taskRewardId){
                            $taskRewardRow = Static_Data::getPinnacleTaskRewardRow($taskRewardId);
                            if(empty($taskRewardRow['state'])){
                                continue;
                            }
                            //满足领取条件且未领取的
                            if ($num && $taskRewardRow['score'] <= $num && !isset($$key[$taskRewardRow['id']])) {
                                $flag = 1;
                                if($detail){
                                    $map['task'] = $flag;
                                }
                                break 2;
                            }
                        }
                    }
                }
            }
        }

        if($detail){
            return ['pinnacle_sports_map'=>$map,'pinnacle_sports'=>1];
        }

    	M('User_Flag')->setPlayerFlag(['pinnacle_sports' => $flag]);
    	Redis()->commitMulti();
        return ['pinnacle_sports' => $flag];
    }

    /*
     * 榜单结算
     */
    public function cronPinnacleSportsRankReward(){
        $week = tt_monday_date_format();
        //周日23点结算
        if(!(date('N') == $this->rankRevenue[0] && date('H') == $this->rankRevenue[1])){
            return false;
        }

        $serverList = Static_Data::getOpenServerList(0);//全服排行榜不发奖励
        $typeIds = Static_Data::getPinnacleSportsTypeList();
        foreach ($typeIds as $typeId){
            $typeRow = Static_Data::getPinnacleSportsTypeInfo($typeId);
            if($typeRow['is_cross']){
                array_push($serverList, ['id'=>0]);//追加跨服
            }

            $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_PINNACLE_SPORTS, $typeId);
            if(empty($staticRankRewardList)) {
                return true;
            }
            foreach ($serverList as $serverInfo) {
                list($rankRewardList, $messageList, $scoreLimits, $baseMessageId) = M('User_Rank')->getRankRewardList($staticRankRewardList);
                //当天只能执行一次,加锁处理
                $lockKey = tt_create_rkey(['LOCK_PINNACLES_RANK_REWARD', $serverInfo['id'],$typeId, date("YmdH")]);
                $lockResult = $this->addLock($lockKey, 86400 * 2, false);
                if(!$lockResult) {
                    continue;
                }
                $rank = 0;

                $rankList = $this->redis->getPlayerPinnacleSportsRankList($serverInfo['id'], $typeId, $week, -1, true);
                if(empty($rankList)) {
                    continue;
                }
                foreach ($rankList as $playerId => $score) {
                    //玩家已有的值
                    $intScore = (int)$score;
                    foreach ($rankRewardList as $rank => $rankMessageId){
                        unset($rankRewardList[$rank]);
                        //对应名次的限制条件
                        $rankLimitNum = !empty($scoreLimits[$rank]) ? $scoreLimits[$rank] : 0;
                        //上榜的玩家才有额外奖励(并且积分要大于系统配置的限制次数)
                        if ($intScore >= $rankLimitNum) {
                            M('User_Message')->setPlayerId($playerId);
                            if ($this->serverId == $serverInfo['id'] || $serverInfo['id']==0) {
                                $messageIds = [$rankMessageId];
                                if ($baseMessageId) {
                                    $messageIds[] = $baseMessageId;
                                }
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
            }
            Redis()->commitMulti();
        }
        return true;
    }

    /*
     * 释放阵容
     */
    public function pinnacleSportsRelease(){
        $typeIds = Static_Data::getPinnacleSportsTypeList();
        foreach ($typeIds as $id){
            $typeRow = Static_Data::getPinnacleSportsTypeInfo($id);
            if($typeRow['type'] == self::TYPE1V1_SP){//释放活动类型的阵容
                $lockKey = tt_create_rkey(['LOCK_PINNACLES_RELEASE', $this->uid, $id, date('YmdH')]);
                $lockResult = $this->addLock($lockKey, 3600);
                if(!$lockResult) {
                    continue;
                }
                $playerPinnacleInfo = $this->redis->getPlayerPinnacleSportsLineupInfo($this->uid, $id, ['create_time', 'lineup1_id', 'lineup2_id', 'lineup3_id']);
                if(!empty($playerPinnacleInfo['create_time'])){
                    $weekTime = strtotime(tt_monday_date_format());
                    if($playerPinnacleInfo['create_time'] < $weekTime){//上次的阵容
                        $this->redis->savePlayerPinnacleSportsLineupInfo($this->uid, $id, ['create_time'=>0, 'lineup1_id'=>0, 'lineup2_id'=>0, 'lineup3_id'=>0], $this->playerExpireTime);
                        for($i=1; $i<=3; $i++){
                            if(!empty($playerPinnacleInfo['lineup'.$i.'_id'])){
                                Redis('Lineup')->triggerReleaseLineup($this->uid, $playerPinnacleInfo['lineup'.$i.'_id']);
                            }
                        }
                    }
                }

                //存在特殊0subtype释放，不应该出现
                $lineupInfo = Redis('Lineup')->getPlayerLineupTypeInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_PINNACLE_SPORTS_ACTIVITY, 0, ['lineup_id']);
                if(!empty($lineupInfo['lineup_id'])){
                    Redis('Lineup')->triggerReleaseLineup($this->uid, $lineupInfo['lineup_id']);
                }
            }
        }
    }
}

