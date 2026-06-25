<?php
class Model_Redis_Boss extends Model_Redis_Base {
    const TABLE_BOSS = 'boss';
    const DAY_BOSS_LIST = 'day_boss_list';
    const TABLE_PLAYER_KILL_BOSS = 'player_kill_boss';
    const BOSS_KILLER_LIST = 'boss_kill_player_list';
    const PERIOD_BOSS_PERIOD_KILLER_LIST = 'period_boss_kill_player_list';
    const AUTO_KILL_PLAYER_LIST = 'boss_auto_killer_list';
    const TABLE_PLAYER_PERIOD_BOSS = 'player_period_boss';
    const DAY_BUY_BOSS_TICKET_NUM = 'day_buy_boss_ticket_list';
    /**
     * 世界boss伤害排行
     */
    const BOSS_FIGHT_SCORE_LIST = 'boss_fight_score_list';


    //活动boss详情
    const ACTIVITY_BOSS = 'activity_boss';
    //活动boss击杀玩家列表
    const ACTIVITY_BOSS_KILLER_LIST = 'activity_boss_kill_player_list';
    //玩家活动boss详情
    const PLAYER_ACTIVITY_BOSS = 'player_activity_boss';


    /**
     * 获取boss信息
     * @param $id
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getBossInfo($id, $fields = array()){
        $key = tt_create_rkey(array(self::TABLE_BOSS, $id));
        $result =  $this->getInfoByKey($key, $fields);
        return $result;
    }

    /**
     * 单日Boss集合++
     */
    public function addDayBossList($serverId, $day, $hour, $gameBossId, $expireSeconds){
        $key = tt_create_rkey(array(self::DAY_BOSS_LIST, $serverId, $day));
        $this->redis->zAdd($key, $gameBossId, $hour);
        $this->redis->expire($key, $expireSeconds);
    }

    /**
     * 获取单日Boss集合
     */
    public function getDayBossList($serverId, $day){
        $key = tt_create_rkey(array(self::DAY_BOSS_LIST, $serverId, $day));
        return $this->redis->zRange($key, 0, -1, true);
    }

    /**
     * 保存boss信息
     * @param $id
     * @param array $fields
     * @return array|bool|int|string
     */
    public function setBossInfo($id , $fields, $expireSeconds){
        if(empty($id)){
            $id = $this->getCreateId(self::TABLE_BOSS);
            $fields['id'] = $id;
            //世界boss
            if(!empty($fields['type']) && $fields['type'] == Model_User_Boss::BOSS_TYPE_WORLD){
                //单日Boss集合 ++
                $this->addDayBossList($fields['server_id'], $fields['day'], $fields['hour'], $id, $expireSeconds);
            }
        }
        $key = tt_create_rkey(array(self::TABLE_BOSS, $id));
        $this->redis->hMSet($key , $fields);
        $this->redis->expire($key, $expireSeconds);
        return $id;
    }

    /**
     * 获取玩家击杀单个boss信息
     * @param $id
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerKillBossInfo($playerId, $gameBossId, $fields = array()){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_KILL_BOSS, $playerId, $gameBossId));
        $result =  $this->getInfoByKey($key, $fields);
        return $result;
    }

    /**
     * 保存玩家击杀单个boss信息
     * @param $id
     * @param array $fields
     * @return array|bool|int|string
     */
    public function setPlayerKillBossInfo($playerId, $gameBossId, $fields, $expireSeconds){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_KILL_BOSS, $playerId, $gameBossId));
        $this->redis->hMSet($key, $fields);
        $this->redis->expire($key, $expireSeconds);
    }

    /**
     * 获取玩家击杀boss分数
     * @param $playerId
     * @param $gameBossId
     * @return int
     */
    public function getPlayerKillScore($playerId, $gameBossId){
        $key = tt_create_rkey(array(self::BOSS_KILLER_LIST, $gameBossId));
        return $this->redis->zScore($key , $playerId);
    }

    /**
     * 更新玩家击杀boss分数
     * @param $playerId
     * @param $gameBossId
     * @return int
     */
    public function setPlayerKillScore($playerId, $gameBossId, $newScore, $expireSeconds){
        $key = tt_create_rkey(array(self::BOSS_KILLER_LIST, $gameBossId));
        $this->redis->zAdd($key , $newScore,  $playerId);
        $this->redis->expire($key, $expireSeconds);
    }

    /**
     * 获取击杀boss玩家列表
     * @param $playerId
     * @param $gameBossId
     * @return int
     */
    public function getKillPlayerList($gameBossId){
        $key = tt_create_rkey(array(self::BOSS_KILLER_LIST, $gameBossId));
        return $this->redis->zRevRange($key , 0,  -1);
    }

    /**
     * 获取玩家击杀boss人数
     * @param $playerId
     * @param $gameBossId
     * @return int
     */
    public function getKillPlayerNum($gameBossId){
        $key = tt_create_rkey(array(self::BOSS_KILLER_LIST, $gameBossId));
        return (int)$this->redis->zCard($key);
    }

    /**
     * 保存玩家单周击杀boss分数
     * @param $playerId
     * @param $gameBossId
     * @return int
     */
    public function setPeriodKillScore($serverId, $playerId, $period, $newScore, $expireSeconds){
        $key = tt_create_rkey(array(self::PERIOD_BOSS_PERIOD_KILLER_LIST, $serverId, $period));
        $this->redis->zAdd($key , $newScore, $playerId);
        $this->redis->expire($key, $expireSeconds);
    }

    /**
     * 获取单周击杀boss分数榜单
     * @param $playerId
     * @param $gameBossId
     * @return int
     */
    public function getPeriodScoreRankList($serverId, $period, $num){
        $key = tt_create_rkey(array(self::PERIOD_BOSS_PERIOD_KILLER_LIST, $serverId, $period));
        return $this->redis->zRevRange($key, 0, $num, true);
    }

    /**
     * 保存玩家单周boss信息
     * @param $playerId
     * @param $period
     * @param $fields
     * @param $expireSeconds
     */
    public function setPlayerPeriodBoss($playerId, $period, $fields, $expireSeconds){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_PERIOD_BOSS, $playerId, $period));
        $this->redis->hMSet($key, $fields);
        $this->redis->expire($key, $expireSeconds);
    }

    /**
     * 获取玩家单周boss信息
     * @param $playerId
     * @param $period
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerPeriodBoss($playerId, $period, $fields= array()){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_PERIOD_BOSS, $playerId, $period));
        $result =  $this->getInfoByKey($key, $fields);
        return $result;
    }

    /**
     * 自动击杀Boss集合++
     */
    public function addAutoKillerList($serverId,  $playerId, $addScore, $gameBossId, $expireSeconds){
        $key = tt_create_rkey(array(self::AUTO_KILL_PLAYER_LIST, $serverId,  $gameBossId));
        $this->redis->zAdd($key, $addScore, $playerId);
        $this->redis->expire($key, $expireSeconds);
    }

    /**
     * 获取自动击杀Boss集合
     */
    public function getAutoKillerListByScore($serverId, $gameBossId, $minScore, $maxScore, $withscores = true){
        $key = tt_create_rkey(array(self::AUTO_KILL_PLAYER_LIST,$serverId,  $gameBossId));
        return $this->redis->zRangeByScore($key, $minScore, $maxScore, $withscores);
    }

    /**
     * 获取自动击杀Boss集合
     */
    public function getAutoKillerList($serverId, $gameBossId){
        $key = tt_create_rkey(array(self::AUTO_KILL_PLAYER_LIST, $serverId, $gameBossId));
        return $this->redis->zRange($key ,  0, -1);
    }

    /**
     * 获取玩家自动击杀Boss score
     */
    public function getPlayerAutoScore($serverId, $playerId,  $gameBossId){
        $key = tt_create_rkey(array(self::AUTO_KILL_PLAYER_LIST, $serverId, $gameBossId));
        return $this->redis->zScore($key, $playerId);
    }

    /**
     * 自动击杀Boss列表移除玩家
     */
    public function remPlayerAutoList($serverId, $playerId, $gameBossId){
        $key = tt_create_rkey(array(self::AUTO_KILL_PLAYER_LIST, $serverId, $gameBossId));
        $this->redis->zrem($key, $playerId);
    }

    /**
     * 保存玩家单日购买挑战券数量
     * @param $day
     * @param $playerId
     * @param $num
     * @param $expireSecons
     */
    public function setDayBuyBossTicket($day, $playerId, $num, $expireSecons){
        $key = tt_create_rkey(array(self::DAY_BUY_BOSS_TICKET_NUM, $day));
        $this->redis->hIncrBy($key, $playerId, $num);
        if($expireSecons){
            $this->redis->expire($key, $expireSecons);
        }
    }

    /**
     * 获取玩家单日购买挑战券数量
     * @param $day
     * @param $playerId
     * @return int
     */
    public function getDayBuyBossTicket($day, $playerId){
        $key = tt_create_rkey(array(self::DAY_BUY_BOSS_TICKET_NUM, $day));
        return (int)$this->redis->hGet($key, $playerId);
    }

    /**
     * 击杀boss
     * @param int $playerId
     */
    public function triggerKillBoss($data){
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_BOSS, $data['server_id'], 'killBoss', $data);
    }

    /**
     * 结算boss
     * @param int $playerId
     */
    public function triggerFinishFightBoss($gameBossId){
        $data = array(
            'boss_id' => $gameBossId,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $gameBossId, 'finishFightBoss', $data);
    }

    /**
     * 添加玩家世界boss伤害集合(排行)
     * @param $batchNo
     * @param $playerId
     * @param $fightScore
     * @param $ttl
     */
    public function addBossFightScore($serverId, $batchNo, $playerId, $fightScore, $ttl){
        $key = tt_create_rkey(array(self::BOSS_FIGHT_SCORE_LIST, $serverId, $batchNo));
        $this->solidRedis->zAdd($key, $fightScore, $playerId);
        $this->solidRedis->expire($key, $ttl);
    }

    public function addBossFightScoreNoTTL($serverId, $batchNo, $playerId, $fightScore){
        $key = tt_create_rkey(array(self::BOSS_FIGHT_SCORE_LIST, $serverId, $batchNo));
        $this->solidRedis->zAdd($key, $fightScore, $playerId);
    }

    public function expireBossFightScore($serverId, $batchNo, $ttl) {
        $key = tt_create_rkey(array(self::BOSS_FIGHT_SCORE_LIST, $serverId, $batchNo));
        $this->solidRedis->expire($key, $ttl);
    }

    /**
     * 获取玩家世界boss伤害
     * @param $batchNo
     * @param $playerId
     * @return int
     */
    public function getBossFightScore($serverId, $batchNo, $playerId){
        $key = tt_create_rkey(array(self::BOSS_FIGHT_SCORE_LIST, $serverId, $batchNo));
        return (int)$this->solidRedis->zScore($key, $playerId);
    }

    /**
     * 获取世界boss伤害集合列表
     * @param $batchNo
     * @param int $end
     * @return array|void
     */
    public function getBossFightScoreList($serverId, $batchNo, $end = -1){
        $key = tt_create_rkey(array(self::BOSS_FIGHT_SCORE_LIST, $serverId, $batchNo));
        return $this->solidRedis->zRevRange($key, 0, $end, true);
    }

    /**
     * 获取活动boss信息
     * @param $id
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getActivityBossInfo($activityId, $serverId, $fields = array()){
        $key = tt_create_rkey(array(self::ACTIVITY_BOSS, $activityId, $serverId));
        $result =  $this->getInfoByKey($key, $fields);
        if(isset($result['boss_list'])){
            $result['boss_list'] = !empty($result['boss_list'])?json_decode($result['boss_list'], true):array();
        }
        return $result;
    }

    /**
     * 保存活动boss信息
     * @param $activityId
     * @param $fields
     * @param $expireTime
     */
    public function setActivityBossInfo($activityId, $serverId, $fields, $expireTime){
        $key = tt_create_rkey(array(self::ACTIVITY_BOSS, $activityId, $serverId));
        $this->redis->hMSet($key, $fields);
        $this->redis->expireAt($key, $expireTime);
    }


    /**
     * 获取玩家击杀活动boss分数
     * @param $playerId
     * @param $gameBossId
     * @return int
     */
    public function getPlayerActivityKillScore($serverId, $activityId, $playerId){
        $key = tt_create_rkey(array(self::ACTIVITY_BOSS_KILLER_LIST, $activityId, $serverId));
        return (int)$this->redis->zScore($key , $playerId);
    }

    /**
     * 更新玩家击杀活动boss分数
     * @param $playerId
     * @param $gameBossId
     * @return int
     */
    public function setPlayerActivityKillScore($serverId, $playerId, $activityId, $newScore, $expireSeconds){
        $key = tt_create_rkey(array(self::ACTIVITY_BOSS_KILLER_LIST, $activityId, $serverId));
        $this->redis->zAdd($key , $newScore,  $playerId);
        $this->redis->expire($key, $expireSeconds);
    }

    /**
     * 获取击杀活动boss玩家列表
     * @param $playerId
     * @param $gameBossId
     * @return int
     */
    public function getActivityKillPlayerList($serverId, $activityId){
        $key = tt_create_rkey(array(self::ACTIVITY_BOSS_KILLER_LIST, $activityId, $serverId));
        return $this->redis->zRevRange($key , 0,  -1, true);
    }

    /**
     * 保存玩家活动boss信息
     * @param $activityId
     * @param $playerId
     * @param $fields
     * @param $expireSeconds
     */
    public function setPlayerActivityBoss($activityId, $playerId, $fields, $expireSeconds){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_BOSS, $activityId, $playerId));
        $this->redis->hMSet($key , $fields);
        $this->redis->expire($key, $expireSeconds);
    }

    /**
     * 获取玩家活动boss信息
     * @param $id
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerActivityBoss($activityId, $playerId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_BOSS, $activityId, $playerId));
        $result =  $this->getInfoByKey($key, $fields);
        if(isset($result['achievement_reward'])){
            $result['achievement_reward'] = !empty($result['achievement_reward'])?json_decode($result['achievement_reward'], true):array();
        }
        return $result;
    }

    /**
     * 增加玩家活动boss击杀血量
     * @param $activityId
     * @param $playerId
     * @param $fields
     * @param $expireSeconds
     */
    public function hIncrPlayerActivityBossScore($activityId, $playerId, $score, $field = 'score'){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_BOSS, $activityId, $playerId));
        $this->redis->hIncrBy($key, $field, $score);
    }

    /**
     * 刷新活动boss
     * @param int $playerId
     */
    public function triggerFreshActivityBoss($gameBossId){
        $data = array(
            'boss_id' => $gameBossId,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $gameBossId, 'freshActivityBoss', $data);
    }

    /**
     * 结算活动boss
     * @param int $playerId
     */
    public function triggerFinishActivityBoss($activityId, $serverId){
        $data = array(
            'activity_id' => $activityId,
            'server_id' => $serverId,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $activityId, 'finishActivityBoss', $data);
    }
}
