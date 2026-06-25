<?php

class ActivitytreasureController extends Parent_Controller_UserCommon {
    /** @var Model_User_ActivityTreasure $model */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_ActivityTreasure");
    }

    /**
     * @desc 宝藏活动首页
     * @throws Exception
     */
    public function getTreasureIndexAction(){
        $activityId = $this->get('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getTreasureIndex($activityId);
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
     * @throws Exception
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
     * @desc 投掷骰子
     * @throws Exception
     */
    public function guessTreasureAction(){
        $activityId = $this->post('activity_id');
        $num = $this->post('num', 1);
        $appoint = (int)$this->post('appoint', 0);
        if(empty($activityId) || !tt_is_int($activityId) || empty($num) || !tt_is_int($num)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->guessTreasure($activityId, $num, $appoint);
        $this->response($result);
    }

    /**
     * 礼包砍价
     * @return void
     * @throws Exception
     */
    public function giftBargainDownAction() {
        $activityId = $this->post('activity_id');
        $times = $this->post('times');
        if(empty($activityId) || !tt_is_int($activityId) || empty($times) || !tt_is_int($times)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->giftBargainDown($activityId, $times);
        $this->response($result);
    }

    /**
     * @desc 购买礼包
     * @throws Exception
     */
    public function buyTreasureGiftAction(){
        $activityId = $this->post('activity_id');
        $times = $this->post('times');
        if(empty($activityId) || !tt_is_int($activityId) || empty($times) || !tt_is_int($times)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->buyTreasureGift($activityId, $times);
        $this->response($result);
    }

    /**
     * @desc 购买挑战次数
     * @throws Exception
     */
    public function buyTreasureShopAction(){
        $activityId = $this->post('activity_id');
        $times = $this->post('times');
        $shopId = $this->post('shop_id');
        $num = $this->post('num');
        if(empty($activityId) || !tt_is_int($activityId) || empty($times) || !tt_is_int($times) || empty($shopId) || !tt_is_int($shopId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->buyTreasureShop($activityId, $times, $shopId, $num);

        $this->response($result);
    }

    /**
     * 排行榜
     * @return void
     * @throws Exception
     */
    public function getRankRewardListAction(){
        $activityId = $this->get('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getRankRewardList($activityId);
        $this->response($result);
    }

    /**
     * 所有礼包列表
     * @return void
     * @throws Exception
     */
    public function getAllGiftListAction() {
        $activityId = $this->get('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getAllGiftList($activityId);
        $this->response($result);
    }

    /**
     * 获取所有商店列表
     * @return void
     * @throws Exception
     */
    public function getAllShopListAction() {
        $activityId = $this->get('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getAllShopList($activityId);
        $this->response($result);
    }
}