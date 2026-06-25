<?php
/**
 * Created by PhpStorm.
 * 巅峰竞技场
 * */
class PinnaclesportsController extends Parent_Controller_UserCommon {
/** @var Model_User_PinnacleSports $model */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init()
    {
        parent::init();
        $this->_model = M("User_PinnacleSports");
    }

    /*
     * 主页入口
     */
    public function indexAction(){
        $result = $this->_model->index();
        $this->response($result);
    }

    /*
     * 类型详情页面
     */
    public function typeDetailAction(){
        $typeId = $this->post('type_id', 0);
        if(empty($typeId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->typeDetail($typeId);
        $this->response($result);
    }

    /*
     * 刷新玩家
     */
    public function flushPlayerAction(){
        $typeId = $this->post('type_id', 0);
        if(empty($typeId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->flushPlayer($typeId, 1, true);
        $this->response($result);
    }

    /*
     * 挑战
     */
    public function fightAction(){
        $typeId = $this->post('type_id', 0);
        $pos = $this->post('pos', 0);
        if(empty($typeId) || empty($pos)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->fight($typeId, $pos);
        $this->response($result);
    }


    /*
     * 调整阵容顺序
     */
    public function adjustLineupPosAction(){
        $lineup1 = $this->post('lineup_1', 0);
        $lineup2 = $this->post('lineup_2', 0);
        $lineup3 = $this->post('lineup_3', 0);
        $typeId = $this->post('type_id', 0);
        if(empty($lineup1) || empty($lineup2) || empty($lineup3) || empty($typeId)){
            E(Constant_Status::LINEUP_CARD_POS_EMPTY);
        }
        $result = $this->_model->adjustLineupPos($lineup1, $lineup2, $lineup3, $typeId);
        $this->response($result);
    }

    /*
     * 每日比赛明细
     */
    public function matchDetailAction(){
        $typeId = (int)$this->post('type_id', 0);
        if(empty($typeId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->matchDetail($typeId);
        $this->response($result);
    }

    /*
     * 排行榜奖励
     */
    public function rankRewardListAction(){
        $typeId = (int)$this->post('type_id', 0);
        $result = $this->_model->rankRewardList($typeId);
        $this->response($result);
    }

    /*
     * 积分排行榜列表
     */
    public function pointsRankListAction(){
        $typeId = (int)$this->post("type_id", 0);
        $pageCount = (int)$this->post('page_count', 20);
        $lastIndexRank = (int)$this->post('last_index_id', 0);
        $result = $this->_model->pointsRankList($typeId, 0, $pageCount, $lastIndexRank);
        $this->response($result);
    }

    /*
     * 积分奖励
     */
    public function getPointsRewardAction(){
        $typeId = (int)$this->post("type_id", 0);
        if(empty($typeId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getPointsReward($typeId);
        $this->response($result);
    }

    /*
     * 领取积分奖励
     */
    public function receivePointsRewardAction(){
        $typeId = (int)$this->post("type_id", 0);
        $pointsId = (int)$this->post("points_id", 0);
        if(empty($typeId) || empty($pointsId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->receivePointsReward($typeId, $pointsId);
        $this->response($result);
    }

    /*
     * 任务奖励列表
     */
    public function taskRewardListAction(){
        $typeId = (int)$this->post("type_id", 0);
        if(empty($typeId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->taskRewardList($typeId);
        $this->response($result);
    }

    /**
     * 领取任务奖励
     */
    public function receiveTaskRewardAction(){
        $typeId = (int)$this->post("type_id", 0);
        $taskRewardId = (int)$this->post('id', 0);
        if(empty($taskRewardId) || empty($typeId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->receiveTaskReward($typeId, $taskRewardId);
        $this->response($result);
    }

    /**
     * 一键领取人物奖励
     */
    public function oneKeyReceiveTaskRewardAction(){
        $typeId = (int)$this->post("type_id", 0);
        if(empty($typeId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->oneKeyReceiveTaskReward($typeId);
        $this->response($result);
    }

}