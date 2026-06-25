<?php
//吉祥好物活动
class Model_Reload_ActivityMascotGift extends Model_Reload_Base {
    /**
     * 登录加载(缓存延期)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $mascotActivitys = $this->getMascotGiftActivity();
        if(!empty($mascotActivitys)){
            foreach ($mascotActivitys as $activityId =>$activityBatchNo){
                $playerActivity = Redis('ActivityMascotGift')->getPlayerActivityMascotGift($playerId, $activityId, $activityBatchNo);
                if(!empty($playerActivity['times']) || !empty($playerActivity['open_num']) || !empty($playerActivity['reward_list'])){
                    $playerActivitykey = tt_create_rkey(array(Model_Redis_ActivityMascotGift::PLAYER_ACTIVITY_MASCOT_GIFT, $playerId, $activityId, $activityBatchNo));
                    $this->redis->expireAt($playerActivitykey, $expireTime);
                }
            }
            $this->commitMulti();
        }
    }

    /**
     * 获取吉祥好物活动信息
     * @return mixed|null
     * @throws Exception
     */
    private function getMascotGiftActivity(){
        $mascotActivitys = $this->getData('mascot_gift_activity_ids');
        if(empty($mascotActivitys)){
            $mascotActivitys = array();
            $mascotActivityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_MASCOT_GIFT);
            if(!empty($mascotActivityList)){
                foreach ($mascotActivityList as $info){
                    $mascotActivitys[$info['id']] = date("Ymd", $info['start_time']);
                }
            }
            $this->setData('mascot_gift_activity_ids', $mascotActivitys);
        }
        return $mascotActivitys;
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime){
        $mascotActivitys = $this->getMascotGiftActivity();
        if($mascotActivitys){
            $activityIds = array_keys($mascotActivitys);
            $activityIdStr = implode(',', $activityIds);
            $playerActivityList = Dao("Game_Player")->querySql("SELECT *  FROM `player_activity_mascot_gift` WHERE player_id = $playerId  AND activity_id IN ( $activityIdStr )");
            if (!empty($playerActivityList)) {
                foreach ($playerActivityList as $info) {
                    $saveInfo = $info;
                    unset($saveInfo['id']);
                    Redis('ActivityMascotGift')->setPlayerActivityMascotGift($playerId, $info['activity_id'], $info['batch_no'], $saveInfo, $expireTime);
                    $this->commitMulti();
                }
            }
            $this->commitMulti();
        }
    }



}
