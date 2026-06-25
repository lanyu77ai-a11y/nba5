<?php

/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Achievement.php
 * 摘    要: 成就控制器
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/5/27
 */
class AchievementController extends Parent_Controller_UserCommon {
    /** @var Model_User_Achievement $model */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_Achievement");
    }


    /**
     * @desc 获取玩家成就等级列表
     * @throws Exception
     */
    public function getPlayerLevelListAction() {

        $result = $this->_model->getPlayerLevelList();

        $this->response($result);
    }

    /**
     * @desc 获取玩家成就列表(根据类型)
     * @throws Exception
     */
    public function getAchievementListAction() {
        $type = $this->get("type");
        $hasLevel = $this->get("has_level");
        if (empty($type) || !tt_is_int($type)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getAchievementList($type, $hasLevel);

        $this->response($result);
    }

    /**
     * @desc 领取等级奖励
     * @throws Exception
     */
    public function gainLevelRewardAction(){
        $type = $this->post("type");
        if (empty($type) || !tt_is_int($type)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->gainLevelReward($type);

        $this->response($result);
    }

    /**
     * @desc 领取成就任务奖励
     * @throws Exception
     */
    public function gainAchievementTaskRewardAction(){
        $achievementTaskId = $this->post("achievement_task_id");
        if (empty($achievementTaskId) || !tt_is_int($achievementTaskId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->gainAchievementTaskReward($achievementTaskId);

        $this->response($result);
    }

    /**
     * @desc 一键领取成就任务奖励
     * @throws Exception
     */
    public function oneKeyTaskRewardAction(){
        $type = $this->post("type");
        if (empty($type) || !tt_is_int($type)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->oneKeyTaskReward($type);

        $this->response($result);
    }
}