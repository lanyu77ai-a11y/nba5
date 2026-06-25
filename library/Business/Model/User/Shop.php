<?php
//商城
class Model_User_Shop extends Model_User_Base{
    /** @var Model_Redis_Shop $redis */
    private $redis;

    /**
     * 商店购买资源列表
     */
    const SHOP_BUY_TYPE_LIST = array(
        'diamond',
        'gold',
        'challenge',
        'tower_ticket',
        'admission',
        'honor',
        'boss_gold',
        'boss_personal_gold',
        'scout',
        'society_contribute',
        'indulgence',
        'activity_boss_gold',
        'flower',
        'fantasy',
        'nation_ticket',
        'area_ticket',
        'society_ticket',
        'famous_ticket',
        'store_gold',
        'store_silver',
        'battle_ticket',
        'coach_famous_ticket',
        'card_ticket',
    );

    //private $expireSeconds = 172800;

    public function __construct(){
        parent::__construct();
        $this->redis = Redis('Shop');
    }

    /**
     * 购买商城商品
     * @param $id
     * @param int $count
     * @return mixed
     * @throws Exception
     */
    public function buyTypeShop($shopType, $id, $count = 1) {
        $this->addLock();
        $info = Static_Data::getShopById($id);
        if(empty($info['state'])){
            E(Constant_Status::SHOP_NOT_EXISTS);
        }
        $type = $info['type'];
        if($type != $shopType){
            E(Constant_Status::PARAM_ERROR);
        }
        $typeConfig = Static_Data::getShopType($type);
        if(empty($typeConfig)){
            E(Constant_Status::PARAM_ERROR);
        }
        //系统刷新的商城
        if(!empty($typeConfig['fresh_hour'])){
            $shopList = $this->redis->getTypeShopPlayerList($this->uid, $type); // 优先取玩家刷新商城
            if (empty($shopList)) {
                $shopList = $this->redis->getShopListByType($type);
            }
        }else{
            //常驻商城,不依赖系统刷新
            $shopList = Static_Data::getShopListByType($type);
        }
        return $this->buyShop($id, $count, $info, $shopList);
    }

    /**
     * 内部购买商城商品
     * @param $id
     * @param $count
     * @param $info
     * @param $shopList
     * @return mixed
     */
    private function buyShop($id, $count, $info, $shopList) {
        $nowTime = tt_time();
        $this->validateShop($info, $count);
        if (!in_array($info["id"], $shopList)) {
            E(Constant_Status::SHOP_NOT_EXISTS);
        }
        // 价格处理
        if(!empty($info["price"])){
            $price = $info["price"];
        }else{
            $price = $info["init_price"];
        }
//        if (isset($discountMap[$id])) {
//            $price = $info["price"];
//        }
//        else {
//            $price = $info["init_price"];
//        }
        $exchange = array();
        $totalCost = $price * $count;

        $itemBatchNo = 0;
        if ($info['buy_type'] == Constant_Param::AWARD_TYPE_ITEM) {
            $staticItem = Static_Data::getItemInfo($info["buy_item_id"]);
            $itemBatchNo = $staticItem['batch_no'];
        }
        tt_cost_to_exchange(array(array($info["buy_type"], $info["buy_item_id"], $totalCost, 0, $itemBatchNo)), $exchange);
        $totalBuy = $info["sell_num"] * $count;
        $dropList = $this->dealLimitDropBaseShopPlayerBuy($info, $count, $exchange); // 处理限量宝箱
        if (empty($dropList)) { // 非限量宝箱
            tt_reward_to_exchange(array(array($info["sell_type"], $info["sell_item_id"], $totalBuy)), $exchange);
        } else {
            $exchange["trace_use_items"][$info["sell_item_id"]] = $totalBuy;
        }
        // 自选处理
        $result = array();
        M('Common_Tracer')->setArgs(array(4 => $id));
        $exchangeResult = M('User_Player')->exchange($exchange);
        $result['exchange'] = $exchangeResult;
        $shopExpireSeconds = 0;
        if($info['end_time'] > 0){
            $shopExpireSeconds = $info['end_time'] - $nowTime + 86400 * 7;
        }
        if (!empty($info["limit_times"])) {
            $this->redis->incrTypeShopBuy($id, $info['type'], $count, $this->serverId);
        }
        if (!empty($info["player_limit_times"])) {
            $this->redis->incrTypeShopPlayerBuy($this->uid, $id, $count, $shopExpireSeconds);
            $this->redis->addPlayerShopNum($this->uid, $id, $count, 1,0, $this->playerExpireTime);
        }
        if (!empty($info["player_day_limit_times"])) {
            $today = date("Ymd");
            $this->redis->incrShopPlayerDayBuy($this->uid, $id, $count, $today);
            $this->redis->addPlayerShopNum($this->uid, $id, $count, 2, $today,  $nowTime + 86400);

        }
        if (!empty($info["player_week_limit_times"])) {
            $period = tt_monday_date_format();
            $this->redis->incrShopPlayerWeekBuy($this->uid, $id, $count, $period);
            $this->redis->addPlayerShopNum($this->uid, $id, $count, 3, $period,  strtotime($period) + 86400 * 9);
        }
        $this->addPlayerShopLog($info, $totalCost, $count);

        //活动
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_SHOP_TYPE_BUY_TIMES => $count,
            Constant_Param::ACTIVITY_NO_SHOP_TYPE_BUY_TIMES => $count,
        ], $this->uid, $nowTime, [
            Constant_Param::ACTIVITY_SHOP_TYPE_BUY_TIMES => $info['type'],
        ]);

        if (!empty($dropList)) {
            $result["drop_list"] = $dropList;
        }
        return $result;
    }

    /**
     * 商城购买日志记录
     * @param array $shopInfo 商城信息
     * @param int $cost 销售金额
     * @param int $shopTimes 购买次数
     * @param int $playerId 玩家id，默认为当前玩家id
     */
    public function addPlayerShopLog($shopInfo, $cost, $shopTimes, $playerId = 0) {
        $saveData = array(
            "player_id"    => empty($playerId) ? $this->uid : $playerId,
            "cost_type"    => $shopInfo["buy_type"],
            "cost_item_id" => $shopInfo["buy_item_id"],
            "cost"         => $cost,
            "shop_id"      => $shopInfo["id"],
            "shop_name"    => $shopInfo["name"],
            "type"         => $shopInfo["type"],
            "sell_type"    => $shopInfo["sell_type"],
            "sell_item_id" => $shopInfo["sell_item_id"],
            "shop_times"   => $shopTimes,
            "package_num"  => $shopInfo["sell_num"],
            "total_num"    => $shopTimes * $shopInfo["sell_num"],
            "create_time"  => tt_time(),
            "table"        => "player_shop",
        );
        Redis('Tracer')->addLog($saveData);
    }

    /**
     * 处理限量宝箱
     * @param array $info ["item_type"=>,"sell_type"=>,"sell_item_id"=>,"id"=>]
     * @param $buyCount
     * @param $exchange
     * @param $count
     * @return bool|int
     */
    public function dealLimitDropBaseShopPlayerBuy($info, $buyCount, &$exchange) {
        $result = 0;
        if ($info["item_type"] == Constant_Param::ITEM_TYPE_LIMIT_TREASURE) { // 限量宝箱
            $itemInfo = Static_Data::getItemInfo($info['sell_item_id']);
            $dropList = explode("|", $itemInfo["drop_ids"]);
            $haveDropped = $rollCountMap = array(); // 已获得稀有
            for ($i = 0; $i < $buyCount; ++$i) {
                foreach ($dropList as $drop) {
                    $dropMap = $commonWeight = $allWeight = $rareWeight = array();
                    list($dropId, $num, $bingo, $debingo) = explode(":", $drop);
                    $haveBuy = array_flip($this->redis->getLimitDropBaseShopPlayerRareBuy($this->uid, $info["id"], $dropId)); // 已经获得
                    $dropBaseList = Static_Data::getDropBases($dropId);
                    if (!isset($rollCountMap[$dropId])) {
                        $rollCountMap[$dropId] = $this->redis->getLimitDropBaseShopPlayerBuy($this->uid, $info["id"], $dropId);
                    }
                    foreach ($dropBaseList as $v) {
                        if (!empty($haveDropped[$dropId]) && !empty($haveDropped[$dropId][$v["id"]])) { // 已经roll到
                            continue;
                        } else if (isset($haveBuy[$v["id"]])) { // 已经获得
                            continue;
                        }
                        $dropMap[$v["id"]] = $v;
                        $allWeight[$v["id"]] = $v["weight"];
                        if ($v["rare_weight"] == 0) {
                            $commonWeight[$v["id"]] = $v["weight"];
                        } else {
                            $rareWeight[$v["id"]] = $v["rare_weight"];
                        }
                    }
                    if (empty($rareWeight)) { // 没有稀有，手气值置0
                        $rareWeight = $commonWeight;
                        $rollCountMap[$dropId] = 0;
                    } else { // 有稀有，则增加手气值
                        ++$rollCountMap[$dropId];
                    }
                    if (!empty($allWeight)) {
                        if ($debingo > 0 && $rollCountMap[$dropId] <= $debingo && !empty($commonWeight)) {
                            $dropBaseId = tt_random_by_weight($commonWeight, 1);
                        } else if ($bingo > 0 && $rollCountMap[$dropId] >= $bingo && !empty($rareWeight)) {
                            $dropBaseId = tt_random_by_weight($rareWeight, 1);
                        } else {
                            $dropBaseId = tt_random_by_weight($allWeight, 1);
                        }
                        $dropInfo = $dropMap[$dropBaseId];
                        $total = $dropInfo["award_num"] * $num * $info["sell_num"];
                        if ($dropInfo["rare_weight"] > 0) { // 稀有则计数
                            $this->redis->setLimitDropBaseShopPlayerRareBuy($this->uid, $info["id"], $dropId, $dropBaseId);
                            $haveDropped[$dropId][$dropBaseId] = 1;
                            $rollCountMap[$dropId] = 0; // 重置手气值
                        }
                        tt_reward_to_exchange(array(array($dropInfo["award_type"], $dropInfo["award_id"], $total)), $exchange);
                        $icon = "";
                        if ($dropInfo["award_type"] == Constant_Param::AWARD_TYPE_ITEM) {
                            $itemInfo = Static_Data::getItemInfo($dropInfo['award_id']);
                            $icon = $itemInfo["icon"];
                        }
                        $dropped = array(
                            "id" => $dropInfo["id"],
                            "title" => $dropInfo["title"],
                            "drop_num" => $total,
                            "award_type" => $dropInfo["award_type"],
                            "award_id" => $dropInfo["award_id"],
                            "is_rare" => $dropInfo["rare_weight"] > 0 ? 1 : 0,
                            "icon" => $icon
                        );
                        if (C('PUBLISH_VERSION') < 15) {
                            $dropped["lucky"] = $rollCountMap[$dropId];
                        }
                        if (is_array($result)) {
                            $result[] = $dropped;
                        } else {
                            $result = array($dropped);
                        }
                    } else {
                        E(Constant_Status::SHOP_SELL_OUT);
                    }
                }
            }
            foreach ($rollCountMap as $d => $c) {
                $this->redis->setLimitDropBaseShopPlayerBuy($this->uid, $info["id"], $d, $c);
            }
        }
        return $result;
    }

    /**
     * 验证商城购买数据
     * @param $info
     * @param $count
     * @return bool|int
     * @throws Exception
     */
    private function validateShop($info, $count) {
        $now = tt_time();
        if (empty($info["state"])) {
            E(Constant_Status::SHOP_NOT_EXISTS);
        }
        $shopTypeList = Static_Data::getShopTypeList();
         if (empty($shopTypeList) || !in_array($info["type"], $shopTypeList)) {
             E(Constant_Status::PARAM_ERROR);
        }
        if (!empty($info["show_time"]) && $info["show_time"] > $now) {
            E(Constant_Status::SHOP_NOT_EXISTS);
        }
         if (!empty($info["start_time"]) && $info["start_time"] > $now) {
            E(Constant_Status::SHOP_NOT_EXISTS);
        }
         if (!empty($info["end_time"]) && $info["end_time"] <= $now) {
            E(Constant_Status::SHOP_NOT_EXISTS);
        }
         if (!empty($info["player_limit_times"])
            && $info["player_limit_times"] < ($this->redis->getTypeShopPlayerBuy($this->uid, $info["id"]) + $count)) {
            E(Constant_Status::SHOP_OUT_OF_LIMIT);
        }
        if (!empty($info["player_day_limit_times"])
            && $info["player_day_limit_times"] < ($this->redis->getShopPlayerDayBuy($this->uid, $info["id"]) + $count)) {
            E(Constant_Status::SHOP_OUT_OF_LIMIT);
        }
        if (!empty($info["player_week_limit_times"])
            && $info["player_week_limit_times"] < ($this->redis->getShopPlayerWeekBuy($this->uid, $info["id"]) + $count)) {
            E(Constant_Status::SHOP_OUT_OF_LIMIT);
        }
         if (!empty($info["limit_times"])) {
            if ($info["limit_times"] <= $this->redis->getTypeShopBuy($info["id"], $info['type'], $this->serverId)) {
                E(Constant_Status::SHOP_SELL_OUT);
            }
            else {
                // 全局限购加锁
                $lockResult = $this->addLock(tt_create_rkey(array("PVE_MATCH_SHOP_LIMIT_BUY", $info["id"], $this->serverId)), 10);
                if (!$lockResult) {
                    E(Constant_Status::PLAYER_LOCKED);
                }
            }
        }
        if (!tt_is_int($count) || $count <= 0) {
            E(Constant_Status::PARAM_ERROR);
        }
        if (!empty($info["one_limit_times"]) && $count > $info["one_limit_times"]) {
            E(Constant_Status::SHOP_OUT_OF_LIMIT);
        }

        if (!empty($info['activity_id'])) {
            $this->checkActivity($info['activity_id']);
        }

        //玩家vip等级限制
        if(!empty($info['buy_vip'])){
            $playerInfo = Redis('Player')->getPlayerById($this->uid, array('vip'));
            if($playerInfo['vip'] < $info['buy_vip']){
                E(Constant_Status::SHOP_CONDITION_NUM_NOT_ENOUGH);
            }
        }

        //玩家等级限制
        if(!empty($info['buy_level'])){
            $playerInfo = Redis('Player')->getPlayerById($this->uid, array('level'));
            if($playerInfo['level'] < $info['buy_level']){
                E(Constant_Status::SHOP_CONDITION_NUM_NOT_ENOUGH);
            }
        }

        //玩家当前段位限制
        if(!empty($info['buy_season_level'])){
            $playerSeason = Redis('Season')->getPlayerSeasonInfo($this->uid, Model_User_Season::COMMON_TYPE, ['level']);
            if(empty($playerSeason['level'])){
                $playerSeason['level'] = 1;
            }
            if($playerSeason['level'] < $info['buy_season_level']){
                E(Constant_Status::SHOP_CONDITION_NUM_NOT_ENOUGH);
            }
        }

        if ($info["item_type"] == Constant_Param::ITEM_TYPE_CARD) { // 卡牌处理
            //检查卡库是否达上限
            M("User_Cards")->checkCardNumLimit($count);
        }

        //验证荣誉商店是否可以购买
        if (!empty($info["buy_condition"]) && $info['type'] == Constant_Param::SHOP_TYPE_HONOR){
            $info["buy_condition"] = json_decode($info["buy_condition"], true);

            if (!empty($info["buy_condition"]['card_member_id']) && !empty($info["buy_condition"]['num']) && !empty($info["buy_condition"]['honor_id'])){
                $playerHonorCardMemberInfo = Redis('Honor')->getPlayerHonorCardMemberInfo($this->uid, $info["buy_condition"]['honor_id'], $info["buy_condition"]['card_member_id']);
                //不满足
                if (empty($playerHonorCardMemberInfo['num']) || $playerHonorCardMemberInfo['num'] < $info["buy_condition"]['num']){
                    E(Constant_Status::SHOP_CONDITION_NUM_NOT_ENOUGH);
                }
            }
        }

        //验证公会战商店是否可以购买
        if (!empty($info["buy_condition"]) && $info['type'] == Constant_Param::SHOP_TYPE_SOCIETY_GVG){
            $societyGvgRank = M('User_SocietyGvg')->getSocietyRank();
            //购买条件未达成
            if(!($societyGvgRank && $societyGvgRank <= $info["buy_condition"])){
                E(Constant_Status::SHOP_CONDITION_NUM_NOT_ENOUGH);
            }
        }

        //验证全国大赛商店是否可以购买
        if (!empty($info["buy_condition"]) && $info['type'] == Constant_Param::SHOP_TYPE_NATION){
            $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, ['nation_best_rank']);
            //购买条件未达成
            if(empty($playerExtra['nation_best_rank']) || $playerExtra['nation_best_rank'] < $info["buy_condition"]){
                E(Constant_Status::SHOP_CONDITION_NUM_NOT_ENOUGH);
            }
        }

        //验证球员集结活动商店是否可以购买
        if (!empty($info["buy_condition"]) && $info['type'] == Constant_Param::SHOP_TYPE_ACTIVITY && !empty($info['activity_id'])){
            $activity = Static_Data::getActivityInfo($info['activity_id']);
            $activity['batch_no'] = date('Ymd', $activity['start_time']);
            if($activity['type'] == Constant_Param::ACTIVITY_CHEQUER){
                $playerActivityChequer = Redis('ActivityChequer')->getPlayerActivityChequer($this->uid, $info['activity_id'], array('score'));
                //集结积分不足
                if(empty($playerActivityChequer['score']) || $playerActivityChequer['score'] < $info["buy_condition"]){
                    E(Constant_Status::SHOP_CONDITION_NUM_NOT_ENOUGH);
                }
            }
            $parentActivityRow = Static_Data::getActivityInfo($activity['pid']);
            if(!empty($parentActivityRow) && $parentActivityRow['type'] == Constant_Param::ACTIVITY_TYPE_STAR_MATCH){//球星对对碰
                $cond = json_decode($info['buy_condition'], true);
                $condActivityRow = Static_Data::getActivityInfo($cond['activity_id']??0);
                $condActivityRow['batch_no'] = date('Ymd', $condActivityRow['start_time']);
                $playerActivity = Redis('ActivityResourceScore')->getPlayerActivityResScore($this->uid, $condActivityRow['id'], $condActivityRow['batch_no'], ['score']);
                if((int)$playerActivity['score'] < $cond['score']){
                    E(Constant_Status::SHOP_CONDITION_NUM_NOT_ENOUGH);
                }
            }
        }

        //合服活动商店 助力积分验证
        if (!empty($info["buy_condition"]['activity_id']) && !empty($info["buy_condition"]['score']) && $info['type'] == Constant_Param::SHOP_TYPE_ACTIVITY && !empty($info['activity_id'])){
            $activity = Static_Data::getServerActivityInfo($this->serverId, $info['activity_id']);
            if($activity['type'] == Constant_Param::ACTIVITY_TYPE_MERGE_SERVER){
                $resActivity = Static_Data::getServerActivityInfo($this->serverId, $info["buy_condition"]['activity_id']);
                $resActivity['batch_no'] = date("Ymd", $resActivity['start_time']);
                $playerActivityInfo = Redis('ActivityResourceScore')->getPlayerActivityResScore($this->uid, $info["buy_condition"]['activity_id'], $resActivity['batch_no'],array('score'));
                //助力积分不足
                if(empty($playerActivityInfo['score']) || $playerActivityInfo['score'] < $info["buy_condition"]['score']){
                    E(Constant_Status::SHOP_CONDITION_NUM_NOT_ENOUGH);
                }
            }
        }

        return $info;
    }

    /**
     * 手动刷新积分挑战赛商城
     */
    public function userFreshTypeShop($type = Constant_Param::SHOP_TYPE_PVE_MATCH) {
        $this->addLock();
        $freshConfig = Static_Data::getShopType($type);
        if(empty($freshConfig['fresh_hour'])){//不允许刷新
            E(Constant_Status::PARAM_ERROR);
        }
        if (empty($freshConfig['player_fresh_price_type']) || empty($freshConfig["player_fresh_price"])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $haveFresh = $this->redis->getTypeShopPlayerFreshCount($this->uid, $type);
        $count = count($freshConfig["player_fresh_price"]);
        $priceIndex = $haveFresh >= $count ? ($count - 1) : $haveFresh;

        // 获得手气值
        $luckyField = 'shop_lucky_'.$type;
        $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array($luckyField));
        $lucky = empty($playerExtra[$luckyField]) ? 0 : $playerExtra[$luckyField];
        //玩家手动刷新
        $weightConfig = array(
            'bingo_type'=>$freshConfig['player_bingo_type'],
            'bingo'=>$freshConfig['player_bingo'],
            'debingo'=>$freshConfig['player_debingo'],
        );
        $freshResult = $this->getFreshTypeShop($weightConfig, $lucky, $type);
        if (empty($freshResult["list"])) {
            E(Constant_Status::CONFIG_ERROR);
        }
        // 扣钱
        $exchange = array();
        $cost = $freshConfig["player_fresh_price"][$priceIndex];
        tt_cost_to_exchange(array(array($freshConfig["player_fresh_price_type"], 0, $cost)), $exchange);
        $exchangeResult = M("User_Player")->exchange($exchange);
        // 存手气 存列表 存折扣列表 增加刷新次数
        Redis('PlayerExtra')->savePlayerExtra($this->uid, array($luckyField => $lucky), $this->playerExpireTime);
        $this->redis->setTypeShopPlayerList($this->uid, $freshResult["list"], $type);
        $this->redis->setTypeShopPlayerDiscount($this->uid,$freshResult["discount"], $type);
        $this->redis->incrTypeShopPlayerFreshCount($this->uid,1, $type);

        // 记录玩家刷新的商城id用于删除
        $have = $this->redis->getTypeShopPlayerDel($type);
        $have = array_merge($have, $freshResult["list"]);
        $this->redis->setTypeShopPlayerDel($have, $type);
        // 清空玩家购买限定
        foreach ($have as $id) {
            $this->redis->hDelTypeShopPlayerBuy($this->uid, $id);
        }
        $result = array(
            'exchange'=>$exchangeResult,
        );
        return $result;
    }

    /**
     * 刷新玩法商城
     */
    public function freshTypeShop($type = Constant_Param::SHOP_TYPE_PVE_MATCH) {
        $system = Static_Data::getShopType($type);
        //不需要刷新
        if(empty($system['fresh_hour'])){
            return false;
        }
        $shopList = $this->redis->getShopListByType($type);
        $lucky = $this->redis->getTypeShopLucky($type); //手气值
        $result = $this->getFreshTypeShop($system, $lucky, $type);
        //存手气 存列表 存折扣列表
        $this->redis->setTypeShopList($result["list"], $type);
        $this->redis->setTypeShopLucky($lucky, $type);
        $this->redis->setTypeShopDiscount($result["discount"], $type);

        // 清理相关缓存
        $this->redis->delTypeShopBuy($type, $this->serverId);
        $this->redis->delTypeShopPlayerDiscount($type);
        $this->redis->delTypeShopPlayerList($type);
        $list = $this->redis->getTypeShopPlayerDel($type);
        foreach ($list as $id) {
            $this->redis->delTypeShopPlayerBuy($id);
        }
        foreach ($shopList as $id) {
            $this->redis->delTypeShopPlayerBuy($id);
        }
        $this->redis->delTypeShopPlayerDel($type);
        return true;
    }

    /**
     * 刷新商城
     * @param array $weightConfig 手气值配置 ["bingo_type"=>,"bingo"=>,"debingo":=>]
     * @param int $lucky 手气值
     * @return array
     */
    private function getFreshTypeShop($weightConfig, &$lucky, $type) {
        $result = array();
        $share = Static_Data::getShopType($type);
        if(empty($share['num']) || empty($share['fresh_hour'])){
            return $result;
        }
        $discountNum = 0;
        $num = 0;
        if(!empty($share)){
            $num = $share["num"];
            $index = tt_random_by_weight($share["discount_num_weight"], 1);
            if (isset($share["discount_num_weight"][$index])) {
                $discountNum = $index + 1;
            }
        }
        $list = Static_Data::getShopListByType($type);
        $shopList = $rare = $rareId = array();
        foreach ($list as $id) {
            $info = Static_Data::getShopById($id);
            if (empty($info["state"]) || $info['type'] != $type) {
                continue;
            }
            //普通商品
            $shopList[(int)$id] = array(
                "id" => (int)$id,
                "is_rare" => (int)$info["is_rare"],
                "weight" => (int)$info["weight"],
                "add_weight" => (int)$info["add_weight"],
                "rare_weight" => (int)$info["rare_weight"],
                "need_level" => (int)$info["need_level"],
                "sort" => (int)$info["sort"],
            );

            //稀有商品随机权重
            if (!empty($info["is_rare"]) && !empty($info["rare_weight"])) {
                $rare[$id] = $info["rare_weight"];
            }
        }
        // 达到手气值出稀有
        if ($weightConfig["bingo_type"] > 0 && ($lucky + 1) >= $weightConfig["bingo"] && !empty($rare)) {
            $rareShopId = (int) tt_random_by_weight($rare, 1);
            if ($rareShopId > 0) {
                $rareId[] = $rareShopId;
                unset($shopList[$rareShopId]);
                --$num;
                //清空手气值
                $lucky = -1;
            }
        }
        $shopModel = M("Static_Shop");
        $rollList = $shopModel->roll($weightConfig, $shopList, $num, 0, $lucky);
        $temp = $result["list"] = array_merge($rareId, $rollList);
        $result["discount"] = array();

        if ($lucky < 0) {
            $lucky = 0;
        } else {
            $lucky += 1;
        }
        $len = count($temp) - 1;
        try {
            while ($discountNum > 0 && $len > 0) {
                $i = random_int(0, $len);
                $result["discount"][] = $temp[$i];
                unset($temp[$i]);
                $temp = array_values($temp);
                --$len;
                --$discountNum;
            }
        } catch (Exception $e) {
            $result["discount"] = array();
        }
        return $result;
    }

    /**
     * @desc 按类型获得商城商品列表
     * @param int $type
     * @return array
     * @throws Exception
     */
    public function getTypeShopInfoList($type = Constant_Param::SHOP_TYPE_PVE_MATCH) {
        $typeConfig = Static_Data::getShopType($type);
        if(empty($typeConfig)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $list = $discountMap = $aheadShowShop = array();
        $now = tt_time();
        //系统刷新的商城
        if(!empty($typeConfig['fresh_hour'])){
            $shopList = $this->redis->getTypeShopPlayerList($this->uid, $type); // 优先取玩家刷新商城
            if (empty($shopList)) {
                $shopList = $this->redis->getShopListByType($type);
            }
        }else{
            //常驻商城,不依赖系统刷新
            $shopList = Static_Data::getShopListByType($type);
        }
        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('level', 'vip'));
        $playerInfo['vip'] = (int)$playerInfo['vip'];
        // 玩家资源
        $playerResource = M("User_Resource")->getAllResource(self::SHOP_BUY_TYPE_LIST);
        $playerBagNums = [];
        foreach ($shopList as $shopId) {
            $info = Static_Data::getShopById($shopId);
            if(empty($info['state'])){
                continue;
            }
            if($info['type'] != $type){
                continue;
            }
            if(!empty($info['show_vip']) && $playerInfo['vip'] < $info['show_vip']){
                continue;
            }
            //未到显示时间
            if(!empty($info['show_time']) && $now < $info['show_time']){
                if(empty($aheadShowShop['show_time']) || $info['show_time'] < $aheadShowShop['show_time']){
                    $aheadShowShop = array('show_time'=>$info['show_time'],);
                }
                continue;
            }

            //已结束
            if(!empty($info["end_time"]) &&  $now > $info["end_time"]){
                continue;
            }

            $isShow = 0;
            if(empty($info["start_time"])){
                $isShow = 1;
            }else{
                if($now >= $info["start_time"] || (!empty($info['show_time']) && $now >= $info['show_time'])){
                    $isShow = 1;
                }
            }

            if(!$isShow){
                continue;
            }

            $data = $this->_buildTypeShopInfo($info, $now);
            $data["can_buy_count"] = 0;
            $priceTemp = array();
            if($info['buy_type'] == Constant_Param::AWARD_TYPE_ITEM) {
                if (!isset($playerBagNums[$data['buy_item_id']])) {
                    $staticItem = Static_Data::getItemInfo($data['buy_item_id']);
                    $hasNum = M('User_PlayerBag')->getItemNum($data['buy_item_id']);
                    $playerBagNums[$data['buy_item_id']] = $hasNum;
                    $result['buy_item_list'][$data['buy_item_id']] = tt_get_item_info($staticItem);
                    $result['buy_item_list'][$data['buy_item_id']]['has_num'] = $hasNum;
                }
                $priceTemp[] = (int)($playerBagNums[$data['buy_item_id']] / $data["price"]);
            } else {
                $resourceFile = Constant_HashMap::$resourceDes[$data['buy_type']];
                if(isset(self::SHOP_BUY_TYPE_LIST[$resourceFile])) {
                    E(Constant_Status::CONFIG_ERROR);
                }
                $priceTemp[] = (int)($playerResource[$resourceFile] / $data["price"]);
            }
            if (!empty($data["can_buy"])) {
                if ($data["limit_times"] > 0) {
                    $priceTemp[] = (int)$data["server_limit_left_times"];
                }
                if ($data["one_limit_times"] > 0) {
                    $priceTemp[] = (int)$data["one_limit_times"];
                }
                if ($data["player_limit_times"] > 0) {
                    $priceTemp[] = (int)$data["player_limit_left_times"];
                }
                if ($data["player_day_limit_times"] > 0) {
                    $priceTemp[] = (int)$data["player_day_limit_left_times"];
                }
                if ($data["player_week_limit_times"] > 0) {
                    $priceTemp[] = (int)$data["player_week_limit_left_times"];
                }
                $data["can_buy_count"] = min($priceTemp);
            }
            $list[] = $data;
        }
        //按sort字段正序(by 刘宦卿)
        if($list){
            $list = tt_array_sort($list , 'sort' ,'SORT_ASC');
        }
        $hour = (int)date("H", $now);

        $result["refresh_fresh"] = $typeConfig["refresh_player_fresh"]??0;
        $result["shop_fresh"] = $typeConfig["fresh_hour"][0]??0;

        $result["info"]["shop_fresh"] = $typeConfig["fresh_hour"]??[];
        $result["info"]["player_fresh"] = $typeConfig["refresh_player_fresh"]??0;
        $result["info"]["player_fresh_price"] = $typeConfig["player_fresh_price"]??[];

        foreach ($typeConfig["fresh_hour"] as $v) {
            if ($hour < $v) {
                $result["shop_fresh"] = $v;
                break;
            }
        }
        $result["fresh_count"] = count($typeConfig["player_fresh_price"]??[]);
        $haveFresh = $this->redis->getTypeShopPlayerFreshCount($this->uid, $type);
        $priceIndex = $haveFresh >= $result["fresh_count"] ? ($result["fresh_count"] - 1) : $haveFresh;
        $result["fresh_price"] = $typeConfig["player_fresh_price"][$priceIndex]??0; // !!配置索引从0开始
        $result["fresh_price_type"] = $typeConfig["player_fresh_price_type"]??0;//刷新消耗资源类型
        $result["player_fresh_count"] = $haveFresh;

        $luckyField = 'pve_match_shop_lucky';
        $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array($luckyField));
        $lucky = empty($playerExtra[$luckyField]) ? 0 : $playerExtra[$luckyField];
        $result["lucky_count"] = $typeConfig["player_bingo"]??0 - $lucky;
        if ($result["lucky_count"] < 0) {
            $result["lucky_count"] = 0;
        }
        // 商品列表
        $result["list"] = $list;
        $result['player'] = $playerInfo;

        $playerSeason = Redis('Season')->getPlayerSeasonInfo($this->uid, Model_User_Season::COMMON_TYPE, ['level']);
        if(empty($playerSeason['level'])){
            $playerSeason['level'] = 1;
        }
        $result['player']['season_level'] = $playerSeason['level'];
        //去除红点
        //M("User_Shop")->selPlayerShopRed(Model_User_Shop::PEAK_RED);
        if($type == Constant_Param::SHOP_TYPE_STADIUM){//球馆商店
            //触发结算
            M('User_Stadium')->countShopRevenue();
        }
        //即将展示出来的商品时间
        $result['ahead_show_shop'] = $aheadShowShop;
        return $result;
    }

    /**
     * 构建积分赛商城数据
     * @param $info
     * @param $now
     * @return array
     */
    public function _buildTypeShopInfo($info, $now) {
        $result = array(
            'id'                      => (int)$info["id"],
            "name"                    => $info["name"],
            'type'                    => $info['type'],
            'sell_type'               => (int)$info['sell_type'],
            'buy_type'                => (int)$info['buy_type'],
            'buy_item_id'                => (int)$info['buy_item_id'],
            'sell_num'                => (int)$info['sell_num'],
            'init_price'              => (int)$info['init_price'],
            'price'                   => (int)$info['price'],
            'start_time'              => $info['start_time'],
            'end_time'                => $info['end_time'],
            'limit_times'             => (int)$info['limit_times'],
            'one_limit_times'         => (int)$info['one_limit_times'],
            'server_limit_left_times' => $info['limit_times'] > 0 ? $info['limit_times'] - $this->redis->getTypeShopBuy($info["id"], $info['type'], $this->serverId) : 0,
            'player_limit_times'      => (int)$info['player_limit_times'],
            'player_limit_left_times' => $info['player_limit_times'] > 0 ? $info['player_limit_times'] - $this->redis->getTypeShopPlayerBuy($this->uid, $info["id"]) : 0,
            'item_type'               => empty($info['item_type']) ? 0 : $info['item_type'],
            'is_rare'                 => (int)$info["is_rare"],
            'buy_condition'           => !empty($info['buy_condition']) ? json_decode($info["buy_condition"], true) : [],
            //玩家单日限购
            'player_day_limit_times'  => (int)$info['player_day_limit_times'],
            'player_day_limit_left_times' => $info['player_day_limit_times'] > 0 ? $info['player_day_limit_times'] - $this->redis->getShopPlayerDayBuy($this->uid, $info["id"]) : 0,

            //玩家单周限购
            'player_week_limit_times'  => (int)$info['player_week_limit_times'],
            'player_week_limit_left_times' => $info['player_week_limit_times'] > 0 ? $info['player_week_limit_times'] - $this->redis->getShopPlayerWeekBuy($this->uid, $info["id"]) : 0,
            'buy_vip'  => (int)$info['buy_vip'],
            'buy_level'  => (int)$info['buy_level'],
            'buy_season_level'  => (int)$info['buy_season_level'],
            'sort'=>                  (int)$info['sort'],
        );

        if ($result["server_limit_left_times"] < 0) {
            $result["server_limit_left_times"] = 0;
        }
        if ($result["player_limit_left_times"] < 0) {
            $result["player_limit_left_times"] = 0;
        }
        $result["can_buy"] = 0;
        if ((empty($result["limit_times"]) || $result["server_limit_left_times"] > 0)
            && (empty($result["player_limit_times"]) || $result["player_limit_left_times"] > 0)
            && (empty($result["player_day_limit_times"]) || $result["player_day_limit_left_times"] > 0)
            && (empty($result["player_week_limit_times"]) || $result["player_week_limit_left_times"] > 0)
            && ($info['start_time'] == 0 || $info['start_time'] <= $now)
            && ($info['end_time'] == 0 || $info['end_time'] > $now)) {
            $result["can_buy"] = 1;
        }

        //验证荣誉商店是否可以购买
        if (!empty($result["can_buy"]) && !empty($result["buy_condition"]) && $result['type'] == Constant_Param::SHOP_TYPE_HONOR){
            if (!empty($result["buy_condition"]['card_member_id']) && !empty($result["buy_condition"]['num']) && !empty($result["buy_condition"]['honor_id'])){
                $playerHonorCardMemberInfo = Redis('Honor')->getPlayerHonorCardMemberInfo($this->uid, $result["buy_condition"]['honor_id'], $result["buy_condition"]['card_member_id']);
                //不满足
                if (empty($playerHonorCardMemberInfo['num']) || $playerHonorCardMemberInfo['num'] < $result["buy_condition"]['num']){
                    $result["can_buy"] = 0;
                }
            }
        }

        //验证公会战商店是否可以购买
        if (!empty($result["can_buy"]) && !empty($result["buy_condition"]) && $result['type'] == Constant_Param::SHOP_TYPE_SOCIETY_GVG){
            $societyGvgRank = M('User_SocietyGvg')->getSocietyRank();
            //购买条件未达成
            if(!($societyGvgRank && $societyGvgRank <= $result["buy_condition"])){
                $result["can_buy"] = 0;
            }
        }

        //验证全国大赛商店是否可以购买
        if (!empty($result["can_buy"]) && !empty($result["buy_condition"]) && $result['type'] == Constant_Param::SHOP_TYPE_NATION){
            $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, ['nation_best_rank']);
            //购买条件未达成
            if(empty($playerExtra['nation_best_rank']) || $playerExtra['nation_best_rank'] < $result["buy_condition"]){
                $result["can_buy"] = 0;
            }
        }

        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('level','vip'));
        if (!empty($result["can_buy"]) && !empty($result["buy_vip"]) && $playerInfo['vip'] < $result["buy_vip"]){
            $result["can_buy"] = 0;
        }
        if (!empty($result["can_buy"]) && !empty($result["buy_level"]) && $playerInfo['level'] < $result["buy_level"]){
            $result["can_buy"] = 0;
        }
        $playerSeason = Redis('Season')->getPlayerSeasonInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON, array('level'));
        if (!empty($result["can_buy"]) && !empty($result["buy_season_level"]) && $playerSeason['level'] < $result["buy_season_level"]){
            $result["can_buy"] = 0;
        }

        //验证球员集结活动商店是否可以购买
        if (!empty($result["can_buy"]) && !empty($result["buy_condition"]) && $result['type'] == Constant_Param::SHOP_TYPE_ACTIVITY && !empty($info['activity_id'])){
            $activity = Static_Data::getActivityInfo($info['activity_id']);
            $activity['batch_no'] = date('Ymd', $activity['start_time']);
            if($activity['type'] == Constant_Param::ACTIVITY_CHEQUER){
                $playerActivityChequer = Redis('ActivityChequer')->getPlayerActivityChequer($this->uid, $info['activity_id'], array('score'));
                //集结积分不足
                if(empty($playerActivityChequer['score']) || $playerActivityChequer['score'] < $result["buy_condition"]){
                    $result["can_buy"] = 0;
                }
            }
            $parentActivityRow = Static_Data::getActivityInfo($activity['pid']);
            if(!empty($parentActivityRow) && $parentActivityRow['type'] == Constant_Param::ACTIVITY_TYPE_STAR_MATCH){//球星对对碰
                $condActivityRow = Static_Data::getActivityInfo($result["buy_condition"]['activity_id']??0);
                if(!empty($condActivityRow)){
                    $condActivityRow['batch_no'] = date('Ymd', $condActivityRow['start_time']);
                    $playerActivity = Redis('ActivityResourceScore')->getPlayerActivityResScore($this->uid, $condActivityRow['id'], $condActivityRow['batch_no'], ['score']);
                    if((int)$playerActivity['score'] < $result['buy_condition']['score']){
                        $result["can_buy"] = 0;
                    }
                }
            }
        }

        //验证合服活动助力商店是否可以购买
        if (!empty($result["can_buy"]) && !empty($result["buy_condition"]) && $result['type'] == Constant_Param::SHOP_TYPE_ACTIVITY && !empty($info['activity_id'])){
            $activity = Static_Data::getServerActivityInfo($this->serverId, $info['activity_id']);
            if($activity['type'] == Constant_Param::ACTIVITY_TYPE_MERGE_SERVER){
                if(!empty($result["buy_condition"]['activity_id']) && !empty($result["buy_condition"]['score'])){
                    $resActivity = Static_Data::getServerActivityInfo($this->serverId, $result["buy_condition"]['activity_id']);
                    $resActivity['batch_no'] = date("Ymd", $resActivity['start_time']);
                    $playerActivityInfo = Redis('ActivityResourceScore')->getPlayerActivityResScore($this->uid, $result["buy_condition"]['activity_id'], $resActivity['batch_no'], array('score'));
                    //助力积分不足
                    if(empty($playerActivityInfo['score']) || $playerActivityInfo['score'] < $result["buy_condition"]['score']){
                        $result["can_buy"] = 0;
                    }
                }
            }
        }

        //道具信息
        $shopAwards = tt_get_view_rewards(array(array($info['sell_type'], $info['sell_item_id'], $info['sell_num'])));
        $result['reward_info'] = current($shopAwards);
        $this->_dealShowLimit($result);
        return $result;
    }

    /**
     * 处理展示的限购数量
     * @param $info
     */
    private function _dealShowLimit(&$info) {
        if (!empty($info['limit_times'])) {
            if (!empty($info['player_limit_times'])) {
                if ($info['server_limit_left_times'] > $info['player_limit_left_times']) {
                    $info["show_limit"] = $info['player_limit_times'];
                    $info["show_remain"] = $info['player_limit_left_times'];
                }
                else {
                    $info["show_limit"] = $info['limit_times'];
                    $info["show_remain"] = $info['server_limit_left_times'];
                }
            }else if(!empty($info['player_day_limit_times'])){
                if ($info['server_limit_left_times'] > $info['player_day_limit_left_times']) {
                    $info["show_limit"] = $info['player_day_limit_times'];
                    $info["show_remain"] = $info['player_day_limit_left_times'];
                }
                else {
                    $info["show_limit"] = $info['limit_times'];
                    $info["show_remain"] = $info['server_limit_left_times'];
                }
            }else if(!empty($info['player_week_limit_times'])){
                if ($info['server_limit_left_times'] > $info['player_week_limit_left_times']) {
                    $info["show_limit"] = $info['player_week_limit_times'];
                    $info["show_remain"] = $info['player_week_limit_left_times'];
                }
                else {
                    $info["show_limit"] = $info['limit_times'];
                    $info["show_remain"] = $info['server_limit_left_times'];
                }
            }
            else {
                $info["show_limit"] = $info['limit_times'];
                $info["show_remain"] = $info['server_limit_left_times'];
            }
        } else if (!empty($info['player_limit_times'])) {
            $info["show_limit"] = $info['player_limit_times'];
            $info["show_remain"] = $info['player_limit_left_times'];
        }else if (!empty($info['player_day_limit_times'])) {
            $info["show_limit"] = $info['player_day_limit_times'];
            $info["show_remain"] = $info['player_day_limit_left_times'];
        }else if (!empty($info['player_week_limit_times'])) {
            $info["show_limit"] = $info['player_week_limit_times'];
            $info["show_remain"] = $info['player_week_limit_left_times'];
        }
    }

    // 活动商城--------------------------------------------------------------------------------------------------------------

    /**
     * 活动商城首页
     * @param $activityId
     * @return mixed
     * @throws Exception
     */
    public function getActivityShopList($activityId) {
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        $now = tt_time();
        if (empty($activityInfo["state"]) || $now >= $activityInfo['end_time'] || $now < $activityInfo["start_time"]) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }

        $result['activity_info'] = $activityInfo;
        $result['buy_item_list'] = $result['list'] = [];
        $idList = Static_Data::getActivityShopList(Constant_Param::SHOP_TYPE_ACTIVITY, $activityInfo["id"]);
        // 玩家资源
        $playerResource = M("User_Resource")->getAllResource(self::SHOP_BUY_TYPE_LIST);
        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('level', 'vip'));
        $playerInfo['vip'] = (int)$playerInfo['vip'];
        $playerBagNums = $aheadShowShop = [];
        if (!empty($idList)) {
            foreach ($idList as $id) {
                $shopInfo = Static_Data::getShopById($id);
                if(empty($shopInfo["state"])){
                    continue;
                }
                if(!empty($shopInfo['show_vip']) && $playerInfo['vip'] < $shopInfo['show_vip']){
                    continue;
                }
                //未到显示时间
                if(!empty($shopInfo['show_time']) && $now < $shopInfo['show_time']){
                    if(empty($aheadShowShop['show_time']) || $shopInfo['show_time'] < $aheadShowShop['show_time']){
                        $aheadShowShop = array('show_time'=>$shopInfo['show_time'],);
                    }
                    continue;
                }

                //已结束
                if(!empty($shopInfo["end_time"]) && $now > $shopInfo["end_time"]){
                    continue;
                }


                $isShow = 0;
                if(empty($shopInfo["start_time"])){
                    $isShow = 1;
                }else{
                    if($now >= $shopInfo["start_time"] || (!empty($shopInfo['show_time']) && $now >= $shopInfo['show_time'])){
                        $isShow = 1;
                    }
                }

                if(!$isShow){
                    continue;
                }

                $data = $this->_buildTypeShopInfo($shopInfo, $now);

                $priceTemp = array();
                //活动商城的商品都是用道具购买
                if($shopInfo['buy_type'] == Constant_Param::AWARD_TYPE_ITEM) {
                    if (!isset($playerBagNums[$data['buy_item_id']])) {
                        $staticItem = Static_Data::getItemInfo($data['buy_item_id']);
                        $hasNum = M('User_PlayerBag')->getItemNum($data['buy_item_id']);
                        $playerBagNums[$data['buy_item_id']] = $hasNum;
                        $result['buy_item_list'][$data['buy_item_id']] = tt_get_item_info($staticItem);
                        $result['buy_item_list'][$data['buy_item_id']]['has_num'] = $hasNum;
                    }
                    $priceTemp[] = (int)($playerBagNums[$data['buy_item_id']] / $data["price"]);
                } else {
                    $resourceFile = Constant_HashMap::$resourceDes[$data['buy_type']];
                    if(isset(self::SHOP_BUY_TYPE_LIST[$resourceFile])) {
                        E(Constant_Status::CONFIG_ERROR);
                    }
                    $priceTemp[] = (int)($playerResource[$resourceFile] / $data["price"]);
                }
                if ($data["limit_times"] > 0) {
                    $priceTemp[] = (int)$data["server_limit_left_times"];
                }
                if ($data["one_limit_times"] > 0) {
                    $priceTemp[] = (int)$data["one_limit_times"];
                }
                if ($data["player_limit_times"] > 0) {
                    $priceTemp[] = (int)$data["player_limit_left_times"];
                }
                if ($data["player_day_limit_times"] > 0) {
                    $priceTemp[] = (int)$data["player_day_limit_left_times"];
                }
                if ($data["player_week_limit_times"] > 0) {
                    $priceTemp[] = (int)$data["player_week_limit_left_times"];
                }
                $data["can_buy_count"] = min($priceTemp);
                $result["list"][] = $data;
            }
        }

        //查看红点
        $playerFlagActivityInfo = Redis('Flag')->getPlayerActivity($this->uid, $activityId, ['view_time']);
        if (empty($playerFlagActivityInfo['view_time'])) {
            //更新玩家活动红点
            M('User_Flag')->updatePlayerFlagActivity($this->uid, $activityId, ['view_time' => $now], $this->playerExpireTime);
            M('User_Flag')->triggerFlag($this->uid, 'activityFlag');
        }
        $result['ahead_show_shop'] = $aheadShowShop;
        $result['player'] = $playerInfo;
        $playerSeason = Redis('Season')->getPlayerSeasonInfo($this->uid, Model_User_Season::COMMON_TYPE, ['level']);
        if(empty($playerSeason['level'])){
            $playerSeason['level'] = 1;
        }
        $result['player']['season_level'] = $playerSeason['level'];
        return $result;
    }

    /**
     * 购买活动商城商品
     * @param $activityId
     * @param $shopId
     * @param $count
     * @return array|int
     * @throws Exception
     */
    public function buyActivityShop($activityId, $shopId, $count = 1) {
        $this->addLock();
        $this->checkActivity($activityId);

        $shopInfo = Static_Data::getShopById($shopId);
        if(empty($shopInfo['state'])){
            E(Constant_Status::SHOP_NOT_EXISTS);
        }

        $idList = Static_Data::getActivityShopList(Constant_Param::SHOP_TYPE_ACTIVITY, $activityId);
        return $this->buyShop($shopId, $count, $shopInfo, $idList);
    }

    /**
     * 检测活动
     * @param $activityId
     * @throws Exception
     */
    private function checkActivity($activityId) {
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        $now = tt_time();
        if (empty($activityInfo["state"]) || $activityInfo["end_time"] <= $now || $activityInfo["start_time"] > $now) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
    }

    /**
     * @desc 名宿殿堂信息
     * @return array
     * @throws Exception
     */
    public function getSuperInfo() {
        $id = $this->redis->getCurrentSuper();
        if (empty($id)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        //开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_FAMOUS_SUPPER)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $time = $this->redis->getCurrentSuperTime();
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SUPPER_SUPER_FAMOUS, true);

        $info = Static_Data::getLotteryInfo($id);
        if (empty($info)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取玩家名人堂抽包信息
        $playerSupperFamousInfo = $this->redis->getPlayerSupperFamousInfo($this->uid);
        $playerBingo = !empty($playerSupperFamousInfo['bingo']) ? $playerSupperFamousInfo['bingo'] : 0;

        $result["end_time"] = $time + ($config["fresh"] * 86400) - 1;
        $result["cost_type"] = $info["cost_type"];
        $result["cost"] = $info["cost"];
        $result["animation"] = $info["animation"];
        $result["card_id"] = $info["refer"];
        $result["bingo"] = $info["bingo"];
        $result["player_remain_bingo"] = ($result["bingo"] - $playerBingo) > 1 ? $result["bingo"] - $playerBingo : 1;

        return $result;
    }

    /**
     * @desc 初始化名宿商城
     * @return bool
     * @throws Exception
     */
    public function initCurrentSuper() {
        $result = false;
        $id = $this->redis->getCurrentSuper();
        if (empty($id)) {
            $list = Static_Data::getLotteryList(1); // 获得名宿殿堂配置列表
            if (!empty($list[0])) {
                $id = $list[0];
                $this->redis->setCurrentSuper($id);
                $this->redis->setCurrentSuperTime(tt_str_to_time(tt_build_date("Y-m-d")));
                $result = true;
            }
        }
        return $result;
    }

    /**
     * @desc 脚本更新名宿殿堂池
     * @return void
     * @throws Exception
     */
    public function cronFreshSuperLottery(){
        $system = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SUPPER_SUPER_FAMOUS, true); // 名宿殿堂
        if ($this->freshSuperLottery($system["fresh"])) {
            Redis()->commitMulti();
        }
    }

    // 更新名宿殿堂池
    public function freshSuperLottery($day) {
        $result = false;
        $id = $this->redis->getCurrentSuper();
        $lastTime = $this->redis->getCurrentSuperTime();
        $now = tt_str_to_time(tt_build_date("Y-m-d"));
        $newId = -1;
        $list = Static_Data::getLotteryList(1); // 获得名宿殿堂配置id列表
        if (!empty($list)) {
            if (empty($id)) {
                $newId = $list[0];
                $result = true;
            } else if (($now - $lastTime) >= ($day * 86400)) {
                $info = Static_Data::getLotteryInfo($id);
                foreach ($list as $v) {
                    $temp = Static_Data::getLotteryInfo($v);
                    if ($temp["period"] > $info["period"]) {
                        $newId = $temp["id"];
                        break;
                    }
                }
                if ($newId < 0) { // 新的一轮
                    $newId = $list[0];
                }
                $result = true;
            }
            if ($result) {
                $this->redis->setCurrentSuper($newId);
                $this->redis->setCurrentSuperTime($now);
            }
        }
        return $result;
    }

    /**
     * 名宿殿堂奖励
     * @return array|int
     * @throws Exception
     */
    public function getSuperRewardList() {
        //开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_FAMOUS_SUPPER)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $id = $this->redis->getCurrentSuper();
        if (empty($id)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $info = Static_Data::getLotteryInfo($id);
        $detailList = Static_Data::getLotteryDetailList($id);
        if (empty($info) || empty($detailList)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $awardList =array();
        foreach ($detailList as $k => $v) {
            $rewardList = array();
            if (!empty($v['reward_detail_id'])){
                //获取奖励奖品
                $rewardDetailInfo = Static_Data::getRewardDetailInfo($v['reward_detail_id']);
                if (!empty($rewardDetailInfo)){
                    $rewardList = tt_get_view_rewards($rewardDetailInfo['awards']);
                }
            }
            $awardList[$k] = array(
                'is_rare'     => (int)($v["type"] == 2),
                'reward_info' => $rewardList,
            );
        }
        return $awardList;
    }

    /**
     * @desc 名宿殿堂抽奖
     * @param int $count
     * @return array
     * @throws Exception
     */
    public function guessLottery($count = 1) {
        $this->addLock();
        //开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_FAMOUS_SUPPER)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $id = $this->redis->getCurrentSuper();
        if (empty($id)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $info = Static_Data::getLotteryInfo($id);
        $detailList = Static_Data::getLotteryDetailList($id);
        if (empty($info) || empty($detailList)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        // roll
        $detailMap = $rare = $dbingo = $all = array();
        foreach ($detailList as $v) {
            if ($v["type"] == 2 && !empty($v["rare_weight"])) {
                $rare[$v["id"]] = $v["rare_weight"];
            }
            if ($v["type"] == 1 && !empty($v["weight"])) {
                $dbingo[$v["id"]] = $v["weight"];
            }
            if (!empty($v["weight"])) {
                $all[$v["id"]] = $v["weight"];
            }
            $detailMap[$v["id"]] = $v;
        }
        unset($detailList);
        if (empty($all) || empty($rare)) {
            E(Constant_Status::CONFIG_ERROR);
        }
        if ($count != 1 && $count != 10) {
            E(Constant_Status::PARAM_ERROR);
        }
        $totalCost = $info["cost"] * $count;

        $isRare = array();
        $remainBingo = 0;

        //获取玩家名人堂抽包信息
        $playerSupperFamousInfo = $this->redis->getPlayerSupperFamousInfo($this->uid);

        $playerBingo = !empty($playerSupperFamousInfo['bingo']) ? $playerSupperFamousInfo['bingo'] : 0;
        $playerDebingo = !empty($playerSupperFamousInfo['debingo']) ? $playerSupperFamousInfo['debingo'] : 0;

        $guessIds = array();

        $exchange = array();
        for ($i = 0; $i < $count; ++$i) {
            if ($info["bingo_type"] == 0) { // 无手气
                $rollId = tt_random_by_weight($all, 1);
            } else if ($info["bingo_type"] == 1) { // 重置
                ++$playerBingo;
                if ($playerBingo >= $info["bingo"]) {
                    $rollId = tt_random_by_weight($rare, 1);
                    $playerDebingo = $info["debingo"];
                    $playerBingo = 0;
                    $isRare[] = $i;
                } else if ($playerDebingo > 0) {
                    $rollId = tt_random_by_weight($dbingo, 1);
                    --$playerDebingo;
                } else {
                    $rollId = tt_random_by_weight($all, 1);
                    if ($detailMap[$rollId]["type"] == 2) { // 运气抽中稀有，重置手气值
                        $playerBingo = 0;
                        $playerDebingo = $info["debingo"];
                        $isRare[] = $i;
                    }
                }
            } else { // 不重置
                E(Constant_Status::FUNCTION_CLOSED);
            }

            $guessIds[] = $rollId;

            if (!empty($detailMap[$rollId]['reward_detail_id'])){
                //获取奖励奖品
                $rewardDetailInfo = Static_Data::getRewardDetailInfo($detailMap[$rollId]['reward_detail_id']);
                if (!empty($rewardDetailInfo)){
                    tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
                }
            }
        }
        if ($info["bingo_type"] > 0) {
            //计数玩家名人堂抽包信息
            $this->redis->setPlayerSupperFamousInfo($this->uid, ['bingo' => $playerBingo, 'debingo' => $playerDebingo], $this->playerExpireTime);
            $remainBingo = $info["bingo"] - $playerBingo;
        }

        $costTypeField = Constant_HashMap::$resourceDes[$info['cost_type']];
        $playerResource = Redis('Resource')->getById($this->uid, array($costTypeField));
        $hasTicket = (int)$playerResource[$costTypeField];

        $diamondRatio = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DIAMOND_RATIO, true);
        // 扣资源
        if($hasTicket < $totalCost && !empty($diamondRatio[$info['cost_type']])){
            //不足，使用钻石抵扣
            M("User_Resource")->diamondDeduction($info['cost_type'] , $totalCost, $exchange);
        }else{
            tt_cost_to_exchange(array(array($info["cost_type"], 0, $totalCost)), $exchange);
        }
        M('Common_Tracer')->setArgs(array(4 => $id));
        $exchangeRes = M('User_Player')->exchange($exchange);
        // 日志
        $this->addPlayerLotteryLog($this->uid, $info, $guessIds, $count, $totalCost, $remainBingo);

        $result = array(
            'exchange'            => $exchangeRes,
            'player_remain_bingo' => $remainBingo
        );

        return $result;
    }

    /**
     * @desc 购买名宿券
     * @param $num
     * @return array
     * @throws Exception
     */
    public function buySuperFamousTicket($num) {
        $this->addLock();
        //开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_FAMOUS_SUPPER)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        if (empty($num) || !tt_is_int($num)) {
            E (Constant_Status::PARAM_ERROR);
        }

        $diamondExchange = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DIAMOND_RATIO, true);
        if(empty($diamondExchange[Constant_Param::RESOURCE_TYPE_SUPER_FAMOUS_TICKET])){
            E(Constant_Status::CONFIG_ERROR);
        }

        $playerCostNum = intval($num * $diamondExchange[Constant_Param::RESOURCE_TYPE_SUPER_FAMOUS_TICKET]);
        if(!tt_is_int($playerCostNum)){
            E(Constant_Status::PARAM_ERROR);
        }
        $exchange = array();
        tt_cost_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_DIAMOND , 0 , $playerCostNum)), $exchange);
        tt_reward_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_SUPER_FAMOUS_TICKET , 0 , $num)), $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        $result = array(
            'num'          => $num,
            'cost_diamond' => $playerCostNum,
            'exchange'     => $exchangeResult,
        );
        return $result;
    }

    /**
     * @desc 名人堂商城抽包日志记录
     * @param $playerId
     * @param $info
     * @param $guessIds
     * @param $count
     * @param $totalCost
     * @param $remainBingo
     * @return void
     */
    public function addPlayerLotteryLog($playerId, $info, $guessIds, $count, $totalCost, $remainBingo) {
        $saveData = array(
            "player_id"          => empty($playerId) ? $this->uid : $playerId,
            "type"               => $info["type"],
            "cost_type"          => $info["cost_type"],
            "cost"               => $totalCost,
            "lottery_id"         => $info["id"],
            "bingo"              => $info["bingo"],
            "lucky_count"        => $remainBingo,
            "lottery_detail_ids" => json_encode($guessIds),
            "count"              => $count,
            "create_time"        => tt_time(),
            "table"              => "player_lottery",
        );
        Redis('Tracer')->addLog($saveData);
    }

    /**
     * @desc 教练名宿殿堂信息
     * @return array
     * @throws Exception
     */
    public function getCoachSuperInfo() {
        $id = $this->redis->getCoachCurrentSuper();
        if (empty($id)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        //开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_FAMOUS_SUPPER)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $time = $this->redis->getCoachCurrentSuperTime();
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_COACH_SUPPER_SUPER_FAMOUS, true);

        $info = Static_Data::getCoachLotteryInfo($id);
        if (empty($info)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取玩家名人堂抽包信息
        $playerSupperFamousInfo = $this->redis->getPlayerCoachSupperFamousInfo($this->uid);
        $playerBingo = !empty($playerSupperFamousInfo['bingo']) ? $playerSupperFamousInfo['bingo'] : 0;

        $result["end_time"] = $time + ($config["fresh"] * 86400) - 1;
        $result["cost_type"] = $info["cost_type"];
        $result["cost"] = $info["cost"];
        $result["animation"] = $info["animation"];
        $result["card_id"] = $info["refer"];
        $result["bingo"] = $info["bingo"];
        $result["player_remain_bingo"] = ($result["bingo"] - $playerBingo) > 1 ? $result["bingo"] - $playerBingo : 1;

        return $result;
    }

    /**
     * @desc 获得教练名宿殿堂奖励
     * @return array|int
     * @throws Exception
     */
    public function getCoachSuperRewardList() {
        //开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_FAMOUS_SUPPER)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $id = $this->redis->getCoachCurrentSuper();
        if (empty($id)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $info = Static_Data::getCoachLotteryInfo($id);
        $detailList = Static_Data::getCoachLotteryDetailList($id);
        if (empty($info) || empty($detailList)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $awardList =array();
        foreach ($detailList as $k => $v) {
            $rewardList = array();
            if (!empty($v['reward_detail_id'])){
                //获取奖励奖品
                $rewardDetailInfo = Static_Data::getRewardDetailInfo($v['reward_detail_id']);
                if (!empty($rewardDetailInfo)){
                    $rewardList = tt_get_view_rewards($rewardDetailInfo['awards']);
                }
            }
            $awardList[$k] = array(
                'is_rare'     => (int)($v["type"] == 2),
                'reward_info' => $rewardList,
            );
        }
        return $awardList;
    }

    /**
     * @desc 教练名宿殿堂抽奖
     * @param int $count
     * @return array
     * @throws Exception
     */
    public function guessCoachLottery($count = 1) {
        $this->addLock();
        //开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_FAMOUS_SUPPER)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $id = $this->redis->getCoachCurrentSuper();
        if (empty($id)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $info = Static_Data::getCoachLotteryInfo($id);
        $detailList = Static_Data::getCoachLotteryDetailList($id);
        if (empty($info) || empty($detailList)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        // roll
        $detailMap = $rare = $dbingo = $all = array();
        foreach ($detailList as $v) {
            if ($v["type"] == 2 && !empty($v["rare_weight"])) {
                $rare[$v["id"]] = $v["rare_weight"];
            }
            if ($v["type"] == 1 && !empty($v["weight"])) {
                $dbingo[$v["id"]] = $v["weight"];
            }
            if (!empty($v["weight"])) {
                $all[$v["id"]] = $v["weight"];
            }
            $detailMap[$v["id"]] = $v;
        }
        unset($detailList);
        if (empty($all) || empty($rare)) {
            E(Constant_Status::CONFIG_ERROR);
        }
        if ($count != 1 && $count != 10) {
            E(Constant_Status::PARAM_ERROR);
        }
        $totalCost = $info["cost"] * $count;

        $isRare = array();
        $remainBingo = 0;

        //获取玩家名人堂抽包信息
        $playerSupperFamousInfo = $this->redis->getPlayerCoachSupperFamousInfo($this->uid);

        $playerBingo = !empty($playerSupperFamousInfo['bingo']) ? $playerSupperFamousInfo['bingo'] : 0;
        $playerDebingo = !empty($playerSupperFamousInfo['debingo']) ? $playerSupperFamousInfo['debingo'] : 0;

        $guessIds = array();

        $exchange = array();
        for ($i = 0; $i < $count; ++$i) {
            if ($info["bingo_type"] == 0) { // 无手气
                $rollId = tt_random_by_weight($all, 1);
            } else if ($info["bingo_type"] == 1) { // 重置
                ++$playerBingo;
                if ($playerBingo >= $info["bingo"]) {
                    $rollId = tt_random_by_weight($rare, 1);
                    $playerDebingo = $info["debingo"];
                    $playerBingo = 0;
                    $isRare[] = $i;
                } else if ($playerDebingo > 0) {
                    $rollId = tt_random_by_weight($dbingo, 1);
                    --$playerDebingo;
                } else {
                    $rollId = tt_random_by_weight($all, 1);
                    if ($detailMap[$rollId]["type"] == 2) { // 运气抽中稀有，重置手气值
                        $playerBingo = 0;
                        $playerDebingo = $info["debingo"];
                        $isRare[] = $i;
                    }
                }
            } else { // 不重置
                E(Constant_Status::FUNCTION_CLOSED);
            }

            $guessIds[] = $rollId;

            if (!empty($detailMap[$rollId]['reward_detail_id'])){
                //获取奖励奖品
                $rewardDetailInfo = Static_Data::getRewardDetailInfo($detailMap[$rollId]['reward_detail_id']);
                if (!empty($rewardDetailInfo)){
                    tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
                }
            }
        }
        if ($info["bingo_type"] > 0) {
            //计数玩家名人堂抽包信息
            $this->redis->setPlayerCoachSupperFamousInfo($this->uid, ['bingo' => $playerBingo, 'debingo' => $playerDebingo], $this->playerExpireTime);
            $remainBingo = $info["bingo"] - $playerBingo;
        }

        $costTypeField = Constant_HashMap::$resourceDes[$info['cost_type']];
        $playerResource = Redis('Resource')->getById($this->uid, array($costTypeField));
        $hasTicket = (int)$playerResource[$costTypeField];

        $diamondRatio = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DIAMOND_RATIO, true);
        // 扣资源
        if($hasTicket < $totalCost && !empty($diamondRatio[$info['cost_type']])){
            //不足，使用钻石抵扣
            M("User_Resource")->diamondDeduction($info['cost_type'] , $totalCost, $exchange);
        }else{
            tt_cost_to_exchange(array(array($info["cost_type"], 0, $totalCost)), $exchange);
        }

        M('Common_Tracer')->setArgs(array(4 => $id));
        $exchangeRes = M('User_Player')->exchange($exchange);
        // 日志
        $this->addPlayerCoachLotteryLog($this->uid, $info, $guessIds, $count, $totalCost, $remainBingo);

        $result = array(
            'exchange'            => $exchangeRes,
            'player_remain_bingo' => $remainBingo
        );

        return $result;
    }

    /**
     * @desc 购买教练名宿券
     * @param $num
     * @return array
     * @throws Exception
     */
    public function buyCoachSuperFamousTicket($num) {
        $this->addLock();
        //开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_FAMOUS_SUPPER)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        if (empty($num) || !tt_is_int($num)) {
            E (Constant_Status::PARAM_ERROR);
        }

        $diamondExchange = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DIAMOND_RATIO, true);
        if(empty($diamondExchange[Constant_Param::RESOURCE_TYPE_COACH_SUPER_FAMOUS_TICKET])){
            E(Constant_Status::CONFIG_ERROR);
        }

        $playerCostNum = intval($num * $diamondExchange[Constant_Param::RESOURCE_TYPE_COACH_SUPER_FAMOUS_TICKET]);
        if(!tt_is_int($playerCostNum)){
            E(Constant_Status::PARAM_ERROR);
        }
        $exchange = array();
        tt_cost_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_DIAMOND , 0 , $playerCostNum)), $exchange);
        tt_reward_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_COACH_SUPER_FAMOUS_TICKET , 0 , $num)), $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        $result = array(
            'num'          => $num,
            'cost_diamond' => $playerCostNum,
            'exchange'     => $exchangeResult,
        );
        return $result;
    }

    /**
     * @desc 教练名人堂商城抽包日志记录
     * @param $playerId
     * @param $info
     * @param $guessIds
     * @param $count
     * @param $totalCost
     * @param $remainBingo
     * @return void
     */
    public function addPlayerCoachLotteryLog($playerId, $info, $guessIds, $count, $totalCost, $remainBingo) {
        $saveData = array(
            "player_id"          => empty($playerId) ? $this->uid : $playerId,
            "type"               => $info["type"],
            "cost_type"          => $info["cost_type"],
            "cost"               => $totalCost,
            "lottery_id"         => $info["id"],
            "bingo"              => $info["bingo"],
            "lucky_count"        => $remainBingo,
            "lottery_detail_ids" => json_encode($guessIds),
            "count"              => $count,
            "create_time"        => tt_time(),
            "table"              => "player_coach_lottery",
        );
        Redis('Tracer')->addLog($saveData);
    }

    /**
     * @desc 初始化教练名宿商城
     * @return bool
     * @throws Exception
     */
    public function initCoachCurrentSuper() {
        $result = false;
        $id = $this->redis->getCoachCurrentSuper();
        if (empty($id)) {
            $list = Static_Data::getCoachLotteryList(1); // 获得教练名宿殿堂配置列表
            if (!empty($list[0])) {
                $id = $list[0];
                $this->redis->setCoachCurrentSuper($id);
                $this->redis->setCoachCurrentSuperTime(tt_str_to_time(tt_build_date("Y-m-d")));
                $result = true;
            }
        }
        return $result;
    }

    /**
     * @desc 脚本更新教练名宿殿堂池
     * @return void
     * @throws Exception
     */
    public function cronFreshCoachSuperLottery(){
        $system = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_COACH_SUPPER_SUPER_FAMOUS, true); // 名宿殿堂
        if ($this->freshCoachSuperLottery($system["fresh"])) {
            Redis()->commitMulti();
        }
    }

    /**
     * @desc 更新名宿殿堂池
     * @param $day
     * @return bool
     * @throws Exception
     */
    public function freshCoachSuperLottery($day) {
        $result = false;
        $id = $this->redis->getCoachCurrentSuper();
        $lastTime = $this->redis->getCoachCurrentSuperTime();
        $now = tt_str_to_time(tt_build_date("Y-m-d"));
        $newId = -1;
        $list = Static_Data::getCoachLotteryList(1); // 获得名宿殿堂配置id列表
        if (!empty($list)) {
            if (empty($id)) {
                $newId = $list[0];
                $result = true;
            } else if (($now - $lastTime) >= ($day * 86400)) {
                $info = Static_Data::getCoachLotteryInfo($id);
                foreach ($list as $v) {
                    $temp = Static_Data::getCoachLotteryInfo($v);
                    if ($temp["period"] > $info["period"]) {
                        $newId = $temp["id"];
                        break;
                    }
                }
                if ($newId < 0) { // 新的一轮
                    $newId = $list[0];
                }
                $result = true;
            }
            if ($result) {
                $this->redis->setCoachCurrentSuper($newId);
                $this->redis->setCoachCurrentSuperTime($now);
            }
        }
        return $result;
    }
}
