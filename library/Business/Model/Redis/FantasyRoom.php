<?php
class Model_Redis_FantasyRoom extends Model_Redis_CrossBase {


    const FANTASY_ROOM_KEY                        = 'fantasy_room';//房间
    const FANTASY_ROOM_SERVER_KEY                 = 'fantasy_room_server';//区服房间
    const FANTASY_ROOM_LIST_KEY                   = 'fantasy_room_list';//房间列表(原 room_list)
    const FANTASY_CLOSE_ROOM_LIST_KEY             = 'fantasy_close_room_list';//关闭房间列表
    const FANTASY_FINISHING_ROOM_LIST_KEY         = 'fantasy_finishing_room_list';//待结算房间列表
    const FANTASY_ROOM_LIST_LIVE_KEY              = 'fantasy_room_list_live';//房间直播列表(原 room_list_live)
    const FANTASY_ROOM_LIST_RECOMMEND_KEY         = 'fantasy_room_list_recommend';//房间推荐列表
    const FANTASY_ROOM_LIST_FINISH_KEY            = 'fantasy_room_list_finish';//已结束房间列表(原 room_list_finish)
    const FANTASY_ROOM_LIST_DANGER_KEY            = 'fantasy_room_list_danger';
    const FANTASY_TEAM_INDEX_SALARY_KEY           = 'fantasy_team_index_salary';  //球员工资快照(房间对玩家开放后，所有玩家共享此快照)
    const FANTASY_QUICK_ROOM_IDS_KEY              = 'fantasy_quick_room_ids';
    const FANTASY_QUICK_ROOM_IDS_OLD_KEY          = 'fantasy_quick_room_ids_old';
    const FANTASY_ROOM_MEMBER_LIST_KEY            = 'fantasy_room_member_list';//房间球员列表
    const FANTASY_ROOM_MEMBER_KEY                 = 'fantasy_room_member';//房间球员
    const FANTASY_PLAYER_INFO_KEY                 = 'fantasy_player_info';//玩家信息
    const FANTASY_ROOM_CREATE_GROUP_TIME_LIST_KEY = 'fantasy_room_create_group_time_list';//最后生成房间服务器组时间列表
    const FANTASY_ROOM_LIVE_GROUP_TIME_LIST_KEY   = 'fantasy_room_live_group_time_list';//最后生成直播中房间服务器组时间列表
    const FANTASY_ROOM_AUTO_CREATE_FAIL_NUM_KEY   = 'fantasy_room_auto_create_fail_num';//房间自动创建重试次数

    /**
     * @desc    获取玩家信息
     * @param   $bigServerId   int  服务器ID
     * @param   $playerId      int  玩家ID
     * @return  array|bool|int|string
     */
    public function getPlayerInfo($bigServerId, $playerId){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_INFO_KEY, $bigServerId, $playerId));

        $result = $this->crossRedis->get($key, true);
        return $result;
    }

    public function getPlayerInfos($bigServerIdPlayerIds){
        $keys = [];
        foreach ($bigServerIdPlayerIds as $serverPlayer) {
            $keys[] = tt_create_rkey(array(self::FANTASY_PLAYER_INFO_KEY, $serverPlayer[0], $serverPlayer[1]));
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
     * @desc    设置玩家关卡信息
     * @param   $bigServerId      int  大区ID
     * @param   $playerId      int      玩家ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerInfo($bigServerId, $playerId, $data, $ttl){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_INFO_KEY, $bigServerId, $playerId));

        if(!empty($data)) {
            $this->crossRedis->set($key, $data, true);
        }
        $this->crossRedis->expire($key, $ttl);
    }

    /**
     * @desc 获取范特西房间信息
     * @param $roomId
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getFantasyRoomInfo($roomId, $fields = array()){
        $key = tt_create_rkey(array(self::FANTASY_ROOM_KEY, $roomId));
        if ($fields) {
            $result = $this->crossRedis->hMGet($key, $fields);
        } else {
            $result = $this->crossRedis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc 设置范特西房间信息
     * @param $roomId
     * @param $data
     * @param $expireAt
     */
    public function setFantasyRoomInfo($roomId, $data, $expireAt=0){
        $key = tt_create_rkey(array(self::FANTASY_ROOM_KEY, $roomId));

        if(!empty($data)) {
            $this->crossRedis->hMSet($key, $data);
        }

        if (!empty($expireAt)){
            $this->crossRedis->expireAt($key, $expireAt);
        }
    }

    /**
     * @desc 获取范特西区服房间信息
     * @param $serverPid
     * @param $roomId
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getFantasyRoomServerInfo($serverPid, $roomId, array $fields){
        $key = tt_create_rkey(array(self::FANTASY_ROOM_SERVER_KEY, $serverPid, $roomId));
        return $this->crossRedis->hMGet($key, $fields);
    }

    /**
     * @desc 设置范特西区服房间信息
     * @param $serverPid
     * @param $roomId
     * @param $data
     * @param int $expireAt
     */
    public function setFantasyRoomServerInfo($serverPid, $roomId, $data, int $expireAt=0){
        $key = tt_create_rkey(array(self::FANTASY_ROOM_SERVER_KEY, $serverPid, $roomId));
        $this->crossRedis->hMSet($key, $data);
        if (!empty($expireAt)){
            $this->crossRedis->expireAt($key, $expireAt);
        }
    }

    /**
     * @desc 计数范特西房间信息
     * @param $roomId
     * @param $hashKeys
     */
    public function hIncrByFantasyRoomInfo($roomId, $hashKeys) {
        $key = tt_create_rkey(array(self::FANTASY_ROOM_KEY, $roomId));

        foreach ($hashKeys as $k => $v) {
            $this->crossRedis->hIncrBy($key, $k, $v);
        }
    }


    /**
     * @desc 获取指定房间在房间列表的分值
     * @param $roomId
     * @return int
     */
    public function getRoomScoreByRoomId($roomId) {
        $key = tt_create_rkey(array(self::FANTASY_ROOM_LIST_KEY));
        return (int)$this->crossRedis->zScore($key, $roomId);
    }

    /**
     * @desc 添加房间列表
     * @param $roomId
     * @param $score
     */
    public function addRoomList($roomId, $score) {
        $key = tt_create_rkey(array(self::FANTASY_ROOM_LIST_KEY));
        $this->crossRedis->zAdd($key, $score, $roomId);
    }

    /**
     * @desc 获取房间列表
     * @param int $start
     * @param int $end
     * @param bool $withScores
     * @return array|void
     */
    public function getRoomList($start = 0, $end = -1, $withScores=false) {
        $key = tt_create_rkey(array(self::FANTASY_ROOM_LIST_KEY));
        return $this->crossRedis->zRange($key, $start, $end, $withScores);
    }

    /**
     * @desc 在房间列表中移除指定房间ID
     * @param $roomId
     */
    public function remRoomList($roomId) {
        $key = tt_create_rkey(array(self::FANTASY_ROOM_LIST_KEY));
        $this->crossRedis->zRem($key, $roomId);
    }

    /**
     * @desc 获取指定房间ID排名
     * @param $roomId
     * @return int
     */
    public function getRankByRoomId($roomId) {
        $key = tt_create_rkey(array(self::FANTASY_ROOM_LIST_KEY));
        return (int)$this->crossRedis->zRank($key, $roomId);
    }

    /**
     * @desc 获取指定房间在推荐房间列表的分值
     * @param $roomId
     * @return int
     */
    public function getRoomRecommendScoreByRoomId($roomId) {
        $key = tt_create_rkey(array(self::FANTASY_ROOM_LIST_RECOMMEND_KEY));
        return (int)$this->crossRedis->zScore($key, $roomId);
    }

    /**
     * @desc 添加推荐房间列表
     * @param $roomId
     * @param $score
     */
    public function addRoomRecommendList($roomId, $score) {
        $key = tt_create_rkey(array(self::FANTASY_ROOM_LIST_RECOMMEND_KEY));
        $this->crossRedis->zAdd($key, $score, $roomId);
    }

    /**
     * @desc 在推荐房间列表中移除指定房间ID
     * @param $roomId
     */
    public function remRoomRecommendList($roomId) {
        $key = tt_create_rkey(array(self::FANTASY_ROOM_LIST_RECOMMEND_KEY));
        $this->crossRedis->zRem($key, $roomId);
    }


    /**
     * @desc 添加直播房间列表
     * @param $roomId
     * @param $score
     */
    public function addRoomLiveList($roomId, $score) {
        $key = tt_create_rkey(array(self::FANTASY_ROOM_LIST_LIVE_KEY));
        $this->crossRedis->zAdd($key, $score, $roomId);
    }

    /**
     * @desc 获取指定房间在直播房间列表的分值
     * @param $roomId
     * @return int
     */
    public function getRoomLiveScoreByRoomId($roomId) {
        $key = tt_create_rkey(array(self::FANTASY_ROOM_LIST_LIVE_KEY));
        return (int)$this->crossRedis->zScore($key, $roomId);
    }


    /**
     * @desc 获取直播房间列表(倒序)
     * @return array
     */
    public function getLiveRoomRevList() {
        $key = tt_create_rkey(array(self::FANTASY_ROOM_LIST_LIVE_KEY));
        return $this->crossRedis->zRevRange($key, 0, -1);
    }

    /**
     * @desc 获取直播房间列表
     * @return array
     */
    public function getLiveRoomList() {
        $key = tt_create_rkey(array(self::FANTASY_ROOM_LIST_LIVE_KEY));
        return $this->crossRedis->zRange($key, 0, -1);
    }

    /**
     * @param $roomId
     */
    public function remLiveRoomList($roomId) {
        $key = tt_create_rkey(array(self::FANTASY_ROOM_LIST_LIVE_KEY));
        $this->crossRedis->zRem($key, $roomId);
    }

    /**
     * @desc 在房间列表中移除指定房间ID
     * @param $roomId
     */
    public function remRoomDangerList($roomId) {
        $key = tt_create_rkey(array(self::FANTASY_ROOM_LIST_DANGER_KEY));
        $this->crossRedis->sRem($key, $roomId);
    }


    /**
     * @desc 设置可快速下注房间列表
     * @param $quickRoomIds
     */
    public function setQuickRoomIds($quickRoomIds) {
        $key = tt_create_rkey(array(self::FANTASY_QUICK_ROOM_IDS_KEY));
        $this->crossRedis->set($key, $quickRoomIds, true);
    }

    /**
     * @desc 获取可快速下注房间列表
     * @return array|bool|string
     */
    public function getQuickRoomIds() {
        $key = tt_create_rkey(array(self::FANTASY_QUICK_ROOM_IDS_KEY));
        return $this->crossRedis->get($key, true);
    }

    /**
     * @desc 设置老的可快速下注房间列表
     * @param $quickRoomIds
     */
    public function setOldQuickRoomIds($quickRoomIds) {
        $key = tt_create_rkey(array(self::FANTASY_QUICK_ROOM_IDS_OLD_KEY));
        $this->crossRedis->set($key, $quickRoomIds, true);
    }

    /**
     * @desc 获取老的可快速下注房间列表
     * @return array|bool|string
     */
    public function getOldQuickRoomIds() {
        $key = tt_create_rkey(array(self::FANTASY_QUICK_ROOM_IDS_OLD_KEY));
        return $this->crossRedis->get($key, true);
    }

    /**
     * 备份球员工资池(房间对外时的快照)
     * @param $teamIndexId
     * @param $memberSalaries
     * @param $expireAtTime
     * @return void
     */
    public function setMemberSalaries($teamIndexId, $memberSalaries, $expireAtTime) {
        $key = tt_create_rkey([self::FANTASY_TEAM_INDEX_SALARY_KEY, $teamIndexId]);
        $this->crossRedis->hMSet($key, $memberSalaries);
        $this->crossRedis->expireAt($key, $expireAtTime);
    }

    /**
     * 获取球员工资备份(房间对外时的快照)
     * @param $teamIndexId
     * @param array $memberIds
     * @return array
     */
    public function getMemberSalaries($teamIndexId, array $memberIds = []) {
        $key = tt_create_rkey([self::FANTASY_TEAM_INDEX_SALARY_KEY, $teamIndexId]);
        if (empty($memberIds)) {
            return $this->crossRedis->hGetAll($key);
        }
        return $this->crossRedis->hMGet($key, $memberIds);
    }

    /**
     * @desc 获取房间球员列表指定球员分数
     * @param $roomId
     * @param $memberId
     * @return int
     */
    public function getRoomMemberScoreByMemberId($roomId, $memberId) {
        $key = tt_create_rkey(array(self::FANTASY_ROOM_MEMBER_LIST_KEY, $roomId));
        return (int)$this->crossRedis->zScore($key, $memberId);
    }

    /**
     * @desc 添加房间球员列表
     * @param $roomId
     * @param $memberId
     * @param $roomMemberId
     * @param $expireAt
     */
    public function addRoomMemberList($roomId, $memberId, $roomMemberId, $expireAt=0){
        $key = tt_create_rkey(array(self::FANTASY_ROOM_MEMBER_LIST_KEY, $roomId));
        $this->crossRedis->zAdd($key, $roomMemberId, $memberId);

        if (!empty($expireAt)){
            $this->crossRedis->expireAt($key, $expireAt);
        }
    }

    /**
     * @desc 获取新的id
     * @return int
     */
    public function getNewRoomMemberId() {
        return $this->getCreateId(self::FANTASY_ROOM_MEMBER_KEY);
    }

    /**
     * @desc 获取范特西房间球员信息
     * @param $id
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getRoomMemberInfo($id, $fields = array()){
        $key = tt_create_rkey(array(self::FANTASY_ROOM_MEMBER_KEY, $id));
        if ($fields) {
            $result = $this->crossRedis->hMGet($key, $fields);
        } else {
            $result = $this->crossRedis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc 设置范特西房间球员信息
     * @param $id
     * @param $data
     * @param $expireAt
     */
    public function setRoomMemberInfo($id, $data, $expireAt=0){
        $key = tt_create_rkey(array(self::FANTASY_ROOM_MEMBER_KEY, $id));

        if(!empty($data)) {
            $this->crossRedis->hMSet($key, $data);
        }

        if (!empty($expireAt)){
            $this->crossRedis->expireAt($key, $expireAt);
        }
    }

    /**
     * @desc 计数房间球员
     * @param $id
     * @param $hashKeys
     */
    public function hIncrByRoomMemberInfo($id, $hashKeys) {
        $key = tt_create_rkey(array(self::FANTASY_ROOM_MEMBER_KEY, $id));
        foreach ($hashKeys as $k => $v) {
            $this->crossRedis->hIncrBy($key, $k, $v);
        }
    }

    /**
     * @desc 获取已完成房间排名
     * @param $roomId
     * @return int
     */
    public function getRevRankRoomFinishList($roomId){
        $key = tt_create_rkey(array(self::FANTASY_ROOM_LIST_FINISH_KEY));
        return (int)$this->crossRedis->zRevRank($key, $roomId);
    }

    /**
     * @desc 获取已完成房间列表
     * @param int $start
     * @param int $end
     * @return array|void
     */
    public function getRoomFinishRevList($start = 0, $end = -1){
        $key = tt_create_rkey(array(self::FANTASY_ROOM_LIST_FINISH_KEY));
        return $this->crossRedis->zRevRange($key, $start, $end);
    }

    /**
     * @param $roomId
     * @return float
     */
    public function getRoomFinishListScore($roomId){
        $key = tt_create_rkey(array(self::FANTASY_ROOM_LIST_FINISH_KEY));
        return $this->crossRedis->zScore($key, $roomId);
    }

    /**
     * @param $roomId
     * @param $score
     */
    public function addRoomFinishList($roomId, $score){
        $key = tt_create_rkey(array(self::FANTASY_ROOM_LIST_FINISH_KEY));
        $this->crossRedis->zAdd($key, $score, $roomId);
    }

    /**
     * @param $roomId
     */
    public function remRoomFinishList($roomId){
        $key = tt_create_rkey(array(self::FANTASY_ROOM_LIST_FINISH_KEY));
        $this->crossRedis->zRem($key, $roomId);
    }

    /**
     * @desc 获取生成房间服务器组时间列表
     * @param $minTime
     * @param $maxTime
     * @return array
     */
    public function getRoomCreateGroupTimeList($minTime, $maxTime='+inf') {
        $key = tt_create_rkey(array(self::FANTASY_ROOM_CREATE_GROUP_TIME_LIST_KEY));
        return $this->crossRedis->zRangeByScore($key, $minTime, $maxTime, true);
    }

    /**
     * @desc 添加生成房间服务器组时间列表
     * @param $groupId
     * @param $time
     */
    public function addRoomCreateGroupTimeList($groupId, $time) {
        $key = tt_create_rkey(array(self::FANTASY_ROOM_CREATE_GROUP_TIME_LIST_KEY));
        $this->crossRedis->zAdd($key, $time, $groupId);
    }


    /**
     * @desc 获取生成直播中房间服务器组时间列表
     * @param $minTime
     * @param $maxTime
     * @return array
     */
    public function getRoomLiveGroupTimeList($minTime, $maxTime='+inf') {
        $key = tt_create_rkey(array(self::FANTASY_ROOM_LIVE_GROUP_TIME_LIST_KEY));
        return $this->crossRedis->zRangeByScore($key, $minTime, $maxTime, true);
    }

    /**
     * @desc 添加生成直播中房间服务器组时间列表
     * @param $groupId
     * @param $time
     */
    public function addRoomLiveGroupTimeList($groupId, $time) {
        $key = tt_create_rkey(array(self::FANTASY_ROOM_LIVE_GROUP_TIME_LIST_KEY));
        $this->crossRedis->zAdd($key, $time, $groupId);
    }

    /**
     * @desc 添加房间列表
     * @param $serverPid
     * @param $roomId
     * @param $score
     */
    public function addCloseRoomList($serverPid, $roomId, $score) {
        $key = tt_create_rkey(array(self::FANTASY_CLOSE_ROOM_LIST_KEY, $serverPid));
        $this->crossRedis->zAdd($key, $score, $roomId);
    }

    /**
     * @desc 获取关闭房间列表
     * @param int $serverPid
     * @param int $start
     * @param int $end
     * @param bool $withScores
     * @return array|void
     */
    public function getCloseRoomList($serverPid, $start = 0, $end = -1, $withScores=false) {
        $key = tt_create_rkey(array(self::FANTASY_CLOSE_ROOM_LIST_KEY, $serverPid));
        return $this->crossRedis->zRange($key, $start, $end, $withScores);
    }

    /**
     * @desc 在房间列表中移除指定房间ID
     * @param $serverPid
     * @param $roomId
     */
    public function remCloseRoomList($serverPid, $roomId) {
        $key = tt_create_rkey(array(self::FANTASY_CLOSE_ROOM_LIST_KEY, $serverPid));
        $this->crossRedis->zRem($key, $roomId);
    }

    /**
     * @desc 添加结算房间列表
     * @param $serverPid
     * @param $roomId
     * @param $score
     */
    public function addFinishingRoomList($serverPid, $roomId, $score) {
        $key = tt_create_rkey(array(self::FANTASY_FINISHING_ROOM_LIST_KEY, $serverPid));
        $this->crossRedis->zAdd($key, $score, $roomId);
    }

    /**
     * @desc 获取结算房间列表
     * @param int $serverPid
     * @param int $start
     * @param int $end
     * @param bool $withScores
     * @return array|void
     */
    public function getFinishingRoomList($serverPid, $start = 0, $end = -1, $withScores=false) {
        $key = tt_create_rkey(array(self::FANTASY_FINISHING_ROOM_LIST_KEY, $serverPid));
        return $this->crossRedis->zRange($key, $start, $end, $withScores);
    }

    /**
     * @desc 在结算房间列表中移除指定房间ID
     * @param $serverPid
     * @param $roomId
     */
    public function remFinishingRoomList($serverPid, $roomId) {
        $key = tt_create_rkey(array(self::FANTASY_FINISHING_ROOM_LIST_KEY, $serverPid));
        $this->crossRedis->zRem($key, $roomId);
    }

    /**
     * @desc 设置房间自动创建重试次数
     * @param $roomId
     * @return int
     */
    public function setRoomAutoCreateFailNum($roomId){
        $key = tt_create_rkey(array(self::FANTASY_ROOM_AUTO_CREATE_FAIL_NUM_KEY, $roomId));

        return $this->crossRedis->rawIncr($key);
    }
}
