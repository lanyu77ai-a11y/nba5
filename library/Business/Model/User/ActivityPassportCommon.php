<?php
class Model_User_ActivityPassportCommon extends Model_User_Activity{
    private $redis;
    /**
     * @var false|string
     */

    public function __construct(){
        parent::__construct();
        $this->redis = Redis('ActivityPassportCommon');
    }

    /**
     * 普通解锁奖励类型
     */
    const NORMAL_REWARD_TYPE = 1;
    /**
     * 高级解锁奖励类型
     */
    const ADVANCE_REWARD_TYPE = 2;

    /**
     * 任务等级奖励列表
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function getActivityPassportList($activityId) {
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_PASSPORT_COMMON, 'reward_end_time');

        //获取玩家信息
        $playerPassportInfo = $this->redis->getPlayerPassportInfo($this->uid, $activityId, ['exp', 'passport_id', 'buy_time_list']);

        $passportIds = Static_Data::getActivityPassportCommonList($activityId);
        $list = $buyTimeList = array();
        if(!empty($playerPassportInfo['buy_time_list'])) {
            $buyTimeList = json_decode($playerPassportInfo['buy_time_list'], true);
        }
        $arg = json_decode($activityInfo['arg'], true);

        //处理价格前端显示
        foreach ($arg['buy_passport'] as $buyType => $priceInfo) {
            $rewardDetail = Static_Data::getRewardDetailInfo($priceInfo['show_reward_detail_id']);
            $arg['buy_passport'][$buyType]['reward_info'] = tt_get_view_rewards($rewardDetail['awards']);
            $arg['buy_passport'][$buyType]['price'] = M("User_Payment")->getInitPrice($priceInfo['price']);
        }
        //是否购买通行证
        $levelRow = [];
        $playerRewardList = $this->redis->pipePlayerPassportReward($this->uid, $activityId, $passportIds, ['is_receive', 'is_receive_normal', 'is_receive_advance']);
        foreach ($passportIds as $idx => $passportId) {
            //获取玩家领取等级奖励列表
            $playerRewardInfo = $playerRewardList[$idx] ?? [];
            $passportRow = Static_Data::getActivityPassportCommon($passportId);
            //0未完成,1可领取 2已领取
            $passportRow['is_has'] = (int)$playerPassportInfo['exp'] >= $passportRow['exp'] ? 1 : 0;
            $passportRow['is_has_advance'] = $passportRow['is_has_normal'] = 0;
            if(!empty($playerRewardInfo['is_receive'])) {
                $passportRow['is_has'] = 2;
            }
            if($passportRow['is_has'] > 0){
                $levelRow = $passportRow;
            }
            $rewardDetail = Static_Data::getRewardDetailInfo($passportRow['reward_detail_id']);
            $passportRow['reward_info'] = tt_get_view_rewards($rewardDetail['awards']);

            //普通解锁奖励
            if(!empty($buyTimeList[self::NORMAL_REWARD_TYPE])) {
                $passportRow['is_has_normal'] = $passportRow['is_has'] ? 1 : 0;
                if(!empty($playerRewardInfo) && !empty($playerRewardInfo['is_receive_normal'])) {
                    $passportRow['is_has_normal'] = 2;
                }
            }

            $advanceRewardDetail = Static_Data::getRewardDetailInfo($passportRow['normal_reward_detail_id']);
            $passportRow['normal_reward_info'] = tt_get_view_rewards($advanceRewardDetail['awards']);
            //高级解锁奖励
            if(!empty($buyTimeList[self::ADVANCE_REWARD_TYPE])) {
                $passportRow['is_has_advance'] = $passportRow['is_has'] ? 1 : 0;
                if(!empty($playerRewardInfo) && !empty($playerRewardInfo['is_receive_advance'])) {
                    $passportRow['is_has_advance'] = 2;
                }
            }
            $passportRow['advance_reward_info'] = array();
            if(!empty($passportRow['advance_reward_detail_id'])) {
                $advanceRewardDetail = Static_Data::getRewardDetailInfo($passportRow['advance_reward_detail_id']);
                $passportRow['advance_reward_info'] = tt_get_view_rewards($advanceRewardDetail['awards']);
            }

            $list[] = $passportRow;
        }
        return array(
            'list' => $list,
            'arg' => $arg,
            'buy_list' => $buyTimeList,
            'player_passport_info' => $this->getPlayerActivityPassportInfo($activityInfo),
        );
    }

    /**
     * 领取任务奖励
     * @param $activityId
     * @return array[]
     * @throws Exception
     */
    public function receiveActivityPassportReward($activityId) {
        $this->addLock();
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_PASSPORT_COMMON, 'reward_end_time');

        //获取玩家信息
        $playerPassportInfo = $this->redis->getPlayerPassportInfo($this->uid, $activityId, ['exp', 'passport_id', 'buy_time_list']);
        $passportIds = Static_Data::getActivityPassportCommonList($activityId);
        $buyTimeList = [];
        if(!empty($playerPassportInfo['buy_time_list'])) {
            $buyTimeList = json_decode($playerPassportInfo['buy_time_list'], true);
        }

        $playerRewardList = $this->redis->pipePlayerPassportReward($this->uid, $activityId, $passportIds, ['is_receive', 'is_receive_normal', 'is_receive_advance']);

        $exchange = [];
        //是否购买通行证
        $nowTime = tt_time();
        foreach ($passportIds as $idx => $id) {
            $passportRow = Static_Data::getActivityPassportCommon($id);
            if($passportRow['exp'] > (int)$playerPassportInfo['exp']) {
                continue;
            }

            $data = [];
            //获取玩家领取等级奖励列表
            $playerRewardInfo = $playerRewardList[$idx] ?? [];
            if(empty($playerRewardInfo['is_receive'])) {
                $data['is_receive'] = $nowTime;
                $rewardDetail = Static_Data::getRewardDetailInfo($passportRow['reward_detail_id']);
                tt_reward_to_exchange($rewardDetail['awards'], $exchange);
            }

            //普通解锁奖励
            if(!empty($buyTimeList[self::NORMAL_REWARD_TYPE]) && empty($playerRewardInfo['is_receive_normal'])) {
                $data['is_receive_normal'] = $nowTime;
                $advanceRewardDetail = Static_Data::getRewardDetailInfo($passportRow['normal_reward_detail_id']);
                tt_reward_to_exchange($advanceRewardDetail['awards'], $exchange);
            }

            //高级解锁奖励
            if(!empty($buyTimeList[self::ADVANCE_REWARD_TYPE]) && empty($playerRewardInfo['is_receive_advance'])) {
                $data['is_receive_advance'] = $nowTime;
                $advanceRewardDetail = Static_Data::getRewardDetailInfo($passportRow['advance_reward_detail_id']);
                tt_reward_to_exchange($advanceRewardDetail['awards'], $exchange);
            }

            //添加玩家领取记录
            if(!empty($data)) {
                $this->redis->setPlayerPassportLevelInfo($this->uid, $activityId, $id, $data, $this->playerExpireTime);
            }
        }
        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('is_receive_reward' => 0));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);
        $exchangeResult = array();
        if(!empty($exchange)) {
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        return array(
            'exchange' => $exchangeResult
        );
    }

    /**
     * 购买活跃系统通行证
     * @param $activityId
     * @param $categoryId
     * @param $extra
     * @return mixed
     * @throws Exception
     */
    public function buyActivityPassport($activityId, $type, $extra){
        //添加防并发锁
        $this->addLock();
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_PASSPORT_COMMON, 'reward_end_time');

        $arg = json_decode($activityInfo['arg'], true);

        //没有配置价格
        if(empty($arg['buy_passport'][$type]['price'])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取玩家关卡信息
        $playerPassportInfo = $this->redis->getPlayerPassportInfo($this->uid, $activityId, array('buy_time_list'));
        //是否购买通行证
        $buyTimesList = array();
        if(!empty($playerPassportInfo['buy_time_list'])) {
            $buyTimesList = json_decode($playerPassportInfo['buy_time_list'], true);
        }

        //当期只能购买一次
        if(!empty($buyTimesList[$type])){
            E(Constant_Status::ACTIVE_ONLY_BUY_ONE);
        }

        $args = array_merge($extra, array(
            'type' => Constant_Param::EXCHANGE_TO_ACTIVITY_PASSPORT_COMMON,
            'type_id' => $activityId,
            'payment_id' => $type,
            'num' => $arg['buy_passport'][$type]['price'],
            'name' => $arg['title'],
        ));


        $exchange = array();
        M("User_Payment")->setArgs($args);
        list($payOk, $result) = M('User_Player')->pay($exchange);
        return $result;
    }

    /**
     * 购买发货
     * @param $activityId
     * @param $categoryId
     * @param $playerId
     * @param array $exchange
     * @return array
     */
    public function finishActivityPassport($activityId, $type, $exchange = array()) {
        $activityInfo = $this->getActivityInfo($activityId);
        //玩家通行证购买时间
        $playerPassportInfo = $this->redis->getPlayerPassportInfo($this->uid, $activityId, array('buy_time_list'));
        //是否购买通行证
        $buyTimesList = array();
        if(!empty($playerPassportInfo['buy_time_list'])) {
            $buyTimesList = json_decode($playerPassportInfo['buy_time_list'], true);

        }
        //当期只能购买一次
        $buyTimesList[$type] = tt_time();

        $this->redis->setPlayerActivityPassportInfo($this->uid, $activityId, array('buy_time_list' => json_encode($buyTimesList)), $this->playerExpireTime);
        $exchangeResult = [];
        //发放奖励
        if($exchange){
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('is_buy_passport' => 1));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);
        return [
            'exchange' => $exchangeResult,
        ];
    }

    /*
     * 通行证信息
     */
    public function getPlayerActivityPassportInfo($activityInfo) {
        $activityId = $activityInfo['id'];
        $playerPassportInfo = $this->redis->getPlayerPassportInfo($this->uid, $activityId, array('exp'));
        $passportIds = Static_Data::getActivityPassportCommonList($activityId);
        $playerCurrentPassportInfo = [];
        foreach ($passportIds as $passportId){
            $passportRow = Static_Data::getActivityPassportCommon($passportId);
            if((int)$playerPassportInfo['exp'] >= $passportRow['exp']){
                $playerCurrentPassportInfo = $passportRow;
            }
        }
        //玩家所在等级的经验
        $nextPassportInfo = Static_Data::getActivityPassportCommonLevel($activityId, $playerCurrentPassportInfo['level'] + 1);
        if(!empty($nextPassportInfo)){
            $levelExp = $nextPassportInfo['exp'] - $playerCurrentPassportInfo['exp'];
            $playerLevelExp = $playerPassportInfo['exp'];
            if($playerLevelExp >= $playerCurrentPassportInfo['exp']){
                $playerLevelExp -= $playerCurrentPassportInfo['exp'];
            }
        }else{
            $prePassportInfo = Static_Data::getActivityPassportCommonLevel($activityId, $playerCurrentPassportInfo['level'] - 1);
            $levelExp = $playerCurrentPassportInfo['exp'] - $prePassportInfo['exp'];
            $playerLevelExp = $playerPassportInfo['exp'];
            if($playerLevelExp >= $playerCurrentPassportInfo['exp']){
                $playerLevelExp -= $playerCurrentPassportInfo['exp'];
            }
        }
        if($playerLevelExp > $levelExp){
            $playerLevelExp = $levelExp;
        }

        $previewRewardList = $previewReward2List = [];
        $config = json_decode($activityInfo['arg'], true);
        //购买通行证奖励预览
        if(isset($config['buy_passport'][1]['show_reward_detail_id'])){
            $previewRewardInfo = Static_Data::getRewardDetailInfo($config['buy_passport'][1]['show_reward_detail_id']);
            $previewRewardList = tt_get_view_rewards($previewRewardInfo['awards']);
        }
        if(isset($config['buy_passport'][2]['show_reward_detail_id'])){
            $previewRewardInfo = Static_Data::getRewardDetailInfo($config['buy_passport'][2]['show_reward_detail_id']);
            $previewReward2List = tt_get_view_rewards($previewRewardInfo['awards']);
        }
        return [
            'level_exp' => $levelExp,//等级总经验
            'player_level_exp' => $playerLevelExp,//玩家等级经验
            'level' => $playerCurrentPassportInfo['level'],//当前等级
            'max_level' => count($passportIds),
            'reward_end_time' => $activityInfo['reward_end_time'],
            'preview_reward_list' => $previewRewardList,
            'preview_final_reward_list' => $previewReward2List,
        ];
    }

    /**
     * 红点
     * @param $activityInfo
     * @param array $data
     * @return int
     * @throws Exception
     */
    public function getActivityPassportRed($activityInfo, $data=[]) {
        //获取玩家信息
        $flag = 0;
        if(isset($data['is_receive_reward'])){
            return $data['is_receive_reward'];
        }
        $playerPassportInfo = $this->redis->getPlayerPassportInfo($this->uid, $activityInfo['id'], array('exp', 'level_id', 'buy_time_list'));
        $passportIds = Static_Data::getActivityPassportCommonList($activityInfo['id']);

        $buyTimeList = array();
        if(!empty($playerPassportInfo['buy_time_list'])) {
            $buyTimeList = json_decode($playerPassportInfo['buy_time_list'], true);
        }
        //是否购买通行证
        $playerPassportRewardList = $this->redis->pipePlayerPassportReward($this->uid, $activityInfo['id'], $passportIds, ['is_receive', 'is_receive_normal', 'is_receive_advance']);
        foreach ($passportIds as $idx => $passportId) {
            $playerRewardInfo = $playerPassportRewardList[$idx] ?? [];
            $passportRow = Static_Data::getActivityPassportCommon($passportId);
            //基础
            if((int)$playerPassportInfo['exp'] < $passportRow['exp']) {
                continue;
            }
            if(empty($playerRewardInfo['is_receive'])) {
                $flag = 1;
                break;
            }
            //普通解锁奖励
            if(!empty($buyTimeList[self::NORMAL_REWARD_TYPE])) {
                if(empty($playerRewardInfo['is_receive_normal'])) {
                    $flag = 1;
                    break;
                }
            }
            //高级解锁奖励
            if(!empty($buyTimeList[self::ADVANCE_REWARD_TYPE])) {
                if(empty($playerRewardInfo['is_receive_advance'])) {
                    $flag = 1;
                    break;
                }
            }
        }

        return $flag;
    }
}