<?php
class Model_Redis_ActivityAuspiciousStar extends Model_Redis_Base{

    //玩家吉星高照活动信息
    const PLAYER_ACTIVITY_AUSPICIOUS_STAR = "player_activity_auspicious_star";

    //吉星高照走马灯
    const ACTIVITY_AUSPICIOUS_STAR_NOTICE = "activity_auspicious_star_notice";


    /**
     * 获得玩家吉星高照活动信息
     * @param $id
     * @return int
     */
    public function getPlayerActivityAuspiciousStar($playerId, $activityId, $batchNo, $activityDetailId, $fields=[]) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_AUSPICIOUS_STAR , $playerId, $activityId, $batchNo, $activityDetailId));
        $result =  $this->getInfoByKey($key, $fields);
        return $result;
    }

    /**
     * 设置玩家吉星高照活动信息
     * @param $playerId
     * @param $activityId
     * @param array $fields
     * @param $playerExpireTime
     */
    public function setPlayerActivityAuspiciousStar($playerId, $activityId, $batchNo, $activityDetailId, $fields, $playerExpireTime){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_AUSPICIOUS_STAR , $playerId, $activityId, $batchNo, $activityDetailId));
        $this->redis->hMset($key, $fields);
        if($playerExpireTime > 0){
            $this->redis->expireAt($key, $playerExpireTime);
        }
    }

    /**
     * 走马灯++
     * @param $serverId
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $activityDetailId
     * @param $ratio
     * @param $rewardNum
     * @param int $expireTime
     */
    public function addAuspiciousStarNoticeList($serverId, $activityId, $batchNo, $playerId, $activityDetailId, $ratio, $rewardNum, $expireTime=0) {
        $key = tt_create_rkey(array(self::ACTIVITY_AUSPICIOUS_STAR_NOTICE, $serverId, $activityId, $batchNo));
        $saveStr =  tt_create_rkey(array($playerId, $activityDetailId, $ratio, $rewardNum));
        $this->redis->lPush($key, $saveStr);
        $this->redis->lTrim($key, 0, 9); // 保留10条
        if ($expireTime > 0 ){
            $this->redis->expireAt($key, $expireTime);
        }
    }

    /**
     * @desc 获得吉祥高照广播
     * @param $period
     * @return array
     * @throws Exception
     */
    public function getAuspiciousStarNoticeList($serverId, $activityId, $batchNo) {
        $key = tt_create_rkey(array(self::ACTIVITY_AUSPICIOUS_STAR_NOTICE, $serverId, $activityId, $batchNo));
        return $this->redis->lRange($key, 0, -1);
    }

}
