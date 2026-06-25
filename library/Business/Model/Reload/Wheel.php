<?php
class Model_Reload_Wheel extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $wheelActivitys = $this->getWheelActivityIds();
        if(!empty($wheelActivitys)){
            foreach ($wheelActivitys as $wheelId=>$activityId) {
                $playerWheel = Redis('Wheel')->getPlayerWheel($playerId, $wheelId, array('num'));
                if(!empty($playerWheel['num'])){
                    $playerWheelKey = tt_create_rkey([Model_Redis_Wheel::TABLE_PLAYER_WHEEL, $playerId, $wheelId]);
                    $this->redis->expireAt($playerWheelKey, $expireTime);

                    $logList = Redis('Wheel')->getThisPlayerWheelLog($playerId, $wheelId);
                    if(!empty($logList)){
                        $playerLogListKey = tt_create_rkey(array(Model_Redis_Wheel::PLAYER_WHEEL_LOG_LIST, $playerId, $wheelId));
                        $this->redis->expireAt($playerLogListKey, $expireTime);
                    }
                }
            }
            $this->commitMulti();
        }
        return true;
    }

    /**
     * 获取所有月签到活动id
     * @return array
     * @throws Exception
     */
    private function getWheelActivityIds(){
        $wheelActivitys = array();
        $wheelActivityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_TYPE_WHEEL);
        if(!empty($wheelActivityList)){
            foreach ($wheelActivityList as $activity){
                $staticWheel = Static_Data::getWheelByActivityId($activity['id']);
                if(!empty($staticWheel['id'])){
                    $wheelActivitys[$staticWheel['id']] = $activity['id'];
                }
            }
        }
        return $wheelActivitys;
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @return bool
     * @throws Exception
     */
    public function reload($playerId, $expireTime){
        $wheelActivitys = $this->getWheelActivityIds();
        if($wheelActivitys){
            $wheelIds = array_keys($wheelActivitys);
            $wheelIdStr = implode(',', $wheelIds);
            $playerWheelList = Dao("Game_PlayerWheel")->querySql("SELECT *  FROM `player_wheel` WHERE player_id = $playerId AND wheel_id IN ( $wheelIdStr )");
            if (!empty($playerWheelList)) {
                foreach ($playerWheelList as $info) {
                    $saveInfo = $info;
                    unset($saveInfo['id']);
                    Redis('Wheel')->setPlayerWheel($playerId, $info['wheel_id'], $saveInfo, $expireTime);
                    $playerLogList = Dao("Game_PlayerWheelLog")->query('player_id = ? and wheel_id = ?', array($playerId, $info['wheel_id']), 'id, wheel_detail_id, create_time', 'id desc', 0, Model_User_Wheel::PLAYER_HISTORY_NUM);
                    if (!empty($playerLogList)) {
                        foreach ($playerLogList as $detail) {
                            $saveMember = tt_create_rkey(array($detail['id'], $detail['wheel_detail_id']));
                            Redis('Wheel')->addThisPlayerWheelLog($playerId, $info['wheel_id'], $saveMember, $detail['create_time'], $expireTime);
                        }
                    }
                    $this->commitMulti();
                }
            }
        }
        return true;
    }
}
