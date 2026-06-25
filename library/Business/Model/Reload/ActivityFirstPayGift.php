<?php
class Model_Reload_ActivityFirstPayGift extends Model_Reload_Base {
    /**
     * 登录加载(缓存延期)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        //首充礼包
        $staticActivityInfo = M("User_Activity")->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_TYPE_FIRST_PAY_GIFT);
        if(!empty($staticActivityInfo)) {
            $key = tt_create_rkey(array(Model_Redis_Activity::PLAYER_ACTIVITY_FIRST_PAY_GIFT, $staticActivityInfo['id'], $staticActivityInfo['batch_no'], $playerId));
            $this->redis->expireAt($key, $expireTime);
            $giftList = Static_Data::getActivityFirstPayGiftList($staticActivityInfo['id']);
            if(!empty($giftList)) {
                foreach ($giftList as $giftInfo) {
                    if(!empty($giftInfo['reward_details'])) {
                        foreach ($giftInfo['reward_details'] as $dayIndex => $rewardDetailId) {
                            $key = tt_create_rkey(array(Model_Redis_Activity::PLAYER_ACTIVITY_FIRST_PAY_GIFT_REWARD, $staticActivityInfo['id'], $staticActivityInfo['batch_no'], $playerId, $giftInfo['id'], $dayIndex + 1));
                            $this->redis->expireAt($key, $expireTime);
                        }
                    }
                }
            }
            $this->commitMulti();
        }
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime){
        //玩家通行证奖励
        $staticActivityInfo = M("User_Activity")->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_TYPE_FIRST_PAY_GIFT);
        if(!empty($staticActivityInfo)) {
            $playerFirstPayGiftInfo = Dao("Game_PlayerActivityFirstPayGift")->find('activity_id = ? and batch_no = ? and player_id = ?', array($staticActivityInfo['id'], $staticActivityInfo['batch_no'], $playerId));
            unset($playerFirstPayGiftInfo['id']);
            Redis('Activity')->setPlayerFirstPayGiftInfo($staticActivityInfo['id'], $staticActivityInfo['batch_no'], $playerId, $playerFirstPayGiftInfo, $expireTime);
            $this->commitMulti();

            $playerFirstPayGiftRewardList = Dao("Game_PlayerActivityFirstPayGiftReward")->query('activity_id = ? and batch_no = ? and player_id = ?', array($staticActivityInfo['id'], $staticActivityInfo['batch_no'], $playerId));
            if(!empty($playerFirstPayGiftRewardList)){
                foreach ($playerFirstPayGiftRewardList as $playerFirstPayGiftRewardInfo){
                    unset($playerFirstPayGiftRewardInfo['id']);
                    Redis('Activity')->setPlayerFirstPayGiftRewardInfo($staticActivityInfo['id'], $staticActivityInfo['batch_no'], $playerFirstPayGiftRewardInfo['gift_id'], $playerFirstPayGiftRewardInfo['day'], $playerId, $playerFirstPayGiftRewardInfo, $expireTime);
                }
                $this->commitMulti();
            }
        }
    }


}
