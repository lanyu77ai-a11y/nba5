<?php
//球员集结活动
class Model_Redis_ActivityChequer extends Model_Redis_Base{
    const TABLE_PLAYER_ACTIVITY_CHEQUER = "player_activity_chequer";
    const TABLE_PLAYER_ACTIVITY_CHEQUER_ROUND = "player_activity_chequer_round";
    //集结积分排行榜
    const ACTIVITY_CHEQUER_SCORE_RANK = "activity_chequer_score_rank";

    /**
     * 获得玩家球员集结活动信息
     * @param $id
     * @return int
     */
    public function getPlayerActivityChequer($playerId, $activityId, $fields=[]) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_ACTIVITY_CHEQUER , $playerId, $activityId));
        $result =  $this->getInfoByKey($key, $fields);
        if(isset($result['progress_list'])){
            $result['progress_list'] = !empty($result['progress_list'])?json_decode($result['progress_list'], true):array();
        }
        return $result;
    }

    /**
     * 设置玩家球员集结活动信息
     * @param $playerId
     * @param $activityId
     * @param array $fields
     * @param $playerExpireTime
     */
    public function setPlayerActivityChequer($playerId, $activityId, $fields, $playerExpireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_ACTIVITY_CHEQUER , $playerId, $activityId));
        $this->redis->hMset($key, $fields);
        if($playerExpireTime > 0){
            $this->redis->expireAt($key, $playerExpireTime);
        }
    }

    //集结积分/次数++
    public function hincrPlayerActivityChequerScore($playerId, $activityId, $addScore, $field){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_ACTIVITY_CHEQUER , $playerId, $activityId));
        $this->redis->hIncrBy($key, $field, $addScore);
    }

    /**
     * 获取玩家球员集结活动单轮信息
     */
    public function getPlayerActivityChequerRound($playerId, $activityId, $round, $fields=[]) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_ACTIVITY_CHEQUER_ROUND , $playerId, $activityId, $round));
        $result =  $this->getInfoByKey($key, $fields);
        if(isset($result['show_list'])){
            $result['show_list'] = !empty($result['show_list'])?json_decode($result['show_list'], true):array();
        }
        return $result;
    }

    /**
     * 设置玩家球员集结活动单轮信息
     */
    public function setPlayerActivityChequerRound($playerId, $activityId, $round,  $fields, $playerExpireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_ACTIVITY_CHEQUER_ROUND , $playerId, $activityId, $round));
        $this->redis->hMset($key, $fields);
        if($playerExpireTime > 0){
            $this->redis->expireAt($key, $playerExpireTime);
        }
    }

    //玩家积分++
    public function addActivityChequerScore($playerId, $addScore, $activityId, $serverId, $activityExpireTime){
        $key = tt_create_rkey(array(self::ACTIVITY_CHEQUER_SCORE_RANK, $activityId,$serverId));
        $this->redis->zAdd($key, $addScore, $playerId);
        if($activityExpireTime > 0){
            $this->redis->expireAt($key, $activityExpireTime);
        }
    }

    //获取积分排序列表
    public function getActivityChequerScoreList($activityId, $serverId,  $start = 0, $end = -1, $withscores = false){
        $key = tt_create_rkey(array(self::ACTIVITY_CHEQUER_SCORE_RANK, $activityId, $serverId));
        return $this->redis->zRevRange($key, $start, $end, $withscores);
    }

    /**
     * 结算球员集结活动
     * @param int $playerId
     */
    public function triggerFinishActivityChequer($activityId, $serverId){
        $data = array(
            'activity_id' => $activityId,
            'server_id' => $serverId,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $activityId, 'finishActivityChequer', $data);
    }
}
