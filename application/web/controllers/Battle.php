<?php
/**
 * Copyright (c) 2022,大事科技
 * 文件名称:Battle.php
 * 摘    要: 血战到底控制器
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2022/06/29
 */
class BattleController extends Parent_Controller_UserCommon {
    /** @var Model_User_Battle */
    private $_model;

    public function init() {
        parent::init();
        $this->_model = M("User_Battle");

        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_BATTLE)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
    }

    /**
     * @desc 首页信息
     * @return void
     * @throws Exception
     */
    public function indexAction(){
        //关卡号
        $barrierNo = (int)$this->get('barrier_no');

        $result = $this->_model->index($barrierNo);

        $this->response($result);
    }

    /**
     * @desc 关卡信息详情
     * @throws Exception
     */
    public function barrierDetailAction(){
        //关卡号
        $barrierNo = (int)$this->get('barrier_no');
        if (empty($barrierNo) || !tt_is_int($barrierNo)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getBarrierDetail($barrierNo);
        $this->response($result);
    }

    /**
     * @desc 挑战
     * @throws Exception
     */
    public function challengeAction(){
        //关卡号
        $barrierNo = (int)$this->post('barrier_no');
        if (empty($barrierNo) || !tt_is_int($barrierNo)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->challenge($barrierNo);
        $this->response($result);
    }

    /**
     * @desc 领取星级奖励
     * @throws Exception
     */
    public function gainStarRewardAction(){
        //星级奖励ID
        $starRewardId = (int)$this->post('star_reward_id');
        if (empty($starRewardId) || !tt_is_int($starRewardId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->gainStarReward($starRewardId);
        $this->response($result);
    }

    /**
     * @desc 恢复体力
     * @throws Exception
     */
    public function recoverAction() {
        $cardId = (int)$this->post('card_id');
        if(empty($cardId) || !tt_is_int($cardId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->recover($cardId);
        $this->response($result);
    }

    /**
     * @desc 重置本轮
     * @throws Exception
     */
    public function resetBattleAction(){
        $result = $this->_model->resetBattle();
        $this->response($result);
    }

    /**
     * @desc 重置并领奖
     * @throws Exception
     */
    public function resetBattleRewardAction(){
        $result = $this->_model->resetBattleAndReward();
        $this->response($result);
    }

    /**
     * @desc 显示本轮所有奖励
     * @throws Exception
     */
    public function viewPeriodRewardAction() {
        $result = $this->_model->viewPeriodReward();
        $this->response($result);
    }

    /**
     * @desc 获取通行证列表
     * @throws Exception
     */
    public function getPassportListAction() {
        $result = $this->_model->getPassportList();
        $this->response($result);
    }

    /**
     * @desc 领取通行证奖励
     * @throws Exception
     */
    public function receivePassportRewardAction() {
        $result = $this->_model->receivePassportReward();
        $this->response($result);
    }

    /**
     * @desc 购买通行证
     * @throws Exception
     */
    public function buyPassportAction(){
        $type = (int)$this->post("type", 1);
        $extra = array(
            'channel'  => $this->post("channel", ''),
            'mode'     => $this->post("mode", ''),
            'uri'      => $this->post("redirect_web_uri", ''),
            'platform' => $this->post('platform', ''),
            'tx_extra' => $this->post('extra', ''),
        );

        $result = $this->_model->buyPassport($type, $extra);
        $this->response($result);
    }

    /**
     * @desc 获取卡牌体力
     * @return void
     * @throws Exception
     */
    public function getCardPowerListAction(){
        $result = $this->_model->getCardPowerList();
        $this->response($result);
    }

    /**
     * @desc 获取卡牌恢复体力信息
     * @return void
     * @throws Exception
     */
    public function getCardRecoverInfoAction(){
        $result = $this->_model->getCardRecoverInfo();
        $this->response($result);
    }
}