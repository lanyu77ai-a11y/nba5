<?php

class Model_User_ActivityMonopoly extends Model_User_Base {

    //走马灯保留最新的数量
    const NOTICE_MAX_NUM = 10;

    /**
     * 获得抽奖列表
     * @param $activityId
     * @return array|bool
     * @throws Exception
     */
    function getMonopolyIndex($activityId) {
        $activityInfo = Static_Data::getActivityInfo($activityId);
        $nowTime = tt_time();
        if(empty($activityInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_MONOPOLY){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $monopolyInfo = Static_Data::getMonopolyInfo($activityId);
        if(empty($monopolyInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $monopolyDetailList = Static_Data::getMonopolyDetailList($monopolyInfo['id']);
        if(empty($monopolyDetailList)) {
            E(Constant_Status::PARAM_ERROR);
        }
        
        //类型(1=跳动（正数向前，负数向后）|2奖励|3总奖池|4特殊事件)
        $list = array();
        $batchNo = date('Ymd', $activityInfo['start_time']);
        //玩家重置次数
        $playerMonopolyInfo = Redis('ActivityMonopoly')->getPlayerMonopoly($activityId, $batchNo, $this->uid, array('reset_times', 'all_floor_num', 'move_num'));
        $resetTimes = (int)$playerMonopolyInfo['reset_times'];
        //总圈数
        $allFloorNum = (int)$playerMonopolyInfo['all_floor_num'] ?? 0;
        //总次数
        $allMoveNum = (int)$playerMonopolyInfo['move_num'] ?? 0;
        //获取玩家当前所在的格子
        $playerCurrentDetailInfo = Redis('ActivityMonopoly')->getPlayerCurrentMonopoly($activityId, $batchNo, $resetTimes, $this->uid);
        $currentDetailId = $playerCurrentDetailInfo['detail_id'] ?? 0;
        if(empty($currentDetailId)) {
            $currentDetailId = current(array_keys($monopolyDetailList));
        }
        foreach ($monopolyDetailList as $monopolyDetailId => $weight) {
            //获取等级奖励数量
            $monopolyDetailLevelList = Static_Data::getMonopolyDetailLevelList($monopolyDetailId);
            //获取玩家提升格子等级
            $monopolyDetailInfo = Static_Data::getMonopolyDetailInfo($monopolyDetailId);
            $playerMonopolyLevel = Redis('ActivityMonopoly')->getPlayerMonopolyLevel($activityId, $batchNo, $resetTimes, $monopolyDetailId, $this->uid);
            $monopolyDetailInfo['level'] = $playerMonopolyLevel;
            $monopolyDetailInfo['max_level'] = 0;
            $monopolyDetailInfo['reward_num'] = 0;
            $monopolyDetailInfo['is_selected'] = $currentDetailId == $monopolyDetailId ? 1 : 0;
            $monopolyDetailInfo['item_info'] = array();
            if($monopolyDetailInfo['type'] != 1) {
                $monopolyDetailInfo['max_level'] = count($monopolyDetailLevelList) - 1;
                $monopolyDetailInfo['reward_num'] = $monopolyDetailLevelList[$playerMonopolyLevel]['num'];

                if ($monopolyDetailInfo['item_type'] == Constant_Param::AWARD_TYPE_ITEM) {
                    $teamInfo = Static_Data::getItemInfo($monopolyDetailInfo['item_id']);
                    $monopolyDetailInfo['item_info'] = tt_get_item_info($teamInfo);
                }
            }
            $list[] = $monopolyDetailInfo;

        }
        //获取当前服奖池金币数量
        $hasMonopolyRewardKey = Redis('ActivityMonopoly')->hasMonopolyRewardNum($activityId, $batchNo, $monopolyInfo['id']);
        if(empty($hasMonopolyRewardKey)) {
            if(!$this->addLock('LOCK:MONOPOLY_REWARD_NUM:'. $monopolyInfo['id'])){
                E(Constant_Status::PLAYER_LOCKED);
            }
            $expireTime = $activityInfo['reward_end_time'] - tt_time() + 86400 * 7;
            //设置全服奖池
            $pond = (int)$monopolyInfo['pond'];
            Redis('ActivityMonopoly')->setMonopolyRewardNum($activityId, $batchNo, $monopolyInfo['id'], $pond, $expireTime);
        } else {
            $pond = Redis('ActivityMonopoly')->getMonopolyRewardNum($activityId, $batchNo, $monopolyInfo['id']);
        }

        //累积参与次数奖励
        $floorNum = $playerCurrentDetailInfo['floor_num'] ?? 0;
        $pointsRewardList = Static_Data::getPointsRewardList(Constant_Param::ACTIVITY_MONOPOLY_POINTS_TYPE, $activityId);

        $rewardList = array();
        $hasRed = 0;
        foreach ($pointsRewardList as $pointsRewardId) {
            $scoreRewardInfo = Static_Data::getPointsRewardInfo($pointsRewardId);
            //比对的数量类型
            if(empty($scoreRewardInfo['num_type'])) {
                continue;
            }
            $rewardInfo = Static_Data::getRewardDetailInfo($scoreRewardInfo['reward_detail_id']);
            if(!empty($rewardInfo)){
                $scoreRewardInfo['reward_info'] = tt_get_view_rewards($rewardInfo['awards']);
            }
            //is_receive 0未达成  1可领取 2已领取
            //获取玩家领取状态
            $scoreRewardInfo['is_receive'] = 0;
            //获取领奖记录
            $hasReceived = Redis('ActivityMonopoly')->getPlayerReceivedMonopolyReward($activityId, $batchNo, $this->uid, $pointsRewardId);
            //num_type 1次数 2圈数
            $hasScore = $scoreRewardInfo['num_type'] == 1 ? $allMoveNum : $allFloorNum;
            if($hasScore >= $scoreRewardInfo['num']) {
                $scoreRewardInfo['is_receive'] = 1;
                if(empty($hasReceived)) {
                    $hasRed = 1;
                }
            }
            if(!empty($hasReceived)) {
                $scoreRewardInfo['is_receive'] = 2;
            }

            $rewardList[] = $scoreRewardInfo;
        }
        //投掷价格
        $param = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ACTIVITY_MONOPOLY, true);
        if(empty($param['cost_num'])) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $price = isset($param['cost_num'][$floorNum]) ? $param['cost_num'][$floorNum] : end($param['cost_num']);
        return array(
            'list' => $list,
            'pond' => $pond,
            'reward_list' => $rewardList,
            'price' => $price,
            'score' => $floorNum,
            'floor_num' => $floorNum + 1,
            'cost_type' => $param['cost_type'],
            'upgrade_cost_type' => $param['upgrade_cost_type'],
            'upgrade_cost' => $param['upgrade_cost'],
            'reset_cost_type' => $param['reset_cost_type'],
            'reset_num' => $param['reset_cost'],
            'link_id' => $activityInfo['link_id'],
            'all_floor_num' => $allFloorNum,
            'all_move_num' => $allMoveNum,
            'content' => $activityInfo['content'],
            'has_red' => $hasRed,
        );
    }

    /**
     * 领取投掷次数奖励
     * @param $activityId
     * @param $pointsRewardId
     * @return array|int
     * @throws Exception
     */
    public function receiveMonopolyScoreReward($activityId, $pointsRewardId) {
        $this->addLock();
        $activityInfo = Static_Data::getActivityInfo($activityId);
        $now = tt_time();
        if (empty($activityInfo["state"]) || $now >= $activityInfo['reward_end_time']) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        } else if ($now < $activityInfo["start_time"]) {
            E(Constant_Status::ACTIVITY_NOT_BEGIN);
        }else if ($activityInfo["type"] != Constant_Param::ACTIVITY_TYPE_MONOPOLY) {
            E(Constant_Status::PARAM_ERROR);
        }
        $batchNo = date('Ymd', $activityInfo['start_time']);

        $playerId = $this->uid;
        $pointsRewardInfo = Static_Data::getPointsRewardInfo($pointsRewardId);
        if(empty($pointsRewardInfo)) {
            E(Constant_Status::CONFIG_ERROR);
        }
        if($pointsRewardInfo['type'] != Constant_Param::ACTIVITY_MONOPOLY_POINTS_TYPE) {
            E(Constant_Status::PARAM_ERROR);
        }

        //获取领奖记录
        $hasReceived = Redis('ActivityMonopoly')->getPlayerReceivedMonopolyReward($activityId, $batchNo, $playerId, $pointsRewardId);
        if(!empty($hasReceived)) {
            E(Constant_Status::REWARD_HAS_DRAW);
        }

        //玩家重置次数
        $playerMonopolyInfo = Redis('ActivityMonopoly')->getPlayerMonopoly($activityId, $batchNo, $playerId, array('all_floor_num', 'move_num'));
        //累积参与次数奖励
        $allFloorNum = (int)$playerMonopolyInfo['all_floor_num'];
        //总次数
        $allMoveNum = (int)$playerMonopolyInfo['move_num'] ?? 0;
        $hasScore = $pointsRewardInfo['num_type'] == 1 ? $allMoveNum : $allFloorNum;

        if(empty($hasScore) || $hasScore < $pointsRewardInfo['num']) {
            E(Constant_Status::ACTIVITY_NOT_ENOUGH);
        }

        // 发奖励
        $exchange = array();
        $reward = Static_Data::getRewardDetailInfo($pointsRewardInfo["reward_detail_id"]);
        tt_reward_to_exchange($reward["awards"], $exchange);
        $exchangeResult = M("User_Player")->exchange($exchange);

        //添加领取奖励记录
        Redis('ActivityMonopoly')->addPlayerReceivedMonopolyReward($activityId, $batchNo, $playerId, $pointsRewardId, array('create_time' => $now), $this->playerExpireTime);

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
     * @return array|bool|int
     */
    public function guessMonopoly($activityId) {
        $this->addLock();
        $activityInfo = Static_Data::getActivityInfo($activityId);
        $now = tt_time();
        if (empty($activityInfo["state"]) || $now >= $activityInfo['reward_end_time']) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        } else if ($now < $activityInfo["start_time"]) {
            E(Constant_Status::ACTIVITY_NOT_BEGIN);
        }else if ($activityInfo["type"] != Constant_Param::ACTIVITY_TYPE_MONOPOLY) {
            E(Constant_Status::PARAM_ERROR);
        }

        $monopolyInfo = Static_Data::getMonopolyInfo($activityId);
        if(empty($monopolyInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $monopolyDetailList = Static_Data::getMonopolyDetailList($monopolyInfo['id']);
        if(empty($monopolyDetailList)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $batchNo = date('Ymd', $activityInfo['start_time']);
        //玩家重置次数
        $playerMonopolyInfo = Redis('ActivityMonopoly')->getPlayerMonopoly($activityId, $batchNo, $this->uid, array('reset_times', 'all_floor_num', 'move_num'));
        $resetTimes = (int)$playerMonopolyInfo['reset_times'];
        //总次数
        $allMoveNum = (int)$playerMonopolyInfo['move_num'] ?? 0;

        $playerCurrentDetailInfo = Redis('ActivityMonopoly')->getPlayerCurrentMonopoly($activityId, $batchNo, $resetTimes, $this->uid);
        //当前ID
        $currentDetailId = $playerCurrentDetailInfo['detail_id'] ?? 0;
        //累积参与次数奖励
        $floorNum = $playerCurrentDetailInfo['floor_num'] ?? 0;
        //投掷价格
        $param = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ACTIVITY_MONOPOLY, true);
        if(empty($param['cost_num']) || empty($param['pond_ratio'])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $price = isset($param['cost_num'][$floorNum]) ? $param['cost_num'][$floorNum] : end($param['cost_num']);
        $exchange = array();
        //扣资源
        $playerResource = Redis('Resource')->getById($this->uid, array('monopoly_ticket', 'diamond'));
        $monopolyTicket = (int)$playerResource['monopoly_ticket'];
        if(!empty($price)) {
            if($param['cost_type'] == Constant_Param::RESOURCE_TYPE_MONOPOLY_TICKET && $monopolyTicket < $price){
                //行动券不足，使用钻石抵扣
                M("User_Resource")->diamondDeduction($param['cost_type'] , $price, $exchange);
            }else{
                tt_cost_to_exchange(array(array($param['cost_type'], 0, $price)), $exchange);
            }
        }

        if(!empty($monopolyInfo['reward_detail_id'])) {
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($monopolyInfo['reward_detail_id']);
            tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        }

        $index = 1;
        //获取当前格子的索引位置
        $detailIdList = array_keys($monopolyDetailList);
        if(!empty($currentDetailId)) {
            $index = array_search($currentDetailId, $detailIdList) + 1;
        }

        //得到当前格子后面的6个格子
        $detailIds = array_slice($monopolyDetailList, $index, 6, true);
        //不足6个格子取开始位置的格子
        if(count($detailIds) < 6) {
            $addDetailIds = array_slice($monopolyDetailList, 0, 6 - count($detailIds), true);
            $detailIds += $addDetailIds;
        }

        $currentDetailList = array_keys($detailIds);
        //根据权重随机出格子
        $detailId = tt_random_by_weight($detailIds);
        $detailInfo = Static_Data::getMonopolyDetailInfo($detailId);
        if(empty($detailInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }

        //获取当前服奖池金币数量
        $pond = Redis('ActivityMonopoly')->getMonopolyRewardNum($activityId, $batchNo, $monopolyInfo['id']);

        //类型(1=跳动（正数向前，负数向后）|2奖励|3总奖池|4特殊事件)
        if($detailInfo['type'] == 3) {
            //获取奖池
            if(!empty($pond)) {
                if(!$this->addLock('LOCK:WHEEL_BIG:'. $detailInfo['monopoly_id'])){
                    //如果有玩家正在分发奖池，则将当前玩家抽到的奖池奖励替换成普通
                    $detailIds2 = array();
                    foreach ($detailIds as $mDetailId => $weight) {
                        $mDetailInfo = Static_Data::getMonopolyDetailInfo($mDetailId);
                        if(!in_array($mDetailInfo['type'], array(1, 3))) {
                            $detailIds2[$mDetailId] = $weight;
                        }
                    }
                    $detailId = tt_random_by_weight($detailIds2);
                }
            }
        }

        $enFloorDiceNum = $currentFloorDiceNum = 0;
        $currentDetailInfo = Static_Data::getMonopolyDetailInfo($currentDetailId);
        if(!empty($currentDetailInfo['is_end'])) {
            $currentFloorDiceNum = 1;
        } else {
            foreach ($currentDetailList as $size => $sixDetailId) {
                $sixDetailInfo = Static_Data::getMonopolyDetailInfo($sixDetailId);
                if(!empty($sixDetailInfo['is_end'])) {
                    $enFloorDiceNum = $size + 1;
                }
            }
        }
        //骰子大小
        $diceNum = array_search($detailId, $currentDetailList) + 1;

        $playerMonopolyLevel = Redis('ActivityMonopoly')->getPlayerMonopolyLevel($activityId, $batchNo, $resetTimes, $detailId, $this->uid);
        $afterDetailId = $detailId;
        $rewardPond = $rewardNum = 0;
        $endDiceNum = $diceNum;
        $eventInfo = array();
        $this->_monopolyMove($activityId, $batchNo, $detailId, $this->uid, $pond,$exchange, $afterDetailId, $rewardPond, $rewardNum, $eventInfo, $endDiceNum);

        
        if(empty($afterDetailId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $exchangeResult = array();
        if(!empty($exchange)) {
            //活动统计
            $exchangeResult = M('User_Player')->exchange($exchange);
        }


        $afterDetailInfo = Static_Data::getMonopolyDetailInfo($afterDetailId);
        if(!empty($afterDetailInfo['is_reward_show'])) {
            $expireTime = $activityInfo['reward_end_time'] - tt_time() + 86400 * 7;
            $this->_addMonopolyNoticeList($activityId, $batchNo, $this->uid, $afterDetailId, $rewardPond, $rewardNum, $eventInfo, $expireTime);
        }

        $addFloorNum = $floorNum ?? 1;

        $isAddFloorNum = (!empty($currentFloorDiceNum) && $endDiceNum >= $currentFloorDiceNum || !empty($enFloorDiceNum) && $endDiceNum > $enFloorDiceNum) ? 1 : 0;

        $allFloorNum = (int)$playerMonopolyInfo['all_floor_num'];

        $data = array(
            'after_detail_id' => $afterDetailId,
            'detail_id' => $detailId,
            'type' => $afterDetailInfo['type'],
            'item_id' => $afterDetailInfo['item_id'],
            'item_type' => $afterDetailInfo['item_type'],
            'player_monopoly_level' => $playerMonopolyLevel,
            'num' => $rewardNum,
            'pond' => $pond,
            'price' => $price,
            'reward_pond' => $rewardPond,
            'create_time' => tt_time(),
            'reset_times' => $resetTimes,
            'all_floor_num' => $isAddFloorNum ? $allFloorNum + 1 : $allFloorNum,
            'floor_num' => $isAddFloorNum ? $addFloorNum + 1 : $addFloorNum,
        );

        $expireTime = $activityInfo['reward_end_time'] - tt_time() + 86400 * 7;
        //记录玩家骰子记录
        $moveNum = !empty($playerCurrentDetailInfo['move_num']) ? $playerCurrentDetailInfo['move_num'] + 1 : 1;
        Redis('ActivityMonopoly')->setPlayerMonopolyMoveDetail($activityId, $batchNo, $this->uid, $moveNum, $data, $this->playerExpireTime);


        //记录玩家所在格子
        $updateData = array(
            'detail_id' => $afterDetailId,
            'move_num' => 1,
            'floor_num' => $isAddFloorNum ? $addFloorNum + 1 : $addFloorNum,
        );
        Redis('ActivityMonopoly')->setPlayerCurrentMonopoly($activityId, $batchNo, $resetTimes, $this->uid, $updateData, $this->playerExpireTime);

        //设置玩家强手棋投掷详情

        $updatePlayerMonopolyInfo = array(
            'move_num' => 1,
            'all_floor_num' => $isAddFloorNum ? $allFloorNum + 1 : $allFloorNum,
            'create_time' => $now,
        );
        Redis('ActivityMonopoly')->setPlayerMonopoly($activityId, $batchNo, $this->uid, $updatePlayerMonopolyInfo, $this->playerExpireTime);

        $addPond = (int)($price * $param['pond_ratio']) + $pond;
        //设置全服奖池
        Redis('ActivityMonopoly')->setMonopolyRewardNum($activityId, $batchNo, $monopolyInfo['id'], $addPond, $expireTime);

        //推送奖池
        M('User_Socket')->addNotify(1, Constant_Param::SOCKET_PLAYER_DATA, ['monopoly_pond' => [$activityId => $addPond]]);

        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('move_num' => $allMoveNum + 1, 'floor_num' => $updatePlayerMonopolyInfo['all_floor_num']));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);

        $result = array(
            'dice_num' => $diceNum,
            'end_dice_num' => $endDiceNum,
            'event_info' => $eventInfo,
            'after_detail_id' => $afterDetailId,
            'exchange' => $exchangeResult,
        );

        return $result;

    }

    /**
     * @desc 设置广播
     * @param $activityId
     * @param $batchNo
     * @param $playerId   int 玩家id
     * @param $afterDetailId
     * @param $rewardPond
     * @param $rewardNum
     * @param $eventInfo
     * @param $expireTime
     */
    private function _addMonopolyNoticeList($activityId, $batchNo, $playerId, $afterDetailId, $rewardPond, $rewardNum, $eventInfo, $expireTime) {
        //保存到redis
        $eventId = $eventInfo['id'] ?? 0;
        $value = implode(",", array($playerId, $afterDetailId, $rewardPond, $rewardNum, $eventId));
        Redis('ActivityMonopoly')->addMonopolyNoticeList($activityId, $batchNo, $value, self::NOTICE_MAX_NUM - 1, $expireTime);

        $row['activity_id'] = $activityId;
        //推送长链接
        $info = Redis('Player')->getPlayerById($playerId, array("player_name"));
        $row["player_name"] = $info["player_name"];

        $detailInfo = Static_Data::getMonopolyDetailInfo($afterDetailId);

        $info["type"] = $detailInfo['type'];
        $info["item_type"] = $detailInfo['item_type'];
        $info["item_id"] = $detailInfo['item_id'];
        if($detailInfo['type'] == 4 && !empty($eventId)) {
            $eventInfo = Static_Data::getMonopolyEventInfo($eventId);
            $info["item_type"] = $eventInfo['item_type'];
            $info["item_id"] = $eventInfo['item_id'];
        }
        $info['item_info'] = array();
        if($detailInfo['item_type'] == Constant_Param::AWARD_TYPE_ITEM) {
            $teamInfo = Static_Data::getItemInfo($detailInfo['item_id']);
            $info['item_info'] = tt_get_item_info($teamInfo);
        }

        $row["detail_info"] = $info;

        $row["reward_pond"] = $rewardPond;
        $row["num"] = $rewardNum;
        M('User_Socket')->addNotify(1, Constant_Param::SOCKET_PLAYER_DATA, ['activity_monopoly' => ['notice' => $row]]);
    }

    /**
     * @desc 获得广播列表
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function getMonopolyNotice($activityId) {
        $result = array();
        $activityInfo = Static_Data::getActivityInfo($activityId);
        $nowTime = tt_time();
        if(empty($activityInfo['state'])){
            return $result;
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_MONOPOLY){
            return $result;
        }

        //类型(1=跳动（正数向前，负数向后）|2奖励|3总奖池|4特殊事件)
        $batchNo = date('Ymd', $activityInfo['start_time']);
        $list = Redis('ActivityMonopoly')->getMonopolyNoticeList($activityId, $batchNo);

        $detailInfoMap = $userMap = $cardMap = array();
        foreach ($list as $v) {
            list($playerId, $afterDetailId, $rewardPond, $rewardNum, $eventId) = explode(",", $v);
            //获取玩家昵称
            if (isset($userMap[$playerId])) {
                $row["player_name"] = $userMap[$playerId];
            }
            else {
                $info = Redis('Player')->getPlayerById($playerId, array("player_name"));
                $row["player_name"] = $userMap[$playerId] = $info["player_name"];
            }

            //获取卡包名称
            if (isset($detailInfoMap[$afterDetailId])) {
                $row["detail_info"] = $detailInfoMap[$afterDetailId];
            }
            else {
                $detailInfo = Static_Data::getMonopolyDetailInfo($afterDetailId);
                $info["type"] = $detailInfo['type'];
                $info["item_type"] = $detailInfo['item_type'];
                $info["item_id"] = $detailInfo['item_id'];
                if($detailInfo['type'] == 4 && !empty($eventId)) {
                    $eventInfo = Static_Data::getMonopolyEventInfo($eventId);
                    $info["item_type"] = $eventInfo['item_type'];
                    $info["item_id"] = $eventInfo['item_id'];
                }
                $info['item_info'] = array();
                if($detailInfo['item_type'] == Constant_Param::AWARD_TYPE_ITEM) {
                    $teamInfo = Static_Data::getItemInfo($detailInfo['item_id']);
                    $info['item_info'] = tt_get_item_info($teamInfo);
                }
                $row["detail_info"] = $detailInfoMap[$afterDetailId] = $info;
            }
            $row["reward_pond"] = $rewardPond;
            $row["num"] = $rewardNum;

            $result[] = $row;
        }
        return $result;
    }

    /**
     * 骰子奖励逻辑
     * @param $batchNo
     * @param $detailId
     * @param $playerId
     * @param $pond
     * @param array $exchange
     * @param int $afterDetailId
     * @param int $rewardPond
     * @param int $num
     * @param array $eventInfo
     * @param int $endDiceNum
     * @return int
     * @throws Exception
     */
    private function _monopolyMove($activityId, $batchNo, $detailId, $playerId, &$pond, &$exchange = array(), &$afterDetailId = 0, &$rewardPond = 0, &$num = 0, &$eventInfo = array(), &$endDiceNum = 0) {
        //玩家重置次数
        $playerMonopolyInfo = Redis('ActivityMonopoly')->getPlayerMonopoly($activityId, $batchNo, $playerId, array('reset_times'));
        $resetTimes = (int)$playerMonopolyInfo['reset_times'];
        //获取玩家提升格子等级
        $playerMonopolyLevel = Redis('ActivityMonopoly')->getPlayerMonopolyLevel($activityId, $batchNo, $resetTimes, $detailId, $playerId);
        $monopolyDetailInfo = Static_Data::getMonopolyDetailInfo($detailId);
        //根据等级获取数量（奖励或者前进格子数）
        if($monopolyDetailInfo['type'] == 1) {
            $num = $monopolyDetailInfo['refer'];
            $endDiceNum = $endDiceNum + $num;
        } else {
            //等级列表
            $monopolyDetailLevelList = Static_Data::getMonopolyDetailLevelList($detailId);
            if(empty($monopolyDetailLevelList[$playerMonopolyLevel])) {
                E(Constant_Status::PARAM_ERROR);
            }
            $num = $monopolyDetailLevelList[$playerMonopolyLevel]['num'];
        }
        switch ($monopolyDetailInfo['type']) {
            case 1:
                $monopolyDetailList = Static_Data::getMonopolyDetailList($monopolyDetailInfo['monopoly_id']);
                //最大的格子数
                $maxMonopolyNum = count($monopolyDetailList);
                $detailId = $detailId + $num;
                if(empty($monopolyDetailList[$detailId])) {
                    //如果跳动格子数为负数则默认第一个格子
                    $detailList = array_keys($monopolyDetailList);
                    if($detailId < 0) {
                        $detailId = current($detailList);
                    }
                    //如果跳动格子数大于最大的则取最大的格子数
                    if($detailId > $maxMonopolyNum) {
                        $detailId = $detailList[$detailId - $maxMonopolyNum - 1];
                    }
                }

                $afterDetailId = $detailId;
                $num = 0;
                $this->_monopolyMove($activityId, $batchNo, $detailId, $playerId, $pond, $exchange, $afterDetailId, $rewardPond, $num, $eventInfo, $endDiceNum);
                break;
            case 2:
                tt_reward_to_exchange(array(array($monopolyDetailInfo['item_type'], $monopolyDetailInfo['item_id'], $num)), $exchange);
                break;
            case 3:
                if(!empty($pond)) {
                    if(!$this->addLock('LOCK:MONOPOLY_BIG:'. $monopolyDetailInfo['monopoly_id'])){
                        E(Constant_Status::PLAYER_LOCKED);
                    }
                }
                $rewardPond = intval($num * $pond / 100);
                if(empty($rewardPond)) {
                    $rewardPond = $pond;
                    $pond = 0;
                } else {
                    $pond = $pond - $rewardPond;
                }

                if(!empty($rewardPond)) {
                    tt_reward_to_exchange(array(array($monopolyDetailInfo['item_type'], 0, $rewardPond)), $exchange);
                }
                break;
            case 4:
                //事件则用事件奖励
                $weights = Static_Data::getMonopolyEventWeightList();
                $eventId = tt_random_by_weight($weights, 100);
                if(empty($eventId)) {
                    E(Constant_Status::CONFIG_ERROR);
                }

                $eventInfo = Static_Data::getMonopolyEventInfo($eventId);

                if(!empty($eventInfo['item_type'])) {
                    tt_reward_to_exchange(array(array($eventInfo['item_type'], $eventInfo['item_id'], $num)), $exchange);
                }

                break;
        }
    }

    /**
     * 升级格子等级
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function upgradePlayerMonopolyLevel($activityId) {
        $this->addLock();
        $activityInfo = Static_Data::getActivityInfo($activityId);
        $now = tt_time();
        if (empty($activityInfo["state"]) || $now >= $activityInfo['reward_end_time']) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        } else if ($now < $activityInfo["start_time"]) {
            E(Constant_Status::ACTIVITY_NOT_BEGIN);
        }else if ($activityInfo["type"] != Constant_Param::ACTIVITY_TYPE_MONOPOLY) {
            E(Constant_Status::PARAM_ERROR);
        }

        $monopolyInfo = Static_Data::getMonopolyInfo($activityId);
        if(empty($monopolyInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $monopolyDetailList = Static_Data::getMonopolyDetailList($monopolyInfo['id']);
        if(empty($monopolyDetailList)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $batchNo = date('Ymd', $activityInfo['start_time']);
        //玩家重置次数
        $playerMonopolyInfo = Redis('ActivityMonopoly')->getPlayerMonopoly($activityId, $batchNo, $this->uid, array('reset_times'));
        $resetTimes = (int)$playerMonopolyInfo['reset_times'];
        $playerCurrentDetailInfo = Redis('ActivityMonopoly')->getPlayerCurrentMonopoly($activityId, $batchNo, $resetTimes, $this->uid);
        $currentDetailId = $playerCurrentDetailInfo['detail_id'] ?? 0;
        if(empty($monopolyDetailList[$currentDetailId])) {
           E(Constant_Status::PARAM_ERROR);
        }

        //获取当前格子等级
        $monopolyLevel = Redis('ActivityMonopoly')->getPlayerMonopolyLevel($activityId, $batchNo, $resetTimes, $currentDetailId, $this->uid);
        $monopolyLevelList = Static_Data::getMonopolyDetailLevelList($currentDetailId);
        if(empty($monopolyLevelList)) {
           E(Constant_Status::PARAM_ERROR);
        }

        if($monopolyLevel >= count($monopolyLevelList) - 1) {
            E(Constant_Status::ACTIVITY_MONOPOLY_LEVEL_MAX);
        }
        //升级格子消耗
        $param = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ACTIVITY_MONOPOLY, true);

        if(empty($param['upgrade_cost'])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $exchange = array();
        tt_cost_to_exchange(array(array($param['upgrade_cost_type'], 0, $param['upgrade_cost'])), $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);


        //添加玩家格子等级
        $updateData = array(
            'level' => 1,
            'create_time' => tt_time(),
        );
        Redis('ActivityMonopoly')->setPlayerMonopolyLevel($activityId, $batchNo, $resetTimes, $currentDetailId, $this->uid, $updateData, $this->playerExpireTime);

        return array(
            'exchange' => $exchangeResult,
        );

    }

    /**
     * 重置
     * @param $activityId
     * @return array|int
     * @throws Exception
     */
    public function restPlayerMonopoly($activityId) {
        $this->addLock();
        $activityInfo = Static_Data::getActivityInfo($activityId);
        $now = tt_time();
        if (empty($activityInfo["state"]) || $now >= $activityInfo['reward_end_time']) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        } else if ($now < $activityInfo["start_time"]) {
            E(Constant_Status::ACTIVITY_NOT_BEGIN);
        }else if ($activityInfo["type"] != Constant_Param::ACTIVITY_TYPE_MONOPOLY) {
            E(Constant_Status::PARAM_ERROR);
        }
        $monopolyInfo = Static_Data::getMonopolyInfo($activityId);
        if(empty($monopolyInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $param = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ACTIVITY_MONOPOLY, true);
        if(empty($param['reset_cost'])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $exchange = array();
        tt_cost_to_exchange(array(array($param['reset_cost_type'], 0, $param['reset_cost'])), $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        $batchNo = date('Ymd', $activityInfo['start_time']);

        //设置玩家强手棋投掷详情 更新重置次数
        $playerMonopolyInfo = array(
            'reset_times' => 1,
        );
        Redis('ActivityMonopoly')->setPlayerMonopoly($activityId, $batchNo, $this->uid, $playerMonopolyInfo, $this->playerExpireTime);

        return array(
            'exchange' => $exchangeResult,
        );

    }
}