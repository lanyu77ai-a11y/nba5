<?php
//玩家卡牌
class Model_User_Cards extends Model_User_Base {

    //卡牌吞噬类型1=升星被吃
    const SWALLOW_TYPE_STAR = 1;
    //卡牌吞噬类型2=回收
    const SWALLOW_TYPE_TRAD = 2;
    //卡牌吞噬类型3=升级被吃
    const SWALLOW_TYPE_UPGRADE = 3;
    //卡牌吞噬类型4=专职被吃
    const SWALLOW_TYPE_DUTY = 4;
    //卡牌吞噬类型6=名人堂回收
    const SWALLOW_TYPE_FAMOUS = 6;
    //球星生涯
    const SWALLOW_TYPE_STAR_CAREER = 7;
    //特性卡槽附加
    const SWALLOW_TYPE_FEATURE = 8;
    //特性卡升星
    const SWALLOW_TYPE_FEATURE_STAGE = 9;
    //特训
    const SWALLOW_TYPE_CARD_TRAING = 10;

    //生涯最大
    const CAREER_TYPE_MAX = 1;

    //生涯累计
    const CAREER_TYPE_TOTAL = 2;

    const CAREER_FIELDS = ['match_times', 'seconds', 'points', 'rebounds', 'off_rebounds', 'def_rebounds', 'assists',
        'steals', 'blocks', 'fouls', 'turnovers', 'times', 'hit_times', '3times', '3hit_times', 'free_times',
        'free_hit_times'];

    const CAREER_INCR_FIELDS = ['double2', 'double3', 'point50'];

    //球星生涯天赋类型
    const STAR_CAREER_FACTOR_TYPE = 1000;

    /**
     * 卡牌静态数据列表
     * @var array
     */
    private $tmpCardList = array();

    /**
     * 卡牌球员数据列表
     * @var array
     */
    private $tmpCardMemberList = array();

    /**
     * 星级消耗卡牌列表
     * @var array
     */
    private $tmpStarCostCardList = array();

    /**
     * 卡牌品质对应的名人堂回收配置列表
     * @var array
     */
    private $tmpCardFamousRecycleQualityList = array();

    /** @var Model_Redis_Shop $redis */
    private $redis;

    /**
     * 卡牌基础属性
     * @var string[]
     */
    const CARD_ATTR = array('card_id', 'name', 'state', 'level', 'level_exp', 'star', 'ability', 'player_id', 'is_lock',
        'aggress', 'points', 'points_dist', 'inherit_id', 'factor_list', 'duty_factor_list', 'skin_id', 'skin_time', 'duty_ids', 'train_level', 'train_attr_type', 'train_pos', 'show_quality','star_career_factor_list','star_luck','score', 'luck');

    private $baseAttr;

    /**
     * 默认阶段
     */
    const MIN_DUTY_FLOOR = 1;

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('Cards');
        $this->baseAttr = array_merge(self::CARD_ATTR, Constant_HashMap::$cardFightAttrs);
    }

    /**
     * 玩家获得新卡牌
     * @param $staticCardId
     * @param int $count:获得卡牌数量(>1的自动转换为碎片)
     * @return array
     * @throws Exception
     */
    public function addPlayerCards($staticCardId = 0, $num = 1 ,$isReturn = 0){
        $staticCard = $this->getStaticCardInfo($staticCardId);
        if(empty($staticCard)){
            E(Constant_Status::CARD_NOT_EXISTS);
        }
        $newCardsInfo = [];
        $playerCardsId = [];
        $featureAttrIds = [];
        for($i=1; $i<=$num; $i++){
            $info = $this->addPlayerCard( $staticCard, $isReturn);
            $newCardsInfo[] = $info;
            $playerCardsId[] = $info['id'] ?? 0;
            $featureAttrIds[] = $info['featureAttrIds'] ?? [];
        }
        //单张时直接取值而非数组
        if ($num == 1) {
            $playerCardsId = $playerCardsId[0] ?? 0;
            $featureAttrIds = $featureAttrIds[0] ?? [];
        }

        return [
            'card_num'         => $num,
            'player_cards_id'   => $playerCardsId,
            'feature_attr_ids'  => $featureAttrIds,
            'new_cards_info'    => $newCardsInfo
        ];
    }

    /**
     * 获取卡牌后续处理
     * @param array $cardList [staticCardId => num] 形态
     * @return void
     * @throws Exception
     */
    public function afterAddPlayerCards($cardList) {
        $nowTime = tt_time();
        foreach ($cardList as $staticCardId => $num) {
            $staticCard = $this->getStaticCardInfo($staticCardId);
            //图鉴++
            M('User_CardGroup')->addCardGroup($staticCardId, $num, 0);
            //获得指定品质卡牌
            M('Common_Tracer')->activity(array(
                Constant_Param::ACTIVITY_CARD_QUALITY_CARDS => $num,
            ), $this->uid, $nowTime, array(
                Constant_Param::ACTIVITY_CARD_QUALITY_CARDS => $staticCard['quality'],
            ));
        }
        M('User_ActivityGather')->addPlayerGatherCards($cardList, Constant_Param::COMMON_CARD_TYPE);

        //更新卡册红点
        M('User_Flag')->triggerFlag($this->uid, 'cardBook');
    }

    /**
     * 增加玩家卡牌
     * @param $staticCardId
     * @param $staticCard
     * @param $num
     * @return array
     * @throws Exception
     */
    public function addPlayerCard($staticCard,$isReturn=0){
        //记录玩家球员PID对应的卡牌数量
        $cardMemberInfo = Static_Data::getCardMemberInfo($staticCard['card_member_id']);

        //球员是否有使用中的昵称
        $usingNicknameList = $this->redis->getUsingNicknameList($this->uid, [$cardMemberInfo['template_member_id']]);
        $cardName = '';
        if ($usingNicknameList[$cardMemberInfo['template_member_id']]) {
            $staticNickname = Static_Data::getCardNickname($usingNicknameList[$cardMemberInfo['template_member_id']]);
            $cardName = $staticNickname['name'];
        }
        $nowTime = tt_time();
        //by:王云飞
        $defaultLevel = 0;
        //球星生涯
        $starStageLevel = M('User_StarCareer')->getStarStageLevel($staticCard['card_member_id']);
        
        $playerCardId = Redis('Cards')->getPlayerCardsCreateId();
        $newCardsInfo = array(
            'id' => $playerCardId,
            'player_id' => $this->uid,
            'card_id' => $staticCard['id'],
            'name' => $cardName,
            'star' => 0,
            'level' => $defaultLevel,
            'level_exp' => 0,
            'is_lock' =>0,
            'two_points' => $staticCard['two_points'],
            'three_points'=> $staticCard['three_points'],
            'assists'=> $staticCard['assists'],
            'rebounds'=> $staticCard['rebounds'],
            'steals' => $staticCard['steals'],
            'blocks'=> $staticCard['blocks'],
            'two_points_accuracy'=> $staticCard['two_points_accuracy'],
            'three_points_accuracy'=> $staticCard['three_points_accuracy'],
            'cp_defense'=> $staticCard['cp_defense'],
            'pass'=> $staticCard['pass'] ,
            'aggress'=> $staticCard['aggress'],
            'ability' => $staticCard['ability'],
            'state' => 1,
            'sell_time' => 0,
            'swallow_id' => 0,
            'swallow_time' => 0,
            'swallow_type' => 0,
            'update_time' =>0,
            'create_time' => $nowTime,
            'points'=>0,
            'points_dist'=>array(),
            'inherit_id'=>0,
            'factor_list'=>array(),
            'duty_factor_list'=>array(),
            'duty_ids' => array(),
            'lease_state'=>0,
            'train_level'=>0,
            'train_attr_type'=>0,
            'train_pos'=>0,
            'score'=> $staticCard['score'],
        );
        Redis('Cards')->setPlayerCardsInfo($playerCardId, $newCardsInfo, $this->playerExpireTime);
        Redis('Cards')->addPlayerCardList($playerCardId, $this->uid, $staticCard['id'], $this->playerExpireTime);
        Redis('Cards')->addPlayerTemplateMemberCards($this->uid, $cardMemberInfo['template_member_id'], $playerCardId, $this->playerExpireTime);
        //获得卡牌日志
        M('Common_Tracer')->trace(Model_Common_Tracer::PLAYER_CARDS_GAIN, $this->uid, 1, $playerCardId, array($staticCard['id']));
        //记录成就点数(卡牌战力)
        M('User_Achievement')->triggerAddAchievement($this->uid, Model_User_Achievement::SUBTYPE_CARD_QUALITY_ABILITY, $staticCard['quality'], 0, array('num' => $staticCard['ability']));
    
        //球星生涯需要触发战力
        if (!empty($starStageLevel)){
            //更新玩家卡牌战力
            Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($playerCardId));
        }
        //特性卡
        $featureAttrIds = [];
        if(!empty($staticCard['feature_pos_num'])){
            $featureAttrIds = M('User_Feature')->saveFeatureCard($playerCardId, $staticCard);
            $newCardsInfo['featureAttrIds'] = $featureAttrIds;
        }

        //扑克卡牌收集活动
        if(($staticCard['show_quality'] == Constant_Param::CARD_SHOW_QUALITY_GOLD_POKER || $staticCard['show_quality'] == Constant_Param::CARD_SHOW_QUALITY_PLATINUM_POKER || $staticCard['show_quality'] == Constant_Param::CARD_QUALITY_SHINE || $staticCard['show_quality'] == Constant_Param::CARD_QUALITY_PEAK  ) && !$isReturn){
            M('User_ActivityPoker')->addPokerCollectList($staticCard['id'], 1);
        }

        //球员墙红点(品质 >= 金卡)
        if(!$isReturn && $staticCard['quality'] >= Model_User_CardStore::MIN_CARD_QUALITY){
            M('User_Flag')->triggerFlag($this->uid, 'cardStore');
        }

        $playerCardGroup = Redis('CardGroup')->getPlayerCardGroupInfo($this->uid, $staticCard['id']);
        if (empty($playerCardGroup)){
            
        }

        //活动||活跃任务次数统计(指定卡牌)
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_CARD_OBTAIN => 1,
        ], $this->uid, tt_time(), array(Constant_Param::ACTIVITY_CARD_OBTAIN => $staticCard['id']), tt_monday_date_format());

        return $newCardsInfo;
    }

    /**
     * @desc 检查卡库是否达上限
     * @param int $addNum
     * @param int $playerId
     * @return array
     * @throws Exception
     */
    public function checkCardNumLimit($addNum = 0, $playerId = 0, $throwError = 1){
        if(empty($playerId)){
            $playerId = $this->uid;
        }
        $hasNum = Redis('Cards')->getPlayerCardNum($playerId);
        $maxNum = $this->getPlayerCardMaxNum($playerId);

        if(($hasNum >= $maxNum) && $throwError){
            E(Constant_Status::CARD_NUM_MAX);
        }

        if(($hasNum + $addNum > $maxNum) && $throwError){
            E(Constant_Status::CARD_NUM_MAX);
        }
        return array($hasNum, $maxNum);
    }

    /**
     * @desc 获取玩家卡库上限数量
     * @param int $playerId
     * @return int
     */
    public function getPlayerCardMaxNum($playerId = 0){
        if(empty($playerId)){
            $playerId = $this->uid;
        }
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_LIMIT_CONFIG, true);
        // 扩容数量
        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($playerId, array('add_card_limit'));
        if(empty($playerExtraInfo['add_card_limit'])){
            $playerExtraInfo['add_card_limit'] = 0;
        }
        //当前玩家卡库上限
        $maxNum = $config["user_max_num"] + $playerExtraInfo['add_card_limit'];
        return $maxNum;
    }

    /**
     * 
     * 根据卡牌获取符合质量和评分区间的回收信息
     * @param mixed $cardId
     */
    private function getCardRecycleByCard($cardId){
        $playerCardsInfo = Redis('Cards')->getPlayerCardsInfo($cardId);
        if(empty($playerCardsInfo)){
            E(Constant_Status::CARD_NOT_EXISTS);
        }
        $cardInfo = Static_Data::getCardInfo($playerCardsInfo['card_id']);
        if(empty($cardInfo)){
            E(Constant_Status::CARD_NOT_EXISTS);
        }
        $cardBaseScore = $cardInfo['score'];
        $cardQuality = $cardInfo['quality'];
        $cardRecyclerList = Static_Data::getCardRecycleListByQuality(1, $cardQuality);
        foreach($cardRecyclerList as $cardRecycler){
            if($cardBaseScore >= $cardRecycler['score_min'] && $cardBaseScore <= $cardRecycler['score_max']){
                return $cardRecycler;
            }
        }
        return [];
    }

    /**
     * @desc 获取回收信息
     * @param array $cardIds
     * @param bool $isGuessCard 是否抽卡中进行转化
     * @return array|int
     * @throws Exception
     */
    public function getCardRecyclerInfoList(Array $cardIds){
        $tradeInfoList = [];
        foreach ($cardIds as $id) {
            $cardRecycler = $this->getCardRecycleByCard($id);
            $tradeInfoList[] = $cardRecycler;
        }
        return $tradeInfoList;
    }


    /**
     * 卡牌=白板总数量
     * @param $pcId
     * @param $playerCardsInfo
     * @return int
     * @throws Exception
     */
    public function getStarTotalCostCard($pcId, $playerCardsInfo){
        $star = !empty($playerCardsInfo['star']) ? (int)$playerCardsInfo['star'] : 0;
        $staticCardInfo = $this->getStaticCardInfo($playerCardsInfo['card_id']);
        if(!isset($this->tmpStarCostCardList[$staticCardInfo['quality']][$star])) {
            $totalCostCard = 1;
            if(!empty($star)) {
                for($i = 1; $i <= $star; $i++){
                    $cpCardStar = Static_Data::getCardStarInfo($staticCardInfo['quality'], $i);
                    $totalCostCard += $cpCardStar['cost_card'] ?? 0;
                }
            }
            $this->tmpStarCostCardList[$staticCardInfo['quality']][$star] = $totalCostCard;
        }
        $totalCostCard = $this->tmpStarCostCardList[$staticCardInfo['quality']][$star];
        return $totalCostCard;
    }

    /**
     * 获取玩家卡牌列表(返回全部卡牌:没有分页，排序，筛选)
     * @return array
     * @throws Exception
     */
    public function getCardList() {
        $nowTime = tt_time();
        $result = array();
        $cardsList = Redis('Cards')->getPlayerCardsList($this->uid);
        $baseAttr = array_merge($this->baseAttr, array('lease_state', 'train_level', 'train_attr_type', 'train_pos'));
        if($cardsList) {
            $playerCards = Redis('Cards')->getPlayerCardsInfos($cardsList, $baseAttr);
            foreach ($cardsList as $k => $playerCardsId) {
                if (empty($playerCards[$k])) {
                    continue;
                }
                $playerCardsInfo = $this->viewPlayerCardAbilityAttr($playerCardsId, $playerCards[$k]);
                if (empty($playerCardsInfo)) {
                    continue;
                }
                $playerCardsInfo['star_luck'] = (int)$playerCardsInfo['star_luck'];
                //皮肤已过期，卸载
                if(!empty($playerCardsInfo['skin_id'])){
                    if($playerCardsInfo['skin_time'] > 1 && $nowTime > $playerCardsInfo['skin_time']){
                        Redis('Cards')->setPlayerCardsInfo($playerCardsId, array('skin_id'=>0, 'skin_time'=>0), $this->playerExpireTime);
                        Redis("CardSkin")->setPlayerCardSkin($this->uid, $playerCardsInfo['skin_id'], array('cards_id'=>0), $this->playerExpireTime);
                    }
                }

                $playerCardsInfo['total_cost_card_num'] = $this->getStarTotalCostCard($playerCardsId, $playerCardsInfo);
                $playerCardsInfo['lease_state'] = !empty($playerCardsInfo['lease_state'])?$playerCardsInfo['lease_state']:0;
                foreach (array('train_level', 'train_attr_type', 'train_pos') as $field){
                    $playerCardsInfo[$field] = !empty($playerCardsInfo[$field])?$playerCardsInfo[$field]:0;
                }

                //特性卡
                $playerCardsInfo['feature_info'] = [];
                $staticCard = $this->getStaticCardInfo($playerCardsInfo['card_id']);
                if(!empty($staticCard['feature_pos_num'])){//槽位的卡
                    $playerFeatureList = Redis('Feature')->pipePlayerFeaturePos($playerCardsId, $staticCard['feature_pos_num'], ['feature_id', 'level', 'stage_level', 'swallow_time', 'feature_attr_ids']);
                    foreach ($playerFeatureList as $pos => $playerFeatureInfo){
                        if(!empty($playerFeatureInfo['swallow_time'])){//被吃了
                            continue;
                        }
                        if(empty($playerFeatureInfo['feature_id'])){//无特性
                            continue;
                        }
                        $featureRow = Static_Data::getCardFeatureRow($playerFeatureInfo['feature_id']);
                        $playerCardsInfo['feature_info'][] = [
                            'pos' => $pos+1,
                            'feature_id' => (int)$playerFeatureInfo['feature_id'],
                            'level' => (int)$playerFeatureInfo['level'],
                            'stage_level' => (int)$playerFeatureInfo['stage_level'],
                            'feature_attr_ids' => empty($playerFeatureInfo['feature_attr_ids']) ? [] : json_decode($playerFeatureInfo['feature_attr_ids']),
                            'match_pos' => $featureRow['match_pos']??'[]',
                        ];
                    }
                }

                //特训等级
                M('User_CardNewTraing')->getCardInfo($playerCardsId, $playerCards[$k]);

                $result[$playerCardsId] = $playerCardsInfo;
            }
        }

        return $result;
    }

    public function getTradeInfo(){
        return [
            'trade_type'=>1,
            'total_trade_num'=>2
        ];
    }

    /**
     * @desc 卡牌回收
     * @param array     $cardIds
     * @return array|int
     * @throws Exception
     */
    public function tradeCard(Array $cardIds) {
        //加锁
        $this->addLock();

        //是否可以出售
        $this->checkSellCard($cardIds);

        //卡牌转化信息
        $tradeInfoList = $this->getCardRecyclerInfoList($cardIds);

        $nowTime = tt_time();

        //删除卡牌
        foreach ($cardIds as $playerCardsId) {
            //更新卡牌状态回收时间
            $updatePlayerCardsData = array(
                'state'        => 0,
                'sell_time'    => $nowTime,
                'swallow_type' => self::SWALLOW_TYPE_TRAD,
            );
            //卡牌失效
            $this->deletePlayerCardsInfo($playerCardsId, $updatePlayerCardsData);
        }

        $exchange = array();
        $rewards = [];
        $qualityCountMap = array();
        if (!empty($tradeInfoList)){
            foreach ($tradeInfoList as  $tradeInfo){
                //按品质汇总回收数量
                $quality = $tradeInfo['quality'];
                if (!isset($qualityCountMap[$quality])) {
                    $qualityCountMap[$quality] = 0;
                }
                $qualityCountMap[$quality] += 1;
                //合并奖励
                if (!empty($tradeInfo['rewards'])){
                    $tradeRewards = is_array($tradeInfo['rewards']) ? $tradeInfo['rewards'] : json_decode($tradeInfo['rewards'], true);
                    if (is_array($tradeRewards)){
                        $rewards = array_merge($rewards, $tradeRewards);
                    }
                }
            }
        }

        //按品质分组记录活动统计
        foreach ($qualityCountMap as $quality => $count) {
            M('Common_Tracer')->activity([
                Constant_Param::ACTIVITY_CARD_TRADE => $count,
            ], $this->uid, $nowTime, [
                Constant_Param::ACTIVITY_CARD_TRADE => $quality,
            ]);
        }

        tt_reward_to_exchange($rewards, $exchange);

        $exchangeResult = M('User_Player')->exchange($exchange);

        return ['exchange' => $exchangeResult];
    }

    /**
     * @desc 是否可被回收或出售
     * @param $cardIds
     * @param $whiteList 白单不限定
     * @return int
     * @throws Exception
     */
    public function checkSellCard($cardIds, $whiteList=[]) {
        //获取备选阵容
        $seasonSpareLineupList = M("User_Lineup")->getSeasonSpareLineupListByType();

        //是否拥有此卡牌
        foreach ($cardIds as $playerCardsId) {
            $lineupIds = Redis('Lineup')->getPlayerCardsLineupList($this->uid, $playerCardsId);
            if(!empty($lineupIds)) {
                //有备选阵容
                if (!empty($seasonSpareLineupList)){
                    $diff = array_diff($lineupIds, $seasonSpareLineupList);
                    if (count($diff) != 0) {
                        E(Constant_Status::PLAYER_CARD_IS_PLAYING);
                    }
                }else{
                    E(Constant_Status::PLAYER_CARD_IS_PLAYING);
                }
            }

            $playerCardsInfo = Redis('Cards')->getPlayerCardsInfo($playerCardsId);
            if(empty($playerCardsInfo) || empty($playerCardsInfo['state'])) {
                E(Constant_Status::PLAYER_CARD_NOT_EXISTS);
            }
            //锁定的卡牌不能转化
            if(!empty($playerCardsInfo['is_lock'])){
                E(Constant_Status::PLAYER_CARD_IS_LOCK);
            }

            if($playerCardsInfo['player_id'] != $this->uid) {
                E(Constant_Status::PLAYER_CARD_NOT_EXISTS);
            }

            //有技能的卡牌不允许出售
            $hasSkill = M('User_Skill')->checkCardsHasSkill($playerCardsId);
            if ($hasSkill){
                E(Constant_Status::PLAYER_CARD_HAS_SKILL);
            }

            //专精训练中的卡牌不能转化
            $trainEndTime = Redis("CardTrain")->getTrainTimeListById($this->uid, Constant_Param::COMMON_CARD_TYPE, $playerCardsId);
            if(!empty($trainEndTime)){
                E(Constant_Status::CARD_TRAIN_NOT_FINISH);
            }

            //特训等级不能吃
            if(!in_array('card_new_traing', $whiteList)){
                //特训等级大于0的不能消耗
                $playerTraingInfo = Redis('CardNewTraing')->getPlayerCardNewTraingInfo($playerCardsId, ['level']);
                if(!empty($playerTraingInfo['level'])){
                    E(Constant_Status::CARD_NEW_TRAING_UNSET);
                }
            }

            //潜能训练中的卡牌不能被消耗
            if(!in_array('card_training', $whiteList)){
                $trainingCardInfo = Redis('CardTraining')->getPlayerTrainingCardInfo($playerCardsId, ['total_used_count']);
                if(!empty($trainingCardInfo['total_used_count'])){
                    E(Constant_Status::CP_PLAYER_CARD_TRAINING_CANT_CONSUME);
                }
            }

            $cardRow = Static_Data::getCardInfo($playerCardsInfo['card_id']);
            if(empty($cardRow)){
                E(Constant_Status::CARD_NOT_EXISTS);
            }

            //最多存在一个特性可回收，不做特性星级验证：by 刘
            $featureCount = 0;
            $playerFeaturePosList = Redis('Feature')->pipePlayerFeaturePos($playerCardsId, $cardRow['feature_pos_num'], ['feature_id', 'level']);//$playerCardsId
            foreach ($playerFeaturePosList as $playerFeaturePosInfo){
                if(!empty($playerFeaturePosInfo['level'])){
                    E(Constant_Status::CARD_FEATURE_LEVEL_ERROR);
                }
                if(!empty($playerFeaturePosInfo['feature_id'])){
                    $featureCount ++;
                }
            }
            if($featureCount > 1){
                E(Constant_Status::CARD_FEATURE_LEVEL_ERROR);
            }
        }

        return true;
    }

    /**
     * 删除玩家卡牌信息
     * @param $playerCardsId
     * @param $updateArr
     */
    public function deletePlayerCardsInfo($playerCardsId, $updateArr){
        Redis('Cards')->setPlayerCardsInfo($playerCardsId, $updateArr, $this->playerExpireTime);
        //卡牌回收
        if(isset($updateArr['state']) && empty($updateArr['state'])){
            $playerCardInfo = Redis('Cards')->getPlayerCardsInfo($playerCardsId, array('card_id', 'season_team_id', 'skin_id', 'skin_time'));
            Redis('Cards')->delPlayerCardsInfo($playerCardsId);
            Redis('Cards')->remPlayerCardList($playerCardsId, $this->uid, $this->playerExpireTime);
            //如果有备选阵容，则对应位置卡牌清除
            M("User_Lineup")->delSeasonSpareLineupCards($playerCardsId);
            //删除玩家卡牌所在阵容列表
            Redis('Lineup')->delPlayerCardsLineupList($this->uid, $playerCardsId);
            //删除卡牌赛季比赛数据
            if($playerCardInfo['season_team_id']) {
                //只删除最后赛季的，其他自然过期
                Redis('Cards')->delCardMatchList($playerCardInfo['season_team_id'], $playerCardsId);
            }

            //记录玩家球员PID对应的卡牌数量
            $staticCard = Static_Data::getCardInfo($playerCardInfo['card_id']);
            $cardMemberInfo = Static_Data::getCardMemberInfo($staticCard['card_member_id']);
            Redis('Cards')->remPlayerTemplateMemberCards($this->uid, $cardMemberInfo['template_member_id'], $playerCardsId);

            //技能
            $playerCardsSkillInfo = Redis('Skill')->getPlayerCardsSkillInfo($playerCardsId);
            if (!empty($playerCardsSkillInfo)){
                Redis('Skill')->setPlayerCardsSkillInfo($playerCardsId, array('state' => 0), $this->playerExpireTime);
                Redis('Skill')->delPlayerCardsSkillInfo($playerCardsId);
            }

            //卡牌等级列表
            Redis('Cards')->remCardsLevelList($this->uid, $playerCardsId);

            //卡牌皮肤卸下
            if(!empty($playerCardInfo['skin_id'])){
                $playerCardSkin = Redis("CardSkin")->getPlayerCardSkin($this->uid, $playerCardInfo['skin_id']);
                if(!empty($playerCardSkin['cards_id']) && $playerCardSkin['cards_id'] == $playerCardsId){
                    Redis("CardSkin")->setPlayerCardSkin($this->uid, $playerCardInfo['skin_id'], array('cards_id'=>0), $this->playerExpireTime);
                }
                Redis('Cards')->setPlayerCardsInfo($playerCardsId, array('skin_id'=>0, 'skin_time'=>0), $this->playerExpireTime);
            }

            //卡牌专精训练
            M("User_CardTrain")->delPlayerCardsTrain($this->uid, $playerCardsId, Constant_Param::COMMON_CARD_TYPE);

            //特性卡
            if(!empty($staticCard['feature_pos_num'])){
                M('User_Feature')->deleteFeatureCards($playerCardsId, $staticCard['feature_pos_num']);
            }

            //清除球员特训（潜能）数据
            M('User_CardTraining')->resetPlayerCardTrainingData($playerCardsId);
        }
    }

    /**
     * 计算公共属性改变战力部分(不对外)
     * 玩家战力 = 自身培养属性战力 + 系统公共属性战力
     * @param $playerCardsId
     * @param $playerCardsInfo
     */
    public function getPlayerCardsInfo($playerCardsId, &$playerCardsInfo) {
        if(empty($playerCardsInfo)) {
            $playerCardsInfo = Redis('Cards')->getPlayerCardsInfo($playerCardsId, $this->baseAttr);
        }

        //技能
        M('User_Skill')->getCardsInfo($playerCardsId, $playerCardsInfo);

        //特性
        M('User_Feature')->getCardsInfo($playerCardsId, $playerCardsInfo);

        //特训等级
        M('User_CardNewTraing')->getCardInfo($playerCardsId, $playerCardsInfo);
        $playerCardsInfo['id'] = $playerCardsId;
    }

    /**
     * 展示玩家卡牌信息(所有给前端展示卡牌的地方调用该接口)
     * @param $playerCardsId
     * @param array $playerCardsInfo
     * @return array
     * @throws Exception
     */
    private function viewPlayerCardAbilityAttr($playerCardsId, $playerCardsInfo = array()) {
        $this->getPlayerCardsInfo($playerCardsId, $playerCardsInfo);
        $staticCard = $this->getStaticCardInfo($playerCardsInfo['card_id']);
        //转换经验值 =等级可转经验 + (星级对应白板卡牌数量 * 白板0星0级经验)
        $equalCardNum = $this->getStarTotalCostCard($playerCardsId, $playerCardsInfo);
        $cardLevelDetail = Static_Data::getCardQualityLevel($staticCard['quality'], $playerCardsInfo['level']);
        $zeroCardLevelDetail = Static_Data::getCardQualityLevel($staticCard['quality'], 0);
        $playerCardsInfo['level_trade_exp'] = $cardLevelDetail['trade_exp'] + (($equalCardNum -1)* $zeroCardLevelDetail['trade_exp']);
        return $playerCardsInfo;
    }

    /**
     * 检查&&获取玩家卡牌信息
     * @param $playerCardsId
     * @return mixed
     * @throws Exception
     */
    public function checkGetPlayerCard($playerCardsId) {
        $baseAttr = array_merge($this->baseAttr, array('lease_state', 'lease_player_id'));
        $playerCardInfo = Redis('Cards')->getPlayerCardsInfo($playerCardsId, $baseAttr);
        if(empty($playerCardInfo['state']) || empty($playerCardInfo['player_id']) || ($playerCardInfo['player_id'] != $this->uid)
            || empty($playerCardInfo['card_id'])){
            E(Constant_Status::PLAYER_CARD_NOT_EXISTS);
        }
        $playerCardInfo['id'] = $playerCardsId;
        $playerCardInfo['star'] = (int)$playerCardInfo['star'];
        $playerCardInfo['luck'] = (int)$playerCardInfo['luck'];
        $playerCardInfo['score'] = (int)$playerCardInfo['score'];
        M('User_CardNewTraing')->getCardInfo($playerCardsId, $playerCardInfo);
        return $playerCardInfo;
    }

    /**
     * 获取卡牌静态数据(避免重复请求缓存)
     * @param $staticCardId
     * @return mixed
     * @throws Exception
     */
    public function getStaticCardInfo($staticCardId){
        if(isset($this->tmpCardList[$staticCardId])) {
            $nowTime = tt_time();
            if($this->tmpCardList[$staticCardId]['expire_time'] <= $nowTime) {
                $this->tmpCardList[$staticCardId] = array();
            }
        }
        if (!isset($this->tmpCardList[$staticCardId]) || empty($this->tmpCardList[$staticCardId])) {
            $cardInfo = Static_Data::getCardInfo($staticCardId);
            if (!$cardInfo) {
                return [];
            }
            $this->tmpCardList[$staticCardId] = $cardInfo;
            $this->tmpCardList[$staticCardId]['expire_time'] = tt_time() + 10 * 60;
        }
        if(empty($this->tmpCardList[$staticCardId]['card_member_id'])) {
            echo 'uid=', $this->uid, ' card_id='.$staticCardId, "\n";
        }
        $cardMember = $this->getStaticCardMemberInfo($this->tmpCardList[$staticCardId]['card_member_id']);
        $this->tmpCardList[$staticCardId]['template_member_id'] = $cardMember['template_member_id'];
        return $this->tmpCardList[$staticCardId];
    }

    /**
     * 获取卡牌球员信息
     * @param $cardMemberId
     * @return mixed
     * @throws Exception
     */
    public function getStaticCardMemberInfo($cardMemberId) {
        if(!empty($this->tmpCardMemberList[$cardMemberId]['expire_time'])) {
            $nowTime = tt_time();
            if($this->tmpCardMemberList[$cardMemberId]['expire_time'] <= $nowTime || date("Ymd" , $this->tmpCardMemberList[$cardMemberId]['expire_time']) != date("Ymd")) {
                unset($this->tmpCardMemberList[$cardMemberId]);
            }
        }
        if(empty($this->tmpCardMemberList[$cardMemberId])) {
            $cardMember = Static_Data::getCardMemberInfo($cardMemberId);
            $this->tmpCardMemberList[$cardMemberId] = $cardMember;
        }
        return $this->tmpCardMemberList[$cardMemberId];
    }

    /**
     * 玩家卡牌升星
     * @param $mainCardsId 主卡
     * @param array $stuffCardIds 被吃的卡
     * @return array
     * @throws Exception
     */
    public function setStar($mainCardsId, $stuffCardIds = array()){
        $this->addLock();
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_CARD_STAR)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $nowTime = tt_time();
        $stuffCardIds = array_unique($stuffCardIds);
        if(!is_array($stuffCardIds) || in_array($mainCardsId, $stuffCardIds)){
            E(Constant_Status::PARAM_ERROR);
        }
        $mainCardInfo = $this->checkGetPlayerCard($mainCardsId);
        $mainStaticCard = $this->getStaticCardInfo($mainCardInfo['card_id']);
        if(empty($mainStaticCard['card_member_id'])){
            E(Constant_Status::CARD_NOT_EXISTS);
        }
        $staticCardMemberId = $mainStaticCard['card_member_id'];
        $cardMember = Static_Data::getCardMemberInfo($staticCardMemberId);
        if(empty($cardMember)){
            E(Constant_Status::CARD_NOT_EXISTS);
        }
        $memberCardList = Static_Data::getCardByCardMemberId($staticCardMemberId);
        if(empty($memberCardList)){
            E(Constant_Status::CARD_NOT_EXISTS);
        }

        $qualityIdMap = Static_Data::getCardQualityMap();
        //可以被吃的卡的品质
        $validQuality = [$qualityIdMap[$mainStaticCard['quality']]['pre_quality'], $mainStaticCard['quality']];
        $cardStarRow = Static_Data::getCardStarInfo($mainStaticCard['quality'], $mainCardInfo['star']);
        if(empty($cardStarRow)){
            E(Constant_Status::CARD_NOT_EXISTS);
        }
        $nextCardStarRow = Static_Data::getCardStarInfo($mainStaticCard['quality'], $mainCardInfo['star'] + 1);
        if(empty($nextCardStarRow)){
            E(Constant_Status::PLAYER_CARD_STAR_ERROR);
        }
        if(count($stuffCardIds) > $nextCardStarRow['cost_card_max_num']){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取所有阵容上的卡牌(不能被吃)
        if($stuffCardIds){
            $this->checkSellCard($stuffCardIds);
        }
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD, true);
        if(empty($config['star_max_luck'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        $starQualityRateRow = Static_Data::getCardStarQualityRate($mainStaticCard['quality'], $mainCardInfo['star'] + 1);
        $rate = 0;//成功率
        $addLuck = 0;//幸运值

        //被吃的验证
        foreach($stuffCardIds as $stuffCardId) {
            $stuffCardInfo = $this->checkGetPlayerCard($stuffCardId);
            $stuffStaticCard = $this->getStaticCardInfo($stuffCardInfo['card_id']);
            if(empty($stuffStaticCard)){
                E(Constant_Status::CARD_NOT_EXISTS);
            }
            //材料品质不符合
            if(!in_array($stuffStaticCard['quality'], $validQuality)){
                E(Constant_Status::PLAYER_CARD_INHERIT_QUALITY_ERROR);
            }
            //删除玩家卡牌(被吞噬的卡牌需要从阵容中删除)
            $this->deletePlayerCardsInfo($stuffCardId, array(
                'state'        => 0,
                'swallow_time' => $nowTime,
                'swallow_id'   => $mainCardsId,
                'swallow_type' => self::SWALLOW_TYPE_STAR,
            ));
            //计算被吃的卡给的成功率
            if($stuffStaticCard['quality'] == $mainStaticCard['quality']){//同成功率
                $rate += $starQualityRateRow['quality_rate'] * ($stuffCardInfo['star']+1);
                $addLuck += (int)$starQualityRateRow['luck'];
            }else{//上一品质成功率
                $rate += $starQualityRateRow['pre_quality_rate'] * ($stuffCardInfo['star']+1);
                $addLuck += (int)$starQualityRateRow['pre_luck'];
            }
        }
        $rand = mt_rand() / mt_getrandmax();
        $isSuccess = 0;
        if(($mainCardInfo['luck']+$addLuck) >= $config['star_max_luck'] || $rate >= $rand){//升星成功
            $isSuccess = 1;
            //星级+1
            $this->redis->incrPlayerCards($mainCardsId, 1, 'star', $this->playerExpireTime);
            $this->redis->setPlayerCardsInfo($mainCardsId, array('star_luck' => 0, 'update_time' => $nowTime), $this->playerExpireTime);
        }else{
            $this->redis->incrPlayerCards($mainCardsId, $addLuck, 'star_luck', $this->playerExpireTime);
        }

        //更新玩家卡牌战力
        Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($mainCardsId));

        //更新玩家羁绊
        $lineupIds = Redis('Lineup')->getPlayerCardsLineupList($this->uid, $mainCardsId);
        if(!empty($lineupIds)) {
            foreach ($lineupIds as $lineupId) {
                M('User_PlayerYoke')->triggerSetPlayerYoke($this->uid, $lineupId);
            }
        }

        //扣资源
        $exchange = [];
        $exchangeResult = [];
        tt_cost_to_exchange($nextCardStarRow['cost'], $exchange);
        if(!empty($exchange)){
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        //日志库记录卡牌升星
        M('Common_Tracer')->trace(Model_Common_Tracer::CARD_ADD_STAR , $this->uid, 0, $mainCardsId, $stuffCardIds);
        //记录成就点数(升星)
        M('User_Achievement')->triggerAddAchievement($this->uid, Model_User_Achievement::SUBTYPE_CARD_QUALITY_STAR, $mainStaticCard['quality'], $mainCardInfo['star']+1);

        //升星触发
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_CARD_SET_STAR => 1,
            Constant_Param::ACTIVITY_STAR_CARD_QUALITY_TIMES => 1,
        ], $this->uid, $nowTime,[
            Constant_Param::ACTIVITY_CARD_SET_STAR => $mainCardInfo['star']+1,
            Constant_Param::ACTIVITY_STAR_CARD_QUALITY_TIMES => ($mainCardInfo['star']+1).'|'.$mainStaticCard['quality'],
        ], tt_monday_date_format());

        return [
           'exchange' => $exchangeResult,
            'is_success' => $isSuccess,
        ];
        return $result;
    }


    /**
     * 玩家卡牌升级
     * @param $mainCardsId
     * @param $stuffCardIds
     * @param $stuffItemIds
     * @return array
     * @throws Exception
     */
    public function upgrade($mainCardsId, $stuffItemIds = array()){
        $this->addLock();
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_CARD_LEVEL)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $nowTime = tt_time();
        $mainCardInfo = $this->checkGetPlayerCard($mainCardsId);
        $mainStaticCard = $this->getStaticCardInfo($mainCardInfo['card_id']);
        if (empty($mainStaticCard)) {
            E(Constant_Status::CARD_NOT_EXISTS);
        }

        $oldLevel = $mainCardInfo['level'];
        $oldLevelExp = $mainCardInfo['level_exp'];
        $nextCardLevelRow = Static_Data::getCardQualityLevel($mainStaticCard['quality'], (int)$mainCardInfo['level'] + 1);
        $maxLevel = Static_Data::getCardQualityMaxLevel($mainStaticCard['quality'])['level'];
        //最大等级限制
        if(empty($nextCardLevelRow)){
            E(Constant_Status::PLAYER_CARD_MAX_LEVEL);
        }
        $ableExp = (int)$mainCardInfo['level_exp'];
        $exchange = array();
        foreach ($stuffItemIds as $useItemId => $itemNum){
            if(!tt_is_int($useItemId) || !tt_is_int($itemNum) || $itemNum <= 0 ){
                E(Constant_Status::PARAM_ERROR);
            }
            $staticItemInfo = Static_Data::getItemInfo($useItemId);
            if(!$staticItemInfo || $staticItemInfo['type'] != Constant_Param::ITEM_TYPE_LEVEL_EXP || empty($staticItemInfo['args'])){
                E(Constant_Status::PARAM_ERROR);
            }
            $bagInfo = Redis('PlayerBag')->getBagInfo($this->uid, $useItemId, ['num']);
            if(empty($bagInfo['num'])) {
                E(Constant_Status::PARAM_ERROR);
            }
            if($bagInfo['num'] < $itemNum){
                E(Constant_Status::PARAM_ERROR);
            }
            $ableExp += intval($itemNum * $staticItemInfo['args']);
            //消耗背包道具
            tt_cost_to_exchange(array(array(Constant_Param::AWARD_TYPE_ITEM, $useItemId, $itemNum)), $exchange);
        }
        //检查已有的经验值最大可以升到哪一级
        $leftExp = $ableExp;
        $upgradeLevel = 0;
        for ($checkLevel = $oldLevel + 1; $checkLevel <= $maxLevel; $checkLevel ++){
            $checkLevelDetail = Static_Data::getCardQualityLevel($mainStaticCard['quality'], $checkLevel);
            if(empty($checkLevelDetail)){
                E(Constant_Status::CONFIG_ERROR);
            }
            if($leftExp < $checkLevelDetail['need_exp']){
                break;
            }
            $leftExp -= $checkLevelDetail['need_exp'];
            $upgradeLevel = $checkLevel;
        }
        $exchangeResult = array();
        if(!empty($exchange)){
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        $updateArr = array(
            'level_exp'=>$leftExp,
            'update_time'=>$nowTime,
        );
        $mainCardInfo['level_exp'] = $leftExp;
        //升级
        if($upgradeLevel > $oldLevel){
            $updateArr['level'] = $upgradeLevel;
            $mainCardInfo['level'] = $upgradeLevel;
            //达到当前等级上限，剩余经验足清零 (by:王云飞)
            if($upgradeLevel >= $maxLevel){
                $updateArr['level_exp'] = 0;
                $mainCardInfo['level_exp'] = 0;

            }
            //记录成就点数(卡牌升级)
            for ($indexLevel = $oldLevel+1; $indexLevel <= $upgradeLevel; $indexLevel++) {
                M('User_Achievement')->triggerAddAchievement($this->uid, Model_User_Achievement::SUBTYPE_CARD_QUALITY_LEVEL, $mainStaticCard['quality'], $indexLevel);
            }

            //等级列表
            Redis('Cards')->addCardsLevelList($this->uid, $mainCardsId, $upgradeLevel, $this->playerExpireTime);

            M('Common_Tracer')->activity([
                Constant_Param::ACTIVITY_CARD_LEVEL => 1,
                Constant_Param::ACTIVITY_CARD_UPGRADE_LEVEL_TIMES => 1,
            ], $this->uid, $nowTime, [Constant_Param::ACTIVITY_CARD_LEVEL => $upgradeLevel], tt_monday_date_format());
        }
        //更新玩家卡牌战力
        Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($mainCardsId));
        //更新主卡等级
        Redis('Cards')->setPlayerCardsInfo($mainCardsId, $updateArr, $this->playerExpireTime);

        //日志库记录卡牌升级
        M('Common_Tracer')->trace(Model_Common_Tracer::CARD_ADD_UPGRADE, $this->uid, $upgradeLevel, $mainCardsId, array($oldLevel, $oldLevelExp, $ableExp, $leftExp));

        $result = array(
            'new_level'=> max($upgradeLevel, $oldLevel),
            'old_level'=>$oldLevel,
            'level_exp'=>$leftExp,
            'exchange'=>$exchangeResult,
        );
        return $result;
    }

    /**
     * 获取等级卡牌数量
     * @return array
     */
    public function getLevelCountList() {
        $list = [];
        $cardsList = Redis('Cards')->getCardsLevelList($this->uid);
        if ($cardsList) {
            $levelCounts = [];
            foreach ($cardsList as $level) {
                if (!isset($levelCounts[$level])) {
                    $levelCounts[$level] = 0;
                }
                $levelCounts[$level]++;
            }
            ksort($levelCounts);
            $levels = array_keys($levelCounts);
            $maxLevel = max($levels);
            for ($level = 1; $level <= $maxLevel; $level++) {
                $list[$level] = 0;
                foreach ($levelCounts as $level2 => $count) {
                    if ($level2 >= $level) {
                        $list[$level] += $count;
                    }
                }
            }
        }
        return $list;
    }

    /**
     * 分配卡牌点数
     * @param $mainCardsId
     * @param $allFieldList:全属性点数更新
     * @return array
     * @throws Exception
     */
    public function distPoints($mainCardsId, $allFieldList){
        $this->addLock();
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_CARD_POINT)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $mainCardInfo = $this->checkGetPlayerCard($mainCardsId);
        if(empty($mainCardInfo['points']) || $mainCardInfo['points'] <= 0){
            E(Constant_Status::PLAYER_CARD_POINTS_SHORT);
        }
        $count = 0;
        $allCost = 0;
        $oldLeftPoints = $leftPoints = $mainCardInfo['points'];
        $pointsDist = $mainCardInfo['points_dist'];
        $exchange = array();
        $traceArg1 = $traceArg2 = array();
        foreach ($allFieldList as $afield => $aNum){
            $count ++;
            $staticPoints = Static_Data::getCardPoints($afield);
            if(empty($staticPoints) || empty($staticPoints['cost_points'])){
                E(Constant_Status::PARAM_ERROR);
            }
            if($aNum != 0 && !tt_is_int($aNum)){
                E(Constant_Status::PARAM_ERROR);
            }
            if($aNum < 0){
                E(Constant_Status::PARAM_ERROR);
            }
            $diffAddNum = $aNum;
            if(isset($pointsDist[$afield])){
                if($pointsDist[$afield] < 0){
                    E(Constant_Status::PARAM_ERROR);
                }
                //不能减少
                $diffAddNum -= $pointsDist[$afield];
            }
            if($diffAddNum < 0){
                E(Constant_Status::PARAM_ERROR);
            }
            if($diffAddNum == 0){
                continue;
            }
            $alreadyAddNum = $pointsDist[$afield] ?? 0;
            //花费点数
            $costPoints = 0;
            for($i = $alreadyAddNum + 1;  $i<= $alreadyAddNum + $diffAddNum; $i++){
                if(!isset($staticPoints['cost_points'][$i -1])){
                    E(Constant_Status::PLAYER_CARD_POINTS_LIMIT);
                }
                $costPoints += $staticPoints['cost_points'][$i -1];
            }
            $leftPoints -= $costPoints;
            if($leftPoints < 0){
                E(Constant_Status::PLAYER_CARD_POINTS_SHORT);
            }
            if(!empty($staticPoints['cost'])){
                tt_cost_to_exchange($staticPoints['cost'], $exchange, $costPoints);
            }
            $allCost += $costPoints;
            if($staticPoints['id'] <= 5){
                $traceArg1[$staticPoints['id'] -1] = $aNum;
            }else{
                $traceArg2[$staticPoints['id'] - 5 -1] = $aNum;
            }
        }

        if(empty($allCost)){
            E(Constant_Status::PLAYER_CARD_POINTS_SAME);
        }
        //扣除玩家资源
        $exchangeResult = M('User_Player')->exchange($exchange);

        //活跃任务次数统计
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_DIST_POINTS => 1,
        ], $this->uid, tt_time(), array(), tt_monday_date_format());

        //更新主卡点数
        Redis('Cards')->setPlayerCardsInfo($mainCardsId, array('points'=>$leftPoints, 'points_dist'=>$allFieldList), $this->playerExpireTime);
        //更新玩家卡牌战力
        Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($mainCardsId));
        //日志库记录卡牌分配点数
        M('Common_Tracer')->trace(Model_Common_Tracer::CARD_DISTINT_POINT, $this->uid, $allCost, $mainCardsId, array($leftPoints, $oldLeftPoints));
        M('Common_Tracer')->trace(Model_Common_Tracer::CARD_DISTINT_POINT_1, $this->uid, $allCost, $mainCardsId, $traceArg1);
        M('Common_Tracer')->trace(Model_Common_Tracer::CARD_DISTINT_POINT_2, $this->uid, $allCost, $mainCardsId, $traceArg2);

        $result = array(
            'points'=>$leftPoints,
            'points_dist'=>$allFieldList,
            'exchange' => $exchangeResult,
            'consume_points'=>$allCost,
        );
        return $result;
    }

    /**
     * 重置卡牌点数
     * @param $mainCardsId
     * @param $fieldList
     * @return array
     * @throws Exception
     */
    public function resetPoints($mainCardsId){
        $this->addLock();
        $nowTime = tt_time();
        if (empty($mainCardsId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $mainCardInfo = $this->checkGetPlayerCard($mainCardsId);
        //没有分配，无需重置
        if (empty($mainCardInfo['points_dist'])) {
            E(Constant_Status::PLAYER_CARD_DIST_POINTS_EMPTY);
        }
        $oldPoints = $mainCardInfo['points'];
        $leftPoints = 0;
        foreach ($mainCardInfo['points_dist'] as $field=>$fieldTimes){
            $staticPoints = Static_Data::getCardPoints($field);
            if(empty($staticPoints)){
                E(Constant_Status::PARAM_ERROR);
            }
            if(empty($fieldTimes) || $fieldTimes <= 0){
                continue;
            }
            for ($i=1; $i<=$fieldTimes; $i++){
                if(!isset($staticPoints['cost_points'][$i-1])){
                    E(Constant_Status::CONFIG_ERROR);
                }
                $leftPoints += $staticPoints['cost_points'][$i-1];
            }
        }
        if ($leftPoints <= 0) {
            E(Constant_Status::PLAYER_CARD_DIST_POINTS_EMPTY);
        }
        //花钱
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_RESET_CARD_POINTS, true);
        if(empty($config['cost_type']) || empty($config['cost_num'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        //扣除玩家资源
        $exchange = array();
        tt_cost_to_exchange(array(array($config['cost_type'] , 0 , $config['cost_num'])), $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        //更新主卡点数
        Redis('Cards')->setPlayerCardsInfo($mainCardsId, array('points_dist'=>array()), $this->playerExpireTime);
        Redis('Cards')->incrPlayerCards($mainCardsId, $leftPoints, 'points', $this->playerExpireTime);

        //更新玩家卡牌战力
        Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($mainCardsId));
        //重置点数
        M('Common_Tracer')->trace(Model_Common_Tracer::CARD_DISTINT_POINT_RESET, $this->uid, $leftPoints, $mainCardsId, array($oldPoints, $config['cost_num']));
        $result = array(
            'add_points'=>$leftPoints,
            'left_points'=>$mainCardInfo['points'] + $leftPoints,
            'exchange' => $exchangeResult,

        );
        return $result;
    }

    /**
     * 获得玩家升级卡库信息
     * @return mixed
     * @throws Exception
     */
    public function getCardLimitInfo() {
        $map = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_LIMIT_ADD, true);
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_LIMIT_CONFIG, true);
        $configNum = $config["user_max_num"];
        // 扩容数量
        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('add_card_limit'));
        if(empty($playerExtraInfo['add_card_limit'])){
            $playerExtraInfo['add_card_limit'] = 0;
        }
        $addCardLimit = $playerExtraInfo['add_card_limit'];
        $result["user_card_limit"] = $configNum + $addCardLimit; // 当前玩家卡库上限
        if (!isset($map[$addCardLimit])) {
            $result['has_next_card_limit'] = 0;
            return $result;
        }else{
            $result['has_next_card_limit'] = 1;
            $result["add_card_limit"] = $map[$addCardLimit]["a"]; // 下一级扩容数量
            $result["resource"] = Constant_HashMap::$resourceDes[Constant_Param::RESOURCE_TYPE_DIAMOND]; // 资源类型
            $result["cost"] = $map[$addCardLimit]["c"]; // 消费数量
        }
        return $result;
    }

    /**
     * 玩家卡库扩容
     * @param $userCardLimit
     * @return bool|int|mixed
     * @throws Exception
     */
    function addCardLimit($userCardLimit) {
        $this->addLock(); // 加锁
        $resourceType = Constant_Param::RESOURCE_TYPE_DIAMOND;
        $map = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_LIMIT_ADD, true);
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_LIMIT_CONFIG, true);
        $configNum = $config["user_max_num"];
        // 扩容数量
        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('add_card_limit'));
        if(empty($playerExtraInfo['add_card_limit'])){
            $playerExtraInfo['add_card_limit'] = 0;
        }
        $addCardLimit = $playerExtraInfo['add_card_limit'];
        if ($addCardLimit + $configNum != $userCardLimit) { // 当前容量不一致
            E(Constant_Status::MUST_REFRESH);
        }
        if (!isset($map[$addCardLimit])) {
            E(Constant_Status::STAGE_CHALLENGE_BUY_TIMES);
        }

        $exchange = array();
        tt_cost_to_exchange(array(array($resourceType, 0, abs($map[$addCardLimit]["c"]))), $exchange);
        M('Common_Tracer')->setArgs(array(3 => $map[$addCardLimit]["a"])); // 本次扩容数量
        $result["exchange"] = M("User_Player")->exchange($exchange);
        $result["user_card_limit"] = $config["user_max_num"] + $addCardLimit; // 当前
        $result["add_card_limit"] = $map[$addCardLimit]["a"]; // 增量
        $result["total_card_limit"] = $config["user_max_num"] + $addCardLimit + $map[$addCardLimit]["a"]; // 扩容后
        $tmp = $addCardLimit + $result["add_card_limit"];
        $result["has_next_card_limit"] = (int)isset($map[$tmp]);
        Redis('PlayerExtra')->savePlayerExtra($this->uid, array('add_card_limit'=>$addCardLimit + $map[$addCardLimit]["a"]), $this->playerExpireTime);
        return $result;
    }



    /**
     * 阵容卡牌战力属性
     * @param $cardInfo
     * @param $isFight
     * @param $addRate
     * @throws Exception
     */
    public function getLineupCardAbilityAttr(&$cardInfo, $isFight = false, $addRate = 0) {
        $staticCardInfo = Static_Data::getCardInfo($cardInfo['card_id']);
        $this->getCardAbilityAttr($cardInfo, $staticCardInfo, $isFight, $addRate);
    }

    /**
     * 守护进程更新玩家单张卡牌战力
     * @param $playerCardsId
     * @return bool|int
     * @throws Exception
     */
    public function queueUpPlayerCardAbility($playerCardsId, $playerCardsInfo = array()){
        $this->getPlayerCardsInfo($playerCardsId, $playerCardsInfo);
        if(empty($playerCardsInfo['state']) || empty($playerCardsInfo['card_id']) || empty($playerCardsInfo['player_id']) || $playerCardsInfo['player_id'] != $this->uid){
            return false;
        }
        $staticCardInfo = Static_Data::getCardInfo($playerCardsInfo['card_id']);
        if(empty($staticCardInfo)){
            return false;
        }
        $currAbility = $playerCardsInfo['ability'];
        $this->getCardAbilityAttr($playerCardsInfo, $staticCardInfo);


        $playerCardsInfo['total_cost_card_num'] = $this->getStarTotalCostCard($playerCardsId, $playerCardsInfo);
        //更新此卡牌所在阵容的战力
        $inLineupIds = Redis('Lineup')->getPlayerCardsLineupList($this->uid, $playerCardsId);
        if($inLineupIds){
            foreach ($inLineupIds as $lineupId){
                M('User_Lineup')->triggerUpPlayerLineupAbility($this->uid, $lineupId);
            }
        }

        //通知数据
        $notifyPlayerCardsData = $playerCardsInfo;
        unset($playerCardsInfo['skill']);

        //通知玩家更新卡牌信息
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['card_list' => [$playerCardsId => $notifyPlayerCardsData]], [$this->uid]);
        //更新卡牌数据
        unset( $playerCardsInfo['total_cost_card_num'], $playerCardsInfo['level_trade_exp']);

        $update = [
            'ability' => $playerCardsInfo['ability']
        ];
        if (!empty($playerCardsInfo['show_quality'])){
            $update['show_quality'] = $playerCardsInfo['show_quality'];
        }
        foreach (Constant_HashMap::$cardFightAttrs as $field) {
            $update[$field] = $playerCardsInfo[$field];
        }

        Redis('Cards')->setPlayerCardsInfo($playerCardsId, $update, $this->playerExpireTime);
        //日志记录
        M('Common_Tracer')->trace(Model_Common_Tracer::CARD_ABILITY_CHANGE, $this->uid, $playerCardsId, $playerCardsInfo['card_id'], array($currAbility, $playerCardsInfo['ability']));
        //战力变化
        if($playerCardsInfo['ability'] != $currAbility){
            //记录成就点数(卡牌战力)
            M('User_Achievement')->triggerAddAchievement($this->uid, Model_User_Achievement::SUBTYPE_CARD_QUALITY_ABILITY, $staticCardInfo['quality'], 0, array('num' => $playerCardsInfo['ability']));
        }
        Redis()->commitMulti();
        return true;
    }

    /**
     * 重新计算卡牌维度
     * @param $cardInfo
     * @param $staticCardInfo
     * @param $isFight
     * @param $addRate
     * @throws Exception
     */
    public function getCardAbilityAttr(&$cardInfo, $staticCardInfo, $isFight = false, $addRate = 0) {
        foreach (Constant_HashMap::$cardFightAttrs as $attr) {
            $cardInfo[$attr] = $staticCardInfo[$attr];
        }
        $buffList = $cardInfo['buff_list'] ?? [];
        //升星
        if($cardInfo['star'] > 0){
            $staticStarDetail = Static_Data::getCardStarInfo($staticCardInfo['quality'], $cardInfo['star']);
            if(!empty($staticStarDetail['buff_id'])){
                $buffList[] = array('id' => $staticStarDetail['buff_id'], 'multiple' => 1);
            }
        }
        //卡牌点数分配
        if(!empty($cardInfo['points_dist'])){
            foreach ($cardInfo['points_dist'] as $field=> $addNum){
                if($addNum > 0){
                    $staticPoints = Static_Data::getCardPoints($field);
                    if(!empty($staticPoints['buff_id'])){
                        for ($num = 1; $num <= $addNum; $num++){
                            $buffList[] = array('id' => $staticPoints['buff_id'], 'multiple' => 1);
                        }
                    }
                }
            }
        }
        //卡牌等级Buff ++
        $checkLevelDetail = Static_Data::getCardQualityLevel($staticCardInfo['quality'], $cardInfo['level']);
        if(!empty($checkLevelDetail['buff_id'])){
            $buffList[] = array('id' => $checkLevelDetail['buff_id'], 'multiple' => 1);
        }



        //天赋buf
        if(!empty($cardInfo['factor_list'])){
            foreach ($cardInfo['factor_list'] as $cardFactorId => $factorBuffList){
                if(!empty($factorBuffList)){
                    foreach ($factorBuffList as $factorBuffId) {
                        $staticFactorBuffInfo = Static_Data::getCardFactorBuffInfo($factorBuffId);
                        if(!empty($staticFactorBuffInfo['buff_id'])){
                            //$buffList[] = $staticFactorBuffInfo['buff_id'];
                            $buffList[] = array('id' => $staticFactorBuffInfo['buff_id'], 'multiple' => 1);
                        }
                    }
                }
            }
        }

        //职业天赋buff
        if(!empty($cardInfo['duty_factor_list'])){
            foreach ($cardInfo['duty_factor_list'] as $cardFactorId => $factorBuffList){
                if(!empty($factorBuffList)){
                    foreach ($factorBuffList as $factorBuffId) {
                        $staticFactorBuffInfo = Static_Data::getCardFactorBuffInfo($factorBuffId);
                        if(!empty($staticFactorBuffInfo['buff_id'])){
                            //$buffList[] = $staticFactorBuffInfo['buff_id'];
                            $buffList[] = array('id' => $staticFactorBuffInfo['buff_id'], 'multiple' => 1);
                        }
                    }
                }
            }
        }

        //球星生涯buff
        if(!empty($cardInfo['star_career_factor_list'])){
            foreach ($cardInfo['star_career_factor_list'] as $cardFactorId => $factorBuffList){
                if(!empty($factorBuffList)){
                    foreach ($factorBuffList as $factorBuffId) {
                        $staticFactorBuffInfo = Static_Data::getCardFactorBuffInfo($factorBuffId);
                        if(!empty($staticFactorBuffInfo['buff_id'])){
                            $buffList[] = array('id' => $staticFactorBuffInfo['buff_id'], 'multiple' => 1);
                        }
                    }
                }
            }
        }

        //羁绊Buff
        if(!empty($cardInfo['yoke_level_id'])) {
            $staticCardMemberInfo = Static_Data::getCardMemberInfo($staticCardInfo['card_member_id']);
            $staticYokeLevelBuffList = Static_Data::getCardYokeLevelBuffList($cardInfo['yoke_level_id']);
            foreach ($staticYokeLevelBuffList as $yokeLevelBuffId) {
                $staticYokeLevelBuffInfo = Static_Data::getCardYokeLevelBuffInfo($yokeLevelBuffId);
                if($staticCardMemberInfo['template_member_id'] == $staticYokeLevelBuffInfo['template_member_id']) {
                    //$buffList[] = $staticYokeLevelBuffInfo['buff_id'];
                    $buffList[] = array('id' => $staticYokeLevelBuffInfo['buff_id'], 'multiple' => 1);
                }
            }
        }

        //获取专精训练培养属性++
        if(!empty($cardInfo['id']) && (!empty($cardInfo['train_level']) || !empty($cardInfo['train_attr_type']))){
            M("User_CardTrain")->getTrainAttr($cardInfo['id'], Constant_Param::COMMON_CARD_TYPE, $cardInfo);
        }

        //获取卡牌新特训buff
        if(!empty($cardInfo['new_traing_level'])){
            $traingRow = Static_Data::getCardNewTraingRow($staticCardInfo['quality'], $cardInfo['new_traing_level']);
            if(!empty($traingRow['buff_id'])){
                $buffList[] = array('id' => $traingRow['buff_id'], 'multiple' => 1);
            }
        }


        //玩家独有buff
        if (!empty($cardInfo['id']) && !empty($cardInfo['player_id'])){
            //获取球员特训属性
            M("User_CardTraining")->getTotalAttrNum($cardInfo['id'], $cardInfo);
            //获取特性升级的属性
            M("User_Feature")->getTotalAttrNum($cardInfo['id'], $cardInfo);
            //技能
            $skillBuffList = M('User_Skill')->getCardsSkillBuffList($cardInfo['id']);
            if (!empty($skillBuffList)){
                //$buffList = array_merge($buffList, $skillBuffList);
                foreach ($skillBuffList as $buffId){
                    $buffList[] = array('id' => $buffId, 'multiple' => 1);
                }
            }

            //球星生涯
            $starCareerBuffList = M('User_StarCareer')->getStarCareerBuffList($cardInfo, $staticCardInfo, $cardInfo['player_id']);
            if (!empty($starCareerBuffList)){
                foreach ($starCareerBuffList as $buffId){
                    $buffList[] = array('id' => $buffId, 'multiple' => 1);
                }
            }
            //球员专精BUff
            $cardMasteryBuffList = M('User_CardMastery')->getBuffList($cardInfo);
            if(!empty($cardMasteryBuffList)) {
                foreach ($cardMasteryBuffList as $buffId){
                    $buffList[] = array('id' => $buffId, 'multiple' => 1);
                }
            }
        }

        //徽章Buff
        M('User_PlayerCoachBadge')->countPlayerCardBadgeBuff($cardInfo['id'], $buffList, 1);

        //计算buff属性的集中处理
        if(!empty($staticCardInfo)){
            $this->buffAttrs($staticCardInfo, $cardInfo, $buffList, $isFight, $addRate);
        }

        //战力重新计算
        $cardInfo['ability'] = tt_card_ability($cardInfo);
    }

    /**
     * 只算buff改变的属性
     * @param $cardInfo
     * @param $buffList
     * @param $isFight
     * @return void
     * @throws Exception
     */
    public function getCardBuffAbilityAttr(&$cardInfo, $buffList, $isFight) {
        $staticCardInfo = Static_Data::getCardInfo($cardInfo['card_id']);
        //计算buff属性的集中处理
        $this->buffAttrs($staticCardInfo, $cardInfo, $buffList, $isFight);
        //战力重新计算
        $cardInfo['ability'] = tt_card_ability($cardInfo);
    }


    /**
     * 选择专职路线（先选为主路线，后则是辅路线）
     * @param $playerCardId
     * @param $dutyId
     * @param int $isMaster
     * @return mixed
     * @throws Exception
     */
    public function setDutyRoute($playerCardId, $dutyId, $isMaster) {
        $this->addLock();
        $dutyInfo = Static_Data::getCardDutyInfo($dutyId);
        //默认阶段和等级都是0级的
        if(empty($dutyInfo) || !empty($dutyInfo['level'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $dutyFloorList = Static_Data::getCardDutyFloorList();
        if(empty($dutyFloorList[$dutyInfo['floor']])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $playerCardInfo = $this->checkGetPlayerCard($playerCardId);
        //判断玩家卡牌是否是对应的路线
        $staticCardInfo = $this->getStaticCardInfo($playerCardInfo['card_id']);
        if(Constant_HashMap::$cardPositionRelationship[$staticCardInfo['position']] != $dutyInfo['position']) {
            E(Constant_Status::PARAM_ERROR);
        }

        //'duty_ids' 专职ID列表
        $dutyMasterId = $playerCardInfo['duty_ids'][$dutyInfo['floor']]['duty_master_id'] ?? 0;
        $dutySpurId = $playerCardInfo['duty_ids'][$dutyInfo['floor']]['duty_spur_id'] ?? 0;
        $update['duty_ids'] = $playerCardInfo['duty_ids'];

        //判断前一个属性是否满级
        if($dutyInfo['floor'] > self::MIN_DUTY_FLOOR) {
            $currentDutySpurId = $playerCardInfo['duty_ids'][$dutyInfo['floor'] - 1]['duty_spur_id'] ?? 0;
            if(empty($currentDutySpurId)) {
                E(Constant_Status::PARAM_ERROR);
            }
            $currentDutyInfo = Static_Data::getCardDutyInfo($currentDutySpurId);
            if(!empty($currentDutyInfo['next_id'])) {
                E(Constant_Status::PARAM_ERROR);
            }
        }

        if(!empty($isMaster)) {
            //不能重复选择
            if(!empty($dutyMasterId)) {
                E(Constant_Status::PARAM_ERROR);
            }
            //主、支路线不能一样
            if($dutySpurId == $dutyId || !empty($dutySpurId)) {
                E(Constant_Status::PARAM_ERROR);
            }


            $update['duty_ids'][$dutyInfo['floor']]['duty_master_id'] = $dutyId;
        } else {
            //不能重复选择
            if (!empty($dutySpurId)) {
                E(Constant_Status::PARAM_ERROR);
            }
            //主、支路线不能一样
            if($dutyMasterId == $dutyId) {
                E(Constant_Status::PARAM_ERROR);
            }

            $masterDutyInfo = Static_Data::getCardDutyInfo($dutyMasterId);
            if(!empty($masterDutyInfo['next_id'])) {
                E(Constant_Status::PARAM_ERROR);
            }
            $update['duty_ids'][$dutyInfo['floor']]['duty_spur_id'] = $dutyId;
        }
        //设置卡牌职业路线
        Redis('Cards')->setPlayerCardsInfo($playerCardId, $update, $this->playerExpireTime);

        //日志库记录卡牌职业
        M('Common_Tracer')->trace(Model_Common_Tracer::CARD_ADD_DUTY , $this->uid, $isMaster, $playerCardId, array($dutyId, $dutyInfo['floor']));
        return $update['duty_ids'];
    }

    /**
     * 玩家卡牌职业
     * @param $mainCardsId
     * @param int $isMaster
     * @param $stuffCardIds
     * @param array $stuffPieceIds
     * @return array
     * @throws Exception
     */
    public function upgradeDuty($mainCardsId, $isMaster, $stuffCardIds, $stuffPieceIds = array()){
        $this->addLock();
        $nowTime = tt_time();
        if(!empty($stuffCardIds)){
            $stuffCardIds = array_unique($stuffCardIds);
            if(!is_array($stuffCardIds) || in_array($mainCardsId, $stuffCardIds)) {
                E(Constant_Status::PARAM_ERROR);
            }
        }
        $mainCardInfo = $this->checkGetPlayerCard($mainCardsId);

        if(empty($mainCardInfo['duty_ids'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $dutyFloors = array_keys($mainCardInfo['duty_ids']);
        $maxFloor = max($dutyFloors);
        if(!empty($isMaster)) {
            $dutyId = $mainCardInfo['duty_ids'][$maxFloor]['duty_master_id'] ?? 0;
        } else {
            $dutyId = $mainCardInfo['duty_ids'][$maxFloor]['duty_spur_id'] ?? 0;
        }
        if(empty($dutyId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $mainStaticCard = $this->getStaticCardInfo($mainCardInfo['card_id']);
        if(empty($mainStaticCard['card_member_id'])){
            E(Constant_Status::CARD_NOT_EXISTS);
        }
        $staticCardMemberId = $mainStaticCard['card_member_id'];
        $cardMember = Static_Data::getCardMemberInfo($staticCardMemberId);
        if(empty($cardMember)){
            E(Constant_Status::CARD_NOT_EXISTS);
        }
        $memberCardList = Static_Data::getCardByCardMemberId($staticCardMemberId);
        if(empty($memberCardList)){
            E(Constant_Status::CARD_NOT_EXISTS);
        }
        $qualityIdMap = Static_Data::getCardQualityMap();
        $limitLength = $qualityIdMap[$mainStaticCard['quality']]['star_limit'];

        //升星满级后才能激活专职
        if($mainCardInfo['star'] < $limitLength) {
            E(Constant_Status::PARAM_ERROR);
        }

        //判断跨级升星都需要多少
        $starList = array();
        for ($length =1; $length<=$limitLength; $length++) {
            $staticStarDetail = Static_Data::getCardStarInfo($mainStaticCard['quality'], $length);
            $starList[$length] = $staticStarDetail;
        }

        //获取专职详情
        $dutyInfo = Static_Data::getCardDutyInfo($dutyId);
        if(empty($dutyInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }

        //职业路线达到最大等级
        if(empty($dutyInfo['next_id'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        //下一专职等级详情
        $nextDutyInfo = Static_Data::getCardDutyInfo($dutyInfo['next_id']);

        $equalCardNum = 0;
        //材料消耗的道具
        $starCost = $exchange = $lastStarCardIds = array();

        //材料卡等于多少张白板卡
        if(!empty($stuffCardIds)) {
            //获取所有阵容上的卡牌(不能被吃)
            $this->checkSellCard($stuffCardIds);

            foreach($stuffCardIds as $stuffCardId) {
                $stuffCardInfo = $this->checkGetPlayerCard($stuffCardId);
                $stuffStaticCard = $this->getStaticCardInfo($stuffCardInfo['card_id']);
                if(empty($stuffStaticCard)){
                    E(Constant_Status::CARD_NOT_EXISTS);
                }
                //同品质才能当材料升星
                if($stuffStaticCard['quality'] != $mainStaticCard['quality']) {
                    E(Constant_Status::PARAM_ERROR);
                }

                //判断是否是专职卡
                if(!empty($stuffCardInfo['duty'])){
                    E(Constant_Status::PARAM_ERROR);
                }
                if (!isset($memberCardList[$stuffCardInfo['card_id']])) {
                    E(Constant_Status::PARAM_ERROR);
                }
                if ($stuffCardInfo['id'] == $mainCardsId) {
                    E(Constant_Status::PARAM_ERROR);
                }
                //锁定的卡牌不能转化
                if($stuffCardInfo['is_lock']) {
                    E(Constant_Status::PLAYER_CARD_IS_LOCK);
                }

                //材料卡选择数量超出
                if($equalCardNum > $nextDutyInfo['cost_card']) {
                    E(Constant_Status::PARAM_ERROR);
                }

                $equalCardNum += 1;//默认都有一张白板卡
                if(!empty($stuffCardInfo['star'])) {
                    foreach ($starList as $starDetail) {
                        if ($stuffCardInfo['star'] >= $starDetail['star']) {
                            $equalCardNum += $starDetail['cost_card'];
                            $starCost = array_merge($starCost, $starDetail['cost']);
                        }
                    }
                }
                $lastStarCardIds[] = $stuffCardId; //过滤后的材料

                $seasonDetail = Static_Data::getCardSeasonDetail($stuffStaticCard['season']);
                //记录卡的赛季以便于退卡
                $seasonCpCardInfo[$seasonDetail['sort']] = array(
                    'season' => $stuffStaticCard['season'],
                    'num' => $equalCardNum,
                    'card_id' =>$stuffCardInfo['card_id'],
                );
            }
        }
        if(!empty($seasonCpCardInfo)) {
            asort($seasonCpCardInfo);
        }

        
        //材料卡不足
        if($equalCardNum < $nextDutyInfo['cost_card']) {
            E(Constant_Status::PARAM_ERROR);
        }

        if(empty($nextDutyInfo['costs'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $playerResource = Redis('Resource')->getById($this->uid, array('star','diamond'));
        $costStarTicket = 0;
        foreach ($nextDutyInfo['costs'] as $row){
            //升星券
            if($row[0] == Constant_Param::RESOURCE_TYPE_STAR){
                $costStarTicket += $row[2];
            }else{
                tt_cost_to_exchange(array($row), $exchange);
            }
        }
        //升星券不足使用钻石抵扣
        if($playerResource['star'] < $costStarTicket){
            M("User_Resource")->diamondDeduction(Constant_Param::RESOURCE_TYPE_STAR , $costStarTicket, $exchange);
        }else{
            tt_cost_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_STAR, 0, $costStarTicket)), $exchange);
        }

        $costStarInfo = array(
            'duty_id' => $nextDutyInfo['id'],
            'need_card' => $nextDutyInfo['cost_card'],
            'cost_card' => $nextDutyInfo['cost_card'],
            'cost' => $exchange,
        );

        //退卡流程
        $spitNum = $equalCardNum - $nextDutyInfo['cost_card'];
        $returnCardList = $returnPieceList = array();
        if($spitNum > 0 ){
            foreach ($seasonCpCardInfo as $seasonInfo) {
                $minSeasonNum = min($spitNum, $seasonInfo['num']);
                $returnCardInfo = $this->addPlayerCards($seasonInfo['card_id']);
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

        //返回玩家材料中有升星卡牌的资源
        if(!empty($starCost)) {
            $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_DUTY, true);
            tt_get_rate_reward($starCost, $exchange, $config['rate']);
        }

        //扣除玩家资源
        $exchangeResult = M('User_Player')->exchange($exchange);
        foreach($lastStarCardIds as $delCardsId){
            //删除玩家卡牌(被吞噬的卡牌需要从阵容中删除)
            $this->deletePlayerCardsInfo($delCardsId, array(
                'state'        => 0,
                'sell_time'    => $nowTime,
                'swallow_type' => self::SWALLOW_TYPE_DUTY,
            ));
        }
        //更新主卡职业信息
        $upData['update_time'] = $nowTime;
        $upData['duty_ids'] = $mainCardInfo['duty_ids'];

        $staticNextDutyInfo = Static_Data::getCardDutyInfo($nextDutyInfo['id']);
        if($staticNextDutyInfo['floor'] != $maxFloor) {
            E(Constant_Status::CONFIG_ERROR);
        }
        if($isMaster) {
            $upData['duty_ids'][$maxFloor]['duty_master_id'] = $nextDutyInfo['id'];
        } else {
            $upData['duty_ids'][$maxFloor]['duty_spur_id'] = $nextDutyInfo['id'];
        }
        Redis('Cards')->setPlayerCardsInfo($mainCardsId, $upData, $this->playerExpireTime);
        //更新玩家卡牌战力
        Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($mainCardsId));
        //日志库记录卡牌职业
        M('Common_Tracer')->trace(Model_Common_Tracer::CARD_ADD_DUTY , $this->uid, $isMaster, $mainCardsId, array($nextDutyInfo['id']));

        //更新玩家羁绊
        $lineupIds = Redis('Lineup')->getPlayerCardsLineupList($this->uid, $mainCardsId);
        if(!empty($lineupIds)) {
            foreach ($lineupIds as $lineupId) {
                M('User_PlayerYoke')->triggerSetPlayerYoke($this->uid, $lineupId);
            }
        }

        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_MEMBER_FULL_TIME=>1
        ], $this->uid, tt_time(),[
            Constant_Param::ACTIVITY_MEMBER_FULL_TIME=>$nextDutyInfo['stage']
        ]);
        $result = $costStarInfo;
        $result['return_card_list'] = $returnCardList;
        $result['return_piece_list'] = $returnPieceList;
        $result['exchange'] = $exchangeResult;
        return $result;
    }

    /**
     * 重置专职
     * @param $playerCardId
     * @param $isMaster
     * @return mixed
     * @throws Exception
     */
    public function resetDuty($playerCardId, $isMaster, $isResetAll = 0) {
        $this->addLock();
        $playerCardInfo = $this->checkGetPlayerCard($playerCardId);
        $staticCard = Static_Data::getCardInfo($playerCardInfo['card_id']);
        if(empty($staticCard['card_member_id'])){
            E(Constant_Status::CARD_NOT_EXISTS);
        }
        //重置支线路线
        $costs = $exchange = array();
        //专职增加卡牌等级
        $costCard = $returnLevelExp = $diffLevel = 0;
        if(empty($playerCardInfo['duty_ids'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $upData['duty_ids'] = $playerCardInfo['duty_ids'];

        $floors = array_keys($playerCardInfo['duty_ids']);
        $maxFloor = max($floors);
        $staticMasterDutyInfo = Static_Data::getCardDutyInfo($playerCardInfo['duty_ids'][$maxFloor]['duty_master_id']);
        if(empty($isResetAll)) {
            if(empty($playerCardInfo['duty_ids'][$maxFloor])) {
                E(Constant_Status::PARAM_ERROR);
            }

            if(empty($isMaster) && empty($playerCardInfo['duty_ids'][$maxFloor]['duty_spur_id'])) {
                E(Constant_Status::PARAM_ERROR);
            }

            if(!empty($playerCardInfo['duty_ids'][$maxFloor]['duty_spur_id'])) {
                //获取回退资源卡牌数量
                $this->getResetCostInfo($playerCardInfo['duty_ids'][$maxFloor]['duty_spur_id'], $costs, $costCard);
                $staticDutyInfo = Static_Data::getCardDutyInfo($playerCardInfo['duty_ids'][$maxFloor]['duty_spur_id']);
                $diffLevel += $staticDutyInfo['add_level'];
                $upData['duty_ids'][$maxFloor]['duty_spur_id'] = 0;
            }
            if(!empty($isMaster)) {
                if(empty($playerCardInfo['duty_ids'][$maxFloor]['duty_master_id'])) {
                    E(Constant_Status::PARAM_ERROR);
                }
                //获取回退资源卡牌数量
                $this->getResetCostInfo($playerCardInfo['duty_ids'][$maxFloor]['duty_master_id'], $costs, $costCard);

                $diffLevel += $staticMasterDutyInfo['add_level'];
                unset($upData['duty_ids'][$maxFloor]);
            }
        } else {
            $upData['duty_ids'] = array();
            foreach($playerCardInfo['duty_ids'] as $dutyIds) {
                foreach ($dutyIds as $dutyId) {
                    if(empty($dutyId)) {
                        continue;
                    }
                    //获取回退资源卡牌数量
                    $this->getResetCostInfo($dutyId, $costs, $costCard);
                    $staticDutyInfo = Static_Data::getCardDutyInfo($dutyId);
                    $diffLevel += $staticDutyInfo['add_level'];
                }
            }
        }

        $staticCardInfo = $this->getStaticCardInfo($playerCardInfo['card_id']);
        //返回升级等级消耗资源
        $staticStarDetail = Static_Data::getCardStarInfo($staticCardInfo['quality'], $playerCardInfo['star']);
        if(!empty($diffLevel) && $playerCardInfo['level'] > $staticStarDetail['max_level']) {
//            /只重置副路线，主路线等级不重置
            if(empty($isMaster)) {
                $staticStarDetail['max_level'] += $staticMasterDutyInfo['add_level'];
            }

            //计算球星生涯额外加的等级上限
            $starStageLevel = M('User_StarCareer')->getStarStageLevel($staticCard['card_member_id']);
            if (!empty($starStageLevel)) {
                $starCareerConfig = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STAR_CAREER, true);
                if (!empty($starCareerConfig['add_card_level'][$starStageLevel])){
                    $staticStarDetail['max_level'] += $starCareerConfig['add_card_level'][$starStageLevel];
                }
            }

            //获取等级返回资源
            $this->getResetCardLevelCost($staticCardInfo['quality'], $playerCardInfo['level'], $staticStarDetail['max_level'], $diffLevel, $costs, $returnLevelExp);
            $upData['level'] = $staticStarDetail['max_level'];
            $upData['level_exp'] = 0;
            //日志库记录卡牌升级
            M('Common_Tracer')->trace(Model_Common_Tracer::CARD_ADD_UPGRADE, $this->uid, $staticStarDetail['max_level'], $playerCardId, array($playerCardInfo['level'], $playerCardInfo['level_exp'], $upData['level_exp'], $upData['level_exp']));
        }

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_DUTY, true);
        //退卡
        $returnCardList = $returnPieceList = array();
        if(!empty($costCard)) {
            $returnCardInfo = $this->addPlayerCards($playerCardInfo['card_id']);
            if(!empty($returnCardInfo['player_cards_id']) && !empty($returnCardInfo['card_num']))    {
                $returnCardList[$returnCardInfo['player_cards_id']] = $playerCardInfo['card_id'];
            }
        }

        if(empty($upData['level'])) {
            $levelDetail = Static_Data::getCardQualityLevel($staticCardInfo['quality'], $playerCardInfo['level']);
        } else {
            //卡牌点数计算
            $levelDetail = Static_Data::getCardQualityLevel($staticCardInfo['quality'], $upData['level']);
        }

        //返回加点资源
        $returnCostType = $allCostNum = 0;
        if(!empty($playerCardInfo['points_dist'])) {
            foreach ($playerCardInfo['points_dist'] as $field=>$fieldTimes){
                $staticPoints = Static_Data::getCardPoints($field);
                if(empty($staticPoints['cost'])){
                    E(Constant_Status::PARAM_ERROR);
                }
                if(empty($returnCostType)){
                    $returnCostType = $staticPoints['cost'][0][0];
                }
                if(empty($fieldTimes) || $fieldTimes <= 0){
                    continue;
                }
                //单个属性消耗总点数
                $fieldCostNum = 0;
                for ($i=1; $i<=$fieldTimes; $i++){
                    if(!isset($staticPoints['cost_points'][$i-1])){
                        E(Constant_Status::CONFIG_ERROR);
                    }
                    $fieldCostNum += $staticPoints['cost_points'][$i-1];
                }
                //消耗资源总量++
                $allCostNum += $fieldCostNum * $staticPoints['cost'][0][2];
            }
            //扣除玩家资源
            tt_reward_to_exchange(array(array($returnCostType , 0 , $allCostNum)), $exchange);
        }

        //返还点数
        $allPoints = $levelDetail['extra_points'];
        //专精训练点数
        if(!empty($playerCardInfo['train_level'])){
            $trainLevelInfo = Static_Data::getCardProficientTrainLevelInfo(Constant_Param::COMMON_CARD_TYPE, $playerCardInfo['train_level']);
            if(!empty($trainLevelInfo['total_point'])){
                $allPoints += $trainLevelInfo['total_point'];
            }
        }
        Redis('Cards')->setPlayerCardsPoints($playerCardId, array('points' => $allPoints), $this->playerExpireTime);

        $upData['points_dist'] = array();

        //升级卡牌消耗经验
        if(!empty($returnLevelExp)) {
            $staticTeamInfo = Static_Data::getItemInfo($config['return_level_item']);
            if(empty($staticTeamInfo['args'])) {
                E(Constant_Status::CONFIG_ERROR);
            }

            //额外的经验
            if(!empty($playerCardInfo['level_exp'])) {
                $returnLevelExp += $playerCardInfo['level_exp'];
            }
            $allReturnItemNum = ceil(bcdiv($returnLevelExp, $staticTeamInfo['args']));
            //返回玩家经验道具
            tt_reward_to_exchange(array(array(Constant_Param::AWARD_TYPE_ITEM , $config['return_level_item'], $allReturnItemNum)), $exchange);

        }

        //返回天赋消耗(根据已学习的层数，按照普通培养的消耗返还比例)
        $dutyFactorList = $playerCardInfo['duty_factor_list'] ?? array();

        if(!empty($dutyFactorList)) {
            foreach ($dutyFactorList as $factorId => $factorBuff) {
                $staticFactorInfo = Static_Data::getCardFactorInfo($factorId);

                if(empty($staticFactorInfo)) {
                    continue;
                }

                //退回指定阶段专职天赋资源
//                if(!empty($maxFloor) && $staticFactorInfo['type'] != $maxFloor) {
//                    continue;
//                }

                if(empty($staticFactorInfo['cost_type_' . $config['cost_factor_type']]) || empty($staticFactorInfo['cost_num_' . $config['cost_factor_type']])) {
                    continue;
                }

                //返回玩家天赋消耗
                tt_reward_to_exchange(array(array($staticFactorInfo['cost_type_' . $config['cost_factor_type']], 0, $staticFactorInfo['cost_num_' . $config['cost_factor_type']])), $exchange);
//                unset($upData['duty_factor_list'][$factorId]);
            }
        }
        $upData['duty_factor_list'] = array();

        if(!empty($costs)) {
            tt_get_rate_reward($costs, $exchange, $config['rate']);
        }

        //退资源
        $exchangeResult = array();
        if(!empty($exchange)) {
            //扣除玩家资源
            $exchangeResult = M('User_Player')->exchange($exchange);
        }


        //更新主卡职业信息
        $nowTime = tt_time();
        $upData['update_time'] = $nowTime;
        Redis('Cards')->setPlayerCardsInfo($playerCardId, $upData, $this->playerExpireTime);

        //更新玩家卡牌战力
        Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($playerCardId));
        //日志库记录卡牌职业
        M('Common_Tracer')->trace(Model_Common_Tracer::CARD_RESET_DUTY , $this->uid, $isMaster, $playerCardId, array($isResetAll));
        $result['exchange'] = $exchangeResult;
        $result['return_card_list'] = $returnCardList;
        $result['return_piece_list'] = $returnPieceList;

        return $result;
    }

    /**
     * 获取等级消耗
     * @param $quality
     * @param $playerLevel
     * @param $baseLevel
     * @param $diffLevel
     * @param $returnLevelCost
     * @param $returnLevelExp
     * @throws Exception
     */
    private function getResetCardLevelCost($quality, $playerLevel, $baseLevel, $diffLevel, &$returnLevelCost, &$returnLevelExp) {
        for ($resetLevel = $baseLevel + 1; $resetLevel <= $playerLevel; $resetLevel ++) {
            if(empty($diffLevel)) {
                break;
            }
            $diffLevel --;
            $checkLevelDetail = Static_Data::getCardQualityLevel($quality, $resetLevel);
            if(empty($checkLevelDetail)){
                continue;
            }
            $returnLevelExp += $checkLevelDetail['need_exp'];

            //消耗资源++
            if (!empty($checkLevelDetail['cost'])){
                $returnLevelCost = array_merge($returnLevelCost, $checkLevelDetail['cost']);
            }
        }
    }

    /**
     * 获取回退资源，卡牌
     * @param $dutyId
     * @param $costs
     * @param $costCard
     * @throws Exception
     */
    private function getResetCostInfo($dutyId, &$costs, &$costCard) {
        $staticDutyInfo = Static_Data::getCardDutyInfo($dutyId);
        $dutyCostList = Static_Data::getCardDutyCostInfo($staticDutyInfo['floor'], $staticDutyInfo['quality'], $staticDutyInfo['position'], $staticDutyInfo['type']);
        foreach ($dutyCostList as $costInfo) {
            if($staticDutyInfo['stage'] < $costInfo['stage']) {
                continue;
            }
            if(($staticDutyInfo['stage'] == $costInfo['stage'] && $staticDutyInfo['level'] < $costInfo['level'])) {
                continue;
            }
            if (!empty($costInfo['costs'])) {
                $costs = array_merge($costs, json_decode($costInfo['costs'], true));
            }
            $costCard += $costInfo['cost_card'];
        }
    }

    /**
     * 获取玩家职业等级
     * @param $dutyIds
     * @return int|mixed
     * @throws Exception
     */
    public function getPlayerDutyLevel($dutyIds) {
        $level = 0;
        foreach ($dutyIds as $dutyId) {
            $list = array();
            $staticDutyInfo = Static_Data::getCardDutyInfo($dutyId);
            $dutyCostList = Static_Data::getCardDutyCostInfo($staticDutyInfo['floor'], $staticDutyInfo['quality'], $staticDutyInfo['position'], $staticDutyInfo['type']);
            foreach ($dutyCostList as $costInfo) {
                if($staticDutyInfo['stage'] < $costInfo['stage']) {
                    continue;
                }
                if(($staticDutyInfo['stage'] == $costInfo['stage'] && $staticDutyInfo['level'] < $costInfo['level'])) {
                    continue;
                }
                $list[$costInfo['stage']] = $costInfo['level'];
            }
            if(!empty($list)) {
                $level += array_sum(array_values($list));
            }
        }
        return $level;
    }


    /**
     * 更换路线
     * @param $playerCardId
     * @param $dutyMasterId
     * @param $dutySpurId
     * @return array
     * @throws Exception
     */
    public function changeDutyType($playerCardId, $dutyMasterId, $dutySpurId) {
        $playerCardInfo = $this->checkGetPlayerCard($playerCardId);
        $staticCard = Static_Data::getCardInfo($playerCardInfo['card_id']);
        if(empty($staticCard['card_member_id'])){
            E(Constant_Status::CARD_NOT_EXISTS);
        }
        //重置支线路线
        $exchange = array();
        //专职增加卡牌等级
        $upData['duty_ids'] = $playerCardInfo['duty_ids'];
        if(empty($playerCardInfo['duty_ids'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $floor = $masterFloor = $spurFloor = 0;
        if(!empty($dutyMasterId)) {
            $floor = $masterFloor = $this->getCheckDutyInfo($dutyMasterId, $playerCardInfo['duty_ids'], 'duty_master_id');
            $upData['duty_ids'][$floor]['duty_master_id'] = $dutyMasterId;
        }

        if(!empty($dutySpurId)) {
            $floor = $spurFloor = $this->getCheckDutyInfo($dutySpurId, $playerCardInfo['duty_ids'], 'duty_spur_id');
            $upData['duty_ids'][$floor]['duty_spur_id'] = $dutySpurId;
        }
        if(!empty($masterFloor) && !empty($spurFloor) && $masterFloor != $spurFloor) {
            E(Constant_Status::PARAM_ERROR);
        }
        $staticCardDutyFloorList = Static_Data::getCardDutyFloorList();
        if(empty($staticCardDutyFloorList[$floor])) {
            E(Constant_Status::PARAM_ERROR);
        }

        if(empty($staticCardDutyFloorList[$floor]['cost_num'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        tt_cost_to_exchange(array(array($staticCardDutyFloorList[$floor]['cost_type'], 0, $staticCardDutyFloorList[$floor]['cost_num'])), $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        //更新主卡职业信息
        $nowTime = tt_time();
        $upData['update_time'] = $nowTime;
        Redis('Cards')->setPlayerCardsInfo($playerCardId, $upData, $this->playerExpireTime);

        //更新玩家卡牌战力
        Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($playerCardId));

        $result['exchange'] = $exchangeResult;

        //更新玩家卡牌战力
        Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($playerCardId));
        //日志库记录卡牌职业
        M('Common_Tracer')->trace(Model_Common_Tracer::CARD_RESET_DUTY , $this->uid, $staticCardDutyFloorList[$floor]['cost_num'], $playerCardId, array($dutyMasterId, $dutySpurId, $staticCardDutyFloorList[$floor]['cost_type']));

        return $result;



    }

    /**
     * 检查专职
     * @param $dutyId
     * @return mixed
     * @throws Exception
     */
    private function getCheckDutyInfo($dutyId, $dutyIds, $filed) {
        $staticDutyInfo = Static_Data::getCardDutyInfo($dutyId);

        if(empty($staticDutyInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $floor = $staticDutyInfo['floor'];
        if(empty($dutyIds[$floor])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $currentSpurId = $dutyIds[$floor][$filed];
        $staticCurrentDutyInfo = Static_Data::getCardDutyInfo($currentSpurId);
        /*if($staticCurrentDutyInfo['type'] == $staticDutyInfo['type']) {
            E(Constant_Status::PARAM_ERROR);
        }*/
        if($staticCurrentDutyInfo['stage'] != $staticDutyInfo['stage'] || $staticCurrentDutyInfo['level'] != $staticDutyInfo['level']) {
            E(Constant_Status::PARAM_ERROR);
        }

        return $floor;
    }

    /**
     * 通用展示卡牌信息
     * @param $cardsId
     * @return mixed
     */
    public function showCardsInfo($cardsId) {
        return Redis('Cards')->getPlayerCardsInfo($cardsId, ['card_id', 'name', 'star', 'level', 'duty_ids', 'skin_id', 'skin_time', 'ability', 'show_quality']);
    }

    /**
     * 通用展示NPC卡牌信息
     * @param $npcCardInfo
     * @return array
     */
    public function showNPCCardInfo($npcCardInfo) {
        return [
            'card_id' => $npcCardInfo['card_id'],
            'star' => $npcCardInfo['star'],
            'level' => $npcCardInfo['level'],
            'ability' => $npcCardInfo['ability'],
            'duty_ids' => array(),
            'skin_id' => 0,
        ];
    }

    /**
     * 卡牌传授(不同名卡牌间的培养属性转移：等级 + ..)
     * @param $mainCardsId
     * @param $waitCardsId
     * @return array
     * @throws Exception
     */
    public function setCardImpart($mainCardsId, $waitCardsId){
        $this->addLock();
        if($mainCardsId == $waitCardsId){
            E(Constant_Status::PARAM_ERROR);
        }
        $mainCardInfo = $this->checkGetPlayerCard($mainCardsId);
        $updateCardInfo = $this->checkGetPlayerCard($waitCardsId);
        if(empty($updateCardInfo['level'])){
            E(Constant_Status::PLAYER_CARD_LEVEL_EMPTY);
        }
        //无法传授低等级卡牌
        if($updateCardInfo['level'] <= $mainCardInfo['level']){
            E(Constant_Status::PLAYER_CARD_LEVEL_LOW);
        }
        $mainStaticCard = $this->getStaticCardInfo($mainCardInfo['card_id']);
        $updateStaticCard = $this->getStaticCardInfo($updateCardInfo['card_id']);
        if (empty($updateStaticCard) || empty($mainStaticCard)) {
            E(Constant_Status::CARD_NOT_EXISTS);
        }
        $staticStarDetail = Static_Data::getCardStarInfo($mainStaticCard['quality'], $mainCardInfo['star']);
        //计算专职额外加的等级上限
        if(!empty($mainCardInfo['duty_ids'])) {
            foreach ($mainCardInfo['duty_ids'] as $floor => $dutyIds) {
                foreach ($dutyIds as $dutyId) {
                    if(empty($dutyId)) {
                        continue;
                    }
                    $staticDutyInfo = Static_Data::getCardDutyInfo($dutyId);
                    $staticStarDetail['max_level'] += $staticDutyInfo['add_level'];
                }
            }
        }

        //计算球星生涯额外加的等级上限
        $starStageLevel = M('User_StarCareer')->getStarStageLevel($mainStaticCard['card_member_id']);
        if (!empty($starStageLevel)) {
            $starCareerConfig = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STAR_CAREER, true);
            if (!empty($starCareerConfig['add_card_level'][$starStageLevel])){
                $staticStarDetail['max_level'] += $starCareerConfig['add_card_level'][$starStageLevel];
            }
        }

        //最大等级限制
        if(empty($staticStarDetail['max_level']) || $updateCardInfo['level'] > $staticStarDetail['max_level']){
            E(Constant_Status::PLAYER_CARD_MAX_LEVEL_LIMIT);
        }
        //花钱
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_LEVEL_INTERHIT, true);
        if(empty($config['cost_type']) || empty($config['cost_num'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        //扣除玩家资源
        $exchange = array();
        tt_cost_to_exchange(array(array($config['cost_type'] , 0 , $config['cost_num'])), $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

//        $mainDistPoints = $waitDistPoints = 0;
//        if(!empty($mainCardInfo['points_dist'])){
//            foreach ($mainCardInfo['points_dist'] as $afield => $aNum) {
//                if($aNum <= 0){
//                    continue;
//                }
//                $staticPoints = Static_Data::getCardPoints($afield);
//                for ($i=1; $i<= $aNum;$i++){
//                    $mainDistPoints += $staticPoints['cost_points'][$i-1];
//                }
//            }
//        }
//
//        if(!empty($updateCardInfo['points_dist'])){
//            foreach ($updateCardInfo['points_dist'] as $wfield => $dNum) {
//                if($dNum <= 0){
//                    continue;
//                }
//                $wstaticPoints = Static_Data::getCardPoints($wfield);
//                for ($j=1; $j<= $dNum;$j++){
//                    $waitDistPoints += $wstaticPoints['cost_points'][$j-1];
//                }
//            }
//        }
//        $waitAllPoints = $updateCardInfo['points'] + $waitDistPoints;
//
//        //总点数 - 已分配点数
//        $mainLeftPoints = $waitAllPoints - $mainDistPoints;
//
//        //可分配点数不足
//        if($mainLeftPoints < 0){
//            E(Constant_Status::PLAYER_CARD_MAX_LEVEL_LIMIT);
//        }

        //训练给的点数不需要带过去(训练的等级没有带过去)by 刘宦清
        if(!empty($updateCardInfo['train_level'])){
            $trainPoint = 0;
            for($i=1; $i<=$updateCardInfo['train_level']; $i++){
                $trainLevelRow = Static_Data::getCardProficientTrainLevelInfo(0, $i);
                if(!empty($trainLevelRow['add_point'])){
                    $trainPoint += (int)$trainLevelRow['add_point'];
                }
            }
            if($updateCardInfo['points'] < $trainPoint){//剩余点数少于训练给的点数，不能传承
                E(Constant_Status::CARD_TRAIN_POINT_LESS);
            }
            $updateCardInfo['points'] -= $trainPoint;
        }

        //by@王云飞20231101：用传承卡的点数和分配 覆盖 主卡牌
        $mainCardArr = array(
            'level'=>$updateCardInfo['level'],
            'level_exp'=>$updateCardInfo['level_exp'],
            'points'=>$updateCardInfo['points'],
            'points_dist'=>$updateCardInfo['points_dist'],
        );
        //达到当前最大等级， 多余经验不保留
        if($mainCardArr['level'] >= $staticStarDetail['max_level']){
            $mainCardArr['level_exp'] = 0;
        }

        $updateCardArr = array(
            'level'=>0,
            'level_exp'=>0,
            'points'=>0,
            'points_dist'=>array(),
        );
        //更新等级
        Redis('Cards')->setPlayerCardsInfo($mainCardsId, $mainCardArr, $this->playerExpireTime);
        Redis('Cards')->setPlayerCardsInfo($waitCardsId, $updateCardArr, $this->playerExpireTime);
        Redis('Cards')->addCardsLevelList($this->uid, $mainCardsId, $updateCardInfo['level'], $this->playerExpireTime);
        Redis('Cards')->remCardsLevelList($this->uid, $waitCardsId);

        //更新玩家卡牌战力
        Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($mainCardsId));
        Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($waitCardsId));

        //日志库记录卡牌等级传授
        M('Common_Tracer')->trace(Model_Common_Tracer::CARD_ADD_LEVEL_IMPART, $this->uid, $mainCardsId, $waitCardsId, array($updateCardInfo['level'], $updateCardInfo['level_exp'], $mainCardInfo['level'], $mainCardInfo['level_exp']));

        //记录成就点数(卡牌升级) 等级继承也要触发成就 by 王云飞
        /*if ($mainStaticCard['quality'] != $updateStaticCard['quality']){
            for ($indexLevel = $mainCardInfo['level']+1; $indexLevel <= $mainCardArr['level']; $indexLevel++) {
                M('User_Achievement')->triggerAddAchievement($this->uid, Model_User_Achievement::SUBTYPE_CARD_QUALITY_LEVEL, $mainStaticCard['quality'], $indexLevel);
            }
        }*/

        $result = array(
            'exchange'=>$exchangeResult,
        );
        return $result;
    }

    /**
     * 卡牌继承逻辑（限制同名卡牌）
     * 主卡继承被继承卡牌所有培养属性，赛季数据，荣誉
     * 被继承卡牌变成白板
     * 2.6版本新增，低品质卡为主，继承的材料球卡的品质高于主卡时，无法被继承（by:王云飞）
     * 20241010:V3.1.1:单张卡牌支持多次继承(by:王云飞）
     * @param $mainCardsId
     * @param $inheritCardsId
     * @return array
     * @throws Exception
     */
    public function setCardInherit($mainCardsId, $inheritCardsId) {
        $this->addLock();
        if($mainCardsId == $inheritCardsId){
            E(Constant_Status::PARAM_ERROR);
        }
        //花钱
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_LEVEL_INTERHIT, true);
        if(empty($config['inherit_cost_type']) || empty($config['inherit_cost_num'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $mainCardInfo = $this->checkGetPlayerCard($mainCardsId);
        //20241010:V3.1.1:单张卡牌支持多次继承(by:王云飞）
        if(!empty($mainCardInfo['inherit_id'])){
            //E(Constant_Status::PLAYER_CARD_INHERIT_ONCE);
        }
        //必须是0星卡牌
        if(!empty($mainCardInfo['star'])){
            E(Constant_Status::PLAYER_CARD_LEVEL_STAR_ERROR);
        }
        $mainStaticCard = $this->getStaticCardInfo($mainCardInfo['card_id']);
        $inheritCardInfo = $this->checkGetPlayerCard($inheritCardsId);
        $inheritStaticCard = $this->getStaticCardInfo($inheritCardInfo['card_id']);
        //2.6版本新增，低品质卡为主，继承的材料球卡的品质高于主卡时，无法被继承（by:王云飞）
        if($mainStaticCard['quality'] < $inheritStaticCard['quality']){
            E(Constant_Status::PLAYER_CARD_INHERIT_QUALITY_ERROR);
        }
        //同名卡才能继承
        if (empty($mainStaticCard['card_member_id']) || empty($inheritStaticCard['card_member_id']) || $mainStaticCard['card_member_id'] != $inheritStaticCard['card_member_id']) {
            E(Constant_Status::CARD_NOT_EXISTS);
        }
        //只能继承高战力卡牌
        if($mainCardInfo['ability'] >= $inheritCardInfo['ability']){
            E(Constant_Status::PLAYER_CARD_INHERIT_ABILITY_LIMIT);
        }
        $exchangeResult = $exchange = array();
        //单球员第一次免费，第二次开始扣除玩家资源
        $playerInheritMember = $this->redis->getPlayerCardMember($this->uid, $mainStaticCard['card_member_id'], array('inherit_id'));
        if(empty($playerInheritMember['inherit_id'])){
            $this->redis->setPlayerCardMember($this->uid, $mainStaticCard['card_member_id'], array('inherit_id'=>$mainCardsId), $this->playerExpireTime);
        }else{
            tt_cost_to_exchange(array(array($config['inherit_cost_type'] , 0 , $config['inherit_cost_num'])), $exchange);
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        $mainUpdate = $inheritUpdate = $inherAttrs = array();

        $nowTime = tt_time();
        //log保存玩家继承信息
        $logSaveData = array(
            "player_id"        => $this->uid,
            "card_type"        => Constant_Param::COMMON_CARD_TYPE,
            "main_cards_id"    => $mainCardsId,
            "inherit_cards_id" => $inheritCardsId,
            "create_time"      => $nowTime,
            "table"            => "player_cards_inherit_log",
        );
        //卡牌专精训练
        foreach (array('star','level','level_exp', 'train_level', 'train_attr_type', 'train_pos') as $field){
            $mainCardInfo[$field] = $mainUpdate[$field] = $logSaveData[$field] = $inheritCardInfo[$field];
            $inheritCardInfo[$field] = $inheritUpdate[$field] = 0;
        }

        foreach (Constant_HashMap::$cardFightAttrs as $attr){
            $mainCardInfo[$attr] = $mainUpdate[$attr] = $inherAttrs[$attr] = $inheritCardInfo[$attr];
            $inheritCardInfo[$attr] = $inheritUpdate[$attr] = $inheritStaticCard[$attr];
        }
        $mainUpdate['inherit_id'] = $inheritCardsId;
        $mainUpdate['points'] = $logSaveData['points'] = $inheritCardInfo['points'];
        $mainUpdate['points_dist'] = $inheritCardInfo['points_dist'];
        $mainUpdate['factor_list'] = $inheritCardInfo['factor_list'];
        $mainUpdate['duty_factor_list'] = $inheritCardInfo['duty_factor_list'];
        $mainUpdate['duty_ids'] = $inheritCardInfo['duty_ids'];
        $mainUpdate['star_career_factor_list'] = $inheritCardInfo['star_career_factor_list'];

        $logSaveData['points_dist'] = json_encode($inheritCardInfo['points_dist']);
        $logSaveData['factor_list'] = json_encode($inheritCardInfo['factor_list']);
        $logSaveData['duty_factor_list'] = json_encode($inheritCardInfo['duty_factor_list']);
        $logSaveData['duty_ids'] = json_encode($inheritCardInfo['duty_ids']);
        $logSaveData['star_career_factor_list'] = json_encode($inheritCardInfo['star_career_factor_list']);

        $inheritUpdate['points'] = 0;
        $inheritUpdate['points_dist'] = array();
        $inheritUpdate['factor_list'] = array();
        $inheritUpdate['duty_factor_list'] = array();
        $inheritUpdate['duty_ids'] = array();
        $inheritUpdate['star_career_factor_list'] = array();

        //荣誉继承
        M('User_Honor')->inherit($mainCardsId, $inheritCardsId);

        //赛季统计数据继承($inheritCardId的数据修改成$mainCardsId的数据)
        M('User_Season')->inherit($mainCardsId, $inheritCardsId, $inheritCardInfo);

        //继承专精培养
        M('User_CardTrain')->inherit($mainCardsId, $inheritCardsId, Constant_Param::COMMON_CARD_TYPE);

        //继承球员特训
        M('User_CardTraining')->setInheritTraining($mainCardsId, $inheritCardsId);

        //更新
        Redis('Cards')->setPlayerCardsInfo($mainCardsId, $mainUpdate, $this->playerExpireTime);
        Redis('Cards')->setPlayerCardsInfo($inheritCardsId, $inheritUpdate, $this->playerExpireTime);

        if ($mainUpdate['level']) {
            Redis('Cards')->addCardsLevelList($this->uid, $mainCardsId, $mainUpdate['level'], $this->playerExpireTime);
        }
        Redis('Cards')->remCardsLevelList($this->uid, $inheritCardsId);

        //卡牌生涯
        $stageTypes = [];
        foreach ([self::CAREER_TYPE_MAX, self::CAREER_TYPE_TOTAL] as $type) {
            foreach ([Model_User_Season::STAGE_TYPE_1, Model_User_Season::STAGE_TYPE_2, Model_User_Season::STAGE_TYPE_3] as $stage) {
                $stageTypes[] = [$type, $stage];
            }
        }
        $careers = Redis('Cards')->getCareers($inheritCardsId, $stageTypes);
        foreach ($careers as $k => $career) {
            if (!empty($career)) {
                $career['player_id'] = $this->uid;
                Redis('Cards')->setCareer($mainCardsId, $stageTypes[$k][0], $stageTypes[$k][1], $career, $this->playerExpireTime);
            }
            Redis('Cards')->delCareer($inheritCardsId, $stageTypes[$k][0], $stageTypes[$k][1]);
        }

        //更新战力
        Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($mainCardsId));
        Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($inheritCardsId));
        //日志库记录卡牌继承
        M('Common_Tracer')->trace(Model_Common_Tracer::CARD_SET_INHERIT, $this->uid, $mainCardsId, $inheritCardsId, array($mainStaticCard['card_member_id'], $mainStaticCard['quality'], $inheritStaticCard['quality']));
        //保存玩家卡牌继承十维信息
        $logSaveData['inher_attrs'] = json_encode($inherAttrs);
        Redis('Tracer')->addLog($logSaveData);

        $result = array(
            'exchange'=>$exchangeResult,
            'main_cards_id'=>$mainCardsId,
            'inherit_cards_id'=>$inheritCardsId,
        );
        return $result;
    }

    /**
     * 继承效果预览
     * @param $mainCardsId
     * @param $inheritCardsId
     * @return array
     * @throws Exception
     */
    public function previewInherit($mainCardsId, $inheritCardsId){
        $this->addLock();
        if($mainCardsId == $inheritCardsId){
            E(Constant_Status::PARAM_ERROR);
        }
        $mainCardInfo = $this->checkGetPlayerCard($mainCardsId);
        if(!empty($mainCardInfo['inherit_id'])){
        //    E(Constant_Status::PLAYER_CARD_INHERIT_ONCE);
        }
        //必须是0星卡牌
        if(!empty($mainCardInfo['star'])){
            E(Constant_Status::PLAYER_CARD_LEVEL_STAR_ERROR);
        }
        $mainStaticCard = $this->getStaticCardInfo($mainCardInfo['card_id']);
        $inheritCardInfo = $this->checkGetPlayerCard($inheritCardsId);
        $inheritStaticCard = $this->getStaticCardInfo($inheritCardInfo['card_id']);
        //同名卡才能继承
        if (empty($mainStaticCard['card_member_id']) || empty($inheritStaticCard['card_member_id']) || $mainStaticCard['card_member_id'] != $inheritStaticCard['card_member_id']) {
            E(Constant_Status::CARD_NOT_EXISTS);
        }

        foreach (array('star','level','level_exp','duty_ids','points','points_dist','factor_list','duty_factor_list', 'train_level', 'train_attr_type', 'train_pos', 'star_career_factor_list') as $field){
            $mainCardInfo[$field] = $inheritCardInfo[$field];
            if($field == 'points_dist' || $field == 'factor_list' || $field == 'duty_factor_list' || $field == 'duty_ids'){
                $inheritCardInfo[$field] = array();
            }else{
                $inheritCardInfo[$field] = 0;
            }
        }

        foreach (Constant_HashMap::$cardFightAttrs as $attr){
            $mainCardInfo[$attr] = $inheritCardInfo[$attr];
            $inheritCardInfo[$attr] = 0;
        }

        //特训
        M('User_CardTraining')->getTotalAttrNum($inheritCardsId, $mainStaticCard);

        $this->getCardAbilityAttr($mainCardInfo, $mainStaticCard);
        $this->getCardAbilityAttr($inheritCardInfo, $inheritStaticCard);
        $result = array(
            'main_card'=>$mainCardInfo,
            'inherit_card'=>$inheritCardInfo,
        );
        return $result;
    }

    /**
     * buff处理(所有的buff处理都在这里)
     * @param array $staticCardInfo 白板卡属性
     * @param $attrs
     * @param $buffIdList
     */
    private function buffAttrs($staticCardInfo, &$attrs, $buffIdList, $isFight = false, $addRate = 0) {
        $buffList = [];
        foreach ($buffIdList as $buffRow) {
            if (empty($buffRow['id'])){
                continue;
            }
            if (!isset($buffList[$buffRow['id']])) {
                $buffList[$buffRow['id']] = 0;
            }
            $buffList[$buffRow['id']] = bcadd($buffList[$buffRow['id']], $buffRow['multiple'], 4);
        }

        //只有buff会增加|减少罚球精度
        $attrs['free_throw_accuracy'] = $staticCardInfo['free_throw_accuracy'];
        $buffAttrs = Constant_HashMap::$cardFightAttrs;
        $buffAttrs[] = 'free_throw_accuracy';

        //百分比BUFF效果值 = (白板属性 + 基础加成BUFF) * 此百分比
        $ratioStaticBuffs = $baseBuffAttr = [];
        // 统计当前卡牌自身触发的特性对战 buff（用于 target_pos_list=99）
        // 结构来源：Lineup::getLineupCards() 会把 feature_match_buff_ids 合并到每张卡信息里
        $featureMatchBuffCount = [];
        if (!empty($attrs['feature_match_buff_ids']) && is_array($attrs['feature_match_buff_ids'])) {
            foreach ($attrs['feature_match_buff_ids'] as $featurePosBuffIds) {
                if (!is_array($featurePosBuffIds)) {
                    continue;
                }
                foreach ($featurePosBuffIds as $featureBuffId) {
                    $featureBuffId = (int)$featureBuffId;
                    if ($featureBuffId > 0) {
                        if (!isset($featureMatchBuffCount[$featureBuffId])) {
                            $featureMatchBuffCount[$featureBuffId] = 0;
                        }
                        $featureMatchBuffCount[$featureBuffId] += 1;
                    }
                }
            }
        }

        foreach ($buffList as $buffId => $num) {
            $staticBuffInfo = Static_Data::getBuffInfo($buffId);
            //指定位置才能生效
            if($staticBuffInfo['target_pos_list']) {
                if($staticBuffInfo['target_pos_list'] == 99 && !empty($attrs['player_id'])){//不限位置但只能加在当前位置的卡牌拥有此buff才行
                    // 99: 仅当前卡牌自身特性触发出的对战buff生效
                    $selfFeatureNum = (int)($featureMatchBuffCount[(int)$buffId] ?? 0);
                    if ($selfFeatureNum <= 0) {
                        continue;
                    }
                    // 注意：$buffList 里是“全局汇总后的叠加次数”，会把别的卡触发的同 id 也算进来；
                    // 对 99 类型，必须改为只按当前卡自身触发次数生效。
                    $num = $selfFeatureNum;
                }else{
                    $targetPosList = explode(',', $staticBuffInfo['target_pos_list']);
                    if (!(in_array($staticCardInfo['position'], $targetPosList) || ($staticCardInfo['pos_options'] && in_array($staticCardInfo['pos_options'], $targetPosList)))) {
                        continue;
                    }
                }
            }
            $staticBuffInfo['_num'] = $num;
            if(!$staticBuffInfo['is_ratio']) {
                foreach ($buffAttrs as $field) {
                    if(!empty($staticBuffInfo[$field])) {
                        if ($staticBuffInfo['is_debuff']) {
                            $staticBuffInfo[$field] = -$staticBuffInfo[$field];
                        }
                        //$staticBuffInfo[$field] *= $staticBuffInfo['_num'];
                        $staticBuffInfo[$field] = intval(bcmul($staticBuffInfo[$field], $staticBuffInfo['_num'], 0));

                        if (!isset($attrs[$field])) {
                            $attrs[$field] = 0;
                        }

                        if ($staticBuffInfo['is_base_bonus']) {
                            if (!isset($baseBuffAttr[$field])) {
                                $baseBuffAttr[$field] = 0;
                            }
                            $attrs[$field] += $staticBuffInfo[$field];
                            $baseBuffAttr[$field] += $staticBuffInfo[$field];
                        } else {
                            //计算战力或比赛，都要计算本buff加成
                            if ($isFight || $staticBuffInfo['is_ability']) {
                                $attrs[$field] += $staticBuffInfo[$field];
                            }
                        }
                    }
                }
            } else {
                $ratioStaticBuffs[] = $staticBuffInfo;
            }
        }

        $ratioBuffAttr = [];
        foreach ($ratioStaticBuffs as $staticBuffInfo) {
            foreach ($buffAttrs as $field) {
                if ($staticBuffInfo['is_debuff']) {
                    $staticBuffInfo[$field] = -$staticBuffInfo[$field];
                }
                //$staticBuffInfo[$field] *= $staticBuffInfo['_num'];
                $staticBuffInfo[$field] = bcmul($staticBuffInfo[$field], $staticBuffInfo['_num'], 4);

                if (!empty($staticBuffInfo[$field])) {
                    if (!isset($ratioBuffAttr[$field])) {
                        $ratioBuffAttr[$field] = 0;
                    }
                    if(!empty($staticCardInfo['feature_pos_num'])){//槽位卡，需要取卡库面板
                        $ratioBuffAttr[$field] += bcdiv(bcmul($attrs[$field] + 0, $staticBuffInfo[$field]), 100, 2);
                    }else{
                        $ratioBuffAttr[$field] += bcdiv(bcmul($staticCardInfo[$field] + ($baseBuffAttr[$field] ?? 0), $staticBuffInfo[$field]), 100, 2);
                    }
                }
            }
        }
        if ($ratioBuffAttr) {
            foreach ($buffAttrs as $field) {
                if (isset($ratioBuffAttr[$field])) {
                    $attrs[$field] += (int)$ratioBuffAttr[$field];
                }
            }
        }

        //如果有加成(负数代表衰减)[合同不足时，下降到0.2，该值为-0.8]
        //只算10维的加成,罚球精度不参与衰减
        if ($addRate) {
            foreach (Constant_HashMap::$cardFightAttrs as $field) {
                $attrs[$field] += (int)($attrs[$field] * $addRate);
            }
        }
    }

    /**
     * 获取同球员卡牌列表
     * 排序(是否拥有+战力)
     * @param $cardMemberId
     * @return array
     * @throws Exception
     */
    public function getCardMemberList($cardMemberId, $quality = 0){
        $cardMember = Static_Data::getCardMemberInfo($cardMemberId);
        if(empty($cardMember)){
            E(Constant_Status::PARAM_ERROR);
        }
        $pieceCardId = Static_Data::getMemberPieceCardId($cardMemberId);
        $memberCardList = Static_Data::getCardByCardMemberId($cardMemberId);
        $list = array();
        if($memberCardList){
            //玩家图鉴
            $playerCardGroupList = Redis('CardGroup')->getPlayerCardGroupList($this->uid);
            foreach ($memberCardList as $staticCardId =>$info){
                if(!empty($info['is_feature'])){
                    continue;
                }
                if($quality && (empty($info['quality']) || $info['quality'] != $quality)){
                    continue;
                }
                $isHave = in_array($staticCardId, $playerCardGroupList) ?1:0;
                //闪耀蓝卡 || 铁卡, 按出蓝卡的时间倒序
                $tmp = array(
                    'card_id'=>$staticCardId,
                );
                if($quality == Constant_Param::CARD_QUALITY_SHINE){
                    $tmp['info'] = Static_Data::getCardShineInfo($staticCardId);
                    if(empty($tmp['info'])){
                        continue;
                    }
                    $sort = sprintf("%10d", $tmp['info']['match_time']);
                }else if($quality == Constant_Param::CARD_QUALITY_IRON){
                    $tmp['info'] = Static_Data::getCardIronInfo($staticCardId);
                    if(empty($tmp['info'])){
                        continue;
                    }
                    $sort = sprintf("%10d", $tmp['info']['match_time']);
                }else{
                    if ($staticCardId == $pieceCardId){
                        $isHave = 1;
                    }
                    $sort = $isHave .  sprintf("%04d", $info['ability']);
                    $tmp['is_default'] = $staticCardId == $pieceCardId?1:0;
                }
                $tmp['is_have'] = $isHave;
                $tmp['sort'] = intval($sort);
                $list[] = $tmp;
            }
        }
        if($list){
            $list = tt_array_sort($list , 'sort' ,'SORT_DESC');
        }
        $result = array(
            'list'=>$list,
        );
        return $result;
    }

    /**
     * 卡牌占用玩法
     * @param $cardsId
     * @return array[]|int
     * @throws Exception
     */
    public function getCardsPurpose($mainCardsId) {
        $list = array();
        $this->checkGetPlayerCard($mainCardsId);
        $lineupIds = Redis("Lineup")->getPlayerCardsLineupList($this->uid, $mainCardsId);
        if(!empty($lineupIds)){
            foreach ($lineupIds as $lineupId){
                $lineupInfo = Redis("Lineup")->getLineupInfo($lineupId, array('type', 'player_id'));
                if(empty($lineupInfo['player_id']) || $lineupInfo['player_id'] != $this->uid){
                    continue;
                }
                $inPos = 0;
                $lineupfos = Redis("Lineup")->getLineupCardsInfos($lineupId, array(1,2,3,4,5,6,7,8,9,10), ['cards_id']);
                foreach ($lineupfos as $posIndex =>$lineupCards) {
                    if (!empty($lineupCards['cards_id']) && $lineupCards['cards_id'] == $mainCardsId) {
                        $inPos = $posIndex + 1;
                        break;
                    }
                }
                if(!$inPos){
                    continue;
                }
                $lineupType = $lineupInfo['type'];
                if(empty($list[$lineupType])) {
                    $list[$lineupType] = [
                        'type' => $lineupType,
                        'in_pos' => [],
                        'lineup_ids' => [],
                    ];
                }
                $list[$lineupType]['in_pos'][] = $inPos;
                $list[$lineupType]['lineup_ids'][] = $lineupId;
            }
        }
        if(!empty($list)) {
            $list = array_values($list);
        }
        $result = array(
            'list' => $list,
        );
        return $result;
    }

    /**
     * [已废弃] 天赋列表（旧版：专职/球星生涯/VIP）
     * @param $playerCardId
     * @param $gatherType 0升星 1职业
     * @param int $cardType 0 普通卡牌 2球探卡牌
     * @return array|int
     * @throws Exception
     */
    public function getFactorListLegacy($playerCardId, $gatherType, $cardType = Constant_Param::COMMON_CARD_TYPE) {
        $playerCardInfo = $this->checkGetPlayerCard($playerCardId);
        $quality = 0;
        if(!empty($gatherType)) {
            //球星生涯
            if ($gatherType == self::STAR_CAREER_FACTOR_TYPE){
                $staticCardInfo = Static_Data::getCardInfo($playerCardInfo['card_id']);
                $quality = $staticCardInfo['quality'];
                //上次刷新没保存的天赋
                $addFactorInfo = Redis('Cards')->getPlayerLastStarCareerFactoryBuff($playerCardId);

                //获取球星生涯阶段
                $level = M('User_StarCareer')->getStarStageLevel($staticCardInfo['card_member_id']);
                $starCareerFactorList = $playerCardInfo['star_career_factor_list'];

                //过滤
                $playerFactorList = array();
                foreach ($starCareerFactorList as $factorId =>$info) {
                    $factorInfo = Static_Data::getCardFactorInfo($factorId);
                    if($factorInfo['type'] != $gatherType) {
                        continue;
                    }
                    $playerFactorList[$factorId] = $info;
                }
            }else{//专职天赋
                $staticCardInfo = Static_Data::getCardInfo($playerCardInfo['card_id']);
                $quality = $staticCardInfo['quality'];
                //上次刷新没保存的天赋
                $addFactorInfo = Redis('Cards')->getPlayerLastDutyFactoryBuff($playerCardId);
                //获取玩家职业总等级
                $playerDutyIds = array();
                //计算专职额外加的等级上限
                if(!empty($playerCardInfo['duty_ids'])) {
                    foreach ($playerCardInfo['duty_ids'] as $floor => $dutyIds) {
                        foreach ($dutyIds as $dutyId) {
                            if(empty($dutyId)) {
                                continue;
                            }
                            $playerDutyIds[$dutyId] = $dutyId;
                        }
                    }
                }
                $level = $this->getPlayerDutyLevel($playerDutyIds);
                $dutyFactorList = $playerCardInfo['duty_factor_list'];

                //过滤
                $playerFactorList = array();
                foreach ($dutyFactorList as $factorId =>$info) {
                    $factorInfo = Static_Data::getCardFactorInfo($factorId);
                    if($factorInfo['type'] != $gatherType) {
                        continue;
                    }
                    $playerFactorList[$factorId] = $info;
                }
            }
        } else {
            //上次刷新没保存的天赋
            $addFactorInfo = Redis('Cards')->getPlayerLastFactoryBuff($playerCardId);
            $level = $playerCardInfo['star'];
            $playerFactorList = $playerCardInfo['factor_list'];
        }

        $staticFactorList = Static_Data::getCardFactorList($gatherType, $cardType, $quality);
        if(empty($staticFactorList)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $factorList = $lastFactorInfo = array();
        if(!empty($addFactorInfo)) {
            $factorBuffList = Static_Data::getCardFactorBuffList($addFactorInfo['card_factor_id']);
            foreach ($factorBuffList as $factorBuffId) {
                $factorInfo = Static_Data::getCardFactorBuffInfo($factorBuffId);
                $info['id'] = $factorInfo['id'];
                $info['buff_id'] = $factorInfo['buff_id'];
                $info['icon'] = $factorInfo['icon'];
                $info['title'] = $factorInfo['title'];
                $info['attr_type'] = $factorInfo['attr_type'];
                $info['is_check'] = 0;
                if(!empty($factorInfo['weight_' . $addFactorInfo['type']])) {
                    $info['is_check'] = 1;
                }
                $factorList[] = $info;
            }
            //最后一次未保存的天赋
            $lastFactorInfo = array(
                'last_factor_list' => !empty($addFactorInfo['info']) ? json_decode($addFactorInfo['info'], true) : array(),
                'card_factor_id' => $addFactorInfo['card_factor_id'] ?? 0,
                'type' => $addFactorInfo['type'] ?? 0,
            );
        }

        $firstFactorId = current($staticFactorList);
        $list = array();
        foreach ($staticFactorList as $factorId) {
            $factorInfo = Static_Data::getCardFactorInfo($factorId);
            $info['id'] = $factorInfo['id'];
            $info['star'] = $factorInfo['star'];

            $info['has_star'] = $info['is_join'] = 0;
            if($level >= $factorInfo['star']) {
                $info['has_star'] = 1;
                if(empty($playerFactorList) && $factorId == $firstFactorId) {
                    $info['is_join'] = 1;
                } else {
                    if(!empty($playerFactorList[$factorId])) {
                        $info['is_join'] = 1;
                    }
                    if(!empty($playerFactorList[$factorInfo['pre_id']])) {
                        $info['is_join'] = 1;
                    }
                }
            }

            $info['detail_list'] = array();
            //每层的天赋对应buff
            for ($i = 0; $i < $factorInfo['num']; $i ++) {
                $info['detail_list'][$i] = array();
                if(!empty($playerFactorList[$factorId])) {
                    $staticFactorBuffInfo = Static_Data::getCardFactorBuffInfo($playerFactorList[$factorId][$i]);
                    $info['detail_list'][$i]['title'] = $staticFactorBuffInfo['title'];
                    $info['detail_list'][$i]['buff_id'] = $staticFactorBuffInfo['buff_id'];
                    $info['detail_list'][$i]['icon'] = $staticFactorBuffInfo['icon'];
                }
            }

            //普通类型消耗
            $info['cost_1']['type'] = $factorInfo['cost_type_1'];
            $info['cost_1']['num'] = $factorInfo['cost_num_1'];

            //高级消耗
            $info['cost_2']['type'] = $factorInfo['cost_type_2'];
            $info['cost_2']['num'] = $factorInfo['cost_num_2'];

            //vip消耗
            $info['cost_3']['type'] = $factorInfo['cost_type_3'];
            $info['cost_3']['num'] = $factorInfo['cost_num_3'];
            $list[] = $info;
        }

        //vip
        $vipPrivilege = Static_Data::getVipPrivilegeInfo(Model_User_VipPrivilege::CP_CARD_FULL_PERCENT_FACTOR);
        $maxVipLevel = Static_Data::getMaxVipLevel();
        $unlockVip = 0;
        for($i = 0; $i <= $maxVipLevel; $i ++) {
            if(!empty($vipPrivilege['vip' . $i])) {
                $unlockVip = $i;
                break;
            }
        }
        //是否跳过动画
        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('is_skip_factor'));
        return array(
            'list' => $list,
            'last_factor_info' => $lastFactorInfo,
            'factor_list' => $factorList,
            'unlock_vip' => $unlockVip,
            'is_skip' => (int)$playerExtraInfo['is_skip_factor']
        );
    }
    

    /**
     * 天赋列表
     * 改动点：
     * - 栏位数量按球员品质映射（铜卡4/银卡4/金卡8/铂金10/蓝冠12/巅峰14/传奇16）
     * - 统一使用球员星级作为解锁条件（去掉了专职/球星生涯分支）
     * - 只返回已解锁组 + 下一组解锁条件（不再返回全部层）
     * - 去掉了 VIP 刷新逻辑（cost_3 / unlock_vip）
     * - 去掉了跳转动画标记（由前端控制）
     * 兼容旧客户端字段：last_factor_info、factor_list、unlock_vip、is_skip（多槽暂存时见 resolveLegacyLastFactorInfo）
     * @param $playerCardId  玩家卡牌ID
     * @param int $cardFactorId 可选，指定哪个槽位的暂存映射到 last_factor_info（对应旧 factor_id 参数）
     * @return array
     */
    public function getFactorList($playerCardId, $cardFactorId = 0) {
        $playerCardInfo = $this->checkGetPlayerCard($playerCardId);
        $staticCardInfo = Static_Data::getCardInfo($playerCardInfo['card_id']);

        $quality = $staticCardInfo['quality'];
        $starLevel = $playerCardInfo['star'];

        $allSlotTempData = Redis('Cards')->getAllPlayerNewLastSlotFactoryBuff($playerCardId);

        $playerFactorList = $playerCardInfo['factor_list'] ?? [];

        $staticFactorIds = Static_Data::getCardFactorList(0, Constant_Param::COMMON_CARD_TYPE, $quality);
        if (empty($staticFactorIds)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $slotTempData = [];
        if (!empty($allSlotTempData)) {
            foreach ($allSlotTempData as $factorId => $tempData) {
                $lastFactorList = [];
                if (!empty($tempData['info'])) {
                    $rawList = is_array($tempData['info']) ? $tempData['info'] : (json_decode($tempData['info'], true) ?: []);
                    // last_factor_list 使用与 detail_list 一致的完整结构，供前端直接展示
                    foreach ($rawList as $buffId) {
                        if (!empty($buffId)) {
                            $buffInfo = Static_Data::getCardFactorBuffInfo($buffId);
                            $lastFactorList[] = [
                                'title'   => $buffInfo['title'] ?? '',
                                'buff_id' => $buffInfo['buff_id'] ?? 0,
                                'icon'    => $buffInfo['icon'] ?? '',
                            ];
                        }
                    }
                }
                $slotTempData[(int)$factorId] = [
                    'last_factor_list' => $lastFactorList,
                    'type'             => $tempData['type'] ?? 0,
                ];
            }
        }

        $list = [];
        $firstFactorId = current($staticFactorIds);

        foreach ($staticFactorIds as $idx => $factorId) {
            $factorInfo = Static_Data::getCardFactorInfo($factorId);

            $info = [
                'id'         => $factorInfo['id'],
                'slot_index' => $idx + 1,
                'star'       => $factorInfo['star'],
                'has_star'   => 0,
                'is_join'    => 0,
                'detail_list' => [],
            ];

            if ($starLevel >= $factorInfo['star']) {
                $info['has_star'] = 1;
                if (!empty($playerFactorList[$factorId])) {
                    $info['is_join'] = 1;
                } elseif (empty($playerFactorList) && $factorId == $firstFactorId) {
                    $info['is_join'] = 1;
                } elseif (!empty($playerFactorList[$factorInfo['pre_id']])) {
                    $info['is_join'] = 1;
                }
            }

            // detail_list 仅展示已确认 factor_list；未确认刷新结果只放在 temp_data，避免重进界面误判为已替换
            $info['detail_list'] = $this->buildFactorDetailList($factorInfo,$this->getSlotFactorBuffList($playerFactorList, $factorId));

            $info['cost_1'] = [
                'type' => $factorInfo['cost_type_1'],
                'num'  => $factorInfo['cost_num_1'],
            ];
            $info['cost_2'] = [
                'type' => $factorInfo['cost_type_2'],
                'num'  => $factorInfo['cost_num_2'],
            ];

            $info['has_temp'] = isset($slotTempData[(int)$factorId]) ? 1 : 0;
            if ($info['has_temp']) {
                $info['temp_data'] = $slotTempData[(int)$factorId];
            }

            $list[] = $info;
        }

        $lastFactorInfo = $this->resolveLegacyLastFactorInfo($slotTempData, $cardFactorId);
        $factorListCompat = [];
        if (!empty($lastFactorInfo)) {
            $factorListCompat = $this->buildFactorWeightListForCompat(
                $lastFactorInfo['card_factor_id'],
                $lastFactorInfo['type']
            );
        }
        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, ['is_skip_factor']);

        return [
            'list'             => $list,
            'slot_temp_data'   => $slotTempData,
            'last_factor_info' => $lastFactorInfo,
            'factor_list'      => $factorListCompat,
            'unlock_vip'       => 0,
            'is_skip'          => (int)($playerExtraInfo['is_skip_factor'] ?? 0),
        ];
    }

    /**
     * 旧版 getFactorList：从未确认暂存中取一条 last_factor_info（整卡曾只有一条）
     * @param array $slotTempData [cardFactorId => ['last_factor_list','type'], ...]
     * @param int   $preferFactorId 优先槽位，对应旧接口 factor_id / card_factor_id
     */
    private function resolveLegacyLastFactorInfo(array $slotTempData, $preferFactorId = 0) {
        if (empty($slotTempData)) {
            return [];
        }
        $factorId = 0;
        if ($preferFactorId && isset($slotTempData[(int)$preferFactorId])) {
            $factorId = (int)$preferFactorId;
        } else {
            $keys = array_keys($slotTempData);
            $factorId = (int)end($keys);
        }
        $temp = $slotTempData[$factorId];
        return [
            'last_factor_list' => $temp['last_factor_list'] ?? [],
            'card_factor_id'   => $factorId,
            'type'             => $temp['type'] ?? 0,
        ];
    }

    /**
     * 旧版 factor_list：当前槽位刷新权重池（有 last_factor_info 时一并返回）
     */
    private function buildFactorWeightListForCompat($cardFactorId, $type) {
        $factorList = [];
        $factorBuffList = Static_Data::getCardFactorBuffList($cardFactorId);
        foreach ($factorBuffList as $factorBuffId) {
            $buffInfo = Static_Data::getCardFactorBuffInfo($factorBuffId);
            $factorList[] = [
                'id'        => $buffInfo['id'],
                'buff_id'   => $buffInfo['buff_id'],
                'icon'      => $buffInfo['icon'],
                'title'     => $buffInfo['title'],
                'attr_type' => $buffInfo['attr_type'],
                'is_check'  => !empty($buffInfo['weight_' . $type]) ? 1 : 0,
            ];
        }
        return $factorList;
    }

    /**
     * 随机刷新天赋
     * @param $playerCardId
     * @param $cardFactorId
     * @param $type 1普通随机 2高级随机
     * @return array
     */
    public function factor($playerCardId, $cardFactorId, $type) {
        $this->addLock();
        $playerCardInfo = $this->checkGetPlayerCard($playerCardId);
        $staticFactorInfo = Static_Data::getCardFactorInfo($cardFactorId);
        if (empty($staticFactorInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }

        if (!empty($staticFactorInfo['quality'])) {
            $staticCardInfo = Static_Data::getCardInfo($playerCardInfo['card_id']);
            if ($staticCardInfo['quality'] != $staticFactorInfo['quality']) {
                E(Constant_Status::PARAM_ERROR);
            }
        }

        if ($type > 2 || empty($staticFactorInfo['cost_type_' . $type]) || empty($staticFactorInfo['cost_num_' . $type])) {
            E(Constant_Status::CONFIG_ERROR);
        }
        if ($type == 2 && (empty($staticFactorInfo['cost_type_1']) || empty($staticFactorInfo['cost_num_1']))) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $level = $playerCardInfo['star'];
        $playerFactorList = $playerCardInfo['factor_list'] ?? [];

        if ($level < $staticFactorInfo['star']) {
            E(Constant_Status::FACTOR_STAR_LESS);
        }

        if (!empty($staticFactorInfo['pre_id']) && empty($playerFactorList[$staticFactorInfo['pre_id']])) {
            E(Constant_Status::FACTOR_MASTER_UNLOCK_PRE_FLOOR);
        }

        $factorBuffList = Static_Data::getCardFactorBuffList($cardFactorId);
        if (empty($factorBuffList)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $factorList = $factorWeightList = [];
        foreach ($factorBuffList as $factorBuffId) {
            $factorInfo = Static_Data::getCardFactorBuffInfo($factorBuffId);
            $info = [
                'id'        => $factorInfo['id'],
                'buff_id'   => $factorInfo['buff_id'],
                'icon'      => $factorInfo['icon'],
                'title'     => $factorInfo['title'],
                'attr_type' => $factorInfo['attr_type'],
                'is_check'  => !empty($factorInfo['weight_' . $type]) ? 1 : 0,
            ];
            $factorList[] = $info;
            if (!empty($factorInfo['weight_' . $type])) {
                $factorWeightList[$factorBuffId] = $factorInfo['weight_' . $type];
            }
        }

        if (empty($factorWeightList)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $attrFactorBuffList = Static_Data::getAttrCardFactorBuffList($cardFactorId, $type);
        $rollNum = (int)($staticFactorInfo['num'] ?? 0);
        if ($rollNum < 1) {
            $rollNum = 1;
        }
        $factorBuffList = [];
        for ($i = 0; $i < $rollNum; $i++) {
            $id = tt_random_by_weight($factorWeightList);
            if ($id <= 0) {
                E(Constant_Status::CONFIG_ERROR);
            }
            $info = Static_Data::getCardFactorBuffInfo($id);
            if (!empty($attrFactorBuffList[$info['attr_type']])) {
                foreach ($attrFactorBuffList[$info['attr_type']] as $sameFactorId) {
                    unset($factorWeightList[$sameFactorId]);
                }
            }
            $factorBuffList[$i] = $id;
        }

        $exchange = [];
        if ($type == 1) {
            tt_cost_to_exchange([[$staticFactorInfo['cost_type_1'], 0, $staticFactorInfo['cost_num_1']]], $exchange);
        } else {
            tt_cost_to_exchange([[$staticFactorInfo['cost_type_1'], 0, $staticFactorInfo['cost_num_1']]], $exchange);
            $costType2 = $staticFactorInfo['cost_type_2'];
            $costNum2 = $staticFactorInfo['cost_num_2'];
            if ($costType2 == Constant_Param::RESOURCE_TYPE_FACTOR_TICKET) {
                $playerResource = Redis('Resource')->getById($this->uid, ['factor_ticket', 'diamond']);
                if ($playerResource['factor_ticket'] < $costNum2) {
                    M('User_Resource')->diamondDeduction($costType2, $costNum2, $exchange);
                } else {
                    tt_cost_to_exchange([[$costType2, 0, $costNum2]], $exchange);
                }
            } else {
                tt_cost_to_exchange([[$costType2, 0, $costNum2]], $exchange);
            }
        }
        $exchangeResult = M('User_Player')->exchange($exchange);

        // 与老接口一致：该槽位尚无有效已确认天赋时，直接写入 factor_list
        if (!$this->slotHasConfirmedFactor($playerFactorList, $cardFactorId)) {
            $playerFactorList[$cardFactorId] = $factorBuffList;
            Redis('Cards')->setPlayerCardsInfo($playerCardId, ['factor_list' => $playerFactorList], $this->playerExpireTime);
            Redis('Cards')->triggerUpPlayerCardAbility($this->uid, [$playerCardId]);
            $isChange = 0;
        } else {
            $data = [
                'type'            => $type,
                'card_factor_id'  => $cardFactorId,
                'info'            => json_encode($factorBuffList),
            ];
            Redis('Cards')->addPlayerNewLastSlotFactoryBuff($playerCardId, $cardFactorId, $data);
            $this->commitNewFactorRedis();
            $isChange = 1;
        }

        $currentBuffDetails = [];
        if (!empty($playerFactorList[$cardFactorId])) {
            foreach ($playerFactorList[$cardFactorId] as $buffId) {
                $buffInfo = Static_Data::getCardFactorBuffInfo($buffId);
                $currentBuffDetails[] = [
                    'id'        => $buffInfo['id'] ?? 0,
                    'buff_id'   => $buffInfo['buff_id'] ?? 0,
                    'icon'      => $buffInfo['icon'] ?? '',
                    'title'     => $buffInfo['title'] ?? '',
                    'attr_type' => $buffInfo['attr_type'] ?? 0,
                ];
            }
        }

        $newBuffDetails = [];
        foreach ($factorBuffList as $buffId) {
            $buffInfo = Static_Data::getCardFactorBuffInfo($buffId);
            $newBuffDetails[] = [
                'id'        => $buffInfo['id'] ?? 0,
                'buff_id'   => $buffInfo['buff_id'] ?? 0,
                'icon'      => $buffInfo['icon'] ?? '',
                'title'     => $buffInfo['title'] ?? '',
                'attr_type' => $buffInfo['attr_type'] ?? 0,
            ];
        }

        $nowTime = tt_time();
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_FACTOR_TIMES      => 1,
            Constant_Param::ACTIVITY_FACTOR_TYPE_TIMES => 1,
        ], $this->uid, $nowTime, [
            Constant_Param::ACTIVITY_FACTOR_TYPE_TIMES => [$type, $staticFactorInfo['floor']],
        ], tt_monday_date_format());

        M('Common_Tracer')->trace(Model_Common_Tracer::CARD_ADD_FACTOR, $this->uid, $cardFactorId, $playerCardId, $factorBuffList);

        return [
            'exchange'             => $exchangeResult,
            'is_change'            => $isChange,
            'factor_list'          => $factorList,
            'add_list'             => $factorBuffList,
            'current_buff_details' => $currentBuffDetails,
            'new_buff_details'     => $newBuffDetails,
        ];
    }

    /**
     * 读取槽位已确认天赋 buffId 列表（兼容 factor_list 键为字符串）
     */
    private function getSlotFactorBuffList(array $playerFactorList, $factorId) {
        $slot = $playerFactorList[$factorId] ?? $playerFactorList[(string)$factorId] ?? [];
        return is_array($slot) ? $slot : [];
    }

    /**
     * 槽位是否已有有效已确认天赋（空数组/全 0 视为未培养，走首次直写）
     */
    private function slotHasConfirmedFactor(array $playerFactorList, $factorId) {
        foreach ($this->getSlotFactorBuffList($playerFactorList, $factorId) as $buffId) {
            if (!empty($buffId)) {
                return true;
            }
        }
        return false;
    }

    /**
     * 构建天赋槽 detail_list（仅已确认 factor_list，与老接口列表展示一致）
     * @param array $factorInfo     槽位静态配置
     * @param array $slotFactorList 已确认 factor_list 子项
     */
    private function buildFactorDetailList(array $factorInfo, array $slotFactorList) {
        $slotNum = (int)($factorInfo['num'] ?? 0);
        if ($slotNum < 1) {
            $slotNum = max(count(array_filter($slotFactorList)), 1);
        }
        $detailList = [];
        for ($i = 0; $i < $slotNum; $i++) {
            $detailList[$i] = [];
            $buffId = !empty($slotFactorList[$i]) ? $slotFactorList[$i] : 0;
            if ($buffId) {
                $buffInfo = Static_Data::getCardFactorBuffInfo($buffId);
                $detailList[$i] = [
                    'title'   => $buffInfo['title'] ?? '',
                    'buff_id' => $buffInfo['buff_id'] ?? 0,
                    'icon'    => $buffInfo['icon'] ?? '',
                ];
            }
        }
        return $detailList;
    }

    /**
     * 提交新天赋相关 Redis 写入（CLI/脚本无 Controller::response 时需主动提交）
     */
    private function commitNewFactorRedis() {
        RDB(C('REDIS'))->commitMulti();
        RDB(C('SOLID_REDIS'))->commitMulti();
    }

    /**
     * 替换/放弃天赋
     * @param $playerCardId
     * @param $cardFactorId
     * @param int $isChange 1=替换 0=放弃
     * @return bool
     */
    public function changeFactor($playerCardId, $cardFactorId, $isChange = 0) {
        $this->addLock();
        $playerCardInfo = $this->checkGetPlayerCard($playerCardId);

        if (!empty($isChange)) {
            $addFactorInfo = Redis('Cards')->getPlayerNewLastSlotFactoryBuff($playerCardId, $cardFactorId);
            if (empty($addFactorInfo)) {
                E(Constant_Status::PARAM_ERROR);
            }
            $updateData['factor_list'] = $playerCardInfo['factor_list'];
            $updateData['factor_list'][$cardFactorId] = json_decode($addFactorInfo['info'], true);

            Redis('Cards')->setPlayerCardsInfo($playerCardId, $updateData, $this->playerExpireTime);
            Redis('Cards')->triggerUpPlayerCardAbility($this->uid, [$playerCardId]);
        }

        Redis('Cards')->delPlayerNewLastSlotFactoryBuff($playerCardId, $cardFactorId);
        $this->commitNewFactorRedis();

        return true;
    }

    /**
     * [已废弃] 随机天赋（旧版：VIP/专职/球星生涯）
     * @param $playerCardId
     * @param $cardFactorId
     * @param $type 1普通随机 2高级随机 3vip随机
     * @return array|bool|int|string
     * @throws Exception
     */
    public function factorLegacy($playerCardId, $cardFactorId, $type){
        $this->addLock();

        $playerCardInfo = $this->checkGetPlayerCard($playerCardId);

        $staticFactorInfo = Static_Data::getCardFactorInfo($cardFactorId);

        if(empty($staticFactorInfo)) {
           E(Constant_Status::PARAM_ERROR);
        }

        if(!empty($staticFactorInfo['quality'])) {
            $staticCardInfo = Static_Data::getCardInfo($playerCardInfo['card_id']);
            if($staticCardInfo['quality'] != $staticFactorInfo['quality']) {
                E(Constant_Status::PARAM_ERROR);
            }
        }

        if(empty($staticFactorInfo['cost_type_' . $type]) || empty($staticFactorInfo['cost_num_' . $type])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        if(!empty($staticFactorInfo['type'])) {
            //球星生涯
            if ($staticFactorInfo['type'] == self::STAR_CAREER_FACTOR_TYPE){
                //获取球星生涯阶段
                $level = M('User_StarCareer')->getStarStageLevel($staticCardInfo['card_member_id']);
                $playerFactorList = $playerCardInfo['star_career_factor_list'];
            }else{ //专职天赋
                //获取玩家职业总等级
                $playerDutyIds = array();
                //计算专职额外加的等级上限
                if(!empty($playerCardInfo['duty_ids'])) {
                    foreach ($playerCardInfo['duty_ids'] as $floor => $dutyIds) {
                        foreach ($dutyIds as $dutyId) {
                            if(empty($dutyId)) {
                                continue;
                            }
                            $playerDutyIds[$dutyId] = $dutyId;
                        }
                    }
                }
                $level = $this->getPlayerDutyLevel($playerDutyIds);
                $playerFactorList = $playerCardInfo['duty_factor_list'];
            }
        } else {
            $level = $playerCardInfo['star'];
            $playerFactorList = $playerCardInfo['factor_list'];
        }

        if($level < $staticFactorInfo['star']) {
            E(Constant_Status::FACTOR_STAR_LESS);
        }

        if(!empty($staticFactorInfo['pre_id']) && empty($playerFactorList[$staticFactorInfo['pre_id']])) {
            E(Constant_Status::FACTOR_MASTER_UNLOCK_PRE_FLOOR);
        }

        $factorBuffList = Static_Data::getCardFactorBuffList($cardFactorId);
        if(empty($factorBuffList)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $factorList = $factorWeightList = array();
        foreach ($factorBuffList as $factorBuffId) {
            $factorInfo = Static_Data::getCardFactorBuffInfo($factorBuffId);
            $info['id'] = $factorInfo['id'];
            $info['buff_id'] = $factorInfo['buff_id'];
            $info['icon'] = $factorInfo['icon'];
            $info['title'] = $factorInfo['title'];
            $info['attr_type'] = $factorInfo['attr_type'];
            $info['is_check'] = 0;
            if(!empty($factorInfo['weight_' . $type])) {
                $info['is_check'] = 1;

                $factorWeightList[$factorBuffId] = $factorInfo['weight_' . $type];
            }

            $factorList[] = $info;
        }

        if(empty($factorWeightList)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        //vip百分百3级天赋功能检查
        if ($type == 3) {
            $playerInfo = Redis('Player')->getPlayerById($this->uid, array('vip'));
            $vip = (int)$playerInfo['vip'];
            $isAble = M('User_VipPrivilege')->vvip(Model_User_VipPrivilege::CP_CARD_FULL_PERCENT_FACTOR, $vip);
            if (empty($isAble)) {
                E(Constant_Status::CP_CARD_VIP_REWARD_LEVEL_NOT_ENOUGH);
            }
        }

        $attrFactorBuffList = Static_Data::getAttrCardFactorBuffList($cardFactorId, $type);

        $factorBuffList = array();
        for ($i = 0; $i < $staticFactorInfo['num']; $i ++) {
            $id = tt_random_by_weight($factorWeightList);
            if($id <= 0) {
                E(Constant_Status::CONFIG_ERROR);
            }
            $info = Static_Data::getCardFactorBuffInfo($id);
            if(!empty($attrFactorBuffList[$info['attr_type']])) {
                foreach ($attrFactorBuffList[$info['attr_type']] as $sameFactorId) {
                    unset($factorWeightList[$sameFactorId]);
                }
            }
            $factorBuffList[$i] = $id;
        }
        // 扣除玩家货币
        $exchange = array();
        $playerResource = Redis('Resource')->getById($this->uid, array('factor_ticket','diamond'));
        if($staticFactorInfo['cost_type_' . $type] == Constant_Param::RESOURCE_TYPE_FACTOR_TICKET && $playerResource['factor_ticket'] < $staticFactorInfo['cost_num_' . $type]) {
            //钻石抵扣天赋币
            M('User_Resource')->diamondDeduction($staticFactorInfo['cost_type_' . $type], $staticFactorInfo['cost_num_' . $type],$exchange);
        } else {
            tt_cost_to_exchange(array(array($staticFactorInfo['cost_type_' . $type], 0 , $staticFactorInfo['cost_num_' . $type])), $exchange);
        }
        $exchangeResult = M('User_Player')->exchange($exchange);

        //第一次天赋,则直接替换
        if(empty($playerFactorList[$cardFactorId])) {
            $playerFactorList[$cardFactorId] = $factorBuffList;
            if(empty($staticFactorInfo['type'])) {
                $updateData['factor_list'] = $playerFactorList;
            } else {
                //球星生涯阶段
                if ($staticFactorInfo['type'] == self::STAR_CAREER_FACTOR_TYPE){
                    $updateData['star_career_factor_list'] = $playerFactorList;
                }else{//职业
                    $updateData['duty_factor_list'] = $playerFactorList;
                }
            }
            Redis('Cards')->setPlayerCardsInfo($playerCardId, $updateData, $this->playerExpireTime);
            //更新玩家卡牌战力
            Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($playerCardId));
            $isChange = 0;
        } else {
            $data = array(
                'type' => $type,
                'card_factor_id' => $cardFactorId,
                'info' => json_encode($factorBuffList)
            );
            if(empty($staticFactorInfo['type'])) {
                Redis('Cards')->addPlayerLastFactoryBuff($playerCardId, $data);
            } else {
                //球星生涯阶段
                if ($staticFactorInfo['type'] == self::STAR_CAREER_FACTOR_TYPE){
                    Redis('Cards')->addPlayerLastStarCareerFactoryBuff($playerCardId, $data);
                }else{//职业
                    Redis('Cards')->addPlayerLastDutyFactoryBuff($playerCardId, $data);
                }
            }
            $isChange = 1;
        }

        $nowTime = tt_time();

        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_FACTOR_TIMES => 1,
            Constant_Param::ACTIVITY_FACTOR_TYPE_TIMES => 1,
        ], $this->uid, $nowTime, [
            Constant_Param::ACTIVITY_FACTOR_TYPE_TIMES => [$type, $staticFactorInfo['floor']],
        ], tt_monday_date_format());

        //日志库记录玩家天赋
        M('Common_Tracer')->trace(Model_Common_Tracer::CARD_ADD_FACTOR , $this->uid, $cardFactorId, $playerCardId, $factorBuffList);

        return array(
            'exchange' => $exchangeResult,
            'is_change' => $isChange,
            'factor_list' => $factorList,
            'add_list' => $factorBuffList,
        );
    }

    /**
     * [已废弃] 替换天赋（旧版：专职/球星生涯）
     * @param $playerCardId
     * @param int $isChange
     * @return array|int|mixed
     * @throws Exception
     */
    public function changeFactorLegacy($playerCardId, $isChange = 0, $factorType = 0) {
        $this->addLock();
        $playerCardInfo = $this->checkGetPlayerCard($playerCardId);
        if(!empty($isChange)) {
            if(empty($factorType)) {
                $updateData['factor_list'] = $playerCardInfo['factor_list'];
                $addFactorInfo = Redis('Cards')->getPlayerLastFactoryBuff($playerCardId);
                if(empty($addFactorInfo)) {
                    E(Constant_Status::PARAM_ERROR);
                }
                $updateData['factor_list'][$addFactorInfo['card_factor_id']] = json_decode($addFactorInfo['info'], true);
            } else {
                //球星生涯
                if ($factorType == self::STAR_CAREER_FACTOR_TYPE){
                    $updateData['star_career_factor_list'] = $playerCardInfo['star_career_factor_list'];
                    $addFactorInfo = Redis('Cards')->getPlayerLastStarCareerFactoryBuff($playerCardId);
                    if(empty($addFactorInfo)) {
                        E(Constant_Status::PARAM_ERROR);
                    }
                    $updateData['star_career_factor_list'][$addFactorInfo['card_factor_id']] = json_decode($addFactorInfo['info'], true);
                }else{//职业
                    $updateData['duty_factor_list'] = $playerCardInfo['duty_factor_list'];
                    $addFactorInfo = Redis('Cards')->getPlayerLastDutyFactoryBuff($playerCardId);
                    if(empty($addFactorInfo)) {
                        E(Constant_Status::PARAM_ERROR);
                    }
                    $updateData['duty_factor_list'][$addFactorInfo['card_factor_id']] = json_decode($addFactorInfo['info'], true);
                }
            }

            Redis('Cards')->setPlayerCardsInfo($playerCardId, $updateData, $this->playerExpireTime);
            //更新玩家卡牌战力
            Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($playerCardId));
        }
        if(empty($factorType)) {
            //删除快照
            Redis('Cards')->delPlayerLastFactoryBuff($playerCardId);
        } else {
            //删除快照
            if ($factorType == self::STAR_CAREER_FACTOR_TYPE){//球星生涯
                Redis('Cards')->delPlayerLastStarCareerFactoryBuff($playerCardId);
            }else{//职业
                Redis('Cards')->delPlayerLastDutyFactoryBuff($playerCardId);
            }
        }

        return true;
    }

    /**
     * 卡牌加锁解锁
     * @param $cardsId
     * @param $lockOperation：1=加锁 0=解锁
     * @return array
     * @throws Exception
     */
    public function cardLock($cardsId, $lockOperation) {
        $this->addLock();
        $this->checkGetPlayerCard($cardsId);

        $lockState = $lockOperation;
        //保存卡牌锁定状态
        $this->redis->setPlayerCardsInfo($cardsId, array('is_lock' => $lockState), $this->playerExpireTime);
        $result = array(
            'lock_state'=>$lockState,
        );
        return $result;
    }

    /**
     * 天赋动画跳过设置
     * @param $isSkip
     * @return bool
     */
    public function skipFactorTranslation($isSkip) {
        $this->addLock();
        $isSkip = $isSkip ? 1 : 0;
        Redis('PlayerExtra')->savePlayerExtra($this->uid, array('is_skip_factor' => $isSkip), $this->playerExpireTime);
        return true;
    }

    /**
     * 卡牌赛季数据
     * @param $cardsId
     * @return array
     */
    public function seasonData($cardsId, $stage, $specSeasonTeamId = 0) {
        $this->checkGetPlayerCard($cardsId);
        $playerCardsInfo = Redis('Cards')->getPlayerCardsInfo($cardsId, ['season_team_id']);
        if($specSeasonTeamId){
            $playerCardsInfo['season_team_id'] = $specSeasonTeamId;
        }
        $matchList = [];
        $seasonInfo = [
            'match_times' => 0,
            'points' => 0,
            '2times' => 0,
            '3times' => 0,
            '2hit_times' => 0,
            '3hit_times' => 0,
            'free_times' => 0,
            'free_hit_times' => 0,
            'assists' => 0,
            'off_rebounds' => 0,
            'def_rebounds' => 0,
            'steals' => 0,
            'blocks' => 0,
            'turnovers' => 0,
            'seconds' => 0,
            'apm' => 0,
            'double2' => 0,
            'double3' => 0,
            'max_points' => 0,
            'starts' => 0,
            'fouls' => 0,
        ];
        if (!empty($playerCardsInfo['season_team_id'])) {
            $seasonTeamInfo = Redis('Season')->getSeasonTeamInfo($playerCardsInfo['season_team_id'], ['period']);
            if ($seasonTeamInfo['period'] == tt_monday_date_format()) {
                $seasonInfo = Redis('Season')->getSeasonTeamCard($playerCardsInfo['season_team_id'], $stage, $cardsId, array_keys($seasonInfo));
                $matchList = Redis('Cards')->getSeasonTeamCardMatchList($playerCardsInfo['season_team_id'], $stage, $cardsId);
                foreach ($matchList as &$matchInfo) {
                    $matchInfo = json_decode($matchInfo, true);
                }
            }
        }
        return [
            'season' => $seasonInfo,
            'list' => $matchList,
        ];
    }

    /**
     * 卡牌赛季场均数据
     * @param $cardsId
     * @param $stage
     * @return array
     */
    public function seasonAvgData($cardsId, $stage, $specSeasonTeamId = 0) {
        $this->checkGetPlayerCard($cardsId);
        $season = [];
        $playerCardsInfo = Redis('Cards')->getPlayerCardsInfo($cardsId, ['season_team_id']);
        if($specSeasonTeamId){
            $playerCardsInfo['season_team_id'] = $specSeasonTeamId;
        }
        if ($playerCardsInfo['season_team_id']) {
            $season = M('User_Season')->cardAvgData($playerCardsInfo['season_team_id'], $cardsId, $stage);
        }

        return [
            'season' => $season,
        ];
    }

    /**
     * 卡牌生涯数据
     * @param $cardsId
     * @param $type
     * @param $stage
     * @return array
     */
    public function getCareerData($cardsId, $type, $stage) {
        $this->checkGetPlayerCard($cardsId);
        $hashKeys = self::CAREER_FIELDS;
        if ($type == self::CAREER_TYPE_TOTAL) {
            $hashKeys = array_merge($hashKeys, self::CAREER_INCR_FIELDS);
        }
        $careerInfo = Redis('Cards')->getCareer($cardsId, $type, $stage, $hashKeys);
        return [
            'data' => $careerInfo,
        ];
    }

    /**
     * 玩家球员列表
     * @return array
     * @throws Exception
     */
    public function getPlayerCardMemberList() {
        $result = array();
        $cardMemberIdList = Redis('Cards')->getCardMemberIdList($this->uid);
        if($cardMemberIdList) {
            $cardMembers = Redis('Cards')->mGetCardMember($this->uid, $cardMemberIdList, 'inherit_id');
            foreach ($cardMemberIdList as $k => $staticCardMemberId) {
                if(!empty($cardMembers[$k])){
                    $result[] = array(
                        'card_member_id'=>$staticCardMemberId,
                        'inherit_id' => (int)$cardMembers[$k],
                    );
                }
            }
        }
        return $result ;
    }

   

    /**
     * 卡牌生涯数据
     * @param $cardsId
     * @param $stage
     * @param $cardMatch
     * @param $playerExpireTime
     * @param $playerId
     * @return void
     */
    public function careerData($cardsId, $stage, $cardMatch, $playerExpireTime, $playerId) {
        $cardsCareerMaxes = $cardsCareerIncrs = [];
        $cardsCareerMaxes['player_id'] = $playerId;
        $careerHistory = Redis('Cards')->getCareer($cardsId, self::CAREER_TYPE_MAX, $stage, self::CAREER_FIELDS);
        foreach (self::CAREER_FIELDS as $f) {
            if (!empty($cardMatch[$f])) {
                if ($cardMatch[$f] > (int)$careerHistory[$f]) {
                    $cardsCareerMaxes[$f] = $cardMatch[$f];
                }
                $cardsCareerIncrs[$f] = $cardMatch[$f];
            }
        }
        foreach (self::CAREER_INCR_FIELDS as $f) {
            if (!empty($cardMatch[$f])) {
                $cardsCareerIncrs[$f] = $cardMatch[$f];
            }
        }
        if ($cardsCareerMaxes) {
            Redis('Cards')->setCareer($cardsId, self::CAREER_TYPE_MAX, $stage, $cardsCareerMaxes, $playerExpireTime);
        }

        if ($cardsCareerIncrs) {
            Redis('Cards')->incrCareer($cardsId, self::CAREER_TYPE_TOTAL, $stage, $cardsCareerIncrs, $playerExpireTime);
        }
    }

    /**
     * @desc 获取buff的属性(指定位置未处理)
     * @param $buffIdList
     * @return array
     */
    public function getBuffAttrList($buffIdList) {
        $attrs = [];
        $buffList = [];
        foreach ($buffIdList as $buffId) {
            if (!isset($buffList[$buffId])) {
                $buffList[$buffId] = 0;
            }
            $buffList[$buffId]++;
        }

        //百分比BUFF效果值 = (白板属性 + 基础加成BUFF) * 此百分比
        $ratioStaticBuffs = $baseBuffAttr = [];
        foreach ($buffList as $buffId => $num) {
            $staticBuffInfo = Static_Data::getBuffInfo($buffId);

            $staticBuffInfo['_num'] = $num;
            if(!$staticBuffInfo['is_ratio']) {
                foreach (Constant_HashMap::$cardFightAttrs as $field) {
                    if(!empty($staticBuffInfo[$field])) {
                        if ($staticBuffInfo['is_debuff']) {
                            $staticBuffInfo[$field] = -$staticBuffInfo[$field];
                        }
                        $staticBuffInfo[$field] *= $staticBuffInfo['_num'];

                        if (!isset($attrs[$field])) {
                            $attrs[$field] = 0;
                        }

                        if ($staticBuffInfo['is_base_bonus']) {
                            if (!isset($baseBuffAttr[$field])) {
                                $baseBuffAttr[$field] = 0;
                            }
                            $attrs[$field] += $staticBuffInfo[$field];
                            $baseBuffAttr[$field] += $staticBuffInfo[$field];
                        } else {
                            //计算战力或比赛，都要计算本buff加成
                            if ($staticBuffInfo['is_ability']) {
                                $attrs[$field] += $staticBuffInfo[$field];
                            }
                        }
                    }
                }
            } else {
                $ratioStaticBuffs[] = $staticBuffInfo;
            }
        }

        $ratioBuffAttr = [];
        foreach ($ratioStaticBuffs as $staticBuffInfo) {
            foreach (Constant_HashMap::$cardFightAttrs as $field) {
                if ($staticBuffInfo['is_debuff']) {
                    $staticBuffInfo[$field] = -$staticBuffInfo[$field];
                }
                $staticBuffInfo[$field] *= $staticBuffInfo['_num'];

                if (!empty($staticBuffInfo[$field])) {
                    if (!isset($ratioBuffAttr[$field])) {
                        $ratioBuffAttr[$field] = 0;
                    }

                    $baseAttrNum = $baseBuffAttr[$field] ?? 0;
                    $ratioBuffAttr[$field] += bcdiv(bcmul( $baseAttrNum ?? 0, $staticBuffInfo[$field]), 100, 2);
                }
            }
        }

        foreach (Constant_HashMap::$cardFightAttrs as $field) {
            if (isset($ratioBuffAttr[$field])) {
                $attrs[$field] += (int)$ratioBuffAttr[$field];
            }
        }

        return $attrs;
    }

    /**
     * @desc 获取卡牌品质星数的数量列表
     * @param $condStar
     * @param $condQuality
     * @return array
     * @throws Exception
     */
    public function getCardQualityStarNumList($condStar, $condQuality){
        //指定
        $result = array();
        //包含
        $resultContain = array();

        $cardsList = Redis('Cards')->getPlayerCardsList($this->uid);
        if($cardsList) {
            $playerCards = Redis('Cards')->getPlayerCardsInfos($cardsList, array('card_id', 'star'));
            foreach ($cardsList as $k => $playerCardsId) {
                if (empty($playerCards[$k])) {
                    continue;
                }

                $star = $playerCards[$k]['star'];
                $cardId = $playerCards[$k]['card_id'];

                $staticCardInfo = Static_Data::getCardInfo($cardId);

                if ($star == $condStar && $staticCardInfo['quality'] == $condQuality){
                    if (empty($result[$condStar][$condQuality])){
                        $result[$condStar][$condQuality] = 1;
                    }else{
                        $result[$condStar][$condQuality] ++;
                    }
                }

                if ($star >= $condStar && $staticCardInfo['quality'] >= $condQuality){
                    if (empty($resultContain[$condStar][$condQuality])){
                        $resultContain[$condStar][$condQuality] = 1;
                    }else{
                        $resultContain[$condStar][$condQuality] ++;
                    }
                }
            }
        }

        return array($result[$condStar][$condQuality] ?? 0, $resultContain[$condStar][$condQuality] ?? 0);
    }

    /**
     * 登陆获取卡牌球员昵称列表
     * @return array
     */
    public function getLoginNicknameList()
    {
        $usingList = $this->redis->getUsingNicknameList($this->uid);
        $hasList = $this->redis->getNicknameList($this->uid);
        $flagList = $this->redis->getNicknameFlagList($this->uid);
        return [
            'using' => $usingList,
            'has' => $hasList,
            'flag' => $flagList,
        ];
    }

    /**
     * 查看球员昵称时间
     * @param $templateMemberId
     * @return array
     */
    public function viewNickname($templateMemberId)
    {
        $nowTime = tt_time();
        $this->redis->setNicknameFlagList($this->uid, $templateMemberId, $nowTime, $this->playerExpireTime);
        return [
            $templateMemberId => $nowTime,
        ];
    }

    /**
     * 购买球员昵称
     * @param $nicknameId
     * @return array
     * @throws Exception
     */
    public function buyNickname($nicknameId)
    {
        $this->addLock();
        $staticCardNickname = Static_Data::getCardNickname($nicknameId);
        if (!$staticCardNickname || empty($staticCardNickname['state'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $playerNickname = $this->redis->getNickname($this->uid, $nicknameId, ['create_time']);
        if ($playerNickname['create_time']) {
            E(Constant_Status::PARAM_ERROR);
        }

        $exchange = [];
        tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $staticCardNickname['cost']]], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        $templateMemberId = $staticCardNickname['template_member_id'];
        $nowTime = tt_time();
        $this->setUseNickname($staticCardNickname, $nowTime, true);

        $this->redis->addNicknameList($this->uid, $nicknameId, $nowTime, $this->playerExpireTime);

        return [
            'exchange' => $exchangeResult,
            'template_member_id' => $templateMemberId,
        ];
    }

    /**
     * 使用球员昵称
     * @param $nicknameId
     * @return array
     * @throws Exception
     */
    public function useNickname($nicknameId)
    {
        $this->addLock();
        $staticCardNickname = Static_Data::getCardNickname($nicknameId);
        if (!$staticCardNickname || empty($staticCardNickname['state'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $playerNickname = $this->redis->getNickname($this->uid, $nicknameId, ['create_time', 'use_time']);
        if (!$playerNickname['create_time'] || $playerNickname['use_time']) {
            E(Constant_Status::PARAM_ERROR);
        }

        $templateMemberId = $staticCardNickname['template_member_id'];
        $nowTime = tt_time();
        $this->setUseNickname($staticCardNickname, $nowTime);

        return [
            'template_member_id' => $templateMemberId,
        ];
    }

    /**
     * 取消使用球员昵称
     * @param $nicknameId
     */
    public function outNickname($nicknameId)
    {
        $this->addLock();
        $staticCardNickname = Static_Data::getCardNickname($nicknameId);
        if (!$staticCardNickname || empty($staticCardNickname['state'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $playerNickname = $this->redis->getNickname($this->uid, $nicknameId, ['use_time']);
        if (!$playerNickname['use_time']) {
            E(Constant_Status::PARAM_ERROR);
        }
        $this->redis->delUsingNicknameList($this->uid, $staticCardNickname['template_member_id'], $this->playerExpireTime);
        $this->redis->setNickname($this->uid, $nicknameId, ['use_time' => 0], $this->playerExpireTime);
        $this->setCardsNickname($staticCardNickname['template_member_id']);
        return [
            'template_member_id' => $staticCardNickname['template_member_id'],
        ];
    }

    /**
     * 使用球员昵称(内部)
     * @param $staticCardNickname
     * @param $nowTime
     * @param $isBuy
     * @return void
     */
    private function setUseNickname($staticCardNickname, $nowTime, $isBuy = false)
    {
        $templateMemberId = $staticCardNickname['template_member_id'];
        $nicknameId = $staticCardNickname['id'];
        $usingNicknameList = $this->redis->getUsingNicknameList($this->uid, [$templateMemberId]);
        if ($usingNicknameList[$templateMemberId]) {
            $this->redis->setNickname($this->uid, $usingNicknameList[$templateMemberId], ['use_time' => 0], $this->playerExpireTime);
        }

        $fields = [
            'use_time' => $nowTime,
        ];
        if ($isBuy) {
            $fields['template_member_id'] = $templateMemberId;
            $fields['create_time'] = $nowTime;
        }
        $this->redis->setNickname($this->uid, $nicknameId, $fields, $this->playerExpireTime);
        $this->redis->setUsingNicknameList($this->uid, $templateMemberId, $nicknameId, $this->playerExpireTime);
        $this->setCardsNickname($templateMemberId, $staticCardNickname['name']);
    }

    /**
     * 设置卡牌昵称
     * @param $templateMemberId
     * @param string $nickname 为空则恢复卡牌昵称
     */
    private function setCardsNickname($templateMemberId, $nickname = '')
    {
        $playerCardList = $this->redis->getPlayerTemplateMemberCards($this->uid, $templateMemberId);
        foreach ($playerCardList as $playerCardsId) {
            $this->redis->setPlayerCardsInfo($playerCardsId, ['name' => $nickname], $this->playerExpireTime);
        }
    }

    /**
     * [showResetCard 重置卡牌消耗/获得资源]
     * @param $playerCardId
     * @Time: 2026/5/25   17:32
     */
    public function showResetCard($playerCardId){
        $playerCardInfo = M('User_Cards')->checkGetPlayerCard($playerCardId);
        $cardRow = Static_Data::getCardInfo($playerCardInfo['card_id']);
        if(empty($cardRow)){
            E(Constant_Status::PARAM_ERROR);
        }

        $awards = [];
        $cost = [];
        //重置球员专精等级
        $resetCardMasteryInfo = M('User_CardMastery')->resetLevel($playerCardInfo);
        if(!empty($resetCardMasteryInfo['awards'])){
            tt_reward_to_count_gather($resetCardMasteryInfo['awards'], $awards);
        }
        if(!empty($resetCardMasteryInfo['cost'])){
            tt_reward_to_count_gather($resetCardMasteryInfo['cost'], $cost);
        }

        //重置卡牌等级
        $resetCardLevelInfo = $this->resetCardLevel($playerCardInfo, 0);
        if(!empty($resetCardLevelInfo['awards'])){
            tt_reward_to_count_gather($resetCardLevelInfo['awards'], $awards);
        }
        if(!empty($resetCardLevelInfo['cost'])){
            tt_reward_to_count_gather($resetCardLevelInfo['cost'], $cost);
        }

        //重置卡牌特训等级
        $resetCardTraintLevelInfo = M('User_CardNewTraing')->resetLevel($playerCardInfo, 0);
        if(!empty($resetCardTraintLevelInfo['awards'])){
            tt_reward_to_count_gather($resetCardTraintLevelInfo['awards'], $awards);
        }
        if(!empty($resetCardTraintLevelInfo['cost'])){
            tt_reward_to_count_gather($resetCardTraintLevelInfo['cost'], $cost);
        }

        //重置球员特训（潜能）
        $resetCardTrainingInfo = M('User_CardTraining')->resetLevel($playerCardInfo, 0);
        if(!empty($resetCardTrainingInfo['awards'])){
            tt_reward_to_count_gather($resetCardTrainingInfo['awards'], $awards);
        }
        if(!empty($resetCardTrainingInfo['cost'])){
            tt_reward_to_count_gather($resetCardTrainingInfo['cost'], $cost);
        }

        return [
            'cost' => tt_get_view_rewards($cost),
            'awards' => tt_get_view_rewards($awards),
        ];
    }

    /**
     * [resetCard 重置卡牌：包含养成]
     * @param $playerCardId
     * @Time: 2026/5/25   17:15
     */
    public function resetCard($playerCardId){
        $playerCardInfo = M('User_Cards')->checkGetPlayerCard($playerCardId);
        $cardRow = Static_Data::getCardInfo($playerCardInfo['card_id']);
        if(empty($cardRow)){
            E(Constant_Status::PARAM_ERROR);
        }

        $exchange = [];
        //重置球员专精等级
        $resetCardMasteryInfo = M('User_CardMastery')->resetLevel($playerCardInfo);
        if(!empty($resetCardMasteryInfo['awards'])){
            tt_reward_to_exchange($resetCardMasteryInfo['awards'], $exchange);
        }
        if(!empty($resetCardMasteryInfo['cost'])){
            tt_cost_to_exchange($resetCardMasteryInfo['cost'], $exchange);
        }

        //重置卡牌等级
        $resetCardLevelInfo = $this->resetCardLevel($playerCardInfo);
        if(!empty($resetCardLevelInfo['awards'])){
            tt_reward_to_exchange($resetCardLevelInfo['awards'], $exchange);
        }
        if(!empty($resetCardLevelInfo['cost'])){
            tt_cost_to_exchange($resetCardLevelInfo['cost'], $exchange);
        }

        //重置卡牌特训等级
        $resetCardTraintLevelInfo = M('User_CardNewTraing')->resetLevel($playerCardInfo);
        if(!empty($resetCardTraintLevelInfo['awards'])){
            tt_reward_to_exchange($resetCardTraintLevelInfo['awards'], $exchange);
        }
        if(!empty($resetCardTraintLevelInfo['cost'])){
            tt_cost_to_exchange($resetCardTraintLevelInfo['cost'], $exchange);
        }

        //重置球员特训（潜能）
        $resetCardTrainingInfo = M('User_CardTraining')->resetLevel($playerCardInfo);
        if(!empty($resetCardTrainingInfo['awards'])){
            tt_reward_to_exchange($resetCardTrainingInfo['awards'], $exchange);
        }
        if(!empty($resetCardTrainingInfo['cost'])){
            tt_cost_to_exchange($resetCardTrainingInfo['cost'], $exchange);
        }

        $exchangeResult = [];
        if(!empty($exchange)){
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        return [
            'exchange' => $exchangeResult,
        ];
    }

    /*
     * 重置卡牌等级
     */
    private function resetCardLevel($playerCardInfo, $isCost=1){
        $playerCardId = $playerCardInfo['id'];
        $playerCardInfo = M('User_Cards')->checkGetPlayerCard($playerCardId);
        $cardRow = Static_Data::getCardInfo($playerCardInfo['card_id']);
        $exp = 0;
        $itemId = 0;
        if(!empty($playerCardInfo['level']) || !empty($playerCardInfo['level_exp'])){
            $playerCardLevel = (int)$playerCardInfo['level'] -1;
            for($playerCardLevel; $playerCardLevel>0; $playerCardLevel--){
                $cardLevelRow = Static_Data::getCardQualityLevel($cardRow['quality'], $playerCardLevel);
                if(!empty($cardLevelRow['need_exp'])){
                    $exp += $cardLevelRow['need_exp'];
                    $itemId = json_decode($cardLevelRow['cost_item_ids'], true)[0];
                }
            }
        }
        $itemRow = Static_Data::getItemInfo($itemId);
        if(empty($itemRow)){
            return [];
        }
        $itemNum = intval($exp/$itemRow['args']);
        $exchange = [];
        if(!empty($exp) && !empty($itemId) && $isCost){

            $this->redis->setPlayerCardsInfo($playerCardId, ['level'=>0, 'level_exp'=>0], $this->playerExpireTime);
            tt_reward_to_exchange([[Constant_Param::AWARD_TYPE_ITEM, $itemId, $itemNum]], $exchange);
        }

        $conf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_RESET, true);
        return [
            'cost' => $conf['reset_card_level']['cost'],
            'awards' => [[Constant_Param::AWARD_TYPE_ITEM, $itemId, $itemNum*$conf['reset_card_level']['rate']]],
        ];
    }

}
