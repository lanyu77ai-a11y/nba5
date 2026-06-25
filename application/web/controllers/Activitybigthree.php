<?php

class ActivitybigthreeController extends Parent_Controller_UserCommon {
    /** @var Model_User_ActivityBigThree $model */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_ActivityBigThree");
    }

    /**
     * @desc 宝藏活动首页
     * @throws Exception
     */
    public function getBigThreeIndexAction(){
        $activityId = $this->get('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getBigThreeIndex($activityId);
        $this->response($result);
    }

    /**
     * @desc 积分任务奖励列表
     * @throws Exception
     */
    public function getPointsRewardAction(){
        $activityId = $this->get('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getPointsReward($activityId);
        $this->response($result);
    }

    /**
     * @desc 领取任务奖励
     */
    public function receivePointsRewardAction(){
        $activityId = $this->post("activity_id");
        $pointsId = $this->post("points_id");
        if (empty($activityId) || !tt_is_int($activityId) || empty($pointsId) || !tt_is_int($pointsId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->receivePointsReward($activityId, $pointsId);

        $this->response($result);
    }

    /**
     * @desc 挑战
     */
    public function fightAction(){
        $activityId = $this->post('activity_id');
        $num = $this->post('num', 1);
        if(empty($activityId) || !tt_is_int($activityId) || empty($num) || !tt_is_int($num)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->fight($activityId, $num);
        $this->response($result);
    }

    /**
     * 排行榜
     */
    public function getRankRewardListAction(){
        $activityId = $this->get('activity_id');
        $offset = (int)$this->get('offset', 0);
        $limit = (int)$this->get('limit', 20);
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getRankRewardList($activityId, $offset, $limit);
        $this->response($result);
    }

    /**
     * 总排行榜
     */
    public function getTotalRankRewardListAction() {
        $activityId = $this->get('activity_id');
        $offset = (int)$this->get('offset', 0);
        $limit = (int)$this->get('limit', 20);
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getTotalRankRewardList($activityId, $offset, $limit);
        $this->response($result);
    }
}