<?php
class Model_User_PlayerBag extends Model_User_Base {

    // 缓存临时数据
    private $_bingoTemp;

    /**
     * @desc 获取道具数量
     * @param $itemId
     * @param int $batchNo
     * @param int $playerId
     * @return int
     */
    public function getItemNum($itemId, $playerId=0) {
        if (empty($playerId)){
            $playerId = $this->uid;
        }

        $staticItemInfo = Static_Data::getItemInfo($itemId);
        if (!empty($staticItemInfo['batch_no'])) {
            $bagInfo = Redis('PlayerBag')->getBatchItemInfo($playerId, $itemId, $staticItemInfo['batch_no'], array('num'));
        } else {
            $bagInfo = Redis('PlayerBag')->getBagInfo($playerId, $itemId, array('num'));
            $nowTime = tt_time();
            if(!empty($staticItemInfo['validity_time']) && $staticItemInfo['validity_time'] <= $nowTime) {
                $bagInfo['num'] = 0;
            }
        }

        return (int)$bagInfo['num'];
    }

    /**
     * @desc 批量获取道具数量
     * @param $itemId
     * @param int $batchNo
     * @param int $playerId
     * @return int
     */
    public function pipeGetItemNum($itemIds, $playerId=0) {
        if (empty($playerId)){
            $playerId = $this->uid;
        }
        $batchNo = 0;
        $validTime = [];
        foreach ($itemIds as $itemId){
            $staticItemInfo = Static_Data::getItemInfo($itemId);
            if($batchNo != $staticItemInfo['batch_no']){//同一批次号
                E(Constant_Status::CONFIG_ERROR);
            }
            $batchNo = $staticItemInfo['batch_no'];
            $validTime[] = $staticItemInfo['validity_time'];
        }
        if (!empty($batchNo)) {
            $bagList = Redis('PlayerBag')->pipePlayerBatchBag($playerId, $itemIds, $batchNo, array('num'));
        } else {
            $bagList = Redis('PlayerBag')->pipePlayerBag($playerId, $itemIds, array('num'));
            $nowTime = tt_time();
            foreach ($bagList as $idx=> &$bagInfo){
                if(!empty($validTime[$idx]['validity_time']) && $validTime[$idx]['validity_time'] <= $nowTime) {
                    $bagInfo['num'] = 0;
                }
            }
        }

        return $bagList;
    }

    /**
     * 添加道具
     * @param $items array(道具id => 数量)
     * @param $staticItems
     * @param $batchItems
     */
    public function addItems(array $items, $staticItems) {
        $now = tt_time();

        $hasStageTrainBox = 0;
        $itemCollectFontList = array();
        $itemSimulateFlag = [];
        //获取红点
        $playerFlagInfo = M('User_Flag')->getPlayerFlag($this->uid, ['bag']);
        foreach($items as $itemId => $num) {
            if(empty($itemId) || empty($num)) {
                continue;
            }
            $staticItem = $staticItems[$itemId];
            if(empty($staticItem)) {
                continue;
            }

            $staticItemInfo = Static_Data::getItemInfo($itemId);
            //如果是期次号道具
            if(!empty($staticItemInfo['batch_no'])) {
                //查找同一个道具是否在背包中存在
                $bagInfo = Redis('PlayerBag')->getBatchItemInfo($this->uid, $itemId, $staticItemInfo['batch_no'], array('create_time'));
                if (empty($bagInfo['create_time'])) {
                    $playerBag = array(
                        'num' => $num,
                        'create_time' => $now,
                        'update_time' => $now,
                        'add_time' => $now,
                    );
                } else {
                    $playerBag = array(
                        'update_time' => $now,
                        'add_time' => $now,
                    );
                    Redis('PlayerBag')->incrBatchItemNum($this->uid, $itemId, $staticItemInfo['batch_no'], $num, $this->playerExpireTime);
                }
                Redis('PlayerBag')->setBatchItemInfo($this->uid, $itemId, $staticItemInfo['batch_no'], $playerBag, $this->playerExpireTime);
            } else {
                //查找同一个道具是否在背包中存在
                $bagInfo = Redis('PlayerBag')->getBagInfo($this->uid, $itemId, array('create_time'));
                if (empty($bagInfo['create_time'])) {
                    $playerBag = array(
                        'num' => $num,
                        'create_time' => $now,
                        'update_time' => $now,
                        'add_time' => $now,
                    );

                } else {
                    $playerBag = array(
                        'update_time' => $now,
                        'add_time' => $now,
                    );
                    Redis('PlayerBag')->addNum($this->uid, $itemId, $num, $this->playerExpireTime);
                }
                Redis('PlayerBag')->setBagInfo($this->uid, $itemId, $playerBag, $this->playerExpireTime);
            }


            Redis('PlayerBag')->addSort($this->uid, $itemId, $staticItem['sort'], $this->playerExpireTime);

            //道具获取日志
            M('Common_Tracer')->trace(Model_Common_Tracer::ADD_RESOURCE + Constant_Param::AWARD_TYPE_ITEM, $this->uid, $num, $itemId);
            //道具获得活动(refer =道具id)
            M('Common_Tracer')->activity(array(
                Constant_Param::ACTIVITY_ITEM_ADD_TIMES => $num,
            ), $this->uid, tt_time(), array(
                Constant_Param::ACTIVITY_ITEM_ADD_TIMES => $itemId,
            ));

            //背包列表不显示的道具类型
            $itemTypeInfo = Static_Data::getItemTypeInfo($staticItem['type']);
            if(!empty($itemTypeInfo['page_type'])){
                //可使用道具加入背包红点
                $playerFlagInfo['bag'][$itemTypeInfo['page_type']] = 1;
            }

            if($staticItemInfo['type'] == Constant_Param::ITEM_TYPE_COLLECT_FONT) {
                $itemCollectFontList[$itemId] = $num;
            }
            if($staticItemInfo['sub_type'] == Constant_Param::ITEM_SUBTYPE_SIMULATE_TICKET) {
                $itemSimulateFlag[$itemId] = $num;
            }

            //征程训练包
            if($staticItemInfo['type'] == Constant_Param::ITEM_TYPE_TREASURE && $staticItemInfo['sub_type'] == Constant_Param::ITEM_SUB_TYPE_STAGE_TRAIN_BOX) {
                $hasStageTrainBox = 1;
            }

        }

        //红点
        M('User_Flag')->triggerSetFlag(array('bag' => $playerFlagInfo['bag']));
        //集字道具红点
        if(!empty($itemCollectFontList)) {
            M('User_ActivityCollectFont')->triggerActivityCollectRed($itemCollectFontList);
        }
        if(!empty($itemSimulateFlag)){
            M('User_Flag')->triggerFlag($this->uid, 'simulate', []);
        }

        if (!empty($hasStageTrainBox)){
            //更新红点
            //M('User_Flag')->triggerFlag($this->uid, 'stage');
        }

        return true;
    }

    /**
     * 使用道具
     * @param $items array(道具id => 使用数量)
     * @param $staticItems
     * @return array|int
     */
    public function useItems(array $items, $staticItems) {
        $time = tt_time();
        $result = array();
        $playerId = $this->uid;
        foreach($items as $itemId => $num) {
            if (empty($itemId) || empty($num)) {
                continue;
            }
            $staticItem = $staticItems[$itemId];
            if (empty($staticItem)) {
                continue;
            }

            //如果是期次号道具
            if(!empty($staticItem['batch_no'])) {
                $bagInfo = Redis('PlayerBag')->getBatchItemInfo($playerId, $itemId, $staticItem['batch_no'], array('num'));
            } else {
                $bagInfo = Redis('PlayerBag')->getBagInfo($playerId, $itemId, array('num'));
            }

            if(!empty($staticItem['validity_time']) && $staticItem['validity_time'] <= $time) {
                M('Common_ErrorResult')->setErrorResult([$staticItem['name']]);
                //道具已过期
                E(Constant_Status::ITEM_EXPIRE);
            }
            if($bagInfo['num'] < $num) {
                M('Common_ErrorResult')->setErrorResult([$staticItem['name']]);
                //道具不足
                E(Constant_Status::ITEM_NOT_ENOUGH);
            }
            //扣道具锁
            $costItemLockKey = tt_create_rkey(array('LOCK:PLAYER_EXCHANGE_ITEM', $this->uid, $itemId));
            if(!$this->addLock($costItemLockKey)) {
                E(Constant_Status::EXCHANGE_REDUCE_ITEM_LOCKED);
            }

            if (!empty($staticItem['batch_no'])) {
                Redis('PlayerBag')->setBatchItemInfo($playerId, $itemId, $staticItem['batch_no'], array('update_time' => $time), $this->playerExpireTime);
                Redis('PlayerBag')->incrBatchItemNum($playerId, $itemId, $staticItem['batch_no'], -$num, $this->playerExpireTime);
            } else {
                Redis('PlayerBag')->setBagInfo($playerId, $itemId, array('update_time' => $time), $this->playerExpireTime);
                Redis('PlayerBag')->reduceNum($playerId, $itemId, $num, $this->playerExpireTime);
            }
            $result[$itemId] = array('item_id' => $itemId, 'type' => $staticItem['type'], 'sub_type' => $staticItem['sub_type'], 'name' => $staticItem['name'], 'num' => $num, 'icon' => $staticItem['icon']);

            //道具消耗日志
            M('Common_Tracer')->trace(Model_Common_Tracer::COST_RESOURCE + 100, $this->uid, $num, $itemId);

            //道具消费活动
            M('Common_Tracer')->activity(array(
                Constant_Param::ACTIVITY_ITEM_COST_TIMES => $num,
            ), $this->uid, $time, array(
                Constant_Param::ACTIVITY_ITEM_COST_TIMES => $itemId,
            ), tt_monday_date_format());

            if($staticItem['sub_type'] == Constant_Param::ITEM_SUBTYPE_SIMULATE_TICKET) {
                M('User_Flag')->triggerFlag($this->uid, 'simulate', []);
            }
        }
        return $result;
    }

    /**
     * 记录获得消耗日志(用于自选道具)
     * @param $userItems
     */
    public function traceUseItems($userItems) {
        foreach ($userItems as $itemId => $num) {
            $staticItem = Static_Data::getItemInfo($itemId);

            $this->addUseItem($staticItem, $num);
        }
    }

    /**
     * @param $staticItem
     * @param $num
     */
    private function addUseItem($staticItem, $num) {
        //卡牌道具获取日志
        M('Common_Tracer')->trace(Model_Common_Tracer::ADD_RESOURCE + 100, $this->uid, $num, $staticItem['id'], array($staticItem['args']));

        //道具消耗日志
        M('Common_Tracer')->trace(Model_Common_Tracer::COST_RESOURCE + 100, $this->uid, $num, $staticItem['id']);

        //道具消耗|获得活动
        /*M('Common_Tracer')->activity(array(
            Constant_Param::ActivityItemObtain => $num,
        ), $this->uid, tt_time(), array(
            Constant_Param::ActivityItemObtain => $staticItem['id'],
        ));*/
    }

    /**
     * 获取道具有效截止时间
     * @param $staticItem
     * @param $time
     * @return int|mixed
     */
    private function getItemEndTime($staticItem, $time) {
        $endTime = 0;
        if (!empty($staticItem['validity_time'])) {
            $endTime = $staticItem['validity_time'];
        }
        return $endTime;
    }

    /**
     * @desc 添加到卡包商城
     * @param $items
     * @param $staticItems
     * @return array
     * @throws Exception
     */
    public function addCardShops($items, $staticItems) {
        $result = $cardShopList = array();
        foreach($items as $itemId => $num) {
            $staticItem = $staticItems[$itemId];
            if (empty($staticItem)) {
                continue;
            }

            $result[$itemId] = array('item_id' => $itemId, 'type' => $staticItem['type'], 'sub_type' => $staticItem['sub_type'], 'name' => $staticItem['name'], 'num' => $num, 'icon' => $staticItem['icon'], 'quality' => $staticItem['quality']);

            if($staticItem['type'] == Constant_Param::ITEM_TYPE_CARD_SHOP){
                list($cardShopId, $days, $freeTimes, $maxTimes) = explode('|', $staticItem['args']);
                if(empty($cardShopId) || empty($maxTimes)) {
                    E(Constant_Status::CONFIG_ERROR);
                }

                $staticCardShopInfo = Static_Data::getCardShop($cardShopId);
                if(empty($staticCardShopInfo)) {
                    E(Constant_Status::CONFIG_ERROR);
                }

                if(!isset($cardShopList[$cardShopId])){
                    $cardShopList[$cardShopId]['free_times'] = $cardShopList[$cardShopId]['max_times'] = 0;
                    $cardShopList[$cardShopId]['days'] = $days;
                }

                $cardShopList[$cardShopId]['free_times'] += $freeTimes * $num;
                $cardShopList[$cardShopId]['max_times'] += $maxTimes * $num;
                if($cardShopList[$cardShopId]['days'] < $days){
                    $cardShopList[$cardShopId]['days'] = $days;
                }
            }

            $this->addUseItem($staticItem, $num);
        }

        if($cardShopList) {
            foreach($cardShopList as $cardShopId => $cardShopDetail){
                M('User_CardShop')->addCardShopReward($cardShopId, $cardShopDetail['days'], $cardShopDetail['free_times'], $cardShopDetail['max_times']);
            }
        }

        return array_values($result);
    }

    /**
     * @desc 添加教练卡牌商城
     * @param $items
     * @param $staticItems
     * @return array
     * @throws Exception
     */
    public function addCoachCardShops($items, $staticItems) {
        $result = $cardShopList = array();
        foreach($items as $itemId => $num) {
            $staticItem = $staticItems[$itemId];
            if (empty($staticItem)) {
                continue;
            }

            $result[$itemId] = array('item_id' => $itemId, 'type' => $staticItem['type'], 'sub_type' => $staticItem['sub_type'], 'name' => $staticItem['name'], 'num' => $num, 'icon' => $staticItem['icon'], 'quality' => $staticItem['quality']);

            if($staticItem['type'] == Constant_Param::ITEM_TYPE_COACH_CARD_SHOP){
                list($cardShopId, $days, $freeTimes, $maxTimes) = explode('|', $staticItem['args']);
                if(empty($cardShopId) || empty($maxTimes)) {
                    E(Constant_Status::CONFIG_ERROR);
                }

                $staticCardShopInfo = Static_Data::getCoachCardShop($cardShopId);
                if(empty($staticCardShopInfo)) {
                    E(Constant_Status::CONFIG_ERROR);
                }

                if(!isset($cardShopList[$cardShopId])){
                    $cardShopList[$cardShopId]['free_times'] = $cardShopList[$cardShopId]['max_times'] = 0;
                    $cardShopList[$cardShopId]['days'] = $days;
                }

                $cardShopList[$cardShopId]['free_times'] += $freeTimes * $num;
                $cardShopList[$cardShopId]['max_times'] += $maxTimes * $num;
                if($cardShopList[$cardShopId]['days'] < $days){
                    $cardShopList[$cardShopId]['days'] = $days;
                }
            }

            $this->addUseItem($staticItem, $num);
        }

        if($cardShopList) {
            foreach($cardShopList as $cardShopId => $cardShopDetail){
                M('User_CoachCardShop')->addCardShopReward($cardShopId, $cardShopDetail['days'], $cardShopDetail['free_times'], $cardShopDetail['max_times']);
            }
        }

        return array_values($result);
    }

    /**
     * @desc 添加教练徽章商城
     * @param $items
     * @param $staticItems
     * @return array
     * @throws Exception
     */
    public function addCoachBadgeShops($items, $staticItems) {
        $result = $cardShopList = array();
        foreach($items as $itemId => $num) {
            $staticItem = $staticItems[$itemId];
            if (empty($staticItem)) {
                continue;
            }

            $result[$itemId] = array('item_id' => $itemId, 'type' => $staticItem['type'], 'sub_type' => $staticItem['sub_type'], 'name' => $staticItem['name'], 'num' => $num, 'icon' => $staticItem['icon'], 'quality' => $staticItem['quality']);

            if($staticItem['type'] == Constant_Param::ITEM_TYPE_COACH_BADGE_SHOP){
                list($cardShopId, $days, $freeTimes, $maxTimes) = explode('|', $staticItem['args']);
                if(empty($cardShopId) || empty($maxTimes)) {
                    E(Constant_Status::CONFIG_ERROR);
                }

                $staticCardShopInfo = Static_Data::getCoachBadgeShop($cardShopId);
                if(empty($staticCardShopInfo)) {
                    E(Constant_Status::CONFIG_ERROR);
                }

                if(!isset($cardShopList[$cardShopId])){
                    $cardShopList[$cardShopId]['free_times'] = $cardShopList[$cardShopId]['max_times'] = 0;
                    $cardShopList[$cardShopId]['days'] = $days;
                }

                $cardShopList[$cardShopId]['free_times'] += $freeTimes * $num;
                $cardShopList[$cardShopId]['max_times'] += $maxTimes * $num;
                if($cardShopList[$cardShopId]['days'] < $days){
                    $cardShopList[$cardShopId]['days'] = $days;
                }
            }

            $this->addUseItem($staticItem, $num);
        }

        if($cardShopList) {
            foreach($cardShopList as $cardShopId => $cardShopDetail){
                M('User_CoachBadgeShop')->addCardShopReward($cardShopId, $cardShopDetail['days'], $cardShopDetail['free_times'], $cardShopDetail['max_times']);
            }
        }

        return array_values($result);
    }

    /**
     * 玩家背包列表
     * @param $itemType
     * @return array
     */
    public function getBagList($itemType = 0, $pageType = 0, $flag = 0) {
        $time = tt_time();
        $bagList = Redis('PlayerBag')->getItemSortList($this->uid, true);
        $list = array();
        foreach($bagList as $itemId => $sort) {
            $staticItemInfo = Static_Data::getItemInfo($itemId);
            if(!$staticItemInfo || $staticItemInfo['batch_no']){
                continue;
            }

            $bagInfo = Redis('PlayerBag')->getBagInfo($this->uid, $itemId, ['num', 'add_time']);
            if(empty($bagInfo['num'])) {
                continue;
            }
            //筛选道具类型
            if(!empty($itemType) && $staticItemInfo['type'] != $itemType) {
                continue;
            }
            $itemTypeInfo = Static_Data::getItemTypeInfo($staticItemInfo['type']);
            if(!empty($pageType) && $itemTypeInfo &&  $itemTypeInfo['page_type'] != $pageType) {
                continue;
            }

            //背包列表不显示的道具类型
            if(!$itemType && in_array($staticItemInfo['type'], Constant_HashMap::$bagHideItemType)){
                continue;
            }

            //背包列表不显示的道具子类型
            if(in_array($staticItemInfo['sub_type'], Constant_HashMap::$bagHideItemSubType)){
                continue;
            }

            // 如果为过期的道具，直接删除
            if(!empty($staticItemInfo['validity_time']) && $staticItemInfo['validity_time'] <= $time) {
                //删除背包道具
                Redis('PlayerBag')->deleteItem($this->uid, $itemId);
                continue;
            }

            if($flag){
                return 1;
            }

            $itemInfo = tt_get_item_info($staticItemInfo);
            $itemInfo["validity_time"] = $staticItemInfo["validity_time"];
            $itemInfo['trade_info'] = array();
            if(!empty($itemInfo['trade_start_time']) && !empty($itemInfo['trade_reward'])) {
                $itemInfo['trade_info'] = tt_get_view_rewards($itemInfo['trade_reward']);
            }

            $list[] = array(
                'item_id' => $itemId,
                'item_info' => $itemInfo,
                'sort' => $sort,
                'num' => $bagInfo['num'],
                'add_time' => (int)$bagInfo['add_time'],
                'can_back' => $staticItemInfo["back_price"] > 0 ? 1 : 0,
            );
        }
        if($flag){
            return 0;
        }


        $bagViewTime = 0;
        if(!empty($pageType)) {
            //获取红点
            $playerFlagInfo = M('User_Flag')->getPlayerFlag($this->uid, ['bag']);
            //更新红点
            $playerFlagInfo['bag'][$pageType] = 0;
            M('User_Flag')->triggerSetFlag(array('bag' => $playerFlagInfo['bag']));

            //上一次浏览背包时间
            $playerFlagTimeInfo = Redis('Flag')->getPlayerFlagTime($this->uid, ['bag_view_time']);
            $bagViewTime = (int)$playerFlagTimeInfo['bag_view_time'];
            Redis('Flag')->setPlayerFlagTime($this->uid, ['bag_view_time' => $time], $this->playerExpireTime);
        }

        $playerResource = Redis('Resource')->getById($this->uid, array('credit'));
        $itemTypeList = Static_Data::getAllItemType();
        $result = array(
            'list' => $list,
            'credit' => $playerResource["credit"] ?: 0,
            'type_list' => $itemTypeList,
            'bag_view_time' => $bagViewTime,
        );

        return $result;
    }

    /**
     * [getBagFeatureList 获取特性背包列表]
     * @param $qualitys 品质[201,301]
     * @return array
     * @Time: 2026/6/9   13:49
     */
    public function getBagFeatureList($qualitys){
        $list = [];
        $playerBagFeatureIds = Redis('Feature')->getPlayerBagFeatureList($this->uid);
        if(!empty($playerBagFeatureIds)){
            $playerBagFeatureList = Redis('Feature')->pipePlayerBagFeatureList($playerBagFeatureIds, ['player_id', 'feature_id', 'swallow_time', 'feature_attr_ids', 'stage_level']);
            foreach ($playerBagFeatureList as $idx=> $playerBagFeatureInfo){
                if($playerBagFeatureInfo['player_id'] != $this->uid || !empty($playerBagFeatureInfo['swallow_time'])){
                    continue;
                }
                $featureRow = Static_Data::getCardFeatureRow($playerBagFeatureInfo['feature_id']);
                if(!empty($qualitys) && !in_array($featureRow['quality'], $qualitys)){
                    continue;
                }
                $featureMatchBuffRow = Static_Data::getCardFeatureMatchBuffRow($featureRow['match_buff'], $playerBagFeatureInfo['stage_level']);
                $featureStageLevelRow = Static_Data::getCardFeatureQualityStageLevelRow($featureRow['quality'], $playerBagFeatureInfo['stage_level']);
                $tmp = [
                    'player_feature_bag_id' => $playerBagFeatureIds[$idx],
                    'feature_id' => $playerBagFeatureInfo['feature_id'],
                    'feature_quality' => $featureRow['quality'],
                    'feature_attr_ids' => !empty($playerBagFeatureInfo['feature_attr_ids']) ? json_decode($playerBagFeatureInfo['feature_attr_ids'], true) : [],
                    'stage_level' => $playerBagFeatureInfo['stage_level'],
                    'rate' => $featureMatchBuffRow['rate']??0,
                    'buff_ids' => $featureMatchBuffRow['buff_ids']??'',
                    'intro' => $featureMatchBuffRow['intro']??'',
                ];
                unset($featureStageLevelRow['id']);
                $list[] = array_merge($tmp, $featureStageLevelRow);
            }
        }
        return $list;
    }

    /**
     * 使用道具
     * @param $itemId
     * @param $num
     * @return array
     * @throws Exception
     */
    public function useItem($itemId, $num, $extraArg = null) {
        $this->addLock();

        $staticItemInfo = Static_Data::getItemInfo($itemId);
        if(!empty($staticItemInfo['limit_use']) && $num > $staticItemInfo['limit_use']) {
            E(Constant_Status::BAG_MAX_LIMIT_UES_NUM);
        }

        $hasNum = M('User_PlayerBag')->getItemNum($itemId);
        if($hasNum < $num) {
            //道具不足
            M('Common_ErrorResult')->setErrorResult([$staticItemInfo['name']]);
            E(Constant_Status::ITEM_NOT_ENOUGH);
        }

        $exchange = array();
        if(empty(M('User_PlayerBag')->canUseItem($staticItemInfo))) {
            E(Constant_Status::PARAM_ERROR);
        }
        $useResult = array();

        //球队保卫宝箱开启积分
        $boxScore = 0;
        switch($staticItemInfo['type']) {
            case Constant_Param::ITEM_TYPE_EXCHANGE:
                if($staticItemInfo['sub_type'] == Constant_Param::ITEM_SUBTYPE_STAGE_POWER){//征程恢复体力道具(消耗道具给另外的道具)
                    if(empty($staticItemInfo['args'])){
                        E(Constant_Status::CONFIG_ERROR);
                    }
                    $args = json_decode($staticItemInfo['args'], true);
                    foreach ($args as $tmpItemId => $tmpItemNUm){
                        tt_reward_to_exchange([[Constant_Param::AWARD_TYPE_ITEM, $tmpItemId, $tmpItemNUm]], $exchange, $num);
                    }
                }
                break;
            case Constant_Param::ITEM_TYPE_TACTICS_EXP:
                if(empty($extraArg)){
                    E(Constant_Status::PARAM_ERROR);
                }
                //$useResult = M('User_Tactics')->userTacticsExpItem($itemId , $extraArg , $num, 0);
                break;
            case Constant_Param::ITEM_TYPE_HEAD_FRAME:
                if($staticItemInfo['args']) {
                    $useResult = M('User_Frame')->createPlayerHeadFrame($itemId, $this->uid, $num);
                }
                break;
            case Constant_Param::ITEM_TYPE_BOSS_PERSONAL_ENERGY:
            case Constant_Param::ITEM_TYPE_COACH_BOSS_PERSONAL_ENERGY:
                $useResult = M('User_BossPersonal')->userBossPersonalEnergyItem($itemId, $num);
                break;

            case Constant_Param::ITEM_TYPE_TREASURE:
                //附加比率
                $appendRatio = 0;
                //宝箱子类型是7005
                if($staticItemInfo['sub_type'] == Constant_Param::ITEM_SUB_TYPE_TEAM_DEFENSE) {
                    if(empty($extraArg) || $num > 1){//一次只允许开一个
                        E(Constant_Status::PARAM_ERROR);
                    }
                    //计算开启数量，计算积分
                    $boxScore = M('User_ActivityTeamDefense')->setTeamDefenseScore($itemId, $num, $extraArg);

                }
                //征程训练包
                if($staticItemInfo['sub_type'] == Constant_Param::ITEM_SUB_TYPE_STAGE_TRAIN_BOX) {
                    //计算积分
                    list($currAddScore, $appendRatio) = M('User_Stage')->setBoxScore($staticItemInfo, $num);

                    //更新红点
                    //M('User_Flag')->triggerFlag($this->uid, 'stage');
                    //开启任意技能包
                    M('Common_Tracer')->activity([
                        Constant_Param::ACTIVITY_OPEN_SKILL_PACK => $num,
                    ], $this->uid, tt_time());
                }
                //随机卡牌
                if($staticItemInfo['sub_type'] == Constant_Param::ITEM_SUB_TYPE_RANDOM_CARD) {
                    if((int)$staticItemInfo['args'] > $num || empty($staticItemInfo['args'])){
                        E(Constant_Status::ITEM_NOT_ENOUGH);
                    }
                    //次数
                    $useNum = intval($num/(int)$staticItemInfo['args']);
                    if($num <=0 ){
                        E(Constant_Status::ITEM_NOT_ENOUGH);
                    }
                    $this->drop($staticItemInfo, $useNum, $exchange, $appendRatio);
                    //实际消耗的数量
                    $num = $useNum*(int)$staticItemInfo['args'];
                    break;
                }

                $this->drop($staticItemInfo, $num, $exchange, $appendRatio);
                break;
            case Constant_Param::ITEM_TYPE_PACKAGE: // 自选包
                // $extraArg [item_package_id: 选择次数,...]
                if (empty($extraArg) && !is_array($extraArg)) { // 参数判断
                    E(Constant_Status::PARAM_ERROR);
                }
                $extraNum = array_sum($extraArg);
                if($extraNum != $num) {
                    E(Constant_Status::PARAM_ERROR);
                }
                $this->dealBagPackageItem($exchange, $itemId, $extraArg);
                break;
            case Constant_Param::ITEM_TYPE_STAGE_ON_HOOK://征程挂机奖励
                //小时|资源类型（多个逗号分割）
                if($staticItemInfo['args']) {
                    M('User_Stage')->useItemStageOnHook($itemId, $this->uid, $num, $exchange);
                }
                break;
            case Constant_Param::ITEM_TYPE_STADIUM://球馆进度资源道具
                //资源,数量|资源,数量
                if($staticItemInfo['args']){
                    M('User_Stadium')->useStadiumItemResource($itemId, $num, $exchange);
                }
                break;
            case Constant_Param::ITEM_TYPE_CARD_SKIN://球员卡牌皮肤
                if(empty($staticItemInfo['args'])){
                    E(Constant_Status::CONFIG_ERROR);
                }
                M('User_CardSkin')->addCardSkin($staticItemInfo, $exchange, false, $num);
                break;
            case Constant_Param::ITEM_TYPE_CARD_TRAIN_SPEED:
                //玩家卡牌id
                if(empty($extraArg)){
                    E(Constant_Status::PARAM_ERROR);
                }
                //球员专精训练加速道具
                $useResult = M('User_CardTrain')->expediteProficientTrain($extraArg, Constant_Param::COMMON_CARD_TYPE, $itemId, $num);
                break;
            default:
                E(Constant_Status::PARAM_ERROR);
        }

        //消耗使用的道具
        tt_cost_to_exchange(array(array(Constant_Param::AWARD_TYPE_ITEM, $itemId, $num)), $exchange);

        //使用道具
        M('Common_Tracer')->trace(Model_Common_Tracer::UES_ITEM_TYPE, $this->uid, $num, $itemId);

        $exchangeResult = M('User_Player')->exchange($exchange);

        $result = array(
            'exchange' => $exchangeResult,
            'use_result'=>$useResult,
            'box_score' => $boxScore,
        );
        return $result;
    }

    /**
     * 处理背包自选包道具
     * @param $exchange
     * @param $itemId
     * @param array $packageItem {item_package_id: 选择次数,...}
     * @return int
     * @throws Exception
     */
    function dealBagPackageItem(&$exchange, $itemId, $packageItem) {
        foreach ($packageItem as $id => $selCount) {
            $packageItemInfo = Static_Data::getItemPackage($id);
            if (empty($packageItemInfo)) {
                E(Constant_Status::PARAM_ERROR);
            }
            if ($packageItemInfo['parent_item_id'] != $itemId) {
                E(Constant_Status::PARAM_ERROR);
            }
            if (empty($packageItemInfo['state'])) {
                E(Constant_Status::ACTIVITY_NOT_REWARD);
            }

            $num = (int)($packageItemInfo['num'] * $selCount);
            switch ($packageItemInfo['type']) {
                case Constant_Param::AWARD_TYPE_ITEM:
                    if (!isset($exchange['items'][$packageItemInfo['item_id']])) {
                        $exchange['items'][$packageItemInfo['item_id']] = 0;
                    }
                    $exchange['items'][$packageItemInfo['item_id']] += $num;
                    break;
                case Constant_Param::AWARD_TYPE_CARD:
                    if(!isset($exchange['cards'][$packageItemInfo['item_id']])) {
                        $exchange['cards'][$packageItemInfo["item_id"]] = 0;
                    }
                    $exchange['cards'][$packageItemInfo["item_id"]] += $num;
                    break;
                case Constant_Param::AWARD_TYPE_COACH_CARD:
                    if(!isset($exchange['coach_cards'][$packageItemInfo['item_id']])) {
                        $exchange['coach_cards'][$packageItemInfo['item_id']] = 0;
                    }
                    $exchange['coach_cards'][$packageItemInfo['item_id']] += $num;
                    break;
                case Constant_Param::AWARD_TYPE_COACH_BADGE:
                    if(!isset($exchange['coach_badge'][$packageItemInfo['item_id']])) {
                        $exchange['coach_badge'][$packageItemInfo["item_id"]] = 0;
                    }
                    $exchange['coach_badge'][$packageItemInfo["item_id"]] += $num;
                    break;
                case Constant_Param::AWARD_TYPE_COACH_BADGE_PIECE:
                    if(!isset($exchange['coach_badge_pieces'][$packageItemInfo['item_id']])) {
                        $exchange['coach_badge_pieces'][$packageItemInfo['item_id']] = 0;
                    }
                    $exchange['coach_badge_pieces'][$packageItemInfo['item_id']] += $num;
                    break;
                default:
                    $resourceType = Constant_HashMap::$resourceDes[$packageItemInfo['type']];
                    if (!isset($exchange['resource'][$resourceType])) {
                        $exchange['resource'][$resourceType] = 0;
                    }
                    $exchange['resource'][$resourceType] += $num;
                    break;
            }
        }
        return true;
    }

    /**
     * 是否可使用道具
     * @param $staticItemInfo
     * @return bool
     */
    private function canUseItem($staticItemInfo) {
        if(in_array($staticItemInfo['type'], array(
            Constant_Param::ITEM_TYPE_TREASURE,
            Constant_Param::ITEM_TYPE_TACTICS_EXP,
            Constant_Param::ITEM_TYPE_PACKAGE,
            Constant_Param::ITEM_TYPE_BOSS_PERSONAL_ENERGY,
            Constant_Param::ITEM_TYPE_COACH_BOSS_PERSONAL_ENERGY,
            Constant_Param::ITEM_TYPE_STAGE_ON_HOOK,
            Constant_Param::ITEM_TYPE_STADIUM,
            Constant_Param::ITEM_TYPE_CARD_SKIN,
            Constant_Param::ITEM_TYPE_CARD_TRAIN_SPEED,
        ))) {
            return true;
        }

        return false;
    }

    /**
     * 红点道具类型
     * @param $staticItemInfo
     * @return bool
     */
    private function canFlagItem($staticItemInfo) {
        if(in_array($staticItemInfo['type'], array(
            Constant_Param::ITEM_TYPE_PACKAGE,
        ))) {
            return true;
        }

        return false;
    }

    /**
     * 掉落
     * @param $dropId
     * @param $bingo //手气值
     * @param $exchange
     * @param $times //道具配置的宝箱数
     * @param $appendRatio int|float 附加比率(仅针对资源)
     * @return mixed
     * @throws Exception
     */
    private function _drop($dropId, $bingo, &$exchange, $times = 1, $appendRatio=0) {
        $dropBases = Static_Data::getDropBases($dropId);
        if(empty($dropBases)) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $weights = array();
        $rareWeights = array();
        foreach($dropBases as $key => $dropBase) {
            $weights[$key] = $dropBase['weight'];
            if ($dropBase["rare_weight"] > 0) {
                $rareWeights[$key] = $dropBase["rare_weight"];
            }
        }
        $bingoFlag = !empty($bingo);
        if (empty($rareWeights)) { // 无稀有，则roll全部
            $bingoFlag = false;
        }
        $userBingo = 0;
        if ($bingoFlag) {
            if (!isset($this->_bingoTemp[$dropId])) {
                $playerBingoInfo = Redis('PlayerBag')->getDrop($this->uid, $dropId, ['bingo']);
                $this->_bingoTemp[$dropId] = (int)$playerBingoInfo['bingo'];
            }
            $userBingo = $this->_bingoTemp[$dropId];
        }
        if ($bingoFlag && ++$userBingo >= $bingo) { // 稀有掉落
            $chosen = tt_random_by_weight($rareWeights, 1);
        } else {
            $chosen = tt_random_by_weight($weights, 1);
        }
        $dropBase = $dropBases[$chosen];
        if ($bingoFlag) {
            if ($dropBase["rare_weight"] > 0) { // 中稀有，手气值置0
                $userBingo = 0;
            }
            $this->_bingoTemp[$dropId] = $userBingo;
        }
        switch ($dropBase['award_type']) {
            case Constant_Param::AWARD_TYPE_ITEM:
                if(!isset($exchange['items'][$dropBase['award_id']])) {
                    $exchange['items'][$dropBase['award_id']] = 0;
                }
                $exchange['items'][$dropBase['award_id']] += $dropBase['award_num'] * $times;
                break;
            case Constant_Param::AWARD_TYPE_CARD:
                if(!isset($exchange['cards'][$dropBase["award_id"]])) {
                    $exchange['cards'][$dropBase["award_id"]] = 0;
                }
                $exchange['cards'][$dropBase["award_id"]] += $dropBase['award_num'] * $times;
                break;
            case Constant_Param::AWARD_TYPE_COACH_CARD:
                if(!isset($exchange['coach_cards'][$dropBase["award_id"]])) {
                    $exchange['coach_cards'][$dropBase["award_id"]] = 0;
                }
                $exchange['coach_cards'][$dropBase["award_id"]] += $dropBase['award_num'] * $times;
                break;
            case Constant_Param::AWARD_TYPE_COACH_BADGE:
                if(!isset($exchange['coach_badge'][$dropBase["award_id"]])) {
                    $exchange['coach_badge'][$dropBase["award_id"]] = 0;
                }
                $exchange['coach_badge'][$dropBase["award_id"]] += $dropBase['award_num'] * $times;
                break;
            case Constant_Param::AWARD_TYPE_COACH_BADGE_PIECE:
                if(!isset($exchange['coach_badge_pieces'][$dropBase["award_id"]])) {
                    $exchange['coach_badge_pieces'][$dropBase["award_id"]] = 0;
                }
                $exchange['coach_badge_pieces'][$dropBase["award_id"]] += $dropBase['award_num'] * $times;
                break;
            default:
                if (!empty($dropBase['award_type'])){
                    //附加比率
                    if (!empty($appendRatio) && !empty($dropBase['is_append']) && !empty(Constant_HashMap::$resourceDes[$dropBase['award_type']])){
                        $dropBase['award_num'] = intval($dropBase['award_num'] * $appendRatio);
                    }

                    $resource = Constant_HashMap::$resourceDes[$dropBase['award_type']];
                    if(!isset($exchange['resource'][$resource])) {
                        $exchange['resource'][$resource] = 0;
                    }
                    $exchange['resource'][$resource] += $dropBase['award_num'] * $times;
                }
                break;
        }

        if (!empty($dropBase['reward_detail_id'])) {
            $rewardDetailInfo =  Static_Data::getRewardDetailInfo($dropBase['reward_detail_id']);
            if(isset($rewardDetailInfo['awards']) && $rewardDetailInfo['awards']) {
                //附加比率
                if (!empty($appendRatio) && !empty($dropBase['is_append'])){
                    foreach ($rewardDetailInfo['awards'] as &$awardValue){
                        //仅针对资源附加
                        if (!empty(Constant_HashMap::$resourceDes[$awardValue[0]])){
                            $awardValue['2'] = intval($awardValue['2'] * $appendRatio);
                        }
                    }
                }
                tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange, $times);
            }
        }

        return $dropBase;
    }

    /**
     * 添加到卡牌背包
     * @param $cards
     * @return array
     */
    public function addCards($cards, &$feature) {
        $result = [];
        foreach ($cards as $cardId => $num) {
            $addResult = M('User_Cards')->addPlayerCards($cardId, $num);
            if(!empty($addResult['feature_attr_ids'])){//特性
                if(!is_array($addResult['player_cards_id'])){
                    $addResult['player_cards_id'] = [$addResult['player_cards_id']];
                    $addResult['feature_attr_ids'] = [$addResult['feature_attr_ids']];
                }
                foreach ($addResult['player_cards_id'] as $idx => $playerCardId){
                    $result[$playerCardId] = $cardId;
                    $cardRow = Static_Data::getCardInfo($cardId);
                    if($cardRow['is_feature']){
                        $feature[$playerCardId] = [['feature_id'=>$cardRow['default_feature'], 'level'=>0, 'stage_level'=>0, 'pos'=>1, 'feature_attr_ids'=>json_encode($addResult['feature_attr_ids'][$idx])]];
                    }
                    //卡牌获取日志
                    M('Common_Tracer')->trace(Model_Common_Tracer::ADD_RESOURCE + Constant_Param::AWARD_TYPE_CARD, $this->uid, 1, $cardId, [$playerCardId]);
                }
                //更新卡牌战力：特性卡有默认属性加成，需要更新卡牌面板
                Redis('Cards')->triggerUpPlayerCardAbility($this->uid, $addResult['player_cards_id']);
            }else{
                if ($addResult['card_num']) {
                    $result[$addResult['player_cards_id']] = $cardId;
                    //卡牌获取日志
                    M('Common_Tracer')->trace(Model_Common_Tracer::ADD_RESOURCE + Constant_Param::AWARD_TYPE_CARD, $this->uid, $addResult['card_num'], $cardId, [$addResult['player_cards_id']]);
                }
            }
        }
        M('User_Cards')->afterAddPlayerCards($cards);
        return $result;
    }

    /**
     * 添加教练卡牌
     * @param $cards
     * @param $pieceResult
     * @return array
     */
    public function addCoachCards($cards, &$pieceResult) {
        $result = [];
        foreach ($cards as $cardId => $num) {
            $addResult = M('User_CoachCards')->addPlayerCardsOrPiece($cardId, $num, 0, 0);
            if ($addResult['card_num']) {
                $result[$addResult['player_cards_id']] = $cardId;
                //卡牌获取日志
                M('Common_Tracer')->trace(Model_Common_Tracer::ADD_RESOURCE + Constant_Param::AWARD_TYPE_COACH_CARD, $this->uid, $addResult['card_num'], $cardId, [$addResult['player_cards_id']]);
            }
            if(!empty($addResult['piece_num'])){
                if(!isset($pieceResult[$cardId])){
                    $pieceResult[$cardId] = 0;
                }
            }
        }
        M('User_CoachCards')->afterAddPlayerCards($cards);
        return $result;
    }


    /**
     * [addTitles 添加称号]
     * @param $titles
     * @Author: Lvzhaoxing
     * @Time: 2023/8/24   10:36
     */
    public function addTitles($titles, $staticItems){
        foreach ($titles as $itemId => $num) {
            $staticItem = $staticItems[$itemId];
            if($staticItem['type'] == Constant_Param::ITEM_TYPE_TITLE){
                $titleIds = explode('|', $staticItem['args']);
                foreach ($titleIds as $titleId){
                    M('User_Title')->addBuyTitle($titleId, $num);
                }
            }

        }
    }

    /**
     * @desc 添加技能
     * @param $skills
     * @param $staticItems
     * @return array
     */
    public function addSkills($skills, $staticItems){

        $itemSubBuffRes = array();

        foreach ($skills as $itemId => $num) {
            $staticItem = $staticItems[$itemId];
            $itemSubBuffRes[$itemId] = M('User_Skill')->addSkill($staticItem['args'], $num);
        }

        return $itemSubBuffRes;
    }

    /**
     * @desc 添加球队皮肤
     * @param $addTeamSkins
     */
    public function addTeamSkins($addTeamSkins){
        foreach ($addTeamSkins as $teamSkinId => $num) {
            M('User_TeamSkin')->addTeamSkin($teamSkinId);
        }
    }

    /**
     * 获得背包道具自选列表
     * @param $itemId
     * @param $num
     * @return mixed
     * @throws Exception
     */
    public function getBagSelfSel($itemId, $num) {
        $playerId = $this->uid;
        $playerBag = Redis('PlayerBag')->getBagInfo($playerId, $itemId);
        if ($playerBag["num"] < $num) {
            E(Constant_Status::PARAM_ERROR);
        }
        $item = Static_Data::getItemInfo($itemId);
        if ($item["type"] != Constant_Param::ITEM_TYPE_PACKAGE) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_getItemPackageInfo($itemId);
        return $result;
    }

    /**
     * 根据道具获得自选包详情
     * @param $itemId
     * @return array
     * @throws Exception
     */
    public function _getItemPackageInfo($itemId) {
        $packageList = [];
        $list = Static_Data::getItemPackageList($itemId);

        foreach ($list as $k => $info) {
            $v = Static_Data::getItemPackage($info["id"]);
            if (empty($v["state"])) {
                continue;
            }

            $packageInfo = [
                "id" => $info["id"],
                "parent_item_id" => $v["parent_item_id"],
                "type" => $v["type"],
                "item_id" => $v["item_id"],
                "title" => $v["title"],
                "skin_info" => [],
                "card_id" => 0,
                "coach_card_id" => 0,
                "num" => $v['num']
            ];

            if ($v["type"] == Constant_Param::AWARD_TYPE_ITEM) { // 道具
                $item = Static_Data::getItemInfo($v["item_id"]);
                if (empty($item)) {
                    continue;
                }
                $packageInfo['item_type'] = $item["type"];
                $packageInfo['item_quality'] = $item["quality"];
                $packageInfo['item_icon'] = $item["icon"];
                $packageInfo['item_name'] = $item["name"];
                $packageInfo['item_intro'] = $item["intro"];
                switch ($item["type"]) {
                    case Constant_Param::ITEM_TYPE_CARD:
                    case Constant_Param::ITEM_TYPE_CARD_PIECE:
                        $packageInfo['card_id'] = $item["args"];
                        break;
                    case Constant_Param::ITEM_TYPE_CARD_SKIN:
                        list($skinId) = explode('|', $item['args']);
                        $skinInfo = Static_Data::getCardSkin($skinId);
                        $skinInfo['type'] = Static_Data::getCardSkinType($skinInfo['type']);
                        $packageInfo["skin_info"] = $skinInfo;
                        break;
                    case Constant_Param::ITEM_TYPE_COACH_CARD:
                        $packageInfo['coach_card_id'] = $item["args"];
                        break;
                    case Constant_Param::ITEM_TYPE_CARD_SKILL:
                        $packageInfo['skill_id'] = $item["args"];
                        break;
                    case Constant_Param::ITEM_TYPE_TITLE:
                        $packageInfo['title_id'] = $item["args"];
                        break;
                }
            } elseif ($v["type"] == Constant_Param::AWARD_TYPE_CARD) {
                $packageInfo["card_id"] = $v["item_id"];
                //是否拥有过
                $playerCardGroupInfo = Redis('CardGroup')->getPlayerCardGroupInfo($this->uid, $packageInfo["card_id"]);
                $packageInfo["is_have"] = !empty($playerCardGroupInfo['create_time']) ? 1 : 0;
            } elseif ($v["type"] == Constant_Param::AWARD_TYPE_COACH_CARD) {
                $packageInfo["coach_card_id"] = $v["item_id"];
                //是否拥有过
                $playerCardGroupInfo = Redis('CoachCardGroup')->getPlayerCoachCardGroupInfo($this->uid, $packageInfo["coach_card_id"]);
                $packageInfo["is_have"] = !empty($playerCardGroupInfo['create_time']) ? 1 : 0;
            } elseif ($v["type"] == Constant_Param::AWARD_TYPE_COACH_BADGE) {
                $packageInfo["coach_badge"] = $v["item_id"];
            }


            $packageList[] = $packageInfo;
        }

        return $packageList;
    }

    /**
     * 获取掉落信息
     * @param $staticItemInfo
     * @param $num
     * @param $exchange
     * @param $appendRatio int|float 附加比率
     * @throws Exception
     */
    public function drop($staticItemInfo, $num, &$exchange, $appendRatio=0) {
        if(empty($staticItemInfo['drop_ids'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $this->_bingoTemp = null;
        $drops = explode('|', $staticItemInfo['drop_ids']);
        for($i = 0; $i < $num; $i++) {
            foreach($drops as $drop) {
                $ary = explode(':', $drop);
                $dropId = $ary[0];
                $times = $ary[1];
                $bingo = empty($ary[2]) ? 0 : $ary[2];
                $this->_drop($dropId, $bingo, $exchange, $times, $appendRatio);
            }
        }
        if (!empty($this->_bingoTemp) && is_array($this->_bingoTemp)) {
            foreach ($this->_bingoTemp as $dropId => $userBingo) {
                Redis('PlayerBag')->setDrop($this->uid, $dropId, array('bingo' => $userBingo), $this->playerExpireTime);
            }
        }
        $this->_bingoTemp = null;
    }

    /**
     * 添加皮肤
     * @param $items
     * @param $staticItems
     * @param $addItems
     * @param $exchange
     * @return array
     */
    public function addCardSkins($items, $staticItems, &$addItems, &$exchange) {
        M('User_CardSkin')->resetHaveList();
        $result = array();
        $skinItemList = array();
        $skinList = array();
        foreach($items as $itemId => $num) {
            if (empty($itemId) || empty($num)) {
                continue;
            }
            $staticItem = $staticItems[$itemId];
            if (empty($staticItem) || $staticItem['type'] != Constant_Param::ITEM_TYPE_CARD_SKIN) {
                continue;
            }

            $result[$itemId] = array('item_id' => $itemId, 'type' => $staticItem['type'], 'sub_type' => $staticItem['sub_type'], 'name' => $staticItem['name'], 'num' => $num, 'icon' => C('ITEM.ICON_URL') . $staticItem['icon']);
            list($skinId, $day) = explode('|', $staticItem['args']);
            if(!isset($skinList[$skinId][$day])) {
                $skinList[$skinId][$day] = 0;
            }
            $skinList[$skinId][$day] += $num;
            $skinItemList[$skinId][$day] = $itemId;
        }

        //优先添加永久皮肤
        foreach ($skinList as $skinId => $dayList) {
            ksort($dayList);
            foreach ($dayList as $day => $num) {
                $itemId = $skinItemList[$skinId][$day];
                $staticItem = $staticItems[$itemId];
                for($i = 0; $i < $num; $i++) {
                    $checkResult = M('User_CardSkin')->addCardSkin($staticItem, $exchange, true);
                    if($checkResult) {
                        $this->addUseItem($staticItem, 1);
                    } else {
                        if(!isset($addItems[$itemId])) {
                            $addItems[$itemId] = 0;
                        }
                        $addItems[$itemId]++;
                    }
                }
            }
        }
        return $result;
    }

    /**
     * 玩家回收或丢弃道具
     * @param $itemId
     * @return array[]
     * @throws Exception
     */
    public function tradeItem($itemId) {
        $this->addLock();

        $staticItemInfo = Static_Data::getItemInfo($itemId);
        if(empty($staticItemInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        if(empty($staticItemInfo['trade_start_time'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        if($staticItemInfo['trade_start_time'] > $nowTime) {
            E(Constant_Status::ITEM_NO_EXPIRE);
        }

        $bagInfo = Redis('PlayerBag')->getBagInfo($this->uid, $itemId);

        if(empty($bagInfo) || empty($bagInfo['num'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $exchangeResult = array();
        if(!empty($staticItemInfo['trade_reward'])) {
            //消耗资源
            $exchange = array();
            tt_reward_to_exchange(json_decode($staticItemInfo['trade_reward'], true), $exchange, $bagInfo['num']);
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        Redis('PlayerBag')->setBagInfo($this->uid, $itemId, array('update_time' => $nowTime), $this->playerExpireTime);
        Redis('PlayerBag')->reduceNum($this->uid, $itemId, $bagInfo['num'], $this->playerExpireTime);

        //道具消耗日志
        M('Common_Tracer')->trace(Model_Common_Tracer::TRADE_ITEM_TYPE, $this->uid, $bagInfo['num'], $itemId);

        return array(
            'exchange' => $exchangeResult,
        );
    }

    /**
     * 重置玩家背包排序，根据sort
     * @return bool
     * @throws Exception
     */
    public function resetPlayerBagSortList($playerInfo) {
        //设置的截至更新时间
        $endTime = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BAG_SORT);
        if($playerInfo['login_time'] > $endTime) {
            return false;
        }
        $bagList = Redis('PlayerBag')->getItemSortList($this->uid);
        if(empty($bagList)) {
           return false;
        }
        foreach ($bagList as $itemId) {
            $staticItemInfo = Static_Data::getItemInfo($itemId);
            Redis('PlayerBag')->addSort($this->uid, $itemId, $staticItemInfo['sort'], $this->playerExpireTime);
        }
        return true;
    }

    /**
     * 钻石抵扣(确认需要钻石抵扣的功能才调用)
     * @param $costItemId
     * @param $costNum
     * @param $itemToDiamondRatio
     * @param $exchange
     */
    public function diamondDeduction($costItemId, $costNum, $itemToDiamondRatio, &$exchange) {
        $staticCostItemInfo = Static_Data::getItemInfo($costItemId);
        $hasItemNum = M('User_PlayerBag')->getItemNum($costItemId);
        //道具不足，需要抵扣钻石
        if ($hasItemNum < $costNum) {
            //道具不足时,需要抵扣钻石数量
            $itemDiamondNum = (int)(($costNum - $hasItemNum) * $itemToDiamondRatio);
            tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $itemDiamondNum]], $exchange);
            //道具消费活动(抵扣的部分也要计入消费道具)
            M('Common_Tracer')->activity(array(
                Constant_Param::ACTIVITY_ITEM_COST_TIMES => $costNum - $hasItemNum,
            ), $this->uid, tt_time(), array(
                Constant_Param::ACTIVITY_ITEM_COST_TIMES => $costItemId,
            ));
            $costNum = $hasItemNum;
        }

        if ($costNum) {
            tt_cost_to_exchange([[Constant_Param::AWARD_TYPE_ITEM, $costItemId, $costNum, 0, $staticCostItemInfo['batch_no']]], $exchange);
        }
    }


    /**
     * 玩家球衣碎片++
     * @param $pieces
     */
    public function addPlayerUniformPiece($pieces, &$pieceResult) {
        foreach ($pieces as $uniformId => $pieceNum) {
            M('User_Uniform')->addUniformPiece($uniformId, $pieceNum);
            //球员碎片获取日志
            M('Common_Tracer')->trace(Model_Common_Tracer::ADD_RESOURCE + Constant_Param::AWARD_TYPE_UNIFORM_PIECE, $this->uid, $pieceNum, $uniformId);
            $pieceResult[$uniformId] = $pieceNum;
        }
    }

    /**
     * 添加教练卡牌
     * @param $cards
     * @param $pieceResult
     * @return array
     */
    public function addCoachBadge($coachBadges) {
        $result = [];
        foreach ($coachBadges as $badgeId => $num) {
            $addResult = M('User_PlayerCoachBadge')->batchAdd($badgeId, $num);
            foreach ($addResult as $addBadgeInfo) {
                $result[$addBadgeInfo['id']] = $addBadgeInfo;
            }
        }
        return $result;
    }

    /**
     * 添加教练卡牌碎片
     * @param $pieces
     * @param $pieceResult
     * @throws Exception
     */
    public function addCoachBadgePieces($pieces, &$pieceResult) {
        foreach ($pieces as $badgeId => $pieceNum) {
            M('User_PlayerCoachBadge')->addCoachBadgePiece($badgeId, $pieceNum);
            if (!isset($pieceResult[$badgeId])) {
                $pieceResult[$badgeId] = 0;
            }
            $pieceResult[$badgeId] += $pieceNum;
            //徽章碎片获取日志
            M('Common_Tracer')->trace(Model_Common_Tracer::ADD_RESOURCE + Constant_Param::AWARD_TYPE_COACH_BADGE_PIECE, $this->uid, $pieceNum, $badgeId);
        }
    }

    /*
     * 购买道具
     */
    public function buyItem($type, $buyNum){
        $exchange = [];
        switch ($type){
            case 1://巅峰竞技场
                $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_PINNACLES_SPORTS, true);
                if(empty($config['buy_rate']) || empty($config['cost_item_id'])){//未配置
                    E(Constant_Status::CONFIG_ERROR);
                }
                //扣资源
                tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $config['buy_rate'] * $buyNum]], $exchange);
                //给道具
                tt_reward_to_exchange([[$config['cost_type'], $config['cost_item_id'], $buyNum]], $exchange);
                break;
            case 2://模拟战
                $simulateFightType = Static_CrossData::getSimulateFightType(Model_User_Simulate::SIMULATE_TYPE[0]);
                if(empty($simulateFightType['duct_diamond_num']) || empty($simulateFightType['cost_item_id'])){//未配置
                    E(Constant_Status::CONFIG_ERROR);
                }
                //扣资源
                tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $simulateFightType['duct_diamond_num'] * $buyNum]], $exchange);
                //给道具
                tt_reward_to_exchange([[100, $simulateFightType['cost_item_id'], $buyNum]], $exchange);
                break;
            case 3://天梯赛
                $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_LADDER, true);
                if(empty($config['challenge_buy_cost_num']) || empty($config['challenge_buy_cost_type'])){//未配置
                    E(Constant_Status::CONFIG_ERROR);
                }
                //扣资源
                tt_cost_to_exchange([[$config['challenge_buy_cost_type'], 0, $config['challenge_buy_cost_num'] * $buyNum]], $exchange);
                //给道具
                tt_reward_to_exchange([[$config['challenge_cost_type'], $config['challenge_cost_item'], $buyNum]], $exchange);
                break;
        }
        if(empty($exchange)){
            E(Constant_Status::PARAM_ERROR);
        }
        $exchangeResult = M('User_Player')->exchange($exchange);
        return ['exchange'=>$exchangeResult];
    }
}