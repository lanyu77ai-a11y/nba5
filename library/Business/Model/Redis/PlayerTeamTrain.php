<?php

/*
 * 球队训练
 */
class Model_Redis_PlayerTeamTrain extends Model_Redis_Base
{
    const TABLE_PLAYER_TEAM_TRAIN_STAGE = 'player_activity_team_train_stage';//球队训练阶段表
    const TABLE_PLAYER_TEAM_TRAIN_SECRET = 'player_activity_team_train_secret';//球队训练密训表
    const PLAYER_TEAM_TRAIN_RANK = 'player_team_train_rank';//排行榜

    /**
     * 获取球队训练阶段信息
     */
    public function getPlayerTeamTrainStage($playerId, $activityId, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_TEAM_TRAIN_STAGE, $playerId, $activityId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * 保存球队训练阶段信息
     */
    public function incrPlayerTeamTrainStage($playerId, $activityId, $field, $value, $playerExpireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_TEAM_TRAIN_STAGE, $playerId, $activityId]);
        $this->redis->hIncrBy($key, $field, $value);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /**
     * 保存球队训练阶段信息
     */
    public function savePlayerTeamTrainStage($playerId, $activityId, $data, $playerExpireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_TEAM_TRAIN_STAGE, $playerId, $activityId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /**
     * 获取玩家密训信息
     */
    public function getPlayerSecret($playerId, $activityId, $floor, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_TEAM_TRAIN_SECRET, $playerId, $activityId, $floor]);
        return $this->redis->hMGet($key, $field);
    }

    /**
     * [pipePlayerSecret 批量获取玩家密训信息]
     * @param $playerId
     * @param $floors
     * @param $field
     * @Time: 2025/3/5   21:05
     */
    public function pipePlayerSecret($playerId, $activityId, $floors, $field){
        $keys = [];
        foreach ($floors as $floor){
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_TEAM_TRAIN_SECRET, $playerId, $activityId, $floor]);
        }
        return $this->redis->pipeline($keys, 'hMGet',$field);
    }

    /**
     * 增加玩家密训信息
     */
    public function incrPlayerSecret($playerId, $activityId, $floor, $field, $num){
        $key = tt_create_rkey([self::TABLE_PLAYER_TEAM_TRAIN_SECRET, $playerId, $activityId, $floor]);
        $this->redis->hIncrBy($key, $field, $num);
    }

    /**
     * 保存玩家密训信息
     */
    public function savePlayerSecret($playerId, $activityId, $floor, $data, $playerExpireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_TEAM_TRAIN_SECRET, $playerId, $activityId, $floor]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }


    /**
     * @desc 添加集卡排行榜
     * @param $serverId
     * @param $activityId
     * @param $playerId
     * @param $addScore
     * @param $activityExpireAtTime
     * @return void
     */
    public function saveRank($serverId, $playerId, $activityId, $addScore, $activityExpireAtTime){
        $key = tt_create_rkey(array(self::PLAYER_TEAM_TRAIN_RANK, $serverId, $activityId));
        $this->solidRedis->zAdd($key, $addScore, $playerId);
        $this->solidRedis->expireAt($key, $activityExpireAtTime+7*86400);
    }

    /**
     * @desc 获取集卡排行榜
     * @param $serverId
     * @param $activityId
     * @param $period
     * @param $type int 类型 0:球员1:教练
     * @param $start
     * @param $end
     * @param $withscores
     * @return array|null
     */
    public function getRankList($serverId, $activityId, $start = 0, $end = -1){
        $key = tt_create_rkey(array(self::PLAYER_TEAM_TRAIN_RANK, $serverId, $activityId));
        return $this->solidRedis->zRevRange($key, $start, $end, true);
    }
}