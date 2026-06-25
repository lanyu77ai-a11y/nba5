<?php
class Model_User_ActivityMoment extends Model_User_Activity {
    private $redis;

    const MOMENT_REWARD_TYPE1 = 1;  //成就奖励
    const MOMENT_REWARD_TYPE2 = 2;  //奖励预览
    const MOMENT_TIMES2SCORE = 5;   //抽卡1次=5积分

    public function __construct(){
        parent::__construct();
        $this->redis = Redis('ActivityMoment');
    }

    /**
     * 巨星时刻首页
     * @param $activityId
     * @return array|int
     */
    public function index($activityId) {
        $activity = $this->getActivityInfo($activityId);
        $this->checkActivity($activity, Constant_Param::ACTIVITY_TYPE_MOMENT, 'reward_end_time');

        $staticMomentInfo = Static_Data::getActivityMomentInfo($activity['link_id']);
        if(empty($staticMomentInfo)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $batchNo = $activity['batch_no'];
        $playerMomentInfo = $this->redis->getPlayerMomentInfo($this->uid, $batchNo, $activityId, ['times', 'finish_time', 'max_score', 'view_time', 'close_action']);
        if(empty($playerMomentInfo['times'])) {
            $totalScore = 0;
            $playerMomentInfo['times'] = 1;
        } else {
            $totalScore = (int)$playerMomentInfo['times'] * self::MOMENT_TIMES2SCORE;
        }

        //完成则挑战次数+1
        if(!empty($playerMomentInfo['finish_time'])) {
            $playerMomentInfo['times'] += 1;
        }

        //活动结束则状态重置
        $playerMomentTimesInfo = $this->redis->getPlayerMomentTimesInfo($this->uid, $batchNo, $activityId, $playerMomentInfo['times'], ['stage']);
        $nowTime = tt_time();
        if($nowTime >= $activity['end_time']) {
            $playerMomentTimesInfo['stage'] = 0;
        }

        //批量挑战数据
        $stageList = [];
        if(empty($playerMomentTimesInfo['stage'])) {
            $playerMomentChoseActionList = $this->redis->getPlayerMomentChoseActionList($this->uid, $batchNo, $activityId);
            $staticStageList = Static_Data::getActivityMomentStageList($activity['link_id']);
            foreach ($staticStageList as $stageId => $stageInfo) {
                $actionList = Static_Data::getActivityMomentStageActionList($activity['link_id'], $stageId);
                foreach ($actionList as &$actionInfo) {
                    $actionInfo['rate'] = bcmul($actionInfo['rate'], 100, 2);
                    $actionInfo['chose'] = 0;
                    if(!empty($playerMomentChoseActionList[$stageId]) && $playerMomentChoseActionList[$stageId] == $actionInfo['id']) {
                        $actionInfo['chose'] = 1;
                    }
                }
                $stageList[] = [
                    'action_list' => $actionList,
                ];
            }
        }

        //写入查看时间(红点需求：每期没看过就有红点)
        if(empty($playerMomentInfo['view_time'])) {
            $expireTime = $activity['reward_end_time'] + self::DELAY_EXPIRE_TIME;
            $this->redis->setPlayerMomentInfo($this->uid, $batchNo, $activityId, ['view_time' => $nowTime], $expireTime);
        }

        $date = date('Ymd');
        $dateInfo = $this->redis->getPlayerMomentDateInfo($this->uid, $batchNo, $activityId, $date, ['times']);
        $freeTimes = max(0, $staticMomentInfo['free_times'] - (int)$dateInfo['times']);

        $staticCostItemInfo = Static_Data::getItemInfo($staticMomentInfo['cost_item_id']);
        $costItemInfo = tt_get_item_info($staticCostItemInfo);
        $hasItemNum = M('User_PlayerBag')->getItemNum($staticMomentInfo['cost_item_id']);
        $costItemInfo['has_num'] = $hasItemNum;

        $staticItemInfo = Static_Data::getItemInfo($staticMomentInfo['item_id']);
        $result = [
            'free_times' => $freeTimes,
            'max_score' => (int)$playerMomentInfo['max_score'],
            'close_action' => (int)$playerMomentInfo['close_action'],
            'total_score' => $totalScore,
            'times' => (int)$playerMomentInfo['times'],
            'stage' => (int)$playerMomentTimesInfo['stage'], //stage=0则开始挑战
            'start_time' => $activity['start_time'],
            'end_time' => $activity['end_time'],
            'reward_start_time' => $activity['reward_start_time'],
            'reward_end_time' => $activity['reward_end_time'],
            'content' => $activity['content'],
            'static_info' => [
                'name' => $staticMomentInfo['name'],
                'cost' => $staticMomentInfo['cost'],
                'batch_cost' => self::ACTIVITY_BATCH_TIMES * $staticMomentInfo['cost'],
                'desc' => $staticMomentInfo['desc'],
                'cover' => $staticMomentInfo['cover'],
                'left_team_id' => $staticMomentInfo['left_team_id'],
                'right_team_id' => $staticMomentInfo['right_team_id'],
                'is_right' => $staticMomentInfo['is_right'],
                'left_bonus' => $staticMomentInfo['left_bonus'],
                'right_bonus' => $staticMomentInfo['right_bonus'],
                'item_info' => tt_get_item_info($staticItemInfo),
            ],
            'cost_item' => $costItemInfo,
            'item_has_num' => M('User_PlayerBag')->getItemNum($staticMomentInfo['item_id']),
            'stage_list' => $stageList,
            'super_id' => $staticMomentInfo['id'],
            'super_resource_id' => $staticMomentInfo['resource_id'],
            'reward_status' => $this->rewardStatus($activity, [], true),
        ];
        return $result;
    }

    /**
     * 动画开关
     * @param $activityId
     * @return int[]
     * @throws Exception
     */
    public function closeAction($activityId) {
        $this->addLock();
        $activity = $this->getActivityInfo($activityId);
        $this->checkActivity($activity, Constant_Param::ACTIVITY_TYPE_MOMENT);

        $batchNo = $activity['batch_no'];
        $playerMomentInfo = $this->redis->getPlayerMomentInfo($this->uid, $batchNo, $activityId, ['close_action']);
        if (!$playerMomentInfo['close_action']) {
            $playerMomentInfo['close_action'] = 1;
        } else {
            $playerMomentInfo['close_action'] = 0;
        }

        $this->redis->setPlayerMomentInfo($this->uid, $batchNo, $activityId, $playerMomentInfo, $activity['reward_end_time'] + self::DELAY_EXPIRE_TIME);
        return [
            'close_action' => $playerMomentInfo['close_action'],
        ];
    }

    /**
     * 巨星时刻开启挑战
     * @param $activityId
     * @return array|bool|int
     */
    public function start($activityId) {
        $this->addLock();

        $activity = $this->getActivityInfo($activityId);
        $this->checkActivity($activity, Constant_Param::ACTIVITY_TYPE_MOMENT);

        $staticMomentInfo = Static_Data::getActivityMomentInfo($activity['link_id']);
        if(empty($staticMomentInfo) || empty($staticMomentInfo['cost'])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $batchNo = $activity['batch_no'];
        $playerMomentInfo = $this->redis->getPlayerMomentInfo($this->uid, $batchNo, $activityId, ['times']);
        $playerMomentTimesInfo = $this->redis->getPlayerMomentTimesInfo($this->uid, $batchNo, $activityId, $playerMomentInfo['times'], ['stage']);

        //重复开启挑战
        if(!empty($playerMomentTimesInfo['stage'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $date = date('Ymd');
        $dateInfo = $this->redis->getPlayerMomentDateInfo($this->uid, $batchNo, $activityId, $date, ['times']);
        $dateInfo['times'] = (int)$dateInfo['times'];
        $freeTimes = max(0, $staticMomentInfo['free_times'] - $dateInfo['times']);

        $playerMomentInfo['times'] += 1;
        $dateInfo['times'] += 1;

        $exchange = [];
        if (!$freeTimes) {
            M('User_PlayerBag')->diamondDeduction($staticMomentInfo['cost_item_id'], $staticMomentInfo['cost'], 1, $exchange);
        }
        //4号位已被reward_detail占用，故加在5号位置
        tt_reward_to_exchange([[Constant_Param::AWARD_TYPE_ITEM, $staticMomentInfo['item_id'], self::MOMENT_TIMES2SCORE]], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        //开启挑战，重置完成时间
        $expireTime = $activity['reward_end_time'] + self::DELAY_EXPIRE_TIME;
        $updateData = ['times' => $playerMomentInfo['times'], 'finish_time' => 0];
        $dateUpdateData = ['times' => $dateInfo['times']];
        $this->redis->setPlayerMomentInfo($this->uid, $batchNo, $activityId, $updateData, $expireTime);
        $this->redis->setPlayerMomentDateInfo($this->uid, $batchNo, $activityId, $date, $dateUpdateData, $expireTime);
        $this->redis->setPlayerMomentTimesInfo($this->uid, $batchNo, $activityId, $playerMomentInfo['times'], ['stage' => 1], $expireTime);

        //增加排行榜数据
        $this->redis->addMomentRankScore($this->serverId, $this->uid, $batchNo, $activityId, $playerMomentInfo['times'] * self::MOMENT_TIMES2SCORE, $expireTime);

        //活动红点
        $this->triggerFlag($activity['type'], $activityId, $activity['pid'], $activity['group']);

        $result = [
            'exchange' => $exchangeResult,
            'total_score' => $updateData['times'] * self::MOMENT_TIMES2SCORE
        ];
        return $result;
    }

    /**
     * 巨星时刻10次挑战
     * @param $activityId
     * @param $actionList
     * @param $isOneTimes
     * @return array|bool|int
     */
    public function batchStart($activityId, $actionList, $isOneTimes = 0) {
        $this->addLock();

        $activity = $this->getActivityInfo($activityId);
        $this->checkActivity($activity, Constant_Param::ACTIVITY_TYPE_MOMENT);

        $staticMomentInfo = Static_Data::getActivityMomentInfo($activity['link_id']);
        if(empty($staticMomentInfo) || empty($staticMomentInfo['cost'])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $batchNo = $activity['batch_no'];
        $playerMomentInfo = $this->redis->getPlayerMomentInfo($this->uid, $batchNo, $activityId, ['times', 'max_score']);
        $playerMomentTimesInfo = $this->redis->getPlayerMomentTimesInfo($this->uid, $batchNo, $activityId, $playerMomentInfo['times'], ['stage']);

        //重复开启挑战
        if(!empty($playerMomentTimesInfo['stage'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $staticStageActionList = [];
        $choseActionList = [];
        $staticStageList = Static_Data::getActivityMomentStageList($activity['link_id']);
        foreach ($staticStageList as $stageId => $stageInfo) {
            if(empty($actionList[$stageId])) {
                E(Constant_Status::PARAM_ERROR);
            }
            $staticActionInfo = Static_Data::getActivityMomentStageActionInfo($actionList[$stageId]);
            if(empty($staticActionInfo) || $staticActionInfo['stage'] != $stageId || $staticActionInfo['moment_id'] != $activity['link_id']) {
                E(Constant_Status::PARAM_ERROR);
            }

            $staticStageActionList[$stageId] = $staticActionInfo;
            $choseActionList[] = [
                'name' => $staticActionInfo['name'],
            ];
        }

        $date = date('Ymd');
        $dateInfo = $this->redis->getPlayerMomentDateInfo($this->uid, $batchNo, $activityId, $date, ['batch_times', 'times']);

        $totalCost = 0;
        $freeTimes = 0;
        $batchTimes = self::ACTIVITY_BATCH_TIMES;
        if ($isOneTimes) {
            $freeTimes = max(0, $staticMomentInfo['free_times'] - $dateInfo['times']);
            $batchTimes = 1;
        }

        if (!$freeTimes) {
            $totalCost = $staticMomentInfo['cost'] * $batchTimes;
        }


        $exchange = [];
        if ($totalCost) {
            M('User_PlayerBag')->diamondDeduction($staticMomentInfo['cost_item_id'], $totalCost, 1, $exchange);
        }

        //开启挑战，重置完成时间
        $nowTime = tt_time();
        $expireTime = $activity['reward_end_time'] + self::DELAY_EXPIRE_TIME;

        //完成奖励列表
        $staticRewardList = Static_Data::getActivityMomentRewardList($activity['link_id'], self::MOMENT_REWARD_TYPE2);
        array_multisort(array_column($staticRewardList, 'score'), SORT_ASC, $staticRewardList);
        $staticRewardDetailList = [];

        $maxScore = 0;
        $list = [];
        $totalTimes = $playerMomentInfo['times'];

        for($times = 1; $times <= $batchTimes; $times++) {
            $totalTimes++;

            $isBingo = false;
            if(!empty($staticMomentInfo['bingo_times'])) {
                $isBingo = $totalTimes % $staticMomentInfo['bingo_times'] == 0;
            }

            $timesUpdateData = [
                'score' => 0,
                'three_points' => 0,
                'two_points' => 0,
                'free_points' => 0,
            ];
            $timeStageList = [];
            $addScore = 0;
            $addSelfScore = 0;
            foreach ($staticStageActionList as $stageId => $staticActionInfo) {
                $success = false;
                if(!empty($isBingo)) {
                    $success = true;
                }
                if(empty($success)) {
                    $rand = mt_rand(1, 10000);
                    if(bccomp(bcmul($rand, 0.0001, 4), $staticActionInfo['real_rate'], 4) <= 0) {
                        $success = true;
                    }
                }

                $freeSuccess = false;
                if(!empty($success) && !empty($staticActionInfo['free_score'])) {
                    if(!empty($isBingo)) {
                        $freeSuccess = true;
                    } else {
                        $rand = mt_rand(1, 10000);
                        if(bccomp(bcmul($rand, 0.0001, 4), $staticActionInfo['free_rate'], 4) <= 0) {
                            $freeSuccess = true;
                        }
                    }
                }

                $timesStageUpdateData = [
                    'score' => 0,
                    'three_points' => 0,
                    'two_points' => 0,
                    'free_points' => 0,
                ];
                if(!empty($success)) {
                    if($staticActionInfo['score'] >= 3) {
                        $timesStageUpdateData['three_points'] = $staticActionInfo['score'];
                        $timesUpdateData['three_points'] += $staticActionInfo['score'];
                    } else {
                        $timesStageUpdateData['two_points'] = $staticActionInfo['score'];
                        $timesUpdateData['two_points'] += $staticActionInfo['score'];
                    }
                    $timesStageUpdateData['score'] += $staticActionInfo['score'];
                    $timesUpdateData['score'] += $staticActionInfo['score'];
                }

                if(!empty($freeSuccess)) {
                    $timesStageUpdateData['free_points'] = $staticActionInfo['free_score'];
                    $timesStageUpdateData['score'] += $staticActionInfo['free_score'];
                    $timesUpdateData['free_points'] += $staticActionInfo['free_score'];
                    $timesUpdateData['score'] += $staticActionInfo['free_score'];
                }

                $this->redis->setPlayerMomentTimesStateInfo($this->uid, $batchNo, $activityId, $totalTimes, $stageId, [
                        'action_id' => $actionList[$stageId],
                        'success' => (int)$success,
                        'create_time' => $nowTime,
                    ] + $timesStageUpdateData, $expireTime);

                $timeStageList[] = $timesStageUpdateData + ['success' => (int)$success,
                        'free_success' => (int)$freeSuccess];

                $addScore = $staticStageList[$stageId]['add_score'];
                $addSelfScore = $staticStageList[$stageId]['add_self_score'];
            }

            $assess = '';
            $rewardId = 0;
            foreach ($staticRewardList as $reward) {
                if($timesUpdateData['score'] < $reward['score']) {
                    break;
                }
                $rewardId = $reward['reward_detail_id'];
                $assess = $reward['assess'];
            }

            $rewardList = [];
            if(!empty($rewardId)) {
                if(empty($staticRewardDetailList[$rewardId])) {
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($rewardId);
                    $staticRewardDetailList[$rewardId] = $rewardDetailInfo;
                }
                tt_reward_to_exchange($staticRewardDetailList[$rewardId]['awards'], $exchange);
                $rewardList = tt_get_view_rewards($staticRewardDetailList[$rewardId]['awards']);
            }
            $this->redis->setPlayerMomentTimesInfo($this->uid, $batchNo, $activityId, $totalTimes, $timesUpdateData + ['update_time' => $nowTime, 'stage' => 0], $expireTime);

            if ($batchTimes == self::ACTIVITY_BATCH_TIMES) {
                $dateInfo['batch_times'] = (int)$dateInfo['batch_times'] + self::ACTIVITY_BATCH_TIMES;
                $dateUpdateData = ['batch_times' => $dateInfo['batch_times']];
            } else {
                $dateInfo['times'] = (int)$dateInfo['times'] + $batchTimes;
                $dateUpdateData = ['times' => $dateInfo['times']];
            }
            $this->redis->setPlayerMomentDateInfo($this->uid, $batchNo, $activityId, $date, $dateUpdateData, $expireTime);

            if($timesUpdateData['score'] > $maxScore) {
                $maxScore = $timesUpdateData['score'];
            }

            $list[] = [
                'info' => $timesUpdateData,
                'stage_list' => $timeStageList,
                'reward_list' => $rewardList,
                'add_score' => $addScore,
                'add_self_score' => $addSelfScore,
                'assess' => $assess,
            ];
        }

        tt_reward_to_exchange([[Constant_Param::AWARD_TYPE_ITEM, $staticMomentInfo['item_id'], $batchTimes * self::MOMENT_TIMES2SCORE]], $exchange);

        //活动统计
        $exchangeResult = M('User_Player')->exchange($exchange);

        $updateData = ['times' => $playerMomentInfo['times'] + $batchTimes, 'finish_time' => $nowTime];
        if($maxScore > (int)$playerMomentInfo['max_score']) {
            $updateData['max_score'] = $maxScore;
        }
        $this->redis->setPlayerMomentInfo($this->uid, $batchNo, $activityId, $updateData, $expireTime);
        $this->redis->addMomentRankScore($this->serverId, $this->uid, $batchNo, $activityId, $updateData['times'] * self::MOMENT_TIMES2SCORE, $expireTime);
        $this->redis->setPlayerMomentChoseActionList($this->uid, $batchNo, $activityId, $actionList, $expireTime);

        //活动红点
        $this->triggerFlag($activity['type'], $activityId, $activity['pid'], $activity['group']);

        unset($staticMomentInfo['bingo_times']);
        $result = [
            'list' => $list,
            'chose_action_list' => $choseActionList,
            'exchange' => $exchangeResult,
            'static_moment_info' => $staticMomentInfo,
            'total_score' => $updateData['times'] * self::MOMENT_TIMES2SCORE,
            'reward_status' => $this->rewardStatus($activity, $updateData, true),
        ];
        return $result;
    }

    /**
     * 巨星时刻阶段详情
     * @param $activityId
     * @return array|bool|int
     */
    public function stage($activityId) {
        $activity = $this->getActivityInfo($activityId);
        $this->checkActivity($activity, Constant_Param::ACTIVITY_TYPE_MOMENT);

        $staticMomentInfo = Static_Data::getActivityMomentInfo($activity['link_id']);
        if(empty($staticMomentInfo)) {
            E(Constant_Status::CONFIG_ERROR);
        }
        unset($staticMomentInfo['bingo_times']);

        $batchNo = $activity['batch_no'];
        $playerMomentInfo = $this->redis->getPlayerMomentInfo($this->uid, $batchNo, $activityId, ['times', 'finish_time']);
        $playerMomentTimesInfo = $this->redis->getPlayerMomentTimesInfo($this->uid, $batchNo, $activityId, $playerMomentInfo['times'], ['stage', 'three_points', 'two_points', 'free_points', 'score']);

        //必须要报名之后才能挑战
        if(empty($playerMomentTimesInfo['stage'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $staticStageList = Static_Data::getActivityMomentStageList($activity['link_id']);
        if(empty($staticStageList[$playerMomentTimesInfo['stage']])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $stageActionList = Static_Data::getActivityMomentStageActionList($activity['link_id'], $playerMomentTimesInfo['stage']);

        foreach (['three_points', 'two_points', 'free_points', 'score'] as $field) {
            $playerMomentTimesInfo[$field] = (int)$playerMomentTimesInfo[$field];
        }

        $staticStageInfo = $staticStageList[$playerMomentTimesInfo['stage']];

        $result = [
            'stage' => (int)$playerMomentTimesInfo['stage'],
            'start_time' => $activity['start_time'],
            'end_time' => $activity['end_time'],
            'stage_info' => $staticStageInfo,
            'stage_action_list' => $stageActionList,
            'static_moment_info' => $staticMomentInfo,
            'player_moment_info' => $playerMomentTimesInfo,
        ];
        return $result;
    }

    /**
     * 巨星时刻选择得分方式
     * @param $activityId
     * @param $actionId
     * @return array|int
     */
    public function chose($activityId, $actionId) {
        $this->addLock();

        $activity = $this->getActivityInfo($activityId);
        $this->checkActivity($activity, Constant_Param::ACTIVITY_TYPE_MOMENT);

        $staticMomentInfo = Static_Data::getActivityMomentInfo($activity['link_id']);
        if(empty($staticMomentInfo)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $batchNo = $activity['batch_no'];
        $playerMomentInfo = $this->redis->getPlayerMomentInfo($this->uid, $batchNo, $activityId, ['times', 'max_score']);
        $playerMomentTimesInfo = $this->redis->getPlayerMomentTimesInfo($this->uid, $batchNo, $activityId, $playerMomentInfo['times'], ['stage', 'three_points', 'two_points', 'free_points', 'score']);

        //必须要报名之后才能挑战
        if(empty($playerMomentTimesInfo['stage'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        //必须和配置一致
        $staticActionInfo = Static_Data::getActivityMomentStageActionInfo($actionId);
        if(empty($staticActionInfo) || $staticActionInfo['moment_id'] != $activity['link_id'] || $staticActionInfo['stage'] != $playerMomentTimesInfo['stage']) {
            E(Constant_Status::PARAM_ERROR);
        }

        //已经选择过得分模式
        $playerMomentTimesStageInfo = $this->redis->getPlayerMomentTimesStageInfo($this->uid, $batchNo, $activityId, $playerMomentInfo['times'], $playerMomentTimesInfo['stage'], ['action_id']);
        if(!empty($playerMomentTimesStageInfo['action_id'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        foreach (['three_points', 'two_points', 'free_points', 'score'] as $field) {
            $playerMomentTimesInfo[$field] = (int)$playerMomentTimesInfo[$field];
        }

        $success = false;
        $isBingo = false;
        if(!empty($staticMomentInfo['bingo_times'])) {
            $isBingo = $playerMomentInfo['times'] % $staticMomentInfo['bingo_times'] == 0;
        }

        if(!empty($isBingo)) {
            $success = true;
        }
        if(empty($success)) {
            $rand = mt_rand(1, 10000);
            if(bccomp(bcmul($rand, 0.0001, 4), $staticActionInfo['real_rate'], 4) <= 0) {
                $success = true;
            }
        }

        $freeSuccess = false;
        if(!empty($success) && !empty($staticActionInfo['free_score'])) {
            if(!empty($isBingo)) {
                $freeSuccess = true;
            } else {
                $rand = mt_rand(1, 10000);
                if(bccomp(bcmul($rand, 0.0001, 4), $staticActionInfo['free_rate'], 4) <= 0) {
                    $freeSuccess = true;
                }
            }
        }

        $nowTime = tt_time();
        $timesUpdateData = [
            'score' => $playerMomentTimesInfo['score'],
            'three_points' => $playerMomentTimesInfo['three_points'],
            'two_points' => $playerMomentTimesInfo['two_points'],
            'free_points' => $playerMomentTimesInfo['free_points'],
        ];
        $timesStageUpdateData = [
            'score' => 0,
        ];
        $updateData = [];
        if(!empty($success)) {
            if($staticActionInfo['score'] >= 3) {
                $timesStageUpdateData['three_points'] = $staticActionInfo['score'];
                $timesUpdateData['three_points'] += $staticActionInfo['score'];
            } else {
                $timesStageUpdateData['two_points'] = $staticActionInfo['score'];
                $timesUpdateData['two_points'] += $staticActionInfo['score'];
            }
            $timesStageUpdateData['score'] += $staticActionInfo['score'];
            $timesUpdateData['score'] += $staticActionInfo['score'];
        }

        if(!empty($freeSuccess)) {
            $timesStageUpdateData['free_points'] = $staticActionInfo['free_score'];
            $timesStageUpdateData['score'] += $staticActionInfo['free_score'];
            $timesUpdateData['free_points'] += $staticActionInfo['free_score'];
            $timesUpdateData['score'] += $staticActionInfo['free_score'];
        }

        if(!empty($timesStageUpdateData['score'])) {
            if($timesUpdateData['score'] > $playerMomentInfo['max_score']) {
                //更新最大积分
                $updateData['max_score'] = $timesUpdateData['score'];
            }
        }

        $assess = '';
        $rewardList = [];
        $expireTime = $activity['reward_end_time'] + self::DELAY_EXPIRE_TIME;
        $staticStageList = Static_Data::getActivityMomentStageList($activity['link_id']);
        $maxStage = max(array_keys($staticStageList));
        if($staticActionInfo['stage'] >= $maxStage) {
            //完成本轮挑战
            $updateData['finish_time'] = $nowTime;

            //完成奖励
            $score = $timesUpdateData['score'];
            $staticRewardList = Static_Data::getActivityMomentRewardList($activity['link_id'], self::MOMENT_REWARD_TYPE2);
            array_multisort(array_column($staticRewardList, 'score'), SORT_ASC, $staticRewardList);
            $rewardId = 0;
            foreach ($staticRewardList as $reward) {
                if($score < $reward['score']) {
                    break;
                }
                $rewardId = $reward['reward_detail_id'];
                $assess = $reward['assess'];
            }

            if(!empty($rewardId)) {
                $exchange = [];
                $rewardDetailInfo = Static_Data::getRewardDetailInfo($rewardId);
                tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
                M('User_Player')->exchange($exchange);
                $rewardList = tt_get_view_rewards($rewardDetailInfo['awards']);
            }

            $timesUpdateData['stage'] = 0;
        } else {
            $timesUpdateData['stage'] = (int)$playerMomentTimesInfo['stage'] + 1;
        }

        $timesUpdateData['update_time'] = $nowTime;
        $this->redis->setPlayerMomentTimesInfo($this->uid, $batchNo, $activityId, $playerMomentInfo['times'], $timesUpdateData, $expireTime);
        $this->redis->setPlayerMomentTimesStateInfo($this->uid, $batchNo, $activityId, $playerMomentInfo['times'], $playerMomentTimesInfo['stage'], [
                'action_id' => $actionId,
                'success' => (int)$success,
                'create_time' => $nowTime,
            ] + $timesStageUpdateData, $expireTime);
        if(!empty($updateData)) {
            $this->redis->setPlayerMomentInfo($this->uid, $batchNo, $activityId, $updateData, $expireTime);
        }

        //活动红点
        $this->triggerFlag($activity['type'], $activityId, $activity['pid'], $activity['group']);

        unset($staticMomentInfo['bingo_times']);
        $result = [
            'success' => (int)$success,
            'free_success' => (int)$freeSuccess,
            'desc' => $success ? $staticStageList[$playerMomentTimesInfo['stage']]['success_desc'] : $staticStageList[$playerMomentTimesInfo['stage']]['failed_desc'],
            'info' => $timesStageUpdateData,
            'assess' => $assess,
            'reward_list' => $rewardList,
            'stage_info' => $staticStageList[$playerMomentTimesInfo['stage']],
            'static_moment_info' => $staticMomentInfo,
            'player_moment_info' => array_merge($playerMomentTimesInfo, $timesUpdateData),
        ];
        return $result;
    }

    /**
     * 巨星时刻奖励列表
     * @param $activityId
     * @param $type
     * @return array|bool|int
     */
    public function rewardList($activityId, $type) {
        $activity = $this->getActivityInfo($activityId);
        $this->checkActivity($activity, Constant_Param::ACTIVITY_TYPE_MOMENT, 'reward_end_time');

        $staticMomentInfo = Static_Data::getActivityMomentInfo($activity['link_id']);
        if(empty($staticMomentInfo)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $batchNo = $activity['batch_no'];

        $staticRewardList = Static_Data::getActivityMomentRewardList($activity['link_id'], $type);
        $rewardIds = array_column($staticRewardList, 'id');
        $playerMomentRewardInfos = $this->redis->getPlayerMomentRewards($this->uid, $batchNo, $activityId, $rewardIds, ['times']);
        foreach ($staticRewardList as $k => &$staticReward) {
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticReward['reward_detail_id']);
            $staticReward['reward_list'] = tt_get_view_rewards($rewardDetailInfo['awards']);
            $staticReward['times'] = (int)$playerMomentRewardInfos[$k]['times'];
        }

        $addScore = 0;
        $addSelfScore = 0;
        $stageList = Static_Data::getActivityMomentStageList($activity['link_id']);
        foreach ($stageList as $stageInfo) {
            $addScore = $stageInfo['add_score'];
            $addSelfScore = $stageInfo['add_self_score'];
        }

        $playerMomentInfo = $this->redis->getPlayerMomentInfo($this->uid, $batchNo, $activityId, ['times']);

        $result = [
            'type' => $type,
            'list' => $staticRewardList,
            'static_moment_info' => $staticMomentInfo,
            'add_score' => $addScore,
            'add_self_score' => $addSelfScore,
            'total_score' => (int)$playerMomentInfo['times'] * self::MOMENT_TIMES2SCORE,
        ];
        return $result;
    }

    /**
     * 巨星时刻兑换奖励
     * @param $activityId
     * @param $rewardId
     * @return array|bool|int
     */
    public function momentReward($activityId, $rewardId) {
        $this->addLock();

        $activity = $this->getActivityInfo($activityId);
        $this->checkActivity($activity, Constant_Param::ACTIVITY_TYPE_MOMENT, 'reward_end_time');

        $staticMomentInfo = Static_Data::getActivityMomentInfo($activity['link_id']);
        if(empty($staticMomentInfo)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $staticRewardInfo = Static_Data::getActivityMomentRewardInfo($rewardId);
        if(empty($staticRewardInfo) || $staticRewardInfo['type'] != self::MOMENT_REWARD_TYPE1) {
            E(Constant_Status::PARAM_ERROR);
        }

        $batchNo = $activity['batch_no'];
        $playerMomentInfo = $this->redis->getPlayerMomentInfo($this->uid, $batchNo, $activityId, ['times']);
        $playerMomentInfo['times'] = (int)$playerMomentInfo['times'];

        $playerMomentReward = $this->redis->getPlayerMomentReward($this->uid, $batchNo, $activityId, $rewardId, ['times']);
        $playerMomentReward['times'] = (int)$playerMomentReward['times'];

        //积分不足
        if($playerMomentInfo['times'] * self::MOMENT_TIMES2SCORE < $staticRewardInfo['score']) {
            E(Constant_Status::PARAM_ERROR);
        }
        if ($playerMomentReward['times']) {
            E(Constant_Status::PARAM_ERROR);
        }

        $exchange = [];
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticRewardInfo['reward_detail_id']);
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        $rewardList = tt_get_view_rewards($rewardDetailInfo['awards']);

        $nowTime = tt_time();
        $expireTime = $activity['reward_end_time'] + self::DELAY_EXPIRE_TIME;
        $this->redis->setPlayerMomentReward($this->uid, $batchNo, $activityId, $rewardId, ['times' => $playerMomentReward['times'] + 1, 'update_time' => $nowTime], $expireTime);

        //活动红点
        $this->triggerFlag($activity['type'], $activityId, $activity['pid'], $activity['group']);

        $result = [
            'exchange' => $exchangeResult,
            'reward_list' => $rewardList,
        ];

        return $result;
    }

    /**
     * 巨星时刻排行榜
     * @param $activityId
     * @return array|bool|int
     */
    public function rankList($activityId) {
        $activity = $this->getActivityInfo($activityId);
        $this->checkActivity($activity, Constant_Param::ACTIVITY_TYPE_MOMENT, 'reward_end_time');

        $staticMomentInfo = Static_Data::getActivityMomentInfo($activity['link_id']);

        $rankKey = $this->redis->getRankKey($this->serverId, $activity['batch_no'], $activityId);
        return $this->getRankList(Constant_Param::RANK_REWARD_ACTIVITY_MOMENT, 0, $rankKey, $staticMomentInfo['min_rank_score']);
    }

    /**
     * 巨星时刻守护进程发奖
     * @return bool
     */
    public function cronActivityMomentFinish() {
        $nowTime = tt_time();

        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_ACTIVITY_MOMENT);
        if(empty($staticRankRewardList)) {
            return false;
        }
        list($rankRewardList, $messageList, $scoreLimits, $baseMessageId) = M('User_Rank')->getRankRewardList($staticRankRewardList);
        $lastRankReward = end($staticRankRewardList);

        $serverList = Static_Data::getOpenServerList();
        foreach ($serverList as $serverInfo) {
            //获取活动详情
            $activityList = Static_Data::getTypeLastFinishActivity($serverInfo['id'], Constant_Param::ACTIVITY_TYPE_MOMENT);
            if (!$activityList) {
                continue;
            }

            foreach ($activityList as $activityInfo) {
                //活动已结束1小时后发放奖励
                if($nowTime - 3600 < $activityInfo['end_time']) {
                    continue;
                }

                //只能活动结束后，超过1天则不执行
                if($nowTime > $activityInfo['end_time'] + 86400) {
                    continue;
                }

                //当天只能执行一次,加锁处理
                $batchNo = date('Ymd', $activityInfo['start_time']);
                $lockKey = tt_create_rkey(['LOCK_ACTIVITY_MOMENT_REWARD', $serverInfo['id'], $batchNo, $activityInfo['id']]);
                $lockResult = $this->addLock($lockKey, 86400 * 2, false);
                if(!$lockResult) {
                    continue;
                }

                $staticMomentInfo = Static_Data::getActivityMomentInfo($activityInfo['link_id']);
                $minScore = $staticMomentInfo['min_rank_score'];
                $rankKey = $this->redis->getRankKey($serverInfo['id'], $batchNo, $activityInfo['id']);

                $currentRankRewardList = $rankRewardList;
                $rankList = Redis('Activity')->zRevRange($rankKey, 0, $lastRankReward['max_rank'] - 1, true);
                foreach ($rankList as $playerId => $score) {
                    $intScore = (int)$score;
                    if($intScore < $minScore) {
                        break;
                    }

                    foreach ($currentRankRewardList as $rank => $rankMessageId){
                        //对应名次的限制条件
                        $rankLimitNum = !empty($scoreLimits[$rank]) ? $scoreLimits[$rank] : 0;
                        //上榜的玩家才有额外奖励(并且积分要大于系统配置的限制次数)
                        if ($intScore >= $rankLimitNum){
                            $messageIds = [$rankMessageId];
                            if ($baseMessageId) {
                                $messageIds[] = $baseMessageId;
                            }
                            M('User_Message')->setPlayerId($playerId);
                            foreach ($messageIds as $messageId) {
                                $message = $messageList[$messageId];
                                //发送邮件
                                M('User_Message')->createPlayerMessage($message);
                                $this->redis->commitMulti();
                            }
                            unset($currentRankRewardList[$rank]);
                            break;
                        }
                    }
                }

                $this->redis->commitMulti();
            }
        }
        return true;
    }

    /**
     * 巨星时刻兑换奖励状态
     * @param $activity
     * @param $playerMomentInfo
     * @param $isDetail
     * @return int|array
     */
    public function rewardStatus($activity, $playerMomentInfo = [], $isDetail = false) {
        $flag = [
            'free' => 0,
            'reward' => 0,
        ];
        if(empty($activity) || empty($activity['state'])) {
            return $flag;
        }
        $batchNo = $activity['batch_no'];
        if (empty($activity['link_id'])) {
            return $isDetail ? $flag : 0;
        }
        $staticMomentInfo = Static_Data::getActivityMomentInfo($activity['link_id']);
        if (!$staticMomentInfo) {
            return $isDetail ? $flag : 0;
        }

        //免费红点
        $date = date('Ymd');
        $dateInfo = $this->redis->getPlayerMomentDateInfo($this->uid, $batchNo, $activity['id'], $date, ['times']);
        $freeTimes = max(0, $staticMomentInfo['free_times'] - (int)$dateInfo['times']);
        if ($freeTimes) {
            if (!$isDetail) {
                return 1;
            }
            $flag['free'] = 1;
        }

        //成就奖励
        if (!$playerMomentInfo) {
            $playerMomentInfo = $this->redis->getPlayerMomentInfo($this->uid, $batchNo, $activity['id'], ['times']);
        }
        $totalScore = (int)$playerMomentInfo['times'] * self::MOMENT_TIMES2SCORE;
        $staticRewardList = Static_Data::getActivityMomentRewardList($activity['link_id'], self::MOMENT_REWARD_TYPE1);
        $rewardIds = array_column($staticRewardList, 'id');
        $playerMomentRewardInfos = $this->redis->getPlayerMomentRewards($this->uid, $batchNo, $activity['id'], $rewardIds, ['times']);
        foreach ($staticRewardList as $k => $staticReward) {
            if(!empty($playerMomentRewardInfos[$k]['times'])) {
                continue;
            }

            if($totalScore >= $staticReward['score']) {
                $flag['reward'] = 1;
                if (!$isDetail) {
                    return 1;
                }
            }
        }

        if (!$isDetail) {
            return 0;
        }

        return $flag;
    }
}
