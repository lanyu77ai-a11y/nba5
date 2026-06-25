<?php

class ActivitypumpingController extends Parent_Controller_UserCommon {
    private $model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->model = M("User_ActivityPumping");
    }

    /**
     * [getRedAction 红点]
     * @Author: Lvzhaoxing
     * @Time: 2024/9/23   15:40
     */
    public function getRedAction(){
        $activityId = $this->post('activity_id', 0);
        $result = $this->model->getRed($activityId);
        $this->response($result);
    }

    /**
     * [pumpingAction 欧气十连抽主页面]
     * @Time: 2024/9/19   17:27
     */
    public function pumpingIndexAction(){
        $activityId = $this->post('activity_id', 0);
        if (!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->model->index($activityId);
        $this->response($result);
    }

    /**
     * [pumpingAction 欧气抽]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/9/20   13:52
     */
    public function pumpingAction(){
        $activityId = (int)$this->post('activity_id', 0);
        $drawNum = (int)$this->post('draw_num', 1);
        if (empty($activityId) || empty($drawNum)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->model->pumping($activityId, $drawNum);
        $this->response($result);
    }

    /**
     * [pumpingRankListAction 欧气抽榜单]
     * @Author: Lvzhaoxing
     * @Time: 2024/9/20   13:56
     */
    public function pumpingRankListAction(){
        $activityId = (int)$this->post('activity_id', 0);
        $type = (int)$this->post('type', 1);
        if (empty($activityId) || !in_array($type, [46,47,48])) {//最大抽，最小抽，总抽
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->model->pumpingRankList($activityId, $type);
        $this->response($result);
    }


    /**
     * [getPointsRewardAction 成就列表]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/9/21   13:36
     */
    public function getPointsRewardAction(){
        $activityId = (int)$this->post('activity_id', 0);
        if (empty($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->model->getPointsReward($activityId);
        $this->response($result);
    }

    /**
     * [receivePointsRewardAction 领取成就奖励]
     * @Author: Lvzhaoxing
     * @Time: 2024/9/21   13:51
     */
    public function receivePointsRewardAction(){
        $activityId = (int)$this->post('activity_id', 0);
        $pointsRewardId = (int)$this->post('id', 0);
        if (empty($activityId) || empty($pointsRewardId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->model->receivePointsReward($activityId, $pointsRewardId);
        $this->response($result);
    }

    /**
     * [buyTicketAction 购买券]
     * @Author: Lvzhaoxing
     * @Time: 2024/9/24   17:59
     */
    public function buyTicketAction(){
        $activityId = (int)$this->post('activity_id', 0);
        $num = (int)$this->post('num', 0);
        if (empty($activityId) || empty($num) || $num>10000) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->model->buyTicket($activityId, $num);
        $this->response($result);
    }
}