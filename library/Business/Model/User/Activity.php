<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Activity.php
 * 摘    要: 活动逻辑层
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/05/11
 */

class Model_User_Activity extends Model_User_Base {
    /**
     * 活动数据延期过期时间
     */
    const DELAY_EXPIRE_TIME = 86400 * 7;

    /**
     * 活动分组
     */
    const ACTIVITY_GROUP = [0, 1, 2, 3];

    //活动批量次数
    const ACTIVITY_BATCH_TIMES = 10;

    /**
     * 每日重置任务进度
     */
    const ACTIVITY_DETAIL_DAY = 1;

    /**
     * 每周重置任务进度
     */
    const ACTIVITY_DETAIL_WEEK = 2;

    /**
     * 父活动最大层级
     */
    const PID_MAX_LAYER = 3;

    const REWARD_STATUS_NOT_LIMIT  = 0; //不可领取
    const REWARD_STATUS_ALLOW_GAIN = 1; //可领取
    const REWARD_STATUS_HAS_GAIN   = 2; //已领取

    //特殊活动对应的红点逻辑函数
    private $flagFuncList = [
        Constant_Param::ACTIVITY_TYPE_DAY_PAY_SUM     => 'flagDayPaySum',//每日特惠
        Constant_Param::ACTIVITY_TYPE_ELITE_SCOUT     => 'flagEliteScout',
        Constant_Param::ACTIVITY_TYPE_CARD_SHOP       => 'flagCardShop',//活动卡包
        Constant_Param::ACTIVITY_TYPE_TEAM_INSPIRE    => 'flagInspire',//球队激励
        Constant_Param::ACTIVITY_TYPE_REGULAR_GIFT    => 'flagGiftType',//新手礼包
        Constant_Param::ACTIVITY_TYPE_GIFT_TIME_LIMIT => 'flagGiftTimeLimit',//限时礼包
        Constant_Param::ACTIVITY_TYPE_JIU_GONG_GE     => 'flagJiugongge',//九宫格活动
        Constant_Param::ACTIVITY_TYPE_MONOPOLY        => 'flagMonopoly',//强手棋活动
        Constant_Param::ACTIVITY_TYPE_MOMENT          => 'flagMoment',//巨星时刻
        Constant_Param::ACTIVITY_TYPE_BOSS            => 'flagActivityBoss',//活动Boss
        Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE    => 'flagActivityTeamDefense',//活动球队保卫战
        Constant_Param::ACTIVITY_TYPE_MONTH_CARD      => 'flagActivityMonthCard',//活动月卡
        Constant_Param::ACTIVITY_CHRISTMAS            => 'flagActivityChristmas',//圣诞大战
        Constant_Param::ACTIVITY_STAGE                => 'flagActivityStage',//活动闯关
        Constant_Param::ACTIVITY_GATHER               => 'flagActivityGather',//集卡
        Constant_Param::ACTIVITY_NEW_HAND_SEVEN       => 'flagActivityNewHand',//新手7+14日
        Constant_Param::ACTIVITY_NEW_HAND_FOURTEEN    => 'flagActivityNewHand',//新手7+14日
        Constant_Param::ACTIVITY_AMASS_FORTUNES       => 'flagActivityAmassFortunes',//招财进宝
        Constant_Param::ACTIVITY_COLLECT_FONT         => 'flagActivityCollectFont',//集字
        Constant_Param::ACTIVITY_ALL_STAR             => 'flagActivityAllStar',//全明星
        Constant_Param::ACTIVITY_BLIND_BOX            => 'flagActivityBlindBox',//盲盒
        Constant_Param::ACTIVITY_STAGE_PASSPORT       => 'flagActivityStagePassport',//征程通行证
        Constant_Param::ACTIVITY_SHOOTING_TRAINING    => 'flagActivityShootingTraining',//投篮训练
        Constant_Param::ACTIVITY_MINING_DIAMONDS      => 'flagMiningDiamondsRed',//钻石开采
        Constant_Param::ACTIVITY_ANNUAL_AWARDS        => 'flagActivityAnnualAwards',//最佳阵容评选(年度颁奖典礼)
        Constant_Param::ACTIVITY_CONSUME_RESOURCE_SCORE=> 'flagActivityResourceScore',//消耗资源道具累积积分活动
        Constant_Param::ACTIVITY_TYPE_TRAIN            => 'flagActivityWheelTrain',//训练营活动(其实就是转盘)
        Constant_Param::ACTIVITY_CHEQUER               => 'flagActivityChequer',//球员集结活动
        Constant_Param::ACTIVITY_TYPE_SHOP             => 'flagActivityShop',//活动商城
        Constant_Param::ACTIVITY_INVEST                => 'flagActivityInvest',//商业投资活动
        Constant_Param::ACTIVITY_POKER                 => 'flagActivityPoker',//扑克牌投票活动
        Constant_Param::ACTIVITY_PASSPORT              => 'flagActivityPassportRed',//活动通行证红点
        Constant_Param::ACTIVITY_DOLL                  => 'flagActivityDoll',//抓抓乐红点
        Constant_Param::ACTIVITY_EGG                   => 'flagActivityEgg',//砸金蛋红点
        Constant_Param::ACTIVITY_UNION_TRAIN           => 'flagActivityUnionTrain',//联合特训
        Constant_Param::ACTIVITY_TYPE_WHEEL            => 'flagActivityWheel',//转盘
        Constant_Param::ACTIVITY_TYPE_GIFT_CHAIN       => 'flagActivityGiftChain',//连锁礼包红点
        Constant_Param::ACTIVITY_TYPE_TAOBAO_CEILING   => 'flagActivityTaoBaoCeiling',//淘宝二楼活动
        Constant_Param::ACTIVITY_TYPE_TREASURE         => 'flagActivityTreasure',//宝藏活动
        Constant_Param::ACTIVITY_TYPE_COURT_TREASURE     => 'flagActivityTreasure',//球场宝藏换皮活动
        Constant_Param::ACTIVITY_TYPE_BIG_THREE        => 'flagActivityBigThree',//传奇3v3活动
        Constant_Param::ACTIVITY_TYPE_PUMPING          => 'flagActivityPumping',//欧气抽活动
        Constant_Param::ACTIVITY_TYPE_FIRST_PAY_GIFT   => 'flagActivityFirstPayGift',//首充礼包
        Constant_Param::ACTIVITY_TYPE_OPTIONAL_GIFT    => 'flagActivityOptionalGift',//自选礼包
        Constant_Param::ACTIVITY_AUSPICIOUS_STAR       => 'flagActivityAuspiciousStar',//吉星高照
        Constant_Param::ACTIVITY_FLOP                  => 'flagActivityFlop',//翻牌子
        Constant_Param::ACTIVITY_MASCOT_GIFT           => 'flagActivityMascotGift',//吉祥好物
        Constant_Param::ACTIVITY_PASSPORT_COMMON       => 'flagActivityPassportCommonRed',//活动通行证红点(通用)
        Constant_Param::ACTIVITY_DUNK                  => 'flagActivityDunkRedRed',//扣篮大赛
        Constant_Param::ACTIVITY_TYPE_FUND_UNION       => 'flagActivityFundUnion',//基金合集
        Constant_Param::ACTIVITY_RED_PACKET            => 'flagActivityRedPacket',//红包
        Constant_Param::ACTIVITY_TYPE_ARM_BANDIT       => 'flagActivityArmBandit',//心想事成活动
        Constant_Param::ACTIVITY_TYPE_STAR_MATCH       => 'flagActivityStarMatch',//球星对对碰活动
        Constant_Param::ACTIVITY_GACHAPON              => 'flagActivityGachapon',//扭蛋活动
        Constant_Param::ACTIVITY_TYPE_NEW_GACHAPON     => 'flagActivityNewGachapon',//新版扭蛋活动
        Constant_Param::ACTIVITY_TYPE_SPRINT             => 'flagActivitySprint',//达人冲刺活动
    ];

    /**
     * 多条件活动类型列表逻辑函数(每次获取)
     */
    private $complexTypeFuncList = [
        Constant_Param::ACTIVITY_STAR_CARD_QUALITY_TIMES    => 'complexTypeCardStarQuality',//星级品质卡
    ];

    /**
     * 活动期间内第一次获取
     */
    private $firstTypeFuncList = [
        Constant_Param::ACTIVITY_STADIUM_BUILD_NUM          => 'firstTypeStadiumBuild',//球馆建设
    ];

    /**
     * 临时目标数量值 2维数组[type][refer](避免重复取数据)
     * @var array
     */
    private $tmpReferAmountList = [];

    /**
     * @desc 获取领奖时间未结束的类型活动(只有一条活动生效)
     * @param $type
     * @param $endKeyName string 要比较的结束时间，默认为reward_end_time
     * @return array
     * @throws Exception
     */
    public function getTypeActivityRewardEndTime($type, string $endKeyName = 'reward_end_time') {
        if (!isset(Constant_HashMap::$oneActivityTypeList[$type])) {
            E(Constant_Status::DATA_EXCEPTION);
        }
        $result = array();
        $nowTime = tt_time();
        $typeActivityList = Static_Data::getTypeActivityListRewardEndTime($this->serverId, $type);
        foreach($typeActivityList as $activityInfo) {
            if(!$activityInfo[$endKeyName] || ($nowTime >= $activityInfo['start_time'] && $nowTime < $activityInfo[$endKeyName]) && empty($activityInfo['pid'])) {
                $result = Static_Data::getActivityInfo($activityInfo['id']);
                //淘宝二楼活动：渠道限制
                if($type == Constant_Param::ACTIVITY_TYPE_TAOBAO_CEILING && !M('User_Player')->getLimitChannel($result, Constant_Param::SERVER_RELATION_ACTIVITY)){
                    continue;
                }
                $result['batch_no'] = date('Ymd', $activityInfo['start_time']);
                break;
            }
        }
        return $result;
    }

    /**
     * @desc 子活动列表
     * @param $pid
     * @return array
     * @throws Exception
     */
    public function getSubList($pid) {
        $staticActivityInfo = Static_Data::getActivityInfo($pid);
        if (!$staticActivityInfo) {
            E(Constant_Status::PARAM_ERROR);
        }
        $this->getActivityTimeByPlayer($staticActivityInfo);
        $sublist = Static_Data::getActivitySubList($pid);
        $list = [];
        $nowTime = tt_time();
        foreach ($sublist as $activity) {
            //没到时间或者过期的
            if ($activity['start_time'] > $nowTime || (!empty($activity['reward_end_time']) && $activity['reward_end_time'] < $nowTime)) {
                continue;
            }
            $list[] = $activity;
        }
        $activityIds = array_column($list, 'id');
        $flagList = M('User_Flag')->getActivityListFlag($activityIds);

        $this->subListExtra($staticActivityInfo['type'], $list);

        return [
            'start_time' => $staticActivityInfo['start_time'],
            'reward_end_time' => $staticActivityInfo['reward_end_time'],
            'list' => $list,
            'flag_list' => $flagList,
        ];
    }

    /*
     * 首页常驻列表
     */
    public function permanentList(){
        $playerInfo = Redis('Player')->getPlayerById($this->uid, ['user_code', 'player_name', 'image', 'team_id','team_icon_id',
            'level', 'vip', 'vip_exp', 'state', 'channel', 'third_uid', 'create_time', 'mobile', 'server_id', 'user_id']);
        $playerInfo['id'] = $this->uid;
        $playerInfo['season_level'] = M('User_Season')->getLevel($this->uid);
        $playerInfo['max_season_level'] = M('User_Season')->getLevel($this->uid, 'max_level');
        list($isNewComer, , $endTime) = M('User_Player')->checkNewComer(Model_User_Player::NEW_COMER_DAY, $playerInfo);

        $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('new_seven_type', 'open_new_fourteen_time', 'new_hand_send_reward_time'));

        $list = [];//['activity_id' => 0,'reward_end_time' => $endTime,'activity_type' => 0, 'link_url=>'','icon'=>'']

        $activityIds = [];
        $sevenDay = [
            'activity_id'     => 0,
            'reward_end_time' => $endTime,
            'new_seven_type'  => 0,
            'type'            => 0,//1:7天 2:14天
        ];

        //新手7日类型配置
        $newHandParam = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_NEW_HAND, true);

        $newHandType = $newHandParam['new_hand_type'];
        //7日内
        if($isNewComer) {
            //新注册
            if (empty($playerExtra['new_seven_type'])){
                //设置新手7日类型
                Redis('PlayerExtra')->savePlayerExtra($this->uid, ['new_seven_type' => $newHandType], $this->playerExpireTime);
                $playerExtra['new_seven_type'] = $newHandType;
            }

            if ($playerExtra['new_seven_type'] == 1){
                $static7DayActivity = M('User_Activity')->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_TYPE_NEW_COMER);
                if ($static7DayActivity) {
                    $activityIds[] = $static7DayActivity['id'];
                    $sevenDay['activity_id'] = $static7DayActivity['id'];
                    //是否开放
                    $isOpen = $this->activityIsOpen($static7DayActivity['type']);
                    if(!empty($isOpen)) {
                        array_push($list, [
                            'activity_id' => $static7DayActivity['id'],
                            'activity_type' => $static7DayActivity['type'],
                            'reward_end_time' => $endTime,
                            'link_url' => $static7DayActivity['link_url'],
                            'icon' => $static7DayActivity['icon'],
                        ]);
                    }
                }
            }elseif ($playerExtra['new_seven_type'] == 2){
                $static7DayActivity = M('User_Activity')->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_NEW_HAND);
                if ($static7DayActivity) {
                    $activityIds[] = $static7DayActivity['id'];
                    $sevenDay['activity_id'] = $static7DayActivity['id'];
                    $isOpen = $this->activityIsOpen($static7DayActivity['type']);
                    if(!empty($isOpen)) {
                        array_push($list, [
                            'activity_id' => $static7DayActivity['id'],
                            'activity_type' => $static7DayActivity['type'],
                            'reward_end_time' => $endTime,
                            'link_url' => $static7DayActivity['link_url'],
                            'icon' => $static7DayActivity['icon'],
                        ]);
                    }
                }
            }
            $sevenDay['new_seven_type'] = $playerExtra['new_seven_type'];
            $sevenDay['type']           = 1;
        }else{
            //第二种才有14天阶段的新手
            if ($newHandType == 2 || !empty($playerExtra['open_new_fourteen_time'])){
                //未开启14天新手
                if (empty($playerExtra['open_new_fourteen_time'])){
                    $openNewFourteenTime = strtotime(date('Ymd'));
                    //设置新手7日类型
                    Redis('PlayerExtra')->savePlayerExtra($this->uid, ['open_new_fourteen_time' => $openNewFourteenTime], $this->playerExpireTime);

                    $playerExtra['open_new_fourteen_time'] = $openNewFourteenTime;

                    //触发添加修复新手7日数据
                    M('User_Player')->triggerRepairNewHand($this->uid);

                    //第二阶段(新人卡包抽卡次数重置)
                    M('User_Player')->triggerNewHandCardShopReset($this->uid);
                }

                //14日是否结束
                $currDateTime = strtotime(date('Ymd'));
                $sevenEndTime = $playerExtra['open_new_fourteen_time'] + 6*86400;
                if ($currDateTime <= $sevenEndTime){
                    $static7DayActivity = M('User_Activity')->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_NEW_HAND);
                    if ($static7DayActivity) {
                        $activityIds[] = $static7DayActivity['id'];
                        $sevenDay['activity_id'] = $static7DayActivity['id'];
                        $sevenDay['new_seven_type'] = $newHandType;
                        $sevenDay['type']           = 2;
                        $sevenDay['reward_end_time'] = $sevenEndTime + 86399;
                        $isOpen = $this->activityIsOpen($static7DayActivity['type']);
                        if(!empty($isOpen)) {
                            array_push($list, [
                                'activity_id' => $static7DayActivity['id'],
                                'activity_type' => $static7DayActivity['type'],
                                'reward_end_time' => $sevenEndTime + 86399,
                                'link_url' => $static7DayActivity['link_url'],
                                'icon' => $static7DayActivity['icon'],
                            ]);
                        }
                    }
                }else{//14日结束发未领取的奖励
                    if (empty($playerExtra['new_hand_send_reward_time'])){
                        M('User_Player')->triggerNewHandSendReward($this->uid);
                    }
                }
            }
        }

        //首充
        $firstPayActivityRow = M('User_Activity')->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_TYPE_FIRST_PAY);
        $firstPay = array();
        if(!empty($firstPayActivityRow)){
            $staticActivityInfo = Static_Data::getActivityInfo($firstPayActivityRow['id']);
            M('User_Activity')->getActivityTimeByPlayer($staticActivityInfo);

            if(tt_time() < $staticActivityInfo['reward_end_time']) {
                $playerActivity = Redis('Flag')->getPlayerActivity($this->uid, $firstPayActivityRow['id'], ['num']);
                $firstPay['has_red'] = (int)$playerActivity['num'];
                //资源转换
                $firstPay['activity_id'] = $firstPayActivityRow['id'];
                $firstPay['dialog'] = Redis('PlayerActivity')->firstPayIsShow($this->uid);
                $isOpen = $this->activityIsOpen($staticActivityInfo['type']);
                if(!empty($isOpen)) {
                    array_push($list, [
                        'activity_id' => $staticActivityInfo['id'],
                        'activity_type' => $staticActivityInfo['type'],
                        'reward_end_time' => $endTime,
                        'link_url' => $staticActivityInfo['link_url'],
                        'icon' => $staticActivityInfo['icon'],
                    ]);
                }
            }
        }

        //首充礼包
        $firstPayGiftActivityRow = M('User_Activity')->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_TYPE_FIRST_PAY_GIFT);
        $firstPayGift = array();
        if(!empty($firstPayGiftActivityRow)){
            $staticActivityInfo = Static_Data::getActivityInfo($firstPayGiftActivityRow['id']);
            $staticActivityInfo['batch_no'] = date('Ymd', $staticActivityInfo['start_time']);

            //购买首充礼包信息
            $playerFistPayGiftInfo = Redis('Activity')->getPlayerFirstPayGiftInfo($firstPayGiftActivityRow['id'], $staticActivityInfo['batch_no'], $this->uid, array('first_buy_time', 'buy_time_list'));

            if(!empty($playerFistPayGiftInfo['first_buy_time'])) {
                //全部领完直接消失礼包
                $giftList = Static_Data::getActivityFirstPayGiftList($firstPayGiftActivityRow['id']);
                $receiveNum = 0;
                $giftDetailNum = count(array_merge(...array_column($giftList, 'reward_details')));
                foreach ($giftList as $giftInfo) {
                    foreach ($giftInfo['reward_details'] as $dayIndex => $rewardDetailId) {
                        $playerFistPayGiftRewardInfo = Redis('Activity')->getPlayerFirstPayGiftRewardInfo($staticActivityInfo['id'], $staticActivityInfo['batch_no'], $giftInfo['id'], $dayIndex + 1, $this->uid, array('create_time'));
                        if(!empty($playerFistPayGiftRewardInfo['create_time'])) {
                            $receiveNum++;
                        }
                    }
                }
                if($receiveNum >= $giftDetailNum) {//已领完不显示
                    $staticActivityInfo['reward_end_time'] = 0;
                }else{
                    //第一天不管什么时候开始充,第二天都是0点开始 算剩余天数2天
                    $dateTime = strtotime(date('Y-m-d 23:59:59', $playerFistPayGiftInfo['first_buy_time']));
                    $endTime = $dateTime + 86400 * 2;
                    $staticActivityInfo['end_time'] = $staticActivityInfo['reward_end_time'] = $endTime;
                }
            }

            if(tt_time() < $staticActivityInfo['reward_end_time']) {
                $flag = M('User_ActivityFirstPayGift')->getFirstPayGiftRed($firstPayGiftActivityRow);
                $firstPayGift['has_red'] = (int)$flag;
                //资源转换
                $firstPayGift['activity_id'] = $firstPayGiftActivityRow['id'];
//                $firstPayGift['dialog'] = Redis('PlayerActivity')->firstPayGigtIsShow($this->uid);
                //没有买 每次登录弹
                $firstPayGift['dialog'] = 0;
                if(empty($playerFistPayGiftInfo['first_buy_time'])) {
                    $firstPayGift['dialog'] = 1;
                }
                $isOpen = $this->activityIsOpen($staticActivityInfo['type']);
                if(!empty($isOpen)) {
                    array_push($list, [
                        'activity_id' => $staticActivityInfo['id'],
                        'activity_type' => $staticActivityInfo['type'],
                        'reward_end_time' => $staticActivityInfo['reward_end_time'],
                        'link_url' => $staticActivityInfo['link_url'],
                        'icon' => $staticActivityInfo['icon'],
                    ]);
                }
            }
        }

        //累积充值天数活动
        $nowTime = tt_time();
        $rechargeDaysActivityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_RECHARGE_DAY);
        $rechargeDayActivity = array();
        if($rechargeDaysActivityList){
            foreach ($rechargeDaysActivityList as $recharge){
                if(!empty($recharge['id']) && $nowTime >= $recharge['start_time'] && $nowTime < $recharge['end_time']){
                    $rechargeDayActivity = array(
                        'activity_id'=>$recharge['id']
                    );
                    $isOpen = $this->activityIsOpen($recharge['type']);
                    if(!empty($isOpen)) {
                        array_push($list, [
                            'activity_id' => $recharge['id'],
                            'activity_type' => $recharge['type'],
                            'reward_end_time' => $recharge['reward_end_time'],
                            'link_url' => $recharge['link_url'],
                            'icon' => $recharge['icon'],
                        ]);
                    }
                    break;
                }
            }
        }

        //开采钻石活动
        $miningDiamonds = M('User_ActivityMiningDiamonds')->getMiningDiamondsActivity();
        if(!empty($miningDiamonds)){
            $isOpen = $this->activityIsOpen($miningDiamonds['activity_type']);
            if(!empty($isOpen)) {
                array_push($list, [
                    'activity_id' => $miningDiamonds['activity_id'],
                    'activity_type' => $miningDiamonds['activity_type'],
                    'reward_end_time' => $miningDiamonds['reward_end_time'],
                    'link_url' => $miningDiamonds['link_url'],
                    'icon' => $miningDiamonds['icon'],
                ]);
            }
        }

        //合服活动
        $mergeActivity = M('User_ActivityMergeServer')->getMergeActivity();
        if(!empty($mergeActivity)){
            $isOpen = $this->activityIsOpen($mergeActivity['activity_type']);
            if(!empty($isOpen)) {
                array_push($list, [
                    'activity_id' => $mergeActivity['activity_id'],
                    'activity_type' => $mergeActivity['activity_type'],
                    'reward_end_time' => $mergeActivity['reward_end_time'],
                    'link_url' => $mergeActivity['link_url'],
                    'icon' => $mergeActivity['icon'],
                ]);
            }
        }
        //基金合集
        $fundUnionActivityRow = M('User_Activity')->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_TYPE_FUND_UNION);
        if(!empty($fundUnionActivityRow)){
            $fundUnionActivity['activity_id'] = $fundUnionActivityRow['id'];
            $isOpen = $this->activityIsOpen($fundUnionActivityRow['type']);
            if(!empty($isOpen)) {
                array_push($list, [
                    'activity_id' => $fundUnionActivityRow['id'],
                    'activity_type' => $fundUnionActivityRow['type'],
                    'reward_end_time' => $fundUnionActivityRow['reward_end_time'],
                    'link_url' => $fundUnionActivityRow['link_url'],
                    'icon' => $fundUnionActivityRow['icon'],
                ]);
            }
        }
        //TODO::首页常驻活动或功能
        return $list;
    }

    /**
     * [activityList 活动列表]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    integer      $showIndex [description]
     * @param    integer      $group     [description]
     * @param    integer      $page     [description]
     * @param    integer      $pageSize [description]
     * @return   array
     * @throws Exception
     */
    public function activityList($showIndex, $group, $page, $pageSize=10){
        $now = tt_time();
        if(!empty($showIndex)){
            $activityList = Static_Data::getIndexActivityList($this->serverId);
        }else{
            $activityList = Static_Data::getActivityList($this->serverId, $group);
        }
        $list = [];
        $isSeer = M('User_Player')->isSeer();
        $count = 0;
        $lastCount = ($page - 1) * $pageSize;
        $isLastPage = 1;
        foreach ($activityList as &$activity) {
            //玩家活动时间
            $activity = Static_Data::getServerActivityInfo($this->serverId, $activity['id']);
            if(!empty($activity['is_hide'])){
                continue;
            }

            //是否开放
            $isOpen = $this->activityIsOpen($activity['type']);
            if(empty($isOpen)){
                continue;
            }

            //玩家活动时间
            $this->getActivityTimeByPlayer($activity);

            //未到显示时间且不是透传用户
            if($activity['show_time'] > $now && !$isSeer) {
                continue;
            }

            if(!empty($activity['reward_end_time']) && $now >= $activity['reward_end_time']){
                continue;
            }

            //渠道限制
            if(!M('User_Player')->getLimitChannel($activity, Constant_Param::SERVER_RELATION_ACTIVITY)){
                continue;
            }

            //不在活动列表显示
            if(in_array($activity['type'] , Constant_Param::NO_SHOW_ACTIVITY_TYPE_LIST)){
                continue;
            }

            //球队激励活动
            if($activity['type'] == Constant_Param::ACTIVITY_TYPE_TEAM_INSPIRE){
                $showProgress = M("User_ActivityInspire")->getProgressList($activity);
                if(empty($showProgress['list'])){
                    continue;
                }
                $activity['arg'] = $showProgress['list'];
            }

            //活动boss
            if($activity['type'] == Constant_Param::ACTIVITY_TYPE_BOSS){
                list($activityShow, $playerFlag) = M('User_Boss')->getPlayerActivityBossInfo($activity['id']);
                if(empty($activityShow)){
                    continue;
                }
                $activity['arg'] = $playerFlag;
            }

            //球队保卫
            $hasLineup = 0;
            if($activity['type'] == Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE){
                $batchNo = date('Ymd', $activity['start_time']);
                //获取玩家阵容ID
                $lineupId = M("User_Lineup")->getActivityLineupIdByType($this->uid, $activity['id'], $batchNo, Model_User_Lineup::LINEUP_TYPE_TEAM_DEFENSE);

                if(!empty($lineupId)){
                    $lineupInfo = M('User_Lineup')->getLineupInfo($lineupId);
                    if(!empty($lineupInfo['lineup_cards'])) {
                        $filterLineup = array_filter($lineupInfo['lineup_cards']);

                        if(count($filterLineup) >= Model_User_Lineup::MAX_POS) {
                            $hasLineup = 1;
                        }
                    }
                }
            }

            //训练营活动
            if($activity['type'] == Constant_Param::ACTIVITY_TYPE_TRAIN || $activity['type'] == Constant_Param::ACTIVITY_TYPE_GIFT_TIME_LIMIT){
                $activity['arg'] = json_decode($activity['arg'], true);
            }

            //巨星时刻,前端加载资源
            if ($activity['type'] == Constant_Param::ACTIVITY_TYPE_MOMENT) {
                $staticMomentInfo = Static_Data::getActivityMomentInfo($activity['link_id']);
                $activity['arg'] = $staticMomentInfo['resource_id'];
            }

            //球员集结
            if($activity['type'] == Constant_Param::ACTIVITY_CHEQUER){
                $argList = json_decode($activity['arg'], true);
                $activity['arg'] = isset($argList["sub_type"])?$argList["sub_type"]:0;
            }

            $count++;
            if ($count > $lastCount) {
                $list[] = [
                    'id' => $activity['id'],
                    'start_time' => $activity['start_time'],
                    'reward_end_time' => $activity['reward_end_time'],
                    'end_time' => $activity['end_time'],
                    'title' => $activity['title'],
                    'icon' => $activity['icon'],
                    'image' => $activity['image'],
                    'image_bg' => $activity['image_bg'],
                    'type' => $activity['type'],
                    'link_url' => $activity['link_url'],
                    'link_title' => $activity['link_title'],
                    'link_id' => $activity['link_id'],
                    'arg' => $activity['arg'],
                    'has_lineup' => $hasLineup,
                    'is_new_template'=>$activity['is_new_template'],
                    'sort' => $activity['sort'],
                ];
            }
            if (count($list) >= $pageSize + 1) {
                $isLastPage = 0;
                array_pop($list);
                break;
            }
        }
        if ($list) {
            $activityIds = array_column($list, 'id');
            $playerFlagActivities = Redis('Flag')->getPlayerActivities($this->uid, $activityIds, ['view_time', 'num']);
            foreach ($playerFlagActivities as $k => $playerFlagActivity) {
                $list[$k]['is_new'] = 0;
                if($list[$k]['type'] == Constant_Param::ACTIVITY_TYPE_BOSS){
                    $list[$k]['num'] = (int)$playerFlagActivity['num'] + (int)$list[$k]['arg'];
                }else if($list[$k]['type'] == Constant_Param::ACTIVITY_TYPE_TEAM_INSPIRE){
                    $list[$k]['num'] = (int)$playerFlagActivity['num'];
                    if(!empty($list[$k]['arg'])){
                        foreach ($list[$k]['arg'] as $progress =>$proVal){
                            if($proVal > 0){
                                $list[$k]['num'] += $proVal;
                                break;
                            }
                        }
                    }
                }else if($list[$k]['type'] == Constant_Param::ACTIVITY_TYPE_WHEEL_COLLECTION || $list[$k]['type'] == Constant_Param::ACTIVITY_TYPE_STAGE_COLLECTION){
                    $list[$k]['num'] = (int)$playerFlagActivity['num'];
                    if (!empty($playerFlagActivity['view_time'])) {
                        //有新转盘添加
                        $subList = Static_Data::getActivitySubList($list[$k]['id']);
                        if($subList){
                            foreach ($subList as $subActivity){
                                //有效期内的活动
                                if($now >= $subActivity['start_time'] && $now < $subActivity['end_time']){
                                    $flagInfo = Redis('Flag')->getPlayerActivity($this->uid, $subActivity['id'], array('view_time', 'num'));
                                    if(empty($flagInfo['view_time'])){
                                        $playerFlagActivity['view_time'] = 0;
                                        break;
                                    }
                                }
                            }
                        }

                    }
                }else{
                    $list[$k]['num'] = (int)$playerFlagActivity['num'];
                }
                if (!$playerFlagActivity['view_time']) {
                    $list[$k]['is_new'] = 1;
                    //更新玩家活动红点
                    M('User_Flag')->updatePlayerFlagActivity($this->uid, $activityIds[$k], ['view_time' => $now], $this->playerExpireTime);
                }
            }
            Redis('Flag')->setPlayerFlagTime($this->uid, ['activity' => $now], $this->playerExpireTime);
            //活动new标签重新计算
            M('User_Flag')->triggerFlag($this->uid, 'activity');
        }

        $result = array(
            'list' => $list,
            'is_last_page' => $isLastPage
        );
        return $result;
    }

    /**
     * @desc 获取活动详情
     * @param $activityId
     * @param int $pageSize
     * @param int $page
     * @param string $formatType card_shop:卡包计数活动
     * @return array
     * @throws Exception
     */
    public function detail($activityId, $pageSize=10, $page=0, $formatType='', $taggroup = 0){
        $isSeer = M('User_Player')->isSeer();
        $now = tt_time();
        $activityRow = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityRow) || empty($activityRow['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $this->getActivityTimeByPlayer($activityRow);
        if($activityRow['reward_end_time'] < $now || ($activityRow['start_time']>$now && !$isSeer)){
            E(Constant_Status::ACTIVITY_HAS_END);
        }
        $buyTime = $dayNum = 0;
        $costInfo = array();
        if($activityRow['type'] == Constant_Param::ACTIVITY_TYPE_ELITE_SCOUT) {
            if(empty($activityRow['arg'])) {
                E(Constant_Status::CONFIG_ERROR);
            }
            $costInfo = json_decode($activityRow['arg'], true);
            $costInfo['cost_num'] = M('User_Payment')->getInitPrice($costInfo['cost_num']);
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($costInfo['reward_detail_id']);
            $costInfo['reward_list'] = array();
            if (!empty($rewardDetailInfo)){
                $costInfo['reward_list'] = tt_get_view_rewards($rewardDetailInfo['awards']);
            }
            //获取玩家领取状态
            $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('buy_elite_scout_time'));
            $buyTime = $playerExtra['buy_elite_scout_time'] ?: 0;
        }

        if($activityRow['type'] == Constant_Param::ACTIVITY_TYPE_FIRST_PAY) {
            //获取玩家第一次充值时间
            $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('first_pay_time'));

            //不管是差几秒 都是间隔1天
            if(!empty($playerExtra['first_pay_time'])) {
                $buyTime = $playerExtra['first_pay_time'];
                $dayDiff = date_diff(date_create(date('Ymd', $playerExtra['first_pay_time'])),date_create(date('Ymd')));
                $dayNum = $dayDiff->days + 1;
            }
        }

        //活动通行证
        $playerPassportInfo = array();
        if($activityRow['type'] == Constant_Param::ACTIVITY_PASSPORT) {
            if(empty($activityRow['arg'])) {
                E(Constant_Status::CONFIG_ERROR);
            }
            $args = json_decode($activityRow['arg'], true);
            $batchNo = date('Ymd', $activityRow['start_time']);
            $playerPassportInfo = M('User_ActivityPassport')->getPlayerActivityPassportInfo($activityId, $batchNo, $args['need_exp']);
            $playerPassportInfo['arg'] = $args;
        }

        //获取子活动列表
        $start = $page * $pageSize;
        $count = 0;
        $totalCount = 0;
        $isLastPage = 1;
        $loopAccrueGroup = $loopAccrueMaxGroup = 0;
        $detailList = Static_Data::getActivityDetailList($activityId);
        $list = $redList = [];



        foreach ($detailList as $value) {
            if($count >= $pageSize) {
                $isLastPage = 0;
                break;
            }
            ++$totalCount;
            if($totalCount <= $start) {
                continue;
            }
            $activityDetailRow = Static_Data::getActivityDetailInfo($value['id']);

            if($taggroup > 0){
                if($activityDetailRow['taggroup'] != $taggroup){
                    continue;
                }
            }
            
            //过滤掉没有奖励的记录
            if ((int)($activityDetailRow['reward_detail_id'] ?? 0) == 0) {
                continue;
            }

            ++$count;
            $formatDetail = $this->formatActivityDetailData($activityDetailRow, $activityRow, $formatType);
            if($activityRow['type'] == Constant_Param::ACTIVITY_LOOP_ACCRUE){
                //循环累积活动(分组一完成才能看见分组二)
                if(!$loopAccrueGroup && empty($formatDetail['player_info']['reward_time'])){
                    $loopAccrueGroup = $activityDetailRow['taggroup'];
                }
                if($activityDetailRow['taggroup'] > $loopAccrueMaxGroup){
                    $loopAccrueMaxGroup = $activityDetailRow['taggroup'];
                }
                $list[$activityDetailRow['taggroup']][] = $formatDetail;
            }else if($activityRow['type'] == Constant_Param::ACTIVITY_PASSPORT){
                $isDetailRowRed = !empty($formatDetail['player_info']['reward_state']) && $formatDetail['player_info']['reward_state'] == 1?1:0;
                if(!empty($activityRow['is_merge_template'])){
                    $list[] = $formatDetail;
                    if($isDetailRowRed) {
                        $redList[0] = 1;
                    }
                }else{
                    //通行证按每日和每周分组
                    $list[$activityDetailRow['daily']][] = $formatDetail;
                    //切页红点
                    if($isDetailRowRed) {
                        $redList[$activityDetailRow['daily']] = 1;
                    }
                }
            }else{
                $list[] = $formatDetail;
            }
        }
        if($activityRow['type'] == Constant_Param::ACTIVITY_LOOP_ACCRUE){
            if(empty($loopAccrueGroup)){
                $loopAccrueGroup = $loopAccrueMaxGroup;
            }
            $list = $list[$loopAccrueGroup];
        }



        //活动通行证
        $passportRed = 0;
        if($activityRow['type'] == Constant_Param::ACTIVITY_PASSPORT){
            //获取玩家领取状态
            $activityRow['batch_no'] = date('Ymd', $activityRow['start_time']);
            $passportRed = M('User_ActivityPassport')->getActivityPassportRed($activityRow);
        }
        //活动的额外参数
        $otherPar = $this->getActivityDetailExtra($activityRow);
        $result = [
            'info' => $this->_formatActivityData($activityRow, $formatType)+$otherPar,
            'list' => $list,
            'last_page' => $isLastPage,
            'buy_time' => $buyTime,
            'cost_info' => $costInfo,
            'day_num' => $dayNum,
            'passport' => $playerPassportInfo,
            'red_list' => $redList,
            'passport_red' => $passportRed,
        ];
        return $result;
    }


    /**
     * [getActivityDetailExtra 额外的活动明细]
     * @param $activityRow
     * @return array
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/8/21   19:15
     */
    private function getActivityDetailExtra($activityRow){
        $res = [];
        if($activityRow['type'] == Constant_Param::ACTIVITY_TYPE_CODE_SHARE){//获取邀请码
            $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, ['share_code']);
            if(!empty($playerExtraInfo['share_code'])){//已绑定
                $shareCode = $playerExtraInfo['share_code'];
            }else{//生成邀请码
                $shareCode = M('User_Share')->getShareCode();
                Redis('PlayerExtra')->savePlayerExtra($this->uid, ['share_code'=>$shareCode], $this->playerExpireTime);
            }
            $res = ['share_code' => $shareCode];
        }
        return $res;
    }

    /**
     * 获取活动计数
     * @param $batchNo
     * @param $activityDetailRow
     * @return int
     */
    public function getValue($batchNo, $activityDetailRow, $infos = []) {
        $refers = $activityDetailRow['condition']['refers'];
        if (!$infos) {
            $infos = Redis('PlayerActivity')->getPlayerActivityTypeRefers($this->uid, $batchNo, $activityDetailRow['condition']['type'], $refers, ['value']);
        }
        $values = [];
        foreach ($infos as $info) {
            $values[] = (int)$info['value'];
        }
        return min($values);
    }

    /**
     * 清空活动详情进度（开采矿石活动单独批次号）
     * @param $batchNo
     * @param $activityDetailRow
     * @return void
     */
    public function clearDetailValue($batchNo, $activityDetailRow) {
        $refers = $activityDetailRow['condition']['refers'];
        Redis('PlayerActivity')->clearPlayerActivityTypeRefers($this->uid, $batchNo, $activityDetailRow['condition']['type'], $refers, ['value' => 0]);
    }

    /**
     * @desc 格式化活动数据
     * @param $activityRow
     * @param $formatType
     * @return array
     */
    private function _formatActivityData($activityRow, $formatType=''){
        switch ($formatType){
            //卡包计数
            case 'card_shop':
                $cardShopId = 0;
                //卡包关联抽卡活动列表
                $cardShopActivityList = Redis('CardShop')->getCardShopActivityList($this->serverId, 0);
                if (!empty($cardShopActivityList)){
                    foreach ($cardShopActivityList as $cardShopIdValue => $activityListRow){
                        foreach ($activityListRow as $cardShopActivityRow){
                            if ($cardShopActivityRow['id'] == $activityRow['id']){
                                $cardShopId = $cardShopIdValue;
                                $cardShopInfo = Static_Data::getCardShop($cardShopId);
                                break 2;
                            }
                        }
                    }
                }
                if (empty($cardShopId)){
                    //卡包关联抽卡活动列表
                    $cardShopActivityList = Redis('CoachCardShop')->getCoachCardShopActivityList($this->serverId, 0);
                    if (!empty($cardShopActivityList)){
                        foreach ($cardShopActivityList as $cardShopIdValue => $activityListRow){
                            foreach ($activityListRow as $cardShopActivityRow){
                                if ($cardShopActivityRow['id'] == $activityRow['id']){
                                    $cardShopId = $cardShopIdValue;
                                    $cardShopInfo = Static_Data::getCoachCardShop($cardShopId);
                                    break 2;
                                }
                            }
                        }
                    }
                }

                $res = array(
                    'id' => $activityRow['id'],
                    'is_allow_reset' => !empty($cardShopInfo['is_allow_reset']) ? $cardShopInfo['is_allow_reset'] : 0,
                );
                break;
            default:
                $res = [
                    'id' => $activityRow['id'],
                    'title' => $activityRow['title'],
                    'image' => $activityRow['image'],
                    'image_bg' => $activityRow['image_bg'],
                    'link_url' => $activityRow['link_url'],
                    'link_title' => $activityRow['link_title'],
                    'link_id' => $activityRow['link_id'],
                    'start_time' => $activityRow['start_time'],
                    'end_time' => $activityRow['end_time'],
                    'reward_start_time' => $activityRow['reward_start_time'],
                    'reward_end_time' => $activityRow['reward_end_time'],
                    'content' => $activityRow['content'],
                    'arg' => $activityRow['arg'],
                ];
                break;
        }

        return $res;
    }

    /**
     * @desc 格式化活动详情数据
     * @param $activityDetailRow
     * @param $formatType
     * @return array
     */
    public function formatActivityDetailData($activityDetailRow, $activityRow, $formatType=''){
        $activityDetailRow['batch_no'] = date('Ymd', $activityRow['start_time']);
        $rewardDetailRow = Static_Data::getRewardDetailInfo($activityDetailRow['reward_detail_id']);
        $activityDetailRow['reward_list'] = !empty($rewardDetailRow['awards']) ? tt_get_view_rewards($rewardDetailRow['awards']) : array();
        $batchNo = $this->getBatchNo($activityDetailRow);
        $playerActivityInfo = $this->getPlayerActivity($activityRow, $activityDetailRow, $batchNo);
        $activityDetailRow['player_info'] = $playerActivityInfo;

        $value = $this->getValue($batchNo, $activityDetailRow);
        if($activityDetailRow['loop'] && $value && !$playerActivityInfo['reward_time']) {
            $value -= $activityDetailRow['condition']['num'] * $playerActivityInfo['reward_times'];
        }

        $activityDetailRow['player_info']['types'] = [[
            'type' => $activityDetailRow['condition']['type'],
            'min' => $activityDetailRow['condition']['num'],
            'value' => $value,
            'loop' => $activityDetailRow['loop'],
        ]];
        switch ($formatType){
            //卡包计数
            case 'card_shop':
                $res = array(
                    'id'           => $activityDetailRow['id'],
                    'loop'         => $activityDetailRow['loop'],
                    'loop_max_num' => $activityDetailRow['loop_max_num'],
                    'description'  => $activityDetailRow['description'],
                    'player_info'  => $activityDetailRow['player_info'],
                    'reward_list'  => $activityDetailRow['reward_list'],
                    'state'        => $activityDetailRow['state'],
                );
                break;
            default:
                $res = [
                    'id' => $activityDetailRow['id'],
                    'description' => $activityDetailRow['description'],
                    'taggroup' => $activityDetailRow['taggroup'],
                    'reward_list' => $activityDetailRow['reward_list'],
                    'player_info' => $activityDetailRow['player_info'],
                    'need' => $activityDetailRow['condition']['num'],
                    'link_url' => $activityDetailRow['link_url'],
                    'sort' => $activityDetailRow['sort'],
                    'day' => !empty($activityDetailRow['day']) ? $activityDetailRow['day'] : 0,
                    'score' => !empty($activityDetailRow['score']) ? $activityDetailRow['score'] : 0,
                    'daily' => $activityDetailRow['daily'],
                ];
                break;
        }

        return $res;
    }

    /**
     * [reward 领取奖励]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $activityDetailId [description]
     * @return   array
     * @throws Exception
     */
    public function reward($activityDetailId){
        $this->addLock();
        $result = $this->activityReward($activityDetailId);
        return $result;
    }

    /**
     * [reward 领取奖励]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $activityDetailId [description]
     * @return   array
     * @throws Exception
     */
    public function rewardAndGuess($activityDetailId){
        $this->addLock();
        $result = $this->activityReward($activityDetailId,1);
        return $result;
    }

    /*
     * 一键领取活动奖励
     */
    public function oneKeyActivityReward($activityId){
        $this->addLock();

        $now = tt_time();
        $staticActivityRow = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        $this->getActivityTimeByPlayer($staticActivityRow);

        //淘宝二楼活动：渠道限制
        if($staticActivityRow['type'] == Constant_Param::ACTIVITY_TYPE_TAOBAO_CEILING && !M('User_Player')->getLimitChannel($staticActivityRow, Constant_Param::SERVER_RELATION_ACTIVITY)){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }

        //吉星高照，没有活动奖励，不能领奖
        if($staticActivityRow['type'] == Constant_Param::ACTIVITY_AUSPICIOUS_STAR ){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }

        if($staticActivityRow['type'] == Constant_Param::ACTIVITY_TYPE_ELITE_SCOUT) {
            //获取玩家领取状态
            $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('buy_elite_scout_time'));
            if(empty($playerExtra['buy_elite_scout_time'])) {
                E(Constant_Status::PARAM_ERROR);
            }
            if(empty($activityDetailRow['message_id'])) {
                E(Constant_Status::CONFIG_ERROR);
            }
        }

        if($staticActivityRow['reward_start_time'] > $now){
            E(Constant_Status::ACTIVITY_NOT_BEGIN);
        }else if($staticActivityRow['reward_end_time'] < $now){
            E(Constant_Status::ACTIVITY_HAS_END);
        }
        $exchange = [];
        $detailIds = Static_Data::getActivityDetailList($activityId);
        foreach ($detailIds as $activityDetailRow){
            $activityDetailId = $activityDetailRow['id'];
            //活动详情
            $activityDetailRow = Static_Data::getActivityDetailInfo($activityDetailId);
            if(empty($activityDetailRow) || empty($activityDetailRow['state'])){
                continue;
            }
            if(empty($activityDetailRow['condition']['num'])){
                continue;
            }
            if(empty($activityDetailRow['reward_detail_id'])){
                continue;
            }

            //新手活动时间activity_detail没配置，共享activity
            foreach (array('type', 'start_time', 'end_time', 'reward_start_time', 'reward_end_time') as $field) {
                $activityDetailRow[$field] = $staticActivityRow[$field];
            }
            $activityDetailRow['batch_no'] = date('Ymd', $staticActivityRow['start_time']);

            $batchNo = $this->getBatchNo($activityDetailRow);
            $playerActivityInfo = $this->getPlayerActivity($staticActivityRow, $activityDetailRow, $batchNo);
            if(empty($playerActivityInfo['state'])){
                continue;
            }

            if($playerActivityInfo['reward_time']) {
                continue;
            }
            if(empty($playerActivityInfo['reward_state'])) {
                continue;
            }

            if(empty($activityDetailRow['reward_detail_id'])) {
                continue;
            }

            //达到最大领取次数
            if ($activityDetailRow['loop_max_num']) {
                if($playerActivityInfo['reward_times'] >= $activityDetailRow['loop_max_num']) {
                    continue;
                }
            }

            //新手7日活动(新版本)
            if(in_array($staticActivityRow['type'], array(Constant_Param::ACTIVITY_NEW_HAND_SEVEN, Constant_Param::ACTIVITY_NEW_HAND_FOURTEEN))) {
                //日期验证
                $currDateTime = strtotime(date('Ymd'));
                if (($staticActivityRow['start_time'] + (($activityDetailRow['day'] - 8) * 86400)) > $currDateTime){
                    continue;
                }

                if (!empty($activityDetailRow['score'])){
                    Redis('ActivityNewHand')->hIncrByPlayerActivityNewHandInfo($this->uid, $activityId, array('active_num' => $activityDetailRow['score']), $this->playerExpireTime);
                }
            }

            //获取奖励奖品
            $rewardDetailRow = Static_Data::getRewardDetailInfo($activityDetailRow['reward_detail_id']);
            if(empty($rewardDetailRow['awards'])) {
                continue;
            }

            $multiple = 1;
            if ($activityDetailRow['loop']) {
                $value = $this->getValue($batchNo, $activityDetailRow);
                $min = $activityDetailRow['condition']['num'];
                if ($value) {
                    $value -= $min * $playerActivityInfo['reward_times'];
                }
                $multiple = (int)($value / $min);

                //剩余领奖次数不足
                if (!$multiple) {
                    continue;
                }

                //剩余最大领奖次数
                if ($activityDetailRow['loop_max_num']) {
                    $multiple = min($multiple, $activityDetailRow['loop_max_num'] - $playerActivityInfo['reward_times']);
                }
            }


            tt_reward_to_exchange($rewardDetailRow['awards'], $exchange, $multiple);


            //活动通行证 领取任务增加经验
            if($staticActivityRow['type'] == Constant_Param::ACTIVITY_PASSPORT) {
                if(empty($staticActivityRow['arg'])) {
                    continue;
                }
                $args = json_decode($staticActivityRow['arg'], true);
                if(empty($args['need_exp'])) {
                    continue;
                }
                $playerPassportInfo = Redis('ActivityPassport')->getPlayerPassportInfo($activityId, $activityDetailRow['batch_no'], $this->uid, array('exp', 'level_id', 'level_up_exp', 'extra_exp'));
                $playerActivityPassportInfo = M('User_ActivityPassport')->expToPassportLevel($activityId, $activityDetailRow['score'], $args['need_exp'], $playerPassportInfo);
                $updateData['exp'] = $playerActivityPassportInfo['exp'];
                $updateData['level_id'] = $playerActivityPassportInfo['level_id'];
                $updateData['level_up_exp'] = $playerActivityPassportInfo['level_up_exp'];
                $updateData['extra_exp'] = $playerActivityPassportInfo['extra_exp'];
                Redis('ActivityPassport')->setPlayerActivityPassportInfo($activityId, $activityDetailRow['batch_no'], $this->uid, $updateData, $this->playerExpireTime);
                //等级是否提升
                $levelList = Static_Data::getActivityPassportLevelList($activityId);
                $playerPassportInfo['level_id'] = $playerPassportInfo['level_id'] ?? current($levelList);
                $currentLevelId = 0;
                if($playerActivityPassportInfo['level_id'] > $playerPassportInfo['level_id']) {
                    $currentLevelId = $playerActivityPassportInfo['level_id'];
                }
                /*//活动红点重置
                $redInfo = array(
                    'activity_detail_id' => $activityDetailId,
                    'current_level_id' => $currentLevelId,
                );
                $flag = $this->resetActivityFlag($activityId, $staticActivityRow['type'], $staticActivityRow['pid'], $staticActivityRow['group'], $redInfo);
                M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);*/
            } /*else {
                //活动红点重置
                $flag = $this->resetActivityFlag($activityId, $staticActivityRow['type'], $staticActivityRow['pid'], $staticActivityRow['group'], $activityDetailId);
                M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);
            }*/

            $updatePlayerActivityInfo = [
                'activity_detail_id' => $activityDetailId,
            ];
            //更改领取状态
            if(!empty($activityDetailRow['loop'])) {
                //未达到最大领奖次数 状态改为0
                if(!$activityDetailRow['loop_max_num'] || ($activityDetailRow['loop_max_num'] && $activityDetailRow['loop_max_num'] > ($playerActivityInfo['reward_times'] + $multiple))){
                    $updatePlayerActivityInfo['state'] = 0;
                }
            }
            $updatePlayerActivityInfo['reward_time'] = $now;

            Redis('PlayerActivity')->setPlayerActivityHIncr($this->uid, $activityDetailId, $batchNo, 'reward_times', $multiple);
            Redis('PlayerActivity')->setPlayerActivity($this->uid, $activityDetailId, $batchNo, $updatePlayerActivityInfo, $this->playerExpireTime);

            //是否为卡包计次活动
            $cardShopActivityIdList = Redis('CardShop')->getCardShopActivityIdList($this->serverId, 0);
            if (!empty($cardShopActivityIdList) && in_array($activityId, $cardShopActivityIdList)){
                //更新卡包红点
                M('User_Flag')->triggerFlag($this->uid, 'cardShop');
            }
        }

        //触发红点
        $this->triggerFlag($staticActivityRow['type'], $staticActivityRow['id'], $staticActivityRow['pid'], $staticActivityRow['group']);

        $exchangeResult = [];
        if(!empty($exchange)){
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        return [
            'exchange' => $exchangeResult,
        ];
    }


    /**
     * 活动领奖逻辑
     * @param $activityDetailId
     * @return array
     * @throws Exception
     */
    public function activityReward($activityDetailId, $isGuess = 0) {
        $now = tt_time();
        //活动详情
        $activityDetailRow = Static_Data::getActivityDetailInfo($activityDetailId);
        if(empty($activityDetailRow) || empty($activityDetailRow['state'])){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }
        if(empty($activityDetailRow['condition']['num'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        if(empty($activityDetailRow['reward_detail_id'])){
            E(Constant_Status::ACTIVITY_NOT_REWARD);
        }
        $activityId = $activityDetailRow['activity_id'];
        $staticActivityRow = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        $this->getActivityTimeByPlayer($staticActivityRow);

        //淘宝二楼活动：渠道限制
        if($staticActivityRow['type'] == Constant_Param::ACTIVITY_TYPE_TAOBAO_CEILING && !M('User_Player')->getLimitChannel($staticActivityRow, Constant_Param::SERVER_RELATION_ACTIVITY)){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }

        //吉星高照，没有活动奖励，不能领奖
        if($staticActivityRow['type'] == Constant_Param::ACTIVITY_AUSPICIOUS_STAR ){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }

        if($staticActivityRow['type'] == Constant_Param::ACTIVITY_TYPE_ELITE_SCOUT) {
            //获取玩家领取状态
            $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('buy_elite_scout_time'));
            if(empty($playerExtra['buy_elite_scout_time'])) {
                E(Constant_Status::PARAM_ERROR);
            }
            if(empty($activityDetailRow['message_id'])) {
                E(Constant_Status::CONFIG_ERROR);
            }
        }

        if($staticActivityRow['reward_start_time'] > $now){
            E(Constant_Status::ACTIVITY_NOT_BEGIN);
        }else if($staticActivityRow['reward_end_time'] < $now){
            E(Constant_Status::ACTIVITY_HAS_END);
        }

        //新手活动时间activity_detail没配置，共享activity
        foreach (array('type', 'start_time', 'end_time', 'reward_start_time', 'reward_end_time') as $field) {
            $activityDetailRow[$field] = $staticActivityRow[$field];
        }
        $activityDetailRow['batch_no'] = date('Ymd', $staticActivityRow['start_time']);

        $batchNo = $this->getBatchNo($activityDetailRow);
        $playerActivityInfo = $this->getPlayerActivity($staticActivityRow, $activityDetailRow, $batchNo);
        if(empty($playerActivityInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_ENOUGH);
        }

        if($playerActivityInfo['reward_time']) {
            E(Constant_Status::ACTIVITY_REWARD_RECEIVED);
        }
        if(empty($playerActivityInfo['reward_state'])) {
            E(Constant_Status::ACTIVITY_REWARD_NOT_BEGIN);
        }

        if(empty($activityDetailRow['reward_detail_id'])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        //达到最大领取次数
        if ($activityDetailRow['loop_max_num']) {
            if($playerActivityInfo['reward_times'] >= $activityDetailRow['loop_max_num']) {
                E(Constant_Status::PARAM_ERROR);
            }
        }

        //新手7日活动(新版本)
        if(in_array($staticActivityRow['type'], array(Constant_Param::ACTIVITY_NEW_HAND_SEVEN, Constant_Param::ACTIVITY_NEW_HAND_FOURTEEN))) {
            //日期验证
            $currDateTime = strtotime(date('Ymd'));
            if (($staticActivityRow['start_time'] + (($activityDetailRow['day'] - 8) * 86400)) > $currDateTime){
                E(Constant_Status::ACTIVITY_REWARD_NOT_BEGIN);
            }

            if (!empty($activityDetailRow['score'])){
                Redis('ActivityNewHand')->hIncrByPlayerActivityNewHandInfo($this->uid, $activityId, array('active_num' => $activityDetailRow['score']), $this->playerExpireTime);
            }
        }

        //获取奖励奖品
        $rewardDetailRow = Static_Data::getRewardDetailInfo($activityDetailRow['reward_detail_id']);
        if(empty($rewardDetailRow['awards'])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $multiple = 1;
        if ($activityDetailRow['loop']) {
            $value = $this->getValue($batchNo, $activityDetailRow);
            $min = $activityDetailRow['condition']['num'];
            if ($value) {
                $value -= $min * $playerActivityInfo['reward_times'];
            }
            $multiple = (int)($value / $min);

            //剩余领奖次数不足
            if (!$multiple) {
                E(Constant_Status::PARAM_ERROR);
            }

            //剩余最大领奖次数
            if ($activityDetailRow['loop_max_num']) {
                $multiple = min($multiple, $activityDetailRow['loop_max_num'] - $playerActivityInfo['reward_times']);
            }
        }

        $exchange = [];
        tt_reward_to_exchange($rewardDetailRow['awards'], $exchange, $multiple);
        $exchangeResult = M('User_Player')->exchange($exchange);

        //活动通行证 领取任务增加经验
        if($staticActivityRow['type'] == Constant_Param::ACTIVITY_PASSPORT) {
            if(empty($staticActivityRow['arg'])) {
                E(Constant_Status::CONFIG_ERROR);
            }
            $args = json_decode($staticActivityRow['arg'], true);
            if(empty($args['need_exp'])) {
                E(Constant_Status::CONFIG_ERROR);
            }
            $playerPassportInfo = Redis('ActivityPassport')->getPlayerPassportInfo($activityId, $activityDetailRow['batch_no'], $this->uid, array('exp', 'level_id', 'level_up_exp', 'extra_exp'));
            $playerActivityPassportInfo = M('User_ActivityPassport')->expToPassportLevel($activityId, $activityDetailRow['score'], $args['need_exp'], $playerPassportInfo);
            $updateData['exp'] = $playerActivityPassportInfo['exp'];
            $updateData['level_id'] = $playerActivityPassportInfo['level_id'];
            $updateData['level_up_exp'] = $playerActivityPassportInfo['level_up_exp'];
            $updateData['extra_exp'] = $playerActivityPassportInfo['extra_exp'];
            Redis('ActivityPassport')->setPlayerActivityPassportInfo($activityId, $activityDetailRow['batch_no'], $this->uid, $updateData, $this->playerExpireTime);
            //等级是否提升
            $levelList = Static_Data::getActivityPassportLevelList($activityId);
            $playerPassportInfo['level_id'] = $playerPassportInfo['level_id'] ?? current($levelList);
            $currentLevelId = 0;
            if($playerActivityPassportInfo['level_id'] > $playerPassportInfo['level_id']) {
                $currentLevelId = $playerActivityPassportInfo['level_id'];
            }
            //活动红点重置
            $redInfo = array(
                'activity_detail_id' => $activityDetailId,
                'current_level_id' => $currentLevelId,
            );
            $flag = $this->resetActivityFlag($activityId, $staticActivityRow['type'], $staticActivityRow['pid'], $staticActivityRow['group'], $redInfo);
            M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);

        } else {
            //活动红点重置
            $flag = $this->resetActivityFlag($activityId, $staticActivityRow['type'], $staticActivityRow['pid'], $staticActivityRow['group'], $activityDetailId);
            M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);
        }

        $updatePlayerActivityInfo = [
            'activity_detail_id' => $activityDetailId,
        ];
        //更改领取状态
        if(!empty($activityDetailRow['loop'])) {
            //未达到最大领奖次数 状态改为0
            if(!$activityDetailRow['loop_max_num'] || ($activityDetailRow['loop_max_num'] && $activityDetailRow['loop_max_num'] > ($playerActivityInfo['reward_times'] + $multiple))){
                $updatePlayerActivityInfo['state'] = 0;
            }
        }
        $updatePlayerActivityInfo['reward_time'] = $now;

        Redis('PlayerActivity')->setPlayerActivityHIncr($this->uid, $activityDetailId, $batchNo, 'reward_times', $multiple);
        Redis('PlayerActivity')->setPlayerActivity($this->uid, $activityDetailId, $batchNo, $updatePlayerActivityInfo, $this->playerExpireTime);

        //是否为卡包计次活动
        $cardShopActivityIdList = Redis('CardShop')->getCardShopActivityIdList($this->serverId, 0);
        if (!empty($cardShopActivityIdList) && in_array($activityId, $cardShopActivityIdList)){
            //更新卡包红点
            M('User_Flag')->triggerFlag($this->uid, 'cardShop');
        }
        if($isGuess){
            $awards = $rewardDetailRow['awards'];
            $staticItem = Static_Data::getItemInfo($awards[0][1]);
            $cardShopId = explode('|', $staticItem['args'])[0];
            $guessCardResult = M('User_CardShop')->guessCardShop($cardShopId,1,1);
            return $guessCardResult;
        }
        return [
            'exchange' => $exchangeResult,
            'flag' => $flag,
        ];
    }

    /**
     * [queueUpdatePlayerActivity 更新玩家活动]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $types      [description]
     * @param    [type]       $time       [description]
     * @param    [type]       $typeRefers [description]
     * @return   bool
     * @throws Exception
     */
    public function queueUpdatePlayerActivity($types, $time, $typeRefers, $weekBatchNo){
        $this->tmpReferAmountList = [];
        $staticServer = Static_Data::getServerInfo($this->serverId);
        foreach($types as $type => $amount) {
            $batchNos = [];
            $refers = $typeRefers[$type] ?? [0];
            if (!is_array($refers)) {
                $refers = [$refers];
            }
            $activityDetailIdList = Redis('Activity')->getActivityDetailList($type);
            //有卡牌升级活动(特殊活动：要及时取卡牌等级计算)
            $referAmounts = [];

            if (!empty($activityDetailIdList)){
                switch ($type){
                    case Constant_Param::ACTIVITY_CARD_LEVEL:
                        $referAmounts = M('User_Cards')->getLevelCountList();
                        break;
                    case Constant_Param::ACTIVITY_SEASON_LINEUP_CARD_FACTOR_TOTAL:
                        $referAmounts = M('User_Lineup')->getLineupCardsFactorAttr();
                        if (!empty($referAmounts)){
                            $refers[0] = max(array_keys($referAmounts)); // 获取数组的最大键
                        }
                        break;
                    case Constant_Param::ACTIVITY_SEASON_LINEUP_CARD_POINTS_TOTAL:
                        $referAmounts = M('User_Lineup')->getLineupCardsPointsList();
                        if (!empty($referAmounts)){
                            $refers[0] = max(array_keys($referAmounts)); // 获取数组的最大键
                        }
                        break;
                }
            }

            foreach ($activityDetailIdList as $activityDetailId => $refer1) {
                $activityDetailRow = Static_Data::getServerActivityDetailInfo($this->serverId, $activityDetailId);
                if(empty($activityDetailRow) || empty($activityDetailRow['state'])){
                    continue;
                }
                $this->getActivityTimeByPlayer($activityDetailRow);
                try {
                    $this->checkValidServerActivity($activityDetailRow, $staticServer, $time);
                } catch (Exception $e) {
                    continue;
                }
                //活动未开始|已结束
                if($activityDetailRow['start_time'] > $time || $activityDetailRow['end_time'] < $time) {
                    continue;
                }

                //如果活动有最低金额限制
                if(!empty($activityDetailRow['amount']) && $amount < $activityDetailRow['amount']) {
                    continue;
                }

                $ok = true;
                foreach ($activityDetailRow['condition']['refers'] as $idx => $referArr) {
                    list($refer, $isContain) = $referArr;
                    //满足条件[非包含关系,则一定要相等 || 包含关系则>=要求的条件]的活动才会继续
                    if (!((!$isContain && $refers[$idx] == $refer) || ($isContain && $refer && $refers[$idx] >= $refer))) {
                        $ok = false;
                        break;
                    }
                }
                if (!$ok) {
                    continue;
                }
                //消耗资源道具累积积分活动，没有奖励，不累积活动进度
                if($activityDetailRow['activity_type'] == Constant_Param::ACTIVITY_CONSUME_RESOURCE_SCORE){
                    Redis("ActivityResourceScore")->triggerAddActivityResourceScore($this->uid, $activityDetailId, $amount, $time);
                    continue;
                }
                $batchNo = $this->getBatchNo($activityDetailRow, $time);
                foreach ($activityDetailRow['condition']['refers'] as $referArr) {
                    $batchNos[$batchNo][$referArr[0]][$referArr[1]][$activityDetailId] = $activityDetailRow;
                }
            }
            $batchValues = [];
            foreach ($batchNos as $batchNo => $typeRefers2) {
                foreach ($typeRefers2 as $referId => $contains) {
                    foreach ($contains as $isContain => $activityDetailRows) {
                        $playerInfos = Redis('PlayerActivity')->getPlayerActivityTypeRefers($this->uid, $batchNo, $type, [[$referId, $isContain]], ['value', 'update_time']);
                        $value = (int)$playerInfos[0]['value'];
                        $updateTime = (int)$playerInfos[0]['update_time'];
                        $intIsContain = (int)$isContain;

                        //卡牌等级对应的卡牌数量，重新获取
                        if (in_array($type, array(Constant_Param::ACTIVITY_CARD_LEVEL, Constant_Param::ACTIVITY_SEASON_LINEUP_CARD_FACTOR_TOTAL, Constant_Param::ACTIVITY_SEASON_LINEUP_CARD_POINTS_TOTAL))) {
                            $amount = $referAmounts[$referId] ?? 0;
                        } else if (isset($this->complexTypeFuncList[$type])) {
                            if (!isset($this->tmpReferAmountList[$type][$referId][$intIsContain])) {
                                $funcName = $this->complexTypeFuncList[$type];
                                $this->$funcName($referId, $type);
                            }
                            $value = $this->tmpReferAmountList[$type][$referId][$intIsContain] ?? 0;
                            $amount = 0;
                        } else if (isset($this->firstTypeFuncList[$type])) {
                            //如果是第1次获得，则重新计算，第1次之后累加即可
                            if (!$updateTime) {
                                if (!isset($this->tmpReferAmountList[$type][$referId][$intIsContain])) {
                                    $funcName = $this->firstTypeFuncList[$type];
                                    $this->$funcName($referId, $type);
                                }
                                $value = $this->tmpReferAmountList[$type][$referId][$intIsContain] ?? 0;
                                $amount = 0;
                            }
                        }

                        //2=比大小覆盖 3=每日仅触发一次累加 4=每次只能累加一次
                        if(isset(Constant_Param::STATISTICS_ACTIVITY_TYPES[$type])) {
                            $staticsType = Constant_Param::STATISTICS_ACTIVITY_TYPES[$type];
                            if($staticsType == 2) {
                                if($amount > $value) {
                                    $value = $amount;
                                }
                            }
                            else if(in_array($staticsType, array(3, 4))) {
                                if($playerInfos[0]['update_time'] < tt_today_zero($time)) {
                                    if($staticsType == 4) {
                                        $value = 1;
                                    } else {
                                        $value += $amount;
                                    }
                                }
                            }
                        }
                        else {
                            $value += $amount;
                        }
                        Redis('PlayerActivity')->setPlayerActivityType($this->uid, $batchNo, $type, $referId, $isContain, ['update_time' => $time, 'value' => $value], $this->playerExpireTime);
                        $batchValues[$batchNo][$referId][$isContain] = $value;
                    }
                }
            }
            $triggerList = [];
            foreach ($batchNos as $batchNo => $typeRefers3) {
                foreach ($typeRefers3 as $referId => $contains) {
                    foreach ($contains as $isContain => $activityDetailRows) {
                        foreach ($activityDetailRows as $activityDetailId => $activityDetailRow) {
                            $playerActivityInfo = Redis('PlayerActivity')->getPlayerActivity($this->uid, $activityDetailId, $batchNo, ['state', 'reward_times', 'reward_time', 'batch_no']);
                            //已经完成且非循环活动无需再次触发
                            if (!empty($playerActivityInfo['state']) && empty($activityDetailRow['loop'])) {
                                continue;
                            }

                            $ok = true;
                            foreach ($activityDetailRow['condition']['refers'] as $referArr) {
                                $state = $this->checkSatisfyState($activityDetailRow, $playerActivityInfo['reward_times'] ?? 0, $batchValues[$batchNo][$referArr[0]][$referArr[1]]);
                                if (!$state) {
                                    $ok = false;
                                    break;
                                }
                            }
                            //未满足条件的活动无需保存数据(数量不达标)
                            if(!$ok) {
                                continue;
                            }
                            $updatePlayerActivity = [
                                'state' => 1
                            ];

                            if (!empty($activityDetailRow['loop'])) {//可领
                                $updatePlayerActivity['reward_time'] = 0;
                            }
                            $updatePlayerActivity['batch_no'] = $batchNo;
                            Redis('PlayerActivity')->setPlayerActivity($this->uid, $activityDetailId, $batchNo, $updatePlayerActivity, $this->playerExpireTime);
                            if($activityDetailRow['activity_type'] == Constant_Param::ACTIVITY_TRIGGER_GIFT){//触发活动礼包
                                $triggerList[] = $activityDetailId;
                            } else if ($activityDetailRow['activity_type'] == Constant_Param::ACTIVITY_TYPE_ASSESS) {
                                $this->addPlayerAssessScore($activityDetailRow);
                            } else if ($activityDetailRow['activity_type'] == Constant_Param::ACTIVITY_MINING_DIAMONDS) {
                                M('User_ActivityMiningDiamonds')->addActivityMiningDiamondsScore($activityDetailRow, $batchValues[$batchNo][$referId][$isContain], $amount);
                            } else if ($activityDetailRow['activity_type'] == Constant_Param::ACTIVITY_SHOOTING_TRAINING) {
                                M('User_ActivityShootingTraining')->addActivityShootingTrainingScore($activityDetailRow, $batchValues[$batchNo][$referId][$isContain], $amount);
                            }

                            //更新活动红点
                            if (isset($this->flagFuncList[$activityDetailRow['activity_type']])) {
                                $this->triggerFlag($activityDetailRow['activity_type'], $activityDetailRow['activity_id'], $activityDetailRow['activity_pid'], $activityDetailRow['activity_group']);
                            } else {
                                $this->updateActivityFlag($activityDetailRow['activity_group'], $activityDetailRow['activity_id'], $activityDetailRow['activity_pid']);
                            }
                        }
                    }
                }
            }
            //同类型的一次触发多个(只能从低的开始触发)
            if(!empty($triggerList)){
                M('User_ActivityTriggerGift')->addPlayerTriggerGift($triggerList);
            }
            //活跃任务
            if(empty($weekBatchNo)) {
                continue;
            }
            $dailyBatchNo = date('Ymd', $time);
            $taskList = Static_Data::getActiveTaskListByTaskType($type);
            if(empty($taskList) || !in_array($refers[0], $taskList)) {
                continue;
            }
            foreach (array(Constant_Param::ACTIVE_TYPE => $dailyBatchNo, Constant_Param::ACTIVE_SEASON_TYPE => $weekBatchNo) as $activeType => $batchNo) {
                $taskTressInfo = Redis('ActiveSystem')->getPlayerTaskPress($batchNo, $activeType, $type, $refers[0], $this->uid);
                $value = $taskTressInfo['num'] ?? 0;
                $updateTime = $taskTressInfo['update_time'] ?? 0;
                //2=比大小覆盖 3=每日仅触发一次累加 4=每次只能累加一次
                if(!empty(Constant_Param::STATISTICS_ACTIVITY_TYPES[$type])) {
                    $staticsType = Constant_Param::STATISTICS_ACTIVITY_TYPES[$type];
                    if($staticsType == 2) {
                        if($amount > $value) {
                            $value = $amount;
                        }
                    }
                    else if(in_array($staticsType, array(3, 4))) {
                        if($updateTime < tt_today_zero($time)) {
                            if($staticsType == 4) {
                                $value = 1;
                            } else {
                                $value += $amount;
                            }
                        }
                    }
                }
                else {
                    $value += $amount;
                }
                $data = array(
                    'num' => $value,
                    'update_time' => $time,
                );
                Redis('ActiveSystem')->addPlayerTaskPress($batchNo, $activeType, $type, $refers[0], $data, $this->uid, $this->playerExpireTime);
            }
            //更新红点
            M('User_Flag')->triggerFlag($this->uid, 'activeFinish');
        }
        Redis()->commitMulti();

        return true;
    }

    /**
     * [checkSatisfyState 检测活动可领取状态]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $activityDetailInfo [description]
     * @param    integer      $rewardTimes              [description]
     * @return   [type]                                 [description]
     */
    private function checkSatisfyState($activityDetailInfo, $rewardTimes, $amount) {
        $satisfy = 0;
        if(empty($activityDetailInfo['condition'])){
            return $satisfy;
        }

        if($activityDetailInfo['loop']){
            //满足条件且未达到上限
            $loopAmount = $amount - ($rewardTimes * $activityDetailInfo['condition']['num']);
            if((int) ($loopAmount/$activityDetailInfo['condition']['num']) >= 1 && (empty($activityDetailInfo['loop_max_num']) || $activityDetailInfo['loop_max_num'] > $rewardTimes)){
                $satisfy = 1;
            }
        }else{
            if($amount >= $activityDetailInfo['condition']['num']){
                $satisfy = 1;
            }
        }
        return $satisfy;
    }

    /**
     * 活动计划任务
     */
    public function cronUpdateActivity() {
        $time = tt_time();
        $serverList = Static_Data::getOpenServerList();
        if (!$serverList) {
            //如果没有任何开服区，则取本大区的第1个区
            $serverList = Static_Data::getServerList();
            if ($serverList) {
                $serverList = [current($serverList)];
            }
        }
        $typeList = [];
        foreach ($serverList as $serverRow){
            $list = Static_DbData::getActivityList($serverRow['id'], 0);
            $flagTime = 0;
            foreach ($list as $data) {
                if($data['show_time'] - Constant_Param::ACTIVITY_LEAD_TIME <= $time) {
                    if ($data['group'] && $data['start_time'] && (!$flagTime || $data['start_time'] < $flagTime)) {
                        $flagTime = $data['start_time'];
                    }
                    $this->updateActivityList($serverRow['id'], $data['id'], $typeList);
                }
            }

            if ($flagTime) {
                Redis('Flag')->setServerSystemFlagInfo($serverRow['id'], 'activity', $flagTime);
            }
        }
        $this->setAndRmActivityDetailList($typeList);

        //开服模板龙年大战
        if(!empty(C('IS_CROSS_SERVER'))){
            $openServerIds = Static_CrossData::getNewOpenServerList();
            $openChristmasActivityIds = Static_Data::getNewTemplateActivityChristmas();
            if($openServerIds && $openChristmasActivityIds){
                foreach ($openServerIds as $openServerId){
                    foreach ($openChristmasActivityIds as $openChristmasActivityId){
                        //圣诞大战活动生成比赛matchInfo
                        $activityInfo = Static_Data::getServerActivityInfo($openServerId, $openChristmasActivityId);
                        if(!empty($activityInfo)) {
                            if($activityInfo['type'] == Constant_Param::ACTIVITY_CHRISTMAS && !empty($activityInfo['is_new_template'])) {
                                //判断当前区是否
                                M('User_ActivityChristmas')->makeActivityChristmasMatch($openServerId, $activityInfo);
                            }
                        }
                    }
                }
            }
        }

        //更新卡包关联活动列表
        foreach (array(Constant_Param::COMMON_CARD_TYPE) as $shopType){
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $shopType, 'updateCardShopActivity', array(
                'shop_type'=>$shopType,
            ));
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $shopType, 'updateCoachCardShopActivity', array(
                'shop_type'=>$shopType,
            ));
        }
        Redis()->commitMulti();
    }

    /**
     * 更新活动详情
     * @param $activityId
     * @param $typeList
     * @throws Exception
     */
    public function updateActivityList($serverId, $activityId, &$typeList) {
        $list = Static_Data::getActivityDetailList($activityId);
        foreach($list as $row) {
            $id = $row['id'];
            $activityDetailInfo = Static_Data::getActivityDetailInfo($id);
            if($activityDetailInfo['state']) {
                $typeList[$activityDetailInfo['condition']['type']][$id] = $activityDetailInfo['condition']['refers'][0][0];
            }
        }

        // 同时注册 rank_activity_id 的 detail（冲刺类活动的消耗条件配置在 rank 活动的 detail 里）
        $activityInfo = Static_Data::getServerActivityInfo($serverId, $activityId);
        if (!empty($activityInfo['arg'])) {
            $args = json_decode($activityInfo['arg'], true);
            $rankActivityId = !empty($args['rank_activity_id']) ? (int)$args['rank_activity_id'] : 0;
            if ($rankActivityId > 0) {
                $rankList = Static_Data::getActivityDetailList($rankActivityId);
                foreach($rankList as $row) {
                    $id = $row['id'];
                    $rankDetailInfo = Static_Data::getActivityDetailInfo($id);
                    if($rankDetailInfo['state']) {
                        $typeList[$rankDetailInfo['condition']['type']][$id] = $rankDetailInfo['condition']['refers'][0][0];
                    }
                }
            }
        }

        //圣诞大战活动生成比赛matchInfo
        if(!empty($activityInfo)) {
            if($activityInfo['type'] == Constant_Param::ACTIVITY_CHRISTMAS && !empty(C('IS_CROSS_SERVER')) && empty($activityInfo['is_new_template'])) {
                //判断当前区是否
                M('User_ActivityChristmas')->makeActivityChristmasMatch($serverId, $activityInfo);
            }
        }
    }

    /**
     * 更新类型对应的活动详情（过期数据删除，新数据添加）
     * @param $typeList
     * @param $activityId
     * @return void
     */
    public function setAndRmActivityDetailList($typeList, $activityId = 0) {
        foreach ($typeList as $type => $activityDetailList) {
            $oldActivityDetailList = Redis('Activity')->getActivityDetailList($type);
            foreach ($activityDetailList as $activityDetailId => $refer) {
               // if (!isset($oldActivityDetailList[$activityDetailId])) {
                    Redis('Activity')->setActivityDetailList($type, $refer, $activityDetailId, 86400 * 7);
                //}
                unset($oldActivityDetailList[$activityDetailId]);
            }

            foreach ($oldActivityDetailList as $activityDetailId => $refer) {
                if ($activityId) {
                    //如果是单个活动，只处理本活动相关
                    $staticActivityDetail = Static_Data::getActivityDetailInfo($activityDetailId);
                    if ($staticActivityDetail['activity_id'] != $activityId) {
                        continue;
                    }
                }
                Redis('Activity')->rmActivityDetailList($type, $activityDetailId);
            }

            Redis('Activity')->setExpireTypeList($type, 86400 * 7);
            Redis()->commitMulti();
        }
    }

    /**
     * [getPlayerActivity 用户参与活动]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    array        $activity       [description]
     * @param    array        $activityDetail [description]
     * @param    integer      $batchTime      [description]
     * @return   [type]                       [description]
     */
    public function getPlayerActivity($activity, $activityDetail, $batchNo){
        $now = tt_time();
        $playerActivityInfo = Redis('PlayerActivity')->getPlayerActivity($this->uid, $activityDetail['id'], $batchNo, ['state', 'reward_time', 'reward_times']);
        $playerActivityInfo['state'] = (int) $playerActivityInfo['state'];
        $playerActivityInfo['reward_time'] = (int) $playerActivityInfo['reward_time'];
        $playerActivityInfo['reward_times'] = (int) $playerActivityInfo['reward_times'];
        $playerActivityInfo['batch_no'] = $batchNo;

        //TODO::delete( loop类的，再check一遍是否满足完成条件)
        if($playerActivityInfo['state'] > 0 && !empty($activityDetail['loop']) && $playerActivityInfo['reward_times'] < $activityDetail['loop_max_num']){
            $playerValue = $this->getValue($batchNo, $activityDetail);
            $loopAmount = $playerValue - ($playerActivityInfo['reward_times'] * $activityDetail['condition']['num']);
            if($loopAmount < $activityDetail['condition']['num']){
                $playerActivityInfo['state'] = 0;
                Redis('PlayerActivity')->setPlayerActivity($this->uid, $activityDetail['id'], $batchNo, array('state'=>0), $this->playerExpireTime);
            }
        }

        //每日重置
        if(!empty($activityDetail['daily'])){
            if($activityDetail['daily'] == self::ACTIVITY_DETAIL_DAY) {
                $activity['reward_start_time'] = strtotime(date('Ymd', $now));
                $activity['reward_end_time'] = $activity['reward_start_time'] + 86400;
                if($playerActivityInfo['reward_time'] < $activity['reward_start_time']) {
                    $playerActivityInfo['reward_time'] = 0;
                }
            }
            if($activityDetail['daily'] == self::ACTIVITY_DETAIL_WEEK) {
                if($playerActivityInfo['reward_time'] < $activity['reward_start_time']) {
                    $playerActivityInfo['reward_time'] = 0;
                }
            }
        }

        $maxTimes = $activityDetail['loop_max_num'];
        if(isset($activityDetail['loop']) && $activityDetail['loop']) {
            $playerActivityInfo['reward_time'] = 0;
        }
        $playerActivityInfo['reward_state'] = 0;
        $playerActivityInfo['max_reward_times'] = $maxTimes;
        if($playerActivityInfo['state']){
            $playerActivityInfo['reward_state'] = 2;//已领奖
            if($playerActivityInfo['reward_time'] < $activity['reward_start_time']
            && $now >= $activity['reward_start_time'] && $now <= $activity['reward_end_time'] && (!$maxTimes || ($maxTimes && $playerActivityInfo['reward_times'] < $maxTimes))) {
                $playerActivityInfo['reward_state'] = 1;//未领奖
            }
        }


        /**
         * 消耗类活动,无限兑换直至max
         */
        if(!empty($activityDetail['cost_detail_id'])) {
            if($playerActivityInfo['reward_times'] < $maxTimes) {
                $playerActivityInfo['reward_time'] = 0;
            }

            $playerActivityInfo['reward_state'] = 1;
            $playerActivityInfo['state'] = 1;

            $costDetail = Static_Data::getRewardDetailInfo($activityDetail['cost_detail_id']);
            foreach($costDetail['awards'] as $costArr) {
                $hasNum = 0;
                $info = array();
                list($resourceType, $itemId, $num) = $costArr;
                if($resourceType == Constant_Param::AWARD_TYPE_ITEM) {
                    if(empty($playerActivityInfo['reward_time'])) {
                        $hasNum = M('User_PlayerBag')->getItemNum($itemId);
                    }
                    $info = tt_get_item_info(Static_Data::getItemInfo($itemId));
                } else {
                    if(isset(Constant_HashMap::$resourceDes[$resourceType])) {
                        if(empty($playerActivityInfo['reward_time'])) {
                            $resource = Constant_HashMap::$resourceDes[$resourceType];
                            $playerResource = Redis('PlayerResource')->getById($this->uid, array($resource));
                            $hasNum = $playerResource[$resource];
                        }
                        $info = Static_Data::getResourceDes($resourceType);
                    }
                }
                $playerActivityInfo['costs'][] = array(
                    'cost_type' => $resourceType,
                    'cost_info' => $info,
                    'cost_num' => $num,
                    'has_num' => $hasNum,
                );

                if(empty($playerActivityInfo['reward_time']) && $hasNum < $num) {
                    $playerActivityInfo['reward_state'] = 0;
                    $playerActivityInfo['state'] = 0;
                }
            }

            //已经兑换到最大值,则显示活动已完成
            if($playerActivityInfo['reward_time']) {
                $playerActivityInfo['reward_state'] = 1;
                $playerActivityInfo['state'] = 2;
            }
        }
        return $playerActivityInfo;
    }

    /**
     * 获取批次号
     * @param $activityDetailInfo
     * @return bool|string
     */
    public function getBatchNo($activityDetailInfo , $time = 0) {
        if($activityDetailInfo['daily']) {
            if(!$time){
                $time = tt_time();
            }
            $batchNo = date('Ymd', $time);
            //任务周任务重置
            if($activityDetailInfo['daily'] == self::ACTIVITY_DETAIL_WEEK) {
                $batchNo = $activityDetailInfo['batch_no'] . $activityDetailInfo['daily'];
            }
            if($activityDetailInfo['activity_type'] == Constant_Param::ACTIVITY_MINING_DIAMONDS) {
                //钻石开采活动进度任务唯一批次号
                $batchNo = $batchNo .'0'.Constant_Param::ACTIVITY_MINING_DIAMONDS;
            }
        } else {
            //触发礼包，需要拿类型和最小触发条件触发
            if($activityDetailInfo['activity_type'] == Constant_Param::ACTIVITY_TRIGGER_GIFT){
                $batchNo = $activityDetailInfo['batch_no'].$activityDetailInfo['cond_num'];//保证唯一
            } else if($activityDetailInfo['activity_type'] == Constant_Param::ACTIVITY_MINING_DIAMONDS) {
                //钻石开采活动进度任务唯一批次号
                $batchNo = $activityDetailInfo['batch_no'].'0'.Constant_Param::ACTIVITY_MINING_DIAMONDS;
            }else{
                $batchNo = $activityDetailInfo['batch_no'].'0';
            }
        }
        return $batchNo;
    }

    /**
     * @desc 更新卡包关联活动列表
     * @param int $shopType
     * @return bool
     * @throws Exception
     */
    public function queueUpdateCardShopActivity($shopType = 0){
        $nowTime = tt_time();
        //活动对应卡包
        $cardShopActivityList = array();
        //卡包对应的活动id
        $cardShopActivityIdList = array();
        $serverList = Static_Data::getOpenServerList();
        foreach ($serverList as $serverRow){
            $list = Static_Data::getCardShopList($serverRow['id'], $shopType); // 全部
            if($list){
                foreach ($list as $cardShopId){
                    $info = Static_Data::getCardShop($cardShopId); // 获得卡包详情
                    if (empty($info["state"]) || $info["state"] != 1) {
                        continue;
                    }
                    if($info['shop_type'] != $shopType){
                        continue;
                    }
                    if ($info["type"] == Constant_Param::CARD_SHOP_TYPE_PROMOTION) { // 活动卡包必须在时段内
                        if($nowTime < $info["start_time"] || $nowTime >= $info["end_time"]){
                            continue;
                        }
                    }

                    $activityList = $activityDetailList = array();
                    $traceTypeList = array(Constant_Param::ACTIVITY_SPECIFIC_CARD_SHOP_TIMES => 1, Constant_Param::ACTIVITY_SPECIFIC_CARD_SHOP =>2);
                    foreach ($traceTypeList as $typeId => $typeSort){
                        $typeDetailList = Redis('Activity')->getActivityDetailList($typeId);
                        if(empty($typeDetailList)){
                            continue;
                        }
                        foreach ($typeDetailList as $detailId => $refer){
                            if ($cardShopId != $refer) {
                                continue;
                            }
                            $detailInfo = Static_Data::getActivityDetailInfo($detailId);
                            if(empty($detailInfo) || empty($detailInfo['state'])){
                                continue;
                            }
                            $activityInfo = Static_Data::getActivityInfo($detailInfo['activity_id']);
                            if(empty($activityInfo['state'])){
                                continue;
                            }
                            //活动时间范围
                            if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['end_time']){
                                continue;
                            }
                            //正序：排序 + 活动结束时间 + 活动类型（抽卡次数 > 抽卡资源消耗）
                            $activityInfo['sort_value'] = $activityInfo['sort'] . $activityInfo['end_time'] . $typeSort;
                            $activityList[$detailInfo['activity_id']] = $activityInfo['sort_value'];
                            $activityDetailList[$detailInfo['activity_id']][] = array(
                                'id'=> $detailId,
                                'sort'=>$detailInfo['sort'],
                            );
                        }

                    }

                    if(!empty($activityList)){
                        //正序
                        asort($activityList);
                        foreach ($activityList as $activityId =>$sort){
                            $detailList = $activityDetailList[$activityId];
                            $detailList = tt_array_sort($detailList , 'sort' ,'SORT_ASC');
                            $cardShopActivityList[$cardShopId][] = array(
                                'id'=>$activityId,
                                'sort'=>$sort,
                                'detail_list'=>$detailList,
                            );
                            //卡包对应的活动id
                            $cardShopActivityIdList[] = $activityId;
                        }
                    }
                }
            }

            //卡包关联活动列表(覆盖)
            Redis('CardShop')->setCardShopActivityList($serverRow['id'], $shopType, $cardShopActivityList);
            //卡包对应的活动id(覆盖)
            Redis('CardShop')->setCardShopActivityIdList($serverRow['id'],$shopType, $cardShopActivityIdList);
            Redis()->commitMulti();
        }
        return true;
    }

    /**
     * @desc 更新教练卡包活动列表
     * @param int $shopType
     * @return bool
     * @throws Exception
     */
    public function queueUpdateCoachCardShopActivity($shopType = 0){
        $nowTime = tt_time();
        //活动对应卡包
        $cardShopActivityList = array();
        //卡包对应的活动id
        $cardShopActivityIdList = array();
        $serverList = Static_Data::getOpenServerList();
        foreach ($serverList as $serverRow){
            $list = Static_Data::getCoachCardShopList($serverRow['id'], $shopType); // 全部
            if($list){
                foreach ($list as $cardShopId){
                    $info = Static_Data::getCoachCardShop($cardShopId); // 获得卡包详情
                    if (empty($info["state"]) || $info["state"] != 1) {
                        continue;
                    }
                    if($info['shop_type'] != $shopType){
                        continue;
                    }
                    if ($info["type"] == Constant_Param::CARD_SHOP_TYPE_PROMOTION) { // 活动卡包必须在时段内
                        if($nowTime < $info["start_time"] || $nowTime >= $info["end_time"]){
                            continue;
                        }
                    }

                    $activityList = $activityDetailList = array();
                    $traceTypeList = array(Constant_Param::ACTIVITY_SPECIFIC_COACH_CARD_SHOP_TIMES => 1, Constant_Param::ACTIVITY_SPECIFIC_COACH_CARD_SHOP =>2);
                    foreach ($traceTypeList as $typeId => $typeSort){
                        $typeDetailList = Redis('Activity')->getActivityDetailList($typeId);
                        if(empty($typeDetailList)){
                            continue;
                        }
                        foreach ($typeDetailList as $detailId => $refer){
                            if ($cardShopId != $refer) {
                                continue;
                            }
                            $detailInfo = Static_Data::getActivityDetailInfo($detailId);
                            if(empty($detailInfo) || empty($detailInfo['state'])){
                                continue;
                            }
                            $activityInfo = Static_Data::getActivityInfo($detailInfo['activity_id']);
                            if(empty($activityInfo['state'])){
                                continue;
                            }
                            //活动时间范围
                            if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['end_time']){
                                continue;
                            }
                            //正序：排序 + 活动结束时间 + 活动类型（抽卡次数 > 抽卡资源消耗）
                            $activityInfo['sort_value'] = $activityInfo['sort'] . $activityInfo['end_time'] . $typeSort;
                            $activityList[$detailInfo['activity_id']] = $activityInfo['sort_value'];
                            $activityDetailList[$detailInfo['activity_id']][] = array(
                                'id'=> $detailId,
                                'sort'=>$detailInfo['sort'],
                            );
                        }

                    }

                    if(!empty($activityList)){
                        //正序
                        asort($activityList);
                        foreach ($activityList as $activityId =>$sort){
                            $detailList = $activityDetailList[$activityId];
                            $detailList = tt_array_sort($detailList , 'sort' ,'SORT_ASC');
                            $cardShopActivityList[$cardShopId][] = array(
                                'id'=>$activityId,
                                'sort'=>$sort,
                                'detail_list'=>$detailList,
                            );
                            //卡包对应的活动id
                            $cardShopActivityIdList[] = $activityId;
                        }
                    }
                }
            }

            //卡包关联活动列表(覆盖)
            Redis('CoachCardShop')->setCoachCardShopActivityList($serverRow['id'], $shopType, $cardShopActivityList);
            //卡包对应的活动id(覆盖)
            Redis('CoachCardShop')->setCoachCardShopActivityIdList($serverRow['id'],$shopType, $cardShopActivityIdList);
            Redis()->commitMulti();
        }
        return true;
    }

    /**
     * @desc 发放已过期卡包奖励
     * @param int $shopType
     * @return bool
     * @throws Exception
     */
    public function queueSendCardShopReward($shopType = 0){
        if (!$this->addLock(tt_create_rkey(array('SEND_CARD_SHOP_REWARD_LOCK' , $shopType)))){
            return false;
        }

        $staticMessage = Static_Data::getMessageById(Constant_Param::MESSAGE_CARD_SHOP_FINISH_REWARD);
        if (empty($staticMessage)){
            return false;
        }

        $nowTime = tt_time();

        //12小时之前
        $finishStartTime = $nowTime - (12 * 3600);
        $finishEndTime = $nowTime;

        //活动对应卡包
        $cardShopActivityList = array();

        $list = Static_Data::getFinishCardShopList($finishStartTime, $finishEndTime, $shopType); // 全部
        if($list){
            foreach ($list as $cardShopId){
                //获取卡包已发奖励信息(是否脚本已执行过)
                $cardShopSendRewardTime = Redis('CardShop')->getCardShopSendRewardInfo($cardShopId);
                if (!empty($cardShopSendRewardTime)){
                    continue;
                }

                $info = Static_Data::getCardShop($cardShopId); // 获得卡包详情
                if (empty($info["state"]) || $info["state"] != 1) {
                    continue;
                }
                if($info['shop_type'] != $shopType){
                    continue;
                }
                if ($info["type"] == Constant_Param::CARD_SHOP_TYPE_PROMOTION) { // 活动卡包必须过期
                    if($nowTime >= $info["start_time"] && $nowTime <= $info["end_time"]){
                        continue;
                    }
                }

                //根据类型获取活动详情列表
                $typeDetailList = Static_Data::getActivityDetailListByCondType(Constant_Param::ACTIVITY_SPECIFIC_CARD_SHOP_TIMES, $cardShopId);
                if(empty($typeDetailList)){
                    continue;
                }

                foreach ($typeDetailList as $typeDetailRow){
                    $activityInfo = Static_Data::getActivityInfo($typeDetailRow['activity_id']);
                    if(empty($activityInfo['state'])){
                        continue;
                    }

                    $detailInfo = Static_Data::getActivityDetailInfo($typeDetailRow['id']);
                    if(empty($detailInfo) || empty($detailInfo['state'])){
                        continue;
                    }

                    $cardShopActivityList[$cardShopId][] = $detailInfo;
                }
            }
        }

        if (!empty($cardShopActivityList)){
            foreach ($cardShopActivityList as $cardShopIdValue => $activityDetailListRow){
                //设置卡包已发奖励信息
                Redis('CardShop')->setCardShopSendRewardInfo($cardShopIdValue, $nowTime, 86400*7);

                $cardShopInfo = Static_Data::getCardShop($cardShopIdValue); // 获得卡包详情
                //获取抽卡玩家列表
                $playerList = Redis('CardShop')->getCardShopPlayerList($cardShopIdValue);
                if (!empty($playerList)){
                    foreach ($playerList as $playerId){
                        $rewardList = array();
                        M('User_Player')->setPlayerId($playerId);

                        foreach ($activityDetailListRow as $activityDetailRow){

                            if(empty($activityDetailRow) || empty($activityDetailRow['state'])){
                                continue;
                            }
                            if(empty($activityDetailRow['condition']['num'])){
                                continue;
                            }
                            if(empty($activityDetailRow['reward_detail_id'])){
                                continue;
                            }

                            $batchNo = M("User_Activity")->getBatchNo($activityDetailRow);

                            $playerActivityInfo = Redis('PlayerActivity')->getPlayerActivity($playerId, $activityDetailRow['id'], $batchNo, ['state', 'reward_time', 'reward_times']);
                            $playerActivityInfo['state'] = (int) $playerActivityInfo['state'];
                            $playerActivityInfo['reward_time'] = (int) $playerActivityInfo['reward_time'];
                            $playerActivityInfo['reward_times'] = (int) $playerActivityInfo['reward_times'];

                            if(empty($playerActivityInfo['state'])){
                                continue;
                            }

                            if($playerActivityInfo['reward_time']) {
                                continue;
                            }

                            //达到最大领取次数
                            if ($activityDetailRow['loop_max_num']) {
                                if($playerActivityInfo['reward_times'] >= $activityDetailRow['loop_max_num']) {
                                    continue;
                                }
                            }

                            //获取奖励奖品
                            $rewardDetailRow = Static_Data::getRewardDetailInfo($activityDetailRow['reward_detail_id']);
                            if(empty($rewardDetailRow['awards'])) {
                                continue;
                            }

                            $multiple = 1;
                            if ($activityDetailRow['loop']) {
                                $value = M('User_Activity')->getValue($batchNo, $activityDetailRow);
                                $min = $activityDetailRow['condition']['num'];
                                if ($value) {
                                    $value -= $min * $playerActivityInfo['reward_times'];
                                }
                                $multiple = (int)($value / $min);

                                //剩余领奖次数不足
                                if (!$multiple) {
                                    continue;
                                }

                                //剩余最大领奖次数
                                if ($activityDetailRow['loop_max_num']) {
                                    $multiple = min($multiple, $activityDetailRow['loop_max_num'] - $playerActivityInfo['reward_times']);
                                }
                            }

                            tt_reward_to_gather($rewardDetailRow['awards'], $rewardList, $multiple);
                            Redis('PlayerActivity')->setPlayerActivityHIncr($playerId, $activityDetailRow['id'], $batchNo, 'reward_times', $multiple);
                            Redis('PlayerActivity')->setPlayerActivity($playerId, $activityDetailRow['id'], $batchNo, array('reward_time' => $nowTime, 'is_sys_send' => 1), $this->playerExpireTime);
                        }

                        if (!empty($rewardList)){
                            M('User_Message')->createPlayerMessage($staticMessage, array($cardShopInfo['title']), 0, 0, $rewardList);
                        }

                        Redis()->commitMulti();
                    }
                }
            }
        }

        Redis()->commitMulti();
        return true;
    }

    /**
     * @desc 发放已过期教练卡包奖励
     * @param int $shopType
     * @return bool
     * @throws Exception
     */
    public function queueSendCoachCardShopReward($shopType = 0){
        if (!$this->addLock(tt_create_rkey(array('SEND_COACH_CARD_SHOP_REWARD_LOCK' , $shopType)))){
            return false;
        }

        $staticMessage = Static_Data::getMessageById(Constant_Param::MESSAGE_CARD_SHOP_FINISH_REWARD);
        if (empty($staticMessage)){
            return false;
        }

        $nowTime = tt_time();

        //12小时之前
        $finishStartTime = $nowTime - (12 * 3600);
        $finishEndTime = $nowTime;

        //活动对应卡包
        $cardShopActivityList = array();

        $list = Static_Data::getFinishCoachCardShopList($finishStartTime, $finishEndTime, $shopType); // 全部
        if($list){
            foreach ($list as $cardShopId){
                //获取教练卡包已发奖励信息(是否脚本已执行过)
                $cardShopSendRewardTime = Redis('CoachCardShop')->getCoachCardShopSendRewardInfo($cardShopId);
                if (!empty($cardShopSendRewardTime)){
                    continue;
                }

                $info = Static_Data::getCoachCardShop($cardShopId); // 获得卡包详情
                if (empty($info["state"]) || $info["state"] != 1) {
                    continue;
                }
                if($info['shop_type'] != $shopType){
                    continue;
                }
                if ($info["type"] == Constant_Param::CARD_SHOP_TYPE_PROMOTION) { // 活动卡包必须过期
                    if($nowTime >= $info["start_time"] && $nowTime <= $info["end_time"]){
                        continue;
                    }
                }

                //根据类型获取活动详情列表
                $typeDetailList = Static_Data::getActivityDetailListByCondType(Constant_Param::ACTIVITY_SPECIFIC_COACH_CARD_SHOP_TIMES, $cardShopId);
                if(empty($typeDetailList)){
                    continue;
                }

                foreach ($typeDetailList as $typeDetailRow){
                    $activityInfo = Static_Data::getActivityInfo($typeDetailRow['activity_id']);
                    if(empty($activityInfo['state'])){
                        continue;
                    }

                    $detailInfo = Static_Data::getActivityDetailInfo($typeDetailRow['id']);
                    if(empty($detailInfo) || empty($detailInfo['state'])){
                        continue;
                    }

                    $cardShopActivityList[$cardShopId][] = $detailInfo;
                }
            }
        }

        if (!empty($cardShopActivityList)){
            foreach ($cardShopActivityList as $cardShopIdValue => $activityDetailListRow){
                //设置教练卡包已发奖励信息
                Redis('CoachCardShop')->setCoachCardShopSendRewardInfo($cardShopIdValue, $nowTime, 86400*7);

                $cardShopInfo = Static_Data::getCoachCardShop($cardShopIdValue); // 获得卡包详情
                //获取抽卡玩家列表
                $playerList = Redis('CoachCardShop')->getCoachCardShopPlayerList($cardShopIdValue);
                if (!empty($playerList)){
                    foreach ($playerList as $playerId){
                        $rewardList = array();
                        M('User_Player')->setPlayerId($playerId);

                        foreach ($activityDetailListRow as $activityDetailRow){

                            if(empty($activityDetailRow) || empty($activityDetailRow['state'])){
                                continue;
                            }
                            if(empty($activityDetailRow['condition']['num'])){
                                continue;
                            }
                            if(empty($activityDetailRow['reward_detail_id'])){
                                continue;
                            }

                            $batchNo = M("User_Activity")->getBatchNo($activityDetailRow);

                            $playerActivityInfo = Redis('PlayerActivity')->getPlayerActivity($playerId, $activityDetailRow['id'], $batchNo, ['state', 'reward_time', 'reward_times']);
                            $playerActivityInfo['state'] = (int) $playerActivityInfo['state'];
                            $playerActivityInfo['reward_time'] = (int) $playerActivityInfo['reward_time'];
                            $playerActivityInfo['reward_times'] = (int) $playerActivityInfo['reward_times'];

                            if(empty($playerActivityInfo['state'])){
                                continue;
                            }

                            if($playerActivityInfo['reward_time']) {
                                continue;
                            }

                            //达到最大领取次数
                            if ($activityDetailRow['loop_max_num']) {
                                if($playerActivityInfo['reward_times'] >= $activityDetailRow['loop_max_num']) {
                                    continue;
                                }
                            }

                            //获取奖励奖品
                            $rewardDetailRow = Static_Data::getRewardDetailInfo($activityDetailRow['reward_detail_id']);
                            if(empty($rewardDetailRow['awards'])) {
                                continue;
                            }

                            $multiple = 1;
                            if ($activityDetailRow['loop']) {
                                $value = M('User_Activity')->getValue($batchNo, $activityDetailRow);
                                $min = $activityDetailRow['condition']['num'];
                                if ($value) {
                                    $value -= $min * $playerActivityInfo['reward_times'];
                                }
                                $multiple = (int)($value / $min);

                                //剩余领奖次数不足
                                if (!$multiple) {
                                    continue;
                                }

                                //剩余最大领奖次数
                                if ($activityDetailRow['loop_max_num']) {
                                    $multiple = min($multiple, $activityDetailRow['loop_max_num'] - $playerActivityInfo['reward_times']);
                                }
                            }

                            tt_reward_to_gather($rewardDetailRow['awards'], $rewardList, $multiple);
                            Redis('PlayerActivity')->setPlayerActivityHIncr($playerId, $activityDetailRow['id'], $batchNo, 'reward_times', $multiple);
                            Redis('PlayerActivity')->setPlayerActivity($playerId, $activityDetailRow['id'], $batchNo, array('reward_time' => $nowTime, 'is_sys_send' => 1), $this->playerExpireTime);
                        }

                        if (!empty($rewardList)){
                            M('User_Message')->createPlayerMessage($staticMessage, array($cardShopInfo['title']), 0, 0, $rewardList);
                        }

                        Redis()->commitMulti();
                    }
                }
            }
        }

        Redis()->commitMulti();
        return true;
    }

    /**
     * 限时首充
     * @return array
     */
    public function timeLimitList(){
        //同一时间,最多显示3个
        $maxNum = 3;
        $list = $unStartList = array();
        $nowTime = tt_time();
        $timeLimitList = Static_Data::getTimeLimitList($nowTime);
        foreach ($timeLimitList as $row){
            if($nowTime < $row['start_time'] || $nowTime > $row['end_time']){
                continue;
            }
            $rechargeTime = Redis('ActivityTimeLimit')->getTimeLimitActivityTime($this->uid, $row['id'] , 'pay');
            //已购买
            if($rechargeTime){
                continue;
            }
            //渠道区服限制
            if(!M('User_Player')->getLimitServerChannel($row, Constant_Param::SERVER_RELATION_ACTIVITY_TIME_LIMIT)){
                continue;
            }
            $joinTime = Redis('ActivityTimeLimit')->getTimeLimitActivityTime($this->uid, $row['id'], 'join');
            if (!$joinTime) {
                if(!$row['type']){
                    $expireTime = $row['end_time'];
                }else{
                    $expireTime = $nowTime + $row['expire'];
                }
            } else {
                if(!$row['type']){
                    $expireTime = $row['end_time'];
                }else{
                    $expireTime = $joinTime + $row['expire'];
                }
            }
            if($expireTime > $row['end_time']){
                $expireTime = $row['end_time'];
            }
            $ttl = $expireTime - $nowTime;
            //已过期
            if($ttl < 0){
                continue;
            }
            if($joinTime){
                $row['expire_seconds'] = $ttl; // 剩余时间
                $row['show_sort'] = sprintf("%06d", intval($ttl)) . sprintf("%03d", $row['sort']);
                $list[] = $row;
                if(count($list) >= $maxNum){
                    break;
                }
            }else{
                $unStartList[] = $row;
            }
        }
        if(count($list) < $maxNum && $unStartList){
            foreach ($unStartList as $row){
                if(!$row['type']){
                    $expireTime = $row['end_time'];
                }else{
                    $expireTime = $nowTime + $row['expire'];
                }
                $ttl = $expireTime - $nowTime;
                //已过期
                if($ttl < 0){
                    continue;
                }

                $joinTime = Redis('ActivityTimeLimit')->getTimeLimitActivityTime($this->uid, $row['id'], 'join');
                if($joinTime){
                    continue;
                }
                Redis('ActivityTimeLimit')->setTimeLimitActivityTime($this->uid, $row['id'] , $nowTime , $row['end_time'], 'join');
                $row['expire_seconds'] = $ttl; // 剩余时间
                $row['show_sort'] = sprintf("%06d", intval($ttl)) . sprintf("%03d", $row['sort']);
                $list[] = $row;
                if(count($list) >= $maxNum){
                    break;
                }
            }
        }

        if($list){
            //正序
            $list = tt_array_sort($list , 'show_sort' , "SORT_ASC");
        }

        //更新查看限时首充活动时间
        //M("User_PlayerFlag")->savePaymentFlag('time_limit_check', $nowTime);
        $result = array(
            'list'=>$list,
        );
        return $result;
    }

    /**
     * 新手考核活动增加积分
     * @param $staticActivityDetail
     * @return void
     */
    private function addPlayerAssessScore($staticActivityDetail) {
        if(!empty($staticActivityDetail['score'])) {
            $staticActivityAssess = Static_Data::getActivityAssess($staticActivityDetail['score']);
            if ($staticActivityAssess) {
                Redis('PlayerActivity')->hIncrAccessScore($this->uid, 'score'.$staticActivityAssess['type'], $staticActivityAssess['score'], $this->playerExpireTime);
            }
        }
    }

    /**
     * 触发新手评级
     * @return bool
     */
    public function triggerAssess() {
        list($isNewComer) = M('User_Player')->checkNewComer();
        if ($isNewComer) {
            return false;
        }

        $playerAccess = Redis('PlayerActivity')->getAccess($this->uid, ['level', 'reward_time', 'score1', 'score2', 'score3', 'score4']);
        if(!$playerAccess['level'] || !$playerAccess['reward_time']) {
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $this->uid, 'updateAccessLevel', array(
                'player_id' => $this->uid,
                'player_access' => [
                    'level' => (int)$playerAccess['level'],
                    'reward_time' => (int)$playerAccess['reward_time'],
                    'score1' => (int)$playerAccess['score1'],
                    'score2' => (int)$playerAccess['score2'],
                    'score3' => (int)$playerAccess['score3'],
                    'score4' => (int)$playerAccess['score4'],
                ],
            ));
            return true;
        }

        return false;
    }

    /**
     * 新手评级(队列)
     * @param $playerAccess
     * @return void
     */
    public function queueUpdateAccessLevel($playerAccess) {
        //直接通过数据库获取评级信息
        if (!$playerAccess['level']) {
            $levelInfo = Static_DbData::getAccessLevelInfoByScore($playerAccess['score1'], $playerAccess['score2'],
                $playerAccess['score3'], $playerAccess['score4']);
            if ($levelInfo) {
                Redis('PlayerActivity')->setAccess($this->uid, ['level' => $levelInfo['id'], 'report_time' => tt_time()],
                    $this->playerExpireTime);
                $exchange = [];
                $exchangeResult = [];
                $rewardDetailInfo = Static_Data::getRewardDetailInfo($levelInfo['reward_detail_id']);
                if (!empty($rewardDetailInfo['awards'])) {
                    tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
                    $exchangeResult = M('User_Player')->exchange($exchange);
                }

                //modify@2024-02-23 by 刘宦卿(不弹框告知了)
                M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, [/*'activity_assess' => [
                    'name' => $levelInfo['name'],
                    'reward_list' => $exchangeResult['reward_list'] ?? [],
                ], */'exchange' => $exchangeResult], [$this->uid]);
            }
        }

        if (!$playerAccess['reward_time']) {
            Redis('PlayerActivity')->setAccess($this->uid, ['reward_time' => tt_time()],
                $this->playerExpireTime);
            //未领取的新手奖励（含新手七日奖励，基础考核奖励，荣耀考核奖励），直接发送玩家by刘智慧@2023-10-09 18:33
            $typeActivity = $this->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_TYPE_NEW_COMER);
            if ($typeActivity) {
                $player = Redis('Player')->getPlayerById($this->uid, ['create_time']);
                $rewardEndTime = tt_today_zero() + 86400;
                $subActivityList = Static_Data::getActivitySubList($typeActivity['id']);
                foreach ($subActivityList as $subActivity) {
                    if (!$subActivity['type'] || $subActivity['type'] == Constant_Param::ACTIVITY_TYPE_ASSESS) {
                        $detailList = Static_Data::getActivityDetailList($subActivity['id']);
                        if (!$detailList) {
                            continue;
                        }

                        $staticActivity = [
                            'start_time' => $player['create_time'],
                            'end_time' => $rewardEndTime,
                            'reward_start_time' => $player['create_time'],
                            'reward_end_time' => $rewardEndTime,
                        ];

                        foreach ($detailList as $detail) {
                            $staticActivityDetail = Static_Data::getActivityDetailInfo($detail['id']);
                            if (!empty($staticActivityDetail['message_id'])) {
                                $activityDetail = $this->formatActivityDetailData($staticActivityDetail, $staticActivity);
                                if ($activityDetail['player_info']['reward_state'] == 1) {
                                    $staticMessage = Static_Data::getMessageById($staticActivityDetail['message_id']);
                                    if ($staticMessage) {
                                        M('User_Message')->createPlayerMessage($staticMessage, [], $staticActivityDetail['reward_detail_id']);
                                        Redis()->commitMulti();
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }

        Redis()->commitMulti();
    }

    /**
     * 系统活动依赖玩家数据
     * @param $staticActivityInfo
     * @return void
     */
    public function getActivityTimeByPlayer(&$staticActivityInfo) {
        $activityType = (!empty($staticActivityInfo['ptype']) ? $staticActivityInfo['ptype'] : 0) ?: $staticActivityInfo['type'];
        //要依赖玩家算开始时间和结束时间
        if (!empty($activityType)) {
            if($activityType == Constant_Param::ACTIVITY_TYPE_NEW_COMER) {
                list($isNewComer, $startTime, $endTime) = M('User_Player')->checkNewComer();
                if($isNewComer) {
                    //上线后修复以及新增的用此
                    $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('new_seven_type'));
                    //1:老7日
                    if (!empty($playerExtra['new_seven_type']) && $playerExtra['new_seven_type'] == 1){
                        $staticActivityInfo['show_time'] = $staticActivityInfo['start_time']
                            = $staticActivityInfo['reward_start_time'] = $startTime;
                        $staticActivityInfo['end_time'] = $staticActivityInfo['reward_end_time'] = $endTime;
                        $staticActivityInfo['batch_no'] = date('Ymd', $staticActivityInfo['start_time']);
                    }
                }
            } else if($activityType == Constant_Param::ACTIVITY_TYPE_FIRST_PAY) {
                //判断玩家是否弹出首充
                list($startTime, $endTime) = M('User_Player')->checkFirstPay();
                $staticActivityInfo['show_time'] = $staticActivityInfo['start_time']
                    = $staticActivityInfo['reward_start_time'] = $startTime;
                $staticActivityInfo['end_time'] = $staticActivityInfo['reward_end_time'] = $endTime;
                $staticActivityInfo['batch_no'] = date('Ymd', $staticActivityInfo['start_time']);
            } else if($activityType == Constant_Param::ACTIVITY_TYPE_MAIN_TASK) {
                $player = Redis('Player')->getPlayerById($this->uid, ['create_time']);
                $staticActivityInfo['show_time'] = $staticActivityInfo['start_time']
                    = $staticActivityInfo['reward_start_time'] = $player['create_time'];
                //结束时间永远是明天
                $staticActivityInfo['end_time'] = $staticActivityInfo['reward_end_time'] = tt_today_zero() + 86400;
                $staticActivityInfo['batch_no'] = date('Ymd', $staticActivityInfo['start_time']);
            } else if($activityType == Constant_Param::ACTIVITY_TYPE_ELITE_SCOUT) {
                //获取球探精英活动玩家购买|领取|登录天数信息
                list($startTime, $endTime, $isBuy, $isReceived, $isHide) = $this->checkEliteScout($this->uid, $staticActivityInfo);
                $staticActivityInfo['show_time'] = $staticActivityInfo['start_time']
                    = $staticActivityInfo['reward_start_time'] = $startTime;
                $staticActivityInfo['end_time'] = $staticActivityInfo['reward_end_time'] = $endTime;
                $staticActivityInfo['is_buy'] = $isBuy;
                $staticActivityInfo['is_received'] = $isReceived;
                $staticActivityInfo['is_player_hide'] = $isHide;
                $staticActivityInfo['batch_no'] = date('Ymd', $staticActivityInfo['start_time']);
            }else if($activityType == Constant_Param::ACTIVITY_NEW_HAND) {//新手7+14日活动
                list($isNewComer, $startTime, $endTime) = M('User_Player')->checkNewComer();

                //上线后修复以及新增的用此
                $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('new_seven_type', 'open_new_fourteen_time'));

                //7日内
                if($isNewComer) {
                    //14日活动不处理时间
                    if ($staticActivityInfo['type'] != Constant_Param::ACTIVITY_NEW_HAND_FOURTEEN){
                        $startTime = strtotime(date('Ymd', $startTime));
                        //2:新7日
                        if (!empty($playerExtra['new_seven_type']) && $playerExtra['new_seven_type'] == 2){
                            $staticActivityInfo['show_time'] = $staticActivityInfo['start_time']
                                = $staticActivityInfo['reward_start_time'] = $startTime;
                            $staticActivityInfo['end_time'] = $staticActivityInfo['reward_end_time'] = $endTime;
                            $staticActivityInfo['batch_no'] = date('Ymd', $staticActivityInfo['start_time']);
                        }
                    }
                }else{
                    //新手7日类型配置
                    $newHandParam = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_NEW_HAND, true);
                    $newHandType = $newHandParam['new_hand_type'];
                    //14日和新手卡包才有
                    if (in_array($staticActivityInfo['type'], array(Constant_Param::ACTIVITY_NEW_HAND_FOURTEEN, Constant_Param::ACTIVITY_TYPE_NEW_SHOP, Constant_Param::ACTIVITY_TYPE_CARD_SHOP))){
                        //第二种才有14天阶段的新手
                        if ($newHandType == 2 && !empty($playerExtra['open_new_fourteen_time'])){
                            //14日是否结束
                            $currDateTime = strtotime(date('Ymd'));
                            if ($currDateTime <= $playerExtra['open_new_fourteen_time'] + 6*86400){
                                $staticActivityInfo['show_time'] = $staticActivityInfo['start_time'] = $staticActivityInfo['reward_start_time'] = $playerExtra['open_new_fourteen_time'];
                                $staticActivityInfo['end_time'] = $staticActivityInfo['reward_end_time'] = $playerExtra['open_new_fourteen_time'] + 6 * 86400 + 86399;
                                $staticActivityInfo['batch_no'] = date('Ymd', $staticActivityInfo['start_time']);
                            }
                        }
                    }
                }
            }
        }
    }

    /**
     * 特殊活动类型检测
     * @param $activityId
     * @param array $staticActivityInfo
     * @return void
     * @throws Exception
     */
    public function checkActivityType($activityId, array &$staticActivityInfo = []) {
        if (empty($staticActivityInfo)) {
            $staticActivityInfo = Static_Data::getActivityInfo($activityId);
        }
        $this->getActivityTimeByPlayer($staticActivityInfo);

        $activityType = (!empty($staticActivityInfo['ptype']) ? $staticActivityInfo['ptype'] : 0) ?: $staticActivityInfo['type'];
        //判断玩家是否能购买
        if($activityType && in_array($activityType, array(Constant_Param::ACTIVITY_TYPE_NEW_COMER, Constant_Param::ACTIVITY_TYPE_FIRST_PAY, Constant_Param::ACTIVITY_NEW_HAND)) && empty($staticActivityInfo['start_time'])) {
            E(Constant_Status::PARAM_ERROR);
        }
    }

    /**
     * 购买球探精英
     * @param  $activityId  int  活动ID
     * @param array $extra
     * @return array|int
     * @throws Exception
     */
    public function buyActivityEliteScout($activityId, $extra = array()) {
        $this->addLock();
        $activityInfo = Static_Data::getActivityInfo($activityId);
        if(empty($activityInfo['arg'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $costInfo = json_decode($activityInfo['arg'], true);
        if(empty($costInfo['cost_num'])){
            E(Constant_Status::PARAM_ERROR);
        }

        $this->getActivityTimeByPlayer($activityInfo);

        $nowTime = tt_time();
        if($activityInfo['show_time'] > $nowTime) {
            if(empty(M('User_Player')->isSeer())) {
                E(Constant_Status::ACTIVITY_NOT_BEGIN);
            }
        }
        if($activityInfo['reward_end_time'] < $nowTime) {
            E(Constant_Status::ACTIVITY_HAS_END);
        }
        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('buy_elite_scout_time'));
        //是否已经购买
        if(!empty($playerExtraInfo['buy_elite_scout_time'])) {
            E(Constant_Status::ACTIVITY_FUND_BUY_ONLY_ONCE);
        }
        //人民币购买
        $args = array_merge(array(
            'type' => Constant_Param::EXCHANGE_TO_ELITE_SCOUT,
            'payment_id' => $activityId,
            'type_id' => $activityId,
            'num' => $costInfo['cost_num'],
            'name' => $costInfo['title'],
        ), $extra);
        $exchange = array();
        M("User_Payment")->setArgs($args);
        list($payOk, $result) = M('User_Player')->pay($exchange);
        return $result;
    }

    /**
     * 购买球探精英回调
     * @param $activityId
     * @param $exchange
     * @return array[]
     * @throws Exception
     */
    public function finishPlayerEliteScout($activityId , $exchange) {
        $activityInfo = Static_Data::getActivityInfo($activityId);
        if(empty($activityInfo) || empty($activityInfo['state']) || empty($activityInfo['arg'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $costInfo = json_decode($activityInfo['arg'], true);
        if(empty($costInfo['cost_num'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('buy_elite_scout_time'));
        //判断是否已经购买
        if(!empty($playerExtraInfo['buy_elite_scout_time'])) {
            E(Constant_Status::ACTIVITY_FUND_BUY_ONLY_ONCE);
        }
        //发送奖励
        $rewardInfo = Static_Data::getRewardDetailInfo($costInfo['reward_detail_id']);
        tt_reward_to_exchange($rewardInfo['awards'], $exchange);
        $exchangeResult = array();
        if($exchange){
            M('Common_Tracer')->setArgs(array(4 => Constant_Param::EXCHANGE_TO_ELITE_SCOUT));
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        //购买成功，写入记录
        Redis('PlayerExtra')->savePlayerExtra($this->uid, array('buy_elite_scout_time' => tt_time()), $this->playerExpireTime);

        //触发红点
        $flag = $this->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group']);
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);
        $result = array(
            'exchange' => $exchangeResult
        );
        return $result;
    }

    /**
     * 球探精英活动
     * @param $playerId
     * @param array $staticActivityInfo
     * @return array
     * @throws Exception
     */
    public function checkEliteScout($playerId, $staticActivityInfo = array()){
        if(empty($staticActivityInfo)) {
            $staticActivityInfo = M("User_Activity")->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_TYPE_ELITE_SCOUT);
        }

        $isBuy = $isReceived = $isPlayerHide = 0;
        $endTime = tt_today_zero() - 1;
        $player = Redis('Player')->getPlayerById($playerId, ['id', 'create_time']);
        $regTime = (int)$player["create_time"];
        if(!empty($staticActivityInfo)) {
            if (isset($staticActivityInfo['activity_id'])) {
                $activityId = $staticActivityInfo['activity_id'];
            } else {
                $activityId = $staticActivityInfo['id'];
            }

            //获取玩家领取状态
            $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($player['id'], array('buy_elite_scout_time', 'receive_elite_scout_time'));
            $isBuy = $playerExtra['buy_elite_scout_time'] ?: 0;
            $isReceived = $playerExtra['receive_elite_scout_time'] ?: 0;

            $detailList = Static_Data::getActivityDetailList($activityId);
            $activityDetailRow = Static_Data::getActivityDetailInfo(end($detailList)['id']);
            $activityDetailRow['batch_no'] = $staticActivityInfo['batch_no'] = date('Ymd', $regTime);
            $batchNo = $this->getBatchNo($activityDetailRow);
            $value = $this->getValue($batchNo, $activityDetailRow);
            if($value > $activityDetailRow['cond_num'] || $isReceived) {
                $isPlayerHide = 1;
            } else {
                $endTime = tt_today_zero() + 86400;
            }
        }

        return [$regTime, $endTime, $isBuy, $isReceived, $isPlayerHide];
    }

    /**
     * 队列发送玩家球探精英活动奖励
     * @param $playerId
     * @return bool
     */
    public function sendEliteScoutReward($playerId) {
        //获取玩家领取状态
        $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($playerId, array('buy_elite_scout_time', 'receive_elite_scout_time'));
        if (empty($playerExtra['buy_elite_scout_time']) || !empty($playerExtra['receive_elite_scout_time'])) {
            return false;
        }

        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'sendEliteScoutReward', array('player_id' => $this->uid));

        return true;
    }

    /**
     * 领取球探精英活动奖励（登录触发）
     * @throws Exception
     */
    public function queueSendEliteScoutReward() {
        $staticActivityInfo = M("User_Activity")->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_TYPE_ELITE_SCOUT);
        if(empty($staticActivityInfo)) {
            return false;
        }
        $this->getActivityTimeByPlayer($staticActivityInfo);
        if(empty($staticActivityInfo['is_player_hide']) || empty($staticActivityInfo['is_buy']) || !empty($staticActivityInfo['is_received'])) {
            return false;
        }

        //没有领奖的玩家手动延迟领取奖励时间
        $staticActivityInfo['reward_end_time'] = tt_today_zero() + 86400;

        $detailList = Static_Data::getActivityDetailList($staticActivityInfo['id']);
        $now = tt_time();
        foreach ($detailList as $activityDetailInfo) {
            //活动详情
            $activityDetailRow = Static_Data::getActivityDetailInfo($activityDetailInfo['id']);
            if(empty($activityDetailRow) || empty($activityDetailRow['state'])){
                continue;
            }
            if(empty($activityDetailRow['condition']['num'])){
                continue;
            }
            if(empty($activityDetailRow['reward_detail_id'])){
                continue;
            }

            if(empty($activityDetailRow['message_id'])){
                continue;
            }
            $activityId = $activityDetailRow['activity_id'];
            if($activityId != $staticActivityInfo['id']) {
                continue;
            }

            //新手活动时间activity_detail没配置，共享activity
            foreach (array('type', 'start_time', 'end_time', 'reward_start_time', 'reward_end_time') as $field) {
                $activityDetailRow[$field] = $staticActivityInfo[$field];
            }
            $activityDetailRow['batch_no'] = date('Ymd', $staticActivityInfo['start_time']);

            $batchNo = $this->getBatchNo($activityDetailRow);
            $playerActivityInfo = $this->getPlayerActivity($staticActivityInfo, $activityDetailRow, $batchNo);
            //不满足领奖条件
            if(empty($playerActivityInfo['state'])){
                continue;
            }

            //已领取奖励
            if($playerActivityInfo['reward_time']) {
                continue;
            }

            if(empty($playerActivityInfo['reward_state'])) {
                continue;
            }

            if(empty($activityDetailRow['reward_detail_id'])) {
                continue;
            }

            if(empty($activityDetailRow['message_id'])) {
                continue;
            }

            //达到最大领取次数
            if ($activityDetailRow['loop_max_num']) {
                if($playerActivityInfo['reward_times'] >= $activityDetailRow['loop_max_num']) {
                    continue;
                }
            }

            //获取奖励奖品
            $rewardDetailRow = Static_Data::getRewardDetailInfo($activityDetailRow['reward_detail_id']);
            if(empty($rewardDetailRow['awards'])) {
                break;
            }

            $multiple = 1;
            if ($activityDetailRow['loop']) {
                $value = $this->getValue($batchNo, $activityDetailRow);
                $min = $activityDetailRow['condition']['num'];
                if ($value) {
                    $value -= $min * $playerActivityInfo['reward_times'];
                }
                $multiple = (int)($value / $min);

                //剩余领奖次数不足
                if (!$multiple) {
                    E(Constant_Status::PARAM_ERROR);
                }

                //剩余最大领奖次数
                if ($activityDetailRow['loop_max_num']) {
                    $multiple = min($multiple, $activityDetailRow['loop_max_num'] - $playerActivityInfo['reward_times']);
                }
            }

            $staticMessage = Static_Data::getMessageById($activityDetailRow['message_id']);
            M('User_Message')->setPlayerId($this->uid)->createPlayerMessage($staticMessage, array(), $activityDetailRow['reward_detail_id'], $multiple);

            $updatePlayerActivityInfo = [
                'activity_detail_id' => $activityDetailInfo['id'],
            ];
            //更改领取状态
            if(!empty($activityDetailRow['loop'])) {
                $updatePlayerActivityInfo['state'] = 0;
            }
            $updatePlayerActivityInfo['reward_time'] = $now;

            Redis('PlayerActivity')->setPlayerActivityHIncr($this->uid, $activityDetailInfo['id'], $batchNo, 'reward_times', $multiple);
            Redis('PlayerActivity')->setPlayerActivity($this->uid, $activityDetailInfo['id'], $batchNo, $updatePlayerActivityInfo, $this->playerExpireTime);

            //触发红点
            $flag = $this->resetActivityFlag($activityId, $staticActivityInfo['type'], $staticActivityInfo['pid'], $staticActivityInfo['group'], $activityDetailInfo['id']);
            M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);
        }


        //更新玩家领取奖励
        Redis('PlayerExtra')->savePlayerExtra($this->uid, array('receive_elite_scout_time' => $now), $this->playerExpireTime);

        Redis()->commitMulti();
        return true;
    }

    /**
     * 每日重新计算红点
     * @return array
     * @throws Exception
     */
    public function queueResetAll() {
        //--1.清除玩家分组红点
        $result = [];
        $group = [];
        $new = $this->isNewFlag();

        //设置玩家红点
        $playerFlagInfo = M('User_Flag')->getPlayerFlag($this->uid, ['activity']);
        $playerFlagInfo['activity'] = [
            'group' => &$group,
            'new' => $new,
        ];

        //获取玩家活动红点列表
        $playerFlagActivityList = Redis('Flag')->getPlayerFlagActivityList($this->uid);
        if (!empty($playerFlagActivityList)){
            foreach ($playerFlagActivityList as $activityId){
                //红点设置为0
                M('User_Flag')->updatePlayerFlagActivity($this->uid, $activityId, ['num' => 0], $this->playerExpireTime);
                $result[$activityId] = 0;
            }
        }

        //--2.计算红点(有效的活动)
        $list = Static_Data::getActivityList($this->serverId, 0);
        foreach ($list as $item) {
            try {
                $activityFlagNum = $this->resetActivityFlag($item['id'], $item['type'], $item['pid'], $item['group'], 0, false);
            } catch (Exception $e) {
                continue;
            }
            //没有被设置过
            if (!isset($result[$item['id']])){
                $result[$item['id']] = 0;
            }
            $result[$item['id']] += $activityFlagNum;

            if ($item['pid']) {
                if (!isset($result[$item['pid']])) {
                    $result[$item['pid']] = 0;
                }
                $result[$item['pid']] += $result[$item['id']];
            }

            if ($item['group']) {
                if (!isset($group[$item['group']])) {
                    $group[$item['group']] = 0;
                }
                $group[$item['group']] += $activityFlagNum;
            }
        }
        foreach ($result as $aid => $flag) {
            //更新玩家活动红点
            M('User_Flag')->updatePlayerFlagActivity($this->uid, $aid, ['num' => $flag], $this->playerExpireTime);
        }

        M('User_Flag')->setPlayerFlag($playerFlagInfo);

        Redis()->commitMulti();
        return ['activity_list' => $result, 'activity' => ['group' => $group, 'new' => $new]];
    }

    /**
     * 活动红点(只更新是否有新活动)
     * @return array
     */
    public function queueUpdateFlag() {
        $flag = $this->isNewFlag();
        $playerFlagInfo = M('User_Flag')->getPlayerFlag($this->uid, ['activity']);
        $playerFlagInfo['activity']['new'] = $flag;
        M('User_Flag')->setPlayerFlag($playerFlagInfo);

        Redis()->commitMulti();
        return ['activity' => $playerFlagInfo['activity']];
    }

    /**
     * 是否上新活动
     * @return int
     */
    private function isNewFlag() {
        $serverTime = Redis('Flag')->getServerSystemFlagInfo($this->serverId,'activity');
        $playerFlagTimeInfo = Redis('Flag')->getPlayerFlagTime($this->uid, ['activity']);
        $flag = 0;
        if((int)$playerFlagTimeInfo['activity'] < (int)$serverTime){
            $flag = 1;
        }
        return $flag;
    }

    /**
     * 更新父活动
     * @param $activityPid
     * @return array
     * @throws Exception
     */
    public function queueUpdateParentFlag($activityPid) {
        $layers = 0;
        while ($layers <= self::PID_MAX_LAYER && $activityPid > 0) {
            $activitySubList = Static_Data::getActivitySubList($activityPid);
            $activityIds = array_column($activitySubList, 'id');
            $flag = $this->getActivitiesFlag($activityIds);
            //更新玩家活动红点
            M('User_Flag')->updatePlayerFlagActivity($this->uid, $activityPid, ['num' => $flag], $this->playerExpireTime);

            $staticActivityInfo = Static_Data::getActivityInfo($activityPid);
            if (!$flag) {
                if (!empty($staticActivityInfo['group'])) {
                    M('User_Flag')->triggerFlag($this->uid, 'activityGroup', ['activity_group' => $staticActivityInfo['group']]);
                }
            }
            //推送父活动
            M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityPid => $flag]]], [$this->uid]);
            $activityPid = $staticActivityInfo['pid'];
            $layers++;
        }

        Redis()->commitMulti();
        return [];
    }

    /**
     * 分组红点
     * @param $activityGroup
     * @return array
     * @throws Exception
     */
    public function queueUpdateGroupFlag($activityGroup) {
        $activityList = Static_Data::getActivityList($this->serverId, $activityGroup);
        if ($activityList) {
            $activityIds = array_column($activityList, 'id');
            $flag = $this->getActivitiesFlag($activityIds);

            $playerFlagInfo = M('User_Flag')->getPlayerFlag($this->uid, ['activity']);
            $playerFlagInfo['activity']['group'][$activityGroup] = $flag;
            M('User_Flag')->setPlayerFlag(['activity' => $playerFlagInfo['activity']]);

            //推送父活动
            M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity' => $playerFlagInfo['activity']]], [$this->uid]);

            Redis()->commitMulti();
        }
        return [];
    }

    /**
     * 重新计算红点
     * @param $activityId
     * @param $activityType
     * @param $activityPid
     * @param $activityGroup
     * @param $params
     * @return void
     * @throws Exception
     */
    public function queueResetActivityFlag($activityId, $activityType, $activityPid, $activityGroup, $params = null) {
        $this->resetActivityFlag($activityId, $activityType, $activityPid, $activityGroup, $params);

        //删除红点唯一key
        if (!empty($params['unique_key'])){
            Redis('Flag')->delFlagUnique($params['unique_key']);
        }

        Redis()->commitMulti();
    }

    /**
     * @param $activityIds
     * @return int
     */
    private function getActivitiesFlag($activityIds) {
        $playerFlagActivities = Redis('Flag')->getPlayerActivities($this->uid, $activityIds, ['num']);
        $flag = 0;
        foreach ($playerFlagActivities as $playerFlagActivity) {
            if ($playerFlagActivity['num']) {
                $flag = 1;
                break;
            }
        }
        return $flag;
    }

    /**
     * 判断单个活动是否有红点
     * @param $activityId
     * @param $activityGroup
     * @param $currentDetailId
     * @return int
     * @throws Exception
     */
    public function getActivityFlag($activityId, &$activityGroup, $currentDetailId = 0, $taggroup = 0) {
        $now = tt_time();
        $detailList = Static_Data::getActivityDetailList($activityId);
        $activityDetails = $activityDetailInfos = [];
        $activityGroup = $dayNum = 0;
        $flag = 0;
        $staticActivityInfo = Static_Data::getActivityInfo($activityId);
        if (!isset($staticActivityInfo['type'])) {
            return $flag;
        }
        //首充活动
        if($staticActivityInfo['type'] == Constant_Param::ACTIVITY_TYPE_FIRST_PAY) {
            //获取玩家领取状态
            $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('first_pay_time'));
            if(!empty($playerExtra['first_pay_time'])) {
                //不管是差几秒 都是间隔1天
                $dayDiff = date_diff(date_create(date('Ymd', $playerExtra['first_pay_time'])),date_create(date('Ymd')));
                $dayNum = $dayDiff->days + 1;
            }
        }

        $staticActivityRow = $staticActivityInfo;
        //新手7日活动(新版本)
        if(in_array($staticActivityInfo['type'], array(Constant_Param::ACTIVITY_NEW_HAND_SEVEN, Constant_Param::ACTIVITY_NEW_HAND_FOURTEEN))) {
            $this->getActivityTimeByPlayer($staticActivityRow);
        }

        foreach ($detailList as $detail) {
            if ($currentDetailId && $detail['id'] == $currentDetailId) {
                continue;
            }
            $activityDetailRow = Static_Data::getServerActivityDetailInfo($this->serverId, $detail['id']);
            if (!$activityDetailRow || !$activityDetailRow['state']) {
                continue;
            }

            //首充活动
            if($staticActivityInfo['type'] == Constant_Param::ACTIVITY_TYPE_FIRST_PAY && $activityDetailRow['sort'] > $dayNum) {
                continue;
            }

            //新手7日活动(新版本)
            if(in_array($staticActivityInfo['type'], array(Constant_Param::ACTIVITY_NEW_HAND_SEVEN, Constant_Param::ACTIVITY_NEW_HAND_FOURTEEN))) {
                $staticDay = $activityDetailRow['day'];
                //第二阶段。日期配置从8开始
                if ($staticActivityInfo["type"] == Constant_Param::ACTIVITY_NEW_HAND_FOURTEEN){
                    $staticDay -= 7;
                }

                //日期验证
                $currDateTime = strtotime(date('Ymd'));
                if (($staticActivityRow['start_time'] + (($staticDay - 1) * 86400)) > $currDateTime){
                    continue;
                }
            }

            if($taggroup && $activityDetailRow['taggroup'] != $taggroup){
                continue;
            }

            $activityGroup = $activityDetailRow['activity_group'];
            $this->getActivityTimeByPlayer($activityDetailRow);
            $batchNo = $this->getBatchNo($activityDetailRow, $now);
            $activityDetails[] = [$detail['id'], $batchNo];
            $activityDetailInfos[] = $activityDetailRow;
        }
        if ($activityDetails) {
            $playerActivityInfos = Redis('PlayerActivity')->getPlayerActivities($this->uid, $activityDetails, ['state', 'reward_time', 'reward_times']);
            foreach ($playerActivityInfos as $k => $playerActivityInfo) {
                //达到最大领取次数
                if ($activityDetailInfos[$k]['loop_max_num']) {
                    if($playerActivityInfo['reward_times'] >= $activityDetailInfos[$k]['loop_max_num']) {
                        continue;
                    }
                }

                if ($activityDetailInfos[$k]['loop']) {
                    $value = $this->getValue($activityDetails[$k][1], $activityDetailInfos[$k]);
                    $min = $activityDetailInfos[$k]['condition']['num'];
                    if ($value) {
                        $value -= $min * $playerActivityInfo['reward_times'];
                    }
                    $multiple = (int)($value / $min);

                    //剩余领奖次数不足
                    if (!$multiple) {
                        continue;
                    }
                } else {
                    if ($playerActivityInfo['reward_time'] || !$playerActivityInfo['state']) {
                        continue;
                    }
                }

                $flag = 1;
                break;
            }
        }
        return $flag;
    }

    /**
     * 重新计算单个活动红点
     * @param $activityId
     * @param $activityType
     * @param $activityPid
     * @param $activityGroup
     * @param $params
     * @param $isNotify
     * @return int
     * @throws Exception
     */
    public function resetActivityFlag($activityId, $activityType, $activityPid, $activityGroup, $params = null, $isNotify = true) {
        if (isset($this->flagFuncList[$activityType])) {
            $funcName = $this->flagFuncList[$activityType];
            $flag = call_user_func([$this, $funcName], $activityId, $params);
        } else {
            $activityGroup = 0;
            $flag = $this->getActivityFlag($activityId, $activityGroup, $params);
        }

        //该活动也可以当作父活动
        if (!$flag) {
            $activitySubList = Static_Data::getActivitySubList($activityId);
            if ($activitySubList) {
                $activityIds = array_column($activitySubList, 'id');
                $flag = $this->getActivitiesFlag($activityIds);
            }
        }

        if ($flag) {
            $layers = 0;
            //活动本身红点先保存
            $this->updateActivityFlag($activityGroup, $activityId, $activityPid, $isNotify, $flag);
            //再往上找最多3个父活动
            while ($layers <= self::PID_MAX_LAYER && $activityPid > 0) {
                $staticPActivityInfo = Static_Data::getActivityInfo($activityPid);
                if(!empty($staticPActivityInfo['pid'])){
                    $activityId = $activityPid;
                    $activityPid = $staticPActivityInfo['pid'];
                    $this->updateActivityFlag($activityGroup, $activityId, $activityPid, $isNotify, $flag);
                }
                $layers++;
            }
        } else {
            //更新玩家活动红点
            M('User_Flag')->updatePlayerFlagActivity($this->uid, $activityId, ['num' => 0], $this->playerExpireTime);
            if ($isNotify && $activityPid) {
                M('User_Flag')->triggerFlag($this->uid, 'activityParent', ['activity_pid' => $activityPid]);
            }
            if ($isNotify && $activityGroup) {
                M('User_Flag')->triggerFlag($this->uid, 'activityGroup', ['activity_group' => $activityGroup]);
            }
            //推送
            if ($isNotify) {
                M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => 0]]], [$this->uid]);
            }
        }
        return $flag;
    }

    /**
     * 设置玩家单个(包含父活动)活动红点
     * @param $activityGroup
     * @param $activityId
     * @param $activityPid
     * @param $isNotify
     * @return void
     */
    private function updateActivityFlag($activityGroup, $activityId, $activityPid, $isNotify = true, $flagNum = 1) {
        if (!$isNotify) {
            return;
        }

        //需要推送的活动id
        $notifyArr = array();

        foreach ([$activityId, $activityPid] as $aid) {
            if (!$aid) {
                continue;
            }
            //更新玩家活动红点
            M('User_Flag')->updatePlayerFlagActivity($this->uid, $aid, ['num' => $flagNum], $this->playerExpireTime);
            $notifyArr[$aid] = $flagNum;
        }
        if ($activityGroup) {
            $playerFlagInfo = M('User_Flag')->getPlayerFlag($this->uid, ['activity']);
            $playerFlagInfo['activity']['group'][$activityGroup] = 1;
            M('User_Flag')->triggerSetFlag(['activity' => $playerFlagInfo['activity']]);
        }
        //推送
        if (!empty($notifyArr)) {
            M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => $notifyArr]], [$this->uid]);
        }
        //是否为卡包计次活动
        $cardShopActivityIdList = Redis('CardShop')->getCardShopActivityIdList($this->serverId, 0);
        if (!empty($cardShopActivityIdList) && in_array($activityId, $cardShopActivityIdList)){
            //更新卡包红点
            M('User_Flag')->triggerFlag($this->uid, 'cardShop');
        }
    }

    /**
     * 领取首充奖励
     * @param $activityDetailId
     * @return array
     * @throws Exception
     */
    public function receivedFirstPayReward($activityDetailId){
        $this->addLock();
        $activityDetailInfo = Static_Data::getActivityDetailInfo($activityDetailId);
        if(empty($activityDetailInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }
        //获取玩家领取状态
        $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('first_pay_time', 'first_pay_reward_list'));
        if(empty($playerExtra['first_pay_time'])) {
            E(Constant_Status::ACTIVITY_NOT_ENOUGH);
        }

        //不管是差几秒 都是间隔1天
        $dayDiff = date_diff(date_create(date('Ymd', $playerExtra['first_pay_time'])),date_create(date('Ymd')));
        $dayNum = $dayDiff->days;
        if($activityDetailInfo['sort'] > $dayNum  + 1) {
            E(Constant_Status::PARAM_ERROR);
        }

        $activityDetailRow = Static_Data::getActivityDetailList($activityDetailInfo['activity_id']);
        if(empty($activityDetailRow)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $staticActivityInfo = Static_Data::getActivityInfo($activityDetailInfo['activity_id']);
        $this->getActivityTimeByPlayer($staticActivityInfo);

        if($staticActivityInfo['reward_end_time'] < tt_time()) {
            E(Constant_Status::ACTIVITY_HAS_END);
        }

        $receiveList = array();
        if(!empty($playerExtra['first_pay_reward_list'])) {
            $receiveList = json_decode($playerExtra['first_pay_reward_list'], true);
            if(!empty($receiveList[$activityDetailId])) {
                E(Constant_Status::REWARD_HAS_DRAW);
            }
        }
        $result = $this->activityReward($activityDetailId);
        $receiveList[$activityDetailId] = tt_time();
        Redis('PlayerExtra')->savePlayerExtra($this->uid, array('first_pay_reward_list' => json_encode($receiveList)), $this->playerExpireTime);
        return $result;
    }

    /**
     * @desc 登录领取玩家首充未领取奖励
     * @param $playerId
     */
    public function triggerLoginSendFirstPayReward($playerId){
        //获取玩家领取状态
        $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($playerId, array('first_pay_time', 'first_pay_reward_list'));
        if(empty($playerExtra['first_pay_time'])) {
            return false;
        }

        $staticActivityInfo = M('User_Activity')->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_TYPE_FIRST_PAY);
        if(empty($staticActivityInfo)) {
            return false;
        }

        $this->getActivityTimeByPlayer($staticActivityInfo);
        if($staticActivityInfo['reward_end_time'] > tt_time()) {
            return false;
        }

        $data = array(
            'player_id'  => $playerId,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'loginSendFirstPayReward', $data);

        return true;
    }

    /**
     * 登录领取玩家首充未领取奖励
     * @return array|bool
     * @throws Exception
     */
    public function queueLoginSendFirstPayReward(){
        $staticActivityInfo = M('User_Activity')->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_TYPE_FIRST_PAY);
        if(empty($staticActivityInfo)) {
            return false;
        }

        $this->getActivityTimeByPlayer($staticActivityInfo);
        $now = tt_time();

        $activityDetailRow = Static_Data::getActivityDetailList($staticActivityInfo['id']);
        $receiveList = array();
        foreach ($activityDetailRow as $detailInfo) {
            //已经领取
            if(!empty($playerExtra['first_pay_reward_list'])) {
                $receiveRewardList = json_decode($playerExtra['first_pay_reward_list'], true);
                if(!empty($receiveRewardList[$detailInfo['id']])) {
                    continue;
                }
            }
            //活动详情
            $activityDetailRow = Static_Data::getActivityDetailInfo($detailInfo['id']);
            if(empty($activityDetailRow) || empty($activityDetailRow['state'])){
                continue;
            }
            if(empty($activityDetailRow['condition']['num'])){
                continue;
            }
            if(empty($activityDetailRow['reward_detail_id'])){
                continue;
            }
            $activityDetailRow['batch_no'] = date('Ymd', $staticActivityInfo['start_time']);

            $batchNo = $this->getBatchNo($activityDetailRow);
            $playerActivityInfo = $this->getPlayerActivity($staticActivityInfo, $activityDetailRow, $batchNo);

            if(empty($playerActivityInfo['state'])){
                continue;
            }

            if($playerActivityInfo['reward_time']) {
                continue;
            }
            if(empty($playerActivityInfo['reward_state'])) {
                continue;
            }


            if(empty($activityDetailRow['reward_detail_id'])) {
                continue;
            }

            //达到最大领取次数
            if ($activityDetailRow['loop_max_num']) {
                if($playerActivityInfo['reward_times'] >= $activityDetailRow['loop_max_num']) {
                    continue;
                }
            }

            //获取奖励奖品
            $rewardDetailRow = Static_Data::getRewardDetailInfo($activityDetailRow['reward_detail_id']);
            if(empty($rewardDetailRow['awards'])) {
                continue;
            }

            $multiple = 1;
            if ($activityDetailRow['loop']) {
                $value = $this->getValue($batchNo, $activityDetailRow);
                $min = $activityDetailRow['condition']['num'];
                if ($value) {
                    $value -= $min * $playerActivityInfo['reward_times'];
                }
                $multiple = (int)($value / $min);

                //剩余领奖次数不足
                if (!$multiple) {
                    continue;
                }

                //剩余最大领奖次数
                if ($activityDetailRow['loop_max_num']) {
                    $multiple = min($multiple, $activityDetailRow['loop_max_num'] - $playerActivityInfo['reward_times']);
                }
            }


            $staticMessage = Static_Data::getMessageById($activityDetailRow['message_id']);
            if (!empty($staticMessage)) {
                M('User_Message')->createPlayerMessage($staticMessage, [], $activityDetailRow['reward_detail_id'], $multiple);
            }

            $updatePlayerActivityInfo = [
                'activity_detail_id' => $detailInfo['id'],
            ];
            //更改领取状态
            if(!empty($activityDetailRow['loop'])) {
                $updatePlayerActivityInfo['state'] = 0;
            }
            $updatePlayerActivityInfo['reward_time'] = $now;

            Redis('PlayerActivity')->setPlayerActivityHIncr($this->uid, $detailInfo['id'], $batchNo, 'reward_times', $multiple);
            Redis('PlayerActivity')->setPlayerActivity($this->uid, $detailInfo['id'], $batchNo, $updatePlayerActivityInfo, $this->playerExpireTime);
            $receiveList[$detailInfo['id']] = tt_time();
        }

        //活动红点重置
        M('User_Flag')->updatePlayerFlagActivity($this->uid, $staticActivityInfo['id'], ['num' => 0], $this->playerExpireTime);
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$staticActivityInfo['id'] => 0]]], [$this->uid]);

        if(!empty($receiveList)) {
            Redis('PlayerExtra')->savePlayerExtra($this->uid, array('first_pay_reward_list' => json_encode($receiveList)), $this->playerExpireTime);
        }

        Redis()->commitMulti();

        return true;

    }

    /**
     * 首充活动玩家重置任意金额时间记录
     * @param $playerId
     * @param $nowTime
     * @return bool
     */
    public function addFirstPayBuyTime($playerId, $nowTime) {
        $firstPayActivityRow = M('User_Activity')->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_TYPE_FIRST_PAY);
        if(!empty($firstPayActivityRow)) {
            M('User_Player')->setPlayerId($playerId);
            //获取充值时间
            $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('first_pay_time'));
            if(empty($playerExtra['first_pay_time'])) {
                //记录充值时间
                Redis('PlayerExtra')->savePlayerExtra($this->uid, array('first_pay_time' => $nowTime), $this->playerExpireTime);
            }
        }
        return true;
    }

    /**
     * @param $activityType
     * @param $activityId
     * @param $activityPid
     * @param $activityGroup
     * @param $param
     * @return void
     */
    public function triggerFlag($activityType, $activityId, $activityPid, $activityGroup, $param = []) {
        $data = array(
            'player_id'      => $this->uid,
            'activity_type'  => $activityType,
            'activity_id'    => $activityId,
            'activity_pid'   => $activityPid,
            'activity_group' => $activityGroup,
            'params'         => $param,
        );
        $md5Key = md5($this->uid.'resetActivityFlag'.json_encode($data));
        $data['params']['unique_key'] = $md5Key;
        //获取红点唯一key
        $res = Redis('Flag')->getFlagUnique($md5Key);
        //存在
        if (!empty($res)){
            $isAdd = 0;
        }else{
            $isAdd = 1;
            //设置红点唯一key
            Redis('Flag')->setFlagUnique($md5Key);
        }

        if ($isAdd){
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_FLAG, $this->uid, 'resetActivityFlag', $data);
        }
    }

    /**
     * 球探精英红点逻辑
     * @param $activityId
     * @param int $activityDetailId
     * @return int
     * @throws Exception
     */
    private function flagEliteScout($activityId, $activityDetailId = 0) {
        $flag = 0;
        $staticActivityInfo = Static_Data::getActivityInfo($activityId);
        if(empty($staticActivityInfo) || empty($staticActivityInfo['state']) || empty($staticActivityInfo['arg'])) {
            return $flag;
        }

        //获取玩家领取状态
        $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('buy_elite_scout_time', 'receive_elite_scout_time'));
        //是否购买
        if(empty($playerExtra['buy_elite_scout_time'])) {
            return $flag;
        }

        //已领取
        if(!empty($playerExtra['receive_elite_scout_time'])) {
            return $flag;
        }

        $flag = $this->getActivityFlag($activityId, $activityGroup, $activityDetailId);
        return $flag;
    }

    /**
     * 每日累计充值红点逻辑
     * @param $activityId
     * @return int
     */
    private function flagDayPaySum($activityId, $activityDetailId = 0) {
        $flag = 0;
        $activityInfo = Static_Data::getActivityInfo($activityId);
        if(empty($activityInfo) || empty($activityInfo['state'])) {
            return $flag;
        }
        $batchDays = M('User_ActivityPayGear')->getActivityBatchDays($activityInfo['start_time'], $activityInfo['end_time']);
        $payDayAmountList = Redis('ActivityPayGear')->pipeActivityPayGearList($this->uid, $activityId, $batchDays, ['amount']);
        $amountList = array_column($payDayAmountList, 'amount');
        $activityPlyGearList = Static_Data::getActivityPayGearDetailList($activityId);
        $detailIds = array_column($activityPlyGearList, 'id');
        //批量获取领取记录
        $payDayNum = [];
        $playerActivityPayGearReceiveList = Redis('ActivityPayGearReceive')->pipeActivityPayGearReceiveList($this->uid, $detailIds, ['create_time']);
        foreach ($activityPlyGearList as $idx=> $detail){
            $gearInfo = Static_Data::getActivityPayGearInfo($detail['gear_id']);
            //计算符合条件的数据个数（达成条件的）
            $num = count(array_filter($amountList, function($amount) use ($gearInfo){
                return ($amount>=$gearInfo['gear']);
            }));
            $detail['refer'] = 0;
            if($num >= $detail['day_num']){
                $payDayNum[$gearInfo['gear']] = $num;
            }
            //是否已领取
            if(!empty((int)$playerActivityPayGearReceiveList[$idx]['create_time'])){
                continue;
            }
            //达成累计天数条件
            if($num >= $detail['day_num']){
                $flag = 1;
                break;
            }
        }

        //没有红点时计算
        if(!empty($payDayNum) && empty($flag)){
            //进度奖励
            $progress = json_decode($activityInfo['arg'], true);
            $days = [];
            foreach ($progress as $po=>$rows){
                foreach ($rows as $day=>$row){
                    $days[] = [$po, $day];
                }
            }
            $payDayNum = array_values($payDayNum);//[0=>2,1=>3]//某挡位已充值天数
            //批量获取进度领取记录
            $playerActivityPayGearReceiveProgressList = Redis('ActivityPayGearReceive')->pipeActivityPayGearReceiveProgressList($this->uid, $activityId, $days, ['create_time']);
            foreach ($playerActivityPayGearReceiveProgressList as $idx =>$info){
                $po = $days[$idx][0];//第几个挡位
                $day = $days[$idx][1];//应该充值几天
                $readyPayDayNum = $payDayNum[$po-1]??0;
                if($readyPayDayNum >= $day){
                    if(empty($info['create_time'])){
                        $flag = 1;
                        break;
                    }
                }
            }
        }
        return $flag;
    }

    /**
     * @desc 活动卡包红点逻辑
     * @param $activityId
     * @param int $activityDetailId
     * @return int
     * @throws Exception
     */
    private function flagCardShop($activityId, $activityDetailId = 0) {
        $time = tt_time();
        $flag = 0;
        $staticActivityInfo = Static_Data::getActivityInfo($activityId);
        if(empty($staticActivityInfo['state']) || (!empty($staticActivityInfo['reward_end_time']) && $time > $staticActivityInfo['reward_end_time']) || (!empty($staticActivityInfo['start_time']) && $time < $staticActivityInfo['start_time'])) {
            return $flag;
        }

        $flag = M('User_CardShop')->getCardShopList(1000, 0, 0, 0, $activityId, 1);

        return $flag['free'];
    }

    /**
     * 重播战斗计数
     */
    public function replayFight() {
        //活动||活跃任务次数统计
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_REPLAY_FIGHT => 1,
        ], $this->uid, tt_time(), array(), tt_monday_date_format());
        return true;
    }

    /**
     * 获取球队激励活动红点
     * @param $activityId
     * @param $receiveCondition
     * @return int
     * @throws Exception
     */
    public function flagInspire($activityId, $receiveCondition){
        $showList = M("User_ActivityInspire")->getShowList($activityId, $receiveCondition);
        $flag = 0;
        foreach ($showList as $progressNum =>$status){
            if($status > 0){
                $flag ++;
            }
        }
        return $flag;
    }

    /**
     * 新手礼包
     * @param $activityId
     * @param $giftId
     * @return int
     * @throws Exception
     */
    public function flagGiftType($activityId, $giftId = 0) {
        $giftList = Static_Data::getActivityGiftList($activityId, 0);
        $list = array();
        $flag = 0;

        $now = tt_time();
        // 活动判断
        $staticActivityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        $this->getActivityTimeByPlayer($staticActivityInfo);

        if (empty($staticActivityInfo["state"])) {
            return $flag;
        }
        if ($now < $staticActivityInfo["start_time"]) {
            return $flag;
        }
        if ($now > $staticActivityInfo["end_time"]) {
            return $flag;
        }

        if(!empty($giftList)) {
            foreach ($giftList as $info) {
                if(empty($info["price"])) {
                    $list[$info['id']] = $info;
                }
            }
        }
        if(!empty($list)) {
            foreach ($list as $id => $info) {
                $num = $giftId == $id ? 1 : 0;
                $buyNum = Redis('ActivityGift')->getPlayerGiftBuy($this->uid, $id);
                if (!empty($info["limit_num"]) && $info["limit_num"] > $buyNum + $num) {
                    $flag = 1;
                    break;
                }
            }
        }
        return $flag;
    }

    /**
     * 连锁礼包详细信息
     * @param $activityId
     * @return array|int
     */
    public function getGiftChainInfo($activityId) {
        // 整合信息
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if (empty($activityInfo["state"])) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if (!in_array($activityInfo["type"], array(Constant_Param::ACTIVITY_TYPE_GIFT_CHAIN))) {
            E(Constant_Status::PARAM_ERROR);
        }
        $batchNo = date('Ymd', $activityInfo['start_time']);
        $result["start_time"] = (int)$activityInfo["start_time"];
        $result["end_time"] = (int)$activityInfo["end_time"];
        $result["title"] = $activityInfo["title"];
        $result["content"] = $activityInfo["content"];
        // 连锁礼包信息
        $giftList = Static_Data::getActivityGiftChainList($activityId);
        //当前购买进度
        $progress = Redis('Activity')->getGiftChainPlayerProgress($activityId, $batchNo, $this->uid);
        if(!empty($progress)) {
            $giftChainInfo = Static_Data::getActivityGiftChain($progress['gift_chain_id']);
            $nextGiftChainId = $giftChainInfo['next_id'];
        }  else {
            // 连锁礼包信息
            $nextGiftChainId = current($giftList);
        }
        $list = array();
        $now = tt_time();
        foreach ($giftList as $index => $giftChainId) {
            $staticGiftChainInfo = Static_Data::getActivityGiftChain($giftChainId);
            if(empty($staticGiftChainInfo['cost_type'])) {
                $staticGiftChainInfo['cost'] = M("User_Payment")->getInitPrice($staticGiftChainInfo['cost']);
            }
            $isBuy = 0;
            $isOpen = $nextGiftChainId == $giftChainId ? 1 : 0;
            $playerBuyInfo = Redis('Activity')->getPlayerGiftChain($activityId, $batchNo, $this->uid, $giftChainId);
            if(!empty($playerBuyInfo)) {
                $isBuy = 1;
            }
            $staticGiftChainInfo['is_buy'] = $isBuy;
            $staticGiftChainInfo['is_open'] = $isOpen;
            $extraRegular = $extraRare = array();
            if(!empty($staticGiftChainInfo['extra_regular_reward'])){
                $rewardWeights = json_decode($staticGiftChainInfo['extra_regular_weight'] , true);
                $totalWeight = array_sum($rewardWeights);
                $extraRegularReward = Static_Data::getRewardDetailInfo($staticGiftChainInfo['extra_regular_reward']);
                $extraRegular = tt_get_view_rewards($extraRegularReward['awards']);
                foreach ($extraRegular as $index => &$award) {
                    $extraRegular[$index]['is_received'] = 0;
                    if(!empty($rewardWeights[$index])) {
                        $award['rare'] = bcmul(bcdiv($rewardWeights[$index], $totalWeight, 2), 100);
                    }
                }
            }

            //额外稀有奖励
            if($staticGiftChainInfo['extra_rare_reward']){
                $weights = json_decode($staticGiftChainInfo['extra_rare_weight'] , true);
                $totalWeight = array_sum($weights);
                $rareReward = Static_Data::getRewardDetailInfo($staticGiftChainInfo['extra_rare_reward']);

                $extraRare = tt_get_view_rewards($rareReward['awards']);
                foreach ($extraRare as $index => &$award) {
                    $extraRare[$index]['is_received'] = 0;
                    if(!empty($weights[$index])) {
                        $award['rare'] = bcmul(bcdiv($weights[$index], $totalWeight, 2), 100);
                    }
                }
            }

            //已经购买
            if($isBuy){
                if(!empty($playerBuyInfo['regular_reward_index'])) {
                    $playerBuyInfo['regular_reward_index'] = json_decode($playerBuyInfo['regular_reward_index'], true);
                    foreach ($playerBuyInfo['regular_reward_index'] as $rewardIndex) {
                        if(isset($extraRegular[$rewardIndex])){
                            $extraRegular[$rewardIndex]['is_received'] = 1;
                        }
                    }
                }
                if(isset($extraRare[$playerBuyInfo['rare_reward_index']])){
                    $extraRare[$playerBuyInfo['rare_reward_index']]['is_received'] = 1;
                }
            }

            //展示奖励信息
            $staticGiftChainInfo['extra_regular_reward'] = $extraRegular;
            $staticGiftChainInfo['extra_rare_reward'] = $extraRare;
            $basicReward = Static_Data::getRewardDetailInfo($staticGiftChainInfo['reward_detail_id']);
            $staticGiftChainInfo['basic_reward'] = tt_get_view_rewards($basicReward['awards']);
            $list[] = $staticGiftChainInfo;
        }
        //state 1可购买 2未到购买时间 3已过期
        $result["state"] = 1;
        if ($now < $activityInfo["start_time"]) {
            $result["state"] = 2;
        } else if ($now >= $activityInfo["end_time"]) {
            $result["state"] = 2;
        }
        $result['list'] = $list;
        $result["next_gift_chain_id"] = $nextGiftChainId;
        return $result;
    }

    /**
     * 购买连锁礼包
     * @param $activityId
     * @param $id
     * @return array|int
     */
    public function buyGiftChain($activityId, $id){
        //添加并发锁
        $this->addLock();
        // 活动判断
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        $now = tt_time();
        if (empty($activityInfo["state"])) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        } else if ($now < $activityInfo["start_time"]) {
            E(Constant_Status::ACTIVITY_NOT_BEGIN);
        } else if ($now >= $activityInfo["end_time"]) {
            E(Constant_Status::ACTIVITY_HAS_END);
        } else if (!in_array($activityInfo["type"], array(Constant_Param::ACTIVITY_TYPE_GIFT_CHAIN))) {
            E(Constant_Status::PARAM_ERROR);
        }

        $buyInfo = Static_Data::getActivityGiftChain($id);
        if (empty($buyInfo["state"]) || $buyInfo['activity_id'] != $activityId) {
            E(Constant_Status::PARAM_ERROR);
        }

        $batchNo = date('Ymd', $activityInfo['start_time']);

        $playerBuyInfo = Redis('Activity')->getPlayerGiftChain($activityId, $batchNo, $this->uid, $id);
        //连锁礼包只能购买一次
        if (!empty($playerBuyInfo)) {
            E(Constant_Status::ACTIVITY_GIFT_CHAIN_BUY_ONLY_ONCE);
        }

        //下一级尚未解锁
        $progress = Redis('Activity')->getGiftChainPlayerProgress($activityId, $batchNo, $this->uid);
        if(!empty($progress)) {
            $giftChainInfo = Static_Data::getActivityGiftChain($progress['gift_chain_id']);
            $nextGiftChainId = $giftChainInfo['next_id'];
        } else {
            // 连锁礼包信息
            $giftList = Static_Data::getActivityGiftChainList($activityId);
            $nextGiftChainId = current($giftList);
        }
        if ($nextGiftChainId != $id) {
            E(Constant_Status::ACTIVITY_GIFT_CHAIN_LOCK);
        }

        $exchange = array();
        if(empty($buyInfo["cost_type"]) && empty($buyInfo["cost"])) {
            $result = $this->buyGiftChainFinish($id, $this->uid, $exchange);
        } else {
            if (!empty($buyInfo["cost_type"])) { // 资源购买
                tt_cost_to_exchange(array(array($buyInfo["cost_type"], 0, $buyInfo["cost"])), $exchange);
                $result = $this->buyGiftChainFinish($id, $this->uid, $exchange);
            } else {
                // 人民币购买
                $orderDesc = $activityInfo['title'];
                if(!empty($buyInfo['title'])) {
                    $orderDesc .= "_".$buyInfo['title'];
                }

                $args = array(
                    'type' => Constant_Param::NON_TYPE_ACTIVITY_CHAIN,
                    'type_id' => $id,
                    'payment_id' => $activityId,
                    'num' => $buyInfo["cost"],
                    'name' => $orderDesc,
                );
                M("User_Payment")->setArgs($args);
                list($payOk, $result) = M('User_Player')->pay($exchange);
            }
        }
        return $result;
    }

    /**
     * 连锁礼包红点
     * @param $activityId
     * @return int
     */
    public function flagActivityGiftChain($activityId, $info = array()) {
        $flag = 0;
        $now = tt_time();

        // 活动判断
        $activityInfo = $this->getActivityInfo($activityId);
        if (empty($activityInfo["state"])) {
            return $flag;
        }
        if ($now < $activityInfo["start_time"]) {
            return $flag;
        }
        if ($now > $activityInfo["reward_end_time"]) {
            return $flag;
        }

        if (!in_array($activityInfo["type"], array(Constant_Param::ACTIVITY_TYPE_GIFT_CHAIN))) {
            return $flag;
        }
        // 连锁礼包信息
        $giftList = Static_Data::getActivityGiftChainList($activityId);
        //当前购买进度
        $progress = Redis('Activity')->getGiftChainPlayerProgress($activityId, $activityInfo['batch_no'], $this->uid);
        if(!empty($progress)) {
            $giftChainInfo = Static_Data::getActivityGiftChain($progress['gift_chain_id']);
            $nextGiftChainId = $giftChainInfo['next_id'];
        }  else {
            // 连锁礼包信息
            $nextGiftChainId = current($giftList);
        }
        $currentChainId = $info['chain_id'] ?? 0;
        foreach ($giftList as $index => $giftChainId) {
            if($currentChainId == $giftChainId) {
                continue;
            }
            $staticGiftChainInfo = Static_Data::getActivityGiftChain($giftChainId);
            
            $isOpen = $nextGiftChainId == $giftChainId ? 1 : 0;
            $playerBuyInfo = Redis('Activity')->getPlayerGiftChain($activityId, $activityInfo['batch_no'], $this->uid, $giftChainId);
            if(!empty($playerBuyInfo)) {
                continue;
            }

            if(empty($isOpen)) {
                continue;
            }

            if(empty($staticGiftChainInfo['cost_type']) && empty($staticGiftChainInfo["cost"])) {
                $flag = 1;
                break;
            }

        }
        return $flag;
    }

    /**
     * 连锁礼包付款完成
     * @param $id
     * @param $playerId
     * @param array $exchange
     * @return array|int
     */
    public function buyGiftChainFinish($id, $playerId, $exchange = array()) {
        $buyInfo = Static_Data::getActivityGiftChain($id);
        if (empty($buyInfo) || empty($buyInfo["state"])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $buyInfo['activity_id']);
        $batchNo = date('Ymd', $activityInfo['start_time']);
        //加奖励
        $basicReward = Static_Data::getRewardDetailInfo($buyInfo['reward_detail_id']);
        tt_reward_to_exchange($basicReward['awards'], $exchange);

        //奖励
        $data['reward_detail_id'] = $buyInfo['reward_detail_id'];
        $data['create_time'] = tt_time();
        $extraRegular = $extraRare = array();
        //额外普通奖励
        if($buyInfo['extra_regular_reward']){
            $weights = json_decode($buyInfo['extra_regular_num_weight'] , true);
            $chosenNum = tt_random_by_weight($weights);
            //数量 >0
            if($chosenNum > 0){
                $rewardWeights = json_decode($buyInfo['extra_regular_weight'] , true);
                $regularReward = Static_Data::getRewardDetailInfo($buyInfo['extra_regular_reward']);
                $awards = $regularReward['awards'];
                $regularAwards = array();
                for($i = 1; $i<= $chosenNum ;$i++ ){
                    $chosenIndex = tt_random_by_weight($rewardWeights);
                    if($chosenIndex >= 0){
                        $regularAwards[] = $awards[$chosenIndex];
                        unset($rewardWeights[$chosenIndex]);
                        $data['regular_reward_index'][] = $chosenIndex;
                    }

                }
                if(count($regularAwards) != $chosenNum){
                    E(Constant_Status::CONFIG_ERROR);
                }
                tt_reward_to_exchange($regularAwards , $exchange);
                $extraRegular = tt_get_view_rewards($regularAwards);
            }
        }

        //额外稀有奖励
        if($buyInfo['extra_rare_reward']){
            $weights = json_decode($buyInfo['extra_rare_weight'] , true);
            $chosen = tt_random_by_weight($weights);
            if($chosen >= 0 ){
                $rareReward = Static_Data::getRewardDetailInfo($buyInfo['extra_rare_reward']);
                tt_reward_to_exchange(array($rareReward['awards'][$chosen]) , $exchange);
                $data['rare_reward_index'] = $chosen;
                $extraRare = tt_get_view_rewards(array($rareReward['awards'][$chosen]));
            }
        }

        M('Common_Tracer')->setArgs(array(4 => $id, 3 => Constant_Param::NON_TYPE_ACTIVITY_CHAIN, 2 => $batchNo, 1 => $activityInfo['id']));

        $exchangeResult = M("User_Player")->exchange($exchange);

        //添加玩家购买记录
        Redis('Activity')->setPlayerGiftChain($activityInfo['id'], $batchNo, $playerId, $id, $data, $this->playerExpireTime);
        //记录最近一次购买的礼包ID
        $lastData = array(
            'gift_chain_id' => $id,
            'create_time' => tt_time(),
        );
        Redis('Activity')->setGiftChainPlayerProgress($activityInfo['id'], $batchNo, $playerId, $lastData, $this->playerExpireTime);

        //活动红点重置
        $flag = $this->resetActivityFlag($activityInfo['id'], $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], $id);
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityInfo['id'] => $flag]]], [$this->uid]);


        $result = array(
            'exchange' => $exchangeResult,
            'extra_regular' => $extraRegular,
            'extra_rare' => $extraRare,
            'basic_reward' => tt_get_view_rewards($basicReward['awards']),
        );
        return $result;
    }

    public function getRedpointTimeLimit($activityId, $type=0){
         $giftTimeLimitTypeList = Static_Data::getActivityGiftTimeTypeList($activityId);
         $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
         $batchNo = date('Ymd', $activityInfo['start_time']);
         if (!empty($giftTimeLimitTypeList)){
            foreach ($giftTimeLimitTypeList as $row){
                $result['type_flag'][$row['type']] = $this->getGiftTimeLimitType($row['type'], $activityInfo, $batchNo);
            }
         }
         return $result;
    }

    /**
     * @desc 获得限时礼包列表
     * @param $activityId
     * @param $type
     * @return array
     * @throws Exception
     */
    public function getGiftTimeLimitList($activityId, $type) {
        // 整合信息
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if (empty($activityInfo["state"])) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if (!in_array($activityInfo["type"], array(Constant_Param::ACTIVITY_TYPE_GIFT_TIME_LIMIT))) {
            E(Constant_Status::PARAM_ERROR);
        }
        $now = tt_time();

        $batchNo = date('Ymd', $activityInfo['start_time']);
        //限时礼包列表
        $giftList = Static_Data::getActivityGiftTimeLimitList($activityId, $type);

        //获取玩家限时礼包类型信息
        $playerGiftTimeLimitTypeInfo = Redis('Activity')->getPlayerActivityGiftTimeLimitTypeInfo($this->uid, $activityInfo['id'], $batchNo, $type);

        //红点
        $result['type_flag'][$type] = 0;
        $list = array();
        foreach ($giftList as $giftRow) {
            //获取限时礼包信息
            $staticGiftTimeLimitInfo = Static_Data::getActivityGiftTimeLimitInfo($this->serverId, $giftRow['id']);
            if (empty($staticGiftTimeLimitInfo['state'])){
                continue;
            }
            //礼包时间判断
            if ($now < $staticGiftTimeLimitInfo["start_time"] || $now > $staticGiftTimeLimitInfo["end_time"]){
                continue;
            }

            $playerBuyInfo = Redis('Activity')->getPlayerActivityGiftTimeLimitInfo($this->uid, $activityId, $batchNo, $giftRow['id']);
            $staticGiftTimeLimitInfo['buy_time'] = !empty($playerBuyInfo['buy_time']) ? $playerBuyInfo['buy_time'] : 0;
            //已购买数量
            $staticGiftTimeLimitInfo['buy_num'] = !empty($playerBuyInfo['buy_num']) ? $playerBuyInfo['buy_num'] : 0;
            //免费
            if (empty($staticGiftTimeLimitInfo['price'])){
                //免费的是否购买
                if (empty($playerBuyInfo['buy_time'])) {
                    $result['type_flag'][$type] = 1;
                }
            }else if($staticGiftTimeLimitInfo['buy_type'] == 0){
                $staticGiftTimeLimitInfo["price"]  = M("User_Payment")->getInitPrice($staticGiftTimeLimitInfo['price']);
            }

            $rewardInfo = array();
            if (!empty($staticGiftTimeLimitInfo['reward_detail_id'])){
                $reward =  Static_Data::getRewardDetailInfo($staticGiftTimeLimitInfo['reward_detail_id']);
                if(isset($reward['awards']) && $reward['awards']) {
                    $rewardInfo = tt_get_view_rewards($reward['awards']);
                }
            }

            //是否为新增(未查看)
            if (empty($playerGiftTimeLimitTypeInfo['view_time']) || $playerGiftTimeLimitTypeInfo['view_time'] <= $staticGiftTimeLimitInfo["start_time"]){
                $staticGiftTimeLimitInfo['tag'] = 3;
                $result['type_flag'][$type] = 1;
            }

            $staticGiftTimeLimitInfo['reward_info'] = $rewardInfo;
            $list[] = array(
                'gift_id'          => $staticGiftTimeLimitInfo['id'],
                'type'             => $staticGiftTimeLimitInfo['type'],
                'title'            => $staticGiftTimeLimitInfo['title'],
                'start_time'       => $staticGiftTimeLimitInfo['start_time'],
                'end_time'         => $staticGiftTimeLimitInfo['end_time'],
                'reward_detail_id' => $staticGiftTimeLimitInfo['reward_detail_id'],
                'buy_type'         => $staticGiftTimeLimitInfo['buy_type'],
                'price'            => $staticGiftTimeLimitInfo['price'],
                'discount'         => $staticGiftTimeLimitInfo['discount'],
                'sort'             => $staticGiftTimeLimitInfo['sort'],
                'tag'              => $staticGiftTimeLimitInfo['tag'],
                'buy_time'         => $staticGiftTimeLimitInfo['buy_time'],
                'reward_info'      => $staticGiftTimeLimitInfo['reward_info'],
                //已购买数量
                'buy_num'          => $staticGiftTimeLimitInfo['buy_num'],
                //限购数量
                'limit_num'        => $staticGiftTimeLimitInfo['limit_num'],
                'ad_id'          => $staticGiftTimeLimitInfo['ad_id'],
            );
        }

        $result['list'] = $list;
        $result['activity_info'] = array('id' => $activityInfo['id'], 'content' => $activityInfo['content']);

        //获取限时礼包类别列表
        $giftTimeLimitTypeList = Static_Data::getActivityGiftTimeTypeList($activityId);
        if (!empty($giftTimeLimitTypeList)){
            foreach ($giftTimeLimitTypeList as $row){
                if ($type == $row['type']){
                    continue;
                }
                //获取限时礼包类型红点
                $result['type_flag'][$row['type']] = $this->getGiftTimeLimitType($row['type'], $activityInfo, $batchNo);
            }
        }

        //设置玩家限时礼包类型信息(最后查看时间)
        Redis('Activity')->setPlayerActivityGiftTimeLimitTypeInfo($this->uid, $activityInfo['id'], $batchNo, $type, array('view_time' => $now), $this->playerExpireTime);

        //触发红点
        $this->triggerFlag($activityInfo['type'], $activityInfo['id'], $activityInfo['pid'], $activityInfo['group']);
        if(!empty($activityInfo['arg'])){
            $argList = json_decode($activityInfo['arg'], true);
            if(!empty($argList['type_list'][$type])){
                //关联活动红点更新
                foreach ($argList['type_list'][$type] as $connectActivityId){
                    $connectActivity =  Static_Data::getServerActivityInfo($this->serverId, $connectActivityId);
                    if(!empty($connectActivity)){
                        $this->triggerFlag($connectActivity['type'], $connectActivity['id'], $connectActivity['pid'], $connectActivity['group']);
                    }
                }

            }
        }
        return $result;
    }


    /**
     * @desc 获取限时礼包类型红点
     * @param $type
     * @param $activityInfo
     * @param $batchNo
     * @return int
     * @throws Exception
     */
    public function getGiftTimeLimitType($type, $activityInfo, $batchNo){
        $now = tt_time();
        //获取玩家限时礼包类型信息
        $playerGiftTimeLimitTypeInfo = Redis('Activity')->getPlayerActivityGiftTimeLimitTypeInfo($this->uid, $activityInfo['id'], $batchNo, $type);

        //限时礼包
        $giftTimeLimitList = Static_Data::getActivityGiftTimeLimitList($activityInfo['id'], $type);
        if(!empty($giftTimeLimitList)){
            foreach ($giftTimeLimitList as $giftTimeLimitRow){
                $staticGiftTimeLimitInfo = Static_Data::getActivityGiftTimeLimitInfo($this->serverId, $giftTimeLimitRow['id']);
                // 礼包状态
                if (empty($staticGiftTimeLimitInfo['state'])){
                    continue;
                }
                //礼包时间判断
                if ($now < $staticGiftTimeLimitInfo["start_time"]){
                    continue;
                }
                if ($now > $staticGiftTimeLimitInfo["end_time"]){
                    continue;
                }

                //免费
                if (empty($staticGiftTimeLimitInfo['price'])){
                    //带广告的
                    if(!empty($staticGiftTimeLimitInfo['ad_id'])){
                        $playerInfo = M('User_Player')->getPlayerInfo(['channel']);
                        if($playerInfo['channel'] == 'linking'){
                            $adRow = Static_Data::getAdRow($staticGiftTimeLimitInfo['ad_id']);
                            if(!empty($adRow['state'])){
                                $unWatchNum = M('User_Ad')->unWatchNum(Model_User_Ad::AD_TYPE_GIFT_TIME_LIMIT, $adRow['sub_type'], ['activity_gift_id' => $staticGiftTimeLimitInfo['id']]);
                                if(!empty($unWatchNum)){
                                    return 1;
                                }
                            }
                        }
                    }else{
                        //免费的是否购买
                        $playerBuyInfo = Redis('Activity')->getPlayerActivityGiftTimeLimitInfo($this->uid, $activityInfo['id'], $batchNo, $staticGiftTimeLimitInfo['id']);
                        if (empty($playerBuyInfo['buy_time'])) {
                            return 1;
                        }
                    }
                }

                // 只有球员礼包和资源礼包会触发一次性红点
                if( $type == Constant_Param::ACTIVITY_TIME_LIMIT_TYPE_CARD || $type ==  Constant_Param::ACTIVITY_TIME_LIMIT_TYPE_RESOURCE ){
                    //是否为新增(未查看)
                    if (empty($playerGiftTimeLimitTypeInfo['view_time'])){
                        return 1;
                    }

                    if (empty($staticGiftTimeLimitInfo['update_time'])){
                        if ($playerGiftTimeLimitTypeInfo['view_time'] <= $staticGiftTimeLimitInfo["start_time"]){
                            return 1;
                        }
                    }else{
                        if ($playerGiftTimeLimitTypeInfo['view_time'] <= $staticGiftTimeLimitInfo["update_time"]){
                            return 1;
                        }
                    }
                }



            }
        }

        return 0;
    }

    /**
     * 获取限时礼包参数
     * @param $activityInfo
     * @param $result
     * @throws Exception
     */
    public function getGiftTimeLimitArg($activityInfo, &$result) {
        $argList = !empty($activityInfo['arg']) ? json_decode($activityInfo['arg'], true) : [];
        if (!empty($argList['gift_activity_id'])) {
            $giftActivity = Static_Data::getServerActivityInfo($this->serverId, $argList['gift_activity_id']);
            // 兼容未找到或缺字段的配置，避免 undefined index 报警
            if (empty($giftActivity) || empty($giftActivity['id']) || empty($giftActivity['start_time'])) {
                return;
            }
            $giftActivityArg = !empty($giftActivity['arg']) ? json_decode($giftActivity['arg'], true) : [];

            $result['gift_type_list'] = array_keys($giftActivityArg['type_list'] ?? []);
            $batchNo = date('Ymd', $giftActivity['start_time']);
            $result['gift_type'] = $argList['gift_type'] ?? 0;
            $result['gift_flag'] = $this->getGiftTimeLimitType($result['gift_type'], $giftActivity, $batchNo);
            $result['gift_activity_id'] = $argList['gift_activity_id'];
        }

    }

    /**
     * @desc 购买限时礼包
     * @param $giftId
     * @return array|int
     * @throws Exception
     */
    public function buyGiftTimeLimit($giftId){
        //添加并发锁
        $this->addLock();

        //获取限时礼包信息
        $staticGiftTimeLimitInfo = Static_Data::getActivityGiftTimeLimitInfo($this->serverId, $giftId);
        if (empty($staticGiftTimeLimitInfo) || empty($staticGiftTimeLimitInfo['activity_id']) || empty($staticGiftTimeLimitInfo['state'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        $now = tt_time();
        //礼包时间判断
        if ($now < $staticGiftTimeLimitInfo["start_time"]){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if ($now > $staticGiftTimeLimitInfo["end_time"]){
            E(Constant_Status::ACTIVITY_HAS_END);
        }

        // 活动判断
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $staticGiftTimeLimitInfo['activity_id']);
        if (empty($activityInfo["state"])) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if ($now < $activityInfo["start_time"]) {
            E(Constant_Status::ACTIVITY_NOT_BEGIN);
        }
        if ($now > $activityInfo["end_time"]) {
            E(Constant_Status::ACTIVITY_HAS_END);
        }

        if (!in_array($activityInfo["type"], array(Constant_Param::ACTIVITY_TYPE_GIFT_TIME_LIMIT))) {
            E(Constant_Status::PARAM_ERROR);
        }

        //需要看广告的 必须从广告出口
        if(!empty($staticGiftTimeLimitInfo["ad_type"])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $this->checkValidServerActivity($activityInfo);

        $batchNo = date('Ymd', $activityInfo['start_time']);

        $playerBuyInfo = Redis('Activity')->getPlayerActivityGiftTimeLimitInfo($this->uid, $activityInfo['id'], $batchNo, $giftId);
        if($staticGiftTimeLimitInfo['limit_num']){
            //限购数量达上限
            if (!empty($playerBuyInfo['buy_num']) && $playerBuyInfo['buy_num'] >= $staticGiftTimeLimitInfo['limit_num']) {
                E(Constant_Status::ACTIVITY_GIFT_TIME_LIMIT_BUY_LIMIT);
            }
        }else{
            //限时礼包只能购买一次
            if (!empty($playerBuyInfo['buy_time'])) {
                E(Constant_Status::ACTIVITY_GIFT_TIME_LIMIT_HAS_BUY);
            }
        }

        $exchange = array();

        //免费
        if (empty($staticGiftTimeLimitInfo["price"])){
            $result = $this->buyGiftTimeLimitFinish($giftId, $this->uid, $exchange);
            //触发红点
            $this->triggerFlag($activityInfo['type'], $activityInfo['id'], $activityInfo['pid'], $activityInfo['group']);
        }else{
            if (!empty($staticGiftTimeLimitInfo["buy_type"])) { // 资源购买
                tt_cost_to_exchange(array(array($staticGiftTimeLimitInfo["buy_type"], 0, $staticGiftTimeLimitInfo["price"])), $exchange);
                $result = $this->buyGiftTimeLimitFinish($giftId, $this->uid, $exchange);
            }
            else {
                // 人民币购买
                $orderDesc = $activityInfo['title'];
                if(!empty($staticGiftTimeLimitInfo['title'])) {
                    $orderDesc .= "_".$staticGiftTimeLimitInfo['title'];
                }

                $args = array(
                    'type'       => Constant_Param::NON_TYPE_ACTIVITY_GIFT_TIME_LIMIT,
                    'type_id'    => $giftId,
                    'payment_id' => $activityInfo['id'],
                    'num'        => $staticGiftTimeLimitInfo["price"],
                    'name'       => $orderDesc,
                );
                M("User_Payment")->setArgs($args);
                list($payOk, $result) = M('User_Player')->pay($exchange);
            }
        }
        return $result;
    }

    /**
     * @desc 限时礼包购买成功处理
     * @param $giftId
     * @param $playerId
     * @param array $exchange
     * @return array
     * @throws Exception
     */
    public function buyGiftTimeLimitFinish($giftId, $playerId, $exchange = array()) {
        $staticGiftTimeLimitInfo = Static_Data::getActivityGiftTimeLimitInfo($this->serverId, $giftId);
        if (empty($staticGiftTimeLimitInfo) || empty($staticGiftTimeLimitInfo['activity_id']) || empty($staticGiftTimeLimitInfo['state'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $staticGiftTimeLimitInfo['activity_id']);
        $batchNo = date('Ymd', $activityInfo['start_time']);

        //是否购买过
        $playerBuyInfo = Redis('Activity')->getPlayerActivityGiftTimeLimitInfo($playerId, $activityInfo['id'], $batchNo, $giftId);
        if($staticGiftTimeLimitInfo['limit_num']){
            //限购数量达上限
            if (!empty($playerBuyInfo['buy_num']) && $playerBuyInfo['buy_num'] >= $staticGiftTimeLimitInfo['limit_num']) {
                E(Constant_Status::ACTIVITY_GIFT_TIME_LIMIT_BUY_LIMIT);
            }
        }else{
            //限时礼包只能购买一次
            if (!empty($playerBuyInfo['buy_time'])) {
                E(Constant_Status::ACTIVITY_GIFT_TIME_LIMIT_HAS_BUY);
            }
        }

        //加奖励
        $basicReward = Static_Data::getRewardDetailInfo($staticGiftTimeLimitInfo['reward_detail_id']);
        tt_reward_to_exchange($basicReward['awards'], $exchange);

        M('Common_Tracer')->setArgs(array(4 => $giftId, 3 => Constant_Param::NON_TYPE_ACTIVITY_GIFT_TIME_LIMIT, 2 => $batchNo, 1 => $activityInfo['id']));

        $exchangeResult = M("User_Player")->exchange($exchange);

        //添加玩家购买记录
        Redis('Activity')->setPlayerActivityGiftTimeLimitInfo($playerId, $activityInfo['id'], $batchNo, $giftId, array('buy_time' => tt_time()), $this->playerExpireTime);
        //购买数量++
        Redis('Activity')->hincrPlayerActivityGiftTimeLimitNum($playerId, $activityInfo['id'], $batchNo, $giftId);

        if(!empty($activityInfo['arg'])){
            $argList = json_decode($activityInfo['arg'], true);
            //关联活动红点更新
            if(!empty($argList['type_list'][$staticGiftTimeLimitInfo['type']])){
                foreach ($argList['type_list'][$staticGiftTimeLimitInfo['type']] as $connectActivityId){
                    $connectActivity =  Static_Data::getServerActivityInfo($this->serverId, $connectActivityId);
                    if(!empty($connectActivity)){
                        //关联红点计算
                        $this->triggerFlag($connectActivity['type'], $connectActivity['id'], $connectActivity['pid'], $connectActivity['group']);
                    }
                }
            }
        }
        //购买限时礼包:TraceLog
        M('Common_Tracer')->trace(Model_Common_Tracer::BUY_ACTIVITY_GIFT_TIME_LIMIT, $this->uid, 1, $giftId, array($staticGiftTimeLimitInfo['buy_type'], $staticGiftTimeLimitInfo['price'], $staticGiftTimeLimitInfo['activity_id'], $staticGiftTimeLimitInfo['type'],$staticGiftTimeLimitInfo['reward_detail_id']));

        $result = array(
            'exchange'    => $exchangeResult,
            'reward_info' => tt_get_view_rewards($basicReward['awards']),
        );

        return $result;
    }

    public function adBuyGiftTimeLimitFinish($giftId, $playerId, &$exchange = array()) {
        $staticGiftTimeLimitInfo = Static_Data::getActivityGiftTimeLimitInfo($this->serverId, $giftId);
        if (empty($staticGiftTimeLimitInfo) || empty($staticGiftTimeLimitInfo['activity_id']) || empty($staticGiftTimeLimitInfo['state'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $staticGiftTimeLimitInfo['activity_id']);
        $batchNo = date('Ymd', $activityInfo['start_time']);

        //是否购买过
        $playerBuyInfo = Redis('Activity')->getPlayerActivityGiftTimeLimitInfo($playerId, $activityInfo['id'], $batchNo, $giftId);
        if($staticGiftTimeLimitInfo['limit_num']){
            //限购数量达上限
            if (!empty($playerBuyInfo['buy_num']) && $playerBuyInfo['buy_num'] >= $staticGiftTimeLimitInfo['limit_num']) {
                E(Constant_Status::ACTIVITY_GIFT_TIME_LIMIT_BUY_LIMIT);
            }
        }else{
            //限时礼包只能购买一次
            if (!empty($playerBuyInfo['buy_time'])) {
                E(Constant_Status::ACTIVITY_GIFT_TIME_LIMIT_HAS_BUY);
            }
        }

        //加奖励
        $basicReward = Static_Data::getRewardDetailInfo($staticGiftTimeLimitInfo['reward_detail_id']);
        tt_reward_to_exchange($basicReward['awards'], $exchange);

        M('Common_Tracer')->setArgs(array(4 => $giftId, 3 => Constant_Param::NON_TYPE_ACTIVITY_GIFT_TIME_LIMIT, 2 => $batchNo, 1 => $activityInfo['id']));

        //添加玩家购买记录
        Redis('Activity')->setPlayerActivityGiftTimeLimitInfo($playerId, $activityInfo['id'], $batchNo, $giftId, array('buy_time' => tt_time()), $this->playerExpireTime);
        //购买数量++
        Redis('Activity')->hincrPlayerActivityGiftTimeLimitNum($playerId, $activityInfo['id'], $batchNo, $giftId);

        if(!empty($activityInfo['arg'])){
            $argList = json_decode($activityInfo['arg'], true);
            //关联活动红点更新
            if(!empty($argList['type_list'][$staticGiftTimeLimitInfo['type']])){
                foreach ($argList['type_list'][$staticGiftTimeLimitInfo['type']] as $connectActivityId){
                    $connectActivity =  Static_Data::getServerActivityInfo($this->serverId, $connectActivityId);
                    if(!empty($connectActivity)){
                        //关联红点计算
                        $this->triggerFlag($connectActivity['type'], $connectActivity['id'], $connectActivity['pid'], $connectActivity['group']);
                    }
                }
            }
        }
        //购买限时礼包:TraceLog
        M('Common_Tracer')->trace(Model_Common_Tracer::BUY_ACTIVITY_GIFT_TIME_LIMIT, $this->uid, 1, $giftId, array($staticGiftTimeLimitInfo['buy_type'], $staticGiftTimeLimitInfo['price'], $staticGiftTimeLimitInfo['activity_id'], $staticGiftTimeLimitInfo['type'],$staticGiftTimeLimitInfo['reward_detail_id']));
    }

    /**
     * @dec 限时礼包
     * @param $activityId
     * @param $extraId
     * @return int
     * @throws Exception
     */
    public function flagGiftTimeLimit($activityId, $extraId = 0) {
        $flag = 0;
        $now = tt_time();

        // 活动判断
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if (empty($activityInfo["state"])) {
            return $flag;
        }
        if ($now < $activityInfo["start_time"]) {
            return $flag;
        }
        if ($now > $activityInfo["end_time"]) {
            return $flag;
        }

        if (!in_array($activityInfo["type"], array(Constant_Param::ACTIVITY_TYPE_GIFT_TIME_LIMIT))) {
            return $flag;
        }


        $batchNo = date('Ymd', $activityInfo['start_time']);

        //获取限时礼包类别列表
        $giftTimeLimitTypeList = Static_Data::getActivityGiftTimeTypeList($activityId);
        if (!empty($giftTimeLimitTypeList)){
            foreach ($giftTimeLimitTypeList as $row){
                //获取限时礼包类型红点
                $flag = $this->getGiftTimeLimitType($row['type'], $activityInfo, $batchNo);
                if (!empty($flag)) {
                    return $flag;
                }
            }
        }

        return $flag;
    }

    /**
     * 获取九宫格活动红点
     * @param $activityId
     * @param $receiveCondition
     * @return int
     * @throws Exception
     */
    public function flagJiugongge($activityId, $newPlayerNum){
        $nowTime = tt_time();
        $activityInfo = Static_Data::getActivityInfo($activityId);
        $flag = 0;
        //奖励全部领完
        if($newPlayerNum == 999999){
            return $flag;
        }
        if(!empty($activityInfo['state'])){
            if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time']){
                return $flag;
            }
            $activityId = $activityInfo['id'];
            $extraConf = json_decode($activityInfo['arg'], true);
            if(empty($extraConf['score_list'])){
                return $flag;
            }
            if(!empty($extraConf['is_reset'])){
                $batchNo = date('Ymd');
            } else{
                $batchNo = date('Ymd', $activityInfo["start_time"]) . '0';
            }
            if(empty($newPlayerNum)){
                $allHaveRewardList = Redis('ActivityJiugongge')->getPlayerJiugonggeReward($this->uid, $activityId, $batchNo);
                if(empty($allHaveRewardList)){
                    return $flag;
                }
                $newPlayerNum = count($allHaveRewardList);
            }
            if(empty($newPlayerNum)){
                return $flag;
            }
            $scoreRewardList = Redis('ActivityJiugongge')->getPlayerJiugonggeReward($this->uid, $activityId, $batchNo,'score_reward');
            foreach ($extraConf['score_list'] as $scoreNum=>$rewardId){
                if($newPlayerNum >= $scoreNum && empty($scoreRewardList[$scoreNum])){
                    $flag = $scoreNum;
                    break ;
                }
            }
        }
        return $flag;
    }

    /**
     * 强手棋活动红点
     * @param $activityId
     * @param array $info
     * @return int
     * @throws Exception
     */
    public function flagMonopoly($activityId, $info = array()) {
        $nowTime = tt_time();
        $staticActivityInfo = Static_Data::getActivityInfo($activityId);
        $flag = 0;
        if(empty($staticActivityInfo)) {
            return $flag;
        }
        if ($nowTime < $staticActivityInfo['start_time'] || $nowTime > $staticActivityInfo['reward_end_time']) {
            return $flag;
        }

        //类型(1=跳动（正数向前，负数向后）|2奖励|3总奖池|4特殊事件)
        $batchNo = date('Ymd', $staticActivityInfo['start_time']);

        $pointsId = $info['points_id'] ?? 0;
        $allMoveNum = $info['move_num'] ?? 0;
        $allFloorNum = $info['floor_num'] ?? 0;
        //玩家重置次数
        $playerMonopolyInfo = Redis('ActivityMonopoly')->getPlayerMonopoly($staticActivityInfo['id'], $batchNo, $this->uid, array('all_floor_num', 'move_num'));
        if(empty($allFloorNum)) {
            $allFloorNum = (int)$playerMonopolyInfo['all_floor_num'];
        }

        if(empty($allMoveNum)) {
            //总次数
            $allMoveNum = (int)$playerMonopolyInfo['move_num'] ?? 0;
        }
        $pointsRewardList = Static_Data::getPointsRewardList(Constant_Param::ACTIVITY_MONOPOLY_POINTS_TYPE, $activityId);

        foreach ($pointsRewardList as $pointsRewardId) {
            if($pointsRewardId == $pointsId) {
                continue;
            }
            $scoreRewardInfo = Static_Data::getPointsRewardInfo($pointsRewardId);
            //比对的数量类型
            if(empty($scoreRewardInfo['num_type'])) {
                continue;
            }
            //获取领奖记录
            $hasReceived = Redis('ActivityMonopoly')->getPlayerReceivedMonopolyReward($staticActivityInfo['id'], $batchNo, $this->uid, $pointsRewardId);
            //num_type 1次数 2圈数
            $hasScore = $scoreRewardInfo['num_type'] == 1 ? $allMoveNum : $allFloorNum;
            if($hasScore >= $scoreRewardInfo['num'] && empty($hasReceived)) {
                $flag ++;
                break;
            }
        }
        return $flag;
    }

    /**
     * 巨星时刻红点
     * @param $activityId
     * @param $activityDetailId
     * @return int
     */
    public function flagMoment($activityId, $activityDetailId = 0) {
        $activity = $this->getActivityInfo($activityId);
        return M('User_ActivityMoment')->rewardStatus($activity);
    }

    /**
     * 获取活动信息
     * @param $activityId
     * @return mixed
     */
    protected function getActivityInfo($activityId) {
        $activity = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if($activity && !empty($activity['start_time'])) {
            $activity['batch_no'] = date('Ymd', $activity['start_time']);
        }
        return $activity;
    }

    /**
     * @param $activity
     * @param $activityType
     * @param string $checkEndField
     * @return int|bool
     */
    protected function checkActivity($activity, $activityType, $checkEndField = 'end_time') {
        if(empty($activity)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $now = tt_time();
        $isSeer = M('User_Player')->isSeer();
        if(empty($isSeer)) {
            M('Common_ErrorResult')->setParams(array('activity_type' => $activityType, 'activity_id' => $activity['id']));
            if (empty($activity['state']) || $now >= $activity['reward_end_time']) {
                E(Constant_Status::ACTIVITY_NOT_EXIST);
            } else if ($now < $activity['start_time']) {
                E(Constant_Status::ACTIVITY_NOT_BEGIN);
            } else if ($now >= $activity[$checkEndField]) {
                E(Constant_Status::ACTIVITY_HAS_END);
            } else if ($activity['type'] != $activityType) {
                E(Constant_Status::PARAM_ERROR);
            }
        }

        $this->checkValidServerActivity($activity);

        return true;
    }

    /**
     * 排行榜奖励公共接口
     * @param $type
     * @param $subtype
     * @return array[]
     * @throws Exception
     */
    public function rankRewardList($type, $subtype, $activityId = 0) {
        $list = [];
        $staticRankRewardList = Static_Data::getRankRewardList($type, $subtype);
        if($type ==Constant_Param::RANK_REWARD_TYPE_ACTIVITY_CHRISTMAS && $activityId){
            $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
            if($activityInfo['type'] == Constant_Param::ACTIVITY_CHRISTMAS && !empty($activityInfo['is_new_template'])) {
                $staticRankRewardList = Static_Data::getRankRewardListByExtra($type, $subtype, $activityId);
                if(empty($staticRankRewardList)){
                    E(Constant_Status::CONFIG_ERROR);
                }
            }
        }
        foreach ($staticRankRewardList as $rankReward) {
            $rewards = [];
            $rewardDetail = Static_Data::getRewardDetailInfo($rankReward['reward_detail_id']);
            if(!empty($rewardDetail['awards'])) {
                $rewards = tt_get_view_rewards($rewardDetail['awards']);
            }
            $rankReward['reward_list'] = $rewards;
            $list[] = $rankReward;
        }
        return [
            'list' => $list,
        ];
    }

    /**
     * @desc 排行奖励列表（基础奖励+排行奖励）
     * @param $rankRewardType
     * @param $rankRewardSubType
     * @param $rankKey
     * @param int $minRankScore 最低上榜积分
     * @param array $timeLimits 上榜名次最小次数限制
     * @param bool $isReturnReward 是否返回奖励
     * @return array
     * @throws Exception
     */
    public function getRankList($rankRewardType, $rankRewardSubType, $rankKey, $minRankScore, $timeLimits = [], $isReturnReward=true) {
        $scoreLimits = [];
        foreach ($timeLimits as $limit) {
            for($i = $limit['min_rank']; $i <= $limit['max_rank']; $i++) {
                $scoreLimits[$i] = $limit['num'];
            }
        }
        $staticRankRewardList = Static_Data::getRankRewardList($rankRewardType, $rankRewardSubType);
        $baseRewardDetail = $rankRewardList = [];
        $isBaseReward = false;
        $maxRank = 0;
        if(!empty($staticRankRewardList)) {
            foreach ($staticRankRewardList as $rankReward) {
                $rewardDetail = Static_Data::getRewardDetailInfo($rankReward['reward_detail_id']);
                if($rankReward['min_rank'] == 0) {
                    $baseRewardDetail = $rewardDetail;
                    $isBaseReward = true;
                } else {
                    if($rankReward['max_rank'] > $maxRank) {
                        $maxRank = $rankReward['max_rank'];
                    }
                    for($i = $rankReward['min_rank']; $i <= $rankReward['max_rank']; $i++) {
                        $rankRewardList[$i] = ['id' => $rankReward['reward_detail_id'], 'rewards' => $rewardDetail];
                        if(empty($scoreLimits[$i]) && !empty($rankReward['limit_num'])) {
                            $scoreLimits[$i] = $rankReward['limit_num'];
                        }
                    }
                }
            }
        } else {
            //如果没有配置奖励,则展示前100
            $maxRank = 100;
            $rankReward = array('id' => 0, 'rewards' => []);
            for($i = 1; $i <= $maxRank; $i++) {
                $rankRewardList[$i] = $rankReward;
                $scoreLimits[$i] = $minRankScore;
            }
        }
        $rankList = Redis('Activity')->zRevRange($rankKey, 0, count($rankRewardList) - 1);
        $myScore = (int)($rankList[$this->uid] ?? 0);
        $list = $rankPlayerList = $playerRankList = [];
        foreach ($rankRewardList as $rank => $rankReward) {
            $intScore = $scoreLimits[$rank] ?? $minRankScore;
            $minScore = $scoreLimits[$rank] ?? 0;
            $currentScore = $rankList ? (int)current($rankList) : 0;
            if($currentScore >= $minScore) {
                $intScore = $currentScore;
                foreach ($rankList as $playerId => $score) {
                    $playerRankList[$playerId] = $rank;
                    $rankPlayerList[$rank] = $playerId;
                    unset($rankList[$playerId]);
                    break;
                }
            }

            $list[] = [
                'score' => $intScore,
                'rank' => $rank,
                'reward_detail_id' => $rankReward['id'],
                'reward_detail' => !empty($isReturnReward) ? $rankReward['rewards'] : [],
            ];
        }

        $playerInfo = [];
        if (!isset($playerRankList[$this->uid])) {
            $playerRankList[$this->uid] = 0;
            $rankPlayerList[0] = $this->uid;
        }

        $playerIds = array_keys($playerRankList);
        $playerKeys = array_flip($playerIds);
        $playerInfos = M('User_Season')->showPlayerInfoList($playerIds);
        foreach ($list as &$item) {
            $itemPlayerInfo = [];
            if (isset($rankPlayerList[$item['rank']])) {
                $k = $playerKeys[$rankPlayerList[$item['rank']]];
                $itemPlayerInfo = $playerInfos[$k];
                if ($playerIds[$k] == $this->uid) {
                    $playerInfo = $itemPlayerInfo;
                }
            }
            $item['player_info'] = $itemPlayerInfo;
        }
        if (!$playerInfo) {
            $playerInfo = end($playerInfos);
        }

        //获取当前玩家的排名
        $playerRank = $playerRankList[$this->uid];
        $myRank = [
            'player_info' => $playerInfo,
            'rank' => $playerRank,
            'score' => $myScore ?: (int)Redis('Activity')->zScore($rankKey, $this->uid),
        ];

        return [
            'base_reward_detail' => !empty($isReturnReward) ? $baseRewardDetail : [],
            'rank_list' => $list,
            'my_rank' => $myRank,
            'min_score' => $minRankScore,
            'base_rank' => $isBaseReward && $maxRank ? $maxRank : 0,
        ];
    }

    /**
     * 活动Boss红点
     * @param $activityId
     * @return mixed
     * @throws Exception
     */
    public function flagActivityBoss($activityId, $activityDetailId) {
        $activityGroup = 0;
        $activityFlag = $this->getActivityFlag($activityId, $activityGroup, $activityDetailId);
        if($activityFlag){
            $activityFlag = 1;
        }
        $achieveFlag = M('User_Boss')->getActivityBossFlag($activityId);
        if($achieveFlag){
            $achieveFlag = 2;
        }
        $unWatchNum = M('User_Ad')->unWatchNum(Model_User_Ad::AD_TYPE_ACTIVITY_BOSS, 0 , ['activity_id' => $activityId]);
        return $activityFlag + $achieveFlag + $unWatchNum;
    }

    /**
     * 球队保卫战红点
     * @param $activityId
     * @param array $info
     * @return int
     */
    public function flagActivityTeamDefense($activityId, $info = array()) {
        //活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        $flag = 0;
        if(empty($activityInfo)) {
            return $flag;
        }

        //获取体力红点
        $flag = M('User_ActivityTeamDefense')->getTeamDefenseChallengeTimesRed($activityInfo, $info);
        if(!empty($flag)) {
            return $flag;
        }

        //获取挂机红点
        $flag = M('User_ActivityTeamDefense')->getPlayerTeamDefenseHookRed($activityInfo, $info);
        if(!empty($flag)) {
            return $flag;
        }

        //获取保卫战可领奖红点
        $flag = M('User_ActivityTeamDefense')->getTeamDefensePointsRewardRed($activityInfo, $info);
        if(!empty($flag)) {
            return $flag;
        }

        //获取卡牌可升级红点
        $flag = M('User_ActivityTeamDefense')->getTeamDefenseCardsUpgradeRed($activityInfo, $info);
        if(!empty($flag)) {
            return $flag;
        }

        //获取宝箱可开红点
        $flag = M('User_ActivityTeamDefense')->getTeamDefenseItemRed($activityInfo, $info);
        if(!empty($flag)) {
            return $flag;
        }

        return $flag;
    }

    /**
     * 活动月卡红点
     * @param $activityId
     * @return mixed
     * @throws Exception
     */
    public function flagActivityMonthCard($activityId, $activityDetailId) {
        return M("User_MonthCard")->queueUpdateFlag($activityId);
    }

    /**
     * 圣诞大战贡献值奖励红点
     * @param $activityId
     * @param array $info
     * @return int
     */
    public function flagActivityChristmas($activityId, $info = array()) {
        //活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        $flag = 0;
        if(empty($activityInfo)) {
            return $flag;
        }
        list($flag) = M('User_ActivityChristmas')->activityChristmasPointsRed($activityInfo, $info);

        return $flag;
    }

    /**
     * 全明星活动红点
     * @param $activityId
     * @return int
     */
    public function flagActivityAllStar($activityId) {
        //活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        $flag = 0;
        if(empty($activityInfo)) {
            return $flag;
        }
        $flag = M('User_ActivityAllStar')->flag($activityInfo);
        return $flag;
    }

    /**
     * @desc 活动闯关
     * @param $activityId
     * @param array $info
     * @return int
     */
    public function flagActivityStage($activityId, $info = array()) {
        $flag = 0;
        $now = tt_time();

        // 活动判断
        $activityInfo = $this->getActivityInfo($activityId);
        if (empty($activityInfo["state"])) {
            return $flag;
        }
        if ($now < $activityInfo["start_time"]) {
            return $flag;
        }
        if ($now > $activityInfo["end_time"]) {
            return $flag;
        }

        if (!in_array($activityInfo["type"], array(Constant_Param::ACTIVITY_STAGE))) {
            return $flag;
        }

        $flag = M('User_ActivityStage')->getFreeNumRed($activityInfo);
        if(empty($flag)) {
            $flag = M('User_ActivityStage')->getTaskRed($activityId);
        }

        if(empty($flag) && empty($info['is_level_flag'])) {
            $flag = M('User_ActivityStage')->getActivityStageLevelRewardRed($activityInfo, $info);
        }

        return $flag;
    }

    /**
     * 收集活动红点
     * @param $activityId
     * @return int
     */
    public function flagActivityGather($activityId, $info = array()) {
        //活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        $now = tt_time();
        $flag = 0;
        if (empty($activityInfo["state"])) {
            return $flag;
        }
        if ($now < $activityInfo["start_time"]) {
            return $flag;
        }
        if ($now > $activityInfo["end_time"]) {
            return $flag;
        }
        return M('User_ActivityGather')->getGatherRed($activityInfo, $info);
    }

    /**
     * @desc 活动商城
     * @param $activityId
     * @param array $info
     * @return int
     */
    public function flagActivityShop($activityId, $info = array()) {
        $flag = 0;
        $now = tt_time();

        // 活动判断
        $activityInfo = $this->getActivityInfo($activityId);
        if (empty($activityInfo["state"])) {
            return $flag;
        }
        if ($now < $activityInfo["start_time"]) {
            return $flag;
        }
        if ($now > $activityInfo["end_time"]) {
            return $flag;
        }

        if (!in_array($activityInfo["type"], array(Constant_Param::ACTIVITY_TYPE_SHOP))) {
            return $flag;
        }

        //礼包查看红点(用主活动ID)
        $playerFlagActivityInfo = Redis('Flag')->getPlayerActivity($this->uid, $activityId, ['view_time']);
        if(empty($playerFlagActivityInfo['view_time'])){
            return 1;
        }

        return $flag;
    }

    /**
     * @desc 新手7日+14日子活动列表
     * @param $pid
     * @return array
     * @throws Exception
     */
    public function getNewHandSubList($pid) {
        $staticActivityInfo = Static_Data::getActivityInfo($pid);
        if (!$staticActivityInfo) {
            E(Constant_Status::ACTIVITY_HAS_END);
        }

        //当前阶段活动
        $stageStaticActivityInfo = array();

        //当前阶段 1:7天 2:14天
        $stage = 0;

        $list = Static_Data::getActivitySubList($pid);
        //找出当前有效期内活动
        foreach ($list as $row){
            $staticActivityInfo = Static_Data::getActivityInfo($row['id']);
            $this->getActivityTimeByPlayer($staticActivityInfo);
            if (!empty($staticActivityInfo['start_time']) && in_array($staticActivityInfo['type'], array(Constant_Param::ACTIVITY_NEW_HAND_SEVEN, Constant_Param::ACTIVITY_NEW_HAND_FOURTEEN))){
                $stageStaticActivityInfo = $staticActivityInfo;
                break;
            }
        }

        if (!$stageStaticActivityInfo) {
            E(Constant_Status::ACTIVITY_HAS_END);
        }

        $activityList = array();

        //新手第一阶段
        if ($stageStaticActivityInfo['type'] == Constant_Param::ACTIVITY_NEW_HAND_SEVEN){
            foreach ($list as $row){
                if ($row['type'] != Constant_Param::ACTIVITY_NEW_HAND_FOURTEEN){
                    $activityList[] = $row;
                }
            }
            $stage = 1;
        }

        //新手第二阶段
        if ($stageStaticActivityInfo['type'] == Constant_Param::ACTIVITY_NEW_HAND_FOURTEEN){
            foreach ($list as $row){
                if (in_array($row['type'], array(Constant_Param::ACTIVITY_NEW_HAND_FOURTEEN, Constant_Param::ACTIVITY_TYPE_NEW_SHOP, Constant_Param::ACTIVITY_TYPE_CARD_SHOP))){
                    $activityList[] = $row;
                }
            }
            $stage = 2;
        }

        $activityIds = array_column($list, 'id');
        $flagList = M('User_Flag')->getActivityListFlag($activityIds);


        $taskList = array();
        //获取玩家新手活跃度信息
        $playerNewHandInfo = Redis('ActivityNewHand')->getPlayerActivityNewHandInfo($this->uid, $stageStaticActivityInfo['id']);
        $playerNewHandInfo['active_num'] = !empty($playerNewHandInfo['active_num']) ? $playerNewHandInfo['active_num'] : 0;

        //任务奖励
        $staticTaskList = Static_Data::getActivityNewHandTaskList($stageStaticActivityInfo['id']);
        if (!empty($staticTaskList)){
            foreach ($staticTaskList as $key => $staticTaskRow){

                //获取玩家任务信息
                $playerTaskInfo = Redis('ActivityNewHand')->getPlayerActivityNewHandTaskInfo($this->uid, $staticTaskRow['id']);

                //获取活动关卡任务信息
                $staticTaskInfo = Static_Data::getActivityNewHandTaskInfo($staticTaskRow['id']);

                $taskList[] = $this->_formatNewHandTaskInfo($staticTaskInfo, $playerNewHandInfo, $playerTaskInfo);
            }
        }

        //日期
        $dayDiff = date_diff(date_create(date('Ymd', $stageStaticActivityInfo['start_time'])),date_create(date('Ymd')));
        $dayNum = $dayDiff->days + 1;
        if ($stage == 2){
            $dayNum += 7;
        }

        $playerNewHandInfo['day_num'] = $dayNum;

        //签到奖励
        $daySignList = array();
        $staticDaySignList = Static_Data::getActivityNewHandDaySignList($stageStaticActivityInfo['id']);
        if (!empty($staticDaySignList)){
            foreach ($staticDaySignList as $key => $staticDaySignRow){

                //获取玩家签到奖励信息
                $playerDaySignInfo = Redis('ActivityNewHand')->getPlayerActivityNewHandDaySignInfo($this->uid, $staticDaySignRow['id']);

                //获取签到奖励信息
                $staticDaySignInfo = Static_Data::getActivityNewHandDaySignInfo($staticDaySignRow['id']);

                $daySignList[] = $this->_formatNewHandDaySignInfo($staticDaySignInfo, $playerNewHandInfo, $playerDaySignInfo);
            }
        }

        //礼包查看红点(用主活动ID)
        $playerFlagActivityInfo = Redis('Flag')->getPlayerActivity($this->uid, $stageStaticActivityInfo['id'], ['view_time']);

        return [
            'start_time'      => $stageStaticActivityInfo['start_time'],
            'reward_end_time' => $stageStaticActivityInfo['reward_end_time'],
            'list'            => $activityList,
            'flag_list'       => $flagList,
            'task'            => array('active_num' => $playerNewHandInfo['active_num'], 'list' => $taskList),
            'day_num'         => $dayNum,
            'day_sign_list'   => $daySignList,
            'stage'           => $stage,
            'one_activity_id' => $stageStaticActivityInfo['id'],
            'gift_red'        => empty($playerFlagActivityInfo['view_time']) ? 1 : 0,
        ];
    }

    /**
     * @desc 格式化任务信息
     * @param $staticTaskInfo            array 静态任务数据
     * @param $playerNewHandInfo         array 玩家活动新手任务信息
     * @param $playerTaskInfo            array 玩家任务领奖信息
     * @return array
     * @throws Exception
     */
    private function _formatNewHandTaskInfo($staticTaskInfo, $playerNewHandInfo, $playerTaskInfo){
        $rewardList = array();
        if (!empty($staticTaskInfo['reward_detail_id'])){
            //获取奖励奖品
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticTaskInfo['reward_detail_id']);
            if (!empty($rewardDetailInfo)){
                $rewardList = tt_get_view_rewards($rewardDetailInfo['awards']);
            }
        }

        //reward_status 0:不可领取 1:可领取 2:已领取
        $rewardStatus = 0;
        if ($playerNewHandInfo['active_num'] >= $staticTaskInfo['num']){
            $rewardStatus = 1;
            if (!empty($playerTaskInfo['gain_reward_time'])){
                $rewardStatus = 2;
            }
        }

        return array(
            'task_id'       => $staticTaskInfo['id'],
            'num'           => $staticTaskInfo['num'],
            'reward_status' => $rewardStatus,
            'reward_list'   => $rewardList,
        );
    }

    /**
     * @desc 格式化任务信息
     * @param $staticDaySignInfo         array 静态签到数据
     * @param $playerNewHandInfo         array 玩家活动新手签到信息
     * @param $playerDaySignInfo         array 玩家签到领奖信息
     * @return array
     * @throws Exception
     */
    private function _formatNewHandDaySignInfo($staticDaySignInfo, $playerNewHandInfo, $playerDaySignInfo){
        $rewardList = array();
        if (!empty($staticDaySignInfo['reward_detail_id'])){
            //获取奖励奖品
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticDaySignInfo['reward_detail_id']);
            if (!empty($rewardDetailInfo)){
                $rewardList = tt_get_view_rewards($rewardDetailInfo['awards']);
            }
        }

        //reward_status 0:不可领取 1:可领取 2:已领取
        $rewardStatus = 0;
        if ($playerNewHandInfo['day_num'] >= $staticDaySignInfo['day']){
            $rewardStatus = 1;
            if (!empty($playerDaySignInfo['gain_reward_time'])){
                $rewardStatus = 2;
            }
        }

        return array(
            'day_sign_id'   => $staticDaySignInfo['id'],
            'day'           => $staticDaySignInfo['day'],
            'active_num'    => $staticDaySignInfo['active_num'],
            'reward_status' => $rewardStatus,
            'reward_list'   => $rewardList,
        );
    }

    /**
     * @desc 领取任务奖励
     * @param $taskId
     * @return mixed
     * @throws Exception
     */
    public function gainNewHandTaskReward($taskId){
        $this->addLock();

        //获取任务信息
        $staticTaskInfo = Static_Data::getActivityNewHandTaskInfo($taskId);
        if (empty($staticTaskInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //活动是否有效
        $staticActivityInfo = Static_Data::getActivityInfo($staticTaskInfo['activity_id']);
        if (!$staticActivityInfo) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }

        $this->getActivityTimeByPlayer($staticActivityInfo);

        $now = tt_time();

        //活动状态
        if (empty($staticActivityInfo["state"])) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        //活动是否开始
        if ($now < $staticActivityInfo["start_time"]) {
            E(Constant_Status::ACTIVITY_NOT_BEGIN);
        }
        //活动是否结束
        if ($now > $staticActivityInfo["end_time"]) {
            E(Constant_Status::ACTIVITY_HAS_END);
        }

        if (!in_array($staticActivityInfo["type"], array(Constant_Param::ACTIVITY_NEW_HAND_SEVEN, Constant_Param::ACTIVITY_NEW_HAND_FOURTEEN))) {
            E(Constant_Status::PARAM_ERROR);
        }

        if (empty($staticTaskInfo['reward_detail_id'])){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取奖励奖品
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticTaskInfo['reward_detail_id']);
        if (empty($rewardDetailInfo)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取玩家领奖信息
        $playerTaskInfo = Redis('ActivityNewHand')->getPlayerActivityNewHandTaskInfo($this->uid, $staticTaskInfo['id']);

        //是否已领奖
        if (!empty($playerTaskInfo['gain_reward_time'])){
            E(Constant_Status::ACTIVITY_STAGE_REWARD_HAS_GIAN);
        }

        //获取玩家新手活跃度信息
        $playerNewHandInfo = Redis('ActivityNewHand')->getPlayerActivityNewHandInfo($this->uid, $staticTaskInfo['activity_id']);

        //是否满足条件
        if (empty($playerNewHandInfo['active_num']) || $playerNewHandInfo['active_num'] < $staticTaskInfo['num']){
            E(Constant_Status::ACTIVITY_STAGE_CONDITION_NUM_NOT_ENOUGH);
        }

        $nowTime = tt_time();
        //--1.设置玩家关卡任务领奖信息
        Redis('ActivityNewHand')->setPlayerActivityNewHandTaskInfo($this->uid, $staticTaskInfo['id'], array('gain_reward_time' => $nowTime, 'gain_reward_type' => 1), $this->playerExpireTime);

        //--2.领取奖励
        $exchange = array();
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeRes = M('User_Player')->exchange($exchange);

        $result = array(
            'exchange'   => $exchangeRes,
        );

        //触发红点
        M('User_Activity')->triggerFlag($staticActivityInfo['type'], $staticActivityInfo['id'], $staticActivityInfo['pid'], $staticActivityInfo['group']);

        return $result;
    }

    /**
     * @desc 领取新手每日签到奖励
     * @param $daySignId
     * @return mixed
     * @throws Exception
     */
    public function gainNewHandDaySignReward($daySignId){
        $this->addLock();

        //获取任务信息
        $staticSignInfo = Static_Data::getActivityNewHandDaySignInfo($daySignId);
        if (empty($staticSignInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //活动是否有效
        $staticActivityInfo = Static_Data::getActivityInfo($staticSignInfo['activity_id']);
        if (!$staticActivityInfo) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }

        $this->getActivityTimeByPlayer($staticActivityInfo);

        $now = tt_time();

        //活动状态
        if (empty($staticActivityInfo["state"])) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        //活动是否开始
        if ($now < $staticActivityInfo["start_time"]) {
            E(Constant_Status::ACTIVITY_NOT_BEGIN);
        }
        //活动是否结束
        if ($now > $staticActivityInfo["end_time"]) {
            E(Constant_Status::ACTIVITY_HAS_END);
        }

        if (!in_array($staticActivityInfo["type"], array(Constant_Param::ACTIVITY_NEW_HAND_SEVEN, Constant_Param::ACTIVITY_NEW_HAND_FOURTEEN))) {
            E(Constant_Status::PARAM_ERROR);
        }

        if (empty($staticSignInfo['reward_detail_id'])){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取奖励奖品
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticSignInfo['reward_detail_id']);
        if (empty($rewardDetailInfo)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        $staticDay = $staticSignInfo['day'];
        //第二阶段。日期配置从8开始
        if ($staticActivityInfo["type"] == Constant_Param::ACTIVITY_NEW_HAND_FOURTEEN){
            $staticDay -= 7;
        }

        if (empty($staticDay) || $staticDay <= 0){
            E(Constant_Status::ACTIVITY_REWARD_NOT_BEGIN);
        }

        //日期验证
        $currDateTime = strtotime(date('Ymd'));
        if (($staticActivityInfo['start_time'] + (($staticDay -1)  * 86400)) > $currDateTime){
            E(Constant_Status::ACTIVITY_REWARD_NOT_BEGIN);
        }

        //获取玩家领奖信息
        $playerSignInfo = Redis('ActivityNewHand')->getPlayerActivityNewHandDaySignInfo($this->uid, $staticSignInfo['id']);

        //是否已领奖
        if (!empty($playerSignInfo['gain_reward_time'])){
            E(Constant_Status::ACTIVITY_STAGE_REWARD_HAS_GIAN);
        }

        $nowTime = tt_time();

        //--1.活跃度
        if (!empty($staticSignInfo['active_num'])){
            Redis('ActivityNewHand')->hIncrByPlayerActivityNewHandInfo($this->uid, $staticSignInfo['activity_id'], array('active_num' => $staticSignInfo['active_num']), $this->playerExpireTime);
        }

        //--2.设置玩家领奖信息
        Redis('ActivityNewHand')->setPlayerActivityNewHandDaySignInfo($this->uid, $staticSignInfo['id'], array('gain_reward_time' => $nowTime, 'gain_reward_type' => 1), $this->playerExpireTime);

        //--3.领取奖励
        $exchange = array();
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeRes = M('User_Player')->exchange($exchange);

        $result = array(
            'exchange'   => $exchangeRes,
        );

        //触发红点
        M('User_Activity')->triggerFlag($staticActivityInfo['type'], $staticActivityInfo['id'], $staticActivityInfo['pid'], $staticActivityInfo['group']);

        return $result;
    }



    /**
     * [checkValidActivity 检测活动有效性]
     * @param $activityId
     * @param $type
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/1/22   20:42
     */
    public function checkValidActivity($activityId, $type){
        $now = tt_time();
        $activityRow = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityRow)){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if (empty($activityRow["state"])) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if ($now < $activityRow["start_time"]) {
            E(Constant_Status::ACTIVITY_NOT_BEGIN);
        }
        if ($now > $activityRow["end_time"]) {
            E(Constant_Status::ACTIVITY_HAS_END);
        }
        if(!is_array($type)){
            $type = [$type];
        }
        if (!in_array($activityRow["type"], $type)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $this->checkValidServerActivity($activityRow);

        return $activityRow;
    }

    /**
     * 新老服活动是否可参与
     * @param $activityRow
     * @return void
     * @throws Exception
     */
    public function checkValidServerActivity($activityRow, $staticServer = array(), $time = 0) {
        if(empty($time)){
            $time = tt_time();
        }
        if(empty($staticServer)){
            $staticServer = Static_Data::getServerInfo($this->serverId);
        }
        if (tt_is_new_server($time, $staticServer['zero_time'])) {
            //新服模版或者对新服开放的活动
            if (tt_is_not_pass24($time, $staticServer['start_time'])) {
                if (!$activityRow['is_new_open']) {
                    E(Constant_Status::PARAM_ERROR);
                }
            }
        } else {
            if ($activityRow['is_new_template']) {
                E(Constant_Status::PARAM_ERROR);
            }
        }
        //合服活动只有合服7天内能看见
        if(!empty($activityRow['is_merge_template']) && !tt_is_merge_server($time, $staticServer['merge_zero_time'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
    }

    /**
     * 获取活动跨服组ID
     * @param $serverGroupList
     * @param $serverId
     * @return int|mixed
     * @throws Exception
     */
    public function getActivityServerGroupId($serverGroupList, $serverId) {
        $groupId = 0;
        if(!empty($serverGroupList)) {
            $serverGroupList = json_decode($serverGroupList, true);
            if(is_array($serverGroupList)) {
                foreach ($serverGroupList as $serverGroupIndex => $serverGroupIds) {
                    foreach ($serverGroupIds as $serverGroupId) {
                        $serverGroupInfo = Static_Data::getServerGroupInfo($serverGroupId);
                        if(empty($serverGroupInfo['server_ids'])) {
                            continue;
                        }
                        $serverIdArr = json_decode($serverGroupInfo['server_ids'], true);
                        if(in_array($serverId, $serverIdArr)) {
                            $groupId = $serverGroupIndex;
                            break;
                        }
                    }
                }
            }
        }

        //是跨服的活动 0:玩家的serverID  是跨服的活动服务器分组ID+0
        if(!empty($groupId)) {
            $serverId = 0;
        }

        return implode('|', array($groupId, $serverId));
    }

    /**
     * @desc 新手7+14日
     * @param $activityId
     * @return int
     * @throws Exception
     */
    public function flagActivityNewHand($activityId) {
        $flag = 0;
        $now = tt_time();

        // 活动判断
        $staticActivityInfo = Static_Data::getActivityInfo($activityId);
        $this->getActivityTimeByPlayer($staticActivityInfo);

        if (empty($staticActivityInfo["state"])) {
            return $flag;
        }
        if ($now < $staticActivityInfo["start_time"]) {
            return $flag;
        }
        if ($now > $staticActivityInfo["end_time"]) {
            return $flag;
        }

        //礼包查看红点(用主活动ID)
        $playerFlagActivityInfo = Redis('Flag')->getPlayerActivity($this->uid, $activityId, ['view_time']);
        if(empty($playerFlagActivityInfo['view_time'])){
            return 1;
        }

        //未领取的签到奖励
        $staticDaySignList = Static_Data::getActivityNewHandDaySignList($staticActivityInfo['id']);
        if (!empty($staticDaySignList)){
            foreach ($staticDaySignList as $key => $staticDaySignRow){
                //获取任务信息
                $staticSignInfo = Static_Data::getActivityNewHandDaySignInfo($staticDaySignRow['id']);
                if (empty($staticSignInfo['reward_detail_id'])){
                    continue;
                }

                $staticDay = $staticSignInfo['day'];
                //第二阶段。日期配置从8开始
                if ($staticActivityInfo["type"] == Constant_Param::ACTIVITY_NEW_HAND_FOURTEEN){
                    $staticDay -= 7;
                }

                //日期验证
                $currDateTime = strtotime(date('Ymd'));
                if (($staticActivityInfo['start_time'] + (($staticDay -1)  * 86400)) > $currDateTime){
                    continue;
                }

                //获取玩家领奖信息
                $playerSignInfo = Redis('ActivityNewHand')->getPlayerActivityNewHandDaySignInfo($this->uid, $staticDaySignRow['id']);

                //是否已领奖
                if (empty($playerSignInfo['gain_reward_time'])){
                    return 1;
                }
            }
        }

        //未领取的活跃度任务奖励
        $staticTaskList = Static_Data::getActivityNewHandTaskList($staticActivityInfo['id']);
        if (!empty($staticTaskList)){
            foreach ($staticTaskList as $key => $staticTaskRow){
                //获取任务信息
                $staticTaskInfo = Static_Data::getActivityNewHandTaskInfo($staticTaskRow['id']);
                if (empty($staticTaskInfo['reward_detail_id'])){
                    continue;
                }

                //获取玩家新手活跃度信息
                $playerNewHandInfo = Redis('ActivityNewHand')->getPlayerActivityNewHandInfo($this->uid, $staticTaskInfo['activity_id']);

                //是否满足条件
                if (empty($playerNewHandInfo['active_num']) || $playerNewHandInfo['active_num'] < $staticTaskInfo['num']){
                    continue;
                }

                //获取玩家领奖信息
                $playerTaskInfo = Redis('ActivityNewHand')->getPlayerActivityNewHandTaskInfo($this->uid, $staticTaskInfo['id']);

                //是否已领奖
                if (empty($playerTaskInfo['gain_reward_time'])){
                    return 1;
                }
            }
        }

        $activityGroup = 0;
        $flag = $this->getActivityFlag($staticActivityInfo['id'], $activityGroup);


        return $flag;
    }



    /**
     * [amassFortunes 招财进宝]
     * @param $activityId
     * @Author: Lvzhaoxing
     * @Time: 2024/1/24   20:32
     */
    public function amassFortunes($activityId){
        $now = tt_time();
        $activityRow = $this->checkValidActivity($activityId, Constant_Param::ACTIVITY_AMASS_FORTUNES);
        $amassFortunesList = Static_Data::getActivityAmassFortunesList($activityId);
        if(empty($amassFortunesList)){
            E(Constant_Status::PARAM_ERROR);
        }
        //db中已排序
        $buyNums = array_column($amassFortunesList, 'buy_num');
        $leaveNum = count($buyNums);
        $playerAmassFortunesInfo = Redis('ActivityAmassFortunes')->getPlayerActivityAmassFortunes($this->uid, $activityId, ['buy_num','create_time']);
        $num = 0;
        if(!empty($playerAmassFortunesInfo['buy_num'])){
            foreach ($buyNums as $buyNum){
                $num++;
                if($buyNum == (int)$playerAmassFortunesInfo['buy_num']){
                    break;
                }
            }
        }
        $leaveNum -= $num;
        $amassFortunesRow = $amassFortunesList[$num]??[];
        if(!empty($amassFortunesRow)){
            $amassFortunesRow['buy_num'] = M('User_Payment')->getInitPrice($amassFortunesRow['buy_num']);
        }
        M('User_Flag')->updatePlayerFlagActivity($this->uid, $activityId, ['num' => 0, 'view_time'=>$now], $this->playerExpireTime);
        if(empty($leaveNum)){//挡位已卖完,显示上一次的
            $amassFortunesRow = end($amassFortunesList);
            $num = count($buyNums)-1;
        }
        return [
            'leave_num'=>$leaveNum,
            'buy_type'=>$amassFortunesRow['buy_type']??0,
            'buy_num'=>$amassFortunesRow['buy_num']??0,
            'init_buy_num'=>$buyNums[$num],
            'min' => $amassFortunesRow['min_rate']*$buyNums[$num],
            'max' => $amassFortunesRow['max_rate']*$buyNums[$num],
            'activity_row' => $activityRow
        ];
    }

    /**
     * [buyAmassFortunes 购买招财进宝]
     * @param $activityId
     * @Author: Lvzhaoxing
     * @Time: 2024/1/25   10:55
     */
    public function buyAmassFortunes($activityId){
        $this->addLock();
        $result = $this->amassFortunes($activityId);

        if(empty($result['buy_num']) || empty($result['leave_num']) || empty($result['init_buy_num'])){
            E(Constant_Status::ACTIVITY_AMASS_FORTUNES_BUY_END);
        }
        //挡位是否存在
        $row = Static_Data::getActivityAmassFortunes($activityId, $result['buy_type'], $result['init_buy_num']);
        if(empty($row)){
            E(Constant_Status::ACTIVITY_AMASS_FORTUNES_BUY_NUM_EXIT);
        }
        //人民币购买
        $args = [
            'type' => Constant_Param::EXCHANGE_TO_ACTIVITY_AMASS_FORTUNES,
            'payment_id' => $row['id'],
            'type_id' => $activityId,
            'num' => (int)$row['buy_num'],
            'name' => $result['activity_row']['title'].'-'.$row['buy_num'],
            'extra' => (int)$row['buy_num'],
        ];
        M("User_Payment")->setArgs($args);
        $exchange = [];
        list($payOk, $result) = M('User_Player')->pay($exchange);
        return $result;
    }

    /**
     * [buyAmassFortunesFinish 购买招财进宝发货]
     * @param $activityId
     * @param $playerId
     * @param $buyNum
     * @param array $exchange
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/1/25   11:29
     */
    public function buyAmassFortunesFinish($activityId, $playerId, $buyNum, $exchange=[]){
        $now = tt_time();
        if(empty($buyNum)){
            E(Constant_Status::PARAM_ERROR);
        }
        $activityRow = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityRow) || empty($activityRow["state"])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        //挡位是否存在
        $row = Static_Data::getActivityAmassFortunes($activityId, 0, $buyNum);
        if(empty($row)){
            E(Constant_Status::ACTIVITY_AMASS_FORTUNES_BUY_NUM_EXIT);
        }
        //是否已购买过
        $playerAmassFortunesInfo = Redis('ActivityAmassFortunes')->getPlayerActivityAmassFortunes($playerId, $activityId, ['buy_num']);
        if(!empty($playerAmassFortunesInfo['buy_num']) && $playerAmassFortunesInfo['buy_num'] == $buyNum){
            E(Constant_Status::ACTIVITY_AMASS_FORTUNES_BUY_EXISTS);
        }
        //计算钻石
        $rand = mt_rand($row['min_rate'] * 100, $row['max_rate'] * 100)/100;
        $sendBuyNum = intval($rand * $row['buy_num']);
        if(empty($sendBuyNum)){
            E(Constant_Status::PARAM_ERROR);
        }
        tt_reward_to_exchange([[Constant_Param::RESOURCE_TYPE_DIAMOND , 0, $sendBuyNum]], $exchange);
        $result = [];
        if($exchange){
            Redis('ActivityAmassFortunes')->setPlayerActivityAmassFortunes($playerId, $activityId, ['buy_num'=>$row['buy_num'], 'create_time'=>$now], $this->playerExpireTime);
            //购买名单
            $playerInfo = M('User_Player')->getPlayerInfo(['player_name']);
            Redis('ActivityAmassFortunes')->pushPlayerActivityAmassFortunesRollList($this->serverId, $activityId, json_encode(["player_name"=>$playerInfo['player_name'],"send_buy_num"=>$sendBuyNum]), $activityRow['reward_end_time']);
            M('Common_Tracer')->setArgs([1=>$sendBuyNum, 2=>Constant_Param::EXCHANGE_TO_ACTIVITY_AMASS_FORTUNES]);
            $result = M('User_Player')->exchange($exchange);
        }
        return ['exchange' => $result];
    }

    /**
     * [getActivityAmassFortunesRollList 招财进宝上榜名单]
     * @param $activityId
     * @Author: Lvzhaoxing
     * @Time: 2024/1/25   15:54
     */
    public function getActivityAmassFortunesRollList($activityId){
        $result = [];
        $list = Redis('ActivityAmassFortunes')->rangePlayerActivityAmassFortunesRollList($this->serverId, $activityId);
        foreach ($list as $info){
            $result[] = json_decode($info, true);
        }
        return $result;
    }

    /**
     * [flagActivityAmassFortunes 招财进宝红点]
     * @Author: Lvzhaoxing
     * @Time: 2024/1/25   14:45
     */
    public function flagActivityAmassFortunes($activityId, $activityDetailId = 0){
        $flag = 0;
        //活动已被外面校验过
        $playerFlagActivityInfo = Redis('Flag')->getPlayerActivity($this->uid, $activityId, ['view_time']);
        if(empty($playerFlagActivityInfo['view_time'])){
            $flag = 1;
        }
        return $flag;
    }

    /**
     * 星级品质卡 $this->tmpReferAmountList固定格式(key 2维数组[type][refer], value [0代表不包含 1代表包含])
     * @param $refer
     * @param $type
     *
     */
    private function complexTypeCardStarQuality($refer, $type) {
        list($condStar, $condQuality) = explode("|", $refer);
        //教练卡牌
        if($condQuality >= 10101){
            $this->tmpReferAmountList[$type][$refer] = M('User_CoachCards')->getCardQualityStarNumList($condStar, $condQuality);
        }else{
            //球员卡牌
            $this->tmpReferAmountList[$type][$refer] = M('User_Cards')->getCardQualityStarNumList($condStar, $condQuality);
        }
    }

    /**
     * 球馆建设
     * @param $refer
     * @param $type
     */
    private function firstTypeStadiumBuild($refer, $type) {
        //球馆建设成功次数
        $num = M('User_Stadium')->getBuildTimes(Model_User_Stadium::COURT,1, false);

        $this->tmpReferAmountList[$type][$refer] = [0 => $num, 1 => $num];
    }

    /**
     * 集字红点
     * @param $activityId
     * @param array $info
     * @return int
     */
    public function flagActivityCollectFont($activityId, $info = array()) {
        //活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        $now = tt_time();
        $flag = 0;
        if (empty($activityInfo["state"])) {
            return $flag;
        }
        if ($now < $activityInfo["start_time"]) {
            return $flag;
        }
        if ($now > $activityInfo["end_time"]) {
            return $flag;
        }
        return M('User_ActivityCollectFont')->getCollectFontRed($activityInfo, $info);
    }

    /**
     * [flagActivityBlindBox 盲盒红点]
     * @param $activityId
     * @Author: Lvzhaoxing
     * @Time: 2024/1/30   20:18
     */
    public function flagActivityBlindBox($activityId){
        return M('User_ActivityBlindBox')->queueUpdateFlag($activityId);
    }

    /**
     * @desc 活动闯关
     * @param $activityId
     * @param array $info
     * @return int
     */
    public function flagActivityStagePassport($activityId, $data = array()) {
        $flag = 0;
        $now = tt_time();

        // 活动判断
        $activityInfo = $this->getActivityInfo($activityId);
        if (empty($activityInfo["state"])) {
            return $flag;
        }
        if ($now < $activityInfo["start_time"]) {
            return $flag;
        }
        if ($now > $activityInfo["end_time"]) {
            return $flag;
        }

        if (!in_array($activityInfo["type"], array(Constant_Param::ACTIVITY_STAGE_PASSPORT))) {
            return $flag;
        }

        //当前领取奖励的类型 红点直接为0
        if(!empty($data['is_receive_reward'])) {
            return $flag;
        }

        $flag = M('User_ActivityStagePassport')->getActivityStagePassportRed($activityInfo, $data);

        return $flag;
    }

    /**
     * 投篮训练活动红点
     * @param $activityId
     * @param array $data
     * @return int
     */
    public function flagActivityShootingTraining($activityId, $data = array()) {
        $flag = 0;
        $now = tt_time();

        // 活动判断
        $activityInfo = $this->getActivityInfo($activityId);
        if (empty($activityInfo["state"])) {
            return $flag;
        }
        if ($now < $activityInfo["start_time"]) {
            return $flag;
        }
        if ($now > $activityInfo["end_time"]) {
            return $flag;
        }

        if (!in_array($activityInfo["type"], array(Constant_Param::ACTIVITY_SHOOTING_TRAINING))) {
            return $flag;
        }

        $flag = M('User_ActivityShootingTraining')->getShootingTrainingRed($activityInfo, $data);

        return $flag;
    }

    /**
     * 红点
     * @param $activityId
     * @return int
     */
    public function flagMiningDiamondsRed($activityId, $data = array()) {
        $flag = 0;
        $now = tt_time();
        // 活动判断
        $activityInfo = $this->getActivityInfo($activityId);
        if (empty($activityInfo["state"])) {
            return $flag;
        }
        if ($now < $activityInfo["start_time"]) {
            return $flag;
        }
        if ($now > $activityInfo["end_time"]) {
            return $flag;
        }

        if (!in_array($activityInfo["type"], array(Constant_Param::ACTIVITY_MINING_DIAMONDS))) {
            return $flag;
        }

        $flag = M('User_ActivityMiningDiamonds')->getMiningDiamondsRed($activityInfo, $data);

        return $flag;
    }

    /**
     * @desc 额外参数返回
     * @param $type
     * @param $list
     */
    public function subListExtra($type, &$list){
        //最佳阵容评选父活动(年度颁奖典礼)
        if ($type == Constant_Param::ACTIVITY_ANNUAL_AWARDS_PARENT){
            foreach ($list as &$row){
                if ($row['type'] == Constant_Param::ACTIVITY_ANNUAL_AWARDS){
                    $annualAwardsTypeInfo = M('User_AnnualAwards')->getAnnualAwardsType($row['id']);
                    $row['current_info'] = $annualAwardsTypeInfo['current'];
                    break;
                }
            }
        }
    }

    /**
     * @desc 最佳阵容评选(年度颁奖典礼)红点
     * @param $activityId
     * @return int
     * @throws Exception
     */
    public function flagActivityAnnualAwards($activityId){
        $flag = 0;
        $now = tt_time();

        // 活动判断
        $activityInfo = $this->getActivityInfo($activityId);
        if (empty($activityInfo["state"])) {
            return $flag;
        }
        if ($now < $activityInfo["start_time"]) {
            return $flag;
        }
        if ($now > $activityInfo["reward_end_time"]) {
            return $flag;
        }

        if (!in_array($activityInfo["type"], array(Constant_Param::ACTIVITY_ANNUAL_AWARDS))) {
            return $flag;
        }

        //获取可投票红点
        $flag = M('User_AnnualAwards')->getVoteRed($activityId);

        //获取任务红点
        if (empty($flag)){
            $flag = M('User_AnnualAwards')->getTaskRed($activityId);
        }

        return $flag;
    }

    /**
     * 消耗资源道具累积积分活动-红点
     * @param $activityId
     * @return mixed
     * @throws Exception
     */
    public function flagActivityResourceScore($activityId, $activityDetailId =0) {
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            return 0;
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_CONSUME_RESOURCE_SCORE){
            return 0;
        }
        //成就红点
        $flag = M('User_ActivityResourceScore')->resScoreAchievement($activityId, 1);
        if(empty($flag)){
            $flag = M('User_ActivityResourceScore')->serverProgress($activityId, 1);
        }
        if(empty($flag)){
            //礼包红点
            $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
            $argList = json_decode($activityInfo['arg'], true);
            //{"sub_type":2,"gift_activity_id":68,"gift_type":5}
            if(!empty($argList['gift_activity_id']) && !empty($argList['gift_type'])){
                $giftActivity = Static_Data::getServerActivityInfo($this->serverId, $argList['gift_activity_id']);
                if(!empty($giftActivity)){
                    $batchNo = date('Ymd', $giftActivity['start_time']);
                    $flag = $this->getGiftTimeLimitType($argList['gift_type'], $giftActivity, $batchNo);
                }
            }
        }
        return $flag?1:0;
    }

    /**
     * 训练营转盘-红点
     * @param $activityId
     * @param int $activityDetailId
     * @return int
     * @throws Exception
     */
    public function flagActivityWheelTrain($activityId, $activityDetailId =0) {
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            return 0;
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_TRAIN){
            return 0;
        }
        $activityGroup = 0;
        //任务
        $flag = $this->getActivityFlag($activityId, $activityGroup, $activityDetailId);
        //转盘次数
        if(empty($flag)){
            $flag = M('User_Wheel')->getPointsRewardListFlag($activityId);
        }
        //挑战
        if(empty($flag)){
            $flag = M('User_Wheel')->wheelProgress($activityId, 1);
        }
        //礼包
        if(empty($flag)){
            $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
            $argList = json_decode($activityInfo['arg'], true);
            if(!empty($argList['gift_activity_id']) && !empty($argList['gift_type'])){
                $giftActivity = Static_Data::getServerActivityInfo($this->serverId, $argList['gift_activity_id']);
                if(!empty($giftActivity)){
                    $batchNo = date('Ymd', $giftActivity['start_time']);
                    $flag = $this->getGiftTimeLimitType($argList['gift_type'], $giftActivity, $batchNo);
                }
            }
        }
        //资源不为0
        if(empty($flag)){
            $wheelRow = Static_Data::getWheelByActivityId($activityId);
            if(!empty($wheelRow['cost_type'])){
                $resFiled = Constant_HashMap::$resourceDes[$wheelRow['cost_type']];
                $playerResource = Redis('Resource')->getById($this->uid, array($resFiled));
                if(!empty($playerResource[$resFiled])){
                    $flag = 1;
                }
            }
        }
        return $flag?1:0;
    }

    /**
     * 球员集结活动
     * @param $activityId
     * @param int $activityDetailId
     * @return int
     * @throws Exception
     */
    public function flagActivityChequer($activityId, $activityDetailId =0) {
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            return 0;
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_CHEQUER){
            return 0;
        }
        $activityGroup = 0;
        //任务
        $flag = $this->getActivityFlag($activityId, $activityGroup, $activityDetailId);
        //挑战
        if(empty($flag)){
            $flag = M('User_ActivityChequer')->chequerProgress($activityId, 1);
        }
        $adSubType = 0;//球员集结
        //礼包
        if(empty($flag)){
            $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
            $argList = json_decode($activityInfo['arg'], true);
            if(!empty($argList['gift_activity_id']) && !empty($argList['gift_type'])){
                $giftActivity = Static_Data::getServerActivityInfo($this->serverId, $argList['gift_activity_id']);
                if(!empty($giftActivity)){
                    $batchNo = date('Ymd', $giftActivity['start_time']);
                    $flag = $this->getGiftTimeLimitType($argList['gift_type'], $giftActivity, $batchNo);
                }
            }
            //球场集结
            if (!empty($argList['sub_type']) && $argList['sub_type'] == 1){
                $adSubType = 1;
            }
            //教练集结
            if (!empty($argList['sub_type']) && $argList['sub_type'] == 2){
                $adSubType = 2;
            }
            //荣耀集结
            if (!empty($argList['sub_type']) && $argList['sub_type'] == 3){
                $adSubType = 3;
            }
        }
        //完成本轮 可以前往下一轮红点
        if(empty($flag)){
            $flag = M('User_ActivityChequer')->chequerNextRoundFlag($activityId);
        }
        //广告红点
        if (empty($flag)){
            //观影
            $unWatchNum = M('User_Ad')->unWatchNum(Model_User_Ad::AD_TYPE_ACTIVITY_CHEQUER, $adSubType, ['activity_id' => $activityId]);
            if(!empty($unWatchNum)){
                $flag = 1;
            }
        }
        return $flag?1:0;
    }

    /**
     * 商业投资
     * @param $activityId
     * @param int $activityDetailId
     * @return int
     * @throws Exception
     */
    public function flagActivityInvest($activityId, $activityDetailId =0) {
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            return 0;
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_INVEST){
            return 0;
        }
        $rewardFlag = M('User_ActivityInvest')->rewardBusinessFlag($activityId);
        if($rewardFlag){
            $rewardFlag = 1;
        }
        $itemFlag = M('User_ActivityInvest')->investItemFlag($activityId);
        if($itemFlag){
            $itemFlag = 2;
        }
        $flag = $rewardFlag + $itemFlag;
        return $flag;
    }

    /**
     * @desc 发放卡包奖励
     */
    public function cronSendCardShopReward() {
        //更新卡包关联活动列表
        foreach (array(Constant_Param::COMMON_CARD_TYPE) as $shopType){
            //发放卡包奖励
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $shopType, 'sendCardShopReward', array(
                'shop_type'=>$shopType,
            ));
        }
        Redis()->commitMulti();
    }

    /**
     * @desc 发放教练卡包奖励
     */
    public function cronSendCoachCardShopReward() {
        //更新卡包关联活动列表
        foreach (array(Constant_Param::COMMON_CARD_TYPE) as $shopType){
            //发放卡包奖励
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $shopType, 'sendCoachCardShopReward', array(
                'shop_type'=>$shopType,
            ));
        }
        Redis()->commitMulti();
    }

    /**
     * 扑克牌活动红点
     * @param $activityId
     * @return mixed
     * @throws Exception
     */
    public function flagActivityPoker($activityId, $activityDetailId) {
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            return 0;
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_POKER){
            return 0;
        }
        $activityGroup = 0;
        list($detailActivityId, $gatherActivityId) = M('User_ActivityPoker')->getDetailActivityId($activityId);
        if($detailActivityId){
            //任务
            $flag = $this->getActivityFlag($detailActivityId, $activityGroup, $activityDetailId);
        }
        //投票奖励
        if(empty($flag)){
            $currRoundInfo = M('User_ActivityPoker')->getCurrentRoundInfo($activityId);
            $currRound = !empty($currRoundInfo['round'])?$currRoundInfo['round']:1;
            foreach (array(1,2) as $type){
                for ($checkRound = 1; $checkRound <= $currRound; $checkRound ++){
                    $flag = M('User_ActivityPoker')->getRoundRewardList($activityId, $checkRound, $type, 1);
                    if($flag){
                        break 2;
                    }
                }
            }
        }
        //月卡
        if(empty($flag)){
            $flag = M("User_MonthCard")->getMonthCardFlag($activityId);
        }
        //免费礼包
        if(empty($flag)){
            $flag = M("User_ActivityGift")->getFreeGiftFlag($activityId);
        }
        //收集奖励
        if(empty($flag) && $gatherActivityId){
            $gatherActivity = $this->getActivityInfo($gatherActivityId);
            $flag = M('User_ActivityGather')->getGatherRed($gatherActivity, array());
        }
        if(empty($flag)){
            $flag = M('User_ActivityPoker')->pokerCollectList($activityId, 1);
        }
        return $flag?1:0;
    }

    /**
     * 红点
     * @param $activityId
     * @return int
     */
    public function flagActivityPassportRed($activityId, $data = array()) {
        $flag = 0;
        $now = tt_time();
        // 活动判断
        $activityInfo = $this->getActivityInfo($activityId);
        if (empty($activityInfo["state"])) {
            return $flag;
        }
        if ($now < $activityInfo["start_time"]) {
            return $flag;
        }
        if ($now > $activityInfo["end_time"]) {
            return $flag;
        }

        if (!in_array($activityInfo["type"], array(Constant_Param::ACTIVITY_PASSPORT))) {
            return $flag;
        }

        if(!empty($data['is_buy_passport'])) {
            return 1;
        }

        $flag = M('User_ActivityPassport')->getActivityPassportRed($activityInfo, 1, $data);

        return $flag;
    }

    /**
     * [flagActivityDoll 抓抓乐红点]
     * @param $activityId
     * @Time: 2024/6/24   17:40
     */
    public function flagActivityDoll($activityId, $currentDetailId){
        $batch = date("Ymd", tt_time());
        $activityRow = Static_Data::getActivityInfo($activityId);
        $flag = 0;
        if(empty($activityRow)){
            return $flag;
        }
        //是否免费
        $arg = json_decode($activityRow['arg'], true);
        if(!empty($arg)){//{"cost_type":100,"cost_item_id":1000429,"cost_num":1,"cost_ten_num":10,"ratio":10,"bingo":100,"de_bingo":10,"day_free_num":2,"score_rate":10,"score_item_id":1000431}
            if(!empty($arg['day_free_num'])){//已配置免费
                $playerDollInfo = Redis('ActivityDoll')->getPlayerDollInfo($this->uid, $activityId, $batch, ['free_num']);
                if(empty($playerDollInfo['free_num'])){//未使用免费次数
                    $flag = 1;
                }else{
                    if($arg['day_free_num'] > (int)$playerDollInfo['free_num']){//存在剩余免费次数
                        $flag = 1;
                    }
                }
            }
            //可够至少抽一次
            if(!$flag){
                $playerItemNum = M('User_PlayerBag')->getItemNum($arg['cost_item_id']);
                if($playerItemNum >= $arg['cost_num']){
                    $flag = 1;
                }
            }
        }
        if(!$flag){
            //娃娃机进度红点
            $detailList = M('User_Activity')->detail($activityId, 100);
            $playerActivityList = $detailList['list'];
            foreach ($playerActivityList as $playerActivityInfo){
                if($playerActivityInfo['id'] == $currentDetailId){//剔除当前领奖的
                    continue;
                }
                $flag = $playerActivityInfo['player_info']['reward_state']==1?1:0;
                if($flag > 0){
                    break;
                }
            }
        }
        return $flag;
    }

    /**
     * [flagActivityEgg 砸金蛋红点]
     * @param $activityId
     * @Time: 2024/6/24   17:40
     */
    public function flagActivityEgg($activityId){
        $activityRow = Static_Data::getActivityInfo($activityId);
        $flag = 0;
        $arg = json_decode($activityRow['arg'], true);
        if(!empty($arg)){//{"cost_type":100,"cost_item_id":1000429,"cost_num":1,"cost_ten_num":10,"ratio":10,"bingo":100,"de_bingo":10,"day_free_num":2,"score_rate":10,"score_item_id":1000431}
            //可够至少抽一次
            $playerItemNum = M('User_PlayerBag')->getItemNum($arg['cost_item_id']);
            if($playerItemNum >= $arg['cost_num']){
                $flag = 1;
            }
        }
        return $flag;
    }

    /**
     * @desc 联合特训红点
     * @param $activityId
     * @return int
     * @throws Exception
     */
    public function flagActivityUnionTrain($activityId){
        $flag = 0;
        $now = tt_time();

        // 活动判断
        $activityInfo = $this->getActivityInfo($activityId);
        if (empty($activityInfo["state"])) {
            return $flag;
        }
        if ($now < $activityInfo["start_time"]) {
            return $flag;
        }
        if ($now > $activityInfo["reward_end_time"]) {
            return $flag;
        }

        if (!in_array($activityInfo["type"], array(Constant_Param::ACTIVITY_UNION_TRAIN))) {
            return $flag;
        }

        //是否有联合特训券可转动
        $paraArr = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_UNION_TRAIN, true);
        //合服活动，消耗新的资源类型
        $argList = !empty($activityInfo['arg']) ? json_decode($activityInfo['arg'], true) : [];
        if($activityInfo['ptype'] == Constant_Param::ACTIVITY_TYPE_MERGE_SERVER){
            $paraArr = array_merge($paraArr, $argList);
        }
        if (!empty($paraArr['wheel_cost_type']) && !empty($paraArr['wheel_cost_num'])){
            $costTypeField = Constant_HashMap::$resourceDes[$paraArr['wheel_cost_type']];

            $playerResource = Redis('Resource')->getById($this->uid, array($costTypeField));
            $forgeTicket = (int)$playerResource[$costTypeField];
            if ($forgeTicket >= $paraArr['wheel_cost_num']){
                $flag = 1;
            }
        }

        //获取联合特训挑战红点
        if (empty($flag)){
            $flag = M('User_ActivityUnionTrain')->unionTrainProgress($activityId, 1);
        }

        //广告红点
        if (empty($flag)){
            //观影
            $unWatchNum = M('User_Ad')->unWatchNum(Model_User_Ad::AD_TYPE_ACTIVITY_UNION_TRAIN, 0 , ['activity_id' => $activityId]);
            if(!empty($unWatchNum)){
                $flag = 1;
            }
        }
        return $flag;
    }

    /**
     * @desc 转盘
     * @param $activityId
     * @return int
     * @throws Exception
     */
    public function flagActivityWheel($activityId){
        $flag = 0;
        $now = tt_time();

        // 活动判断
        $activityInfo = $this->getActivityInfo($activityId);
        if (empty($activityInfo["state"])) {
            return $flag;
        }
        if ($now < $activityInfo["start_time"]) {
            return $flag;
        }
        if ($now > $activityInfo["reward_end_time"]) {
            return $flag;
        }

        if (!in_array($activityInfo["type"], array(Constant_Param::ACTIVITY_TYPE_WHEEL))) {
            return $flag;
        }

        $wheelRow = Static_Data::getWheelByActivityId($activityId);
        //球员拼图才有红点
        if(!empty($wheelRow['cost_type']) && !empty($wheelRow['cost']) && $wheelRow['cost_type'] == Constant_Param::RESOURCE_TYPE_STAR_PUZZLE_TICKET){
            $resFiled = Constant_HashMap::$resourceDes[$wheelRow['cost_type']];
            $playerResource = Redis('Resource')->getById($this->uid, array($resFiled));
            if(!empty($playerResource[$resFiled]) && $playerResource[$resFiled] >= $wheelRow['cost']){
                $flag = 1;
            }
        }

        if(empty($flag)){
            $flag = M('User_Wheel')->getPointsRewardListFlag($activityId);
        }

        return !empty($flag)?1:0;
    }

    /**
     * 淘宝二楼登录游戏活动
     * @param $activityId
     * @param array $info
     * @return int
     * @throws Exception
     */
    public function flagActivityTaoBaoCeiling($activityId, $info = array()) {
        $group = 0;
        $flag = $this->getActivityFlag($activityId, $group);
        $result = array(
            'taobao_ceiling'=>!empty($flag)?1:0,
        );
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => $result], [$this->uid]);
        M('User_Flag')->setPlayerFlag($result);
        //不显示活动红点，固定 =0
        return 0;
    }

    /**
     * 淘宝二楼登录游戏活动
     * @throws Exception
     */
    public function taobaoCeilingActivity(){
        $typeActivity = array();
        $playerInfo = Redis('Player')->getPlayerById($this->uid, ['channel', 'sub_from']);
        if(($playerInfo['channel'] == 'meituan' && $playerInfo['sub_from'] == 'taobaomini') || $playerInfo['channel'] == 'linking'){
            $typeActivity = $this->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_TYPE_TAOBAO_CEILING);
        }
        $result = array(
            'activity_id'=>!empty($typeActivity['id'])?$typeActivity['id']:0,
        );
        return $result;
    }

    /**
     * 宝藏活动红点
     * @param $activityId
     * @param $data
     * @return int
     */
    public function flagActivityTreasure($activityId, $data = array()) {
        $flag = 0;
        $now = tt_time();
        // 活动判断
        $activityInfo = $this->getActivityInfo($activityId);
        if (empty($activityInfo["state"])) {
            return $flag;
        }
        if ($now < $activityInfo["start_time"]) {
            return $flag;
        }
        if ($now > $activityInfo["end_time"]) {
            return $flag;
        }

        if (!in_array($activityInfo["type"], array(Constant_Param::ACTIVITY_TYPE_TREASURE, Constant_Param::ACTIVITY_TYPE_COURT_TREASURE))) {
            return $flag;
        }

        $flag = M('User_ActivityTreasure')->getActivityTreasureRed($activityInfo, $data);

        return $flag;
    }

    /**
     * 获取活动详情
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function info($activityId){
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $nowTime = tt_time();
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time']){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        M("User_Activity")->checkValidServerActivity($activityInfo);
        $showActivity = array();
        foreach (array('id','start_time','end_time','title','type', 'image_bg', 'image','content') as $field){
            $showActivity[$field] = $activityInfo[$field];
        }
        $result = array(
            'info'=>$showActivity,
        );
        return $result;
    }

    /**
     * 传奇3V3活动红点
     * @param $activityId
     * @param $data
     * @return int
     */
    public function flagActivityBigThree($activityId, $data = array()) {
        $flag = 0;
        $now = tt_time();
        // 活动判断
        $activityInfo = $this->getActivityInfo($activityId);
        if (empty($activityInfo["state"])) {
            return $flag;
        }
        if ($now < $activityInfo["start_time"]) {
            return $flag;
        }
        if ($now > $activityInfo["end_time"]) {
            return $flag;
        }

        if (!in_array($activityInfo["type"], array(Constant_Param::ACTIVITY_TYPE_BIG_THREE))) {
            return $flag;
        }

        $flag = M('User_ActivityBigThree')->getActivityBigThreeRed($activityInfo, $data);

        return $flag;
    }

    /**
     * [flagActivityPumping 欧气抽红点]
     * @Time: 2024/9/23   14:58
     */
    public function flagActivityPumping($activityId, $data = array()) {
        $flag = 0;
        $now = tt_time();
        // 活动判断
        $activityInfo = $this->getActivityInfo($activityId);
        if (empty($activityInfo["state"])) {
            return $flag;
        }
        if ($now < $activityInfo["start_time"]) {
            return $flag;
        }
        if ($now > $activityInfo["end_time"]) {
            return $flag;
        }
        if (!in_array($activityInfo["type"], array(Constant_Param::ACTIVITY_TYPE_PUMPING))) {
            return $flag;
        }

        $flag = M('User_ActivityPumping')->getActivityPumpingRed($activityInfo, $data);

        return $flag;
    }

    /**
     * 首充礼包活动红点
     * @param $activityId
     * @param $data
     * @return int
     */
    public function flagActivityFirstPayGift($activityId, $data = array()) {
        $flag = 0;
        $now = tt_time();
        // 活动判断
        $activityInfo = $this->getActivityInfo($activityId);
        if (empty($activityInfo["state"])) {
            return $flag;
        }
        if ($now < $activityInfo["start_time"]) {
            return $flag;
        }
        if ($now > $activityInfo["end_time"]) {
            return $flag;
        }

        if (!in_array($activityInfo["type"], array(Constant_Param::ACTIVITY_TYPE_FIRST_PAY_GIFT))) {
            return $flag;
        }

        $flag = M('User_ActivityFirstPayGift')->getFirstPayGiftRed($activityInfo, $data);

        return $flag;
    }

    /**
     * 自选礼包活动红点
     * @param $activityId
     * @param $data
     * @return int
     */
    public function flagActivityOptionalGift($activityId, $data = array()) {
        $flag = 0;
        $now = tt_time();
        // 活动判断
        $activityInfo = $this->getActivityInfo($activityId);
        if (empty($activityInfo["state"])) {
            return $flag;
        }
        if ($now < $activityInfo["start_time"]) {
            return $flag;
        }
        if ($now > $activityInfo["end_time"]) {
            return $flag;
        }

        if (!in_array($activityInfo["type"], array(Constant_Param::ACTIVITY_TYPE_OPTIONAL_GIFT))) {
            return $flag;
        }
        $flag = M('User_ActivityOptionalGift')->getFlag($activityInfo);
        return $flag;
    }

    /**
     * 吉星高照活动
     * @param $activityId
     * @param array $data
     * @return int
     * @throws Exception
     */
    public function flagActivityAuspiciousStar($activityId, $data = array()) {
        $flag = 0;
        $now = tt_time();
        // 活动判断
        $activityInfo = $this->getActivityInfo($activityId);
        if (empty($activityInfo["state"])) {
            return $flag;
        }
        if ($now < $activityInfo["start_time"]) {
            return $flag;
        }
        if ($now > $activityInfo["end_time"]) {
            return $flag;
        }
        if (!in_array($activityInfo["type"], array(Constant_Param::ACTIVITY_AUSPICIOUS_STAR))) {
            return $flag;
        }
        $detailList = Static_Data::getActivityDetailList($activityId);
        if(empty($detailList)){
            return $flag;
        }
        $activityBatchNo = date("Ymd", $activityInfo['start_time']);
        foreach($detailList as $row) {
            $activityDetailId = $row['id'];
            $activityDetailRow = Static_Data::getServerActivityDetailInfo($this->serverId, $activityDetailId);
            if(empty($activityDetailRow['state'])) {
                continue;
            }
            $batchNo = $this->getBatchNo($activityDetailRow);
            $playerActivityDetailInfo = $this->getPlayerActivity($activityInfo, $activityDetailRow, $batchNo);
            if ($playerActivityDetailInfo['reward_state'] == 1){
                $playerAuspiciousStarInfo = Redis('ActivityAuspiciousStar')->getPlayerActivityAuspiciousStar($this->uid, $activityId, $activityBatchNo, $activityDetailId);
                //未抽奖
                if (empty($playerAuspiciousStarInfo['create_time'])){
                    $flag = $activityDetailId;
                    break;
                }
            }
        }
        return $flag;
    }

    /**
     * 翻牌子活动红点：1:可参与翻牌时红点 2:有奖励可领取时红点
     * @param $activityId
     * @param array $data
     * @return int
     * @throws Exception
     */
    public function flagActivityFlop($activityId, $activityDetailId){
        $activityGroup = 0;
        //任务
        $flag = $this->getActivityFlag($activityId, $activityGroup, $activityDetailId);
        //有资源
        if(empty($flag)){
            $activityInfo = $this->getActivityInfo($activityId);
            $argList = json_decode($activityInfo['arg'], true);
            $field = Constant_HashMap::$resourceDes[$argList['cost_type']];
            $playerResource = Redis('Resource')->getById($this->uid, array($field));
            if(!empty($playerResource[$field]) && $playerResource[$field] >= $argList['cost_num']){
                $flag = 2;
            }
        }else{
            $flag = 1;
        }
        if(empty($flag)){
            //观影
            $unWatchNum = M('User_Ad')->unWatchNum(Model_User_Ad::AD_TYPE_ACTIVITY_FLOP, 0 , ['activity_id' => $activityId]);
            if(!empty($unWatchNum)){
                $flag = 1;
            }
        }
        return $flag;
    }

    /**
     * 吉祥好物红点
     * @param $activityId
     * @param $activityDetailId
     * @return int
     * @throws Exception
     */
    public function flagActivityMascotGift($activityId, $activityDetailId){
        $flag = M('User_ActivityMascotGift')->getActivityMascotGiftFlag($activityId);
        return $flag;
    }


    /**
     *   通行证红点
     * @param $activityId
     * @return int
     */
    public function flagActivityPassportCommonRed($activityId, $data=[]) {
        $flag = 0;
        $now = tt_time();
        // 活动判断
        $activityInfo = $this->getActivityInfo($activityId);
        if (empty($activityInfo["state"])) {
            return $flag;
        }
        if ($now < $activityInfo["start_time"]) {
            return $flag;
        }
        if ($now > $activityInfo["end_time"]) {
            return $flag;
        }

        if (!in_array($activityInfo["type"], array(Constant_Param::ACTIVITY_PASSPORT_COMMON))) {
            return $flag;
        }

        $flag = M('User_ActivityPassportCommon')->getActivityPassportRed($activityInfo, $data);

        return $flag;
    }

    /**
     * 扣篮大赛红点
     * @param $activityId
     * @param $data
     * @return int
     */
    public function flagActivityDunkRedRed($activityId, $data=[]) {
        $flag = 0;
        $now = tt_time();
        // 活动判断
        $activityInfo = $this->getActivityInfo($activityId);
        if (empty($activityInfo["state"])) {
            return $flag;
        }
        if ($now < $activityInfo["start_time"]) {
            return $flag;
        }
        if ($now > $activityInfo["end_time"]) {
            return $flag;
        }

        if (!in_array($activityInfo["type"], array(Constant_Param::ACTIVITY_DUNK))) {
            return $flag;
        }

        $flag = M('User_ActivityDunk')->getActivityDunkRed($activityInfo, $data);

        return $flag;
    }

    /**
     * @desc 基金合集
     * @param $activityId
     * @param array $info
     * @return int
     */
    public function flagActivityFundUnion($activityId, $info = array()) {
        $flag = 0;
        $now = tt_time();

        // 活动判断
        $activityInfo = $this->getActivityInfo($activityId);
        if (empty($activityInfo["state"])) {
            return $flag;
        }
        if ($now < $activityInfo["start_time"]) {
            return $flag;
        }
        if ($now > $activityInfo["end_time"]) {
            return $flag;
        }

        if (!in_array($activityInfo["type"], array(Constant_Param::ACTIVITY_TYPE_FUND_UNION))) {
            return $flag;
        }

        return M('User_ActivityFundUnion')->getActivityFundUnionRed($activityInfo);
    }

    /**
     * @desc 红包
     * @param $activityId
     * @param array $info
     * @return int
     */
    public function flagActivityRedPacket($activityId, $info = array()) {
        $flag = 0;
        $now = tt_time();

        // 活动判断
        $activityInfo = $this->getActivityInfo($activityId);
        if (empty($activityInfo["state"])) {
            return $flag;
        }
        if ($now < $activityInfo["start_time"]) {
            return $flag;
        }
        if ($now > $activityInfo["end_time"]) {
            return $flag;
        }

        if (!in_array($activityInfo["type"], array(Constant_Param::ACTIVITY_RED_PACKET))) {
            return $flag;
        }

        return M('User_RedPacket')->getRedDot($activityInfo);
    }

    /*
     * 心想事成活动红点
     */
    public function flagActivityArmBandit($activityId){
        $flag = 0;
        $now = tt_time();
        // 活动判断
        $activityInfo = $this->getActivityInfo($activityId);
        if (empty($activityInfo["state"])) {
            return $flag;
        }
        if ($now < $activityInfo["start_time"]) {
            return $flag;
        }
        if ($now > $activityInfo["end_time"]) {
            return $flag;
        }

        if (!in_array($activityInfo["type"], array(Constant_Param::ACTIVITY_TYPE_ARM_BANDIT))) {
            return $flag;
        }

        $flag = M('User_ActivityArmBandit')->getActivityRed($activityInfo);

        return $flag;
    }


    /*
     * 扭蛋
     */
    public function flagActivityGachapon($activityId){
        //是否存在未观看的视频，存在有红点
        $flag = M('User_Ad')->unWatchNum(Model_User_Ad::AD_TYPE_GACHAPON);

        return $flag;
    }

    /*
     * 新扭蛋
     */
    public function flagActivityNewGachapon($activityId){
        return M('User_ActivityNewGachapon')->queueUpdateFlag($activityId);
    }

    /**
     * 达人冲刺活动红点
     */
    public function flagActivitySprint($activityId) {
        return M('User_ActivitySprint')->flagActivitySprint($activityId);
    }

    /*
     * 扭蛋改版
     */
    public function flagActivityGachaponRevamp($activityId){
        return M('User_ActivityGachaponRevamp')->queueUpdateFlag($activityId);
    }

    /**
     * @desc 重置招募奖励
     * @param $activityId
     * @param $cardShopType
     * @return array
     * @throws Exception
     */
    public function resetCardShopReward($activityId, $cardShopType){
        $this->addLock();
        $staticActivityRow = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        $this->getActivityTimeByPlayer($staticActivityRow);

        $now = tt_time();
        //活动状态
        if (empty($staticActivityRow["state"])) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        //活动是否开始
        if ($now < $staticActivityRow["start_time"]) {
            E(Constant_Status::ACTIVITY_NOT_BEGIN);
        }
        //活动是否结束
        if ($now > $staticActivityRow["end_time"]) {
            E(Constant_Status::ACTIVITY_HAS_END);
        }

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_SHOP_REWARD_RESET, true);
        if (empty($config)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $cardShopId = 0;
        if (empty($cardShopType)){
            //卡包关联抽卡活动列表
            $cardShopActivityList = Redis('CardShop')->getCardShopActivityList($this->serverId, 0);
        }else{
            //卡包关联抽卡活动列表
            $cardShopActivityList = Redis('CoachCardShop')->getCoachCardShopActivityList($this->serverId, 0);
        }

        if (!empty($cardShopActivityList)){
            foreach ($cardShopActivityList as $cardShopIdValue => $activityListRow){
                foreach ($activityListRow as $cardShopActivityRow){
                    if ($cardShopActivityRow['id'] == $activityId){
                        $cardShopId = $cardShopIdValue;
                        break 2;
                    }
                }
            }
        }

        if (empty($cardShopId)){
            E(Constant_Status::PARAM_ERROR);
        }

        if (empty($cardShopType)){
            $cardShopInfo = Static_Data::getCardShop($cardShopId);
        }else{
            $cardShopInfo = Static_Data::getCoachCardShop($cardShopId);
        }

        if (empty($cardShopInfo["state"])) {
            E(Constant_Status::CARD_SHOP_CLOSE);
        }
        if ($cardShopInfo["start_time"] > tt_time()) {
            E(Constant_Status::CARD_SHOP_NOT_START);
        }
        if (!empty($cardShopInfo["end_time"]) && $cardShopInfo["end_time"] <= tt_time()) {
            E(Constant_Status::CARD_SHOP_END);
        }

        //是否允许重置
        if (empty($cardShopInfo['is_allow_reset'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        $activityDetailListRow = Static_Data::getActivityDetailList($activityId);
        if (empty($activityDetailListRow)){
            E(Constant_Status::PARAM_ERROR);
        }

        $maxCondNum = 0;
        foreach ($activityDetailListRow as $activityDetailRow) {
            $staticActivityDetailInfo = Static_Data::getActivityDetailInfo($activityDetailRow['id']);
            if (empty($staticActivityDetailInfo) || empty($staticActivityDetailInfo['state'])) {
                continue;
            }
            if (empty($staticActivityDetailInfo['cond_num'])) {
                continue;
            }
            if ($maxCondNum <= $staticActivityDetailInfo['cond_num']){
                $maxCondNum = $staticActivityDetailInfo['cond_num'];
            }
        }

        if (empty($maxCondNum) || $maxCondNum < 0){
            E(Constant_Status::CONFIG_ERROR);
        }

        $exchange = [];
        tt_cost_to_exchange(array(array($config["cost_type"], 0, $config["cost_num"])), $exchange);

        foreach ($activityDetailListRow as $activityDetailRow) {
            $staticActivityDetailInfo = Static_Data::getActivityDetailInfo($activityDetailRow['id']);
            if (empty($staticActivityDetailInfo) || empty($staticActivityDetailInfo['state'])) {
                continue;
            }
            if (empty($staticActivityDetailInfo['cond_num'])) {
                continue;
            }
            if (empty($staticActivityDetailInfo['reward_detail_id'])) {
                continue;
            }

            $batchNo = M("User_Activity")->getBatchNo($staticActivityDetailInfo);

            $playerActivityInfo = Redis('PlayerActivity')->getPlayerActivity($this->uid, $staticActivityDetailInfo['id'], $batchNo, ['state', 'reward_time', 'reward_times']);
            $playerActivityInfo['state'] = (int)$playerActivityInfo['state'];
            $playerActivityInfo['reward_time'] = (int)$playerActivityInfo['reward_time'];
            $playerActivityInfo['reward_times'] = (int)$playerActivityInfo['reward_times'];

            //必须都完成才可重置,活动状态(0=未完成 1=已完成)
            if (empty($playerActivityInfo['state'])) {
                E(Constant_Status::ACTIVITY_REWARD_NOT_FINISH);
            }

            $updatePlayerActivityData = array('reward_time' => 0, 'state' => 0);
            $value = M('User_Activity')->getValue($batchNo, $staticActivityDetailInfo);
            if ($value >= $staticActivityDetailInfo['cond_num']) {
                $newValue = $value - $maxCondNum;
                //如果还满足领奖，则不需要改变领奖状态
                if ($newValue >= $staticActivityDetailInfo['cond_num']) {
                    $updatePlayerActivityData = array('reward_time' => 0, 'state' => 1);
                }

                //最后一个才更新数据
                if ($staticActivityDetailInfo['cond_num'] == $maxCondNum){
                    Redis('PlayerActivity')->setPlayerActivityType($this->uid, $batchNo, $staticActivityDetailInfo['cond_type'], $staticActivityDetailInfo['cond_refer'], $staticActivityDetailInfo['cond_refer_contain'], ['update_time' => tt_time(), 'value' => $newValue], $this->playerExpireTime);
                }
            }

            if (empty($playerActivityInfo['reward_time']) && !empty($playerActivityInfo['state'])) {
                //获取奖励奖品
                $rewardDetailRow = Static_Data::getRewardDetailInfo($staticActivityDetailInfo['reward_detail_id']);
                if (!empty($rewardDetailRow['awards'])) {
                    //发奖励
                    tt_reward_to_exchange($rewardDetailRow['awards'], $exchange);

                }
                Redis('PlayerActivity')->setPlayerActivityHIncr($this->uid, $staticActivityDetailInfo['id'], $batchNo, 'reset_reward_times', 1);
            }
            Redis('PlayerActivity')->setPlayerActivity($this->uid, $staticActivityDetailInfo['id'], $batchNo, $updatePlayerActivityData, $this->playerExpireTime);
        }

        M('Common_Tracer')->setArgs([2 => $cardShopType, 3 => $cardShopId]);
        $exchangeResult = M('User_Player')->exchange($exchange);

        //更新卡包红点
        if (empty($cardShopType)){
            M('User_Flag')->triggerFlag($this->uid, 'cardShop');
        }else{
            M('User_Flag')->triggerFlag($this->uid, 'coachCardShop');
        }

        return array(
            'exchange' => $exchangeResult,
        );
    }


    /*
     * 球星对对碰
     */
    public function flagActivityStarMatch($activityId){
        $flag = 0;
        $now = tt_time();
        // 活动判断
        $activityInfo = $this->getActivityInfo($activityId);
        if (empty($activityInfo["state"])) {
            return $flag;
        }
        if ($now < $activityInfo["start_time"]) {
            return $flag;
        }
        if ($now > $activityInfo["end_time"]) {
            return $flag;
        }

        if (!in_array($activityInfo["type"], array(Constant_Param::ACTIVITY_TYPE_STAR_MATCH))) {
            return $flag;
        }

        $flag = M('User_ActivityStarMatch')->getActivityRed($activityInfo);

        return $flag;
    }


    /*
     * 是否开放
     */
    private function activityIsOpen($activityType){
        $activityFunctionsRow = Static_Data::getActivityFunctionsRow($activityType);
        if(empty($activityFunctionsRow) || empty($activityFunctionsRow['functions_identify'])){
            $isOpen = 1;
        }else{
            $isOpen = M('User_Function')->isOpen($activityFunctionsRow['functions_identify']);
        }
        return $isOpen;
    }
}
