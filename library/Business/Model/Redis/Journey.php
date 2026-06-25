<?php

class Model_Redis_Journey extends Model_Redis_Base
{
    /**
     * 玩家征程主表
     */
    const TABLE_PLAYER_JOURNEY = 'player_journey';

    /**
     * 玩家关卡奖励领取记录
     */
    const TABLE_PLAYER_JOURNEY_LEVEL_REWARD = 'player_journey_level_reward';


    /**
     * 获取玩家征程进度
     * @param $playerId
     * @param $field
     * @return array|bool|int|string
     */
    public function getPlayerJourney($playerId, $field)
    {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_JOURNEY, $playerId));
        return $this->getInfoByKey($key, $field);
    }

    /**
     * 保存玩家征程进度
     * @param $playerId
     * @param $field
     * @param $expireTime
     */
    public function setPlayerJourney($playerId, $field, $expireTime)
    {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_JOURNEY, $playerId));
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 获取关卡奖励领取记录
     * @param $playerId
     * @param $levelId
     * @param $field
     * @return array|bool|int|string
     */
    public function getLevelReward($playerId, $levelId, $field)
    {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_JOURNEY_LEVEL_REWARD, $playerId, $levelId));
        return $this->getInfoByKey($key, $field);
    }

    /**
     * 批量获取关卡奖励领取记录
     * @param $playerId
     * @param $levelIds
     * @param $field
     * @return array|false
     */
    public function pipeLevelReward($playerId, $levelIds, $field)
    {
        $keys = [];
        foreach ($levelIds as $levelId) {
            $keys[] = tt_create_rkey(array(self::TABLE_PLAYER_JOURNEY_LEVEL_REWARD, $playerId, $levelId));
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * 保存关卡奖励领取记录
     * @param $playerId
     * @param $levelId
     * @param $field
     * @param $expireTime
     */
    public function setLevelReward($playerId, $levelId, $field, $expireTime)
    {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_JOURNEY_LEVEL_REWARD, $playerId, $levelId));
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }

}
