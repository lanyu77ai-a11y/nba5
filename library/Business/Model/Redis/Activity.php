<?php

class Model_Redis_Activity extends Model_Redis_Base {
    /**
     * 活动与类型关系
     */
    const ACTIVITY_TYPE_LIST = 'activity_type_hash_list';

    /**
     * 玩家购买连锁礼包记录
     */
    const PLAYER_ACTIVITY_GIFT_CHAIN = "player_activity_gift_chain";

    /**
     * 玩家购买限时礼包
     */
    const PLAYER_ACTIVITY_GIFT_TIME_LIMIT = "player_activity_gift_time_limit";

    /**
     * 玩家限时礼包类型表
     */
    const PLAYER_ACTIVITY_GIFT_TIME_LIMIT_TYPE = "player_activity_gift_time_limit_type";

    /**
     * 玩家购买连锁礼包进度
     */
    const PLAYER_ACTIVITY_GIFT_CHAIN_PROGRESS = "player_activity_gift_chain_progress";
    //首充礼包购买信息
    const PLAYER_ACTIVITY_FIRST_PAY_GIFT = "player_activity_first_pay_gift";
    //首充礼包领奖记录
    const PLAYER_ACTIVITY_FIRST_PAY_GIFT_REWARD = "player_activity_first_pay_gift_reward";

    /**
     * 设置活动与类型关系数据
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $type              [description]
     * @param    [type]       $refer             [description]
     * @param    [type]       $activityDetailId  [description]
     */
    public function setActivityDetailList($type, $refer, $activityDetailId, $expireTime){
        $key = tt_create_rkey([self::ACTIVITY_TYPE_LIST, $type]);
        $this->solidRedis->hSet($key, $activityDetailId, $refer);
        $this->solidRedis->expire($key, $expireTime);
    }

    /**
     * [rmReferList 删除活动与类型关系数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $type             [description]
     * @param    [type]       $activityDetailId [description]
     * @return   array
     */
    public function rmActivityDetailList($type, $activityDetailId){
        $key = tt_create_rkey([self::ACTIVITY_TYPE_LIST, $type]);
        $this->solidRedis->hDel($key, $activityDetailId);
    }

    /**
     * @param $type
     * @param $expireTime
     * @return void
     */
    public function setExpireTypeList($type, $expireTime) {
        $key = tt_create_rkey([self::ACTIVITY_TYPE_LIST, $type]);
        $this->solidRedis->expire($key, $expireTime);
    }

    /**
     * @desc 获取活动与类型关系数据
     * @param $type
     * @return array
     */
    public function getActivityDetailList($type){
        $key = tt_create_rkey([self::ACTIVITY_TYPE_LIST, $type]);
        return $this->solidRedis->hGetAll($key);
    }

    /**
     * 获得玩家连锁礼包已购进度
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @return int
     */
    public function getGiftChainPlayerProgress($activityId, $batchNo, $playerId) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_GIFT_CHAIN_PROGRESS, $activityId, $batchNo, $playerId));
        return $this->redis->hGetAll($key);
    }

    /**
     * 记录最近一次购买的连锁礼包
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $data
     * @param $expireTime
     */
    public function setGiftChainPlayerProgress($activityId, $batchNo, $playerId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_GIFT_CHAIN_PROGRESS, $activityId, $batchNo, $playerId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 礼包购买详情
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $giftChainId
     * @return array|bool|int|string
     */
    public function getPlayerGiftChain($activityId, $batchNo, $playerId, $giftChainId) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_GIFT_CHAIN, $activityId, $batchNo, $playerId, $giftChainId));
        $playerChainInfo = $this->redis->hGetAll($key);
        foreach (['regular_reward_index'] as $field) {
            if(!empty($playerInfo[$field])) {
                $playerChainInfo[$field] = json_decode($playerChainInfo[$field], true);
            }
        }
        return $playerChainInfo;
    }

    /**
     * 设置玩家连锁礼包已购信息
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $giftChainId
     * @param $data
     * @param $expireTime
     */
    public function setPlayerGiftChain($activityId, $batchNo, $playerId, $giftChainId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_GIFT_CHAIN, $activityId, $batchNo, $playerId, $giftChainId));
        foreach (['regular_reward_index'] as $field) {
            if(!empty($data[$field])) {
                $data[$field] = json_encode($data[$field]);
            }
        }
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc 获取玩家限时礼包信息
     * @param $playerId
     * @param $activityId
     * @param $batchNo
     * @param $giftId
     * @return array|bool|int|string
     */
    public function getPlayerActivityGiftTimeLimitInfo($playerId, $activityId, $batchNo, $giftId) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_GIFT_TIME_LIMIT, $playerId, $activityId, $batchNo, $giftId));
        $result = $this->redis->hGetAll($key);
        if(!empty($result['buy_time']) && empty($result['buy_num'])){
            $result['buy_num'] = 1;
        }
        return $result;
    }

    /**
     * @desc 设置玩家限时礼包信息
     * @param $playerId
     * @param $activityId
     * @param $batchNo
     * @param $giftId
     * @param $data
     * @param $expireTime
     */
    public function setPlayerActivityGiftTimeLimitInfo($playerId, $activityId, $batchNo, $giftId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_GIFT_TIME_LIMIT, $playerId, $activityId, $batchNo, $giftId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    //限时礼包购买数量++
    public function hincrPlayerActivityGiftTimeLimitNum($playerId, $activityId, $batchNo, $giftId) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_GIFT_TIME_LIMIT, $playerId, $activityId, $batchNo, $giftId));
        $this->redis->hIncrBy($key, 'buy_num', 1);
    }

    /**
     * @desc 获取玩家限时礼包类型信息
     * @param $playerId
     * @param $activityId
     * @param $batchNo
     * @param $type
     * @return array|bool|int|string
     */
    public function getPlayerActivityGiftTimeLimitTypeInfo($playerId, $activityId, $batchNo, $type) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_GIFT_TIME_LIMIT_TYPE, $playerId, $activityId, $batchNo, $type));
        return $this->redis->hGetAll($key);
    }

    /**
     * @desc 设置玩家限时礼包类型信息
     * @param $playerId
     * @param $activityId
     * @param $batchNo
     * @param $type
     * @param $data
     * @param $expireTime
     */
    public function setPlayerActivityGiftTimeLimitTypeInfo($playerId, $activityId, $batchNo, $type, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_GIFT_TIME_LIMIT_TYPE, $playerId, $activityId, $batchNo, $type));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @param $key
     * @param $start
     * @param $end
     * @param $withScores
     * @return array|null
     */
    public function zRevRange($key, $start, $end, $withScores = true) {
        return $this->solidRedis->zRevRange($key, $start, $end, $withScores);
    }

    /**
     * @param $key
     * @param $playerId
     * @return float
     */
    public function zScore($key, $playerId) {
        return $this->solidRedis->zScore($key, $playerId);
    }

    /**
     * @param $key
     * @param $expire
     */
    public function zExpire($key, $expire) {
        $this->solidRedis->expire($key, $expire);
    }

    /**
     * 获取首充礼包购买
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $field
     * @return array|bool|int|string
     */
    public function getPlayerFirstPayGiftInfo($activityId, $batchNo, $playerId, $field) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_FIRST_PAY_GIFT, $activityId, $batchNo, $playerId));
        return $this->redis->hMGet($key, $field);
    }

    /**
     * 写入首充礼包购买
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $data
     * @param $expireTime
     * @return void
     */
    public function setPlayerFirstPayGiftInfo($activityId, $batchNo, $playerId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_FIRST_PAY_GIFT, $activityId, $batchNo, $playerId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 获取首充礼包领奖记录
     * @param $activityId
     * @param $batchNo
     * @param $id
     * @param $day
     * @param $playerId
     * @param $field
     * @return array|bool|int|string
     */
    public function getPlayerFirstPayGiftRewardInfo($activityId, $batchNo, $id, $day, $playerId, $field) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_FIRST_PAY_GIFT_REWARD, $activityId, $batchNo, $playerId, $id, $day));
        return $this->redis->hMGet($key, $field);
    }

    /**
     * 写入首充礼包领奖记录
     * @param $activityId
     * @param $batchNo
     * @param $id
     * @param $day
     * @param $playerId
     * @param $data
     * @param $expireTime
     * @return void
     */
    public function setPlayerFirstPayGiftRewardInfo($activityId, $batchNo, $id, $day, $playerId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_FIRST_PAY_GIFT_REWARD, $activityId, $batchNo, $playerId, $id, $day));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }
}
