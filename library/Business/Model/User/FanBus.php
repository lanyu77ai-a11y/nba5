<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:FanBus.php
 * 摘    要: 球迷巴士model
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2024/8/1
 */
class Model_User_FanBus extends Model_User_Base {
    const REWARD_STATUS_NOT_LIMIT  = 0; //不可领取
    const REWARD_STATUS_ALLOW_GAIN = 1; //可领取
    const REWARD_STATUS_HAS_GAIN   = 2; //已领取

    //游戏状态
    const GAME_ING  = 1; //进行中
    const GAME_PASS = 2; //已通关
    const GAME_FAIL = 3; //挑战失败

    /** @var Model_Redis_FanBus $redis */
    private $redis;

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('FanBus');
    }

    /**
     * @desc 首页信息
     * @return bool|int|array
     * @throws Exception
     */
    public function index(){
        $batchNo = tt_monday_date_format();

        //获取配置信息
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FAN_BUS, true);

        //获取玩家球迷巴士信息
        $playerFanBusInfo = $this->redis->getPlayerFanBusInfo($this->uid, $batchNo);
        //免费次数
        $playerFanBusInfo['free_last_day'] = !empty($playerFanBusInfo['free_last_day']) ? $playerFanBusInfo['free_last_day'] : 0;
        $playerFanBusInfo['free_last_day_num'] = !empty($playerFanBusInfo['free_last_day_num']) ? $playerFanBusInfo['free_last_day_num'] : 0;
        //开启次数
        $playerFanBusInfo['open_no'] = !empty($playerFanBusInfo['open_no']) ? $playerFanBusInfo['open_no'] : 0;
        //最高积分
        $playerFanBusInfo['max_score'] = !empty($playerFanBusInfo['max_score']) ? $playerFanBusInfo['max_score'] : 0;
        //累计积分
        $playerFanBusInfo['total_score'] = !empty($playerFanBusInfo['total_score']) ? $playerFanBusInfo['total_score'] : 0;
        //积分
        $playerFanBusInfo['score'] = !empty($playerFanBusInfo['score']) ? $playerFanBusInfo['score'] : 0;
        //星币抵扣次数
        $playerFanBusInfo['deduction_last_day'] = !empty($playerFanBusInfo['deduction_last_day']) ? $playerFanBusInfo['deduction_last_day'] : 0;
        $playerFanBusInfo['deduction_last_day_num'] = !empty($playerFanBusInfo['deduction_last_day_num']) ? $playerFanBusInfo['deduction_last_day_num'] : 0;
        //最后一次积分日期
        $playerFanBusInfo['score_last_day'] = !empty($playerFanBusInfo['score_last_day']) ? $playerFanBusInfo['score_last_day'] : 0;
        $playerFanBusInfo['score_last_day_num'] = !empty($playerFanBusInfo['score_last_day_num']) ? $playerFanBusInfo['score_last_day_num'] : 0;
        //游戏状态
        $playerFanBusInfo['status'] = !empty($playerFanBusInfo['status']) ? $playerFanBusInfo['status'] : 0;
        //游戏状态
        $playerFanBusInfo['open_time'] = !empty($playerFanBusInfo['open_time']) ? $playerFanBusInfo['open_time'] : 0;

        //获取免费次数
        $freeNumInfo = $this->_getFreeNumInfo($playerFanBusInfo['free_last_day'], $playerFanBusInfo['free_last_day']);
        //获取道具数量
        $hasItemNum = M('User_PlayerBag')->getItemNum($config['cost_item_id']);
        //获取抵扣星币次数
        $deductionNumInfo = $this->_getDeductionNumInfo($playerFanBusInfo['deduction_last_day'], $playerFanBusInfo['deduction_last_day_num']);
        //获取今日累计积分
        $todayTotalScore = $this->_getScoreTodayTotalScore($playerFanBusInfo['score_last_day'], $playerFanBusInfo['score_last_day_num']);

        $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, ['fan_bus_first_open_time']);
        $playerExtra['fan_bus_first_open_time'] = !empty($playerExtra['fan_bus_first_open_time']) ? $playerExtra['fan_bus_first_open_time'] : 0;

        return array(
            'free_num_info'      => $freeNumInfo,
            'config_info'        => array('cost_item_id' => $config['cost_item_id'], 'cost_item_num' => $config['cost_item_num'], 'save_second' => $config['save_second'], 'admission_num' => $config['admission_num']),
            'item_info'          => array('has_item_num' => $hasItemNum),
            'deduction_num_info' => $deductionNumInfo,
            'today_total_score'  => $todayTotalScore,
            'player_fan_bus_info' => array('status' => $playerFanBusInfo['status'], 'open_time' => $playerFanBusInfo['open_time'],'total_score' => $playerFanBusInfo['total_score'], 'max_score' => $playerFanBusInfo['max_score'], 'fan_bus_first_open_time' => $playerExtra['fan_bus_first_open_time'])
        );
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

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FAN_BUS, true);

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

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FAN_BUS, true);

        //剩余可抵扣次数
        $deductionHasNum = ($config['deduction_day_max_num'] - $deductionUseNum) > 0 ? $config['deduction_day_max_num'] - $deductionUseNum : 0;

        return array('deduction_has_num' => $deductionHasNum, 'deduction_used_num' => $deductionUseNum, 'deduction_day_max_num' => $config['deduction_day_max_num']);
    }


    /**
     * @desc 获取今日累计积分
     * @param $day
     * @param $num
     * @return int
     */
    private function _getScoreTodayTotalScore($day, $num){
        $date = date('Ymd');
        //今日累计积分
        $todayTotalScore = 0;

        //已使用免费次数
        if (!empty($day) && $day == $date){
            $todayTotalScore = !empty($num) ? $num : 0;
        }

        return $todayTotalScore;
    }

    /**
     * @desc 开启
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
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FAN_BUS, true);
        if (empty($config)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取玩家球迷巴士信息
        $playerFanBusInfo = $this->redis->getPlayerFanBusInfo($this->uid, $batchNo);
        //免费次数
        $playerFanBusInfo['free_last_day'] = !empty($playerFanBusInfo['free_last_day']) ? $playerFanBusInfo['free_last_day'] : 0;
        $playerFanBusInfo['free_last_day_num'] = !empty($playerFanBusInfo['free_last_day_num']) ? $playerFanBusInfo['free_last_day_num'] : 0;
        //开启次数
        $playerFanBusInfo['open_no'] = !empty($playerFanBusInfo['open_no']) ? $playerFanBusInfo['open_no'] : 0;
        //星币抵扣次数
        $playerFanBusInfo['deduction_last_day'] = !empty($playerFanBusInfo['deduction_last_day']) ? $playerFanBusInfo['deduction_last_day'] : 0;
        $playerFanBusInfo['deduction_last_day_num'] = !empty($playerFanBusInfo['deduction_last_day_num']) ? $playerFanBusInfo['deduction_last_day_num'] : 0;
        //游戏状态
        $playerFanBusInfo['status'] = !empty($playerFanBusInfo['status']) ? $playerFanBusInfo['status'] : 0;

        //获取免费次数
        $freeNumInfo = $this->_getFreeNumInfo($playerFanBusInfo['free_last_day'], $playerFanBusInfo['free_last_day']);

        $time = tt_time();
        $date = date('Ymd');

        //获取随机模版号
        //$templateNo = $this->_randTemplateNo();
        //只有通关或者本周未玩过，则从第一关开始
        if ($playerFanBusInfo['status'] == self::GAME_PASS || empty($playerFanBusInfo['template_no'])){
            $templateNo = 1;
        }else{
            $templateNo = $playerFanBusInfo['template_no'];
        }

        $updateFanBusData = array(
            'open_time'        => $time,
            'score'            => 0,
            'map'              => '',
            'open_no'          => $playerFanBusInfo['open_no'] + 1,
            'template_no'      => $templateNo,
            'add_platform_num' => 0,
            'depart_num'       => 0,
            'status'           => self::GAME_ING
        );

        $exchange = $exchangeRes = array();
        //有免费次数
        if ($freeNumInfo['free_has_num'] >= 1){
            $updateFanBusData['free_last_day'] = $date;
            $updateFanBusData['free_last_day_num'] = $freeNumInfo['free_used_num'] + 1;
        }else{//消耗抱团券
            //获取道具数量
            $hasItemNum = M('User_PlayerBag')->getItemNum($config['cost_item_id']);
            //道具不足，需要抵扣星币
            if ($hasItemNum < $config['cost_item_num']){
                //获取抵扣星币次数
                $deductionNumInfo = $this->_getDeductionNumInfo($playerFanBusInfo['deduction_last_day'], $playerFanBusInfo['deduction_last_day_num']);
                //没有抵扣次数了
                if (empty($deductionNumInfo['deduction_has_num'])){
                    E(Constant_Status::FAN_BUS_DEDUCTION_NUM_NOT_ENOUGH);
                }
                //抵扣次数+1
                $updateFanBusData['deduction_last_day'] = $date;
                $updateFanBusData['deduction_last_day_num'] = $deductionNumInfo['deduction_used_num'] + 1;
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

        //--2.设置玩家球迷巴士信息
        $this->redis->setPlayerFanBusInfo($this->uid, $batchNo, $updateFanBusData, $this->playerExpireTime);
        //日志
        M('Common_Tracer')->trace(Model_Common_Tracer::FAN_BUS_OPEN, $this->uid, 1);

        $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, ['fan_bus_first_open_time']);
        if (empty($playerExtra['fan_bus_first_open_time'])){
            Redis('PlayerExtra')->savePlayerExtra($this->uid, ['fan_bus_first_open_time' => $time], $this->playerExpireTime);
        }

        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'fanBus');

        $result = array(
            'exchange'     => $exchangeRes,
        );
        //事件
        M('User_Stadium')->setPlayerEvent(6, true);
        return $result;

    }

    /**
     * @desc 获取随机模版号
     * @return mixed
     * @throws Exception
     */
    private function _randTemplateNo(){
        $noList = Static_Data::getFanBusTemplateNoList();
        $key = array_rand($noList);
        return $noList[$key];
    }

    /**
     * @desc 首页信息
     * @return bool|int|array
     * @throws Exception
     */
    public function getInfo(){
        $batchNo = tt_monday_date_format();

        //获取配置信息
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FAN_BUS, true);

        //获取玩家球迷巴士信息
        $playerFanBusInfo = $this->redis->getPlayerFanBusInfo($this->uid, $batchNo);
        if (empty($playerFanBusInfo['open_time']) || empty($playerFanBusInfo['template_no'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $playerFanBusInfo['add_platform_num'] = !empty($playerFanBusInfo['add_platform_num']) ? $playerFanBusInfo['add_platform_num'] : 0;
        $playerFanBusInfo['depart_num'] = !empty($playerFanBusInfo['depart_num']) ? $playerFanBusInfo['depart_num'] : 0;

        $playerFanBusInfo['map'] = !empty($playerFanBusInfo['map']) ? $playerFanBusInfo['map'] : [];

        if (empty($playerFanBusInfo['map'])){
            $map = array();
            $templateList = Static_Data::getFanBusList($playerFanBusInfo['template_no']);
            if (!empty($templateList)){
                foreach ($templateList as $v){
                    $map[] = array('pos_no' => $v['pos_no'], 'type' => $v['type'], 'num' => $v['num'], 'direction' => $v['direction'], 'is_move' => $v['is_move']);
                }
            }

            $playerFanBusInfo['map'] = json_encode(array('cellList' => $map));
        }

        //获取球迷巴士信息
        $staticFanBusInfo = Static_Data::getFanBusInfo($playerFanBusInfo['template_no']);

        $itemList = array($config['platform_item_id'], $config['depart_item_id']);
        foreach($itemList as $itemId) {
            $hasItemList[$itemId] = M('User_PlayerBag')->getItemNum($itemId);
        }

        return array(
            'map'  => $playerFanBusInfo['map'],
            'player_fan_bus_info' => array('add_platform_num' => $playerFanBusInfo['add_platform_num'], 'depart_num' => $playerFanBusInfo['depart_num'], 'template_no' => $playerFanBusInfo['template_no'], 'color_num' => $staticFanBusInfo['color_num'], 'depart_max_num' => $staticFanBusInfo['depart_num']),
            'config_info' => array(
                'save_second'             => $config['save_second'],
                'platform_num'            => $config['platform_num'],
                'platform_extra_num'      => $config['platform_extra_num'],
                'platform_item_id'        => $config['platform_item_id'],
                'platform_item_num'       => $config['platform_item_num'],
                'platform_admission_num'  => $config['platform_admission_num'],
                'platform_admission_type' => $config['platform_admission_type'],
                'depart_item_id'          => $config['depart_item_id'],
                'depart_item_num'         => $config['depart_item_num'],
                'depart_admission_num'    => $config['depart_admission_num'],
                'depart_admission_type'   => $config['depart_admission_type'],
                'depart_max_num'          => $config['depart_max_num'],
            ),
            'item_list' => $hasItemList
        );
    }

    /**
     * @desc 保存结果
     * @param $status
     * @param $map
     * @return array
     * @throws Exception
     */
    public function saveResult($status, $map){
        $this->addLock();

        //球馆状态
        if(!M('User_Stadium')->getStadiumOpenStatus()){
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $batchNo = tt_monday_date_format();

        //获取配置信息
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FAN_BUS, true);
        if (empty($config)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $nowTime = tt_time();

        //获取玩家球迷巴士信息
        $playerFanBusInfo = $this->redis->getPlayerFanBusInfo($this->uid, $batchNo);
        //开启次数
        $playerFanBusInfo['open_no'] = !empty($playerFanBusInfo['open_no']) ? $playerFanBusInfo['open_no'] : 0;
        //最高积分
        $playerFanBusInfo['max_score'] = !empty($playerFanBusInfo['max_score']) ? $playerFanBusInfo['max_score'] : 0;
        //积分
        $playerFanBusInfo['score'] = !empty($playerFanBusInfo['score']) ? $playerFanBusInfo['score'] : 0;
        //累计积分
        $playerFanBusInfo['total_score'] = !empty($playerFanBusInfo['total_score']) ? $playerFanBusInfo['total_score'] : 0;
        //游戏状态
        $playerFanBusInfo['status'] = !empty($playerFanBusInfo['status']) ? $playerFanBusInfo['status'] : 0;
        //最后一次积分日期
        $playerFanBusInfo['score_last_day'] = !empty($playerFanBusInfo['score_last_day']) ? $playerFanBusInfo['score_last_day'] : 0;
        $playerFanBusInfo['score_last_day_num'] = !empty($playerFanBusInfo['score_last_day_num']) ? $playerFanBusInfo['score_last_day_num'] : 0;
        //获取今日累计积分
        $todayTotalScore = $this->_getScoreTodayTotalScore($playerFanBusInfo['score_last_day'], $playerFanBusInfo['score_last_day_num']);
        //通关最大关卡号
        $playerFanBusInfo['max_stage_no'] = !empty($playerFanBusInfo['max_stage_no']) ? $playerFanBusInfo['max_stage_no'] : 0;

        //进行中的游戏才可保存
        if ($playerFanBusInfo['status'] != self::GAME_ING){
            E(Constant_Status::FAN_BUS_DEPART_OVER);
        }

        //是否开始游戏
        if (empty($playerFanBusInfo['open_time'])){
            E(Constant_Status::FAN_BUS_IS_NOT_OPEN);
        }

        $updateFanBusData = array(
            'map'            => json_encode($map),
            'last_save_time' => $nowTime
        );

        $score = 0;
        $nextNo = 0;
        //本次积分
        $busNum = !empty($map['busNum']) ? (int)$map['busNum'] : 0;
        //通关或者失败
        if (in_array($status, array(self::GAME_PASS, self::GAME_FAIL))){
            //获取球迷巴士信息
            $staticFanBusInfo = Static_Data::getFanBusInfo($playerFanBusInfo['template_no']);

            //最大发车数量验证
            if (!empty($staticFanBusInfo['depart_num']) && $busNum > $staticFanBusInfo['depart_num']){
                E(Constant_Status::DATA_EXCEPTION);
            }
            //时间验证
            if (!empty($staticFanBusInfo['depart_min_second']) && !empty($staticFanBusInfo['depart_num']) && $busNum == $staticFanBusInfo['depart_num'] && ($nowTime - $playerFanBusInfo['open_time']) < $staticFanBusInfo['depart_min_second']){
                E(Constant_Status::DATA_EXCEPTION);
            }

            $score = $busNum * $config['depart_score'];
            //本周累计积分
            $updateFanBusData['total_score'] = $playerFanBusInfo['total_score'] + $score;
            //更新本周最高积分
            if ($score > $playerFanBusInfo['max_score']){
                $updateFanBusData['max_score'] = $score;
            }

            //--1.添加玩家积分排行榜
            $newScore = $updateFanBusData['total_score'] + tt_rank_decimal($nowTime);
            $this->redis->addFanBusPlayerScoreRank($this->serverId, $batchNo, $this->uid, $newScore, 86400*8);

            //今日累计积分
            $updateFanBusData['score_last_day'] = date('Ymd');
            $updateFanBusData['score_last_day_num'] = $todayTotalScore+$score;

            //通关
            if ($status == self::GAME_PASS){
                //如果有下一关
                $nextTemplateList = Static_Data::getFanBusList($playerFanBusInfo['template_no']+1);
                if (!empty($nextTemplateList)){
                    $updateFanBusData['open_time'] = $nowTime;
                    $updateFanBusData['score'] = 0;
                    $updateFanBusData['map'] = '';
                    $updateFanBusData['template_no'] = $playerFanBusInfo['template_no']+1;
                    $updateFanBusData['add_platform_num'] = 0;
                    $updateFanBusData['depart_num'] = 0;
                    $updateFanBusData['status'] = self::GAME_ING;
                    $nextNo = $playerFanBusInfo['template_no']+1;
                }else{//最后一关
                    $updateFanBusData['status'] = self::GAME_PASS;
                }

                if ($playerFanBusInfo['template_no'] > $playerFanBusInfo['max_stage_no']){
                    $updateFanBusData['max_stage_no'] = $playerFanBusInfo['template_no'];
                }
            }else{
                //游戏状态
                $updateFanBusData['status'] = self::GAME_FAIL;
            }
            //更新红点
            M('User_Flag')->triggerFlag($this->uid, 'fanBus');
        }

        //--1.设置玩家球迷巴士信息
        $this->redis->setPlayerFanBusInfo($this->uid, $batchNo, $updateFanBusData, $this->playerExpireTime);

        return array('score' => $score, 'next_no' => $nextNo);
    }

    /**
     * @desc 新增站台
     * @return array
     * @throws Exception
     */
    public function addPlatform(){
        $this->addLock();
        //球馆状态
        if(!M('User_Stadium')->getStadiumOpenStatus()){
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $batchNo = tt_monday_date_format();

        //获取配置信息
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FAN_BUS, true);
        if (empty($config)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取玩家球迷巴士信息
        $playerFanBusInfo = $this->redis->getPlayerFanBusInfo($this->uid, $batchNo);
        $playerFanBusInfo['add_platform_num'] = !empty($playerFanBusInfo['add_platform_num']) ? $playerFanBusInfo['add_platform_num'] : 0;

        if (empty($playerFanBusInfo['open_time'])){
            E(Constant_Status::FAN_BUS_IS_NOT_OPEN);
        }

        //是否已超扩展上限
        if ($playerFanBusInfo['add_platform_num'] >= $config['platform_extra_num']){
            E(Constant_Status::FAN_BUS_PLATFORM_EXTRA_IS_MAX);
        }

        $exchange = array();
        //获取道具数量
        $hasItemNum = M('User_PlayerBag')->getItemNum($config['platform_item_id']);
        //道具不足，需要抵扣星币
        if ($hasItemNum < $config['platform_item_num']){
            //道具不足时,需要抵扣星币数量
            $deductionNum = intval($config['platform_item_num'] - $hasItemNum) * $config['platform_admission_num'];
            //抵扣的星币
            tt_cost_to_exchange(array(array($config['platform_admission_type'], 0, $deductionNum)), $exchange);
            //如果有道具，则需要先扣除道具
            if (!empty($hasItemNum)){
                tt_cost_to_exchange(array(array(Constant_Param::AWARD_TYPE_ITEM, $config['platform_item_id'], $hasItemNum)), $exchange);
            }
            //道具消费活动(抵扣的部分也要计入消费道具)
            M('Common_Tracer')->activity(array(
                Constant_Param::ACTIVITY_ITEM_COST_TIMES => $config['platform_item_num'] - $hasItemNum,
            ), $this->uid, tt_time(), array(
                Constant_Param::ACTIVITY_ITEM_COST_TIMES => $config['platform_item_id'],
            ));
        }else{
            tt_cost_to_exchange(array(array(Constant_Param::AWARD_TYPE_ITEM, $config['platform_item_id'], $config['platform_item_num'])), $exchange);
        }
        //--1.扣除资源
        $exchangeRes = M('User_Player')->exchange($exchange);
        //--2.新增站台
        $this->redis->setPlayerFanBusInfo($this->uid, $batchNo, array('add_platform_num' => $playerFanBusInfo['add_platform_num'] + 1), $this->playerExpireTime);

        $result = array(
            'exchange'     => $exchangeRes,
        );

        return $result;
    }

    /**
     * @desc 直接发车
     * @return array
     * @throws Exception
     */
    public function depart(){
        $this->addLock();
        //球馆状态
        if(!M('User_Stadium')->getStadiumOpenStatus()){
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $batchNo = tt_monday_date_format();

        //获取配置信息
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FAN_BUS, true);
        if (empty($config)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取玩家球迷巴士信息
        $playerFanBusInfo = $this->redis->getPlayerFanBusInfo($this->uid, $batchNo);
        $playerFanBusInfo['depart_num'] = !empty($playerFanBusInfo['depart_num']) ? $playerFanBusInfo['depart_num'] : 0;

        if (empty($playerFanBusInfo['open_time'])){
            E(Constant_Status::FAN_BUS_IS_NOT_OPEN);
        }

        //是否已超扩展上限
        if ($playerFanBusInfo['depart_num'] >= $config['depart_max_num']){
            E(Constant_Status::FAN_BUS_DEPART_IS_MAX);
        }

        $exchange = array();
        //获取道具数量
        $hasItemNum = M('User_PlayerBag')->getItemNum($config['depart_item_id']);
        //道具不足，需要抵扣星币
        if ($hasItemNum < $config['depart_item_num']){
            //道具不足时,需要抵扣星币数量
            $deductionNum = intval($config['depart_item_num'] - $hasItemNum) * $config['depart_admission_num'];
            //抵扣的星币
            tt_cost_to_exchange(array(array($config['depart_admission_type'], 0, $deductionNum)), $exchange);
            //如果有道具，则需要先扣除道具
            if (!empty($hasItemNum)){
                tt_cost_to_exchange(array(array(Constant_Param::AWARD_TYPE_ITEM, $config['depart_item_id'], $hasItemNum)), $exchange);
            }
            //道具消费活动(抵扣的部分也要计入消费道具)
            M('Common_Tracer')->activity(array(
                Constant_Param::ACTIVITY_ITEM_COST_TIMES => $config['depart_item_num'] - $hasItemNum,
            ), $this->uid, tt_time(), array(
                Constant_Param::ACTIVITY_ITEM_COST_TIMES => $config['depart_item_id'],
            ));
        }else{
            tt_cost_to_exchange(array(array(Constant_Param::AWARD_TYPE_ITEM, $config['depart_item_id'], $config['depart_item_num'])), $exchange);
        }
        //--1.扣除资源
        $exchangeRes = M('User_Player')->exchange($exchange);
        //--2.新增站台
        $this->redis->setPlayerFanBusInfo($this->uid, $batchNo, array('depart_num' => $playerFanBusInfo['depart_num'] + 1), $this->playerExpireTime);

        $result = array(
            'exchange'     => $exchangeRes,
        );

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

        //获取玩家球迷巴士信息
        $playerFanBusInfo = $this->redis->getPlayerFanBusInfo($this->uid, $batchNo);
        //开启次数
        $playerFanBusInfo['open_no'] = !empty($playerFanBusInfo['open_no']) ? $playerFanBusInfo['open_no'] : 0;
        //累计积分
        $playerFanBusInfo['total_score'] = !empty($playerFanBusInfo['total_score']) ? $playerFanBusInfo['total_score'] : 0;
        //通关最大关卡号
        $playerFanBusInfo['max_stage_no'] = !empty($playerFanBusInfo['max_stage_no']) ? $playerFanBusInfo['max_stage_no'] : 0;

        //获取任务列表
        $staticTaskList = Static_Data::getFanBusTaskList();

        $list = array();
        if (!empty($staticTaskList)){
            foreach ($staticTaskList as $staticTaskRow){

                //获取卡册任务信息
                $staticTaskInfo = Static_Data::getFanBusTaskInfo($staticTaskRow['id']);

                $info = array('id' => $staticTaskRow['id'], 'title' => $staticTaskInfo['title'], 'condition_num' => $staticTaskInfo['condition_num'],'reward_list' => array(), 'reward_status' =>  self::REWARD_STATUS_NOT_LIMIT, 'type' => $staticTaskInfo['type']);

                if ($staticTaskInfo['type'] == 1){
                    $info['has_num'] = $playerFanBusInfo['total_score'];
                }elseif ($staticTaskInfo['type'] == 2){
                    $info['has_num'] = $playerFanBusInfo['open_no'];
                }else{
                    $info['has_num'] = $playerFanBusInfo['max_stage_no'];
                }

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

                    //获取玩家球迷巴士任务信息
                    $playerTaskInfo = $this->redis->getPlayerFanBusTaskInfo($this->uid, $batchNo, $staticTaskRow['id']);

                    if (!empty($playerTaskInfo['gain_reward_time'])){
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

        //获取任务信息
        $staticTaskInfo = Static_Data::getFanBusTaskInfo($taskId);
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

        //获取任务信息
        $playerTaskInfo = $this->redis->getPlayerFanBusTaskInfo($this->uid, $batchNo, $taskId);
        //是否已领奖
        if (!empty($playerTaskInfo['gain_reward_time'])){
            E(Constant_Status::REWARD_HAS_DRAW);
        }

        //获取玩家球迷巴士信息
        $playerFanBusInfo = $this->redis->getPlayerFanBusInfo($this->uid, $batchNo);
        //开启次数
        $playerFanBusInfo['open_no'] = !empty($playerFanBusInfo['open_no']) ? $playerFanBusInfo['open_no'] : 0;
        //累计积分
        $playerFanBusInfo['total_score'] = !empty($playerFanBusInfo['total_score']) ? $playerFanBusInfo['total_score'] : 0;
        //通关最大关卡号
        $playerFanBusInfo['max_stage_no'] = !empty($playerFanBusInfo['max_stage_no']) ? $playerFanBusInfo['max_stage_no'] : 0;

        if ($staticTaskInfo['type'] == 1){
            $hasNum = $playerFanBusInfo['total_score'];
        }elseif ($staticTaskInfo['type'] == 2){
            $hasNum = $playerFanBusInfo['open_no'];
        }else{
            $hasNum = $playerFanBusInfo['max_stage_no'];
        }

        //是否满足条件
        if ($hasNum < $staticTaskInfo['condition_num']){
            E(Constant_Status::REWARD_CONDITION_NUM_NOT_ENOUGH);
        }

        //--1.设置玩家领奖信息
        $this->redis->setPlayerFanBusTaskInfo($this->uid, $batchNo, $taskId, array('gain_reward_time' => tt_time()), $this->playerExpireTime);

        //--2.领取奖励
        $exchange = array();
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeRes = M('User_Player')->exchange($exchange);

        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'fanBus');

        $result = array(
            'exchange'   => $exchangeRes,
        );

        return $result;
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
        $staticRankRewardMinLimitNumInfo = Static_Data::getRankRewardMinLimitNumInfo(Constant_Param::RANK_REWARD_TYPE_FAN_BUS);
        $minRankScore = !empty($staticRankRewardMinLimitNumInfo['limit_num']) ? $staticRankRewardMinLimitNumInfo['limit_num'] : 1;

        $rankKey = $this->redis->getRankKey($this->serverId, $batchNo);
        return M('User_Activity')->getRankList(Constant_Param::RANK_REWARD_TYPE_FAN_BUS, 0, $rankKey, $minRankScore, [], false);
    }

    /**
     * @desc 排行榜奖励
     * @return array
     * @throws Exception
     */
    public function getRankRewardList(){
        $list = array();
        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_FAN_BUS);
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
        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_FAN_BUS);
        if(empty($staticRankRewardList)) {
            return false;
        }

        $batchNo = tt_monday_date_format(-1);

        $lockKey = tt_create_rkey(array('LOCK_FAN_BUS_SEND_RANK_REWARD', $batchNo));
        $lockResult = $this->addLock($lockKey, 86400 * 8, false);
        if(!$lockResult){
            return false;
        }

        list($rankRewardList, $messageList, $scoreLimits, $baseMessageId) = M('User_Rank')->getRankRewardList($staticRankRewardList);
        $lastRankReward = end($staticRankRewardList);

        $serverList = Static_Data::getOpenServerList();
        foreach ($serverList as $serverInfo) {
            //当天只能执行一次,加锁处理
            $lockKey = tt_create_rkey(['LOCK_FAN_BUS_SEND_RANK_REWARD_SERVER', $serverInfo['id'], $batchNo]);
            $lockResult = $this->addLock($lockKey, 86400 * 8, false);
            if(!$lockResult) {
                continue;
            }

            //获取排名奖励最低上榜信息
            $staticRankRewardMinLimitNumInfo = Static_Data::getRankRewardMinLimitNumInfo(Constant_Param::RANK_REWARD_TYPE_FAN_BUS);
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
        $data = array('free' => 0, 'task' => 0);

        //球馆状态
        if(M('User_Stadium')->getStadiumOpenStatus()){

            $batchNo = tt_monday_date_format();
            //获取玩家球迷巴士信息
            $playerFanBusInfo = $this->redis->getPlayerFanBusInfo($this->uid, $batchNo);
            //游戏状态
            $playerFanBusInfo['status'] = !empty($playerFanBusInfo['status']) ? $playerFanBusInfo['status'] : 0;
            //免费次数
            $playerFanBusInfo['free_last_day'] = !empty($playerFanBusInfo['free_last_day']) ? $playerFanBusInfo['free_last_day'] : 0;
            $playerFanBusInfo['free_last_day_num'] = !empty($playerFanBusInfo['free_last_day_num']) ? $playerFanBusInfo['free_last_day_num'] : 0;

            //获取免费次数信息
            $freeNumInfo = $this->_getFreeNumInfo($playerFanBusInfo['free_last_day'], $playerFanBusInfo['free_last_day_num']);
            if (!empty($freeNumInfo['free_has_num']) && $playerFanBusInfo['status'] != self::GAME_ING){
                $data['free'] = 1;
            }

            //成就奖励
            $data['task'] = $this->getTaskList(1);
        }

        M('User_Flag')->setPlayerFlag(['fan_bus' => $data]);

        Redis()->commitMulti();

        return array('fan_bus' => $data);
    }
}