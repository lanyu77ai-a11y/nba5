<?php
class Model_Redis_ActivityUnionTrain extends Model_Redis_Base {
    const PLAYER_ACTIVITY_UNION_TRAIN_KEY       = 'player_activity_union_train';//玩家联合特训表
    const ACTIVITY_UNION_TRAIN_SCORE_RANK_KEY   = "activity_union_train_score_rank";//排行榜


    /**
     * @desc 获取玩家联合特训信息
     * @param $playerId     int 玩家id
     * @param $activityId   int 活动ID
     * @param $period
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerActivityUnionTrainInfo($playerId, $activityId, $period, $fields = array()) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_UNION_TRAIN_KEY, $playerId, $activityId, $period));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        if(isset($result['progress_list'])){
            $result['progress_list'] = !empty($result['progress_list'])?json_decode($result['progress_list'], true):array();
        }

        return $result;
    }

    /**
     * @desc 设置玩家联合特训信息
     * @param $playerId     int 玩家id
     * @param $activityId   int 活动ID
     * @param $period
     * @param array $data
     * @param $expireTime
     */
    public function setPlayerActivityUnionTrainInfo($playerId, $activityId, $period, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_UNION_TRAIN_KEY, $playerId, $activityId, $period));
        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc 重载玩家联合特训信息
     * @param $playerId     int 玩家id
     * @param $activityId   int 活动ID
     * @param $period
     * @param array $data
     * @param $expireTime
     */
    public function reloadPlayerActivityUnionTrainInfo($playerId, $activityId, $period, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_UNION_TRAIN_KEY, $playerId, $activityId, $period));
        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc 计数玩家联合特训信息
     * @param   $playerId      int      玩家ID
     * @param   $activityId    int      活动ID
     * @param   $period        int      批次
     * @param   $hashKeys
     * @param   $ttl           int      有效期
     */
    public function hIncrByPlayerActivityUnionTrainInfo($playerId, $activityId, $period, $hashKeys, $ttl) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_UNION_TRAIN_KEY, $playerId, $activityId, $period));

        foreach ($hashKeys as $k => $v) {
            $this->redis->hIncrBy($key, $k, $v);
        }

        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 添加排行榜
     * @param $serverId
     * @param $activityId
     * @param $period
     * @param $playerId
     * @param $addScore
     * @param $activityExpireTime
     * @return void
     */
    public function addActivityUnionTrainScore($serverId, $activityId, $period, $playerId, $addScore, $activityExpireTime){
        $key = tt_create_rkey(array(self::ACTIVITY_UNION_TRAIN_SCORE_RANK_KEY, $serverId, $activityId, $period));
        $this->redis->zAdd($key, $addScore, $playerId);
        if($activityExpireTime > 0){
            $this->redis->expireAt($key, $activityExpireTime);
        }
    }

    //获取积分排序列表
    public function getActivityUnionTrainScoreList($serverId, $activityId, $period,  $start = 0, $end = -1, $withscores = false){
        $key = tt_create_rkey(array(self::ACTIVITY_UNION_TRAIN_SCORE_RANK_KEY, $serverId, $activityId, $period));
        return $this->redis->zRevRange($key, $start, $end, $withscores);
    }

    /**
     * @desc 结算联合特训活动
     * @param $activityId
     * @param $serverId
     * @return void
     */
    public function triggerFinishActivityUnionTrain($activityId, $serverId){
        $data = array(
            'activity_id' => $activityId,
            'server_id'   => $serverId,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $activityId, 'finishActivityUnionTrain', $data);
    }

    /**
     * @desc 回收联合特训活动道具
     * @param $activityId
     * @param $serverId
     * @return void
     */
    public function triggerRecycleActivityUnionTrainItem($activityId, $serverId){
        $data = array(
            'activity_id' => $activityId,
            'server_id'   => $serverId,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $activityId, 'recycleActivityUnionTrainItem', $data);
    }
}
