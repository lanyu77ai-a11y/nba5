<?php
class Model_Redis_Tactics extends Model_Redis_Base {
    //玩家战术表
    const TABLE_PLAYER_TACTICS = 'player_tactics';

    /**
     * 保存玩家战术
     * @param $playerId
     * @param $staticTacticsId
     * @param $data
     * @param $expireTime
     */
    public function setPlayerTacticsInfo($playerId, $staticTacticsId, $data ,$expireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_TACTICS, $playerId, $staticTacticsId));
        $this->redis->hMSet($key,$data);
        $this->redis->expireAt($key , $expireTime);
    }

    /**
     * 获取玩家战术
     * @param $playerId
     * @param $staticTacticsId
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerTacticsInfo($playerId, $staticTacticsId, $fields = array()){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_TACTICS, $playerId, $staticTacticsId));
        $result =  $this->getInfoByKey($key, $fields);
        return $result;
    }

    /**
     * @param $playerId
     * @param $staticTacticsIds
     * @param $fields
     * @return array|false|null
     * @throws Exception
     */
    public function getPlayerTacticsInfos($playerId, $staticTacticsIds, $fields){
        $keys = [];
        foreach ($staticTacticsIds as $staticTacticsId) {
            $keys[] = tt_create_rkey(array(self::TABLE_PLAYER_TACTICS, $playerId, $staticTacticsId));
        }
        return $this->redis->pipeline($keys, 'hMGet', $fields);
    }

    /**
     * 增加玩家战术经验值
     * @param $playerId
     * @param $staticTacticsId
     * @param $addExp
     * @param $expireTime
     */
    public function addPlayerTacticsExp($playerId, $staticTacticsId, $addExp, $expireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_TACTICS, $playerId, $staticTacticsId));
        $this->redis->hIncrBy($key, 'experience', $addExp);
        $this->redis->expireAt($key , $expireTime);
    }

}
