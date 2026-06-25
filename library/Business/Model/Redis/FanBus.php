<?php
class Model_Redis_FanBus extends Model_Redis_Base {

    const PLAYER_FAN_BUS_KEY              = 'player_fan_bus';//玩家球迷巴士表
    const PLAYER_FAN_BUS_TASK_KEY         = 'player_fan_bus_task';//玩家球迷巴士任务表
    const FAN_BUS_PLAYER_SCORE_RANK_KEY   = 'fan_bus_player_score_rank';//玩家积分排行榜

    /**
     * @desc    获取玩家球迷巴士信息
     * @param   $playerId      int  玩家ID
     * @param   $batchNo       int  期次
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerFanBusInfo($playerId, $batchNo, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_FAN_BUS_KEY, $playerId, $batchNo));

        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家球迷巴士信息
     * @param   $playerId      int      玩家ID
     * @param   $batchNo       int      期次
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerFanBusInfo($playerId, $batchNo, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_FAN_BUS_KEY, $playerId, $batchNo));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    public function reloadPlayerFanBusInfo($playerId, $batchNo, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_FAN_BUS_KEY, $playerId, $batchNo));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    获取玩家球迷巴士任务信息
     * @param   $playerId      int  玩家ID
     * @param   $batchNo       int  期次
     * @param   $taskId        int  任务ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerFanBusTaskInfo($playerId, $batchNo, $taskId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_FAN_BUS_TASK_KEY, $playerId, $batchNo, $taskId));

        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家球迷巴士任务信息
     * @param   $playerId      int      玩家ID
     * @param   $batchNo       int      期次
     * @param   $taskId        int      任务ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerFanBusTaskInfo($playerId, $batchNo, $taskId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_FAN_BUS_TASK_KEY, $playerId, $batchNo, $taskId));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    public function reloadPlayerFanBusTaskInfo($playerId, $batchNo, $taskId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_FAN_BUS_TASK_KEY, $playerId, $batchNo, $taskId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 获取玩家积分排行榜key
     * @param $serverId
     * @param $batchNo
     * @return string
     */
    public function getRankKey($serverId, $batchNo){
        return tt_create_rkey(array(self::FAN_BUS_PLAYER_SCORE_RANK_KEY, $serverId, $batchNo));
    }

    /**
     * @desc 添加玩家积分排行榜
     * @param $serverId
     * @param $batchNo
     * @param $playerId
     * @param $score
     * @param $expireTime
     */
    public function addFanBusPlayerScoreRank($serverId, $batchNo, $playerId, $score, $expireTime = 0){
        $key = tt_create_rkey(array(self::FAN_BUS_PLAYER_SCORE_RANK_KEY, $serverId, $batchNo));
        $this->solidRedis->zAdd($key, $score, $playerId);
        if ($expireTime) {
            $this->solidRedis->expire($key, $expireTime);
        }
    }


    /**
     * @desc 获取指定玩家的排名
     * @param $serverId
     * @param $batchNo
     * @param $playerId
     * @return int
     */
    public function getFanBusPlayerRank($serverId, $batchNo, $playerId){
        $key = tt_create_rkey(array(self::FAN_BUS_PLAYER_SCORE_RANK_KEY, $serverId, $batchNo));
        return $this->solidRedis->zRevRank($key, $playerId);
    }
}
