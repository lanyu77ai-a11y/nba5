<?php

/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Skill.php
 * 摘    要: 卡册控制器
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/8/26
 */
class SkillController extends Parent_Controller_UserCommon {
    /** @var Model_User_Skill $model */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_Skill");
    }


    /**
     * @desc 进阶
     * @throws Exception
     */
    public function advanceAction() {
        $skillId = $this->post('player_skill_id', 0);//玩家技能id

        if(!tt_is_int($skillId) || $skillId <= 0){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->advance($skillId);

        $this->response($result);
    }

    /**
     * @desc 装备
     * @throws Exception
     */
    public function equipAction() {
        $cardsId       = $this->post('cards_id', 0);//玩家卡牌id
        $skillBarNo    = $this->post('skill_bar_no', 0);//玩家卡牌技能栏位置
        $playerSkillId = $this->post('player_skill_id', 0);//玩家技能ID

        if(!tt_is_int($cardsId) || $cardsId <= 0 || !tt_is_int($skillBarNo) || $skillBarNo <= 0 || !tt_is_int($playerSkillId) || $playerSkillId <= 0){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->equip($cardsId, $skillBarNo, $playerSkillId);

        $this->response($result);
    }

    /**
     * @desc 一键装备
     * @throws Exception
     */
    public function oneKeyEquipAction() {
        $cardsId   = $this->post('cards_id', 0);//玩家卡牌id
        $skillBars = $this->post('skill_bars', 0);//技能栏的玩家技能id

        if(!tt_is_int($cardsId) || $cardsId <= 0){
            E(Constant_Status::PARAM_ERROR);
        }

        if (empty($skillBars) || !is_array($skillBars)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->oneKeyEquip($cardsId, $skillBars);

        $this->response($result);
    }

    /**
     * @desc 获取球员技能页签解锁信息
     * @throws Exception
     */
    public function getSkillTabInfoAction() {
        $cardsId = $this->get('cards_id', 0);//玩家卡牌id

        if(!tt_is_int($cardsId) || $cardsId <= 0){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getSkillTabInfo($cardsId);

        $this->response($result);
    }


    /**
     * @desc 一键卸下
     * @throws Exception
     */
    public function oneKeyRemoveAction() {
        $cardsId = $this->post('cards_id', 0);//玩家卡牌id

        if(!tt_is_int($cardsId) || $cardsId <= 0){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->oneKeyRemove($cardsId);

        $this->response($result);
    }

    /**
     * @desc 卸下
     * @throws Exception
     */
    public function removeAction() {
        $cardsId    = $this->post('cards_id', 0);//玩家卡牌id
        $skillBarNo = $this->post('skill_bar_no', 0);//玩家卡牌技能栏位置

        if(!tt_is_int($cardsId) || $cardsId <= 0 || !tt_is_int($skillBarNo) || $skillBarNo <= 0){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->remove($cardsId, $skillBarNo);

        $this->response($result);
    }

    /**
     * @desc 强化
     * @throws Exception
     */
    public function intensifyAction() {
        $skillId           = $this->post('player_skill_id', 0);//要强化的玩家技能id
        $materialsSkillIds = $this->post('materials_skill_ids');//玩家材料技能id

        if(!tt_is_int($skillId) || $skillId <= 0 || empty($materialsSkillIds) || !is_array($materialsSkillIds)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->intensify($skillId, $materialsSkillIds);

        $this->response($result);
    }

}