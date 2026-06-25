<?php
class Model_Redis_ActivityMoment extends Model_Redis_Base{
    const TABLE_MOMENT = 'player_activity_moment';
    const TABLE_MOMENT_DATE = 'player_activity_moment_date';
    const TABLE_MOMENT_TIMES = 'player_activity_moment_times';
    const TABLE_MOMENT_TIMES_STAGE = 'player_activity_moment_times_stage';
    const TABLE_MOMENT_REWARD = 'player_activity_moment_reward';
    const KEY_MOMENT_RANK_LIST = 'activity_moment_rank_list';
    const KEY_MOMENT_CHOSE_ACTION_LIST = 'player_activity_moment_chose_action_list';
    
    /**
     * @param $playerId
     * @param $batchNo
     * @param $activityId
     * @param $fields
     * @return array|bool|int|string
     */
    public function getPlayerMomentInfo($playerId, $batchNo, $activityId, $fields) {
        $key = tt_create_rkey([self::TABLE_MOMENT, $playerId, $batchNo, $activityId]);
        $result = $this->redis->hMGet($key, $fields);
        if(isset($result['times']) && empty($result['times'])) {
            $result['times'] = 0;
        }
        return $result;
    }

    /**
     * @param $playerId
     * @param $batchNo
     * @param $activityId
     * @param $fields
     * @param $expireAtTime
     */
    public function setPlayerMomentInfo($playerId, $batchNo, $activityId, $fields, $expireAtTime) {
        $key = tt_create_rkey([self::TABLE_MOMENT, $playerId, $batchNo, $activityId]);
        $this->redis->hMSet($key, $fields);
        $this->redis->expireAt($key, $expireAtTime);
    }


    /**
     * @param $playerId
     * @param $batchNo
     * @param $activityId
     * @param $date
     * @param $fields
     * @return array|bool|int|string
     */
    public function getPlayerMomentDateInfo($playerId, $batchNo, $activityId, $date, $fields) {
        $key = tt_create_rkey([self::TABLE_MOMENT_DATE, $playerId, $batchNo, $activityId, $date]);
        $result = $this->redis->hMGet($key, $fields);
        if(isset($result['times']) && empty($result['times'])) {
            $result['times'] = 0;
        }
        return $result;
    }

    /**
     * @param $playerId
     * @param $batchNo
     * @param $activityId
     * @param $date
     * @param $fields
     * @param $expireAtTime
     */
    public function setPlayerMomentDateInfo($playerId, $batchNo, $activityId, $date, $fields, $expireAtTime) {
        $key = tt_create_rkey([self::TABLE_MOMENT_DATE, $playerId, $batchNo, $activityId, $date]);
        $this->redis->hMSet($key, $fields);
        $this->redis->expireAt($key, $expireAtTime);
    }

    /**
     * @param $playerId
     * @param $batchNo
     * @param $activityId
     * @param $times
     * @param $fields
     * @return array|bool|int|string
     */
    public function getPlayerMomentTimesInfo($playerId, $batchNo, $activityId, $times, $fields) {
        $key = tt_create_rkey([self::TABLE_MOMENT_TIMES, $playerId, $batchNo, $activityId, $times]);
        return $this->redis->hMGet($key, $fields);
    }

    /**
     * @param $playerId
     * @param $batchNo
     * @param $activityId
     * @param $times
     * @param $fields
     * @param $expireAtTime
     */
    public function setPlayerMomentTimesInfo($playerId, $batchNo, $activityId, $times, $fields, $expireAtTime) {
        $key = tt_create_rkey([self::TABLE_MOMENT_TIMES, $playerId, $batchNo, $activityId, $times]);
        $this->redis->hMSet($key, $fields);
        $this->redis->expireAt($key, $expireAtTime);
    }

    /**
     * @param $playerId
     * @param $batchNo
     * @param $activityId
     * @param $times
     * @param $stage
     * @param $fields
     * @return array|bool|int|string
     */
    public function getPlayerMomentTimesStageInfo($playerId, $batchNo, $activityId, $times, $stage, $fields) {
        $key = tt_create_rkey([self::TABLE_MOMENT_TIMES_STAGE, $playerId, $batchNo, $activityId, $times, $stage]);
        return $this->redis->hMGet($key, $fields);
    }

    /**
     * @param $playerId
     * @param $batchNo
     * @param $activityId
     * @param $times
     * @param $stage
     * @param $fields
     * @param $expireAtTime
     */
    public function setPlayerMomentTimesStateInfo($playerId, $batchNo, $activityId, $times, $stage, $fields, $expireAtTime) {
        $key = tt_create_rkey([self::TABLE_MOMENT_TIMES_STAGE, $playerId, $batchNo, $activityId, $times, $stage]);
        $this->redis->hMSet($key, $fields);
        $this->redis->expireAt($key, $expireAtTime);
    }

    /**
     * @param $playerId
     * @param $batchNo
     * @param $activityId
     * @return array|bool|string
     */
    public function getPlayerMomentChoseActionList($playerId, $batchNo, $activityId) {
        $key = tt_create_rkey([self::KEY_MOMENT_CHOSE_ACTION_LIST, $playerId, $batchNo, $activityId]);
        return $this->redis->get($key, true);
    }

    /**
     * @param $playerId
     * @param $batchNo
     * @param $activityId
     * @param $actionList
     * @param $expireAtTime
     */
    public function setPlayerMomentChoseActionList($playerId, $batchNo, $activityId, $actionList, $expireAtTime) {
        $key = tt_create_rkey([self::KEY_MOMENT_CHOSE_ACTION_LIST, $playerId, $batchNo, $activityId]);
        $this->redis->set($key, $actionList, true);
        $this->redis->expireAt($key, $expireAtTime);
    }

    /**
     * 增加排行榜积分
     * @param $serverId
     * @param $playerId
     * @param $batchNo
     * @param $activityId
     * @param $totalScore
     * @param $expireAtTime
     * @return bool
     */
    public function addMomentRankScore($serverId, $playerId, $batchNo, $activityId, $totalScore, $expireAtTime) {
        //增加排行榜数据
        $rankKey = tt_create_rkey([self::KEY_MOMENT_RANK_LIST, $serverId, $batchNo, $activityId]);
        $this->solidRedis->zAdd($rankKey, $totalScore + tt_rank_decimal(tt_time()), $playerId);
        if(mt_rand(1, 100) > 80) {
            $this->solidRedis->expireAt($rankKey, $expireAtTime);
        }
        return true;
    }

    /**
     * @param $serverId
     * @param $batchNo
     * @param $activityId
     * @return string
     */
    public function getRankKey($serverId, $batchNo, $activityId) {
        return tt_create_rkey([self::KEY_MOMENT_RANK_LIST, $serverId, $batchNo, $activityId]);
    }

    /**
     * @param $playerId
     * @param $batchNo
     * @param $activityId
     * @param $rewardId
     * @param $fields
     * @return array|bool|int|string
     */
    public function getPlayerMomentReward($playerId, $batchNo, $activityId, $rewardId, $fields) {
        $key = tt_create_rkey([self::TABLE_MOMENT_REWARD, $playerId, $batchNo, $activityId, $rewardId]);
        return $this->redis->hMGet($key, $fields);
    }

    /**
     * @param $playerId
     * @param $batchNo
     * @param $activityId
     * @param $rewardIds
     * @param $fields
     * @return array|false|null
     * @throws Exception
     */
    public function getPlayerMomentRewards($playerId, $batchNo, $activityId, $rewardIds, $fields) {
        $keys = [];
        foreach ($rewardIds as $rewardId) {
            $keys[] = tt_create_rkey([self::TABLE_MOMENT_REWARD, $playerId, $batchNo, $activityId, $rewardId]);
        }

        return $this->redis->pipeline($keys, 'hMGet', $fields);
    }

    /**
     * @param $playerId
     * @param $batchNo
     * @param $activityId
     * @param $rewardId
     * @param $data
     * @param $expireAtTime
     */
    public function setPlayerMomentReward($playerId, $batchNo, $activityId, $rewardId, $data, $expireAtTime) {
        $key = tt_create_rkey([self::TABLE_MOMENT_REWARD, $playerId, $batchNo, $activityId, $rewardId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireAtTime);
    }
}