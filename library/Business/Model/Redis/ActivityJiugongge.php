<?php
class Model_Redis_ActivityJiugongge extends Model_Redis_Base {
    const PLAYER_ACTIVITY_JIUGONGGE = "player_activity_jiugongge";

    /**
     * 九宫格奖励信息
     * @param $playerId
     * @param $activityId
     * @param array $fields
     * @param $playerExpireTime
     */
    public function setPlayerJiugonggeReward($playerId, $activityId,$batchNo, $unLockReward, $playerExpireTime , $field = 'unlock_reward'){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_JIUGONGGE , $playerId, $activityId, $batchNo));
        $this->redis->hSet($key, $field, $unLockReward, true);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    public function getPlayerJiugonggeReward($playerId, $activityId,$batchNo, $field = 'unlock_reward'){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_JIUGONGGE , $playerId, $activityId, $batchNo));
        $result = $this->redis->hGet($key, $field, true);
        return !empty($result)?$result:array();
    }
}
