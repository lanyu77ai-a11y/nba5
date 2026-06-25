<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:ActivityStage.php
 * 摘    要: 活动关卡逻辑层
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/12/7
 */

class Model_User_ActivityStage extends Model_User_Activity {

    /**
     * 精英关卡类型
     */
    const STAGE_TYPE_ADVANCE = 1;

    /** @var Model_Redis_ActivityStage $redis */
    private $redis;


    public function __construct() {
        parent::__construct();
        $this->redis = Redis('ActivityStage');
    }

    /**
     * @desc 获取首页信息
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function getIndexInfo($activityId, $type){
        /** @var Model_User_Lineup $lineupModel */
        $lineupModel = M('User_Lineup');

        //活动是否有效
        $staticActivityInfo = $this->getActivityInfo($activityId);;
        if (!$staticActivityInfo) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }

        $now = tt_time();

        //活动状态
        if (empty($staticActivityInfo["state"])) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        //活动是否开始
        if ($now < $staticActivityInfo["start_time"]) {
            E(Constant_Status::ACTIVITY_NOT_BEGIN);
        }
        //活动是否结束
        if ($now > $staticActivityInfo["end_time"]) {
            E(Constant_Status::ACTIVITY_HAS_END);
        }

        if (!in_array($staticActivityInfo["type"], array(Constant_Param::ACTIVITY_STAGE))) {
            E(Constant_Status::PARAM_ERROR);
        }

        $activityConfig = json_decode($staticActivityInfo['arg'], true);
        if (empty($activityConfig)){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }

        //获取玩家活动关卡信息
        $playerActivityStageInfo = $this->redis->getPlayerActivityStageInfo($this->uid, $activityId);
        $playerActivityStageInfo['last_stage_id'] = !empty($playerActivityStageInfo['last_stage_id']) ? $playerActivityStageInfo['last_stage_id'] : 0;
        $playerActivityStageInfo['curr_stage_id'] = !empty($playerActivityStageInfo['curr_stage_id']) ? $playerActivityStageInfo['curr_stage_id'] : 0;
        $playerActivityStageInfo['last_advance_stage_id'] = !empty($playerActivityStageInfo['last_advance_stage_id']) ? $playerActivityStageInfo['last_advance_stage_id'] : 0;
        $playerActivityStageInfo['curr_advance_stage_id'] = !empty($playerActivityStageInfo['curr_advance_stage_id']) ? $playerActivityStageInfo['curr_advance_stage_id'] : 0;
        $playerActivityStageInfo['clearance_num'] = !empty($playerActivityStageInfo['clearance_num']) ? $playerActivityStageInfo['clearance_num'] : 0;
        $playerActivityStageInfo['free_last_day'] = !empty($playerActivityStageInfo['free_last_day']) ? $playerActivityStageInfo['free_last_day'] : 0;
        $playerActivityStageInfo['free_last_day_num'] = !empty($playerActivityStageInfo['free_last_day_num']) ? $playerActivityStageInfo['free_last_day_num'] : 0;
        $playerActivityStageInfo['buy_num'] = !empty($playerActivityStageInfo['buy_num']) ? $playerActivityStageInfo['buy_num'] : 0;

        $stageList = array();

        $staticActivityStageList = Static_Data::getActivityStageListForType($activityId, $type);

        //当前关卡id
        $currentStageId = $playerActivityStageInfo['curr_stage_id'];
        if(!empty($type)) {
            $currentStageId = $playerActivityStageInfo['curr_advance_stage_id'];
        }

        if(empty($currentStageId)) {
            $currentStageId = $staticActivityStageList[0]['id'];
        }
        //已通过ID
        $lastStageId = $playerActivityStageInfo['last_stage_id'];
        if(!empty($type)) {
            $lastStageId = $playerActivityStageInfo['last_advance_stage_id'];
        }

        if (!empty($staticActivityStageList)){
            foreach ($staticActivityStageList as $staticActivityStageRow){
                $staticActivityStageInfo = Static_Data::getActivityStageInfo($staticActivityStageRow['id']);

                $staticActivityStageInfo['ability'] = 0;

                //通关状态 0:未解锁 1:当前关卡 2：已通关
                $staticActivityStageInfo['stage_status'] = 0;
                //已通关
                if ($lastStageId >= $staticActivityStageInfo['id']){
                    $staticActivityStageInfo['stage_status'] = 2;
                }else{
                    if ($currentStageId == $staticActivityStageRow['id']){
                        $staticActivityStageInfo['stage_status'] = 1;
                        //获取npc阵容信息
                        $npcLineupInfo = $lineupModel->getNPCLineup($staticActivityStageInfo['npc_id'], [], $staticActivityStageInfo['npc_float_attr_num']);
                        $staticActivityStageInfo['ability'] = $npcLineupInfo['ability'];
                    }
                }

                $staticNpcInfo = Static_Data::getNpcInfo($staticActivityStageInfo['npc_id']);
                $staticActivityStageInfo['team_id'] = !empty($staticNpcInfo['team_id']) ? $staticNpcInfo['team_id'] : 0;

                $stageList[] = array(
                    'id'           => $staticActivityStageInfo['id'],
                    'stage_no'     => $staticActivityStageInfo['stage_no'],
                    'title'        => $staticActivityStageInfo['title'],
                    'intro'        => $staticActivityStageInfo['intro'],
                    'stage_status' => $staticActivityStageInfo['stage_status'],
                    'team_id'      => $staticActivityStageInfo['team_id'],
                    'ability'      => $staticActivityStageInfo['ability'],
                );
            }
        }

        $taskInfo = array();
        //通关奖励
        $staticActivityStageTaskList = Static_Data::getActivityStageTaskList($activityId);
        if (!empty($staticActivityStageTaskList)){
            foreach ($staticActivityStageTaskList as $key => $staticActivityStageTaskRow){

                //获取玩家任务信息
                $playerTaskInfo = $this->redis->getPlayerActivityStageTaskInfo($this->uid, $staticActivityStageTaskRow['id']);

                //获取活动关卡任务信息
                $staticTaskInfo = Static_Data::getActivityStageTaskInfo($staticActivityStageTaskRow['id']);


                //最后一条无论是否领奖都显示
                if ($key == (count($staticActivityStageTaskList) - 1)){
                    $taskInfo = $this->_formatTaskInfo($staticTaskInfo, $playerActivityStageInfo, $playerTaskInfo);
                    break;
                }

                //已领取的不显示
                if (!empty($playerTaskInfo['gain_reward_time'])){
                    continue;
                }

                //未达成或者已达成未领奖则显示此数据
                if ($playerActivityStageInfo['clearance_num'] < $staticTaskInfo['num'] || ($playerActivityStageInfo['clearance_num'] >= $staticTaskInfo['num'] && empty($playerTaskInfo['gain_reward_time']))){
                    $taskInfo = $this->_formatTaskInfo($staticTaskInfo, $playerActivityStageInfo, $playerTaskInfo);
                    break;
                }
            }
        }

        //-------------验证精力是否足够------------------//
        //已使用免费次数
        $freeUseNum = 0;

        $date = date('Ymd');
        //已使用免费次数
        if (!empty($playerActivityStageInfo['free_last_day']) && $playerActivityStageInfo['free_last_day'] == $date){
            $freeUseNum = !empty($playerActivityStageInfo['free_last_day_num']) ? $playerActivityStageInfo['free_last_day_num'] : 0;
        }

        //剩余可使用免费次数
        $freeHasNum = ($activityConfig['free_day_max_num'] - $freeUseNum) > 0 ? $activityConfig['free_day_max_num'] - $freeUseNum : 0;

        //购买可使用次数
        $buyHasNum = !empty($playerActivityStageInfo['buy_num']) ? $playerActivityStageInfo['buy_num'] : 0;

        //总次数
        $totalHasNum = $buyHasNum + $freeHasNum;

        //通行证红点
        $flag = $this->getActivityStageLevelRewardRed($staticActivityInfo);

        $currentLevelId = $playerActivityStageInfo['level_id'] ?? 0;
        $currentLevelInfo = Static_Data::getActivityStageLevelRewardInfo($currentLevelId);

        $levelList = Static_Data::getActivityStageLevelRewardList($activityId);
        $maxLevel = $lineupId = 0;
        if (!empty($levelList)){
            $maxLevelId = max($levelList);
            $stageLevelInfo = Static_Data::getActivityStageLevelRewardInfo($maxLevelId);
            $maxLevel = $stageLevelInfo['level'];
        }

        //精英关卡阵容
        $canJoin = 0;
        if($type == self::STAGE_TYPE_ADVANCE) {
            //获取玩家阵容ID
            $lineupId = M("User_Lineup")->getActivityLineupIdByType($this->uid, $activityId, $staticActivityInfo['batch_no'], Model_User_Lineup::LINEUP_TYPE_ACTIVITY_STAGE);
            if(!empty($lineupId)) {
                $lineupInfo = M('User_Lineup')->getLineupInfo($lineupId);
                if(!empty($lineupInfo['lineup_cards'])) {
                    $filterLineup = array_filter($lineupInfo['lineup_cards']);
                    if(count($filterLineup) >= Model_User_Lineup::MAX_POS) {
                        $canJoin = 1;
                    }
                }
            }

        }

        return array(
            'stage_list'    => $stageList,
            'task_info'     => $taskInfo,
            'activity_info' => array('end_time' => $staticActivityInfo["end_time"], 'content' => $staticActivityInfo['content']),
            'challenge_info' => array('has_num' => $totalHasNum, 'buy_cost_type' => $activityConfig['buy_cost_type'], 'buy_cost_num' => $activityConfig['buy_cost_num'], 'show_quality' => $activityConfig['show_quality'] ?? []),
            'level_reward_red' => $flag,
            'level' => $currentLevelInfo['level'] ?? 0,
            'exp' => $playerActivityStageInfo['exp'] ?? 0,
            'upgrade_exp' => !empty($activityConfig['upgrade_exp']) ? $activityConfig['upgrade_exp'] : 0,
            'max_level' => $maxLevel,
            'lineup_id' => $lineupId,
            'can_join' => $canJoin,
        );
    }

    /**
     * @desc 格式化任务信息
     * @param $staticTaskInfo            array 静态任务数据
     * @param $playerActivityStageInfo   array 玩家活动闯关信息
     * @param $playerTaskInfo            array 玩家任务领奖信息
     * @return array
     * @throws Exception
     */
    private function _formatTaskInfo($staticTaskInfo, $playerActivityStageInfo, $playerTaskInfo){
        $rewardList = array();
        if (!empty($staticTaskInfo['reward_detail_id'])){
            //获取奖励奖品
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticTaskInfo['reward_detail_id']);
            if (!empty($rewardDetailInfo)){
                $rewardList = tt_get_view_rewards($rewardDetailInfo['awards']);
            }
        }

        //reward_status 0:不可领取 1:可领取 2:已领取
        $rewardStatus = 0;
        if ($playerActivityStageInfo['clearance_num'] >= $staticTaskInfo['num']){
            $rewardStatus = 1;
            if (!empty($playerTaskInfo['gain_reward_time'])){
                $rewardStatus = 2;
            }
        }

        return array(
            'task_id'       => $staticTaskInfo['id'],
            'has_num'       => $playerActivityStageInfo['clearance_num'],
            'num'           => $staticTaskInfo['num'],
            'reward_status' => $rewardStatus,
            'reward_list'   => $rewardList,
        );
    }

    /**
     * @desc 领取任务奖励
     * @param $taskId
     * @return mixed
     * @throws Exception
     */
    public function gainTaskReward($taskId){
        $this->addLock();

        //获取任务信息
        $staticTaskInfo = Static_Data::getActivityStageTaskInfo($taskId);
        if (empty($staticTaskInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //活动是否有效
        $staticActivityInfo = Static_Data::getActivityInfo($staticTaskInfo['activity_id']);
        if (!$staticActivityInfo) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }

        $now = tt_time();

        //活动状态
        if (empty($staticActivityInfo["state"])) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        //活动是否开始
        if ($now < $staticActivityInfo["start_time"]) {
            E(Constant_Status::ACTIVITY_NOT_BEGIN);
        }
        //活动是否结束
        if ($now > $staticActivityInfo["end_time"]) {
            E(Constant_Status::ACTIVITY_HAS_END);
        }

        if (!in_array($staticActivityInfo["type"], array(Constant_Param::ACTIVITY_STAGE))) {
            E(Constant_Status::PARAM_ERROR);
        }

        if (empty($staticTaskInfo['reward_detail_id'])){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取奖励奖品
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticTaskInfo['reward_detail_id']);
        if (empty($rewardDetailInfo)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取玩家成就领奖信息
        $playerTaskInfo = $this->redis->getPlayerActivityStageTaskInfo($this->uid, $staticTaskInfo['id']);

        //是否已领奖
        if (!empty($playerTaskInfo['gain_reward_time'])){
            E(Constant_Status::ACTIVITY_STAGE_REWARD_HAS_GIAN);
        }

        //获取玩家关卡信息
        $playerStageInfo = $this->redis->getPlayerActivityStageInfo($this->uid, $staticTaskInfo['activity_id']);

        //是否满足条件
        if (empty($playerStageInfo['clearance_num']) || $playerStageInfo['clearance_num'] < $staticTaskInfo['num']){
            E(Constant_Status::ACTIVITY_STAGE_CONDITION_NUM_NOT_ENOUGH);
        }

        $nowTime = tt_time();
        //--1.设置玩家关卡任务领奖信息
        $this->redis->setPlayerActivityStageTaskInfo($this->uid, $staticTaskInfo['id'], array('gain_reward_time' => $nowTime), $this->playerExpireTime);

        //--2.领取奖励
        $exchange = array();
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeRes = M('User_Player')->exchange($exchange);

        $result = array(
            'exchange'   => $exchangeRes,
        );

        //触发红点
        M('User_Activity')->triggerFlag($staticActivityInfo['type'], $staticActivityInfo['id'], $staticActivityInfo['pid'], $staticActivityInfo['group']);

        return $result;
    }

    /**
     * @desc 获取关卡信息
     * @param $stageId
     * @throws Exception
     * @return array
     */
    public function getStageInfo($stageId){
        $staticActivityStageInfo = Static_Data::getActivityStageInfo($stageId);
        if (empty($staticActivityStageInfo)){
            E(Constant_Status::PARAM_ERROR);
        }

        $activityInfo = $this->getActivityInfo($staticActivityStageInfo['activity_id']);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_STAGE);

        //获取玩家活动关卡信息
        $playerActivityStageInfo = $this->redis->getPlayerActivityStageInfo($this->uid, $staticActivityStageInfo['activity_id']);
        $playerActivityStageInfo['last_stage_id'] = !empty($playerActivityStageInfo['last_stage_id']) ? $playerActivityStageInfo['last_stage_id'] : 0;
        $playerActivityStageInfo['curr_stage_id'] = !empty($playerActivityStageInfo['curr_stage_id']) ? $playerActivityStageInfo['curr_stage_id'] : 0;
        $playerActivityStageInfo['clearance_num'] = !empty($playerActivityStageInfo['clearance_num']) ? $playerActivityStageInfo['clearance_num'] : 0;

        //当前关卡id
        if (empty($playerActivityStageInfo['curr_stage_id'])){
            $staticActivityStageList = Static_Data::getActivityStageListForType($staticActivityStageInfo['activity_id'], $staticActivityStageInfo['type']);
            $playerActivityStageInfo['curr_stage_id'] = $staticActivityStageList[0]['id'];
        }

        //获取玩家活动关卡详细信息
        $playerActivityStageDetailInfo = $this->redis->getPlayerActivityStageDetailInfo($this->uid, $staticActivityStageInfo['activity_id'], $stageId);
        $playerActivityStageDetailInfo['luck_num'] = !empty($playerActivityStageDetailInfo['luck_num']) ? $playerActivityStageDetailInfo['luck_num'] : 0;

        /** @var Model_User_Lineup $lineupModel */
        $lineupModel = M('User_Lineup');

        //获取npc阵容信息
        $npcLineupInfo = $lineupModel->getNPCLineup($staticActivityStageInfo['npc_id'], [], $staticActivityStageInfo['npc_float_attr_num']);

        //关卡获胜奖励信息
        $staticActivityStageInfo['win_reward_list'] = array();
        if (!empty($staticActivityStageInfo['reward_detail_id'])){
            //获取奖励奖品
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticActivityStageInfo['reward_detail_id']);
            if (!empty($rewardDetailInfo)){
                $staticActivityStageInfo['win_reward_list'] = tt_get_view_rewards($rewardDetailInfo['awards']);
            }
        }

        //关卡附加奖励信息
        $staticActivityStageInfo['extra_reward_list'] = array();
        $staticRewardExtraList = Static_Data::getActivityStageRewardExtraList($stageId);
        if (!empty($staticRewardExtraList)){
            foreach ($staticRewardExtraList as $staticRewardExtraRow){
                $staticRewardExtraInfo = Static_Data::getActivityStageRewardExtraInfo($staticRewardExtraRow['id']);
                if (!empty($staticRewardExtraInfo['reward_detail_id'])){
                    //获取奖励奖品
                    $extraRewardDetailInfo = Static_Data::getRewardDetailInfo($staticRewardExtraInfo['reward_detail_id']);
                    if (!empty($extraRewardDetailInfo)){
                        $staticActivityStageInfo['extra_reward_list'][] = array(
                            'reward_info' => tt_get_view_rewards($extraRewardDetailInfo['awards']),
                            'type' => $staticRewardExtraInfo['type']
                        );
                    }
                }
            }
        }

        //剩余必出稀有手气值
        $staticActivityStageInfo['remain_luck_num'] = 0;
        if (!empty($staticActivityStageInfo['luck_extra_rare_num'])){
            $staticActivityStageInfo['remain_luck_num'] = $staticActivityStageInfo['luck_extra_rare_num'] - $playerActivityStageDetailInfo['luck_num'];
        }

        //通关状态 0:未解锁 1:当前关卡 2：已通关
        $staticActivityStageInfo['stage_status'] = 0;
        //已通关
        if (!empty($playerActivityStageDetailInfo['clearance_time'])){
            $staticActivityStageInfo['stage_status'] = 2;
        }else{
            if ($playerActivityStageInfo['curr_stage_id'] == $staticActivityStageInfo['id']){
                $staticActivityStageInfo['stage_status'] = 1;
            }
        }

        //检查触发礼包
        $triggerGift = false;
        if(!empty($activityInfo['pid'])) {
            $pidActivityInfo = Static_Data::getActivityInfo($activityInfo['pid']);
            if($pidActivityInfo['type'] == Constant_Param::ACTIVITY_GUESS_CARD) {
                $triggerGift = M('User_ActivityTriggerGift')->checkAddTypeTriggerGift(Model_User_ActivityTriggerGift::TRIGGER_TYPE_ACTIVITY_STAGE_FIGHT, 0, 0);
            }
        }

        return array(
            'npc_lineup_info'     => $npcLineupInfo,
            'stage_info'          => $staticActivityStageInfo,
            'trigger_gift' => $triggerGift,
        );
    }

    /**
     * @desc 关卡战斗
     * @param int $stageId
     * @throws Exception
     * @return array
     */
    public function stageFight($stageId){
        //加锁
        $this->addLock();

        //当前关卡静态数据
        $staticStageInfo = Static_Data::getActivityStageInfo($stageId);
        if (empty($staticStageInfo['npc_id'])){
            E(Constant_Status::PARAM_ERROR);
        }

        $staticActivityInfo = $this->getActivityInfo($staticStageInfo['activity_id']);
        $this->checkActivity($staticActivityInfo, Constant_Param::ACTIVITY_STAGE, 'end_time');

        //{"free_day_max_num":5,"buy_cost_type":2,"buy_cost_num":1}
        $activityConfig = json_decode($staticActivityInfo['arg'], true);
        if (empty($activityConfig)){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }

        //获取玩家关卡信息
        $playerStageInfo = $this->redis->getPlayerActivityStageInfo($this->uid, $staticStageInfo['activity_id']);
        $playerStageInfo['curr_stage_id'] = !empty($playerStageInfo['curr_stage_id']) ? $playerStageInfo['curr_stage_id'] : 0;
        $playerStageInfo['last_stage_id'] = !empty($playerStageInfo['last_stage_id']) ? $playerStageInfo['last_stage_id'] : 0;
        $playerStageInfo['curr_advance_stage_id'] = !empty($playerStageInfo['curr_advance_stage_id']) ? $playerStageInfo['curr_advance_stage_id'] : 0;
        $playerStageInfo['last_advance_stage_id'] = !empty($playerStageInfo['last_advance_stage_id']) ? $playerStageInfo['last_advance_stage_id'] : 0;
        $playerStageInfo['free_last_day'] = !empty($playerStageInfo['free_last_day']) ? $playerStageInfo['free_last_day'] : 0;
        $playerStageInfo['free_last_day_num'] = !empty($playerStageInfo['free_last_day_num']) ? $playerStageInfo['free_last_day_num'] : 0;
        $playerStageInfo['buy_num'] = !empty($playerStageInfo['buy_num']) ? $playerStageInfo['buy_num'] : 0;

        //当前关卡id
        if (empty($playerStageInfo['curr_stage_id'])){
            $staticActivityStageList = Static_Data::getActivityStageListForType($staticStageInfo['activity_id'], $staticStageInfo['type']);
            $playerStageInfo['curr_stage_id'] = $staticActivityStageList[0]['id'];
        }

        //当前关卡id
        $currentStageId = $playerStageInfo['curr_stage_id'];
        //已通过ID
        $lastStageId = $playerStageInfo['last_stage_id'];
        if($staticStageInfo['type'] == self::STAGE_TYPE_ADVANCE) {
            $currentStageId = $playerStageInfo['curr_advance_stage_id'];
            $lastStageId = $playerStageInfo['last_advance_stage_id'];
        }

        if(empty($currentStageId)) {
            $staticActivityStageList = Static_Data::getActivityStageListForType($staticStageInfo['activity_id'], $staticStageInfo['type']);
            $currentStageId = $staticActivityStageList[0]['id'];
        }

        //获取玩家活动关卡详细信息
        $playerStageDetailInfo = $this->redis->getPlayerActivityStageDetailInfo($this->uid, $staticStageInfo['activity_id'], $stageId);
        $playerStageDetailInfo['luck_num'] = !empty($playerStageDetailInfo['luck_num']) ? $playerStageDetailInfo['luck_num'] : 0;


        //-------------验证精力是否足够------------------//
        //已使用免费次数
        $freeUseNum = 0;

        $date = date('Ymd');
        //已使用免费次数
        if (!empty($playerStageInfo['free_last_day']) && $playerStageInfo['free_last_day'] == $date){
            $freeUseNum = !empty($playerStageInfo['free_last_day_num']) ? $playerStageInfo['free_last_day_num'] : 0;
        }

        //剩余可使用免费次数
        $freeHasNum = ($activityConfig['free_day_max_num'] - $freeUseNum) > 0 ? $activityConfig['free_day_max_num'] - $freeUseNum : 0;

        //购买可使用次数
        $buyHasNum = !empty($playerStageInfo['buy_num']) ? $playerStageInfo['buy_num'] : 0;

        //总次数
        $totalHasNum = $buyHasNum + $freeHasNum;
        if (empty($totalHasNum)){
            E(Constant_Status::ACTIVITY_STAGE_CHALLENGE_TIMES_NOT_ENOUGH);
        }

        //扣除购买次数
        if (!empty($hasNum)){
            $updatePlayerSkillChallengeArr['used_num'] = $playerStageInfo['used_num'] + $hasNum;
        }

        //消耗购买的挑战次数
        if (empty($freeHasNum)){
            //累计本轮已使用次数
            $updateStageInfo = array('buy_num' => $buyHasNum - 1);
        }else{
            $updateStageInfo = array('free_last_day' => $date, 'free_last_day_num' => $freeUseNum + 1);
        }

        $currTime = tt_time();

        //必须按顺序解锁关卡
        if ($stageId != $currentStageId){
            E(Constant_Status::STAGE_IS_NOT_SAME);
        }

        //必须按顺序解锁关卡
        if ($stageId <= $lastStageId){
            E(Constant_Status::STAGE_IS_NOT_SAME);
        }

        /** @var Model_User_Lineup $lineupModel */
        $lineupModel = M('User_Lineup');

        //玩家关卡阵容检测
        if($staticStageInfo['type'] == self::STAGE_TYPE_ADVANCE) {
            $lineupId = M("User_Lineup")->getActivityLineupIdByType($this->uid, $staticStageInfo['activity_id'], $staticActivityInfo['batch_no'], Model_User_Lineup::LINEUP_TYPE_ACTIVITY_STAGE);
        } else {
            $lineupId = $lineupModel->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_STAGE);
        }
        if (empty($lineupId)){
            E(Constant_Status::STAGE_LINEUP_EMPTY);
        }

        //检测阵容是否完整
        $lineupModel->checkLineupForId($lineupId);

        /** @var Model_User_Fight $fightModel */
        $fightModel = M('User_Fight');

        $showGuest = $fightModel->getShowPlayerInfo($this->uid, $lineupId);

        //npc
        $staticNpcInfo = Static_Data::getNpcInfo($staticStageInfo['npc_id']);
        $showHost = $fightModel->showNpcInfo($staticStageInfo['npc_id'], $staticNpcInfo['team_id'], ['float_attr_num' => $staticStageInfo['npc_float_attr_num']]);

        $fightResult = $fightModel->fight(Model_User_Fight::FIGHT_TYPE_STAGE, 0, [0, $staticStageInfo['npc_id']], [$lineupId, 0], $showHost, $showGuest);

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
        );

        //是否获胜
        $isWin = ($fightResult['match_live']['guest_score'] > $fightResult['match_live']['host_score']) ? 1 : 0;

        $rewardList = $extraRewardList = array();
        //附加奖励是否为稀有
        $extraRewardIsRare = 0;

        $exchangeRes = array();
        if ($isWin){
            //下一关信息
            $staticNextStageInfo = Static_Data::getActivityStageInfo($staticStageInfo['next_id']);
            $currStageId = !empty($staticNextStageInfo) ? $staticNextStageInfo['id'] : $staticStageInfo['id'];


            //关卡详情
            $updateStageDetailInfo = array('clearance_time' => $currTime);

            //--2.关卡奖励
            $exchange = array();
            if (!empty($staticStageInfo['reward_detail_id'])){
                $reward =  Static_Data::getRewardDetailInfo($staticStageInfo['reward_detail_id']);
                if(isset($reward['awards']) && $reward['awards']) {
                    tt_reward_to_exchange($reward['awards'], $exchange);
                    $rewardList = tt_get_view_rewards($reward['awards']);
                }
            }

            $currLuckNum = $playerStageDetailInfo['luck_num'] + 1;
            //附加奖励
            //是否触发稀有保底
            $isMustRare = ($currLuckNum >= $staticStageInfo['luck_extra_rare_num']) ? 1 : 0;
            $staticExtraReward = $this->_getExtraReward($stageId, $isMustRare);
            //稀有
            if ($staticExtraReward['type'] == 2){
                $updateStageDetailInfo['luck_num'] = 0;
                $extraRewardIsRare = 1;
            }else{
                $updateStageDetailInfo['luck_num'] = $currLuckNum;
            }

            if (!empty($staticExtraReward['reward_detail_id'])){
                $extraReward =  Static_Data::getRewardDetailInfo($staticExtraReward['reward_detail_id']);
                if(isset($extraReward['awards']) && $extraReward['awards']) {
                    tt_reward_to_exchange($extraReward['awards'], $exchange);
                    $extraRewardList = tt_get_view_rewards($extraReward['awards']);
                }
            }

            //发奖励
            $exchangeRes = M('User_Player')->exchange($exchange);

            //--1.更新最后一次通关关卡id
            if($staticStageInfo['type'] == self::STAGE_TYPE_ADVANCE) {
                $updateStageInfo['last_advance_stage_id'] = $stageId;
                $updateStageInfo['curr_advance_stage_id'] = $currStageId;
            } else {
                $updateStageInfo['last_stage_id'] = $stageId;
                $updateStageInfo['curr_stage_id'] = $currStageId;
            }

            //--2.通关数量+1
            $this->redis->hIncrByPlayerActivityStageInfo($this->uid, $staticStageInfo['activity_id'], array('clearance_num' => 1), $this->playerExpireTime);

            //--3.更新通关时间和手气值
            $this->redis->setPlayerActivityStageDetailInfo($this->uid, $staticStageInfo['activity_id'], $stageId, $updateStageDetailInfo, $this->playerExpireTime);

            //增加活跃经验
            if(!empty($activityConfig['first_exp'])) {
                $levelList = Static_Data::getActivityStageLevelRewardList($staticStageInfo['activity_id']);
                $minLevelId = current($levelList);
                $updateStageInfo['exp'] = $playerStageInfo['exp'] ?? 0;
                $updateStageInfo['level_id'] = $playerStageInfo['level_id'] ?? 0;
                $updateStageInfo['level_up_exp'] = $playerStageInfo['level_up_exp'] ?? 0;
                $updateStageInfo['extra_exp'] = $playerStageInfo['extra_exp'] ?? 0;
                $this->expToLevel($minLevelId, $activityConfig['upgrade_exp'], $activityConfig['first_exp'], $updateStageInfo);
                $updateStageInfo['all_exp'] = $activityConfig['first_exp'];

            }

            //触发红点
            M('User_Activity')->triggerFlag($staticActivityInfo['type'], $staticActivityInfo['id'], $staticActivityInfo['pid'], $staticActivityInfo['group']);

        }else{
            if (!empty($freeHasNum)){
                //触发红点
                M('User_Activity')->triggerFlag($staticActivityInfo['type'], $staticActivityInfo['id'], $staticActivityInfo['pid'], $staticActivityInfo['group']);
            }
        }

        //设置玩家活动关卡信息
        $this->redis->setPlayerActivityStageInfo($this->uid, $staticStageInfo['activity_id'], $updateStageInfo, $this->playerExpireTime);

        //挑战日志
        M('Common_Tracer')->trace(Model_Common_Tracer::ACTIVITY_STAGE_FIGHT, $this->uid, 1, $stageId, array($isWin ?? 0, $staticStageInfo['activity_id']));

        return array(
            'exchange'        => $exchangeRes,
            'match_info'      => $matchInfo,
            'reward_all_list' => array('reward_list' => $rewardList, 'extra_reward_list' => $extraRewardList, 'extra_reward_is_rare' => $extraRewardIsRare),
        );
    }

    /**
     * @desc 关卡扫荡
     * @param int $stageId
     * @param int $num 扫荡次数
     * @throws Exception
     * @return array
     */
    public function stageSweep($stageId, $num){
        //加锁
        $this->addLock();

        //当前关卡静态数据
        $staticStageInfo = Static_Data::getActivityStageInfo($stageId);
        if (empty($staticStageInfo)){
            E(Constant_Status::PARAM_ERROR);
        }

        //活动必须在有效期内
        $staticActivityInfo = Static_Data::getActivityInfo($staticStageInfo['activity_id']);
        if (!$staticActivityInfo) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }

        $now = tt_time();

        //活动状态
        if (empty($staticActivityInfo["state"])) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        //活动是否开始
        if ($now < $staticActivityInfo["start_time"]) {
            E(Constant_Status::ACTIVITY_NOT_BEGIN);
        }
        //活动是否结束
        if ($now > $staticActivityInfo["end_time"]) {
            E(Constant_Status::ACTIVITY_HAS_END);
        }
        //验证类型
        if (!in_array($staticActivityInfo["type"], array(Constant_Param::ACTIVITY_STAGE))) {
            E(Constant_Status::PARAM_ERROR);
        }

        //{"free_day_max_num":5,"buy_cost_type":2,"buy_cost_num":1}
        $activityConfig = json_decode($staticActivityInfo['arg'], true);
        if (empty($activityConfig)){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }

        //获取玩家关卡信息
        $playerStageInfo = $this->redis->getPlayerActivityStageInfo($this->uid, $staticStageInfo['activity_id']);
        $playerStageInfo['free_last_day'] = !empty($playerStageInfo['free_last_day']) ? $playerStageInfo['free_last_day'] : 0;
        $playerStageInfo['free_last_day_num'] = !empty($playerStageInfo['free_last_day_num']) ? $playerStageInfo['free_last_day_num'] : 0;
        $playerStageInfo['buy_num'] = !empty($playerStageInfo['buy_num']) ? $playerStageInfo['buy_num'] : 0;

        //获取玩家活动关卡详细信息
        $playerStageDetailInfo = $this->redis->getPlayerActivityStageDetailInfo($this->uid, $staticStageInfo['activity_id'], $stageId);
        $playerStageDetailInfo['luck_num'] = !empty($playerStageDetailInfo['luck_num']) ? $playerStageDetailInfo['luck_num'] : 0;

        //必须通关后才允许扫荡
        if (empty($playerStageDetailInfo['clearance_time'])){
            E(Constant_Status::ACTIVITY_STAGE_NOT_CLEARANCE);
        }

        //-------------验证精力是否足够------------------//
        //已使用免费次数
        $freeUseNum = 0;

        $date = date('Ymd');
        //已使用免费次数
        if (!empty($playerStageInfo['free_last_day']) && $playerStageInfo['free_last_day'] == $date){
            $freeUseNum = !empty($playerStageInfo['free_last_day_num']) ? $playerStageInfo['free_last_day_num'] : 0;
        }

        //剩余可使用免费次数
        $freeHasNum = ($activityConfig['free_day_max_num'] - $freeUseNum) > 0 ? $activityConfig['free_day_max_num'] - $freeUseNum : 0;

        //购买可使用次数
        $buyHasNum = !empty($playerStageInfo['buy_num']) ? $playerStageInfo['buy_num'] : 0;

        //总次数
        $totalHasNum = $buyHasNum + $freeHasNum;
        if ($totalHasNum < $num){
            E(Constant_Status::ACTIVITY_STAGE_CHALLENGE_TIMES_NOT_ENOUGH);
        }

        //消耗购买的挑战次数
        if (empty($freeHasNum)){
            //累计本轮已使用次数
            $updateStageInfo = array('buy_num' => $buyHasNum - $num);
        }else{
            //免费次数够扣
            if ($freeHasNum >= $num){
                $updateStageInfo = array('free_last_day' => $date, 'free_last_day_num' => $freeUseNum + $num);
            }else{
                $buySubNum = $num - $freeHasNum;
                $updateStageInfo = array('free_last_day' => $date, 'free_last_day_num' => $freeUseNum + $freeHasNum, 'buy_num' => $buyHasNum - $buySubNum);
            }
        }



        $rewardList = array();

        //--2.关卡奖励
        $exchange = array();
        if (!empty($staticStageInfo['reward_detail_id'])){
            $reward =  Static_Data::getRewardDetailInfo($staticStageInfo['reward_detail_id']);
            if(isset($reward['awards']) && $reward['awards']) {
                tt_reward_to_exchange($reward['awards'], $exchange, $num);
                $rewardList = tt_get_view_rewards($reward['awards']);
            }
        }

        $res = array();

        $updateStageDetailInfo = array();
        //扫荡
        for($currNum = 1; $currNum <= $num; $currNum++){
            $extraRewardList = array();
            //附加奖励是否为稀有
            $extraRewardIsRare = 0;

            $currLuckNum = $playerStageDetailInfo['luck_num'] + 1;
            //附加奖励
            //是否触发稀有保底
            $isMustRare = ($currLuckNum >= $staticStageInfo['luck_extra_rare_num']) ? 1 : 0;
            $staticExtraReward = $this->_getExtraReward($stageId, $isMustRare);
            //稀有
            if ($staticExtraReward['type'] == 2){
                $updateStageDetailInfo['luck_num'] = 0;
                $extraRewardIsRare = 1;
            }else{
                $updateStageDetailInfo['luck_num'] = $currLuckNum;
            }

            $playerStageDetailInfo['luck_num'] = $updateStageDetailInfo['luck_num'];

            if (!empty($staticExtraReward['reward_detail_id'])){
                $extraReward =  Static_Data::getRewardDetailInfo($staticExtraReward['reward_detail_id']);
                if(isset($extraReward['awards']) && $extraReward['awards']) {
                    tt_reward_to_exchange($extraReward['awards'], $exchange);
                    $extraRewardList = tt_get_view_rewards($extraReward['awards']);
                }
            }

            $res[] = array('reward_list' => $rewardList, 'extra_reward_list' => $extraRewardList, 'extra_reward_is_rare' => $extraRewardIsRare);
        }

        //发奖励
        $exchangeRes = M('User_Player')->exchange($exchange);

        //增加活跃经验
        if(!empty($activityConfig['sweep_exp'])) {
            $levelList = Static_Data::getActivityStageLevelRewardList($staticStageInfo['activity_id']);
            $minLevelId = current($levelList);
            $addExp = $activityConfig['sweep_exp'] * $num;
            $updateStageInfo['exp'] = $playerStageInfo['exp'] ?? 0;
            $currentLevelId = $updateStageInfo['level_id'] = $playerStageInfo['level_id'] ?? 0;
            $updateStageInfo['level_up_exp'] = $playerStageInfo['level_up_exp'] ?? 0;
            $updateStageInfo['extra_exp'] = $playerStageInfo['extra_exp'] ?? 0;
            $this->expToLevel($minLevelId, $activityConfig['upgrade_exp'], $addExp, $updateStageInfo);
            $updateStageInfo['all_exp'] = $addExp;

            //奖励红点
            if($updateStageInfo['level_id'] > $currentLevelId) {
                $flag = M('User_Activity')->resetActivityFlag($staticActivityInfo['id'], $staticActivityInfo['type'], $staticActivityInfo['pid'], $staticActivityInfo['group'], array('level_id' => $updateStageInfo['level_id']));
                M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$staticActivityInfo['id'] => $flag]]], [$this->uid]);
            }
        }
        //--1.更新消耗数据
        $this->redis->setPlayerActivityStageInfo($this->uid, $staticStageInfo['activity_id'], $updateStageInfo, $this->playerExpireTime);

        //--更新通关时间和手气值
        $this->redis->setPlayerActivityStageDetailInfo($this->uid, $staticStageInfo['activity_id'], $stageId, $updateStageDetailInfo, $this->playerExpireTime);

        //挑战日志
        M('Common_Tracer')->trace(Model_Common_Tracer::ACTIVITY_STAGE_FIGHT, $this->uid, $num, $stageId, array(1, $staticStageInfo['activity_id'], 1));

        if (!empty($freeHasNum)){
            //触发红点
            M('User_Activity')->triggerFlag($staticActivityInfo['type'], $staticActivityInfo['id'], $staticActivityInfo['pid'], $staticActivityInfo['group']);
        }

        return array(
            'exchange'        => $exchangeRes,
            'reward_all_list' => $res,
        );
    }

    /**
     * @desc 获取额外奖励
     * @param $stageId
     * @param $isMustRare int 是否必出稀有
     * @throws Exception
     * @return array
     */
    private function _getExtraReward($stageId, $isMustRare = 0){

        $weightList = $rareWeightList = array();

        //附加奖励
        $staticStageRewardExtraList = Static_Data::getActivityStageRewardExtraList($stageId);
        if (!empty($staticStageRewardExtraList)){
            foreach ($staticStageRewardExtraList as $staticStageRewardExtraRow){
                $staticRewardExtraInfo = Static_Data::getActivityStageRewardExtraInfo($staticStageRewardExtraRow['id']);
                //普通权重
                if (!empty($staticRewardExtraInfo['weight'])){
                    $weightList[$staticRewardExtraInfo['id']] = $staticRewardExtraInfo['weight'];
                }
                //稀有权重
                if (!empty($staticRewardExtraInfo['rare_weight'])){
                    $rareWeightList[$staticRewardExtraInfo['id']] = $staticRewardExtraInfo['rare_weight'];
                }
            }
        }

        if ($isMustRare){
            $chosenId = tt_random_by_weight($rareWeightList);
        }else{
            $chosenId = tt_random_by_weight($weightList);
        }

        if (empty($chosenId)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $staticRewardExtraInfo = Static_Data::getActivityStageRewardExtraInfo($chosenId);

        return $staticRewardExtraInfo;
    }

    /**
     * @desc 购买挑战次数
     * @param int $activityId
     * @param int $num 扫荡次数
     * @throws Exception
     * @return array
     */
    public function buyChallengeNum($activityId, $num){
        //加锁
        $this->addLock();

        //活动是否有效
        $staticActivityInfo = Static_Data::getActivityInfo($activityId);
        if (!$staticActivityInfo) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }

        $now = tt_time();

        //活动状态
        if (empty($staticActivityInfo["state"])) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        //活动是否开始
        if ($now < $staticActivityInfo["start_time"]) {
            E(Constant_Status::ACTIVITY_NOT_BEGIN);
        }
        //活动是否结束
        if ($now > $staticActivityInfo["end_time"]) {
            E(Constant_Status::ACTIVITY_HAS_END);
        }

        if (!in_array($staticActivityInfo["type"], array(Constant_Param::ACTIVITY_STAGE))) {
            E(Constant_Status::PARAM_ERROR);
        }

        //{"free_day_max_num":5,"buy_cost_type":2,"buy_cost_num":1}
        $activityConfig = json_decode($staticActivityInfo['arg'], true);
        if (empty($activityConfig['buy_cost_num'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }

        //获取玩家关卡信息
        $playerStageInfo = $this->redis->getPlayerActivityStageInfo($this->uid, $activityId);
        $playerStageInfo['buy_num'] = !empty($playerStageInfo['buy_num']) ? $playerStageInfo['buy_num'] : 0;

        //--1.更新消耗数据
        $this->redis->setPlayerActivityStageInfo($this->uid, $activityId, array('buy_num' => $playerStageInfo['buy_num'] + $num), $this->playerExpireTime);

        //--2.扣除玩家资源
        $exchange = array();
        tt_cost_to_exchange(array(array($activityConfig['buy_cost_type'] , 0 , $activityConfig['buy_cost_num'] * $num)), $exchange);

        //发奖励
        $exchangeRes = M('User_Player')->exchange($exchange);

        return array(
            'exchange'        => $exchangeRes,
        );
    }

    /**
     * @desc 获取活动闯关任务红点
     * @param $activityId
     * @return int
     * @throws Exception
     */
    public function getTaskRed($activityId){
        $flag = 0;

        //获取玩家活动关卡信息
        $playerActivityStageInfo = $this->redis->getPlayerActivityStageInfo($this->uid, $activityId);
        $playerActivityStageInfo['clearance_num'] = !empty($playerActivityStageInfo['clearance_num']) ? $playerActivityStageInfo['clearance_num'] : 0;

        //通关奖励
        $staticActivityStageTaskList = Static_Data::getActivityStageTaskList($activityId);
        if (!empty($staticActivityStageTaskList)){
            foreach ($staticActivityStageTaskList as $key => $staticActivityStageTaskRow){
                //获取玩家任务信息
                $playerTaskInfo = $this->redis->getPlayerActivityStageTaskInfo($this->uid, $staticActivityStageTaskRow['id']);

                //获取活动关卡任务信息
                $staticTaskInfo = Static_Data::getActivityStageTaskInfo($staticActivityStageTaskRow['id']);

                //未达成或者已达成未领奖则显示此数据
                if ($playerActivityStageInfo['clearance_num'] >= $staticTaskInfo['num'] && empty($playerTaskInfo['gain_reward_time'])){
                    $flag = 1;
                    break;
                }
            }
        }

        return $flag;
    }

    /**
     * 等级奖励红点
     * @param $activityInfo
     * @return int
     * @throws Exception
     */
    public function getActivityStageLevelRewardRed($activityInfo, $data = array()) {
        //获取玩家当前任务等级信息
        $playerStageInfo = $this->redis->getPlayerActivityStageInfo($this->uid, $activityInfo['id'], array('buy_time', 'buy_final_time', 'level_id'));

        if(!empty($data['level_id'])) {
            $playerStageInfo['level_id'] = $data['level_id'];
        } else {
            $playerStageInfo['level_id'] = $playerStageInfo['level_id'] ?: 0;
        }
        //是否购买特训课程
        $isBuyFinal = $isBuy = 0;
        if(!empty($data['buy_type'])) {
            if($data['buy_type'] == 1) {
                $isBuy = 1;
            } else {
                $isBuyFinal = 1;
            }
        } else {
            $isBuy = !empty($playerStageInfo['buy_time']) ? 1 : 0;
            $isBuyFinal = !empty($playerStageInfo['buy_final_time']) ? 1 : 0;
        }
        $levelList = Static_Data::getActivityStageLevelRewardList($activityInfo['id']);
        $playerReceivedInfos = $this->redis->getActivityStageLevelRewards($activityInfo['id'], $activityInfo['batch_no'], array_values($levelList), $this->uid);
        $flag = 0;

        $currentLevel = 0;
        if(!empty($playerStageInfo['level_id'])) {
            $currentLevelInfo = Static_Data::getActivityStageLevelRewardInfo($playerStageInfo['level_id']);
            $currentLevel = $currentLevelInfo['level'];
        }
        foreach ($levelList as $index => $id) {
            $info = Static_Data::getActivityStageLevelRewardInfo($id);
            if($currentLevel < $info['level']) {
                continue;
            }
            //获取玩家领取等级奖励列表
            $playerReceivedInfo = $playerReceivedInfos[$index];
            if(empty($playerReceivedInfo) && !empty($info['reward_detail_id'])) {
                $flag = 1;
                break;
            }

            if(!empty($isBuy) && empty($playerReceivedInfo['is_receive']) && !empty($info['advance_reward_detail_id'])) {
                $flag = 1;
                break;
            }

            if(!empty($isBuyFinal) && empty($playerReceivedInfo['is_receive_final']) && !empty($info['final_reward_detail_id'])) {
                $flag = 1;
                break;
            }

        }

        return $flag;
    }

    /**
     * 任务等级奖励列表
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function getActivityStageLevelList($activityId) {
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_STAGE, 'reward_end_time');
        //获取玩家当前任务等级信息
        $playerStageInfo = $this->redis->getPlayerActivityStageInfo($this->uid, $activityId, array('buy_time', 'buy_final_time', 'level_id', 'advance_extra_reward_num', 'extra_reward_num', 'exp'));

        $currentLevelId = $playerStageInfo['level_id'] ?: 0;
        $currentLevelInfo = array();
        $currentLevel = 0;
        if(!empty($currentLevelId)) {
            $currentLevelInfo = Static_Data::getActivityStageLevelRewardInfo($currentLevelId);
            $currentLevel = $currentLevelInfo['level'];
        }
        //是否购买进阶课程
        $isBuy = !empty($playerStageInfo['buy_time']) ? 1 : 0;
        $isBuyFinal = !empty($playerStageInfo['buy_final_time']) ? 1 : 0;
        $levelList = Static_Data::getActivityStageLevelRewardList($activityId);
        $activityConfig = json_decode($activityInfo['arg'], true);
        if (empty($activityConfig['advance_reward_detail_id'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }

        $playerReceivedInfos = $this->redis->getActivityStageLevelRewards($activityId, $activityInfo['batch_no'], array_values($levelList), $this->uid);
        $list = array();
        foreach ($levelList as $index => $id) {
            //获取玩家领取等级奖励列表
            $playerReceivedInfo = $playerReceivedInfos[$index];
            $info = Static_Data::getActivityStageLevelRewardInfo($id);
            //0未完成,1可领取 2已领取
            $info['is_has'] = $currentLevel >= $info['level'] ? 1 : 0;
            $info['is_has_advance'] = $info['is_has_final'] = 0;
            if(isset($playerReceivedInfo['is_receive'])) {
                $info['is_has'] = 2;
            }

            if(!empty($isBuy)) {
                $info['is_has_advance'] = $info['is_has'] ? 1 : 0;
                if(!empty($playerReceivedInfo) && !empty($playerReceivedInfo['is_receive'])) {
                    $info['is_has_advance'] = 2;
                }
            }

            if(!empty($isBuyFinal)) {
                $info['is_has_final'] = $info['is_has'] ? 1 : 0;
                if(!empty($playerReceivedInfo) && !empty($playerReceivedInfo['is_receive_final'])) {
                    $info['is_has_final'] = 2;
                }
            }
            $rewardDetail = Static_Data::getRewardDetailInfo($info['reward_detail_id']);
            $info['reward_info'] = tt_get_view_rewards($rewardDetail['awards']);

            $info['final_reward_info'] = $info['advance_reward_info'] = array();
            if(!empty($info['advance_reward_detail_id'])) {
                $advanceRewardDetail = Static_Data::getRewardDetailInfo($info['advance_reward_detail_id']);
                $info['advance_reward_info'] = tt_get_view_rewards($advanceRewardDetail['awards']);
            }

            if(!empty($info['final_reward_detail_id'])) {
                $advanceRewardDetail = Static_Data::getRewardDetailInfo($info['final_reward_detail_id']);
                $info['final_reward_info'] = tt_get_view_rewards($advanceRewardDetail['awards']);
            }


            $list[] = $info;
        }

        //购买通行证奖励预览
        $previewRewardList = array();
        if(!empty($activityConfig['advance_reward_detail_id'])) {
            $previewRewardInfo = Static_Data::getRewardDetailInfo($activityConfig['advance_reward_detail_id']);
            $previewRewardList = tt_get_view_rewards($previewRewardInfo['awards']);
        }

        //购买通行证奖励预览
        $previewFinalRewardList = array();
        if(!empty($activityConfig['final_reward_detail_id'])) {
            $finalRewardInfo = Static_Data::getRewardDetailInfo($activityConfig['final_reward_detail_id']);
            $previewFinalRewardList = tt_get_view_rewards($finalRewardInfo['awards']);
        }
        $finalPrice = $activityConfig['final_price'] ?? 0;
        $showFinalPrice = $activityConfig['show_final_price'] ?? $finalPrice;
        if(!empty($showFinalPrice)) {
            $finalPrice = M("User_Payment")->getInitPrice($showFinalPrice);
        }
        return array(
            'list' => $list,
            'is_advance' => $isBuy,
            'is_final' => $isBuyFinal,
            'end_time' => $activityInfo['end_time'],
            'reward_end_time' => $activityInfo['reward_end_time'],
            'image_bg' => $activityConfig['banner'] ?? '',
            'icon' => $activityConfig['icon'] ?? '',
            'preview_reward_list' => $previewRewardList,
            'preview_final_reward_list' => $previewFinalRewardList,
            'level' => $currentLevelInfo['level'] ?? 0,
            'exp' => $playerStageInfo['exp'] ?: 0,
            'advance_price' => M("User_Payment")->getInitPrice($activityConfig['advance_price']),
            'final_price' => $finalPrice,
            'upgrade_exp' => $activityConfig['upgrade_exp'],
            'image' => $activityConfig['level_image'],
            'first_exp' => $activityConfig['first_exp'],
            'sweep_exp' => $activityConfig['sweep_exp'],
        );
    }

    /**
     * 领取任务奖励
     * @param $activityId
     * @return array[]
     * @throws Exception
     */
    public function receiveActivityStageLevelReward($activityId) {
        $this->addLock();
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_STAGE, 'reward_end_time');
        //获取玩家当前任务等级信息
        $playerStageInfo = $this->redis->getPlayerActivityStageInfo($this->uid, $activityId, array('buy_time', 'buy_final_time', 'level_id', 'advance_extra_reward_num', 'extra_reward_num', 'extra_exp'));

        $playerStageInfo['level_id'] = $playerStageInfo['level_id'] ?: 0;
        $currentLevel = 0;
        if(!empty($playerStageInfo['level_id'])) {
            $currentLevelInfo = Static_Data::getActivityStageLevelRewardInfo($playerStageInfo['level_id']);
            $currentLevel = $currentLevelInfo['level'];
        }
        //是否购买特训课程
        $isBuy = !empty($playerStageInfo['buy_time']) ? 1 : 0;
        $isBuyFinal = !empty($playerStageInfo['buy_final_time']) ? 1 : 0;
        $levelList = Static_Data::getActivityStageLevelRewardList($activityId);
        $playerReceivedInfos = $this->redis->getActivityStageLevelRewards($activityId, $activityInfo['batch_no'], array_values($levelList), $this->uid);
        $exchange = $data = array();
        $nowTime = tt_time();
        foreach ($levelList as $index => $id) {
            $info = Static_Data::getActivityStageLevelRewardInfo($id);
            if($currentLevel < $info['level']) {
                continue;
            }
            //获取玩家领取等级奖励列表
            $playerReceivedInfo = $playerReceivedInfos[$index];
            if(empty($playerReceivedInfo)) {
                $rewardDetail = Static_Data::getRewardDetailInfo($info['reward_detail_id']);
                tt_reward_to_exchange($rewardDetail['awards'], $exchange);
            }

            if(!empty($isBuy) && empty($playerReceivedInfo['is_receive'])) {
                $advanceRewardDetail = Static_Data::getRewardDetailInfo($info['advance_reward_detail_id']);
                tt_reward_to_exchange($advanceRewardDetail['awards'], $exchange);
            }

            if(!empty($isBuyFinal) && empty($playerReceivedInfo['is_receive_final'])) {
                $advanceRewardDetail = Static_Data::getRewardDetailInfo($info['final_reward_detail_id']);
                tt_reward_to_exchange($advanceRewardDetail['awards'], $exchange);
            }

            //添加玩家领取记录
            $data = array(
                'is_receive' => $isBuy,
                'is_receive_final' => $isBuyFinal,
                'create_time' => $nowTime,
            );
            $this->redis->addActivityStageLevelReward($activityId, $activityInfo['batch_no'], $id, $data, $this->uid, $this->playerExpireTime);
        }

        //奖励红点
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('is_level_flag' => 1));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);

        $exchangeResult = array();
        if(!empty($exchange)) {
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        return array(
            'exchange' => $exchangeResult
        );
    }

    /**
     * 购买进阶闯关通行证
     * @param $activityId
     * @param $type 1 第一档 2第二档
     * @param $extra
     * @return mixed
     * @throws Exception
     */
    public function buyActivityStageAdvanceReward($activityId, $type, $extra){
        //添加防并发锁
        $this->addLock();
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_STAGE);

        $activityConfig = json_decode($activityInfo['arg'], true);


        //获取玩家当前任务等级信息
        $playerStageInfo = $this->redis->getPlayerActivityStageInfo($this->uid, $activityId, array('buy_time', 'buy_final_time', 'level_id'));

        if($type == 1) {
            $price = $activityConfig['advance_price'];
            //当期只能购买一次
            if(!empty($playerStageInfo['buy_time'])){
                E(Constant_Status::ACTIVE_ONLY_BUY_ONE);
            }
        } else {
            $price = $activityConfig['final_price'];
            //当期只能购买一次
            if(!empty($playerStageInfo['buy_final_time'])){
                E(Constant_Status::ACTIVE_ONLY_BUY_ONE);
            }
        }
        if (empty($price)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $args = array_merge($extra, array(
            'type' => Constant_Param::EXCHANGE_TO_ACTIVITY_STAGE_REWARD,
            'type_id' => $activityId,
            'payment_id' => $type,
            'num' => $price,
            'name' => $activityConfig['title'],
        ));

        $exchange = array();
        M("User_Payment")->setArgs($args);
        list($payOk, $result) = M('User_Player')->pay($exchange);
        return $result;
    }

    /**
     * 购买发货
     * @param $playerId
     * @param array $exchange
     * @return array
     */
    public function finishBuyActivityStageReward($activityId, $type, $exchange = array()) {
        $nowTime = tt_time();
        $activityInfo = Static_Data::getActivityInfo($activityId);
        //设置玩家活动关卡信息
        if($type == 1) {
            $upDate = array('buy_time' => $nowTime);
        } else {
            $upDate = array('buy_final_time' => $nowTime);
        }
        $this->redis->setPlayerActivityStageInfo($this->uid, $activityId, $upDate, $this->playerExpireTime);
        $exchangeResult = [];
        //发放奖励
        if($exchange){
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        //奖励红点
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('buy_type' => 1));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);

        return [
            'exchange' => $exchangeResult,
        ];
    }

    /**
     * 处理经验提升等级
     * @param $minLevelId
     * @param $upgradeExp
     * @param $exp
     * @param array $playerTaskInfo
     * @return mixed
     * @throws Exception
     */
    public function expToLevel($minLevelId, $upgradeExp, $exp, &$playerTaskInfo = array())
    {
        $playerTaskInfo['exp'] = $playerTaskInfo['exp'] ?: 0;
        $currentLevelId = $playerTaskInfo['level_id'] = $playerTaskInfo['level_id'] ?: 0;
        $playerTaskInfo['level_up_exp'] = $playerTaskInfo['level_up_exp'] ?: 0;
        $playerTaskInfo['extra_exp'] = $playerTaskInfo['extra_exp'] ?: 0;
        $addExp = $playerTaskInfo['exp'] + $exp;
        //任务等级信息
        if(empty($currentLevelId)) {
            $levelInfo = array(
                'next_level_id' => $minLevelId,
            );
        } else {
            $levelInfo = Static_Data::getActivityStageLevelRewardInfo($currentLevelId);
        }

        if (!empty($levelInfo)) {
            //为0表示已升级到满级
            if (empty($levelInfo['next_level_id'])) {
                //记录玩家满级后多余的活跃度
                $playerTaskInfo['exp'] = $playerTaskInfo['level_up_exp'];
                $playerTaskInfo['extra_exp'] += $exp;
            } else {
                //减去当前升级所需经验得到剩余经验
                $surplusExp = $addExp - $upgradeExp;
                if ( $surplusExp < 0 ) {
                    $playerTaskInfo['level_up_exp'] = $upgradeExp;
                    $playerTaskInfo['exp'] = $addExp;
                } else {
                    //递归调用
                    $playerTaskInfo['exp'] = 0;
                    $playerTaskInfo['level_id'] = $levelInfo['next_level_id'];
                    $playerTaskInfo['level_up_exp'] = $upgradeExp;
                    $this->expToLevel($minLevelId, $upgradeExp, $surplusExp, $playerTaskInfo);
                }
            }
        }
    }

    /**
     * @desc 获取免费红点
     * @param $activityInfo
     * @return int
     */
    public function getFreeNumRed($activityInfo){
        $activityConfig = json_decode($activityInfo['arg'], true);
        if (empty($activityConfig['free_day_max_num'])){
            return 0;
        }

        //获取玩家关卡信息
        $playerStageInfo = $this->redis->getPlayerActivityStageInfo($this->uid, $activityInfo['id']);
        $playerStageInfo['free_last_day'] = !empty($playerStageInfo['free_last_day']) ? $playerStageInfo['free_last_day'] : 0;
        $playerStageInfo['free_last_day_num'] = !empty($playerStageInfo['free_last_day_num']) ? $playerStageInfo['free_last_day_num'] : 0;

        //已使用免费次数
        $freeUseNum = 0;

        $date = date('Ymd');
        //已使用免费次数
        if (!empty($playerStageInfo['free_last_day']) && $playerStageInfo['free_last_day'] == $date){
            $freeUseNum = !empty($playerStageInfo['free_last_day_num']) ? $playerStageInfo['free_last_day_num'] : 0;
        }

        //剩余可使用免费次数
        $freeHasNum = ($activityConfig['free_day_max_num'] - $freeUseNum) > 0 ? $activityConfig['free_day_max_num'] - $freeUseNum : 0;

        return ($freeHasNum > 0) ? 1 : 0;
    }
}

