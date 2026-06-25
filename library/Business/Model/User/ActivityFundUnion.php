<?php
class Model_User_ActivityFundUnion extends Model_User_Activity {
    //类型 1:球队等级,2:球队声望,3:招募等级,4:冠军赛,5:巅峰之路,6:赛季荣耀
    const TYPE_TEAM_LEVEL = 1;//类型:球队等级
    const TYPE_LINEUP_ABILITY = 2;//类型:赛季阵容最高战力
    const STAND_BUILD_ALL_LEVEL = 3;//类型:看台总等级之和
    const TYPE_TOWER = 4;//类型:巅峰之路
    const TYPE_BOSS_PERSONAL = 5;//类型:个人BOSS首次通关
    const TYPE_STORE_LEVEL = 6;//类型-底蕴等级
    const TYPE_STAGE_TRAIN = 7;//类型-拉练关卡
    const TYPE_SEASON_STAGE = 8;//类型:赛季荣耀
    const TYPE_COACH_FURTHER_TICKET = 9;//类型:进修币
    const TYPE_TRAINING_TICKET = 10;//类型:专精币
    const TYPE_SHIRT_STAR = 11;//类型:球衣星芒
    const TYPE_BATTLE_RECOVER_TICKET = 12;//类型:血战体力
    const TYPE_ACE_TICKET = 13;//类型:王牌券
    const TYPE_PLATINUM_TICKET = 14;//类型:铂金券
    const TYPE_FAMOUS_TICKET = 15;//类型:巨星币
    const TYPE_SUPER_FAMOUS_TICKET = 16;//类型:名宿券
    const TYPE_COACH_ACE_TICKET = 17;//类型:教练王牌
    const TYPE_COACH_PLATINUM_TICKET = 18;//类型:教练铂金
    const TYPE_COACH_FAMOUS_TICKET = 19;//类型:教练巨星
    const TYPE_COACH_SUPER_FAMOUS_TICKET = 20;//类型:教练名宿


    /** @var Model_Redis_ActivityFundUnion $redis */
    private $redis;
    /**
     * @var false|string
     */
    private $period;

    public function __construct(){
        parent::__construct();
        $this->redis = Redis('ActivityFundUnion');
    }

    /**
     * @desc 获取任务等级奖励列表
     * @param $activityId
     * @param $type
     * @return array
     * @throws Exception
     */
    public function getFundUnionList($activityId, $type) {
        //获取活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        //检测活动信息
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_FUND_UNION, 'reward_end_time');

        //根据活动信息获取当前基金id
        list($currentFundUnionId, $isBuy) = $this->_getCurrentFundUnionId($activityInfo, $type, $this->uid);
        if (empty($currentFundUnionId)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $staticFundUnionInfo = Static_Data::getActivityFundUnionInfo($currentFundUnionId);

        // 新老玩家 stage_id 过滤：player.create_time >= SOLID_PARAMETER_FUND_OPEN_TIME 时为新玩家，需做 stage_id 判断
        // 获取月卡开放时间参数（用于新老玩家判断）
        $fundOpenTimeParam = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FUND_OPEN_TIME, true);
        $fundUnionRegTime = (int)($fundOpenTimeParam['fund_union_reg_time'] ?? 0);
        $fundOpenTime = $fundUnionRegTime;

        if ($fundOpenTime > 0) {
            $playerBaseInfo = Redis('Player')->getPlayerById($this->uid, ['create_time']);
            $playerCreateTime = (int)($playerBaseInfo['create_time'] ?? 0);
            if ($playerCreateTime >= $fundOpenTime) {
                $fundUnionStageId = (int)($staticFundUnionInfo['stage_id'] ?? 0);
                // stage_id=0 不做处理；否则玩家关卡进度 < 基金 stage_id 则报错（不显示）
                if ($fundUnionStageId > 0) {
                    $playerStageInfo = Redis('Stage')->getPlayerStageInfo($this->uid, ['last_stage_id']);
                    $playerLastStageId = (int)($playerStageInfo['last_stage_id'] ?? 0);
                    if ($playerLastStageId < $fundUnionStageId) {
                        E(Constant_Status::PARAM_ERROR);
                    }
                }
            }
        }

        //获取玩家已有数量
        $playerHasNum = $this->_getPlayerHasNum($this->uid, $staticFundUnionInfo['type']);

        $list = array();
        $staticFundUnionDetailList = Static_Data::getActivityFundUnionDetailList($currentFundUnionId);
        if (!empty($staticFundUnionDetailList)){
            foreach ($staticFundUnionDetailList as $staticFundUnionDetailRow){
                //获取通行证详细信息
                $staticFundUnionDetailInfo = Static_Data::getActivityFundUnionDetailInfo($staticFundUnionDetailRow['id']);
                //获取玩家活动基金玩家领奖信息
                $playerActivityFundUnionRewardInfo = $this->redis->getPlayerActivityFundUnionRewardInfo($this->uid, $activityId, $activityInfo['batch_no'], $currentFundUnionId, $staticFundUnionDetailRow['id']);

                $info['id'] = $staticFundUnionDetailInfo['id'];
                $info['cond_num'] =  $staticFundUnionDetailInfo['cond_num'];
                $info['advance_gain_status'] = self::REWARD_STATUS_NOT_LIMIT;
                //reward_status 0:不可领取 1:可领取 2:已领取
                $info['gain_status'] = self::REWARD_STATUS_NOT_LIMIT;
                if ($playerHasNum >= $staticFundUnionDetailInfo['cond_num']){
                    $info['gain_status'] = self::REWARD_STATUS_ALLOW_GAIN;
                    if (!empty($playerActivityFundUnionRewardInfo['gain_reward_time'])){
                        $info['gain_status'] = self::REWARD_STATUS_HAS_GAIN;
                    }
                    //已购买
                    if(!empty($isBuy)) {
                        $info['advance_gain_status'] = self::REWARD_STATUS_ALLOW_GAIN;
                        if (!empty($playerActivityFundUnionRewardInfo['advance_gain_reward_time'])){
                            $info['advance_gain_status'] = self::REWARD_STATUS_HAS_GAIN;
                        }
                    }
                }

                $rewardDetail = Static_Data::getRewardDetailInfo($staticFundUnionDetailInfo['reward_detail_id']);
                $info['reward_info'] = tt_get_view_rewards($rewardDetail['awards']);
                $advanceRewardDetail = Static_Data::getRewardDetailInfo($staticFundUnionDetailInfo['advance_reward_detail_id']);
                $info['advance_reward_info'] = tt_get_view_rewards($advanceRewardDetail['awards']);
                $info['intro'] = !empty($staticFundUnionDetailInfo['intro']) ? $staticFundUnionDetailInfo['intro'] : '';
                //$info['stage_info'] = Static_Data::getStageInfo($info['stage_id']);
                $list[] = $info;
            }
        }

        //购买就获得的奖励信息
        $buyRewardInfo = [];
        if (!empty($staticFundUnionInfo['reward_detail_id'])){
            $rewardDetail = Static_Data::getRewardDetailInfo($staticFundUnionInfo['reward_detail_id']);
            $buyRewardInfo = tt_get_view_rewards($rewardDetail['awards']);
        }

        return array(
            'list'          => $list,
            'advance_info'  => ['has_buy' => $isBuy, 'buy_num' => M("User_Payment")->getInitPrice($staticFundUnionInfo['buy_num']), 'buy_reward_info' => $buyRewardInfo],
            'fund_union_id' => $currentFundUnionId,
            'player_data'   => ['has_num' => $playerHasNum]
        );
    }

    /**
     * @desc 获取通行证类型列表
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function getFundUnionTypeList($activityId) {
        //获取活动信息
        $activityInfo = $this->getActivityInfo($activityId);
        //检测活动信息
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_FUND_UNION, 'reward_end_time');

        $passportTypeList = Static_Data::getActivityFundUnionTypeByActivityId($activityId);

        // 新老玩家 stage_id 过滤：获取 fund_union_reg_time 及玩家信息
        $fundOpenTimeParam = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FUND_OPEN_TIME, true);
        $fundOpenTime = (int)($fundOpenTimeParam['fund_union_reg_time'] ?? 0);
        $playerCreateTime = 0;
        $playerLastStageId = 0;
        if ($fundOpenTime > 0) {
            $playerBaseInfo = Redis('Player')->getPlayerById($this->uid, ['create_time']);
            $playerCreateTime = (int)($playerBaseInfo['create_time'] ?? 0);
            if ($playerCreateTime >= $fundOpenTime) {
                $playerStageInfo = Redis('Stage')->getPlayerStageInfo($this->uid, ['last_stage_id']);
                $playerLastStageId = (int)($playerStageInfo['last_stage_id'] ?? 0);
            }
        }

        $list = [];
        if (!empty($passportTypeList)){
            foreach ($passportTypeList as $passportTypeRow){
                //根据活动信息获取当前计划id
                list($currentFundUnionId, $isBuy) = $this->_getCurrentFundUnionId($activityInfo, $passportTypeRow['type'], $this->uid);
                if (!empty($currentFundUnionId)){
                    $staticFundUnionInfo = Static_Data::getActivityFundUnionInfo($currentFundUnionId);
                    if (!empty($staticFundUnionInfo)){
                        // 新玩家 stage_id 过滤：stage_id=0 不限制；玩家关卡进度 < stage_id 则不显示
                        if ($fundOpenTime > 0 && $playerCreateTime >= $fundOpenTime) {
                            $fundUnionStageId = (int)($staticFundUnionInfo['stage_id'] ?? 0);
                            if ($fundUnionStageId > 0 && $playerLastStageId < $fundUnionStageId) {
                                continue;
                            }
                        }
                        $list[] = [
                            'title'       => !empty($staticFundUnionInfo['title']) ? $staticFundUnionInfo['title'] : '',
                            'icon'        => !empty($staticFundUnionInfo['icon']) ? $staticFundUnionInfo['icon'] : '',
                            'type'        => $staticFundUnionInfo['type'],
                            'category_id' => $staticFundUnionInfo['category_id'],
                            'has_red'     => $this->hasRed($staticFundUnionInfo, $activityInfo, $isBuy),
                        ];
                    }
                }
            }
        }

        return array(
            'list'         => $list,
        );
    }

    /**
     * @desc 是否有红点
     * @param $staticFundUnionInfo
     * @param $activityInfo
     * @param $isBuy
     * @return int
     * @throws Exception
     */
    public function hasRed($staticFundUnionInfo, $activityInfo, $isBuy){
        $hasRed = 0;
        $currentFundUnionId = $staticFundUnionInfo['id'];

        //获取通行证详细列表
        $staticFundUnionDetailList = Static_Data::getActivityFundUnionDetailList($currentFundUnionId);
        if (empty($staticFundUnionDetailList[count($staticFundUnionDetailList) - 1])){
            return $hasRed;
        }
        //最后一条信息
        $staticLastFundUnionDetailRow = $staticFundUnionDetailList[count($staticFundUnionDetailList) - 1];
        //获取玩家活动基金玩家领奖信息
        $playerActivityFundUnionRewardInfo = $this->redis->getPlayerActivityFundUnionRewardInfo($this->uid, $activityInfo['id'], $activityInfo['batch_no'], $currentFundUnionId, $staticLastFundUnionDetailRow['id']);

        //未购买，且最后一项已领取，则无红点
        if (empty($isBuy)){
            if (!empty($playerActivityFundUnionRewardInfo['gain_reward_time'])){
                return $hasRed;
            }
        }else{//已购买，且最后一项已领取，则无红点
            if (!empty($playerActivityFundUnionRewardInfo['advance_gain_reward_time'])){
                return $hasRed;
            }
        }

        $staticFundUnionInfo = Static_Data::getActivityFundUnionInfo($currentFundUnionId);
        //获取玩家已有数量
        $playerHasNum = $this->_getPlayerHasNum($this->uid, $staticFundUnionInfo['type']);

        if (!empty($staticFundUnionDetailList)){
            foreach ($staticFundUnionDetailList as $staticFundUnionDetailRow){
                //获取通行证详细信息
                $staticFundUnionDetailInfo = Static_Data::getActivityFundUnionDetailInfo($staticFundUnionDetailRow['id']);

                if ($playerHasNum < $staticFundUnionDetailInfo['cond_num']){
                    break;
                }

                //获取玩家活动基金玩家领奖信息
                $playerActivityFundUnionRewardInfo = $this->redis->getPlayerActivityFundUnionRewardInfo($this->uid, $activityInfo['id'], $activityInfo['batch_no'], $currentFundUnionId, $staticFundUnionDetailRow['id']);

                if (empty($playerActivityFundUnionRewardInfo['gain_reward_time'])){
                    return 1;
                }
                //已购买
                if(!empty($isBuy) && empty($playerActivityFundUnionRewardInfo['advance_gain_reward_time'])) {
                    return 1;
                }
            }
        }

        return $hasRed;
    }

    /**
     * @desc 领取任务奖励
     * @param $fundUnionId
     * @return array[]
     * @throws Exception
     */
    public function receiveFundUnionReward($fundUnionId) {
        $this->addLock();

        $staticFundUnionInfo = Static_Data::getActivityFundUnionInfo($fundUnionId);
        if (empty($staticFundUnionInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取活动信息
        $activityInfo = $this->getActivityInfo($staticFundUnionInfo['activity_id']);
        //检测活动信息
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_FUND_UNION, 'reward_end_time');

        M('User_Activity')->checkValidActivity($activityInfo['id'], $activityInfo["type"]);

        //根据活动信息获取当前计划id
        list($currentFundUnionId, $isBuy) = $this->_getCurrentFundUnionId($activityInfo, $staticFundUnionInfo['type'], $this->uid);
        if (empty($currentFundUnionId)){
            E(Constant_Status::CONFIG_ERROR);
        }

        if ($fundUnionId != $currentFundUnionId){
            E(Constant_Status::PARAM_ERROR);
        }

        //获取玩家已有数量
        $playerHasNum = $this->_getPlayerHasNum($this->uid, $staticFundUnionInfo['type']);

        $exchange = array();
        $nowTime = tt_time();
        $staticFundUnionDetailList = Static_Data::getActivityFundUnionDetailList($currentFundUnionId);
        if (!empty($staticFundUnionDetailList)){
            foreach ($staticFundUnionDetailList as $staticFundUnionDetailRow){
                //获取通行证详细信息
                $staticFundUnionDetailInfo = Static_Data::getActivityFundUnionDetailInfo($staticFundUnionDetailRow['id']);
                if ($playerHasNum < $staticFundUnionDetailInfo['cond_num']){
                    continue;
                }
                //获取玩家活动基金玩家领奖信息
                $playerActivityFundUnionRewardInfo = $this->redis->getPlayerActivityFundUnionRewardInfo($this->uid, $staticFundUnionInfo['activity_id'], $activityInfo['batch_no'], $currentFundUnionId, $staticFundUnionDetailRow['id']);

                $updateData = array();
                //普通奖励
                if (empty($playerActivityFundUnionRewardInfo['gain_reward_time'])){
                    $rewardDetail = Static_Data::getRewardDetailInfo($staticFundUnionDetailInfo['reward_detail_id']);
                    tt_reward_to_exchange($rewardDetail['awards'], $exchange);
                    $updateData['gain_reward_time'] = $nowTime;
                }
                //高阶奖励
                if(!empty($isBuy) && empty($playerActivityFundUnionRewardInfo['advance_gain_reward_time'])) {
                    $advanceRewardDetail = Static_Data::getRewardDetailInfo($staticFundUnionDetailInfo['advance_reward_detail_id']);
                    tt_reward_to_exchange($advanceRewardDetail['awards'], $exchange);
                    $updateData['advance_gain_reward_time'] = $nowTime;
                }

                if (!empty($updateData)){
                    //设置玩家活动基金玩家领奖信息
                    $this->redis->setPlayerActivityFundUnionRewardInfo($this->uid, $staticFundUnionInfo['activity_id'], $activityInfo['batch_no'], $currentFundUnionId, $staticFundUnionDetailRow['id'], $updateData, $this->playerExpireTime);
                }
            }
        }

        //触发红点
        $this->triggerActivityFundUnion($staticFundUnionInfo['type']);

        $exchangeResult = array();
        if(!empty($exchange)) {
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        return array(
            'exchange' => $exchangeResult
        );
    }

    /**
     * @desc 购买通行证
     * @param $fundUnionId
     * @param $extra
     * @return mixed
     * @throws Exception
     */
    public function buyFundUnion($fundUnionId, $extra){
        //添加防并发锁
        $this->addLock();
        //获取通行证信息
        $staticFundUnionInfo = Static_Data::getActivityFundUnionInfo($fundUnionId);
        if (empty($staticFundUnionInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        ///获取活动信息
        $activityInfo = $this->getActivityInfo($staticFundUnionInfo['activity_id']);
        //检测活动信息
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_FUND_UNION, 'reward_end_time');
        //根据活动信息获取当前计划id
        list($currentFundUnionId, $isBuy) = $this->_getCurrentFundUnionId($activityInfo, $staticFundUnionInfo['type'], $this->uid);
        if (empty($currentFundUnionId)){
            E(Constant_Status::CONFIG_ERROR);
        }
        //只能买当前计划
        if ($fundUnionId != $currentFundUnionId){
            E(Constant_Status::PARAM_ERROR);
        }
        //当期只能购买一次
        if(!empty($isBuy)){
            E(Constant_Status::ACTIVE_ONLY_BUY_ONE);
        }

        $args = array_merge($extra, array(
            'type'       => Constant_Param::NON_TYPE_FUND_UNION,
            'type_id'    => $fundUnionId,
            'num'        => $staticFundUnionInfo['buy_num'],
            'name'       => $activityInfo['title'],
        ));

        $exchange = array();
        M("User_Payment")->setArgs($args);
        list($payOk, $result) = M('User_Player')->pay($exchange);
        return $result;
    }

    /**
     * @desc 购买发货
     * @param $fundUnionId
     * @param $exchange
     * @return array[]
     * @throws Exception
     */
    public function finishBuyFundUnion($fundUnionId, $exchange = array()) {
        //获取通行证信息
        $staticFundUnionInfo = Static_Data::getActivityFundUnionInfo($fundUnionId);
        if (!empty($staticFundUnionInfo)){
            $activityInfo = $this->getActivityInfo($staticFundUnionInfo['activity_id']);
            $playerActivityFundUnionInfo = $this->redis->getPlayerActivityFundUnionInfo($this->uid, $staticFundUnionInfo['activity_id'], $activityInfo['batch_no'], $fundUnionId);

            $exchangeResult = [];
            if (empty($playerActivityFundUnionInfo['buy_time'])){
                //设置购买时间
                $this->redis->setPlayerActivityFundUnionInfo($this->uid, $staticFundUnionInfo['activity_id'], $activityInfo['batch_no'], $fundUnionId, ['buy_time' => tt_time()], $this->playerExpireTime);
                //购买的奖励
                if (!empty($staticFundUnionInfo['reward_detail_id'])){
                    $rewardDetail = Static_Data::getRewardDetailInfo($staticFundUnionInfo['reward_detail_id']);
                    tt_reward_to_exchange($rewardDetail['awards'], $exchange);
                }

                //触发红点
                if (!empty($staticFundUnionInfo['type'])){
                    $this->triggerActivityFundUnion($staticFundUnionInfo['type']);
                }
            }
        }

        //发放奖励
        if(!empty($exchange)){
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        return [
            'exchange' => $exchangeResult,
        ];
    }

    /**
     * @desc 获取红点
     * @param $activityInfo
     * @return int
     * @throws Exception
     */
    public function getActivityFundUnionRed($activityInfo) {
        $flag = 0;
        $passportTypeList = Static_Data::getActivityFundUnionTypeByActivityId($activityInfo['id']);
        if (!empty($passportTypeList)){
            foreach ($passportTypeList as $passportTypeRow){
                //根据活动信息获取当前计划id
                list($currentFundUnionId, $isBuy) = $this->_getCurrentFundUnionId($activityInfo, $passportTypeRow['type'], $this->uid);
                if (empty($currentFundUnionId)){
                    continue;
                }

                //获取通行证详细列表
                $staticFundUnionDetailList = Static_Data::getActivityFundUnionDetailList($currentFundUnionId);
                if (empty($staticFundUnionDetailList[count($staticFundUnionDetailList) - 1])){
                    continue;
                }
                //最后一条信息
                $staticLastFundUnionDetailRow = $staticFundUnionDetailList[count($staticFundUnionDetailList) - 1];
                //获取玩家活动基金玩家领奖信息
                $playerActivityFundUnionRewardInfo = $this->redis->getPlayerActivityFundUnionRewardInfo($this->uid, $activityInfo['id'], $activityInfo['batch_no'], $currentFundUnionId, $staticLastFundUnionDetailRow['id']);

                //未购买，且最后一项已领取，则无红点
                if (empty($isBuy)){
                    if (!empty($playerActivityFundUnionRewardInfo['gain_reward_time'])){
                        continue;
                    }
                }else{//已购买，且最后一项已领取，则无红点
                    if (!empty($playerActivityFundUnionRewardInfo['advance_gain_reward_time'])){
                        continue;
                    }
                }

                $staticFundUnionInfo = Static_Data::getActivityFundUnionInfo($currentFundUnionId);
                //获取玩家已有数量
                $playerHasNum = $this->_getPlayerHasNum($this->uid, $staticFundUnionInfo['type']);

                if (!empty($staticFundUnionDetailList)){
                    foreach ($staticFundUnionDetailList as $staticFundUnionDetailRow){
                        //获取通行证详细信息
                        $staticFundUnionDetailInfo = Static_Data::getActivityFundUnionDetailInfo($staticFundUnionDetailRow['id']);

                        if ($playerHasNum < $staticFundUnionDetailInfo['cond_num']){
                            break;
                        }

                        //获取玩家活动基金玩家领奖信息
                        $playerActivityFundUnionRewardInfo = $this->redis->getPlayerActivityFundUnionRewardInfo($this->uid, $activityInfo['id'], $activityInfo['batch_no'], $currentFundUnionId, $staticFundUnionDetailRow['id']);

                        if (empty($playerActivityFundUnionRewardInfo['gain_reward_time'])){
                            return 1;
                        }
                        //已购买
                        if(!empty($isBuy) && empty($playerActivityFundUnionRewardInfo['advance_gain_reward_time'])) {
                            return 1;
                        }
                    }
                }
            }
        }

        return $flag;
    }

    /**
     * @desc 触发红点
     * @param $type
     * @return void
     * @throws Exception
     */
    public function triggerActivityFundUnion($type) {
        $staticInfo = Static_Data::getActivityFundUnionActivityIdByType($type);
        if (!empty($staticInfo['activity_id'])){
            $staticActivityInfo = $this->getActivityInfo($staticInfo['activity_id']);
            if (!empty($staticActivityInfo)){
                //触发红点
                M('User_Activity')->triggerFlag($staticActivityInfo['type'], $staticActivityInfo['id'], $staticActivityInfo['pid'], $staticActivityInfo['group']);
            }
        }
    }

    /**
     * @desc 根据活动信息获取当前基金id
     * @param $activityInfo
     * @param $type
     * @param $playerId
     * @return array
     * @throws Exception
     */
    private function _getCurrentFundUnionId($activityInfo, $type, $playerId){
        $staticFundUnionList = Static_Data::getActivityFundUnionList($activityInfo['id'], $type);

        $fundUnionId = 0;
        $isBuy = 0;
        if (!empty($staticFundUnionList)){
            foreach ($staticFundUnionList as $staticFundUnionRow){
                //获取玩家基金信息
                $playerActivityFundUnionInfo = $this->redis->getPlayerActivityFundUnionInfo($playerId, $activityInfo['id'], $activityInfo['batch_no'], $staticFundUnionRow['id']);
                //获取通行证详细列表
                $staticFundUnionDetailList = Static_Data::getActivityFundUnionDetailList($staticFundUnionRow['id']);
                //最后一条信息
                $staticFundUnionDetailRow = $staticFundUnionDetailList[count($staticFundUnionDetailList) - 1];
                //获取玩家活动基金玩家领奖信息
                $playerActivityFundUnionRewardInfo = $this->redis->getPlayerActivityFundUnionRewardInfo($playerId, $activityInfo['id'], $activityInfo['batch_no'], $staticFundUnionRow['id'], $staticFundUnionDetailRow['id']);

                $fundUnionId = $staticFundUnionRow['id'];
                $isBuy = !empty($playerActivityFundUnionInfo['buy_time']) ? 1 : 0;
                //当前最后一个奖励未领取
                if (empty($playerActivityFundUnionRewardInfo['advance_gain_reward_time'])){
                    break;
                }
            }
        }
        return [$fundUnionId, $isBuy];
    }

    /**
     * @desc 获取玩家已有数量
     * @param $playerId
     * @param $type int 类型 1:球队等级,2:球队声望,3:招募等级,4:冠军赛,5:巅峰之路,6:赛季荣耀
     * @return int
     */
    private function _getPlayerHasNum($playerId, $type){
        $hasNum = 0;
        //类型 1:球队等级,2:球队声望,3:招募等级,4:冠军赛,5:巅峰之路,6:赛季荣耀
        switch ($type){
            case self::TYPE_TEAM_LEVEL://球队等级
                $playerInfo = Redis('Player')->getPlayerById($playerId, ['level']);
                $hasNum = !empty($playerInfo['level']) ? $playerInfo['level'] : 1;
                break;
            case self::TYPE_LINEUP_ABILITY://赛季阵容最高战力
                $hasNum = 0;
                $lineupTypeInfo = Redis('Lineup')->getPlayerLineupTypeInfo($playerId, Model_User_Lineup::LINEUP_TYPE_SEASON, Model_User_Lineup::LINEUP_SUBTYPE_COMMON, ['lineup_id']);
                if (!empty($lineupTypeInfo['lineup_id'])) {
                    $playerLineupInfo = Redis('Lineup')->getLineupInfo($lineupTypeInfo['lineup_id'], ['max_ability']);
                    if (!empty($playerLineupInfo['max_ability'])){
                        $hasNum = $playerLineupInfo['max_ability'];
                    }
                }
                break;
            case self::STAND_BUILD_ALL_LEVEL://看台总等级之和
                $hasNum = M('User_Stadium')->getStandBuildAllLevel();
                break;
            case self::TYPE_TOWER://巅峰之路
                $hasNum = 0;
                $towerList = Static_Data::getTowerList();
                if (!empty($towerList)){
                    //列表（只显示最近9层）
                    foreach ($towerList as $floor => $ids) {
                        foreach ($ids as $towerId) {
                            $towerFightInfo = Redis('Tower')->getPlayerTowerFight($playerId, $towerId);
                            if (!empty($towerFightInfo) && $towerId > $hasNum){
                                $hasNum = $towerId;
                            }
                        }
                    }
                }
                break;
            case self::TYPE_BOSS_PERSONAL://个人BOSS首次通关
                $hasNum = 0;
                $personalType = Constant_Param::COMMON_CARD_TYPE;
                $bossList = Static_Data::getBossPersonalList($personalType);

                foreach ($bossList as $bossNum => $personalId){
                    $staticBossPersonal = Static_Data::getBossPersonalInfoById($personalId, $personalType);
                    $playerAchievementSubTypeInfo = Redis('Achievement')->getPlayerAchievementSubTypeInfo($playerId, Model_User_Achievement::SUBTYPE_BOSS_PERSONAL_NUM, $staticBossPersonal['limit_level'], 0);
                    if (!empty($playerAchievementSubTypeInfo) && $staticBossPersonal['limit_level'] > $hasNum){
                        $hasNum = $staticBossPersonal['limit_level'];
                    }
                }
                break;
            case self::TYPE_STORE_LEVEL://底蕴等级
                $playerStore = Redis('CardStore')->getPlayerStore($this->uid);
                $hasNum = !empty($playerStore['level']) ? $playerStore['level'] : 1;
                break;
            case self::TYPE_STAGE_TRAIN://拉练关卡
                //获取玩家征程训练信息
                $playerStageTrainInfo = Redis('Stage')->getPlayerStageTrainInfo($this->uid);
                $hasNum = !empty($playerStageTrainInfo['last_stage_train_id']) ? $playerStageTrainInfo['last_stage_train_id'] : 0;
                break;
            case self::TYPE_SEASON_STAGE://赛季荣耀
                $playerSeasonStage = Redis('SeasonStage')->getPlayerSeasonStage($this->uid);
                //最大可打章节
                $hasNum = !empty($playerSeasonStage['max_num']) ? $playerSeasonStage['max_num'] - 1 : 0;
                break;
            case self::TYPE_COACH_FURTHER_TICKET://进修币
            case self::TYPE_TRAINING_TICKET://专精币
            case self::TYPE_SHIRT_STAR://球衣星芒
            case self::TYPE_BATTLE_RECOVER_TICKET://血战体力
            case self::TYPE_ACE_TICKET://王牌券
            case self::TYPE_PLATINUM_TICKET://铂金券
            case self::TYPE_FAMOUS_TICKET://巨星币
            case self::TYPE_SUPER_FAMOUS_TICKET://名宿券
            case self::TYPE_COACH_ACE_TICKET://教练王牌
            case self::TYPE_COACH_PLATINUM_TICKET://教练铂金
            case self::TYPE_COACH_FAMOUS_TICKET://教练巨星
            case self::TYPE_COACH_SUPER_FAMOUS_TICKET://教练名宿
                $hasNum = 0;
                $lineupTypeInfo = Redis('Lineup')->getPlayerLineupTypeInfo($playerId, Model_User_Lineup::LINEUP_TYPE_SEASON, Model_User_Lineup::LINEUP_SUBTYPE_COMMON, ['lineup_id']);
                if (!empty($lineupTypeInfo['lineup_id'])) {
                    $playerLineupInfo = Redis('Lineup')->getLineupInfo($lineupTypeInfo['lineup_id'], ['max_ability']);
                    if (!empty($playerLineupInfo['max_ability'])){
                        $hasNum = $playerLineupInfo['max_ability'];
                    }
                }
                break;
        }

        return $hasNum;
    }
}
