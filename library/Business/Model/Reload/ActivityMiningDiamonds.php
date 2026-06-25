<?php
class Model_Reload_ActivityMiningDiamonds extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     */
    public function expired($playerId, $expireTime) {
        $staticActivityInfo = M("User_Activity")->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_MINING_DIAMONDS);
        if(!empty($staticActivityInfo['state'])) {
            $activityId = $staticActivityInfo['id'];
            //玩家单期种植信息
            $batchNo = $staticActivityInfo['batch_no'];
            $key = tt_create_rkey(array(Model_Redis_ActivityMiningDiamonds::PLAYER_ACTIVITY_MINING_DIAMONDS_INFO, $activityId, $batchNo, $playerId));
            $this->redis->expireAt($key, $expireTime);
            $extra = json_decode($staticActivityInfo['arg'], true);
            foreach($extra['buy_times'] as $times => $buyTimesInfo) {
                $key = tt_create_rkey(array(Model_Redis_ActivityMiningDiamonds::PLAYER_ACTIVITY_MINING_DIAMONDS_DETAIL, $activityId, $batchNo, $playerId, $times));
                $this->redis->expireAt($key, $expireTime);
            }

        }

        $this->commitMulti();
    }

    /**
     * 从数据库重新加载玩家武将数据至redis
     * @param $playerId
     * @param $expireTime
     * @return bool
     */
    public function reload($playerId, $expireTime){

        $redis = Redis('ActivityMiningDiamonds');
        $staticActivityInfo = M("User_Activity")->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_MINING_DIAMONDS);
        if(!empty($staticActivityInfo['state'])) {
            $activityId = $staticActivityInfo['id'];
            $playerMiningDiamondsInfo = Dao("Game_PlayerActivityMiningDiamonds")->find('activity_id = ? and batch_no = ? and player_id = ?', array($activityId, $staticActivityInfo['batch_no'], $playerId));
            if(!empty($playerMiningDiamondsInfo)) {
                unset($playerMiningDiamondsInfo['id']);
                $redis->reloadPlayerMiningDiamonds($activityId, $staticActivityInfo['batch_no'], $playerId, $playerMiningDiamondsInfo, $expireTime);
            }

            $playerMiningDiamondsDetailList = Dao("Game_PlayerActivityMiningDiamondsDetail")->query('activity_id = ? and batch_no = ? and player_id = ?', array($activityId, $staticActivityInfo['batch_no'], $playerId));
            if(!empty($playerMiningDiamondsDetailList)) {
                foreach ($playerMiningDiamondsDetailList as $playerMiningDiamondsDetail) {
                    unset($playerMiningDiamondsDetail['id']);
                    $redis->reloadPlayerMiningDiamondsDetail($activityId, $staticActivityInfo['batch_no'], $playerId, $playerMiningDiamondsDetail['times'], $playerMiningDiamondsDetail, $expireTime);
                }
            }
        }

        $this->commitMulti();
        return true;
    }

}
