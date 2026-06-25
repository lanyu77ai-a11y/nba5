<?php
class Model_Redis_ActivityPassport extends Model_Redis_Base{

    /**
     * 活动关卡
     */
    const PLAYER_ACTIVITY_PASSPORT = 'player_activity_passport';

    /**
     * 玩家闯关通行证领取记录
     */
    const PLAYER_ACTIVITY_PASSPORT_REWARD    = 'player_activity_passport_reward';

    /**
     * 获取通行证
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param array $filed
     * @return array|bool|int|string
     */
    public function getPlayerPassportInfo($activityId, $batchNo, $playerId, $filed = array())
    {
        $key = tt_create_rkey([self::PLAYER_ACTIVITY_PASSPORT, $activityId, $batchNo, $playerId]);
        if(empty($filed)) {
            return $this->redis->hGetAll($key);
        } else {
            return $this->redis->hMGet($key, $filed);
        }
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
    public function setPlayerActivityPassportInfo($activityId, $batchNo, $playerId, $data, $playerExpireTime) {
        $key = tt_create_rkey([self::PLAYER_ACTIVITY_PASSPORT, $activityId, $batchNo, $playerId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /**
     * 玩家闯关通行证
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $categoryId
     * @param $levelIds
     * @return array|false|void
     * @throws Exception
     */
    public function getPlayerPassportRewardInfos($activityId, $batchNo, $playerId, $levelIds) {
        $keys = [];
        foreach ($levelIds as $levelId) {
            $keys[] = tt_create_rkey([self::PLAYER_ACTIVITY_PASSPORT_REWARD, $activityId, $batchNo, $playerId, $levelId]);
        }
        return $this->redis->pipeline($keys, 'hGetAll');
    }


    /**
     * 获取领取奖励记录
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $levelId
     * @return array|bool|int|string
     */
    public function getPlayerPassportLevelInfo($activityId, $batchNo, $playerId, $levelId) {
        $key = tt_create_rkey([self::PLAYER_ACTIVITY_PASSPORT_REWARD, $activityId, $batchNo, $playerId, $levelId]);
        return $this->redis->hGetAll($key);
    }

    /**
     * 玩家闯关通行证
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $levelId
     * @param $data
     * @param $playerExpireTime
     */
    public function setPlayerPassportLevelInfo($activityId, $batchNo, $playerId, $levelId, $data, $playerExpireTime) {
        $key = tt_create_rkey([self::PLAYER_ACTIVITY_PASSPORT_REWARD, $activityId, $batchNo, $playerId, $levelId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }
}