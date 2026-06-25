<?php
class Model_User_Resource extends Model_User_Base {
    /**
     * 玩家资源
     * @var array
     */
    private $playerResourceInfo = array();

    //更新资源信息
    private $updateResourceInfo = array();

    /**
     * @desc 获取资源
     * @param array $resourceTypes
     * @return mixed
     */
    public function getAllResource($resourceTypes = array()) {
        if (empty($resourceTypes)){
            $values = Constant_HashMap::$resourceDes;
            unset($values[Constant_Param::RESOURCE_TYPE_FEE]);
            $keys = array_values($values);
        }else{
            $keys = $resourceTypes;
        }

        $playerResource = Redis('Resource')->getById($this->uid, $keys);
        foreach ($playerResource as &$value) {
            $value = (int)$value;
        }
        return $playerResource;
    }

    /**
     * 资源流转
     * @param $exchange
     * @return mixed
     */
    public function exchange($exchange) {
        $result = array(
            'resource'         => array(),
            'resource_change'  => array(),
            'use_items'        => array(),
            'reward_list'      => array(),
            'add_cards'        => array(),
            'add_pieces'       => array(),
            'add_coach_cards'  => array(),
            'add_coach_pieces' => array(),
            'add_uniform_pieces' => array(),
            'add_coach_badge'  => array(),
            'add_coach_badge_pieces' => array(),
        );
        $nowTime = tt_time();
        if($nowTime >= $this->playerExpireTime + Model_User_Player::EXPIRE_TIME) {
            //如果玩家数据已经过期时间*2,则不需要继续保留奖励
            return $result;
        } else if ($nowTime >= $this->playerExpireTime) {
            //数据已过期,则保留到下个过期时间
            Redis('Resource')->addExchange($this->uid, $exchange, $this->playerExpireTime + Model_User_Player::EXPIRE_TIME);
            return $result;
        }

        unset($exchange["use_items"]);
        $awardList = array();

        $this->getResource();
        $resourceExchange = false;

        $resources = array();
        if(isset($exchange['resource'])) {
            $resources = $exchange['resource'];
        }

        $staticItems = array();
        $addItems = $useItems = $addCardShops = $addCards = $addCardSkins = $addTitles = $addSkills =
        $addTeamSkins = $addFloors = $addStadiumFan = $addStadiumPrice = $addStadiumAdPrice = $addStadiumTvPrice =
        $addCoachCards  = $addCoachCardShops = $addStadiumBuff =
         $addCoachBadge  = $addCoachBadgeShops = array();
        if(isset($exchange['cost_items']) && $exchange['cost_items']) {
            foreach($exchange['cost_items'] as $itemId => $num) {
                $staticItem = Static_Data::getItemInfo($itemId);
                $staticItems[$itemId] = $staticItem;
                $this->attachItem($addItems, $useItems, $itemId, -$num);
            }
        }
        //自动开的宝箱道具
        $autoItems = [];
        if(isset($exchange['items']) && $exchange['items']) {
            //优先处理套娃(宝箱开出道具、卡牌、碎片等),且要从items里面剔除掉该道具
            foreach($exchange['items'] as $itemId => $num) {
                $staticItem = Static_Data::getItemInfo($itemId);
                if(!$staticItem) {
                    E(Constant_Status::CONFIG_ERROR);
                }
                if($staticItem['type'] == Constant_Param::ITEM_TYPE_TREASURE_AUTO) {
                    M('User_PlayerBag')->drop($staticItem, $num, $exchange);
                    unset($exchange['items'][$itemId]);
                    $autoItems[Constant_Param::AWARD_TYPE_ITEM][$itemId] = $itemId;
                }
            }

            foreach($exchange['items'] as $itemId => $num) {
                $awardList[Constant_Param::AWARD_TYPE_ITEM][$itemId] = $num;
                $staticItem = Static_Data::getItemInfo($itemId);
                $staticItems[$itemId] = $staticItem;
                if($staticItem['type'] == Constant_Param::ITEM_TYPE_CARD_SHOP) {
                    $this->attachItem($addCardShops, $useItems, $itemId, $num);
                } else if($staticItem['type'] == Constant_Param::ITEM_TYPE_CARD) {
                    $this->attachItem($addCards, $useItems, $staticItem['args'], $num);
                }  else if($staticItem['type'] == Constant_Param::ITEM_TYPE_CARD_SKIN) {
                    $this->attachItem($addCardSkins, $useItems, $itemId, $num);
                } else if ($staticItem['type'] == Constant_Param::ITEM_TYPE_COACH_CARD) {
                    $this->attachItem($addCoachCards, $useItems, $staticItem['args'], $num);
                } else if($staticItem['type'] == Constant_Param::ITEM_TYPE_TITLE){
                    $this->attachItem($addTitles, $useItems, $itemId, $num);
                } else if($staticItem['type'] == Constant_Param::ITEM_TYPE_CARD_SKILL){//卡牌技能
                    $this->attachItem($addSkills, $useItems, $itemId, $num);
                } else if($staticItem['type'] == Constant_Param::ITEM_TYPE_TEAM_SKIN){//球队皮肤
                    $this->attachItem($addTeamSkins, $useItems, $staticItem['args'], $num);
                } else if($staticItem['type'] == Constant_Param::ITEM_TYPE_STADIUM_FLOOR){
                    $this->attachItem($addFloors, $useItems, $itemId, $num);
                }else if($staticItem['type'] == Constant_Param::ITEM_TYPE_STADIUM_BASE){
                    $this->attachItem($addStadiumFan, $useItems, $itemId, $num);
                }else if($staticItem['type'] == Constant_Param::ITEM_TYPE_STADIUM_PRICE){
                    $this->attachItem($addStadiumPrice, $useItems, $itemId, $num);
                }else if($staticItem['type'] == Constant_Param::ITEM_TYPE_STADIUM_AD_PRICE){
                    $this->attachItem($addStadiumAdPrice, $useItems, $itemId, $num);
                }else if($staticItem['type'] == Constant_Param::ITEM_TYPE_STADIUM_TV_PRICE){
                    $this->attachItem($addStadiumTvPrice, $useItems, $itemId, $num);
                }else if($staticItem['type'] == Constant_Param::ITEM_TYPE_COACH_CARD_SHOP) {
                    $this->attachItem($addCoachCardShops, $useItems, $itemId, $num);
                }else if($staticItem['type'] == Constant_Param::ITEM_TYPE_STADIUM_BUFF){
                    $this->attachItem($addStadiumBuff, $useItems, $itemId, $num);
                } else if ($staticItem['type'] == Constant_Param::ITEM_TYPE_COACH_BADGE) {
                    $this->attachItem($addCoachBadge, $useItems, $staticItem['args'], $num);
                }  else if ($staticItem['type'] == Constant_Param::ITEM_TYPE_COACH_BADGE_SHOP) {
                    $this->attachItem($addCoachBadgeShops, $useItems, $itemId, $num);
                }else{
                    $this->attachItem($addItems, $useItems, $itemId, $num);
                }
            }
        }
        if(isset($exchange['cards']) && $exchange['cards']) {
            foreach($exchange['cards'] as $cardId => $num) {
                $awardList[Constant_Param::AWARD_TYPE_CARD][$cardId] = $num;
                $this->attachItem($addCards, $useItems, $cardId, $num);
            }
        }

        if(isset($exchange['coach_cards']) && $exchange['coach_cards']) {
            foreach($exchange['coach_cards'] as $cardId => $num) {
                $awardList[Constant_Param::AWARD_TYPE_COACH_CARD][$cardId] = $num;
                $this->attachItem($addCoachCards, $useItems, $cardId, $num);
            }
        }

        if(isset($exchange['coach_badge']) && $exchange['coach_badge']) {
            foreach($exchange['coach_badge'] as $cardId => $num) {
                $awardList[Constant_Param::AWARD_TYPE_COACH_BADGE][$cardId] = $num;
                $this->attachItem($addCoachBadge, $useItems, $cardId, $num);
            }
        }


        //添加卡牌商城
        if($addCardShops) {
            M('User_PlayerBag')->addCardShops($addCardShops, $staticItems);
        }

        $result['feature_info'] = [];//卡牌特性
        //添加卡牌
        if($addCards) {
            $result['add_cards'] = M('User_PlayerBag')->addCards($addCards, $feature);
            if(!empty($result)){
                $result['feature_info'] = $feature;
            }
        }
        //添加教练卡牌
        if($addCoachCards) {
            $result['add_coach_cards'] = M('User_PlayerBag')->addCoachCards($addCoachCards, $result['add_coach_pieces']);
        }
        //添加称号
        if($addTitles){
            M('User_PlayerBag')->addTitles($addTitles, $staticItems);
        }

        //添加技能
        $itemSubBuffRes = array();
        if($addSkills){
            $itemSubBuffRes = M('User_PlayerBag')->addSkills($addSkills, $staticItems);
        }

        //添加球队皮肤
        if($addTeamSkins){
            M('User_PlayerBag')->addTeamSkins($addTeamSkins);
        }

        //添加球队皮肤
        if($addCardSkins){
            M('User_PlayerBag')->addCardSkins($addCardSkins, $staticItems, $addItems, $exchange);
        }

        //添加地板
        if($addFloors){
            M('User_Stadium')->addFloors($addFloors, $staticItems);
        }

        //添加球馆球迷基数
        if($addStadiumFan){
            M('User_Stadium')->addStadium(Constant_Param::ITEM_TYPE_STADIUM_BASE, $addStadiumFan);
        }
        //添加球馆价格
        if($addStadiumPrice){
            M('User_Stadium')->addStadium(Constant_Param::ITEM_TYPE_STADIUM_PRICE, $addStadiumPrice);
        }
        //添加球馆广告价格增量率
        if($addStadiumAdPrice){
            M('User_Stadium')->addStadium(Constant_Param::ITEM_TYPE_STADIUM_AD_PRICE, $addStadiumAdPrice);
        }
        //添加球馆转播价格增量率
        if($addStadiumTvPrice){
            M('User_Stadium')->addStadium(Constant_Param::ITEM_TYPE_STADIUM_TV_PRICE, $addStadiumTvPrice);
        }
        //添加球馆buff
        if($addStadiumBuff){
            M('User_Stadium')->addStadium(Constant_Param::ITEM_TYPE_STADIUM_BUFF, $addStadiumBuff, $staticItems);
        }

        //添加教练卡牌商城
        if($addCoachCardShops) {
            M('User_PlayerBag')->addCoachCardShops($addCoachCardShops, $staticItems);
        }


        //添加教练徽章
        if($addCoachBadge) {
            $result['add_coach_badges'] = M('User_PlayerBag')->addCoachBadge($addCoachBadge);
        }

        //添加教练卡牌商城
        if($addCoachBadgeShops) {
            M('User_PlayerBag')->addCoachBadgeShops($addCoachBadgeShops, $staticItems);
        }

        //添加道具
        if($addItems) {
            M('User_PlayerBag')->addItems($addItems, $staticItems);
        }

        //使用道具
        $useItemResult = array();
        if($useItems) {
            $useItemResult = M('User_PlayerBag')->useItems($useItems, $staticItems);
        }

        $result['use_items'] = $useItemResult;

        $flipResource = tt_hash_flip_resource();

        if(isset($exchange['cost_resource']) && $exchange['cost_resource']) {
            foreach($exchange['cost_resource'] as $resource => $num) {
                if(empty($num)) {
                    continue;
                }

                $resourceResult = array();
                if(isset($flipResource[$resource])) {
                    $resourceResult = $this->reduceResource($resource, $num, $exchange['cost_resource'], $flipResource);
                    $resourceExchange = true;
                }

                if(!isset($result['resource_change'][$resource])) {
                    $result['resource_change'][$resource] = 0;
                }
                $result['resource_change'][$resource] -= $num;

                $result['resource'][$resource] = $resourceResult;
            }


        }

        if(isset($exchange['resource']) && $exchange['resource']) {
            foreach($exchange['resource'] as $resource => $num) {
                if(empty($num)) {
                    continue;
                }

                $resourceResult = array();
                if(isset($flipResource[$resource])) {
                    if($num > 0) {
                        $awardList[$flipResource[$resource]][0] = $num;
                        $resourceResult = $this->raiseResource($resource, $num, $resources, $flipResource);
                    }
                    else {
                        $resourceResult = $this->reduceResource($resource, abs($num), $resources, $flipResource);
                    }

                    $resourceExchange = true;
                }

                if(!isset($result['resource_change'][$resource])) {
                    $result['resource_change'][$resource] = 0;
                }
                $result['resource_change'][$resource] += $num;

                $result['resource'][$resource] = $resourceResult;
            }
        }

        //自选道具日志
        if(isset($exchange['trace_use_items']) && $exchange['trace_use_items']) {
//            M('User_PlayerBag')->traceUseItems($exchange['trace_use_items']);
        }
        if($resourceExchange) {
            if($this->updateResourceInfo) {
                Redis('Resource')->hIncrResources($this->uid, $this->updateResourceInfo);
                $this->updateResourceInfo = array();
            }
        }

        //记录reward_detail到trace表
        if(!empty($exchange['reward_details'])) {
            foreach ($exchange['reward_details'] as $rewardDetailId => $num) {
                M('Common_Tracer')->trace(Model_Common_Tracer::ADD_RESOURCE + 999, $this->uid, $num, $rewardDetailId);
            }
            unset($exchange['reward_details']);
        }

        //组装奖励返回信息，前端显示(尽量保证策划配置顺序)
        $rewardList = [];
        if ($awardList) {
            $awards = $useAwardList = [];
            if (!empty($exchange['sort_rewards'])) {
                foreach ($exchange['sort_rewards'] as $sortAwards) {
                    //去掉自动开的宝箱奖励
                    if (isset($autoItems[$sortAwards[0]][$sortAwards[1]])) {
                        continue;
                    }

                    if (isset($awardList[$sortAwards[0]][$sortAwards[1]])) {
                        if (!isset($useAwardList[$sortAwards[0]][$sortAwards[1]])) {
                            //数量改成实际奖励发送数量
                            $sortAwards[2] = $awardList[$sortAwards[0]][$sortAwards[1]];
                            $useAwardList[$sortAwards[0]][$sortAwards[1]] = $sortAwards[2];
                            $awards[] = $sortAwards;
                        }

                        //使用过1次后，同类奖励可以删掉(只想要该奖励的排序)
                        unset($awardList[$sortAwards[0]][$sortAwards[1]]);
                    }
                }
            }

            //道具宝箱开出来的新奖励附加在配置奖励之后
            if ($awardList) {
                foreach ($awardList as $type => $typeRewardList) {
                    foreach ($typeRewardList as $id => $num) {
                        $awards[] = [$type, $id, $num];
                    }
                }
            }

            //组装额外信息(技能信息)
            if ($itemSubBuffRes) {
                $newAwards = [];
                foreach ($awards as $award) {
                    if ($award[0] == Constant_Param::AWARD_TYPE_ITEM && isset($itemSubBuffRes[$award[1]])) {
                        for ($i = 0; $i < $award[2]; $i++) {
                            if ($itemSubBuffRes[$award[1]]) {
                                $extra = array_shift($itemSubBuffRes[$award[1]]);
                                $newAwards[] = [$award[0], $award[1], 1, ['extra' => $extra]];
                            } else {
                                $newAwards[] = [$award[0], $award[1], 1];
                            }
                        }
                    } else {
                        $newAwards[] = $award;
                    }
                }
                $awards = $newAwards;
            }

            $rewardList = tt_get_view_rewards($awards);
        }
        $result['reward_list'] = $rewardList;
        return $result;
    }

    /**
     * 附加道具
     * @param $addItems
     * @param $useItems
     * @param $itemId
     * @param $num
     */
    private function attachItem(&$addItems, &$useItems, $itemId, $num) {
        if(is_array($num)) {
            $useItems[$itemId] = $num;
        }
        else {
            if($num > 0) {
                if (!isset($addItems[$itemId])) {
                    $addItems[$itemId] = 0;
                }
                $addItems[$itemId] += $num;
            }
            if($num < 0) {
                if (!isset($useItems[$itemId])) {
                    $useItems[$itemId] = 0;
                }
                $useItems[$itemId] += -$num;
            }
        }
    }

    /**
     * 增加资源
     * @param $resource
     * @param $num
     * @param $resources
     * @param $flipResource
     * @return int
     */
    private function raiseResource($resource, $num, $resources, $flipResource) {
        //获取日志
        $addNum = 0;
        if(isset($resources[$resource])) {
            $addNum = abs($resources[$resource]);
        }

        //新的资源类型，避免Notice
        if(!isset($this->playerResourceInfo[$resource])) {
            $this->playerResourceInfo[$resource] = 0;
        }

        $refer = $this->playerResourceInfo[$resource];

        if(isset($flipResource[$resource])) {
            $resourceType = $flipResource[$resource];
            if($resourceType == Constant_Param::RESOURCE_TYPE_GLAMOUR) {
                //增加魅力值的时候,同时增加vip经验
                M('User_Player')->addVipExp($addNum);
            } else if ($resourceType == Constant_Param::RESOURCE_TYPE_EXP) {
                //增加玩家经验
                M('User_Player')->addPlayerExp($addNum);
            } else if ($resourceType == Constant_Param::RESOURCE_TYPE_CASH) {
                //增加英雄币，检查来源是否合法
                if(!$this->checkAddCashSource()){
                    E(Constant_Status::ILLEGAL_REQUEST);
                }
            }
        }

        if($resourceType == Constant_Param::RESOURCE_TYPE_CASH){
            //英雄币
            M('Common_Tracer')->trace(Model_Common_Tracer::ADD_CASH_RESOURCE, $this->uid, $addNum, $refer, array($num));
        }else{
            M('Common_Tracer')->trace(Model_Common_Tracer::ADD_RESOURCE + max($flipResource[$resource], 0), $this->uid, $addNum, $refer, array($num));
        }

        //活跃任务次数统计
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_RESOURCE_OBTAIN => $addNum,
        ], $this->uid, tt_time(), array(Constant_Param::ACTIVITY_RESOURCE_OBTAIN => $flipResource[$resource]), tt_monday_date_format());

        if(!isset($this->updateResourceInfo[$resource])) {
            $this->updateResourceInfo[$resource] = 0;
        }
        $this->updateResourceInfo[$resource] = (int)$this->updateResourceInfo[$resource] + $num;
        $this->playerResourceInfo[$resource] = (int)$this->playerResourceInfo[$resource] + $num;
        return $this->playerResourceInfo[$resource];
    }

    /**
     * 消耗资源
     * 可处理优先消耗资源、vip升级等
     * @param $resource
     * @param $num
     * @param $resources
     * @param $flipResource
     * @return int
     */
    private function reduceResource($resource, $num, $resources, $flipResource) {
        //添加日志
        $addNum = 0;
        if(isset($resources[$resource])) {
            $addNum = abs($resources[$resource]);
        }

        //新的资源类型，避免Notice
        if(!isset($this->playerResourceInfo[$resource])) {
            $this->playerResourceInfo[$resource] = 0;
        }

        if($this->playerResourceInfo[$resource] < $num) {
            //钻石不足特殊处理(前端使用错误码弹充值框)
            if ($flipResource[$resource] == Constant_Param::RESOURCE_TYPE_DIAMOND) {
                E(Constant_Status::RESOURCE_DIAMOND_NOT_ENOUGH);
            } //球星点券不足特殊处理(前端使用错误码弹充值框)
            if ($flipResource[$resource] == Constant_Param::RESOURCE_TYPE_CARD_TICKET) {
                E(Constant_Status::RESOURCE_CARD_TICKET_NOT_ENOUGH);
            }
            //英雄币不足特殊处理(前端使用错误码弹充值框)
            if ($flipResource[$resource] == Constant_Param::RESOURCE_TYPE_CASH) {
                E(Constant_Status::RESOURCE_CASG_NOT_ENOUGH);
            }

            $staticResource = Static_Data::getResourceDes($flipResource[$resource]);
            M('Common_ErrorResult')->setErrorResult([$staticResource['name'] ?? $resource]);
            E(Constant_Status::COMMON_RESOURCE_NOT_ENOUGH);
        }

        $exchangeLockKey = tt_create_rkey(array('LOCK:PLAYER_EXCHANGE', $this->uid, $flipResource[$resource]));
        if(!$this->addLock($exchangeLockKey)) {
            E(Constant_Status::EXCHANGE_REDUCE_LOCKED);
        }

        $refer = $this->playerResourceInfo[$resource];

        //资源日志
        if($flipResource[$resource] == Constant_Param::RESOURCE_TYPE_CASH){
            //英雄币
            M('Common_Tracer')->trace(Model_Common_Tracer::COST_CASH_RESOURCE, $this->uid, $addNum, $refer, array($num));
        }else{
            M('Common_Tracer')->trace(Model_Common_Tracer::COST_RESOURCE + max($flipResource[$resource], 0), $this->uid, $addNum, $refer, array($num));
        }

        $nowTime = tt_time();

        //资源消耗活动
        M('Common_Tracer')->resourceActivity(1, $flipResource[$resource], $this->uid, $num, $nowTime);

        if(!isset($this->updateResourceInfo[$resource])) {
            $this->updateResourceInfo[$resource] = 0;
        }
        $this->updateResourceInfo[$resource] -= $num;
        $this->playerResourceInfo[$resource] -= $num;
        return $this->playerResourceInfo[$resource];
    }

    /**
     * 获取资源
     * @return $this
     */
    private function getResource() {
        if(tt_is_cli()) {
            $this->playerResourceInfo = array();
            $this->updateResourceInfo = array();
        }
        if(empty($this->playerResourceInfo) ||  $this->playerResourceInfo['id'] != $this->uid) {
            $this->playerResourceInfo = Redis('Resource')->getById($this->uid);
            if(!isset($this->playerResourceInfo['id'])){
                $this->playerResourceInfo['id'] = $this->uid;
            }
        }
        return $this;
    }

    /**
     * 钻石抵扣
     * @param $costType
     * @param $costNum:总消耗数量(不是缺少的数量)
     * @param $exchange
     * @throws Exception
     */
    public function diamondDeduction($costType, $costNum, &$exchange) {
        $resource = Constant_HashMap::$resourceDes[$costType];
        $playerResource = Redis('Resource')->getById($this->uid, array($resource, 'diamond'));
        $playerResource[$resource] = (int)$playerResource[$resource];
        if($playerResource[$resource] >= $costNum){
            tt_cost_to_exchange(array(array($costType, 0, $costNum)), $exchange);
        }else{
            $diamondRatio = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DIAMOND_RATIO, true);
            if(empty($diamondRatio[$costType])){
                E(Constant_Status::CONFIG_ERROR);
            }
            //缺少数量
            $shortNum = abs($costNum - $playerResource[$resource]);
            $costDiamond = ceil($shortNum * $diamondRatio[$costType]);
            $addTicket = intval($costDiamond / $diamondRatio[$costType]);
            $extraTicket = $addTicket - $shortNum;
            //消耗抵扣钻石
            tt_cost_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_DIAMOND, 0, intval($costDiamond))), $exchange);
            //消耗玩法资源
            if($playerResource[$resource] > 0){
                tt_cost_to_exchange(array(array($costType, 0, $playerResource[$resource])), $exchange);
            }
            //产生多的资源补给玩家
            if($extraTicket > 0){
                tt_reward_to_exchange(array(array($costType, 0, $extraTicket)), $exchange);
            }
            //实际购买数量计入资源消耗活动（钻石消耗和资源消耗都计入活动进度）
            $this->deductionResource($costDiamond, $costType , $shortNum, $addTicket);
        }
    }

    /**
     * 抵扣资源
     * @param $costDiamond
     * @param $resourceType
     * @param $shortNum
     * @param $buyResourceNum
     * @return bool
     */
    public function deductionResource($costDiamond, $resourceType, $shortNum, $buyResourceNum){
        //资源消耗活动
        $actRes = M('Common_Tracer')->resourceActivity(1, $resourceType, $this->uid, $shortNum, tt_time());
        //获得资源日志
        M('Common_Tracer')->trace(Model_Common_Tracer::ADD_RESOURCE + $resourceType, $this->uid, $shortNum, 0, array($shortNum));
        //消耗资源日志
        M('Common_Tracer')->trace(Model_Common_Tracer::COST_RESOURCE + $resourceType, $this->uid, $shortNum, 0, array($shortNum));

        if($actRes){
            M('Common_Tracer')->trace(Model_Common_Tracer::DEDUCTION_RESOURCE, $this->uid, $costDiamond , $resourceType, array($shortNum, $buyResourceNum));
        }

        return $actRes;
    }

    /**
     * 检查增加英雄币的来源是否合法
     * @return bool
     */
    public function checkAddCashSource(){
        $controller = Yaf_Dispatcher::getInstance()->getRequest()->getControllerName();
        $action = Yaf_Dispatcher::getInstance()->getRequest()->getActionName();
        if($controller && $action) {
            $controller = strtolower($controller);
            $action = strtolower($action);
            //非法请求，只能是充值成功发货接口
            if($controller == "payment" && $action == "recharge"){
                return true;
            }
        }
        return false;
    }



}