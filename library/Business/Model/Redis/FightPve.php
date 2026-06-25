<?php
class Model_Redis_FightPve extends Model_Redis_Base {
    /**
     * 玩家积分赛单日表
     * @var string
     */
    const TABLE_PLAYER_PVE_DAY = 'player_pve_day';

    //其他玩法积分赛单日表
    const TABLE_PLAYER_MODULE_PVE_DAY = 'player_module_pve_day';

    /**
     * 玩家积分赛单日匹配表
     * @var string
     */
    const TABLE_PLAYER_PVE_DAY_MATCH = 'player_pve_day_match';

    /**
     * 玩家积分赛单周表
     * @var string
     */
    const TABLE_PLAYER_PVE_PERIOD = 'player_pve_period';

    //其他玩法积分赛单周表
    const TABLE_PLAYER_MODULE_PVE_PERIOD = 'player_module_pve_period';

    /**
     * 玩家积分赛单日已匹配玩家列表
     * @var string
     */
    const PVE_MATCH_PLAYER_DAY_AGAINST = 'player_pve_against_list';

    /**
     * 玩家积分赛单周排名
     * @var string
     */
    const PVE_MATCH_PERIOD_WEEK_RANK = 'pve_match_period_week_rank';
    /**
     * 玩家积分赛单日排名
     * @var string
     */
    const PVE_MATCH_PERIOD_DAY_RANK = 'pve_match_period_day_rank';

    /**
     * 玩家积分赛单日比赛列表
     * @var string
     */
    const PVE_DAY_MATCH_LIST = 'player_pve_day_match_list';

    //获取玩家单日积分赛信息
    public function getPlayerPveDay($playerId, $day, $fields = array()){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_PVE_DAY, $playerId, $day));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    //保存玩家单日积分赛信息
    public function setPlayerPveDay($playerId, $day, $data, $expireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_PVE_DAY, $playerId, $day));
        $this->redis->hMSet($key, $data);
        if($expireTime){
            $this->redis->expire($key, $expireTime);
        }
    }

    //获取玩家单日积分赛匹配信息:0 =单匹配 1=一键匹配
    public function getPlayerPveDayMatch($playerId, $day, $type = 0){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_PVE_DAY_MATCH, $playerId, $day, $type));
        $result = $this->redis->hGetAll($key);
        return $result;
    }

    //获取玩家单日积分赛匹配信息
    public function setPlayerPveDayMatch($playerId, $day, $type ,$data, $expireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_PVE_DAY_MATCH, $playerId, $day, $type));
        $this->redis->hMSet($key, $data);
        if($expireTime){
            $this->redis->expire($key, $expireTime);
        }
    }

    //获取玩家单周积分赛信息
    public function getPlayerPvePeriod($playerId, $period, $fields = array()){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_PVE_PERIOD, $playerId, $period));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    //保存玩家单周积分赛信息
    public function setPlayerPvePeriod($playerId, $period, $data , $expireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_PVE_PERIOD, $playerId, $period));
        $this->redis->hMSet($key, $data);
        if($expireTime){
            $this->redis->expire($key, $expireTime);
        }
    }

    //获取单日已匹配列表
    public function getPveDayAgainstList($playerId, $today){
        $key = tt_create_rkey(array(self::PVE_MATCH_PLAYER_DAY_AGAINST , $playerId, $today));
        $result = $this->redis->zRange($key, 0, -1, true);
        return $result;
    }

    //加入单日已匹配列表
    public function addPveDayAgainstList($playerId, $today, $matchPlayerid, $addScore, $expireTime){
        $key = tt_create_rkey(array(self::PVE_MATCH_PLAYER_DAY_AGAINST , $playerId, $today));
        $this->redis->zAdd($key, $addScore, $matchPlayerid);
        if($expireTime){
            $this->redis->expire($key, $expireTime);
        }
    }

    //保存玩家单周积分赛排名
    public function addPlayerPvePeriodWeekRank($serverId, $period, $playerId, $score, $expireTime){
        $key = tt_create_rkey(array(self::PVE_MATCH_PERIOD_WEEK_RANK, $serverId, $period));
        $this->redis->zAdd($key, $score, $playerId);
        if($expireTime){
            $this->redis->expire($key, $expireTime);
        }
    }

    //获取玩家单周积分赛排名
    public function getPlayerPvePeriodWeekRank($serverId, $period, $limit = -1, $withScore = null){
        $key = tt_create_rkey(array(self::PVE_MATCH_PERIOD_WEEK_RANK, $serverId, $period));
        return $this->redis->zRevRange($key, 0, $limit, $withScore);
    }

    //获取玩家单周排名
    public function getPlayerPeriodRank($serverId, $period, $playerId){
        $key = tt_create_rkey(array(self::PVE_MATCH_PERIOD_WEEK_RANK, $serverId, $period));
        return $this->redis->zRevRank($key, $playerId);
    }

    public function expirePlayerWeekRank($serverId, $period, $expire) {
        $key = tt_create_rkey(array(self::PVE_MATCH_PERIOD_WEEK_RANK, $serverId, $period));
        $this->redis->expire($key, $expire);
    }

    //保存玩家单日积分赛排名
    public function addPlayerPvePeriodDayRank($serverId, $today, $playerId, $score, $expireTime){
        $key = tt_create_rkey(array(self::PVE_MATCH_PERIOD_DAY_RANK, $serverId, $today));
        $this->redis->zAdd($key, $score, $playerId);
        if($expireTime){
            $this->redis->expire($key, $expireTime);
        }
    }

    //获取玩家单日积分赛排名
    public function getPlayerPvePeriodDayRank($serverId, $today, $limit = -1, $withScore = null){
        $key = tt_create_rkey(array(self::PVE_MATCH_PERIOD_DAY_RANK, $serverId, $today));
        return $this->redis->zRevRange($key, 0, $limit, $withScore);
    }

    public function expirePlayerDayRank($serverId, $today, $expire) {
        $key = tt_create_rkey(array(self::PVE_MATCH_PERIOD_DAY_RANK, $serverId, $today));
        $this->redis->expire($key, $expire);
    }

    //保存玩家单日比赛信息
    public function addDayMatchList( $playerId, $today, $matchId, $fightNum, $expireTime){
        $key = tt_create_rkey(array(self::PVE_DAY_MATCH_LIST, $playerId, $today));
        $this->redis->zAdd($key, $fightNum, $matchId);
        if($expireTime){
            $this->redis->expire($key, $expireTime);
        }
    }

    //获取玩家单日比赛信息（按场次倒序）
    public function getDayMatchList( $playerId, $today){
        $key = tt_create_rkey(array(self::PVE_DAY_MATCH_LIST, $playerId, $today));
        return $this->redis->zRevRange($key, 0, -1);
    }

    //获取玩家单周总积分 -单日积分快照
    public function getPlayerPeriodScore($serverId, $period, $playerId){
        $key = tt_create_rkey(array(self::PVE_MATCH_PERIOD_WEEK_RANK, $serverId, $period));
        return (int)$this->redis->zScore($key, $playerId);
    }


}
