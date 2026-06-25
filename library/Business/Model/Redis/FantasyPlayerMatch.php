<?php
class Model_Redis_FantasyPlayerMatch extends Model_Redis_CrossBase {


    const FANTASY_ROOM_MATCH_PLAYER_LIST_KEY               = 'fantasy_room_match_player_list';//(原 room_match_player_list)
    const FANTASY_ROOM_EXTRA_MATCH_PLAYER_LIST_KEY         = 'fantasy_room_extra_match_player_list';//额外下注(原 room_extra_match_player_list)
    const FANTASY_QUICK_MATCH_LIST_KEY                     = 'fantasy_quick_match_list';//快速下注玩家列表(原 quick_match_list)
    const FANTASY_UN_CREATE_MATCH_LIST_KEY                 = 'fantasy_un_create_match_list';//玩家尚未投注列表(原 un_create_match_list)
    const FANTASY_PLAYER_MATCH_BATCH_ID_KEY                = 'fantasy_player_match_batch_id';
    const FANTASY_ROOM_MATCH_LIST_KEY                      = 'fantasy_room_match_list';//原 room_match_list
    const FANTASY_PLAYER_MATCH_KEY                         = 'fantasy_player_match';//原 player_match
    const FANTASY_PLAYER_MATCH_TEAM_ROOM_LIST_KEY          = 'fantasy_player_match_team_room_list';//新增玩家参与比赛信息(原 player_match_team_room)
    const FANTASY_ROOM_MATCH_BATCH_NO_LIST_KEY             = 'fantasy_room_match_batch_no_list';//player_match_id  和 batch_id num 对应关系(原 room_match_batch_no_list)
    const FANTASY_PLAYER_MATCH_BATCH_NO_TEAM_ROOM_LIST_KEY = 'fantasy_player_match_batch_no_team_room_list';//房间阵容下注列表(原 player_match_batch_no_team_room)
    const FANTASY_DAY_JOIN_PLAYER_LIST_KEY                 = 'fantasy_day_join_player_list';//(原 day_join_player_list)

    /**
     * @desc 获取新的id
     * @return int
     */
    public function getNewPlayerMatchId() {
        return $this->getCreateId(self::FANTASY_PLAYER_MATCH_KEY);
    }

    /**
     * @desc 获取玩家比赛信息
     * @param $id
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerMatchInfo($id, $fields = array()){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_MATCH_KEY, $id));
        if ($fields) {
            $result = $this->crossRedis->hMGet($key, $fields);
        } else {
            $result = $this->crossRedis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @param $ids
     * @param $fields
     * @return array
     * @throws Exception
     */
    public function getPlayerMatchInfos($ids, $fields) {
        $keys = [];
        foreach ($ids as $id) {
            $keys[] = tt_create_rkey(array(self::FANTASY_PLAYER_MATCH_KEY, $id));
        }
        return $this->crossRedis->pipeline($keys, 'hMGet', $fields);
    }

    /**
     * @desc    设置玩家比赛信息
     * @param   $id      int      ID
     * @param   $data    array    要设置的信息
     * @param   $expireAt     int      有效期
     */
    public function setPlayerMatchInfo($id, $data, $expireAt=0){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_MATCH_KEY, $id));

        if(!empty($data)) {
            $this->crossRedis->hMSet($key, $data);
        }

        if (!empty($expireAt)){
            $this->crossRedis->expireAt($key, $expireAt);
        }
    }

    /**
     * @desc 获取当前玩家参与某个房间总次数
     * @param $roomId
     * @param $serverPlayerId
     * @return int
     */
    public function getRoomMatchScoreByPlayerId($roomId, $serverPlayerId) {
        $key = tt_create_rkey(array(self::FANTASY_ROOM_MATCH_PLAYER_LIST_KEY, $roomId));
        return (int)$this->crossRedis->zScore($key, $serverPlayerId);
    }

    /**
     * @desc 更新玩家参与指定房间总次数
     * @param $roomId
     * @param $serverPlayerId
     * @param $matchNum
     */
    public function addRoomMatchPlayerMatchNum($roomId, $serverPlayerId, $matchNum){
        $key = tt_create_rkey(array(self::FANTASY_ROOM_MATCH_PLAYER_LIST_KEY, $roomId));
        $this->crossRedis->zIncrBy($key, $matchNum, $serverPlayerId);
    }

    /**
     * @desc
     * @param $roomId
     * @param int $start
     * @param int $end
     * @param bool $withScore
     * @return array|void
     */
    public function getRoomMatchPlayerList($roomId, $start = 0, $end = -1 , $withScore = false){
        $key = tt_create_rkey(array(self::FANTASY_ROOM_MATCH_PLAYER_LIST_KEY, $roomId));
        return $this->crossRedis->zRevRange($key , $start, $end, $withScore);
    }

    /**
     * @desc 移除玩家参与房间列表
     * @param $roomId
     * @param $serverPlayerId
     */
    public function remRoomMatchPlayerMatchNum($roomId, $serverPlayerId){
        $key = tt_create_rkey(array(self::FANTASY_ROOM_MATCH_PLAYER_LIST_KEY, $roomId));
        $this->crossRedis->zRem($key, $serverPlayerId);
    }

    /**
     * @desc 获取当前玩家参与某个房间额外下注信息总次数
     * @param $roomId
     * @param $serverPlayerId
     * @return int
     */
    public function getRoomExtraMatchScoreByPlayerId($roomId, $serverPlayerId) {
        $key = tt_create_rkey(array(self::FANTASY_ROOM_EXTRA_MATCH_PLAYER_LIST_KEY, $roomId));
        return (int)$this->crossRedis->zScore($key, $serverPlayerId);
    }

    /**
     * @desc 更新玩家参与房间额外下注总次数
     * @param $roomId
     * @param $serverPlayerId
     * @param $extraMatchNum
     * @param $expireAt
     */
    public function addRoomExtraMatchPlayerMatchNum($roomId, $serverPlayerId, $extraMatchNum, $expireAt=0){
        $key = tt_create_rkey(array(self::FANTASY_ROOM_EXTRA_MATCH_PLAYER_LIST_KEY, $roomId));
        $this->crossRedis->zIncrBy($key, $extraMatchNum, $serverPlayerId);

        if (!empty($expireAt)){
            $this->crossRedis->expireAt($key, $expireAt);
        }
    }

    /**
     * @desc 删除快速下注玩家列表中指定玩家ID
     * @param $serverPlayerId
     */
    public function remQuickMatchList($serverPlayerId) {
        $key = tt_create_rkey(array(self::FANTASY_QUICK_MATCH_LIST_KEY));
        $this->crossRedis->sRem($key, $serverPlayerId);
    }

    /**
     * @desc 玩家尚未投注列表
     * @param $serverPlayerId
     * @return bool
     */
    public function getPlayerUnCreateMatch($serverPlayerId) {
        $key = tt_create_rkey(array(self::FANTASY_UN_CREATE_MATCH_LIST_KEY));
        return $this->crossRedis->sIsMember($key, $serverPlayerId);
    }

    /**
     * @desc 删除玩家尚未投注玩家列表中指定玩家ID
     * @param $serverPlayerId
     */
    public function remUnCreateMatchList($serverPlayerId) {
        $key = tt_create_rkey(array(self::FANTASY_UN_CREATE_MATCH_LIST_KEY));
        $this->crossRedis->sRem($key, $serverPlayerId);
    }

    /**
     * @desc 获取比赛批次id
     * @return bool
     */
    public function getPlayerMatchBatchId() {
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_MATCH_BATCH_ID_KEY));
        return $this->crossRedis->rawIncr($key);
    }

    /**
     * @desc 新增玩家参与比赛信息列表
     * @param $bigServerId
     * @param $playerId
     * @param $roomId
     * @param $teamId
     * @param $matchId
     * @param $score
     * @param $expireAt
     */
    public function addPlayerMatchTeamRoomList($bigServerId, $playerId, $roomId, $teamId, $matchId, $score, $expireAt){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_MATCH_TEAM_ROOM_LIST_KEY, $bigServerId, $playerId, $roomId, $teamId));
        //新增玩家参与比赛信息
        $this->crossRedis->zAdd($key, $score, $matchId);

        if (!empty($expireAt)){
            $this->crossRedis->expireAt($key, $expireAt);
        }
    }

    /**
     * @desc 获取玩家参与比赛信息列表
     * @param $bigServerId
     * @param $playerId
     * @param $roomId
     * @param $teamId
     * @param int $start
     * @param int $end
     * @param bool $withScore
     * @return array|void
     */
    public function getPlayerMatchTeamRoomList($bigServerId, $playerId, $roomId, $teamId, $start=0, $end=-1, $withScore = false){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_MATCH_TEAM_ROOM_LIST_KEY, $bigServerId, $playerId, $roomId, $teamId));
        return $this->crossRedis->zRange($key, $start, $end, $withScore);
    }

    /**
     * @desc 获取玩家参与比赛数量
     * @param $bigServerId
     * @param $playerId
     * @param $roomId
     * @param $teamId
     * @return int
     */
    public function countPlayerMatchTeamRoom($bigServerId, $playerId, $roomId, $teamId){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_MATCH_TEAM_ROOM_LIST_KEY, $bigServerId, $playerId, $roomId, $teamId));
        return $this->crossRedis->zCard($key);
    }

    /**
     * @desc 删除玩家参与比赛信息列表
     * @param $bigServerId
     * @param $playerId
     * @param $roomId
     * @param $teamId
     */
    public function delPlayerMatchTeamRoomList($bigServerId, $playerId, $roomId, $teamId){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_MATCH_TEAM_ROOM_LIST_KEY, $bigServerId, $playerId, $roomId, $teamId));
        $this->crossRedis->delete($key);
    }

    /**
     * @desc 移除玩家参与比赛信息列表
     * @param $bigServerId
     * @param $playerId
     * @param $roomId
     * @param $teamId
     * @param $matchId
     * @return int|void
     */
    public function remPlayerMatchTeamRoomList($bigServerId, $playerId, $roomId, $teamId, $matchId){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_MATCH_TEAM_ROOM_LIST_KEY, $bigServerId, $playerId, $roomId, $teamId));
        return $this->crossRedis->zRem($key, $matchId);
    }

    /**
     * @desc 新增房间参与玩家比赛id列表
     * @param $roomId
     * @param $matchId
     * @param $score
     * @param $expireAt
     */
    public function addRoomMatchList($roomId, $matchId, $score, $expireAt=0){
        $key = tt_create_rkey(array(self::FANTASY_ROOM_MATCH_LIST_KEY, $roomId));
        //redis新增房间参与信息
        $this->crossRedis->zAdd($key, $score, $matchId);

        if (!empty($expireAt)){
            $this->crossRedis->expireAt($key, $expireAt);
        }
    }

    /**
     * @desc 获取房间参与玩家比赛id列表
     * @param $roomId
     * @param int $start
     * @param int $end
     * @return array
     */
    public function getRoomMatchList($roomId, $start=0, $end=-1){
        $key = tt_create_rkey(array(self::FANTASY_ROOM_MATCH_LIST_KEY, $roomId));
        return $this->crossRedis->zRange($key, $start, $end);
    }

    /**
     * @desc 获取房间参与玩家比赛id列表
     * @param $roomId
     * @param int $start
     * @param int $end
     * @param bool $withScores
     * @return array|void
     */
    public function getRoomMatchRevList($roomId, $start=0, $end=-1, $withScores = false){
        $key = tt_create_rkey(array(self::FANTASY_ROOM_MATCH_LIST_KEY, $roomId));
        return $this->crossRedis->zRevRange($key, $start, $end, $withScores);
    }

    /**
     * @desc 移除房间参与玩家比赛id列表
     * @param $roomId
     * @param $matchId
     */
    public function remRoomMatchList($roomId, $matchId){
        $key = tt_create_rkey(array(self::FANTASY_ROOM_MATCH_LIST_KEY, $roomId));
        $this->crossRedis->zRem($key, $matchId);
    }

    /**
     * @param $roomId
     * @return int
     */
    public function getRoomMatchCount($roomId) {
        $key = tt_create_rkey(array(self::FANTASY_ROOM_MATCH_LIST_KEY, $roomId));
        return $this->crossRedis->zCard($key);
    }

    /**
     * @param $roomId
     * @param $matchId
     * @return int
     */
    public function getRoomMatchRevRank($roomId, $matchId) {
        $key = tt_create_rkey(array(self::FANTASY_ROOM_MATCH_LIST_KEY, $roomId));
        return $this->crossRedis->zRevRank($key, $matchId);
    }

    /**
     * @desc 建立批次号和注数的对应关系
     * @param $batchId
     * @param $batchNo
     * @param $matchId
     * @param $expireAt
     */
    public function addRoomMatchBatchNoList($batchId, $batchNo, $matchId, $expireAt=0){
        $key = tt_create_rkey(array(self::FANTASY_ROOM_MATCH_BATCH_NO_LIST_KEY, $batchId));
        $this->crossRedis->hSet($key , $batchNo , $matchId);

        if (!empty($expireAt)){
            $this->crossRedis->expireAt($key, $expireAt);
        }
    }

    /**
     * @param $batchId
     * @return void
     */
    public function delRoomMatchBatchNoList($batchId){
        $key = tt_create_rkey(array(self::FANTASY_ROOM_MATCH_BATCH_NO_LIST_KEY, $batchId));
        $this->crossRedis->delete($key);
    }

    /**
     * @desc 添加房间阵容下注列表
     * @param $bigServerId
     * @param $playerId
     * @param $roomId
     * @param $teamId
     * @param $batchMember
     * @param $score
     * @param $expireAt
     */
    public function addPlayerMatchBatchNoTeamRoomList($bigServerId, $playerId, $roomId, $teamId, $batchMember, $score, $expireAt=0){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_MATCH_BATCH_NO_TEAM_ROOM_LIST_KEY, $bigServerId, $playerId, $roomId, $teamId));
        $this->crossRedis->zAdd($key, $score ,$batchMember);

        if (!empty($expireAt)){
            $this->crossRedis->expireAt($key, $expireAt);
        }
    }

    /**
     * @desc 获取房间阵容下注列表
     * @param $bigServerId
     * @param $playerId
     * @param $roomId
     * @param $teamId
     * @return array|void
     */
    public function getPlayerMatchBatchNoTeamRoomList($bigServerId, $playerId, $roomId, $teamId){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_MATCH_BATCH_NO_TEAM_ROOM_LIST_KEY, $bigServerId, $playerId, $roomId, $teamId));
        return $this->crossRedis->zRange($key , 0, -1);
    }

    /**
     * @desc 删除房间阵容下注列表
     * @param $bigServerId
     * @param $playerId
     * @param $roomId
     * @param $teamId
     * @return array|void
     */
    public function delPlayerMatchBatchNoTeamRoomList($bigServerId, $playerId, $roomId, $teamId){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_MATCH_BATCH_NO_TEAM_ROOM_LIST_KEY, $bigServerId, $playerId, $roomId, $teamId));
        $this->crossRedis->delete($key);
    }

    /**
     * @desc 移除房间阵容下注列表
     * @param $bigServerId
     * @param $playerId
     * @param $roomId
     * @param $teamId
     * @param $batchMember
     */
    public function remPlayerMatchBatchNoTeamRoomList($bigServerId, $playerId, $roomId, $teamId, $batchMember){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_MATCH_BATCH_NO_TEAM_ROOM_LIST_KEY, $bigServerId, $playerId, $roomId, $teamId));
        $this->crossRedis->zRem($key, $batchMember);
    }

    /**
     * @desc 下注玩家列表
     * @param $roomId
     * @param $serverPlayerId
     * @param $date
     * @param $mod
     * @apram $expire
     */
    public function addDayJoinPlayerList($roomId, $serverPlayerId, $date, $mod, $expire){
        $key = tt_create_rkey(array(self::FANTASY_DAY_JOIN_PLAYER_LIST_KEY, $date, $mod));
        $this->crossRedis->zAdd($key, $roomId, $serverPlayerId);
        $this->crossRedis->expire($key, $expire);
    }
}
