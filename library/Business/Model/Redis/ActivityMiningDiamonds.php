<?php
class Model_Redis_ActivityMiningDiamonds extends Model_Redis_Base {
    //玩家开采矿产信息
    const PLAYER_ACTIVITY_MINING_DIAMONDS_INFO = 'player_activity_mining_diamonds';

    //玩家当期次开采矿产信息
    const PLAYER_ACTIVITY_MINING_DIAMONDS_DETAIL = 'player_activity_mining_diamonds_detail';

    /**
     * 玩家开采钻石信息
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @return int
     */
    public function getPlayerMiningDiamonds($activityId, $batchNo, $playerId) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_MINING_DIAMONDS_INFO , $activityId, $batchNo, $playerId));
        return (int)$this->redis->hGet($key, 'times');
    }

    /**
     * 玩家开采钻石信息
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $data
     * @param $expireTime
     * @return void
     */
    public function setPlayerMiningDiamonds($activityId, $batchNo, $playerId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_MINING_DIAMONDS_INFO , $activityId, $batchNo, $playerId));
        foreach (['times'] as $field) {
            if(isset($data[$field])) {
                $this->redis->hIncrBy($key, $field, $data[$field]);
                unset($data[$field]);
            }
        }
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 重载
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $data
     * @param $expireTime
     * @return void
     */
    public function reloadPlayerMiningDiamonds($activityId, $batchNo, $playerId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_MINING_DIAMONDS_INFO , $activityId, $batchNo, $playerId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 获取玩家储蓄罐信息
     * @param $batchNo
     * @param int $playerId
     * @return array|bool|int|string
     */
    public function getPlayerMiningDiamondsDetail($activityId, $batchNo, $playerId, $times){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_MINING_DIAMONDS_DETAIL, $activityId, $batchNo, $playerId, $times));
        $result = $this->redis->hGetAll($key);
        return $result;
    }

    /**
     * 保存玩家储蓄罐信息
     * @param $activityId
     * @param $batchNo
     * @param int $playerId
     * @param $times
     * @param $data
     * @param $expireTime
     */
    public function setPlayerMiningDiamondsDetail($activityId, $batchNo, $playerId, $times, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_MINING_DIAMONDS_DETAIL, $activityId, $batchNo, $playerId, $times));
        foreach (['score'] as $field) {
            if(isset($data[$field])) {
                $this->redis->hIncrBy($key, $field, $data[$field]);
                unset($data[$field]);
            }
        }
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 重载
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $times
     * @param $data
     * @param $expireTime
     * @return void
     */
    public function reloadPlayerMiningDiamondsDetail($activityId, $batchNo, $playerId, $times, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_MINING_DIAMONDS_DETAIL, $activityId, $batchNo, $playerId, $times));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }
}
