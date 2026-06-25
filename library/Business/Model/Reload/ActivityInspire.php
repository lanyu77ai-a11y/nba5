<?php
class Model_Reload_ActivityInspire extends Model_Reload_Base {
    /**
     * 登录加载(缓存延期)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $inspireActivitys = $this->getInspireActivity($playerId);
        if(!empty($inspireActivitys)){
            foreach ($inspireActivitys as $activityId =>$conditions){
                $playerInspire = Redis('ActivityInspire')->getPlayerActivityInspire($playerId, $activityId, array('unlock_time'));
                if(!empty($playerInspire['unlock_time'])){
                    $playerInspirekey = tt_create_rkey(array(Model_Redis_ActivityInspire::TABLE_PLAYER_ACTIVITY_INSPIRE , $playerId, $activityId));
                    $this->redis->expireAt($playerInspirekey, $expireTime);
                }
                foreach ($conditions as $condition){
                    $playerInspireDetail = Redis('ActivityInspire')->getPlayerActivityInspireDetail($playerId, $activityId, $condition, array('common_reward_time','super_reward_time'));
                    if(!empty($playerInspireDetail['common_reward_time']) || !empty($playerInspireDetail['super_reward_time'])){
                        $playerInspireDetailkey = tt_create_rkey(array(Model_Redis_ActivityInspire::TABLE_PLAYER_ACTIVITY_INSPIRE_DETAIL, $playerId, $activityId, $condition));
                        $this->redis->expireAt($playerInspireDetailkey, $expireTime);
                    }
                }
            }
            $this->commitMulti();
        }
    }

    /**
     * 获取球队激励活动信息
     * @return mixed|null
     * @throws Exception
     */
    private function getInspireActivity($playerId){
        $inspireActivitys = $this->getData('inspire_activity_ids');
        if(empty($inspireActivitys)){
            $inspireActivitys = array();
            $inspireActivityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_TYPE_TEAM_INSPIRE);
            if(!empty($inspireActivityList)){
                foreach ($inspireActivityList as $info){
                    $inspireActivitys[$info['id']] = Static_Data::getActivityInspireList($info['id'], 0);
                }
            }
            $this->setData('inspire_activity_ids', $inspireActivitys);
        }
        return $inspireActivitys;
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime){
        $inspireActivitys = $this->getInspireActivity($playerId);
        if($inspireActivitys){
            $activityIds = array_keys($inspireActivitys);
            $activityIdStr = implode(',', $activityIds);
            $playerInspireList = Dao("Game_PlayerActivityInspire")->querySql("SELECT *  FROM `player_activity_inspire` WHERE player_id = $playerId AND activity_id IN ( $activityIdStr )");
            if (!empty($playerInspireList)) {
                foreach ($playerInspireList as $info) {
                    $saveInfo = $info;
                    unset($saveInfo['id']);
                    Redis('ActivityInspire')->setPlayerActivityInspire($playerId, $info['activity_id'], $saveInfo, $expireTime);
                }
                $this->commitMulti();
            }

            $playerInspireDetailList = Dao("Game_PlayerActivityInspireDetail")->querySql("SELECT *  FROM `player_activity_inspire_detail` WHERE player_id = $playerId AND activity_id IN ( $activityIdStr )");
            if (!empty($playerInspireDetailList)) {
                foreach ($playerInspireDetailList as $detail) {
                    $saveDetail = $detail;
                    unset($saveDetail['id']);
                    Redis('ActivityInspire')->setPlayerActivityInspireDetail($playerId, $detail['activity_id'], $detail['conditions'], $saveDetail, $expireTime);
                }
                $this->commitMulti();
            }
        }
    }


}
