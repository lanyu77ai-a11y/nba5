<?php
class Model_Redis_StadiumFlag extends Model_Redis_Base {

    /**
     * 玩家查看功能时间
     */
    const TABLE_PLAYER_STADIUM_FLAG_TIME = 'player_stadium_flag_time';

    /**
     * 玩家查看功能时间
     * @param $playerId
     * @param $fields
     * @param $expireAtTime
     */
    public function setPlayerFlagTime($playerId, $fields, $expireAtTime) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_STADIUM_FLAG_TIME, $playerId));
        $this->redis->hMSet($key, $fields);
        $this->redis->expireAt($key, $expireAtTime);
    }

    /**
     * 获取玩家查看功能时间
     * @param $playerId
     * @param $fields
     * @return array|bool|int|string
     */
    public function getPlayerFlagTime($playerId, $fields = []) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_STADIUM_FLAG_TIME, $playerId));
        return $this->getInfoByKey($key, $fields);
    }

}