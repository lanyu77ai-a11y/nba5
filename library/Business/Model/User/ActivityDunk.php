<?php
class Model_User_ActivityDunk extends Model_User_Activity{
    private $redis;

    //评委数量
    const JUDGE_NUM = 5;

    //points_reward 的类型
    const POINTS_REWARD_TYPE = 3;

    //成就(1=使用球员进入N轮 2=N次满分扣篮))
    const ACHIEVEVMENT_MEMBER_CHAMPION = 1;
    const ACHIEVEVMENT_FUll_SCORE = 2;

    //简单模式
    const DIFFICULT_EASY = 1;
    //普通模式
    const DIFFICULT_NORMAL = 2;
    //困难模式
    const DIFFICULT_HARD = 3;

    //满分
    const FULL_SCORE = 50;
    public function __construct(){
        parent::__construct();
        $this->redis = Redis('ActivityDunk');
    }

    /**
     * 灌篮大赛首页
     * @param $activityId
     * @return array[]
     */
    public function index($activityId){
        $staticActivityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($staticActivityInfo, Constant_Param::ACTIVITY_DUNK, 'reward_end_time');
        $saveFlag = 0;
        $playerDunkPeriod = $this->redis->getPlayerDunkPeriod($activityId, $staticActivityInfo['batch_no'], $this->uid);
        if(empty($playerDunkPeriod)){
            $playerDunkPeriod = array(
                'player_id'=> $this->uid,
                'batch_no'=> $staticActivityInfo['batch_no'],
                'last_id'=>0,
                'reward_score'=>0,
                'state'=>0,
                //冠军手气值
                'lucky'=>0,
                //双50满分冠军保底手气值
                'full_credit_lucky'=>0,
                //各个排名奖励手气值
                'reward_lucky'=>array(1=>0,2=>0,3=>0,4=>0),
                'achieve_list'=> array(),
                'score_list'=> array(),
            );
            $saveFlag = 1;
        }

        //玩家选择的类型（扣篮难度）
        $playerDunkPeriod['difficulty_types'] = !empty($playerDunkPeriod['difficulty_types']) ? json_decode($playerDunkPeriod['difficulty_types'], true) : array();

        if(!empty($playerDunkPeriod['state']) && !empty($playerDunkPeriod['last_id'])){
            $playerDunkDetail = $this->redis->getPlayerDunkDetail($playerDunkPeriod['last_id']);
            //上一次扣篮还未结束
            if(isset($playerDunkDetail['end_time']) && empty($playerDunkDetail['end_time'])){
                if($playerDunkPeriod['state'] == 2){
                    $playerDunkPeriod['position'] = $playerDunkDetail['position'];
                    $selectMember = Static_Data::getDunkMemberById($playerDunkDetail['member_id']);
                    $selectMember['expert_move'] = array_values($selectMember['expert_move']);
                    $playerDunkPeriod['select_member'] = $selectMember;
                    $npcList = explode('|' , $playerDunkDetail['npc']);
                    foreach ($npcList as $npcId){
                        $playerDunkPeriod['npc_list'][] = Static_Data::getDunkMemberById($npcId);
                    }
                }
            }
        }
        //保存信息
        if($saveFlag){
            $this->redis->setPlayerDunkPeriod($activityId, $staticActivityInfo['batch_no'], $this->uid, $playerDunkPeriod, $this->playerExpireTime);
        }

        $achieveList = $this->achieveMentList($activityId);
        $playerDunkPeriod['achieve_total_num'] = $achieveList['total_num'];
        $playerDunkPeriod['achieve_finish_num'] = $achieveList['finish_num'];
        $playerDunkPeriod['achieve_reward_num'] = $achieveList['unreceive_reward_num'];
        //基础配置
        $randConf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DUNK_NPC_CONF , true);
        $playerDunkPeriod['difficulty_rate'] = $randConf['difficulty_rate'];

        $flag = $this->getActivityDunkRed($staticActivityInfo);

        $args = json_decode($staticActivityInfo['arg'], true);
        $awardInfo = array();
        if(!empty($args['join_reward_detail_id'])) {
            $rewardInfo = Static_Data::getRewardDetailInfo($args['join_reward_detail_id']);
            $awardInfo = tt_get_view_rewards($rewardInfo['awards']);
        }

        unset($playerDunkPeriod['player_id']);
        $result = array(
            'info'=>$playerDunkPeriod,
            'flag'=>$flag,
            'join_reward_info'=>$awardInfo,
            'content' => $staticActivityInfo['content'],
        );
        return $result;
    }

    /**
     * 玩家参与1次扣篮大赛
     */
    public function join($activityId){
        $this->addLock();
        $staticActivityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($staticActivityInfo, Constant_Param::ACTIVITY_DUNK, 'reward_end_time');
        $args = json_decode($staticActivityInfo['arg'], true);
        if(empty($args['cost_type']) || empty($args['cost_num']) || empty($args['join_reward_detail_id'])) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $nowTime = tt_time();
        $playerDunkPeriod = $this->redis->getPlayerDunkPeriod($activityId, $staticActivityInfo['batch_no'], $this->uid);
        if(empty($playerDunkPeriod)){
            E(Constant_Status::PARAM_ERROR);
        }
        if(!empty($playerDunkPeriod['state']) && !empty($playerDunkPeriod['last_id'])){
            $playerDunkDetail = $this->redis->getPlayerDunkDetail($playerDunkPeriod['last_id']);
            //上一次扣篮还未结束
            if(isset($playerDunkDetail['end_time']) && empty($playerDunkDetail['end_time'])){
                E(Constant_Status::LAST_DUNK_NOT_FINISH);
            }
        }

        //活动统计
        M('Common_Tracer')->setArgs(array(4 => $activityId));
        $exchange = array();

        $costType = $args['cost_type'];
        $costNum = $args['cost_num'];
        $costTypeField = Constant_HashMap::$resourceDes[$costType];

        $playerResource = Redis('Resource')->getById($this->uid, array($costTypeField));
        $hasTicket = (int)$playerResource[$costTypeField];

        $diamondRatio = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DIAMOND_RATIO, true);

        if($hasTicket < $costNum && !empty($diamondRatio[$costType])){
            //券不足，使用钻石抵扣
            M("User_Resource")->diamondDeduction($costType, $costNum, $exchange);
        }else{
            tt_cost_to_exchange(array(array($costType, 0, $costNum)), $exchange);
        }

        //参与奖励
        $rewardInfo = Static_Data::getRewardDetailInfo($args['join_reward_detail_id']);
        tt_reward_to_exchange($rewardInfo['awards'], $exchange);

        $exchangeResult =  M('User_Player')->exchange($exchange);
        //创建新一次的扣篮信息
        $newDetailId = $this->redis->getNewActivityDunkDetailId();
        $newDetailData = array(
            'id'=>$newDetailId,
            'player_id'=>$this->uid,
            'activity_id'=>$activityId,
            'batch_no'=> $staticActivityInfo['batch_no'],
            'times'=>1,
            'create_time'=>$nowTime,
            'cost_time'=>$nowTime,
            'end_time'=>0,
            'player_rank'=>0,
            'member_id'=>0,
            'npc'=>'',
            'difficulty_type'=>0,
            'reward_index'=>0,
            'trigger_lucky'=>0,
        );
        $this->redis->setPlayerDunkDetail($newDetailId, $newDetailData, $this->playerExpireTime);
        $playerDunkPeriod['last_id'] = $newDetailId;
        $playerDunkPeriod['state'] = 1;
        //增加积分
        $this->redis->setPlayerDunkPeriod($activityId, $staticActivityInfo['batch_no'], $this->uid, $playerDunkPeriod, $this->playerExpireTime);
        $result = $playerDunkPeriod;
        return array(
            'exchange'=> $exchangeResult,
            'result' => $result,
        );
    }

    /**
     * 保存玩家扣篮选择难度
     * @param $activityId
     * @param $difficultyTypes
     * @return bool|int
     * @throws Exception
     */
    public function saveDunkDifficultyTypes($activityId, $difficultyTypes) {
        $this->addLock();
        $staticActivityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($staticActivityInfo, Constant_Param::ACTIVITY_DUNK, 'reward_end_time');
        $times = 10;
        if(count($difficultyTypes) != $times) {
            return Constant_Status::PARAM_ERROR;
        }
        $playerDunkPeriod['difficulty_types'] = $difficultyTypes;
        $this->redis->setPlayerDunkPeriod($activityId, $staticActivityInfo['batch_no'], $this->uid, $playerDunkPeriod, $this->playerExpireTime);
        return true;
    }

    /**
     * 参与10次
     * @param $activityId
     * @return array|bool|int|string
     */
    public function joinMore($activityId){
        $this->addLock();
        $times = 10;
        $nowTime = tt_time();
        $staticActivityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($staticActivityInfo, Constant_Param::ACTIVITY_DUNK, 'reward_end_time');

        $args = json_decode($staticActivityInfo['arg'], true);
        if(empty($args['cost_type']) || empty($args['cost_num']) || empty($args['join_reward_detail_id'])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $playerDunkPeriod = $this->redis->getPlayerDunkPeriod($activityId, $staticActivityInfo['batch_no'], $this->uid);

        if(empty($playerDunkPeriod)){
            E(Constant_Status::PARAM_ERROR);
        }

        //扣篮设置难度
        $difficultyTypes = array();
        if(!empty($playerDunkPeriod['difficulty_types'])) {
            $difficultyTypes = json_decode($playerDunkPeriod['difficulty_types'], true);
        }

        $lastId = $playerDunkPeriod['last_id'];
        if(!empty($playerDunkPeriod['state']) && !empty($playerDunkPeriod['last_id'])){
            $playerDunkDetail = $this->redis->getPlayerDunkDetail($playerDunkPeriod['last_id']);
            //上一次扣篮还未结束
            if(isset($playerDunkDetail['end_time']) && empty($playerDunkDetail['end_time'])){
                E(Constant_Status::LAST_DUNK_NOT_FINISH);
            }
        }
        //消耗资源
        $exchange = array();
        $costType = $args['cost_type'];
        $costNum = $args['cost_num'] * $times;
        $costTypeField = Constant_HashMap::$resourceDes[$costType];

        $playerResource = Redis('Resource')->getById($this->uid, array($costTypeField));
        $hasTicket = (int)$playerResource[$costTypeField];

        $diamondRatio = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DIAMOND_RATIO, true);

        if($hasTicket < $costNum && !empty($diamondRatio[$costType])){
            //券不足，使用钻石抵扣
            M("User_Resource")->diamondDeduction($costType, $costNum, $exchange);
        }else{
            tt_cost_to_exchange(array(array($costType, 0, $costNum)), $exchange);
        }

        //随机权重
        $randConf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DUNK_NPC_CONF , true);
        if(empty($randConf['quality_weight']) || empty($randConf['quality_num'])){
            return Constant_Status::PARAM_ERROR;
        }

        //N次满分扣篮
        $achieveFullScoreList = Static_Data::getDunkFullScoreAchieveList();
        $scoreInfoList = array();
//        $timesRawId = $this->getCreateId('player_dunk_10');
        //循环10次
        for ($time = 1; $time <= $times; $time ++){
            //随机一个位置
            $position = rand(1, 6);
            //是否触发保底
            $isTriggerLucky = 0;
            if($playerDunkPeriod['lucky'] >= $randConf['lucky']){
                $isTriggerLucky = 1;
            }
            $randResult = $this->randMember($position, $randConf, $isTriggerLucky);
            list($npcList , $selectMember , $memberList , $npcStr) = $randResult;

            $memberId = $selectMember['id'];
            $playerMember = Static_Data::getDunkMemberById($memberId);
            $memberList = array($playerMember);
            foreach ($npcStr as $npcId){
                $memberList[] = Static_Data::getDunkMemberById($npcId);
            }
            //困难模式按选择球员擅长动作难度
            //根据困难模式随机一个动作
            $difficultyType = $difficultyTypes[$time] ?? self::DIFFICULT_HARD;
            $moveList = Static_Data::getDunkDifficultMoveList($difficultyType);
            if(empty($moveList)){
                E(Constant_Status::PARAM_ERROR);
            }

            $matchResult = $this->startMatch($staticActivityInfo, $playerDunkPeriod ,$exchange ,$randConf , $memberId , $moveList , $memberList,$achieveFullScoreList,$difficultyType);

            //创建新一次的扣篮信息
            $newDetailId = $this->redis->getNewActivityDunkDetailId();
            $newDetailData = array(
                'id'=>$newDetailId,
                'player_id'=>$this->uid,
                'activity_id'=>$activityId,
                'batch_no'=>$staticActivityInfo['batch_no'],
                'times'=>$times,
//                'times_raw_id'=>$timesRawId,
                'create_time'=>$nowTime,
                'cost_time'=>$nowTime,
                'end_time'=>$nowTime,
                'player_rank'=>$matchResult['player_rank'],
                'member_id'=>$selectMember['id'],
                'npc'=>implode('|' , $npcStr),
                'difficulty_type'=>$difficultyType,
                'reward_index'=>$matchResult['lucky_detail_id'],
                'trigger_lucky'=>$matchResult['trigger_lucky'],
                'trigger_full_credit_lucky'=>$matchResult['trigger_full_credit_lucky'],
                'round'=>$matchResult['round'],
                'position'=>$position,
                'first_score'=>$matchResult['first_score'],
                'second_score'=>$matchResult['second_score'],
            );
            $scoreInfoList[] = $matchResult;
            //设置过期时间
            $this->redis->setPlayerDunkDetail($newDetailId, $newDetailData, $this->playerExpireTime);
            $lastId = $newDetailId;
        }

        //参与奖励
        $rewardInfo = Static_Data::getRewardDetailInfo($args['join_reward_detail_id']);
        tt_reward_to_exchange($rewardInfo['awards'], $exchange, $times);

        //活动统计
        M('Common_Tracer')->setArgs(array(4 => $activityId));
        $exchangeResult =  M('User_Player')->exchange($exchange);

        //10次都结束
        $playerDunkPeriod['last_id'] = $lastId;
        $playerDunkPeriod['state'] = 0;
        $this->redis->setPlayerDunkPeriod($activityId, $staticActivityInfo['batch_no'], $this->uid, $playerDunkPeriod, $this->playerExpireTime);
        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $staticActivityInfo['type'], $staticActivityInfo['pid'], $staticActivityInfo['group']);
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);
        $result = array(
            'times' => $times,
            'list' => $scoreInfoList,
            'exchange' => $exchangeResult,
        );
        return $result;
    }

    /**
     * 灌篮球员列表
     * @param $activityId
     * @return array|int
     */
    public function getMemberList($activityId){
        //活动批次号
        $staticActivityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($staticActivityInfo, Constant_Param::ACTIVITY_DUNK, 'reward_end_time');
        $playerDunkPeriod = $this->redis->getPlayerDunkPeriod($activityId, $staticActivityInfo['batch_no'], $this->uid, array('last_id', 'state'));
        if(empty($playerDunkPeriod['last_id'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $memberList = Static_Data::getDunkMemberList();
        shuffle($memberList);
        $result = array(
            'list'=>$memberList,
        );
        return $result;
    }

    /**
     * 随机球员
     * @param $position
     * @param int $isTriggerLucky:是否触发保底
     * @return array|int
     */
    private function randMember($position, $randConf, $isTriggerLucky = 0){
        //系统随机3个NPC球员
        $qualityWeight = $randConf['quality_weight'];
        $qualityNum = $randConf['quality_num'];

        if($isTriggerLucky){
            //保底必出金卡
            $qualityType = 1;
        }else{
            //随机品质
            $qualityType = tt_random_by_weight($qualityWeight);
        }
        $memberList = Static_Data::getDunkMemberList();
        if(empty($memberList)){
            E(Constant_Status::CONFIG_ERROR);
        }
        if(!tt_is_int($position) || $position < 1 && $position > count($memberList)){
            E(Constant_Status::PARAM_ERROR);
        }
        $selectPos = -1;
        shuffle($memberList);
        $selectMember = $npcList = $npcStr = array();
        $quliatyList[$qualityType] = 1;
        foreach ($memberList as $pos =>$row){
            if($row['quality_type'] == $qualityType && empty($selectMember)){
                $selectMember = $row;
                $selectPos = $pos;
            }else{
                //每个品质球员数量
                if(!isset($quliatyList[$row['quality_type']]) || $quliatyList[$row['quality_type']] < $qualityNum[$row['quality_type']]){
                    if(!isset($quliatyList[$row['quality_type']])){
                        $quliatyList[$row['quality_type']] = 0;
                    }
                    $npcList[] = $row;
                    $npcStr[] = $row['id'];
                    $quliatyList[$row['quality_type']] ++;
                }
            }
        }

        //3名Npc
        if(empty($selectMember) || count($npcList) < array_sum($qualityNum) - 1){
            E(Constant_Status::CONFIG_ERROR);
        }

        //更新位置
        if($selectPos != $position -1){
            $memberList[$selectPos] = $memberList[$position - 1];
            $memberList[$position - 1] = $selectMember;
        }

        $difficultyType = 0;
        if(!empty($selectMember['expert_move'])){
            $expertMove = current($selectMember['expert_move']);
            $difficultyType = $expertMove['difficulty_type'];
        }
        return array($npcList, $selectMember, $memberList, $npcStr, $difficultyType);
    }

    /**
     * 玩家选择出战球员
     * @param $activityId
     * @param $position
     * @return array|bool|int
     */
    public function selectMember($activityId , $position){
        $this->addLock();
        $staticActivityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($staticActivityInfo, Constant_Param::ACTIVITY_DUNK, 'reward_end_time');
        $playerDunkPeriod = $this->redis->getPlayerDunkPeriod($activityId, $staticActivityInfo['batch_no'], $this->uid, array('last_id', 'state', 'lucky'));
        if(empty($playerDunkPeriod['last_id']) || empty($playerDunkPeriod['state'])){
            return Constant_Status::PARAM_ERROR;
        }
        $playerDunkDetail = $this->redis->getPlayerDunkDetail($playerDunkPeriod['last_id']);

        //尚未消耗资源
        if(empty($playerDunkDetail['cost_time'])){
            E(Constant_Status::PARAM_ERROR);
        }
        //已经选过球员
        if($playerDunkDetail['member_id']){
            E(Constant_Status::DUNK_SELECT_MEMBER_FINISH);
        }

        //已经结束
        if($playerDunkDetail['end_time']){
            E(Constant_Status::DUNK_IS_FINISHED);
        }

        //只有1次需要选球员
        if($playerDunkDetail['times'] != 1){
            E(Constant_Status::PARAM_ERROR);
        }

        $randConf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DUNK_NPC_CONF , true);
        //冠军保底手气值 || 随机权重
        if(empty($randConf['lucky']) || empty($randConf['quality_weight']) || empty($randConf['quality_num'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        //触发保底
        $isTriggerLucky = 0;
        if($playerDunkPeriod['lucky'] >= $randConf['lucky']){
            $isTriggerLucky = 1;
        }

        $randResult = $this->randMember($position , $randConf , $isTriggerLucky);

        list($npcList , $selectMember , $memberList , $npcStr) =  $randResult;

        //保存信息
        $update = array(
            'position'=>$position,
            'member_id'=>$selectMember['id'],
            'npc'=>implode('|' , $npcStr)
        );
        $this->redis->setPlayerDunkDetail($playerDunkPeriod['last_id'], $update, $this->playerExpireTime);
        $this->redis->setPlayerDunkPeriod($activityId, $staticActivityInfo['batch_no'], $this->uid, array('state' => 2), $this->playerExpireTime);
        $selectMember['expert_move'] = array_values($selectMember['expert_move']);
        $result = array(
            'npc_list'=>$npcList,
            'select_member'=>$selectMember,
            'position'=>$position,
            'member_list'=>$memberList,
        );
        return $result;
    }

    /**
     * 选择困难模式
     * 开始挑战
     * @param $activityId
     * @param $difficultyType
     * @return array
     */
    public function start($activityId , $difficultyType){
        $this->addLock();
        $staticActivityInfo = $this->getActivityInfo($activityId);
        if(empty($staticActivityInfo['arg'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $this->checkActivity($staticActivityInfo, Constant_Param::ACTIVITY_DUNK, 'reward_end_time');
        $playerDunkPeriod = $this->redis->getPlayerDunkPeriod($activityId, $staticActivityInfo['batch_no'], $this->uid, array('achieve_list', 'state', 'last_id', 'reward_score', 'score_list', 'lucky'));
        if(empty($playerDunkPeriod['last_id']) || empty($playerDunkPeriod['state'])){
            E(Constant_Status::DUNK_NOT_START);
        }
        $playerDunkDetail = $this->redis->getPlayerDunkDetail($playerDunkPeriod['last_id']);
        //尚未消耗资源
        if(empty($playerDunkDetail['cost_time'])){
            E(Constant_Status::DUNK_NOT_START);
        }

        //还未选过球员
        if(empty($playerDunkDetail['member_id']) || empty($playerDunkDetail['npc'])){
            E(Constant_Status::DUNK_UNSELECT_MEMBER);
        }

        //已经结束
        if($playerDunkDetail['end_time']){
            E(Constant_Status::DUNK_IS_FINISHED);
        }
        //根据困难模式随机一个动作
        $moveList = Static_Data::getDunkDifficultMoveList($difficultyType);
        if(empty($moveList)){
            E(Constant_Status::PARAM_ERROR);
        }
        $randConf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DUNK_NPC_CONF , true);
        //冠军保底手气值
        if(empty($randConf['lucky'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $exchange = array();
        $memberId = $playerDunkDetail['member_id'];
        $playerMember = Static_Data::getDunkMemberById($memberId);
        $npc = explode("|" , $playerDunkDetail['npc']);
        $memberList = array($playerMember);
        foreach ($npc as $npcId){
            $memberList[] = Static_Data::getDunkMemberById($npcId);
        }
        //N次满分扣篮
        $achieveFullScoreList = Static_Data::getDunkFullScoreAchieveList();
        $matchResult = $this->startMatch($staticActivityInfo,  $playerDunkPeriod, $exchange, $randConf, $memberId, $moveList, $memberList, $achieveFullScoreList, $difficultyType);

        //活动统计
        M('Common_Tracer')->setArgs(array(4 => $activityId, 3 => $difficultyType));

        //发奖
        $addResult =  M('User_Player')->exchange($exchange);

        $playerDunkDetail['end_time'] = tt_time();
        $playerDunkDetail['difficulty_type'] = $difficultyType;
        $playerDunkDetail['player_rank'] = $matchResult['player_rank'];
        $playerDunkDetail['reward_index'] = $matchResult['lucky_detail_id'];
        $playerDunkDetail['trigger_lucky'] = $matchResult['trigger_lucky'];
        $playerDunkDetail['trigger_full_credit_lucky'] = $matchResult['trigger_full_credit_lucky'];
        $playerDunkDetail['round'] = $matchResult['round'];
        $playerDunkDetail['first_score'] = $matchResult['first_score'];
        $playerDunkDetail['second_score'] = $matchResult['second_score'];

        $playerDunkPeriod['state'] = 0;
        $this->redis->setPlayerDunkDetail($playerDunkPeriod['last_id'], $playerDunkDetail, $this->playerExpireTime);
        $this->redis->setPlayerDunkPeriod($activityId, $staticActivityInfo['batch_no'], $this->uid, $playerDunkPeriod, $this->playerExpireTime);

        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $staticActivityInfo['type'], $staticActivityInfo['pid'], $staticActivityInfo['group']);
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);
        //消耗
        return array(
            'exchange' => $addResult,
            'match_result' => $matchResult,
        );
    }

    private function rollExtraReward($rankLucky, &$userLucky) {
        $bingoType = (int)$rankLucky["bingo_type"]; // 配置手气类型 0无 1重置 2不重置
        $bingo = (int)$rankLucky["bingo"]; // 配置手气值
        $debingo = (int)$rankLucky["debingo"]; // 配置反手气值
        $luckyId = $rankLucky['lucky_id'];

        if ($bingoType > 0) {
            ++$userLucky;
        }

        $extraRewardList = Static_Data::getActivityDunkExtraRewardList($luckyId);
        // 构建抽奖数组
        $roll = array();
        foreach ($extraRewardList as $extraRewardId => $v) {
            if ($bingoType > 0 && $userLucky >= $bingo) {// 仅稀有
                if ($v["type"] == 2 && $v["rare_weight"] > 0) {
                    $roll[$extraRewardId] = $v["rare_weight"];
                }
            }
            else if ($bingoType > 0 && $debingo > 0 && $userLucky <= $debingo) { // 仅普通
                if ($v["type"] == 1 && $v["weight"] > 0) {
                    $roll[$extraRewardId] = $v["weight"];
                }
            }
            else { // 全部
                if ($v["weight"] > 0 && $v["state"] == 1) {
                    $roll[$extraRewardId] = $v["weight"];
                }
            }
        }
        // 随机抽奖
        $chosen = tt_random_by_weight($roll, 1);
        $extraRewardInfo= $extraRewardList[$chosen];
        if ($bingoType == 2 && $userLucky >= $bingo) { // 不重置类型 达到手气值，抽奖后置0
            $userLucky = 0;
        }
        else if ($bingoType == 1 && ($userLucky >= $bingo || $extraRewardInfo["type"] == 2)) { // 重置类型 达到手气值或抽到稀有，抽奖后置0
            $userLucky = 0;
        }
        return $extraRewardInfo;
    }

    /**
     * 单轮比分
     * @param $moveList
     * @param $member
     * @param $playerDunkDetail
     * @return array
     */
    public function matchScore($moveList , $memberId , $memberList , $round  , $isLucky , &$rankList , $diffRate , &$memberScoreList , &$diffScoreList, $isTriggerFullCreditLucky){
        $detail = $scoreList  = array();
        foreach ($memberList as $dunkMember){
            $isNpc = $dunkMember['id'] == $memberId ?0:1;
            //NPC从擅长动作中随机一个
            if($isNpc){
                shuffle($dunkMember['expert_move']);
                $currMove = current($dunkMember['expert_move']);
                $move = Static_Data::getDunkMemberMoveInfo($currMove['id']);
            }else{
                //玩家按难度随机一个动作,两轮不重复
                $move = isset($moveList[$round])?$moveList[$round]:current($moveList);
            }
            $fullScore = $move['max_score'] * 5;
            //玩家触发双50满分保底
            list($isSuccess , $score , $judgeScoreList) = $this->judgeScore($dunkMember , $move , $memberId ,  $isLucky ,$scoreList , $round , $diffRate , $memberScoreList , $diffScoreList,$isTriggerFullCreditLucky);
            $detail[$dunkMember['id']] = array(
                'member'=>$dunkMember,
                'score'=>$score,
                'judge_score'=>$judgeScoreList,
                'is_npc'=>$isNpc,
                'is_success'=>$isSuccess,
                'move'=>$move,
            );
        }

        $playerScore = $detail[$memberId]['score'];
        //按分数倒序
        $sortList = tt_array_sort($scoreList , 'sort' , 'SORT_DESC');
        foreach ($sortList as $rank => $sortRow){
            $sortMemberId = $sortRow['member_id'];
            if(!isset($rankList[$sortMemberId])){
                $rankList[$sortMemberId] = $detail[$sortMemberId];
            }else{
                $rankList[$sortMemberId]['score'] += $detail[$sortMemberId]['score'];
            }
            $rankList[$sortMemberId]['round_socre_'.$round] = $detail[$sortMemberId]['score'];
            $isPlayer = $detail[$sortMemberId]['is_npc'] ?0:1;
            $rankList[$sortMemberId]['sort'] = sprintf('%03d' , $rankList[$sortMemberId]['score']) . $isPlayer;
        }
        //玩家压轴
        $detail = tt_array_sort($detail , 'is_npc' , 'SORT_DESC');
        return array($detail , $playerScore);
    }

    /**
     * 灌篮打分
     * @param $memberId
     * @param $move
     * @return int
     */
    public function judgeScore($member, $move, $memberId, $isLucky, &$scoreList, $round, $diffRate, &$memberScoreList, &$diffScoreList, $isTriggerFullCreditLucky){
        $isAdd = 1;
        if($isLucky && $member['id'] != $memberId){
            $isAdd =0;
        }
        $move['rate'] = $diffRate[$move['difficulty_type']];
        //擅长动作，成功率++
        if(!empty($member['expert_move'][$move['id']]) && $isAdd){
            $move['rate'] += $member['expert_move'][$move['id']]['add_rate'];
        }
        $isSuccess = 0;
        $maxTimes = 3;
        //五位评审打分
        $juedgeScore = explode('|' , $move['fail_score']);
        $score =  array_sum($juedgeScore);
        $move['rate'] = intval($move['rate'] * 100);
        if($isLucky && $member['id'] == $memberId){
            $move['min_score'] = $move['max_score'] -1;
            if($isTriggerFullCreditLucky){
                $move['min_score'] = $move['max_score'];
            }
        }
        if(!isset($memberScoreList[$member['id']])){
            $memberScoreList[$member['id']] = 0;
        }
        $currScore = $memberScoreList[$member['id']];
        while($maxTimes > 0){
            $randRate = rand(1 , 100);
            //玩家保底
            if($isLucky && $member['id'] == $memberId){
                $randRate = 1;
            }
            if($randRate <= $move['rate']){
                $score = 0;
                $isSuccess = 1;
                //触发玩家保底
                if($isLucky && $member['id'] != $memberId){
                    $memberScore = $memberScoreList[$memberId];
                    if($round == 1){
                        $max = $memberScore + 2;
                        $min = $move['min_score'] * 5;
                        if($min > $max){
                            $min = $max;
                        }
                        $score =  rand($min , $max);
                    }else{
                        $max = $memberScore - 1;
                        $min = $currScore + $move['min_score'] * 5 + 4;
                        if($min > $max){
                            $min = $max;
                        }
                        $totoalScore = rand($min , $max);
                        //分数不能重复
                        if(isset($diffScoreList[$totoalScore])){
                            for ($i = 1; $i<= 4; $i++){
                                if(!isset($diffScoreList[$memberScore - $i])){
                                    $totoalScore = $memberScore - $i;
                                    break;
                                }
                            }
                        }
                        $score = $totoalScore - $currScore;
                    }
                }else{
                    $juedgeScore = array();
                    //评审打分
                    for($i =1 ; $i<= self::JUDGE_NUM ; $i++){
                        $singleScore = rand($move['min_score'] , $move['max_score']);
                        //分数不能重复
                        if($round == 2 && $i == 5 && isset($diffScoreList[$currScore + $score + $singleScore])){
                            $isRepet = 1;
                            for ($iScore = $move['min_score']  ; $iScore <= $move['max_score'] ;$iScore++){
                                if(!isset($diffScoreList[$currScore + $score +  $iScore])){
                                    $singleScore = $iScore;
                                    $isRepet = 0;
                                    break;
                                }
                            }

                            if($isRepet){
                                foreach (array($move['min_score'] -1 , $move['max_score'] + 1 , $move['min_score'] - 2 , $move['max_score'] + 2) as $addScore){
                                    if(!isset($diffScoreList[$currScore + $score + $addScore])){
                                        $singleScore = $addScore;
                                        $isRepet = 0;
                                        break;
                                    }
                                }
                            }
                        }
                        $score += $singleScore;
                        $juedgeScore[] = $singleScore;
                    }
                }
                break;
            }
            $maxTimes --;
        }

        $scoreList[$member['id']]['score'] = $score;
        $isPlayer = $member['id'] == $memberId ?1:0;
        $scoreList[$member['id']]['member_id'] = $member['id'];
        $scoreList[$member['id']]['sort'] = sprintf('%03d' , $score) . $isPlayer;
        $memberScoreList[$member['id']] += $score;
        if($round == 2){
            $diffScoreList[$memberScoreList[$member['id']]] = $member['id'];
        }
        return array($isSuccess , $score , $juedgeScore);
    }

    /**
     * 比赛
     * @param $activity
     * @param $playerDunkPeriod
     * @param $exchange
     * @param $randConf
     * @param $memberId
     * @param $moveList
     * @param $memberList
     * @param $achieveTotalScoreList
     * @param $achieveSecondScoreList
     * @return array|int
     */
    public function startMatch($activity, &$playerDunkPeriod , &$exchange,  $randConf, $memberId, $moveList, $memberList, $achieveFullScoreList, $difficultyType){
        //轮数
        $round = 2;
        //玩家排名
        $playerRank = 0;
        //保底 || 冠军保底
        $isTriggerLucky = $firstScore = $secondScore = $luckyDetailId = $isTriggerFullCreditLucky = 0;
        //困难模式:触发双50满分保底
        if(!isset($playerDunkPeriod['full_credit_lucky'])){
            $playerDunkPeriod['full_credit_lucky'] = 0;
        }
        if(!empty($randConf['full_credit_lucky'])  && $difficultyType == self::DIFFICULT_HARD && $playerDunkPeriod['full_credit_lucky'] >= $randConf['full_credit_lucky']){
            $isTriggerFullCreditLucky = 1;
        }
        //触发保底
        if($playerDunkPeriod['lucky'] >= $randConf['lucky'] || $isTriggerFullCreditLucky){
            $isTriggerLucky = 1;
        }

        shuffle($moveList);
        //使用该球员达成成就
        $achieveMemberList = Static_Data::getDunkMemberAchieveList($memberId);
        $scoreInfo = $rankList = $memberScoreList = $diffScoreList = array();
        foreach (array(1,2) as $currRound){
            list($detail , $roundScore) = $this->matchScore($moveList , $memberId , $memberList , $currRound , $isTriggerLucky , $rankList , $randConf['difficulty_rate'] , $memberScoreList , $diffScoreList, $isTriggerFullCreditLucky);
            $scoreInfo[] = array(
                'round'=>$currRound,
                'info'=>$detail,
            );
            if($currRound == 1){
                $firstScore = $roundScore;
            }else{
                $secondScore = $roundScore;
            }
        }
        //排序:扣篮失败,分数一样,玩家排名在前
        $sortRankList = tt_array_sort($rankList , 'sort' , 'SORT_DESC');
        //玩家最终总分排名
        foreach ($sortRankList as $rankIndex =>$rankRow){
            if(!$rankRow['is_npc']){
                $playerRank =  $rankIndex + 1;
                break;
            }
        }

        if(empty($playerRank)){
            E(Constant_Status::DUNK_FAILED);
        }
        //双50满分保底手气值++
        $playerDunkPeriod['full_credit_lucky'] += 1;

        if($playerRank > 1){
            $playerDunkPeriod['lucky'] += 1;
        }else{
            $isTriggerLucky = 1;
            //保底 ,给玩家冠军
            //手气值重置
            $playerDunkPeriod['lucky'] = 0;
            //双50满分保底手气值重置
            if($isTriggerFullCreditLucky || ($firstScore == self::FULL_SCORE && $secondScore == self::FULL_SCORE)){
                $playerDunkPeriod['full_credit_lucky'] = 0;
                $isTriggerFullCreditLucky = 1;
            }
        }
        //成就1:使用某球员获得冠军
        if($playerRank == 1 && !empty($achieveMemberList)){
            $conditions = array(1);
            foreach ($achieveMemberList as $achieveId => $contition2){
                if(in_array($contition2 , $conditions) && !isset($playerDunkPeriod['achieve_list'][$achieveId])){
                    $playerDunkPeriod['achieve_list'][$achieveId] = 0;
                }
            }
        }
        //成就2：单场比赛获得N次满分扣篮
        if($achieveFullScoreList){
            foreach ($achieveFullScoreList as $row){
                $achieveId = $row['id'];
                if($row['condition_1'] == 1){
                    if($firstScore >= $row['condition_2'] || $secondScore >= $row['condition_2']){
                        if(!isset($playerDunkPeriod['achieve_list'][$achieveId])){
                            $playerDunkPeriod['achieve_list'][$achieveId] = 0;
                        }
                    }
                }else if($row['condition_1'] == 2){
                    if($firstScore >= $row['condition_2'] && $secondScore >= $row['condition_2']){
                        if(!isset($playerDunkPeriod['achieve_list'][$achieveId])){
                            $playerDunkPeriod['achieve_list'][$achieveId] = 0;
                        }
                    }
                }
            }
        }
        //发奖
        $args = json_decode($activity['arg'] , true);
        //触发冠军稀有奖励手气值
        if(!isset($playerDunkPeriod['reward_lucky'][$playerRank])){
            $playerDunkPeriod['reward_lucky'][$playerRank] = 0;
        }
        $userLucky = $playerDunkPeriod['reward_lucky'][$playerRank];
        if(empty($args['rank_lucky']) || empty($args['rank_lucky'][$playerRank])) {
            E(Constant_Status::CONFIG_ERROR);
        }
        //抽奖
        $playerReward = $this->rollExtraReward($args['rank_lucky'][$playerRank], $userLucky);
        if(empty($playerReward)){
            return Constant_Status::DUNK_ROLL_REWARD_FAIL;
        }
        //有手气值设定，更新玩家手气值
        if ($args['rank_lucky'][$playerRank]["bingo_type"] > 0) {
            $playerDunkPeriod['reward_lucky'][$playerRank] = $userLucky;
        }
        $rewardInfo = Static_Data::getRewardDetailInfo($playerReward['reward_detail_id']);
        tt_reward_to_exchange($rewardInfo['awards'], $exchange);
        $awardInfo = tt_get_view_rewards($rewardInfo['awards']);
        $result = array(
            'player_rank'=>$playerRank,
            'lucky_detail_id'=>$luckyDetailId,
            'trigger_lucky'=>$isTriggerLucky,
            'trigger_full_credit_lucky'=>$isTriggerFullCreditLucky,
            'round_list'=>$scoreInfo,
            'round'=>$round,
            'rank_list'=>$sortRankList,
            'first_score'=>$firstScore,
            'second_score'=>$secondScore,
            'reward_info'=>$awardInfo,
        );

        return $result;
    }

    /**
     * 各个名次奖励预览
     * @return array
     * @throws Exception
     */
    public function duckRankRewardList($activityId){
        $list = array();
        $staticActivityInfo = $this->getActivityInfo($activityId);
        if(empty($staticActivityInfo['arg'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $this->checkActivity($staticActivityInfo, Constant_Param::ACTIVITY_DUNK, 'reward_end_time');
        if(empty($staticActivityInfo['arg'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $args = json_decode($staticActivityInfo['arg'], true);
        //名次=>掉落Id
        foreach ($args['rank_lucky'] as $rank =>$luckyInfo){
            $extraRewardList = Static_Data::getActivityDunkExtraRewardList($luckyInfo['lucky_id']);
            if(empty($extraRewardList)) {
                E(Constant_Status::CONFIG_ERROR);
            }
            $rewardInfoList = array();
            foreach ($extraRewardList as $luckyReward) {
                $rewardInfo = Static_Data::getRewardDetailInfo($luckyReward['reward_detail_id']);// 排名奖励
                $rewardInfoList[] = tt_get_view_rewards($rewardInfo['awards']);
            }
            $list[] = array(
                'rank'=> $rank,
                'reward_list'=> $rewardInfoList,
            );
        }
        $result = array(
            'list'=>$list,
        );
        return $result;
    }

    /**
     * 成就列表
     * @param $activityId
     * @return array|int
     */
    public function achieveMentList($activityId){
        $staticActivityInfo = $this->getActivityInfo($activityId);
        if(empty($staticActivityInfo['arg'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $this->checkActivity($staticActivityInfo, Constant_Param::ACTIVITY_DUNK, 'reward_end_time');
        //已完成数量 || 未领取的奖励数量
        $finishNum = $hasRewardNum = 0;
        $playerPeriod = $this->redis->getPlayerDunkPeriod($activityId, $staticActivityInfo['batch_no'], $this->uid, array('achieve_list', 'state', 'last_id'));
        $achieveList = Static_Data::getDunkAchieveList();
        if($achieveList){
            foreach ($achieveList as &$row){
                $row['is_avilable'] = 0;
                if(isset($playerPeriod['achieve_list'][$row['id']])){
                    $row['is_avilable'] = 1;
                    $row['is_receive'] = 0;
                    $finishNum ++;
                    if($playerPeriod['achieve_list'][$row['id']] > 0){
                        $row['is_receive'] = 1;
                    }else{
                        $hasRewardNum ++;
                    }
                }
                $rewardInfo = Static_Data::getRewardDetailInfo($row['reward']);
                $row['reward_list'] = tt_get_view_rewards($rewardInfo['awards']);
            }
        }

        $result = array(
            'list'=>$achieveList,
            'finish_num'=>$finishNum,
            'total_num'=>$achieveList?count($achieveList):0,
            'unreceive_reward_num'=>$hasRewardNum,
        );
        return $result;
    }

    /**
     * 领取成就奖励
     * @param $activityId
     * @return array|int
     */
    public function rewardAchieveMent($activityId , $achieveId){
        $this->addLock();
        $staticActivityInfo = $this->getActivityInfo($activityId);
        if(empty($staticActivityInfo['arg'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $this->checkActivity($staticActivityInfo, Constant_Param::ACTIVITY_DUNK, 'reward_end_time');
        //已完成数量 || 未领取的奖励数量
        $playerPeriod = $this->redis->getPlayerDunkPeriod($activityId, $staticActivityInfo['batch_no'], $this->uid, array('achieve_list', 'state', 'last_id'));
        //未完成
        if(!isset($playerPeriod['achieve_list'][$achieveId])){
            E(Constant_Status::DUNK_ACHIEVE_NOT_FINISH);
        }
        //奖励已领取
        if($playerPeriod['achieve_list'][$achieveId] > 0){
            E(Constant_Status::DUNK_ACHIEVE_IS_RECEIVED);
        }
        $achieve = Static_Data::getDunkAchivevById($achieveId);
        if(empty($achieve['state'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $exchange = array();
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($achieve['reward']);
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeResult = M("User_Player")->exchange($exchange);

        $nowTime = tt_time();
        $playerPeriod['achieve_list'][$achieveId] = $nowTime;
        $this->redis->setPlayerDunkPeriod($activityId, $staticActivityInfo['batch_no'], $this->uid, $playerPeriod, $this->playerExpireTime);
        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $staticActivityInfo['type'], $staticActivityInfo['pid'], $staticActivityInfo['group'], array('achieve_id' => $achieveId));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);
        $result = array(
            'exchange'=> $exchangeResult,
        );
        return $result;
    }

    /**
     * 成就列表
     * @param $activityId
     * @return array|int
     */
    public function getActivityDunkRed($staticActivityInfo, $data = array()){
        $flag = 0;
        $playerPeriod = $this->redis->getPlayerDunkPeriod($staticActivityInfo['id'], $staticActivityInfo['batch_no'], $this->uid, array('achieve_list', 'state', 'last_id'));
        if(empty($playerPeriod['last_id'])){
            return $flag;
        }
        $achieveList = Static_Data::getDunkAchieveList();
        $achieveId = $data['achieve_id'] ?? 0;
        if($achieveList){
            foreach ($achieveList as $row){
                if($achieveId && $achieveId == $row['id']) {
                    continue;
                }
                if(!isset($playerPeriod['achieve_list'][$row['id']])){
                    continue;
                }
                if(!empty($playerPeriod['achieve_list'][$row['id']])){
                    continue;
                }
                $flag ++;
                break;
            }
        }

        return $flag;
    }
}
