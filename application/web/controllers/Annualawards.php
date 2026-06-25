<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Annualawards.php
 * 摘    要: 年度颁奖典礼控制器
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/4/19
 */
class AnnualawardsController extends Parent_Controller_UserCommon {
    /** @var Model_User_AnnualAwards */
    private $_model;

    public function init() {
        parent::init();
        $this->_model = M("User_AnnualAwards");
    }

    /**
     * @desc 首页
     * @throws Exception
     */
    public function indexAction(){
        $typeId     = (int)$this->get('type_id', 0);
        $activityId = (int)$this->get('activity_id', 0);

        if(empty($activityId) || !tt_is_int($activityId) || (!empty($typeId) && !tt_is_int($typeId))) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->index($activityId, $typeId);
        $this->response($result);
    }

    /**
     * @desc 获取卡牌列表
     * @throws Exception
     */
    public function getCardListAction(){
        $typeId     = (int)$this->get('type_id', 0);
        $activityId = (int)$this->get('activity_id', 0);

        if(empty($activityId) || !tt_is_int($activityId) || empty($typeId) || !tt_is_int($typeId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getCardList($activityId, $typeId);
        $this->response($result);
    }

    /**
     * @desc 保存所选卡牌
     * @throws Exception
     */
    public function saveSelectCardAction(){
        //$cards = array(1=>array(6,7,8,9,10), 2=> array(11,12,13,14,15));
        $cards      = $this->post('cards', '');
        $activityId = (int)$this->post('activity_id', 0);

        if (empty($activityId) || !tt_is_int($activityId) || empty($cards) || !is_array($cards)) {
            E(Constant_Status::ANNUAL_AWARDS_VOTE_CARD_IS_NOT_FULL);
        }

        $result = $this->_model->saveSelectCard($activityId, $cards);

        $this->response($result);
    }

    /**
     * @desc 投票
     * @throws Exception
     */
    public function voteAction(){
        $num        = (int)$this->post('num', 0);
        $activityId = (int)$this->post('activity_id', 0);

        if (empty($activityId) || !tt_is_int($activityId) || empty($num) || !tt_is_int($num)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->vote($activityId, $num);

        $this->response($result);
    }

    /**
     * @desc 获取玩家投票排行
     * @throws Exception
     */
    public function getPlayerVoteListAction(){
        $typeId     = (int)$this->get('type_id', 0);
        $activityId = (int)$this->get('activity_id', 0);

        if(empty($activityId) || !tt_is_int($activityId) || empty($typeId) || !tt_is_int($typeId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getPlayerVoteList($activityId, $typeId);

        $this->response($result);
    }

    /**
     * @desc 获取玩家选择的卡牌
     * @throws Exception
     */
    public function getPlayerSelectAction(){
        $typeId     = (int)$this->get('type_id', 0);
        $activityId = (int)$this->get('activity_id', 0);

        if(empty($activityId) || !tt_is_int($activityId) || empty($typeId) || !tt_is_int($typeId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getPlayerSelect($activityId, $typeId);

        $this->response($result);
    }

    /**
     * @desc 获取投票的卡牌结果
     * @throws Exception
     */
    public function getVoteCardResultAction(){
        $activityId = (int)$this->get('activity_id', 0);
        $typeId     = (int)$this->get('type_id', 0);

        if(empty($activityId) || !tt_is_int($activityId) || empty($typeId) || !tt_is_int($typeId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getVoteCardResult($activityId, $typeId);

        $this->response($result);
    }

    /**
     * @desc 获取人气奖励任务列表
     * @throws Exception
     */
    public function getTaskListAction() {
        $activityId = (int)$this->get('activity_id', 0);
        $typeId     = (int)$this->get('type_id');
        $type       = (int)$this->get('type', 1);//1轮次2个人

        if(empty($activityId) || !tt_is_int($activityId) || empty($typeId) || !tt_is_int($typeId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getTaskList($activityId, $typeId, $type);
        $this->response($result);
    }

    /**
     * @desc 领取任务奖励
     * @throws Exception
     */
    public function gainTaskRewardAction(){
        $taskId     = (int)$this->post("task_id");

        if (empty($taskId) || !tt_is_int($taskId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->gainTaskReward($taskId);

        $this->response($result);
    }
}