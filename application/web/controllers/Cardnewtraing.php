<?php

/**
 * @Notes:新版球员专精：吃评分卡
 * @Interface CardnewtraingController
 * @Time: 2026/5/28   16:32
 */
class CardnewtraingController extends Parent_Controller_UserCommon {
    /** @var Model_User_CardNewTraing */
    private $_model;

    public function init() {
        parent::init();
        $this->_model = M("User_CardNewTraing");
    }

    /**
     * [indexAction 首页]
     * @Time: 2026/5/28   20:11
     */
    public function indexAction(){
        $mainCardId = (int)$this->post('main_card_id', 0);
        if(empty($mainCardId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->index($mainCardId);
        $this->response($result);
    }

    /**
     * [levelUpAction 升级]
     * @throws Exception
     * @Time: 2026/5/28   20:07
     */
    public function levelUpAction() {
        $mainCardId = (int)$this->post('main_card_id', 0);
        $stuffSameCardIds = $this->post('stuff_same_card_ids', []);//同品质同名卡
        $stuffScoreCardIds = $this->post('stuff_score_card_ids', []);//同评分卡
        $stuffScoreCostItemCost = $this->post('stuff_score_cost', []);//同评分卡道具，[100001,10002]//数量自动计算
        if(empty($mainCardId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->levelUp($mainCardId, $stuffSameCardIds, $stuffScoreCardIds, $stuffScoreCostItemCost);
        $this->response($result);
    }

    /*
     * 展示特训信息
     */
    public function showTraingAction(){
        $mainCardId = (int)$this->post('main_card_id', 0);
        if(empty($mainCardId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->showTraing($mainCardId);
        $this->response($result);
    }

    /*
     * 展示重置特训返还资源
     */
    public function showResetLevelAction(){
        $mainCardId = (int)$this->post('main_card_id', 0);
        if(empty($mainCardId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->showResetLevel($mainCardId);
        $this->response($result);
    }

    /*
     * 重置特训等级
     */
    public function resetLevelAction(){
        $mainCardId = (int)$this->post('main_card_id', 0);
        if(empty($mainCardId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->resetCardTraing($mainCardId);
        $this->response($result);
    }

    /*
     * 获取buff列表
     */
    public function getBuffListAction(){
        $playerCardId = (int)$this->post('player_card_id', 0);
        if(empty($playerCardId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getBuffList($playerCardId);
        $this->response($result);
    }
}