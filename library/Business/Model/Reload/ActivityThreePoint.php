<?php
class Model_Reload_ActivityThreePoint extends Model_Reload_Base {
    /**
     * 登录加载(缓存延期)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $nowTime = tt_time();
        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_THREE_POINT);
        if(!empty($activityList)) {
            foreach ($activityList as $staticActivityInfo) {
                if ($nowTime < $staticActivityInfo['start_time'] || $nowTime > $staticActivityInfo['reward_end_time']) {
                    continue;
                }

                $extraConf = json_decode($staticActivityInfo['arg'], true);

                $isReset = $extraConf['is_reset'];
                if($isReset == 1){
                    $batchNo = date('Ymd');
                } else{
                    $batchNo = date('Ymd',$staticActivityInfo["start_time"]) . '0';
                }

                $key = tt_create_rkey(array(Model_Redis_ActivityThreePoint::PLAYER_ACTIVITY_THREE_POINT, $staticActivityInfo['id'], $batchNo, $playerId));
                $this->redis->expireAt($key, $expireTime);
                $pointsRewardList = Static_Data::getPointsRewardList(Constant_Param::POINT_REWARD_THREE_POINT, $staticActivityInfo['id']);
                if(!empty($pointsRewardList)) {
                    foreach ($pointsRewardList as $pointsRewardId) {
                        $key = tt_create_rkey(array(Model_Redis_ActivityThreePoint::PLAYER_ACTIVITY_THREE_POINT_SCORE_REWARD, $staticActivityInfo['id'], $batchNo, $playerId, $pointsRewardId));
                        $this->redis->expireAt($key, $expireTime);
                    }
                }

            }
        }
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime){
        $nowTime = tt_time();
        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_THREE_POINT);
        if(!empty($activityList)) {
            foreach ($activityList as $staticActivityInfo) {
                if ($nowTime < $staticActivityInfo['start_time'] || $nowTime > $staticActivityInfo['reward_end_time']) {
                    continue;
                }

                $extraConf = json_decode($staticActivityInfo['arg'], true);

                $isReset = $extraConf['is_reset'];
                if($isReset == 1){
                    $batchNo = date('Ymd');
                } else{
                    $batchNo = date('Ymd',$staticActivityInfo["start_time"]) . '0';
                }
                $info = Dao("Game_PlayerActivityThreePoint")->find('activity_id = ? and batch_no = ? and player_id = ?', array($staticActivityInfo['id'], $batchNo, $playerId));
                if(!empty($info)) {
                    unset($info['id']);
                    Redis('PlayerActivityThreePoint')->setPlayerThreePointReward($staticActivityInfo['id'], $batchNo, $info, $playerId, $expireTime);
                }

                $pointsList = Dao("Game_PlayerActivityThreePoint")->query('activity_id = ? and batch_no = ? and player_id = ?', array($staticActivityInfo['id'], $batchNo, $playerId));
                if(!empty($pointsList)) {
                    foreach ($pointsList as $pointsInfo) {
                        unset($pointsInfo['id']);
                        Redis('PlayerActivityThreePointScoreReward')->setPlayerThreePointScoreReward($staticActivityInfo['id'], $batchNo, $playerId, $pointsInfo['points_id'], $pointsInfo, $expireTime);
                    }
                }

            }
        }
    }

}
