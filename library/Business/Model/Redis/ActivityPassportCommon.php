<?php
class Model_Redis_ActivityPassportCommon extends Model_Redis_Base{

    /**
     * 活动关卡
     */
    const TABLE_PLAYER_ACTIVITY_PASSPORT = 'player_activity_passport_common';

    /**
     * 玩家闯关通行证领取记录
     */
    const TABLE_PLAYER_ACTIVITY_PASSPORT_REWARD    = 'player_activity_passport_reward_common';

    /**
     * 获取通行证
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param array $field
     * @return array|bool|int|string
     */
    public function getPlayerPassportInfo($playerId, $activityId, $field)
    {
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_PASSPORT, $playerId, $activityId]);
        return $this->redis->hMGet($key, $field);
    }

    public function incrPlayerPassport($playerId, $activityId, $field, $count){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_PASSPORT, $playerId, $activityId]);
        $this->redis->hIncrBy($key, $field, $count);
    }

    /**
     * 玩家通行证信息
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $data
     * @param $playerExpireTime
     * @return void
     */
    public function setPlayerActivityPassportInfo($playerId, $activityId, $data, $playerExpireTime) {
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_PASSPORT, $playerId, $activityId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /**
     * 玩家闯关通行证
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $categoryId
     * @param $passportIds
     * @return array|false|void
     * @throws Exception
     */
    public function pipePlayerPassportReward($playerId, $activityId, $passportIds, $field) {
        $keys = [];
        foreach ($passportIds as $passportId) {
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_PASSPORT_REWARD, $playerId, $activityId, $passportId]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }


    /**
     * 获取领取奖励记录
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $passportId
     * @return array|bool|int|string
     */
    public function getPlayerPassportReward($playerId, $activityId, $passportId) {
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_PASSPORT_REWARD, $playerId, $activityId, $passportId]);
        return $this->redis->hGetAll($key);
    }

    /**
     * 玩家闯关通行证
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $passportId
     * @param $data
     * @param $playerExpireTime
     */
    public function setPlayerPassportLevelInfo($playerId, $activityId, $passportId, $data, $playerExpireTime) {
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_PASSPORT_REWARD, $playerId, $activityId, $passportId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }
}