<?php
class Model_Redis_CardSkin extends Model_Redis_Base {
    //玩家卡牌皮肤信息
    const PLAYER_CARD_SKIN            = 'player_card_skin';


    /**
     * 获取玩家卡牌皮肤信息
     * @param $playerId
     * @param $cardSkinId
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerCardSkin($playerId, $cardSkinId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_CARD_SKIN, $playerId, $cardSkinId));
        $result =  $this->getInfoByKey($key, $fields);
        return $result;
    }

    /**
     * 设置玩家卡牌皮肤信息
     * @param $playerId
     * @param $cardShopId
     * @param $data
     * @param $ttl
     */
    public function setPlayerCardSkin($playerId, $cardSkinId, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_CARD_SKIN, $playerId, $cardSkinId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }
}
