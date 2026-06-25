<?php
class Model_User_ActivityChristmas extends Model_User_Activity {
    private $redis;

    const CAMP_TYPE = 1; //阵营
    const PERSONAL_TYPE = 2; //个人

    public function __construct(){
        parent::__construct();
        $this->redis = Redis('ActivityChristmas');
    }

    /**
     * 获取收集进度
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function getActivityChristmasIndex($activityId) {
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_CHRISTMAS, 'reward_end_time');
        //获取跨服组ID:serverId
        $serverGroupStr = $this->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);
        $args = json_decode($activityInfo['arg'], true);
        if(empty($args['cost_item_id'])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取玩家圣诞大战券数量
        $hasItemNum = M('User_PlayerBag')->getItemNum($args['cost_item_id']);
        //道具信息
        $itemInfo =  tt_get_item_info(Static_Data::getItemInfo($args['cost_item_id']));
        $christmasList = Static_Data::getActivityChristmasList($activityId);

        //获取阵营投票数量
        $campVoteList = $this->redis->getActivityChristmasCampScoreList($activityId, $activityInfo['batch_no'], $serverGroupStr);
        //获取比赛的matchId
        $matchIds = Redis('ActivityChristmas')->getActivityChristmasMatchList($activityId, $activityInfo['batch_no']);
        if(empty($matchIds)) {
            E(Constant_Status::DATA_EXCEPTION);
        }

        //阵营投票战力列表
//        $campAbilityList = $this->redis->getActivityChristmasCampAbility($activityId, $activityInfo['batch_no'], $serverGroupStr);

        $list = array();
        if(!empty($christmasList)) {
            foreach ($christmasList as $christmasId) {
                $christmasInfo = Static_Data::getActivityChristmasInfo($this->serverId, $christmasId);
                $hostRewardInfo = Static_Data::getRewardDetailInfo($christmasInfo['host_reward_detail_id']);
                $christmasInfo['host_reward_info'] = tt_get_view_rewards($hostRewardInfo['awards']);
                $guestRewardInfo = Static_Data::getRewardDetailInfo($christmasInfo['guest_reward_detail_id']);
                $christmasInfo['guest_reward_info'] = tt_get_view_rewards($guestRewardInfo['awards']);
                //阵营总投票数
                $christmasInfo['host_vote_num'] = !empty($campVoteList[$christmasInfo['host_npc_id']]) ? (int)$campVoteList[$christmasInfo['host_npc_id']] : 0;
                $christmasInfo['guest_vote_num'] = !empty($campVoteList[$christmasInfo['guest_npc_id']]) ? (int)$campVoteList[$christmasInfo['guest_npc_id']] : 0;
                //阵容战力
//                $addHostAttrNum = $campAbilityList[$christmasInfo['host_npc_id']] ?? 0;
//                $christmasInfo['host_add_ability'] = $addHostAttrNum;
//                $christmasInfo['host_npc_lineup'] = M('User_Lineup')->getNPCLineup($christmasInfo['host_npc_id'], [], $addHostAttrNum);
                $christmasInfo['host_npc_lineup'] = M('User_Lineup')->getNPCLineup($christmasInfo['host_npc_id']);

                //阵容战力
//                $addGuestAttrNum = $campAbilityList[$christmasInfo['guest_npc_id']] ?? 0;
//                $christmasInfo['guest_add_ability'] = $addGuestAttrNum;
//                $christmasInfo['guest_npc_lineup'] = M('User_Lineup')->getNPCLineup($christmasInfo['guest_npc_id'], [], $addGuestAttrNum);
                $christmasInfo['guest_npc_lineup'] = M('User_Lineup')->getNPCLineup($christmasInfo['guest_npc_id']);

                $matchId = $matchIds[$christmasId];
                $christmasInfo['match_id'] = $matchId;
                $christmasInfo['match_info'] = array();
                if(!empty($matchId)) {
                    $christmasInfo['match_info'] = $this->redis->getMatchInfo($matchId);
                }
                $list[] = $christmasInfo;
            }
        }

        //获取红点
        list($flag) = $this->activityChristmasPointsRed($activityInfo, array('red_detail' => 1));

        return array(
            'item_info' => $itemInfo,
            'item_num' => $hasItemNum,
            'list' => $list,
            'npc_list' => Static_Data::getActivityChristmasNpcList($activityId),
            'start_time' => $activityInfo['start_time'],
            'reward_end_time' => $activityInfo['reward_end_time'],
            'end_time' => $activityInfo['end_time'],
            'title_id' => $activityInfo['title_id'],
            'title' => $activityInfo['title'],
            'image_bg' => $activityInfo['image_bg'],
            'image' => $activityInfo['image'],
            'content' => $activityInfo['content'],
//            'ability_ratio' => $config['ability_ratio'],
            'red' => $flag,
            'arg' => $args,
        );
    }


    /**
     * 生成圣诞大战matchInfo
     * @param $activityInfo
     * @return bool
     * @throws Exception
     */
    public function makeActivityChristmasMatch($serverId, $activityInfo) {
        if(empty($activityInfo)) {
            return false;
        }

        $staticActivity = Static_Data::getServerActivityInfo($serverId, $activityInfo['id']);
        if(empty($staticActivity)){
            return false;
        }
        $now = tt_time();
        if($now < $staticActivity['start_time'] || $now > $staticActivity['reward_end_time']) {
            return false;
        }


        $batchNo = date('Ymd', $staticActivity['start_time']);
        $hasMatchInfo = $this->redis->getActivityChristmasMatchHistory($activityInfo['id'], $batchNo);
        $christmasList = Static_Data::getActivityChristmasList($activityInfo['id']);
        if(empty($christmasList)) {
            return false;
        }

        $totalFightNum = count($christmasList);
        $maxMatchId = Redis('Match')->getNewMatchId($totalFightNum);
        $expireTime = $staticActivity['reward_end_time'] - $now + 86400 * 7;
        $matchId = $maxMatchId - $totalFightNum;
        $fightNum = 1;
        $isCreate = 0;
        foreach ($christmasList as $christmasId) {
            if(!empty($hasMatchInfo[$christmasId])) {
                continue;
            }
            $lock = $this->addLock(tt_create_rkey(['MAKE_ACTIVITY_CHRISTMAS_MATCH', $activityInfo['id'], $batchNo, $christmasId]), 3600);
            if(!$lock) {
                continue;
            }
            $christmasInfo = Static_Data::getActivityChristmasInfo($serverId, $christmasId);
            $matchId++;
            $this->redis->setMatchInfo($matchId, [
                'season_id' => $christmasId,
                'host_id' => $christmasInfo['host_npc_id'],
                'guest_id' => $christmasInfo['guest_npc_id'],
                'status' => Model_User_Season::MATCH_STATUS_1,
                'type' => Model_User_Fight::FIGHT_TYPE_ACTIVITY_CHRISTMAS,
                'num' => $fightNum,
                'start_time' => $christmasInfo['fight_start_time'],
                'report_id' => 0,
                'host_player_id' => 0,
                'guest_player_id' => 0,
            ], $expireTime);
            $this->redis->addActivityChristmasMatchList($activityInfo['id'], $batchNo, $christmasId, $matchId, $expireTime);
            $fightNum ++;
            $isCreate ++;
            $hasMatchInfo[$christmasId] = $matchId;
        }
        //生成了match的活动记录
        if(!empty($isCreate)) {
            $this->redis->setActivityChristmasMatchHistory($activityInfo['id'], $batchNo, json_encode($hasMatchInfo), $expireTime);
        }
        Redis()->commitMulti();
        return true;
    }

    /**
     * 圣诞大战战斗
     * @return bool
     * @throws Exception
     */
    public function cronActivityChristmasFight() {
        if(empty(C('IS_CROSS_SERVER'))) {
           return false;
        }
        $nowTime = tt_time();
        //判断当前区是否
        $serverList = Static_Data::getAllOpenServerList();
        $fightMatchList = array();
        foreach ($serverList as $serverInfo) {
            //获取活动详情
            $activityList = Static_Data::getTypeActivityList($serverInfo['id'], Constant_Param::ACTIVITY_CHRISTMAS);
            if (!$activityList) {
                continue;
            }

            foreach ($activityList as $activityInfo) {
                $batchNo = date('Ymd', $activityInfo['start_time']);
                $christmasMatchList = $this->redis->getActivityChristmasMatchList($activityInfo['id'], $batchNo);
                foreach ($christmasMatchList as $christmasId => $matchId) {
                    $fightMatchList[$matchId] = $christmasId;
                }
            }
        }
        if(!empty($fightMatchList)) {
            $matchIds = array_keys($fightMatchList);
            $matches = $this->redis->getMatchList($matchIds, ['status', 'start_time', 'host_id', 'guest_id']);
            foreach ($matches as $mIdx => $matchInfo) {
                //未开赛的比赛加入比赛列表
                if ($matchInfo['status'] == Model_User_Season::MATCH_STATUS_1 && $matchInfo['start_time'] <= $nowTime) {
                    Redis('Match')->addMatchLive(Model_User_Fight::FIGHT_TYPE_ACTIVITY_CHRISTMAS, $matchIds[$mIdx], $matchInfo['start_time']);
                    Redis()->commitMulti();
                }
            }
        }
        return true;
    }

    /**
     * 获取matchInfo列表
     * @param $matchInfo
     * @param $campAbilityList
     * @return array
     * @throws Exception
     */
//    private function getChristmasMatchInfos($matchInfo, $campAbilityList) {
//        $fightModel = M('User_Fight');
//        $lineups = $showInfos = [];
//        foreach ([$matchInfo['host_id'], $matchInfo['guest_id']] as $idx => $npcId) {
//            $npcInfo = Static_Data::getNpcInfo($npcId);
//            $addAbility = $campAbilityList[$npcId] ?? 0;
//            $showInfo = $fightModel->showNpcInfo($npcId, $npcInfo['team_id'], ['float_attr_num' => $addAbility]);
//            $lineups[] = [0, $npcId];
//            $showInfos[] = $showInfo;
//        }
//        return [$showInfos, $lineups];
//    }

    /**
     * 获取matchInfo列表
     * @param $matchInfo
     * @return array[]
     * @throws Exception
     */
    private function getChristmasMatchInfos($matchInfo) {
        $fightModel = M('User_Fight');
        $lineups = $showInfos = [];
        foreach ([$matchInfo['host_id'], $matchInfo['guest_id']] as $idx => $npcId) {
            $npcInfo = Static_Data::getNpcInfo($npcId);
            $showInfo = $fightModel->showNpcInfo($npcId, $npcInfo['team_id']);
            $lineups[] = [0, $npcId];
            $showInfos[] = $showInfo;
        }
        return [$showInfos, $lineups];
    }

    /**
     * 定时获取比赛结果
     */
    public function cronChristmasGetFightResult() {
        if(empty(C('IS_CROSS_SERVER'))) {
            return false;
        }

        $lockKey = 'LOCK:ACTIVITY_CHRISTMAS_FIGHT';
        if (!$this->addLock($lockKey, 300, false)) {
            return false;
        }
        $nowTime = tt_time();
        $matchLiveList = Redis('Match')->getMatchLiveList(Model_User_Fight::FIGHT_TYPE_ACTIVITY_CHRISTMAS);
        foreach ($matchLiveList as $matchId) {
            $hostScore = $guestScore = 0;
            $status = Model_User_Season::MATCH_STATUS_2;
            $matchInfo = $this->redis->getMatchInfo($matchId, ['status', 'season_id', 'is_host_win',
                'start_time', 'host_id', 'guest_id', 'host_player_id', 'guest_player_id', 'is_rise',
                'division', 'round', 'report_id', 'host_offense_tactic', 'host_defense_tactic', 'guest_offense_tactic',
                'guest_defense_tactic', 'host_num', 'guest_num', 'division','host_ability','guest_ability', 'server_group_str']);

            $matchInfo['id'] = $matchId;
            $matchInfo['subtype'] = $matchInfo['season_id'];

            $updateMatchInfo = [];
            if ($matchInfo['status'] == Model_User_Season::MATCH_STATUS_1) {
                list($showInfos, $lineups) = $this->getChristmasMatchInfos($matchInfo);

                $protectInfo = array();
                //触发比赛
                $fightStage = $matchInfo['season_id'];
                $fightResult = M('User_Fight')->centerFight(Model_User_Fight::FIGHT_TYPE_ACTIVITY_CHRISTMAS, $fightStage, $lineups[0], $lineups[1], $showInfos[0], $showInfos[1], false, $matchId, $protectInfo);
                if (!$fightResult) {
                    continue;
                }

                M('User_Season')->fightStatus1($fightResult, $matchInfo, $updateMatchInfo);
            } else {
                if (empty($matchInfo['report_id'])) {
                    continue;
                }
                /** @var Model_Center_Fight $centerModel */
                $centerModel = M('Center_Fight');
                $fightReport = $centerModel->fightReport($matchInfo['report_id']);
                if (empty($fightReport['period'])) {
                    continue;
                }

                $scores = json_decode($fightReport['scores'], true);
                $eventLen = count($scores);
                $schedule = (int)(($nowTime - $fightReport['end_time']) / Constant_Param::FIGHT_MATCH_LIVE_SPACE);
                if ($schedule >= $eventLen - 1) {
                    $schedule = $eventLen - 1;
                    $status = Model_User_Season::MATCH_STATUS_3;
                }

                $event = $scores[$schedule] ?? end($scores);
                $hostScore = $event[0];
                $guestScore = $event[1];
            }

            M('User_Season')->fightStatus2($matchInfo, $updateMatchInfo, $nowTime, $status, $hostScore, $guestScore, 1);

            if($matchInfo['status'] != Model_User_Season::MATCH_STATUS_3 && $status == Model_User_Season::MATCH_STATUS_3) {
                $updateMatchInfo['is_host_win'] = $hostScore > $guestScore ? 1 : 0;
                Redis('Match')->delMatchLive(Model_User_Fight::FIGHT_TYPE_ACTIVITY_CHRISTMAS, $matchId);

            }

            $this->redis->setMatchInfo($matchId, $updateMatchInfo);
            Redis()->commitMulti();
        }

        Redis()->delLock($lockKey);
        Redis()->commitMulti();
        return true;
    }

    /**
     * 玩家支持阵营
     * @param $activityId
     * @param $christmasId
     * @param $npcId
     * @param $num
     * @return array
     * @throws Exception
     */
    public function activityChristmasVote($activityId, $christmasId, $npcId, $num) {
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_CHRISTMAS, 'reward_end_time');
        $args = json_decode($activityInfo['arg'], true);
        $nowTime = tt_time();

        //获取跨服组ID
        $serverGroupStr = $this->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);
        //加锁
        $lockResult = $this->addLock(tt_create_rkey(['LOCK_ACTIVITY_CHRISTMAS_VOTE', $activityId, $activityInfo['batch_no'], $serverGroupStr]));
        if(!$lockResult) {
            E(Constant_Status::PLAYER_LOCKED);
        }
        $christmasInfo = Static_Data::getActivityChristmasInfo($this->serverId, $christmasId);
        if(!in_array($npcId, array($christmasInfo['host_npc_id'], $christmasInfo['guest_npc_id']))) {
            E(Constant_Status::PARAM_ERROR);
        }

        if($nowTime >= $christmasInfo['fight_start_time']) {
            E(Constant_Status::ACTIVITY_CHRISTMAS_VOTE_IS_END);
        }

        if(empty($args['cost_item_id'])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $npcInfo = Static_Data::getNpcInfo($npcId);
        if(empty($npcInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }

        //获取玩家圣诞大战券数量
        $hasItemNum = M('User_PlayerBag')->getItemNum($args['cost_item_id']);
        if($hasItemNum < $num) {
            E(Constant_Status::ITEM_NOT_ENOUGH);
        }

        //--1.扣除圣诞大战券
        $exchange = array();
        tt_cost_to_exchange(array(array(Constant_Param::AWARD_TYPE_ITEM, $args['cost_item_id'], $num)), $exchange);

        $expireTime = $activityInfo['reward_end_time'] - tt_time() + 86400 * 7;

        $playerStr = implode(':', array($this->uid, $this->serverId));
        //玩家信息存到跨服
        $playerInfo = M('User_Fight')->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);
        $this->redis->addPlayerInfo($activityId, $activityInfo['batch_no'], $serverGroupStr, $playerStr, json_encode($playerInfo), $expireTime);

        //时间戳排序
        $timeScore = tt_rank_decimal($nowTime);
        //增加玩家阵营投票数(一个道具增加一点人气值) 榜单
        //玩家单个阵容投票次数
        $playerChristmasInfo = $this->redis->getPlayerActivityChristmas($activityId, $activityInfo['batch_no'], $this->uid, $npcId, array('num'));
        $playerCampScore = (int)$playerChristmasInfo['num'] + $num + $timeScore;
        $this->redis->addPlayerActivityChristmasCampScore($activityId, $activityInfo['batch_no'], $serverGroupStr, $playerStr, $npcId, $playerCampScore, $expireTime);
        //增加玩家总投票数(一个道具增加一点人气值) 榜单
        $playerChristmasAllInfo = $this->redis->getPlayerActivityChristmas($activityId, $activityInfo['batch_no'], $this->uid, 0, array('num'));
        $playerAllScore = (int)$playerChristmasAllInfo['num'] + $num + $timeScore;
        $this->redis->addPlayerActivityChristmasCampScore($activityId, $activityInfo['batch_no'], $serverGroupStr, $playerStr, 0, $playerAllScore, $expireTime);
        //增加阵营总投票数
        $campScore = $this->redis->getActivityChristmasCampScore($activityId, $activityInfo['batch_no'], $serverGroupStr, $npcId);
        $campScore = $campScore + $num + $timeScore;
        $this->redis->addActivityChristmasCampScore($activityId, $activityInfo['batch_no'], $serverGroupStr, $npcId, $campScore, $expireTime);

        //参数配置 投票数转化战力比例
//        if(empty($args['ability_ratio'])) {
//            E(Constant_Status::CONFIG_ERROR);
//        }
        //阵营总投票数
//        $addNpcAbility = intval(bcdiv((int)$campScore, $args['ability_ratio']));
//        //添加阵营增加战力
//        $this->redis->addActivityChristmasCampAbility($activityId, $activityInfo['batch_no'], $serverGroupStr, $npcId, $addNpcAbility, $expireTime);

        if(!in_array($npcId, array($christmasInfo['host_npc_id'], $christmasInfo['guest_npc_id']))) {
            E(Constant_Status::PARAM_ERROR);
        }
        if($christmasInfo['host_npc_id'] == $npcId) {
            $rewardDetailId = $christmasInfo['host_reward_detail_id'];
        } else {
            $rewardDetailId = $christmasInfo['guest_reward_detail_id'];
        }
        $staticRewardDetail = Static_Data::getRewardDetailInfo($rewardDetailId);
        tt_reward_to_exchange($staticRewardDetail['awards'], $exchange, $num);
        $exchangeResult = M('User_Player')->exchange($exchange);

        //玩家个人阵营投票
        $this->redis->addPlayerActivityChristmas($activityId, $activityInfo['batch_no'], $this->uid, $npcId, array('num' => $num), $this->playerExpireTime);
        //玩家个人总投票
        $this->redis->addPlayerActivityChristmas($activityId, $activityInfo['batch_no'], $this->uid, 0, array('num' => $num), $this->playerExpireTime);

        //跨服入库投票详情
        $id = $this->redis->getNewActivityChristmasDetailId();
        //玩家个人阵营投票
        $detailInfo = array(
            'activity_id' => $activityId,
            'batch_no' => $activityInfo['batch_no'],
            'server_id' => $this->serverId,
            'player_id' => $this->uid,
            'christmas_id' => $christmasId,
            'npc_id' => $npcId,
            'num' => $num,
            'reward' => json_encode($staticRewardDetail['awards']),
            'create_time' => $nowTime,
        );
        $this->redis->addPlayerActivityChristmasDetail($id, $detailInfo, $expireTime);

        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('cost_num' => $num));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);
        return array(
            'exchange' => $exchangeResult,
        );

    }

    /**
     * 获取球队排行
     * @param $activityId
     * @param int $npcId
     * @return array
     * @throws Exception
     */
    public function christmasRankList($activityId, $npcId = 0) {
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_CHRISTMAS, 'reward_end_time');

        //获取跨服组ID
        $serverGroupStr = $this->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);

        //参数配置 投票数转化战力比例
        $args = json_decode($activityInfo['arg'], true);
        if(empty($npcId)) {
            $minRankScore = $args['all_min_rank_score'] ?? 0;
        } else {
            $minRankScore = $args['min_rank_score'] ?? 0;
        }
        $rankKey = $this->redis->getRankKey($activityId, $activityInfo['batch_no'], $serverGroupStr, $npcId);


        return $this->getRankRewardList($activityId, $activityInfo['batch_no'], $serverGroupStr, Constant_Param::RANK_REWARD_TYPE_ACTIVITY_CHRISTMAS, $npcId, $rankKey, $minRankScore);
    }

    /**
     * 排行奖励列表（基础奖励+排行奖励）
     * @param $activityId
     * @param $batchNo
     * @param $serverGroupStr
     * @param $rankRewardType
     * @param $rankRewardSubType
     * @param $rankKey
     * @param int $minRankScore 最低上榜积分
     * @param array $timeLimits 上榜名次最小次数限制
     * @return array
     * @throws Exception
     */
    protected function getRankRewardList($activityId, $batchNo, $serverGroupStr, $rankRewardType, $rankRewardSubType, $rankKey, $minRankScore, $timeLimits = []) {
        //玩家ID:玩家serverId
        $currentPlayerStr = implode(':', array($this->uid, $this->serverId));
        $scoreLimits = [];
        foreach ($timeLimits as $limit) {
            for($i = $limit['min_rank']; $i <= $limit['max_rank']; $i++) {
                $scoreLimits[$i] = $limit['num'];
            }
        }
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['is_new_template'])){
            $staticRankRewardList = Static_Data::getRankRewardList($rankRewardType, $rankRewardSubType);
        }else{
            $staticRankRewardList = Static_Data::getRankRewardListByExtra($rankRewardType, $rankRewardSubType, $activityId);
        }

        $baseRewardDetail = $rankRewardList = [];
        $isBaseReward = false;
        $maxRank = 0;
        if(!empty($staticRankRewardList)) {
            foreach ($staticRankRewardList as $rankReward) {
                $rewardDetail = Static_Data::getRewardDetailInfo($rankReward['reward_detail_id']);
                if($rankReward['min_rank'] == 0) {
                    $baseRewardDetail = $rewardDetail;
                    $isBaseReward = true;
                } else {
                    if($rankReward['max_rank'] > $maxRank) {
                        $maxRank = $rankReward['max_rank'];
                    }
                    for($i = $rankReward['min_rank']; $i <= $rankReward['max_rank']; $i++) {
                        $rankRewardList[$i] = ['id' => $rankReward['reward_detail_id'], 'rewards' => $rewardDetail];
                        if(empty($scoreLimits[$i]) && !empty($rankReward['limit_num'])) {
                            $scoreLimits[$i] = $rankReward['limit_num'];
                        }
                    }
                }
            }
	        //获取排行最小限制
            $rankLimitList = array_values($scoreLimits);
            sort($rankLimitList);
            $minRankScore = current($rankLimitList);
        } else {
            //如果没有配置奖励,则展示前100
            $maxRank = 100;
            $rankReward = array('id' => 0, 'rewards' => []);
            for($i = 1; $i <= $maxRank; $i++) {
                $rankRewardList[$i] = $rankReward;
                $scoreLimits[$i] = $minRankScore;
            }
        }
        $rankList = $this->redis->zRevRange($rankKey, 0, count($rankRewardList) - 1);
        $myScore = (int)($rankList[$currentPlayerStr] ?? 0);
        $list = $rankPlayerList = $playerRankList = [];
        foreach ($rankRewardList as $rank => $rankReward) {
            $intScore = $scoreLimits[$rank] ?? $minRankScore;
            $minScore = $scoreLimits[$rank] ?? 0;
            $currentScore = $rankList ? (int)current($rankList) : 0;
            if($currentScore >= $minScore) {
                $intScore = $currentScore;
                foreach ($rankList as $playerStr => $score) {
                    $playerRankList[$playerStr] = $rank;
                    $rankPlayerList[$rank] = $playerStr;
                    unset($rankList[$playerStr]);
                    break;
                }
            }

            $list[] = [
                'score' => $intScore,
                'rank' => $rank,
                'reward_detail_id' => $rankReward['id'],
                'reward_detail' => $rankReward['rewards'],
            ];
        }

        $playerInfo = [];
        if (!isset($playerRankList[$currentPlayerStr])) {
            $playerRankList[$currentPlayerStr] = 0;
            $rankPlayerList[0] = $currentPlayerStr;
        }

        foreach ($list as &$item) {
            $itemPlayerInfo = [];
            if (!empty($rankPlayerList[$item['rank']])) {
                //玩家信息列表
                $itemPlayerInfo = $this->redis->getPlayerInfoList($activityId, $batchNo, $serverGroupStr, $rankPlayerList[$item['rank']]);
                if ($rankPlayerList[$item['rank']] == $currentPlayerStr) {
                    $playerInfo = $itemPlayerInfo;
                }
            }
            $item['player_info'] = $itemPlayerInfo;
        }


        if (!$playerInfo) {
            $playerInfo = M('User_Fight')->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);
        }

        //获取当前玩家的排名
        $playerRank = $playerRankList[$currentPlayerStr];
        $myRank = [
            'player_info' => $playerInfo,
            'rank' => $playerRank,
            'score' => $myScore ?: (int)$this->redis->zScore($rankKey, $currentPlayerStr),
        ];

        return [
            'base_reward_detail' => $baseRewardDetail,
            'rank_list' => $list,
            'my_rank' => $myRank,
            'min_score' => $minRankScore,
            'base_rank' => $isBaseReward && $maxRank ? $maxRank : 0,
        ];
    }

    /**
     * 积分奖励列表
     * @param $activityId
     * @param $npcId
     * @param $type
     * @return array
     * @throws Exception
     */
    public function christmasScoreRewardList($activityId, $npcId, $type){
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_CHRISTMAS, 'reward_end_time');

        $rewardList = Static_Data::getActivityChristmasPointsRewardList($npcId, $type, $activityInfo['batch_no']);
        if(empty($rewardList)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取跨服组ID
        $serverGroupStr = $this->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);
        $list = array();

        $playerStr = implode(':', array($this->uid, $this->serverId));

        //玩家
        $playerChristmasInfo = $this->redis->getPlayerActivityChristmas($activityId, $activityInfo['batch_no'], $this->uid, $npcId, array('score_reward'));

        //领奖状态
        $rewardIds = !empty($playerChristmasInfo['score_reward'])?json_decode($playerChristmasInfo['score_reward'], true):array();

        //个人
        $personalScore = $score = $this->redis->getPlayerActivityChristmasCampScore($activityId, $activityInfo['batch_no'], $serverGroupStr, $playerStr, $npcId);
        if($type == self::CAMP_TYPE) {
            $score = $this->redis->getActivityChristmasCampScore($activityId, $activityInfo['batch_no'], $serverGroupStr, $npcId);
        }

        foreach ($rewardList as $pointsId) {
            $pointsInfo = Static_Data::getActivityChristmasPointsRewardInfo($pointsId);
            $rewardDetail = Static_Data::getRewardDetailInfo($pointsInfo['reward_detail_id']);
            //领取状态 0未达成 1可领取 2已领取
            $state = 0;
            if(!empty($rewardIds[$pointsId])) {
                $state = 2;
            } else {
                if($score >= $pointsInfo['num'] && $personalScore >= $pointsInfo['extra_num']) {
                    $state = 1;
                }
            }

            $list[] = array(
                'id' => $pointsId,
                'score' => $pointsInfo['num'],
                'reward_list' => tt_get_view_rewards($rewardDetail['awards']),
                'state' => $state,
                'extra_num' => $pointsInfo['extra_num'],
            );
        }

        //获取红点
        list($flag, $flagListArr) = $this->activityChristmasPointsRed($activityInfo, array('red_detail' => 1));

        $result = array(
            'score' => $score,
            'player_score' => $personalScore,
            'list' => $list,
            'red_list' => $flagListArr,
        );
        return $result;
    }

    /**
     * 领取积分奖励
     * @param $activityId
     * @param $pointsId
     * @return array
     * @throws Exception
     */
    public function receiveChristmasPointsReward($activityId, $pointsId){
        $this->addLock();
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_CHRISTMAS, 'reward_end_time');

        $pointsInfo = Static_Data::getActivityChristmasPointsRewardInfo($pointsId);
        if(empty($pointsInfo['num'])){
            E(Constant_Status::PARAM_ERROR);
        }

        //玩家
        $playerChristmasInfo = $this->redis->getPlayerActivityChristmas($activityId, $activityInfo['batch_no'], $this->uid, $pointsInfo['npc_id'], array('num', 'score_reward'));

        //领奖状态
        $rewardIds = !empty($playerChristmasInfo['score_reward'])?json_decode($playerChristmasInfo['score_reward'], true):array();
        //奖励已领取
        if(!empty($rewardIds[$pointsId])){
            E(Constant_Status::ACTIVITY_REWARD_RECEIVED);
        }

        $playerScore = (int)$playerChristmasInfo['num'];
        if($pointsInfo['type'] == self::CAMP_TYPE) {
            //阵营
            //获取跨服组ID
            $serverGroupStr = $this->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);
            $score = $this->redis->getActivityChristmasCampScore($activityId, $activityInfo['batch_no'], $serverGroupStr, $pointsInfo['npc_id']);
        } else {
            $score = $playerScore;
        }

        //积分不足
        if($score < $pointsInfo['num'] || $playerScore < $pointsInfo['extra_num']){
            E(Constant_Status::ACTIVITY_NOT_ENOUGH);
        }
        $exchange = array();
        $staticRewardDetail = Static_Data::getRewardDetailInfo($pointsInfo['reward_detail_id']);
        tt_reward_to_exchange($staticRewardDetail['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        $rewardIds[$pointsId] = $score;
        $this->redis->addPlayerActivityChristmas($activityId, $activityInfo['batch_no'], $this->uid, $pointsInfo['npc_id'], array('score_reward'=>json_encode($rewardIds)), $this->playerExpireTime);

        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('points_id' => $pointsId));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);
        $result = array(
            'exchange' => $exchangeResult,
        );
        return $result;
    }

    /**
     *圣诞大战大战发奖
     * @return bool
     * @throws Exception
     */
    public function cronActivityChristmasRankReward() {
        $nowTime = tt_time();
        //判断当前区是否
        $serverList = Static_Data::getOpenServerList();
        foreach ($serverList as $serverInfo) {
            //获取活动详情
            $activityList = Static_Data::getTypeLastFinishActivity($serverInfo['id'], Constant_Param::ACTIVITY_CHRISTMAS);
            if (!$activityList) {
                continue;
            }

            foreach ($activityList as $activityInfo) {
                $serverGroupStr = $this->getActivityServerGroupId($activityInfo['server_group_ids'], $serverInfo['id']);

                $christmasNpcList = Static_Data::getActivityChristmasNpcList($activityInfo['id']);
                if(empty($christmasNpcList)) {
                    continue;
                }
                //总榜
                $christmasNpcList[0] = 'isALL';
                $batchNo = date('Ymd', $activityInfo['start_time']);
                foreach ($christmasNpcList as $npcId => $scoreImage) {
                    if(empty($activityInfo['is_new_template'])){
                        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_ACTIVITY_CHRISTMAS, $npcId);
                    }else{
                        $staticRankRewardList = Static_Data::getRankRewardListByExtra(Constant_Param::RANK_REWARD_TYPE_ACTIVITY_CHRISTMAS, $npcId, $activityInfo['id']);
                    }
                    if(empty($staticRankRewardList)) {
                        continue;
                    }
                    list($rankRewardList, $messageList, $scoreLimits, $baseMessageId) = M('User_Rank')->getRankRewardList($staticRankRewardList);
                    $lastRankReward = end($staticRankRewardList);
                    //活动已结束1小时后发放奖励
                    if($nowTime - 3600 < $activityInfo['end_time']) {
                        continue;
                    }

                    //只能活动结束后，超过1天则不执行
                    if($nowTime > $activityInfo['end_time'] + 86400) {
                        continue;
                    }

                    //当天只能执行一次,加锁处理

                    $lockKey = tt_create_rkey(['LOCK_ACTIVITY_CHRISTMAS_REWARD', $serverInfo['id'], $activityInfo['id'], $batchNo, $npcId]);
                    $lockResult = $this->addLock($lockKey, 86400 * 2, false);
                    if(!$lockResult) {
                        continue;
                    }

                    //参数配置 投票数转化战力比例
                    $rankKey = $this->redis->getRankKey($activityInfo['id'], $batchNo, $serverGroupStr, $npcId);

                    $rankList = $this->redis->zRevRange($rankKey, 0, $lastRankReward['max_rank'] - 1, true);
                    foreach ($rankList as $playerStr => $score) {

                        list($playerId, $serverId) = explode(':', $playerStr);
                        //玩家已有的值
                        $intScore = (int)$score;
                        foreach ($rankRewardList as $rank => $rankMessageId){
                            unset($rankRewardList[$rank]);
                            //对应名次的限制条件
                            $rankLimitNum = !empty($scoreLimits[$rank]) ? $scoreLimits[$rank] : 0;
                            //上榜的玩家才有额外奖励(并且积分要大于系统配置的限制次数)
                            if ($intScore >= $rankLimitNum){
                                //判断是否是当前服务器玩家
                                if($serverId == $serverInfo['id']) {
                                    $messageIds = [$rankMessageId];
                                    if ($baseMessageId) {
                                        $messageIds[] = $baseMessageId;
                                    }
                                    M('User_Message')->setPlayerId($playerId);
                                    foreach ($messageIds as $messageId) {
                                        $message = $messageList[$messageId];
                                        //发送邮件
                                        M('User_Message')->createPlayerMessage($message);
                                        Redis()->commitMulti();
                                    }
                                }
                                break;
                            }
                        }
                    }

                    Redis()->commitMulti();
                }

            }
        }
        return true;
    }

    /**
     * 比赛数据对比(战前比赛详情)
     * @param $matchId
     * @return array
     */
    public function ActivityChristmasMatchDiff($matchId) {
        $matchInfo = $this->redis->getMatchInfo($matchId, ['host_id', 'guest_id', 'season_id', 'status', 'start_time']);
        if (!$matchInfo['season_id'] || !$matchInfo['host_id'] || !$matchInfo['guest_id']) {
            E(Constant_Status::PARAM_ERROR);
        }
        $christmasInfo = Static_Data::getActivityChristmasInfo($this->serverId, $matchInfo['season_id']);
        if(empty($christmasInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $activityInfo = $this->getActivityInfo($christmasInfo['activity_id']);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_CHRISTMAS, 'reward_end_time');

        //获取跨服组ID
//        $serverGroupStr = $this->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);

        //阵营投票战力列表
//        $campAbilityList = $this->redis->getActivityChristmasCampAbility($activityInfo['id'], $activityInfo['batch_no'], $serverGroupStr);
        $npcIds = [$matchInfo['host_id'], $matchInfo['guest_id']];
        $showTeamInfoList = $tacticList = [];
        foreach ($npcIds as $npcId) {
            $staticNpcInfo = Static_Data::getNpcInfo($npcId);
            foreach (['offense_tactic' => Model_User_Season::DATA_STATIC_TYPE2, 'defense_tactic' => Model_User_Season::DATA_STATIC_TYPE3] as $tacticType => $type) {
                $tacticList[$npcId][$type] = $staticNpcInfo[$tacticType];
            }
            //阵营总投票数
//            $addAttrNum = $campAbilityList[$npcId] ?? 0;
//            $npcLineup = M('User_Lineup')->getNPCLineup($npcId, [], $addAttrNum);

            $npcLineup = M('User_Lineup')->getNPCLineup($npcId);
            $showTeamInfoList[$npcId] = M('User_Fight')->showNpcInfo($npcId, 0, [
                'lineup_cards' => $npcLineup['list'],
                'ability' => $npcLineup['ability'],
                'tactics' => $tacticList[$npcId],
            ]);
        }

        $result = [
            'fight_type' => Model_User_Fight::FIGHT_TYPE_ACTIVITY_CHRISTMAS,
            'fight_stage' => $matchInfo['season_id'],
            'start_time' => $matchInfo['start_time'],
            'host' => $showTeamInfoList[$matchInfo['host_id']],
            'guest' => $showTeamInfoList[$matchInfo['guest_id']],
        ];

        return $result;
    }

    /**
     * 贡献值奖励红点
     * @param $activityInfo
     * @param array $info
     * @return array
     * @throws Exception
     */
    public function activityChristmasPointsRed($activityInfo, $info = array()){
        $flag = 0;
        $flagList = array();
        //获取玩家圣诞大战券数量
        $args = json_decode($activityInfo['arg'], true);
        $hasItemNum = M('User_PlayerBag')->getItemNum($args['cost_item_id']);
        if(empty($info['red_detail'])) {
            $costNum = $info['cost_num'] ?? 0;
            if($hasItemNum - $costNum > 0) {
                return array(1, $flagList);
            }
        }
        $npcIdList = Static_Data::getActivityChristmasNpcList($activityInfo['id']);
        foreach (array(self::CAMP_TYPE, self::PERSONAL_TYPE) as $type) {
            foreach ($npcIdList as $npcId => $scoreImage) {
                $flagList[$type][$npcId] = 0;
                $rewardList = Static_Data::getActivityChristmasPointsRewardList($npcId, $type, $activityInfo['batch_no']);
                if(empty($rewardList)){
                    continue;
                }

                //获取跨服组ID
                $serverGroupStr = $this->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);

                $playerStr = implode(':', array($this->uid, $this->serverId));

                //玩家
                $playerChristmasInfo = $this->redis->getPlayerActivityChristmas($activityInfo['id'], $activityInfo['batch_no'], $this->uid, $npcId, array('score_reward'));

                //领奖状态
                $rewardIds = !empty($playerChristmasInfo['score_reward'])?json_decode($playerChristmasInfo['score_reward'], true):array();

                //个人
                $personalScore = $score = $this->redis->getPlayerActivityChristmasCampScore($activityInfo['id'], $activityInfo['batch_no'], $serverGroupStr, $playerStr, $npcId);
                if($type == self::CAMP_TYPE) {
                    $score = $this->redis->getActivityChristmasCampScore($activityInfo['id'], $activityInfo['batch_no'], $serverGroupStr, $npcId);
                }

                foreach ($rewardList as $pointsId) {
                    if(!empty($info['points_id']) && $info['points_id'] == $pointsId) {
                        continue;
                    }
                    $pointsInfo = Static_Data::getActivityChristmasPointsRewardInfo($pointsId);
                    if(!empty($rewardIds[$pointsId])) {
                        continue;
                    }
                    if(!empty($info['red_detail'])) {
                        if(!empty($flagList[$type][$npcId])) {
                            break;
                        }
                        if($score >= $pointsInfo['num'] && $personalScore >= $pointsInfo['extra_num']) {
                            $flagList[$type][$npcId] = 1;
                            $flag = 1;
                        }
                    } else {
                        if($score >= $pointsInfo['num'] && $personalScore >= $pointsInfo['extra_num']) {
                            $flag = 1;
                            break 3;
                        }
                    }
                }
            }
        }
        return array($flag, $flagList);
    }

    /**
     * GM查询排行
     * @param $activityInfo
     * @param $serverId
     * @param $npcId
     * @return array
     * @throws Exception
     */
    public function getRankListGM($activityInfo, $serverId, $npcId = 0) {
        $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);
        //获取跨服组ID
        $serverGroupStr = $this->getActivityServerGroupId($activityInfo['server_group_ids'], $serverId);

        //参数配置 投票数转化战力比例
        $args = json_decode($activityInfo['arg'], true);
        if(empty($npcId)) {
            $minRankScore = $args['all_min_rank_score'] ?? 0;
        } else {
            $minRankScore = $args['min_rank_score'] ?? 0;
        }
        $rankKey = $this->redis->getRankKey($activityInfo['id'], $activityInfo['batch_no'], $serverGroupStr, $npcId);
        $list = $this->getRankRewardList($activityInfo['id'], $activityInfo['batch_no'], $serverGroupStr, Constant_Param::RANK_REWARD_TYPE_ACTIVITY_CHRISTMAS, $npcId, $rankKey, $minRankScore);
        return $list['rank_list'];
    }
}
