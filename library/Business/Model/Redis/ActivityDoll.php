<?php

class Model_Redis_ActivityDoll extends Model_Redis_Base {
    //玩家参与娃娃机表
    const TABLE_PLAYER_ACTIVITY_DOLL = 'player_activity_doll';
    //玩家参与砸金蛋表
    const TABLE_PLAYER_ACTIVITY_EGG = 'player_activity_egg';
    //玩家参与砸金蛋手气值表
    const TABLE_PLAYER_ACTIVITY_EGG_BINGO = 'player_activity_egg_bingo';

    /**
     * [getPlayerDollInfo 获取玩家抓娃娃机信息]
     * @param $playerId
     * @param $activityId
     * @param $field
     * @return array|bool|int|string
     * @Author: Lvzhaoxing
     * @Time: 2024/6/20   17:43
     */
    public function getPlayerDollInfo($playerId, $activityId, $batch, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_DOLL, $playerId, $activityId, $batch]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [incrPlayerDoll 玩家抓娃娃机次数]
     * @param $playerId
     * @param $activityId
     * @param $field
     * @param $value
     * @Author: Lvzhaoxing
     * @Time: 2024/6/20   17:43
     */
    public function incrPlayerDollInfo($playerId, $activityId, $batch, $field, $value, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_DOLL, $playerId, $activityId, $batch]);
        $this->redis->hIncrBy($key, $field, $value);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [setPlayerDollInfo 保存玩家抓娃娃机信息]
     * @param $playerId
     * @param $activityId
     * @param $field
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/6/20   20:08
     */
    public function setPlayerDollInfo($playerId, $activityId, $batch, $field, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_DOLL, $playerId, $activityId, $batch]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [getPlayerEggInfo 获取砸金蛋记录]
     * @param $playerId
     * @param $activityId
     * @param $eggId
     * @param $field
     * @return array|bool|int|string
     * @Author: Lvzhaoxing
     * @Time: 2024/6/21   14:02
     */
    public function getPlayerEggInfo($playerId, $activityId, $eggId, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_EGG, $playerId, $activityId, $eggId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [pipePlayerEgg 批量获取砸金蛋记录]
     * @param $playerId
     * @param $activityId
     * @param $eggIds
     * @param $field
     * @return array|false|void
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/6/21   14:03
     */
    public function pipePlayerEgg($playerId, $activityId, $eggIds, $field){
        $keys = [];
        foreach ($eggIds as $eggId){
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_EGG, $playerId, $activityId, $eggId]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * [incrPlayerEggInfo 保存砸金蛋记录]
     * @param $playerId
     * @param $activityId
     * @param $eggId
     * @param $field
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/6/21   14:02
     */
    public function incrPlayerEggInfo($playerId, $activityId, $eggId, $field, $value, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_EGG, $playerId, $activityId, $eggId]);
        $this->redis->hIncrBy($key, $field, $value);
        $this->redis->expireAt($key, $expireTime);
    }


    /**
     * [setPlayerEggInfo 保存砸金蛋记录]
     * @param $playerId
     * @param $activityId
     * @param $field
     * @Author: Lvzhaoxing
     * @Time: 2024/6/20   17:43
     */
    public function setPlayerEggInfo($playerId, $activityId, $eggId, $field, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_EGG, $playerId, $activityId, $eggId]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [getPlayerEggBingoInfo 获取玩家砸金蛋手气值]
     * @param $playerId
     * @param $activityId
     * @param $field
     * @return array|bool|int|string
     * @Author: Lvzhaoxing
     * @Time: 2024/6/20   17:43
     */
    public function getPlayerEggBingoInfo($playerId, $activityId, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_EGG_BINGO, $playerId, $activityId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [incrPlayerEggBingoInfo 保存玩家砸金蛋手气值]
     * @param $playerId
     * @param $activityId
     * @param $field
     * @param $value
     * @Author: Lvzhaoxing
     * @Time: 2024/6/20   17:43
     */
    public function incrPlayerEggBingoInfo($playerId, $activityId, $field, $value, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_EGG_BINGO, $playerId, $activityId]);
        $this->redis->hIncrBy($key, $field, $value);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [setPlayerEggBingoInfo 保存玩家砸金蛋手气值]
     * @param $playerId
     * @param $activityId
     * @param $field
     * @Author: Lvzhaoxing
     * @Time: 2024/6/20   17:43
     */
    public function setPlayerEggBingoInfo($playerId, $activityId, $field, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_EGG_BINGO, $playerId, $activityId]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }
}
