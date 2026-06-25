<?php
class ActivityminingdiamondsController extends Parent_Controller_UserCommon {
    /** @var Model_User_ActivityMiningDiamonds $model */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_ActivityMiningDiamonds");
    }

    /**
     * @desc 开采钻石活动首页
     * @throws Exception
     */
    public function indexAction(){
        $activityId = $this->get('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->index($activityId);
        $this->response($result);
    }

    /**
     * @desc 购买
     * @throws Exception
     */
    public function buyMiningDiamondsAction() {
        $activityId = (int)$this->post("activity_id");
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $extraParam = array(
            'channel' => $this->post("channel", ''),
            'mode' => $this->post("mode", ''),
            'uri' => $this->post("redirect_web_uri", ''),
            'platform' => $this->post('platform', ''),
            'tx_extra' => $this->post('extra', ''),
        );

        $result = $this->_model->buyMiningDiamonds($activityId, $extraParam);
        $this->response($result);
    }
}