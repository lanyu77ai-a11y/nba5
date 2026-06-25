<?php
class Model_Reload_ActivityNewHand extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $activityList = $this->getNewHandActivity();
        if (!empty($activityList)){
            foreach ($activityList as $activityId){
                //玩家新手活跃度表
                $key = tt_create_rkey(array(Model_Redis_ActivityNewHand::PLAYER_ACTIVITY_NEW_HAND_KEY, $playerId, $activityId));
                $this->redis->expireAt($key, $expireTime);

                //任务奖励
                $staticTaskList = Static_Data::getActivityNewHandTaskList($activityId);
                if (!empty($staticTaskList)){
                    foreach ($staticTaskList as $key => $staticTaskRow){
                        $key = tt_create_rkey(array(Model_Redis_ActivityNewHand::PLAYER_ACTIVITY_NEW_HAND_TASK_KEY, $playerId, $staticTaskRow['id']));
                        $this->redis->expireAt($key, $expireTime);
                    }
                }

                //签到奖励
                $staticDaySignList = Static_Data::getActivityNewHandDaySignList($activityId);
                if (!empty($staticDaySignList)){
                    foreach ($staticDaySignList as $key => $staticDaySignRow){
                        $key = tt_create_rkey(array(Model_Redis_ActivityNewHand::PLAYER_ACTIVITY_NEW_HAND_DAY_SIGN_KEY, $playerId, $staticDaySignRow['id']));
                        $this->redis->expireAt($key, $expireTime);
                    }
                }

            }
        }
        $this->commitMulti();
    }

    /**
     * @desc 获取新手任务活动
     * @return mixed|null
     * @throws Exception
     */
    private function getNewHandActivity(){
        $activityList = $this->getData('new_hand_activity_ids');
        if(empty($activityList)){
            $activityList = array();
            $newHandActivity = M('User_Activity')->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_NEW_HAND);
            if (!empty($newHandActivity)){
                $list = Static_Data::getActivitySubList($newHandActivity['id']);
                //找出当前有效期内活动
                foreach ($list as $row){
                    $staticActivityInfo = Static_Data::getActivityInfo($row['id']);
                    if (in_array($staticActivityInfo['type'], array(Constant_Param::ACTIVITY_NEW_HAND_SEVEN, Constant_Param::ACTIVITY_NEW_HAND_FOURTEEN))){
                        $activityList[] = $row['id'];
                    }
                }
            }
            $this->setData('new_hand_activity_ids', $activityList);
        }
        return $activityList;
    }

    /**
     * 从数据库重新加载数据至redis
     * @param $playerId
     * @param $expireTime
     * @return bool
     * @throws Exception
     */
    public function reload($playerId, $expireTime){

        $playerActivityNewHandList = Dao("Game_PlayerActivityNewHand")->query('player_id = ?', array($playerId));
        if (!empty($playerActivityNewHandList)) {
            foreach ($playerActivityNewHandList as $info) {
                $saveInfo = $info;
                unset($saveInfo['id']);
                Redis('ActivityNewHand')->setPlayerActivityNewHandInfo($playerId, $info['activity_id'], $saveInfo, $expireTime);
            }
            $this->commitMulti();
        }

        $playerActivityNewHandTaskList = Dao("Game_PlayerActivityNewHandTask")->query('player_id = ?', array($playerId));
        if (!empty($playerActivityNewHandTaskList)) {
            foreach ($playerActivityNewHandTaskList as $info) {
                $saveInfo = $info;
                unset($saveInfo['id']);
                Redis('ActivityNewHand')->setPlayerActivityNewHandTaskInfo($playerId, $info['task_id'], $saveInfo, $expireTime);
            }
            $this->commitMulti();
        }

        $playerActivityNewHandDaySignList = Dao("Game_PlayerActivityNewHandDaySign")->query('player_id = ?', array($playerId));
        if (!empty($playerActivityNewHandDaySignList)) {
            foreach ($playerActivityNewHandDaySignList as $info) {
                $saveInfo = $info;
                unset($saveInfo['id']);
                Redis('ActivityNewHand')->setPlayerActivityNewHandDaySignInfo($playerId, $info['day_sign_id'], $saveInfo, $expireTime);
            }
            $this->commitMulti();
        }

        return true;
    }

}
