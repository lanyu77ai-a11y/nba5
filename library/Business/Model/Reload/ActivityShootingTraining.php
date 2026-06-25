<?php
class Model_Reload_ActivityShootingTraining extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     */
    public function expired($playerId, $expireTime) {
        $today = date('Ymd');
        $staticActivityInfo = M("User_Activity")->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_SHOOTING_TRAINING);
        if(!empty($staticActivityInfo['state'])) {
            $activityId = $staticActivityInfo['id'];
            $batchNo = $staticActivityInfo['batch_no'];
            //玩家单期种植信息
            $key = tt_create_rkey(array(Model_Redis_ActivityShootingTraining::PLAYER_ACTIVITY_SHOOTING_TRAINING, $activityId, $batchNo, $playerId));
            $this->redis->expireAt($key, $expireTime);

            //玩家单期单日灌溉次数信息
            $key = tt_create_rkey(array(Model_Redis_ActivityShootingTraining::PLAYER_DAY_SHOOTING_TRAINING_TIMES, $activityId, $batchNo, $playerId, $today));
            $this->redis->expireAt($key, $expireTime);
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

        /** @var Model_Redis_ActivityShootingTraining */
        $redis = Redis('ActivityShootingTraining');
        $nowTime = tt_time();
        $today = date('Ymd');
        $staticActivityInfo = M("User_Activity")->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_SHOOTING_TRAINING);
        if(!empty($staticActivityInfo['state'])) {
            $activityId = $staticActivityInfo['id'];
            $batchNo = $staticActivityInfo['batch_no'];

            $playerShootingTrainingInfo = Dao("Game_PlayerActivityShootingTraining")->find('activity_id = ? and batch_no = ? and player_id = ?', array($activityId, $batchNo, $playerId));
            if(!empty($playerShootingTrainingInfo)) {
                unset($playerShootingTrainingInfo['id']);
                $redis->reloadPlayerShootingTrainingDetail($activityId, $batchNo, $playerShootingTrainingInfo, $playerId, $expireTime);
            }

            $playerShootingTrainingDailyInfo = Dao("Game_PlayerActivityShootingTrainingDaily")->find('activity_id = ? and batch_no = ? and player_id = ? and day = ?', array($activityId, $batchNo, $playerId, $today));
            if(!empty($playerShootingTrainingDailyInfo)) {
                unset($playerShootingTrainingDailyInfo['id']);
                $redis->reloadPlayerDayShootingTrainingInfo($activityId, $batchNo, $playerId, $today, $playerShootingTrainingDailyInfo, $expireTime);
            }

        }

        $this->commitMulti();
        return true;
    }

}
