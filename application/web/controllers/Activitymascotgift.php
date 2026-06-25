<?php
//吉祥好物
class ActivitymascotgiftController extends Parent_Controller_UserCommon {
    //首页
    public function indexAction() {
        $activityId = $this->post('activity_id', 0);
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityMascotGift")->index($activityId);
        $this->response($result);
    }

    //开启好物奖励
    public function openAction() {
        $activityId = $this->post('activity_id', 0);
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityMascotGift")->open($activityId);
        $this->response($result);
    }

    //重置吉祥好物奖励
    public function resetAction() {
        $activityId = $this->post('activity_id', 0);
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityMascotGift")->reset($activityId);
        $this->response($result);
    }

    //领取吉祥好物每日奖励
    public function receiveDayRewardAction() {
        $activityId = $this->post('activity_id', 0);
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityMascotGift")->receiveDayReward($activityId);
        $this->response($result);
    }

}
