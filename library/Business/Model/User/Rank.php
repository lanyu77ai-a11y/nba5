<?php

/**
 * 排行榜单
 */
class Model_User_Rank extends Model_User_Base{

    //段位战力榜
    const TYPE_LEVEL_ABILITY = 1;
    //球队战力榜
    const TYPE_TEAM_ABILITY = 2;

    //成就榜
    const TYPE_ACHIEVEMENT_RANKING = 3;

    //玩家荣耀榜
    const TYPE_PLAYER_HONOR_RANKING = 4;
    //卡牌荣耀榜
    const TYPE_PLAYER_CARD_HONOR_RANKING = 5;

    //世界boss伤害榜（周）
    const TYPE_BOSS_FIGHT_SCORE_TANKING = 6;

    //个人boss伤害榜（周）
    const TYPE_BOSS_PERSONAL_FIGHT_SCORE_TANKING = 7;

    //玩家球馆收益榜（周）
    const TYPE_STADIUM_REVENUE_TANKING = 8;

    //玩家球馆上座人数（周）
    const TYPE_STADIUM_NUMBER_SEAT_TANKING = 9;

    //排行显示数量
    const MAX_RANK_NUM = 100;

    function buildDao() {

    }

    /** @var Model_Redis_Tower $redis */
    private $redis;
    public function __construct()
    {
        parent::__construct();
        $this->redis = Redis('Rank');
    }

    /**
     * 更新排行榜数据
     */
    public function cronUpdateRank($serverList = []) {
        /** @var Model_User_Fight $fightModel */
        $fightModel = M('User_Fight');
        //server列表
        if (!$serverList) {
            $serverList = Static_Data::getOpenServerList();
        }
        //段位战力
        $levelList = Static_Data::getSeasonLevelList();
        $levelList[0] = 0;//总榜

        //球队战力
        $teamList = Static_Data::getTeamList();
        array_push($teamList, 0);//总榜

        //成就榜
        $achievementTypeList = Model_User_Achievement::TYPE_CAREER_ACHIEVEMENT_LIST;
        array_push($achievementTypeList, 0);//总榜

        //荣耀榜
        $honorTypeList = Static_Data::getHonorList();
        $honorTypeList[0] = array();//总榜

        $batchNo = tt_monday_date_format();

        foreach ($serverList as $serverInfo) {
            $serverId = $serverInfo['id'];
            foreach ($levelList as $levelId) {
                $this->redis->deleteRankShowDataCollection($serverId, self::TYPE_LEVEL_ABILITY, $levelId);
                Redis()->commitMulti();
                $rankLevelList = Redis('Player')->getPlayerAbilityByLevelList($serverId, $levelId, self::MAX_RANK_NUM - 1);
                if(!empty($rankLevelList)) {
                    foreach ($rankLevelList as $playerId => $ability) {
                        $this->redis->addRankShowDataCollection($serverId, self::TYPE_LEVEL_ABILITY, $levelId, $playerId, $ability);
                        $playerInfo = $fightModel->showPlayerInfo($playerId, Model_User_Lineup::LINEUP_TYPE_SEASON);
                        //刷新榜单写玩家快照信息
                        $this->redis->addTempPlayerInfo(self::TYPE_LEVEL_ABILITY, $playerId, $playerInfo);
                        Redis()->commitMulti();
                    }
                }
            }

            //球队战力
            foreach ($teamList as $teamId) {
                $this->redis->deleteRankShowDataCollection($serverId, self::TYPE_TEAM_ABILITY, $teamId);
                Redis()->commitMulti();
                $rankTeamList = Redis('Player')->getPlayerAbilityByTeamList($serverId, $teamId, self::MAX_RANK_NUM - 1);
                if(!empty($rankTeamList)) {
                    foreach ($rankTeamList as $playerId => $ability) {
                        $this->redis->addRankShowDataCollection($serverId, self::TYPE_TEAM_ABILITY, $teamId, $playerId, $ability);
                        $playerInfo = $fightModel->showPlayerInfo($playerId, Model_User_Lineup::LINEUP_TYPE_SEASON);
                        //刷新榜单写玩家快照信息
                        $this->redis->addTempPlayerInfo(self::TYPE_TEAM_ABILITY, $playerId, $playerInfo);
                        Redis()->commitMulti();
                    }
                }
            }

            //成就
            foreach ($achievementTypeList as $type) {
                $this->redis->deleteRankShowDataCollection($serverId, self::TYPE_ACHIEVEMENT_RANKING, $type);
                Redis()->commitMulti();
                $rankAchievementList = Redis('Achievement')->getPlayerAchievementList($serverId, $type, self::MAX_RANK_NUM - 1);
                if(!empty($rankAchievementList)) {
                    foreach ($rankAchievementList as $playerId => $score) {
                        $this->redis->addRankShowDataCollection($serverId, self::TYPE_ACHIEVEMENT_RANKING, $type, $playerId, $score);
                        $playerInfo = $fightModel->showPlayerInfo($playerId, Model_User_Lineup::LINEUP_TYPE_SEASON);
                        //刷新榜单写玩家快照信息
                        $this->redis->addTempPlayerInfo(self::TYPE_ACHIEVEMENT_RANKING, $playerId, $playerInfo);
                        Redis()->commitMulti();
                    }
                }
            }

            //荣耀榜
            foreach ($honorTypeList as $type => $info) {
                $this->redis->deleteRankShowDataCollection($serverId, self::TYPE_PLAYER_HONOR_RANKING, $type);
                Redis()->commitMulti();
                $rankPlayerHonorList = Redis('Honor')->getPlayerHonorList($serverId, $type, self::MAX_RANK_NUM - 1);
                if(!empty($rankPlayerHonorList)) {
                    foreach ($rankPlayerHonorList as $playerId => $score) {
                        $this->redis->addRankShowDataCollection($serverId, self::TYPE_PLAYER_HONOR_RANKING, $type, $playerId, $score);
                        $playerInfo = $fightModel->showPlayerInfo($playerId, Model_User_Lineup::LINEUP_TYPE_SEASON);
                        //刷新榜单写玩家快照信息
                        $this->redis->addTempPlayerInfo(self::TYPE_PLAYER_HONOR_RANKING, $playerId, $playerInfo);
                        Redis()->commitMulti();
                    }
                }

                $this->redis->deleteRankShowDataCollection($serverId, self::TYPE_PLAYER_CARD_HONOR_RANKING, $type);
                Redis()->commitMulti();
                $rankMemberHonorList = Redis('Honor')->getPlayerCardHonorList($serverId, $type, self::MAX_RANK_NUM - 1);
                if(!empty($rankMemberHonorList)) {
                    foreach ($rankMemberHonorList as $playerCardId => $score) {
                        $playerCardsInfo = Redis('Cards')->getPlayerCardsInfo($playerCardId, array('player_id', 'card_id', 'name', 'star', 'level', 'ability', 'duty_ids'));
                        if(empty($playerCardsInfo['player_id'])) {
                            //数据不存在则从数据库找卡牌数据
                            $playerCardsInfo = Dao("Game_PlayerCards")->getPlayerCards($playerCardId, 'player_id, card_id, name, star, level, ability, duty_ids');
                        }
                        //保存玩家卡牌快照
                        Redis('Honor')->setPlayerCardSnapInfo($playerCardId, json_encode($playerCardsInfo));
                        $this->redis->addRankShowDataCollection($serverId, self::TYPE_PLAYER_CARD_HONOR_RANKING, $type, $playerCardId, $score);
                        Redis()->commitMulti();
                    }
                }

            }

            //竞技-世界boss伤害
            $this->redis->deleteRankShowDataCollection($serverId, self::TYPE_BOSS_FIGHT_SCORE_TANKING, 0);
            Redis()->commitMulti();
            $rankBossList = Redis('Boss')->getBossFightScoreList($serverId, $batchNo, self::MAX_RANK_NUM - 1);
            if(!empty($rankBossList)) {
                foreach ($rankBossList as $playerId => $score) {
                    $this->redis->addRankShowDataCollection($serverId, self::TYPE_BOSS_FIGHT_SCORE_TANKING, 0, $playerId, $score);
                    $playerInfo = $fightModel->showPlayerInfo($playerId, Model_User_Lineup::LINEUP_TYPE_SEASON);
                    //刷新榜单写玩家快照信息
                    $this->redis->addTempPlayerInfo(self::TYPE_BOSS_FIGHT_SCORE_TANKING, $playerId, $playerInfo);
                    Redis()->commitMulti();
                }
            }

            //竞技-个人boss伤害
            $this->redis->deleteRankShowDataCollection($serverId, self::TYPE_BOSS_PERSONAL_FIGHT_SCORE_TANKING, 0);
            Redis()->commitMulti();
            $rankBossList = Redis('BossPersonal')->getBossPersonalFightScoreList($serverId, $batchNo, self::MAX_RANK_NUM - 1);
            if(!empty($rankBossList)) {
                foreach ($rankBossList as $playerId => $score) {
                    $this->redis->addRankShowDataCollection($serverId, self::TYPE_BOSS_PERSONAL_FIGHT_SCORE_TANKING, 0, $playerId, $score);
                    $playerInfo = $fightModel->showPlayerInfo($playerId, Model_User_Lineup::LINEUP_TYPE_SEASON);
                    //刷新榜单写玩家快照信息
                    $this->redis->addTempPlayerInfo(self::TYPE_BOSS_PERSONAL_FIGHT_SCORE_TANKING, $playerId, $playerInfo);
                    Redis()->commitMulti();
                }
            }

            //球馆收益
            $this->redis->deleteRankShowDataCollection($serverId, self::TYPE_STADIUM_REVENUE_TANKING, 0);
            Redis()->commitMulti();
            $stadiumRevenueList = Redis('PlayerStadium')->getPlayerStadiumRevenueList($serverId, $batchNo, self::MAX_RANK_NUM - 1);
            if(!empty($stadiumRevenueList)) {
                foreach ($stadiumRevenueList as $playerId => $score) {
                    $this->redis->addRankShowDataCollection($serverId, self::TYPE_STADIUM_REVENUE_TANKING, 0, $playerId, $score);
                    $playerInfo = $fightModel->showPlayerInfo($playerId, Model_User_Lineup::LINEUP_TYPE_SEASON);
                    //刷新榜单写玩家快照信息
                    $this->redis->addTempPlayerInfo(self::TYPE_STADIUM_REVENUE_TANKING, $playerId, $playerInfo);
                    Redis()->commitMulti();
                }
            }

            //球馆收益
            $this->redis->deleteRankShowDataCollection($serverId, self::TYPE_STADIUM_NUMBER_SEAT_TANKING, 0);
            Redis()->commitMulti();
            $stadiumNumberSeatList = Redis('PlayerStadium')->getPlayerStadiumNumberSeatList($serverId, $batchNo, self::MAX_RANK_NUM - 1);
            if(!empty($stadiumNumberSeatList)) {
                foreach ($stadiumNumberSeatList as $playerId => $score) {
                    $this->redis->addRankShowDataCollection($serverId, self::TYPE_STADIUM_NUMBER_SEAT_TANKING, 0, $playerId, $score);
                    $playerInfo = $fightModel->showPlayerInfo($playerId, Model_User_Lineup::LINEUP_TYPE_SEASON);
                    //刷新榜单写玩家快照信息
                    $this->redis->addTempPlayerInfo(self::TYPE_STADIUM_NUMBER_SEAT_TANKING, $playerId, $playerInfo);
                    Redis()->commitMulti();
                }
            }
        }

        return true;
    }

    /**
     * 获取榜单排行
     * @param $rankKind
     * @param $childKind
     * @return array
     * @throws Exception
     */
    public function getRankList($rankKind, $childKind) {
        $list = $this->redis->getRankShowDataCollectionList($this->serverId, $rankKind, $childKind, self::MAX_RANK_NUM - 1);

        $isPlayer = 1;
        if($rankKind == self::TYPE_PLAYER_CARD_HONOR_RANKING) {
            $isPlayer = 0;
        }

        /** @var Model_User_Fight $fightModel */
        $fightModel = M('User_Fight');
        $rankList = $myRank = array();
        if(!empty($list)) {
            $prevScore = $rank = $flag = 0;
            $rank = 0;
            foreach ($list as $member => $score) {
                $score = (int)$score;
                if ($score !== $prevScore) {
                    // 分数不同，更新排名
                    $rank++;
                    $rank += $flag;
                    $flag = 0;
                } else {
                    $flag ++;
                }

                $info['score'] = (int)$score;
                if(!empty($isPlayer)) {
                    $detailInfo = $this->redis->getTempPlayerInfo($rankKind, $member);
                    if($member == $this->uid) {
                        $detailInfo = $fightModel->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);
                        $myRank = $detailInfo;
                        $myRank['rank'] = $rank;
                        $myRank['score'] = (int)$score;
                    }

                    $player = Redis('Player')->getPlayerById($member, ['channel']);
                    if($player['channel'] == 'linking'){
                        $detailInfo['image'] = '';
                    }

                } else {
                    $detailInfo = array();
                    $playerCardsInfo = Redis('Honor')->getPlayerCardSnapInfo($member);
                    if(!empty($playerCardsInfo['player_id'])) {
                        $detailInfo = $fightModel->showPlayerInfo($playerCardsInfo['player_id'], Model_User_Lineup::LINEUP_TYPE_SEASON);
                        $detailInfo['card_info'] = $playerCardsInfo;
                    }
                    if(empty($myRank) && !empty($playerCardsInfo['player_id']) && $playerCardsInfo['player_id'] == $this->uid) {
                        $myRank = $detailInfo;
                        $myRank['rank'] = $rank;
                        $myRank['score'] = (int)$score;
                    }

                }
                $info['detail_info'] = $detailInfo;
                $info['rank'] = $rank;
                $info['score'] = (int)$score;
                $rankList[] = $info;
                // 更新上一个分数
                $prevScore = $score;
            }
        }

        if(empty($myRank) && !empty($isPlayer)) {
            $myRank = $fightModel->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);
            switch ($rankKind) {
                case self::TYPE_ACHIEVEMENT_RANKING:
                    $score = Redis('Achievement')->getPlayerAchievementNum($this->serverId, $this->uid, $childKind);
                break;
                case self::TYPE_PLAYER_HONOR_RANKING:
                    $score = Redis('Honor')->getPlayerHonor($this->serverId, $this->uid, $childKind);
                break;
                case self::TYPE_BOSS_FIGHT_SCORE_TANKING:
                    $score = Redis('Boss')->getBossFightScore($this->serverId, tt_monday_date_format(), $this->uid);
                break;
                case self::TYPE_STADIUM_REVENUE_TANKING:
                    $score = Redis('PlayerStadium')->getPlayerStadiumRevenueScore($this->serverId, tt_monday_date_format(), $this->uid);
                    break;
                case self::TYPE_STADIUM_NUMBER_SEAT_TANKING:
                    $score = Redis('PlayerStadium')->getPlayerStadiumNumberSeatNum($this->serverId, tt_monday_date_format(), $this->uid);
                    break;
                default:
                    $score = $myRank['ability'];

            }
            $myRank['score'] = $score;
            $myRank['rank'] = 0;
        }

        return array(
            'list' => $rankList,
            'my_rank' => $myRank,
        );
    }

    /**
     * min_rank=0按基础奖励发奖
     * @param $staticRankRewardList
     * @return array
     */
    public function getRankRewardList($staticRankRewardList) {
        $baseMessageId = 0;
        $messageList = $rankRewardList = $scoreLimits = [];
        foreach ($staticRankRewardList as $rankReward) {
            if($rankReward['min_rank'] > 0) {
                for($i = $rankReward['min_rank']; $i <= $rankReward['max_rank']; $i++) {
                    $rankRewardList[$i] = $rankReward['message_id'];
                    if(!empty($rankReward['limit_num'])) {
                        $scoreLimits[$i] = $rankReward['limit_num'];
                    }
                }
            } else {
                //基础邮件奖励
                $baseMessageId = $rankReward['message_id'];
            }
            $messageList[$rankReward['message_id']] = Static_Data::getMessageById($rankReward['message_id']);

        }

        return [$rankRewardList, $messageList, $scoreLimits, $baseMessageId];
    }

    /**
     * min_rank=0按特殊奖励发奖
     * @param $staticRankRewardList
     * @return array
     */
    public function getRankRewardListExtra($staticRankRewardList) {
        $extraMessageId = $extraLimit = 0;
        $messageList = $rankRewardList = $scoreLimits = [];
        foreach ($staticRankRewardList as $rankReward) {
            if($rankReward['min_rank'] > 0) {
                for($i = $rankReward['min_rank']; $i <= $rankReward['max_rank']; $i++) {
                    $rankRewardList[$i] = $rankReward['message_id'];
                    if(!empty($rankReward['limit_num'])) {
                        $scoreLimits[$i] = $rankReward['limit_num'];
                    }
                }
            } else {
                //基础邮件奖励
                $extraMessageId = $rankReward['message_id'];
                $extraLimit = $rankReward['limit_num'];
            }
            $messageList[$rankReward['message_id']] = Static_Data::getMessageById($rankReward['message_id']);
        }

        return [$rankRewardList, $messageList, $scoreLimits, $extraMessageId, $extraLimit];
    }
}
