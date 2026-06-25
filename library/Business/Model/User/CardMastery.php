<?php

/**
 * @Notes:球员专精
 * @Interface Model_User_CardMastery
 * @Time: 2026/5/22   17:53
 */
class Model_User_CardMastery extends Model_User_Base {
    /**
     * 10维(类型 => 属性)
     * @var string[]
     */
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
    private $levelDiff = 5;//最大等级差

    private $redis;

    public function __construct()
    {
        parent::__construct();
        $this->redis = Redis('CardMastery');
    }

    /*
     * 专精主页
     */
    public function cardMastery($playerCardId){
        //是否开启
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_CARD_MASTERY)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        //获取卡牌信息
        $playerCardInfo = M('User_Cards')->checkGetPlayerCard($playerCardId);

        $cardRow = Static_Data::getCardInfo($playerCardInfo['card_id']);
        if(empty($cardRow)){
            E(Constant_Status::PARAM_ERROR);
        }

        $fields = [];
        foreach ($this->attrList as $attr) {
            $fields[] = $attr.'_level';
        }
        $playerCardMasteryInfo = $this->redis->getPlayerCardMasteryInfo($playerCardId, $fields);

        $currentInfo = [];
        $nextInfo = [];
        foreach ($this->attrList as $attr) {
            $currentInfo[$attr] = ['attr'=>$attr, 'level'=>0, 'cost'=>[], 'show_mastery'=>0, 'buff_id'=>0];
            if(!empty($playerCardMasteryInfo[$attr.'_level'])){
                $cardMasterRow = Static_Data::getCardMasteryRow($cardRow['quality'], $attr, $playerCardMasteryInfo[$attr.'_level']);
                $currentInfo[$attr] = ['attr'=>$attr, 'level'=>$cardMasterRow['level'], 'cost'=>tt_get_view_rewards(json_decode($cardMasterRow['cost'], true)), 'show_mastery'=>$cardMasterRow['show_mastery'], 'buff_id'=>$cardMasterRow['buff_id']];
            }

            $isStageMax = 0;
            //等级差
            $minLevel = min($playerCardMasteryInfo);
            if($minLevel+$this->levelDiff < $playerCardMasteryInfo[$attr.'_level']+1){
                $isStageMax = 1;
            }
            $nextCardMasterRow = Static_Data::getCardMasteryRow($cardRow['quality'], $attr, $playerCardMasteryInfo[$attr.'_level']+1);
            if(!empty($nextCardMasterRow)){
                $nextInfo[$attr] = ['is_stage_max'=>$isStageMax, 'attr'=>$attr, 'level'=>$nextCardMasterRow['level'], 'cost'=>tt_get_view_rewards(json_decode($nextCardMasterRow['cost'], true)), 'show_mastery'=>$nextCardMasterRow['show_mastery'], 'buff_id'=>$nextCardMasterRow['buff_id']];
            }
        }
        $costInfo = $this->resetLevel($playerCardInfo, 0);
        return  [
            'current_info'=>array_values($currentInfo),
            'next_info'=>array_values($nextInfo),
            'cost_info' => !empty($costInfo) ? ['cost'=>tt_get_view_rewards($costInfo['cost']), 'awards'=>tt_get_view_rewards($costInfo['awards'])] : [],
        ];
    }

    /**
     * [cardMasteryLevelUp 球员专精升级]
     * @param $playerCardId
     * @param $attr 属性
     * @param $level 升几级 1 or 5
     * @Time: 2026/5/21   19:51
     */
    public function cardMasteryLevelUp($playerCardId, $attr, $level){
        $this->addLock();
        //是否开启
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_CARD_MASTERY)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        if(!in_array($attr, $this->attrList)){
            E(Constant_Status::PARAM_ERROR);
        }

        //获取卡牌信息
        $playerCardInfo = M('User_Cards')->checkGetPlayerCard($playerCardId);
        $cardRow = Static_Data::getCardInfo($playerCardInfo['card_id']);
        if(empty($cardRow)){
            E(Constant_Status::PARAM_ERROR);
        }
        //我的专精等级
        $fields = [];
        foreach ($this->attrList as $att) {
            $fields[] = $att.'_level';
        }
        $playerCardMasteryInfo = $this->redis->getPlayerCardMasteryInfo($playerCardId, $fields);
        foreach ($playerCardMasteryInfo as $field => $value){
            $playerCardMasteryInfo[$field] = (int)$value;
        }

        $cost = [];
        //能否升级
        $minLevel = min($playerCardMasteryInfo);
        for($i=($playerCardMasteryInfo[$attr.'_level']+1); $i<=($playerCardMasteryInfo[$attr.'_level']+$level); $i++){
            $nextCardMasteryRow = Static_Data::getCardMasteryRow($cardRow['quality'], $attr, $i);
            if(empty($nextCardMasteryRow)){
                E(Constant_Status::STAR_CAREER_MAX_LEVEL);
            }
            tt_reward_to_count_gather(json_decode($nextCardMasteryRow['cost'], true), $cost);
        }
        //等级差
        if($minLevel+$this->levelDiff < $playerCardMasteryInfo[$attr.'_level']+$level){
            E(Constant_Status::CARD_MASTERY_LEVEL_DIFF);
        }
        if(empty($cost)){
            E(Constant_Status::CONFIG_ERROR);
        }
        //升级
        $this->redis->incrPlayerCardMastery($playerCardId, $attr.'_level', $level, $this->playerExpireTime);

        //更新玩家卡牌战力
        Redis('Cards')->triggerUpPlayerCardAbility($this->uid, [$playerCardId]);
        //扣资源
        $exchange = [];
        tt_cost_to_exchange($cost, $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        return [
            'exchange' => $exchangeResult
        ];
    }

    /**
     * [resetCardMastery 重置等级]
     * @param $playerCardId
     * @Time: 2026/5/22   16:37
     */
    public function resetCardMastery($playerCardId){
        $this->addLock();

        //是否开启
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_CARD_MASTERY)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $conf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_RESET, true);
        if(empty($conf['reset_card_mastery'])){
            E(Constant_Status::PARAM_ERROR);
        }

        //获取卡牌信息
        $playerCardInfo = M('User_Cards')->checkGetPlayerCard($playerCardId);
        $cardRow = Static_Data::getCardInfo($playerCardInfo['card_id']);
        if(empty($cardRow)){
            E(Constant_Status::PARAM_ERROR);
        }


        //消耗
        $exchange = [];
        $exchangeResult = [];
        $resetLevelInfo = $this->resetLevel($playerCardInfo);
        if(!empty($resetLevelInfo['cost'])){
            tt_cost_to_exchange($resetLevelInfo['cost'], $exchange);
        }
        if(!empty($resetLevelInfo['awards'])){
            tt_reward_to_exchange($resetLevelInfo['awards'], $exchange);
        }

        if(!empty($exchange)){
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        return [
            'exchange' => $exchangeResult
        ];
    }

    /*
     * 重置等级消耗
     */
    public function resetLevel($playerCardInfo, $isCost=1){
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_CARD_MASTERY)) {
            return [];
        }

        $playerCardId = $playerCardInfo['id'];
        $playerCardInfo = M('User_Cards')->checkGetPlayerCard($playerCardId);
        $cardRow = Static_Data::getCardInfo($playerCardInfo['card_id']);

        $rewardList = [];
        $fields = [];
        foreach ($this->attrList as $attr) {
            $fields[] = $attr.'_level';
        }
        $playerCardMasteryInfo = $this->redis->getPlayerCardMasteryInfo($playerCardId, $fields);
        if(empty(array_sum($playerCardMasteryInfo))){
            return [];
        }


        //重置等级
        $data = [];
        foreach ($this->attrList as $attr) {
            $data[$attr.'_level'] = 0;
        }
        if($isCost){
            $this->redis->setPlayerCardMastery($playerCardId, $data, $this->playerExpireTime);
        }


        //计算返还资源
        $conf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_RESET, true);
        //重置消耗
        foreach($this->attrList as $attr){
            if(!empty($playerCardMasteryInfo[$attr.'_level'])){
                for($lv=0; $lv<=$playerCardMasteryInfo[$attr.'_level']; $lv++){
                    $cardMasteryRow = Static_Data::getCardMasteryRow($cardRow['quality'], $attr, $lv);
                    if(!empty($cardMasteryRow)){
                        tt_reward_to_count_gather(json_decode($cardMasteryRow['cost'], true), $rewardList);
                    }
                }
            }
        }
        $rewards = [];
        if(!empty($rewardList)){
            foreach ($rewardList as $rewardInfo){
                list($type, $itemId, $num) = $rewardInfo;
                $rewards[] = [$type, $itemId, (int)$num*$conf['reset_card_mastery']['rate']];
            }
        }

        //消耗，返还，都需要展示
        return ['cost'=>$conf['reset_card_mastery']['cost'], 'awards'=>$rewards];
    }

    /*
     * 获取专精buff
     */
    public function getBuffList($playerCardInfo){
        $fields = [];
        foreach ($this->attrList as $attr) {
            $fields[] = $attr.'_level';
        }
        $playerCardMasteryInfo = $this->redis->getPlayerCardMasteryInfo($playerCardInfo['id'], $fields);
        $cardRow = Static_Data::getCardInfo($playerCardInfo['card_id']);
        $buffList = [];
        foreach ($this->attrList as $attr) {
            if(!empty($playerCardMasteryInfo[$attr.'_level'])){
                $cardMasterRow = Static_Data::getCardMasteryRow($cardRow['quality'], $attr, $playerCardMasteryInfo[$attr.'_level']);
                if(!empty($cardMasterRow)){
                    $buffList[] = $cardMasterRow['buff_id'];
                }
            }
        }
        return $buffList;
    }
}