<?php
/**
 * Created by PhpStorm.
 * User: jizhengnan
 * Date: 2016/9/22
 * Time: 20:47
 */
class Model_User_Payment extends Model_User_Base{
    /**
     * 支付参数
     * @var array
     */
    private $args = array();

    /**
     * 设置支付参数
     * @param $args
     */
    public function setArgs($args) {
        $this->args = $args;
    }

    /**
     * 获取支付参数
     * @return array
     */
    public function getArgs() {
        return $this->args;
    }

    /**
     * 第三方货币显示
     * @param $price
     * @return int
     */
    public function getInitPrice($price) {
        $source = M('User_Player')->getPlayerSource();
        $price = $price /  M('Platform_Tzpt')->getRMBRatio($source);
        return (int)$price;
    }

    /**
     * 创建游戏服不定额订单
     * @param $type
     * @param $typeId
     * @param $paymentId
     * @param $channel
     * @param $mode
     * @param $totalFee
     * @param $desc
     * @param int $status
     * @param string $extra
     * @param null $os
     * @return array
     */
    public function createPaymentOrder($type, $typeId, $paymentId, $channel, $mode, $totalFee, $desc, $costType, $status = 0, $extra = "", $os = null) {
        $time = tt_time();
        $player = Redis('Player')->getPlayerById($this->uid);
        $newOrderId = Redis("Payment")->getPaymentOrderCreateId();

        //订单已完成 更新发货时间
        $deliverTime = $status > 0 ?$time:0;
        $waitPayData = array(
            'id'=>$newOrderId,
            'order_id'=>'',
            'player_id'=>$this->uid,
            'server_id'=>$this->serverId,
            'payment_id'=>$paymentId,
            'status'=>$status,
            'type'=>$type,
            'type_id'=>$typeId,
            'channel'=>$channel,
            'mode'=>$mode,
            'delivery_time'=>$deliverTime,
            'total_fee'=>$totalFee,
            'rmb_fee'=>$totalFee,
            'from'=>!empty($player['from'])?$player['from']:"",
            'sub_from'=>!empty($player['sub_from'])?$player['sub_from']:"",
            'description'=>$desc,
            'extra'=>$extra,
            'create_time'=>$time,
            'os' => !empty($os) ? $os : "",
            //消耗类型：0=人民币 -1=天众币 -2=英雄币
            'cost_type'=> $costType,
        );
        Redis('Payment')->setPlayerPaymentOrder($newOrderId, $waitPayData, 86400 * 7);
        return $waitPayData;
    }

    /**
     * 充值完成 回调发货
     * @param $orderId
     * @param $centerOrderId
     * @param $rmbAmount
     * @return array
     * @throws Exception
     */
    public function recharge($orderId, $centerOrderId, $rmbAmount, $payChannel, $mode, $os, $tzptUserId) {
        $resultData = array();
        $gameOrder = Redis('Payment')->getPlayerPaymentOrder($orderId);
        if(empty($gameOrder)){
            $resultData['status'] = 'failed';
            $resultData['message'] = 'order not exists!';
            return $resultData;
        }
        //已完成
        if($gameOrder['status'] == 1 || $gameOrder['delivery_time'] > 0){
            $resultData['status'] = 'success';
            $resultData['message'] = 'recepit notify!';
            return $resultData;
        }
        $orderRmbAmount = !empty($gameOrder['rmb_fee'])?$gameOrder['rmb_fee']:$gameOrder['total_fee'];
        //统一转为分为单位再判断
        $orderFenAmount = intval($orderRmbAmount * 100);
        $fenAmount = intval($rmbAmount * 100);
        //验证支付金额是否一致
        if(empty($orderFenAmount) || $orderFenAmount != $fenAmount){
            $resultData['status'] = 'failed';
            $resultData['message'] = 'error rmb amount';
            return $resultData;
        }

        $player = Redis('Player')->getPlayerById($gameOrder['player_id'], ['user_id']);
        //付钱玩家和游戏玩家天众平台Uid不一致
        if(empty($player['user_id']) || $player['user_id'] != $tzptUserId){
            $resultData['status'] = 'failed';
            $resultData['message'] = 'error tzpt user';
            return $resultData;
        }

        $payLockKey = tt_create_rkey(array(Constant_Param::DSPC_PAYMENT_NOTIFY_LOCK_KEY, $gameOrder['player_id']));
        $lockRes = $this->addLock($payLockKey);
        if(!$lockRes) {
            $resultData['status'] = 'failed';
            $resultData['message'] = $lockRes;
            $resultData['extra'] = $payLockKey;
            return $resultData;
        }

        M('User_Player')->setPlayerId($gameOrder['player_id']);

        $nowTime = tt_time();
        //更新支付状态,完成时间
        $gameOrder['status'] = 1;
        $gameOrder['delivery_time'] = $nowTime;
        $gameOrder['order_id'] = $centerOrderId;
        if(!empty($payChannel)){
            $gameOrder['channel'] = $payChannel;
        }
        if(!empty($mode)){
            $gameOrder['mode'] = $mode;
        }
        if(!empty($os)){
            $gameOrder['os'] = $os;
        }
        Redis('Payment')->setPlayerPaymentOrder($orderId, $gameOrder, 86400 * 7);

        $exchange = array();
        $this->payOk($gameOrder, $exchange, $nowTime);
        $resultData['status'] = 'success';
        $resultData['message'] = 'deliver gold success';
        return $resultData;
    }

    /**
     * 充值完成(虚拟充值也会调用)
     * @param $gameOrder
     * @param $nowTime
     * @return void
     */
    public function payOk($gameOrder, $exchange, $nowTime) {
        //玩家魅力值
        $gameResult = array();
        $glamourAmount = (int)($gameOrder['total_fee'] * 10);
        //是否增加魅力值
        $addGlamour = 1;
        //购买英雄币不加魅力值 && 不计入充值活动, 消耗英雄币才加魅力值并且计入充值活动
        if(in_array($gameOrder['type'], [Constant_Param::EXCHANGE_TO_CASH])){
            $addGlamour = 0;
        }
        if($addGlamour){
            tt_reward_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_GLAMOUR, 0, $glamourAmount)), $exchange);
        }

        $playerId = $this->uid;
        //长链接推送信息(各类型订单补充所需信息)
        $payNotify = array(
            'type' => $gameOrder['type']
        );
        //月卡
        if($gameOrder['type'] == Constant_Param::NON_TYPE_MONTHCARD){
            $gameResult = M('User_MonthCard')->addMonthCard($gameOrder['payment_id'], $exchange);
            $payNotify['sub_type'] = $gameOrder['type_id'];
        } else if($gameOrder['type'] == Constant_Param::NON_TYPE_ACTIVITY_GIFT){
            //礼包
            $gameResult = M('User_ActivityGift')->addBuyGift($gameOrder['payment_id'], $gameOrder['player_id'], $exchange, $gameOrder['extra']);
            $payNotify['sub_type'] = $gameOrder['type_id'];
            //购买礼包数量(前端区分是否是一键购买)
            $payNotify['extra'] =  $gameOrder['extra'];
        }else if($gameOrder['type'] == Constant_Param::EXCHANGE_TO_CREDIT){
            //充值
            $payNotify['sub_type'] = $gameOrder['payment_id'];
            $gameResult = M('User_Player')->addCurrencyExchange($gameOrder['payment_id'] , $gameOrder['type_id'],  $gameOrder['player_id'] , $exchange, $gameOrder['extra']);
        }else if($gameOrder['type'] == Constant_Param::EXCHANGE_TO_FUND){
            //成长基金
            $payNotify['sub_type'] = $gameOrder['payment_id'];
            $gameResult = M('User_ActivityFund')->finishPlayerFund($gameOrder['type_id'] ,$gameOrder['payment_id'] , $exchange);
        }else if($gameOrder['type'] == Constant_Param::ACTIVITY_TRIGGER_GIFT){
            //触发礼包
            $gameResult = M('User_ActivityTriggerGift')->addTriggerGift($gameOrder['payment_id'], $gameOrder['player_id'], $gameOrder['create_time'], $exchange);
        }else if($gameOrder['type'] == Constant_Param::VIP_LEVEL_GIFT){
            //vip等级礼包
            $payNotify['sub_type'] = $gameOrder['payment_id'];
            $gameResult = M('User_VipPrivilege')->addPrivilegeLevelGift($gameOrder['payment_id'], $gameOrder['player_id'], $exchange);
        }else if($gameOrder['type'] == Constant_Param::EXCHANGE_TO_ACTIVE_SYSTEM){
            //特训课程
            $gameResult = M('User_ActiveSystem')->finishBuyActive($gameOrder['player_id'], $exchange);
        }else if($gameOrder['type'] == Constant_Param::UNLOCK_PAYMENT_MONTH_SIGN){
            //解锁月签到
            $payNotify['sub_type'] = $gameOrder['type_id'];
            $gameResult = M('User_MonthSign')->addUnlockMonthSign($gameOrder['type_id'], $exchange);
        }else if($gameOrder['type'] == Constant_Param::EXCHANGE_TO_TITLE){
            //购买称号
            $gameResult = M('User_Title')->addBuyTitle($gameOrder['payment_id'], $gameOrder['extra'], $exchange);
        }else if($gameOrder['type'] == Constant_Param::UNLOCK_ACTIVITY_INSPIRE){
            //解锁球队激励活动
            $gameResult = M('User_ActivityInspire')->addUnlockInspire($gameOrder['type_id'], $gameOrder['extra'], $exchange);
            $payNotify['sub_type'] = $gameOrder['type_id'];
            $payNotify['unlock_progress'] = $gameResult['unlock_progress'];
            $payNotify['unlock_progress_reward'] = $gameResult['unlock_progress_reward'];
        }else if($gameOrder['type'] == Constant_Param::EXCHANGE_TO_ELITE_SCOUT){
            //解锁球探精英
            $gameResult = M('User_Activity')->finishPlayerEliteScout($gameOrder['payment_id'] , $exchange);
        } else if($gameOrder['type'] == Constant_Param::NON_TYPE_ACTIVITY_CHAIN) {
            //连锁礼包
            $gameResult = M('User_Activity')->buyGiftChainFinish($gameOrder['type_id'], $gameOrder['player_id'], $exchange);
        }else if($gameOrder['type'] == Constant_Param::NON_TYPE_ACTIVITY_GIFT_TIME_LIMIT) {
            //限时礼包
            $gameResult = M('User_Activity')->buyGiftTimeLimitFinish($gameOrder['type_id'], $gameOrder['player_id'], $exchange);
        }else if($gameOrder['type'] == Constant_Param::EXCHANGE_TO_ACTIVITY_STAGE_REWARD){
            //特训课程
            $gameResult = M('User_ActivityStage')->finishBuyActivityStageReward($gameOrder['type_id'], $gameOrder['payment_id'], $exchange);
        }else if($gameOrder['type'] == Constant_Param::EXCHANGE_TO_ACTIVITY_AMASS_FORTUNES){
            //招财进宝
            $gameResult = M('User_Activity')->buyAmassFortunesFinish($gameOrder['type_id'], $gameOrder['player_id'], $gameOrder['extra'], $exchange);
        }else if($gameOrder['type'] == Constant_Param::EXCHANGE_TO_TOWER_PASSPORT){
            //巅峰之路通行证
            $gameResult = M('User_Tower')->finishBuyTowerPassport($gameOrder['type_id'], $exchange);
        }else if($gameOrder['type'] == Constant_Param::EXCHANGE_TO_STAGE_PASSPORT){
            //征程通行证
            $gameResult = M('User_ActivityStagePassport')->finishBuyStagePassport($gameOrder['type_id'], $gameOrder['payment_id'], $exchange);
        }else if($gameOrder['type'] == Constant_Param::EXCHANGE_TO_BOSS_PERSONAL_PASSPORT){
            //个人BOSS通行证
            $gameResult = M('User_BossPersonal')->finishBuyBossPersonalPassport($gameOrder['type_id'], $exchange);
        }else if($gameOrder['type'] == Constant_Param::EXCHANGE_TO_ACTIVITY_MINING_DIAMONDS){
            //开采钻石活动
            $gameResult = M('User_ActivityMiningDiamonds')->finishBuyMiningDiamonds($gameOrder['type_id'], $gameOrder['payment_id'], $exchange);
        }else if($gameOrder['type'] == Constant_Param::EXCHANGE_TO_ACTIVITY_PASSPORT){
            //活动通行证
            $gameResult = M('User_ActivityPassport')->finishActivityPassport($gameOrder['type_id'], $gameOrder['payment_id'], $exchange);
        }else if($gameOrder['type'] == Constant_Param::EXCHANGE_TO_ACTIVITY_PASSPORT_COMMON){
            //活动通行证(通用)
            $gameResult = M('User_ActivityPassportCommon')->finishActivityPassport($gameOrder['type_id'], $gameOrder['payment_id'], $exchange);
        }else if($gameOrder['type'] == Constant_Param::EXCHANGE_TO_CASH){
            //购买英雄币
            $gameResult = M('User_Player')->addCashExchange($gameOrder['payment_id'], $exchange);
        }else if($gameOrder['type'] == Constant_Param::EXCHANGE_FIRST_PAY_GIFT){
            //首充礼包活动
            $gameResult = M('User_ActivityFirstPayGift')->firstPayGiftFinish($gameOrder['type_id'], $gameOrder['payment_id'], $exchange);
        }else if($gameOrder['type'] == Constant_Param::EXCHANGE_TO_ACTIVITY_FUND){
            //活动基金
        }else if($gameOrder['type'] == Constant_Param::NON_TYPE_ACTIVITY_OPTIONAL_GIFT){
            //购买自选礼包
            $gameResult = M('User_ActivityOptionalGift')->finishBuyOptionalGift($gameOrder['payment_id'], $exchange);
        }else if($gameOrder['type'] == Constant_Param::NON_TYPE_CARD_STORE_GIFT){
            //购买荣誉墙礼包
            $gameResult = M('User_CardStore')->finishBuyCardStoreGift($gameOrder['type_id'], $gameOrder['payment_id'], $exchange);
        }else if($gameOrder['type'] == Constant_Param::NON_TYPE_FUND_UNION) {
            //基金合集
            $gameResult = M('User_ActivityFundUnion')->finishBuyFundUnion($gameOrder['type_id'], $exchange);
        }else if($gameOrder['type'] == Constant_Param::EXCHANGE_BATTLE_PASSPORT){
            //购买血战到底通行证
            $gameResult = M('User_Battle')->finishBuyPassport($gameOrder['type_id'], $exchange);
        }else if($gameOrder['type'] == Constant_Param::EXCHANGE_PASSPORT_COMMON){
            $gameResult = M('User_PassportCommon')->finishBuyPassport($gameOrder['type_id'], $gameOrder['payment_id'], $exchange);
        }

        if($addGlamour){
            //充值活动
            M('Common_Tracer')->activity(array(
                Constant_Param::ACTIVITY_TOTAL_PAY => $glamourAmount,
                Constant_Param::ACTIVITY_ONE_PAY => $glamourAmount,
                Constant_Param::ACTIVITY_DAY_RECHARGE_TIMES => $glamourAmount,
                Constant_Param::ACTIVITY_FIRST_PAY => $glamourAmount,
                Constant_Param::ACTIVITY_RECHARGE_DAY_TIMES => 1,
            ), $playerId, $nowTime);

            //联盟充值
            M('User_Society')->triggerUpdateSocietyRecharge($playerId, $glamourAmount);
            //分享，被邀请人的充值
            try {
                M('User_Share')->rechargeShareTrigger($playerId, $glamourAmount);
            }catch (Exception $e){}
            //玩家每日累计充值
            M('User_ActivityPayGear')->activityPayGearTrigger($playerId, $nowTime, $glamourAmount);
            //记录玩家充值满足领奖时间（首充活动）
            M('User_Activity')->addFirstPayBuyTime($playerId, $nowTime);
            M('User_Flag')->triggerFlag($playerId, 'activityFlag');
        }
        //长链接通知玩家充值成功
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['payment' => $payNotify] + $gameResult, [$playerId]);
    }

    /**
     * @param $param
     * @param $timeField
     * @param $condition
     * @param $values
     */
    private function _buildCondition($param, $timeField, &$condition, &$values) {
        $condition = "{$timeField} between ? and ?";
        $values = array();
        $values[] = tt_str_to_time($param["date"] . " " . $param["begin_time"]);
        $end = $param["end_time"];
        if ($end == "00:00:00") {
            $end = "23:59:59";
        }
        $values[] = tt_str_to_time($param["date"] . " " . $end);
    }

    /**
     * 日统计
     * @param $param
     * @return array
     */
    public function dayStat($param) {
        $this->_buildCondition($param, "create_time", $condition, $values);
        $timeBet = $values;
        $register = (int)Dao("Game_Player")->count($condition, $values);  // 注册数

        $this->_buildCondition($param, "online_time", $condition, $values);
        $login = (int)Dao("Game_Player")->count($condition, $values);  // 登录数

        $this->_buildCondition($param, "delivery_time", $condition, $values);
        $condition .= " and status = ? and cost_type != ?";
        $values[] = 1;
        $values[] = 1;

        $payment = $payNums = $payUsers = 0;
        $orderPayment = round((Dao("Game_Payment")->sum($condition, $values, "total_fee")), 2);
        $orderPayNums = (int)Dao("Game_Payment")->count($condition, $values);
        $orderPayUsers = (int)Dao("Game_Payment")->count($condition, $values, "distinct player_id");
        $total = $payment + $orderPayment;
        //注册人数的充值
        $paymentSql = "SELECT
       COALESCE(sum(o.total_fee),0) as player_pay_amount,
       count(distinct o.player_id) as player_pay_users,
       count(o.id) as player_pay_nums
FROM
	player_payment_order AS o
	INNER JOIN player AS p ON p.id = o.player_id 
WHERE
	o.STATUS = 1 
  AND o.cost_type != 1
	AND o.delivery_time BETWEEN $timeBet[0] AND $timeBet[1]
	AND p.create_time BETWEEN $timeBet[0] AND $timeBet[1]";

        $newRegPaymentList = Dao("Game_Payment")->querySql($paymentSql);
        $newRegPaymentInfo = $newRegPaymentList[0];
        $serverStat = M("Static_Parameter")->getFrontNoticeStop();
        $result = array(
            'status' => 0,
            'result' => array(
                'total_recharge' => $total, // 总充值(元)
                'register' => $register, // 注册
                'login' => $login, // 登录
                /*'pay_recharge' => $payment, // 充值(元)
                'pay_recharge_users' => $payUsers, // 充值人数
                'pay_recharge_num' => $payNums, // 充值笔数*/
                'pay_recharge' => $orderPayment, // 充值(元)
                'pay_recharge_users' => $orderPayUsers, // 充值人数
                'pay_recharge_num' => $orderPayNums, // 充值笔数
                'new_pay_recharge' => round($newRegPaymentInfo['player_pay_amount'], 2), // 新手充值(元)
                'new_pay_recharge_users' => $newRegPaymentInfo['player_pay_users'], // 新手充值人数
                'new_pay_recharge_num' => $newRegPaymentInfo['player_pay_nums'], // 新手充值笔数
                //没有不定额充值
                /*'order_recharge' => $orderPayment, // 不定额充值(元)
                'order_recharge_users' => $orderPayUsers, // 不定额总充值人数
                'order_recharge_num' => $orderPayNums, // 不定额总充值笔数*/
                'server_stat_state' => $serverStat['state'] + $serverStat['is_abnormal'],
                'server_stat_show_start_time' => $serverStat['show_start_time'],
                'server_stat_show_end_time' => $serverStat['show_end_time'],
            )
        );
        return $result;
    }

    /***
     * 充值页面信息
     * @return array
     * @throws Exception
     */
    public function getPaymentInfo(){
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

        //节日特惠礼包
        $holidayActivityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_TYPE_HOLIDAY_GIFT);
        $holidayGiftActivityId = 0;
        if($holidayActivityList){
            foreach ($holidayActivityList as $row){
                if(isset($row['link_id']) && empty($row['link_id'])){
                    if($nowTime >= $row['start_time'] && $nowTime < $row['end_time']){
                        $holidayGiftActivityId = $row['id'];
                        break;
                    }
                }
            }
        }
        $fundActivityInfo = M('User_Activity')->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_TYPE_FUND);

        //累积充值天数活动
        $rechargeDaysActivityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_RECHARGE_DAY);
        $rechargeDaysActivityId = 0;
        if($rechargeDaysActivityList){
            foreach ($rechargeDaysActivityList as $recharge){
                if(!empty($recharge['id']) && $nowTime >= $recharge['start_time'] && $nowTime < $recharge['end_time']){
                    $rechargeDaysActivityId = $recharge['id'];
                    break;
                }
            }
        }
        $optionalGiftActivity = M('User_Activity')->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_TYPE_OPTIONAL_GIFT);
        return array(
            //特惠礼包活动Id
            'day_gift_activity_id'=>$dailyGiftActivityId,
            'holiday_gift_activity_id' => $holidayGiftActivityId,
            //基金活动id
            'fund_activity_id'=>!empty($fundActivityInfo['id'])?$fundActivityInfo['id']:0,
            'recharge_days_activity_id'=>$rechargeDaysActivityId,
            //自选礼包活动id
            'optional_gift_activity_id'=>!empty($optionalGiftActivity['id'])?$optionalGiftActivity['id']:0,
        );
    }
}
