<?php

/**
 * @Notes:欧气抽
 * @Interface Model_Redis_ActivityPumping
 * @author: Lvzhaoxing
 * @Time: 2024/9/20   10:58
 */
class Model_Redis_ActivityPumping extends Model_Redis_Base {

    //玩家欧气抽表
    const TABLE_PLAYER_ACTIVITY_PUMPING = 'player_activity_pumping';
    //历史最低抽信息
    const PLAYER_ACTIVITY_PUMPING_MIN = 'player_activity_pumping_min';
    //历史最高抽信息
    const PLAYER_ACTIVITY_PUMPING_MAX = 'player_activity_pumping_max';
    //榜单
    const PLAYER_ACTIVITY_PUMPING_RANK = 'player_activity_pumping_rank';
    //跨服玩家数据
    const PLAYER_ACTIVITY_PUMPING_PLAYER_INFO = 'player_activity_pumping_player_info';
    //领取成就奖励表
    const TABLE_PLAYER_ACTIVITY_PUMPING_POINTS_REWARD = 'player_activity_pumping_points_reward';

    /**
     * [getPlayerActivityPumping 获取玩家欧气抽记录]
     * @param $playerId
     * @param $activityId
     * @param $field
     * @return array|bool|int|string
     * @Time: 2024/9/20   11:03
     */
    public function getPlayerActivityPumping($playerId, $activityId, $field) {
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_PUMPING, $playerId, $activityId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [setPlayerActivityPumping 设置玩家欧气抽记录]
     * @param $playerId
     * @param $activityId
     * @param $fields
     * @param $expireAtTime
     * @Time: 2024/9/20   11:02
     */
    public function setPlayerActivityPumping($playerId, $activityId, $fields, $expireAtTime) {
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_PUMPING, $playerId, $activityId]);
        $this->redis->hMSet($key, $fields);
        $this->redis->expireAt($key, $expireAtTime);
    }

    /**
     * [incrPlayerActivityPumping 自增玩家欧气抽数据]
     * @param $playerId
     * @param $activityId
     * @param $num
     * @Author: Lvzhaoxing
     * @Time: 2024/9/20   11:13
     */
    public function incrPlayerActivityPumping($playerId, $activityId, $field, $num){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_PUMPING, $playerId, $activityId]);
        $this->redis->hIncrBy($key, $field, $num);
    }

    /**
     * [getPlayerActivityPumpingMin 获取玩家最小抽信息]
     * @param $playerId
     * @param $activityId
     * @param $fields
     * @param $expireAtTime
     * @Author: Lvzhaoxing
     * @Time: 2024/9/20   11:33
     */
    public function getPlayerActivityPumpingMin($playerId, $activityId){
        $key = tt_create_rkey([self::PLAYER_ACTIVITY_PUMPING_MIN, $playerId, $activityId]);
        return $this->redis->get($key);
    }

    /**
     * [setPlayerActivityPumpingMin 保存玩家最小抽信息]
     * @param $playerId
     * @param $activityId
     * @param $fields
     * @param $expireAtTime
     * @Author: Lvzhaoxing
     * @Time: 2024/9/20   11:33
     */
    public function setPlayerActivityPumpingMin($playerId, $activityId, $fields, $expireAtTime){
        $key = tt_create_rkey([self::PLAYER_ACTIVITY_PUMPING_MIN, $playerId, $activityId]);
        $this->redis->set($key, $fields, $expireAtTime);
    }

    /**
     * [getPlayerActivityPumpingMax 获取玩家最大抽信息]
     * @param $playerId
     * @param $activityId
     * @param $fields
     * @param $expireAtTime
     * @Author: Lvzhaoxing
     * @Time: 2024/9/20   11:33
     */
    public function getPlayerActivityPumpingMax($playerId, $activityId){
        $key = tt_create_rkey([self::PLAYER_ACTIVITY_PUMPING_MAX, $playerId, $activityId]);
        return $this->redis->get($key);
    }

    /**
     * [setPlayerActivityPumpingMax 保存玩家最大抽信息]
     * @param $playerId
     * @param $activityId
     * @param $fields
     * @param $expireAtTime
     * @Author: Lvzhaoxing
     * @Time: 2024/9/20   11:33
     */
    public function setPlayerActivityPumpingMax($playerId, $activityId, $fields, $expireAtTime){
        $key = tt_create_rkey([self::PLAYER_ACTIVITY_PUMPING_MAX, $playerId, $activityId]);
        $this->redis->set($key, $fields, $expireAtTime);
    }




    /**
     * 获取排行榜key
     * @param $activityId
     * @param $batchNo
     * @param $serverGroupStr
     * @param $npcId
     * @return string
     */
    public function getRankKey($type, $activityId, $batchNo, $serverGroupStr) {
        return tt_create_rkey([self::PLAYER_ACTIVITY_PUMPING_RANK, $type, $activityId, $batchNo, $serverGroupStr]);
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
     * 获取指定排行数据
     * @param $key
     * @param $start
     * @param $end
     * @param bool $withScores
     * @return array|void
     */
    public function zRange($key, $start, $end, $withScores = true) {
        return $this->crossRedis->zRange($key, $start, $end, $withScores);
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
     * [setActivityPumpingRank 保存欧气榜单]
     * @param $activityId
     * @param $serverGroupStr
     * @param $score
     * @param $playerStr
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/9/20   13:23
     */
    public function setActivityPumpingRank($type, $activityId, $batchNo, $serverGroupStr, $score, $playerStr, $expireTime){
        $key = tt_create_rkey([self::PLAYER_ACTIVITY_PUMPING_RANK, $type, $activityId, $batchNo, $serverGroupStr]);
        $this->crossRedis->zAdd($key, $score, $playerStr);
        $this->crossRedis->expire($key, $expireTime);
    }

    /**
     * [getPlayerInfoList 跨服玩家数据]
     * @Time: 2024/9/20   14:27
     */
    public function getPlayerInfoList($activityId, $batchNo, $serverGroupStr, $playerStr) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_PUMPING_PLAYER_INFO, $activityId, $batchNo, $serverGroupStr));
        return $this->crossRedis->hGet($key, $playerStr, true);
    }

    /**
     * [setPlayerInfo 跨服玩家数据]
     * @Time: 2024/9/20   13:36
     */
    public function setPlayerInfoList($activityId, $batchNo, $serverGroupStr, $playerStr, $fields, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_PUMPING_PLAYER_INFO, $activityId, $batchNo, $serverGroupStr));
        $this->crossRedis->hSet($key, $playerStr, $fields);
        $this->crossRedis->expire($key, $expireTime);
    }

    /**
     * [getPlayerPointsReward 成就奖励领取记录]
     * @return array|bool|int|string
     * @Author: Lvzhaoxing
     * @Time: 2024/9/21   13:43
     */
    public function getPlayerPointsReward($playerId, $activityId, $batchNo, $pointsRewardId, $field){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_ACTIVITY_PUMPING_POINTS_REWARD, $playerId, $activityId, $batchNo, $pointsRewardId));
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [setPlayerPointsReward 保存成就奖励领取记录]
     * @Author: Lvzhaoxing
     * @Time: 2024/9/21   13:45
     */
    public function setPlayerPointsReward($playerId, $activityId, $batchNo, $pointsRewardId, $fields, $expireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_ACTIVITY_PUMPING_POINTS_REWARD, $playerId, $activityId, $batchNo, $pointsRewardId));
        $this->redis->hMSet($key, $fields);
        $this->redis->expireAt($key, $expireTime);
    }

}