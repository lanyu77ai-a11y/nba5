<?php
class Model_Reload_ActivityPassport extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     */
    public function expired($playerId, $expireTime) {
        $nowTime = tt_time();
        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_PASSPORT);
        if(!empty($activityList)) {
            foreach ($activityList as $staticActivityInfo) {
                if ($nowTime < $staticActivityInfo['start_time'] || $nowTime > $staticActivityInfo['reward_end_time']) {
                    continue;
                }
                $activityId = $staticActivityInfo['id'];
                $batchNo = date('Ymd', $staticActivityInfo['start_time']);
                //玩家通行证详情
                $key = tt_create_rkey([Model_Redis_ActivityPassport::PLAYER_ACTIVITY_PASSPORT, $activityId, $batchNo, $playerId]);
                $this->redis->expireAt($key, $expireTime);
                //玩家通行证领奖详情
                $levelList = Static_Data::getActivityPassportLevelList($activityId);
                foreach ($levelList as $levelId) {
                    $key = tt_create_rkey([Model_Redis_ActivityPassport::PLAYER_ACTIVITY_PASSPORT_REWARD, $activityId, $batchNo, $playerId, $levelId]);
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
     */
    public function reload($playerId, $expireTime){

        /** @var Model_Redis_ActivityPassport $redisPassport */
        $redis = Redis('ActivityPassport');
        $nowTime = tt_time();
        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_PASSPORT);
        if(!empty($activityList)) {
            foreach ($activityList as $staticActivityInfo) {
                if ($nowTime < $staticActivityInfo['start_time'] || $nowTime > $staticActivityInfo['reward_end_time']) {
                    continue;
                }
                $activityId = $staticActivityInfo['id'];
                $batchNo = date('Ymd', $staticActivityInfo['start_time']);

                //玩家通行证详情
                $playerPassportInfo = Dao("Game_PlayerActivityPassport")->find('activity_id = ? and batch_no = ? and player_id = ?', array($activityId, $batchNo, $playerId));
                if(!empty($playerPassportInfo)) {
                    unset($playerPassportInfo['id']);
                    $redis->setPlayerActivityPassportInfo($activityId, $batchNo, $playerId, $playerPassportInfo, $expireTime);
                }

                //玩家通行证领奖详情
                $levelList = Static_Data::getActivityPassportLevelList($activityId);
                foreach ($levelList as $levelId) {
                    $key = tt_create_rkey([Model_Redis_ActivityPassport::PLAYER_ACTIVITY_PASSPORT_REWARD, $activityId, $batchNo, $playerId, $levelId]);
                    $this->redis->expireAt($key, $expireTime);
                }
                $playerPassportRewardList = Dao("Game_PlayerActivityPassportReward")->query('activity_id = ? and batch_no = ? and player_id = ?', array($activityId, $batchNo, $playerId));
                if(!empty($playerPassportRewardList)) {
                    foreach ($playerPassportRewardList as $playerPassportRewardInfo) {
                        unset($playerPassportRewardInfo['id']);
                        $redis->setPlayerPassportLevelInfo($activityId, $batchNo, $playerId, $playerPassportRewardInfo['level_id'], $playerPassportRewardInfo, $expireTime);
                    }
                }
            }
        }

        $this->commitMulti();
        return true;
    }

}
