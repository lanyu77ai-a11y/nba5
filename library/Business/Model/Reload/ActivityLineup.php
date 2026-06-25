<?php
class Model_Reload_ActivityLineup extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     */
    public function expired($playerId, $expireTime) {
        /** @var Model_Redis_Lineup $redisLLineupineup */
        $redis = Redis('Lineup');
        $activityLineupList = M('User_Lineup')->lineupActivityTypeArr;
        if(empty($activityLineupList)) {
            return true;
        }
        //玩家活动类阵容
        $activityLineupList = $redis->getPlayerActivityLineupList($playerId);
        if(!empty($activityLineupList)) {
            $key = tt_create_rkey(array(Model_Redis_Lineup::TABLE_PLAYER_ACTIVITY_LINEUP_LIST, $playerId));
            $this->redis->expireAt($key, $expireTime);

            $now = tt_time();
            foreach ($activityLineupList as $activityLineupInfo) {
                if(empty($activityLineupInfo)) {
                    continue;
                }
                $info = json_decode($activityLineupInfo, true);
                $activity = Static_Data::getActivityInfo($info['activity_id']);
                $isValid = 1;
                if (empty($activity['state']) || $now >= $activity['reward_end_time']) {
                    $isValid = 0;
                } else if ($now < $activity['start_time']) {
                    $isValid = 0;
                }
                if(!empty($isValid)) {

                    $playerLineupKey = tt_create_rkey(array(Model_Redis_Lineup::TABLE_PLAYER_LINEUP, $info['lineup_id']));
                    $this->redis->expireAt($playerLineupKey, $expireTime);

                    //玩家阵容卡牌
                    for ($_pos = 1; $_pos <= Model_User_Lineup::MAX_POS; $_pos++) {
                        $lineupCardsInfo = Redis('Lineup')->getLineupCardsInfo($info['lineup_id'], $_pos);
                        if (!empty($lineupCardsInfo['cards_id'])){
                            $playerLineupCardsKey = tt_create_rkey(array(Model_Redis_Lineup::TABLE_PLAYER_LINEUP_CARDS, $info['lineup_id'], $_pos));
                            $this->redis->expireAt($playerLineupCardsKey, $expireTime);
                        }
                    }

                    //教练
                    $playerCoachLineupKey = tt_create_rkey(array(Model_Redis_CoachLineup::TABLE_PLAYER_LINEUP, $info['lineup_id']));
                    $this->redis->expireAt($playerCoachLineupKey, $expireTime);
                    //玩家阵容教练卡牌
                    for ($cpos = 1; $cpos <= Model_User_Lineup::COACH_MAX_POS; $cpos++) {
                        $lineupCoachCardsInfo = Redis('CoachLineup')->getLineupCardsInfo($info['lineup_id'], $cpos);
                        if (!empty($lineupCoachCardsInfo['cards_id'])){
                            $playerLineupCoachCardsKey = tt_create_rkey(array(Model_Redis_CoachLineup::TABLE_PLAYER_LINEUP_CARDS, $info['lineup_id'], $cpos));
                            $this->redis->expireAt($playerLineupCoachCardsKey, $expireTime);
                        }
                    }

                    //阵容类型表
                    $key = tt_create_rkey(array(Model_Redis_Lineup::TABLE_PLAYER_ACTIVITY_LINEUP_TYPE, $playerId, $info['activity_id'], $info['batch_no'], $info['lineup_type'], $info['lineup_sub_type']));
                    if($this->redis->exists($key)) {
                        $this->redis->expireAt($key, $expireTime);
                    }
                    //玩家阵容类型列表
                    $key = tt_create_rkey(array(Model_Redis_Lineup::TABLE_PLAYER_ACTIVITY_LINEUP_TYPE_LIST, $playerId, $info['activity_id'], $info['batch_no'], $info['lineup_type']));
                    if($this->redis->exists($key)) {
                        $this->redis->expireAt($key, $expireTime);
                    }
                }
            }
            $this->commitMulti();
        }
        return true;
    }

    /**
     * 从数据库重新加载玩家武将数据至redis
     * @param $playerId
     * @param $expireTime
     * @return bool
     */
    public function reload($playerId, $expireTime){
        $activityLineupList = M('User_Lineup')->lineupActivityTypeArr;
        if(empty($activityLineupList)) {
            return true;
        }

        /** @var Model_Redis_Lineup $redisLineup */
        $redis = Redis('Lineup');
        $coachRedisLineup = Redis('CoachLineup');
        $nowTime = tt_time();
        foreach ($activityLineupList as $activityType => $lineupType) {
            $activityList = Static_Data::getTypeActivityList($this->serverId, $activityType);
            if(!empty($activityList)) {
                foreach ($activityList as $staticActivityInfo) {
                    if ($nowTime < $staticActivityInfo['start_time'] || $nowTime > $staticActivityInfo['reward_end_time']) {
                        continue;
                    }
                    $activityId = $staticActivityInfo['id'];
                    $batchNo = date('Ymd', $staticActivityInfo['start_time']);
                    $lineupList = Dao("Game_PlayerActivityLineupType")->query('player_id = ? and activity_id = ? and batch_no = ?', array($playerId, $activityId, $batchNo), 'type, subtype, lineup_id');
                    if(!empty($lineupList)) {
                        $cardsLineupList = $coachCardsLineupList = array();
                        foreach ($lineupList as $lineupInfo) {
                            //玩家阵容卡牌列表
                            Reload('Lineup')->makePlayerLineupCardsInfo($lineupInfo['lineup_id'], $expireTime, $cardsLineupList);

                            $redis->setPlayerActivityLineupTypeInfo($playerId, $activityId, $batchNo, $lineupInfo['type'], $lineupInfo['subtype'], $lineupInfo, $expireTime);
                            $playerLineupInfo = Dao("Game_PlayerLineup")->findById($lineupInfo['lineup_id']);
                            $redis->setLineupInfo($lineupInfo['lineup_id'], $playerLineupInfo, $expireTime);
                            $redis->setPlayerActivityTypeLineupList($playerId, $activityId, $batchNo, $lineupInfo['type'], $playerLineupInfo['create_time'], $lineupInfo['lineup_id'], $expireTime);

                            //教练阵容
                            $coachLineupInfo = Dao('Game_PlayerCoachLineup')->findById($lineupInfo['lineup_id']);
                            if(!empty($coachLineupInfo)){
                                $coachRedisLineup->setLineupInfo($lineupInfo['lineup_id'], $coachLineupInfo, $expireTime);
                            }

                            //玩家阵容教练卡牌列表
                            Reload('Lineup')->makePlayerCoachLineupCardsInfo($lineupInfo['lineup_id'], $expireTime, $coachCardsLineupList);
                        }

                        if(!empty($cardsLineupList)){
                            foreach ($cardsLineupList as $playerCardsId =>$lineupList){
                                $hasCardLineupList = $redis->getPlayerCardsLineupList($playerId, $playerCardsId);
                                if(!empty($hasCardLineupList)) {
                                    $lineupList = $hasCardLineupList + $lineupList;
                                }
                                $redis->setPlayerCardsLineupList($playerId, $playerCardsId, $lineupList, $expireTime);
                            }
                        }

                        //教练卡牌占用阵容++
                        if(!empty($coachCardsLineupList)){
                            foreach ($coachCardsLineupList as $playerCoachCardsId =>$coachLineupList){
                                $hasCoachCardLineupList = $coachRedisLineup->getPlayerCardsLineupList($playerId, $playerCoachCardsId);
                                if(!empty($hasCoachCardLineupList)) {
                                    $coachLineupList = $hasCoachCardLineupList + $coachLineupList;
                                }
                                $coachRedisLineup->setPlayerCardsLineupList($playerId, $playerCoachCardsId, $coachLineupList, $expireTime);
                            }
                        }
                        $this->commitMulti();
                    }

                }
            }
        }

        $this->commitMulti();
        return true;
    }

}
