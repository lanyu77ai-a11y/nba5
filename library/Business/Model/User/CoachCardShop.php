<?php
/**
 * Copyright (c) 2024,大事科技
 * 文件名称:CoachCardShop.php
 * 摘    要: 教练卡包逻辑层
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2024/7/1
 */

class Model_User_CoachCardShop extends Model_User_Base {

    //卡包有效期
    const CARD_SHOP_EXPIRE_TIME = 86400 * 30;

    const GUESS_TEN = 10;//十连抽

    //基础卡包
    const PAGE_TYPE_BASIC   = 1;
    //奖励卡包
    const PAGE_TYPE_REWARD  = 2;
    //限时卡包
    const PAGE_TYPE_TIME    = 3;
    //特殊卡包
    const PAGE_TYPE_SPECIAL = 4;


    //子类型
    const CARD_SHOP_SUB_TYPE_SPECIAL = 1;//限时卡包中的特殊卡包

    //走马灯保留最新的数量
    const NOTICE_MAX_NUM = 10;


    const AUTO_RECYCLE_ONE    = 1;
    const AUTO_RECYCLE_TWO    = 2;
    const AUTO_RECYCLE_THREE  = 3;
    const AUTO_RECYCLE_ELEVEN = 11;

    private $_autoRecycleMap = array(
        self::AUTO_RECYCLE_ONE    => array("quality" => array(10101 => 0)), // 铜卡免费自动回收
        self::AUTO_RECYCLE_TWO    => array("quality" => array(10101 => 0, 10201 => 0)), // 铜银免费自动回收
        self::AUTO_RECYCLE_THREE  => array("quality" => array(10101 => 0, 10201 => 0)), // 铜银自动转为碎片
        self::AUTO_RECYCLE_ELEVEN => array("quality" => array(10101 => 0, 10201 => 1), "cost" => 10201), // 铜卡免费，银双倍回收
    );

    /** @var Model_Redis_CoachCardShop $redisCoachCardShop */
    private $redisCoachCardShop;

    public function __construct() {
        parent::__construct();
        $this->redisCoachCardShop = Redis('CoachCardShop');
    }

    /**
     * @desc 获得卡包列表
     * @param int $pageCount 分页记录数
     * @param int $lastId 最后一条记录id
     * @param int $shopType 商城类型 0教练商城
     * @param int $pageType 0=不区分类型 1=基础卡包 2=奖励卡包 3=限时卡包 4=特殊卡包
     * @param int $activityId 活动id
     * @param int $isReturnFlag  是否返回红点
     * @return array|int
     * @throws Exception
     */
    public function getCardShopList($pageCount, $lastId,$shopType, $pageType = 0, $activityId = 0, $isReturnFlag = 0) {
        $temResult = $activityInfo = array();
        if (empty($activityId)){
            $list = Static_Data::getCoachCardShopList($this->serverId, $shopType); // 全部
        }else{
            $staticActivityInfo = Static_Data::getActivityInfo($activityId);
            $activityInfo['content'] = $staticActivityInfo['content'];
            $activityInfo['image_bg'] = $staticActivityInfo['image_bg'];
            if(!empty($staticActivityInfo['arg'])) {
                $args = json_decode($staticActivityInfo['arg'], true);
                if(!empty($args['guess_info'])) {
                    $activityInfo['guess_title'] = $args['guess_info']['title'];
                    $weights = array_keys($args['guess_info']['weights']);
                    $activityInfo['min_num'] = min($weights);
                    $activityInfo['max_num'] = max($weights);
                    $activityInfo['reward_item_id'] = $args['guess_info']['reward_item_id'];
                }
            }
            $list = Static_Data::getCoachActivityCardShopList($this->serverId, $activityId); // 活动卡包
        }
        //返回红点使用
        $flagRes = array('free' => 0, 'reward' => 0);
        //新卡包标签
        $now = tt_time();

        //卡包关联抽卡活动列表
        $cardShopActivityList = $this->redisCoachCardShop->getCoachCardShopActivityList($this->serverId, $shopType);

        if($lastId) {
            $search = array_search($lastId, $list);
            if($search !== false) {
                $list = array_slice($list, $search + 1);
            }
        }

        $rewardCardShopMap = $this->getCoachCardShopRewardList();
        $haveCount = 0; // 返回数据数量
        $haveNext = 0;
        foreach ($list as $id) {
            $info = Static_Data::getCoachCardShop($id); // 获得教练卡包详情
            if($info['activity_id'] != $activityId){
                continue;
            }

            //筛选限时 || 基础卡包
            if($pageType && !$this->isAvailablePageType($pageType , $info)){
                continue;
            }

            $connectActivity = $cardShopActivityList[$id] ?? array();
            if ($info["type"] == Constant_Param::CARD_SHOP_TYPE_PROMOTION) { // 活动卡包必须在时段内
                //关联活动则用活动开始和结束时间(新手7日活动)
                if(empty($info['end_time']) && $activityId) {
                    $staticActivity = Static_Data::getActivityInfo($activityId);
                    M('User_Activity')->getActivityTimeByPlayer($staticActivity);
                    $info['start_time'] = $staticActivity['start_time'];
                    $info['end_time'] = $staticActivity['reward_end_time'];
                }

                if ($info["start_time"] <= $now && $info["end_time"] > $now) {
                    $cardShopInfo = $this->buildCardShopData($info, $now, $connectActivity);
                    //buildCardShopData 方法当剩余次数不足时。会让 cost_ten 为0,所以这里写回来
                    if (empty($cardShopInfo['remain_count'])){
                        $cardShopInfo['cost_ten'] = $info['cost_ten'];
                    }
                    if(isset($cardShopInfo["remain_count"]) && $cardShopInfo["remain_count"] <= 0 && empty($activityId) && empty($cardShopInfo['connect_activity_has_reward'])) {
                        continue;
                    }
                } else { // 不在时段内
                    continue;
                }
            }
            else if ($info["type"] == Constant_Param::CARD_SHOP_TYPE_REWARD) { // 奖励卡牌包必须达成奖励
                if(!isset($rewardCardShopMap[$id])) {
                    continue;
                }
                $tmp = $rewardCardShopMap[$id];
                unset($tmp["id"]);
                $info = array_merge($info, $tmp);
                $cardShopInfo = $this->buildCardShopData($info, $now, $connectActivity);
            }
            else {
                $cardShopInfo = $this->buildCardShopData($info, $now, $connectActivity);
            }
            //基石
            if(!empty($info['is_sill']) && !empty($cardShopInfo["user_max_type"]) && $cardShopInfo["remain_count"] <= 0) {
                continue;
            }
            //是否返回红点
            if (!empty($isReturnFlag)){
                //是否返回有免费次数的红点
                if (!empty($cardShopInfo['remain_free_count'])){
                    $flagRes['free']  = 1;
                }else{
                    if (!empty($cardShopInfo['is_show_ad'])){
                        $unWatchNum = M('User_Ad')->unWatchNum(Model_User_Ad::AD_TYPE_COACH_CARD_SHOP, $pageType==4?1:0, ['card_shop_id' => $cardShopInfo['id']]);
                        if (!empty($unWatchNum)){
                            $flagRes['free']  = 1;
                        }
                    }
                }

                //是否返回有抽包奖励的红点
                if (!empty($cardShopInfo['connect_activity_has_reward'])){
                    $flagRes['reward'] = $cardShopInfo['connect_activity_has_reward'];
                }
            }

            ++$haveCount;
            if($haveCount <= $pageCount) {
                $temResult[] = $cardShopInfo;
                $lastId = $id;
            }

            if($haveCount > $pageCount) {
                break;
            }
        }

        //是否返回有免费次数的红点
        if (!empty($isReturnFlag)){
            return $flagRes;
        }

        //排序
        if(!empty($temResult)){
            $temResult = tt_array_sort($temResult , 'show_sort' ,'SORT_ASC');
        }

        //已有的道具数量
        $hasItemList = array();
        $itemList = Static_Data::getItemListByType(Constant_Param::ITEM_TYPE_EXCHANGE, Constant_Param::ITEM_SUB_TYPE_GUESS_CARD_TICKET);
        foreach($itemList as $itemId) {
            $hasItemList[$itemId] = M('User_PlayerBag')->getItemNum($itemId);
        }
        $result = array(
            'list'          => $temResult,
            'last_index'    => $lastId,
            'have_next'     => $haveNext,
            'page_type'     => $pageType,
            'has_item_list' => $hasItemList,
            'activity_info' => $activityInfo,
            'hundred_start_vip' => M('User_VipPrivilege')->startVip(Model_User_VipPrivilege::VIP_TYPE_CARD_SHOP_REWARD_HUNDRED),//奖励卡包百连抽开启vip等级
        );

        return $result;
    }

    /**
     * @desac 获得卡包详情列表
     * @param $id
     * @param $pageCount
     * @param $lastId
     * @param $playerWishId
     * @return mixed
     * @throws Exception
     */
    public function getCardShopDetailList($id, $pageCount, $lastId, $playerWishId) {
        //许愿卡包
        if (!empty($playerWishId)){
            //获取玩家许愿卡包信息
            $playerWishCardShopInfo = Redis('WishCardShop')->getPlayerWishCardShopInfo($playerWishId);
            if (empty($playerWishCardShopInfo['player_id']) || $playerWishCardShopInfo['player_id'] != $this->uid || empty($playerWishCardShopInfo['card_shop_id'])){
                E(Constant_Status::CARD_SHOP_NOT_EXIST);
            }

            $nowTime = tt_time();
            //已过期
            if($nowTime > $playerWishCardShopInfo['expire_time']){
                E(Constant_Status::CARD_SHOP_END);
            }
            $id = $playerWishCardShopInfo['card_shop_id'];
        }

        $cardShop = Static_Data::getCoachCardShop($id); // 获得卡包详情
        if (empty($cardShop["state"])) {
            E(Constant_Status::CARD_SHOP_NOT_EXIST);
        }

        //玩家图鉴
        $playerCardGroupList = Redis('CoachCardGroup')->getPlayerCoachCardGroupList($this->uid);

        $result["id"]           = $cardShop["id"];
        $result["total_card"]   = $cardShop["total_card"];
        $result["shop_type"]    = $cardShop["shop_type"];
        $result["quality_list"] = $cardShop["quality_list"];
        $result["description"] = $cardShop["description"];

        $list = Static_Data::getCoachCardShopDetailList($id);
        //许愿活动卡包，增加玩家自选的卡牌信息
        if(!empty($cardShop['sub_type']) && $cardShop['sub_type'] == Model_User_CardShop::CARD_SHOP_SUB_TYPE_WISH){
            if(!empty($playerWishId)){
                $this->addWishCardShopDetail($playerWishId, $cardShop['id'],$cardShop['shop_type'], $list, $cardShop);
                $result["total_card"] = count($list);

                //概率重新计算
                $totalWeight = 0;
                $qualityMap = array();
                foreach ($list as $v) {
                    $cardInfo = Static_Data::getCoachCardInfo($v["card_id"]);
                    if (isset($cardInfo['quality'])) {
                        if (isset($qualityMap[(int)$cardInfo["quality"]])) {
                            ++$qualityMap[(int)$cardInfo["quality"]]['num'];
                            $qualityMap[(int)$cardInfo["quality"]]['weight'] += $v['weight'];
                        } else {
                            $qualityMap[(int)$cardInfo["quality"]] = array('num' => 1, 'weight' => $v['weight']);
                        }
                        $totalWeight += $v['weight'];
                    }
                }

                //下面权重会用到，不然会出问题
                krsort($qualityMap);
                $result["quality_list"] = array();

                $qualityIndex = 1;
                $rateTotal = 0;
                foreach ($qualityMap as $k => $v) {
                    if ($qualityIndex == count($qualityMap)) {
                        $currRate = bcsub(100, $rateTotal, 2);
                    } else {
                        $currRate = bcmul(bcdiv($v['weight'], $totalWeight, 4), 100, 2);
                        if (bccomp($currRate, 0.01, 2) == -1){
                            $currRate = 0.01;
                        }
                        $rateTotal = bcadd($rateTotal, $currRate, 2);
                    }

                    $result["quality_list"][] = array('quality' => $k, 'rate' => $currRate);
                    $qualityIndex++;
                }
            }
        }

        $map = array();
        $idList = array();
        $count = count($list);
        while ($count > 0) {
            $info = array_shift($list);
            $map[$info["id"]] = $info;
            $idList[] = $info["id"];
            --$count;
        }
        unset($list);

        if($lastId) {
            $search = array_search($lastId, $idList);
            if($search !== false) {
                $idList = array_slice($idList, $search + 1);
            }
        }
        $detailList = array();
        $count = count($idList);
        $i = 0;
        while ($count > 0) {
            $lastId = array_shift($idList);
            $info = $map[$lastId];
            $isHave = (!empty($playerCardGroupList) && in_array($info['card_id'], $playerCardGroupList)) ? 1 : 0;
            $detailList[] = array('card_id' => $info['card_id'], 'is_have' => $isHave);

            ++$i;
            if ($i >= $pageCount) {
                break;
            }
            --$count;
        }

        $result["is_last_page"] = $count > 0 ? 0 : 1;
        $result["list"] = $detailList;
        $result["last_index"] = $lastId;

        return $result;
    }

    /**
     * 抽卡
     * 1单抽
     * 2十抽
     * 3免费十抽
     * 4集卡抽
     *
     * @param int $id card_shop表id
     * @param $count
     * @param int $userFreeCount 玩家提交参数免费次数
     * @param $useLock
     * @param bool $isFreeTen 是否免费十抽
     * @param bool $isFreeHundred 是否免费百抽
     * @param int $isMustPiece 是否全部转为碎片(无视卡库是否存在)目前只支持百抽
     * @param int $playerWishId 许愿卡包ID
     * @return array|bool|int
     * @throws Exception
     */
    public function guessCardShop($id, $count, $userFreeCount, $useLock = true, $isFreeTen = false, $isFreeHundred = false, $isMustPiece = 0, $playerWishId=0) {
        //一百连抽,只针对奖励卡包
        if (!empty($isFreeHundred) && empty($playerWishId)){
            // 获得卡包信息 并验证卡包(只有奖励卡包才有免费百抽)
            $cardShop = Static_Data::getCoachCardShop($id);
            if (empty($cardShop["state"]) || $cardShop["type"] != Constant_Param::CARD_SHOP_TYPE_REWARD || !empty($cardShop['is_sill'])) {
                E(Constant_Status::CARD_SHOP_NOT_EXIST);
            }
            //vip验证
            $playerInfo = Redis('Player')->getPlayerById($this->uid, array('vip'));
            //开启vip等级
            $hundredStartVip = M('User_VipPrivilege')->startVip(Model_User_VipPrivilege::VIP_TYPE_CARD_SHOP_REWARD_HUNDRED);

            if($playerInfo['vip'] < $hundredStartVip){
                M('Common_ErrorResult')->setErrorResult([$hundredStartVip]);
                E(Constant_Status::CARD_SHOP_REWARD_HUNDRED_VIP_NOT_ENOUGH);
            }

            //次数
            $playerCardShopInfo = $this->redisCoachCardShop->getPlayerCoachCardShopInfo($this->uid, $id, array('free_count'));
            if (empty($playerCardShopInfo['free_count'])){
                E(Constant_Status::CARD_SHOP_REMAIN_FREE_COUNT_NOT_ENOUGH);
            }
            $count = ($playerCardShopInfo['free_count'] >= 100) ? 100 : $playerCardShopInfo['free_count'];
        }

        //许愿卡包
        $playerWishCardShopInfo = array();
        if (!empty($playerWishId)){
            $playerWishCardShopInfo = M("User_WishCardShop")->getWishCardShopInfo($this->uid, $playerWishId);
            if (empty($playerWishCardShopInfo)){
                E(Constant_Status::CARD_SHOP_NOT_EXIST);
            }
            //只能教练许愿卡包
            if ($playerWishCardShopInfo['card_type'] != Constant_Param::COACH_CARD_TYPE){
                E(Constant_Status::CARD_SHOP_NOT_EXIST);
            }
            $id = $playerWishCardShopInfo['card_shop_id'];
        }

        // 十抽判断
        $isTen = false;
        if (empty($isFreeTen) && empty($isFreeHundred) && $count == self::GUESS_TEN) { // 免费十抽不算作十抽
            $isTen = true;
        }
        /* 抽卡逻辑实现 */
        $guessInfo = $this->guessCard($id, $count, $userFreeCount, $isTen, $useLock, $isFreeTen, $isFreeHundred, $isMustPiece, $playerWishCardShopInfo); // 实际抽卡

        // 卡包信息
        $cardShop = $guessInfo["cardShop"];
        // 计算抽卡总花费
        $costAry = $guessInfo["cost"];
        $totalCost = 0;
        if (!empty($costAry)) {
            $totalCost = $costAry[0][2];
        }

        //抽卡统计接口分开
        $actionName = Yaf_Dispatcher::getInstance()->getRequest()->getActionName();
        $actionName .= $cardShop["shop_type"];
        Yaf_Dispatcher::getInstance()->getRequest()->setActionName($actionName);

        // 构建用于接口返回的抽卡信息["rolls"=>,"reward"=>]
        $rollInfo = $this->_buildRollInfo($cardShop["shop_type"], $guessInfo["rolls"], $isFreeHundred);

        //剩余金币数量
        $playerResource = M("User_Resource")->getAllResource(array('gold', 'diamond'));
        $remainGodNum = $playerResource['gold'];
        //剩余钻石数量
        $remainDiamondNum = $playerResource['diamond'];

        //剩余道具数量
        $hasItemInfo = array();

        //消耗道具id
        $costItemId = $itemDiamondNum = 0;
        $realCostNum = $totalCost;
        if ($cardShop["cost_type"] == Constant_Param::RESOURCE_TYPE_GOLD) { // 金币
            if (!empty($cardShop["cost_item_id"])){
                E(Constant_Status::CONFIG_ERROR);
            }
            $remainGodNum -= $totalCost;
        }elseif ($cardShop["cost_type"] == Constant_Param::RESOURCE_TYPE_DIAMOND) { // 钻石
            if (!empty($cardShop["cost_item_id"])){
                E(Constant_Status::CONFIG_ERROR);
            }
            $remainDiamondNum -= $totalCost;
        }elseif ($cardShop["cost_type"] == Constant_Param::AWARD_TYPE_ITEM) { // 道具
            if (empty($cardShop["cost_item_id"]) || empty($cardShop["item_diamond_num"])){
                E(Constant_Status::CONFIG_ERROR);
            }
            $costItemId = $cardShop["cost_item_id"];
            $hasItemNum = M('User_PlayerBag')->getItemNum($cardShop["cost_item_id"]);
            //道具不足，需要抵扣钻石
            if ($hasItemNum < $totalCost){
                //道具不足时,需要抵扣钻石数量
                $itemDiamondNum = intval(($totalCost - $hasItemNum)*$cardShop["item_diamond_num"]);
                $remainDiamondNum -= $itemDiamondNum;
                $costAry[] = array(Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $itemDiamondNum);
                $costAry[0][2] -= $totalCost - $hasItemNum;
                $hasItemInfo[$cardShop["cost_item_id"]] = 0;
                $realCostNum = $costAry[0][2];

                //道具消费活动(抵扣的部分也要计入消费道具)
                M('Common_Tracer')->activity(array(
                    Constant_Param::ACTIVITY_ITEM_COST_TIMES => $totalCost - $hasItemNum,
                ), $this->uid, tt_time(), array(
                    Constant_Param::ACTIVITY_ITEM_COST_TIMES => $costItemId,
                ), tt_monday_date_format());

                //教练卡包招募 钻石抵扣招募券 消耗钻石积分++
                $cardShopCostDiamondConf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_SHOP_COST_DIAMOND, true);
                if(isset($cardShopCostDiamondConf["coach_card"]) && in_array($costItemId, $cardShopCostDiamondConf["coach_card"])){
                    M('Common_Tracer')->activity(array(
                        Constant_Param::ACTIVITY_ITEM_COACH_CARD_SHOP_COST_DIAMOND => $itemDiamondNum,
                    ), $this->uid, tt_time(), array(
                    ));
                }
            }else{
                //本次之后剩余道具数量
                $hasItemInfo[$cardShop["cost_item_id"]] = $hasItemNum - $totalCost;
            }
            // 道具消耗活动进度由 PlayerBag::useItems（exchange 扣背包）上报 ACTIVITY_ITEM_COST_TIMES；
            // 道具不足时仅在上方分支额外上报「钻石抵扣对应的招募券折算次数」，勿在此处再报真实扣道具，否则会与 useItems 重复翻倍（与球星卡包 CardShop 一致）。
        }

        //获取抽卡自动回收卡牌类型
        $recycleType = $this->getRecycleType();

        $recycleScoutNum = $recycleDiamondNum  = 0;
        //回收部分卡牌(基石卡包不允许回收、铜银自动转为碎片)
        if(!empty($recycleType) && empty($cardShop['is_sill']) && $recycleType != self::AUTO_RECYCLE_THREE) {
            //卡牌回收资源信息
            $recycleInfo = $this->_autoRecycleCard($cardShop["shop_type"], $rollInfo["rolls"], $recycleType, $remainDiamondNum);


            if (!empty($recycleInfo["cost_diamond_num"])) {
                //回收消耗钻石
                if (empty($costAry) || $costAry[0][0] != Constant_Param::RESOURCE_TYPE_DIAMOND) {
                    $costAry[] = array(Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $recycleInfo["cost_diamond_num"]);
                }
                else {
                    $costAry[0][2] = $costAry[0][2] + $recycleInfo["cost_diamond_num"];
                }
                $recycleDiamondNum = $recycleInfo["cost_diamond_num"];
            }

            if (!empty($recycleInfo["scout"])) {
                $recycleScoutNum = $recycleInfo["scout"];
                $rollInfo["reward"][] = array(Constant_Param::RESOURCE_TYPE_SCOUT, 0, $recycleInfo["scout"]);
            }

            if (!empty($recycleInfo["recycleMap"])) {
                foreach ($recycleInfo["recycleMap"] as $staticCardId => $recycleValue) {
                    //日志记录
                    M('Common_Tracer')->trace(Model_Common_Tracer::COACH_CARD_SHOP_GUESS_RECYCLE, $this->uid, $recycleValue["num"], $staticCardId, array($id, $recycleValue["id"], $recycleValue["quality"]));
                }
            }
        }

        //构造同卡牌数量叠加
        $setPlayerCardArr = array();
        foreach ($rollInfo["rolls"] as $rollsValue) {
            //只发放未回收的卡牌
            if(empty($rollsValue['is_recycle'])){
                if (!isset($setPlayerCardArr[$rollsValue['id']])){
                    $setPlayerCardArr[$rollsValue['id']] = 1;
                }else{
                    $setPlayerCardArr[$rollsValue['id']] ++;
                }
            }
        }

        //含有卡牌的数组
        $hasCardArr = array();
        $addCardList = array();

        foreach ($setPlayerCardArr as $staticCardId => $staticCardNum) {
            //卡牌
            if (empty($cardShop["shop_type"])) {
                //百抽且必须转为碎片
                if ($isFreeHundred && $isMustPiece){
                    $isMustPiece = 1;
                }else{
                    $isMustPiece = 0;
                    //铜银自动转为碎片
                    if ($recycleType == self::AUTO_RECYCLE_THREE){
                        $staticCardInfo = Static_Data::getCoachCardInfo($staticCardId);
                        if (isset($this->_autoRecycleMap[$recycleType]["quality"][$staticCardInfo["quality"]])){
                            $isMustPiece = 1;
                        }
                    }
                }

                $setPlayerCardsRes = M('User_CoachCards')->addPlayerCardsOrPiece($staticCardId, $staticCardNum, $isMustPiece, 0);
                //是本次新增的卡牌
                if (!empty($setPlayerCardsRes['card_num'])){
                    $hasCardArr[$staticCardId] = $setPlayerCardsRes['player_cards_id'];
                }
                $addCardList[$staticCardId] = $staticCardNum;
            }
        }
        M('User_CoachCards')->afterAddPlayerCards($addCardList);

        //卡牌品质
        $staticCardQualityMap = Static_Data::getCardQualityMap();

        //是否为卡牌
        $qualityList = array();
        foreach ($rollInfo["rolls"] as &$rollInfoValue) {
            //活动||活跃任务次数统计(指定卡牌)
            M('Common_Tracer')->activity([
                Constant_Param::ACTIVITY_COACH_CARD_OBTAIN => 1,
            ], $this->uid, tt_time(), array(Constant_Param::ACTIVITY_COACH_CARD_OBTAIN => $rollInfoValue['id']), tt_monday_date_format());

            if (!isset($qualityList[$rollInfoValue['quality']])) {
                $qualityList[$rollInfoValue['quality']] = 0;
            }
            $qualityList[$rollInfoValue['quality']]++;

            //已回收的按卡牌显示
            $rollInfoValue['is_card'] = !empty($rollInfoValue['is_recycle'])?1:0;
            $rollInfoValue['is_new_card'] = 0;
            $rollInfoValue['player_cards_id'] = 0;
            if (!empty($hasCardArr[$rollInfoValue['id']]) && empty($rollInfoValue['is_recycle'])){
                $rollInfoValue['is_card'] = 1;
                //图标(新)图鉴没有，才为新
                $playerCardGroup = Redis('CoachCardGroup')->getPlayerCoachCardGroupInfo($this->uid, $rollInfoValue['id']);
                if (empty($playerCardGroup)){
                    $rollInfoValue['is_new_card'] = 1;
                }
                $rollInfoValue['player_cards_id'] = $hasCardArr[$rollInfoValue['id']];
                unset($hasCardArr[$rollInfoValue['id']]);
            }

            // 构建广播 未回收的 卡牌
            if (!empty($rollInfoValue["id"]) && !empty($staticCardQualityMap[$rollInfoValue['quality']]["is_notice"])  && empty($rollInfoValue['is_recycle'])) {
                $this->_addCardShopNoticeList($id, $this->uid, $rollInfoValue["id"]);
            }
        }

        /** @var Model_User_Player $playerModel */
        $playerModel = M("User_Player");

        // 交易资源
        $exchange = array();

        //指定类型活动抽卡消耗道具 额外获得资源
        /*if(!empty($cardShop['activity_id'])) {
            $activityInfo = Static_Data::getActivityInfo($cardShop['activity_id']);
            if(!empty($activityInfo) && $activityInfo['type'] == Constant_Param::ACTIVITY_GUESS_CARD) {
                $args = json_decode($activityInfo['arg'], true);
                if(!empty($args['guess_info']['weights'] && $args['guess_info']['reward_item_id'])) {
                    $totalNum = 0;
                    for($i = 1; $i <= $count; $i++) {
                        $totalNum += tt_random_by_weight($args['guess_info']['weights']);
                    }
                    tt_reward_to_exchange([[Constant_Param::AWARD_TYPE_ITEM, $args['guess_info']['reward_item_id'], $totalNum]], $exchange);
                }
            }
        }*/

        if (!empty($costAry)) {
            tt_cost_to_exchange($costAry, $exchange);
        }
        if (!empty($rollInfo["reward"])) {
            tt_reward_to_exchange($rollInfo["reward"], $exchange);
        }

        $exchangeResult = $playerModel->exchange($exchange);
        // 构建返回信息
        $result = array(
            "id"                 => $id, // 卡包id
            "type"               => $cardShop["type"],
            "user_max_type"      => $cardShop["user_max_type"],
            "free_count"         => $cardShop["free_count"],
            "half_count"         => $cardShop["half_count"],
            "remain_free_count"  => $cardShop["remain_free_count"] < 0 ? 0 : $cardShop["remain_free_count"],
            "remain_half_count"  => $cardShop["remain_half_count"] < 0 ? 0 : $cardShop["remain_half_count"],
            'extra_lucky_reward' => isset($guessInfo['extra_lucky_reward']) ? $guessInfo['extra_lucky_reward'] : array(),
            'recycle_type'       => $recycleType,
            'has_item_info'      => $hasItemInfo
        );

        // 计算剩余次数
        if ($cardShop["user_max_num"] > 0) {
            if ($cardShop["type"] != Constant_Param::CARD_SHOP_TYPE_REWARD) {
                $cardShop["remain_count"] = $cardShop["user_max_num"] - $this->_getUserCardShopLimitDrawNum($id, $this->uid, $cardShop['user_max_type']) - $count;
            }
        }
        else {
            $cardShop["remain_count"] = 0;
        }

        if (!empty($cardShop["protect_quality"])) {
            $result["protect_quality"] = $cardShop["protect_quality"];
        }

        if ($cardShop["bingo_type"] == 2) {
            $cardShop["lucky_count"] = $cardShop["bingo"]; // 剩余数量
            if (!empty($guessInfo["lucky"])) {
                $cardShop["lucky_count"] = $cardShop["bingo"] - ($guessInfo["lucky"] % $cardShop["bingo"]);
            }
        }
        else if ($cardShop["bingo_type"] == 1) {
            $cardShop["lucky_count"] = $cardShop["bingo"]; // 剩余数量
            if (!empty($guessInfo["lucky"])) {
                $cardShop["lucky_count"] = $cardShop["bingo"] - $guessInfo["lucky"];
            }
        }
        else {
            $cardShop["lucky_count"] = 0;
        }
        $cardShop["lucky_count"] = $cardShop["lucky_count"] < 0 ? 0 : $cardShop["lucky_count"]; // 抽卡后玩家大保底手气值
        $cardShop["normal_lucky_count"] = $cardShop["normal_bingo"]; // 剩余数量
        if (!empty($cardShop["normal_bingo"])) {
            if (!empty($guessInfo["normalLucky"])) {
                $cardShop["normal_lucky_count"] = $cardShop["normal_bingo"] - $guessInfo["normalLucky"];
            }
        }
        $cardShop["normal_lucky_count"] = $cardShop["normal_lucky_count"] < 0 ? 0 : $cardShop["normal_lucky_count"];

        $result["remain_count"] = $cardShop["remain_count"] < 0 ? 0 : $cardShop["remain_count"];
        $result["lucky_count"] = $cardShop["lucky_count"];
        $result["rolls"] = $rollInfo["rolls"];
        $result["exchange"] = $exchangeResult;
        $result["user_max_num"] = $cardShop["user_max_num"];

        //有小保底
        $result["normal_bingo_des"] = '';
        $result["normal_lucky_count"] = 0;
        if(!empty($cardShop["normal_bingo"]) && !empty($cardShop["normal_bingo_des"]) && !empty($cardShop["normal_lucky_count"])){
            $result["normal_bingo_des"] = $cardShop["normal_bingo_des"];
            $result["normal_lucky_count"] = $cardShop["normal_lucky_count"];
        }

        // 限购时，有免费半价，或剩余次数小于10次，无十抽
        if (!empty($cardShop["user_max_num"])) {
            if (!empty($result["remain_half_count"]) || !empty($result["remain_free_count"])) {
                $result["cost_ten"] = 0;
            } else if ($result["remain_count"] < self::GUESS_TEN) {
                $result["cost_ten"] = 0;
            }
        }

        // 处理抽卡后续缓存

        //抽包日志类型
        $logTenType = 0;
        if ($isFreeHundred){
            $logTenType = 2;
        }else{
            if ($isTen || $isFreeTen){
                $logTenType = 1;
            }
        }

        $this->_dealUserCardShopData($cardShop, $rollInfo["rolls"], $count, $logTenType, $realCostNum, $recycleType, $recycleScoutNum, $recycleDiamondNum, $costItemId, $itemDiamondNum, $playerWishId);

        $nowTime = tt_time();

        /** @var Model_Common_Tracer $model */
        $model = M('Common_Tracer');
        if(!empty($guessInfo["cost"])) {
            //指定卡包消耗活动
            $model->activity(array(
                Constant_Param::ACTIVITY_SPECIFIC_COACH_CARD_SHOP => $totalCost,
            ), $this->uid, $nowTime, array(
                Constant_Param::ACTIVITY_SPECIFIC_COACH_CARD_SHOP => $id,
            ));
        }

        //卡包抽取次数活动
        $model->activity(array(
            Constant_Param::ACTIVITY_NO_SPECIFIC_COACH_CARD_SHOP_TIMES => $count,
            Constant_Param::ACTIVITY_SPECIFIC_COACH_CARD_SHOP_TIMES => $count,
        ), $this->uid, $nowTime, array(
            Constant_Param::ACTIVITY_SPECIFIC_COACH_CARD_SHOP_TIMES => $id,
        ), tt_monday_date_format());


        //活动||活跃任务次数统计(抽取卡包指定品质卡牌)
        foreach ($qualityList as $quality =>$num){
            $model->activity([
                Constant_Param::ACTIVITY_SPECIFIC_COACH_CARD_SHOP_QUALITY => $num,
            ], $this->uid, tt_time(), array(Constant_Param::ACTIVITY_SPECIFIC_COACH_CARD_SHOP_QUALITY => $quality), tt_monday_date_format());
        }

        return $result;
    }


    /**
     * 抽卡
     * @param int $id card_shop表id
     * @param $count
     * @param int $userFreeCount 玩家提交参数免费次数
     * @param $isTen
     * @param $useLock
     * @param bool $isFreeTen 是否免费十抽
     * @param bool $isFreeHundred 是否免费百抽
     * @param int $isMustPiece 是否全部转为碎片(无视卡库是否存在)目前只支持百抽
     * @param array $playerWishCardShopInfo 许愿卡包
     * @return array|bool|int
     * @throws Exception
     */
    public function guessCard($id, $count, $userFreeCount, $isTen = false, $useLock = true, $isFreeTen = false, $isFreeHundred = false, $isMustPiece = 0, $playerWishCardShopInfo = array()) {
        // 获得卡包信息 并验证卡包
        $cardShop = Static_Data::getCoachCardShop($id);
        if (empty($cardShop["state"])) {
            E(Constant_Status::CARD_SHOP_NOT_EXIST);
        }

        //活动卡包检测
        if (!empty($cardShop['activity_id'])){
            M('User_Activity')->checkActivityType($cardShop['activity_id']);
        }

        $list = Static_Data::getCoachCardShopList($this->serverId, $cardShop["shop_type"]); // 全部
        if (in_array($id, $list) === false) {
            E(Constant_Status::CARD_SHOP_NOT_EXIST);
        }

        // 抽卡加锁
        if ($useLock) {
            $this->addLock();
        }

        //许愿卡包:大保底按一级卡牌球员走
        if(!empty($cardShop['sub_type']) && $cardShop['sub_type'] == Model_User_CardShop::CARD_SHOP_SUB_TYPE_WISH && !empty($playerWishCardShopInfo['wish_bingo'])){
            $cardShop['bingo'] = $playerWishCardShopInfo['wish_bingo'];
        }

        //百抽，则设置为转为碎片，则无视卡库规则
        if ($isFreeHundred && $isMustPiece){

        }else{
            //检查卡库是否达上限
            M("User_CoachCards")->checkCardNumLimit($count);
        }

        // 特殊处理奖励卡包
        if ($cardShop["type"] == Constant_Param::CARD_SHOP_TYPE_REWARD) {
            $rewardCardShopMap = $this->getCoachCardShopRewardList();
            if (!isset($rewardCardShopMap[$cardShop["id"]])) {
                E(Constant_Status::CARD_SHOP_NOT_EXIST);
            }
            $tmp = $rewardCardShopMap[$cardShop["id"]];
            unset($tmp["id"]);
            $cardShop = array_merge($cardShop, $tmp);
        }

        // 有免费半价抽则加锁
        if ((($count == 1 && ($cardShop["free_count"] > 0 || $cardShop["half_count"] > 0 || $cardShop["day_loop_free_count"] > 0 || $cardShop["day_loop_half_count"] > 0)) || $isFreeTen || $isFreeHundred)) {
            $this->_addCardShopFreeHalfLock($cardShop["id"], $this->uid);
        }

        // 判断卡包信息是否合法
        $this->_validCardShopGuess($cardShop, $count, $isTen, $playerWishCardShopInfo);
        // 判断卡包是否有效 稀有判断 卡包类型对应抽卡次数判断
        $cardDetailList = Static_Data::getCoachCardShopDetailList($id);
        if (empty($cardDetailList)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        //许愿活动卡包，增加玩家自选的卡牌信息
        if(!empty($cardShop['sub_type']) && $cardShop['sub_type'] == Model_User_CardShop::CARD_SHOP_SUB_TYPE_WISH && !empty($playerWishCardShopInfo['player_wish_id'])){
            $this->addWishCardShopDetail($playerWishCardShopInfo['player_wish_id'], $cardShop['id'], $cardShop['shop_type'], $cardDetailList);
            //增加玩家抽卡次数
            Redis('WishCardShop')->hIncrByPlayerWishCardShopInfo($playerWishCardShopInfo['player_wish_id'], ['guess_times' => $count]);
            //许愿卡包红点
            M('User_Flag')->triggerFlag($this->uid, 'wishCardShop');
        }

        // 获得玩家当前抽卡次数(保底才取值)
        $lucky = 0;
        if ($cardShop["bingo_type"] == 2) { // 不重置手气
            $lucky = $this->_getUserCardShopBingoBuy($id, $this->uid);
        }
        $cardDetailMap = array();
        $cardNum = count($cardDetailList);
        while ($cardNum >0) {
            $tmp = array_shift($cardDetailList);
            if ($tmp["state"] == 1) { // 有效状态加入
                $cardDetailMap[$tmp["id"]] = $tmp;
            }
            -- $cardNum;
        }
        unset($cardDetailList);
        unset($cardNum);

        // 计算玩家购买卡包资源
        if ($isTen && $count == self::GUESS_TEN) { // 十抽使用十抽价
            $cost = abs($cardShop["cost_ten"]);
        }
        else if ($isFreeTen) { // 免费十抽，不花钱
            $cost = array();
        }else if ($isFreeHundred) { // 免费百抽，不花钱
            $cost = array();
        }
        else {
            $cost = abs($cardShop["cost"]  * $count);
        }
        //获取玩家卡包信息
        $playerCardShopInfo = $this->getFormatPlayerCardShopInfo($cardShop["id"], $this->uid);
        $costAry = array(); // 免费
        $cardShop["remain_free_count"] = 0; // 卡包免费计数
        $cardShop["remain_half_count"] = 0; // 卡包半价计数
        if ($cardShop["type"] == Constant_Param::CARD_SHOP_TYPE_REWARD) { // 奖励卡包
            if ($cardShop["free_count"] > 0) {
                $cardShop["remain_free_count"] = $cardShop["free_count"]; // 奖励卡包剩余次数
            }
            if ($isFreeTen && $cardShop["remain_free_count"] < self::GUESS_TEN) { // 免费十抽判断是否有足够的免费次数
                E(Constant_Status::PARAM_ERROR);
            }
            if ($isFreeHundred && $cardShop["remain_free_count"] < $count) { // 免费百抽判断是否有足够的免费次数
                E(Constant_Status::PARAM_ERROR);
            }
            if (!$isTen && !$isFreeTen && !$isFreeHundred && $userFreeCount > 0 && $cardShop["remain_free_count"] < 1) {
                E(Constant_Status::PARAM_ERROR);
            }
            if ($cardShop["remain_free_count"] > 0 && ($count == 1 || $isFreeTen || $isFreeHundred)) {
                $cardShop["remain_free_count"] -= $count;
                $cardShop["free_count"] -= $count;
            }
            else { // 使用原价
                $costAry[] = array($cardShop["cost_type"], $cardShop["cost_item_id"], $cost);
            }
            $this->useCardShopReward($cardShop["id"], $count); // 计数
            $cardShop["remain_count"] = $cardShop["user_max_num"] - $cardShop["limit_draw_num"] - $count;
        } else {
            if (!empty($cardShop["free_count"]) || !empty($cardShop['day_loop_free_count']) || !empty($playerCardShopInfo['ad_free_num'])) { // 剩余免费次数处理
                if (!empty($cardShop['day_loop_free_count'])) {
                    //每日还可使用的免费次数
                    $dayRemainFreeNum = $this->_getUserCardShopDayFreeNum($id, $this->uid, $cardShop['day_loop_free_count']);
                    $cardShop["remain_free_count"] = $cardShop["free_count"] + $dayRemainFreeNum - $this->_getUserCardShopFreeBuy($id, $this->uid);
                } else {
                    $cardShop["remain_free_count"] = $cardShop["free_count"] + $playerCardShopInfo['ad_free_num'] - $this->_getUserCardShopFreeBuy($id, $this->uid);
                }
            }

            if ($isFreeTen && $cardShop["remain_free_count"] < $count) { // 十免费抽判断
                E(Constant_Status::CARD_SHOP_REMAIN_FREE_COUNT_NOT_ENOUGH);
            }
            if (!$isTen && !$isFreeTen && $userFreeCount > 0 && $cardShop["remain_free_count"] < 1) {
                E(Constant_Status::CARD_SHOP_REMAIN_FREE_COUNT_NOT_ENOUGH);
            }
            if (!empty($cardShop["half_count"]) || !empty($cardShop['day_loop_half_count'])) { // 剩余半价次数处理
                if (!empty($cardShop['day_loop_half_count'])) {
                    //每日还可使用的半价次数
                    $dayRemainHalfNum = $this->_getUserCardShopDayHalfNum($id, $this->uid, $cardShop['day_loop_half_count']);
                    $cardShop["remain_half_count"] = $cardShop["half_count"] + $dayRemainHalfNum - $this->_getUserCardShopHalfBuy($id, $this->uid);
                } else {
                    $cardShop["remain_half_count"] = $cardShop["half_count"] - $this->_getUserCardShopHalfBuy($id, $this->uid);
                }
            }

            // 单抽，经典包自第一次免费半价，配置重置时间。同时记录实际花费
            if ($count == 1) {
                $remainCount = 0; // 剩余次数
                if (!empty($cardShop["free_count"]) || !empty($cardShop['day_loop_free_count'])|| !empty($playerCardShopInfo['ad_free_num'])) {
                    $remainCount = $cardShop["remain_free_count"];
                    if ($remainCount > 0) {
                        --$cardShop["remain_free_count"];
                        $this->_setUserCardShopFreeBuy($id, $cardShop['free_count'], $this->uid); // 增加免费购买次数1次
                    }
                }

                if ($remainCount <= 0) { // 无免费次数，判断半价次数
                    if (!empty($cardShop["half_count"]) || !empty($cardShop['day_loop_half_count'])) {
                        if ($cardShop["remain_half_count"] > 0) {
                            --$cardShop["remain_half_count"];
                            $this->_setUserCardShopHalfBuy($id, $cardShop['half_count'], $this->uid); // 增加半价购买次数1次
                            $costAry[] = array($cardShop["cost_type"], $cardShop["cost_item_id"], round($cost / 2, 0)); // 有剩余半价次数，使用半价
                        }
                        else { // 没有剩余半价次数，使用原价
                            if (!empty($cost)) {
                                $costAry[] = array($cardShop["cost_type"], $cardShop["cost_item_id"], $cost);
                            }
                        }
                    }
                    else { // 没有半价配置，使用原价
                        if (!empty($cost)) {
                            $costAry[] = array($cardShop["cost_type"], $cardShop["cost_item_id"], $cost);
                        }
                    }
                }
                else { // 有免费次数
                    $costAry = array();
                }
            } else if ($isFreeTen) { // 十免费抽
                $cardShop["remain_free_count"] -= $count;
                $this->_setUserCardShopFreeBuy($id, $cardShop['free_count'], $this->uid, $count); // 增加免费购买次数1次
                $costAry = array();
            } else { // 多抽，使用原价
                $costAry[] = array($cardShop["cost_type"], $cardShop["cost_item_id"], $cost);
            }
        }

        // 获得抽到的卡， ！！手气值类型为重置型是$lucky覆写为手气值
        $rolls = $this->_rollCardShop($cardShop, $cardDetailMap, $lucky, $count, $userNormalBingo, empty($costAry));

        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'coachCardShop');

        //活动卡包红点
        if (!empty($cardShop['activity_id'])){
            $activityInfo = Static_Data::getActivityInfo($cardShop['activity_id']);
            M('User_Activity')->triggerFlag($activityInfo['type'], $cardShop['activity_id'], $activityInfo['pid'], $activityInfo['group']);
        }

        return array(
            "cardShop"    => $cardShop, // 卡包信息
            "cost"        => $costAry, // 消费信息
            "lucky"       => $lucky, // 幸运值
            "normalLucky" => $userNormalBingo, // 小保底手气值
            "rolls"       => $rolls, // [{card_shop_detail}]
        );
    }

    /**
     * @desc 获取抽卡自动回收卡牌类型
     * @return int
     */
    public function getRecycleType(){
        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('recycle_guess_coach_card_type'));
        if(empty($playerExtraInfo['recycle_guess_coach_card_type'])){
            $playerExtraInfo['recycle_guess_coach_card_type'] = 0;
        }

        return $playerExtraInfo['recycle_guess_coach_card_type'];
    }

    /**
     * @desc 抽卡回收的卡牌类型
     * @param $recycleType
     * @param $field
     * @return bool|int
     * @throws Exception
     */
    public function updateRecycleType($recycleType, $field = 'recycle_guess_coach_card_type') {
        $this->addLock();
        if($field == 'recycle_guess_coach_card_type'){
            if(!isset($this->_autoRecycleMap[$recycleType]) && $recycleType != 0){
                E(Constant_Status::PARAM_ERROR);
            }
        }else{
            E(Constant_Status::PARAM_ERROR);
        }
        Redis('PlayerExtra')->savePlayerExtra($this->uid, array($field => $recycleType), $this->playerExpireTime);

        return $recycleType;
    }

    /**
     * 卡包抽卡
     * 集卡抽时，稀有卡轮流获得一次后再使用随机任意卡；10必中1金卡，金卡为普通卡牌类型（非稀有卡）
     * 达到大保底，按大保底权重roll
     * 达到小保底，按小保底权重roll
     * @param object $cardShop
     * @param $userLucky
     * @param $cardDetailMap
     * @param int $count 抽卡次数 默认1
     * @param int $userNormalBingo 小保底手气
     * @param int $isFree 是否免费
     * @return int|array 卡包明细数组
     * @throws Exception
     */
    private function _rollCardShop($cardShop, $cardDetailMap, &$userLucky, $count, &$userNormalBingo, $isFree) {
        $result = array();
        // 限购活动加锁
        if (!empty($cardShop["user_max_num"])) {
            $this->_addRollLock($cardShop["id"], $this->uid);
        }

        // 构建不同类型的roll数据
        $rollAry = $rareRollAry = $debingoAry = $normalAry = $remainAry = $userCollectHave = $tenGold = array();
        foreach ($cardDetailMap as $v) {
            if ($v["weight"] > 0) {
                $rollAry[$v["id"]] = $v["weight"]; // 所有卡牌权重
            }
            if ($v["type"] == 2) { // 稀有卡类型
                if ($v["rare_weight"] > 0) {
                    $rareRollAry[$v["id"]] = $v["rare_weight"]; // 大保底权重
                }
                if ($cardShop["normal_bingo"] > 0 && $v["normal_weight"] > 0) {
                    $normalAry[$v["id"]] = $v["normal_weight"]; // 小保底权重
                }
            }

            if ($cardShop["bingo_type"] == 1 && $v["type"] != 2 && $v["weight"] > 0) { // 重置手气类型时反保护
                $debingoAry[$v["id"]] = $v["weight"]; // 反保护权重
            }
        }

        if ($cardShop["bingo_type"] == 2) { // 不重置手气
            if (empty($rareRollAry)) {
                E(Constant_Status::CARD_SHOP_FAILURE);
            }
        }
        else if ($cardShop["bingo_type"] == 1) { // 重置手气
            if (empty($rareRollAry) || empty($debingoAry)) {
                E(Constant_Status::CARD_SHOP_FAILURE);
            }
        }

        if (empty($cardShop['is_sill'])){
            if (empty($rollAry)) {
                E(Constant_Status::CARD_SHOP_FAILURE);
            }
            if ($cardShop["normal_bingo"] > 0 && empty($normalAry)) {
                E(Constant_Status::CARD_SHOP_FAILURE);
            }
        }

        $bingo = 0; // 大保底手气值
        $debingo = 0; // 大保底反保护手气值
        $normalBingo = 0; // 小保底手气值
        if($cardShop["bingo_type"] == 1) { // 重置手气
            $bingo = $this->_getUserCardShopBingoBuy($cardShop["id"], $this->uid);
            $debingo = $this->_getUserCardShopBingoBuy($cardShop["id"], $this->uid, true);
        }
        if ($cardShop["normal_bingo"] > 0) {
            $normalBingo = $this->_getUserCardShopNormalBingoBuy($cardShop["id"], $this->uid);
        }

        //正常抽卡
        if (empty($cardShop['is_sill'])){
            $i = 0; // 手气计数
            while ($i < $count) {
                // 稀有处理 (保底且满5次)
                ++$i;
                if ($cardShop["bingo_type"] == 2) { // 不重置手气
                    ++$userLucky;
                    if ($userLucky % $cardShop["bingo"] == 0) { // 大保底权重随机
                        $tmp = $cardDetailMap[tt_random_by_weight($rareRollAry, 1)];
                    } else {
                        $tmp = $cardDetailMap[tt_random_by_weight($rollAry, 1)]; // 随机
                    }
                }
                else if ($cardShop["bingo_type"] == 1) { // 重置手气
                    ++$bingo;
                    ++$normalBingo;

                    if ($bingo >= $cardShop["bingo"]) { // 满足大保底
                        $tmp = $cardDetailMap[tt_random_by_weight($rareRollAry, 1)];
                        $bingo = 0; // 大保底手气清0
                        $debingo = $cardShop["debingo"]; // 启动反手气保护
                    }
                    else {
                        if ($cardShop["normal_bingo"] > 0 && ($normalBingo >= $cardShop["normal_bingo"])) { // 满足小保底
                            $tmp = $cardDetailMap[tt_random_by_weight($normalAry, 1)];
                            if ($tmp["rare_weight"] > 0) { // 也是大保底卡
                                $bingo = 0; // 大保底手气清0
                                $debingo = $cardShop["debingo"]; // 启动反手气保护
                            }
                        } else {
                            if ($cardShop["debingo"] && $debingo > 0 && $debingo <= $cardShop["debingo"]) {
                                $tmp = $cardDetailMap[tt_random_by_weight($debingoAry, 1)]; // 剔除稀有卡牌随机
                                --$debingo;
                            } else {
                                $tmp = $cardDetailMap[tt_random_by_weight($rollAry, 1)]; // 随机
                            }
                            if ($tmp["rare_weight"] > 0) { // 也是大保底卡牌
                                $bingo = 0; // 大保底手气清0
                                $debingo = $cardShop["debingo"]; // 启动反手气保护
                            }
                        }
                    }
                    if ($tmp["type"] == 2 && !empty($tmp["normal_weight"])) {  // 中稀有小保底手气清0
                        $normalBingo = 0;
                    }
                }
                else { // 无手气值
                    $tmp = $cardDetailMap[tt_random_by_weight($rollAry, 1)]; // 随机
                }

                if(empty($tmp)) {
                    E(Constant_Status::CONFIG_ERROR);
                }

                $result[] = $tmp;
            }
        }else{//新人抽卡(10张卡都给玩家)
            foreach ($cardDetailMap as $v) {
                $result[] = $v;
                if (count($result) >= $count){
                    break;
                }
            }
        }

        if ($cardShop["bingo_type"] == 1) { // 重置手气
            $this->_setUserCardShopBingoBuy($cardShop["id"], $this->uid, $bingo);
            $this->_setUserCardShopBingoBuy($cardShop["id"], $this->uid, $debingo, true);
            $userLucky = $bingo;
        }
        if ($cardShop["normal_bingo"] > 0) {
            $this->_setUserCardShopNormalBingoBuy($cardShop["id"], $this->uid, $normalBingo);
        }
        $userNormalBingo = $normalBingo;
        return $result;
    }


    /**
     * @desc 构建返回抽包数据
     * @param $shopType
     * @param $rollList
     * @param $isFreeHundred
     * @return array
     * @throws Exception
     */
    private function _buildRollInfo($shopType, $rollList, $isFreeHundred=false) {
        $rewardAry = $rolls = $rewardMap = $rollMap = $rollCountMap = $rollCard = $agreementMap = array();
        foreach ($rollList as $cardShopDetail) {

            if (!isset($rollMap[$cardShopDetail["id"]])) {
                $cardInfo = $this->_buildCardInfo($shopType, $cardShopDetail["card_id"]);
                $res = array(
                    'id'             => $cardShopDetail["card_id"],
                    "type"           => $cardShopDetail["type"],
                    "card_type"      => $cardShopDetail["card_type"],
                    "card_id"        => $cardShopDetail["card_id"],
                    'card_member_id' => $cardInfo["card_member_id"],
                );
                $res['is_recycle'] = 0;
                // 标注已回收
                if(!empty($cardShopDetail['is_recycle'])){
                    $res['is_recycle'] = $cardShopDetail['is_recycle'];
                    $res['recycle_type'] = $cardShopDetail['recycle_type'];
                    $res['recycle_num'] = $cardShopDetail['recycle_num'];
                }

                //获取卡牌碎片数量
                $cardQuality = Static_Data::getCardQuality($cardInfo['quality']);
                $res['piece_num'] = $cardQuality['piece_num'];
                $res['quality'] = $cardInfo["quality"];

                $rollMap[$cardShopDetail["id"]] = $res;

                $rollCountMap[$cardShopDetail["id"]] = 1;
                if ($cardInfo["quality"] == 10501){
                    $cardInfo["quality"] += 1000;
                }

                $rollCard[$cardShopDetail["id"]] = $cardInfo["quality"];
            } else {
                ++$rollCountMap[$cardShopDetail["id"]];
            }
        }

        if (!empty($rollCard) && $isFreeHundred) {
            arsort($rollCard); // 根据品质排序
        }

        foreach ($rollCard as $cardShopDetailId => $v) {
            for ($j = 0; $j < $rollCountMap[$cardShopDetailId]; ++$j) {
                $rolls[] = $rollMap[$cardShopDetailId];
            }
        }

        foreach ($rewardMap as $resource => $num) {
            $rewardAry[] = array($resource, 0, $num); // +资源
        }


        return array(
            "rolls" => $rolls, // 排序后抽出的合同卡牌
            "reward" => $rewardAry, // 抽卡获得的资源
        );
    }

    /**
     * @desc 处理后续缓存信息(抽卡日志，卡包的抽卡信息)
     * @param $cardShop
     * @param $rolls
     * @param $count
     * @param $logTenType
     * @param $totalCost
     * @param $recycleType
     * @param $recycleScoutNum
     * @param $recycleDiamondNum
     * @param $costItemId
     * @param $itemDiamondNum
     * @param $playerWishId
     * @return int
     */
    private function _dealUserCardShopData($cardShop, $rolls, $count, $logTenType, $totalCost, $recycleType, $recycleScoutNum, $recycleDiamondNum, $costItemId, $itemDiamondNum, $playerWishId) {
        // 构建当前时间戳
        $now = tt_time();
        $cards = $recycleCards = array();
        foreach ($rolls as $cardShopDetail) {
            $cards[] = (int)$cardShopDetail["id"];
            if(!empty($cardShopDetail['is_recycle'])){
                if(!isset($recycleCards[$cardShopDetail["id"]])){
                    $recycleCards[$cardShopDetail["id"]] = 0;
                }
                $recycleCards[$cardShopDetail["id"]] ++;
            }
        }
        // 保存玩家抽卡信息
        $saveData = array(
            "player_id"             => $this->uid,
            "cost_type"             => $cardShop["cost_type"],
            "cost"                  => $totalCost,
            "cost_item_id"          => $costItemId,
            "cost_item_diamond_num" => $itemDiamondNum,
            "card_shop_id"          => $cardShop["id"],
            "shop_type"             => $cardShop["shop_type"],
            "card_shop_type"        => $cardShop["type"],
            "lucky_count"           => $cardShop["lucky_count"],
            "normal_lucky_count"    => $cardShop["normal_lucky_count"],
            "cards"                 => json_encode($cards),
            "recycle_diamond_num"   => $recycleDiamondNum,
            "recycle_scout_num"     => $recycleScoutNum,
            'recycle_type'          => $recycleType,
            "is_ten"                => (int)($logTenType),
            "draw_num"              => $count,
            'recycle_cards'         => json_encode($recycleCards),
            "player_wish_id"        => (int)($playerWishId),
            "create_time"           => $now,
            "table"                 => "player_coach_card_shop_log",
        );

        Redis('Tracer')->addLog($saveData);

        // 设置玩家卡包购买数量(不重置手气)
        if ($cardShop["bingo_type"] == 2) {
            $this->_incrUserCardBingoBuy($cardShop["id"], $this->uid, $count);
        }

        //限购次数
        if ($cardShop["user_max_num"] > 0){
            $this->_setUserCardShopLimitDrawNum($cardShop["id"], $this->uid, $cardShop['user_max_type'], $count);
        }

        //累计抽卡数(包含免费)
        $this->_incrUserCardShopTotalNum($cardShop["id"], $this->uid, $count);

        //卡包有效期，已设置了结束时间的卡包需要设置过期时间
        $expireTime = 0;
        if (!empty($cardShop['end_time'])){
            $expireTime = $cardShop['end_time'] + self::CARD_SHOP_EXPIRE_TIME;
        }

        // 参与玩家数
        $this->redisCoachCardShop->addCoachCardShopPlayer($cardShop["id"], $this->uid, $expireTime);
        // 抽卡次数
        $this->redisCoachCardShop->setCoachCardShopStat($cardShop["id"], 0, $count, $expireTime);
        // 消费资源
        $this->redisCoachCardShop->setCoachCardShopStat($cardShop["id"], $cardShop["cost_type"], $totalCost, $expireTime);

        return true;
    }

    /**
     * 自动回收卡
     * @param $cardShopType
     * @param $rolls
     * @param $recycleType
     * @param int $remainDiamondNum 剩余钻石数
     * @return array|bool|int
     * @throws Exception
     */
    private function _autoRecycleCard($cardShopType, &$rolls, $recycleType, $remainDiamondNum) {

        $recycleIndex = $recycleMap = array();

        $quality = !empty($this->_autoRecycleMap[$recycleType]) ? $this->_autoRecycleMap[$recycleType]["quality"] : array(); // 回收品质数组
        /** @var Model_User_CoachCards $model */
        $model = M("User_CoachCards");
        $cardMemberIdLockMap = '';

        $result = $only101 =  array('cost_diamond_num' => 0, 'scout' => 0);
        $creditFlag = $remainDiamondNum;

        foreach ($rolls as $k => &$v) {
            $staticCardInfo = Static_Data::getCoachCardInfo($v["card_id"]);
            $v['quality'] = $staticCardInfo["quality"];
            if (empty($cardMemberIdLockMap) && isset($quality[$staticCardInfo["quality"]])) {
                $result2 = array();
                if (empty($quality[$staticCardInfo["quality"]])) { // 免费回收
                    $result2 = $model->tradeCardPreview(array($v["card_id"]), false, true); // 免费回收
                    $backType = Constant_HashMap::$resourceDes[$result2["trade_type"]];
                    if (isset($result[$backType])) {
                        $result[$backType] += $result2["trade_num"];
                    } else {
                        $result[$backType] = $result2["trade_num"];
                    }
                    $recycleIndex[$k] = array($result2["trade_type"], $result2["trade_num"]);

                    if (isset($only101[$backType])) {
                        $only101[$backType] += $result2["trade_num"];
                    } else {
                        $only101[$backType] = $result2["trade_num"];
                    }
                    $only101["recycleIndex"][$k] = array($result2["trade_type"], $result2["trade_num"]);
                } else if ($creditFlag > 0) { // 资源双倍回收
                    $result2 = $model->tradeCardPreview(array($v["card_id"]), true, true); // 资源双倍回收
                    $creditFlag -= $result2["cost_diamond_num"];
                    if ($creditFlag >= 0) { // 金币够，可回收
                        $result["cost_diamond_num"] += $result2["cost_diamond_num"];
                        $backType = Constant_HashMap::$resourceDes[$result2["trade_type"]];
                        if (isset($result[$backType])) {
                            $result[$backType] += $result2["trade_num"];
                        } else {
                            $result[$backType] = $result2["trade_num"];
                        }
                        $recycleIndex[$k] = array($result2["trade_type"], $result2["trade_num"]);
                    }
                }
                $v["card_member_lock"] = 0;

                if(!empty($result2['trade_card_list'])) {
                    foreach ($result2['trade_card_list'] as $tradeCard) {
                        M('Common_Tracer')->activity([
                            Constant_Param::ACTIVITY_COACH_CARD_TRADE => $tradeCard['trade_num'],
                        ], $this->uid, tt_time(), [
                            Constant_Param::ACTIVITY_COACH_CARD_TRADE => $tradeCard['quality'],
                        ]);
                    }
                }
            } else if (!empty($cardMemberIdLockMap)) {
                $v["card_member_lock"] = 1;
            }
        }

        if ($result["cost_diamond_num"] > $remainDiamondNum) { // 如果超支则只回收铜卡
            $recycleIndex = array();
            if (!empty($only101["recycleIndex"])) {
                $recycleIndex = $only101["recycleIndex"];
                unset($only101["recycleIndex"]);
            }
            $result = $only101;
        }
        if (!empty($recycleIndex)) {
            foreach ($recycleIndex as $index => $chip) {
                $rolls[$index]["is_recycle"] = 1; // 标注已回收

                $rolls[$index]["recycle_type"] = $chip[0]; // 回收类型
                $rolls[$index]["recycle_num"] = $chip[1]; // 回收数量
                if (isset($recycleMap[$rolls[$index]["card_id"]])) {
                    ++$recycleMap[$rolls[$index]["card_id"]]["num"];
                }
                else {
                    $recycleMap[$rolls[$index]["card_id"]] = array("num" => 1, "quality" => $rolls[$index]["quality"], "id" => $rolls[$index]["id"]);
                }
            }
            $result["recycleMap"] = $recycleMap;
        }

        return $result;
    }

    /**
     * @desc 构建卡牌信息
     * @param $shopType int 0 商城类型 0:球员卡牌
     * @param $cardId   int 卡牌id(对应card表id)
     * @return mixed
     * @throws Exception
     */
    private function _buildCardInfo($shopType, $cardId) {
        if (empty($shopType)) { // 教练商城
            $cardInfo = Static_Data::getCoachCardInfo($cardId);
            return $cardInfo;
        }
    }

    /**
     * 获取卡包奖励
     * @return array
     */
    public function getCoachCardShopRewardList() {
        $nowTime = tt_time();

        $rewardList = $this->redisCoachCardShop->getPlayerCoachCardShopRewardList($this->uid);
        $list = array();
        foreach ($rewardList as $cardShopId) {
            $playerCardShopInfo = $this->redisCoachCardShop->getPlayerCoachCardShopInfo($this->uid, $cardShopId, array('free_count', 'limit_draw_num', 'user_max_num', 'end_time'));
            $playerCardShopInfo['end_time'] = !empty($playerCardShopInfo['end_time']) ? $playerCardShopInfo['end_time'] : 0;

            if(($playerCardShopInfo['end_time'] && $playerCardShopInfo['end_time'] <= $nowTime) ||
                (!empty($playerCardShopInfo['user_max_num'])
                    && $playerCardShopInfo['limit_draw_num'] - $playerCardShopInfo['user_max_num'] >= 0)) { // 到时间或次数用完不展示
                continue;
            }
            $list[$cardShopId] = $playerCardShopInfo;
        }
        return $list;
    }

    /**
     * @desc 验证数据合法性
     * @param $cardShop
     * @param $count
     * @param $isTen
     * @param $playerWishCardShopInfo array 许愿卡包
     * @return bool|int
     * @throws Exception
     */
    private function _validCardShopGuess($cardShop, $count, $isTen, $playerWishCardShopInfo=array()) {
        if (empty($cardShop["state"])) {
            E(Constant_Status::CARD_SHOP_CLOSE);
        }
        if ($isTen && $cardShop['cost_ten'] <= 0) {
            E(Constant_Status::PARAM_ERROR);
        }

        if ($cardShop["start_time"] > tt_time()) {
            E(Constant_Status::CARD_SHOP_NOT_START);
        }
        if (!empty($cardShop["end_time"]) && $cardShop["end_time"] <= tt_time()) {
            E(Constant_Status::CARD_SHOP_END);
        }

        //许愿活动卡包
        if(!empty($cardShop['sub_type']) && $cardShop['sub_type'] == Model_User_CardShop::CARD_SHOP_SUB_TYPE_WISH){
            //不存在或者已过期
            if(empty($playerWishCardShopInfo) || tt_time() >= $playerWishCardShopInfo['expire_time']){
                E(Constant_Status::CARD_SHOP_NOT_EXIST);
            }
        }

        if (!empty($cardShop["user_max_num"])) { // 有限定次数，判断抽卡是否超过次数限制
            $userMaxNum = $cardShop["user_max_num"];
            if ($cardShop["type"] != Constant_Param::CARD_SHOP_TYPE_REWARD) {
                $rollCount = (int)$this->_getUserCardShopLimitDrawNum($cardShop["id"], $this->uid, $cardShop['user_max_type']);
            }
            else {
                $rollCount = (int)$cardShop["limit_draw_num"];
            }

            if (($rollCount + $count) > $userMaxNum) {
                E(Constant_Status::CARD_SHOP_NO_MORE);
            }
        }

        return true;
    }

    /**
     * 玩家免费半价并发锁
     * @param $cardShopId
     * @param $playerId
     * @return string
     * @throws Exception
     */
    private function _addCardShopFreeHalfLock($cardShopId, $playerId) {
        $lockCardShopId = $this->getLuckyCardShopId($cardShopId);
        $lockKey = tt_create_rkey(array("COACH_CARD_SHOP_FREE_HALF_LOCK", $lockCardShopId, $playerId));
        if(!$this->addLock($lockKey)) {
            E(Constant_Status::PLAYER_LOCKED);
        }
    }

    /**
     * 获取玩家手气值卡包Id
     * 球员，教练卡包 = 卡包id
     * 球探赛区卡包 = 赛区Id
     * @param $cardShopId
     * @return string
     */
    public function getLuckyCardShopId($cardShopId){
        $luckyCardShopId = $cardShopId;
        return $luckyCardShopId;
    }

    /**
     * @desc 获得玩家卡包限购条件下，已抽卡次数
     * @param $cardShopId           int     卡包id
     * @param $playerId             int     玩家id
     * @param $staticUserMaxType    int     限制类型 0不限制 1日限制 9永久限制
     * @return int
     */
    private function _getUserCardShopLimitDrawNum($cardShopId, $playerId, $staticUserMaxType) {
        $cardShopId = $this->getLuckyCardShopId($cardShopId);
        $playerCardShopInfo = $this->redisCoachCardShop->getPlayerCoachCardShopInfo($playerId, $cardShopId, array('limit_draw_date', 'limit_draw_num'));
        $playerCardShopInfo['limit_draw_date'] = !empty($playerCardShopInfo['limit_draw_date']) ? $playerCardShopInfo['limit_draw_date'] : 0;
        $playerCardShopInfo['limit_draw_num'] = !empty($playerCardShopInfo['limit_draw_num']) ? $playerCardShopInfo['limit_draw_num'] : 0;

        if ($staticUserMaxType == 1){
            $currDate = date('Ymd');
            if ($currDate != $playerCardShopInfo['limit_draw_date']){
                $playerCardShopInfo['limit_draw_num'] = 0;
            }
        }

        return $playerCardShopInfo['limit_draw_num'];
    }

    /**
     * 获得玩家卡包稀有卡手气值
     * @param $cardShopId
     * @param $playerId
     * @param $deBingo
     * @return int
     */
    private function _getUserCardShopBingoBuy($cardShopId, $playerId, $deBingo = false) {
        $luckyCardShopId = $this->getLuckyCardShopId($cardShopId);
        if($deBingo) {
            $filedName = 'debingo_num';
        } else {
            $filedName = 'bingo_num';
        }

        $playerCardShopInfo = $this->redisCoachCardShop->getPlayerCoachCardShopInfo($playerId, $luckyCardShopId, array($filedName));
        $playerCardShopInfo[$filedName] = !empty($playerCardShopInfo[$filedName]) ? $playerCardShopInfo[$filedName] : 0;

        return $playerCardShopInfo[$filedName];
    }

    /**
     * 使用卡包奖励
     * @param $cardShopId
     * @param int $count
     */
    public function useCardShopReward($cardShopId, $count = 1) {
        $playerCardShopInfo = $this->redisCoachCardShop->getPlayerCoachCardShopInfo($this->uid, $cardShopId, array('free_count', 'limit_draw_num', 'user_max_num', 'end_time'));
        if(!empty($playerCardShopInfo)) {
            $freeCount = !empty($playerCardShopInfo['free_count']) ? $playerCardShopInfo['free_count'] : 0;

            $updateArr = array();

            if($freeCount && $freeCount >= $count) {
                $updateArr['free_count'] = $freeCount-$count;
            } else {
                $updateArr['free_count'] = 0;
            }
            $updateArr['limit_draw_num'] = $count;

            $this->redisCoachCardShop->setPlayerCoachCardShopInfo($this->uid, $cardShopId, $updateArr, $this->playerExpireTime);
        }
    }

    /**
     * @desc 获得玩家卡包每日免费剩余次数
     * @param $cardShopId       int     卡包id
     * @param $playerId         int     玩家id
     * @param $dayLoopFreeCount int     每日可获得的免费次数
     * @return int
     */
    private function _getUserCardShopDayFreeNum($cardShopId, $playerId, $dayLoopFreeCount=0) {
        if (empty($dayLoopFreeCount)){
            return 0;
        }

        $cardShopId = $this->getLuckyCardShopId($cardShopId);

        $playerCardShopInfo = $this->redisCoachCardShop->getPlayerCoachCardShopInfo($playerId, $cardShopId, array('free_day_use_date', 'free_day_use_num'));
        $playerCardShopInfo['free_day_use_date'] = !empty($playerCardShopInfo['free_day_use_date']) ? $playerCardShopInfo['free_day_use_date'] : 0;
        $playerCardShopInfo['free_day_use_num'] = !empty($playerCardShopInfo['free_day_use_num']) ? $playerCardShopInfo['free_day_use_num'] : 0;

        $currDate = date('Ymd');
        if ($currDate != $playerCardShopInfo['free_day_use_date']){
            $playerCardShopInfo['free_day_use_num'] = 0;
        }

        return $dayLoopFreeCount - $playerCardShopInfo['free_day_use_num'];
    }

    /**
     * 获得玩家卡包购买数量
     * @param $cardShopId
     * @param $playerId
     * @return int
     */
    private function _getUserCardShopFreeBuy($cardShopId, $playerId) {
        $freeCardShopId = $this->getLuckyCardShopId($cardShopId);

        $playerCardShopInfo = $this->redisCoachCardShop->getPlayerCoachCardShopInfo($playerId, $freeCardShopId, array('free_buy_num'));
        $playerCardShopInfo['free_buy_num'] = !empty($playerCardShopInfo['free_buy_num']) ? $playerCardShopInfo['free_buy_num'] : 0;

        return $playerCardShopInfo['free_buy_num'];
    }

    /**
     * @desc 获得玩家卡包每日半价剩余次数
     * @param $cardShopId       int     卡包id
     * @param $playerId         int     玩家id
     * @param $dayLoopHalfCount int     每日可获得的半价次数
     * @return int
     */
    private function _getUserCardShopDayHalfNum($cardShopId, $playerId, $dayLoopHalfCount=0) {
        if (empty($dayLoopHalfCount)){
            return 0;
        }

        $cardShopId = $this->getLuckyCardShopId($cardShopId);

        $playerCardShopInfo = $this->redisCoachCardShop->getPlayerCoachCardShopInfo($playerId, $cardShopId, array('half_day_use_date', 'half_day_use_num'));
        $playerCardShopInfo['half_day_use_date'] = !empty($playerCardShopInfo['half_day_use_date']) ? $playerCardShopInfo['half_day_use_date'] : 0;
        $playerCardShopInfo['half_day_use_num'] = !empty($playerCardShopInfo['half_day_use_num']) ? $playerCardShopInfo['half_day_use_num'] : 0;

        $currDate = date('Ymd');
        if ($currDate != $playerCardShopInfo['half_day_use_date']){
            $playerCardShopInfo['half_day_use_num'] = 0;
        }

        return $dayLoopHalfCount - $playerCardShopInfo['half_day_use_num'];
    }

    /**
     * 获得玩家卡包购买数量
     * @param $cardShopId
     * @param $playerId
     * @return int
     */
    private function _getUserCardShopHalfBuy($cardShopId, $playerId) {
        $halfCardShopId = $this->getLuckyCardShopId($cardShopId);

        $playerCardShopInfo = $this->redisCoachCardShop->getPlayerCoachCardShopInfo($playerId, $halfCardShopId, array('half_buy_num'));
        $playerCardShopInfo['half_buy_num'] = !empty($playerCardShopInfo['half_buy_num']) ? $playerCardShopInfo['half_buy_num'] : 0;

        return $playerCardShopInfo['half_buy_num'];
    }

    /**
     * @desc 增量设置玩家卡包免费购买数量
     * @param $cardShopId
     * @param $cardShopFreeNum int 卡包初始免费次数
     * @param $playerId
     * @param int $count 增量
     */
    private function _setUserCardShopFreeBuy($cardShopId, $cardShopFreeNum, $playerId, $count = 1) {
        $cardShopId = $this->getLuckyCardShopId($cardShopId);

        $playerCardShopInfo = $this->redisCoachCardShop->getPlayerCoachCardShopInfo($playerId, $cardShopId, array('free_buy_num', 'free_day_use_date', 'free_day_use_num', 'ad_free_num'));
        $playerCardShopInfo['free_buy_num'] = !empty($playerCardShopInfo['free_buy_num']) ? $playerCardShopInfo['free_buy_num'] : 0;
        $playerCardShopInfo['free_day_use_date'] = !empty($playerCardShopInfo['free_day_use_date']) ? $playerCardShopInfo['free_day_use_date'] : 0;
        $playerCardShopInfo['free_day_use_num'] = !empty($playerCardShopInfo['free_day_use_num']) ? $playerCardShopInfo['free_day_use_num'] : 0;
        $playerCardShopInfo['ad_free_num'] = !empty($playerCardShopInfo['ad_free_num']) ? $playerCardShopInfo['ad_free_num'] : 0;

        $currDate = date('Ymd');
        if ($currDate != $playerCardShopInfo['free_day_use_date']){
            $playerCardShopInfo['free_day_use_num'] = 0;
        }

        $updatePlayerCardShopData['free_day_use_date'] = $currDate;
        //基础免费次数未使用完
        if ($playerCardShopInfo['free_buy_num'] + $count <= $cardShopFreeNum+ $playerCardShopInfo['ad_free_num']){
            $updatePlayerCardShopData['free_buy_num'] = $playerCardShopInfo['free_buy_num'] + $count;
        }else{
            $updatePlayerCardShopData['free_buy_num'] = $cardShopFreeNum+ $playerCardShopInfo['ad_free_num'];
            $updatePlayerCardShopData['free_day_use_num'] = $playerCardShopInfo['free_day_use_num'] + $playerCardShopInfo['free_buy_num'] + $count - $cardShopFreeNum- $playerCardShopInfo['ad_free_num'];;
        }
        $this->redisCoachCardShop->setPlayerCoachCardShopInfo($playerId, $cardShopId, $updatePlayerCardShopData, $this->playerExpireTime);
    }

    /**
     * @desc 增量设置玩家卡包半价购买数量
     * @param $cardShopId
     * @param $cardShopHalfNum int 卡包初始半价次数
     * @param $playerId
     * @param int $count 增量
     */
    private function _setUserCardShopHalfBuy($cardShopId, $cardShopHalfNum, $playerId, $count = 1) {
        $cardShopId = $this->getLuckyCardShopId($cardShopId);

        $playerCardShopInfo = $this->redisCoachCardShop->getPlayerCoachCardShopInfo($playerId, $cardShopId, array('half_buy_num', 'half_day_use_date', 'half_day_use_num'));
        $playerCardShopInfo['half_buy_num'] = !empty($playerCardShopInfo['half_buy_num']) ? $playerCardShopInfo['half_buy_num'] : 0;
        $playerCardShopInfo['half_day_use_date'] = !empty($playerCardShopInfo['half_day_use_date']) ? $playerCardShopInfo['half_day_use_date'] : 0;
        $playerCardShopInfo['half_day_use_num'] = !empty($playerCardShopInfo['half_day_use_num']) ? $playerCardShopInfo['half_day_use_num'] : 0;

        $currDate = date('Ymd');
        if ($currDate != $playerCardShopInfo['half_day_use_date']){
            $playerCardShopInfo['half_day_use_num'] = 0;
        }

        $updatePlayerCardShopData['half_day_use_date'] = $currDate;
        //基础免费次数未使用完
        if ($playerCardShopInfo['half_buy_num'] + $count <= $cardShopHalfNum){
            $updatePlayerCardShopData['half_buy_num'] = $playerCardShopInfo['half_buy_num'] + $count;
        }else{
            $updatePlayerCardShopData['half_buy_num'] = $cardShopHalfNum;
            $updatePlayerCardShopData['half_day_use_num'] = $playerCardShopInfo['half_day_use_num'] + $playerCardShopInfo['half_buy_num'] + $count - $cardShopHalfNum;
        }
        $this->redisCoachCardShop->setPlayerCoachCardShopInfo($playerId, $cardShopId, $updatePlayerCardShopData, $this->playerExpireTime);
    }

    /**
     * 获得玩家卡包稀有卡手气值
     * @param $cardShopId
     * @param $playerId
     * @return int
     */
    private function _getUserCardShopNormalBingoBuy($cardShopId, $playerId) {
        $luckyCardShopId = $this->getLuckyCardShopId($cardShopId);

        $playerCardShopInfo = $this->redisCoachCardShop->getPlayerCoachCardShopInfo($playerId, $luckyCardShopId, array('normal_bingo_num'));
        $playerCardShopInfo['normal_bingo_num'] = !empty($playerCardShopInfo['normal_bingo_num']) ? $playerCardShopInfo['normal_bingo_num'] : 0;

        return $playerCardShopInfo['normal_bingo_num'];
    }

    /**
     * 设置玩家卡包稀有卡手气值
     * @param $cardShopId
     * @param $playerId
     * @param int $count 数量
     * @param $deBingo
     */
    private function _setUserCardShopBingoBuy($cardShopId, $playerId, $count, $deBingo = false) {
        $luckyCardShopId = $this->getLuckyCardShopId($cardShopId);
        if($deBingo) {
            $updateData = array('debingo_num' => $count);
        } else {
            $updateData = array('bingo_num' => $count);
        }

        $this->redisCoachCardShop->setPlayerCoachCardShopInfo($playerId, $luckyCardShopId, $updateData, $this->playerExpireTime);
    }

    /**
     * 设置玩家卡包稀有卡手气值
     * @param $cardShopId
     * @param $playerId
     * @param int $count 数量
     */
    private function _setUserCardShopNormalBingoBuy($cardShopId, $playerId, $count) {
        $luckyCardShopId = $this->getLuckyCardShopId($cardShopId);

        $this->redisCoachCardShop->setPlayerCoachCardShopInfo($playerId, $luckyCardShopId, array('normal_bingo_num' => $count), $this->playerExpireTime);
    }

    /**
     * 设置玩家卡包购买数量
     * @param $cardShopId
     * @param $playerId
     * @param int $count 增量
     */
    private function _incrUserCardBingoBuy($cardShopId, $playerId, $count) {
        $luckyCardShopId = $this->getLuckyCardShopId($cardShopId);
        $this->redisCoachCardShop->incrPlayerCoachCardShopInfo($playerId, $luckyCardShopId, 'bingo_num', $count, $this->playerExpireTime);
    }

    /**
     * @desc 设置玩家卡包限购条件下，已抽卡次数
     * @param $cardShopId           int     卡包id
     * @param $playerId             int     玩家id
     * @param $staticUserMaxType    int     限制类型 0不限制 1日限制 9永久限制
     * @param int $count 增量
     */
    private function _setUserCardShopLimitDrawNum($cardShopId, $playerId, $staticUserMaxType, $count = 1) {
        $cardShopId = $this->getLuckyCardShopId($cardShopId);

        $playerCardShopInfo = $this->redisCoachCardShop->getPlayerCoachCardShopInfo($playerId, $cardShopId, array('limit_draw_date', 'limit_draw_num'));

        $playerCardShopInfo['limit_draw_date'] = !empty($playerCardShopInfo['limit_draw_date']) ? $playerCardShopInfo['limit_draw_date'] : 0;
        $playerCardShopInfo['limit_draw_num'] = !empty($playerCardShopInfo['limit_draw_num']) ? $playerCardShopInfo['limit_draw_num'] : 0;

        //日限制
        if ($staticUserMaxType == 1){
            $currDate = date('Ymd');
            $updatePlayerCardShopData['limit_draw_date'] = $currDate;
            if ($currDate != $playerCardShopInfo['limit_draw_date']){
                $playerCardShopInfo['limit_draw_num'] = 0;
            }
        }

        $updatePlayerCardShopData['limit_draw_num'] = $playerCardShopInfo['limit_draw_num'] + $count;

        $this->redisCoachCardShop->setPlayerCoachCardShopInfo($playerId, $cardShopId, $updatePlayerCardShopData, $this->playerExpireTime);
    }

    /**
     * @desc 设置玩家卡包累计抽卡次数
     * @param $cardShopId
     * @param $playerId
     * @param int $count 增量
     */
    private function _incrUserCardShopTotalNum($cardShopId, $playerId, $count) {
        $luckyCardShopId = $this->getLuckyCardShopId($cardShopId);
        $this->redisCoachCardShop->setPlayerCoachCardShopInfo($playerId, $luckyCardShopId, array('total_num' => $count), $this->playerExpireTime);
    }

    /**
     * 玩家限购并发锁
     * @param int $cardShopId card_shop表id
     * @param int $playerId
     * @throws Exception
     */
    private function _addRollLock($cardShopId, $playerId) {
        $lockKey = tt_create_rkey(array('COACH_CARD_SHOP_ROLL_LOCK', $cardShopId, $playerId));
        if(!$this->addLock($lockKey)) {
            E(Constant_Status::PLAYER_LOCKED);
        }
    }

    /**
     * 筛选限时卡包 || 基础卡包
     * @param $pageType
     * @param $info
     * @return int
     */
    public function isAvailablePageType($pageType , $info){
        $infoType = self::PAGE_TYPE_BASIC;
        //限时卡包(活动卡包  + 奖励卡包)
        if(!empty($info["type"])){
            if ($info["type"] == Constant_Param::CARD_SHOP_TYPE_REWARD){
                $infoType = self::PAGE_TYPE_REWARD;
            }elseif($info["type"] == Constant_Param::CARD_SHOP_TYPE_PROMOTION){
                if (empty($info['sub_type'])){
                    $infoType = self::PAGE_TYPE_TIME;
                }else if ($info['sub_type'] == self::CARD_SHOP_SUB_TYPE_SPECIAL){
                    $infoType = self::PAGE_TYPE_SPECIAL;
                }
            }
        }
        return $infoType == $pageType ?1:0;
    }

    /**
     * 构建返回数据
     * @param $info
     * @param $now
     * @param $connectActivity
     * @param $wishCardShopInfo
     * @return array
     * @throws Exception
     */
    public function buildCardShopData($info, $now, $connectActivity = array(), $wishCardShopInfo = array()) {
        $result = array();
        $keys = array(
            "id",
            "activity_id",
            "type", // 商城类型 1基础卡包 2奖励卡包 3限时卡包
            "title",
            "cost_type", // 消费类型
            "cost", // 单抽价格
            "cost_item_id", // 消耗道具ID
            "item_diamond_num", // 道具抵扣钻石数量 1道具需要消耗多少钻石
            "cost_ten", // 十连抽价格
            "user_max_type", //限购类型
            "user_max_num", // 最大购买数量
            "icon", // 图标
            "image", // 背景图片
            "small_image", // 列表图（小图 活动卡包）
            "protect_quality", // 保底级别
            "free_count", // 保底级别
            "half_count", // 保底级别
            "sort", // 排序
            "is_sill",
        );

        //获取玩家卡包信息
        $playerCardShopInfo = $this->getFormatPlayerCoachCardShopInfo($info["id"], $this->uid);
        $result['is_show_ad'] = 0;//sub_type=1;特别卡包
        if($info["type"] == Constant_Param::CARD_SHOP_TYPE_PROMOTION && $info['sub_type']==1 && empty($playerCardShopInfo['ad_free_num'])){
            $result['is_show_ad'] = 1;
        }
        foreach ($keys as $v) {
            if(isset($info[$v])){
                $result[$v] = $info[$v];
            }
        }
        if (!empty($info["end_time"])) {
            $result["remain_time"] = $info["end_time"] - $now;
        }

        //许愿卡包:大保底按一级卡牌球员走
        if(!empty($info['sub_type']) && $info['sub_type'] == Model_User_CardShop::CARD_SHOP_SUB_TYPE_WISH && !empty($wishCardShopInfo['wish_bingo'])){
            $info['bingo'] = $wishCardShopInfo['wish_bingo'];
        }

        if ($info["type"] == Constant_Param::CARD_SHOP_TYPE_REWARD) {
            $result["remain_count"] = $info["user_max_num"] - $info["limit_draw_num"];
            if ($result["remain_count"] < 0) {
                $result["remain_count"] = 0;
            }
            $result["remain_free_count"] = $info["free_count"];
            if ($result["remain_free_count"] < 0) {
                $result["remain_free_count"] = 0;
            }
            $result["remain_half_count"] = 0;

            if ($result["remain_count"] < self::GUESS_TEN) {
                $result["cost_ten"] = 0;
            }
        }
        else if ($info["user_max_num"] > 0) {
            $result["remain_count"] = $info["user_max_num"] - $this->_getUserCardShopLimitDrawNum($info['id'], $this->uid, $info['user_max_type']); // 剩余数量

            if ($result["remain_count"] < 0) {
                $result["remain_count"] = 0;
            }
            if ($result["remain_count"] < self::GUESS_TEN) {
                $result["cost_ten"] = 0;
            }
        }
        if (2 == $info["bingo_type"]) { // 不重置手气值展示
            $lucky = $playerCardShopInfo['bingo_num'];
            $result["lucky_count"] = $info["bingo"]; // 剩余数量
            if (!empty($lucky)) {
                $result["lucky_count"] = $info["bingo"] - ($lucky % $info["bingo"]);
            }
        }
        else if (1 == $info["bingo_type"]) { // 重置手气值展示
            $lucky = $playerCardShopInfo['bingo_num'];
            $result["lucky_count"] = $info["bingo"] - $lucky; // 剩余数量
        }

        //小保底手气值
        $result["normal_lucky_count"] = 0;
        $result["normal_bingo_des"] = "";
        $userNormalLucky = $info["normal_bingo"];
        if (!empty($info["normal_bingo"]) && !empty($info['normal_bingo_des'])) {
            $normalBingo = $this->_getUserCardShopNormalBingoBuy($info["id"], $this->uid);
            if (!empty($normalBingo)) {
                $userNormalLucky = $info["normal_bingo"] - $normalBingo;
            }
            if($userNormalLucky > 0){
                $result["normal_lucky_count"] = $userNormalLucky;
                $result["normal_bingo_des"] = $info['normal_bingo_des'];
            }
        }
        if ($info["type"] != Constant_Param::CARD_SHOP_TYPE_REWARD) { // 其它类型计算免费、半价次数
            if (!empty($info["free_count"]) || !empty($info['day_loop_free_count'])) {
                if (!empty($info['day_loop_free_count'])) {
                    //每日还可使用的免费次数
                    $dayRemainFreeNum = $this->_getUserCardShopDayFreeNum($info["id"], $this->uid, $info['day_loop_free_count']);
                    $result["remain_free_count"] = $info["free_count"] + $dayRemainFreeNum - $playerCardShopInfo['free_buy_num'];
                } else {
                    $result["remain_free_count"] = $info["free_count"]+ $playerCardShopInfo['ad_free_num'] - $playerCardShopInfo['free_buy_num'];
                }

                if ($result["remain_free_count"] < 0) {
                    $result["remain_free_count"] = 0;
                }
            } else {
                $result["remain_free_count"] = $playerCardShopInfo['ad_free_num'] - $playerCardShopInfo['free_buy_num'];
            }
            if (!empty($info["half_count"]) || !empty($info['day_loop_half_count'])) {
                if (!empty($info['day_loop_half_count'])) {
                    //每日还可使用的半价次数
                    $dayRemainHalfNum = $this->_getUserCardShopDayHalfNum($info["id"], $this->uid, $info['day_loop_half_count']);
                    $result["remain_half_count"] = $info["half_count"] + $dayRemainHalfNum - $playerCardShopInfo['half_buy_num'];
                } else {
                    $result["remain_half_count"] = $info["half_count"] - $playerCardShopInfo['half_buy_num'];
                }

                if ($result["remain_half_count"] < 0) {
                    $result["remain_half_count"] = 0;
                }
            } else {
                $result["remain_half_count"] = 0;
            }
        }

        $result["max_num_reset"] = -1;
        if($info["max_num_reset"] !== '' && $result['remain_count'] <= 0) {
            $result["max_num_reset"] = (int)$info["max_num_reset"];
        }

        //关联活动进度
        $result['connect_activity_id'] = !empty($connectActivity[0]['id']) ? $connectActivity[0]['id'] : 0;
        $result['connect_activity_has_reward'] = 0;

        //是否返回有抽包奖励的红点
        if (!empty($result['connect_activity_id'])){
            $flagInfo = Redis('Flag')->getPlayerActivity($this->uid, $result['connect_activity_id'], array('num'));
            if(!empty($flagInfo['num'])){
                $result['connect_activity_has_reward'] = intval($flagInfo['num']);
            }
        }

        //许愿卡包
        if(!empty($info['sub_type']) && $info['sub_type'] == Model_User_CardShop::CARD_SHOP_SUB_TYPE_WISH && !empty($wishCardShopInfo)){
            $result['activity_info']['expire_time'] = $wishCardShopInfo['expire_time'];
            $detailList = array();
            $this->addWishCardShopDetail($wishCardShopInfo['player_wish_id'],$info['id'],$info['shop_type'],$detailList);
        }

        $noFreeCount = 1;
        if(!empty($result["remain_free_count"])){
            $noFreeCount = 0;
        }
        //显示排序(免费在前)
        $result['show_sort'] = $noFreeCount.sprintf("%05d", $result['sort']) ;

        return $result;
    }

    /**
     * @desc 获取卡包信息(字段不存在，会返回0)
     * @param $cardShopId   int 卡包id
     * @param $playerId     int 玩家id
     * @return array
     */
    public function getFormatPlayerCoachCardShopInfo($cardShopId, $playerId){
        $playerCardShopInfo = $this->redisCoachCardShop->getPlayerCoachCardShopInfo($playerId, $cardShopId);

        $fields = array('total_num', 'free_buy_num', 'free_day_use_date', 'free_day_use_num', 'half_buy_num',
                        'half_day_use_date', 'half_day_use_num', 'bingo_num', 'debingo_num', 'normal_bingo_num',
                        'free_count', 'user_max_num', 'end_time', 'limit_draw_date', 'limit_draw_num','ad_free_num');
        foreach ($fields as $field) {
            $playerCardShopInfo[$field] = !empty($playerCardShopInfo[$field]) ? $playerCardShopInfo[$field] : 0;
        }

        return $playerCardShopInfo;
    }

    /**
     * @desc 获取卡包相关活动列表(卡包列表不需要显示，暂时废弃)
     * 1、是否已经全部完成，未完成的列前；
     * 2、按活动排序；
     * 3、按 1=>累计抽卡次数 、2=>累计抽卡总消耗 类型顺序
     * @param $cardShopId
     * @param $activityList
     * @return array
     * @throws Exception
     */
    public function getCardShopActivityList($cardShopId , $activityList){
        $result = array();
        $nowTime = tt_time();
        foreach ($activityList as $info){
            if(empty($info['id']) || empty($info['detail_list'])){
                continue;
            }
            $activityId = $info['id'];
            $activityInfo = Static_Data::getActivityInfo($activityId);
            //排除 无效活动 || 新手 老玩家回归活动
            if(empty($activityInfo['state']) || $activityInfo['start_time'] > $nowTime || $activityInfo['end_time'] < $nowTime) {
                continue;
            }
            $detailList =  $info['detail_list'];
            foreach($detailList as $row) {
                $staticActivityDetailInfo = Static_Data::getActivityDetailInfo($row['id']);
                //关闭的活动
                if(empty($staticActivityDetailInfo['state'])) {
                    continue;
                }

                $batchNo = M("User_Activity")->getBatchNo($staticActivityDetailInfo);
                $playerActivityDetailInfo = M("User_Activity")->getPlayerActivity($activityInfo, $staticActivityDetailInfo, $batchNo);
                //过滤:已完成 并且已领奖
                if(!empty($playerActivityDetailInfo['state']) && !empty($playerActivityDetailInfo['reward_time'])){
                    continue;
                }
                $isAvailable = 0;
                if (!empty($staticActivityDetailInfo['condition']['type'])){
                    $typeInfo = $staticActivityDetailInfo['types'];
                    //限定类型
                    if(in_array($staticActivityDetailInfo['condition']['type'], array(Constant_Param::ACTIVITY_SPECIFIC_CARD_SHOP_TIMES, Constant_Param::ACTIVITY_SPECIFIC_CARD_SHOP))){
                        $referInfo = array();

                        //只能是本卡包
                        if($cardShopId == $staticActivityDetailInfo['condition']['refers'][0][0] ||
                            (isset($staticActivityDetailInfo['condition']['refers'][1][0]) && $cardShopId == $staticActivityDetailInfo['condition']['refers'][1][0])){
                            $isAvailable = 1;
                        }
                        $referValue = M('User_Activity')->getValue($batchNo, $staticActivityDetailInfo);
                        if(isset($staticActivityDetailInfo['loop']) && $staticActivityDetailInfo['loop'] && $referValue) {
                            $referValue -= $staticActivityDetailInfo['condition']['num'] * $playerActivityDetailInfo['reward_times'];
                        }
                        $referInfo['value'] = $referValue ? $referValue : 0;
                        $referInfo['loop'] = $staticActivityDetailInfo['loop'] ?? 0;
                        $playerActivityDetailInfo['types'][] = $referInfo;
                    }
                }

                if(!$isAvailable){
                    continue;
                }
                $result['player_info'] = $playerActivityDetailInfo;
                $rewardDetail = Static_Data::getRewardDetailInfo($staticActivityDetailInfo['reward_detail_id']);
                $result['reward_list'] = tt_get_view_rewards($rewardDetail['awards']);
                $result['activity_info'] = array(
                    'id'=>$row['id'],
                    'activity_id'=>$activityInfo['id'],
                    'title'=>$activityInfo['title'],
                    'content'=>$activityInfo['content'],
                    'link_url'=>$activityInfo['link_url'],
                    'link_id'=>$activityInfo['link_id'],
                    //'is_show_detail'=>$activityInfo['is_show_detail'],
                    'type'=>$activityInfo['type'],
                    'is_hide'=>$activityInfo['is_hide'],
                );
                break 2;
            }
        }
        return $result;
    }

    /**
     * 添加卡包奖励
     * @param $cardShopId
     * @param $days
     * @param $freeCount
     * @param $maxNum
     * @return bool
     */
    public function addCardShopReward($cardShopId, $days, $freeCount, $maxNum) {
        $nowTime = tt_time();
        if($days) {
            $endTime = strtotime(date('Ymd')) + ($days + 1) * 86400;
        } else {
            //不过期卡包
            $endTime = 0;
        }

        $playerCardShopInfo = $this->redisCoachCardShop->getPlayerCoachCardShopInfo($this->uid, $cardShopId);

        if(!empty($playerCardShopInfo)) {
            $playerCardShopInfo['end_time'] = !empty($playerCardShopInfo['end_time']) ? $playerCardShopInfo['end_time'] : 0;
            if($playerCardShopInfo['end_time'] && $playerCardShopInfo['end_time'] <= $nowTime) {
                //已经获得过该卡包，之前设置了过期时间，本次过期了，则重置
                $updatePlayerCardShopData['user_max_num'] = $maxNum;
                $updatePlayerCardShopData['limit_draw_num'] = 0;
                $updatePlayerCardShopData['free_count'] = $freeCount;

                //记录卡包失效日志
                $logData = $playerCardShopInfo;
                unset($logData['id']);
                $logData['reset_time'] = $nowTime;
                $logData['table'] = 'player_coach_card_shop_timeout';

                Redis('Tracer')->addLog($logData);
            } else {
                $this->redisCoachCardShop->incrPlayerCoachCardShopInfo($this->uid, $cardShopId, 'user_max_num', $maxNum, $this->playerExpireTime);
                $this->redisCoachCardShop->incrPlayerCoachCardShopInfo($this->uid, $cardShopId, 'free_count', $freeCount, $this->playerExpireTime);
            }
            if(!$endTime || (int)$playerCardShopInfo['end_time'] <= $endTime) {
                $updatePlayerCardShopData['end_time'] = $endTime;
            }
        } else {
            $updatePlayerCardShopData = array(
                'player_id'      => $this->uid,
                'card_shop_id'   => $cardShopId,
                'free_count'     => $freeCount,
                'limit_draw_num' => 0,
                'user_max_num'   => $maxNum,
                'end_time'       => $endTime,
            );
            //添加玩家奖励卡包列表
            $this->redisCoachCardShop->addPlayerCoachCardShopRewardList($this->uid, $cardShopId, $this->playerExpireTime);
        }

        if (!empty($updatePlayerCardShopData)){
            $this->redisCoachCardShop->setPlayerCoachCardShopInfo($this->uid, $cardShopId, $updatePlayerCardShopData, $this->playerExpireTime);
        }

        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'coachCardShop');

        return true;
    }

    /**
     * @desc 设置抽好卡广播
     * @param $cardShopId int 卡包id
     * @param $playerId   int 玩家id
     * @param $cardId     int 卡牌id(静态库card表id)
     * @throws Exception
     */
    private function _addCardShopNoticeList($cardShopId, $playerId, $cardId) {
        //保存到redis
        $value = implode(",", array($cardShopId, $playerId, $cardId, 1));
        Redis('CardShop')->addCardShopNoticeList($value, self::NOTICE_MAX_NUM - 1);

        //推送长链接
        $info = Redis('Player')->getPlayerById($playerId, array("player_name"));
        $row["player_name"] = $info["player_name"];

        $info = Static_Data::getCoachCardShop($cardShopId);
        $row["card_shop"] = $info ? $info["title"] : "";

        $staticCardInfo = Static_Data::getCoachCardInfo($cardId);
        $row["card"] = $staticCardInfo["name"];
        $row["card_quality"] = $staticCardInfo['quality'];

        M('User_Socket')->addNotify(1, Constant_Param::SOCKET_PLAYER_DATA, ['card_shop' => ['notice' => $row]]);
    }

    /**
     * @desc 更新红点
     * @return array
     * @throws Exception
     */
    public function queueUpdateFlag(){
        $data = array();
        for ($pageType = 1; $pageType <= 4; $pageType++) {
            $flagRes = $this->getCardShopList(1000, 0, 0, $pageType, 0, 1);

            $data['free'][$pageType] = $flagRes['free'];
            $data['reward'][$pageType] = $flagRes['reward'];
        }

        M('User_Flag')->setPlayerFlag(['coach_card_shop' => $data]);

        Redis()->commitMulti();

        return array('coach_card_shop' => $data);
    }

    /**
     * @desc 许愿卡包 增加玩家自己选择的卡牌
     * @param $playerWishId
     * @param $cardShopId
     * @param $cardShopType
     * @param $cardDetailList
     * @param $cardShop
     * @return void
     * @throws Exception
     */
    public function addWishCardShopDetail($playerWishId, $cardShopId ,$cardShopType,  &$cardDetailList  = array() , &$cardShop=array()){
        $res = [];
        $nowTime = tt_time();
        $playerWishInfo = Redis('WishCardShop')->getPlayerWishCardShopInfo($playerWishId);
        if($nowTime < $playerWishInfo['expire_time'] && $playerWishInfo['player_id'] == $this->uid && $playerWishInfo['card_shop_id'] == $cardShopId){
            $selectIds[] = $playerWishInfo['first_id'];

            //许愿的卡牌ID
            $wishCardIdArr = [];
            foreach ($selectIds as $wishDetailId){
                $wishDetail = Static_Data::getWishCardShopDetailById($wishDetailId);
                if(!empty($cardDetailList)){
                    $wishDetail['id'] = tt_create_rkey(array($wishDetail['id'], $cardShopId));
                    unset($wishDetail['activity_id'], $wishDetail['wish_type'], $wishDetail['wish_weight_type']);
                    $wishDetail['shop_id'] = $playerWishInfo['card_shop_id'];
                    array_unshift($cardDetailList, $wishDetail);
                    $wishCardIdArr[] = $wishDetail['card_id'];
                }
                if(!empty($cardShop['quality_map'])){
                    $cardInfo = Static_Data::getCoachCardInfo($wishDetail['card_id']);

                    if (!empty($cardShop['quality_map'][$cardInfo['quality']])){
                        $cardShop['quality_map'][$cardInfo['quality']]['num']++;
                        $cardShop['quality_map'][$cardInfo['quality']]['weight'] += $wishDetail['weight'];
                    }else{
                        $cardShop['quality_map'][$cardInfo['quality']]['num'] = 1;
                        $cardShop['quality_map'][$cardInfo['quality']]['weight'] = $wishDetail['weight'];
                    }

                    $cardShop['total_weight'] += $wishDetail['weight'];
                }
            }

            //许愿的卡牌和卡包中的卡牌有重复，则移除
            if (!empty($wishCardIdArr) && !empty($cardDetailList)){
                foreach ($cardDetailList as $key => $cardDetail){
                    if (strpos($cardDetail['id'],":") === false && in_array($cardDetail['card_id'], $wishCardIdArr)){
                        unset($cardDetailList[$key]);
                        $cardDetailList = array_values($cardDetailList);
                    }
                }
            }
        }
    }

    /**
     * @desc 增加看广告免费次数
     * @param $cardShopId
     * @param $num
     * @return true
     * @throws Exception
     */
    public function addAdFreeNum($cardShopId, $num){
        $cardShop = Static_Data::getCoachCardShop($cardShopId);
        if ($cardShop && $cardShop["type"] == Constant_Param::CARD_SHOP_TYPE_PROMOTION and $cardShop['sub_type']==1) {
            $this->redisCoachCardShop->incrPlayerCoachCardShopInfo($this->uid, $cardShopId, 'ad_free_num', $num, $this->playerExpireTime);
            //更新红点
            M('User_Flag')->triggerFlag($this->uid, 'coachCardShop');
        }
        return true;
    }

    /**
     * @desc 获取卡包信息(字段不存在，会返回0)
     * @param $cardShopId   int 卡包id
     * @param $playerId     int 玩家id
     * @return array
     */
    public function getFormatPlayerCardShopInfo($cardShopId, $playerId){
        $playerCardShopInfo = $this->redisCoachCardShop->getPlayerCoachCardShopInfo($playerId, $cardShopId);

        $fields = array('total_num', 'free_buy_num', 'free_day_use_date', 'free_day_use_num', 'half_buy_num',
            'half_day_use_date', 'half_day_use_num', 'bingo_num', 'debingo_num', 'normal_bingo_num',
            'free_count', 'user_max_num', 'end_time', 'limit_draw_date', 'limit_draw_num','ad_free_num');
        foreach ($fields as $field) {
            $playerCardShopInfo[$field] = !empty($playerCardShopInfo[$field]) ? $playerCardShopInfo[$field] : 0;
        }

        return $playerCardShopInfo;
    }
}

