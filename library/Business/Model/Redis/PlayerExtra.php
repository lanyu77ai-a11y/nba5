<?php
class Model_Redis_PlayerExtra extends Model_Redis_Base {
    /**
     * 玩家扩展表(入库)
     * @var string
     */
    const TABLE_PLAYER_EXTRA = 'player_extra';

    const TABLE_PLAYER_DATE = 'player_date';

    //玩家玩法模块行为上报(支付宝小游戏)
    const PLAYER_MODULE_ACTION_SUBMIT = 'player_module_action_submit';

    /**
     * 获取玩家扩展信息
     * @param $playerId
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerExtraById($playerId, array $fields = array()) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_EXTRA, $playerId));
        return $this->getInfoByKey($key, $fields);
    }

    /**
     * 保存玩家扩展信息
     * @param $playerId
     * @param $playerExtra
     * @param $expireTime
     */
    public function savePlayerExtra($playerId, $playerExtra, $expireTime) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_EXTRA, $playerId));
        $this->redis->hMSet($key, $playerExtra);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @param $playerId
     * @param $fields
     * @param $expireTime
     */
    public function hIncrPlayerExtra($playerId, $fields, $expireTime) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_EXTRA, $playerId));
        foreach ($fields as $field => $value) {
            $this->redis->hIncrBy($key, $field, $value);
        }
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 批量获取玩家扩展数据
     * @param $playerIds
     * @param $fields
     * @return array|false|void
     * @throws Exception
     */
    public function getPlayersExtra($playerIds, $fields) {
        $keys = [];
        foreach ($playerIds as $playerId) {
            $keys[] = tt_create_rkey(array(self::TABLE_PLAYER_EXTRA, $playerId));
        }
        return $this->redis->pipeline($keys, 'hMGet', $fields);
    }

    public function getPlayerDate($playerId, $date, $fields)
    {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_DATE, $playerId, $date));
        return $this->redis->hMGet($key, $fields);
    }

    public function setPlayerDate($playerId, $date, $fields)
    {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_DATE, $playerId, $date));
        $this->redis->hMSet($key, $fields);
        $this->redis->expire($key, 86400 * 2);
    }

    public function hIncrByPlayerDate($playerId, $date, $hashKeys) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_DATE, $playerId, $date));

        foreach ($hashKeys as $k => $v) {
            $this->redis->hIncrBy($key, $k, $v);
        }
        $this->redis->expire($key, 86400 * 2);
    }

    //获取玩家玩法模块行为上报(支付宝小游戏) 单日重置
    public function getPlayerModuleActionSubmit($playerId, $date, $fields){
        $key = tt_create_rkey(array(self::PLAYER_MODULE_ACTION_SUBMIT, $playerId, $date));
        return $this->getInfoByKey($key, $fields);
    }

    //保存玩家玩法模块行为上报(支付宝小游戏)单日重置
    public function setPlayerModuleActionSubmit($playerId, $date, $fields){
        $key = tt_create_rkey(array(self::PLAYER_MODULE_ACTION_SUBMIT, $playerId, $date));
        $this->redis->hMSet($key, $fields);
        $this->redis->expire($key, 86400 * 2);
    }
}
