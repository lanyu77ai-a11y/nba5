<?php

class Model_Redis_ActivityNewGachapon extends Model_Redis_Base {
    /**
     * 玩家参与扭蛋表
     */
    const TABLE_PLAYER_ACTIVITY_NEW_GACHAPON = 'player_activity_new_gachapon';



    /**
     * [getPlayerActivityGachapon 获取参与扭蛋记录]
     * @param $playerId
     * @param $gachaponId
     * @param array $field
     * @return array|bool|int|string
     * @Author: Lvzhaoxing
     * @Time: 2024/1/22   13:21
     */
    public function getPlayerActivityGachapon($playerId,$activityId, $field=[]){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_NEW_GACHAPON, $playerId, $activityId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [setPlayerActivityGachapon 保存参与扭蛋记录]
     * @param $playerId
     * @param $field
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/1/22   15:25
     */
    public function setPlayerActivityGachapon($playerId, $activityId, $field, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_NEW_GACHAPON, $playerId, $activityId]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }

    /*
     * 保持参与扭蛋记录
     */
    public function incrPlayerActivityGachapon($playerId, $activityId, $field, $value, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_NEW_GACHAPON, $playerId, $activityId]);
        $this->redis->hIncrBy($key, $field, $value);
        $this->redis->expireAt($key, $expireTime);
    }

}
