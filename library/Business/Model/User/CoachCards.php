<?php
/**
 * Copyright (c) 2024,大事科技
 * 文件名称:CoachCards.php
 * 摘    要: 教练卡牌逻辑层
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2024/7/2
 */
class Model_User_CoachCards extends Model_User_Base {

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
     * 教练卡牌基础属性
     * @var string[]
     */
    const CARD_ATTR = array('card_id', 'state', 'level', 'level_exp', 'star', 'ability', 'player_id', 'is_lock', 'inherit_id', 'further_id', 'player_badge_ids');

    const SWALLOW_TYPE_FURTHER = 1;

    private $baseAttr;

    /** @var Model_Redis_CoachCards $redis */
    private $redis;

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('CoachCards');
        $this->baseAttr = array_merge(self::CARD_ATTR, Constant_HashMap::$cardFightAttrs);
    }

    /**
     * @desc 卡牌转化详情预览
     * @param array $cardIds
     * @param bool $isDoubleRecycle 是否花费钻石双倍回收
     * @param bool $isGuessCard 是否抽卡中进行转化
     * @return array|int
     * @throws Exception
     */
    public function tradeCardPreview(Array $cardIds, $isDoubleRecycle = true, $isGuessCard = false){
        //总共消耗钻石
        $totalCostDiamondNum = 0;
        //总共获得的球探币
        $totalScoutNum = 0;
        //默认转换资源类型
        $tradeType = Constant_Param::RESOURCE_TYPE_SCOUT;

        //卡牌转化获得的碎片
        $cardQualityMap = Static_Data::getCardQualityMap();
        if (!$isGuessCard){
            $cardIds = array_unique($cardIds);
        }

        //名人堂回收资源
        $famousResourceArr = [];

        $tradeCardList = [];
        foreach ($cardIds as $id) {
            if ($isGuessCard) {
                $cardInfo = Static_Data::getCoachCardInfo($id);
                $quality = $cardInfo['quality'];
                $scoutNum = $cardQualityMap[$quality]['scout_num'];
                $star = 1;
                if (!isset($tradeCardList[$id])) {
                    $tradeCardList[$id] = $cardInfo;
                    $tradeCardList[$id]['trade_num'] = 0;
                }
                $tradeCardList[$id]['trade_num']++;
            } else {
                //获取备选阵容
                $seasonSpareLineupList = M("User_Lineup")->getSeasonSpareLineupListByType();
                //获取玩家卡牌所在阵容列表
                $lineupIds = Redis('CoachLineup')->getPlayerCardsLineupList($this->uid, $id);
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

                $playerCardsInfo = $this->redis->getPlayerCardsInfo($id);
                if(empty($playerCardsInfo) || empty($playerCardsInfo['state'])) {
                    E(Constant_Status::PLAYER_CARD_NOT_EXISTS);
                }

                if($playerCardsInfo['player_id'] != $this->uid) {
                    E(Constant_Status::PLAYER_CARD_NOT_EXISTS);
                }
                if (!empty($playerCardsInfo['is_lock'])) {
                    E(Constant_Status::PLAYER_CARD_IS_LOCK);
                }
                $playerCardsInfo['card_info'] = Static_Data::getCoachCardInfo($playerCardsInfo['card_id']);
                $this->viewSellCoachCardInfo($playerCardsInfo, $id);

                //名人堂回收资源
                if (!empty($playerCardsInfo['card_info']['famous_type']) && !empty($playerCardsInfo['card_info']['famous'])){
                    if (empty($famousResourceArr[$playerCardsInfo['card_info']['famous_type']])){
                        $famousResourceArr[$playerCardsInfo['card_info']['famous_type']] = $playerCardsInfo['card_info']['famous'];
                    }else{
                        $famousResourceArr[$playerCardsInfo['card_info']['famous_type']] += $playerCardsInfo['card_info']['famous'];
                    }
                }

                $quality    = $playerCardsInfo['card_info']['quality'];
                $scoutNum   = $playerCardsInfo['card_info']['scout_num'];
                $star       = $playerCardsInfo['star'] + 1;

                if (!isset($tradeCardList[$playerCardsInfo['card_id']])) {
                    $tradeCardList[$playerCardsInfo['card_id']] = $playerCardsInfo['card_info'];
                    $tradeCardList[$playerCardsInfo['card_id']]['trade_num'] = 0;
                }
                $tradeCardList[$playerCardsInfo['card_id']]['trade_num']++;
            }

            //星级加成 每增加一颗星转化加一倍 消耗一次金币双倍加成
            if ($isDoubleRecycle) {
                $totalCostDiamondNum += $cardQualityMap[$quality]['recycle_cost_diamond'] * $star;
                $totalScoutNum += 2 * $scoutNum;
            } else {
                $totalScoutNum += $scoutNum;
            }
        }
        return array(
            'cost_diamond_num' => $totalCostDiamondNum,
            'scout_num' => $totalScoutNum,
            'trade_num' => $totalScoutNum ,
            'trade_type' => $tradeType,
            'trade_card_list' => $tradeCardList,
            'famous_resource_arr' => $famousResourceArr
        );
    }

    /**
     * 获取玩家卡牌列表(返回全部卡牌:没有分页，排序，筛选)
     * @return array
     * @throws Exception
     */
    public function getCardList() {
        $result = array();
        $cardsList = $this->redis->getPlayerCardsList($this->uid);
        if($cardsList) {
            $playerCards = $this->redis->getPlayerCardsInfos($cardsList, $this->baseAttr);
            foreach ($cardsList as $k => $playerCardsId) {
                if (empty($playerCards[$k])) {
                    continue;
                }
                $playerCardsInfo = $this->viewPlayerCardAbilityAttr($playerCardsId, $playerCards[$k]);
                if (empty($playerCardsInfo)) {
                    continue;
                }

                $playerCardsInfo['total_cost_card_num'] = $this->getStarTotalCostCard($playerCardsId, $playerCardsInfo);
                $playerCardsInfo['player_badge_ids'] = json_decode($playerCardsInfo['player_badge_ids'], true);
                $result[$playerCardsId] = $playerCardsInfo;
            }
        }

        return $result;
    }

    /**
     * 碎片列表
     * @return array
     * @throws Exception
     */
    public function getPieceList() {
        $result = array();
        $cardMemberPieceList = $this->redis->getCardPieceList($this->uid);
        if($cardMemberPieceList) {
            $pieceNums = $this->redis->mGetCardPiece($this->uid, $cardMemberPieceList, 'num');
            foreach ($cardMemberPieceList as $k => $staticCardMemberId) {
                $pieceCardId = Static_Data::getCoachMemberPieceCardId($staticCardMemberId);
                $staticPieceCard = $this->getStaticCardInfo($pieceCardId);
                $cardQuality = Static_Data::getCardQuality($staticPieceCard['quality']);
                $result[] = array(
                    'card_member_id' => $staticCardMemberId,
                    'static_card_id' => $pieceCardId,
                    'quality' => $staticPieceCard['quality'],
                    'num' => (int)$pieceNums[$k],
                    'synthetic_num' => $cardQuality['piece_num'],
                );
            }
        }
        return $result ;
    }

    /**
     * 玩家获得新卡牌
     * @param $staticCoachCardId
     * @param int $count:获得卡牌数量(>1的自动转换为碎片)
     * @param int $isMustPiece 是否添加为碎片 0:否 1:无视是否有卡牌，都添加为碎片
     * @return array
     * @throws Exception
     */
    public function addPlayerCardsOrPiece($staticCoachCardId, $count = 1, $isMustPiece = 0, $isReturn = 1){
        $origCount = $count;
        $staticCard = $this->getStaticCardInfo($staticCoachCardId);
        if(empty($staticCard)){
            E(Constant_Status::CARD_NOT_EXISTS);
        }
        if(!tt_is_int($count) || $count <= 0){
            E(Constant_Status::PARAM_ERROR);
        }

        $playerCardsId = Redis('CoachCards')->getPlayerCardListId($this->uid, $staticCoachCardId);
        //本次新增的卡牌数量
        $cardNum = 0;
        //玩家没有获得此卡牌
        if(empty($playerCardsId) && empty($isMustPiece)){
            list($playerCardsId) = $this->addPlayerCards($staticCoachCardId, $staticCard, 1);
            //获得一个卡牌，其他转换成碎片
            $count--;
            $cardNum = 1;
        }else{
            //无视是否有卡牌，都添加为碎片
            if ($isMustPiece){
                //添加图鉴
                $playerCardGroupInfo = Redis('CoachCardGroup')->getPlayerCoachCardGroupInfo($this->uid, $staticCoachCardId);
                //第一次新增
                if (empty($playerCardGroupInfo)){
                    M('User_CoachCardGroup')->addCardGroup($staticCoachCardId);
                }
            }
        }
        $pieceNum = 0;
        //此时count只有需要转换成碎片的数量
        if($count) {
            //如果玩家已经有此卡牌，只能获得对应的碎片
            $cardQuality = Static_Data::getCardQuality($staticCard['quality']);
            $pieceNum = (int)($count * $cardQuality['piece_num']);
            $this->addCardPiece($staticCard['card_member_id'], $pieceNum, $count);
        }
        //扑克卡牌收集活动
//        if(($staticCard['show_quality'] == Constant_Param::CARD_SHOW_QUALITY_GOLD_POKER || $staticCard['show_quality'] == Constant_Param::CARD_SHOW_QUALITY_PLATINUM_POKER) && !$isReturn){
//            M('User_ActivityPoker')->addPokerCollectList($staticCoachCardId, $origCount);
//        }
        return array('card_num' => $cardNum, 'player_cards_id' => $playerCardsId, 'piece_num' => $pieceNum, 'piece_count' => $count);
    }

    /**
     * 获取卡牌后续处理
     * @param $cardList
     * @return void
     * @throws Exception
     */
    public function afterAddPlayerCards($cardList) {
        $nowTime = tt_time();
        M('User_ActivityGather')->addPlayerGatherCards($cardList, Constant_Param::COACH_CARD_TYPE);

        foreach ($cardList as $staticCardId => $count) {
            $staticCard = $this->getStaticCardInfo($staticCardId);
            //获得指定品质卡牌
            //获得指定品质教练卡牌
            M('Common_Tracer')->activity(array(
                Constant_Param::ACTIVITY_COACH_CARD_QUALITY_CARDS => $count,
            ), $this->uid, $nowTime, array(
                Constant_Param::ACTIVITY_COACH_CARD_QUALITY_CARDS => $staticCard['quality'],
            ));
        }
    }

    /**
     * 增加玩家卡牌
     * @param $staticCardId
     * @param $staticCard
     * @param $num
     * @return array
     * @throws Exception
     */
    public function addPlayerCards($staticCardId, $staticCard, $num){
        //记录玩家球员PID对应的卡牌数量
        $cardMemberInfo = Static_Data::getCardMemberInfo($staticCard['card_member_id']);
        if(!$cardMemberInfo || $cardMemberInfo['type'] != Constant_Param::COACH_CARD_TYPE){
            E(Constant_Status::CONFIG_ERROR);
        }
        $nowTime = tt_time();
        //by:王云飞
        $defaultLevel = 0;
        $i = 0;
        $newIdList = $cardNums = array();
        do {
            $i++;
            $playerCardsId = Redis('CoachCards')->getPlayerCardsCreateId();
            $newCardsInfo = array(
                'id' => $playerCardsId,
                'player_id' => $this->uid,
                'card_id' => $staticCardId,
                'star' => 0,
                'level' => $defaultLevel,
                'level_exp' => 0,
                'is_lock' => 0,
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
                'ability' => $staticCard['ability'],
                'state' => 1,
                'sell_time' => 0,
                'swallow_id' => 0,
                'swallow_time' => 0,
                'swallow_type' => 0,
                'update_time' => 0,
                'create_time' => $nowTime,
                'inherit_id' => 0,
                'player_badge_ids' => [],
            );
            Redis('CoachCards')->setPlayerCardsInfo($playerCardsId, $newCardsInfo, $this->playerExpireTime);
            Redis('CoachCards')->addPlayerCardList($playerCardsId, $this->uid, $staticCardId, $this->playerExpireTime);
            Redis('CoachCards')->addPlayerTemplateMemberCards($this->uid, $cardMemberInfo['template_member_id'], $playerCardsId, $this->playerExpireTime);
            //获得卡牌日志
            M('Common_Tracer')->trace(Model_Common_Tracer::PLAYER_COACH_CARDS_GAIN, $this->uid, 1, $playerCardsId, array($staticCardId));
            //添加图鉴
            M('User_CoachCardGroup')->addCardGroup($staticCardId);

            //记录成就点数(教练卡牌战力):指定品质教练卡战力达到X
            M('User_Achievement')->triggerAddAchievement($this->uid, Model_User_Achievement::SUBTYPE_COACH_CARD_QUALITY_ABILITY, $staticCard['quality'], 0, array('num' => $staticCard['ability']));
            if(!isset($cardNums[$staticCardId])) {
                $cardNums[$staticCardId] = 0;
            }
            $cardNums[$staticCardId]++;
            $newIdList[$playerCardsId] = $staticCardId;
        } while ($i < $num);

        return array($playerCardsId, $newCardsInfo, $newIdList);
    }

    /**
     * 添加教练卡牌碎片
     * @param $staticCardMemberId : card_member_id为主键
     * @param $num
     * @param int $count 转换的碎片卡牌数量
     */
    public function addCardPiece($staticCardMemberId, $num, $count = 0) {
        Redis('CoachCards')->addCardPiece($this->uid, $staticCardMemberId, $num, $this->playerExpireTime);
        Redis('CoachCards')->addCardPieceList($this->uid, $staticCardMemberId, $this->playerExpireTime);
        //获得教练卡牌碎片日志
        M('Common_Tracer')->trace(Model_Common_Tracer::PLAYER_COACH_CARDS_PIECE_GAIN, $this->uid, $num, $staticCardMemberId, array($count));
    }

    /**
     * 获取卡牌静态数据(避免重复请求缓存)
     * @param $staticCardId
     * @return mixed
     * @throws Exception
     */
    private function getStaticCardInfo($staticCardId){
        if(isset($this->tmpCardList[$staticCardId])) {
            $nowTime = tt_time();
            if($this->tmpCardList[$staticCardId]['expire_time'] <= $nowTime) {
                $this->tmpCardList[$staticCardId] = array();
            }
        }
        if (!isset($this->tmpCardList[$staticCardId]) || empty($this->tmpCardList[$staticCardId])) {
            $cardInfo = Static_Data::getCoachCardInfo($staticCardId);
            if (!$cardInfo) {
                return [];
            }
            $this->tmpCardList[$staticCardId] = $cardInfo;
            $this->tmpCardList[$staticCardId]['expire_time'] = tt_time() + 10 * 60;
        }
        if(empty($this->tmpCardList[$staticCardId]['card_member_id'])) {
            echo 'uid=', $this->uid, ' card_id='.$staticCardId, "\n";
        }
        $cardMember = M('User_Cards')->getStaticCardMemberInfo($this->tmpCardList[$staticCardId]['card_member_id']);
        $this->tmpCardList[$staticCardId]['template_member_id'] = $cardMember['template_member_id'];
        return $this->tmpCardList[$staticCardId];
    }

    /**
     * 玩家教练卡牌升星(升星券不足是使用钻石抵扣升星券)
     * 升星只能一级一级升 不能跨星
     * @param $mainCardsId
     * @param array $stuffCardIds
     * @param array $stuffPieceIds
     * @param int $inheritCardId
     * @return array
     * @throws Exception
     */
    public function setStar($mainCardsId, $stuffCoachCardIds = array(), $stuffPieceIds= array()){
        $this->addLock();
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_COACH_CARD_STAR)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $nowTime = tt_time();
        $stuffCoachCardIds = array_unique($stuffCoachCardIds);
        if(!is_array($stuffCoachCardIds) || in_array($mainCardsId, $stuffCoachCardIds)){
            E(Constant_Status::PARAM_ERROR);
        }
        $mainCardInfo = $this->checkGetPlayerCard($mainCardsId);
        $oldStar = $mainCardInfo['star'];
        $mainStaticCard = $this->getStaticCardInfo($mainCardInfo['card_id']);
        if(empty($mainStaticCard['card_member_id'])){
            E(Constant_Status::CARD_NOT_EXISTS);
        }
        $staticCardMemberId = $mainStaticCard['card_member_id'];
        $cardMember = Static_Data::getCardMemberInfo($staticCardMemberId);
        if(empty($cardMember)){
            E(Constant_Status::CARD_NOT_EXISTS);
        }
        $memberCardList = Static_Data::getCardByCardMemberId($staticCardMemberId, $cardMember['type']);
        if(empty($memberCardList)){
            E(Constant_Status::CARD_NOT_EXISTS);
        }

        $qualityIdMap = Static_Data::getCardQualityMap();
        $limitLength = $qualityIdMap[$mainStaticCard['quality']]['star_limit'];

        //判断跨级升星都需要多少
        $costCard = $maxStar = $equalCardNum = 0;
        $starList = $mainCardCostInfo = $seasonCpCardInfo = $lastStarCardIds = $lockCpCardList = array();

        for ($length =1; $length<=$limitLength; $length++) {
            $staticStarDetail = Static_Data::getCoachCardStarInfo($mainStaticCard['quality'], $length);
            $starList[$length] = $staticStarDetail;
        }
        //获取所有阵容上的卡牌(不能被吃)
        if($stuffCoachCardIds){
            $this->checkSellCoachCard($stuffCoachCardIds);
        }

        //再看材料卡等于多少张白板卡
        foreach($stuffCoachCardIds as $stuffCardId) {
            $stuffCardInfo = $this->checkGetPlayerCard($stuffCardId);
            $stuffStaticCard = $this->getStaticCardInfo($stuffCardInfo['card_id']);
            if(empty($stuffStaticCard)){
                E(Constant_Status::CARD_NOT_EXISTS);
            }
            //同品质才能当材料升星
            if($stuffStaticCard['quality'] != $mainStaticCard['quality']) {
                //    E(Constant_Status::PARAM_ERROR);
            }

            //card_member_id 必须一致
            if($stuffStaticCard['card_member_id'] != $mainStaticCard['card_member_id']) {
                E(Constant_Status::PLAYER_CARD_MEMEBR_DIFF);
            }

            //判断是否是专职卡
            //if(!empty($stuffCardInfo['duty'])){
            //    E(Constant_Status::PARAM_ERROR);
            //}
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
            //不能吃已升星的卡牌
            if(!empty($stuffCardInfo['star'])){
                E(Constant_Status::PLAYER_CARD_IS_STAR);
            }

            //重复卡牌
            if(!empty($lastStarCardIds[$stuffCardId])){
                E(Constant_Status::PARAM_ERROR);
            }
            $equalCardNum += 1;//默认都有一张白板卡
            foreach ($starList as $starDetail) {
                //星级材料卡++
                if ($stuffCardInfo['star'] >= $starDetail['star']) {
                    $equalCardNum += $starDetail['cost_card'];
                }
            }
            $lastStarCardIds[$stuffCardId] = $stuffCardId; //过滤后的材料
            //记录材料最大的星 扣钱的时候不扣最大星前面的升星券
            if($stuffCardInfo['star'] > $maxStar){
                $maxStar = $stuffCardInfo['star'];
            }
            $seasonDetail = Static_Data::getCardSeasonDetail($stuffStaticCard['season']);
            //记录卡的赛季以便于退卡
            $seasonCpCardInfo[$seasonDetail['sort']] = array(
                'season' => $stuffStaticCard['season'],
                'num' => $equalCardNum,
                'card_id' =>$stuffCardInfo['card_id'],
                'card_member_id'=>$staticCardMemberId,
            );
        }

        //只能吃同名碎片
        if(!empty($stuffPieceIds[$staticCardMemberId])) {
            $costPieceNum = $stuffPieceIds[$staticCardMemberId];
            if(!tt_is_int($costPieceNum) || $costPieceNum <= 0 ){
                E(Constant_Status::PARAM_ERROR);
            }
            $pieceCardId = Static_Data::getCoachMemberPieceCardId($staticCardMemberId);
            if(empty($pieceCardId)){
                E(Constant_Status::CONFIG_ERROR);
            }
            $staticPieceCard = $this->getStaticCardInfo($pieceCardId);
            if(empty($staticPieceCard)){
                E(Constant_Status::CONFIG_ERROR);
            }
            $hasPieceNum = Redis('CoachCards')->getCardPiece($this->uid, $staticCardMemberId);
            if(empty($hasPieceNum) || $hasPieceNum < $costPieceNum) {
                E(Constant_Status::PLAYER_CARD_PIECE_SHORT);
            }
            $cardQuality = Static_Data::getCardQuality($staticPieceCard['quality']);
            $pieceCardNum = $costPieceNum / $cardQuality['piece_num'];
            if($pieceCardNum <= 0){
                E(Constant_Status::PLAYER_CARD_PIECE_SHORT);
            }
            $leftNum = $costPieceNum % $cardQuality['piece_num'];
            //只能吃整数张卡牌数量的碎片
            if($leftNum != 0){
                E(Constant_Status::PARAM_ERROR);
            }
            $equalCardNum += $pieceCardNum;
            //吃碎片
            Redis('CoachCards')->addCardPiece($this->uid, $staticCardMemberId, -$costPieceNum, $this->playerExpireTime);
            //吃碎片log++
            M('Common_Tracer')->trace(Model_Common_Tracer::PLAYER_COACH_CARDS_PIECE_GAIN , $this->uid , abs($costPieceNum) , $staticCardMemberId, array($hasPieceNum, $mainCardsId, $oldStar));

            if($hasPieceNum <= $costPieceNum) {
                Redis('CoachCards')->remCardPieceList($this->uid, $staticCardMemberId);
            }
            $seasonDetail = Static_Data::getCardSeasonDetail($staticPieceCard['season']);
            //记录卡的赛季以便于退卡
            $seasonCpCardInfo[$seasonDetail['sort']] = array(
                'season' => $staticPieceCard['season'],
                'num' => $equalCardNum,
                'card_id' =>$pieceCardId,
                'card_member_id'=>$staticCardMemberId,
            );
        }

        asort($seasonCpCardInfo);
        $maxStar = max($maxStar, $mainCardInfo['star']);
        $lastCostCard = 0;
        $lastStar = $maxStar;
        $costDetail = array();
        $exchange = array();
        //消耗升星券总数
        $costStarTicket = 0;
        $playerResource = Redis('Resource')->getById($this->uid, array('star','diamond'));
        for($i = $mainCardInfo['star'] + 1; $i <= $limitLength; $i++){
            $lastCostCard += $starList[$i]['cost_card'];
            if($equalCardNum  < $lastCostCard){
                break;
            }
            $costCard += $starList[$i]['cost_card'];
            //超过最大等级才开始消耗资源
            if($i > $maxStar) {
                foreach ($starList[$i]['cost'] as $row){
                    //升星券
                    if($row[0] == Constant_Param::RESOURCE_TYPE_STAR){
                        $costStarTicket += $row[2];
                    }else{
                        tt_cost_to_exchange(array($row), $exchange);
                    }
                }
            }
            $lastStar = $i;
        }

        //升星券不足使用钻石抵扣
        $costDiamond = $addStarTicket = 0;
        if($playerResource['star'] < $costStarTicket){
            M("User_Resource")->diamondDeduction(Constant_Param::RESOURCE_TYPE_STAR , $costStarTicket, $exchange);
        }else{
            tt_cost_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_STAR, 0, $costStarTicket)), $exchange);
        }
        if($mainCardInfo['star'] >= $lastStar) {
            E(Constant_Status::PLAYER_CARD_STAR_CARDS_NOT_ENOUGH);
        }
        $costStarInfo = array(
            'star' => $starList[$lastStar]['star'],
            'need_card' => $costCard,
            'cost_card' => $costCard,
            'cost' => $exchange,
        );

        //升星只能一星一星升，不能跨星
        if($costStarInfo['star'] != $oldStar + 1){
            E(Constant_Status::PLAYER_CARD_STAR_OVER_FLOW);
        }
        $mainCardInfo['star'] = $costStarInfo['star'];

        //扣除玩家资源
        $exchangeResult = M('User_Player')->exchange($exchange);

        //退卡流程
        $spitNum = $equalCardNum - $costStarInfo['cost_card'];
        $returnCardList = $returnPieceList = array();
        if($spitNum > 0 ){
            foreach ($seasonCpCardInfo as $seasonInfo) {
                $minSeasonNum = min($spitNum,$seasonInfo['num']);
                $returnCardInfo = $this->addPlayerCardsOrPiece($seasonInfo['card_id'], $minSeasonNum);
                if(!empty($returnCardInfo['player_cards_id']) && !empty($returnCardInfo['card_num'])) {
                    $returnCardList[$returnCardInfo['player_cards_id']] = $seasonInfo['card_id'];
                }
                if(!empty($returnCardInfo['piece_num'])){
                    if(!isset($returnPieceList[$seasonInfo['card_member_id']])){
                        $returnPieceList[$seasonInfo['card_member_id']] = array(
                            'card_id' => Static_Data::getCoachMemberPieceCardId($seasonInfo['card_member_id']),
                            'num' => 0,
                        );
                    }
                    $returnPieceList[$seasonInfo['card_member_id']]['num'] += $returnCardInfo['piece_num'];
                }

                $spitNum -= $minSeasonNum;
                if($spitNum <= 0){
                    break;
                }
            }

            if($spitNum > 0){
                E(Constant_Status::PLAYER_CARD_STAR_OVER_FLOW);
            }
        }
        if($lastStarCardIds){
            foreach($lastStarCardIds as $delCardsId){
                //删除玩家卡牌(被吞噬的卡牌需要从阵容中删除)
                $this->deletePlayerCardsInfo($delCardsId, array(
                    'state'        => 0,
                    'swallow_time' => $nowTime,
                    'swallow_id'   => $mainCardsId,
                    'swallow_type' => Model_User_Cards::SWALLOW_TYPE_STAR,
                ));
            }
        }

        //更新主卡星级
        Redis('CoachCards')->setPlayerCardsInfo($mainCardsId, array('star' => $costStarInfo['star'], 'update_time' => $nowTime), $this->playerExpireTime);

        //更新玩家卡牌战力
        $this->triggerUpPlayerCardAbility($this->uid, array($mainCardsId));

        //日志库记录卡牌升星
        M('Common_Tracer')->trace(Model_Common_Tracer::CARD_ADD_STAR , $this->uid, $costStarInfo['star'], $mainCardsId, array($oldStar, $equalCardNum, $costStarInfo['cost_card'], $spitNum));
        //记录成就点数(升星)
        for ($indexStar = $oldStar+1; $indexStar <= $costStarInfo['star']; $indexStar++){
            M('User_Achievement')->triggerAddAchievement($this->uid, Model_User_Achievement::SUBTYPE_COACH_CARD_QUALITY_STAR, $mainStaticCard['quality'], $indexStar);
        }

        //升星触发
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_COACH_CARD_SET_STAR => 1,
        ], $this->uid, $nowTime,[
            Constant_Param::ACTIVITY_COACH_CARD_SET_STAR => $costStarInfo['star'],
        ], tt_monday_date_format());

        //获得星级品质卡(refer=星级|品质 ,例 1星铂金:1|301 refer_contain=0或1)
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_STAR_CARD_QUALITY_TIMES => 1,
        ], $this->uid, $nowTime, [
            Constant_Param::ACTIVITY_STAR_CARD_QUALITY_TIMES => $costStarInfo['star'].'|'.$mainStaticCard['quality'],
        ], tt_monday_date_format());

        $result = $costStarInfo;
        $result['return_card_list'] = $returnCardList;
        $result['return_piece_list'] = $returnPieceList;
        $result['exchange'] = $exchangeResult;
        $result['cost'] = $costDiamond ;
        $result['add'] = $addStarTicket;
        return $result;
    }

    /**
     * 更新玩家卡牌的战力
     * @param int $playerId
     */
    public function triggerUpPlayerCardAbility($playerId, $playerCoachCardIds){
        $controller = Yaf_Dispatcher::getInstance()->getRequest()->getControllerName();
        $action = Yaf_Dispatcher::getInstance()->getRequest()->getActionName();
        foreach ($playerCoachCardIds as $playerCoachCardsId){
            $data = array(
                'player_id' => $playerId,
                'player_coach_cards_id' => $playerCoachCardsId,
                'controller' => $controller,
                'action' => $action,
            ); //单个玩家id一条队列
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'upPlayerCoachCardAbility', $data);
        }
    }

    /**
     * 检查&&获取玩家卡牌信息
     * @param $playerCardsId
     * @return mixed
     * @throws Exception
     */
    public function checkGetPlayerCard($playerCardsId) {
        $playerCardInfo = Redis('CoachCards')->getPlayerCardsInfo($playerCardsId, $this->baseAttr);
        if(empty($playerCardInfo['state']) || empty($playerCardInfo['player_id']) || ($playerCardInfo['player_id'] != $this->uid)
            || empty($playerCardInfo['card_id'])){
            E(Constant_Status::PLAYER_CARD_NOT_EXISTS);
        }
        $playerCardInfo['id'] = $playerCardsId;
        return $playerCardInfo;
    }

    /**
     * @desc 是否可以出售
     * @param $cardIds
     * @return int
     * @throws Exception
     */
    private function checkSellCoachCard($cardIds) {
        //获取备选阵容
        $seasonSpareLineupList = M("User_Lineup")->getSeasonSpareLineupListByType();

        //是否拥有此卡牌
        foreach ($cardIds as $playerCardsId) {
            $lineupIds = Redis('CoachLineup')->getPlayerCardsLineupList($this->uid, $playerCardsId);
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

            $playerCardsInfo = Redis('CoachCards')->getPlayerCardsInfo($playerCardsId);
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

            //进修卡牌无法分解,无法回收
            if(!empty($playerCardsInfo['further_id'])) {
                E(Constant_Status::PLAYER_CARD_FURTHER);
            }

            //有徽章的卡牌不允许出售
            if(!empty($playerCardsInfo['player_badge_ids'])) {
                E(Constant_Status::PLAYER_CARD_HAS_BADGE);
            }

            //TODO::有技能的卡牌不允许出售
//            $hasSkill = M('User_Skill')->checkCardsHasSkill($playerCardsId);
//            if ($hasSkill){
//                E(Constant_Status::PLAYER_CARD_HAS_SKILL);
//            }
        }

        return true;
    }


    /**
     * 玩家教练卡牌升级
     * @param $mainCardsId：主卡牌id
     * @param $stuffCardIds：材料卡id数组
     * @param $stuffPieceIds：材料碎片数组
     * @param $stuffItemIds：经验道具数组
     * @return array
     * @throws Exception
     */
    public function coachUpgrade($mainCardsId, $stuffCardIds = array(), $stuffPieceIds = array(), $stuffItemIds = array()){
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_CARD_LEVEL)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $this->addLock();
        $nowTime = tt_time();
        //材料卡id去重
        $stuffCardIds = array_unique($stuffCardIds);
        if (empty($mainCardsId) || !tt_is_int($mainCardsId) || !is_array($stuffCardIds) || in_array($mainCardsId, $stuffCardIds)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $mainCardInfo = $this->checkGetPlayerCard($mainCardsId);

        $mainStaticCard = $this->getStaticCardInfo($mainCardInfo['card_id']);
        if (empty($mainStaticCard)) {
            E(Constant_Status::CARD_NOT_EXISTS);
        }
        $oldLevel = $mainCardInfo['level'];
        $oldLevelExp = $mainCardInfo['level_exp'];
        $staticStarDetail = Static_Data::getCoachCardStarInfo($mainStaticCard['quality'], $mainCardInfo['star']);
        if(empty($staticStarDetail)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //进修增加等级
        $addCardLevel = $this->getAddStaticCardLevel($mainCardsId, $mainStaticCard['quality']);
        if(!empty($addCardLevel)) {
            $staticStarDetail['max_level'] += $addCardLevel;
        }

        //最大等级限制
        if(empty($staticStarDetail['max_level']) || $oldLevel >= $staticStarDetail['max_level']){
            E(Constant_Status::PLAYER_CARD_MAX_LEVEL);
        }
        $ableExp = (int)$mainCardInfo['level_exp'];
        $swallCardList = $exchange = array();
        if($stuffCardIds){
            //获取所有阵容上的卡牌(不能被吃)
            $this->checkSellCoachCard($stuffCardIds);
            foreach ($stuffCardIds as $stuffCardId){
                $stuffCardInfo = $this->checkGetPlayerCard($stuffCardId);
                $stuffStaticCard = $this->getStaticCardInfo($stuffCardInfo['card_id']);
                if(empty($stuffStaticCard)){
                    E(Constant_Status::CARD_NOT_EXISTS);
                }
                //材料卡重复
                if(!empty($swallCardList[$stuffCardId])){
                    E(Constant_Status::PARAM_ERROR);
                }
                if ($stuffCardInfo['id'] == $mainCardsId) {
                    continue;
                }
                //锁定的卡牌不能转化
                if($stuffCardInfo['is_lock']) {
                    E(Constant_Status::PLAYER_CARD_IS_LOCK);
                }
                if(!empty($stuffCardInfo['star'])){
                    E(Constant_Status::PLAYER_CARD_IS_STAR);
                }
                if(!empty($stuffCardInfo['level'])){
                    E(Constant_Status::PLAYER_CARD_IS_UPGRADE);
                }
                if(!empty($stuffCardInfo['further_id'])) {
                    E(Constant_Status::PLAYER_CARD_FURTHER);
                }
                //$equalCardNum = $this->getStarTotalCostCard($stuffCardId, $stuffCardInfo);
                //转换经验值 =等级可转经验 + (星级对应白板卡牌数量 * 白板0星0级经验)
                //$cardLevelDetail =     Static_Data::getCardQualityLevel($stuffStaticCard['quality'], $stuffCardInfo['level']);
                //白板0星0级经验
                $zeroCardLevelDetail = Static_Data::getCoachCardQualityLevel($stuffStaticCard['quality'], 0);
                if(empty($zeroCardLevelDetail)){
                    E(Constant_Status::CONFIG_ERROR);
                }
                $ableExp += $zeroCardLevelDetail['trade_exp'];//$cardLevelDetail['trade_exp'] + (($equalCardNum -1) * $zeroCardLevelDetail['trade_exp']);
                $swallCardList[$stuffCardId] = $stuffCardId;
            }
        }

        //吃碎片
        if($stuffPieceIds){
            foreach ($stuffPieceIds as $staticCoachCardMemberId => $costPieceNum){
                if(!tt_is_int($staticCoachCardMemberId) || !tt_is_int($costPieceNum)  || $costPieceNum <= 0 ){
                    E(Constant_Status::PARAM_ERROR);
                }
                $pieceCardId = Static_Data::getCoachMemberPieceCardId($staticCoachCardMemberId);
                if(empty($pieceCardId)){
                    E(Constant_Status::PARAM_ERROR);
                }
                $staticCard = $this->getStaticCardInfo($pieceCardId);
                if(empty($staticCard)){
                    E(Constant_Status::PARAM_ERROR);
                }
                $coachCardQuality = Static_Data::getCardQuality($staticCard['quality']);
                if(empty($coachCardQuality['piece_num']) || $coachCardQuality['type'] != Constant_Param::COACH_CARD_TYPE){
                    E(Constant_Status::PARAM_ERROR);
                }
                $hasPieceNum = $this->redis->getCardPiece($this->uid, $staticCoachCardMemberId);
                //卡牌碎片不足
                if(empty($hasPieceNum) || $hasPieceNum < $costPieceNum) {
                    E(Constant_Status::PLAYER_CARD_PIECE_SHORT);
                }

                $zeroCardLevelDetail = Static_Data::getCoachCardQualityLevel($staticCard['quality'], 0);
                if(empty($zeroCardLevelDetail)){
                    E(Constant_Status::CONFIG_ERROR);
                }
                //1张白板卡可以转换的经验值
                $pieceAbleExp = $zeroCardLevelDetail['trade_exp'];
                //玩家选择的碎片数量可以转换的经验值
                $ableExp += intval($pieceAbleExp / $coachCardQuality['piece_num'] * $costPieceNum);

                //吃碎片--
                $this->redis->addCardPiece($this->uid, $staticCoachCardMemberId, -$costPieceNum, $this->playerExpireTime);
                //吃教练碎片log++
                M('Common_Tracer')->trace(Model_Common_Tracer::PLAYER_COACH_CARDS_PIECE_CONSUME , $this->uid , abs($costPieceNum) , $staticCoachCardMemberId, array($hasPieceNum, $mainCardsId));
                if($hasPieceNum <= $costPieceNum) {
                    $this->redis->remCardPieceList($this->uid, $staticCoachCardMemberId);
                }
            }
        }

        if($stuffItemIds){
            foreach ($stuffItemIds as $useItemId => $itemNum){
                if(!tt_is_int($useItemId) || !tt_is_int($itemNum) || $itemNum <= 0 ){
                    E(Constant_Status::PARAM_ERROR);
                }
                $staticItemInfo = Static_Data::getItemInfo($useItemId);
                //教练卡牌等级经验道具
                if(!$staticItemInfo || $staticItemInfo['type'] != Constant_Param::ITEM_TYPE_COACH_LEVEL_EXP || empty($staticItemInfo['args'])){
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
        }
        //检查已有的经验值最大可以升到哪一级
        $leftExp = $ableExp;
        $upgradeLevel = 0;
        for ($checkLevel = $oldLevel + 1; $checkLevel <= $staticStarDetail['max_level']; $checkLevel ++){
            $checkLevelDetail = Static_Data::getCoachCardQualityLevel($mainStaticCard['quality'], $checkLevel);
            if(empty($checkLevelDetail)){
                E(Constant_Status::CONFIG_ERROR);
            }
            if($leftExp < $checkLevelDetail['need_exp']){
                break;
            }
            //消耗资源++
            if (!empty($checkLevelDetail['cost'])){
                tt_cost_to_exchange($checkLevelDetail['cost'], $exchange);
            }
            $leftExp -= $checkLevelDetail['need_exp'];
            $upgradeLevel = $checkLevel;
        }
        $exchangeResult = array();
        if(!empty($exchange)){
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        foreach($swallCardList as $delCardsId){
            //删除玩家卡牌(被吞噬的卡牌需要从阵容中删除)
            $this->deletePlayerCardsInfo($delCardsId, array(
                'state'        => 0,
                'swallow_time' => $nowTime,
                'swallow_id'   => $mainCardsId,
                'swallow_type' => Model_User_Cards::SWALLOW_TYPE_UPGRADE,
            ));
        }
        $updateArr = array(
            'level_exp'=>$leftExp,
            'update_time'=>$nowTime,
        );
        $mainCardInfo['level_exp'] = $leftExp;
        //升级
        $addExtraPoints = 0;
        if($upgradeLevel > $oldLevel){
            $updateArr['level'] = $upgradeLevel;
            $mainCardInfo['level'] = $upgradeLevel;
            //达到当前等级上限，剩余经验值清零 (by:王云飞)
            if($upgradeLevel >= $staticStarDetail['max_level']){
                $updateArr['level_exp'] = 0;
                $mainCardInfo['level_exp'] = 0;

            }
            //记录成就点数(教练卡牌升级)
            for ($indexLevel = $oldLevel+1; $indexLevel <= $upgradeLevel; $indexLevel++) {
                M('User_Achievement')->triggerAddAchievement($this->uid, Model_User_Achievement::SUBTYPE_COACH_CARD_QUALITY_LEVEL, $mainStaticCard['quality'], $indexLevel);
            }

            //$oldLevelDetail = Static_Data::getCoachCardQualityLevel($mainStaticCard['quality'], $oldLevel);
            //$newLevelDetail = Static_Data::getCoachCardQualityLevel($mainStaticCard['quality'], $upgradeLevel);
            //TODO::升级加点
            //$addExtraPoints = $newLevelDetail['extra_points'] - $oldLevelDetail['extra_points'];

            //等级列表
            $this->redis->addCardsLevelList($this->uid, $mainCardsId, $upgradeLevel, $this->playerExpireTime);
            //教练卡牌升级
            M('Common_Tracer')->activity([
                Constant_Param::ACTIVITY_COACH_CARD_LEVEL => 1,
                Constant_Param::ACTIVITY_COACH_CARD_UPGRADE_LEVEL_TIMES => 1,
                Constant_Param::ACTIVITY_COACH_CARD_UPGRADE_LEVEL_ARBITRARILY => 1,
            ], $this->uid, $nowTime, [Constant_Param::ACTIVITY_COACH_CARD_LEVEL => $upgradeLevel,Constant_Param::ACTIVITY_COACH_CARD_UPGRADE_LEVEL_TIMES => $upgradeLevel], tt_monday_date_format());
        }
        //更新玩家卡牌战力
        $this->triggerUpPlayerCardAbility($this->uid, array($mainCardsId));
        //更新主卡等级
        $this->redis->setPlayerCardsInfo($mainCardsId, $updateArr, $this->playerExpireTime);
        //TODO::升级额外加点
        //if($addExtraPoints > 0){
        //    $this->redis->addPlayerCardsPoints($mainCardsId, $addExtraPoints, $this->playerExpireTime);
        //}
        //日志库记录教练卡牌升级
        M('Common_Tracer')->trace(Model_Common_Tracer::COACH_CARD_ADD_UPGRADE, $this->uid, $upgradeLevel, $mainCardsId, array($oldLevel, $oldLevelExp, $ableExp, $leftExp));

        $result = array(
            'new_level'=> max($upgradeLevel, $oldLevel),
            'old_level'=>$oldLevel,
            'level_exp'=>$leftExp,
            'exchange'=>$exchangeResult,
        );
        return $result;
    }

    /**
     * 进修新增卡牌等级上限
     * @param $playerCardsId
     * @param $quality
     * @return int|mixed
     */
    private function getAddStaticCardLevel($playerCardsId, $quality) {
        $furtherList = Static_Data::getCoachFurtherList($quality);
        $addCardLevel = 0;
        foreach ($furtherList as $furtherId) {
            $furtherInfo = Static_Data::getCoachFurtherInfo($furtherId);
            $playerCoachFurtherInfo = $this->redis->getPlayerCoachFurtherInfo($this->uid, $playerCardsId, $furtherId);
            $level = $playerCoachFurtherInfo['level'] ?? 0;
            if($level >= $furtherInfo['max_level']) {
                $addCardLevel += $furtherInfo['add_level'];
            }
        }
        return $addCardLevel;
    }

    /**
     * 删除玩家卡牌信息
     * @param $playerCardsId
     * @param $updateArr
     */
    private function deletePlayerCardsInfo($playerCardsId, $updateArr){
        Redis('CoachCards')->setPlayerCardsInfo($playerCardsId, $updateArr, $this->playerExpireTime);
        //卡牌回收
        if(isset($updateArr['state']) && empty($updateArr['state'])){
            $playerCardInfo = Redis('CoachCards')->getPlayerCardsInfo($playerCardsId, array('card_id', 'season_team_id', 'skin_id', 'skin_time', 'further_id'));
            Redis('CoachCards')->delPlayerCardsInfo($playerCardsId);
            Redis('CoachCards')->remPlayerCardList($playerCardsId, $this->uid, $this->playerExpireTime);
            //如果有备选阵容，则对应位置卡牌清除
            M("User_CoachLineup")->delSeasonSpareLineupCards($playerCardsId);
            //删除玩家卡牌所在阵容列表
            Redis('CoachLineup')->delPlayerCardsLineupList($this->uid, $playerCardsId);
            //删除卡牌赛季比赛数据
            if($playerCardInfo['season_team_id']) {
                //只删除最后赛季的，其他自然过期
                Redis('CoachCards')->delCardMatchList($playerCardInfo['season_team_id'], $playerCardsId);
            }

            //记录玩家球员PID对应的卡牌数量
            $staticCard = Static_Data::getCoachCardInfo($playerCardInfo['card_id']);
            $cardMemberInfo = Static_Data::getCardMemberInfo($staticCard['card_member_id']);
            Redis('CoachCards')->remPlayerTemplateMemberCards($this->uid, $cardMemberInfo['template_member_id'], $playerCardsId);

            //技能
            /*$playerCardsSkillInfo = Redis('Skill')->getPlayerCardsSkillInfo($playerCardsId);
            if (!empty($playerCardsSkillInfo)){
                Redis('Skill')->setPlayerCardsSkillInfo($playerCardsId, array('state' => 0), $this->playerExpireTime);
                Redis('Skill')->delPlayerCardsSkillInfo($playerCardsId);
            }*/

            //卡牌等级列表
            Redis('CoachCards')->remCardsLevelList($this->uid, $playerCardsId);

            //卡牌皮肤卸下
            /*if(!empty($playerCardInfo['skin_id'])){
                $playerCardSkin = Redis("CardSkin")->getPlayerCardSkin($this->uid, $playerCardInfo['skin_id']);
                if(!empty($playerCardSkin['cards_id']) && $playerCardSkin['cards_id'] == $playerCardsId){
                    Redis("CardSkin")->setPlayerCardSkin($this->uid, $playerCardInfo['skin_id'], array('cards_id'=>0), $this->playerExpireTime);
                }
                Redis('CoachCards')->setPlayerCardsInfo($playerCardsId, array('skin_id'=>0, 'skin_time'=>0), $this->playerExpireTime);
            }*/

            //卸下卡牌徽章
            M('User_PlayerCoachBadge')->aKeyToGetOff($playerCardsId);
        }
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
        $cardLevelDetail = Static_Data::getCoachCardQualityLevel($staticCard['quality'], $playerCardsInfo['level']);
        $zeroCardLevelDetail = Static_Data::getCoachCardQualityLevel($staticCard['quality'], 0);
        $playerCardsInfo['level_trade_exp'] = $cardLevelDetail['trade_exp'] + (($equalCardNum -1)* $zeroCardLevelDetail['trade_exp']);
        return $playerCardsInfo;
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
                    $cpCardStar = Static_Data::getCoachCardStarInfo($staticCardInfo['quality'], $i);
                    $totalCostCard += $cpCardStar['cost_card'] ?? 0;
                }
            }
            $this->tmpStarCostCardList[$staticCardInfo['quality']][$star] = $totalCostCard;
        }
        $totalCostCard = $this->tmpStarCostCardList[$staticCardInfo['quality']][$star];
        return $totalCostCard;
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
            $staticStarDetail = Static_Data::getCoachCardStarInfo($staticCardInfo['quality'], $cardInfo['star']);
            if(!empty($staticStarDetail['buff_ids'])){
                $buffIds = json_decode($staticStarDetail['buff_ids'], true);
                if(!empty($buffIds[$staticCardInfo['attack_type']])) {
                    $buffList[] = array('id' => $buffIds[$staticCardInfo['attack_type']], 'multiple' => 1);
                }
            }
        }

        //进修buff
        if(!empty($cardInfo['further']['list'])){
            foreach ($cardInfo['further']['list'] as $furtherDetails) {
                foreach ($furtherDetails as $levelId) {
                    if(empty($levelId)) {
                        continue;
                    }
                    $levelInfo = Static_Data::getCoachFurtherDetailLevelInfo($levelId);
                    if(!empty($levelInfo['buff_id'])){
                        $buffList[] = array('id' => $levelInfo['buff_id'], 'multiple' => 1);
                    }
                }
            }
        }

        //卡牌等级Buff ++
        $checkLevelDetail = Static_Data::getCoachCardQualityLevel($staticCardInfo['quality'], $cardInfo['level']);
        if(!empty($checkLevelDetail['buff_id'])){
            $buffList[] = array('id' => $checkLevelDetail['buff_id'], 'multiple' => 1);
        }

        //徽章Buff
        M('User_PlayerCoachBadge')->countPlayerCardBadgeBuff($cardInfo['id'], $buffList);

        //计算buff属性的集中处理
        $this->buffAttrs($staticCardInfo, $cardInfo, $buffList, $isFight, $addRate);

        //战力重新计算
        $cardInfo['ability'] = tt_coach_card_ability($cardInfo);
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
        $attrs['free_throw_accuracy'] = $staticCardInfo['free_throw_accuracy'] ?? 0;
        $buffAttrs = Constant_HashMap::$cardFightAttrs;
        $buffAttrs[] = 'free_throw_accuracy';

        //百分比BUFF效果值 = (白板属性 + 基础加成BUFF) * 此百分比
        $ratioStaticBuffs = $baseBuffAttr = [];
        foreach ($buffList as $buffId => $num) {
            $staticBuffInfo = Static_Data::getBuffInfo($buffId);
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

                    $ratioBuffAttr[$field] += bcdiv(bcmul($staticCardInfo[$field] + ($baseBuffAttr[$field] ?? 0), $staticBuffInfo[$field]), 100, 2);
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
     * 计算公共属性改变战力部分(不对外)
     * 玩家战力 = 自身培养属性战力 + 系统公共属性战力
     * @param $playerCardsId
     * @param $playerCardsInfo
     */
    public function getPlayerCardsInfo($playerCardsId, &$playerCardsInfo) {
        if(empty($playerCardsInfo)) {
            $playerCardsInfo = $this->redis->getPlayerCardsInfo($playerCardsId, $this->baseAttr);
        }

        //进修数据
        $playerCardsInfo['further'] = $this->getPlayerCoachFurtherList($playerCardsId, $playerCardsInfo);
        $playerCardsInfo['id'] = $playerCardsId;
    }

    /**
     * 进修升级
     * @param $playerCardsId
     * @param $furtherDetailId
     * @param $stuffCardIds
     * @param $stuffPieceIds
     * @return array
     * @throws Exception
     */
    public function upgradeCoachFurther($playerCardsId, $furtherDetailId, $stuffCardIds = array(), $stuffPieceIds= array()) {
        $this->addLock();
        $nowTime = tt_time();
        $mainCardInfo = $this->checkGetPlayerCard($playerCardsId);

        $stuffCardIds = array_unique($stuffCardIds);
        if(!is_array($stuffCardIds) || in_array($playerCardsId, $stuffCardIds)){
            E(Constant_Status::PARAM_ERROR);
        }
        $detailInfo = Static_Data::getCoachFurtherDetailInfo($furtherDetailId);
        if(empty($detailInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $info = Static_Data::getCoachFurtherInfo($detailInfo['further_id']);
        if(empty($info)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $playerCoachFurtherInfo = $this->redis->getPlayerCoachFurtherInfo($this->uid, $playerCardsId, $detailInfo['further_id']);

        //剩余可升级点数
        $hasPoint = $playerCoachFurtherInfo['has_point'] ?? 0;
        if(!empty($hasPoint)) {
            E(Constant_Status::PARAM_ERROR);
        }
        //重置次数
        $resetTimes = $playerCoachFurtherInfo['reset_times'] ?? 0;

        //当前阶段最大进修等级
        $playerMaxLevel = $playerCoachFurtherInfo['level'] ?? 0;
        if($playerMaxLevel >= $info['max_level']) {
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
        $memberCardList = Static_Data::getCardByCardMemberId($staticCardMemberId, $cardMember['type']);
        if(empty($memberCardList)){
            E(Constant_Status::CARD_NOT_EXISTS);
        }
        $qualityIdMap = Static_Data::getCardQualityMap();
        $limitLength = $qualityIdMap[$mainStaticCard['quality']]['star_limit'];

        //升星满级后才能进修
        if($mainCardInfo['star'] < $limitLength) {
            E(Constant_Status::PARAM_ERROR);
        }

        //品质必须一致
        if($info['quality'] != $mainStaticCard['quality']) {
            E(Constant_Status::PARAM_ERROR);
        }

        $levelList = Static_Data::getCoachFurtherDetailLevelList($furtherDetailId);
        $levels = array_keys($levelList);
        //每个小阶段的最大等级
        $maxLevel = max($levels);
        if(!empty($detailInfo['pre_detail_ids'])) {
            $preDetailIds = json_decode($detailInfo['pre_detail_ids'], true);
            $isMax = 0;
            foreach ($preDetailIds as $preDetailId) {
                //获取玩家进修详情
                $prePlayerCoachFurtherInfo = $this->redis->getPlayerCoachFurtherDetailInfo($this->uid, $playerCardsId, $preDetailId, $resetTimes);
                if(empty($prePlayerCoachFurtherInfo['level_id'])) {
                    continue;
                }
                $levelInfo = Static_Data::getCoachFurtherDetailLevelInfo($prePlayerCoachFurtherInfo['level_id']);
                if($levelInfo['level'] < $maxLevel) {
                    continue;
                }
                $isMax = 1;
            }
            if(empty($isMax)) {
                E(Constant_Status::PARAM_ERROR);
            }
        }


        //获取玩家进修详情
        $playerCoachFurtherDetailInfo = $this->redis->getPlayerCoachFurtherDetailInfo($this->uid, $playerCardsId, $furtherDetailId, $resetTimes);
        if(empty($playerCoachFurtherDetailInfo['level_id'])) {
            $nextLevelId = min($levelList);
        } else {
            $levelId = $playerCoachFurtherDetailInfo['level_id'];
            $levelInfo = Static_Data::getCoachFurtherDetailLevelInfo($levelId);
            if(empty($levelList[$levelInfo['level'] + 1])) {
                E(Constant_Status::PARAM_ERROR);
            }
            $nextLevelId = $levelList[$levelInfo['level'] + 1];
        }

        $nextLevelInfo = Static_Data::getCoachFurtherDetailLevelInfo($nextLevelId);
        if(empty($nextLevelInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }

        if($nextLevelInfo['level'] > $maxLevel) {
            E(Constant_Status::PARAM_ERROR);
        }

        //获取消耗资源数量
        $coachFurtherCostInfo = Static_Data::getCoachFurtherCostInfo($info['id'], $playerMaxLevel + 1);

        //判断跨级升星都需要多少
        $starList = array();
        for ($length =1; $length<=$limitLength; $length++) {
            $staticStarDetail = Static_Data::getCardStarInfo($mainStaticCard['quality'], $length);
            $starList[$length] = $staticStarDetail;
        }

        $equalCardNum = 0;
        //材料消耗的道具
        $starCost = $exchange = $lastStarCardIds = $seasonCpCardInfo = array();

        if(empty($coachFurtherCostInfo['costs'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        //材料卡等于多少张白板卡
        if(!empty($stuffCardIds)) {
            //获取所有阵容上的卡牌(不能被吃)
            $this->checkSellCoachCard($stuffCardIds);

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

                //判断是否是进修过的
                if(!empty($stuffCardInfo['further_id'])){
                    E(Constant_Status::PARAM_ERROR);
                }
                if (!isset($memberCardList[$stuffCardInfo['card_id']])) {
                    E(Constant_Status::PARAM_ERROR);
                }
                if ($stuffCardInfo['id'] == $playerCardsId) {
                    E(Constant_Status::PARAM_ERROR);
                }
                //锁定的卡牌不能转化
                if($stuffCardInfo['is_lock']) {
                    E(Constant_Status::PLAYER_CARD_IS_LOCK);
                }

                //材料卡选择数量超出
                if($equalCardNum > $coachFurtherCostInfo['cost_card']) {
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

        //只能吃同名碎片
        //碎片等于多少张白板卡（卡牌材料不足累加碎片）
        if(!empty($stuffPieceIds[$staticCardMemberId])  && $equalCardNum < $coachFurtherCostInfo['cost_card']){
            $costPieceNum = $stuffPieceIds[$staticCardMemberId];
            if(!tt_is_int($costPieceNum)){
                E(Constant_Status::PARAM_ERROR);
            }
            $pieceCardId = Static_Data::getCoachMemberPieceCardId($staticCardMemberId);
            if(empty($pieceCardId)){
                E(Constant_Status::CONFIG_ERROR);
            }
            $staticPieceCard = $this->getStaticCardInfo($pieceCardId);

            if(empty($staticPieceCard)){
                E(Constant_Status::CONFIG_ERROR);
            }
            $staticQuality = Static_Data::getCardQuality($staticPieceCard['quality']);
            $hasPieceNum = Redis('CoachCards')->getCardPiece($this->uid, $staticCardMemberId);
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
            //扣除碎片数量
           $this->redis->addCardPiece($this->uid, $staticCardMemberId, -$costPieceNum, $this->playerExpireTime);
            //吃碎片log++
            M('Common_Tracer')->trace(Model_Common_Tracer::PLAYER_COACH_CARDS_PIECE_GAIN , $this->uid , abs($costPieceNum) , $staticCardMemberId, array($playerCardsId));

            if($hasPieceNum <= $costPieceNum) {
                //碎片清空移除碎片列表
                $this->redis->remCardPieceList($this->uid, $staticCardMemberId);
            }
            $seasonDetail = Static_Data::getCardSeasonDetail($staticPieceCard['season']);
            //记录卡的赛季以便于退卡
            $seasonCpCardInfo[$seasonDetail['sort']] = array(
                'season' => $staticPieceCard['season'],
                'num' => $equalCardNum,
                'card_id' =>$pieceCardId,
                'card_member_id'=>$staticCardMemberId,
            );
        }
        //材料卡不足
        if($equalCardNum < $coachFurtherCostInfo['cost_card']) {
            E(Constant_Status::PARAM_ERROR);
        }

        tt_cost_to_exchange($coachFurtherCostInfo['costs'], $exchange);

        $costStarInfo = array(
            'duty_id' => $coachFurtherCostInfo['id'],
            'need_card' => $coachFurtherCostInfo['cost_card'],
            'cost_card' => $coachFurtherCostInfo['cost_card'],
            'cost' => $exchange,
        );

        //退卡流程
        $spitNum = $equalCardNum - $coachFurtherCostInfo['cost_card'];
        $returnCardList = $returnPieceList = array();
        if($spitNum > 0 ){
            foreach ($seasonCpCardInfo as $seasonInfo) {
                $minSeasonNum = min($spitNum, $seasonInfo['num']);
                $returnCardInfo = $this->addPlayerCardsOrPiece($seasonInfo['card_id'], $minSeasonNum);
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

        // 进修币不足时触发礼包
        $furtherTicketCostNum = 0;
        if (!empty($coachFurtherCostInfo['costs'])) {
            foreach ($coachFurtherCostInfo['costs'] as $costItem) {
                if (!empty($costItem[0]) && $costItem[0] == Constant_Param::RESOURCE_TYPE_COACH_FURTHER_TICKET) {
                    $furtherTicketCostNum += (int)$costItem[2];
                }
            }
        }
        // 进修券不足时触发礼包
        if ($furtherTicketCostNum > 0) {
            $playerResource = Redis('Resource')->getById($this->uid, array('coach_further_ticket'));
            $playerFurtherTicket = (int)($playerResource['coach_further_ticket'] ?? 0);
            if ($playerFurtherTicket < $furtherTicketCostNum) {
                M('User_ActivityTriggerGift')->checkAddTypeTriggerGift(Model_User_ActivityTriggerGift::TRIGGER_TYPE_COACH_FURTHER_TICKET, 0, 0);
            }
        }

        $exchangeResult = array();
        //扣除玩家资源
        if(!empty($exchange)) {
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        foreach($lastStarCardIds as $delCardsId){
            //删除玩家卡牌(被吞噬的卡牌需要从阵容中删除)
            $this->deletePlayerCardsInfo($delCardsId, array(
                'state'        => 0,
                'sell_time'    => $nowTime,
                'swallow_type' => self::SWALLOW_TYPE_FURTHER,
            ));
        }

        //超过当前阶段等级上限 进入下一阶段
        $coachFurtherId = $info['id'];
        if($playerMaxLevel + 1 >= $info['max_level']) {
            $coachFurtherList = Static_Data::getCoachFurtherList($mainStaticCard['quality']);
            if(!empty($coachFurtherList[$info['stage'] + 1])) {
                $coachFurtherId = $coachFurtherList[$info['stage'] + 1];
            }
        }
        $this->redis->setPlayerCardsInfo($playerCardsId, array('further_id' => $coachFurtherId));

        //更新教练进修数据
        $this->redis->setPlayerCoachFurtherInfo($this->uid, $playerCardsId, $detailInfo['further_id'], array('level' => 1,  'create_time' => $nowTime, 'last_further_detail_id' => $furtherDetailId), $this->playerExpireTime);
        $this->redis->setPlayerCoachFurtherDetailInfo($this->uid, $playerCardsId, $furtherDetailId, $resetTimes, array('level_id' => $nextLevelInfo['id'], 'create_time' => $nowTime, 'state'=>1), $this->playerExpireTime);
        //更新玩家卡牌战力
        $this->triggerUpPlayerCardAbility($this->uid, array($playerCardsId));

        $result = $costStarInfo;
        $result['return_card_list'] = $returnCardList;
        $result['return_piece_list'] = $returnPieceList;
        $result['exchange'] = $exchangeResult;
        return $result;
    }

    /**
     * 重置教练进修
     * @param $playerCardsId
     * @param $coachFurtherId
     * @return array
     * @throws Exception
     */
    public function resetCoachFurther($playerCardsId, $coachFurtherId) {
        $this->addLock();
        $nowTime = tt_time();
        $this->checkGetPlayerCard($playerCardsId);

        $info = Static_Data::getCoachFurtherInfo($coachFurtherId);
        if(empty($info)) {
            E(Constant_Status::PARAM_ERROR);
        }

        //获取玩家教练进修
        $playerCoachFurtherInfo = $this->redis->getPlayerCoachFurtherInfo($this->uid, $playerCardsId, $coachFurtherId);

        //剩余可升级点数
        $hasPoint = $playerCoachFurtherInfo['has_point'] ?? 0;
        if(!empty($hasPoint)) {
            E(Constant_Status::PARAM_ERROR);
        }
        //重置次数
        $resetTimes = $playerCoachFurtherInfo['reset_times'] ?? 0;

        //当前阶段最大进修等级
        $playerMaxLevel = $playerCoachFurtherInfo['level'] ?? 0;
        if(empty($playerMaxLevel)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $exchange = array();
        tt_cost_to_exchange(array(array($info["reset_cost_type"], 0, $info["reset_cost_num"])), $exchange);

        //扣除玩家资源
        $exchangeResult = M('User_Player')->exchange($exchange);

        //更新教练进修数据
        $this->redis->setPlayerCoachFurtherInfo($this->uid, $playerCardsId, $coachFurtherId, array('reset_times' => 1, 'has_point' => $playerMaxLevel,'reset_time' => $nowTime), $this->playerExpireTime);

        //清除重置之前的数据
        $coachFurtherDetailList = Static_Data::getCoachFurtherDetailList($coachFurtherId);
        if(!empty($coachFurtherDetailList)) {
            foreach ($coachFurtherDetailList as $furtherDetailId) {
                $this->redis->setPlayerCoachFurtherDetailInfo($this->uid, $playerCardsId, $furtherDetailId, $resetTimes, array('state'=>0), $this->playerExpireTime);
                $this->redis->delPlayerCoachFurtherDetailInfo($this->uid, $playerCardsId, $furtherDetailId, $resetTimes);
            }
        }

        //更新玩家卡牌战力
        $this->triggerUpPlayerCardAbility($this->uid, array($playerCardsId));

        return array(
            'exchange' => $exchangeResult,
        );
    }

    /**
     * 重置后加点
     * @param $playerCardsId
     * @param $coachFurtherId
     * @param array $coachFurtherDetailList
     * @return true
     * @throws Exception
     */
    public function addCoachFurtherlevel($playerCardsId, $coachFurtherId, $coachFurtherDetailList = array()) {
        $this->addLock();
        $nowTime = tt_time();
        $mainCardInfo = $this->checkGetPlayerCard($playerCardsId);

        $playerCoachFurtherInfo = $this->redis->getPlayerCoachFurtherInfo($this->uid, $playerCardsId, $coachFurtherId);

        //当前阶段等级
        $playerMaxLevel = $playerCoachFurtherInfo['level'] ?? 0;
        //剩余可升级点数
        $hasPoint = $playerCoachFurtherInfo['has_point'] ?? 0;
        if(empty($hasPoint)) {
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
        $memberCardList = Static_Data::getCardByCardMemberId($staticCardMemberId, $cardMember['type']);
        if(empty($memberCardList)){
            E(Constant_Status::CARD_NOT_EXISTS);
        }
        $qualityIdMap = Static_Data::getCardQualityMap();
        $limitLength = $qualityIdMap[$mainStaticCard['quality']]['star_limit'];

        //升星满级后才能进修
        if($mainCardInfo['star'] < $limitLength) {
            E(Constant_Status::PARAM_ERROR);
        }

        $info = Static_Data::getCoachFurtherInfo($coachFurtherId);
        if(empty($info)) {
            E(Constant_Status::PARAM_ERROR);
        }

        //品质必须一致
        if($info['quality'] != $mainStaticCard['quality']) {
            E(Constant_Status::PARAM_ERROR);
        }

        if($playerMaxLevel > $info['max_level']) {
            E(Constant_Status::PARAM_ERROR);
        }

        //重置次数
        $resetTimes = $playerCoachFurtherInfo['reset_times'] ?? 0;

        //本次一共增加等级
        $addLevel = 0;
        foreach ($coachFurtherDetailList as $furtherDetailId => $furtherDetailLevelId) {
            $detailInfo = Static_Data::getCoachFurtherDetailInfo($furtherDetailId);
            if(empty($detailInfo)) {
                E(Constant_Status::PARAM_ERROR);
            }
            //获取玩家进修详情
            $levelInfo = Static_Data::getCoachFurtherDetailLevelInfo($furtherDetailLevelId);
            if(empty($levelInfo)) {
                E(Constant_Status::PARAM_ERROR);
            }

            if($levelInfo['further_detail_id'] != $furtherDetailId) {
                E(Constant_Status::PARAM_ERROR);
            }
            $addLevel += $levelInfo['level'];

            $this->redis->setPlayerCoachFurtherDetailInfo($this->uid, $playerCardsId, $furtherDetailId, $resetTimes, array('level_id' => $furtherDetailLevelId, 'create_time' => $nowTime,'state'=>1), $this->playerExpireTime);
        }

        if($addLevel != $hasPoint) {
            E(Constant_Status::PARAM_ERROR);
        }

        $this->redis->setPlayerCoachFurtherInfo($this->uid, $playerCardsId, $coachFurtherId, array('has_point' => 0), $this->playerExpireTime);

        //更新玩家卡牌战力
        $this->triggerUpPlayerCardAbility($this->uid, array($playerCardsId));
        return true;
    }

    /**
     * 获取玩家教练进修列表
     * @param $playerCardsId
     * @param $playerCardsInfo
     * @return array
     * @throws Exception
     */
    public function getPlayerCoachFurtherList($playerCardsId, $playerCardsInfo) {
        $further = array();
        if(!empty($playerCardsInfo['further_id'])) {
            $staticCard = $this->getStaticCardInfo($playerCardsInfo['card_id']);
            $coachFurtherList = Static_Data::getCoachFurtherList($staticCard['quality']);
            $playerCurrentCoachFurtherInfo = Static_Data::getCoachFurtherInfo($playerCardsInfo['further_id']);
            $playerFurtherStage = $playerCurrentCoachFurtherInfo['stage'] ?? 1;
            foreach ($coachFurtherList as $coachFurtherId) {
                $staticCoachFurtherInfo = Static_Data::getCoachFurtherInfo($coachFurtherId);
                if($staticCoachFurtherInfo['stage'] > $playerFurtherStage) {
                    break;
                }
                $playerCoachFurtherInfo = $this->redis->getPlayerCoachFurtherInfo($this->uid, $playerCardsId, $coachFurtherId);
                $resetTimes = $playerCoachFurtherInfo['reset_times'] ?? 0;
                $further['points'][$coachFurtherId] = $playerCoachFurtherInfo['has_point'] ?? 0;
                $further['levels'][$coachFurtherId] = $playerCoachFurtherInfo['level'] ?? 0;
                $further['last_further_detail_id'][$coachFurtherId] = $playerCoachFurtherInfo['last_further_detail_id'] ?? 0;
                $staticCoachFurtherDetailList = Static_Data::getCoachFurtherDetailList($coachFurtherId);
                foreach ($staticCoachFurtherDetailList as $staticCoachFurtherDetailId) {
                    $playerCoachFurtherDetailInfo = $this->redis->getPlayerCoachFurtherDetailInfo($this->uid, $playerCardsId, $staticCoachFurtherDetailId, $resetTimes);
                    $further['list'][$coachFurtherId][$staticCoachFurtherDetailId] = $playerCoachFurtherDetailInfo['level_id'] ?? 0;
                }
            }
        }
        return $further;
    }

    /**
     * 获得玩家教练卡库扩容信息
     * @return mixed
     * @throws Exception
     */
    public function getCoachCardLimitInfo() {
        $map = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_COACH_CARD_LIMIT_ADD, true);
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_LIMIT_CONFIG, true);
        $configNum = $config["user_coach_max_num"];
        // 扩容数量
        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('add_coach_card_limit'));
        if(empty($playerExtraInfo['add_coach_card_limit'])){
            $playerExtraInfo['add_coach_card_limit'] = 0;
        }
        $addCardLimit = $playerExtraInfo['add_coach_card_limit'];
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
     * 玩家教练卡库扩容
     * @param $userCardLimit
     * @return bool|int|mixed
     * @throws Exception
     */
    function addCoachCardLimit($userCardLimit) {
        $this->addLock(); // 加锁
        $resourceType = Constant_Param::RESOURCE_TYPE_DIAMOND;
        $map = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_COACH_CARD_LIMIT_ADD, true);
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_LIMIT_CONFIG, true);
        $configNum = $config["user_coach_max_num"];
        // 扩容数量
        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('add_coach_card_limit'));
        if(empty($playerExtraInfo['add_coach_card_limit'])){
            $playerExtraInfo['add_coach_card_limit'] = 0;
        }
        $addCardLimit = $playerExtraInfo['add_coach_card_limit'];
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
        $result["user_card_limit"] = $config["user_coach_max_num"] + $addCardLimit; // 当前
        $result["add_card_limit"] = $map[$addCardLimit]["a"]; // 增量
        $result["total_card_limit"] = $config["user_coach_max_num"] + $addCardLimit + $map[$addCardLimit]["a"]; // 扩容后
        $tmp = $addCardLimit + $result["add_card_limit"];
        $result["has_next_card_limit"] = (int)isset($map[$tmp]);
        Redis('PlayerExtra')->savePlayerExtra($this->uid, array('add_coach_card_limit'=>$addCardLimit + $map[$addCardLimit]["a"]), $this->playerExpireTime);
        return $result;
    }

    /**
     * @desc 获取玩家教练卡库上限数量
     * @param int $playerId
     * @return int
     */
    public function getPlayerCardMaxNum($playerId = 0){
        if(empty($playerId)){
            $playerId = $this->uid;
        }
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_LIMIT_CONFIG, true);
        // 扩容数量
        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($playerId, array('add_coach_card_limit'));
        if(empty($playerExtraInfo['add_coach_card_limit'])){
            $playerExtraInfo['add_coach_card_limit'] = 0;
        }
        //当前玩家卡库上限
        $maxNum = $config["user_coach_max_num"] + $playerExtraInfo['add_coach_card_limit'];
        return $maxNum;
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
        $hasNum = $this->redis->getPlayerCardNum($playerId);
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
     * 碎片合成卡牌
     * @param $staticCardId
     * @param $num:卡牌数量
     * @throws Exception
     * @return array
     */
    public function coachPieceToCard($staticCardMemberId, $num, $toStaticCardId) {
        $this->addLock();
        if(!tt_is_int($num) || $num <= 0){
            E(Constant_Status::PARAM_ERROR);
        }
        //检查卡库上限
        $this->checkCardNumLimit($num);
        $cardMember = Static_Data::getCardMemberInfo($staticCardMemberId);
        if(empty($cardMember) || $cardMember['type'] != Constant_Param::COACH_CARD_TYPE){
            E(Constant_Status::PARAM_ERROR);
        }
        $pieceCardId = Static_Data::getCoachMemberPieceCardId($staticCardMemberId);
        if(empty($pieceCardId)){
            E(Constant_Status::PARAM_ERROR);
        }
        //目标卡牌
        $staticCard = $this->getStaticCardInfo($toStaticCardId);
        if(empty($staticCard)){
            E(Constant_Status::PARAM_ERROR);
        }
        $memberCardList = Static_Data::getCoachCardByCardMemberId($staticCardMemberId);
        if(empty($memberCardList) || !isset($memberCardList[$toStaticCardId])){
            E(Constant_Status::CARD_NOT_EXISTS);
        }
        //检查玩家是否拥有目标卡牌(无法合成没有获得过的卡牌 )
        if($toStaticCardId != $pieceCardId){
            $hasList = M('User_CoachCardGroup')->checkHasCardGroup(array($toStaticCardId));
            if(empty($hasList['has_list']) || !in_array($toStaticCardId, $hasList['has_list'])){
                E(Constant_Status::PLAYER_CARD_NOT_OWN);
            }
        }
        $cardQuality = Static_Data::getCardQuality($staticCard['quality']);
        if(empty($cardQuality) || $cardQuality['type'] != Constant_Param::COACH_CARD_TYPE){
            E(Constant_Status::CARD_NOT_EXISTS);
        }
        $costPieceNum = (int)($cardQuality['piece_num'] * $num);
        $costPieceNum = abs($costPieceNum);
        $hasPieceNum = $this->redis->getCardPiece($this->uid, $staticCardMemberId);
        //卡牌碎片数量不足
        if($hasPieceNum < $costPieceNum) {
            E(Constant_Status::PLAYER_CARD_PIECE_SHORT);
        }
        $this->redis->addCardPiece($this->uid, $staticCardMemberId, -$costPieceNum, $this->playerExpireTime);
        //吃教练碎片log++
        M('Common_Tracer')->trace(Model_Common_Tracer::PLAYER_COACH_CARDS_PIECE_CONSUME , $this->uid , $costPieceNum , $staticCardMemberId, array($hasPieceNum, $toStaticCardId));

        if($hasPieceNum <= $costPieceNum) {
            $this->redis->remCardPieceList($this->uid, $staticCardMemberId);
        }

        list(, , $newIdList) = $this->addPlayerCards($toStaticCardId, $staticCard, $num);
        //教练碎片合成
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_COACH_PIECE2CARD_TIMES => $num,
        ], $this->uid, tt_time(), [
            Constant_Param::ACTIVITY_COACH_PIECE2CARD_TIMES => $staticCard['quality'],
        ]);
        $result = array(
            'num'=>$num,
            'new_id_list'=>$newIdList,
        );
        return $result;
    }

    /**
     * 教练卡牌分解成碎片
     * @param $cardsId
     * @throws Exception
     * @return array
     */
    public function coachCardToPiece($cardsId) {
        $this->addLock();
        $this->checkSellCoachCard(array($cardsId));
        //获取备选阵容
        $seasonSpareLineupList = M("User_Lineup")->getSeasonSpareLineupListByType();
        //TODO::获取玩家教练卡牌所在阵容列表
        $lineupIds = Redis('CoachLineup')->getPlayerCardsLineupList($this->uid, $cardsId);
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
        $playerCardsInfo = $this->redis->getPlayerCardsInfo($cardsId);
        if(empty($playerCardsInfo) || empty($playerCardsInfo['state'])) {
            E(Constant_Status::PLAYER_CARD_NOT_EXISTS);
        }
        if(empty($playerCardsInfo['player_id']) || $playerCardsInfo['player_id'] != $this->uid) {
            E(Constant_Status::PLAYER_CARD_NOT_EXISTS);
        }
        if (!empty($playerCardsInfo['is_lock'])) {
            E(Constant_Status::PLAYER_CARD_IS_LOCK);
        }
        //进修卡牌无法分解
        if(!empty($playerCardsInfo['further_id'])) {
            E(Constant_Status::PLAYER_CARD_FURTHER);
        }

        $staticCard = $this->getStaticCardInfo($playerCardsInfo['card_id']);
        if(empty($staticCard['card_member_id'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $cardMember = Static_Data::getCardMemberInfo($staticCard['card_member_id']);
        if(empty($cardMember) || $cardMember['type'] != Constant_Param::COACH_CARD_TYPE){
            E(Constant_Status::PARAM_ERROR);
        }
        //升星花费的卡牌总数量
        $cardQuality = Static_Data::getCardQuality($staticCard['quality']);
        if(empty($cardQuality) || $cardQuality['type'] != Constant_Param::COACH_CARD_TYPE){
            E(Constant_Status::CONFIG_ERROR);
        }
        if(empty($cardQuality['card_piece_cost'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        //计算总白板卡牌数量
        $totalCostCard = $this->getStarTotalCostCard($cardsId, $playerCardsInfo);
        $dutyCosts = array();
        //TODO::计算专职额外加的等级上限
//        if(!empty($playerCardsInfo['duty_ids'])) {
//            foreach ($playerCardsInfo['duty_ids'] as $floor => $dutyIds) {
//                foreach ($dutyIds as $dutyId) {
//                    if(empty($dutyId)) {
//                        continue;
//                    }
//                    //获取回退资源卡牌数量
//                    $this->getResetCostInfo($dutyId, $dutyCosts, $totalCostCard);
//                }
//            }
//        }

        if($totalCostCard <= 0){
            E(Constant_Status::PARAM_ERROR);
        }
        $exchange = array();
        tt_cost_to_exchange($cardQuality['card_piece_cost'], $exchange, $totalCostCard);
        //扣除玩家资源
        $exchangeResult = M('User_Player')->exchange($exchange);
        $nowTime = tt_time();
        //更新卡牌状态回收时间
        $updatePlayerCardsData = array(
            'state'        => 0,
            'swallow_time' => $nowTime,
            'sell_time'    => $nowTime,
            'swallow_type' => Model_User_Cards::SWALLOW_TYPE_PIECE,
        );
        //卡牌失效
        $this->deletePlayerCardsInfo($cardsId, $updatePlayerCardsData);

        $staticCardMemberId = $staticCard['card_member_id'];
        //增加碎片
        $addPieceNum = (int)($cardQuality['piece_num'] * $totalCostCard);
        $this->addCardPiece($staticCardMemberId, $addPieceNum, 1);
        //教练卡牌转成碎片
        M('Common_Tracer')->trace(Model_Common_Tracer::COACH_CARD_TO_PIECE, $this->uid, $cardsId, $totalCostCard, array($addPieceNum, $staticCardMemberId, $playerCardsInfo['card_id'], $staticCard['quality']));
        $result = array(
            'add_piece_num'=>$addPieceNum,
            'exchange'=>$exchangeResult,
            'total_card_num'=>$totalCostCard,
        );
        return $result;
    }

    /**
     * 教练碎片批量回收
     * @param $staticCards
     * @return array
     * @throws Exception
     */
    public function tradeCoachPiece($staticCardMembers, $isCostDiamond = false) {
        $this->addLock();
        $staticCardMemberIds = array_keys($staticCardMembers);
        $pieceNums = $this->redis->mGetCardPiece($this->uid, $staticCardMemberIds, 'num');
        $addAllScoutNum = $costDiamondNum = 0;
        $tradePieceQualities = [];
        foreach ($staticCardMemberIds as $k => $staticCardMemberId) {
            $staticCardMember = Static_Data::getCardMemberInfo($staticCardMemberId);
            if(empty($staticCardMember) || $staticCardMember['type'] != Constant_Param::COACH_CARD_TYPE){
                E(Constant_Status::PARAM_ERROR);
            }
            $pieceCardId = Static_Data::getCoachMemberPieceCardId($staticCardMemberId);
            if(empty($pieceCardId)){
                E(Constant_Status::CONFIG_ERROR);
            }
            $staticCard = $this->getStaticCardInfo($pieceCardId);
            if(empty($staticCard)){
                E(Constant_Status::PARAM_ERROR);
            }
            $staticQuality = Static_Data::getCardQuality($staticCard['quality']);
            if(empty($staticQuality) || $staticQuality['type'] != Constant_Param::COACH_CARD_TYPE){
                E(Constant_Status::PARAM_ERROR);
            }
            $costNum = $staticCardMembers[$staticCardMemberId];
            if($costNum <= 0){
                E(Constant_Status::CONFIG_ERROR);
            }
            $hasNum = (int)$pieceNums[$k];
            if(empty($hasNum) || $costNum > $hasNum) {
                E(Constant_Status::PLAYER_CARD_PIECE_SHORT);
            }
            $this->redis->addCardPiece($this->uid, $staticCardMemberId, -$costNum, $this->playerExpireTime);
            //吃教练碎片log++
            M('Common_Tracer')->trace(Model_Common_Tracer::PLAYER_COACH_CARDS_PIECE_CONSUME , $this->uid , abs($costNum) , $staticCardMemberId, array($isCostDiamond?1:0, $hasNum) );

            if($hasNum <= $costNum) {
                $this->redis->remCardPieceList($this->uid, $staticCardMemberId);
            }

            $addScoutNum = intval($staticQuality['scout_num'] * $costNum / $staticQuality['piece_num']);
            //钻石双倍回收
            if($isCostDiamond){
                $costDiamondNum += intval($staticQuality['recycle_cost_diamond'] / $staticQuality['piece_num']  * $costNum);
                $addScoutNum = $addScoutNum * 2;
            }
            $addAllScoutNum += $addScoutNum;
            if (!isset($tradePieceQualities[$staticCard['quality']])) {
                $tradePieceQualities[$staticCard['quality']] = 0;
            }
            $tradePieceQualities[$staticCard['quality']] += $costNum;
        }
        //TODO::check:回收获得球探币
        $exchange = array();
        tt_reward_to_exchange([[Constant_Param::RESOURCE_TYPE_SCOUT, 0, $addAllScoutNum]], $exchange);
        if($costDiamondNum){
            tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_DIAMOND, 0, abs($costDiamondNum)]], $exchange);
        }
        $exchangeResult = M('User_Player')->exchange($exchange);

        $nowTime = tt_time();
        foreach ($tradePieceQualities as $quality => $tradePieceNum) {
            M('Common_Tracer')->activity([
                Constant_Param::ACTIVITY_COACH_CARD_PIECE_TRADE => $tradePieceNum,
            ], $this->uid, $nowTime, [
                Constant_Param::ACTIVITY_COACH_CARD_PIECE_TRADE => $quality,
            ]);
        }
        $result = array(
            'exchange' => $exchangeResult,
            'add_scout_num' => $addAllScoutNum,
        );
        return $result;
    }

    /**
     * @desc 教练卡牌回收
     * @param array     $cardIds
     * @param bool      $isDoubleRecycle   是否花费钻石双倍加成
     * @return array|int
     * @throws Exception
     */
    public function tradeCoachCard(Array $cardIds, $isDoubleRecycle = false) {
        //加锁
        $this->addLock();

        //是否可以出售
        $this->checkSellCoachCard($cardIds);

        //TODO::卡牌转化详情预览
        $tradeInfo = $this->tradeCardPreview($cardIds, $isDoubleRecycle, false);

        $totalCostDiamondNum = $tradeInfo['cost_diamond_num'];
        $totalScoutNum = $tradeInfo['scout_num'];

        $nowTime = tt_time();

        //修改状态
        foreach ($cardIds as $playerCardsId) {
            //更新卡牌状态回收时间
            $updatePlayerCardsData = array(
                'state'        => 0,
                'sell_time'    => $nowTime,
                'swallow_type' => Model_User_Cards::SWALLOW_TYPE_TRAD,
            );
            //卡牌失效
            $this->deletePlayerCardsInfo($playerCardsId, $updatePlayerCardsData);
        }

        $consumeResource = array();

        //钻石
        if (!empty($totalCostDiamondNum)){
            tt_reward_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_DIAMOND , 0 , -$totalCostDiamondNum)), $consumeResource);
        }
        //球探币
        if(!empty($totalScoutNum)) {
            tt_reward_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_SCOUT , 0 , $totalScoutNum)), $consumeResource);

            //活跃任务次数统计（回收获得球探币）
            M('Common_Tracer')->activity([
                Constant_Param::ACTIVITY_CARD_TRADE_RESOURCE_NUM => $totalScoutNum,
            ], $this->uid, $nowTime, array(), tt_monday_date_format());
        }

        $exchangeResult = M('User_Player')->exchange($consumeResource);

        foreach ($tradeInfo['trade_card_list'] as $tradeCard) {
            M('Common_Tracer')->activity([
                Constant_Param::ACTIVITY_COACH_CARD_TRADE => $tradeCard['trade_num'],
            ], $this->uid, $nowTime, [
                Constant_Param::ACTIVITY_COACH_CARD_TRADE => $tradeCard['quality'],
            ]);
        }

        return ['exchange' => $exchangeResult];
    }

    /**
     * 守护进程更新玩家单张教练卡牌战力
     * @param $playerCoachCardsId
     * @return bool|int
     * @throws Exception
     */
    public function queueUpdatePlayerCoachCardAbility($playerCoachCardsId, $playerCoachCardsInfo = array()){
        $this->getPlayerCardsInfo($playerCoachCardsId, $playerCoachCardsInfo);
        if(empty($playerCoachCardsInfo['state']) || empty($playerCoachCardsInfo['card_id']) || empty($playerCoachCardsInfo['player_id']) || $playerCoachCardsInfo['player_id'] != $this->uid){
            return false;
        }
        $staticCardInfo = Static_Data::getCoachCardInfo($playerCoachCardsInfo['card_id']);
        if(empty($staticCardInfo)){
            return false;
        }
        $currAbility = $playerCoachCardsInfo['ability'];
        $this->getCardAbilityAttr($playerCoachCardsInfo, $staticCardInfo);

        $playerCoachCardsInfo['total_cost_card_num'] = $this->getStarTotalCostCard($playerCoachCardsId, $playerCoachCardsInfo);
        //更新此教练卡牌所在阵容的战力
        $inLineupIds = Redis('CoachLineup')->getPlayerCardsLineupList($this->uid, $playerCoachCardsId);
        if($inLineupIds){
            foreach ($inLineupIds as $lineupId){
                M('User_CoachLineup')->triggerUpPlayerLineupAbility($this->uid, $lineupId);
            }
        }

        //通知数据
        $notifyPlayerCardsData = $playerCoachCardsInfo;
        unset($playerCoachCardsInfo['skill']);

        //通知玩家更新卡牌信息
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['coach_card_list' => [$playerCoachCardsId => $notifyPlayerCardsData]], [$this->uid]);
        //更新卡牌数据
        unset( $playerCoachCardsInfo['total_cost_card_num'], $playerCoachCardsInfo['level_trade_exp']);

        $update = [
            'ability' => $playerCoachCardsInfo['ability']
        ];
        foreach (Constant_HashMap::$cardFightAttrs as $field) {
            $update[$field] = $playerCoachCardsInfo[$field];
        }

        $this->redis->setPlayerCardsInfo($playerCoachCardsId, $update, $this->playerExpireTime);
        //日志记录教练卡牌战力变化
        M('Common_Tracer')->trace(Model_Common_Tracer::COACH_CARD_ABILITY_CHANGE, $this->uid, $playerCoachCardsId, $playerCoachCardsInfo['card_id'], array($currAbility, $playerCoachCardsInfo['ability']));
        //战力变化
        if($playerCoachCardsInfo['ability'] != $currAbility){
            //记录成就点数(教练卡牌战力)
           M('User_Achievement')->triggerAddAchievement($this->uid, Model_User_Achievement::SUBTYPE_COACH_CARD_QUALITY_ABILITY, $staticCardInfo['quality'], 0, array('num' => $playerCoachCardsInfo['ability']));
        }
        Redis()->commitMulti();
        return true;
    }

    /**
     * 获取教练同球员卡牌列表
     * 排序(是否拥有+战力)
     * @param $cardMemberId
     * @return array
     * @throws Exception
     */
    public function getCoachCardMemberList($cardMemberId, $quality = 0){
        $cardMember = Static_Data::getCardMemberInfo($cardMemberId);
        if(empty($cardMember) || $cardMember['type'] != Constant_Param::COACH_CARD_TYPE){
            E(Constant_Status::PARAM_ERROR);
        }
        $pieceCardId = Static_Data::getCoachMemberPieceCardId($cardMemberId);
        $memberCardList = Static_Data::getCoachCardByCardMemberId($cardMemberId);
        $list = array();
        if($memberCardList){
            //玩家教练图鉴
            $playerCoachCardGroupList = Redis('CoachCardGroup')->getPlayerCoachCardGroupList($this->uid);
            foreach ($memberCardList as $staticCardId =>$info){
                if($quality && (empty($info['quality']) || $info['quality'] != $quality)){
                    continue;
                }
                $isHave = in_array($staticCardId, $playerCoachCardGroupList) ?1:0;
                //闪耀蓝卡, 按出蓝卡的时间倒序
                $tmp = array(
                    'card_id'=>$staticCardId,
                );
//                if($quality == Constant_Param::CARD_QUALITY_SHINE){
//                    $tmp['info'] = Static_Data::getCardShineInfo($staticCardId);
//                    if(empty($tmp['info'])){
//                        continue;
//                    }
//                    $sort = sprintf("%10d", $tmp['info']['match_time']);
//                }else{
                    if ($staticCardId == $pieceCardId){
                        $isHave = 1;
                    }
                    $sort = $isHave .  sprintf("%04d", $info['ability']);
                    $tmp['is_default'] = $staticCardId == $pieceCardId?1:0;
               // }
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
     * 教练卡牌传授(不同名卡牌间的培养属性转移：等级 + ..)
     * @param $mainCardsId
     * @param $waitCardsId
     * @return array
     * @throws Exception
     */
    public function setCoachCardImpart($mainCardsId, $waitCardsId){
        $this->addLock();
        if(!tt_is_int($mainCardsId) || !tt_is_int($waitCardsId) || $mainCardsId == $waitCardsId){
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
        $staticStarDetail = Static_Data::getCoachCardStarInfo($mainStaticCard['quality'], $mainCardInfo['star']);
        //计算进修额外加的等级上限
        $addCardLevel = $this->getAddStaticCardLevel($mainCardsId, $mainStaticCard['quality']);
        if(!empty($addCardLevel)) {
            $staticStarDetail['max_level'] += $addCardLevel;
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

        //by@王云飞20231101：用传承卡的点数和分配 覆盖 主卡牌
        $mainCardArr = array(
            'level'=>$updateCardInfo['level'],
            'level_exp'=>$updateCardInfo['level_exp'],
            //TODO::确认教练卡牌是否没有点数分配
            //'points'=>$updateCardInfo['points'],
            //'points_dist'=>$updateCardInfo['points_dist'],
        );
        //达到当前最大等级， 多余经验不保留
        if($mainCardArr['level'] >= $staticStarDetail['max_level']){
            $mainCardArr['level_exp'] = 0;
        }

        $updateCardArr = array(
            'level'=>0,
            'level_exp'=>0,
            //TODO::确认教练卡牌是否没有点数分配
            //'points'=>0,
            //'points_dist'=>array(),
        );
        //更新等级
        $this->redis->setPlayerCardsInfo($mainCardsId, $mainCardArr, $this->playerExpireTime);
        $this->redis->setPlayerCardsInfo($waitCardsId, $updateCardArr, $this->playerExpireTime);
        $this->redis->addCardsLevelList($this->uid, $mainCardsId, $updateCardInfo['level'], $this->playerExpireTime);
        $this->redis->remCardsLevelList($this->uid, $waitCardsId);

        //更新玩家教练卡牌战力
        $this->triggerUpPlayerCardAbility($this->uid, array($mainCardsId));
        $this->triggerUpPlayerCardAbility($this->uid, array($waitCardsId));

        //日志库记录教练卡牌等级传授
        M('Common_Tracer')->trace(Model_Common_Tracer::COACH_CARD_ADD_LEVEL_IMPART, $this->uid, $mainCardsId, $waitCardsId, array($updateCardInfo['level'], $updateCardInfo['level_exp'], $mainCardInfo['level'], $mainCardInfo['level_exp']));
        $result = array(
            'exchange'=>$exchangeResult,
        );
        return $result;
    }

    /**
     * @desc 展示教练卡牌出售信息
     * @param $playerCardsInfo
     * @param $pcId
     * @param int $type:回收类型(0宝石回收 1名人券回收 2 满阶同球员卡牌转换)
     * @throws Exception
     */
    public function viewSellCoachCardInfo(&$playerCardsInfo, $pcId, $type = 0) {
        $recycleType = $type == 2 ? 2 : 1;
        //卡牌转化获得的碎片
        $cardQualityMap = Static_Data::getCardQualityMap();

        //获取名人堂回收配置
        $famousRecycleData = array();
        $famousRecycleList = $this->getFamousRecycleListByQuality($playerCardsInfo['card_info']['quality'], $recycleType);
        if (!empty($famousRecycleList)){
            $ability = $playerCardsInfo['card_info']['ability'];
            foreach ($famousRecycleList as $v){
                if ($ability >= $v['ability_min'] && $ability <= $v['ability_max']){
                    $famousRecycleData = array('famous_type' => $v['famous_type'], 'famous' => $v['famous']);
                    break;
                }
            }
        }

        //升星花费的卡牌总数量
        $totalCostCard = $this->getStarTotalCostCard($pcId, $playerCardsInfo);
        $playerCardsInfo['card_info']['scout_num']           = !empty($cardQualityMap[$playerCardsInfo['card_info']['quality']]['scout_num']) ? $cardQualityMap[$playerCardsInfo['card_info']['quality']]['scout_num'] * $totalCostCard : 0;
        $playerCardsInfo['card_info']['total_cost_card_num'] = $totalCostCard;

        //名人堂回收
        $playerCardsInfo['card_info']['famous_type']         = !empty($famousRecycleData['famous_type']) ? $famousRecycleData['famous_type'] : 0;
        $playerCardsInfo['card_info']['famous']              = !empty($famousRecycleData['famous']) ? $famousRecycleData['famous'] * $totalCostCard : 0;
    }

    /**
     * 教练卡牌继承效果预览
     * 2.6版本新增，低品质卡为主，继承的材料球卡的品质高于主卡时，无法被继承（by:王云飞）
     * 20241010:V3.1.1:单张卡牌支持多次继承(by:王云飞）
     * @param $mainCardsId
     * @param $inheritCardsId
     * @return array
     * @throws Exception
     */
    public function previewCoachInherit($mainCardsId, $inheritCardsId){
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

        //2.6版本新增，低品质卡为主，继承的材料球卡的品质高于主卡时，无法被继承（by:王云飞）
        if($mainStaticCard['quality'] < $inheritStaticCard['quality']){
            E(Constant_Status::PLAYER_CARD_INHERIT_QUALITY_ERROR);
        }

        //TODO::教练其他属性check （'duty_ids','points','points_dist','factor_list','duty_factor_list'）
        foreach (array('star','level','level_exp') as $field){
            $mainCardInfo[$field] = $inheritCardInfo[$field];
            //if($field == 'points_dist' || $field == 'factor_list' || $field == 'duty_factor_list' || $field == 'duty_ids'){
            //    $inheritCardInfo[$field] = array();
            //}else{
                $inheritCardInfo[$field] = 0;
            //}
        }


        foreach (Constant_HashMap::$cardFightAttrs as $attr){
            $mainCardInfo[$attr] = $inheritCardInfo[$attr];
            $inheritCardInfo[$attr] = 0;
        }
        //教练进修
        if(!empty($inheritCardInfo['further_id'])){
            $mainCardInfo['further'] = $this->getPlayerCoachFurtherList($inheritCardsId, $inheritCardInfo);
            $mainCardInfo['further_id'] = $inheritCardInfo['further_id'];
            $inheritCardInfo['further_id'] = 0;
        }
        $this->getCardAbilityAttr($mainCardInfo, $mainStaticCard);
        $this->getCardAbilityAttr($inheritCardInfo, $inheritStaticCard);
        $result = array(
            'main_card'=>$mainCardInfo,
            'inherit_card'=>$inheritCardInfo,
        );
        return $result;
    }

    /**
     * 教练卡牌继承逻辑（限制同名卡牌）
     * 主卡继承被继承卡牌所有培养属性，赛季数据，荣誉
     * 被继承卡牌变成白板
     * 2.6版本新增，低品质卡为主，继承的材料球卡的品质高于主卡时，无法被继承（by:王云飞）
     * 20241010:V3.1.1:单张卡牌支持多次继承(by:王云飞）
     * @param $mainCardsId
     * @param $inheritCardsId
     * @return array
     * @throws Exception
     */
    public function setCoachCardInherit($mainCardsId, $inheritCardsId) {
        $this->addLock();
        $nowTime = tt_time();
        if(!tt_is_int($mainCardsId) || !tt_is_int($inheritCardsId) || $mainCardsId == $inheritCardsId){
            E(Constant_Status::PARAM_ERROR);
        }
        //花钱
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_LEVEL_INTERHIT, true);
        if(empty($config['inherit_cost_type']) || empty($config['inherit_cost_num'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $mainCardInfo = $this->checkGetPlayerCard($mainCardsId);
        //已经传承过的玩家卡牌 不能再次传承
        //20241010:V3.1.1:单张卡牌支持多次继承(by:王云飞）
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
        //V2.6版本新增，低品质卡为主，继承的材料球卡的品质高于主卡时，无法被继承（by:王云飞）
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

        $mainUpdate = $inheritUpdate = $inherAttrs = $inheritFurtherSave = array();
        $nowTime = tt_time();
        //log保存玩家继承信息
        $logSaveData = array(
            "player_id"        => $this->uid,
            "card_type"        => Constant_Param::COACH_CARD_TYPE,
            "main_cards_id"    => $mainCardsId,
            "inherit_cards_id" => $inheritCardsId,
            "create_time"      => $nowTime,
            "table"            => "player_cards_inherit_log",
        );
        foreach (array('star','level','level_exp', 'further_id') as $field){
            $mainCardInfo[$field] = $mainUpdate[$field] = $logSaveData[$field] = $inheritCardInfo[$field];
            $inheritCardInfo[$field] = $inheritUpdate[$field] = 0;
        }

        foreach (Constant_HashMap::$cardFightAttrs as $attr){
            $mainCardInfo[$attr] = $mainUpdate[$attr] = $inherAttrs[$attr] = $inheritCardInfo[$attr];
            $inheritCardInfo[$attr] = $inheritUpdate[$attr] = $inheritStaticCard[$attr];
        }
        $mainUpdate['inherit_id'] = $inheritCardsId;

        //教练卡牌荣誉继承
        M('User_Honor')->inherit($mainCardsId, $inheritCardsId, Constant_Param::COACH_CARD_TYPE);

        //教练卡赛季数据继承
        M('User_Season')->coachInherit($mainCardsId, $inheritCardsId);

        //更新
        $this->redis->setPlayerCardsInfo($mainCardsId, $mainUpdate, $this->playerExpireTime);
        $this->redis->setPlayerCardsInfo($inheritCardsId, $inheritUpdate, $this->playerExpireTime);

        if ($mainUpdate['level']) {
            $this->redis->addCardsLevelList($this->uid, $mainCardsId, $mainUpdate['level'], $this->playerExpireTime);
        }
        $this->redis->remCardsLevelList($this->uid, $inheritCardsId);

        //教练卡牌生涯继承
        $career = $this->redis->getCareer($inheritCardsId);
        if ($career) {
            $this->redis->setCareer($mainCardsId, $career, $this->playerExpireTime);
        }
        $this->redis->delCareer($inheritCardsId);

        //进修等级继承
        if ($mainUpdate['further_id']) {
            //教练进修继承信息
            $inheritFurtherSave = $this->coachFurtherInherit($mainCardsId, $inheritCardsId, $mainUpdate['further_id'], $inheritStaticCard['quality']);
        }

        //更新玩家教练卡牌战力
        $this->triggerUpPlayerCardAbility($this->uid, array($mainCardsId));
        $this->triggerUpPlayerCardAbility($this->uid, array($inheritCardsId));
        //日志库记录卡牌继承
        M('Common_Tracer')->trace(Model_Common_Tracer::COACH_CARD_SET_INHERIT, $this->uid, $mainCardsId, $inheritCardsId, array($mainStaticCard['card_member_id'], $mainStaticCard['quality'] , $inheritStaticCard['quality']));

        //保存玩家卡牌继承十维信息
        $logSaveData['inher_attrs'] = json_encode($inherAttrs);
        $logSaveData['inherit_further'] =  json_encode($inheritFurtherSave);
        Redis('Tracer')->addLog($logSaveData);

        $result = array(
            'exchange'=>$exchangeResult,
            'main_cards_id'=>$mainCardsId,
            'inherit_cards_id'=>$inheritCardsId,
        );
        return $result;
    }

    /**
     * 玩家教练球员列表
     * @return array
     * @throws Exception
     */
    public function getPlayerCoachCardMemberList() {
        $result = array();
        $cardMemberIdList = $this->redis->getCardMemberIdList($this->uid);
        if($cardMemberIdList) {
            $cardMembers = $this->redis->mGetCardMember($this->uid, $cardMemberIdList, 'inherit_id');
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
     * 教练卡牌加锁解锁
     * @param $cardsId
     * @param $lockOperation：1=加锁 0=解锁
     * @param int $isAll:是否对所有同名卡执行此操作
     * @return array
     * @throws Exception
     */
    public function coachCardLock($cardsId, $lockOperation, $isAll = 0) {
        $this->addLock();
        $playerCardInfo = $this->checkGetPlayerCard($cardsId);
        if($isAll) {
            $mainStaticCard = $this->getStaticCardInfo($playerCardInfo['card_id']);
            if(empty($mainStaticCard['card_member_id'])){
                E(Constant_Status::CARD_NOT_EXISTS);
            }
            $cardMemberId = $mainStaticCard['card_member_id'];
            $cardMember = Static_Data::getCardMemberInfo($cardMemberId);
            if(empty($cardMember) || $cardMember['type'] != Constant_Param::COACH_CARD_TYPE){
                E(Constant_Status::CARD_NOT_EXISTS);
            }
            //获取该球员锁定状态
            $playerMember = $this->redis->getPlayerCardMember($this->uid, $cardMemberId, array('is_lock'));
            $lockState = $lockOperation;//!empty($playerMember['is_lock']) ? 0 : 1;

            $memberCardList = Static_Data::getCoachCardByCardMemberId($cardMemberId);
            if(empty($memberCardList)){
                E(Constant_Status::CARD_NOT_EXISTS);
            }
            foreach($memberCardList as $cardId => $cardInfo) {
                $cardList = $this->redis->getPlayerCardIdList($this->uid, $cardId);
                foreach($cardList as $playerCardsId) {
                    //保存卡牌锁定状态
                    $this->redis->setPlayerCardsInfo($playerCardsId, array('is_lock' => $lockState), $this->playerExpireTime);
                }
            }
            //保存球员锁定状态
            $this->redis->setPlayerCardMember($this->uid, $cardMemberId, array('is_lock'=>$lockState), $this->playerExpireTime);
        } else {
            $lockState = $lockOperation;//$playerCardInfo['is_lock'] ? 0 : 1;
            //保存卡牌锁定状态
            $this->redis->setPlayerCardsInfo($cardsId, array('is_lock' => $lockState), $this->playerExpireTime);
        }
        $result = array(
            'lock_state'=>$lockState,
        );
        return $result;
    }

    /**
     * 通用展示卡牌信息
     * @param $cardsId
     * @return array
     */
    public function showCardsInfo($cardsId) {
        $result = Redis('CoachCards')->getPlayerCardsInfo($cardsId, $this->baseAttr);
        unset($result['player_id']);
        return $result;
    }

    /**
     * 教练生涯数据
     * @param $cardsId
     * @return array
     */
    public function careerData($cardsId) {
        $result = Redis('CoachCards')->getCareer($cardsId, ['best', 'champion', 'mid_champion', 'season',
            'playin', 'playoff', 'final', 'win', 'lose', 'win1', 'lose1', 'win2', 'lose2', 'win3', 'lose3', 'win4', 'lose4']);
        foreach ($result as &$value) {
            if (!$value) {
                $value = 0;
            }
        }
        return $result;
    }

    /**
     * 教练卡进修继承
     */
    public function coachFurtherInherit($mainCardsId, $inheritCardsId, $furtherId, $inheritCardQuality) {
        $nowTime = tt_time();
        $inheritCoachFurtherList = Static_Data::getCoachFurtherList($inheritCardQuality);
        $playerCurrentCoachFurtherInfo = Static_Data::getCoachFurtherInfo($furtherId);
        $playerFurtherStage = $playerCurrentCoachFurtherInfo['stage'] ?? 1;
        $inheritFurtherSave = array();
        foreach ($inheritCoachFurtherList as $coachFurtherId) {
            $staticCoachFurtherInfo = Static_Data::getCoachFurtherInfo($coachFurtherId);
            if($staticCoachFurtherInfo['stage'] > $playerFurtherStage) {
                break;
            }

            $inheritCardInfoFurther = $this->redis->getPlayerCoachFurtherInfo($this->uid, $inheritCardsId, $coachFurtherId);
            if(empty($inheritCardInfoFurther['create_time'])){
                continue;
            }
            $resetTimes = !empty($inheritCardInfoFurther['reset_times'])?$inheritCardInfoFurther['reset_times']:0;

            $mainCardInfoFurther = $inheritCardInfoFurther;
            unset($mainCardInfoFurther['id']);
            if(!empty($mainCardInfoFurther['player_coach_cards_id'])){
                $mainCardInfoFurther['player_coach_cards_id'] = $mainCardsId;
            }
            $mainCardInfoFurther['create_time'] = $nowTime;
            $this->redis->setPlayerCoachFurtherInfo($this->uid, $mainCardsId, $coachFurtherId, $mainCardInfoFurther, $this->playerExpireTime);
            $inheritFurtherSave[$coachFurtherId] = array(
                'level'=>!empty($inheritCardInfoFurther['level'])?$inheritCardInfoFurther['level']:0,
                'last_id'=>!empty($inheritCardInfoFurther['last_further_detail_id'])?$inheritCardInfoFurther['last_further_detail_id']:0,
                'r_times'=>!empty($inheritCardInfoFurther['reset_times'])?$inheritCardInfoFurther['reset_times']:0,
                'point'=>!empty($inheritCardInfoFurther['has_point'])?$inheritCardInfoFurther['has_point']:0,
                'r_time'=>!empty($inheritCardInfoFurther['reset_time'])?$inheritCardInfoFurther['reset_time']:0,
                'detail'=>array(),
            );
            //被继承卡牌进修数据清空
            $inheritCardInfoFurther['level'] = 0;
            $inheritCardInfoFurther['last_further_detail_id'] = 0;
            $inheritCardInfoFurther['reset_times'] = 0;
            $inheritCardInfoFurther['has_point'] = 0;
            $inheritCardInfoFurther['reset_time'] = 0;
            $this->redis->setPlayerCoachFurtherInfo($this->uid, $inheritCardsId, $coachFurtherId, $inheritCardInfoFurther, $this->playerExpireTime, 0);

            //进修详情
            $staticCoachFurtherDetailList = Static_Data::getCoachFurtherDetailList($coachFurtherId);
            foreach ($staticCoachFurtherDetailList as $staticCoachFurtherDetailId) {
                $inheritCardInfoFurtherDetail = $this->redis->getPlayerCoachFurtherDetailInfo($this->uid, $inheritCardsId, $staticCoachFurtherDetailId, $resetTimes);
                if(empty($inheritCardInfoFurtherDetail['create_time']) || empty($inheritCardInfoFurtherDetail['state'])){
                    continue;
                }
                $mainCardInfoFurtherDetail = $inheritCardInfoFurtherDetail;
                unset($mainCardInfoFurtherDetail['id']);
                if(!empty($mainCardInfoFurtherDetail['player_coach_cards_id'])){
                    $mainCardInfoFurtherDetail['player_coach_cards_id'] = $mainCardsId;
                }
                $mainCardInfoFurtherDetail['create_time'] = $nowTime;
                $mainCardInfoFurtherDetail['state'] = 1;

                $this->redis->setPlayerCoachFurtherDetailInfo($this->uid, $mainCardsId, $staticCoachFurtherDetailId, $resetTimes, $mainCardInfoFurtherDetail, $this->playerExpireTime);
                //进修明细
                $inheritFurtherSave[$coachFurtherId]['detail'][$staticCoachFurtherDetailId] = array(
                    'level'=>!empty($inheritCardInfoFurtherDetail['level_id'])?$inheritCardInfoFurtherDetail['level_id']:0,
                );
                //被继承卡牌进修状态改为无效（所有重置次数下的状态都改成无效）
                for ($checkResetTimes = 0; $checkResetTimes<= $resetTimes; $checkResetTimes++){
                    $this->redis->setPlayerCoachFurtherDetailInfo($this->uid, $inheritCardsId, $staticCoachFurtherDetailId, $checkResetTimes, array('level_id'=>0 , 'state'=>0), $this->playerExpireTime);
                }
            }
        }
        return $inheritFurtherSave;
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

        $cardsList = Redis('CoachCards')->getPlayerCardsList($this->uid);
        if($cardsList) {
            $playerCards = Redis('CoachCards')->getPlayerCardsInfos($cardsList, array('card_id', 'star'));
            foreach ($cardsList as $k => $playerCardsId) {
                if (empty($playerCards[$k])) {
                    continue;
                }

                $star = $playerCards[$k]['star'];
                $cardId = $playerCards[$k]['card_id'];

                $staticCardInfo = Static_Data::getCoachCardInfo($cardId);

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
     * 重置全部进修
     * @param $playerCardsId
     * @return array
     * @throws Exception
     */
    public function resetCoachAllFurther($playerCardsId) {
        $this->addLock();
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_COACH_FURTHER_RESET, true);
        if(empty($config['cost_type']) || !isset($config['cost_num']) || empty($config['return_exp_item']) || empty($config['return_rate'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        $playerCardInfo = $this->checkGetPlayerCard($playerCardsId);
        $playerCardLevel = $playerCardInfo['level'];
        $playerCardLevelExp = $playerCardInfo['level_exp'];
        $mainStaticCard = $this->getStaticCardInfo($playerCardInfo['card_id']);
        if(empty($mainStaticCard['quality'])){
            E(Constant_Status::PLAYER_CARD_NOT_EXISTS);
        }
        $staticStarDetail = Static_Data::getCoachCardStarInfo($mainStaticCard['quality'], $playerCardInfo['star']);
        $starMaxLevel = $staticStarDetail['max_level'];

        $furtherList = Static_Data::getCoachFurtherList($mainStaticCard['quality']);
        if(empty($furtherList)){
            E(Constant_Status::PARAM_ERROR);
        }
        //扣钱
        $returnCardNum = 0;
        $returnList = array();
        $exchange = array();
        foreach ($furtherList as $furtherId) {
            $furtherInfo = Static_Data::getCoachFurtherInfo($furtherId);
            $playerCoachFurtherInfo = $this->redis->getPlayerCoachFurtherInfo($this->uid, $playerCardsId, $furtherId);
            if(!empty($playerCoachFurtherInfo['has_point'])){
                $playerMaxLevel = $playerCoachFurtherInfo['has_point'];
            }else{
                $playerMaxLevel = !empty($playerCoachFurtherInfo['level'])?$playerCoachFurtherInfo['level']:0;
            }

            for ($returnLevel = 1; $returnLevel<= $playerMaxLevel; $returnLevel ++){
                $coachFurtherCostInfo = Static_Data::getCoachFurtherCostInfo($furtherId, $returnLevel);
                if(empty($coachFurtherCostInfo)){
                    continue;
                }
                foreach ($coachFurtherCostInfo['costs'] as $costInfo){
                    //返还资源
                    $costStr = tt_create_rkey(array($costInfo[0], $costInfo[1]));
                    if(!isset($returnList[$costStr])){
                        $returnList[$costStr] = 0;
                    }
                    $returnList[$costStr] += $costInfo[2];
                }
                //返还卡牌
                $returnCardNum += $coachFurtherCostInfo['cost_card'];
            }

            //重置次数
            $resetTimes = !empty($playerCoachFurtherInfo['reset_times'])?$playerCoachFurtherInfo['reset_times']:0;
            $updateLevel = array(
                'level'=>0,
                'reset_times'=>0,
                'has_point'=>0,
                'reset_time'=>0,
                'create_time'=>0,
                'last_further_detail_id'=>0,
            );
            //等级清空
            $this->redis->setPlayerCoachFurtherInfo($this->uid, $playerCardsId, $furtherId, $updateLevel, $this->playerExpireTime, 0);

            //清除等级明细数据
            $coachFurtherDetailList = Static_Data::getCoachFurtherDetailList($furtherId);
            if(!empty($coachFurtherDetailList)) {
                foreach ($coachFurtherDetailList as $furtherDetailId) {
                    //所有重置次数下的状态都改成无效
                    for ($checkResetTimes = 0; $checkResetTimes<= $resetTimes; $checkResetTimes++){
                        $this->redis->setPlayerCoachFurtherDetailInfo($this->uid, $playerCardsId, $furtherDetailId, $checkResetTimes, array('state'=>0, 'level_id'=>0), $this->playerExpireTime);
                        $this->redis->delPlayerCoachFurtherDetailInfo($this->uid, $playerCardsId, $furtherDetailId, $checkResetTimes);
                    }
                }
            }
        }

        $updateCard = array(
            'further_id'=>0,
        );
        $returnLevelExp = $realReturnLevelExp = 0;
        //超过五星等级上限,等级退回，返还经验道具
        if($playerCardLevel > $starMaxLevel){
            $updateCard['level'] = $starMaxLevel;
            $updateCard['level_exp'] = 0;

            $returnLevelExp = $this->getResetCoachCardLevelCost($mainStaticCard['quality'], $starMaxLevel, $playerCardLevel, $returnList);
            //升级卡牌消耗经验
            if(!empty($returnLevelExp)) {
                $staticTeamInfo = Static_Data::getItemInfo($config['return_exp_item']);
                if(empty($staticTeamInfo['args'])) {
                    E(Constant_Status::CONFIG_ERROR);
                }

                //额外的经验
                if(!empty($playerCardLevelExp)) {
                    $returnLevelExp += $playerCardLevelExp;
                }
                //返还80%的升级经验值
                $realReturnLevelExp = (int)($returnLevelExp * $config['return_rate']);
                if($realReturnLevelExp > 0 ){
                    $allReturnItemNum = ceil(bcdiv($realReturnLevelExp, $staticTeamInfo['args']));
                    if($allReturnItemNum > 0){
                        //返回玩家经验道具
                        tt_reward_to_exchange(array(array(Constant_Param::AWARD_TYPE_ITEM , $config['return_exp_item'], $allReturnItemNum)), $exchange);
                    }
                }
            }
            //日志库记录卡牌升级
            M('Common_Tracer')->trace(Model_Common_Tracer::COACH_CARD_ADD_UPGRADE, $this->uid, $starMaxLevel, $playerCardsId, array($playerCardLevel, $playerCardInfo['level_exp'], $updateCard['level_exp'], $updateCard['level_exp']));
        }

        if($returnList){
            foreach ($returnList as $returnStr => $returnNum){
                list($rewardType, $rewardItemId) = explode(":", $returnStr);
                //80%
                $rewardNum = (int)($returnNum * $config['return_rate']);
                //返还玩家资源
                tt_reward_to_exchange(array(array($rewardType , $rewardItemId , $rewardNum)), $exchange);
            }
        }

        //扣钱
        if(!empty($config['cost_num'])){
            tt_cost_to_exchange(array(array($config['cost_type'] , 0 , $config['cost_num'])), $exchange);
        }
        //退资源
        $exchangeResult = M('User_Player')->exchange($exchange);

        //退卡
        $returnCardList = $returnPieceList = array();
        if(!empty($returnCardNum)) {
            $returnCardInfo = $this->addPlayerCardsOrPiece($playerCardInfo['card_id'], $returnCardNum);
            if(!empty($returnCardInfo['player_cards_id']) && !empty($returnCardInfo['card_num']))    {
                $returnCardList[$returnCardInfo['player_cards_id']] = $playerCardInfo['card_id'];
            }

            if(!empty($returnCardInfo['piece_num'])){
                if(!isset($returnPieceList[$mainStaticCard['card_member_id']])){
                    $returnPieceList[$mainStaticCard['card_member_id']] = array(
                        'card_id' => $playerCardInfo['card_id'],
                        'num' => 0,
                    );
                }
                $returnPieceList[$mainStaticCard['card_member_id']]['num'] += $returnCardInfo['piece_num'];
            }
        }
        //更新卡牌数据
        $this->redis->setPlayerCardsInfo($playerCardsId, $updateCard, $this->playerExpireTime);
        //更新玩家卡牌战力
        $this->triggerUpPlayerCardAbility($this->uid, array($playerCardsId));
        //日志库记录卡牌重置进修
        M('Common_Tracer')->trace(Model_Common_Tracer::COACH_CARD_RESET_ALL_FURTHER , $this->uid, $returnCardNum, $playerCardsId, array($playerCardLevel, $returnLevelExp, $realReturnLevelExp));
        $result = array(
            'exchange'          => $exchangeResult,
            'return_card_list'  => $returnCardList,
            'return_piece_list' => $returnPieceList,
            'return_exp'        => $returnLevelExp,
            'real_return_exp'   => $realReturnLevelExp,
        );
        return $result;
    }

    /**
     * 等级回退资源和经验返还
     * @param $quality
     * @param $starMaxLevel
     * @param $playerCardLevel
     * @param $exchange
     * @return int
     * @throws Exception
     */
    private function getResetCoachCardLevelCost($quality, $starMaxLevel, $playerCardLevel, &$returnList) {
        $returnLevelExp = 0;
        for ($resetLevel = $starMaxLevel + 1; $resetLevel <= $playerCardLevel; $resetLevel ++) {
            $checkLevelDetail = Static_Data::getCoachCardQualityLevel($quality, $resetLevel);
            if(empty($checkLevelDetail)){
                continue;
            }
            $returnLevelExp += $checkLevelDetail['need_exp'];

            //返还资源80%
            if (!empty($checkLevelDetail['cost'])){
                foreach ($checkLevelDetail['cost'] as $costInfo){
                    $costStr = tt_create_rkey(array($costInfo[0], $costInfo[1]));
                    if(!isset($returnList[$costStr])){
                        $returnList[$costStr] = 0;
                    }
                    $returnList[$costStr] += $costInfo[2];
                }
            }
        }
        return $returnLevelExp;
    }

    /**
     * @desc 名人堂回收
     * @param array     $cardIds
     * @return array|int
     * @throws Exception
     */
    public function famousCard(Array $cardIds) {
        //加锁
        $this->addLock();

        //是否可以出售
        $this->checkSellCoachCard($cardIds);

        //卡牌转化详情预览
        $tradeInfo = $this->tradeCardPreview($cardIds, false);

        $nowTime = tt_time();

        //修改状态
        foreach ($cardIds as $playerCardsId) {
            //更新卡牌状态回收时间
            $updatePlayerCardsData = array(
                'state'        => 0,
                'sell_time'    => $nowTime,
                'swallow_type' => Model_User_Cards::SWALLOW_TYPE_FAMOUS,
            );
            //卡牌失效
            $this->deletePlayerCardsInfo($playerCardsId, $updatePlayerCardsData);
        }

        $exchange = array();
        if (!empty($tradeInfo['famous_resource_arr'])){
            foreach ($tradeInfo['famous_resource_arr'] as $resourceType => $resourceNum){
                tt_reward_to_exchange(array(array($resourceType , 0 , $resourceNum)), $exchange);
            }
        }

        $exchangeResult = M('User_Player')->exchange($exchange);

        foreach ($tradeInfo['trade_card_list'] as $tradeCard) {
            M('Common_Tracer')->activity([
                Constant_Param::ACTIVITY_COACH_CARD_TRADE => $tradeCard['trade_num'],
            ], $this->uid, $nowTime, [
                Constant_Param::ACTIVITY_COACH_CARD_TRADE => $tradeCard['quality'],
            ]);
        }

        return ['exchange' => $exchangeResult];
    }

    /**
     * @desc 获取卡牌品质对应的名人堂回收配置列表
     * @param $quality
     * @return array
     */
    public function getFamousRecycleListByQuality($quality, $recycleType = 1) {
        if (empty($this->tmpCardFamousRecycleQualityList[$quality][$recycleType])) {
            $this->tmpCardFamousRecycleQualityList[$quality][$recycleType] = Static_Data::getCoachFamousRecycleListByQuality($quality, $recycleType);
        }
        return $this->tmpCardFamousRecycleQualityList[$quality][$recycleType];
    }

    /**
     * @desc 教练名人堂碎片回收
     * @param $staticCards
     * @return array
     * @throws Exception
     */
    public function famousPiece($staticCardMembers) {
        $this->addLock();
        $staticCardMemberIds = array_keys($staticCardMembers);
        $pieceNums = Redis('CoachCards')->mGetCardPiece($this->uid, $staticCardMemberIds, 'num');
        $tradePieceQualities = [];
        //名人堂回收资源
        $famousResourceArr = [];

        foreach ($staticCardMemberIds as $k => $staticCardMemberId) {
            $staticCardMember = Static_Data::getCardMemberInfo($staticCardMemberId);
            if(empty($staticCardMember)){
                E(Constant_Status::PARAM_ERROR);
            }
            $pieceCardId = Static_Data::getCoachMemberPieceCardId($staticCardMemberId);
            if(empty($pieceCardId)){
                E(Constant_Status::CONFIG_ERROR);
            }
            $costNum = $staticCardMembers[$staticCardMemberId];
            $hasNum = (int)$pieceNums[$k];
            if($costNum > $hasNum) {
                E(Constant_Status::PLAYER_CARD_PIECE_SHORT);
            }
            Redis('CoachCards')->addCardPiece($this->uid, $staticCardMemberId, -$costNum, $this->playerExpireTime);
            //吃碎片log++
            M('Common_Tracer')->trace(Model_Common_Tracer::PLAYER_COACH_CARDS_PIECE_CONSUME , $this->uid , abs($costNum) , $staticCardMemberId, array(0) );

            if($hasNum <= $costNum) {
                Redis('CoachCards')->remCardPieceList($this->uid, $staticCardMemberId);
            }
            $staticCard = $this->getStaticCardInfo($pieceCardId);

            //获取名人堂回收配置
            $famousRecycleList = $this->getFamousRecycleListByQuality($staticCard['quality']);
            if (!empty($famousRecycleList)){
                $ability = $staticCard['ability'];
                foreach ($famousRecycleList as $v){
                    if ($ability >= $v['ability_min'] && $ability <= $v['ability_max']){
                        //名人堂回收资源
                        if (!empty($v['famous_type']) && !empty($v['famous'])){
                            if (empty($famousResourceArr[$v['famous_type']])){
                                $famousResourceArr[$v['famous_type']] = intval($v['famous']*$costNum/100);
                            }else{
                                $famousResourceArr[$v['famous_type']] += intval($v['famous']*$costNum/100);
                            }
                        }
                        break;
                    }
                }
            }

            if (!isset($tradePieceQualities[$staticCard['quality']])) {
                $tradePieceQualities[$staticCard['quality']] = 0;
            }
            $tradePieceQualities[$staticCard['quality']] += $costNum;
        }

        $exchange = array();
        if (!empty($famousResourceArr)){
            foreach ($famousResourceArr as $resourceType => $resourceNum){
                tt_reward_to_exchange(array(array($resourceType , 0 , $resourceNum)), $exchange);
            }
        }
        $exchangeResult = M('User_Player')->exchange($exchange);

        $nowTime = tt_time();
        foreach ($tradePieceQualities as $quality => $tradePieceNum) {
            M('Common_Tracer')->activity([
                Constant_Param::ACTIVITY_COACH_CARD_PIECE_TRADE => $tradePieceNum,
            ], $this->uid, $nowTime, [
                Constant_Param::ACTIVITY_COACH_CARD_PIECE_TRADE => $quality,
            ]);
        }

        $result = array(
            'exchange' => $exchangeResult,
        );
        return $result;
    }
}
