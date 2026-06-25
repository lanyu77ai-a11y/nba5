<?php
class Model_Redis_Resource extends Model_Redis_Base {
    /**
     * 玩家资源表
     * @var string
     */
    const TABLE_PLAYER_RESOURCE = 'player_resource';

    /**
     * 达到过期时间,未到过期时间*2的玩家
     */
    const TABLE_PLAYER_RESOURCE_LIST = 'player_resource_list';

    /**
     * @param $playerId
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getById($playerId, array $fields = array()) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_RESOURCE, $playerId));
        return $this->getInfoByKey($key, $fields, true);
    }

    /**
     * @param $playerId
     * @param $resources
     */
    public function hIncrResources($playerId, $resources) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_RESOURCE, $playerId));
        foreach($resources as $resource => $inCyNum) {
            $this->solidRedis->hIncrBy($key, $resource, $inCyNum);
        }
    }

    /**
     * @param $playerId
     * @param array $fields
     * @return array|bool|int|string
     */
    public function updateById($playerId, array $fields = array()) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_RESOURCE, $playerId));
        $this->solidRedis->hMSet($key, $fields);
    }

    /**
     * 存储已经过期玩家的资源流转
     * @param $playerId
     * @param $exchange
     * @param $expireAtTime
     */
    public function addExchange($playerId, $exchange, $expireAtTime) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_RESOURCE_LIST, $playerId));
        $this->redis->lPush($key, json_encode($exchange));
        $this->redis->expireAt($key, $expireAtTime);
    }

    /**
     * @param $playerId
     * @return array
     * @throws Exception
     */
    public function getExchange($playerId) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_RESOURCE_LIST, $playerId));
        return $this->redis->lRange($key, 0, -1);
    }

    /**
     * @param $playerId
     */
    public function delExchange($playerId) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_RESOURCE_LIST, $playerId));
        $this->redis->delete($key);
    }
}