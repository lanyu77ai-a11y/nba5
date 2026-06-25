<?php
class Model_Redis_Achievement extends Model_Redis_Base {

    const PLAYER_ACHIEVEMENT_LEVEL_KEY          = 'player_achievement_level';//玩家成就类型等级表
    const PLAYER_ACHIEVEMENT_SUBTYPE_KEY        = 'player_achievement_subtype';//玩家成就子类型表
    const PLAYER_ACHIEVEMENT_SUBTYPE_UNIQUE_KEY = 'player_achievement_subtype_unique';//玩家成就子类型唯一数据记录表
    const PLAYER_ACHIEVEMENT_REWARD_KEY         = 'player_achievement_reward';//玩家成就奖励表
    const PLAYER_ACHIEVEMENT_LEVEL_REWARD_KEY   = 'player_achievement_level_reward';//玩家成就等级奖励表
    const PLAYER_ACHIEVEMENT_LIST               = 'player_achievement_list';//玩家成就点总排行

    /**
     * @desc    获取玩家成就等级信息
     * @param   $playerId      int  玩家ID
     * @param   $type          int  成就类型
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerAchievementLevelInfo($playerId, $type, $fields = array())
    {
        $key = tt_create_rkey(array(self::PLAYER_ACHIEVEMENT_LEVEL_KEY, $playerId, $type));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家成就等级信息
     * @param   $playerId      int      玩家ID
     * @param   $type          int      成就类型
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerAchievementLevelInfo($playerId, $type, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_ACHIEVEMENT_LEVEL_KEY, $playerId, $type));

        if(isset($data['achievement_num'])) {
            if (!empty($data['achievement_num'])){
                $this->redis->hIncrBy($key, 'achievement_num', $data['achievement_num']);
            }
            unset($data['achievement_num']);
        }

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    设置玩家成就等级信息(从mysql重新载入用)
     * @param   $playerId      int      玩家ID
     * @param   $type          int      成就类型
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function reloadPlayerAchievementLevelInfo($playerId, $type, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_ACHIEVEMENT_LEVEL_KEY, $playerId, $type));

        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    获取玩家成就子类型信息
     * @param   $playerId      int  玩家ID
     * @param   $subtype       int  成就子类型
     * @param   $condition1    int  条件1
     * @param   $condition2    int  条件2
     * @param   $fields        array
     * @return  array|bool|int|string
     */
    public function getPlayerAchievementSubTypeInfo($playerId, $subtype, $condition1, $condition2, $fields = array())
    {
        $key = tt_create_rkey(array(self::PLAYER_ACHIEVEMENT_SUBTYPE_KEY, $playerId, $subtype, $condition1, $condition2));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    public function getPlayerAchievementSubTypeInfos($playerId, $subtypes, $fields)
    {
        $keys = [];
        foreach ($subtypes as $subtypeArr) {
            $keys[] = tt_create_rkey(array(self::PLAYER_ACHIEVEMENT_SUBTYPE_KEY, $playerId, $subtypeArr[0], $subtypeArr[1], $subtypeArr[2]));
        }
        return $this->redis->pipeline($keys, 'hMGet', $fields);
    }

    /**
     * @desc    设置玩家成就子类型信息
     * @param   $playerId      int      玩家ID
     * @param   $subtype       int      成就子类型
     * @param   $condition1    int      条件1
     * @param   $condition2    int      条件2
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerAchievementSubTypeInfo($playerId, $subtype, $condition1, $condition2, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_ACHIEVEMENT_SUBTYPE_KEY, $playerId, $subtype, $condition1, $condition2));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    获取玩家成就领奖信息
     * @param   $playerId           int      玩家ID
     * @param   $achievementTaskId  int      成就ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerAchievementRewardInfo($playerId, $achievementTaskId, $fields = array())
    {
        $key = tt_create_rkey(array(self::PLAYER_ACHIEVEMENT_REWARD_KEY, $playerId, $achievementTaskId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    public function getPlayerAchievementRewardInfos($playerId, $achievementTaskIds, $fields)
    {
        $keys = [];
        foreach ($achievementTaskIds as $achievementTaskId) {
            $keys[] = tt_create_rkey(array(self::PLAYER_ACHIEVEMENT_REWARD_KEY, $playerId, $achievementTaskId));
        }
        return $this->redis->pipeline($keys, 'hMGet', $fields);
    }

    /**
     * @desc    设置玩家成就领奖信息
     * @param   $playerId           int      玩家ID
     * @param   $achievementTaskId  int      成就ID
     * @param   $data               array    要设置的信息
     * @param   $ttl                int      有效期
     */
    public function setPlayerAchievementRewardInfo($playerId, $achievementTaskId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_ACHIEVEMENT_REWARD_KEY, $playerId, $achievementTaskId));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    获取玩家成就等级领奖信息
     * @param   $playerId      int      玩家ID
     * @param   $type          int      成就类型
     * @param   $level         int      等级
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerAchievementLevelRewardInfo($playerId, $type, $level, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_ACHIEVEMENT_LEVEL_REWARD_KEY, $playerId, $type, $level));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    public function getPlayerAchievementLevelRewardInfos($playerId, $type, $levels, $fields){
        $keys = [];
        foreach ($levels as $level) {
            $keys[] = tt_create_rkey(array(self::PLAYER_ACHIEVEMENT_LEVEL_REWARD_KEY, $playerId, $type, $level));
        }
        return $this->redis->pipeline($keys, 'hMGet', $fields);
    }

    /**
     * @desc    设置玩家成就等级领奖信息
     * @param   $playerId      int      玩家ID
     * @param   $type          int      成就类型
     * @param   $level         int      等级
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerAchievementLevelRewardInfo($playerId, $type, $level, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_ACHIEVEMENT_LEVEL_REWARD_KEY, $playerId, $type, $level));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * 根据类型获取成就点数
     * @param $playerId
     * @param $type 0总成就点
     * @return int
     */
    public function getPlayerAchievementNum($serverId, $playerId, $type = 0) {
        $key = tt_create_rkey(array(self::PLAYER_ACHIEVEMENT_LIST, $serverId, $type));
        return (int)$this->solidRedis->zScore($key, $playerId);
    }

    /**
     * 根据类型添加成就点数
     * @param $playerId
     * @param $type
     * @param $num
     * @param $ttl
     */
    public function addPlayerAchievementList($serverId, $playerId, $type, $num) {
        $key = tt_create_rkey(array(self::PLAYER_ACHIEVEMENT_LIST, $serverId, $type));
        $this->solidRedis->zAdd($key, $num, $playerId);
    }

    public function expirePlayerAchievementList($serverId, $type, $expire) {
        $key = tt_create_rkey(array(self::PLAYER_ACHIEVEMENT_LIST, $serverId, $type));
        $this->solidRedis->expire($key, $expire);
    }

    /**
     * @desc 获取成就点列表
     * @param $type
     * @param int $end
     * @return array
     */
    public function getPlayerAchievementList($serverId, $type, $end = -1) {
        $key = tt_create_rkey(array(self::PLAYER_ACHIEVEMENT_LIST, $serverId, $type));
        return $this->solidRedis->zRevRange($key, 0, $end, true);
    }

    /**
     * @desc    获取玩家成就子类型唯一数据记录
     * @param   $playerId      int  玩家ID
     * @param   $subtype       int  成就类型
     * @param   $dataId        int  数据id
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerAchievementSubtypeUniqueInfo($playerId, $subtype, $dataId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_ACHIEVEMENT_SUBTYPE_UNIQUE_KEY, $playerId, $subtype, $dataId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家成就子类型唯一数据记录
     * @param   $playerId      int      玩家ID
     * @param   $subtype       int      成就类型
     * @param   $dataId        int      数据id
     * @Param   $data          array    数据
     * @param   $ttl           int      有效期
     */
    public function setPlayerAchievementSubtypeUniqueInfo($playerId, $subtype, $dataId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_ACHIEVEMENT_SUBTYPE_UNIQUE_KEY, $playerId, $subtype, $dataId));

        if(isset($data['total_num'])) {
            if (!empty($data['total_num'])){
                $this->redis->hIncrBy($key, 'total_num', $data['total_num']);
            }
            unset($data['total_num']);
        }

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    设置玩家成就子类型唯一数据记录
     * @param   $playerId      int      玩家ID
     * @param   $subtype       int      成就类型
     * @param   $dataId        int      数据id
     * @Param   $data          array    数据
     * @param   $ttl           int      有效期
     */
    public function reloadPlayerAchievementSubtypeUniqueInfo($playerId, $subtype, $dataId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_ACHIEVEMENT_SUBTYPE_UNIQUE_KEY, $playerId, $subtype, $dataId));

        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $ttl);
    }

}
