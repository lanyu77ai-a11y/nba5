<?php
class Model_User_MonthCard extends Model_User_Base{
    private $redis;

    //观影月(周)卡
    const TYPE_ADVERTISING = 4;
    //观影月卡子类型
    const SUBTYPE_ADVERTISING_MONTH = 2;
    //密训月卡
    const CAMP_MONTH_CARD_TYPE = 5;
    //球衣月卡
    const UNIFORM_MONTH_CARD_TYPE = 6;
    //征程月卡
    const STAGE_MONTH_CARD_TYPE = 7;

    const PRE_REWARDS = [
        self::CAMP_MONTH_CARD_TYPE,
    ];

    public function __construct(){
        parent::__construct();
        $this->redis = Redis('MonthCard');
    }

    /**
     * 月卡列表
     * @param $type
     * @param int $activityId
     * @return array
     * @throws Exception
     */
    public function monthCardList($type, $activityId =0){
        $todayTime = tt_today_zero();
        $time = tt_time();
        $list = array();
        $activityEndTime = $updateFlag = 0;
        $staticMonthCardList = Static_Data::getMonthCardList($type, $activityId);
        // 获取月卡开放时间参数（用于新老玩家判断）
        $fundOpenTimeParam = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FUND_OPEN_TIME, true);
        $fundUnionRegTime = (int)($fundOpenTimeParam['fund_union_reg_time'] ?? 0);
        $fundOpenTime = $fundUnionRegTime;

        // 获取玩家注册时间和关卡进度（用于 stage_id 过滤）
        $playerBaseInfo = Redis('Player')->getPlayerById($this->uid, ['create_time']);
        $playerCreateTime = (int)($playerBaseInfo['create_time'] ?? 0);
        $playerStageInfo = Redis('Stage')->getPlayerStageInfo($this->uid, ['last_stage_id']);
        $playerLastStageId = (int)($playerStageInfo['last_stage_id'] ?? 0);
        foreach ($staticMonthCardList as &$value) {
            if(!$activityId){
                $value['image'] =  C("HYPER.IMG_URL") . $value['image'];
                //常驻月卡:一次性查看红点
                $lastCheckTime = Redis("Player")->getPlayerCheckTime($this->uid, 'month_card:'.$value['id']);
                if(!$lastCheckTime){
                    Redis("Player")->setPlayerCheckTime($this->uid, 'month_card:'.$value['id'], $time, $this->playerExpireTime);
                    $updateFlag = 1;
                }
            }
            $value['daily_rewards'] = Static_Data::getRewardDetailInfo($value['reward_detail_id']);
            $value['daily_rewards']['awards'] = tt_get_view_rewards($value['daily_rewards']['awards']);
            $value['buy_rewards'] = Static_Data::getRewardDetailInfo($value['buy_reward_detail_id']);
            $value['buy_rewards']['awards'] = tt_get_view_rewards($value['buy_rewards']['awards']);
            //月卡总奖励合并
            $totalAwards = [];
            foreach ([1 => $value['buy_reward_detail_id'] , $value['duration_day'] =>$value['reward_detail_id']] as $multiple => $detailId){
                $detailInfo = Static_Data::getRewardDetailInfo($detailId);
                foreach ($detailInfo['awards'] as $awards){
                    $str = tt_create_rkey(array($awards[0] ,$awards[1]));
                    if(!isset($totalAwards[$str])){
                        $totalAwards[$str] = $awards;
                    }else{
                        $num = (int)($awards[2] * $multiple);
                        $totalAwards[$str][2] += $num;
                    }
                }
            }
            $value['all_reward'] = [];
            if(!empty($totalAwards)){
                $value['all_reward'] = tt_get_view_rewards(array_values($totalAwards));
            }
        }
        if(!empty($staticMonthCardList)){
            foreach ($staticMonthCardList as &$value) {
                if(empty($value['buy_type'])){
                    //金额显示处理
                    $value['init_buy_money'] = M('User_Payment')->getInitPrice($value['init_buy_money']);
                    $value['buy_num'] = M('User_Payment')->getInitPrice($value['buy_num']);
                }
                $value['init_buy_num'] = $value['buy_num'];
                $nextRewardTime = $todayTime + 86400;
                //状态:未购买
                $value['state'] = 0;
                $value['has_reward'] = 0;
                //剩余几天
                $value['left_days'] = 0;
                $value['rebate_type'] = 0;
                $value['rebate'] = 1;
                // 新老玩家 stage_id 过滤（未购买时也需过滤）
                if($fundOpenTime > 0 && $playerCreateTime >= $fundOpenTime) {
                    $monthCardStageId = (int)($value['stage_id'] ?? 0);
                    if($monthCardStageId > 0 && $playerLastStageId < $monthCardStageId) {
                        continue;
                    }
                }
                $playerMonthCardRow = $this->redis->getPlayerMonthCard($this->uid, $value['id'], ['end_time','reward_time','month_card_id', 'buy_times']);
                $value['player_buy_times'] = !empty($playerMonthCardRow['buy_times']) ? $playerMonthCardRow['buy_times'] : 0;
                if(empty($playerMonthCardRow)){
                    continue;
                }
                //已购买过月卡
                if(!empty($playerMonthCardRow['end_time'])){
                    $value['state'] = 2;//到期
                    $staticActivityInfo = Static_Data::getActivityInfo($value['activity_id']);
                    if($playerMonthCardRow['end_time'] > $time){//未到期
                        $value['state'] = 1;
                        if(!isset($playerMonthCardRow['reward_time']) || $playerMonthCardRow['reward_time'] < $todayTime){//今天未领取
                            $value['has_reward'] = 1;
                            $nextRewardTime = $todayTime;
                        }
                        if(!empty($value['activity_id'])){
                            if($staticActivityInfo['type'] == Constant_Param::ACTIVITY_TYPE_TEAM_TRAIN_SECRET){
                                if(empty($playerMonthCardRow['reward_time'])){//未领取
                                    $value['left_days'] = $value['duration_day'];
                                }else{
                                    //reward_end_time是59:59要+1
                                    $value['left_days'] = intval(($staticActivityInfo['reward_end_time']+1 - $nextRewardTime)/86400);
                                }
                            }else{
                                $value['left_days'] = intval(($playerMonthCardRow['end_time'] - $nextRewardTime)/86400);
                            }
                        }else{
                            $value['left_days'] = intval(($playerMonthCardRow['end_time'] - $nextRewardTime)/86400);
                        }
                    }
                    //临时方案，活动月卡达到购买限制次数 to delete
                    if(!empty($value['activity_id'])) {
                        $staticActivityInfo = Static_Data::getActivityInfo($value['activity_id']);
                        //排除扑克牌月卡 || 过滤夏季卡
                        $type = $staticActivityInfo['type'];
                        if(!empty($staticActivityInfo['pid'])) {
                            $staticPidActivityInfo = Static_Data::getActivityInfo($staticActivityInfo['pid']);
                            $type = $staticPidActivityInfo['type'];
                        }
                        if($type != Constant_Param::ACTIVITY_POKER && $type != Constant_Param::ACTIVITY_GUESS_CARD){
                            $value['state'] = 1;
                        }

                    }
                }
                $isShow = 1;
                if(!empty($value['activity_id'])) {
                    //非活动期间则未购买过，则不展示
                    $staticActivityInfo = Static_Data::getActivityInfo($value['activity_id']);
                    $activityEndTime = $staticActivityInfo['reward_end_time'];
                    if(empty($staticActivityInfo['state']) || $time > $staticActivityInfo['reward_end_time'] || $time < $staticActivityInfo['start_time']) {
                        if(empty($playerMonthCardRow['end_time']) || $playerMonthCardRow['end_time'] < $time) {
                            $isShow = 0;
                        }
                    }
                }
                if($isShow){
                    $list[] = $value;
                }
            }
        }
        if($updateFlag){
            //更新月卡红点
            M('User_Flag')->triggerFlag($this->uid, 'monthCard');
        }
        $result = array(
            'list' => $list,
            'today_zero_time' => $todayTime,
            'activity_end_time' => $activityEndTime,
            'content' => $staticActivityInfo['content'] ?? '',
            'image' => $staticActivityInfo['image'] ?? '',
            'image_bg' => $staticActivityInfo['image_bg'] ?? '',
            'icon' => $staticActivityInfo['icon'] ?? '',
        );
        return $result;
    }

    /**
     * 购买月卡
     * @param $id
     * @param $extra
     * @return mixed
     * @throws Exception
     */
    public function byMonthCard($id, $extra){
        //添加防并发锁
        $this->addLock();
        $time = tt_time();
        //获取月卡信息
        $monthCardRow = Static_Data::getMonthCardInfo($id);
        if(empty($monthCardRow)) {
            E(Constant_Status::MONTH_CARD_NOT_EXIST);
        }
        //检测活动有效期
        if(!empty($monthCardRow['activity_id'])) {
            $staticActivity = Static_Data::getActivityInfo($monthCardRow['activity_id']);
            if(empty($staticActivity['state']) ||$time >= $staticActivity['reward_end_time'] || $time < $staticActivity['start_time']) {
                E(Constant_Status::ACTIVITY_NOT_EXIST);
            }
        }
        $playerMonthCardRow = $this->redis->getPlayerMonthCard($this->uid, $id, ['end_time','reward_time','month_card_id', 'create_time', 'buy_times']);

        //限购次数验证
        $playerMonthCardRow['buy_times'] = !empty($playerMonthCardRow['buy_times']) ? $playerMonthCardRow['buy_times'] : 0;
        if (!empty($monthCardRow['buy_limit_num']) && $playerMonthCardRow['buy_times'] >= $monthCardRow['buy_limit_num']){
            E(Constant_Status::MONTH_CARD_BUY_LIMIT);
        }

        //若活动月卡，如果续费日期已经超出活动结束时间，则不允许续费
        if(!empty($monthCardRow['activity_id'])){
            if(!empty($playerMonthCardRow['end_time']) && $playerMonthCardRow['end_time'] >= $staticActivity['reward_end_time']) {
                E(Constant_Status::MONTH_CARD_NOT_EXPIRE);
            }
        }

        //周卡只能过期后再买
        if ($monthCardRow['type'] == 3 && $playerMonthCardRow['end_time'] > $time) {
            E(Constant_Status::MONTH_CARD_ONLY_BUY_ONE);
        }

        $rebate = 1;
        $monthCardRow['buy_num'] = (int)($rebate * $monthCardRow['buy_num']);
        $args = array_merge($extra, array(
            'type' => Constant_Param::NON_TYPE_MONTHCARD,
            'type_id' => $id,
            'payment_id' => $id,
            'num' => $monthCardRow['buy_num'],
            'name' => $monthCardRow['name'],
            //当前过期时间
            'extra' => $playerMonthCardRow['end_time'],
        ));

        $exchange = array();
        M("User_Payment")->setArgs($args);
        list($payOk, $result) = M('User_Player')->pay($exchange);
        return $result;
    }

    /**
     * [addMonthCard 购买月卡成功后的回调发货]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $monthCardId [description]
     * @param    array        $exchange    [description]
     */
    public function addMonthCard($monthCardId ,$exchange = array()){
        $time = tt_time();
        $todayTime = tt_today_zero();
        $monthCardRow = Static_Data::getMonthCardInfo($monthCardId);
        if(empty($monthCardRow)) {
            E(Constant_Status::PARAM_ERROR);
        }
        //获取用户购买月卡记录
        $playerMonthCardRow = $this->redis->getPlayerMonthCard($this->uid, $monthCardId, ['end_time','reward_time','month_card_id','reward_times','finish_time', 'buy_times']);
        $playerMonthCardRow['buy_times'] = !empty($playerMonthCardRow['buy_times']) ? $playerMonthCardRow['buy_times'] : 0;

        //限购次数验证
        if (!empty($monthCardRow['buy_limit_num']) && $playerMonthCardRow['buy_times'] >= $monthCardRow['buy_limit_num']){
            E(Constant_Status::MONTH_CARD_BUY_LIMIT);
        }

        //是否已购月卡
        if(empty($playerMonthCardRow) || $playerMonthCardRow['end_time'] < $time){//未购月卡或月卡已过期
            $playerMonthCardRow['player_id'] = $this->uid;
            $playerMonthCardRow['create_time'] = $time;
            $playerMonthCardRow['end_time'] = $todayTime;
            $playerMonthCardRow['reward_times'] = 0;
            $playerMonthCardRow['finish_time'] = 0;
        }
        $playerMonthCardRow['month_card_id'] = $monthCardId;
        $playerMonthCardRow['end_time'] += (int)$monthCardRow['duration_day'] * 86400;
        $playerMonthCardRow['buy_times'] += 1;
        //更新用户领取记录
        $this->redis->setPlayerMonthCard($this->uid, $monthCardId, $playerMonthCardRow, $this->playerExpireTime);
        //发放奖励
        $exchangeResult = array();
        if($monthCardRow['buy_reward_detail_id']){
            $rewardInfo = Static_Data::getRewardDetailInfo($monthCardRow['buy_reward_detail_id']);
            if(isset($rewardInfo['awards']) && $rewardInfo['awards']) {
                foreach($rewardInfo['awards'] as $award) {
                    tt_reward_to_exchange(array($award), $exchange);
                }
            }
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        $result = array(
            'exchange' => $exchangeResult,
            'end_time' => $playerMonthCardRow['end_time'],
            'month_card' => [
                'type' => $monthCardRow['type'],
                'subtype' => $monthCardRow['sub_type'],
            ],
        );
        //月卡购买活动
        M('Common_Tracer')->activity(array(
            Constant_Param::ACTIVITY_NO_SPECIFIC_MONTH_CARD_BUY => 1,
            Constant_Param::ACTIVITY_MONTH_CARD_BUY => 1,
        ), $this->uid, $time, array(
            Constant_Param::ACTIVITY_MONTH_CARD_BUY => $monthCardRow['id'],
        ), tt_monday_date_format());
        //更新月卡红点
        M('User_Flag')->triggerFlag($this->uid, 'monthCard');
        //活动月卡购买玩家++
        if(!empty($monthCardRow['activity_id'])){
            $activityRow = Static_Data::getActivityInfo($monthCardRow['activity_id']);
            $expireSeconds = $activityRow['reward_end_time'] + 86400 * 7 - $time;
            $this->redis->addActivityMonthPlayerList($monthCardRow['activity_id'], $monthCardId, $this->uid, $expireSeconds);
            //更新活动月卡红点
            M('User_Activity')->triggerFlag($activityRow['type'], $monthCardRow['activity_id'], $activityRow['pid'], $activityRow['group']);
        }
        return $result;
    }


    /**
     * 领取月卡每日奖励
     * @param $id
     * @return array
     * @throws Exception
     */
    public function rewardMonthCard($id) {
        $this->addLock();
        $time = tt_time();
        $todayTime = tt_today_zero();
        $staticMonthCardInfo = Static_Data::getMonthCardInfo($id);
        //月卡已下架或不存在
        if(empty($staticMonthCardInfo) || $staticMonthCardInfo['state'] != 1){
            E(Constant_Status::MONTH_CARD_NOT_EXIST);
        }
        //检测卡包奖励是否配置
        if(!$staticMonthCardInfo['reward_detail_id']) {
            E(Constant_Status::PARAM_ERROR);
        }
        //购买记录
        $playerMonthCardRow = $this->redis->getPlayerMonthCard($this->uid, $id, ['end_time','reward_time','finish_time', 'reward_times', 'buy_times']);
        if(empty($playerMonthCardRow)){
            E(Constant_Status::MONTH_CARD_NOT_BUY);
        }
        //检测月卡有效期
        if($playerMonthCardRow['end_time'] < $time){
            E(Constant_Status::MONTH_CARD_HAS_EXPIRE);
        }
        //检测今日是否可领
        if($playerMonthCardRow['reward_time'] >= $todayTime){
            E(Constant_Status::MONTH_CARD_RECEIVED);
        }
        $exchange = array();
        $multiple = 1;
        $rewardDetail = Static_Data::getRewardDetailInfo($staticMonthCardInfo['reward_detail_id']);

        //领奖次数需要累加
        $hIncrByRewardTimes = 1;
        if(!empty($staticMonthCardInfo['activity_id'])){
            if(!empty($playerMonthCardRow['finish_time'])){
                E(Constant_Status::MONTH_CARD_RECEIVED);
            }
            if(!empty($playerMonthCardRow['reward_times']) && $playerMonthCardRow['reward_times'] >= $staticMonthCardInfo['duration_day']){
                if (empty($playerMonthCardRow['buy_times']) || $playerMonthCardRow['buy_times'] <= 1){
                    E(Constant_Status::MONTH_CARD_RECEIVED);
                }else{
                    $hIncrByRewardTimes = 0;
                    //更新用户领取记录
                    $this->redis->setPlayerMonthCard($this->uid, $id, ['reward_times' => 1], $this->playerExpireTime);
                }
            }
            $activityInfo = Static_Data::getActivityInfo($staticMonthCardInfo['activity_id']);
            if(empty($activityInfo['state']) || $time < $activityInfo['start_time'] || $time > $activityInfo['reward_end_time']){
                E(Constant_Status::MONTH_CARD_HAS_EXPIRE);
            }

            //领取购买之前天数的奖励且首次
            if(in_array($staticMonthCardInfo['type'], self::PRE_REWARDS) && empty($playerMonthCardRow['reward_times'])){
                //计算多少天未领的
                $multiple += intval(($time - $activityInfo['start_time'])/86400);
            }
        }

        tt_reward_to_exchange($rewardDetail['awards'], $exchange, $multiple);
        $exchangeResult = M('User_Player')->exchange($exchange);
        //更新领奖时间
        $this->redis->setPlayerMonthCard($this->uid, $id, ['reward_time'=>$todayTime], $this->playerExpireTime);
        //增加玩家月卡领奖次数
        if ($hIncrByRewardTimes){
            $this->redis->addPlayerMonthCardTimes($this->uid, $id);
        }
        //累计月卡领奖次数
        $this->redis->hIncrByPlayerMonthCardTimes($this->uid, $id, 'total_reward_times', 1);
        //更新月卡红点
        M('User_Flag')->triggerFlag($this->uid, 'monthCard');
        if(!empty($staticMonthCardInfo['activity_id'])){
            $activityRow = Static_Data::getActivityInfo($staticMonthCardInfo['activity_id']);
            //更新活动月卡红点
            M('User_Activity')->triggerFlag($activityRow['type'], $staticMonthCardInfo['activity_id'], $activityRow['pid'], $activityRow['group']);
        }
        $result = array(
            'month_card_id' => $id,
            'reward_time' => $todayTime,
            'exchange' => $exchangeResult,
        );
        return $result;
    }

    /**
     * @desc 更新月卡/季卡红点
     * @return int|array
     * @throws Exception
     */
    public function queueUpdateFlag($activityId = 0){
        $typeRewardList = [];
        $nowTime = tt_time();
        $monthCardList = Static_Data::getAllMonthCardList();

        //开关
        $advertisingSwitch = M('User_Function')->isOpen(Model_User_Function::SWITCH_ADVERTISING);

        if(!empty($monthCardList)){
            $todayTime = tt_today_zero();
            foreach ($monthCardList as $monthCardId) {
                //月卡详情
                $staticMonthCardRow = Static_Data::getMonthCardInfo($monthCardId);
                if(!$activityId && !empty($staticMonthCardRow['activity_id'])){
                    continue;
                }
                if($activityId && $staticMonthCardRow['activity_id'] != $activityId){
                    continue;
                }
                //观影月卡配合观影开关
                if (!$advertisingSwitch && $staticMonthCardRow['type'] == self::TYPE_ADVERTISING) {
                    continue;
                }

                if(!empty($typeRewardList[$staticMonthCardRow['type']])) {
                    continue;
                }

                if (!isset($typeRewardList[$staticMonthCardRow['type']])) {
                    $typeRewardList[$staticMonthCardRow['type']] = 0;
                }

                //球衣
                if ($staticMonthCardRow['type'] == self::UNIFORM_MONTH_CARD_TYPE && !M('User_Function')->isOpen(Model_User_Function::SWITCH_UNIFORM)){
                    continue;
                }

                //常驻月卡:一次性查看红点
                if(!$activityId){
                    $lastCheckTime = Redis("Player")->getPlayerCheckTime($this->uid, 'month_card:'.$monthCardId);
                    if(empty($lastCheckTime)){
                        $typeRewardList[$staticMonthCardRow['type']]++;
                        continue;
                    }
                }

                //用户购买月卡记录
                $playerMonthCardRow = $this->redis->getPlayerMonthCard($this->uid, $monthCardId, ['end_time', 'reward_time']);
                if(empty($playerMonthCardRow['end_time'])){
                    continue;
                }
                //月卡未过期
                if($playerMonthCardRow['end_time'] > $nowTime){
                    //当天未领取
                    if((int)$playerMonthCardRow['reward_time'] < $todayTime) {
                        $typeRewardList[$staticMonthCardRow['type']]++;
                    }
                }
            }
        }
        $result = $typeRewardList;
        if($activityId){
            return array_sum($result);
        }
        //更新红点
        M('User_Flag')->setPlayerFlag(['month_card' => $result]);
        Redis()->commitMulti();
        return array(
            'month_card' => $result,
        );
    }

    /**
     * 补发活动月卡玩家未领取的奖励
     * @return bool
     * @throws Exception
     */
    public function cronSendActivityMonthCardReward($activityType = Constant_Param::ACTIVITY_TYPE_MONTH_CARD){
        $finishActivityIds = array();
        $serverList = Static_Data::getOpenServerList();
        foreach ($serverList as $serverRow){
            //已结束的活动
            $activityList = Static_Data::getTypeLastFinishActivity($serverRow['id'], $activityType);
            if(empty($activityList)){
                continue;
            }
            $nowTime = tt_time();
            foreach ($activityList as $row){
                $activityInfo = Static_Data::getActivityInfo($row['id']);
                if(empty($activityInfo['state']) || $nowTime < $activityInfo['reward_end_time'] || $activityInfo['type'] != $activityType){
                    continue;
                }
                //结束超过1天
                if($nowTime > $activityInfo['reward_end_time'] + 86400){
                    continue;
                }
                if(isset($finishActivityIds[$activityInfo['id']])){
                    continue;
                }
                //队列处理
                $this->redis->triggerSendActivityMonthCardRewrad($activityInfo['id']);
                $finishActivityIds[$activityInfo['id']] = $activityInfo['id'];
                Redis()->commitMulti();
            }
        }
        return true;
    }

    /**
     * 补发活动月卡奖励邮件
     * @param $activityId
     * @return bool
     * @throws Exception
     */
    public function queueSendActivityMonthCardReward($activityId){
        $nowTime = tt_time();
        $activityInfo = Static_Data::getActivityInfo($activityId);
        if(empty($activityInfo['state']) || $nowTime < $activityInfo['reward_end_time']){
            return false;
        }
        $staticMonthCardList = Static_Data::getMonthCardList(0, $activityId);
        if(empty($staticMonthCardList)){
            return false;
        }
        //锁
        $lockKey = tt_create_rkey(array('QUEUE_SEND_ACTIVITY_MONTH_CARD_REWARD_LOCK', $activityId));
        $lockResult = $this->addLock($lockKey, 86400 * 3, false);
        if(!$lockResult){
            return false;
        }
        foreach ($staticMonthCardList as $row){
            if(empty($row['message_id'])){
                continue;
            }
            $staticMessage = Static_Data::getMessageById($row['message_id']);
            if(empty($staticMessage['is_trends_reward'])){
                continue;
            }
            $monthCardId = $row['id'];
            //已解锁玩家列表
            $unlockUidList = $this->redis->getActivityMonthPlayerList($activityId, $monthCardId);
            if(empty($unlockUidList)){
                continue;
            }
            foreach ($unlockUidList as $playerId){
                Redis()->clear();
                //判断用户是否已过期，已过期,不处理
                $playerInfo = Redis("Player")->getPlayerById($playerId, array('expire_time'));
                if($playerInfo['expire_time'] < $nowTime){
                    continue;
                }
                $playerMonthCard = $this->redis->getPlayerMonthCard($playerId, $monthCardId);
                if(empty($playerMonthCard['end_time']) || empty($playerMonthCard['create_time']) || !empty($playerMonthCard['finish_time'])){
                    continue;
                }

                if(empty($playerMonthCard['reward_times'])){
                    $playerMonthCard['reward_times'] = 0;
                }
                //领奖完毕
                $leftDays = $row['duration_day'] - $playerMonthCard['reward_times'];
                if($leftDays <= 0){
                    continue;
                }
                //发送奖励邮件
                M('User_Message')->setPlayerId($playerId)->createPlayerMessage($staticMessage, array($row['name'], $leftDays), $row['reward_detail_id'], $leftDays);
                //更新领奖时间
                $this->redis->setPlayerMonthCard($playerId, $monthCardId, ['finish_time'=>$nowTime, 'reward_time'=>$nowTime], 0);
                //增加玩家月卡领奖次数
                $this->redis->addPlayerMonthCardTimes($playerId, $monthCardId, $leftDays);
                Redis()->commitMulti();
            }
        }
        return true;
    }

    /**
     * 是否购买指定类型子类型月卡
     * @param $type
     * @param $subtype
     * @return bool
     * @throws Exception
     */
    public function isBuyTypeMonthCard($type, $subtype)
    {
        $staticMonthCardList = Static_Data::getMonthCardList($type);
        $subtypeMonthCard = [];
        foreach ($staticMonthCardList as $staticMonthCard) {
            if ($staticMonthCard['sub_type'] == $subtype) {
                $subtypeMonthCard = $staticMonthCard;
                break;
            }
        }

        if (!$subtypeMonthCard) {
            return false;
        }

        $nowTime = tt_time();
        $playerMonthCard = $this->redis->getPlayerMonthCard($this->uid, $subtypeMonthCard['id'], ['end_time']);
        if (!$playerMonthCard['end_time'] || $playerMonthCard['end_time'] < $nowTime) {
            return false;
        }

        return true;
    }

    /**
     * 月卡红点
     * @param $activityId
     * @return int
     * @throws Exception
     */
    public function getMonthCardFlag($activityId){
        $falg = 0;
        $nowTime = tt_time();
        $todayTime = tt_today_zero();
        $staticMonthCardList = Static_Data::getMonthCardList(0, $activityId);
        if($staticMonthCardList){
            foreach ($staticMonthCardList as $value){
                //用户购买月卡记录
                $playerMonthCardRow = $this->redis->getPlayerMonthCard($this->uid, $value['id'], ['end_time', 'reward_time']);
                if(empty($playerMonthCardRow['end_time'])){
                    continue;
                }
                //月卡未过期
                if($playerMonthCardRow['end_time'] > $nowTime){
                    //当天未领取
                    if((int)$playerMonthCardRow['reward_time'] < $todayTime) {
                        $falg = $value['id'];
                        break;
                    }
                }
            }
        }
        return $falg;
    }


}
