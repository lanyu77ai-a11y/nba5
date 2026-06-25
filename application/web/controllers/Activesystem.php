<?php

class ActivesystemController extends Parent_Controller_UserCommon {

    /** @var Model_User_ActiveSystem $model */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_ActiveSystem");
    }

    /**
     * 首页
     */
    public function indexAction() {
        $type = (int) $this->get('type', 1);
        $result = $this->_model->index($type);
        $this->response($result);
    }

    /**
     * 刷新课程任务
     * @throws Exception
     */
    public function freshPlayerTaskAction() {
        $taskId = (int) $this->post('id', 0);
        if(empty($taskId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->freshPlayerTask($taskId);
        $this->response($result);
    }

    /**
     * @desc 完成任务
     * @throws Exception
     */
    public function finishTaskAction() {
        $taskId = (int) $this->post('id', 0);
        if(empty($taskId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->finishTask($taskId);
        $this->response($result);
    }

    /**
     * 等级奖励列表
     */
    public function getTaskLevelListAction() {
        $result = $this->_model->getTaskLevelList();
        $this->response($result);
    }

    /**
     * 领取等级奖励（全部领取）
     * @throws Exception
     */
    public function receiveTaskLevelRewardAction() {
        $result = $this->_model->receiveTaskLevelReward();
        $this->response($result);
    }

    /**
     * 购买特训课程
     * @throws Exception
     */
    public function buyAdvanceActiveAction(){
        $extra = array(
            'channel' => $this->post("channel", ''),
            'mode' => $this->post("mode", ''),
            'uri' => $this->post("redirect_web_uri", ''),
            'platform' => $this->post('platform', ''),
            'tx_extra' => $this->post('extra', ''),
        );

        $result = $this->_model->buyAdvanceActive($extra);
        $this->response($result);
    }

    /**
     * @desc 购买任务等级
     * @throws Exception
     */
    public function buyActiveLevelAction(){
        $id = (int)$this->post('id', 0);
        if(empty($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->buyActiveLevel($id);
        $this->response($result);
    }



}