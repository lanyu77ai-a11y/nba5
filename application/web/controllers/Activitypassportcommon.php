<?php
class ActivitypassportcommonController extends Parent_Controller_UserCommon {
    /** @var Model_User_ActivityPassportCommon $model */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_ActivityPassportCommon");
    }

    /**
     * @desc 活动通行证首页
     * @throws Exception
     */
    public function getActivityPassportListAction(){
        $activityId = $this->get('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getActivityPassportList($activityId);
        $this->response($result);
    }

    /**
     * 领取通行证等级奖励
     * @return void
     * @throws Exception
     */
    public function receiveActivityPassportRewardAction(){
        $activityId = $this->post('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->receiveActivityPassportReward($activityId);
        $this->response($result);
    }

    /**
     * @desc 购买
     * @throws Exception
     */
    public function buyActivityPassportAction() {
        $activityId = (int)$this->post("activity_id");
        $type = (int)$this->post("type", 1);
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

        $result = $this->_model->buyActivityPassport($activityId, $type, $extraParam);
        $this->response($result);
    }

}