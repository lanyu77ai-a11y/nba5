<?php

/**
 * 天梯赛Redis操作类
 * 
 * @desc 处理天梯赛相关Redis操作
 * 
 */
class Model_Redis_Ladder extends Model_Redis_Base
{

    const TABLE_PLAYER_LADDER_SEASON = 'player_ladder_season';
    const TABLE_LADDER_SEASON = 'ladder_season';
    const LADDER_RANK_LIST = 'ladder_rank_list';
    const PLAYER_LADDER_OPPONENTS = 'player_ladder_opponents';
    const PLAYER_LADDER_REPORT = 'player_ladder_report';
    const PLAYER_LADDER_REPORT_LIST = 'player_ladder_report_list';
    const PLAYER_LADDER_BATCH = 'player_ladder_batch';
    const PLAYER_LADDER_REWARD = 'player_ladder_reward';

    /**
     * hMGet||hGetAll
     * @param $key
     * @param array $hashKeys
     * @param bool $isSolid
     * @return array|bool|int|string
     */
    protected function getInfo($key, array $hashKeys = array(), $redis = null ) {
        if (empty($redis)){
            $redis = $this->redis;
        }
        if(!empty($hashKeys)) {
            return $redis->hMGet($key, $hashKeys);
        }
        return $redis->hGetAll($key);
    }
    /**
     * 获取玩家天梯数据
     * 
     * @param int $playerId 玩家ID
     * @param array $fields 查询字段
     * @return array
     */
    public function getPlayerLadderInfo($playerId, $fields = array())
    {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_LADDER_SEASON, $playerId));
        return $this->getInfo($key, $fields);
    }

    /**
     * 设置玩家天梯数据
     * 
     * @param int $playerId 玩家ID
     * @param int $seasonId 赛季ID
     * @param array $data 数据
     * @param int $expireTime 过期时间
     */
    public function setPlayerLadderInfo($playerId, $data, $expireTime = 0)
    {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_LADDER_SEASON, $playerId));
        $this->redis->hMSet($key, $data);
        if ($expireTime > 0) {
            $this->redis->expireAt($key, $expireTime);
        }
    }

    public function getLadderSeasonInfoByPeriod($period, $serverId = 0, array $hashKeys = [])
    {
        $key = tt_create_rkey([self::TABLE_LADDER_SEASON, $period, $serverId]);
        return $this->getInfo($key, $hashKeys, $this->crossRedis);
    }


    public function exchangeRankList($period, $attackerId, $defenderId, $defenderIsNpc, $rankServerId = 0, $attackServerId = "", $defenseServerId = "", $expireTime = 0)
    {
        $key = tt_create_rkey([self::LADDER_RANK_LIST, $period, $rankServerId]);
  
        $attackerMember = "{$attackerId}:0:{$attackServerId}";
        // 防守方可能是玩家也可能是 NPC
        if ($defenderIsNpc){
            $defenderMember = "{$defenderId}:{$defenderIsNpc}";
        }else{
            $defenderMember = "{$defenderId}:{$defenderIsNpc}:{$defenseServerId}";
        }

        // 1. 查出双方在开打前的真实排名(Score)
        $attackerScore = $this->crossRedis->zScore($key, $attackerMember);
        $defenderScore = $this->crossRedis->zScore($key, $defenderMember);

        // 如果防守方都不在榜单上（可能是脏数据或刚被别人打掉），结算异常
        if ($defenderScore === false) {
            E(Constant_Status::TOWER_DETAIL_EMPTY);
        }

        if ($attackerScore === false) {
            // 【场景 A：萌新首次打榜】
            // 进攻方拿走防守方的排名
            $this->crossRedis->zAdd($key, $defenderScore, $attackerMember);
            // 防守方（不管是不是 NPC）直接被踢出排行榜
            $this->crossRedis->zRem($key, $defenderMember);
        } else {
            // 【场景 B：榜上玩家往前爬】
            // 为了防止进攻方原来的排名变成"空洞"，双方必须互换 Score
            $this->crossRedis->zAdd($key, $defenderScore, $attackerMember); // 进攻方上位
            $this->crossRedis->zAdd($key, $attackerScore, $defenderMember); // 防守方掉落到进攻方原来的位置
        }

        $this->setPlayerRankRewards($attackServerId,Constant_Param::RANK_REWARD_TYPE_LADDER_SEASON, $attackerId, $period, ['rank' => $defenderScore], $expireTime);
        if (!$defenderIsNpc) {
            $this->setPlayerRankRewards($defenseServerId,Constant_Param::RANK_REWARD_TYPE_LADDER_SEASON, $defenderId, $period, ['rank' => $attackerScore], $expireTime);
        }
    }

     /**
     * 获取玩家在排行榜中的当前排名
     * @param int $playerId 玩家ID
     * @param int $serverId 服务器ID
     * @param int $period 赛季周期
     * @param int $rankServerId 排行榜所属服务器ID
     * @return int 排名（0表示未上榜）
     */
    public function getPlayerCurrentRank($playerId, $serverId, $period, $rankServerId = 0)
    {
        $key = tt_create_rkey([self::LADDER_RANK_LIST, $period, $rankServerId]);
        $member = "{$playerId}:0:{$serverId}";
        // zRevRank 返回排名（0为最高），不存在返回null
        $rank = $this->crossRedis->zScore($key, $member);
        return !empty($rank)? $rank : 0; // 转换为从1开始的排名
    }

    public function getRankList($period, $limit = 100, $serverId = 0)
    {
        $key = tt_create_rkey([self::LADDER_RANK_LIST, $period, $serverId]);
        return $this->crossRedis->zRevRange($key, 0, $limit, true);
    }

    /**
     * 排行榜分页（按 score 升序：score 越小排名越靠前）
     * 返回格式与 phpredis 的 zRange 一致：withScores=true 时为 member=>score 的 map
     */
    public function getRankPage($period,  $page = 0, $limit = 20, $withScores = true, $serverId = 0)
    {
        $page = max(0, (int)$page);
        $limit = max(1, (int)$limit);
        $start = $page * $limit;
        $end = $start + $limit - 1;

        $key = tt_create_rkey([self::LADDER_RANK_LIST, $period, $serverId]);
        return $this->crossRedis->zRange($key, $start, $end, $withScores);
    }

    public function getRankByScore($period, $score, $serverId = 0)
    {
        return $this->getRankByScoreRange($period,  $score, $score, false, $serverId);
    }
    /**
     * 按 score 区间取排行榜成员（不分页）
     * - $minScore/$maxScore 支持数字或 Redis 特殊值："-inf" / "+inf"
     * - $withScores=true 时返回 member=>score
     */
    public function getRankByScoreRange($period,  $minScore, $maxScore, $withScores = false, $serverId = 0)
    {
        $key = tt_create_rkey([self::LADDER_RANK_LIST, $period, $serverId]);
        return $this->crossRedis->zRangeByScore($key, $minScore, $maxScore, $withScores);
    }

    /**
     * 按 score 区间取排行榜成员（分页）
     * - $offset/$count 对应 Redis 的 LIMIT offset count
     * - $withScores=true 时返回 member=>score
     */
    public function getRankByScorePage($period, $minScore, $maxScore, $offset, $count, $withScores = false, $serverId = 0)
    {
        $key = tt_create_rkey([self::LADDER_RANK_LIST, $period, $serverId]);
        $options = [
            'withscores' => (bool)$withScores,
            'limit' => [(int)$offset, (int)$count],
        ];
        return $this->crossRedis->zRangeByScoreWithOptions($key, $minScore, $maxScore, $options);
    }

    public function setPlayerLadderCopponents($playerId, $opponents, $expireTime = 0)
    {
        $key = tt_create_rkey([self::PLAYER_LADDER_OPPONENTS, $playerId]);
        $this->redis->set($key, $opponents, true);
        $this->redis->expireAt($key, $expireTime);
    }
    public function getPlayerLadderOpponents($playerId)
    {
        $key = tt_create_rkey(array(self::PLAYER_LADDER_OPPONENTS, $playerId));
        return $this->redis->get($key, true);
    }


    public function setPlayerRankRewards($serverId, $type, $playerId, $period, $data, $expireTime = 0)
    {
        $key = tt_create_rkey([self::PLAYER_LADDER_REWARD,  $period ,$serverId, $type, $playerId]);
        $this->crossRedis->hMSet($key, $data);
        if ($expireTime) {
            $this->crossRedis->expire($key, $expireTime);
        }
    }


    public function hasAnyReward($serverId, $type, $playerId, $period)
    {
        $key = tt_create_rkey([self::PLAYER_LADDER_REWARD, $period, $serverId, $type, $playerId]);
        $allData = $this->crossRedis->hGetAll($key);
        if (empty($allData)) {
            return false;
        }
        // 使用 array_keys 提取所有字段名，然后剔除 'rank'
        $rewardFields = array_diff(array_keys($allData), ['rank']);
        return !empty($rewardFields);
    }
    public function getPlayerRankRewards($serverId, $type, $playerId, $period, $field = [])
    {
        $key = tt_create_rkey([self::PLAYER_LADDER_REWARD,  $period ,$serverId, $type, $playerId]);
        return $this->getInfo($key, $field,$this->crossRedis);
    }

    public function addPlayerLadderReportList( $serverId, $period, $playerId, $data, $expireTime)
    {
        $key = tt_create_rkey([self::PLAYER_LADDER_REPORT_LIST, $serverId, $period, $playerId]);
        $this->crossRedis->rPush($key, json_encode($data));
        $this->crossRedis->expire($key, $expireTime);
    }

    public function getPlayerLadderReportList($serverId, $period, $playerId, $start = 0, $end = -1)
    {
        $key = tt_create_rkey([self::PLAYER_LADDER_REPORT_LIST, $serverId, $period, $playerId]);
        return $this->crossRedis->lRange($key, $start, $end);
    }


    public function getPlayerLadderBatch($type,$playerId, $period, $field = array())
    {
        $key = tt_create_rkey([self::PLAYER_LADDER_BATCH, $type, $playerId, $period]);
        return $this->getInfo($key, $field);
    }


    public function incrPlayerLadderBatch($type, $playerId, $period, $field, $count, $playerExpireTime)
    {
        $key = tt_create_rkey([self::PLAYER_LADDER_BATCH, $type, $playerId, $period]);
        $this->redis->hIncrBy($key, $field, $count);
        
        if ($this->redis->ttl($key) === -1) {
            $this->redis->expireAt($key, $playerExpireTime);
        }
    } 
}
