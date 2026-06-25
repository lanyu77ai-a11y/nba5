<?php

class Model_User_ActivityTreasure extends Model_User_Activity {

    private $redis;
    //礼包
    const GIFT_TYPE = 2;
    //商店
    const SHOP_TYPE = 3;
    //大奖
    const MAX_REWARD_TYPE = 4;

    //每次随机得商品数量
    const SHOP_NUM = 3;

    //最大扔骰子的次数
    const MAX_GUESS_TIMES = 10;

    public function __construct(){
        parent::__construct();
        $this->redis = Redis('ActivityTreasure');
    }

    /**
     * NBA2改版：覆写checkActivity，兼容球场宝藏换皮互动（type=135）
     */
    protected function checkActivity($activity, $activityType, $checkEndField = 'end_time') {
        if ($activityType == Constant_Param::ACTIVITY_TYPE_TREASURE
            && !empty($activity['type'])
            && $activity['type'] == Constant_Param::ACTIVITY_TYPE_COURT_TREASURE) {
            $activityType = Constant_Param::ACTIVITY_TYPE_COURT_TREASURE;
        }
        return parent::checkActivity($activity, $activityType, $checkEndField);
    }

    /**
     * 获得抽奖列表
     * @param $activityId
     * @return array|bool
     * @throws Exception
     */
    function getTreasureIndex($activityId) {
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_TREASURE, 'reward_end_time');
        $treasureList = Static_Data::getActivityTreasureList($activityId);
        if(empty($treasureList)) {
            E(Constant_Status::PARAM_ERROR);
        }
        
        //类型(0普通奖励1=回到起点|2超值礼包|3黑市商店|4大奖)
        $list = array();
        //获取玩家当前所在的格子
        $playerTreasureInfo = $this->redis->getPlayerTreasure($activityId, $activityInfo['batch_no'], $this->uid);
        //总圈数
        $floorNum = $playerTreasureInfo['floor_num'] ?? 0;
        //总次数
        $moveNum = $playerTreasureInfo['move_num'] ?? 0;
        //礼包数量
        $giftTimes = $playerTreasureInfo['gift_times'] ?? 0;
        //商品数量
        $shopTimes = $playerTreasureInfo['shop_times'] ?? 0;
        $currentTreasureId = $playerTreasureInfo['treasure_id'] ?? 0;
//        current(array_keys($treasureList))
        //投掷价格
        $args = json_decode($activityInfo['arg'], true);
        $costItemId = $args['cost_item_id'];
        $costItemNum = $args['cost_item_num'];
        $hasItemNum = M('User_PlayerBag')->getItemNum($args['cost_item_id']);

        //固定骰子道具
        $hasAppointItemNum = M('User_PlayerBag')->getItemNum($args['appoint_item_id']);

        $info = array();
        foreach ($treasureList as $treasureId => $weight) {
            $treasureInfo = Static_Data::getActivityTreasureInfo($treasureId);
            $info['id'] = $treasureId;
            $info['type'] = $treasureInfo['type'];
            $info['image'] = $treasureInfo['image'];
            $info['description'] = $treasureInfo['description'];
            $info['reward_info'] = array();
            $info['max_reward_list'] = array();
            $info['gift_list'] = array();
            $info['shop_list'] = array();
            switch ($treasureInfo['type']) {
                case 2:
                    //获取礼包列表
                    if(!empty($giftTimes)) {
                        for ($i = 1; $i <= $giftTimes; $i++) {
                            $giftInfo = $this->redis->getPlayerTreasureGift($activityId, $activityInfo['batch_no'], $this->uid, $i);
                            if(empty($giftInfo)) {
                                continue;
                            }

                            $giftInfo['gift_id'] = (int)$giftInfo['gift_id'];
                            $giftInfo['times'] = $i;
                            $staticGiftInfo = Static_Data::getActivityTreasureGiftInfo($giftInfo['gift_id']);
                            if (empty($staticGiftInfo)) {
                                continue;
                            }
                            $giftInfo['buy_type'] = $staticGiftInfo['buy_type'] ?? 0;
                            $giftInfo['buy_item_id'] = $staticGiftInfo['buy_item_id'] ?? 0;
                            $giftInfo['init_price'] = $staticGiftInfo['price'] ?? 0;
                            $giftInfo['price'] = $staticGiftInfo['price'] ?? 0;
                            if(!empty($giftInfo['rebate'])) {
                                $giftInfo['price'] = bcdiv(bcmul($staticGiftInfo['price'] ?? 0, $giftInfo['rebate']), 10);
                            }
                            $giftInfo['end_time'] = $giftInfo['create_time'] + ($staticGiftInfo['valid_times'] ?? 0);
                            if($giftInfo['end_time'] < time()) {
                                continue;
                            }
                            $rewardInfo = Static_Data::getRewardDetailInfo($staticGiftInfo['reward_detail_id']);
                            $giftInfo['reward_info'] = array();
                            if(!empty($rewardInfo)){
                                $giftInfo['reward_info'] = tt_get_view_rewards($rewardInfo['awards']);
                            }
                            $info['gift_list'][] = $giftInfo;
                        }
                    }
                    break;
                case 3:
                    //黑市商店
                    if(!empty($shopTimes)) {
                        for ($i = 1; $i <= $shopTimes; $i++) {
                            $shopInfo = $this->redis->getPlayerTreasureShop($activityId, $activityInfo['batch_no'], $this->uid, $i);
                            if(empty($shopInfo)) {
                               continue;
                            }

                            $shopInfo['end_time'] = $shopInfo['create_time'] + $args['valid_times'];
                            if($shopInfo['end_time'] < time()) {
                                continue;
                            }

                            $shoIds = json_decode($shopInfo['shop_ids'], true);
                            $shopInfo['shop_list'] = array();
                            foreach ($shoIds as $shoId => $shopDesc) {
                                $staticShopInfo = Static_Data::getActivityTreasureShopInfo($shoId);
                                if (empty($staticShopInfo)) {
                                    continue;
                                }
                                $shopAwards = tt_get_view_rewards(array(array($staticShopInfo['sell_type'] ?? 0, $staticShopInfo['sell_item_id'] ?? 0, $staticShopInfo['sell_num'] ?? 0)));
                                $shopInfo['shop_list'][] = array(
                                    'id' => $shoId,
                                    'reward_info' => current($shopAwards),
                                    'init_price' => $staticShopInfo['price'] ?? 0,
                                    'price' => bcdiv(bcmul($staticShopInfo['price'] ?? 0, $shopDesc['rebate'] ?? 0), 10),
                                    'rebate' => $shopDesc['rebate'] ?? 0,
                                    'buy_num' => $shopDesc['buy_num'] ?? 0,
                                    'buy_type' => $staticShopInfo['buy_type'] ?? 0,
                                    'buy_item_id' => $staticShopInfo['buy_item_id'] ?? 0,
                                    'limit_times' => $staticShopInfo['limit_times'] ?? 0,
                                );
                            }

                            unset($shopInfo['shop_ids']);
                            $shopInfo['times'] = $i;
                            $info['shop_list'][] = $shopInfo;
                        }
                    }
                    break;
                case 4:
                    //大奖
                    $rewardList = Static_Data::getActivityTreasureRewardList($treasureId);
                    $maxRewardInfo = array();
                    foreach ($rewardList as $treasureRewardId => $rewardWeight) {
                        $treasureRewardInfo = Static_Data::getActivityTreasureRewardInfo($treasureRewardId);
                        $rewardInfo = Static_Data::getRewardDetailInfo($treasureRewardInfo['reward_detail_id']);
                        $maxRewardInfo['reward_info'] = tt_get_view_rewards($rewardInfo['awards']);
                        $maxRewardInfo['rebate'] = $treasureRewardInfo['rebate'];
                        $info['max_reward_list'][] = $maxRewardInfo;
                    }
                    break;
                default:
                    $rewardInfo = Static_Data::getRewardDetailInfo($treasureInfo['reward_detail_id']);
                    if(!empty($rewardInfo)){
                        $info['reward_info'] = tt_get_view_rewards($rewardInfo['awards']);
                    }
            }
            $list[] = $info;
        }

        //红点

        //通行证任务
        $sublist = Static_Data::getActivitySubList($activityInfo['pid']);
        $passportTaskRed = $passportRed = 0;
        foreach ($sublist as $activity) {
            if($activity['type'] == Constant_Param::ACTIVITY_PASSPORT) {
                //通行证
                $activity['batch_no'] = date('Ymd', $activity['start_time']);
                $passportRed = M('User_ActivityPassport')->getActivityPassportRed($activity);
                $passportTaskRed = M('User_Activity')->getActivityFlag($activity['id'], $activityInfo['group']);
                break;
            }
        }
        //圈数任务红点
        $pointsRewardList = Static_Data::getPointsRewardList(Constant_Param::ACTIVITY_TREASURE_POINTS_TYPE, $activityInfo['id']);
        $pointsRed = 0;
        foreach ($pointsRewardList as $pointsRewardId) {
            $scoreRewardInfo = Static_Data::getPointsRewardInfo($pointsRewardId);
            if($floorNum < $scoreRewardInfo['num']) {
                continue;
            }
            $hasReceived = $this->redis->getPlayerTreasurePointsReward($activityInfo['id'], $activityInfo['batch_no'], $this->uid, $pointsRewardId);
            if(empty($hasReceived)) {
                $pointsRed = 1;
                break;
            }
        }

        $result = array(
            'treasure_id' => $currentTreasureId,
            'list' => $list,
            'cost_item_id' => $costItemId,
            'cost_item_num' => $costItemNum,
            'floor_num' => $floorNum,
            'content' => $activityInfo['content'],
            'has_appoint_item_num' => $hasAppointItemNum,
            'has_item_num' => $hasItemNum,
            'passport_red' => $passportRed,
            'passport_task_red' => $passportTaskRed,
            'points_red' => $pointsRed,
        );

        //礼包列表
        M('User_Activity')->getGiftTimeLimitArg($activityInfo, $result);

        return $result;
    }

    /**
     * 积分奖励列表
     * @param $activityId
     * @return array[]
     * @throws Exception
     */
    public function getPointsReward($activityId) {
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_TREASURE, 'reward_end_time');

        //获取详情
        $playerTreasureInfo = $this->redis->getPlayerTreasure($activityId, $activityInfo['batch_no'], $this->uid);
        //圈数
        $floorNum = $playerTreasureInfo['floor_num'] ?? 0;
        //次数
        $moveNum = $playerTreasureInfo['move_num'] ?? 0;
        $pointsRewardList = Static_Data::getPointsRewardList(Constant_Param::ACTIVITY_TREASURE_POINTS_TYPE, $activityId);

        $rewardList = array();
        foreach ($pointsRewardList as $pointsRewardId) {
            $scoreRewardInfo = Static_Data::getPointsRewardInfo($pointsRewardId);
            $rewardInfo = Static_Data::getRewardDetailInfo($scoreRewardInfo['reward_detail_id']);
            if(!empty($rewardInfo)){
                $scoreRewardInfo['reward_info'] = tt_get_view_rewards($rewardInfo['awards']);
            }
            //is_receive 0未达成  1可领取 2已领取
            //获取玩家领取状态
            $scoreRewardInfo['is_receive'] = 0;
            //获取领奖记录
            $hasReceived = $this->redis->getPlayerTreasurePointsReward($activityId, $activityInfo['batch_no'], $this->uid, $pointsRewardId);
            if($floorNum >= $scoreRewardInfo['num']) {
                $scoreRewardInfo['is_receive'] = 1;
            }
            if(!empty($hasReceived)) {
                $scoreRewardInfo['is_receive'] = 2;
            }

            $rewardList[] = $scoreRewardInfo;
        }

        return array(
            'list' => $rewardList,
            'floor_num' => $floorNum,
        );
    }

    /**
     * 领取投掷次数奖励
     * @param $activityId
     * @param $pointsRewardId
     * @return array|int
     * @throws Exception
     */
    public function receivePointsReward($activityId, $pointsRewardId) {
        $this->addLock();
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_TREASURE, 'reward_end_time');
        $pointsRewardInfo = Static_Data::getPointsRewardInfo($pointsRewardId);
        if(empty($pointsRewardInfo)) {
            E(Constant_Status::CONFIG_ERROR);
        }
        if($pointsRewardInfo['type'] != Constant_Param::ACTIVITY_TREASURE_POINTS_TYPE) {
            E(Constant_Status::PARAM_ERROR);
        }

        //获取领奖记录
        $hasReceived = $this->redis->getPlayerTreasurePointsReward($activityId, $activityInfo['batch_no'], $this->uid, $pointsRewardId);
        if(!empty($hasReceived)) {
            E(Constant_Status::REWARD_HAS_DRAW);
        }

        //获取详情
        $playerTreasureInfo = $this->redis->getPlayerTreasure($activityId, $activityInfo['batch_no'], $this->uid);
        //累积圈数
        $floorNum = $playerTreasureInfo['floor_num'] ?? 0;

        if(empty($floorNum) || $floorNum < $pointsRewardInfo['num']) {
            E(Constant_Status::ACTIVITY_NOT_ENOUGH);
        }

        // 发奖励
        $exchange = array();
        $reward = Static_Data::getRewardDetailInfo($pointsRewardInfo["reward_detail_id"]);
        tt_reward_to_exchange($reward["awards"], $exchange);
        $exchangeResult = M("User_Player")->exchange($exchange);

        //添加领取奖励记录
        $this->redis->setPlayerTreasurePointsReward($activityId, $activityInfo['batch_no'], $this->uid, $pointsRewardId, array('create_time' => tt_time()), $this->playerExpireTime);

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
     * @param $num //投掷次数
     * @param $appoint //指定点数
     * @return array|bool|int
     * @throws Exception
     */
    public function guessTreasure($activityId, $num, $appoint) {
        $this->addLock();
        //不能超过最大次数
        if($num > self::MAX_GUESS_TIMES) {
            E(Constant_Status::PARAM_ERROR);
        }
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_TREASURE);

        //投掷价格
        $args = json_decode($activityInfo['arg'], true);
        $costItemId = $args['cost_item_id'];
        $costItemNum = $args['cost_item_num'];
        if(empty($costItemNum) || empty($costItemId)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $exchange = array();
        //指定骰子大小 需要消耗指定道具
        if(!empty($appoint)) {
            if(empty($args['appoint_item_id'])) {
                E(Constant_Status::CONFIG_ERROR);
            }
            if($num > 1) {
                E(Constant_Status::PARAM_ERROR);
            }
            //获取宝藏骰子道具数量
            $hasAppointItemNum = M('User_PlayerBag')->getItemNum($args['appoint_item_id']);
            if(empty($hasAppointItemNum)) {
                E(Constant_Status::ITEM_NOT_ENOUGH);
            }
            //扣道具
            tt_cost_to_exchange(array(array(Constant_Param::AWARD_TYPE_ITEM, $args['appoint_item_id'], $num)), $exchange);
            $upDateRed['cost_appoint_item_num'] = 1;
        } else {
            //获取宝藏骰子道具数量
            $hasItemNum = M('User_PlayerBag')->getItemNum($costItemId);
            if($hasItemNum < $costItemNum * $num) {
                E(Constant_Status::ITEM_NOT_ENOUGH);
            }
            $upDateRed['cost_item_num'] = $num;
            //扣资源
            tt_cost_to_exchange(array(array(Constant_Param::AWARD_TYPE_ITEM, $costItemId, $costItemNum * $num)), $exchange);
        }

        $now = tt_time();

        $treasureList = Static_Data::getActivityTreasureList($activityId);
        if(empty($treasureList)) {
            E(Constant_Status::PARAM_ERROR);
        }

        //获取详情
        $playerTreasureInfo = $this->redis->getPlayerTreasure($activityId, $activityInfo['batch_no'], $this->uid, array('move_num', 'treasure_id', 'gift_times', 'shop_times'));

        //次数
        $moveNum = (int)$playerTreasureInfo['move_num'];
        //当前所在ID
        $treasureId = (int)$playerTreasureInfo['treasure_id'];
        $giftTimes = (int)$playerTreasureInfo['gift_times'];
        $shopTimes = (int)$playerTreasureInfo['shop_times'];

        //每次参与的额外奖励
        $viewRewardInfo = array();
        if(!empty($args['reward_detail_id'])) {
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($args['reward_detail_id']);
            $viewRewardInfo = tt_get_view_rewards($rewardDetailInfo['awards']);
            tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange, $num);
        }

        $index = 0;
        //获取当前格子的索引位置
        $detailIdList = array_keys($treasureList);

        //获取到的礼包格子和黑市商店格子的次数
        $upData['gift_times'] = $upData['shop_times'] = $upData['floor_num'] = 0;
        $list = $info = array();

        //循环参与
        for ($i = 0; $i < $num; $i++) {
            //根据当前的位置
            if(!empty($treasureId)) {
                $index = array_search($treasureId, $detailIdList) + 1;
            }
            //得到当前格子后面的6个格子
            $treasureIds = array_slice($treasureList, $index, 6, true);
            //不足6个格子取开始位置的格子
            if(count($treasureIds) < 6) {
                $addTreasureIds = array_slice($treasureList, 0, 6 - count($treasureIds), true);
                $treasureIds += $addTreasureIds;
            }
            $currentTreasureList = array_keys($treasureIds);
            if(!empty($appoint)) {
                $diceNum = $appoint - 1;
                //指定骰子点数
                $treasureId = $currentTreasureList[$diceNum];
                //骰子大小
                $info['dice_num'] = $appoint;
            } else {
                //根据权重随机出格子
                $treasureId = tt_random_by_weight($treasureIds);
                $diceNum = array_search($treasureId, $currentTreasureList);
                //骰子大小
                $info['dice_num'] = $diceNum + 1;
            }


            $detailInfo = Static_Data::getActivityTreasureInfo($treasureId);
            if(empty($detailInfo)) {
                E(Constant_Status::PARAM_ERROR);
            }

            //当前随机到的格子
            $info['treasure_info']['type'] = $detailInfo['type'];
            $info['treasure_info']['image'] = $detailInfo['image'];
            $info['base_reward_info'] = $viewRewardInfo;
            $info['reward_info'] = $info['max_reward_info'] = array();

            //判断是否需要累加圈数
            if(!empty($detailInfo['is_end'])) {
                $upData['floor_num'] ++;
            } else {
                $endSize = $hasEnd = 0;
                foreach ($currentTreasureList as $size => $sixDetailId) {
                    $sixDetailInfo = Static_Data::getActivityTreasureInfo($sixDetailId);
                    if(!empty($sixDetailInfo['is_end'])) {
                        $hasEnd = 1;
                        $endSize = $size;
                        break;
                    }
                }
                if(!empty($hasEnd) && $diceNum >= $endSize) {
                    $upData['floor_num'] ++;
                }
            }

            //类型(0普通奖励1=回到起点|2超值礼包|3黑市商店|4大奖)
            switch ($detailInfo['type']) {
                case 1:
                    //重置当前位置到起点
                    $treasureId = 0;
                    $upData['floor_num'] ++;
                    break;
                case 2:
                    //获取礼包列表
                    $giftList = Static_Data::getActivityTreasureGiftList($activityId);
                    //根据权重随机出礼包
                    $giftId = tt_random_by_weight($giftList);
                    //礼包
                    $upData['gift_times'] ++;
                    $this->redis->setPlayerTreasureGift($activityId, $activityInfo['batch_no'], $this->uid, $upData['gift_times'] + $giftTimes, array('gift_id' => $giftId, 'create_time' => $now), $this->playerExpireTime);
                    break;
                case 3:
                    //黑市商店
                    $shopList = Static_Data::getActivityTreasureShopList($activityId);
                    $shopIds = array();
                    for($shopNum = 0; $shopNum < self::SHOP_NUM; $shopNum++) {
                        //根据权重随机出礼包
                        $shopId = tt_random_by_weight($shopList);
                        //随机出价格
                        $staticShopInfo = Static_Data::getActivityTreasureShopInfo($shopId);
                        $rebates = json_decode($staticShopInfo['rebate'], true);
                        $rebate = tt_random_by_weight($rebates);
                        $shopIds[$shopId]['rebate'] = $rebate;
                        unset($shopList[$shopId]);
                    }

                    //商品
                    $upData['shop_times'] ++ ;
                    $this->redis->setPlayerTreasureShop($activityId, $activityInfo['batch_no'], $this->uid, $upData['shop_times'] + $shopTimes, array('shop_ids' => json_encode($shopIds), 'create_time' => $now), $this->playerExpireTime);
                    break;
                case 4:
                    //大奖
                    $rewardList = Static_Data::getActivityTreasureRewardList($treasureId);
                    $treasureRewardId = tt_random_by_weight($rewardList);
                    $treasureRewardInfo = Static_Data::getActivityTreasureRewardInfo($treasureRewardId);
                    $rewardInfo = Static_Data::getRewardDetailInfo($treasureRewardInfo['reward_detail_id']);
                    tt_reward_to_exchange($rewardInfo['awards'], $exchange);
                    $info['max_reward_info'] = tt_get_view_rewards($rewardInfo['awards']);
                    break;
                default:
                    $rewardInfo = Static_Data::getRewardDetailInfo($detailInfo['reward_detail_id']);
                    tt_reward_to_exchange($rewardInfo['awards'], $exchange);
                    $info['reward_info'] = tt_get_view_rewards($rewardInfo['awards']);
            }
            $list[] = $info;
        }

        //最后所在格子
        $upData['treasure_id'] = $treasureId;

        //更新榜单 次数
        //时间戳排序
        $timeScore = tt_rank_decimal($now);
        $rankNum = $moveNum + $num + $timeScore;
        $expireTime = $activityInfo['reward_end_time'] - $now + 86400 * 7;
        $this->redis->addPlayerTreasureRank($activityId, $activityInfo['batch_no'], $this->serverId, $this->uid, $rankNum, $expireTime);

        $upData['move_num'] = $rankNum;
        $upData['create_time'] = $now;
        $exchangeResult = array();
        if(!empty($exchange)) {
            //活动统计
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        //写入玩家信息
        $this->redis->setPlayerTreasure($activityId, $activityInfo['batch_no'], $this->uid, $upData, $this->playerExpireTime);

        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], $upDateRed);
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);

        $result = array(
            'list' => $list,
            'exchange' => $exchangeResult,
        );
        return $result;
    }

    /**
     * 购买格子礼包列表
     * @param $activityId
     * @return array
     */
    public function buyTreasureGift($activityId, $times) {
        $this->addLock();
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_TREASURE, 'reward_end_time');

        //获取详情
        $playerTreasureInfo = $this->redis->getPlayerTreasure($activityId, $activityInfo['batch_no'], $this->uid, array('gift_times'));
        $giftTimes = (int)$playerTreasureInfo['gift_times'];
        if($times > $giftTimes) {
            E(Constant_Status::PARAM_ERROR);
        }
        $giftInfo = $this->redis->getPlayerTreasureGift($activityId, $activityInfo['batch_no'], $this->uid, $times);
        if(!empty($giftInfo['buy_time'])) {
            E(Constant_Status::ACTIVE_ONLY_BUY_ONE);
        }
        if(empty($giftInfo['gift_id'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        if(empty($giftInfo['rebate'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $staticGiftInfo = Static_Data::getActivityTreasureGiftInfo($giftInfo['gift_id']);
        if(empty($staticGiftInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }

        if(empty($staticGiftInfo['reward_detail_id'])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        if($giftInfo['create_time'] + $staticGiftInfo['valid_times'] < time()) {
            E(Constant_Status::EXPIRE_BUY_TIME);
        }
        $exchange = array();
        //消耗资源
        $costNum = bcdiv(bcmul($staticGiftInfo['price'], $giftInfo['rebate']), 10);
        tt_cost_to_exchange(array(array($staticGiftInfo['buy_type'], $staticGiftInfo['buy_item_id'], $costNum)), $exchange);
        //给奖励
        $rewardInfo = Static_Data::getRewardDetailInfo($staticGiftInfo['reward_detail_id']);
        tt_reward_to_exchange($rewardInfo['awards'], $exchange);

        $exchangeResult = array();
        if(!empty($exchange)) {
            //活动统计
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        $this->redis->setPlayerTreasureGift($activityId, $activityInfo['batch_no'], $this->uid, $times, array('buy_time' => tt_time()), $this->playerExpireTime);

        return array(
            'exchange' => $exchangeResult,
        );
    }

    /**
     * 砍价商品
     * @param $activityId
     * @param $times
     * @return array
     * @throws Exception
     */
    public function giftBargainDown($activityId, $times) {
        $this->addLock();
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_TREASURE, 'reward_end_time');

        //获取详情
        $playerTreasureInfo = $this->redis->getPlayerTreasure($activityId, $activityInfo['batch_no'], $this->uid, array('gift_times'));
        $giftTimes = (int)$playerTreasureInfo['gift_times'];
        if($times > $giftTimes) {
            E(Constant_Status::PARAM_ERROR);
        }
        $giftInfo = $this->redis->getPlayerTreasureGift($activityId, $activityInfo['batch_no'], $this->uid, $times);
        if(empty($giftInfo['gift_id'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        if(!empty($giftInfo['rebate'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $staticGiftInfo = Static_Data::getActivityTreasureGiftInfo($giftInfo['gift_id']);
        if(empty($staticGiftInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $rebates = json_decode($staticGiftInfo['rebate'], true);
        $rebate = tt_random_by_weight($rebates);
        $this->redis->setPlayerTreasureGift($activityId, $activityInfo['batch_no'], $this->uid, $times, array('rebate' => $rebate, 'update_time' => time()), $this->playerExpireTime);
        return array(
           'rebate' => $rebate,
        );
    }

    /**
     * 购买格子商品
     * @param $activityId
     * @return array
     */
    public function buyTreasureShop($activityId, $times, $shopId, $num) {
        $this->addLock();
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_TREASURE, 'reward_end_time');

        //获取详情
        $playerTreasureInfo = $this->redis->getPlayerTreasure($activityId, $activityInfo['batch_no'], $this->uid, array('shop_times'));
        $shopTimes = (int)$playerTreasureInfo['shop_times'];
        if($times > $shopTimes) {
            E(Constant_Status::PARAM_ERROR);
        }
        $shopInfo = $this->redis->getPlayerTreasureShop($activityId, $activityInfo['batch_no'], $this->uid, $times);
        if(empty($shopInfo['shop_ids'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $shopIds = json_decode($shopInfo['shop_ids'], true);
        if(!isset($shopIds[$shopId])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $staticShopInfo = Static_Data::getActivityTreasureShopInfo($shopId);
        if(empty($staticShopInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }

        //已购买次数
        $buyNum = $shopIds[$shopId]['buy_num'] ?? 0;
        if($buyNum + $num > $staticShopInfo['limit_times']) {
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = time();
        $args = json_decode($activityInfo['arg'], true);
        if($shopInfo['create_time'] + $args['valid_times'] < $nowTime) {
            E(Constant_Status::EXPIRE_BUY_TIME);
        }

        $exchange = array();
        //消耗资源
        $costNum = bcmul($staticShopInfo['price'], $shopIds[$shopId]['rebate'] / 10) * $num;
        tt_cost_to_exchange(array(array($staticShopInfo['buy_type'], $staticShopInfo['buy_item_id'], $costNum)), $exchange);
        //给奖励
        tt_reward_to_exchange(array(array($staticShopInfo['sell_type'], $staticShopInfo['sell_item_id'], $staticShopInfo['sell_num'])), $exchange);
        $exchangeResult = array();
        if(!empty($exchange)) {
            //活动统计
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        //更新购买数量
        $shopIds[$shopId]['buy_num'] = $buyNum + $num;
        $shopIds[$shopId]['buy_time'] = $nowTime;
        $this->redis->setPlayerTreasureShop($activityId, $activityInfo['batch_no'], $this->uid, $times, array('shop_ids' => json_encode($shopIds)), $this->playerExpireTime);

        return array(
            'exchange' => $exchangeResult,
        );
    }

    /**
     * 排行
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function getRankRewardList($activityId) {
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_TREASURE, 'reward_end_time');

        //获取排名奖励最低上榜信息
        $staticRankRewardMinLimitNumInfo = Static_Data::getRankRewardMinLimitNumInfo(Constant_Param::RANK_REWARD_TYPE_ACTIVITY_TREASURE, $activityId);
        $minRankScore = !empty($staticRankRewardMinLimitNumInfo['limit_num']) ? $staticRankRewardMinLimitNumInfo['limit_num'] : 1;
        $rankKey = $this->redis->getRankKey($activityId, $activityInfo['batch_no'], $this->serverId);
        return $this->getRankList(Constant_Param::RANK_REWARD_TYPE_ACTIVITY_TREASURE, $activityId, $rankKey, $minRankScore);
    }

    /**
     * 活动结束自动发奖
     * @return bool
     */
    public function cronActivityTreasureRankReward() {
        $nowTime = tt_time();
        $serverList = Static_Data::getOpenServerList();
        foreach ($serverList as $serverInfo) {
            //获取活动详情（同时兼容球场宝藏/决胜时刻 type=135）
            $activityList = array_merge(
                Static_Data::getTypeLastFinishActivity($serverInfo['id'], Constant_Param::ACTIVITY_TYPE_TREASURE) ?: [],
                Static_Data::getTypeLastFinishActivity($serverInfo['id'], Constant_Param::ACTIVITY_TYPE_COURT_TREASURE) ?: []
            );
            if (!$activityList) {
                continue;
            }

            foreach ($activityList as $activityInfo) {
                //获取当前类型活动
                if(empty($activityInfo)) {
                    continue;
                }

                $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_ACTIVITY_TREASURE, $activityInfo['id']);
                if(empty($staticRankRewardList)) {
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
                $lockKey = tt_create_rkey(array('LOCK_ACTIVITY_TREASURE_RANK_REWARD', $serverInfo['id'], $batchNo, $activityInfo['id']));
                $lockResult = $this->addLock($lockKey, 86400, false);
                if(!$lockResult) {
                    continue;
                }

                $baseMessageId = 0;
                $messageList = $rankRewardList = [];
                $scoreLimits = [];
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

                $minScore = 0;
                $rankKey = $this->redis->getRankKey($activityInfo['id'], $batchNo, $serverInfo['id']);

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
                        if ($baseMessageId) {
                            $messageIds = [$baseMessageId];
                        }

                        //上榜的玩家才有额外奖励(并且积分要大于系统配置的限制次数)
                        if(isset($rankRewardList[$rank])) {
                            if(isset($scoreLimits[$rank])) {
                                while($rank <= count($scoreLimits)) {
                                    if($intScore >= $scoreLimits[$rank]) {
                                        break;
                                    }
                                    ++$rank;
                                }
                            }

                            if(!empty($rankRewardList[$rank])) {
                                $messageIds[] = $rankRewardList[$rank];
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
     * 红点
     * @param $activityInfo
     * @param $info
     * @return int
     * @throws Exception
     */
    public function getActivityTreasureRed($activityInfo, $info = array()) {
        //投掷价格
        $flag = 0;
        $args = json_decode($activityInfo['arg'], true);
        $costItemNum = $args['cost_item_num'];
        $hasItemNum = M('User_PlayerBag')->getItemNum($args['cost_item_id']);
        $currentCostNum = $info['cost_item_num'] ?? 0;
        if($hasItemNum - $currentCostNum >= $costItemNum) {
            return 1;
        }

        //固定骰子道具
        $currentCostAppointNum = $info['cost_appoint_item_num'] ?? 0;
        $hasAppointItemNum = M('User_PlayerBag')->getItemNum($args['appoint_item_id']);
        if($hasAppointItemNum - $currentCostAppointNum > 0) {
            return 1;
        }

        //圈数任务奖励
        $playerTreasureInfo = $this->redis->getPlayerTreasure($activityInfo['id'], $activityInfo['batch_no'], $this->uid);
        //圈数
        $floorNum = $playerTreasureInfo['floor_num'] ?? 0;
        $currentPointsId = $info['points_id'] ?? 0;
        $pointsRewardList = Static_Data::getPointsRewardList(Constant_Param::ACTIVITY_TREASURE_POINTS_TYPE, $activityInfo['id']);
        foreach ($pointsRewardList as $pointsRewardId) {
            if($currentPointsId == $pointsRewardId) {
                continue;
            }
            $scoreRewardInfo = Static_Data::getPointsRewardInfo($pointsRewardId);
            if($floorNum < $scoreRewardInfo['num']) {
                continue;
            }
            $hasReceived = $this->redis->getPlayerTreasurePointsReward($activityInfo['id'], $activityInfo['batch_no'], $this->uid, $pointsRewardId);
            if(empty($hasReceived)) {
                $flag = 1;
                break;
            }
        }

        //礼包
        if(empty($flag)){
            if(!empty($args['gift_activity_id']) && !empty($args['gift_type'])){
                $giftActivity = Static_Data::getServerActivityInfo($this->serverId, $args['gift_activity_id']);
                if(!empty($giftActivity)){
                    $batchNo = date('Ymd', $giftActivity['start_time']);
                    $flag = $this->getGiftTimeLimitType($args['gift_type'], $giftActivity, $batchNo);
                }
            }
        }
        //广告红点
        if (empty($flag)){
            //观影
            $unWatchNum = M('User_Ad')->unWatchNum(Model_User_Ad::AD_TYPE_UNION_TRAIN, 0 , ['activity_id' => $activityInfo['id']]);
            if(!empty($unWatchNum)){
                $flag = 1;
            }
        }
        return $flag;
    }

    /**
     * 获取所有礼包列表
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function getAllGiftList($activityId) {
        $this->addLock();
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_TREASURE, 'reward_end_time');
        $giftList = Static_Data::getActivityTreasureGiftList($activityId);
        $validTime = 0;
        $list = array();
        foreach ($giftList as $giftId => $weight) {
            $staticGiftInfo = Static_Data::getActivityTreasureGiftInfo($giftId);
            $info['id'] = $giftId;
            $info['name'] = $staticGiftInfo['name'];
            $validTime = $staticGiftInfo['valid_times'];
            $rewardInfo = Static_Data::getRewardDetailInfo($staticGiftInfo['reward_detail_id']);
            if(!empty($rewardInfo)){
                $info['reward_info'] = tt_get_view_rewards($rewardInfo['awards']);
            }
            $list[] = $info;
        }
        return array(
            'list' => $list,
            'valid_time' => $validTime,
        );
    }

    /**
     * 获取所有商店列表
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function getAllShopList($activityId) {
        $this->addLock();
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_TREASURE, 'reward_end_time');
        $giftList = Static_Data::getActivityTreasureShopList($activityId);
        $args = json_decode($activityInfo['arg'], true);
        $validTime = $args['valid_times'];
        $list = array();
        foreach ($giftList as $shoId => $weight) {
            $staticShopInfo = Static_Data::getActivityTreasureShopInfo($shoId);
            $info['id'] = $shoId;
            $info['name'] = $staticShopInfo['name'];
            $shopAwards = tt_get_view_rewards(array(array($staticShopInfo['sell_type'], $staticShopInfo['sell_item_id'], $staticShopInfo['sell_num'])));
            $info['reward_info'] = current($shopAwards);
            $list[] = $info;
        }
        return array(
            'list' => $list,
            'valid_time' => $validTime,
        );
    }
}