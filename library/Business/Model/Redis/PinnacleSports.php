<?php
class Model_Redis_PinnacleSports extends Model_Redis_Base
{
    //玩家竞技场匹配玩家表(每日)
    const TABLE_PLAYER_PINNACLE_SPORTS = 'player_pinnacle_sports';
    //每周累计信息
    const TABLE_PLAYER_PINNACLE_SPORTS_TOTAL = 'player_pinnacle_sports_total';
    //玩家竞技场批次表
    const TABLE_PLAYER_PINNACLE_SPORTS_BATCH = 'player_pinnacle_sports_batch';
    //玩家竞技场匹配玩家表(每日)
    const TABLE_PLAYER_PINNACLE_SPORTS_BATCH_TIMES = 'player_pinnacle_sports_batch_times';
    //玩家竞技场阵容表
    const TABLE_PLAYER_PINNACLE_SPORTS_LINEUP = 'player_pinnacle_sports_lineup';

    //比赛ID列表
    const PINNACLE_SPORTS_MATCH_LIST = 'pinnacle_sports_match_list';
    //积分总排名(每周)
    const PINNACLE_SPORTS_WEEK_RANK_LIST = 'pinnacle_sports_week_rank_list';
    //已挑战的玩家列表
    const PINNACLE_SPORTS_FIGHT_PLAYER_LIST = 'pinnacle_sports_fight_player_list';

    /*
     * 获取玩家竞技场信息
     */
    public function getPlayerPinnacleSportsInfo($playerId, $dayBatch, $field)
    {
        $key = tt_create_rkey([self::TABLE_PLAYER_PINNACLE_SPORTS, $playerId, $dayBatch]);
        return $this->getInfoByKey($key, $field);
    }

    /*
     * 批量获取玩家竞技场信息
     */
    public function pipePlayerPinnacleSportsInfo($playerId, $dayBatchs, $field){
        $keys = [];
        foreach ($dayBatchs as $dayBatch) {
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_PINNACLE_SPORTS, $playerId, $dayBatch]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /*
     * 保存玩家竞技场信息
     */
    public function incrPlayerPinnacleSportsInfo($playerId, $dayBatch, $field, $count, $playerExpireTime)
    {
        $key = tt_create_rkey([self::TABLE_PLAYER_PINNACLE_SPORTS, $playerId, $dayBatch]);
        $this->redis->hIncrBy($key, $field, $count);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /*
     * 保存玩家竞技场信息
     */
    public function savePlayerPinnacleSportsInfo($playerId, $dayBatch, $data, $playerExpireTime)
    {
        $key = tt_create_rkey([self::TABLE_PLAYER_PINNACLE_SPORTS, $playerId, $dayBatch]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /*
     * 获取玩家竞技场每周累计信息
     */
    public function getPlayerPinnacleSportsTotalInfo($playerId, $typeId, $weekBatch, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_PINNACLE_SPORTS_TOTAL, $playerId, $typeId, $weekBatch]);
        return $this->getInfoByKey($key, $field);
    }

    /*
     * 保存玩家竞技场每周累计信息
     */
    public function incrPlayerPinnacleSportTotalInfo($playerId, $typeId, $weekBatch, $field, $count, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_PINNACLE_SPORTS_TOTAL, $playerId, $typeId, $weekBatch]);
        $this->redis->hIncrBy($key, $field, $count);
        $this->redis->expireAt($key, $expireTime);
    }

    /*
     * 保存玩家竞技场每周累计信息
     */
    public function savePlayerPinnacleSportTotalInfo($playerId, $typeId, $weekBatch, $data, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_PINNACLE_SPORTS_TOTAL, $playerId, $typeId, $weekBatch]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }


    /*
     * 获取玩家竞技场比赛次数信息
     */
    public function getPlayerPinnacleSportsBatchInfo($playerId, $typeId, $dayBatch, $field)
    {
        $key = tt_create_rkey([self::TABLE_PLAYER_PINNACLE_SPORTS_BATCH, $playerId, $typeId, $dayBatch]);
        return $this->getInfoByKey($key, $field);
    }

    /*
     * 批量获取玩家竞技场比赛次数信息
     */
    public function pipePlayerPinnacleSportsBatchList($playerId, $typeId, $dayBatchs, $field){
        $keys = [];
        foreach ($dayBatchs as $dayBatch){
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_PINNACLE_SPORTS_BATCH, $playerId, $typeId, $dayBatch]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /*
     * 保存玩家竞技场比赛次数信息
     */
    public function incrPlayerPinnacleSportsBatchInfo($playerId, $typeId, $dayBatch, $field, $count, $playerExpireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_PINNACLE_SPORTS_BATCH, $playerId, $typeId, $dayBatch]);
        $this->redis->hIncrBy($key, $field, $count);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /*
     * 保存玩家竞技场比赛次数信息
     */
    public function savePlayerPinnacleSportsBatchInfo($playerId, $typeId, $dayBatch, $data, $playerExpireTime)
    {
        $key = tt_create_rkey([self::TABLE_PLAYER_PINNACLE_SPORTS_BATCH, $playerId, $typeId, $dayBatch]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /*
     * 获取玩家竞技场匹配信息
     */
    public function getPlayerPinnacleSportsBatchTimesInfo($playerId, $typeId, $dayBatch, $times, $field)
    {
        $key = tt_create_rkey([self::TABLE_PLAYER_PINNACLE_SPORTS_BATCH_TIMES, $playerId, $typeId, $dayBatch, $times]);
        return $this->getInfoByKey($key, $field);
    }

    /*
     * 保存玩家竞技场匹配信息
     */
    public function savePlayerPinnacleSportsBatchTimesInfo($playerId, $typeId, $dayBatch, $times, $data, $playerExpireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_PINNACLE_SPORTS_BATCH_TIMES, $playerId, $typeId, $dayBatch, $times]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }


    /*
     * 获取玩家阵容
     */
    public function getPlayerPinnacleSportsLineupInfo($playerId, $typeId, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_PINNACLE_SPORTS_LINEUP, $playerId, $typeId]);
        return $this->getInfoByKey($key, $field);
    }

    /*
     * 保存玩家阵容
     */
    public function savePlayerPinnacleSportsLineupInfo($playerId, $typeId, $data, $playerExpireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_PINNACLE_SPORTS_LINEUP, $playerId, $typeId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }


    /*
     * 批量获取玩家竞技场比赛id列表
     */
    public function pipePlayerPinnacleSportsMatchList($playerId, $typeId, $dayBatchs){
        $keys = [];
        foreach ($dayBatchs as $dayBatch){
            $keys[] = tt_create_rkey(array(self::PINNACLE_SPORTS_MATCH_LIST, $playerId, $typeId, $dayBatch));
        }
        return $this->redis->pipeline($keys, 'zRangeByScore', 0, '+inf');
    }

    /*
     * 保存玩家竞技场比赛id列表
     */
    public function addPlayerPinnacleSportsMatchList($playerId, $typeId, $dayBatch, $matchId, $now, $expireTime){
        $key = tt_create_rkey(array(self::PINNACLE_SPORTS_MATCH_LIST, $playerId, $typeId, $dayBatch));
        $this->redis->zAdd($key, $now, $matchId);
        $this->redis->expire($key, $expireTime);
    }



    //获取玩家积分赛排名列表
    public function getPlayerPinnacleSportsRankList($serverId, $typeId, $weekBatch, $limit = -1, $withScore = null){
        $key = tt_create_rkey(array(self::PINNACLE_SPORTS_WEEK_RANK_LIST, $serverId, $typeId, $weekBatch));
        return $this->redis->zRevRange($key, 0, $limit, $withScore);
    }

    /*
     * 获取玩家总排名
     */
    public function getPlayerPinnacleSportsRankTotal($serverId, $typeId, $weekBatch) {
        $key = tt_create_rkey(array(self::PINNACLE_SPORTS_WEEK_RANK_LIST, $serverId, $typeId, $weekBatch));
        return $this->redis->zCard($key);
    }

    /*
     * 获取玩家排名
     */
    public function getPlayerPinnacleSportsRank($serverId, $typeId, $weekBatch, $playerId){
        $key = tt_create_rkey(array(self::PINNACLE_SPORTS_WEEK_RANK_LIST, $serverId, $typeId, $weekBatch));
        return $this->redis->zRevRank($key, $playerId);
    }

    /*
     * 根据排名获取玩家
     */
    public function getPlayerPinnacleSportsByRank($serverId, $typeId, $weekBatch, $rank) {
        $key = tt_create_rkey(array(self::PINNACLE_SPORTS_WEEK_RANK_LIST, $serverId, $typeId, $weekBatch));
        $members = $this->redis->zRevRange($key, $rank - 1, $rank -1);
        if(!empty($members)) {
            return current($members);
        }
        return 0;
    }

    /*
     * 获取我的积分
     */
    public function getPlayerPinnacleSportsPointsInfo($serverId, $typeId, $weekBatch, $playerId){
        $key = tt_create_rkey([self::PINNACLE_SPORTS_WEEK_RANK_LIST, $serverId, $typeId, $weekBatch]);
        return (int)$this->redis->zScore($key, $playerId);
    }

    /*
     *向上取N条
     */
    public function getPlayerPinnacleSportsPointsMaxList($serverId, $typeId, $weekBatch, $spScore, $limit){
        $key = tt_create_rkey([self::PINNACLE_SPORTS_WEEK_RANK_LIST, $serverId, $typeId, $weekBatch]);
        return $this->redis->zRangeByScoreWithOptions($key, '('.$spScore, '+inf', ['limit' => [0, $limit], 'withscores' => true]);
    }

    /*
     * 向下取N条
     */
    public function getPlayerPinnacleSportsPointsMinList($serverId, $typeId, $weekBatch, $spScore, $limit){
        $key = tt_create_rkey([self::PINNACLE_SPORTS_WEEK_RANK_LIST, $serverId, $typeId, $weekBatch]);
        return $this->redis->zRevRangeByScoreWithOptions($key, '('.$spScore,'-inf',  ['limit' => [0, $limit], 'withscores' => true]);
    }

    /*
     * 保存玩家单周积分赛排名
     * type=0 总积分
     */
    public function addPlayerPinnacleSportsRank($serverId, $typeId, $weekBatch, $playerId, $score, $expireTime){
        $key = tt_create_rkey(array(self::PINNACLE_SPORTS_WEEK_RANK_LIST, $serverId, $typeId, $weekBatch));
        $this->redis->zAdd($key, $score, $playerId);
        $this->redis->expire($key, $expireTime);
    }

    public function expirePlayerPinnacleSportsRank($serverId, $typeId, $weekBatch, $expire){
        $key = tt_create_rkey(array(self::PINNACLE_SPORTS_WEEK_RANK_LIST, $serverId, $typeId, $weekBatch));
        $this->redis->expire($key, $expire);
    }








    /*
     * 获取被挑战的有效玩家列表
     */
    public function getPlayerPinnacleSportsFightPlayerList($serverId, $typeId, $time){
        $key = tt_create_rkey([self::PINNACLE_SPORTS_FIGHT_PLAYER_LIST, $serverId, $typeId]);
        $this->redis->zRevRangeByScore($key, '+inf', $time);
    }

    /*
     * 保存被挑战的玩家列表
     */
    public function addPlayerPinnacleSportsFightPlayerList($serverId, $typeId, $playerId, $time){
        $key = tt_create_rkey([self::PINNACLE_SPORTS_FIGHT_PLAYER_LIST, $serverId, $typeId]);
        $this->redis->zAdd($key, $time, $playerId);
        $this->redis->expire($key, 3*86400);
    }

}
