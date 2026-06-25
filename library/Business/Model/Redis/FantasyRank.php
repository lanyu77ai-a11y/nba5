<?php
class Model_Redis_FantasyRank extends Model_Redis_CrossBase {

    const FANTASY_RANK_LIST_KEY                = 'fantasy_rank_list';
    const FANTASY_RANK_LIST_LAST_PERIOD_KEY    = 'fantasy_rank_list_last_period';
    const FANTASY_RANK_INFO_KEY                = 'fantasy_rank_info';
    const FANTASY_RANK_MATCH_INFO_KEY          = 'fantasy_rank_match_info';
    const FANTASY_RANK_KING_LIST_KEY           = 'fantasy_rank_king_list';//范特西之王


    /**
     * @desc 获取排名
     * @param $cycle
     * @param $gameType
     * @return array|bool|int|string
     */
    public function getLastPeriodRankList($cycle, $gameType){
        $key = tt_create_rkey(array(self::FANTASY_RANK_LIST_LAST_PERIOD_KEY));
        return $this->crossRedis->hGet($key, $cycle . '_' . $gameType);
    }

    /**
     * @desc 获取排名列表
     * @param $cycle
     * @param $gameType
     * @param $period
     * @param int $start
     * @param int $end
     * @param bool $withScore
     * @return array|void
     */
    public function getRankList($cycle, $gameType, $period, $start = 0, $end = -1, $withScore = false){
        $key = tt_create_rkey(array(self::FANTASY_RANK_LIST_KEY, $cycle, $gameType, $period));
        return $this->crossRedis->zRevRange($key , $start,  $end , $withScore);
    }

    public function getRankScore($cycle, $gameType, $period, $serverPlayer) {
        $key = tt_create_rkey(array(self::FANTASY_RANK_LIST_KEY, $cycle, $gameType, $period));
        return $this->crossRedis->zScore($key, $serverPlayer);
    }

    public function setRankScore($cycle, $gameType, $period, $serverPlayer, $score, $expireTime) {
        $key = tt_create_rkey(array(self::FANTASY_RANK_LIST_KEY, $cycle, $gameType, $period));
        $this->crossRedis->zAdd($key, $score, $serverPlayer);
        $this->crossRedis->expire($key, $expireTime);
    }

    /**
     * @desc 获取排名信息
     * @param $cycle
     * @param $gameType
     * @param $period
     * @return array|bool|int|string
     */
    public function getRankInfo($cycle, $gameType, $period){
        $key = tt_create_rkey(array(self::FANTASY_RANK_INFO_KEY, $cycle, $gameType, $period));
        return $this->crossRedis->hGetAll($key);
    }

    /**
     * @desc 获取排名比赛信息
     * @param $cycle
     * @param $gameType
     * @param $serverPlayer
     * @return array|bool|int|string
     */
    public function getRankMatchInfo($cycle, $gameType, $serverPlayer){
        $key = tt_create_rkey(array(self::FANTASY_RANK_MATCH_INFO_KEY, $cycle, $gameType));
        return $this->crossRedis->hGet($key, $serverPlayer);
    }

    /**
     * @desc 获取范特西之王排名
     * @param $stageId
     * @param int $start
     * @param int $end
     * @param bool $withScore
     * @return array|void
     */
    public function getKingRankList($stageId, $start = 0, $end = -1, $withScore = false){
        $key = tt_create_rkey(array(self::FANTASY_RANK_KING_LIST_KEY, $stageId));
        return $this->crossRedis->zRevRange($key , $start,  $end , $withScore);
    }

    /**
     * @desc 获取范特西之王排名积分
     * @param $stageId
     * @param $serverPlayer
     * @return float
     */
    public function getKingRankScore($stageId, $serverPlayer) {
        $key = tt_create_rkey(array(self::FANTASY_RANK_KING_LIST_KEY, $stageId));
        return $this->crossRedis->zScore($key, $serverPlayer);
    }

    public function setKingRankScore($stageId, $serverPlayer, $score, $ttl) {
        $key = tt_create_rkey(array(self::FANTASY_RANK_KING_LIST_KEY, $stageId));
        $this->crossRedis->zAdd($key, $score, $serverPlayer);
        $this->crossRedis->expireAt($key, $ttl);
    }

    /**
     * @desc 获取范特西之王指定玩家排名
     * @param $stageId
     * @param $serverPlayer
     * @return float
     */
    public function getKingRankByServerPlayer($stageId, $serverPlayer) {
        $key = tt_create_rkey(array(self::FANTASY_RANK_KING_LIST_KEY, $stageId));
        return $this->crossRedis->zRevRank($key, $serverPlayer);
    }
}
