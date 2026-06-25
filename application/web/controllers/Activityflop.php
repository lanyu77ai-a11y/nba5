<?php
//翻牌子活动
class ActivityflopController extends Parent_Controller_UserCommon {
    //首页
    public function indexAction() {
        $activityId = $this->post('activity_id', 0);
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityFlop")->index($activityId);
        $this->response($result);
    }

    //开启翻牌
    public function openAction() {
        $activityId = $this->post('activity_id', 0);
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityFlop")->open($activityId);
        $this->response($result);
    }

    //翻单张牌
    public function flopAction() {
        $activityId = $this->post('activity_id', 0);
        $pos = $this->post('pos', 0);
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($pos) || !tt_is_int($pos)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityFlop")->flop($activityId, $pos);
        $this->response($result);
    }

    //一键翻牌
    public function autoFlopAction() {
        $activityId = $this->post('activity_id', 0);
        $isTen = $this->post('is_ten', 0);
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityFlop")->autoFlop($activityId, $isTen);
        $this->response($result);
    }

    //购买翻牌券
    public function buyFlopTicketAction() {
        $activityId = $this->post('activity_id', 0);
        $buyNum = $this->post('num', 0);
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($buyNum) || !tt_is_int($buyNum)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityFlop")->buyFlopTicket($activityId, $buyNum);
        $this->response($result);
    }

    //排行榜列表
    public function rankListAction() {
        $activityId = $this->post('activity_id', 0);
        $pageCount = $this->post('page_count', 0);
        $lastIndexRank = $this->post('last_index_id', 0);
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($pageCount) || !tt_is_int($pageCount)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityFlop")->flopRankList($activityId, $pageCount, $lastIndexRank);
        $this->response($result);
    }

    //排行榜奖励
    public function rankRewardAction() {
        $activityId = $this->post('activity_id', 0);
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityFlop")->flopRankReward($activityId);
        $this->response($result);
    }

    //所有组合奖励预览
    public function rewardListAction() {
        $activityId = $this->post('activity_id', 0);
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityFlop")->flopRewardList($activityId);
        $this->response($result);
    }

}
