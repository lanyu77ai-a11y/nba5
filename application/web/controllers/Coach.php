<?php

/**
 * Copyright (c) 2024,大事科技
 * 文件名称:CoachController.php
 * 摘    要: 教练控制器
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2024/7/4
 */
class CoachController extends Parent_Controller_UserCommon {
    /** @var Model_User_CoachCards $model */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_CoachCards");
    }

    /**
     * @desc 教练卡牌升级
     * @throws Exception
     */
    public function coachUpgradeAction() {
        $mainCardsId =  $this->post('main_cards_id');
        $stuffCardIds = $this->post('stuff_card_ids');
        $stuffPieceIds = $this->post('stuff_piece_ids');
        $stuffItemIds = $this->post('stuff_item_ids');
        if(empty($mainCardsId) || !tt_is_int($mainCardsId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result =$this->_model->coachUpgrade($mainCardsId, $stuffCardIds, $stuffPieceIds, $stuffItemIds);
        $this->response($result);
    }

    /**
     * 教练卡库扩展信息
     */
    public function getCoachCardLimitInfoAction(){
        $result =$this->_model->getCoachCardLimitInfo();
        $this->response($result);
    }

    /**
     * 玩家教练卡库扩容
     */
    public function addCoachCardLimitAction() {
        $userCardLimit = (int)$this->post("user_card_limit");
        $result = $this->_model->addCoachCardLimit($userCardLimit);
        $this->response($result);
    }




    /**
     * @desc 教练卡牌回收
     * @throws Exception
     */
    public function tradeCoachCardAction() {
        $cardIds =  $this->post('card_ids');
        $isCostGod = $this->post('is_cost_god', 0);
        if(empty($cardIds) || !is_array($cardIds)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result =$this->_model->tradeCoachCard($cardIds, $isCostGod);
        $this->response($result);
    }




    /**
     * 获取教练同球员卡牌列表
     * @throws Exception
     */
    public function getCardMemberListAction(){
        $cardMemberId = $this->post('card_member_id');
        $quality = $this->post('quality', 0);
        if(empty($cardMemberId) || !tt_is_int($cardMemberId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getCoachCardMemberList($cardMemberId, $quality);
        $this->response($result);
    }

    /**
     * 教练卡牌等级传授
     * @throws Exception
     */
    public function coachImpartAction(){
        $playerCardId = $this->post('main_cards_id');
        $waitCardsId = (int)$this->post('update_cards_id', 0);
        if(empty($playerCardId) || !tt_is_int($playerCardId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($waitCardsId) || !tt_is_int($waitCardsId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->setCoachCardImpart($playerCardId, $waitCardsId);
        $this->response($result);
    }

    /**
     * 教练同card_member_id卡牌数据继承
     * @throws Exception
     */
    public function coachInheritAction(){
        $playerCardId = $this->post('main_cards_id');
        $inheritCardsId = (int)$this->post('inherit_cards_id', 0);
        if(empty($playerCardId) || !tt_is_int($playerCardId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($inheritCardsId) || !tt_is_int($inheritCardsId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->setCoachCardInherit($playerCardId, $inheritCardsId);
        $this->response($result);
    }

    /**
     * 教练同card_member_id卡牌继承预览
     * @throws Exception
     */
    public function previewCoachInheritAction(){
        $playerCardId = $this->post('main_cards_id');
        $inheritCardsId = (int)$this->post('inherit_cards_id', 0);
        if(empty($playerCardId) || !tt_is_int($playerCardId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($inheritCardsId) || !tt_is_int($inheritCardsId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->previewCoachInherit($playerCardId, $inheritCardsId);
        $this->response($result);
    }

    /**
     * 教练卡牌加锁
     */
    public function coachCardLockAction(){
        $cardsId = (int)$this->post('cards_id');
        $isAll =  (int)$this->post('is_all',0);
        if(empty($cardsId) || !tt_is_int($cardsId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->coachCardLock($cardsId, 1, $isAll);
        $this->response($result);
    }

    /**
     *  教练卡牌解锁
     */
    public function coachCardUnLockAction(){
        $cardsId = (int)$this->post('cards_id');
        $isAll =  (int)$this->post('is_all',0);
        if(empty($cardsId) || !tt_is_int($cardsId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->coachCardLock($cardsId, 0, $isAll);
        $this->response($result);
    }

    /**
     * @desc 卡牌升星
     * @throws Exception
     */
    public function setStarAction() {
        $mainCardsId =  $this->post('main_cards_id');
        $stuffCardIds = $this->post('stuff_card_ids');
        $stuffPieceIds = $this->post('stuff_piece_ids');
        if(empty($mainCardsId) || !tt_is_int($mainCardsId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->setStar($mainCardsId, $stuffCardIds, $stuffPieceIds);
        $this->response($result);
    }

    /**
     * 教练进修升级
     * @return void
     * @throws Exception
     */
    public function upgradeCoachFurtherAction() {
        $mainCardsId =  $this->post('main_cards_id');
        $furtherDetailId =  $this->post('further_detail_id');
        $stuffCardIds = $this->post('stuff_card_ids');
        $stuffPieceIds = $this->post('stuff_piece_ids');
        if(empty($mainCardsId) || !tt_is_int($mainCardsId) || empty($furtherDetailId) || !tt_is_int($furtherDetailId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->upgradeCoachFurther($mainCardsId, $furtherDetailId, $stuffCardIds, $stuffPieceIds);
        $this->response($result);
    }

    /**
     * 重置单个阶段进修
     * @param $playerCardsId
     * @param $coachFurtherId
     * @return void
     * @throws Exception
     */
    public function resetCoachFurtherAction() {
        $mainCardsId =  $this->post('main_cards_id');
        $furtherId =  $this->post('further_id');
        if(empty($mainCardsId) || !tt_is_int($mainCardsId) || empty($furtherId) || !tt_is_int($furtherId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->resetCoachFurther($mainCardsId, $furtherId);
        $this->response($result);
    }

    /**
     * 进修重置之后加点
     * @return void
     * @throws Exception
     */
    public function addCoachFurtherlevelAction() {
        $mainCardsId =  $this->post('main_cards_id');
        $furtherId =  $this->post('further_id');
        $furtherDetailIds =  $this->post('further_detail_ids');
        if(empty($mainCardsId) || !tt_is_int($mainCardsId) || empty($furtherId) || !tt_is_int($furtherId)){
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($furtherDetailIds) || !is_array($furtherDetailIds)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->addCoachFurtherlevel($mainCardsId, $furtherId, $furtherDetailIds);
        $this->response($result);
    }

    /**
     * 教练生涯数据
     */
    public function careerDataAction() {
        $cardsId = (int)$this->get('cards_id', 0);
        if (!tt_is_int($cardsId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->careerData($cardsId);
        $this->response($result);
    }

    /**
     * @desc 解锁教练
     * @return void
     * @throws Exception
     */
    public function unlockPosAction(){
        $pos = (int)$this->post('pos', 0);
        if (!tt_is_int($pos)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M("User_CoachLineup")->unlockPos($pos);
        $this->response($result);
    }

    /**
     * 重置所有进修
     * @param $playerCardsId
     * @param $coachFurtherId
     * @return void
     * @throws Exception
     */
    public function resetCoachAllFurtherAction() {
        $mainCardsId =  $this->post('main_cards_id');
        if(empty($mainCardsId) || !tt_is_int($mainCardsId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->resetCoachAllFurther($mainCardsId);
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

}