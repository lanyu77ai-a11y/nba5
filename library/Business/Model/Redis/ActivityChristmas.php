<?php
class Model_Redis_ActivityChristmas extends Model_Redis_Base {

    /**
     * 圣诞大战活动matchId列表(跨服)
     */
    const ACTIVITY_CHRISTMAS_MATCH_LIST = 'player_activity_christmas_match_list';

    /**
     * 玩家信息快照(跨服)
     */
    const PLAYER_ACTIVITY_CHRISTMAS_PLAYER_INFO = 'player_activity_christmas_player_info';

    /**
     * 玩家阵营投票榜单(跨服)
     */
    const PLAYER_ACTIVITY_CHRISTMAS_CAMP_SCORE_LIST = 'player_activity_christmas_camp_score_list';

    /**
     * 单个阵营总投票数(跨服)
     */
    const ACTIVITY_CHRISTMAS_CAMP_SCORE_LIST = 'activity_christmas_camp_score_list';


    /**
     * 玩家阵营投票(本服)
     */
    const PLAYER_ACTIVITY_CHRISTMAS = 'player_activity_christmas';

    /**
     * 阵营增加战力(跨服)
     */
//    const ACTIVITY_CHRISTMAS_CAMP_ABILITY_LIST = 'activity_christmas_camp_ability_list';

    /**
     * 圣诞大战活动生成matchId记录(跨服)
     */
    const ACTIVITY_CHRISTMAS_MATCH_HISTORY_INFO = 'player_activity_christmas_match_history_info';


    /**
     * 圣诞大战活动玩家投票记录详情(跨服)
     */
    const CROSS_PLAYER_ACTIVITY_CHRISTMAS_DETAIL = 'player_activity_christmas_detail';


    /**
     * 圣诞大战match_info
     */
    const CROSS_CHRISTMAS_MATCH_INFO = 'activity_christmas_match_info';

    /**
     * 生成自增ID
     * @return int
     */
    public function getNewActivityChristmasDetailId() {
        return $this->getCreateId(self::CROSS_PLAYER_ACTIVITY_CHRISTMAS_DETAIL);
    }

    /**
     * 获取卡牌升级等级
     * @param $activityId
     * @param $batchNo
     * @return array|bool|int|string
     */
    public function getActivityChristmasMatchList($activityId, $batchNo) {
        $key = tt_create_rkey(array(self::ACTIVITY_CHRISTMAS_MATCH_LIST, $activityId, $batchNo));
        return $this->crossRedis->zRange($key, 0, -1, true);
    }

    /**
     * 添加玩家球队保卫卡牌升级信息
     * @param $activityId
     * @param $batchNo
     * @param $christmasId
     * @param $matchId
     * @param $expireTime
     * @return void
     */
    public function addActivityChristmasMatchList($activityId, $batchNo, $christmasId, $matchId, $expireTime) {
        $key = tt_create_rkey(array(self::ACTIVITY_CHRISTMAS_MATCH_LIST, $activityId, $batchNo));
        $this->crossRedis->zAdd($key, $matchId, $christmasId);
        $this->crossRedis->expire($key, $expireTime);
    }

    /**
     * 生成match记录 避免重复
     * @param $activityId
     * @param $batchNo
     * @param $JsonData
     * @param $expireTime
     */
    public function setActivityChristmasMatchHistory($activityId, $batchNo, $JsonData, $expireTime) {
        $key = tt_create_rkey(array(self::ACTIVITY_CHRISTMAS_MATCH_HISTORY_INFO, $activityId, $batchNo));
        $this->crossRedis->set($key, $JsonData);
        $this->crossRedis->expire($key, $expireTime);
    }

    /**
     * 获取生成match记录
     * @param $activityId
     * @param $batchNo
     * @return array|bool|string
     */
    public function getActivityChristmasMatchHistory($activityId, $batchNo) {
        $key = tt_create_rkey(array(self::ACTIVITY_CHRISTMAS_MATCH_HISTORY_INFO, $activityId, $batchNo));
        return $this->crossRedis->get($key, true);
    }

    /**
     * 玩家单个阵营投票次数
     * @param $activityId
     * @param $batchNo
     * @param $serverGroupStr
     * @param $playerStr
     * @param $npcId
     * @param $score
     * @param $expireTime
     */
    public function addPlayerActivityChristmasCampScore($activityId, $batchNo, $serverGroupStr, $playerStr, $npcId, $score, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_CHRISTMAS_CAMP_SCORE_LIST, $activityId, $batchNo, $serverGroupStr, $npcId));
        $this->crossRedis->zAdd($key, $score, $playerStr);
        $this->crossRedis->expire($key, $expireTime);
    }

    public function remPlayerActivityChristmasCampScore($activityId, $batchNo, $serverGroupStr, $playerStr, $npcId) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_CHRISTMAS_CAMP_SCORE_LIST, $activityId, $batchNo, $serverGroupStr, $npcId));
        $this->crossRedis->zRem($key, $playerStr);
    }

    /**
     * 获取排行榜key
     * @param $activityId
     * @param $batchNo
     * @param $serverGroupStr
     * @param $npcId
     * @return string
     */
    public function getRankKey($activityId, $batchNo, $serverGroupStr, $npcId) {
        return tt_create_rkey([self::PLAYER_ACTIVITY_CHRISTMAS_CAMP_SCORE_LIST, $activityId, $batchNo, $serverGroupStr, $npcId]);
    }

    /**
     * 获取玩家单个阵营投票次数
     * @param $activityId
     * @param $batchNo
     * @param $serverGroupStr
     * @param $playerStr
     * @param $npcId
     * @return int
     */
    public function getPlayerActivityChristmasCampScore($activityId, $batchNo, $serverGroupStr, $playerStr, $npcId) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_CHRISTMAS_CAMP_SCORE_LIST, $activityId, $batchNo, $serverGroupStr, $npcId));
        return (int)$this->crossRedis->zScore($key, $playerStr);
    }

    /**
     * 玩家阵营投票（本服）
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $npcId
     * @param $data
     * @param $expireTime
     */
    public function addPlayerActivityChristmas($activityId, $batchNo, $playerId, $npcId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_CHRISTMAS, $activityId, $batchNo, $playerId, $npcId));
        foreach (['num'] as $field) {
            if(!empty($data[$field])) {
                $this->redis->hIncrBy($key, $field, $data[$field]);
            }
            unset($data[$field]);
        }
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 重载
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $npcId
     * @param $data
     * @param $expireTime
     */
    public function reloadPlayerActivityChristmas($activityId, $batchNo, $playerId, $npcId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_CHRISTMAS, $activityId, $batchNo, $playerId, $npcId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 获取玩家圣诞大战详情（本服）
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $npcId
     * @param array $filed
     * @return array|bool|int|string
     */
    public function getPlayerActivityChristmas($activityId, $batchNo, $playerId, $npcId, $filed = array()) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_CHRISTMAS, $activityId, $batchNo, $playerId, $npcId));
        if(!empty($filed)) {
            return $this->redis->hMGet($key, $filed);
        } else {
            return $this->redis->hGetAll($key);
        }
    }

    /**
     * 玩家信息快照
     * @param $activityId
     * @param $batchNo
     * @param $serverGroupStr
     * @param $playerStr
     * @param $info
     * @param $expireTime
     */
    public function addPlayerInfo($activityId, $batchNo, $serverGroupStr, $playerStr, $info, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_CHRISTMAS_PLAYER_INFO, $activityId, $batchNo, $serverGroupStr));
        $this->crossRedis->hSet($key, $playerStr, $info);
        $this->crossRedis->expire($key, $expireTime);
    }

    /**
     * 玩家信息快照
     * @param $activityId
     * @param $batchNo
     * @param $serverGroupStr
     * @return array|void
     */
    public function getPlayerInfoList($activityId, $batchNo, $serverGroupStr, $playerStr) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_CHRISTMAS_PLAYER_INFO, $activityId, $batchNo, $serverGroupStr));
        return $this->crossRedis->hGet($key, $playerStr, true);
    }


    /**
     * 单个阵容总投票数
     * @param $activityId
     * @param $batchNo
     * @param $serverGroupStr
     * @param $npcId
     * @param $score
     * @param $expireTime
     */
    public function addActivityChristmasCampScore($activityId, $batchNo, $serverGroupStr, $npcId, $score, $expireTime) {
        $key = tt_create_rkey(array(self::ACTIVITY_CHRISTMAS_CAMP_SCORE_LIST, $activityId, $batchNo, $serverGroupStr));
        $this->crossRedis->zAdd($key, $score, $npcId);
        $this->crossRedis->expire($key, $expireTime);
    }

    /**
     *
     * @param $activityId
     * @param $batchNo
     * @param $serverGroupStr
     * @return array|void
     */
    public function getActivityChristmasCampScoreList($activityId, $batchNo, $serverGroupStr) {
        $key = tt_create_rkey(array(self::ACTIVITY_CHRISTMAS_CAMP_SCORE_LIST, $activityId, $batchNo, $serverGroupStr));
        return $this->crossRedis->zRange($key, 0, -1, true);
    }


    /**
     * 获取单个阵营投票数量
     * @param $activityId
     * @param $batchNo
     * @param $serverGroupStr
     * @param $npcId
     * @return int
     */
    public function getActivityChristmasCampScore($activityId, $batchNo, $serverGroupStr, $npcId) {
        $key = tt_create_rkey(array(self::ACTIVITY_CHRISTMAS_CAMP_SCORE_LIST, $activityId, $batchNo, $serverGroupStr));
        return (int)$this->crossRedis->zScore($key, $npcId);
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

    /**
     * 添加玩家阵营增加战力列表
     * @param $activityId
     * @param $batchNo
     * @param $serverGroupStr
     * @param $npcId
     * @param $score
     * @param $expireTime
     */
//    public function addActivityChristmasCampAbility($activityId, $batchNo, $serverGroupStr, $npcId, $score, $expireTime) {
//        $key = tt_create_rkey(array(self::ACTIVITY_CHRISTMAS_CAMP_ABILITY_LIST, $activityId, $batchNo, $serverGroupStr));
//        $this->crossRedis->zAdd($key, $score, $npcId);
//        $this->crossRedis->expire($key, $expireTime);
//    }

    /**
     * 获取阵容战力列表
     * @param $activityId
     * @param $batchNo
     * @param $serverGroupStr
     * @return array|void
     */
//    public function getActivityChristmasCampAbility($activityId, $batchNo, $serverGroupStr) {
//        $key = tt_create_rkey(array(self::ACTIVITY_CHRISTMAS_CAMP_ABILITY_LIST, $activityId, $batchNo, $serverGroupStr));
//        return $this->crossRedis->zRange($key, 0, -1, true);
//    }

    /**
     * 玩家投票详情
     * @param $id
     * @param $data
     * @param $expireTime
     */
    public function addPlayerActivityChristmasDetail($id, $data, $expireTime) {
        $key = tt_create_rkey(array(self::CROSS_PLAYER_ACTIVITY_CHRISTMAS_DETAIL, $id));
        $this->crossRedis->hMSet($key, $data);
        $this->crossRedis->expire($key, $expireTime);
    }

    /**
     * 保存matchInfo
     * @param $matchId
     * @param $hashKeys
     * @param int $expireTime
     */
    public function setMatchInfo($matchId, $hashKeys, $expireTime = 0) {
        $key = tt_create_rkey([self::CROSS_CHRISTMAS_MATCH_INFO, $matchId]);
        $this->crossRedis->hMSet($key, $hashKeys);
        if ($expireTime) {
            $this->crossRedis->expire($key, $expireTime);
        }
    }

    /**
     * 获取match_info
     * @param $matchId
     * @param array $hashKeys
     * @return array|bool|int|string
     */
    public function getMatchInfo($matchId, array $hashKeys = []) {
        $key = tt_create_rkey([self::CROSS_CHRISTMAS_MATCH_INFO, $matchId]);
        if(!empty($hashKeys)) {
            return $this->crossRedis->hMGet($key, $hashKeys);
        }
        return $this->crossRedis->hGetAll($key);
    }

    /**
     * 获取matchInfoList
     * @param $matchIds
     * @param $hashKeys
     * @return array|false|void
     * @throws Exception
     */
    public function getMatchList($matchIds, $hashKeys) {
        $keys = [];
        foreach ($matchIds as $matchId) {
            $keys[] = tt_create_rkey([self::CROSS_CHRISTMAS_MATCH_INFO, $matchId]);
        }
        return $this->crossRedis->pipeline($keys, 'hMGet', $hashKeys);
    }

}
