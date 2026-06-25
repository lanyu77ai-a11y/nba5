<?php
class Model_Redis_AnnualAwards extends Model_Redis_CrossBase {

    const PLAYER_ANNUAL_AWARDS_VOTE_KEY = 'player_annual_awards_vote';//玩家年度颁奖典礼投票表
    const PLAYER_ANNUAL_AWARDS_TASK_KEY = 'player_annual_awards_task';//玩家年度颁奖典礼人气奖励信息
    const ANNUAL_AWARDS_PLAYER_INFO_KEY = 'annual_awards_player_info';//玩家信息
    const ANNUAL_AWARDS_PLAYER_RANK_KEY = 'annual_awards_player_rank';//年度颁奖典礼玩家投票排名
    const ANNUAL_AWARDS_CARD_RANK_KEY   = 'annual_awards_card_rank';//年度颁奖典礼卡牌排名
    const ANNUAL_AWARDS_CARD_VOTE_KEY   = 'annual_awards_card_vote';//年度颁奖典礼卡牌投票表
    const ANNUAL_AWARDS_VOTE_KEY        = 'annual_awards_vote';//年度颁奖典礼投票表

    /**
     * @desc    获取玩家信息
     * @param   $bigServerId      int  大区ID
     * @param   $playerId      int  玩家ID
     * @return  array|bool|int|string
     */
    public function getPlayerInfo($bigServerId, $playerId){
        $key = tt_create_rkey(array(self::ANNUAL_AWARDS_PLAYER_INFO_KEY, $bigServerId, $playerId));

        $result = $this->crossRedis->get($key, true);
        return $result;
    }

    /**
     * @desc    设置玩家关卡信息
     * @param   $bigServerId      int  大区ID
     * @param   $playerId      int      玩家ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerInfo($bigServerId, $playerId, $data, $ttl){
        $key = tt_create_rkey(array(self::ANNUAL_AWARDS_PLAYER_INFO_KEY, $bigServerId, $playerId));

        if(!empty($data)) {
            $this->crossRedis->set($key, $data, true);
        }
        $this->crossRedis->expire($key, $ttl);
    }

    /**
     * @desc 获取玩家年度颁奖典礼投票信息
     * @param $bigServerId     int 大区ID
     * @param $playerId     int 玩家id
     * @param $activityId   int 活动ID
     * @param $period
     * @param $typeId
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerAnnualAwardsVoteInfo($bigServerId, $playerId, $activityId, $period, $typeId, $fields = array()) {
        $key = tt_create_rkey(array(self::PLAYER_ANNUAL_AWARDS_VOTE_KEY, $bigServerId, $playerId, $activityId, $period, $typeId));
        if ($fields) {
            $result = $this->crossRedis->hMGet($key, $fields);
        } else {
            $result = $this->crossRedis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc 设置玩家年度颁奖典礼投票信息
     * @param $bigServerId     int 大区ID
     * @param $playerId     int 玩家id
     * @param $activityId   int 活动ID
     * @param $period
     * @param $typeId
     * @param array $data
     * @param $expireTime
     */
    public function setPlayerAnnualAwardsVoteInfo($bigServerId, $playerId, $activityId, $period, $typeId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ANNUAL_AWARDS_VOTE_KEY, $bigServerId, $playerId, $activityId, $period, $typeId));

        if(!empty($data)) {
            $this->crossRedis->hMSet($key, $data);
        }

        $this->crossRedis->expireAt($key, $expireTime);
    }

    /**
     * @desc 设置玩家年度颁奖典礼投票信息
     * @param $bigServerId     int 大区ID
     * @param $playerId     int 玩家id
     * @param $activityId   int 活动ID
     * @param $period
     * @param $typeId
     * @param array $data
     * @param $expireTime
     */
    public function reloadPlayerAnnualAwardsVoteInfo($bigServerId, $playerId, $activityId, $period, $typeId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ANNUAL_AWARDS_VOTE_KEY, $bigServerId, $playerId, $activityId, $period, $typeId));

        if(!empty($data)) {
            $this->crossRedis->hMSet($key, $data);
        }

        $this->crossRedis->expireAt($key, $expireTime);
    }

    /**
     * @desc 计数玩家年度颁奖典礼投票信息
     * @param $bigServerId
     * @param $playerId
     * @param $activityId
     * @param $period
     * @param $typeId
     * @param $hashKeys
     * @param $expireTime
     */
    public function hIncrByPlayerAnnualAwardsVoteInfo($bigServerId, $playerId, $activityId, $period, $typeId, $hashKeys, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ANNUAL_AWARDS_VOTE_KEY, $bigServerId, $playerId, $activityId, $period, $typeId));

        foreach ($hashKeys as $k => $v) {
            $this->crossRedis->hIncrBy($key, $k, $v);
        }

        $this->crossRedis->expireAt($key, $expireTime);
    }

    /**
     * @desc @desc 获取年度颁奖典礼玩家投票排名
     * @param $activityId
     * @param $period
     * @param $serverGroupStr
     * @param $typeId
     * @param int $start
     * @param int $end
     * @return array|void
     */
    public function getAnnualAwardsPlayerRank($activityId, $period, $serverGroupStr, $typeId, $start=0, $end=-1){
        $key = tt_create_rkey(array(self::ANNUAL_AWARDS_PLAYER_RANK_KEY, $activityId, $period, $serverGroupStr, $typeId));
        return $this->crossRedis->zRange($key , $start, $end);
    }

    /**
     * @desc 设置年度颁奖典礼玩家投票排名
     * @param $bigServerId
     * @param $playerId
     * @param $activityId
     * @param $period
     * @param $serverGroupStr
     * @param $typeId
     * @param $playerRankScore
     * @param int $expireTime
     * @return bool
     */
    public function setAnnualAwardsPlayerRank($bigServerId, $playerId, $activityId, $period, $serverGroupStr, $typeId, $playerRankScore, $expireTime=0) {
        $key = tt_create_rkey(array(self::ANNUAL_AWARDS_PLAYER_RANK_KEY, $activityId, $period, $serverGroupStr, $typeId));
        $this->crossRedis->zAdd($key, $playerRankScore, $bigServerId.':'.$playerId);

        if (!empty($expireTime)){
            $this->crossRedis->expire($key, $expireTime);
        }

        return true;
    }

    /**
     * @desc 获取年度颁奖典礼玩家投票排名key
     * @param $activityId
     * @param $period
     * @param $serverGroupStr
     * @param $typeId
     * @return string
     */
    public function getAnnualAwardsPlayerRankKey($activityId, $period, $serverGroupStr, $typeId){
        return tt_create_rkey(array(self::ANNUAL_AWARDS_PLAYER_RANK_KEY, $activityId, $period, $serverGroupStr, $typeId));
    }

    /**
     * @desc 获取年度颁奖典礼卡牌排名总数
     * @param $activityId
     * @param $period
     * @param $serverGroupStr
     * @param $typeId
     * @return int
     */
    public function getAnnualAwardsCardRankCount($activityId, $period, $serverGroupStr, $typeId){
        $key = tt_create_rkey(array(self::ANNUAL_AWARDS_CARD_RANK_KEY, $activityId, $period, $serverGroupStr, $typeId));
        return $this->crossRedis->zCard($key);
    }

    /**
     * @desc 获取年度颁奖典礼卡牌排名
     * @param $activityId
     * @param $period
     * @param $serverGroupStr
     * @param $typeId
     * @param int $start
     * @param int $end
     * @return array|void
     */
    public function getAnnualAwardsCardRank($activityId, $period, $serverGroupStr, $typeId, $start=0, $end=-1){
        $key = tt_create_rkey(array(self::ANNUAL_AWARDS_CARD_RANK_KEY, $activityId, $period, $serverGroupStr, $typeId));
        return $this->crossRedis->zRange($key , $start, $end , true);
    }

    /**
     * @desc 设置年度颁奖典礼卡牌排名
     * @param $activityId
     * @param $period
     * @param $serverGroupStr
     * @param $typeId
     * @param $cardId
     * @param $rank
     * @param int $expireTime
     * @return int|void
     */
    public function setAnnualAwardsCardRank($activityId, $period, $serverGroupStr, $typeId, $cardId, $rank, $expireTime){
        $key = tt_create_rkey(array(self::ANNUAL_AWARDS_CARD_RANK_KEY, $activityId, $period, $serverGroupStr, $typeId));
        $res = $this->crossRedis->zAdd($key, $rank, $cardId);

        $this->crossRedis->expire($key, $expireTime);

        return $res;
    }


    /**
     * @desc 获取年度颁奖典礼卡牌投票信息
     * @param $activityId
     * @param $period
     * @param $serverGroupStr
     * @param $typeId
     * @param $cardId
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getAnnualAwardsCardVoteInfo($activityId, $period, $serverGroupStr, $typeId, $cardId, $fields = array()) {
        $key = tt_create_rkey(array(self::ANNUAL_AWARDS_CARD_VOTE_KEY, $activityId, $period, $serverGroupStr, $typeId, $cardId));
        if ($fields) {
            $result = $this->crossRedis->hMGet($key, $fields);
        } else {
            $result = $this->crossRedis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc 设置年度颁奖典礼卡牌投票信息
     * @param $activityId
     * @param $period
     * @param $serverGroupStr
     * @param $typeId
     * @param $cardId
     * @param $data
     * @param int $expireTime
     */
    public function setAnnualAwardsCardVoteInfo($activityId, $period, $serverGroupStr, $typeId, $cardId, $data, $expireTime=0) {
        $key = tt_create_rkey(array(self::ANNUAL_AWARDS_CARD_VOTE_KEY, $activityId, $period, $serverGroupStr, $typeId, $cardId));

        if(!empty($data)) {
            $this->crossRedis->hMSet($key, $data);
        }

        if (!empty($expireTime)){
            $this->crossRedis->expire($key, $expireTime);
        }
    }

    /**
     * @desc 计数年度颁奖典礼卡牌投票信息
     * @param $activityId
     * @param $period
     * @param $serverGroupStr
     * @param $typeId
     * @param $cardId
     * @param $hashKeys
     * @param $expireTime
     */
    public function hIncrByAnnualAwardsCardVoteInfo($activityId, $period, $serverGroupStr, $typeId, $cardId, $hashKeys, $expireTime) {
        $key = tt_create_rkey(array(self::ANNUAL_AWARDS_CARD_VOTE_KEY, $activityId, $period, $serverGroupStr, $typeId, $cardId));

        foreach ($hashKeys as $k => $v) {
            $this->crossRedis->hIncrBy($key, $k, $v);
        }

        $this->crossRedis->expire($key, $expireTime);
    }

    /**
     * @desc 获取玩家年度颁奖典礼人气奖励信息
     * @param $bigServerId     int 大区ID
     * @param $playerId     int 玩家id
     * @param $activityId   int 活动ID
     * @param $period
     * @param $taskId
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerAnnualAwardsTaskInfo($bigServerId, $playerId, $activityId, $period, $taskId, $fields = array()) {
        $key = tt_create_rkey(array(self::PLAYER_ANNUAL_AWARDS_TASK_KEY, $bigServerId, $playerId, $activityId, $period, $taskId));

        if ($fields) {
            $result = $this->crossRedis->hMGet($key, $fields);
        } else {
            $result = $this->crossRedis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc 设置玩家年度颁奖典礼人气奖励信息
     * @param $bigServerId     int 大区ID
     * @param $playerId     int 玩家id
     * @param $activityId   int 活动ID
     * @param $period
     * @param $taskId
     * @param array $data
     * @param $expireTime
     */
    public function setPlayerAnnualAwardsTaskInfo($bigServerId, $playerId, $activityId, $period, $taskId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ANNUAL_AWARDS_TASK_KEY, $bigServerId, $playerId, $activityId, $period, $taskId));

        if(!empty($data)) {
            $this->crossRedis->hMSet($key, $data);
        }

        $this->crossRedis->expireAt($key, $expireTime);
    }

    /**
     * @desc 重载玩家年度颁奖典礼人气奖励信息
     * @param $bigServerId     int 大区ID
     * @param $playerId     int 玩家id
     * @param $activityId   int 活动ID
     * @param $period
     * @param $taskId
     * @param array $data
     * @param $expireTime
     */
    public function reloadPlayerAnnualAwardsTaskInfo($bigServerId, $playerId, $activityId, $period, $taskId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ANNUAL_AWARDS_TASK_KEY, $bigServerId, $playerId, $activityId, $period, $taskId));

        if(!empty($data)) {
            $this->crossRedis->hMSet($key, $data);
        }

        $this->crossRedis->expireAt($key, $expireTime);
    }

    /**
     * @desc 获取年度颁奖典礼投票信息
     * @param $activityId
     * @param $period
     * @param $serverGroupStr
     * @param $typeId
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getAnnualAwardsVoteInfo($activityId, $period, $serverGroupStr, $typeId, $fields = array()) {
        $key = tt_create_rkey(array(self::ANNUAL_AWARDS_VOTE_KEY, $activityId, $period, $serverGroupStr, $typeId));

        if ($fields) {
            $result = $this->crossRedis->hMGet($key, $fields);
        } else {
            $result = $this->crossRedis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc 设置年度颁奖典礼投票信息
     * @param $activityId
     * @param $period
     * @param $serverGroupStr
     * @param $typeId
     * @param $data
     * @param int $expireTime
     */
    public function setAnnualAwardsVoteInfo($activityId, $period, $serverGroupStr, $typeId, $data, $expireTime=0) {
        $key = tt_create_rkey(array(self::ANNUAL_AWARDS_VOTE_KEY, $activityId, $period, $serverGroupStr, $typeId));

        if(!empty($data)) {
            $this->crossRedis->hMSet($key, $data);
        }

        if (!empty($expireTime)){
            $this->crossRedis->expire($key, $expireTime);
        }
    }

    /**
     * @desc 计数年度颁奖典礼投票信息
     * @param $activityId
     * @param $period
     * @param $serverGroupStr
     * @param $typeId
     * @param $hashKeys
     * @param $expireTime
     */
    public function hIncrByAnnualAwardsVoteInfo($activityId, $period, $serverGroupStr, $typeId, $hashKeys, $expireTime) {
        $key = tt_create_rkey(array(self::ANNUAL_AWARDS_VOTE_KEY, $activityId, $period, $serverGroupStr, $typeId));

        foreach ($hashKeys as $k => $v) {
            $this->crossRedis->hIncrBy($key, $k, $v);
        }

        $this->crossRedis->expire($key, $expireTime);
    }

    /**
     * 获取指定排行数据
     * @param $key
     * @param $start
     * @param $end
     * @param bool $withScores
     * @return array|void
     */
    public function zRevRange($key, $start, $end, $withScores = true) {
        return $this->crossRedis->zRevRange($key, $start, $end, $withScores);
    }

    /**
     * @param $key
     * @param $playerId
     * @return float
     */
    public function zScore($key, $playerId) {
        return $this->crossRedis->zScore($key, $playerId);
    }

}
