<?php
class Model_Reload_ActivityBigThree extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $nowTime = tt_time();
        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_TYPE_BIG_THREE);
        if(!empty($activityList)) {
            foreach ($activityList as $staticActivityInfo) {
                if ($nowTime < $staticActivityInfo['start_time'] || $nowTime > $staticActivityInfo['reward_end_time']) {
                    continue;
                }

                $batchNo = date('Ymd', $staticActivityInfo['start_time']);
                $key = tt_create_rkey(array(Model_Redis_ActivityBigThree::PLAYER_ACTIVITY_BIG_THREE, $staticActivityInfo['id'], $batchNo, $playerId));
                $this->redis->expireAt($key, $expireTime);

                $pointsRewardList = Static_Data::getPointsRewardList(Constant_Param::ACTIVITY_BIG_THREE_POINTS_TYPE, $staticActivityInfo['id']);
                foreach ($pointsRewardList as $pointsRewardId) {
                    $key = tt_create_rkey(array(Model_Redis_ActivityBigThree::PLAYER_ACTIVITY_BIG_THREE_POINTS_REWARD, $staticActivityInfo['id'], $batchNo, $playerId, $pointsRewardId));
                    $this->redis->expireAt($key, $expireTime);
                }

            }
        }
        $this->commitMulti();
    }

    /**
     * 从数据库重新加载玩家武将数据至redis
     * @param $playerId
     * @param $expireTime
     * @return bool
     * @throws Exception
     */
    public function reload($playerId, $expireTime){
        $nowTime = tt_time();
        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_TYPE_BIG_THREE);
        if(!empty($activityList)) {
            foreach ($activityList as $staticActivityInfo) {
                if ($nowTime < $staticActivityInfo['start_time'] || $nowTime > $staticActivityInfo['reward_end_time']) {
                    continue;
                }
                $batchNo = date('Ymd', $staticActivityInfo['start_time']);
                $info = Dao("Game_PlayerActivityBigThree")->find('activity_id = ? and batch_no = ? and player_id = ? ', array($staticActivityInfo['id'], $batchNo, $playerId));
                if(!empty($info)) {
                    unset($info['id']);
                    Redis('ActivityBigThree')->setPlayerBigThree($staticActivityInfo['id'], $batchNo, $playerId, $info, $expireTime);
                }

                $receiveList = Dao("Game_PlayerActivityBigThreePointsReward")->query('activity_id = ? and batch_no = ? and player_id = ? ', array($staticActivityInfo['id'], $batchNo, $playerId));
                if(!empty($receiveList)) {
                    foreach ($receiveList as $receiveInfo) {
                        unset($receiveInfo['id']);
                        Redis('ActivityBigThree')->setPlayerBigThreePointsReward($staticActivityInfo['id'], $batchNo, $playerId, $receiveInfo['points_id'], $receiveInfo, $expireTime);
                    }
                }
            }
        }
        $this->commitMulti();
        return true;
    }

}
