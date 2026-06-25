<?php
class Model_Reload_ActivityChequer extends Model_Reload_Base {
    /**
     * 登录加载(缓存延期)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $chequerActivitys = $this->getChequerActivity();
        if(!empty($chequerActivitys)){
            foreach ($chequerActivitys as $activityId =>$roundList){
                $playerActivityKey = tt_create_rkey(array(Model_Redis_ActivityChequer::TABLE_PLAYER_ACTIVITY_CHEQUER, $playerId, $activityId));
                $score = (int)$this->redis->hGet($playerActivityKey, 'score');
                if($score > 0){
                    $this->redis->expireAt($playerActivityKey, $expireTime);
                }
                foreach ($roundList as $round=>$roundReward){
                    $playerActivityRoundKey = tt_create_rkey(array(Model_Redis_ActivityChequer::TABLE_PLAYER_ACTIVITY_CHEQUER_ROUND, $playerId, $activityId, $round));
                    $roundShowList = $this->redis->hGet($playerActivityRoundKey, 'show_list', true);
                    if(!empty($roundShowList)){
                        $this->redis->expireAt($playerActivityRoundKey, $expireTime);
                    }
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
    private function getChequerActivity(){
        $chequerActivitys = $this->getData('chequer_activity_ids');
        if(empty($chequerActivitys)){
            $chequerActivitys = array();
            $chequerActivityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_CHEQUER);
            if(!empty($chequerActivityList)){
                foreach ($chequerActivityList as $info){
                    $chequerActivitys[$info['id']] = Static_Data::getActivityChequerRoundList($info['id']);
                }
            }
            $this->setData('chequer_activity_ids', $chequerActivitys);
        }
        return $chequerActivitys;
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime){
        $chequerActivitys = $this->getChequerActivity();
        if($chequerActivitys){
            $activityIds = array_keys($chequerActivitys);
            $activityIdStr = implode(',', $activityIds);
            $playerActivityList = Dao("Game_Player")->querySql("SELECT *  FROM `player_activity_chequer` WHERE player_id = $playerId  AND activity_id IN ( $activityIdStr )");
            if (!empty($playerActivityList)) {
                foreach ($playerActivityList as $info) {
                    $saveInfo = $info;
                    unset($saveInfo['id']);
                    Redis('ActivityChequer')->setPlayerActivityChequer($playerId, $info['activity_id'], $saveInfo, $expireTime);
                    $staticActivity = Static_Data::getServerActivityInfo($this->serverId, $info['activity_id']);
                    $activityExpireTime = $staticActivity['reward_end_time'] + 86400 * 7;
                    $playerScore = !empty($saveInfo['score'])?$saveInfo['score']:0;
                    $sortTime = tt_rank_decimal($saveInfo['last_time']);
                    $newScore = $playerScore + $sortTime;
                    Redis('ActivityChequer')->addActivityChequerScore($playerId, $newScore, $info['activity_id'], $this->serverId, $activityExpireTime);
                }
            }
            $this->commitMulti();

            $playerActivityRoundList = Dao("Game_Player")->querySql("SELECT *  FROM `player_activity_chequer_round` WHERE player_id = $playerId  AND activity_id IN ( $activityIdStr )");
            if (!empty($playerActivityRoundList)) {
                foreach ($playerActivityRoundList as $roundInfo) {
                    $saveRoundInfo = $roundInfo;
                    unset($saveRoundInfo['id']);
                    Redis('ActivityChequer')->setPlayerActivityChequerRound($playerId, $roundInfo['activity_id'], $roundInfo['round'], $saveRoundInfo, $expireTime);
                }
            }
            $this->commitMulti();
        }
    }
}
