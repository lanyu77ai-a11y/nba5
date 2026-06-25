<?php
//商业&&风险投资活动
class Model_User_ActivityInvest extends Model_User_Base{
    private $redis;

    //商业投资
    const INVEST_TYPE_BUSINESS = 1;
    //风险投资
    const INVEST_TYPE_RISK = 2;

    public function __construct(){
        parent::__construct();
        $this->redis = Redis('ActivityInvest');
    }

    /**
     * 商业投资
     */
    public function businessIndex($activityId){
        $selectDay = $this->getPlayerInvestDay($activityId);
        if(empty($selectDay)){
            E(Constant_Status::PARAM_ERROR);
        }
        $staticDay = Static_Data::getActivityInvest($activityId, self::INVEST_TYPE_BUSINESS, $selectDay);
        if(empty($staticDay['state'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $nowTime = tt_time();
        $selectDayInfo = $this->redis->getPlayerActivityTypeInvest($this->uid, $activityId, self::INVEST_TYPE_BUSINESS, $selectDay);
        if(empty($selectDayInfo)){
            $selectDayInfo = array(
                'num'=>$selectDay,
                'buy_time'=>0,
                'reward_time'=>0,
            );
        }
        $staticActivity = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        $activityInfo = array();
        foreach (array('id','start_time','end_time','title','type','image_bg', 'image','content') as $field){
            $activityInfo[$field] = $staticActivity[$field];
        }
        $staticReward = Static_Data::getRewardDetailInfo($staticDay['reward']);
        $activityInfo['reward_info'] = tt_get_view_rewards($staticReward['awards']);
        $activityInfo['cost_type'] = $staticDay['cost_type'];
        $activityInfo['cost_num'] = $staticDay['cost_num'];
        $activityInfo['player_num'] = $selectDay;
        $activityInfo['player_buy_time'] = !empty($selectDayInfo['buy_time'])?$selectDayInfo['buy_time']:0;
        $activityInfo['player_reward_time'] = !empty($selectDayInfo['reward_time'])?$selectDayInfo['reward_time']:0;
        $activityInfo['player_state'] = 0;
        if(!empty($selectDayInfo['buy_time'])){
            $activityInfo['reward_start_time'] = strtotime(date("Ymd", $selectDayInfo['buy_time'])) + 86400;
            if(empty($selectDayInfo['reward_time'])){
                if($nowTime < $activityInfo['reward_start_time']){
                    $activityInfo['player_state'] = 1;
                }else{
                    $activityInfo['player_state'] = 2;
                }
            }else{
                $activityInfo['player_state'] = 3;
            }
        }
        return $activityInfo;
    }

    /**
     * 获取玩家当前天数
     * @param $activityId
     * @return int
     * @throws Exception
     */
    public function getPlayerInvestDay($activityId){
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_INVEST){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        M("User_Activity")->checkValidServerActivity($activityInfo);

        $maxDay = Static_Data::getActivityInvestMaxDay($activityId, self::INVEST_TYPE_BUSINESS);
        if(empty($maxDay)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $currDay = ceil(($nowTime - $activityInfo['start_time'])/86400);
        if($currDay > $maxDay){
            $currDay = $maxDay;
        }
        $selectDay = 0;
        //买完第一个才能看到第二个，一天只能买一个
        for($checkDay = 1; $checkDay <= $currDay; $checkDay ++){
            $playerDayInfo = $this->redis->getPlayerActivityTypeInvest($this->uid, $activityId, self::INVEST_TYPE_BUSINESS, $checkDay);
            if(empty($playerDayInfo['buy_time']) || empty($playerDayInfo['reward_time']) || $checkDay == $currDay){
                $selectDay = $checkDay;
                break;
            }
        }
        return $selectDay;
    }

    /**
     * 商业投资
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function buyBusiness($activityId){
        $this->addLock();
        $nowTime = tt_time();
        $selectDay = $this->getPlayerInvestDay($activityId);
        if(empty($selectDay)){
            E(Constant_Status::PARAM_ERROR);
        }
        $selectDayInfo = $this->redis->getPlayerActivityTypeInvest($this->uid, $activityId, self::INVEST_TYPE_BUSINESS, $selectDay);
        if(!empty($selectDayInfo['buy_time']) || !empty($selectDayInfo['reward_time'])){
            E(Constant_Status::ACTIVITY_BUSINESS_BUYED);
        }
        $staticDay = Static_Data::getActivityInvest($activityId, self::INVEST_TYPE_BUSINESS, $selectDay);
        if(empty($staticDay['state'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        //活动最后一天不能投资
        $todayTime = strtotime(date("Ymd"));
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        $activityLastDayTime = strtotime(date("Ymd", $activityInfo['reward_end_time']));
        if($todayTime >= $activityLastDayTime){
            E(Constant_Status::ACTIVITY_BUSINESS_BUY_END);
        }
        $exchange = array();
        tt_cost_to_exchange(array(array($staticDay["cost_type"], 0, $staticDay["cost_num"])), $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        $this->redis->setPlayerActivityTypeInvest($this->uid, $activityId, self::INVEST_TYPE_BUSINESS, $selectDay, array('buy_time'=>$nowTime), $this->playerExpireTime);
        $result = array(
            'exchange' => $exchangeResult,
            'day'=>$selectDay,
        );
        return $result;
    }

    /**
     * 商业投资领奖
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function rewardBusiness($activityId){
        $this->addLock();
        $nowTime = tt_time();
        $maxDay = Static_Data::getActivityInvestMaxDay($activityId, self::INVEST_TYPE_BUSINESS);
        if(empty($maxDay)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $selectDay = $this->getPlayerInvestDay($activityId);
        if(empty($selectDay)){
            E(Constant_Status::PARAM_ERROR);
        }
        $selectDayInfo = $this->redis->getPlayerActivityTypeInvest($this->uid, $activityId, self::INVEST_TYPE_BUSINESS, $selectDay);
        if(empty($selectDayInfo['buy_time']) || !empty($selectDayInfo['reward_time'])){
            E(Constant_Status::ACTIVITY_BUSINESS_BUYED);
        }
        $buyDate = date("Ymd", $selectDayInfo['buy_time']);
        //未到领奖开始时间(购买第二天才能领奖)
        if($nowTime < strtotime($buyDate) + 86400){
            E(Constant_Status::ACTIVITY_BUSINESS_REWARD_NOT_BEGIN);
        }
        $staticDay = Static_Data::getActivityInvest($activityId, self::INVEST_TYPE_BUSINESS, $selectDay);
        if(empty($staticDay['state'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $exchange = array();
        $rewardDetail = Static_Data::getRewardDetailInfo($staticDay['reward']);
        tt_reward_to_exchange($rewardDetail['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        $this->redis->setPlayerActivityTypeInvest($this->uid, $activityId, self::INVEST_TYPE_BUSINESS, $selectDay, array('reward_time'=>$nowTime), $this->playerExpireTime);
        //活动红点重置
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        M('User_Activity')->triggerFlag($activityInfo['type'], $activityInfo['id'], $activityInfo['pid'], $activityInfo['group']);
        $result = array(
            'exchange' => $exchangeResult,
            'day'=>$selectDay,
        );
        return $result;
    }

    /**
     * 商业投资领奖红点
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function rewardBusinessFlag($activityId){
        $nowTime = tt_time();
        $maxDay = Static_Data::getActivityInvestMaxDay($activityId, self::INVEST_TYPE_BUSINESS);
        if(empty($maxDay)){
            return 0;
        }
        $selectDay = $this->getPlayerInvestDay($activityId);
        if(empty($selectDay)){
            return 0;
        }
        $selectDayInfo = $this->redis->getPlayerActivityTypeInvest($this->uid, $activityId, self::INVEST_TYPE_BUSINESS, $selectDay);
        if(empty($selectDayInfo['buy_time']) || !empty($selectDayInfo['reward_time'])){
            return 0;
        }
        $buyDate = date("Ymd", $selectDayInfo['buy_time']);
        //未到领奖开始时间(购买第二天才能领奖)
        if($nowTime < strtotime($buyDate) + 86400){
            return 0;
        }
        $staticDay = Static_Data::getActivityInvest($activityId, self::INVEST_TYPE_BUSINESS, $selectDay);
        if(empty($staticDay['state'])){
            return 0;
        }
        return 1;
    }

    /**
     * 风险投资首页
     */
    public function rishIndex($activityId){
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_INVEST){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        M("User_Activity")->checkValidServerActivity($activityInfo);
        $rowList = Static_Data::getActivityInvestList($activityId, self::INVEST_TYPE_RISK);
        if(empty($rowList)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $multipleList = array();
        foreach ($rowList as $rowNum){
            $staticNum = Static_Data::getActivityInvest($activityId, self::INVEST_TYPE_RISK, $rowNum);
            if(empty($staticNum['state'])){
                continue;
            }
            $staticReward = Static_Data::getRewardDetailInfo($staticNum['reward']);
            $rewardList = json_decode($staticNum['reward_num'], true);
            //正序
            ksort($rewardList);
            $numList = array_keys($rewardList);
            $min = $numList[0];
            $max = $numList[count($numList) -1];
            $costItem = array();
            $hasItemNum = 0;
            if($staticNum['cost_type'] == Constant_Param::AWARD_TYPE_ITEM){
                $staticItem = Static_Data::getItemInfo($staticNum['cost_item_id']);
                $hasItemNum = M('User_PlayerBag')->getItemNum($staticNum['cost_item_id']);
                $costItem =  tt_get_item_info($staticItem);
            }
            $multipleList[$rowNum] = array(
                'min'=>$min,
                'max'=>$max,
                'num'=>$rowNum,
                'reward'=>tt_get_view_rewards($staticReward['awards']),
                'cost_type'=>$staticNum['cost_type'],
                'cost_item'=>$costItem,
                'cost_num'=>$staticNum['cost_num'],
                'has_item'=>$hasItemNum,
            );
        }
        //正序
        ksort($multipleList);
        $activityInfo['multiple_list'] = $multipleList;
        $argList = !empty($activityInfo['arg'])?json_decode($activityInfo['arg'], true):array();
        $activityInfo['gift_activity_id'] = 0;
        $activityInfo['gift_type'] = 0;
        $activityInfo['gift_type_list'] = array();
        if(!empty($argList['gift_activity_id'])){
            foreach ($argList['gift_activity_id'] as $giftActivityId){
                $giftActivity = Static_Data::getServerActivityInfo($this->serverId, $giftActivityId);
                if(!empty($giftActivity['state']) && $nowTime >= $giftActivity['start_time'] && $nowTime < $giftActivity['end_time']){
                    $activityInfo['gift_activity_id'] = $giftActivityId;
                    $activityInfo['gift_type'] = !empty($argList['gift_type'])?$argList['gift_type']:0;
                    $giftActivityArg = !empty($giftActivity['arg'])?json_decode($giftActivity['arg'], true):array();
                    $activityInfo['gift_type_list'] = array_keys($giftActivityArg['type_list']);
                    break;
                }
            }
        }
        return $activityInfo;
    }

    /**
     * 风险投资
     * @param $activityId
     * @param $num
     * @param int $multiple:倍率
     * @return array
     * @throws Exception
     */
    public function buyRisk($activityId, $num){
        $this->addLock();
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_INVEST){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        M("User_Activity")->checkValidServerActivity($activityInfo);
        $staticNum = Static_Data::getActivityInvest($activityId, self::INVEST_TYPE_RISK, $num);
        if(empty($staticNum['state'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $weightList = json_decode($staticNum['reward_num'], true);
        $rewardNum = tt_random_by_weight($weightList);
        if(empty($rewardNum) ||  !tt_is_int($rewardNum) || $rewardNum <= 0){
            E(Constant_Status::ACTIVITY_BUY_RISH_FAILED);
        }
        $exchange = array();
        tt_cost_to_exchange(array(array($staticNum["cost_type"], $staticNum['cost_item_id'], $staticNum["cost_num"])), $exchange);
        $rewardDetail = Static_Data::getRewardDetailInfo($staticNum['reward']);
        tt_reward_to_exchange($rewardDetail['awards'], $exchange, $rewardNum);
        $exchangeResult = M('User_Player')->exchange($exchange);
        $this->redis->hinPlayerActivityTypeInvest($this->uid, $activityId, self::INVEST_TYPE_RISK, $num, 1, $this->playerExpireTime);
        //TraceLog加倍率和活动id记录入库
        M('Common_Tracer')->trace(Model_Common_Tracer::ACTIVITY_INVEST_RISK, $this->uid, $num, $activityId, array($rewardNum));
        //活动红点重置
        M('User_Activity')->triggerFlag($activityInfo['type'], $activityInfo['id'], $activityInfo['pid'], $activityInfo['group']);
        $result = array(
            'exchange' => $exchangeResult,
            'reward_num'=>$rewardNum,
            'num'=>$num
        );
        return $result;
    }

    /**
     * 是否还有投资券
     * @param $activityId
     * @return int
     * @throws Exception
     */
    public function investItemFlag($activityId){
        $flag = 0;
        $rowList = Static_Data::getActivityInvestList($activityId, self::INVEST_TYPE_RISK);
        if(empty($rowList)){
            return $flag;
        }
        $num = current($rowList);
        $staticNum = Static_Data::getActivityInvest($activityId, self::INVEST_TYPE_RISK, $num);
        if(empty($staticNum['cost_item_id'])){
            return $flag;
        }
        $hasItemNum = M('User_PlayerBag')->getItemNum($staticNum['cost_item_id']);
        if($hasItemNum > 0){
            $flag = 1;
        }
        return $flag;
    }


}