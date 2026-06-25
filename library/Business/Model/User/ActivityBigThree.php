<?php
/**
 * 传奇3V3(开发时间不够,这是一个临时拼凑的活动)
 * 单个活动的arg里面配总榜开始时间和结束时间
 */
class Model_User_ActivityBigThree extends Model_User_Activity {

    /** @var Model_Redis_ActivityBigThree $redis */
    private $redis;

    private $bigServerId;

    public function __construct(){
        parent::__construct();
        $this->redis = Redis('ActivityBigThree');
        $this->bigServerId = C('APP_INFO.server_id');
    }

    const MAX_FIGHT_TIMES = 10;

    const SCORE_TYPE = 1; //累计积分
    const FIGHT_NUM_TYPE = 2; //累计次数

    /**
     * 获得抽奖列表
     * @param $activityId
     * @return array|bool
     * @throws Exception
     */
    function getBigThreeIndex($activityId) {
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_BIG_THREE, 'reward_end_time');

        $args = json_decode($activityInfo['arg'], true);
        //支持球队类型
        if(empty($args)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $playerItemNum = 0;
        if($args['cost_type'] == Constant_Param::AWARD_TYPE_ITEM) {
            if(empty($args['cost_item_id']) || empty($args['ratio'])) {
                E(Constant_Status::CONFIG_ERROR);
            }
            $itemInfo = Static_Data::getItemInfo($args['cost_item_id']);
            $args['cost_item_info'] = tt_get_item_info($itemInfo);
            $playerItemNum = M('User_PlayerBag')->getItemNum($args['cost_item_id']);
        }

        //获取道具数量
        $hasItemNum = M('User_PlayerBag')->getItemNum($args['big_three_item_id']);

        //奖励
        //每次参与的额外奖励
        $viewRewardInfo = array();
        if(!empty($args['reward_detail_id'])) {
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($args['reward_detail_id']);
            $viewRewardInfo = tt_get_view_rewards($rewardDetailInfo['awards']);
        }

        //积分奖励红点
        $pointsRed = $this->getPointsRewardRed($activityInfo);

        //广告
        $adInfo = M('User_Ad')->getAdInfo(Model_User_Ad::AD_TYPE_3V3, $activityId);
        if(empty($adInfo)){
            $adInfo = M('User_Ad')->getAdInfo(Model_User_Ad::AD_TYPE_3V3);
        }
        return array(
            'arg' => $args,
            'end_time' => $activityInfo['end_time'],
            'reward_end_time' => $activityInfo['reward_end_time'],
            'content' => $activityInfo['content'],
            'image' => $activityInfo['image'],
            'image_bg' => $activityInfo['image_bg'],
            'title' => $activityInfo['title'],
            'is_free' => 0,
            'big_three_item_num' => $hasItemNum,
            'reward_info' => $viewRewardInfo,
            'points_red' => $pointsRed,
            'player_item_num' => $playerItemNum,
            'ad_info'=>$adInfo
        );
    }

    /**
     * 积分奖励列表
     * @param $activityId
     * @return array[]
     * @throws Exception
     */
    public function getPointsReward($activityId) {
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_BIG_THREE, 'reward_end_time');

        //获取详情
        $playerBigThreeInfo = $this->redis->getPlayerBigThree($activityId, $activityInfo['batch_no'], $this->uid, ['fight_score', 'fight_num']);
        //最大积分
        $fightScore = $playerBigThreeInfo['fight_score'] ?: 0;
        $fightNum = $playerBigThreeInfo['fight_num'] ?: 0;

        $pointsRewardList = Static_Data::getPointsRewardList(Constant_Param::ACTIVITY_BIG_THREE_POINTS_TYPE, $activityId);

        $rewardList = array();
        foreach ($pointsRewardList as $pointsRewardId) {
            $scoreRewardInfo = Static_Data::getPointsRewardInfo($pointsRewardId);
            if(empty($scoreRewardInfo)) {
                E(Constant_Status::CONFIG_ERROR);
            }
            $rewardInfo = Static_Data::getRewardDetailInfo($scoreRewardInfo['reward_detail_id']);
            if(!empty($rewardInfo)){
                $scoreRewardInfo['reward_info'] = tt_get_view_rewards($rewardInfo['awards']);
            }
            //is_receive 0未达成  1可领取 2已领取
            //获取玩家领取状态
            $scoreRewardInfo['is_receive'] = 0;
            //获取领奖记录
            $hasReceived = $this->redis->getPlayerBigThreePointsReward($activityId, $activityInfo['batch_no'], $this->uid, $pointsRewardId);
            if(!empty($hasReceived)) {
                $scoreRewardInfo['is_receive'] = 2;
            } else {
                if($scoreRewardInfo['num_type'] == self::SCORE_TYPE) {
                    if($fightScore >= $scoreRewardInfo['num']) {
                        $scoreRewardInfo['is_receive'] = 1;
                    }
                } else if($scoreRewardInfo['num_type'] == self::FIGHT_NUM_TYPE) {
                    if($fightNum >= $scoreRewardInfo['num']) {
                        $scoreRewardInfo['is_receive'] = 1;
                    }
                }
            }

            $rewardList[$scoreRewardInfo['num_type']][] = $scoreRewardInfo;
        }

        return array(
            'list' => $rewardList,
            'fight_score' => $fightScore,
            'fight_num' => $fightNum,
        );
    }

    /**
     * 领取奖励
     * @param $activityId
     * @param $pointsRewardId
     * @return array|int
     * @throws Exception
     */
    public function receivePointsReward($activityId, $pointsRewardId) {
        $this->addLock();
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_BIG_THREE, 'reward_end_time');
        $pointsRewardInfo = Static_Data::getPointsRewardInfo($pointsRewardId);
        if(empty($pointsRewardInfo)) {
            E(Constant_Status::CONFIG_ERROR);
        }
        if($pointsRewardInfo['type'] != Constant_Param::ACTIVITY_BIG_THREE_POINTS_TYPE) {
            E(Constant_Status::PARAM_ERROR);
        }

        //获取领奖记录
        $hasReceived = $this->redis->getPlayerBigThreePointsReward($activityId, $activityInfo['batch_no'], $this->uid, $pointsRewardId);
        if(!empty($hasReceived)) {
            E(Constant_Status::REWARD_HAS_DRAW);
        }

        //获取详情
        $playerBigThreeInfo = $this->redis->getPlayerBigThree($activityId, $activityInfo['batch_no'], $this->uid, ['fight_score', 'fight_num']);
        //最大积分
        $fightScore = $playerBigThreeInfo['fight_score'] ?: 0;
        $fightNum = $playerBigThreeInfo['fight_num'] ?: 0;
        if($pointsRewardInfo['num_type'] == self::SCORE_TYPE) {
            if($fightScore < $pointsRewardInfo['num']) {
                E(Constant_Status::ACTIVITY_NOT_ENOUGH);
            }
        } else if($pointsRewardInfo['num_type'] == self::FIGHT_NUM_TYPE) {
            if($fightNum < $pointsRewardInfo['num']) {
                E(Constant_Status::ACTIVITY_NOT_ENOUGH);
            }
        }

        // 发奖励
        $exchange = array();
        $reward = Static_Data::getRewardDetailInfo($pointsRewardInfo["reward_detail_id"]);
        tt_reward_to_exchange($reward["awards"], $exchange);
        $exchangeResult = M("User_Player")->exchange($exchange);

        //添加领取奖励记录
        $this->redis->setplayerBigThreePointsReward($activityId, $activityInfo['batch_no'], $this->uid, $pointsRewardId, array('create_time' => tt_time()), $this->playerExpireTime);

        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('points_id' => $pointsRewardId));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);

        return array(
            'exchange' => $exchangeResult,
        );
    }

    /**
     * 投掷骰子
     * @param $activityId
     * @param $num //次数
     * @return array
     * @throws Exception
     */
    public function fight($activityId, $num) {
        $this->addLock();
        //不能超过最大次数
        if($num > self::MAX_FIGHT_TIMES) {
            E(Constant_Status::PARAM_ERROR);
        }
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_BIG_THREE);

        //投掷价格
        $args = json_decode($activityInfo['arg'], true);
        if(empty($args['cost_type']) || empty($args['cost_num']) || empty($args['total_rank']['start_time'])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $totalRankBatchNo = date('Ymd', $args['total_rank']['start_time']);

        $exchange = array();
        $now = tt_time();

        $abilityScoreList = Static_Data::getActivityAbilityScoreList();
        if(empty($abilityScoreList)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取详情
        $playerBigThreeInfo = $this->redis->getPlayerBigThree($activityId, $activityInfo['batch_no'], $this->uid, array('fight_score', 'max_score', 'fight_num'));
        $oldMaxScore = $maxScore = (int)($playerBigThreeInfo['max_score'] ?: 0);
        $totalFightScore = $playerBigThreeInfo['fight_score'] ?: 0;
        //每日首次免费
        $day = date('Ymd');
        $isFree = 0;
        //扣资源
        if(empty($isFree) || $isFree < $num) {
            //如果是道具
            if($args['cost_type'] == Constant_Param::AWARD_TYPE_ITEM) {
                if(empty($args['cost_item_id']) || empty($args['ratio'])) {
                    E(Constant_Status::CONFIG_ERROR);
                }
                //计算扣除
                $playerItemNum = M('User_PlayerBag')->getItemNum($args['cost_item_id']);
                $playerCostNum = $args['cost_num'] * $num;//要扣除的券的数量
                if($playerCostNum > $playerItemNum){
                    $lackNum = abs($playerItemNum-$playerCostNum);//缺少的券量
                    $useNum = $lackNum * $args['ratio'];//钻石抵扣量
                    tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $useNum]], $exchange);
                    $playerCostNum = $playerItemNum;//扣券的量
                }
                if($playerCostNum > 0) {
                    tt_cost_to_exchange([[$args['cost_type'], $args['cost_item_id'], $playerCostNum]], $exchange);
                }
            } else {
                tt_cost_to_exchange(array(array($args['cost_type'], 0, $args['cost_num'] * $num)), $exchange);
            }
        }

        //次数
        $fightNum = (int)$playerBigThreeInfo['fight_num'];
        //每次参与的额外奖励
        $viewRewardInfo = array();
        if(!empty($args['reward_detail_id'])) {
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($args['reward_detail_id']);
            $viewRewardInfo = tt_get_view_rewards($rewardDetailInfo['awards']);
            tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange, $num);
        }

        //获取玩家阵容ID
        $lineupId = M("User_Lineup")->getActivityLineupIdByType($this->uid, $activityId, $activityInfo['batch_no'], Model_User_Lineup::LINEUP_TYPE_BIG_THREE);
        if(empty($lineupId)) {
            E(Constant_Status::LINEUP_NOT_EXIST);
        }

        //玩家阵容
        $lineupInfo = M('User_Lineup')->getLineupInfo($lineupId);
        if(empty($lineupInfo)) {
            E(Constant_Status::LINEUP_NOT_FULL);
        }

        if(empty($lineupInfo['lineup_cards'])) {
            E(Constant_Status::LINEUP_NOT_FULL);
        }

        //阵容上阵数量是否满足
        $filterLineup = array_filter($lineupInfo['lineup_cards']);
        if(count($filterLineup) != Model_User_Lineup::LINEUP_THREE_POS) {
            E(Constant_Status::LINEUP_NOT_FULL);
        }

        $hasNum = 0;
        $teamScoreAdd = $memberScoreAdd = 0;
        foreach ($lineupInfo['lineup_cards'] as $lineupCardInfo) {
            $playerCardsInfo = Redis('Cards')->getPlayerCardsInfo($lineupCardInfo['cards_id'], array('card_id'));
            $staticCardInfo = Static_Data::getCardInfo($playerCardsInfo['card_id']);
            if($staticCardInfo['team_id'] == $args['team_id']) {
                $hasNum ++;
            }

            if (!empty($args['template_member_adds'][$staticCardInfo['template_member_id']])) {
                $memberScoreAdd = (float)bcadd($memberScoreAdd, $args['template_member_adds'][$staticCardInfo['template_member_id']], 2);
            }
        }

        $list = array();
        $lineupAbility = $lineupInfo['lineup_info']['ability'];
        if(!empty($hasNum) && !empty($args['team_adds'][$hasNum])) {
            $teamScoreAdd = (float)$args['team_adds'][$hasNum];
        }
        //获得符合玩家当前战力的数据
        $abilityScoreInfo = $this->makeAbilityDiffScore($abilityScoreList, $lineupAbility);
        if(empty($abilityScoreInfo)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        //循环参与
        for ($i = 0; $i < $num; $i++) {
            $playerScore = mt_rand($abilityScoreInfo['min_score'], $abilityScoreInfo['max_score']);
            $npcScore = mt_rand($args['npc_min_score'], $args['npc_max_score']);
            //比分相同玩家比分-1
            $playerScore = $playerScore == $npcScore ? $playerScore - 1 : $playerScore;
            //1胜利 0失败
            $isWin = $playerScore > $npcScore ? 1 : 0;
            //传奇积分
            $baseScore = $isWin ? $args['win_base_score'] : 0;

            $scoreScore = $this->getMtRandScore2($playerScore, $args['score']);
            list($assists, $assistsScore) = $this->getMtRandScore($abilityScoreInfo['min_assists'], $abilityScoreInfo['max_assists'], $args['assists']);
            list($rebounds, $reboundsScore) = $this->getMtRandScore($abilityScoreInfo['min_rebounds'], $abilityScoreInfo['max_rebounds'], $args['rebounds']);
            list($steals, $stealsScore) = $this->getMtRandScore($abilityScoreInfo['min_steals'], $abilityScoreInfo['max_steals'], $args['steals']);
            list($blocks, $blocksScore) = $this->getMtRandScore($abilityScoreInfo['min_blocks'], $abilityScoreInfo['max_blocks'], $args['blocks']);
            list($fault, $faultScore) = $this->getMtRandScore($abilityScoreInfo['min_fault'], $abilityScoreInfo['max_fault'], $args['fault']);

            $fightScore = 0;
            foreach ([$scoreScore, $assistsScore, $reboundsScore, $stealsScore, $blocksScore] as $score) {
                $fightScore = (float)bcadd($fightScore, $score, 2);
            }
            $fightScore = (float)bcsub($fightScore, $faultScore, 2);
            $scoreRatio = (float)bcmul(mt_rand((int)bcmul($abilityScoreInfo['min_ratio'], 100), (int)bcmul($abilityScoreInfo['max_ratio'], 100)), 0.01, 2);
            $fightScore = (float)bcmul($fightScore, $scoreRatio, 2);

            $showFightScore = $fightScore;
            //加成积分
            foreach ([$teamScoreAdd, $memberScoreAdd] as $score) {
                $fightScore = (float)bcadd($fightScore, $score, 2);
            }

            //总的积分
            $currentTotalScore = (float)bcadd($fightScore, $baseScore, 2);
            $currentTotalScore = (int)bcmul($currentTotalScore, 100);
            $totalFightScore += $currentTotalScore;
            $maxScore = max($maxScore, $currentTotalScore);
            $info = array(
                'player_score' => $playerScore,
                'npc_score' => $npcScore,
                'is_win' => $isWin,
                'base_score' => $baseScore,
                'fight_score' => $showFightScore,
                'score' => $playerScore,
                'total_score' => $currentTotalScore,
                'ratio' => $scoreRatio,
                'assists' => $assists,
                'rebounds' => $rebounds,
                'steals' => $steals,
                'blocks' => $blocks,
                'fault' => $fault,
            );
            $list[] = $info;
        }

        $newRecord = $isFirst = 0;
        $expireTime = $activityInfo['reward_end_time'] - $now + 86400 * 7;
        $totalExpireTime = $args['total_rank']['end_time'] - $now + 86400 * 7;

        $serverGroupStr = $this->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);
        if ($maxScore > $oldMaxScore) {
            $playerInfo = M('User_Fight')->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);
            $this->redis->addPlayerBigThreeRank($activityId, $activityInfo['batch_no'], $serverGroupStr, $this->bigServerId, $this->uid, $maxScore, $expireTime);
            $addScore = $maxScore - $oldMaxScore;
            $this->redis->incrPlayerBigThreeTotalRank($totalRankBatchNo, $serverGroupStr, $this->bigServerId, $this->uid, $addScore, $totalExpireTime);
            $this->redis->incrPlayerBigThreeTotalScore($totalRankBatchNo, $serverGroupStr, $this->bigServerId, $this->uid, $args['team_id'], $addScore, $totalExpireTime);
            $this->redis->setPlayerBigThreeInfo($totalRankBatchNo, $serverGroupStr, $this->bigServerId, $this->uid, $playerInfo, $totalExpireTime);
            $this->redis->setPlayerBigThreeTotalInfo($totalRankBatchNo, $serverGroupStr, $this->bigServerId, $this->uid, [
                'ability' => $lineupAbility,
                'ability_'.$args['team_id'] => $lineupAbility,
            ], $totalExpireTime);

            //全服第一积分
            $firstScore = $this->redis->getBigThreeRankFirstScore($activityId, $activityInfo['batch_no'], $serverGroupStr);

            //新纪录
            $newRecord = 1;
            if ($maxScore > $firstScore) {
                $isFirst = 1;
            }
        }
        $this->redis->incrPlayerBigThreeTotalTimes($totalRankBatchNo, $serverGroupStr, $this->bigServerId, $this->uid, $args['team_id'], $num, $totalExpireTime);

        $exchangeResult = array();
        if(!empty($exchange)) {
            //活动统计
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        $upData['fight_num'] = $fightNum + $num;
        $upData['max_score'] = $maxScore;
        $upData['fight_score'] = $totalFightScore;
        $upData['create_time'] = tt_time();
        //写入玩家信息
        $this->redis->setPlayerBigThree($activityId, $activityInfo['batch_no'], $this->uid, $upData, $this->playerExpireTime);

        //玩家信息
        $playerInfo = M('User_Fight')->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);
        $playerInfo['ability'] = $lineupInfo['lineup_info']['ability'];

        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('num' => $num));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);

        $result = array(
            'extra_add' => array(
                'member' => $memberScoreAdd,
                'team' => $teamScoreAdd,
            ),
            'list' => $list,
            'reward_info' => $viewRewardInfo,
            'exchange' => $exchangeResult,
            'player_info' => $playerInfo,
            'new_record' => $newRecord,
            'is_first' => $isFirst,
        );
        return $result;
    }

    /**
     * 获得随机分数(返回的整数)
     * @param $minScore
     * @param $maxScore
     * @param $ratio
     * @return array
     */
    private function getMtRandScore($minScore, $maxScore, $ratio) {
        $score = mt_rand($minScore, $maxScore);
        $ratioScore = $this->getMtRandScore2($score, $ratio);
        return [$score, $ratioScore];
    }

    /**
     * @param $score
     * @param $ratio
     * @return float
     */
    private function getMtRandScore2($score, $ratio) {
        return (float)bcmul($score, $ratio, 2);
    }

    private function makeAbilityDiffScore($abilityScoreList, $ability) {
        $abilityScoreInfo = array();
        foreach ($abilityScoreList as $scoreInfo) {
            if($ability >= $scoreInfo['min_ability'] && $ability <= $scoreInfo['max_ability']) {
                $abilityScoreInfo = $scoreInfo;
                break;
            } else {
                $lastAbilityInfo = end($abilityScoreList);
                $abilityScoreInfo = $lastAbilityInfo;
            }
        }
        return $abilityScoreInfo;
    }

    /**
     * 排行
     * @param $activityId
     * @param $offset
     * @param $limit
     * @return array
     * @throws Exception
     */
    public function getRankRewardList($activityId, $offset, $limit) {
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_BIG_THREE, 'reward_end_time');

        $args = json_decode($activityInfo['arg'], true);
        $totalRankBatchNo = date('Ymd', $args['total_rank']['start_time']);

        $serverGroupStr = $this->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);
        $result = $this->showRankList($activityId, $activityInfo['batch_no'], $totalRankBatchNo, $serverGroupStr, Constant_Param::RANK_REWARD_TYPE_ACTIVITY_BIG_THREE, $activityId, $offset, $limit, $args['team_id']);
        return $result;
    }

    /**
     * 总排行
     * @param $activityId
     * @param $offset
     * @param $limit
     * @return array
     * @throws Exception
     */
    public function getTotalRankRewardList($activityId, $offset, $limit) {
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_BIG_THREE, 'reward_end_time');

        $args = json_decode($activityInfo['arg'], true);
        $totalRankBatchNo = date('Ymd', $args['total_rank']['start_time']);
        $serverGroupStr = $this->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);
        $result = $this->showRankList($activityId, $activityInfo['batch_no'], $totalRankBatchNo, $serverGroupStr, Constant_Param::RANK_REWARD_TYPE_ACTIVITY_BIG_THREE_TOTAL, $totalRankBatchNo, $offset, $limit);
        $names = [];
        foreach ($args['total_rank']['names'] as $teamId => $teamName) {
            $names[] = [
                'id' => $teamId,
                'name' => $teamName,
            ];
        }
        $result['team_names'] = $names;
        return $result;
    }

    /**
     * 跨服排行奖励列表（基础奖励+排行奖励）
     * @param $activityId
     * @param $batchNo
     * @param $totalRankBatchNo
     * @param $serverGroupStr
     * @param $num
     * @param $teamId
     * @return array
     * @throws Exception
     */
    private function _getRankRewardList($activityId, $batchNo, $totalRankBatchNo, $serverGroupStr, $num, $teamId = 0) {
        if ($teamId) {
            $rankKey = $this->redis->getRankKey($activityId, $batchNo, $serverGroupStr);
            $fields = ['ability_'.$teamId, 'times_'.$teamId];
        } else {
            $rankKey = $this->redis->getTotalRankKey($totalRankBatchNo, $serverGroupStr);
            $fields = ['ability', 'times'];
        }
        $tmpRankList = $this->redis->getPlayerBigThreeRankList($rankKey, 0, $num - 1);
        if (count($tmpRankList) >= $num) {
            end($tmpRankList);
            $lastKey = key($tmpRankList);
            $lastRankList = $this->redis->getPlayerBigThreeLastRankList($rankKey, $tmpRankList[$lastKey]);
            if ($lastRankList) {
                unset($tmpRankList[$lastKey]);
                $tmpRankList = $tmpRankList + $lastRankList;
            }
        }
        $playerStrs = array_keys($tmpRankList);
        $infos = $this->redis->getPlayerBigThreeTotalInfos($totalRankBatchNo, $serverGroupStr, $playerStrs, $fields);
        $infoList = [];
        foreach ($infos as $k => $info) {
            $info['score'] = $tmpRankList[$playerStrs[$k]];
            $infoList[$playerStrs[$k]] = $info;
        }

        if ($teamId) {
            array_multisort(array_column($infoList, 'score'), SORT_DESC, array_column($infoList, 'times_'.$teamId), SORT_DESC, array_column($infoList, 'ability_'.$teamId), SORT_DESC, $infoList);
        } else {
            array_multisort(array_column($infoList, 'score'), SORT_DESC, array_column($infoList, 'times'), SORT_DESC, array_column($infoList, 'ability'), SORT_DESC, $infoList);
        }

        $rankList = [];
        $infoList = array_slice($infoList, 0, $num, true);

        foreach ($infoList as $key => $info) {
            $rankList[$key] = $info['score'];
        }

        return [$rankList, $rankKey];
    }

    /**
     * @param $activityId
     * @param $batchNo
     * @param $totalRankBatchNo
     * @param $serverGroupStr
     * @param $rankRewardType
     * @param $rankRewardSubType
     * @param $offset
     * @param $limit
     * @param $teamId
     * @return array
     * @throws Exception
     */
    private function showRankList($activityId, $batchNo, $totalRankBatchNo, $serverGroupStr, $rankRewardType, $rankRewardSubType, $offset, $limit, $teamId = 0) {
        if ($teamId) {
            $fields = ['ability_'.$teamId, 'times_'.$teamId];
        } else {
            $fields = ['ability', 'times'];
        }
        $currentPlayerStr = implode(':', [$this->bigServerId, $this->uid]);
        $scoreLimits = [];
        $staticRankRewardMinLimitNumInfo = Static_Data::getRankRewardMinLimitNumInfo($rankRewardType, $rankRewardSubType);
        $minRankScore = !empty($staticRankRewardMinLimitNumInfo['limit_num']) ? $staticRankRewardMinLimitNumInfo['limit_num'] : 1;
        $staticRankRewardList = Static_Data::getRankRewardList($rankRewardType, $rankRewardSubType);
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

        list($rankList, $rankKey) = $this->_getRankRewardList($activityId, $batchNo, $totalRankBatchNo, $serverGroupStr, count($rankRewardList), $teamId);
        $list = $rankPlayerList = $playerRankList = $rankPlayerTimes = [];

        $pageMinRank = $offset + 1;
        $pageMaxRank = $offset + $limit;

        $oriainalRankList = $rankList;
        foreach ($rankRewardList as $rank => $rankReward) {
            $intScore = $scoreLimits[$rank] ?? $minRankScore;
            $minScore = $scoreLimits[$rank] ?? 0;
            $currentScore = $rankList ? (int)current($rankList) : 0;
//            if($currentScore >= $minScore) {
//                $intScore = $currentScore;
//                foreach ($rankList as $playerStr => $score) {
//                    $playerRankList[$playerStr] = $rank;
//                    if ($rank >= $pageMinRank && $rank <= $pageMaxRank) {
//                        $rankPlayerList[$rank] = $playerStr;
//                    }
//                    unset($rankList[$playerStr]);
//                    break;
//                }
//            }


//            foreach ($rankList as $playerStr => $score) {
//                $threeInfo = $this->redis->getPlayerBigThreeTotalInfo($totalRankBatchNo, $serverGroupStr, $playerStr, $fields);
//                $currentTimes = $teamId ? (int)$threeInfo['times_'.$teamId] : (int)$threeInfo['times'];
//                if($currentTimes >= $minScore) {
//                    $intScore = $currentScore;
//                    $playerRankList[$playerStr] = $rank;
//                    $rankPlayerTimes[$playerStr] = $currentTimes;
//                    if ($rank >= $pageMinRank && $rank <= $pageMaxRank) {
//                        $rankPlayerList[$rank] = $playerStr;
//                    }
//                    unset($rankList[$playerStr]);
//                    break;
//                }
//
//            }

            $playerStrs = array_keys($rankList);
            $threeInfos = $this->redis->getPlayerBigThreeTotalInfos($totalRankBatchNo, $serverGroupStr, $playerStrs, $fields);
            foreach ($playerStrs as $index => $playerStr) {
                $currentTimes = $teamId ? (int)$threeInfos[$index]['times_'.$teamId] : (int)$threeInfos[$index]['times'];
                if($currentTimes >= $minScore) {
                    $playerRankList[$playerStr] = $rank;
                    $rankPlayerTimes[$playerStr] = $currentTimes;
                    if ($rank >= $pageMinRank && $rank <= $pageMaxRank) {
                        $rankPlayerList[$rank] = $playerStr;
                    }
                    unset($rankList[$playerStr]);
                    break;
                }
            }

            if ($rank >= $pageMinRank && $rank <= $pageMaxRank) {
                $playerRankStr = $rankPlayerList[$rank] ?? '';
                $list[$rank] = [
                    'score' => !empty($oriainalRankList[$playerRankStr]) ? $oriainalRankList[$playerRankStr] : 0,
                    'rank' => $rank,
                    'limit_num' => $intScore,
                    'reward_detail_id' => $rankReward['id'],
                    'reward_detail' => $rankReward['rewards'],
                    'player_info' => [],
                ];
            }
        }

        $isLastPage = 0;
        if ($pageMaxRank >= count($rankRewardList)) {
            $isLastPage = 1;
        }

        $playerInfo = [];
        if ($rankPlayerList) {
            $ranks = array_keys($rankPlayerList);
            $playerStrs = array_values($rankPlayerList);
//            $threeInfos = $this->redis->getPlayerBigThreeTotalInfos($totalRankBatchNo, $serverGroupStr, $playerStrs, $fields);
            $playerInfos = $this->redis->getPlayerBigThreeInfos($totalRankBatchNo, $serverGroupStr, $playerStrs);
            $scoreInfos = [];
            if (!$teamId) {
                $scoreInfos = $this->redis->getPlayerBigThreeTotalScores($totalRankBatchNo, $serverGroupStr, $playerStrs);
            }
            foreach ($playerInfos as $k => $itemPlayerInfo) {
                if ($playerStrs[$k] == $currentPlayerStr) {
                    $playerInfo = $itemPlayerInfo;
                }
                $list[$ranks[$k]]['player_info'] = $itemPlayerInfo;
//                $list[$ranks[$k]]['times'] = $teamId ? (int)$threeInfos[$k]['times_'.$teamId] : $threeInfos[$k]['times'];
                $list[$ranks[$k]]['times'] = $rankPlayerTimes[$playerStrs[$k]];
                if ($scoreInfos) {
                    $list[$ranks[$k]]['scores'] = $scoreInfos[$k];
                }
            }
        }

        $myRankInfo = [];
        if (!$offset) {
            if (!$playerInfo) {
                $playerStrs = [$currentPlayerStr];
                $playerInfo = M('User_Fight')->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);
                $threeInfos = $this->redis->getPlayerBigThreeTotalInfos($totalRankBatchNo, $serverGroupStr, $playerStrs, $fields);
                $scoreInfos = [];
                if (!$teamId) {
                    $scoreInfos = $this->redis->getPlayerBigThreeTotalScores($totalRankBatchNo, $serverGroupStr, $playerStrs);
                }
                $myScore = $this->redis->zScore($rankKey, $currentPlayerStr);
                $myRankInfo = [
                    'player_info' => $playerInfo,
                    'rank' => $playerRankList[$currentPlayerStr] ?? 0,
                    'score' => $myScore,
                    'times' => $teamId ? (int)$threeInfos[0]['times_' . $teamId] : (int)$threeInfos[0]['times'],
                ];
                if ($scoreInfos) {
                    $myRankInfo['scores'] = $scoreInfos[0];
                }
            } else {
                $myRankIndex = $playerRankList[$currentPlayerStr];
                $myRankInfo = $list[$myRankIndex];
                unset($myRankInfo['reward_detail'], $myRankInfo['reward_detail_id']);
            }
        }

        if ($list) {
            $list = array_values($list);
        }

        return [
            'base_reward_detail' => $baseRewardDetail,
            'rank_list' => $list,
            'my_rank' => $myRankInfo,
            'min_score' => $minRankScore,
            'base_rank' => $isBaseReward && $maxRank ? $maxRank : 0,
            'is_last_page' => $isLastPage,
            'offset' => $pageMaxRank,
        ];
    }

    /**
     * 活动结束自动发奖
     * @return bool
     */
    public function cronActivityBigThreeRankReward() {
        $nowTime = tt_time();
        //判断当前区是否
        $serverList = Static_Data::getOpenServerList();
        foreach ($serverList as $serverInfo) {
            //获取活动详情
            $activityList = Static_Data::getTypeLastFinishActivity($serverInfo['id'], Constant_Param::ACTIVITY_TYPE_BIG_THREE);
            if (!$activityList) {
                continue;
            }

            foreach ($activityList as $activityInfo) {
                $serverGroupStr = $this->getActivityServerGroupId($activityInfo['server_group_ids'], $serverInfo['id']);

                $batchNo = date('Ymd', $activityInfo['start_time']);
                $args = json_decode($activityInfo['arg'], true);
                $totalRankBatchNo = date('Ymd', $args['total_rank']['start_time']);
                $rewardTypeList = [
                    [Constant_Param::RANK_REWARD_TYPE_ACTIVITY_BIG_THREE, $activityInfo['id'], $args['team_id'], $activityInfo['end_time']],
                    [Constant_Param::RANK_REWARD_TYPE_ACTIVITY_BIG_THREE_TOTAL, $totalRankBatchNo, 0, $args['total_rank']['end_time']]];
                foreach ($rewardTypeList as $rewardTypes) {
                    list($rewardType, $rewardSubtype, $teamId, $endTime) = $rewardTypes;

                    //活动已结束1小时后发放奖励
                    if($nowTime - 3600 < $endTime) {
                        continue;
                    }

                    $staticRankRewardList = Static_Data::getRankRewardList($rewardType, $rewardSubtype);
                    if (empty($staticRankRewardList)) {
                        continue;
                    }
                    list($rankRewardList, $messageList, $scoreLimits, $baseMessageId) = M('User_Rank')->getRankRewardList($staticRankRewardList);
                    $lastRankReward = end($staticRankRewardList);

                    //当天只能执行一次,加锁处理
                    if (!$teamId) {
                        $lockKey = tt_create_rkey(['LOCK_ACTIVITY_BIG_THREE', $serverInfo['id'], $batchNo, $teamId]);
                    } else {
                        $lockKey = tt_create_rkey(['LOCK_ACTIVITY_BIG_THREE', $serverInfo['id'], $activityInfo['id'], $batchNo, $teamId]);
                    }

                    $lockResult = $this->addLock($lockKey, 86400 * 2, false);
                    if(!$lockResult) {
                        continue;
                    }
                    list($rankList) = $this->_getRankRewardList($activityInfo['id'], $batchNo, $totalRankBatchNo, $serverGroupStr, $lastRankReward['max_rank'], $teamId);

                    if ($teamId) {
                        $fields = ['ability_'.$teamId, 'times_'.$teamId];
                    } else {
                        $fields = ['ability', 'times'];
                    }

                    foreach ($rankList as $playerStr => $score) {
                        $threeInfo = $this->redis->getPlayerBigThreeTotalInfo($totalRankBatchNo, $serverGroupStr, $playerStr, $fields);
                        $times = $teamId ? (int)$threeInfo['times_'.$teamId] : (int)$threeInfo['times'];
                        list($bigServerId, $playerId) = explode(':', $playerStr);
                        //玩家已有的值
                        $intScore = (int)$times;
                        foreach ($rankRewardList as $rank => $rankMessageId) {
                            //对应名次的限制条件
                            $rankLimitNum = !empty($scoreLimits[$rank]) ? $scoreLimits[$rank] : 0;
                            //上榜的玩家才有额外奖励(并且积分要大于系统配置的限制次数)
                            if ($intScore >= $rankLimitNum) {
                                unset($rankRewardList[$rank]);
                                if ($bigServerId == $serverInfo['pid']) {
                                    $this->setPlayerId($playerId);
                                    if ($this->serverId == $serverInfo['id']) {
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
     * 红点
     * @param $activityInfo
     * @param $info
     * @return int
     * @throws Exception
     */
    public function getActivityBigThreeRed($activityInfo, $info = array()) {
        $flag = $this->getPointsRewardRed($activityInfo, $info);
        return $flag;
    }

    /**
     * 积分奖励红点
     * @param $activityInfo
     * @param $info
     * @return int
     * @throws Exception
     */
    private function getPointsRewardRed($activityInfo, $info = array()) {
        //奖励
        $flag = 0;
        //获取详情
        $playerBigThreeInfo = $this->redis->getPlayerBigThree($activityInfo['id'], $activityInfo['batch_no'], $this->uid, ['fight_score', 'fight_num']);
        //最大积分
        $fightScore = $playerBigThreeInfo['fight_score'] ?: 0;
        $fightNum = $playerBigThreeInfo['fight_num'] ?: 0;

        $currentPointsId = $info['points_id'] ?? 0;
        $pointsRewardList = Static_Data::getPointsRewardList(Constant_Param::ACTIVITY_BIG_THREE_POINTS_TYPE, $activityInfo['id']);
        foreach ($pointsRewardList as $pointsRewardId) {
            if($currentPointsId == $pointsRewardId) {
                continue;
            }
            $scoreRewardInfo = Static_Data::getPointsRewardInfo($pointsRewardId);
            if(empty($scoreRewardInfo)) {
                continue;
            }
            //获取领奖记录
            $hasReceived = $this->redis->getPlayerBigThreePointsReward($activityInfo['id'], $activityInfo['batch_no'], $this->uid, $pointsRewardId);
            if(!empty($hasReceived)) {
                continue;
            }
            if($scoreRewardInfo['num_type'] == self::SCORE_TYPE) {
                if($fightScore >= $scoreRewardInfo['num']) {
                    $flag = 1;
                    break;
                }
            } else if($scoreRewardInfo['num_type'] == self::FIGHT_NUM_TYPE) {
                if($fightNum >= $scoreRewardInfo['num']) {
                    $flag = 1;
                    break;
                }
            }
        }
        if(!$flag){//未观看
            $flag = M('User_Ad')->unWatchNum(Model_User_Ad::AD_TYPE_3V3, $activityInfo['id']);
            if(!$flag){
                $flag = M('User_Ad')->unWatchNum(Model_User_Ad::AD_TYPE_3V3);
            }
        }
        return $flag;
    }

}