<?php
class Model_Redis_ActivityResourceScore extends Model_Redis_Base {
    const TABLE_PLAYER_ACTIVITY_RESOURCE_SCORE = "player_activity_resource_score";

    //消耗资源积分排行榜
    const ACTIVITY_RESOURCE_SCORE_RANK = "activity_resource_score_rank";

    //跨服:消耗资源积分排行榜
    const CENETR_ACTIVITY_RESOURCE_SCORE_RANK = "center:activity_resource_score_rank";

    /**
     * 获得玩家消耗资源积分活动信息
     * @param $id
     * @return int
     */
    public function getPlayerActivityResScore($playerId, $activityId, $batchNo, $fields=[]) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_ACTIVITY_RESOURCE_SCORE , $playerId, $activityId, $batchNo));
        $result =  $this->getInfoByKey($key, $fields);
        if(isset($result['amount_list'])){
            $result['amount_list'] = !empty($result['amount_list'])?json_decode($result['amount_list'], true):array();
        }
        if(isset($result['achievement_reward'])){
            $result['achievement_reward'] = !empty($result['achievement_reward'])?json_decode($result['achievement_reward'], true):array();
        }
        if(isset($result['server_reward'])){
            $result['server_reward'] = !empty($result['server_reward'])?json_decode($result['server_reward'], true):array();
        }
        return $result;
    }

    /**
     * 设置玩家消耗资源积分活动信息
     * @param $playerId
     * @param $activityId
     * @param array $fields
     * @param $playerExpireTime
     */
    public function setPlayerActivityResScore($playerId, $activityId, $batchNo, $fields, $playerExpireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_ACTIVITY_RESOURCE_SCORE , $playerId, $activityId, $batchNo));
        $this->redis->hMset($key, $fields);
        if($playerExpireTime > 0){
            $this->redis->expireAt($key, $playerExpireTime);
        }
    }

    //积分++
    public function hincrPlayerActivityResScore($playerId, $activityId, $batchNo, $addScore){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_ACTIVITY_RESOURCE_SCORE , $playerId, $activityId,$batchNo));
        $this->redis->hIncrBy($key, "score", $addScore);
    }

    //单服:玩家积分++
    public function addActivityResourceScore($playerIdStr, $newScore, $activityId, $groupServerId, $batchNo, $activityExpireTime){
        $key = tt_create_rkey(array(self::ACTIVITY_RESOURCE_SCORE_RANK, $activityId, $groupServerId, $batchNo));
        $this->redis->zAdd($key, $newScore, $playerIdStr);
        if ($activityExpireTime > 0) {
            $this->redis->expireAt($key, $activityExpireTime);
        }
    }

    //单服:获取积分排序列表
    public function getActivityResourceScoreList($activityId, $groupServerId, $batchNo, $start = 0, $end = -1, $withscores = false){
        $key = tt_create_rkey(array(self::ACTIVITY_RESOURCE_SCORE_RANK, $activityId, $groupServerId, $batchNo));
        return $this->redis->zRevRange($key, $start, $end, $withscores);
    }

    /**
     * 结算活动
     * @param int $playerId
     */
    public function triggerFinishActivityResScore($activityId, $serverId){
        $data = array(
            'activity_id' => $activityId,
            'server_id' => $serverId,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $activityId, 'finishActivityResScore', $data);
    }

    /**
     * 玩家消耗进度++
     * @param int $playerId
     */
    public function triggerAddActivityResourceScore($playerId, $activityDetailId, $num ,$time){
        $data = array(
            'player_id'=>$playerId,
            'activity_detail_id' => $activityDetailId,
            'num' =>$num,
            'time' => $time,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'addActivityResourceScore', $data);
    }
}
