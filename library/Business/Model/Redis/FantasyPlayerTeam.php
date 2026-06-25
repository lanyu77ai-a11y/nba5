<?php
class Model_Redis_FantasyPlayerTeam extends Model_Redis_CrossBase {

    const FANTASY_PLAYER_TEAM_KEY                      = 'fantasy_player_team';//玩家队伍表(原 player_team)
    const FANTASY_PLAYER_TEAM_INDEX_LIST_KEY           = 'fantasy_player_team_index_list';//(原 player_team_index_list)
    const FANTASY_PLAYER_DAY_TIMES_KEY                 = 'fantasy_player_day_times';
    const FANTASY_PLAYER_TEAM_ROOM_LIST_KEY            = 'fantasy_player_team_room_list';//玩家阵容参与房间列表(原 player_team_room_list)
    const FANTASY_PLAYER_TEAM_FORMATION_LIST_KEY       = 'fantasy_player_team_formation_list';//阵容是否已经存在:同比赛(包含多个)，同阵容
    const FANTASY_PLAYER_ROOM_TEAM_LIST_KEY            = 'fantasy_player_room_team_list';//玩家房间使用阵容列表(原 player_room_team_list)
    const FANTASY_PLAYER_TEAM_LIST_KEY                 = 'fantasy_player_team_list';//(原 player_team_list)
    const FANTASY_PLAYER_RECOMMEND_TEAM_INDEX_LIST_KEY = 'fantasy_player_recommend_team_index_list';//(原 player_recommend_team_index_list)
    const FANTASY_PLAYER_RECOMMEND_TEAM_KEY            = 'fantasy_player_recommend_team';//玩家推荐阵容表(原 player_recommend_team)

    /**
     * @desc 获取新的id
     * @return int
     */
    public function getNewPlayerTeamId() {
        return $this->getCreateId(self::FANTASY_PLAYER_TEAM_KEY);
    }


    /**
     * @desc 获取玩家队伍信息
     * @param $id
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerTeamInfo($id, $fields = array()){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_TEAM_KEY, $id));
        if ($fields) {
            $result = $this->crossRedis->hMGet($key, $fields);
        } else {
            $result = $this->crossRedis->hGetAll($key);
        }
        return $result;
    }

    public function getPlayerTeamInfos($ids, $fields){
        $keys = [];
        foreach ($ids as $id) {
            $keys[] = tt_create_rkey(array(self::FANTASY_PLAYER_TEAM_KEY, $id));
        }
        return $this->crossRedis->pipeline($keys, 'hMGet', $fields);
    }

    /**
     * @desc    设置玩家队伍信息
     * @param   $id      int      ID
     * @param   $data    array    要设置的信息
     * @param   $expireAt     int      有效期
     */
    public function setPlayerTeamInfo($id, $data, $expireAt=0){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_TEAM_KEY, $id));

        if(!empty($data)) {
            $this->crossRedis->hMSet($key, $data);
        }
        if (!empty($expireAt)){
            $this->crossRedis->expireAt($key, $expireAt);
        }
    }

    /**
     * @desc 获取玩家阵容次数
     * @param $bigServerId
     * @param $playerId
     * @param $teamIndexId
     * @return int
     */
    public function getPlayerTeamIndexCount($bigServerId, $playerId, $teamIndexId) {
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_TEAM_INDEX_LIST_KEY, $bigServerId, $playerId, $teamIndexId));
        return $this->crossRedis->zCard($key);
    }

    /**
     * @desc 设置玩家阵容次数
     * @param $bigServerId
     * @param $playerId
     * @param $teamIndexId
     * @param $teamId
     * @param $score
     * @param $ttl
     */
    public function zIncrByPlayerTeamIndex($bigServerId, $playerId, $teamIndexId, $teamId, $score, $ttl){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_TEAM_INDEX_LIST_KEY, $bigServerId, $playerId, $teamIndexId));
        $this->crossRedis->zIncrBy($key, $score, $teamId);
        $this->crossRedis->expireAt($key, $ttl);
    }

    /**
     * @desc 获取玩家阵容列表
     * @param $bigServerId
     * @param $playerId
     * @param $teamIndexId
     * @return array|void
     */
    public function getPlayerTeamIndexList($bigServerId, $playerId, $teamIndexId){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_TEAM_INDEX_LIST_KEY, $bigServerId, $playerId, $teamIndexId));
        return $this->crossRedis->zRevRange($key, 0, -1);
    }


    /**
     * @desc 获取玩家阵容
     * @param $bigServerId
     * @param $playerId
     * @param $teamIndexId
     * @param $formation
     * @return int
     */
    public function getPlayerTeamFormationTeamId($bigServerId, $playerId, $teamIndexId, $formation) {
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_TEAM_FORMATION_LIST_KEY, $bigServerId, $playerId, $teamIndexId));
        return $this->crossRedis->zScore($key, $formation);
    }

    /**
     * @desc 添加玩家队伍列表
     * @param $bigServerId
     * @param $playerId
     * @param $teamIndexId
     * @param $teamId
     * @param $formation
     * @param $expireAt int 有效期
     */
    public function addPlayerTeamFormationList($bigServerId, $playerId, $teamIndexId, $teamId, $formation, $expireAt) {
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_TEAM_FORMATION_LIST_KEY, $bigServerId, $playerId, $teamIndexId));
        $this->crossRedis->zAdd($key, $teamId, $formation);

        $this->crossRedis->expireAt($key, $expireAt);
    }

    /**
     * @desc 获取玩家每日信息
     * @param $bigServerId
     * @param $playerId
     * @param $day
     * @param $field
     * @return int
     */
    public function getPlayerDayTimes($bigServerId, $playerId, $day, $field){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_DAY_TIMES_KEY, $bigServerId, $playerId, $day));
        return (int)$this->crossRedis->hGet($key, $field);
    }

    /**
     * @desc 获取玩家阵容参与房间列表
     * @param $bigServerId
     * @param $playerId
     * @param $teamId
     * @return array|void
     */
    public function getPlayerRoomListByTeamId($bigServerId, $playerId, $teamId){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_TEAM_ROOM_LIST_KEY, $bigServerId, $playerId, $teamId));
        return $this->crossRedis->zRange($key, 0, -1);
    }

    /**
     * @desc 获取玩家阵容参与房间列表(倒序)
     * @param $bigServerId
     * @param $playerId
     * @param $teamId
     * @param int $start
     * @param int $end
     * @param bool $withScores
     * @return array|void
     */
    public function getRevPlayerRoomListByTeamId($bigServerId, $playerId, $teamId, $start=0, $end=-1, $withScores=false){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_TEAM_ROOM_LIST_KEY, $bigServerId, $playerId, $teamId));
        return $this->crossRedis->zRevRange($key, $start, $end, $withScores);
    }

    /**
     * @desc 获取玩家阵容所在房间id的分数
     * @param $bigServerId
     * @param $playerId
     * @param $teamId
     * @param $roomId
     * @return float
     */
    public function getPlayerTeamRoomIdScore($bigServerId, $playerId, $teamId, $roomId) {
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_TEAM_ROOM_LIST_KEY, $bigServerId, $playerId, $teamId));
        return (int)$this->crossRedis->zScore($key, $roomId);
    }

    /**
     * @desc 移除玩家阵容参与房间列表
     * @param $bigServerId
     * @param $playerId
     * @param $teamId
     * @param $roomId
     */
    public function remPlayerRoomListByTeamId($bigServerId, $playerId, $teamId, $roomId){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_TEAM_ROOM_LIST_KEY, $bigServerId, $playerId, $teamId));
        $this->crossRedis->zRem($key, $roomId);
    }

    /**
     * @desc 添加玩家阵容参与房间次数
     * @param $bigServerId
     * @param $playerId
     * @param $teamId
     * @param $roomId
     * @param $matchNum
     * @param $expireAt
     */
    public function addPlayerTeamRoomMatchNum($bigServerId, $playerId, $teamId, $roomId, $matchNum, $expireAt=0){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_TEAM_ROOM_LIST_KEY, $bigServerId, $playerId, $teamId));
        $this->crossRedis->zIncrBy($key, $matchNum, $roomId);

        if (!empty($expireAt)){
            $this->crossRedis->expireAt($key, $expireAt);
        }
    }

    /**
     * @desc 添加玩家阵容参与房间列表
     * @param $bigServerId
     * @param $playerId
     * @param $teamId
     * @param $roomId
     * @param $score
     * @param $expireAt
     */
    public function addPlayerTeamRoomList($bigServerId, $playerId, $teamId, $roomId, $score, $expireAt=0){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_TEAM_ROOM_LIST_KEY, $bigServerId, $playerId, $teamId));
        $this->crossRedis->zAdd($key, $score, $roomId);

        if (!empty($expireAt)){
            $this->crossRedis->expireAt($key, $expireAt);
        }
    }

    /**
     * @desc 添加玩家房间使用阵容次数
     * @param $bigServerId
     * @param $playerId
     * @param $roomId
     * @param $teamId
     * @param $matchNum
     * @param $expireAt
     */
    public function addPlayerRoomTeamMatchNum($bigServerId, $playerId, $roomId, $teamId, $matchNum, $expireAt=0){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_ROOM_TEAM_LIST_KEY, $bigServerId, $playerId, $roomId));
        $this->crossRedis->zIncrBy($key, $matchNum, $teamId);

        if (!empty($expireAt)){
            $this->crossRedis->expireAt($key, $expireAt);
        }
    }

    /**
     * @desc 获取玩家房间阵容列表
     * @param $bigServerId
     * @param $playerId
     * @param $roomId
     * @param $withScore
     * @return array|void
     */
    public function getPlayerRoomTeamRevList($bigServerId, $playerId, $roomId, $withScore = false){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_ROOM_TEAM_LIST_KEY, $bigServerId, $playerId, $roomId));
        return $this->crossRedis->zRevRange($key, 0, -1, $withScore);
    }

    /**
     * @desc 移除玩家房间阵容列表
     * @param $bigServerId
     * @param $playerId
     * @param $roomId
     * @param $teamId
     * @return array|void
     */
    public function remPlayerRoomTeamList($bigServerId, $playerId, $roomId, $teamId){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_ROOM_TEAM_LIST_KEY, $bigServerId, $playerId, $roomId));
        $this->crossRedis->zRem($key, $teamId);
    }

    /**
     * @desc 获取玩家房间阵容列表指定阵容分值
     * @param $bigServerId
     * @param $playerId
     * @param $roomId
     * @param $teamId
     * @return int
     */
    public function getPlayerRoomTeamListScore($bigServerId, $playerId, $roomId, $teamId){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_ROOM_TEAM_LIST_KEY, $bigServerId, $playerId, $roomId));
        return (int)$this->crossRedis->zScore($key, $teamId);
    }

    /**
     * @desc 设置球队次数
     * @param $bigServerId
     * @param $playerId
     * @param $teamId
     * @param $score
     * @param $ttl
     */
    public function zIncrByPlayerTeam($bigServerId, $playerId, $teamId, $score, $ttl){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_TEAM_LIST_KEY, $bigServerId, $playerId));
        $this->crossRedis->zIncrBy($key, $score, $teamId);
        $this->crossRedis->expireAt($key, $ttl);
    }

    /**
     * @desc
     * @param $bigServerId
     * @param $playerId
     * @param int $start
     * @param int $end
     * @return array|void
     */
    public function getPlayerTeamList($bigServerId, $playerId, $start = 0, $end = -1){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_TEAM_LIST_KEY, $bigServerId, $playerId));
        return $this->crossRedis->zRevRange($key, $start, $end);
    }

    /**
     * @param $bigServerId
     * @param $playerId
     * @param $temId
     */
    public function remPlayerTeamList($bigServerId, $playerId, $temId){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_TEAM_LIST_KEY, $bigServerId, $playerId));
        $this->crossRedis->zRem($key, $temId);
    }

    /**
     * @desc 获取推荐球队列表
     * @param $bigServerId
     * @param $playerId
     * @param $teamIndexId
     * @return array|void
     */
    public function getPlayerRecommendTeamIndexList($bigServerId, $playerId, $teamIndexId){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_RECOMMEND_TEAM_INDEX_LIST_KEY, $bigServerId, $playerId, $teamIndexId));
        return $this->crossRedis->zRevRange($key, 0, -1);
    }


    /**
     * @desc 获取玩家推荐阵容信息
     * @param $id
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerRecommendTeamInfo($id, $fields = array()){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_RECOMMEND_TEAM_KEY, $id));
        if ($fields) {
            $result = $this->crossRedis->hMGet($key, $fields);
        } else {
            $result = $this->crossRedis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家推荐阵容信息
     * @param   $id      int      ID
     * @param   $data    array    要设置的信息
     * @param   $ttl     int      有效期
     */
    public function setPlayerRecommendTeamInfo($id, $data, $ttl){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_RECOMMEND_TEAM_KEY, $id));

        if(!empty($data)) {
            $this->crossRedis->hMSet($key, $data);
        }
        $this->crossRedis->expireAt($key, $ttl);
    }
}
