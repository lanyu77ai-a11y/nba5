<?php
class Model_Redis_Footprint extends Model_Redis_Base {

    const FOOTPRINT_KEY                       = 'footprint';//足迹表(不过期)
    const PLAYER_FOOTPRINT_LIST_KEY           = 'player_footprint_list';//玩家排行榜(不过期)


    const PLAYER_FOOTPRINT_KEY                = 'player_footprint';//玩家足迹表
    const PLAYER_FOOTPRINT_SUBTYPE_KEY        = 'player_footprint_subtype';//玩家足迹子类型表
    const PLAYER_FOOTPRINT_SUBTYPE_UNIQUE_KEY = 'player_footprint_subtype_unique';//玩家足迹子类型唯一数据记录表
    const PLAYER_FOOTPRINT_TASK_KEY           = 'player_footprint_task';//玩家足迹奖励表
    const PLAYER_FOOTPRINT_CUP_TASK_KEY       = 'player_footprint_cup_task';//玩家足迹奖杯任务表
    const PLAYER_FOOTPRINT_NOTIFY_LIST_KEY    = 'player_footprint_notify_list';//玩家足迹达成推送列表


    /**
     * @desc    获取足迹信息
     * @param   $serverId      int  服务器ID
     * @param   $gameType      int  玩法类型
     * @param   $taskId        int  任务ID
     * @param   $fields        array
     * @return  array|bool|int|string
     */
    public function getFootprintInfo($serverId, $gameType, $taskId, $fields = array()){
        $key = tt_create_rkey(array(self::FOOTPRINT_KEY, $serverId, $gameType, $taskId));
        if ($fields) {
            $result = $this->solidRedis->hMGet($key, $fields);
        } else {
            $result = $this->solidRedis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc 计数足迹信息
     * @param $serverId      int  服务器ID
     * @param $gameType      int  玩法类型
     * @param $taskId        int  任务ID
     * @param $hashKeys
     */
    public function hIncrByFootprintInfo($serverId, $gameType, $taskId, $hashKeys) {
        $key = tt_create_rkey(array(self::FOOTPRINT_KEY, $serverId, $gameType, $taskId));

        foreach ($hashKeys as $k => $v) {
            $this->solidRedis->hIncrBy($key, $k, $v);
        }
    }

    public function expireFootprintInfo($serverId, $gameType, $taskId, $expire) {
        $key = tt_create_rkey(array(self::FOOTPRINT_KEY, $serverId, $gameType, $taskId));
        $this->solidRedis->expire($key, $expire);
    }

    /**
     * @desc    获取玩家足迹信息
     * @param   $playerId      int  玩家ID
     * @param   $gameType      int  玩法类型
     * @param   $fields        array
     * @return  array|bool|int|string
     */
    public function getPlayerFootprintInfo($playerId, $gameType, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_FOOTPRINT_KEY, $playerId, $gameType));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家足迹信息
     * @param   $playerId           int      玩家ID
     * @param   $gameType           int      玩法类型
     * @param   $data               array    要设置的信息
     * @param   $ttl                int      有效期
     */
    public function setPlayerFootprintInfo($playerId, $gameType, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_FOOTPRINT_KEY, $playerId, $gameType));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    重载玩家足迹信息
     * @param   $playerId           int      玩家ID
     * @param   $gameType           int      玩法类型
     * @param   $data               array    要设置的信息
     * @param   $ttl                int      有效期
     */
    public function reloadPlayerFootprintInfo($playerId, $gameType, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_FOOTPRINT_KEY, $playerId, $gameType));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 计数玩家玩家足迹信息
     * @param $playerId           int      玩家ID
     * @param $gameType           int      玩法类型
     * @param $hashKeys
     * @param $ttl
     */
    public function hIncrByPlayerFootprintInfo($playerId, $gameType, $hashKeys, $ttl) {
        $key = tt_create_rkey(array(self::PLAYER_FOOTPRINT_KEY, $playerId, $gameType));

        foreach ($hashKeys as $k => $v) {
            $this->redis->hIncrBy($key, $k, $v);
        }

        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    获取玩家足迹子类型信息
     * @param   $playerId      int  玩家ID
     * @param   $subtype       int  足迹子类型
     * @param   $condition1    int  条件1
     * @param   $condition2    int  条件2
     * @param   $fields        array
     * @return  array|bool|int|string
     */
    public function getPlayerFootprintSubTypeInfo($playerId, $subtype, $condition1, $condition2, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_FOOTPRINT_SUBTYPE_KEY, $playerId, $subtype, $condition1, $condition2));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    public function getPlayerFootprintSubTypeInfos($playerId, $subtypes, $fields)
    {
        $keys = [];
        foreach ($subtypes as $subtypeArr) {
            $keys[] = tt_create_rkey(array(self::PLAYER_FOOTPRINT_SUBTYPE_KEY, $playerId, $subtypeArr[0], $subtypeArr[1], $subtypeArr[2]));
        }
        return $this->redis->pipeline($keys, 'hMGet', $fields);
    }

    /**
     * @desc    设置玩家足迹子类型信息
     * @param   $playerId      int      玩家ID
     * @param   $subtype       int      足迹子类型
     * @param   $condition1    int      条件1
     * @param   $condition2    int      条件2
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerFootprintSubTypeInfo($playerId, $subtype, $condition1, $condition2, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_FOOTPRINT_SUBTYPE_KEY, $playerId, $subtype, $condition1, $condition2));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    重载玩家足迹子类型信息
     * @param   $playerId      int      玩家ID
     * @param   $subtype       int      足迹子类型
     * @param   $condition1    int      条件1
     * @param   $condition2    int      条件2
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function reloadPlayerFootprintSubTypeInfo($playerId, $subtype, $condition1, $condition2, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_FOOTPRINT_SUBTYPE_KEY, $playerId, $subtype, $condition1, $condition2));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    获取玩家足迹领奖信息
     * @param   $playerId           int      玩家ID
     * @param   $footprintTaskId    int      足迹ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerFootprintTaskInfo($playerId, $footprintTaskId, $fields = array())
    {
        $key = tt_create_rkey(array(self::PLAYER_FOOTPRINT_TASK_KEY, $playerId, $footprintTaskId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    public function getPlayerFootprintTaskInfos($playerId, $footprintTaskIds, $fields)
    {
        $keys = [];
        foreach ($footprintTaskIds as $footprintTaskId) {
            $keys[] = tt_create_rkey(array(self::PLAYER_FOOTPRINT_TASK_KEY, $playerId, $footprintTaskId));
        }
        return $this->redis->pipeline($keys, 'hMGet', $fields);
    }

    /**
     * @desc    设置玩家足迹领奖信息
     * @param   $playerId           int      玩家ID
     * @param   $taskId             int      任务ID
     * @param   $data               array    要设置的信息
     * @param   $ttl                int      有效期
     */
    public function setPlayerFootprintTaskInfo($playerId, $taskId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_FOOTPRINT_TASK_KEY, $playerId, $taskId));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    重载玩家足迹领奖信息
     * @param   $playerId           int      玩家ID
     * @param   $taskId             int      任务ID
     * @param   $data               array    要设置的信息
     * @param   $ttl                int      有效期
     */
    public function reloadPlayerFootprintTaskInfo($playerId, $taskId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_FOOTPRINT_TASK_KEY, $playerId, $taskId));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 添加足迹排行榜
     * @param $serverId
     * @param $gameType
     * @param $playerId
     * @param $score
     * @return void
     */
    public function addPlayerFootprintList($serverId, $gameType, $playerId, $score) {
        $key = tt_create_rkey(array(self::PLAYER_FOOTPRINT_LIST_KEY, $serverId, $gameType));
        $this->solidRedis->zAdd($key, $score, $playerId);
    }

    public function expirePlayerFootprintList($serverId, $gameType, $expire) {
        $key = tt_create_rkey(array(self::PLAYER_FOOTPRINT_LIST_KEY, $serverId, $gameType));
        $this->solidRedis->expire($key, $expire);
    }

    /**
     * @desc 获取足迹排行榜
     * @param $serverId
     * @param $gameType
     * @param $start
     * @param $end
     * @param $withScore
     * @return array|null
     */
    public function getPlayerFootprintList($serverId, $gameType, $start = 0, $end = -1, $withScore=false) {
        $key = tt_create_rkey(array(self::PLAYER_FOOTPRINT_LIST_KEY, $serverId, $gameType));
        return $this->solidRedis->zRevRange($key, $start, $end, $withScore);
    }

    /**
     * @desc    获取玩家足迹子类型唯一数据记录
     * @param   $playerId      int  玩家ID
     * @param   $subtype       int  足迹类型
     * @param   $dataId        int  数据id
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerFootprintSubtypeUniqueInfo($playerId, $subtype, $dataId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_FOOTPRINT_SUBTYPE_UNIQUE_KEY, $playerId, $subtype, $dataId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家足迹子类型唯一数据记录
     * @param   $playerId      int      玩家ID
     * @param   $subtype       int      足迹类型
     * @param   $dataId        int      数据id
     * @Param   $data          array    数据
     * @param   $ttl           int      有效期
     */
    public function setPlayerFootprintSubtypeUniqueInfo($playerId, $subtype, $dataId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_FOOTPRINT_SUBTYPE_UNIQUE_KEY, $playerId, $subtype, $dataId));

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
     * @desc    设置玩家足迹子类型唯一数据记录
     * @param   $playerId      int      玩家ID
     * @param   $subtype       int      足迹类型
     * @param   $dataId        int      数据id
     * @Param   $data          array    数据
     * @param   $ttl           int      有效期
     */
    public function reloadPlayerFootprintSubtypeUniqueInfo($playerId, $subtype, $dataId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_FOOTPRINT_SUBTYPE_UNIQUE_KEY, $playerId, $subtype, $dataId));

        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    获取玩家足迹奖杯任务信息
     * @param   $playerId      int  玩家ID
     * @param   $taskId        int  任务ID
     * @param   $fields        array
     * @return  array|bool|int|string
     */
    public function getPlayerFootprintCupTaskInfo($playerId, $taskId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_FOOTPRINT_CUP_TASK_KEY, $playerId, $taskId));

        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }

        return $result;
    }

    /**
     * @desc    设置玩家足迹奖杯任务信息
     * @param   $playerId      int      玩家ID
     * @param   $taskId        int      任务ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerFootprintCupTaskInfo($playerId, $taskId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_FOOTPRINT_CUP_TASK_KEY, $playerId, $taskId));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    重载玩家足迹奖杯任务信息
     * @param   $playerId      int      玩家ID
     * @param   $taskId        int      任务ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function reloadPlayerFootprintCupTaskInfo($playerId, $taskId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_FOOTPRINT_CUP_TASK_KEY, $playerId, $taskId));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 添加玩家足迹达成推送列表
     * @param $playerId
     * @param $taskId
     * @param $score
     * @param $ttl
     * @return void
     */
    public function addPlayerFootprintNotifyList($playerId, $taskId,$score, $ttl) {
        $key = tt_create_rkey(array(self::PLAYER_FOOTPRINT_NOTIFY_LIST_KEY, $playerId));
        $this->redis->zAdd($key, $score, $taskId);

        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 获取玩家足迹达成推送列表
     * @param $playerId
     * @return array|null
     */
    public function getPlayerFootprintNotifyList($playerId) {
        $key = tt_create_rkey(array(self::PLAYER_FOOTPRINT_NOTIFY_LIST_KEY, $playerId));
        return $this->redis->zRange($key, 0, -1);
    }

    /**
     * @desc 添加玩家足迹达成推送列表
     * @param $playerId
     * @param $taskId
     * @return void
     */
    public function remPlayerFootprintNotifyList($playerId, $taskId) {
        $key = tt_create_rkey(array(self::PLAYER_FOOTPRINT_NOTIFY_LIST_KEY, $playerId));
        $this->redis->zRem($key, $taskId);
    }
}
