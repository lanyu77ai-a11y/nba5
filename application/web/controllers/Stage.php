<?php

/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Stage.php
 * 摘    要: 关卡控制器
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/6/7
 */
class StageController extends Parent_Controller_UserCommon {
    /** @var Model_User_Stage $model */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_Stage");
    }

    /**
     * @desc 获取章节列表
     * @throws Exception
     */
    public function getChapterListAction(){
        $result = $this->_model->getChapterList();
        $this->response($result);
    }

    /**
     * @desc 获取章节信息
     * @throws Exception
     */
    public function getChapterInfoAction(){
        $chapterId = $this->get('chapter_id');
        if(empty($chapterId) || !tt_is_int($chapterId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getChapterInfo($chapterId);
        $this->response($result);
    }

    /**
     * @desc 获取关卡列表
     * @throws Exception
     */
    public function getStageListAction(){
        $chapterId = $this->get('chapter_id', 0);
        //允许为空
        if(!empty($chapterId) && !tt_is_int($chapterId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getStageList($chapterId);
        $this->response($result);
    }

    /**
     * @desc 获取关卡信息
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

    /*
     * 扫荡
     * 自动推算前一个关卡ID
     */
    public function sweepStageAction(){
        $result = $this->_model->sweepStage();
        $this->response($result);
    }

    /**
     * @desc 获取任务列表
     * @throws Exception
     */
    public function getTaskListAction(){
        $result = $this->_model->getTaskList();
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
     * @desc 一键领取任务奖励
     * @throws Exception
     */
    public function oneKeyTaskRewardAction(){
        $result = $this->_model->oneKeyTaskReward();

        $this->response($result);
    }

    /**
     * @desc 获取挂机信息
     * @throws Exception
     */
    public function getOnHookInfoAction(){
        $result = $this->_model->getOnHookInfo();

        $this->response($result);
    }

    /**
     * @desc 领取挂机奖励
     * @throws Exception
     */
    public function gainOnHookRewardAction(){
        $result = $this->_model->gainOnHookReward();

        $this->response($result);
    }

    /**
     * @desc 获取快速训练信息
     * @throws Exception
     */
    public function getFastTrainInfoAction(){
        $result = $this->_model->getFastTrainInfo();

        $this->response($result);
    }

    /**
     * @desc 领取快速训练奖励
     * @throws Exception
     */
    public function gainFastTrainRewardAction(){
        $result = $this->_model->gainFastTrainReward();

        $this->response($result);
    }

    /**
     * @desc 对比挂机奖励
     * @throws Exception
     */
    public function contrastOnHookRewardAction(){
        $result = $this->_model->contrastOnHookReward();

        $this->response($result);
    }

    /**
     * @desc 获取训练赛首页信息
     * @throws Exception
     */
    public function getTrainIndexInfoAction(){
        $result = $this->_model->getTrainIndexInfo();
        $this->response($result);
    }

    /**
     * @desc 获取训练赛关卡信息
     * @throws Exception
     */
    public function getTrainStageInfoAction(){
        $result = $this->_model->getTrainStageInfo();
        $this->response($result);
    }

    /**
     * @desc 训练赛关卡战斗
     * @throws Exception
     */
    public function trainStageFightAction(){
        $result = $this->_model->trainStageFight();
        $this->response($result);
    }

    /**
     * @desc 训练赛关卡碾压
     * @throws Exception
     */
    public function trainStageRollingAction(){
        $result = $this->_model->trainStageRolling();
        $this->response($result);
    }

    /**
     * @desc 训练赛等级扫荡
     * @throws Exception
     */
    public function trainStageSweepAction(){
        $num     = $this->post('num', 1);
        $type  = $this->post('type', 0);

        if(empty($num) || !tt_is_int($num) || empty($type) || !tt_is_int($type)) {
            E(Constant_Status::PARAM_ERROR);
        }

        if ($num > 10){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->trainStageSweep($num, $type);
        $this->response($result);
    }

    /**
     * @desc 获取训练赛任务列表
     * @throws Exception
     */
    public function getTrainStageTaskListAction(){
        $result = $this->_model->getTrainStageTaskList();
        $this->response($result);
    }

    /**
     * @desc 领取训练赛任务奖励
     * @throws Exception
     */
    public function gainTrainStageTaskRewardAction(){
        $taskId = $this->post("task_id");
        if (empty($taskId) || !tt_is_int($taskId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->gainTrainStageTaskReward($taskId);

        $this->response($result);
    }

    /**
     * @desc 一键领取训练赛任务奖励
     * @throws Exception
     */
    public function oneKeyTrainStageTaskRewardAction(){
        $result = $this->_model->oneKeyTrainStageTaskReward();

        $this->response($result);
    }

    /**
     * @desc 获取训练赛升级信息
     * @throws Exception
     */
    public function getStageUpgradeInfoAction(){
        $result = $this->_model->getStageUpgradeInfo();
        $this->response($result);
    }

    /**
     * @desc 训练赛升级
     * @throws Exception
     */
    public function trainStageUpgradeAction(){
        $result = $this->_model->trainStageUpgrade();
        $this->response($result);
    }

    /**
     * @desc 购买训练赛精力
     * @throws Exception
     */
    public function buyStageTrainEnergyAction(){
        $num = $this->post('num', 1);
        if(empty($num) || !tt_is_int($num)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->buyStageTrainEnergy($num);
        $this->response($result);
    }

    /**
     * @desc 获取征程训练赛宝箱
     * @throws Exception
     */
    public function getStageTrainItemListAction(){
        $result = $this->_model->getStageTrainItemList();
        $this->response($result);
    }

    /**
     * @desc 领取训练赛宝箱任务奖励
     * @throws Exception
     */
    public function gainTrainStageTaskBoxRewardAction(){

        $result = $this->_model->gainTrainStageTaskBoxReward();

        $this->response($result);
    }
}