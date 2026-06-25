<?php
class Model_User_ActivityShootingTraining extends Model_User_Activity {

    private $redis;

    public function __construct(){
        parent::__construct();
        $this->redis = Redis('ActivityShootingTraining');
    }

    /**
     * 植树首页
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function index($activityId){
        $activityInfo = $this->getActivityInfo($activityId);
        //判断活动是否合法
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_SHOOTING_TRAINING, 'reward_end_time');
        $extra = json_decode($activityInfo['arg'], true);
        //计算活动积分
        if(empty($extra['reward_list']) || empty($extra['sign']) || empty($extra['day'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $detailList = Static_Data::getActivityDetailList($activityId);
        if(empty($detailList)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $playerTree = $this->getPlayerShootingTrainingDetail($activityId, $activityInfo['batch_no']);
        $playerTree['activity_score'] = $playerTree['all_score'] = $playerTree['activity_score'] ?? 0;
        $playerTree['sign_time'] = $playerTree['sign_time'] ?? 0;
        //总福气值 = 活动 + 签到
        $signTimes = $playerTree['sign_times'] ?? 0;
        if(!empty($signTimes)) {
            $playerTree['all_score'] += ($playerTree['sign_times'] * $extra['sign']['exp']);
        }

        //剩余福气值
        $playerTree['left_score'] = $playerTree['all_score'];
        $usedScore = $playerTree['used_score'] ?? 0;
        if(!empty($usedScore)) {
            $playerTree['left_score'] = $playerTree['all_score'] - $playerTree['used_score'];
        }

        $playerTree['select_reward']= array();
        $playerTree['reward_detail_id'] = $playerTree['reward_detail_id'] ?? 0;
        $flag = 0;
        if(empty($playerTree['reward_detail_id'])){
            $flag = 1;
            $playerTree['reward_detail_id'] = current($extra['reward_list']);
        }
        $rewardRow = Static_Data::getRewardDetailInfo($playerTree['reward_detail_id']);
        $playerTree['select_reward'] = tt_get_view_rewards($rewardRow['awards']);

        //更新玩家福气值
        $this->redis->setPlayerShootingTrainingDetail($activityId, $activityInfo['batch_no'], array(
            'all_score'=>$playerTree['all_score'],
        ), $this->uid, $this->playerExpireTime);

        //默认为1级
        if(empty($playerTree['level'])) {
            $shootingTrainingList = Static_Data::getShootingTrainingLevelList($activityId);
            $minLevelInfo = current($shootingTrainingList);
            $playerTree['level'] = $minLevelInfo['level'];
        }

        if(empty($playerTree['level_list'][$playerTree['level']])){
            $playerTree['level_list'][$playerTree['level']] = 0;
        }

        //本等级已灌溉次数
        $levelPumpTimes = $playerTree['level_list'][$playerTree['level']];
        $levelInfo = Static_Data::getShootingTrainingLevelInfo($activityId, $playerTree['level']);
        $levelInfo['curr_score'] = (int)($levelPumpTimes * $levelInfo['plant_exp']);
        $playerTree['max_level'] = Static_Data::getShootingTrainingMaxLevel($activityId);
        $allTimes = !empty($levelInfo['plant_exp'])?(int)($levelInfo['need_exp'] / $levelInfo['plant_exp']):0;
        $playerTree['left_pump_times'] = $allTimes - $levelPumpTimes;
        $playerTree['level_info'] = $levelInfo;
        $playerTree['flag'] = $flag;
        //签到获得福气值

        $this->isSignAble($extra['sign'], $playerTree);

        //等级奖励预览
        list($rewardLevelList, $rewardLevel) = $this->getLevelRewardList($activityId, $playerTree);
        $result = array(
            'player_plant_tree'=> $playerTree,
            'activity_info'=> $activityInfo,
            //每日灌溉次数奖励
            'day_pump_list'=> $this->dayPumpList($activityId, $activityInfo['batch_no'], $extra['day']),
            //可选奖励列表
            'reward_list'=> $this->getSelectRewardList($extra['reward_list'], $playerTree['reward_detail_id']),
            'level_reward'=> $rewardLevel,
            'level_reward_list'=> $rewardLevelList,
        );

        return $result;
    }

    /**
     * 获取等级奖励列表
     * @param $activityId
     * @param $playerTree
     * @return array
     * @throws Exception
     */
    public function getLevelRewardList($activityId, $playerTree){
        $levelRewardList = $levelReward = $nextLevelReward = array();
        $rewardList = $playerTree['level_reward'];
        //未领取的奖励
        $shootingTrainingList = Static_Data::getShootingTrainingLevelList($activityId);
        if(!empty($shootingTrainingList)) {
            foreach ($shootingTrainingList as $shootingTrainingInfo) {
                $levelRewardInfo = array();
                $levelInfo = Static_Data::getShootingTrainingLevelInfo($activityId, $shootingTrainingInfo['level']);
                $rewardRow = Static_Data::getRewardDetailInfo($levelInfo['level_reward_id']);
                $levelRewardInfo['reward_info'] = array();
                if(empty($rewardRow)) {
                    continue;
                }
                $levelRewardInfo['reward_info'] = tt_get_view_rewards($rewardRow['awards']);
                $levelRewardInfo['level'] = $levelInfo['level'];
                $levelRewardInfo['need_exp'] = $levelInfo['need_exp'];
                $levelRewardInfo['intro'] = $levelInfo['intro'];

                //是否可领取 0不可领取 1可领取 2已领取
                $levelRewardInfo['is_able'] = 0;
                if($playerTree['level'] >= $levelInfo['level']) {
                    $levelRewardInfo['is_able'] = 1;
                }
                if(!empty($rewardList[$levelInfo['level']])){
                    $levelRewardInfo['is_able'] = 2;
                }

                if(empty($levelReward) && $levelRewardInfo['is_able'] == 1) {
                    $levelReward = array(
                        'is_able' => 1,
                        'level' => $levelInfo['level'],
                        'reward' => $levelRewardInfo['reward_info'],
                    );
                }

                $levelRewardList[] = $levelRewardInfo;

                if($playerTree['level'] + 1 == $shootingTrainingInfo['level']) {
                    $nextLevelReward = array(
                        'is_able' => 0,
                        'level' => $levelInfo['level'],
                        'reward' => $levelRewardInfo['reward_info'],
                    );
                }
            }

            if(empty($levelReward)){
                $levelReward = $levelReward ?: $nextLevelReward;
            }
        }

        return array($levelRewardList, $levelReward);
    }

    /**
     * 活动详情
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function getActivityDetailList($activityId) {
        $activityInfo = $this->getActivityInfo($activityId);
        //判断活动是否合法
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_SHOOTING_TRAINING, 'reward_end_time');
        $extra = json_decode($activityInfo['arg'], true);
        //计算活动积分
        if(empty($extra['reward_list']) || empty($extra['sign']) || empty($extra['day'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $detailList = Static_Data::getActivityDetailList($activityId);
        if(empty($detailList)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        //植树活动任务列表
        $list = $this->plantTreeDetailList($detailList);

        $playerTree = $this->getPlayerShootingTrainingDetail($activityId, $activityInfo['batch_no']);
        $playerTree['all_score'] = $playerTree['activity_score'] ?? 0;
        $playerTree['sign_times'] = $playerTree['sign_times'] ?? 0;
        //总福气值 = 活动 + 签到
        $signTimes = $playerTree['sign_times'] ?? 0;
        if(!empty($signTimes)) {
            $playerTree['all_score'] += $playerTree['sign_times'] * $extra['sign']['exp'];
        }

        //剩余福气值
        $playerTree['left_score'] = $playerTree['all_score'];
        $usedScore = $playerTree['used_score'] ?? 0;
        if(!empty($usedScore)) {
            $playerTree['left_score'] = $playerTree['all_score'] - $playerTree['used_score'];
        }

        return array(
            'list' => $list,
            'has_score' => $playerTree['left_score'],
        );

    }

    /**
     * 获取玩家种植信息
     * @param $activityId
     * @param $batchNo
     * @return array|bool|int|string
     */
    public function getPlayerShootingTrainingDetail($activityId, $batchNo){
        $result = $this->redis->getPlayerActivityPlantInfo($activityId, $batchNo, $this->uid);
        $result['level_list'] = !empty($result['level_list'])?json_decode($result['level_list'], true):array();
        $result['level_reward'] = !empty($result['level_reward'])?json_decode($result['level_reward'], true):array();

        return $result;
    }

    /**
     * 获取等级奖励
     * 未领取 > 下级目标奖励
     * @param $activityId
     * @param $playerTree
     * @return array
     * @throws Exception
     */
    public function getLevelReward($activityId, $playerTree){
        $levelReward = array();
        $rewardList = $playerTree['level_reward'];
        //未领取的奖励
        for($level = 1; $level <= $playerTree['level']; $level ++){
            //已领奖
            if(!empty($rewardList[$level])){
                continue;
            }
            $levelInfo = Static_Data::getShootingTrainingLevelInfo($activityId, $level);
            if(!empty($levelInfo['level_reward_id'])){
                $rewardRow = Static_Data::getRewardDetailInfo($levelInfo['level_reward_id']);
                $rewardInfo = tt_get_view_rewards($rewardRow['awards']);
                $levelReward = array(
                    'is_able' => 1,
                    'level' => $level,
                    'reward' => $rewardInfo,
                );
                break;
            }
        }
        //下级目标
        if(empty($levelReward)){
            $nextLevelInfo = Static_Data::getShootingTrainingLevelInfo($activityId, $playerTree['level'] + 1);
            if(!empty($nextLevelInfo['level_reward_id'])){
                $rewardRow = Static_Data::getRewardDetailInfo($nextLevelInfo['level_reward_id']);
                $rewardInfo = tt_get_view_rewards($rewardRow['awards']);
                $levelReward = array(
                    'is_able' => 0,
                    'level' => $nextLevelInfo['level'],
                    'reward' => $rewardInfo,
                );
            }
        }
        return $levelReward;
    }

    /**
     * 领取等级奖励
     * @param $activityId
     * @param $level
     * @return array|bool|int|mixed
     * @throws Exception
     */
    public function receiveLevelReward($activityId, $level){
        $nowTime = tt_time();
        $this->addLock();
        $activityInfo = $this->getActivityInfo($activityId);
        //判断活动是否合法
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_SHOOTING_TRAINING, 'reward_end_time');
        $playerTree = $this->getPlayerShootingTrainingDetail($activityId, $activityInfo['batch_no']);
        //等级不足
        if(empty($playerTree['level']) || $playerTree['level'] < $level){
            E(Constant_Status::REWARD_CONDITION_NUM_NOT_ENOUGH);
        }
        //已领取
        if(!empty($playerTree['level_reward'][$level])){
            E(Constant_Status::REWARD_HAS_DRAW);
        }
        $levelInfo = Static_Data::getShootingTrainingLevelInfo($activityId, $level);
        if(empty($levelInfo['level_reward_id'])){
            E(Constant_Status::PARAM_ERROR);
        }

        $exchange = array();
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($levelInfo['level_reward_id']);
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        $playerTree['level_reward'][$level] = $nowTime;
        $this->redis->setPlayerShootingTrainingDetail($activityId, $activityInfo['batch_no'], array('level_reward'=>$playerTree['level_reward']), $this->uid, $this->playerExpireTime);

        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('receive_level_reward' => $level));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);

        return array(
            'exchange'=>$exchangeResult,
        );
    }

    /**
     * 领取目标奖励
     * @param $activityId
     * @return array|bool|int|mixed
     * @throws Exception
     */
    public function receiveFinalReward($activityId){
        $nowTime = tt_time();
        $this->addLock();
        $activityInfo = $this->getActivityInfo($activityId);
        //判断活动是否合法
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_SHOOTING_TRAINING, 'reward_end_time');
        $extra = json_decode($activityInfo['arg'], true);
        if(empty($extra['reward_list'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $maxLevel = Static_Data::getShootingTrainingMaxLevel($activityId);
        if(empty($maxLevel)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $playerTree = $this->getPlayerShootingTrainingDetail($activityId, $activityInfo['batch_no']);

        //等级不足
        if(empty($playerTree['level']) || $playerTree['level'] < $maxLevel){
            E(Constant_Status::REWARD_CONDITION_NUM_NOT_ENOUGH);
        }
        //已领取
        if(!empty($playerTree['final_reward_time'])){
            E(Constant_Status::REWARD_HAS_DRAW);
        }

        if (empty($playerTree['reward_detail_id'])) {
            $playerTree['reward_detail_id'] = current($extra['reward_list']);
        }

        //奖励不存在
        if(!in_array($playerTree['reward_detail_id'], $extra['reward_list'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $exchange = array();
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($playerTree['reward_detail_id']);
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        $this->redis->setPlayerShootingTrainingDetail($activityId, $activityInfo['batch_no'], array('final_reward_time' => $nowTime), $this->uid, $this->playerExpireTime);

        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('final_reward_time' => $nowTime));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);
        return array(
            'exchange'=>$exchangeResult,
        );
    }

    /**
     * 可选奖励列表
     * @param $selectList
     * @param $selectId
     * @return array
     */
    public function getSelectRewardList($selectList, $selectId){
        $rewardList = array();
        foreach ($selectList as $rewardId){
            $rewardRow = Static_Data::getRewardDetailInfo($rewardId);
            $rewardInfo = tt_get_view_rewards($rewardRow['awards']);
            $rewardList[] = array(
                'id' => $rewardId,
                'is_selected' => $selectId == $rewardId ? 1 : 0,
                'reward' => $rewardInfo,
            );
        }
        return $rewardList;
    }

    /**
     * 是否可以签到获得福气值
     * @param $signInfo
     * @param $playerTree
     */
    public function isSignAble($signInfo, &$playerTree){
        $nowTime = tt_time();
        $playerTree['sign_able'] = 0;
        $playerTree['hour'] = $signInfo['hour'];
        $playerTree['sign_exp'] = $signInfo['exp'];
        $signStartTime = strtotime(date("Ymd")) +  $signInfo['hour'] * 3600;
        $lastSignStartTime = strtotime(date("Ymd")) +  $signInfo['hour'] * 3600 - 86400;
        if($nowTime >= $signStartTime){
             if($playerTree['sign_time'] < $signStartTime){
                 $playerTree['sign_able'] = 1;
             }
        }else{
            if($playerTree['sign_time'] < $lastSignStartTime){
                $playerTree['sign_able'] = 1;
            }
        }
    }

    /**
     * 每日灌溉次数奖励
     * @param $activityId
     * @param $batchNo
     * @param $dayList
     * @param int $timesReward 奖励对应的次数
     * @param int $pumpTimes 当天总的浇灌次数
     * @return array
     * @throws Exception
     */
    public function dayPumpList($activityId, $batchNo, $dayList, $timesReward = 0, $pumpTimes = 0){
        $dayPumpList = array();
        $today = date("Ymd");
        $dayPumpInfo = $this->redis->getPlayerDayShootingTrainingInfo($activityId, $batchNo, $this->uid, $today);
        if(!empty($pumpTimes)) {
            $dayPumpTimes = $pumpTimes;
        } else {
            $dayPumpTimes = $dayPumpInfo['pump_times'] ?? 0;
        }
        foreach ($dayList as $dayTimes => $dayRewardDetailId){
            $rewardRow = Static_Data::getRewardDetailInfo($dayRewardDetailId);
            $detailRewardInfo = tt_get_view_rewards($rewardRow['awards']);
            $receiveRewardList = array();
            if(!empty($dayPumpInfo['receive_time'])) {
                $receiveRewardList = json_decode($dayPumpInfo['receive_time'], true);
            }
            if(!empty($timesReward) && $timesReward == $dayTimes) {
                $isReceived = 1;
            } else {
                $isReceived = $receiveRewardList[$dayTimes] ?? 0;
            }
            $dayPumpList[] = array(
                'times'=> $dayTimes,
                'day_pump_times'=>$dayPumpTimes,
                'is_able'=> $dayPumpTimes >= $dayTimes ? 1 : 0,
                'is_received'=> $isReceived,
                'reward'=> $detailRewardInfo,
            );
        }
        return $dayPumpList;
    }

    /**
     * 植树活动任务列表
     * @param $detailList
     * @return array
     * @throws Exception
     */
    private function plantTreeDetailList($detailList){
        $list = array();
        foreach($detailList as $detailInfo) {
            $activityDetailRow = Static_Data::getActivityDetailInfo($detailInfo['id']);
            if (empty($activityDetailRow['state'])) {
                continue;
            }

            $min = $activityDetailRow['condition']['num'];
            $batchNo = $this->getBatchNo($activityDetailRow);
            $value = $this->getValue($batchNo, $activityDetailRow);
            //可领奖次数
            $multiple = (int)($value / $min);
            if (empty($activityDetailRow['loop'])) {
                $multiple = $multiple >= 1 ? 1 : 0;
            }
            //剩余最大领奖次数
            if ($activityDetailRow['loop_max_num']) {
                $multiple = min($multiple, $activityDetailRow['loop_max_num']);
            }

            $referInfo['value'] = $value;
            $referInfo['type_score'] = $multiple;
            $referInfo['loop'] = $activityDetailRow['loop'] ?: 0;

            $info = array(
                'id' => $activityDetailRow['id'],
                'description' => $activityDetailRow['description'],
                'taggroup' => $activityDetailRow['taggroup'],
                'player_info' => $referInfo,
                'need' => $min,
                'link_url' => $activityDetailRow['link_url'],
                'sort' => $activityDetailRow['sort'],
                'day' => $activityDetailRow['day'] ?: 0,
                'score' => $activityDetailRow['score'] ?: 0,
                'loop_max_num' => $activityDetailRow['loop_max_num'],
            );

            $list[] = $info;
        }
        return $list;
    }

    /**
     * 累加进度任务
     * @param $activityDetailRow
     * @param $value
     * @return bool
     */
    public function addActivityShootingTrainingScore($activityDetailRow, $value, $amount) {
        $min = $activityDetailRow['condition']['num'];
        //总次数
        $multiple = (int)($value / $min);
        if ($multiple <= 0) {
            return false;
        }

        //上次已完成次数
        $preTotalNum = $value - $amount;
        $preMultiple = (int)($preTotalNum / $min);
        if (empty($activityDetailRow['loop'])) {
            if(!empty($preMultiple)) {
                return false;
            }
        }

        if(!empty($activityDetailRow['loop_max_num'])) {
            //超过最大次数
            if ($preMultiple >= $activityDetailRow['loop_max_num']) {
                return false;
            }
        }

        if (empty($activityDetailRow['loop'])) {
            $multiple = $multiple >= 1 ? 1 : 0;
        }
        //当前可领奖次数
        $multiple -= $preMultiple;
        if ($multiple <= 0) {
            return false;
        }

        if (!empty($activityDetailRow['loop_max_num'])) {
            //超过最大次数
            $num = $activityDetailRow['loop_max_num'] - $preMultiple;
            $multiple = min($num, $multiple);
        }

        if(!empty($multiple)) {
            $this->redis->setPlayerShootingTrainingDetail($activityDetailRow['activity_id'], $activityDetailRow['batch_no'], array(
                'activity_score'=>$activityDetailRow['score'] * $multiple,
            ), $this->uid, $this->playerExpireTime);
            //添加获取体力日志
            M('Common_Tracer')->trace(Model_Common_Tracer::ACTIVITY_SHOOTING_TRAINING_LOG, $this->uid, $activityDetailRow['score'] * $multiple, $activityDetailRow['activity_id'], [0, $activityDetailRow['id'], $activityDetailRow['cond_type'], $activityDetailRow['cond_refer'], $min]);
        }
        return true;
    }

    /**
     * 选择植树奖励
     * @param $activityId
     * @param $rewardDetailId
     * @return array|bool|int|mixed
     */
    public function selectReward($activityId, $rewardDetailId){
        $this->addLock();
        // 判断活动是否合法
        $activityInfo = $this->getActivityInfo($activityId);
        //判断活动是否合法
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_SHOOTING_TRAINING, 'reward_end_time');
        $extra = json_decode($activityInfo['arg'], true);
        if(empty($extra['reward_list'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        //奖励不存在
        if(!in_array($rewardDetailId, $extra['reward_list'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $maxLevel = Static_Data::getShootingTrainingMaxLevel($activityId);
        if(empty($maxLevel)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $playerShootingTraining = $this->getPlayerShootingTrainingDetail($activityId, $activityInfo['batch_no']);
        //已领奖，无法更换奖励
        if(!empty($playerShootingTraining['final_reward_time']) ){
            E(Constant_Status::REWARD_HAS_DRAW);
        }
        $updateArr['reward_detail_id'] = $rewardDetailId;
        $this->redis->setPlayerShootingTrainingDetail($activityId, $activityInfo['batch_no'], $updateArr, $this->uid, $this->playerExpireTime);
        $result = array(
            'reward_detail_id'=>$rewardDetailId,
        );

        //重置红点
        if(empty($playerShootingTraining['reward_detail_id'])) {
            $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('reward_detail_id' => $rewardDetailId));
            M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);
        }

        return $result;
    }

    /**
     * 领取每日灌溉次数奖励
     * @param $activityId
     * @param $times
     * @return array|bool|int|mixed
     */
    public function receiveDayPumpReward($activityId, $times){
        $this->addLock();
        // 判断活动是否合法
        $activityInfo = $this->getActivityInfo($activityId);
        //判断活动是否合法
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_SHOOTING_TRAINING, 'reward_end_time');
        $extra = json_decode($activityInfo['arg'], true);
        if(empty($extra['day'][$times]) ){
            return Constant_Status::CONFIG_ERROR;
        }
        $today = date("Ymd");
        $dayPumpInfo = $this->redis->getPlayerDayShootingTrainingInfo($activityId, $activityInfo['batch_no'], $this->uid, $today);
        $dayPumpTimes = $dayPumpInfo['pump_times'] ?? 0;
        //今日灌溉次数不足
        if($dayPumpTimes < $times){
            E(Constant_Status::ACTIVITY_SHOOTING_TRAINING_LESS_TIMES);
        }
        $receiveRewardList = array();
        if(!empty($dayPumpInfo['receive_time'])) {
            $receiveRewardList = json_decode($dayPumpInfo['receive_time'], true);
        }
        //奖励已领取
        if(!empty($receiveRewardList[$times])){
            return Constant_Status::ACTIVITY_REWARD_RECEIVED;
        }

        $exchange = array();
        $dayRewardDetailInfo = Static_Data::getRewardDetailInfo($extra['day'][$times]);
        tt_reward_to_exchange($dayRewardDetailInfo['awards'], $exchange);
        $exchangeRes = M('User_Player')->exchange($exchange);
        $receiveRewardList[$times] = time();
        $this->redis->setPlayerDayShootingTrainingInfo($activityId, $activityInfo['batch_no'], $this->uid, $today, array('receive_time' => json_encode($receiveRewardList)), $this->playerExpireTime);
        $result = array(
            'exchange'=>$exchangeRes,
        );

        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('times' => $times));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);

        return $result;
    }

    /**
     * 签到获得福气值
     * @param $activityId
     * @return bool|int|mixed
     */
    public function sign($activityId){
        $this->addLock();
        $nowTime = tt_time();
        // 判断活动是否合法
        $activityInfo = $this->getActivityInfo($activityId);
        //判断活动是否合法
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_SHOOTING_TRAINING);
        $extra = json_decode($activityInfo['arg'], true);
        if(empty($extra['reward_list']) || empty($extra['sign'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $playerShootingTraining = $this->getPlayerShootingTrainingDetail($activityId, $activityInfo['batch_no']);
        if(!isset($playerShootingTraining['all_score'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $signStartTime = strtotime(date("Ymd")) +  $extra['sign']['hour'] * 3600;
        $playerShootingTraining['sign_time'] = $playerShootingTraining['sign_time'] ?? 0;
        //今日已签到
        if((!empty($playerShootingTraining['sign_time']) && $playerShootingTraining['sign_time'] >= $signStartTime)){
            E(Constant_Status::ACTIVITY_SIGN_REPEAT);
        }

        $this->isSignAble($extra['sign'], $playerShootingTraining);
        if(empty($playerShootingTraining['sign_able'])){
            E(Constant_Status::ACTIVITY_SIGN_REPEAT);
        }

        //签到获得福气值
        $updateArr = array(
            'sign_time' =>$nowTime,
            'sign_times' => 1,
        );
        //签到次数++
        $this->redis->setPlayerShootingTrainingDetail($activityId, $activityInfo['batch_no'], $updateArr, $this->uid, $this->playerExpireTime);

        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('sign_time' => $nowTime));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);

        $result = array(
            'exp' => $extra['sign']['exp'],
        );
        return $result;
    }

    /**
     * 灌溉
     * @param $activityId
     * @param int $times 次数改为升一级的次数
     * @return bool|int|mixed
     * @throws Exception
     */
    public function pump($activityId, $times = 1){
        $this->addLock();
//        if($times > 10) {
//            E(Constant_Status::PARAM_ERROR);
//        }
        $nowTime = tt_time();
        $activityInfo = $this->getActivityInfo($activityId);
        //判断活动是否合法
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_SHOOTING_TRAINING, 'end_time');
        $playerShootingTraining = $this->getPlayerShootingTrainingDetail($activityId, $activityInfo['batch_no']);
        if(!isset($playerShootingTraining['all_score'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $playerShootingTraining['used_score'] = $playerShootingTraining['used_score'] ?? 0;
        $playerShootingTraining['level'] = $playerShootingTraining['level'] ?? 0;
        $leftScore = $playerShootingTraining['all_score'] - $playerShootingTraining['used_score'];

        if(empty($playerShootingTraining['level'])) {
            $shootingTrainingList = Static_Data::getShootingTrainingLevelList($activityId);
            $minLevelInfo = current($shootingTrainingList);
            $playerShootingTraining['level'] = $minLevelInfo['level'];
        }

        $levelInfo = Static_Data::getShootingTrainingLevelInfo($activityId, $playerShootingTraining['level']);
        $maxLevel = Static_Data::getShootingTrainingMaxLevel($activityId);

        $isMaxLevel = 0;
        if($maxLevel == $playerShootingTraining['level']) {
            $nextLevel = $levelInfo;
            $isMaxLevel = 1;
        } else {
            $nextLevel =  Static_Data::getShootingTrainingLevelInfo($activityId, $playerShootingTraining['level'] + 1);
        }

        if(empty($levelInfo) || empty($maxLevel) || empty($nextLevel)){
            E(Constant_Status::CONFIG_ERROR);
        }

        if(empty($isMaxLevel) && empty($levelInfo['plant_exp'])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $allTimes = (int)($levelInfo['need_exp'] / $levelInfo['plant_exp']);
        if(empty($playerShootingTraining['level_list'][$playerShootingTraining['level']])){
            $playerShootingTraining['level_list'][$playerShootingTraining['level']] = 0;
        }

        $updateArr = $exchange = $exchangeResult = array();
        //已达到最大等级 //超出等级可以继续投篮，累加榜单
        if($playerShootingTraining['level'] < $maxLevel) {
            $leftTimes = $allTimes - $playerShootingTraining['level_list'][$playerShootingTraining['level']];
            //超过本等级最大次数
            if($leftTimes <= 0 || $times > $leftTimes){
                E(Constant_Status::ACTIVITY_SHOOTING_TRAINING_MAX_TIMES);
            }

            $playerShootingTraining['level_list'][$playerShootingTraining['level']] += $times;
            if($playerShootingTraining['level_list'][$playerShootingTraining['level']] >= $allTimes){
                //更新红点数组:等级 //升级
                $updateArr['level'] = $updateRed['level'] = $playerShootingTraining['level'] + 1;
            }
        }
        $consumeExp = (int)($times * $levelInfo['plant_exp']);
        //福气值不足
        if(!tt_is_int($leftScore) || $leftScore <= 0 || $consumeExp <= 0 || $leftScore < $consumeExp){
            E(Constant_Status::ACTIVITY_SCORE_SHORT);
        }
        //更新红点数组:剩余体力
        $updateRed['left_score'] = $leftScore - $consumeExp;
        $rewardTimes = 0;
        //单次灌溉随机奖励(宝箱道具id)
        $extraItemInfo = Static_Data::getItemInfo($levelInfo['plant_reward_id']);
        for ($i =1; $i <=$times; $i++){
            $randWeight = mt_rand(1, 100);
            if($randWeight <= $levelInfo['plant_reward_weight'] && !empty($extraItemInfo)){
                M('User_PlayerBag')->drop($extraItemInfo, 1, $exchange);
                $rewardTimes ++;
            }
        }
        //发奖
        if($exchange){
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        $updateArr['pump_time'] = $nowTime;
        $updateArr['level_list'] = $playerShootingTraining['level_list'];
        //消耗积分++
        $updateArr['used_score'] = $consumeExp;
        $updateArr['score'] = $times;
        $this->redis->setPlayerShootingTrainingDetail($activityId, $activityInfo['batch_no'], $updateArr, $this->uid, $this->playerExpireTime);

        //浇灌次数榜单(倒序)

        //时间戳排序
        $timeScore = tt_rank_decimal($nowTime);
        $playerShootingTraining['score'] = $playerShootingTraining['score'] ?? 0;

        $score = $times + $timeScore + $playerShootingTraining['score'];
        //过期时间
        $expireTime = $activityInfo['reward_end_time'] - $nowTime  + 86400 * 7;
        $this->redis->addPlayerShootingTrainingRank($activityId, $activityInfo['batch_no'], $this->serverId, $this->uid, $score, $expireTime);

        //玩家单日灌溉次数信息
        $today = date("Ymd");
        $this->redis->setPlayerDayShootingTrainingInfo($activityId, $activityInfo['batch_no'], $this->uid, $today, array('pump_times' => $times, 'pump_time' => $nowTime), $this->playerExpireTime);

        //更新红点数组:灌溉次数
        $playerDayShootTrainingInfo = $this->redis->getPlayerDayShootingTrainingInfo($activityId, $activityInfo['batch_no'], $this->uid, $today, array('pump_times'));
        $updateRed['pump_times'] = $times + $playerDayShootTrainingInfo['pump_times'];

        //消耗体力日志
        M('Common_Tracer')->trace(Model_Common_Tracer::ACTIVITY_SHOOTING_TRAINING_LOG, $this->uid, $consumeExp, $activityId, [1]);

        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], $updateRed);
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);

        $result = array(
            'times'=>$times,
            'consume_exp'=>$consumeExp,
            'max_level'=>$maxLevel,
            'reward_list'=>!empty($exchangeResult['reward_list'])?$exchangeResult['reward_list']:array(),
            'reward_times'=>$rewardTimes,
        );
        return $result;
    }

    /**
     * 排行榜列表
     * @param $activityId
     * @return array|bool|int
     */
    public function getRankRewardList($activityId) {
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_SHOOTING_TRAINING, 'reward_end_time');

        $rankKey = $this->redis->getRankKey($activityId, $activityInfo['batch_no'], $this->serverId);
        $args = json_decode($activityInfo['arg'], true);
        $minScore = isset($args['min_rank_score']) ? $args['min_rank_score'] : 0;
        return $this->getRankList(Constant_Param::RANK_REWARD_TYPE_ACTIVITY_SHOOTING_TRAINING, 0, $rankKey, $minScore);
    }

    /**
     * 活动结束自动发奖
     * @return bool
     */
    public function cronActivityShootingTrainingRankReward() {
        $nowTime = tt_time();
        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_ACTIVITY_SHOOTING_TRAINING);
        if(empty($staticRankRewardList)) {
            return false;
        }
        $baseMessageId = 0;
        $messageList = $rankRewardList = [];
        $scoreLimits = [];
        foreach ($staticRankRewardList as $rankReward) {
            if($rankReward['min_rank'] > 0) {
                for($i = $rankReward['min_rank']; $i <= $rankReward['max_rank']; $i++) {
                    $rankRewardList[$i] = $rankReward['message_id'];
                    if(!empty($rankReward['limit_num'])) {
                        $scoreLimits[$i] = $rankReward['limit_num'];
                    }
                }
            } else {
                //基础邮件奖励
                $baseMessageId = $rankReward['message_id'];
            }
            $messageList[$rankReward['message_id']] = Static_Data::getMessageById($rankReward['message_id']);
        }
        $serverList = Static_Data::getOpenServerList();
        foreach ($serverList as $serverInfo) {
            //获取活动详情
            $activityList = Static_Data::getTypeLastFinishActivity($serverInfo['id'], Constant_Param::ACTIVITY_SHOOTING_TRAINING);
            if (!$activityList) {
                continue;
            }

            foreach ($activityList as $activityInfo) {
                //获取当前类型活动
                if(empty($activityInfo)) {
                    continue;
                }
                //活动已结束1小时后发放奖励
                if($nowTime - 3600 < $activityInfo['end_time']) {
                    continue;
                }

                //只能活动结束后，超过1天则不执行
                if($nowTime > $activityInfo['end_time'] + 86400) {
                    continue;
                }

                //当天只能执行一次,加锁处理
                $batchNo = date('Ymd', $activityInfo['start_time']);
                $lockKey = tt_create_rkey(array('LOCK_ACTIVITY_SHOOTING_TRAINING_RANK_REWARD', $serverInfo['id'], $batchNo, $activityInfo['id']));
                $lockResult = $this->addLock($lockKey, 86400, false);
                if(!$lockResult) {
                    continue;
                }

                $args = json_decode($activityInfo['arg'], true);
                $minScore = isset($args['min_rank_score']) ? $args['min_rank_score'] : 0;
                $rankKey = $this->redis->getRankKey($activityInfo['id'], $batchNo, $serverInfo['id']);

                $start = 0;
                $rank = 0;
                $count = 100;
                while(true) {
                    $rankList = Redis('Activity')->zRevRange($rankKey, $start, $start + $count - 1, true);
                    if(empty($rankList)) {
                        break;
                    }

                    foreach ($rankList as $playerId => $score) {
                        $intScore = (int)$score;
                        if($intScore < $minScore) {
                            break 2;
                        }

                        ++$rank;

                        $messageIds = [];
                        if ($baseMessageId) {
                            $messageIds = [$baseMessageId];
                        }

                        //上榜的玩家才有额外奖励(并且积分要大于系统配置的限制次数)
                        if(isset($rankRewardList[$rank])) {
                            if(isset($scoreLimits[$rank])) {
                                while($rank <= count($scoreLimits)) {
                                    if($intScore >= $scoreLimits[$rank]) {
                                        break;
                                    }
                                    ++$rank;
                                }
                            }

                            if(!empty($rankRewardList[$rank])) {
                                $messageIds[] = $rankRewardList[$rank];
                            }
                        }

                        if(!empty($messageIds)) {
                            foreach ($messageIds as $messageId) {
                                $message = $messageList[$messageId];
                                //发送邮件
                                M('User_Message')->setPlayerId($playerId)->createPlayerMessage($message);
                                $this->redis->commitMulti();
                            }
                        }
                    }

                    $start += $count;
                }
                $this->redis->commitMulti();
            }
        }
        return true;
    }

    /**
     * 奖励数量
     * @param $activityInfo
     * @param array $data
     * @return int
     * @throws Exception
     */
    public function getShootingTrainingRed($activityInfo, $data = array()){
        if(empty($activityInfo['arg'])){
            return 0;
        }
        $playerTree = $this->getPlayerShootingTrainingDetail($activityInfo['id'], $activityInfo['batch_no']);
        if(empty($playerTree['reward_detail_id']) && empty($data['reward_detail_id'])){
            return 1;
        }
        $extra = json_decode($activityInfo['arg'], true);
        //计算活动积分
        $detailList = Static_Data::getActivityDetailList($activityInfo['id']);
        if(empty($extra['reward_list']) || empty($extra['sign']) || empty($extra['day']) || empty($detailList)){
            return 0;
        }
        //签到奖励
        $playerTree['sign_time'] = $playerTree['sign_time'] ?? 0;
        if(!empty($data['sign_time'])) {
            $playerTree['sign_time'] = $data['sign_time'];
        }
        $this->isSignAble($extra['sign'], $playerTree);
        if(!empty($playerTree['sign_able'])){
            return 1;
        }
        //等级奖励
        if(!empty($data['receive_level_reward'])) {
            $playerTree['level_reward'][$data['receive_level_reward']] = 1;
        }
        $playerTree['level'] = $playerTree['level'] ?? 0;
        if(!empty($data['level'])) {
            $playerTree['level'] = $data['level'];
        }
        $levelReward = $this->getLevelReward($activityInfo['id'], $playerTree);
        if(!empty($levelReward['is_able'])){
            return 1;
        }
        //每日灌溉奖励
        $receiveDayTimes = $data['times'] ?? 0;
        $pumpTimes = $data['pump_times'] ?? 0;
        $dayList = $this->dayPumpList($activityInfo['id'], $activityInfo['batch_no'],$extra['day'], $receiveDayTimes, $pumpTimes);
        foreach ($dayList as $row){
            if(!empty($row['is_able']) && empty($row['is_received'])){
                return 1;
            }
        }
        //目标奖励
        if(empty($data['final_reward_time'])) {
            $maxLevel = Static_Data::getShootingTrainingMaxLevel($activityInfo['id']);
            if(!empty($playerTree['level']) && $playerTree['level'] >= $maxLevel && empty($playerTree['final_reward_time'])){
                return 1;
            }
        }

        if(!empty($data['left_score'])) {
            $leftScore = $data['left_score'];
        } else {
            //是否有体力
            $playerTree['used_score'] = $playerTree['used_score'] ?? 0;
            $leftScore = (int)($playerTree['all_score'] - $playerTree['used_score']);
        }

        if(empty($playerTree['level'])) {
            $shootingTrainingList = Static_Data::getShootingTrainingLevelList($activityInfo['id']);
            $minLevelInfo = current($shootingTrainingList);
            $playerTree['level'] = $minLevelInfo['level'];
        }
        $levelInfo = Static_Data::getShootingTrainingLevelInfo($activityInfo['id'], $playerTree['level']);
        $consumeExp = (int)($levelInfo['plant_exp']);
        if($leftScore >= $consumeExp){
            return 1;
        }
        return 0;
    }

}
