<?php

/**
 * Copyright (c) 2023,大事科技
 * 文件名称:CardsController.php
 * 摘    要: 玩家卡牌控制器
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/5/11
 */
class CardsController extends Parent_Controller_UserCommon {
    /** @var Model_User_Cards  */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_Cards");
        $player = Redis("Player")->getPlayerById($this->playerId, array("server_id"));
        $staticServer = Static_Data::getServerInfo($player['server_id']);
    }


    /**
     * @desc 卡牌回收
     * @throws Exception
     */
    public function tradeCardAction() {
        $cardIds =  $this->post('card_ids');
        if(empty($cardIds) || !is_array(value: $cardIds)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result =$this->_model->tradeCard($cardIds);
        $this->response($result);
    }

    /**
     * @desc 卡牌升星
     * @throws Exception
     */
    public function setStarAction() {
        $mainCardsId =  $this->post('main_cards_id');
        $stuffCardIds = $this->post('stuff_card_ids');
        if(empty($mainCardsId) || !tt_is_int($mainCardsId) || empty($stuffCardIds)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result =$this->_model->setStar($mainCardsId, $stuffCardIds);
        $this->response($result);
    }

    /**
     * @desc 卡牌升级
     * @throws Exception
     */
    public function upgradeAction() {
        $mainCardsId =  $this->post('main_cards_id');
        $stuffItemIds = $this->post('stuff_item_ids');
        if(empty($mainCardsId) || !tt_is_int($mainCardsId) || empty($stuffItemIds)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result =$this->_model->upgrade($mainCardsId, $stuffItemIds);
        $this->response($result);
    }

    /**
     * @desc 卡牌点数分配
     * @throws Exception
     */
    public function distPointsAction() {
        $mainCardsId =  $this->post('main_cards_id');
        $fieldList = $this->post('fileds');
        if(empty($mainCardsId) || !tt_is_int($mainCardsId) || empty($fieldList)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result =$this->_model->distPoints($mainCardsId, $fieldList);
        $this->response($result);
    }

    /**
     * @desc 重置卡牌点数
     * @throws Exception
     */
    public function resetPointsAction() {
        $mainCardsId =  $this->post('main_cards_id');
        if(empty($mainCardsId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result =$this->_model->resetPoints($mainCardsId);
        $this->response($result);
    }

    /**
     * 卡库扩展信息
     */
    public function cardsLimitInfoAction(){
        $result =$this->_model->getCardLimitInfo();
        $this->response($result);
    }

    /**
     * 玩家卡库扩容
     */
    public function addCardLimitAction() {
        $userCardLimit = (int)$this->post("user_card_limit");
        $result = $this->_model->addCardLimit($userCardLimit);
        $this->response($result);
    }

    /**
     * 卡牌传授
     * @throws Exception
     */
    public function impartAction(){
        $playerCardId = $this->post('main_cards_id');
        $waitCardsId = (int)$this->post('update_cards_id', 0);
        if(empty($playerCardId) || !tt_is_int($playerCardId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($waitCardsId) || !tt_is_int($waitCardsId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->setCardImpart($playerCardId, $waitCardsId);
        $this->response($result);
    }

    /**
     * 卡牌继承
     * @throws Exception
     */
    public function inheritAction(){
        $playerCardId = $this->post('main_cards_id');
        $inheritCardsId = (int)$this->post('inherit_cards_id', 0);
        if(empty($playerCardId) || !tt_is_int($playerCardId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($inheritCardsId) || !tt_is_int($inheritCardsId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->setCardInherit($playerCardId, $inheritCardsId);
        $this->response($result);
    }

    /**
     * 卡牌继承预览
     * @throws Exception
     */
    public function previewInheritAction(){
        $playerCardId = $this->post('main_cards_id');
        $inheritCardsId = (int)$this->post('inherit_cards_id', 0);
        if(empty($playerCardId) || !tt_is_int($playerCardId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($inheritCardsId) || !tt_is_int($inheritCardsId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->previewInherit($playerCardId, $inheritCardsId);
        $this->response($result);
    }

    /**
     * 获取同球员卡牌列表
     * @throws Exception
     */
    public function getCardMemberListAction(){
        $cardMemberId = $this->post('card_member_id');
        $quality = $this->post('quality', 0);
        if(empty($cardMemberId) || !tt_is_int($cardMemberId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getCardMemberList($cardMemberId, $quality);
        $this->response($result);
    }

    /**
     * 天赋列表
     * @throws Exception
     */
    public function getFactorListAction(){
        $playerCardId = $this->get('player_card_id');
        if(empty($playerCardId) || !tt_is_int($playerCardId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $cardFactorId = (int)$this->get('card_factor_id', 0);
        if ($cardFactorId <= 0) {
            $cardFactorId = (int)$this->get('factor_id', 0);
        }
        $result = $this->_model->getFactorList($playerCardId, $cardFactorId);
        $this->response($result);
    }

    /**
     * 随机刷新天赋
     * @throws Exception
     */
    public function factorAction(){
        $playerCardId = $this->post('player_card_id');
        $cardFactorId = $this->post('card_factor_id');
        $type = $this->post('type');
        if(empty($playerCardId) || !tt_is_int($playerCardId) || empty($cardFactorId) || !tt_is_int($cardFactorId) || empty($type) || !tt_is_int($type)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->factor($playerCardId, $cardFactorId, $type);
        $this->response($result);
    }

    /**
     * 替换/放弃天赋
     * @throws Exception
     */
    public function changeFactorAction(){
        $playerCardId = $this->post('player_card_id');
        $cardFactorId = $this->post('card_factor_id');
        $isChange = (int)$this->post('is_change', 0);
        if(empty($playerCardId) || !tt_is_int($playerCardId) || empty($cardFactorId) || !tt_is_int($cardFactorId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->changeFactor($playerCardId, $cardFactorId, $isChange);
        $this->response($result);
    }

    /**
     * 卡牌加锁
     */
    public function cardLockAction(){
        $cardsId = (int)$this->post('cards_id');
        if(empty($cardsId) || !tt_is_int($cardsId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->cardLock($cardsId, 1);
        $this->response($result);
    }

    /**
     * 卡牌解锁
     */
    public function cardUnLockAction(){
        $cardsId = (int)$this->post('cards_id');
        if(empty($cardsId) || !tt_is_int($cardsId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->cardLock($cardsId, 0);
        $this->response($result);
    }


    /**
     * 跳过天赋动画
     */
    public function skipFactorTranslationAction() {
        $isSkip = (int)$this->post('is_skip', 0);
        $result = $this->_model->skipFactorTranslation($isSkip);
        $this->response($result);
    }

    /**
     * 球员比赛数据
     */
    public function seasonDataAction() {
        $cardsId = (int)$this->get('cards_id');
        $stage = (int)$this->get('stage', 1);   //1=常规赛 2=季中赛 3=季后赛
        if(!tt_is_int($cardsId) || !tt_is_int($stage) || !in_array($stage, [1, 2, 3])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $seasonType = $this->get('season_type',1);
        $seasonId = $this->get('season_id', 0);
        //限时联赛
        if($seasonType == Model_User_Season::SEASON_TYPE_DEADLINE){
            if (!tt_is_int($seasonId)) {
                E(Constant_Status::PARAM_ERROR);
            }
            $result = M("User_DeadlineSeason")->getCardSeasonData($cardsId, $stage, $seasonId);
        }else{
            $result = $this->_model->seasonData($cardsId, $stage);
        }
        $this->response($result);
    }

    /**
     * 球员场均数据
     */
    public function seasonAvgDataAction() {
        $cardsId = (int)$this->get('cards_id');
        $stage = (int)$this->get('stage', 1);   //1=常规赛 2=季中赛 3=季后赛
        if(!tt_is_int($cardsId) || !tt_is_int($stage) || !in_array($stage, [1, 2, 3])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $seasonType = $this->get('season_type',1);
        $seasonId = $this->get('season_id', 0);
        //限时联赛
        if($seasonType == Model_User_Season::SEASON_TYPE_DEADLINE){
            if (!tt_is_int($seasonId)) {
                E(Constant_Status::PARAM_ERROR);
            }
            $result = M("User_DeadlineSeason")->getCardSeasonAvgData($cardsId, $stage, $seasonId);
        }else{
            $result = $this->_model->seasonAvgData($cardsId, $stage);
        }
        $this->response($result);
    }

    /**
     * 卡牌生涯数据
     */
    public function careerDataAction() {
        $cardsId = (int)$this->get('cards_id');
        $type = (int)$this->get('type', 1);   //1=最大值 2=累计值
        $stage = (int)$this->get('stage', 1);   //1=常规赛 2=季中赛 3=季后赛
        if(!tt_is_int($cardsId) || !tt_is_int($type) || !tt_is_int($stage) || !in_array($stage, [1, 2, 3])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getCareerData($cardsId, $type, $stage);
        $this->response($result);
    }

    /**
     * 卡牌皮肤列表
     * @throws Exception
     */
    public function getCardSkinListAction(){
        $cardsId = $this->post('cards_id', 0);
        if (!tt_is_int($cardsId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_CardSkin')->getCardSkinList($cardsId);
        $this->response($result);
    }

    /**
     * 装载卡牌皮肤
     * @throws Exception
     */
    public function setCardSkinUpAction(){
        $cardsId = $this->post('cards_id', 0);
        $skinId = $this->post('skin_id', 0);

        if (!tt_is_int($cardsId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_CardSkin')->setCardSkinUp($cardsId, $skinId);
        $this->response($result);
    }

    /**
     * 直接购买卡牌皮肤
     * @throws Exception
     */
    public function buyCardSkinAction(){
        $skinId = $this->post('skin_id', 0);
        if (!tt_is_int($skinId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_CardSkin')->buyCardSkin($skinId);
        $this->response($result);
    }

    /**
     * 查看球员昵称时间(计算红点)
     */
    public function viewNicknameAction()
    {
        $templateMemberId = $this->post('template_member_id', 0);
        if (!tt_is_int($templateMemberId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Cards')->viewNickname($templateMemberId);
        $this->response($result);
    }

    /**
     * 购买球员昵称
     */
    public function buyNicknameAction()
    {
        $nicknameId = $this->post('id', 0);
        if (!tt_is_int($nicknameId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Cards')->buyNickname($nicknameId);
        $this->response($result);
    }

    /**
     * 使用球员昵称
     */
    public function useNicknameAction()
    {
        $nicknameId = $this->post('id', 0);
        if (!tt_is_int($nicknameId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Cards')->useNickname($nicknameId);
        $this->response($result);
    }

    /**
     * 取消使用球员昵称
     */
    public function outNicknameAction()
    {
        $nicknameId = $this->post('id', 0);
        if (!tt_is_int($nicknameId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Cards')->outNickname($nicknameId);
        $this->response($result);
    }

    /**
     * 卡牌专精训练槽位列表
     */
    public function getTrainPosListAction(){
        $cardType = (int)$this->post('card_type',Constant_Param::COMMON_CARD_TYPE);
        $result = M('User_CardTrain')->getTrainPosList($cardType);
        $this->response($result);
    }

    /**
     * 卡牌放入专精槽位
     */
    public function addTrainPosAction(){
        $cardsId = $this->post('cards_id', 0);
        $pos = $this->post('pos', 0);
        if(empty($cardsId) || !tt_is_int($cardsId)  || !tt_is_int($pos)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $cardType = (int)$this->post('card_type',Constant_Param::COMMON_CARD_TYPE);
        $result = M('User_CardTrain')->addTrainPos($cardsId, $pos, $cardType);
        $this->response($result);
    }


    /**
     * 专精培养首页
     */
    public function trainIndexAction(){
        $cardsId = $this->post('cards_id', 0);
        $cardType = (int)$this->post('card_type',Constant_Param::COMMON_CARD_TYPE);
        if(empty($cardsId) || !tt_is_int($cardsId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_CardTrain')->index($cardsId, $cardType);
        $this->response($result);
    }


    /**
     * 开启卡牌专精训练
     */
    public function startTrainAction() {
        $cardsId = $this->post('cards_id', 0);
        $cardType = (int)$this->post('card_type',Constant_Param::COMMON_CARD_TYPE);
        if(empty($cardsId) || !tt_is_int($cardsId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_CardTrain')->startTrain($cardsId, $cardType);
        $this->response($result);
    }

    /**
     * 取消卡牌专精训练
     */
    public function cancelTrainAction() {
        $cardsId = $this->post('cards_id');
        $cardType = (int)$this->post('card_type',Constant_Param::COMMON_CARD_TYPE);
        if(empty($cardsId) || !tt_is_int($cardsId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_CardTrain')->cancelTrain($cardsId, $cardType);
        $this->response($result);
    }

    /**
     * 完成专精训练
     */
    public function finishTrainAction() {
        $cardsId = $this->post('cards_id');
        $cardType = (int)$this->post('card_type',Constant_Param::COMMON_CARD_TYPE);
        if(empty($cardsId) || !tt_is_int($cardsId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_CardTrain')->finishTrain($cardsId, $cardType);
        $this->response($result);
    }

    /**
     * 专精培养升级
     */
    public function trainUpgradeAction() {
        $cardsId = $this->post('cards_id');
        $cardType = (int)$this->post('card_type',Constant_Param::COMMON_CARD_TYPE);
        if(empty($cardsId) || !tt_is_int($cardsId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_CardTrain')->upgrade($cardsId, $cardType);
        $this->response($result);
    }

    /**
     * 购买专精训练槽位
     */
    public function buyTrainPosAction() {
        $cardType = (int)$this->post('card_type',Constant_Param::COMMON_CARD_TYPE);
        $result = M('User_CardTrain')->buyTrainPos($cardType);
        $this->response($result);
    }

    /**
     * @desc 名人堂卡牌回收
     * @throws Exception
     */
    public function famousCardAction() {
        $cardIds =  $this->post('card_ids');
        if(empty($cardIds) || !is_array($cardIds)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result =$this->_model->famousCard($cardIds);
        $this->response($result);
    }


    /**
     * @desc 卡牌潜力球员特训
     */
    public function trainingDetailAction(){
        $cardId = $this->get('player_card_id');
        if(empty($cardId) || !tt_is_int($cardId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_CardTraining')->getTrainingDetail($cardId);
        $this->response($result);
    }

    /**
     * @desc 提升特训
     */
    public function promoteTrainingAction(){
        $cardId         = $this->post('player_card_id');

        if(empty($cardId) || !tt_is_int($cardId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_CardTraining')->promoteTraining($cardId);
        $this->response($result);
    }

    /**
     * @desc 改变特训属性锁定状态
     */
    public function changeTrainingLockStatusAction(){
        $cardId         = $this->post('player_card_id');
        $areaId         = $this->post('area_id');
        $isLock         = $this->post('is_lock', 0);

        if(empty($cardId) || !tt_is_int($cardId) || empty($areaId) || !tt_is_int($areaId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_CardTraining')->changeLockStatus($cardId, $areaId, $isLock);
        $this->response($result);
    }

    /**
     * @desc 操作特训随机属性，保留、放弃
     */
    public function operateTrainingAction(){
        $cardId         = $this->post('player_card_id');
        $isRetain       = (int)$this->post('is_retain', 0);
        $recallAreaIds  = $this->post('recall_area_ids');
        if(empty($cardId) || !tt_is_int($cardId) || (!empty($recallAreaIds) && !is_array($recallAreaIds))) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_CardTraining')->operatePotentialStatus($cardId, $isRetain, $recallAreaIds);
        $this->response($result);
    }

    /**
     * @desc 重置潜能
     * 扣除固定重置消耗，返还历史潜能提升累计消耗，并清空潜能属性。
     * 前端重置弹窗的消耗和返还展示来自 trainingDetailAction 的 reset_info。
     */
    public function resetTrainingAction(){
        $cardId = $this->post('player_card_id');
        if(empty($cardId) || !tt_is_int($cardId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_CardTraining')->resetPotential($cardId);
        $this->response($result);
    }

    /**
     * 获取专精（球员特训）加的属性值
     * @return void
     * @throws Exception
     */
    public function getCardTrainingAttrListAction() {
        //获取球员特训属性
        $cardId         = $this->get('player_card_id');
        if(empty($cardId) || !tt_is_int($cardId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_CardTraining")->getTotalAttrNum($cardId, $cardInfo);
        $this->response($result);
    }

    /*
     * 球员专精
     */
    public function cardMasteryAction(){
        $playerCardId = (int)$this->post('player_card_id', 0);
        if(empty($playerCardId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_CardMastery')->cardMastery($playerCardId);
        $this->response($result);
    }

    /**
     * [cardMasteryLevelUpAction 专精升级]
     * @throws Exception
     * @Time: 2026/5/21   19:51
     */
    public function cardMasteryLevelUpAction(){
        $playerCardId = (int)$this->post('player_card_id', 0);
        $attr = $this->post('attr', '');
        $level = (int)$this->post('level', 1);
        if($level != 5){
            $level = 1;
        }
        if(empty($playerCardId) || empty($attr)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_CardMastery')->cardMasteryLevelUp($playerCardId, $attr, $level);
        $this->response($result);
    }

    /**
     * [unsetCardMasteryAction 专精重置等级]
     * @Time: 2026/5/22   16:34
     */
    public function resetCardMasteryAction(){
        $playerCardId = (int)$this->post('player_card_id', 0);
        if(empty($playerCardId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_CardMastery')->resetCardMastery($playerCardId);
        $this->response($result);
    }

    /*
     * 重置球员展示即将消耗/获得
     */
    public function showResetCardAction(){
        $playerCardId = (int)$this->post('player_card_id', 0);
        if(empty($playerCardId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Cards')->showResetCard($playerCardId);
        $this->response($result);
    }

    /*
     * 重置球员
     * 包含养成
     */
    public function resetCardAction(){
        $playerCardId = (int)$this->post('player_card_id', 0);
        if(empty($playerCardId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Cards')->resetCard($playerCardId);
        $this->response($result);
    }
}
