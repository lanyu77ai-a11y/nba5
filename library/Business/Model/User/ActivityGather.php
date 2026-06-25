<?php
class Model_User_ActivityGather extends Model_User_Activity {
    private $redis;

    const GATHER_TYPE = 1;  //历史的都算
    const GATHER_VALID_TYPE = 2;  //只算卡库的

    const GATHER_ACTIVITY_VALID_TYPE = 3;  //活动期间的

    const GATHER_REWARD_TYPE = 1;  //套卡奖励

    public function __construct(){
        parent::__construct();
        $this->redis = Redis('ActivityGather');
    }

    /**
     * 获取收集进度
     * @param $activityId
     * @param $offset
     * @param $limit
     * @return array|int
     */
    public function getActivityGatherIndex($activityId, $offset, $limit) {
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_GATHER, 'reward_end_time');
        $args = json_decode($activityInfo['arg'], true);
        //1 历史获得都算  2 卡库里的都算  3 只有活动期间内获得的才算
        $gatherType = !empty($args['gather_type']) ? $args['gather_type'] : self::GATHER_TYPE;
        $intro = !empty($args['intro']) ? $args['intro'] : '';
        $gatherList = Static_Data::getActivityGather($activityId);
        $staticCardList = $staticCoachCardList = $cardsList = array();
        $hasNum = 0;
        $gatherTitle = '';

        $cardRewardRed = 0;
        foreach ($gatherList as $type => $gatherInfo) {
            //获取单张卡牌收集数量列表
            $cardRewardList = Static_Data::getActivityGatherCardRewardList($activityId, $type);
            if(empty($gatherInfo) || empty($gatherInfo['gather_ids'])) {
                continue;
            }
            $playerStaticCards = $this->getPlayerGatherCards($activityInfo['id'], $activityInfo['batch_no'], $type, $gatherType);
            //普通卡牌
            if($type == Constant_Param::COMMON_CARD_TYPE) {
                $gatherCardIds = explode(',', $gatherInfo['gather_ids']);
                foreach ($gatherCardIds as $gatherCardId) {
                    $info['is_has'] = 0;
                    $info['num'] = 0;
                    $info['card_id'] = $gatherCardId;
                    $info['type'] = $type;
                    $info['has_red'] = 0;
                    $info['is_config_reward'] = !empty($cardRewardList[$gatherCardId]) ? 1 : 0;
                    $cardsList[$gatherCardId] = 0;
                    if(!empty($playerStaticCards[$gatherCardId])) {
                        $info['has_red'] = $this->getActivityGatherCardRewardRed($activityInfo, $type, $gatherCardId, $gatherType);
                        if(!empty($info['has_red'])) {
                            $cardRewardRed = 1;
                        }
                        $info['is_has'] = 1;
                        if($gatherType == self::GATHER_TYPE) {
                            $playerCardGroupInfo = Redis('CardGroup')->getPlayerCardGroupInfo($this->uid, $playerStaticCards[$gatherCardId], array('num'));
                            $info['num'] = (int)$playerCardGroupInfo['num'];
                        } else {
                            $info['num'] = $playerStaticCards[$gatherCardId];
                        }
                        $hasNum ++;
                        $cardsList[$gatherCardId] = $playerStaticCards[$gatherCardId];
                    }
                    $staticCardList[] = $info;
                }
            }
            //教练卡牌
            if($type == Constant_Param::COACH_CARD_TYPE) {
                $gatherCoachCardIds = explode(',', $gatherInfo['gather_ids']);
                foreach ($gatherCoachCardIds as $gatherCoachCardId) {
                    $coachInfo['card_id'] = $gatherCoachCardId;
                    $coachInfo['is_has'] = 0;
                    $coachInfo['num'] = 0;
                    $coachInfo['type'] = $type;
                    $coachInfo['has_red'] = 0;
                    $coachInfo['is_config_reward'] = !empty($cardRewardList[$gatherCoachCardId]) ? 1 : 0;
                    $cardsList[$gatherCoachCardId] = 0;
                    if(!empty($playerStaticCards[$gatherCoachCardId])) {
                        $coachInfo['has_red'] = $this->getActivityGatherCardRewardRed($activityInfo, $type, $gatherCoachCardId, $gatherType);
                        if(!empty($coachInfo['has_red'])) {
                            $cardRewardRed = 1;
                        }
                        $coachInfo['is_has'] = 1;
                        if($gatherType == self::GATHER_TYPE) {
                            $playerCardGroupInfo = Redis('CoachCardGroup')->getPlayerCoachCardGroupInfo($this->uid, $playerStaticCards[$gatherCoachCardId], array('num'));
                            $coachInfo['num'] = (int)$playerCardGroupInfo['num'];
                        } else {
                            $coachInfo['num'] = $playerStaticCards[$gatherCoachCardId];
                        }
                        $hasNum ++;
                        $cardsList[$gatherCoachCardId] = $playerStaticCards[$gatherCoachCardId];
                    }
                    $staticCoachCardList[] = $coachInfo;
                }
            }
            if (!empty($gatherInfo['title'])){
                $gatherTitle = $gatherInfo['title'];
            }

        }
        $staticCardList = array_merge($staticCardList, $staticCoachCardList);

        $resTotal = count($staticCardList);
        $isLastPage = 0;
        if($resTotal <= ($offset+$limit)) {
            $isLastPage = 1;
            //如果数量不足
            if ($resTotal <= $offset){
                $staticCardList = array();
            }
        }
        if (!empty($staticCardList)){
            $staticCardList = array_slice($staticCardList, $offset, $limit);
        }

        //套卡奖励
        $hasSetNum = min(array_values($cardsList));

        //获取收集奖励列表
        $gatherRewardList = Static_Data::getActivityGatherReward($activityId);
        $latelyRewardInfo = array();
        $gatherRewardIds = array_keys($gatherRewardList);
        $gatherRewardReceiveInfos = $this->redis->getPlayerGatherRewards($activityId, $activityInfo['batch_no'], $this->uid, $gatherRewardIds);
        foreach ($gatherRewardIds as $index => $gatherRewardId) {
            $gatherRewardInfo = Static_Data::getActivityGatherRewardInfo($gatherRewardId);
            //获取玩家领取奖励记录
            $hasReceived = $gatherRewardReceiveInfos[$index];
            if(!empty($hasReceived)) {
                continue;
            }
            //套卡奖励
            if($gatherRewardInfo['reward_type'] == self::GATHER_REWARD_TYPE) {
                if($hasSetNum >= $gatherRewardInfo['num']) {
                    $latelyRewardInfo = $gatherRewardInfo;
                    break;
                }
            } else {
                if($hasNum >= $gatherRewardInfo['num']) {
                    $latelyRewardInfo = $gatherRewardInfo;
                    break;
                }
            }
            if(empty($latelyRewardInfo)) {
                $latelyRewardInfo = $gatherRewardInfo;
            }
        }

        return array(
            'card_list' => $staticCardList,
            'is_last_page' => $isLastPage,
            'offset' => $offset + $limit,
            'lately_reward_info' => $latelyRewardInfo,
            'has_num' => $hasNum,
            'has_set_num' => $hasSetNum,
            'gather_title' => $gatherTitle,
            'activity_info' => array('id' => $activityInfo['id'], 'content' => $activityInfo['content'], 'end_time' => $activityInfo['end_time'], 'reward_end_time' => $activityInfo['reward_end_time'], 'intro' => $intro),
            'card_reward_red' => $cardRewardRed,
        );
    }

    private function _receiveCardReward($activityId, $batchNo, $hasNum, $gatherCardId, $cardRewardIds, &$exchange) {
        $hasReceiveds = $this->redis->getPlayerGatherCardRewards($activityId, $batchNo, $this->uid, $cardRewardIds);
        foreach ($cardRewardIds as $k => $cardRewardId) {
            if(!empty($hasReceiveds[$k])) {
                continue;
            }
            $staticCardRewardInfo = Static_Data::getActivityGatherCardReward($cardRewardId);
            if($staticCardRewardInfo['card_id'] != $gatherCardId) {
                continue;
            }

            if($hasNum < $staticCardRewardInfo['num']) {
                break;
            }

            $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticCardRewardInfo['reward_detail_id']);

            if(empty($rewardDetailInfo['awards'])) {
                E(Constant_Status::CONFIG_ERROR);
            }
            tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
            //添加领奖记录
            $data = array(
                'create_time' => tt_time(),
            );
            $this->redis->addPlayerGatherCardReward($activityId, $batchNo, $this->uid, $cardRewardId, $data, $this->playerExpireTime);

        }
        return true;
    }

    /**
     * 获取收集活动首页
     * @param int $activityId
     * @return array|int
     * @throws Exception
     */
    public function getActivityGatherRewardList($activityId) {
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_GATHER, 'reward_end_time');

        $gatherList = Static_Data::getActivityGather($activityId);

        $args = json_decode($activityInfo['arg'], true);
        $hasNum = $advanceHasNum = 0;

        $cardsList = array();
        //1 历史获得都算  2 卡库里的都算  3 只有活动期间内获得的才算
        $gatherType = !empty($args['gather_type']) ? $args['gather_type'] : self::GATHER_TYPE;
        foreach ($gatherList as $type => $gatherInfo) {
            if(empty($gatherInfo) || empty($gatherInfo['gather_ids'])) {
                continue;
            }
            $gatherIds = explode(',', $gatherInfo['gather_ids']);
            $playerStaticCards = $this->getPlayerGatherCards($activityId, $activityInfo['batch_no'], $type, $gatherType);
            if(!empty($playerStaticCards)) {
                foreach ($gatherIds as $gatherCardId) {
                    if(!empty($playerStaticCards[$gatherCardId])) {
                        $hasNum ++;
                    }
                    $cardsList[$gatherCardId] = $playerStaticCards[$gatherCardId] ?? 0;
                }
            }
        }

        if(!empty($cardsList)) {
            $advanceHasNum = min(array_values($cardsList));
        }

        //获取收集奖励列表
        $gatherRewardList = Static_Data::getActivityGatherReward($activityId);
        $rewardList = array();
        foreach ($gatherRewardList as $gatherRewardInfo) {
            $rewardInfo = Static_Data::getRewardDetailInfo($gatherRewardInfo['reward_detail_id']);
            $gatherRewardInfo['reward_info'] = array();
            if(!empty($rewardInfo)){
                $gatherRewardInfo['reward_info'] = tt_get_view_rewards($rewardInfo['awards']);
            }
//            can_receive 0 不可领取 1 可领取 2已领取
            $gatherRewardInfo['can_receive'] = 0;
            if($gatherRewardInfo['reward_type'] == self::GATHER_REWARD_TYPE) {
                if($advanceHasNum >= $gatherRewardInfo['num']) {
                    //获取玩家领取奖励记录
                    $gatherRewardInfo['can_receive'] = 1;
                }
            } else {
                if($hasNum >= $gatherRewardInfo['num']) {
                    //获取玩家领取奖励记录
                    $gatherRewardInfo['can_receive'] = 1;
                }
            }
            $hasReceived = $this->redis->getPlayerGatherReward($activityId, $activityInfo['batch_no'], $this->uid, $gatherRewardInfo['id']);
            if(!empty($hasReceived)) {
                $gatherRewardInfo['can_receive'] = 2;
            }
            $rewardList[] = $gatherRewardInfo;
        }

        $result = array(
            'reward_list' => $rewardList,
            'has_num' => $hasNum,
        );

        return $result;
    }

    /**
     * @desc 收集活动卡牌组合奖励列表
     * @param int $activityId
     * @param $isReturn
     * @return array|int
     * @throws Exception
     */
    public function getGatherUnionRewardList($activityId, $isReturn=0) {
        $activityInfo = $this->getActivityInfo($activityId);
        if (empty($isReturn)){
            $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_GATHER, 'reward_end_time');
        }

        $gatherList = Static_Data::getActivityGather($activityId);

        $playerGatherTypeCardList = array();

        $args = json_decode($activityInfo['arg'], true);

        //1 历史获得都算  2 卡库里的都算  3 只有活动期间内获得的才算
        $gatherType = !empty($args['gather_type']) ? $args['gather_type'] : self::GATHER_TYPE;
        foreach ($gatherList as $type => $gatherInfo) {
            if(empty($gatherInfo) || empty($gatherInfo['gather_ids'])) {
                continue;
            }

            $playerGatherTypeCardList[$type] = $this->getPlayerGatherCards($activityId, $activityInfo['batch_no'], $type, $gatherType);
        }

        //组合收集奖励
        $staticCardUnionRewardList = Static_Data::getActivityGatherCardUnionRewardList($activityId);
        $rewardList = array();
        foreach ($staticCardUnionRewardList as $staticCardUnionRewardRow) {
            $staticCardUnionRewardInfo = Static_Data::getActivityGatherCardUnionRewardInfo($staticCardUnionRewardRow['id']);

            $rewardInfo = Static_Data::getRewardDetailInfo($staticCardUnionRewardInfo['reward_detail_id']);
            $staticCardUnionRewardInfo['reward_info'] = array();
            if(!empty($rewardInfo)){
                $staticCardUnionRewardInfo['reward_info'] = tt_get_view_rewards($rewardInfo['awards']);
            }

            $gatherCardArr = json_decode($staticCardUnionRewardInfo['card_ids'], true);
            $totalNum = count($gatherCardArr);
            $hasNum = 0;
            if (!empty($gatherCardArr)){
                foreach ($gatherCardArr as $gatherCardRow){
                    $gatherCardRow['is_gain'] = !empty($playerGatherTypeCardList[$gatherCardRow['card_type']][$gatherCardRow['card_id']]) ? 1 : 0;
                    $staticCardUnionRewardInfo['card_list'][] = $gatherCardRow;
                    if (!empty($gatherCardRow['is_gain'])){
                        $hasNum++;
                    }
                }
            }

            //can_receive 0 不可领取 1 可领取 2已领取
            $staticCardUnionRewardInfo['can_receive'] = 0;
            if($hasNum >= $totalNum) {
                //获取玩家领取奖励记录
                $staticCardUnionRewardInfo['can_receive'] = 1;
            }
            $hasReceived = $this->redis->getPlayerActivityGatherCardUnionRewardInfo($activityId, $activityInfo['batch_no'], $this->uid, $staticCardUnionRewardInfo['id']);
            if(!empty($hasReceived)) {
                $staticCardUnionRewardInfo['can_receive'] = 2;
            }
            unset($staticCardUnionRewardInfo['activity_id'], $staticCardUnionRewardInfo['state'], $staticCardUnionRewardInfo['sort']);
            if (!empty($isReturn) && $staticCardUnionRewardInfo['can_receive'] == 1){
                return  1;
            }
            $rewardList[] = $staticCardUnionRewardInfo;
        }

        //返回红点
        if (!empty($isReturn)){
            return  0;
        }

        $result = array(
            'reward_list' => $rewardList,
        );

        return $result;
    }

    /**
     * @desc 领取收集活动卡牌组合奖励
     * @param $activityId
     * @param $cardRewardId
     * @return array
     * @throws Exception
     */
    public function reveiveGatherUnionReward($activityId, $unionRewardId) {
        $this->addLock();
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_GATHER, 'reward_end_time');
        $gatherList = Static_Data::getActivityGather($activityId);

        $playerGatherTypeCardList = array();

        $args = json_decode($activityInfo['arg'], true);

        //1 历史获得都算  2 卡库里的都算  3 只有活动期间内获得的才算
        $gatherType = !empty($args['gather_type']) ? $args['gather_type'] : self::GATHER_TYPE;
        foreach ($gatherList as $type => $gatherInfo) {
            if(empty($gatherInfo) || empty($gatherInfo['gather_ids'])) {
                continue;
            }

            $playerGatherTypeCardList[$type] = $this->getPlayerGatherCards($activityId, $activityInfo['batch_no'], $type, $gatherType);
        }

        $staticCardUnionRewardInfo = Static_Data::getActivityGatherCardUnionRewardInfo($unionRewardId);
        if(empty($staticCardUnionRewardInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $gatherCardArr = json_decode($staticCardUnionRewardInfo['card_ids'], true);

        $totalNum = count($gatherCardArr);
        $hasNum = 0;
        if (!empty($gatherCardArr)){
            foreach ($gatherCardArr as $gatherCardRow){
                if (!empty($playerGatherTypeCardList[$gatherCardRow['card_type']][$gatherCardRow['card_id']])){
                    $hasNum++;
                }
            }
        }

        //是否满足领奖条件
        if($hasNum < $totalNum) {
            E(Constant_Status::ACTIVITY_NOT_ENOUGH);
        }

        //是否已领取
        $hasReceived = $this->redis->getPlayerActivityGatherCardUnionRewardInfo($activityId, $activityInfo['batch_no'], $this->uid, $unionRewardId);
        if(!empty($hasReceived)) {
            E(Constant_Status::ACTIVITY_REWARD_RECEIVED);
        }

        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticCardUnionRewardInfo['reward_detail_id']);
        $exchange = array();
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        //添加领奖记录
        $data = array(
            'create_time' => tt_time(),
        );

        //设置收集活动玩家指定多张卡牌收集奖励信息
        $this->redis->setPlayerActivityGatherCardUnionRewardInfo($activityId, $activityInfo['batch_no'], $this->uid, $unionRewardId, $data, $this->playerExpireTime);

        //活动红点重置
        M('User_Activity')->triggerFlag($activityInfo['type'], $activityInfo['id'], $activityInfo['pid'], $activityInfo['group']);

        $result = array(
            'exchange' => $exchangeResult,
        );

        return $result;
    }

    /**
     * 领取收集活动奖励
     * @param $activityId
     * @param $gatherRewardId
     * @return array|int
     */
    public function receiveActivityGatherReward($activityId, $gatherRewardId) {
        $this->addLock();
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_GATHER, 'reward_end_time');
        $args = json_decode($activityInfo['arg'], true);

        $gatherList = Static_Data::getActivityGather($activityId);
        $batchNo = $activityInfo['batch_no'];
        //1 历史获得都算  2 卡库里的都算  3 只有活动期间内获得的才算
        $gatherType = !empty($args['gather_type']) ? $args['gather_type'] : self::GATHER_TYPE;
        $hasNum = 0;
        $cardsList = array();
        foreach($gatherList as $type => $gatherInfo) {
            if(empty($gatherInfo) || empty($gatherInfo['gather_ids'])) {
                continue;
            }
            $gatherIds = explode(',', $gatherInfo['gather_ids']);
            $playerStaticCards = $this->getPlayerGatherCards($activityId, $batchNo, $type, $gatherType);
            if(!empty($playerStaticCards)) {
                foreach ($gatherIds as $gatherCardId) {
                    if(!empty($playerStaticCards[$gatherCardId])) {
                        $hasNum ++;
                    }
                    $cardsList[$gatherCardId] = $playerStaticCards[$gatherCardId] ?? 0;
                }
            }
        }

        $gatherRewardInfo = Static_Data::getActivityGatherRewardInfo($gatherRewardId);
        if(empty($gatherRewardInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }

        //套卡奖励
        if($gatherRewardInfo['reward_type'] == self::GATHER_REWARD_TYPE) {
            $hasNum = min(array_values($cardsList));
        }

        if($hasNum < $gatherRewardInfo['num']) {
            E(Constant_Status::ACTIVITY_NOT_ENOUGH);
        }

        $hasReceived = $this->redis->getPlayerGatherReward($activityId, $batchNo, $this->uid, $gatherRewardInfo['id']);
        if(!empty($hasReceived)) {
            E(Constant_Status::ACTIVITY_REWARD_RECEIVED);
        }

        $rewardDetailInfo = Static_Data::getRewardDetailInfo($gatherRewardInfo['reward_detail_id']);
        $exchange = array();
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        //添加玩家领取收集奖励记录
        $this->redis->addPlayerGatherReward($activityId, $batchNo, $this->uid, $gatherRewardId, array('create_time' => tt_time()), $this->playerExpireTime);
        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('gather_reward_id' => $gatherRewardId));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);

        $result = array(
            'exchange' => $exchangeResult,
        );

        return $result;

    }

    /**
     * 单张卡牌数量收集奖励
     * @param $activityId
     * @param $cardId
     * @return array[]
     * @throws Exception
     */
    public function getGatherCardReward($activityId, $type, $cardId) {
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_GATHER, 'reward_end_time');
        $args = json_decode($activityInfo['arg'], true);
        if(empty($args['gather_type'])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        //单张卡牌必须是活动期间获得卡牌的活动
        if($args['gather_type'] != self::GATHER_ACTIVITY_VALID_TYPE) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $gatherType = $args['gather_type'];
        $cardRewardList = Static_Data::getActivityGatherCardRewardList($activityId, $type);
        if(empty($cardRewardList[$cardId])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        if(empty($type)) {
            $staticCardInfo = Static_Data::getCardInfo($cardId);
        } else {
            $staticCardInfo = Static_Data::getCoachCardInfo($cardId);
        }

        if(empty($staticCardInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $playerStaticCards = $this->getPlayerGatherCards($activityId, $activityInfo['batch_no'], $type, $gatherType);
        $list = array();
        foreach ($cardRewardList[$cardId] as $cardRewardId) {
            $cardReward = Static_Data::getActivityGatherCardReward($cardRewardId);
            $rewardInfo = Static_Data::getRewardDetailInfo($cardReward['reward_detail_id']);
            $cardRewardInfo['num'] = $cardReward['num'];
            $cardRewardInfo['id'] = $cardRewardId;
            $cardRewardInfo['card_id'] = $cardId;

            $cardRewardInfo['has_num'] = $playerStaticCards[$cardReward['card_id']] ?? 0;
            //can_receive 0 不可领取 1 可领取 2已领取
            $cardRewardInfo['can_receive'] = 0;
            if($cardRewardInfo['has_num'] >= $cardRewardInfo['num']) {
                //获取玩家领取奖励记录
                $cardRewardInfo['can_receive'] = 1;
            }
            $hasReceived = $this->redis->getPlayerGatherCardReward($activityId, $activityInfo['batch_no'], $this->uid, $cardReward['id']);
            if(!empty($hasReceived)) {
                $cardRewardInfo['can_receive'] = 2;
            }
            $cardRewardInfo['reward_info'] = array();
            if(!empty($rewardInfo)){
                $cardRewardInfo['reward_info'] = tt_get_view_rewards($rewardInfo['awards']);
            }
            $list[] = $cardRewardInfo;
        }
        $result = array(
           'list' => $list,
        );

        return $result;
    }

    /**
     * 卡牌数量奖励是否有红点
     * @param $activityInfo
     * @param $cardId
     * @return int
     * @throws Exception
     */
    public function getActivityGatherCardRewardRed($activityInfo, $type, $cardId, $gatherType) {
        $flag = 0;
        $cardRewardList = Static_Data::getActivityGatherCardRewardList($activityInfo['id'], $type);
        if(empty($cardRewardList[$cardId])) {
            return $flag;
        }

        if(empty($type)) {
            $staticCardInfo = Static_Data::getCardInfo($cardId);
        } else {
            $staticCardInfo = Static_Data::getCoachCardInfo($cardId);
        }
        if(empty($staticCardInfo)) {
            return $flag;
        }
        $playerStaticCards = $this->getPlayerGatherCards($activityInfo['id'], $activityInfo['batch_no'], $type, $gatherType);

        foreach ($cardRewardList[$cardId] as $cardRewardId) {
            $cardReward = Static_Data::getActivityGatherCardReward($cardRewardId);
            $cardRewardInfo['has_num'] = $playerStaticCards[$cardReward['card_id']] ?? 0;
            if($cardRewardInfo['has_num'] >= $cardReward['num']) {
                $hasReceived = $this->redis->getPlayerGatherCardReward($activityInfo['id'], $activityInfo['batch_no'], $this->uid, $cardReward['id']);
                if(empty($hasReceived)) {
                   $flag = 1;
                   break;
                }
            }
        }

        return $flag;
    }

    /**
     * 领取单张卡牌数量收集奖励
     * @param $activityId
     * @param $cardRewardId
     * @return array
     * @throws Exception
     */
    public function reveiveGatherCardReward($activityId, $cardRewardId) {
        $this->addLock();
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_GATHER, 'reward_end_time');
        $args = json_decode($activityInfo['arg'], true);

        if(empty($args['gather_type'])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        //单张卡牌必须是活动期间获得卡牌的活动
        if($args['gather_type'] != self::GATHER_ACTIVITY_VALID_TYPE) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $gatherType = $args['gather_type'];
        $staticCardRewardInfo = Static_Data::getActivityGatherCardReward($cardRewardId);
        if(empty($staticCardRewardInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }

        /*if(empty($staticCardRewardInfo['type'])) {
            $staticCardInfo = Static_Data::getCardInfo($staticCardRewardInfo['card_id']);
        } else if($staticCardRewardInfo['type'] == Constant_Param::COACH_CARD_TYPE) {
            $staticCardInfo = Static_Data::getCoachCardInfo($staticCardRewardInfo['card_id']);
        }*/

        $playerStaticCards = $this->getPlayerGatherCards($activityId, $activityInfo['batch_no'], $staticCardRewardInfo['type'], $gatherType);

        //是否满足领奖条件
        if(empty($playerStaticCards[$staticCardRewardInfo['card_id']]) || $playerStaticCards[$staticCardRewardInfo['card_id']] < $staticCardRewardInfo['num']) {
            E(Constant_Status::ACTIVITY_NOT_ENOUGH);
        }

        //是否已领取
        $hasReceived = $this->redis->getPlayerGatherCardReward($activityId, $activityInfo['batch_no'], $this->uid, $cardRewardId);
        if(!empty($hasReceived)) {
            E(Constant_Status::ACTIVITY_REWARD_RECEIVED);
        }

        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticCardRewardInfo['reward_detail_id']);
        $exchange = array();
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        //添加领奖记录
        $data = array(
            'create_time' => tt_time(),
        );
        $this->redis->addPlayerGatherCardReward($activityId, $activityInfo['batch_no'], $this->uid, $cardRewardId, $data, $this->playerExpireTime);
        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('card_reward_id' => $cardRewardId));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);

        $result = array(
            'exchange' => $exchangeResult,
        );

        return $result;
    }

    /**
     * 一键领取卡牌数量奖励
     * @param $activityId
     * @param $cardType
     * @return array
     * @throws Exception
     */
    public function oneKeyReceiveCardReward($activityId, $cardType) {
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_GATHER, 'reward_end_time');
        $args = json_decode($activityInfo['arg'], true);
        //1 历史获得都算  2 卡库里的都算  3 只有活动期间内获得的才算
        $gatherType = !empty($args['gather_type']) ? $args['gather_type'] : self::GATHER_TYPE;
        $gatherList = Static_Data::getActivityGather($activityId);

        $gatherInfo = $gatherList[$cardType];
        if(empty($gatherInfo) || empty($gatherInfo['gather_ids'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $exchange = array();
        //获取单张卡牌收集数量列表
        $cardRewardList = Static_Data::getActivityGatherCardRewardList($activityId, $cardType);
        $playerStaticCards = $this->getPlayerGatherCards($activityInfo['id'], $activityInfo['batch_no'], $cardType, $gatherType);
        //普通卡牌
        if($cardType == Constant_Param::COMMON_CARD_TYPE) {
            $gatherCardIds = explode(',', $gatherInfo['gather_ids']);
            foreach ($gatherCardIds as $gatherCardId) {
                if(empty($cardRewardList[$gatherCardId])) {
                    continue;
                }
                if(empty($playerStaticCards[$gatherCardId])) {
                    continue;
                }

                $cardRewardIds = $cardRewardList[$gatherCardId];
                $this->_receiveCardReward($activityInfo['id'], $activityInfo['batch_no'], $playerStaticCards[$gatherCardId], $gatherCardId, $cardRewardIds, $exchange);
            }
        }
        //教练卡牌
        if($cardType == Constant_Param::COACH_CARD_TYPE) {
            $gatherCoachCardIds = explode(',', $gatherInfo['gather_ids']);
            foreach ($gatherCoachCardIds as $gatherCoachCardId) {
                if(empty($cardRewardList[$gatherCoachCardId])) {
                    continue;
                }
                if(empty($playerStaticCards[$gatherCoachCardId])) {
                    continue;
                }

                $coachCardRewardIds = $cardRewardList[$gatherCoachCardId];
                $this->_receiveCardReward($activityInfo['id'], $activityInfo['batch_no'], $playerStaticCards[$gatherCoachCardId], $gatherCoachCardId, $coachCardRewardIds, $exchange);
            }
        }


        $exchangeResult = M('User_Player')->exchange($exchange);
        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('card_reward_type' => $cardType));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);

        $result = array(
            'exchange' => $exchangeResult,
        );

        return $result;
    }

    private function _getFlagArr(){
        return array('collect' => 0, 'union' => 0, 'card' => 0);
    }

    /**
     * @desc 收集活动红点
     * @param $staticActivityInfo
     * @return int|array
     */
    public function getGatherRed($staticActivityInfo, $info = array(), $isReturnAll = 0) {
        $result = $this->_getFlagArr();

        $flag = $hasNum = 0;
        //1 历史获得都算  2 卡库里的都算  3 只有活动期间内获得的才算
        $args = json_decode($staticActivityInfo['arg'], true);
        $batchNo = $staticActivityInfo['batch_no'];
        $gatherType = !empty($args['gather_type']) ? $args['gather_type'] : self::GATHER_TYPE;
        $gatherList = Static_Data::getActivityGather($staticActivityInfo['id']);
        $cardsList = array();
        foreach ($gatherList as $type => $gatherInfo) {
            if(empty($gatherInfo) || empty($gatherInfo['gather_ids'])) {
                continue;
            }
            $gatherIds = explode(',', $gatherInfo['gather_ids']);
            $playerStaticCards = $this->getPlayerGatherCards($staticActivityInfo['id'], $batchNo, $type, $gatherType);
            if(!empty($playerStaticCards)) {
                foreach ($gatherIds as $gatherCardId) {
                    if(!empty($playerStaticCards[$gatherCardId])) {
                        $hasNum ++;
                    }
                    $cardsList[$gatherCardId] = $playerStaticCards[$gatherCardId] ?? 0;
                }
            }
        }

        if(empty($hasNum)) {
            if (empty($isReturnAll)){
                return $flag;
            }else{
                return $result;
            }
        }

        //套卡奖励
        $advanceHasNum = min(array_values($cardsList));

        //获取收集奖励列表
        $gatherRewardList = Static_Data::getActivityGatherReward($staticActivityInfo['id']);
        $gatherRewardIds = array_keys($gatherRewardList);
        $playerRewardInfos = $this->redis->getPlayerGatherRewards($staticActivityInfo['id'], $batchNo, $this->uid, $gatherRewardIds);
        foreach ($gatherRewardIds as $index => $gatherRewardId) {
            $gatherRewardInfo = Static_Data::getActivityGatherRewardInfo($gatherRewardId);
            if(!empty($info['gather_reward_id']) && $info['gather_reward_id'] == $gatherRewardInfo['id']) {
                continue;
            }
            if(empty($gatherRewardInfo['reward_type'])) {
                if($hasNum < $gatherRewardInfo['num']) {
                    continue;
                }
            } else {
                if($advanceHasNum < $gatherRewardInfo['num']) {
                    continue;
                }
            }

            //获取玩家领取奖励记录
            $hasReceived = $playerRewardInfos[$index];
            if(empty($hasReceived)) {
                $flag = 1;
                $result['collect'] = 1;
                break;
            }
        }

        if (empty($flag) || !empty($isReturnAll)){
            //收集单张卡数量红点
            foreach(array(Constant_Param::COMMON_CARD_TYPE, Constant_Param::COACH_CARD_TYPE) as $cardType) {
                if(isset($info['card_reward_type']) && $info['card_reward_type'] == $cardType) {
                    continue;
                }
                $cardRewardList = Static_Data::getActivityGatherCardRewardList($staticActivityInfo['id'], $cardType);
                if(!empty($cardRewardList)) {
                    foreach ($cardRewardList as $cardId => $cardRewardIds) {
                        foreach ($cardRewardIds as $cardRewardId) {
                            if(!empty($info['card_reward_id']) && $info['card_reward_id'] == $cardRewardId) {
                                continue;
                            }
                            $staticGatherReward = Static_Data::getActivityGatherCardReward($cardRewardId);
                            $playerStaticCards = $this->getPlayerGatherCards($staticActivityInfo['id'], $batchNo, $staticGatherReward['type'], $gatherType);
                            $hasCardNum = $playerStaticCards[$staticGatherReward['card_id']] ?? 0;
                            if($hasCardNum < $staticGatherReward['num']) {
                                continue;
                            }
                            $hasReceived = $this->redis->getPlayerGatherCardReward($staticActivityInfo['id'], $batchNo, $this->uid, $cardRewardId);
                            if(empty($hasReceived)) {
                                $flag = 1;
                                $result['card'] = 1;
                                break;
                            }
                        }

                    }
                }
            }
        }

        //联合收集奖励
        if (empty($flag) || !empty($isReturnAll)){
            $flag = $this->getGatherUnionRewardList($staticActivityInfo['id'], 1);
            $result['union'] = $flag;
        }

        if (empty($isReturnAll)){
            return $flag;
        }else{
            return $result;
        }
    }


    /**
     * 登录触发保存玩家拥有静态卡牌ID
     * @param $playerId
     * @return int
     */
    public function loginTriggerGatherCards() {
        //1）历史获得都算  2）卡库里的都算  3）只有活动期间内获得的才算
        $staticActivityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_GATHER);
        if(empty($staticActivityList)){
            return false;
        }

        $nowTime = tt_time();

        foreach ($staticActivityList as $staticActivityInfo) {
            $args = json_decode($staticActivityInfo['arg'], true);
            $batchNo = date('Ymd', $staticActivityInfo['start_time']);
            if($staticActivityInfo['type'] != Constant_Param::ACTIVITY_GATHER) {
                continue;
            }

            if(empty($args['gather_type']) || $args['gather_type'] != self::GATHER_VALID_TYPE) {
                continue;
            }

            //玩家触发过不再触发
            $isTrigger = $this->redis->getPlayerTriggerGather($staticActivityInfo['id'], $batchNo, $this->uid);
            if (!empty($isTrigger)) {
                continue;
            }

            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $this->uid, 'updatePlayerGatherCards', [
                'player_id' => $this->uid,
                'trigger_id' => $staticActivityInfo['id'],
            ]);

            $expireTime = $staticActivityInfo['reward_end_time'] - $nowTime + 86400 * 7;

            $this->redis->addPlayerTriggerGather($staticActivityInfo['id'], $batchNo, $this->uid, $expireTime);
        }
        return true;
    }


    /**
     * 保存玩家已有静态卡牌ID
     * @param $activityId
     * @return bool
     * @throws Exception
     */
    public function queueUpdatePlayerGatherCards($activityId) {
        $activityInfo = $this->getActivityInfo($activityId);
        $now = tt_time();
        if (empty($activityInfo['state']) || $now >= $activityInfo['end_time'] || $now < $activityInfo['start_time']) {
            return false;
        }
        //球员卡
        $cardsList = Redis('Cards')->getPlayerCardsList($this->uid);

        if(empty($cardsList)) {
            return false;
        }

        $list = array();
        foreach ($cardsList as $cardId) {
            $list[$cardId] = 1;
        }

        $this->addPlayerGatherCards($list, Constant_Param::COMMON_CARD_TYPE, $activityInfo);
        $this->redis->commitMulti();
        return true;
    }


    /**
     * 玩家登录触发保存卡牌数据
     * @param $staticCardIds
     * @param $type
     * @param array $activityInfo
     * @return bool
     * @throws Exception
     */
    public function addPlayerGatherCards($staticCardIds, $type, $activityInfo = array()) {
        if(!empty($activityInfo)) {
            $staticActivityList = array($activityInfo);
        } else {
            $staticActivityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_GATHER);
        }
        if(empty($staticActivityList)){
            return false;
        }
        $nowTime = tt_time();
        foreach ($staticActivityList as $staticActivityInfo) {
            $batchNo = date('Ymd', $staticActivityInfo['start_time']);
            foreach ($staticCardIds as $staticCardId => $cardNum) {
                $this->redis->addPlayerGatherCardList($staticActivityInfo['id'], $batchNo, $this->uid, $type, $staticCardId, $cardNum, $this->playerExpireTime);
                $this->redis->setPlayerGatherCardInfo($staticActivityInfo['id'], $batchNo, $this->uid, $type, $staticCardId, array('num' => $cardNum, 'create_time' => $nowTime));
            }

            //活动红点重置
            M('User_Activity')->triggerFlag($staticActivityInfo['type'], $staticActivityInfo['id'], $staticActivityInfo['pid'], $staticActivityInfo['group']);

            //更新收集排名
            $this->triggerUpdateGatherRank($staticActivityInfo['id'], $this->uid, $type);
        }
        return true;
    }


    /**
     * 获取玩家已拥有静态卡牌数据
     * @param $activityId
     * @param $batchNo
     * @param $type
     * @param $gatherType
     * @return array|bool|string
     */
    public function getPlayerGatherCards($activityId, $batchNo, $type, $gatherType) {
        //1 历史获得都算  2 卡库里的都算  3 只有活动期间内获得的才算
        if($gatherType == self::GATHER_TYPE) {
            if (empty($type)){
                $cardList = Redis('CardGroup')->getPlayerCardGroupList($this->uid, true);
            }else{
                $cardList = Redis('CoachCardGroup')->getPlayerCoachCardGroupList($this->uid, true);
            }
        } else {
            $cardList = $this->redis->getPlayerGatherCardList($activityId, $batchNo, $this->uid, $type);
        }
        return $cardList;
    }

    /**
     * @desc 更新收集排名
     * @param $activityId
     * @return void
     */
    public function triggerUpdateGatherRank($activityId, $playerId, $type){
        $data = array(
            'activity_id' => $activityId,
            'player_id'   => $playerId,
            'type'        => $type,
        );

        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'updateGatherRank', $data);
    }

    /**
     * @desc 添加集卡活动排行榜
     * @param $activityId
     * @param $playerId
     * @param $type
     * @return false|void
     */
    public function queueUpdateGatherRank($activityId, $playerId, $type){
        $now = tt_time();
        // 活动判断
        $activityInfo = $this->getActivityInfo($activityId);
        if (empty($activityInfo["state"])) {
            return false;
        }
        if ($now < $activityInfo["start_time"]) {
            return false;
        }
        if ($now > $activityInfo["end_time"]) {
            return false;
        }

        $args = json_decode($activityInfo['arg'], true);

        //1 历史获得都算  2 卡库里的都算  3 只有活动期间内获得的才算
        $gatherType = !empty($args['gather_type']) ? $args['gather_type'] : self::GATHER_TYPE;

        $gatherList = Static_Data::getActivityGather($activityInfo['id']);
        $totalNum = 0;
        foreach ($gatherList as $typeValue => $gatherInfo) {
            if(empty($gatherInfo) || empty($gatherInfo['gather_ids']) || $typeValue != $type) {
                continue;
            }
            $gatherIds = explode(',', $gatherInfo['gather_ids']);
            $playerStaticCards = $this->getPlayerGatherCards($activityInfo['id'], $activityInfo['batch_no'], $type, $gatherType);
            if(!empty($playerStaticCards)) {
                foreach ($gatherIds as $gatherCardId) {
                    if(!empty($playerStaticCards[$gatherCardId]) || !empty($info['card_ids'][$gatherCardId])) {
                        $totalNum ++;
                    }
                }
            }
        }

        $playerScore = $this->redis->getActivityGatherPlayerScore($this->serverId, $activityId, $activityInfo['batch_no'], $type, $this->uid);
        $playerScore = intval($playerScore);

        if ($totalNum != $playerScore){
            $activityExpireTime = $activityInfo['reward_end_time'] + 86400 * 15;

            //积分一样 按时间正序
            $sortTime = tt_rank_decimal(tt_time());
            $newScore = $totalNum + $sortTime;
            $this->redis->addActivityGatherRank($this->serverId, $activityId, $activityInfo['batch_no'], $type, $this->uid, $newScore, $activityExpireTime);

            if (empty($type)){
                $data = array('member_num' => $totalNum);
            }else{
                $data = array('coach_num' => $totalNum);
            }

            //设置收集活动玩家收集信息
            $this->redis->setPlayerActivityGatherDetailInfo($activityId, $activityInfo['batch_no'], $this->uid, $data, $this->playerExpireTime);
        }

        Redis()->commitMulti();
    }

    /**
     * @desc 收集活动排行榜
     * @param $activityId
     * @param $type 0:球员 1:教练
     * @param $pageCount
     * @param $lastIndexRank
     * @return array
     * @throws Exception
     */
    public function gatherRankList($activityId, $type, $pageCount, $lastIndexRank = 0){
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        //获取期次信息
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_GATHER, 'reward_end_time');

        //排行榜类型
        $rankType = empty($type) ? Constant_Param::RANK_REWARD_TYPE_GATHER_MEMBER : Constant_Param::RANK_REWARD_TYPE_GATHER_COACH;

        $staticRankRewardList = Static_Data::getRankRewardList($rankType, $activityId);
        if(empty($staticRankRewardList)) {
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

        $fieldName = empty($type) ? 'member_num' : 'coach_num';

        $rankList = $this->redis->getActivityGatherRankist($this->serverId, $activityId, $activityInfo['batch_no'], $type,0, $maxRank -1, true);
        $list = $rankPlayerList = $playerRankList = [];
        $playerRank = 0;
        $isLastPage = 1;
        $lastRank = 0;
        foreach ($rankRewardList as $rank => $rankReward) {
            $intScore = $scoreLimits[$rank];
            $minScore = $scoreLimits[$rank];
            $currentScore = $rankList ? (int)current($rankList) : 0;
            if($currentScore >= $minScore) {
                foreach ($rankList as $playerStr => $score) {
                    $playerRankList[$playerStr] = $rank;
                    $rankPlayerList[$rank] = $playerStr;
                    unset($rankList[$playerStr]);
                    if($playerStr == $this->uid){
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
                $playerId = $rankPlayerList[$item['rank']];
                //玩家信息列表
                $playerActivityGatherDetailInfo = $this->redis->getPlayerActivityGatherDetailInfo($activityId, $activityInfo['batch_no'], $playerId);
                $itemPlayerInfo = M('User_Fight')->showPlayerInfo($playerId, Model_User_Lineup::LINEUP_TYPE_SEASON);
                $itemPlayerInfo['rank'] = $item['rank'];
                $itemPlayerInfo['is_self'] = 0;
                $itemPlayerInfo['activity_score'] = !empty($playerActivityGatherDetailInfo[$fieldName]) ? $playerActivityGatherDetailInfo[$fieldName] : 0;
                if($playerId == $this->uid){
                    $playerRank = $item['rank'];
                    $itemPlayerInfo['is_self'] = 1;
                }
            }
            $item['player_info'] = $itemPlayerInfo;
        }
        $myActivityGatherDetailInfo = $this->redis->getPlayerActivityGatherDetailInfo($activityId, $activityInfo['batch_no'], $this->uid);

        $showActivity = array();
        foreach (array('id','start_time','end_time','title','type') as $field){
            $showActivity[$field] = $activityInfo[$field];
        }
        $result = array(
            'min_score'=>$rankMinScore,
            'rank_list'=>$list,
            'rank_num'=>$maxRank,
            'activity_info'=>$showActivity,
            'last_index_id'=>$lastRank,
            'is_last_page'=>$isLastPage,
            'my'=>array(
                'activity_score'=> !empty($myActivityGatherDetailInfo[$fieldName]) ? $myActivityGatherDetailInfo[$fieldName] : 0,
                'rank'=>$playerRank,
                'player_info'=> M('User_Fight')->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON),
            ),
        );
        return $result;
    }

    /**
     * @desc 收集排名奖励列表
     * @param $activityId
     * @param $type
     * @return array
     * @throws Exception
     */
    public function gatherRankReward($activityId, $type){
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        //获取期次信息
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_GATHER, 'reward_end_time');

        //排行榜类型
        $rankType = empty($type) ? Constant_Param::RANK_REWARD_TYPE_GATHER_MEMBER : Constant_Param::RANK_REWARD_TYPE_GATHER_COACH;

        $staticRankRewardList = Static_Data::getRankRewardList($rankType, $activityId);
        if(empty($staticRankRewardList) ) {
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
     * @desc 收集活动功能信息
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function gatherFuncList($activityId){
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        //获取期次信息
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_GATHER, 'reward_end_time');

        $result = array();
        //组合收集奖励
        $staticCardUnionRewardList = Static_Data::getActivityGatherCardUnionRewardList($activityId);
        $result['union_reward_info'] = array('is_config' => count($staticCardUnionRewardList) > 0 ? 1 : 0);

        //排行榜类型
        $staticMemberRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_GATHER_MEMBER, $activityId);
        $staticCoachRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_GATHER_COACH, $activityId);

        $result['rank_reward_info'] = array('is_config' => (count($staticMemberRankRewardList) > 0 || count($staticCoachRankRewardList) > 0) ? 1 : 0);

        //获取单张卡牌收集数量列表
        $isConfig = 0;
        foreach (array(Constant_Param::COMMON_CARD_TYPE, Constant_Param::COACH_CARD_TYPE) as $cardType) {
            $staticCardRewardList = Static_Data::getActivityGatherCardRewardList($activityId, $cardType);
            if(count($staticCardRewardList) > 0) {
                $isConfig = 1;
                break;
            }
        }
        $result['card_reward_info'] = array('is_config' => $isConfig);

        return $result;
    }

    /**
     * @desc 收集活动功能信息
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function getGatherFlagInfo($activityId){
        $result = $this->_getFlagArr();
        if(empty($activityId) || !tt_is_int($activityId)) {
            return $result;
        }

        //活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        $now = tt_time();
        if (empty($activityInfo["state"])) {
            return $result;
        }
        if ($now < $activityInfo["start_time"]) {
            return $result;
        }
        if ($now > $activityInfo["end_time"]) {
            return $result;
        }
        return M('User_ActivityGather')->getGatherRed($activityInfo, array(), 1);
    }

    /**
     * @desc 收集活动-结算并发奖
     * @return array|false
     * @throws Exception
     */
    public function cronSendRankReward(){
        $openServerList = Static_Data::getOpenServerList();
        if(empty($openServerList)){
            return false;
        }
        $result = array();
        $nowTime = tt_time();
        foreach ($openServerList as $openServer){
            $serverId = $openServer['id'];
            $activityList = Static_Data::getTypeLastFinishActivity($serverId, Constant_Param::ACTIVITY_GATHER);
            if(empty($activityList)){
                continue;
            }
            foreach ($activityList as $activityRow){
                $activityInfo =  Static_Data::getServerActivityInfo($serverId, $activityRow['id']);
                if(empty($activityInfo['state']) || $activityInfo['type'] != Constant_Param::ACTIVITY_GATHER){
                    continue;
                }
                //活动未结束
                if($nowTime < $activityInfo['end_time']){
                    continue;
                }
                //结束超3天不再结算
                if($nowTime > $activityInfo['end_time'] + 86400 * 3){
                    continue;
                }
                $this->triggerFinishActivityGather($activityInfo['id'], $serverId);
                $result[$activityRow['id']][$serverId] = $serverId;
                Redis()->commitMulti();
            }
        }
        return $result;
    }

    /**
     * @desc 收集活动
     * @param $activityId
     * @param $serverId
     * @return void
     */
    public function triggerFinishActivityGather($activityId, $serverId){
        $data = array(
            'activity_id' => $activityId,
            'server_id'   => $serverId,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $activityId, 'finishActivityGather', $data);
    }

    /**
     * @desc 结算收集活动
     * @param $activityId
     * @param $serverId
     * @return bool
     * @throws Exception
     */
    public function queueFinishActivityGather($activityId, $serverId){
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($serverId, $activityId);
        if(empty($activityInfo['state']) || $activityInfo['type'] != Constant_Param::ACTIVITY_GATHER){
            return false;
        }
        if($nowTime < $activityInfo['end_time']){
            return false;
        }
        if($nowTime > $activityInfo['end_time'] + 86400 * 7){
            return false;
        }

        foreach (array(0 , 1) as $type){
            $filedPrefix = empty($type) ? 'member_' : 'coach_';
            //排行榜类型
            $rankType = empty($type) ? Constant_Param::RANK_REWARD_TYPE_GATHER_MEMBER : Constant_Param::RANK_REWARD_TYPE_GATHER_COACH;

            $staticRankRewardList = Static_Data::getRankRewardList($rankType, $activityId);
            if(empty($staticRankRewardList) ) {
                continue;
            }

            $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);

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
                continue;
            }

            $rankList = $this->redis->getActivityGatherRankist($serverId, $activityId, $activityInfo['batch_no'], $type,0, $maxRank -1, true);
            if(empty($rankList)){
                continue;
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
                continue;
            }
            $lockKey = tt_create_rkey(array('CRON_FINISH_ACTIVITY_GATHER_LOCK', $serverId, $activityId, $activityInfo['batch_no'], $type));
            $lockRes = $this->addLock($lockKey,  86400 * 8, false);
            if(!$lockRes){
                continue;
            }
            foreach ($rankPlayerList as $finalRank=>$rankUid){
                Redis()->clear();
                //玩家信息列表
                $playerActivity = $this->redis->getPlayerActivityGatherDetailInfo($activityId, $activityInfo['batch_no'], $rankUid);
                if(!empty($playerActivity[$filedPrefix.'finish_time']) || !empty($playerActivity[$filedPrefix.'finish_rank'])){
                    continue;
                }
                $playerScore = !empty($playerActivity[$filedPrefix.'num'])?$playerActivity[$filedPrefix.'num']:0;
                if(empty($playerScore) || empty($scoreLimits[$finalRank]) || $playerScore < $scoreLimits[$finalRank]){
                    continue;
                }
                if(empty($playerRankList[$rankUid]) || $playerRankList[$rankUid] != $finalRank){
                    continue;
                }
                if(!empty($rankRewardList[$finalRank]['message_id'])){
                    $this->setPlayerId($rankUid);
                    $message = Static_Data::getMessageById($rankRewardList[$finalRank]['message_id']);
                    M('User_Message')->createPlayerMessage($message, array($finalRank));
                    //结算时间
                    $this->redis->setPlayerActivityGatherDetailInfo($activityId, $activityInfo['batch_no'], $rankUid, array($filedPrefix.'finish_time'=>$nowTime, $filedPrefix.'finish_rank'=>$finalRank), $this->playerExpireTime);
                    Redis()->commitMulti();
                }
            }
        }

        return true;
    }
}
