<?php
class Model_Redis_CardGroup extends Model_Redis_Base {

    //玩家图鉴表
    const PLAYER_CARD_GROUP_KEY             = 'player_card_group';
    //玩家图鉴列表
    const PLAYER_CARD_GROUP_LIST_KEY        = 'player_card_group_list';

    /**
     * @desc    获取玩家卡牌图鉴信息
     * @param   $playerId      int  玩家ID
     * @param   $staticCardId  int  静态卡牌id(card主键id)
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerCardGroupInfo($playerId, $staticCardId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_CARD_GROUP_KEY, $playerId, $staticCardId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家卡牌图鉴信息
     * @param   $playerId      int      玩家ID
     * @param   $staticCardId  int      静态卡牌id(card主键id)
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerCardGroupInfo($playerId, $staticCardId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_CARD_GROUP_KEY, $playerId, $staticCardId));

        if(isset($data['num'])) {
            if (!empty($data['num'])){
                $this->redis->hIncrBy($key, 'num', $data['num']);
            }
            unset($data['num']);
        }

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    设置玩家卡牌图鉴信息(从mysql重新载入用)
     * @param   $playerId      int      玩家ID
     * @param   $staticCardId  int      静态卡牌id(card主键id)
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function reloadPlayerCardGroupInfo($playerId, $staticCardId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_CARD_GROUP_KEY, $playerId, $staticCardId));

        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 添加玩家卡牌图鉴列表
     * @param   $playerId      int      玩家ID
     * @param   $staticCardId  int      静态卡牌id(card主键id)
     * @param $expireTime
     * @return void
     */
    public function addPlayerCardGroupList($playerId, $staticCardId, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_CARD_GROUP_LIST_KEY, $playerId));
        $this->redis->zAdd($key, $staticCardId, $staticCardId);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc 获取玩家卡牌图鉴列表
     * @param $playerId
     * @param bool $withScores
     * @return array|void
     */
    public function getPlayerCardGroupList($playerId, $withScores = false) {
        $key = tt_create_rkey(array(self::PLAYER_CARD_GROUP_LIST_KEY, $playerId));
        return $this->redis->zRange($key, 0, -1, $withScores);
    }

    //批量获取玩家卡牌图鉴信息
    public function pGetPlayerCardGroupInfo($playerId, $staticCardIds, $fields){
        $keys = [];
        foreach ($staticCardIds as $staticCardId) {
            $keys[] = tt_create_rkey(array(self::PLAYER_CARD_GROUP_KEY, $playerId, $staticCardId));
        }
        return $this->redis->pipeline($keys, 'hMGet', $fields);
    }

}
