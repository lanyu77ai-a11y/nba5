<?php
class Model_Redis_WishCardShop extends Model_Redis_Base {
    const PLAYER_WISH_CARD_SHOP_LIST_KEY   = 'player_wish_card_shop_list';//玩家许愿卡包列表
    const PLAYER_WISH_CARD_SHOP_KEY        = 'player_wish_card_shop';//玩家许愿卡包信息
    const PLAYER_WISH_CARD_SHOP_REWARD_KEY = 'player_wish_card_shop_reward';//玩家许愿卡包奖励表


    /**
     * @desc 添加玩家许愿卡包列表
     * @param $playerId
     * @param $playerWishId
     * @param $score
     * @param $ttl
     * @return void
     */
    public function addPlayerWishCardShopList($playerId, $playerWishId, $score, $ttl) {
        $key = tt_create_rkey(array(self::PLAYER_WISH_CARD_SHOP_LIST_KEY, $playerId));
        $this->redis->zAdd($key, $score, $playerWishId);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 获取玩家许愿卡包列表
     * @param $playerId
     * @param $startTime
     * @param $endTime
     * @param $withScore
     * @return array
     */
    public function getPlayerWishCardShopList($playerId, $startTime, $endTime, $withScore = true) {
        $key = tt_create_rkey(array(self::PLAYER_WISH_CARD_SHOP_LIST_KEY, $playerId));
        return $this->redis->zRangeByScore($key, $startTime, $endTime, $withScore);
    }

    /**
     * @desc 获取玩家许愿卡包ID
     * @return int
     */
    public function getPlayerWishCardShopCreateId() {
        return $this->getCreateId(self::PLAYER_WISH_CARD_SHOP_KEY);
    }

    /**
     * @desc    设置玩家许愿卡包信息
     * @param   $id            int      许愿卡包ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerWishCardShopInfo($id, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_WISH_CARD_SHOP_KEY, $id));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 获取玩家许愿卡包信息
     * @param $id
     * @param $fields
     * @return array|bool|int|string
     */
    public function getPlayerWishCardShopInfo($id, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_WISH_CARD_SHOP_KEY, $id));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc 计数玩家许愿卡包信息
     * @param $id      int      玩家许愿卡包ID
     * @param $hashKeys
     */
    public function hIncrByPlayerWishCardShopInfo($id, $hashKeys) {
        $key = tt_create_rkey(array(self::PLAYER_WISH_CARD_SHOP_KEY, $id));

        foreach ($hashKeys as $k => $v) {
            $this->redis->hIncrBy($key, $k, $v);
        }
    }

    /**
     * @desc 设置玩家许愿卡包奖励信息
     * @param $playerId
     * @param $playerWishId
     * @param $firstId
     * @param $wishRewardId
     * @param $data
     * @param $ttl
     * @return void
     */
    public function setPlayerWishCardShopRewardInfo($playerId, $playerWishId, $firstId, $wishRewardId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_WISH_CARD_SHOP_REWARD_KEY, $playerId, $playerWishId, $firstId, $wishRewardId));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 获取玩家许愿卡包奖励信息
     * @param $playerId
     * @param $playerWishId
     * @param $firstId
     * @param $wishRewardId
     * @param $fields
     * @return array|bool|int|string
     */
    public function getPlayerWishCardShopRewardInfo($playerId, $playerWishId, $firstId, $wishRewardId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_WISH_CARD_SHOP_REWARD_KEY, $playerId, $playerWishId, $firstId, $wishRewardId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }
}
