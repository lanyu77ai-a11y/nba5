<?php

class Model_User_ActiveSystem extends Model_User_Base {

    public $period;

    /** @var Model_Redis_ActiveSystem $redis */
    private $redis;
    public function __construct()
    {
        parent::__construct();
        $this->period = tt_monday_date_format();
        /** @var Model_Redis_ActiveSystem $redis */
        $this->redis = Redis('ActiveSystem');
    }

    /**
     * 活跃任务首页
     * @param $type
     * @return array
     * @throws Exception
     */
    public function index($type) {
        $activeInfo = Static_Data::getActiveInfo();
        $list = array();
        $dailyBatchNo = date('Ymd');
        $weekBatchNo = $this->period;

        //获取玩家当前任务等级信息
        $monthBatchNo = date('Ym01');
        $playerActiveInfo = $this->redis->getPlayerActiveInfo($monthBatchNo, $this->uid, array('exp', 'level_id', 'level_up_exp', 'buy_time'));
        $playerActiveInfo['level_id'] = $playerActiveInfo['level_id'] ?: 1;
        $playerActiveInfo['exp'] = $playerActiveInfo['exp'] ?: 0;
        //获取等级详情
        $activeLevelInfo = Static_Data::getActiveLevelInfo($playerActiveInfo['level_id']);
        $activeLevelInfo['is_max_level'] = empty($activeLevelInfo['next_level_id']) ? 1 : 0;
        $playerActiveInfo['level'] = $activeLevelInfo['level'];
        //获取玩家是否解锁特训课程
        $isBuy = !empty($playerActiveInfo['buy_time']) ? 1 : 0;

        if(!in_array($type, array(Constant_Param::ACTIVE_TYPE, Constant_Param::ACTIVE_SEASON_TYPE))) {
            E(Constant_Status::PARAM_ERROR);
        }
        if(Constant_Param::ACTIVE_TYPE == $type) {
            $batchNo = $dailyBatchNo;
            $updateField = Model_User_Flag::FLAG_SERVER_ACTIVE_DATE;
        } else {
            $batchNo = $weekBatchNo;
            $updateField = Model_User_Flag::FLAG_SERVER_ACTIVE_SEASON;
        }

        $initTaskList = $this->redis->getInitTaskList($batchNo, $type);
        //获取玩家是否解锁特训课程, 解锁取增加的课程任务
        if(!empty($isBuy)) {
            $initAdvanceTaskList = $this->redis->getInitAdvanceTaskList($batchNo, $type);
            $initTaskList = $initTaskList + $initAdvanceTaskList;
        }

        if(!empty($initTaskList)) {
            foreach ($initTaskList as $systemTaskId) {
                //获取玩家刷新的任务详情
                $playerFreshTaskInfo = $this->redis->getPlayerFreshTaskList($batchNo, $systemTaskId, $this->uid);
                if(!empty($playerFreshTaskInfo)) {
                    $initTaskList[$systemTaskId] = $playerFreshTaskInfo['fresh_task_id'];
                }
            }
        }

        foreach ($initTaskList as $taskId) {
            $taskInfo = Static_Data::getActiveTaskInfo($taskId);
            $taskTressInfo = $this->redis->getPlayerTaskPress($batchNo, $type, $taskInfo['task_type'], $taskInfo['refer'], $this->uid);
            $num = $taskTressInfo['num'] ?? 0;
            //is_completion 0 未完成 1可完成 2已完成
            $taskInfo['is_completion'] = $num >= $taskInfo['num'] ? 1 : 0;
            $isEnd = $this->redis->getPlayerFinishTask($batchNo, $taskId, $this->uid);
            if(!empty($isEnd)) {
                $taskInfo['is_completion'] = 2;
            }
            $taskInfo['finish_num'] = $num;
            $list[] = $taskInfo;
        }

        $freeNum = 0;
        //获取玩家每日已经刷新次数
        $freshTimes = $this->redis->getPlayerFreshTimes($dailyBatchNo, $this->uid);
        //处理金额，前端显示
        $activeInfo['advance_price'] = M("User_Payment")->getInitPrice($activeInfo['advance_price']);

        //更新查看时间
        Redis('Flag')->setPlayerFlagTime($this->uid, array($updateField => tt_time()), $this->playerExpireTime);
        //更新红点
        M('User_Flag')->triggerSetFlag(array($updateField => 0));
        return array(
            'info' => $activeInfo,
            'list' => $list,
            'player_active_info' => $playerActiveInfo,
            'free_num' => $freeNum,
            'fresh_times' => max($freeNum - $freshTimes, 0),
            'end_time' => strtotime(date('Y-m-01') . 'next month'),
        );
    }

    /**
     * 完成任务
     * @param $taskId
     * @return bool
     * @throws Exception
     */
    public function finishTask($taskId) {
        $this->addLock();
        $taskInfo = Static_Data::getActiveTaskInfo($taskId);
        if(empty($taskInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $batchNo = $taskInfo['type'] == Constant_Param::ACTIVE_TYPE ? date('Ymd') : $this->period;
        $taskTressInfo = $this->redis->getPlayerTaskPress($batchNo, $taskInfo['type'], $taskInfo['task_type'], $taskInfo['refer'], $this->uid);
        $num = $taskTressInfo['num'] ?? 0;
        if($num < $taskInfo['num']) {
            E(Constant_Status::ACTIVE_TASK_PROGRESS_LESS);
        }

        //获取玩家完成任务列表
        $isEnd = $this->redis->getPlayerFinishTask($batchNo, $taskId, $this->uid);
        if(!empty($isEnd)) {
            E(Constant_Status::ACTIVE_TASK_IS_FINISHED);
        }

        $nowTime = tt_time();
        //记录玩家已完成任务列表
        $finishData = array(
            'create_time' => $nowTime,
        );
        $this->redis->addPlayerFinishTask($batchNo, $taskId, $finishData, $this->uid, $this->playerExpireTime);
        //添加玩家活跃系统信息（等级）
        $monthBatchNo = date('Ym01');
        //获取玩家当前任务等级信息
        $playerTaskInfo = $this->redis->getPlayerActiveInfo($monthBatchNo, $this->uid, array('exp', 'level_id', 'level_up_exp', 'extra_exp', 'extra_reward_num', 'advance_extra_reward_num', 'buy_time'));
        //获取玩家是否解锁特训课程
        $data = $this->expToLevel($taskInfo['score'], $playerTaskInfo);
        $updateData['exp'] = $data['exp'];
        $updateData['level_id'] = $data['level_id'];
        $updateData['level_up_exp'] = $data['level_up_exp'];
        $updateData['extra_exp'] = $data['extra_exp'];

        $updateData['all_exp'] = $taskInfo['score'];
        $this->redis->setPlayerActiveInfo($monthBatchNo, $updateData, $this->uid, $this->playerExpireTime);
        //更新可完成任务红点
        M('User_Flag')->triggerFlag($this->uid, 'activeFinish');
        //更新奖励红点
        M('User_Flag')->triggerFlag($this->uid, 'activeReward');

        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_FINISH_COURSE_TIMES => 1,
        ], $this->uid, $nowTime);

        return true;
    }

    /**
     * 可完成任务红点
     * @return array[]
     * @throws Exception
     */
    public function queueUpdateFlag() {
        $weekBatchNo = tt_monday_date_format();
        $dailyBatchNo = date('Ymd');
        //获取玩家当前任务等级信息
        $monthBatchNo = date('Ym01');
        $playerActiveInfo = $this->redis->getPlayerActiveInfo($monthBatchNo, $this->uid, array('buy_time'));
        //获取玩家是否解锁特训课程
        $isBuy = !empty($playerActiveInfo['buy_time']) ? 1 : 0;

        $flagList = array();
        foreach (array(Constant_Param::ACTIVE_TYPE => $dailyBatchNo, Constant_Param::ACTIVE_SEASON_TYPE => $weekBatchNo) as $type => $batchNo) {
            $initTaskList = $this->redis->getInitTaskList($batchNo, $type);
            //获取玩家是否解锁特训课程, 解锁取增加的课程任务
            if(!empty($isBuy)) {
                $initAdvanceTaskList = $this->redis->getInitAdvanceTaskList($batchNo, $type);
                $initTaskList = $initTaskList + $initAdvanceTaskList;
            }

            if(!empty($initTaskList)) {
                foreach ($initTaskList as $systemTaskId) {
                    //获取玩家刷新的任务详情
                    $playerFreshTaskInfo = $this->redis->getPlayerFreshTaskList($batchNo, $systemTaskId, $this->uid);
                    if(!empty($playerFreshTaskInfo)) {
                        $initTaskList[$systemTaskId] = $playerFreshTaskInfo['fresh_task_id'];
                    }
                }
            }
            $flagList[$type] = 0;
            foreach ($initTaskList as $taskId) {
                $taskInfo = Static_Data::getActiveTaskInfo($taskId);
                $taskTressInfo = $this->redis->getPlayerTaskPress($batchNo, $type, $taskInfo['task_type'], $taskInfo['refer'], $this->uid);
                $num = $taskTressInfo['num'] ?? 0;
                $isEnd = $this->redis->getPlayerFinishTask($batchNo, $taskId, $this->uid);
                if(empty($isEnd) && $num >= $taskInfo['num']) {
                    $flagList[$type] ++;
                }
            }
        }

        $playerFlagList = array();
        if(!empty($flagList)) {
            M('User_Flag')->setPlayerFlag(array('active_finish' => $flagList));
            $playerFlagList['active_finish'] = $flagList;
        }


        foreach (array(Model_User_Flag::FLAG_SERVER_ACTIVE_DATE, Model_User_Flag::FLAG_SERVER_ACTIVE_SEASON) as $type) {
            $flag = 0;//是否有红点
            //系统红点
            $serverTime = Redis('Flag')->getServerFlagInfo($type);
            $playerFlagTime = Redis('Flag')->getPlayerFlagTime($this->uid, array($type));
            if((int)$playerFlagTime[$type] < $serverTime) {
                $flag = 1;
            }

            $playerFlagList[$type] = $flag;
            Redis('Flag')->setPlayerFlag($this->uid, [$type => $flag], $this->playerExpireTime);
        }

        Redis()->commitMulti();
        return $playerFlagList;
    }

    /**
     * 奖励红点
     * @throws Exception
     */
    public function queueUpdateRewardFlag() {
        //获取玩家当前任务等级信息
        $monthBatchNo = date('Ym01');
        $playerActiveInfo = $this->redis->getPlayerActiveInfo($monthBatchNo, $this->uid, array('buy_time', 'level_id', 'advance_extra_reward_num', 'extra_reward_num', 'extra_exp'));
        $playerActiveInfo['level_id'] = $playerActiveInfo['level_id'] ?: 1;
        //是否购买特训课程
        $isBuy = !empty($playerActiveInfo['buy_time']) ? 1 : 0;
        $levelList = Static_Data::getActiveLevelList();
        $flag = 0;
        foreach ($levelList as $id) {
            if($playerActiveInfo['level_id'] < $id) {
                continue;
            }

            //获取玩家领取等级奖励列表
            $playerReceivedLInfo = $this->redis->getReceivedLevelRewardList($monthBatchNo, $id, $this->uid);
            if(empty($playerReceivedLInfo)) {
                $flag = 1;
                break;
            }

            if(!empty($isBuy) && empty($playerReceivedLInfo['is_receive'])) {
                $flag = 1;
                break;
            }
        }

        //领取满级多余活跃度转换的奖励
        if(empty($flag)) {
            list($allRewardNum) = $this->_getExtraRewardNum($playerActiveInfo, $isBuy);
            $flag = $allRewardNum ? 1 : 0;
        }

        //奖励红点
        Redis('Flag')->setPlayerFlag($this->uid, ['active_reward' => $flag], $this->playerExpireTime);
        Redis()->commitMulti();
        return array('active_reward' => $flag);

    }

    /**
     * 任务等级奖励列表
     */
    public function getTaskLevelList() {
        $activeInfo = Static_Data::getActiveInfo();
        //获取玩家当前任务等级信息
        $monthBatchNo = date('Ym01');
        $playerActiveInfo = $this->redis->getPlayerActiveInfo($monthBatchNo, $this->uid, array('buy_time', 'level_id', 'advance_extra_reward_num', 'extra_reward_num', 'extra_exp'));
        $currentLevelId = $playerActiveInfo['level_id'] ?: 1;
        $currentLevelInfo = Static_Data::getActiveLevelInfo($currentLevelId);
        //是否购买特训课程
        $isBuy = !empty($playerActiveInfo['buy_time']) ? 1 : 0;
        $levelList = Static_Data::getActiveLevelList();
        //最大等级levelID
        $maxLevelId = end($levelList);
        $maxLevelInfo = Static_Data::getActiveLevelInfo($maxLevelId);

        //活跃系统配置
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ACTIVE_SYSTEM_CONFIG, true);

        $list = $quickLevelList = array();
        //快速购买等级列表
        if(!empty($config['buy_level']) && !empty($config['buy_level_cost_num'])) {
            foreach ($config['buy_level'] as $buyLevel => $rate) {
                if($currentLevelInfo['level'] + $buyLevel <= $maxLevelInfo['level']) {
                    $quickPrice = bcmul($rate, $config['buy_level_cost_num'] * $buyLevel);
                    //处理金额，前端显示
                    $quickLevelInfo = array(
                        'id' => $buyLevel,
                        'price' => $quickPrice,
                        'level' => $buyLevel,
                        'rate' => $rate,
                        'cost_type' => $config['buy_level_cost_type'],
                    );
                    $quickLevelList[] = $quickLevelInfo;
                }
            }
        }

        foreach ($levelList as $id) {
            //获取玩家领取等级奖励列表
            $playerReceivedInfo = $this->redis->getReceivedLevelRewardList($monthBatchNo, $id, $this->uid);
            $info = Static_Data::getActiveLevelInfo($id);
            //0未完成,1可领取 2已领取
            $info['is_has'] = $currentLevelInfo['level'] >= $info['level'] ? 1 : 0;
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

        $playerActiveInfo['extra_reward_num'] = $playerActiveInfo['extra_reward_num'] ?: 0;
        $playerActiveInfo['extra_exp'] = $playerActiveInfo['extra_exp'] ?: 0;
        $playerActiveInfo['advance_extra_reward_num'] = $playerActiveInfo['advance_extra_reward_num'] ?: 0;
        //满级多余活跃度的无限宝箱奖励
        $extraRewardDetail = Static_Data::getRewardDetailInfo($activeInfo['extra_reward_detail_id']);
        $extraInfo['extra_exp'] = $activeInfo['extra_exp'];
        $extraInfo['extra_reward_info'] = tt_get_view_rewards($extraRewardDetail['awards']);
        $extraInfo['extra_num'] = ($playerActiveInfo['extra_exp'] - $playerActiveInfo['extra_reward_num'] * $activeInfo['extra_exp']) ?: 0;
        $extraInfo['extra_reward_num'] = bcdiv($extraInfo['extra_num'], $activeInfo['extra_exp']);
        $extraInfo['advance_extra_reward_num'] = 0;
        if(!empty($isBuy)) {
            $extraInfo['advance_extra_num'] = ($playerActiveInfo['extra_exp'] - $playerActiveInfo['advance_extra_reward_num'] * $activeInfo['extra_exp']) ?: 0;
            $extraInfo['advance_extra_reward_num'] = bcdiv($extraInfo['advance_extra_num'], $activeInfo['extra_exp']);
        }

        //购买特训课程预览奖励
        $previewRewardInfo = Static_Data::getRewardDetailInfo($activeInfo['advance_reward_detail_id']);
        $previewRewardList = tt_get_view_rewards($previewRewardInfo['awards']);
        return array(
            'image' => $activeInfo['level_image'],
            'list' => $list,
            'is_advance' => $isBuy,
            'extra_info' => $extraInfo,
            'quick_buy_level' => $quickLevelList,
            'end_time' => strtotime(date('Y-m-01') . 'next month'),
            'preview_reward_list' => $previewRewardList,
        );
    }

    /**
     * 领取任务奖励
     * @throws Exception
     */
    public function receiveTaskLevelReward() {
        $this->addLock();
        //获取玩家当前任务等级信息
        $monthBatchNo = date('Ym01');
        $playerActiveInfo = $this->redis->getPlayerActiveInfo($monthBatchNo, $this->uid, array('buy_time', 'level_id', 'advance_extra_reward_num', 'extra_reward_num', 'extra_exp'));
        $playerActiveInfo['level_id'] = $playerActiveInfo['level_id'] ?: 1;
        //是否购买特训课程
        $isBuy = !empty($playerActiveInfo['buy_time']) ? 1 : 0;
        $levelList = Static_Data::getActiveLevelList();

        $exchange = $data = array();
        $nowTime = tt_time();
        foreach ($levelList as $id) {
            if($playerActiveInfo['level_id'] < $id) {
                continue;
            }

            //获取玩家领取等级奖励列表
            $playerReceivedLInfo = $this->redis->getReceivedLevelRewardList($monthBatchNo, $id, $this->uid);
            $info = Static_Data::getActiveLevelInfo($id);
            if(empty($playerReceivedLInfo)) {
                $rewardDetail = Static_Data::getRewardDetailInfo($info['reward_detail_id']);
                tt_reward_to_exchange($rewardDetail['awards'], $exchange);
            }

            if(!empty($isBuy) && empty($playerReceivedLInfo['is_receive'])) {
                $advanceRewardDetail = Static_Data::getRewardDetailInfo($info['advance_reward_detail_id']);
                tt_reward_to_exchange($advanceRewardDetail['awards'], $exchange);
            }

            //添加玩家领取记录
            $data = array(
                'is_receive' => $isBuy,
                'create_time' => $nowTime,
            );
            $this->redis->addReceivedLevelReward($monthBatchNo, $id, $data, $this->uid, $this->playerExpireTime);
        }

        //领取满级多余活跃度转换的奖励
        list($allRewardNum, $upData) = $this->_getExtraRewardNum($playerActiveInfo, $isBuy);
        if(!empty($allRewardNum)) {
            $activeInfo = Static_Data::getActiveInfo();
            $rewardDetail = Static_Data::getRewardDetailInfo($activeInfo['extra_reward_detail_id']);
            tt_reward_to_exchange($rewardDetail['awards'], $exchange, $allRewardNum);
            //记录玩家多余活跃度获取的奖励数量
            $this->redis->setPlayerActiveInfo($monthBatchNo, $upData, $this->uid, $this->playerExpireTime);
        }

        //奖励红点
        M('User_Flag')->triggerSetFlag(array('active_reward' => 0));
        $exchangeResult = array();
        if(!empty($exchange)) {
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        return array(
            'exchange' => $exchangeResult
        );

    }

    /**
     * 处理经验提升等级
     * @param $exp
     * @param $playerTaskInfo
     * @return mixed
     * @throws Exception
     */
    private function expToLevel($exp, $playerTaskInfo = array())
    {
        $activeInfo = Static_Data::getActiveInfo();
        if(empty($activeInfo['exp'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $playerTaskInfo['exp'] = $playerTaskInfo['exp'] ?: 0;
        $playerTaskInfo['level_id'] = $playerTaskInfo['level_id'] ?: 1;
        $playerTaskInfo['level_up_exp'] = $playerTaskInfo['level_up_exp'] ?: 0;
        $playerTaskInfo['extra_exp'] = $playerTaskInfo['extra_exp'] ?: 0;
        $addExp = $playerTaskInfo['exp'] + $exp;
        //任务等级信息
        $levelInfo = Static_Data::getActiveLevelInfo($playerTaskInfo['level_id']);

        if (!empty($levelInfo)) {
            //为0表示已升级到满级
            if (empty($levelInfo['next_level_id'])) {
                //记录玩家满级后多余的活跃度
                $playerTaskInfo['exp'] = $playerTaskInfo['level_up_exp'];
                $playerTaskInfo['extra_exp'] += $exp;
            } else {
                //减去当前升级所需经验得到剩余经验
                $surplusExp = $addExp - $activeInfo['exp'];
                if ( $surplusExp < 0 ) {
                    $playerTaskInfo['level_up_exp'] = $activeInfo['exp'];
                    $playerTaskInfo['exp'] = $addExp;
                } else {
                    //递归调用
                    $playerTaskInfo['exp'] = 0;
                    $playerTaskInfo['level_id'] = $levelInfo['next_level_id'];
                    $playerTaskInfo['level_up_exp'] = $activeInfo['exp'];
                    $playerTaskInfo = $this->expToLevel($surplusExp, $playerTaskInfo);
                }
            }
        }

        return $playerTaskInfo;
    }


    /**
     * 定时生成活跃系统任务
     */
    public function generateInitTask() {
        $activeInfo = Static_Data::getActiveInfo();
        if(empty($activeInfo)) {
            return false;
        }
        $allTaskList = Static_Data::getActiveTaskList();
        if(empty($allTaskList)) {
            return false;
        }

        $advanceTaskNum = $activeInfo['advance_task_num'];

        //获取系统每日课程已生成的任务列表
        $dailyBatchNo = date('Ymd');
        $lockKey = tt_create_rkey(['LOCK:ACTIVE_TASK', $dailyBatchNo]);
        if (!$this->addLock($lockKey, 86400, false)) {
            return false;
        }
        $initTaskList = $this->redis->getInitTaskList($dailyBatchNo, Constant_Param::ACTIVE_TYPE);
        if(empty($initTaskList)) {
            //每日课程任务
            $dailyTaskNum = $activeInfo['daily_task_num'];
            $taskList = $allTaskList[Constant_Param::ACTIVE_TYPE];
            $this->_makeTaskList($dailyTaskNum, $advanceTaskNum, $taskList, Constant_Param::ACTIVE_TYPE, $dailyBatchNo);
            Redis('Flag')->setServerFlagInfo('active_date', tt_time());
            Redis()->commitMulti();
        }

        //获取系统赛季课程已生成的任务列表
        $initSeasonTaskList = $this->redis->getInitTaskList($this->period, Constant_Param::ACTIVE_SEASON_TYPE);
        if(empty($initSeasonTaskList)) {
            //赛季课程任务
            $taskList = $allTaskList[Constant_Param::ACTIVE_SEASON_TYPE];
            $weekTaskNum = $activeInfo['week_task_num'];
            $this->_makeTaskList($weekTaskNum, $advanceTaskNum, $taskList, Constant_Param::ACTIVE_SEASON_TYPE, $this->period);
            Redis('Flag')->setServerFlagInfo('active_season', tt_time());
            Redis()->commitMulti();
        }
        return true;
    }

    /**
     * 生成系统活跃任务
     * @param $taskNum
     * @param $advanceTaskNum
     * @param $taskList
     * @param $type
     * @param $batchNo
     */
    private function _makeTaskList($taskNum, $advanceTaskNum, $taskList, $type, $batchNo) {
        $list = array();
        for($i = 1; $i <= $taskNum; $i ++) {
            $taskList = array_diff_key($taskList, $list);
            if(empty($taskList)) {
                continue;
            }
            $taskId = tt_random_by_weight($taskList, 1);
            $list[$taskId] = $taskId;
        }
        $this->redis->setInitTaskList($batchNo, $type, $list);

        //解锁特训课程增加一个任务
        $advanceList = array();
        for ($j = 1; $j<= $advanceTaskNum; $j++) {
            $taskList = array_diff_key($taskList, $list);
            if(empty($taskList)) {
                continue;
            }
            $taskId = tt_random_by_weight($taskList, 1);
            $list[$taskId] = $taskId;
            $advanceList[$taskId] = $taskId;
        }
        $this->redis->setInitAdvanceTaskList($batchNo, $type, $advanceList);
    }

    /**
     * 刷新每日课程任务
     * @param $taskId
     * @return array
     * @throws Exception
     */
    public function freshPlayerTask($taskId) {
        $this->addLock();
        $activeInfo = Static_Data::getActiveInfo();
        $taskInfo = Static_Data::getActiveTaskInfo($taskId);
        if($taskInfo['type'] == Constant_Param::ACTIVE_SEASON_TYPE) {
            E(Constant_Status::PARAM_ERROR);
        }
        $batchNo = date('Ymd');
        $isEnd = $this->redis->getPlayerFinishTask($batchNo, $taskId, $this->uid);
        if(!empty($isEnd)) {
            E(Constant_Status::ACTIVE_TASK_IS_FINISHED);
        }
        $initTaskList = $this->redis->getInitTaskList($batchNo, $taskInfo['type']);

        $monthBatchNo = date('Ym01');
        $playerActiveInfo = $this->redis->getPlayerActiveInfo($monthBatchNo, $this->uid, array('buy_time'));
        //是否购买特训课程
        $isBuy = !empty($playerActiveInfo['buy_time']) ? 1 : 0;
        //获取玩家是否解锁特训课程, 解锁取增加的课程任务
        if(!empty($isBuy)) {
            $initAdvanceTaskList = $this->redis->getInitAdvanceTaskList($batchNo, $taskInfo['type']);
            $initTaskList = $initTaskList + $initAdvanceTaskList;
        }
        $freshList = array();
        if(!empty($initTaskList)) {
            foreach ($initTaskList as $systemTaskId) {
                //获取玩家刷新的任务列表
                $playerFreshTaskInfo = $this->redis->getPlayerFreshTaskList($batchNo, $systemTaskId, $this->uid);
                if(!empty($playerFreshTaskInfo)) {
                    unset($initTaskList[$systemTaskId]);
                    $freshList[$playerFreshTaskInfo['fresh_task_id']] = $systemTaskId;
                }
            }
        }

        if(!empty($freshList)) {
            $initTaskList = $initTaskList + $freshList;
        }


        if(empty($initTaskList[$taskId])) {
            E(Constant_Status::PARAM_ERROR);
        }
//        $freeNum = $this->_getVipConfig(Constant_Param::ACTIVE_TYPE_FRESH_FREE_NUM, $playerId);
        $freeNum = 0;

        //获取玩家每日已经刷新次数
        $freshTimes = $this->redis->getPlayerFreshTimes($batchNo, $this->uid);

        $exchangeResult = array();
        if(empty($freeNum) || $freshTimes >= $freeNum) {
            $exchange = array();
            tt_cost_to_exchange(array(array($activeInfo['cost_fresh_type'] , 0 , $activeInfo['cost_fresh_num'])), $exchange);
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        //剔除已经存在的，随机一个
        $allTaskList = Static_Data::getActiveTaskList();
        $taskList = $allTaskList[$taskInfo['type']];
        $taskList = array_diff_key($taskList, $initTaskList);
        $freshTaskId = tt_random_by_weight($taskList, 1);
        //记录玩家刷新的任务ID
        $data = array(
            'pre_task_id' => $taskId,
            'fresh_task_id' => $freshTaskId,
            'create_time' => tt_time(),
        );
        $this->redis->addPlayerFreshTask($batchNo, $initTaskList[$taskId], $data, $this->uid, $this->playerExpireTime);

        //添加玩家每日刷新次数
        $freshData = array(
            'fresh_num' => 1,
        );
        $this->redis->setPlayerFreshTimes($batchNo, $freshData, $this->uid, $this->playerExpireTime);

        M('User_Flag')->triggerFlag($this->uid, 'activeFinish');
        return array(
            'exchange' => $exchangeResult,
        );
    }

    /**
     * 获取玩家vip一应功能的次数
     * @param $type
     * @param int $userId
     * @return int
     */
    private function _getVipConfig($type, $userId = 0) {
        /** @var Model_User_Player $model */
        $model = M("User_Player");
        /** @var Model_User_PlayerVipPrivilege $playerVipPrivilegeModel */
        $playerVipPrivilegeModel = M("User_PlayerVipPrivilege");
        if (empty($userId)) {
            $userVip = $model->getPlayerVip();; // 用户当前vip
        } else {
            $userVip = $model->setPlayerId($userId)->getPlayerVip();
        }
        return (int)$playerVipPrivilegeModel->vvip($type, $userVip);
    }

    /**
     * 购买活跃系统特训课程
     * @param $extra
     * @return mixed
     * @throws Exception
     */
    public function buyAdvanceActive($extra){
        //添加防并发锁
        $this->addLock();
        //获取活跃系统详情
        $activeInfo = Static_Data::getActiveInfo();
        if(empty($activeInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $monthBatchNo = date('Ym01');
        //获取玩家当前任务等级信息
        $playerActiveInfo = $this->redis->getPlayerActiveInfo($monthBatchNo, $this->uid, array('level_id', 'buy_time'));

        //当期只能购买一次
        if(!empty($playerActiveInfo['buy_time'])){
            E(Constant_Status::ACTIVE_ONLY_BUY_ONE);
        }

        $args = array_merge($extra, array(
            'type' => Constant_Param::EXCHANGE_TO_ACTIVE_SYSTEM,
            'type_id' => $activeInfo['id'],
            'payment_id' => $activeInfo['id'],
            'num' => $activeInfo['advance_price'],
            'name' => $activeInfo['title'],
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
    public function finishBuyActive($playerId, $exchange = array()) {
        $monthBatchNo = date('Ym01');
        $this->redis->setPlayerActiveInfo($monthBatchNo, array('buy_time' => tt_time()), $playerId, $this->playerExpireTime);
        $exchangeResult = [];
        //发放奖励
        if($exchange){
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        //红点
        M('User_Flag')->triggerSetFlag(array('active_reward' => 1));
        return [
            'exchange' => $exchangeResult,
        ];
    }

    /**
     * 等级购买
     * @param $level
     * @param $extra
     * @return
     * @throws Exception
     */
    public function buyActiveLevel($level) {
        $this->addLock();
        //获取活跃系统详情
        $activeInfo = Static_Data::getActiveInfo();
        if(empty($activeInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }

        //活跃系统配置
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ACTIVE_SYSTEM_CONFIG, true);
        //快速购买等级列表
        if(empty($config['buy_level']) || empty($config['buy_level_cost_num'])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        if(empty($config['buy_level'][$level])) {
            E(Constant_Status::PARAM_ERROR);
        }

        //获取玩家当前任务等级信息
        $monthBatchNo = date('Ym01');
        $playerActiveInfo = $this->redis->getPlayerActiveInfo($monthBatchNo, $this->uid, array('exp', 'level_id', 'level_up_exp', 'extra_exp', 'extra_reward_num', 'advance_extra_reward_num', 'buy_time'));
        $currentLevelId = $playerActiveInfo['level_id'] ?: 1;
        $currentLevelInfo = Static_Data::getActiveLevelInfo($currentLevelId);
        //是否购买特训课程
        $levelList = Static_Data::getActiveLevelList();
        //最大等级levelID
        $maxLevelId = end($levelList);
        $maxLevelInfo = Static_Data::getActiveLevelInfo($maxLevelId);

        if($currentLevelInfo['level'] + $level > $maxLevelInfo['level']) {
            E(Constant_Status::PARAM_ERROR);
        }
        $exchange = array();
        $costNum = bcmul($config['buy_level'][$level], $config['buy_level_cost_num'] * $level);
        tt_cost_to_exchange(array(array($config['buy_level_cost_type'], 0, $costNum)), $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        //升级
        $exp = bcmul($level, $activeInfo['exp']);
        $data = $this->expToLevel($exp, $playerActiveInfo);
        $updateData['exp'] = $data['exp'];
        $updateData['level_id'] = $data['level_id'];
        $updateData['level_up_exp'] = $data['level_up_exp'];
        $updateData['extra_exp'] = $data['extra_exp'];
        //更新奖励红点
        M('User_Flag')->triggerFlag($this->uid, 'activeReward');

        $data['all_exp'] = $exp;
        $this->redis->setPlayerActiveInfo($monthBatchNo, $updateData, $this->uid, $this->playerExpireTime);

        return array(
            'exchange' => $exchangeResult,
        );
    }

    /**
     * 获取额外奖励数量
     * @param $playerTaskInfo
     * @param $isBuy
     * @return array
     * @throws Exception
     */
    public function _getExtraRewardNum($playerTaskInfo, $isBuy) {
        $playerTaskInfo['extra_exp'] = $playerTaskInfo['extra_exp'] ?: 0;
        $playerTaskInfo['extra_reward_num'] = $playerTaskInfo['extra_reward_num'] ?: 0;
        $playerTaskInfo['advance_extra_reward_num'] = $playerTaskInfo['advance_extra_reward_num'] ?: 0;
        $activeInfo = Static_Data::getActiveInfo();
        $num = bcdiv($playerTaskInfo['extra_exp'], $activeInfo['extra_exp']);
        $rewardNum = $advanceRewardNum = $allRewardNum = 0;
        $upData = array();
        if(!empty($num)) {
            if($num > $playerTaskInfo['extra_reward_num']) {
                $rewardNum = $num - $playerTaskInfo['extra_reward_num'];
            }
            if(!empty($rewardNum)) {
                $upData['extra_reward_num'] = $rewardNum;
            }
            if(!empty($isBuy) && $num > $playerTaskInfo['advance_extra_reward_num']) {
                $advanceRewardNum = $num - $playerTaskInfo['advance_extra_reward_num'];
            }

            if(!empty($advanceRewardNum)) {
                $upData['advance_extra_reward_num'] = $advanceRewardNum;
            }

            $allRewardNum = $rewardNum + $advanceRewardNum;
        }

        return array($allRewardNum, $upData);
    }
}