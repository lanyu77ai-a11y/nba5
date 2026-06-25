<?php

/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Footprint.php
 * 摘    要: 足迹控制器
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/5/27
 */
class FootprintController extends Parent_Controller_UserCommon {
    /** @var Model_User_Footprint $model */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_Footprint");
    }

    /**
     * @desc 首页
     * @return void
     */
    public function indexAction() {
        $gameType = (int)$this->get("game_type", 1);

        $result = $this->_model->getIndexInfo($gameType);

        $this->response($result);
    }

    /**
     * @desc 领取任务奖励
     * @throws Exception
     */
    public function gainTaskRewardAction(){
        $taskId = $this->post("task_id");
        if (empty($taskId) || !tt_is_int($taskId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->gainTaskReward($taskId);

        $this->response($result);
    }

    /**
     * @desc 解锁任务
     * @throws Exception
     */
    public function unlockTaskAction(){
        $taskId = $this->post("task_id");
        if (empty($taskId) || !tt_is_int($taskId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->unlockTask($taskId);

        $this->response($result);
    }

    /**
     * @desc 获取奖杯任务列表
     * @throws Exception
     */
    public function getCupTaskListAction(){
        $gameType = (int)$this->get("game_type", 1);

        $result = $this->_model->getCupTaskList($gameType);
        $this->response($result);
    }

    /**
     * @desc 领取奖杯任务奖励
     * @throws Exception
     */
    public function gainCupTaskRewardAction(){
        $taskId = $this->post("cup_task_id");
        if (empty($taskId) || !tt_is_int($taskId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->gainCupTaskReward($taskId);

        $this->response($result);
    }

    /**
     * @desc 获取足迹排行榜
     * @throws Exception
     */
    public function getRankListAction(){
        $offset = 0;
        $limit = 100;
        $gameType = (int)$this->get("game_type", 1);

        $result = $this->_model->getRankList($gameType, $offset, $limit);

        $this->response($result);
    }

    /**
     * @desc 足迹通知已读
     * @throws Exception
     */
    public function readNotifyAction(){
        $id = $this->post("id");
        if (empty($id)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->readNotify($id);
        $this->response($result);
    }

    /**
     * @desc 保留战报
     * @return void
     * @throws Exception
     */
    public function reserveReportAction(){
        $taskId = $this->post("task_id");
        if (empty($taskId) || !tt_is_int($taskId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->reserveReport($taskId);
        $this->response($result);
    }
}