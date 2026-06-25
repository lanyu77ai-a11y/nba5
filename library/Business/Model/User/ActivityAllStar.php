<?php
/**
 * 全明星
 * Created by weilai@somethingbigtech.com
 * Date: 2024/01/17
 */
class Model_User_ActivityAllStar extends Model_User_Activity {
    /** @var Model_Redis_ActivityAllStar $redis */
    private $redis;

    private $bigServerId = 0;

    /**
     * 首发投票阶段
     */
    const STAGE_VOTE = 1;

    /**
     * 替补投票阶段
     */
    const STAGE_VOTE_SUBSTITUTE = 2;

    /**
     * 比赛培养阶段
     */
    const STAGE_SUPPORT = 3;

    /**
     * 阵容字段
     */
    const ROUND_TABLE_FIELDS = array(
        'east_1', 'east_2', 'east_3', 'east_4', 'east_5',
        'west_1', 'west_2', 'west_3', 'west_4', 'west_5',
    );

    /**
     * 各阶段对应的排行榜奖励类型
     */
    const STAGE2RANK_REWARD_TYPES = array(
        self::STAGE_VOTE => Constant_Param::RANK_REWARD_TYPE_ALL_STAR_STAGE1,
        self::STAGE_VOTE_SUBSTITUTE => Constant_Param::RANK_REWARD_TYPE_ALL_STAR_STAGE2,
        self::STAGE_SUPPORT => Constant_Param::RANK_REWARD_TYPE_ALL_STAR_STAGE3,
    );

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('ActivityAllStar');
        $this->bigServerId = C('APP_INFO.server_id');
    }

    /**
     * 全明星赛首页
     * @param $activityId
     * @return array|bool|int
     */
    public function index($activityId) {
        $activity = $this->getActivityInfo($activityId);
        $this->checkActivity($activity, Constant_Param::ACTIVITY_ALL_STAR, 'reward_end_time');
        list($fightStartTime) = $this->getFightTimeInfo($activity);

        $activityStage = $this->getStage($activityId);

        return array(
            'stage' => $activityStage['stage'],
            'round' => $activityStage['round'],
            'start_time' => $activityStage['start_time'],
            'end_time' => $activityStage['end_time'],
            'fight_start_time' => $fightStartTime,
            'content' => $activity['content'],
            'flag_list' => $this->flag($activity, true),
        );
    }

    /**
     * 获取阵容
     * @param $activityId
     * @param int $round
     * @return array
     */
    public function getLineup($activityId, $round = 0) {
        $activity = $this->getActivityInfo($activityId);
        $this->checkActivity($activity, Constant_Param::ACTIVITY_ALL_STAR, 'reward_end_time');

        $activityStage = $this->getStage($activityId, $round);
        if(empty($round)) {
            $round = $activityStage['round'];
            if(empty($round)) {
                E(Constant_Status::PARAM_ERROR);
            }
        }
        $batchNo = $activity['batch_no'];
        $roundInfo = $this->redis->getRoundInfo($this->bigServerId, $this->uid, $activityId, $batchNo, $activityStage['stage'], $round, array_merge(self::ROUND_TABLE_FIELDS, array('votes')));
        $lineup = $this->viewLineup($activityId, $roundInfo);
        $staticItem = Static_Data::getItemInfo($activityStage['cost_item_id']);
        $hasNum = M('User_PlayerBag')->getItemNum($activityStage['cost_item_id']);
        return array(
            'lineup_info' => $lineup,
            'votes' => (int)$roundInfo['votes'],
            'cost' => tt_get_view_reward([Constant_Param::AWARD_TYPE_ITEM, $activityStage['cost_item_id'], 1]),
            'has_num' => $hasNum,
            'end_time' => $activityStage['end_time'],
        );
    }

    /**
     * 复制阵容
     * @param $activityId
     * @return array|int
     */
    public function copyLineup($activityId) {
        $this->addLock();
        $activity = $this->getActivityInfo($activityId);
        $this->checkActivity($activity, Constant_Param::ACTIVITY_ALL_STAR, 'reward_end_time');

        $activityStage = $this->getStage($activityId);
        if(empty($activityStage)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $round = $activityStage['round'];
        if(empty($round) || $round == 1) {
            E(Constant_Status::PARAM_ERROR);
        }

        $batchNo = $activity['batch_no'];
        $currentRoundInfo = $this->redis->getRoundInfo($this->bigServerId, $this->uid, $activityId, $batchNo, $activityStage['stage'], $round, array('update_time'));
        $roundInfo = array();
        for ($copyRound = $round - 1; $copyRound >= 1; $copyRound--) {
            $tmpRoundInfo = $this->redis->getRoundInfo($this->bigServerId, $this->uid, $activityId, $batchNo, $activityStage['stage'], $copyRound, array_merge(self::ROUND_TABLE_FIELDS, array('update_time')));
            if(!empty($tmpRoundInfo['update_time'])) {
                $roundInfo = $tmpRoundInfo;
                break;
            }
        }

        $lineup = array();
        if(!empty($roundInfo)) {
            $nowTime = tt_time();
            $lineup = $this->viewLineup($activityId, $roundInfo);
            $roundInfo['update_time'] = $nowTime;
            if(empty($currentRoundInfo['update_time'])) {
                $roundInfo['votes'] = 0;
            }
            $expireTime = $this->getExpireTime($nowTime, $activity);
            $this->redis->setRoundInfo($this->bigServerId, $this->uid, $activityId, $batchNo, $activityStage['stage'], $round, $roundInfo, $expireTime);
        }
        return array(
            'lineup_info' => $lineup,
        );
    }

    /**
     * 球员池列表
     * @param $activityId
     * @return array
     */
    public function getCardList($activityId) {
        $staticCardList = Static_Data::getAllStarCardList($activityId);
        $list = array();
        foreach ($staticCardList as $row) {
            $list[] = $row;
        }
        return $list;
    }

    /**
     * 选择球员布阵
     * @param $activityId
     * @param array $cards [1 => [1,2,3,0,0], 2 => [1,2,0,0,0]] 1=东 2=西
     */
    public function setLineup($activityId, $cards) {
        $this->addLock();

        $nowTime = tt_time();
        $activity = $this->getActivityInfo($activityId);
        $this->checkActivity($activity, Constant_Param::ACTIVITY_ALL_STAR, 'reward_end_time');

        $activityStage = $this->getStage($activityId);
        if(empty($activityStage)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $round = $activityStage['round'];
        if(empty($round)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $batchNo = $activity['batch_no'];
        $staticCardDivisionList = Static_Data::getAllStarCardDivisionList($activityId);

        $cardId = 0;
        $lineup = array();
        foreach ($cards as $division => $chooseCards) {
            if($division == 1) {
                $prefix = 'east_';
            } else {
                $prefix = 'west_';
            }
            for($pos = 0; $pos < 5; $pos++) {
                if(!empty($chooseCards[$pos])) {
                    //验证球员是否存在 是否对应东西部
                    if(empty($staticCardDivisionList[$chooseCards[$pos]]) || $staticCardDivisionList[$chooseCards[$pos]] != $division) {
                        E(Constant_Status::PARAM_ERROR);
                    }

                    $allStarCardInfo = Static_Data::getAllStarCardInfo($activityId, $chooseCards[$pos]);
                    if($pos >= 2) {
                        //10=前场
                        if($allStarCardInfo['position'] != 10) {
                            E(Constant_Status::PARAM_ERROR);
                        }
                    } else {
                        //20=后场
                        if($allStarCardInfo['position'] != 20) {
                            E(Constant_Status::PARAM_ERROR);
                        }
                    }

                    $cardId = $chooseCards[$pos];
                }
                $lineup[$prefix.($pos+1)] = (int)$chooseCards[$pos];
            }
        }

        //没选择球员
        if(empty($cardId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $lineup['update_time'] = $nowTime;
        $expireTime = $this->getExpireTime($nowTime, $activity);
        $this->redis->setRoundInfo($this->bigServerId, $this->uid, $activityId, $batchNo, $activityStage['stage'], $round, $lineup, $expireTime);
        return array();
    }

    /**
     * 海选投票
     * @param $activityId
     * @param $num
     * @return array
     * @throws Exception
     */
    public function auditionVote($activityId, $num) {
        $this->addLock();
        $activity = $this->getActivityInfo($activityId);
        $this->checkActivity($activity, Constant_Param::ACTIVITY_ALL_STAR, 'reward_end_time');

        $activityStage = $this->getStage($activityId);
        if(empty($activityStage)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $round = $activityStage['round'];
        if(empty($round)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $serverGroupStr = $this->getActivityServerGroupId($activity['server_group_ids'], $this->serverId);

        $batchNo = $activity['batch_no'];
        $roundInfo = $this->redis->getRoundInfo($this->bigServerId, $this->uid, $activityId, $batchNo, $activityStage['stage'], $round, array_merge(self::ROUND_TABLE_FIELDS, array('votes')));
        $ok = false;
        foreach (self::ROUND_TABLE_FIELDS as $k) {
            if(!empty($roundInfo[$k])) {
                $ok = true;
                break;
            }
        }
        if(!$ok) {
            E(Constant_Status::PARAM_ERROR);
        }

        $nowTime = tt_time();
        $expireTime = $this->getExpireTime($nowTime, $activity);
        $exchange = array();
        $staticItem = Static_Data::getItemInfo($activityStage['cost_item_id']);
        tt_cost_to_exchange(array(array(Constant_Param::AWARD_TYPE_ITEM, $activityStage['cost_item_id'], $num, 0, $staticItem['batch_no'])), $exchange);
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($activityStage['reward_detail_id']);
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange, $num);
        $exchangeResult = M('User_Player')->exchange($exchange);

        $score = (int)$roundInfo['votes'] + $num + tt_rank_decimal($nowTime);
        $playerInfo = M('User_Fight')->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);
        $this->redis->setVoteRank($this->bigServerId, $this->uid, $serverGroupStr, $activityId, $batchNo, $activityStage['stage'], $round, $score, $expireTime);
        $this->redis->setPlayerInfo($activityId, $batchNo, $this->bigServerId, $this->uid, $playerInfo, $expireTime);

        $this->redis->incrByRoundInfo($this->bigServerId, $this->uid, $activityId, $batchNo, $activityStage['stage'], $round, array('votes' => $num));
        $this->redis->incrByInfo($this->uid, $activityId, $batchNo, ['votes' => $num], $expireTime);
        $this->redis->addPlayerList($this->bigServerId, $this->uid, $activityId, $batchNo, $activityStage['stage'], $round, $expireTime);

        //活动红点重置
        M('User_Activity')->triggerFlag($activity['type'], $activityId, $activity['pid'], $activity['group']);

        return array(
            'exchange' => $exchangeResult,
            'votes' => (int)$score,
        );
    }

    /**
     * 投票排行榜列表
     * @param $activityId
     * @param $stage
     * @param $round
     * @return array
     */
    public function getVoteRankList($activityId, $stage, $round) {
        if(!isset(self::STAGE2RANK_REWARD_TYPES[$stage])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $activity = $this->getActivityInfo($activityId);
        $this->checkActivity($activity, Constant_Param::ACTIVITY_ALL_STAR, 'reward_end_time');

        $stageRoundInfo = [];
        if ($stage == self::STAGE_SUPPORT) {
            list($stageRoundInfo['end_time']) = $this->getFightTimeInfo($activity);
        } else {
            $stageRoundInfo = Static_Data::getAllStarStageRoundInfo($activityId, $stage, $round);
            if (!$stageRoundInfo) {
                E(Constant_Status::PARAM_ERROR);
            }
        }

        $batchNo = $activity['batch_no'];
        $serverGroupStr = $this->getActivityServerGroupId($activity['server_group_ids'], $this->serverId);
        $rankKey = $this->redis->getRankKey($serverGroupStr, $activityId, $batchNo, $stage, $round);
        $result = $this->getRankRewardList($activityId, $batchNo, self::STAGE2RANK_REWARD_TYPES[$stage], $round, $rankKey);
        $result['end_time'] = $stageRoundInfo['end_time'];
        return $result;
    }

    /**
     * 评选结果显示
     * @param $activityId
     * @param $division
     * @param $position
     * @param $round
     * @return array
     */
    public function getRoundResult($activityId, $division, $position, $round) {
        $activity = $this->getActivityInfo($activityId);
        $this->checkActivity($activity, Constant_Param::ACTIVITY_ALL_STAR, 'reward_end_time');

        $batchNo = $activity['batch_no'];
        $activityStage = $this->getStage($activityId);
        if(empty($activityStage)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if ($activityStage['stage'] > self::STAGE_VOTE) {
            $currentRound = 3;
        } else {
            $currentRound = $activityStage['round'] - 1;
        }

        $cardList = Static_Data::getAllStarPositionCardList($activityId, $division, $position);
        $defaultCardList = [];
        if ($currentRound < 1) {
            //如果第一轮没出结果则用系统默认
            foreach ($cardList as $cardId => $tmp) {
                $defaultCardList[$cardId] = 0;
            }
        }

        $serverGroupStr = $this->getActivityServerGroupId($activity['server_group_ids'], $this->serverId);
        if ($round > $currentRound) {
            $round = $currentRound;
        }
        $cardRankList = $this->redis->getSelectionResult($serverGroupStr, $activityId, $batchNo, self::STAGE_VOTE, $round);
        if (!$cardRankList) {
            $cardRankList = $defaultCardList;
        }
        $roundCardList = [$round => $cardRankList];

        if ($round > 1) {
            for ($i = $round - 1; $i >= 1; $i--) {
                $roundResultList = $this->redis->getSelectionResult($serverGroupStr, $activityId, $batchNo, self::STAGE_VOTE, $i);
                $roundCardList[$i] = $roundResultList;
            }
        }

        $list = array();
        foreach ($roundCardList[$round] as $cardId => $num) {
            if(!isset($cardList[$cardId])) {
                continue;
            }

            $cardRound = [];
            $cardRound['total'] = (int)$num;
            for ($i = $round; $i >= 1; $i--) {
                $cardRound['round'][$i] = (int)($roundCardList[$i][$cardId] ?? 0);
                if (isset($roundCardList[$i - 1][$cardId])) {
                    $cardRound['round'][$i] -= (int)$roundCardList[$i - 1][$cardId];
                }
            }

            $list[] = array(
                'num' => (int)$num,
                'team_id' => $cardList[$cardId]['team_id'],
                'division' => $cardList[$cardId]['division'],
                'position' => $cardList[$cardId]['position'],
                'card_id' => $cardId,
                'votes' => $cardRound,
            );
        }

        return array(
            'list' => $list,
            'round' => $currentRound,
        );
    }

    /**
     * 首发预览
     * @param $activityId
     * @return array|array[]
     * @throws Exception
     */
    public function votePreview($activityId) {
        $activity = $this->getActivityInfo($activityId);
        $this->checkActivity($activity, Constant_Param::ACTIVITY_ALL_STAR, 'reward_end_time');
        $serverGroupStr = $this->getActivityServerGroupId($activity['server_group_ids'], $this->serverId);
        $batchNo = $activity['batch_no'];
        $activityStage = $this->getStage($activityId);
        if ($activityStage['stage'] > self::STAGE_VOTE) {
            $round = 3;
        } else {
            $round = $activityStage['round'] - 1;
        }

        $list = [
            1 => [],
            2 => [],
        ];
        if ($round > 1) {
            foreach (array(1, 2) as $division) {
                $roundResult = $this->redis->getResult($serverGroupStr, $activityId, $batchNo, 3, $division, ['started']);
                $starteds = json_decode($roundResult['started'], true);
                foreach ($starteds as $cardId => $num) {
                    $list[$division][] = ['card_id' => $cardId, 'num' => $num];
                }
            }
        }
        return $list;
    }

    /**
     * 替补阶段首页
     * @param $activityId
     * @return array
     */
    public function substituteIndex($activityId) {
        $activity = $this->getActivityInfo($activityId);
        $this->checkActivity($activity, Constant_Param::ACTIVITY_ALL_STAR, 'reward_end_time');

        $activityStage = $this->getStage($activityId);
        if ($activityStage['stage'] < self::STAGE_VOTE_SUBSTITUTE) {
            E(Constant_Status::PARAM_ERROR);
        }

        $batchNo = $activity['batch_no'];
        $serverGroupStr = $this->getActivityServerGroupId($activity['server_group_ids'], $this->serverId);
        $count = $this->redis->getSubstituteFreshCount($serverGroupStr, $activityId, $batchNo);
        //数据还未生成
        if (!$count) {
            E(Constant_Status::PARAM_ERROR);
        }

        $freshCost = json_decode($activityStage['fresh_cost'], true);
        if (!$freshCost) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $playerAllStarInfo = $this->redis->getAllStarInfo($this->uid, $activityId, $batchNo, ['fresh_cards', 'fresh_time', 'free_time']);

        $zeroTime = tt_today_zero();
        $nowTime = tt_time();
        if ((int)$playerAllStarInfo['fresh_time'] < $zeroTime) {
            $this->addLock();
            $expireTime = $this->getExpireTime($nowTime, $activity);
            $freshCards = $this->freshShowCards($serverGroupStr, $activityId, $batchNo, $expireTime, $nowTime);
        } else {
            $freshCards = json_decode($playerAllStarInfo['fresh_cards'], true);
        }
        $isFree = 0;
        $freshList = $this->getFreshSubstituteCards($serverGroupStr, $activityId, $batchNo, $freshCards);
        if ($playerAllStarInfo['free_time'] < $zeroTime) {
            $isFree = 1;
        }

        $hasNum = M('User_PlayerBag')->getItemNum($activityStage['cost_item_id']);

        $roundInfo = $this->redis->getRoundInfo($this->bigServerId, $this->uid, $activityId, $batchNo, $activityStage['stage'], $activityStage['round'], array('votes'));

        return [
            'cards' => $freshList,
            'fresh_cost' => tt_get_view_reward($freshCost),
            'is_fresh_free' => $isFree,
            'cost' => tt_get_view_reward([Constant_Param::AWARD_TYPE_ITEM, $activityStage['cost_item_id'], 1]),
            'has_num' => $hasNum,
            'votes' => (int)$roundInfo['votes'],
        ];
    }

    /**
     * 刷新替补
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function substituteFresh($activityId) {
        $this->addLock();
        $activity = $this->getActivityInfo($activityId);
        $this->checkActivity($activity, Constant_Param::ACTIVITY_ALL_STAR, 'reward_end_time');

        $activityStage = $this->getStage($activityId);
        if ($activityStage['stage'] != self::STAGE_VOTE_SUBSTITUTE) {
            E(Constant_Status::PARAM_ERROR);
        }

        $freshCost = json_decode($activityStage['fresh_cost'], true);
        if (!$freshCost) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $batchNo = $activity['batch_no'];
        $playerAllStarInfo = $this->redis->getAllStarInfo($this->uid, $activityId, $batchNo, ['fresh_cards', 'fresh_time', 'free_time']);
        $zeroTime = tt_today_zero();
        $nowTime = tt_time();
        if ((int)$playerAllStarInfo['fresh_time'] < $zeroTime) {
            E(Constant_Status::PARAM_ERROR);
        }

        $expireTime = $this->getExpireTime($nowTime, $activity);
        $exchangeResult = [];
        if ((int)$playerAllStarInfo['free_time'] > $zeroTime) {
            $exchange = [];
            tt_cost_to_exchange([$freshCost], $exchange);
            $exchangeResult = M('User_Player')->exchange($exchange);
            $isFree = false;
        } else {
            $isFree = true;
        }

        $serverGroupStr = $this->getActivityServerGroupId($activity['server_group_ids'], $this->serverId);
        $freshCards = $this->freshShowCards($serverGroupStr, $activityId, $batchNo, $expireTime, $nowTime, $isFree);
        $freshList = $this->getFreshSubstituteCards($serverGroupStr, $activityId, $batchNo, $freshCards);

        return [
            'exchange' => $exchangeResult,
            'cards' => $freshList,
        ];
    }

    /**
     * 替补投票(支持)
     * @param $activityId
     * @param $cardId
     * @param $num
     * @return array
     * @throws Exception
     */
    public function substituteVote($activityId, $cardId, $num) {
        $this->addLock();
        $activity = $this->getActivityInfo($activityId);
        $this->checkActivity($activity, Constant_Param::ACTIVITY_ALL_STAR, 'reward_end_time');

        $activityStage = $this->getStage($activityId);
        if ($activityStage['stage'] != self::STAGE_VOTE_SUBSTITUTE) {
            E(Constant_Status::PARAM_ERROR);
        }

        if (!$activityStage['cost_item_id']) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $zeroTime = tt_today_zero();
        $batchNo = $activity['batch_no'];
        $playerAllStarInfo = $this->redis->getAllStarInfo($this->uid, $activityId, $batchNo, ['fresh_cards', 'fresh_time']);
        if ((int)$playerAllStarInfo['fresh_time'] < $zeroTime) {
            E(Constant_Status::PARAM_ERROR);
        }

        $freshCards = json_decode($playerAllStarInfo['fresh_cards'], true);
        if (!$freshCards || !in_array($cardId, $freshCards)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $allStarCardInfo = Static_Data::getAllStarCardInfo($activityId, $cardId);
        if (!$allStarCardInfo) {
            E(Constant_Status::PARAM_ERROR);
        }

        $exchange = [];
        $staticItem = Static_Data::getItemInfo($activityStage['cost_item_id']);
        tt_cost_to_exchange(array(array(Constant_Param::AWARD_TYPE_ITEM, $activityStage['cost_item_id'], $num, 0, $staticItem['batch_no'])), $exchange);
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($activityStage['reward_detail_id']);
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange, $num);
        $exchangeResult = M('User_Player')->exchange($exchange);

        $nowTime = tt_time();
        $expireTime = $this->getExpireTime($nowTime, $activity);
        $serverGroupStr = $this->getActivityServerGroupId($activity['server_group_ids'], $this->serverId);
        $this->redis->setSubstituteVoteRank($serverGroupStr, $activityId, $batchNo, $allStarCardInfo['division'], [$cardId => $num], $expireTime);
        $freshList = [];
        foreach ($freshCards as $cid) {
            $freshList[$cid] = $num;
        }
        $this->redis->setSubstituteFreshRank($serverGroupStr, $activityId, $batchNo, $freshList, $expireTime);

        $roundInfo = $this->redis->getRoundInfo($this->bigServerId, $this->uid, $activityId, $batchNo, $activityStage['stage'], $activityStage['round'], array('votes'));
        $votes = (int)$roundInfo['votes'] + $num;
        $score = $votes + tt_rank_decimal($nowTime);
        $playerInfo = M('User_Fight')->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);
        $this->redis->setVoteRank($this->bigServerId, $this->uid, $serverGroupStr, $activityId, $batchNo, $activityStage['stage'], $activityStage['round'], $score, $expireTime);
        $this->redis->setPlayerInfo($activityId, $batchNo, $this->bigServerId, $this->uid, $playerInfo, $expireTime);
        $this->redis->incrByRoundInfo($this->bigServerId, $this->uid, $activityId, $batchNo, $activityStage['stage'], $activityStage['round'], array('votes' => $num), $expireTime);
        $this->redis->incrByInfo($this->uid, $activityId, $batchNo, ['substitute_votes' => $num], $expireTime);

        $freshCards = $this->freshShowCards($serverGroupStr, $activityId, $batchNo, $expireTime, $nowTime);
        $freshList = $this->getFreshSubstituteCards($serverGroupStr, $activityId, $batchNo, $freshCards);

        //活动红点重置
        M('User_Activity')->triggerFlag($activity['type'], $activityId, $activity['pid'], $activity['group']);

        return [
            'exchange' => $exchangeResult,
            'cards' => $freshList,
            'votes' => $votes,
        ];
    }

    /**
     * 替补评选结果排序
     */
    public function substituteRankList($activityId, $division) {
        $activity = $this->getActivityInfo($activityId);
        $this->checkActivity($activity, Constant_Param::ACTIVITY_ALL_STAR, 'reward_end_time');

        $activityStage = $this->getStage($activityId);
        if ($activityStage['stage'] < self::STAGE_VOTE_SUBSTITUTE) {
            E(Constant_Status::PARAM_ERROR);
        }

        $batchNo = $activity['batch_no'];
        $serverGroupStr = $this->getActivityServerGroupId($activity['server_group_ids'], $this->serverId);
        $divisionList = $this->getSubstituteRankList($serverGroupStr, $activityId, $batchNo, [$division]);

        return [
            'list' => $divisionList[$division],
        ];
    }

    /**
     * @param $activityId
     * @return array[]
     * @throws Exception
     */
    public function substitutePreview($activityId) {
        $activity = $this->getActivityInfo($activityId);
        $this->checkActivity($activity, Constant_Param::ACTIVITY_ALL_STAR, 'reward_end_time');

        $activityStage = $this->getStage($activityId);
        if ($activityStage['stage'] < self::STAGE_VOTE_SUBSTITUTE) {
            E(Constant_Status::PARAM_ERROR);
        }

        $batchNo = $activity['batch_no'];
        $serverGroupStr = $this->getActivityServerGroupId($activity['server_group_ids'], $this->serverId);
        $divisionList = $this->getSubstituteRankList($serverGroupStr, $activityId, $batchNo, [1, 2], true);

        return [
            'list' => $divisionList,
        ];
    }

    /**
     * 被刷新卡牌投票支持率
     * @param $serverGroupStr
     * @param $activityId
     * @param $batchNo
     * @param $cardIds
     * @return array
     * @throws Exception
     */
    private function getFreshSubstituteCards($serverGroupStr, $activityId, $batchNo, $cardIds) {
        $list = [];
        foreach ($cardIds as $cardId) {
            $allStarCardInfo = Static_Data::getAllStarCardInfo($activityId, $cardId);
            $voteNum = (int)$this->redis->getSubstituteVoteCard($serverGroupStr, $activityId, $batchNo, $allStarCardInfo['division'], $cardId);
            $freshNum = (int)$this->redis->getSubstituteFreshCard($serverGroupStr, $activityId, $batchNo, $cardId);
            $showSupport = 0;
            if ($freshNum) {
                $support = sprintf("%.3f", $voteNum / $freshNum);
                $showSupport = sprintf("%.1f", $support * 100);
            }
            $list[] = [
                'card_id' => $cardId,
                'num' => $voteNum,
                'support' => $showSupport,
            ];
        }
        return $list;
    }

    /**
     * 替补评选结果排序
     * @param $serverGroupStr
     * @param $activityId
     * @param $batchNo
     * @param $divisions
     * @param $isPreview
     * @return array
     */
    private function getSubstituteRankList($serverGroupStr, $activityId, $batchNo, $divisions, $isPreview = false) {
        $freshRankList = $this->redis->getSubstituteFreshRankList($serverGroupStr, $activityId, $batchNo);

        $divisionList = [];
        foreach ($divisions as $division) {
            $voteRankList = $this->redis->getSubstituteVoteRank($serverGroupStr, $activityId, $batchNo, $division);

            //支持率 + 海选总票数 + 刷新次数(越少排名越高)
            $list = [];
            $rank = 0;
            foreach ($voteRankList as $cardId => $voteNum) {
                $voteNum = (int)$voteNum;
                $freshNum = (int)$freshRankList[$cardId];
                $support = $showSupport = 0;
                if ($freshNum) {
                    $support = sprintf("%.3f", $voteNum / $freshNum);
                    $showSupport = sprintf("%.1f", $support * 100);
                    $support = (int)($support * 1000);
                }

                $freshSort = max(99999 - $freshNum, 0);

                $score = sprintf("%04d", $support) . sprintf("%08d", $voteNum) . sprintf("%05d", $freshSort);

                $list[] = [
                    'num' => $voteNum,
                    'support' => $showSupport,
                    'card_id' => $cardId,
                    'score' => $score,
                    'rank' => $rank,
                ];
                $rank++;
            }

            array_multisort(array_column($list, 'score'), SORT_DESC, array_column($list, 'rank'), SORT_ASC, $list);

            if ($isPreview) {
                $list = array_slice($list, 0, 5);
            }

            $divisionList[$division] = $list;
        }
        return $divisionList;
    }

    /**
     * 刷新替补卡牌列表
     * @param $serverGroupStr
     * @param $activityId
     * @param $batchNo
     * @param $expireTime
     * @param $nowTime
     * @param $isFree
     * @return array
     * @throws Exception
     */
    private function freshShowCards($serverGroupStr, $activityId, $batchNo, $expireTime, $nowTime, $isFree = false) {
        $freshCards = $this->getSubstituteRandCardList($serverGroupStr, $activityId, $batchNo);
        if (!$freshCards) {
            E(Constant_Status::DATA_EXCEPTION);
        }
        $update = [
            'fresh_cards' => json_encode($freshCards),
            'fresh_time' => $nowTime
        ];
        if ($isFree) {
            $update['free_time'] = $nowTime;
        }
        $this->redis->setAllStarInfo($this->uid, $activityId, $batchNo, $update, $expireTime);
        return $freshCards;
    }

    /**
     * 阵营支持首页
     * @param $activityId
     * @return array[]
     * @throws Exception
     */
    public function supportIndex($activityId) {
        $activity = $this->getActivityInfo($activityId);
        $this->checkActivity($activity, Constant_Param::ACTIVITY_ALL_STAR, 'reward_end_time');
        $activityStage = $this->getStage($activityId);
        if ($activityStage['stage'] != self::STAGE_SUPPORT) {
            E(Constant_Status::PARAM_ERROR);
        }

        $list = [];
        $serverGroupStr = $this->getActivityServerGroupId($activity['server_group_ids'], $this->serverId);
        foreach ([1, 2] as $division) {
            $divisionInfo = $this->redis->getDivisionInfo($serverGroupStr, $activityId, $activity['batch_no'], $division, ['votes', 'match_id']);
            $list[$division] = (int)$divisionInfo['votes'];
            $matchId = $divisionInfo['match_id'];
        }
        $roundInfo = $this->redis->getRoundInfo($this->bigServerId, $this->uid, $activityId, $activity['batch_no'], $activityStage['stage'], 0, array('votes'));

        $matchInfo = $this->formatMatchDiff($matchId);
        $hasNum = M('User_PlayerBag')->getItemNum($activityStage['cost_item_id']);

        return [
            'cost' => tt_get_view_reward([Constant_Param::AWARD_TYPE_ITEM, $activityStage['cost_item_id'], 1]),
            'has_num' => $hasNum,
            'match_info' => $matchInfo['match_info'],
            'lineup_list' => [
                'host' => [
                    'lineup_cards' => $matchInfo['host']['lineup_cards'],
                    'ability' => $matchInfo['host']['ability'],
                    'tactics' => $matchInfo['host']['tactics'],
                ],
                'guest' => [
                    'lineup_cards' => $matchInfo['guest']['lineup_cards'],
                    'ability' => $matchInfo['guest']['ability'],
                    'tactics' => $matchInfo['guest']['tactics'],
                ],
            ],
            'list' => $list,
            'flag_list' => $this->flag($activity, true),
            'votes' => (int)$roundInfo['votes'],
        ];
    }

    /**
     * 阵容列表
     * @param $activityId
     * @param $division
     * @return array
     * @throws Exception
     */
    public function lineup($activityId, $division) {
        $activity = $this->getActivityInfo($activityId);
        $this->checkActivity($activity, Constant_Param::ACTIVITY_ALL_STAR, 'reward_end_time');
        $activityStage = $this->getStage($activityId);
        if ($activityStage['stage'] != self::STAGE_SUPPORT) {
            E(Constant_Status::PARAM_ERROR);
        }
        $serverGroupStr = $this->getActivityServerGroupId($activity['server_group_ids'], $this->serverId);
        $params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ALL_STAR, true);
        $divisionInfo = $this->redis->getDivisionInfo($serverGroupStr, $activityId, $activity['batch_no'], $division, ['lineups']);
        $cards = json_decode($divisionInfo['lineups'], true);
        if (!$cards) {
            E(Constant_Status::PARAM_ERROR);
        }
        list($tmpLineups) = $this->getMatchTeamInfos([$division => $cards], $params);
        return [
            'lineup' => current($tmpLineups)[2],
        ];
    }

    /**
     * 比赛数据对比(战前比赛详情)
     * @param $matchId
     * @return array
     */
    public function matchDiff($matchId) {
        $matchInfo = $this->formatMatchDiff($matchId);

        $matchInfo['host']['tactics'] = [
            Model_User_Season::DATA_STATIC_TYPE2 => $matchInfo['host']['tactics']['offense_tactic'],
            Model_User_Season::DATA_STATIC_TYPE3 => $matchInfo['host']['tactics']['defense_tactic'],
        ];

        $matchInfo['guest']['tactics'] = [
            Model_User_Season::DATA_STATIC_TYPE2 => $matchInfo['guest']['tactics']['offense_tactic'],
            Model_User_Season::DATA_STATIC_TYPE3 => $matchInfo['guest']['tactics']['defense_tactic'],
        ];

        return [
            'fight_type' => Model_User_Fight::FIGHT_TYPE_ACTIVITY_ALL_STAR,
            'fight_stage' => 0,
            'host' => $matchInfo['host'],
            'guest' => $matchInfo['guest'],
            'start_time' => $matchInfo['match_info']['start_time'],
        ];
    }

    /**
     * 格式化比赛
     * @param $matchId
     * @return array
     * @throws Exception
     */
    private function formatMatchDiff($matchId) {
        $matchInfo = $this->redis->getMatchInfo($matchId, ['host_id', 'guest_id', 'status', 'start_time', 'host',
            'guest', 'report_id', 'host_ability', 'guest_ability', 'is_fight', 'host_score', 'guest_score']);
        if (!$matchInfo['status']) {
            E(Constant_Status::PARAM_ERROR);
        }
        $lineupList = [
            $matchInfo['host_id'] => json_decode($matchInfo['host'], true),
            $matchInfo['guest_id'] => json_decode($matchInfo['guest'], true),
        ];
        $params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ALL_STAR, true);
        list($tmpLineups) = $this->getMatchTeamInfos($lineupList, $params);
        $showTeamInfos = [];
        foreach ($tmpLineups as $idx => $tmpLineup) {
            list(, $showCustomInfo, $fightLineup) = $tmpLineup;
            $showTeamInfos[] = array_merge($showCustomInfo, [
                'lineup_cards' => $fightLineup['list'],
                'ability' => $showCustomInfo['ability'],
                'tactics' => [
                    'offense_tactic' => $fightLineup['setting']['offense_tactic'],
                    'defense_tactic' => $fightLineup['setting']['defense_tactic'],
                ],
            ]);
            if (!$idx) {
                $matchInfo['host_player'] = $showCustomInfo;
            } else {
                $matchInfo['guest_player'] = $showCustomInfo;
            }
        }
        $matchInfo['match_id'] = $matchId;

        $result = [
            'match_info' => $matchInfo,
            'host' => $showTeamInfos[0],
            'guest' => $showTeamInfos[1],
        ];

        return $result;
    }

    /**
     * 阵营支持
     * @param $activityId
     * @param $division
     * @param $num
     * @return array
     * @throws Exception
     */
    public function support($activityId, $division, $num) {
        $this->addLock();
        $activity = $this->getActivityInfo($activityId);
        $this->checkActivity($activity, Constant_Param::ACTIVITY_ALL_STAR, 'reward_end_time');

        $activityStage = $this->getStage($activityId);
        if ($activityStage['stage'] != self::STAGE_SUPPORT) {
            E(Constant_Status::PARAM_ERROR);
        }

        if (!$activityStage['cost_item_id']) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $nowTime = tt_time();
        list($fightStartTime) = $this->getFightTimeInfo($activity);
        if($nowTime >= $fightStartTime) {
            E(Constant_Status::ACTIVITY_CHRISTMAS_VOTE_IS_END);
        }

        $batchNo = $activity['batch_no'];

        $exchange = [];
        $staticItem = Static_Data::getItemInfo($activityStage['cost_item_id']);
        tt_cost_to_exchange(array(array(Constant_Param::AWARD_TYPE_ITEM, $activityStage['cost_item_id'], $num, 0, $staticItem['batch_no'])), $exchange);
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($activityStage['reward_detail_id']);
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange, $num);
        $exchangeResult = M('User_Player')->exchange($exchange);

        $expireTime = $this->getExpireTime($nowTime, $activity);
        $serverGroupStr = $this->getActivityServerGroupId($activity['server_group_ids'], $this->serverId);

        foreach ([0, $division] as $round) {
            $roundInfo = $this->redis->getRoundInfo($this->bigServerId, $this->uid, $activityId, $batchNo, $activityStage['stage'], $round, array('votes'));
            $score = (int)$roundInfo['votes'] + $num + tt_rank_decimal($nowTime);
            $this->redis->setVoteRank($this->bigServerId, $this->uid, $serverGroupStr, $activityId, $batchNo, $activityStage['stage'], $round, $score, $expireTime);
            $this->redis->incrByRoundInfo($this->bigServerId, $this->uid, $activityId, $batchNo, $activityStage['stage'], $round, array('votes' => $num));
        }

        $playerInfo = M('User_Fight')->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);
        $this->redis->setPlayerInfo($activityId, $batchNo, $this->bigServerId, $this->uid, $playerInfo, $expireTime);
        $this->redis->incrByInfo($this->uid, $activityId, $batchNo, ['support_votes' => $num, 'support_votes'.$division => $num], $expireTime);
        $this->redis->incrByDivisionInfo($serverGroupStr, $activityId, $batchNo, $division, ['votes' => $num]);

        //活动红点重置
        M('User_Activity')->triggerFlag($activity['type'], $activityId, $activity['pid'], $activity['group']);

        return array(
            'exchange' => $exchangeResult,
            'votes' => (int)$score,
        );
    }

    /**
     * 发放排名奖励
     * @return bool
     */
    public function cronSendRankReward() {
        $nowTime = tt_time();
        //判断当前区是否
        $serverList = Static_Data::getOpenServerList();
        foreach ($serverList as $serverInfo) {
            $activityList = Static_Data::getTypeActivityList($serverInfo['id'], Constant_Param::ACTIVITY_ALL_STAR);
            if (!$activityList) {
                continue;
            }

            foreach ($activityList as $activityInfo) {
                $staticStageList = Static_Data::getAllStarStageList($activityInfo['id']);
                $staticStage = array();
                foreach ($staticStageList as $row) {
                    //阶段轮次的后1天发奖(过1个小时发奖)
                    if ($nowTime >= $row['end_time'] + 3600 && $nowTime < $row['end_time'] + 86400) {
                        $staticStage = $row;
                        break;
                    }
                }

                if (empty($staticStage)) {
                    continue;
                }

                $stage = $staticStage['stage'];
                $stageRound = $staticStage['round'];
                //是否存在活动奖励
                if (!isset(self::STAGE2RANK_REWARD_TYPES[$stage])) {
                    continue;
                }

                $rounds = [$stageRound];
                if ($stage == self::STAGE_SUPPORT) {
                    //0=总榜 1=东部 2=西部
                    $rounds = [0, 1, 2];
                }

                $serverGroupStr = $this->getActivityServerGroupId($activityInfo['server_group_ids'], $serverInfo['id']);
                foreach ($rounds as $round) {
                    $staticRankRewardList = Static_Data::getRankRewardList(self::STAGE2RANK_REWARD_TYPES[$stage], $round);
                    if (empty($staticRankRewardList)) {
                        continue;
                    }
                    list($rankRewardList, $messageList, $scoreLimits, $baseMessageId) = M('User_Rank')->getRankRewardList($staticRankRewardList);
                    $lastRankReward = end($staticRankRewardList);

                    $batchNo = date('Ymd', $activityInfo['start_time']);

                    //当天只能执行一次,加锁处理
                    $lockKey = tt_create_rkey(['LOCK_ACTIVITY_ALL_STAR_REWARD', $serverInfo['id'], $activityInfo['id'], $batchNo, $stage, $round]);
                    $lockResult = $this->addLock($lockKey, 86400 * 2, false);
                    if (!$lockResult) {
                        continue;
                    }

                    //参数配置 投票数转化战力比例
                    $rankKey = $this->redis->getRankKey($serverGroupStr, $activityInfo['id'], $batchNo, $stage, $round);

                    $rankList = $this->redis->zRevRange($rankKey, 0, $lastRankReward['max_rank'] - 1, true);
                    foreach ($rankList as $playerStr => $score) {
                        list($bigServerId, $playerId) = explode('|', $playerStr);

                        //玩家已有的值
                        $intScore = (int)$score;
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
     * 评选结果
     * @return bool
     */
    public function cronSelectionResults() {
        if (!C('IS_CROSS_SERVER')) {
            return false;
        }

        $serverGroupList = [];
        $fields = array_merge(self::ROUND_TABLE_FIELDS, array('votes'));
        $nowTime = tt_time();
        $serverList = Static_Data::getAllOpenServerList();
        foreach ($serverList as $serverInfo) {
            $staticActivityList = Static_Data::getTypeActivityList($serverInfo['id'], Constant_Param::ACTIVITY_ALL_STAR);
            foreach ($staticActivityList as $activityInfo){
                $staticStageList = Static_Data::getAllStarStageList($activityInfo['id']);
                $staticStage = array();
                foreach ($staticStageList as $row) {
                    //阶段轮次的后1天发奖
                    if($nowTime >= $row['end_time'] && $nowTime < $row['end_time'] + 86400) {
                        $staticStage = $row;
                        break;
                    }
                }

                if(empty($staticStage) || $staticStage['stage'] > self::STAGE_VOTE) {
                    continue;
                }

                $serverGroupStr = $this->getActivityServerGroupId($activityInfo['server_group_ids'], $serverInfo['id']);

                $batchNo = date('Ymd', $activityInfo['start_time']);
                $round = $staticStage['round'];
                $stage = $staticStage['stage'];

                $expireTime = $this->getExpireTime($nowTime, $activityInfo);

                $lockKey = tt_create_rkey(array('LOCK:ACTIVITY_ALL_STAR_SELECTION_RESULTS', $serverInfo['pid'], $activityInfo['id'], $batchNo, $stage, $round));
                if (!$this->addLock($lockKey, $expireTime, false)) {
                    continue;
                }

                $voteCardList = [];
                $votePlayerList = $this->redis->getPlayerList($serverInfo['pid'], $activityInfo['id'], $batchNo, $stage, $round);
                foreach ($votePlayerList as $playerId) {
                    $lineupInfo = $this->redis->getRoundInfo($serverInfo['pid'], $playerId, $activityInfo['id'], $batchNo, $stage, $round, $fields);
                    //未投票则直接跳过
                    if(empty($lineupInfo['votes'])) {
                        continue;
                    }
                    foreach (self::ROUND_TABLE_FIELDS as $field) {
                        if(empty($lineupInfo[$field])) {
                            continue;
                        }

                        if(!isset($voteCardList[$lineupInfo[$field]])) {
                            $voteCardList[$lineupInfo[$field]] = 0;
                        }
                        $voteCardList[$lineupInfo[$field]] += $lineupInfo['votes'];
                    }
                }

                $this->redis->zIncrSelectResult($serverGroupStr, $activityInfo['id'], $batchNo, $stage, $round, $voteCardList, $expireTime);
                Redis()->commitMulti();

                $serverGroupList[$serverGroupStr][$activityInfo['id']] = [$batchNo, $stage, $round, $expireTime];
            }
        }

        foreach ($serverGroupList as $serverGroupStr => $activityList) {
            foreach ($activityList as $activityId => $batchStageRound) {
                list($batchNo, $stage, $round, $expireTime) = $batchStageRound;
                $cardList = Static_Data::getAllStarCardList($activityId);
                $rank = count($cardList);
                $len = strlen($rank);
                $addScoreList = array();

                foreach ($cardList as $cardInfo) {
                    $addScoreList[$cardInfo['card_id']] = (float)('0.'.sprintf("%0".$len."d", $rank).'1');
                    --$rank;
                }

                if($round > 1) {
                    $lastRoundResult = $this->redis->getSelectionResult($serverGroupStr, $activityId, $batchNo, $stage, $round - 1);
                    foreach ($lastRoundResult as $cardId => $num) {
                        $addScoreList[$cardId] += (int)$num;
                    }
                }

                $this->redis->zIncrSelectResult($serverGroupStr, $activityId, $batchNo, $stage, $round, $addScoreList, $expireTime);
                Redis()->commitMulti();

                $totalResultList = $this->redis->getSelectionResult($serverGroupStr, $activityId, $batchNo, $stage, $round);

                $totalCardList = array();
                foreach ($totalResultList as $cardId => $num) {
                    $cardInfo = $cardList[$cardId];
                    $totalCardList[$cardInfo['division']][$cardInfo['position']][$cardId] = (int)$num;
                }

                foreach (array(1, 2) as $division) {
                    $allStarList = $startedList = [];
                    foreach (array(20 => 2, 10 => 3) as $position => $positionNum) {
                        $allStarList += $totalCardList[$division][$position];
                        //首发球员
                        $startedList += array_slice($totalCardList[$division][$position], 0, $positionNum, true);
                    }

                    $this->redis->setResult($serverGroupStr, $activityId, $batchNo, $round, $division, array(
                        'started' => json_encode($startedList),
                        'update_time' => $nowTime,
                    ), $expireTime);

                    if ($round == 3) {
                        foreach ($startedList as $cardId => $num) {
                            unset($allStarList[$cardId]);
                        }

                        foreach ($allStarList as $cardId => $num) {
                            $allStarList[$cardId] = 0;
                        }

                        //替补加入随机池子
                        $this->redis->setSubstituteFreshRank($serverGroupStr, $activityId, $batchNo, $allStarList, $expireTime);
                        $this->redis->setSubstituteVoteRank($serverGroupStr, $activityId, $batchNo, $division, $allStarList, $expireTime);
                        Redis()->commitMulti();
                    }
                }

                Redis()->commitMulti();
            }
        }

        return true;
    }

    /**
     * 生成阵容
     * @return bool
     */
    public function cronTeamLineup() {
        if (!C('IS_CROSS_SERVER')) {
            return false;
        }

        $nowTime = tt_time();
        $serverList = Static_Data::getAllOpenServerList();
        $params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ALL_STAR, true);
        foreach ($serverList as $serverInfo) {
            $staticActivityList = Static_Data::getTypeActivityList($serverInfo['id'], Constant_Param::ACTIVITY_ALL_STAR);
            foreach ($staticActivityList as $activityInfo) {
                $staticStageList = Static_Data::getAllStarStageList($activityInfo['id']);
                $staticStage = array();
                foreach ($staticStageList as $row) {
                    //阶段轮次的后1天发奖
                    if($nowTime >= $row['end_time'] && $nowTime < $row['end_time'] + 86400) {
                        $staticStage = $row;
                        break;
                    }
                }

                if(empty($staticStage) || $staticStage['stage'] != self::STAGE_VOTE_SUBSTITUTE) {
                    continue;
                }

                $serverGroupStr = $this->getActivityServerGroupId($activityInfo['server_group_ids'], $serverInfo['id']);
                $batchNo = date('Ymd', $activityInfo['start_time']);
                $round = $staticStage['round'];
                $stage = $staticStage['stage'];
                $expireTime = $this->getExpireTime($nowTime, $activityInfo);

                $lockKey = tt_create_rkey(array('LOCK:ACTIVITY_ALL_STAR_LINEUP', $serverGroupStr, $activityInfo['id'], $batchNo, $stage, $round));
                if (!$this->addLock($lockKey, $expireTime, false)) {
                    continue;
                }

                $divisionCardList = array();
                foreach (array(1, 2) as $division) {
                    $roundResult = $this->redis->getResult($serverGroupStr, $activityInfo['id'], $batchNo, 3, $division, ['started']);
                    $starteds = json_decode($roundResult['started'], true);
                    foreach ($starteds as $cardId => $num) {
                        $divisionCardList[$division][$cardId] = $cardId;
                    }
                }

                $matchId = Redis('Match')->getNewMatchId(1);
                $divisionSubstituteList = $this->getSubstituteRankList($serverGroupStr, $activityInfo['id'], $batchNo, [1, 2], true);
                $matchInfo = [
                    'type' => Model_User_Fight::FIGHT_TYPE_ACTIVITY_ALL_STAR,
                    'subtype' => 0,
                    'status' => 1,
                ];
                $hostId = $guestId = 0;
                foreach ($divisionCardList as $division => $cardList) {
                    foreach ($divisionSubstituteList[$division] as $substitute) {
                        $divisionCardList[$division][$substitute['card_id']] = $substitute['card_id'];
                    }
                    $lineupStr = json_encode(array_values($divisionCardList[$division]));
                    $this->redis->setDivisionInfo($serverGroupStr, $activityInfo['id'], $batchNo, $division, [
                        'lineups' => $lineupStr,
                        'match_id' => $matchId,
                    ], $expireTime);

                    if ($division == $params['host_division']) {
                        $teamStr = 'host';
                        $hostId = $division;
                    } else {
                        $teamStr = 'guest';
                        $guestId = $division;
                    }

                    $matchInfo[$teamStr] = $lineupStr;
                }

                list($matchInfo['start_time']) = $this->getFightTimeInfo($activityInfo, $params);
                $matchInfo['host_id'] = $hostId;
                $matchInfo['guest_id'] = $guestId;
                $this->redis->setMatchInfo($matchId, $matchInfo, $expireTime);
            }
        }
        Redis()->commitMulti();
        return true;
    }

    /**
     * 触发比赛
     * @return bool
     * @throws Exception
     */
    public function cronFight() {
        if(empty(C('IS_CROSS_SERVER'))) {
            return false;
        }

        $paraConfig = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ALL_STAR, true);
        $nowTime = tt_time();
        //判断当前区是否
        $serverList = Static_Data::getAllOpenServerList();
        $fightMatchList = array();
        foreach ($serverList as $serverInfo) {
            //获取活动详情
            $activityList = Static_Data::getTypeActivityList($serverInfo['id'], Constant_Param::ACTIVITY_ALL_STAR);
            if (!$activityList) {
                continue;
            }

            foreach ($activityList as $activityInfo) {
                $serverGroupStr = $this->getActivityServerGroupId($activityInfo['server_group_ids'], $serverInfo['id']);
                $batchNo = date('Ymd', $activityInfo['start_time']);
                list($matchStartTime) = $this->getFightTimeInfo($activityInfo, $paraConfig);
                if ($matchStartTime <= $nowTime) {
                    $divisionInfo = $this->redis->getDivisionInfo($serverGroupStr, $activityInfo['id'], $batchNo, 1, ['match_id']);
                    $fightMatchList[$divisionInfo['match_id']] = $divisionInfo['match_id'];
                }
            }
        }
        if(!empty($fightMatchList)) {
            $matchIds = array_keys($fightMatchList);
            $matches = $this->redis->getMatchList($matchIds, ['status', 'start_time']);
            foreach ($matches as $mIdx => $matchInfo) {
                //未开赛的比赛加入比赛列表
                if ($matchInfo['status'] == Model_User_Season::MATCH_STATUS_1 && $matchInfo['start_time'] <= $nowTime) {
                    Redis('Match')->addMatchLive(Model_User_Fight::FIGHT_TYPE_ACTIVITY_ALL_STAR, $matchIds[$mIdx], $matchInfo['start_time']);
                    Redis()->commitMulti();
                }
            }
        }

        return true;
    }

    /**
     * 定时获取比赛结果
     */
    public function cronFightResult() {
        if(empty(C('IS_CROSS_SERVER'))) {
            return false;
        }

        $lockKey = 'LOCK:ACTIVITY_ALL_STAR_FIGHT';
        if (!$this->addLock($lockKey, 300, false)) {
            return false;
        }
        $nowTime = tt_time();
        $params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ALL_STAR, true);
        $matchLiveList = Redis('Match')->getMatchLiveList(Model_User_Fight::FIGHT_TYPE_ACTIVITY_ALL_STAR);
        foreach ($matchLiveList as $matchId) {
            $hostScore = $guestScore = 0;
            $status = Model_User_Season::MATCH_STATUS_2;
            $matchInfo = $this->redis->getMatchInfo($matchId, ['status', 'is_host_win',
                'start_time', 'host_id', 'guest_id', 'host', 'guest', 'report_id', 'subtype', 'type']);

            $matchInfo['id'] = $matchId;

            $updateMatchInfo = [];
            if ($matchInfo['status'] == Model_User_Season::MATCH_STATUS_1) {
                list($showInfos, $lineups) = $this->getMatchTeamInfos([
                    $matchInfo['host_id'] => json_decode($matchInfo['host'], true),
                    $matchInfo['guest_id'] => json_decode($matchInfo['guest'], true),
                ], $params);

                $protectInfo = array();
                //触发比赛
                $fightResult = M('User_Fight')->centerFight(Model_User_Fight::FIGHT_TYPE_ACTIVITY_ALL_STAR, 0, $lineups[0], $lineups[1], $showInfos[0], $showInfos[1], false, $matchId, $protectInfo);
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
                Redis('Match')->delMatchLive(Model_User_Fight::FIGHT_TYPE_ACTIVITY_ALL_STAR, $matchId);

            }

            $this->redis->setMatchInfo($matchId, $updateMatchInfo);
            Redis()->commitMulti();
        }

        Redis()->delLock($lockKey);
        Redis()->commitMulti();
        return true;
    }


    /**
     * @param $activityId
     * @param $roundInfo
     * @return array
     */
    private function viewLineup($activityId, $roundInfo) {
        $lineup = array(
            '1' => array(),
            '2' => array(),
        );
        $staticCardList = Static_Data::getAllStarCardList($activityId);
        foreach (self::ROUND_TABLE_FIELDS as $k) {
            $cardId = (int)$roundInfo[$k];
            if(strpos($k, 'east') !== false) {
                $division = 1;
            } else {
                $division = 2;
            }

            $info = array();
            if($cardId) {
                $info = $staticCardList[$cardId];
            }
            $lineup[$division][] = $info;
        }
        return $lineup;
    }

    /**
     * @param $nowTime
     * @param $activity
     * @return float|int
     */
    private function getExpireTime($nowTime, $activity) {
        return $activity['reward_end_time'] - $nowTime + 86400 * 7;
    }

    /**
     * 获取当前阶段
     * @param $activityId
     * @param $round
     * @return array
     */
    private function getStage($activityId, $round = 0) {
        $staticStageList = Static_Data::getAllStarStageList($activityId);

        $stage = array();
        $nowTime = tt_time();
        foreach ($staticStageList as $row) {
            if($round && $row['round'] == $round) {
                $stage = $row;
                break;
            }
            if(($nowTime >= $row['start_time'] && $nowTime <= $row['end_time']) || ($row['stage'] == self::STAGE_SUPPORT)) {
                $stage = $row;
                break;
            }
        }
        return $stage;
    }

    /**
     * 获取比赛开始结束时间
     * @param $activityInfo
     * @param array $paraConfig
     * @return array
     */
    private function getFightTimeInfo($activityInfo, $paraConfig = array()) {
        if(empty($paraConfig)) {
            $paraConfig = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ALL_STAR, true);
        }

        //60当容错值,万一配成第2天0点
        $fightBeginTime = strtotime(date('Ymd '.$paraConfig['fight_time'], $activityInfo['reward_end_time'] - 86400 - 60));
        return array($fightBeginTime);
    }

    /**
     * 贡献奖励展示面板
     * @param $activityId
     * @param $division
     * @return array
     */
    public function showRewardInfo($activityId, $division) {
        $activity = $this->getActivityInfo($activityId);
        $this->checkActivity($activity, Constant_Param::ACTIVITY_ALL_STAR, 'reward_end_time');

        $playerInfo = $this->redis->getAllStarInfo($this->uid, $activityId, $activity['batch_no'], array('support_votes'.$division));

        $serverGroupStr = $this->getActivityServerGroupId($activity['server_group_ids'], $this->serverId);
        $divisionInfo = $this->redis->getDivisionInfo($serverGroupStr, $activityId, $activity['batch_no'], $division, ['votes']);

        $rewardType = $division == 1 ?
            Constant_Param::POINT_REWARD_TYPE_ALL_STAR_EAST : Constant_Param::POINT_REWARD_TYPE_ALL_STAR_WEST;
        $rewardIdList = Static_Data::getPointsRewardList($rewardType, $activity['batch_no']);
        $list = [];
        foreach ($rewardIdList as $rewardId) {
            $info = Static_Data::getPointsRewardInfo($rewardId);
            $list[] = $info['num'];
        }

        $result = array(
            'devote' => (int)$divisionInfo['votes'],
            'my_devote' => (int)$playerInfo['support_votes'.$division],
            'list' => $list,
        );
        return $result;
    }

    /**
     * 贡献奖励列表
     * @param $activityId
     * @param $division
     * @param int $type 1=阵营 2=个人
     * @return array
     */
    public function getGrowRewardList($activityId, $division, $type) {
        $activity = $this->getActivityInfo($activityId);
        $this->checkActivity($activity, Constant_Param::ACTIVITY_ALL_STAR, 'reward_end_time');

        if($type == 1) {
            $rewardType = $division == 1 ?
                Constant_Param::POINT_REWARD_TYPE_ALL_STAR_EAST : Constant_Param::POINT_REWARD_TYPE_ALL_STAR_WEST;
        } else {
            $rewardType = $division == 1 ?
                Constant_Param::POINT_REWARD_TYPE_ALL_STAR_PERSONAL_EAST : Constant_Param::POINT_REWARD_TYPE_ALL_STAR_PERSONAL_WEST;
        }

        $list = array();
        $rewardIdList = Static_Data::getPointsRewardList($rewardType, $activity['batch_no']);
        foreach ($rewardIdList as $rewardId) {
            $info = Static_Data::getPointsRewardInfo($rewardId);
            $playerRewardInfo = $this->redis->getPlayerRewardInfo($this->uid, $activityId, $activity['batch_no'], $rewardId, array('create_time'));
            $info['is_received'] = 0;
            if(!empty($playerRewardInfo['create_time'])) {
                $info['is_received'] = 1;
            }

            $rewardInfo = [];
            $reward = Static_Data::getRewardDetailInfo($info['reward_detail_id']);
            if(isset($reward['awards']) && $reward['awards']) {
                $rewardInfo = tt_get_view_rewards($reward['awards']);
            }
            $info['reward_list'] = $rewardInfo;
            $list[] = $info;
        }

        $staticStageTrain = array();
        $staticStageList = Static_Data::getAllStarStageList($activityId);
        foreach ($staticStageList as $staticStage) {
            if($staticStage['stage'] == self::STAGE_SUPPORT) {
                $staticStageTrain = $staticStage;
                break;
            }
        }

        $result = array(
            'list' => $list,
            'begin_time' => $staticStageTrain['start_time'],
            'end_time' => $staticStageTrain['end_time'],
        );
        return $result;
    }

    /**
     * 领取贡献奖励
     * @param $activityId
     * @param $rewardId
     * @return array
     */
    public function getGrowReward($activityId, $rewardId) {
        $this->addLock();
        $activity = $this->getActivityInfo($activityId);
        $this->checkActivity($activity, Constant_Param::ACTIVITY_ALL_STAR, 'reward_end_time');

        $playerInfo = $this->redis->getAllStarInfo($this->uid, $activityId, $activity['batch_no'], array('support_votes1', 'support_votes2'));
        $voteList[1] = [1 => (int)$playerInfo['support_votes1'], 2 => (int)$playerInfo['support_votes2']];

        $staticPointsReward = Static_Data::getPointsRewardInfo($rewardId);
        if(empty($staticPointsReward)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $playerRewardInfo = $this->redis->getPlayerRewardInfo($this->uid, $activityId, $activity['batch_no'], $rewardId, array('create_time'));
        if(!empty($playerRewardInfo['create_time'])) {
            E(Constant_Status::ACTIVITY_REWARD_RECEIVED);
        }
        $playerDevote = 0;
        if($staticPointsReward['type'] == Constant_Param::POINT_REWARD_TYPE_ALL_STAR_PERSONAL_EAST) {
            $devote = (int)$playerInfo['support_votes1'];
            $division = 1;
            $type = 1;
        } else if ($staticPointsReward['type'] == Constant_Param::POINT_REWARD_TYPE_ALL_STAR_PERSONAL_WEST) {
            $devote = (int)$playerInfo['support_votes2'];
            $division = 2;
            $type = 1;
        } else {
            $type = 2;
            if($staticPointsReward['type'] == Constant_Param::POINT_REWARD_TYPE_ALL_STAR_EAST) {
                $division = 1;
                $playerDevote = $playerInfo['support_votes1'];
            } else {
                $division = 2;
                $playerDevote = $playerInfo['support_votes2'];
            }
            $serverGroupStr = $this->getActivityServerGroupId($activity['server_group_ids'], $this->serverId);
            $divisionInfo = $this->redis->getDivisionInfo($serverGroupStr, $activityId, $activity['batch_no'], $division, ['votes']);
            $devote = (int)$divisionInfo['votes'];
            $voteList[$type][$division] = $devote;
        }

        //数量不足
        if($staticPointsReward['num'] > $devote) {
            E(Constant_Status::PARAM_ERROR);
        }

        //个人投票培养项消耗不足(阵营奖励需要个人积分达到固定值)
        if(!empty($staticPointsReward['extra_num']) && $staticPointsReward['extra_num'] > $playerDevote) {
            E(Constant_Status::PARAM_ERROR);
        }

        $now = tt_time();
        $expireTime = $activity['reward_end_time'] - $now + 86400 * 7;
        $this->redis->setPlayerRewardInfo($this->uid, $activityId, $activity['batch_no'], $rewardId, array('create_time' => $now), $expireTime);

        $rewardDetail = Static_Data::getRewardDetailInfo($staticPointsReward['reward_detail_id']);
        tt_reward_to_exchange($rewardDetail['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        //活动红点重置
        M('User_Activity')->triggerFlag($activity['type'], $activityId, $activity['pid'], $activity['group']);

        $rewardTypes = [
            $type => [
                $division => $staticPointsReward['type'],
            ],
        ];
        $flagList = [];
        $this->flagReward($activity, $rewardTypes, $voteList, $flagList, true, $rewardId);
        $result = array(
            'exchange' => $exchangeResult,
            'reward_list' => tt_get_view_rewards($rewardDetail['awards']),
            'flag_list' => $flagList,
        );
        return $result;
    }

    /**
     * 贡献奖励红点
     * @param array $activity
     * @return int|array
     */
    public function flag($activity, $isDetail = false) {
        $flagList = [];
        if(empty($activity['batch_no'])) {
            $activity['batch_no'] = date('Ymd', $activity['start_time']);
        }

        $activityStage = $this->getStage($activity['id']);
        if (!$activityStage) {
            if (!$isDetail) {
                return 0;
            }
        }

        $nowTime = tt_time();
        if ($activityStage['end_time'] > $nowTime) {
            $hasNum = M('User_PlayerBag')->getItemNum($activityStage['cost_item_id']);
            if ($hasNum) {
                if (!$isDetail) {
                    return 1;
                }
                $flagList[3][$activityStage['stage'] * 10 + $activityStage['round']] = $hasNum;
            }
        }

        $flag = 0;
        if ($activityStage['stage'] >= self::STAGE_SUPPORT) {
            $voteList = [];
            $serverGroupStr = $this->getActivityServerGroupId($activity['server_group_ids'], $this->serverId);
            $playerInfo = $this->redis->getAllStarInfo($this->uid, $activity['id'], $activity['batch_no'], array('support_votes1', 'support_votes2'));
            $voteList[1] = [1 => (int)$playerInfo['support_votes1'], 2 => (int)$playerInfo['support_votes2']];
            foreach ([1, 2] as $division) {
                $divisionInfo = $this->redis->getDivisionInfo($serverGroupStr, $activity['id'], $activity['batch_no'], $division, ['votes']);
                $voteList[2][$division] = (int)$divisionInfo['votes'];
            }

            $rewardTypes = [
                1 => [
                    1 => Constant_Param::POINT_REWARD_TYPE_ALL_STAR_PERSONAL_EAST,
                    2 => Constant_Param::POINT_REWARD_TYPE_ALL_STAR_PERSONAL_WEST,
                ],
                2 => [
                    1 => Constant_Param::POINT_REWARD_TYPE_ALL_STAR_EAST,
                    2 => Constant_Param::POINT_REWARD_TYPE_ALL_STAR_WEST,
                ],
            ];

            $flag = $this->flagReward($activity, $rewardTypes, $voteList, $flagList, $isDetail);
        }

        if (!$isDetail) {
            return $flag;
        }
        return $flagList;
    }

    /**
     * 阵营奖励红点
     * @param $activity
     * @param $rewardTypes
     * @param $voteList
     * @param $flagList
     * @param $isDetail
     * @return int
     * @throws Exception
     */
    private function flagReward($activity, $rewardTypes, $voteList, &$flagList, $isDetail = false, $currentRewardId = 0) {
        foreach ($rewardTypes as $type => $divisions) {
            foreach ($divisions as $division => $rewardType) {
                $rewardIdList = Static_Data::getPointsRewardList($rewardType, $activity['batch_no']);
                foreach ($rewardIdList as $rewardId) {
                    if ($currentRewardId && $currentRewardId == $rewardId) {
                        continue;
                    }

                    $staticPointsReward = Static_Data::getPointsRewardInfo($rewardId);
                    if ($staticPointsReward['num'] > $voteList[$type][$division]) {
                        break;
                    }

                    //阵营奖励需要个人积分达到固定值
                    if ($staticPointsReward['extra_num'] && $staticPointsReward['extra_num'] > $voteList[1][$division]) {
                        continue;
                    }

                    $playerRewardInfo = $this->redis->getPlayerRewardInfo($this->uid, $activity['id'], $activity['batch_no'], $rewardId, array('create_time'));
                    if (empty($playerRewardInfo['create_time']) && (empty($staticPointsReward['extra_num']) || $voteList[$type][$division] >= $staticPointsReward['extra_num'])) {
                        if (!$isDetail) {
                            return 1;
                        }
                        $flagList[$type][$division] = 1;
                    }
                }
            }
        }
        if (!$isDetail) {
            return 0;
        }
        return $flagList;
    }

    /**
     * 排行奖励列表（基础奖励+排行奖励）
     * @param $activityId
     * @param $batchNo
     * @param $rankRewardType
     * @param $rankRewardSubType
     * @param $rankKey
     * @return array
     * @throws Exception
     */
    private function getRankRewardList($activityId, $batchNo, $rankRewardType, $rankRewardSubType, $rankKey) {
        //玩家ID:玩家serverId
        $currentPlayerStr = implode('|', [$this->bigServerId, $this->uid]);
        $staticRankRewardList = Static_Data::getRankRewardList($rankRewardType, $rankRewardSubType);

        $baseRewardDetail = $rankRewardList = $scoreLimits = [];
        $isBaseReward = false;
        $maxRank = 0;
        $minRankScore = 0;
        if(!empty($staticRankRewardList)) {
            foreach ($staticRankRewardList as $rankReward) {
                $rewardDetail = Static_Data::getRewardDetailInfo($rankReward['reward_detail_id']);
                if($rankReward['min_rank'] == 0) {
                    $baseRewardDetail = $rewardDetail;
                    $isBaseReward = true;
                } else {
                    if($rankReward['max_rank'] > $maxRank) {
                        $maxRank = $rankReward['max_rank'];
                        $minRankScore = $rankReward['limit_num'];
                    }
                    for($i = $rankReward['min_rank']; $i <= $rankReward['max_rank']; $i++) {
                        $rankRewardList[$i] = ['id' => $rankReward['reward_detail_id'], 'rewards' => $rewardDetail];
                        if(empty($scoreLimits[$i]) && !empty($rankReward['limit_num'])) {
                            $scoreLimits[$i] = $rankReward['limit_num'];
                        }
                    }
                }
            }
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
                list($bigServerId, $playerId) = explode('|', $rankPlayerList[$item['rank']]);
                $itemPlayerInfo = $this->redis->getPlayerInfo($activityId, $batchNo, $bigServerId, $playerId);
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
     * @param $serverGroupStr
     * @param $activityId
     * @param $batchNo
     * @return array
     */
    private function getSubstituteRandCardList($serverGroupStr, $activityId, $batchNo){
        $result = [];
        $cardList = $this->redis->getSubstituteFreshRankList($serverGroupStr, $activityId, $batchNo);
        if (!$cardList) {
            return $result;
        }

        //当前最高投票
        $maxScore = (int)current($cardList) + 1;
        $weightList = array();
        foreach ($cardList as $cardId => &$num) {
            $num = (int)$num;
            $addScore = $maxScore - $num;
            if ($addScore > 0) {
                $weightList[$cardId] = $addScore;
            }
        }

        do {
            $cardId = tt_random_by_weight($weightList);
            if($cardId <= 0){
                break;
            }

            unset($weightList[$cardId]);
            $result[] = $cardId;
        } while(count($result) < 2);
        return $result;
    }

    /**
     * @param $lineupList
     * @param $params
     * @return array
     */
    public function getMatchTeamInfos($lineupList, $params) {
        $hostCardList = $guestCardList = [];
        $hostDivision = $guestDivision = 0;
        foreach ($lineupList as $division => $cards) {
            $cardList = [];
            $pos = 0;
            foreach ($cards as $cardId) {
                if ($pos >= 5) {
                    $cardList[$cardId] = 12;
                } else {
                    $cardList[$cardId] = 36;
                }
                $pos++;
            }
            if ($params['host_division'] == $division) {
                $hostCardList = $cardList;
                $hostDivision = $division;
            } else {
                $guestCardList = $cardList;
                $guestDivision = $division;
            }
        }

        $lineups = $showInfos = [];
        foreach ([$hostDivision => $hostCardList, $guestDivision => $guestCardList] as $division => $cardList) {
            if (!$cardList) {
                continue;
            }
            if ($division == $hostDivision) {
                $teamStr = 'host';
                $lineups[] = [0, $hostDivision];
            } else {
                $teamStr = 'guest';
                $lineups[] = [0, $guestDivision];
            }
            $showInfo = M('User_Lineup')->getCustomLineup($cardList, $params[$teamStr]);
            $showInfos[] = $showInfo;
        }

        return [$showInfos, $lineups];
    }
}