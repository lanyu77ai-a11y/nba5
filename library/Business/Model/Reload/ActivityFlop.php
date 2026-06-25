<?php
//翻牌子活动
class Model_Reload_ActivityFlop extends Model_Reload_Base {

    /**
     * 登录加载(缓存延期)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $flopActivitys = $this->getFlopActivitys();
        if(!empty($flopActivitys)){
            foreach ($flopActivitys as $activityId =>$activityBatchNo){
                $playerActivityKey = tt_create_rkey(array(Model_Redis_ActivityFlop::PLAYER_ACTIVITY_FLOP , $playerId, $activityId, $activityBatchNo));
                $this->redis->expireAt($playerActivityKey, $expireTime);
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
    private function getFlopActivitys(){
        $flopActivitys = array();
        $flopActivityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_FLOP);
        if(!empty($flopActivityList)){
            foreach ($flopActivityList as $info){
                $flopActivitys[$info['id']] =  date("Ymd", $info['start_time']);
            }
        }
        return $flopActivitys;
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime){
        $flopActivitys = $this->getFlopActivitys();
        if($flopActivitys){
            $activityIds = array_keys($flopActivitys);
            $activityIdStr = implode(',', $activityIds);
            $playerActivityList = Dao("Game_Player")->querySql("SELECT *  FROM `player_activity_flop` WHERE player_id = $playerId  AND activity_id IN ( $activityIdStr )");
            if (!empty($playerActivityList)) {
                foreach ($playerActivityList as $info) {
                    $saveInfo = $info;
                    unset($saveInfo['id']);
                    Redis('ActivityFlop')->setPlayerFlopInfo($playerId, $info['activity_id'], $info['batch_no'], $saveInfo, $expireTime);
                    $this->commitMulti();
                }
            }
            $this->commitMulti();
        }
    }
}
