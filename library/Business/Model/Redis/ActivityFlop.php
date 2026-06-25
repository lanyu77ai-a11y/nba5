<?php
//翻牌子活动
class Model_Redis_ActivityFlop extends Model_Redis_Base{
    //玩家翻牌子活动信息（reloaded）
    const PLAYER_ACTIVITY_FLOP = 'player_activity_flop';

    //玩家参与翻牌子次数排行榜(solid redis 不用reload 不用合服)
    const ACTIVITY_FLOP_JOIN_RANK = 'activity_flop_join_rank';

    //获取玩家翻牌子详情
    public function getPlayerFlopInfo($playerId, $activityId, $batchNo, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_FLOP, $playerId, $activityId, $batchNo));
        $result =  $this->getInfoByKey($key, $fields);
        return $result;
    }

    //获取玩家翻牌子详情
    public function setPlayerFlopInfo($playerId, $activityId, $batchNo, $fields, $playerExpireTime){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_FLOP, $playerId, $activityId, $batchNo));
        $this->redis->hMset($key, $fields);
        if($playerExpireTime > 0){
            $this->redis->expireAt($key, $playerExpireTime);
        }
    }

    //翻牌子玩家参与排行榜数据++
    public function addPlayerActivityFlopScore($serverId, $activityId, $batchNo, $playerId,  $newScore, $activityExpireTime){
        $key = tt_create_rkey(array(self::ACTIVITY_FLOP_JOIN_RANK, $serverId, $activityId , $batchNo));
        $this->solidRedis->zAdd($key, $newScore, $playerId);
        if($activityExpireTime > 0){
            $this->solidRedis->expireAt($key, $activityExpireTime);
        }
    }

    //获取积分排序列表
    public function getActivityFlopScoreList($serverId, $activityId, $batchNo, $start = 0, $end = -1, $withscores = false){
        $key = tt_create_rkey(array(self::ACTIVITY_FLOP_JOIN_RANK, $serverId, $activityId , $batchNo));
        return $this->solidRedis->zRevRange($key, $start, $end, $withscores);
    }

    /**
     * 结算翻牌子活动
     * @param int $playerId
     */
    public function triggerFinishActivityFlop($activityId, $serverId){
        $data = array(
            'activity_id' => $activityId,
            'server_id' => $serverId,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $activityId, 'finishActivityFlop', $data);
    }



}
