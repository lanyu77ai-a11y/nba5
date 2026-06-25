<?php

class ActivitythreepointController extends Parent_Controller_UserCommon {
    /** @var Model_User_ActivityThreePoint $model */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_ActivityThreePoint");
    }

    /**
     * @desc 三分大赛首页
     * @throws Exception
     */
    public function getActivityThreePointAction(){
        $activityId = $this->get('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getActivityThreePoint($activityId);
        $this->response($result);
    }

    /**
     * 三分大赛
     */
    public function getPlayerThreePointDetailAction() {
        $activityId = (int)$this->get("activity_id");
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getPlayerThreePointDetail($activityId);
        $this->response($result);
    }

    /**
     * 获取新九宫格奖励信息
     */
    public function changePlayerThreePointRewardAction(){
        $activityId = (int)$this->post("activity_id");
        $type = (int)$this->post("type",1);
        $info = $this->post("pos_reward_info");
        if(empty($activityId) || !tt_is_int($activityId) || empty($info) || empty($type) || !tt_is_int($type)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->changePlayerThreePointReward($activityId, $info, $type);
        $this->response($result);
    }

    /**
     * 抽奖
     */
    public function setThreePointLotteryAction() {
        $activityId = (int)$this->post("activity_id");
        $pos = (int)$this->post("pos");
        $playerPos = (int)$this->post("player_pos");
        if(empty($activityId) || !tt_is_int($activityId) || empty($pos) || !tt_is_int($pos) || empty($playerPos) || !tt_is_int($playerPos)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->setThreePointLottery($activityId, $pos, $playerPos);
        $this->response($result);
    }

    /**
     * 领取进度奖励
     * @return void
     * @throws Exception
     */
    public function receivePressRewardAction() {
        $activityId = (int)$this->post("activity_id");
        $pointsId = (int)$this->post("points_id");
        if (empty($activityId) || !tt_is_int($activityId) || empty($pointsId) || !tt_is_int($pointsId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->receivePressReward($activityId, $pointsId);
        $this->response($result);
    }
}