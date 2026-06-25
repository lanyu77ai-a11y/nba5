<?php

/**
 * @Notes:每日累计充值活动
 * @Interface Model_User_ActivityPayGear
 * @author: Lvzhaoxing
 * @Time: 2023/8/25   16:12
 */
class Model_User_ActivityPayGear extends Model_User_Base {
    /**
     * [index 每日累计充值活动主页]
     * @param $activityId
     * @Author: Lvzhaoxing
     * @Time: 2023/8/25   16:13
     */
    public function index($activityId){
        $now = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo) || empty($activityInfo['state']) || $activityInfo['start_time']>$now || $activityInfo['end_time']<$now || empty($activityInfo['arg'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $todayBatch = date('Ymd', $now);
        $batchDays = $this->getActivityBatchDays($activityInfo['start_time'], $activityInfo['end_time']);
        $payDayAmountList = Redis('ActivityPayGear')->pipeActivityPayGearList($this->uid, $activityId, $batchDays, ['amount']);
        $amountList = array_column($payDayAmountList, 'amount');
        //当前玩家充值金额
        $result = [];
        $tag = [];
        $tmp = [];
        $gearFlags = [];
        $activityPlyGearList = Static_Data::getActivityPayGearDetailList($activityId);
        $detailIds = array_column($activityPlyGearList, 'id');
        //批量获取领取记录
        $playerActivityPayGearReceiveList = Redis('ActivityPayGearReceive')->pipeActivityPayGearReceiveList($this->uid, $detailIds, ['create_time']);
        $payDayNum = [];
        foreach ($activityPlyGearList as $idx=> $detail){
            $gearInfo = Static_Data::getActivityPayGearInfo($detail['gear_id']);
            //计算符合条件的数据个数（达成条件的）
            $num = count(array_filter($amountList, function($amount) use ($gearInfo){
                return ($amount>=$gearInfo['gear']);
            }));
            $detail['refer'] = 0;
            //是否可领
            if($num >= $detail['day_num']){
                $detail['refer'] = 1;
                //是否已领取
                if(!empty((int)$playerActivityPayGearReceiveList[$idx]['create_time'])){
                    $detail['refer'] = 2;//已领
                } else {
                    if (empty($gearFlags[$gearInfo['gear']])) {
                        $gearFlags[$gearInfo['gear']] = 0;
                    }
                    $gearFlags[$gearInfo['gear']]++;
                }
            }
            $payDayNum[$gearInfo['gear']] = $num;
            //奖励
            $detail['reward_info'] = [];
            $rewardInfo = Static_Data::getRewardDetailInfo($detail['reward_detail_id']);
            if(!empty($rewardInfo)){
                $detail['reward_info'] = tt_get_view_rewards($rewardInfo['awards']);
            }
            if(!in_array($gearInfo['gear'], $tmp)){
                $tag[] = $gearInfo;
                $tmp[] = $gearInfo['gear'];
            }
            $result[$gearInfo['gear']][] = $detail;
        }
        ksort($result);
        sort($tag);
        //进度
        $progress = json_decode($activityInfo['arg'], true);
        $days = [];
        $pos = [];
        foreach ($progress as $po=>$rows){
            $pos[] = $po;
            foreach ($rows as $day=>$row){
                $days[] = [$po, $day];
            }
        }
        $payDayNum = array_values($payDayNum);
        //批量获取进度领取记录
        $progressDetail = [];
        $playerActivityPayGearReceiveProgressList = Redis('ActivityPayGearReceive')->pipeActivityPayGearReceiveProgressList($this->uid, $activityId, $days, ['create_time']);
        foreach ($playerActivityPayGearReceiveProgressList as $idx =>$info){
            $po = $days[$idx][0];
            $day = $days[$idx][1];
            $info['day_num'] = $day;
            $info['refer'] = 0;
            if($payDayNum[$po-1] >= $day){
                $info['refer'] = 1;
                $info['create_time'] = (int)$info['create_time'];
                if(!empty($info['create_time'])){
                    $info['refer'] = 2;//已领
                }else{
                    if (empty($gearFlags[$tmp[$po-1]])) {
                        $gearFlags[$tmp[$po-1]] = 0;
                    }
                    $gearFlags[$tmp[$po-1]]++;
                }
            }

            $info['reward_info']  = [];
            $rewardInfo = Static_Data::getRewardDetailInfo($progress[$po][$day]);
            if(!empty($rewardInfo)){
                $info['reward_info'] = tt_get_view_rewards($rewardInfo['awards']);
            }
            $progressDetail[$po][] = $info;
        }
        ksort($progressDetail);
        foreach ($tag as &$item) {
            $item['flag'] = 0;
            if (!empty($gearFlags[$item['gear']])) {
                $item['flag'] = $gearFlags[$item['gear']];
            }
        }
        //今日充值金额
        $playerActivityPayGearInfo = Redis('ActivityPayGear')->getActivityPayGearInfo($this->uid, $activityId, $todayBatch, ['amount']);
        return ['activity_info'=>$activityInfo,'today_amount'=>(int)$playerActivityPayGearInfo['amount'], 'detail_list'=>['tag'=>$tag, 'detail'=>array_values($result), 'progress'=>array_values($progressDetail), 'pay_day_num'=>$payDayNum]];
    }

    /**
     * [receivePayGear 领取每日累计充值奖励]
     * @param $detailId
     * @Author: Lvzhaoxing
     * @Time: 2023/8/28   13:12
     */
    public function receivePayGear($detailId){
        $this->addLock();
        $now = tt_time();
        $gearDetailInfo = Static_Data::getActivityPayGearDetailInfo($detailId);
        if(empty($gearDetailInfo) || empty($gearDetailInfo['state'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $gearDetailInfo['activity_id']);
        if(empty($activityInfo) || empty($activityInfo['state']) || $activityInfo['start_time'] > $now || $activityInfo['end_time'] < $now){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        //奖励
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($gearDetailInfo['reward_detail_id']);
        if (empty($rewardDetailInfo)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }
        //当前奖励是否可以领
        $gearInfo = Static_Data::getActivityPayGearInfo($gearDetailInfo['gear_id']);
        $batchDays = $this->getActivityBatchDays($activityInfo['start_time'], $activityInfo['end_time']);
        $payDayAmountList = Redis('ActivityPayGear')->pipeActivityPayGearList($this->uid, $activityInfo['id'], $batchDays, ['amount']);
        $amountList = array_column($payDayAmountList, 'amount');
        //计算符合条件的数据个数（达成条件的）
        $num = count(array_filter($amountList, function($amount) use ($gearInfo){
            return ($amount>=$gearInfo['gear']);
        }));
        if($num < $gearDetailInfo['day_num']){
            E(Constant_Status::DAY_PAY_GEAR_NOT_ENOUGH);
        }
        //当前奖励是否已领取
        $playerGearReceiveInfo = Redis('ActivityPayGearReceive')->getActivityPayGearReceiveInfo($this->uid, $detailId, ['create_time']);
        if(!empty($playerGearReceiveInfo['create_time'])){
            E(Constant_Status::REWARD_HAS_DRAW);
        }
        Redis('ActivityPayGearReceive')->setActivityPayGearReceive($this->uid, $detailId, ['create_time'=>$now], $this->playerExpireTime);
        $exchange = [];
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $result = M('User_Player')->exchange($exchange);
        M('User_Activity')->triggerFlag($activityInfo['type'], $gearDetailInfo['activity_id'], $activityInfo['pid'], $activityInfo['group']);
        return ['exchange'=>$result];
    }

    /**
     * [receivePayGearProgress 领取每日累计充值进度奖励]
     * @param $day
     * @return array
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/1/5   22:29
     */
    public function receivePayGearProgress($activityId, $po, $day){
        $this->addLock();
        $now = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo) || empty($activityInfo['state']) || $activityInfo['start_time']>$now || $activityInfo['end_time']<$now || empty($activityInfo['arg'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $progress = json_decode($activityInfo['arg'], true);
        if(empty($progress)){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if(!isset($progress[$po][$day])){
            E(Constant_Status::PARAM_ERROR);
        }
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($progress[$po][$day]);
        if(empty($rewardDetailInfo)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }
        //获取累计天数
        $batchDays = $this->getActivityBatchDays($activityInfo['start_time'], $activityInfo['end_time']);
        $payDayAmountList = Redis('ActivityPayGear')->pipeActivityPayGearList($this->uid, $activityId, $batchDays, ['amount']);
        $amountList = array_column($payDayAmountList, 'amount');
        $activityPlyGearList = Static_Data::getActivityPayGearDetailList($activityId);
        $payDayNum = [];
        foreach ($activityPlyGearList as $idx=> $detail){
            $gearInfo = Static_Data::getActivityPayGearInfo($detail['gear_id']);
            //计算符合条件的数据个数（达成条件的）
            $num = count(array_filter($amountList, function($amount) use ($gearInfo){
                return ($amount>=$gearInfo['gear']);
            }));
            $payDayNum[$gearInfo['gear']] = $num;
        }
        $payDayNum = array_values($payDayNum);
        if($payDayNum[$po-1] < $day){
            E(Constant_Status::DAY_PAY_GEAR_NOT_ENOUGH);
        }
        //是否已经领取过
        $playerProgressInfo = Redis('ActivityPayGearReceive')->getActivityPayGearReceiveProgressInfo($this->uid, $activityId, $po, $day, ['create_time']);
        if(!empty($playerProgressInfo['create_time'])){
            E(Constant_Status::REWARD_HAS_DRAW);
        }
        Redis('ActivityPayGearReceive')->setActivityPayGearReceiveProgress($this->uid, $activityId, $po, $day, ['create_time'=>$now], $this->playerExpireTime);
        $exchange = [];
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $result = M('User_Player')->exchange($exchange);
        M('User_Activity')->triggerFlag($activityInfo['type'], $activityId, $activityInfo['pid'], $activityInfo['group']);
        return ['exchange'=>$result];
    }


    /**
     * [activityPayGearTrigger 每日充值累计]
     * @param $playerId
     * @param $deliveryTime
     * @param $amount
     * @Author: Lvzhaoxing
     * @Time: 2023/8/25   17:22
     */
    public function activityPayGearTrigger($playerId, $deliveryTime, $amount){
        $day = date('Ymd', $deliveryTime);
        $activityList = Static_Data::getTypeActivityListRewardEndTime($this->serverId, Constant_Param::ACTIVITY_TYPE_DAY_PAY_SUM);
        if(empty($activityList)){
            return false;
        }
        $this->setPlayerId($playerId);
        foreach ($activityList as $activityInfo){
            Redis('ActivityPayGear')->incrActivityPayGear($this->uid, $activityInfo['id'], $day, $amount, $this->playerExpireTime);
        }
    }

    /**
     * [getActivityBatchDays 批次号列表]
     * @param $startTime
     * @param $endTime
     * @Author: Lvzhaoxing
     * @Time: 2023/8/28   13:34
     */
    public function getActivityBatchDays($startTime, $endTime){
        $batchDays = [];//活动期间批次号
        //获取活动总时长
        $time = $endTime - $startTime;
        $dayNum = ceil($time/86400);
        for($i=0; $i<$dayNum; $i++){
            $day = date('Ymd', $startTime+86400*$i);
            $batchDays[] = $day;
        }
        return $batchDays;
    }
}

