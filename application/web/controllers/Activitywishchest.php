<?php
class ActivitywishchestController extends Parent_Controller_UserCommon {
    private $_model;
    public function init() {
        parent::init();
        $this->_model = M("User_ActivityWishChest");
    }

    /**
     * @desc 首页
     */
    public function getHomeAction(){
        $activityId = $this->get('activity_id', 0);
        if (empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getHome($activityId);
        $this->response($result);
    }

    /**
     * @desc 获取父分类
     */
    public function getParentCategoryAction(){
        $activityId = $this->get('activity_id', 0);
        if (empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $type = $this->get('type', 1);
        if (empty($type) || !tt_is_int($type)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getParentCategory($activityId, $type);
        $this->response($result);
    }

    /**
     * @desc 获取子分类
     */
    public function getChildCategoryAction(){
        $activityId = $this->get('activity_id', 0);
        if (empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $parentCategoryId = $this->get('parent_category_id', 1);
        if (empty($parentCategoryId) || !tt_is_int($parentCategoryId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getChildCategory($activityId, $parentCategoryId);
        $this->response($result);
    }

    /**
     * @desc 获取奖励
     */
    public function getRewardListAction(){
        $activityId = $this->get('activity_id', 0);
        if (empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $categoryId = $this->get('category_id', 1);
        if (empty($categoryId) || !tt_is_int($categoryId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getRewardList($activityId, $categoryId);
        $this->response($result);
    }

    /**
     * @desc 保存选择的奖励
     */
    public function saveSelectRewardAction(){
        $activityId = $this->post('activity_id', 0);
        if (empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $ids = $this->post("ids", '');
        if(empty($ids) || !is_array($ids)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->saveSelectReward($activityId, $ids);
        $this->response($result);
    }

    /**
     * @desc 抽宝箱
     */
    public function guessAction(){
        $activityId = $this->post('activity_id', 0);
        if (empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $isTen = (int)$this->post("is_ten", 0);
        $result = $this->_model->guess($activityId, $isTen);
        $this->response($result);
    }
}