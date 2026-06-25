<?php
/*
 * 玩家球员专精
 */
class Model_Redis_CardMastery extends Model_Redis_Base {
    //玩家球员专精数据
    const PLAYER_CARD_MASTERY = 'player_card_mastery';

    /*
     * 获取玩家球员专精数据
     */
    public function getPlayerCardMasteryInfo($playerCardId, $field){
        $key = tt_create_rkey([self::PLAYER_CARD_MASTERY,$playerCardId]);
        return $this->getInfoByKey($key, $field);
    }

    /*
     * 设置玩家球员专精数据
     */
    public function incrPlayerCardMastery($playerCardId, $field, $value, $expireTime){
        $key = tt_create_rkey([self::PLAYER_CARD_MASTERY,$playerCardId]);
        $this->redis->hIncrBy($key, $field, $value);
        $this->redis->expireAt($key, $expireTime);
    }

    /*
     * 设置玩家球员专精数据
     */
    public function setPlayerCardMastery($playerCardId, $data, $expireTime){
        $key = tt_create_rkey([self::PLAYER_CARD_MASTERY,$playerCardId]);
        $this->redis->hmset($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

}
