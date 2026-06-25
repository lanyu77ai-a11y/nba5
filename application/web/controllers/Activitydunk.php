<?php

class ActivitydunkController extends Parent_Controller_UserCommon {
    /** @var Model_User_ActivityDunk $model */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_ActivityDunk");
    }

    /**
     * 灌篮大赛首页
     */
    public function dunkStatusAction() {
        $activityId = (int)$this->post('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)){
           E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->index($activityId);
        $this->response($result);
    }

    /**
     * 参与灌篮大赛
     */
    public function dunkJoinAction() {
        $activityId = (int)$this->post('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->join($activityId);
        $this->response($result);
    }

    /**
     * 灌篮大赛选人
     */
    public function dunkSelectMemberAction() {
        $activityId = (int)$this->post('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $position = (int)$this->post('position' , 1);
        if(!tt_is_int($position)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->selectMember($activityId , $position);
        $this->response($result);
    }

    /**
     * 开赛灌篮大赛比赛
     */
    public function dunkStartAction() {
        $activityId = (int)$this->post('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $difficultyType = (int)$this->post('difficulty_type' , 1);
        if(!tt_is_int($difficultyType)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->start($activityId , $difficultyType);
        $this->response($result);
    }


    /**
     * 灌篮大赛名次奖励预览
     */
    public function dunkRankRewardListAction() {
        $activityId = (int)$this->post('activity_id');
        if(!tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->duckRankRewardList($activityId);
        $this->response($result);
    }

    /**
     * 灌篮大赛成就预览
     */
    public function dunkAchieveMentListAction(){
        $activityId = (int)$this->post('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->achieveMentList($activityId);
        $this->response($result);
    }

    /**
     * 灌篮大赛成就预览
     */
    public function dunkRewardAchieveMentAction(){
        $activityId = (int)$this->post('activity_id');
        $achieveId = (int)$this->post('id');
        if(empty($activityId) || empty($achieveId) || !tt_is_int($activityId) || !tt_is_int($achieveId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->rewardAchieveMent($activityId ,$achieveId);
        $this->response($result);
    }

    /**
     * 参与灌篮大赛10次
     */
    public function dunkJoinMoreAction() {
        $activityId = (int)$this->post('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->joinMore($activityId);

        $this->response($result);
    }

    /**
     * 保存玩家扣篮选择难度
     * @return void
     */
    public function saveDunkDifficultyTypesAction() {
        $activityId = (int)$this->post('activity_id');
        $difficultyTypes = $this->post('difficulty_types');
        if(empty($activityId) || !tt_is_int($activityId) || empty($difficultyTypes)){
            E(Constant_Status::PARAM_ERROR);
        }

        if(!is_array($difficultyTypes)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->saveDunkDifficultyTypes($activityId, $difficultyTypes);

        $this->response($result);
    }
}