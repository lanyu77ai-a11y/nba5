<?php
//挑战赛
class FightpveController extends Parent_Controller_UserCommon{
    /** @var Model_User_FightPve $model */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_FightPve");
    }

    /**
     * @desc 首页
     * @throws Exception
     */
    public function indexAction() {
        $result = $this->_model->index();
        $this->response($result);
    }

    /**
     * @desc 发起匹配
     * @throws Exception
     */
    public function matchPlayerAction() {
        $type = (int)$this->post("type", 0);
        $result = $this->_model->matchPlayer($type);
        $this->response($result);
    }

    /**
     * @desc 刷新已匹配玩家
     * @throws Exception
     */
    public function freshAction() {
        $type = (int)$this->post("type", 0);
        $userCode = $this->post("user_code", "");
        if ($type != 0 && $type != 1 && $type != 11) {
            E(Constant_Status::PARAM_ERROR);
        }
        if (empty($userCode)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->fresh($type, $userCode);
        $this->response($result);
    }

    /**
     * @desc 确认发起挑战
     * @throws Exception
     */
    public function confirmAction() {
        $type = (int)$this->post("type", 0);
        $userCode = $this->post("user_code", "");
        if ($type != 0 && $type != 1 && $type != 11) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->confirm($type, $userCode);
        $this->response($result);
    }

    /**
     * @desc 购买挑战次数
     * @throws Exception
     */
    public function buyTimesAction() {
        $result = $this->_model->buyTimes();
        $this->response($result);
    }

    /**
     * 积分奖励列表
     */
    public function getPointsRewardListAction(){
        $result = $this->_model->getPointsRewardList();
        $this->response($result);
    }

    /**
     * 领取积分奖励
     * @throws Exception
     */
    public function receivePointsRewardAction(){
        $id = (int)$this->post("id", 0);
        if(!tt_is_int($id)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->receivePointsReward($id);
        $this->response($result);
    }

    /**
     * 领取积分奖励
     * @throws Exception
     */
    public function oneKeyReceivePointsRewardAction(){
        $result = $this->_model->oneKeyReceivePointsReward();
        $this->response($result);
    }

    /**
     * 每日奖励列表
     */
    public function dailyRewardIndexAction(){
        $result = $this->_model->dailyRewardIndex();
        $this->response($result);
    }

    /**
     * 领取每日奖励
     */
    public function receiveDailyRewardAction(){
        $type = (int)$this->post("type", 0);
        $num = (int)$this->post("num", 0);
        if(!tt_is_int($type)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->receiveDailyReward($type, $num);
        $this->response($result);
    }

    /**
     * 积分排行榜（type：0=今日 1=本周）
     */
    public function pointsRankListAction(){
        $type = (int)$this->post("type", 0);
        $result = $this->_model->pointsRankList($type);
        $this->response($result);
    }

    /**
     * 单周排名奖励信息 （type：0=今日 1=本周）
     */
    public function pointsRankRewardListAction(){
        $type = (int)$this->post("type", 0);
        $result = $this->_model->pointsRankRewardList($type);
        $this->response($result);
    }

    /**
     * 单日比赛列表
     */
    public function matchListAction(){
        $day = (int)$this->post("day", 0);
        $result = $this->_model->matchList($day);
        $this->response($result);
    }

    /**
     * 一键领取每日奖励
     */
    public function oneKeyReceiveDailyRewardAction(){
        $result = $this->_model->oneKeyReceiveDailyReward();
        $this->response($result);
    }

    /**
     * 获取昨日排名奖励
     */
    public function getLastDayRankRewardAction(){
        $result = $this->_model->getLastDayRankReward();
        $this->response($result);
    }

    /**
     * 领取昨日排名奖励
     */
    public function receiveLastDayRankRewardAction(){
        $result = $this->_model->receiveLastDayRankReward();
        $this->response($result);
    }


}