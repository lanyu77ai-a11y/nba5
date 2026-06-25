<?php
class Model_Redis_ActivityCrossResourceScore extends Model_Redis_Base {
    const TABLE_PLAYER_ACTIVITY_RESOURCE_SCORE = "player_activity_resource_score";

    //消耗资源积分排行榜
    const ACTIVITY_RESOURCE_SCORE_RANK = "activity_resource_score_rank";

    //跨服:消耗资源积分排行榜
    const CENETR_ACTIVITY_RESOURCE_SCORE_RANK = "center:activity_resource_score_rank";

    /**
     * center 榜仅允许 groupServerId 首段非 0（真正跨服）；0|serverId 为单服，不得写入 center。
     *
     * @param string $groupServerId
     * @return bool
     */
    private function _isCrossServerGroupId($groupServerId) {
        $parts = explode('|', (string) $groupServerId);
        return isset($parts[0]) && (int) $parts[0] !== 0;
    }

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

    /**
     * 移除跨服排行榜中的指定 member（用于清理历史三段式 key）
     */
    public function removeActivityResourceScoreRankMember($activityId, $groupServerId, $batchNo, $member) {
        if ($member === '' || $member === null) {
            return;
        }
        if (!$this->_isCrossServerGroupId($groupServerId)) {
            return;
        }
        $key = tt_create_rkey(array(self::CENETR_ACTIVITY_RESOURCE_SCORE_RANK, $activityId, $groupServerId, $batchNo));
        $this->crossRedis->zRem($key, $member);
    }

    //跨服 center:玩家积分++
    public function addActivityResourceScore($playerIdStr, $newScore, $activityId, $groupServerId, $batchNo, $activityExpireTime){
        if (!$this->_isCrossServerGroupId($groupServerId)) {
            return;
        }
        $parts = explode(':', $playerIdStr);
        if (count($parts) >= 3) {
            $playerIdStr = tt_create_rkey(array($parts[0], $parts[count($parts) - 1]));
        }
        $key = tt_create_rkey(array(self::CENETR_ACTIVITY_RESOURCE_SCORE_RANK, $activityId, $groupServerId, $batchNo));
        $this->crossRedis->zAdd($key, $newScore, $playerIdStr);
        if ($activityExpireTime > 0) {
            $this->crossRedis->expireAt($key, $activityExpireTime);
        }
    }

    // center 榜读取：含历史误写入的 0|serverId 单服 key，不在此按 group 拦截（写仍见 _isCrossServerGroupId）
    public function getActivityResourceScoreList($activityId, $groupServerId, $batchNo, $start = 0, $end = -1, $withscores = false){
        $key = tt_create_rkey(array(self::CENETR_ACTIVITY_RESOURCE_SCORE_RANK, $activityId, $groupServerId, $batchNo));
        return $this->crossRedis->zRevRange($key, $start, $end, $withscores);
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
