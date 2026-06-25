<?php

/**
 * 巅峰之路 Tower
 */
class Model_User_Tower extends Model_User_Base{

    /**
     * 前端显示爬塔层数
     */
    const PAGE_NUM = 9;

    /**
     * 随机出的Buff数量
     */
    const RANDOM_BUFF_NUM = 3;

    function buildDao() {

    }

    /** @var Model_Redis_Tower $redis */
    private $redis;
    public function __construct()
    {
        parent::__construct();
        $this->redis = Redis('Tower');
    }

    /**
     * 爬塔分页
     * @return array|int
     * @throws Exception
     */
    public function getTowerList(){
        $towerList = Static_Data::getTowerList();
        $playerTowerInfo = $this->redis->getPlayerTower($this->uid, ['last_tower_id']);
        //获取玩家爬塔信息
        $playerTowerBatchInfo = $this->redis->getPlayerTowerBatch($this->uid, date('Ymd'), ['last_floor', 'last_tower_id', 'tower_buff_list', 'filter_floor']);
        $currentTowerId = (int)$playerTowerBatchInfo['last_tower_id'];
        if(empty($currentTowerId)){
            $currentTowerId = current($towerList)[0];
        }
        $towerInfo = Static_Data::getTowerInfo($currentTowerId);

        //玩家所在章节
        $chapterList = Static_Data::getTowerChapterList();
        $playerChapterRow = current($chapterList);
        if(empty($towerInfo['next_id'])){//没有下一级
            $playerChapterRow = end($chapterList);
        }
        $playerPreChapterRow = [];
        foreach ($chapterList as $idx => $chapterRow){
            if($chapterRow['max_tower_id'] >= $towerInfo['next_id'] && !empty($towerInfo['next_id'])){
                $playerChapterRow = $chapterRow;
                $playerPreChapterRow = $chapterList[$idx-1]??[];//上一个章节
                break;
            }
        }
        $nextTowerInfo = array();
        if(!empty($towerInfo['next_id'])) {
            $nextTowerInfo = Static_Data::getTowerInfo($towerInfo['next_id']);
        }
        $index = 1;
        $list = $buffIds = array();
        //列表（只显示最近9层）
        foreach ($towerList as $floor => $ids) {
            $floorMaxId = max($ids);
            if($floorMaxId > $playerChapterRow['max_tower_id'] || (!empty($playerPreChapterRow) && $floorMaxId <= $playerPreChapterRow['max_tower_id'])) {//只显示当前章节的
                continue;
            }
            if($floor < $playerTowerBatchInfo['last_floor']-4){
                continue;
            }
            if($index > self::PAGE_NUM) {
                break;
            }

            foreach ($ids as $towerId) {
                $staticTowerInfo = Static_Data::getTowerInfo($towerId);
                //is_current == 1 就是已通过 2 要挑战 3未通关
                $staticTowerInfo['is_current'] = 3;
                if($towerId <= $currentTowerId) {
                    $staticTowerInfo['is_current'] = 1;
                }

                if(empty((int)$playerTowerBatchInfo['last_tower_id'])) {
                    if($currentTowerId == $towerId) {
                        $staticTowerInfo['is_current'] = 2;
                    }
                } else {
                    if($towerInfo['next_id'] == $towerId) {
                        $staticTowerInfo['is_current'] = 2;
                    }
                }

                $staticTowerInfo['is_old'] = 0;
                if((int)$playerTowerInfo['last_tower_id'] >= $towerId){
                    $staticTowerInfo['is_old'] = 1;
                }
                $list[$floor]['tower_info'][] = $staticTowerInfo;
            }

            $list[$floor]['is_buff_floor'] = 0;
            //层级buff
            $towerBuffList = Static_Data::getTowerBuffList($floor);
            if(!empty($towerBuffList)){
                $list[$floor]['is_buff_floor'] = 1;
            }

            //推荐战力（取该层某个有NPC的关卡）
            $recommendedPower = 0;
            foreach ($ids as $tid) {
                $towerNpc = Static_Data::getTowerNpcInfo($tid);
                if (!empty($towerNpc['npc_id'])) {
                    $recommendedPower = $this->_getNpcLineupAbility($tid);
                    break;
                }
            }
            $list[$floor]['recommended_power'] = $recommendedPower;

            //is_lock 1已解锁 2当前 3未解锁
            if(empty($nextTowerInfo['floor'])) {
                $list[$floor]['is_lock'] = 1;
            } else {
                if($floor < $nextTowerInfo['floor']) {
                    $list[$floor]['is_lock'] = 1;
                } else if($floor == $nextTowerInfo['floor']) {
                    $list[$floor]['is_lock'] = 2;
                } else {
                    $list[$floor]['is_lock'] = 3;
                }
            }
            $index ++;
        }

        //扫荡
        list($isSwept, $sweptTowerId) = $this->swept();

        $maxTowerInfo = Static_Data::getTowerInfo($sweptTowerId);

        //获取buff属性列表
        if(!empty($playerTowerBatchInfo['tower_buff_list'])) {
            $buffIds = json_decode($playerTowerBatchInfo['tower_buff_list'], true);
        }

        $towerBuffIds = [];
        //待选择的buff所在的层的最大关卡ID集合
        $towerList = Static_Data::getTowerList();
        $buffFloorIds = Static_Data::getTowerBuffFloorIds();
        foreach ($buffFloorIds as $buffFloor){
            if($buffFloor > (int)$playerTowerBatchInfo['filter_floor'] && $buffFloor <= (int)$playerTowerBatchInfo['last_floor']){
                //buff层所在的最大关卡id
                $towerBuffIds[] = max($towerList[$buffFloor]);
            }
        }

        return array(
            'list'            => $list,
            'buff_num'        => count($buffIds),
            'is_swept'        => $isSwept,
            'max_floor_tower_info'  => $maxTowerInfo,
            'end_time'        => strtotime(tt_monday_date_format(1)),
            'tower_buff_ids' => $towerBuffIds,
            'chapter_info' => $playerChapterRow,
        );
    }

    /**
     * 扫荡
     * @return array[]
     * @throws Exception
     */
    public function towerSwept() {
        $this->addLock();
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_TOWER)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $nowTime = tt_time();

        list(, $sweptTowerId, $sweptFloor) = $this->swept();
        if(empty($sweptFloor)){
            E(Constant_Status::TOWER_FLOOR_SWEPT_REWARD_NOT_EXIST);
        }

        $playerTowerBatchInfo = $this->redis->getPlayerTowerBatch($this->uid, date('Ymd'), ['create_time','last_tower_id']);
        if(!empty($playerTowerBatchInfo['create_time'])){//必须先扫荡
            E(Constant_Status::TOWER_NOT_HAS_SWEPT);
        }

        //--1设置爬塔批次记录
        $towerBatchData = [
            'last_floor' => $sweptFloor,
            'last_tower_id' => $sweptTowerId,
            'create_time' => $nowTime,
        ];
        $this->redis->setPlayerTowerBatch($this->uid, date('Ymd'), $towerBatchData, $this->playerExpireTime);

        //--2 发放层级奖励:策划：只需要发放当前层奖励
        $sweptRewardRow = Static_Data::getTowerSweptRewardRow($sweptFloor);
        if(empty($sweptRewardRow['state'])){
           E(Constant_Status::CONFIG_ERROR);
        }
        $rewardRow = Static_Data::getRewardDetailInfo($sweptRewardRow['reward_detail_id']);
        if(empty($rewardRow)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //触发红点
        M('User_Flag')->triggerFlag($this->uid, 'tower');

        $exchange = [];
        tt_reward_to_exchange($rewardRow['awards'], $exchange);
        $result = M('User_Player')->exchange($exchange);

        return array(
            'exchange' => $result,
        );
    }

    /**
     * [sweptTowerReward 扫荡奖励列表展示]
     */
    public function sweptTowerReward(){
        $sweepRewardList = Static_Data::getTowerSweptRewardList();
        if(!empty($sweepRewardList)){
            $playerTowerInfo = $this->redis->getPlayerTower($this->uid, ['last_floor']);
            foreach ($sweepRewardList as &$sweepRewardRow){
                $sweepRewardRow['is_over'] = 0;//是否通关 0否 1是
                if((int)$playerTowerInfo['last_floor'] >= $sweepRewardRow['floor']){
                    $sweepRewardRow['is_over'] = 1;
                }
                $rewardRow = Static_Data::getRewardDetailInfo($sweepRewardRow['reward_detail_id']);
                $sweepRewardRow['reward_info'] = tt_get_view_rewards($rewardRow['awards']);
            }
        }
        return $sweepRewardList;
    }


    /**
     * @desc 获取关卡详情（NPC阵容）
     * @param $towerId
     * @return array
     * @throws Exception
     */
    public function getTowerInfo($towerId){
        $towerRow = Static_Data::getTowerInfo($towerId);
        if(empty($towerRow['state'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $towerNpcInfo = Static_Data::getTowerNpcInfo($towerId);
        if(empty($towerNpcInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $lineupModel = M('User_Lineup');

        //获取npc阵容信息
        $npcLineupInfo = $lineupModel->getNPCLineup($towerNpcInfo['npc_id'], [], $towerNpcInfo['npc_float_attr_num']);

        return array(
            'npc_lineup_info' => $npcLineupInfo,
            'tower_npc_info' => $towerNpcInfo,
            'recommended_power' => (int)($npcLineupInfo['ability'] ?? 0),
        );
    }


    /**
     * @desc 关卡战斗
     * @param $towerId
     * @return array
     * @throws Exception
     */
    public function towerFight($towerId){
        $this->addLock();
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_TOWER)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        list($isSwept, $sweptTowerId) = $this->swept();
        if($towerId <= $sweptTowerId){
            E(Constant_Status::TOWER_FLOOR_PRE_SWEPT);
        }

        //获取玩家爬塔信息
        $playerTowerBatchInfo = $this->redis->getPlayerTowerBatch($this->uid, date('Ymd'), ['last_floor','last_tower_id']);
        //获取当前关卡是否挑战过
        if($towerId <= (int)$playerTowerBatchInfo['last_tower_id']) {
            E(Constant_Status::STAGE_HAS_FIGHT);
        }

        $towerList = Static_Data::getTowerList();

        if(empty($playerTowerBatchInfo['last_tower_id'])) {
            $nextTowerId = current($towerList)[0];
        } else {
            $info = Static_Data::getTowerInfo($playerTowerBatchInfo['last_tower_id']);
            if(empty($info['next_id'])) {
                E(Constant_Status::TOWER_ALL_PASS);
            }
            $nextTowerId = $info['next_id'];
        }
        if($towerId != $nextTowerId) {
            E(Constant_Status::MUST_REFRESH);
        }

        $info = Static_Data::getTowerInfo($towerId);
        if(empty($info['state'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        //模式是否匹配
        $towerNpcInfo = Static_Data::getTowerNpcInfo($towerId);

        //阵容
        $lineupInfo = M('User_Lineup')->checkLineup(Model_User_Lineup::LINEUP_TYPE_SEASON);
        $lineupId = $lineupInfo['lineup_id'];

        /** @var Model_User_Fight $fightModel */
        $fightModel = M('User_Fight');
        $staticNpcInfo = Static_Data::getNpcInfo($towerNpcInfo['npc_id']);
        $showHost = $fightModel->showNpcInfo($towerNpcInfo['npc_id'], $staticNpcInfo['team_id'], ['float_attr_num' => $towerNpcInfo['npc_float_attr_num']]);

        $showGuest = $fightModel->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);

        //战斗
        $protectParam = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FIGHT_PROTECT, true);
        $protectInfo = array();
        if(!empty($protectParam[Model_User_Fight::FIGHT_TYPE_TOWER])){
            //爬塔前N层，保护玩家N场
            if($info['floor'] <= $protectParam[Model_User_Fight::FIGHT_TYPE_TOWER]['no']){
                //保护主场玩家
                $protectInfo = array(
                    //0=不保护 1=保护主队 2=保护客队
                    'protect_side'=>2,
                    'protect_num'=>$protectParam[Model_User_Fight::FIGHT_TYPE_TOWER]['num'],
                );
            }
        }
        $fightResult = $fightModel->fight(Model_User_Fight::FIGHT_TYPE_TOWER, 0, [0, $towerNpcInfo['npc_id']], [$lineupId, 0], $showHost, $showGuest, false, 0, $protectInfo);
        //战斗失败
        if (!isset($fightResult['status']) || $fightResult['status'] != 1){
            E(Constant_Status::FIGHT_FAIL);
        }

        $matchInfo = array(
            'report_id'     => $fightResult['match_live']['report_id'],
            'host_score'    => $fightResult['match_live']['host_score'],
            'guest_score'   => $fightResult['match_live']['guest_score'],
            'host_ability'  => $fightResult['host_team']['show_team']['team_ability'],
            'guest_ability' => $fightResult['guest_team']['show_team']['team_ability'],
            'host_player'   => $showHost,
            'guest_player'  => $showGuest,
            'host_offense_tactic' => $fightResult['host_offense_tactic'] ?? 0,
            'host_defense_tactic' => $fightResult['host_defense_tactic'] ?? 0,
            'guest_offense_tactic' => $fightResult['guest_offense_tactic'] ?? 0,
            'guest_defense_tactic' => $fightResult['guest_defense_tactic'] ?? 0,
        );

        //是否获胜
        $isWin = ($fightResult['match_live']['guest_score'] > $fightResult['match_live']['host_score']) ? 1 : 0;
        $exchangeRes = $towerRewardInfo = array();
        $nowTime = tt_time();
        if ($isWin){
            $exchange = array();
            //--2.关卡首通奖励
            $isFirstPass = $this->isFirstPass($towerId);
            if($isFirstPass){
                if (!empty($towerNpcInfo['reward_detail_id'])){
                    $reward =  Static_Data::getRewardDetailInfo($towerNpcInfo['reward_detail_id']);
                    if(isset($reward['awards']) && $reward['awards']) {
                        tt_reward_to_exchange($reward['awards'], $exchange);
                    }
                }
            }else{//次通奖励
                if (!empty($towerNpcInfo['swept_reward_detail_id'])){
                    $reward =  Static_Data::getRewardDetailInfo($towerNpcInfo['swept_reward_detail_id']);
                    if(isset($reward['awards']) && $reward['awards']) {
                        tt_reward_to_exchange($reward['awards'], $exchange);
                    }
                }
            }

            //活动统计
            M('Common_Tracer')->activity([
                Constant_Param::ACTIVITY_TOWER_PASS_STAGE => 1,
            ], $this->uid, tt_time(), [
                Constant_Param::ACTIVITY_TOWER_PASS_STAGE => $towerId,
            ]);

            $floorTowerIds = Static_Data::getTowerList();

            //增加批次最后通关的关卡层和关卡id
            $towerBatchData = ['create_time' => $nowTime];
            if($towerId > (int)$playerTowerBatchInfo['last_tower_id']){
                $towerBatchData['last_tower_id'] = $towerId;
            }

            if((int)$info['floor'] > (int)$playerTowerBatchInfo['last_floor'] && $towerId == max($floorTowerIds[$info['floor']])){
                $towerBatchData['last_floor'] = (int)$info['floor'];
            }
            if(!empty($towerBatchData)){
                $this->redis->setPlayerTowerBatch($this->uid, date('Ymd'), $towerBatchData, $this->playerExpireTime);
            }
            //获取通关的最大层
            $playerTowerInfo = $this->redis->getPlayerTower($this->uid, ['last_floor', 'last_tower_id']);
            //增加最后通关的关卡层和关卡id
            $towerData = [];
            if($towerId > (int)$playerTowerInfo['last_tower_id']){
                $towerData['last_tower_id'] = $towerId;
                //保存排名
                $timeScore = tt_rank_decimal($nowTime);
                $rankTowerId = $towerId + $timeScore;
                $this->redis->savePlayerTowerRank($this->serverId, $this->uid, $rankTowerId);
            }
            if((int)$info['floor'] > (int)$playerTowerInfo['last_floor'] && $towerId == max($floorTowerIds[$info['floor']])){
                $towerData['last_floor'] = (int)$info['floor'];
            }
            if(!empty($towerData)){
                $this->redis->setPlayerTower($this->uid, $towerData, $this->playerExpireTime);
            }

            //发奖励
            $exchangeRes = M('User_Player')->exchange($exchange);

            //触发红点
            M('User_Flag')->triggerFlag($this->uid, 'tower');
        }

        //挑战日志
        M('Common_Tracer')->trace(Model_Common_Tracer::TOWER_FIGHT, $this->uid, $towerId, 0, array($isWin ?? 0));

        $isBuffFloor = 0;
        //层级buff
        $towerBuffList = Static_Data::getTowerBuffList($info['floor']);
        if(!empty($towerBuffList)){
            $isBuffFloor = 1;
        }
        return array(
            'exchange'   => $exchangeRes,
            'match_info' => $matchInfo,
            'floor' => $info['floor'],
            'fight' =>$protectInfo,
            'is_buff_floor' => $isBuffFloor,
        );
    }

    /**
     * 获取要挑战的关卡列表
     * @param $towerId
     */
    public function getTowerTypeList($towerId) {
        //玩家关卡阵容
        $playerInfo = M('User_Fight')->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);

        //关卡信息
        $towerInfo = Static_Data::getTowerInfo($towerId);

        //关卡NPC信息
        $npcInfo = Static_Data::getTowerNpcInfo($towerId);
        $rewardInfo = Static_Data::getRewardDetailInfo($npcInfo['reward_detail_id']);
        $npcInfo['reward_info'] = tt_get_view_rewards($rewardInfo['awards']);
        $sweptRewardInfo = Static_Data::getRewardDetailInfo($npcInfo['swept_reward_detail_id']);
        $npcInfo['swept_reward_info'] = tt_get_view_rewards($sweptRewardInfo['awards']);

        //获取npc阵容信息（含战术）
        $npcInfo['npc_lineup_info'] = M('User_Lineup')->getNPCLineup($npcInfo['npc_id'], [], $npcInfo['npc_float_attr_num']);
        $npcLineupSetting = $npcInfo['npc_lineup_info']['setting'] ?? [];

        //玩家当前使用的战术（直接从Redis读取）
        $playerTactic = ['offense_tactic' => 1, 'defense_tactic' => 101];
        $lineupId = M('User_Lineup')->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);
        if($lineupId) {
            $tacticInfo = Redis('Lineup')->getLineupInfo($lineupId, ['offense_tactic', 'defense_tactic']);
            if(!empty($tacticInfo['offense_tactic'])) {
                $playerTactic['offense_tactic'] = (int)$tacticInfo['offense_tactic'];
            }
            if(!empty($tacticInfo['defense_tactic'])) {
                $playerTactic['defense_tactic'] = (int)$tacticInfo['defense_tactic'];
            }
        }

        return array(
            'player_info' => $playerInfo,
            'npc_info' => $npcInfo,
            'tower_info' => $towerInfo,
            'recommended_power' => (int)($npcInfo['npc_lineup_info']['ability'] ?? 0),
            'player_tactic' => $playerTactic,
            'npc_tactic' => [
                'offense_tactic' => (int)($npcLineupSetting['offense_tactic'] ?? 0),
                'defense_tactic' => (int)($npcLineupSetting['defense_tactic'] ?? 0),
            ],
        );
    }

    /**
     * 获取爬塔层数随机Buff列表
     * @param $floor
     * @throws Exception
     */
    public function getRandomBuffList($floor) {
        $buffList = Static_Data::getTowerBuffList($floor);
        if(empty($buffList)){//当前层没有buff
            E(Constant_Status::PARAM_ERROR);
        }

        //玩家当前爬塔详情
        $playerTowerBatchInfo = $this->redis->getPlayerTowerBatch($this->uid, date('Ymd'), array('filter_floor'));
        //过滤的层关卡 小于这个不能选buff
        $playerFilterFloor = $playerTowerBatchInfo['filter_floor'] ?: 0;

        if($floor < $playerFilterFloor) {
            E(Constant_Status::PARAM_ERROR);
        }

        //是否已获的buff
        $playerTowerFloorInfo = $this->redis->getPlayerTowerFloor($this->uid, date('Ymd'), $floor, array('is_selected', 'selected_tower_buff', 'tower_buff_list'));
        if(!empty($playerTowerFloorInfo['is_selected'])) {
            E(Constant_Status::TOWER_FLOOR_BUFF_SELECTED);
        }

        //玩家当前层随机的buff列表，避免重复生成
        $randomList = array();
        if(!empty($playerTowerFloorInfo['tower_buff_list'])) {
            $randomList = json_decode($playerTowerFloorInfo['tower_buff_list'], true);
        }
        if(empty($randomList)) {
            $towerBuffList = Static_Data::getTowerBuffList($floor);
            $randomList = $ids = array();
            foreach ($towerBuffList as $towerBuffId) {
                $towerBuffInfo  = Static_Data::getTowerBuffInfo($towerBuffId);
                if(empty($towerBuffInfo['state']) || !empty($towerBuffInfo['roll_type'])) {
                    $randomList[$towerBuffId] = $towerBuffId;
                    continue;
                }
                $ids[$towerBuffId] = $towerBuffInfo['weight'];
            }
            $num = count($randomList);
            //固定的Buff数量不能大于每次显示的Buff数量
            if($num > self::RANDOM_BUFF_NUM) {
                E(Constant_Status::CONFIG_ERROR);
            }

            if($num < self::RANDOM_BUFF_NUM) {
                $addNum = self::RANDOM_BUFF_NUM - $num;
                for($i = 1; $i <= $addNum; $i ++) {
                    $ids = array_diff_key($ids, $randomList);
                    $buffId = tt_random_by_weight($ids, 1);
                    $randomList[$buffId] = $buffId;
                }
            }
            //将随机出的Buff保存，选择的时候做验证
            $this->redis->setPlayerTowerFloor($this->uid, date('Ymd'), $floor, array('tower_buff_list' => json_encode($randomList), 'create_time' => tt_time()), $this->playerExpireTime);
        }


        $towerBuffList = $list = array();
        if(!empty($playerTowerFloorInfo['selected_tower_buff'])) {
            $towerBuffList = json_decode($playerTowerFloorInfo['selected_tower_buff'], true);
        }
        foreach ($randomList as $towerBuffId) {
            $buffRow  = Static_Data::getTowerBuffInfo($towerBuffId);
            if(empty($buffRow['state'])){
                continue;
            }

            $buffRow['buff_info'] = Static_Data::getBuffInfo($buffRow['buff_id']);
            $buffRow['is_selected'] = 0;
            if(!empty($towerBuffList) && in_array($towerBuffId, $towerBuffList)) {
                $buffRow['is_selected'] = 1;
            }
            $list[] = $buffRow;
        }

        return array(
            'list' => $list,
            'info' => $playerTowerBatchInfo,
        );
    }

    /**
     * 选择爬塔buff（带锁，单次选择）
     * @param $buffId
     * @param int $floor
     * @return mixed
     * @throws Exception
     */
    public function selectTowerBuff($buffId, $floor=0) {
        $this->addLock();
        return $this->_selectTowerBuffInternal($buffId, $floor);
    }

    /**
     * 一键选择所有可选的Buff
     * @return array
     * @throws Exception
     */
    public function autoSelectTowerBuff() {
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_TOWER)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $this->addLock();

        //获取全部可选择buff层
        $playerTowerBatchInfo = $this->redis->getPlayerTowerBatch($this->uid, date('Ymd'), array('filter_floor', 'last_floor'));
        $playerFilterFloor = (int)$playerTowerBatchInfo['filter_floor'];
        $buffFloorIds = Static_Data::getTowerBuffFloorIds();
        $selectedBuffIds = [];

        foreach ($buffFloorIds as $buffFloor => $buffList) {
            if($buffFloor <= $playerFilterFloor || $buffFloor > (int)$playerTowerBatchInfo['last_floor']) {
                continue;
            }

            //获取随机buff列表（如果未生成，这次调用会生成）
            try {
                $randomBuffList = $this->getRandomBuffList($buffFloor);
            } catch (Exception $e) {
                continue;
            }
            $candidates = $randomBuffList['list'] ?? [];
            if(empty($candidates)){
                continue;
            }

            //按数值从高到低排序，数值相同选靠前的(已有的排列顺序就是id顺序)
            $sorted = $candidates;
            usort($sorted, function($a, $b) {
                $valA = (int)($a['quality'] ?? 0);
                $valB = (int)($b['quality'] ?? 0);
                if($valA != $valB){
                    return $valB <=> $valA;
                }
                //数值相同，按id升序（靠前的）
                return (int)($a['id'] ?? 0) <=> (int)($b['id'] ?? 0);
            });
            $bestBuffId = (int)($sorted[0]['id'] ?? 0);
            if(empty($bestBuffId)){
                continue;
            }

            //执行选择
            $result = $this->_selectTowerBuffInternal($bestBuffId, $buffFloor);
            $selectedBuffIds[] = $bestBuffId;
        }

        //触发红点
        M('User_Flag')->triggerFlag($this->uid, 'tower');

        return array(
            'selected_buff_ids' => $selectedBuffIds,
            'buff_num' => count($selectedBuffIds),
        );
    }

    /**
     * 选择爬塔buff（无锁，内部复用）
     * @param $buffId
     * @param int $floor
     * @return mixed
     * @throws Exception
     */
    private function _selectTowerBuffInternal($buffId, $floor=0) {
        //获取玩家爬塔信息
        $playerTowerBatch = $this->redis->getPlayerTowerBatch($this->uid, date('Ymd'), ['last_tower_id', 'tower_buff_list']);
        $playerTowerInfo = $this->redis->getPlayerTower($this->uid, ['last_tower_id']);
        //通关的关卡
        if(empty($floor)){
            $towerId = $playerTowerInfo['last_tower_id'];
        }else{
            $floorTowerList = Static_Data::getTowerList();
            $towerIds = $floorTowerList[$floor];
            if(empty($towerIds)){
                E(Constant_Status::TOWER_FLOOR_BUFF_SELECTED);
            }
            $towerId = max($floorTowerList[$floor]);
        }
        $towerRow = Static_Data::getTowerInfo($towerId);
        if(empty($towerRow['state'])) {
            E(Constant_Status::TOWER_STATE_NOT_EXIST);
        }
        $floor = $towerRow['floor'];
        //是否通关
        if($towerId > (int)$playerTowerInfo['last_tower_id']) {
            E(Constant_Status::TOWER_NOT_PASS_FLOOR);
        }
        //是否已经选择过buff
        $playerTowerFloorInfo = $this->redis->getPlayerTowerFloor($this->uid, date('Ymd'), $floor, array('is_selected', 'selected_tower_buff', 'tower_buff_list'));
        if(!empty($playerTowerFloorInfo['is_selected'])) {
            E(Constant_Status::TOWER_FLOOR_BUFF_SELECTED);
        }

        $buffList = array();
        if(!empty($playerTowerFloorInfo['selected_tower_buff'])) {
            $buffList = json_decode($playerTowerFloorInfo['selected_tower_buff'], true);
        }

        //不可重复选择
        if(in_array($buffId, $buffList)) {
            E(Constant_Status::TOWER_BUFF_IS_SELECTED);
        }

        $towerBuffInfo  = Static_Data::getTowerBuffInfo($buffId);
        //爬塔buff详情
        if(empty($towerBuffInfo['state'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $towerBUffList = json_decode($playerTowerFloorInfo['tower_buff_list'], true);
        if(empty($towerBUffList[$buffId])) {
            E(Constant_Status::TOWER_FLOOR_BUFF_NOT);
        }
        $upList = array();
        if(!empty($playerTowerBatch['tower_buff_list'])) {
            $upList = json_decode($playerTowerBatch['tower_buff_list'], true);
        }

        array_push($upList, $buffId);
        //添加玩家选中的爬塔buff
        $this->redis->setPlayerTowerBatch($this->uid, date('Ymd'), array('tower_buff_list' => json_encode($upList), 'filter_floor'=>$floor), $this->playerExpireTime);


        //记录玩家爬塔层数(已经选择buff的层数)
        array_push($buffList, $buffId);
        $this->redis->setPlayerTowerFloor($this->uid, date('Ymd'), $floor, array('selected_tower_buff' => json_encode($buffList), 'is_selected' => 1), $this->playerExpireTime);
        return array(
            'buff_num' => count($upList),
        );
    }

    /**
     * 获取玩家爬塔buffId列表
     * @param $playerId
     * @return array|mixed
     * @throws Exception
     */
    public function getPlayerTowerBuffList($playerId) {
        //玩家当前爬塔详情
        $playerTowerBatchInfo = $this->redis->getPlayerTowerBatch($playerId, date('Ymd'), array('tower_buff_list'));
        $buffList = array();
        if(!empty($playerTowerBatchInfo['tower_buff_list'])) {
            $list = json_decode($playerTowerBatchInfo['tower_buff_list'], true);
            foreach ($list as $towerBuffId) {
                $towerBuffInfo = Static_Data::getTowerBuffInfo($towerBuffId);
                if(empty($towerBuffInfo['state'])){
                    continue;
                }
                $buffList[] = $towerBuffInfo['buff_id'];
            }
        }
        return $buffList;
    }


    /**
     * 玩家已选择buff列表
     * @return array
     */
    public function getTowerBuffList() {
        //玩家当前爬塔详情
        $playerTowerBatchInfo = $this->redis->getPlayerTowerBatch($this->uid, date('Ymd'), array('tower_buff_list'));
        $towerBuffList = array();
        if(!empty($playerTowerBatchInfo['tower_buff_list'])) {
            $list = json_decode($playerTowerBatchInfo['tower_buff_list'], true);
            foreach ($list as $towerBuffId) {
                $buffRow = Static_Data::getTowerBuffInfo($towerBuffId);
                if(empty($buffRow['state'])){
                    continue;
                }
                $buffRow['buff_info'] = Static_Data::getBuffInfo($buffRow['buff_id']);
                $towerBuffList[] = $buffRow;
            }
        }
        //排序
        if(!empty($towerBuffList)){
            array_multisort(array_column($towerBuffList, 'quality'), SORT_DESC, array_column($towerBuffList, 'id'), SORT_ASC, $towerBuffList);
        }
        return $towerBuffList;
    }

    /**
     * 关卡排行榜
     * @return array
     * @throws Exception
     */
    public function towerRankList(){
        $rankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_TOWER);
        if(empty($rankRewardList)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $minTowerId = min(array_column($rankRewardList, 'limit_num'));
        $limit = current($rankRewardList)['max_rank'];
        //玩家排行
        $rankList = $this->redis->getPlayerPlayerTowerRankList($this->serverId, $limit);
        $rank = 0;
        $myRank = [];
        $resultRankList = [];
        if(!empty($rankList)){
            foreach ($rankList as $playerId => $score){
                $rank++;
                $towerId = (int)$score;
                if($towerId < $minTowerId){
                    continue;
                }
                $playerInfo = M('User_Fight')->showPlayerInfo($playerId, Model_User_Lineup::LINEUP_TYPE_SEASON);
                $playerInfo['max_tower_id'] = $towerId;
                $playerInfo['rank'] = $rank;
                if($playerId == $this->uid){
                    $myRank = $playerInfo;
                }
                $resultRankList[] = $playerInfo;
            }
        }

        if(empty($myRank)) {
            $playerInfo = M('User_Fight')->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);
            $playerTowerInfo = $this->redis->getPlayerTower($this->uid, array('last_tower_id'));
            $playerInfo['max_tower_id'] = (int)$playerTowerInfo['last_tower_id'];
            $playerInfo['rank'] = 0;
            $myRank = $playerInfo;
        }
        $result = array(
            'list' => $resultRankList,
            'my_rank' => $myRank,
            'min_tower_id' => $minTowerId
        );
        return $result;
    }


    /**
     * 获取玩家可选择buff列表
     * @return array
     * @throws Exception
     */
    public function getTowerFloorBuffList() {
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_TOWER)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        //玩家当前爬塔过滤的buff层
        $playerTowerBatchInfo = $this->redis->getPlayerTowerBatch($this->uid, date('Ymd'), array('filter_floor', 'last_floor'));
        $playerFilterFloor = (int)$playerTowerBatchInfo['filter_floor'];

        $buffFloorArr = [];
        //所有buff层
        $buffFloorIds = Static_Data::getTowerBuffFloorIds();
        foreach ($buffFloorIds as $buffFloorId=>$buffList){
            if($buffFloorId > $playerFilterFloor && $buffFloorId <= (int)$playerTowerBatchInfo['last_floor']){
                $buffFloorArr[] = $buffFloorId;
            }
        }
        return array(
            'buff_floor_ids' => $buffFloorArr,
        );
    }

    /**
     * 获取章节奖励列表
     * @return array
     * @throws Exception
     */
    public function towerChapterRewardList(){
        $playerTowerInfo = $this->redis->getPlayerTower($this->uid, ['last_tower_id']);
        $playerLastTowerId = (int)$playerTowerInfo['last_tower_id'];

        $towerChapterRewardList = Static_Data::getTowerChapterList();
        if(!empty($towerChapterRewardList)){
            $playerTowerChapterRewardList = $this->redis->pipePlayerTowerChapterReward($this->uid, array_column($towerChapterRewardList, 'id'), ['create_time']);
            foreach ($towerChapterRewardList as $idx => &$towerChapterRewardRow){
                $isReceive = 0;//0未解锁 1进行中 2可领取 3已领取
                if($playerLastTowerId >= $towerChapterRewardRow['max_tower_id']){
                    $isReceive = 2;
                }
                $preMaxTowerId = empty($idx) ? 0 : $towerChapterRewardList[$idx-1]['max_tower_id'];
                if($playerLastTowerId >= $preMaxTowerId && $playerLastTowerId < $towerChapterRewardRow['max_tower_id']){
                    $isReceive = 1;
                }
                if(!empty($playerTowerChapterRewardList[$idx]['create_time'])){
                    $isReceive = 3;
                }
                $towerChapterRewardRow['is_receive'] = $isReceive;
                $rewardInfo = Static_Data::getRewardDetailInfo($towerChapterRewardRow['reward_detail_id']);
                $towerChapterRewardRow['reward_info'] = tt_get_view_rewards($rewardInfo['awards']);
            }
        }
        return ['list'=>$towerChapterRewardList, 'player_tower_id'=>$playerLastTowerId];
    }

    /**
     * 领取章节奖励
     * @param $chapterId
     * @return array
     * @throws Exception
     */
    public function receiveTowerChapterReward($chapterId){
        $towerChapterRow = Static_Data::getTowerChapterRow($chapterId);
        if(empty($towerChapterRow['state'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $rewardRow = Static_Data::getRewardDetailInfo($towerChapterRow['reward_detail_id']);
        if(empty($rewardRow)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //是能满足领奖条件
        $playerTowerInfo = $this->redis->getPlayerTower($this->uid, ['last_tower_id']);
        $playerLastTowerId = (int)$playerTowerInfo['last_tower_id'];
        if($towerChapterRow['max_tower_id'] > $playerLastTowerId){
            E(Constant_Status::DEADLINE_TARGET_SHORT);
        }

        //奖励是否已领取
        $playerTowerChapterRewardInfo = $this->redis->getPlayerTowerChapterRewardInfo($this->uid, $chapterId, ['create_time']);
        if(!empty($playerTowerChapterRewardInfo['create_time'])){
            E(Constant_Status::DEADLINE_TARGET_RECEIVED);
        }

        $this->redis->savePlayerTowerChapterReward($this->uid, $chapterId, ['create_time'=>tt_time()], $this->playerExpireTime);

        $exchange = [];
        tt_reward_to_exchange($rewardRow['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        //触发红点
        M('User_Flag')->triggerFlag($this->uid, 'tower');
        return array(
            'exchange' => $exchangeResult
        );
    }

    /**
     * [isFirstPass 是否首通]
     * @param $towerId
     */
    private function isFirstPass($towerId){
        $bol = 0;
        $playerTowerInfo = $this->redis->getPlayerTower($this->uid, ['last_tower_id']);
        if($towerId > (int)$playerTowerInfo['last_tower_id']){
            $bol = 1;
        }
        return $bol;
    }

    /**
     * 获取NPC阵容的推荐战力（仅计算能力值，不存Redis）
     * @param $towerId
     * @return int
     */
    private function _getNpcLineupAbility($towerId){
        $towerNpcInfo = Static_Data::getTowerNpcInfo($towerId);
        if(empty($towerNpcInfo)){
            return 0;
        }
        $lineupInfo = M('User_Lineup')->getNPCLineup($towerNpcInfo['npc_id'], [], $towerNpcInfo['npc_float_attr_num']);
        return (int)($lineupInfo['ability'] ?? 0);
    }

    /**
     * [swept 是否能扫荡]
     */
    private function swept(){
        $isSwept = 0;
        $maxSweptTowerId = 0;
        $playerTowerInfo = $this->redis->getPlayerTower($this->uid, ['last_floor', 'last_tower_id']);
        $sweptRewardList = Static_Data::getTowerSweptRewardList();//扫荡奖励，只有达到扫荡奖励所在层后才能扫荡
        $sweptFloor = 0;
        foreach ($sweptRewardList as $sweptRewardRow){
            if((int)$playerTowerInfo['last_floor'] >= $sweptRewardRow['floor'] && $sweptFloor < $sweptRewardRow['floor']){
                $sweptFloor = $sweptRewardRow['floor'];
            }
        }
        if(!empty($sweptFloor)){//达成扫荡层可扫荡
            $towerFloorList = Static_Data::getTowerList();
            $maxSweptTowerId = max($towerFloorList[$sweptFloor]);
            $playerTowerBatchInfo = $this->redis->getPlayerTowerBatch($this->uid, date('Ymd'), ['create_time']);
            if(empty($playerTowerBatchInfo['create_time'])){//今日没有战斗则可扫荡
                $isSwept = 1;
            }
        }
        return [$isSwept, $maxSweptTowerId, $sweptFloor];
    }


    // ==================== 红点 ====================

    /**
     * 红点（心跳触发）
     */
    public function queueTower(){
        $flagList = ['tower'=>[
            'swept' => 0,//可扫荡
            'chapter_reward' => 0,//章节奖励
        ]];
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_TOWER)) {
            return  $flagList;
        }

        //扫荡
        list($isSwept) = $this->swept();
        $flagList['tower']['swept'] = $isSwept;

        //章节奖励
        $playerTowerInfo = $this->redis->getPlayerTower($this->uid, ['last_tower_id']);
        $playerLastTowerId = (int)$playerTowerInfo['last_tower_id'];
        $towerChapterRewardList = Static_Data::getTowerChapterList();
        if(!empty($towerChapterRewardList)){
            $playerTowerChapterRewardList = $this->redis->pipePlayerTowerChapterReward($this->uid, array_column($towerChapterRewardList, 'id'), ['create_time']);
            foreach ($towerChapterRewardList as $idx => &$towerChapterRewardRow){
                $isReceive = 0;//0未解锁 1进行中 2可领取 3已领取
                if($playerLastTowerId >= $towerChapterRewardRow['max_tower_id']){
                    $isReceive = 2;
                }
                if(!empty($playerTowerChapterRewardList[$idx]['create_time'])){
                    $isReceive = 3;
                }
                if($isReceive == 2){//存在未领取的
                    $flagList['tower']['chapter_reward'] = 1;
                    break;
                }
            }
        }

        Redis('Flag')->setPlayerFlag($this->uid, ['tower' => $flagList['tower']['swept'] + $flagList['tower']['chapter_reward']], $this->playerExpireTime);
        return $flagList;
    }

    /**
     * 更新红点（Flag队列回调）
     * @param $data
     * @return array
     * @throws Exception
     */
    public function queueUpdateFlag($data = array()) {
        $flagNum = 0;
        if (M('User_Function')->isOpen(Model_User_Function::SWITCH_TOWER)) {
            //扫荡
            list($isSwept) = $this->swept();
            $flagNum += $isSwept;

            if(empty($flagNum)){
                //章节奖励
                $playerTowerInfo = $this->redis->getPlayerTower($this->uid, ['last_tower_id']);
                $playerLastTowerId = (int)$playerTowerInfo['last_tower_id'];
                $towerChapterRewardList = Static_Data::getTowerChapterList();
                if(!empty($towerChapterRewardList)){
                    $playerTowerChapterRewardList = $this->redis->pipePlayerTowerChapterReward($this->uid, array_column($towerChapterRewardList, 'id'), ['create_time']);
                    foreach ($towerChapterRewardList as $idx => &$towerChapterRewardRow){
                        if($playerLastTowerId >= $towerChapterRewardRow['max_tower_id']
                            && empty($playerTowerChapterRewardList[$idx]['create_time'])){
                            $flagNum ++;
                            break;
                        }
                    }
                }
            }
        }

        //更新红点
        Redis('Flag')->setPlayerFlag($this->uid, ['tower' => $flagNum], $this->playerExpireTime);
        Redis()->commitMulti();
        return array(
            'tower' => $flagNum,
        );
    }


    // ==================== 通行证 Passport Start ====================

    /**
     * 等级奖励红点
     * @param $playerTower
     * @param int $isJoin
     * @return int
     * @throws Exception
     */
    public function getTowerPassportRed($playerTower, $isJoin = 0) {
        $flag = 0;
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_TOWER_PASSPORT)) {
            return $flag;
        }

        $batchNo = tt_monday_date_format();
        if(empty($isJoin)) {
            $isJoin = $this->redis->getPlayerTowerPassportTime($batchNo, $this->uid);
        }

        if(empty($isJoin)) {
            return 1;
        }

        //获取玩家爬塔信息
        $playerTowerInfo = $this->redis->getPlayerTower($this->uid, ['last_tower_id']);
        $lastTowerId = (int)$playerTowerInfo['last_tower_id'];
        if(empty($lastTowerId)) {
            return $flag;
        }
        //是否购买特训课程
        $isBuy = !empty($playerTower['buy_time']) ? 1 : 0;
        $levelList = Static_Data::getTowerPassportLevelList();
        $playerReceivedInfos = $this->redis->getPlayerTowerPassportInfos($batchNo, array_values($levelList), $this->uid);

        foreach ($levelList as $index => $id) {
            if($lastTowerId < $id) {
                continue;
            }
            //获取玩家领取等级奖励列表
            $playerReceivedInfo = $playerReceivedInfos[$index];
            $info = Static_Data::getTowerPassportLevelInfo($id);
            if(empty($playerReceivedInfo) && !empty($info['reward_detail_id'])) {
                $flag = 1;
                break;
            }

            if(!empty($isBuy) && empty($playerReceivedInfo['is_receive']) && !empty($info['advance_reward_detail_id'])) {
                $flag = 1;
                break;
            }

        }

        return $flag;
    }

    /**
     * 任务等级奖励列表
     * @return array
     * @throws Exception
     */
    public function getTowerPassportList() {
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_TOWER_PASSPORT)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $batchNo = tt_monday_date_format();
        //获取玩家爬塔信息
        $playerTower = $this->redis->getPlayerTower($this->uid, ['last_tower_id', 'buy_time']);
        $lastTowerId = (int)$playerTower['last_tower_id'];
        //是否购买特训课程
        $isBuy = !empty($playerTower['buy_time']) ? 1 : 0;
        $levelList = Static_Data::getTowerPassportLevelList();
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TOWER, true);
        if (empty($config['advance_reward_detail_id'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        $playerReceivedInfos = $this->redis->getPlayerTowerPassportInfos($batchNo, array_values($levelList), $this->uid);
        $list = array();
        foreach ($levelList as $index => $id) {
            //获取玩家领取等级奖励列表
            $playerReceivedInfo = $playerReceivedInfos[$index];
            $info = Static_Data::getTowerPassportLevelInfo($id);
            //0未完成,1可领取 2已领取
            $info['is_has'] = $lastTowerId >= $info['tower_id'] ? 1 : 0;
            $info['is_has_advance'] = 0;
            if(isset($playerReceivedInfo['is_receive'])) {
                $info['is_has'] = 2;
            }

            if(!empty($isBuy)) {
                $info['is_has_advance'] = $info['is_has'] ? 1 : 0;
                if(!empty($playerReceivedInfo) && !empty($playerReceivedInfo['is_receive'])) {
                    $info['is_has_advance'] = 2;
                }
            }
            $rewardDetail = Static_Data::getRewardDetailInfo($info['reward_detail_id']);
            $info['reward_info'] = tt_get_view_rewards($rewardDetail['awards']);
            $advanceRewardDetail = Static_Data::getRewardDetailInfo($info['advance_reward_detail_id']);
            $info['advance_reward_info'] = tt_get_view_rewards($advanceRewardDetail['awards']);
            $list[] = $info;
        }

        //购买通行证奖励预览
        $previewRewardInfo = Static_Data::getRewardDetailInfo($config['advance_reward_detail_id']);
        $previewRewardList = tt_get_view_rewards($previewRewardInfo['awards']);

        //记录玩家访问时间
        $isJoin = $this->redis->getPlayerTowerPassportTime($batchNo, $this->uid);
        if (empty($isJoin)) {
            $this->redis->addPlayerTowerPassportTime($batchNo, $this->uid);
            //更新红点
            M('User_Flag')->triggerFlag($this->uid, 'tower');
        }
        return array(
            'list' => $list,
            'is_advance' => $isBuy,
            'preview_reward_list' => $previewRewardList,
            'level' => $lastTowerId,
            'advance_price' => M("User_Payment")->getInitPrice($config['advance_price']),
            'image' => $config['passport_img'],
            'end_time'  => strtotime(tt_monday_date_format(1)),
        );
    }

    /**
     * 领取任务奖励
     * @return array[]
     * @throws Exception
     */
    public function receiveTowerPassportReward() {
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_TOWER_PASSPORT)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $this->addLock();
        $batchNo = tt_monday_date_format();
        //获取玩家爬塔信息
        $playerTower = $this->redis->getPlayerTower($this->uid, ['last_tower_id', 'buy_time']);
        $lastTowerId = (int)$playerTower['last_tower_id'];
        //是否购买特训课程
        $isBuy = !empty($playerTower['buy_time']) ? 1 : 0;
        $levelList = Static_Data::getTowerPassportLevelList();
        $playerReceivedInfos = $this->redis->getPlayerTowerPassportInfos($batchNo, array_values($levelList), $this->uid);
        $exchange = $data = array();
        $nowTime = tt_time();
        foreach ($levelList as $index => $id) {
            if($lastTowerId < $id) {
                continue;
            }
            //获取玩家领取等级奖励列表
            $playerReceivedInfo = $playerReceivedInfos[$index];
            $info = Static_Data::getTowerPassportLevelInfo($id);
            if(empty($playerReceivedInfo)) {
                $rewardDetail = Static_Data::getRewardDetailInfo($info['reward_detail_id']);
                tt_reward_to_exchange($rewardDetail['awards'], $exchange);
            }

            if(!empty($isBuy) && empty($playerReceivedInfo['is_receive'])) {
                $advanceRewardDetail = Static_Data::getRewardDetailInfo($info['advance_reward_detail_id']);
                tt_reward_to_exchange($advanceRewardDetail['awards'], $exchange);
            }

            //添加玩家领取记录
            $data = array(
                'is_receive' => $isBuy,
                'create_time' => $nowTime,
            );
            $this->redis->addPlayerTowerPassport($batchNo, $id, $data, $this->uid, $this->playerExpireTime);
        }

        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'tower');
        $exchangeResult = array();
        if(!empty($exchange)) {
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        return array(
            'exchange' => $exchangeResult
        );
    }

    /**
     * 购买活跃系统特训课程
     * @param $extra
     * @return mixed
     * @throws Exception
     */
    public function buyTowerPassport($extra){
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_TOWER_PASSPORT)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        //添加防并发锁
        $this->addLock();
        $batchNo = tt_monday_date_format();
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TOWER, true);
        if (empty($config['advance_price'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }

        //获取玩家爬塔信息
        $playerTower = $this->redis->getPlayerTower($this->uid, ['buy_time']);
        //当期只能购买一次
        if(!empty($playerTower['buy_time'])){
            E(Constant_Status::ACTIVE_ONLY_BUY_ONE);
        }

        $args = array_merge($extra, array(
            'type' => Constant_Param::EXCHANGE_TO_TOWER_PASSPORT,
            'type_id' => $batchNo,
            'payment_id' => $batchNo,
            'num' => $config['advance_price'],
            'name' => $config['title'],
        ));

        $exchange = array();
        M("User_Payment")->setArgs($args);
        list($payOk, $result) = M('User_Player')->pay($exchange);
        return $result;
    }

    /**
     * 购买发货
     * @param $bathNo
     * @param array $exchange
     * @return array
     */
    public function finishBuyTowerPassport($bathNo, $exchange = array()) {
        //玩家爬塔通行证购买时间
        $this->redis->setPlayerTower($this->uid, array('buy_time' => tt_time()), $this->playerExpireTime);
        $exchangeResult = [];
        //发放奖励
        if($exchange){
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'tower');

        return [
            'exchange' => $exchangeResult,
        ];
    }

    /**
     * 星数赛排名发奖
     */
    public function cronSendTowerRankReward(){
        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_TOWER);
        if(empty($staticRankRewardList)) {
            return false;
        }

        $lockKey = tt_create_rkey(array('TOWER_SEND_RANK_REWARD_LOCK'));
        $lockResult = $this->addLock($lockKey, 86400 * 8, false);
        if(!$lockResult){
            return false;
        }

        //最低通关关卡
        $minTowerId = $rankNum = 0;
        $rewardList = array();
        foreach ($staticRankRewardList as $minRank => $info){
            for ($i = $info['min_rank']; $i<= $info['max_rank']; $i++){
                $rewardList[$i] = $info['message_id'];
            }
            if(!$minTowerId && $info['limit_num'] > 0){
                $minTowerId = $info['limit_num'];
            }
            if($info['max_rank'] > $rankNum){
                $rankNum = $info['max_rank'];
            }
        }
        $nowTime = tt_time();
        //server列表
        $serverList = Static_Data::getOpenServerList();
        foreach ($serverList as $serverInfo) {
            $scoreList = $this->redis->getPlayerPlayerTowerRankList($serverInfo['id'], $rankNum);
            if(empty($scoreList)){
                continue;
            }
            $rank = 0;
            foreach ($scoreList as $playerId => $score){
                $towerId = (int)$score;
                if($towerId < $minTowerId){
                    continue;
                }
                $rank ++;
                if($rank > $rankNum) {
                    break;
                }

                if(!empty($rewardList[$rank])){
                    $playerTower = $this->redis->getPlayerTower($playerId, ['reward_time']);
                    if(!empty($playerTower['reward_time'])){
                        continue;
                    }
                    $staticMessage = Static_Data::getMessageById($rewardList[$rank]);
                    M('User_Message')->setPlayerId($playerId)->createPlayerMessage($staticMessage);
                    $this->redis->setPlayerTower($playerId, array('rank' => $rank, 'reward_time' => $nowTime), $this->playerExpireTime);
                    Redis()->commitMulti();
                }
            }
        }
        return true;
    }

}
