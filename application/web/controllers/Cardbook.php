<?php

/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Cardbook.php
 * 摘    要: 卡册控制器 (2.1.6 重构版)
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2026/06/12
 *
 * 变更记录：
 *   2.1.6 新增：画廊模式、加成评分、钻石返还、宝箱
 *   2.1.6 废弃：等级奖励相关接口
 */
class CardbookController extends Parent_Controller_UserCommon {
    /** @var Model_User_CardBook $model */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_CardBook");
    }

    // ==================== 原有接口（已升级） ====================

    /**
     * @desc 获取卡册列表 (2.1.6 新增 category 分类参数)
     * @throws Exception
     */
    public function getCardBookListAction() {
        $category = (int)$this->get("category", 0);

        $result = $this->_model->getCardBookList($category);

        $this->response($result);
    }

    /**
     * @desc 获取卡册球员列表
     * @throws Exception
     */
    public function getCardBookMemberListAction() {
        $cardBookId = $this->get("card_book_id", 0);
        if (empty($cardBookId) || !tt_is_int($cardBookId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getCardBookMemberList($cardBookId);

        $this->response($result);
    }

    /**
     * @desc 领取卡册球员奖励
     * @throws Exception
     */
    public function gainCardBookMemberRewardAction(){
        $cardBookId = $this->post("card_book_id");
        $cardId     = $this->post("card_id");
        if (empty($cardBookId) || !tt_is_int($cardBookId) || empty($cardId) || !tt_is_int($cardId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->gainCardBookMemberReward($cardBookId, $cardId);

        $this->response($result);
    }

    /**
     * @desc 一键领取卡册球员奖励
     * @throws Exception
     */
    public function oneKeyMemberRewardAction(){
        $cardBookId = $this->post("card_book_id");
        if (empty($cardBookId) || !tt_is_int($cardBookId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->oneKeyMemberReward($cardBookId);

        $this->response($result);
    }

    // ==================== 2.1.6 新增接口 ====================

    /**
     * @desc 获取画廊模式球员列表
     * @throws Exception
     */
    public function getCardBookGalleryListAction(){
        $category = (int)$this->get("category", 0);
        if (!in_array($category, [Model_User_CardBook::TYPE_ACTIVE, Model_User_CardBook::TYPE_LEGEND])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $cardBookId = (int)$this->get("card_book_id", 0);

        $result = $this->_model->getCardBookGalleryList($category, $cardBookId);

        $this->response($result);
    }

    /**
     * @desc 获取图鉴加成信息
     * @throws Exception
     */
    public function getCardBookBuffInfoAction(){
        $result = $this->_model->getCardBookBuffInfo();

        $this->response($result);
    }

    /**
     * @desc 获取传奇钻石返还信息
     * @throws Exception
     */
    public function getDiamondReturnInfoAction(){
        $result = $this->_model->getDiamondReturnInfo();

        $this->response($result);
    }

    /**
     * @desc 领取传奇钻石返还
     * @throws Exception
     */
    public function gainDiamondReturnAction(){
        $result = $this->_model->gainDiamondReturn();

        $this->response($result);
    }

    /**
     * @desc 获取系列宝箱信息
     * @throws Exception
     */
    public function getChestInfoAction(){
        $cardBookId = $this->get("card_book_id", 0);
        if (empty($cardBookId) || !tt_is_int($cardBookId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getChestInfo($cardBookId);

        $this->response($result);
    }

    /**
     * @desc 领取系列宝箱奖励
     * @throws Exception
     */
    public function gainChestRewardAction(){
        $cardBookId = $this->post("card_book_id");
        if (empty($cardBookId) || !tt_is_int($cardBookId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->gainChestReward($cardBookId);

        $this->response($result);
    }

    // ==================== 2.1.6 废弃：等级奖励相关接口 ====================

    /**
     * @desc 获取等级奖励列表 (已废弃)
     * @throws Exception
     */
    public function getLevelRewardListAction() {
        $result = $this->_model->getLevelRewardList();
        $this->response($result);
    }

    /**
     * @desc 领取等级奖励 (已废弃)
     * @throws Exception
     */
    public function gainLevelRewardAction(){
        $level = $this->post("level");
        if (empty($level) || !tt_is_int($level)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->gainLevelReward($level);
        $this->response($result);
    }

    /**
     * @desc 一键领取等级奖励 (已废弃)
     * @throws Exception
     */
    public function oneKeyLevelRewardAction(){
        $result = $this->_model->oneKeyLevelReward();
        $this->response($result);
    }

    // ==================== 原有任务接口（不变） ====================

    /**
     * @desc 获取卡册任务列表
     * @throws Exception
     */
    public function getCardBookTaskListAction(){
        $cardBookId = $this->get("card_book_id", 0);
        if (empty($cardBookId) || !tt_is_int($cardBookId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getCardBookTaskList($cardBookId);
        $this->response($result);
    }

    /**
     * @desc 领取卡册任务奖励
     * @throws Exception
     */
    public function gainCardBookTaskRewardAction(){
        $taskId = $this->post("task_id");
        if (empty($taskId) || !tt_is_int($taskId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->gainCardBookTaskReward($taskId);

        $this->response($result);
    }

    /**
     * @desc 一键领取卡册任务奖励
     * @throws Exception
     */
    public function oneKeyTaskRewardAction(){
        $cardBookId = $this->post("card_book_id");
        if (empty($cardBookId) || !tt_is_int($cardBookId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->oneKeyTaskReward($cardBookId);

        $this->response($result);
    }
}
