<?php
//活动Boss
class Model_Reload_ActivityBoss extends Model_Reload_Base {
    /**
     * 登录加载(缓存延期)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $bossActivitys = $this->getBossActivity($playerId);
        if(!empty($bossActivitys)){
            foreach ($bossActivitys as $activityId =>$activityExpireTime){
                $playerActivityBoss = Redis('Boss')->getPlayerActivityBoss($activityId, $playerId, array('check_time'));
                if(!empty($playerActivityBoss['check_time'])){
                    $playerBosskey = tt_create_rkey(array(Model_Redis_Boss::PLAYER_ACTIVITY_BOSS, $activityId, $playerId));
                    $this->redis->expireAt($playerBosskey, $activityExpireTime);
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
    private function getBossActivity($playerId){
        $bossActivitys = $this->getData('boss_activity_ids');
        if(empty($bossActivitys)){
            $bossActivitys = array();
            $bossActivityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_TYPE_BOSS);
            if(!empty($bossActivityList)){
                foreach ($bossActivityList as $info){
                    $bossActivitys[$info['id']] = $info['reward_end_time'] + 86400 * 7;
                }
            }
            $this->setData('boss_activity_ids', $bossActivitys);
        }
        return $bossActivitys;
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime){
        $nowTime = tt_time();
        $bossActivitys = $this->getBossActivity($playerId);
        $playerInfo = Redis('Player')->getPlayerById($playerId, array('server_id'));
        $serverId = $playerInfo['server_id'];
        if($bossActivitys){
            $activityIds = array_keys($bossActivitys);
            $activityIdStr = implode(',', $activityIds);
            $playerBossList = Dao("Game_PlayerActivityBoss")->querySql("SELECT *  FROM `player_activity_boss` WHERE player_id = $playerId AND activity_id IN ( $activityIdStr )");
            if (!empty($playerBossList)) {
                foreach ($playerBossList as $info) {
                    $saveInfo = $info;
                    unset($saveInfo['id']);
                    $expireSeconds = $bossActivitys[$info['activity_id']] - $nowTime ;
                    Redis('Boss')->setPlayerActivityBoss($info['activity_id'], $playerId, $saveInfo, $expireSeconds);
                    $timeScore = tt_rank_decimal($info['check_time']);
                    $newScore = $info['score'] + $timeScore;
                    Redis('Boss')->setPlayerActivityKillScore($serverId, $playerId, $info['activity_id'], $newScore, $expireSeconds);
                }
                $this->commitMulti();
            }

            foreach ($activityIds as $activityId){
                $bossInfo = Redis('Boss')->getActivityBossInfo($activityId, $serverId);
                if(empty($bossInfo)){
                    $bossList = Dao("Game_PlayerActivityBoss")->querySql("SELECT *  FROM `activity_boss` WHERE activity_id = $activityId AND server_id = $serverId");
                    if($bossList){
                        $boss = current($bossList);
                        $saveBoss = $boss;
                        unset($saveBoss['id']);
                        Redis('Boss')->setActivityBossInfo($activityId, $serverId, $saveBoss, $bossActivitys[$activityId]);
                        if(!empty($saveBoss['boss_list'])){
                            $bossList = json_decode($saveBoss['boss_list'], true);
                            $gameBossIds = array_values($bossList);
                            $gameBossIdStr = implode(',', $gameBossIds);
                            $gameBossList = Dao("Game_PlayerActivityBoss")->querySql("SELECT *  FROM `boss` WHERE id IN ( $gameBossIdStr )");
                            foreach ($gameBossList as $gameBoss){
                                Redis('Boss')->setBossInfo($gameBoss['id'], $gameBoss, $bossActivitys[$activityId]);
                            }
                        }
                    }
                    $this->commitMulti();
                }
            }
        }
    }

}
