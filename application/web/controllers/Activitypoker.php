<?php
/**
 * 扑克牌活动
 * Created by liyang
 * Date: 2020/10/09
 */
class ActivitypokerController extends Parent_Controller_UserCommon {

    public function init() {
        parent::init();
    }

    /**
     * 活动列表
     */
//    public function indexAction() {
//        $this->response(true);
//    }

    /**
     * 分页卡牌投票列表
     * 用于决出扑克牌数字及花色
     */
    public function pokerListAction() {
        $activityId = (int)$this->post("activity_id");
        $isFresh = (int)$this->post("is_fresh");
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityPoker')->getPokerList($activityId, $isFresh);
        $this->response($result);
    }

    /**
     * 卡牌投票
     * 用于决出扑克牌数字及花色
     */
    public function pokerAction() {
        $activityId = (int)$this->post("activity_id");
        $round = (int)$this->post("round");
        $cardId = (int)$this->post("card_id");
        $num = (int)$this->post("num");
        if(empty($activityId) || !tt_is_int($activityId) || !tt_is_int($round) || empty($cardId) || !tt_is_int($cardId) || empty($num) || !tt_is_int($num)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityPoker')->poker($activityId, $round, $cardId, $num);
        $this->response($result);
    }

    /**
     * 卡牌投票结果
     * 查看决出的扑克牌
     */
    public function pokerResultAction() {
        $round = (int)$this->post("round");
        $activityId = (int)$this->post("activity_id", 0);
        if(!tt_is_int($round) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityPoker')->pokerResult($activityId, $round);
        $this->response($result);
    }

    /**
     * 卡牌投票结果
     * 查看决出的扑克牌
     */
    public function pokerResultDetailAction() {
        $round = (int)$this->post("round");
        $activityId = (int)$this->post("activity_id", 0);
        if(!tt_is_int($round) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityPoker')->getPokerResultDetail($activityId, $round);
        $this->response($result);
    }



    /**
     * 扑克牌投票排行榜
     */
    public function getVoteRankListAction() {
    	$round = (int)$this->post("round");
        $activityId = (int)$this->post("activity_id");
        if(!tt_is_int($round) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityPoker')->getVoteRankList($activityId, $round);
        $this->response($result);
    }

    /**
     * 扑克牌全服投票排行榜
     */
    public function getGlobalRankAction() {
    	$round = (int)$this->post("round");
        $activityId = (int)$this->post("activity_id");
        $pageCount = (int)$this->post("page_count");
        $lastIndexId = (int)$this->post("last_index_id");
        if(!tt_is_int($round) || !tt_is_int($activityId) || !tt_is_int($pageCount)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityPoker')->getGlobalRank($activityId, $round, $pageCount, $lastIndexId);
        $this->response($result);
    }

    /**
     * 卡牌全服投票奖励
     */
    public function pokerGlobalRewardAction() {
        $activityId = (int)$this->post("activity_id");
        $round = (int)$this->post("round");
        if(!tt_is_int($activityId)  || !tt_is_int($round)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityPoker')->pokerGlobalReward($activityId, $round);
        $this->response($result);
    }


    //单轮奖励
    public function getRoundRewardListAction(){
        $activityId = (int)$this->post("activity_id");
        $round = (int)$this->post("round");
        $type = (int)$this->post("type");
        if(!tt_is_int($round) || !tt_is_int($activityId) || !tt_is_int($type)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityPoker')->getRoundRewardList($activityId, $round, $type);
        $this->response($result);
    }

    //单轮奖励领奖
    public function receiveRoundRewardAction(){
        $id = (int)$this->post("id");
        if(!tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityPoker')->receiveRoundReward($id);
        $this->response($result);
    }

    /*
     * 扑克牌收集奖励列表
     */
    public function pokerCollectListAction(){
        $activityId = (int)$this->post("activity_id");
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityPoker')->pokerCollectList($activityId);
        $this->response($result);
    }

    /*
     * 领取扑克牌收集奖励
     */
    public function receivePokerCollectAction(){
        $id = (int)$this->post("id");
        if(!tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityPoker')->receivePokerCollect($id);
        $this->response($result);
    }

    /**
     * 扑克牌红点
     * @throws Exception
     */
    public function getPokerFalgAction(){
        $activityId = (int)$this->post("activity_id");
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityPoker')->getPokerFalg($activityId);
        $this->response($result);
    }

    /**
     * 扑克牌活动详情
     */
    public function activityInfoAction() {
        $activityId = (int)$this->post("activity_id");
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityPoker')->getPokerActivityInfo($activityId);
        $this->response($result);
    }
}