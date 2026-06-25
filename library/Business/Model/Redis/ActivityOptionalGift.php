<?php
//自选礼包
class Model_Redis_ActivityOptionalGift extends Model_Redis_Base {
    //玩家自选礼包信息(按礼包重置周期设置过期时间，不用reload)
    const PLAYER_ACTIVITY_OPTIONAL_GIFT_KEY = 'player_activity_optional_gift';

    //保存玩家信息
    public function getPlayerOptionalGift($playerId, $activityId, $activityBatchNo, $optionalId, $optionalBatchNo, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_OPTIONAL_GIFT_KEY, $playerId, $activityId, $activityBatchNo, $optionalId, $optionalBatchNo));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    //数量++
    public function hcrPlayerOptionalGift($playerId, $activityId, $activityBatchNo, $optionalId, $optionalBatchNo, $hashKey, $num) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_OPTIONAL_GIFT_KEY, $playerId, $activityId, $activityBatchNo, $optionalId, $optionalBatchNo));
        $this->redis->hIncrBy($key, $hashKey, $num);
    }

    //获取信息
    public function setPlayerOptionalGift($playerId, $activityId, $activityBatchNo, $optionalId, $optionalBatchNo, $fields, $expireSeconds){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_OPTIONAL_GIFT_KEY, $playerId, $activityId, $activityBatchNo, $optionalId, $optionalBatchNo));
        if(!empty($fields)) {
            $this->redis->hMSet($key, $fields);
        }
        if($expireSeconds > 0){
            $this->redis->expire($key, $expireSeconds);
        }
    }

}
