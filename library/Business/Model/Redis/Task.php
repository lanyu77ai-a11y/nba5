<?php
class Model_Redis_Task extends Model_Redis_Base {
    const TABLE_PLAYER_TASK = 'player_task';
    /**
     * 玩家任务组
     */
    const TABLE_PLAYER_TASK_GROUP = 'player_task_group';

    public function getTask($playerId, $hashKeys) {
        $key = tt_create_rkey([self::TABLE_PLAYER_TASK, $playerId]);
        return $this->getInfoByKey($key, $hashKeys);
    }

    public function setTask($playerId, $hashKeys, $expireAtTime) {
        $key = tt_create_rkey([self::TABLE_PLAYER_TASK, $playerId]);
        $this->redis->hMSet($key, $hashKeys);
        $this->redis->expireAt($key, $expireAtTime);
    }

    /**
     * 玩家任务组详情
     * @param $playerId
     * @param $hashKeys
     * @return array|bool|int|string
     */
    public function getTaskGroup($playerId, $hashKeys) {
        $key = tt_create_rkey([self::TABLE_PLAYER_TASK_GROUP, $playerId]);
        return $this->getInfoByKey($key, $hashKeys);
    }

    /**
     * 玩家任务组详情
     * @param $playerId
     * @param $hashKeys
     * @param $expireAtTime
     */
    public function setTaskGroup($playerId, $hashKeys, $expireAtTime) {
        $key = tt_create_rkey([self::TABLE_PLAYER_TASK_GROUP, $playerId]);
        $this->redis->hMSet($key, $hashKeys);
        $this->redis->expireAt($key, $expireAtTime);
    }
}
