<?php

/**
 * @Notes: 球队训练
 * @Interface ActivityteamtrainController
 * @Time: 2025/2/27   18:13
 */
class ActivityteamtrainController extends Parent_Controller_UserCommon
{

    /**
     * [secretIndexAction 密训首页]
     * @Time: 2025/3/4   15:09
     */
    public function secretIndexAction(){
        $activityId = (int)$this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityTeamTrain')->secretIndex($activityId);
        $this->response($result);
    }

    /**
     * [createSecretTrainRowAction 创建行格子物品]
     */
    public function createSecretTrainRowAction(){
        $activityId = (int)$this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $num = (int)$this->post('num', 7);
        $result = M('User_ActivityTeamTrain')->createSecretTrainRowV($activityId, $num);
        $this->response($result);
    }

    public function getSecretTableAction(){
        $activityId = (int)$this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $num = (int)$this->post('num', 7);
        $rows = (int)$this->post('rows', 0);
        $result = M('User_ActivityTeamTrain')->getSecretTable($activityId, $rows, $num);
        $this->response($result);
    }

    /**
     * [fightAction 战斗]
     * @throws Exception
     * @Time: 2025/3/6   13:27
     */
    public function fightAction(){
        $activityId = (int)$this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $floor = (int)$this->post('floor', 0);
        $cell = (int)$this->post('cell', 0);//实际坐标
        $topFloor = (int)$this->post('top_floor', 0);//实际行
        if($floor < 0 || $cell < 0){
            E(Constant_Status::PARAM_ERROR);
        }
        $isOneKey = (int)$this->post('one_key', 0);
        $result = M('User_ActivityTeamTrain')->fight($activityId, $floor, $cell, $topFloor, $isOneKey);
        $this->response($result);
    }

    /**
     * [cellFightAction 列批量战斗]
     * @Time: 2025/3/6   13:27
     */
    public function cellFightAction(){
        $activityId = (int)$this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $topFloor = (int)$this->post('top_floor', 0);//实际行
        $xy = $this->post('xy', '');
        if(empty($xy) || !is_array($xy) || !is_array($xy[0])){
            E(Constant_Status::PARAM_ERROR);
        }
        $y = array_column($xy, 0);
        if(count($y) != count($xy) || count(array_unique(array_column($xy, 1))) != 1){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityTeamTrain')->cellFight($activityId, $xy, $topFloor);
        $this->response($result);
    }

    /**
     * [tenFightAction 十字格战斗]
     * @Time: 2025/3/6   17:49
     */
    public function tenFightAction(){
        $activityId = (int)$this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $xy = $this->post('xy', '');
        if(empty($xy) || !is_array($xy) || !is_array($xy[0])){
            E(Constant_Status::PARAM_ERROR);
        }
        $topFloor = (int)$this->post('top_floor', 0);//实际行
        $center = $this->post('ct', '');
        $result = M('User_ActivityTeamTrain')->tenFight($activityId, $xy, $topFloor, $center);
        $this->response($result);
    }

    /*
     * 获取排行榜
     */
    public function getRankListAction(){
        $activityId = (int) $this->post('activity_id', 0);
        $pageCount = (int) $this->post('page_count', 10);
        $lastIndexId = (int) $this->post('last_index_id', 0);
        if(!tt_is_int($activityId) || !tt_is_int($pageCount)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityTeamTrain')->getRankList($activityId, $pageCount, $lastIndexId);
        $this->response($result);
    }

    /*
     * 排行榜奖励列表
     */
    public function getRankRewardListAction(){
        $activityId = (int) $this->post('activity_id', 0);
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityTeamTrain')->getRankRewardList($activityId);
        $this->response($result);
    }

    /**
     * [showStageAction 阶段列表]
     * @Time: 2025/3/8   11:21
     */
    public function showStageAction(){
        $activityId = (int)$this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityTeamTrain')->showStage($activityId);
        $this->response($result);
    }

    /**
     * [restorePowerAction 页面倒计时结束调用恢复体力]
     * @Time: 2025/3/12   15:27
     */
    public function restorePowerAction(){
        $activityId = (int)$this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityTeamTrain')->restorePower($activityId);
        $this->response($result);
    }

    /**
     * [oneTrialInfoAction 一路向前明细]
     * @Time: 2025/3/8   15:46
     */
    public function oneTrialInfoAction(){
        $activityId = (int)$this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityTeamTrain')->oneTrialInfo($activityId);
        $this->response($result);
    }

}