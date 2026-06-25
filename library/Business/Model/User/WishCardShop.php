<?php
/**
 * Copyright (c) 2024,大事科技
 * 文件名称:WishCardShop.php
 * 摘    要: 许愿卡包逻辑层
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2024/11/8
 */

class Model_User_WishCardShop extends Model_User_Base {
    /** @var Model_Redis_WishCardShop $redis */
    private $redis;


    const REWARD_STATUS_NOT_LIMIT  = 0; //不可领取
    const REWARD_STATUS_ALLOW_GAIN = 1; //可领取
    const REWARD_STATUS_HAS_GAIN   = 2; //已领取

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('WishCardShop');
    }

    /**
     * @desc 获取许愿卡包列表
     * @return array
     * @throws Exception
     */
    public function getWishCardShopList(){
        $result = array();

        //获取配置
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_WISH_CARD_SHOP, true);

        //获取许愿卡包类型列表
        $typeList = Static_Data::getWishCardShopTypeList();
        //获取当前许愿列表
        $playerWishList = $this->getActivityPlayerWishList();

        foreach ($typeList as $type =>$typeInfo){
            $result['type_list'][] = array(
                'type'             => $type,
                'image_arg'        => !empty($typeInfo['image_arg']) ? json_decode($typeInfo['image_arg'], true) : [],
                'title'            => $typeInfo['title'],
                'card_shop_type'   => $typeInfo['card_shop_type'],
                'cost_type'        => $config['cost_type'],
                'cost_num'         => $config['cost_num'],
            );
        }

        $result['player_wish_list'] = $playerWishList;
        return $result;
    }

    /**
     * @desc 获取卡包ID
     * @param $cardShopIds
     * @param $addList
     * @return int
     */
    public function getCardShopId($cardShopIds, $addList){
        $id = 0;
        if (!empty($cardShopIds)){
            foreach ($cardShopIds as $cardShopId){
                if (empty($addList[$cardShopId])){
                    $id = $cardShopId;
                }
            }
        }

        return $id;
    }

    /**
     * @desc 按类型查找活动许愿卡包
     * @param $type
     * @return array
     * @throws Exception
     */
    public function getTypeWishCardShopList($type){
        $typeInfo = Static_Data::getWishCardShopTypeInfo($type);
        if(empty($typeInfo)){
            E(Constant_Status::PARAM_ERROR);
        }

        $typeDetailList = Static_Data::getWishCardShopTypeDetailList($type);
        if (empty($typeDetailList)) {
            E(Constant_Status::PARAM_ERROR);
        }

        //获取配置
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_WISH_CARD_SHOP, true);
        if (empty($config['expire_days'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        $expire = $config['expire_days']*86400;
        $addList = $this->getPlayerWishList($expire, $type);

        $cardShopIds = explode('|', $typeInfo['card_shop_ids']);
        $nextCardShopId = $this->getCardShopId($cardShopIds, $addList);

        if (empty($nextCardShopId)){
            E(Constant_Status::CONFIG_ERROR);
        }

        if ($typeInfo['card_shop_type'] == Constant_Param::COACH_CARD_TYPE){
            $nextCardShop = Static_Data::getCoachCardShop($nextCardShopId);
        }else{
            $nextCardShop = Static_Data::getCardShop($nextCardShopId);
        }

        $expire = $config['expire_days']*86400;

        //玩家图鉴
        $playerCardGroupList = Redis('CardGroup')->getPlayerCardGroupList($this->uid);
        //玩家教练图鉴
        $playerCoachCardGroupList = Redis('CoachCardGroup')->getPlayerCoachCardGroupList($this->uid);

        $firstList = array();
        foreach ($typeDetailList as $row) {
            if ($typeInfo['card_shop_type'] == Constant_Param::COACH_CARD_TYPE){
                $isHave = (!empty($playerCoachCardGroupList) && in_array($row['card_id'], $playerCoachCardGroupList)) ? 1 : 0;
            }else{
                $isHave = (!empty($playerCardGroupList) && in_array($row['card_id'], $playerCardGroupList)) ? 1 : 0;
            }

            $firstList[] = array(
                'first_id'  => $row['id'],
                'card_type' => $row['card_type'],
                'card_id'   => $row['card_id'],
                'bingo'     => $row['bingo'],
                'is_have'   => $isHave,
            );
        }

        //获取许愿次数信息
        $wishRemainNumInfo = $this->geWishRemainNumInfo();

        $result = array(
            'first_list'        => $firstList,
            'expire_seconds'    => $expire,
            'cost_num'          => $config["cost_num"],
            'cost_type'         => $config["cost_type"],
            'next_card_shop'=>array(
                'id'           => $nextCardShopId,
                'cost_type'    => $nextCardShop['cost_type'],
                'cost'         => $nextCardShop['cost'],
                'cost_item_id' => $nextCardShop['cost_item_id'],
                'cost_ten'     => $nextCardShop['cost_ten'],
            ),
            'wish_remain_num_info' => $wishRemainNumInfo
        );
        return $result;
    }

    /**
     * @desc 获取当前许愿信息
     * @param $activityInfo
     * @return array|bool|int|string
     */
    public function getActivityPlayerWishList($type = 0, $playerId = 0, $showCardInfo = 0, &$wishedTypeList = array()){
        if(empty($playerId)){
            $playerId = $this->uid;
        }

        //获取配置
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_WISH_CARD_SHOP, true);
        if (empty($config['expire_days'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        $expire = $config['expire_days']*86400;

        $list = array();
        $nowTime = tt_time();
        //最晚加入许愿时间
        $lastAddTime = $nowTime - $expire;

        //获取玩家许愿卡包列表
        $wishList = $this->redis->getPlayerWishCardShopList($playerId, $lastAddTime, $nowTime);

        foreach ($wishList as $playerWishId => $addTime){
            $playerWishInfo = $this->redis->getPlayerWishCardShopInfo($playerWishId);
            if (empty($playerWishInfo) || empty($playerWishInfo['type'])){
                continue;
            }

            //已过期 || 已重置
            if(empty($addTime) || $addTime <=0 || $addTime < $lastAddTime || $nowTime > $playerWishInfo['expire_time']){
                continue;
            }
            if($showCardInfo){
                $wishInfo = Static_Data::getWishCardShopDetailById($playerWishInfo['first_id']);
                //球员卡
                if ($playerWishInfo['card_type'] != Constant_Param::COMMON_CARD_TYPE){
                    //$cardShop = Static_Data::getCardShop($playerWishInfo['card_shop_id']);
                }else{//教练
                    //$cardShop = Static_Data::getCoachCardShop($playerWishInfo['card_shop_id']);
                }
            }

            $info = array(
                'player_wish_id' => $playerWishInfo['id'],
                'type'           => $playerWishInfo['type'],
                'card_type'      => $playerWishInfo['card_type'],
                'first_id'       => $playerWishInfo['first_id'],
                'guess_times'    => $playerWishInfo['guess_times'],
                'expire_time'    => $playerWishInfo['expire_time'],
            );

            $list[] = $info;
        }


        return $list;
    }

    /**
     * @desc 许愿
     * @param $firstId
     * @return array|int
     * @throws Exception
     */
    public function makeWish($firstId){
        $this->addLock();

        //开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_WISH_CARD_SHOP)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $wishDetailInfo = Static_Data::getWishCardShopDetailById($firstId);
        if (empty($wishDetailInfo) || empty($wishDetailInfo['state'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $type = $wishDetailInfo['wish_type'];

        //获取配置
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_WISH_CARD_SHOP, true);
        if (empty($config['expire_days'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        $expire = $config['expire_days']*86400;
        $addList = $this->getPlayerWishList($expire, $type);

        //已许愿，未过期
        /*if(isset($addList[$firstId])){
            E(Constant_Status::WISH_CARD_SHOP_NOT_EXPIRE);
        }*/
        $typeInfo = Static_Data::getWishCardShopTypeInfo($type);
        if(empty($typeInfo['state'])){
            E(Constant_Status::PARAM_ERROR);
        }

        //获取许愿次数信息
        $wishRemainNumInfo = $this->geWishRemainNumInfo();

        if($wishRemainNumInfo['remain_num'] <= 0){
            E(Constant_Status::WISH_CARD_SHOP_NUM_LIMIT);
        }

        $cardShopIds = explode('|', $typeInfo['card_shop_ids']);
        //本次卡包id
        $currentCardShopId = $this->getCardShopId($cardShopIds, $addList);
        if (empty($currentCardShopId)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //扣钱
        if(empty($config['cost_type'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $exchange = array();
        tt_cost_to_exchange(array(
            array($config["cost_type"], 0, $config['cost_num'])
        ), $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        $nowTime = tt_time();
        $newPlayerWishId = $this->redis->getPlayerWishCardShopCreateId();
        $playerWishInfo = array(
            'id'              => $newPlayerWishId,
            'player_id'       => $this->uid,
            'type'            => $type,
            'card_type'       => $wishDetailInfo['card_type'],
            'first_id'        => $firstId,
            'first_card_id'   => $wishDetailInfo['card_id'],
            'card_shop_id'    => $currentCardShopId,
            'cost_type'       => $config["cost_type"],
            'cost_num'        => $config['cost_num'],
            'guess_times'     => 0,
            'create_time'     => $nowTime,
            'expire_time'     => $nowTime + $expire,
        );
        //设置玩家许愿卡包信息
        $expireTime = $nowTime + $expire + 7*86400;
        $this->redis->setPlayerWishCardShopInfo($newPlayerWishId, $playerWishInfo, $expireTime);

        //添加玩家许愿卡包列表
        $this->redis->addPlayerWishCardShopList($this->uid, $newPlayerWishId, $nowTime, $expireTime);

        //清除抽包
        Redis('CardShop')->resetPlayerCardShopInfo($this->uid, $currentCardShopId, array(
            'total_num'         => 0,
            'free_buy_num'      => 0,
            'free_day_use_date' => 0,
            'free_day_use_num'  => 0,
            'half_buy_num'      => 0,
            'half_day_use_date' => 0,
            'half_day_use_num'  => 0,
            'bingo_num'         => 0,
            'debingo_num'       => 0,
            'normal_bingo_num'  => 0,
            'free_count'        => 0,
            'user_max_num'      => 0,
            'end_time'          => 0,
            'limit_draw_date'   => 0,
            'limit_draw_num'    => 0,
        ), $this->playerExpireTime);

        //清除活动抽卡进度及其领奖信息
        //$this->clearCardShopActivityDetail($currentCardShopId);
        //许愿日志
        M('Common_Tracer')->trace(Model_Common_Tracer::ACTIVITY_WISH_CARD_SHOP_WISH, $this->uid, 1, 0 ,array($newPlayerWishId, $firstId, $config['cost_num']));

        $result = array(
            'exchange'     => $exchangeResult,
            'player_wish_id' => $newPlayerWishId,
        );

        return $result;
    }

    /**
     * 清除此卡包关联活动的进度及其领奖信息(再次重新0开始累计)
     * @param $cardShopId
     * @param int $playerId
     * @return bool
     */
    public function clearCardShopActivityDetail($cardShopId, $playerId = 0){
        return false;
        if(empty($playerId)){
            $playerId = $this->uid;
        }
        $cardShop = Static_Data::getCardShop($cardShopId);
        if(empty($cardShop['state']) || !isset($cardShop['shop_type'])){
            return false;
        }

        $cardShopActivityList = Redis('CardShop')->getCardShopActivityList($this->serverId, $cardShop['shop_type']);
        if(!isset($cardShopActivityList[$cardShopId])){
            return false;
        }

        $nowTime = tt_time();
        $activityList = $cardShopActivityList[$cardShopId];
        foreach ($activityList as $info){
            if(empty($info['id']) || empty($info['detail_list'])){
                continue;
            }
            $activityId = $info['id'];
            $activityInfo = Static_Data::getActivityInfo($activityId);
            //排除 无效活动 || 新手 老玩家回归活动
            if(empty($activityInfo['state']) || $activityInfo['start_time'] > $nowTime || $activityInfo['end_time'] < $nowTime || !empty($activityInfo['activity_type'])) {
                continue;
            }

            $batchTime = 0;
            $detailList =  $info['detail_list'];
            foreach($detailList as $row) {
                $staticActivityDetailInfo = Static_Data::getActivityDetailInfo($row['id']);
                //关闭的活动
                if(empty($staticActivityDetailInfo['state'])) {
                    continue;
                }
                //是否是关联活动
                //$isConnActivity = 0;
                $batchNo = M("User_Activity")->getBatchNo($staticActivityDetailInfo , $batchTime);

                //限定类型
                if(in_array($staticActivityDetailInfo['cond_type'] , array(Constant_Param::ACTIVITY_SPECIFIC_CARD_SHOP_TIMES, Constant_Param::ACTIVITY_SPECIFIC_CARD_SHOP))){
                    foreach($staticActivityDetailInfo['condition']['refers'] as $referInfo) {
                        //只能是本卡包
                        if($referInfo[0] == $cardShopId){
                            //删除抽包进度
                            M('User_Activity')->clearDetailValue($batchNo, $staticActivityDetailInfo);
                            //抽包领奖信息重置
                            Redis('PlayerActivity')->setPlayerActivity($playerId, $staticActivityDetailInfo['id'], $batchNo, array('state' => 0, 'reward_time' => 0, 'is_sys_send' => 0, 'reward_times' => 0), $this->playerExpireTime);
                        }
                    }
                }
            }
        }
        return true;
    }

    /**
     * @desc 玩家已许愿列表
     * @param $expire
     * @param $type
     * @param $playerId
     * @return array
     */
    public function getPlayerWishList($expire, $type, $playerId = 0){
        if(empty($playerId)){
            $playerId = $this->uid;
        }
        $list = array();
        $nowTime = tt_time();
        //最晚加入许愿时间
        $lastAddTime = $nowTime - $expire;

        //获取玩家许愿卡包列表
        $wishList = $this->redis->getPlayerWishCardShopList($playerId, $lastAddTime, $nowTime);
        if(!empty($wishList)){
            foreach ($wishList as $playerWishId => $addTime){
                //获取玩家许愿卡包信息
                $playerWishInfo = $this->redis->getPlayerWishCardShopInfo($playerWishId);
                if (empty($playerWishInfo) || empty($playerWishInfo['type']) || $playerWishInfo['type'] != $type){
                    continue;
                }
                //已过期 || 已重置
                if(empty($addTime) || $addTime <=0 || $addTime < $lastAddTime || $nowTime > $playerWishInfo['expire_time']){
                    continue;
                }
                $list[$playerWishInfo['card_shop_id']] = $playerWishInfo;
            }
        }
        return $list;
    }

    /**
     * @desc 玩家许愿卡包列表
     * @param int $playerId
     * @return array
     */
    public function getWishCardShop($playerId = 0){
        if(empty($playerId)){
            $playerId = $this->uid;
        }
        $wishCardShopList = array();
        $nowTime = tt_time();

        //获取配置
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_WISH_CARD_SHOP, true);

        $expire = $config['expire_days']*86400;

        //最晚加入许愿时间
        $lastAddTime = $nowTime - $expire;

        //获取玩家许愿卡包列表
        $wishList = $this->redis->getPlayerWishCardShopList($playerId, $lastAddTime, $nowTime);
        if(!empty($wishList)){
            foreach ($wishList as $playerWishId => $addTime){
                //获取玩家许愿卡包信息
                $playerWishInfo = $this->redis->getPlayerWishCardShopInfo($playerWishId);
                if (empty($playerWishInfo) || empty($playerWishInfo['type'])){
                    continue;
                }
                //已过期 || 已重置
                if(empty($addTime) || $addTime <= 0 || $addTime < $lastAddTime || $nowTime > $playerWishInfo['expire_time']){
                    continue;
                }
                $wishDetail = Static_Data::getWishCardShopDetailById($playerWishInfo['first_id']);
                $wishCardShopList[]= array(
                    'player_wish_id' => $playerWishId,
                    'first_id'       => $playerWishInfo['first_id'],
                    'first_card_id'  => $playerWishInfo['first_card_id'],
                    'wish_bingo'     => $wishDetail['bingo'],
                    'expire_time'    => $playerWishInfo['expire_time'],
                    'card_shop_id'   => $playerWishInfo['card_shop_id'],
                    'card_type'      => $playerWishInfo['card_type'],
                );
            }
        }

        return $wishCardShopList;
    }

    /**
     * @desc 获取玩家许愿卡包信息
     * @param $playerId
     * @param $playerWishId
     * @return array
     * @throws Exception
     */
    public function getWishCardShopInfo($playerId, $playerWishId){
        if(empty($playerId)){
            $playerId = $this->uid;
        }

        $res = array();
        $nowTime = tt_time();

        //获取玩家许愿卡包信息
        $playerWishInfo = $this->redis->getPlayerWishCardShopInfo($playerWishId);
        if (empty($playerWishInfo)){
            return $res;
        }
        //是否为自己的许愿卡包
        if ($playerWishInfo['player_id'] != $playerId){
            return $res;
        }
        //已过期
        if ($nowTime > $playerWishInfo['expire_time']){
            return $res;
        }

        $wishDetail = Static_Data::getWishCardShopDetailById($playerWishInfo['first_id']);
        $res = array(
            'player_wish_id' => $playerWishId,
            'first_id'       => $playerWishInfo['first_id'],
            'first_card_id'  => $playerWishInfo['first_card_id'],
            'wish_bingo'     => $wishDetail['bingo'],
            'expire_time'    => $playerWishInfo['expire_time'],
            'card_shop_id'   => $playerWishInfo['card_shop_id'],
            'card_type'      => $playerWishInfo['card_type'],
        );

        return $res;
    }

    /**
     * @desc 获取过期许愿卡包id
     * @return array
     * @throws Exception
     */
    public function getExpireWishCardShopList(){
        $res = array();
        //获取配置
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_WISH_CARD_SHOP, true);

        $expire = $config['expire_days']*86400;

        $nowTime = tt_time();
        $endTime = $nowTime-$expire;
        $startTime = $endTime-(12 * 3600);

        //获取玩家许愿卡包列表
        $wishList = $this->redis->getPlayerWishCardShopList($this->uid, $startTime, $endTime);
        if(!empty($wishList)){
            foreach ($wishList as $playerWishId => $addTime){
                //获取玩家许愿卡包信息
                $playerWishInfo = $this->redis->getPlayerWishCardShopInfo($playerWishId);
                if (empty($playerWishInfo['card_shop_id'])){
                    continue;
                }
                //未过期
                if($nowTime <= $playerWishInfo['expire_time']){
                    continue;
                }

                $res[] = $playerWishInfo['card_shop_id'];
            }
        }

        return $res;
    }

    /**
     * @desc 获取玩家许愿卡包列表
     * @param $isReturnFlag int 是否返回红点
     * @return array|int
     * @throws Exception
     */
    public function getPlayerWishCardShopList($isReturnFlag=0) {
        //许愿卡包
        $wishCardShopList = $this->getWishCardShop($this->uid);

        $now = tt_time();

        $list = array();

        foreach ($wishCardShopList as $wishCardShopInfo){
            //教练
            if ($wishCardShopInfo['card_type'] == Constant_Param::COACH_CARD_TYPE){
                $info = Static_Data::getCoachCardShop($wishCardShopInfo['card_shop_id']); // 获得卡包详情
            }else{
                $info = Static_Data::getCardShop($wishCardShopInfo['card_shop_id']); // 获得卡包详情
            }

            //不存在或者已过期
            if(empty($info) || $now >= $wishCardShopInfo['expire_time']){
                continue;
            }
            //结束时间以许愿结束时间为准
            $info["end_time"] = $wishCardShopInfo['expire_time'];

            //教练
            if ($wishCardShopInfo['card_type'] == Constant_Param::COACH_CARD_TYPE){
                $cardShopInfo = M('User_CoachCardShop')->buildCardShopData($info, $now, array(), $wishCardShopInfo);
            }else{
                $cardShopInfo = M('User_CardShop')->buildCardShopData($info, $now, array(), $wishCardShopInfo);
            }

            $cardShopInfo['player_wish_id'] = $wishCardShopInfo['player_wish_id'];
            $cardShopInfo['first_id'] = $wishCardShopInfo['first_id'];
            $cardShopInfo['first_card_id'] = $wishCardShopInfo['first_card_id'];
            $cardShopInfo['card_type'] = $wishCardShopInfo['card_type'];

            $staticWishCardShopRewardList = Static_Data::getWishCardShopRewardList($wishCardShopInfo['first_id']);
            $cardShopInfo['has_reward_btn'] = count($staticWishCardShopRewardList) > 0 ? 1 : 0;
            //是否有可领取的奖励
            $cardShopInfo['has_reward'] = $this->getWishCardShopReward($wishCardShopInfo['player_wish_id'], 1);
            if (!empty($isReturnFlag) && !empty($cardShopInfo['has_reward'])){
                return  1;
            }

            //是否有未领取的奖励
            $list[] = $cardShopInfo;
        }

        if (!empty($isReturnFlag)){
            return 0;
        }

        //已有的道具数量
        $hasItemList = array();

        $itemList = Static_Data::getItemListByType(Constant_Param::ITEM_TYPE_EXCHANGE, Constant_Param::ITEM_SUB_TYPE_GUESS_CARD_TICKET);
        foreach($itemList as $itemId) {
            $hasItemList[$itemId] = M('User_PlayerBag')->getItemNum($itemId);
        }

        //获取许愿次数信息
        $wishRemainNumInfo = $this->geWishRemainNumInfo();

        $result = array(
            'list'                 => $list,
            'has_item_list'        => $hasItemList,
            'wish_remain_num_info' => $wishRemainNumInfo
        );

        return $result;
    }

    /**
     * @desc 获取许愿卡包奖励
     * @param $playerWishId
     * @param $isReturnFlag int 是否返回红点
     * @return array|int
     * @throws Exception
     */
    public function getWishCardShopReward($playerWishId, $isReturnFlag=0){
        //获取玩家许愿卡包信息
        $playerWishCardShopInfo = $this->redis->getPlayerWishCardShopInfo($playerWishId);
        if (empty($playerWishCardShopInfo)){
            E(Constant_Status::CARD_SHOP_NOT_EXIST);
        }
        $nowTime = tt_time();
        //已过期
        if($nowTime > $playerWishCardShopInfo['expire_time']){
            E(Constant_Status::CARD_SHOP_END);
        }
        //是否自己的许愿卡包
        if (empty($playerWishCardShopInfo['player_id']) || $playerWishCardShopInfo['player_id'] != $this->uid){
            E(Constant_Status::CARD_SHOP_NOT_EXIST);
        }
        $playerWishCardShopInfo['guess_times'] = !empty($playerWishCardShopInfo['guess_times']) ? $playerWishCardShopInfo['guess_times'] : 0;

        //获取许愿卡包奖励列表
        $staticWishRewardList = Static_Data::getWishCardShopRewardList($playerWishCardShopInfo['first_id']);

        $list = array();
        if (!empty($staticWishRewardList)){
            foreach ($staticWishRewardList as $staticWishRewardRow){
                $staticWishCardShopRewardInfo = Static_Data::getWishCardShopRewardInfo($staticWishRewardRow['id']);

                $info = array('wish_reward_id' => $staticWishCardShopRewardInfo['id'], 'num' => $staticWishCardShopRewardInfo['num'],'reward_list' => array(), 'reward_status' =>  self::REWARD_STATUS_NOT_LIMIT);

                if (!empty($staticWishCardShopRewardInfo['reward_detail_id'])){
                    //获取奖励奖品
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticWishCardShopRewardInfo['reward_detail_id']);
                    if (!empty($rewardDetailInfo)){
                        $info['reward_list'] = tt_get_view_rewards($rewardDetailInfo['awards']);
                    }
                }

                if ($playerWishCardShopInfo['guess_times'] >= $staticWishCardShopRewardInfo['num']){
                    //可领取
                    $info['reward_status'] = self::REWARD_STATUS_ALLOW_GAIN;

                    //获取玩家许愿卡包奖励信息
                    $playerWishCardShopRewardInfo = $this->redis->getPlayerWishCardShopRewardInfo($this->uid, $playerWishId, $playerWishCardShopInfo['first_id'], $staticWishCardShopRewardInfo['id']);

                    if (!empty($playerWishCardShopRewardInfo['gain_reward_time'])){
                        //已领取
                        $info['reward_status'] = self::REWARD_STATUS_HAS_GAIN;
                    }
                    if (!empty($isReturnFlag) && $info['reward_status'] == self::REWARD_STATUS_ALLOW_GAIN){
                        return  1;
                    }
                }

                $list[] = $info;
            }
        }

        if (!empty($isReturnFlag)){
            return 0;
        }

        return array('list' => $list, 'player_wish_info' => ['player_wish_id' => $playerWishId, 'guess_times' => $playerWishCardShopInfo['guess_times']]);
    }

    /**
     * @desc 根据卡包详情id获取许愿卡包奖励
     * @param $firstId
     * @return array|int
     * @throws Exception
     */
    public function getWishCardShopRewardFirstId($firstId){
        //获取许愿卡包奖励列表
        $staticWishRewardList = Static_Data::getWishCardShopRewardList($firstId);

        $list = array();
        if (!empty($staticWishRewardList)){
            foreach ($staticWishRewardList as $staticWishRewardRow){
                $staticWishCardShopRewardInfo = Static_Data::getWishCardShopRewardInfo($staticWishRewardRow['id']);

                $info = array('wish_reward_id' => $staticWishCardShopRewardInfo['id'], 'num' => $staticWishCardShopRewardInfo['num'],'reward_list' => array(), 'reward_status' =>  self::REWARD_STATUS_NOT_LIMIT);

                if (!empty($staticWishCardShopRewardInfo['reward_detail_id'])){
                    //获取奖励奖品
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticWishCardShopRewardInfo['reward_detail_id']);
                    if (!empty($rewardDetailInfo)){
                        $info['reward_list'] = tt_get_view_rewards($rewardDetailInfo['awards']);
                    }
                }

                $list[] = $info;
            }
        }

        return array('list' => $list);
    }

    /**
     * @desc 领取招募奖励奖励
     * @param $playerWishId
     * @param $wishRewardId
     * @return array
     * @throws Exception
     */
    public function gainWishCardShopReward($playerWishId, $wishRewardId){
        $this->addLock();

        //开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_WISH_CARD_SHOP)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        //获取玩家许愿卡包信息
        $playerWishCardShopInfo = $this->redis->getPlayerWishCardShopInfo($playerWishId);
        if (empty($playerWishCardShopInfo)){
            E(Constant_Status::CARD_SHOP_NOT_EXIST);
        }
        $nowTime = tt_time();
        //已过期
        if($nowTime > $playerWishCardShopInfo['expire_time']){
            E(Constant_Status::CARD_SHOP_END);
        }
        //是否自己的许愿卡包
        if (empty($playerWishCardShopInfo['player_id']) || $playerWishCardShopInfo['player_id'] != $this->uid){
            E(Constant_Status::CARD_SHOP_NOT_EXIST);
        }
        $playerWishCardShopInfo['guess_times'] = !empty($playerWishCardShopInfo['guess_times']) ? $playerWishCardShopInfo['guess_times'] : 0;

        //获取许愿卡包奖励信息
        $staticWishCardShopRewardInfo = Static_Data::getWishCardShopRewardInfo($wishRewardId);
        if (empty($staticWishCardShopRewardInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        if (empty($staticWishCardShopRewardInfo['reward_detail_id'])){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取奖励奖品
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticWishCardShopRewardInfo['reward_detail_id']);
        if (empty($rewardDetailInfo)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取配置
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_WISH_CARD_SHOP, true);
        if (empty($config['expire_days'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        $expire = $config['expire_days']*86400;

        //获取玩家许愿卡包奖励信息
        $playerWishCardShopRewardInfo = $this->redis->getPlayerWishCardShopRewardInfo($this->uid, $playerWishId, $playerWishCardShopInfo['first_id'], $wishRewardId);
        //是否已领奖
        if (!empty($playerWishCardShopRewardInfo['gain_reward_time'])){
            E(Constant_Status::REWARD_HAS_DRAW);
        }

        //是否满足条件
        if ($playerWishCardShopInfo['guess_times'] < $staticWishCardShopRewardInfo['num']){
            E(Constant_Status::REWARD_CONDITION_NUM_NOT_ENOUGH);
        }

        $expireTime = $nowTime + $expire + 7*86400;
        //--1.设置玩家领奖信息
        $this->redis->setPlayerWishCardShopRewardInfo($this->uid, $playerWishId, $playerWishCardShopInfo['first_id'], $wishRewardId, ['gain_reward_time' => $nowTime], $expireTime);

        //--2.领取奖励
        $exchange = array();
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeRes = M('User_Player')->exchange($exchange);

        $result = array(
            'exchange'   => $exchangeRes,
        );

        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'wishCardShop');

        return $result;
    }

    /**
     * @desc 发放已过期许愿卡包奖励
     * @return bool
     * @throws Exception
     */
    public function cronSendWishCardShopReward(){
        if (!$this->addLock(tt_create_rkey(array('SEND_WISH_CARD_SHOP_REWARD_LOCK')))){
            return false;
        }

        $staticMessage = Static_Data::getMessageById(Constant_Param::MESSAGE_CARD_SHOP_FINISH_REWARD);
        if (empty($staticMessage)){
            return false;
        }

        //获取配置
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_WISH_CARD_SHOP, true);
        if (empty($config['expire_days'])){
            return false;
        }
        $expire = $config['expire_days']*86400;

        $nowTime = tt_time();

        //12小时之前
        $startTime = $nowTime - (12 * 3600);

        $start = 0;
        $count = 500;
        while (true) {
            $list = Dao('Game_PlayerWishCardShop')->query("expire_time >= ? AND expire_time < ? ",[$startTime, $nowTime],'id,player_id,first_id', 'id asc', $start, $count);
            if (empty($list)) {
                break;
            }
            foreach ($list as $row) {
                if (empty($row['id']) || empty($row['player_id']) || empty($row['first_id'])){
                    continue;
                }

                //获取玩家许愿卡包信息
                $playerWishCardShopInfo = $this->redis->getPlayerWishCardShopInfo($row['id']);
                if (empty($playerWishCardShopInfo)){
                    continue;
                }

                //未过期
                if($nowTime <= $playerWishCardShopInfo['expire_time']){
                    continue;
                }

                //抽包次数
                $playerWishCardShopInfo['guess_times'] = !empty($playerWishCardShopInfo['guess_times']) ? $playerWishCardShopInfo['guess_times'] : 0;

                M('User_Player')->setPlayerId($row['player_id']);

                $staticWishCardShopRewardList = Static_Data::getWishCardShopRewardList($row['first_id']);

                $rewardList = array();
                if (!empty($staticWishCardShopRewardList)){
                    foreach ($staticWishCardShopRewardList as $wishCardShopRewardRow){
                        if (empty($wishCardShopRewardRow['id'])){
                            continue;
                        }

                        $staticWishCardShopRewardInfo = Static_Data::getWishCardShopRewardInfo($wishCardShopRewardRow['id']);

                        if(empty($staticWishCardShopRewardInfo['reward_detail_id'])){
                            continue;
                        }

                        //获取奖励奖品
                        $rewardDetailRow = Static_Data::getRewardDetailInfo($staticWishCardShopRewardInfo['reward_detail_id']);
                        if(empty($rewardDetailRow['awards'])) {
                            continue;
                        }

                        //抽包次数足够
                        if ($playerWishCardShopInfo['guess_times'] >= $staticWishCardShopRewardInfo['num']){
                            //获取玩家许愿卡包奖励信息
                            $playerWishCardShopRewardInfo = $this->redis->getPlayerWishCardShopRewardInfo($row['player_id'], $row['id'], $row['first_id'], $wishCardShopRewardRow['id']);
                            //是否已领奖
                            if (empty($playerWishCardShopRewardInfo['gain_reward_time'])){
                                $expireTime = $nowTime + $expire + 7*86400;
                                //--1.设置玩家领奖信息
                                $this->redis->setPlayerWishCardShopRewardInfo($row['player_id'], $row['id'], $row['first_id'], $wishCardShopRewardRow['id'], ['gain_reward_time' => $nowTime, 'is_sys_send' => 1], $expireTime);

                                //--2.奖励
                                tt_reward_to_gather($rewardDetailRow['awards'], $rewardList);
                            }
                        }
                    }
                }

                if (!empty($rewardList)){
                    $staticWishCardShopDetail = Static_Data::getWishCardShopDetailById($row['first_id']);
                    M('User_Message')->createPlayerMessage($staticMessage, array('许愿卡包'.$staticWishCardShopDetail['title']), 0, 0, $rewardList);
                }

                Redis()->commitMulti();

            }
            $start += $count;
        }

        Redis()->commitMulti();
        return true;
    }

    /**
     * @desc 更新红点
     * @return array
     * @throws Exception
     */
    public function queueUpdateFlag(){
        $data = array('reward' => 0);

        //开关
        if (M('User_Function')->isOpen(Model_User_Function::SWITCH_WISH_CARD_SHOP)) {
            $data['reward'] = $this->getPlayerWishCardShopList(1);
        }

        M('User_Flag')->setPlayerFlag(['wish_card_shop' => $data]);

        Redis()->commitMulti();

        return array('wish_card_shop' => $data);
    }

    /**
     * @desc 获取许愿次数信息
     * @return array
     * @throws Exception
     */
    public function geWishRemainNumInfo(){
        //许愿次数已达上限
        $player = Redis('Player')->getPlayerById($this->uid, ['id', 'vip']);
        $wishLimitNum = M('User_VipPrivilege')->vvip(Model_User_VipPrivilege::VIP_TYPE_WISH_CARD_SHOP, $player['vip']);

        //获取配置
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_WISH_CARD_SHOP, true);
        $expire = $config['expire_days']*86400;

        //获取进行中的许愿卡包数量
        $nowTime = tt_time();
        //最晚加入许愿时间
        $lastAddTime = $nowTime - $expire;

        //获取玩家许愿卡包列表
        $wishList = $this->redis->getPlayerWishCardShopList($this->uid, $lastAddTime, $nowTime);

        $usedNum = count($wishList);
        $remainNum = ($wishLimitNum - $usedNum) > 0 ? $wishLimitNum - $usedNum : 0;

        return array('limit_num' => $wishLimitNum, 'used_num' => $usedNum, 'remain_num' => $remainNum);
    }
}

