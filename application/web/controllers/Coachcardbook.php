<?php

/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Coachcardbook.php
 * 摘    要: 教练卡册控制器
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2026/06/12
 *
 * 变更记录：
 *   2.1.6 教练卡册暂不开放，由 Model 层统一拦截
 */
class CoachcardbookController extends Parent_Controller_UserCommon {
    /** @var Model_User_CoachCardBook $model */
    private $_model;

    /**
     * 初始化函数
     */
    public function init() {
        parent::init();
        $this->_model = M("User_CoachCardBook");
    }

    /**
     * @desc 获取卡册列表
     */
    public function getCardBookListAction() {
        $type = (int)$this->get("type");
        $result = $this->_model->getCardBookList($type);
        $this->response($result);
    }

    /**
     * @desc 获取卡册球员列表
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
     */
    public function oneKeyMemberRewardAction(){
        $cardBookId = $this->post("card_book_id");
        if (empty($cardBookId) || !tt_is_int($cardBookId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->oneKeyMemberReward($cardBookId);
        $this->response($result);
    }

    /**
     * @desc 获取等级奖励列表
     */
    public function getLevelRewardListAction() {
        $result = $this->_model->getLevelRewardList();
        $this->response($result);
    }

    /**
     * @desc 领取等级奖励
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
     * @desc 一键领取等级奖励
     */
    public function oneKeyLevelRewardAction(){
        $result = $this->_model->oneKeyLevelReward();
        $this->response($result);
    }

    /**
     * @desc 获取卡册任务列表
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
