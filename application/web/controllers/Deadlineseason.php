<?php
//限时联赛（不是活动）竞技场常驻功能
class DeadlineseasonController extends Parent_Controller_UserCommon {
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_DeadlineSeason");
    }

    /**
     * @desc 首页
     * @throws Exception
     */
    public function indexAction(){
        $result = $this->_model->index();
        $this->response($result);
    }

    /**
     * 单个房间详情
     * @throws Exception
     */
    public function detailAction(){
        $period = $this->post('period');
        $id = $this->post('id');
        if(empty($period) || !tt_is_int($period)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($id) || !tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->detail($period, $id);
        $this->response($result);
    }

    /**
     * 加入单个房间
     * @throws Exception
     */
    public function joinAction(){
        $joinPeriod = $this->post('period');
        $id = $this->post('id');
        if(empty($joinPeriod) || !tt_is_int($joinPeriod)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($id) || !tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->join($joinPeriod, $id);
        $this->response($result);
    }

    /**
     * 参赛名单
     * @throws Exception
     */
    public function joinListAction(){
        $checkPeriod = $this->post('period');
        $id = $this->post('id');
        if(empty($checkPeriod) || !tt_is_int($checkPeriod)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($id) || !tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->joinList($checkPeriod, $id);
        $this->response($result);
    }

    /**
     * @desc 荣誉
     * @throws Exception
     */
    public function honorListAction(){
        $result = $this->_model->getHonorList();
        $this->response($result);
    }

    //目标奖励
    public function targetListAction(){
        $result = $this->_model->targetList();
        $this->response($result);
    }

    //领取目标奖励
    public function receiveTargetAction(){
        $id = $this->post('id');
        if(empty($id) || !tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->receiveTarget($id);
        $this->response($result);
    }


}
