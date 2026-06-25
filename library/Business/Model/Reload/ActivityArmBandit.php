<?php
class Model_Reload_ActivityArmBandit extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        $activityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_TYPE_ARM_BANDIT);
        foreach ($activityList as $activityInfo){
            $key = tt_create_rkey([Model_Redis_ActivityArmBandit::TABLE_PLAYER_ARM_BANDIT, $playerId, $activityInfo['id']]);
            $this->redis->expireAt($key, $expireTime);
            $this->commitMulti();
        }
        $this->commitMulti();
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     */
    public function reload($playerId, $expireTime) {
        $activityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_TYPE_ARM_BANDIT);
        foreach ($activityList as $activityInfo){
            $playerArmInfo = Dao('Game_PlayerActivityArmBandit')->find('player_id=? and activity_id=?', [$playerId, $activityInfo['id']]);
            if(empty($playerArmInfo)){
                continue;
            }
            unset($playerArmInfo['id']);
            Redis('ActivityArmBandit')->savePlayerArmBandit($playerId, $playerArmInfo['activity_id'], $playerArmInfo, $expireTime);
            $this->commitMulti();
        }
        $this->commitMulti();
    }
}