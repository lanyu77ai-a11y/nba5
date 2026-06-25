<?php
class Model_Redis_Match extends Model_Redis_Base {
    /**
     * 比赛表
     */
    const TABLE_MATCH = 'match';

    const MATCH_REPORT = 'match_report';

    const MATCH_LIVE_LIST = 'match_live_list';

    public function getNewMatchId($step) {
        return $this->getCreateId(self::TABLE_MATCH, $step);
    }

    public function setMatchInfo($matchId, $hashKeys, $expireTime = 0) {
        $key = tt_create_rkey([self::TABLE_MATCH, $matchId]);
        $this->solidRedis->hMSet($key, $hashKeys);
        if ($expireTime) {
            $this->solidRedis->expire($key, $expireTime);
        }
    }

    /**
     * @param $matchId
     * @param array $hashKeys
     * @return array|bool|int|string
     */
    public function getMatchInfo($matchId, array $hashKeys = []) {
        $key = tt_create_rkey([self::TABLE_MATCH, $matchId]);
        return $this->getInfoByKey($key, $hashKeys, true);
    }

    /**
     * 批量获取比赛数据
     * @param $matchIds
     * @param $hashKeys
     * @return array|false|null
     * @throws Exception
     */
    public function getMatchList($matchIds, $hashKeys) {
        $keys = [];
        foreach ($matchIds as $matchId) {
            $keys[] = tt_create_rkey([self::TABLE_MATCH, $matchId]);
        }
        return $this->solidRedis->pipeline($keys, 'hMGet', $hashKeys);
    }


    /**
     * @param $type
     * @param $group
     * @param $matchId
     * @param $startTime
     * @return void
     */
    public function addGroupMatchLive($type, $group, $matchId, $startTime) {
        $key = tt_create_rkey([self::MATCH_LIVE_LIST, $type, $group]);
        $this->solidRedis->zAdd($key, $startTime, $matchId);
    }

    /**
     * @param $type
     * @param $group
     * @param $matchId
     * @return void
     */
    public function delGroupMatchLive($type, $group, $matchId) {
        $key = tt_create_rkey([self::MATCH_LIVE_LIST, $type, $group]);
        $this->solidRedis->zRem($key, $matchId);
    }

    /**
     * @param $type
     * @param $group
     * @return array|null
     */
    public function getGroupMatchLiveList($type, $group) {
        $key = tt_create_rkey([self::MATCH_LIVE_LIST, $type, $group]);
        return $this->solidRedis->zRange($key, 0, -1);
    }


    /**
     * @param $type
     * @param $matchId
     * @param $startTime
     * @return void
     */
    public function addMatchLive($type, $matchId, $startTime) {
        $key = tt_create_rkey([self::MATCH_LIVE_LIST, $type]);
        $this->solidRedis->zAdd($key, $startTime, $matchId);
    }

    /**
     * @param $type
     * @param $matchId
     * @return void
     */
    public function delMatchLive($type, $matchId) {
        $key = tt_create_rkey([self::MATCH_LIVE_LIST, $type]);
        $this->solidRedis->zRem($key, $matchId);
    }

    /**
     * @param $type
     * @return array|null
     */
    public function getMatchLiveList($type) {
        $key = tt_create_rkey([self::MATCH_LIVE_LIST, $type]);
        return $this->solidRedis->zRange($key, 0, -1);
    }

    /**
     * @param $playerId
     * @param $reportId
     * @param $viewTime
     * @param $expireTime
     */
    public function setReport($playerId, $reportId, $viewTime, $expireTime) {
        $key = tt_create_rkey([self::MATCH_REPORT, $playerId, $reportId]);
        $this->redis->set($key, $viewTime);
        $this->redis->expire($key, $expireTime);
    }

    /**
     * @param $playerId
     * @param $reportId
     */
    public function getReport($playerId, $reportId) {
        $key = tt_create_rkey([self::MATCH_REPORT, $playerId, $reportId]);
        return $this->redis->get($key);
    }
}