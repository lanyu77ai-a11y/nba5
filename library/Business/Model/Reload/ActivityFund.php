<?php
class Model_Reload_ActivityFund extends Model_Reload_Base {

    /**
     * 登录加载(缓存延期)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $fundActivityInfo = $this->getFundActivity($playerId);
        if(!empty($fundActivityInfo)){
            $activityId = $fundActivityInfo['activity_id'];
            $fundTypeList = $fundActivityInfo['type_list'];
            $playerFundKey = tt_create_rkey(array(Model_Redis_ActivityFund::PLAYER_ACTIVITY_FUND, $playerId, $activityId));
            $this->redis->expireAt($playerFundKey, $expireTime);

            foreach ($fundTypeList as $type =>$typeInfo){
                $rewardListkey = tt_create_rkey(array(Model_Redis_ActivityFund::PLAYER_ACTIVITY_FUND_REWARD_LIST, $playerId, $activityId, $type));
                $this->redis->expireAt($rewardListkey, $expireTime);
            }
        }
        $this->commitMulti();
    }

    /**
     * 获取基金活动信息
     * @return mixed|null
     * @throws Exception
     */
    private function getFundActivity($playerId){
        $fundActivityInfo = $this->getData('fund_activity_info');
        if(empty($fundActivityInfo)){
            $staticActivityInfo = M("User_Activity")->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_TYPE_FUND);
            if(!empty($staticActivityInfo['state'])){
                $fundActivityInfo['activity_id'] = $staticActivityInfo['id'];
                $fundTypeList = Static_Data::getfundList();
                $fundActivityInfo['type_list'] = $fundTypeList;
                $fundActivityInfo['start_time'] = $staticActivityInfo['start_time'];
                $fundActivityInfo['reward_end_time'] = $staticActivityInfo['reward_end_time'] + 86400 * 10;
                $this->setData('fund_activity_info', $fundActivityInfo);
            }
        }
        return $fundActivityInfo;
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime) {
        $fundActivityInfo = $this->getFundActivity($playerId);
        if(!empty($fundActivityInfo)){
            $activityId = $fundActivityInfo['activity_id'];
            $startTime = $fundActivityInfo['start_time'];
            $orderList = Dao("Game_Payment")->query('player_id = ? and `status` > ? and `type`= ? and create_time >= ? and type_id =?', array($playerId, 0, Constant_Param::EXCHANGE_TO_FUND, $startTime, $activityId));
            if($orderList){
                foreach ($orderList as $order){
                    //将购买的基金存到redis
                    Redis('ActivityFund')->setPlayerFund($activityId, $order['payment_id'], $playerId, $expireTime, $order['create_time']);
                }
            }
            //基金领奖列表
            $rewardList = Dao("Game_PlayerFundRewardList")->query('player_id = ? and `activity_id` = ? ', array($playerId, $activityId));
            if($rewardList){
                foreach ($rewardList as $rewardInfo){
                    $rewardListkey = tt_create_rkey(array(Model_Redis_ActivityFund::PLAYER_ACTIVITY_FUND_REWARD_LIST, $playerId, $activityId, $rewardInfo['type']));
                    $saveInfo = $rewardInfo;
                    unset($saveInfo['id']);
                    $this->redis->hMSet($rewardListkey, $saveInfo);
                    $this->redis->expireAt($rewardListkey, $expireTime);
                }
            }
            $this->commitMulti();
        }
    }
}
