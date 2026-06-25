<?php
class Model_Redis_ActivityFundUnion extends Model_Redis_Base{

    const PLAYER_ACTIVITY_FUND_UNION_KEY = 'player_activity_fund_union';//玩家基金集合信息
    const PLAYER_ACTIVITY_FUND_UNION_REWARD_KEY = 'player_activity_fund_union_reward';//玩家基金集合领奖信息

    /**
     * @desc 获取玩家基金集合信息
     * @param $playerId
     * @param $activityId
     * @param $batchNo
     * @param $fundUnionId
     * @param $filed
     * @return array|bool|int|string
     */
    public function getPlayerActivityFundUnionInfo($playerId, $activityId, $batchNo, $fundUnionId, $filed = array()){
        $key = tt_create_rkey([self::PLAYER_ACTIVITY_FUND_UNION_KEY, $playerId, $activityId, $batchNo, $fundUnionId]);
        if(empty($filed)) {
            return $this->redis->hGetAll($key);
        } else {
            return $this->redis->hMGet($key, $filed);
        }
    }

    /**
     * @desc 设置玩家基金集合信息
     * @param $playerId
     * @param $activityId
     * @param $batchNo
     * @param $fundUnionId
     * @param $data
     * @param $ttl
     * @return void
     */
    public function setPlayerActivityFundUnionInfo($playerId, $activityId, $batchNo, $fundUnionId, $data, $ttl){
        $key = tt_create_rkey([self::PLAYER_ACTIVITY_FUND_UNION_KEY, $playerId, $activityId, $batchNo, $fundUnionId]);
        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 重载玩家基金集合信息
     * @param $playerId
     * @param $activityId
     * @param $batchNo
     * @param $fundUnionId
     * @param $data
     * @param $ttl
     * @return void
     */
    public function reloadPlayerActivityFundUnionInfo($playerId, $activityId, $batchNo, $fundUnionId, $data, $ttl){
        $key = tt_create_rkey([self::PLAYER_ACTIVITY_FUND_UNION_KEY, $playerId, $activityId, $batchNo, $fundUnionId]);
        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 获取玩家基金集合玩家领奖信息
     * @param $playerId
     * @param $activityId
     * @param $batchNo
     * @param $fundUnionId
     * @param $detailId
     * @param $filed
     * @return array|bool|int|string
     */
    public function getPlayerActivityFundUnionRewardInfo($playerId, $activityId, $batchNo, $fundUnionId, $detailId, $filed = array()){
        $key = tt_create_rkey([self::PLAYER_ACTIVITY_FUND_UNION_REWARD_KEY, $playerId, $activityId, $batchNo, $fundUnionId, $detailId]);
        if(empty($filed)) {
            return $this->redis->hGetAll($key);
        } else {
            return $this->redis->hMGet($key, $filed);
        }
    }

    /**
     * @desc 设置玩家基金集合玩家领奖信息
     * @param $playerId
     * @param $activityId
     * @param $batchNo
     * @param $fundUnionId
     * @param $detailId
     * @param $data
     * @param $ttl
     * @return void
     */
    public function setPlayerActivityFundUnionRewardInfo($playerId, $activityId, $batchNo, $fundUnionId, $detailId, $data, $ttl){
        $key = tt_create_rkey([self::PLAYER_ACTIVITY_FUND_UNION_REWARD_KEY, $playerId, $activityId, $batchNo, $fundUnionId, $detailId]);
        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 重载玩家基金集合玩家领奖信息
     * @param $playerId
     * @param $activityId
     * @param $batchNo
     * @param $fundUnionId
     * @param $detailId
     * @param $data
     * @param $ttl
     * @return void
     */
    public function reloadPlayerActivityFundUnionRewardInfo($playerId, $activityId, $batchNo, $fundUnionId, $detailId, $data, $ttl){
        $key = tt_create_rkey([self::PLAYER_ACTIVITY_FUND_UNION_REWARD_KEY, $playerId, $activityId, $batchNo, $fundUnionId, $detailId]);
        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

}