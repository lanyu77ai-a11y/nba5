<?php
class Model_Reload_ActivityPassportCommon extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     */
    public function expired($playerId, $expireTime) {
        $nowTime = tt_time();
        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_PASSPORT_COMMON);
        if(!empty($activityList)) {
            foreach ($activityList as $staticActivityInfo) {
                if ($nowTime < $staticActivityInfo['start_time'] || $nowTime > $staticActivityInfo['reward_end_time']) {
                    continue;
                }
                $activityId = $staticActivityInfo['id'];
                //玩家通行证详情
                $key = tt_create_rkey([Model_Redis_ActivityPassportCommon::TABLE_PLAYER_ACTIVITY_PASSPORT, $playerId, $activityId]);
                $this->redis->expireAt($key, $expireTime);
                $this->commitMulti();

                //玩家通行证领奖详情
                $passportIds = Static_Data::getActivityPassportCommonList($activityId);
                foreach ($passportIds as $passportId) {
                    $key = tt_create_rkey([Model_Redis_ActivityPassportCommon::TABLE_PLAYER_ACTIVITY_PASSPORT_REWARD, $playerId, $activityId, $passportId]);
                    $this->redis->expireAt($key, $expireTime);
                    $this->commitMulti();
                }
            }
            $this->commitMulti();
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

        /** @var Model_Redis_ActivityPassportCommon $redisPassportCommon */
        $redis = Redis('ActivityPassportCommon');
        $nowTime = tt_time();
        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_PASSPORT_COMMON);
        if(!empty($activityList)) {
            foreach ($activityList as $staticActivityInfo) {
                if ($nowTime < $staticActivityInfo['start_time'] || $nowTime > $staticActivityInfo['reward_end_time']) {
                    continue;
                }
                $activityId = $staticActivityInfo['id'];

                //玩家通行证详情
                $playerPassportInfo = Dao("Game_PlayerActivityPassportCommon")->find('player_id = ? and activity_id = ?', array($playerId, $activityId));
                if(!empty($playerPassportInfo)) {
                    unset($playerPassportInfo['id']);
                    $redis->setPlayerActivityPassportInfo($playerId, $activityId, $playerPassportInfo, $expireTime);
                }
                $this->commitMulti();

                //玩家通行证领奖详情
                $passportIds = Static_Data::getActivityPassportCommonList($activityId);
                foreach ($passportIds as $passportId) {
                    $key = tt_create_rkey([Model_Redis_ActivityPassportCommon::TABLE_PLAYER_ACTIVITY_PASSPORT_REWARD, $playerId, $activityId, $passportId]);
                    $this->redis->expireAt($key, $expireTime);
                    $this->commitMulti();
                }

                $this->commitMulti();
                $playerPassportRewardList = Dao("Game_PlayerActivityPassportRewardCommon")->query('player_id = ? and activity_id = ?', array($playerId, $activityId));
                if(!empty($playerPassportRewardList)) {
                    foreach ($playerPassportRewardList as $playerPassportRewardInfo) {
                        unset($playerPassportRewardInfo['id']);
                        $redis->setPlayerPassportLevelInfo($playerId, $activityId, $playerPassportRewardInfo['passport_id'], $playerPassportRewardInfo, $expireTime);
                        $this->commitMulti();
                    }
                }
            }
            $this->commitMulti();
        }

        $this->commitMulti();
        return true;
    }

}
