<?php
class Model_User_SeasonStatistic extends Model_User_Season {
    /**
     * 格式化球员数据
     * @param $member
     * @return void
     */
    private function memberFormat(&$member) {
        $matchFields = ['pcid', 'twt', 'tht', 'twht', 'thht', 'p', 'tht', 'tht', 'rt', 'at', 'st', 'bt', 'det', 'sp'];
        foreach ($matchFields as $field) {
            $member[$field] = $member[$field] ?? 0;
        }
    }
    
    /**
     * @param $pCId
     * @return array
     */
    private function showCardInfo($pCId) {
        return M('User_Cards')->showCardsInfo($pCId);
    }

    /**
     * @param $pCId
     * @return array
     */
    private function showCoachCardInfo($pCId) {
        return M('User_CoachCards')->showCardsInfo($pCId);
    }

    /**
     * 全NPC属性排名
     * @param $npcIds
     * @param $attr
     * @return array
     * @throws Exception
     */
    private function getAllNPCAttrRank($npcIds, $attr) {
        $list = [];
        foreach ($npcIds as $npcId) {
            array_push($list, ...Static_Data::getNpcDetailList($npcId));
        }
        array_multisort(array_column($list, $attr), SORT_DESC, array_column($list, 'ability'), $list);
        return $list;
    }

    /**
     * NPC属性排名
     * @param $npcId
     * @param $attr
     * @return array|mixed
     * @throws Exception
     */
    private function getNPCAttrRank($npcId, $attr) {
        $detailList = Static_Data::getNpcDetailList($npcId);
        array_multisort(array_column($detailList, $attr), SORT_DESC, array_column($detailList, 'ability'), $detailList);
        return $detailList;
    }

    /**
     * 累积积分转换成平均分
     * @param $sumScoreList
     * @param $cardDataList
     * @param $seasonTeamGameList
     * @param $pCidTeamList
     * @param $seasonTeamRankList
     * @return mixed
     */
    private function sum2avg($sumScoreList, $cardDataList, $seasonTeamGameList, $pCidTeamList, $seasonTeamRankList) {
        $avgScoreList = [];
        foreach ($sumScoreList as $pCId => $sumScore) {
            $seasonTeamId = $pCidTeamList[$pCId];
            if (empty($seasonTeamGameList[$seasonTeamId])) {
                continue;
            }

            //常规赛出场超过70%
            if (bccomp($cardDataList[$pCId]['games'] / $seasonTeamGameList[$seasonTeamId], 0.7, 1) >= 0) {
                $avgScoreList[$pCId]['score'] = bcdiv($sumScore, $cardDataList[$pCId]['games'], 2);
                $avgScoreList[$pCId]['rank'] = $seasonTeamRankList[$seasonTeamId];
                $avgScoreList[$pCId]['ability'] = $cardDataList[$pCId]['ability'];
            }
        }
        if ($avgScoreList) {
            $keys = array_keys($avgScoreList);
            //场均范特西分(平均分(越大越前) > 球队排名(越小越前) > 战力(越大越前))
            array_multisort(array_column($avgScoreList, 'score'), SORT_DESC, array_column($avgScoreList, 'rank'), SORT_ASC, array_column($avgScoreList, 'ability'), SORT_DESC, $avgScoreList, $keys);
            $avgScoreList = array_combine($keys, $avgScoreList);
        }
        return $avgScoreList;
    }

    /**
     * 赛季常规赛统计
     * @param $period
     * @param $seasonId
     * @param $matchInfo
     * @param $playerExpireTimeList
     * @param array $fightInfo
     * @param array $allStarSquadList
     * @throws Exception
     */
    public function queueMatchStatistics1($period, $seasonId, $matchInfo, $playerExpireTimeList, array $fightInfo = [], array $allStarSquadList = []) {
        $seasonInfo = $this->redis->getSeasonInfo($seasonId, array('level', 'server_id', 'period', 'type', 'type_id', 'sub_type_id'));
        if ($matchInfo['is_host_win']) {
            $winId = $matchInfo['host_id'];
            $winPlayerId = $matchInfo['host_player_id'];
        } else {
            $winId = $matchInfo['guest_id'];
            $winPlayerId = $matchInfo['guest_player_id'];
        }
        if ($winPlayerId) {
            $this->redis->hIncrBySeasonReward($seasonInfo['type'], $seasonInfo['type_id'], $seasonInfo['sub_type_id'], $period, $winPlayerId, Constant_Param::SEASON_REWARD_TYPE_WIN_TIMES, ['num' => 1], self::EXPIRE_TIME);
            if($seasonInfo['type'] == self::SEASON_TYPE_DEADLINE){
                M('User_Flag')->triggerFlag($winPlayerId, 'deadlineSeason', [
                    'period' => $period,
                    'season_info' => $seasonInfo
                ]);
            }
        }

        if($matchInfo['is_fight'] && $fightInfo) {
            //比赛数据统计
            foreach (['host', 'guest'] as $teamStr) {
                $playerId = $matchInfo[$teamStr.'_player_id'];
                if (empty($playerId)) {
                    continue;
                }

                $seasonTeamId = $matchInfo[$teamStr.'_id'];
                $showPlayerStr = json_encode($this->showPlayerInfo($playerId));
                foreach ($fightInfo[$teamStr]['card_list'] as $member) {
                    //没出场时间的卡牌不计算任何数据
                    if (empty($member['sp'])) {
                        continue;
                    }
                    //games 总出场次数
                    //totals 总出手次数
                    //hits 总命中次数

                    $pCId = $member['pcid'];
                    $showCardInfo = $this->showCardInfo($pCId);
                    $this->redis->setSeasonData($seasonId, $seasonTeamId, 0, $pCId, [
                        'show_player' => $showPlayerStr,
                        'show_card' => json_encode($showCardInfo),
                        'ability' => $showCardInfo['ability'],
                    ], self::EXPIRE_TIME);
                    $this->redis->hIncrBySeasonData($seasonId, $seasonTeamId, 0, $pCId, [
                        'games' => 1,
                        'totals' => $member['twt'] + $member['tht'],
                        'hits' => $member['twht'] + $member['thht'],
                        'score' => $member['p'],
                        'three_hit_times' => $member['thht'],
                        'three_times' => $member['tht'],
                        'rebounds' => $member['rt'],
                        'assists' => $member['at'],
                        'steals' => $member['st'],
                        'blocks' => $member['bt'],
                    ]);
                    $this->redis->sAddSeasonDataPcidList($seasonId, $seasonTeamId, 0, $pCId, self::EXPIRE_TIME);

                    $fantasyMember = [
                        'score' => $member['p'],
                        'rebounds' => $member['rt'],
                        'assists' => $member['at'],
                        'steals' => $member['st'],
                        'blocks' => $member['bt'],
                        'three_hit_times' => $member['thht'],
                        'def_rebounds' => $member['det'],
                    ];

                    //范特西分
                    $fantasyScore = tt_get_member_fantasy_score($fantasyMember);
                    $this->redis->zIncrSeasonTeamFantasyScore($seasonId, $seasonTeamId, 0, $pCId, $fantasyScore, self::EXPIRE_TIME);

                    //最佳阵容
                    $this->redis->zIncrSeasonFantasyScore($seasonId, Model_User_Honor::HONOR_TYPE_ALL_TEAM1, $pCId, $fantasyScore, self::EXPIRE_TIME);

                    //最佳防守
                    $defFantasyScore = tt_get_member_def_fantasy_score($fantasyMember);
                    $this->redis->zIncrSeasonFantasyScore($seasonId, Model_User_Honor::HONOR_TYPE_ALL_DEFENSIVE_TEAM1, $pCId, $defFantasyScore, self::EXPIRE_TIME);

                    //普通联赛：全明星增加媒体票
                    if ($pCId && isset($allStarSquadList[$pCId]) && $seasonInfo['type'] == self::COMMON_TYPE) {
                        // 赢了加1票 输了不加票 @王云飞
                        if ($seasonTeamId == $winId) {
                            $mediaScore = 1;
                            Redis('SeasonAllStar')->addSquadRank($seasonId, $allStarSquadList[$pCId], $mediaScore, $pCId);
                        }
                    }
                }

                //教练
                if (!empty($fightInfo[$teamStr]['coach'])) {
                    $this->redis->addCoachTimes($seasonId, $seasonTeamId, 0, $fightInfo[$teamStr]['coach']['pcid'], 1, self::EXPIRE_TIME);
                }

                //普通联赛
                if($seasonInfo['type'] == self::COMMON_TYPE){
                    //常规赛胜负统计
                    if($seasonTeamId == $winId) {
                        $this->redis->hIncrByPlayerSeasonInfo($playerId, self::COMMON_TYPE, ['regular_win' => 1]);
                        //成就-常规赛连胜
                        M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_SEASON_REGULAR_WIN_STREAK, 0, 0, ['is_success' => 1]);
                        //成就-常规赛获胜X场
                        M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_SEASON_REGULAR_WIN);
                        //成就-常规赛加时获胜X场
                        if ($fightInfo['period'] > 4) {
                            M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_SEASON_REGULAR_WIN_OVERTIME);
                        }
                        //成就-常规赛单场净胜X分
                        M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_SEASON_REGULAR_WIN_SCORE, 0, 0, ['num' => abs($fightInfo['host']['score'] - $fightInfo['guest']['score'])]);

                        $seasonTeam = $this->redis->getSeasonTeamInfo($seasonTeamId, ['streak_win']);
                        if (!empty($seasonTeam['streak_win']) && $seasonTeam['streak_win'] > 0){
                            //足迹-单赛季连胜
                            M('User_Footprint')->triggerAddFootprint($playerId, Model_User_Footprint::SUBTYPE_SEASON_SINGLE_STREAK_WIN, $seasonTeam['streak_win']);
                        }
                    } else {
                        $this->redis->hIncrByPlayerSeasonInfo($playerId, self::COMMON_TYPE, ['regular_lose' => 1]);
                        //成就-常规赛连胜清除
                        M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_SEASON_REGULAR_WIN_STREAK, 0, 0, ['is_success' => 0]);
                    }

                    //成就-常规赛总数据
                    if (!empty($fightInfo[$teamStr]['team_match'])) {
                        foreach ([
                                     Model_User_Achievement::SUBTYPE_SEASON_REGULAR_SINGLE_REBOUNDS => 'rt',
                                     Model_User_Achievement::SUBTYPE_SEASON_REGULAR_SINGLE_ASSISTS => 'at',
                                     Model_User_Achievement::SUBTYPE_SEASON_REGULAR_SINGLE_STEALS => 'st',
                                     Model_User_Achievement::SUBTYPE_SEASON_REGULAR_SINGLE_BLOCKS => 'bt',
                                     Model_User_Achievement::SUBTYPE_SEASON_REGULAR_SINGLE_THREE_POINTS => 'thht',
                                     Model_User_Achievement::SUBTYPE_SEASON_REGULAR_SINGLE_FREE_THROW => 'fht',
                                 ] as $achievementType => $matchField) {
                            if (!empty($fightInfo[$teamStr]['team_match'][$matchField])) {
                                M('User_Achievement')->triggerAddAchievement($playerId, $achievementType, 0, 0, ['num' => $fightInfo[$teamStr]['team_match'][$matchField]]);
                            }
                        }
                    }
                    //成就-参与场次
                    M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_SEASON_REGULAR_FIGHT);

                    //成就-单场得分
                    M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_SEASON_REGULAR_SINGLE_SCORE, 0, 0, ['num' => $fightInfo[$teamStr]['score']]);
                }
            }
        }
        Redis()->commitMulti();
    }


    /**
     * 附加赛统计
     * @param $period
     * @param $seasonId
     * @param $matchInfo
     * @param array $fightInfo
     */
    public function queueMatchStatistics2($period, $seasonId, $matchInfo, $fightInfo = []) {
        $seasonInfo = $this->redis->getSeasonInfo($seasonId, array('type', 'type_id', 'sub_type_id'));
        if($seasonInfo['type'] != self::COMMON_TYPE){
            return false;
        }
        if($matchInfo['is_fight'] && $fightInfo) {
            if($matchInfo['is_host_win']) {
                $winId = $matchInfo['host_id'];
            } else {
                $winId = $matchInfo['guest_id'];
            }
            //比赛数据统计
            foreach (['host', 'guest'] as $teamStr) {
                $playerId = $matchInfo[$teamStr.'_player_id'];
                if (empty($playerId)) {
                    continue;
                }
                //附加赛胜负统计
                if($matchInfo[$teamStr.'_id'] == $winId) {
                    $this->redis->hIncrByPlayerSeasonInfo($playerId, self::COMMON_TYPE, ['playin_win' => 1]);
                } else {
                    $this->redis->hIncrByPlayerSeasonInfo($playerId, self::COMMON_TYPE, ['playin_lose' => 1]);
                }

                //成就-附加赛
                M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_SEASON_OVERALL_PLAYIN);
            }
        }
        Redis()->commitMulti();
    }

    /**
     * 季后赛统计
     * @param $period
     * @param $seasonId
     * @param $bigMatchInfo
     * @param $matchInfo
     * @param array $fightInfo
     */
    public function queueMatchStatistics3($period, $seasonId, $bigMatchInfo, $matchInfo, $fightInfo = []) {
        $seasonInfo = $this->redis->getSeasonInfo($seasonId, array('type', 'type_id', 'sub_type_id'));
        if($matchInfo['is_fight'] && $fightInfo) {
            if($matchInfo['is_host_win']) {
                $winId = $matchInfo['host_id'];
            } else {
                $winId = $matchInfo['guest_id'];
            }

            //比赛数据统计
            foreach (['host', 'guest'] as $teamStr) {
                $playerId = $matchInfo[$teamStr.'_player_id'];
                if (empty($playerId)) {
                    continue;
                }

                $seasonTeamId = $matchInfo[$teamStr . '_id'];
                $showPlayerStr = json_encode($this->showPlayerInfo($playerId));

                //东西决赛和总决赛才进行统计
                if ($bigMatchInfo['round'] >= 3) {
                    foreach ($fightInfo[$teamStr]['card_list'] as $member) {
                        //没出场时间的卡牌不计算任何数据
                        if (empty($member['sp'])) {
                            continue;
                        }
                        //games 总出场次数
                        //totals 总出手次数
                        //hits 总命中次数

                        $pCId = $member['pcid'];
                        $showCardInfo = $this->showCardInfo($pCId);
                        $this->redis->setSeasonData($seasonId, $seasonTeamId, $bigMatchInfo['round'], $pCId, [
                            'show_player' => $showPlayerStr,
                            'show_card' => json_encode($showCardInfo),
                            'ability' => $showCardInfo['ability'],
                        ], self::EXPIRE_TIME);

                        $this->redis->hIncrBySeasonData($seasonId, $seasonTeamId, $bigMatchInfo['round'], $pCId, [
                            'games' => 1,
                            'totals' => $member['twt'] + $member['tht'],
                            'hits' => $member['twht'] + $member['thht'],
                            'score' => $member['p'],
                            'three_hit_times' => $member['thht'],
                            'three_times' => $member['tht'],
                            'rebounds' => $member['rt'],
                            'assists' => $member['at'],
                            'steals' => $member['st'],
                            'blocks' => $member['bt'],
                        ]);
                        $this->redis->sAddSeasonDataPcidList($seasonId, $seasonTeamId, $bigMatchInfo['round'], $pCId, self::EXPIRE_TIME);

                        $fantasyMember = [
                            'score' => $member['p'],
                            'rebounds' => $member['rt'],
                            'assists' => $member['at'],
                            'steals' => $member['st'],
                            'blocks' => $member['bt'],
                            'three_hit_times' => $member['thht'],
                            'def_rebounds' => $member['det'],
                        ];
                        //范特西分(优先出场次数，1次直接给10000范特西)
                        $fantasyScore = 10000 + tt_get_member_fantasy_score($fantasyMember);
                        $this->redis->zIncrSeasonTeamFantasyScore($seasonId, $seasonTeamId, $bigMatchInfo['round'], $pCId, $fantasyScore, self::EXPIRE_TIME);
                    }
                }

                //普通联赛
                if($seasonInfo['type'] == self::COMMON_TYPE){
                    //季后赛胜负统计
                    if($seasonTeamId == $winId) {
                        $this->redis->hIncrByPlayerSeasonInfo($playerId, self::COMMON_TYPE, ['playoff_win' => 1]);
                        $this->redis->hIncrBySeasonTeamInfo($seasonTeamId, ['playoff_win' => 1]);

                        //成就-季后赛连胜
                        M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_SEASON_PLAYOFF_WIN_STREAK, 0, 0, ['is_success' => 1]);
                        //成就-季后赛获胜X场
                        M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_SEASON_PLAYOFF_WIN);
                        //成就-季后赛加时获胜X场
                        if ($fightInfo['period'] > 4) {
                            M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_SEASON_PLAYOFF_WIN_OVERTIME);
                        }
                        //成就-季后赛单场净胜X分
                        M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_SEASON_PLAYOFF_WIN_SCORE, 0, 0, ['num' => abs($fightInfo['host']['score'] - $fightInfo['guest']['score'])]);

                        if ($matchInfo['round'] == 4) {
                            //成就-总决赛连胜
                            M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_SEASON_FINALS_WIN_STREAK, 0, 0, ['is_success' => 1]);
                            //成就-总决赛获胜X场
                            M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_SEASON_FINALS_WIN);
                            //成就-总决赛加时获胜X场
                            if ($fightInfo['period'] > 4) {
                                M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_SEASON_FINALS_WIN_OVERTIME);
                            }

                            //成就-总决赛单场净胜X分
                            M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_SEASON_FINALS_WIN_SCORE, 0, 0, ['num' => abs($fightInfo['host']['score'] - $fightInfo['guest']['score'])]);

                            $seasonTeam = $this->redis->getSeasonTeamInfo($seasonTeamId, ['win','lose','player_win', 'playoff_win', 'mid_lose', 'playoff_lose']);
                            $seasonTeam['playoff_win'] = !empty($seasonTeam['playoff_win']) ? $seasonTeam['playoff_win'] + 1 : 1;

                            //足迹-完成X次赛季全胜
                            if(empty($seasonTeam['lose']) && empty($seasonTeam['mid_lose']) && empty($seasonTeam['playoff_lose']) && $seasonTeam['win'] == $seasonTeam['player_win'] && $seasonTeam['playoff_win'] == 16){
                                M('User_Footprint')->triggerAddFootprint($playerId, Model_User_Footprint::SUBTYPE_SEASON_ALL_WIN);
                            }
                        }
                    } else {
                        $this->redis->hIncrByPlayerSeasonInfo($playerId, self::COMMON_TYPE, ['playoff_lose' => 1]);
                        $this->redis->hIncrBySeasonTeamInfo($seasonTeamId, ['playoff_lose' => 1]);
                        //成就-季后赛连胜清除
                        M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_SEASON_PLAYOFF_WIN_STREAK, 0, 0, ['is_success' => 0]);

                        if ($matchInfo['round'] == 4) {
                            M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_SEASON_FINALS_WIN_STREAK, 0, 0, ['is_success' => 0]);
                        }
                    }

                    //成就-常规赛总数据
                    if (!empty($fightInfo[$teamStr]['team_match'])) {
                        foreach ([
                                     Model_User_Achievement::SUBTYPE_SEASON_PLAYOFF_SINGLE_REBOUNDS => 'rt',
                                     Model_User_Achievement::SUBTYPE_SEASON_PLAYOFF_SINGLE_ASSISTS => 'at',
                                     Model_User_Achievement::SUBTYPE_SEASON_PLAYOFF_SINGLE_STEALS => 'st',
                                     Model_User_Achievement::SUBTYPE_SEASON_PLAYOFF_SINGLE_BLOCKS => 'bt',
                                     Model_User_Achievement::SUBTYPE_SEASON_PLAYOFF_SINGLE_THREE_POINTS => 'thht',
                                     Model_User_Achievement::SUBTYPE_SEASON_PLAYOFF_SINGLE_FREE_THROW => 'fht',
                                 ] as $achievementType => $matchField) {
                            if (!empty($fightInfo[$teamStr]['team_match'][$matchField])) {
                                M('User_Achievement')->triggerAddAchievement($playerId, $achievementType, 0, 0, ['num' => $fightInfo[$teamStr]['team_match'][$matchField]]);
                            }
                        }
                    }
                    //成就-季后赛参与场次
                    M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_SEASON_PLAYOFF_FIGHT);
                    //成就-季后赛单场得分
                    M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_SEASON_PLAYOFF_SINGLE_SCORE, 0, 0, ['num' => $fightInfo[$teamStr]['score']]);

                    if ($matchInfo['round'] == 4) {
                        //成就-常规赛总数据
                        if (!empty($fightInfo[$teamStr]['team_match'])) {
                            foreach ([
                                         Model_User_Achievement::SUBTYPE_SEASON_FINALS_SINGLE_REBOUNDS => 'rt',
                                         Model_User_Achievement::SUBTYPE_SEASON_FINALS_SINGLE_ASSISTS => 'at',
                                         Model_User_Achievement::SUBTYPE_SEASON_FINALS_SINGLE_STEALS => 'st',
                                         Model_User_Achievement::SUBTYPE_SEASON_FINALS_SINGLE_BLOCKS => 'bt',
                                         Model_User_Achievement::SUBTYPE_SEASON_FINALS_SINGLE_THREE_POINTS => 'thht',
                                         Model_User_Achievement::SUBTYPE_SEASON_FINALS_SINGLE_FREE_THROW => 'fht',
                                     ] as $achievementType => $matchField) {
                                if (!empty($fightInfo[$teamStr]['team_match'][$matchField])) {
                                    M('User_Achievement')->triggerAddAchievement($playerId, $achievementType, 0, 0, ['num' => $fightInfo[$teamStr]['team_match'][$matchField]]);
                                }
                            }
                        }

                        //成就-季后赛参与场次
                        M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_SEASON_FINALS_FIGHT);
                        //成就-季后赛单场得分
                        M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_SEASON_FINALS_SINGLE_SCORE, 0, 0, ['num' => $fightInfo[$teamStr]['score']]);
                    }

                }
            }
        }
        Redis()->commitMulti();
    }

    /**
     * 赛季全明星统计
     * @param $period
     * @param $seasonId
     * @param $seasonLevel
     * @param $matchInfo
     * @param $fightInfo
     */
    public function queueMatchStatistics4($period, $seasonId, $seasonLevel, $matchInfo, $fightInfo) {
        $seasonInfo = $this->redis->getSeasonInfo($seasonId, array('type', 'type_id', 'sub_type_id'));
        if($seasonInfo['type'] != self::COMMON_TYPE){
            return false;
        }
        $nowTime = tt_time();
        $playerCardList = $winPlayerList = $playerList = $playerDataList = $fantasyList = $playerInfoList = $divisionCardsList = [];
        //比赛数据统计
        foreach (['host' => 1, 'guest' => 2] as $teamStr => $division) {
            $win = 0;
            if (($matchInfo['is_host_win'] && $division == 1) || (!$matchInfo['is_host_win'] && $division == 2)) {
                $win = 1;
            }
            $pCIds = [];
            foreach ($fightInfo[$teamStr]['card_list'] as $member) {
                $pCIds[] = $member['pcid'];
            }
            $tmpDivisionCardsList = Redis('SeasonAllStar')->getSquadList($seasonId, $division, $pCIds);
            foreach ($tmpDivisionCardsList as $pcid => $cardStr) {
                $cardInfo = json_decode($cardStr, true);
                $playerId = $cardInfo['player_id'];
                $playerCardList[$pcid] = $playerId;
                $playerList[$playerId] = $playerId;
                $divisionCardsList[$pcid] = $cardInfo;

                if ($win) {
                    $winPlayerList[$playerId] = $playerId;
                }
            }

            foreach ($fightInfo[$teamStr]['card_list'] as $member) {
                foreach ([
                             Model_User_Achievement::SUBTYPE_SEASON_ALLSTAR_REBOUNDS => 'rt',
                             Model_User_Achievement::SUBTYPE_SEASON_ALLSTAR_ASSISTS => 'at',
                             Model_User_Achievement::SUBTYPE_SEASON_ALLSTAR_STEALS => 'st',
                             Model_User_Achievement::SUBTYPE_SEASON_ALLSTAR_BLOCKS => 'bt',
                             Model_User_Achievement::SUBTYPE_SEASON_ALLSTAR_THREE_POINTS => 'thht',
                             Model_User_Achievement::SUBTYPE_SEASON_ALLSTAR_FREE_THROW => 'fht',
                         ] as $achievementType => $matchField) {
                    if (!empty($member[$matchField])) {
                        if (!isset($playerDataList[$playerCardList[$member['pcid']]][$achievementType])) {
                            $playerDataList[$playerCardList[$member['pcid']]][$achievementType] = 0;
                        }
                        $playerDataList[$playerCardList[$member['pcid']]][$achievementType] += $member[$matchField];
                    }
                }

                if ($win) {
                    $fantasyMember = [
                        'score' => $member['p'],
                        'rebounds' => $member['rt'],
                        'assists' => $member['at'],
                        'steals' => $member['st'],
                        'blocks' => $member['bt'],
                        'three_hit_times' => $member['thht'],
                        'def_rebounds' => $member['det'],
                    ];

                    //范特西分
                    $fantasyScore = tt_get_member_fantasy_score($fantasyMember);
                    $fantasyList[] = [
                        'pcid' => $member['pcid'],
                        'score' => $fantasyScore,
                        'ability' => $divisionCardsList[$member['pcid']]['ability'],
                        'player_id' => $divisionCardsList[$member['pcid']]['player_id'],
                    ];
                }

                $snapCardStr = json_encode([
                    'card_id' => $divisionCardsList[$member['pcid']]['card_id'],
                    'star' => $divisionCardsList[$member['pcid']]['star'],
                    'level' => $divisionCardsList[$member['pcid']]['level'],
                    'duty_ids' => $divisionCardsList[$member['pcid']]['duty_ids'],
                    'skin_id' => $divisionCardsList[$member['pcid']]['skin_id'],
                    'skin_time' => $divisionCardsList[$member['pcid']]['skin_time'],
                    'ability' => $divisionCardsList[$member['pcid']]['ability'],
                ]);

                if (!isset($playerInfoList[$divisionCardsList[$member['pcid']]['player_id']])) {
                    $playerInfoList[$divisionCardsList[$member['pcid']]['player_id']] = Redis('Player')->getPlayerById($divisionCardsList[$member['pcid']]['player_id'], ['team_id']);
                }

                $honorParam = [
                    'player_cards_id' => $member['pcid'],
                    'win' => 0,
                    'lose' => 0,
                    'season' => $period,
                    'cards_extra' => $snapCardStr,
                    'season_level' => $seasonLevel,
                    'card_id' => $divisionCardsList[$member['pcid']]['card_id'],
                    'ability' => $divisionCardsList[$member['pcid']]['ability'],
                    'team_id' => (int)$playerInfoList[$divisionCardsList[$member['pcid']]['player_id']]['team_id'],
                ];
                M('User_Honor')->triggerAddHonor($divisionCardsList[$member['pcid']]['player_id'], Model_User_Honor::HONOR_TYPE_ALLSTAR_RING, $honorParam);
            }
        }

        foreach ($playerDataList as $playerId => $dataList) {
            foreach ($dataList as $achievementType => $value) {
                M('User_Achievement')->triggerAddAchievement($playerId, $achievementType, 0, 0, ['num' => $value]);
            }
        }
        foreach ($winPlayerList as $playerId) {
            M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_SEASON_ALLSTAR_WIN);
            //足迹-获得全明星赛胜利X次
            M('User_Footprint')->triggerAddFootprint($playerId, Model_User_Footprint::SUBTYPE_SEASON_ALLSTAR_WIN, 0, 0, ['num' => 1, 'report_id' => $matchInfo['report_id']]);
            Redis('Season')->hIncrBySeasonReward($seasonInfo['type'],$seasonInfo['type_id'],$seasonInfo['sub_type_id'],$period, $playerId, Constant_Param::SEASON_REWARD_TYPE_ALLSTAR_WIN, ['num' => 1], Model_User_Season::EXPIRE_TIME);
        }

        if ($fantasyList) {
            array_multisort(array_column($fantasyList, 'score'), SORT_DESC, array_column($fantasyList, 'ability'), SORT_DESC, $fantasyList);
            $mvp = current($fantasyList);
            M('User_Achievement')->triggerAddAchievement($mvp['player_id'], Model_User_Achievement::SUBTYPE_SEASON_ALLSTAR_MVP);
            //足迹-全明星mvp
            M('User_Footprint')->triggerAddFootprint($mvp['player_id'], Model_User_Footprint::SUBTYPE_SEASON_ALLSTAR_MVP);

            $snapCardStr = json_encode([
                'card_id' => $divisionCardsList[$mvp['pcid']]['card_id'],
                'star' => $divisionCardsList[$mvp['pcid']]['star'],
                'level' => $divisionCardsList[$mvp['pcid']]['level'],
                'duty_ids' => $divisionCardsList[$mvp['pcid']]['duty_ids'],
                'skin_id' => $divisionCardsList[$mvp['pcid']]['skin_id'],
                'skin_time' => $divisionCardsList[$mvp['pcid']]['skin_time'],
                'ability' => $divisionCardsList[$mvp['pcid']]['ability'],
            ]);

            $honorParam = [
                'player_cards_id' => $mvp['pcid'],
                'win' => 0,
                'lose' => 0,
                'season' => $period,
                'cards_extra' => $snapCardStr,
                'season_level' => $seasonLevel,
                'card_id' => $divisionCardsList[$mvp['pcid']]['card_id'],
                'ability' => $divisionCardsList[$mvp['pcid']]['ability'],
            ];
            M('User_Honor')->triggerAddHonor($mvp['player_id'], Model_User_Honor::HONOR_TYPE_ALLSTAR_MVP, $honorParam);

            //赛季荣誉(全明星MVP)
            $this->redis->setSeasonHonor($seasonId, Model_User_Honor::HONOR_TYPE_ALLSTAR_MVP, 0, [
                'player_id' => $mvp['player_id'],
                'snap_player' => json_encode(M('User_Season')->showPlayerInfo($mvp['player_id'])),
                'snap_card' => $snapCardStr,
                'create_time' => $nowTime,
            ], self::HISTORY_EXPIRE_TIME);
            $this->redis->setSeasonHonorList($seasonId, Model_User_Honor::HONOR_TYPE_ALLSTAR_MVP, [0], self::HISTORY_EXPIRE_TIME);

            $this->redis->setPlayerSeasonHonor($mvp['player_id'], $period, Model_User_Honor::HONOR_TYPE_ALLSTAR_MVP, ['num' => 1], self::EXPIRE_TIME);
        }

        Redis()->commitMulti();
        return true;
    }

    /**
     * @desc 战斗足迹处理
     * @param $period
     * @param $seasonId
     * @param $matchInfo
     * @param $nowTime
     * @param $fightInfo
     * @return void
     * @throws Exception
     */
    public function fightHandleFootPrint($period, $seasonId, $matchInfo, $nowTime, $fightInfo = []){
        $seasonInfo = Redis('Season')->getSeasonInfo($seasonId, ['level', 'period' , 'type', 'type_id', 'sub_type_id']);

        //普通联赛
        if($seasonInfo['type'] == self::COMMON_TYPE){
            $staticConditionList = Static_Data::getFootprintConditionList();
            //命中率
            $rateKeyArr = array(
                array('hitFiled' => 'twht', 'totalFiled' => 'twt', 'subtype' => Model_User_Footprint::SUBTYPE_SEASON_SINGLE_MEMBER_TWO_POINTS_RATE),//两分命中率
                array('hitFiled' => 'thht', 'totalFiled' => 'tht', 'subtype' => Model_User_Footprint::SUBTYPE_SEASON_SINGLE_MEMBER_THREE_POINTS_RATE),//三分命中率
                array('hitFiled' => 'fht', 'totalFiled' => 'ft', 'subtype' => Model_User_Footprint::SUBTYPE_SEASON_SINGLE_MEMBER_FREE_THROW_RATE),//罚球命中率
            );

            //球员数据处理
            $memberKeyArr = array(
                array('hitFiled' => 'twht', 'subtype' => Model_User_Footprint::SUBTYPE_SEASON_SINGLE_MEMBER_TWO_POINTS_HIT),//两分命中数
                array('hitFiled' => 'thht', 'subtype' => Model_User_Footprint::SUBTYPE_SEASON_SINGLE_MEMBER_THREE_POINTS_HIT),//三分命中数
                array('hitFiled' => 'fht', 'subtype' => Model_User_Footprint::SUBTYPE_SEASON_SINGLE_MEMBER_FREE_THROW_HIT),//罚球命中数
                array('hitFiled' => 'tt', 'subtype' => Model_User_Footprint::SUBTYPE_SEASON_SINGLE_MEMBER_TURN_OVER_TIMES),//失误数
                array('hitFiled' => 'oft', 'subtype' => Model_User_Footprint::SUBTYPE_SEASON_SINGLE_MEMBER_OFF_REBOUNDS_TIMES),//进攻篮板
                array('hitFiled' => 'det', 'subtype' => Model_User_Footprint::SUBTYPE_SEASON_SINGLE_MEMBER_DEF_REBOUNDS_TIMES),//防守篮板
                array('hitFiled' => 'fot', 'subtype' => Model_User_Footprint::SUBTYPE_SEASON_SINGLE_MEMBER_FOUL_TIMES),//犯规数
                array('hitFiled' => 'st', 'subtype' => Model_User_Footprint::SUBTYPE_SEASON_SINGLE_MEMBER_STEALS_TIMES),//抢断次数
                array('hitFiled' => 'bt', 'subtype' => Model_User_Footprint::SUBTYPE_SEASON_SINGLE_MEMBER_BLOCKS_TIMES),//封盖次数
                array('hitFiled' => 'custom_straight', 'subtype' => Model_User_Footprint::SUBTYPE_SEASON_SINGLE_MEMBER_STRAIGHT_TIMES),//单场比赛有X人正负值达到+YY
            );

            //
            $teamKeyArr = array(
                Model_User_Footprint::SUBTYPE_SEASON_WIN_OVERTIME => 'win_overtime',//X个加时获胜
            );

            if($matchInfo['is_fight'] && $fightInfo) {
                //比赛数据统计
                foreach (['host', 'guest'] as $teamStr) {
                    $playerId = $matchInfo[$teamStr.'_player_id'];
                    if (empty($playerId)){
                        continue;
                    }
                    $opponent = ($teamStr == 'host') ? 'guest' : 'host';

                    //球员正负值为正的总数量
                    $fightInfo[$teamStr]['card_straight_num'] = 0;
                    //篮板上双人数
                    $fightInfo[$teamStr]['team_match']['rebounds_times_ten'] = 0;
                    //助攻上双人数
                    $fightInfo[$teamStr]['team_match']['assists_times_ten'] = 0;
                    //得分上双人数
                    $fightInfo[$teamStr]['team_match']['points_times_ten'] = 0;
                    //最高出场时间(分钟)
                    $fightInfo[$teamStr]['team_match']['minute_played_max'] = 0;
                    //替补累积得分
                    $fightInfo[$teamStr]['team_match']['substitute_total_points'] = 0;
                    //单场比赛无人数据上双
                    $fightInfo[$teamStr]['team_match']['ten_num_zero'] = 0;
                    $isHasTen = 0;
                    //两双次数
                    $fightInfo[$teamStr]['team_match']['ten_num_2'] = 0;
                    //三双次数
                    $fightInfo[$teamStr]['team_match']['ten_num_3'] = 0;
                    //四双次数
                    $fightInfo[$teamStr]['team_match']['ten_num_4'] = 0;
                    //五双次数
                    $fightInfo[$teamStr]['team_match']['ten_num_5'] = 0;
                    //加时获胜
                    $fightInfo[$teamStr]['win_overtime'] = 0;
                    //例如：单场比赛有X人两分命中率达到Y
                    $fightInfo[$teamStr]['subtype_list'] = [];

                    //单场比赛每一节得分都比对手高
                    $scoreSelf = ($teamStr == 'host') ? 'h' : 'g';
                    $scoreOpponent = ($teamStr == 'host') ? 'g' : 'h';

                    //********球员数据*********//
                    foreach ($fightInfo[$teamStr]['card_list'] as $member) {
                        //上双次数
                        $tenNum = 0;
                        //没出场时间的卡牌不计算任何数据
                        if (empty($member['sp'])) {
                            continue;
                        }
                        //球员正负值为正的总数量
                        $member['custom_straight'] = $member['pt'] - $member['po'];
                        if ($member['custom_straight'] > 0){
                            $fightInfo[$teamStr]['card_straight_num']++;
                        }
                        //得分上双
                        if ($member['p'] >= 10){
                            $fightInfo[$teamStr]['team_match']['points_times_ten']++;
                            $tenNum++;
                        }
                        //篮板上双人数
                        if ($member['rt'] >= 10){
                            $fightInfo[$teamStr]['team_match']['rebounds_times_ten']++;
                            $tenNum++;
                        }
                        //助攻上双人数
                        if ($member['at'] >= 10){
                            $fightInfo[$teamStr]['team_match']['assists_times_ten']++;
                            $tenNum++;
                        }
                        //封盖上双
                        if ($member['bt'] >= 10){
                            $tenNum++;
                        }
                        //抢断上双
                        if ($member['st'] >= 10){
                            $tenNum++;
                        }

                        //最高出场时间分钟
                        $minute = intval($member['sp']/600);
                        if ($fightInfo[$teamStr]['team_match']['minute_played_max'] < $minute){
                            $fightInfo[$teamStr]['team_match']['minute_played_max'] = $minute;
                        }

                        //替补得分
                        if (!empty($member['ps']) && !empty($member['p']) && $member['ps'] >= 5){
                            $fightInfo[$teamStr]['team_match']['substitute_total_points'] += $member['p'];
                        }

                        //上双数据
                        if ($tenNum >= 2){
                            for($i=2;$i<=$tenNum;$i++){
                                $fightInfo[$teamStr]['team_match']['ten_num_'.$i]++;
                            }
                        }

                        //单场比赛有球员三项命中率达到240%
                        //投篮命中数
                        $memberCustomHitTimes = $member['twht'] + $member['thht'];
                        //投篮出手
                        $memberCustomShootTimes = $member['twt'] + $member['tht'];
                        //投篮命中率
                        if (empty($memberCustomHitTimes) || empty($memberCustomShootTimes)){
                            $customMemberHitRate = 0;
                        }else{
                            $customMemberHitRate = intval(($memberCustomHitTimes/$memberCustomShootTimes)*100);
                        }
                        $totalRate = $customMemberHitRate;

                        //单场比赛三项命中率都为100%
                        $hundredRateNum = 0;
                        //命中率
                        foreach ($rateKeyArr as $rateKeyRow){
                            if (!empty($member[$rateKeyRow['hitFiled']]) && !empty($member[$rateKeyRow['totalFiled']])){
                                $rate = intval(($member[$rateKeyRow['hitFiled']]/$member[$rateKeyRow['totalFiled']])*100);
                                $subtype = $rateKeyRow['subtype'];

                                if (in_array($rateKeyRow['hitFiled'], ['twht', 'thht', 'fht'])){
                                    if ($rate >= 100){
                                        $hundredRateNum++;
                                    }
                                }

                                //单场比赛三项命中率
                                if (in_array($rateKeyRow['hitFiled'], ['thht', 'fht'])){
                                    $totalRate += $rate;
                                }

                                if (!empty($staticConditionList[$subtype])){
                                    foreach ($staticConditionList[$subtype] as $condition1 => $condition2){
                                        if ($rate >= $condition1){
                                            if (empty($fightInfo[$teamStr]['subtype_list'][$subtype][$condition1])){
                                                $fightInfo[$teamStr]['subtype_list'][$subtype][$condition1] = 1;
                                            }else{
                                                $fightInfo[$teamStr]['subtype_list'][$subtype][$condition1]++;
                                            }
                                        }
                                    }
                                }
                            }
                        }

                        //单场比赛三项命中都为100%
                        if ($hundredRateNum >= 3){
                            $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_MEMBER_THREE_TERMS_HUNDRED_RATE][0] = 1;
                        }
                        //单场比赛有球员三项命中率达到240%
                        if (!empty($totalRate)){
                            if (empty($fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_MEMBER_THREE_TERMS_RATE_MAX][0]) || $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_MEMBER_THREE_TERMS_RATE_MAX][0] < $totalRate){
                                $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_MEMBER_THREE_TERMS_RATE_MAX][0] = $totalRate;
                            }
                        }

                        //球员数据处理
                        foreach ($memberKeyArr as $memberKeyRow){
                            if (!empty($member[$memberKeyRow['hitFiled']])){
                                $subtype = $memberKeyRow['subtype'];
                                if (!empty($staticConditionList[$subtype])){
                                    foreach ($staticConditionList[$subtype] as $condition1 => $condition2){
                                        if ($member[$memberKeyRow['hitFiled']] >= $condition1){
                                            if (empty($fightInfo[$teamStr]['subtype_list'][$subtype][$condition1])){
                                                $fightInfo[$teamStr]['subtype_list'][$subtype][$condition1] = 1;
                                            }else{
                                                $fightInfo[$teamStr]['subtype_list'][$subtype][$condition1]++;
                                            }
                                        }
                                    }
                                }
                            }
                        }

                        if ($tenNum != 0){
                            $isHasTen = 1;
                        }

                        //单场比赛个人得分超过XX分
                        if (!empty($member['p'])){
                            if (empty($fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_MEMBER_MAX_POINT][0]) || $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_MEMBER_MAX_POINT][0] < $member['p']){
                                $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_MEMBER_MAX_POINT][0] = $member['p'];
                            }
                        }
                        //单场比赛命中超过XX个三分
                        if (!empty($member['thht'])){
                            if (empty($fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_MEMBER_HIT_THREE_POINTS_MAX][0]) || $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_MEMBER_HIT_THREE_POINTS_MAX][0] < $member['thht']){
                                $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_MEMBER_HIT_THREE_POINTS_MAX][0] = $member['thht'];
                            }
                        }

                        //单场比赛0罚球且得分大于XX分
                        if (empty($member['ft']) && !empty($member['p'])){
                            if (empty($fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_ZERO_FREE_THROW_AND_POINTS][0]) || $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_ZERO_FREE_THROW_AND_POINTS][0] < $member['p']){
                                $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_ZERO_FREE_THROW_AND_POINTS][0] = $member['p'];
                            }
                        }

                        //单场比赛0失误的情况下助攻次数不小于XX次
                        if (empty($member['tt']) && !empty($member['at'])){
                            if (empty($fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_ZERO_TURN_OVER_AND_ASSISTS][0]) || $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_ZERO_TURN_OVER_AND_ASSISTS][0] < $member['at']){
                                $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_ZERO_TURN_OVER_AND_ASSISTS][0] = $member['at'];
                            }
                        }

                        //单场比赛有球员得分和篮板达到双XX
                        $minPointRebounds = min($member['p'], $member['rt']);
                        if (empty($fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_POINTS_REBOUNDS_MIN][0]) || $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_POINTS_REBOUNDS_MIN][0] < $minPointRebounds){
                            $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_POINTS_REBOUNDS_MIN][0] = $minPointRebounds;
                        }
                    }
                    //********球员数据*****end****//

                    //单场比赛每节得分都比对手高
                    $periodBigNum = 0;
                    if (!empty($fightInfo['match_live']['period_scores'])){
                        foreach ($fightInfo['match_live']['period_scores'] as $scoreRow){
                            if ($scoreRow[$scoreSelf] > $scoreRow[$scoreOpponent]){
                                $periodBigNum++;
                            }
                        }
                        if ($periodBigNum == count($fightInfo['match_live']['period_scores'])){
                            $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_ALL_PERIOD_POINTS_BIG][0] = 1;
                        }
                    }

                    //足迹-单场得分
                    $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_SCORE][0] = $fightInfo[$teamStr]['score'];

                    //投篮命中数
                    $customHitTimes = $fightInfo[$teamStr]['team_match']['twht'] + $fightInfo[$teamStr]['team_match']['thht'];
                    $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_HIT_TIMES][0] = $customHitTimes;
                    //投篮出手
                    $customShootTimes = $fightInfo[$teamStr]['team_match']['twt'] + $fightInfo[$teamStr]['team_match']['tht'];
                    $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_SHOOT_TIMES][0] = $customShootTimes;
                    //投篮命中率
                    if (empty($customHitTimes) || empty($customShootTimes)){
                        $customHitRate = 0;
                    }else{
                        $customHitRate = intval(($customHitTimes/$customShootTimes)*100);
                    }
                    $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_HIT_RATE][0] = $customHitRate;
                    //三分命中率
                    if (empty($fightInfo[$teamStr]['team_match']['thht']) || empty($fightInfo[$teamStr]['team_match']['tht'])){
                        $customThreePointsRate = 0;
                    }else{
                        $customThreePointsRate = intval(($fightInfo[$teamStr]['team_match']['thht']/$fightInfo[$teamStr]['team_match']['tht'])*100);
                    }
                    $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_THREE_POINTS_RATE][0] = $customThreePointsRate;
                    //罚球命中率
                    if (empty($fightInfo[$teamStr]['team_match']['fht']) || empty($fightInfo[$teamStr]['team_match']['ft'])){
                        $customFreeThrowRate = 0;
                    }else{
                        $customFreeThrowRate = intval(($fightInfo[$teamStr]['team_match']['fht']/$fightInfo[$teamStr]['team_match']['ft'])*100);
                    }
                    //两分命中率
                    if (empty($fightInfo[$teamStr]['team_match']['twht']) || empty($fightInfo[$teamStr]['team_match']['twt'])){
                        $customTwoPointsRate = 0;
                    }else{
                        $customTwoPointsRate = intval(($fightInfo[$teamStr]['team_match']['twht']/$fightInfo[$teamStr]['team_match']['twt'])*100);
                    }

                    $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_FREE_THROW_RATE][0] = $customFreeThrowRate;
                    //180俱乐部
                    if ($customHitRate >=50 && $customThreePointsRate >= 40 && $customFreeThrowRate >= 90){
                        $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_CUSTOM_180_RATE][0] = 1;
                    }
                    //单场比赛造成对方X次失误
                    $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_OPPONENT_TURN_OVER_TIMES][0] = !empty($fightInfo[$opponent]['team_match']['tt']) ? $fightInfo[$opponent]['team_match']['tt'] : 0;
                    //单场比赛造成对方X次犯规
                    $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_OPPONENT_FOUL_TIMES][0] = !empty($fightInfo[$opponent]['team_match']['fot']) ? $fightInfo[$opponent]['team_match']['fot'] : 0;
                    //单场比赛抢断和盖帽次数都大于X次
                    $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_STEALS_BLOCKS_MIN][0] = min($fightInfo[$teamStr]['team_match']['st'], $fightInfo[$teamStr]['team_match']['bt']);

                    //单场比赛替补球员得分大于主力得分
                    if ($fightInfo[$teamStr]['team_match']['bs'] > ($fightInfo[$teamStr]['team_match']['p'] - $fightInfo[$teamStr]['team_match']['bs'])){
                        $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_SCORE_BENCH_GREATER_MAIN][0] = 1;
                    }

                    //获胜
                    if ($fightInfo[$teamStr]['score'] > $fightInfo[$opponent]['score']){
                        //单场比赛完成X次30分逆转
                        if ($fightInfo[$opponent]['team_match']['ma'] > 0){
                            $subtype = Model_User_Footprint::SUBTYPE_SEASON_REVERSE_VICTORY;
                            if (!empty($staticConditionList[$subtype])){
                                foreach ($staticConditionList[$subtype] as $condition1 => $condition2){
                                    if ($fightInfo[$opponent]['team_match']['ma'] >= $condition1){
                                        if (empty($fightInfo[$teamStr]['subtype_list'][$subtype][$condition1])){
                                            $fightInfo[$teamStr]['subtype_list'][$subtype][$condition1] = 1;
                                        }else{
                                            $fightInfo[$teamStr]['subtype_list'][$subtype][$condition1]++;
                                        }
                                    }
                                }
                            }
                        }
                        //加时获胜
                        if ($fightInfo['period'] > 4){
                            $fightInfo[$teamStr]['win_overtime'] = $fightInfo['period'] - 4;
                        }
                        //完成X场战力落后的胜利
                        if ($fightInfo[$teamStr]['show_team']['team_ability'] < $fightInfo[$opponent]['show_team']['team_ability']){
                            $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_ABILITY_SMALL][0] = 1;
                        }
                        //所有球员正负值为正
                        if (!empty($fightInfo[$teamStr]['card_straight_num']) && $fightInfo[$teamStr]['card_straight_num'] >= count($fightInfo[$teamStr]['card_list'])){
                            $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_CARD_STRAIGHT_NUM][0] = 1;
                        }
                        //单场比赛中全场未曾落后过并获得胜利
                        if ($fightInfo[$opponent]['team_match']['ma'] <= 0){
                            $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_ALLOW_OUTSCORE][0] = 1;
                        }
                        //单场比赛最大领先分数达到X
                        if ($fightInfo[$teamStr]['team_match']['ma'] > 0){
                            $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_MAX_AHEAD][0] = $fightInfo[$teamStr]['team_match']['ma'];
                        }
                        //单场比赛净胜对手X分
                        if ($fightInfo[$teamStr]['team_match']['p'] > $fightInfo[$opponent]['team_match']['p']){
                            $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_WIN_POINTS][0] = $fightInfo[$teamStr]['team_match']['p'] - $fightInfo[$opponent]['team_match']['p'];
                        }
                        //单场比赛交替领先次数超过X次并获胜
                        if (!empty($fightInfo['match_live']['lead_turn_times'])){
                            $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_LEAD_TURN_TIMES][0] = $fightInfo['match_live']['lead_turn_times'];
                        }
                        //单场比赛双方战平超过X次并获胜
                        if (!empty($fightInfo['match_live']['draw_times'])){
                            $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_DRAW_TIMES][0] = $fightInfo['match_live']['draw_times'];
                        }
                        //单场比赛以本场最大领先分数赢下比赛
                        if ($fightInfo[$teamStr]['team_match']['ma'] == ($fightInfo[$teamStr]['team_match']['p'] - $fightInfo[$opponent]['team_match']['p'])){
                            $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_MAX_AHEAD_WIN][0] = 1;
                        }
                        //单场比赛三项命中率低于XX并获胜
                        if (!empty($fightInfo[$teamStr]['team_match']['ft']) && !empty($fightInfo[$teamStr]['team_match']['tht'])){
                            $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_RATE_MIN_WIN][0] = max($customHitRate, $customThreePointsRate, $customFreeThrowRate);

                            //***************对手命中率*******************//
                            //三分命中率
                            if (empty($fightInfo[$opponent]['team_match']['thht']) || empty($fightInfo[$opponent]['team_match']['tht'])){
                                $opponentThreePointsRate = 0;
                            }else{
                                $opponentThreePointsRate = intval(($fightInfo[$opponent]['team_match']['thht']/$fightInfo[$opponent]['team_match']['tht'])*100);
                            }
                            //罚球命中率
                            if (empty($fightInfo[$opponent]['team_match']['fht']) || empty($fightInfo[$opponent]['team_match']['ft'])){
                                $opponentFreeThrowRate = 0;
                            }else{
                                $opponentFreeThrowRate = intval(($fightInfo[$opponent]['team_match']['fht']/$fightInfo[$opponent]['team_match']['ft'])*100);
                            }

                            //投篮命中数
                            $opponentCustomHitTimes = $fightInfo[$opponent]['team_match']['twht'] + $fightInfo[$opponent]['team_match']['thht'];
                            //投篮出手
                            $opponentCustomShootTimes = $fightInfo[$opponent]['team_match']['twt'] + $fightInfo[$opponent]['team_match']['tht'];

                            //投篮命中率
                            if (empty($opponentCustomHitTimes) || empty($opponentCustomShootTimes)){
                                $opponentCustomHitRate = 0;
                            }else{
                                $opponentCustomHitRate = intval(($opponentCustomHitTimes/$opponentCustomShootTimes)*100);
                            }

                            if ($customHitRate < $opponentCustomHitRate && $customThreePointsRate < $opponentThreePointsRate && $customFreeThrowRate < $opponentFreeThrowRate){
                                $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_RATE_MIN_OPPONENT_WIN][0] = 1;
                            }
                        }
                        //单场比赛投入绝杀球获胜
                        if (!empty($fightInfo['match_live']['final_hit'])){
                            $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_FINAL_HIT][0] = 1;
                        }
                        //单场比赛进入关键时刻（最后5分钟分差5分以内）并获胜
                        if (!empty($fightInfo['match_live']['final_times'])){
                            $fightInfo[$teamStr]['subtype_list'][Model_User_Footprint::SUBTYPE_SEASON_SINGLE_CRITICAL_MOMENT_WIN][0] = 1;
                        }
                    }

                    //无人上双
                    if ($isHasTen == 0){
                        $fightInfo[$teamStr]['team_match']['ten_num_zero'] = 1;
                    }

                    $typeArr = [
                        Model_User_Footprint::SUBTYPE_SEASON_SINGLE_FREE_THROW_HIT_TIMES => 'fht',//单场罚球命中X个
                        Model_User_Footprint::SUBTYPE_SEASON_SINGLE_FREE_THROW_TIMES => 'ft',//单场比赛出手X个罚球
                        Model_User_Footprint::SUBTYPE_SEASON_SINGLE_THREE_POINTS_HIT_TIMES => 'thht',//单场3分命中X个
                        Model_User_Footprint::SUBTYPE_SEASON_SINGLE_THREE_POINTS_TIMES => 'tht',//单场比赛出手X个三分
                        Model_User_Footprint::SUBTYPE_SEASON_SINGLE_OFF_REBOUNDS_TIMES => 'oft',//单场比赛获得X个前场篮板
                        Model_User_Footprint::SUBTYPE_SEASON_SINGLE_DEF_REBOUNDS_TIMES => 'det',//单场比赛获得X个后场篮板
                        Model_User_Footprint::SUBTYPE_SEASON_SINGLE_REBOUNDS_TIMES => 'rt',//单场比赛获得X个总篮板
                        Model_User_Footprint::SUBTYPE_SEASON_SINGLE_ASSISTS_TIMES => 'at',//单场比赛获得X个助攻
                        Model_User_Footprint::SUBTYPE_SEASON_SINGLE_STEALS_TIMES => 'st',//单场比赛获得X个抢断
                        Model_User_Footprint::SUBTYPE_SEASON_SINGLE_BLOCKS_TIMES => 'bt',//单场比赛获得X个封盖
                        Model_User_Footprint::SUBTYPE_SEASON_SINGLE_FAST_ATTACK_SCORE => 'fas',//单场比赛快攻得分达到X分
                        Model_User_Footprint::SUBTYPE_SEASON_SINGLE_SECOND_ATTACK_SCORE => 'sas',//单场比赛二次进攻得分达到X分
                        Model_User_Footprint::SUBTYPE_SEASON_SINGLE_USE_ERROR_SCORE => 'ues',//单场比赛利用失误得分达到X分
                        Model_User_Footprint::SUBTYPE_SEASON_SINGLE_INNERSIDE_SCORE => 'is',//单场比赛内线得分达到X分
                        Model_User_Footprint::SUBTYPE_SEASON_SINGLE_ASSISTS_TIMES_TEN => 'assists_times_ten',//单场比赛有X人助攻上双
                        Model_User_Footprint::SUBTYPE_SEASON_SINGLE_POINTS_TIMES_TEN => 'points_times_ten',//单场比赛X名球员得分达到两位数
                        Model_User_Footprint::SUBTYPE_SEASON_SINGLE_MINUTE_PLAYED_MAX => 'minute_played_max',//单场比赛有球员出场超过X分钟
                        Model_User_Footprint::SUBTYPE_SEASON_SINGLE_SUBSTITUTE_TOTAL_POINTS => 'substitute_total_points',//单场比赛替补总得分达到X分
                        Model_User_Footprint::SUBTYPE_SEASON_SINGLE_MEMBER_TEN_NUM_2 => 'ten_num_2',//单场比赛有X人获得两双
                        Model_User_Footprint::SUBTYPE_SEASON_SINGLE_MEMBER_TEN_NUM_3 => 'ten_num_3',//单场比赛有X人获得三双
                        Model_User_Footprint::SUBTYPE_SEASON_SINGLE_MEMBER_TEN_NUM_4 => 'ten_num_4',//单场比赛有X人获得四双
                        //Model_User_Footprint::SUBTYPE_SEASON_SINGLE_MEMBER_TEN_NUM_5 => 'ten_num_5',//单场比赛有X人获得五双
                        Model_User_Footprint::SUBTYPE_SEASON_SINGLE_TEN_NUM_ZERO  => 'ten_num_zero',//单场比赛无人数据上双
                        Model_User_Footprint::SUBTYPE_SEASON_SINGLE_REBOUNDS_TIMES_TEN => 'rebounds_times_ten',//单场比赛有X人篮板上双

                    ];

                    foreach ($typeArr as $subtypeValue => $filed){
                        $fightInfo[$teamStr]['subtype_list'][$subtypeValue][0] = !empty($fightInfo[$teamStr]['team_match'][$filed]) ? $fightInfo[$teamStr]['team_match'][$filed] : 0;
                    }


                    //带条件
                    foreach ($teamKeyArr as $subtypeValue => $filed){
                        if (!empty($staticConditionList[$subtypeValue]) && !empty($fightInfo[$teamStr][$filed])){
                            foreach ($staticConditionList[$subtypeValue] as $condition1 => $condition2){
                                if ($fightInfo[$teamStr][$filed] >= $condition1){
                                    if (empty($fightInfo[$teamStr]['subtype_list'][$subtypeValue][$condition1])){
                                        $fightInfo[$teamStr]['subtype_list'][$subtypeValue][$condition1] = 1;
                                    }else{
                                        $fightInfo[$teamStr]['subtype_list'][$subtypeValue][$condition1]++;
                                    }
                                }
                            }
                        }
                    }

                    if (!empty($fightInfo[$teamStr]['subtype_list'])){
                        foreach ($fightInfo[$teamStr]['subtype_list'] as $subtype => $conditionArr){
                            if (!empty($conditionArr)){
                                foreach ($conditionArr as $condition1 => $conditionNum){
                                    if (!empty($conditionNum)){
                                        M('User_Footprint')->triggerAddFootprint($playerId, $subtype, $condition1, 0, ['num' => $conditionNum, 'report_id' => $matchInfo['report_id']]);
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    /**
     * 所有比赛都会调用
     * @param $period
     * @param $seasonId
     * @param $matchInfo
     * @param $nowTime
     * @param array $fightInfo
     */
    public function queueMatchStatisticsNoMid($period, $seasonId, $matchInfo, $nowTime, $fightInfo = []) {
        //战斗足迹处理
        $this->fightHandleFootPrint($period, $seasonId, $matchInfo, $nowTime, $fightInfo);

        //每日比赛数据统计
        $date = date('Ymd', $matchInfo['start_time']);
        $seasonInfo = Redis('Season')->getSeasonInfo($seasonId, ['level', 'period' , 'type', 'type_id', 'sub_type_id']);
        foreach (['host' => $matchInfo['is_host_win'], 'guest' => !$matchInfo['is_host_win']] as $teamStr => $isWin) {
            $opponent = ($teamStr == 'host') ? 'guest' : 'host';

            $playerId = $matchInfo[$teamStr.'_player_id'];
            $seasonTeamId = $matchInfo[$teamStr.'_id'];
            if ($playerId) {
                if ($isWin) {
                    $this->redis->hIncrBySeasonDate($seasonInfo['type'],$seasonInfo['type_id'],$seasonInfo['sub_type_id'],$date, $playerId, ['win' => 1], 2 * 86400);
                    //普通联赛
                    if($seasonInfo['type'] == self::COMMON_TYPE){
                        //胜利次数触发礼包
                        M('Common_Tracer')->activity([
                            Constant_Param::ACTIVITY_PLAYER_MATCH=>1,
                            Constant_Param::ACTIVITY_SEASON_WIN_TIMES => 1,
                        ], $playerId, $nowTime, array(), tt_monday_date_format());
                        //成就-总胜场
                        M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_SEASON_OVERALL_WIN);
                        //成就-总连胜
                        M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_SEASON_OVERALL_WIN_STREAK, 0, 0, ['is_success' => 1]);
                    }else if ($seasonInfo['type'] == self::SEASON_TYPE_DEADLINE){
                        //限时联赛，玩家胜利次数++
                        Redis('DeadlineSeason')->hincrPlayerDeadlineSeason($playerId, 'win', 1);
                    }
                    $diffAbility = $matchInfo[$teamStr.'_fight_ability'] - $matchInfo[$opponent.'_fight_ability'];
                    //以弱胜强
                    if($diffAbility < 0){
                        $this->redis->hIncrBySeasonDate($seasonInfo['type'],$seasonInfo['type_id'],$seasonInfo['sub_type_id'],$date, $playerId, ['win_underdog' => 1], 2 * 86400);
                    }
                    //0秒绝杀获胜
                    if (!empty($fightInfo['match_live']['final_hit'])){
                        $this->redis->hIncrBySeasonDate($seasonInfo['type'],$seasonInfo['type_id'],$seasonInfo['sub_type_id'],$date, $playerId, ['win_buzzer_beater' => 1], 2 * 86400);
                    }
                    //加时赛获胜
                    if ($fightInfo['period'] > 4){
                        $this->redis->hIncrBySeasonDate($seasonInfo['type'],$seasonInfo['type_id'],$seasonInfo['sub_type_id'],$date, $playerId, ['win_over_time' => 1], 2 * 86400);
                    }
                } else {
                    $this->redis->hIncrBySeasonDate($seasonInfo['type'],$seasonInfo['type_id'],$seasonInfo['sub_type_id'],$date, $playerId, ['lose' => 1], 2 * 86400);
                    //普通联赛
                    if($seasonInfo['type'] == self::COMMON_TYPE){
                        //成就-总连胜
                        M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_SEASON_OVERALL_WIN_STREAK, 0, 0, ['is_success' => 0]);
                    }
                }
                //普通联赛
                if($seasonInfo['type'] == self::COMMON_TYPE){
                    //比赛次数累加
                    $this->redis->hIncrByPlayerSeasonInfo($playerId, self::COMMON_TYPE, ['match_times' => 1]);
                    //成就-总场次
                    M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_SEASON_OVERALL_FIGHT);
                    //成就-总数据
                    if (!empty($fightInfo[$teamStr]['team_match'])) {
                        foreach ([
                                     Model_User_Achievement::SUBTYPE_SEASON_OVERALL_REBOUNDS => 'rt',
                                     Model_User_Achievement::SUBTYPE_SEASON_OVERALL_ASSISTS => 'at',
                                     Model_User_Achievement::SUBTYPE_SEASON_OVERALL_STEALS => 'st',
                                     Model_User_Achievement::SUBTYPE_SEASON_OVERALL_BLOCKS => 'bt',
                                     Model_User_Achievement::SUBTYPE_SEASON_OVERALL_THREE_POINTS => 'thht',
                                     Model_User_Achievement::SUBTYPE_SEASON_OVERALL_FREE_THROW => 'fht',
                                 ] as $achievementType => $matchField) {
                            if (!empty($fightInfo[$teamStr]['team_match'][$matchField])) {
                                M('User_Achievement')->triggerAddAchievement($playerId, $achievementType, 0, 0, ['num' => $fightInfo[$teamStr]['team_match'][$matchField]]);
                            }
                        }
                    }
                }

                //限时联赛红点
                if($seasonInfo['type'] == self::SEASON_TYPE_DEADLINE){
                    M('User_Flag')->triggerFlag($playerId, 'deadlineSeason', [
                        'period' => $period,
                        'season_info' => $seasonInfo
                    ]);
                }
            }

            //普通联赛
            if($seasonInfo['type'] == self::COMMON_TYPE){
                $this->redis->pushMatchStatistic($seasonId, $seasonTeamId, self::DATA_STATIC_TYPE1, (int)$isWin, 5, self::EXPIRE_TIME);
                foreach ([self::DATA_STATIC_TYPE2 => $matchInfo[$teamStr.'_offense_tactic'], self::DATA_STATIC_TYPE3 => $matchInfo[$teamStr.'_defense_tactic']] as $type => $memberId) {
                    if ($memberId) {
                        $this->redis->incrMatchStatistic($seasonId, $seasonTeamId, $type, $memberId, 1, self::EXPIRE_TIME);
                    }
                }
            }
        }
        Redis()->commitMulti();
    }

    /**
     * 球队球员数据统计
     * @param $period
     * @param $stage
     * @param $matchInfo
     * @param $nowTime
     * @param $playerExpireTimeList
     * @param $fightInfo
     * @return void
     * @throws Exception
     */
    public function queueMatchStatisticsTeamCards($period, $stage, $matchInfo, $nowTime, $playerExpireTimeList, $fightInfo = []) {
        $rankAvgFields = array_merge(array_values(self::REGULAR_RANK_AVG_FIELDS), ['match_times']);
        $typeStageList = [];
        $matchSeasonInfo = $this->redis->getSeasonInfo($matchInfo['season_id'], array('type', 'type_id', 'sub_type_id'));
        foreach (['host' => $matchInfo['is_host_win'], 'guest' => !$matchInfo['is_host_win']] as $teamStr => $isWin) {
            $playerId = $matchInfo[$teamStr.'_player_id'];
            $seasonTeamId = $matchInfo[$teamStr.'_id'];
            if (!$playerId) {
                continue;
            }

            $otherPlayerId = $teamStr == 'host' ? $matchInfo['guest_player_id'] : $matchInfo['host_player_id'];
            $otherSeasonTeamId = $teamStr == 'host' ? $matchInfo['guest_id'] : $matchInfo['host_id'];
            if ($otherPlayerId) {
                $otherShowInfo = $this->showPlayerInfo($otherPlayerId);
            } else {
                $otherSeasonTeam = $this->redis->getSeasonTeamInfo($otherSeasonTeamId, ['npc_id', 'team_id', 'level', 'season_id']);
                $seasonInfo = $this->redis->getSeasonInfo($otherSeasonTeam['season_id'], array('type', 'type_id', 'sub_type_id'));
                $deadlineNpcTmpId = 0;
                if($seasonInfo['type'] == self::SEASON_TYPE_DEADLINE){
                    $staticDeadlineSeason = Static_Data::getDeadLineSeasonInfo($seasonInfo['type_id']);
                    $deadlineNpcTmpId = $staticDeadlineSeason['npc_template_id'];
                }
                $seasonTeamLevelId = $seasonInfo['type'] == self::SEASON_TYPE_DEADLINE?$deadlineNpcTmpId:$otherSeasonTeam['level'];
                $otherShowInfo = $this->showTeamInfo($seasonInfo['type'], $seasonTeamLevelId, $otherSeasonTeam['team_id'], $otherSeasonTeam['npc_id']);
            }

            if (!empty($fightInfo[$teamStr]['team_match'])) {
                $historyTeamSeason = $this->redis->getSeasonTeamSeason($seasonTeamId, $stage, ['max_points']);

                //比赛数据存档
                $this->redis->setSeasonTeamSeason($seasonTeamId, $stage, [
                    'period' => $period,
                    'create_time' => $nowTime,
                    'max_points' => max((int)$historyTeamSeason['max_points'], $fightInfo[$teamStr]['team_match']['p'] ?? 0),
                ], self::EXPIRE_TIME);
                $seasonTeamHashKeys = [
                    'match_times' => 1,
                    'win' => $isWin ? 1 : 0,
                    'lose' => !$isWin ? 1 : 0,
                ];

                $fields = [
                    'free_times' => 'ft',
                    'free_hit_times' => 'fht',
                    '3times' => 'tht',
                    '3hit_times' => 'thht',
                    '2times' => 'twt',
                    '2hit_times' => 'twht',
                    'points' => 'p',
                    'off_rebounds' => 'oft',
                    'def_rebounds' => 'det',
                    'assists' => 'at',
                    'steals' => 'st',
                    'blocks' => 'bt',
                    'fouls' => 'fot',
                    'turnovers' => 'tt'
                ];
                foreach ($fields as $f => $f2) {
                    if (empty($fightInfo[$teamStr]['team_match'][$f2])) {
                        continue;
                    }
                    $seasonTeamHashKeys[$f] = $fightInfo[$teamStr]['team_match'][$f2];
                }

                //球队内线、替补得分
                foreach (['inside_points' => 'is', 'bench_points' => 'bs'] as $f => $f2) {
                    if (empty($fightInfo[$teamStr]['team_match'][$f2])) {
                        continue;
                    }
                    $seasonTeamHashKeys[$f] = $fightInfo[$teamStr]['team_match'][$f2];
                }
                //本赛季 球队数据++
                $this->redis->hIncrBySeasonTeamSeason($seasonTeamId, $stage, $seasonTeamHashKeys);

                $cardsList = [];
                $fields['apm'] = 'apm'; //球员补正负值
                $fields['rebounds'] = 'rd'; //球员补篮板
                $fields['times'] = 'times'; //球员补出手数
                $fields['hit_times'] = 'hit_times'; //球员补命中数
                $fields['seconds'] = 'seconds'; //球员补出场时间
                $fields['starts'] = 'starts'; //球员补是否首发
                $fields['point50'] = 'point50'; //球员补50+次数
                foreach ($fightInfo[$teamStr]['card_list'] as $member) {
                    //没出场时间的卡牌不计算任何数据
                    if (empty($member['sp']) || empty($member['pcid'])) {
                        continue;
                    }
                    $seasonTeamCardHashKeys = [
                        'match_times' => 1,
                    ];
                    $seasonTeamCardMatchKeys = [
                        'start_time' => $matchInfo['start_time'],
                        'snap_player' => $otherShowInfo,
                        'host_score' => $fightInfo['host']['score'],
                        'guest_score' => $fightInfo['guest']['score'],
                        'is_host' => (int)($seasonTeamId == $matchInfo['host_id']),
                    ];
                    //球员正负值
                    $member['apm'] = ($member['pt'] ?? 0) - ($member['po'] ?? 0);
                    //篮板=前场板+后场板
                    $member['rd'] = ($member['oft'] ?? 0) + ($member['det'] ?? 0);
                    //出手数
                    $member['times'] = ($member['tht'] ?? 0) + ($member['twt'] ?? 0);
                    //命中数
                    $member['hit_times'] = ($member['thht'] ?? 0) + ($member['twht'] ?? 0);
                    //出场时间
                    $member['seconds'] = ceil($member['sp'] / 10); //出场时间(此处给的是秒*10)
                    //首发次数
                    $member['starts'] = ($member['ps'] ?? 0) < 5 ? 1 : 0; //初始位置0-4代表首发
                    //50+次数
                    $member['point50'] = ($member['p'] ?? 0) >= 50 ? 1 : 0;
                    foreach ($fields as $f => $f2) {
                        if (empty($member[$f2])) {
                            continue;
                        }
                        $seasonTeamCardHashKeys[$f] = $member[$f2];
                        $seasonTeamCardMatchKeys[$f] = $member[$f2];
                    }

                    //两双|三双[得分、篮板、助攻、抢断和盖帽]任何2、3项中达到两位数
                    $doubleFields = ['p', 'rd', 'at', 'st', 'bt'];
                    $doubleTimes = 0;
                    foreach ($doubleFields as $f2) {
                        if (!empty($member[$f2]) && $member[$f2] >= 10) {
                            $doubleTimes++;
                        }
                    }
                    if ($doubleTimes >= 2) {
                        $seasonTeamCardHashKeys['double2'] = 1;
                        $seasonTeamCardMatchKeys['double2'] = 1;
                    }
                    if ($doubleTimes >= 3) {
                        $seasonTeamCardHashKeys['double3'] = 1;
                        $seasonTeamCardMatchKeys['double3'] = 1;
                    }

                    //普通联赛：卡牌生涯统计++
                    if($matchSeasonInfo['type'] == self::COMMON_TYPE){
                        M('User_Cards')->careerData($member['pcid'], $stage, $seasonTeamCardHashKeys, $playerExpireTimeList[$playerId], $playerId);
                    }

                    $ratioHistoryInfo = $this->redis->getSeasonTeamCard($seasonTeamId, $stage, $member['pcid'], ['max_points', '3times', '3hit_times', '2times', '2hit_times', 'free_times', 'free_hit_times']);
                    $hitRatio = $hitRatio3 = $freeHitRatio = 0;
                    $totalTimes = (int)$ratioHistoryInfo['2times'] + (int)$ratioHistoryInfo['3times'] +
                        ($seasonTeamCardHashKeys['2times'] ?? 0) + ($seasonTeamCardHashKeys['3times'] ?? 0);
                    $total3Times = (int)$ratioHistoryInfo['3times'] + ($seasonTeamCardHashKeys['3times'] ?? 0);
                    $totalFreeTimes = (int)$ratioHistoryInfo['free_times'] + ($seasonTeamCardHashKeys['free_times'] ?? 0);

                    if ($totalTimes) {
                        $hitRatio = bcdiv((int)$ratioHistoryInfo['2hit_times'] + (int)$ratioHistoryInfo['3hit_times'] +
                            ($seasonTeamCardHashKeys['2hit_times'] ?? 0) + ($seasonTeamCardHashKeys['3hit_times'] ?? 0),
                            $totalTimes, 3);
                    }
                    if ($total3Times) {
                        $hitRatio3 = bcdiv((int)$ratioHistoryInfo['3hit_times'] + ($seasonTeamCardHashKeys['3hit_times'] ?? 0),
                            $total3Times, 3);
                    }
                    if ($totalFreeTimes) {
                        $freeHitRatio = bcdiv((int)$ratioHistoryInfo['free_hit_times'] + ($seasonTeamCardHashKeys['free_hit_times'] ?? 0),
                            $totalFreeTimes, 3);
                    }

                    $teamCard = [
                        'period' => $period,
                        'create_time' => $nowTime,
                        'card_id' => $member['card_id'],
                        'max_points' => max($member['p'] ?? 0, (int)$ratioHistoryInfo['max_points']),
                        'snap_card' => json_encode($this->showCardInfo($member['pcid'])),
                        'hit_ratio' => $hitRatio,
                        'hit_ratio3' => $hitRatio3,
                        'free_hit_ratio' => $freeHitRatio,
                    ];

                    if ($stage == self::STAGE_TYPE_1) {
                        $historyInfo = $this->redis->getSeasonTeamCard($seasonTeamId, $stage, $member['pcid'], $rankAvgFields);
                        foreach (self::REGULAR_RANK_AVG_FIELDS as $type => $field) {
                            $score = bcdiv((($seasonTeamCardHashKeys[$field] ?? 0) + ($historyInfo[$field] ?: 0)), (($historyInfo['match_times'] ?: 0) + 1), 2);
                            if (empty($score)) {
                                continue;
                            }
                            $this->redis->zAddRegularRank($matchInfo['season_id'], $type, $stage, $member['pcid'], $score);
                            $typeStageList[$type][$stage] = $stage;
                        }

                        foreach (self::REGULAR_RANK_TOTAL_FIELDS as $type => $field) {
                            if (empty($seasonTeamCardHashKeys[$field])) {
                                continue;
                            }
                            $this->redis->zIncrRegularRank($matchInfo['season_id'], $type, $stage, $member['pcid'], $seasonTeamCardHashKeys[$field], self::EXPIRE_TIME);
                            $typeStageList[$type][$stage] = $stage;
                        }

                        foreach (self::REGULAR_RANK_AVG_RATIO_FIELDS as $type => $field) {
                            if (empty($teamCard[$field])) {
                                continue;
                            }
                            $this->redis->zAddRegularRank($matchInfo['season_id'], $type, $stage, $member['pcid'], $teamCard[$field]);
                            $typeStageList[$type][$stage] = $stage;
                        }
                    }

                    $this->redis->setSeasonTeamCard($seasonTeamId, $stage, $member['pcid'], $teamCard, self::EXPIRE_TIME);
                    $this->redis->hIncrBySeasonTeamCard($seasonTeamId, $stage, $member['pcid'], $seasonTeamCardHashKeys);
                    //普通联赛：记录卡牌近期比赛
                    if($matchSeasonInfo['type'] == self::COMMON_TYPE){
                        Redis('Cards')->pushSeasonTeamCardMatchList($seasonTeamId, $stage, $member['pcid'], $seasonTeamCardMatchKeys, 10, 86400 * 7);
                    }
                    $cardsList[$member['pcid']] = $member['pcid'];
                }
                $this->redis->setSeasonTeamCardList($seasonTeamId, $stage, $cardsList, self::EXPIRE_TIME);

                if ($cardsList) {
                    //未过期的卡牌数据加入赛季数据
                    $pcids = array_values($cardsList);
                    $playerCardInfos = Redis('Cards')->getPlayerCardsInfos($pcids, ['state']);
                    foreach ($playerCardInfos as $k => $playerCardInfo) {
                        if ($playerCardInfo['state']) {
                            Redis('Cards')->setPlayerCardsInfo($pcids[$k], ['season_team_id' => $seasonTeamId]);
                        }
                    }
                }
            }
        }

        foreach ($typeStageList as $type => $stages) {
            foreach ($stages as $stage) {
                $this->redis->expireRegularRank($matchInfo['season_id'], $type, $stage, self::EXPIRE_TIME);
            }
        }
        Redis()->commitMulti();
    }

    /**
     * 季中赛所有比赛都会调用
     * @param $period
     * @param $seasonId
     * @param $matchInfo
     * @param $nowTime
     * @param array $fightInfo
     */
    public function queueMatchMidSeasonStatistics($period, $seasonId, $matchInfo, $nowTime, $fightInfo = []) {
        if (!$fightInfo) {
            return;
        }

        //战斗足迹处理
        $this->fightHandleFootPrint($period, $seasonId, $matchInfo, $nowTime, $fightInfo);


        //净胜分
        $diffScore = abs($fightInfo['host']['score'] - $fightInfo['guest']['score']);
        foreach (['host' => $matchInfo['is_host_win'], 'guest' => !$matchInfo['is_host_win']] as $teamStr => $isWin) {
            $playerId = $matchInfo[$teamStr.'_player_id'];
            $seasonTeamId = $matchInfo[$teamStr.'_id'];
            $teamScore = $fightInfo[$teamStr]['score'];
            if ($playerId) {
                //球队比赛数据
                $teamMatch = !empty($fightInfo[$teamStr]['team_match'])?$fightInfo[$teamStr]['team_match']:array();
                if($matchInfo['round'] == 4){
                    //进入季中赛决赛X次
                    M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_MID_SEASON_PLAYOFF_FINAL, 0, 0, array('num' => 1));
                    //季中赛决赛单场得X分
                    M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_MID_SEASON_PLAYOFF_FINAL_SCORE, 0, 0, array('num' => $teamScore));
                    //总决赛：篮板 助攻 抢断 盖帽 3分 罚球
                    foreach ([
                                 Model_User_Achievement::SUBTYPE_MID_SEASON_PLAYOFF_FINAL_REBOUNDS => 'rt',
                                 Model_User_Achievement::SUBTYPE_MID_SEASON_PLAYOFF_FINAL_ASSISTS => 'at',
                                 Model_User_Achievement::SUBTYPE_MID_SEASON_PLAYOFF_FINAL_STEALS => 'st',
                                 Model_User_Achievement::SUBTYPE_MID_SEASON_PLAYOFF_FINAL_BLOCKS => 'bt',
                                 Model_User_Achievement::SUBTYPE_MID_SEASON_PLAYOFF_FINAL_THREE_POINTS => 'thht',
                                 Model_User_Achievement::SUBTYPE_MID_SEASON_PLAYOFF_FINAL_FREE_THROW => 'fht',
                             ] as $achievementType => $matchField) {
                        if (!empty($teamMatch[$matchField])) {
                            M('User_Achievement')->triggerAddAchievement($playerId, $achievementType, 0, 0, array('num' => $teamMatch[$matchField]));
                        }
                    }
                }
                if($matchInfo['subtype'] == self::SUB_STAGE_TYPE_101){
                    //小组赛单场得分
                    M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_MID_SEASON_REGULAR_SINGLE_SCORE, 0, 0, array('num' => $teamScore));
                    //小组赛：篮板 助攻 抢断 盖帽 3分 罚球
                    foreach ([
                                 Model_User_Achievement::SUBTYPE_MID_SEASON_REGULAR_SINGLE_REBOUNDS => 'rt',
                                 Model_User_Achievement::SUBTYPE_MID_SEASON_REGULAR_SINGLE_ASSISTS => 'at',
                                 Model_User_Achievement::SUBTYPE_MID_SEASON_REGULAR_SINGLE_STEALS => 'st',
                                 Model_User_Achievement::SUBTYPE_MID_SEASON_REGULAR_SINGLE_BLOCKS => 'bt',
                                 Model_User_Achievement::SUBTYPE_MID_SEASON_REGULAR_SINGLE_THREE_POINTS => 'thht',
                                 Model_User_Achievement::SUBTYPE_MID_SEASON_REGULAR_SINGLE_FREE_THROW => 'fht',
                             ] as $achievementType => $matchField) {
                        if (!empty($teamMatch[$matchField])) {
                            M('User_Achievement')->triggerAddAchievement($playerId, $achievementType, 0, 0, array('num' => $teamMatch[$matchField]));
                        }
                    }
                }else{
                    //淘汰赛单场得X分
                    M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_MID_SEASON_PLAYOFF_SINGLE_SCORE, 0, 0, array('num' => $teamScore));
                    //淘汰赛：篮板 助攻 抢断 盖帽 3分 罚球
                    foreach ([
                                 Model_User_Achievement::SUBTYPE_MID_SEASON_PLAYOFF_SINGLE_REBOUNDS => 'rt',
                                 Model_User_Achievement::SUBTYPE_MID_SEASON_PLAYOFF_SINGLE_ASSISTS => 'at',
                                 Model_User_Achievement::SUBTYPE_MID_SEASON_PLAYOFF_SINGLE_STEALS => 'st',
                                 Model_User_Achievement::SUBTYPE_MID_SEASON_PLAYOFF_SINGLE_BLOCKS => 'bt',
                                 Model_User_Achievement::SUBTYPE_MID_SEASON_PLAYOFF_SINGLE_THREE_POINTS => 'thht',
                                 Model_User_Achievement::SUBTYPE_MID_SEASON_PLAYOFF_SINGLE_FREE_THROW => 'fht',
                             ] as $achievementType => $matchField) {
                        if (!empty($teamMatch[$matchField])) {
                            M('User_Achievement')->triggerAddAchievement($playerId, $achievementType, 0, 0, array('num' => $teamMatch[$matchField]));
                        }
                    }
                }
                //总成绩：篮板 助攻 抢断 盖帽 3分 罚球
                foreach ([
                             Model_User_Achievement::SUBTYPE_MID_SEASON_OVERALL_REBOUNDS => 'rt',
                             Model_User_Achievement::SUBTYPE_MID_SEASON_OVERALL_ASSISTS => 'at',
                             Model_User_Achievement::SUBTYPE_MID_SEASON_OVERALL_STEALS => 'st',
                             Model_User_Achievement::SUBTYPE_MID_SEASON_OVERALL_BLOCKS => 'bt',
                             Model_User_Achievement::SUBTYPE_MID_SEASON_OVERALL_THREE_POINTS => 'thht',
                             Model_User_Achievement::SUBTYPE_MID_SEASON_OVERALL_FREE_THROW => 'fht',
                         ] as $achievementType => $matchField) {
                    if (!empty($teamMatch[$matchField])) {
                        M('User_Achievement')->triggerAddAchievement($playerId, $achievementType, 0, 0, array('num' => $teamMatch[$matchField]));
                    }
                }
                if ($isWin) {
                    $isOverTimeWin = $fightInfo['period'] > 4 ? 1 : 0;
                    if($matchInfo['subtype'] == self::SUB_STAGE_TYPE_101){
                        M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_MID_SEASON_REGULAR_WIN, 0, 0, array('num' => 1));
                        if($isOverTimeWin){
                            M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_MID_SEASON_REGULAR_WIN_OVERTIME, 0, 0, array('num' => 1));
                        }
                        //小组赛连胜++
                        M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_MID_SEASON_REGULAR_WIN_STREAK, 0, 0, array('is_success' => 1));
                        //小组赛净胜分
                        M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_MID_SEASON_REGULAR_WIN_SCORE, 0, 0, array('num' => $diffScore));
                    }else{
                        M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_MID_SEASON_PLAYOFF_WIN, 0, 0, array('num' => 1));
                        if($isOverTimeWin){
                            M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_MID_SEASON_PLAYOFF_WIN_OVERTIME, 0, 0, array('num' => 1));
                        }
                        //淘汰赛连胜++
                        M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_MID_SEASON_PLAYOFF_WIN_STREAK, 0, 0, array('is_success' => 1));
                        //淘汰赛净胜分
                        M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_MID_SEASON_PLAYOFF_WIN_SCORE, 0, 0, array('num' => $diffScore));
                    }
                    //总胜场++
                    M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_MID_SEASON_OVERALL_WIN, 0, 0, array('num' => 1));
                    //总连胜++
                    M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_MID_SEASON_OVERALL_WIN_STREAK, 0, 0, array('is_success' => 1));
                    //总决赛
                    if($matchInfo['round'] == 4){
                        $seasonTeam = $this->redis->getSeasonTeamInfo($seasonTeamId, ['mid_win', 'mid_player_win', 'mid_player_lose']);
                        if(empty($seasonTeam['mid_player_lose'])){
                            //季中赛全胜X次
                            M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_MID_SEASON_OVERALL_ALL_WIN, 0, 0, array('num' => 1));
                            //完成X次季中赛全胜(玩家全程参与)
                            if ($seasonTeam['mid_win'] == $seasonTeam['mid_player_win']){
                                M('User_Footprint')->triggerAddFootprint($playerId, Model_User_Footprint::SUBTYPE_MID_SEASON_OVERALL_ALL_WIN);
                            }
                        }
                        //季中赛决赛连胜X场(跨赛季)++
                        M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_MID_SEASON_PLAYOFF_FINAL_WIN_STREAK, 0, 0, array('is_success' => 1));
                        //季中赛决赛获胜冠军X次++
                        M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_MID_SEASON_PLAYOFF_FINAL_WIN, 0, 0, array('num' => 1));
                        if($isOverTimeWin){
                            //季中赛决赛加时获胜X场++
                            M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_MID_SEASON_PLAYOFF_FINAL_WIN_OVERTIME, 0, 0, array('num' => 1));
                        }
                        //总决赛净胜分
                        M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_MID_SEASON_PLAYOFF_FINAL_WIN_SCORE, 0, 0, array('num' => $diffScore));
                    }

                    //胜利次数触发礼包
                    M('Common_Tracer')->activity([
                        Constant_Param::ACTIVITY_SEASON_WIN_TIMES => 1,
                    ], $playerId, $nowTime, array(), tt_monday_date_format());
                }else{
                    if($matchInfo['subtype'] == self::SUB_STAGE_TYPE_101){
                        //小组赛连胜--
                        M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_MID_SEASON_REGULAR_WIN_STREAK, 0, 0, array('is_success' => 0));
                    }else{
                        //淘汰赛连胜--
                        M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_MID_SEASON_PLAYOFF_WIN_STREAK, 0, 0, array('is_success' => 0));
                    }
                    //总连胜--
                    M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_MID_SEASON_OVERALL_WIN_STREAK, 0, 0, array('is_success' => 0));
                    //总决赛
                    if($matchInfo['round'] == 4){
                        //季中赛决赛连胜X场(跨赛季)--
                        M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_MID_SEASON_PLAYOFF_FINAL_WIN_STREAK, 0, 0, array('is_success' => 0));
                    }
                }
                //记录成就点数:比赛总次数++
                M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_MID_SEASON_OVERALL_FIGHT, 0, 0, array('num' => 1));
                if($matchInfo['subtype'] == self::SUB_STAGE_TYPE_101){
                    //小组赛参与场次++
                    M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_MID_SEASON_REGULAR_FIGHT, 0, 0, array('num' => 1));
                }else{
                    //淘汰赛参与场次++
                    M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_MID_SEASON_PLAYOFF_FIGHT, 0, 0, array('num' => 1));
                }
            }
        }
        Redis()->commitMulti();
    }

    /**
     * 季中赛统计数据
     * @param $period
     * @param $seasonId
     * @param $matchInfo
     * @param $seasonInfo
     * @param $nowTime
     * @param $fightInfo
     */
    public function queueMatchStatistics100($period, $seasonId, $matchInfo, $seasonInfo, $nowTime, $fightInfo = []) {
        $round = 100;
        if($matchInfo['is_fight'] && $fightInfo) {
            //比赛数据统计
            foreach (['host', 'guest'] as $teamStr) {
                $playerId = $matchInfo[$teamStr.'_player_id'];
                if (empty($playerId)) {
                    continue;
                }

                $seasonTeamId = $matchInfo[$teamStr.'_id'];
                $showPlayerStr = json_encode($this->showPlayerInfo($playerId));
                foreach ($fightInfo[$teamStr]['card_list'] as $member) {
                    //没出场时间的卡牌不计算任何数据
                    if (empty($member['sp'])) {
                        continue;
                    }
                    //games 总出场次数
                    //totals 总出手次数
                    //hits 总命中次数

                    $pCId = $member['pcid'];
                    $showCardInfo = $this->showCardInfo($pCId);
                    $this->redis->setSeasonData($seasonId, $seasonTeamId, $round, $pCId, [
                        'show_player' => $showPlayerStr,
                        'show_card' => json_encode($showCardInfo),
                        'ability' => $showCardInfo['ability'],
                        'player_id' => $playerId,
                    ], self::EXPIRE_TIME);

                    $fantasyMember = [
                        'score' => $member['p'],
                        'rebounds' => $member['rt'],
                        'assists' => $member['at'],
                        'steals' => $member['st'],
                        'blocks' => $member['bt'],
                        'three_hit_times' => $member['thht'],
                        'def_rebounds' => $member['det'],
                    ];

                    //范特西分
                    $fantasyScore = tt_get_member_fantasy_score($fantasyMember);
                    $this->redis->zIncrSeasonTeamFantasyScore($seasonId, $seasonTeamId, $round, $pCId, $fantasyScore, self::EXPIRE_TIME);

                    //最佳阵容(仅限进入拉斯维加斯的4支球队球员，总范特西分前5名的球员)
                    $this->redis->zIncrSeasonFantasyScore($seasonId, Model_User_Honor::HONOR_TYPE_MIDSEASON_ALL_TEAM, $seasonTeamId.'|'.$pCId, $fantasyScore, self::EXPIRE_TIME);
                }
                Redis()->commitMulti();
            }
        }

        if ($matchInfo['round'] >= 3) {
            foreach (['host', 'guest'] as $teamStr) {
                $seasonTeamId = $matchInfo[$teamStr.'_id'];
                $this->redis->addLastTeam($seasonId, $seasonTeamId, self::EXPIRE_TIME);
            }
            Redis()->commitMulti();
        }

        //总决赛
        if ($matchInfo['round'] >= 4) {
            if ($matchInfo['host_score'] > $matchInfo['guest_score']) {
                $winTeamId = $matchInfo['host_id'];
                $winPlayerId = $matchInfo['host_player_id'];
            } else {
                $winTeamId = $matchInfo['guest_id'];
                $winPlayerId = $matchInfo['guest_player_id'];
            }
            $fantasyMemberList = [];
            foreach ([$matchInfo['host_id'] => $matchInfo['host_player_id'],
                         $matchInfo['guest_id'] => $matchInfo['guest_player_id']] as $teamId => $playerId) {

                if (!$playerId) {
                    continue;
                }

                $pCIdScoreList = $this->redis->getSeasonTeamFantasyScoreList($seasonId, $teamId, $round, 0);
                foreach ($pCIdScoreList as $pCId => $score) {
                    $fantasyMemberList[] = [
                        'pcid' => $pCId,
                        'season_team_id' => $teamId,
                        'player_id' => $playerId,
                        'score' => $score,
                        'is_win' => (int)($teamId == $winTeamId),
                    ];
                }
            }

            $mvp = [];
            if ($fantasyMemberList) {
                if (count($fantasyMemberList) > 1) {
                    array_multisort(array_column($fantasyMemberList, 'score'), SORT_DESC, array_column($fantasyMemberList, 'is_win'), SORT_DESC, $fantasyMemberList);
                }
                $mvp = current($fantasyMemberList);
                //季中赛MVP
                $this->redis->setPlayerSeasonHonor($mvp['player_id'], $period, Model_User_Honor::HONOR_TYPE_MIDSEASON_MVP, ['num' => 1], self::EXPIRE_TIME);

                $dataInfos = $this->redis->getSeasonDataInfoList($seasonId, $mvp['season_team_id'], $round, [$mvp['pcid']], ['show_player', 'show_card']);
                $showCard = json_decode($dataInfos[0]['show_card'], true);
                $showPlayer = json_decode($dataInfos[0]['show_player'], true);
                $honorParam = [
                    'player_cards_id' => $mvp['pcid'],
                    'season' => $period,
                    'cards_extra' => $dataInfos[0]['show_card'],
                    'season_level' => $seasonInfo['level'],
                    'card_id' => $showCard['card_id'],
                    'ability' => $showPlayer['ability'],
                ];
                M('User_Honor')->triggerAddHonor($mvp['player_id'], Model_User_Honor::HONOR_TYPE_MIDSEASON_MVP, $honorParam, ['refer' => $mvp['season_team_id']]);

                $this->redis->setSeasonHonor($seasonId, Model_User_Honor::HONOR_TYPE_MIDSEASON_MVP, 0, [
                    'player_id' => $mvp['player_id'],
                    'snap_player' => $dataInfos[0]['show_player'],
                    'snap_card' => $dataInfos[0]['show_card'],
                    'create_time' => $nowTime,
                ], self::HISTORY_EXPIRE_TIME);

                //赛季荣誉(MVP)
                $this->redis->setSeasonHonorList($seasonId, Model_User_Honor::HONOR_TYPE_MIDSEASON_MVP, [0], self::HISTORY_EXPIRE_TIME);

                //MVP成就
                M('User_Achievement')->triggerAddAchievement($mvp['player_id'], Model_User_Achievement::SUBTYPE_MID_MVP);
                //足迹-mvp
                M('User_Footprint')->triggerAddFootprint($mvp['player_id'], Model_User_Footprint::SUBTYPE_SEASON_MID_MVP);
            }

            //季中赛最佳阵容
            //1、仅限进入拉斯维加斯的4支球队球员，总范特西分前5名的球员；
            //2、单支球队最多3人入选；
            $lastTeams = $this->redis->getLastTeam($seasonId);
            $scoreList = $this->redis->getSeasonFantasyScoreList($seasonId, Model_User_Honor::HONOR_TYPE_MIDSEASON_ALL_TEAM);
            $teamList = [];
            $count = 0;
            foreach ($scoreList as $member => $score) {
                list($teamId, $pCId) = explode('|', $member);
                if (!in_array($teamId, $lastTeams)) {
                    continue;
                }

                if (isset($teamList[$teamId]) && count($teamList[$teamId]) >= 3) {
                    continue;
                }

                $teamList[$teamId][] = $pCId;
                $count++;
                if ($count >= 5) {
                    break;
                }
            }

            $teamPoss = [];
            $teamPos = 0;
            foreach ($teamList as $teamId => $pCIds){
                $dataInfos = $this->redis->getSeasonDataInfoList($seasonId, $teamId, $round, $pCIds, ['show_player', 'show_card', 'player_id']);
                foreach ($dataInfos as $idx => $dataInfo) {
                    $showCard = json_decode($dataInfo['show_card'], true);
                    $showPlayer = json_decode($dataInfo['show_player'], true);
                    $honorParam = [
                        'player_cards_id' => $pCIds[$idx],
                        'season' => $period,
                        'cards_extra' => $dataInfo['show_card'],
                        'season_level' => $seasonInfo['level'],
                        'card_id' => $showCard['card_id'],
                        'ability' => $showPlayer['ability'],
                    ];
                    M('User_Honor')->triggerAddHonor($dataInfo['player_id'], Model_User_Honor::HONOR_TYPE_MIDSEASON_ALL_TEAM, $honorParam, ['refer' => $teamId]);

                    $this->redis->setSeasonHonor($seasonId, Model_User_Honor::HONOR_TYPE_MIDSEASON_ALL_TEAM, $teamPos, [
                        'player_id' => $dataInfo['player_id'],
                        'snap_player' => $dataInfo['show_player'],
                        'snap_card' => $dataInfo['show_card'],
                        'create_time' => $nowTime,
                    ], self::HISTORY_EXPIRE_TIME);

                    //最佳阵容
                    M('User_Achievement')->triggerAddAchievement($dataInfo['player_id'], Model_User_Achievement::SUBTYPE_MID_BEST_TEAM);
                    $teamPoss[] = $teamPos;
                    ++$teamPos;
                }
            }

            if (count($teamPoss) < 5 || !$mvp) {
                if (!$mvp) {
                    $seasonTeam = $this->redis->getSeasonTeamInfo($winTeamId, ['npc_id', 'team_id']);
                    $npcAttrRankList = $this->getNPCAttrRank($seasonTeam['npc_id'], 'ability');
                    $npcDetailInfo = current($npcAttrRankList);
                    reset($npcAttrRankList);
                    $showCard = M('User_Cards')->showNPCCardInfo($npcDetailInfo);
                    $showPlayer = $this->showTeamInfo($seasonInfo['type'], $seasonInfo['level'], $seasonTeam['team_id'], $seasonTeam['npc_id'], ['season_level' => $seasonInfo['level']]);
                    $this->redis->setSeasonHonor($seasonId, Model_User_Honor::HONOR_TYPE_MIDSEASON_MVP, 0, [
                        'player_id' => 0,
                        'snap_player' => json_encode($showPlayer),
                        'snap_card' => json_encode($showCard),
                        'create_time' => $nowTime,
                    ], self::HISTORY_EXPIRE_TIME);
                    $this->redis->setSeasonHonorList($seasonId, Model_User_Honor::HONOR_TYPE_MIDSEASON_MVP, [0], self::HISTORY_EXPIRE_TIME);
                }
                if (count($teamPoss) < 5) {
                    $randTeamId = $winTeamId;
                    if (isset($teamList[$randTeamId])) {
                        $searchKey = array_search($randTeamId, $lastTeams);
                        unset($lastTeams[$searchKey]);
                        $randTeamId = current($lastTeams);
                    }

                    $seasonTeam = $this->redis->getSeasonTeamInfo($randTeamId, ['npc_id', 'team_id']);
                    $npcAttrRankList = $this->getNPCAttrRank($seasonTeam['npc_id'], 'ability');
                    $honorNpcAttrRankList = array_slice($npcAttrRankList, 0, 5 - count($teamPoss));
                    foreach ($honorNpcAttrRankList as $npcDetailInfo) {
                        $showCard = M('User_Cards')->showNPCCardInfo($npcDetailInfo);
                        $showPlayer = $this->showTeamInfo($seasonInfo['type'], $seasonInfo['level'], $seasonTeam['team_id'], $seasonTeam['npc_id'], ['season_level' => $seasonInfo['level']]);
                        $this->redis->setSeasonHonor($seasonId, Model_User_Honor::HONOR_TYPE_MIDSEASON_ALL_TEAM, $teamPos, [
                            'player_id' => 0,
                            'snap_player' => json_encode($showPlayer),
                            'snap_card' => json_encode($showCard),
                            'create_time' => $nowTime,
                        ], self::HISTORY_EXPIRE_TIME);
                        $teamPoss[] = $teamPos;
                        ++$teamPos;
                    }
                }
            }

            //赛季荣誉(最佳阵容)
            if ($teamPoss) {
                $this->redis->setSeasonHonorList($seasonId, Model_User_Honor::HONOR_TYPE_MIDSEASON_ALL_TEAM, $teamPoss, self::HISTORY_EXPIRE_TIME);
            }

            //季中赛奖牌
            //1、获取规则参考总冠军戒指，必须要在季中赛出场过的球员，每支球队最多15名球员获奖；
            if ($winTeamId) {
                $pCIdScoreList = $this->redis->getSeasonTeamFantasyScoreList($seasonId, $winTeamId, $round, 15 - 1);
                $pCIds = array_keys($pCIdScoreList);

                $teamPoss = [];
                $teamPos = 0;
                $dataInfos = $this->redis->getSeasonDataInfoList($seasonId, $winTeamId, $round, $pCIds, ['show_player', 'show_card']);
                if (!$dataInfos) {
                    $seasonTeam = $this->redis->getSeasonTeamInfo($winTeamId, ['npc_id', 'team_id']);
                    $npcAttrRankList = $this->getNPCAttrRank($seasonTeam['npc_id'], 'ability');
                    $honorNpcAttrRankList = array_slice($npcAttrRankList, 0, 15);
                    $showPlayer = $this->showTeamInfo($seasonInfo['type'], $seasonInfo['level'], $seasonTeam['team_id'], $seasonTeam['npc_id'], ['season_level' => $seasonInfo['level']]);
                    foreach ($honorNpcAttrRankList as $npcDetailInfo) {
                        $showCard = M('User_Cards')->showNPCCardInfo($npcDetailInfo);
                        $dataInfos[] = [
                            'show_card' => json_encode($showCard),
                            'show_player' => json_encode($showPlayer),
                        ];
                        $pCIds[] = 0;
                    }
                }
                foreach ($dataInfos as $idx => $dataInfo) {
                    $showCard = json_decode($dataInfo['show_card'], true);
                    $showPlayer = json_decode($dataInfo['show_player'], true);
                    $honorParam = [
                        'player_cards_id' => $pCIds[$idx],
                        'season' => $period,
                        'cards_extra' => $dataInfo['show_card'],
                        'season_level' => $seasonInfo['level'],
                        'card_id' => $showCard['card_id'],
                        'ability' => $showPlayer['ability'],
                        'team_id' => $showPlayer['team_id'],
                    ];
                    M('User_Honor')->triggerAddHonor($winPlayerId, Model_User_Honor::HONOR_TYPE_MIDSEASON_MEDAL, $honorParam, ['refer' => $winTeamId]);

                    $this->redis->setSeasonHonor($seasonId, Model_User_Honor::HONOR_TYPE_MIDSEASON_MEDAL, $teamPos, [
                        'player_id' => $winPlayerId,
                        'snap_player' => $dataInfo['show_player'],
                        'snap_card' => $dataInfo['show_card'],
                        'create_time' => $nowTime,
                    ], self::HISTORY_EXPIRE_TIME);

                    $teamPoss[] = $teamPos;
                    ++$teamPos;
                }
                $this->redis->setSeasonHonorList($seasonId, Model_User_Honor::HONOR_TYPE_MIDSEASON_MEDAL, $teamPoss, self::HISTORY_EXPIRE_TIME);
                //季中赛奖牌
                M('User_Achievement')->triggerAddAchievement($winPlayerId, Model_User_Achievement::SUBTYPE_MID_MEDAL);
                //足迹季中赛冠军
                M('User_Footprint')->triggerAddFootprint($winPlayerId, Model_User_Footprint::SUBTYPE_SEASON_MID_MEDAL);
            }
            Redis()->commitMulti();
        }
        Redis()->commitMulti();
    }

    /**
     * 季中赛小组赛比赛统计(比赛结束后才能调用)
     * @param $period
     * @param $seasonId
     * @param $matchInfo
     * @param $playerExpireTimeList
     * @throws Exception
     */
    public function queueMatchStatistics101($period, $seasonId, $matchInfo, $playerExpireTimeList) {
        if ($matchInfo['is_host_win']) {
            $winPlayerId = $matchInfo['host_player_id'];
        } else {
            $winPlayerId = $matchInfo['guest_player_id'];
        }
        if ($winPlayerId) {
            $seasonInfo = $this->redis->getSeasonInfo($seasonId, array('type', 'type_id', 'sub_type_id'));
            //小组赛胜利次数++
            $this->redis->hIncrBySeasonReward($seasonInfo['type'],$seasonInfo['type_id'],$seasonInfo['sub_type_id'],$period, $winPlayerId, Constant_Param::SEASON_REWARD_TYPE_MID_SEASON_GROUP_WIN, ['num' => 1], self::EXPIRE_TIME);
        }
        Redis()->commitMulti();
    }

    /**
     * 季中赛淘汰赛比赛统计(比赛结束后才能调用)
     * @param $period
     * @param $seasonId
     * @param $matchInfo
     * @throws Exception
     */
    public function queueMatchStatistics102($period, $seasonId, $matchInfo, $playerExpireTimeList) {
        if ($matchInfo['is_host_win']) {
            $winPlayerId = $matchInfo['host_player_id'];
        } else {
            $winPlayerId = $matchInfo['guest_player_id'];
        }
        //淘汰赛获得N场胜利++
        if ($winPlayerId) {
            $seasonInfo = $this->redis->getSeasonInfo($seasonId, array('type', 'type_id', 'sub_type_id'));
            $this->redis->hIncrBySeasonReward($seasonInfo['type'],$seasonInfo['type_id'],$seasonInfo['sub_type_id'], $period, $winPlayerId, Constant_Param::SEASON_REWARD_TYPE_MID_SEASON_PLAYOFF_WIN, ['num' => 1], self::EXPIRE_TIME);
        }
        Redis()->commitMulti();
    }

    /**
     * 赛季比赛荣誉发放
     * @param $seasonId
     * @param $seasonInfo
     * @param $stage
     * @param int $round
     * @throws Exception
     */
    public function queueHonor($seasonId, $seasonInfo, $stage, int $round, $winInfo = []) {
        $nowTime = tt_time();
        //常规赛荣誉发放(得分王、三分王、篮板王、助攻王、抢断王、盖帽王、MVP、最佳阵容、最佳防守阵容、最佳防守球员)
        if ($stage == self::SUB_STAGE_TYPE_1) {
            $round = 0;
            $seasonTeamIdList2 = $this->redis->getSeasonTeamList($seasonId);
            $seasonTeamIds = array_values($seasonTeamIdList2);
            $seasonTeams = $this->redis->getSeasonTeamInfoList($seasonTeamIds, ['win', 'lose', 'division', 'join_time', 'diff_score', 'total_score', 'player_id', 'npc_id', 'team_id']);
            $rankList = [];
            $seasonTeamGameList = $seasonTeamWinList = $seasonTeamLoseList = [];
            $seasonTeamList = [];
            $seasonPlayerList = [];
            $cardDataList = [];
            $pCidTeamList = [];
            $showPlayerList = [];
            $npcList = [];
            $npcSeasonList = [];
            foreach ($seasonTeams as $idx => $seasonTeam) {
                $rankList[$seasonTeamIds[$idx]] = $this->rankScore($seasonTeam);
                $seasonTeamGameList[$seasonTeamIds[$idx]] = $seasonTeam['win'] + $seasonTeam['lose'];
                $seasonTeamWinList[$seasonTeamIds[$idx]] = $seasonTeam['win'];
                $seasonTeamLoseList[$seasonTeamIds[$idx]] = $seasonTeam['lose'];
                $seasonTeamList[$seasonTeamIds[$idx]] = $seasonTeam;
                $seasonPlayerList[$seasonTeamIds[$idx]] = $seasonTeam['player_id'];
                $npcList[$seasonTeam['npc_id']] = $seasonTeam['npc_id'];
                $npcSeasonList[$seasonTeam['npc_id']] = $seasonTeamIds[$idx];
            }
            arsort($rankList);
            $seasonTeamRankList = [];
            $divisionRankList = [
                1 => 0,
                2 => 0,
            ];
            foreach ($rankList as $seasonTeamId => $score) {
                $divisionRankList[$seasonTeamList[$seasonTeamId]['division']]++;
                $seasonTeamRankList[$seasonTeamId] = $divisionRankList[$seasonTeamList[$seasonTeamId]['division']];
                if (empty($seasonTeamGameList[$seasonTeamId])) {
                    continue;
                }
                $pCIds = $this->redis->getSeasonDataPcidList($seasonId, $seasonTeamId, $round);
                $dataInfos = $this->redis->getSeasonDataInfoList($seasonId, $seasonTeamId, $round, $pCIds, ['games', 'show_card', 'show_player', 'ability']);
                foreach ($dataInfos as $idx => $dataInfo) {
                    $cardDataList[$pCIds[$idx]] = $dataInfo;
                    $pCidTeamList[$pCIds[$idx]] = $seasonTeamId;
                    $showPlayerList[$seasonTeamId]['show_player'] = $dataInfo['show_player'];
                }
            }

            //得分王、三分王、篮板王、助攻王、抢断王、盖帽王
            foreach (self::DATA_TYPE_FIELDS as $honorType => $field) {
                //取各自排行榜的第1名
                $cardIds = $this->redis->getSeasonDataList($seasonId, $honorType, 1);
                if($cardIds) {
                    foreach ($cardIds as $cardsIdStr) {
                        list($pCId, $seasonTeamId) = explode('|', $cardsIdStr);
                        $this->redis->setPlayerSeasonHonor($seasonPlayerList[$seasonTeamId], $seasonInfo['period'], $honorType, ['num' => 1], self::EXPIRE_TIME);
                        $showCard = json_decode($cardDataList[$pCId]['show_card'], true);
                        $showPlayer = json_decode($cardDataList[$pCId]['show_player'], true);
                        $honorParam = [
                            'player_cards_id' => $pCId,
                            'win' => $seasonTeamWinList[$pCidTeamList[$pCId]],
                            'lose' => $seasonTeamLoseList[$pCidTeamList[$pCId]],
                            'season' => $seasonInfo['period'],
                            'cards_extra' => $cardDataList[$pCId]['show_card'],
                            'season_level' => $seasonInfo['level'],
                            'card_id' => $showCard['card_id'],
                            'ability' => $showPlayer['ability'],
                        ];
                        M('User_Honor')->triggerAddHonor($seasonPlayerList[$seasonTeamId], $honorType, $honorParam, ['refer' => $seasonTeamId]);

                        $dataInfos = $this->redis->getSeasonDataInfoList($seasonId, $seasonTeamId, 0, [$pCId], [$field, 'games']);

                        $this->redis->setSeasonHonor($seasonId, $honorType, 0, [
                            'player_id' => $seasonPlayerList[$seasonTeamId],
                            'snap_player' => $cardDataList[$pCId]['show_player'],
                            'snap_card' => $cardDataList[$pCId]['show_card'],
                            'score' => !empty($dataInfos[0]['games']) ? bcdiv(($dataInfos[0][$field] ?? 0), $dataInfos[0]['games'], 2) : 0,
                            'create_time' => $nowTime,
                        ], self::HISTORY_EXPIRE_TIME);
                        $this->redis->setSeasonHonorList($seasonId, $honorType, [0], self::HISTORY_EXPIRE_TIME);

                        //得分王、篮板王成就
                        M('User_Achievement')->triggerAddAchievement($seasonPlayerList[$seasonTeamId], self::HONOR_TYPE_ACHIEVEMENTS[$honorType]);
                        //足迹-得分王、篮板王
                        M('User_Footprint')->triggerAddFootprint($seasonPlayerList[$seasonTeamId], self::HONOR_TYPE_FOOTPRINT[$honorType]);
                    }
                } else {
                    if (!isset(self::NPC_HONOR_FIELDS[$honorType])) {
                        continue;
                    }
                    //如果没有对应的玩家奖项，则取球队排名最高的机器人数据
                    foreach ($rankList as $seasonTeamId => $score) {
                        $npcAttrRankList = $this->getNPCAttrRank($seasonTeamList[$seasonTeamId]['npc_id'], self::NPC_HONOR_FIELDS[$honorType]);
                        foreach ($npcAttrRankList as $npcDetailInfo) {
                            $this->redis->setSeasonHonor($seasonId, $honorType, 0, [
                                'player_id' => 0,
                                'snap_player' => json_encode($this->showTeamInfo($seasonInfo['type'], $seasonInfo['level'], $seasonTeamList[$seasonTeamId]['team_id'], $seasonTeamList[$seasonTeamId]['npc_id'], ['season_level' => $seasonInfo['level']])),
                                'snap_card' => json_encode(M('User_Cards')->showNPCCardInfo($npcDetailInfo)),
                                'score' => 0,
                                'create_time' => $nowTime,
                            ], self::HISTORY_EXPIRE_TIME);
                            $this->redis->setSeasonHonorList($seasonId, $honorType, [0], self::HISTORY_EXPIRE_TIME);
                            break 2;
                        }
                    }
                }
            }

            $ok = false;
            $honorType = Model_User_Honor::HONOR_TYPE_REGULAR_MVP;
            //常规赛MVP
            //1、联赛排名第1
            //2、出场数超过70%
            //3、场均范特西分最高
            foreach ($rankList as $seasonTeamId => $score) {
                $sumScoreList = $this->redis->getSeasonTeamFantasyScoreList($seasonId, $seasonTeamId, $round);
                $avgScoreList = $this->sum2avg($sumScoreList, $cardDataList, $seasonTeamGameList, $pCidTeamList, $seasonTeamRankList);
                foreach ($avgScoreList as $pCId => $avgScore) {
                    $this->redis->setPlayerSeasonHonor($seasonPlayerList[$seasonTeamId], $seasonInfo['period'], $honorType, ['num' => 1], self::EXPIRE_TIME);
                    $showCard = json_decode($cardDataList[$pCId]['show_card'], true);
                    $showPlayer = json_decode($cardDataList[$pCId]['show_player'], true);

                    $honorParam = [
                        'player_cards_id' => $pCId,
                        'win' => $seasonTeamWinList[$pCidTeamList[$pCId]],
                        'lose' => $seasonTeamLoseList[$pCidTeamList[$pCId]],
                        'season' => $seasonInfo['period'],
                        'cards_extra' => $cardDataList[$pCId]['show_card'],
                        'season_level' => $seasonInfo['level'],
                        'card_id' => $showCard['card_id'],
                        'ability' => $showPlayer['ability'],
                    ];
                    M('User_Honor')->triggerAddHonor($seasonPlayerList[$seasonTeamId], $honorType, $honorParam, ['refer' => $seasonTeamId]);

                    //赛季荣誉(常规赛MVP)
                    $this->redis->setSeasonHonor($seasonId, $honorType, 0, [
                        'player_id' => $seasonPlayerList[$seasonTeamId],
                        'snap_player' => $cardDataList[$pCId]['show_player'],
                        'snap_card' => $cardDataList[$pCId]['show_card'],
                        'create_time' => $nowTime,
                    ], self::HISTORY_EXPIRE_TIME);
                    $this->redis->setSeasonHonorList($seasonId, $honorType, [0], self::HISTORY_EXPIRE_TIME);

                    //MVP成就
                    M('User_Achievement')->triggerAddAchievement($seasonPlayerList[$seasonTeamId], Model_User_Achievement::SUBTYPE_MVP);
                    //足迹-mvp
                    M('User_Footprint')->triggerAddFootprint($seasonPlayerList[$seasonTeamId], Model_User_Footprint::SUBTYPE_SEASON_MVP);
                    $ok = true;
                    break 2;
                }
            }

            //NPC补MVP
            if (!$ok) {
                foreach ($rankList as $seasonTeamId => $score) {
                    $npcAttrRankList = $this->getNPCAttrRank($seasonTeamList[$seasonTeamId]['npc_id'], self::NPC_HONOR_FIELDS[$honorType]);
                    foreach ($npcAttrRankList as $npcDetailInfo) {
                        //赛季荣誉(常规赛MVP)
                        $this->redis->setSeasonHonor($seasonId, $honorType, 0, [
                            'player_id' => 0,
                            'snap_player' => json_encode($this->showTeamInfo($seasonInfo['type'], $seasonInfo['level'], $seasonTeamList[$seasonTeamId]['team_id'], $seasonTeamList[$seasonTeamId]['npc_id'], ['season_level' => $seasonInfo['level']])),
                            'snap_card' => json_encode(M('User_Cards')->showNPCCardInfo($npcDetailInfo)),
                            'create_time' => $nowTime,
                        ], self::HISTORY_EXPIRE_TIME);
                        $this->redis->setSeasonHonorList($seasonId, $honorType, [0], self::HISTORY_EXPIRE_TIME);
                        break 2;
                    }
                }
            }

            //最佳教练
            //1、联赛排名第1
            //2、出场数超过70%
            $honorType = Model_User_Honor::HONOR_TYPE_COACH_BEST;
            foreach ($rankList as $seasonTeamId => $score) {
                if ($seasonPlayerList[$seasonTeamId]) {
                    $pCIdList = $this->redis->getCoachTimesList($seasonId, $seasonTeamId, 0, 0, true);
                    foreach ($pCIdList as $pCId => $times) {
                        if (bccomp($times / $seasonTeamGameList[$seasonTeamId], 0.7, 1) >= 0) {
                            $this->redis->setPlayerSeasonHonor($seasonPlayerList[$seasonTeamId], $seasonInfo['period'], $honorType, ['num' => 1], self::EXPIRE_TIME);
                            $showCard = $this->showCoachCardInfo($pCId);
                            $showCardStr = json_encode($showCard);
                            $showPlayer = json_decode($showPlayerList[$seasonTeamId]['show_player'], true);

                            $honorParam = [
                                'player_cards_id' => $pCId,
                                'win' => $seasonTeamWinList[$seasonTeamId],
                                'lose' => $seasonTeamLoseList[$seasonTeamId],
                                'season' => $seasonInfo['period'],
                                'cards_extra' => $showCardStr,
                                'season_level' => $seasonInfo['level'],
                                'card_id' => $showCard['card_id'],
                                'ability' => $showPlayer['ability'],
                            ];
                            M('User_Honor')->triggerAddHonor($seasonPlayerList[$seasonTeamId], $honorType, $honorParam, ['refer' => $seasonTeamId]);

                            //赛季荣誉(常规赛最佳教练)
                            $this->redis->setSeasonHonor($seasonId, $honorType, 0, [
                                'player_id' => $seasonPlayerList[$seasonTeamId],
                                'snap_player' => $showPlayerList[$seasonTeamId]['show_player'],
                                'snap_card' => $showCardStr,
                                'create_time' => $nowTime,
                            ], self::HISTORY_EXPIRE_TIME);
                            $this->redis->setSeasonHonorList($seasonId, $honorType, [0], self::HISTORY_EXPIRE_TIME);

                            //最佳教练成就
                            M('User_Achievement')->triggerAddAchievement($seasonPlayerList[$seasonTeamId], Model_User_Achievement::SUBTYPE_COACH_BEST);

                            //最佳教练次数
                            Redis('CoachCards')->incrCareer($pCId, ['best' => 1]);

                            //足迹-最佳教练
                            M('User_Footprint')->triggerAddFootprint($seasonPlayerList[$seasonTeamId], Model_User_Footprint::SUBTYPE_SEASON_COACH_BEST);
                            break 2;
                        }
                    }
                }
                break;
            }

            //最佳阵容
            //1、常规赛出场超过70%
            //2、场均范特西分最高的15名球员
            //3、每支球队最多3人入选
            //4、1-5一阵 6-10二阵容 11-15三阵容
            //5、常规赛东西部前八（不考虑附加赛）2023/8/3 15:20:30

            //最佳防守阵容
            //1、常规赛出场超过70%
            //2、场均防守范特西分最高的10名球员
            //3、每支球队最多2人入选
            //4、1-5一阵 6-10二阵容
            //5、常规赛东西部前八（不考虑附加赛）

            //最佳防守球员(DPOY)
            //1、常规赛出场超过70%
            //2、场均防守范特西最高的球员
            //3、常规赛东西部前八（不考虑附加赛）
            $dPoy = 0;
            $limit = 5;
            foreach ([
                         Model_User_Honor::HONOR_TYPE_ALL_TEAM1 => [Model_User_Honor::HONOR_TYPE_ALL_TEAM1, Model_User_Honor::HONOR_TYPE_ALL_TEAM2, Model_User_Honor::HONOR_TYPE_ALL_TEAM3],
                         Model_User_Honor::HONOR_TYPE_ALL_DEFENSIVE_TEAM1 => [Model_User_Honor::HONOR_TYPE_ALL_DEFENSIVE_TEAM1, Model_User_Honor::HONOR_TYPE_ALL_DEFENSIVE_TEAM2]
                     ] as $honorType => $subTypes) {
                $seasonTeamCountList = $allTeamPCIds = $npcCards = [];
                $sumScoreList = $this->redis->getSeasonFantasyScoreList($seasonId, $honorType);
                $avgScoreList = $this->sum2avg($sumScoreList, $cardDataList, $seasonTeamGameList, $pCidTeamList, $seasonTeamRankList);
                $npcAttrRankList[$honorType] = $this->getAllNPCAttrRank($npcList, self::NPC_HONOR_FIELDS[$honorType]);
                foreach ($avgScoreList as $pCId => $avgScore) {
                    $seasonTeamId = $pCidTeamList[$pCId];
                    //非常规赛东西部前8
                    if($seasonTeamRankList[$seasonTeamId] > 8) {
                        continue;
                    }

                    if (empty($seasonTeamCountList[$seasonTeamId])) {
                        $seasonTeamCountList[$seasonTeamId] = [];
                    }
                    if (count($seasonTeamCountList[$seasonTeamId]) < count($subTypes)) {
                        $seasonTeamCountList[$seasonTeamId][$pCId] = $pCId;
                        $allTeamPCIds[] = $pCId;
                    }

                    if (count($allTeamPCIds) >= (count($subTypes) * $limit)) {
                        break;
                    }
                }

                $needNpcNum = count($subTypes) * $limit - count($allTeamPCIds);
                if ($needNpcNum > 0) {
                    $honorNpcAttrRankList = array_slice($npcAttrRankList[$honorType], 0, $needNpcNum);
                    foreach ($honorNpcAttrRankList as $npcDetailInfo) {
                        $seasonTeamId = $npcSeasonList[$npcDetailInfo['npc_id']];
                        $memberId = $seasonTeamId.'|'.$npcDetailInfo['card_id'];
                        $npcCards[$memberId] = $npcDetailInfo;
                        $allTeamPCIds[] = $memberId;
                        $pCidTeamList[$memberId] = $seasonTeamId;
                        $showCard = M('User_Cards')->showNPCCardInfo($npcDetailInfo);
                        $showPlayer = $this->showTeamInfo($seasonInfo['type'], $seasonInfo['level'], $seasonTeamList[$seasonTeamId]['team_id'], $seasonTeamList[$seasonTeamId]['npc_id'], ['season_level' => $seasonInfo['level']]);
                        $cardDataList[$memberId]['show_card'] = json_encode($showCard);
                        $cardDataList[$memberId]['show_player'] = json_encode($showPlayer);
                    }
                }

                foreach ($subTypes as $idx => $type) {
                    $teamPCIds = array_slice($allTeamPCIds, $idx * 5, 5);
                    $playerPCIds = [];
                    $teamPos = 0;   //同组位置(0-4)
                    $teamPoss = [];
                    foreach ($teamPCIds as $teamPCId) {
                        $showCard = json_decode($cardDataList[$teamPCId]['show_card'], true);
                        $showPlayer = json_decode($cardDataList[$teamPCId]['show_player'], true);
                        if (isset($npcCards[$teamPCId])) {
                            $honorParam = [];
                        } else {
                            $honorParam = [
                                'player_cards_id' => $teamPCId,
                                'win' => $seasonTeamWinList[$pCidTeamList[$teamPCId]],
                                'lose' => $seasonTeamLoseList[$pCidTeamList[$teamPCId]],
                                'season' => $seasonInfo['period'],
                                'cards_extra' => $cardDataList[$teamPCId]['show_card'],
                                'season_level' => $seasonInfo['level'],
                                'card_id' => $showCard['card_id'],
                                'ability' => $showPlayer['ability'],
                            ];

                            //最佳阵容、最佳防守阵容成就
                            M('User_Achievement')->triggerAddAchievement($seasonPlayerList[$pCidTeamList[$teamPCId]], self::HONOR_TYPE_ACHIEVEMENTS[$honorType]);
                            //足迹-最佳阵容、最佳防守阵容
                            M('User_Footprint')->triggerAddFootprint($seasonPlayerList[$pCidTeamList[$teamPCId]], self::HONOR_TYPE_FOOTPRINT[$honorType]);
                        }
                        if ($honorType == Model_User_Honor::HONOR_TYPE_ALL_DEFENSIVE_TEAM1 && empty($dPoy)) {
                            //最佳防守球员
                            $dHonorType = Model_User_Honor::HONOR_TYPE_DPOY;
                            $dPoy = $teamPCId;
                            if ($honorParam) {
                                $this->redis->setPlayerSeasonHonor($seasonPlayerList[$pCidTeamList[$dPoy]], $seasonInfo['period'], $dHonorType, ['num' => 1], self::EXPIRE_TIME);
                                M('User_Honor')->triggerAddHonor($seasonPlayerList[$pCidTeamList[$dPoy]], $dHonorType, $honorParam, ['refer' => $pCidTeamList[$dPoy]]);
                            }
                            //赛季荣誉(最佳防守球员)
                            $this->redis->setSeasonHonor($seasonId, $dHonorType, 0, [
                                'player_id' => $seasonPlayerList[$pCidTeamList[$dPoy]],
                                'snap_player' => $cardDataList[$dPoy]['show_player'],
                                'snap_card' => $cardDataList[$dPoy]['show_card'],
                                'create_time' => $nowTime,
                            ], self::HISTORY_EXPIRE_TIME);
                            $this->redis->setSeasonHonorList($seasonId, $dHonorType, [0], self::HISTORY_EXPIRE_TIME);
                        }

                        if ($honorParam) {
                            $playerPCIds[$seasonPlayerList[$pCidTeamList[$teamPCId]]][$teamPCId] = $teamPCId;
                            //最佳阵容|最佳防守阵容
                            M('User_Honor')->triggerAddHonor($seasonPlayerList[$pCidTeamList[$teamPCId]], $type, $honorParam, ['refer' => $pCidTeamList[$teamPCId]]);
                        }

                        //赛季荣誉(最佳阵容|最佳防守阵容)
                        $this->redis->setSeasonHonor($seasonId, $type, $teamPos, [
                            'player_id' => $seasonPlayerList[$pCidTeamList[$teamPCId]],
                            'snap_player' => $cardDataList[$teamPCId]['show_player'],
                            'snap_card' => $cardDataList[$teamPCId]['show_card'],
                            'create_time' => $nowTime,
                        ], self::HISTORY_EXPIRE_TIME);

                        $teamPoss[] = $teamPos;
                        ++$teamPos;
                    }

                    //赛季荣誉(最佳阵容|最佳防守阵容)
                    $this->redis->setSeasonHonorList($seasonId, $type, $teamPoss, self::HISTORY_EXPIRE_TIME);

                    foreach ($playerPCIds as $playerId => $PCIds) {
                        $this->redis->setPlayerSeasonHonor($playerId, $seasonInfo['period'], $type, ['num' => count($PCIds)], self::EXPIRE_TIME);
                    }
                }
            }
        }

        if ($stage == self::SUB_STAGE_TYPE_3) {
            if (in_array($round, array(3, 4))) {
                //东|西决MVP
                //1、获胜方球员
                //2、出场数队内最高
                //3、范特西分最高(场均和总数无区别，逻辑用了总数)
                $seasonTeamId = $winInfo['season_team_id'];
                $playerId = $winInfo['player_id'];
                $losePlayerId = $winInfo['lost_player_id'] ?? 0;
                $seasonTeam = $this->redis->getSeasonTeamInfo($seasonTeamId, ['division', 'win', 'lose', 'npc_id', 'team_id', 'level']);
                if ($round == 3) {
                    if ($seasonTeam['division'] == 1) {
                        $honorType = Model_User_Honor::HONOR_TYPE_EAST_MVP;
                        $achievementChampionType = Model_User_Achievement::SUBTYPE_CHAMPION_EAST;
                        $achievementMvpType = Model_User_Achievement::SUBTYPE_EAST_MVP;
                    } else {
                        $honorType = Model_User_Honor::HONOR_TYPE_WEST_MVP;
                        $achievementChampionType = Model_User_Achievement::SUBTYPE_CHAMPION_WEST;
                        $achievementMvpType = Model_User_Achievement::SUBTYPE_WEST_MVP;
                    }
                    $playerHonorType = Model_User_Honor::HONOR_TYPE_CHAMPION_AREA;
                    $footprintChampionType = Model_User_Footprint::SUBTYPE_CHAMPION_AREA;
                    $footprintMvpType = Model_User_Footprint::SUBTYPE_SEASON_AREA_MVP;
                } else {
                    $honorType = Model_User_Honor::HONOR_TYPE_FMVP;
                    $playerHonorType = Model_User_Honor::HONOR_TYPE_CHAMPION;
                    $achievementChampionType = Model_User_Achievement::SUBTYPE_CHAMPION;
                    $achievementMvpType = Model_User_Achievement::SUBTYPE_FMVP;

                    $footprintMvpType = Model_User_Footprint::SUBTYPE_SEASON_FMVP;
                    $footprintChampionType = Model_User_Footprint::SUBTYPE_SEASON_CHAMPION;
                }

                $cardDataList = $sumScoreList = [];
                if($playerId) {
                    $pCIds = $this->redis->getSeasonDataPcidList($seasonId, $seasonTeamId, $round);
                    $dataInfos = $this->redis->getSeasonDataInfoList($seasonId, $seasonTeamId, $round, $pCIds, ['show_card', 'show_player']);
                    foreach ($dataInfos as $idx => $dataInfo) {
                        $cardDataList[$pCIds[$idx]] = $dataInfo;
                    }
                    $sumScoreList = $this->redis->getSeasonTeamFantasyScoreList($seasonId, $seasonTeamId, $round);
                } else {
                    //NPC填充
                    $npcAttrRankList = $this->getNPCAttrRank($seasonTeam['npc_id'], self::NPC_HONOR_FIELDS[$honorType]);
                    foreach ($npcAttrRankList as $npcDetailInfo) {
                        $sumScoreList[$npcDetailInfo['card_id']] = 0;
                        $cardDataList[$npcDetailInfo['card_id']] = [
                            'show_card' => json_encode(M('User_Cards')->showNPCCardInfo($npcDetailInfo)),
                            'show_player' => json_encode($this->showTeamInfo($seasonInfo['type'], $seasonInfo['level'], $seasonTeam['team_id'], $seasonTeam['npc_id'], ['season_level' => $seasonInfo['level']])),
                        ];
                    }
                }


                $count = 0;
                $teamPoss = [];
                $fMvp = false;
                $bestCoach = false;
                $showPlayer = [];
                foreach ($sumScoreList as $pCId => $sumScore) {
                    $showCard = json_decode($cardDataList[$pCId]['show_card'], true);
                    $showPlayer = json_decode($cardDataList[$pCId]['show_player'], true);

                    $honorParam = [
                        'player_cards_id' => $pCId,
                        'win' => $seasonTeam['win'],
                        'lose' => $seasonTeam['lose'],
                        'season' => $seasonInfo['period'],
                        'cards_extra' => $cardDataList[$pCId]['show_card'],
                        'season_level' => $seasonInfo['level'],
                        'card_id' => $showCard['card_id'],
                        'ability' => $showPlayer['ability'],
                    ];

                    if (!$fMvp) {
                        //球员MVP(东|西|总决)
                        if ($playerId) {
                            M('User_Honor')->triggerAddHonor($playerId, $honorType, $honorParam, ['refer' => $seasonTeamId]);
                        }

                        //赛季荣誉(球员MVP(东|西|总决))
                        $this->redis->setSeasonHonor($seasonId, $honorType, 0, [
                            'player_id' => $playerId,
                            'snap_player' => $cardDataList[$pCId]['show_player'],
                            'snap_card' => $cardDataList[$pCId]['show_card'],
                            'create_time' => $nowTime,
                        ], self::HISTORY_EXPIRE_TIME);
                        //赛季荣誉(球员MVP(东|西|总决))
                        $this->redis->setSeasonHonorList($seasonId, $honorType, [0], self::HISTORY_EXPIRE_TIME);

                        $fMvp = true;
                    }
                    if ($round == 3) {
                        break;
                    }

                    //总冠军戒指只给卡牌
                    if ($playerId) {
                        M('User_Honor')->triggerAddHonor($playerId, Model_User_Honor::HONOR_TYPE_CHAMPION_RING, $honorParam + ['team_id' => $showPlayer['team_id']], ['refer' => $seasonTeamId]);

                        if (!$bestCoach) {
                            //冠军教练组戒指
                            $pCIdList = $this->redis->getCoachTimesList($seasonId, $seasonTeamId, 1, 4);
                            foreach ($pCIdList as $cCId) {
                                $showCard = $this->showCoachCardInfo($cCId);
                                $showCardStr = json_encode($showCard);
                                M('User_Honor')->triggerAddHonor($playerId, Model_User_Honor::HONOR_TYPE_COACH_RING, [
                                    'player_cards_id' => $cCId,
                                    'win' => $seasonTeam['win'],
                                    'lose' => $seasonTeam['lose'],
                                    'season' => $seasonInfo['period'],
                                    'cards_extra' => $showCardStr,
                                    'season_level' => $seasonInfo['level'],
                                    'card_id' => $showCard['card_id'],
                                    'ability' => $showPlayer['ability'],
                                    'team_id' => $showPlayer['team_id']
                                ], ['refer' => $seasonTeamId]);
                            }
                            $bestCoach = true;
                        }
                    }

                    //赛季荣誉(总冠军戒指)
                    $this->redis->setSeasonHonor($seasonId, Model_User_Honor::HONOR_TYPE_CHAMPION_RING, $count, [
                        'player_id' => $playerId,
                        'snap_player' => $cardDataList[$pCId]['show_player'],
                        'snap_card' => $cardDataList[$pCId]['show_card'],
                        'create_time' => $nowTime,
                    ], self::HISTORY_EXPIRE_TIME);
                    $teamPoss[] = $count;

                    //球员颁发总冠军戒指(给范特西分最高的15名球员)
                    ++$count;
                    if ($count >= 15) {
                        break;
                    }
                }

                //赛季荣誉(总冠军戒指)
                if ($teamPoss) {
                    $this->redis->setSeasonHonorList($seasonId, Model_User_Honor::HONOR_TYPE_CHAMPION_RING, $teamPoss, self::HISTORY_EXPIRE_TIME);
                }

                if ($playerId) {
                    if (empty($showPlayer)) {
                        $showPlayer = $this->showPlayerInfo($playerId);
                    }

                    $this->redis->setPlayerSeasonHonor($playerId, $seasonInfo['period'], $honorType, ['num' => 1], self::EXPIRE_TIME);
                    $this->redis->setPlayerSeasonHonor($playerId, $seasonInfo['period'], $playerHonorType, ['num' => 1], self::EXPIRE_TIME);

                    //冠军奖杯只给玩家
                    M('User_Honor')->triggerAddHonor($playerId, $playerHonorType, [
                        'win' => $seasonTeam['win'],
                        'lose' => $seasonTeam['lose'],
                        'season' => $seasonInfo['period'],
                        'season_level' => $seasonInfo['level'],
                        'ability' => $showPlayer['ability'],
                    ], ['refer' => $seasonTeamId]);

                    M('User_Achievement')->triggerAddAchievement($playerId, $achievementChampionType);
                    if (!empty($footprintChampionType)){
                        M('User_Footprint')->triggerAddFootprint($playerId, $footprintChampionType);
                    }

                    if ($fMvp) {
                        M('User_Achievement')->triggerAddAchievement($playerId, $achievementMvpType);
                        M('User_Footprint')->triggerAddFootprint($playerId, $footprintMvpType);
                    }
                }

                //总冠军主要成员(范特西分最高的5人)
                if($round == 4) {
                    $showCardList = [];
                    foreach ($sumScoreList as $pCId => $sumScore) {
                        $showCardList[] = json_decode($cardDataList[$pCId]['show_card'], true);
                        if(count($showCardList) >= 5) {
                            break;
                        }
                    }
                    $this->redis->setSeasonInfo($seasonId, ['champion' => json_encode([
                        'season_team_id' => $seasonTeamId,
                        'snap_player' => $showPlayer,
                        'snap_cards' => $showCardList,
                    ])]);

                    //记录成就点数(总冠军)
                    if ($playerId) {
                        $player = Redis('Player')->getPlayerById($playerId, ['team_id']);
                        M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_CHAMPION_CONSECUTIVE, 0, 0, ['is_success' => 1]);
                        M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_CHAMPION_CONSECUTIVE_TEAM, 0, 0, ['is_success' => 1, 'appoint_id' => $player['team_id']]);
                        M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_CHAMPION_RING, 0, 0, ['appoint_id' => $player['team_id']]);
                    }

                    if ($losePlayerId) {
                        $player = Redis('Player')->getPlayerById($losePlayerId, ['team_id']);
                        M('User_Achievement')->triggerAddAchievement($losePlayerId, Model_User_Achievement::SUBTYPE_CHAMPION_CONSECUTIVE, 0, 0, ['is_success' => 0]);
                        M('User_Achievement')->triggerAddAchievement($losePlayerId, Model_User_Achievement::SUBTYPE_CHAMPION_CONSECUTIVE_TEAM, 0, 0, ['is_success' => 1, 'appoint_id' => $player['team_id']]);
                    }

                    if ($playerId) {
                        if (empty($showPlayer)) {
                            $showPlayer = $this->showPlayerInfo($playerId);
                        }
                    } else {
                        $showPlayer = $this->showTeamInfo($seasonInfo['type'], $seasonInfo['level'], $seasonTeam['team_id'], $seasonTeam['npc_id'], ['season_level' => $seasonInfo['level']]);
                    }
                    $this->redis->setSeasonHonor($seasonId, $playerHonorType, 0, [
                        'player_id' => $playerId,
                        'snap_player' => json_encode($showPlayer),
                        'score' => 0,
                        'create_time' => $nowTime,
                    ], self::HISTORY_EXPIRE_TIME);
                    $this->redis->setSeasonHonorList($seasonId, $playerHonorType, [0], self::HISTORY_EXPIRE_TIME);
                }
            }
        }
        Redis()->commitMulti();
    }

    /**
     * 教练数据统计(主教练)
     * @param $period
     * @param $stage
     * @param $matchInfo
     * @param $bigMatchInfo
     * @param $playerExpireTimeList
     * @param $fightInfo
     * @return void|bool
     */
    public function queueMatchStatisticsCoach($period, $stage, $matchInfo, $bigMatchInfo, $playerExpireTimeList, $fightInfo = []) {
        $careerStageList = [
            Model_User_Season::SUB_STAGE_TYPE_1 => 1,
            Model_User_Season::SUB_STAGE_TYPE_101 => 2,
            Model_User_Season::SUB_STAGE_TYPE_102 => 2,
            Model_User_Season::SUB_STAGE_TYPE_3 => 3,
            Model_User_Season::SUB_STAGE_TYPE_2 => 4,
        ];
        if (empty($careerStageList[$stage])){
            return false;
        }
        $careerStage = $careerStageList[$stage];

        if ($matchInfo['is_fight'] && $fightInfo) {
            //比赛数据统计
            foreach (['host' => $matchInfo['is_host_win'], 'guest' => !$matchInfo['is_host_win']] as $teamStr => $isWin) {
                $playerId = $matchInfo[$teamStr . '_player_id'];
                if (empty($playerId)) {
                    continue;
                }
                if (!empty($fightInfo[$teamStr]['coach'])) {
                    //主教练卡牌生涯统计
                    $update = $setUpdate = [];
                    if ($isWin) {
                        $update['win'] = 1;
                        $update['win' . $careerStage] = 1;
                    } else {
                        $update['lose'] = 1;
                        $update['lose' . $careerStage] = 1;
                    }

                    $pCid = $fightInfo[$teamStr]['coach']['pcid'];

                    //出场赛季(1个赛季只算1场)
                    $cardCareer = Redis('CoachCards')->getCareer($pCid, ['season_period', 'champion_period', 'mid_champion_period', 'playin_period', 'playoff_period', 'final_period']);
                    if (!$cardCareer['season_period'] || $cardCareer['season_period'] != $period) {
                        $update['season'] = 1;
                    }
                    $setUpdate['season_period'] = $period;
                    $setUpdate['player_id'] = $playerId;

                    //进入附加赛次数
                    if ($matchInfo['subtype'] == Model_User_Season::SUB_STAGE_TYPE_2 && (!$cardCareer['playin_period'] || $cardCareer['playin_period'] != $period)) {
                        $update['playin'] = 1;
                        $setUpdate['playin_period'] = $period;
                    }

                    //进入季后赛次数
                    if ($matchInfo['subtype'] == Model_User_Season::SUB_STAGE_TYPE_3 && (!$cardCareer['playoff_period'] || $cardCareer['playoff_period'] != $period)) {
                        $update['playoff'] = 1;
                        $setUpdate['playoff_period'] = $period;
                    }

                    //进入总决赛
                    if ($matchInfo['subtype'] == Model_User_Season::SUB_STAGE_TYPE_3 && $matchInfo['round'] == 4) {
                        if (!$cardCareer['final_period'] || $cardCareer['final_period'] != $period) {
                            $update['final'] = 1;
                            $setUpdate['final_period'] = $period;
                        }
                    }

                    //冠军
                    if (!empty($bigMatchInfo) && $matchInfo['subtype'] == Model_User_Season::SUB_STAGE_TYPE_3 && $matchInfo['round'] == 4) {
                        if ($isWin && ($bigMatchInfo['host_score'] >= 4 || $bigMatchInfo['guest_score'] >= 4)) {
                            if (!$cardCareer['champion_period'] || $cardCareer['champion_period'] != $period) {
                                $update['champion'] = 1;
                                $setUpdate['champion_period'] = $period;
                            }
                        }
                    }

                    //季中赛冠军
                    if ($matchInfo['subtype'] == Model_User_Season::SUB_STAGE_TYPE_102 && $matchInfo['round'] == 4 && $isWin) {
                        if (!$cardCareer['mid_champion_period'] || $cardCareer['mid_champion_period'] != $period) {
                            $update['mid_champion'] = 1;
                            $setUpdate['mid_champion_period'] = $period;
                        }
                    }

                    Redis('CoachCards')->incrCareer($pCid, $update, $playerExpireTimeList[$playerId]);
                    Redis('CoachCards')->setCareer($pCid, $setUpdate, $playerExpireTimeList[$playerId]);

                    //教练组
                    foreach ($fightInfo[$teamStr]['coach_list'] as $coach) {
                        $this->redis->addCoachTimes($matchInfo['season_id'], $matchInfo[$teamStr.'_id'], 1, $coach['pcid'], 1, self::EXPIRE_TIME);
                    }
                }
            }
            Redis()->commitMulti();
        }
    }
}