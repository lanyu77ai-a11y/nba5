<?php
class Model_Redis_ActivityBigThree extends Model_Redis_Base {
    //当前玩家信息
    const PLAYER_ACTIVITY_BIG_THREE = "player_activity_big_three";
    //积分奖励领取记录
    const PLAYER_ACTIVITY_BIG_THREE_POINTS_REWARD = "player_activity_big_three_points_reward";
    //排行榜
    const PLAYER_ACTIVITY_BIG_THREE_RANK = "player_activity_big_three_rank";
    const PLAYER_ACTIVITY_BIG_THREE_TOTAL_RANK = "player_activity_big_three_total_rank";
    //排行榜玩家
    const ACTIVITY_BIG_THREE_PLAYER_INFO = "player_activity_big_three_info";
    //总榜积分
    const ACTIVITY_BIG_THREE_TOTAL_SCORE = "player_activity_big_three_total_score";
    const ACTIVITY_BIG_THREE_TOTAL_INFO = "player_activity_big_three_total_info";

    /**
     * 玩家3V3活动信息
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param array $filed
     * @return array|bool|int|string
     */
    public function getPlayerBigThree($activityId, $batchNo, $playerId, $filed = array()) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_BIG_THREE, $activityId, $batchNo, $playerId));
        if(!empty($filed)) {
            return $this->redis->hMGet($key, $filed);
        } else {
            return $this->redis->hGetAll($key);
        }
    }

    /**
     * 玩家3V3活动信息
     * @param $activityId
     * @param $batchNo
     * @param $updateData
     * @param $playerId
     * @param $expireTime
     * @return void
     */
    public function setPlayerBigThree($activityId, $batchNo, $playerId, $updateData, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_BIG_THREE, $activityId, $batchNo, $playerId));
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
    public function getPlayerBigThreePointsReward($activityId, $batchNo, $playerId, $pointsRewardId) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_BIG_THREE_POINTS_REWARD, $activityId, $batchNo, $playerId, $pointsRewardId));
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
    public function setPlayerBigThreePointsReward($activityId, $batchNo, $playerId, $pointsRewardId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_BIG_THREE_POINTS_REWARD, $activityId, $batchNo, $playerId, $pointsRewardId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 圈数榜单
     * @param $activityId
     * @param $batchNo
     * @param $serverGroupStr
     * @param $bigServerId
     * @param $playerId
     * @param $score
     * @param $expireTime
     * @return void
     */
    public function addPlayerBigThreeRank($activityId, $batchNo, $serverGroupStr, $bigServerId, $playerId, $score, $expireTime) {
        $member = implode(':', [$bigServerId, $playerId]);
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_BIG_THREE_RANK, $activityId, $batchNo, $serverGroupStr));
        $this->crossRedis->zAdd($key, $score, $member);
        $this->crossRedis->expire($key, $expireTime);
    }

    public function getBigThreeRankFirstScore($activityId, $batchNo, $serverGroupStr) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_BIG_THREE_RANK, $activityId, $batchNo, $serverGroupStr));
        $list = $this->crossRedis->zRevRange($key, 0, 0, true);
        if ($list) {
            return current($list);
        }
        return 0;
    }

    public function incrPlayerBigThreeTotalRank($totalRankBatchNo, $serverGroupStr, $bigServerId, $playerId, $addScore, $expireTime) {
        $member = implode(':', [$bigServerId, $playerId]);
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_BIG_THREE_TOTAL_RANK, $totalRankBatchNo, $serverGroupStr));
        $this->crossRedis->zIncrBy($key, $addScore, $member);
        $this->crossRedis->expire($key, $expireTime);
    }

    /**
     * 榜单key
     * @param $activityId
     * @param $batchNo
     * @param $serverGroupStr
     * @return string
     */
    public function getRankKey($activityId, $batchNo, $serverGroupStr) {
        return tt_create_rkey(array(self::PLAYER_ACTIVITY_BIG_THREE_RANK, $activityId, $batchNo, $serverGroupStr));
    }

    /**
     * @param $totalRankBatchNo
     * @param $serverGroupStr
     * @return string
     */
    public function getTotalRankKey($totalRankBatchNo, $serverGroupStr) {
        return tt_create_rkey(array(self::PLAYER_ACTIVITY_BIG_THREE_TOTAL_RANK, $totalRankBatchNo, $serverGroupStr));
    }

    public function getPlayerBigThreeRankList($key, $start, $end) {
        return $this->crossRedis->zRevRange($key, $start, $end, true);
    }

    public function getPlayerBigThreeLastRankList($key, $score) {
        return $this->crossRedis->zRevRangeByScore($key, $score, $score, true);
    }

    public function incrPlayerBigThreeTotalScore($totalRankBatchNo, $serverGroupStr, $bigServerId, $playerId, $teamId, $addScore, $expireTime) {
        $key = tt_create_rkey([self::ACTIVITY_BIG_THREE_TOTAL_SCORE, $totalRankBatchNo, $serverGroupStr, $bigServerId, $playerId]);
        $this->crossRedis->hIncrBy($key, $teamId, $addScore);
        $this->crossRedis->expire($key, $expireTime);
    }

    public function getPlayerBigThreeTotalScores($totalRankBatchNo, $serverGroupStr, $playerStrs) {
        $keys = [];
        foreach ($playerStrs as $playerStr) {
            $keys[] = tt_create_rkey([self::ACTIVITY_BIG_THREE_TOTAL_SCORE, $totalRankBatchNo, $serverGroupStr, $playerStr]);
        }
        return $this->crossRedis->pipeline($keys, 'hGetAll');
    }

    public function incrPlayerBigThreeTotalTimes($totalRankBatchNo, $serverGroupStr, $bigServerId, $playerId, $teamId, $addScore, $expireTime) {
        $key = tt_create_rkey([self::ACTIVITY_BIG_THREE_TOTAL_INFO, $totalRankBatchNo, $serverGroupStr, $bigServerId, $playerId]);
        $this->crossRedis->hIncrBy($key, 'times_'.$teamId, $addScore);
        $this->crossRedis->hIncrBy($key, 'times', $addScore);
        $this->crossRedis->expire($key, $expireTime);
    }

    public function setPlayerBigThreeTotalInfo($totalRankBatchNo, $serverGroupStr, $bigServerId, $playerId, $data, $expireTime) {
        $key = tt_create_rkey([self::ACTIVITY_BIG_THREE_TOTAL_INFO, $totalRankBatchNo, $serverGroupStr, $bigServerId, $playerId]);
        $this->crossRedis->hMSet($key, $data);
        $this->crossRedis->expire($key, $expireTime);
    }

    public function getPlayerBigThreeTotalInfos($totalRankBatchNo, $serverGroupStr, $playerStrs, $fields) {
        $keys = [];
        foreach ($playerStrs as $playerStr) {
            $keys[] = tt_create_rkey([self::ACTIVITY_BIG_THREE_TOTAL_INFO, $totalRankBatchNo, $serverGroupStr, $playerStr]);
        }

        return $this->crossRedis->pipeline($keys, 'hMGet', $fields);
    }

    public function getPlayerBigThreeTotalInfo($totalRankBatchNo, $serverGroupStr, $playerStr, $fields) {
        $key = tt_create_rkey([self::ACTIVITY_BIG_THREE_TOTAL_INFO, $totalRankBatchNo, $serverGroupStr, $playerStr]);
        return $this->crossRedis->hMGet($key, $fields);
    }

    public function setPlayerBigThreeInfo($totalRankBatchNo, $serverGroupStr, $bigServerId, $playerId, $playerInfo, $expireTime) {
        $key = tt_create_rkey([self::ACTIVITY_BIG_THREE_PLAYER_INFO, $totalRankBatchNo, $serverGroupStr, $bigServerId, $playerId]);
        $this->crossRedis->set($key, $playerInfo, true);
        $this->crossRedis->expire($key, $expireTime);
    }

    public function getPlayerBigThreeInfos($totalRankBatchNo, $serverGroupStr, $playerStrs) {
        $keys = [];
        foreach ($playerStrs as $playerStr) {
            $keys[] = tt_create_rkey(array(self::ACTIVITY_BIG_THREE_PLAYER_INFO, $totalRankBatchNo, $serverGroupStr, $playerStr));
        }
        $list = array();
        $res = $this->crossRedis->pipeline($keys, 'get');
        if (!empty($res)){
            foreach ($res as $row){
                $list[] = json_decode($row, true);
            }
        }
        return $list;
    }

    /**
     * @param $key
     * @param $start
     * @param $end
     * @param $withScores
     * @return array|null
     */
    public function zRevRange($key, $start, $end, $withScores = true) {
        return $this->crossRedis->zRevRange($key, $start, $end, $withScores);
    }

    /**
     * @param $key
     * @param $playerId
     * @return float
     */
    public function zScore($key, $playerId) {
        return $this->crossRedis->zScore($key, $playerId);
    }
}
