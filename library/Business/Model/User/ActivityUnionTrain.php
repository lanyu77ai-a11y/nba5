<?php
/**
 * Copyright (c) 2024,大事科技
 * 文件名称:ActivityUnionTrain.php
 * 摘    要: 联合特训逻辑层
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2024/6/19
 */

class Model_User_ActivityUnionTrain extends Model_User_Activity {

    /** @var Model_Redis_ActivityUnionTrain $redis */
    private $redis;


    public function __construct() {
        parent::__construct();
        $this->redis = Redis('ActivityUnionTrain');
    }

    /**
     * @desc 获取首页信息
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function unionTrainIndex($activityId){
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        //获取期次信息
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_UNION_TRAIN, 'reward_end_time');
        $argList = !empty($activityInfo['arg']) ? json_decode($activityInfo['arg'], true) : [];
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_UNION_TRAIN, true);
        //合服活动，消耗新的资源类型
        if($activityInfo['ptype'] == Constant_Param::ACTIVITY_TYPE_MERGE_SERVER){
            $config = array_merge($config, $argList);
        }
        //是否已生成转盘数据
        $playerActivityUnionTrainInfo = $this->redis->getPlayerActivityUnionTrainInfo($this->uid, $activityId, $activityInfo['batch_no']);
        $playerActivityUnionTrainInfo['wheel_rewards'] = !empty($playerActivityUnionTrainInfo['wheel_rewards']) ? json_decode($playerActivityUnionTrainInfo['wheel_rewards'], true) : [];
        $playerActivityUnionTrainInfo['gain_wheel_rewards'] = !empty($playerActivityUnionTrainInfo['gain_wheel_rewards']) ? json_decode($playerActivityUnionTrainInfo['gain_wheel_rewards'], true) : [];

        $addLock = false;
        $nowTime = tt_time();
        $updateArr = array();

        $exchangeResult = array();
        //首次免费赠送资源
        if(isset($config["free_reward_type"]) && !empty($config['free_reward_num']) && empty($playerActivityUnionTrainInfo['free_reward_time'])){
            $this->addLock();
            $addLock = true;
            $exchange = array();
            tt_reward_to_exchange(array(array($config["free_reward_type"] , 0 , $config['free_reward_num'])), $exchange);
            $exchangeResult = M('User_Player')->exchange($exchange);
            $updateArr['free_reward_time'] = $nowTime;
        }

        //是否需要生成奖品
        $isNeedGen = 0;
        //没有生成转盘奖品
        if (empty($playerActivityUnionTrainInfo['wheel_rewards'])){
            $isNeedGen = 1;
        }else{
            //转盘上的奖品都已拿完
            if (!empty($playerActivityUnionTrainInfo['gain_wheel_rewards'])){
                $diff = array_diff($playerActivityUnionTrainInfo['wheel_rewards'], $playerActivityUnionTrainInfo['gain_wheel_rewards']);
                if (empty($diff)){
                    $isNeedGen = 1;
                }
            }
        }

        if (!empty($isNeedGen)){
            $unionTrainRewardList = $this->_genWheelReward($activityId, $config);
            //设置玩家联合特训信息
            $updateArr['wheel_rewards'] = json_encode($unionTrainRewardList);
            $updateArr['gain_wheel_rewards'] = '';
            $updateArr['type_multiples'] = '';
            $updateArr['is_free_reset'] = 0;

            if (empty($playerActivityUnionTrainInfo['first_open_time'])){
                $updateArr['first_open_time'] = $nowTime;
            }

            $playerActivityUnionTrainInfo['wheel_rewards'] = $unionTrainRewardList;
            $playerActivityUnionTrainInfo['gain_wheel_rewards'] = [];
            $playerActivityUnionTrainInfo['is_free_reset'] = 0;
        }

        if (!empty($updateArr)){
            if (empty($addLock)){
                $this->addLock();
            }
            $this->redis->setPlayerActivityUnionTrainInfo($this->uid, $activityId, $activityInfo['batch_no'], $updateArr, $this->playerExpireTime);
        }

        $wheelMaxNum = 0;
        $wheelRewardList = array();
        foreach ($playerActivityUnionTrainInfo['wheel_rewards'] as $unionTrainRewardId){
            $staticActivityUnionTrainRewardInfo = Static_Data::getActivityUnionTrainRewardInfo($unionTrainRewardId);

            if (!empty($staticActivityUnionTrainRewardInfo['reward_detail_id'])){
                $rewardDetail = Static_Data::getRewardDetailInfo($staticActivityUnionTrainRewardInfo['reward_detail_id']);
                if(!empty($rewardDetail['awards'])) {
                    $rewards = tt_get_view_rewards($rewardDetail['awards']);

                    $info = array(
                        'union_train_reward_id' => $unionTrainRewardId,
                        'reward_list'           => $rewards,
                        'type'                  => $staticActivityUnionTrainRewardInfo['type'],
                        'is_gain'               => (!empty($playerActivityUnionTrainInfo['gain_wheel_rewards']) && in_array($unionTrainRewardId, $playerActivityUnionTrainInfo['gain_wheel_rewards'])) ? 1 : 0,
                    );
                    $wheelRewardList[] = $info;
                    if (empty($info['is_gain'])){
                        $wheelMaxNum++;
                    }
                }
            }
        }

        $wheelMoreNum = ($wheelMaxNum < $config['wheel_more_max_num']) ? $wheelMaxNum : $config['wheel_more_max_num'];

        $gift = [];
        M('User_Activity')->getGiftTimeLimitArg($activityInfo, $gift);

        return array(
            'wheel_reward_list' => $wheelRewardList,
            'activity_info'     => $activityInfo,
            'config'            => array(
                'wheel_cost_type' => $config['wheel_cost_type'],
                'wheel_cost_num'  => $config['wheel_cost_num'],
                'wheel_more_num'  => $wheelMoreNum,
                'reset_cost_type' => $config['reset_cost_type'],
                'reset_cost_num'  => $config['reset_cost_num'],
            ),
            'is_free_reset'     => !empty($playerActivityUnionTrainInfo['is_free_reset']) ? 1 : 0,
            'is_tip'            => ($isNeedGen && !empty($playerActivityUnionTrainInfo['first_open_time'])) ? 1 : 0,
            'progress_flag'     => $this->unionTrainProgress($activityId, 1),//挑战红点,
            'exchange'          => $exchangeResult,
            'gift'              => $gift,
        );
    }

    /**
     * @desc 生成转盘奖励
     * @param $activityId
     * @param $config
     * @return array
     * @throws Exception
     */
    private function _genWheelReward($activityId, $config){
        $weightTypeList = array();
        $unionTrainRewardList = array();

        //获取联合特训奖励类型列表
        $staticActivityUnionTrainRewardTypeList = Static_Data::getActivityUnionTrainRewardTypeList($activityId);

        if (!empty($staticActivityUnionTrainRewardTypeList)){
            foreach ($staticActivityUnionTrainRewardTypeList as $row){
                $activityUnionTrainRewardByType = Static_Data::getActivityUnionTrainRewardByType($activityId, $row['type']);
                if (!empty($activityUnionTrainRewardByType)){
                    foreach ($activityUnionTrainRewardByType as $activityUnionTrainRewardByTypeRow){
                        $staticActivityUnionTrainRewardInfo = Static_Data::getActivityUnionTrainRewardInfo($activityUnionTrainRewardByTypeRow['id']);
                        if (!empty($staticActivityUnionTrainRewardInfo['show_weight']) && !empty($staticActivityUnionTrainRewardInfo['reward_detail_id'])){
                            $weightTypeList[$row['type']][$activityUnionTrainRewardByTypeRow['id']] = $staticActivityUnionTrainRewardInfo['show_weight'];
                        }
                    }
                }
            }
        }

        foreach ($config['type_num_list'] as $type => $num){
            if (!empty($weightTypeList[$type])){
                for($i = 1; $i<= $num; $i++){
                    $chosenId = tt_random_by_weight($weightTypeList[$type]);
                    if ($chosenId <= 0){
                        E(Constant_Status::CONFIG_ERROR);
                    }
                    unset($weightTypeList[$type][$chosenId]);
                    $unionTrainRewardList[] = $chosenId;
                }
            }
        }

        return $unionTrainRewardList;
    }

    /**
     * @desc 联合特训转盘
     * @param $activityId
     * @param $num
     * @return array
     * @throws Exception
     */
    public function wheel($activityId, $num){
        $this->addLock();

        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        //获取期次信息
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_UNION_TRAIN, 'reward_end_time');

        $argList = !empty($activityInfo['arg']) ? json_decode($activityInfo['arg'], true) : [];
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_UNION_TRAIN, true);
        //合服活动，消耗新的资源类型
        if($activityInfo['ptype'] == Constant_Param::ACTIVITY_TYPE_MERGE_SERVER){
            $config = array_merge($config, $argList);
        }
        if ($num > $config['wheel_more_max_num']){
            E(Constant_Status::PARAM_ERROR);
        }

        //是否已生成转盘数据
        $playerActivityUnionTrainInfo = $this->redis->getPlayerActivityUnionTrainInfo($this->uid, $activityId, $activityInfo['batch_no']);
        $playerActivityUnionTrainInfo['wheel_rewards'] = !empty($playerActivityUnionTrainInfo['wheel_rewards']) ? json_decode($playerActivityUnionTrainInfo['wheel_rewards'], true) : [];
        $playerActivityUnionTrainInfo['gain_wheel_rewards'] = !empty($playerActivityUnionTrainInfo['gain_wheel_rewards']) ? json_decode($playerActivityUnionTrainInfo['gain_wheel_rewards'], true) : [];
        $randTypeNumArr = !empty($playerActivityUnionTrainInfo['type_multiples']) ? json_decode($playerActivityUnionTrainInfo['type_multiples'], true) : [];
        $playerActivityUnionTrainInfo['score'] = !empty($playerActivityUnionTrainInfo['score']) ? $playerActivityUnionTrainInfo['score'] : 0;

        if (empty($playerActivityUnionTrainInfo['wheel_rewards'])){
            E(Constant_Status::ACTIVITY_UNION_TRAIN_NOT_GEN);
        }

        $exchange = array();
        tt_cost_to_exchange(array(array($config['wheel_cost_type'], 0,  $config['wheel_cost_num'])), $exchange, $num);

        $staticRewardIdArr = array();
        $weightList = array();
        foreach ($playerActivityUnionTrainInfo['wheel_rewards'] as $unionTrainRewardId){
            //已抽中不可再抽
            if (!empty($playerActivityUnionTrainInfo['gain_wheel_rewards']) && in_array($unionTrainRewardId, $playerActivityUnionTrainInfo['gain_wheel_rewards'])){
                continue;
            }
            $staticActivityUnionTrainRewardInfo = Static_Data::getActivityUnionTrainRewardInfo($unionTrainRewardId);
            $weightList[$staticActivityUnionTrainRewardInfo['id']] = $staticActivityUnionTrainRewardInfo['wheel_weight'];
            $staticRewardIdArr[$staticActivityUnionTrainRewardInfo['id']] = $staticActivityUnionTrainRewardInfo;
        }

        if (empty($weightList) || $num > count($weightList)){
            E(Constant_Status::ACTIVITY_UNION_TRAIN_REWARD_NUM_ERROR);
        }

        $unionTrainRewardList = array();
        $staticMultipleArr = array();
        //有稀有可免费重置(type=1)
        $hasRate = 0;

        for($i = 1; $i<= $num; $i++){
            $chosenId = tt_random_by_weight($weightList);
            if ($chosenId <= 0){
                E(Constant_Status::CONFIG_ERROR);
            }

            $playerActivityUnionTrainInfo['gain_wheel_rewards'][] = $chosenId;
            unset($weightList[$chosenId]);

            $chosenRewardInfo = $staticRewardIdArr[$chosenId];
            if ($chosenRewardInfo['type'] == 1){
                $hasRate = 1;
            }
            //倍率
            if (empty($chosenRewardInfo['type'])){
                E(Constant_Status::CONFIG_ERROR);
            }

            $type = $chosenRewardInfo['type'];

            $staticMultipleList = Static_Data::getActivityUnionTrainMultipleListByType($activityId, $type);
            if (empty($staticMultipleList)){
                E(Constant_Status::CONFIG_ERROR);
            }

            $multipleWeightList = array();
            foreach ($staticMultipleList as $staticMultipleRow){
                $staticMultipleInfo = Static_Data::getActivityUnionTrainMultipleInfo($staticMultipleRow['id']);
                $randTypeNum = !empty($randTypeNumArr[$type][$staticMultipleInfo['multiple']]) ? $randTypeNumArr[$type][$staticMultipleInfo['multiple']] : 0;
                if (!empty($staticMultipleInfo['weight']) && (empty($staticMultipleInfo['num_max']) || $randTypeNum < $staticMultipleInfo['num_max'])){
                    $multipleWeightList[$staticMultipleInfo['id']] = $staticMultipleInfo['weight'];
                }

                $staticMultipleArr[$staticMultipleInfo['id']] = $staticMultipleInfo;
            }

            if (empty($multipleWeightList)){
                E(Constant_Status::CONFIG_ERROR);
            }

            $chosenMultipleId = tt_random_by_weight($multipleWeightList);
            if ($chosenMultipleId <= 0){
                E(Constant_Status::CONFIG_ERROR);
            }

            $chosenMultipleInfo = $staticMultipleArr[$chosenMultipleId];
            if (empty($randTypeNumArr[$type][$chosenMultipleInfo['multiple']])){
                $randTypeNumArr[$type][$chosenMultipleInfo['multiple']] = 1;
            }else{
                $randTypeNumArr[$type][$chosenMultipleInfo['multiple']]++;
            }

            //获取奖励奖品
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($chosenRewardInfo['reward_detail_id']);
            tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange, $chosenMultipleInfo['multiple']);

            $unionTrainRewardList[] = array('union_train_reward_id' => $chosenId, 'multiple' => $chosenMultipleInfo['multiple'], 'type' => $type, 'reward_list' => tt_get_view_rewards($rewardDetailInfo['awards'], $chosenMultipleInfo['multiple']));
        }

        if (empty($unionTrainRewardList)){
            E(Constant_Status::PARAM_ERROR);
        }

        //--1.消耗&领奖
        $exchangeRes = M('User_Player')->exchange($exchange);

        //--2.保存已获得的奖品和类型倍数
        $updateArr = array('type_multiples' => json_encode($randTypeNumArr), 'gain_wheel_rewards' => json_encode($playerActivityUnionTrainInfo['gain_wheel_rewards']));
        //可免费重置
        if (empty($playerActivityUnionTrainInfo['is_free_reset']) && $hasRate){
            $updateArr['is_free_reset'] = 1;
        }
        $this->redis->setPlayerActivityUnionTrainInfo($this->uid, $activityId, $activityInfo['batch_no'], $updateArr, $this->playerExpireTime);

        //本次新增积分
        $currAddScore = $num*$config['score_ratio'];
        $this->redis->hIncrByPlayerActivityUnionTrainInfo($this->uid, $activityId, $activityInfo['batch_no'],array('score' => $currAddScore, 'wheel_num' => $num), $this->playerExpireTime);

        //积分一样 按最后一次集结时间正序
        $sortTime = tt_rank_decimal(tt_time());
        $newScore = $playerActivityUnionTrainInfo['score'] + $currAddScore + $sortTime;
        $activityExpireTime = $this->_getActivityExpireTime($activityInfo['reward_end_time']);
        $this->redis->addActivityUnionTrainScore($this->serverId, $activityId, $activityInfo['batch_no'], $this->uid, $newScore, $activityExpireTime);

        //活动红点重置
        M('User_Activity')->triggerFlag($activityInfo['type'], $activityInfo['id'], $activityInfo['pid'], $activityInfo['group']);

        //联合特训转盘次数
        $nowTime = tt_time();
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_UNION_TRAIN_TIMES => $num,
        ], $this->uid, $nowTime,[
            Constant_Param::ACTIVITY_UNION_TRAIN_TIMES => $activityId,
        ], tt_monday_date_format());

        $result = array(
            'exchange'   => $exchangeRes,
            'wheel_reward_list' => $unionTrainRewardList
        );

        return $result;
    }

    /**
     * @desc 联合特训重置
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function reset($activityId){
        $this->addLock();

        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        //获取期次信息
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_UNION_TRAIN, 'reward_end_time');

        $argList = !empty($activityInfo['arg']) ? json_decode($activityInfo['arg'], true) : [];
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_UNION_TRAIN, true);
        //合服活动，消耗新的资源类型
        if($activityInfo['ptype'] == Constant_Param::ACTIVITY_TYPE_MERGE_SERVER){
            $config = array_merge($config, $argList);
        }

        //是否已生成转盘数据
        $playerActivityUnionTrainInfo = $this->redis->getPlayerActivityUnionTrainInfo($this->uid, $activityId, $activityInfo['batch_no']);
        $playerActivityUnionTrainInfo['wheel_rewards'] = !empty($playerActivityUnionTrainInfo['wheel_rewards']) ? json_decode($playerActivityUnionTrainInfo['wheel_rewards'], true) : [];

        //不需要重置
        if (empty($playerActivityUnionTrainInfo['wheel_rewards'])){
            E(Constant_Status::ACTIVITY_UNION_TRAIN_RESET_ERROR);
        }

        $exchange = array();
        //是否免费重置
        if (empty($playerActivityUnionTrainInfo['is_free_reset'])){
            tt_cost_to_exchange(array(array($config['reset_cost_type'], 0,  $config['reset_cost_num'])), $exchange);
        }
        //--1.消耗&领奖
        $exchangeRes = M('User_Player')->exchange($exchange);

        //--2.保存已获得的奖品和类型倍数
        $updateArr = array('wheel_rewards' => '', 'gain_wheel_rewards' => '', 'type_multiples' => '', 'is_free_reset' => 0);
        $this->redis->setPlayerActivityUnionTrainInfo($this->uid, $activityId, $activityInfo['batch_no'], $updateArr, $this->playerExpireTime);

        $result = array(
            'exchange'   => $exchangeRes
        );

        return $result;
    }

    /**
     * @desc 获得联合特训奖励信息
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function getUnionTrainRewardInfo($activityId){
        $list = array();

        //获取联合特训奖励类型列表
        $staticActivityUnionTrainRewardTypeList = Static_Data::getActivityUnionTrainRewardTypeList($activityId);

        if (!empty($staticActivityUnionTrainRewardTypeList)){
            foreach ($staticActivityUnionTrainRewardTypeList as $row){
                $activityUnionTrainRewardByType = Static_Data::getActivityUnionTrainRewardByType($activityId, $row['type']);
                if (!empty($activityUnionTrainRewardByType)){
                    foreach ($activityUnionTrainRewardByType as $activityUnionTrainRewardByTypeRow){
                        $staticActivityUnionTrainRewardInfo = Static_Data::getActivityUnionTrainRewardInfo($activityUnionTrainRewardByTypeRow['id']);
                        if (!empty($staticActivityUnionTrainRewardInfo['reward_detail_id'])){

                            //获取奖励奖品
                            $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticActivityUnionTrainRewardInfo['reward_detail_id']);
                            if (!empty($rewardDetailInfo)){
                                $info['reward_list'] = tt_get_view_rewards($rewardDetailInfo['awards']);
                                $list[$row['type']][] = $info;
                            }
                        }
                    }
                }
            }
        }

        return $list;
    }

    /**
     * @desc 联合特训积分排名，积分一样按时间排序
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function unionTrainRankList($activityId, $pageCount, $lastIndexRank = 0){
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        //获取期次信息
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_UNION_TRAIN, 'reward_end_time');

        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_UNION_TRAIN, $activityId);
        if(empty($staticRankRewardList) ) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $scoreLimits = array();
        $maxRank = $rankMinScore = 0;
        foreach ($staticRankRewardList as $rankReward) {
            $message = Static_Data::getMessageById($rankReward['message_id']);
            $rewardDetail = Static_Data::getRewardDetailInfo($message['reward_detail_id']);
            if($rankReward['max_rank'] > $maxRank) {
                $maxRank = $rankReward['max_rank'];
            }
            if(!$rankMinScore || $rankReward['limit_num'] < $rankMinScore){
                $rankMinScore = $rankReward['limit_num'];
            }
            for($i = $rankReward['min_rank']; $i <= $rankReward['max_rank']; $i++) {
                $rankRewardList[$i] = ['rewards' => $rewardDetail, 'message_id'=>$rankReward['message_id']];
                if(empty($scoreLimits[$i]) && !empty($rankReward['limit_num'])) {
                    $scoreLimits[$i] = $rankReward['limit_num'];
                }
            }
        }
        if(empty($maxRank)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $rankList = $this->redis->getActivityUnionTrainScoreList($this->serverId, $activityId, $activityInfo['batch_no'],0, $maxRank -1, true);
        $list = $rankPlayerList = $playerRankList = [];
        $playerRank = 0;
        $isLastPage = 1;
        $lastRank = 0;
        foreach ($rankRewardList as $rank => $rankReward) {
            $intScore = $scoreLimits[$rank] ;
            $minScore = $scoreLimits[$rank];
            $currentScore = $rankList ? (int)current($rankList) : 0;
            if($currentScore >= $minScore) {
                foreach ($rankList as $playerStr => $score) {
                    $playerRankList[$playerStr] = $rank;
                    $rankPlayerList[$rank] = $playerStr;
                    unset($rankList[$playerStr]);
                    if($playerStr == $this->uid){
                        $playerRank = $rank;
                    }
                    break;
                }
            }
            if($rank <= $lastIndexRank){
                continue;
            }
            if(count($list) < $pageCount){
                $list[] = [
                    'score' => $intScore,
                    'rank' => $rank,
                ];
                $lastRank = $rank;
            }else{
                $isLastPage = 0;
            }
        }
        foreach ($list as &$item) {
            $itemPlayerInfo = [];
            if (!empty($rankPlayerList[$item['rank']])) {
                $playerId = $rankPlayerList[$item['rank']];
                //玩家信息列表
                $playerActivityUnionTrainInfo = $this->redis->getPlayerActivityUnionTrainInfo($playerId, $activityId, $activityInfo['batch_no']);
                $itemPlayerInfo = M('User_Fight')->showPlayerInfo($playerId, Model_User_Lineup::LINEUP_TYPE_SEASON);
                $itemPlayerInfo['rank'] = $item['rank'];
                $itemPlayerInfo['is_self'] = 0;
                $itemPlayerInfo['activity_score'] = $playerActivityUnionTrainInfo['score'];
                if($playerId == $this->uid){
                    $playerRank = $item['rank'];
                    $itemPlayerInfo['is_self'] = 1;
                }
            }
            $item['player_info'] = $itemPlayerInfo;
        }
        $myActivityUnionTrainInfo = $this->redis->getPlayerActivityUnionTrainInfo($this->uid, $activityId, $activityInfo['batch_no']);
        $showActivity = array();
        foreach (array('id','start_time','end_time','title','type') as $field){
            $showActivity[$field] = $activityInfo[$field];
        }
        $result = array(
            'min_score'=>$rankMinScore,
            'rank_list'=>$list,
            'rank_num'=>$maxRank,
            'activity_info'=>$showActivity,
            'last_index_id'=>$lastRank,
            'is_last_page'=>$isLastPage,
            'my'=>array(
                'activity_score'=>!empty($myActivityUnionTrainInfo['score'])?$myActivityUnionTrainInfo['score']:0,
                'rank'=>$playerRank,
                'player_info'=> M('User_Fight')->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON),
            ),
        );
        return $result;
    }

    /**
     * 排名奖励列表
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function unionTrainRankReward($activityId){
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        //获取期次信息
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_UNION_TRAIN, 'reward_end_time');

        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_UNION_TRAIN, $activityId);
        if(empty($staticRankRewardList) ) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $list = array();
        foreach ($staticRankRewardList as $minRank =>$info){
            $message = Static_Data::getMessageById($info['message_id']);
            $rewardDetail = Static_Data::getRewardDetailInfo($message['reward_detail_id']);
            $list[] = array(
                'min_rank'=>$info['min_rank'],
                'max_rank'=>$info['max_rank'],
                'limit_num'=>$info['limit_num'],
                'reward_list' => tt_get_view_rewards($rewardDetail['awards']),
            );
        }
        $result = array(
            'list'=>$list,
        );
        return $result;
    }

    /**
     * @desc 联合特训活动-结算并发奖
     * @return array|false
     * @throws Exception
     */
    public function cronSendRankReward(){
        $openServerList = Static_Data::getOpenServerList();
        if(empty($openServerList)){
            return false;
        }
        $result = array();
        $nowTime = tt_time();
        foreach ($openServerList as $openServer){
            $serverId = $openServer['id'];
            $activityList = Static_Data::getTypeLastFinishActivity($serverId, Constant_Param::ACTIVITY_UNION_TRAIN);
            if(empty($activityList)){
                continue;
            }
            foreach ($activityList as $activityRow){
                $activityInfo =  Static_Data::getServerActivityInfo($serverId, $activityRow['id']);
                if(empty($activityInfo['state']) || $activityInfo['type'] != Constant_Param::ACTIVITY_UNION_TRAIN){
                    continue;
                }
                //活动未结束
                if($nowTime < $activityInfo['end_time']){
                    continue;
                }
                //结束超3天不再结算
                if($nowTime > $activityInfo['end_time'] + 86400 * 3){
                    continue;
                }
                $this->redis->triggerFinishActivityUnionTrain($activityInfo['id'], $serverId);

                //回收道具
                $argList = json_decode($activityInfo['arg'], true);
                if(!empty($argList['recycle_item_id']) && !empty($argList['recycle_message'])){
                    $this->redis->triggerRecycleActivityUnionTrainItem($activityInfo['id'], $serverId);
                }
                $result[$activityRow['id']][$serverId] = $serverId;
                Redis()->commitMulti();
            }
        }
        return $result;
    }

    /**
     * 结算球员集结活动
     * @param $activityId
     * @param $serverId
     * @return bool
     * @throws Exception
     */
    public function queueFinishActivityUnionTrain($activityId, $serverId){
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($serverId, $activityId);
        if(empty($activityInfo['state']) || $activityInfo['type'] != Constant_Param::ACTIVITY_UNION_TRAIN){
            return false;
        }
        if($nowTime < $activityInfo['end_time']){
            return false;
        }
        if($nowTime > $activityInfo['end_time'] + 86400 * 7){
            return false;
        }
        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_UNION_TRAIN, $activityId);
        if(empty($staticRankRewardList) ) {
            return false;
        }

        $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);

        $scoreLimits = array();
        $maxRank = 0;
        foreach ($staticRankRewardList as $rankReward) {
            $message = Static_Data::getMessageById($rankReward['message_id']);
            $rewardDetail = Static_Data::getRewardDetailInfo($message['reward_detail_id']);
            if($rankReward['max_rank'] > $maxRank) {
                $maxRank = $rankReward['max_rank'];
            }
            for($i = $rankReward['min_rank']; $i <= $rankReward['max_rank']; $i++) {
                $rankRewardList[$i] = ['rewards' => $rewardDetail, 'message_id'=>$rankReward['message_id']];
                if(empty($scoreLimits[$i]) && !empty($rankReward['limit_num'])) {
                    $scoreLimits[$i] = $rankReward['limit_num'];
                }
            }
        }
        if(empty($maxRank) || empty($rankRewardList)){
            return false;
        }
        $rankList = $this->redis->getActivityUnionTrainScoreList($serverId, $activityId, $activityInfo['batch_no'], 0, $maxRank -1, true);
        if(empty($rankList)){
            return false;
        }

        $list = $rankPlayerList = $playerRankList = [];
        foreach ($rankRewardList as $rank => $rankReward) {
            $intScore = $scoreLimits[$rank] ;
            $minScore = $scoreLimits[$rank];
            $currentScore = $rankList ? (int)current($rankList) : 0;
            if($currentScore >= $minScore) {
                $intScore = $currentScore;
                foreach ($rankList as $playerStr => $score) {
                    $playerRankList[$playerStr] = $rank;
                    $rankPlayerList[$rank] = $playerStr;
                    unset($rankList[$playerStr]);
                    break;
                }
            }
        }
        if(empty($playerRankList) || empty($rankPlayerList)){
            return false;
        }
        $lockKey = tt_create_rkey(array('CRON_FINISH_ACTIVITY_UNION_TRAIN_LOCK', $serverId, $activityId, $activityInfo['batch_no']));
        $lockRes = $this->addLock($lockKey,  86400 * 8, false);
        if(!$lockRes){
            return false;
        }
        foreach ($rankPlayerList as $finalRank=>$rankUid){
            Redis()->clear();
            //玩家信息列表
            $playerActivity = $this->redis->getPlayerActivityUnionTrainInfo($rankUid, $activityId, $activityInfo['batch_no']);
            if(!empty($playerActivity['finish_time']) || !empty($playerActivity['finish_rank'])){
                continue;
            }
            $playerScore = !empty($playerActivity['score'])?$playerActivity['score']:0;
            if(empty($playerScore) || empty($scoreLimits[$finalRank]) || $playerScore < $scoreLimits[$finalRank]){
                continue;
            }
            if(empty($playerRankList[$rankUid]) || $playerRankList[$rankUid] != $finalRank){
                continue;
            }
            if(!empty($rankRewardList[$finalRank]['message_id'])){
                $this->setPlayerId($rankUid);
                $message = Static_Data::getMessageById($rankRewardList[$finalRank]['message_id']);
                M('User_Message')->createPlayerMessage($message, array($finalRank));
                //结算时间
                $this->redis->setPlayerActivityUnionTrainInfo($rankUid, $activityId, $activityInfo['batch_no'], array('finish_time'=>$nowTime, 'finish_rank'=>$finalRank), $this->playerExpireTime);
                Redis()->commitMulti();
            }
        }

        return true;
    }

    private function _getActivityExpireTime($time){
        return $time + 86400 * 15;
    }

    /**
     * @desc 获取联合特训挑战列表
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function unionTrainProgress($activityId, $flag = 0){
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            if($flag){
                return 0;
            }
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_UNION_TRAIN){
            if($flag){
                return 0;
            }
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);

        $playerActivityUnionTrainInfo = $this->redis->getPlayerActivityUnionTrainInfo($this->uid, $activityId, $activityInfo['batch_no']);
        //玩家集结次数
        $playerNum = !empty($playerActivityUnionTrainInfo['wheel_num'])?$playerActivityUnionTrainInfo['wheel_num']:0;
        $detailList = Static_Data::activityAchievementProgressList($activityId);
        $progressList = array();
        $unFinishProgress = 0;
        if(!empty($detailList)){
            foreach ($detailList as $progress=>$ids){
                foreach ($ids as $id){
                    $detailInfo = Static_Data::activityAchievementProgressById($id);
                    if(empty($detailInfo['state'])){
                        continue;
                    }
                    $detailInfo['reward_time'] = !empty($playerActivityUnionTrainInfo['progress_list'][$id])?$playerActivityUnionTrainInfo['progress_list'][$id]:0;
                    if($playerNum >= $detailInfo['need_num'] && empty($detailInfo['reward_time']) && $flag){
                        return 1;
                    }
                    if(!isset($progressList[$progress])){
                        $progressList[$progress] = array();
                    }
                    $rewardDetail = Static_Data::getRewardDetailInfo($detailInfo['reward_detail_id']);
                    $detailInfo['reward_list'] = tt_get_view_rewards($rewardDetail['awards']);
                    unset($detailInfo['reward_detail_id'],$detailInfo['sort'],$detailInfo['state']);
                    $progressList[$progress][] = $detailInfo;
                    if(empty($detailInfo['reward_time']) && !$unFinishProgress){
                        $unFinishProgress = $progress;
                    }
                }
            }
        }
        if($flag){
            return 0;
        }
        ksort($progressList);
        $playerProgress = !empty($unFinishProgress)?$unFinishProgress-1:count($progressList)-1;
        $result = array(
            'list'=>array_values($progressList),
            'player_num'=>$playerNum,
            'player_progress'=>$playerProgress
        );
        return $result;
    }

    /**
     * @desc 进度领奖
     * @param $id
     * @return array
     * @throws Exception
     */
    public function unionTrainRewardProgress($id){
        $this->addLock();
        $detailInfo = Static_Data::activityAchievementProgressById($id);
        if(empty($detailInfo['state']) || empty($detailInfo['activity_id'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        $activityId = $detailInfo['activity_id'];
        $activityInfo =  Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_UNION_TRAIN){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }

        $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);

        $playerActivityUnionTrainInfo = $this->redis->getPlayerActivityUnionTrainInfo($this->uid, $activityId, $activityInfo['batch_no']);
        //玩家集结次数
        $playerNum = !empty($playerActivityUnionTrainInfo['wheel_num'])?$playerActivityUnionTrainInfo['wheel_num']:0;
        //次数不足
        if(empty($playerNum) || $playerNum < $detailInfo['need_num']){
            E(Constant_Status::ACTIVITY_NOT_ENOUGH);
        }
        //已领奖
        if(!empty($playerActivityUnionTrainInfo['progress_list'][$id])){
            E(Constant_Status::ACTIVITY_REWARD_RECEIVED);
        }
        //获取奖励奖品
        $rewardDetailRow = Static_Data::getRewardDetailInfo($detailInfo['reward_detail_id']);
        if(empty($rewardDetailRow['awards'])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $exchange = array();
        tt_reward_to_exchange($rewardDetailRow['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        $playerActivityUnionTrainInfo['progress_list'][$id] = $playerNum;
        $this->redis->setPlayerActivityUnionTrainInfo($this->uid, $activityId, $activityInfo['batch_no'], array('progress_list'=>json_encode($playerActivityUnionTrainInfo['progress_list'])), $this->playerExpireTime);
        //活动红点重置
        M('User_Activity')->triggerFlag($activityInfo['type'], $activityInfo['id'], $activityInfo['pid'], $activityInfo['group']);
        $result = array(
            'player_num'=>$playerNum,
            'exchange' => $exchangeResult,
        );
        return $result;
    }

    /**
     * 回收联合特训活动道具
     * @param $activityId
     * @param $serverId
     * @return bool
     * @throws Exception
     */
    public function queueRecycleActivityUnionTrainItem($activityId, $serverId){
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($serverId, $activityId);
        if(empty($activityInfo['state']) || $activityInfo['type'] != Constant_Param::ACTIVITY_UNION_TRAIN){
            return false;
        }
        if($nowTime < $activityInfo['end_time']){
            return false;
        }
        if($nowTime > $activityInfo['end_time'] + 86400 * 7){
            return false;
        }
        //转换玩家剩余道具为钻石
        $argList = json_decode($activityInfo['arg'], true);
        if(empty($argList['recycle_item_id'])  || empty($argList['recycle_message'])){
            return false;
        }
        $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);
        $recycleUids = array();
        $staticItem = Static_Data::getItemInfo($argList['recycle_item_id']);
        $staticMessage = Static_Data::getMessageById($argList['recycle_message']);
        if(empty($staticItem['batch_no']) || empty($staticMessage)){
            return false;
        }

        $playerBagList = Dao("Game_PlayerBagBatch")->querySql("SELECT  pb.* FROM  player_bag_batch pb JOIN player p ON pb.player_id = p.id AND p.server_id = ? AND pb.item_id = ? AND  pb.num > 0 AND pb.batch_no = ? AND p.expire_time >= ? ", array($serverId, $argList['recycle_item_id'], $staticItem['batch_no'], $nowTime));
        if(empty($playerBagList)) {
            return false;
        }
        $lockKey = tt_create_rkey(array('CRON_RECYCLE_ACTIVITY_UNION_TRAIN_ITEM_LOCK', $serverId, $activityId, $activityInfo['batch_no']));
        $lockRes = $this->addLock($lockKey,  86400 * 8, false);
        if(!$lockRes){
            return false;
        }

        foreach ($playerBagList as $row){
            Redis()->clear();
            if(!empty($row['num']) && !empty($row['player_id']) && !isset($recycleUids[$row['player_id']])){
                $playerBagInfo = Redis('PlayerBag')->getBatchItemInfo($row['player_id'], $argList['recycle_item_id'], $staticItem['batch_no'], array('num'));
                if(empty($playerBagInfo['num']) || $playerBagInfo['num'] <= 0){
                    continue;
                }
                $costItemNum = $row['num'];
                //以redis数量为准
                if($row['num'] != $playerBagInfo['num']){
                    $costItemNum = $playerBagInfo['num'];
                }

                $playerId = $row['player_id'];
                $recycleUids[$playerId] = $costItemNum;
                $player = Redis('Player')->getPlayerById($playerId, ['expire_time', 'server_id']);
                //过期不处理
                if($player['expire_time'] < $nowTime){
                    continue;
                }
                if(empty($player['server_id']) || $player['server_id'] != $serverId){
                    continue;
                }
                $playerActivity = $this->redis->getPlayerActivityUnionTrainInfo($playerId, $activityId, $activityInfo['batch_no']);
                //玩家没有参与此活动
                if(empty($playerActivity['wheel_num'])){
                    //continue;
                }
                if(!empty($playerActivity['recycle_item'])){
                    continue;
                }
                M('User_Player')->setPlayerId($playerId);
                $exchange = array();
                tt_cost_to_exchange(array(array(Constant_Param::AWARD_TYPE_ITEM, $argList['recycle_item_id'], $costItemNum, 0, $staticItem['batch_no'])), $exchange);
                try {
                    $exchangeResult = M('User_Player')->setPlayerId($playerId)->exchange($exchange);
                } catch (Exception $e) {
                    continue;
                }
                //发送奖励邮件
                M('User_Message')->setPlayerId($playerId)->createPlayerMessage($staticMessage, array($costItemNum), $staticMessage['reward_detail_id'], $costItemNum);
                //记录回收道具数量
                $this->redis->setPlayerActivityUnionTrainInfo($playerId, $activityId,$activityInfo['batch_no'], array('recycle_item'=>$costItemNum), $player['expire_time']);
                //add TraceLog
                M('Common_Tracer')->trace(Model_Common_Tracer::TRADE_ITEM_TYPE, $playerId, $costItemNum, $argList['recycle_item_id'], array($activityId, $staticItem['batch_no'],$argList['recycle_message'],$staticMessage['reward_detail_id']));
                Redis()->commitMulti();
            }
        }
        return true;
    }
}

