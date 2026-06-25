<?php
class Model_User_ActivityTeamDefense extends Model_User_Activity {

    /**
     * 榜单列表
     */
    const TEAM_DEFENSE_LIST = array(
        Constant_Param::RANK_REWARD_TYPE_TEAM_DEFENSE_STAGE_SCORE,
        Constant_Param::RANK_REWARD_TYPE_TEAM_DEFENSE_STAGE_WIN_NUM,
        Constant_Param::RANK_REWARD_TYPE_TEAM_DEFENSE_STAGE_LEVEL_RANK,
    );

    // 冷却宝箱时间消耗
    const COOLING_COST_NUM = 1;
    //升级消耗
    const UPGRADE_COST_NUM = 2;
    //购买体力消耗
    const BUY_COST_NUM = 3;

    //可以快速挑战的战力差
    const FAST_FIGHT_ABILITY_DIFF = 10;

    private $redis;
    public function __construct(){
        parent::__construct();
        $this->redis = Redis('ActivityTeamDefense');
    }

    /**
     * 球队保卫首页
     * @param $activityId
     * @return array|bool|int|string
     */
    public function getTeamDefenseIndex($activityId) {
        //活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        //活动时间检查
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE, 'reward_end_time');
        $batchNo = $activityInfo['batch_no'];

        $args = json_decode($activityInfo['arg'], true);
        //支持球队类型
        if(empty($args) || empty($args['team'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        //获取玩家阵容ID
        $lineupId = M("User_Lineup")->getActivityLineupIdByType($this->uid, $activityId, $batchNo, Model_User_Lineup::LINEUP_TYPE_TEAM_DEFENSE);
        $canJoin = 0;
        if(!empty($lineupId)) {
            $lineupInfo = M('User_Lineup')->getLineupInfo($lineupId);
            if(!empty($lineupInfo['lineup_cards'])) {
                $filterLineup = array_filter($lineupInfo['lineup_cards']);
                if(count($filterLineup) >= Model_User_Lineup::MAX_POS) {
                    $canJoin = 1;
                }
            }
        }

        return array(
            'can_join' => $canJoin,
            'lineup_id' => (int)$lineupId,
            'content' => $activityInfo['content'],
        );

    }

    /**
     * 19球队保卫积分奖励 20开启宝箱数量
     * @param $activityInfo
     * @param $batchNo
     * @param $type
     * @return array[]
     * @throws Exception
     */
    public function getTeamDefensePlayerScoreReward($activityInfo, $batchNo, $type) {
        $activityId = $activityInfo['id'];
        $pointsRewardList = Static_Data::getPointsRewardList($type, $activityInfo['is_new_template'] ? 1 : $batchNo);
        //获取玩家积分数
        $playerTeamDefenseInfo = $this->redis->getPlayerTeamDefenseInfo($activityId, $batchNo, $this->uid, array('score', 'open_box_num', 'cost_score'));
        if($type == Constant_Param::ACTIVITY_TEAM_DEFENSE_SCORE_TYPE) {
            $playerScore = $playerTeamDefenseInfo['score'] - $playerTeamDefenseInfo['cost_score'];
        } else {
            $playerScore = $playerTeamDefenseInfo['open_box_num'] ?? 0;
        }

        $nextRewardInfo = array();
        foreach ($pointsRewardList as $pointsRewardId) {
            $pointsRewardInfo = Static_Data::getPointsRewardInfo($pointsRewardId);
            $rewardInfo = Static_Data::getRewardDetailInfo($pointsRewardInfo['reward_detail_id']);
            if(!empty($rewardInfo)){
                $pointsRewardInfo['reward_info'] = tt_get_view_rewards($rewardInfo['awards']);
            }
            $pointsRewardInfo['can_receive'] = 0;
            $pointsRewardInfo['player_score'] = $playerScore;
            $receivedNum = $this->redis->hasRewardDefenseReceived($activityId, $batchNo, $this->uid, $pointsRewardId);
            if($type == Constant_Param::ACTIVITY_TEAM_DEFENSE_SCORE_TYPE) {
                if(!empty($pointsRewardInfo['limit_times']) && $receivedNum >= $pointsRewardInfo['limit_times']) {
                    continue;
                }
            } else {
                if(!empty($receivedNum)) {
                    continue;
                }
            }
            if($playerScore >= $pointsRewardInfo['num']) {
                $pointsRewardInfo['can_receive'] = 1;
            }

            $nextRewardInfo = $pointsRewardInfo;
            break;
        }
        return array($nextRewardInfo);
    }

    /**
     * 获取积分奖励列表
     * @param $activityId
     * @param $type 19 积分 20 开宝箱数量
     * @return array|int
     */
    public function getTeamDefensePointsRewardList($activityId, $type) {
        //活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        //活动时间检查
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE, 'reward_end_time');
        $batchNo = $activityInfo['batch_no'];
        $pointsRewardList = Static_Data::getPointsRewardList($type, $activityInfo['is_new_template'] ? 1 : $batchNo);
        //获取玩家积分数
        $playerTeamDefenseInfo = $this->redis->getPlayerTeamDefenseInfo($activityId, $batchNo, $this->uid, array('score', 'open_box_num', 'cost_score'));
        if($type == Constant_Param::ACTIVITY_TEAM_DEFENSE_SCORE_TYPE) {
            $playerScore = $playerTeamDefenseInfo['score'] - $playerTeamDefenseInfo['cost_score'] ?? 0;
        } else {
            $playerScore = $playerTeamDefenseInfo['open_box_num'] ?? 0;
        }
        $rewardList = array();
        foreach ($pointsRewardList as $pointsRewardId) {
            $pointsRewardInfo = Static_Data::getPointsRewardInfo($pointsRewardId);
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($pointsRewardInfo['reward_detail_id']);
            $pointsRewardInfo['reward_info'] = tt_get_view_rewards($rewardDetailInfo['awards']);
            $pointsRewardInfo['can_receive'] = 0;
            $receivedNum = $this->redis->hasRewardDefenseReceived($activityId, $batchNo, $this->uid, $pointsRewardId);
            $pointsRewardInfo['received_num'] = $receivedNum;

            if($type == Constant_Param::ACTIVITY_TEAM_DEFENSE_SCORE_TYPE) {
                if(!empty($pointsRewardInfo['limit_times'])) {
                    if($receivedNum >= $pointsRewardInfo['limit_times']) {
                        $pointsRewardInfo['can_receive'] = 2;
                    } else {
                        if($playerScore >= $pointsRewardInfo['num']) {
                            $pointsRewardInfo['can_receive'] = 1;
                        }
                    }
                } else {
                    if($playerScore >= $pointsRewardInfo['num']) {
                        $pointsRewardInfo['can_receive'] = 1;
                    }
                }
            } else {
                if(!empty($receivedNum)) {
                    $pointsRewardInfo['can_receive'] = 2;
                } else {
                    if($playerScore >= $pointsRewardInfo['num']) {
                        $pointsRewardInfo['can_receive'] = 1;
                    }
                }
            }

            $rewardList[] = $pointsRewardInfo;
        }

        return array(
            'reward_list' => $rewardList,
            'player_score' => $playerScore,
        );
    }

    /**
     * 领取球队保卫战积分 等级奖励
     * @param $activityId
     * @param $pointsRewardId
     * @param $num
     * @return array
     * @throws Exception
     */
    public function receivedDefenseScoreReward($activityId, $pointsRewardId, $num) {
        $this->addLock();
        $now = tt_time();
        //活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        //活动时间检查
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE, 'reward_end_time');
        $batchNo = $activityInfo['batch_no'];

        //获取领奖奖项详情
        $pointsRewardInfo = Static_Data::getPointsRewardInfo($pointsRewardId);
        if(empty($pointsRewardInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }

        //获取玩家积分数
        $playerTeamDefenseInfo = $this->redis->getPlayerTeamDefenseInfo($activityId, $batchNo, $this->uid, array('score', 'open_box_num', 'cost_score'));
        //获取玩家是否领奖
        $receivedNum = $this->redis->hasRewardDefenseReceived($activityId, $batchNo, $this->uid, $pointsRewardId);
        if($pointsRewardInfo['type'] == Constant_Param::ACTIVITY_TEAM_DEFENSE_SCORE_TYPE) {
            if(!empty($pointsRewardInfo['limit_times']) && $receivedNum + $num > $pointsRewardInfo['limit_times']) {
                E(Constant_Status::ACTIVITY_REWARD_NOT_FINISH);
            }
            $playerScore = $playerTeamDefenseInfo['score'] - $playerTeamDefenseInfo['cost_score'];
        } else {
            if(!empty($receivedNum)) {
                E(Constant_Status::REWARD_HAS_DRAW);
            }
            $playerScore = $playerTeamDefenseInfo['open_box_num'];
        }

        if($playerScore < $pointsRewardInfo['num'] * $num) {
            E(Constant_Status::ACTIVITY_REWARD_NOT_FINISH);
        }

        //发奖
        $exchange = array();
        $rewardList = Static_Data::getRewardDetailInfo($pointsRewardInfo['reward_detail_id']);
        tt_reward_to_exchange($rewardList['awards'], $exchange, $num);
        $exchangeResult = M("User_Player")->exchange($exchange);

        //添加领取记录
        $this->redis->setPlayerDefenseReceivedReward($activityId, $batchNo, $this->uid, $pointsRewardId, array('num' => $num, 'create_time' => $now), $this->playerExpireTime);
        if($pointsRewardInfo['type'] == Constant_Param::ACTIVITY_TEAM_DEFENSE_SCORE_TYPE) {
            //记录玩家总的消耗积分
            $this->redis->setPlayerTeamDefenseInfo($activityId, $batchNo, $this->uid, array('cost_score' => $pointsRewardInfo['num'] * $num), $this->playerExpireTime);
        }
        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('points_reward_id' => $pointsRewardId));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);
        return array(
            'exchange' => $exchangeResult,
        );

    }

    /**
     * 球队保卫赛程首页
     * @param $activityId
     * @return array|int
     */
    public function getTeamDefenseStageIndex($activityId) {
        //活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        //活动时间检查
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE, 'reward_end_time');
        $batchNo = $activityInfo['batch_no'];

        $args = json_decode($activityInfo['arg'], true);
        //支持球队类型
        if(empty($args) || empty($args['team'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        //获取玩家阵容ID
        $playerTeamDefenseInfo = $this->initPlayerTeamDefenseInfo($activityId, $batchNo);
        if(empty($playerTeamDefenseInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TEAM_DEFENSE_CONFIG, true);
        if (empty($config)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $nowTime = tt_time();
        //首次写入玩家VIP体力
        $playerChallengeDateInfo = $this->redis->getPlayerChallengeDateInfo($activityId, $batchNo, $this->uid); // 玩家挑战次数
        $vipNum = $this->_getVipConfig(Model_User_VipPrivilege::VIP_TYPE_TEAM_DEFENSE_FREE_NUM, $this->uid);
        if(!isset($playerChallengeDateInfo['num'])) {
            $this->redis->setPlayerChallengeDateInfo($activityId, $batchNo, array('num' => $vipNum, 'create_time' => $nowTime), $this->uid, $this->playerExpireTime);
            $playerChallengeDateInfo['num'] = $vipNum;
        }

        $teamDefenseStageList = Static_Data::getTeamDefenseStageList();

        $date = date('Ymd');
        $buyNum = $this->redis->getPlayerDateBuyList($activityId, $batchNo, $date, $this->uid);
		//剩余体力
        $playerSource['has_times'] = $playerChallengeDateInfo['num'];
        $playerSource['total_times'] = $vipNum;
        $playerSource['buy_num'] = $buyNum;

        $teamDefenseStageId = $playerTeamDefenseInfo['current_stage_id'];
        $isMaxLevel = $nextLevel = 0;
        if(empty($teamDefenseStageId)) {
            //获取球队保卫等级列表
            $teamDefenseLevelList = Static_Data::getTeamDefenseStageLevelList();
            $level = current($teamDefenseLevelList);
            $nextLevel = $level + 1;
        } else {
            $currentStageInfo = Static_Data::getTeamDefenseStageInfo($teamDefenseStageId);
            $level = $currentStageInfo['level'];
            if(!empty($currentStageInfo['next_stage_id'])) {
                $nextLevel = $level + 1;
            } else {
                $isMaxLevel = 1;
            }
        }

        $npcStageAbilityList = Static_Data::getTeamDefenseStageAbilityList();

        //获取npc阵容信息
        /** @var Model_User_Lineup $lineupModel */
        $lineupModel = M('User_Lineup');
        $currentStageInfo = Static_Data::getTeamDefenseStageInfo($playerTeamDefenseInfo['current_stage_id']);
        $npcLineupInfo = $lineupModel->getNPCLineup($currentStageInfo['npc_id'], [], $currentStageInfo['morale_ability']);
        $npcStageLineupInfo = $npcStageAbilityList[$playerTeamDefenseInfo['current_stage_id']];
        $npcStageLineupInfo = json_decode($npcStageLineupInfo, true);
        $npcLineupInfo['ability'] = $npcLineupInfo['original_ability'] = $npcStageLineupInfo['all_ability'];

        $stageList = array();
        $totalStageNum = count($teamDefenseStageList[$level]);
        $isEndNum = 0;
        foreach ($teamDefenseStageList[$level] as $stageId) {
            $stageInfo = Static_Data::getTeamDefenseStageInfo($stageId);
            $stageInfo['is_end'] = 0;
            $stageInfo['id'] = $stageId;
            if($playerTeamDefenseInfo['pre_stage_id'] >= $stageId) {
                $stageInfo['is_end'] = 1;
                $isEndNum ++;
            }
            $stageList[] = $stageInfo;
        }

        //获取当前等级最后一关的战力
        $levelLastStageId = end($teamDefenseStageList[$level]);

        if(empty($npcStageAbilityList[$levelLastStageId])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $lastNpcStageLineupInfo = $npcStageAbilityList[$levelLastStageId];
        $lastNpcStageLineupInfo = json_decode($lastNpcStageLineupInfo, true);


        //获取宝箱道具列表
        $teamDefenseItemList = Static_Data::getTeamDefenseItemList($activityId);
        $itemList = array();
        foreach ($teamDefenseItemList as $teamDefenseItemInfo) {
            $itemInfo = Static_Data::getItemInfo($teamDefenseItemInfo['item_id']);
            $itemInfo['has_num'] = M('User_PlayerBag')->getItemNum($teamDefenseItemInfo['item_id']);
            $openBoxTime = $this->redis->getPlayerOpenBoxTime($activityId, $batchNo, $this->uid, $teamDefenseItemInfo['type']);

            $itemInfo['cooling_time'] = $teamDefenseItemInfo['cooling_time'];
            $itemInfo['last_open_time'] = $openBoxTime;
            $itemInfo['defense_type'] = $teamDefenseItemInfo['type'];
            $itemList[] = $itemInfo;
        }

        //获取待领取奖励内容
        $rewardList = array();
        //19球队保卫积分奖励 20开启宝箱数量
        foreach(array('score_reward_info' => Constant_Param::ACTIVITY_TEAM_DEFENSE_SCORE_TYPE, 'open_box_num' => Constant_Param::ACTIVITY_TEAM_DEFENSE_OPEN_BOX_NUM_TYPE) as $key => $type) {
            $rewardList[$key] = $this->getTeamDefensePlayerScoreReward($activityInfo, $batchNo, $type);
        }

        //获取玩家阵容ID
        $lineupId = M("User_Lineup")->getActivityLineupIdByType($this->uid, $activityId, $batchNo, Model_User_Lineup::LINEUP_TYPE_TEAM_DEFENSE);
        //玩家阵容
        $lineupInfo = M('User_Lineup')->getLineupInfo($lineupId);
        if(empty($lineupInfo)){
            E(Constant_Status::LINEUP_NOT_EXIST);
        }
        //获取每日buff战力
        $dayBuffLineup = M('User_Lineup')->getDayBuffLineup($lineupId);
        $abilityDayBuff = $dayBuffLineup['ability'];
        //每日buff战力
        $lineupInfo['lineup_info']['ability_day_buff'] = !empty($abilityDayBuff) ? $abilityDayBuff : $lineupInfo['lineup_info']['ability'];

        if(!empty($lineupInfo['lineup_cards'])) {
            foreach ($lineupInfo['lineup_cards'] as $pos => &$lineupCardInfo) {
                //玩家位置升级详情
                $playerCardLevelInfo = $this->redis->getPlayerUpdateCards($activityId, $batchNo, $this->uid, $pos, array('level_id'));
                if (empty($playerCardLevelInfo['level_id'])) {
                    continue;
                }
                $currentLevelInfo = Static_Data::getTeamDefenseLevelInfo($playerCardLevelInfo['level_id']);

                $lineupCardInfo['pos_add_ability'] = $currentLevelInfo['ability'];

            }
        }

        //获取挂机红点
        $redList['hook_red'] = $this->getPlayerTeamDefenseHookRed($activityInfo);

        //获取卡牌可升级红点
        $redList['upgrade_cards_red'] = $this->getTeamDefenseCardsUpgradeRed($activityInfo);

        $result = array(
            'stage_list' => $stageList,
            'is_max_level' => $isMaxLevel,
            'next_level' => $nextLevel,
            'current_level' => $level,
            'item_info_list' => $itemList,
            'reward_list' => $rewardList,
            'lineup_info' => $lineupInfo,
//            'fight_report' => $fightReport,
//            'has_report' => $hasReport,
            'total_stage_num' => $totalStageNum,
            'is_end_num' => $isEndNum,
            'team_info' => $args['team'],
            'player_source' => $playerSource,
            'cost_buy_challenge_type' => $config['cost_buy_challenge_type'],
            'cost_buy_challenge_num' => $config['cost_buy_challenge_num'],
            'buy_challenge_max_num' => $config['buy_challenge_max_num'],
            'challenge_num' => $config['challenge_num'],
            'npc_lineup_info' => $npcLineupInfo,
            'red_list' => $redList,
            'content' => $activityInfo['content'],
            'end_time' => $activityInfo['end_time'],
            'is_skip' => $playerChallengeDateInfo['is_skip'] ?? 0,
            'last_level_npc_ability' => $lastNpcStageLineupInfo['all_ability'],
        );
        return $result;
    }

    /**
     * 球队保卫排行榜列表
     * @param $activityId
     * @param $type
     * @return array|bool|int
     */
    public function teamDefenseRankRewardList($activityId, $type) {
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE, 'reward_end_time');

        if(!in_array($type, self::TEAM_DEFENSE_LIST)) {
            E(Constant_Status::PARAM_ERROR);
        }

        //23 积分榜  24胜场榜 25等级榜
        $rankKey = $this->redis->getRankKey($this->serverId, $activityId, $activityInfo['batch_no'], $type);
        $result = $this->getRankList($type, 0, $rankKey, 0);
        $result['subtype'] = $activityInfo['is_new_template'] ? 1 : 0;
        return $result;
    }

    /**
     * 获取玩家等级奖励列表
     * @param $activityId
     * @return array|bool|int
     */
    public function getTeamDefenseLevelRewardList($activityId) {
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE, 'reward_end_time');
        $batchNo = $activityInfo['batch_no'];

        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_TEAM_DEFENSE_STAGE_LEVEL, $activityInfo['is_new_template'] ? 1 : 0);
        $playerTeamDefenseInfo = $this->redis->getPlayerTeamDefenseInfo($activityId, $batchNo, $this->uid);
        $levelRewardList = array();
        $playerTeamDefenseLevel = 0;
        if(!empty($playerTeamDefenseInfo['pre_stage_id'])) {
            $staticTeamDefenseStageInfo = Static_Data::getTeamDefenseStageInfo($playerTeamDefenseInfo['pre_stage_id']);
            $playerTeamDefenseLevel = $staticTeamDefenseStageInfo['level'];
        }
        foreach($staticRankRewardList as $rankRewardInfo) {
            $advanceRewardDetail = Static_Data::getRewardDetailInfo($rankRewardInfo['reward_detail_id']);
            $rankRewardInfo['reward_info'] = tt_get_view_rewards($advanceRewardDetail['awards']);
            $rankRewardInfo['current_reward'] = 0;
            if($playerTeamDefenseLevel >= $rankRewardInfo['min_rank'] && $playerTeamDefenseLevel <= $rankRewardInfo['max_rank']) {
                $rankRewardInfo['current_reward'] = 1;
            }
            $levelRewardList[] = $rankRewardInfo;
        }

        return array(
            'player_team_defense_level' => $playerTeamDefenseLevel,
            'rank_list' => $levelRewardList,
        );
    }

    /**
     * 球队保卫活动结束自动发奖(等级排行奖励)
     * @return bool
     */
    public function cronActivityTeamDefenseRankReward() {
        $nowTime = tt_time();
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TEAM_DEFENSE_CONFIG, true);
        if(empty($config)) {
            return false;
        }

        $baseMessageList = $messageList = $scoreLimits = $rankRewardList = [];
        foreach ([0, 1] as $subtype) {
            $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_TEAM_DEFENSE_STAGE_LEVEL_RANK, $subtype);
            if(empty($staticRankRewardList)) {
                continue;
            }

            foreach ($staticRankRewardList as $rankReward) {
                if($rankReward['min_rank'] > 0) {
                    for($i = $rankReward['min_rank']; $i <= $rankReward['max_rank']; $i++) {
                        $rankRewardList[$subtype][$i] = $rankReward['message_id'];
                        if(!empty($rankReward['limit_num'])) {
                            $scoreLimits[$subtype][$i] = $rankReward['limit_num'];
                        }
                    }
                } else {
                    //基础邮件奖励
                    $baseMessageList[$subtype] = $rankReward['message_id'];
                }

                if (!isset($messageList[$rankReward['message_id']])) {
                    $messageList[$rankReward['message_id']] = Static_Data::getMessageById($rankReward['message_id']);
                }
            }
        }

        $serverList = Static_Data::getOpenServerList();
        foreach ($serverList as $serverInfo) {
            //获取活动详情
            $activityList = Static_Data::getTypeLastFinishActivity($serverInfo['id'], Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE);
            if (!$activityList) {
                continue;
            }

            foreach ($activityList as $activityInfo) {
                //获取当前类型活动
                if(empty($activityInfo)) {
                    continue;
                }
                //活动已结束1小时后发放奖励
                if($nowTime - 3600 < $activityInfo['end_time']) {
                    continue;
                }

                //只能活动结束后，超过1天则不执行
                if($nowTime > $activityInfo['end_time'] + 86400) {
                    continue;
                }

                //当天只能执行一次,加锁处理
                $batchNo = date('Ymd', $activityInfo['start_time']);
                $lockKey = tt_create_rkey(array('LOCK_ACTIVITY_TEAM_DEFENSE_RANK_REWARD', $serverInfo['id'], $batchNo, $activityInfo['id']));
                $lockResult = $this->addLock($lockKey, 86400, false);
                if(!$lockResult) {
                    continue;
                }

                $rankSubtype = $activityInfo['is_new_template'] ? 1 : 0;

                //只发玩家等级奖励
                $minScore = $config['min_rank_score'] ?? 0;
                $rankKey = $this->redis->getRankKey($serverInfo['id'], $activityInfo['id'], $batchNo, Constant_Param::RANK_REWARD_TYPE_TEAM_DEFENSE_STAGE_LEVEL_RANK);

                $start = 0;
                $rank = 0;
                $count = 100;
                while(true) {
                    $rankList = Redis('Activity')->zRevRange($rankKey, $start, $start + $count - 1, true);
                    if(empty($rankList)) {
                        break;
                    }

                    foreach ($rankList as $playerId => $score) {
                        $intScore = (int)$score;
                        if($intScore < $minScore) {
                            break 2;
                        }

                        ++$rank;

                        $messageIds = [];
                        if (!empty($baseMessageList[$rankSubtype])) {
                            $messageIds = [$baseMessageList[$rankSubtype]];
                        }

                        //上榜的玩家才有额外奖励(并且积分要大于系统配置的限制次数)
                        if(isset($rankRewardList[$rankSubtype][$rank])) {
                            if(isset($scoreLimits[$rankSubtype][$rank])) {
                                while($rank <= count($scoreLimits[$rankSubtype])) {
                                    if($intScore >= $scoreLimits[$rankSubtype][$rank]) {
                                        break;
                                    }
                                    ++$rank;
                                }
                            }

                            if(!empty($rankRewardList[$rankSubtype][$rank])) {
                                $messageIds[] = $rankRewardList[$rankSubtype][$rank];
                            }
                        }

                        if(!empty($messageIds)) {
                            foreach ($messageIds as $messageId) {
                                $message = $messageList[$messageId];
                                //发送邮件
                                M('User_Message')->setPlayerId($playerId)->createPlayerMessage($message);
                                $this->redis->commitMulti();
                            }
                        }
                    }

                    $start += $count;
                }
                $this->redis->commitMulti();
            }
        }
        return true;
    }

    /**
     * 球队保卫活动结束自动发奖(等级奖励)
     * @return bool
     */
    public function cronActivityTeamDefenseLevelReward() {
        $nowTime = tt_time();
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TEAM_DEFENSE_CONFIG, true);
        if(empty($config)) {
            return false;
        }

        $baseMessageList = $messageList = $rankRewardList = [];
        //1=新服 0=常规服
        foreach ([0, 1] as $subtype) {
            $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_TEAM_DEFENSE_STAGE_LEVEL, $subtype);
            if(empty($staticRankRewardList)) {
                continue;
            }
            foreach ($staticRankRewardList as $rankReward) {
                if($rankReward['min_rank'] > 0) {
                    for($i = $rankReward['min_rank']; $i <= $rankReward['max_rank']; $i++) {
                        $rankRewardList[$subtype][$i] = $rankReward['message_id'];
                    }
                } else {
                    //基础邮件奖励
                    $baseMessageList[$subtype] = $rankReward['message_id'];
                }
                if (!isset($messageList[$rankReward['message_id']])) {
                    $messageList[$rankReward['message_id']] = Static_Data::getMessageById($rankReward['message_id']);
                }
            }
        }

        $serverList = Static_Data::getOpenServerList();
        foreach ($serverList as $serverInfo) {
            //获取活动详情
            $activityList = Static_Data::getTypeLastFinishActivity($serverInfo['id'], Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE);
            if (!$activityList) {
                continue;
            }

            foreach ($activityList as $activityInfo) {
                //获取当前类型活动
                if(empty($activityInfo)) {
                    continue;
                }
                //活动已结束1小时后发放奖励
                if($nowTime - 3600 < $activityInfo['end_time']) {
                    continue;
                }

                //只能活动结束后，超过1天则不执行
                if($nowTime > $activityInfo['end_time'] + 86400) {
                    continue;
                }

                //当天只能执行一次,加锁处理
                $batchNo = date('Ymd', $activityInfo['start_time']);
                $lockKey = tt_create_rkey(array('LOCK_ACTIVITY_TEAM_DEFENSE_LEVEL_REWARD', $serverInfo['id'], $batchNo, $activityInfo['id']));
                $lockResult = $this->addLock($lockKey, 86400, false);
                if(!$lockResult) {
                    continue;
                }

                $rankSubtype = $activityInfo['is_new_template'] ? 1 : 0;

                //只发玩家等级奖励
                $minScore = $config['min_rank_score'] ?? 0;
                $rankKey = $this->redis->getRankKey($serverInfo['id'], $activityInfo['id'], $batchNo, Constant_Param::RANK_REWARD_TYPE_TEAM_DEFENSE_STAGE_LEVEL_RANK);

                $start = 0;
                $count = 100;
                while(true) {
                    $rankList = Redis('Activity')->zRevRange($rankKey, $start, $start + $count - 1, true);
                    if(empty($rankList)) {
                        break;
                    }

                    foreach ($rankList as $playerId => $score) {
                        $intScore = (int)$score;
                        if($intScore < $minScore) {
                            break 2;
                        }

                        $messageIds = [];
                        if (!empty($baseMessageList[$rankSubtype])) {
                            $messageIds = [$baseMessageList[$rankSubtype]];
                        }

                        //上榜的玩家才有额外奖励(并且积分要大于系统配置的限制次数)
                        if(!empty($rankRewardList[$rankSubtype][$intScore])) {
                            $messageIds[] = $rankRewardList[$rankSubtype][$intScore];
                        }

                        if(!empty($messageIds)) {
                            foreach ($messageIds as $messageId) {
                                if(!empty($messageList[$messageId])) {
                                    $message = $messageList[$messageId];
                                    //发送邮件
                                    M('User_Message')->setPlayerId($playerId)->createPlayerMessage($message);
                                    $this->redis->commitMulti();
                                }
                            }
                        }
                    }

                    $start += $count;
                }
                $this->redis->commitMulti();
            }
        }
        return true;
    }

    /**
     * 恢复体力加锁
     * @throws Exception
     */
    private function challengeNumLook() {
        $lockResult = $this->addLock('LOCK_TEAM_DEFENSE_CHALLENGE_NUM:' . $this->uid);
        if(!$lockResult) {
            E(Constant_Status::PLAYER_LOCKED);
        }
    }

    /**
     * 球队保卫手动挑战
     * @param $activityId
     * @return bool|int
     */
    public function teamDefenseStageFight($activityId) {
        $this->addLock();
        //活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE, 'end_time');
        $batchNo = $activityInfo['batch_no'];

        $now = tt_time();
        $expireTime = $activityInfo['reward_end_time'] - $now + 86400 * 7;

        //参数配置
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TEAM_DEFENSE_CONFIG, true);
        if (empty($config)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $playerTeamDefenseInfo = $this->redis->getPlayerTeamDefenseInfo($activityId, $batchNo, $this->uid, array('current_stage_id', 'lineup_id', 'on_hook_period', 'on_hook_fixed_period'));
        //获取玩家阵容ID
        $playerTeamDefenseInfo['lineup_id'] = M("User_Lineup")->getActivityLineupIdByType($this->uid, $activityId, $batchNo, Model_User_Lineup::LINEUP_TYPE_TEAM_DEFENSE);
        if(empty($playerTeamDefenseInfo['lineup_id'])) {
            E(Constant_Status::LINEUP_NOT_EXIST);
        }

        $playerChallengeNum = $this->redis->getPlayerChallengeTimes($activityId, $batchNo, $this->uid); // 玩家挑战次数

        //体力不足
        if((int)$playerChallengeNum < $config['challenge_num']) {
            E(Constant_Status::TEAM_DEFENSE_TICKET_NOT_ENOUGH);
        }
        $this->challengeNumLook();
        $playerChallengeData['update_time'] = $now;
        $playerChallengeData['num'] = -$config['challenge_num'];

        //设置玩家当日次数
        $this->redis->setPlayerChallengeDateInfo($activityId, $batchNo, $playerChallengeData, $this->uid, $this->playerExpireTime);

        //战力比分列表
        $abilityScoreList = Static_Data::getAbilityScoreList();

        $resultFight = $this->teamDefenseStageFightResult($activityInfo, $playerTeamDefenseInfo, $abilityScoreList, $expireTime, $config);

        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('cost_challenge_times' => $config['challenge_num']));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);
        return $resultFight;
    }

    /**
     * 快速挑战（只能快速挑战一个等级的所有关卡，战力差必须大于等于10）
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function fastFight($activityId, $num = 0) {
        $this->addLock();
        //活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE, 'end_time');
        $batchNo = $activityInfo['batch_no'];

        $now = tt_time();
        $expireTime = $activityInfo['reward_end_time'] - $now + 86400 * 7;

        //参数配置
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TEAM_DEFENSE_CONFIG, true);
        if (empty($config)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $playerTeamDefenseInfo = $this->redis->getPlayerTeamDefenseInfo($activityId, $batchNo, $this->uid, array('current_stage_id', 'lineup_id', 'on_hook_period', 'on_hook_fixed_period'));

        //获取玩家阵容ID
        $lineupId = M("User_Lineup")->getActivityLineupIdByType($this->uid, $activityId, $batchNo, Model_User_Lineup::LINEUP_TYPE_TEAM_DEFENSE);
        if(empty($lineupId)) {
            E(Constant_Status::LINEUP_NOT_EXIST);
        }

        //检查是否可以快速挑战
        $this->checkFastFight($activityInfo, $playerTeamDefenseInfo['current_stage_id'], $lineupId);

        //玩家剩余挑战次数
        $playerChallengeNum = $this->redis->getPlayerChallengeTimes($activityId, $batchNo, $this->uid); // 玩家挑战次数

        $stageList = Static_Data::getTeamDefenseStageList();
        $stageInfo = Static_Data::getTeamDefenseStageInfo($playerTeamDefenseInfo['current_stage_id']);
        $levelStageList = $stageList[$stageInfo['level']];
        $index = array_search($playerTeamDefenseInfo['current_stage_id'], $levelStageList);

        $levelLastStageId = $nextStageId = end($levelStageList);
        $lastStageInfo = Static_Data::getTeamDefenseStageInfo($levelLastStageId);
        $fightStageList = array_slice($levelStageList, $index);
        //需要挑战的关数
        $challengeNum = count($fightStageList);
        if(!empty($num)) {
            if($num >= $challengeNum) {
                E(Constant_Status::PARAM_ERROR);
            }

            $nextStageId = $fightStageList[$num - 1];
            if(empty($nextStageId)) {
                E(Constant_Status::PARAM_ERROR);
            }
            $lastStageInfo = Static_Data::getTeamDefenseStageInfo($nextStageId);
            $challengeNum = $num;
            $fightStageList = array_slice($levelStageList, $index, $num);
        }

        //体力不足
        if((int)$playerChallengeNum < $config['challenge_num'] * $challengeNum) {
            E(Constant_Status::TEAM_DEFENSE_TICKET_NOT_ENOUGH);
        }
        $this->challengeNumLook();
        $playerChallengeData['update_time'] = $now;
        $playerChallengeData['num'] = -$config['challenge_num'] * $challengeNum;

        $startAwardNum = $benchAwardNum = 0;
        //关卡奖励列表
        $staticStageRewardList = Static_Data::getTeamDefenseStageRewardList($activityInfo['id']);

        $exchange = array();
        foreach ($fightStageList as $fightStageId) {
            $stageInfo = Static_Data::getTeamDefenseStageInfo($fightStageId);
            //根据玩家胜败获取应发奖励
            if(!empty($stageInfo['is_host'])) {
                $startAwardNum += $stageInfo['start_win_num'];
                $benchAwardNum += $stageInfo['bench_win_num'];
            } else {
                $startAwardNum += $stageInfo['start_win_num'];
                $benchAwardNum += $stageInfo['bench_win_num'];
            }

            if(!empty($staticStageRewardList[$stageInfo['reward_type']]['reward_detail_id'])) {
                $winAwardInfo = Static_Data::getRewardDetailInfo($staticStageRewardList[$stageInfo['reward_type']]['reward_detail_id']);
                // 奖励
                tt_reward_to_exchange($winAwardInfo['awards'], $exchange);
            }
        }

        $args = json_decode($activityInfo['arg'], true);
        // 奖励 首发位置道具
        if(!empty($args['start_pos_item']) && !empty($startAwardNum)) {
            tt_reward_to_exchange([[Constant_Param::AWARD_TYPE_ITEM, $args['start_pos_item'], $startAwardNum]], $exchange);
        }
        // 奖励 替补位置道具
        if(!empty($args['bench_pos_item']) && $benchAwardNum) {
            tt_reward_to_exchange([[Constant_Param::AWARD_TYPE_ITEM, $args['bench_pos_item'], $benchAwardNum]], $exchange);
        }

        //胜利次数
        $data['win_num'] = $challengeNum;
        $data['pre_stage_id'] = $lastStageInfo['id'];
        $data['current_stage_id'] = $lastStageInfo['id'];

        $timeScore = tt_rank_decimal($now);
        if(!empty($lastStageInfo['next_stage_id'])) {
            $data['current_stage_id'] = $lastStageInfo['next_stage_id'];
            $currStageInfo = Static_Data::getTeamDefenseStageInfo($data['current_stage_id']);
            $currentLevel = $currStageInfo['level'] + $timeScore;
        }else{
            $currentLevel = $lastStageInfo['level'] + $timeScore;
        }

        //记录玩家等级列表
        $this->redis->addPlayerTeamDefenseRankList($activityInfo['id'], $activityInfo['batch_no'], $currentLevel, $this->serverId, $this->uid, Constant_Param::RANK_REWARD_TYPE_TEAM_DEFENSE_STAGE_LEVEL_RANK, $expireTime);
        //记录玩家胜场数(带上时间戳排序)
        $currentWinNum = $this->redis->getPlayerTeamDefenseRankLevel($activityInfo['id'], $activityInfo['batch_no'], $this->serverId, $this->uid, Constant_Param::RANK_REWARD_TYPE_TEAM_DEFENSE_STAGE_WIN_NUM);
        $currentWinNum = $currentWinNum + $challengeNum + $timeScore;
        $this->redis->addPlayerTeamDefenseRankList($activityInfo['id'], $activityInfo['batch_no'], $currentWinNum, $this->serverId, $this->uid, Constant_Param::RANK_REWARD_TYPE_TEAM_DEFENSE_STAGE_WIN_NUM, $expireTime);


        //达到开启挂机关卡
        if (!empty($config['on_hook_stage_id']) && $nextStageId >= $config['on_hook_stage_id']){
            //开启挂机
            $onHookPeriod = !empty($playerTeamDefenseInfo['on_hook_period']) ? $playerTeamDefenseInfo['on_hook_period'] : $now;
            $onHookFixedPeriod = !empty($playerTeamDefenseInfo['on_hook_fixed_period']) ? $playerTeamDefenseInfo['on_hook_fixed_period'] : $now;
            //添加玩家关卡挂机列表
            $this->redis->addPlayerActivityTeamDefenseOnHookList($activityInfo['id'], $activityInfo['batch_no'], $this->uid, $onHookPeriod, $levelLastStageId, $now, $this->playerExpireTime);
            //设置玩家关卡挂机信息
            $this->redis->addPlayerActivityTeamDefenseOnHookInfo($activityInfo['id'], $activityInfo['batch_no'], $this->uid, $now, array('stage_id' => $levelLastStageId), $this->playerExpireTime);

            if (empty($playerTeamDefenseInfo['on_hook_period'])){
                $data['on_hook_period'] = $onHookPeriod;
            }

            if (empty($playerTeamDefenseInfo['on_hook_fixed_period'])){
                $data['on_hook_fixed_period'] = $onHookFixedPeriod;
            }
        }

        //更新玩家所在关卡详情
        $data['challenge_time'] = $now;
        $data['challenge_times'] = $challengeNum;
        //更新玩家挑战详情
        $this->redis->setPlayerTeamDefenseInfo($activityInfo['id'], $activityInfo['batch_no'], $this->uid, $data, $this->playerExpireTime);

        //设置玩家当日次数
        $this->redis->setPlayerChallengeDateInfo($activityId, $batchNo, $playerChallengeData, $this->uid, $this->playerExpireTime);

        $exchangeResult = M('User_Player')->exchange($exchange);

        return array(
            'exchange' => $exchangeResult,
        );
    }

    private function checkFastFight($activityInfo, $currentStageId, $lineupId) {
        //计算机器人战力
        $npcStageAbilityList = Static_Data::getTeamDefenseStageAbilityList();
        if(empty($npcStageAbilityList[$currentStageId])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $npcStageLineupInfo = $npcStageAbilityList[$currentStageId];
        $npcStageLineupInfo = json_decode($npcStageLineupInfo, true);
        $NPCTotalAbility = $npcStageLineupInfo['all_ability'];

        //玩家阵容
        $lineupInfo = M('User_Lineup')->getLineupInfo($lineupId);
        if(empty($lineupInfo)){
            E(Constant_Status::LINEUP_NOT_EXIST);
        }
        //获取每日buff战力
        $dayBuffLineup = M('User_Lineup')->getDayBuffLineup($lineupId);
        $abilityDayBuff = $dayBuffLineup['ability'];
        //每日buff战力
        $lineupAbility = !empty($abilityDayBuff) ? $abilityDayBuff : $lineupInfo['lineup_info']['ability'];
        if(!empty($lineupInfo['lineup_cards'])) {
            foreach ($lineupInfo['lineup_cards'] as $pos => $lineupCardInfo) {
                $playerCardLevelInfo = $this->redis->getPlayerUpdateCards($activityInfo['id'], $activityInfo['batch_no'], $this->uid, $pos, array('level_id'));
                if(empty($playerCardLevelInfo['level_id'])) {
                    continue;
                }
                $currentLevelInfo = Static_Data::getTeamDefenseLevelInfo($playerCardLevelInfo['level_id']);

                $lineupAbility += $currentLevelInfo['ability'];
            }
        }

        if($lineupAbility - $NPCTotalAbility < self::FAST_FIGHT_ABILITY_DIFF) {
            E(Constant_Status::PARAM_ERROR);
        }
        return true;
    }

    /**
     * 处理球队保卫战斗
     * @param $activityInfo
     * @param $playerTeamDefenseInfo
     * @param $abilityScoreList
     * @param $expireTime
     * @param $config
     * @return array|false
     * @throws Exception
     */
    public function teamDefenseStageFightResult($activityInfo, $playerTeamDefenseInfo, $abilityScoreList, $expireTime, $config) {
        $currentStageId = $playerTeamDefenseInfo['current_stage_id'];
        $lineupId = $playerTeamDefenseInfo['lineup_id'];
        $stageInfo = Static_Data::getTeamDefenseStageInfo($currentStageId);
        // 扣除资源
        $exchange = array();
        //计算机器人战力
        $npcStageAbilityList = Static_Data::getTeamDefenseStageAbilityList();
        if(empty($npcStageAbilityList[$currentStageId])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $npcStageLineupInfo = $npcStageAbilityList[$currentStageId];
        $npcStageLineupInfo = json_decode($npcStageLineupInfo, true);
        $NPCTotalAbility = $npcStageLineupInfo['all_ability'];
        //npc初始总战力
        $NPCInitAbility = $NPCTotalAbility - $stageInfo['morale_ability'];

        //玩家阵容
        $lineupInfo = M('User_Lineup')->getLineupInfo($lineupId);
        if(empty($lineupInfo)){
            E(Constant_Status::LINEUP_NOT_EXIST);
        }
        //获取每日buff战力
        $dayBuffLineup = M('User_Lineup')->getDayBuffLineup($lineupId);
        $abilityDayBuff = $dayBuffLineup['ability'];
        //每日buff战力
        $lineupAbility = !empty($abilityDayBuff) ? $abilityDayBuff : $lineupInfo['lineup_info']['ability'];
        if(!empty($lineupInfo['lineup_cards'])) {
            foreach ($lineupInfo['lineup_cards'] as $pos => $lineupCardInfo) {
                $playerCardLevelInfo = $this->redis->getPlayerUpdateCards($activityInfo['id'], $activityInfo['batch_no'], $this->uid, $pos, array('level_id'));
                if(empty($playerCardLevelInfo['level_id'])) {
                    continue;
                }
                $currentLevelInfo = Static_Data::getTeamDefenseLevelInfo($playerCardLevelInfo['level_id']);

                $lineupAbility += $currentLevelInfo['ability'];
            }
        }

        if(!empty($stageInfo['is_host'])) {
            $hostAbility = $NPCTotalAbility;
            $guestAbility = $lineupAbility;
        } else {
            $hostAbility = $lineupAbility;
            $guestAbility = $NPCTotalAbility;
        }

        //战力获取比分不需要战斗
        $fightResult = $this->getResultFightScore($abilityScoreList, $hostAbility, $guestAbility);
        $playerWin = 0;
        //根据玩家胜败获取应发奖励
        if(!empty($stageInfo['is_host'])) {
            if($fightResult['is_win'] == 'host') {
                $startAwardNum = $stageInfo['start_lose_num'];
                $benchAwardNum = $stageInfo['bench_lose_num'];
            } else {
                $playerWin = 1;
                $startAwardNum = $stageInfo['start_win_num'];
                $benchAwardNum = $stageInfo['bench_win_num'];
            }
        } else {
            if($fightResult['is_win'] == 'host') {
                $playerWin = 1;
                $startAwardNum = $stageInfo['start_win_num'];
                $benchAwardNum = $stageInfo['bench_win_num'];
            } else {
                $startAwardNum = $stageInfo['start_lose_num'];
                $benchAwardNum = $stageInfo['bench_lose_num'];
            }
        }

        $args = json_decode($activityInfo['arg'], true);
        // 奖励 首发位置道具
        if(!empty($args['start_pos_item']) && !empty($startAwardNum)) {
            tt_reward_to_exchange([[Constant_Param::AWARD_TYPE_ITEM, $args['start_pos_item'], $startAwardNum]], $exchange);
        }
        // 奖励 替补位置道具
        if(!empty($args['bench_pos_item']) && $benchAwardNum) {
            tt_reward_to_exchange([[Constant_Param::AWARD_TYPE_ITEM, $args['bench_pos_item'], $benchAwardNum]], $exchange);
        }

        if($playerWin) {
            $staticStageRewardList = Static_Data::getTeamDefenseStageRewardList($activityInfo['id']);
            if(!empty($staticStageRewardList[$stageInfo['reward_type']]['reward_detail_id'])) {
                $winAwardInfo = Static_Data::getRewardDetailInfo($staticStageRewardList[$stageInfo['reward_type']]['reward_detail_id']);
                // 奖励
                tt_reward_to_exchange($winAwardInfo['awards'], $exchange);
            }

            //胜利次数
            $data['win_num'] = 1;
            $data['pre_stage_id'] = $stageInfo['id'];

            $timeScore = tt_rank_decimal(tt_time());
            if(!empty($stageInfo['next_stage_id'])) {
                $data['current_stage_id'] = $stageInfo['next_stage_id'];
                $currStageInfo = Static_Data::getTeamDefenseStageInfo($data['current_stage_id']);
                $currentLevel = $currStageInfo['level'] + $timeScore;
            }else{
                $currentLevel = $stageInfo['level'] + $timeScore;
            }

            //记录玩家等级列表
            $this->redis->addPlayerTeamDefenseRankList($activityInfo['id'], $activityInfo['batch_no'], $currentLevel, $this->serverId, $this->uid, Constant_Param::RANK_REWARD_TYPE_TEAM_DEFENSE_STAGE_LEVEL_RANK, $expireTime);
            //记录玩家胜场数(带上时间戳排序)
            $currentWinNun = $this->redis->getPlayerTeamDefenseRankLevel($activityInfo['id'], $activityInfo['batch_no'], $this->serverId, $this->uid, Constant_Param::RANK_REWARD_TYPE_TEAM_DEFENSE_STAGE_WIN_NUM);
            $currentWinNun = $currentWinNun + 1 + $timeScore;
            $this->redis->addPlayerTeamDefenseRankList($activityInfo['id'], $activityInfo['batch_no'], $currentWinNun, $this->serverId, $this->uid, Constant_Param::RANK_REWARD_TYPE_TEAM_DEFENSE_STAGE_WIN_NUM, $expireTime);
        }

        //更新玩家所在关卡详情
        $data['challenge_time'] = tt_time();
        $data['challenge_times'] = 1;

        $exchangeResult = M('User_Player')->exchange($exchange);

        //达到开启挂机关卡
        $currTime = tt_time();
        if (!empty($config['on_hook_stage_id']) && $currentStageId >= $config['on_hook_stage_id']){
            //开启挂机
            $onHookPeriod = !empty($playerTeamDefenseInfo['on_hook_period']) ? $playerTeamDefenseInfo['on_hook_period'] : $currTime;
            $onHookFixedPeriod = !empty($playerTeamDefenseInfo['on_hook_fixed_period']) ? $playerTeamDefenseInfo['on_hook_fixed_period'] : $currTime;
            //添加玩家关卡挂机列表
            $this->redis->addPlayerActivityTeamDefenseOnHookList($activityInfo['id'], $activityInfo['batch_no'], $this->uid, $onHookPeriod, $currentStageId, $currTime, $this->playerExpireTime);
            //设置玩家关卡挂机信息
            $this->redis->addPlayerActivityTeamDefenseOnHookInfo($activityInfo['id'], $activityInfo['batch_no'], $this->uid, $currTime, array('stage_id' => $currentStageId), $this->playerExpireTime);

            if (empty($playerTeamDefenseInfo['on_hook_period'])){
                $data['on_hook_period'] = $onHookPeriod;
            }

            if (empty($playerTeamDefenseInfo['on_hook_fixed_period'])){
                $data['on_hook_fixed_period'] = $onHookFixedPeriod;
            }
        }

        //更新玩家挑战详情
        $this->redis->setPlayerTeamDefenseInfo($activityInfo['id'], $activityInfo['batch_no'], $this->uid, $data, $this->playerExpireTime);

        return array(
            'exchange' => $exchangeResult,
            'fight_result' => $fightResult,
            'npc_Lineup_info' => $npcStageLineupInfo['npc_lineup'],
            'player_win' => $playerWin,
            'is_host' => $stageInfo['is_host'],
            'npc_ability' => $NPCInitAbility,
            'morale_ability' => $stageInfo['morale_ability'],
        );
    }

    /**
     * 获取恢复的次数
     * @return bool
     * @throws Exception
     */
    public function giveTeamDefenseTimes() {
        //参数配置
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TEAM_DEFENSE_CONFIG, true);
        if (empty($config)){
            return false;
        }
        $isFull = 0;
        $this->challengeNumLook();
        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE);
        if(!empty($activityList)) {
            $nowTime = tt_time();
            $vipNum = $this->_getVipConfig(Model_User_VipPrivilege::VIP_TYPE_TEAM_DEFENSE_FREE_NUM, $this->uid);
            foreach ($activityList as $staticActivityInfo) {

                $activityId = $staticActivityInfo['id'];
                $batchNo = date('Ymd', $staticActivityInfo['start_time']);
                //活动信息
                $playerTeamDefenseInfo = $this->redis->getPlayerTeamDefenseInfo($activityId, $batchNo, $this->uid);
                //获取玩家阵容ID
                $lineupId = M("User_Lineup")->getActivityLineupIdByType($this->uid, $activityId, $batchNo, Model_User_Lineup::LINEUP_TYPE_TEAM_DEFENSE);
                if(empty($lineupId) || empty($playerTeamDefenseInfo['challenge_time'])) {
                    continue;
                }

                $lineupInfo = M('User_Lineup')->getLineupInfo($lineupId);
                if(empty($lineupInfo)) {
                    continue;
                }
                if(empty($lineupInfo['lineup_cards'])) {
                    continue;
                }

                $filterLineup = array_filter($lineupInfo['lineup_cards']);
                if(count($filterLineup) < Model_User_Lineup::MAX_POS) {
                    continue;
                }

                $playerChallengeDateInfo = $this->redis->getPlayerChallengeDateInfo($activityId, $batchNo, $this->uid); // 玩家挑战次数
                if(!isset($playerChallengeDateInfo['create_time'])) {
                    continue;
                }

                if(empty($playerChallengeDateInfo['last_give_time'])) {
                    $lastGiveTime = $playerTeamDefenseInfo['challenge_time'];
                } else {
                    //如果当日有挑战，取玩家身上的时间和次数
                    $lastGiveTime = $playerChallengeDateInfo['last_give_time'];
                }

                $data = array();
                if($playerChallengeDateInfo['num'] < $vipNum) {
                    if($lastGiveTime + $config['give_time'] < $nowTime) {
                        //计算恢复体力是否到最大值
                        $giveTimes = intdiv($nowTime - $lastGiveTime, $config['give_time']);
                        if($giveTimes <= 0) {
                            continue;
                        }
                        $totalTimes = $giveTimes + $playerChallengeDateInfo['num'];
                        //剩余体力
                        if($totalTimes >= $vipNum) {
                            $isFull = 1;
                            $diffMaxTimes = $vipNum - $playerChallengeDateInfo['num'];
                            //记录玩家每10分钟恢复的体力次数和最后一次恢复的时间
                            $addTimes = $diffMaxTimes;
                        } else {
                            $addTimes = $giveTimes;
                        }

                        if(!empty($addTimes)) {
                            $data['last_give_time'] = $lastGiveTime + ($config['give_time'] * $giveTimes);
                            $data['give_times'] = $data['num'] = $addTimes;
                            //更新玩家总的恢复次数
                            $this->redis->setPlayerTeamDefenseInfo($activityId, $batchNo, $this->uid, array('give_times' => $addTimes), $this->playerExpireTime);
                            //推送玩家 体力变化
                            M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ["activity_team_defense" => [$activityId => $addTimes]], [$this->uid]);
                            //恢复体力日志
                            M('Common_Tracer')->trace(Model_Common_Tracer::TEAM_DEFENSE_CHALLENGE, $this->uid, $lastGiveTime, $addTimes, array($lastGiveTime, $playerChallengeDateInfo['num'], $playerTeamDefenseInfo['challenge_time']));
                        }

                    }
                } else {
                    $isFull = 1;
                    //当前体力==VIP最大体力
                    $data['last_give_time'] = $nowTime;
                }
                if(!empty($data)) {
                    $this->redis->setPlayerChallengeDateInfo($activityId, $batchNo, $data, $this->uid, $this->playerExpireTime);
                }
            }
        }

        return $isFull;
    }

    /**
     * 记录玩家球队保卫积分
     * @param $itemId
     * @param $num
     * @param $activityId
     * @return int|string
     * @throws Exception
     */
    public function setTeamDefenseScore($itemId, $num, $activityId) {
        //获取活动详情
        $nowTime = tt_time();
        //活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        //活动时间检查
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE, 'reward_end_time');
        $batchNo = $activityInfo['batch_no'];
        $args = json_decode($activityInfo['arg'], true);
        if(empty($args) || empty($args['team'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $expireTime = $activityInfo['reward_end_time'] - $nowTime + 86400 * 7;
        $teamDefenseItemList = Static_Data::getTeamDefenseItemList($activityId);
        if(empty($teamDefenseItemList[$itemId])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $teamDefenseInfo = $teamDefenseItemList[$itemId];
        $type = $teamDefenseInfo['type'];
        $coolTime = $teamDefenseInfo['cooling_time'];
        $openBoxTime = $this->redis->getPlayerOpenBoxTime($activityId, $batchNo, $this->uid, $type);

        if(!empty($openBoxTime) && $nowTime < $openBoxTime + $coolTime) {
            E(Constant_Status::TEAM_DEFENSE_OPEN_BOX_COOLING);
        }

        $score = bcmul($teamDefenseInfo['score'], $num) ;

        //记录玩家积分(带上时间戳排序)
        $timeScore = tt_rank_decimal(tt_time());
        $currentScore = $this->redis->getPlayerTeamDefenseRankLevel($activityInfo['id'], $activityInfo['batch_no'], $this->serverId, $this->uid, Constant_Param::RANK_REWARD_TYPE_TEAM_DEFENSE_STAGE_SCORE);
        $currentScore = $currentScore + $score + $timeScore;
        $this->redis->addPlayerTeamDefenseRankList($activityInfo['id'], $activityInfo['batch_no'], $currentScore, $this->serverId, $this->uid, Constant_Param::RANK_REWARD_TYPE_TEAM_DEFENSE_STAGE_SCORE, $expireTime);
        //写入获得积分和开启宝箱次数到玩家保卫详情
        $data = array(
            'open_box_num' => $num,
            'score' => $score,
        );
        $this->redis->setPlayerTeamDefenseInfo($activityId, $batchNo, $this->uid, $data, $this->playerExpireTime);
        //开启宝箱写入时间
        $this->redis->setPlayerOpenBoxTime($activityId, $batchNo, $this->uid, $type, $expireTime);

        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('item_id' => $itemId, 'item_num' => $num));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);

        return $score;

    }

    /**
     * 使用道具
     * @param $itemId
     * @param $num
     * @return array
     * @throws Exception
     */
    public function oneKeyOpenBox($activityId, $itemId, $num) {
        $this->addLock();

        //活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        //活动时间检查
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE, 'reward_end_time');
        $teamDefenseItemList = Static_Data::getTeamDefenseItemList($activityId);
        if(empty($teamDefenseItemList)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        if(empty($itemId)) {
            foreach ($teamDefenseItemList as $teamDefenseItemId => $teamDefenseInfo) {
                $hasNum = M('User_PlayerBag')->getItemNum($teamDefenseItemId);
                if($hasNum <= 0) {
                    continue;
                }
                $itemList[$teamDefenseItemId] = $hasNum;
            }
        } else {
            if($num <= 0 || empty($teamDefenseItemList[$itemId])) {
                E(Constant_Status::PARAM_ERROR);
            }
            $hasNum = M('User_PlayerBag')->getItemNum($itemId);
            $staticItemInfo = Static_Data::getItemInfo($itemId);
            if($hasNum < $num) {
                //道具不足
                M('Common_ErrorResult')->setErrorResult([$staticItemInfo['name']]);
                E(Constant_Status::ITEM_NOT_ENOUGH);
            }
            //宝箱子类型是7005
            if($staticItemInfo['type'] != Constant_Param::ITEM_TYPE_TREASURE || $staticItemInfo['sub_type'] != Constant_Param::ITEM_SUB_TYPE_TEAM_DEFENSE) {
                E(Constant_Status::PARAM_ERROR);
            }
            $itemList[$itemId] = $num;
        }

        if(empty($itemList)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $nowTime = tt_time();
        $expireTime = $activityInfo['reward_end_time'] - $nowTime + 86400 * 7;
        $costNum = $allLeftSeconds = $boxScore = $openItemNum = 0;

        $exchange = array();

        foreach ($itemList as $openItemId => $openNum) {
            $teamDefenseInfo = $teamDefenseItemList[$openItemId];
            $type = $teamDefenseInfo['type'];
            $coolTime = $teamDefenseInfo['cooling_time'];
            $openBoxTime = $this->redis->getPlayerOpenBoxTime($activityId, $activityInfo['batch_no'], $this->uid, $type);
            $leftSeconds = $openBoxTime + $coolTime - $nowTime;
            $leftSeconds = $leftSeconds <= 0 ? 0 : $leftSeconds;
            $leftSeconds += $coolTime * ($openNum - 1);
            $allLeftSeconds += $leftSeconds;
            //计算开启数量，计算积分
            $boxScore += bcmul($teamDefenseInfo['score'], $openNum) ;
            $openItemNum += $openNum;

            //清除时间
            $this->redis->remPlayerOpenBoxTime($activityId, $activityInfo['batch_no'], $this->uid, $type);
            //开启宝箱写入时间
            $this->redis->setPlayerOpenBoxTime($activityId, $activityInfo['batch_no'], $this->uid, $type, $expireTime);
            //使用道具
            M('Common_Tracer')->trace(Model_Common_Tracer::UES_ITEM_TYPE, $this->uid, $openNum, $openItemId);
            //消耗使用的道具
            tt_cost_to_exchange(array(array(Constant_Param::AWARD_TYPE_ITEM, $openItemId, $openNum)), $exchange);
            $staticItemInfo = Static_Data::getItemInfo($openItemId);
            //手动开宝箱
            M('User_PlayerBag')->drop($staticItemInfo, $openNum, $exchange);
        }
        if($allLeftSeconds > 0){
            $tenSecNum = ceil($allLeftSeconds / 10);
            if($tenSecNum > 0){
                //已冷却次数 + 1
                $costNum = $tenSecNum;
            }
        }

        tt_cost_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $costNum)), $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        //活动消耗钻石
        M('Common_Tracer')->trace(Model_Common_Tracer::ACTIVITY_TEAM_DEFENSE_COST, $this->uid, $costNum, self::COOLING_COST_NUM, array($activityId, $activityInfo['batch_no']));

        //记录玩家积分(带上时间戳排序)
        $timeScore = tt_rank_decimal($nowTime);
        $currentScore = $this->redis->getPlayerTeamDefenseRankLevel($activityInfo['id'], $activityInfo['batch_no'], $this->serverId, $this->uid, Constant_Param::RANK_REWARD_TYPE_TEAM_DEFENSE_STAGE_SCORE);
        $currentScore = $currentScore + $boxScore + $timeScore;
        $this->redis->addPlayerTeamDefenseRankList($activityInfo['id'], $activityInfo['batch_no'], $currentScore, $this->serverId, $this->uid, Constant_Param::RANK_REWARD_TYPE_TEAM_DEFENSE_STAGE_SCORE, $expireTime);
        //写入获得积分和开启宝箱次数到玩家保卫详情
        $data = array(
            'open_box_num' => $openItemNum,
            'score' => $boxScore,
        );
        $this->redis->setPlayerTeamDefenseInfo($activityId, $activityInfo['batch_no'], $this->uid, $data, $this->playerExpireTime);

        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('item_id' => $itemId, 'item_num' => $num));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);


        $result = array(
            'exchange' => $exchangeResult,
            'box_score' => $boxScore,
        );
        return $result;
    }

    /**
     * 消除冷却时间
     * @param $activityId
     * @param $itemId
     * @return array|int
     * @throws Exception
     */
    public function resetBoxCoolingTime($activityId, $itemId) {
        //添加防并发锁
        $this->addLock();
        //活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        //活动时间检查
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE, 'reward_end_time');
        $batchNo = $activityInfo['batch_no'];
        $nowTime = tt_time();
        $args = json_decode($activityInfo['arg'], true);
        //支持球队类型
        if(empty($args) || empty($args['team'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $teamDefenseItemList = Static_Data::getTeamDefenseItemList($activityId);
        if(empty($teamDefenseItemList[$itemId])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $teamDefenseInfo = $teamDefenseItemList[$itemId];
        $type = $teamDefenseInfo['type'];
        $coolTime = $teamDefenseInfo['cooling_time'];
        $openBoxTime = $this->redis->getPlayerOpenBoxTime($activityId, $batchNo, $this->uid, $type);
        if(empty($openBoxTime) || $nowTime > $openBoxTime + $coolTime) {
            E(Constant_Status::TEAM_DEFENSE_OPEN_BOX_COOLING_END);
        }

        $costNum = 0;
        $leftSeconds = $openBoxTime + $coolTime - $nowTime;
        if($leftSeconds > 0){
            $tenSecNum = ceil($leftSeconds / 10);
            if($tenSecNum > 0){
                //已冷却次数 + 1
                $costNum = $tenSecNum;
            }
        }

        if($costNum <= 0){
            E(Constant_Status::PARAM_ERROR);
        }

        //冷却次数 && 冷却金额
        $exchange = array();
        tt_reward_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_DIAMOND, 0, -$costNum)), $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        //清除时间
        $this->redis->remPlayerOpenBoxTime($activityId, $batchNo, $this->uid, $type);

        //活动消耗钻石
        M('Common_Tracer')->trace(Model_Common_Tracer::ACTIVITY_TEAM_DEFENSE_COST, $this->uid, $costNum, self::COOLING_COST_NUM, array($activityId, $batchNo));

        return array(
            'exchange' => $exchangeResult,
        );
    }

    /**
     * 获取对战比分
     * @param $abilityScoreList
     * @param $hostAbility
     * @param $guestAbility
     * @return array
     */
    public function getResultFightScore($abilityScoreList, $hostAbility, $guestAbility) {
        $ability = max($hostAbility, $guestAbility);
//        $abilityScoreList = Static_DbData::getAbilityScoreList();
        $baseScore = $this->makeAbilityDiffScore($abilityScoreList, $ability);
        //战力差
        $abilityDiff = bcsub($hostAbility, $guestAbility);
        //战力分数列表
        $abilityDiffList = Static_Data::getAbilityDiffList();
        $diffInfo = array();

        foreach ($abilityDiffList as $abilityDiffInfo) {
            if(empty($abilityDiffInfo['min_ability_diff']) && $abilityDiffInfo['max_ability_diff'] < 0) {
                if($abilityDiff < $abilityDiffInfo['max_ability_diff']) {
                    $diffInfo = $abilityDiffInfo;
                    break;
                }
            } else {
                if(empty($abilityDiffInfo['max_ability_diff']) && $abilityDiffInfo['min_ability_diff'] > 0) {
                    if($abilityDiff >= $abilityDiffInfo['min_ability_diff']) {
                        $diffInfo = $abilityDiffInfo;
                        break;
                    }
                }
                if($abilityDiff >= $abilityDiffInfo['min_ability_diff'] && $abilityDiff <= $abilityDiffInfo['max_ability_diff']) {
                    $diffInfo = $abilityDiffInfo;
                    break;
                }
            }
        }
        $rateWeight = array(
            'host' => $diffInfo['win_rate'],
            'guest' => bcsub(100, $diffInfo['win_rate'])
        );
        $winDiff = mt_rand($diffInfo['min_score_diff'], $diffInfo['max_score_diff']);
        //胜利方
        $isWin = tt_random_by_weight($rateWeight);
        if($isWin == 'host') {
            $hostScore = $baseScore;
            $guestScore = bcsub($baseScore, $winDiff);
            if($hostScore == $guestScore && $guestScore > 0) {
                $guestScore = $guestScore - 1;
            }
        } else {
            $hostScore = bcsub($baseScore, $winDiff);
            $guestScore = $baseScore;
            if($hostScore == $guestScore && $hostScore > 0) {
                $hostScore = $hostScore - 1;
            }
        }

        return array(
            'is_win' => $isWin,
            'host_score' => $hostScore,
            'guest_score' => $guestScore,
        );

    }

    /**
     * 根据战力获取基础得分
     * @param $abilityScoreList
     * @param $ability
     * @return int
     */
    public function makeAbilityDiffScore($abilityScoreList, $ability) {
        $minScore = $maxScore = 0;
        foreach ($abilityScoreList as $scoreInfo) {
            if($ability >= $scoreInfo['min_ability'] && $ability <= $scoreInfo['max_ability']) {
                $minScore = $scoreInfo['min_score'];
                $maxScore = $scoreInfo['max_score'];
                break;
            } else {
                $lastAbilityInfo = end($abilityScoreList);
                $minScore = $lastAbilityInfo['min_score'];
                $maxScore = $lastAbilityInfo['max_score'];
            }
        }
        return mt_rand($minScore, $maxScore);
    }

    /**
     * 获取球队保卫卡牌升级列表
     * @param $activityId
     * @return int
     * @throws Exception
     */
    public function getPlayerLineupCards($activityId) {
        //活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        //活动时间检查
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE, 'reward_end_time');
        $batchNo = $activityInfo['batch_no'];

        //获取玩家阵容ID
        $playerTeamDefenseInfo = $this->redis->getPlayerTeamDefenseInfo($activityId, $batchNo, $this->uid);
        if(empty($playerTeamDefenseInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }
        //获取配置信息
        $args = json_decode($activityInfo['arg'], true);

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TEAM_DEFENSE_CONFIG, true);
        if (empty($config)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $creditRatio = $config['ratio'] ?? 1;
        //首发位置道具信息
        $startItemInfo = tt_get_item_info(Static_Data::getItemInfo($args['start_pos_item']));
        //替补位置道具信息
        $benchItemInfo = tt_get_item_info(Static_Data::getItemInfo($args['bench_pos_item']));
        //获取玩家首发道具数量
        $playerStartItemNum = M('User_PlayerBag')->getItemNum($args['start_pos_item']);

        //获取玩家替补道具数量
        $playerBenchItemNum = M('User_PlayerBag')->getItemNum($args['bench_pos_item']);

        //玩家资源
        $playerInfo = Redis('Resource')->getById($this->uid, array('diamond'));

        //获取玩家阵容ID
        $playerTeamDefenseInfo['lineup_id'] = M("User_Lineup")->getActivityLineupIdByType($this->uid, $activityId, $batchNo, Model_User_Lineup::LINEUP_TYPE_TEAM_DEFENSE);
        //玩家阵容
        $lineupInfo = M('User_Lineup')->getLineupInfo($playerTeamDefenseInfo['lineup_id']);
        if(empty($lineupInfo)){
            E(Constant_Status::LINEUP_NOT_EXIST);
        }
        //获取每日buff战力
        $dayBuffLineup = M('User_Lineup')->getDayBuffLineup($playerTeamDefenseInfo['lineup_id']);
        $abilityDayBuff = $dayBuffLineup['ability'];
        //每日buff战力
        $lineupInfo['lineup_info']['ability_day_buff'] = !empty($abilityDayBuff) ? $abilityDayBuff : $lineupInfo['lineup_info']['ability'];

        $teamDefenseLevelList = Static_Data::getTeamDefenseLevelList();
        if(!empty($lineupInfo['lineup_cards'])) {
            foreach ($lineupInfo['lineup_cards'] as $pos => &$lineupCardInfo) {
                $lineupCardInfo['team_defense']['is_max_level'] = 0;
                $lineupCardInfo['team_defense']['pos'] = $pos;
                $lineupCardInfo['team_defense']['add_ability'] = 0;
                $lineupCardInfo['team_defense']['can_upgrade'] = 0;
                $lineupCardInfo['team_defense']['next_ten_level_info'] = array();

                //玩家位置升级详情
                $playerCardLevelInfo = $this->redis->getPlayerUpdateCards($activityId, $batchNo, $this->uid, $pos, array('level_id'));
                $currentLevelId = (int)$playerCardLevelInfo['level_id'];

                //当前升级所需经验
                $nextLevelId = $nextLevel = 0;
                $currentLevelInfo = array(
                    'exp' => 0,
                    'level' => 0,
                );

                if(empty($currentLevelId)) {
                    $nextLevelId = Static_Data::getTeamDefenseMinLevel($pos);
                } else {
                    $currentLevelInfo = Static_Data::getTeamDefenseLevelInfo($currentLevelId);
                    $nextLevel = $currentLevelInfo['level'];
                    $lineupCardInfo['team_defense']['add_ability'] = $currentLevelInfo['ability'];
                    $lineupInfo['lineup_info']['ability'] += $currentLevelInfo['ability'];
                    $lineupInfo['lineup_info']['ability_day_buff'] += $currentLevelInfo['ability'];
                    if(!empty($currentLevelInfo['next_level_id'])) {
                        $nextLevelId = $currentLevelInfo['next_level_id'];
                    } else {
                        $lineupCardInfo['team_defense']['is_max_level'] = 1;
                    }
                }


                $lineupCardInfo['team_defense']['current_level_info'] = $currentLevelInfo;
                if(empty($nextLevelId)) {
                    continue;
                }

                $nextLevelInfo = Static_Data::getTeamDefenseLevelInfo($nextLevelId);
                $lineupCardInfo['team_defense']['next_level_info'] = $nextLevelInfo;

                if($pos <= Model_User_Lineup::STARTERS_MAX_POS) {
                    //获取玩家首发道具数量
                    $playerUpgradeItemNum = $playerStartItemNum;
                } else {
                    //获取玩家替补道具数量
                    $playerUpgradeItemNum = $playerBenchItemNum;
                }

                $costDiamond = ceil($nextLevelInfo['exp'] / $creditRatio);
                //经验是否满足下一级升级
                if($playerUpgradeItemNum >= $nextLevelInfo['exp'] || $playerInfo['diamond'] >= $costDiamond) {
                    $lineupCardInfo['team_defense']['can_upgrade'] = 1;
                }

                //判断当前拥有经验是否可以连续升10级
                $nextTenLevel = $nextLevel + 10;
                if(isset($teamDefenseLevelList[$pos][$nextTenLevel])) {
                    $nextTenLevelInfo = $teamDefenseLevelList[$pos][$nextTenLevel];
                    $exp = 0;
                    for($i = $nextLevel + 1; $i <= $nextTenLevel; $i ++) {
                        $tenLevelInfo = $teamDefenseLevelList[$pos][$i];
                        $exp += $tenLevelInfo['exp'];
                    }
                    $nextTenLevelInfo['exp'] = $exp;
                    if($playerUpgradeItemNum >= $nextTenLevelInfo['exp']) {
                        $lineupCardInfo['team_defense']['can_upgrade'] = 10;
                        $lineupCardInfo['team_defense']['next_ten_level_info'] = $nextTenLevelInfo;
                    }
                }

            }
        }

        $result = array(
            'start_item_num' => $playerStartItemNum,
            'bench_item_num' => $playerBenchItemNum,
            'lineup_info' => $lineupInfo,
            'ratio' => $creditRatio,
            'start_item_info' => $startItemInfo,
            'bench_item_info' => $benchItemInfo,
            'reset_cost_num' => $config['reset_cost_num'],
            'reset_cost_type' => $config['reset_cost_type'],
        );

        return $result;
    }

    /**
     * 升级球队保卫阵容卡牌
     * @param $activityId
     * @param $pos
     * @param $isTen
     * @return array|int
     */
    public function upgradeLineupCards($activityId, $pos, $isTen) {
        //添加防并发锁
        $this->addLock();
        //活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        //活动时间检查
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE, 'end_time');
        $batchNo = $activityInfo['batch_no'];
        //获取玩家阵容ID
        $playerTeamDefenseInfo = $this->redis->getPlayerTeamDefenseInfo($activityId, $batchNo, $this->uid);
        if(empty($playerTeamDefenseInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }

        //获取玩家阵容ID
        $playerTeamDefenseInfo['lineup_id'] = M("User_Lineup")->getActivityLineupIdByType($this->uid, $activityId, $batchNo, Model_User_Lineup::LINEUP_TYPE_TEAM_DEFENSE);
        //玩家阵容
        $lineupInfo = M('User_Lineup')->getLineupInfo($playerTeamDefenseInfo['lineup_id']);
        if(empty($lineupInfo)){
            E(Constant_Status::LINEUP_NOT_EXIST);
        }

        if(empty($lineupInfo['lineup_cards'][$pos])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $upgradeLevel = empty($isTen) ? 1 : 10;

        //获取玩家卡牌升级详情（根据位置）
        $teamDefenseLevelList = Static_Data::getTeamDefenseLevelList();

        $playerCardLevelInfo = $this->redis->getPlayerUpdateCards($activityId, $batchNo, $this->uid, $pos, array('level_id'));
        $currentLevelId = (int)$playerCardLevelInfo['level_id'];

        $maxLevelId = Static_Data::getTeamDefenseMaxLevel($pos);
        //最大级
        if($currentLevelId >= $maxLevelId) {
            E(Constant_Status::TEAM_DEFENSE_CARD_MAX_LEVEL);
        }
        //当前升级所需经验
        if(empty($currentLevelId)) {
            $currentLevel = 0;
        } else {
            $currentLevelInfo = Static_Data::getTeamDefenseLevelInfo($currentLevelId);
            $currentLevel = $currentLevelInfo['level'];
        }


        $nextLevel = $upgradeLevel + $currentLevel;

        if(!empty($isTen)) {
            if(!isset($teamDefenseLevelList[$pos][$nextLevel])) {
                E(Constant_Status::PARAM_ERROR);
            }
            $nextLevelInfo = $teamDefenseLevelList[$pos][$nextLevel];

            $exp = 0;
            for($i = $currentLevel + 1; $i <= $nextLevel; $i ++) {
                $tenLevelInfo = $teamDefenseLevelList[$pos][$i];
                $exp += $tenLevelInfo['exp'];
            }

            $upgradeExp = $exp;
        } else {
            $nextLevelInfo = $teamDefenseLevelList[$pos][$nextLevel];
            $upgradeExp = $nextLevelInfo['exp'];
        }

        //获取配置信息
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TEAM_DEFENSE_CONFIG, true);
        if (empty($config)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取配置信息
        $args = json_decode($activityInfo['arg'], true);

        $ratio = $config['ratio'] ?? 1;
        //获取玩家拥有技巧书道具数量
        if($pos <= Model_User_Lineup::STARTERS_MAX_POS) {
            $costItemId = $args['start_pos_item'];
            //获取玩家首发道具数量
            $playerUpgradeItemNum = M('User_PlayerBag')->getItemNum($args['start_pos_item']);
        } else {
            $costItemId = $args['bench_pos_item'];
            //获取玩家替补道具数量
            $playerUpgradeItemNum = M('User_PlayerBag')->getItemNum($args['bench_pos_item']);
        }
        $exchange = array();
        $costItem = $upgradeExp;
        if(!empty($isTen)) {
            //连续升级十次只能只用道具
            if($playerUpgradeItemNum < $upgradeExp){
                E(Constant_Status::TEAM_DEFENSE_UPGRADE_CARD_NOT_ENOUGH);
            }
        } else {
            //总花费金币数 = 兑换比例 * 兑换个数
            if($upgradeExp > $playerUpgradeItemNum) {
                $lessItemNum = bcsub($upgradeExp, $playerUpgradeItemNum);
                $costDiamond = ceil($lessItemNum / $ratio);
                $costTotalUpgradeItemNum = $costDiamond * $ratio;
                //钻石抵扣多的道具数量
                $moreItemNum = $costTotalUpgradeItemNum - $lessItemNum;
                $moreItemNum = $moreItemNum > 0 ? $moreItemNum : 0;
                //消耗金币, 增加挑战币 , 消耗一个挑战券
                tt_cost_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $costDiamond)), $exchange);
                $costItem = $playerUpgradeItemNum - $moreItemNum;

                //活动消耗钻石
                M('Common_Tracer')->trace(Model_Common_Tracer::ACTIVITY_TEAM_DEFENSE_COST, $this->uid, $costDiamond, self::UPGRADE_COST_NUM, array($activityId, $batchNo));
            }
        }

        //消耗道具
        if(!empty($costItem)) {
            tt_reward_to_exchange([[Constant_Param::AWARD_TYPE_ITEM, $costItemId, - $costItem]], $exchange);
        }

        $exchangeResult = M('User_Player')->exchange($exchange);

        //设置
        $this->redis->addPlayerUpdateCards($activityId, $batchNo, $this->uid, $pos, array('level_id' => $nextLevelInfo['id'], 'create_time' => tt_time()), $this->playerExpireTime);

        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('pos' => $pos, 'level_id' => $nextLevelInfo['id']));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);

        return array(
            'exchange' => $exchangeResult,
        );
    }

    /**
     * 升级球队保卫阵容卡牌
     * @param $activityId
     * @return array|int
     * @throws Exception
     */
    public function onKeyUpgradeLineupCards($activityId) {
        //添加防并发锁
        $this->addLock();
        //活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        //活动时间检查
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE, 'end_time');
        $batchNo = $activityInfo['batch_no'];
        //获取玩家阵容ID
        $playerTeamDefenseInfo = $this->redis->getPlayerTeamDefenseInfo($activityId, $batchNo, $this->uid);
        if(empty($playerTeamDefenseInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }

        //获取玩家阵容ID
        $playerTeamDefenseInfo['lineup_id'] = M("User_Lineup")->getActivityLineupIdByType($this->uid, $activityId, $batchNo, Model_User_Lineup::LINEUP_TYPE_TEAM_DEFENSE);
        //玩家阵容
        $lineupInfo = M('User_Lineup')->getLineupInfo($playerTeamDefenseInfo['lineup_id']);
        if(empty($lineupInfo)){
            E(Constant_Status::LINEUP_NOT_EXIST);
        }

        if(empty($lineupInfo['lineup_cards'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $posLevelList = array();
        foreach ($lineupInfo['lineup_cards'] as $pos => $lineupCardsInfo) {
            if(empty($lineupCardsInfo['cards_id'])) {
                E(Constant_Status::PARAM_ERROR);
            }

            $playerCardLevelInfo = $this->redis->getPlayerUpdateCards($activityId, $batchNo, $this->uid, $pos, array('level_id'));

            $posLevelList[$pos] = (int)$playerCardLevelInfo['level_id'];

        }

        //获取玩家卡牌升级详情（根据位置）
        $teamDefenseLevelList = Static_Data::getTeamDefenseLevelList();
        //获取配置信息
        $args = json_decode($activityInfo['arg'], true);
        //获取玩家首发道具数量
        $playerStartItemNum = M('User_PlayerBag')->getItemNum($args['start_pos_item']);
        //获取玩家替补道具数量
        $playerBenchItemNum = M('User_PlayerBag')->getItemNum($args['bench_pos_item']);
        $exchangeResult = array();
        if(!empty($posLevelList)) {
            $exchange = array();
            $this->expToLevel($batchNo, $playerStartItemNum, $playerBenchItemNum, $posLevelList, $teamDefenseLevelList, $args, $exchange);
            $exchangeResult = M('User_Player')->exchange($exchange);
            $nowTime = tt_time();
            foreach ($posLevelList as $pos => $levelId) {
                //设置
                $this->redis->addPlayerUpdateCards($activityId, $batchNo, $this->uid, $pos, array('level_id' => $levelId, 'create_time' => $nowTime), $this->playerExpireTime);
            }
        }

        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('on_key_upgrade' => 1));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);
        return array(
            'exchange' => $exchangeResult,
        );
    }

    /**
     * 处理一键提升等级
     * @param $batchNo
     * @param $playerStartItemNum
     * @param $playerBenchItemNum
     * @param $posLevelList
     * @param $teamDefenseLevelList
     * @param $args
     * @param array $exchange
     * @return mixed
     * @throws Exception
     */
    private function expToLevel($batchNo, $playerStartItemNum, $playerBenchItemNum, &$posLevelList, $teamDefenseLevelList, $args, &$exchange = array()) {

        $minLevelList = array();
        foreach ($posLevelList as $pos => $levelId) {
            //获取玩家拥有技巧书道具数量
            if($pos <= Model_User_Lineup::STARTERS_MAX_POS) {
                //获取玩家首发道具数量
                $playerUpgradeItemNum = $playerStartItemNum;
            } else {
                //获取玩家替补道具数量
                $playerUpgradeItemNum = $playerBenchItemNum;
            }
            if(!empty($levelId)) {
                $currentLevelInfo = Static_Data::getTeamDefenseLevelInfo($levelId);
                if(empty($currentLevelInfo['next_level_id'])) {
                    unset($posLevelList[$pos]);
                    continue;
                }

                $nextLevelId = $currentLevelInfo['next_level_id'];
            } else {
                $nextLevelId = Static_Data::getTeamDefenseMinLevel($pos);

            }
            $nextLevelInfo = Static_Data::getTeamDefenseLevelInfo($nextLevelId);

            $currentLevelInfo = $teamDefenseLevelList[$pos][$nextLevelInfo['level']];
            if(empty($currentLevelInfo)) {
               continue;
            }

            if($playerUpgradeItemNum < $currentLevelInfo['exp']) {
                continue;
            }

            $minLevelList[$pos] = $nextLevelInfo['level'];

        }
        if(!empty($minLevelList)) {
            asort($minLevelList);
            $minPos = current(array_keys($minLevelList));

            $minLevel = $minLevelList[$minPos];

            $currentLevelInfo = $teamDefenseLevelList[$minPos][$minLevel];

            if($minPos <= Model_User_Lineup::STARTERS_MAX_POS) {
                $costItemId = $args['start_pos_item'];
                //获取玩家首发道具数量
                $playerStartItemNum -= $currentLevelInfo['exp'];
            } else {
                $costItemId = $args['bench_pos_item'];
                //获取玩家替补道具数量
                $playerBenchItemNum -= $currentLevelInfo['exp'];
            }

            //消耗道具
            tt_reward_to_exchange([[Constant_Param::AWARD_TYPE_ITEM, $costItemId, - $currentLevelInfo['exp']]], $exchange);
            $posLevelList[$minPos] = $currentLevelInfo['id'];
            $this->expToLevel($batchNo, $playerStartItemNum, $playerBenchItemNum, $posLevelList, $teamDefenseLevelList, $args,$exchange);
        }
        return true;
    }

    /**
     * 重置卡牌升级
     * @param $activityId
     * @param $pos
     * @return array
     * @throws Exception
     */
    public function resetUpLineupCards($activityId, $pos) {
        //功能关闭  去除重置
        return false;
        //添加防并发锁
        $this->addLock();
        //活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        if(empty($activityInfo['arg'])) {
            E(Constant_Status::CONFIG_ERROR);
        }
        //获取配置信息
        $args = json_decode($activityInfo['arg'], true);
        $costItemId = $args['start_pos_item'];
        //活动时间检查
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE, 'end_time');
        $batchNo = $activityInfo['batch_no'];
        $exchange = array();
        //获取配置信息
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TEAM_DEFENSE_CONFIG, true);
        if (empty($config) || empty($config['reset_cost_num'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        //重置消耗
        tt_reward_to_exchange(array(array($config['reset_cost_type'], 0, - $config['reset_cost_num'])), $exchange);
        $posList = array();
        if(!empty($pos)) {
            $posList[] = $pos;
        } else {
            $posList = range(1, Model_User_Lineup::MAX_POS);
        }
        foreach ($posList as $cardPos) {
            $playerCardLevelInfo = $this->redis->getPlayerUpdateCards($activityId, $batchNo, $this->uid, $cardPos, array('level_id'));
            if(empty($playerCardLevelInfo['level_id'])) {
                continue;
            }
            $currentLevelInfo = Static_Data::getTeamDefenseLevelInfo($playerCardLevelInfo['level_id']);
            // 奖励
            tt_reward_to_exchange([[Constant_Param::AWARD_TYPE_ITEM, $costItemId, $currentLevelInfo['exchange_num']]], $exchange);
            //删除升级记录
            $this->redis->delPlayerUpdateCards($activityId, $batchNo, $this->uid, $cardPos);
        }

        $exchangeResult = M('User_Player')->exchange($exchange);

        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('reset_upgrade' => 1));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);
        return array(
            'exchange' => $exchangeResult,
        );
    }

    /**
     * 初始化玩家球队保卫阵容等相关信息
     * @param $activityId
     * @param $batchNo
     * @param $teamId
     * @return array
     * @throws Exception
     */
    public function initPlayerTeamDefenseInfo($activityId, $batchNo) {
        $hasData = $this->redis->hasPlayerTeamDefenseInfo($activityId, $batchNo, $this->uid);
        if(empty($hasData)) {
            //玩家阵容
            $lineupId = M("User_Lineup")->getActivityLineupIdByType($this->uid, $activityId, $batchNo, Model_User_Lineup::LINEUP_TYPE_TEAM_DEFENSE);
            $nowTime = tt_time();
            $teamDefenseStageList = Static_Data::getTeamDefenseStageList();
            //获取球队保卫等级列表
            $teamDefenseLevelList = Static_Data::getTeamDefenseStageLevelList();
            $level = current($teamDefenseLevelList);
            $teamDefenseStageId = current($teamDefenseStageList[$level]);
            $playerTeamDefenseInfo = array(
                'player_id' => $this->uid,
                'pre_stage_id' => 0,
                'current_stage_id' => $teamDefenseStageId, // 当前关卡id
                'lineup_id' => $lineupId,
                'create_time' => $nowTime,
                'challenge_time' => $nowTime,
                'challenge_times' => 0,
                'score' => 0,//积分
                'cost_score' => 0,//消耗的积分数
                'open_box_num' => 0,
                'win_num' => 0,//胜利数
                'last_give_time' => 0,
                'give_times' => 0,
            );

            $this->redis->setPlayerTeamDefenseInfo($activityId, $batchNo, $this->uid, $playerTeamDefenseInfo, $this->playerExpireTime);
        } else {
            $playerTeamDefenseInfo = $this->redis->getPlayerTeamDefenseInfo($activityId, $batchNo, $this->uid);
        }

        return $playerTeamDefenseInfo;
    }

    /**
     * 获得玩家vip配置
     * @param $playerId
     * @return int
     */
    private function _getVipConfig($type, $playerId) {
        //获取玩家当前等级
        $player = Redis('Player')->getPlayerById($playerId, ['vip']);
        return (int)M('User_VipPrivilege')->vvip($type, $player['vip']);
    }

    /**
     * 购买挑战次数
     * @param $activityId
     * @param $num
     * @return array|int
     * @throws Exception
     */
    public function buyChallenge($activityId, $num) {
        $this->addLock();
        $now = tt_time();
        //活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        //活动时间检查
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE, 'end_time');
        $batchNo = $activityInfo['batch_no'];

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TEAM_DEFENSE_CONFIG, true);
        $date = date('Ymd');
        $buyNum = $this->redis->getPlayerDateBuyList($activityId, $batchNo, $date, $this->uid);
        if(!empty($config['buy_challenge_max_num']) && $buyNum + $num >= $config['buy_challenge_max_num']) {
            E(Constant_Status::TEAM_DEFENSE_BUY_CHALLENGE_NUM_MAX);
        }
        //获取玩家阵容ID
        $playerTeamDefenseInfo = $this->redis->getPlayerTeamDefenseInfo($activityId, $batchNo, $this->uid);
        if(empty($playerTeamDefenseInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TEAM_DEFENSE_CONFIG, true);
        if (empty($config)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $exchange = array();
        tt_cost_to_exchange(array(array($config['cost_buy_challenge_type'], 0, $config['cost_buy_challenge_num'] * $num)), $exchange);
        $exchangeResult = M("User_Player")->exchange($exchange);
        $buyInfo = array(
            'num' => $num,
            'buy_num' => $num,
            'update_time' => $now,
        );
        $this->redis->setPlayerChallengeDateInfo($activityId, $batchNo, $buyInfo, $this->uid, $this->playerExpireTime);

        $expireTime = $activityInfo['reward_end_time'] - $now + 86400 * 7;
        $this->redis->addPlayerDateBuyList($activityId, $batchNo, $date, $num, $this->uid, $expireTime);

        //活动消耗钻石
        M('Common_Tracer')->trace(Model_Common_Tracer::ACTIVITY_TEAM_DEFENSE_COST, $this->uid, $config['cost_buy_challenge_num'] * $num, self::BUY_COST_NUM, array($activityId, $batchNo, $config['cost_buy_challenge_type']));

        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group']);
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);
        return array(
            'exchange' => $exchangeResult,
        );
    }

    /**
     * @desc 获取挂机信息
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function getTeamDefenseOnHookInfo($activityId){
        $this->addLock();
        //获取关卡掉落类型列表
        $staticDropList = Static_Data::getTeamDefenseDropList($activityId);
        if(empty($staticDropList)) {
            E(Constant_Status::PARAM_ERROR);
        }
        //活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        //活动时间检查
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE, 'end_time');
        $batchNo = $activityInfo['batch_no'];
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TEAM_DEFENSE_CONFIG, true);
        if (empty($config['settlement_seconds'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取玩家关卡信息
        $playerTeamDefenseInfo = $this->redis->getPlayerTeamDefenseInfo($activityId, $batchNo, $this->uid, array('pre_stage_id', 'on_hook_last_time', 'on_hook_period', 'on_hook_reward', 'on_hook_fixed_period', 'on_hook_fixed_reward', 'on_hook_fixed_last_time', 'on_hook_box_times', 'on_hook_rate_box_times'));
        $playerTeamDefenseInfo['pre_stage_id'] = (int)$playerTeamDefenseInfo['pre_stage_id'];
        //最后一次有结算时间
        $lastStartTime = (int)$playerTeamDefenseInfo['on_hook_last_time'];

        //是否可挂机
        if (empty($playerTeamDefenseInfo['pre_stage_id']) || $playerTeamDefenseInfo['pre_stage_id'] < $config['on_hook_stage_id']){
            E(Constant_Status::STAGE_ON_HOOK_STAGE_NOT_ENOUGH);
        }

        //能领取的奖励
        $canGainRewardList = $hookData = array();

        $currTime = tt_time();


        //本次总计算次数
        $totalTimes = 0;

        //奖励
        $onHookRewardList = $onHookFixedRewardList = array();

        //当前已挂机，但未领取的时间
        $onHookTime = $onHookFixedTime = 0;

        //挂机时间上限
        $onHookMaxTime = $this->getOnHookMaxTime();

        if (!empty($playerTeamDefenseInfo['on_hook_period'])){
            if (($currTime - $playerTeamDefenseInfo['on_hook_period']) > $onHookMaxTime){
                $endTime = $playerTeamDefenseInfo['on_hook_period'] + $onHookMaxTime;
            }else{
                $endTime = $currTime;
            }

            //当前已挂机，但未领取的时间
            $onHookTime = $endTime - $playerTeamDefenseInfo['on_hook_period'];

            $playerStageOnHookList = $this->redis->getPlayerActivityTeamDefenseOnHookList($activityId, $batchNo, $this->uid, $playerTeamDefenseInfo['on_hook_period']);
            if (!empty($playerStageOnHookList)){

                $onHookTimeList = array_keys($playerStageOnHookList);
                sort($onHookTimeList);

                foreach ($onHookTimeList as $index => $onHookStartTime){
                    //结束时间
                    if (!empty($onHookTimeList[$index+1])){
                        $currEndTime = $onHookTimeList[$index+1] - 1;
                        //超过上限
                        if ($currEndTime > $endTime){
                            $currEndTime = $endTime;
                        }
                    }else{
                        $currEndTime = $endTime;
                    }

                    //如果上一个关卡不足12秒，则开始时间以上一个关卡的开始时间算
                    $startTime = !empty($lastStartTime) ? $lastStartTime : $onHookStartTime;

                    $subTime = $currEndTime - $startTime;
                    if ($subTime >= $config['settlement_seconds']){
                        //余数
                        $remainderTime = $subTime % $config['settlement_seconds'];

                        if ($remainderTime){
                            $subTime -= $remainderTime;
                            if (!empty($onHookTimeList[$index+1])){
                                $lastStartTime = $currEndTime - $remainderTime;
                            }
                        }else{
                            $lastStartTime = 0;
                        }

                        $times = intval($subTime/$config['settlement_seconds']);

                        $canGainRewardList[] = array('stage_id' => $playerStageOnHookList[$onHookStartTime], 'num' => $times, 'drop_num' => $times);
                        $totalTimes += $times;
                    }else{
                        if (empty($lastStartTime)){
                            $lastStartTime = $currEndTime;
                        }
                    }
                }
            }

            //本次计算截止时间
            if (!empty($playerTeamDefenseInfo['on_hook_last_time'])){
                $lastTotalStartTime = $playerTeamDefenseInfo['on_hook_last_time'];
            }else{
                $lastTotalStartTime = $playerTeamDefenseInfo['on_hook_period'];
            }

            $hookCurrEndTime = $lastTotalStartTime + $config['settlement_seconds'] * $totalTimes;

            if (!empty($playerTeamDefenseInfo['on_hook_reward'])){
                $onHookRewardList = json_decode($playerTeamDefenseInfo['on_hook_reward'], true);
            }



            //最后一次获得宝箱的次数
            $onHookLastBoxTimes = $playerTeamDefenseInfo['on_hook_box_times'] ?? 0;
            //最后一次获得红色宝箱的时间
            $onHookLastRateBoxTimes = $playerTeamDefenseInfo['on_hook_rate_box_times'] ?? 0;
            if(!empty($canGainRewardList)){
                //保护宝箱掉落次数
                $bingo = $config['bingo'] ?? 0;

                //反保护红色宝箱
                $deBingo = $config['de_bingo'] ?? 0;

                foreach ($canGainRewardList as $v){
                    $staticStageInfo = Static_Data::getTeamDefenseStageInfo($v['stage_id']);

                    for ($i = 1; $i <= $v['num']; $i ++) {
                        $dropWeightList = array();
                        foreach ($staticDropList as $staticDropId => $weight) {
                            $staticTeamDefenseInfo = Static_Data::getTeamDefenseDropInfo($staticDropId);
                            //获取宝箱的数量
                            if(!empty($bingo) && $onHookLastBoxTimes > $bingo && empty($staticTeamDefenseInfo['type'])) {
                                continue;
                            }
                            //箱子掉落保护 时间 秒
                            if(!empty($deBingo) && $onHookLastRateBoxTimes < $deBingo && $staticTeamDefenseInfo['type'] == 2) {
                                continue;
                            }
                            $dropWeightList[$staticDropId] = $staticStageInfo['add_weight'] + $weight;
                        }
                        $dropId = tt_random_by_weight($dropWeightList, 1);
                        $teamDefenseInfo = Static_Data::getTeamDefenseDropInfo($dropId);
                        if(!empty($teamDefenseInfo['reward_detail_id'])) {
                            //获取宝箱的的随机次数
                            if(!empty($teamDefenseInfo['type'])) {
                                //抽到宝箱重置次数
                                $onHookLastBoxTimes = 0;
                            } else {
                                $onHookLastBoxTimes ++;
                            }

                            //稀有宝箱
                            if($teamDefenseInfo['type'] == 2){
                                //抽到稀有重置次数
                                $onHookLastRateBoxTimes = 0;
                            } else {
                                $onHookLastRateBoxTimes ++;
                            }

                            //获取奖励奖品
                            $rewardDetailInfo = Static_Data::getRewardDetailInfo($teamDefenseInfo['reward_detail_id']);
                            //根据倍数量计算获得的奖励数量(包含小数) 进一取整
                            if (!empty($rewardDetailInfo['awards'])){
                                $onHookRewardList[] = $rewardDetailInfo['awards'];
                            }
                        }
                    }
                }

            }

            //最后一次结算时间&最后一次普通奖励&最后一次掉落奖励
            if (!empty($onHookRewardList)){
                $hookData['on_hook_last_time'] = $hookCurrEndTime;
                $hookData['on_hook_reward'] = json_encode($onHookRewardList);
                $hookData['on_hook_box_times'] = $onHookLastBoxTimes;
                $hookData['on_hook_rate_box_times'] = $onHookLastRateBoxTimes;
            }
        }
        $args = json_decode($activityInfo['arg'], true);

        //固定掉落
        if (!empty($playerTeamDefenseInfo['on_hook_fixed_period'])){
            if (($currTime - $playerTeamDefenseInfo['on_hook_fixed_period']) > $onHookMaxTime){
                $endTime = $playerTeamDefenseInfo['on_hook_fixed_period'] + $onHookMaxTime;
            }else{
                $endTime = $currTime;
            }

            //当前已挂机，但未领取的时间
            $onHookFixedTime = $endTime - $playerTeamDefenseInfo['on_hook_fixed_period'];

            //固定产出
            if (!empty($playerTeamDefenseInfo['on_hook_fixed_reward'])){
                $onHookFixedRewardList = json_decode($playerTeamDefenseInfo['on_hook_fixed_reward'], true);
            }
            //主力提升券

            //本次计算截止时间
            if (!empty($playerTeamDefenseInfo['on_hook_fixed_last_time'])){
                $lastTotalStartTime = $playerTeamDefenseInfo['on_hook_fixed_last_time'];
            }else{
                $lastTotalStartTime = $playerTeamDefenseInfo['on_hook_fixed_period'];
            }

            $addStartTimes = intval(($endTime - $lastTotalStartTime) / $config['fixed_settlement_seconds']);
            $playerStageInfo = Static_Data::getTeamDefenseStageInfo($playerTeamDefenseInfo['pre_stage_id']);
            $addStartTimes = floor($addStartTimes * $playerStageInfo['fixed_drop_ratio']);
            if($addStartTimes > 0) {
                $hookCurrEndTime = $lastTotalStartTime + $config['fixed_settlement_seconds'] * $addStartTimes;
                if(!empty($args['hook_start_reward'])) {

                    $rewardStartInfo = Static_Data::getRewardDetailInfo($args['hook_start_reward']);
                    if (!empty($rewardStartInfo['awards'])){
                        foreach ($rewardStartInfo['awards'] as &$awardValue){
                            $awardValue['2'] = ceil($awardValue['2'] * $addStartTimes);
                        }
                        $onHookFixedRewardList[] = $rewardStartInfo['awards'];
                    }
                }

                if(!empty($args['hook_bench_reward'])) {
                    $rewardBenchInfo = Static_Data::getRewardDetailInfo($args['hook_bench_reward']);
                    if (!empty($rewardBenchInfo['awards'])){
                        foreach ($rewardBenchInfo['awards'] as &$awardValue){
                            $awardValue['2'] = ceil($awardValue['2'] * $addStartTimes);
                        }
                        $onHookFixedRewardList[] = $rewardBenchInfo['awards'];
                    }
                }
                if(!empty($onHookFixedRewardList)) {
                    $hookData['on_hook_fixed_reward'] = json_encode($onHookFixedRewardList);
                    $hookData['on_hook_fixed_last_time'] = $hookCurrEndTime;
                }
            }
        }

        if(!empty($hookData)) {
            $this->redis->setPlayerTeamDefenseInfo($activityId, $batchNo, $this->uid, $hookData, $this->playerExpireTime);
        }

        //奖励
        $onHookRewardListView = (!empty($onHookRewardList)) ? tt_view_total_rewards($onHookRewardList) : array();
        $onHookFixedRewardView = (!empty($onHookFixedRewardList)) ? tt_view_total_rewards($onHookFixedRewardList) : array();
        $showFixedRewardView = array();
        if(empty($onHookFixedRewardView)) {
            //固定奖励单独显示
            $showFixedRewardList = array();
            $rewardStartInfo = Static_Data::getRewardDetailInfo($args['hook_start_reward']);
            if (!empty($rewardStartInfo['awards'])){
                foreach ($rewardStartInfo['awards'] as &$awardValue){
                    $awardValue['2'] = 0;
                }
                $showFixedRewardList[] = $rewardStartInfo['awards'];
            }

            $rewardBenchInfo = Static_Data::getRewardDetailInfo($args['hook_bench_reward']);
            if (!empty($rewardBenchInfo['awards'])){
                foreach ($rewardBenchInfo['awards'] as &$awardValue){
                    $awardValue['2'] = 0;
                }
                $showFixedRewardList[] = $rewardBenchInfo['awards'];
            }
            //限时的固定奖励
            if($showFixedRewardList) {
                $showFixedRewardView = tt_view_total_rewards($showFixedRewardList);
            }
        }


        return array(
            'on_hook_fixed_reward_list' => $onHookFixedRewardView,
            'on_hook_reward_list' => $onHookRewardListView,
            'show_hook_fixed_reward_list' => $showFixedRewardView,
            'on_hook_time'        => $onHookTime,
            'on_hook_max_time'    => $onHookMaxTime,
            'on_hook_fixed_time'  => $onHookFixedTime,
        );
    }

    /**
     * @desc 领取挂机奖励
     * @param $activityId
     * @return mixed
     * @throws Exception
     */
    public function gainTeamDefenseOnHookReward($activityId){
        $this->addLock();

        //活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        //活动时间检查
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE, 'end_time');
        $batchNo = $activityInfo['batch_no'];
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TEAM_DEFENSE_CONFIG, true);
        if (empty($config['settlement_seconds'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取玩家关卡信息
        $playerTeamDefenseInfo = $this->redis->getPlayerTeamDefenseInfo($activityId, $batchNo, $this->uid, array('pre_stage_id', 'on_hook_last_time', 'on_hook_period', 'on_hook_reward', 'on_hook_fixed_period', 'on_hook_fixed_reward', 'on_hook_fixed_last_time'));
        //没有可领取挂机奖励
        if (empty($playerTeamDefenseInfo['on_hook_reward']) && empty($playerTeamDefenseInfo['on_hook_fixed_reward'])){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //--1.领取奖励
        $exchange = array();

        $currTime = tt_time();
        $hookData = $exchangeRes = array();
        //随机奖励
        if(!empty($playerTeamDefenseInfo['on_hook_reward'])) {
            $playerTeamDefenseInfo['on_hook_reward'] = json_decode($playerTeamDefenseInfo['on_hook_reward'], true);
            foreach ($playerTeamDefenseInfo['on_hook_reward'] as $awards){
                tt_reward_to_exchange($awards, $exchange);
            }
            $hookData['on_hook_period'] = $currTime;
            $hookData['on_hook_last_time'] = 0;
            $hookData['on_hook_reward'] = 0;
            //--2.设置玩家关卡信息(重置上一次奖励信息)
            $stageId = $playerTeamDefenseInfo['pre_stage_id'];
            //添加玩家关卡挂机列表
            $this->redis->addPlayerActivityTeamDefenseOnHookList($activityId, $batchNo, $this->uid, $currTime, $stageId, $currTime, $this->playerExpireTime);
            //设置玩家关卡挂机信息
            $this->redis->addPlayerActivityTeamDefenseOnHookInfo($activityId, $batchNo, $this->uid, $currTime, array('stage_id' => $stageId), $this->playerExpireTime);
        }

        //固定奖励
        if(!empty($playerTeamDefenseInfo['on_hook_fixed_reward'])) {
            $playerTeamDefenseInfo['on_hook_fixed_reward'] = json_decode($playerTeamDefenseInfo['on_hook_fixed_reward'], true);
            foreach ($playerTeamDefenseInfo['on_hook_fixed_reward'] as $awards){
                tt_reward_to_exchange($awards, $exchange);
            }
            $hookData['on_hook_fixed_period'] = $currTime;
            $hookData['on_hook_fixed_last_time'] = 0;
            $hookData['on_hook_fixed_reward'] = 0;
        }

        if(!empty($exchange)) {
            $exchangeRes = M('User_Player')->exchange($exchange);
            //活动红点重置
            $onHookPeriod = !empty($hookData['on_hook_period']) ? $hookData['on_hook_period'] : 0;
            $onHookFixedPeriod = !empty($hookData['on_hook_fixed_period']) ? $hookData['on_hook_fixed_period'] : 0;
            $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('on_hook_period' => $onHookPeriod, 'on_hook_fixed_period' => $onHookFixedPeriod));
            M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);
            //设置玩家关卡信息
            $this->redis->setPlayerTeamDefenseInfo($activityId, $batchNo, $this->uid, $hookData, $this->playerExpireTime);
        }

        $result = array(
            'exchange'   => $exchangeRes,
        );

        return $result;
    }

    /**
     * @desc 获取最大挂机时间
     * @param $config
     * @return float|int
     */
    public function getOnHookMaxTime(){
        //获取玩家当前等级
        $player = Redis('Player')->getPlayerById($this->uid, ['id', 'level', 'vip']);
        $hour = (int)M('User_VipPrivilege')->vvip(Model_User_VipPrivilege::VIP_TYPE_TEAM_DEFENSE_HOOK_MAX_HOUR, $player['vip']);
        return $hour * 3600;
    }

    /**
     * 获取卡牌可升级红点
     * @param $activityInfo
     * @param array $info
     * @return int
     * @throws Exception
     */
    public function getTeamDefenseCardsUpgradeRed($activityInfo, $info = array()) {
        //挂机红点
        $currTime = tt_time();
        $flag = 0;
        if($currTime > $activityInfo['end_time']) {
            return $flag;
        }
        //一键升级后触发红点
        if(!empty($info['on_key_upgrade'])) {
            return 0;
        }
        $args = json_decode($activityInfo['arg'], true);
        //支持球队类型
        if(empty($args) || empty($args['team'])) {
            return $flag;
        }
        //获取配置信息
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TEAM_DEFENSE_CONFIG, true);
        if (empty($config)){
            return $flag;
        }

        $batchNo = $activityInfo['batch_no'];

        //获取玩家首发道具数量
        $playerStartItemNum = M('User_PlayerBag')->getItemNum($args['start_pos_item']);
        //获取玩家替补道具数量
        $playerBenchItemNum = M('User_PlayerBag')->getItemNum($args['bench_pos_item']);
        //获取玩家阵容ID
        $playerTeamDefenseInfo = $this->redis->getPlayerTeamDefenseInfo($activityInfo['id'], $batchNo, $this->uid);
        if(empty($playerTeamDefenseInfo)) {
            return $flag;
        }

        //获取玩家阵容ID
        $playerTeamDefenseInfo['lineup_id'] = M("User_Lineup")->getActivityLineupIdByType($this->uid, $activityInfo['id'], $batchNo, Model_User_Lineup::LINEUP_TYPE_TEAM_DEFENSE);
        //玩家阵容
        $lineupInfo = M('User_Lineup')->getLineupInfo($playerTeamDefenseInfo['lineup_id']);
        if(empty($lineupInfo)){
            return $flag;
        }
        if(!empty($lineupInfo['lineup_cards'])) {
            foreach ($lineupInfo['lineup_cards'] as $pos => $lineupCardInfo) {
                //玩家位置升级详情
                $playerCardLevelInfo = $this->redis->getPlayerUpdateCards($activityInfo['id'], $batchNo, $this->uid, $pos, array('level_id'));
                if(empty($playerCardLevelInfo['level_id'])) {
                    $nextLevelId = Static_Data::getTeamDefenseMinLevel($pos);
                } else {
                    $currentLevelInfo = Static_Data::getTeamDefenseLevelInfo($playerCardLevelInfo['level_id']);

                    if(!empty($currentLevelInfo['next_level_id'])) {
                        $nextLevelId = $currentLevelInfo['next_level_id'];
                    }
                }
                if(empty($nextLevelId)) {
                    continue;
                }

                //升级之后触发红点
                if(!empty($info['pos'])) {
                    if($info['level_id'] <= $nextLevelId) {
                        continue;
                    }
                }

                $nextLevelInfo = Static_Data::getTeamDefenseLevelInfo($nextLevelId);

                //经验是否满足下一级升级
                if($pos <= Model_User_Lineup::STARTERS_MAX_POS) {
                    if($playerStartItemNum >= $nextLevelInfo['exp']) {
                        $flag = 1;
                        break;
                    }
                } else {
                    if($playerBenchItemNum >= $nextLevelInfo['exp']) {
                        $flag = 1;
                        break;
                    }
                }
            }
        }
        return $flag;
    }

    /**
     * 获取保卫战可领奖红点
     * @param $activityInfo
     * @param array $info
     * @return int
     * @throws Exception
     */
    public function getTeamDefensePointsRewardRed($activityInfo, $info = array()) {
        //活动信息
        $batchNo = $activityInfo['batch_no'];

        $flag = 0;
        if(empty($activityInfo)){
            return $flag;
        }

        //获取玩家积分数
        $playerTeamDefenseInfo = $this->redis->getPlayerTeamDefenseInfo($activityInfo['id'], $batchNo, $this->uid, array('score', 'open_box_num', 'cost_score'));
        //19球队保卫积分奖励 20开启宝箱数量 - 去除兑换积分奖励红点
//        'score_reward_info' => Constant_Param::ACTIVITY_TEAM_DEFENSE_SCORE_TYPE,
        foreach(array('open_box_num' => Constant_Param::ACTIVITY_TEAM_DEFENSE_OPEN_BOX_NUM_TYPE) as $key => $type) {
            if($type == Constant_Param::ACTIVITY_TEAM_DEFENSE_SCORE_TYPE) {
                $playerScore = $playerTeamDefenseInfo['score'] - $playerTeamDefenseInfo['cost_score'] ?? 0;
            } else {
                $playerScore = $playerTeamDefenseInfo['open_box_num'] ?? 0;
            }
            $pointsRewardList = Static_Data::getPointsRewardList($type, $activityInfo['is_new_template'] ? 1 : $batchNo);
            foreach ($pointsRewardList as $pointsRewardId) {
                $pointsRewardInfo = Static_Data::getPointsRewardInfo($pointsRewardId);
                $receivedNum = $this->redis->hasRewardDefenseReceived($activityInfo['id'], $batchNo, $this->uid, $pointsRewardId);

                //领奖之后触发红点
                if(!empty($info['points_reward_id'])) {
                    $receivedNum ++;
                }

                if($type == Constant_Param::ACTIVITY_TEAM_DEFENSE_SCORE_TYPE) {
                    //次数限制
                    if(!empty($pointsRewardInfo['limit_times'])) {
                        if($receivedNum < $pointsRewardInfo['limit_times']) {
                            if($playerScore >= $pointsRewardInfo['num']) {
                                $flag = 1;
                                break;
                            }
                        }
                    } else {
                        if($playerScore >= $pointsRewardInfo['num']) {
                            $flag = 1;
                            break;
                        }
                    }
                } else {
                    if(empty($receivedNum)) {
                        if($playerScore >= $pointsRewardInfo['num']) {
                            $flag = 1;
                            break;
                        }
                    }
                }
            }
        }

        return $flag;
    }

    /**
     * @desc 挂机红点
     * @param $activityInfo
     * @param array $info
     * @return int
     * @throws Exception
     */
    public function getPlayerTeamDefenseHookRed($activityInfo, $info = array()){
        //挂机红点
        $currTime = tt_time();
        $flag = 0;
        if($currTime > $activityInfo['end_time']) {
            return $flag;
        }
        $batchNo = $activityInfo['batch_no'];
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TEAM_DEFENSE_CONFIG, true);
        if (empty($config['settlement_seconds']) || empty($config['fixed_settlement_seconds'])){
            return $flag;
        }

        //获取玩家关卡信息
        $playerTeamDefenseInfo = $this->redis->getPlayerTeamDefenseInfo($activityInfo['id'], $batchNo, $this->uid, array('on_hook_period', 'on_hook_fixed_period'));
        $hookPeriod = !empty($info['on_hook_period']) ? $info['on_hook_period'] : $playerTeamDefenseInfo['on_hook_period'];
        if (!empty($hookPeriod)){

            //超过30分的挂机奖励未领取
            if ($currTime - $hookPeriod >= 1800){
                return 1;
            }
        }

        /*$fixedHookPeriod = !empty($info['on_hook_fixed_period']) ? $info['on_hook_fixed_period'] : $playerTeamDefenseInfo['on_hook_fixed_period'];
        if (!empty($fixedHookPeriod)){
            //超过时间的挂机奖励未领取
            if ($currTime - $fixedHookPeriod >= $config['fixed_settlement_seconds']){
                return 1;
            }
        }*/

        return $flag;
    }

    /**
     * 获取体力红点
     * @param $activityInfo
     * @param array $info
     * @return int
     */
    public function getTeamDefenseChallengeTimesRed($activityInfo, $info = array()) {
        //大于等于这个体力才显示红点 王云飞 2024-01-26 15:00
        $flag = 0;
        $nowTime = tt_time();
        if($nowTime > $activityInfo['end_time']) {
            return $flag;
        }
        $baseNum = 10;
        $batchNo = $activityInfo['batch_no'];
        $hasNum = $this->redis->getPlayerChallengeTimes($activityInfo['id'], $batchNo, $this->uid); // 玩家挑战次数
        $uesNum = $info['cost_challenge_times'] ?? 0;

        if($hasNum - $uesNum >= $baseNum) {
            $flag = 1;
        }

        return $flag;
    }

    /**
     * 宝箱可开红点
     * @param $activityInfo
     * @param array $info
     * @return int
     * @throws Exception
     */
    public function getTeamDefenseItemRed($activityInfo, $info = array()) {
        $batchNo = $activityInfo['batch_no'];
        $teamDefenseItemList = Static_Data::getTeamDefenseItemList($activityInfo['id']);
        $flag = 0;
        $nowTime = tt_time();
        foreach ($teamDefenseItemList as $itemId => $teamDefenseInfo) {
            $hasNum = M('User_PlayerBag')->getItemNum($itemId);

            if(empty($hasNum)) {
                continue;
            }

            if(!empty($info['item_id'])) {
                $hasNum = $hasNum - $info['item_num'];
            }

            if($hasNum <= 0) {
                continue;
            }

            $type = $teamDefenseInfo['type'];
            $coolTime = $teamDefenseInfo['cooling_time'];
            $openBoxTime = $this->redis->getPlayerOpenBoxTime($activityInfo['id'], $batchNo, $this->uid, $type);
            if(empty($openBoxTime) || $nowTime > $openBoxTime + $coolTime) {
                $flag = 1;
                break;
            }
        }

        return $flag;
    }

    /**
     * 设置是否跳过动画
     * @param $activityId
     * @param $isSkip
     * @return bool
     * @throws Exception
     */
    public function setSkipChallenge($activityId, $isSkip) {
        $this->addLock();

        //活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        //活动时间检查
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE, 'end_time');
        $info = array(
            'is_skip' => $isSkip,
        );
        $this->redis->setPlayerChallengeDateInfo($activityId, $activityInfo['batch_no'], $info, $this->uid, $this->playerExpireTime);
        return true;
    }

    /*
     * 是否达到满体力
     */
    public function powerIsFull(){
        //参数配置
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TEAM_DEFENSE_CONFIG, true);
        if (empty($config)){
            return 0;
        }

        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE);
        if(!empty($activityList)) {
            $vipNum = $this->_getVipConfig(Model_User_VipPrivilege::VIP_TYPE_TEAM_DEFENSE_FREE_NUM, $this->uid);
            foreach ($activityList as $staticActivityInfo) {
                $activityId = $staticActivityInfo['id'];
                $batchNo = date('Ymd', $staticActivityInfo['start_time']);

                $playerChallengeDateInfo = $this->redis->getPlayerChallengeDateInfo($activityId, $batchNo, $this->uid); // 玩家挑战次数
                if(!isset($playerChallengeDateInfo['create_time'])) {
                    continue;
                }
                $playerTeamDefenseInfo = $this->redis->getPlayerTeamDefenseInfo($activityId, $batchNo, $this->uid);

                if(empty($playerChallengeDateInfo['last_give_time'])) {
                    $lastGiveTime = $playerTeamDefenseInfo['challenge_time'];
                } else {
                    //如果当日有挑战，取玩家身上的时间和次数
                    $lastGiveTime = $playerChallengeDateInfo['last_give_time'];
                }

                $totalTimes = $playerChallengeDateInfo['num'];
                if($totalTimes < $vipNum) {
                    $nowTime = tt_time();
                    if ($lastGiveTime + $config['give_time'] < $nowTime) {
                        //计算恢复体力是否到最大值
                        $giveTimes = intdiv($nowTime - $lastGiveTime, $config['give_time']);
                        if($giveTimes <= 0) {//已满
                            return 1;
                        }
                        $totalTimes = $giveTimes + $playerChallengeDateInfo['num'];
                    }
                }
                if($totalTimes >= $vipNum) {
                    return 1;
                }
            }
        }
        return 0;
    }
}