<?php
class Model_Redis_ActivityNewHand extends Model_Redis_Base {

    const PLAYER_ACTIVITY_NEW_HAND_KEY = 'player_activity_new_hand';//玩家新手活跃度表
    const PLAYER_ACTIVITY_NEW_HAND_TASK_KEY = 'player_activity_new_hand_task';//玩家新手活跃度任务表
    const PLAYER_ACTIVITY_NEW_HAND_DAY_SIGN_KEY = 'player_activity_new_hand_day_sign';//玩家新手每日签到表

    /**
     * @desc    获取玩家新手活跃度信息
     * @param   $playerId      int  玩家ID
     * @param   $activityId    int  活动ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerActivityNewHandInfo($playerId, $activityId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_NEW_HAND_KEY, $playerId, $activityId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc 计数玩家新手活跃度信息
     * @param   $playerId      int      玩家ID
     * @param   $activityId    int      活动ID
     * @param $hashKeys
     * @param $ttl
     */
    public function hIncrByPlayerActivityNewHandInfo($playerId, $activityId, $hashKeys, $ttl) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_NEW_HAND_KEY, $playerId, $activityId));

        foreach ($hashKeys as $k => $v) {
            $this->redis->hIncrBy($key, $k, $v);
        }

        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    设置玩家新手活跃度信息
     * @param   $playerId      int      玩家ID
     * @param   $activityId    int      活动ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerActivityNewHandInfo($playerId, $activityId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_NEW_HAND_KEY, $playerId, $activityId));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    获取玩家活动新手活跃度任务信息
     * @param   $playerId      int  玩家ID
     * @param   $taskId        int  任务ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerActivityNewHandTaskInfo($playerId, $taskId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_NEW_HAND_TASK_KEY, $playerId, $taskId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家活动新手活跃度任务信息
     * @param   $playerId      int      玩家ID
     * @param   $taskId        int      任务ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerActivityNewHandTaskInfo($playerId, $taskId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_NEW_HAND_TASK_KEY, $playerId, $taskId));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    获取玩家新手活动每日签到信息
     * @param   $playerId      int  玩家ID
     * @param   $daySignId     int  任务ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerActivityNewHandDaySignInfo($playerId, $daySignId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_NEW_HAND_DAY_SIGN_KEY, $playerId, $daySignId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家新手活动每日签到信息
     * @param   $playerId      int      玩家ID
     * @param   $daySignId     int      任务ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerActivityNewHandDaySignInfo($playerId, $daySignId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_NEW_HAND_DAY_SIGN_KEY, $playerId, $daySignId));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }
}
