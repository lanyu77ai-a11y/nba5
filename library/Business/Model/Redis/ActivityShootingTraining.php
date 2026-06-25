<?php
class Model_Redis_ActivityShootingTraining extends Model_Redis_Base {

    /**
     * 玩家单期种植信息
     */
    const PLAYER_ACTIVITY_SHOOTING_TRAINING = 'player_activity_shooting_training';

    /**
     * 玩家单期单日灌溉次数信息
     */
    const PLAYER_DAY_SHOOTING_TRAINING_TIMES = 'player_activity_shooting_training_daily';

    /**
     * 单期种植次数排行榜
     */
    const PLAYER_SHOOTING_TRAINING_RANK_LIST = 'activity_shooting_training_pump_rank';

    /**
     * 获取兑换奖励次数
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @return array|bool|int|string
     */
    public function getPlayerActivityPlantInfo($activityId, $batchNo, $playerId) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_SHOOTING_TRAINING, $activityId, $batchNo, $playerId));
        return $this->redis->hGetAll($key);
    }

    /**
     * 添加玩家植树详情
     * @param $activityId
     * @param $batchNo
     * @param $data
     * @param $playerId
     * @param $expireTime
     */
    public function setPlayerShootingTrainingDetail($activityId, $batchNo, $data, $playerId, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_SHOOTING_TRAINING, $activityId, $batchNo, $playerId));
        if(isset($data['level_list'])){
            $data['level_list'] = json_encode($data['level_list']);
        }
        if(isset($data['level_reward'])){
            $data['level_reward'] = json_encode($data['level_reward']);
        }

        foreach (['sign_times', 'used_score', 'score', 'activity_score'] as $field) {
            if(isset($data[$field])) {
                $this->redis->hIncrBy($key, $field, $data[$field]);
                unset($data[$field]);
            }
        }
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 重载
     * @param $activityId
     * @param $batchNo
     * @param $data
     * @param $playerId
     * @param $expireTime
     */
    public function reloadPlayerShootingTrainingDetail($activityId, $batchNo, $data, $playerId, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_SHOOTING_TRAINING, $activityId, $batchNo, $playerId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 获取玩家每日灌溉信息
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $today
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerDayShootingTrainingInfo($activityId, $batchNo, $playerId, $today, $fields = array()) {
        $key = tt_create_rkey(array(self::PLAYER_DAY_SHOOTING_TRAINING_TIMES, $activityId, $batchNo, $playerId, $today));
        if(!empty($fields)) {
            return $this->redis->hMGet($key, $fields);
        } else {
            return $this->redis->hGetAll($key);
        }
    }

    /**
     * 玩家每日灌溉信息
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $today
     * @param $data
     * @param $expireTime
     */
    public function setPlayerDayShootingTrainingInfo($activityId, $batchNo, $playerId, $today, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_DAY_SHOOTING_TRAINING_TIMES, $activityId, $batchNo, $playerId, $today));
        foreach (['pump_times'] as $field) {
            if(!empty($data[$field])) {
                $this->redis->hIncrBy($key, $field, $data[$field]);
                unset($data[$field]);
            }
        }
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 重载
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $today
     * @param $data
     * @param $expireTime
     */
    public function reloadPlayerDayShootingTrainingInfo($activityId, $batchNo, $playerId, $today, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_DAY_SHOOTING_TRAINING_TIMES, $activityId, $batchNo, $playerId, $today));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 浇灌次数榜单 时间戳排序
     * @param $activityId
     * @param $batchNo
     * @param $serverId
     * @param $playerId
     * @param $score
     * @param $expireTime
     */
    public function addPlayerShootingTrainingRank($activityId, $batchNo, $serverId, $playerId, $score, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_SHOOTING_TRAINING_RANK_LIST, $activityId, $batchNo, $serverId));
        $this->solidRedis->zAdd($key, $score, $playerId);
        $this->solidRedis->expire($key, $expireTime);
    }

    /**
     * @param $serverId
     * @param $activityId
     * @param $batchNo
     * @return string
     */
    public function getRankKey($activityId, $batchNo, $serverId) {
        return tt_create_rkey(array(self::PLAYER_SHOOTING_TRAINING_RANK_LIST, $activityId, $batchNo, $serverId));
    }

}
