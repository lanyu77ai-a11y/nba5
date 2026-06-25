<?php
class Model_Reload_FightPve extends Model_Reload_Base{

    /**
     * 登录加载(缓存延期)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        //积分赛单周重置，无需延期
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime){
        $nowTime = tt_time();
        $period = tt_monday_date_format();
        $playerPeriod = Dao("Game_PlayerPvePeriod")->find('player_id = ? and period =? ', array($playerId, $period));
        if(!empty($playerPeriod)){
            $expireTime = Model_User_FightPve::PERIOD_EXPIRE_SECONDS;
            unset($playerPeriod['id']);
            Redis('FightPve')->setPlayerPvePeriod($playerId, $period, $playerPeriod , $expireTime);
            //本周排名++(积分一样，按时间)
            $periodDiffSec = strtotime($period) + 86400 * 7 - $nowTime;
            if($periodDiffSec <= 0){
                $periodDiffSec = 1;
            }
            $periodScore = sprintf("%07d", $playerPeriod['points']) . sprintf("%06d", $periodDiffSec);
            $periodScore = intval($periodScore);
            Redis('FightPve')->addPlayerPvePeriodWeekRank($this->serverId, $period, $playerId, $periodScore, $expireTime);
            Redis('FightPve')->addPlayerPvePeriodWeekRank(0, $period, $playerId, $periodScore, $expireTime);

            $playerDays = Dao("Game_PlayerPveDay")->query('player_id = ? and period =? ', array($playerId, $period));
            if(!empty($playerDays)){
                foreach ($playerDays as $playerDay){
                    unset($playerDay['id']);
                    Redis('FightPve')->setPlayerPveDay($playerId, $playerDay['day'], $playerDay, $expireTime);
                    //单日排名++
                    $dayDiffSec = strtotime($playerDay['day']) + 86400  - $playerDay['update_time'];
                    if($dayDiffSec <= 0){
                        $dayDiffSec = 1;
                    }
                    $dayScore = sprintf("%05d", $playerDay['points']) . sprintf("%06d", $dayDiffSec);
                    $dayScore = intval($dayScore);
                    Redis('FightPve')->addPlayerPvePeriodDayRank($this->serverId, $playerDay['day'], $playerId, $dayScore, $expireTime);
                    Redis('FightPve')->addPlayerPvePeriodDayRank(0,$playerDay['day'], $playerId, $dayScore, $expireTime);
                }
            }
            $playerDayMatchs = Dao("Game_PlayerPveDayMatch")->query('player_id = ? and period =? ', array($playerId, $period));
            if(!empty($playerDayMatchs)){
                foreach ($playerDayMatchs as $playerDayMatch){
                    unset($playerDayMatch['id']);
                    Redis('FightPve')->setPlayerPveDayMatch($playerId, $playerDayMatch['day'], $playerDayMatch['type'] ,$playerDayMatch, $expireTime);
                }
            }
            $this->commitMulti();
        }
    }
}