<?php

/**
 * @Notes:娃娃机
 * @Interface ActivitydollController
 * @author: Lvzhaoxing
 * @Time: 2024/6/20   17:04
 */
class ActivitydollController extends Parent_Controller_UserCommon {
    /** @var Model_User_ActivityDoll $model */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_ActivityDoll");
    }

    /**
     * [indexAction 主页]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/6/20   17:05
     */
    public function indexAction() {
        $activityId = $this->post('activity_id', 0);
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->index($activityId);
        $this->response($result);
    }

    /**
     * [dollIndexAction 娃娃机主页]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/6/20   17:05
     */
    public function dollIndexAction() {
        $activityId = $this->post('activity_id', 0);
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->dollIndex($activityId);
        $this->response($result);
    }

    /**
     * [drawAction 抓娃娃机]
     * @param $activityId
     * @Author: Lvzhaoxing
     * @Time: 2024/6/20   17:48
     */
    public function drawAction(){
        $activityId = $this->post('activity_id', 0);
        $num = $this->post('num', 1);
        if(empty($activityId) || !tt_is_int($activityId) || empty($num) || !tt_is_int($num)){
            E(Constant_Status::PARAM_ERROR);
        }
        if($num >10 || $num<=0){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->draw($activityId, $num);
        $this->response($result);
    }


    /**
     * [goldenEggsIndexAction 砸金蛋主页]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/6/21   13:12
     */
    public function goldenEggsIndexAction(){
        $activityId = $this->post('activity_id', 0);
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->goldenEggsIndex($activityId);
        $this->response($result);
    }

    /**
     * [crushGoldenEggsAction 砸金蛋事件]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/6/21   13:19
     */
    public function crushGoldenEggsAction(){
        $activityId = $this->post('activity_id', 0);
        $num = $this->post('num', 1);
        if(empty($activityId) || !tt_is_int($activityId) || empty($num) || !tt_is_int($num)){
            E(Constant_Status::PARAM_ERROR);
        }
        if($num >10 || $num<=0){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->crushGoldenEggs($activityId, $num);
        $this->response($result);
    }

    /**
     * [resetEggsAction 重置砸金蛋奖励]
     * @Author: Lvzhaoxing
     * @Time: 2024/6/21   17:49
     */
    public function resetEggsAction(){
        $activityId = $this->post('activity_id', 0);
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->resetEggs($activityId);
        $this->response($result);
    }
}
