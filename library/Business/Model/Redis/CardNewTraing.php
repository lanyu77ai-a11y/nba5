<?php

/**
 * @Notes:球员专精：吃评分卡
 * @Interface Model_Redis_CardNewTraing
 * @Time: 2026/5/28   16:35
 */
class Model_Redis_CardNewTraing extends Model_Redis_Base {

    const TABLE_PLAYER_CARD_NEW_TRAING = 'player_card_new_traing';

    /**
     * [getPlayerCardNewTraingInfo 获取我的特训信息]
     * @param $playerCardId
     * @param $field
     * @return array|bool|int|string
     * @Time: 2026/5/28   16:43
     */
    public function getPlayerCardNewTraingInfo($playerCardId, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_CARD_NEW_TRAING, $playerCardId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [incrPlayerCardNewTraing 保存特训信息]
     * @param $playerCardId
     * @param $field
     * @param $value
     * @param $expireTime
     * @Time: 2026/5/28   16:42
     */
    public function incrPlayerCardNewTraing($playerCardId, $field, $value=1, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_CARD_NEW_TRAING, $playerCardId]);
        $this->redis->hIncrBy($key, $field, $value);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [setPlayerCardNewTraing 保存特训信息]
     * @param $playerCardId
     * @param $data
     * @param $expireTime
     * @Time: 2026/5/28   16:42
     */
    public function setPlayerCardNewTraing($playerCardId, $data, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_CARD_NEW_TRAING, $playerCardId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }
}
