<?php

/**
 * @Notes:特性
 * @Interface Model_User_Feature
 * @Time: 2026/3/27   15:54
 */
class Model_User_Feature extends Model_User_Base {
    private $attrList = array(
        1 => 'two_points',
        2 => 'three_points',
        3 => 'assists',
        4 => 'rebounds',
        5 => 'steals',
        6 => 'blocks',
        7 => 'two_points_accuracy',
        8 => 'three_points_accuracy',
        9 => 'cp_defense',
        10 => 'pass',
    );

    //生效的特性:概率事件以触发的
    private $validFeatureMatchBuff;

    /** @var Model_Redis_Feature $redis */
    private $redis;

    public function __construct() {
        parent::__construct();
        $this->validFeatureMatchBuff = [];
        $this->redis = Redis('Feature');
    }

    /*
     * 获取我的特性卡槽
     */
    public function getMyPos($playerCardId){
        $response = [];
        $playerCardsInfo = [];
        $cardRow = $this->getPlayerCardsInfo($playerCardId, $playerCardsInfo);

        $conf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FEATURE, true);
        if(empty($conf['unlock'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $unlock = $conf['unlock'];
        if(count($unlock) < $cardRow['feature_pos_num']){
            E(Constant_Status::CONFIG_ERROR);
        }
        $flag = 0;
        //我的特性卡槽
        $playerFeatureList = $this->redis->pipePlayerFeaturePos($playerCardId, (int)$cardRow['feature_pos_num'], ['feature_id','level','stage_level','swallow_time']);
        foreach ($playerFeatureList as $idx => $playerFeatureInfo){
            $pos = $idx + 1;
            $status = 0;
            if($unlock[$pos][0] == 0){
                $status = 1;
            }else if($unlock[$pos][0] == 1){//星级
                if((int)$playerCardsInfo['star'] >= $unlock[$pos][1]){
                    $status = 1;
                }
            }else if($unlock[$pos][0] == 2){//职业
                if(!empty($playerCardsInfo['duty_ids'])){
                    $dutyIds = $playerCardsInfo['duty_ids'];
                    $playerDutyIds = [];
                    foreach ($dutyIds as $floor => $dutyIds) {
                        foreach ($dutyIds as $dutyId) {
                            if(empty($dutyId)) {
                                continue;
                            }
                            $playerDutyIds[$dutyId] = $dutyId;
                        }
                    }
                    $dutyLevel = M('User_Cards')->getPlayerDutyLevel($playerDutyIds);

                    if($dutyLevel >= $unlock[$pos][1]){
                        $status = 1;
                    }
                }
            }
            if(!empty($playerFeatureInfo['feature_id']) && empty($playerFeatureInfo['swallow_time'])){
                $cardFeatureRow = Static_Data::getCardFeatureRow($playerFeatureInfo['feature_id']);
                $featureLevelRow = Static_Data::getCardFeatureLevelRow($cardFeatureRow['quality'], $playerFeatureInfo['level']+1);
                if(!empty($featureLevelRow['cost'])){
                    $cost = json_decode($featureLevelRow['cost'], true);
                    $num = 0;
                    foreach ($cost as $costRow){
                        list($costType, $costItemId, $costNum) = $costRow;
                        if($costType == 100){
                            $hasItemNum = M('User_PlayerBag')->getItemNum($costItemId);
                            if($hasItemNum >= $costNum){//够
                                $num ++;
                            }
                        }else{
                            $resource = Constant_HashMap::$resourceDes[$costType];
                            $playerResource = Redis('Resource')->getById($this->uid, array($resource));
                            $hasNum = $playerResource[$resource];
                            if($hasNum >= $costNum) {//够
                                $num ++;
                            }
                        }
                    }
                    if($num == count($cost)){
                        $flag = 1;
                    }
                }
                $response[] = [
                    'pos' => $pos,
                    'unlock' => ['type'=>$unlock[$pos][0], 'level'=>$unlock[$pos][1], 'status'=>$status],
                    'level' => (int)$playerFeatureInfo['level'],
                    'stage_level' => (int)$playerFeatureInfo['stage_level'],
                    'flag' => $flag,
                    'info' => $cardFeatureRow,
                ];
            }else{
                $response[] = [
                    'pos' => $pos,
                    'unlock' => ['type'=>$unlock[$pos][0], 'level'=>$unlock[$pos][1], 'status'=>$status],
                    'level' => (int)$playerFeatureInfo['level'],
                    'stage_level' => (int)$playerFeatureInfo['stage_level'],
                    'flag' => 0,
                    'info' => [],
                ];
            }
        }
        return $response;
    }


    /**
     * [saveMyPos 特性卡槽装备特性]
     * @param $playerCardId 主卡
     * @param $playerSwallowId 被吞噬的卡
     * @param $swallowFeatureBagId 被吞噬的特性背包ID
     * @param $pos //主卡槽位
     * @Time: 2026/3/30   15:54
     */
    public function saveMyPos($playerCardId, $playerSwallowId, $swallowFeatureBagId, $pos){
        $this->addLock();

        $now = tt_time();
        $playerCardsInfo = [];
        $staticMainCardRow = $this->getPlayerCardsInfo($playerCardId, $playerCardsInfo);
        if($pos > $staticMainCardRow['feature_pos_num']){//槽位控制
            E(Constant_Status::CARD_FEATURE_POS_NOT_EXIST);
        }

        //主卡的槽位是否已经被装备
        $playerFeatureInfo = $this->redis->getPlayerFeatureInfo($playerCardId, $pos, ['feature_id', 'swallow_time']);
        if(empty($playerFeatureInfo['swallow_time']) && !empty($playerFeatureInfo['feature_id'])){
            E(Constant_Status::CARD_FEATURE_POS_IS_EXIST_CARD);
        }

        $stageLevel = 0;
        if(!empty($playerSwallowId)){//吃特性卡
            $playerSwallowCardInfo = [];
            $this->getPlayerCardsInfo($playerSwallowId, $playerSwallowCardInfo);

            //卡牌能否被吃
            $this->checkCardSwallow($playerSwallowId, $playerSwallowCardInfo);
            //特性卡能否被吃
            $featureId = $this->featureCardCanSwallow($playerFeatureInfo, $staticMainCardRow, $playerSwallowId, 'slot');
            //销毁原卡
            M('User_Cards')->deletePlayerCardsInfo($playerSwallowId, array(
                'state'        => 0,
                'swallow_time' => $now,
                'swallow_id'   => $playerCardId,
                'swallow_type' => Model_User_Cards::SWALLOW_TYPE_FEATURE,
            ));
            $this->redis->savePlayerFeature($playerSwallowId, $pos, ['swallow_time'=>$now], $this->playerExpireTime);
            $playerSwallowFeatureIds = array_values($playerSwallowCardInfo['feature_info'])[0]['feature_attr_ids']??'';
            if(!empty($playerSwallowFeatureIds)){
                $playerSwallowFeatureIds = json_encode($playerSwallowFeatureIds);
            }
        }else{//吃背包特性
            $playerBagFeatureInfo = $this->redis->getPlayerBagFeatureInfo($swallowFeatureBagId, ['player_id', 'feature_id', 'feature_attr_ids','stage_level']);
            if($playerBagFeatureInfo['player_id'] != $this->uid){
                E(Constant_Status::CARD_FEATURE_BAG_NOT_EXIST);
            }
            $featureId = $playerBagFeatureInfo['feature_id'];
            $playerSwallowFeatureIds = $playerBagFeatureInfo['feature_attr_ids'];
            $stageLevel = (int)$playerBagFeatureInfo['stage_level'];

            //删除背包特性
            $this->redis->savePlayerBagFeature($swallowFeatureBagId, ['swallow_time'=>$now], $this->playerExpireTime);
            $this->redis->remPlayerBagFeatureList($this->uid, $swallowFeatureBagId, $this->playerExpireTime);
        }

        //增加特性
        $featureData = [
            'feature_id' => $featureId,
            'level' => 0,
            'stage_level'=> $stageLevel,
            'luck' => 0,
            'create_time' => $now,
            'feature_attr_ids' => $playerSwallowFeatureIds,
            'swallow_time' => 0,
        ];
        $this->redis->savePlayerFeature($playerCardId, $pos, $featureData, $this->playerExpireTime);
        //更新玩家卡牌战力
        Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($playerCardId));
        return [];
    }

    /*
     * 我的位置特性信息
     */
    public function showFeatureInfo($playerCardId, $poss){
        $list = [];
        $playerCardsInfo = [];
        $cardRow = $this->getPlayerCardsInfo($playerCardId, $playerCardsInfo);
        if($cardRow['feature_pos_num'] < count($poss)){
            E(Constant_Status::PARAM_ERROR);
        }

        $playerFeatureList = $this->redis->pipePlayerFeaturePos($playerCardId, $cardRow['feature_pos_num'], ['feature_id','feature_attr_ids','level','stage_level','swallow_time']);
        foreach ($playerFeatureList as $idx => $playerFeatureInfo){
            $featureId = (int)$playerFeatureInfo['feature_id'];
            if(empty($featureId) || !empty($playerFeatureInfo['swallow_time'])){
                continue;
            }
            //获取特性卡信息
            $featureRow = Static_Data::getCardFeatureRow($featureId);
            if(empty($featureRow)){
                continue;
            }
            if(!in_array($idx+1, $poss)){
                continue;
            }
            $list[$idx]['pos'] = $idx+1;
            $list[$idx]['level'] = (int)$playerFeatureInfo['level'];
            $list[$idx]['stage_level'] = (int)$playerFeatureInfo['stage_level'];
            $list[$idx]['feature_info'] = $featureRow;

            $list[$idx]['default_feature_attr_info'] = [];
            //获取初始属性buff
            if(!empty($playerFeatureInfo['feature_attr_ids'])){
                $featureAttrIds = json_decode($playerFeatureInfo['feature_attr_ids'], true);
                $buffIds = [];
                foreach ($featureAttrIds as $featureAttrId){
                    $cardFeatureAttrRow = Static_Data::getCardFeatureAttrRow($featureAttrId);
                    if(!empty($cardFeatureAttrRow['buff_id'])){
                        $buffIds[] = $cardFeatureAttrRow['buff_id'];
                    }
                }
                $list[$idx]['default_feature_attr_info'] = ['buff_id'=>$buffIds];
            }

            //卡牌特性的比赛buff
            $list[$idx]['current_feature_match_buff_info'] = Static_Data::getCardFeatureMatchBuffRow($featureRow['match_buff'], (int)$playerFeatureInfo['stage_level']);

            //获取等级服加的属性buff
            $currentCardFeatureLevelRow = Static_Data::getCardFeatureLevelRow($featureRow['quality'], (int)$playerFeatureInfo['level']);
            $list[$idx]['current_feature_attr_info'] = empty($currentCardFeatureLevelRow)?[]:['level'=>(int)$currentCardFeatureLevelRow['level'],'add_attr'=>(int)$currentCardFeatureLevelRow['add_buff_attr']];

            //获取星级等级服加的属性buff
            $currentCardFeatureQualityStageLevelRow = Static_Data::getCardFeatureQualityStageLevelRow($featureRow['quality'], (int)$playerFeatureInfo['stage_level']);
            $list[$idx]['current_feature_stage_info'] = empty($currentCardFeatureQualityStageLevelRow)?[]:['level'=>(int)$currentCardFeatureQualityStageLevelRow['level'],'add_attr'=>(int)$currentCardFeatureQualityStageLevelRow['add_buff_attr'],'max_luck'=>(int)$currentCardFeatureQualityStageLevelRow['max_luck']];
        }

        return array_values($list);
    }


    /**
     * [showMaxLevelInfo 特性最大等级信息]
     * @param $playerCardId
     * @param $pos
     * @Time: 2026/3/30   17:03
     */
    public function showMaxLevelInfo($playerCardId, $pos){
        $playerCardsInfo = [];
        $this->getPlayerCardsInfo($playerCardId, $playerCardsInfo);

        //获取我的特性
        $playerFeatureInfo = $this->redis->getPlayerFeatureInfo($playerCardId, $pos, ['feature_id','feature_attr_ids','swallow_time']);
        $featureId = (int)$playerFeatureInfo['feature_id'];
        if(empty($featureId) || !empty($playerFeatureInfo['swallow_time'])){
            E(Constant_Status::CARD_FEATURE_NOT_EXIST);
        }
        //获取特性卡信息
        $featureRow = Static_Data::getCardFeatureRow($featureId);
        if(empty($featureRow)){
            E(Constant_Status::CARD_FEATURE_NOT_EXIST);
        }

        //获取初始属性buff
        $defaultFeatureAttrInfo = [];
        if(!empty($playerFeatureInfo['feature_attr_ids'])){
            $featureAttrIds = json_decode($playerFeatureInfo['feature_attr_ids'], true);
            $buffIds = [];
            foreach ($featureAttrIds as $featureAttrId){
                $cardFeatureAttrRow = Static_Data::getCardFeatureAttrRow($featureAttrId);
                if(!empty($cardFeatureAttrRow['buff_id'])){
                    $buffIds[] = $cardFeatureAttrRow['buff_id'];
                }
            }
            $defaultFeatureAttrInfo = ['buff_id'=>$buffIds];
        }

        $cardFeatureLevelMaxRow = Static_Data::getCardFeatureLevelMaxRow($featureRow['quality']);

        $cardFeatureQualityStageMaxRow = Static_Data::getCardFeatureQualityStageMaxRow($featureRow['quality']);
        $featureMatchBuffInfo = Static_Data::getCardFeatureMatchBuffRow($featureRow['match_buff'], (int)$cardFeatureQualityStageMaxRow['level']);
        return [
            'feature_info' => $featureRow,
            'max_feature_level_info' => $cardFeatureLevelMaxRow,
            'max_feature_stage_info' => $cardFeatureQualityStageMaxRow,
            'feature_match_buff_info' => $featureMatchBuffInfo,
            'default_feature_attr_info' => $defaultFeatureAttrInfo
        ];

    }

    /**
     * [showLevelInfo 特性升级对比]
     * @param $playerCardId
     * @Time: 2026/3/30   17:03
     */
    public function showLevelInfo($playerCardId, $pos){
        $playerCardsInfo = [];
        $this->getPlayerCardsInfo($playerCardId, $playerCardsInfo);

        $response = [
            'feature_info' => [],//特性卡信息
            'default_feature_attr_info' => ['buff_id'=>[]],//初始属性buff
            'current_feature_match_buff_info' => [],//初始比赛效果信息
            'current_feature_attr_info' => [],//等级属性buff
            'next_feature_attr_info' => [],//等级属性buff，为空时最大级
            'current_feature_stage_info' => [],//星级属性buff
            'next_feature_stage_info' => [],//星级属性buff，为空时最大级
            'cost' => [],//升级消耗
            'reset_reward_list' => [],//重置等级饭还资源信息
        ];
        //获取我的特性
        $playerFeatureInfo = $this->redis->getPlayerFeatureInfo($playerCardId, $pos, ['feature_id','feature_attr_ids','level','stage_level','swallow_time']);
        $featureId = (int)$playerFeatureInfo['feature_id'];
        if(empty($featureId) || !empty($playerFeatureInfo['swallow_time'])){
            E(Constant_Status::CARD_FEATURE_NOT_EXIST);
        }
        //获取特性卡信息
        $featureRow = Static_Data::getCardFeatureRow($featureId);
        if(empty($featureRow)){
            E(Constant_Status::CARD_FEATURE_NOT_EXIST);
        }

        $response['level'] = (int)$playerFeatureInfo['level'];
        $response['stage_level'] = (int)$playerFeatureInfo['stage_level'];

        $response['feature_info'] = $featureRow;
        //获取初始属性buff
        if(!empty($playerFeatureInfo['feature_attr_ids'])){
            $featureAttrIds = json_decode($playerFeatureInfo['feature_attr_ids'], true);
            $buffIds = [];
            foreach ($featureAttrIds as $featureAttrId){
                $cardFeatureAttrRow = Static_Data::getCardFeatureAttrRow($featureAttrId);
                if(!empty($cardFeatureAttrRow['buff_id'])){
                    $buffIds[] = $cardFeatureAttrRow['buff_id'];
                }
            }
            $response['default_feature_attr_info'] = ['buff_id'=>$buffIds];
        }

        //卡牌特性的比赛buff
        $response['current_feature_match_buff_info'] = Static_Data::getCardFeatureMatchBuffRow($featureRow['match_buff'], (int)$playerFeatureInfo['stage_level']);

        //获取等级服加的属性buff
        $currentCardFeatureLevelRow = Static_Data::getCardFeatureLevelRow($featureRow['quality'], (int)$playerFeatureInfo['level']);
        $response['current_feature_attr_info'] = empty($currentCardFeatureLevelRow)?[]:['level'=>(int)$currentCardFeatureLevelRow['level'],'add_attr'=>(int)$currentCardFeatureLevelRow['add_buff_attr']];
        $nextCardFeatureLevelRow = Static_Data::getCardFeatureLevelRow($featureRow['quality'], (int)$playerFeatureInfo['level']+1);
        $response['next_feature_attr_info'] = empty($nextCardFeatureLevelRow)?[]:['level'=>(int)$nextCardFeatureLevelRow['level'],'add_attr'=>(int)$nextCardFeatureLevelRow['add_buff_attr']];

        //获取星级等级服加的属性buff
        $currentCardFeatureQualityStageLevelRow = Static_Data::getCardFeatureQualityStageLevelRow($featureRow['quality'], (int)$playerFeatureInfo['stage_level']);
        $response['current_feature_stage_info'] = empty($currentCardFeatureQualityStageLevelRow)?[]:['level'=>(int)$currentCardFeatureQualityStageLevelRow['level'],'add_attr'=>(int)$currentCardFeatureQualityStageLevelRow['add_buff_attr'],'max_luck'=>(int)$currentCardFeatureQualityStageLevelRow['max_luck']];
        $nextCardFeatureQualityStageLevelRow = Static_Data::getCardFeatureQualityStageLevelRow($featureRow['quality'], (int)$playerFeatureInfo['stage_level']+1);
        $response['next_feature_stage_info'] = empty($nextCardFeatureQualityStageLevelRow)?[]:['level'=>(int)$nextCardFeatureQualityStageLevelRow['level'],'add_attr'=>(int)$nextCardFeatureQualityStageLevelRow['add_buff_attr'], 'max_luck'=>(int)$nextCardFeatureQualityStageLevelRow['max_luck'],'feature_rate'=>$nextCardFeatureQualityStageLevelRow['feature_rate']];

        //消耗
        $response['cost'] = !empty($nextCardFeatureLevelRow['cost']) ? tt_get_view_rewards(json_decode($nextCardFeatureLevelRow['cost'], true)) : [];

        //重置等级饭还资源数量
        $conf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FEATURE, true);
        $resetRate = $conf['reset_level_rate']??0;
        $resetCost = $conf['reset_level_cost']??[[]];
        $rewardList = [];
        if(!empty($resetRate)){
            $featureRow = Static_Data::getCardFeatureRow($playerFeatureInfo['feature_id']);
            for($level=$playerFeatureInfo['level']; $level>=1; $level--){
                $featureLevelRow = Static_Data::getCardFeatureLevelRow($featureRow['quality'], $level);
                if(!empty($featureLevelRow['cost'])){
                    $cost = json_decode($featureLevelRow['cost'], true);
                    $tmpCost = [];
                    foreach ($cost as $costInfo){
                        list($type, $itemId, $num) = $costInfo;
                        $resetNum = (int)($num * $resetRate);
                        $tmpCost[] = [$type, $itemId, $resetNum];
                    }
                    $rewardList[] = $tmpCost;
                }
            }
        }
        $response['reset_reward_list'] = tt_view_total_rewards($rewardList);
        $response['reset_level_cost'] = tt_get_view_rewards($resetCost);
        return $response;
    }

    /*
     * 特性卡属性升级
     */
    public function levelUp($playerCardId, $pos){
        $playerCardsInfo = [];
        $this->getPlayerCardsInfo($playerCardId, $playerCardsInfo);

        //获取我的特性
        $playerFeatureInfo = $this->redis->getPlayerFeatureInfo($playerCardId, $pos, ['feature_id','feature_attr_id','level','swallow_time']);
        $featureId = (int)$playerFeatureInfo['feature_id'];
        if(empty($featureId) || !empty($playerFeatureInfo['swallow_time'])){
            E(Constant_Status::CARD_FEATURE_NOT_EXIST);
        }
        //获取特性卡信息
        $featureRow = Static_Data::getCardFeatureRow($featureId);
        if(empty($featureRow)){
            E(Constant_Status::CARD_FEATURE_NOT_EXIST);
        }

        //获取等级服加的属性buff
        $nextCardFeatureQualityLevelRow = Static_Data::getCardFeatureLevelRow($featureRow['quality'], (int)$playerFeatureInfo['level']+1);
        if(empty($nextCardFeatureQualityLevelRow)){
            E(Constant_Status::CARD_FEATURE_ATTR_LEVEL_MAX);
        }

        //保存升级信息
        $this->redis->incrPlayerFeature($playerCardId, $pos, 'level');

        //更新玩家卡牌战力
        Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($playerCardId));

        //扣资源
        $exchange = [];
        $exchangeResult = [];
        $cost = !empty($nextCardFeatureQualityLevelRow['cost']) ? json_decode($nextCardFeatureQualityLevelRow['cost'], true) : [];
        tt_cost_to_exchange($cost, $exchange);
        if(!empty($exchange)){
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        return [
            'exchange' => $exchangeResult
        ];
    }

    /**
     * [showStageLevel 特性卡属性融合信息]
     * @param $playerCardId
     * @param $pos
     * @Time: 2026/3/30   20:02
     */
    public function showStageLevel($playerCardId, $pos){
        $playerCardsInfo = [];
        $this->getPlayerCardsInfo($playerCardId, $playerCardsInfo);

        $response = [
            'feature_info' => [],//特性卡信息
            'default_feature_attr_info' => ['buff_id'=>[]],//初始属性buff
            'current_feature_match_buff_info' => [],//当前比赛效果buff
            'next_feature_match_buff_info' => [],//下一级比赛效果buff
            'cost' => [],//升级消耗
            'cost_card_num' => 0,
            'current_feature_stage_info' => [],
            'next_feature_stage_info' => [],
            'current_feature_attr_info' => [],
            'next_feature_attr_info' => [],

            'reset_reward_list' => [],//重置等级饭还资源信息
        ];
        //获取我的特性，槽位没有安装特性的不允许
        $playerFeatureInfo = $this->redis->getPlayerFeatureInfo($playerCardId, $pos, ['feature_id','level','stage_level','luck','feature_attr_ids','swallow_time']);
        $featureId = (int)$playerFeatureInfo['feature_id'];
        if(empty($featureId) || !empty($playerFeatureInfo['swallow_time'])){
            E(Constant_Status::CARD_FEATURE_NOT_EXIST);
        }
        //获取特性卡信息
        $featureRow = Static_Data::getCardFeatureRow($featureId);
        if(empty($featureRow)){
            E(Constant_Status::CARD_FEATURE_NOT_EXIST);
        }
        $response['level'] = (int)$playerFeatureInfo['level'];
        $response['stage_level'] = (int)$playerFeatureInfo['stage_level'];
        $playerLuck = (int)$playerFeatureInfo['luck'];
        $response['feature_info'] = $featureRow;

        //卡牌特性的比赛buff
        $response['current_feature_match_buff_info'] = Static_Data::getCardFeatureMatchBuffRow($featureRow['match_buff'], (int)$playerFeatureInfo['stage_level']);
        $response['next_feature_match_buff_info'] = Static_Data::getCardFeatureMatchBuffRow($featureRow['match_buff'], (int)$playerFeatureInfo['stage_level']+1);

        //获取初始属性buff
        if(!empty($playerFeatureInfo['feature_attr_ids'])){
            $featureAttrIds = json_decode($playerFeatureInfo['feature_attr_ids'], true);
            $buffIds = [];
            foreach ($featureAttrIds as $featureAttrId){
                $cardFeatureAttrRow = Static_Data::getCardFeatureAttrRow($featureAttrId);
                if(!empty($cardFeatureAttrRow['buff_id'])){
                    $buffIds[] = $cardFeatureAttrRow['buff_id'];
                }
            }
            $response['default_feature_attr_info'] = ['buff_id'=>$buffIds];
        }

        //获取等级服加的属性buff
        $currentCardFeatureLevelRow = Static_Data::getCardFeatureLevelRow($featureRow['quality'], (int)$playerFeatureInfo['level']);
        $response['current_feature_attr_info'] = empty($currentCardFeatureLevelRow)?[]:['level'=>(int)$currentCardFeatureLevelRow['level'],'add_attr'=>(int)$currentCardFeatureLevelRow['add_buff_attr']];
        $nextCardFeatureLevelRow = Static_Data::getCardFeatureLevelRow($featureRow['quality'], (int)$playerFeatureInfo['level']+1);
        $response['next_feature_attr_info'] = empty($nextCardFeatureLevelRow)?[]:['level'=>(int)$nextCardFeatureLevelRow['level'],'add_attr'=>(int)$nextCardFeatureLevelRow['add_buff_attr']];


        //获取星级等级服加的属性buff
        $currentCardFeatureQualityStageLevelRow = Static_Data::getCardFeatureQualityStageLevelRow($featureRow['quality'], (int)$playerFeatureInfo['stage_level']);
        $response['current_feature_stage_info'] = empty($currentCardFeatureQualityStageLevelRow)?[]:['level'=>(int)$currentCardFeatureQualityStageLevelRow['level'],'add_attr'=>(int)$currentCardFeatureQualityStageLevelRow['add_buff_attr'],'max_luck'=>(int)$currentCardFeatureQualityStageLevelRow['max_luck']];
        $nextCardFeatureQualityStageLevelRow = Static_Data::getCardFeatureQualityStageLevelRow($featureRow['quality'], (int)$playerFeatureInfo['stage_level']+1);
        if(!empty($nextCardFeatureQualityStageLevelRow)){
            $response['next_feature_stage_info'] = empty($nextCardFeatureQualityStageLevelRow)?[]:['level'=>(int)$nextCardFeatureQualityStageLevelRow['level'],'add_attr'=>(int)$nextCardFeatureQualityStageLevelRow['add_buff_attr'], 'max_luck'=>(int)$nextCardFeatureQualityStageLevelRow['max_luck'],'feature_rate'=>$nextCardFeatureQualityStageLevelRow['feature_rate']];
            if($playerLuck > $nextCardFeatureQualityStageLevelRow['max_luck']){
                $playerLuck = $nextCardFeatureQualityStageLevelRow['max_luck'];
            }
            //消耗
            $response['cost'] = !empty($nextCardFeatureQualityStageLevelRow['cost']) ? tt_get_view_rewards(json_decode($nextCardFeatureQualityStageLevelRow['cost'], true)) : [];
            $response['cost_card_num'] = (int)$nextCardFeatureQualityStageLevelRow['cost_card_num']??0;//消耗同品质特性卡数量
        }
        $response['luck'] = $playerLuck;

        //成功率
        $conf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FEATURE, true);
        $stageLevelRate = $conf['stage_level_rate']??[];
        if(empty($stageLevelRate)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $featureQualityRow = Static_Data::getCardFeatureQualityRow($featureRow['quality']);
        $response['quality_stage_rate'] = $featureQualityRow['stage_rate']??0;

        //重置等级饭还资源数量
        $resetRate = $conf['reset_level_rate']??0;
        $resetCost = $conf['reset_level_cost']??[[]];
        $rewardList = [];
        if(!empty($resetRate)){
            $featureRow = Static_Data::getCardFeatureRow($playerFeatureInfo['feature_id']);
            for($level=$playerFeatureInfo['level']; $level>=1; $level--){
                $featureLevelRow = Static_Data::getCardFeatureLevelRow($featureRow['quality'], $level);
                if(!empty($featureLevelRow['cost'])){
                    $cost = json_decode($featureLevelRow['cost'], true);
                    $tmpCost = [];
                    foreach ($cost as $costInfo){
                        list($type, $itemId, $num) = $costInfo;
                        $resetNum = (int)($num * $resetRate);
                        $tmpCost[] = [$type, $itemId, $resetNum];
                    }
                    $rewardList[] = $tmpCost;
                }
            }
        }
        $response['reset_reward_list'] = tt_view_total_rewards($rewardList);
        $response['reset_level_cost'] = tt_get_view_rewards($resetCost);
        return $response;
    }

    /**
     * [stageLevelUp 特性卡属性升星]
     * @param $playerCardId
     * @param $playerSwallowIds [20001,20005,20006]  玩家卡牌ID,玩家卡牌不可能重复多个,by刘宦卿 不能用碎片升星
     * @param $playerSwallowItemIds {"102555":2} 道具ID=>数量
     * @param $pos
     * @return array
     * @throws Exception
     * @Time: 2026/3/30   20:36
     */
    public function stageLevelUp($playerCardId, $playerSwallowIds, $playerSwallowItemIds, $pos){
        $this->addLock();

        $now = tt_time();
        $costCardNum = count($playerSwallowIds);
        if ($costCardNum != count(array_unique($playerSwallowIds))) {
            E(Constant_Status::PARAM_ERROR);
        }

        //主卡
        $playerCardsInfo = [];
        $staticMainCardRow = $this->getPlayerCardsInfo($playerCardId, $playerCardsInfo);

        //获取我的特性
        $playerFeatureInfo = $this->redis->getPlayerFeatureInfo($playerCardId, $pos, ['feature_id','stage_level','luck', 'swallow_time']);
        $featureId = (int)$playerFeatureInfo['feature_id'];
        $playerFeatureInfo['stage_level'] = (int)$playerFeatureInfo['stage_level'];
        $playerFeatureInfo['luck'] = (int)$playerFeatureInfo['luck'];
        if(empty($featureId) || !empty($playerFeatureInfo['swallow_time'])){
            E(Constant_Status::CARD_FEATURE_NOT_EXIST);
        }
        //获取特性卡信息
        $featureRow = Static_Data::getCardFeatureRow($featureId);
        if(empty($featureRow)){
            E(Constant_Status::CARD_FEATURE_NOT_EXIST);
        }
        $featureQualityRow = Static_Data::getCardFeatureQualityRow($featureRow['quality']);
        //获取特性卡的等级buff
        $featureLevelRow = Static_Data::getCardFeatureLevelRow($featureRow['quality'], $playerFeatureInfo['stage_level']+1);
        if(empty($featureLevelRow)){
            E(Constant_Status::CARD_FEATURE_ATTR_LEVEL_MAX);
        }

        //获取星级附加的属性buff
        $nextCardFeatureQualityStageLevelRow = Static_Data::getCardFeatureQualityStageLevelRow($featureRow['quality'], (int)$playerFeatureInfo['stage_level']+1);
        if(empty($nextCardFeatureQualityStageLevelRow)){
            E(Constant_Status::CARD_FEATURE_ATTR_LEVEL_MAX);
        }

        $exchange = [];
        $costCardNum = 0;
        $addLuck = 0;
        $stageRate = 0;//成功率
        $stageItemRate = 0;//用道具的成功率
        if(!empty($playerSwallowIds)){//吃卡牌
            list(, $playerSwallowCardsList) = $this->pipeGetPlayerCardsList($playerSwallowIds);
            foreach ($playerSwallowCardsList as $idx => $playerSwallowCardsInfo){
                $playerSwallowId = $playerSwallowIds[$idx];
                //卡牌能否被吃
                $this->checkCardSwallow($playerSwallowId, $playerSwallowCardsInfo);
                //特性卡能否被吃
                $swallowFeatureId = $this->featureCardCanSwallow($playerFeatureInfo, $staticMainCardRow, $playerSwallowId, 'stage_level');
                //查幸运值
                $swallowFeatureRow = Static_Data::getCardFeatureRow($swallowFeatureId);
                $featureQualityRow = Static_Data::getCardFeatureQualityRow($swallowFeatureRow['quality']);
                $stageRate += $featureQualityRow['stage_rate'];

                //销毁被吃的卡
                M('User_Cards')->deletePlayerCardsInfo($playerSwallowId, array(
                    'state'        => 0,
                    'swallow_time' => $now,
                    'swallow_id'   => $playerCardId,
                    'swallow_type' => Model_User_Cards::SWALLOW_TYPE_FEATURE_STAGE,
                ));
                $this->redis->savePlayerFeature($playerCardId, $pos, ['swallow_time'=>0], $this->playerExpireTime);
                $costCardNum ++;
                $addLuck += (int)$featureQualityRow['luck'];
            }
        }
        if(!empty($playerSwallowItemIds)) {//吃道具
            foreach ($playerSwallowItemIds as $itemId => $num) {
                $itemRow = Static_Data::getItemInfo($itemId);
                if(empty($itemRow['args'])){
                    E(Constant_Status::CONFIG_ERROR);
                }
                $stageItemRate += (double)$itemRow['args'];
                tt_cost_to_exchange([[Constant_Param::AWARD_TYPE_ITEM, $itemId, $num]], $exchange);
            }
            $costCardNum += count($playerSwallowItemIds);
        }
        if($nextCardFeatureQualityStageLevelRow['cost_card_num'] < $costCardNum || empty($costCardNum)){//数量不对
            E(Constant_Status::CARD_FEATURE_STAGE_LEVEL_UP);
        }
        $levelUpSuccess = 0;
        if($playerFeatureInfo['luck'] >= $nextCardFeatureQualityStageLevelRow['max_luck']) {//幸运值超过上限,直接成功by刘，下一次成功
            $levelUpSuccess = 1;
            //保存升级信息
            $this->redis->incrPlayerFeature($playerCardId, $pos, 'stage_level');
            $this->redis->savePlayerFeature($playerCardId, $pos, ['luck'=>0], $this->playerExpireTime);
        }else{
            $rate = $stageRate * $nextCardFeatureQualityStageLevelRow['feature_rate'] + $stageItemRate;
            if($rate > $nextCardFeatureQualityStageLevelRow['feature_rate_max']){//上限
                $rate = $nextCardFeatureQualityStageLevelRow['feature_rate_max'];
            }
            if($rate >=1){
                $rate = 1;
            }
            $rand = mt_rand() / mt_getrandmax();
            if($rate >= $rand){//升星成功
                $levelUpSuccess = 1;
                //保存升级信息
                $this->redis->incrPlayerFeature($playerCardId, $pos, 'stage_level');
                $this->redis->savePlayerFeature($playerCardId, $pos, ['luck'=>0], $this->playerExpireTime);
            }else{
                //增加幸运值
                $this->redis->incrPlayerFeature($playerCardId, $pos, 'luck', $addLuck);
            }
        }
        //扣资源
        $exchangeResult = [];
        $cost = !empty($nextCardFeatureQualityStageLevelRow['cost']) ? json_decode($nextCardFeatureQualityStageLevelRow['cost'], true) : [];
        tt_cost_to_exchange($cost, $exchange);
        if(!empty($exchange)){
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        //更新玩家卡牌战力
        Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($playerCardId));
        return [
            'exchange' => $exchangeResult,
            'level_up_success' => $levelUpSuccess,//是否升级成功
        ];
    }

    /**
     * [resetLevel 重置等级]
     * @param $playerCardId
     * @param $pos
     * @Time: 2026/4/1   16:31
     */
    public function resetLevel($playerCardId, $pos){
        $this->addLock();

        $playerCardInfo = [];
        $this->getPlayerCardsInfo($playerCardId, $playerCardInfo);

        $playerFeatureInfo = $this->redis->getPlayerFeatureInfo($playerCardId, $pos, ['feature_id', 'level', 'swallow_time']);
        if(!empty($playerFeatureInfo['swallow_time'])){
            E(Constant_Status::CARD_NOT_EXISTS);
        }
        if(empty($playerFeatureInfo['feature_id']) || empty($playerFeatureInfo['level'])){//没有特性或没有培养过
            E(Constant_Status::CARD_FEATURE_SLOT_LEVEL_EXIST);
        }

        //计算需要返还的资源
        $exchange = [];
        $conf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FEATURE, true);
        $resetRate = $conf['reset_level_rate']??0;
        $resetCost = $conf['reset_level_cost']??[[]];
        if(!empty($resetRate)){
            $featureRow = Static_Data::getCardFeatureRow($playerFeatureInfo['feature_id']);
            for($level=$playerFeatureInfo['level']; $level>=1; $level--){
                $featureLevelRow = Static_Data::getCardFeatureLevelRow($featureRow['quality'], $level);
                if(!empty($featureLevelRow['cost'])){
                    $cost = json_decode($featureLevelRow['cost'], true);
                    tt_reward_to_exchange($cost, $exchange, $resetRate);
                }
            }
        }

        //重置等级
        $this->redis->savePlayerFeature($playerCardId, $pos, ['level'=>0], $this->playerExpireTime);

        //更新玩家卡牌战力
        Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($playerCardId));

        //消耗
        $exchangeResult = [];
        tt_cost_to_exchange($resetCost, $exchange);
        if(!empty($exchange)){
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        return ['exchange'=> $exchangeResult];

    }

    /*
     * 摘取卡槽
     */
    public function pickPos($playerCardId, $pos){
        $this->addLock();

        $playerCardInfo = [];
        $this->getPlayerCardsInfo($playerCardId, $playerCardInfo);

        $playerFeatureInfo = $this->redis->getPlayerFeatureInfo($playerCardId, $pos, ['feature_id', 'feature_attr_ids','level', 'stage_level','swallow_time']);
        if(!empty($playerFeatureInfo['swallow_time'])){
            E(Constant_Status::CARD_NOT_EXISTS);
        }
        if(empty($playerFeatureInfo['feature_id'])){//没有特性
            E(Constant_Status::CARD_FEATURE_SLOT_LEVEL_EXIST);
        }

        $conf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FEATURE, true);
        if(empty($conf['pick_pos_cost'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        //消耗卡牌特性
        $this->redis->savePlayerFeature($playerCardId, $pos, ['swallow_time'=>tt_time(),'feature_id'=>0,'feature_attr_ids'=>'','level'=>0,'stage_level'=>0,'luck'=>0], $this->playerExpireTime);

        //转成特性
        $playerBagFeatureId = $this->redis->getNewCreateId();
        $this->redis->savePlayerBagFeature($playerBagFeatureId, ['player_id'=>$this->uid, 'feature_id'=>$playerFeatureInfo['feature_id'], 'feature_attr_ids'=>$playerFeatureInfo['feature_attr_ids'], 'stage_level'=>$playerFeatureInfo['stage_level']], $this->playerExpireTime);
        $this->redis->savePlayerBagFeatureList($this->uid, $playerBagFeatureId, $this->playerExpireTime);

        //消耗道具
        $exchange = [];
        $exchangeResult = [];
        tt_cost_to_exchange($conf['pick_pos_cost'], $exchange);
        if(!empty($exchange)){
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        //更新玩家卡牌战力
        Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($playerCardId));
        return [
            'exchange' => $exchangeResult,
        ];
    }


    /*
     * 获取升级+升星的十维属性
     */
    public function getTotalAttrNum($playerCardsId, &$cardInfo = array()){
        $attrList = [];
        $playerCardsInfo = Redis('Cards')->getPlayerCardsInfo($playerCardsId, ['card_id']);
        $cardRow = Static_Data::getCardInfo($playerCardsInfo['card_id']);
        if(!empty($cardRow['state']) && !empty($cardRow['feature_pos_num'])){
            $pos = (int)$cardRow['feature_pos_num'];
            $playerFeatureList = $this->redis->pipePlayerFeaturePos($playerCardsId, $pos, ['feature_id','feature_attr_ids', 'level', 'stage_level', 'swallow_time']);

            foreach ($playerFeatureList as $playerFeatureInfo){
                if(!empty($playerFeatureInfo['swallow_time'])){//已销毁
                    continue;
                }
                if(!empty($playerFeatureInfo['feature_attr_ids']) && !empty($playerFeatureInfo['feature_id'])){
                    $featureRow = Static_Data::getCardFeatureRow($playerFeatureInfo['feature_id']);
                    //升级的
                    $featureLevelRow = Static_Data::getCardFeatureLevelRow($featureRow['quality'], (int)$playerFeatureInfo['level']);
                    if(empty($featureLevelRow['add_buff_attr'])){
                        $featureLevelRow['add_buff_attr'] = 0;
                    }
                    //升星的
                    $featureStageLevelRow = Static_Data::getCardFeatureQualityStageLevelRow($featureRow['quality'], (int)$playerFeatureInfo['stage_level']);
                    if(empty($featureStageLevelRow['add_buff_attr'])){
                        $featureStageLevelRow['add_buff_attr'] = 0;
                    }

                    $featureAttrIds = json_decode($playerFeatureInfo['feature_attr_ids'], true);
                    foreach ($featureAttrIds as $featureAttrId){
                        $featureAttrRow = Static_Data::getCardFeatureAttrRow($featureAttrId);
                        if(!empty($featureAttrRow['buff_id'])){
                            $buffRow = Static_Data::getBuffInfo($featureAttrRow['buff_id']);
                            if(!empty($buffRow)){
                                foreach ($buffRow as $buffField => $buffValue){
                                    if(!in_array($buffField, array_values($this->attrList))){
                                        continue;
                                    }
                                    if (!isset($attrList[$buffField])){
                                        $attrList[$buffField] = 0;
                                    }
                                    $attrList[$buffField] += (int)$buffValue;
                                }
                            }
                        }
                    }
                    foreach ($attrList as $field => $value){
                        if(!empty($value)){
                            $attrList[$field] += (int)$featureLevelRow['add_buff_attr'] + (int)$featureStageLevelRow['add_buff_attr'];
                        }
                    }
                }
            }
        }
        if(!empty($attrList)) {
            foreach ($this->attrList as $field) {
                if(empty($attrList[$field])) {
                    continue;
                }
                $cardInfo[$field] += $attrList[$field];
            }
        }
        return ['attr_list'=>$attrList];
    }


    /*
     * 保存卡牌增加的特性
     */
    public function saveFeatureCard($playerCardId, $staticCardRow){
        $ids = [];
        $now = tt_time();
        if(!empty($staticCardRow['default_feature'])){//存在默认特性,by刘宦卿：一定配默认特性
            $featureRow = Static_Data::getCardFeatureRow($staticCardRow['default_feature']);
            if(empty($featureRow)){
                return [];
            }
            //获取品质属性
            $featureQualityRow = Static_Data::getCardFeatureQualityRow($featureRow['quality']);
            if(empty($featureQualityRow['attrs'])){
                return [];
            }
            $attrs = json_decode($featureQualityRow['attrs'], true);
            if(empty($attrs)){
                return [];
            }
            //计算属性个数
            $nums = array_keys($attrs);
            $weights = array_values($attrs);
            $idx = tt_random_by_weight($weights);
            $num = $nums[$idx];

            //获取十维
            $attrWeights = [];
            $featureAttrIds = Static_Data::getCardFeatureAttrList($featureRow['quality']);
            foreach ($featureAttrIds as $featureAttrId){
                $featureAttrRow = Static_Data::getCardFeatureAttrRow($featureAttrId);

                $attrWeights[] = $featureAttrRow['weight'];
            }
            if(empty($attrWeights)){
                return [];
            }

            for($i=1; $i<=$num; $i++){
                $idx = tt_random_by_weight($attrWeights);
                $ids[] = $featureAttrIds[$idx];
            }
            $this->redis->savePlayerFeature($playerCardId, 1, ['feature_id'=>(int)$staticCardRow['default_feature'], 'feature_attr_ids'=>json_encode($ids), 'create_time'=>$now], $this->playerExpireTime);
            //更新玩家卡牌战力
            Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($playerCardId));
        }
        return $ids;
    }


    /*
     * 获取我的卡牌信息
     */
    private function getPlayerCardsInfo($playerCardId, &$playerCardsInfo){
        $playerCardsInfo = Redis('Cards')->getPlayerCardsInfo($playerCardId, ['player_id','card_id','star','level','duty_ids','is_lock']);
        if($playerCardsInfo['player_id'] != $this->uid){
            E(Constant_Status::PLAYER_CARD_NOT_EXISTS);
        }
        $cardRow = Static_Data::getCardInfo($playerCardsInfo['card_id']);
        if(empty($cardRow['state']) || empty($cardRow['feature_pos_num'])){
            E(Constant_Status::CARD_FEATURE_POS_NOT_EXIST);
        }

        $playerCardsInfo['feature_info'] = [];
        $playerFeatureList = $this->redis->pipePlayerFeaturePos($playerCardId, $cardRow['feature_pos_num'], ['feature_id','stage_level','level','feature_attr_ids','swallow_time']);
        foreach ($playerFeatureList as $pos => $playerFeatureInfo){
            if(!empty($playerFeatureInfo['feature_id']) && empty($playerFeatureInfo['swallow_time'])){
                $playerCardsInfo['feature_info'][$pos+1] = [
                    'feature_id' => (int)$playerFeatureInfo['feature_id'],
                    'stage_level' => (int)$playerFeatureInfo['stage_level'],
                    'level' => (int)$playerFeatureInfo['level'],
                    'pos' => $pos+1,
                    'feature_attr_ids' => !empty($playerFeatureInfo['feature_attr_ids']) ? json_decode($playerFeatureInfo['feature_attr_ids'], true) : [],
                ];
            }
        }
        return $cardRow;
    }

    /*
     * 批量获取我的卡牌信息
     * @param $playerCardIds [1001,1002]
     */
    private function pipeGetPlayerCardsList($playerCardIds){
        $staticCardList = [];
        $playerCardsList = Redis('Cards')->getPlayerCardsInfos($playerCardIds, ['player_id','card_id','is_lock','star']);
        foreach ($playerCardsList as $idx => $playerCardsInfo){
            if(empty($playerCardsInfo['player_id'])){
                E(Constant_Status::CARD_NOT_EXISTS);
            }
            $playerCardId = $playerCardIds[$idx];
            if($playerCardsInfo['player_id'] != $this->uid){
                E(Constant_Status::PARAM_ERROR);
            }
            if(!empty($playerCardsInfo['swallow_time']) || !empty($playerCardsInfo['sell_time']) || !empty($playerCardsInfo['lease_state'])){
                E(Constant_Status::CARD_NOT_EXISTS);
            }
            $cardRow = Static_Data::getCardInfo($playerCardsInfo['card_id']);
            if(empty($cardRow['state']) || empty($cardRow['feature_pos_num'])){
                E(Constant_Status::CARD_FEATURE_POS_NOT_EXIST);
            }
            $staticCardList[] = $cardRow;
        }
        return [$staticCardList, $playerCardsList];
    }

    /**
     * [featureCardCanSwallow 特性卡能否被吃]
     * 1特性卡 2同卡牌品质 3适用位置 4/无升级升星  5/槽位有且仅有1个特性填充
     * @param $playerSwallowId
     * @Time: 2026/3/30   16:41
     */
    private function featureCardCanSwallow($mainPlayerFeatureInfo, $staticMainCardRow, $playerSwallowId, $module){
        //被吃的卡
        $playerSwallowCardsInfo = Redis('Cards')->getPlayerCardsInfo($playerSwallowId, ['player_id','card_id','is_lock','star']);
        if($playerSwallowCardsInfo['player_id'] != $this->uid){
            E(Constant_Status::PARAM_ERROR);
        }
        if(!empty($mainPlayerFeatureInfo['feature_id'])){
            $mainFeatureId = (int)$mainPlayerFeatureInfo['feature_id'];
        }else{
            $mainFeatureId = (int)$staticMainCardRow['default_feature'];
        }
        //特性卡
        $swallowCardRow = Static_Data::getCardInfo($playerSwallowCardsInfo['card_id']);
        if(empty($swallowCardRow['is_feature'])){//不是特性卡
            E(Constant_Status::CARD_NOT_FEATURE);
        }
        if(empty($swallowCardRow['state']) || empty($swallowCardRow['feature_pos_num'])){
            E(Constant_Status::CARD_FEATURE_POS_NOT_EXIST);
        }
        $swallowFeatureRow = Static_Data::getCardFeatureRow($swallowCardRow['default_feature']);
        $swallowFeatureQualityRow = Static_Data::getCardFeatureQualityRow($swallowFeatureRow['quality']);
        $mainMatchPos = [];
        if($module == 'stage_level'){//特性升星,需要同品质卡
            if((int)$swallowCardRow['quality'] != $staticMainCardRow['quality']){
                E(Constant_Status::PLAYER_CARD_INHERIT_QUALITY_ERROR);
            }
            $mainFeatureRow = Static_Data::getCardFeatureRow($mainFeatureId);
            if(empty($mainFeatureRow['match_pos'])){
                E(Constant_Status::CONFIG_ERROR);
            }
            $mainMatchPos = json_decode($mainFeatureRow['match_pos'], true);
            $mainFeatureQualityRow = Static_Data::getCardFeatureQualityRow($mainFeatureRow['quality']);
            $mainQuality = explode(',', $mainFeatureQualityRow['swallow_quality']);
            //特性品质可跨品质吃
            if(!in_array($swallowFeatureQualityRow['id'], $mainQuality)){
                E(Constant_Status::CARD_FEATURE_QUALITY_NOT_ENOUGH);
            }
        }else{//卡槽填充：不同品质卡填充的特性品质不同
            $cardQualitys = explode(',', $swallowFeatureQualityRow['card_qualitys']);
            if(!in_array($staticMainCardRow['quality'], $cardQualitys)){
                E(Constant_Status::CARD_FEATURE_POS_QUALITY_ERROR);
            }
        }

        $featureId = 0;
        //无升级升星
        $playerFeaturePosList = $this->redis->pipePlayerFeaturePos($playerSwallowId, $swallowCardRow['feature_pos_num'], ['feature_id', 'level', 'stage_level', 'swallow_time']);
        $featureNum = 0;
        foreach ($playerFeaturePosList as $idx => $playerFeatureInfo){
            if(!empty($playerFeatureInfo['swallow_time'])){
                E(Constant_Status::CARD_NOT_EXISTS);
            }
            if(!empty($playerFeatureInfo['feature_id'])){
                $featureId = (int)$playerFeatureInfo['feature_id'];//被吃的卡特性
                $featureRow = Static_Data::getCardFeatureRow($featureId);
                if(empty($featureRow['match_pos'])){
                    E(Constant_Status::CONFIG_ERROR);
                }
                $matchPos = json_decode($featureRow['match_pos'], true);
                switch ($module){
                    case 'slot'://卡槽填特性
                        if(!in_array($staticMainCardRow['position'], $matchPos) && !in_array($staticMainCardRow['pos_options'], $matchPos)){//被吃的卡的特性位置和主卡的球员位置不一致
                            E(Constant_Status::CARD_FEATURE_POS_ERROR);
                        }
                        break;
                    case 'stage_level'://特性升星:特性适用位置
                        if(empty(array_intersect($mainMatchPos, $matchPos))){
                            E(Constant_Status::CARD_FEATURE_POS_ERROR);
                        }
                        break;
                }

                $featureNum++;
            }

            if($featureNum > 1){//只能有一个特性
                E(Constant_Status::CARD_FEATURE_NUM_ERROR);
            }
            //已升级或升级
            if(!empty($playerFeatureInfo['level']) || !empty($playerFeatureInfo['stage_level'])){
                E(Constant_Status::CARD_FEATURE_LEVEL_ERROR);
            }
        }
        if(empty($featureId)){//被吃的卡没有特性
            E(Constant_Status::CARD_FEATURE_NOT_EXIST);
        }
        return $featureId;
    }

    /*
     * 检测卡牌能否被吃
     */
    public function checkCardSwallow($playerSwallowId, $playerSwallowCardsInfo){
        /**卡牌检测**/
        //检查阵容
        M('User_Cards')->checkSellCard([$playerSwallowId]);

        //锁定的卡牌不能转化
        if(!empty($playerSwallowCardsInfo['is_lock'])) {
            E(Constant_Status::PLAYER_CARD_IS_LOCK);
        }
        //不能吃已升星的卡牌
        if(!empty($playerSwallowCardsInfo['star'])){
            E(Constant_Status::PLAYER_CARD_IS_STAR);
        }
    }

    /*
     * 删除特性卡
     */
    public function deleteFeatureCards($playerCardId, $poss){
        $now = tt_time();
        for($pos=$poss; $pos<=1; $pos--){
            $this->redis->savePlayerFeature($playerCardId, $pos, ['swallow_time'=>$now], $this->playerExpireTime);
        }
        return true;
    }

    /*
     * 卡牌基础信息服加
     */
    public function getCardsInfo($playerCardsId, &$playerCardsInfo){
        if(empty($playerCardsInfo)){
            $playerCardsInfo = Redis('Cards')->getPlayerCardsInfo($playerCardsId, ['player_id','card_id','is_lock','star']);
        }
        $cardRow = Static_Data::getCardInfo($playerCardsInfo['card_id']);
        if(!empty($cardRow)){
            $playerCardsInfo['feature_info'] = [];
            $playerFeatureList = $this->redis->pipePlayerFeaturePos($playerCardsId, $cardRow['feature_pos_num'], ['feature_id','stage_level','level','feature_attr_ids','swallow_time']);
            foreach ($playerFeatureList as $pos => $playerFeatureInfo){
                if(!empty($playerFeatureInfo['feature_id']) && empty($playerFeatureInfo['swallow_time'])){
                    $featureRow = Static_Data::getCardFeatureRow($playerFeatureInfo['feature_id']);
                    $playerCardsInfo['feature_info'][] = [
                        'feature_id' => (int)$playerFeatureInfo['feature_id'],
                        'stage_level' => (int)$playerFeatureInfo['stage_level'],
                        'level' => (int)$playerFeatureInfo['level'],
                        'pos' => $pos+1,
                        'feature_attr_ids' => !empty($playerFeatureInfo['feature_attr_ids']) ? json_decode($playerFeatureInfo['feature_attr_ids'], true) : [],
                    ];
                }
            }
        }
    }

    /*
     * 获取特性卡的特性buff
     */
    public function getFeatureCardMatchBuff($playerCardsIds, $playerCardsList){
        $validFeatureBuff = [];
        foreach ($playerCardsList as $idx => $playerCardsInfo){
            $playerCardsId = $playerCardsIds[$idx];
            $cardRow = Static_Data::getCardInfo($playerCardsInfo['card_id']);
            if(!empty($cardRow['feature_pos_num'])){//存在特性槽位
                $playerFeatureList = $this->redis->pipePlayerFeaturePos($playerCardsId, $cardRow['feature_pos_num'], ['feature_id','stage_level','swallow_time']);
                foreach ($playerFeatureList as $playerFeatureInfo){
                    if(!empty($playerFeatureInfo['feature_id']) && empty($playerFeatureInfo['swallow_time'])){
                        $featureRow = Static_Data::getCardFeatureRow($playerFeatureInfo['feature_id']);
                        if(!empty($featureRow['match_buff'])){
                            $matchBuffRow = Static_Data::getCardFeatureMatchBuffRow($featureRow['match_buff'], $playerFeatureInfo['stage_level']);
                            $rand = mt_rand() / mt_getrandmax();
                            if(!empty($matchBuffRow['buff_ids']) && $matchBuffRow['rate'] >= $rand){//成功
                                $validFeatureBuff[$playerCardsId][] = explode(',', $matchBuffRow['buff_ids']);
                            }
                        }
                    }
                }

            }
        }
        return $validFeatureBuff;
    }

    /*
     * 获取特性卡的特性buff
     *
     */
    public function getLineupFeatureCardMatchBuff(&$lineups, $fightType){
        $featureMatchBuff = [];
        foreach ($lineups as $idx => $lineup) {
            $cardsList = [];
            if($lineup['player_id']){
                $lineupId = $lineup['object_id'];
                $lineup['fight_type'] = $fightType;
                $lineupInfo = Redis('Lineup')->getLineupInfo($lineupId, ['type']);
                $maxPos = M('User_Lineup')->getMaxPos($lineupInfo['type']);
                $poss = [];
                for ($pos = 1; $pos <= $maxPos; $pos++){
                    $poss[] = $pos;
                }
                $lineupCardsInfos = Redis('Lineup')->getLineupCardsInfos($lineupId, $poss, ['cards_id']);
                $posIndex = 0;
                foreach ($lineupCardsInfos as $lineupCardsInfo) {
                    $posIndex ++;
                    if (!empty($lineupCardsInfo['cards_id'])) {
                        //战斗位置1-10
                        $lineupCardsInfo['fight_pos_index'] = $posIndex;
                        $cardsList[$lineupCardsInfo['cards_id']] = $lineupCardsInfo;
                    }
                }
                $playerCardsIds = array_keys($cardsList);
                $playerCardsList = Redis('Cards')->getPlayerCardsInfos($playerCardsIds, ['card_id']);
                foreach ($playerCardsList as $cidx => $playerCardsInfo){
                    $playerCardsId = $playerCardsIds[$cidx];
                    $cardRow = Static_Data::getCardInfo($playerCardsInfo['card_id']);
                    if(!empty($cardRow['feature_pos_num'])){//存在特性槽位
                        $playerFeatureList = $this->redis->pipePlayerFeaturePos($playerCardsId, $cardRow['feature_pos_num'], ['feature_id','stage_level','swallow_time']);
                        foreach ($playerFeatureList as $pos => $playerFeatureInfo){
                            if(!empty($playerFeatureInfo['feature_id']) && empty($playerFeatureInfo['swallow_time'])){
                                $featureRow = Static_Data::getCardFeatureRow((int)$playerFeatureInfo['feature_id']);
                                if(!empty($featureRow['match_buff'])){
                                    $matchBuffRow = Static_Data::getCardFeatureMatchBuffRow($featureRow['match_buff'], (int)$playerFeatureInfo['stage_level']);
                                    $rand = mt_rand() / mt_getrandmax();
                                    if(!empty($matchBuffRow['buff_ids']) && $matchBuffRow['rate'] >= $rand){//成功
                                        $featureMatchBuff[$idx][$playerCardsId][$pos+1] = explode(',', $matchBuffRow['buff_ids']);
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
        return $featureMatchBuff;
    }

    /**
     * [recycleFeature 回收背包特性]
     * @param $playerBagFeatureIds [10011,100002]
     * @Time: 2026/6/9   13:55
     */
    public function recycleFeature($playerBagFeatureIds){
        $playerBagFeatureIds = array_unique($playerBagFeatureIds);
        $playerBagFeatureList = $this->redis->pipePlayerBagFeatureList($playerBagFeatureIds, ['player_id', 'swallow_time', 'stage_level', 'feature_id']);
        $count = 0;
        $qualitys = [];
        foreach ($playerBagFeatureList as $idx => $playerBagFeatureInfo){
            if($playerBagFeatureInfo['player_id'] != $this->uid || !empty($playerBagFeatureInfo['swallow_time'])){
                continue;
            }
            $count ++;
            $featureRow = Static_Data::getCardFeatureRow($playerBagFeatureInfo['feature_id']);
            $qualitys[] = ['quality'=>$featureRow['quality'], 'stage_level'=>(int)$playerBagFeatureInfo['stage_level']];
        }
        if(empty($count)){
            E(Constant_Status::CARD_FEATURE_BAG_NOT_EXIST);
        }

        $exchange = [];
        $exchangeResult = [];
        foreach ($qualitys as $qualityInfo){
            $recyclerList = Static_Data::getCardRecycleListByQuality(3, $qualityInfo['quality']);
            foreach($recyclerList as $recyclerRow){
                if($qualityInfo['stage_level'] >= $recyclerRow['score_min'] && $qualityInfo['stage_level'] <= $recyclerRow['score_max']){
                    tt_reward_to_exchange($recyclerRow['rewards'], $exchange);
                }
            }
        }

        if(!empty($exchange)){
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        return [
            'exchange' => $exchangeResult
        ];
    }
}