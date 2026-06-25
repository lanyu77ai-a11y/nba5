<?php
/**
 * Copyright (c) 2019,大事科技
 * 文件名称:Starcareer.php
 * 摘    要: 球星生涯控制器
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2019/11/18
 */
class StarcareerController extends Parent_Controller_UserCommon {
    /** @var Model_User_StarCareer */
    private $_model;
    public function init() {
        parent::init();
        $this->_model = M("User_StarCareer");

        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_STAR_CAREER)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
    }

    /**
     * 获得球员生涯列表
     */
    public function getListAction() {
        $pageCount = 10000;
        $this->response($this->_model->getList($pageCount, 0));
    }

    /**
     * @desc 购买生涯券
     * @throws Exception
     */
    public function buyTicketAction() {
        $num = $this->post('num');
        if (empty($num) || !tt_is_int($num)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->buyTicket($num);
        $this->response($result);
    }

    /**
     * @desc 球星生涯详情
     * $career_member_id int  球员生涯信息的id(solid_star_career_member的主键ID)
     * @throws Exception
     */
    public function getDetailAction(){
        //球员ID
        $cardMemberId = $this->get('card_member_id');
        if (empty($cardMemberId) || !tt_is_int($cardMemberId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $stageLevel = (int)$this->get('stage_level', 0);

        $result = $this->_model->getDetail($cardMemberId, $stageLevel);
        $this->response($result);
    }

    /**
     * @desc 晋级详情
     * $career_member_id int  球员生涯信息的id(solid_star_career_member的主键ID)
     * @throws Exception
     */
    public function upgradeDetailAction(){
        //球员ID
        $cardMemberId = $this->get('card_member_id');
        if (empty($cardMemberId) || !tt_is_int($cardMemberId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getUpgradeDetail($cardMemberId);
        $this->response($result);
    }

    /**
     * @desc 执行晋级
     * @throws Exception
     */
    public function upgradeAction(){
        //球员ID
        $cardMemberId = $this->post('card_member_id');
        if (empty($cardMemberId) || !tt_is_int($cardMemberId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $stuffCardIds = $this->post('stuff_card_ids');
        $stuffPieceIds = $this->post('stuff_piece_ids');

        $result = $this->_model->upgrade($cardMemberId, $stuffCardIds, $stuffPieceIds);

        $this->response($result);
    }

    /**
     * 扫荡
     */
    public function sweepAction() {
        //球员ID
        $cardMemberId = $this->post('card_member_id');
        $isBatch = (int)$this->post('is_batch', 0);
        if (empty($cardMemberId) || !tt_is_int($cardMemberId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->sweep($cardMemberId, $isBatch);
        $this->response($result);
    }

    /**
     * @desc 关卡信息
     */
    public function stageInfoAction() {
        //球员ID
        $cardMemberId = $this->get('card_member_id');
        if (empty($cardMemberId) || !tt_is_int($cardMemberId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getStageInfo($cardMemberId);

        $this->response($result);
    }
}