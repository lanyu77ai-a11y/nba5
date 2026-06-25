<?php

/**
 * @Notes: 球队训练
 * @Interface TeamtrainController
 * @Time: 2025/2/27   18:13
 */
class TeamtrainController extends Parent_Controller_UserCommon
{

    /**
     * [secretIndexAction 密训首页]
     * @Time: 2025/3/4   15:09
     */
    public function secretIndexAction(){
        $result = M('User_TeamTrain')->secretIndex();
        $this->response($result);
    }

    /**
     * [createSecretTrainRowAction 创建行格子物品]
     */
    public function createSecretTrainRowAction(){
        $num = (int)$this->post('num', 7);
        $result = M('User_TeamTrain')->createSecretTrainRowV($num);
        $this->response($result);
    }

    public function getSecretTableAction(){
        $num = (int)$this->post('num', 7);
        $rows = (int)$this->post('rows', 0);
        $result = M('User_TeamTrain')->getSecretTable($rows, $num);
        $this->response($result);
    }

    /**
     * [fightAction 战斗]
     * @throws Exception
     * @Time: 2025/3/6   13:27
     */
    public function fightAction(){
        $floor = (int)$this->post('floor', 0);
        $cell = (int)$this->post('cell', 0);//实际坐标
        $topFloor = (int)$this->post('top_floor', 0);//实际行
        if($floor < 0 || $cell < 0){
            E(Constant_Status::PARAM_ERROR);
        }
        $isOneKey = (int)$this->post('one_key', 0);
        $result = M('User_TeamTrain')->fight($floor, $cell, $topFloor, $isOneKey);
        $this->response($result);
    }

    /**
     * [cellFightAction 列批量战斗]
     * @Time: 2025/3/6   13:27
     */
    public function cellFightAction(){
        $topFloor = (int)$this->post('top_floor', 0);//实际行
        $xy = $this->post('xy', '');
        if(empty($xy) || !is_array($xy) || !is_array($xy[0])){
            E(Constant_Status::PARAM_ERROR);
        }
        $y = array_column($xy, 0);
        if(count($y) != count($xy) || count(array_unique(array_column($xy, 1))) != 1){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_TeamTrain')->cellFight($xy, $topFloor);
        $this->response($result);
    }

    /**
     * [tenFightAction 十字格战斗]
     * @Time: 2025/3/6   17:49
     */
    public function tenFightAction(){
        $xy = $this->post('xy', '');
        if(empty($xy) || !is_array($xy) || !is_array($xy[0])){
            E(Constant_Status::PARAM_ERROR);
        }
        $topFloor = (int)$this->post('top_floor', 0);//实际行
        $center = $this->post('ct', '');
        $result = M('User_TeamTrain')->tenFight($xy, $topFloor, $center);
        $this->response($result);
    }

    /**
     * [showStageNpcAction 当前阶段NPC列表]
     * @Time: 2025/3/8   10:49
     */
    public function showStageNpcAction(){
        $result = M('User_TeamTrain')->showStageNpc();
        $this->response($result);
    }

    /**
     * [showStageAction 阶段列表]
     * @Time: 2025/3/8   11:21
     */
    public function showStageAction(){
        $result = M('User_TeamTrain')->showStage();
        $this->response($result);
    }

    /**
     * [restorePowerAction 页面倒计时结束调用恢复体力]
     * @Time: 2025/3/12   15:27
     */
    public function restorePowerAction(){
        $result = M('User_TeamTrain')->restorePower();
        $this->response($result);
    }

    /**
     * [oneTrialInfoAction 一路向前明细]
     * @Time: 2025/3/8   15:46
     */
    public function oneTrialInfoAction(){
        $result = M('User_TeamTrain')->oneTrialInfo();
        $this->response($result);
    }

    /*
     * 榜单列表
     */
    public function rankListAction(){
        $type = (int)$this->post('type', 1);
        if(!in_array($type, Model_User_TeamTrain::SCORE_TYPE)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_TeamTrain')->rankList($type);
        $this->response($result);
    }
}