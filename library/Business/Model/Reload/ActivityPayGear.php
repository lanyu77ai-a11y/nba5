<?php
class Model_Reload_ActivityPayGear extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        $activityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_TYPE_DAY_PAY_SUM);
        foreach ($activityList as $activityInfo){
            //每日累计充值
            $batchNos = M('User_ActivityPayGear')->getActivityBatchDays($activityInfo['start_time'], $activityInfo['end_time']);
            foreach ($batchNos as $batchNo){
                $key = tt_create_rkey([Model_Redis_ActivityPayGear::PLAYER_ACTIVITY_PAY_GEAR, $playerId, $activityInfo['id'], $batchNo]);
                $this->redis->expireAt($key, $expireTime);
            }
            //进度
            for($po=1;$po<=3;$po++){
                for($day=1;$day<=6;$day++){
                    $key = tt_create_rkey([Model_Redis_ActivityPayGearReceive::PLAYER_ACTIVITY_PAY_GEAR_RECEIVE_PROGRESS, $playerId, $activityInfo['id'], $po, $day]);
                    $this->redis->expireAt($key, $expireTime);
                }
            }

            //领取记录
            $detailList = Static_Data::getActivityPayGearDetailList($activityInfo['id']);
            foreach ($detailList as $detail){
                $key = tt_create_rkey([Model_Redis_ActivityPayGear::PLAYER_ACTIVITY_PAY_GEAR, $playerId, $detail['id']]);
                $this->redis->expireAt($key, $expireTime);
                //进度
                $key = tt_create_rkey([Model_Redis_ActivityPayGearReceive::PLAYER_ACTIVITY_PAY_GEAR_RECEIVE, $playerId, $detail['id']]);
                $this->redis->expireAt($key, $expireTime);
            }
        }
        $this->commitMulti();
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     */
    public function reload($playerId, $expireTime) {
        $activityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_TYPE_DAY_PAY_SUM);
        if(!empty($activityList)){
            foreach($activityList as $activityInfo){
                $playerActivityPayGearList = Dao("Game_PlayerActivityPayGear")->query('player_id=? and activity_id=?',[$playerId,$activityInfo['id']]);
                foreach($playerActivityPayGearList as $playerPayGearInfo){
                    unset($playerPayGearInfo['id']);
                    Redis('ActivityPayGear')->setActivityPayGear($playerId, $playerPayGearInfo['activity_id'],$playerPayGearInfo['batch_no'], $playerPayGearInfo, $expireTime);
                }
                $list = Dao('Game_PlayerActivityPayGearReceiveProgress')->query('player_id=? and activity_id=?',[$playerId, $activityInfo['id']]);
                foreach ($list as $info) {
                    unset($info['id']);
                    Redis('ActivityPayGearReceive')->setActivityPayGearReceiveProgress($playerId, $info['activity_id'], $info['po'],$info['day'], $info, $expireTime);
                }
                $this->commitMulti();
            }
            //进度
            $playerActivityPayGearReceiveList = Dao("Game_PlayerActivityPayGearReceive")->query('player_id=?',[$playerId]);
            foreach ($playerActivityPayGearReceiveList as $receiveInfo){
                unset($receiveInfo['id']);
                Redis('ActivityPayGearReceive')->setActivityPayGearReceive($playerId, $receiveInfo['gear_detail_id'], $receiveInfo, $expireTime);
            }
        }
        $this->commitMulti();
    }
}