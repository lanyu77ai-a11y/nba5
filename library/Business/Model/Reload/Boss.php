<?php
//世界boss
class Model_Reload_Boss extends Model_Reload_Base {
    /**
     * 登录加载(缓存延期)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        //单周重置，无需延期
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     */
    public function reload($playerId, $expireTime) {
        $period = tt_monday_date_format();
        $today = date("Ymd");
        $playerPeriod = Dao("Game_PlayerPeriodBoss")->find('player_id = ? and period =? ', array($playerId, $period));
        if(!empty($playerPeriod)) {
            $expireTime = Model_User_Boss::BOSS_PERIOD_EXPIRE_SECONDS;
            unset($playerPeriod['id']);
            Redis('Boss')->setPlayerPeriodBoss($playerId, $period, $playerPeriod, $expireTime);
            $sortTime = tt_rank_decimal($playerPeriod['last_kill_time']);
            $weekScore = $playerPeriod['score'] + $sortTime;
            Redis('Boss')->setPeriodKillScore($this->serverId, $playerId, $period, $weekScore, $expireTime);
            $this->commitMulti();
        }

        //公会BOSS
        $societyId = 0;
        $playerSocietyMasterInfo = Dao("Game_PlayerSocietyMaster")->find('id = ?', array($playerId));
        if (!empty($playerSocietyMasterInfo)){
            if (!empty($playerSocietyMasterInfo['player_society_id'])){
                $playerSocietyInfo = Dao("Game_PlayerSociety")->find('id = ?', array($playerSocietyMasterInfo['player_society_id']));
                if (!empty($playerSocietyInfo['society_id'])){
                    $societyId = $playerSocietyInfo['society_id'];
                }
            }
        }

        $playerPeriods = Dao("Game_Player")->querySql("SELECT *  FROM `player_society_period_boss` WHERE `player_id` = $playerId AND `period` = $period");
        if($playerPeriods){
            $playerPeriod = current($playerPeriods);
            $savePlayerPeriod = $playerPeriod;
            unset($savePlayerPeriod['id']);
            Redis("SocietyBoss")->setPlayerSocietyPeriodBoss($playerId, $period, $savePlayerPeriod, 864000);
            $this->commitMulti();
        }
        $societyBossType = Model_User_Boss::BOSS_TYPE_SOCIETY;
        if($societyId){
            //公会单日BOSS
            $daySocietyBossList = Redis('SocietyBoss')->getDailyBossList($societyId, $today);
            if(empty($daySocietyBossList)){
                $daySocietyBossInfoList = Dao("Game_Player")->querySql("SELECT *  FROM `boss` WHERE `type` = $societyBossType AND `day` = $today AND `hour` = $societyId ");
                if($daySocietyBossInfoList){
                    foreach ($daySocietyBossInfoList as $dayBoss){
                        Redis('Boss')->setBossInfo($dayBoss['id'], $dayBoss, 259200);
                        Redis('SocietyBoss')->addSocaityDailyBoss($societyId, $today, $dayBoss['level'], $dayBoss['id'], 864000);
                    }
                    $this->commitMulti();
                }
            }

            //公会单周BOSS信息
            $societyPeriods = Dao("Game_Player")->querySql("SELECT *  FROM `society_boss_period` WHERE `society_id` = $societyId AND `period` = $period");
            if($societyPeriods){
                $societyPeriod = current($societyPeriods);
                $saveSocietyPeriod = $societyPeriod;
                unset($saveSocietyPeriod['id']);
                Redis("SocietyBoss")->setSocietyBossPeriodInfo($societyId, $period, $saveSocietyPeriod, 864000);
                $societyTimeScore = tt_rank_decimal($societyPeriod['last_kill_time']);
                $societynNewScore = $societyPeriod['score'] + $societyTimeScore;
                Redis("SocietyBoss")->setSocietyBossPeriodScore($this->serverId, $period, $societyId, $societynNewScore, 864000);
            }
            $this->commitMulti();
        }
    }

}
