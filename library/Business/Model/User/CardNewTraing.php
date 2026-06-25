<?php

/**
 * @Notes:球员卡牌专精：吃评分卡
 * @Interface Model_User_FanBus
 * @Time: 2026/5/28   16:33
 */
class Model_User_CardNewTraing extends Model_User_Base {

    /** @var Model_Redis_CardNewTraing $redis */
    private $redis;

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('CardNewTraing');
    }

    /*
     * 主页
     */
    public function index($mainCardId){
        $mainCardInfo = M('User_Cards')->checkGetPlayerCard($mainCardId);
        $mainStaticCard = M('User_Cards')->getStaticCardInfo($mainCardInfo['card_id']);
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

        //获取玩家升级信息
        $playerTraingInfo = $this->redis->getPlayerCardNewTraingInfo($mainCardId, ['level']);
        $playerTraingInfo['level'] = (int)$playerTraingInfo['level'];

        $result = [
            'player_traing_info' => ['level'=>$playerTraingInfo['level']],
            'current_info' => [],
            'next_info' => [],
            'max_level' => Static_Data::getCardNewTrainMaxRow($mainStaticCard['quality'])['level'],
        ];
        //当前等级信息
        $currentTraingRow = Static_Data::getCardNewTraingRow($mainStaticCard['quality'], $playerTraingInfo['level']);
        if(!empty($currentTraingRow['cost'])){
            $currentTraingRow['cost'] = tt_get_view_rewards(json_decode($currentTraingRow['cost'], true));
        }
        $result['current_info'] = $currentTraingRow;

        //下一等级信息
        $nextTraingRow = Static_Data::getCardNewTraingRow($mainStaticCard['quality'], $playerTraingInfo['level']+1);
        if(!empty($nextTraingRow['cost'])){
            $nextTraingRow['cost'] = tt_get_view_rewards(json_decode($nextTraingRow['cost'], true));
        }
        $result['next_info'] = $nextTraingRow;
        return $result;
    }


    /**
     * [levelUp 升级]
     * @param $mainCardId 主卡
     * @param $stuffSameCardIds 同名同品质卡
     * @param $stuffScoreCardIds 同评分卡
     * @param $stuffScoreCostItemCost 同评分道具 [10002]
     * @Time: 2026/5/28   16:58
     */
    public function levelUp($mainCardId, $stuffSameCardIds, $stuffScoreCardIds, $stuffScoreCostItemCost){
        $this->addLock();

        $mainCardInfo = M('User_Cards')->checkGetPlayerCard($mainCardId);
        $mainStaticCard = M('User_Cards')->getStaticCardInfo($mainCardInfo['card_id']);
        if(empty($mainStaticCard['card_member_id'])){
            E(Constant_Status::CARD_NOT_EXISTS);
        }

        //获取玩家升级信息
        $playerTraingInfo = $this->redis->getPlayerCardNewTraingInfo($mainCardId, ['level']);
        $playerTraingInfo['level'] = (int)$playerTraingInfo['level'];

        $exchange = [];
        //下一等级信息
        $nextTraingRow = Static_Data::getCardNewTraingRow($mainStaticCard['quality'], $playerTraingInfo['level']+1);
        if(!empty($nextTraingRow)){
            if(!empty($nextTraingRow['cost'])){
                $cost = json_decode($nextTraingRow['cost'], true);
                tt_cost_to_exchange($cost, $exchange);
            }

            //消耗同名同品质卡数量
            if(!empty($nextTraingRow['cost_same_card_num'])){
                if(empty($stuffSameCardIds) || count($stuffSameCardIds) != $nextTraingRow['cost_same_card_num']){
                    E(Constant_Status::CARD_NEW_TRAING_LEVEL_UP_ERROR);
                }
                //被消耗的同名同品质校验
                if(!empty($stuffSameCardIds)){
                    //能否被吃
                    M('User_Cards')->checkSellCard($stuffSameCardIds, ['card_new_traing']);
                    //校验是否是同品质
                    foreach ($stuffSameCardIds as $sameCardId){
                        $stuffSameCardInfo = M('User_Cards')->checkGetPlayerCard($sameCardId);
                        $stuffSameStaticCard = M('User_Cards')->getStaticCardInfo($stuffSameCardInfo['card_id']);
                        if($stuffSameStaticCard['quality'] != $mainStaticCard['quality']){
                            E(Constant_Status::PLAYER_CARD_INHERIT_QUALITY_ERROR);
                        }
                        if($mainStaticCard['card_member_id'] != $stuffSameStaticCard['card_member_id']){
                            E(Constant_Status::PLAYER_CARD_MEMEBR_DIFF);
                        }
                        //删除玩家卡牌
                        M('User_Cards')->deletePlayerCardsInfo($sameCardId, array(
                            'state'        => 0,
                            'swallow_time' => tt_time(),
                            'swallow_id'   => $mainCardId,
                            'swallow_type' => Model_User_Cards::SWALLOW_TYPE_CARD_TRAING,
                        ));
                    }
                }
            }

            //消耗同评分卡数量
            if(!empty($nextTraingRow['cost_same_score_num'])){//需要消耗的同评分卡数量
                if(count($stuffScoreCardIds) > $nextTraingRow['cost_same_score_num']){//卡牌数量不能大于消耗的数量
                    E(Constant_Status::CARD_NEW_TRAING_LEVEL_UP_ERROR);
                }
                if(!empty($stuffScoreCardIds)){
                    //能否被吃
                    M('User_Cards')->checkSellCard($stuffScoreCardIds, ['card_new_traing']);
                    foreach ($stuffScoreCardIds as $scoreCardId){
                        $stuffScoreCardInfo = M('User_Cards')->checkGetPlayerCard($scoreCardId);
                        //验证主卡和被吃卡的评分是否一致
                        if($mainCardInfo['score'] != $stuffScoreCardInfo['score']){
                            E(Constant_Status::CARD_NEW_TRAING_SCORE_DIFF);
                        }
                        //删除玩家卡牌
                        M('User_Cards')->deletePlayerCardsInfo($scoreCardId, array(
                            'state'        => 0,
                            'swallow_time' => tt_time(),
                            'swallow_id'   => $mainCardId,
                            'swallow_type' => Model_User_Cards::SWALLOW_TYPE_CARD_TRAING,
                        ));
                    }
                }

                //是否需要道具抵扣
                $lessItemNum = (int)$nextTraingRow['cost_same_score_num'] - count($stuffScoreCardIds);
                if($lessItemNum > 0){//需要用道具补全
                    if(empty($stuffScoreCostItemCost)){
                        E(Constant_Status::CARD_NEW_TRAING_LEVEL_UP_ERROR);
                    }
                    foreach ($stuffScoreCostItemCost as $itemId){
                        $itemRow = Static_Data::getItemInfo($itemId);
                        if($itemRow['type'] != Constant_Param::ITEM_TYPE_CARD_TRAING){
                            E(Constant_Status::CONFIG_ERROR);
                        }
                        if($mainCardInfo['score'] != (int)$itemRow['args'] || empty($itemRow['args'])){
                            E(Constant_Status::CARD_NEW_TRAING_SCORE_ITEM_ERROR);
                        }
                        $playerItemNum = M('User_PlayerBag')->getItemNum($itemId);
                        if($playerItemNum < $lessItemNum){
                            E(Constant_Status::ITEM_NOT_ENOUGH);
                        }
                        //扣资源道具
                        tt_cost_to_exchange([[Constant_Param::AWARD_TYPE_ITEM, $itemId, $lessItemNum]], $exchange);
                        break;//只能传一个
                    }
                }
            }
        }

        //升级=评分
        $this->redis->incrPlayerCardNewTraing($mainCardId, 'level', 1, $this->playerExpireTime);

        //扣资源
        $exchangeResult = [];
        if(!empty($exchange)){
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        //日志库记录卡牌操作
        M('Common_Tracer')->trace(Model_Common_Tracer::CARD_TRAING_LEVEL_UP , $this->uid, 0, $mainCardId, $mainCardId);

        //更新玩家卡牌战力
        Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($mainCardId));

        return [
            'exchange' => $exchangeResult,
        ];
    }


    /*
     * 展示特训信息
     */
    public function showTraing($mainCardId){
        $mainCardInfo = M('User_Cards')->checkGetPlayerCard($mainCardId);
        $mainStaticCard = M('User_Cards')->getStaticCardInfo($mainCardInfo['card_id']);
        if(empty($mainStaticCard['card_member_id'])){
            E(Constant_Status::CARD_NOT_EXISTS);
        }

        $maxLevel = Static_Data::getCardNewTrainMaxRow($mainStaticCard['quality'])['level'];

        $list = [];
        for($level = 1; $level<= $maxLevel; $level++){
            $traingRow = Static_Data::getCardNewTraingRow($mainStaticCard['quality'], $level);
            if(!empty($traingRow['cost'])){
                $traingRow['cost'] = tt_get_view_rewards(json_decode($traingRow['cost'], true));
            }
            $list[] = $traingRow;
        }
        return $list;
    }

    /*
     * 展示重置特训等级奖励
     */
    public function showResetLevel($mainCardId){
        //获取卡牌信息
        $playerCardInfo = M('User_Cards')->checkGetPlayerCard($mainCardId);
        $cardRow = Static_Data::getCardInfo($playerCardInfo['card_id']);
        if(empty($cardRow)){
            E(Constant_Status::PARAM_ERROR);
        }

        $resetInfo = $this->resetLevel($playerCardInfo, 0);
        return [
            'cost' => !empty($resetInfo['cost']) ? tt_get_view_rewards($resetInfo['cost']) : [],
            'awards' => !empty($resetInfo['awards']) ? tt_get_view_rewards($resetInfo['awards']) : [],
        ];
    }

    /*
     * 重置特训等级
     */
    public function resetCardTraing($playerCardId){
        $this->addLock();

        $conf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_RESET, true);
        if(empty($conf['reset_card_traing_level'])){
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

        //更新玩家卡牌战力
        Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($playerCardId));

        if(!empty($exchange)){
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        return [
            'exchange' => $exchangeResult
        ];
    }

    /**
     * [resetLevel 重置特训等级]
     * @param $mainCardId
     * @Time: 2026/5/29   11:01
     */
    public function resetLevel($playerCardInfo, $isCost=1){
        $mainStaticCard = M('User_Cards')->getStaticCardInfo($playerCardInfo['card_id']);
        //获取等级
        $playerTraingInfo = $this->redis->getPlayerCardNewTraingInfo($playerCardInfo['id'], ['level']);
        if(empty($playerTraingInfo['level'])){
            return [];
        }
        $conf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_RESET, true);
        if(empty($conf['reset_card_traing_level'])){
            return [];
        }
        $itemScoreList = [];
        $itemIds = Static_Data::getItemListByType(Constant_Param::ITEM_TYPE_CARD_TRAING);
        foreach ($itemIds as $itemId){
            $itemRow = Static_Data::getItemInfo($itemId);
            $itemScoreList[$itemRow['args']] = $itemId;
        }
        if(empty($itemScoreList)){
            return [];
        }

        $rewards = [];
        //tt_reward_to_count_gather($conf['reset_card_traing_level']['cost'], $rewards);
        $sameCardNum = 0;//返还同名卡数量
        $baseScore = $mainStaticCard['score'];
        //计算返还资源
        for($level=$playerTraingInfo['level']; $level>0; $level--){
            $traingRow = Static_Data::getCardNewTraingRow($mainStaticCard['quality'], $level);
            if(!empty($traingRow['cost'])){
                $cost = json_decode($traingRow['cost'], true);
                tt_reward_to_count_gather($cost, $rewards);
            }
            //返还同名卡
            $sameCardNum += (int)$traingRow['cost_same_card_num'];
            //返还同评分道具
            if(!empty($traingRow['cost_same_score_num'])){
                $resetItemScore = $baseScore + $level;//要返还的道具积分
                if(isset($itemScoreList[$resetItemScore])){
                    tt_reward_to_count_gather([[Constant_Param::AWARD_TYPE_ITEM, $itemScoreList[$resetItemScore], $traingRow['cost_same_score_num']]], $rewards);
                }
            }
        }

        //返还同名卡
        if(!empty($sameCardNum)){
            tt_reward_to_count_gather([[Constant_Param::AWARD_TYPE_CARD, $mainStaticCard['id'], $sameCardNum]], $rewards);
        }

        if($isCost){
            //重置等级
            $this->redis->setPlayerCardNewTraing($playerCardInfo['id'], ['level'=>0], $this->playerExpireTime);
        }

        //消耗，返还，都需要展示
        return ['cost'=>$conf['reset_card_traing_level']['cost'], 'awards'=>$rewards];
    }

    /*
     * 获取特训等级
     */
    public function getCardInfo($playerCardId, &$playerCardInfo){
        $playerTraingInfo = $this->redis->getPlayerCardNewTraingInfo($playerCardId, ['level']);
        $playerCardInfo['new_traing_level'] = (int)$playerTraingInfo['level'];
        $playerCardInfo['score'] += $playerCardInfo['new_traing_level'];
    }

    /*
     * 获取buff列表
     */
    public function getBuffList($playerCardId){
        $buffIds = [];
        $playerCardInfo = M('User_Cards')->checkGetPlayerCard($playerCardId);
        $cardRow = Static_Data::getCardInfo($playerCardInfo['card_id']);
        //获取等级
        $playerTraingInfo = $this->redis->getPlayerCardNewTraingInfo($playerCardId, ['level']);
        if(!empty($playerTraingInfo['level'])){
            $traingRow = Static_Data::getCardNewTraingRow($cardRow['quality'], $playerTraingInfo['level']);
            if(!empty($traingRow['buff_id'])){
                $buffIds[] = $traingRow['buff_id'];
            }
        }
        return $buffIds;
    }
}