<?php

/**
 * @Notes: 功能通行证
 * @Interface Model_User_PassportCommon
 * @Time: 2025/9/26   17:29
 */
class Model_User_PassportCommon extends Model_User_Base {
    /** @var Model_Redis_Battle $redis */
    private $redis;

    const TYPE_PASSPORT = 1; //功能通行证

    const REWARD_STATUS_NOT_LIMIT  = 0; //不可领取
    const REWARD_STATUS_ALLOW_GAIN = 1; //可领取
    const REWARD_STATUS_HAS_GAIN   = 2; //已领取

    const TYPE_PINNACLE_SPORTS = 1;//巅峰竞技场
    const TYPE_SIMULATE        = 2;//模拟战通行证
    const TYPE_LADDER        = 3;//天梯通行证


    public function __construct() {
        parent::__construct();
        $this->redis = Redis('PassportCommon');
    }

    /**
     * @desc 获取通行证列表
     * @return array
     * @throws Exception
     */
    public function getPassportList($type) {
        $typeRow = Static_Data::getPassportCommonTypeInfo($type);
        if(empty($typeRow)){
            E(Constant_Status::PARAM_ERROR);
        }

        $passportIds = Static_Data::getPassportCommonList($type);
        if(empty($passportIds)){
            E(Constant_Status::PARAM_ERROR);
        }
        list($period, $playerHasNum) = $this->_getPlayerHasNum($this->uid, $type);
        //获取玩家通行证信息
        $playerPassportInfo = $this->redis->getPlayerPassportInfo($this->uid, $type, $period, ['buy_advance_time', 'buy_final_time']);

        //购买通行证奖励预览
        $previewRewardList = array();
        if(!empty($typeRow['advance_reward_detail_id'])) {
            $previewRewardInfo = Static_Data::getRewardDetailInfo($typeRow['advance_reward_detail_id']);
            $previewRewardList = tt_get_view_rewards($previewRewardInfo['awards']);
        }

        //购买通行证奖励预览
        $previewFinalRewardList = array();
        if(!empty($typeRow['final_reward_detail_id'])) {
            $finalRewardInfo = Static_Data::getRewardDetailInfo($typeRow['final_reward_detail_id']);
            $previewFinalRewardList = tt_get_view_rewards($finalRewardInfo['awards']);
        }

        //是否购买进阶课程
        $isBuy = !empty($playerPassportInfo['buy_advance_time']) ? 1 : 0;
        $isBuyFinal = !empty($playerPassportInfo['buy_final_time']) ? 1 : 0;

        //领取记录
        $playerReceivedList = $this->redis->pipePlayerPassportReward($this->uid, $period, $passportIds, ['free_reward_time', 'advance_reward_time', 'final_reward_time']);

        $list = array();
        foreach ($passportIds as $idx => $passportId) {
            $playerReceivedInfo = $playerReceivedList[$idx];
            $passportRow = Static_Data::getPassportCommonInfo($passportId);
            //0未完成,1可领取 2已领取
            $isAchieve = $playerHasNum >= $passportRow['star_num'] ? 1 : 0;
            $passportRow['is_has']  = $isAchieve;
            $passportRow['is_has_advance'] = $passportRow['is_has_final'] = 0;

            //免费的
            if(!empty($playerReceivedInfo['free_reward_time'])) {
                $passportRow['is_has'] = 2;
            }
            if(!empty($isBuy)) {
                $passportRow['is_has_advance'] = $isAchieve ? 1 : 0;
                if(!empty($playerReceivedInfo['advance_reward_time'])) {
                    $passportRow['is_has_advance'] = 2;
                }
            }

            if(!empty($isBuyFinal)) {
                $passportRow['is_has_final'] = $isAchieve ? 1 : 0;
                if(!empty($playerReceivedInfo['final_reward_time'])) {
                    $passportRow['is_has_final'] = 2;
                }
            }
            $rewardDetail = Static_Data::getRewardDetailInfo($passportRow['reward_detail_id']);
            $passportRow['reward_info'] = tt_get_view_rewards($rewardDetail['awards']);

            $passportRow['final_reward_info'] = $info['advance_reward_info'] = array();
            if(!empty($passportRow['advance_reward_detail_id'])) {
                $advanceRewardDetail = Static_Data::getRewardDetailInfo($passportRow['advance_reward_detail_id']);
                $passportRow['advance_reward_info'] = tt_get_view_rewards($advanceRewardDetail['awards']);
            }

            if(!empty($passportRow['final_reward_detail_id'])) {
                $advanceRewardDetail = Static_Data::getRewardDetailInfo($passportRow['final_reward_detail_id']);
                $passportRow['final_reward_info'] = tt_get_view_rewards($advanceRewardDetail['awards']);
            }

            $list[] = $passportRow;
        }


        return array(
            'list'                      => $list,
            'is_advance'                => $isBuy,
            'is_final'                  => $isBuyFinal,
            'star_num'                  => $playerHasNum,
            'advance_price'             => M("User_Payment")->getInitPrice($typeRow['advance_price']),
            'final_price'               => M("User_Payment")->getInitPrice($typeRow['final_price']),
            'preview_reward_list'       => $previewRewardList,
            'preview_final_reward_list' => $previewFinalRewardList,
            'end_time'                  => $this->getEndTime($type,$period),
        );
    }

    public function getEndTime($type, $period = '') {
        if($type == self::TYPE_LADDER) {
            return strtotime($period . ' +14 days') -1;
        }
        return strtotime($period) + 7 * 86400 - 1;
    }

    /**
     * @desc 领取通行证奖励
     * @return array[]
     * @throws Exception
     */
    public function receivePassportReward($type) {
        $this->addLock();

        $typeRow = Static_Data::getPassportCommonTypeInfo($type);
        if(empty($typeRow)){
            E(Constant_Status::PARAM_ERROR);
        }

        //获取通行证奖励列表
        $passportIds = Static_Data::getPassportCommonList($type);
        if(empty($passportIds)){
            E(Constant_Status::PARAM_ERROR);
        }

        list($period, $playerHasNum) = $this->_getPlayerHasNum($this->uid, $type);
        $weekExpireTime = strtotime($period) + 8 * 86400 - 1;
        //获取玩家通行证信息
        $playerPassportInfo = $this->redis->getPlayerPassportInfo($this->uid, $type, $period, ['buy_advance_time', 'buy_final_time']);

        //是否购买特训课程
        $isBuy = !empty($playerPassportInfo['buy_advance_time']) ? 1 : 0;
        $isBuyFinal = !empty($playerPassportInfo['buy_final_time']) ? 1 : 0;

        //领取记录
        $playerReceivedList = $this->redis->pipePlayerPassportReward($this->uid, $period, $passportIds, ['free_reward_time', 'advance_reward_time', 'final_reward_time']);

        $exchange = array();
        $nowTime = tt_time();
        foreach ($passportIds as $idx => $passportId) {
            $passportRow = Static_Data::getPassportCommonInfo($passportId);
            if($playerHasNum < $passportRow['star_num']) {
                continue;
            }
            $data = [];
            //获取玩家领取等级奖励列表
            $playerReceivedInfo = $playerReceivedList[$idx];
            if(empty($playerReceivedInfo['free_reward_time'])) {
                $rewardDetail = Static_Data::getRewardDetailInfo($passportRow['reward_detail_id']);
                tt_reward_to_exchange($rewardDetail['awards'], $exchange);
                $data['free_reward_time'] = $nowTime;
            }

            if(!empty($isBuy) && empty($playerReceivedInfo['advance_reward_time'])) {
                $advanceRewardDetail = Static_Data::getRewardDetailInfo($passportRow['advance_reward_detail_id']);
                tt_reward_to_exchange($advanceRewardDetail['awards'], $exchange);
                $data['advance_reward_time'] = $nowTime;
            }

            if(!empty($isBuyFinal) && empty($playerReceivedInfo['final_reward_time'])) {
                $advanceRewardDetail = Static_Data::getRewardDetailInfo($passportRow['final_reward_detail_id']);
                tt_reward_to_exchange($advanceRewardDetail['awards'], $exchange);
                $data['final_reward_time'] = $nowTime;
            }

            //添加玩家领取记录
            if (!empty($data)){
                $this->redis->setPlayerPassportRewardInfo($this->uid, $period, $passportId, $data, $this->playerExpireTime);
            }
        }

        $exchangeResult = array();
        if(!empty($exchange)) {
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        //更新红点
        if(!empty($typeRow['red_func'])){
            M('User_Flag')->triggerFlag($this->uid, $typeRow['red_func']);
        }
        return array(
            'exchange' => $exchangeResult
        );
    }

    /**
     * 购买进阶闯关通行证
     * @param $buyType 1 第一档 2第二档
     * @param $extra
     * @return mixed
     * @throws Exception
     */
    public function buyPassport($type, $buyType, $extra){
        //添加防并发锁
        $this->addLock();

        $typeRow = Static_Data::getPassportCommonTypeInfo($type);

        $period = $this->getPeriod($type);
        //获取玩家血战到底通行证信息
        $playerPassportInfo = $this->redis->getPlayerPassportInfo($this->uid, $type, $period, ['star_num','buy_advance_time', 'buy_final_time']);
        $playerPassportInfo['star_num'] = !empty($playerPassportInfo['star_num']) ? $playerPassportInfo['star_num'] : 0;

        if($buyType == 1) {
            $price = $typeRow['advance_price'];
            //当期只能购买一次
            if(!empty($playerPassportInfo['buy_advance_time'])){
                E(Constant_Status::ACTIVE_ONLY_BUY_ONE);
            }
        } else {
            $price = $typeRow['final_price']??0;
            //当期只能购买一次
            if(!empty($playerPassportInfo['buy_final_time'])){
                E(Constant_Status::ACTIVE_ONLY_BUY_ONE);
            }
        }
        if (empty($price)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $args = array_merge($extra, array(
            'type'       => Constant_Param::EXCHANGE_PASSPORT_COMMON,
            'type_id'    => $buyType,//1=普通 2终极
            'payment_id' => $type,
            'num'        => $price,
            'name'       => '购买'.$typeRow['title'],
        ));

        $exchange = array();
        M("User_Payment")->setArgs($args);
        list($payOk, $result) = M('User_Player')->pay($exchange);
        return $result;
    }

    /**
     * @desc 购买通行证发货
     * @param $type
     * @param array $exchange
     * @return array
     */
    public function finishBuyPassport($subType, $type, $exchange = array()) {
        $nowTime = tt_time();
        $period = $this->getPeriod($type);
        //设置玩家活动关卡信息
        if($subType == 1) {
            $upDate = array('buy_advance_time' => $nowTime);
        } else {
            $upDate = array('buy_final_time' => $nowTime);
        }

        $this->redis->setPlayerPassportInfo($this->uid, $type, $period, $upDate, $this->playerExpireTime);
        $exchangeResult = [];
        //发放奖励
        if($exchange){
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        return [
            'exchange' => $exchangeResult,
        ];
    }

    public function getPeriod($type) {
        if($type == self::TYPE_LADDER) {
            $currentLadderSeason = M('User_Ladder')->getLadderSeason();
            return $currentLadderSeason ? $currentLadderSeason['period'] : 0;
        }
        return tt_monday_date_format();
    }
    /*
     * 红点
     */
    public function getRed($type){
        $typeRow = Static_Data::getPassportCommonTypeInfo($type);
        if(empty($typeRow)){
            return 0;
        }

        //获取通行证奖励列表
        $passportIds = Static_Data::getPassportCommonList($type);
        if(empty($passportIds)){
            return 0;
        }
        
        $period = $this->getPeriod($type);
        
        //获取玩家通行证信息
        $playerPassportInfo = $this->redis->getPlayerPassportInfo($this->uid, $type, $period, ['buy_advance_time', 'buy_final_time']);
        list(, $playerHasNum) = $this->_getPlayerHasNum($this->uid, $type);
        //是否购买特训课程
        $isBuy = !empty($playerPassportInfo['buy_advance_time']) ? 1 : 0;
        $isBuyFinal = !empty($playerPassportInfo['buy_final_time']) ? 1 : 0;

        //领取记录
        $playerReceivedList = $this->redis->pipePlayerPassportReward($this->uid, $period, $passportIds, ['free_reward_time', 'advance_reward_time', 'final_reward_time']);

        foreach ($passportIds as $idx => $passportId) {
            $passportRow = Static_Data::getPassportCommonInfo($passportId);
            if($playerHasNum < $passportRow['star_num']) {
                continue;
            }
            //获取玩家领取等级奖励列表
            $playerReceivedInfo = $playerReceivedList[$idx];
            if(empty($playerReceivedInfo['free_reward_time'])) {
                return 1;
            }

            if(!empty($isBuy) && empty($playerReceivedInfo['advance_reward_time'])) {
                return 1;
            }

            if(!empty($isBuyFinal) && empty($playerReceivedInfo['final_reward_time'])) {
                return 1;
            }
        }
        return 0;
    }

    /**
     * @desc 获取玩家已有数量
     * @param $playerId
     * @param $type int 类型
     * @return int
     */
    private function _getPlayerHasNum($playerId, $type)
    {
        $period = 0;
        $hasNum = 0;
        switch ($type) {
            case self::TYPE_PINNACLE_SPORTS://巅峰竞技场次数
                $period = tt_monday_date_format();
                $dayList = [];
                for($i=0; $i<7; $i++){
                    $dayList[] = date('Ymd', strtotime($period)+(86400*$i));
                }

                $playerPinnacleList = Redis('PinnacleSports')->pipePlayerPinnacleSportsInfo($playerId, $dayList, ['fight_num']);
                $hasNum =  array_sum(array_column($playerPinnacleList, 'fight_num'));
                break;
            case self::TYPE_SIMULATE://模拟战匹配次数
                $period = tt_monday_date_format();
                $playerSimulateInfo = Redis('Simulate')->getPlayerSimulateMateInfo($playerId, $period, ['mate_num']);
                $hasNum = (int)$playerSimulateInfo['mate_num'];
                break;
            case self::TYPE_LADDER://天梯挑战次数
                $currentLadderSeason = M('User_Ladder')->getLadderSeason();
                $period = $currentLadderSeason ? $currentLadderSeason['period'] : 0;
                $playerLadderInfo = Redis('Ladder')->getPlayerLadderBatch(Constant_Param::RANK_REWARD_TYPE_LADDER_SEASON, $playerId, $period, ['challenge_times']);
                $hasNum = (int)$playerLadderInfo['challenge_times'];
                break;
        }

        return [$period, $hasNum];
    }
}