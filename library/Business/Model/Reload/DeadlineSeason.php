<?php
class Model_Reload_DeadlineSeason extends Model_Reload_Base {

    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $lastPeriod = tt_monday_date_format(-1);
        $currPeriod = tt_monday_date_format();
        $nextPeriod = tt_monday_date_format(1);
        $date = date('Ymd');
        $seasonType = Model_User_Season::SEASON_TYPE_DEADLINE;
        $seasonSubTypeId = 0;
        //玩家限时联赛
        $playerKey = tt_create_rkey(array(Model_Redis_DeadlineSeason::TABLE_PLAYER_DEADLINE_SEASON, $playerId));
        $this->redis->expireAt($playerKey, $expireTime);

        //玩家单个类型的限时联赛数据
        $staticTypeList = Static_Data::getDeadLineSeasonTypeList();
        foreach ($staticTypeList as $deadlineSeasontype =>$typeTitle){
            $playerTypeKey = tt_create_rkey(array(Model_Redis_DeadlineSeason::TABLE_PLAYER_DEADLINE_SEASON_TYPE, $playerId, $deadlineSeasontype));
            $this->redis->expireAt($playerTypeKey, $expireTime);
        }

        //玩家历史加入赛季
        $seasonListKey = tt_create_rkey([Model_Redis_Season::PLAYER_SEASON_LIST, $playerId, Model_User_Season::SEASON_TYPE_DEADLINE]);
        $this->redis->expireAt($seasonListKey, $expireTime);
        $this->commitMulti();

        foreach (array($lastPeriod, 0, $currPeriod, $nextPeriod) as $checkPeriod){
            $staticDeadlineSeasonIds = Static_Data::getPeriodDeadLineSeasonList($checkPeriod);
            if(empty($staticDeadlineSeasonIds)){
                continue;
            }
            if(empty($checkPeriod)){
                $selectPeriods = array($lastPeriod, $currPeriod, $nextPeriod);
            }else{
                $selectPeriods = array($checkPeriod);
            }
            foreach ($staticDeadlineSeasonIds as $staticDeadlineSeasonId){
                foreach ($selectPeriods as $selectPeriod){
                    $joinKey = tt_create_rkey(array(Model_Redis_DeadlineSeason::TABLE_PLAYER_DEADLINE_SEASON_PERIOD, $playerId,  $selectPeriod, $staticDeadlineSeasonId));
                    $joinInfo = $this->redis->hMGet($joinKey , array('lineup_id', 'join_time', 'season_team_id', 'season_id'));
                    if(empty($joinInfo['lineup_id'])){
                        continue;
                    }
                    $this->redis->expireAt($joinKey, $expireTime);
                    if(!empty($joinInfo['season_team_id']) && !empty($joinInfo['season_id'])) {
                        //玩家单日胜负数据
                        $dayKey = tt_create_rkey([Model_Redis_Season::TABLE_PLAYER_SEASON_DATE, $seasonType , $staticDeadlineSeasonId, $seasonSubTypeId, $date, $playerId]);
                        $this->redis->expire($dayKey, 86400 * 2);

                        //玩家单周奖励数据
                        foreach ([Constant_Param::SEASON_REWARD_TYPE_SEASON_REWARD, Constant_Param::SEASON_REWARD_TYPE_WIN_TIMES, Constant_Param::SEASON_REWARD_TYPE_PLAYOFF_ROUND,] as $rewardType) {
                            $periodRewardkey = tt_create_rkey([Model_Redis_Season::TABLE_PLAYER_SEASON_REWARD,  $seasonType, $staticDeadlineSeasonId, $seasonSubTypeId, $selectPeriod, $playerId, $rewardType]);
                            $this->redis->expire($periodRewardkey, Model_User_Season::EXPIRE_TIME);
                        }
                    }
                }
                $this->commitMulti();
            }
        }
        $this->commitMulti();
        return true;
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     */
    public function reload($playerId, $expireTime) {
        $playerDeadlineSeason = Dao("Game_PlayerDeadlineSeason")->findById($playerId);
        if(!empty($playerDeadlineSeason)){
            Redis("DeadlineSeason")->setPlayerDeadlineSeason($playerId, $playerDeadlineSeason, $expireTime);
        }

        $playerDeadlineSeasonTypes = Dao("Game_PlayerDeadlineSeason")->querySql('select  * from player_deadline_season_type where  player_id =?', array($playerId));
        if(!empty($playerDeadlineSeasonTypes)){
            foreach ($playerDeadlineSeasonTypes as $playerDeadlineSeasonType){
                $typeInfo = $playerDeadlineSeasonType;
                unset($typeInfo['id']);
                Redis("DeadlineSeason")->setPlayerDeadlineTypeInfo($playerId, $typeInfo['type'], $typeInfo, $expireTime);
            }
        }
        $this->commitMulti();
        //查最多10个赛季的数据
        $minPeriod = tt_monday_date_format(-10);
        $reloadPeriod = tt_monday_date_format(-3);

        $hisListKey = tt_create_rkey([Model_Redis_Season::PLAYER_SEASON_LIST, $playerId, Model_User_Season::SEASON_TYPE_DEADLINE]);
        $playerDeadlineSeasonPeriods = Dao("Game_PlayerDeadlineSeason")->querySql('select  * from player_deadline_season_period where  player_id =? and period >= ? ', array($playerId, $minPeriod));
        if(!empty($playerDeadlineSeasonPeriods)){
            foreach ($playerDeadlineSeasonPeriods as $playerDeadlineSeasonPeriod){
                $periodInfo = $playerDeadlineSeasonPeriod;
                unset($periodInfo['id']);
                //保存最近三周参与记录
                if($periodInfo['period'] >= $reloadPeriod){
                    Redis("DeadlineSeason")->setPlayerDeadlinePeriodInfo($playerId, $periodInfo['period'], $periodInfo['deadline_season_id'], $periodInfo, $expireTime);
                }

                //加入玩家历史参与赛季列表
                if($periodInfo['period'] >= $minPeriod && !empty($periodInfo['season_team_id'])){
                    //限时联赛玩家参与列表(score = season_team_id, member = period + 限时联赛id)
                    $saveMember = tt_create_rkey(array($periodInfo['period'], $periodInfo['deadline_season_id']));
                    $this->redis->zAdd($hisListKey, $periodInfo['season_team_id'], $saveMember);
                }
            }
        }
        $this->redis->expireAt($hisListKey, $expireTime);
        $this->commitMulti();
        return true;
    }
}
