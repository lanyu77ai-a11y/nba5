<?php
class Model_Redis_Vip extends Model_Redis_Base{
    /**
     * 玩家vip等级信息
     * @var string
     */
    const PLAYER_VIP_TABLE = 'player_vip';

    /**
     * [pipePlayerVip 批量获取vip]
     * @param $playerId
     * @param $vipIds
     * @param $field
     * @return mixed
     * @Time: 2024/9/12   20:51
     */
    public function pipePlayerVip($playerId, $vipIds, $field){
        $keys = array();
        foreach ($vipIds as $vipId){
            $keys[] = tt_create_rkey(array(self::PLAYER_VIP_TABLE, $playerId, $vipId));
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * 获取玩家vip等级信息
     * @param $playerId
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerVip($playerId, $vipId,  array $fields = array()) {
        $key = tt_create_rkey(array(self::PLAYER_VIP_TABLE, $playerId, $vipId));
        return $this->getInfoByKey($key, $fields);
    }

    /**
     * 保存玩家vip信息
     * @param $playerId
     * @param array $fields
     * @return array|bool|int|string
     */
    public function setPlayerVip($playerId, $vipId, $data, $expireAtTime) {
        $key = tt_create_rkey(array(self::PLAYER_VIP_TABLE, $playerId, $vipId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireAtTime);
    }

}
