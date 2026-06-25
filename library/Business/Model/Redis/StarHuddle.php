<?php
class Model_Redis_StarHuddle extends Model_Redis_Base {


    const PLAYER_STAR_HUDDLE_KEY              = 'player_star_huddle';//玩家球星抱团表
    const PLAYER_STAR_HUDDLE_TASK_KEY         = 'player_star_huddle_task';//玩家球星抱团任务表
    const PLAYER_STAR_HUDDLE_SCORE_REWARD_KEY = 'player_star_huddle_score_reward';//玩家球星抱团积分奖励表
    const STAR_HUDDLE_PLAYER_SCORE_RANK_KEY   = 'star_huddle_player_score_rank';//玩家积分排行榜

    /**
     * @desc    获取玩家球星抱团信息
     * @param   $playerId      int  玩家ID
     * @param   $batchNo       int  期次
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerStarHuddleInfo($playerId, $batchNo, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_STAR_HUDDLE_KEY, $playerId, $batchNo));

        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家球星抱团信息
     * @param   $playerId      int      玩家ID
     * @param   $batchNo       int      期次
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerStarHuddleInfo($playerId, $batchNo, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_STAR_HUDDLE_KEY, $playerId, $batchNo));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    public function reloadPlayerStarHuddleInfo($playerId, $batchNo, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_STAR_HUDDLE_KEY, $playerId, $batchNo));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    获取玩家球星抱团任务信息
     * @param   $playerId      int  玩家ID
     * @param   $batchNo       int  期次
     * @param   $taskId        int  任务ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerStarHuddleTaskInfo($playerId, $batchNo, $taskId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_STAR_HUDDLE_TASK_KEY, $playerId, $batchNo, $taskId));

        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家球星抱团任务信息
     * @param   $playerId      int      玩家ID
     * @param   $batchNo       int      期次
     * @param   $taskId        int      任务ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerStarHuddleTaskInfo($playerId, $batchNo, $taskId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_STAR_HUDDLE_TASK_KEY, $playerId, $batchNo, $taskId));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    public function reloadPlayerStarHuddleTaskInfo($playerId, $batchNo, $taskId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_STAR_HUDDLE_TASK_KEY, $playerId, $batchNo, $taskId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    获取玩家球星抱团积分领奖信息
     * @param   $playerId       int  玩家ID
     * @param   $batchNo        int  期次
     * @param   $openNo         int  开启编号
     * @param   $scoreRewardId  int  积分奖励ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerStarHuddleScoreRewardInfo($playerId, $batchNo, $openNo, $scoreRewardId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_STAR_HUDDLE_SCORE_REWARD_KEY, $playerId, $batchNo, $openNo, $scoreRewardId));

        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家球星抱团积分领奖信息
     * @param   $playerId      int      玩家ID
     * @param   $batchNo       int      期次
     * @param   $openNo        int      开启编号
     * @param   $scoreRewardId int      积分奖励ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerStarHuddleScoreRewardInfo($playerId, $batchNo, $openNo, $scoreRewardId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_STAR_HUDDLE_SCORE_REWARD_KEY, $playerId, $batchNo, $openNo, $scoreRewardId));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    public function reloadPlayerStarHuddleScoreRewardInfo($playerId, $batchNo, $openNo, $scoreRewardId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_STAR_HUDDLE_SCORE_REWARD_KEY, $playerId, $batchNo, $openNo, $scoreRewardId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 删除玩家球星抱团积分领奖信息
     * @param $playerId
     * @param $batchNo
     * @param $openNo
     * @param $scoreRewardId
     */
    public function delPlayerStarHuddleScoreRewardInfo($playerId, $batchNo, $openNo, $scoreRewardId){
        $key = tt_create_rkey(array(self::PLAYER_STAR_HUDDLE_SCORE_REWARD_KEY, $playerId, $batchNo, $openNo, $scoreRewardId));
        $this->redis->delete($key);
    }

    /**
     * @desc 获取玩家积分排行榜key
     * @param $serverId
     * @param $batchNo
     * @return string
     */
    public function getRankKey($serverId, $batchNo){
        return tt_create_rkey(array(self::STAR_HUDDLE_PLAYER_SCORE_RANK_KEY, $serverId, $batchNo));
    }

    /**
     * @desc 添加玩家积分排行榜
     * @param $serverId
     * @param $batchNo
     * @param $playerId
     * @param $score
     * @param $expireTime
     */
    public function addStarHuddlePlayerScoreRank($serverId, $batchNo, $playerId, $score, $expireTime = 0){
        $key = tt_create_rkey(array(self::STAR_HUDDLE_PLAYER_SCORE_RANK_KEY, $serverId, $batchNo));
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
    public function getStarHuddlePlayerRank($serverId, $batchNo, $playerId){
        $key = tt_create_rkey(array(self::STAR_HUDDLE_PLAYER_SCORE_RANK_KEY, $serverId, $batchNo));
        return $this->solidRedis->zRevRank($key, $playerId);
    }
}
