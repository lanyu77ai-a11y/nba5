<?php

/**
 * @Notes: 功能通行证 通用型
 * @Interface PassportcommonController
 * @Time: 2025/9/26   17:26
 */
class PassportcommonController extends Parent_Controller_UserCommon {

    /** @var Model_User_PassportCommon $model */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init()
    {
        parent::init();
        $this->_model = M("User_PassportCommon");
    }

    /**
     * @desc 获取通行证列表
     * @throws Exception
     */
    public function getPassportListAction() {
        $type = (int)$this->post('type', 0);
        if(empty($type)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getPassportList($type);
        $this->response($result);
    }

    /**
     * @desc 领取通行证奖励
     * @throws Exception
     */
    public function receivePassportRewardAction() {
        $type = (int)$this->post('type', 0);
        if(empty($type)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->receivePassportReward($type);
        $this->response($result);
    }

    /**
     * @desc 购买通行证
     * buy_type 挡位
     * @throws Exception
     */
    public function buyPassportAction(){
        $type = (int)$this->post("type", 0);
        $buyType = (int)$this->post("buy_type", 1);
        if(empty($type)){
            E(Constant_Status::PARAM_ERROR);
        }
        $extra = array(
            'channel'  => $this->post("channel", ''),
            'mode'     => $this->post("mode", ''),
            'uri'      => $this->post("redirect_web_uri", ''),
            'platform' => $this->post('platform', ''),
            'tx_extra' => $this->post('extra', ''),
        );

        $result = $this->_model->buyPassport($type, $buyType, $extra);
        $this->response($result);
    }

}