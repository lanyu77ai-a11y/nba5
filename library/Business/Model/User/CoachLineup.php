<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:CoachLineup.php
 * 摘    要: 教练布阵逻辑层
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2024/07/03
 */

class Model_User_CoachLineup extends Model_User_Base{
    /**
     * 主教练
     */
    const COACH_TYPE_HEAD = 1;

    /**
     * 进攻教练
     */
    const COACH_TYPE_ATTACK = 2;

    /**
     * 防守教练
     */
    const COACH_TYPE_DEFENSE = 3;

    /**
     * 体能教练
     */
    const COACH_TYPE_FITNESS = 4;

    /**
     * 心理教练
     */
    const COACH_TYPE_MENTAL = 5;

    //攻克均 均克团 团克防 防克攻
    const ATTACK_TYPE_ATTACK = 1;
    const ATTACK_TYPE_AVG = 2;
    const ATTACK_TYPE_MENTAL = 3;
    const ATTACK_TYPE_DEFENSE = 4;

    //克制加成buff_id
    const RESTRAINT_BUFF_ID = 1000;

    /**
     * 教练各位置对应的进攻属性和防守属性占比
     */
    const POS2ATTRS = [
        //进攻属性100% + 防守属性100%
        self::COACH_TYPE_HEAD => [1, 1],
        //进攻属性100% + 防守属性0%
        self::COACH_TYPE_ATTACK => [1, 0],
        //进攻属性0% + 防守属性100%
        self::COACH_TYPE_DEFENSE => [0, 1],
        //进攻属性50% + 防守属性50%
        self::COACH_TYPE_FITNESS => [0.5, 0.5],
        //进攻属性50% + 防守属性50%
        self::COACH_TYPE_MENTAL => [0.5, 0.5],
    ];

    /**
     * 对应位置教练战力达标则增加额外属性
     */
    const ABILITY_EXTRA_ATTRS = [
        self::COACH_TYPE_FITNESS => [
            'type' => 1,
            'attr' => 'add_power',
        ],
        self::COACH_TYPE_MENTAL => [
            'type' => 2,
            'attr' => 'add_free_throw_accuracy',
        ],
    ];

    /**
     * 阵容最大槽位
     */
    const MAX_POS = 5;

    /** @var Model_Redis_CoachLineup $redis */
    private $redis;

    public function __construct()
    {
        parent::__construct();
        $this->redis = Redis('CoachLineup');
    }

    /**
     * @desc 多位置布阵
     * @param int $lineupId 玩家阵容id
     * @param array $playerCardsIdList 玩家卡牌ids
     * @return array
     * @throws Exception
     */
    public function lineupMore($lineupId, $playerCardsIdList, $deadlineCoachConditions = array()){
        if (!$playerCardsIdList) {
            return [];
        }

        $maxPos = $this->getMaxPos($this->uid);
        if (!$maxPos) {
            return [];
        }

        //主教练不能为空
        if (empty($playerCardsIdList[self::COACH_TYPE_HEAD])) {
            E(Constant_Status::COACH_HEAD_COACH_NOT_EXIST);
        }

        //获取所有卡牌id数组
        $playerCardsIdValueArr = array_values($playerCardsIdList);
        $cardMemberIdArr = $templateMemberIdArr = $updateLineupCardsData = array();

        $poss = [];
        for ($_pos = 1; $_pos <= $maxPos; $_pos++) {
            $poss[] = $_pos;
        }
        $lineupCardsInfos = $this->redis->getLineupCardsInfos($lineupId, $poss, ['cards_id']);

        $cardsFields = array_merge(['card_id', 'star', 'ability', 'player_id', 'state'], Constant_HashMap::$cardFightAttrs);

        //同样的球员不能出现在一套阵容中
        $lineupCardsPosList = [];
        foreach ($lineupCardsInfos as $k => $lineupCardsInfo) {
            $_pos = $poss[$k];
            $updateLineupCardsData[$_pos] = array(
                'cards_id' => 0,
                'player_id' => $this->uid,
                'offense_addition' => 0,
                'defense_addition' => 0,
            );
            //本次布阵有位置
            if (!empty($playerCardsIdList[$_pos])){
                $cardsId = $playerCardsIdList[$_pos];
                ///获取玩家卡牌信息
                $playerCardsInfoOther = Redis('CoachCards')->getPlayerCardsInfo($cardsId, $cardsFields);

                if(empty($playerCardsInfoOther['state']) || empty($playerCardsInfoOther['player_id']) || ($playerCardsInfoOther['player_id'] != $this->uid) || empty($playerCardsInfoOther['card_id'])){
                    E(Constant_Status::PLAYER_CARD_NOT_EXISTS);
                }

                //获取静态卡牌信息
                $otherStaticCardInfo = Static_Data::getCoachCardInfo($playerCardsInfoOther['card_id']);
                if (empty($otherStaticCardInfo)){
                    E(Constant_Status::CARD_NOT_EXISTS);
                }

                //同样的球员不能出现在一套阵容中
                if (!empty($cardMemberIdArr) && in_array($otherStaticCardInfo['card_member_id'], $cardMemberIdArr)){
                    E(Constant_Status::LINEUP_CARD_SAME_TEMPLATE_MEMBER_ID);
                }

                //限时联赛上阵教练卡牌验证
                if(!empty($deadlineCoachConditions)){
                    foreach ($deadlineCoachConditions as $typeField => $condList){
                        if(empty($otherStaticCardInfo[$typeField]) || !in_array($otherStaticCardInfo[$typeField], $condList)){
                            E(Constant_Status::DEADLINE_LINEUP_CARDS_ERROR);
                        }
                    }
                }

                $cardMemberIdArr[] = $otherStaticCardInfo['card_member_id'];

                //获取球员模版id
                $otherStaticCardMemberInfo = Static_Data::getCardMemberInfo($otherStaticCardInfo['card_member_id']);
                if (!empty($templateMemberIdArr) && in_array($otherStaticCardMemberInfo['template_member_id'], $templateMemberIdArr)){
                    E(Constant_Status::LINEUP_CARD_SAME_TEMPLATE_MEMBER_ID);
                }
                $templateMemberIdArr[] = $otherStaticCardMemberInfo['template_member_id'];

                //更新布阵卡牌数据
                $updateLineupCardsData[$_pos]['cards_id'] = $cardsId;

                //保存新卡牌所在阵容列表
                $newLineupIds = $this->redis->getPlayerCardsLineupList($this->uid, $cardsId);
                if(!isset($newLineupIds[$lineupId])){
                    $newLineupIds[$lineupId] = intval($lineupId);
                    $this->redis->setPlayerCardsLineupList($this->uid, $cardsId, $newLineupIds, $this->playerExpireTime);
                }

                $playerCardsInfoOther['id'] = $cardsId;
                $playerCardsInfoOther['quality'] = $otherStaticCardInfo['quality'];
                $playerCardsInfoOther['attack_type'] = $otherStaticCardInfo['attack_type'];
                $playerCardsInfoOther['static_card_info'] = $otherStaticCardInfo;

                $lineupCardsPosList[$_pos] = $playerCardsInfoOther;
            }

            //删除旧卡牌所在阵容列表
            if (!empty($lineupCardsInfo['cards_id']) && !in_array($lineupCardsInfo['cards_id'], $playerCardsIdValueArr)){
                $oldPlayerCardsId = $lineupCardsInfo['cards_id'];
                $oldLineupIds = $this->redis->getPlayerCardsLineupList($this->uid, $oldPlayerCardsId);
                if(isset($oldLineupIds[$lineupId])){
                    unset($oldLineupIds[$lineupId]);
                    $this->redis->setPlayerCardsLineupList($this->uid, $oldPlayerCardsId, $oldLineupIds, $this->playerExpireTime);
                }
            }
        }

        //获取教练战术加成
        $tacticAdditionArr = $this->getTacticAdditionArr($this->uid, $lineupId, $lineupCardsPosList);

        //更新阵容位置卡牌
        foreach ($updateLineupCardsData as $_pos => $updateLineupCardsRow){
            //教练战术加成
            if (isset($tacticAdditionArr['lineup_cards_tactic_arr'][$_pos])){
                $updateLineupCardsRow = array_merge($updateLineupCardsRow, $tacticAdditionArr['lineup_cards_tactic_arr'][$_pos]);
            }
            //保存新的卡牌阵容
            $this->redis->setLineupCardsInfo($lineupId, $_pos, $updateLineupCardsRow, $this->playerExpireTime);
        }

        $playerLineupInfo = $this->resetLineupInfo($lineupCardsPosList, $maxPos);
        //总战术加成
        $playerLineupInfo = array_merge($playerLineupInfo, $tacticAdditionArr['lineup_tactic_addition_arr']);

        $this->redis->setLineupInfo($lineupId, $playerLineupInfo, $this->playerExpireTime);
        $this->triggerUpPlayerLineupAbility($this->uid, $lineupId);
        return $playerLineupInfo;
    }

    /**
     * 重置教练组阵容属性(不包含战术加成)
     * @param $lineupCardsPosList
     * @param $maxPos
     * @return array
     */
    public function resetLineupInfo($lineupCardsPosList, $maxPos) {
        $playerLineupInfo = [
            'update_time' => tt_time(),
            'player_id' => $this->uid,
            'pos' => $maxPos,
            'add_free_throw_accuracy' => 0,
            'add_power' => 0,
            'attack_type' => $lineupCardsPosList[self::COACH_TYPE_HEAD]['attack_type'],
            'restraint' => 0,
        ];
        //总计10维属性
        foreach (Constant_HashMap::$cardFightAttrs as $attr) {
            $playerLineupInfo[$attr] = 0;
        }

        foreach ($lineupCardsPosList as $pos => $playerCardsInfo) {
            foreach (self::POS2ATTRS[$pos] as $isDefense => $ratio) {
                if (!$ratio) {
                    continue;
                }
                if (!$isDefense) {
                    $fields = Constant_HashMap::$cardFightAttackAttrs;
                } else {
                    $fields = Constant_HashMap::$cardFightDefenseAttrs;
                }
                foreach ($fields as $field) {
                    $playerLineupInfo[$field] += (int)$playerCardsInfo[$field] * $ratio;
                }
            }
            //对应位置教练战力达标则增加额外属性
            if (!empty($playerCardsInfo['ability']) && isset(self::ABILITY_EXTRA_ATTRS[$pos])) {
                $staticCoachAbilityAttrList = Static_Data::getCoachAbilityAttrList(self::ABILITY_EXTRA_ATTRS[$pos]['type']);
                foreach ($staticCoachAbilityAttrList as $staticCoachAbilityAttr) {
                    if ($playerCardsInfo['ability'] < $staticCoachAbilityAttr['ability']) {
                        break;
                    }
                    $playerLineupInfo[self::ABILITY_EXTRA_ATTRS[$pos]['attr']] = $staticCoachAbilityAttr['attr'];
                }
            }

            //进攻类型和主教练一致则计算克制加成
            if ($playerCardsInfo['attack_type'] == $playerLineupInfo['attack_type']) {
                $staticCoachRestraintInfo = Static_Data::getCoachRestraintInfo($playerCardsInfo['quality'], $playerCardsInfo['star']);
                $playerLineupInfo['restraint'] = bcadd($playerLineupInfo['restraint'], $staticCoachRestraintInfo['ratio_'.$pos], 4);
            }
        }

        $ability = tt_coach_card_ability($playerLineupInfo);
        $playerLineupInfo['ability'] = $ability;

        //先算战力,最后再取整
        foreach (Constant_HashMap::$cardFightAttrs as $attr) {
            $playerLineupInfo[$attr] = (int)$playerLineupInfo[$attr];
        }
        return $playerLineupInfo;
    }

    /**
     * 更新玩家阵容战力
     * @param int $lineupId
     * @return bool
     * @throws Exception
     */
    public function queueUpPlayerLineupAbility($lineupId = 0){
        if(empty($lineupId)){
            $lineupList = M('User_Lineup')->getLineupList();
        }else{
            $lineupList = array($lineupId);
        }

        if (!empty($lineupList)){
            foreach ($lineupList as $lineupId) {
                Redis()->clear();
                try{
                    $this->updatePlayerLineupAbility($lineupId);
                    Redis()->commitMulti();
                } catch (Exception $e) {
                }
            }
        }

        return true;
    }

    /**
     * 更新教练组战力
     * @param $lineupId
     * @throws Exception
     */
    private function updatePlayerLineupAbility($lineupId) {
        $maxPos = $this->getMaxPos($this->uid);
        $poss = [];
        for($pos = 1; $pos <= $maxPos; $pos++) {
            $poss[] = $pos;
        }

        $lineupCardsInfos = $this->redis->getLineupCardsInfos($lineupId, $poss, ['cards_id']);
        $lineupCardsIds = [];
        foreach ($lineupCardsInfos as $k => $lineupCardsInfo) {
            if (!empty($lineupCardsInfo['cards_id'])) {
                $lineupCardsIds[$poss[$k]] = $lineupCardsInfo['cards_id'];
            }
        }

        $cardsFields = array_merge(['card_id', 'star', 'ability', 'player_id', 'state'], Constant_HashMap::$cardFightAttrs);
        $lineupCardsPosList = [];
        $poss = array_keys($lineupCardsIds);
        $cardsIds = array_values($lineupCardsIds);
        $playerCardsInfos = Redis('CoachCards')->getPlayerCardsInfos($cardsIds, $cardsFields);
        foreach ($playerCardsInfos as $k => $playerCardsInfo) {
            $staticCoachCardInfo = Static_Data::getCoachCardInfo($playerCardsInfo['card_id']);
            $playerCardsInfo['id'] = $cardsIds[$k];
            $playerCardsInfo['quality'] = $staticCoachCardInfo['quality'];
            $playerCardsInfo['attack_type'] = $staticCoachCardInfo['attack_type'];
            
            $lineupCardsPosList[$poss[$k]] = $playerCardsInfo;
        }
        //教练阵容非空
        if(!empty($lineupCardsPosList)){
            $playerLineupInfo = $this->resetLineupInfo($lineupCardsPosList, $maxPos);
            $this->redis->setLineupInfo($lineupId, $playerLineupInfo, $this->playerExpireTime);

            //记录成就点数(教练组战力)
            M('User_Achievement')->triggerAddAchievement($this->uid, Model_User_Achievement::SUBTYPE_COACH_ABILITY, 0, 0, array('num' => $playerLineupInfo['ability']));

            //更新完教练战力再更新阵容战力
            M('User_Lineup')->triggerUpPlayerLineupAbility($this->uid, $lineupId);
        }

    }

    /**
     * @desc 获取阵容最大槽位数
     * @param $playerId
     * @return int
     */
    public function getMaxPos($playerId) {
        $pos = 0;
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_COACH)) {
            return $pos;
        }

        $switchCondition = $this->getSwitchCondition($playerId);
        $list = Static_Data::getCoachPositionList();
        foreach ($list as $item) {
            if ($switchCondition['level'] < $item['level']) {
                break;
            }

            //是否解锁
            if (!empty($item['cost_num'])){
                //已解锁的教练位置
                $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('coach_pos_unlock'));
                $playerExtra['coach_pos_unlock'] = !empty($playerExtra['coach_pos_unlock']) ? json_decode($playerExtra['coach_pos_unlock'], true) : [];
                if (!in_array($item['id'], $playerExtra['coach_pos_unlock'])){
                    break;
                }
            }

            $pos = $item['id'];
        }

        return $pos;
    }

    /**
     * 获取开关所需条件
     * @param $playerId
     * @return array
     */
    public function getSwitchCondition($playerId) {
        $playerInfo = Redis('Player')->getPlayerById($playerId, ['level']);
        if(empty($playerInfo['level'])){
            $playerInfo['level'] = 1;
        }
        return ['level' => $playerInfo['level']];
    }

    /**
     * 更新玩家阵容战力
     * @param int $playerId
     */
    public function triggerUpPlayerLineupAbility($playerId, $lineupId = 0){
        $controller = Yaf_Dispatcher::getInstance()->getRequest()->getControllerName();
        $action = Yaf_Dispatcher::getInstance()->getRequest()->getActionName();
        $data = array(
            'player_id'  => $playerId,
            'lineup_id'  => $lineupId,
            'controller' => $controller,
            'action'     => $action,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'upPlayerCoachLineupAbility', $data);
    }

    /**
     * @desc 获取教练战术加成
     * @param $playerId
     * @param $lineupId
     * @param $lineupCardsArr
     * @param $lineupInfo
     * @return array
     * @throws Exception
     */
    public function getTacticAdditionArr($playerId, $lineupId, $lineupCardsArr=array(), $lineupInfo= array()){

        $lineupCardsTacticArr = array();

        //阵容教练卡牌信息
        if (empty($lineupCardsArr)){
            $maxPos = $this->getMaxPos($playerId);
            if (!empty($maxPos)) {
                for ($_pos = 1; $_pos <= $maxPos; $_pos++) {
                    $lineupCardsInfo = $this->redis->getLineupCardsInfo($lineupId, $_pos, ['cards_id']);
                    if (empty($lineupCardsInfo['cards_id'])){
                        continue;
                    }

                    ///获取玩家卡牌信息
                    $playerCardsInfoOther = Redis('CoachCards')->getPlayerCardsInfo($lineupCardsInfo['cards_id']);

                    if(empty($playerCardsInfoOther['state']) || empty($playerCardsInfoOther['player_id']) || ($playerCardsInfoOther['player_id'] != $playerId) || empty($playerCardsInfoOther['card_id'])){
                        continue;
                    }

                    //获取静态教练卡牌信息
                    $staticCoachCardInfo = Static_Data::getCoachCardInfo($playerCardsInfoOther['card_id']);
                    if (empty($staticCoachCardInfo)){
                        continue;
                    }
                    $lineupCardsInfo['static_card_info'] = $staticCoachCardInfo;

                    $lineupCardsArr[$_pos] = $lineupCardsInfo;
                }
            }
        }

        //卡牌阵容
        if (empty($lineupInfo)){
            $lineupInfo = Redis('Lineup')->getLineupInfo($lineupId, array('offense_tactic', 'defense_tactic'));
        }

        //教练进攻战术加成、教练防守战术加成
        $lineupTacticAdditionArr = array('offense_addition' => 0, 'defense_addition' => 0);

        //同样的球员不能出现在一套阵容中
        foreach ($lineupCardsArr as $_pos => $lineupCardsInfo) {
            if (empty($lineupCardsInfo['static_card_info'])){
                continue;
            }

            $staticCoachCardInfo = $lineupCardsInfo['static_card_info'];

            foreach (array('offense', 'defense') as $tacticsIndex => $tacticsType){
                if (!empty($staticCoachCardInfo[$tacticsType.'_tactics_ids'])){
                    $tacticsIds = json_decode($staticCoachCardInfo[$tacticsType.'_tactics_ids'], true);
                    if (!empty($tacticsIds[$lineupInfo[$tacticsType.'_tactic']])){
                        if (!empty(self::POS2ATTRS[$_pos][$tacticsIndex])){
                            //教练阵容卡牌战术加成
                            $lineupCardsTacticArr[$_pos][$tacticsType.'_addition'] = bcmul($tacticsIds[$lineupInfo[$tacticsType.'_tactic']], self::POS2ATTRS[$_pos][$tacticsIndex] , 4);
                            //总战术加成
                            $lineupTacticAdditionArr[$tacticsType.'_addition'] = bcadd($lineupTacticAdditionArr[$tacticsType.'_addition'], $lineupCardsTacticArr[$_pos][$tacticsType.'_addition'], 4);
                        }
                    }
                }
            }
        }

        return array('lineup_tactic_addition_arr' => $lineupTacticAdditionArr, 'lineup_cards_tactic_arr' => $lineupCardsTacticArr);
    }

    /**
     * @desc 获取教练战术倍数
     * @param $playerId
     * @param $lineupId
     * @return int[]
     * @throws Exception
     */
    public function getTacticMultiple($playerId, $lineupId){
        $res = array('offense_tactic' => 1, 'defense_tactic' => 1);
        if (empty($playerId) || empty($lineupId)) {
            return $res;
        }

        $lineupInfo = Redis('CoachLineup')->getLineupInfo($lineupId, array('offense_addition', 'defense_addition'));

        foreach (array('offense', 'defense') as $tacticsType){
            if (!empty($lineupInfo[$tacticsType.'_addition'])){
                $res[$tacticsType.'_tactic'] = bcadd($res[$tacticsType.'_tactic'], $lineupInfo[$tacticsType.'_addition'] , 4);
            }
        }

        return $res;
    }

    /**
     * 战时教练组双方克制关系
     * 攻克均 均克团 团克防 防克攻
     * @param $hostLineupId
     * @param $guestLineupId
     * @return array
     */
    public function getFightCoachRestraint($fightLineupIds) {
        $isRestraint = false;
        $isHostRestraint = false;
        $restraint = 0;

        $lineupInfos = array();
        foreach ($fightLineupIds as $index =>$indexRow){
            $isNpc = $indexRow[0];
            $lineupId = $indexRow[1];
            if(!$lineupId){
                continue;
            }
            if(!$isNpc){
                $lineupInfos[$index] = $this->redis->getLineupInfo($lineupId, ['attack_type', 'restraint']);
            }else {
                $cNpcCoachDetailList = Static_Data::getNpcCoachDetailList($lineupId);
                if(empty($cNpcCoachDetailList)){
                    continue;
                }
                $lineupInfos[$index] = M("User_CoachLineup")->resetLineupInfo($cNpcCoachDetailList, count($cNpcCoachDetailList));
            }
        }

        if (!empty($lineupInfos[0]) && !empty($lineupInfos[1])) {
            //双方都有教练阵容
            if ($lineupInfos[0]['attack_type'] && $lineupInfos[1]['attack_type'] && $lineupInfos[0]['attack_type'] != $lineupInfos[1]['attack_type']) {
                $hostType = $lineupInfos[0]['attack_type'];
                $guestType = $lineupInfos[1]['attack_type'];

                foreach ([[$hostType, $guestType], [$guestType, $hostType]] as $types) {
                    if (($types[0] == self::ATTACK_TYPE_ATTACK && $types[1] == self::ATTACK_TYPE_AVG)
                        || ($types[0] == self::ATTACK_TYPE_AVG && $types[1] == self::ATTACK_TYPE_MENTAL)
                        || ($types[0] == self::ATTACK_TYPE_MENTAL && $types[1] == self::ATTACK_TYPE_DEFENSE)
                        || ($types[0] == self::ATTACK_TYPE_DEFENSE && $types[1] == self::ATTACK_TYPE_ATTACK)) {
                        $isRestraint = true;
                    }

                    if ($isRestraint) {
                        if ($types[0] == $hostType) {
                            $isHostRestraint = true;
                        }
                    }
                }

                if ($isRestraint) {
                    if ($isHostRestraint) {
                        $restraint = $lineupInfos[0]['restraint'];
                    } else {
                        $restraint = $lineupInfos[1]['restraint'];
                    }
                }
            }
        }
        return [$isRestraint, $isHostRestraint, (float)$restraint];
    }

    /**
     * 获取战时教练组信息
     * @param $lineupId
     * @return int|mixed
     * @throws Exception
     */
    public function getFightCoach($lineupId) {
        $result = $this->redis->getLineupInfo($lineupId, ['three_points', 'two_points', 'assists', 'rebounds', 'steals', 'blocks',
            'two_points_accuracy', 'three_points_accuracy', 'cp_defense', 'pass', 'ability', 'add_free_throw_accuracy',
            'add_power', 'attack_type', 'offense_addition', 'defense_addition', 'pos']);
        $maxPos = $result['pos'];
        $result['coach_poss'] = $result['coach_cards'] = [];
        //战斗公式会自己计算出克制属性值
        $result['restraint'] = 0;
        $result['is_restraint'] = false;
        unset($result['pos']);
        if ($maxPos) {
            $poss = [];
            for ($pos = 1; $pos <= $maxPos; $pos++) {
                $poss[] = $pos;
            }
            $lineupCardsInfos = $this->redis->getLineupCardsInfos($lineupId, $poss, ['cards_id', 'offense_addition', 'defense_addition']);
            foreach ($lineupCardsInfos as $k => $lineupCardsInfo) {
                if ($lineupCardsInfo['cards_id']) {
                    $result['coach_poss'][$poss[$k]] = $lineupCardsInfo;
                    $result['coach_cards'][$lineupCardsInfo['cards_id']] = [];
                }
            }

            if (isset($result['coach_cards'])) {
                $cardsIds = array_keys($result['coach_cards']);
                $lineupCardsInfos = Redis('CoachCards')->getPlayerCardsInfos($cardsIds, ['three_points', 'two_points',
                    'assists', 'rebounds', 'steals', 'blocks', 'two_points_accuracy', 'three_points_accuracy', 'cp_defense',
                    'pass', 'ability', 'card_id', 'star', 'level', 'player_badge_ids']);
                $lineupCardsInfosWithBadges = self::addCoachBadgesToCards($lineupCardsInfos);
                foreach ($cardsIds as $k => $cardsId) {
                    $result['coach_cards'][$cardsId] = $lineupCardsInfosWithBadges[$k];
                }
            }
        }
        return $result;
    }

    /**
     * 获取战时教练组信息
     * @param $lineupId
     * @return int|mixed
     * @throws Exception
     */
    public function getFightNpcCoach($npcId, $npcCoachDetailList, $coachAttrsArr) {
        $result = $coachAttrsArr;
        $maxPos = count($npcCoachDetailList);
        $result['coach_poss'] = $result['coach_cards'] = [];
        //战斗公式会自己计算出克制属性值
        $result['restraint'] = 0;
        $result['is_restraint'] = false;
        $staticNPCInfo = Static_Data::getNpcInfo($npcId);
        $result['offense_addition'] = $result['defense_addition'] = 0;
        foreach ($npcCoachDetailList as $_pos => &$npcCoachDetail) {
            $staticCoachCardInfo = Static_Data::getCoachCardInfo($npcCoachDetail['card_id']);
            foreach (array('offense', 'defense') as $tacticsIndex => $tacticsType){
                if (!empty($staticCoachCardInfo[$tacticsType.'_tactics_ids'])){
                    $tacticsIds = json_decode($staticCoachCardInfo[$tacticsType.'_tactics_ids'], true);
                    if (!empty($tacticsIds[$staticNPCInfo[$tacticsType.'_tactic']])){
                        if (!empty(self::POS2ATTRS[$_pos][$tacticsIndex])){
                            //教练阵容卡牌战术加成
                            $npcCoachDetail[$_pos][$tacticsType.'_addition'] = bcmul($tacticsIds[$staticNPCInfo[$tacticsType.'_tactic']], self::POS2ATTRS[$_pos][$tacticsIndex] , 4);
                            //总战术加成
                            $result[$tacticsType.'_addition'] = bcadd($result[$tacticsType.'_addition'], $npcCoachDetail[$_pos][$tacticsType.'_addition'], 4);
                        }
                    }
                }
            }
            $result['coach_poss'][$_pos] = array(
                'cards_id'=>0,
                'offense_addition'=>!empty($npcCoachDetail['offense_addition'])?$npcCoachDetail['offense_addition']:0,
                'defense_addition'=>!empty($npcCoachDetail['defense_addition'])?$npcCoachDetail['defense_addition']:0,
            );
        }
        $result['coach_cards'] = $npcCoachDetailList;
        return $result;
    }

    /**
     * 满足教练开启条件后第1次进布阵界面(要完成新手引导)
     * @return int
     */
    public function isFistCoach() {
        if ($this->getMaxPos($this->uid)) {
            $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('guide_time', 'coach_view_time'));
            if ($playerExtra['guide_time'] && !$playerExtra['coach_view_time']) {
                //设置查看时间
                Redis('PlayerExtra')->savePlayerExtra($this->uid, ['coach_view_time' => tt_time()], $this->playerExpireTime);
                return 1;
            }
        }
        return 0;
    }

    /**
     * @desc 删除赛季备选阵容卡牌
     * @param $playerCardsId
     * @return bool
     * @throws Exception
     */
    public function delSeasonSpareLineupCards($playerCardsId){
        $maxPos = $this->getMaxPos($this->uid);
        //获取赛季备选阵容ID列表
        $seasonSpareLineupList = M("User_Lineup")->getSeasonSpareLineupListByType();

        if (!empty($seasonSpareLineupList)){
            //获取玩家卡牌所在阵容列表
            $lineupIds = $this->redis->getPlayerCardsLineupList($this->uid, $playerCardsId);

            if(!empty($lineupIds)) {
                $intersectLineupIds = array_intersect($seasonSpareLineupList, $lineupIds);
                if (!empty($intersectLineupIds)){
                    foreach ($intersectLineupIds as $lineupId){
                        for ($pos = 1; $pos <= $maxPos; $pos ++){
                            $lineupCardsInfo = $this->redis->getLineupCardsInfo($lineupId, $pos);

                            if (!empty($lineupCardsInfo['cards_id']) && $lineupCardsInfo['cards_id'] == $playerCardsId){
                                //设置为空
                                $this->redis->setLineupCardsInfo($lineupId, $pos, array('cards_id' => 0,'offense_addition' => 0, 'defense_addition' => 0), $this->playerExpireTime);
                                //删除阵容指定位置卡牌信息
                                $this->redis->delLineupCardsInfo($lineupId, $pos);
                                //更新阵容战力
                                $this->triggerUpPlayerLineupAbility($this->uid, $lineupId);
                                break;
                            }
                        }
                    }
                }
            }
        }

        return true;
    }

    /**
     * @desc 教练位置解锁
     * @param $pos
     * @return array
     * @throws Exception
     */
    public function unlockPos($pos){
        $this->addLock();

        $staticCoachPositionInfo = Static_Data::getCoachPositionInfo($pos);
        if (empty($staticCoachPositionInfo['cost_num'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        //等级是否足够
        $switchCondition = $this->getSwitchCondition($this->uid);
        if ($switchCondition['level'] < $staticCoachPositionInfo['level']) {
            E(Constant_Status::COACH_POS_UNLOCK_LEVEL_NOT_ENOUGH);
        }
        //是否已解锁
        $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('coach_pos_unlock'));
        $playerExtra['coach_pos_unlock'] = !empty($playerExtra['coach_pos_unlock']) ? json_decode($playerExtra['coach_pos_unlock'], true) : [];
        if (in_array($pos, $playerExtra['coach_pos_unlock'])){
            E(Constant_Status::COACH_POS_ALREADY_UNLOCK);
        }
        //上一个位置是否已解锁
        $prevPos = $pos - 1;
        if ($prevPos > 0){
            $staticPrevCoachPositionInfo = Static_Data::getCoachPositionInfo($prevPos);
            if (!empty($staticPrevCoachPositionInfo['cost_num'])){
                if (!in_array($prevPos, $playerExtra['coach_pos_unlock'])){
                    E(Constant_Status::COACH_POS_PREV_NOT_LOCK);
                }
            }
        }

        //--1.解锁
        $updateData = $playerExtra['coach_pos_unlock'];
        $updateData[] = $pos;
        Redis('PlayerExtra')->savePlayerExtra($this->uid, ['coach_pos_unlock' => json_encode($updateData)], $this->playerExpireTime);

        //--2.扣除资源
        $exchange = array();
        tt_cost_to_exchange(array(array($staticCoachPositionInfo['cost_type'], 0,  $staticCoachPositionInfo['cost_num'])), $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        $result = array(
            'exchange'     => $exchangeResult,
        );

        return $result;
    }

    /**
     * 为卡牌添加教练徽章信息
     * @param array $cardsInfos 卡牌信息数组
     * @return array 添加了 coach_badges 的卡牌信息
     */
    public static function addCoachBadgesToCards($cardsInfos) {
        foreach ($cardsInfos as $k => $cardsInfo) {
            $playerBadgeIds = !empty($cardsInfo['player_badge_ids']) ? $cardsInfo['player_badge_ids'] : [];
            if (is_string($playerBadgeIds)) {
                $playerBadgeIds = json_decode($playerBadgeIds, true);
            }
            $cardsInfo['coach_badges'] = [];
            foreach ($playerBadgeIds as $pos => $playerBadgeId) {
                $coachBadgeInfo = [];
                if (empty($playerBadgeId)) {
                    continue;
                }
                $playerCoachBadgeInfo = Redis('PlayerCoachBadge')->getPlayerCoachBadgeInfoById($playerBadgeId, array('badge_id', 'level', 'additional_buffs'));
                $coachBadgeInfo['id'] = $playerBadgeId;
                $coachBadgeInfo['badge_id'] = $playerCoachBadgeInfo['badge_id'];
                $coachBadgeInfo['level'] = $playerCoachBadgeInfo['level'];
                $coachBadgeInfo['additional_buffs'] = $playerCoachBadgeInfo['additional_buffs'];
                $cardsInfo['coach_badges'][$pos] = $coachBadgeInfo;
            }
            $cardsInfos[$k] = $cardsInfo;
        }
        return $cardsInfos;
    }
}
