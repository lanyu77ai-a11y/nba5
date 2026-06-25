<?php
/**
 * Copyright (c) 2019,大事科技
 * 文件名称:Battle.php
 * 摘    要: 血战到底model
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2022/06/29
 */
class Model_User_Battle extends Model_User_Base {
    /** @var Model_Redis_Battle $redis */
    private $redis;

    const MAX_POWER = 10000;//最大体力
    const MAX_BARRIER_NO = 15;//最大关卡

    const REWARD_STATUS_NOT_LIMIT  = 0; //不可领取
    const REWARD_STATUS_ALLOW_GAIN = 1; //可领取
    const REWARD_STATUS_HAS_GAIN   = 2; //已领取

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('Battle');
    }

    /**
     * @desc 首页
     * @param $barrierNo
     * @return array
     * @throws Exception
     */
    public function index($barrierNo){
        $todayResetCount = $this->_getTodayResetCount();

        $playerBattleDetailInfo = $this->redis->getPlayerBattleDetailInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times']);
        $playerBattleDetailInfo['last_barrier_no'] = !empty($playerBattleDetailInfo['last_barrier_no']) ? (int)$playerBattleDetailInfo['last_barrier_no'] : 0;
        $playerBattleDetailInfo['star_num'] = !empty($playerBattleDetailInfo['star_num']) ? (int)$playerBattleDetailInfo['star_num'] : 0;
        $playerBattleDetailInfo['first_fight_time'] = !empty($playerBattleDetailInfo['first_fight_time']) ? (int)$playerBattleDetailInfo['first_fight_time'] : 0;

        //当日未生成对手
        $addLock = 0;
        $expireTime = $this->getExpireTime();
        if (empty($playerBattleDetailInfo['create_time'])){
            $this->addLock();
            $playerBattleBarrierInfo = $this->findBattleBarrier($todayResetCount['period_day'], $todayResetCount['period_times']);
            $addLock = 1;
            $this->redis->setPlayerBattleDetailInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], ['create_time' => tt_time()], $expireTime);
        }

        $playerBattleInfo = $this->redis->getPlayerBattleInfo($this->uid);
        if (empty($playerBattleInfo['first_join_time'])){
            $this->redis->setPlayerBattleInfo($this->uid, ['first_join_time' => tt_time()], $this->playerExpireTime);
        }

        if (empty($barrierNo)){
            $barrierNo = $playerBattleDetailInfo['last_barrier_no'] + 1;
            if ($barrierNo > self::MAX_BARRIER_NO){
                $barrierNo = self::MAX_BARRIER_NO;
            }
        }

        //获取静态库关卡信息（最大星数）
        $BarrierMaxStarNum = Static_Data::getBattleBarrierMaxStar($barrierNo);
        $starInfoRes['max_star_num'] = $BarrierMaxStarNum;
        //当前玩家本关获得的星数
        $starInfo = $this->redis->getPlayerBattleBarrierStarInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], $barrierNo);
        $starInfoRes['get_star_num'] = !empty($starInfo['get_star_num']) ? $starInfo['get_star_num'] : 0;

        //最近一次通关的关卡号
        if ($barrierNo > $playerBattleDetailInfo['last_barrier_no'] + 1){
            E(Constant_Status::BATTLE_BARRIER_NO_VIEW_PERMISSION);
        }

        //获取用户的关卡信息
        if (empty($playerBattleBarrierInfo)){
            $playerBattleBarrierInfo = $this->redis->getPlayerBattleBarrierInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], $barrierNo);
        }
        if (empty($playerBattleBarrierInfo)){
            E(Constant_Status::PARAM_ERROR);
        }
        $barrierInfoRes = array(
            'barrier_no' => $barrierNo,
        );

        /** @var Model_User_Lineup $lineupModel */
        $lineupModel = M('User_Lineup');

        //获取npc阵容信息
        $npcLineupInfo = $lineupModel->getNPCLineup($playerBattleBarrierInfo['npc_id'], [], $playerBattleBarrierInfo['ability_float']);
        //npc
        $barrierInfoRes['npc_info'] = $npcLineupInfo;
        //星数奖励
        $staticStarRewardList = Static_Data::getBattleStarRewardList();
        $starRewardList = [];
        foreach ($staticStarRewardList as $starRewardRow){
            if (!empty($starRewardRow['id'])){
                //获取奖励详情
                $starRewardInfo = Static_Data::getBattleStarRewardInfo($starRewardRow['id']);

                $rewardList = [];
                if (!empty($starRewardInfo['reward_detail_id'])){
                    //获取奖励奖品
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($starRewardInfo['reward_detail_id']);
                    if (!empty($rewardDetailInfo)){
                        $rewardList = tt_get_view_rewards($rewardDetailInfo['awards']);
                    }
                }

                //无法领取
                if ($playerBattleDetailInfo['star_num'] < $starRewardInfo['star_num']){
                    $starRewardInfo['reward_status'] = self::REWARD_STATUS_NOT_LIMIT;
                }else{//是否已领取
                    //获取玩家领取情况
                    $playerStarRewardInfo = $this->redis->getPlayerStarRewardInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], $starRewardRow['id']);
                    if (!empty($playerStarRewardInfo)){//已领取
                        $starRewardInfo['reward_status'] = self::REWARD_STATUS_HAS_GAIN;
                    }else{//待领取
                        $starRewardInfo['reward_status'] = self::REWARD_STATUS_ALLOW_GAIN;
                    }
                }

                $starRewardList[] = array('num' => $starRewardInfo['star_num'], 'reward_status' => $starRewardInfo['reward_status'], 'star_reward_id' => $starRewardRow['id'], 'reward_list' => $rewardList);
            }
        }

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BATTLE, true);

        //玩家阵容检测
        $lineupId = M('User_Lineup')->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_BATTLE);
        if (empty($lineupId)){
            if (empty($addLock)){
                $this->addLock();
            }
            //创建新的空阵容
            $lineupData = M("User_Lineup")->createPlayerLineup(Model_User_Lineup::LINEUP_TYPE_BATTLE);
            if(empty($lineupData['id'])){
                E(Constant_Status::CREATE_LINEUP_FAIL);
            }
            $lineupId = $lineupData['id'];
        }

        //已通关关卡列表
        $barrierList = [];
        for($no = 1; $no <= $playerBattleDetailInfo['last_barrier_no'];$no++){
            $playerBattleBarrierInfo = $this->redis->getPlayerBattleBarrierInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], $no);

            $staticNpcInfo = Static_Data::getNpcInfo($playerBattleBarrierInfo['npc_id']);
            $barrierList[] = [
                'barrier_no'   => $no,
                'get_star_num' => !empty($playerBattleBarrierInfo['get_star_num']) ? $playerBattleBarrierInfo['get_star_num'] : 0,
                'team_id'      => $staticNpcInfo['team_id'],
            ];
        }

        //获取恢复体力信息
        $recoverInfo = $this->getRecoverInfo($todayResetCount);

        //玩家最后一次查看时间
        $playerFlagTimeInfo = Redis('Flag')->getPlayerFlagTime($this->uid, ['battle_view_time']);
        if (empty($playerFlagTimeInfo['battle_view_time']) || $playerFlagTimeInfo['battle_view_time'] < strtotime(date('Ymd'))){
            Redis('Flag')->setPlayerFlagTime($this->uid, ['battle_view_time' => tt_time()], $this->playerExpireTime);
            //更新红点
            M('User_Flag')->triggerFlag($this->uid, 'battle');
        }

        return array(
            'barrier'             => $barrierInfoRes,
            'player_battle'       => $playerBattleDetailInfo,
            'star_info'           => $starInfoRes,
            'star_reward_list'    => $starRewardList,
            'challenger_num_info' => $todayResetCount,
            'reset_cost_info'     => ['reset_cost_type' => $config['reset_cost_type'], 'reset_cost_num' => $config['reset_cost_num']],
            'lineup_id'           => $lineupId,
            'max_barrier_no'      => self::MAX_BARRIER_NO,
            'first_join_time'     => !empty($playerBattleInfo['first_join_time']) ? $playerBattleInfo['first_join_time'] : 0,
            'barrier_list'        => $barrierList,
            'recover_info'        => $recoverInfo,
        );
    }

    /**
     * @desc 匹配对手
     * @param $day int 日期
     * @param $times int 次数
     * @return array|bool|int
     * @throws Exception
     */
    public function findBattleBarrier($day, $times){
        //首关关卡信息
        $firstBarrierInfo = [];

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BATTLE, true);
        if (empty($config)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $playerBattleInfo = $this->redis->getPlayerBattleInfo($this->uid);
        $playerBattleInfo['ability'] = !empty($playerBattleInfo['ability']) ? $playerBattleInfo['ability'] : 0;
        $playerBattleInfo['last_day_max_star_num'] = !empty($playerBattleInfo['last_day_max_star_num']) ? $playerBattleInfo['last_day_max_star_num'] : 0;
        $playerBattleInfo['last_day_type'] = !empty($playerBattleInfo['last_day_type']) ? $playerBattleInfo['last_day_type'] : 0;

        if (!empty($playerBattleInfo['last_day']) && $playerBattleInfo['last_day'] != date('Ymd')){
            if ($playerBattleInfo['last_day_max_star_num'] >= $config['add_ability_star_num']){
                $updatePlayerBattleData['last_day_type'] = 1;
                $playerBattleInfo['ability'] += $config['day_float_ability'];
            }else{
                if (!empty($playerBattleInfo['last_day_is_fail']) && $playerBattleInfo['last_day_type'] != 2){
                    $updatePlayerBattleData['last_day_type'] = 2;
                    $playerBattleInfo['ability'] -= $config['day_float_ability'];
                }
            }
        }
        $updatePlayerBattleData['ability'] = $playerBattleInfo['ability'];
        $updatePlayerBattleData['last_day'] = 0;
        $updatePlayerBattleData['last_day_max_star_num'] = 0;
        $updatePlayerBattleData['last_day_is_fail'] = 0;

        $this->redis->setPlayerBattleInfo($this->uid, $updatePlayerBattleData, $this->playerExpireTime);


        //玩家匹配战力(玩法基础战力+浮动战力)
        $playerMatchAbility = $config['ability'] + $playerBattleInfo['ability'];

        $staticNpcListByType = Static_Data::getNpcListByType(Constant_Param::NPC_TYPE_BATTLE);
        $keyArr = array_rand($staticNpcListByType, self::MAX_BARRIER_NO);
        $npcIdArr = [];
        foreach ($keyArr as $key){
            $npcIdArr[] = $staticNpcListByType[$key];
        }
        shuffle($npcIdArr);

        $expireTime = $this->getExpireTime();

        $currTime = tt_time();

        /** @var Model_User_Lineup $lineupModel */
        $lineupModel = M('User_Lineup');

        for ($barrierNo = 1; $barrierNo <= self::MAX_BARRIER_NO; $barrierNo++){
            //获取npc阵容信息
            $npcLineupInfo = $lineupModel->getNPCLineup($npcIdArr[$barrierNo-1]);
            $barrierAbility = $playerMatchAbility + $config['npc_float_ability_list'][$barrierNo];

            $barrierInfo = array(
                'npc_id'          => $npcIdArr[$barrierNo - 1],
                'barrier_ability' => $barrierAbility,
                'ability_float'   => $barrierAbility - $npcLineupInfo['ability'],
                'player_ability'  => $playerMatchAbility,
                'create_time'     => $currTime,
                'update_time'     => $currTime,
            );
            if ($barrierNo == 1){
                $firstBarrierInfo = $barrierInfo;
            }
            //设置玩家的关卡
            $this->redis->setPlayerBattleBarrierInfo($this->uid, $day, $times, $barrierNo, $barrierInfo, $expireTime);
            //设置玩家的关卡获得星数
            $barrierStarInfo = array('is_get_reward' => 0, 'get_star_num' => 0 ,'create_time' => $currTime, 'update_time' => $currTime);
            $this->redis->setPlayerBattleBarrierStarInfo($this->uid, $day, $times, $barrierNo, $barrierStarInfo, $expireTime);
        }

        return $firstBarrierInfo;
    }

    /**
     * @desc 获取用户血战到底重置次数
     * @return mixed
     */
    private function _getTodayResetCount() {
        $date = date('Ymd');
        $playerDateInfo = Redis('PlayerExtra')->getPlayerDate($this->uid, $date, ['battle_reset_times', 'battle_reset_reward_times']);
        //当日已重置次数
        $result["use_count"] = !empty($playerDateInfo['battle_reset_times']) ? $playerDateInfo['battle_reset_times'] : 0;
        //当日已重置领奖次数
        $result["use_reward_count"] = !empty($playerDateInfo['battle_reset_reward_times']) ? $playerDateInfo['battle_reset_reward_times'] : 0;

        $result["total"] = $this->_getVipConfig(Model_User_VipPrivilege::VIP_TYPE_BATTLE_COUNT);

        $result["remain_count"] = $result["total"] - $result["use_count"] - $result["use_reward_count"];
        if ($result["remain_count"] < 0) {
            $result["remain_count"] = 0;
        }
        //获取期次日期
        $result["period_day"] = date('Ymd');
        $result["period_times"] = $result["use_count"]  + $result["use_reward_count"] + 1;
        return $result;
    }

    /**
     * @desc 领取星级奖励
     * @param $starRewardId   int   奖励ID
     * @return bool|array
     * @throws Exception
     */
    public function gainStarReward($starRewardId){
        $this->addLock();
        //静态库--奖励信息是否存在
        $starRewardInfo = Static_Data::getBattleStarRewardInfo($starRewardId);
        if(empty($starRewardInfo) || empty($starRewardInfo['id']) || empty($starRewardInfo['reward_detail_id'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        //获取期次ID
        $todayResetCount = $this->_getTodayResetCount();
        //玩家是否已达到领取条件
        $playerBattleDetailInfo = $this->redis->getPlayerBattleDetailInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times']);
        if (empty($playerBattleDetailInfo['star_num']) || $playerBattleDetailInfo['star_num'] < $starRewardInfo['star_num']){
            E(Constant_Status::BATTLE_STAR_NUM_NOT_ENOUGH);
        }
        //玩家是否已经领取过奖励
        $playerStarRewardInfo = $this->redis->getPlayerStarRewardInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], $starRewardId);
        if (!empty($playerStarRewardInfo)){
            E(Constant_Status::BATTLE_STAR_ALREADY_GAIN);
        }

        $expireTime = $this->getExpireTime();
        //-------领取奖励
        //--1.记录玩家领取记录
        $starRewardData = array('create_time' => tt_time());
        $this->redis->setPlayerStarRewardInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], $starRewardId, $starRewardData, $expireTime);
        //--2.领取对应的奖励
        //获取奖励奖品
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($starRewardInfo['reward_detail_id']);
        if (empty($rewardDetailInfo)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        $exchange = array();
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeRes = M('User_Player')->exchange($exchange);

        $result = array(
            'exchange'   => $exchangeRes,
        );

        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'battle');

        //更新红点
        return $result;
    }

    /**
     * @desc    获取血战到底关卡详情
     * @param   $barrierNo   int     关卡号
     * @return  array|int
     * @date    2019-12-7
     * @throws Exception
     */
    public function getBarrierDetail($barrierNo){
        //获取期次ID
        $todayResetCount = $this->_getTodayResetCount();
        //获取玩家关卡信息
        $playerBattleBarrierInfo = $this->redis->getPlayerBattleBarrierInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], $barrierNo);
        if (empty($playerBattleBarrierInfo)){
            E(Constant_Status::BATTLE_BARRIER_NOT_EXISTS);
        }
        //是否可以查看此关卡(玩家打过此关，或者是玩家将要打的下一关)
        $playerBattleDetailInfo = $this->redis->getPlayerBattleDetailInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times']);
        //最近一次通关的关卡号
        $lastBarrierNo = !empty($playerBattleDetailInfo['last_barrier_no']) ? $playerBattleDetailInfo['last_barrier_no'] : 0;
        if ($barrierNo > $lastBarrierNo+1){
            E(Constant_Status::BATTLE_BARRIER_NO_VIEW_PERMISSION);
        }

        //玩家关卡星数信息
        $starInfo = $this->redis->getPlayerBattleBarrierStarInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], $barrierNo);

        $result['barrier_info'] = array('barrier_no' => $barrierNo);

        //获取本关卡星级奖励
        $starListRes = array();
        $starList = Static_Data::getBattleBarrierStarList($barrierNo);
        if (!empty($starList)){
            foreach ($starList as $v){
                //获取奖励包详情
                $rewardList = [];
                if (!empty($v['reward_detail_id'])){
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($v['reward_detail_id']);
                    if (!empty($rewardDetailInfo['awards'])){
                        $rewardList = tt_get_view_rewards($rewardDetailInfo['awards']);
                    }
                }
                $starListRes[] = array(
                    'star_num' => $v['star_num'],
                    'is_get_reward' => ($starInfo['get_star_num'] >= $v['star_num']) ? 1 : 0,
                    'reward_info' => $rewardList
                );
            }
        }
        $result['star_list'] = $starListRes;

        /** @var Model_User_Lineup $lineupModel */
        $lineupModel = M('User_Lineup');

        //获取npc阵容信息
        $npcLineupInfo = $lineupModel->getNPCLineup($playerBattleBarrierInfo['npc_id'], [], $playerBattleBarrierInfo['ability_float']);
        $result['npc_info'] = $npcLineupInfo;

        return $result;
    }

    /**
     * @desc    挑战
     * @param   $barrierNo   int     关卡号
     * @return  array|int
     * @date    2019-12-11
     * @throws Exception
     */
    public function challenge($barrierNo){
        $this->addLock();

        //获取期次ID
        $todayResetCount = $this->_getTodayResetCount();
        //获取玩家关卡信息
        $playerBattleBarrierInfo = $this->redis->getPlayerBattleBarrierInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], $barrierNo);
        if (empty($playerBattleBarrierInfo) || empty($playerBattleBarrierInfo['npc_id'])){
            E(Constant_Status::BATTLE_BARRIER_NOT_EXISTS);
        }
        $playerBattleBarrierInfo['get_star_num'] = !empty($playerBattleBarrierInfo['get_star_num']) ? $playerBattleBarrierInfo['get_star_num'] : 0;

        //玩家星数奖励
        $starInfo = $this->redis->getPlayerBattleBarrierStarInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], $barrierNo);
        $starInfo['get_star_num'] = !empty($starInfo['get_star_num']) ? $starInfo['get_star_num'] : 0;
        $starInfo['is_get_reward'] = !empty($starInfo['is_get_reward']) ? $starInfo['is_get_reward'] : 0;

        //是否可以查看此关卡(玩家打过此关，或者是玩家将要打的下一关)
        $playerBattleDetailInfo = $this->redis->getPlayerBattleDetailInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times']);
        $playerBattleDetailInfo['star_num'] = !empty($playerBattleDetailInfo['star_num']) ? $playerBattleDetailInfo['star_num'] : 0;
        //最近一次通关的关卡号
        $lastBarrierNo = !empty($playerBattleDetailInfo['last_barrier_no']) ? $playerBattleDetailInfo['last_barrier_no'] : 0;
        if ($barrierNo > $lastBarrierNo+1){
            E(Constant_Status::BATTLE_BARRIER_NO_VIEW_PERMISSION);
        }

        //玩家阵容检测
        $lineupId = M('User_Lineup')->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_BATTLE);
        if (empty($lineupId)){
            E(Constant_Status::BATTLE_BARRIER_LINEUP_ID_NOT_EXISTS);
        }
        //检测阵容是否完整
        M('User_Lineup')->checkLineup(Model_User_Lineup::LINEUP_TYPE_BATTLE);
        //获取阵容最大槽位数
        $maxPos = M("User_Lineup")->getMaxPos(Model_User_Lineup::LINEUP_TYPE_BATTLE);

        //玩家当前阵容的卡牌信息(体力)
        $playerBattleCardList = array();
        for ($pos = 1; $pos <= $maxPos; $pos++) {
            $lineupCardsInfo = Redis('Lineup')->getLineupCardsInfo($lineupId, $pos);
            //每个位置都必须有人
            if (empty($lineupCardsInfo['cards_id'])){
                E(Constant_Status::LINEUP_NOT_FULL);
            }
            $cardsInfo = Redis("Cards")->getPlayerCardsInfo($lineupCardsInfo['cards_id'], array('card_id'));
            if(empty($cardsInfo['card_id'])){
                E(Constant_Status::CARD_NOT_EXISTS);
            }
            $staticCard = Static_Data::getCardInfo($cardsInfo['card_id']);
            if (empty($staticCard)){
                E(Constant_Status::CARD_NOT_EXISTS);
            }
            $playerBattleCardInfo = $this->redis->getPlayerBattleCardInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], $staticCard['card_member_id']);
            $playerBattleCardInfo['use_power'] = !empty($playerBattleCardInfo['use_power']) ? $playerBattleCardInfo['use_power'] : 0;
            if (!empty($playerBattleCardInfo['use_power']) && $playerBattleCardInfo['use_power'] >= self::MAX_POWER){
                E(Constant_Status::BATTLE_POWER_NOT_ENOUGH);
            }
            $playerBattleCardList[$cardsInfo['card_id']] = ['card_member_id' => $staticCard['card_member_id'], 'power' => self::MAX_POWER - $playerBattleCardInfo['use_power'], 'use_power' => $playerBattleCardInfo['use_power']];
        }

        /** @var Model_User_Fight $fightModel */
        $fightModel = M('User_Fight');

        //玩家
        $showGuest = $fightModel->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_BATTLE);
        //npc
        $staticNpcInfo = Static_Data::getNpcInfo($playerBattleBarrierInfo['npc_id']);
        $showHost = $fightModel->showNpcInfo($playerBattleBarrierInfo['npc_id'], $staticNpcInfo['team_id'], ['float_attr_num' => $playerBattleBarrierInfo['ability_float']]);

        $fightResult = $fightModel->fight(Model_User_Fight::FIGHT_TYPE_BATTLE, 0, [0, $playerBattleBarrierInfo['npc_id']], [$lineupId, 0], $showHost, $showGuest);

        $report['match_info'] = array(
            'report_id'     => $fightResult['match_live']['report_id'],
            'host_score'    => $fightResult['match_live']['host_score'],
            'guest_score'   => $fightResult['match_live']['guest_score'],
            'host_ability'  => $fightResult['host_team']['show_team']['team_ability'],
            'guest_ability' => $fightResult['guest_team']['show_team']['team_ability'],
            'host_player'   => $showHost,
            'guest_player'  => $showGuest,
        );

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BATTLE, true);

        //计算双方出场球员体力
        $fightResult = $this->calculatePower($fightResult, $config['power']);

        $cardPowerArr = [];
        $expireTime = $this->getExpireTime();

        //--1.扣除玩家出战卡牌体力
        foreach ($fightResult['guest_team']['card_list'] as $guestPositionInfo) {
            $cardId = $guestPositionInfo['card_id'];
            $playerBattleCardInfo = $playerBattleCardList[$cardId];

            $playerBattleCardInfo['use_power'] += bcmul($guestPositionInfo['card_match']['power_miss'], 100, 0);
            if ($playerBattleCardInfo['use_power'] >= self::MAX_POWER){
                $playerBattleCardInfo['use_power'] = self::MAX_POWER;
            }
            //剩余体力
            $cardPowerArr[$playerBattleCardInfo['card_member_id']]['remain'] = floatval(bcdiv((self::MAX_POWER - $playerBattleCardInfo['use_power']),100, 1));
            //本次扣除体力
            $cardPowerArr[$playerBattleCardInfo['card_member_id']]['curr'] = bcdiv(($playerBattleCardInfo['use_power'] - $playerBattleCardList[$cardId]['use_power']), 100 ,2);

            //设置玩家血战到底卡牌信息
            $this->redis->setPlayerBattleCardInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], $playerBattleCardInfo['card_member_id'], array('use_power' => $playerBattleCardInfo['use_power']), $expireTime);
            //设置玩家挑战卡牌列表
            $this->redis->addPlayerBattleCardList($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], $playerBattleCardInfo['card_member_id'], $expireTime);
        }

        //应该拿到几星奖励包
        $starResult = $this->getStarResult($fightResult['match_live'], $barrierNo, $starInfo['get_star_num']);

        //记录每天最大星数
        $day = date('Ymd');
        $updatePlayerBattleData['last_day'] = $day;
        //获得对应奖励
        $rewardList = array();
        //获得vip额外对应奖励
        $exchangeResult = [];
        if (!empty($starResult)){
            //--3.获得此关卡对应的星级奖励
            if (!empty($starResult['reward_detail_id_list'])){
                $exchange = array();
                foreach ($starResult['reward_detail_id_list'] as $rewardDetailId){
                    if (!empty($rewardDetailId)){
                        $rewardDetailInfo = Static_Data::getRewardDetailInfo($rewardDetailId);
                        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
                    }
                }
                if (!empty($exchange)){
                    $exchangeResult = M('User_Player')->exchange($exchange);
                }
            }
            //--4.更新数据表 player_battle_barrier_star
            //原先没有过关，则看这次是否过关
            $updateStarData = array();
            if ($starInfo['is_get_reward'] == 0 && $starResult['is_get_reward'] == 1){
                $updateStarData['is_get_reward'] = $starResult['is_get_reward'];
            }
            //--5.星数更新(原先获得的星数量没有这次大则更新)
            if ($starInfo['get_star_num'] < $starResult['max_star_num']){
                $updateStarData['get_star_num'] = $starResult['max_star_num'];
            }

            //奖励id
            if (!empty($starResult['reward_detail_id_list'])){
                $rewardDetailIdStr = implode(',', $starResult['reward_detail_id_list']);
                if (!empty($starInfo['reward_detail_ids'])){
                    $updateStarData['reward_detail_ids'] = $starInfo['reward_detail_ids'].",".$rewardDetailIdStr;
                }else{
                    $updateStarData['reward_detail_ids'] = $rewardDetailIdStr;
                }
            }

            if (count($updateStarData) > 0){
                $this->redis->setPlayerBattleBarrierStarInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], $barrierNo, $updateStarData, $expireTime);
            }

            //--6.关卡星数更新(原先获得的星数量没有这次大则更新) 更新数据表 player_battle_barrier
            if ($playerBattleBarrierInfo['get_star_num'] < $starResult['max_star_num']){
                $this->redis->setPlayerBattleBarrierInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], $barrierNo, array('get_star_num' => $starResult['max_star_num']), $expireTime);
            }

            //--7.累计奖励星星
            $isUpdatePlayerBattleDetail = 0;
            $currAddStarNum = 0;
            if (!empty($starResult['curr_add_star_num']) && $starResult['curr_add_star_num'] > 0){
                $playerBattleDetailInfo['star_num'] += $starResult['curr_add_star_num'];
                $isUpdatePlayerBattleDetail = 1;
                $currAddStarNum = $starResult['curr_add_star_num'];

                $period = tt_monday_date_format();
                $weekExpireTime = $this->getWeekExpireTime();
                $this->redis->setPlayerBattlePassportInfo($this->uid, $period, ['star_num' => $currAddStarNum], $weekExpireTime);

                $playerBattleInfo = $this->redis->getPlayerBattleInfo($this->uid);
                $playerBattleInfo['last_day_max_star_num'] = !empty($playerBattleInfo['last_day_max_star_num']) ? $playerBattleInfo['last_day_max_star_num'] : 0;
                if ((empty($playerBattleInfo['last_day']) || $playerBattleInfo['last_day'] == $day)){
                    if ($playerBattleDetailInfo['star_num'] > $playerBattleInfo['last_day_max_star_num']){
                        $updatePlayerBattleData['last_day_max_star_num'] = $playerBattleDetailInfo['star_num'];
                    }
                }
            }
            //--8.最后战斗的关卡更新(大于最后一次战斗的关卡才更新)
            if ($starResult['is_get_reward'] == 1 && $barrierNo > $lastBarrierNo){
                $playerBattleDetailInfo['last_barrier_no'] = $barrierNo;
                $isUpdatePlayerBattleDetail = 1;
            }
            //血战到底闯关(每次闯关都记录，之前是当前关卡大于上次闯关关卡才记录)
            M('Common_Tracer')->trace(Model_Common_Tracer::BATTLE_END_BARRIER , $this->uid , $todayResetCount['period_times'] , $barrierNo , array($todayResetCount['period_day'], $lastBarrierNo , $starResult['max_star_num'], $currAddStarNum));

            if ($isUpdatePlayerBattleDetail == 1){
                $this->redis->setPlayerBattleDetailInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], $playerBattleDetailInfo, $expireTime);
            }
        }

        //本轮首次战斗时间
        if (empty($playerBattleDetailInfo['first_fight_time'])){
            $this->redis->setPlayerBattleDetailInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], ['first_fight_time' => tt_time()], $expireTime);
        }

        M('Common_Tracer')->activity(array(
            Constant_Param::ACTIVITY_BATTLE_TIMES => 1,
        ), $this->uid, tt_time());

 
        //生成战报
        $report['is_guest_win'] = ($fightResult['match_live']['guest_score'] > $fightResult['match_live']['host_score']) ? 1 : 0;//是否打赢比赛
        $report['get_star_num'] = $starResult['max_star_num'];//本次获得的星数
        $report['is_win_power_zero'] = $starResult['is_win_power_zero'];//是否耗尽体力赢
        $report['reward_list'] = $rewardList;//获得奖励
        $report['card_power_list'] = $cardPowerArr;//体力
        $report['exchange'] = $exchangeResult;

        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'battle');

        $updatePlayerBattleData['last_day_is_fail'] = empty($report['is_guest_win']) ? 1 : 0;
        $this->redis->setPlayerBattleInfo($this->uid, $updatePlayerBattleData, $this->playerExpireTime);
        return $report;
    }

    /**
     * @desc 计算体力消耗
     * @param $fightResult
     * @param $powerConf
     * @return array
     */
    public function calculatePower($fightResult, $powerConf){
        //是否主队获胜
        $isHostWin = ($fightResult['match_live']['host_score'] > $fightResult['match_live']['guest_score']) ? 1 : 0;
        //{"score":{"ratio":0.5,"max":30},"two_times":{"ratio":0.4,"max":10},"three_times":{"ratio":0.5,"max":15},"free_throw":{"ratio":0.1,"max":5},"assists":{"ratio":0.2,"max":5},"rebounds":{"ratio":0.5,"max":5},"steals":{"ratio":0.6,"max":5},"blocks":{"ratio":0.5,"max":5},"time":{"ratio":0.2,"max":10},"win":5}
        //主队客队失去的体力
        $hostPowerMiss = $guestPowerMiss = 0;
        //主队
        foreach ($fightResult['guest_team']['card_list'] as $position => &$guestPositionInfo){

            $guestPositionInfo['card_match']['p'] = !empty($guestPositionInfo['card_match']['p']) ? $guestPositionInfo['card_match']['p'] : 0;
            $guestPositionInfo['card_match']['twt'] = !empty($guestPositionInfo['card_match']['twt']) ? $guestPositionInfo['card_match']['twt'] : 0;
            $guestPositionInfo['card_match']['tht'] = !empty($guestPositionInfo['card_match']['tht']) ? $guestPositionInfo['card_match']['tht'] : 0;
            $guestPositionInfo['card_match']['ft'] = !empty($guestPositionInfo['card_match']['ft']) ? $guestPositionInfo['card_match']['ft'] : 0;
            $guestPositionInfo['card_match']['at'] = !empty($guestPositionInfo['card_match']['at']) ? $guestPositionInfo['card_match']['at'] : 0;
            $guestPositionInfo['card_match']['rt'] = !empty($guestPositionInfo['card_match']['rt']) ? $guestPositionInfo['card_match']['rt'] : 0;
            $guestPositionInfo['card_match']['st'] = !empty($guestPositionInfo['card_match']['st']) ? $guestPositionInfo['card_match']['st'] : 0;
            $guestPositionInfo['card_match']['bt'] = !empty($guestPositionInfo['card_match']['bt']) ? $guestPositionInfo['card_match']['bt'] : 0;
            $guestPositionInfo['card_match']['sp'] = !empty($guestPositionInfo['card_match']['sp']) ? $guestPositionInfo['card_match']['sp'] : 0;

            $guestPositionPowerMiss = 0;
            //1--得分
            $missPower = bcmul($guestPositionInfo['card_match']['p'], $powerConf['score']['ratio'], 2);
            if ($missPower > $powerConf['score']['max']){
                $missPower = $powerConf['score']['max'];
            }
            $guestPositionPowerMiss = bcadd($guestPositionPowerMiss, $missPower, 2);
            //2--2分出手数
            $missPower = bcmul($guestPositionInfo['card_match']['twt'], $powerConf['two_times']['ratio'], 2);
            if ($missPower > $powerConf['two_times']['max']){
                $missPower = $powerConf['two_times']['max'];
            }
            $guestPositionPowerMiss = bcadd($guestPositionPowerMiss, $missPower, 2);
            //3--3分出手数
            $missPower = bcmul($guestPositionInfo['card_match']['tht'], $powerConf['three_times']['ratio'], 2);
            if ($missPower > $powerConf['three_times']['max']){
                $missPower = $powerConf['three_times']['max'];
            }
            $guestPositionPowerMiss = bcadd($guestPositionPowerMiss, $missPower, 2);

            //4--罚球出手数
            $missPower = bcmul($guestPositionInfo['card_match']['ft'], $powerConf['free_throw']['ratio'], 2);
            if ($missPower > $powerConf['free_throw']['max']){
                $missPower = $powerConf['free_throw']['max'];
            }
            $guestPositionPowerMiss = bcadd($guestPositionPowerMiss, $missPower, 2);
            //5--助攻数
            $missPower = bcmul($guestPositionInfo['card_match']['at'], $powerConf['assists']['ratio'], 2);
            if ($missPower > $powerConf['assists']['max']){
                $missPower = $powerConf['assists']['max'];
            }
            $guestPositionPowerMiss = bcadd($guestPositionPowerMiss, $missPower, 2);
            //6--篮板数
            $missPower = bcmul($guestPositionInfo['card_match']['rt'], $powerConf['rebounds']['ratio'], 2);
            if ($missPower > $powerConf['rebounds']['max']){
                $missPower = $powerConf['rebounds']['max'];
            }
            $guestPositionPowerMiss = bcadd($guestPositionPowerMiss, $missPower, 2);
            //7--抢断数
            $missPower = bcmul($guestPositionInfo['card_match']['st'], $powerConf['steals']['ratio'], 2);
            if ($missPower > $powerConf['steals']['max']){
                $missPower = $powerConf['steals']['max'];
            }
            $guestPositionPowerMiss = bcadd($guestPositionPowerMiss, $missPower, 2);
            //8--封盖数
            $missPower = bcmul($guestPositionInfo['card_match']['bt'], $powerConf['blocks']['ratio'], 2);
            if ($missPower > $powerConf['blocks']['max']){
                $missPower = $powerConf['blocks']['max'];
            }
            $guestPositionPowerMiss = bcadd($guestPositionPowerMiss, $missPower, 2);
            //9--时间
            //最高出场时间分钟
            $minute = intval($guestPositionInfo['card_match']['sp']/600);
            if ($minute < 1){
                $minute = 1;
            }
            $missPower = bcmul($minute, $powerConf['time']['ratio'], 2);
            if ($missPower > $powerConf['time']['max']){
                $missPower = $powerConf['time']['max'];
            }
            $guestPositionPowerMiss = bcadd($guestPositionPowerMiss, $missPower, 2);

            //win
            if ($isHostWin){//主队获胜
                $guestPositionPowerMiss = bcadd($guestPositionPowerMiss , $powerConf['lose'] ,2);
            }

            //客队此球员失去体力
            $guestPositionInfo['card_match']['power_miss'] = $guestPositionPowerMiss;
            //客队总失去体力
            $guestPowerMiss = bcadd($guestPowerMiss, $guestPositionPowerMiss, 2);
        }

        $fightResult['host_team']['total_power_miss'] = $hostPowerMiss;
        $fightResult['guest_team']['total_power_miss'] = $guestPowerMiss;
        return $fightResult;
    }

    /**
     * @desc 获取挑战星级结果，第一次打本关如果只拿到一星奖励。则累计一颗星级和拿到一星奖励包。下次拿3星。则第二次可累计多2颗星，并且拿到本关2星和3星的奖励包
     * @param $scoreArr
     * @param $barrierNo    int     关卡号
     * @param $getStarNum   int     玩家已获得的星数
     * @return bool|array
     */
    public function getStarResult($scoreArr, $barrierNo, $getStarNum){
        //获取本关星级奖励列表
        $barrierStarList = Static_Data::getBattleBarrierStarList($barrierNo);
        if (empty($barrierStarList)){
            return false;
        }
        //本次挑战获得的最大星数
        $maxStarNum = 0;
        //本次可以拿到的奖励包
        $rewardDetailIdList = array();
        //是否过关
        $isGetReward = 0;
        //是否耗尽体力来过关
        $isWinPowerZero = 0;

        $barrierStarList = array_reverse($barrierStarList);

        foreach ($barrierStarList as $barrierStar){
            if (!empty($barrierStar['star_mission'])){
                $starMissionArr = explode(',', $barrierStar['star_mission']);
                //下面是根据规则取反，只要有一条不满足，就无法拿到对应的星级奖励
                $allowGet = 1;
                foreach ($starMissionArr as $value){
                    switch ($value){
                        case '1'://获得胜利（取反:玩家失败）
                            if ($scoreArr['guest_score'] < $scoreArr['host_score']){
                                $allowGet = 0;
                            }
                            break;
                        case '2'://净胜分5分及以上（取反）
                            if (($scoreArr['guest_score'] - $scoreArr['host_score']) < 5){
                                $allowGet = 0;
                            }
                            break;
                        case '3'://净胜分10分及以上（取反）
                            if (($scoreArr['guest_score'] - $scoreArr['host_score']) < 10){
                                $allowGet = 0;
                            }
                            break;
                        case '4'://失分小于等于120分（取反）
                            if ($scoreArr['host_score'] > 120){
                                $allowGet = 0;
                            }
                            break;
                    }

                }
                //满足达成条件
                if ($allowGet == 1){
                    //本次最大星数量
                    if ($maxStarNum < $barrierStar['star_num']){
                        $maxStarNum = $barrierStar['star_num'];
                    }
                    //可以拿到的奖励包(之前未拿到过此奖励包)
                    if ($getStarNum < $barrierStar['star_num']){
                        $rewardDetailIdList[] = $barrierStar['reward_detail_id'];
                    }
                    $isGetReward = 1;
                }
            }
        }

        //本次应该累计星级数量
        $currAddStarNum = $maxStarNum-$getStarNum;
        $currAddStarNum = $currAddStarNum > 0 ? $currAddStarNum : 0;

        return array('max_star_num' => $maxStarNum, 'curr_add_star_num' => $currAddStarNum, 'reward_detail_id_list' => $rewardDetailIdList, 'is_get_reward' => $isGetReward, 'is_win_power_zero' => $isWinPowerZero);
    }

    /**
     * 恢复体力
     * @param int $cardId 静态卡牌id
     * @return array|int
     * @throws Exception
     */
    public function recover($cardId) {
        $this->addLock();

        $staticCard = Static_Data::getCardInfo($cardId);
        if (empty($staticCard)){
            E(Constant_Status::CARD_NOT_EXISTS);
        }

        //获取期次ID
        $todayResetCount = $this->_getTodayResetCount();
        $playerBattleCardInfo = $this->redis->getPlayerBattleCardInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], $staticCard['card_member_id']);
        if(empty($playerBattleCardInfo['use_power'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $recoverInfo = $this->getRecoverInfo($todayResetCount);

        $ticket = $recoverInfo['has_ticket'];
        $costTicket = $recoverInfo['cost_ticket'];
        $remainCount = $recoverInfo['remain_count'];
        $useCount = $recoverInfo['use_count'];
        if($remainCount <= 0) {
            E(Constant_Status::BATTLE_BARRIER_RECOVER_MAX);
        }

        if($ticket < $costTicket){
            //血战体力恢复券不足，使用钻石抵扣
            M("User_Resource")->diamondDeduction(Constant_Param::RESOURCE_BATTLE_RECOVER_TICKET, $costTicket, $exchange);
        }else{
            tt_cost_to_exchange(array(array(Constant_Param::RESOURCE_BATTLE_RECOVER_TICKET, 0,  $costTicket)), $exchange);
        }

        $exchangeResult = M('User_Player')->exchange($exchange);

        $expireTime = $this->getExpireTime();
        //恢复次数+1
        $this->redis->setPlayerBattleDetailInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], array('recover_times' => $useCount + 1), $expireTime);
        $this->redis->setPlayerBattleCardInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], $staticCard['card_member_id'], array('use_power' => 0), $expireTime);

        $result = array(
            'exchange'     => $exchangeResult,
            'remain_count' => $remainCount - 1,
        );
        return $result;
    }

    /**
     * @desc 获取恢复体力信息
     * @param $todayResetCount
     * @return array|int
     */
    private function getRecoverInfo($todayResetCount) {
        $playerBattleDetail = $this->redis->getPlayerBattleDetailInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], array('recover_times'));
        $useCount = (int)$playerBattleDetail['recover_times'];

        $maxCount = $this->_getVipConfig(Model_User_VipPrivilege::VIP_TYPE_BATTLE_RECOVER_COUNT);
        $remainCount = $maxCount - $useCount;

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BATTLE, true);
        $costStr = $config['recover'];

        $costs = explode('|', $costStr);
        if(!isset($costs[$useCount])) {
            $costTicket = end($costs);
        } else {
            $costTicket = $costs[$useCount];
        }
        $playerResource = M("User_Resource")->getAllResource(array('battle_recover_ticket'));

        return array(
            'use_count' => $useCount,
            'max_count' => $maxCount,
            'remain_count' => $remainCount,
            'cost_ticket' => $costTicket,
            'has_ticket' => !empty($playerResource['battle_recover_ticket']) ? $playerResource['battle_recover_ticket'] : 0
        );
    }

    /**
     * @desc 重置
     * @return bool|int|array
     * @throws Exception
     */
    public function resetBattle(){
        $this->addLock();

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BATTLE, true);
        if (empty($config)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //是否还有重置次数
        $todayResetCount = $this->_getTodayResetCount();
        if ($todayResetCount['remain_count'] <= 0){
            E(Constant_Status::BATTLE_BARRIER_RESET_NO_NUM);
        }

        //只有战斗过才允许重置
        $playerBattleDetailInfo = $this->redis->getPlayerBattleDetailInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times']);
        $playerBattleDetailInfo['star_num'] = !empty($playerBattleDetailInfo['star_num']) ? $playerBattleDetailInfo['star_num'] : 0;
        if (empty($playerBattleDetailInfo['first_fight_time'])){
            E(Constant_Status::BATTLE_RESET_NOT_FIGHT);
        }

        //星数奖励
        if (!empty($playerBattleDetailInfo['star_num'])){
            $staticStarRewardList = Static_Data::getBattleStarRewardList();
            foreach ($staticStarRewardList as $starRewardRow){
                if (!empty($starRewardRow['id'])){
                    //获取奖励详情
                    $starRewardInfo = Static_Data::getBattleStarRewardInfo($starRewardRow['id']);
                    //无法领取
                    if ($playerBattleDetailInfo['star_num'] >= $starRewardInfo['star_num']){
                        //获取玩家领取情况
                        $playerStarRewardInfo = $this->redis->getPlayerStarRewardInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], $starRewardRow['id']);
                        if (empty($playerStarRewardInfo)){//未领取
                            E(Constant_Status::BATTLE_RESET_NOT_GAIN_STAR_REWARD);
                        }
                    }else{
                        break;
                    }
                }
            }
        }

        $exchange = array();
        $costTypeField = Constant_HashMap::$resourceDes[$config['reset_cost_type']];
        $playerResource = Redis('Resource')->getById($this->uid, array($costTypeField));
        $playerTicket = (int)$playerResource[$costTypeField];
        if($playerTicket < $config['reset_cost_num']){
            //血战体力恢复券不足，使用钻石抵扣
            M("User_Resource")->diamondDeduction($config['reset_cost_type'], $config['reset_cost_num'], $exchange);
        }else{
            tt_cost_to_exchange(array(array($config['reset_cost_type'], 0, $config['reset_cost_num'])), $exchange);
        }
        $exchangeResult = M('User_Player')->exchange($exchange);

        $date = date('Ymd');
        //设置重置次数
        Redis('PlayerExtra')->hIncrByPlayerDate($this->uid, $date, ['battle_reset_times' => 1]);
        //最后一次战斗输赢清除
        $this->redis->setPlayerBattleInfo($this->uid, ['last_day_is_fail' => 0], $this->playerExpireTime);

        //重置血战到底
        M('Common_Tracer')->activity(array(
            Constant_Param::ACTIVITY_BATTLE_RESET_TIMES => 1,
        ), $this->uid, tt_time());

        return ['exchange' => $exchangeResult];
    }

    /**
     * 获取本轮奖励
     * @param $todayResetCount array
     * @param $playerBattleDetailInfo
     * @param $isReceive
     * @return array
     */
    private function _getPeriodReward($todayResetCount, $playerBattleDetailInfo, $isReceive) {
        $starNum = (int)$playerBattleDetailInfo['star_num'];
        $awards = array();
        $exchange = array();
        $nowTime = tt_time();

        $expireTime = $this->getExpireTime();

        //关卡奖励
        if(!empty($playerBattleDetailInfo['last_barrier_no'])) {
            for($i = 1; $i <= (int)$playerBattleDetailInfo['last_barrier_no']; $i++) {
                $starInfo = $this->redis->getPlayerBattleBarrierStarInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], $i);
                if(!empty($starInfo['reward_detail_ids'])) {
                    $rewardDetailIdList = explode(",", $starInfo['reward_detail_ids']);
                    //每一关获得的总奖励
                    $barrierRewardTotal = array();
                    foreach ($rewardDetailIdList as $rewardDetailId) {
                        $rewardDetailInfo = Static_Data::getRewardDetailInfo($rewardDetailId);
                        //每一关获取的总奖励
                        $barrierRewardTotal[] = $rewardDetailInfo['awards'];
                        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
                        $awards[] = $rewardDetailInfo['awards'];
                    }
                }
            }
        }

        //星数奖励
        $starRewardList = Static_Data::getBattleStarRewardList();
        //星级奖励
        foreach ($starRewardList as $starRewardRow){
            //获取奖励详情
            $starRewardInfo = Static_Data::getBattleStarRewardInfo($starRewardRow['id']);
            if ($starNum < $starRewardInfo['star_num']) {
                break;
            }

            $rewardDetailInfo = Static_Data::getRewardDetailInfo($starRewardInfo['reward_detail_id']);
            tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
            $awards[] = $rewardDetailInfo['awards'];

            if($isReceive) {
                $starRewardData = array('create_time' => $nowTime);
                $this->redis->setPlayerStarRewardInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], $starRewardRow['id'], $starRewardData, $expireTime);
            }
        }

        return array($awards, $exchange);
    }

    /**
     * 重置并领奖
     * @return array|int
     */
    public function resetBattleAndReward(){
        $this->addLock();

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BATTLE, true);
        if (empty($config)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //是否还有重置次数
        $todayResetCount = $this->_getTodayResetCount();
        if ($todayResetCount['remain_count'] <= 0){
            E(Constant_Status::BATTLE_BARRIER_RESET_NO_NUM);
        }

        $playerBattleDetailInfo = $this->redis->getPlayerBattleDetailInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times']);
        $playerBattleDetailInfo['star_num'] = !empty($playerBattleDetailInfo['star_num']) ? $playerBattleDetailInfo['star_num'] : 0;
        list($awards, $exchange) = $this->_getPeriodReward($todayResetCount, $playerBattleDetailInfo, true);

        $costTypeField = Constant_HashMap::$resourceDes[$config['reset_cost_type']];
        $playerResource = Redis('Resource')->getById($this->uid, array($costTypeField));
        $playerTicket = (int)$playerResource[$costTypeField];
        //重置消耗
        if($playerTicket < $config['reset_cost_num']){
            M("User_Resource")->diamondDeduction($config['reset_cost_type'], $config['reset_cost_num'], $exchange);
        }else{
            tt_cost_to_exchange(array(array($config['reset_cost_type'], 0, $config['reset_cost_num'])), $exchange);
        }

        //本轮其他消耗
        /*$periodCost = $this->_getPeriodCost($todayResetCount);

        $playerResource = M("User_Resource")->getAllResource(array('battle_recover_ticket'));
        $ticket = !empty($playerResource['battle_recover_ticket']) ? $playerResource['battle_recover_ticket'] : 0;

        if($periodCost['cost_num']) {
            if($ticket < $periodCost['cost_num']){
                //血战体力恢复券不足，使用钻石抵扣
                M("User_Resource")->diamondDeduction(Constant_Param::RESOURCE_BATTLE_RECOVER_TICKET, $periodCost['cost_num'], $exchange);
            }else{
                tt_cost_to_exchange(array(array(Constant_Param::RESOURCE_BATTLE_RECOVER_TICKET, 0,  $periodCost['cost_num'])), $exchange);
            }
        }*/

        $exchangeResult = M('User_Player')->exchange($exchange);

        $date = date('Ymd');
        //设置重置次数
        Redis('PlayerExtra')->hIncrByPlayerDate($this->uid, $date, ['battle_reset_reward_times' => 1]);
        $viewRewards = tt_view_total_rewards($awards);

        $period = tt_monday_date_format();
        $weekExpireTime = $this->getWeekExpireTime();
        $this->redis->setPlayerBattlePassportInfo($this->uid, $period, ['star_num' => $playerBattleDetailInfo['star_num']], $weekExpireTime);

        //新的批次
        $expireTime = $this->getExpireTime();
        $newPeriodTimes = $todayResetCount['period_times'] + 1;
        //--1.复制玩家血战到底详情表
        $this->redis->setPlayerBattleDetailInfo($this->uid, $todayResetCount['period_day'], $newPeriodTimes, $playerBattleDetailInfo, $expireTime);

        for ($barrierNo = 1; $barrierNo <= self::MAX_BARRIER_NO; $barrierNo++){
            $playerBattleBarrierInfo = $this->redis->getPlayerBattleBarrierInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], $barrierNo);
            //--2.复制玩家血战到底关卡表
            if (!empty($playerBattleBarrierInfo)){
                $this->redis->setPlayerBattleBarrierInfo($this->uid, $todayResetCount['period_day'], $newPeriodTimes, $barrierNo, $playerBattleBarrierInfo, $expireTime);
            }
        }

        //关卡奖励
        if(!empty($playerBattleDetailInfo['last_barrier_no'])) {
            for($i = 1; $i <= (int)$playerBattleDetailInfo['last_barrier_no']; $i++) {
                $playerBattleBarrierStarInfo = $this->redis->getPlayerBattleBarrierStarInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], $i);
                //--3.复制玩家血战到底关卡获得星数表
                if (!empty($playerBattleBarrierStarInfo)){
                    $this->redis->setPlayerBattleBarrierStarInfo($this->uid, $todayResetCount['period_day'], $newPeriodTimes, $i, $playerBattleBarrierStarInfo, $expireTime);
                }
            }
        }

        //体力
        $battleCardList = $this->redis->getPlayerBattleCardList($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times']);
        if (!empty($battleCardList)){
            foreach ($battleCardList as $cardMemberId){
                $playerBattleCardInfo = $this->redis->getPlayerBattleCardInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], $cardMemberId);
                if (!empty($playerBattleCardInfo)){
                    //--4.复制玩家血战到底卡牌信息
                    $this->redis->setPlayerBattleCardInfo($this->uid, $todayResetCount['period_day'], $newPeriodTimes, $cardMemberId, $playerBattleCardInfo, $expireTime);
                    //--5.复制玩家挑战卡牌列表
                    $this->redis->addPlayerBattleCardList($this->uid, $todayResetCount['period_day'], $newPeriodTimes, $cardMemberId, $expireTime);
                }
            }
        }

        //星数奖励
        $staticStarRewardList = Static_Data::getBattleStarRewardList();
        foreach ($staticStarRewardList as $starRewardRow){
            if (!empty($starRewardRow['id'])){
                //获取玩家领取情况
                $playerStarRewardInfo = $this->redis->getPlayerStarRewardInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], $starRewardRow['id']);
                if (!empty($playerStarRewardInfo)){
                    //--5.复制血战到底星级奖励记录表
                    $this->redis->setPlayerStarRewardInfo($this->uid, $todayResetCount['period_day'], $newPeriodTimes, $starRewardRow['id'], $playerStarRewardInfo, $expireTime);
                }
            }
        }

        //重置血战到底
        M('Common_Tracer')->activity(array(
            Constant_Param::ACTIVITY_BATTLE_RESET_TIMES => 1,
        ), $this->uid, tt_time());

        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'battle');

        $result = array(
            'exchange' => $exchangeResult,
            'reward_list' => $viewRewards,
        );
        return $result;
    }

    /**
     * 获得玩家vip配置
     * @param int $type Model_User_VipPrivilege定义的前缀为VIP_TYPE_的静态变量
     * @param int $playerId 默认为当前用户
     * @return int
     */
    private function _getVipConfig($type, $playerId = 0) {
        if (empty($playerId)){
            $playerId = $this->uid;
        }

        $playerInfo = Redis('Player')->getPlayerById($playerId, array('vip'));
        return (int)M('User_VipPrivilege')->vvip($type, $playerInfo['vip']);
    }

    /**
     * @desc 获取每日过期数据的混存时间
     */
    public function getExpireTime(){
        $day = date('Ymd');
        return strtotime($day) + 86400 - 1 + 7200;
    }

    /**
     * @desc 获取每周过期数据的混存时间
     */
    public function getWeekExpireTime(){
        $period = tt_monday_date_format();
        return strtotime($period) + 8 * 86400 - 1;
    }


    /**
     * @desc 本轮消耗
     * @param $todayResetCount
     * @return array
     */
    private function _getPeriodCost($todayResetCount) {
        $playerBattleDetail = $this->redis->getPlayerBattleDetailInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], array('recover_times'));
        $useCount = (int)$playerBattleDetail['recover_times'];
        $costTicket = 0;

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BATTLE, true);
        $costStr = $config['recover'];
        $costs = explode('|', $costStr);

        if($useCount) {
            $endCost = end($costs);

            for($i = 0; $i < $useCount; $i++) {
                if(isset($costs[$i])) {
                    $costTicket += $costs[$i];
                } else {
                    $costTicket += $endCost;
                }
            }
        }

        return array(
            'cost_num' => $costTicket,
            'use_count' => $useCount,
        );
    }

    /**
     * 显示本轮所有奖励(星数+关卡)
     * @return array
     */
    public function viewPeriodReward() {
        //是否还有重置次数
        $todayResetCount = $this->_getTodayResetCount();
        $playerBattleDetailInfo = $this->redis->getPlayerBattleDetailInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], array('star_num', 'last_barrier_no'));

        list($awards) = $this->_getPeriodReward($todayResetCount, $playerBattleDetailInfo, false);

        $periodCost = $this->_getPeriodCost($todayResetCount);

        $viewRewards = tt_view_total_rewards($awards);

        return array(
            'reward_list' => $viewRewards,
            'period_cost' => $periodCost,
        );
    }

    /**
     * @desc 获取通行证列表
     * @return array
     * @throws Exception
     */
    public function getPassportList() {
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BATTLE, true);
        if (empty($config)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $period = tt_monday_date_format();
        //获取玩家血战到底通行证信息
        $playerBattlePassportInfo = $this->redis->getPlayerBattlePassportInfo($this->uid, $period);
        $playerBattlePassportInfo['star_num'] = !empty($playerBattlePassportInfo['star_num']) ? $playerBattlePassportInfo['star_num'] : 0;

        //购买通行证奖励预览
        $previewRewardList = array();
        if(!empty($config['advance_reward_detail_id'])) {
            $previewRewardInfo = Static_Data::getRewardDetailInfo($config['advance_reward_detail_id']);
            $previewRewardList = tt_get_view_rewards($previewRewardInfo['awards']);
        }

        //购买通行证奖励预览
        $previewFinalRewardList = array();
        if(!empty($config['final_reward_detail_id'])) {
            $finalRewardInfo = Static_Data::getRewardDetailInfo($config['final_reward_detail_id']);
            $previewFinalRewardList = tt_get_view_rewards($finalRewardInfo['awards']);
        }

        //是否购买进阶课程
        $isBuy = !empty($playerBattlePassportInfo['buy_advance_time']) ? 1 : 0;
        $isBuyFinal = !empty($playerBattlePassportInfo['buy_final_time']) ? 1 : 0;
        //获取血战到底通行证奖励列表
        $rewardList = Static_Data::getBattlePassportRewardList();

        $list = array();
        foreach ($rewardList as $id) {
            //获取玩家领取等级奖励列表
            $playerReceivedInfo = $this->redis->getPlayerBattlePassportRewardInfo($this->uid, $period, $id);
            $info = Static_Data::getBattlePassportRewardInfo($id);
            //0未完成,1可领取 2已领取
            $isAchieve = $playerBattlePassportInfo['star_num'] >= $info['star_num'] ? 1 : 0;
            $info['is_has']  = $isAchieve;
            $info['is_has_advance'] = $info['is_has_final'] = 0;

            //免费的
            if(!empty($playerReceivedInfo['free_reward_time'])) {
                $info['is_has'] = 2;
            }
            if(!empty($isBuy)) {
                $info['is_has_advance'] = $isAchieve ? 1 : 0;
                if(!empty($playerReceivedInfo['advance_reward_time'])) {
                    $info['is_has_advance'] = 2;
                }
            }

            if(!empty($isBuyFinal)) {
                $info['is_has_final'] = $isAchieve ? 1 : 0;
                if(!empty($playerReceivedInfo['final_reward_time'])) {
                    $info['is_has_final'] = 2;
                }
            }
            $rewardDetail = Static_Data::getRewardDetailInfo($info['reward_detail_id']);
            $info['reward_info'] = tt_get_view_rewards($rewardDetail['awards']);

            $info['final_reward_info'] = $info['advance_reward_info'] = array();
            if(!empty($info['advance_reward_detail_id'])) {
                $advanceRewardDetail = Static_Data::getRewardDetailInfo($info['advance_reward_detail_id']);
                $info['advance_reward_info'] = tt_get_view_rewards($advanceRewardDetail['awards']);
            }

            if(!empty($info['final_reward_detail_id'])) {
                $advanceRewardDetail = Static_Data::getRewardDetailInfo($info['final_reward_detail_id']);
                $info['final_reward_info'] = tt_get_view_rewards($advanceRewardDetail['awards']);
            }

            $list[] = $info;
        }

        return array(
            'list'                      => $list,
            'is_advance'                => $isBuy,
            'is_final'                  => $isBuyFinal,
            'star_num'                  => $playerBattlePassportInfo['star_num'],
            'advance_price'             => M("User_Payment")->getInitPrice($config['advance_price']),
            'final_price'               => M("User_Payment")->getInitPrice($config['final_price']),
            'preview_reward_list'       => $previewRewardList,
            'preview_final_reward_list' => $previewFinalRewardList,
            'end_time'                  => strtotime($period) + 7 * 86400 - 1,
        );
    }

    /**
     * @desc 领取通行证奖励
     * @return array[]
     * @throws Exception
     */
    public function receivePassportReward() {
        $this->addLock();

        $period = tt_monday_date_format();
        $weekExpireTime = $this->getWeekExpireTime();
        //获取玩家血战到底通行证信息
        $playerBattlePassportInfo = $this->redis->getPlayerBattlePassportInfo($this->uid, $period);
        $playerBattlePassportInfo['star_num'] = !empty($playerBattlePassportInfo['star_num']) ? $playerBattlePassportInfo['star_num'] : 0;

        //是否购买特训课程
        $isBuy = !empty($playerBattlePassportInfo['buy_advance_time']) ? 1 : 0;
        $isBuyFinal = !empty($playerBattlePassportInfo['buy_final_time']) ? 1 : 0;
        //获取血战到底通行证奖励列表
        $rewardList = Static_Data::getBattlePassportRewardList();

        $exchange = array();
        $nowTime = tt_time();
        foreach ($rewardList as $id) {
            $info = Static_Data::getBattlePassportRewardInfo($id);
            if($playerBattlePassportInfo['star_num'] < $info['star_num']) {
                continue;
            }
            $data = [];
            //获取玩家领取等级奖励列表
            $playerReceivedInfo = $this->redis->getPlayerBattlePassportRewardInfo($this->uid, $period, $id);
            if(empty($playerReceivedInfo['free_reward_time'])) {
                $rewardDetail = Static_Data::getRewardDetailInfo($info['reward_detail_id']);
                tt_reward_to_exchange($rewardDetail['awards'], $exchange);
                $data['free_reward_time'] = $nowTime;
            }

            if(!empty($isBuy) && empty($playerReceivedInfo['advance_reward_time'])) {
                $advanceRewardDetail = Static_Data::getRewardDetailInfo($info['advance_reward_detail_id']);
                tt_reward_to_exchange($advanceRewardDetail['awards'], $exchange);
                $data['advance_reward_time'] = $nowTime;
            }

            if(!empty($isBuyFinal) && empty($playerReceivedInfo['final_reward_time'])) {
                $advanceRewardDetail = Static_Data::getRewardDetailInfo($info['final_reward_detail_id']);
                tt_reward_to_exchange($advanceRewardDetail['awards'], $exchange);
                $data['final_reward_time'] = $nowTime;
            }

            //添加玩家领取记录
            if (!empty($data)){
                $this->redis->setPlayerBattlePassportRewardInfo($this->uid, $period, $id, $data, $weekExpireTime);
            }
        }

        $exchangeResult = array();
        if(!empty($exchange)) {
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'battle');

        return array(
            'exchange' => $exchangeResult
        );
    }

    /**
     * 购买进阶闯关通行证
     * @param $type 1 第一档 2第二档
     * @param $extra
     * @return mixed
     * @throws Exception
     */
    public function buyPassport($type, $extra){
        //添加防并发锁
        $this->addLock();

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BATTLE, true);
        if (empty($config)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $period = tt_monday_date_format();
        //获取玩家血战到底通行证信息
        $playerBattlePassportInfo = $this->redis->getPlayerBattlePassportInfo($this->uid, $period);
        $playerBattlePassportInfo['star_num'] = !empty($playerBattlePassportInfo['star_num']) ? $playerBattlePassportInfo['star_num'] : 0;

        if($type == 1) {
            $price = $config['advance_price'];
            //当期只能购买一次
            if(!empty($playerBattlePassportInfo['buy_advance_time'])){
                E(Constant_Status::ACTIVE_ONLY_BUY_ONE);
            }
        } else {
            $price = $config['final_price'];
            //当期只能购买一次
            if(!empty($playerBattlePassportInfo['buy_final_time'])){
                E(Constant_Status::ACTIVE_ONLY_BUY_ONE);
            }
        }
        if (empty($price)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $args = array_merge($extra, array(
            'type'       => Constant_Param::EXCHANGE_BATTLE_PASSPORT,
            'type_id'    => $type,
            'payment_id' => 0,
            'num'        => $price,
            'name'       => '购买血战到底通行证',
        ));

        $exchange = array();
        M("User_Payment")->setArgs($args);
        list($payOk, $result) = M('User_Player')->pay($exchange);
        return $result;
    }

    /**
     * @desc 购买血战到底通行证发货
     * @param $type
     * @param array $exchange
     * @return array
     */
    public function finishBuyPassport($type, $exchange = array()) {
        $nowTime = tt_time();
        //设置玩家活动关卡信息
        if($type == 1) {
            $upDate = array('buy_advance_time' => $nowTime);
        } else {
            $upDate = array('buy_final_time' => $nowTime);
        }

        $period = tt_monday_date_format();
        $weekExpireTime = $this->getWeekExpireTime();

        $this->redis->setPlayerBattlePassportInfo($this->uid, $period, $upDate, $weekExpireTime);
        $exchangeResult = [];
        //发放奖励
        if($exchange){
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        return [
            'exchange' => $exchangeResult,
        ];
    }

    /**
     * @desc 获取卡牌体力
     * @return array
     * @throws Exception
     */
    public function getCardPowerList(){
        $todayResetCount = $this->_getTodayResetCount();

        $res = [];

        $battleCardList = $this->redis->getPlayerBattleCardList($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times']);
        if (!empty($battleCardList)){
            foreach ($battleCardList as $cardMemberId){
                $playerBattleCardInfo = $this->redis->getPlayerBattleCardInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], $cardMemberId);
                $playerBattleCardInfo['use_power'] = !empty($playerBattleCardInfo['use_power']) ? $playerBattleCardInfo['use_power'] : 0;

                $power = floatval(bcdiv((self::MAX_POWER - $playerBattleCardInfo['use_power']),100, 1));
                $res[] = ['card_member_id' => $cardMemberId, 'power' => $power];
            }
        }

        return $res;
    }

    /**
     * @desc 获取卡牌恢复体力信息
     * @return array|int
     */
    public function getCardRecoverInfo(){
        $todayResetCount = $this->_getTodayResetCount();
        $recoverInfo = $this->getRecoverInfo($todayResetCount);

        return $recoverInfo;
    }

    /**
     * @desc 更新红点
     * @throws Exception
     */
    public function queueUpdateFlag(){
        $data = array('day' => 0, 'star' => 0, 'passport' => 0);

        if (M('User_Function')->isOpen(Model_User_Function::SWITCH_BATTLE)) {
            //玩家最后一次查看时间
            $playerFlagTimeInfo = Redis('Flag')->getPlayerFlagTime($this->uid, ['battle_view_time']);
            if (empty($playerFlagTimeInfo['battle_view_time']) || $playerFlagTimeInfo['battle_view_time'] < strtotime(date('Ymd'))){
                $data['day'] = 1;
            }

            $todayResetCount = $this->_getTodayResetCount();

            $playerBattleDetailInfo = $this->redis->getPlayerBattleDetailInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times']);
            $playerBattleDetailInfo['star_num'] = !empty($playerBattleDetailInfo['star_num']) ? (int)$playerBattleDetailInfo['star_num'] : 0;

            if (!empty($playerBattleDetailInfo['star_num'])){
                //星数奖励
                $staticStarRewardList = Static_Data::getBattleStarRewardList();
                foreach ($staticStarRewardList as $starRewardRow){
                    if (!empty($starRewardRow['id'])){
                        //获取奖励详情
                        $starRewardInfo = Static_Data::getBattleStarRewardInfo($starRewardRow['id']);
                        //无法领取
                        if ($playerBattleDetailInfo['star_num'] >= $starRewardInfo['star_num']){
                            //获取玩家领取情况
                            $playerStarRewardInfo = $this->redis->getPlayerStarRewardInfo($this->uid, $todayResetCount['period_day'], $todayResetCount['period_times'], $starRewardRow['id']);
                            if (empty($playerStarRewardInfo)){//未领取
                                $data['star'] = 1;
                                break;
                            }
                        }else{
                            break;
                        }
                    }
                }
            }

            //通行证奖励
            $period = tt_monday_date_format();
            //获取玩家血战到底通行证信息
            $playerBattlePassportInfo = $this->redis->getPlayerBattlePassportInfo($this->uid, $period);
            $playerBattlePassportInfo['star_num'] = !empty($playerBattlePassportInfo['star_num']) ? $playerBattlePassportInfo['star_num'] : 0;

            //是否购买进阶课程
            $isBuy = !empty($playerBattlePassportInfo['buy_advance_time']) ? 1 : 0;
            $isBuyFinal = !empty($playerBattlePassportInfo['buy_final_time']) ? 1 : 0;
            //获取血战到底通行证奖励列表
            $rewardList = Static_Data::getBattlePassportRewardList();

            foreach ($rewardList as $id) {
                $info = Static_Data::getBattlePassportRewardInfo($id);
                if ($playerBattlePassportInfo['star_num'] >= $info['star_num']){
                    //获取玩家领取等级奖励列表
                    $playerReceivedInfo = $this->redis->getPlayerBattlePassportRewardInfo($this->uid, $period, $id);
                    if(empty($playerReceivedInfo['free_reward_time'])) {
                        $data['passport'] = 1;
                        break;
                    }
                    if($isBuy && empty($playerReceivedInfo['advance_reward_time'])) {
                        $data['passport'] = 1;
                        break;
                    }
                    if($isBuyFinal && empty($playerReceivedInfo['final_reward_time'])) {
                        $data['passport'] = 1;
                        break;
                    }
                }else{
                    break;
                }
            }
        }

        M('User_Flag')->setPlayerFlag(['battle' => $data]);

        Redis()->commitMulti();

        return array('battle' => $data);
    }
}