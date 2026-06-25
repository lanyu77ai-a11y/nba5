<?php

/**
 * @Notes:欧气十连抽
 * @Interface Model_User_ActivityPumping
 * @Time: 2023/8/25   16:12
 */
class Model_User_ActivityPumping extends Model_User_Base {
    private $redis;
    private $bigServerId;
    private $rankType = [
        Constant_Param::RANK_REWARD_TYPE_ACTIVITY_PUMPING,//衰神榜
        Constant_Param::RANK_REWARD_TYPE_ACTIVITY_PUMPING_KING,//欧气榜
        Constant_Param::RANK_REWARD_TYPE_ACTIVITY_PUMPING_NUM//次数榜
    ];
    const COUNT_SCORE_TYPE = 1; //累计积分
    const SCORE_TYPE = 2; //欧皇积分
    public function __construct(){
        parent::__construct();
        $this->redis = Redis('ActivityPumping');
        $this->bigServerId = C('APP_INFO.server_id');
    }

    /**
     * [getRed 总红点]
     * @Author: Lvzhaoxing
     * @Time: 2024/9/23   15:26
     */
    public function getRed($activityId){
        $activityInfo = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_TYPE_PUMPING);
        $drawRed = $this->drawNumRed($activityInfo);
        $pointsRed = $this->pointsRewardRed($activityInfo);
        $giftFlag = M('User_ActivityGift')->getFreeGiftFlag($activityInfo['id']);
        $flag = 0;
        if(($drawRed+$pointsRed+$giftFlag) > 0){
            $flag = 1;
        }
        if(!$flag){
            $flag = M('User_Ad')->unWatchNum(Model_User_Ad::AD_TYPE_PUMPING, $activityId);
            if(!$flag){
                $flag = M('User_Ad')->unWatchNum(Model_User_Ad::AD_TYPE_PUMPING);
            }
        }
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);
        return ['draw_red' => $drawRed, 'points_red' => $pointsRed, 'gift_red'=>$giftFlag];
    }
    /**
     * [index 活动主页]
     * @param $activityId
     * @Time: 2023/8/25   16:13
     */
    public function index($activityId){
        $now = tt_time();
        $activityInfo = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_TYPE_PUMPING);
        //抽取情况
        $playerPumpingInfo = $this->redis->getPlayerActivityPumping($this->uid, $activityId, ['min_score','max_score','score','update_time','times']);
        $playerMaxPumpingInfo = $this->redis->getPlayerActivityPumpingMax($this->uid, $activityId);
        $playerMinPumpingInfo = $this->redis->getPlayerActivityPumpingMin($this->uid, $activityId);
        //广告
        $adInfo = M('User_Ad')->getAdInfo(Model_User_Ad::AD_TYPE_PUMPING, $activityId);
        if(empty($adInfo)){
            $adInfo = M('User_Ad')->getAdInfo(Model_User_Ad::AD_TYPE_PUMPING);
        }
        return [
            'activity'=>$activityInfo,
            'player_pumping_info' => empty($playerPumpingInfo['update_Time'])?[]:$playerPumpingInfo,
            'player_max_pumping_info' => empty($playerMaxPumpingInfo)?[]:json_decode($playerMaxPumpingInfo, true),
            'player_min_pumping_info' => empty($playerMinPumpingInfo)?[]:json_decode($playerMinPumpingInfo, true),
            'ad_info' => $adInfo
        ];
    }

    /**
     * [pumping 抽卡]
     * @param int $activityId
     * @param int $drawNum 抽取次数 1次=10连
     * @Time: 2024/9/19   17:35
     */
    public function pumping($activityId, $drawNum){
        $this->addLock();
        $now = tt_time();
        $activityInfo = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_TYPE_PUMPING);
        $arg = json_decode($activityInfo['arg'], true);
        if(!isset($arg['cost_num'][$drawNum])){//抽取次数
            E(Constant_Status::PARAM_ERROR);
        }
        $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);
        $pumpingList = Static_Data::getActivityPumpingList($activityId);
        $weights = array_column($pumpingList, 'weight');
        $drawCardList = [];
        $playerDrawCardList = [];//本次抽卡列表
        $minScoreNum = $maxScoreNum = 0;//第几抽是最大或最小
        $minScore = $maxScore = 0;//最大或最小欧气值
        $thisScore = 0;
        for($num=1; $num<=$drawNum; $num++){
            $loseTeams = [];//扣分列表
            $sameTeams = [];//同球队列表
            $sameCards = [];//同卡牌列表
            $score = 0;//欧气值
            for($i=1; $i<=10; $i++){
                $idx = tt_random_by_weight($weights);
                $cardId = $pumpingList[$idx]['card_id'];
                if(!isset($drawCardList[$cardId])){
                    $drawCardList[$cardId] = Static_Data::getCardInfo($cardId);
                }
                $cardRow = $drawCardList[$cardId];
                //抽取的卡牌列表
                $playerDrawCardList[$num]['card_list'][] = $cardRow;
                //扣分队id
                if(isset($arg['lose_teams'][$cardRow['team_id']])){
                    $loseTeams[$cardRow['team_id']][] = $pumpingList[$idx]['id'];
                }else{//加分队(同卡，同球队)
                    $sameTeams[$cardRow['team_id']][] = $pumpingList[$idx]['id'];
                    $sameCards[$cardRow['id']][] = $pumpingList[$idx]['id'];
                }
                $score += $cardRow['ability'];
            }
            //基础值
            $playerDrawCardList[$num]['base_score'] = $score;

            //扣分
            $playerDrawCardList[$num]['lose_team_score'] = [];
            foreach ($loseTeams as $teamId=>$pumpingIds){
                $count = count($pumpingIds);
                $loseScore = ($arg['lose_teams'][$teamId]??0) * $count;
                if(!empty($loseScore)){//没有配
                    $playerDrawCardList[$num]['lose_team_score'][$teamId] = ["count"=>$count,"score"=>$loseScore];
                }
                $score -= $loseScore;
            }
            //同队
            $playerDrawCardList[$num]['same_team_score'] = [];
            foreach ($sameTeams as $teamId=>$pumpingIds){
                $count = count($pumpingIds);
                $sameTeamScore = $arg['same_teams'][$count]??0;
                if($count<=1 || empty($sameTeamScore)){
                    continue;
                }
                $playerDrawCardList[$num]['same_team_score'][$teamId] = ["count"=>$count,"score"=>$sameTeamScore];
                $score += $sameTeamScore;
            }
            //同卡
            $playerDrawCardList[$num]['same_card_score'] = [];
            foreach ($sameCards as $cardId=>$pumpingIds){
                $count = count($pumpingIds);
                $sameCardScore = $arg['same_cards'][$count]??0;
                if($count<=1 || empty($sameCardScore)){
                    continue;
                }
                $playerDrawCardList[$num]['same_card_score'][$cardId] = ["count"=>$count,"score"=>$sameCardScore];
                $score += $sameCardScore;
            }
            if($score > $maxScore){//最大欧气
                $maxScoreNum = $num;
                $maxScore = $score;
            }
            if($score < $minScore || empty($minScore)) {//最小欧气
                $minScoreNum = $num;
                $minScore = $score;
            }
            $thisScore += $score;
        }
        $serverGroupStr = M('User_Activity')->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);
        $playerStr = implode(':', array($this->bigServerId, $this->uid));
        $expireTime = $activityInfo['reward_end_time'] - tt_time() + 86400 * 7;
        //获取欧气抽记录
        $playerPumpingInfo = $this->redis->getPlayerActivityPumping($this->uid, $activityId, ['min_score','max_score','score','update_time','times']);
        //更新欧气抽
        $fields = ['update_time'=>$now];
        if(empty($playerPumpingInfo['min_score']) || (int)$playerPumpingInfo['min_score'] > $minScore){//首次或最小
            $fields['min_score'] = $minScore;
            //保存历史最低抽
            $this->redis->setPlayerActivityPumpingMin($this->uid, $activityId, $playerDrawCardList[$minScoreNum], $this->playerExpireTime);
            //最低榜单
            $this->redis->setActivityPumpingRank($this->rankType[0], $activityId, $activityInfo['batch_no'], $serverGroupStr, $minScore+('0.'.substr($now, -10)), $playerStr, $expireTime);//最小值
        }
        if((int)$playerPumpingInfo['max_score'] < $maxScore){
            $fields['max_score'] = $maxScore;
            //保存历史最高抽
            $this->redis->setPlayerActivityPumpingMax($this->uid, $activityId, $playerDrawCardList[$maxScoreNum], $this->playerExpireTime);
            //最高榜单
            $this->redis->setActivityPumpingRank($this->rankType[1],$activityId, $activityInfo['batch_no'], $serverGroupStr, $maxScore+tt_rank_decimal($now), $playerStr, $expireTime);
        }
        //总榜
        $this->redis->setActivityPumpingRank($this->rankType[2], $activityId, $activityInfo['batch_no'], $serverGroupStr, (int)$playerPumpingInfo['score']+$thisScore+tt_rank_decimal($now), $playerStr, $expireTime);
        //更新积分
        $this->redis->incrPlayerActivityPumping($this->uid, $activityId, 'score', $thisScore);
        //更新次数
        $this->redis->incrPlayerActivityPumping($this->uid, $activityId, 'times', $drawNum);
        //更新数据
        $this->redis->setPlayerActivityPumping($this->uid, $activityId, $fields, $this->playerExpireTime);
        //玩家信息存到跨服
        $playerInfo = M('User_Fight')->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);
        $this->redis->setPlayerInfoList($activityId, $activityInfo['batch_no'], $serverGroupStr, $playerStr, json_encode($playerInfo), $expireTime);

        //扣资源
        $costNum = $arg['cost_num'][$drawNum];
        $exchange = array();
        $playerResourceInfo = Redis('Resource')->getById($this->uid, [Constant_HashMap::$resourceDes[$arg['cost_type']]]);//资源信息
        $playerResourceNum = (int)$playerResourceInfo[Constant_HashMap::$resourceDes[$arg['cost_type']]];
        if($playerResourceNum < $costNum){//资源不足，抵扣钻石
            $loseNum = $costNum-$playerResourceNum;
            tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_DIAMOND,0,$arg['cost_rate']*$loseNum]], $exchange);
            $costNum = $playerResourceNum;
        }
        tt_cost_to_exchange([[$arg['cost_type'], 0, $costNum]], $exchange);
        $rewardDetail = Static_Data::getRewardDetailInfo($arg['reward_detail_id']);
        tt_reward_to_exchange($rewardDetail['awards'], $exchange, $drawNum);
        $exchangeResult = M('User_Player')->exchange($exchange);
        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('num' => $drawNum));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);

        return [
            'exchange' => $exchangeResult,
            'list' => array_values($playerDrawCardList),
            'min_score' => $minScore,
            'max_score' => $maxScore,
        ];
    }

    /**
     * [pumpingRankList 排行榜]
     * @param $activityId
     * @param $type 1最大抽，2最小抽，3总抽
     * @Author: Lvzhaoxing
     * @Time: 2024/9/20   13:58
     */
    public function pumpingRankList($activityId, $type){
        $activityInfo = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_TYPE_PUMPING);
        $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);
        //获取跨服组ID
        $serverGroupStr = M('User_Activity')->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);
        $rankKey = $this->redis->getRankKey($type, $activityId, $activityInfo['batch_no'], $serverGroupStr);
        return $this->getCenterRankRewardList($this->bigServerId, $activityId, $activityInfo['batch_no'], $serverGroupStr, $type, $rankKey, 0);
    }

    private function getCenterRankRewardList($bigServerId, $activityId, $batchNo, $serverGroupStr, $rankRewardType, $rankKey, $minRankScore, $withPlayerInfo = false) {
        //玩家ID:玩家serverId
        $currentPlayerStr = implode(':', array($bigServerId, $this->uid));
        $scoreLimits = [];
        $staticRankRewardList = Static_Data::getRankRewardList($rankRewardType, $activityId);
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
        if($rankRewardType == $this->rankType[0]) {//最小值第一名
            $rankList = $this->redis->zRange($rankKey, 0, count($rankRewardList) - 1);
        }else{
            $rankList = $this->redis->zRevRange($rankKey, 0, count($rankRewardList) - 1);
        }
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
                if ($withPlayerInfo) {
                    $itemPlayerInfo['_key'] = $rankPlayerList[$item['rank']];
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
     * [cronActivityPumpingRankReward 活动结束发奖]
     * @return true
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/9/20   17:53
     */
    public function cronActivityPumpingRankReward() {
        $nowTime = tt_time();
        //判断当前区是否
        $serverList = Static_Data::getOpenServerList();
        foreach ($serverList as $serverInfo) {
            //获取活动详情
            $activityList = Static_Data::getTypeLastFinishActivity($serverInfo['id'], Constant_Param::ACTIVITY_TYPE_PUMPING);
            if (!$activityList) {
                continue;
            }

            foreach ($activityList as $activityInfo) {
                $serverGroupStr = M('User_Activity')->getActivityServerGroupId($activityInfo['server_group_ids'], $serverInfo['id']);
                $pumpingList = Static_Data::getActivityPumpingList($activityInfo['id']);
                if(empty($pumpingList)) {
                    continue;
                }
                $batchNo = date('Ymd', $activityInfo['start_time']);
                foreach ($this->rankType as $subType){
                    $staticRankRewardList = Static_Data::getRankRewardList($subType, $activityInfo['id']);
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
                    $lockKey = tt_create_rkey(['LOCK_ACTIVITY_PUMPING_REWARD', $serverInfo['id'], $activityInfo['id'], $batchNo, $subType]);
                    $lockResult = $this->addLock($lockKey, 86400 * 2, false);
                    if(!$lockResult) {
                        continue;
                    }
                    $rankKey = $this->redis->getRankKey($subType, $activityInfo['id'], $batchNo, $serverGroupStr);
                    if($subType == $this->rankType[0]){
                        $rankList = $this->redis->zRange($rankKey, 0, $lastRankReward['max_rank'] - 1, true);
                    }else{
                        $rankList = $this->redis->zRevRange($rankKey, 0, $lastRankReward['max_rank'] - 1, true);
                    }
                    foreach ($rankList as $playerStr => $score) {
                        list($bigServerId,$playerId) = explode(':', $playerStr);
                        //玩家已有的值
                        $intScore = (int)$score;
                        foreach ($rankRewardList as $rank => $rankMessageId){
                            unset($rankRewardList[$rank]);
                            //对应名次的限制条件
                            $rankLimitNum = !empty($scoreLimits[$rank]) ? $scoreLimits[$rank] : 0;
                            //上榜的玩家才有额外奖励(并且积分要大于系统配置的限制次数)
                            if ($intScore >= $rankLimitNum){
                                //判断是否是当前服务器玩家
                                if($bigServerId == $serverInfo['pid']) {
                                    M('User_Message')->setPlayerId($playerId);
                                    if($this->serverId == $serverInfo['id']){
                                        $messageIds = [$rankMessageId];
                                        if ($baseMessageId) {
                                            $messageIds[] = $baseMessageId;
                                        }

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
     * 积分奖励列表
     * @param $activityId
     * @return array[]
     * @throws Exception
     */
    public function getPointsReward($activityId) {
        $activityInfo = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_TYPE_PUMPING);
        $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);
        //获取详情
        $playerPumpingInfo = $this->redis->getPlayerActivityPumping($this->uid, $activityId, ['min_score','max_score','score','update_time','times']);
        $playerScore = (int)$playerPumpingInfo['score'];//累计积分
        $playerMaxScore = (int)$playerPumpingInfo['max_score'];//欧皇
        $playerMinScore = (int)$playerPumpingInfo['min_score'];//衰神
        $pointsRewardList = Static_Data::getPointsRewardList(Constant_Param::POINT_REWARD_TYPE_PUMPING, $activityId);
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
            $hasReceived = $this->redis->getPlayerPointsReward($this->uid, $activityId, $activityInfo['batch_no'], $pointsRewardId,['create_time']);
            if(!empty($hasReceived['create_time'])) {
                $scoreRewardInfo['is_receive'] = 2;
            } else {
                if($scoreRewardInfo['num_type'] == self::COUNT_SCORE_TYPE) {//累计积分
                    if($playerScore >= $scoreRewardInfo['num']) {
                        $scoreRewardInfo['is_receive'] = 1;
                    }
                } else if($scoreRewardInfo['num_type'] == self::SCORE_TYPE && empty($scoreRewardInfo['eq_type'])) {//欧皇积分
                    if($playerMaxScore >= $scoreRewardInfo['num']) {
                        $scoreRewardInfo['is_receive'] = 1;
                    }
                } else if($scoreRewardInfo['num_type'] == self::SCORE_TYPE && $scoreRewardInfo['eq_type']==1) {//衰神积分
                    if($playerMinScore <= $scoreRewardInfo['num'] && !empty($playerMinScore)) {
                        $scoreRewardInfo['is_receive'] = 1;
                    }
                }
            }
            $rewardList[$scoreRewardInfo['num_type']][] = $scoreRewardInfo;
        }
        if(!empty($rewardList)){
            $tmp = [];
            foreach ($rewardList as $type => $rewardInfo) {//策划要求，按id排序
                $rewardInfo = tt_array_sort($rewardInfo, 'id', 'SORT_ASC');
                $tmp[$type] = $rewardInfo;
            }
            $rewardList = $tmp;
        }
        return array(
            'list' => $rewardList,
            'score' => $playerScore,
            'max_score' => $playerMaxScore,
            'min_score' => $playerMinScore,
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
        $activityInfo = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_TYPE_PUMPING);
        $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);
        $pointsRewardInfo = Static_Data::getPointsRewardInfo($pointsRewardId);
        if(empty($pointsRewardInfo)) {
            E(Constant_Status::CONFIG_ERROR);
        }
        if($pointsRewardInfo['type'] != Constant_Param::POINT_REWARD_TYPE_PUMPING) {
            E(Constant_Status::PARAM_ERROR);
        }

        //获取领奖记录
        $hasReceived = $this->redis->getPlayerPointsReward($this->uid, $activityId, $activityInfo['batch_no'], $pointsRewardId, ['create_time']);
        if(!empty($hasReceived['create_time'])) {
            E(Constant_Status::REWARD_HAS_DRAW);
        }

        //获取详情
        $playerPumpingInfo = $this->redis->getPlayerActivityPumping($this->uid, $activityId, ['min_score','max_score','score','update_time','times']);
        $playerScore = (int)$playerPumpingInfo['score'];//累计积分
        $playerMaxScore = (int)$playerPumpingInfo['max_score'];//欧皇
        $playerMinScore = (int)$playerPumpingInfo['min_score'];//衰神
        if($pointsRewardInfo['num_type'] == self::COUNT_SCORE_TYPE) {
            if($playerScore < $pointsRewardInfo['num']) {
                E(Constant_Status::ACTIVITY_NOT_ENOUGH);
            }
        } else if($pointsRewardInfo['num_type'] == self::SCORE_TYPE && empty($pointsRewardInfo['eq_type'])) {
            if($playerMaxScore < $pointsRewardInfo['num']) {
                E(Constant_Status::ACTIVITY_NOT_ENOUGH);
            }
        }else if($pointsRewardInfo['num_type'] == self::SCORE_TYPE && $pointsRewardInfo['eq_type']==1) {
            if($playerMinScore > $pointsRewardInfo['num']) {
                E(Constant_Status::ACTIVITY_NOT_ENOUGH);
            }
        }

        // 发奖励
        $exchange = array();
        $reward = Static_Data::getRewardDetailInfo($pointsRewardInfo["reward_detail_id"]);
        tt_reward_to_exchange($reward["awards"], $exchange);
        $exchangeResult = M("User_Player")->exchange($exchange);

        //添加领取奖励记录
        $this->redis->setplayerPointsReward($this->uid, $activityId, $activityInfo['batch_no'],$pointsRewardId, ['create_time' => tt_time()], $this->playerExpireTime);

        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('points_id' => $pointsRewardId));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);

        return array(
            'exchange' => $exchangeResult,
        );
    }

    /**
     * [getActivityPumpingRed 活动红点]
     * @param $activityInfo
     * @param $info
     * @return int
     * @Author: Lvzhaoxing
     * @Time: 2024/9/23   15:00
     */
    public function getActivityPumpingRed($activityInfo, $info = array()) {
        $flag = $this->drawNumRed($activityInfo);
        if(!$flag){
            $flag = $this->pointsRewardRed($activityInfo, $info);
        }
        if(!$flag){
            $flag = M('User_ActivityGift')->getFreeGiftFlag($activityInfo['id']);
        }
        if(!$flag){
            $flag = M('User_Ad')->unWatchNum(Model_User_Ad::AD_TYPE_PUMPING, $activityInfo['id']);
            if(!$flag){
                $flag = M('User_Ad')->unWatchNum(Model_User_Ad::AD_TYPE_PUMPING);
            }
        }
        return $flag;
    }

    /**
     * [pointsRewardRed 目标奖励红点]
     */
    private function pointsRewardRed($activityInfo, $info=[]){
        $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);
        $flag = 0;
        //目标奖励
        $playerPumpingInfo = $this->redis->getPlayerActivityPumping($this->uid, $activityInfo['id'], ['min_score','max_score','score','update_time','times']);
        $playerScore = (int)$playerPumpingInfo['score'];//累计积分
        $playerMaxScore = (int)$playerPumpingInfo['max_score'];//欧皇
        $playerMinScore = (int)$playerPumpingInfo['min_score'];//衰神
        $currentPointsId = $info['points_id'] ?? 0;
        $pointsRewardList = Static_Data::getPointsRewardList(Constant_Param::POINT_REWARD_TYPE_PUMPING, $activityInfo['id']);
        foreach ($pointsRewardList as $pointsRewardId) {
            if($currentPointsId == $pointsRewardId) {
                continue;
            }
            $scoreRewardInfo = Static_Data::getPointsRewardInfo($pointsRewardId);
            //获取领奖记录
            $hasReceived = $this->redis->getPlayerPointsReward($this->uid, $activityInfo['id'], $activityInfo['batch_no'], $pointsRewardId,['create_time']);
            if(empty($hasReceived['create_time'])) {
                if($scoreRewardInfo['num_type'] == self::COUNT_SCORE_TYPE) {//累计积分
                    if($playerScore >= $scoreRewardInfo['num']) {
                        $flag = 1;
                        break;
                    }
                } else if($scoreRewardInfo['num_type'] == self::SCORE_TYPE && empty($scoreRewardInfo['eq_type'])) {//欧皇积分
                    if($playerMaxScore >= $scoreRewardInfo['num']) {
                        $flag = 1;
                        break;
                    }
                } else if($scoreRewardInfo['num_type'] == self::SCORE_TYPE && $scoreRewardInfo['eq_type']==1) {//衰神积分
                    if($playerMinScore <= $scoreRewardInfo['num'] && !empty($playerMinScore)) {
                        $flag = 1;
                        break;
                    }
                }
            }
        }
        return $flag;
    }

    /**
     * [drawNumRed 够抽次红点]
     */
    private function drawNumRed($activityInfo){
        $flag = 0;
        $arg = json_decode($activityInfo['arg'], true);
        if(empty($arg)){
            return $flag;
        }
        //够1抽有红点
        $playerResourceInfo = Redis('Resource')->getById($this->uid, [Constant_HashMap::$resourceDes[$arg['cost_type']]]);
        if($playerResourceInfo[Constant_HashMap::$resourceDes[$arg['cost_type']]] >= $arg['cost_num'][1]){
            $flag = 1;
        }
        return $flag;
    }

    /**
     * [buyTicket 购买资源]
     * @Author: Lvzhaoxing
     * @Time: 2024/9/24   17:59
     */
    public function buyTicket($activityId, $num){
        $this->addLock();
        $activityInfo = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_TYPE_PUMPING);
        $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);
        $arg = json_decode($activityInfo['arg'], true);
        $costType = $arg['cost_type'];
        $costRate = $arg['cost_rate'];
        $exchange = [];
        tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $num*$costRate]], $exchange);
        tt_reward_to_exchange([[$costType, 0, $num]], $exchange);
        M('Common_Tracer')->setArgs(array(3 => $activityId));
        $exchangeResult = M('User_Player')->exchange($exchange);
        return ['exchange'=>$exchangeResult];
    }
}



