<?php

/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Activitystage.php
 * 摘    要: 活动关卡控制器
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/12/7
 */
class ActivitystageController extends Parent_Controller_UserCommon {
    /** @var Model_User_ActivityStage $model */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_ActivityStage");
    }

    /**
     * @desc 获取活动关卡主页信息
     * @throws Exception
     */
    public function getIndexInfoAction(){
        $activityId = $this->get('activity_id');
        $type = (int)$this->get('type', 0);
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getIndexInfo($activityId, $type);
        $this->response($result);
    }

    /**
     * @desc 获取活动关卡信息
     * @throws Exception
     */
    public function getStageInfoAction(){
        $stageId = $this->get('stage_id');
        if(empty($stageId) || !tt_is_int($stageId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getStageInfo($stageId);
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
     * @desc 关卡战斗
     * @throws Exception
     */
    public function stageFightAction(){
        $stageId = $this->post('stage_id');
        if(empty($stageId) || !tt_is_int($stageId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->stageFight($stageId);
        $this->response($result);
    }

    /**
     * @desc 关卡扫荡
     * @throws Exception
     */
    public function stageSweepAction(){
        $stageId = $this->post('stage_id');
        $num = $this->post('num', 1);
        if(empty($stageId) || !tt_is_int($stageId) || empty($num) || !tt_is_int($num)) {
            E(Constant_Status::PARAM_ERROR);
        }

        if (!in_array($num, array(1,10))){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->stageSweep($stageId, $num);
        $this->response($result);
    }

    /**
     * @desc 购买挑战次数
     * @throws Exception
     */
    public function buyChallengeNumAction(){
        $activityId = $this->post('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $num = $this->post('num', 1);
        if(empty($num) || !tt_is_int($num)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->buyChallengeNum($activityId, $num);

        $this->response($result);
    }

    /**
     * 闯关活动等级奖励列表
     * @throws Exception
     */
    public function getActivityStageLevelListAction() {
        $activityId = $this->get("activity_id");
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getActivityStageLevelList($activityId);
        $this->response($result);
    }

    /**
     * 领取活动闯关等级奖励
     * @throws Exception
     */
    public function receiveActivityStageLevelRewardAction() {
        $activityId = $this->post("activity_id");
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->receiveActivityStageLevelReward($activityId);
        $this->response($result);
    }

    /**
     * 购买特别通行证
     * @throws Exception
     */
    public function buyActivityStageAdvanceRewardAction(){
        $activityId = $this->post("activity_id");
        $type = (int)$this->post("type", 1);
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $extra = array(
            'channel' => $this->post("channel", ''),
            'mode' => $this->post("mode", ''),
            'uri' => $this->post("redirect_web_uri", ''),
            'platform' => $this->post('platform', ''),
            'tx_extra' => $this->post('extra', ''),
        );

        $result = $this->_model->buyActivityStageAdvanceReward($activityId, $type, $extra);
        $this->response($result);
    }
}