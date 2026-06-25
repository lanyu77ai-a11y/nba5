<?php
class Model_Redis_ActivityPayGearReceive extends Model_Redis_Base {

    //玩家领取任务记录
    const PLAYER_ACTIVITY_PAY_GEAR_RECEIVE = 'player_activity_pay_gear_receive';
    //玩家领取累计任务记录
    const PLAYER_ACTIVITY_PAY_GEAR_RECEIVE_PROGRESS = 'player_activity_pay_gear_receive_progress';

    /**
     * [getActivityPayGearReceiveInfo 获取领取记录]
     * @param $playerId
     * @param $gearDetailId
     * @param array $field
     * @return array|bool|int|string
     * @Author: Lvzhaoxing
     * @Time: 2023/8/25   17:31
     */
    public function getActivityPayGearReceiveInfo($playerId, $gearDetailId, $field=[]){
        $key = tt_create_rkey([self::PLAYER_ACTIVITY_PAY_GEAR_RECEIVE, $playerId, $gearDetailId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [pipeActivityPayGearReceiveList 批量获取]
     * @param $playerId
     * @param $gearDetailIds
     * @param $field
     * @Author: Lvzhaoxing
     * @Time: 2023/8/28   10:28
     */
    public function pipeActivityPayGearReceiveList($playerId, $gearDetailIds, $field){
        $keys = [];
        foreach ($gearDetailIds as $gearDetailId){
            $keys[] = tt_create_rkey([self::PLAYER_ACTIVITY_PAY_GEAR_RECEIVE, $playerId, $gearDetailId]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * [getActivityPayGearReceiveProgressInfo 获取进度领取记录]
     * @param $playerId
     * @param $gearDetailId
     * @param array $field
     * @return array|bool|int|string
     * @Author: Lvzhaoxing
     * @Time: 2023/8/25   17:31
     */
    public function getActivityPayGearReceiveProgressInfo($playerId, $activityId, $po, $day, $field=[]){
        $key = tt_create_rkey([self::PLAYER_ACTIVITY_PAY_GEAR_RECEIVE_PROGRESS, $playerId, $activityId, $po, $day]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [pipeActivityPayGearReceiveProgressList 批量获取]
     * @param $playerId
     * @param $activityId
     * @param $days  ["挡位":"天数"]
     * @param $field
     * @Author: Lvzhaoxing
     * @Time: 2023/8/28   10:28
     */
    public function pipeActivityPayGearReceiveProgressList($playerId, $activityId, $days, $field){
        $keys = [];
        foreach ($days as $day){
            $keys[] = tt_create_rkey([self::PLAYER_ACTIVITY_PAY_GEAR_RECEIVE_PROGRESS, $playerId, $activityId, $day[0], $day[1]]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * [setActivityPayGearReceive 保存领取记录]
     * @param $playerId
     * @param $gearDetailId
     * @param $field
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2023/8/25   17:31
     */
    public function setActivityPayGearReceive($playerId, $gearDetailId, $field, $expireTime){
        $key = tt_create_rkey([self::PLAYER_ACTIVITY_PAY_GEAR_RECEIVE, $playerId, $gearDetailId]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [setActivityPayGearReceiveProgress 保存领取记录]
     * @param $playerId
     * @param $gearDetailId
     * @param $field
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2023/8/25   17:31
     */
    public function setActivityPayGearReceiveProgress($playerId, $activityId, $po, $day, $field, $expireTime){
        $key = tt_create_rkey([self::PLAYER_ACTIVITY_PAY_GEAR_RECEIVE_PROGRESS, $playerId, $activityId, $po, $day]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }
}
