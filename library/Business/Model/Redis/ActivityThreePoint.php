<?php
class Model_Redis_ActivityThreePoint extends Model_Redis_Base {
    const PLAYER_ACTIVITY_THREE_POINT = "player_activity_three_point";

    const PLAYER_ACTIVITY_THREE_POINT_SCORE_REWARD = "player_activity_three_point_score_reward";

    /**
     * 九宫格奖励信息
     * @param $playerId
     * @param $activityId
     * @param array $fields
     * @param $playerExpireTime
     */
    public function setPlayerThreePointReward($activityId, $batchNo, $data, $playerId, $playerExpireTime){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_THREE_POINT, $activityId, $batchNo, $playerId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    public function getPlayerThreePointReward($activityId, $batchNo, $playerId, $fields){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_THREE_POINT, $activityId, $batchNo, $playerId));
        $result = $this->redis->hMGet($key, $fields);
        if(!empty($result)) {
            foreach ($fields as $field) {
                if(!empty($result[$field])) {
                    $result[$field] = json_decode($result[$field], true);
                }
            }
        }

        return $result;
    }

    public function getPlayerThreePointScoreReward($activityId, $batchNo, $playerId, $pointsRewardId) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_THREE_POINT_SCORE_REWARD, $activityId, $batchNo, $playerId, $pointsRewardId));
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
    public function setPlayerThreePointScoreReward($activityId, $batchNo, $playerId, $pointsRewardId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_THREE_POINT_SCORE_REWARD, $activityId, $batchNo, $playerId, $pointsRewardId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }
}
