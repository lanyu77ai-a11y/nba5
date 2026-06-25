<?php
class Model_Redis_ActivityStagePassport extends Model_Redis_Base{

    /**
     * 玩家闯关通行证
     */
    const PLAYER_ACTIVITY_STAGE_PASSPORT_REWARD    = 'player_activity_stage_passport_reward';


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
    public function getPlayerStagePassportInfos($activityId, $batchNo, $playerId, $categoryId, $levelIds)
    {
        $keys = [];
        foreach ($levelIds as $levelId) {
            $keys[] = tt_create_rkey([self::PLAYER_ACTIVITY_STAGE_PASSPORT_REWARD, $activityId, $batchNo, $playerId, $categoryId, $levelId]);
        }
        return $this->redis->pipeline($keys, 'hGetAll');
    }

    /**
     * 获取单个领奖记录
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $categoryId
     * @param $levelId
     * @param $filed
     * @return array|bool|int|string
     */
    public function getPlayerStagePassportInfo($activityId, $batchNo, $playerId, $categoryId, $levelId, $filed = array())
    {
        $key = tt_create_rkey([self::PLAYER_ACTIVITY_STAGE_PASSPORT_REWARD, $activityId, $batchNo, $playerId, $categoryId, $levelId]);
        if(empty($filed)) {
            return $this->redis->hGetAll($key);
        } else {
            return $this->redis->hMGet($key, $filed);
        }
    }

    /**
     * 是否有领奖记录
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $categoryId
     * @param $levelId
     * @return bool
     */
    public function hasPlayerStagePassportInfo($activityId, $batchNo, $playerId, $categoryId, $levelId) {
        $key = tt_create_rkey([self::PLAYER_ACTIVITY_STAGE_PASSPORT_REWARD, $activityId, $batchNo, $playerId, $categoryId, $levelId]);
        return  $this->redis->exists($key);
    }

    /**
     * 玩家闯关通行证
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $categoryId
     * @param $levelId
     * @param $data
     * @param $playerExpireTime
     */
    public function addPlayerStagePassport($activityId, $batchNo, $playerId, $categoryId, $levelId, $data, $playerExpireTime) {
        $key = tt_create_rkey([self::PLAYER_ACTIVITY_STAGE_PASSPORT_REWARD, $activityId, $batchNo, $playerId, $categoryId, $levelId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }
}