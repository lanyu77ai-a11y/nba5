<?php
class Model_Redis_BossMood extends Model_Redis_Base {

    //挑战boss记录
    const TABLE_PLAYER_BOSS_MOOD = 'player_boss_mood';

    //榜单
    const PLAYER_BOSS_MOOD_RANK = 'player_boss_mood_rank';

    /**
     * [getPlayerBossMoodInfo 获取挑战记录]
     * @param $playerId
     * @param $batch
     * @param $field
     * @Time: 2025/1/15   15:43
     */
    public function getPlayerBossMoodInfo($playerId, $batch, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_BOSS_MOOD, $playerId, $batch]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [savePlayerBossMood 保存挑战记录]
     * @param $playerId
     * @param $batch
     * @param $data
     * @param $playerExpireTime
     * @Author: Lvzhaoxing
     * @Time: 2025/1/15   15:45
     */
    public function savePlayerBossMood($playerId, $batch, $data, $playerExpireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_BOSS_MOOD, $playerId, $batch]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /**
     * [incrPlayerBossMood 保存挑战记录]
     * @param $playerId
     * @param $batch
     * @param $num
     * @Time: 2025/1/15   16:11
     */
    public function incrPlayerBossMood($playerId, $batch, $num, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_BOSS_MOOD, $playerId, $batch]);
        $this->redis->hIncrBy($key, $field, $num);
    }

    /**
     * [getPlayerBossMoodRankList 获取玩家排行名数据]
     * @param $serverId
     * @return array|null
     * @Time: 2025/1/10   10:49
     */
    public function getPlayerBossMoodRankList($serverId, $batch, $end=-1) {
        $key = tt_create_rkey(array(self::PLAYER_BOSS_MOOD_RANK, $serverId, $batch));
        return $this->solidRedis->zRevRange($key, 0, $end, true);
    }

    /**
     * [savePlayerBossMoodRank 保存玩家排行名数据]
     * @param $serverId
     * @param $playerId
     * @param $score
     * @Time: 2025/1/10   10:46
     */
    public function savePlayerBossMoodRank($serverId, $batch, $playerId, $score) {
        $key = tt_create_rkey(array(self::PLAYER_BOSS_MOOD_RANK, $serverId, $batch));
        $this->solidRedis->zAdd($key, $score, $playerId);
    }

    /*
     * 获取保存玩家排行名数据
     */
    public function getPlayerBossMoodRank($serverId, $batch, $playerId){
        $key = tt_create_rkey(array(self::PLAYER_BOSS_MOOD_RANK, $serverId, $batch));
        return (int)$this->solidRedis->zScore($key, $playerId);
    }
}
