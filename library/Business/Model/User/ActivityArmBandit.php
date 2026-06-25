<?php
class Model_User_ActivityArmBandit extends Model_User_Activity{
    private $redis;

    public function __construct(){
        parent::__construct();
        $this->redis = Redis('ActivityArmBandit');
    }


    /**
     * 首页
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function index($activityId) {
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_ARM_BANDIT, 'reward_end_time');
        $freeTimes = $this->getFreeTimes($activityId);
        $playerArmInfo = $this->redis->getPlayerArmBandit($this->uid, $activityId, ['recover_end_time']);
        $recoverEndTime = strtotime(date('Ymd', strtotime('+1 day')));
        if(!empty($playerArmInfo['recover_end_time'])){
            $recoverEndTime = (int)$playerArmInfo['recover_end_time'];
        }
        return array(
            'free_times' => $freeTimes,
            'activity_info' => $activityInfo,
            'recover_end_time' => $recoverEndTime,
        );
    }


    /**
     * 奖励列表
     * @return array
     */
    public function getArmBanditRewardList($activityId) {
        $list = [];
        $armRewardIds = Static_Data::getArmBanditRewardList($activityId);
        foreach ($armRewardIds as &$armRewardId) {
            $armRewardRow = Static_Data::getArmBanditReward($armRewardId);
            if(empty($armRewardRow['state'])){
                continue;
            }
            $rewardRow = Static_Data::getRewardDetailInfo($armRewardRow['reward_detail_id']);
            $armRewardRow['reward_info'] = tt_get_view_rewards($rewardRow['awards']);
            $list[] = $armRewardRow;
        }
        return ['list'=>$list];
    }

    /*
     * 抽包
     */
    public function drawArmBand($activityId, $num){
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_ARM_BANDIT, 'reward_end_time');

        $this->addLock();

        $freeTimes = $this->getFreeTimes($activityId);
        $arg = json_decode($activityInfo['arg'], true);
        if(empty($arg)){
            E(Constant_Status::CONFIG_ERROR);
        }

        if($arg['cost_num'] == $num){
            $costNum = $arg['cost_num'];
        }else{
            $costNum = $arg['ten_cost_num'];
        }
        $exchange = [];
        if(!$freeTimes || $num!=1){
            if($arg['cost_type'] == Constant_Param::AWARD_TYPE_ITEM){
                $playerItemNum = M('User_PlayerBag')->getItemNum($arg['cost_item_id']);
                if($playerItemNum < $costNum){//道具不足
                    $lessNum = $costNum-$playerItemNum;
                    //道具
                    tt_cost_to_exchange([[$arg['cost_type'], $arg['cost_item_id'], $playerItemNum]], $exchange);
                    //钻石抵扣
                    tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_DIAMOND, 0, (int)$arg['deduction_ratio']*$lessNum]], $exchange);
                }else{
                    tt_cost_to_exchange([[$arg['cost_type'], $arg['cost_item_id'], $costNum]], $exchange);
                }
            }else{
                tt_cost_to_exchange([[$arg['cost_type'], 0, $costNum]], $exchange);
            }
        }
        //奖励
        $rewardList = Static_Data::getArmBanditRewardList($activityId);
        if(empty($rewardList)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $list = array();
        for($i = 0; $i < $num; $i++) {
            $timesTypes = array();
            for($rand = 1; $rand <= 3; $rand++) {
                $sameType = $this->getSameType($timesTypes);
                $weightList = Static_Data::getArmBanditWeightList($rand, $sameType);
                $type = tt_random_by_weight($weightList);
                if(empty($weightList[$type])) {
                    return Constant_Status::CONFIG_ERROR;
                }
                $timesTypes[] = $type;
            }
            $timesInfo = array(
                'types' => $timesTypes,
                'reward_list' => array(),
            );

            sort($timesTypes);
            $typeStr = implode('', $timesTypes);
            if(!empty($rewardList[$typeStr])) {
                $armRewardRow = Static_Data::getArmBanditReward($rewardList[$typeStr]);
                if(!empty($armRewardRow['state'])){
                    $staticRewardDetail = Static_Data::getRewardDetailInfo($armRewardRow['reward_detail_id']);
                    tt_reward_to_exchange($staticRewardDetail['awards'], $exchange);
                    $timesInfo['reward_list'] = tt_get_view_rewards($staticRewardDetail['awards']);
                }
            }
            $list[] = $timesInfo;
        }

        $exchangeResult = M("User_Player")->exchange($exchange);

        $updateInfo = array();
        if($freeTimes && $num==1) {
            $updateInfo['recover_end_time'] = strtotime(date('Ymd', strtotime('+1 day')));
            $this->redis->savePlayerArmBandit($this->uid, $activityId, $updateInfo, $this->playerExpireTime);
        }

        //活动红点重置
        M('User_Activity')->triggerFlag($activityInfo['type'], $activityId, $activityInfo['pid'], $activityInfo['group']);
        return array(
            'exchange' => $exchangeResult,
            'list' => $list,
        );
    }

    /*
     * 获取免费次数
     */
    private function getFreeTimes($activityId) {
        $playerArmInfo = $this->redis->getPlayerArmBandit($this->uid, $activityId, ['recover_end_time']);
        $now = tt_time();
        if((int)$playerArmInfo['recover_end_time'] < $now) {
            return 1;
        }
        return 0;
    }

    /*
     * 道具是否够抽
     */
    public function isAmpleDraw($activityRow){
        $arg = json_decode($activityRow['arg'], true);
        $costNum = $arg['cost_num'];

        if($arg['cost_type'] == Constant_Param::AWARD_TYPE_ITEM){
            $playerItemNum = M('User_PlayerBag')->getItemNum($arg['cost_item_id']);
            if($playerItemNum >= $costNum){
                return 1;
            }
        }else{
            $playerResourceList = M('User_Resource')->getAllResource([$arg['cost_type']]);
            $playerResourceNum = $playerResourceList[$arg['cost_type']];
            if($playerResourceNum >= $costNum){
                return 1;
            }
        }
        return 0;
    }

    /**
     * 获取同类型(只支持到2个元素)
     * @param $timesTypes
     * @return int|mixed
     */
    private function getSameType($timesTypes) {
        if(empty($timesTypes)) {
            return 0;
        }
        if(count($timesTypes) == 1) {
            return current($timesTypes);
        }
        $uniqueTimesTypes = array_unique($timesTypes);
        $diffTimesTypes = array_diff_assoc($timesTypes, $uniqueTimesTypes);
        if(empty($diffTimesTypes)) {
            return 0;
        }
        return current($diffTimesTypes);
    }

    /*
     * 红点计算
     */
    public function getActivityRed($activityRow){
        $flag = $this->getFreeTimes($activityRow['id']);
        if(!$flag){
            $flag = $this->isAmpleDraw($activityRow);
        }
        return $flag;
    }
}