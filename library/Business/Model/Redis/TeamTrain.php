<?php

/*
 * 球队训练
 */
class Model_Redis_TeamTrain extends Model_Redis_Base
{
    const TABLE_PLAYER_TEAM_TRAIN_STAGE = 'player_team_train_stage';//球队训练阶段表
    const TABLE_PLAYER_TEAM_TRAIN_SECRET = 'player_team_train_secret';//球队训练密训表
    //榜单
    const PLAYER_TEAM_TRAIN_RANK = 'player_team_train_rank';

    /**
     * 获取球队训练阶段信息
     */
    public function getPlayerTeamTrainStage($playerId, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_TEAM_TRAIN_STAGE, $playerId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * 保存球队训练阶段信息
     */
    public function incrPlayerTeamTrainStage($playerId, $field, $value, $playerExpireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_TEAM_TRAIN_STAGE, $playerId]);
        $this->redis->hIncrBy($key, $field, $value);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /**
     * 保存球队训练阶段信息
     */
    public function savePlayerTeamTrainStage($playerId, $data, $playerExpireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_TEAM_TRAIN_STAGE, $playerId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }



    /**
     * 获取玩家密训信息
     */
    public function getPlayerSecret($playerId, $floor, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_TEAM_TRAIN_SECRET, $playerId, $floor]);
        return $this->redis->hMGet($key, $field);
    }

    /**
     * [pipePlayerSecret 批量获取玩家密训信息]
     * @param $playerId
     * @param $floors
     * @param $field
     * @Time: 2025/3/5   21:05
     */
    public function pipePlayerSecret($playerId, $floors, $field){
        $keys = [];
        foreach ($floors as $floor){
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_TEAM_TRAIN_SECRET, $playerId, $floor]);
        }
        return $this->redis->pipeline($keys, 'hMGet',$field);
    }

    /**
     * 增加玩家密训信息
     */
    public function incrPlayerSecret($playerId, $floor, $field, $num){
        $key = tt_create_rkey([self::TABLE_PLAYER_TEAM_TRAIN_SECRET, $playerId, $floor]);
        $this->redis->hIncrBy($key, $field, $num);
    }

    /**
     * 保存玩家密训信息
     */
    public function savePlayerSecret($playerId, $floor, $data, $playerExpireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_TEAM_TRAIN_SECRET, $playerId, $floor]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /**
     * [getPlayerTeamTrainRankList 获取玩家排行名数据]
     * @param $serverId
     * @return array|null
     * @Time: 2025/1/10   10:49
     */
    public function getPlayerTeamTrainRankList($serverId, $type, $end=-1) {
        $key = tt_create_rkey(array(self::PLAYER_TEAM_TRAIN_RANK, $serverId, $type));
        return $this->solidRedis->zRevRange($key, 0, $end, true);
    }

    /**
     * [savePlayerBossMoodRank 保存玩家排行名数据]
     * @param $serverId
     * @param $playerId
     * @param $score
     * @Time: 2025/1/10   10:46
     */
    public function savePlayerTeamTrainRank($serverId, $type, $playerId, $score) {
        $key = tt_create_rkey(array(self::PLAYER_TEAM_TRAIN_RANK, $serverId, $type));
        $this->solidRedis->zAdd($key, $score, $playerId);
    }

    /*
     * 获取保存玩家排行名数据
     */
    public function getPlayerTeamTrainRank($serverId, $type, $playerId){
        $key = tt_create_rkey(array(self::PLAYER_TEAM_TRAIN_RANK, $serverId, $type));
        return (int)$this->solidRedis->zScore($key, $playerId);
    }
    
}