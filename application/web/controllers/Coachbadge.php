<?php

/**
 * Copyright (c) 2024,大事科技
 * 文件名称:CoachBadge.php
 * 摘    要: 教练徽章
 */
class CoachbadgeController extends Parent_Controller_UserCommon {
    /**
     * @var \Model_User_PlayerCoachBadge
     */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_PlayerCoachBadge");
    }

    /**
     * 装备徽章
     */
    public function equipAction()
    {
        $ids = $this->post('ids', []);
        $playerCoachId = $this->post('player_coach_id', 0);
        if (!$ids) {
            E(Constant_Status::BADGE_EMPTY);
        }
        if (!$playerCoachId || !tt_is_int($playerCoachId)) {
            E(Constant_Status::COACH_ABSENT);
        }

        $result = $this->_model->equipBadge($ids, $playerCoachId);
        $this->response($result);
    }

    /**
     * 卸下徽章
     */
    public function getOffAction()
    {
        $ids = $this->post('ids', []);
        $playerCoachId = $this->post('player_coach_id', 0);

        if ( !$ids || !$playerCoachId || !tt_is_int($playerCoachId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getOffBadge($ids, $playerCoachId);
        $this->response($result);
    }

    /**
     * 一键穿戴
     */
    public function aKeyToWearAction()
    {
        $playerCoachId = $this->post('player_coach_id', 0);

        if ( !$playerCoachId || !tt_is_int($playerCoachId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->aKeyToWear($playerCoachId);
        $this->response($result);
    }

    /**
     * 一键卸下
     */
    public function aKeyToGetOffAction()
    {
        $playerCoachId = $this->post('player_coach_id', 0);

        if ( !$playerCoachId || !tt_is_int($playerCoachId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->aKeyToGetOff($playerCoachId, true);
        $this->response($result);
    }

    /**
     * 一键交换
     */
    public function aKeyToSwapAction()
    {
        $playerCoachId = $this->post('player_coach_id', 0);
        $swapWith = $this->post('swap_with', 0);

        if ( !$playerCoachId || !$swapWith || ($playerCoachId == $swapWith) || !tt_is_int($playerCoachId) || !tt_is_int($swapWith)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->swapBadgeByPlayerCardId($playerCoachId, $swapWith);
        $this->response($result);
    }

    /**
     * 升级
     */
    public function levelUpAction()
    {
        $playerBadgeId = $this->post('id', 0);
        $exchangeIds = $this->post('exchange_id', []);
        $itemIds = $this->post('item_ids', []);

        if (!$playerBadgeId || !tt_is_int($playerBadgeId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->swallow($playerBadgeId, $exchangeIds, $itemIds);
        $this->response($result);
    }

    /**
     * 玩家徽章加锁解锁操作
     */
    public function lockAction()
    {
        $id = $this->post('id', 0);
        if ( empty($id) || !tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->lockPlayerBadge($id);

        $this->response($result);
    }

    /**
     * 徽章置换
     */
    public function replaceBadgeAction()
    {
        $playerBadgeIds = $this->post('player_badge_ids', array());
        $isCheck = (int)$this->post('is_check');

        $result = $this->_model->replaceBadge($playerBadgeIds, $isCheck);
        $this->response($result);
    }

    /**
     * 徽章合成预览
     * @return void
     */
    public function compositeBadgeIndexAction()
    {
        $playerBadgeId = $this->post('player_badge_id', 0);
        $badgeId = (int)$this->post('badge_id', 0);

        if (!tt_is_int($playerBadgeId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->compositeBadgeIndex($playerBadgeId, $badgeId);
        $this->response($result);
    }

    /**
     * 徽章合成
     * @return void
     */
    public function compositeBadgeAction()
    {
        $playerBadgeId = $this->post('player_badge_id', 0);
        $exchangeIds = $this->post('exchange_id', []);
        if (!tt_is_int($playerBadgeId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->compositeBadge($playerBadgeId, $exchangeIds);
        $this->response($result);
    }

    /**
     * 一键使用徽章经验道具
     */
    public function oneKeyUseBadgeExpItemAction() {
        $playerBadgeId = $this->post('id');
        if(empty($playerBadgeId) || !tt_is_int($playerBadgeId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->oneKeyUseBadgeExpItem($playerBadgeId);
        $this->response($result);
    }

    /**
     * 获取徽章经验道具列表
     * @return void
     */
    public function getBadgeExpItemListAction() {
        $playerBadgeId = $this->get('player_badge_id');
        if(empty($playerBadgeId) || !tt_is_int($playerBadgeId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getBadgeExpItemList($playerBadgeId);
        $this->response($result);
    }

    /**
     * 购买指定徽章
     */
    public function buyBadgeAction() {
        $badgeId = $this->post('badge_id');
        if(empty($badgeId) || !tt_is_int($badgeId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->buyBadge($badgeId);
        $this->response($result);
    }
}