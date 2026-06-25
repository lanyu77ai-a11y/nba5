<?php
class Model_Redis_Flag extends Model_Redis_Base {
    /**
     * 玩家红点
     */
    const TABLE_PLAYER_FLAG = 'player_flag';

    /**
     * 玩家查看功能时间
     */
    const TABLE_PLAYER_FLAG_TIME = 'player_flag_time';

    const TABLE_PLAYER_FLAG_ACTIVITY = 'player_flag_activity';

    const TABLE_PLAYER_FLAG_ACTIVITY_HAS_NUM_LIST = 'player_flag_activity_has_num_list';//玩家活动红点列表(有红点才会放入列表)
    const FLAG_UNIQUE_KEY = 'flag_u_k';//开箱子红点唯一key

    /**
     * 系统红点
     */
    const SERVER_FLAG = 'server_flag';

    /**
     * 区服的系统红点
     */
    const SERVER_SYSTEM_FLAG = 'server_system_flag';

    /**
     * 系统是否繁忙(websocket的玩家连接数是否已达上限)
     */
    const SERVER_BUSY_FLAG = 'server_busy_flag';

    /**
     * 玩家红点
     * @param $playerId
     * @param $fields
     */
    public function setPlayerFlag($playerId, $fields, $expireAtTime) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_FLAG, $playerId));
        $this->redis->hMSet($key, $fields);
        $this->redis->expireAt($key, $expireAtTime);
    }

    /**
     * 获取玩家红点
     * @param $playerId
     * @return array|bool|int|string
     */
    public function getPlayerFlag($playerId, $field=[]) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_FLAG, $playerId));
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [getServerFlagInfo 获取系统红点]
     * @param $type（功能或表名）
     * @return array|bool|int|string
     * @Author: Lvzhaoxing
     * @Time: 2023/9/2   13:19
     */
    public function getServerFlagInfo($type){
        $key = tt_create_rkey([self::SERVER_FLAG]);
        return $this->solidRedis->hGet($key, $type);
    }

    /**
     * [setServerFlagInfo 设置系统红点]
     * @param $type
     * @param $updateTime
     * @Author: Lvzhaoxing
     * @Time: 2023/9/2   13:19
     */
    public function setServerFlagInfo($type, $updateTime) {
        $key = tt_create_rkey([self::SERVER_FLAG]);
        $this->solidRedis->hMSet($key, [$type=>$updateTime]);
    }

    /**
     * [getServerSystemFlagInfo 获取区服的系统红点]
     * @param $type（功能或表名）
     * @return array|bool|int|string
     * @Author: Lvzhaoxing
     * @Time: 2023/9/2   13:19
     */
    public function getServerSystemFlagInfo($serverId, $type){
        $key = tt_create_rkey([self::SERVER_SYSTEM_FLAG, $serverId]);
        return $this->solidRedis->hGet($key, $type);
    }

    /**
     * [setServerFlagInfo 设置系统红点]
     * @param $type
     * @param $updateTime
     * @Author: Lvzhaoxing
     * @Time: 2023/9/2   13:19
     */
    public function setServerSystemFlagInfo($serverId, $type, $updateTime) {
        $key = tt_create_rkey([self::SERVER_SYSTEM_FLAG, $serverId]);
        $this->solidRedis->hMSet($key, [$type=>$updateTime]);
    }

    /**
     * 玩家查看功能时间
     * @param $playerId
     * @param $fields
     * @param $expireAtTime
     */
    public function setPlayerFlagTime($playerId, $fields, $expireAtTime) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_FLAG_TIME, $playerId));
        $this->redis->hMSet($key, $fields);
        $this->redis->expireAt($key, $expireAtTime);
    }

    /**
     * 获取玩家查看功能时间
     * @param $playerId
     * @param $fields
     * @return array|bool|int|string
     */
    public function getPlayerFlagTime($playerId, $fields = []) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_FLAG_TIME, $playerId));
        return $this->getInfoByKey($key, $fields);
    }

    public function setPlayerActivity($playerId, $activityId, $fields, $expireAtTime) {
        $key = tt_create_rkey([self::TABLE_PLAYER_FLAG_ACTIVITY, $playerId, $activityId]);
        $this->redis->hMSet($key, $fields);
        $this->redis->expireAt($key, $expireAtTime);
    }

    public function getPlayerActivities($playerId, $activityIds, $fields) {
        $keys = [];
        foreach ($activityIds as $activityId) {
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_FLAG_ACTIVITY, $playerId, $activityId]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $fields);
    }

    public function getPlayerActivity($playerId, $activityId, $fields) {
        $key = tt_create_rkey([self::TABLE_PLAYER_FLAG_ACTIVITY, $playerId, $activityId]);
        return $this->redis->hMGet($key, $fields);
    }

    /**
     * @desc 添加玩家活动红点列表
     * @param $playerId
     * @param $activityId
     * @param $expireAtTime
     */
    public function addPlayerFlagActivityList($playerId, $activityId, $expireAtTime) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_FLAG_ACTIVITY_HAS_NUM_LIST, $playerId));
        $this->redis->zAdd($key, $activityId, $activityId);
        $this->redis->expireAt($key, $expireAtTime);
    }

    /**
     * @desc 删除玩家活动红点列表
     * @param $playerId
     * @param $activityId
     */
    public function delPlayerFlagActivityList($playerId, $activityId) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_FLAG_ACTIVITY_HAS_NUM_LIST, $playerId));
        $this->redis->zRem($key, $activityId);
    }

    /**
     * @desc 获取玩家活动红点列表
     * @param $playerId
     * @return array
     */
    public function getPlayerFlagActivityList($playerId) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_FLAG_ACTIVITY_HAS_NUM_LIST, $playerId));
        return $this->redis->zRevRange($key, 0, -1, true);
    }

    /**
     * ws服务器是否繁忙
     * @return bool
     */
    public function getBusy() {
        $key = tt_create_rkey(array(self::SERVER_BUSY_FLAG));
        return (bool)$this->solidRedis->get($key);
    }

    /**
     * 设置ws服务器繁忙状态
     * @param $isBusy
     * @return void
     */
    public function setBusy($isBusy = false) {
        $key = tt_create_rkey(array(self::SERVER_BUSY_FLAG));
        $this->solidRedis->setAndEx($key, (int)$isBusy, 10);
    }

    /**
     * @desc 设置红点唯一key
     * @param $md5Key
     * @return void
     */
    public function setFlagUnique($md5Key) {
        $key = tt_create_rkey(array(self::FLAG_UNIQUE_KEY, $md5Key));
        $this->redis->set($key, 1);
        $this->redis->expire($key, 3600);
    }

    /**
     * @desc 获取红点唯一key
     * @param $md5Key
     * @return array|bool|string
     */
    public function getFlagUnique($md5Key) {
        $key = tt_create_rkey(array(self::FLAG_UNIQUE_KEY, $md5Key));
        return $this->redis->get($key);
    }

    /**
     * @desc 删除红点唯一key
     * @param $md5Key
     */
    public function delFlagUnique($md5Key) {
        $key = tt_create_rkey(array(self::FLAG_UNIQUE_KEY, $md5Key));
        $this->redis->delete($key);
    }

}