<?php
class Model_Redis_SocietyBoss extends Model_Redis_Base {
    //公会单日boss列表
    const SOCIETY_DAILY_BOSS_LIST                 = 'society_dayily_boss_list';
    //玩家公会boss单周积分
    const TABLE_PLAYER_SOCIETY_PERIOD_BOSS        = 'player_society_period_boss';

    //玩家单日单公会积分排行榜
    const PLYER_SOCIETY_BOSS_DAY_SCORE_RANK       = 'society_boss_player_day_score_rank';

    //公会单周总积分排行榜（小区）
    const SOCIETY_BOSS_PERIOD_SCORE_RANK          = 'society_boss_period_score_rank';

    //公会单周BOSS总积分信息
    const TABLE_SOCIETY_BOSS_PERIOD               = 'society_boss_period';

    //玩家公会BOSS单日目标信息
    const PALYER_SOCIETY_BOSS_DAY_TARGET          = 'player_society_boss_day_target';

    /**
     * 获取公会当前boss
     * @param $societyId
     * @param $day
     * @return int|mixed
     */
    public function getSocaityLastBossId($societyId, $day){
        $key = tt_create_rkey(array(self::SOCIETY_DAILY_BOSS_LIST, $societyId, $day));
        $lastIds = $this->redis->zRevRange($key, 0, 0);
        $result = $lastIds ?current($lastIds):0;
        return $result;
    }

    /**
     * 新增公会boss
     * @param $societyId
     * @param $day
     * @param $bossLevel
     * @param $newBossId
     * @param $expireSeconds
     */
    public function addSocaityDailyBoss($societyId, $day, $bossLevel, $newBossId, $expireSeconds){
        $key = tt_create_rkey(array(self::SOCIETY_DAILY_BOSS_LIST, $societyId, $day));
        $this->redis->zAdd($key, $bossLevel, $newBossId);
        if($expireSeconds > 0){
            $this->redis->expire($key, $expireSeconds);
        }
    }

    /**
     * 获取公会单日boss列表
     * @param $societyId
     * @param $day
     * @return array|void
     */
    public function getDailyBossList($societyId, $day){
        $key = tt_create_rkey(array(self::SOCIETY_DAILY_BOSS_LIST, $societyId, $day));
        $list = $this->redis->zRange($key, 0, -1, true);
        return $list;
    }

    /**
     * 保存玩家单周公会boss信息
     * @param $playerId
     * @param $period
     * @param $fields
     * @param $expireSeconds
     */
    public function setPlayerSocietyPeriodBoss($playerId, $period, $fields, $expireSeconds){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_SOCIETY_PERIOD_BOSS, $playerId, $period));
        $this->redis->hMSet($key, $fields);
        if($expireSeconds > 0){
            $this->redis->expire($key, $expireSeconds);
        }
    }

    /**
     * 获取玩家单周公会boss信息
     * @param $playerId
     * @param $period
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerSocietyPeriodBoss($playerId, $period, $fields= array()){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_SOCIETY_PERIOD_BOSS, $playerId, $period));
        $result = $this->getInfoByKey($key, $fields);
        return $result;
    }

    //玩家个人在单个公会单日人气值（不同公会分开累积，离开公会清空，重新加入公会从0开始累积）
    public function setPlayerSocietyBossDayScore($playerId, $day, $societyId, $newScore, $expireSeconds){
        $key = tt_create_rkey(array(self::PLYER_SOCIETY_BOSS_DAY_SCORE_RANK, $societyId, $day));
        $this->solidRedis->zAdd($key, $newScore, $playerId);
        if($expireSeconds > 0){
            $this->solidRedis->expire($key, $expireSeconds);
        }
    }

    //离开公会清空
    public function remPlayerSocietyBossDayScore($playerId, $day, $societyId){
        $key = tt_create_rkey(array(self::PLYER_SOCIETY_BOSS_DAY_SCORE_RANK, $societyId, $day));
        $this->solidRedis->zRem($key, $playerId);
    }

    //获取玩家个人在单个公会单日人气值
    public function getPlayerSocietyBossDayScore($playerId, $day, $societyId){
        $key = tt_create_rkey(array(self::PLYER_SOCIETY_BOSS_DAY_SCORE_RANK, $societyId, $day));
        return (int)$this->solidRedis->zScore($key , $playerId);
    }

    //单个公会单日人气榜单
    public function getSocietyBossDayList($day, $societyId){
        $key = tt_create_rkey(array(self::PLYER_SOCIETY_BOSS_DAY_SCORE_RANK, $societyId, $day));
        $list = $this->solidRedis->zRevRange($key , 0, -1, true);
        return $list;
    }

    //保存公会Boss单周信息
    public function setSocietyBossPeriodInfo($societyId, $period, $fields, $expireSeconds){
        $key = tt_create_rkey(array(self::TABLE_SOCIETY_BOSS_PERIOD, $societyId, $period));
        $this->redis->hMSet($key, $fields);
        if($expireSeconds > 0){
            $this->redis->expire($key, $expireSeconds);
        }
    }

    //获取公会Boss单周信息
    public function getSocietyBossPeriodInfo($societyId, $period, $fields = array()){
        $key = tt_create_rkey(array(self::TABLE_SOCIETY_BOSS_PERIOD, $societyId, $period));
        $result = $this->getInfoByKey($key, $fields);
        return $result;
    }


    //公会单周人气值榜单(玩家退出不清空)
    public function setSocietyBossPeriodScore($serverId, $period, $societyId, $newScore, $expireSeconds){
        $key = tt_create_rkey(array(self::SOCIETY_BOSS_PERIOD_SCORE_RANK, $serverId, $period));
        $this->redis->zAdd($key, $newScore, $societyId);
        if($expireSeconds > 0){
            $this->redis->expire($key, $expireSeconds);
        }
    }

    //公会单周人气值榜单
    public function getSocietyBossPeriodRankList($serverId, $period,  $start = 0, $end = -1, $withscores = false){
        $key = tt_create_rkey(array(self::SOCIETY_BOSS_PERIOD_SCORE_RANK, $serverId,  $period));
        $list = $this->redis->zRevRange($key , $start, $end, $withscores);
        return $list;
    }

    //获取公会单周人气值
    public function getSocietyBossPeriodScore($serverId, $period, $societyId){
        $key = tt_create_rkey(array(self::SOCIETY_BOSS_PERIOD_SCORE_RANK, $serverId, $period));
        return (int)$this->redis->zScore($key , $societyId);
    }

    //获取玩家单日目标
    public function getPlayerDayTarget($playerId, $day){
        $key = tt_create_rkey(array(self::PALYER_SOCIETY_BOSS_DAY_TARGET, $playerId, $day));
        $result = $this->solidRedis->hGetAll($key);
        return $result;
    }

    //保存玩家单日目标
    public function setPlayerDayTarget($playerId, $day, $fields, $expireSeconds){
        $key = tt_create_rkey(array(self::PALYER_SOCIETY_BOSS_DAY_TARGET, $playerId, $day));
        $this->solidRedis->hMSet($key, $fields);
        if($expireSeconds > 0){
            $this->redis->expire($key, $expireSeconds);
        }
    }



}
