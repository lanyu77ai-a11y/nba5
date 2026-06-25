<?php
class Model_Reload_Lineup extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     */
    public function expired($playerId, $expireTime) {
        $start = 0;
        $lineupTypes = [];
        while (true) {
            $list = Dao("Game_PlayerLineupType")->query('player_id = ?', array($playerId), 'type, subtype', 'id desc', $start, self::PAGE_LIMIT);
            if (empty($list)) {
                break;
            }
            foreach ($list as $row) {
                $key = tt_create_rkey([Model_Redis_Lineup::TABLE_PLAYER_LINEUP_TYPE, $playerId, $row['type'], $row['subtype']]);
                $this->redis->expireAt($key, $expireTime);
                $lineupTypes[$row['type']] = $row['type'];
            }
            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }
        //限时联赛
        $lineupTypes[Model_User_Lineup::LINEUP_TYPE_DEADLINE_SEASON] = Model_User_Lineup::LINEUP_TYPE_DEADLINE_SEASON;

        $maxPos = Model_User_Lineup::MAX_POS;

        foreach ($lineupTypes as $lineupType) {
            $typeLineupListKey = tt_create_rkey(array(Model_Redis_Lineup::TABLE_PLAYER_LINEUP_LIST, $playerId, $lineupType));
            $coachTypeLineupListKey = tt_create_rkey(array(Model_Redis_CoachLineup::TABLE_PLAYER_LINEUP_LIST, $playerId, $lineupType));
            //限时联赛阵容列表
            if($lineupType == Model_User_Lineup::LINEUP_TYPE_DEADLINE_SEASON){
                $list = M('User_DeadlineSeason')->getDeadlineSeasonLineupList($playerId);
            }else{
                $list = $this->redis->zRange($typeLineupListKey, 0, -1);
            }
            if (!empty($list)) {
                foreach ($list as $lineupId) {
                    $playerLineupKey = tt_create_rkey(array(Model_Redis_Lineup::TABLE_PLAYER_LINEUP, $lineupId));
                    $this->redis->expireAt($playerLineupKey, $expireTime);
                    //玩家阵容卡牌
                    for ($_pos = 1; $_pos <= $maxPos; $_pos++) {
                        $lineupCardsInfo = Redis('Lineup')->getLineupCardsInfo($lineupId, $_pos);
                        if (!empty($lineupCardsInfo['cards_id'])){
                            $playerLineupCardsKey = tt_create_rkey(array(Model_Redis_Lineup::TABLE_PLAYER_LINEUP_CARDS, $lineupId, $_pos));
                            $this->redis->expireAt($playerLineupCardsKey, $expireTime);
                        }
                    }

                    //教练
                    $playerCoachLineupKey = tt_create_rkey(array(Model_Redis_CoachLineup::TABLE_PLAYER_LINEUP, $lineupId));
                    $this->redis->expireAt($playerCoachLineupKey, $expireTime);
                    //玩家阵容教练卡牌
                    for ($cpos = 1; $cpos <= Model_User_Lineup::COACH_MAX_POS; $cpos++) {
                        $lineupCoachCardsInfo = Redis('CoachLineup')->getLineupCardsInfo($lineupId, $cpos);
                        if (!empty($lineupCoachCardsInfo['cards_id'])){
                            $playerLineupCoachCardsKey = tt_create_rkey(array(Model_Redis_CoachLineup::TABLE_PLAYER_LINEUP_CARDS, $lineupId, $cpos));
                            $this->redis->expireAt($playerLineupCoachCardsKey, $expireTime);
                        }
                    }
                }
            }
            $this->redis->expireAt($typeLineupListKey, $expireTime);
            $this->redis->expireAt($coachTypeLineupListKey, $expireTime);
            $this->commitMulti();
        }

        //玩家卡牌所在阵容列表
        $cardsInLineupKey = tt_create_rkey(array(Model_Redis_Lineup::PLAYER_CARDS_LINEUP_LIST, $playerId));
        $this->redis->expireAt($cardsInLineupKey, $expireTime);

       //玩家教练卡牌所在阵容列表
        $coachCardsInLineupKey = tt_create_rkey(array(Model_Redis_CoachLineup::PLAYER_CARDS_LINEUP_LIST, $playerId));
        $this->redis->expireAt($coachCardsInLineupKey, $expireTime);

        $this->commitMulti();
        return true;
    }

    /**
     * 从数据库重新加载玩家武将数据至redis
     * @param $playerId
     * @param $expireTime
     * @return bool
     */
    public function reload($playerId, $expireTime){
        /** @var Model_Redis_Lineup $redisLineup */
        $redisLineup = Redis('Lineup');
        $coachRedisLineup = Redis('CoachLineup');
        $currPeriod = tt_monday_date_format();
        $nextPeriod = tt_monday_date_format(1);

        //活动阵容
        $activityLineupTypeList = array_flip(M('User_Lineup')->lineupActivityTypeArr);
        //玩家阵容表
        $playerLineupList = Dao("Game_PlayerLineup")->query('player_id = ? and is_invalid = ? ', array($playerId, 0));
        $cardsLineupList = $coachCardsLineupList = array();
        if(!empty($playerLineupList)){
            foreach ($playerLineupList as $lineup){
                if(!empty($activityLineupTypeList[$lineup['type']])) {
                    continue;
                }
                //限时联赛(只重载本周 || 下周的阵容)
                if($lineup['type'] == Model_User_Lineup::LINEUP_TYPE_DEADLINE_SEASON){
                    $lineupTeamList = json_decode($lineup['team_list'], true);
                    if(empty($lineupTeamList['period'])){
                        continue;
                    }
                    if($lineupTeamList['period'] != $currPeriod && $lineupTeamList['period'] != $nextPeriod){
                        continue;
                    }
                }
                $redisLineup->setLineupInfo($lineup['id'], $lineup, $expireTime);

                if($lineup['type'] != Model_User_Lineup::LINEUP_TYPE_DEADLINE_SEASON){
                    $redisLineup->setPlayerTypeLineupList($playerId, $lineup['type'], $lineup['create_time'], $lineup['id'], $expireTime);
                }
                //积分赛战力分组
                if($lineup['type'] == Model_User_Lineup::LINEUP_TYPE_PVE){
                    M("User_Lineup")->updatePlayerAbilityRange($this->serverId, $playerId, 0, $lineup['ability'], $lineup['type']);
                }
                //玩家阵容卡牌列表
                $this->makePlayerLineupCardsInfo($lineup['id'], $expireTime, $cardsLineupList);

                //教练阵容
                $coachLineupInfo = Dao('Game_PlayerCoachLineup')->findById($lineup['id']);
                if(empty($coachLineupInfo)){
                    continue;
                }
                $coachRedisLineup->setLineupInfo($lineup['id'], $coachLineupInfo, $expireTime);

                //玩家阵容教练卡牌列表
                $this->makePlayerCoachLineupCardsInfo($lineup['id'], $expireTime, $coachCardsLineupList);

            }

            if($cardsLineupList){
                foreach ($cardsLineupList as $playerCardsId =>$lineupList){
                    $redisLineup->setPlayerCardsLineupList($playerId, $playerCardsId, $lineupList, $expireTime);
                }
            }

            //教练卡牌占用阵容++
            if($coachCardsLineupList){
                foreach ($coachCardsLineupList as $playerCoachCardsId =>$coachLineupList){
                    $coachRedisLineup->setPlayerCardsLineupList($playerId, $playerCoachCardsId, $coachLineupList, $expireTime);
                }
            }

            $this->commitMulti();
        }

        $start = 0;
        while (true) {
            $list = Dao("Game_PlayerLineupType")->query('player_id = ?', array($playerId), 'type, subtype, lineup_id', 'id desc', $start, self::PAGE_LIMIT);
            if (empty($list)) {
                break;
            }
            foreach ($list as $row) {
                $redisLineup->setPlayerLineupTypeInfo($playerId, $row['type'], $row['subtype'], ['lineup_id' => $row['lineup_id']], $expireTime);
            }
            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        return true;
    }


    /**
     * 玩家阵容卡牌列表
     * @param $lineupId
     * @param $expireTime
     * @param $cardsLineupList
     */
    public function makePlayerLineupCardsInfo($lineupId, $expireTime, &$cardsLineupList) {
        //玩家阵容卡牌列表
        $playerLineupCardsList = Dao("Game_PlayerLineupCards")->query('lineup_id = ?', array($lineupId));
        if (!empty($playerLineupCardsList)){
            foreach ($playerLineupCardsList as $playerLineupCardsInfo){
                if (empty($playerLineupCardsInfo['cards_id'])){
                    continue;
                }
                unset($playerLineupCardsInfo['id']);
                Redis('Lineup')->setLineupCardsInfo($lineupId, $playerLineupCardsInfo['pos'], $playerLineupCardsInfo, $expireTime);

                if(!isset($cardsLineupList[$playerLineupCardsInfo['cards_id']])){
                    $cardsLineupList[$playerLineupCardsInfo['cards_id']] = array();
                }
                $cardsLineupList[$playerLineupCardsInfo['cards_id']][$lineupId] = $lineupId;
            }
        }
    }

    /**
     * 玩家阵容教练卡牌列表
     * @param $lineupId
     * @param $expireTime
     * @param $cardsLineupList
     */
    public function makePlayerCoachLineupCardsInfo($lineupId, $expireTime, &$coachCardsLineupList) {
        $playerCoachLineupCardsList = Dao("Game_PlayerCoachLineupCards")->query('lineup_id = ?', array($lineupId));
        if (!empty($playerCoachLineupCardsList)){
            foreach ($playerCoachLineupCardsList as $playerCoachLineupCardsInfo){
                if (empty($playerCoachLineupCardsInfo['cards_id'])){
                    continue;
                }
                unset($playerCoachLineupCardsInfo['id']);
                Redis('CoachLineup')->setLineupCardsInfo($lineupId, $playerCoachLineupCardsInfo['pos'], $playerCoachLineupCardsInfo, $expireTime);

                if(!isset($coachCardsLineupList[$playerCoachLineupCardsInfo['cards_id']])){
                    $coachCardsLineupList[$playerCoachLineupCardsInfo['cards_id']] = array();
                }
                $coachCardsLineupList[$playerCoachLineupCardsInfo['cards_id']][$lineupId] = $lineupId;
            }
        }
    }

}
