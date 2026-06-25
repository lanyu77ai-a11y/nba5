<?php
class Model_Reload_ActivityResourceScore extends Model_Reload_Base {
    /**
     * 登录加载(缓存延期)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $resScoreActivitys = $this->getResScoreActivity();
        if(!empty($resScoreActivitys)){
            foreach ($resScoreActivitys as $activityId =>$startTime){
                $batchNo = date("Ymd", $startTime);
                $playerActivityKey = tt_create_rkey(array(Model_Redis_ActivityResourceScore::TABLE_PLAYER_ACTIVITY_RESOURCE_SCORE, $playerId, $activityId, $batchNo));
                $score = (int)$this->redis->hGet($playerActivityKey, 'score');
                if($score > 0){
                    $this->redis->expireAt($playerActivityKey, $expireTime);
                }
            }
            $this->commitMulti();
        }
    }

    /**
     * 获取活动信息
     * @return mixed|null
     * @throws Exception
     */
    private function getResScoreActivity(){
        $resScoreActivitys = $this->getData('res_score_activity_ids');
        if(empty($resScoreActivitys)){
            $resScoreActivitys = array();
            $resScoreActivityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_CONSUME_RESOURCE_SCORE);
            if(!empty($resScoreActivityList)){
                foreach ($resScoreActivityList as $info){
                    $resScoreActivitys[$info['id']] = $info['start_time'];
                }
            }
            $this->setData('res_score_activity_ids', $resScoreActivitys);
        }
        return $resScoreActivitys;
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime){
        $resScoreActivitys = $this->getResScoreActivity();
        if($resScoreActivitys){
            $activityIds = array_keys($resScoreActivitys);
            $activityIdStr = implode(',', $activityIds);
            $playerResScoreList = Dao("Game_Player")->querySql("SELECT *  FROM `player_activity_resource_score` WHERE player_id = $playerId AND  score_time > 0 AND batch_no > 0  AND activity_id IN ( $activityIdStr )");
            if (!empty($playerResScoreList)) {
                foreach ($playerResScoreList as $info) {
                    $saveInfo = $info;
                    unset($saveInfo['id']);
                    if(empty($saveInfo['batch_no'])){
                        $saveInfo['batch_no'] = date("Ymd" , $resScoreActivitys[$info['activity_id']]);
                    }
                    Redis('ActivityResourceScore')->setPlayerActivityResScore($playerId, $info['activity_id'], $saveInfo['batch_no'], $saveInfo, $expireTime);

                    $activityExpireTime = 0;
                    $playerScore = !empty($saveInfo['score'])?$saveInfo['score']:0;
                    $sortTime = tt_rank_decimal($saveInfo['score_time']);
                    $newScore = $playerScore + $sortTime;
                    Redis('ActivityResourceScore')->addActivityResourceScore($playerId, $newScore, $info['activity_id'], $saveInfo['batch_no'], $this->serverId, $activityExpireTime);
                }
                $this->commitMulti();
            }
        }
    }
}
