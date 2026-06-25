<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:StarHuddle.php
 * 摘    要: 球星抱团model
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2024/5/27
 */
class Model_User_StarHuddle extends Model_User_Base {
    const REWARD_STATUS_NOT_LIMIT  = 0; //不可领取
    const REWARD_STATUS_ALLOW_GAIN = 1; //可领取
    const REWARD_STATUS_HAS_GAIN   = 2; //已领取

    /** @var Model_Redis_StarHuddle $redis */
    private $redis;

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('StarHuddle');
    }

    /**
     * @desc 首页信息
     * @return bool|int|array
     * @throws Exception
     */
    public function index(){
        $batchNo = tt_monday_date_format();

        //获取配置信息
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STAR_HUDDLE, true);

        //获取玩家球星抱团信息
        $playerStarHuddleInfo = $this->redis->getPlayerStarHuddleInfo($this->uid, $batchNo);
        //免费次数
        $playerStarHuddleInfo['free_last_day'] = !empty($playerStarHuddleInfo['free_last_day']) ? $playerStarHuddleInfo['free_last_day'] : 0;
        $playerStarHuddleInfo['free_last_day_num'] = !empty($playerStarHuddleInfo['free_last_day_num']) ? $playerStarHuddleInfo['free_last_day_num'] : 0;
        //开启次数
        $playerStarHuddleInfo['open_no'] = !empty($playerStarHuddleInfo['open_no']) ? $playerStarHuddleInfo['open_no'] : 0;
        //积分
        $playerStarHuddleInfo['score'] = !empty($playerStarHuddleInfo['score']) ? $playerStarHuddleInfo['score'] : 0;

        $playerStarHuddleInfo['open_time'] = !empty($playerStarHuddleInfo['open_time']) ? $playerStarHuddleInfo['open_time'] : 0;

        $playerStarHuddleInfo['map'] = !empty($playerStarHuddleInfo['map']) ? $playerStarHuddleInfo['map'] : [];

        //星币抵扣次数
        $playerStarHuddleInfo['deduction_last_day'] = !empty($playerStarHuddleInfo['deduction_last_day']) ? $playerStarHuddleInfo['deduction_last_day'] : 0;
        $playerStarHuddleInfo['deduction_last_day_num'] = !empty($playerStarHuddleInfo['deduction_last_day_num']) ? $playerStarHuddleInfo['deduction_last_day_num'] : 0;

        //获取免费次数
        $freeNumInfo = $this->_getFreeNumInfo($playerStarHuddleInfo['free_last_day'], $playerStarHuddleInfo['free_last_day']);

        $scoreRewardInfo = array();

        $staticScoreRewardList = Static_Data::getStarHuddleScoreRewardList();
        if (!empty($staticScoreRewardList)){
            foreach ($staticScoreRewardList as $key => $staticScoreRewardRow){
                //获取球星抱团积分奖励信息
                $staticScoreRewardInfo = Static_Data::getStarHuddleScoreRewardInfo($staticScoreRewardRow['id']);
                if (empty($staticScoreRewardInfo)){
                    continue;
                }

                $playerStarHuddleScoreRewardInfo = array();
                //获取玩家球星抱团积分领奖信息
                if (!empty($playerStarHuddleInfo['open_no'])){
                    $playerStarHuddleScoreRewardInfo = $this->redis->getPlayerStarHuddleScoreRewardInfo($this->uid, $batchNo, $playerStarHuddleInfo['open_no'], $staticScoreRewardRow['id']);
                }

                //最后一条无论是否领奖都显示
                if ($key == (count($staticScoreRewardList) - 1)){
                    $scoreRewardInfo = $this->_formatScoreRewardInfo($staticScoreRewardInfo, $playerStarHuddleInfo, $playerStarHuddleScoreRewardInfo);
                    break;
                }

                //已领取的不显示
                if (!empty($playerStarHuddleScoreRewardInfo['gain_reward_time'])){
                    continue;
                }

                //未达成或者已达成未领奖则显示此数据
                if ($playerStarHuddleInfo['score'] < $staticScoreRewardInfo['condition_num'] || ($playerStarHuddleInfo['score'] >= $staticScoreRewardInfo['condition_num'] && empty($playerStarHuddleScoreRewardInfo['gain_reward_time']))){
                    $scoreRewardInfo = $this->_formatScoreRewardInfo($staticScoreRewardInfo, $playerStarHuddleInfo, $playerStarHuddleScoreRewardInfo);
                    break;
                }
            }
        }

        //获取道具数量
        $hasItemNum = M('User_PlayerBag')->getItemNum($config['cost_item_id']);

        $cardList = array();
        //球星抱团
        $staticStarHuddleList = Static_Data::getStarHuddleList();
        if (!empty($staticStarHuddleList)){
            foreach ($staticStarHuddleList as $staticStarHuddleRow){
                $staticStarHuddleInfo = Static_Data::getStarHuddleInfo($staticStarHuddleRow['no']);

                $cardList[] = array('no' => $staticStarHuddleInfo['no'], 'image' => $staticStarHuddleInfo['image']);
            }
        }

        //球星抱团历史最高分
        $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, ['star_huddle_max_score']);


        //获取抵扣星币次数
        $deductionNumInfo = $this->_getDeductionNumInfo($playerStarHuddleInfo['deduction_last_day'], $playerStarHuddleInfo['deduction_last_day_num']);

        //玩家最后一次查看时间
        $playerFlagTimeInfo = Redis('Flag')->getPlayerFlagTime($this->uid, ['star_huddle_view_time']);
        if (empty($playerFlagTimeInfo['star_huddle_view_time'])){
            Redis('Flag')->setPlayerFlagTime($this->uid, ['star_huddle_view_time' => tt_time()], $this->playerExpireTime);
            //更新红点
            M('User_Flag')->triggerFlag($this->uid, 'starHuddle');
        }

        return array(
            'free_num_info'      => $freeNumInfo,
            'score_reward_info'  => $scoreRewardInfo,
            'config_info'        => array('cost_item_id' => $config['cost_item_id'], 'cost_item_num' => $config['cost_item_num'], 'save_second' => $config['save_second'], 'admission_num' => $config['admission_num']),
            'item_info'          => array('has_item_num' => $hasItemNum),
            'card_list'          => $cardList,
            'map'                => $playerStarHuddleInfo['map'],
            'max_score'          => !empty($playerExtra['star_huddle_max_score']) ? $playerExtra['star_huddle_max_score'] : 0,
            'deduction_num_info' => $deductionNumInfo,
            'open_time'          => $playerStarHuddleInfo['open_time'],
            'is_first'           => empty($playerExtra['star_huddle_max_score']) ? 1 : 0,
        );
    }


    /**
     * @desc 格式化积分奖励信息
     * @param $staticScoreRewardInfo                array 静态积分奖励数据
     * @param $playerStarHuddleInfo                 array 玩家积分奖励数据
     * @param $playerStarHuddleScoreRewardInfo      array 玩家积分奖励领奖信息
     * @return array
     * @throws Exception
     */
    private function _formatScoreRewardInfo($staticScoreRewardInfo, $playerStarHuddleInfo, $playerStarHuddleScoreRewardInfo){
        $rewardList = array();
        if (!empty($staticScoreRewardInfo['reward_detail_id'])){
            //获取奖励奖品
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticScoreRewardInfo['reward_detail_id']);
            if (!empty($rewardDetailInfo)){
                $rewardList = tt_get_view_rewards($rewardDetailInfo['awards']);
            }
        }

        //获取上一个球星抱团积分奖励信息
        $staticLastScoreRewardInfo = Static_Data::getStarHuddleScoreRewardInfo($staticScoreRewardInfo['id']-1);

        $hasScore = $playerStarHuddleInfo['score'];
        $conditionNum = $staticScoreRewardInfo['condition_num'];
        $lastScore = 0;

        if (!empty($staticLastScoreRewardInfo['condition_num'])){
            $lastScore = $staticLastScoreRewardInfo['condition_num'];
            $conditionNum -= $staticLastScoreRewardInfo['condition_num'];
        }

        //reward_status 0:不可领取 1:可领取 2:已领取
        $rewardStatus = self::REWARD_STATUS_NOT_LIMIT;
        if ($playerStarHuddleInfo['score'] >= $staticScoreRewardInfo['condition_num']){
            $rewardStatus = self::REWARD_STATUS_ALLOW_GAIN;
            if (!empty($playerStarHuddleScoreRewardInfo['gain_reward_time'])){
                $rewardStatus = self::REWARD_STATUS_HAS_GAIN;
            }
        }

        return array(
            'score_reward_id' => $staticScoreRewardInfo['id'],
            'has_score'       => $hasScore,
            'last_score'      => $lastScore,
            'condition_num'   => $conditionNum,
            'image_left'      => $staticScoreRewardInfo['image_left'],
            'image_right'     => $staticScoreRewardInfo['image_right'],
            'reward_status'   => $rewardStatus,
            'reward_list'     => $rewardList,
        );
    }

    /**
     * @desc 开启球星抱团
     * @return array
     * @throws Exception
     */
    public function open(){
        $this->addLock();

        //球馆状态
        if(!M('User_Stadium')->getStadiumOpenStatus()){
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $batchNo = tt_monday_date_format();

        //获取配置信息
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STAR_HUDDLE, true);
        if (empty($config)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取玩家球星抱团信息
        $playerStarHuddleInfo = $this->redis->getPlayerStarHuddleInfo($this->uid, $batchNo);
        //免费次数
        $playerStarHuddleInfo['free_last_day'] = !empty($playerStarHuddleInfo['free_last_day']) ? $playerStarHuddleInfo['free_last_day'] : 0;
        $playerStarHuddleInfo['free_last_day_num'] = !empty($playerStarHuddleInfo['free_last_day_num']) ? $playerStarHuddleInfo['free_last_day_num'] : 0;
        //开启次数
        $playerStarHuddleInfo['open_no'] = !empty($playerStarHuddleInfo['open_no']) ? $playerStarHuddleInfo['open_no'] : 0;

        //星币抵扣次数
        $playerStarHuddleInfo['deduction_last_day'] = !empty($playerStarHuddleInfo['deduction_last_day']) ? $playerStarHuddleInfo['deduction_last_day'] : 0;
        $playerStarHuddleInfo['deduction_last_day_num'] = !empty($playerStarHuddleInfo['deduction_last_day_num']) ? $playerStarHuddleInfo['deduction_last_day_num'] : 0;

        //获取免费次数
        $freeNumInfo = $this->_getFreeNumInfo($playerStarHuddleInfo['free_last_day'], $playerStarHuddleInfo['free_last_day']);

        $time = tt_time();
        $date = date('Ymd');

        $updateStarHuddleData = array(
            'open_time' => $time,
            'score'     => 0,
            'map'       => '',
            'open_no'   => $playerStarHuddleInfo['open_no'] + 1,
         );

        $exchange = $exchangeRes = array();
        //有免费次数
        if ($freeNumInfo['free_has_num'] >= 1){
            $updateStarHuddleData['free_last_day'] = $date;
            $updateStarHuddleData['free_last_day_num'] = $freeNumInfo['free_used_num'] + 1;

            //更新红点
            M('User_Flag')->triggerFlag($this->uid, 'starHuddle');
        }else{//消耗抱团券
            //获取道具数量
            $hasItemNum = M('User_PlayerBag')->getItemNum($config['cost_item_id']);
            //道具不足，需要抵扣星币
            if ($hasItemNum < $config['cost_item_num']){

                //获取抵扣星币次数
                $deductionNumInfo = $this->_getDeductionNumInfo($playerStarHuddleInfo['deduction_last_day'], $playerStarHuddleInfo['deduction_last_day_num']);

                //没有抵扣次数了
                if (empty($deductionNumInfo['deduction_has_num'])){
                    E(Constant_Status::STAR_HUDDLE_DEDUCTION_NUM_NOT_ENOUGH);
                }

                //抵扣次数+1
                $updateStarHuddleData['deduction_last_day'] = $date;
                $updateStarHuddleData['deduction_last_day_num'] = $deductionNumInfo['deduction_used_num'] + 1;

                //道具不足时,需要抵扣星币数量
                $deductionNum = intval($config['cost_item_num'] - $hasItemNum) * $config['admission_num'];

                //抵扣的星币
                tt_cost_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_ADMISSION, 0, $deductionNum)), $exchange);

                //如果有道具，则需要先扣除道具
                if (!empty($hasItemNum)){
                    tt_cost_to_exchange(array(array(Constant_Param::AWARD_TYPE_ITEM, $config['cost_item_id'], $hasItemNum)), $exchange);
                }

                //道具消费活动(抵扣的部分也要计入消费道具)
                M('Common_Tracer')->activity(array(
                    Constant_Param::ACTIVITY_ITEM_COST_TIMES => $config['cost_item_num'] - $hasItemNum,
                ), $this->uid, tt_time(), array(
                    Constant_Param::ACTIVITY_ITEM_COST_TIMES => $config['cost_item_id'],
                ));
            }else{
                tt_cost_to_exchange(array(array(Constant_Param::AWARD_TYPE_ITEM, $config['cost_item_id'], $config['cost_item_num'])), $exchange);
            }
            //--1.扣除资源
            $exchangeRes = M('User_Player')->exchange($exchange);
        }

        //--2.设置玩家球星抱团信息
        $this->redis->setPlayerStarHuddleInfo($this->uid, $batchNo, $updateStarHuddleData, $this->playerExpireTime);

        //--3.清除上一次积分奖励信息
        if (!empty($playerStarHuddleInfo['open_no'])){
            //获取球星抱团积分奖励列表
            $scoreRewardList = Static_Data::getStarHuddleScoreRewardList();
            if (!empty($scoreRewardList)){
                foreach ($scoreRewardList as $scoreRewardRow){
                    //删除玩家球星抱团积分领奖信息
                    $this->redis->delPlayerStarHuddleScoreRewardInfo($this->uid, $batchNo, $playerStarHuddleInfo['open_no'], $scoreRewardRow['id']);
                }
            }
        }

        //日志
        M('Common_Tracer')->trace(Model_Common_Tracer::STAR_HUDDLE_OPEN, $this->uid, 1);

        $result = array(
            'exchange'     => $exchangeRes,
        );
        //事件
        M('User_Stadium')->setPlayerEvent(6, true);
        return $result;

    }

    /**
     * @desc 保存结果
     * @param $score
     * @param $cardResult
     * @return bool
     * @throws Exception
     */
    public function saveResult($score, $cardResult){

        $this->addLock();

        //球馆状态
        if(!M('User_Stadium')->getStadiumOpenStatus()){
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $batchNo = tt_monday_date_format();

        //获取配置信息
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STAR_HUDDLE, true);
        if (empty($config)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $nowTime = tt_time();

        //获取玩家球星抱团信息
        $playerStarHuddleInfo = $this->redis->getPlayerStarHuddleInfo($this->uid, $batchNo);
        //开启次数
        $playerStarHuddleInfo['open_no'] = !empty($playerStarHuddleInfo['open_no']) ? $playerStarHuddleInfo['open_no'] : 0;
        //最大数字
        $playerStarHuddleInfo['max_no'] = !empty($playerStarHuddleInfo['max_no']) ? $playerStarHuddleInfo['max_no'] : 0;
        //积分
        $playerStarHuddleInfo['score'] = !empty($playerStarHuddleInfo['score']) ? $playerStarHuddleInfo['score'] : 0;
        //累计积分
        $playerStarHuddleInfo['total_score'] = !empty($playerStarHuddleInfo['total_score']) ? $playerStarHuddleInfo['total_score'] : 0;

        if (empty($playerStarHuddleInfo['open_time'])){
            E(Constant_Status::STAR_HUDDLE_IS_NOT_OPEN);
        }

        $updateStarHuddleData = array(
            'score'          => $score,
            'map'            => json_encode($cardResult),
            'last_save_time' => $nowTime
        );

        if ($score > $playerStarHuddleInfo['score']){
            $updateStarHuddleData['total_score'] = $playerStarHuddleInfo['total_score'] + $score - $playerStarHuddleInfo['score'];

            //--1.添加玩家积分排行榜
            $sortTime = tt_rank_decimal($nowTime);
            $newScore = $updateStarHuddleData['total_score'] + $sortTime;
            $this->redis->addStarHuddlePlayerScoreRank($this->serverId, $batchNo, $this->uid, $newScore, 86400*8);
        }

        $maxNo = 0;
        //获取本次最大数字
        foreach ($cardResult as $value){
            if (!empty($value[1]['number']) && is_numeric($value[1]['number'])){
                $number = $value[1]['number'];
                if ($number > $maxNo){
                    $maxNo = $number;
                }
            }
        }

        //时间验证
        $staticStarHuddleInfo = Static_Data::getStarHuddleInfo($maxNo);
        if (!empty($staticStarHuddleInfo['fast_finish_second'] && ($nowTime - $playerStarHuddleInfo['open_time']) < $staticStarHuddleInfo['fast_finish_second'])){
            E(Constant_Status::PARAM_ERROR);
        }

        if ($maxNo > $playerStarHuddleInfo['max_no']){
            $updateStarHuddleData['max_no'] = $maxNo;
        }

        //--2.设置玩家球星抱团信息
        $this->redis->setPlayerStarHuddleInfo($this->uid, $batchNo, $updateStarHuddleData, $this->playerExpireTime);

        //--3.历史最高分
        $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, ['star_huddle_max_score']);
        if (empty($playerExtra['star_huddle_max_score']) || $score > $playerExtra['star_huddle_max_score']){
            Redis('PlayerExtra')->savePlayerExtra($this->uid, ['star_huddle_max_score' => $score], $this->playerExpireTime);
        }

        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'starHuddle');

        return true;

    }

    /**
     * @desc 领取积分奖励
     * @param $scoreRewardId int 积分奖励id
     * @return mixed
     * @throws Exception
     */
    public function gainScoreReward($scoreRewardId){
        $this->addLock();

        //球馆状态
        if(!M('User_Stadium')->getStadiumOpenStatus()){
            E(Constant_Status::FUNCTION_CLOSED);
        }

        //获取球星抱团积分奖励信息
        $staticScoreRewardInfo = Static_Data::getStarHuddleScoreRewardInfo($scoreRewardId);
        if (empty($staticScoreRewardInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        if (empty($staticScoreRewardInfo['reward_detail_id'])){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取奖励奖品
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticScoreRewardInfo['reward_detail_id']);
        if (empty($rewardDetailInfo)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        $batchNo = tt_monday_date_format();

        //获取玩家球星抱团信息
        $playerStarHuddleInfo = $this->redis->getPlayerStarHuddleInfo($this->uid, $batchNo);
        //开启次数
        $playerStarHuddleInfo['open_no'] = !empty($playerStarHuddleInfo['open_no']) ? $playerStarHuddleInfo['open_no'] : 0;
        //积分
        $playerStarHuddleInfo['score'] = !empty($playerStarHuddleInfo['score']) ? $playerStarHuddleInfo['score'] : 0;

        //获取玩家球星抱团积分领奖信息
        $playerStarHuddleScoreRewardInfo = $this->redis->getPlayerStarHuddleScoreRewardInfo($this->uid, $batchNo, $playerStarHuddleInfo['open_no'], $scoreRewardId);
        //是否已领奖
        if (!empty($playerStarHuddleScoreRewardInfo['gain_reward_time'])){
            E(Constant_Status::REWARD_HAS_DRAW);
        }

        //是否满足条件
        if ($playerStarHuddleInfo['score'] < $staticScoreRewardInfo['condition_num']){
            E(Constant_Status::REWARD_CONDITION_NUM_NOT_ENOUGH);
        }

        //--1.设置玩家领奖信息
        $this->redis->setPlayerStarHuddleScoreRewardInfo($this->uid, $batchNo, $playerStarHuddleInfo['open_no'], $scoreRewardId, array('gain_reward_time' => tt_time()), $this->playerExpireTime);

        //--2.领取奖励
        $exchange = array();
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeRes = M('User_Player')->exchange($exchange);

        $result = array(
            'exchange'   => $exchangeRes,
        );

        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'starHuddle');

        return $result;
    }

    /**
     * @desc 获取成就列表
     * @param $isReturnFlag int 是否返回红点
     * @throws Exception
     * @return array|int
     */
    public function getTaskList($isReturnFlag=0){
        $batchNo = tt_monday_date_format();

        //获取玩家球星抱团信息
        $playerStarHuddleInfo = $this->redis->getPlayerStarHuddleInfo($this->uid, $batchNo);
        //开启次数
        $playerStarHuddleInfo['open_no'] = !empty($playerStarHuddleInfo['open_no']) ? $playerStarHuddleInfo['open_no'] : 0;
        //最大数字
        $playerStarHuddleInfo['max_no'] = !empty($playerStarHuddleInfo['max_no']) ? $playerStarHuddleInfo['max_no'] : 0;

        //获取卡册任务列表
        $staticTaskList = Static_Data::getStarHuddleTaskList();

        $list = array();
        if (!empty($staticTaskList)){
            foreach ($staticTaskList as $staticTaskRow){

                //获取卡册任务信息
                $staticTaskInfo = Static_Data::getStarHuddleTaskInfo($staticTaskRow['id']);

                $info = array('id' => $staticTaskRow['id'], 'title' => $staticTaskInfo['title'], 'condition_num' => $staticTaskInfo['condition_num'],'reward_list' => array(), 'reward_status' =>  self::REWARD_STATUS_NOT_LIMIT, 'type' => $staticTaskInfo['type']);

                $info['has_num'] = ($staticTaskInfo['type'] == 1) ? $playerStarHuddleInfo['max_no'] : $playerStarHuddleInfo['open_no'];

                if (!empty($staticTaskInfo['reward_detail_id'])){
                    //获取奖励奖品
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticTaskInfo['reward_detail_id']);
                    if (!empty($rewardDetailInfo)){
                        $info['reward_list'] = tt_get_view_rewards($rewardDetailInfo['awards']);
                    }
                }

                if ( $info['has_num'] >= $staticTaskInfo['condition_num']){
                    //可领取
                    $info['reward_status'] = self::REWARD_STATUS_ALLOW_GAIN;

                    //获取玩家球星抱团任务信息
                    $playerStarHuddleTaskInfo = $this->redis->getPlayerStarHuddleTaskInfo($this->uid, $batchNo, $staticTaskRow['id']);

                    if (!empty($playerStarHuddleTaskInfo['gain_reward_time'])){
                        //已领取
                        $info['reward_status'] = self::REWARD_STATUS_HAS_GAIN;
                    }
                }

                //红点(可领奖)
                if (!empty($isReturnFlag)){
                    if ($info['reward_status'] == self::REWARD_STATUS_ALLOW_GAIN){
                        return 1;
                    }
                }

                $list[] = $info;
            }
        }

        if (!empty($isReturnFlag)){
            return 0;
        }

        return array('list' => $list);
    }

    /**
     * @desc 领取成就奖励
     * @param $taskId int 任务id
     * @return mixed
     * @throws Exception
     */
    public function gainTaskReward($taskId){
        $this->addLock();

        //球馆状态
        if(!M('User_Stadium')->getStadiumOpenStatus()){
            E(Constant_Status::FUNCTION_CLOSED);
        }

        //获取卡册任务信息
        $staticTaskInfo = Static_Data::getStarHuddleTaskInfo($taskId);
        if (empty($staticTaskInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        if (empty($staticTaskInfo['reward_detail_id'])){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取奖励奖品
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticTaskInfo['reward_detail_id']);
        if (empty($rewardDetailInfo)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取期次信息
        $batchNo = tt_monday_date_format();

        //获取玩家球星抱团任务信息
        $playerStarHuddleTaskInfo = $this->redis->getPlayerStarHuddleTaskInfo($this->uid, $batchNo, $taskId);
        //是否已领奖
        if (!empty($playerStarHuddleTaskInfo['gain_reward_time'])){
            E(Constant_Status::REWARD_HAS_DRAW);
        }

        //获取玩家球星抱团信息
        $playerStarHuddleInfo = $this->redis->getPlayerStarHuddleInfo($this->uid, $batchNo);
        //开启次数
        $playerStarHuddleInfo['open_no'] = !empty($playerStarHuddleInfo['open_no']) ? $playerStarHuddleInfo['open_no'] : 0;
        //最大数字
        $playerStarHuddleInfo['max_no'] = !empty($playerStarHuddleInfo['max_no']) ? $playerStarHuddleInfo['max_no'] : 0;

        $hasNum = ($staticTaskInfo['type'] == 1) ? $playerStarHuddleInfo['max_no'] : $playerStarHuddleInfo['open_no'];

        //是否满足条件
        if ($hasNum < $staticTaskInfo['condition_num']){
            E(Constant_Status::REWARD_CONDITION_NUM_NOT_ENOUGH);
        }

        //--1.设置玩家领奖信息
        $this->redis->setPlayerStarHuddleTaskInfo($this->uid, $batchNo, $taskId, array('gain_reward_time' => tt_time()), $this->playerExpireTime);

        //--2.领取奖励
        $exchange = array();
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeRes = M('User_Player')->exchange($exchange);

        $result = array(
            'exchange'   => $exchangeRes,
        );

        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'starHuddle');

        return $result;
    }

    /**
     * @desc 获取免费次数
     * @param $freeLastDay
     * @param $freeLastDayNum
     * @return array
     * @throws Exception
     */
    private function _getFreeNumInfo($freeLastDay, $freeLastDayNum){
        //已使用免费次数
        $freeUseNum = 0;

        $date = date('Ymd');
        //已使用免费次数
        if (!empty($freeLastDay) && $freeLastDay == $date){
            $freeUseNum = !empty($freeLastDayNum) ? $freeLastDayNum : 0;
        }

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STAR_HUDDLE, true);

        //剩余可使用免费次数
        $freeHasNum = ($config['free_day_max_num'] - $freeUseNum) > 0 ? $config['free_day_max_num'] - $freeUseNum : 0;

        return array('free_has_num' => $freeHasNum, 'free_used_num' => $freeUseNum, 'free_day_max_num' => $config['free_day_max_num']);
    }

    /**
     * @desc 获取抵扣星币次数
     * @param $deductionLastDay
     * @param $deductionLastDayNum
     * @return array
     * @throws Exception
     */
    private function _getDeductionNumInfo($deductionLastDay, $deductionLastDayNum){
        //已抵扣星币次数
        $deductionUseNum = 0;

        $date = date('Ymd');
        //已使用免费次数
        if (!empty($deductionLastDay) && $deductionLastDay == $date){
            $deductionUseNum = !empty($deductionLastDayNum) ? $deductionLastDayNum : 0;
        }

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STAR_HUDDLE, true);

        //剩余可抵扣次数
        $deductionHasNum = ($config['deduction_day_max_num'] - $deductionUseNum) > 0 ? $config['deduction_day_max_num'] - $deductionUseNum : 0;

        return array('deduction_has_num' => $deductionHasNum, 'deduction_used_num' => $deductionUseNum, 'deduction_day_max_num' => $config['deduction_day_max_num']);
    }

    /**
     * @desc 排行榜
     * @return array
     * @throws Exception
     */
    public function getRankList() {
        //获取期次信息
        $batchNo = tt_monday_date_format();

        //获取排名奖励最低上榜信息
        $staticRankRewardMinLimitNumInfo = Static_Data::getRankRewardMinLimitNumInfo(Constant_Param::RANK_REWARD_TYPE_STAR_HUDDLE);
        $minRankScore = !empty($staticRankRewardMinLimitNumInfo['limit_num']) ? $staticRankRewardMinLimitNumInfo['limit_num'] : 1;

        $rankKey = $this->redis->getRankKey($this->serverId, $batchNo);
        return M('User_Activity')->getRankList(Constant_Param::RANK_REWARD_TYPE_STAR_HUDDLE, 0, $rankKey, $minRankScore, [], false);
    }

    /**
     * @desc 排行榜奖励
     * @return array
     * @throws Exception
     */
    public function getRankRewardList(){
        $list = array();
        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_STAR_HUDDLE);
        if(empty($staticRankRewardList)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        //排名奖励
        foreach ($staticRankRewardList as $minRank => $info){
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
     * @desc 发放排名奖励
     * @return bool
     * @throws Exception
     */
    public function cronSendRankReward() {
        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_STAR_HUDDLE);
        if(empty($staticRankRewardList)) {
            return false;
        }

        $batchNo = tt_monday_date_format(-1);

        $lockKey = tt_create_rkey(array('LOCK_STAR_HUDDLE_SEND_RANK_REWARD', $batchNo));
        $lockResult = $this->addLock($lockKey, 86400 * 8, false);
        if(!$lockResult){
            return false;
        }

        list($rankRewardList, $messageList, $scoreLimits, $baseMessageId) = M('User_Rank')->getRankRewardList($staticRankRewardList);
        $lastRankReward = end($staticRankRewardList);

        $serverList = Static_Data::getOpenServerList();
        foreach ($serverList as $serverInfo) {
            //当天只能执行一次,加锁处理
            $lockKey = tt_create_rkey(['LOCK_STAR_HUDDLE_SEND_RANK_REWARD_SERVER', $serverInfo['id'], $batchNo]);
            $lockResult = $this->addLock($lockKey, 86400 * 8, false);
            if(!$lockResult) {
                continue;
            }

            //获取排名奖励最低上榜信息
            $staticRankRewardMinLimitNumInfo = Static_Data::getRankRewardMinLimitNumInfo(Constant_Param::RANK_REWARD_TYPE_STAR_HUDDLE);
            $minScore = !empty($staticRankRewardMinLimitNumInfo['limit_num']) ? $staticRankRewardMinLimitNumInfo['limit_num'] : 1;

            $rankKey = $this->redis->getRankKey($serverInfo['id'], $batchNo);

            $currentRankRewardList = $rankRewardList;
            $rankList = Redis('Activity')->zRevRange($rankKey, 0, $lastRankReward['max_rank'] - 1, true);
            foreach ($rankList as $playerId => $score) {
                $intScore = (int)$score;
                if($intScore < $minScore) {
                    break;
                }

                foreach ($currentRankRewardList as $rank => $rankMessageId){
                    //对应名次的限制条件
                    $rankLimitNum = !empty($scoreLimits[$rank]) ? $scoreLimits[$rank] : 0;
                    //上榜的玩家才有额外奖励(并且积分要大于系统配置的限制次数)
                    if ($intScore >= $rankLimitNum){
                        $messageIds = [$rankMessageId];
                        if ($baseMessageId) {
                            $messageIds[] = $baseMessageId;
                        }
                        M('User_Message')->setPlayerId($playerId);
                        foreach ($messageIds as $messageId) {
                            $message = $messageList[$messageId];
                            //发送邮件
                            M('User_Message')->createPlayerMessage($message);
                            $this->redis->commitMulti();
                        }
                        unset($currentRankRewardList[$rank]);
                        break;
                    }
                }
            }

            $this->redis->commitMulti();
        }
        return true;
    }

    /**
     * @desc 更新红点
     * @throws Exception
     */
    public function queueUpdateFlag(){
        $data = array('first' => 0, 'task' => 0);

        //球馆状态
        if(M('User_Stadium')->getStadiumOpenStatus()){
            //玩家未查看
            /*$playerFlagTimeInfo = Redis('Flag')->getPlayerFlagTime($this->uid, ['star_huddle_view_time']);
            if (empty($playerFlagTimeInfo['star_huddle_view_time'])){
                $data['first'] = 1;
            }*/

            $batchNo = tt_monday_date_format();
            //获取玩家球星抱团信息
            $playerStarHuddleInfo = $this->redis->getPlayerStarHuddleInfo($this->uid, $batchNo);
            //免费次数
            $playerStarHuddleInfo['free_last_day'] = !empty($playerStarHuddleInfo['free_last_day']) ? $playerStarHuddleInfo['free_last_day'] : 0;
            $playerStarHuddleInfo['free_last_day_num'] = !empty($playerStarHuddleInfo['free_last_day_num']) ? $playerStarHuddleInfo['free_last_day_num'] : 0;

            //获取免费次数信息
            $freeNumInfo = $this->_getFreeNumInfo($playerStarHuddleInfo['free_last_day'], $playerStarHuddleInfo['free_last_day_num']);
            if (!empty($freeNumInfo['free_has_num'])){
                $data['first'] = 1;
            }

            //成就奖励
            $data['task'] = $this->getTaskList(1);

            //获取期次信息
            /*$batchNo = tt_monday_date_format();
            //获取玩家球星抱团信息
            $playerStarHuddleInfo = $this->redis->getPlayerStarHuddleInfo($this->uid, $batchNo);
            //积分
            $playerStarHuddleInfo['score'] = !empty($playerStarHuddleInfo['score']) ? $playerStarHuddleInfo['score'] : 0;

            if (!empty($playerStarHuddleInfo['open_no'])){
                $staticScoreRewardList = Static_Data::getStarHuddleScoreRewardList();
                if (!empty($staticScoreRewardList)){
                    foreach ($staticScoreRewardList as $key => $staticScoreRewardRow){
                        //获取球星抱团积分奖励信息
                        $staticScoreRewardInfo = Static_Data::getStarHuddleScoreRewardInfo($staticScoreRewardRow['id']);
                        if (empty($staticScoreRewardInfo)){
                            continue;
                        }

                        //获取玩家球星抱团积分领奖信息
                        $playerStarHuddleScoreRewardInfo = $this->redis->getPlayerStarHuddleScoreRewardInfo($this->uid, $batchNo, $playerStarHuddleInfo['open_no'], $staticScoreRewardRow['id']);
                        //已领取
                        if (!empty($playerStarHuddleScoreRewardInfo['gain_reward_time'])){
                            continue;
                        }

                        //未达成或者已达成未领奖则显示此数据
                        if ($playerStarHuddleInfo['score'] >= $staticScoreRewardInfo['condition_num']){
                            $data['score_reward'] = 1;
                            break;
                        }
                    }
                }
            }*/
        }

        M('User_Flag')->setPlayerFlag(['star_huddle' => $data]);

        Redis()->commitMulti();

        return array('star_huddle' => $data);
    }
}