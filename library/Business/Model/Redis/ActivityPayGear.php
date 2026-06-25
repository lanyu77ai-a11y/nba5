<?php
class Model_Redis_ActivityPayGear extends Model_Redis_Base {

    //玩家每日充值累计
    const PLAYER_ACTIVITY_PAY_GEAR = 'player_activity_pay_gear';

    /**
     * [getActivityPayGearInfo 获取充值金额]
     * @param $playerId
     * @param $batchNo
     * @param $activityId
     * @param array $field
     * @return array|bool|int|string
     * @Author: Lvzhaoxing
     * @Time: 2023/8/25   17:31
     */
    public function getActivityPayGearInfo($playerId, $activityId, $batchNo,  $field=[]){
        $key = tt_create_rkey([self::PLAYER_ACTIVITY_PAY_GEAR, $playerId, $activityId, $batchNo]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [pipeActivityPayGearList 批量获取每日充值金额]
     * @param $playerId
     * @param $activityId
     * @param $batchNos
     * @param $field
     * @Author: Lvzhaoxing
     * @Time: 2023/8/28   10:28
     */
    public function pipeActivityPayGearList($playerId, $activityId, $batchNos, $field){
        $keys = [];
        foreach ($batchNos as $batchNo){
            $keys[] = tt_create_rkey([self::PLAYER_ACTIVITY_PAY_GEAR, $playerId, $activityId, $batchNo]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * [incrActivityPayGear 累计金额]
     * @param $playerId
     * @param $batchNo
     * @param $activityId
     * @param $count
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2023/8/25   17:31
     */
    public function incrActivityPayGear($playerId, $activityId, $batchNo, $count, $expireTime){
        $key = tt_create_rkey([self::PLAYER_ACTIVITY_PAY_GEAR, $playerId, $activityId, $batchNo]);
        $this->redis->hIncrBy($key, 'amount', $count);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [setActivityPayGear 设置每日充值金额]
     * @param $playerId
     * @param $activityId
     * @param $batchNo
     * @param $field
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2023/8/28   15:45
     */
    public function setActivityPayGear($playerId, $activityId, $batchNo,$field, $expireTime){
        $key = tt_create_rkey([self::PLAYER_ACTIVITY_PAY_GEAR, $playerId, $activityId, $batchNo]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }
}
