<?php

/**
 * @Notes:消息
 * @Interface MessageController
 * @author: Lvzhaoxing
 * @Time: 2023/6/7   11:41
 */
class MessageController extends Parent_Controller_UserCommon {

    /**
     * @desc 我的消息
     */
    public function messageListAction(){
        $result = M("User_Message")->getAllMessage();
        $this->response($result);
    }

    /**
     * @desc 查看某条消息详情
     * @throws Exception
     */
    public function checkOutMessageAction(){
        $playerMessageId = $this->post('id');
        if(empty($playerMessageId) || !tt_is_int($playerMessageId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_Message")->checkOutMessage($playerMessageId);
        $this->response($result);
    }

    /**
     * @desc 领取消息中心的奖励
     * @throws Exception
     */
    public function receiveMessageAwardAction(){
        $playerMessageId = $this->post('id');
        if(empty($playerMessageId) || !tt_is_int($playerMessageId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_Message")->receiveMessageAward($playerMessageId);
        $this->response($result);
    }

    /**
     * @desc 删除某条消息
     * @throws Exception
     */
    public function deleteMessageAction(){
        $playerMessageId = $this->post('id');
        if(empty($playerMessageId) || !tt_is_int($playerMessageId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_Message")->playerDeleteMessage($playerMessageId);
        $this->response($result);
    }

    /**
     * @desc 一键领取
     * @throws Exception
     */
    public function receiveAllMessageAwardAction(){
        $result = M("User_Message")->receiveAllMessageAward();
        $this->response($result);
    }

    /**
     * [deleteAllMessageAction 一键删除]
     * @Author: Lvzhaoxing
     * @Time: 2023/6/8   14:14
     */
    public function deleteAllMessageAction(){
        $result = M("User_Message")->deleteAllMessage();
        $this->response($result);
    }

    /**
     * 邮件加锁
     * @return void
     * @throws Exception
     */
    public function lockMessageAction(){
        $playerMessageId = $this->post('id');
        if(empty($playerMessageId) || !tt_is_int($playerMessageId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_Message")->lockMessage($playerMessageId);
        $this->response($result);
    }
}