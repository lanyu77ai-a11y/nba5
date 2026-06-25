<?php
/**
 * Copyright (c) 2024,大事科技
 * 文件名称:Starhuddle.php
 * 摘    要: 球星抱团控制器
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2024/5/27
 */
class StarhuddleController extends Parent_Controller_UserCommon {
    /** @var Model_User_StarHuddle */
    private $_model;

    public function init() {
        parent::init();
        $this->_model = M("User_StarHuddle");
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
     * @desc 开启球星抱团
     * @throws Exception
     */
    public function openAction(){
        $result = $this->_model->open();
        $this->response($result);
    }

    /**
     * @desc 保存结果
     * @throws Exception
     */
    public function saveResultAction(){
        $score      = (int)$this->post('score', 0);
        $cardResult = $this->post('card_result', '');

        if ($score >= 9999999) {
            E(Constant_Status::PARAM_ERROR);
        }

        if(empty($cardResult)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $cardResult = json_decode($cardResult, true);
        if(empty($cardResult) || !is_array($cardResult)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->saveResult($score, $cardResult);
        $this->response($result);
    }

    /**
     * @desc 领取积分奖励
     * @throws Exception
     */
    public function gainScoreRewardAction(){
        $scoreRewardId = $this->post("score_reward_id");
        if (empty($scoreRewardId) || !tt_is_int($scoreRewardId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->gainScoreReward($scoreRewardId);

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