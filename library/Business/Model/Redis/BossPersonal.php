<?php
class Model_Redis_BossPersonal extends Model_Redis_Base {
  //个人boss信息
    const TABLE_PLAYER_BOSS_PERSONAL = 'player_boss_personal';
    //个人boss击杀批次表
    const TABLE_PLAYER_BOSS_PERSONAL_PERIOD = 'player_boss_personal_period';

    /**
     * [getPlayerBossPersonal 获取玩家boss信息]
     * @param $playerId
     * @Time: 2025/1/13   17:09
     */
    public function getPlayerBossPersonal($playerId, $field) {
        $key = tt_create_rkey([self::TABLE_PLAYER_BOSS_PERSONAL, $playerId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [savePlayerBossPersonal 保存玩家boss信息]
     * @param $playerId
     * @param $data
     * @param $playerExpireTime
     * @Time: 2025/1/13   17:11
     */
    public function savePlayerBossPersonal($playerId, $data, $playerExpireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_BOSS_PERSONAL, $playerId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /**
     * [getPlayerBossPersonalPeriod 获取玩家boss批次信息]
     * @param $playerId
     * @param $batch
     * @param $field
     * @return array|bool|int|string
     * @Time: 2025/1/14   11:42
     */
    public function getPlayerBossPersonalPeriod($playerId, $batch, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_BOSS_PERSONAL_PERIOD, $playerId, $batch]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [savePlayerBossPersonalPeriod 保存玩家boss批次信息]
     * @param $playerId
     * @param $data
     * @param $playerExpireTime
     * @Time: 2025/1/13   17:11
     */
    public function savePlayerBossPersonalPeriod($playerId, $batch, $data, $playerExpireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_BOSS_PERSONAL_PERIOD, $playerId, $batch]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /**
     * [incrPlayerBossPersonalPeriod 保存玩家boss批次信息次数]
     * @param $playerId
     * @param $batch
     * @param $num
     * @param $playerExpireTime
     * @Time: 2025/1/14   15:02
     */
    public function incrPlayerBossPersonalPeriod($playerId, $batch, $num, $playerExpireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_BOSS_PERSONAL_PERIOD, $playerId, $batch]);
        $this->redis->hIncrBy($key, 'swept_num', $num);
        $this->redis->expireAt($key, $playerExpireTime);
    }
}
