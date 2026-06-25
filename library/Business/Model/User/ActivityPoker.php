<?php
//扑克牌跨服投票活动
class Model_User_ActivityPoker extends Model_User_Activity {
    private $redis;
    private $bigServerId;

    const MAX_ROUND = 15;

    public function __construct(){
        parent::__construct();
        $this->redis = Redis('ActivityPoker');
        $this->bigServerId = C('CENTER_CONFIG.server_id');
    }

    /**
     * 获得当前轮次信息
     * @param $activityId
     * @param int $nowTime
     * @return array|mixed
     * @throws Exception
     */
    public function getCurrentRoundInfo($activityId, $nowTime = 0) {
        $result = array();
        if (empty($nowTime)) {
            $nowTime = tt_time();
        }
        $list = Static_Data::getActivityPokerRoundList($activityId);
        //最后一轮
        $lastRound = end($list);
        if (!empty($list)) {
            foreach ($list as $round) {
                $staticRound = Static_Data::getActivityPokerRound($activityId, $round);
                if (empty($staticRound['state'])) {
                    break;
                }
                //未到结束时间 || 未产生结果(后一轮依赖前一轮结果数据) || 最后一轮
                if ($nowTime < $staticRound["end_time"] || $staticRound["state"] < 9 || $staticRound['round'] == $lastRound) {
                    $result = $staticRound;
                    break;
                }
            }
        }
        return $result;
    }

    /**
     * 卡牌投票列表
     * 用于决出扑克牌数字及花色
     * @param $activityId
     * @param int $isFresh:海选是否刷新球员
     * @return array
     * @throws Exception
     */
    public function getPokerList($activityId, $isFresh = 0) {
        $nowTime = tt_time();
        // 判断活动是否合法
        $activityInfo = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_POKER);
        //活动批次号
        $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);
        //判断是否有当前的合法投票配置并获得当前轮数信息
        $pokerInfo = $this->getCurrentRoundInfo($activityId, $nowTime);
        if (empty($pokerInfo["state"])) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $this->addLock();
        $serverGroupStr = M('User_Activity')->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);
        // 扑克牌活动轮数配置时间已到期
        if ($nowTime >= $pokerInfo["start_time"] && $nowTime < $pokerInfo["end_time"]) {
            $canVote = 1;
        } else {
            $canVote = 0;
        }
        //最后一轮已过期，则无免费倒计时
        if (empty($canVote) && $pokerInfo["round"] == self::MAX_ROUND) {
            $remainTime = 0;
        } else {
            // 构建免费投倒计时
            $lastFreeVoteTime = $this->redis->getCachePokerLastVote($activityId, $pokerInfo['round'], $this->uid);
            $remainTime = ($pokerInfo["free_interval"] ) - ($nowTime - $lastFreeVoteTime);
        }
        $cardList = $exchange = array();
        $pokerCards = Static_Data::getActivityPokerCards($activityId);
        //海选 || 正式2套卡库
        if($pokerInfo['round'] == 1){
            $staticCardList = array_keys($pokerCards["audition_cards"]);
        }else{
            $staticCardList = array_keys($pokerCards["cards"]);
        }
        if(empty($staticCardList)){
            E(Constant_Status::CONFIG_ERROR);
        }
        // 已结算
        if ($pokerInfo["state"] >= 9) {
            $sortCards = $pokerInfo["vote_result"];
            if (empty($sortCards)) {
                E(Constant_Status::CONFIG_ERROR);
            }
            if ($pokerInfo["round"] != self::MAX_ROUND) {
                arsort($sortCards);
            }
        } else {
            $sortCards = $this->sortVoteCards($this->uid, $serverGroupStr, $activityId, $activityInfo["batch_no"], $pokerInfo["round"], $isFresh, $exchange);
            if (empty($sortCards)) {
                E(Constant_Status::CONFIG_ERROR);
            }
        }
        // 特殊处理最后一轮 按默认排序
        if ($pokerInfo["round"] == self::MAX_ROUND) {
            $temp = array();
            $i = 0;
            foreach ($staticCardList as $cardId) {
                if (isset($sortCards[$cardId])) {
                    $temp[$cardId] = $sortCards[$cardId];
                    ++$i;
                    if ($i >= 2) {
                        break;
                    }
                }
            }
            $sortCards = $temp;
        }
        $exchangeResult = array();
        if($exchange){
            $exchangeResult = M("User_Player")->exchange($exchange);
        }

        foreach ($sortCards as $cardId => $voteNum) {
            $cardInfo = array();
            $cardInfo['id'] = $cardId;
            $cardInfo["vote_num"] = (int)$voteNum;
            $cardInfo["my_vote_num"] = $this->redis->getPlayerActivityPokerRoundCard($this->uid, $activityId, $pokerInfo["round"],$cardId);
            $cardList[] = $cardInfo;
        }

        $outNum = 0;
        //第一轮 + 海选晋级
        $total = $pokerInfo["round"] == 1?count($pokerCards["audition_cards"]):count($pokerCards["cards"]);
        if($pokerInfo["round"] == 1) {
            $outNum = $total - $pokerInfo["enter_num"];
        }
        if($pokerInfo["round"] == 2) {
            $outNum = $total - 54;
        }
        $freshFree = 0;
        $todayTime = strtotime(date("Ymd"));
        if($pokerInfo['round'] == 1){
            $playerFresh = $this->redis->getPlayerActivityPokerFreshCard($this->uid, $activityId, $pokerInfo['round']);
            if(empty($playerFresh['fresh_time']) || $playerFresh['fresh_time'] < $todayTime){
                if(!$isFresh){
                    $freshFree = 1;
                }
            }
        }
        $costItem = array();
        $hasItemNum = 0;
        if($pokerInfo['cost_type'] == Constant_Param::AWARD_TYPE_ITEM){
            $staticItem = Static_Data::getItemInfo($pokerInfo['cost_item_id']);
            $hasItemNum = M('User_PlayerBag')->getItemNum($pokerInfo['cost_item_id']);
            $costItem =  tt_get_item_info($staticItem);
        }

        $flagList = $this->getPokerFalg($activityId);
        $showActivity = array();
        foreach (array('id','start_time','end_time','title','type', 'image_bg', 'image') as $field){
            $showActivity[$field] = $activityInfo[$field];
        }
        $result = array(
            "activity_id" => $activityId,
            'activity_info'=>$showActivity,
            'detail_activity_id'=>$flagList['detail_activity_id'],
            'gather_activity_id'=>$flagList['gather_activity_id'],
            "start_time" => $pokerInfo["start_time"],
            "end_time" => $pokerInfo["end_time"],
            "round" => $pokerInfo["round"],
            "cost_type" => $pokerInfo["cost_type"],
            'cost_item'=>$costItem,
            'has_item'=>$hasItemNum,
            "cost" => $pokerInfo["cost"],
            'fresh_free' => $freshFree,
            "fresh_cost_type" => $pokerInfo["fresh_cost_type"],
            "fresh_cost_num" => $pokerInfo["fresh_cost_num"],
            // 免费剩余时间，0为可以免费抽了
            "remain_time" => $remainTime < 0 ? 0 : $remainTime,
            // 赛季展示信息
            "season" => $pokerCards["title"],
            // 是否可以投注
            "can_vote" => $canVote,
            "notice" => $this->redis->getCenterActivityPokerNotice($activityId, $activityInfo['batch_no'], $serverGroupStr, $pokerInfo["round"]),
            // 本期扑克图片存放目录
            "poker_image_dir" => $pokerCards["poker_image_dir"],
            // 卡牌列表
            "card_list" => $cardList,
            // 淘汰卡牌数
            "out_num" => $outNum,
            'card_type'=>!empty($pokerCards['card_type'])?$pokerCards['card_type']:0,
            'exchange' => $exchangeResult,
            'state'=>$pokerInfo['state'],
            'poker_num'=>$pokerInfo['poker_num'],
            'player_round_num'=>$this->redis->getPlayerActivityPokerRoundNum($this->uid, $activityId, $pokerInfo['round']),
            'round_flag'=>$flagList['round_flag'],
            'charge_flag'=>$flagList['charge_flag'],
            'task_flag'=>$flagList['task_flag'],
            'month_card_flag'=>$flagList['month_card_flag'],
            'gift_flag'=>$flagList['gift_flag'],
            'gather_flag'=>$flagList['gather_flag'],
            'collect_flag'=>$flagList['collect_flag'],
        );
        $roundTotal = count($cardList);
        if ($pokerInfo["round"] == 1) {
            $result["out_title"] = ($pokerInfo["enter_num"] + 1) . "～" . count($pokerCards["audition_cards"]);
            $result["in_title"] = "1～" . $pokerInfo["enter_num"];
        }else if($pokerInfo["round"] == 2){
            $num = $total - 54;
            $result["out_title"] = ($roundTotal - $num - 3) . "～" . $roundTotal;
            $result["in_title"] = "1～" . ($roundTotal - $outNum - 4);
        } else if ($pokerInfo["round"] > 2 && $pokerInfo["round"] < self::MAX_ROUND) {
            $result["out_title"] = ($roundTotal - 3) . "～" . $roundTotal;
            $result["in_title"] = "1～" . ($roundTotal - 4);
        }
        return $result;
    }

    /**
     * 获取活动详情
     * @param $activityId
     * @return array
     */
    public function getPokerActivityInfo($activityId){
        $showActivity = array();
        $activityInfo = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_POKER);
        foreach (array('id','start_time','end_time','title','type', 'image_bg', 'image','content') as $field){
            $showActivity[$field] = $activityInfo[$field];
        }
        $result = array(
            'activity_info'=>$showActivity,
        );
        return $result;
    }

    /**
     * 扑克牌红点
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function getPokerFalg($activityId){
        $nowTime = tt_time();
        $activityRow = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityRow)){
            return array();
        }
        if (empty($activityRow["state"])) {
            return array();
        }
        if ($nowTime < $activityRow["start_time"]) {
            return array();
        }
        if ($nowTime > $activityRow["end_time"]) {
            return array();
        }
        //投票奖励红点
        $roundFlag = 0;
        $pokerInfo = $this->getCurrentRoundInfo($activityId, $nowTime);
        for($checkRound =1; $checkRound <= $pokerInfo["round"]; $checkRound ++){
            foreach (array(1,2) as $type){
                $roundFlag = $this->getRoundRewardList($activityId , $checkRound, $type, 1);
                if($roundFlag){
                    $roundFlag = $checkRound.":".$type;
                    break 2;
                }
            }
        }
        list($detailActivityId, $gatherActivityId) = $this->getDetailActivityId($activityId);
        $chargeFlag = $taskFlag = $gatherFlag = 0;
        if($detailActivityId){
            //1=是每日任务 2=充值
            $activityGroup = 0;
            $taskFlag = M("User_Activity")->getActivityFlag($detailActivityId, $activityGroup, 0, 1);
            $chargeFlag = M("User_Activity")->getActivityFlag($detailActivityId, $activityGroup, 0, 2);
        }
        //收集奖励
        if($gatherActivityId){
            $gatherActivity = $this->getActivityInfo($gatherActivityId);
            $gatherFlag = M('User_ActivityGather')->getGatherRed($gatherActivity, array());
        }
        $result = array(
            'detail_activity_id'=>$detailActivityId,
            'gather_activity_id'=>$gatherActivityId,
            'round_flag'=>$roundFlag,
            'charge_flag'=>$chargeFlag,
            'task_flag'=>$taskFlag,
            'month_card_flag'=>M("User_MonthCard")->getMonthCardFlag($activityId),
            'gift_flag'=>M("User_ActivityGift")->getFreeGiftFlag($activityId),
            'gather_flag'=> $gatherFlag,
            'collect_flag'=>$this->pokerCollectList($activityId, 1),
        );
        return $result;
    }

    /**
     * 获取子活动id
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function getDetailActivityId($activityId){
        $nowTime = tt_time();
        $detailActivityId = $gatherActivityId = 0;
        $subList = Static_Data::getActivitySubList($activityId);
        if($subList){
            foreach ($subList as $subRow){
                $subActivity =  Static_Data::getServerActivityInfo($this->serverId, $subRow['id']);
                if(!empty($subActivity['state']) && $nowTime >= $subActivity['start_time'] && $nowTime < $subActivity['end_time']){
                    if(!$detailActivityId && $subRow['type'] == 0){
                        $detailActivityId = $subRow['id'];
                    }

                    if(!$gatherActivityId && $subRow['type'] == Constant_Param::ACTIVITY_GATHER){
                        $gatherActivityId = $subRow['id'];
                    }
                    if(!empty($detailActivityId) && !empty($gatherActivityId)){
                        break;
                    }
                }
            }
        }
        return array($detailActivityId, $gatherActivityId);
    }

    /**
     * 获得指定轮次投票的全部卡牌
     * @param $serverGroupStr
     * @param $activityId
     * @param $staticCards
     * @param $batchNo
     * @param $round
     * @return array|mixed
     * @throws Exception
     */
    public function getCurrentRemainCards($playerId, $serverGroupStr, $activityId, $staticCards, $batchNo, $round, $isFresh = 0, &$exchange = array()) {
        if ($round <= 1) { // 第一轮
            if($playerId){
                $pokerInfo = Static_Data::getActivityPokerRound($activityId, $round);
                $expireSeconds = $pokerInfo['end_time'] + 86400 * 3  - tt_time();
                $playerFresh = $this->redis->getPlayerActivityPokerFreshCard($playerId, $activityId, $round);
                $roundCards = !empty($playerFresh['list'])?$playerFresh['list']:array();
                if($isFresh){
                    //投票已截至，无需刷新
                    if(tt_time() >= $pokerInfo['end_time']){
                        E(Constant_Status::ACTIVITY_ROUND_END);
                    }
                    if(!empty($roundCards)){
                        $todayTime = strtotime(date("Ymd"));
                        //每日首次免费
                        if(!empty($playerFresh['fresh_time']) && $playerFresh['fresh_time'] >= $todayTime){
                            tt_cost_to_exchange(array(array($pokerInfo['fresh_cost_type'], 0, $pokerInfo['fresh_cost_num'])), $exchange);
                        }
                        $roundCards = array();
                    }else{
                        //无需刷新
                        E(Constant_Status::PARAM_ERROR);
                    }
                }
                if(empty($roundCards)){
                    $roundCards = $this->getFreshVoteMemberList($activityId, $batchNo, $round, $serverGroupStr);
                    if(count($roundCards) != 2){
                        E(Constant_Status::DATA_EXCEPTION);
                    }
                    $freshData = array(
                        'list' => json_encode($roundCards),
                        'is_fresh'=>$isFresh,
                        'is_delete'=>0,
                    );
                    if($isFresh){
                        $freshData['fresh_time'] = tt_time();
                    }
                    $this->redis->setPlayerActivityPokerFreshCard($playerId, $activityId, $round, $freshData, $this->playerExpireTime);
                }
            }else{
                //本轮全部卡牌
                $roundCards = $staticCards;
            }
            if($roundCards){
                foreach ($roundCards as $staticCardId){
                    $result[$staticCardId] = $staticCardId;
                }
            }
        }else {
            //本轮全部卡牌
            $result = Static_Data::getActivityPokerRoundCards($activityId, $round);
        }
        return $result;
    }

    /**
     * 海选刷新球员
     * @param $activityId
     * @param $round
     * @param $serverGroupStr
     * @return array
     * @throws Exception
     */
    public function getFreshVoteMemberList($activityId, $batchNo, $round, $serverGroupStr){
        $allFreshList = $this->redis->getAuditionMemberFresh($activityId, $batchNo, $round, $serverGroupStr);
        $maxFreshScore = current($allFreshList);
        $memberList = array();
        $pokerCards = Static_Data::getActivityPokerCards($activityId);
        //刷新权重 = 全服最大刷新次数 - 当前卡牌刷新次数
        foreach ($pokerCards['audition_cards'] as $cardId =>$cardImg){
            $freshScore = !empty($allFreshList[$cardId])?$allFreshList[$cardId]:0;
            $weight = $freshScore >= $maxFreshScore ?1:$maxFreshScore - $freshScore;
            $memberList[$cardId] = $weight;
        }
        $result = array();
        if(empty($memberList)){
            return $result;
        }
        while(count($result) < 2){
            $memberId = tt_random_by_weight($memberList);
            if($memberId <= 0){
                break;
            }
            //球员不能重复
            if(!in_array($memberId , $result)){
                $result[] = $memberId;
            }
            if(count($result) >= 2){
                break;
            }
        }
        return $result;
    }

    /**
     * 全服卡牌投票排序
     * @param $activityId
     * @param $staticCards
     * @param $batchNo
     * @param $round
     * @return array
     * @throws Exception
     */
    public function sortVoteCards($playerId, $serverGroupStr, $activityId, $batchNo, $round, $isFresh = 0, &$exchange = array()) {
        $pokerCards = Static_Data::getActivityPokerCards($activityId);
        $staticCards = $round == 1?array_keys($pokerCards["audition_cards"]):array_keys($pokerCards["cards"]);
        $serverCardVoteMap = $this->redis->getCenterPokerRoundCardList($activityId, $serverGroupStr, $batchNo, $round);// 取全服卡牌投票数
        $currentCards = $this->getCurrentRemainCards($playerId, $serverGroupStr, $activityId, $staticCards, $batchNo, $round, $isFresh, $exchange); // 当前轮次卡牌
        // 排序： 投票数 + 卡牌战力 +配置默认排序。投票数倒序，相同票数按战力， 最后默认排序
        $sortCards = array();
        foreach ($staticCards as $index => $cardId) {
            if (isset($currentCards[$cardId])) {
                if ($pokerCards['card_type'] == Constant_Param::COMMON_CARD_TYPE){
                    $staticCard = Static_Data::getCardInfo($cardId);
                }else{
                    $staticCard = Static_Data::getCoachCardInfo($cardId);
                }
                $sortCards[$cardId] = round((isset($serverCardVoteMap[$cardId]) ? $serverCardVoteMap[$cardId] : 0) + (0.01 * ($staticCard['ability'])), 2);
            }
        }
        //倒序
        arsort($sortCards);
        return $sortCards;
    }

    /**
     * 卡牌投票
     * 用于决出扑克牌数字及花色
     * 1、每次投票 限制次数上限 海选单次最多投票100票
       2、每次投票 投票双方一起扣除权重 如果投100票 就是一起扣100权重
     * @param $id
     * @param $cardId
     * @param $num
     * @return array|int|mixed
     * @throws Exception
     */
    public function poker($activityId, $round, $cardId, $num) {
        $this->addLock();
        $nowTime = tt_time();
        // 验证提交参数
        if (empty($num) || !tt_is_int($num) || $num <= 0) {
            E(Constant_Status::PARAM_ERROR);
        } else if ($round == 1 && $num > 100) {
            //海选单次最多100票
            E(Constant_Status::PARAM_ERROR);
        }
        $pokerInfo = Static_Data::getActivityPokerRound($activityId, $round);
        if (empty($pokerInfo["state"])) {
            E(Constant_Status::ACTIVITY_HAS_END);
        } else if ($nowTime < $pokerInfo["start_time"]) {
            E(Constant_Status::ACTIVITY_NOT_BEGIN);
        } else if ($nowTime >= $pokerInfo["end_time"]) {
            // 本轮已结束
            E(Constant_Status::ACTIVITY_ROUND_END);
        }else if ($pokerInfo["state"] >= 9) {
            // 本轮已结算
            E(Constant_Status::ACTIVITY_ROUND_END);
        }
        $activityInfo = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_POKER);
        $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);
        $serverGroupStr = M('User_Activity')->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);
        $expireSeconds = $activityInfo['reward_end_time'] + 86400 * 7 - $nowTime;
        $pokerCards = Static_Data::getActivityPokerCards($activityId);
        $playerAuditionCards = array();
        if($round == 1){
            $playerFresh = $this->redis->getPlayerActivityPokerFreshCard($this->uid, $activityId, $round);
            $playerAuditionCards = !empty($playerFresh['list'])?$playerFresh['list']:array();
            //海选：只能投玩家刷新出来的卡牌
            if(empty($playerAuditionCards) || count($playerAuditionCards) != 2 || !in_array($cardId, $playerAuditionCards)){
                E(Constant_Status::PARAM_ERROR);
            }
        }
        $currentCards = $this->sortVoteCards($this->uid, $serverGroupStr, $activityInfo["id"], $activityInfo["batch_no"], $round);
        if($round == 1){
            if (!isset($pokerCards["audition_cards"][$cardId])) {
                E(Constant_Status::PARAM_ERROR);
            }
        }else{
            if (!isset($pokerCards["cards"][$cardId])) {
                E(Constant_Status::PARAM_ERROR);
            }
        }
        if (!isset($currentCards[$cardId])) {
            E(Constant_Status::PARAM_ERROR);
        }
        //获得玩家上一次免费投票时间
        $lastFreeVoteTime = $this->redis->getCachePokerLastVote($activityId, $round, $this->uid);
        $exchange = array();
        // 投票奖励
        $rewardDetail = Static_Data::getRewardDetailInfo($pokerInfo["reward_detail_id"]);
        // 免费
        if (!empty($pokerInfo['free_interval']) && (empty($lastFreeVoteTime) || ($nowTime - $lastFreeVoteTime) >= ($pokerInfo['free_interval']))) {
            //免费只能投一票
            $num = 1;
            $cost = 0;
            tt_reward_to_exchange($rewardDetail["awards"], $exchange, $num);
            // 设置免费倒计时起始时间
            $lastFreeVoteTime = $nowTime;
            $this->redis->setCachePokerLastVote($activityId, $round, $this->uid, $nowTime, $expireSeconds);
        } else { // 扣除投票资源
            tt_reward_to_exchange($rewardDetail["awards"], $exchange, $num);
            $cost = $pokerInfo["cost"];
            tt_cost_to_exchange(array(array($pokerInfo["cost_type"], $pokerInfo["cost_item_id"], $pokerInfo["cost"])), $exchange, $num);
        }
        // 写入投票数量 投票卡牌id 扑克活动轮次id(关联表activity_poker) 活动id 期数 轮数
        M("Common_Tracer")->trace(Model_Common_Tracer::ACTIVITY_POKER_VOTE, $this->uid , $num, $cardId,
            array($activityId, $round, $pokerInfo["cost_type"], $pokerInfo["cost_item_id"], $num * $cost));
        $result = array();
        //玩家单轮已投票数
        $playerRoundVoteNum = $this->redis->getPlayerActivityPokerRoundNum($this->uid, $activityId, $pokerInfo['round']);
        $addScore = tt_rank_decimal($nowTime);
        //单轮玩家投票排序规则： 票数 + 时间
        $playerCenterTotalNum = $playerRoundVoteNum + $num + $addScore;
        $centerPlayerIdStr = tt_create_rkey(array($this->bigServerId, $this->uid));
        //跨服投票数据++
        $this->redis->centerPokerRoundVote($this->serverId, $activityId, $serverGroupStr, $activityInfo['batch_no'], $round, $cardId, $num, $centerPlayerIdStr, $playerCenterTotalNum, $expireSeconds);
        //本服增加玩家投票计数
        $playerRoundNewVoteNum = $playerRoundVoteNum + $num + $addScore;
        $this->redis->incrPokerRoundPlayerCardVoteNum($this->serverId, $activityId, $activityInfo['batch_no'], $round, $this->uid, $cardId, $num, $playerRoundNewVoteNum, $nowTime, $this->playerExpireTime);
        // 上公告
        if ($pokerInfo["show_num"] > 0 && $num >= $pokerInfo["show_num"]) {
            $userInfo = Redis("Player")->getPlayerById($this->uid, array("player_name"));
            $cardInfo = Static_Data::getCardInfo($cardId);
            $this->redis->addCenterActivityPokerNotice($activityId, $activityInfo['batch_no'], $serverGroupStr, $round, $userInfo["player_name"], $cardInfo["name"], $num);
        }

        $exchangeResult = M("User_Player")->exchange($exchange);
        $result['exchange'] = $exchangeResult;
        //保存跨服玩家信息
        $playerInfo = $this->getPlayerInfo($this->uid);
        $this->redis->setCenterPlayerInfo($centerPlayerIdStr, $playerInfo, $expireSeconds);
        //删除上次缓存
        if($round == 1){
            $freshData = array(
                'list'=>'',
                'is_fresh'=>0,
                'is_delete'=>1,
            );
            $this->redis->setPlayerActivityPokerFreshCard($this->uid, $activityId, $round, $freshData , $this->playerExpireTime);

            //球员刷新次数++（无论是系统刷新还是玩家手动刷新）
            foreach($playerAuditionCards as $freshCardId){
                //每次投票 投票双方一起扣除权重 如果投100票 就是一起扣100权重
                $this->redis->addAuditionMemberFresh($activityId, $activityInfo['batch_no'], $round,  $serverGroupStr, $freshCardId, $num, $expireSeconds);
            }
        }
        if ($pokerInfo["round"] == self::MAX_ROUND) {
            // 扑克牌活动轮数配置时间已到期
            if ($nowTime >= $pokerInfo["start_time"] && $nowTime < $pokerInfo["end_time"]) {
                $canVote = 1;
                $remainTime = ($pokerInfo['free_interval']) - ($nowTime - $lastFreeVoteTime);
                $result["remain_time"] = $remainTime < 0 ? 0 : $remainTime; // 免费剩余时间，0为可以免费抽了;
            } else {
                $canVote = 0;
                $result["remain_time"] = 0;
            }
            $result["can_vote"] = $canVote;
            $result["notice"] = $this->redis->getCenterActivityPokerNotice($activityId, $activityInfo['batch_no'], $serverGroupStr, $round);
            $result["card_id"] = $cardId;
            $myVoteNum = $this->redis->getPlayerActivityPokerRoundCard($this->uid, $activityId,$pokerInfo["round"],$cardId);
            $result["my_vote_num"] = $myVoteNum + $num;
        }
        return $result;
    }

    /**
     * 跨服玩家信息
     * @param int $playerId
     * @return mixed
     */
    public function getPlayerInfo($playerId = 0){
        if(empty($playerId)){
            $playerId = $this->uid;
        }
        return M('User_Player')->showBasePlayerInfo($playerId);
    }


    /**
     * 卡牌投票结果
     * 查看决出的扑克牌
     * @param $activityId
     * @param $round
     * @return int
     * @throws Exception
     */
    public function pokerResult($activityId, $round) {
        $pokerInfo = Static_Data::getActivityPokerRound($activityId, $round);
        if (empty($pokerInfo)) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $pokerCards = Static_Data::getActivityPokerCards($activityId);
        if(empty($pokerCards['card_type'])){
            $pokerCards['card_type'] = 0;
        }
        $result["state"] = $pokerInfo["state"];
        $result["round"] = $pokerInfo["round"];
        $result["season"] = $pokerCards["title"];
        $result["poker_image_dir"] = $pokerCards["poker_image_dir"];
        $result['card_type'] = $pokerCards['card_type'];
        $result['activity_id'] = $activityId;

        $result["result"] = array();
        if (!empty($pokerInfo["result"])) {
            foreach ($pokerInfo["result"] as $cardId) {
                if ($pokerCards['card_type'] == Constant_Param::COMMON_CARD_TYPE){
                    $cardInfo = Static_Data::getCardInfo($cardId);
                }else{
                    $cardInfo = Static_Data::getCoachCardInfo($cardId);
                }

                $c = array(
                    'id'=>$cardId,
                    'image'=> $round ==1?$pokerCards["audition_cards"][$cardId]:$pokerCards["cards"][$cardId],
                    'poker_num'=>!empty($cardInfo['poker_num'])?$cardInfo['poker_num']:0,
                    'poker_suit'=>!empty($cardInfo['poker_suit'])?$cardInfo['poker_suit']:0,
                );
                $result["result"][] = $c;
            }
        }
        return $result;
    }

    /**
     * 卡牌投票结果
     * 查看决出的扑克牌
     * @param $activityId
     * @param $round
     * @return array|int
     * @throws Exception
     */
    public function getPokerResultDetail($activityId, $round) {
        $pokerInfo = Static_Data::getActivityPokerRound($activityId, $round);
        if (empty($pokerInfo)) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        // 判断活动是否合法
        $activityInfo = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_POKER);
        $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);
        $serverGroupStr = M('User_Activity')->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);
        $pokerCards = Static_Data::getActivityPokerCards($activityId);
        $result["round"] = (int)$pokerInfo["round"];
        $result["state"] = (int)$pokerInfo["state"];
        $result["season"] = $pokerCards["title"];
        $result["poker_image_dir"] = $pokerCards["poker_image_dir"];

        $result["result"] = array();
        if (empty($pokerInfo["vote_result"])) { // 还未结算，从即时数据获取
            $voteResult = $this->sortVoteCards(0, $serverGroupStr, $activityId, $activityInfo["batch_no"], $round);
        } else {
            $voteResult = $pokerInfo["vote_result"];
            arsort($voteResult);
        }
        $outNum = 0;
        //第一轮 + 海选晋级
        if($pokerInfo["round"] == 1) {
            $outNum = count($pokerCards["audition_cards"]) - $pokerInfo['enter_num'];
        }
        if($pokerInfo["round"] == 2) {
            $total = count($pokerCards["cards"]) ;
            $outNum = $total - 54;
        }
        $result["total"] = 0;
        $result["out_num"] = $outNum;
        $rank = 0;
        $i = 0;
        foreach ($voteResult as $cardId => $sortVote) {
            $voteNum = (int)$sortVote;
            $result["total"] += $voteNum;
            $result["result"][] = array(
                "rank"      => ++$rank,
                "card_id"   => $cardId,
                "score"     => $voteNum,
                "card_type" => $pokerCards["card_type"],
            );
            ++$i;
        }
        return $result;
    }

    /**
     * 卡牌全服投票奖励
     * @param $activityId
     * @return mixed
     * @throws Exception
     */
    public function pokerGlobalReward($activityId, $round) {
        // 判断活动是否合法
        $activityInfo = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_POKER);
        $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);
        $staticRankRewardList = Static_Data::getRankRewardListByExtra(Constant_Param::RANK_REWARD_TYPE_ACTIVITY_POKER, $activityId, $round);
        if(empty($staticRankRewardList)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $list = array();
        foreach ($staticRankRewardList as $minRank =>$info){
            $message = Static_Data::getMessageById($info['message_id']);
            $rewardDetail = Static_Data::getRewardDetailInfo($message['reward_detail_id']);
            $list[] = array(
                'min_rank'=>$info['min_rank'],
                'max_rank'=>$info['max_rank'],
                'limit_num'=>$info['limit_num'],
                'reward_list' => tt_get_view_rewards($rewardDetail['awards']),
            );
        }
        $result = array(
            'list'=>$list,
        );
        return $result;
    }

    /**
     * 全服投票排行榜（分页）
     * @param $activityId
     * @param $round
     * @return array
     * @throws Exception
     */
    public function getGlobalRank($activityId, $round, $pageCount, $lastIndexRank = 0) {
        $nowTime = tt_time();
        //判断活动是否合法
        $activityInfo = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_POKER);
        $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);
        $serverGroupStr = M('User_Activity')->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);
        $staticPokerInfo = Static_Data::getActivityPokerRound($activityId, $round);
        if(empty($staticPokerInfo)) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $staticRankRewardList = Static_Data::getRankRewardListByExtra(Constant_Param::RANK_REWARD_TYPE_ACTIVITY_POKER, $activityId, $round);
        if(empty($staticRankRewardList)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $scoreLimits = array();
        $maxRank = $rankMinScore = 0;
        foreach ($staticRankRewardList as $rankReward) {
            $message = Static_Data::getMessageById($rankReward['message_id']);
            $rewardDetail = Static_Data::getRewardDetailInfo($message['reward_detail_id']);
            if($rankReward['max_rank'] > $maxRank) {
                $maxRank = $rankReward['max_rank'];
            }
            if(!$rankMinScore || $rankReward['limit_num'] < $rankMinScore){
                $rankMinScore = $rankReward['limit_num'];
            }
            for($i = $rankReward['min_rank']; $i <= $rankReward['max_rank']; $i++) {
                $rankRewardList[$i] = ['rewards' => $rewardDetail, 'message_id'=>$rankReward['message_id']];
                if(empty($scoreLimits[$i]) && !empty($rankReward['limit_num'])) {
                    $scoreLimits[$i] = $rankReward['limit_num'];
                }
            }
        }
        if(empty($maxRank)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $centerMyStr = tt_create_rkey(array($this->bigServerId, $this->uid));
        //跨服单轮玩家消耗排行榜
        $rankList = $backRankList = $this->redis->getCenterPokerRoundPlayerVoteList($activityId, $serverGroupStr, $activityInfo['batch_no'], $round, $maxRank -1);
        $list = $rankPlayerList = $playerRankList = [];
        $playerRank = 0;
        $isLastPage = 1;
        $lastRank = 0;
        foreach ($rankRewardList as $rank => $rankReward) {
            $intScore = $scoreLimits[$rank] ;
            $minScore = $scoreLimits[$rank];
            $currentScore = $rankList ? (int)current($rankList) : 0;
            if($currentScore >= $minScore) {
                foreach ($rankList as $playerStr => $score) {
                    $playerRankList[$playerStr] = $rank;
                    $rankPlayerList[$rank] = $playerStr;
                    unset($rankList[$playerStr]);
                    if($playerStr == $centerMyStr){
                        $playerRank = $rank;
                    }
                    break;
                }
            }
            if($rank <= $lastIndexRank){
                continue;
            }
            if(count($list) < $pageCount){
                $list[] = [
                    'score' => $intScore,
                    'rank' => $rank,
                ];
                $lastRank = $rank;
            }else{
                $isLastPage = 0;
            }
        }
        foreach ($list as &$item) {
            $itemPlayerInfo = [];
            if (!empty($rankPlayerList[$item['rank']])) {
                $playerIdStr = $rankPlayerList[$item['rank']];
                //玩家信息列表
                $itemPlayerInfo = $this->redis->getCenterPlayerInfo($playerIdStr);
                $itemPlayerInfo['is_self'] = 0;
                $itemPlayerInfo['score'] = !empty($backRankList[$playerIdStr])?(int)$backRankList[$playerIdStr]:0;
                if($playerIdStr == $centerMyStr){
                    $playerRank = $item['rank'];
                    $itemPlayerInfo['is_self'] = 1;
                }
            }
            $item['player_info'] = $itemPlayerInfo;
        }
        //获取当前玩家的排名
        $playerScore = $this->redis->getPlayerActivityPokerRoundNum($this->uid, $activityId, $round);
        $playerInfo = $this->getPlayerInfo($this->uid);
        $myRank = array(
            'player_info' => $playerInfo,
            'rank' => $playerRank,
            'score' => $playerScore,
        );
        $showActivity = array();
        foreach (array('id','start_time','end_time','title','type') as $field){
            $showActivity[$field] = $activityInfo[$field];
        }
        $result = array(
            'rank_list' => $list,
            'my' => $myRank,
            'min_score' => $minScore,
            'rank_num' => $maxRank,
            'last_index_id'=>$lastRank,
            'is_last_page'=>$isLastPage,
            'activity_info'=>$showActivity,

        );
        return $result;
    }

    /**
     * 单轮奖励
     * @param $activityId
     * @param $round
     * @param $type：1=本轮 2=个人
     * @return array
     * @throws Exception
     */
    public function getRoundRewardList($activityId, $round, $type, $flag = 0){
        $activityInfo = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_POKER);
        $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);
        $roundRewardIds = Static_Data::getActivityPokerRoundReward($activityId, $round, $type);
        if(empty($roundRewardIds)){
            if($flag){
                return 0;
            }
            E(Constant_Status::CONFIG_ERROR);
        }
        $list = array();
        $playerRound = $this->redis->getPlayerActivityPokerRound($this->uid, $activityId, $round);
        $rewardField = $type ==1?"reward_round_list":"reward_personal_list";
        $rewardList = $playerRound[$rewardField];
        //玩家单轮总消耗
        $playerRoundScore = !empty($playerRound['num'])?$playerRound['num']:0;
        //全服总消耗
        $allScore = 0;
        if($type == 1){
            $serverGroupStr = M('User_Activity')->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);
            $allList = $this->redis->getCenterServerConsumeList($activityId, $serverGroupStr, $activityInfo['batch_no'], $round);
            $allScore = array_sum($allList);
        }
        foreach ($roundRewardIds as $id){
            $roundRewardInfo = Static_Data::getActivityPokerRoundRewardById($id);
            if(empty($roundRewardInfo['state']) || $roundRewardInfo['type'] != $type){
                continue;
            }
            $rankReward = Static_Data::getRewardDetailInfo($roundRewardInfo["reward_detail_id"]);// 排名奖励
            $roundRewardInfo["rank_reward"] = tt_get_view_rewards($rankReward['awards']);
            $playerState = 0;
            if(isset($rewardList[$id])){
                $playerState = 2;
            }else if($allScore >= $roundRewardInfo['need_server_num'] && $playerRoundScore >= $roundRewardInfo['need_player_num']){
                $playerState = 1;
                if($flag){
                    return 1;
                }
            }
            $roundRewardInfo['player_state'] = $playerState;
            $list[] = $roundRewardInfo;
        }
        if($flag){
            return 0;
        }
        $result = array(
            'list'=>$list,
            'all_score'=>$allScore,
            'player_score'=>$playerRoundScore,
        );
        return $result;
    }

    /**
     * 领取本轮||个人奖励
     * @param $id
     * @return array
     * @throws Exception
     */
    public function receiveRoundReward($id){
        $this->addLock();
        $roundRewardInfo = Static_Data::getActivityPokerRoundRewardById($id);
        if(empty($roundRewardInfo['state']) || empty($roundRewardInfo['activity_id']) || empty($roundRewardInfo['round']) || empty($roundRewardInfo["reward_detail_id"])){
            E(Constant_Status::PARAM_ERROR);
        }
        $activityId = $roundRewardInfo['activity_id'];
        $round = $roundRewardInfo['round'];
        $activityInfo = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_POKER);
        $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);
        $playerRound = $this->redis->getPlayerActivityPokerRound($this->uid, $activityId, $round);
        $rewardField = $roundRewardInfo['type'] ==1?"reward_round_list":"reward_personal_list";
        $rewardList = $playerRound[$rewardField];
        //已领取该奖励
        if(isset($rewardList[$id])){
            E(Constant_Status::ACTIVITY_REWARD_RECEIVED);
        }
        //玩家单轮总消耗
        $playerRoundScore = $this->redis->getPlayerActivityPokerRoundNum($this->uid, $activityId, $round);
        //全服总消耗
        $allScore = 0;
        if($roundRewardInfo['type'] == 1){
            $serverGroupStr = M('User_Activity')->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);
            $allList = $this->redis->getCenterServerConsumeList($activityId, $serverGroupStr, $activityInfo['batch_no'], $round);
            $allScore = array_sum($allList);
        }
        //不满足领奖条件
        if($allScore < $roundRewardInfo['need_server_num'] || $playerRoundScore < $roundRewardInfo['need_player_num']){
            E(Constant_Status::ACTIVITY_NOT_ENOUGH);
        }
        $nowTime = tt_time();
        $exchange = array();
        $rewardDetail = Static_Data::getRewardDetailInfo($roundRewardInfo["reward_detail_id"]); // 投票奖励
        tt_reward_to_exchange($rewardDetail["awards"], $exchange);
        $exchangeResult = M("User_Player")->exchange($exchange);
        $rewardList[$id] = $id;
        $this->redis->setPlayerActivityPokerRound($this->uid, $activityId, $round, array($rewardField =>json_encode($rewardList)), $this->playerExpireTime);
        $result = array(
            'exchange'=>$exchangeResult,
        );
        return $result;
    }

    /**
     * 每轮扑克牌结果结算
     * need check:活动结束时间 在 最后一轮结束时间之后
     * @return bool
     * @throws Exception
     */
    public function cronActivityRoundFinish() {
        $openServerList = Static_Data::getOpenServerList();
        if(empty($openServerList)){
            return false;
        }
        $nowTime = tt_time();
        //第几号数据库,同一个数据库 只要一个服执行更新DB操作，其他服只重置本服缓存
        $staticDbNo = C("MYSQL.STATIC.dbname");
        foreach ($openServerList as $openServer) {
            $serverId = $openServer['id'];
            $typeActivityList = Static_Data::getTypeActivityListRewardEndTime($serverId, Constant_Param::ACTIVITY_POKER);
            if(empty($typeActivityList)){
                continue;
            }
            //服务器加锁
            $serverCronLockKey = tt_create_rkey(array('LOCK:CRON_FINISH_ACTIVITY_POKER_ROUND', $serverId));
            $serCronLockResult = $this->addLock($serverCronLockKey, 300 , false);
            if(!$serCronLockResult){
                continue;
            }
            foreach ($typeActivityList as $typeActivity){
                $activityId = $typeActivity['id'];
                $activityInfo = Static_Data::getServerActivityInfo($serverId, $activityId);
                $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);
                $expireSeconds = $activityInfo['reward_end_time'] + 86400 * 7 - $nowTime;
                if(empty($activityInfo['state']) || $nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time']){
                    continue;
                }
                $pokerList = Static_Data::getActivityPokerRoundList($activityId);
                if(empty($pokerList)){
                    continue;
                }
                foreach ($pokerList as $pokerRound) {
                    Redis()->clear();
                    $pokerInfo = Static_Data::getActivityPokerRound($activityId, $pokerRound);
                    //还没结束
                    if(empty($pokerInfo['state']) || $nowTime < $pokerInfo['end_time']) {
                        continue;
                    }
                    //已经结算
                    if($pokerInfo['state'] >= 9) {
                        //本服还未结算
                        $serverFinish = $this->redis->getPokerRoundFinishServer($activityId, $pokerRound, $serverId);
                        if(!$serverFinish){
                            //结算排名发奖
                            $this->redis->triggerFinishActivityPokerRound($activityId, $pokerRound, $serverId);
                            Redis()->commitMulti();
                        }
                        continue;
                    }
                    $pokerCards = Static_Data::getActivityPokerCards($activityId);
                    if(empty($pokerCards['cards']) || empty($pokerCards['audition_cards'])){
                        continue;
                    }
                    $serverGroupStr = M('User_Activity')->getActivityServerGroupId($activityInfo['server_group_ids'], $serverId);
                    //已结束 未结算
                    //读数据库 看是否已结算
                    $dbPokerInfo = Static_DbData::getActivityPokerRound($activityId, $pokerRound);
                    if(empty($dbPokerInfo['state'])){
                        continue;
                    }
                    if($dbPokerInfo['state'] >= 9){
                        //重置本服缓存
                        //同一服务器分组 同一staticDB 需要抢重置缓存锁
                        $crossResetDbLockKey = tt_create_rkey(array('RESET_LOCK:ACTIVITY_POKER_ROUND_RESET', $serverGroupStr, $staticDbNo, $activityId, $activityInfo['batch_no'], $pokerInfo["round"]));
                        $lockReset = $this->addLock($crossResetDbLockKey, 60, false);
                        if($lockReset){
                            Static_ResetData::activityPoker($activityId, $pokerRound);
                        }
                    }else{
                        //同一服务器分组 同一staticDB 需要抢结算锁
                        $crossFinishLockKey = tt_create_rkey(array('CENTER_LOCK:ACTIVITY_POKER_ROUND_FINISH', $serverGroupStr, $staticDbNo, $activityId, $activityInfo['batch_no'], $pokerInfo["round"]));
                        $lockResult = Redis()->addCrossLock($crossFinishLockKey, 86400 * 7, false);
                        if(!$lockResult) {
                            continue;
                        }
                        try{
                            $sortCards = $this->sortVoteCards(0, $serverGroupStr, $activityId, $activityInfo['batch_no'], $pokerInfo["round"]);
                            if(empty($sortCards)){
                                continue;
                            }
                        }catch (Exception $e) {
                            continue;
                        }

                        //4种花色
                        $suit = 4;
                        $outCards = $resultCards = $enterNextResult = array();
                        //晋级下一轮卡牌
                        if(!empty($pokerInfo['enter_num'])){
                            $enterNextCards = array_slice($sortCards, 0, $pokerInfo['enter_num'], true);
                            $enterNextResult = array_keys($enterNextCards);
                        }
                        if($pokerInfo["round"] == 1){
                            //活动先定义54张入围卡牌，然后再从35张其他卡牌中进行海选，海选入围的4张卡将和第一轮卡牌同时出场
                            $numCards = array_slice($sortCards, 0, $pokerInfo['enter_num'], true);
                        }else if($pokerInfo["round"] != self::MAX_ROUND){
                            //淘汰卡牌(淘汰 + 当选花色卡牌)
                            $outCards = array_slice($sortCards, $pokerInfo['enter_num'], null, true);
                            //当选花色卡牌
                            $numCards = array_slice($outCards, 0, 4, true);
                            for($i = 1; $i <= $suit; $i++) {
                                $resultCards[$i] = $pokerInfo['poker_num'];
                            }
                        }else if($pokerInfo["round"] == self::MAX_ROUND){
                            $numCards = array_slice($sortCards, 0, 2, true);
                            $outCards = $numCards;
                            for ($i = 1; $i <= 2; $i++) {
                                $resultCards[$suit + $i] = 13 + $i;
                            }
                            //4种花色+大小王
                            $suit = 6;
                        }
                        //更新投票结果
                        $updatesFields = array(
                            //本轮当选卡牌
                            'result'=>json_encode(array_keys($numCards)),
                            'vote_result'=> json_encode($sortCards),
                             'state'=>9,
                        );
                        //晋级下一轮卡牌
                        if(!empty($enterNextResult)){
                            $updatesFields['enter_result'] = json_encode($enterNextResult);
                        }
                        foreach ($outCards as $cardId => $voteNum) {
                            //获选卡牌写入数字花色信息
                            if(isset($numCards[$cardId])) {
                                $cardPokerInfo = array(
                                    'num' => $resultCards[$suit],
                                    'suit' => $suit,
                                    'image_dir' => $pokerCards['poker_image_dir'],
                                    'uptime' => $nowTime,
                                );
                                $suitStr = $cardPokerInfo['suit']."-".$cardPokerInfo['num'];
                                --$suit;

                                if ($pokerCards['card_type'] == Constant_Param::COMMON_CARD_TYPE){
                                    $currInfo = Dao('Static_CardPoker')->findById($cardId);
                                    if(!empty($currInfo)){
                                        Dao('Static_CardPoker')->updateById($cardId, $cardPokerInfo);
                                    }else{
                                        $cardPokerInfo['id'] = $cardId;
                                        Dao('Static_CardPoker')->insert($cardPokerInfo);
                                    }
                                    Static_ResetData::card($cardId);
                                }else{
                                    $currInfo = Dao('Static_CoachCardPoker')->findById($cardId);
                                    if(!empty($currInfo)){
                                        Dao('Static_CoachCardPoker')->updateById($cardId, $cardPokerInfo);
                                    }else{
                                        $cardPokerInfo['id'] = $cardId;
                                        Dao('Static_CoachCardPoker')->insert($cardPokerInfo);
                                    }
                                    Static_ResetData::coachCard($cardId);
                                }
                                //保存扑克牌最终当选卡牌信息
                                $this->redis->setPokerSutiInfo($activityId, $activityInfo['batch_no'], $serverGroupStr, $suitStr, $cardId , $expireSeconds);
                            }
                            //移除淘汰卡牌
                            //$this->redis->deleteCachePokerRemainCard($activityId, $activityInfo['batch_no'], $serverGroupStr, $cardId, $pokerInfo['round']);
                        }
                        //最后更新结算状态
                        Dao('Static_ActivityPoker')->update($updatesFields, ' activity_id =? and round =?', array($activityId, $pokerInfo["round"]));
                        //重置缓存
                        Static_ResetData::activityPoker($activityId, $pokerRound);
                    }
                    //结算排名发奖
                    $this->redis->triggerFinishActivityPokerRound($activityId, $pokerRound, $serverId);
                    Redis()->commitMulti();
                }
            }
            Redis()->delLock($serverCronLockKey);
            Redis()->commitMulti();
        }
        return true;
    }

    /**
     * 计算扑克牌单轮单服
     * @param $activityId
     * @param $pokerRound
     * @param $serverId
     * @return bool
     * @throws Exception
     */
    public function queueFinishActivityPokerRound($activityId, $pokerRound, $serverId){
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($serverId, $activityId);
        if(empty($activityInfo['state']) || $activityInfo['type'] != Constant_Param::ACTIVITY_POKER){
            return false;
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] + 86400 * 3){
            return false;
        }
        $pokerInfo = Static_Data::getActivityPokerRound($activityId, $pokerRound);
        //还没结束
        if(empty($pokerInfo['state']) || $nowTime < $pokerInfo['end_time']) {
            return false;
        }
        //已结束超过3天不再结算
        if($nowTime > $pokerInfo['end_time'] + 86400 * 3){
            return false;
        }
        //结果未生成
        if($pokerInfo['state'] != 9){
            return false;
        }

        //本服结算时间
        $serverFinish = $this->redis->getPokerRoundFinishServer($activityId, $pokerRound, $serverId);
        if(!empty($serverFinish)){
            return false;
        }

        $bigServerId = C('CENTER_CONFIG.server_id');
        $resetLockKey = tt_create_rkey(array('LOCK:RESET_ACTIVITY_POKER_ROUND_RESET', $activityId, $pokerRound));
        $resetLockRes = $this->addLock($resetLockKey,  86400, false);
        //重置card缓存,并广播全服
        if($resetLockRes){
            if(!empty($pokerInfo['result'])){
                foreach ($pokerInfo['result'] as $pokerCardId){
                    Static_ResetData::card($pokerCardId);
                }
            }
        }

        $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);
        $expireSeconds = $activityInfo['reward_end_time'] + 86400 * 7 - $nowTime;

        $staticRankRewardList = Static_Data::getRankRewardListByExtra(Constant_Param::RANK_REWARD_TYPE_ACTIVITY_POKER, $activityId, $pokerRound);
        if(empty($staticRankRewardList) ) {
            return false;
        }
        $scoreLimits = array();
        $maxRank = 0;
        foreach ($staticRankRewardList as $rankReward) {
            $message = Static_Data::getMessageById($rankReward['message_id']);
            $rewardDetail = Static_Data::getRewardDetailInfo($message['reward_detail_id']);
            if($rankReward['max_rank'] > $maxRank) {
                $maxRank = $rankReward['max_rank'];
            }
            for($i = $rankReward['min_rank']; $i <= $rankReward['max_rank']; $i++) {
                $rankRewardList[$i] = ['rewards' => $rewardDetail, 'message_id'=>$rankReward['message_id']];
                if(empty($scoreLimits[$i]) && !empty($rankReward['limit_num'])) {
                    $scoreLimits[$i] = $rankReward['limit_num'];
                }
            }
        }
        if(empty($maxRank) || empty($rankRewardList)){
            return false;
        }
        //跨服单轮玩家消耗排行榜
        $serverGroupStr = M('User_Activity')->getActivityServerGroupId($activityInfo['server_group_ids'], $serverId);
        $rankList = $this->redis->getCenterPokerRoundPlayerVoteList($activityId, $serverGroupStr, $activityInfo['batch_no'], $pokerRound, $maxRank -1);
        if(empty($rankList)){
            return false;
        }
        $list = $rankPlayerList = $playerRankList = [];
        foreach ($rankRewardList as $rank => $rankReward) {
            $intScore = $scoreLimits[$rank] ;
            $minScore = $scoreLimits[$rank];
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
        }
        if(empty($playerRankList) || empty($rankPlayerList)){
            return false;
        }

        $lockKey = tt_create_rkey(array('LOCK:QUEUE_FINISH_ACTIVITY_POKER_ROUND', $activityId, $activityInfo['batch_no'], $pokerRound, $serverId));
        $lockRes = $this->addLock($lockKey,  86400 * 8, false);
        if(!$lockRes){
            return false;
        }


        //只结算本server_id的玩家
        foreach ($rankPlayerList as $finalRank=>$rankUidStr){
            Redis()->clear();
            list($userBigServerId, $rankUid) = explode(":", $rankUidStr);
            if($userBigServerId != $bigServerId){
                continue;
            }
            $this->setPlayerId($rankUid);
            if ($this->serverId != $serverId) {
                continue;
            }

            //玩家信息列表
            $playerPokerRound = $this->redis->getPlayerActivityPokerRound($rankUid, $activityId, $pokerRound);
            if(!empty($playerPokerRound['finish_time']) || !empty($playerPokerRound['finish_rank'])){
                continue;
            }
            $playerScore = !empty($playerPokerRound['num'])?$playerPokerRound['num']:0;
            if(empty($playerScore) || empty($scoreLimits[$finalRank]) || $playerScore < $scoreLimits[$finalRank]){
                continue;
            }
            if(empty($playerRankList[$rankUidStr]) || $playerRankList[$rankUidStr] != $finalRank){
                continue;
            }
            if(!empty($rankRewardList[$finalRank]['message_id'])){
                $message = Static_Data::getMessageById($rankRewardList[$finalRank]['message_id']);
                M('User_Message')->createPlayerMessage($message, array($finalRank));
                //结算时间
                $this->redis->setPlayerActivityPokerRound($rankUid, $activityId, $pokerRound, array('finish_time'=>$nowTime, 'finish_rank'=>$finalRank), $this->playerExpireTime);
                Redis()->commitMulti();
            }
        }
        //保存单轮单服结算时间
        $this->redis->setPokerRoundFinishServer($activityId, $pokerRound, $serverId, $nowTime, $expireSeconds);
        Redis()->commitMulti();
        return true;
    }

    //玩家收藏的卡牌++
    public function addPokerCollectList($staticCardId, $num){
        $pokerActivityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_POKER);
        if(!empty($pokerActivityList)){
            foreach ($pokerActivityList as $info){
                $batchNo = date('Ymd', $info['start_time']);
                $this->redis->addCollectCard($this->uid , $info['id'], $batchNo, $staticCardId, $num, $info['reward_end_time'] + 86400 * 7);
            }
        }
    }

    /**
     * 扑克牌收集奖励列表
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function pokerCollectList($activityId, $flag = 0){
        $activityInfo = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_POKER);
        $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);
        $collectIds = Static_Data::getActivityPokerCollectList($activityId);
        if(empty($collectIds)){
            if($flag){
                return 0;
            }
            E(Constant_Status::CONFIG_ERROR);
        }
        $list = array();
        $nowTime = tt_time();
        $playerActivity = $this->redis->getPlayerActivityPoker($this->uid, $activityId);
        $serverGroupStr = M('User_Activity')->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);
        $finalSuitList = $this->redis->getPokerSutiInfo($activityId, $activityInfo['batch_no'], $serverGroupStr);
        $collectCards = $this->redis->getCollectCardList($this->uid, $activityId, $activityInfo['batch_no']);
        $nextTime = 0;
        foreach ($collectIds as $collectId){
            $collectInfo = Static_Data::getActivityPokerCollectById($collectId);
            if(empty($collectInfo['cond']) || empty($collectInfo['state']) || empty($collectInfo['start_time'])){
                continue;
            }
            if($nowTime < $collectInfo['start_time']){
                if(empty($nextTime) || $collectInfo['start_time'] < $nextTime){
                    $nextTime = $collectInfo['start_time'];
                }
                continue;
            }
            $playerState = 0;
            $condNum = count($collectInfo['cond']);
            $ableNum = 0;
            //{"1-5":1,"2-13":1}
            $condList = array();
            foreach ($collectInfo['cond'] as $needStr =>$needNum){
                if(!empty($finalSuitList[$needStr])){
                    $suitCardId = $finalSuitList[$needStr];
                    if(!empty($collectCards[$suitCardId]) && $collectCards[$suitCardId] >= $needNum){
                        $ableNum ++;
                    }
                }
                list($suit, $suitNum) = explode('-', $needStr);
                $condList[] = array('suit'=>$suit, 'num'=>$suitNum, 'need_num'=>$needNum);
            }
            if(!empty($playerActivity['collect_reward'][$collectId])){
                $playerState = 2;
                $ableNum = $condNum;
            }else{
                if($ableNum >= $condNum){
                    $playerState = 1;
                    if($flag){
                        return 1;
                    }
                }
            }
            $rewardDetail = Static_Data::getRewardDetailInfo($collectInfo['reward_detail_id']);
            $list[] = array(
                'id'=>$collectId,
                'cond_list'=>$condList,
                'able_num'=>$ableNum,
                'player_state'=>$playerState,
                'reward_list'=>tt_get_view_rewards($rewardDetail['awards']),
            );
        }
        if($flag){
            return 0;
        }
        $result = array(
            'list'=>$list,
            'next_time'=>$nextTime,
        );
        return $result;
    }

    /**
     * 领取扑克牌收集奖励
     * @param $id
     * @return array
     * @throws Exception
     */
    public function receivePokerCollect($id){
        $this->addLock();
        $collectInfo = Static_Data::getActivityPokerCollectById($id);
        if(empty($collectInfo['state']) || empty($collectInfo['activity_id']) || empty($collectInfo["reward_detail_id"])){
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        if(empty($collectInfo['start_time']) || $nowTime < $collectInfo['start_time']){
            E(Constant_Status::ACTIVITY_NOT_BEGIN);
        }
        $activityId = $collectInfo['activity_id'];
        $activityInfo = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_POKER);
        $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);
        $playerActivity = $this->redis->getPlayerActivityPoker($this->uid, $activityId);
        $rewardList = $playerActivity["collect_reward"];
        //已领取该奖励
        if(isset($rewardList[$id])){
            E(Constant_Status::ACTIVITY_REWARD_RECEIVED);
        }
        $ableNum = 0;
        $serverGroupStr = M('User_Activity')->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);
        $finalSuitList = $this->redis->getPokerSutiInfo($activityId, $activityInfo['batch_no'], $serverGroupStr);
        $collectCards = $this->redis->getCollectCardList($this->uid, $activityId, $activityInfo['batch_no']);
        foreach ($collectInfo['cond'] as $needStr =>$needNum){
            if(empty($finalSuitList[$needStr])){
                continue;
            }
            $suitCardId = $finalSuitList[$needStr];
            if(!empty($collectCards[$suitCardId]) && $collectCards[$suitCardId] >= $needNum){
                $ableNum ++;
            }
        }
        //不满足领奖条件
        if($ableNum < count($collectInfo['cond'])){
            E(Constant_Status::ACTIVITY_NOT_ENOUGH);
        }
        $exchange = array();
        $rewardDetail = Static_Data::getRewardDetailInfo($collectInfo["reward_detail_id"]);
        tt_reward_to_exchange($rewardDetail["awards"], $exchange);
        $exchangeResult = M("User_Player")->exchange($exchange);
        $rewardList[$id] = $id;
        $this->redis->setPlayerActivityPoker($this->uid, $activityId, array("collect_reward" =>json_encode($rewardList)), $this->playerExpireTime);
        $result = array(
            'exchange'=>$exchangeResult,
        );
        return $result;
    }

    /**
     * @desc 修复教练扑克牌趣味收集
     * @param $activityId
     * @return bool
     */
    public function queueRepairPlayerCoachPokerCollect($activityId){
        $activityRow = Static_Data::getActivityInfo($activityId);
        $pokerCards = Static_Data::getActivityPokerCards($activityId);

        $auditionStaticCardList = array_keys($pokerCards["audition_cards"]);

        $staticCardList = array_keys($pokerCards["cards"]);

        $cardIds = array_merge($auditionStaticCardList, $staticCardList);
        $cardIdStr = implode(',', $cardIds);

        $playerCoachCardGroupList = Dao("Game_Player")->querySql("SELECT `card_id` FROM `player_coach_card_group` WHERE player_id = $this->uid  AND card_id IN ( $cardIdStr )");
        if(empty($playerCoachCardGroupList)){
            return false;
        }

        $batchNo = date('Ymd', $activityRow['start_time']);
        foreach ($playerCoachCardGroupList as $playerCoachCardGroupRow){
            $this->redis->addCollectCard($this->uid , $activityRow['id'], $batchNo, $playerCoachCardGroupRow['card_id'], 1, $activityRow['reward_end_time'] + 86400 * 7);
        }
        Redis()->commitMulti();
        return true;
    }
 }
