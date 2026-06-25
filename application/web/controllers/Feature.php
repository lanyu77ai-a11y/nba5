<?php

/**
 * @Notes: 特性
 * @Interface FeatureController
 * @Time: 2026/3/27   15:53
 */
class FeatureController extends Parent_Controller_UserCommon {
    /** @var Model_User_Feature $model */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_Feature");
    }

    /*
     * 获取我的特性卡槽
     */
    public function getMyPosAction(){
        $playerCardId = (int)$this->post('player_card_id', 0);
        if(empty($playerCardId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getMyPos($playerCardId);
        $this->response($result);
    }

    /*
     * 特性卡槽装备特性
     */
    public function saveMyPosAction(){
        $playerCardId = (int)$this->post('player_card_id', 0);
        $swallowId = (int)$this->post('swallow_card_id', 0);//被吞噬的卡牌
        $swallowFeatureBagId = (int)$this->post('swallow_feature_bag_id', 0);//被吞噬的特性背包ID
        $pos = (int)$this->post('pos', 0);
        if(empty($playerCardId) || (empty($swallowId) && empty($swallowFeatureBagId)) || empty($pos)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->saveMyPos($playerCardId, $swallowId, $swallowFeatureBagId, $pos);
        $this->response($result);
    }

    /*
     * 我的特性信息
     */
    public function showFeatureInfoAction(){
        $playerCardId = (int)$this->post('player_card_id', 0);
        $poss = $this->post('poss', '');
        if(empty($playerCardId) || empty($poss)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->showFeatureInfo($playerCardId, $poss);
        $this->response($result);
    }

    /*
     * 满级属性信息
     */
    public function showMaxLevelInfoAction(){
        $playerCardId = (int)$this->post('player_card_id', 0);
        $pos = (int)$this->post('pos', 0);
        if(empty($playerCardId) || empty($pos)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->showMaxLevelInfo($playerCardId, $pos);
        $this->response($result);
    }


    /*
     * 特性属性升级信息
     */
    public function showLevelInfoAction(){
        $playerCardId = (int)$this->post('player_card_id', 0);
        $pos = (int)$this->post('pos', 0);
        if(empty($playerCardId) || empty($pos)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->showLevelInfo($playerCardId, $pos);
        $this->response($result);
    }

    /*
     * 特性卡属性升级
     */
    public function levelUpAction(){
        $playerCardId = (int)$this->post('player_card_id', 0);
        $pos = (int)$this->post('pos', 0);
        if(empty($playerCardId) || empty($pos)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->levelUp($playerCardId, $pos);
        $this->response($result);
    }

    /*
     * 特性卡属性融合信息
     */
    public function showStageLevelAction(){
        $playerCardId = (int)$this->post('player_card_id', 0);
        $pos = (int)$this->post('pos', 0);
        if(empty($playerCardId) || empty($pos)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->showStageLevel($playerCardId, $pos);
        $this->response($result);
    }

    /*
     * 升星消耗
     */
    public function stageLevelUpAction(){
        $playerCardId = (int)$this->post('player_card_id', 0);
        $playerSwallowIds = $this->post('swallow_ids', '');//被吃的材料卡
        $playerSwallowItemIds = $this->post('swallow_item_ids', '');//被吃的道具
        $pos = (int)$this->post('pos', 0);
        if(empty($playerCardId) || empty($pos) || (empty($playerSwallowIds) && empty($playerSwallowItemIds))){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->stageLevelUp($playerCardId, $playerSwallowIds, $playerSwallowItemIds, $pos);
        $this->response($result);
    }

    /*
     * 重置特性卡等级
     */
    public function resetLevelAction(){
        $playerCardId = (int)$this->post('player_card_id', 0);
        $pos = (int)$this->post('pos', 0);
        if(empty($playerCardId) || empty($pos)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->resetLevel($playerCardId, $pos);
        $this->response($result);
    }


    /*
     * 摘取卡槽
     * 1位置不可操作
     */
    public function pickPosAction(){
        $playerCardId = (int)$this->post('player_card_id', 0);
        $pos = (int)$this->post('pos', 0);
        if(empty($playerCardId) || empty($pos) || $pos==1){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->pickPos($playerCardId, $pos);
        $this->response($result);
    }

    /*
     * 背包特性回收
     */
    public function recycleFeatureAction(){
        $playerBagFeatureIds = $this->post('player_bag_feature_ids', []);//被回收的特性背包ID
        if(empty($playerBagFeatureIds)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->recycleFeature($playerBagFeatureIds);
        $this->response($result);
    }
}