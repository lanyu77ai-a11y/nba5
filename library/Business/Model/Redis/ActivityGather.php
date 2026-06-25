<?php
class Model_Redis_ActivityGather extends Model_Redis_Base {

    /**
     * 玩家活动期间收集卡牌列表
     */
    const PLAYER_ACTIVITY_GATHER_LIST = 'player_activity_gather_list';

    /**
     * 玩家活动期间收集卡牌详情
     */
    const PLAYER_ACTIVITY_GATHER = 'player_activity_gather';

    /**
     * 玩家收集奖励领取
     */
    const PLAYER_ACTIVITY_GATHER_REWARD = 'player_activity_gather_reward';

    /**
     * 已经触发过写入玩家卡牌操作
     */
    const PLAYER_ACTIVITY_GATHER_TRIGGER_CARD = 'player_activity_gather_trigger_card';

    /**
     * 单张卡牌收集数量奖励
     */
    const PLAYER_ACTIVITY_GATHER_CARD_REWARD = 'player_activity_gather_card_reward';

    /**
     * 收集活动玩家指定多张卡牌收集奖励
     */
    const PLAYER_ACTIVITY_GATHER_CARD_UNION_REWARD = 'player_activity_gather_card_union_reward';

    //收集活动玩家收集信息
    const PLAYER_ACTIVITY_GATHER_DETAIL = 'player_activity_gather_detail';

    const ACTIVITY_GATHER_RANK   = "activity_gather_rank";//排行榜

    /**
     * 获取卡牌升级等级
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $type
     * @return array|bool|int|string
     */
    public function getPlayerGatherCardList($activityId, $batchNo, $playerId, $type) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_GATHER_LIST, $activityId, $batchNo, $playerId, $type));
        return $this->redis->zRange($key, 0, -1, true);
    }

    /**
     * 添加玩家球队保卫卡牌升级信息
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $type
     * @param $staticCardId
     * @param $expireTime
     * @return void
     */
    public function addPlayerGatherCardList($activityId, $batchNo, $playerId, $type, $staticCardId, $cardNum, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_GATHER_LIST, $activityId, $batchNo, $playerId, $type));
        $this->redis->zIncrBy($key, $cardNum, $staticCardId);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 添加收集卡牌信息（重载）
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $type
     * @param $staticCardId
     * @param $data
     * @param $expireTime
     */
    public function setPlayerGatherCardInfo($activityId, $batchNo, $playerId, $type, $staticCardId, $data) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_GATHER, $activityId, $batchNo, $playerId, $type, $staticCardId));
        foreach (['num'] as $field) {
            if(!empty($data[$field])) {
                $this->redis->hIncrBy($key, $field, $data[$field]);
            }
            unset($data[$field]);
        }
        $this->redis->hMSet($key, $data);
        $this->redis->expire($key, 600);
    }

    /**
     * 获取玩家领取收集奖励记录
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $gatherRewardId
     * @return int
     */
    public function getPlayerGatherReward($activityId, $batchNo, $playerId, $gatherRewardId) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_GATHER_REWARD, $activityId, $batchNo, $playerId, $gatherRewardId));
        return $this->redis->hGetAll($key);
    }

    public function getPlayerGatherRewards($activityId, $batchNo, $playerId, $gatherRewardIds) {
        $keys = [];
        foreach ($gatherRewardIds as $gatherRewardId) {
            $keys[] = tt_create_rkey(array(self::PLAYER_ACTIVITY_GATHER_REWARD, $activityId, $batchNo, $playerId, $gatherRewardId));
        }
        return $this->redis->pipeline($keys, 'hGetAll');
    }

    /**
     * 添加玩家领取收集奖励记录
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $gatherRewardId
     * @param $data
     * @param $expireTime
     */
    public function addPlayerGatherReward($activityId, $batchNo, $playerId, $gatherRewardId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_GATHER_REWARD, $activityId, $batchNo, $playerId, $gatherRewardId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 单张卡牌收集数量奖励
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $cardRewardId
     * @return array|bool|int|string
     */
    public function getPlayerGatherCardReward($activityId, $batchNo, $playerId, $cardRewardId) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_GATHER_CARD_REWARD, $activityId, $batchNo, $playerId, $cardRewardId));
        return $this->redis->hGetAll($key);
    }

    public function getPlayerGatherCardRewards($activityId, $batchNo, $playerId, $cardRewardIds) {
        $keys = [];
        foreach ($cardRewardIds as $cardRewardId) {
            $keys[] = tt_create_rkey(array(self::PLAYER_ACTIVITY_GATHER_CARD_REWARD, $activityId, $batchNo, $playerId, $cardRewardId));
        }
        return $this->redis->pipeline($keys, 'hGetAll');
    }

    /**
     * 单张卡牌收集数量奖励
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $gatherRewardId
     * @param $data
     * @param $expireTime
     */
    public function addPlayerGatherCardReward($activityId, $batchNo, $playerId, $cardRewardId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_GATHER_CARD_REWARD, $activityId, $batchNo, $playerId, $cardRewardId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 获取玩家是否触发过卡库保存
     * @param $batchNo
     * @param $activityId
     * @param $playerId
     * @return array
     */
    public function getPlayerTriggerGather($activityId, $batchNo, $playerId) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_GATHER_TRIGGER_CARD, $activityId, $batchNo, $playerId));
        return $this->redis->get($key);
    }

    /**
     * 添加玩家触发卡库保存记录
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $expireTime
     */
    public function addPlayerTriggerGather($activityId, $batchNo, $playerId, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_GATHER_TRIGGER_CARD, $activityId, $batchNo, $playerId));
        $this->redis->set($key, tt_time());
        $this->redis->expire($key, $expireTime);
    }

    /**
     * @desc 获取收集活动玩家指定多张卡牌收集奖励信息
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $unionRewardId
     * @return int
     */
    public function getPlayerActivityGatherCardUnionRewardInfo($activityId, $batchNo, $playerId, $unionRewardId) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_GATHER_CARD_UNION_REWARD, $activityId, $batchNo, $playerId, $unionRewardId));
        return $this->redis->hGetAll($key);
    }

    /**
     * @desc 设置收集活动玩家指定多张卡牌收集奖励信息
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $unionRewardId
     * @param $data
     * @param $expireTime
     */
    public function setPlayerActivityGatherCardUnionRewardInfo($activityId, $batchNo, $playerId, $unionRewardId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_GATHER_CARD_UNION_REWARD, $activityId, $batchNo, $playerId, $unionRewardId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc 重载收集活动玩家指定多张卡牌收集奖励信息
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $unionRewardId
     * @param $data
     * @param $expireTime
     */
    public function reloadPlayerActivityGatherCardUnionRewardInfo($activityId, $batchNo, $playerId, $unionRewardId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_GATHER_CARD_UNION_REWARD, $activityId, $batchNo, $playerId, $unionRewardId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc 添加集卡排行榜
     * @param $serverId
     * @param $activityId
     * @param $period
     * @param $type int 类型 0:球员1:教练
     * @param $playerId
     * @param $addScore
     * @param $activityExpireAtTime
     * @return void
     */
    public function addActivityGatherRank($serverId, $activityId, $period, $type, $playerId, $addScore, $activityExpireAtTime){
        $key = tt_create_rkey(array(self::ACTIVITY_GATHER_RANK, $serverId, $activityId, $period, $type));
        $this->redis->zAdd($key, $addScore, $playerId);
        if($activityExpireAtTime > 0){
            $this->redis->expireAt($key, $activityExpireAtTime);
        }
    }

    /**
     * @desc 获取集卡排行榜
     * @param $serverId
     * @param $activityId
     * @param $period
     * @param $type int 类型 0:球员1:教练
     * @param $start
     * @param $end
     * @param $withscores
     * @return array|null
     */
    public function getActivityGatherRankist($serverId, $activityId, $period, $type, $start = 0, $end = -1, $withscores = false){
        $key = tt_create_rkey(array(self::ACTIVITY_GATHER_RANK, $serverId, $activityId, $period, $type));
        return $this->redis->zRevRange($key, $start, $end, $withscores);
    }

    /**
     * @desc 获取集卡排行榜积分
     * @param $serverId
     * @param $activityId
     * @param $period
     * @param $type int 类型 0:球员1:教练
     * @param $playerId
     * @return int
     */
    public function getActivityGatherPlayerScore($serverId, $activityId, $period, $type, $playerId){
        $key = tt_create_rkey(array(self::ACTIVITY_GATHER_RANK, $serverId, $activityId, $period, $type));
        return $this->redis->zScore($key, $playerId);
    }

    /**
     * @desc 获取收集活动玩家收集信息
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $fields
     * @return array|bool|int|string
     */
    public function getPlayerActivityGatherDetailInfo($activityId, $batchNo, $playerId, $fields = array()) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_GATHER_DETAIL, $activityId, $batchNo, $playerId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc 设置收集活动玩家收集信息
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $data
     * @param $expireTime
     * @return void
     */
    public function setPlayerActivityGatherDetailInfo($activityId, $batchNo, $playerId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_GATHER_DETAIL, $activityId, $batchNo, $playerId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc 重载收集活动玩家收集信息
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $data
     * @param $expireTime
     * @return void
     */
    public function reloadPlayerActivityGatherDetailInfo($activityId, $batchNo, $playerId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_GATHER_DETAIL, $activityId, $batchNo, $playerId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }
}
