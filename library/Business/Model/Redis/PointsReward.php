<?php
class Model_Redis_PointsReward extends Model_Redis_Base
{
    //积分奖励领取表
    const TABLE_PLAYER_POINTS_REWARD = 'player_points_reward';

    /*
     * 获取领取记录
     */
    public function getPlayerPointsRewardInfo($playerId, $activityId, $batchNo, $pointsId, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_POINTS_REWARD, $playerId, $activityId, $batchNo, $pointsId]);
        return $this->getInfoByKey($key, $field);
    }

    /*
     * 保存领取记录
     */
    public function incrPlayerPointsReward($playerId, $activityId, $batchNo, $pointsId, $field, $num){
        $key = tt_create_rkey([self::TABLE_PLAYER_POINTS_REWARD, $playerId, $activityId, $batchNo, $pointsId]);
        return $this->redis->hIncrBy($key, $field, $num);
    }

    /*
     * 保存领取记录
     */
    public function savePlayerPointsReward($playerId, $activityId, $batchNo, $pointsId, $data, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_POINTS_REWARD, $playerId, $activityId, $batchNo, $pointsId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

}
