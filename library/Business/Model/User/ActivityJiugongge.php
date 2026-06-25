<?php
class Model_User_ActivityJiugongge extends Model_User_Base{
    private $redis;

    public function __construct(){
        parent::__construct();
        $this->period = tt_monday_date_format();
        $this->redis = Redis('ActivityJiugongge');
    }

    /**
     * 九宫格列表
     * @param $activityId
     * @return mixed
     * @throws Exception
     */
    public function getJiuGongGeActivity($activityId){
        $this->addLock();
        $nowTime = tt_time();
        $activityRow = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityRow['state']) || $nowTime < $activityRow['start_time'] || $nowTime > $activityRow['reward_end_time'] || $activityRow['type'] != Constant_Param::ACTIVITY_TYPE_JIU_GONG_GE){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $extraConf = json_decode($activityRow['arg'], true);
        if(empty($extraConf['price']) || !isset($extraConf['is_reset']) || !isset($extraConf['score_list'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $isReset = $extraConf['is_reset'];
        if(!empty($isReset)){
            $batchNo = date('Ymd');
        } else{
            $batchNo = date('Ymd', $activityRow["start_time"]) . '0';
        }
        $scoreRewardList = $rewardList = array();
        $allHavePosRewardList = $this->redis->getPlayerJiugonggeReward($this->uid, $activityId, $batchNo);
        $jiuDetailList = Static_Data::getJiuGongGeDetail($activityId);
        if(empty($jiuDetailList) || empty($extraConf['score_list'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $allHaveRewardList = array_flip($allHavePosRewardList);
        $priceNum = explode('|', $extraConf['price']);
        //累积参与次数奖励
        $playerNum = count($allHavePosRewardList);
        //奖励列表
        $leftAllWeight = $oneKeyCostNum = 0;
        $playerNewNum = $playerNum;
        foreach($jiuDetailList as $detail){
            $awardInfo = Static_Data::getRewardDetailInfo($detail['reward_detail_id']);
            $viewAward = tt_get_view_rewards($awardInfo['awards']);
            $isReceive = $weight = 0;
            if(isset($allHaveRewardList[$detail['reward_detail_id']])){
                $isReceive = 1;
            }else{
                $playerNewNum ++;
                $weightsList = explode("|", $detail['weights']);
                $weight = $weightsList[$playerNum];
                $leftAllWeight += $weight;
                $oneKeyCostNum += $priceNum[$playerNewNum -1];
            }
            $rewardList[] =  array(
                'reward_info'=>$viewAward,
                'is_receive'=>$isReceive,
                'weight'=>$weight,
                'reward_id' =>$detail['reward_detail_id'],
            );
        }

        $receivedList = $this->redis->getPlayerJiugonggeReward($this->uid, $activityId, $batchNo,'score_reward');
        foreach ($extraConf['score_list'] as $score=>$rewardDetailId) {
            $scoreReward = Static_Data::getRewardDetailInfo($rewardDetailId);
            $scoreRewardList[] = array(
                'num'=>$score,
                'reward_info'=> tt_get_view_rewards($scoreReward['awards']),
                'reward_time'=>!empty($receivedList[$score])?$receivedList[$score]:0,
            );
        }
        unset($activityRow['arg']);
        $priceInfo = explode('|',$extraConf['price']);
        $playerResource = Redis('Resource')->getById($this->uid, array('treasure_ticket','diamond'));
        $result = array(
            'activity'=>$activityRow,
            //所有奖励列表
            'list'=>$rewardList,
            'cost_type'=>$extraConf['cost_type'],
            'price'=>$playerNum >= count($priceInfo) ? 0: $priceInfo[$playerNum],
            'is_reset'=>$isReset,
            'score_list'=>$scoreRewardList,
            'player_num'=>$playerNum,
            'all_num'=>count($jiuDetailList),
            'all_weight'=>$leftAllWeight,
            'onekey_price'=>$oneKeyCostNum,
            'player'=>array(
                'treasure_ticket'=>(int)$playerResource['treasure_ticket'],
                'diamond'=>(int)$playerResource['diamond'],
            ),
        );
        return $result;
    }

    /**
     * 九宫格抽奖
     * @param $activityId
     * @return int
     * @throws Exception
     */
    public function setNewJiuGongGeLottery($activityId){
        $this->addLock();
        $nowTime = tt_time();
        $openActivity = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($openActivity['state']) || $nowTime < $openActivity['start_time'] || $nowTime > $openActivity['reward_end_time'] || $openActivity['type'] != Constant_Param::ACTIVITY_TYPE_JIU_GONG_GE){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $extraConf = json_decode($openActivity['arg'], true);
        if(!isset($extraConf['cost_type']) || empty($extraConf['price']) || !isset($extraConf['is_reset'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $priceNum = explode('|', $extraConf['price']);
        $isReset = $extraConf['is_reset'];
        if(!empty($isReset)){
            $batchNo = date('Ymd');
            $expireTime = $nowTime + 86400 * 7;
        } else{
            $batchNo = date('Ymd',$openActivity["start_time"]) . '0';
            $expireTime = $openActivity['reward_end_time'] + 86400 * 7;
        }
        //已获得的奖励的权重
        $haveNumList = $this->redis->getPlayerJiugonggeReward($this->uid, $activityId,$batchNo);
        $playerNum = count($haveNumList);
        $newPlayerNum = $playerNum +1;
        //是否已抽奖
        if(!empty($haveNumList[$newPlayerNum])){
            E(Constant_Status::ACTIVITY_REWARD_RECEIVED); //位置已抽取奖品
        }
        $jiuDetailList = Static_Data::getJiuGongGeDetail($activityId);
        if(empty($jiuDetailList)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $allNum = count($jiuDetailList);
        $exchange = array();
        //活动统计
        M('Common_Tracer')->setArgs(array(4 => $openActivity['id']));
        //获取新一轮的权重和剔除已获得的
        if($playerNum >= $allNum){
            E(Constant_Status::ACTIVITY_REWARD_RECEIVED); //奖品已抽完
        }
        $newWeightsInfo = array();
        //各位置产出奖励
        $haveRewardList = array_flip($haveNumList);
        foreach($jiuDetailList as $sort => $detail){
            if(isset($haveRewardList[$detail['reward_detail_id']])){
                continue;
            }
            $weightsList = explode("|", $detail['weights']);
            $weights = $weightsList[$playerNum];
            $newWeightsInfo[$detail['reward_detail_id']] = $weights;
        }
        //抽奖
        $rewardId = tt_random_by_weight($newWeightsInfo);
        if($rewardId <= 0 || empty($priceNum[$playerNum])){
            E(Constant_Status::CONFIG_ERROR);
        }
        //扣资源
        $playerResource = Redis('Resource')->getById($this->uid, array('treasure_ticket', 'diamond'));
        $treasureTicket = (int)$playerResource['treasure_ticket'];
        if($extraConf['cost_type'] == Constant_Param::RESOURCE_TYPE_TREASURE_TICKET && $treasureTicket < $priceNum[$playerNum]){
            //寻宝券不足，使用钻石抵扣
            M("User_Resource")->diamondDeduction($extraConf['cost_type'] , $priceNum[$playerNum], $exchange);
        }else{
            tt_cost_to_exchange(array(
                array($extraConf['cost_type'], 0, $priceNum[$playerNum])
            ), $exchange);
        }
        //发奖
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($rewardId);
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        $haveNumList[$newPlayerNum] = $rewardId;
        $this->redis->setPlayerJiugonggeReward($this->uid, $activityId,$batchNo, $haveNumList, $expireTime);
        //日志
        M('Common_Tracer')->trace(Model_Common_Tracer::OPEN_JIUGONGGE_ONE, $this->uid, $newPlayerNum, $rewardId , array($activityId, $batchNo));
        //更新红点
        $falg = $this->updateJiugongeFlag($openActivity, $newPlayerNum);
        $result = array(
            'list'=>$haveNumList,
            'exchange'=>$exchangeResult,
            'reward_id'=>$rewardId,
            'falg'=>$falg,
        );
        return $result;
    }

    /**
     * 九宫格一键抽奖
     * @param $activityId
     * @return array|int
     * @throws Exception
     */
    public function oneKeySetNewJiuGongGeLottery($activityId){
        $this->addLock();
        $nowTime = tt_time();
        $openActivity = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($openActivity['state']) || $nowTime < $openActivity['start_time'] || $nowTime > $openActivity['reward_end_time'] || $openActivity['type'] != Constant_Param::ACTIVITY_TYPE_JIU_GONG_GE){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $extraConf = json_decode($openActivity['arg'], true);
        if(!isset($extraConf['cost_type']) || empty($extraConf['price']) || !isset($extraConf['is_reset'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $jiuDetailList = Static_Data::getJiuGongGeDetail($activityId);
        if(empty($jiuDetailList)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $priceNum = explode('|', $extraConf['price']);
        $allNum = count($jiuDetailList);
        $isReset = $extraConf['is_reset'];
        if(!empty($isReset)){
            $batchNo = date('Ymd');
            $expireTime = $nowTime + 86400 * 7;
        } else{
            $batchNo = date('Ymd', $openActivity["start_time"]) . '0';
            $expireTime = $openActivity['reward_end_time'] + 86400 * 7;
        }
        //已获得的奖励的权重
        $haveNumList = $this->redis->getPlayerJiugonggeReward($this->uid, $activityId,$batchNo);
        $playerNum = count($haveNumList);
        if($playerNum >= $allNum){
            E(Constant_Status::ACTIVITY_REWARD_RECEIVED); //奖品已抽完
        }
        $costNum = 0;
        $haveRewardList = array_flip($haveNumList);
        $exchange = array();
        //活动统计
        M('Common_Tracer')->setArgs(array(4 => $openActivity['id']));
        for ($oneKyeNum = $playerNum + 1 ;$oneKyeNum <= $allNum; $oneKyeNum++){
            $newWeightsInfo = array();
            if(!empty($haveNumList[$oneKyeNum])){
                continue;
            }
            foreach($jiuDetailList as $sort => $detail){
                if(isset($haveRewardList[$detail['reward_detail_id']])){
                    continue;
                }
                $weightsList = explode("|", $detail['weights']);
                $weights = $weightsList[$oneKyeNum -1];
                $newWeightsInfo[$detail['reward_detail_id']] = $weights;
            }
            //抽奖
            $rewardId = tt_random_by_weight($newWeightsInfo);
            if($rewardId <= 0 || empty($priceNum[$oneKyeNum-1])){
                E(Constant_Status::CONFIG_ERROR);
            }
            //扣资源
            $costNum += $priceNum[$oneKyeNum-1];
            //发奖
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($rewardId);
            tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
            $haveNumList[$oneKyeNum] = $rewardId;
            $haveRewardList[$rewardId] = $oneKyeNum;
            //日志
            M('Common_Tracer')->trace(Model_Common_Tracer::OPEN_JIUGONGGE_ONE, $this->uid, $oneKyeNum, $rewardId , array($activityId, $batchNo, 1));
        }
        //扣资源
        $playerResource = Redis('Resource')->getById($this->uid, array('treasure_ticket','diamond'));
        $treasureTicket = (int)$playerResource['treasure_ticket'];
        if($extraConf['cost_type'] == Constant_Param::RESOURCE_TYPE_TREASURE_TICKET && $treasureTicket < $costNum){
            //寻宝券不足，使用钻石抵扣
            M("User_Resource")->diamondDeduction($extraConf['cost_type'] , $costNum, $exchange);
        }else{
            tt_cost_to_exchange(array(
                array($extraConf['cost_type'], 0, $costNum)
            ), $exchange);
        }
        $exchangeResult = M('User_Player')->exchange($exchange);
        $this->redis->setPlayerJiugonggeReward($this->uid, $activityId,$batchNo, $haveNumList, $expireTime);
        //日志
        M('Common_Tracer')->trace(Model_Common_Tracer::OPEN_JIUGONGGE_ALL, $this->uid, ($allNum- $playerNum), 0, array($activityId, $batchNo));
        //更新红点
        $falg = $this->updateJiugongeFlag($openActivity, $allNum);
        $result = array(
            'list'=>$haveNumList,
            'cost_num'=>$costNum,
            'exchange'=>$exchangeResult,
            'flag'=>$falg,
        );
        return $result;
    }

    /**
     * 领取次数奖励
     * @param $activityId
     * @param $num
     * @return array|int
     * @throws Exception
     */
    public function receiveJiuGongGeNumReward($activityId, $num){
        $this->addLock();
        if(!tt_is_int($num)){
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        $openActivity = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($openActivity['state']) || $nowTime < $openActivity['start_time'] || $nowTime > $openActivity['reward_end_time'] || $openActivity['type'] != Constant_Param::ACTIVITY_TYPE_JIU_GONG_GE){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $extraConf = json_decode($openActivity['arg'], true);
        if(!isset($extraConf['cost_type']) || empty($extraConf['price']) || !isset($extraConf['is_reset']) || empty($extraConf['score_list'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $priceNum = explode('|', $extraConf['price']);
        $allNum = count($priceNum);
        $isReset = $extraConf['is_reset'];
        if(!empty($isReset)){
            $batchNo = date('Ymd');
            $expireTime = $nowTime + 86400 * 7;
        } else{
            $batchNo = date('Ymd',$openActivity["start_time"]) . '0';
            $expireTime = $openActivity['reward_end_time'] + 86400 * 7;
        }
        //已获得的奖励的权重
        $receiveScoreRewardList = $this->redis->getPlayerJiugonggeReward($this->uid, $activityId,$batchNo,'score_reward');
        if(!empty($receiveScoreRewardList[$num])){
            E(Constant_Status::ACTIVITY_REWARD_RECEIVED); //奖品已抽完
        }
        $haveRewardList = $this->redis->getPlayerJiugonggeReward($this->uid, $activityId, $batchNo);
        $playerNum = count($haveRewardList);
        if(empty($haveRewardList) || empty($playerNum) || $num > $playerNum){
            E(Constant_Status::ACTIVITY_NOT_ENOUGH); //次数不足
        }
        if(empty($extraConf['score_list'][$num]) || $num > $allNum){
            E(Constant_Status::PARAM_ERROR);
        }
        $exchange = array();
        //发奖
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($extraConf['score_list'][$num]);
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        //活动统计
        M('Common_Tracer')->setArgs(array(4 => $openActivity['id']));
        $exchangeResult = M('User_Player')->exchange($exchange);
        $receiveScoreRewardList[$num] = $nowTime;
        //是否还有奖励未领取
        $updateCount = 999999;
        foreach ($extraConf['score_list'] as $scoreNum =>$scoreReward){
            if($playerNum >= $scoreNum && empty($receiveScoreRewardList[$scoreNum])){
                $updateCount = 0;
            }
        }
        $this->redis->setPlayerJiugonggeReward($this->uid, $activityId, $batchNo, $receiveScoreRewardList, $expireTime, 'score_reward');
        //更新红点
        $falg = $this->updateJiugongeFlag($openActivity, $updateCount);
        $result = array(
            'exchange'=>$exchangeResult,
            'num'=>$num,
            'flag'=>$falg,
            'update_count'=>$updateCount,
            'count_1'=>count($receiveScoreRewardList) ,
            'count_2'=>count($extraConf['score_list'])
        );
        return $result;
    }

    /**
     * 更新九宫格红点
     * @throws Exception
     */
    public function updateJiugongeFlag($activity = array(), $newNum = 0) {
        $result = 0;
        if($activity){
            $result = M('User_Activity')->resetActivityFlag($activity['id'], $activity['type'], $activity['pid'], $activity['group'], $newNum);
        }else{
            $activityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_TYPE_TEAM_INSPIRE);
            if(!empty($activityList)){
                foreach ($activityList as $activityInfo){
                    $result = M('User_Activity')->resetActivityFlag($activityInfo['id'], $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], 0);
                }
            }
        }
        return $result;
    }
}
