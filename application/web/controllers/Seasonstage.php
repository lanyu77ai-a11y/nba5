<?php
//赛季PVE闯关
class SeasonstageController extends Parent_Controller_UserCommon {

    //章节列表
    public function getListAction(){
        $result = M('User_SeasonStage')->getList();
        $this->response($result);
    }

    //加入章节
    public function joinAction(){
        $seasonStageId = (int)$this->post('id', 0);
        $teamId = (int)$this->post('team_id', 0);
        if(!tt_is_int($seasonStageId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_SeasonStage')->join($seasonStageId, $teamId);
        $this->response($result);
    }

    //常规赛赛程
    public function scheduleAction(){
        $seasonStageId = (int)$this->post('id', 0);
        if(!tt_is_int($seasonStageId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_SeasonStage')->schedule($seasonStageId);
        $this->response($result);
    }

    //单个常规赛详情
    public function detailAction(){
        $seasonStageId = (int)$this->post('id', 0);
        $num = (int)$this->post('num', 0);
        if(!tt_is_int($seasonStageId)){
            E(Constant_Status::PARAM_ERROR);
        }
        if(!tt_is_int($num)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_SeasonStage')->detail($seasonStageId, $num);
        $this->response($result);
    }

    //常规赛战斗
    public function regularFightAction(){
        $seasonStageId = (int)$this->post('id', 0);
        $num = (int)$this->post('num', 0);
        if(!tt_is_int($seasonStageId)){
            E(Constant_Status::PARAM_ERROR);
        }
        if(!tt_is_int($num)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_SeasonStage')->regularFight($seasonStageId, $num);
        $this->response($result);
    }

    //常规赛排名
    public function regularRankAction(){
        $seasonStageId = (int)$this->post('id', 0);
        if(!tt_is_int($seasonStageId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_SeasonStage')->regularRank($seasonStageId);
        $this->response($result);
    }

    //常规赛赛程胜利场次列表
    public function regularWinListAction(){
        $seasonStageId = (int)$this->post('id', 0);
        if(!tt_is_int($seasonStageId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_SeasonStage')->regularWinList($seasonStageId);
        $this->response($result);
    }

    //季后赛赛程:round =第几轮
    public function playoffScheduleAction(){
        $seasonStageId = (int)$this->post('id', 0);
        $checkRound = (int)$this->post('round', 0);
        if(!tt_is_int($seasonStageId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_SeasonStage')->playoffSchedule($seasonStageId, $checkRound);
        $this->response($result);
    }

    //季后赛战斗
    public function playoffFightAction(){
        $seasonStageId = (int)$this->post('id', 0);
        if(!tt_is_int($seasonStageId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_SeasonStage')->playoffFight($seasonStageId);
        $this->response($result);
    }

    //成就列表
    public function achievementListAction(){
        $result = M('User_SeasonStage')->achievementList();
        $this->response($result);
    }

    //成就领奖
    public function rewardAchievementAction(){
        $id = (int)$this->post('id', 0);
        if(!tt_is_int($id)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_SeasonStage')->rewardAchievement($id);
        $this->response($result);
    }

    //玩家历史记录
    public function historyListAction(){
        $result = M('User_SeasonStage')->historyList();
        $this->response($result);
    }

    //赛季球队列表
    public function getSeasonTeamListAction(){
        $seasonStageId = (int)$this->post('id', 0);
        if(!tt_is_int($seasonStageId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_SeasonStage')->getSeasonTeamList($seasonStageId);
        $this->response($result);
    }

    //季后赛赛程详情
    public function playoffDetailAction(){
        $seasonStageId = (int)$this->post('id', 0);
        if(!tt_is_int($seasonStageId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_SeasonStage')->playoffDetail($seasonStageId);
        $this->response($result);
    }

    //购买体力
    public function buyPowerAction(){
        $times = (int)$this->post('times', 0);
        if(!tt_is_int($times)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_SeasonStage')->buyPower($times);
        $this->response($result);
    }

    //赛季奖励预览
    public function rewardListAction(){
        $seasonStageId = (int)$this->post('id', 0);
        if(!tt_is_int($seasonStageId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_SeasonStage')->rewardList($seasonStageId);
        $this->response($result);
    }

}
