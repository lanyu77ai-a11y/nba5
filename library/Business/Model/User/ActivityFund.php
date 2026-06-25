<?php
class Model_User_ActivityFund extends Model_User_Base {
    private $redis;

    public function __construct(){
        parent::__construct();
        $this->period = tt_monday_date_format();
        $this->redis = Redis('ActivityFund');
    }
    /**
     * 获取基金奖励列表
     * @param $activityId
     * @param $type
     * @return int|mixed
     * @throws Exception
     */
    public function getFundRewardList($activityId, $type) {
        $activityInfo = Static_Data::getActivityInfo($activityId);
        if(empty($activityInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        if($activityInfo['show_time'] > $nowTime) {
            if(empty(M('User_Player')->isSeer())) {
                E(Constant_Status::ACTIVITY_NOT_BEGIN);
            }
        }
        if($activityInfo['reward_end_time'] < $nowTime) {
            E(Constant_Status::ACTIVITY_HAS_END);
        }
        //获取战力和段位
        $playerSeasonInfo = Redis('Season')->getPlayerSeasonInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON, array('max_ability', 'max_level'));
        if(empty($playerSeasonInfo['max_level'])){
            $playerSeasonInfo['max_level'] = 1;
        }
        //关卡
        $playerStageInfo = Redis('Stage')->getPlayerStageInfo($this->uid, array('last_chapter_id'));

        $playerFundTypeList = Static_Data::getFundRewardList($type);
        $clickAbilityNum = 0;
        $clickLevelNum = 0;
        $clickPLayerLevelNum = 0;

        $currentAbilityNUm = 0;
        $currentLevelNUm = 0;
        $currentPlayerLevelNUm = 0;

        $conditionTypeList = array();
        foreach ($playerFundTypeList as $index => &$rewardInfo) {
            $fundReceived = $this->redis->getPlayerFundReceived($activityId, $type, $rewardInfo['condition_type'], $rewardInfo['num'], $this->uid);
            $rewardInfo['can_receive'] = 0;
            $rewardInfo['is_received'] = 0;

            if($rewardInfo['condition_type'] == 1) {
                if(!empty($playerSeasonInfo['max_ability']) && $playerSeasonInfo['max_ability'] >= $rewardInfo['num']) {
                    $rewardInfo['can_receive'] = 1;
                    //获取最大值存入redis与玩家绑定，用于升战力或段位的一次性红点
                    $clickAbilityNum = $playerSeasonInfo['max_ability'];
                    $currentAbilityNUm = isset($playerFundTypeList[$index + 1]) && $playerFundTypeList[$index + 1]['condition_type'] == 1 ? $playerFundTypeList[$index + 1]['num'] : 0;
                }
                $conditionTypeList[$rewardInfo['condition_type']] = array(
                    'click_num'=>$clickAbilityNum,
                    'curr_num'=>$currentAbilityNUm,
                );
            } else if($rewardInfo['condition_type'] == 2){
                $rewardInfo['level'] =  Static_Data::getSeasonLevelInfo($rewardInfo['num']);
                if(!empty($playerSeasonInfo['max_level']) && $playerSeasonInfo['max_level'] >= $rewardInfo['num']) {
                    $rewardInfo['can_receive'] = 1;
                    //获取最大值存入redis与玩家绑定，用于升战力或段位的一次性红点
                    $clickLevelNum = $playerSeasonInfo['max_level'];
                    $currentLevelNUm = isset($playerFundTypeList[$index + 1]) ? $playerFundTypeList[$index + 1]['num'] : 0;
                }
                $conditionTypeList[$rewardInfo['condition_type']] = array(
                    'click_num'=>$clickLevelNum,
                    'curr_num'=>$currentLevelNUm,
                );
            }else if($rewardInfo['condition_type'] == 3){
                // 通过的主线关卡章节
                if(!empty($playerStageInfo['last_chapter_id']) && $playerStageInfo['last_chapter_id'] >= $rewardInfo['num']) {
                    $rewardInfo['can_receive'] = 1;
                    //获取最大值存入redis与玩家绑定，用于升战力或段位的一次性红点
                    $clickLevelNum = $playerStageInfo['last_chapter_id'];
                    $currentLevelNUm = isset($playerFundTypeList[$index + 1]) ? $playerFundTypeList[$index + 1]['num'] : 0;
                }
                $conditionTypeList[$rewardInfo['condition_type']] = array(
                    'click_num'=>$clickLevelNum,
                    'curr_num'=>$currentLevelNUm,
                );
            }
            if(!empty($fundReceived)) {
                $rewardInfo['is_received'] = 1;
            }
            $rewardInfo['reward_detail'] = tt_get_view_rewards(Static_Data::getRewardDetailInfo($rewardInfo['reward_detail_id'])['awards']);
            //设置玩家未购买基金战力段位
            //$this->redis->setClickFundNum($activityId, $type, $conditionTypeList[$rewardInfo['condition_type']], $this->uid, $rewardInfo['condition_type'], $this->playerExpireTime);
        }

        Redis('Flag')->setPlayerFlagTime($this->uid, ['activity_fund_view_time' => $nowTime], $this->playerExpireTime);
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'activityFund', array('fund_type' => $type));
        $result = array(
            'list'=>$playerFundTypeList,
        );
        return $result;
    }

    /**
     * 领取基金奖励
     * $param   $type   int 基金类型
     * $param   $activityId   int 活动ID
     * $param   conditionType  int 奖励对应的类型 1：最高战力；2 段位
     * $param   $num    int 奖励领取的条件
     */
    public function receivedFundReward($activityId, $type, $conditionType, $num) {
        $this->addLock();
        $activityInfo = Static_Data::getActivityInfo($activityId);
        if(empty($activityInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        if($activityInfo['show_time'] > $nowTime) {
            if(empty(M('User_Player')->isSeer())) {
                E(Constant_Status::ACTIVITY_NOT_BEGIN);
            }
        }
        if($activityInfo['reward_end_time'] < $nowTime) {
            E(Constant_Status::ACTIVITY_HAS_END);
        }
        $isBuyed = $this->redis->getPlayerFund($this->uid, $activityId, $type);
        if(empty($isBuyed)) {
            E(Constant_Status::ACTIVITY_REWARD_NOT_FINISH);
        }

        //获取战力和段位
        //获取战力和段位
        $playerSeasonInfo = Redis('Season')->getPlayerSeasonInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON, array('max_ability', 'max_level'));
        if(empty($playerSeasonInfo['max_ability'])){
            $playerSeasonInfo['max_ability'] = 0;
        }
        if(empty($playerSeasonInfo['max_level'])){
            $playerSeasonInfo['max_level'] = 1;
        }
        //关卡
        $playerStageInfo = Redis('Stage')->getPlayerStageInfo($this->uid, array('last_chapter_id'));
        if(empty($playerStageInfo['last_chapter_id'])){
            $playerStageInfo['last_chapter_id'] = 0;
        }
        if($conditionType == 1) {
            if($playerSeasonInfo['max_ability'] < $num) {
                E(Constant_Status::ACTIVITY_NOT_ENOUGH);
            }
        } else if($conditionType == 2){
            if($playerSeasonInfo['max_level'] < $num) {
                E(Constant_Status::ACTIVITY_NOT_ENOUGH);
            }
        }else if($conditionType == 3){
            if($playerStageInfo['last_chapter_id'] < $num) {
                E(Constant_Status::ACTIVITY_NOT_ENOUGH);
            }
        }else{
            E(Constant_Status::PARAM_ERROR);
        }
        //已领取
        $fundReceived = $this->redis->getPlayerFundReceived($activityId, $type, $conditionType, $num, $this->uid);
        if(!empty($fundReceived)) {
            E(Constant_Status::ACTIVITY_REWARD_RECEIVED);
        }
        $playerFundTypeList = Static_Data::getFundRewardList($type);
        $rewardDetailId = 0;
        foreach($playerFundTypeList as $playerFundInfo) {
            if($playerFundInfo['condition_type'] == $conditionType && $playerFundInfo['num'] == $num) {
                $rewardDetailId = $playerFundInfo['reward_detail_id'];
                break;
            }
        }
        if(empty($rewardDetailId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $fundRewardInfo = Static_Data::getRewardDetailInfo($rewardDetailId);
        //活动统计
        M('Common_Tracer')->setArgs(array(4 => $activityId));
        $exchange = array();
        tt_reward_to_exchange($fundRewardInfo['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        //将领取记录存入redis
        $this->redis->addPlayerFundReviced($activityId, $type, $conditionType, $num , $this->uid, $this->playerExpireTime);
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'activityFund');
        $result = array(
            'exchange'=>$exchangeResult,
        );
        return $result;
    }

    /**
     * 购买成长基金
     * @param  $activityId  int  活动ID
     * @param   $type   int 基金类型
     * @return array|int
     * @throws Exception
     */
    public function byActivityFund($activityId, $type, $extra = array()) {
        $this->addLock();
        $activityInfo = Static_Data::getActivityInfo($activityId);
        $fundTypeList = Static_Data::getFundList();
        if(empty($fundTypeList) || !isset($fundTypeList[$type])){
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        if($activityInfo['show_time'] > $nowTime) {
            if(empty(M('User_Player')->isSeer())) {
                E(Constant_Status::ACTIVITY_NOT_BEGIN);
            }
        }
        if($activityInfo['reward_end_time'] < $nowTime) {
            E(Constant_Status::ACTIVITY_HAS_END);
        }
        $isBuyed = $this->redis->getPlayerFund($this->uid, $activityId, $type);
        //判断是否已经购买该基金
        if(!empty($isBuyed)) {
            E(Constant_Status::ACTIVITY_FUND_BUY_ONLY_ONCE);
        }
        //人民币购买
        $args = array_merge(array(
            'type' => Constant_Param::EXCHANGE_TO_FUND,
            'payment_id' => $type,
            'type_id' => $activityId,
            'num' => $fundTypeList[$type]['cost_num'],
            'name' => $fundTypeList[$type]['title'],
            'extra' => $type,
        ), $extra);
        $exchange = array();
        M("User_Payment")->setArgs($args);
        list($payOk, $result) = M('User_Player')->pay($exchange);
        return $result;
    }

    /**
     * 完成购买成长基金
     * @param $activityId
     * @param $type
     * @param array $exchange
     * @return array|int
     * @throws Exception
     */
    public function finishPlayerFund($activityId, $type, $exchange = array()){
        $activityInfo = Static_Data::getActivityInfo($activityId);
        if(empty($activityInfo) || empty($activityInfo['state'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $fundTypeList = Static_Data::getFundList();
        if(empty($fundTypeList) || !isset($fundTypeList[$type])){
            E(Constant_Status::PARAM_ERROR);
        }
        $isBuyed = $this->redis->getPlayerFund($this->uid, $activityId, $type);
        //判断是否已经后买该基金
        if(!empty($isBuyed)) {
            E(Constant_Status::ACTIVITY_FUND_BUY_ONLY_ONCE);
        }
        //购买基金成功，发送奖励
        $fundRewardInfo = Static_Data::getRewardDetailInfo($fundTypeList[$type]['reward_detail_id']);
        tt_reward_to_exchange($fundRewardInfo['awards'], $exchange);
        $exchangeResult = array();
        if($exchange){
            M('Common_Tracer')->setArgs(array(4 => $type, 3 => Constant_Param::EXCHANGE_TO_FUND));
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        //将购买的基金存到redis
        $this->redis->setPlayerFund($activityId, $type , $this->uid, $this->playerExpireTime);
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'activityFund');
        $result = array(
            'exchange' => $exchangeResult
        );
        return $result;
    }

    /**
     * 获取基金列表
     * @param $activityId
     * @return array|int
     * @throws Exception
     */
    public function getActivityFundList($activityId) {
        $activityInfo = Static_Data::getActivityInfo($activityId);
        if(empty($activityInfo['state'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $fundTypeList = Static_Data::getFundList();
        if(empty($fundTypeList)){
            E(Constant_Status::PARAM_ERROR);
        }
        $nowtTime = tt_time();
        if($activityInfo['show_time'] > $nowtTime) {
            if(empty(M('User_Player')->isSeer())) {
                E(Constant_Status::ACTIVITY_NOT_BEGIN);
            }
        }
        if($activityInfo['reward_end_time'] < $nowtTime) {
            E(Constant_Status::ACTIVITY_HAS_END);
        }
        //获取战力和段位
        $playerSeasonInfo = Redis('Season')->getPlayerSeasonInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON, array('max_ability', 'max_level'));
        if(empty($playerSeasonInfo['max_ability'])){
            $playerSeasonInfo['max_ability'] = 0;
        }
        if(empty($playerSeasonInfo['max_level'])){
            $playerSeasonInfo['max_level'] = 1;
        }
        //关卡
        $playerStageInfo = Redis('Stage')->getPlayerStageInfo($this->uid, array('last_chapter_id'));
        if(empty($playerStageInfo['last_chapter_id'])){
            $playerStageInfo['last_chapter_id'] = 0;
        }
        $list = array();
        foreach ($fundTypeList as $typeId => $typeInfo) {
            $costNum = M('User_Payment')->getInitPrice($typeInfo['cost_num']);
            $playerFundTypeList = array(
                'reward_detail' => tt_get_view_rewards(Static_Data::getRewardDetailInfo($typeInfo['reward_detail_id'])['awards']),
                'type_id' => $typeId,
                'is_buy' => 0,
                'can_buy' => 1,
                'cost_num' => $costNum,
                'fund_num' => $typeInfo['name'],
                'fund_title' => $typeInfo['title'],
                'fund_red' => 0
            );
            $isBuyed = $this->redis->getPlayerFund($this->uid, $activityId , $typeId);

            if(!empty($isBuyed)) {
                $playerFundTypeList['is_buy'] = 1;
            }

            //未领取奖励增加红点
            $fundRewardList = Static_Data::getFundRewardList($typeId);
            foreach ($fundRewardList as $rewardInfo) {
                $fundReceived = $this->redis->getPlayerFundReceived($activityId, $typeId, $rewardInfo['condition_type'], $rewardInfo['num'],$this->uid);
                $conditionValue = 0;
                if($rewardInfo['condition_type'] == 1) {
                    $conditionValue = $playerSeasonInfo['max_ability'];
                }else if($rewardInfo['condition_type'] == 2) {
                    $conditionValue = $playerSeasonInfo['max_level'];

                }else if($rewardInfo['condition_type'] == 3) {
                    $conditionValue = $playerStageInfo['last_chapter_id'];
                }else{
                    E(Constant_Status::CONFIG_ERROR);
                }
                if(!empty($isBuyed)) {
                    if($conditionValue >= $rewardInfo['num'] && empty($fundReceived)) {
                        $playerFundTypeList['fund_red'] = 1;
                    }
                }
            }
            $list[$typeInfo['fund_type']][] = $playerFundTypeList;
        }
        $result = array(
            'list'=>$list,
        );
        return $result;
    }

    /**
     * @desc 更新基金红点（已购买，并且有奖励达成 并且未领取 ++）
     * @return array
     * @throws Exception
     */
    public function queueUpdateFlag($data){
        $result = array();
        $viewFund = 0;
        $fundActivityInfo = M('User_Activity')->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_TYPE_FUND);
        if(!empty($fundActivityInfo['id'])){
            $activityId = $fundActivityInfo['id'];

            $playerFlagTimeInfo = Redis('Flag')->getPlayerFlagTime($this->uid, ['activity_fund_view_time']);
            if(empty($playerFlagTimeInfo['activity_fund_view_time'])){
                $viewFund = 1;//一次性红点
            }

            //获取战力和段位
            $playerSeasonInfo = Redis('Season')->getPlayerSeasonInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON, array('max_ability', 'max_level'));
            //关卡
            $playerStageInfo = Redis('Stage')->getPlayerStageInfo($this->uid, array('last_chapter_id'));
            $fundTypeList = Static_Data::getFundList();
            $currentType = $data['fund_type'] ?? 0;
            foreach ($fundTypeList as $typeId => $typeInfo){
                $result[$typeId] = 0;
                $isBuyed = $this->redis->getPlayerFund($this->uid, $activityId, $typeId);
                //未购买
                if(!$isBuyed){
                    continue;
                }
                $fundRewardList = Static_Data::getFundRewardList($typeId);
                foreach ($fundRewardList as $rewardInfo) {
                    $fundReceived = $this->redis->getPlayerFundReceived($activityId, $typeId, $rewardInfo['condition_type'], $rewardInfo['num'], $this->uid);
                    if($rewardInfo['condition_type'] == 1) {
                        $conditionValue = !empty($playerSeasonInfo['max_ability'])?$playerSeasonInfo['max_ability']:0;
                    }else if($rewardInfo['condition_type'] == 2) {
                        $conditionValue = !empty($playerSeasonInfo['max_level'])?$playerSeasonInfo['max_level']:1;
                    }else if($rewardInfo['condition_type'] == 3) {
                        $conditionValue = !empty($playerStageInfo['last_chapter_id'])?$playerStageInfo['last_chapter_id']:0;
                    }else{
                        continue;
                    }
                    if($conditionValue && $conditionValue >= $rewardInfo['num'] && empty($fundReceived)) {
                        $result[$typeId] =  1;
                        break;
                    }
                }
            }
        }
        //更新基金红点
        M('User_Flag')->setPlayerFlag(['activity_fund' => $result]);
        Redis()->commitMulti();
        return array(
            'activity_fund' => $result,
            'activity_fund_view' => $viewFund
        );
    }
}
