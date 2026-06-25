<?php

/**
 * Copyright (c) 2024,大事科技
 * 文件名称:Wishcardshop.php
 * 摘    要: 许愿卡包控制器
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2024/11/8
 */
class WishcardshopController extends Parent_Controller_UserCommon {
    /** @var Model_User_WishCardShop $model */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_WishCardShop");
    }

    /**
     * @desc 获取许愿卡包列表
     */
    public function getWishCardShopListAction(){
        $result = $this->_model->getWishCardShopList();
        $this->response($result);
    }

    /**
     * @desc 按类型查找活动许愿卡包列表
     */
    public function getTypeWishCardShopListAction(){
        $type = (int)$this->get('type' , 0);

        if(empty($type) || !tt_is_int($type)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getTypeWishCardShopList($type);

        $this->response($result);
    }

    /**
     * @desc 许愿
     * @return void
     * @throws Exception
     */
    public function makeWishAction(){
        $firstId = (int)$this->post('first_id', 0);

        if(empty($firstId) || !tt_is_int($firstId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->makeWish($firstId);
        $this->response($result);
    }

    /**
     * @desc 获取玩家许愿卡包列表
     */
    public function getPlayerWishCardShopListAction(){
        $result = $this->_model->getPlayerWishCardShopList();

        $this->response($result);
    }

    /**
     * @desc 获取许愿卡包奖励
     */
    public function getWishCardShopRewardAction(){
        $playerWishId = (int)$this->get('player_wish_id' , 0);

        if(empty($playerWishId) || !tt_is_int($playerWishId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getWishCardShopReward($playerWishId);

        $this->response($result);
    }

    /**
     * @desc 根据卡包详情id获取许愿卡包奖励
     */
    public function getWishCardShopRewardFirstIdAction(){
        $firstId = (int)$this->get('first_id' , 0);

        if(empty($firstId) || !tt_is_int($firstId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getWishCardShopRewardFirstId($firstId);

        $this->response($result);
    }

    /**
     * @desc 领取招募奖励奖励
     * @return void
     * @throws Exception
     */
    public function gainWishCardShopRewardAction(){
        $playerWishId = (int)$this->post('player_wish_id', 0);
        $wishRewardId = (int)$this->post('wish_reward_id', 0);

        if(empty($playerWishId) || !tt_is_int($playerWishId) || empty($wishRewardId) || !tt_is_int($wishRewardId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->gainWishCardShopReward($playerWishId, $wishRewardId);
        $this->response($result);
    }
}