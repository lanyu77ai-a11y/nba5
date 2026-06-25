<?php
/**
 * Copyright (c) 2024,大事科技
 * 文件名称:Fanbus.php
 * 摘    要: 球迷巴士控制器
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2024/8/1
 */
class FanbusController extends Parent_Controller_UserCommon {
    /** @var Model_User_FanBus */
    private $_model;

    public function init() {
        parent::init();
        $this->_model = M("User_FanBus");
    }

    /**
     * @desc 首页
     * @throws Exception
     */
    public function indexAction(){
        $result = $this->_model->index();
        $this->response($result);
    }

    /**
     * @desc 开启球迷巴士
     * @throws Exception
     */
    public function openAction(){
        $result = $this->_model->open();
        $this->response($result);
    }

    /**
     * @desc 获取游戏信息
     * @return void
     * @throws Exception
     */
    public function getInfoAction(){
        $result = $this->_model->getInfo();
        $this->response($result);
    }

    /**
     * @desc 保存结果
     * @throws Exception
     */
    public function saveResultAction(){
        $status = $this->post('status', 0);
        $map = $this->post('map', '');

        if(empty($map)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $map = json_decode($map, true);
        if(empty($map) || !is_array($map)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->saveResult($status, $map);
        $this->response($result);
    }

    /**
     * @desc 新增站台
     * @throws Exception
     */
    public function addPlatformAction(){
        $result = $this->_model->addPlatform();
        $this->response($result);
    }

    /**
     * @desc 直接发车
     * @throws Exception
     */
    public function departAction(){
        $result = $this->_model->depart();
        $this->response($result);
    }

    /**
     * @desc 获取成就列表
     * @throws Exception
     */
    public function getTaskListAction(){
        $result = $this->_model->getTaskList();
        $this->response($result);
    }

    /**
     * @desc 领取成就奖励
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
     * @desc 获取排行榜
     * @throws Exception
     */
    public function getRankListAction() {
        $result = $this->_model->getRankList();
        $this->response($result);
    }

    /**
     * @desc 排行榜奖励
     * @throws Exception
     */
    public function getRankRewardListAction() {
        $result =  $this->_model->getRankRewardList();
        $this->response($result);
    }
}