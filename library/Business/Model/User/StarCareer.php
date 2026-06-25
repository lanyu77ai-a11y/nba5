<?php
/**
 * 球员生涯
 */
class Model_User_StarCareer extends Model_User_Base {
    /** @var Model_Redis_StarCareer $redis */
    private $redis;

    //静态数据
    public $staticConditionList = array();

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('StarCareer');
    }

    /**
     * 生涯对应的卡牌品质
     * @var array
     */
    private $tmpViewQualities = array();

    /**
     * 获得球员生涯列表
     * @param $pageCount
     * @param $lastId
     * @return array|int
     */
    public function getList($pageCount, $lastId) {
        $result = array();

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STAR_CAREER, true);
        $diamondRatio = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DIAMOND_RATIO, true);

        $result["buy_info"] = array(
            "career_ticket_exchange" => $diamondRatio[Constant_Param::RESOURCE_CAREER_TICKET],
        ); // 玩家生涯券购买信息
        $result["have_next"] = 0; // 是否还有下一页信息
        $list = Static_Data::getStarCareerMemberList(); // 获得球星生涯球员id数组
        if(!empty($lastId)) {
            $search = array_search($lastId, $list);
            if($search !== false) {
                $list = array_slice($list, $search + 1);
            }
        }
        $haveCount = 0; // 返回数据数量
        $haveList = array(); // 已拥有
        $noList = array(); // 未拥有
        $finishList = array(); // 已完成

        foreach ($list as $id) {
            $info = Static_Data::getStarCareerMember($id); // 获得球星生涯球员信息
            if (!empty($info["state"])) {
                if ($haveCount >= $pageCount) {
                    $result["have_next"] = 1;
                    break;
                }
                $result["last_id"] = $id;
                $data = array();
                $cardInfo = Static_Data::getCardInfo($info["card_id"]);
                $data["id"] = $id;
                $data["card_id"] = $cardInfo["id"];
                $data["quality"] = $cardInfo["quality"];
                $data["name"] = $cardInfo["name"];
                $data["ability"] = $cardInfo["ability"];

                // 取得该球员玩家当前生涯阶段 取得球员的配置 完成度
                $playerStageInfo = $this->redis->getPlayerStarCareerMemberStageInfo($this->uid, $id);
                $currentLevel = empty($playerStageInfo["curr_stage_level"]) ? 0 : $playerStageInfo["curr_stage_level"]; // 当前已晋级级别
                $nextLevel = $currentLevel < $info["max_level"] ? ($currentLevel + 1) : $currentLevel; // 当前挑战级别
                // 处理战力，根据buff加
                if (!empty($currentLevel)) {
                    $currentStageInfo = Static_Data::getStarCareerMemberStageInfoByLevel($id, $currentLevel); // 当前已晋级级别信息
                    $npcCardInfo = $cardInfo;
                    $npcCardInfo['card_id'] = $info["card_id"];
                    $buffList[] = array('id' => $currentStageInfo['buff_id'], 'multiple' => 1);
                    M('User_Cards')->getCardBuffAbilityAttr($npcCardInfo, $buffList, 0);
                    $data["ability"] = $npcCardInfo["ability"];
                    unset($buffList);
                }

                $stageInfo = Static_Data::getStarCareerMemberStageInfoByLevel($id, $nextLevel); // 当前挑战级别信息
                $data["stage_name"] = $stageInfo["stage_name"];
                $data["image"] = $stageInfo["image"];
                $data["image_list_word"] = $stageInfo["image_list_word"];
                // 达成条件
                $missionList = Static_Data::getStarCareerMemberStageMissionByMemberStageId($stageInfo["id"]);
                $data["mission"] = array();
                $complete = array(); // 完成度
                if (!empty($playerStageInfo)) {
                    $complete = $this->redis->getPlayerStarCareerMemberStageDetailInfo($this->uid, $info["id"], $nextLevel);
                }

                if (empty($missionList)) {
                    $data["mission"] = 1;
                } else if (empty($complete)) {
                    $data["mission"] = 0;
                } else {
                    $data["mission"]["totalRate"] = 0;
                    foreach ($missionList as $v) {
                        $field = Constant_HashMap::$starCareerMissionType[$v["type"]];
                        if (!empty($complete) && !empty($complete[$field])) {
                            $temp = empty($v["num"]) ? 1 : ($complete[$field] / $v["num"]);
                            $data["mission"]["totalRate"] += $temp > 1 ? 1 : $temp;
                        }
                    }
                    $data["mission"] = (int)($data["mission"]["totalRate"] / count($missionList) * 100);
                }
                $cards = Static_Data::getCardByCardMemberId($info['id']);
                $haveFlag = false;
                foreach ($cards as $c) {
                    $cardList = Redis('Cards')->getPlayerCardIdList($this->uid, $c["id"]);
                    if (!empty($cardList)) {
                        $haveFlag = true;
                        break;
                    }
                }
                if (!$haveFlag) { // 没有该卡牌
                    $noList[] = $data;
                } else if ($currentLevel == $info["max_level"]) { // 已完成
                    $finishList[] = $data;
                } else { // 进度倒序 战力倒序 id
                    $padProceed = str_pad($data["mission"], 3, "0", STR_PAD_LEFT);
//                    $padAbility = str_pad($data["ability"], 3, "0", STR_PAD_LEFT);
                    $padId = str_pad(4294967295 - $info["sort"], 10, "0", STR_PAD_LEFT);
//                    $haveList[$nextLevel . $padProceed . $padAbility . $padId] = $data;
                    $sId = str_pad(4294967295 - $info["sort"], 10, "0", STR_PAD_LEFT);
                    $haveList[$nextLevel . $padProceed . $padId . $sId] = $data;
                }
                ++$haveCount;
            }
        }
        krsort($haveList);
        $haveList = array_values($haveList);
        $result["list"] = array_merge($haveList, $noList, $finishList);
        return $result;
    }

    /**
     * @desc 购买生涯券
     * @param $num
     * @return array|int
     * @throws Exception
     */
    public function buyTicket($num) {
        $this->addLock();
        if (empty($num) || !tt_is_int($num)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $diamondRatio = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DIAMOND_RATIO, true);

        $exchange = array();
        tt_cost_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $diamondRatio[Constant_Param::RESOURCE_CAREER_TICKET] * $num)), $exchange);
        tt_reward_to_exchange(array(array(Constant_Param::RESOURCE_CAREER_TICKET, 0, $num)), $exchange);
        /** @var Model_User_Player $model */
        $model = M("User_Player");
        $exchangeResult = $model->exchange($exchange);

        $result = array(
            'exchange' => $exchangeResult,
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
     * 获得今日挑战次数
     * 可挑战次数 = vip配置次数 + 购买次数 - 已用次数
     * 购买次数、已用次数 做刷新时刻判断
     * @return array ["total":, "use_count", "remain_count":,"", "buy_total":"", "buy_use":"", "daily_buy":, "daily_buy_count", "daily_buy_remain":]
     */
    private function _getTodayChallengeCount() {
        //每人每日限制次数上限
        $date = date('Ymd');
        $playerDateInfo = Redis('PlayerExtra')->getPlayerDate($this->uid, $date, ['career_challenge_count']);
        //当日已挑战次数
        $result["use_count"] = !empty($playerDateInfo['career_challenge_count']) ? $playerDateInfo['career_challenge_count'] : 0;
        //当日总免费次数
        $result["total"] = $this->_getVipConfig(Model_User_VipPrivilege::VIP_TYPE_STAR_CAREER_DAILY_CHALLENGE_COUNT);
        $result["remain_free_num"] = 0;
        if ($result["total"] > $result["use_count"]){
            $result["remain_free_num"] = $result["total"] - $result["use_count"];
        }
        return $result;
    }

    /**
     * @desc    获取球星生涯详情
     * @param   $cardMemberId     int     球员生涯信息的id(solid_star_career_member的主键ID，也是cp_card_member表主键id)
     * @param   $stageLevel       int     要查看的球员等级
     * @return  array|int
     * @date    2019-11-19
     * @throws Exception
     */
    public function getDetail($cardMemberId, $stageLevel = 0){
        $playerId = $this->uid;
        if (empty($cardMemberId) || empty($playerId)){
            E(Constant_Status::PARAM_ERROR);
        }
        //静态库--球星信息是否存在
        $starCareerMemberInfo = Static_Data::getStarCareerMember($cardMemberId);
        if(empty($starCareerMemberInfo) || empty($starCareerMemberInfo['id']) || empty($starCareerMemberInfo['card_id'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        //最初始的战力值(获取卡牌的战力信息)
        $nextCardInfo = $currCardInfo = M('User_Cards')->getStaticCardInfo($starCareerMemberInfo['card_id']);

        //1.---获取玩家当前的等级以及冲击下一个等级累计的数据----
        //获取玩家手上此球员的阶段
        $playerStageInfo = $this->redis->getPlayerStarCareerMemberStageInfo($playerId, $cardMemberId);
        //没数据时。默认为第一个阶段
        $playerStageInfo['curr_stage_level'] = !empty($playerStageInfo['curr_stage_level']) ? $playerStageInfo['curr_stage_level'] : 0;

        //要查看的阶段等级
        if (empty($stageLevel)){//没有指定查看的等级
            if ($starCareerMemberInfo['max_level'] <= $playerStageInfo['curr_stage_level']){//用户当前等级是最大等级，则查看用户当前等级
                $showStageLevel = $playerStageInfo['curr_stage_level'];
            }else{
                $showStageLevel = $playerStageInfo['curr_stage_level']+1;
            }
        }else{
            $showStageLevel = $stageLevel;
        }

        //上个阶段的战力信息
        $prevStageLevel = $showStageLevel-1;
        if ($prevStageLevel > 0){
            $currStarCareerMemberStageInfo = Static_Data::getStarCareerMemberStageInfoByLevel($cardMemberId, $prevStageLevel);
            //当前阶段的战力
            $currCardInfo['card_id'] = $starCareerMemberInfo['card_id'];
            $currBuffList[] = array('id' => $currStarCareerMemberStageInfo['buff_id'], 'multiple' => 1);
            M('User_Cards')->getCardBuffAbilityAttr($currCardInfo, $currBuffList, 0);
        }

        //要冲击的阶段等级
        //$impactStageLevel = $stageLevel+1;
        //玩家要冲击的阶段的累计数据
        $playerStageDetailInfo = $this->redis->getPlayerStarCareerMemberStageDetailInfo($playerId, $cardMemberId, $showStageLevel);

        //2.---获取玩家手上的球员要冲击等级的条件-------
        //静态库--球星生涯是阶段信息是否存在
        $starCareerMemberStageInfo = Static_Data::getStarCareerMemberStageInfoByLevel($cardMemberId, $showStageLevel);
        if(empty($starCareerMemberStageInfo) || empty($starCareerMemberStageInfo['card_member_id']) || empty($starCareerMemberStageInfo['buff_id'])) {
            return Constant_Status::PARAM_ERROR;
        }
        //静态库--获取球星生涯阶段达成条件
        $stageMissionList = Static_Data::getStarCareerMemberStageMissionByMemberStageId($starCareerMemberStageInfo['id']);

        //玩家要冲击的阶段的战力信息
        $nextCardInfo['card_id'] = $starCareerMemberInfo['card_id'];
        $nextBuffList[] = array('id' => $starCareerMemberStageInfo['buff_id'], 'multiple' => 1);
        M('User_Cards')->getCardBuffAbilityAttr($nextCardInfo, $nextBuffList, 0);

        //3.---获取玩家手上的球员是否已经满足晋升-------
        $result['challenge_plan_info'] = $this->_getChallengePlanInfo($stageMissionList, $playerStageDetailInfo);

        //4.---获取上个阶段和下个阶段-------
        $starCareerMemberStageInfo['next_stage_level'] = $starCareerMemberStageInfo['prev_stage_level'] = 0;
        //上个阶段等级
        if ($starCareerMemberStageInfo['stage_level'] > 1){
            $starCareerMemberStageInfo['prev_stage_level'] = $starCareerMemberStageInfo['stage_level']-1;
        }
        //下个阶段等级
        $nextstarCareerMemberStageInfo = Static_Data::getStarCareerMemberStageInfoByLevel($cardMemberId, $starCareerMemberStageInfo['stage_level']+1);
        if (!empty($nextstarCareerMemberStageInfo['id'])){
            $starCareerMemberStageInfo['next_stage_level'] = $starCareerMemberStageInfo['stage_level']+1;
        }

        //5.---今天挑战次数和上限-------
        $result['challenger_num_info'] = $this->_getTodayChallengeCount();

        $result['stage_info'] = $starCareerMemberStageInfo;

        $result['curr_card_info']['ability'] = !empty($currCardInfo['ability']) ? $currCardInfo['ability'] : 0;
        $result['next_card_info']['ability'] = !empty($nextCardInfo['ability']) ? $nextCardInfo['ability'] : 0;

        $result['player_stage_info'] = $playerStageInfo;//当前用户手上的球员等级

        //是否显示晋升(满足晋升条件，。并且查看的阶段等级大于当前玩家的球员等级，才显示为晋升)
        if (!empty($result['challenge_plan_info']['is_reach']) && $result['challenge_plan_info']['is_reach'] == 1 && $starCareerMemberStageInfo['stage_level'] >  $playerStageInfo['curr_stage_level']){
            $result['challenge_plan_info']['is_reach'] = 1;
        }else{
            $result['challenge_plan_info']['is_reach'] = 0;
        }
        $diamondRatio = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DIAMOND_RATIO, true);
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STAR_CAREER, true);
        $result["buy_info"] = array(
            "career_ticket_exchange" => $diamondRatio[Constant_Param::RESOURCE_CAREER_TICKET],
        ); // 玩家生涯券购买信息
        return $result;
    }
    /**
     * @desc 获取球员当前阶段挑战进度
     * @param $stageMissionList         array   需要达成的条件
     * @param $playerStageDetailInfo    array   累计的数据
     * @return array
     */
    private function _getChallengePlanInfo($stageMissionList, $playerStageDetailInfo){
        //类型(1比赛场次 2获胜场次 3篮板 4抢断 5三分 6两分 7得分 8盖帽 9助攻)
        $isReach = 1;
        $playerData = array();
        $starCareerMissionTypeArr = Constant_HashMap::$starCareerMissionType;
        foreach ($stageMissionList as $k => $v){
            $playerData[$k]['intro'] = $v['intro'];
            $playerData[$k]['is_reach'] = 0;
            $playerData[$k]['need_num'] = $v['num'];

            if (!empty($playerStageDetailInfo[$starCareerMissionTypeArr[$v['type']]]) && $playerStageDetailInfo[$starCareerMissionTypeArr[$v['type']]] >= $v['num']){
                $playerData[$k]['is_reach'] = 1;
            }else{
                $isReach = 0;
            }
            $playerData[$k]['curr_num'] = !empty($playerStageDetailInfo[$starCareerMissionTypeArr[$v['type']]]) ? $playerStageDetailInfo[$starCareerMissionTypeArr[$v['type']]] : 0;
        }
        return array('is_reach' => $isReach, 'list' => $playerData);
    }

    /**
     * @desc    获取球星生涯晋级详情
     * @param   $cardMemberId   int     球员生涯信息的id(solid_star_career_member的主键ID，也是cp_card_member表主键id)
     * @return  array|int
     * @date    2019-11-19
     * @throws Exception
     */
    public function getUpgradeDetail($cardMemberId){
        $playerId = $this->uid;
        if (empty($cardMemberId) || empty($playerId)){
            E(Constant_Status::PARAM_ERROR);
        }
        //静态库--球星信息是否存在
        $starCareerMemberInfo = Static_Data::getStarCareerMember($cardMemberId);
        if(empty($starCareerMemberInfo) || empty($starCareerMemberInfo['id']) || empty($starCareerMemberInfo['card_id'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        //获取玩家手上此球员的阶段
        $playerStageInfo = $this->redis->getPlayerStarCareerMemberStageInfo($playerId, $cardMemberId);
        //没数据时。默认为第一个阶段
        $playerStageInfo['curr_stage_level'] = !empty($playerStageInfo['curr_stage_level']) ? $playerStageInfo['curr_stage_level'] : 0;
        $stageLevel = !empty($stageLevel) ? $stageLevel : $playerStageInfo['curr_stage_level'];


        //最初始的战力值(获取卡牌的战力信息)
        $currCardInfo = M('User_Cards')->getStaticCardInfo($starCareerMemberInfo['card_id']);
        $nextCardInfo = $nextCardChangeInfo = $currCardInfo;

        //1.----玩家当前阶段的战力信息
        if ($stageLevel >= 1){
            $currStarCareerMemberStageInfo = Static_Data::getStarCareerMemberStageInfoByLevel($cardMemberId, $stageLevel);
            //当前阶段的战力
            $currCardInfo['card_id'] = $starCareerMemberInfo['card_id'];
            $currBuffList[] = array('id' => $currStarCareerMemberStageInfo['buff_id'], 'multiple' => 1);
            M('User_Cards')->getCardBuffAbilityAttr($currCardInfo, $currBuffList, 0);
            //卡牌展示品质
            if (!empty($currStarCareerMemberStageInfo['show_quality'])){
                $currCardInfo['show_quality'] = $currStarCareerMemberStageInfo['show_quality'];
            }
        }

        //要冲击的阶段等级
        $impactStageLevel = $stageLevel+1;
        //2.---获取玩家手上的球员要冲击等级的条件-------
        //静态库--球星生涯是阶段信息是否存在
        $starCareerMemberStageInfo = Static_Data::getStarCareerMemberStageInfoByLevel($cardMemberId, $impactStageLevel);
        if(empty($starCareerMemberStageInfo) || empty($starCareerMemberStageInfo['card_member_id']) || empty($starCareerMemberStageInfo['buff_id'])) {
            return Constant_Status::PARAM_ERROR;
        }
        //卡牌展示品质
        if (!empty($starCareerMemberStageInfo['show_quality'])){
            $nextCardInfo['show_quality'] = $starCareerMemberStageInfo['show_quality'];
        }
        //玩家要冲击的阶段的战力信息
        $buffInfo = Static_Data::getBuffInfo($starCareerMemberStageInfo['buff_id']);

        //要冲击的阶段的战力值
        $nextCardInfo['card_id'] = $starCareerMemberInfo['card_id'];
        $nextBuffList[] = array('id' => $starCareerMemberStageInfo['buff_id'], 'multiple' => 1);
        M('User_Cards')->getCardBuffAbilityAttr($nextCardInfo, $nextBuffList, 0);

        //返回结果
        $result = array(
            'curr_card_info' => $currCardInfo,
            'next_card_info' => $nextCardInfo,
            'next_buff_info' => $buffInfo,
            'cost_info' => ['cost_card' => $starCareerMemberStageInfo['cost_card'], 'cost_type' => $starCareerMemberStageInfo['cost_type'], 'cost_num' => $starCareerMemberStageInfo['cost_num']],
        );

        return $result;
    }

    /**
     * @desc 晋升
     * @param $cardMemberId   int     球员生涯信息的id(solid_star_career_member的主键ID，也是cp_card_member表主键id)
     * @return bool|int|array
     * @throws Exception
     */
    public function upgrade($cardMemberId, $stuffCardIds, $stuffPieceIds){
        $this->addLock();

        $playerId = $this->uid;
        if (empty($cardMemberId) || empty($playerId)){
            E(Constant_Status::PARAM_ERROR);
        }
        //静态库--球星信息是否存在
        $starCareerMemberInfo = Static_Data::getStarCareerMember($cardMemberId);
        if(empty($starCareerMemberInfo) || empty($starCareerMemberInfo['id']) || empty($starCareerMemberInfo['card_id'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        //1.---获取玩家当前的等级以及冲击下一个等级累计的数据----
        //获取玩家手上此球员的阶段
        $playerStageInfo = $this->redis->getPlayerStarCareerMemberStageInfo($playerId, $cardMemberId);
        if (empty($playerStageInfo)){
            E(Constant_Status::STAR_CAREER_MISSION_MISS);
        }

        $memberCardList = Static_Data::getCardByCardMemberId($cardMemberId);
        if(empty($memberCardList)){
            E(Constant_Status::CARD_NOT_EXISTS);
        }

        //没数据时。默认为第一个阶段
        $playerStageInfo['curr_stage_level'] = !empty($playerStageInfo['curr_stage_level']) ? $playerStageInfo['curr_stage_level'] : 0;
        $stageLevel = !empty($stageLevel) ? $stageLevel : $playerStageInfo['curr_stage_level'];
        //要冲击的阶段等级
        $impactStageLevel = $stageLevel+1;
        //玩家要冲击的阶段的累计数据
        $playerStageDetailInfo = $this->redis->getPlayerStarCareerMemberStageDetailInfo($playerId, $cardMemberId, $impactStageLevel);
        
        //2.---获取玩家手上的球员要冲击等级的条件-------
        //静态库--球星生涯是阶段信息是否存在
        $starCareerMemberStageInfo = Static_Data::getStarCareerMemberStageInfoByLevel($cardMemberId, $impactStageLevel);
        if(empty($starCareerMemberStageInfo) || empty($starCareerMemberStageInfo['card_member_id']) || empty($starCareerMemberStageInfo['buff_id'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        //静态库--获取球星生涯阶段达成条件
        $stageMissionList = Static_Data::getStarCareerMemberStageMissionByMemberStageId($starCareerMemberStageInfo['id']);

        //3.---是否满足晋升条件-------
        $challengePlanInfo = $this->_getChallengePlanInfo($stageMissionList, $playerStageDetailInfo);

        //是否满足晋级条件
        if (empty($challengePlanInfo['is_reach']) || $challengePlanInfo['is_reach'] == 0){
            E(Constant_Status::STAR_CAREER_MISSION_MISS);
        }

        //消耗资源
        $exchange = array();
        tt_cost_to_exchange(array(array($starCareerMemberStageInfo['cost_type'], 0, $starCareerMemberStageInfo['cost_num'])), $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        $equalCardNum = 0;
        //材料消耗的道具
        $starCost = $lastStarCardIds = array();

        $stuffCardIds = array_unique($stuffCardIds);
        //材料卡等于多少张白板卡
        if(!empty($stuffCardIds)) {
            //获取所有阵容上的卡牌(不能被吃)
            M('User_Cards')->checkSellCard($stuffCardIds);

            foreach($stuffCardIds as $stuffCardId) {
                $stuffCardInfo = M('User_Cards')->checkGetPlayerCard($stuffCardId);
                $stuffStaticCard = M('User_Cards')->getStaticCardInfo($stuffCardInfo['card_id']);
                if(empty($stuffStaticCard)){
                    E(Constant_Status::CARD_NOT_EXISTS);
                }
                //判断是否是升星卡
                if(!empty($stuffCardInfo['star'])){
                    E(Constant_Status::PLAYER_CARD_IS_STAR);
                }
                if (!isset($memberCardList[$stuffCardInfo['card_id']])) {
                    E(Constant_Status::PARAM_ERROR);
                }
                //锁定的卡牌不能转化
                if($stuffCardInfo['is_lock']) {
                    E(Constant_Status::PLAYER_CARD_IS_LOCK);
                }
                //材料卡选择数量超出
                if($equalCardNum > $starCareerMemberStageInfo['cost_card']) {
                    E(Constant_Status::PARAM_ERROR);
                }
                if($stuffStaticCard['feature_pos_num'] > 0){//特性卡
                    $playerFeatureList = Redis('Feature')->pipePlayerFeaturePos($stuffCardId, $stuffStaticCard['feature_pos_num'], ['feature_id','level','stage_level']);
                    $num = 0;
                    foreach ($playerFeatureList as $playerFeatureInfo){
                        if(!empty($playerFeatureInfo['feature_id'])){
                            $num++;
                        }
                        if($num > 1 || !empty($playerFeatureInfo['stage_level']) || !empty($playerFeatureInfo['level'])){
                            E(Constant_Status::CARD_FEATURE_NUM_ERROR);
                        }
                    }
                }
                $equalCardNum += 1;//默认都有一张白板卡
                $lastStarCardIds[] = $stuffCardId; //过滤后的材料
            }
        }

        //只能吃同名碎片
        //碎片等于多少张白板卡（卡牌材料不足累加碎片）
        if(!empty($stuffPieceIds[$cardMemberId])  && $equalCardNum < $starCareerMemberStageInfo['cost_card']){
            $costPieceNum = $stuffPieceIds[$cardMemberId];
            if(!tt_is_int($costPieceNum)){
                E(Constant_Status::PARAM_ERROR);
            }
            $pieceCardId = Static_Data::getMemberPieceCardId($cardMemberId);
            if(empty($pieceCardId)){
                E(Constant_Status::CONFIG_ERROR);
            }
            $staticPieceCard = M('User_Cards')->getStaticCardInfo($pieceCardId);
            if(empty($staticPieceCard)){
                E(Constant_Status::CONFIG_ERROR);
            }
            $staticQuality = Static_Data::getCardQuality($staticPieceCard['quality']);
            $hasPieceNum = Redis('Cards')->getCardPiece($this->uid, $cardMemberId);
            if(empty($hasPieceNum) || $hasPieceNum < $costPieceNum) {
                E(Constant_Status::PARAM_ERROR);
            }
            $pieceCardNum = bcdiv($costPieceNum, $staticQuality['piece_num']);
            if($pieceCardNum <= 0){
                E(Constant_Status::PLAYER_CARD_PIECE_SHORT);
            }
            $leftNum = $costPieceNum % $staticQuality['piece_num'];
            if($leftNum != 0){
                E(Constant_Status::PARAM_ERROR);
            }
            $equalCardNum += $pieceCardNum;
            
            $seasonDetail = Static_Data::getCardSeasonDetail($staticPieceCard['season']);
            //记录卡的赛季以便于退卡
            $seasonCpCardInfo[$seasonDetail['sort']] = array(
                'season'         => $staticPieceCard['season'],
                'num'            => $equalCardNum,
                'card_id'        => $pieceCardId,
                'card_member_id' => $cardMemberId,
            );
        }
        //材料卡不足
        if($equalCardNum < $starCareerMemberStageInfo['cost_card']) {
            E(Constant_Status::PLAYER_CARD_PIECE_SHORT);
        }

        //退卡流程
        $spitNum = $equalCardNum - $starCareerMemberStageInfo['cost_card'];
        $returnCardList = $returnPieceList = array();
        if($spitNum > 0 ){
            foreach ($seasonCpCardInfo as $seasonInfo) {
                $minSeasonNum = min($spitNum, $seasonInfo['num']);
                $returnCardInfo = M('User_Cards')->addPlayerCards($seasonInfo['card_id'], $minSeasonNum,1);
                if(!empty($returnCardInfo['player_cards_id']) && !empty($returnCardInfo['card_num']))    {
                    $returnCardList[$returnCardInfo['player_cards_id']] = $seasonInfo['card_id'];
                }
                if(!empty($returnCardInfo['piece_num'])){
                    if(!isset($returnPieceList[$seasonInfo['card_member_id']])){
                        $returnPieceList[$seasonInfo['card_member_id']] = 0;
                    }
                    $returnPieceList[$seasonInfo['card_member_id']] += $returnCardInfo['piece_num'];
                }
                $spitNum -= $minSeasonNum;
                if($spitNum <= 0){
                    break;
                }
            }
        }
        $nowTime = tt_time();

        foreach($lastStarCardIds as $delCardsId){
            //删除玩家卡牌(被吞噬的卡牌需要从阵容中删除)
            M('User_Cards')->deletePlayerCardsInfo($delCardsId, array(
                'state'        => 0,
                'sell_time'    => $nowTime,
                'swallow_type' => Model_User_Cards::SWALLOW_TYPE_STAR_CAREER,
            ));
        }

        //晋级
        $playerStageInfo['curr_stage_level'] = $impactStageLevel;
        $playerStageInfo['last_star_career_team_id'] = 0;
        $playerStageInfo['update_time'] = tt_time();
        $this->redis->setPlayerStarCareerMemberStageInfo($playerId, $cardMemberId, $playerStageInfo, $this->playerExpireTime);

        $memberCardList = Static_Data::getCardByCardMemberId($cardMemberId);
        if(empty($memberCardList)){
            E(Constant_Status::CARD_NOT_EXISTS);
        }
        foreach($memberCardList as $cardId => $cardInfo) {
            $cardList = Redis('Cards')->getPlayerCardIdList($this->uid, $cardId);
            $playerCardsIdArr = [];
            foreach($cardList as $playerCardsId) {
                $playerCardsIdArr[] = $playerCardsId;
            }
            //更新玩家卡牌战力
            if (!empty($playerCardsIdArr)){
                Redis('Cards')->triggerUpPlayerCardAbility($this->uid, $playerCardsIdArr);
            }
        }

        return array('exchange' => $exchangeResult);
    }

    /**
     * @desc 球队信息
     * @param $memberId
     * @return array|int
     * @throws Exception
     */
    public function getStageInfo($memberId) {
        $staticCareerMemberInfo = Static_Data::getStarCareerMember($memberId);

        if(empty($staticCareerMemberInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $teamList = array();
        $playerStarCareerMemberStageInfo = $this->redis->getPlayerStarCareerMemberStageInfo($this->uid, $memberId, array('last_star_career_team_id', 'curr_stage_level', 'last_host_score', 'last_guest_score'));
        $lastTeamId = (int)$playerStarCareerMemberStageInfo['last_star_career_team_id'];
        $stageLevel = (int)$playerStarCareerMemberStageInfo['curr_stage_level'];

        if($stageLevel >= $staticCareerMemberInfo['max_level']) {
            E(Constant_Status::STAR_CAREER_MAX_LEVEL);
        }
        $stageLevel++;

        $staticStageInfo = Static_Data::getStarCareerMemberStageInfoByLevel($memberId, $stageLevel);

        $currentNextTeamId = 0;
        if($lastTeamId) {
            $lastTeamInfo = Static_Data::getStarCareerTeamInfo($lastTeamId);
            if($lastTeamInfo['stage_level'] == $stageLevel) {
                $currentNextTeamId = $lastTeamInfo['next_id'];
            }
        }

        if(empty($currentNextTeamId)) {
            $currentNextTeamId = Static_Data::getStarCareerDefaultTeamIdByLevel($stageLevel);
        } else {
            $lastTeamInfo = Static_Data::getStarCareerTeamInfo($lastTeamId);
            $teamList[] = $lastTeamInfo['team_id'];
        }

        $staticStageMissionList = Static_Data::getStarCareerMemberStageMissionByMemberStageId($staticStageInfo['id']);
        $playerStarCareerMemberStageDetailInfo = $this->redis->getPlayerStarCareerMemberStageDetailInfo($this->uid, $memberId, $stageLevel);
        $nextTeamId = $currentNextTeamId;
        $nextFightTeamId = 0;
        $needNum = 4;
        while(count($teamList) < $needNum) {
            $nextTeamInfo = Static_Data::getStarCareerTeamInfo($nextTeamId);
            $nextTeamId = $nextTeamInfo['next_id'];

            //避免不够4个球队的死循环
            if($nextTeamId == $currentNextTeamId) {
                break;
            }

            if($nextTeamInfo['team_id'] == $staticStageInfo['team_id']) {
                continue;
            }

            if(empty($nextFightTeamId) && $playerStarCareerMemberStageInfo['last_star_career_team_id'] != $nextTeamInfo['id']) {
                $nextFightTeamId = $nextTeamInfo['team_id'];
            }
            $teamList[] = $nextTeamInfo['team_id'];
        }

        $currentNextTeamInfo = Static_Data::getStarCareerTeamInfo($currentNextTeamId);

        /** @var Model_User_Lineup $lineupModel */
        $lineupModel = M('User_Lineup');

        //获取npc阵容信息
        $npcLineupInfo = $lineupModel->getNPCLineup($currentNextTeamInfo['npc_id'], [], $currentNextTeamInfo['npc_float_attr_num']);

        $challengePlanInfo = $this->_getChallengePlanInfo($staticStageMissionList, $playerStarCareerMemberStageDetailInfo);
        $todayChallengeInfo = $this->_getTodayChallengeCount();
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STAR_CAREER, true);
        $diamondRatio = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DIAMOND_RATIO, true);

        $result = array(
            'today_challenge_info' => $todayChallengeInfo,
            "buy_info" => array(
                "career_ticket_exchange" => $diamondRatio[Constant_Param::RESOURCE_CAREER_TICKET],
            ),
            'npc_info' => $npcLineupInfo,
            'team_info' => array(
                'list' => $teamList,
                'next_fight_team_id' => $nextFightTeamId,
                'score' => array(
                    'host' => (int)$playerStarCareerMemberStageInfo['last_host_score'],
                    'guest' => (int)$playerStarCareerMemberStageInfo['last_guest_score'],
                ),
            ),
            'is_batch' => (int)$this->_getVipConfig(Model_User_VipPrivilege::VIP_TYPE_STAR_CAREER_FIVE_CHALLENGE_SWITCH),
            'batch_vip_level' => M('User_VipPrivilege')->getMinUseVipLevel(Model_User_VipPrivilege::VIP_TYPE_STAR_CAREER_FIVE_CHALLENGE_SWITCH),
            'challenge_plan_info' => $challengePlanInfo,
            'cost_info' => array(
                'type' => Constant_Param::RESOURCE_CAREER_TICKET,
            ),
        );

        return $result;
    }

    /**
     * @desc 扫荡
     * @param $memberId
     * @param $isBatch
     * @return array|int
     * @throws Exception
     */
    public function sweep($memberId, $isBatch = 0) {
        $this->addLock();

        $staticCareerMemberInfo = Static_Data::getStarCareerMember($memberId);
        if(empty($staticCareerMemberInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $staticCardInfo = Static_Data::getCardInfo($staticCareerMemberInfo['card_id']);

        $todayChallengeInfo = $this->_getTodayChallengeCount();
        $times = 1;
        if($isBatch) {
            $batchSwitch = $this->_getVipConfig(Model_User_VipPrivilege::VIP_TYPE_STAR_CAREER_FIVE_CHALLENGE_SWITCH);
            if(empty($batchSwitch)) {
                E(Constant_Status::PARAM_ERROR);
            }
            $times = 5;
            if (!empty($todayChallengeInfo['remain_free_num']) && $todayChallengeInfo['remain_free_num'] < $times){
                $times = $todayChallengeInfo['remain_free_num'];
            }
        }

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STAR_CAREER, true);
        $sweepTimesCostKeys = array_keys($config['sweep_times_cost']);
        $maxCostKey = max($sweepTimesCostKeys);

        $costTotalNum = 0;
        //需要消耗资源
        if ($todayChallengeInfo['remain_free_num'] < $times){
            $needFeeTimes = $times - $todayChallengeInfo['remain_free_num'];

            $superTimes = $todayChallengeInfo['use_count'] - $todayChallengeInfo['total'];
            for($i=1;$i<=$needFeeTimes;$i++) {
                $num = $i + $superTimes;

                if ($num >= $maxCostKey){
                    $costTotalNum += $config['sweep_times_cost'][$maxCostKey];
                }else{
                    foreach ($sweepTimesCostKeys as $index => $costNumKey){
                        if ($num >= $costNumKey && $num < $sweepTimesCostKeys[$index+1]){
                            $costTotalNum += $config['sweep_times_cost'][$costNumKey];
                            break;
                        }
                    }
                }
            }
        }

        //计数今日已挑战次数
        $date = date('Ymd');
        Redis('PlayerExtra')->hIncrByPlayerDate($this->uid, $date, ['career_challenge_count' => $times]);

        $playerStarCareerMemberStageInfo = $this->redis->getPlayerStarCareerMemberStageInfo($this->uid, $memberId, array('last_star_career_team_id', 'curr_stage_level'));
        $stageLevel = (int)$playerStarCareerMemberStageInfo['curr_stage_level'];

        if($stageLevel >= $staticCareerMemberInfo['max_level']) {
            E(Constant_Status::STAR_CAREER_MAX_LEVEL);
        }
        $stageLevel++;

        $staticStageInfo = Static_Data::getStarCareerMemberStageInfoByLevel($memberId, $stageLevel);

        $nextTeamId = 0;
        $lastTeamId = (int)$playerStarCareerMemberStageInfo['last_star_career_team_id'];
        if($lastTeamId) {
            $lastTeamInfo = Static_Data::getStarCareerTeamInfo($lastTeamId);
            if($lastTeamInfo['stage_level'] == $stageLevel) {
                $nextTeamId = $lastTeamInfo['next_id'];
            }
        }

        if(empty($nextTeamId)) {
            $nextTeamId = Static_Data::getStarCareerDefaultTeamIdByLevel($stageLevel);
        }

        $staticStageMissionList = Static_Data::getStarCareerMemberStageMissionByMemberStageId($staticStageInfo['id']);
        $playerStarCareerMemberStageDetailInfo = $this->redis->getPlayerStarCareerMemberStageDetailInfo($this->uid, $memberId, $stageLevel);
        $challengeInfo = $this->_getChallengePlanInfo($staticStageMissionList, $playerStarCareerMemberStageDetailInfo);
        if($challengeInfo['is_reach']) {
            E(Constant_Status::STAR_CAREER_MUST_UPGRADE);
        }

        //玩家阵容检测
        $lineupId = M('User_Lineup')->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_STAR_CAREER);
        if (empty($lineupId)){
            E(Constant_Status::STAGE_LINEUP_EMPTY);
        }
        //检测阵容是否完整
        M('User_Lineup')->checkLineup(Model_User_Lineup::LINEUP_TYPE_STAR_CAREER);

        $starCardId = 0;
        $maxPos = M("User_Lineup")->getMaxPos();
        for ($_pos = 1; $_pos <= $maxPos; $_pos++) {
            $lineupCardsInfoOther = Redis('Lineup')->getLineupCardsInfo($lineupId, $_pos);
            //每个位置都必须有人
            if (empty($lineupCardsInfoOther['cards_id'])){
                E(Constant_Status::LINEUP_NOT_FULL);
            }
            $playerLineupCardsInfo = Redis('Cards')->getPlayerCardsInfo($lineupCardsInfoOther['cards_id']);
            if (empty($playerLineupCardsInfo['card_id'])){
                E(Constant_Status::LINEUP_NOT_FULL);
            }
            $staticCard = Static_Data::getCardInfo($playerLineupCardsInfo['card_id']);
            if ($memberId == $staticCard['card_member_id']){
                $starCardId = $playerLineupCardsInfo['card_id'];
            }
        }

        //球星位置
        if(empty($starCardId)) {
            E(Constant_Status::STAR_CAREER_NO_FIND_MEMBER);
        }

        M('Common_Tracer')->setArgs([2 => $memberId, 3 => $times, 4 => $stageLevel]);

        $exchangeResult = [];
        if (!empty($costTotalNum)){
            //消耗生涯券
            $exchange = array();
            tt_cost_to_exchange(array(array(Constant_Param::RESOURCE_CAREER_TICKET, 0, $costTotalNum)), $exchange);
            $exchangeResult = M('User_Player')->exchange($exchange);
            //记录道具消耗活动进度（player_activity_type condType=1031/condRefer=88）
            M('Common_Tracer')->activity(array(
                Constant_Param::ACTIVITY_ITEM_COST_TIMES => $costTotalNum,
            ), $this->uid, tt_time(), array(
                Constant_Param::ACTIVITY_ITEM_COST_TIMES => Constant_Param::RESOURCE_CAREER_TICKET,
            ), tt_monday_date_format());
            
        }

        /** @var Model_User_Fight $fightModel */
        $fightModel = M('User_Fight');

        $showGuest = $fightModel->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_STAR_CAREER);

        $nowTime = tt_time();
        $updateData = array(
            'player_id'                => $this->uid,
            'card_member_id'           => $memberId,
            'last_star_career_team_id' => 0,
            'update_time'              => $nowTime,
        );

        $fightFields = array(
            'total_points'           => 'p',
            'total_assists'          => 'at',
            'total_steals'           => 'st',
            'total_rebounds'         => 'rt',
            'total_blocks'           => 'bt',
            'total_two_points_num'   => 'twht',
            'total_three_points_num' => 'thht',
        );

        $logFields = array(
            'total_points'           => 'score',
            'total_assists'          => 'assists',
            'total_steals'           => 'steals',
            'total_rebounds'         => 'rebounds',
            'total_blocks'           => 'blocks',
            'total_two_points_num'   => 'two_hit_times',
            'total_three_points_num' => 'three_hit_times',
        );

        $realTimes = 0;
        $result = array(
            'star_name' => $staticCardInfo['name'],
        );

        for($i = 0; $i < $times; $i++) {
            $teamInfo = Static_Data::getStarCareerTeamInfo($nextTeamId);

            //跳过自己所在的球队
            if($teamInfo['team_id'] == $staticStageInfo['team_id']) {
                $teamInfo = Static_Data::getStarCareerTeamInfo($teamInfo['next_id']);
            }

            //npc
            $staticNpcInfo = Static_Data::getNpcInfo($teamInfo['npc_id']);
            $showHost = $fightModel->showNpcInfo($teamInfo['npc_id'], $staticNpcInfo['team_id'], ['float_attr_num' => $teamInfo['npc_float_attr_num']]);

            $fightResult = $fightModel->fight(Model_User_Fight::FIGHT_TYPE_STAR_CAREER, 0, [0, $teamInfo['npc_id']], [$lineupId, 0], $showHost, $showGuest);

            $logData = array(
                "player_id"           => $this->uid,
                "star_career_team_id" => $staticStageInfo['team_id'],
                "team_id"             => $nextTeamId,
                "team_stage_level"    => $stageLevel,
                "times"               => $realTimes + 1,
                "create_time"         => $nowTime,
                "table"               => "player_star_career_team_challenge_log",
            );

            $info = array();
            foreach ($fightFields as $targetField => $fightField) {
                foreach ($fightResult['guest_team']['card_list'] as $fightCardInfo){
                    if ($fightCardInfo['card_id'] == $starCardId){
                        $fightFieldValue = !empty($fightCardInfo['card_match'][$fightField]) ? $fightCardInfo['card_match'][$fightField] : 0;
                        $info[$targetField] = $fightFieldValue;
                        if(!isset($playerStarCareerMemberStageDetailInfo[$targetField])) {
                            $playerStarCareerMemberStageDetailInfo[$targetField] = 0;
                        }
                        $playerStarCareerMemberStageDetailInfo[$targetField] += $fightFieldValue;
                        $logData[$logFields[$targetField]] = $fightFieldValue;
                    }
                }
            }

            $updateData['last_star_career_team_id'] = $nextTeamId;
            $updateData['last_host_score'] = $fightResult['match_live']['host_score'];
            $updateData['last_guest_score'] = $fightResult['match_live']['guest_score'];
            if(!isset($playerStarCareerMemberStageDetailInfo['game_total_num'])) {
                $playerStarCareerMemberStageDetailInfo['game_total_num'] = 0;
            }
            $playerStarCareerMemberStageDetailInfo['game_total_num']++;

            if(!isset($playerStarCareerMemberStageDetailInfo['game_win_num'])) {
                $playerStarCareerMemberStageDetailInfo['game_win_num'] = 0;
            }

            //是否获胜
            $isWin = ($fightResult['match_live']['guest_score'] > $fightResult['match_live']['host_score']) ? 1 : 0;
            if($isWin) {
                $playerStarCareerMemberStageDetailInfo['game_win_num']++;
            }

            //可以升级则终止挑战
            $challengeInfo = $this->_getChallengePlanInfo($staticStageMissionList, $playerStarCareerMemberStageDetailInfo);

            $matchInfo = array(
                'report_id'     => $fightResult['match_live']['report_id'],
                'host_score'    => $fightResult['match_live']['host_score'],
                'guest_score'   => $fightResult['match_live']['guest_score'],
                'host_ability'  => $fightResult['host_team']['show_team']['team_ability'],
                'guest_ability' => $fightResult['guest_team']['show_team']['team_ability'],
                'host_player'   => $showHost,
                'guest_player'  => $showGuest,
            );

            $result['list'][] = array(
                'match_info'  => $matchInfo,
                'info'        => $info,
                'target_info' => $challengeInfo['list'],
            );

            //记录日志
            Redis('Tracer')->addLog($logData);

            $realTimes++;
            $nextTeamId = $teamInfo['next_id'];

            if($challengeInfo['is_reach']) {
                break;
            }
        }

        $result['exchange'] = $exchangeResult;

        $playerStarCareerMemberStageDetailInfo['player_id'] = $this->uid;
        $playerStarCareerMemberStageDetailInfo['card_member_id'] = $memberId;
        $playerStarCareerMemberStageDetailInfo['stage_level'] = $stageLevel;
        $playerStarCareerMemberStageDetailInfo['update_time'] = $nowTime;
        $this->redis->setPlayerStarCareerMemberStageInfo($this->uid, $memberId, $updateData, $this->playerExpireTime);
        $this->redis->setPlayerStarCareerMemberStageDetailInfo($this->uid, $memberId, $stageLevel, $playerStarCareerMemberStageDetailInfo, $this->playerExpireTime);

        return $result;
    }

    /**
     * @desc 获取球星生涯buff列表
     * @param $playerCardsInfo
     * @param $staticCardInfo
     * @param $playerId
     * @return array
     * @throws Exception
     */
    public function getStarCareerBuffList(&$playerCardsInfo, $staticCardInfo, $playerId) {
        $buffIdList = [];
        if(isset($staticCardInfo['card_member_id']) && $staticCardInfo['card_member_id']) {
            $memberId = $staticCardInfo['card_member_id'];
            //球星生涯数据
            $staticInfo = Static_Data::getStarCareerMember($memberId);
            if($staticInfo) {
                $playerStarCareerInfo =  $this->redis->getPlayerStarCareerMemberStageInfo($playerId, $memberId, array('curr_stage_level'));
                $starStageLevel = (int)$playerStarCareerInfo['curr_stage_level'];

                if(!empty($starStageLevel)) {
                    $staticStageLevelInfo = Static_Data::getStarCareerMemberStageInfoByLevel($memberId, $starStageLevel);
                    if(!empty($staticStageLevelInfo['buff_id'])) {
                        $buffIdList[] = $staticStageLevelInfo['buff_id'];
                    }
                    if(!empty($staticStageLevelInfo['show_quality']) && empty($staticCardInfo['is_feature'])) {
                        $playerCardsInfo['show_quality'] = $staticStageLevelInfo['show_quality'];
                    }
                }
                $playerCardsInfo['star_stage_level'] = $starStageLevel;
            }
        }
        return $buffIdList;
    }

    /**
     * @desc 获取球星生涯阶段
     * @param $carMemberId
     * @return int
     * @throws Exception
     */
    public function getStarStageLevel($carMemberId){
        $starStageLevel = 0;
        //球星生涯
        if(!empty($carMemberId)) {
            //球星生涯数据
            $staticInfo = Static_Data::getStarCareerMember($carMemberId);
            if ($staticInfo) {
                $playerStarCareerInfo = $this->redis->getPlayerStarCareerMemberStageInfo($this->uid, $carMemberId, array('curr_stage_level'));
                $starStageLevel = !empty($playerStarCareerInfo['curr_stage_level']) ? $playerStarCareerInfo['curr_stage_level'] : 0;
            }
        }
        return $starStageLevel;
    }

    /**
     * @desc 获取球员阶段列表
     * @param $playerId
     * @return array
     * @throws Exception
     */
    public function getMemberList($playerId){
        $res = [];
        $staticStarCareerMemberList = Static_Data::getStarCareerMemberList(); // 获得球星生涯球员id数组

        if (!empty($staticStarCareerMemberList)){
            foreach ($staticStarCareerMemberList as $carMemberId) {
                $playerStarCareerInfo = $this->redis->getPlayerStarCareerMemberStageInfo($playerId, $carMemberId, array('curr_stage_level'));
                $res[$carMemberId] = !empty($playerStarCareerInfo['curr_stage_level']) ? $playerStarCareerInfo['curr_stage_level'] : 0;
            }
        }
        return $res;
    }
}