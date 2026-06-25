<?php
class Model_Reload_ActivityJiugongge extends Model_Reload_Base {
    /**
     * 登录加载(缓存延期)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $jiugonggeActivitys = $this->getJiugonggeActivity($playerId);
        if(!empty($jiugonggeActivitys)){
            foreach ($jiugonggeActivitys as $activityId=>$batchNo){
                $unlockLost = Redis('ActivityJiugongge')->getPlayerJiugonggeReward($playerId, $activityId, $batchNo);
                if(!empty($unlockLost)){
                    $playerJiugonggekey = tt_create_rkey(array(Model_Redis_ActivityJiugongge::PLAYER_ACTIVITY_JIUGONGGE, $playerId, $activityId, $batchNo));
                    $this->redis->expireAt($playerJiugonggekey, $expireTime);
                    $this->commitMulti();
                }
            }
        }
    }

    /**
     * 获取九宫格活动信息
     * @return mixed|null
     * @throws Exception
     */
    private function getJiugonggeActivity($playerId){
        $jiugonggeActivitys = $this->getData('jiugongge_activity_ids');
        if(empty($jiugonggeActivitys)){
            $jiugonggeActivitys = array();
            $jiugonggeActivityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_TYPE_JIU_GONG_GE);
            if(!empty($jiugonggeActivityList)){
                foreach ($jiugonggeActivityList as $info){
                    $extra = json_decode($info['arg'], true);
                    if(!empty($extra['is_reset'])){
                        $batchNo = date('Ymd');
                    } else{
                        $batchNo = date('Ymd', $info["start_time"]) . '0';
                    }
                    $jiugonggeActivitys[$info['id']] = $batchNo;
                }
            }
            $this->setData('jiugongge_activity_ids', $jiugonggeActivitys);
        }
        return $jiugonggeActivitys;
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime){
        $jiugongeActivitys = $this->getJiugonggeActivity($playerId);
        if($jiugongeActivitys){
            $activityIds = array_keys($jiugongeActivitys);
            $activityIdStr = implode(',', $activityIds);
            $playerJiugonggeList = Dao("Game_PlayerActivityJiugongge")->querySql("SELECT *  FROM `player_activity_jiugongge` WHERE player_id = $playerId AND activity_id IN ( $activityIdStr )");
            if (!empty($playerJiugonggeList)) {
                foreach ($playerJiugonggeList as $info) {
                    if(!empty($info['unlock_reward'])){
                        $unlockReward = json_decode($info['unlock_reward'], true);
                        if($unlockReward){
                            Redis('ActivityJiugongge')->setPlayerJiugonggeReward($playerId, $info['activity_id'],$jiugongeActivitys[$info['activity_id']], $unlockReward, $expireTime);
                        }
                    }
                    if(!empty($info['score_reward'])){
                        $scoreNumReward = json_decode($info['score_reward'], true);
                        if($scoreNumReward){
                            Redis('ActivityJiugongge')->setPlayerJiugonggeReward($playerId, $info['activity_id'],$jiugongeActivitys[$info['activity_id']], $scoreNumReward, $expireTime, 'score_reward');
                        }
                    }
                }
                $this->commitMulti();
            }
        }
    }


}
