<?php

/**
 * Copyright (c) 2024,大事科技
 * 文件名称:Coachcardshop.php
 * 摘    要: 教练卡包控制器
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2024/7/1
 */
class CoachcardshopController extends Parent_Controller_UserCommon {
    /** @var Model_User_CoachCardShop $model */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_CoachCardShop");
    }


    /**
     * @desc 卡包列表
     * @throws Exception
     */
    public function getCardShopListAction() {
        $pageCount = (int)$this->get("page_count", 1000);
        $lastId = (int)$this->get("last_index", 0);
        $shopType = (int)$this->get('shop_type', 0);
        $pageType = (int)$this->get("page_type", 0);
        $activityId = (int)$this->get("activity_id", 0);

        $result = $this->_model->getCardShopList($pageCount, $lastId, $shopType, $pageType, $activityId);

        $this->response($result);
    }

    /**
     * @desc 获得卡包详情信息
     * @throws Exception
     */
    public function getCardShopDetailAction() {
        $pageCount = (int)$this->get("page_count", 1000);
        $lastId = (int)$this->get("last_index", 0);
        $playerWishId = (int)$this->get("player_wish_id", 0);

        $result = $this->_model->getCardShopDetailList((int)$this->get("id"), $pageCount, $lastId, $playerWishId);

        $this->response($result);
    }

    /**
     * @desc 卡包单抽
     * @throws Exception
     */
    public function guessCardShopAction() {
        $this->_guessCardShop();
    }

    /**
     * @desc 卡包十连抽
     * @throws Exception
     */
    public function tenGuessCardShopAction() {
        $this->_guessCardShop(10);
    }

    /**
     * @desc 免费卡包十连抽
     * @throws Exception
     */
    public function freeTenGuessCardShopAction() {

        $this->_guessCardShop(10, true);
    }

    /**
     * @desc 免费卡包百连抽(指定vip、奖励卡包才可用)
     * @throws Exception
     */
    public function freeHundredGuessAction() {
        $this->_guessCardShop(100, false, true);
    }

    /**
     * @desc 抽卡
     * @param int $count
     * @param bool $isFreeTen 是否免费十连抽
     * @param bool $isFreeHundred 是否免费百连抽
     * @throws Exception
     */
    public function _guessCardShop($count = 1, $isFreeTen = false, $isFreeHundred = false) {
        $id = $this->post("id");
        $userFreeCount = $this->post("free_count", 0);
        $isMustPiece = (int)$this->post("is_must_piece", 0);
        $playerWishId = (int)$this->post("player_wish_id", 0);

        if (empty($playerWishId)){
            if (empty($id) || !tt_is_int($id)) {
                E(Constant_Status::PARAM_ERROR);
            }
        }else{
            if (!tt_is_int($playerWishId)) {
                E(Constant_Status::PARAM_ERROR);
            }
        }

        $result = $this->_model->guessCardShop($id, $count, (int)$userFreeCount, true, $isFreeTen, $isFreeHundred, $isMustPiece, $playerWishId);

        $this->response($result);
    }

    /**
     * @desc 更新玩家抽卡回收的卡牌类型
     * @throws Exception
     */
    public function updateRecycleTypeAction() {
        $recycleType = $this->post('recycle_type', 0);
        if (!tt_is_int($recycleType) && $recycleType != 0) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->updateRecycleType($recycleType);
        $this->response($result);
    }
}