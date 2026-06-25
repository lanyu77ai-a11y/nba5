<?php
//自选礼包
class Model_User_ActivityOptionalGift extends Model_User_Base {
    private $redis;
    //最大可选坑位
    const MAX_OPTIONAL_NUM = 5;

    public function __construct(){
        parent::__construct();
        $this->redis = Redis('ActivityOptionalGift');
    }

    /**
     * 自选礼包首页
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function optionalGiftIndex($activityId){
        $nowTime = tt_time();
        //判断活动是否合法
        $activityInfo = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_TYPE_OPTIONAL_GIFT);
        //活动批次号
        $activityBatchNo = date('Ymd', $activityInfo['start_time']);
        $optionalIds = Static_Data::getActivityGiftOptionalList($activityId);
        if(empty($optionalIds)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $list = array();
        foreach ($optionalIds as $optionalId){
            $staticOptional = Static_Data::getActivityGiftOptionalInfo($optionalId);
            if(empty($staticOptional['state'])){
                continue;
            }
            if ($staticOptional['start_time'] > $nowTime || ($staticOptional['end_time'] && $staticOptional['end_time'] < $nowTime)) {
                continue;
            }
            $adRow = [];
            if(!empty($staticOptional['ad_id'])){
                $adRow = M('User_Ad')->getAdRow($staticOptional['ad_id']);
                if(empty($adRow)){
                    continue;
                }
            }

            $staticOptional['ad_info'] = $adRow;

            //基础奖励
            $staticOptional["reward_list"] = array();
            if(!empty($staticOptional['reward'])){
                $rewardDetail = Static_Data::getRewardDetailInfo($staticOptional['reward']);
                $staticOptional["reward_list"] = tt_get_view_rewards($rewardDetail['awards']);
            }
            unset($staticOptional['reward']);

            list($optionalBatchNo) = $this->getOptionalBatchNo($activityInfo['reward_end_time'], $staticOptional['loop_type']);
            $playerOptionalGift = $this->redis->getPlayerOptionalGift($this->uid, $activityId, $activityBatchNo, $optionalId, $optionalBatchNo);
            $staticOptional['optional_list'] = array();
            $staticOptional['buy_num'] = !empty($playerOptionalGift['buy_num'])?$playerOptionalGift['buy_num']:0;
            //没有达到购买上限
            if(empty($staticOptional['limit_num']) || $staticOptional['buy_num'] < $staticOptional['limit_num']){
                for ($num = 1; $num <= self::MAX_OPTIONAL_NUM; $num++){
                    if(empty($staticOptional['optional_package_'.$num])){
                        continue;
                    }
                    $optionalRow = array(
                        'num'=>$num,
                        'select' =>array(),
                    );
                    if(!empty($staticOptional['optional_package_'.$num])){
                        if(!empty($playerOptionalGift['optional_reward_'.$num])){
                            $packageItemInfo = Static_Data::getItemPackage($playerOptionalGift['optional_reward_'.$num]);
                            $packageItem = array($packageItemInfo['type'], $packageItemInfo['item_id'], $packageItemInfo['num']);
                            $optionalRow['select'] = tt_get_view_reward($packageItem);
                        }
                    }
                    $staticOptional['optional_list'][] = $optionalRow;
                    unset($staticOptional['optional_package_'.$num]);
                }
            }
            if($staticOptional['buy_type'] == 0) {
                $staticOptional['init_price'] = M("User_Payment")->getInitPrice($staticOptional['init_price']);
                $staticOptional['price'] = M("User_Payment")->getInitPrice($staticOptional['price']);
            }
            $list[] = $staticOptional;
        }
        Redis("Player")->setPlayerCheckTime($this->uid, 'optional_gift_activity:'.$activityId, $nowTime, $this->playerExpireTime);
        //活动红点重置
        $lastCheckTime = Redis("Player")->getPlayerCheckTime($this->uid, 'optional_gift_activity:'.$activityId);
        if(empty($lastCheckTime)){
            M('User_Activity')->triggerFlag($activityInfo['type'], $activityInfo['id'], $activityInfo['pid'], $activityInfo['group']);
        }
        $result = array(
            'list' => $list,
        );
        return $result;
    }

    //获取单个礼包重置批次号
    public function getOptionalBatchNo($activityEndTime, $loopType){
        $optionalBatchNo = 0;
        $nowTime = tt_time();
        $expireSeconds = $activityEndTime + 86400 * 10 - $nowTime;
        //重置0否(1=日重置 2=周重置 3=月重置)
        if($loopType == 1){
            $optionalBatchNo = date("Ymd");
            $expireSeconds = 86400 * 3;
        }else if($loopType == 2){
            $optionalBatchNo = tt_monday_date_format() . "0";
            $expireSeconds = 86400 * 15;
        }else if($loopType == 3){
            $optionalBatchNo = date("Ym");
            $expireSeconds = 86400 * 60;
        }
        return array($optionalBatchNo, $expireSeconds);
    }

    /**
     * 获取可选礼包奖励列表
     * @param $optionalId
     * @param $num
     * @return array
     * @throws Exception
     */
    public function getOptionalGiftList($optionalId, $num){
        if(!tt_is_int($num) || $num <= 0){
            E(Constant_Status::PARAM_ERROR);
        }
        $staticOptional = Static_Data::getActivityGiftOptionalInfo($optionalId);
        if(empty($staticOptional['state']) || empty($staticOptional['activity_id'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        if ($staticOptional['start_time'] > $nowTime || ($staticOptional['end_time'] && $staticOptional['end_time'] < $nowTime)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $activityId = $staticOptional['activity_id'];
        //判断活动是否合法
        $activityInfo = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_TYPE_OPTIONAL_GIFT);
        //活动批次号
        $activityBatchNo = date('Ymd', $activityInfo['start_time']);
        $optionalIds = Static_Data::getActivityGiftOptionalList($activityId);
        if(empty($optionalIds) || !in_array($optionalId, $optionalIds)){
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($staticOptional['optional_package_'.$num])){
            E(Constant_Status::PARAM_ERROR);
        }
        list($optionalBatchNo) = $this->getOptionalBatchNo($activityInfo['reward_end_time'], $staticOptional['loop_type']);
        $playerOptionalGift = $this->redis->getPlayerOptionalGift($this->uid, $activityId, $activityBatchNo, $optionalId, $optionalBatchNo);

        $result = array(
            'list'=>M("User_PlayerBag")->_getItemPackageInfo($staticOptional['optional_package_'.$num]),
            'select_id'=>!empty($playerOptionalGift['optional_reward_'.$num])?$playerOptionalGift['optional_reward_'.$num]:0,
        );
        return $result;
    }

    /**
     * 选择奖励
     * @param $optionalId
     * @param $num
     * @param $selectId
     * @return array
     * @throws Exception
     */
    public function selectOptionalGift($optionalId, $selectIds){
        $this->addLock();
        if(empty($selectIds) || !is_array($selectIds)){
            E(Constant_Status::PARAM_ERROR);
        }
        $staticOptional = Static_Data::getActivityGiftOptionalInfo($optionalId);
        if(empty($staticOptional['state']) || empty($staticOptional['activity_id'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        if ($staticOptional['start_time'] > $nowTime || ($staticOptional['end_time'] && $staticOptional['end_time'] < $nowTime)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $activityId = $staticOptional['activity_id'];
        //判断活动是否合法
        $activityInfo = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_TYPE_OPTIONAL_GIFT);
        //活动批次号
        $activityBatchNo = date('Ymd', $activityInfo['start_time']);
        $optionalIds = Static_Data::getActivityGiftOptionalList($activityId);
        if(empty($optionalIds) || !in_array($optionalId, $optionalIds)){
            E(Constant_Status::PARAM_ERROR);
        }
        list($optionalBatchNo, $expireSeconds) = $this->getOptionalBatchNo($activityInfo['reward_end_time'], $staticOptional['loop_type']);
        $playerOptionalGift = $this->redis->getPlayerOptionalGift($this->uid, $activityId, $activityBatchNo, $optionalId, $optionalBatchNo);
        //已达到购买上限
        if(!empty($staticOptional['limit_num']) && !empty($playerOptionalGift['buy_num']) && $playerOptionalGift['buy_num'] >= $staticOptional['limit_num']){
            E(Constant_Status::STAGE_CHALLENGE_BUY_TIMES);
        }

        $updateArr = array();
        foreach ($selectIds as $num =>$selectId){
            if(!tt_is_int($num) || $num <= 0){
                E(Constant_Status::PARAM_ERROR);
            }
            if(empty($staticOptional['optional_package_'.$num])){
                E(Constant_Status::PARAM_ERROR);
            }
            //自选包道具id
            $itemId = $staticOptional['optional_package_'.$num];
            //不能重复选择
            if(!empty($playerOptionalGift['optional_reward_'.$num]) && $playerOptionalGift['optional_reward_'.$num] == $selectId){
            //    E(Constant_Status::TOWER_BUFF_IS_SELECTED);
            }
            $itemPackageInfo = Static_Data::getItemPackage($selectId);
            if(empty($itemPackageInfo['state']) || empty($itemPackageInfo['parent_item_id']) || $itemPackageInfo['parent_item_id'] != $itemId){
                E(Constant_Status::CARD_OPTIONAL_REWARD_ERROR);
            }
            if(!$this->checkItemPackage($itemId, $selectId)){
                E(Constant_Status::CARD_OPTIONAL_REWARD_ERROR);
            }
            $updateArr['optional_reward_'.$num] = $selectId;
        }

        //请先选择奖励
        if(empty($updateArr)){
            E(Constant_Status::CARD_OPTIONAL_REWARD_EMPTY);
        }
        $this->redis->setPlayerOptionalGift($this->uid, $activityId, $activityBatchNo, $optionalId, $optionalBatchNo, $updateArr, $expireSeconds);
        $result = array(
            'ids'=>$selectIds,
            'sec'=>$expireSeconds,
        );
        return $result;
    }

    private function checkItemPackage($itemId, $selectPackageId){
        $isAble = 0;
        $list = Static_Data::getItemPackageList($itemId);
        if(!empty($list)){
            foreach ($list as $row){
                if(!empty($row['id'])  && $row['id'] == $selectPackageId){
                    $isAble = 1;
                    break;
                }
            }
        }
        return $isAble;
    }

    /**
     * 购买自选礼包
     * @param $optionalId
     * @throws Exception
     */
    public function buyOptionalGift($optionalId){
        $this->addLock();
        $staticOptional = Static_Data::getActivityGiftOptionalInfo($optionalId);
        if(empty($staticOptional['state']) || empty($staticOptional['activity_id'])){
            E(Constant_Status::PARAM_ERROR);
        }
        if(!empty($staticOptional['ad_id'])){//广告的不能领直接发
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        if ($staticOptional['start_time'] > $nowTime || ($staticOptional['end_time'] && $staticOptional['end_time'] < $nowTime)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $activityId = $staticOptional['activity_id'];
        //判断活动是否合法
        $activityInfo = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_TYPE_OPTIONAL_GIFT);
        //活动批次号
        $activityBatchNo = date('Ymd', $activityInfo['start_time']);
        $optionalIds = Static_Data::getActivityGiftOptionalList($activityId);
        if(empty($optionalIds) || !in_array($optionalId, $optionalIds)){
            E(Constant_Status::PARAM_ERROR);
        }
        list($optionalBatchNo, $expireSeconds) = $this->getOptionalBatchNo($activityInfo['reward_end_time'], $staticOptional['loop_type']);
        $playerOptionalGift = $this->redis->getPlayerOptionalGift($this->uid, $activityId, $activityBatchNo, $optionalId, $optionalBatchNo);
        //已达到购买上限
        if(!empty($staticOptional['limit_num']) && !empty($playerOptionalGift['buy_num']) && $playerOptionalGift['buy_num'] >= $staticOptional['limit_num']){
            E(Constant_Status::STAGE_CHALLENGE_BUY_TIMES);
        }
        $extra = array();
        for ($chckNum = 1;$chckNum <= self::MAX_OPTIONAL_NUM; $chckNum ++){
            if(empty($staticOptional['optional_package_'.$chckNum])){
                continue;
            }
            if(empty($playerOptionalGift['optional_reward_'.$chckNum])){
                E(Constant_Status::CARD_OPTIONAL_REWARD_EMPTY);
            }
            $itemId = $staticOptional['optional_package_'.$chckNum];
            $selectId = $playerOptionalGift['optional_reward_'.$chckNum];
            $itemPackageInfo = Static_Data::getItemPackage($selectId);
            if(empty($itemPackageInfo['state']) || empty($itemPackageInfo['parent_item_id']) || $itemPackageInfo['parent_item_id'] != $itemId){
                E(Constant_Status::CARD_OPTIONAL_REWARD_ERROR);
            }
            if(!$this->checkItemPackage($itemId, $selectId)){
                E(Constant_Status::PARAM_ERROR);
            }
            $extra[] = $selectId;
        }

        $exchange = array();

        $totalCost = $staticOptional["price"] ;
        if (!empty($staticOptional["buy_type"])) { //资源购买
            tt_cost_to_exchange(array(array($staticOptional["buy_type"], 0, $totalCost)), $exchange);
            $result = $this->finishBuyOptionalGift($optionalId,  $exchange, 1);
        } else {
            if(!empty($staticOptional["price"])){
                $args = array(
                    'type' => Constant_Param::NON_TYPE_ACTIVITY_OPTIONAL_GIFT,
                    'type_id' => $activityId,
                    'payment_id' => $optionalId,
                    'num' => $totalCost,
                    'name' => $activityInfo['title']."_".$staticOptional['title'],
                    //购买礼包id及其数量
                    'extra' => json_encode($extra),
                );
                M("User_Payment")->setArgs($args);
                list($payOk, $result) = M('User_Player')->pay($exchange);
            }else{
                $result = $this->finishBuyOptionalGift($optionalId, $exchange, 1);
            }
        }
        return $result;
    }

    /**
     * 自选礼包购买成功
     * @param $optionalId
     * @param array $exchange
     * @return array
     * @throws Exception
     */
    public function finishBuyOptionalGift($optionalId, $exchange = array(), $isNotify = 0) {
        $staticOptional = Static_Data::getActivityGiftOptionalInfo($optionalId);
        if(empty($staticOptional['state']) || empty($staticOptional['activity_id'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        if ($staticOptional['start_time'] > $nowTime || ($staticOptional['end_time'] && $staticOptional['end_time'] < $nowTime)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $activityId = $staticOptional['activity_id'];
        //判断活动是否合法
        $activityInfo = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_TYPE_OPTIONAL_GIFT);
        //活动批次号
        $activityBatchNo = date('Ymd', $activityInfo['start_time']);
        $optionalIds = Static_Data::getActivityGiftOptionalList($activityId);
        if(empty($optionalIds) || !in_array($optionalId, $optionalIds)){
            E(Constant_Status::PARAM_ERROR);
        }
        list($optionalBatchNo, $expireSeconds) = $this->getOptionalBatchNo($activityInfo['reward_end_time'], $staticOptional['loop_type']);
        $playerOptionalGift = $this->redis->getPlayerOptionalGift($this->uid, $activityId, $activityBatchNo, $optionalId, $optionalBatchNo);
        if(empty($playerOptionalGift['buy_num'])){
            $playerOptionalGift['buy_num'] = 0;
        }
        //已达到购买上限
        if(!empty($staticOptional['limit_num']) &&  $playerOptionalGift['buy_num'] >= $staticOptional['limit_num']){
            E(Constant_Status::STAGE_CHALLENGE_BUY_TIMES);
        }
        if(!empty($staticOptional['reward'])){
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticOptional['reward']);
            tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        }
        $traceArgs = array();
        $updateArr = array();
        for ($chckNum = 1; $chckNum <= self::MAX_OPTIONAL_NUM; $chckNum ++){
            //购买成功后，清空本次所选奖励信息
            $updateArr['optional_reward_'.$chckNum] = 0;
            if(empty($staticOptional['optional_package_'.$chckNum])){
                continue;
            }
            if(empty($playerOptionalGift['optional_reward_'.$chckNum])){
                E(Constant_Status::CARD_OPTIONAL_REWARD_EMPTY);
            }
            $itemId = $staticOptional['optional_package_'.$chckNum];
            $selectId = $playerOptionalGift['optional_reward_'.$chckNum];
            $itemPackageInfo = Static_Data::getItemPackage($selectId);
            if(empty($itemPackageInfo['state']) || empty($itemPackageInfo['parent_item_id']) || $itemPackageInfo['parent_item_id'] != $itemId){
                E(Constant_Status::CARD_OPTIONAL_REWARD_ERROR);
            }
            if(!$this->checkItemPackage($itemId, $selectId)){
                E(Constant_Status::PARAM_ERROR);
            }
            $selectAward = array(array($itemPackageInfo['type'], $itemPackageInfo['item_id'], $itemPackageInfo['num']));
            tt_reward_to_exchange($selectAward, $exchange);
            $traceArgs[] = $selectId;
        }
        $exchangeResult = M('User_Player')->exchange($exchange, $isNotify);
        //已选奖励清空
        $this->redis->setPlayerOptionalGift($this->uid, $activityId, $activityBatchNo, $optionalId, $optionalBatchNo, $updateArr, $expireSeconds);
        //已购买数量+1
        $this->redis->hcrPlayerOptionalGift($this->uid, $activityId, $activityBatchNo, $optionalId, $optionalBatchNo, 'buy_num', 1);
        //Trace Log++
        M('Common_Tracer')->trace(Model_Common_Tracer::BUY_ACTIVITY_OPTIONAL_GIFT, $this->uid, $optionalId, $activityId, $traceArgs);
        //活动红点重置-免费
        if(empty($staticOptional["price"])){
            M('User_Activity')->triggerFlag($activityInfo['type'], $activityInfo['id'], $activityInfo['pid'], $activityInfo['group']);
        }
        $result = array(
            'exchange'=>$exchangeResult,
            'args'=>$traceArgs,
            'num'=>$playerOptionalGift['buy_num'] + 1,
        );
        return $result;
    }

    //红点
    public function getFlag($activityInfo){
        $activityId = $activityInfo['id'];
        //NEW
        $lastCheckTime = Redis("Player")->getPlayerCheckTime($this->uid, 'optional_gift_activity:'.$activityId);
        if(empty($lastCheckTime)){
            return 1;
        }
        //活动批次号
        $activityBatchNo = date('Ymd', $activityInfo['start_time']);
        //免费
        $nowTime = tt_time();
        $optionalIds = Static_Data::getActivityGiftOptionalList($activityId);
        foreach ($optionalIds as $optionalId){
            $staticOptional = Static_Data::getActivityGiftOptionalInfo($optionalId);
            if(empty($staticOptional['state'])){
                continue;
            }
            if ($staticOptional['start_time'] > $nowTime || ($staticOptional['end_time'] && $staticOptional['end_time'] < $nowTime)) {
                continue;
            }
            if(!empty($staticOptional['ad_id'])){
                $adRow = M('User_Ad')->getAdRow($staticOptional['ad_id']);
                if(empty($adRow)){
                    continue;
                }
            }
            list($optionalBatchNo) = $this->getOptionalBatchNo($activityInfo['reward_end_time'], $staticOptional['loop_type']);
            $playerOptionalGift = $this->redis->getPlayerOptionalGift($this->uid, $activityId, $activityBatchNo, $optionalId, $optionalBatchNo);
            if(empty($staticOptional['price']) && empty($playerOptionalGift['buy_num'])){
                return 1;
            }
        }
        //红点
        return M('User_Ad')->unWatchNum(Model_User_Ad::AD_TYPE_OPTIONAL_GIFT);
    }

    /*
     * 领取观影奖励
     */
    public function receiveAdReward($optionalId, $adId, $multiple, &$exchange){
        if(empty($multiple)){
            $multiple = 1;
        }
        $staticOptional = Static_Data::getActivityGiftOptionalInfo($optionalId);
        if(empty($staticOptional['state']) || empty($staticOptional['activity_id']) || $staticOptional['ad_id'] != $adId){
            E(Constant_Status::PARAM_ERROR);
        }

        $nowTime = tt_time();
        if ($staticOptional['start_time'] > $nowTime || ($staticOptional['end_time'] && $staticOptional['end_time'] < $nowTime)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $activityId = $staticOptional['activity_id'];
        //判断活动是否合法
        $activityInfo = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_TYPE_OPTIONAL_GIFT);
        //活动批次号
        $activityBatchNo = date('Ymd', $activityInfo['start_time']);
        $optionalIds = Static_Data::getActivityGiftOptionalList($activityId);
        if(empty($optionalIds) || !in_array($optionalId, $optionalIds)){
            E(Constant_Status::PARAM_ERROR);
        }
        list($optionalBatchNo, $expireSeconds) = $this->getOptionalBatchNo($activityInfo['reward_end_time'], $staticOptional['loop_type']);
        $playerOptionalGift = $this->redis->getPlayerOptionalGift($this->uid, $activityId, $activityBatchNo, $optionalId, $optionalBatchNo);
        if(empty($playerOptionalGift['buy_num'])){
            $playerOptionalGift['buy_num'] = 0;
        }
        if(!empty($staticOptional['reward'])){
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticOptional['reward']);
            tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange, $multiple);
        }
        $traceArgs = array();
        $updateArr = array();
        for ($chckNum = 1; $chckNum <= self::MAX_OPTIONAL_NUM; $chckNum ++){
            //购买成功后，清空本次所选奖励信息
            $updateArr['optional_reward_'.$chckNum] = 0;
            if(empty($staticOptional['optional_package_'.$chckNum])){
                continue;
            }
            if(empty($playerOptionalGift['optional_reward_'.$chckNum])){
                E(Constant_Status::CARD_OPTIONAL_REWARD_EMPTY);
            }
            $itemId = $staticOptional['optional_package_'.$chckNum];
            $selectId = $playerOptionalGift['optional_reward_'.$chckNum];
            $itemPackageInfo = Static_Data::getItemPackage($selectId);
            if(empty($itemPackageInfo['state']) || empty($itemPackageInfo['parent_item_id']) || $itemPackageInfo['parent_item_id'] != $itemId){
                E(Constant_Status::CARD_OPTIONAL_REWARD_ERROR);
            }
            if(!$this->checkItemPackage($itemId, $selectId)){
                E(Constant_Status::PARAM_ERROR);
            }
            $selectAward = array(array($itemPackageInfo['type'], $itemPackageInfo['item_id'], $itemPackageInfo['num']));
            tt_reward_to_exchange($selectAward, $exchange);
            $traceArgs[] = $selectId;
        }

        //已选奖励清空
        $this->redis->setPlayerOptionalGift($this->uid, $activityId, $activityBatchNo, $optionalId, $optionalBatchNo, $updateArr, $expireSeconds);
        //已购买数量+1
        $this->redis->hcrPlayerOptionalGift($this->uid, $activityId, $activityBatchNo, $optionalId, $optionalBatchNo, 'buy_num', 1);
        //Trace Log++
        M('Common_Tracer')->trace(Model_Common_Tracer::BUY_ACTIVITY_OPTIONAL_GIFT, $this->uid, $optionalId, $activityId, $traceArgs);
        //活动红点重置-免费
        if(empty($staticOptional["price"])){
            M('User_Activity')->triggerFlag($activityInfo['type'], $activityInfo['id'], $activityInfo['pid'], $activityInfo['group']);
        }

    }

}
