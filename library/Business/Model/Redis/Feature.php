<?php

/**
 * @Notes:特性
 * @Interface Model_Redis_Feature
 * @Time: 2026/3/27   15:55
 */
class Model_Redis_Feature extends Model_Redis_Base {
    //玩家卡牌特性
    const TABLE_PLAYER_CARD_FEATURE                = 'player_card_feature';
    //玩家特性:摘除后的玩家特性
    const TABLE_PLAYER_BAG_FEATURE                 = 'player_feature';
    //我的特性集合(摘除后的特性集合)
    const PLAYER_BAG_FEATURE_LIST                  = 'player_bag_feature_list';

    /*
     * 批量获取我的卡槽特性
     */
    public function pipePlayerFeaturePos($playerCardId, $poss, $field){
        $keys = [];
        for($pos=1; $pos<=$poss; $pos++){
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_CARD_FEATURE, $playerCardId, $pos]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }


    /*
     * 获取我的卡槽特性
     */
    public function getPlayerFeatureInfo($playerCardId, $pos, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_CARD_FEATURE, $playerCardId, $pos]);
        return $this->getInfoByKey($key, $field);
    }

    /*
     * 保存我的卡槽特性
     */
    public function savePlayerFeature($playerCardId, $pos, $data, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_CARD_FEATURE, $playerCardId, $pos]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /*
     * 保存我的卡槽特性
     */
    public function incrPlayerFeature($playerCardId, $pos, $field, $value=1){
        $key = tt_create_rkey([self::TABLE_PLAYER_CARD_FEATURE, $playerCardId, $pos]);
        $this->redis->hIncrBy($key, $field, $value);
    }

    /*
     * 获取我的特性集合
     */
    public function getPlayerBagFeatureList($playerId){
        $key = tt_create_rkey([self::PLAYER_BAG_FEATURE_LIST, $playerId]);
        return $this->redis->sMembers($key);
    }

    /*
     * 保存我的特性集合
     */
    public function savePlayerBagFeatureList($playerId, $playerBagFeatureId, $expireTime){
        $key = tt_create_rkey([self::PLAYER_BAG_FEATURE_LIST, $playerId]);
        $this->redis->sAdd($key, $playerBagFeatureId);
        $this->redis->expireAt($key, $expireTime);
    }

    /*
     * 删除我的特性集合
     */
    public function remPlayerBagFeatureList($playerId, $playerBagFeatureId, $expireTime){
        $key = tt_create_rkey([self::PLAYER_BAG_FEATURE_LIST, $playerId]);
        $this->redis->sRem($key, $playerBagFeatureId);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 生成自增ID
     * @return int
     */
    public function getNewCreateId() {
        return $this->getCreateId(self::TABLE_PLAYER_BAG_FEATURE);
    }

    /*
     * 批量获取我的特性数据
     */
    public function pipePlayerBagFeatureList($ids, $field){
        $keys = [];
        foreach($ids as $id){
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_BAG_FEATURE, $id]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /*
     * 获取我的特性数据
     */
    public function getPlayerBagFeatureInfo($id, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_BAG_FEATURE, $id]);
        return $this->getInfoByKey($key, $field);
    }

    /*
     * 保存我的特性数据
     */
    public function savePlayerBagFeature($id, $data, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_BAG_FEATURE, $id]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

}
