<?php
//礼包
class Model_User_ActivityGift extends Model_User_Base {
    private $redis;

    public function __construct(){
        parent::__construct();
        $this->period = tt_monday_date_format();
        $this->redis = Redis('ActivityGift');
    }

    const ACTIVITY_GIFT_TYPE_DAILY = 1;  //每日重置礼包
    const ACTIVITY_GIFT_TYPE_WEEKLY = 2;  //每周每月重置礼包
    const ACTIVITY_GIFT_TYPE_MONTHLY = 3;  //每月重置礼包
    const ACTIVITY_GIFT_TYPE_HOLIDAY = 4;  //节日礼包
    const ACTIVITY_GIFT_TYPE_NEW_HAND = 6;  //新手礼包
    const ACTIVITY_GIFT_TYPE_DAILY_RECHARGE = 7;  //每日资源礼包
    /**
     * 礼包重置类型对应天数
     * 1=日重置 2=周重置 3=月重置
     * @var array
     */
    public $loopTypeDays = array(
        1=>1,
        2=>7,
        3=>31,
    );


    /**
     * 礼包列表
     * @param $activityId
     * @param int $type
     * @return array
     * @throws Exception
     */
    public function getList($activityId, $type = 0){
        $staticActivityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if (empty($staticActivityInfo["state"])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $oneKeyCostNum = $oneKeyRebate = 0;
        if(!empty($staticActivityInfo['arg']) && $type > 0){
            $args = json_decode($staticActivityInfo['arg'] , true);
            if(isset($args['onekey'][$type]) && !empty($args['onekey'][$type]['num']) && !empty($args['onekey'][$type]['rebate'])){
                //一键总花费
                $oneKeyCostNum = M("User_Payment")->getInitPrice($args['onekey'][$type]['num']);
                $oneKeyRebate = $args['onekey'][$type]['rebate'];
            }
        }
        $list = array();
        $nowTime = tt_time();
        //是否支持一键购买
        $oneKeyFlag = $oneKeyCostNum > 0 ?1:0;
        $giftList = Static_Data::getActivityGiftList($activityId, $type);
        foreach ($giftList as $v) {
            $info = Static_Data::getActivityGift($this->serverId, $v["id"]);
            if(empty($info)){
                continue;
            }
            if ($info['start_time'] > $nowTime || ($info['end_time'] && $info['end_time'] < $nowTime)) {
                continue;
            }
            //渠道限制
            if(!M('User_Player')->checkChannel($info['channel_condition'])){
                continue;
            }
            //礼包分类筛选
            if($type && $info['type'] != $type){
                continue;
            }

            $buyNum = $this->redis->getPlayerGiftBuy($this->uid, $v["id"]);
            $rewardDetail = Static_Data::getRewardDetailInfo($info['reward_detail_id']);
            $info["reward_list"] = tt_get_view_rewards($rewardDetail['awards']);
            if ($info['buy_type'] == 0){
                $info["price"]  = M("User_Payment")->getInitPrice($info['price']);
                $info["init_price"]  = M("User_Payment")->getInitPrice($info['init_price']);
            }
            $info["can_buy"] = 1;
            if (!empty($info["limit_num"])) {
                $info["remain_num"] = $info["limit_num"] - $buyNum;
                if ($info["remain_num"] <= 0) {
                    $info["remain_num"] = 0;
                    $info["can_buy"] = 0;
                }
            }
            if (!empty($info["end_time"])) {
                $info["remain_time"] = $info["end_time"] - $nowTime;
                if ($info["remain_time"] <= 0) {
                    $info["remain_time"] = 0;
                    $info["can_buy"] = 0;
                }
            }

            //红点逻辑
            $info['red_flag'] = 0;
            if(!empty($info["can_buy"]) && !empty($info["loop_type"]) && !empty($loopFlag)) {
                $info['red_flag'] = 1;
            }
            //new标签逻辑
            $info['new_flag'] = 0;
            if($oneKeyCostNum > 0 && $oneKeyFlag > 0){
                //付费的买过 不能再一键购买
                if($info['price'] && $buyNum > 0){
                    $oneKeyFlag = 0;
                }
            }
            $list[] = $info;
        }
        $giftConf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ACTIVITY_GIFT, true);
        $result = array(
            'activity' => array(
                'id' => $activityId,
                'image' => $staticActivityInfo['image'],
                'image_bg' => $staticActivityInfo['image_bg'],
                'icon' => $staticActivityInfo['icon'],
                'content' => $staticActivityInfo['content'],
                'start_time'=>$staticActivityInfo['start_time'],
                'end_time'=>$staticActivityInfo['end_time'],
            ),
            //礼包重置时间
            'activity_gift_reset_hour' => $giftConf['activity_gift_reset_hour'],
            //一键购买消耗RMB金额
            'one_key_buy_cost' => $oneKeyCostNum,
            'rebate' => $oneKeyRebate,
            //是否可以一键购买
            'one_key_buy' => $oneKeyFlag,
            'list' => $list,
        );

        //礼包查看红点
        $playerFlagActivityInfo = Redis('Flag')->getPlayerActivity($this->uid, $activityId, ['view_time']);
        if (empty($playerFlagActivityInfo['view_time'])) {
            //更新玩家活动红点
            M('User_Flag')->updatePlayerFlagActivity($this->uid, $activityId, ['view_time' => $nowTime], $this->playerExpireTime);
            M('User_Flag')->triggerFlag($this->uid, 'activityFlag');
        }

        return $result;
    }

    /**
     * 购买活动礼包
     * @param $id
     * @param $num
     * @param $extraParam
     * @return array|bool|int
     * @throws Exception
     */
    public function buyGift($id , $num , $extraParam){
        if (!tt_is_int($num) || empty($num)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $this->addLock();
        $nowTime = tt_time();
        $info = Static_Data::getActivityGift($this->serverId, $id);
        if (empty($info["state"])) {
            E(Constant_Status::PARAM_ERROR);
        }
        if (empty($info["activity_id"])) {
            E(Constant_Status::CONFIG_ERROR);
        }
        if ($nowTime < $info["start_time"]) {
            E(Constant_Status::PARAM_ERROR);
        }
        if (!empty($info["end_time"]) && $nowTime >= $info["end_time"]) {
            E(Constant_Status::PARAM_ERROR);
        }

        //渠道限制
        if(!M('User_Player')->checkChannel($info['channel_condition'])){
            E(Constant_Status::PARAM_ERROR);
        }

        //需要看广告的 必须从广告出口
        if(!empty($info["ad_type"])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $activityId = $info['activity_id'];
        $staticActivityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if (empty($staticActivityInfo["state"])) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        //特殊活动类型检测
        M('User_Activity')->checkActivityType($activityId, $staticActivityInfo);
        if ($nowTime < $staticActivityInfo["start_time"]) {
            E(Constant_Status::ACTIVITY_NOT_BEGIN);
        }
        if ($nowTime >= $staticActivityInfo["end_time"]) {
            E(Constant_Status::ACTIVITY_HAS_END);
        }
        if (!in_array($staticActivityInfo["type"], Constant_HashMap::$giftActivityTypeList)) { // 活动类型判断
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $buyNum = $this->redis->getPlayerGiftBuy($this->uid, $id);
        if (!empty($info["limit_num"]) && $info["limit_num"] < ($buyNum + $num)) {
            E(Constant_Status::STAGE_CHALLENGE_BUY_TIMES);
        }

        //新手礼包日期验证
        if (in_array($staticActivityInfo["type"],  array(Constant_Param::ACTIVITY_NEW_HAND_SEVEN, Constant_Param::ACTIVITY_NEW_HAND_FOURTEEN))){
            $currDateTime = strtotime(date('Ymd'));
            $staticDay = $info['day'];
            if ($staticActivityInfo["type"] == Constant_Param::ACTIVITY_NEW_HAND_FOURTEEN){
                $staticDay -= 7;
            }

            if (($staticActivityInfo['start_time'] + (($staticDay- 1)  * 86400)) > $currDateTime){
                E(Constant_Status::ACTIVITY_REWARD_NOT_BEGIN);
            }
        }

        $exchange = array();
        $totalCost = $info["price"] * $num;
        $extra = json_encode(array($id=>$num));
        if (!empty($info["buy_type"])) { // 资源购买
            tt_cost_to_exchange(array(array($info["buy_type"], 0, $totalCost)), $exchange);
            $result = $this->addBuyGift($id, $this->uid, $exchange, $extra);
            M('Common_Tracer')->trace(Model_Common_Tracer::RESOURCE_BUY_GIFT, $this->uid, $num, $id);
        } else {
            if(!empty($info["price"])){
                $args = array_merge($extraParam, array(
                    'type' => Constant_Param::NON_TYPE_ACTIVITY_GIFT,
                    'type_id' => $info['type'],
                    'payment_id' => $id,
                    'num' => $totalCost,
                    'name' => $staticActivityInfo['title']."_".$info['title'],
                    //购买礼包id及其数量
                    'extra' => $extra,
                ));
                M("User_Payment")->setArgs($args);
                list($payOk, $result) = M('User_Player')->pay($exchange);
            }else{
                $result = $this->addBuyGift($id, $this->uid, $exchange, $extra);
            }
        }
        return $result;
    }

    /**
     * 购买活动礼包
     * @param $id
     * @param $num
     * @param $extraParam
     * @return array|bool|int
     * @throws Exception
     */
    public function oneKeyBuyGift($activityId, $type, $extraParam){
        $this->addLock();
        $nowTime = tt_time();
        $staticActivityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if (empty($staticActivityInfo["state"]) ||  empty($staticActivityInfo["arg"]) || $nowTime >= $staticActivityInfo["end_time"] || $nowTime < $staticActivityInfo["start_time"]) {
            E(Constant_Status::ACTIVITY_HAS_END);
        }
        $args = json_decode($staticActivityInfo['arg'], true);
        if(empty($args['onekey'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $oneKeyConf = $args['onekey'];
        if(!isset($oneKeyConf[$type]) || empty($oneKeyConf[$type]['num']) || empty($oneKeyConf[$type]['rebate'])){
            E(Constant_Status::PARAM_ERROR);
        }
        //一键总花费
        $oneKeyCostNum = $oneKeyConf[$type]['num'];
        //折扣
        $oneKeyCostRebate = $oneKeyConf[$type]['rebate'];
        //一键购买最大差异
        $oneKeyMaxDiff = !empty($oneKeyConf[$type]['diff'])?$oneKeyConf[$type]['diff']:0;

        $ids = $orderExtra = array();
        $list = Static_Data::getActivityGiftList($activityId, $type > 0 ? $type : 0);
        foreach ($list as $v) {
            $info = Static_Data::getActivityGift($this->serverId, $v["id"]);
            if(empty($info)){
                continue;
            }

            //渠道限制
            if(!M('User_Player')->checkChannel($info['channel_condition'])){
                continue;
            }

            if ($info["start_time"] <= $nowTime && (empty($info["end_time"]) || $info["end_time"] > $nowTime)) {
                $buyNum = $this->redis->getPlayerGiftBuy($this->uid, $v["id"]);
                //礼包分类筛选
                if(tt_is_int($type) && $type >=0 && $info['type'] != $type){
                    continue;
                }
                $info["can_buy"] = 1;
                if (!empty($info["limit_num"])) {
                    $info["remain_num"] = $info["limit_num"] - $buyNum;
                    if ($info["remain_num"] <= 0) {
                        $info["remain_num"] = 0;
                        $info["can_buy"] = 0;
                    }
                }
                if (!empty($info["end_time"])) {
                    $info["remain_time"] = $info["end_time"] - $nowTime;
                    if ($info["remain_time"] <= 0) {
                        $info["remain_time"] = 0;
                        $info["can_buy"] = 0;
                    }
                }
                if ($nowTime >= $staticActivityInfo["end_time"] || $nowTime < $staticActivityInfo["start_time"] || empty($staticActivityInfo["state"])) {
                    $info["can_buy"] = 0;
                }
                if(!$info["can_buy"] && $info['price']){
                    E(Constant_Status::ACTIVITY_GIFT_BUYED_CANNOT_ONEKEY);
                }
                if($info["can_buy"]){
                    $ids[$info['id']] = $info['price'] * $info["limit_num"];
                    $orderExtra[$info['id']] = $info["limit_num"];
                }
            }
        }
        $allCost = array_sum($ids);
        $allFinalCost = (int)($allCost * $oneKeyCostRebate);
        if($allFinalCost != $oneKeyCostNum){
            $diff = abs($allFinalCost - $oneKeyCostNum);
            if($diff > $oneKeyMaxDiff)
            E(Constant_Status::ACTIVITY_GIFT_BUYED_CANNOT_ONEKEY);
        }
        $buyIdStr = tt_create_rkey(array_keys($ids));
        $exchange = array();
        $totalCost = $oneKeyCostNum;
        if (empty($totalCost)) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $args = array_merge($extraParam, array(
            'type' => Constant_Param::NON_TYPE_ACTIVITY_GIFT,
            'type_id' => $type,
            'payment_id' => $buyIdStr,
            'num' => $totalCost,
            'name' => $staticActivityInfo['title']."_一键购买",
            'extra' => json_encode($orderExtra),
        ));
        M("User_Payment")->setArgs($args);
        list($payOk, $result) = M('User_Player')->pay($exchange);
        return $result;
    }

    /**
     * 礼包购买成功
     * @param $idStr
     * @param $playerId
     * @param array $exchange
     * @param int $num
     * @return array
     * @throws Exception
     */
    public function addBuyGift($idStr, $playerId, $exchange = array(), $orderExtra = "") {
        $list = array();
        $buyIds = explode(":", $idStr);
        $orderExtra = json_decode($orderExtra, true);
        if(empty($orderExtra) || empty($buyIds)){
            E(Constant_Status::PARAM_ERROR);
        }
        if(count($buyIds) != count($orderExtra)){
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        //付费购买礼包次数
        $costGiftNum = 0;
        foreach ($orderExtra as $id =>$num){
            $info = Static_Data::getActivityGift($this->serverId, $id);
            if(empty($info['state'])){
                E(Constant_Status::PARAM_ERROR);
            }
            $buyNum = $this->redis->getPlayerGiftBuy($playerId, $id);
            if (!empty($info["limit_num"]) && $info["limit_num"] < ($buyNum + $num)) {
                E(Constant_Status::STAGE_CHALLENGE_BUY_TIMES);
            }
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($info["reward_detail_id"]);
            tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange, $num);
            //key过期时间
            $expireTime = 0;
            if($info['end_time'] > 0){
                $expireTime = $info['end_time'] + 86400 * 7;
            }else if($info['loop_type'] > 0){
                $expireTime = $nowTime + ($this->loopTypeDays[$info['loop_type']] + 7) * 86400;
            }
            //玩家购买数量++
            $this->redis->incrPlayerGiftBuy($playerId, $info["id"], $num, $expireTime); // 修改领奖缓存
            $buyNum += $num;
            if (empty($info["loop_type"]) && !empty($info["limit_num"]) && $info["limit_num"] <= $buyNum) {
                //    $this->_setGiftBuyShow($info["id"]);
            }
            $list[$id] = array(
                'buy_num'=>$buyNum,
                'limit_num'=>$info["limit_num"],
            );
            //购买免费礼包时间
            if(empty($info["price"])){
                if ($info['type']) {
                    $this->redis->setPlayerGiftBuyFree($this->uid, $info['type'], $nowTime, $this->playerExpireTime);
                }
                //更新红点
                M('User_Flag')->triggerFlag($this->uid, 'activityGift');
            }

            //触发活动礼包红点
            if(!empty($info['activity_id'])) {
                $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $info['activity_id']);
                M('User_Activity')->triggerFlag($activityInfo['type'], $info['activity_id'], $activityInfo['pid'], $activityInfo['group']);
            }

            if(!empty($info["price"])) {
                $costGiftNum ++;
            }
        }
        M('Common_Tracer')->setArgs(array(4 => Constant_Param::NON_TYPE_ACTIVITY_GIFT));
        $exchangeResult = M('User_Player')->exchange($exchange);

        //活动||活跃任务次数统计
        if(!empty($costGiftNum)) {
            M('Common_Tracer')->activity([
                Constant_Param::ACTIVITY_BUY_GIFT => $costGiftNum,
            ], $this->uid, $nowTime, array(), tt_monday_date_format());
        }
        $result = array(
            'exchange'=>$exchangeResult,
            'list'=>$list,
        );
        return $result;
    }

    /**
     * 重置礼包
     * @return bool
     * @throws Exception
     */
    public function cronResetActivityLoopGift(){
        $hour = (int)date("H");
        $week = (int)date('N');
        $day  = (int)date('d');
        //每日&&每周&&每月礼包重置
        $nowTime = tt_time();
        $activityConf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ACTIVITY_GIFT, true);
        if(isset($activityConf['activity_gift_reset_hour']) && $hour == $activityConf['activity_gift_reset_hour']){
            $lockKey = tt_create_rkey(array('RESET_ACTIVITY_GIFT_HOUR_LOCK', $hour));
            $lockResult = $this->addLock($lockKey, 7200 , false);
            if(!$lockResult){
                return false;
            }
            $list = Dao("Static_ActivityGift")->query("(end_time = ? or end_time > ? or end_time < ?) and  loop_type > ? and state = ? ", array(0, $nowTime ,100, 0, 1), "id , price , state , start_time , end_time , type, loop_type");
            $freeList = array();
            foreach ($list as $v) {
                $isAble = 0;
                if(in_array($v['type'], [self::ACTIVITY_GIFT_TYPE_DAILY, self::ACTIVITY_GIFT_TYPE_DAILY_RECHARGE]) && $v['loop_type'] == 1){
                    $isAble = 1;
                }else if($v['type'] == self::ACTIVITY_GIFT_TYPE_WEEKLY && $v['loop_type'] == 2){
                    if($week == 1){
                        $isAble = 1;
                    }
                }else if($v['type'] == self::ACTIVITY_GIFT_TYPE_MONTHLY && $v['loop_type'] == 3){
                    if($day == 1){
                        $isAble = 1;
                    }
                }
                if(empty($isAble)){
                    continue;
                }
                $this->redis->delGiftBuy($v["id"]);
                Redis()->commitMulti();

                //更新免费礼包刷新时间
                if(empty($v['price']) && $v['state'] && !empty($v['type'])){
                    if($v['start_time'] && $nowTime < $v['start_time']){
                        continue;
                    }
                    if($v['end_time'] && $nowTime >= $v['end_time']){
                        continue;
                    }
                    $freeList[$v['type']] = $nowTime;
                }
            }

            //节日免费礼包
            $holidayFreeGift = Dao("Static_ActivityGift")->find("start_time <= ? and (end_time = ? or end_time > ?) and  type = ? and price = ? and state =? ", array($nowTime, 0, $nowTime , self::ACTIVITY_GIFT_TYPE_HOLIDAY, 0, 1), "id, start_time ");
            if(!empty($holidayFreeGift['start_time'])){
                $freeList[self::ACTIVITY_GIFT_TYPE_HOLIDAY] = $holidayFreeGift['start_time'];
            }else{
                $freeList[self::ACTIVITY_GIFT_TYPE_HOLIDAY] = 0;
            }
            $currSaveTimes = array();
            foreach (array(self::ACTIVITY_GIFT_TYPE_DAILY, self::ACTIVITY_GIFT_TYPE_WEEKLY, self::ACTIVITY_GIFT_TYPE_MONTHLY, self::ACTIVITY_GIFT_TYPE_HOLIDAY, self::ACTIVITY_GIFT_TYPE_DAILY_RECHARGE) as $type){
                if(isset($freeList[$type])){
                    $currSaveTimes[$type] = $freeList[$type];
                }
            }
            //保存系统免费礼包重置时间
            $this->redis->setActivityGiftFreeTime($currSaveTimes);
            Redis()->commitMulti();
        }
        return true;
    }

    //设置系统免费礼包初始刷新时间
    public function checkSetActivityGiftFreeTime(){
        $nowTime = tt_time();
        $currSaveTimes = array();
        $savedTimes = $this->redis->getActivityGiftFreeTime();
        foreach (array(self::ACTIVITY_GIFT_TYPE_DAILY, self::ACTIVITY_GIFT_TYPE_WEEKLY, self::ACTIVITY_GIFT_TYPE_MONTHLY, self::ACTIVITY_GIFT_TYPE_DAILY_RECHARGE) as $type){
            if(empty($savedTimes[$type])){
                $freeList = Dao("Static_ActivityGift")->query("(end_time = ? or end_time > ?) and  type = ? and price = ? and state = ?", array(0, $nowTime , $type, 0, 1), "id , start_time ");
                if(!empty($freeList)){
                    $currSaveTimes[$type] = tt_time();
                }
            }
        }
        //节日免费礼包
        $holidayFreeGift = Dao("Static_ActivityGift")->find("start_time <= ? and (end_time = ? or end_time > ?) and  type = ? and price = ? and state =? ", array($nowTime, 0, $nowTime , self::ACTIVITY_GIFT_TYPE_HOLIDAY, 0, 1), "id, start_time ");
        if(!empty($holidayFreeGift['start_time'])){
            $currSaveTimes[self::ACTIVITY_GIFT_TYPE_HOLIDAY] = $holidayFreeGift['start_time'];
        }
        if($currSaveTimes){
            //保存系统免费礼包重置时间
            $this->redis->setActivityGiftFreeTime($currSaveTimes);
            Redis()->commitMulti();
        }
    }

    /**
     * @desc 更新免费礼包红点
     * @return array
     * @throws Exception
     */
    public function queueUpdateFlag(){
        $result = array();
        $savedTimes = $this->redis->getActivityGiftFreeTime();

        $nowTime = tt_time();
        //每日每周每月特惠礼包
        $dayActivityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_TYPE_REGULAR_GIFT);
        $dailyGiftActivityId = 0;
        if($dayActivityList){
            foreach ($dayActivityList as $row){
                if(isset($row['pid']) && empty($row['pid'])){
                    $dailyGiftActivityId = $row['id'];
                }
            }
        }

        foreach (array(self::ACTIVITY_GIFT_TYPE_DAILY, self::ACTIVITY_GIFT_TYPE_WEEKLY, self::ACTIVITY_GIFT_TYPE_MONTHLY, self::ACTIVITY_GIFT_TYPE_HOLIDAY) as $type){
            $result[$type] = 0;
            $saveTime = !empty($savedTimes[$type])?$savedTimes[$type]:0;
            $buyTime = $this->redis->getPlayerGiftBuyFree($this->uid, $type);
            if($saveTime && $saveTime > $buyTime){
                $result[$type] = 1;
            }

            if(empty($result[$type])) {
                $giftList = Static_Data::getActivityGiftList($dailyGiftActivityId, $type);
                foreach ($giftList as $info) {
                    if(empty($info)){
                        continue;
                    }
                    if ($info['start_time'] > $nowTime || ($info['end_time'] && $info['end_time'] < $nowTime)) {
                        continue;
                    }

                    //渠道限制
                    if(!M('User_Player')->checkChannel($info['channel_condition'])){
                        continue;
                    }

                    if(empty($info['ad_type'])) {
                        continue;
                    }

                    if (empty($info["limit_num"])) {
                        continue;
                    }
                    $buyNum = $this->redis->getPlayerGiftBuy($this->uid, $info['id']);
                    if ($info["limit_num"] <= $buyNum) {
                        continue;
                    }
                    $result[$type] = 1;
                }
            }
        }
        //更新红点
        M('User_Flag')->setPlayerFlag(['activity_gift' => $result]);
        Redis()->commitMulti();
        return array(
            'activity_gift' => $result,
        );
    }

    /**
     * 免费礼包红点
     * @param $activityId
     * @return int
     * @throws Exception
     */
    public function getFreeGiftFlag($activityId){
        $nowTime = tt_time();
        $flag = 0;
        $giftList = Static_Data::getActivityGiftList($activityId, 0);
        foreach ($giftList as $v) {
            $info = Static_Data::getActivityGift($this->serverId, $v["id"]);
            if ($info['start_time'] > $nowTime || ($info['end_time'] && $info['end_time'] < $nowTime)) {
                continue;
            }
            if (empty($info) || !empty($info['price'])) {
                continue;
            }
            $buyNum = $this->redis->getPlayerGiftBuy($this->uid, $v["id"]);
            if(empty($buyNum)){
                $flag = 1;
                break;
            }
        }
        return $flag;
    }

    /*
     * 资源不足礼包
     */
    public function getResourceGift($type, $itemId){
        //礼包状态
        $resourceGiftRow = Static_Data::getResourceGift($type, $itemId);
        if(empty($resourceGiftRow['state'])){
            return [];
        }

        //活动状态
        $dayActivityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_TYPE_RESOURCE_GIFT);
        if(empty($dayActivityList)){
            return [];
        }

        //礼包
        $giftRow = Static_Data::getActivityGift($this->serverId, $resourceGiftRow['gift_id']);
        if(!empty($giftRow)){
            if ($giftRow['buy_type'] == 0){
                $giftRow["price"]  = M("User_Payment")->getInitPrice($giftRow['price']);
                $giftRow["init_price"]  = M("User_Payment")->getInitPrice($giftRow['init_price']);
            }
            $buyNum = $this->redis->getPlayerGiftBuy($this->uid, $giftRow["id"]);
            $giftRow['buy_num'] = $buyNum;
            $giftRow['intro'] = $resourceGiftRow['intro'];
        }
        if(!empty($giftRow['reward_detail_id'])){
            $rewardRow = Static_Data::getRewardDetailInfo($giftRow['reward_detail_id']);
            $giftRow['reward_info'] = tt_get_view_rewards($rewardRow['awards']);
        }
        return ['gift_info'=>$giftRow];
    }

}
