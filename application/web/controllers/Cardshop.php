<?php

/**
 * Copyright (c) 2023,大事科技
 * 文件名称:CardShop.php
 * 摘    要: 卡包控制器
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/5/8
 */
class CardshopController extends Parent_Controller_UserCommon {
    /** @var Model_User_CardShop $model */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_CardShop");

        $player = Redis("Player")->getPlayerById($this->playerId, array("server_id"));
        $staticServer = Static_Data::getServerInfo($player['server_id']);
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

        $result = $this->_model->getCardShopList($pageCount, $lastId, $shopType, $pageType,$activityId);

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
     *
     * 三种模式通过参数区分（互斥）：
     *   - 旧模式: player_wish_id > 0 → 原有许愿卡包(WishCardShop)
     *   - 新模式: wish_card_ids 非空  → 直接传1~2个球员card_id + 保底抽卡
     *   - 普通模式: 都不传            → 正常抽卡(需传id)
     *
     * @param int $count
     * @param bool $isFreeTen 是否免费十连抽
     * @throws Exception
     */
    public function _guessCardShop($count = 1, $isFreeTen = false, $isFreeHundred = false) {
        $id = (int)$this->post("id");
        $userFreeCount = $this->post("free_count", 0);
        // 旧模式：许愿卡包ID(player_wish_card_shop主键)
        $playerWishId = (int)$this->post("player_wish_id", 0);
        if (empty($id) || !tt_is_int($id)) E(Constant_Status::PARAM_ERROR);
        if (!empty($playerWishId)) {
            if(!tt_is_int($playerWishId)) E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->guessCardShop($id, $count, (int)$userFreeCount, true, $isFreeTen, $isFreeHundred, $playerWishId);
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

    /**
     * @desc 保存玩家选择的许愿球员
     * @throws Exception
     */
    public function saveShopWishCardsAction() {
        $cardShopId = (int)$this->post("card_shop_id");
        $wishCardIds = $this->post("wish_card_ids", []);

        if (empty($cardShopId) || !tt_is_int($cardShopId)) E(Constant_Status::PARAM_ERROR);

        if (!is_array($wishCardIds) || count($wishCardIds) < 1 || count($wishCardIds) > 2) {
            E(Constant_Status::PARAM_ERROR);
        }
        foreach ($wishCardIds as $cardId) {
            if (!tt_is_int($cardId)) E(Constant_Status::PARAM_ERROR);
            if (empty(Static_Data::getCardInfo($cardId))) E(Constant_Status::CARD_SHOP_NOT_EXIST);
        }
        $result = $this->_model->setUserCardShopWishCards($cardShopId, $wishCardIds);
        $this->response($result);
    }

}