<?php
class Model_Merge_Rank extends Model_Merge_Base {
    /**
     * 排行榜合服
     * @param $fromServerIds
     * @param $serverId
     * @param $notMergePlayerList
     */
    public function exec($fromServerIds, $serverId, $notMergePlayerList) {
        $achievementTypeList = Model_User_Achievement::TYPE_CAREER_ACHIEVEMENT_LIST;
        $achievementTypeList[] = 0;//总榜

        //荣耀榜
        $honorTypeList = Static_Data::getHonorList();
        $honorTypeList[0] = array();//总榜

        //世界BOSS 个人BOSS
        $batchNo = tt_monday_date_format();
        $today = date('Ymd');
        $now = tt_time();

        //足迹
        $footprintGameTypeList = Static_Data::getFootprintGameTypeList();;
        $maxRank = 1000 - 1;

        $count = 0;
        foreach ($fromServerIds as $oldServerId) {
            foreach ($achievementTypeList as $type) {
                $list = Redis('Achievement')->getPlayerAchievementList($oldServerId, $type, $maxRank);
                foreach ($list as $playerId => $score) {
                    if (isset($notMergePlayerList[$playerId])) {
                        continue;
                    }
                    ++$count;
                    Redis('Achievement')->addPlayerAchievementList($serverId, $playerId, $type, $score);
                    if ($count % $this->pipeMod == 0) {
                        Redis()->commitMulti();
                    }
                }
                ++$count;
                Redis('Achievement')->expirePlayerAchievementList($oldServerId, $type, $this->expire);
                if ($count % $this->pipeMod == 0) {
                    Redis()->commitMulti();
                }
                unset($list);
            }

            foreach ($honorTypeList as $type => $info) {
                $list = Redis('Honor')->getPlayerHonorList($oldServerId, $type, $maxRank);
                foreach ($list as $playerId => $score) {
                    if (isset($notMergePlayerList[$playerId])) {
                        continue;
                    }
                    ++$count;
                    Redis('Honor')->addPlayerHonor($serverId, $playerId, $type, $score);
                    if ($count % $this->pipeMod == 0) {
                        Redis()->commitMulti();
                    }
                }
                ++$count;
                Redis('Honor')->expirePlayerHonorList($oldServerId, $type, $this->expire);
                if ($count % $this->pipeMod == 0) {
                    Redis()->commitMulti();
                }
                unset($list);

                $list = Redis('Honor')->getPlayerCardHonorList($oldServerId, $type, $maxRank);
                foreach ($list as $playerCardId => $score) {
                    ++$count;
                    Redis('Honor')->addPlayerCardHonor($serverId, $playerCardId, $type, $score);
                    if ($count % $this->pipeMod == 0) {
                        Redis()->commitMulti();
                    }
                }
                ++$count;
                Redis('Honor')->expirePlayerCardHonorList($oldServerId, $type, $this->expire);
                if ($count % $this->pipeMod == 0) {
                    Redis()->commitMulti();
                }
                unset($list);
            }

            $list = Redis('Boss')->getBossFightScoreList($oldServerId, $batchNo, $maxRank);
            foreach ($list as $playerId => $score) {
                if (isset($notMergePlayerList[$playerId])) {
                    continue;
                }
                ++$count;
                Redis('Boss')->addBossFightScoreNoTTL($serverId, $batchNo, $playerId, $score);
                if ($count % $this->pipeMod == 0) {
                    Redis()->commitMulti();
                }
            }
            ++$count;
            Redis('Boss')->expireBossFightScore($serverId, $batchNo, Model_User_Boss::BOSS_RANK_EXPIRE_TIME);
            unset($list);

            $list = Redis('BossPersonal')->getBossPersonalFightScoreList($oldServerId, $batchNo, $maxRank);
            foreach ($list as $playerId => $score) {
                if (isset($notMergePlayerList[$playerId])) {
                    continue;
                }
                ++$count;
                Redis('BossPersonal')->addBossPersonalFightScoreNoTTL($serverId, $batchNo, $playerId, $score);
                if ($count % $this->pipeMod == 0) {
                    Redis()->commitMulti();
                }
            }
            ++$count;
            Redis('BossPersonal')->expireBossPersonalFightScore($serverId, $batchNo, Model_User_BossPersonal::BOSS_PERSONAL_RANK_EXPIRE_TIME);
            unset($list);

            //球馆收益
            $list = Redis('PlayerStadium')->getPlayerStadiumRevenueList($oldServerId, $batchNo, $maxRank);
            foreach ($list as $playerId => $score) {
                if (isset($notMergePlayerList[$playerId])) {
                    continue;
                }
                ++$count;
                Redis('PlayerStadium')->addPlayerStadiumRevenueListNoTTL($serverId, $batchNo, $playerId, $score);
                if ($count % $this->pipeMod == 0) {
                    Redis()->commitMulti();
                }
            }
            ++$count;
            Redis('PlayerStadium')->expirePlayerStadiumRevenueList($serverId, $batchNo, $this->expire);
            unset($list);

            $list = Redis('PlayerStadium')->getPlayerStadiumNumberSeatList($oldServerId, $batchNo, $maxRank);
            foreach ($list as $playerId => $score) {
                if (isset($notMergePlayerList[$playerId])) {
                    continue;
                }
                ++$count;
                Redis('PlayerStadium')->addPlayerStadiumNumberSeatListNoTTL($serverId, $batchNo, $playerId, $score);
                if ($count % $this->pipeMod == 0) {
                    Redis()->commitMulti();
                }
            }
            ++$count;
            Redis('PlayerStadium')->expirePlayerStadiumNumberSeatList($serverId, $batchNo, $this->expire);
            unset($list);

            //巅峰之路
            $list = Redis('Tower')->getPlayerTowerStarRankList($oldServerId, $batchNo);
            foreach ($list as $playerId => $score) {
                if (isset($notMergePlayerList[$playerId])) {
                    continue;
                }
                ++$count;
                Redis('Tower')->addPlayerTowerStarNoTTL($serverId, $batchNo, $playerId, $score);
                if ($count % $this->pipeMod == 0) {
                    Redis()->commitMulti();
                }
            }
            ++$count;
            Redis('Tower')->expirePlayerTowerStarRankList($serverId, $batchNo, $this->expire);
            unset($list);

            //挑战赛
            $list = Redis('FightPve')->getPlayerPvePeriodWeekRank($oldServerId, $batchNo, $maxRank, true);
            foreach ($list as $playerId => $score) {
                if (isset($notMergePlayerList[$playerId])) {
                    continue;
                }
                ++$count;
                Redis('FightPve')->addPlayerPvePeriodWeekRank($serverId, $batchNo, $playerId, $score, 0);
                if ($count % $this->pipeMod == 0) {
                    Redis()->commitMulti();
                }
            }
            ++$count;
            Redis('FightPve')->expirePlayerWeekRank($serverId, $batchNo, $this->expire);
            unset($list);

            $list = Redis('FightPve')->getPlayerPvePeriodDayRank($oldServerId, $today, $maxRank, true);
            foreach ($list as $playerId => $score) {
                if (isset($notMergePlayerList[$playerId])) {
                    continue;
                }
                ++$count;
                Redis('FightPve')->addPlayerPvePeriodDayRank($serverId, $today, $playerId, $score, 0);
                if ($count % $this->pipeMod == 0) {
                    Redis()->commitMulti();
                }
            }
            ++$count;
            Redis('FightPve')->expirePlayerDayRank($serverId, $today, $this->expire);
            unset($list);

            //球星抱团
            $key = Redis('StarHuddle')->getRankKey($oldServerId, $batchNo);
            $list = Redis('Activity')->zRevRange($key, 0, -1, true);
            foreach ($list as $playerId => $score) {
                if (isset($notMergePlayerList[$playerId])) {
                    continue;
                }
                ++$count;
                Redis('StarHuddle')->addStarHuddlePlayerScoreRank($serverId, $batchNo, $playerId, $score);
                if ($count % $this->pipeMod == 0) {
                    Redis()->commitMulti();
                }
            }
            ++$count;
            $key = Redis('StarHuddle')->getRankKey($serverId, $batchNo);
            Redis('Activity')->zExpire($key, $this->expire);
            unset($list);

            //球迷巴士
            $key = Redis('FanBus')->getRankKey($oldServerId, $batchNo);
            $list = Redis('Activity')->zRevRange($key, 0, -1, true);
            foreach ($list as $playerId => $score) {
                if (isset($notMergePlayerList[$playerId])) {
                    continue;
                }
                ++$count;
                Redis('FanBus')->addFanBusPlayerScoreRank($serverId, $batchNo, $playerId, $score);
                if ($count % $this->pipeMod == 0) {
                    Redis()->commitMulti();
                }
            }
            ++$count;
            $key = Redis('FanBus')->getRankKey($serverId, $batchNo);
            Redis('Activity')->zExpire($key, $this->expire);
            unset($list);

            //足迹
            if (!empty($footprintGameTypeList)){
                foreach ($footprintGameTypeList as $row) {
                    if (empty($row['game_type'])){
                        continue;
                    }
                    //排行榜
                    $list = Redis('Footprint')->getPlayerFootprintList($oldServerId, $row['game_type'], 0, $maxRank, true);
                    foreach ($list as $playerId => $score) {
                        if (isset($notMergePlayerList[$playerId])) {
                            continue;
                        }
                        ++$count;
                        Redis('Footprint')->addPlayerFootprintList($serverId, $row['game_type'], $playerId, $score);
                        if ($count % $this->pipeMod == 0) {
                            Redis()->commitMulti();
                        }
                    }
                    ++$count;
                    Redis('Footprint')->expirePlayerFootprintList($oldServerId, $row['game_type'], $this->expire);
                    if ($count % $this->pipeMod == 0) {
                        Redis()->commitMulti();
                    }

                    //足迹任务完成数据
                    $taskList = Static_Data::getFootprintTaskList($row['game_type']);
                    if (!empty($taskList)){
                        foreach ($taskList as $taskRow){
                            //获取足迹信息
                            $footprintInfo = Redis('Footprint')->getFootprintInfo($oldServerId, $row['game_type'], $taskRow['id']);

                            if (!empty($footprintInfo['achieve_num'])){
                                Redis('Footprint')->hIncrByFootprintInfo($serverId, $row['game_type'], $taskRow['id'], ['achieve_num' => $footprintInfo['achieve_num']]);
                                ++$count;
                            }

                            Redis('Footprint')->expireFootprintInfo($oldServerId, $row['game_type'], $taskRow['id'], $this->expire);
                            ++$count;
                            if ($count % $this->pipeMod == 0) {
                                Redis()->commitMulti();
                            }
                        }
                    }
                    unset($list);
                }
            }

            //荣誉墙排行榜
            $list = Redis('CardStore')->getCardStoreLevelList($oldServerId, Constant_Param::COMMON_CARD_TYPE, 0,-1);
            foreach ($list as $playerId => $cardStoreExp) {
                if (isset($notMergePlayerList[$playerId])) {
                    continue;
                }
                ++$count;
                Redis('CardStore')->addCardStoreLevelRank($playerId, $cardStoreExp, $serverId, Constant_Param::COMMON_CARD_TYPE);
                if ($count % $this->pipeMod == 0) {
                    Redis()->commitMulti();
                }
            }
            ++$count;
            //旧服务器key设置过期时间
            Redis('CardStore')->expireCardStoreLevelKey($oldServerId, $this->expire, Constant_Param::COMMON_CARD_TYPE);
            unset($list);

            //巅峰竞技场
            $pinnacleTypeList = Static_Data::getPinnacleSportsTypeList();
            foreach ($pinnacleTypeList as $pinnacleTypeId){
                $pinnacleTypeRow = Static_Data::getPinnacleSportsTypeInfo($pinnacleTypeId);
                if(empty($pinnacleTypeRow['state'])){
                    continue;
                }
                if($pinnacleTypeRow['is_cross']){//跨服的不需要
                    continue;
                }
                if($pinnacleTypeRow['type'] == 2 && $pinnacleTypeRow['end_time'] >= strtotime($batchNo)+86400*7) {//已结束
                    continue;
                }
                $list = Redis('PinnacleSports')->getPlayerPinnacleSportsRankList($oldServerId, $pinnacleTypeId, $batchNo, -1, true);
                foreach ($list as $playerId => $score) {
                    if (isset($notMergePlayerList[$playerId])) {
                        continue;
                    }
                    ++$count;
                    Redis('PinnacleSports')->addPlayerPinnacleSportsRank($serverId, $pinnacleTypeId, $batchNo, $playerId, $score, $this->expire);
                    if ($count % $this->pipeMod == 0) {
                        Redis()->commitMulti();
                    }
                }
                //Redis('PinnacleSports')->expirePlayerPinnacleSportsRank($serverId, $pinnacleTypeId, $batchNo, $this->expire);
                unset($list);
            }
            ++$count;


            if ($count % $this->pipeMod == 0) {
                Redis()->commitMulti();
            }
        }

        Redis()->commitMulti();
    }
}