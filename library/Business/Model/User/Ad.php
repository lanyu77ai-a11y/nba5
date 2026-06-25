<?php

class Model_User_Ad extends Model_User_Base {
    //BOSS挑战
    const AD_TYPE_BOSS = 1;


    const AD_GIFT_DAY = 2;//每日特惠
    const AD_GIFT_WEEK = 3;//每周特惠
    const AD_GIFT_MONTH = 4;//每月特惠
    const AD_TOWER_TYPE = 5;//爬塔
    const AD_PVE_TYPE = 6;//积分赛
    const AD_TYPE_GREAT = 7;//超值特惠
    const AD_TYPE_OPTIONAL_GIFT = 8;//自选礼包
    const AD_TYPE_CARD_SHOP = 9;//球员限时卡包，sub_type=1特殊 =0限时
    const AD_TYPE_SEASON_STAGE = 10;//赛季荣耀
    const AD_TYPE_GACHAPON = 11;//扭蛋
    const AD_TYPE_STAGE = 12;//征程
    const AD_TYPE_WHEEL = 13;//转盘
    const AD_TYPE_REFRESH_LINEUP_BUFF = 14;//刷新阵容
    const AD_TYPE_SOCIETY_SIGN = 15;//联盟签到
    const AD_TYPE_ACTIVITY_FLOP = 16;//翻牌活动
    const AD_TYPE_ACTIVITY_UNION_TRAIN = 17;//联合特训活动
    const AD_TYPE_ACTIVITY_CHEQUER = 18;//集结活动
    const AD_TYPE_ACTIVITY_BOSS = 19;//活动BOSS
    const AD_TYPE_COACH_CARD_SHOP = 20;//教练限时卡包，sub_type=1特殊 =0限时
    const AD_TYPE_PUMPING = 21;//欧气抽,sub_type=活动ID,不填则公用
    const AD_TYPE_3V3 = 22;//3v3
    const AD_TYPE_TEAM_TRAIN = 23;//密训
    const AD_TYPE_GIFT_TIME_LIMIT = 24;//限时礼包
    const AD_TYPE_UNION_TRAIN = 25;//球场宝藏活动



    const REWARD_TYPE_REWARD = 1;//奖励
    const REWARD_TYPE_NUM = 2;//数量

    /** @var Model_Redis_Ad $redis */
    private $redis;
    private $batch;
    private $weekBatch;
    private $monthBatch;

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('Ad');
        $this->batch = date('Ymd');
        $this->weekBatch = tt_monday_date_format();
        $this->monthBatch =  date('Ym01');
    }

    /*
     * 设置当前观影广告的批次
     */
    private function setBatch($adId, $other=[]){
        $adRow = Static_Data::getAdRow($adId);
        switch ($adRow['type']){
            case self::AD_TYPE_GREAT://超值特惠,跟活动时间走
                if(empty($other['great_id'])){
                    E(Constant_Status::PARAM_ERROR);
                }
                $greatRow = Static_Data::getGreatDiscounts($other['great_id']);
                if(empty($greatRow)){
                    E(Constant_Status::PARAM_ERROR);
                }
                $activityRow = Static_Data::getActivityInfo($greatRow['activity_id']);
                M('User_Activity')->checkValidActivity($activityRow['id'], $activityRow['type']);
                $this->batch = Date('Ymd', $activityRow['start_time']).$activityRow['id'];
                break;
            case self::AD_GIFT_DAY:
                if(empty($other['activity_gift_id'])){
                    E(Constant_Status::PARAM_ERROR);
                }
                $this->batch = $this->generateBatch(self::AD_GIFT_DAY);
                break;
            case self::AD_GIFT_WEEK:
                if(empty($other['activity_gift_id'])){
                    E(Constant_Status::PARAM_ERROR);
                }
                $this->batch = $this->generateBatch(self::AD_GIFT_WEEK);
                break;
            case self::AD_GIFT_MONTH:
                if(empty($other['activity_gift_id'])){
                    E(Constant_Status::PARAM_ERROR);
                }
                $this->batch = $this->generateBatch(self::AD_GIFT_MONTH);
                break;
            case self::AD_TYPE_ACTIVITY_FLOP://翻牌活动
                if(empty($other['activity_id'])){
                    E(Constant_Status::PARAM_ERROR);
                }

                $activityInfo = M('User_Activity')->checkValidActivity($other['activity_id'], Constant_Param::ACTIVITY_FLOP);
                $this->batch = Date('Ymd', $activityInfo['start_time']).$activityInfo['id'];
                break;
            case self::AD_TYPE_ACTIVITY_UNION_TRAIN://联合特训活动
                if(empty($other['activity_id'])){
                    E(Constant_Status::PARAM_ERROR);
                }

                $activityInfo = M('User_Activity')->checkValidActivity($other['activity_id'], Constant_Param::ACTIVITY_UNION_TRAIN);
                $this->batch = Date('Ymd', $activityInfo['start_time']).$activityInfo['id'];
                break;
            case self::AD_TYPE_ACTIVITY_CHEQUER://集结活动
                if(empty($other['activity_id'])){
                    E(Constant_Status::PARAM_ERROR);
                }

                $activityInfo = M('User_Activity')->checkValidActivity($other['activity_id'], Constant_Param::ACTIVITY_CHEQUER);
                $this->batch = Date('Ymd', $activityInfo['start_time']).$activityInfo['id'];
                break;
            case self::AD_TYPE_CARD_SHOP://卡包活动，根据ad_subtype区分，默认0限时卡包
                if(empty($other['card_shop_id'])){
                    E(Constant_Status::PARAM_ERROR);
                }
                $this->batch = intval($other['card_shop_id']);
                break;
            case self::AD_TYPE_COACH_CARD_SHOP://教练卡包活动，根据ad_subtype区分，默认0限时卡包
                if(empty($other['card_shop_id'])){
                    E(Constant_Status::PARAM_ERROR);
                }
                $this->batch = intval($other['card_shop_id']);
                break;
            case self::AD_TYPE_GIFT_TIME_LIMIT://限时礼包根活动走
                if(empty($other['activity_gift_id'])){
                    E(Constant_Status::PARAM_ERROR);
                }
                $giftTimeLimitInfo = Static_Data::getActivityGiftTimeLimitInfo($this->serverId, $other['activity_gift_id']);
                if(empty($giftTimeLimitInfo['state']) || $giftTimeLimitInfo['end_time'] < tt_time()){
                    E(Constant_Status::PARAM_ERROR);
                }
                $activityInfo = M('User_Activity')->checkValidActivity($giftTimeLimitInfo['activity_id'], Constant_Param::ACTIVITY_TYPE_GIFT_TIME_LIMIT);
                $this->batch = Date('Ymd', $activityInfo['start_time']).$activityInfo['id'];
                break;
            case self::AD_TYPE_UNION_TRAIN://球场宝藏活动
                if(empty($other['activity_id'])){
                    E(Constant_Status::PARAM_ERROR);
                }
                $activityInfo = M('User_Activity')->checkValidActivity($other['activity_id'], [Constant_Param::ACTIVITY_TYPE_TREASURE,Constant_Param::ACTIVITY_TYPE_TREASURE_COLLECTION,Constant_Param::ACTIVITY_TYPE_COURT_TREASURE]);
                $this->batch = Date('Ymd', $activityInfo['start_time']).$activityInfo['id'];
                break;
            default :
                $this->batch = date('Ymd');
        }
    }

    /**
     * 生成批次号
     * @param string $type 批次类型 (daily/weekly/monthly)
     * @return string 批次号字符串
     * @throws Exception
     */
    public function generateBatch($type) {
        // 获取5点对齐的基准时间
        $referenceTime = time() - 5 * 3600;

        $baseValue = 0;
        // 根据类型确定基值格式和键名
        switch ($type) {
            case self::AD_GIFT_DAY:
                $baseValue = date('Ymd', $referenceTime);
                break;

            case self::AD_GIFT_WEEK:
                $isoYear = date('o', $referenceTime); // ISO年份
                $isoWeek = date('W', $referenceTime); // ISO周数
                $baseValue = $isoYear . $isoWeek;
                break;

            case self::AD_GIFT_MONTH:
                $baseValue = date('Ym', $referenceTime);
                break;
        }

        if(empty($baseValue)) {
            E(Constant_Status::PARAM_ERROR);
        }

        return $baseValue;
    }

    /*
     * 获取功能下的广告列表
     */
    public function getAdInfo($type, $subType=0, $other=[]){
        $adRow = Static_Data::getAdRowByType($type, $subType);

        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_AD)) {
            return [];
        }
        if(empty($adRow['state'])){
            return [];
        }
        $this->setBatch($adRow['id'], $other);

        $playerAdInfo = $this->redis->getPlayerAdInfo($this->uid, $adRow['id'], $this->batch, ['times']);
        $rewardInfo = [];
        if($adRow['reward_type'] == self::REWARD_TYPE_REWARD && !empty($adRow['reward_detail_id'])){
            $rewardRow = Static_Data::getRewardDetailInfo($adRow['reward_detail_id']);
            $rewardInfo = tt_get_view_rewards($rewardRow['awards']);
        }
        $adRow['reward_info'] = $rewardInfo;

        return [
            'id' => $adRow['id'],
            'type' => $adRow['type'],
            'sub_type' => $adRow['sub_type'],
            'intro' => $adRow['intro'],
            'limit_num' => $adRow['limit_num'],
            'player_watch_times' => (int)$playerAdInfo['times'],
            'reward_info'=> $rewardInfo
        ];
    }

    /*
     * 获取广告信息
     */
    public function getAdRow($adId, $other=[]){
        $adRow = Static_Data::getAdRow($adId);
        if(empty($adRow['state'])){
            return [];
        }
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_AD)) {
            return [];
        }
        $rewardInfo = [];
        if($adRow['reward_type'] == self::REWARD_TYPE_REWARD && !empty($adRow['reward_detail_id'])){
            $rewardRow = Static_Data::getRewardDetailInfo($adRow['reward_detail_id']);
            $rewardInfo = tt_get_view_rewards($rewardRow['awards']);
        }
        $this->setBatch($adId, $other);
        $playerAdInfo = $this->redis->getPlayerAdInfo($this->uid, $adId, $this->batch, ['times']);
        return [
            'id' => $adRow['id'],
            'type' => $adRow['type'],
            'sub_type' => $adRow['sub_type'],
            'intro' => $adRow['intro'],
            'limit_num' => $adRow['limit_num'],
            'player_watch_times' => (int)$playerAdInfo['times'],
            'reward_info'=> $rewardInfo
        ];
    }

    /*
     * 开始观影
     */
    public function watchStart($type, $adId, $other=[]){
        $this->addLock();
        $this->setBatch($adId, $other);

        $this->checkValid($type, $adId, $other);
        $exchangeResult = [];
        $exchange = [];
        $isBuyMonthCard = M('User_MonthCard')->isBuyTypeMonthCard(Model_User_MonthCard::TYPE_ADVERTISING, Model_User_MonthCard::SUBTYPE_ADVERTISING_MONTH);
        if ($isBuyMonthCard) {
            $exchangeResult = $this->receiveReward($adId, $other, $exchange);
            $watchType = 3;
        } else {
            //观影券道具数量
            $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ADVERTISING, true);
            $hasItemNum = M('User_PlayerBag')->getItemNum($config['watch_cost_item_id']);
            if ($hasItemNum >= $config['watch_cost_ticket_num']) {
                //--1.扣除观影券
                tt_cost_to_exchange(array(array($config['watch_cost_type'], $config['watch_cost_item_id'], $config['watch_cost_ticket_num'])), $exchange);
                $exchangeResult = $this->receiveReward($adId, $other, $exchange);
                $watchType = 2;
            } else {
                $watchType = 1;
                $this->redis->savePlayerAdInfo($this->uid, $adId, $this->batch, ['create_time' => time()], $this->playerExpireTime);
            }
        }
        $this->redis->setPlayerAdDialogNum($this->uid, date('Ymd'), 1);
        return [
            'watch_type' => $watchType,    //1=观看广告 2=观影券抵扣 3=月卡
            'exchange' => $exchangeResult,
            'ad_dialog_leave_num' => $this->getLeaveNum(-1)
        ];
    }

    /*
     * 获取
     */
    private function checkValid($type, $adId, $other=[]){
        //开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_AD)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $adRow = Static_Data::getAdRow($adId);
        if(empty($adRow) || empty($adRow['state'])){
            E(Constant_Status::PARAM_ERROR);
        }
        if($adRow['type'] != $type){
            E(Constant_Status::PARAM_ERROR);
        }

        //次数限制
        $playerAdInfo = $this->redis->getPlayerAdInfo($this->uid, $adId, $this->batch, ['times']);
        if((int)$playerAdInfo['times'] >= (int)$adRow['limit_num']){
            E(Constant_Status::AD_WATCH_NUM_LIMIT);
        }
        //功能额外限制
        switch ($adRow['type']){
            case self::AD_TYPE_GREAT://超值特惠，必须前面的都领完才能看广告
                $greatId = 0;
                if(isset($other['great_id'])){
                    $greatId = (int)$other['great_id'];
                }
                M('User_ActivityGreatDiscounts')->isWatchVideo($greatId, $adRow['id']);
                break;
        }
        return $adRow;
    }

    /*
     * 领取观影奖励
     */
    public function watchFinish($type, $adId, $other=[]){
        $this->addLock();
        $this->setBatch($adId, $other);
        $this->checkValid($type, $adId, $other);

        //是否观看
        $playerAdInfo = $this->redis->getPlayerAdInfo($this->uid, $adId, $this->batch, ['times', 'create_time']);
        if(empty($playerAdInfo['create_time'])){//没有看
            E(Constant_Status::AD_NOT_WATCH);
        }
        $exchange = [];
        $exchangeResult = $this->receiveReward($adId, $other, $exchange);

        return [
            'watch_type' => 1,    //1=观看广告
            'exchange' => $exchangeResult
        ];
    }


    /**
     * [receiveReward 发放观影奖励]
     * @param $adId
     * @param $other 额外参数 ['xx_id'=>1]
     * @param $exchange
     * @return array[]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2025/10/29   15:28
     */
    private function receiveReward($adId, $other, &$exchange){
        //保存观影记录
        $this->redis->incrPlayerAdInfo($this->uid, $adId, $this->batch, 'times', 1);
        $this->redis->savePlayerAdInfo($this->uid, $adId, $this->batch, ['create_time' => time()], $this->playerExpireTime);

        $adRow = Static_Data::getAdRow($adId);

        //增加资源
        $exchangeResult = [];

        if($adRow['reward_type'] == self::REWARD_TYPE_REWARD) {
            if(!empty($other['activity_id'])) {
                $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $other['activity_id']);
                if(empty($activityInfo)) {
                    E(Constant_Status::PARAM_ERROR);
                }
                if($activityInfo['reward_end_time'] < tt_time()) {
                    E(Constant_Status::ACTIVITY_HAS_END);
                }
            }
            //发放奖励
            if(!empty($adRow['reward_detail_id'])){
                $rewardRow = Static_Data::getRewardDetailInfo($adRow['reward_detail_id']);
                if(!empty($rewardRow)){
                    tt_reward_to_exchange($rewardRow['awards'], $exchange);
                }
            }
            switch ($adRow['type']) {
                case self::AD_TYPE_ACTIVITY_FLOP://翻牌
                    $activityInfo = M('User_Activity')->checkValidActivity($other['activity_id'], Constant_Param::ACTIVITY_FLOP);
                    M('User_Activity')->triggerFlag($activityInfo['type'], $activityInfo['id'], $activityInfo['pid'], $activityInfo['group']);
                    break;
            }

        } else if($adRow['reward_type'] == self::REWARD_TYPE_NUM){
            switch ($adRow['type']){
                case self::AD_PVE_TYPE:
                    M('User_FightPve')->rewardPveTimes($adRow['reward_detail_id']);
                    break;
                case self::AD_TYPE_GREAT:
                    $greatId = 0;
                    if(isset($other['great_id'])){
                        $greatId = (int)$other['great_id'];
                    }
                    M('User_ActivityGreatDiscounts')->receiveAdReward($greatId, $adId, $adRow['reward_detail_id'], $exchange);
                    break;
                case self::AD_TYPE_OPTIONAL_GIFT:
                    $optionalId = 0;
                    if(isset($other['optional_id'])){
                        $optionalId = (int)$other['optional_id'];
                    }
                    M('User_ActivityOptionalGift')->receiveAdReward($optionalId, $adId, $adRow['reward_detail_id'], $exchange);
                    break;
                case self::AD_GIFT_DAY:
                case self::AD_GIFT_WEEK:
                case self::AD_GIFT_MONTH:
                    $activityGiftId = $other['activity_gift_id'];
                    $result = M('User_ActivityGift')->addBuyGift($activityGiftId, $this->uid, [], json_encode(array($activityGiftId=>1)));
                    $exchangeResult = $result['exchange'];
                    //更新红点
                    M('User_Flag')->triggerFlag($this->uid, 'activityGift');
                    break;
                case self::AD_TYPE_CARD_SHOP://球员限时卡包
                    M('User_CardShop')->addAdFreeNum($other['card_shop_id'], $adRow['reward_detail_id']);
                    break;
                case self::AD_TYPE_SEASON_STAGE://赛季荣耀
                    M('User_SeasonStage')->addAdFreeNum($adRow['reward_detail_id']);
                    break;
                case self::AD_TYPE_STAGE://征程
                    M('User_Stage')->addAdFreeNum($adRow['reward_detail_id']);
                    break;
                case self::AD_TYPE_REFRESH_LINEUP_BUFF://刷新阵容
                    M('User_Buff')->addAdFreeNum($adRow['reward_detail_id']);
                    break;
                case self::AD_TYPE_SOCIETY_SIGN://联盟签到
                    M('User_Society')->addAdSignFreeNum($adRow['sub_type'], $adRow['reward_detail_id']);
                    break;
                case self::AD_TYPE_WHEEL://转盘
                    $wheelId = 0;
                    if(isset($other['wheel_id'])){
                        $wheelId = (int)$other['wheel_id'];
                    }
                    M('User_Wheel')->receiveAdReward($wheelId, $adId, $adRow['reward_detail_id'], $exchange);
                    break;
                case self::AD_TYPE_COACH_CARD_SHOP://教练限时卡包
                    M('User_CoachCardShop')->addAdFreeNum($other['card_shop_id'], $adRow['reward_detail_id']);
                    break;
                case self::AD_TYPE_GIFT_TIME_LIMIT://限时礼包
                    $limitTimeId = $other['activity_gift_id'];
                    M('User_Activity')->adBuyGiftTimeLimitFinish($limitTimeId, $this->uid, $exchange);
                    break;
            }
        }

        //发奖
        if ($exchange) {
            $exchangeResult = M('User_Player')->exchange($exchange);
        }


        return $exchangeResult;
    }

    /*
     * 是否存在未观看的次数
     */
    public function unWatchNum($type, $subType=0, $other=[]){
        $num = 0;
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_AD)) {
            return $num;
        }
        $adRow = $this->getAdInfo($type, $subType, $other);
        if(!empty($adRow)){
            if((int)$adRow['limit_num'] > (int)$adRow['player_watch_times']){
                $num = 1;
            }
        }
        return $num;
    }


    /*
     * 获取剩余弹框次数
     */
    public function getLeaveNum($current=0){
        $isBuyMonthCard = M('User_MonthCard')->isBuyTypeMonthCard(Model_User_MonthCard::TYPE_ADVERTISING, Model_User_MonthCard::SUBTYPE_ADVERTISING_MONTH);
        if($isBuyMonthCard){//已买观影月卡
            return 0;
        }
        $playerDialogNum = $this->redis->getPlayerAdDialogNum($this->uid, date('Ymd'));
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ADVERTISING, true);
        if(!isset($config['dialog_num'])){
            return 0;
        }
        $leaveNum = (int)$config['dialog_num'] - $playerDialogNum + $current;
        if($leaveNum > 0){
            return $leaveNum;
        }
        return 0;
    }
}

