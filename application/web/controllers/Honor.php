<?php

/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Honor.php
 * 摘    要: 荣誉控制器
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/6/2
 */
class HonorController extends Parent_Controller_UserCommon {
    /** @var Model_User_Honor $model */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_Honor");
    }

    /**
     * @desc 获取玩家球队荣誉列表
     * @throws Exception
     */
    public function getPlayerTeamHonorListAction() {
        $result = $this->_model->getPlayerTeamHonorList();

        $this->response($result);
    }

    /**
     * @desc 获取玩家球员荣誉列表
     * @throws Exception
     */
    public function getPlayerMemberHonorListAction() {
        $result = $this->_model->getPlayerMemberHonorList();

        $this->response($result);
    }

    /**
     * @desc 获取玩家荣誉详细列表(根据类型)
     * @throws Exception
     */
    public function getPlayerHonorTypeListAction() {
        $type    = $this->get("type");
        $offset  = (int)$this->get('offset', 0);
        $subtype = (int)$this->get('subtype', 0);
        $limit = (int)$this->get('limit', 15);

        if (empty($type) || !tt_is_int($type)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getPlayerHonorTypeList($type, $subtype, $offset, $limit);

        $this->response($result);
    }

    /**
     * @desc 获取玩家卡牌荣誉列表
     * @throws Exception
     */
    public function getPlayerHonorCardsListAction() {
        $cardsId = $this->get("cards_id");
        $cardType = (int)$this->get("card_type", 0);

        if (empty($cardsId) || !tt_is_int($cardsId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getPlayerHonorCardsList($cardsId, $cardType);

        $this->response($result);
    }

    /**
     * @desc 获取玩家荣誉卡牌详细列表(根据类型)
     * @throws Exception
     */
    public function getPlayerHonorCardsTypeListAction() {
        $type = $this->get("type");
        $cardsId = $this->get("cards_id");
        $offset = (int)$this->get('offset', 0);
        $limit = (int)$this->get('limit', 15);

        if (empty($type) || !tt_is_int($type) || empty($cardsId) || !tt_is_int($cardsId) || !tt_is_int($limit)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getPlayerHonorCardsTypeList($type, $cardsId, $offset, $limit);

        $this->response($result);
    }



    /**
     * 获取玩法荣誉
     */
    public function getPlayHonorAction(){
        $result = $this->_model->getPlayHonor();
        $this->response($result);
    }

    /**
     * @desc 按赛季段位筛选玩家赛季期数(根据类型)
     * @throws Exception
     */
    public function getPlayerSeasoLevelHonorListAction() {
        $type    = $this->get("type");
        $level  = (int)$this->get('level', 1);
        if (empty($type) || !tt_is_int($level)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getPlayerSeasoLevelHonorList($type, $level);
        $this->response($result);
    }
}