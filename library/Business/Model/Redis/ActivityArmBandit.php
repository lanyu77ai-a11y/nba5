<?php
class Model_Redis_ActivityArmBandit extends Model_Redis_Base {

    const TABLE_PLAYER_ARM_BANDIT = 'player_activity_arm_bandit';

    /*
     * 获取心想事成玩家行数据
     */
    public function getPlayerArmBandit($playerId, $activityId, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_ARM_BANDIT, $playerId, $activityId]);
        return $this->getInfoByKey($key, $field);
    }

    /*
     * 保存心想事成玩家行数据
     */
    public function savePlayerArmBandit($playerId, $activityId, $field, $playerExpireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_ARM_BANDIT, $playerId, $activityId]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $playerExpireTime);
    }
}
