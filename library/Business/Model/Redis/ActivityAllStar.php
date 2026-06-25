<?php
class Model_Redis_ActivityAllStar extends Model_Redis_Base {

    /**
     * 全明星玩家表
     */
    const TABLE_ALL_STAR = 'player_activity_all_star';

    /**
     * 全明星贡献奖励领取表
     */
    const TABLE_REWARD = 'player_activity_all_star_reward';

    /**
     * 投票阶段玩家阵容表
     */
    const TABLE_ALL_STAR_ROUND = 'player_activity_all_star_round';

    /**
     * 东/西部数据
     */
    const TABLE_DIVISION = 'activity_all_star_division';

    /**
     * 全明星评选结果
     * @var string
     */
    const TABLE_RESULT = 'activity_all_star_result';

    /**
     * 投票玩家列表(批次号:阶段:轮次)
     */
    const STAGE_VOTE_PLAYER_LIST = 'activity_all_star_vote_player_list';

    /**
     * 全明星玩家投票榜
     */
    const VOTE_RANK_LIST = 'activity_all_star_vote_rank_list';

    const PLAYER_ALL_STAR_PLAYER_INFO = 'activity_all_star_player_info';

    const SELECTION_RESULT_LIST = 'activity_all_star_selection_result_list';

    const SUBSTITUTE_VOTE_LIST = 'activity_all_star_substitute_rank_list';

    const SUBSTITUTE_FRESH_LIST = 'activity_all_star_substitute_fresh_list';

    const MATCH_INFO = 'activity_all_star_match_info';


    /**
     * @param $playerId
     * @param $batchNo
     * @param $fields
     * @return array|bool|int|string
     */
    public function getAllStarInfo($playerId, $activityId, $batchNo, $fields) {
        $key = tt_create_rkey(array(self::TABLE_ALL_STAR, $playerId, $activityId, $batchNo));
        return $this->redis->hMGet($key, $fields);
    }

    /**
     * @param $playerId
     * @param $activityId
     * @param $batchNo
     * @param $fields
     * @param $expireTime
     */
    public function setAllStarInfo($playerId, $activityId, $batchNo, $fields, $expireTime) {
        $key = tt_create_rkey(array(self::TABLE_ALL_STAR, $playerId, $activityId, $batchNo));
        $this->redis->hMSet($key, $fields);
        $this->redis->expire($key, $expireTime);
    }

    /**
     * @param $playerId
     * @param $activityId
     * @param $batchNo
     * @param $fields
     */
    public function incrByInfo($playerId, $activityId, $batchNo, $fields, $expireTime) {
        $key = tt_create_rkey(array(self::TABLE_ALL_STAR, $playerId, $activityId, $batchNo));
        foreach ($fields as $field => $value) {
            $this->redis->hIncrBy($key, $field, $value);
        }
        $this->redis->expire($key, $expireTime);
    }

    /**
     * @param $playerId
     * @param $activityId
     * @param $batchNo
     * @param $rewardId
     * @param $fields
     * @param $expireTime
     */
    public function setPlayerRewardInfo($playerId, $activityId, $batchNo, $rewardId, $fields, $expireTime) {
        $key = tt_create_rkey(array(self::TABLE_REWARD, $playerId, $activityId, $batchNo, $rewardId));
        $this->redis->hMSet($key, $fields);
        $this->redis->expire($key, $expireTime);
    }

    /**
     * @param $playerId
     * @param $batchNo
     * @param $activityId
     * @param $rewardId
     * @param $fields
     * @return array|bool|int|string
     */
    public function getPlayerRewardInfo($playerId, $activityId, $batchNo, $rewardId, $fields) {
        $key = tt_create_rkey(array(self::TABLE_REWARD, $playerId, $activityId, $batchNo, $rewardId));
        return $this->redis->hMGet($key, $fields);
    }

    /**
     * @param $bigServerId
     * @param $playerId
     * @param $activityId
     * @param $batchNo
     * @param $stage
     * @param $round
     * @param $fields
     * @return array|bool|int|string
     */
    public function getRoundInfo($bigServerId, $playerId, $activityId, $batchNo, $stage, $round, $fields) {
        $key = tt_create_rkey(array(self::TABLE_ALL_STAR_ROUND, $bigServerId, $playerId, $activityId, $batchNo, $stage, $round));
        return $this->crossRedis->hMGet($key, $fields);
    }

    /**
     * @param $bigServerId
     * @param $playerId
     * @param $activityId
     * @param $batchNo
     * @param $stage
     * @param $round
     * @param $fields
     * @param $expireTime
     */
    public function setRoundInfo($bigServerId, $playerId, $activityId, $batchNo, $stage, $round, $fields, $expireTime) {
        $key = tt_create_rkey(array(self::TABLE_ALL_STAR_ROUND, $bigServerId, $playerId, $activityId, $batchNo, $stage, $round));
        $this->crossRedis->hMSet($key, $fields);
        $this->crossRedis->expire($key, $expireTime);
    }

    /**
     * @param $bigServerId
     * @param $playerId
     * @param $activityId
     * @param $batchNo
     * @param $stage
     * @param $round
     * @param $fields
     * @param $expireTime
     */
    public function incrByRoundInfo($bigServerId, $playerId, $activityId, $batchNo, $stage, $round, $fields, $expireTime = 0) {
        $key = tt_create_rkey(array(self::TABLE_ALL_STAR_ROUND, $bigServerId, $playerId, $activityId, $batchNo, $stage, $round));
        foreach ($fields as $field => $value) {
            $this->crossRedis->hIncrBy($key, $field, $value);
        }
        if ($expireTime) {
            $this->crossRedis->expire($key, $expireTime);
        }
    }

    /**
     * @param $bigServerId
     * @param $playerId
     * @param $activityId
     * @param $batchNo
     * @param $stage
     * @param $round
     * @param $expireTime
     */
    public function addPlayerList($bigServerId, $playerId, $activityId, $batchNo, $stage, $round, $expireTime) {
        $key = tt_create_rkey(array(self::STAGE_VOTE_PLAYER_LIST, $bigServerId, $activityId, $batchNo, $stage, $round));
        $this->crossRedis->sAdd($key, $playerId);
        $this->crossRedis->expire($key, $expireTime);
    }

    /**
     * 獲取玩家列表
     * @param $bigServerId
     * @param $activityId
     * @param $batchNo
     * @param $stage
     * @param $round
     * @return array
     */
    public function getPlayerList($bigServerId, $activityId, $batchNo, $stage, $round) {
        $key = tt_create_rkey(array(self::STAGE_VOTE_PLAYER_LIST, $bigServerId, $activityId, $batchNo, $stage, $round));
        return $this->crossRedis->sMembers($key);
    }

    /**
     * @param $bigServerId
     * @param $playerId
     * @param $serverGroupStr
     * @param $activityId
     * @param $batchNo
     * @param $stage
     * @param $round
     * @param $voteNum
     * @param $expireTime
     */
    public function setVoteRank($bigServerId, $playerId, $serverGroupStr, $activityId, $batchNo, $stage, $round, $voteNum, $expireTime) {
        $member = $bigServerId.'|'.$playerId;
        $key = tt_create_rkey(array(self::VOTE_RANK_LIST, $serverGroupStr, $activityId, $batchNo, $stage, $round));
        $this->crossRedis->zAdd($key, $voteNum, $member);
        $this->crossRedis->expire($key, $expireTime);
    }

    /**
     * 获取排行榜key
     * @param $serverGroupStr
     * @param $activityId
     * @param $batchNo
     * @param $stage
     * @param $round
     * @return string
     */
    public function getRankKey($serverGroupStr, $activityId, $batchNo, $stage, $round) {
        return tt_create_rkey([self::VOTE_RANK_LIST, $serverGroupStr, $activityId, $batchNo, $stage, $round]);
    }

    /**
     * @param $key
     * @param $playerId
     * @return float
     */
    public function zScore($key, $playerId) {
        return $this->crossRedis->zScore($key, $playerId);
    }

    /**
     * 获取指定排行数据
     * @param $key
     * @param $start
     * @param $end
     * @param bool $withScores
     * @return array
     */
    public function zRevRange($key, $start, $end, $withScores = true) {
        return $this->crossRedis->zRevRange($key, $start, $end, $withScores);
    }

    /**
     * @param $activityId
     * @param $batchNo
     * @param $bigServerId
     * @param $playerId
     * @param $playerInfo
     * @param $expireTime
     */
    public function setPlayerInfo($activityId, $batchNo, $bigServerId, $playerId, $playerInfo, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ALL_STAR_PLAYER_INFO, $activityId, $batchNo, $bigServerId, $playerId));
        $this->crossRedis->set($key, $playerInfo, true);
        $this->crossRedis->expire($key, $expireTime);
    }

    /**
     * @param $activityId
     * @param $batchNo
     * @param $bigServerId
     * @param $playerId
     * @return array|bool|string
     */
    public function getPlayerInfo($activityId, $batchNo, $bigServerId, $playerId) {
        $key = tt_create_rkey(array(self::PLAYER_ALL_STAR_PLAYER_INFO, $activityId, $batchNo, $bigServerId, $playerId));
        return $this->crossRedis->get($key, true);
    }

    /**
     * @param $serverGroupStr
     * @param $activityId
     * @param $batchNo
     * @param $stage
     * @param $round
     * @param $votes
     * @param $expireTime
     * @return void
     */
    public function zIncrSelectResult($serverGroupStr, $activityId, $batchNo, $stage, $round, $votes, $expireTime) {
        $key = tt_create_rkey(array(self::SELECTION_RESULT_LIST, $serverGroupStr, $activityId, $batchNo, $stage, $round));
        foreach ($votes as $cardId => $num) {
            $this->crossRedis->zIncrBy($key, $num, $cardId);
        }
        $this->crossRedis->expire($key, $expireTime);
    }

    /**
     * @param $serverGroupStr
     * @param $activityId
     * @param $batchNo
     * @param $stage
     * @param $round
     * @return array|null
     */
    public function getSelectionResult($serverGroupStr, $activityId, $batchNo, $stage, $round) {
        $key = tt_create_rkey(array(self::SELECTION_RESULT_LIST, $serverGroupStr, $activityId, $batchNo, $stage, $round));
        return $this->crossRedis->zRevRange($key, 0, -1, true);
    }

    /**
     * @param $serverGroupStr
     * @param $activityId
     * @param $batchNo
     * @param $division
     * @param $data
     * @param $expireTime
     */
    public function setResult($serverGroupStr, $activityId, $batchNo, $round, $division, $data, $expireTime) {
        $key = tt_create_rkey(array(self::TABLE_RESULT, $serverGroupStr, $activityId, $batchNo, $round, $division));
        $this->crossRedis->hMSet($key, $data);
        $this->crossRedis->expire($key, $expireTime);
    }

    /**
     * @param $serverGroupStr
     * @param $activityId
     * @param $batchNo
     * @param $round
     * @param $division
     * @param $hashKeys
     * @return array|bool|int|string
     */
    public function getResult($serverGroupStr, $activityId, $batchNo, $round, $division, $hashKeys) {
        $key = tt_create_rkey(array(self::TABLE_RESULT, $serverGroupStr, $activityId, $batchNo, $round, $division));
        return $this->crossRedis->hMGet($key, $hashKeys);
    }

    /**
     * @param $serverGroupStr
     * @param $activityId
     * @param $batchNo
     * @param $division
     * @param $fields
     * @return array|bool|int|string
     */
    public function getDivisionInfo($serverGroupStr, $activityId, $batchNo, $division, $fields) {
        $key = tt_create_rkey(array(self::TABLE_DIVISION, $serverGroupStr, $activityId, $batchNo, $division));
        return $this->crossRedis->hMGet($key, $fields);
    }

    public function setDivisionInfo($serverGroupStr, $activityId, $batchNo, $division, $fields, $expireTime) {
        $key = tt_create_rkey(array(self::TABLE_DIVISION, $serverGroupStr, $activityId, $batchNo, $division));
        $this->crossRedis->hMSet($key, $fields);
        $this->crossRedis->expire($key, $expireTime);
    }

    /**
     * @param $serverGroupStr
     * @param $activityId
     * @param $batchNo
     * @param $division
     * @param $fields
     */
    public function incrByDivisionInfo($serverGroupStr, $activityId, $batchNo, $division, $fields) {
        $key = tt_create_rkey(array(self::TABLE_DIVISION, $serverGroupStr, $activityId, $batchNo, $division));
        foreach ($fields as $field => $value) {
            $this->crossRedis->hIncrBy($key, $field, $value);
        }
    }

    /**
     * @param $serverGroupStr
     * @param $activityId
     * @param $batchNo
     * @param $division
     * @param $cardList
     * @param $expireTime
     * @return void
     */
    public function setSubstituteVoteRank($serverGroupStr, $activityId, $batchNo, $division, $cardList, $expireTime) {
        $key = tt_create_rkey([self::SUBSTITUTE_VOTE_LIST, $serverGroupStr, $activityId, $batchNo, $division]);
        foreach ($cardList as $cardId => $num) {
            $this->crossRedis->zIncrBy($key, $num, $cardId);
        }
        $this->crossRedis->expire($key, $expireTime);
    }

    /**
     * @param $serverGroupStr
     * @param $activityId
     * @param $batchNo
     * @param $division
     * @return array|null
     */
    public function getSubstituteVoteRank($serverGroupStr, $activityId, $batchNo, $division) {
        $key = tt_create_rkey([self::SUBSTITUTE_VOTE_LIST, $serverGroupStr, $activityId, $batchNo, $division]);
        return $this->crossRedis->zRevRange($key, 0, -1, true);
    }

    public function getSubstituteVoteCard($serverGroupStr, $activityId, $batchNo, $division, $cardId) {
        $key = tt_create_rkey([self::SUBSTITUTE_VOTE_LIST, $serverGroupStr, $activityId, $batchNo, $division]);
        return $this->crossRedis->zScore($key, $cardId);
    }

    /**
     * @param $serverGroupStr
     * @param $activityId
     * @param $batchNo
     * @param $cardList
     * @param $expireTime
     * @return void
     */
    public function setSubstituteFreshRank($serverGroupStr, $activityId, $batchNo, $cardList, $expireTime) {
        $key = tt_create_rkey([self::SUBSTITUTE_FRESH_LIST, $serverGroupStr, $activityId, $batchNo]);
        foreach ($cardList as $cardId => $num) {
            $this->crossRedis->zIncrBy($key, $num, $cardId);
        }
        $this->crossRedis->expire($key, $expireTime);
    }

    /**
     * @param $serverGroupStr
     * @param $activityId
     * @param $batchNo
     * @return array|null
     */
    public function getSubstituteFreshRankList($serverGroupStr, $activityId, $batchNo) {
        $key = tt_create_rkey([self::SUBSTITUTE_FRESH_LIST, $serverGroupStr, $activityId, $batchNo]);
        return $this->crossRedis->zRevRange($key, 0, -1, true);
    }

    /**
     * @param $serverGroupStr
     * @param $activityId
     * @param $batchNo
     * @param $cardId
     * @return float
     * @throws Exception
     */
    public function getSubstituteFreshCard($serverGroupStr, $activityId, $batchNo, $cardId) {
        $key = tt_create_rkey([self::SUBSTITUTE_FRESH_LIST, $serverGroupStr, $activityId, $batchNo]);
        return $this->crossRedis->zScore($key, $cardId);
    }

    /**
     * 可刷新替补球员的数量
     * @param $serverGroupStr
     * @param $activityId
     * @param $batchNo
     * @return int
     */
    public function getSubstituteFreshCount($serverGroupStr, $activityId, $batchNo) {
        $key = tt_create_rkey([self::SUBSTITUTE_FRESH_LIST, $serverGroupStr, $activityId, $batchNo]);
        return $this->crossRedis->zCard($key);
    }

    /**
     * 保存matchInfo
     * @param $matchId
     * @param $hashKeys
     * @param int $expireTime
     */
    public function setMatchInfo($matchId, $hashKeys, $expireTime = 0) {
        $key = tt_create_rkey([self::MATCH_INFO, $matchId]);
        $this->crossRedis->hMSet($key, $hashKeys);
        if ($expireTime) {
            $this->crossRedis->expire($key, $expireTime);
        }
    }

    /**
     * 获取match_info
     * @param $matchId
     * @param array $hashKeys
     * @return array
     */
    public function getMatchInfo($matchId, array $hashKeys = []) {
        $key = tt_create_rkey([self::MATCH_INFO, $matchId]);
        if(!empty($hashKeys)) {
            return $this->crossRedis->hMGet($key, $hashKeys);
        }
        return $this->crossRedis->hGetAll($key);
    }

    /**
     * 获取matchInfoList
     * @param $matchIds
     * @param $hashKeys
     * @return array
     * @throws Exception
     */
    public function getMatchList($matchIds, $hashKeys) {
        $keys = [];
        foreach ($matchIds as $matchId) {
            $keys[] = tt_create_rkey([self::MATCH_INFO, $matchId]);
        }
        return $this->crossRedis->pipeline($keys, 'hMGet', $hashKeys);
    }
}