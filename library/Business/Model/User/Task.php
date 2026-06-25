<?php
/**
 * 主线任务
 */
class Model_User_Task extends Model_User_Base{
    /** @var Model_Redis_Task $redis */
    private $redis;

    /**
     * 需要修复的任务id，策划改完任务，可能玩家已经之前完成过这些任务，但本次修改，导致玩家本次无法完成
     * @var int[]
     */
    private $repairTasks = [
        100001 => 1,        //加入赛季，之前放在第一个任务，本次调整顺序后，导致玩家又可以领到该任务
        100202 => 1,        //布阵，之前已经完成过，但本次activity_detail新加这个类型，导致玩家完不成
    ];

    public function __construct() {
        parent::__construct();
        /** @var Model_Redis_Season $redis */
        $this->redis = Redis('Task');
    }

    /**
     * 主线任务详情
     * @return array
     * @throws Exception
     */
    public function getTaskInfo() {
        $playerTask = $this->redis->getTask($this->uid, ['task_id', 'reward_time']);
        if(!$playerTask['task_id']) {
            $playerTask['task_id'] = Static_Data::getDefaultTaskId();
        }

        $activityModel = M('User_Activity');
        $staticTaskInfo = Static_Data::getTaskInfo($playerTask['task_id']);
        $staticActivityDetail = Static_Data::getActivityDetailInfo($staticTaskInfo['activity_detail_id']);
        $activityModel->getActivityTimeByPlayer($staticActivityDetail);

        $staticActivity = [
            'start_time' => $staticActivityDetail['start_time'],
            'end_time' => $staticActivityDetail['end_time'],
            'reward_start_time' => $staticActivityDetail['reward_start_time'],
            'reward_end_time' => $staticActivityDetail['reward_end_time'],
        ];
        $activityDetail = $activityModel->formatActivityDetailData($staticActivityDetail, $staticActivity);

        if (isset($this->repairTasks[$playerTask['task_id']])) {
            $typeInfo = current($activityDetail['player_info']['types']);
            //已经完成的任务，本次就直接完成 修改于2024-01-30
            if ($typeInfo['value'] >= $typeInfo['min'] && ($activityDetail['player_info']['reward_state'] != 1)) {
                $this->addLock();
                $activityDetail['player_info']['state'] = 1;
                $activityDetail['player_info']['reward_state'] = 1;
                $activityDetail['player_info']['reward_time'] = 0;
                $activityDetail['player_info']['reward_times'] = 0;
                Redis('PlayerActivity')->setPlayerActivity($this->uid, $staticTaskInfo['activity_detail_id'],
                    $activityDetail['player_info']['batch_no'], [
                        'state' => 1,
                        'reward_time' => 0,
                        'reward_times' => 0,
                    ], $this->playerExpireTime
                );
            }
        }

        $activityDetail['link_url'] = $staticActivityDetail['link_url'];
        $activityDetail['task_id'] = $playerTask['task_id'];
        $activityDetail['guide'] = $staticTaskInfo['guide'];
        $activityDetail['is_sleep'] = $staticTaskInfo['is_sleep'];

        return [
            'info' => $activityDetail,
            'is_finish' => !$staticTaskInfo['next_id'] && $playerTask['reward_time'],
        ];
    }

    /**
     * 领取主线任务奖励
     * @return mixed
     * @throws Exception
     */
    public function reward() {
        $this->addLock();
        $playerTask = $this->redis->getTask($this->uid, ['task_id', 'reward_time']);
        if(!$playerTask['task_id']) {
            $playerTask['task_id'] = Static_Data::getDefaultTaskId();
        }

        $staticTaskInfo = Static_Data::getTaskInfo($playerTask['task_id']);
        if(!$staticTaskInfo) {
            E(Constant_Status::PARAM_ERROR);
        }

        //已完成主线任务
        if(!$staticTaskInfo['next_id'] && $playerTask['reward_time']) {
            E(Constant_Status::PARAM_ERROR);
        }

        if (!$staticTaskInfo['activity_detail_id']) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $activityModel = M('User_Activity');
        $result = $activityModel->activityReward($staticTaskInfo['activity_detail_id']);
        if($staticTaskInfo['next_id']) {
            $this->redis->setTask($this->uid, ['task_id' => $staticTaskInfo['next_id']], $this->playerExpireTime);
        } else {
            $nowTime = tt_time();
            $this->redis->setTask($this->uid, ['reward_time' => $nowTime], $this->playerExpireTime);
        }
        return $result;
    }

    /**
     * 获取任务组详情
     * @return array
     * @throws Exception
     */
    public function getTaskGroup() {
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_TASK_GROUP)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        //获取奖励是否领取
        $playerTaskGroup = $this->redis->getTaskGroup($this->uid, ['task_group_id', 'reward_time']);
        if(empty($playerTaskGroup['task_group_id'])) {
            $taskGroupList = Static_Data::getTaskGroupList();
            $playerTaskGroup['task_group_id'] = current($taskGroupList);
        }
        $groupDetailList = Static_Data::getTaskGroupDetailList($playerTaskGroup['task_group_id']);

        $taskGroupInfo = Static_Data::getTaskGroupInfo($playerTaskGroup['task_group_id']);
        $reward = Static_Data::getRewardDetailInfo($taskGroupInfo['reward_detail_id']);
        $taskGroupInfo['reward_info'] = tt_get_view_rewards($reward['awards']);

        $finishNum = 0;
        $list = array();
        foreach ($groupDetailList as $info) {
            $staticTaskInfo = Static_Data::getTaskInfo($info['task_id']);
            $staticActivityDetail = Static_Data::getActivityDetailInfo($staticTaskInfo['activity_detail_id']);
            $staticTaskInfo['title'] = $staticActivityDetail['description'];
            $staticTaskInfo['link_url'] = $staticActivityDetail['link_url'];
            M('User_Activity')->getActivityTimeByPlayer($staticActivityDetail);
            $staticActivityDetail['batch_no'] = date('Ymd', $staticActivityDetail['start_time']);
            $batchNo = $batchNo = M('User_Activity')->getBatchNo($staticActivityDetail);
            $playerActivityInfo = Redis('PlayerActivity')->getPlayerActivity($this->uid, $staticTaskInfo['activity_detail_id'], $batchNo, ['state']);
            $staticTaskInfo['is_finish'] = 0;
            if(!empty($playerActivityInfo['state'])) {
                $finishNum ++;
                $staticTaskInfo['is_finish'] = 1;
            }
            $list[] = $staticTaskInfo;
        }

        $totalNum = count($groupDetailList);
        $taskGroupInfo['is_received'] = 0;
        if($finishNum >= $totalNum) {
            $taskGroupInfo['is_received'] = 1;
        }
        if(!empty($playerTaskGroup['reward_time'])) {
            $taskGroupInfo['is_received'] = 2;
        }
        return array(
            'info' => $taskGroupInfo,
            'list' => $list,
            'finish_num' => $finishNum,
            'total_num' => $totalNum,
        );
    }

    /**
     * 获取任务组详情
     * @return array
     * @throws Exception
     */
    public function receiveTaskGroupReward() {
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_TASK_GROUP)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        //获取奖励是否领取
        $playerTaskGroup = $this->redis->getTaskGroup($this->uid, ['task_group_id', 'reward_time']);
        if(empty($playerTaskGroup['task_group_id'])) {
            $taskGroupList = Static_Data::getTaskGroupList();
            $playerTaskGroup['task_group_id'] = current($taskGroupList);
        }

        if(!empty($playerTaskGroup['reward_time'])) {
            E(Constant_Status::REWARD_HAS_DRAW);
        }

        $groupDetailList = Static_Data::getTaskGroupDetailList($playerTaskGroup['task_group_id']);

        $taskGroupInfo = Static_Data::getTaskGroupInfo($playerTaskGroup['task_group_id']);
        $reward = Static_Data::getRewardDetailInfo($taskGroupInfo['reward_detail_id']);

        $finishNum = 0;
        foreach ($groupDetailList as $info) {
            $staticTaskInfo = Static_Data::getTaskInfo($info['task_id']);
            $staticActivityDetail = Static_Data::getActivityDetailInfo($staticTaskInfo['activity_detail_id']);
            M('User_Activity')->getActivityTimeByPlayer($staticActivityDetail);
            $staticActivityDetail['batch_no'] = date('Ymd', $staticActivityDetail['start_time']);
            $batchNo = M('User_Activity')->getBatchNo($staticActivityDetail);
            $playerActivityInfo = Redis('PlayerActivity')->getPlayerActivity($this->uid, $staticTaskInfo['activity_detail_id'], $batchNo, ['state']);
            if(!empty($playerActivityInfo['state'])) {
                $finishNum ++;
            }
        }


        if($finishNum < count($groupDetailList)) {
            E(Constant_Status::ACTIVITY_REWARD_NOT_FINISH);
        }

        $exchange =  array();
        tt_reward_to_exchange($reward['awards'], $exchange);
        $exchangeResult = M("User_Player")->exchange($exchange);

        //更新玩家数据
        if($taskGroupInfo['next_id']) {
            $this->redis->setTaskGroup($this->uid, ['task_group_id' => $taskGroupInfo['next_id'], 'reward_time' => 0], $this->playerExpireTime);
        } else {
            $nowTime = tt_time();
            $this->redis->setTaskGroup($this->uid, ['task_group_id' => $playerTaskGroup['task_group_id'], 'reward_time' => $nowTime], $this->playerExpireTime);
        }

        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'taskGroup', array('task_group_id' => $taskGroupInfo['next_id']));

        return array(
            'exchange' => $exchangeResult,
        );
    }

    /**
     * 更新红点
     * @param $taskGroupId
     * @return int[]
     * @throws Exception
     */
    public function queueUpdateFlag($taskGroupId) {
        if(empty($taskGroupId)) {
            $playerTaskGroup = $this->redis->getTaskGroup($this->uid, ['task_group_id', 'reward_time']);
            if(empty($playerTaskGroup['task_group_id'])) {
                $taskGroupList = Static_Data::getTaskGroupList();
                $playerTaskGroup['task_group_id'] = current($taskGroupList);
            }
        } else {
            $playerTaskGroup['task_group_id'] = $taskGroupId;
        }

        $flag = 0;
        if(empty($playerTaskGroup['reward_time'])) {
            $groupDetailList = Static_Data::getTaskGroupDetailList($playerTaskGroup['task_group_id']);

            $totalNum = $finishNum = count($groupDetailList);
            foreach ($groupDetailList as $info) {
                $staticTaskInfo = Static_Data::getTaskInfo($info['task_id']);
                $staticActivityDetail = Static_Data::getActivityDetailInfo($staticTaskInfo['activity_detail_id']);
                M('User_Activity')->getActivityTimeByPlayer($staticActivityDetail);
                $staticActivityDetail['batch_no'] = date('Ymd', $staticActivityDetail['start_time']);
                $batchNo = M('User_Activity')->getBatchNo($staticActivityDetail);
                $playerActivityInfo = Redis('PlayerActivity')->getPlayerActivity($this->uid, $staticTaskInfo['activity_detail_id'], $batchNo, ['state']);
                if(empty($playerActivityInfo['state'])) {
                    $finishNum --;
                    break;
                }
            }
            if(!empty($totalNum) && $totalNum == $finishNum) {
                $flag = 1;
            }
        }

        //更新红点
        Redis('Flag')->setPlayerFlag($this->uid, ['task_group' => $flag], $this->playerExpireTime);
        Redis()->commitMulti();
        return array(
            'task_group' => $flag,
        );
    }
}
