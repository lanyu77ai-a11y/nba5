<?php
/**
 * 赛季联动
 */
class Model_User_SeasonLink extends Model_User_Base{
    /**
     * 热度转人气比率 当前1:1
     */
    const HEAT2POPULAR = 1;

    /**
     * 3天过期时间[送礼只能今天、昨天的比赛]
     */
    const EXPIRE_TIME = 3 * 86400;

    /**
     * 跨服比赛类型
     */
    const CROSS_MATCH_TYPES = [
        Model_User_Fight::FIGHT_TYPE_CENTER_NATION => 1,
        Model_User_Fight::FIGHT_TYPE_ACTIVITY_ALL_STAR => 1,
        Model_User_Fight::FIGHT_TYPE_ACTIVITY_CHRISTMAS => 1,
    ];

    /** @var Model_Redis_SeasonLink $redis */
    private $redis;
    /** @var Model_User_Season $seasonModel  */
    private $seasonModel;
    public function __construct() {
        parent::__construct();
        /** @var Model_Redis_SeasonLink $redis */
        $this->redis = Redis('SeasonLink');
        $this->seasonModel = M('User_Season');
    }

    /**
     * 进入比赛直播
     * @param $matchType
     * @param $matchId
     * @return array
     * @throws Exception
     */
    public function chat($matchType, $matchId) {
        $match['start_time'] = 0;
        if ($matchType == Model_User_Fight::FIGHT_TYPE_SEASON) {
            $match = Redis('Match')->getMatchInfo($matchId, ['start_time']);
            if (!$match['start_time']) {
                E(Constant_Status::PARAM_ERROR);//非法比赛
            }
        }

        $nowTime = tt_time();
        $myHeat = $this->redis->getMatchPlayerHeat($matchType, $matchId, $this->uid);
        $linkMatchInfo = $this->redis->getMatchInfo($matchType, $matchId, ['heat']);
        $signData = M('User_Player')->getSocketSign([$this->uid, $matchId, $match['start_time'], $linkMatchInfo['heat'], $nowTime]);
        return [
            'heat'          => (int)$linkMatchInfo['heat'],
            'my_heat'       => (int)$myHeat,
            'start_time'    => $match['start_time'],
        ] + $signData;
    }

    /**
     * 比赛直播聊天
     * @param $matchType
     * @param $matchId
     * @param $messageType
     * @param $message
     * @param $isBag
     * @return array
     * @throws Exception
     */
    public function speak($matchType, $matchId, $messageType, $message, $isBag = 0) {
        $this->addLock();

        $nowTime = tt_time();
        $match['start_time'] = 0;
        if ($matchType == Model_User_Fight::FIGHT_TYPE_SEASON) {
            $match = Redis('Match')->getMatchInfo($matchId, ['start_time', 'subtype']);
            if (!$match['start_time']) {
                E(Constant_Status::PARAM_ERROR);//非法比赛
            }

            if ($messageType == Constant_Param::CHAT_MESSAGE_TYPE_GIFT) {
                if ($match['subtype'] == Model_User_Season::SUB_STAGE_TYPE_4) {
                    E(Constant_Status::SEASON_CANNOT_SEND_GIFT);//全明星不支持送礼物
                }

                $todayZero = tt_today_zero();
                $tomZero = $todayZero + 86400;
                $yesZero = $todayZero - 86400;
                if ($match['start_time'] < $yesZero || $match['start_time'] > $tomZero) {
                    E(Constant_Status::SEASON_CANNOT_GIFT);
                }
            }
        } else if ($matchType == Model_User_Fight::FIGHT_TYPE_ACTIVITY_CHRISTMAS) {
            $match = Redis('ActivityChristmas')->getMatchInfo($matchId, ['start_time']);
            if (!$match['start_time']) {
                E(Constant_Status::PARAM_ERROR);//非法比赛
            }

            if ($messageType == Constant_Param::CHAT_MESSAGE_TYPE_GIFT) {
                $endTime = strtotime(date('Ymd', $match['start_time'] + 86400));
                if ($nowTime >= $endTime) {
                    E(Constant_Status::SEASON_GIFT_FINISHED);//比赛已结束,不能执行该操作
                }
            }
        }

        $exchangeResult = [];

        if (in_array($messageType, [Constant_Param::CHAT_MESSAGE_TYPE_TEXT, Constant_Param::CHAT_MESSAGE_TYPE_EMOJI])) {
            if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_MATCH_CHAT)) {
                E(Constant_Status::FUNCTION_CLOSED);
            }

            /** @var Model_User_Chat $chatMdl */
            $chatMdl = M('User_Chat');
            $chatMdl->checkSaveSpeak($message, $messageType, $nowTime);
        }

        //获取发言玩家基础信息
        $showPlayerInfo = $this->seasonModel->showPlayerInfo($this->uid);
        $showPlayerInfoStr = json_encode($showPlayerInfo);
        $addHeat = 0;
        if ($messageType == Constant_Param::CHAT_MESSAGE_TYPE_GIFT) {
            //message = 礼物id(isBag == 1则是道具id)
            list($giftOrItemId, $index) = explode(':', $message);
            $giftOrItemId = (int)$giftOrItemId;
            if (!tt_is_int($giftOrItemId)) {
                E(Constant_Status::PARAM_ERROR);
            }

            $exchange = [];
            //背包使用礼物
            if ($isBag) {
                tt_cost_to_exchange([[Constant_Param::AWARD_TYPE_ITEM, $giftOrItemId, 1]], $exchange);
                $staticItem = Static_Data::getItemInfo($giftOrItemId);
                if ($staticItem['type'] != Constant_Param::ITEM_TYPE_GIFT) {
                    E(Constant_Status::PARAM_ERROR);
                }
                if (!$staticItem['args']) {
                    E(Constant_Status::CONFIG_ERROR);
                }
                $staticGift = Static_Data::getGiftInfo($staticItem['args']);
                if (!$staticGift) {
                    E(Constant_Status::CONFIG_ERROR);
                }
                $message = implode(':', [$staticItem['args'], $index]);
            } else {
                $staticGift = Static_Data::getGiftInfo($giftOrItemId);
                if (empty($staticGift) || empty($staticGift['state']) || !empty($staticGift['is_hide'])) {
                    E(Constant_Status::PARAM_ERROR);
                }

                if ($staticGift['type'] == Constant_Param::GIFT_TYPE_VIP && $staticGift['vip'] > 0) {
                    $playerInfo = Redis("Player")->getPlayerById($this->uid, ['vip']);
                    if ($playerInfo['vip'] < $staticGift['vip']) {
                        //vip等级不够
                        E(Constant_Status::PARAM_ERROR);
                    }
                }

                tt_cost_to_exchange([[$staticGift['cost_type'], 0, $staticGift['cost_num']]], $exchange);
                //记录送礼物日志
                M('Common_Tracer')->trace(Model_Common_Tracer::GIFT, $this->uid, 1, $giftOrItemId, array($matchId, $isBag));
            }

            //增加热度
            if ($staticGift['heat']) {
                $flower = $this->heat2Flower($staticGift['heat']);
                if (isset(self::CROSS_MATCH_TYPES[$matchType])) {
                    $oldHeat = $this->redis->getCrossMatchPlayerHeat($matchType, $matchId, $this->serverId, $this->uid);
                    $this->redis->addCrossMatchPlayerHeat($matchType, $matchId, $this->serverId, $this->uid, $oldHeat + $staticGift['heat'] + tt_rank_decimal($nowTime), self::EXPIRE_TIME);
                    $this->redis->setCrossMatchPlayerList($matchType, $matchId, $this->serverId, $this->uid, $showPlayerInfoStr, self::EXPIRE_TIME);
                } else {
                    $this->addHeat($matchType, $matchId, $staticGift['heat'], $nowTime);
                    $oldHeat = $this->redis->getMatchPlayerHeat($matchType, $matchId, $this->uid);
                    $this->redis->addMatchPlayerHeat($matchType, $matchId, $this->uid, $oldHeat + $staticGift['heat'] + tt_rank_decimal($nowTime), self::EXPIRE_TIME);
                }

                tt_reward_to_exchange([[Constant_Param::RESOURCE_TYPE_FLOWER, 0, $flower]], $exchange);
                $addHeat = $staticGift['heat'];
            }

            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        $data = array(
            'match_type'        => $matchType,
            'match_id'          => $matchId,
            'start_time'        => $match['start_time'],
            'message_type'      => $messageType,
            'message'           => $message,
            'heat'              => $addHeat,
            'time'              => $nowTime,
            'player_info'       => $showPlayerInfoStr,
            'exchange'          => $exchangeResult,
        );
        $signData = M('User_Player')->getSocketSign([$this->uid, $matchId, $match['start_time'], $messageType, $message, $addHeat, $nowTime]);
        return array_merge($data, $signData);
    }

    /**
     * 每场比赛送礼列表(观看记录)
     * @param $matchType
     * @param $matchId
     * @return array[]
     */
    public function giftList($matchType, $matchId) {
        $list = [];
        if (isset(self::CROSS_MATCH_TYPES[$matchType])) {
            $rankList = $this->redis->getCrossMatchHeatPlayerList($matchType, $matchId, 0, 100 - 1);
            if ($rankList) {
                $serverPlayerIds = array_keys($rankList);
                $showPlayerList = $this->redis->getCrossMatchPlayerList($matchType, $matchId, $serverPlayerIds);
                foreach ($rankList as $serverPlayerId => $score) {
                    $list[] = [
                        'player_info' => json_decode($showPlayerList[$serverPlayerId], true),
                        'heat' => (int)$score,
                    ];
                }
            }
        } else {
            $rankList = $this->redis->getMatchHeatPlayerList($matchType, $matchId, 0, 100 - 1);
            if ($rankList) {
                $playerIds = array_keys($rankList);
                $showPlayers = M('User_Season')->showPlayerInfoList($playerIds);
                foreach ($playerIds as $k => $playerId) {
                    $list[] = [
                        'player_info' => $showPlayers[$k],
                        'heat' => (int)$rankList[$playerId],
                    ];
                }
            }
        }
        return ['list' => $list];
    }

    /**
     * 发送排行榜奖励(每日|小时)
     */
    public function cronHeatRankReward() {
        $nowTime = tt_time();
        $date = date('Ymd', $nowTime - 86400);
        //每小时往前找3个小时(兼容停服更新)
        $this->heatRankReward(1, $date);
        for ($i = 1; $i <= 6; $i++) {
            $dateHour = date('YmdH', $nowTime - 3600 * $i);
            $this->heatRankReward(2, $dateHour);
        }
    }

    /**
     * 赛季直播推荐赛事
     * @throws Exception
     */
    public function cronCreateRecommend() {
        $date = date('Ymd');
        $dateN = date('N');
        if ($dateN >= 7) {
            return false;
        }
        $serverList = Static_Data::getOpenServerList();

        $levelList = Static_Data::getSeasonLevelList();
        arsort($levelList);

        $period = tt_monday_date_format();
        $totalNeed = 10;

        $serverLevelMatchList = $serverTotalMatchList = [];

        foreach ($serverList as $serverInfo) {
            $lockKey = tt_create_rkey(['LOCK:season_link:date_heat_rank_recommend', $serverInfo['id'], $date]);
            if (!$this->addLock($lockKey, self::EXPIRE_TIME, false)) {
                continue;
            }

            foreach ($levelList as $level) {
                $rankPlayerList = Redis('Rank')->getRankShowDataCollectionList($serverInfo['id'], Model_User_Rank::TYPE_LEVEL_ABILITY, $level, 99);
                $totalPlayerIds = array_keys($rankPlayerList);

                for ($i = 0; $i < ceil(count($rankPlayerList) / $totalNeed); $i++) {
                    $playerIds = array_slice($totalPlayerIds, $i * $totalNeed, $totalNeed);
                    $tmpSeasonTeamList = Dao('Game_SeasonTeam')->query('period = ? and player_id in ('.implode(',', $playerIds).')', [$period], ['id', 'team_id', 'season_id', 'player_id']);
                    $seasonTeamList = [];
                    foreach ($tmpSeasonTeamList as $seasonTeam) {
                        $seasonTeamList[$seasonTeam['player_id']] = $seasonTeam;
                    }
                    foreach ($playerIds as $playerId) {
                        if (!isset($seasonTeamList[$playerId])) {
                            continue;
                        }
                        $seasonTeam = $seasonTeamList[$playerId];
//                        $staticMatchList = Static_Data::getTeamMatchList($seasonTeam['team_id']);
                        $staticMatchList = Redis('Season')->getStaticTeamMatchList($seasonTeam['season_id'], $seasonTeam['team_id']);
                        foreach ($staticMatchList as $staticMatchId => $staticMatch) {
                            if ($staticMatch['start_week'] == $dateN) {
                                $seasonMatchList = Redis('Season')->getMatchList($seasonTeam['season_id'], [$staticMatchId]);
                                $matchId = $seasonMatchList[$staticMatchId];
                                $matchInfo = Redis('Match')->getMatchInfo($matchId, ['host_id', 'guest_id']);
                                if ($matchInfo['host_id'] && $matchInfo['guest_id']) {
                                    $matchSeasonTeamIds = [$matchInfo['host_id'], $matchInfo['guest_id']];
                                    $matchSeasonTeams = Redis('Season')->getSeasonTeamInfoList($matchSeasonTeamIds, ['player_id']);
                                    $ok = true;
                                    foreach ($matchSeasonTeams as $matchSeasonTeam) {
                                        if (empty($matchSeasonTeam['player_id'])) {
                                            $ok = false;
                                            break;
                                        }
                                    }
                                    if ($ok) {
                                        $serverLevelMatchList[$serverInfo['id']][$level][$matchId] = $matchId;
                                        $serverTotalMatchList[$serverInfo['id']][$matchId] = $matchId;
                                        if (count($serverLevelMatchList[$serverInfo['id']][$level]) >= $totalNeed) {
                                            break 3;
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }

        $this->dateRecommendMatch($serverTotalMatchList, $serverLevelMatchList, $date);
        $this->redis->commitMulti();
        return true;
    }

    /**
     * 周日推荐赛事
     * @param $serverId
     * @param $level
     * @param $recommendMatchList
     * @return bool
     * @throws Exception
     */
    public function addSundayRecommendMatchList($serverId, $level, $recommendMatchList) {
        if (!$recommendMatchList) {
            return false;
        }
        if (!$serverId) {
            $serverList = Static_Data::getOpenServerList();
        } else {
            $serverList = [['id' => $serverId]];
        }

        foreach ($serverList as $serverInfo) {
            Redis('SeasonLink')->addSundayRecommendList($serverInfo['id'], $level, $recommendMatchList, 2 * 86400);
        }
        return true;
    }

    /**
     * 周日推荐赛事
     * @return bool
     * @throws Exception
     */
    public function cronSundayCreateRecommend() {
        $dateN = date('N');
        if ($dateN < 7) {
            return false;
        }

        $nowTime = tt_time();
        $zero = tt_today_zero();
        $space = $nowTime - $zero;

        $param = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SEASON, true);
        if ($space <= $param['start_time']) {
            $startTime = 0;
            $endTime = $zero + $param['start_time'] + $param['round_space'];
            $expireTime = $zero + $param['start_time'] - $nowTime - 600;
            if ($expireTime <= 300) {
                $expireTime = 300;
            }
        } else {
            $startTime = ($nowTime - $param['match_space']);
            $endTime = $nowTime + $param['round_space'] + $param['match_space'];
            $expireTime = 300;
        }

        $serverList = Static_Data::getOpenServerList();
        $levelList = Static_Data::getSeasonLevelList();
        arsort($levelList);

        $totalNeed = 10;
        $maxRank = 1000;

        $date = date('Ymd');
        $serverLevelMatchList = $serverTotalMatchList = [];

        foreach ($serverList as $serverInfo) {
            $lockKey = tt_create_rkey(['LOCK:season_link:date_heat_rank_recommend', $serverInfo['id'], $date]);
            if (!$this->addLock($lockKey, $expireTime, false)) {
                continue;
            }

            foreach ($levelList as $level) {
                $rankPlayerList = Redis('Rank')->getRankShowDataCollectionList($serverInfo['id'], Model_User_Rank::TYPE_LEVEL_ABILITY, $level, 99);
                $playerRankList = array_flip(array_keys($rankPlayerList));

                $recommendPlayerList = $recommendMatchList = [];
                $matchList = $this->redis->getSundayRecommendList($serverInfo['id'], $level, $startTime, $endTime);
                foreach ($matchList as $matchId) {
                    $matchInfo = Redis('Match')->getMatchInfo($matchId, ['host_id', 'guest_id', 'subtype', 'status']);
                    if ($matchInfo['status'] == Model_User_Season::MATCH_STATUS_3) {
                        continue;
                    }
                    if ($matchInfo['host_id'] && $matchInfo['guest_id']) {
                        $matchSeasonTeamIds = [$matchInfo['host_id'], $matchInfo['guest_id']];
                        $matchSeasonTeams = Redis('Season')->getSeasonTeamInfoList($matchSeasonTeamIds, ['player_id', 'diff_score']);
                        $ok = true;
                        $playerList = [];
                        foreach ($matchSeasonTeams as $matchSeasonTeam) {
                            if (empty($matchSeasonTeam['player_id'])) {
                                $ok = false;
                                break;
                            }
                            $playerList[$matchSeasonTeam['player_id']] = $matchSeasonTeam['diff_score'];
                        }
                        if ($ok) {
                            foreach ($playerList as $playerId => $diffScore) {
                                if ($matchInfo['subtype'] != Model_User_Season::SUB_STAGE_TYPE_2) {
                                    if (isset($playerRankList[$playerId])) {
                                        $diffScore = $maxRank - $playerRankList[$playerId];
                                    } else {
                                        $diffScore = 0;
                                    }
                                }
                                $recommendPlayerList[$playerId] = $diffScore;
                                $recommendMatchList[$playerId] = $matchId;
                            }

                            arsort($recommendPlayerList);

                            foreach ($recommendPlayerList as $playerId => $rankScore) {
                                $matchId = $recommendMatchList[$playerId];
                                $serverLevelMatchList[$serverInfo['id']][$level][$matchId] = $matchId;
                                $serverTotalMatchList[$serverInfo['id']][$matchId] = $matchId;
                                if (count($serverLevelMatchList[$serverInfo['id']][$level]) >= $totalNeed) {
                                    break 3;
                                }
                            }
                        }
                    }
                }
            }
        }

        $this->dateRecommendMatch($serverTotalMatchList, $serverLevelMatchList, $date);
        $this->redis->commitMulti();
        return true;
    }

    /**
     * @param $serverTotalMatchList
     * @param $serverLevelMatchList
     * @param $date
     */
    private function dateRecommendMatch($serverTotalMatchList, $serverLevelMatchList, $date) {
        $totalNeed = 10;
        $levelNeed = 3;
        foreach ($serverTotalMatchList as $serverId => $totalMatchList) {
            $okMatchList = [];
            if (count($totalMatchList) <= $totalNeed) {
                $okMatchList = $totalMatchList;
            } else {
                for ($i = 0; $i < ceil($totalNeed / $levelNeed); $i++) {
                    foreach ($serverLevelMatchList[$serverId] as $matchList) {
                        $currentNeed = $levelNeed;
                        if ($totalNeed - count($okMatchList) < $levelNeed) {
                            $currentNeed = $totalNeed - count($okMatchList);
                        }
                        $okMatchList += array_slice($matchList, $i * $levelNeed, $currentNeed, true);
                        if (count($okMatchList) >= $totalNeed) {
                            break 2;
                        }
                    }
                }
            }

            if ($okMatchList) {
                $this->redis->setDateRecommendList($serverId, $date, array_values($okMatchList), self::EXPIRE_TIME);
            }
        }
    }

    /**
     * 排行榜奖励
     * @param $subtype
     * @param $date
     * @return bool
     * @throws Exception
     */
    private function heatRankReward($subtype, $date) {
        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_MATCH_HEAT, $subtype);
        if (!$staticRankRewardList) {
            return false;
        }

        list($rankRewardList, $messageList, $scoreLimits, $extraMessageId, $extraLimit) = M('User_Rank')->getRankRewardListExtra($staticRankRewardList);
        $lastRankReward = end($staticRankRewardList);

        $serverList = Static_Data::getOpenServerList();
        foreach ($serverList as $serverInfo) {
            $lockKey = tt_create_rkey(['LOCK:season_link:date_heat_rank_reward', $serverInfo['id'], $date]);
            if (!$this->addLock($lockKey, self::EXPIRE_TIME, false)) {
                continue;
            }

            $currentRankRewardList = $rankRewardList;
            $rankList = $this->getHeatRankList($serverInfo['id'], $date, Model_User_Fight::FIGHT_TYPE_SEASON, 0, $lastRankReward['max_rank'] - 1);

            foreach ($rankList as $matchId => $score) {
                $intScore = (int)$score;

                foreach ($currentRankRewardList as $rank => $rankMessageId){
                    //对应名次的限制条件
                    $rankLimitNum = !empty($scoreLimits[$rank]) ? $scoreLimits[$rank] : 0;
                    //上榜的玩家才有额外奖励(并且积分要大于系统配置的限制次数)
                    if ($intScore >= $rankLimitNum){
                        $messageIds = [$rankMessageId];
                        if ($extraMessageId && $intScore >= $extraLimit) {
                            $messageIds[] = $extraMessageId;
                        }
                        $seasonMatchInfo = Redis('Match')->getMatchInfo($matchId, ['host_id', 'guest_id']);
                        foreach (['host', 'guest'] as $teamStr) {
                            $seasonTeamId = $seasonMatchInfo[$teamStr.'_id'] ?? 0;
                            if (!$seasonTeamId) {
                                continue;
                            }
                            $seasonTeamInfo = Redis('Season')->getSeasonTeamInfo($seasonTeamId, ['player_id']);
                            if (!$seasonTeamInfo['player_id']) {
                                continue;
                            }
                            M('User_Message')->setPlayerId($seasonTeamInfo['player_id']);
                            foreach ($messageIds as $messageId) {
                                $message = $messageList[$messageId];
                                //发送邮件
                                M('User_Message')->createPlayerMessage($message);
                                $this->redis->commitMulti();
                            }
                        }
                        unset($currentRankRewardList[$rank]);
                        break;
                    }
                }
            }
        }

        return true;
    }

    /**
     * 热度转人气
     * @param $heat
     * @return int
     */
    private function heat2Flower($heat) {
        return (int)($heat / self::HEAT2POPULAR);
    }

    /**
     * 增加热度
     * @param $matchType
     * @param $matchId
     * @param $heat
     * @param $nowTime
     * @return void
     */
    public function addHeat($matchType, $matchId, $heat, $nowTime) {
        $date = date('Ymd');
        $dateHour = date('YmdH');
        $this->redis->addMatchHeat($matchType, $matchId, $heat, self::EXPIRE_TIME);

        foreach ([$date, $dateHour] as $ticker) {
            $this->redis->setMatchDateInfo($matchType, $matchId, $ticker, ['last_time' => $nowTime], self::EXPIRE_TIME);
            $this->redis->addMatchDateHeat($matchType, $matchId, $ticker, $heat);
            $this->redis->addDateHeat($this->serverId, $ticker, $matchType, $matchId, $heat, self::EXPIRE_TIME);
        }
    }

    /**
     * 获取每 日|小时 热度排行榜
     * @param $serverId
     * @param $date
     * @param $matchType
     * @param $start
     * @param $end
     * @return array
     */
    private function getHeatRankList($serverId, $date, $matchType, $start, $end) {
        $tmpList = $this->redis->getDateHeatList($serverId, $date, $matchType, $start, $end);
        $matchIds = array_keys($tmpList);
        $matchInfos = $this->redis->getMatchDateInfos($matchType, $matchIds, $date, ['last_time']);
        foreach ($matchInfos as $k => &$matchInfo) {
            $matchId = $matchIds[$k];
            $matchInfo['heat'] = $tmpList[$matchId];
            $matchInfo['match_id'] = $matchId;
            $matchInfo['last_time'] = (int)$matchInfo['last_time'];
        }
        array_multisort(array_column($matchInfos, 'heat'), SORT_DESC, array_column($matchInfos, 'last_time'), SORT_ASC, $matchInfos);

        $list = [];
        unset($matchInfo);
        foreach ($matchInfos as $matchInfo) {
            $list[$matchInfo['match_id']] = $matchInfo['heat'];
        }
        return $list;
    }

    /**
     * 赛事大厅比赛小时榜/今日榜
     * @param $date
     * @return array
     * @throws Exception
     */
    public function linkRankMatchList($date){
        $currentDate = date('Ymd');
        $yesDate = date('Ymd', tt_time() - 86400);
        if (in_array($date, [$currentDate, $yesDate])) {
            $rankSubtype = 1;
        } else {
            $rankSubtype = 2;
        }
        $rankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_MATCH_HEAT, $rankSubtype);
        $lastRankReward = end($rankRewardList);
        if (empty($lastRankReward['max_rank']) || empty($lastRankReward['limit_num'])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $list = array();
        $rankList = $this->getHeatRankList($this->serverId, $date, Model_User_Fight::FIGHT_TYPE_SEASON, 0, $lastRankReward['max_rank'] - 1);
        if(!empty($rankList)){
            foreach ($rankList as $matchId => $heat){
                if ($heat < $lastRankReward['limit_num']) {
                    continue;
                }
                $matchInfo = M("User_NameMatch")->buildMatchInfo($matchId);
                $matchInfo['heat'] = (int)$heat;
                $list[] = $matchInfo;
            }
        }
        $result = array(
            'list'=>$list,
        );
        return $result;
    }

    /**
     * 赛事大厅推荐赛事列表
     * @return array[]
     */
    public function linkRecommendMatchList($date = 0) {
        if(empty($date)){
            $date = date('Ymd');
        }
        $list = [];
        $matchIds = $this->redis->getDateRecommendList($this->serverId, $date);
        if(!empty($matchIds)){
            $matchInfos = Redis('SeasonLink')->getMatchInfos(Model_User_Fight::FIGHT_TYPE_SEASON, $matchIds, ['heat']);
            foreach ($matchIds as $k => $matchId){
                $matchInfo = M("User_NameMatch")->buildMatchInfo($matchId);
                $matchInfo['heat'] = (int)$matchInfos[$k]['heat'];
                $list[] = $matchInfo;
            }
        }

        return [
            'list' => $list,
            'date'=>$date,
        ];
    }
}
