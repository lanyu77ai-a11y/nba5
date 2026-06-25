<?php
//球员荣誉墙
class CardstoreController extends Parent_Controller_UserCommon {

    /**
     * 首页:荣誉墙列表
     */
    public function indexAction() {
        $result = M("User_CardStore")->index();
        $this->response($result);
    }

    /**
     * 领取等级奖励
     */
    public function levelRewardAction() {
        $result = M("User_CardStore")->levelReward();
        $this->response($result);
    }

    /*
     * 单个荣誉墙详情
     */
    public function detailAction() {
        $id = (int)$this->post("id",0);
        if (empty($id) || !tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_CardStore")->detail($id);
        $this->response($result);
    }


    /**
     * 单个球员卡牌收集数量奖励
     * @throws Exception
     */
    public function memberNumListAction() {
        $id = (int)$this->post("id",0);
        $cardId = (int)$this->post("card_id",0);
        if (empty($id) || !tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if (empty($cardId) || !tt_is_int($cardId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_CardStore")->memberNumList($id, $cardId);
        $this->response($result);
    }

    /**
     * 领奖:单张卡牌收集数量
     * @throws Exception
     */
    public function receiveMemberNumAction() {
        $id = (int)$this->post("id",0);
        $cardId = (int)$this->post("card_id",0);
        $num = (int)$this->post("num", 0);
        if (empty($id) || !tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if (empty($cardId) || !tt_is_int($cardId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if (empty($num) || !tt_is_int($num)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_CardStore")->receiveMemberNum($id, $cardId, $num);
        $this->response($result);
    }

    /**
     * 一键领取本荣誉墙下所有卡牌收集数量奖励
     * @throws Exception
     */
    public function onekeyReceiveMemberNumAction() {
        $id = (int)$this->post("id",0);
        if (empty($id) || !tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_CardStore")->onekeyReceiveMemberNum($id);
        $this->response($result);
    }

    /**
     * 球员墙集卡数量奖励列表
     * $type:1=不同球员数量 2=整套收集数量
     * @throws Exception
     */
    public function numListAction() {
        $id = (int)$this->post("id",0);
        $type = (int)$this->post("type", 0);
        if (empty($id) || !tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if (empty($type) || !tt_is_int($type)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_CardStore")->numList($id, $type);
        $this->response($result);
    }

    /**
     * 球员墙集卡数量奖励列表
     * @throws Exception
     */
    public function receiveNumAction(){
        $id = (int)$this->post("id",0);
        $type = (int)$this->post("type", 0);
        $num = (int)$this->post("num", 0);
        if (empty($id) || !tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if (empty($type) || !tt_is_int($type)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if (empty($num) || !tt_is_int($num)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_CardStore")->receiveNum($id, $type, $num);
        $this->response($result);
    }

    /**
     * 底蕴等级排行榜
     */
    public function rankListAction() {
        $result = M("User_CardStore")->rankList();
        $this->response($result);
    }

    /**
     * 羁绊列表
     * @throws Exception
     */
    public function yokeListAction(){
        $id = (int)$this->post("id",0);
        if (empty($id) || !tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_CardStore")->yokeList($id);
        $this->response($result);
    }

    /**
     * 同类型羁绊列表
     * @throws Exception
     */
    public function typeYokeListAction(){
        $id = (int)$this->post("id",0);
        $type = (int)$this->post("type",0);
        if (empty($id) || !tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if (empty($type) || !tt_is_int($type)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_CardStore")->typeYokeList($id, $type);
        $this->response($result);
    }

    /**
     * 羁绊领奖
     * @throws Exception
     */
    public function receiveYokeAction(){
        $id = (int)$this->post("id", 0);
        $type = (int)$this->post("type", 0);
        $num = (int)$this->post("num", 0);
        if (empty($id) || !tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if (empty($type) || !tt_is_int($type)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if (empty($num) || !tt_is_int($num)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_CardStore")->receiveYoke($id, $type, $num);
        $this->response($result);
    }

    /**
     * 获取球员墙buff列表
     */
    public function getBuffIdListAction(){
        $result = M("User_CardStore")->getCardStoreBuffIds();
        $this->response($result);
    }

    /**
     * 礼包列表
     * @throws Exception
     */
    public function giftListAction(){
        $id = (int)$this->post("id",0);
        if (empty($id) || !tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_CardStore")->giftList($id);
        $this->response($result);
    }

    /**
     * 购买礼包
     * @throws Exception
     */
    public function buyGiftAction(){
        $id = (int)$this->post("id",0);
        if (empty($id) || !tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_CardStore")->buyGift($id);
        $this->response($result);
    }




}
