<?php
class Model_Redis_SeasonLink extends Model_Redis_Base {
    /**
     * 每小时|日榜
     */
    const DATE_MATCH_HEAT_RANK_LIST = 'season_link:date_heat_match_rank_list';

    /**
     * 每场比赛人气榜
     */
    const MATCH_PLAYER_HEAT_RANK_LIST = 'season_link:match_player_heat_rank_list';

    /**
     * 跨服榜玩家
     */
    const MATCH_PLAYER_HEAT_PLAYER_LIST = 'season_link:match_player_heat_player_list';

    const MATCH_KEY = 'season_link:match';

    public function getMatchInfo($matchType, $matchId, $hashKeys) {
        $key = tt_create_rkey([self::MATCH_KEY, $matchType, $matchId]);
        return $this->solidRedis->hMGet($key, $hashKeys);
    }

    public function getMatchInfos($matchType, $matchIds, $hashKeys) {
        $keys = [];
        foreach ($matchIds as $matchId) {
            $keys[] = tt_create_rkey([self::MATCH_KEY, $matchType, $matchId]);
        }
        return $this->solidRedis->pipeline($keys, 'hMGet', $hashKeys);
    }

    public function addMatchHeat($matchType, $matchId, $heat, $expireTime) {
        $key = tt_create_rkey([self::MATCH_KEY, $matchType, $matchId]);
        $this->solidRedis->hIncrBy($key, 'heat', $heat);
        $this->solidRedis->expire($key, $expireTime);
    }

    public function getMatchDateInfos($matchType, $matchIds, $date, $hashKeys) {
        $keys = [];
        foreach ($matchIds as $matchId) {
            $keys[] = tt_create_rkey([self::MATCH_KEY, $matchType, $matchId, $date]);
        }
        return $this->solidRedis->pipeline($keys, 'hMGet', $hashKeys);
    }

    public function setMatchDateInfo($matchType, $matchId, $date, $hashKeys, $expireTime) {
        $key = tt_create_rkey([self::MATCH_KEY, $matchType, $matchId, $date]);
        $this->solidRedis->hMSet($key, $hashKeys);
        $this->solidRedis->expire($key, $expireTime);
    }

    public function addMatchDateHeat($matchType, $matchId, $date, $heat) {
        $key = tt_create_rkey([self::MATCH_KEY, $matchType, $matchId, $date]);
        $this->solidRedis->hIncrBy($key, 'heat', $heat);
    }

    public function addDateHeat($serverId, $date, $matchType, $matchId, $heat, $expireTime) {
        $key = tt_create_rkey([self::DATE_MATCH_HEAT_RANK_LIST, $serverId, $date, $matchType]);
        $this->solidRedis->zIncrBy($key, $heat, $matchId);
        $this->solidRedis->expire($key, $expireTime);
    }

    /**
     * 热度排名
     * @param $serverId
     * @param $date
     * @param $start
     * @param $end
     * @return array|null
     */
    public function getDateHeatList($serverId, $date, $matchType, $start, $end) {
        $key = tt_create_rkey([self::DATE_MATCH_HEAT_RANK_LIST, $serverId, $date, $matchType]);
        return $this->solidRedis->zRevRange($key, $start, $end, true);
    }

    public function addMatchPlayerHeat($matchType, $matchId, $playerId, $heat, $expireTime) {
        $key = tt_create_rkey([self::MATCH_PLAYER_HEAT_RANK_LIST, $matchType, $matchId]);
        $this->solidRedis->zAdd($key, $heat, $playerId);
        $this->solidRedis->expire($key, $expireTime);
    }

    public function getMatchPlayerHeat($matchType, $matchId, $playerId) {
        $key = tt_create_rkey([self::MATCH_PLAYER_HEAT_RANK_LIST, $matchType, $matchId]);
        return (int)$this->solidRedis->zScore($key, $playerId);
    }

    public function getMatchHeatPlayerList($matchType, $matchId, $start, $end) {
        $key = tt_create_rkey([self::MATCH_PLAYER_HEAT_RANK_LIST, $matchType, $matchId]);
        return $this->solidRedis->zRevRange($key, $start, $end, true);
    }

    public function getCrossMatchPlayerHeat($matchType, $matchId, $serverId, $playerId) {
        $member = $serverId.'|'.$playerId;
        $key = tt_create_rkey([self::MATCH_PLAYER_HEAT_RANK_LIST, $matchType, $matchId]);
        return (int)$this->crossRedis->zScore($key, $member);
    }

    public function addCrossMatchPlayerHeat($matchType, $matchId, $serverId, $playerId, $heat, $expireTime) {
        $member = $serverId.'|'.$playerId;
        $key = tt_create_rkey([self::MATCH_PLAYER_HEAT_RANK_LIST, $matchType, $matchId]);
        $this->crossRedis->zAdd($key, $heat, $member);
        $this->crossRedis->expire($key, $expireTime);
    }

    public function setCrossMatchPlayerList($matchType, $matchId, $serverId, $playerId, $showPlayerInfoStr, $expireTime) {
        $member = $serverId.'|'.$playerId;
        $key = tt_create_rkey([self::MATCH_PLAYER_HEAT_PLAYER_LIST, $matchType, $matchId]);
        $this->crossRedis->hSet($key, $member, $showPlayerInfoStr);
        $this->crossRedis->expire($key, $expireTime);
    }

    public function getCrossMatchPlayerList($matchType, $matchId, $members) {
        $key = tt_create_rkey([self::MATCH_PLAYER_HEAT_PLAYER_LIST, $matchType, $matchId]);
        return $this->crossRedis->hMGet($key, $members);
    }

    public function getCrossMatchHeatPlayerList($matchType, $matchId, $start, $end) {
        $key = tt_create_rkey([self::MATCH_PLAYER_HEAT_RANK_LIST, $matchType, $matchId]);
        return $this->crossRedis->zRevRange($key, $start, $end, true);
    }

    public function getDateRecommendList($serverId, $date) {
        $key = tt_create_rkey([self::MATCH_KEY, 'recommend_list', $serverId, $date]);
        return $this->solidRedis->get($key, true);
    }

    public function setDateRecommendList($serverId, $date, $matchIds, $expireTime) {
        $key = tt_create_rkey([self::MATCH_KEY, 'recommend_list', $serverId, $date]);
        $this->solidRedis->set($key, $matchIds, true);
        $this->solidRedis->expire($key, $expireTime);
    }

    public function addSundayRecommendList($serverId, $level, $matchList, $expireTime) {
        $key = tt_create_rkey([self::MATCH_KEY, 'sunday_recommend_list', $serverId, $level]);
        foreach ($matchList as $matchId => $time) {
            $this->solidRedis->zAdd($key, $time, $matchId);
        }
        $this->solidRedis->expire($key, $expireTime);
    }

    public function getSundayRecommendList($serverId, $level, $min, $max) {
        $key = tt_create_rkey([self::MATCH_KEY, 'sunday_recommend_list', $serverId, $level]);
        return $this->solidRedis->zRangeByScore($key, $min, $max);
    }
}
