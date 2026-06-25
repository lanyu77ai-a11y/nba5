<?php
class Model_Redis_ActivityTreasure extends Model_Redis_Base {

    //当前玩家信息
    const PLAYER_ACTIVITY_TREASURE = "player_activity_treasure";

    //礼包格子详情
    const PLAYER_ACTIVITY_TREASURE_GIFT = "player_activity_treasure_gift";

    //商品格子详情
    const PLAYER_ACTIVITY_TREASURE_SHOP = "player_activity_treasure_shop";
    //积分奖励领取记录
    const PLAYER_ACTIVITY_TREASURE_POINTS_REWARD = "player_activity_treasure_points_reward";

    //排行榜
    const PLAYER_ACTIVITY_TREASURE_RANK = "player_activity_treasure_rank";

    /**
     * 获取玩家投掷详情
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param array $filed
     * @return array|bool|int|string
     */
    public function getPlayerTreasure($activityId, $batchNo, $playerId, $filed = array()) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TREASURE, $activityId, $batchNo, $playerId));
        if(!empty($filed)) {
            return $this->redis->hMGet($key, $filed);
        } else {
            return $this->redis->hGetAll($key);
        }
    }

    /**
     * 玩家投掷详情
     * @param $activityId
     * @param $batchNo
     * @param $updateData
     * @param $playerId
     * @param $expireTime
     * @return void
     */
    public function setPlayerTreasure($activityId, $batchNo, $playerId, $updateData, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TREASURE, $activityId, $batchNo, $playerId));
        //礼包格子出现次数 黑市商店格子出现次数 圈数
        foreach (['gift_times', 'shop_times', 'floor_num'] as $field) {
            if(!empty($updateData[$field])) {
                $this->redis->hIncrBy($key, $field, $updateData[$field]);
            }
            unset($updateData[$field]);
        }

        $this->redis->hMSet($key, $updateData);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 重载
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $updateData
     * @param $expireTime
     */
    public function reloadPlayerTreasure($activityId, $batchNo, $playerId, $updateData, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TREASURE, $activityId, $batchNo, $playerId));
        $this->redis->hMSet($key, $updateData);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 领取积分奖励记录
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $pointsRewardId
     * @return array|bool|int|string
     */
    public function getPlayerTreasurePointsReward($activityId, $batchNo, $playerId, $pointsRewardId) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TREASURE_POINTS_REWARD, $activityId, $batchNo, $playerId, $pointsRewardId));
        return $this->redis->hGetAll($key);
    }


    /**
     * 领取积分奖励记录
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $pointsRewardId
     * @param $data
     * @param $expireTime
     * @return void
     */
    public function setPlayerTreasurePointsReward($activityId, $batchNo, $playerId, $pointsRewardId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TREASURE_POINTS_REWARD, $activityId, $batchNo, $playerId, $pointsRewardId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 宝藏活动格子关联礼包
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $times
     * @param $data
     * @param $expireTime
     * @return void
     */
    public function setPlayerTreasureGift($activityId, $batchNo, $playerId, $times, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TREASURE_GIFT, $activityId, $batchNo, $playerId, $times));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 获取格子礼包列表
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $times
     * @return array|bool|int|string
     */
    public function getPlayerTreasureGift($activityId, $batchNo, $playerId, $times) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TREASURE_GIFT, $activityId, $batchNo, $playerId, $times));
        return $this->redis->hGetAll($key);
    }

    /**
     * 格子商品记录
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $times
     * @param $data
     * @param $expireTime
     * @return void
     */
    public function setPlayerTreasureShop($activityId, $batchNo, $playerId, $times, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TREASURE_SHOP, $activityId, $batchNo, $playerId, $times));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 获取格子商品列表
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $times
     * @return array|bool|int|string
     */
    public function getPlayerTreasureShop($activityId, $batchNo, $playerId, $times) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TREASURE_SHOP, $activityId, $batchNo, $playerId, $times));
        return $this->redis->hGetAll($key);
    }

    /**
     * 圈数榜单
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $score
     * @param $expireTime
     * @return void
     */
    public function addPlayerTreasureRank($activityId, $batchNo, $serverId, $playerId, $score, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TREASURE_RANK, $activityId, $batchNo, $serverId));
        $this->solidRedis->zAdd($key, $score, $playerId);
        $this->solidRedis->expire($key, $expireTime);
    }

    /**
     * 榜单key
     * @param $activityId
     * @param $batchNo
     * @param $serverId
     * @return string
     */
    public function getRankKey($activityId, $batchNo, $serverId) {
        return tt_create_rkey(array(self::PLAYER_ACTIVITY_TREASURE_RANK, $activityId, $batchNo, $serverId));
    }
}
