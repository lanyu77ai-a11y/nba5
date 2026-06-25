<?php
//球星对对碰
class ActivitystarmatchController extends Parent_Controller_UserCommon {
    //首页
    public function indexAction() {
        $activityId = (int)$this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityStarMatch")->index($activityId);
        $this->response($result);
    }

    /*
     * 玩法
     */
    public function playerMethodAction(){
        $activityId = (int)$this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityStarMatch")->playerMethod($activityId);
        $this->response($result);
    }

    /*
     * 许愿
     */
    public function makeWishAction(){
        $activityId = (int)$this->post('activity_id', 0);
        $pondId = (int)$this->post('pond_id', 0);
        if(empty($activityId) || empty($pondId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityStarMatch")->makeWish($activityId, $pondId);
        $this->response($result);
    }

    /*
     * 抽包
     */
    public function drawAction(){
        $activityId = (int)$this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityStarMatch")->draw($activityId);
        $this->response($result);
    }

    /*
     * 碰碰销
     */
    public function eliminateAction(){
        $activityId = (int)$this->post('activity_id', 0);
        $poss = $this->post('poss', '');
        if(empty($activityId) || empty($poss)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityStarMatch")->eliminate($activityId, $poss);
        $this->response($result);
    }

    /*
     * 本局结算
     */
    public function finishAction(){
        $activityId = (int)$this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityStarMatch")->finish($activityId);
        $this->response($result);
    }
}
