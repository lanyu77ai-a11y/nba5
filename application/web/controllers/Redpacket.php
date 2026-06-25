<?php
/**
 * Copyright (c) 2022,大事科技
 * 文件名称:Redpacket.php
 * 摘    要: 红包控制器
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2022/1/7
 */
class RedpacketController extends Parent_Controller_UserCommon {
    /** @var Model_User_RedPacket */
    private $_model;

    //活动id
    private $activityId = 0;

    public function init() {
        parent::init();

        $activityId = $this->request('activity_id', 0);
        $this->activityId = $activityId;

        $this->_model = M("User_RedPacket");
    }

    /**
     * @desc 获取红包列表
     * @throws Exception
     */
    public function getListAction(){
        $type   = $this->get('type', 1);
        $offset = (int)$this->get('offset', 0);
        $limit  = $this->get('limit', 20);

        if(empty($type) || !tt_is_int($type) || !tt_is_int($limit)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getList($this->activityId, $type, $offset, $limit);
        $this->response($result);
    }

    /**
     * @desc 获取发送红包信息
     * @throws Exception
     */
    public function getSendInfoAction(){
        $result = $this->_model->getSendInfo($this->activityId);
        $this->response($result);
    }

    /**
     * @desc 发红包
     * @throws Exception
     */
    public function sendAction(){
        $goldIngot  = $this->post("gold_ingot", 0);
        $num        = $this->post("num", 0);
        $type       = $this->post("type", 0);
        $messageId  = $this->post("message_id", 0);

        if(empty($goldIngot) || !tt_is_int($goldIngot) || $goldIngot <= 0 || empty($num) || !tt_is_int($num) || $num <= 0 || empty($type) || !tt_is_int($type) || !in_array($type, array(1,2)) || empty($messageId) || !tt_is_int($messageId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->send($this->activityId, $type, $goldIngot, $num, $messageId);
        $this->response($result);
    }

    /**
     * @desc 抢红包
     */
    public function robAction(){
        $redPacketId  = $this->post("id", 0);

        if(empty($redPacketId) || !tt_is_int($redPacketId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->rob($this->activityId, $redPacketId);
        $this->response($result);
    }

    /**
     * @desc 获取红包详情
     */
    public function getInfoAction(){
        $redPacketId  = $this->get("id", 0);
        $offset       = (int)$this->get('offset', 0);
        $limit        = $this->get('limit', 20);

        if(empty($redPacketId) || !tt_is_int($redPacketId) || !tt_is_int($limit)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getInfo($this->activityId, $redPacketId, $offset, $limit);
        $this->response($result);
    }

    /**
     * @desc 获取奖励列表
     */
    public function getRewardListAction(){
        $result = $this->_model->getRewardList($this->activityId);
        $this->response($result);
    }

    /**
     * @desc 领取奖励
     */
    public function gainRewardAction(){
        $sendRewardId = $this->post("id", 0);
        if(empty($sendRewardId) || !tt_is_int($sendRewardId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->gainReward($this->activityId, $sendRewardId);
        $this->response($result);
    }

    /**
     * @desc 获取排行榜奖励
     */
    public function getRedPacketRankListAction(){
        $result = $this->_model->getRedPacketRankList($this->activityId);
        $this->response($result);
    }
}