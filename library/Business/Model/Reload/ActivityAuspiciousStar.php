<?php

//吉星高照活动
class Model_Reload_ActivityAuspiciousStar extends Model_Reload_Base {
    /**
     * 登录加载(缓存延期)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $starActivitys = $this->getAuspiciousStarActivitys();
        if(!empty($starActivitys)){
            foreach ($starActivitys as $activityId =>$rowInfo){
                $activityBatchNo = $rowInfo['batch_no'];
                $detailIds = $rowInfo['ids'];
                foreach ($detailIds as $detail){
                    $detailId = $detail['id'];
                    $playerActivityKey = tt_create_rkey(array(Model_Redis_ActivityAuspiciousStar::PLAYER_ACTIVITY_AUSPICIOUS_STAR , $playerId, $activityId, $activityBatchNo, $detailId));
                    $createTime = (int)$this->redis->hGet($playerActivityKey, 'create_time');
                    if($createTime > 0){
                        $this->redis->expireAt($playerActivityKey, $expireTime);
                    }
                }
                $this->commitMulti();
            }
        }
        $this->commitMulti();
    }


    /**
     * 获取活动信息
     * @return mixed|null
     * @throws Exception
     */
    private function getAuspiciousStarActivitys(){
        $auspiciousStarActivitys = array();
        $auspiciousStarActivityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_AUSPICIOUS_STAR);
        if(!empty($auspiciousStarActivityList)){
            foreach ($auspiciousStarActivityList as $info){
                $auspiciousStarActivitys[$info['id']] =  array(
                    'batch_no'=>date("Ymd", $info['start_time']),
                    'ids'=>Static_Data::getActivityDetailList($info['id']),
                );
            }
        }
        return $auspiciousStarActivitys;
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime){
        $starActivitys = $this->getAuspiciousStarActivitys();
        if($starActivitys){
            $activityIds = array_keys($starActivitys);
            $activityIdStr = implode(',', $activityIds);
            $playerActivityList = Dao("Game_Player")->querySql("SELECT *  FROM `player_activity_auspicious_star` WHERE player_id = $playerId  AND activity_id IN ( $activityIdStr )");
            if (!empty($playerActivityList)) {
                foreach ($playerActivityList as $info) {
                    $saveInfo = $info;
                    unset($saveInfo['id']);
                    Redis('ActivityAuspiciousStar')->setPlayerActivityAuspiciousStar($playerId, $info['activity_id'], $info['batch_no'], $info['activity_detail_id'], $saveInfo, $expireTime);
                    $this->commitMulti();
                }
            }
            $this->commitMulti();
        }
    }

}
