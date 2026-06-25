<?php

/**
 * 投篮训练活动
 * Class ActivityshootingController
 */
class ActivityshootingController extends Parent_Controller_UserCommon {
    /** @var Model_User_ActivityShootingTraining $model */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_ActivityShootingTraining");
    }


    /**
     * 植树活动首页
     * @return void
     * @throws Exception
     */
    public function indexAction() {
        $activityId = $this->get('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->index($activityId);
        $this->response($result);
    }

    /**
     * 选择植树奖励
     * @return void
     * @throws Exception
     */
    public function selectRewardAction() {
        $activityId = (int)$this->post('activity_id');
        $rewardDetailId = (int)$this->post('reward_detail_id');
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($rewardDetailId) || !tt_is_int($rewardDetailId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->selectReward($activityId, $rewardDetailId);
        $this->response($result);
    }

    /**
     * 领取每日灌溉次数奖励
     * @return void
     * @throws Exception
     */
    public function receiveDayPumpRewardAction() {
        $activityId = (int)$this->post('activity_id');
        $times = (int)$this->post('times');
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($times) || !tt_is_int($times) || $times <= 0){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->receiveDayPumpReward($activityId, $times);
        $this->response($result);
    }

    /**
     * 签到获得福气值
     * @return void
     * @throws Exception
     */
    public function signAction() {
        $activityId = (int)$this->post('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->sign($activityId);
        $this->response($result);
    }

    /**
     * 灌溉
     * @return void
     * @throws Exception
     */
    public function pumpAction() {
        $activityId = (int)$this->post('activity_id');
        $times = (int)$this->post('times');
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($times) || !tt_is_int($times) || $times <= 0){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->pump($activityId, $times);
        $this->response($result);
    }

    /**
     * 领取等级奖励
     * @return void
     * @throws Exception
     */
    public function receiveLevelRewardAction() {
        $activityId = (int)$this->post('activity_id');
        $level = (int)$this->post('level');
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($level) || !tt_is_int($level)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->receiveLevelReward($activityId, $level);
        $this->response($result);
    }

    /**
     * 领取目标奖励
     * @return void
     */
    public function receiveFinalRewardAction() {
        $activityId = (int)$this->post('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->receiveFinalReward($activityId);
        $this->response($result);
    }

    /**
     * 获取榜单
     * @throws Exception
     */
    public function getRankRewardListAction() {
        $activityId = (int)$this->get('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getRankRewardList($activityId);
        $this->response($result);
    }

    /**
     * 获取活动detailList
     * @throws Exception
     */
    public function getActivityDetailListAction() {
        $activityId = (int)$this->get('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getActivityDetailList($activityId);
        $this->response($result);
    }
}
