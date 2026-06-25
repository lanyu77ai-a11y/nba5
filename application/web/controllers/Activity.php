<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Activity.php
 * 摘    要: 活动控制器
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/5/12
 */

class ActivityController extends Parent_Controller_UserCommon {

    /** @var Model_User_Activity $model */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_Activity");
    }

    /*
     * 首页推荐活动
     */
    public function indexActivityListAction() {
        $list = [
            'activity_list' => [],
            'permanent_list' => [],
        ];
        //活动列表
        $list['activity_list'] = $this->_model->activityList(1, 0, 1, 10);
        //常驻列表
        $list['permanent_list'] = $this->_model->permanentList();
        $this->response($list);
    }

    /**
     * 活动列表
     */
    public function listAction() {
        $group = $this->get('group', 1);
        $page = $this->get('page', 1);
        $pageSize = $this->get('page_size', 10);
        if (!tt_is_int($group) || !tt_is_int($page) || !tt_is_int($pageSize)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->activityList(0, $group, $page, $pageSize);
        $this->response($result);
    }

    /**
     * @desc 获取活动详情
     * @throws Exception
     */
    public function activityDetailAction(){
        $activityId = (int) $this->get('id', 0);
        $pageCount = (int) $this->get('page_count', 10);
        $index = (int) $this->get('index', 0);
        $formatType = $this->get('type', '');//数据返回类型
        $taggroup = $this->get('taggroup', 0);//筛选分组

        if(empty($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->detail($activityId, $pageCount, $index, $formatType, $taggroup);
        $this->response($result);
    }

    /**
     * @desc 领取奖励
     * @throws Exception
     */
    public function rewardAction() {
        $activityDetailId = (int) $this->post('id', 0);
        if(empty($activityDetailId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->reward($activityDetailId);
        $this->response($result);

    }


    /**
     * @desc 奖励领取并抽包
     * @throws Exception
     */
    public function rewardAndGuessAction() {
        $activityDetailId = (int) $this->post('id', 0);
        if(empty($activityDetailId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->rewardAndGuess($activityDetailId);
        $this->response($result);
    }


    /**
     * @desc 一键领取活动奖励
     * @throws Exception
     */
    public function oneKeyActivityRewardAction(){
        $activityId = (int) $this->post('id', 0);
        if(empty($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->oneKeyActivityReward($activityId);
        $this->response($result);
    }

    /**
     * 限时首充
     */
    public function timeLimitListAction()
    {
        $result = $this->_model->timeLimitList();
        $this->response($result);
    }

    /**
     * 获取当前可以购买的触发礼包列表
     */
    public function triggerGiftListAction(){
        $result = M('User_ActivityTriggerGift')->triggerGiftList();
        $this->response($result);
    }


    /**
     * 购买触发礼包
     */
    public function buyTriggerGiftAction(){
        $triggerId = (int)$this->post('trigger_id' , 0);
        if(empty($triggerId) || !tt_is_int($triggerId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityTriggerGift')->buyTriggerGift($triggerId);
        $this->response($result);
    }

    /**
     * 获取活动礼包列表
     * @throws Exception
     */
    public function getGiftListAction(){
        $activityId = (int)$this->post('activity_id' , 0);
        $type = (int)$this->post('type' , 0);
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityGift')->getList($activityId, $type);
        $this->response($result);
    }

    /**
     * 购买活动礼包
     * @throws Exception
     */
    public function buyGiftAction(){
        $id = (int)$this->post('id' , 0);
        $num = (int)$this->post('num' , 1);
        if(empty($id) || !tt_is_int($id)){
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($num) || !tt_is_int($num)){
            E(Constant_Status::PARAM_ERROR);
        }
        $extraParam = array(
            'channel' => $this->post("channel", ''),
            'mode' => $this->post("mode", ''),
            'uri' => $this->post("redirect_web_uri", ''),
            'platform' => $this->post('platform', ''),
            'tx_extra' => $this->post('extra', ''),
        );
        $result = M('User_ActivityGift')->buyGift($id ,$num , $extraParam);
        $this->response($result);
    }

    /**
     * 购买活动礼包
     * @throws Exception
     */
    public function onekeyBuyGiftAction(){
        $activityId = (int)$this->post('activity_id' , 0);
        $type = (int)$this->post('type' , 0);
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($type) || !tt_is_int($type)){
            E(Constant_Status::PARAM_ERROR);
        }
        $extraParam = array(
            'channel' => $this->post("channel", ''),
            'mode' => $this->post("mode", ''),
            'uri' => $this->post("redirect_web_uri", ''),
            'platform' => $this->post('platform', ''),
            'tx_extra' => $this->post('extra', ''),
        );
        $result = M('User_ActivityGift')->oneKeyBuyGift($activityId ,$type , $extraParam);
        $this->response($result);
    }

    /**
     * 首页活动
     */
    public function firstPayAction(){
        $activityId = (int) $this->get('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Activity')->firstPay($activityId);
        $this->response($result);
    }

    /**
     * 获取基金奖励列表
     * @param   type    int 基金类型
     * @throws Exception
     */
    public function getFundRewardListAction() {
        $activityId = (int)$this->post('activity_id');
        $type = (int)$this->post('type');
        if(empty($activityId) || empty($type) || !tt_is_int($activityId) || !tt_is_int($type)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityFund")->getFundRewardList($activityId, $type);
        $this->response($result);
    }

    /**
     * 购买基金列表
     * @param  $activityId  int  活动ID
     * @param   $type   int 基金类型
     */
    public function byActivityFundAction() {
        $activityId = (int)$this->post('activity_id');
        $type = (int)$this->post('type');
        if(empty($activityId) || empty($type) || !tt_is_int($activityId) || !tt_is_int($type)){
            E(Constant_Status::PARAM_ERROR);
        }
        $extra = array(
            'channel' => $this->post("channel", ''),
            'mode' => $this->post("mode", ''),
        );
        $result = M("User_ActivityFund")->byActivityFund($activityId, $type, $extra);
        $this->response($result);
    }

    /**
     * 领取基金奖励
     * $param   $type   int 基金类型
     * $param   $activityId   int 活动ID
     * $param   conditionType  int 奖励对应的类型 1：最高战力；2 段位
     * $param   $num    int 奖励领取的条件
     */
    public function receivedFundRewardAction() {
        $activityId = (int)$this->post('activity_id');
        $conditionType = (int)$this->post('condition_type');
        $num = (int)$this->post('num');
        $type = (int)$this->post('type');
        if(empty($activityId) || empty($type) || empty($conditionType) || empty($num)){
            E(Constant_Status::PARAM_ERROR);
        }
        if(!tt_is_int($activityId) || !tt_is_int($type) || !tt_is_int($conditionType) || !tt_is_int($num)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result =  M("User_ActivityFund")->receivedFundReward($activityId, $type, $conditionType, $num);
        $this->response($result);
    }

    /**
     * 基金列表
     * @throws Exception
     */
    public function getActivityFundListAction() {
        $activityId = (int)$this->post('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityFund")->getActivityFundList($activityId);
        $this->response($result);
    }

    /**
     * 子活动列表
     */
    public function subListAction() {
        $pid = $this->get('id', 0);
        if(empty($pid) || !tt_is_int($pid)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getSubList($pid);
        $this->response($result);
    }

    /**
     * 月签到列表
     */
    public function getMonthSignListAction() {
        $activityId = $this->post('activity_id', 0);
        $type = $this->post('type', 0);
        $result = M("User_MonthSign")->getList($type, $activityId);
        $this->response($result);
    }

    /**
     * 月签到领奖
     */
    public function rewardMonthSignAction() {
        $monthSignId = $this->post('id', 0);
        if(empty($monthSignId) || !tt_is_int($monthSignId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_MonthSign")->reward($monthSignId);
        $this->response($result);
    }


    /**
     * 月签到补领奖
     */
    public function supplementMonthSignAction() {
        $monthSignId = $this->post('id', 0);
        if(empty($monthSignId) || !tt_is_int($monthSignId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_MonthSign")->supplement($monthSignId);
        $this->response($result);
    }

    /**
     * 解锁月签到
     * @throws Exception
     */
    public function unlockMonthSignAction(){
        $activityId = (int)$this->post('activity_id' , 0);
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $extraParam = array(
            'channel' => $this->post("channel", ''),
            'mode' => $this->post("mode", ''),
            'uri' => $this->post("redirect_web_uri", ''),
            'platform' => $this->post('platform', ''),
            'tx_extra' => $this->post('extra', ''),
        );
        $result = M('User_MonthSign')->unlock($activityId, $extraParam);
        $this->response($result);
    }

    /**
     * 转盘信息
     * @throws Exception
     */
    public function wheelAction(){
        $activityId = (int)$this->post('activity_id', 0);
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Wheel')->getInfo($activityId);
        $this->response($result);
    }

    /**
     * 转盘抽奖
     * @throws Exception
     */
    public function luckDrawWheelAction(){
        $wheelId = (int)$this->post('id', 0);
        if(empty($wheelId) || !tt_is_int($wheelId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $count = (int)$this->post("count", 1);
        if(!tt_is_int($count)){
            E(Constant_Status::PARAM_ERROR);
        }
        $count = $count > 1 ? 10 : 1;
        $result = M('User_Wheel')->luckDraw($wheelId, $count);
        $this->response($result);
    }

    /**
     * 领取转盘进度奖励
     */
    public function receiveWheelPointsRewardAction() {
        $wheelId = (int)$this->post("wheel_id"); // 转盘id
        $points = (int)$this->post("points", 0); // 次数
        if (empty($points) || empty($wheelId) || !tt_is_int($points) || !tt_is_int($wheelId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Wheel')->receivePointsReward($wheelId, $points);
        $this->response($result);
    }

    /**
     * 购买转盘券
     * @throws Exception
     */
    public function buyWheelTicketAction(){
        $num = $this->post('num', 1);
        $wheelId = (int)$this->post("wheel_id", 0); // 转盘id
        if(empty($num) || !tt_is_int($num) || empty($wheelId) || !tt_is_int($wheelId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_Wheel')->buyTicket($wheelId, $num);
        $this->response($result);
    }

    /**
     * 球队激励活动详情
     * @throws Exception
     */
    public function activityInspireAction(){
        $activityId = (int)$this->post('activity_id', 0);
        $progress = (int)$this->post('progress', 1);
        if(empty($activityId) || !tt_is_int($activityId) || !tt_is_int($progress)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityInspire')->getInfo($activityId, $progress);
        $this->response($result);
    }

    /**
     * 解锁球队激励活动
     * @throws Exception
     */
    public function unlockActivityInspireAction(){
        $activityId = (int)$this->post('activity_id' , 0);
        $progress = (int)$this->post('progress', 1);
        if(empty($activityId) || !tt_is_int($activityId) || !tt_is_int($progress)){
            E(Constant_Status::PARAM_ERROR);
        }
        $extraParam = array(
            'channel' => $this->post("channel", ''),
            'mode' => $this->post("mode", ''),
            'uri' => $this->post("redirect_web_uri", ''),
            'platform' => $this->post('platform', ''),
            'tx_extra' => $this->post('extra', ''),
        );
        $result = M('User_ActivityInspire')->unlock($activityId, $progress, $extraParam);
        $this->response($result);
    }

    /**
     * 球队激励活动领奖
     * @throws Exception
     */
    public function rewardActivityInspireAction(){
        $activityId = (int)$this->post('activity_id', 0);
        $conditions = (int)$this->post('conditions', 0);
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($conditions) || !tt_is_int($conditions)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityInspire')->reward($activityId, $conditions);
        $this->response($result);
    }

    /**
     * [activityPayGearAction 每日累计充值]
     * @Author: Lvzhaoxing
     * @Time: 2023/8/25   16:09
     */
    public function activityPayGearAction(){
        $activityId = (int)$this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityPayGear')->index($activityId);
        $this->response($result);
    }

    /**
     * [receiveActivityPayGearAction 领取每日累计充值奖励]
     * @Author: Lvzhaoxing
     * @Time: 2023/8/28   13:10
     */
    public function receiveActivityPayGearAction(){
        $detailId = (int)$this->post('gear_detail_id', 0);
        if(empty($detailId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityPayGear')->receivePayGear($detailId);
            $this->response($result);
    }

    /**
     * [receiveActivityPayGearProgressAction 领取每日累计充值进度奖励]
     * @Author: Lvzhaoxing
     * @Time: 2023/8/28   13:10
     */
    public function receiveActivityPayGearProgressAction(){
        $day = (int)$this->post('day', 0);
        $po = (int)$this->post('po', 0);
        if(empty($day) || empty($po)){
            E(Constant_Status::PARAM_ERROR);
        }
        $activityId = (int)$this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityPayGear')->receivePayGearProgress($activityId, $po, $day);
        $this->response($result);
    }

    /**
     * 购买球探精英活动
     * @throws Exception
     */
    public function buyActivityEliteScoutAction(){
        $id = $this->post('activity_id' , 0);
        if(empty($id) || !tt_is_int($id)){
            E(Constant_Status::PARAM_ERROR);
        }
        $extraParam = array(
            'channel' => $this->post("channel", ''),
            'mode' => $this->post("mode", ''),
            'uri' => $this->post("redirect_web_uri", ''),
            'platform' => $this->post('platform', ''),
            'tx_extra' => $this->post('extra', ''),
        );
        $result = M('User_Activity')->buyActivityEliteScout($id, $extraParam);
        $this->response($result);
    }

    /**
     * 领取首充奖励
     * @throws Exception
     */
    public function receivedFirstPayRewardAction() {
        $activityDetailId = (int) $this->post('id', 0);
        if(empty($activityDetailId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->receivedFirstPayReward($activityDetailId);
        $this->response($result);
    }

    /**
     * 重播计数活动
     */
    public function replayFightAction() {
        $result = $this->_model->replayFight();
        $this->response($result);
    }

    /**
     * 月签到活动id列表
     */
    public function getMonthSignActivityIdsAction() {
        $result = M("User_MonthSign")->getActivityIds();
        $this->response($result);
    }

    /**
     * 获得连锁礼包数据
     * @return void
     * @throws Exception
     */
    public function getGiftChainInfoAction() {
        $activityId = (int)$this->get("activity_id" , 0);
        if(!tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getGiftChainInfo($activityId);
        $this->response($result);
    }


    /**
     * 购买连锁礼包
     * @return void
     * @throws Exception
     */
    public function buyGiftChainAction() {
        $activityId = (int)$this->post("activity_id" , 0);
        $id = (int)$this->post("id" , 0);

        if(!tt_is_int($activityId) || !tt_is_int($id)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->buyGiftChain($activityId, $id);
        $this->response($result);
    }

    /**
     * 获取强手棋首页
     * @return void
     */
    public function getMonopolyIndexAction() {
        $activityId = (int)$this->get('activity_id' , 0);
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityMonopoly')->getMonopolyIndex($activityId);
        $this->response($result);
    }

    /**
     * 玩转强手棋
     * @return void
     */
    public function guessMonopolyAction() {
        $activityId = (int)$this->post('activity_id' , 0);
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityMonopoly')->guessMonopoly($activityId);

        $this->response($result);
    }

    /**
     * 升级强手棋格子
     * @return void
     */
    public function upgradePlayerMonopolyLevelAction() {
        $activityId = (int)$this->post('activity_id' , 0);
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityMonopoly')->upgradePlayerMonopolyLevel($activityId);

        $this->response($result);
    }

    /**
     * 领取投掷次数奖励
     * @return void
     */
    public function receiveMonopolyScoreRewardAction() {
        $activityId = (int)$this->post('activity_id' , 0);
        $scoreRankId = (int)$this->post('score_rank_id' , 0);
        if(empty($activityId) || !tt_is_int($activityId) || empty($scoreRankId) || !tt_is_int($scoreRankId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityMonopoly')->receiveMonopolyScoreReward($activityId, $scoreRankId);

        $this->response($result);
    }

    /**
     * 重置强手棋
     * @return void
     */
    public function restPlayerMonopolyAction() {
        $activityId = (int)$this->post('activity_id' , 0);
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityMonopoly')->restPlayerMonopoly($activityId);

        $this->response($result);
    }

    /**
     * @desc 获得限时礼包列表
     * @throws Exception
     */
    public function getGiftTimeLimitListAction() {
        $activityId = (int)$this->get("activity_id", 0);
        $type       = (int)$this->get("type", 1);

        if(!tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getGiftTimeLimitList($activityId, $type);
        $this->response($result);
    }


    /**
     * @desc 购买限时礼包
     * @return void
     * @throws Exception
     */
    public function buyGiftTimeLimitAction() {
        $giftId = (int)$this->post("gift_id" , 0);

        if(!tt_is_int($giftId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->buyGiftTimeLimit($giftId);
        $this->response($result);
    }

    /**
     * @desc 九宫格活动详情
     * @return void
     * @throws Exception
     */
    public function getJiuGongGeActivityAction() {
        $activityId = (int)$this->post("activity_id" , 0);
        if(!tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityJiugongge')->getJiuGongGeActivity($activityId);
        $this->response($result);
    }

    /**
     * @desc 九宫格活单抽
     * @return void
     * @throws Exception
     */
    public function setNewJiuGongGeLotteryAction() {
        $activityId = (int)$this->post("activity_id" , 0);
        if(!tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityJiugongge')->setNewJiuGongGeLottery($activityId);
        $this->response($result);
    }

    /**
     * @desc 九宫格一键抽奖
     * @return void
     * @throws Exception
     */
    public function oneKeySetNewJiuGongGeLotteryAction() {
        E(Constant_Status::FUNCTION_CLOSED);
//        $activityId = (int)$this->post("activity_id" , 0);
//        if(!tt_is_int($activityId)){
//            E(Constant_Status::PARAM_ERROR);
//        }
//        $result = M('User_ActivityJiugongge')->oneKeySetNewJiuGongGeLottery($activityId);
//        $this->response($result);
    }

    /**
     * @desc 领取九宫格抽奖次数奖励
     * @return void
     * @throws Exception
     */
    public function receiveJiuGongGeNumRewardAction() {
        $activityId = (int)$this->post("activity_id" , 0);
        $num = (int)$this->post("num" , 0);
        if(!tt_is_int($activityId) || !tt_is_int($num)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityJiugongge')->receiveJiuGongGeNumReward($activityId, $num);
        $this->response($result);
    }

    /**
     * 巨星时刻首页
     */
    public function momentIndexAction() {
        $activityId = (int)$this->get("activity_id" , 0);
        if(!tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityMoment')->index($activityId);
        $this->response($result);
    }

    /**
     * 巨星时刻开启|关闭动画
     * @return void
     */
    public function momentCloseAction() {
        $activityId = (int)$this->post("activity_id" , 0);
        if(!tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityMoment')->closeAction($activityId);
        $this->response($result);
    }

    /**
     * 巨星时刻开启挑战
     */
    public function momentStartAction() {
        $activityId = (int)$this->post("activity_id" , 0);
        if(!tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityMoment')->start($activityId);
        $this->response($result);
    }

    /**
     * 巨星时刻10次挑战(跳过动画的单次挑战)
     */
    public function momentBatchStartAction() {
        $activityId = (int)$this->post("activity_id" , 0);
        $actionList = $this->post('action_list');
        $isOneTimes = (int)$this->post('is_one_times', 0);
        if(!tt_is_int($activityId) || empty($actionList) || !is_array($actionList)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityMoment')->batchStart($activityId, $actionList, $isOneTimes);
        $this->response($result);
    }

    /**
     * 巨星时刻阶段详情
     */
    public function momentStageAction() {
        $activityId = (int)$this->get("activity_id" , 0);
        if(!tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityMoment')->stage($activityId);
        $this->response($result);
    }

    /**
     * 巨星时刻选择得分方式
     */
    public function momentChoseAction() {
        $activityId = (int)$this->post("activity_id" , 0);
        $actionId = (int)$this->post("action_id" , 0);
        if(!tt_is_int($activityId) || !tt_is_int($actionId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityMoment')->chose($activityId, $actionId);
        $this->response($result);
    }

    /**
     * 巨星时刻奖励列表
     */
    public function momentRewardListAction() {
        $activityId = (int)$this->get("activity_id" , 0);
        $type = (int)$this->get("type" , 1);
        if(!tt_is_int($activityId) || !tt_is_int($type)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityMoment')->rewardList($activityId, $type);
        $this->response($result);
    }

    /**
     * 巨星时刻兑换奖励
     */
    public function momentRewardAction() {
        $activityId = (int)$this->post('activity_id');
        $rewardId = (int)$this->post('reward_id');
        if(!tt_is_int($activityId) || !tt_is_int($rewardId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityMoment')->momentReward($activityId, $rewardId);
        $this->response($result);
    }

    /**
     * 巨星时刻排行榜
     */
    public function momentRankListAction() {
        $activityId = (int)$this->get("activity_id" , 0);
        if(!tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityMoment')->rankList($activityId);
        $this->response($result);
    }

    /**
     * 排行榜奖励公共接口
     */
    public function rankRewardListAction() {
        $type = (int)$this->get("type" , 0);
        $subtype = (int)$this->get("subtype" , 0);
        $activityId = (int)$this->get('activity_id', 0);
        $result = M('User_Activity')->rankRewardList($type, $subtype, $activityId);
        $this->response($result);
    }

    /**
     * 球队保卫首页
     * @return void
     */
    public function getTeamDefenseIndexAction() {
        $activityId = (int)$this->get('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_ActivityTeamDefense')->getTeamDefenseIndex($activityId);

        $this->response($result);
    }

    /**
     * 球队保卫战关卡页
     * @return void
     */
    public function getTeamDefenseStageIndexAction() {
        $activityId = (int)$this->get('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_ActivityTeamDefense')->getTeamDefenseStageIndex($activityId);
        $this->response($result);
    }

    /**
     * 球队保卫排行榜奖励列表
     * @return void
     */
    public function teamDefenseRankRewardListAction() {
        $activityId = (int)$this->get('activity_id');
        $type = (int)$this->get('type');
        if(empty($activityId) || !tt_is_int($activityId) || empty($type) || !tt_is_int($type)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_ActivityTeamDefense')->teamDefenseRankRewardList($activityId, $type);

        $this->response($result);
    }

    /**
     * 球队保卫等级奖励列表
     * @return void
     */
    public function getTeamDefenseLevelRewardListAction() {
        $activityId = (int)$this->get('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityTeamDefense')->getTeamDefenseLevelRewardList($activityId);
        $this->response($result);
    }

    /**
     * 卡牌升级列表
     * @return void
     */
    public function getPlayerLineupCardsAction() {
        $activityId = (int)$this->get('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_ActivityTeamDefense')->getPlayerLineupCards($activityId);
        $this->response($result);
    }

    /**
     * 球队保卫升级卡牌
     * @return void
     */
    public function upgradeLineupCardsAction() {
        $activityId = (int)$this->post('activity_id');
        $pos = (int)$this->post('pos');
        $isTen = (int)$this->post('is_ten', 0);
        if(empty($activityId) || !tt_is_int($activityId) || empty($pos) || !tt_is_int($pos)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityTeamDefense')->upgradeLineupCards($activityId, $pos, $isTen);

        $this->response($result);
    }

    /**
     * 一键升级卡牌
     * @throws Exception
     */
    public function onKeyUpgradeLineupCardsAction() {
        $activityId = (int)$this->post('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityTeamDefense')->onKeyUpgradeLineupCards($activityId);

        $this->response($result);
    }

    /**
     * 球队保卫升级卡牌
     * @return void
     */
    public function receivedDefenseScoreRewardAction() {
        $activityId = (int)$this->post('activity_id');
        $pointsRewardId = (int)$this->post('id');
        $num = (int)$this->post('num', 1);
        if(empty($activityId) || !tt_is_int($activityId) || empty($pointsRewardId) || !tt_is_int($pointsRewardId) || empty($num) || !tt_is_int($num)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityTeamDefense')->receivedDefenseScoreReward($activityId, $pointsRewardId, $num);
        $this->response($result);
    }

    /**
     * 获取积分/开宝箱数量奖励列表
     * @return void
     */
    public function getTeamDefensePointsRewardListAction() {
        $activityId = (int)$this->get('activity_id');
        $type = (int)$this->get('type');
        if(empty($activityId) || !tt_is_int($activityId) || empty($type) || !tt_is_int($type)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_ActivityTeamDefense')->getTeamDefensePointsRewardList($activityId, $type);

        $this->response($result);
    }

    /**
     * 重置升级卡牌等级
     * @return void
     * @throws Exception
     */
    public function resetUpLineupCardsAction() {
        $activityId = (int)$this->post('activity_id');
        $pos = (int)$this->post('pos', 0);
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_ActivityTeamDefense')->resetUpLineupCards($activityId, $pos);
        $this->response($result);
    }

    /**
     * 清除冷却时间
     * @return void
     */
    public function resetBoxCoolingTimeAction() {
        $activityId = (int)$this->post('activity_id');
        $itemId = (int)$this->post('item_id');
        if(empty($activityId) || !tt_is_int($activityId) || !tt_is_int($itemId) || empty($itemId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_ActivityTeamDefense')->resetBoxCoolingTime($activityId, $itemId);
        $this->response($result);
    }

    /**
     * 玩家挑战
     * @return void
     */
    public function teamDefenseStageFightAction() {
        $activityId = (int)$this->post('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_ActivityTeamDefense')->teamDefenseStageFight($activityId);
        $this->response($result);
    }

    /**
     * 快速开球队保卫战宝箱
     * @return void
     * @throws Exception
     */
    public function teamDefenseOpenBoxAction() {
        $activityId = (int)$this->post('activity_id');
        $itemId = (int)$this->post('item_id', 0);
        $num = (int)$this->post('num', 0);
        if(empty($activityId) || !tt_is_int($activityId) || empty($itemId) || !tt_is_int($itemId) || empty($num)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_ActivityTeamDefense')->oneKeyOpenBox($activityId, $itemId, $num);
        $this->response($result);
    }

    /**
     * 快速挑战
     * @return void
     * @throws Exception
     */
    public function teamDefensefastFightAction() {
        $activityId = (int)$this->post('activity_id');
        $num = (int)$this->post('num', 0);
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_ActivityTeamDefense')->fastFight($activityId, $num);
        $this->response($result);
    }

    /**
     * 购买挑战次数
     * @return void
     */
    public function buyChallengeAction() {
        $activityId = (int)$this->post('activity_id');
        $num = (int)$this->post('num', 0);
        if(empty($activityId) || !tt_is_int($activityId) || empty($num) || !tt_is_int($num)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_ActivityTeamDefense')->buyChallenge($activityId, $num);
        $this->response($result);
    }

    /**
     * 球队保卫挂机
     * @throws Exception
     */
    public function getTeamDefenseOnHookInfoAction() {
        $activityId = (int)$this->get('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_ActivityTeamDefense')->getTeamDefenseOnHookInfo($activityId);
        $this->response($result);
    }

    /**
     * 领取挂机奖励
     * @throws Exception
     */
    public function gainTeamDefenseOnHookRewardAction() {
        $activityId = (int)$this->post('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_ActivityTeamDefense')->gainTeamDefenseOnHookReward($activityId);
        $this->response($result);
    }

    /**
     * 设置跳过动画
     * @throws Exception
     */
    public function setSkipChallengeAction() {
        $activityId = (int)$this->post('activity_id');
        $isSkip = (int)$this->post('is_skip');
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_ActivityTeamDefense')->setSkipChallenge($activityId, $isSkip);
        $this->response($result);
    }

    /**
     * 收集活动首页
     */
    public function getActivityGatherIndexAction() {
        $activityId = (int)$this->get('activity_id');
        $offset = (int)$this->get('offset', 0);
        $limit = (int)$this->get('limit', 15);
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_ActivityGather')->getActivityGatherIndex($activityId, $offset, $limit);
        $this->response($result);
    }

    /**
     * 收集活动奖励列表
     */
    public function getActivityGatherRewardListAction() {
        $activityId = (int)$this->get('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityGather')->getActivityGatherRewardList($activityId);
        $this->response($result);
    }

    /**
     * 领取收集活动奖励
     */
    public function receiveActivityGatherRewardAction() {
        $activityId = (int)$this->post('activity_id');
        $gatherRewardId = (int)$this->post('gather_reward_id');
        if(empty($activityId) || !tt_is_int($activityId) || empty($gatherRewardId) || !tt_is_int($gatherRewardId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_ActivityGather')->receiveActivityGatherReward($activityId, $gatherRewardId);
        $this->response($result);
    }

    /**
     * 单周卡牌数量收集奖励
     * @return void
     * @throws Exception
     */
    public function getGatherCardRewardAction() {
        $activityId = (int)$this->get('activity_id');
        $cardId = (int)$this->get('card_id');
        $type = (int)$this->get('type', 0);
        if(empty($activityId) || !tt_is_int($activityId) || empty($cardId) || !tt_is_int($cardId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityGather')->getGatherCardReward($activityId, $type, $cardId);
        $this->response($result);
    }

    /**
     * 领取单周卡牌数量收集奖励
     * @return void
     * @throws Exception
     */
    public function reveiveGatherCardRewardAction() {
        $activityId = (int)$this->post('activity_id');
        $cardRewardId = (int)$this->post('card_reward_id');
        if(empty($activityId) || !tt_is_int($activityId) || empty($cardRewardId) || !tt_is_int($cardRewardId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityGather')->reveiveGatherCardReward($activityId, $cardRewardId);
        $this->response($result);
    }

    /**
     * 一键领取卡牌数量奖励
     * @return void
     * @throws Exception
     */
    public function oneKeyReceiveCardRewardAction() {
        $activityId = (int)$this->post('activity_id');
        $cardType = (int)$this->post('card_type', 0);
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityGather')->oneKeyReceiveCardReward($activityId, $cardType);
        $this->response($result);
    }

    /**
     * @desc 收集活动卡牌组合奖励列表
     */
    public function getGatherUnionRewardListAction() {
        $activityId = (int)$this->get('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityGather')->getGatherUnionRewardList($activityId);
        $this->response($result);
    }

    /**
     * @desc 领取收集活动卡牌组合奖励
     */
    public function reveiveGatherUnionRewardAction() {
        $activityId     = (int)$this->post('activity_id');
        $unionRewardId  = (int)$this->post('union_reward_id');
        if(empty($activityId) || !tt_is_int($activityId) || empty($unionRewardId) || !tt_is_int($unionRewardId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_ActivityGather')->reveiveGatherUnionReward($activityId, $unionRewardId);
        $this->response($result);
    }

    /**
     * @desc 收集活动排行榜
     * @return void
     * @throws Exception
     */
    public function gatherRankListAction() {
        $activityId = (int) $this->get('activity_id', 0);
        $pageCount = (int) $this->get('page_count', 10);
        $lastIndexId = (int) $this->get('last_index_id', 0);
        $type = (int) $this->get('type', 0);
        if(!tt_is_int($activityId) || !tt_is_int($pageCount)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M("User_ActivityGather")->gatherRankList($activityId, $type, $pageCount, $lastIndexId);
        $this->response($result);
    }

    /**
     * @desc 收集活动奖励排行榜
     * @return void
     * @throws Exception
     */
    public function gatherRankRewardAction() {
        $activityId = (int) $this->get('activity_id', 0);
        $type = (int) $this->get('type', 0);
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityGather")->gatherRankReward($activityId, $type);
        $this->response($result);
    }

    /**
     * @desc 收集活动功能信息
     * @return void
     * @throws Exception
     */
    public function gatherFuncListAction() {
        $activityId = (int) $this->get('activity_id', 0);
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityGather")->gatherFuncList($activityId);
        $this->response($result);
    }

    /**
     * @desc 收集活动红点信息
     * @return void
     * @throws Exception
     */
    public function getGatherFlagInfoAction() {
        $activityId = (int) $this->get('activity_id', 0);
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityGather")->getGatherFlagInfo($activityId);
        $this->response($result);
    }

    /**
     * 圣诞大战首页
     * @throws Exception
     */
    public function getActivityChristmasIndexAction() {
        $activityId = (int)$this->get('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_ActivityChristmas')->getActivityChristmasIndex($activityId);
        $this->response($result);
    }

    /**
     * 圣诞大战首页
     * @throws Exception
     */
    public function activityChristmasVoteAction() {
        $activityId = (int)$this->post('activity_id');
        $christmasId = (int)$this->post('christmas_id');
        $npcId = (int)$this->post('npc_id');
        $num = (int)$this->post('num');
        if(empty($activityId) || !tt_is_int($activityId) || empty($christmasId) || !tt_is_int($christmasId) || empty($npcId) || !tt_is_int($npcId) || empty($num) || !tt_is_int($num)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_ActivityChristmas')->activityChristmasVote($activityId, $christmasId, $npcId, $num);
        $this->response($result);
    }

    /**
     * 圣诞大战榜单列表
     * @throws Exception
     */
    public function christmasRankListAction() {
        $activityId = (int)$this->get('activity_id');
        $npcId = (int)$this->get('npc_id');
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_ActivityChristmas')->christmasRankList($activityId, $npcId);
        $this->response($result);
    }

    /**
     * 贡献奖励
     * @throws Exception
     */
    public function christmasScoreRewardListAction() {
        $activityId = (int)$this->get('activity_id');
        $npcId = (int)$this->get('npc_id');
        $type = (int)$this->get('type', 1);//1阵营2个人
        if(empty($activityId) || !tt_is_int($activityId) || empty($npcId) || !tt_is_int($npcId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_ActivityChristmas')->christmasScoreRewardList($activityId, $npcId, $type);
        $this->response($result);
    }

    /**
     * 领取贡献奖励
     * @throws Exception
     */
    public function receiveChristmasPointsRewardAction() {
        $activityId = (int)$this->post('activity_id');
        $pointsId = (int)$this->post('points_id');
        if(empty($activityId) || !tt_is_int($activityId) || empty($pointsId) || !tt_is_int($pointsId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_ActivityChristmas')->receiveChristmasPointsReward($activityId, $pointsId);
        $this->response($result);
    }

    /**
     * 圣诞大战比赛前信息
     * @throws Exception
     */
    public function ActivityChristmasMatchDiffAction() {
        $matchId = (int)$this->get('match_id');
        if(empty($matchId) || !tt_is_int($matchId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_ActivityChristmas')->ActivityChristmasMatchDiff($matchId);
        $this->response($result);
    }

    /**
     * @desc 新手7日+14日子活动列表
     * @throws Exception
     */
    public function getNewHandSubListAction() {
        $pid = $this->get('id', 0);
        if(empty($pid) || !tt_is_int($pid)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getNewHandSubList($pid);
        $this->response($result);
    }

    /**
     * @desc 领取任务奖励
     * @throws Exception
     */
    public function gainNewHandTaskRewardAction(){
        $taskId = $this->post("task_id");
        if (empty($taskId) || !tt_is_int($taskId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->gainNewHandTaskReward($taskId);

        $this->response($result);
    }

    /**
     * @desc 领取新手每日签到奖励
     * @throws Exception
     */
    public function gainNewHandDaySignRewardAction(){
        $daySignId = $this->post("day_sign_id");
        if (empty($daySignId) || !tt_is_int($daySignId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->gainNewHandDaySignReward($daySignId);

        $this->response($result);
    }


    /**
     * [gachaponAction 扭蛋机活动主页]
     * @Author: Lvzhaoxing
     * @Time: 2024/1/19   17:44
     */
    public function gachaponAction(){
        $activityId = $this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityGachapon')->gachapon($activityId);
        $this->response($result);
    }

    /**
     * [myGachaponAction 我的抽奖]
     * @Author: Lvzhaoxing
     * @Time: 2024/1/22   20:24
     */
    public function myGachaponAction(){
        $activityId = $this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityGachapon')->myGachapon($activityId);
        $this->response($result);
    }

    /**
     * [gachaponDrawAction 抽取扭蛋机1次]
     * @Author: Lvzhaoxing
     * @Time: 2024/1/22   14:59
     */
    public function gachaponDrawAction(){
        $activityId = $this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityGachapon')->gachaponDraw($activityId, 1);
        $this->response($result);
    }

    /**
     * [gachaponFiveDrawAction 抽取扭蛋机5次]
     * @Author: Lvzhaoxing
     * @Time: 2024/1/22   15:00
     */
    public function gachaponFiveDrawAction(){
        $activityId = $this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityGachapon')->gachaponDraw($activityId, 5);
        $this->response($result);
    }

    /**
     * [receiveGachaponAction 扭蛋机领取我的奖励]
     * @Author: Lvzhaoxing
     * @Time: 2024/1/22   20:40
     */
    public function receiveGachaponAction(){
        $activityId = $this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityGachapon')->receiveGachapon($activityId);
        $this->response($result);
    }

    /**
     * [gachaponRewardAction 扭蛋机奖励预览]
     * @Author: Lvzhaoxing
     * @Time: 2024/1/23   17:26
     */
    public function gachaponRewardAction(){
        $activityId = $this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityGachapon')->gachaponReward($activityId);
        $this->response($result);
    }


    /**
     * @desc 集字活动首页
     * @throws Exception
     */
    public function activityCollectIndexAction() {
        $id = $this->get('id', 0);
        if(empty($id) || !tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityCollectFont')->activityCollectIndex($id);
        $this->response($result);
    }

    /**
     * @desc 领取任务奖励
     * @throws Exception
     */
    public function exchangeCollectRewardAction(){
        $activityId = $this->post("id");
        $collectFontId = $this->post("collect_font_id");
        $num = (int)$this->post("num", 1);
        if (empty($activityId) || !tt_is_int($activityId) || empty($collectFontId) || !tt_is_int($collectFontId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_ActivityCollectFont')->exchangeCollectReward($activityId, $collectFontId, $num);

        $this->response($result);
    }

    /**
     * 全明星首页
     */
    public function allStarIndexAction() {
        $activityId = $this->post('activity_id', 0);
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityAllStar')->index($activityId);
        $this->response($result);
    }

    /**
     * 全明星替补阶段首页
     */
    public function allStarIndex2Action() {
        $activityId = $this->post('activity_id', 0);
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityAllStar')->substituteIndex($activityId);
        $this->response($result);
    }

    /**
     * 全明星第一阶段轮次阵容列表
     */
    public function allStarGetLineupAction() {
        $activityId = $this->post('activity_id', 0);
        $round = (int)$this->post('round', 0);
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityAllStar')->getLineup($activityId, $round);
        $this->response($result);
    }

    /**
     * 全明星球员池列表
     */
    public function allStarGetCardListAction() {
        $activityId = $this->post('activity_id', 0);
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityAllStar')->getCardList($activityId);
        $this->response($result);
    }

    /**
     * 全明星第一阶段轮次布阵
     */
    public function allStarSetLineupAction() {
        $activityId = $this->post('activity_id', 0);
        $cards = $this->post('cards', array());//格式[1 => [1,2,3,0,0], 2 => [4,5,0,0,0]] 1=东 2=西 前2位是后场 后3位是前场
        if(!tt_is_int($activityId) || empty($cards) || !is_array($cards) ||
            empty($cards[1]) || empty($cards[2]) || count($cards[1]) != 5 || count($cards[2]) != 5) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityAllStar')->setLineup($activityId, $cards);
        $this->response($result);
    }

    /**
     * 全明星第一阶段复制阵容
     */
    public function allStarCopyLineupAction() {
        $activityId = $this->post('activity_id', 0);
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityAllStar')->copyLineup($activityId);
        $this->response($result);
    }

    /**
     * 全明星第一阶段海选投票
     */
    public function allStarAuditionVoteAction() {
        $activityId = $this->post('activity_id', 0);
        $num = (int)$this->post('num', 0);
        if(!tt_is_int($activityId) || !tt_is_int($num)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityAllStar')->auditionVote($activityId, $num);
        $this->response($result);
    }

    /**
     * 全明星评选结果展示
     */
    public function allStarGetRoundResultAction() {
        $activityId = $this->post('activity_id', 0);
        $division = $this->post('division', 0);
        $position = $this->post('position', 0);
        $round = $this->post('round', 0);
        if(empty($activityId) || !tt_is_int($activityId)|| empty($division) || empty($position)
            || !tt_is_int($division) || !tt_is_int($position) || !tt_is_int($round) || !tt_is_int($round)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityAllStar')->getRoundResult($activityId, $division, $position, $round);
        $this->response($result);
    }

    /**
     * 首发预览
     */
    public function allStarVotePreviewAction() {
        $activityId = $this->get('activity_id', 0);
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityAllStar')->votePreview($activityId);
        $this->response($result);
    }

    /**
     * 全明星刷新替补
     * @throws Exception
     */
    public function allStarFreshAction() {
        $activityId = $this->post('activity_id', 0);
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityAllStar')->substituteFresh($activityId);
        $this->response($result);
    }

    /**
     * 全明星替补投票(支持)
     */
    public function allStarSubstituteVoteAction() {
        $activityId = $this->post('activity_id', 0);
        $cardId = $this->post('card_id', 0);
        $num = $this->post('num', 1);
        if(!tt_is_int($activityId) || !tt_is_int($cardId) || !tt_is_int($num)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $num = min($num, 200);  //最多不能超过200票
        $result = M('User_ActivityAllStar')->substituteVote($activityId, $cardId, $num);
        $this->response($result);
    }

    /**
     * 替补评选结果排序
     */
    public function allStarSubstituteRankListAction() {
        $activityId = $this->post('activity_id', 0);
        $division = $this->post('division', 1);
        if(!tt_is_int($activityId) || !tt_is_int($division)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityAllStar')->substituteRankList($activityId, $division);
        $this->response($result);
    }

    /**
     * 全明星替补预览
     */
    public function allStarSubstitutePreviewAction() {
        $activityId = $this->get('activity_id', 0);
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityAllStar')->substitutePreview($activityId);
        $this->response($result);
    }

    /**
     * 全明星阵营支持首页
     */
    public function allStarSupportIndexAction() {
        $activityId = $this->post('activity_id', 0);
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityAllStar')->supportIndex($activityId);
        $this->response($result);
    }

    /**
     * 全明星阵营支持
     */
    public function allStarSupportAction() {
        $activityId = $this->post('activity_id', 0);
        $division = $this->post('division', 1);
        $num = $this->post('num', 1);
        if(!tt_is_int($activityId) || !tt_is_int($division) || !tt_is_int($num)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityAllStar')->support($activityId, $division, $num);
        $this->response($result);
    }

    /**
     * 全明星阵容列表
     */
    public function allStarLineupAction() {
        $activityId = $this->get('activity_id', 0);
        $division = $this->get('division', 1);
        $result = M('User_ActivityAllStar')->lineup($activityId, $division);
        $this->response($result);
    }

    /**
     * 全明星阵容对比
     * @return void
     */
    public function allStarMatchDiffAction() {
        $matchId = $this->get('match_id', 0);
        $result = M('User_ActivityAllStar')->matchDiff($matchId);
        $this->response($result);
    }

    /**
     * 全明星投票排行榜列表
     */
    public function allStarVoteRankListAction() {
        $activityId = $this->get('activity_id', 0);
        $stage = $this->get('stage', 0);
        $round = (int)$this->get('round', 0);
        if(empty($activityId) || !tt_is_int($activityId) || empty($stage) || !tt_is_int($stage)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityAllStar')->getVoteRankList($activityId, $stage, $round);
        $this->response($result);
    }

    /**
     * 全明星贡献奖励展示面板
     */
    public function allStarShowGrowRewardAction() {
        $activityId = (int)$this->post('activity_id' , 0);
        $division = (int)$this->post('division' , 1);
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityAllStar')->showRewardInfo($activityId, $division);
        $this->response($result);
    }

    /**
     * 全明星贡献奖励列表
     */
    public function allStarGrowRewardListAction() {
        $activityId = (int)$this->post('activity_id' , 0);
        $division = (int)$this->post('division' , 1);
        $type = (int)$this->post('type' , 0);
        if(empty($activityId) || !tt_is_int($activityId) || empty($type) || !tt_is_int($type)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityAllStar')->getGrowRewardList($activityId, $division, $type);
        $this->response($result);
    }

    /**
     * 全明星领取贡献奖励
     */
    public function allStarGrowRewardAction() {
        $activityId = (int)$this->post('activity_id' , 0);
        $rewardId = (int)$this->post('reward_id' , 0);
        if(empty($activityId) || !tt_is_int($activityId) || empty($rewardId) || !tt_is_int($rewardId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityAllStar')->getGrowReward($activityId, $rewardId);
        $this->response($result);
    }

    /**
     * [amassFortunesAction 招财进宝]
     * @Author: Lvzhaoxing
     * @Time: 2024/1/24   20:31
     */
    public function amassFortunesAction(){
        $activityId = $this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Activity')->amassFortunes($activityId);
        $this->response($result);
    }

    /**
     * [buyAmassFortunesAction 购买招财进宝]
     * @Author: Lvzhaoxing
     * @Time: 2024/1/25   13:23
     */
    public function buyAmassFortunesAction(){
        $activityId = $this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Activity')->buyAmassFortunes($activityId);
        $this->response($result);
    }

    /**
     * [getActivityAmassFortunesRollListAction 购买招财进宝名单]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/1/25   16:28
     */
    public function getActivityAmassFortunesRollListAction(){
        $activityId = $this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Activity')->getActivityAmassFortunesRollList($activityId);
        $this->response($result);
    }

    /**
     * [blindBoxAction 盲盒活动]
     * @Author: Lvzhaoxing
     * @Time: 2024/1/26   14:43
     */
    public function blindBoxAction(){
        $activityId = $this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityBlindBox')->blindBox($activityId);
        $this->response($result);
    }

    /**
     * [blindBoxDetailAction 盲盒箱子内容]
     * @Author: Lvzhaoxing
     * @Time: 2024/1/26   15:34
     */
    public function blindBoxDetailAction(){
        $boxId = $this->post('box_id', 0);
        if(empty($boxId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityBlindBox')->blindBoxDetail($boxId);
        $this->response($result);
    }

    /**
     * [drawBlindBoxAction 抽盲盒1次]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/1/26   18:05
     */
    public function drawBlindBoxAction(){
        $boxId = $this->post('box_id', 0);
        if(empty($boxId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityBlindBox')->drawBlindBox($boxId, 1);
        $this->response($result);
    }

    /**
     * [drawBlindBoxTenAction 抽盲盒10次]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/1/26   18:05
     */
    public function drawBlindBoxTenAction(){
        $boxId = $this->post('box_id', 0);
        if(empty($boxId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityBlindBox')->drawBlindBox($boxId, 10);
        $this->response($result);
    }

    /**
     * [drawBlindBoxAllAction 抽盲盒所有]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/1/26   18:05
     */
    public function drawBlindBoxAllAction(){
        $boxId = $this->post('box_id', 0);
        if(empty($boxId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityBlindBox')->drawBlindBoxMax($boxId);
        $this->response($result);
    }

    /**
     * [drawBlindBoxAfterAction 盲盒触发全服红点]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/3/5   21:03
     */
    public function drawBlindBoxAfterAction(){
        $boxId = $this->post('box_id', 0);
        if(empty($boxId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityBlindBox')->drawBlindBoxAfter($boxId);
        $this->response($result);
    }

    /**
     * [drawBlindBoxRewardListAction 盲盒任务奖励]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/1/30   15:03
     */
    public function drawBlindBoxRewardListAction(){
        $boxId = $this->post('box_id', 0);
        if(empty($boxId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $type = $this->post('type', 1);
        if($type != 2){
            $type = 1;
        }
        $result = M('User_ActivityBlindBox')->drawBlindBoxRewardList($boxId, $type);
        $this->response($result);
    }

    /**
     * [drawBlindBoxRewardAction 领取盲盒任务奖励]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/1/30   15:06
     */
    public function drawBlindBoxRewardAction(){
        $id = $this->post('id', 0);
        if(empty($id)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityBlindBox')->drawBlindBoxReward($id);
        $this->response($result);
    }

    /**
     * [newBlindBoxAction 新盲盒活动]
     * @Author: Lvzhaoxing
     * @Time: 2024/1/26   14:43
     */
    public function newBlindBoxAction(){
        $activityId = $this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityNewBlindBox')->blindBox($activityId);
        $this->response($result);
    }

    /**
     * [drawNewBlindBoxAction 抽盲盒1次]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/1/26   18:05
     */
    public function drawNewBlindBoxAction(){
        $boxId = $this->post('box_id', 0);
        if(empty($boxId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityNewBlindBox')->drawBlindBox($boxId, 1);
        $this->response($result);
    }

    /**
     * [drawNewBlindBoxTenAction 抽盲盒10次]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/1/26   18:05
     */
    public function drawNewBlindBoxTenAction(){
        $boxId = $this->post('box_id', 0);
        if(empty($boxId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityNewBlindBox')->drawBlindBox($boxId, 10);
        $this->response($result);
    }

    /**
     * [drawNewBlindBoxRewardListAction 新盲盒任务奖励]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/1/30   15:03
     */
    public function drawNewBlindBoxRewardListAction(){
        $boxId = $this->post('box_id', 0);
        if(empty($boxId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $type = $this->post('type', 1);
        if($type != 2){
            $type = 1;
        }
        $result = M('User_ActivityNewBlindBox')->drawBlindBoxRewardList($boxId, $type);
        $this->response($result);
    }


    /**
     * 获取闯关通行证列表
     * @throws Exception
     */
    public function getStagePassportListAction(){
        $activityId = $this->get("activity_id");
        if (empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityStagePassport')->getStagePassportList($activityId);

        $this->response($result);
    }

    /**
     * 领取通行证奖励
     * @throws Exception
     */
    public function receiveStagePassportRewardAction(){
        $activityId = $this->post('activity_id', 0);
        if (empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityStagePassport')->receiveStagePassportReward($activityId);

        $this->response($result);
    }

    /**
     * 购买特别通行证
     * @throws Exception
     */
    public function buyStagePassportAction(){
        $activityId = $this->post('activity_id', 0);
        $categoryId = $this->post("category_id");
        if (empty($activityId) || !tt_is_int($activityId) || empty($categoryId) || !tt_is_int($categoryId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $extra = array(
            'channel' => $this->post("channel", ''),
            'mode' => $this->post("mode", ''),
            'uri' => $this->post("redirect_web_uri", ''),
            'platform' => $this->post('platform', ''),
            'tx_extra' => $this->post('extra', ''),
        );

        $result = M('User_ActivityStagePassport')->buyStagePassport($activityId, $categoryId, $extra);
        $this->response($result);
    }

    /**
     * 检查玩家是否可以触发礼包
     */
    public function checkAddTypeTriggerGiftAction(){
        $type = $this->post('type', 0);
        if (empty($type) || !tt_is_int($type)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = array();
        if(in_array($type, array(Model_User_ActivityTriggerGift::TRIGGER_TYPE_LOGIN_DAY , Model_User_ActivityTriggerGift::TRIGGER_TYPE_LOGIN_WEEK ))){
            $this->response($result);
        }
        $result = M('User_ActivityTriggerGift')->checkAddTypeTriggerGift($type);
        $this->response($result);
    }

    //商业投资首页
    public function businessIndexAction() {
        $activityId = (int) $this->post('activity_id', 0);
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityInvest")->businessIndex($activityId);
        $this->response($result);
    }

    //购买商业投资
    public function buyBusinessAction() {
        $activityId = (int) $this->post('activity_id', 0);
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityInvest")->buyBusiness($activityId);
        $this->response($result);
    }

    //商业投资领奖
    public function rewardBusinessAction() {
        $activityId = (int) $this->post('activity_id', 0);
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityInvest")->rewardBusiness($activityId);
        $this->response($result);
    }

    //风险投资首页
    public function rishIndexAction() {
        $activityId = (int) $this->post('activity_id', 0);
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityInvest")->rishIndex($activityId);
        $this->response($result);
    }

    //购买风险投资
    public function buyRiskAction() {
        $activityId = (int) $this->post('activity_id', 0);
        $num = (int) $this->post('num', 0);

        if(!tt_is_int($activityId) || !tt_is_int($num)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityInvest")->buyRisk($activityId, $num);
        $this->response($result);
    }

    //消耗资源获得积分排名活动-首页
    public function resScoreIndexAction() {
        $activityId = (int) $this->post('activity_id', 0);
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityResourceScore")->resScoreIndex($activityId, 5,0);
        $this->response($result);
    }

    //消耗资源获得积分排名活动-全部排行榜-分页
    public function resScoreRankAction() {
        $activityId = (int) $this->post('activity_id', 0);
        $pageCount = (int) $this->post('page_count', 10);
        $lastIndexId = (int) $this->post('last_index_id', 0);
        if(!tt_is_int($activityId) || !tt_is_int($pageCount)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityResourceScore")->resScoreIndex($activityId, $pageCount, $lastIndexId);
        $this->response($result);
    }

    //消耗资源获得积分排名活动-奖励预览
    public function resScoreRewardListAction() {
        $activityId = (int) $this->post('activity_id', 0);
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityResourceScore")->resScoreRewardList($activityId);
        $this->response($result);
    }

    //消耗资源获得积分排名活动-成就列表
    public function resScoreAchievementAction() {
        $activityId = (int) $this->post('activity_id', 0);
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityResourceScore")->resScoreAchievement($activityId);
        $this->response($result);
    }

    //消耗资源获得积分排名活动-成就领奖
    public function rewardResScoreAchievementAction() {
        $id = (int) $this->post('id', 0);
        if(!tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityResourceScore")->rewardResScoreAchievement($id);
        $this->response($result);
    }

    //球员集结活动-首页
    public function chequerIndexAction() {
        $activityId = (int) $this->post('activity_id', 0);
        $round = (int) $this->post('round', 0);
        if(!tt_is_int($activityId) ) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityChequer")->chequerIndex($activityId, $round);
        $this->response($result);
    }


    //球员集结活动-解锁单个格子
    public function chequerUnlockAction() {
        $activityId = (int) $this->post('activity_id', 0);
        $round = (int) $this->post('round', 0);
        $num = (int) $this->post('num', 0);
        if(!tt_is_int($activityId) || !tt_is_int($round)  || !tt_is_int($num)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityChequer")->chequerUnlock($activityId, $round, $num);
        $this->response($result);
    }

    //球员集结活动-一键解锁本轮剩余格子
    public function chequerOnekeyUnlockAction() {
        $activityId = (int) $this->post('activity_id', 0);
        $round = (int) $this->post('round', 0);
        if(!tt_is_int($activityId) || !tt_is_int($round)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityChequer")->chequerOnekeyUnlock($activityId, $round);
        $this->response($result);
    }

    //球员集结活动-前往下一轮
    public function chequerNextRoundAction() {
        $activityId = (int) $this->post('activity_id', 0);
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityChequer")->chequerNextRound($activityId);
        $this->response($result);
    }

    //球员集结活动-本轮奖励预览
    public function chequerRoundRewardListAction() {
        $activityId = (int) $this->post('activity_id', 0);
        $round = (int) $this->post('round', 0);
        if(!tt_is_int($activityId) || !tt_is_int($round)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityChequer")->chequerRoundRewardList($activityId, $round);
        $this->response($result);
    }

    //球员集结活动-积分排行榜-分页
    public function chequerRankListAction() {
        $activityId = (int) $this->post('activity_id', 0);
        $pageCount = (int) $this->post('page_count', 10);
        $lastIndexId = (int) $this->post('last_index_id', 0);
        if(!tt_is_int($activityId) || !tt_is_int($pageCount)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityChequer")->chequerRankList($activityId, $pageCount, $lastIndexId);
        $this->response($result);
    }

    //球员集结活动-排名奖励列表
    public function chequerRankRewardAction() {
        $activityId = (int) $this->post('activity_id', 0);
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityChequer")->chequerRankReward($activityId);
        $this->response($result);
    }

    //球员集结活动-挑战任务列表
    public function chequerProgressAction() {
        $activityId = (int) $this->post('activity_id', 0);
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityChequer")->chequerProgress($activityId);
        $this->response($result);
    }

    //球员集结活动-挑战任务领奖
    public function chequerRewardProgressAction() {
        $id = (int) $this->post('id', 0);
        if(!tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityChequer")->chequerRewardProgress($id);
        $this->response($result);
    }

    //训练营活动-挑战任务列表
    public function wheelProgressAction() {
        $activityId = (int) $this->post('activity_id', 0);
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_Wheel")->wheelProgress($activityId);
        $this->response($result);
    }

    //训练营活动-挑战任务领奖
    public function wheelRewardProgressAction() {
        $id = (int) $this->post('id', 0);
        if(!tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_Wheel")->wheelRewardProgress($id);
        $this->response($result);
    }

    //训练营活动-开服活动周期开启计划
    public function getOpenWheelActivityAction() {
        $activityId = (int) $this->post('activity_id', 0);
        $result = M("User_Wheel")->getOpenWheelActivity($activityId);
        $this->response($result);
    }

    //球员集结活动-每一轮奖励
    public function chequerRoundListAction() {
        $activityId = (int) $this->post('activity_id', 0);
        if(!tt_is_int($activityId) ) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityChequer")->chequerRoundList($activityId);
        $this->response($result);
    }

    //球员集结活动-选择本轮大奖
    public function chequerSelectJackpotAction() {
        $activityId = (int) $this->post('activity_id', 0);
        $selectId = (int) $this->post('select_id', 0);
        if(!tt_is_int($activityId) || !tt_is_int($selectId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityChequer")->selectJackpot($activityId, $selectId);
        $this->response($result);
    }

    //球员集结活动-本轮可选大奖列表
    public function chequerRoundJackpotListAction() {
        $activityId = (int) $this->post('activity_id', 0);
        $round = (int) $this->post('round', 0);
        if(!tt_is_int($activityId) || !tt_is_int($round)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityChequer")->chequerRoundJackpotList($activityId, $round);
        $this->response($result);
    }



    /**
     * @desc 联合特训首页
     * @return void
     * @throws Exception
     */
    public function unionTrainIndexAction(){
        $activityId = (int) $this->get('activity_id', 0);
        if(!tt_is_int($activityId) ) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityUnionTrain")->unionTrainIndex($activityId);
        $this->response($result);
    }

    /**
     * @desc 联合特训转盘
     * @return void
     * @throws Exception
     */
    public function unionTrainWheelAction(){
        $activityId = (int) $this->post('activity_id', 0);
        $num = (int) $this->post('num', 1);

        if(!tt_is_int($activityId) || !tt_is_int($num)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityUnionTrain")->wheel($activityId, $num);
        $this->response($result);
    }

    /**
     * @desc 联合特训重置
     * @return void
     * @throws Exception
     */
    public function unionTrainResetAction(){
        $activityId = (int) $this->post('activity_id', 0);
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityUnionTrain")->reset($activityId);
        $this->response($result);
    }

    /**
     * @desc 获得联合特训奖励信息
     * @throws Exception
     */
    public function getUnionTrainRewardInfoAction(){
        $activityId = (int) $this->get('activity_id', 0);
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityUnionTrain")->getUnionTrainRewardInfo($activityId);

        $this->response($result);
    }

    /**
     * @desc 联合特训排行榜
     * @return void
     * @throws Exception
     */
    public function unionTrainRankListAction() {
        $activityId = (int) $this->get('activity_id', 0);
        $pageCount = (int) $this->get('page_count', 10);
        $lastIndexId = (int) $this->get('last_index_id', 0);
        if(!tt_is_int($activityId) || !tt_is_int($pageCount)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M("User_ActivityUnionTrain")->unionTrainRankList($activityId, $pageCount, $lastIndexId);
        $this->response($result);
    }

    /**
     * @desc 联合特训奖励排行榜
     * @return void
     * @throws Exception
     */
    public function unionTrainRankRewardAction() {
        $activityId = (int) $this->get('activity_id', 0);
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityUnionTrain")->unionTrainRankReward($activityId);
        $this->response($result);
    }

    /**
     * @desc 获取联合特训挑战列表
     * @throws Exception
     */
    public function unionTrainProgressAction() {
        $activityId = (int) $this->get('activity_id', 0);
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityUnionTrain")->unionTrainProgress($activityId);
        $this->response($result);
    }

    /**
     * @desc 领取联合特训挑战奖励
     * @throws Exception
     */
    public function unionTrainRewardProgressAction() {
        $id = (int) $this->post('id', 0);
        if(!tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityUnionTrain")->unionTrainRewardProgress($id);
        $this->response($result);
    }

    /**
     * 获取转盘合辑列表
     * @throws Exception
     */
    public function getWheelCollectionListAction(){
        $activityId = (int)$this->post('activity_id', 0);
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Wheel')->getWheelCollectionList($activityId);
        $this->response($result);
    }

    /**
     * 获取淘宝二楼登录活动id
     */
    public function taobaoCeilingActivityAction(){
        $result = M("User_Activity")->taobaoCeilingActivity();
        $this->response($result);
    }

    /**
     * 获取合服活动的子活动集合
     * @throws Exception
     */
    public function getMergeSubListAction() {
        $pid = (int)$this->post('activity_id', 0);
        if(empty($pid) || !tt_is_int($pid)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityMergeServer')->getMergeSubList($pid);
        $this->response($result);
    }

    //合服助力活动-首页 && 全服累积积分奖励列表
    public function resScoreServerProgressAction() {
        $activityId = (int) $this->post('activity_id', 0);
        if(!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityResourceScore")->serverProgress($activityId);
        $this->response($result);
    }

    //合服助力活动-本服进度领奖
    public function resScoreRewardserverProgressAction() {
        $id = (int) $this->post('id', 0);
        if(!tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_ActivityResourceScore")->rewardserverProgress($id);
        $this->response($result);
    }

    /**
     * 活动详情
     */
    public function infoAction() {
        $activityId = $this->post('activity_id', 0);
        if (!tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->info($activityId);
        $this->response($result);
    }

    /**
     * 获取首充礼包列表
     * @return void
     * @throws Exception
     */
    public function getFirstPayGiftListAction() {
        $activityId = $this->get('activity_id');
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityFirstPayGift')->getFirstPayGiftList($activityId);
        $this->response($result);
    }

    /**
     * 领取首充礼包奖励
     * @return void
     * @throws Exception
     */
    public function receiveFirstPayGiftRewardAction() {
        $activityId = $this->post('activity_id');
        $id = $this->post('id');
        $day = $this->post('day');
        if(empty($activityId) || !tt_is_int($activityId) || empty($id) || !tt_is_int($id) || empty($day) || !tt_is_int($day)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityFirstPayGift')->receiveFirstPayGiftReward($activityId, $id, $day);
        $this->response($result);
    }

    /**
     * 购买首充礼包
     * @return void
     * @throws Exception
     */
    public function buyFirstPayGiftAction() {
        $activityId = (int)$this->post("activity_id");
        $id = (int)$this->post("id");
        if(empty($activityId) || !tt_is_int($activityId) || empty($id) || !tt_is_int($id)){
            E(Constant_Status::PARAM_ERROR);
        }
        $extraParam = array(
            'channel' => $this->post("channel", ''),
            'mode' => $this->post("mode", ''),
            'uri' => $this->post("redirect_web_uri", ''),
            'platform' => $this->post('platform', ''),
            'tx_extra' => $this->post('extra', ''),
        );

        $result = M('User_ActivityFirstPayGift')->buyFirstPayGift($activityId, $id, $extraParam);
        $this->response($result);
    }

    //自选礼包首页
    public function optionalGiftIndexAction(){
        $activityId = $this->post('activity_id', 0);
        if (empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityOptionalGift')->optionalGiftIndex($activityId);
        $this->response($result);
    }

    //获取可选礼包奖励列表
    public function getOptionalGiftListAction(){
        $id = $this->post('id', 0);
        $num = $this->post('num', 0);
        if (empty($id) || !tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if (empty($num) || !tt_is_int($num)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityOptionalGift')->getOptionalGiftList($id, $num);
        $this->response($result);
    }

    //选择自选礼包奖励(多选)
    public function selectOptionalGiftAction(){
        $id = $this->post('id', 0);
        $selectIds = $this->post('select_ids', array());
        if (empty($id) || !tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if (empty($selectIds) || !is_array($selectIds)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityOptionalGift')->selectOptionalGift($id, $selectIds);
        $this->response($result);
    }

    //购买自选礼包
    public function buyOptionalGiftAction(){
        $id = $this->post('id', 0);
        if (empty($id) || !tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityOptionalGift')->buyOptionalGift($id);
        $this->response($result);
    }

    /**
     * 获取活动闯关活动合辑
     * @throws Exception
     */
    public function getStageCollectionListAction(){
        $activityId = (int)$this->post('activity_id', 0);
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Wheel')->getWheelCollectionList($activityId);
        $this->response($result);
    }

    /**
     * 吉星高照首页
     * @throws Exception
     */
    public function auspiciousStarIndexAction(){
        $activityId = (int)$this->post('activity_id', 0);
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityAuspiciousStar')->index($activityId);
        $this->response($result);
    }

    /**
     * 吉星高照抽奖
     * @throws Exception
     */
    public function auspiciousStarDrawAction(){
        $activityDetailId = (int)$this->post('id', 0);
        if(empty($activityDetailId) || !tt_is_int($activityDetailId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityAuspiciousStar')->draw($activityDetailId);
        $this->response($result);
    }


    /*
     * 资源不足特惠礼包
     */
    public function getResourceGiftAction(){
        $type = (int)$this->post('type', 0);
        $itemId = (int)$this->post('item_id', 0);
        if(empty($type)){
            E(Constant_Status::PARAM_ERROR);
        }
        if($type == 100 && empty($itemId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityGift')->getResourceGift($type, $itemId);
        return $this->response($result);
    }

    /*
     * 心想事成活动
     */
    public function ArmBanditIndexAction(){
        $activityId = (int)$this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityArmBandit')->index($activityId);
        return $this->response($result);
    }

    /*
     * 心想事成奖励列表
     */
    public function getArmBanditRewardListAction(){
        $activityId = (int)$this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityArmBandit')->getArmBanditRewardList($activityId);
        return $this->response($result);
    }

    /*
     * 心想事成抽包
     */
    public function drawArmBandAction(){
        $activityId = (int)$this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $num = (int)$this->post('num', 0);
        if(!in_array($num, [1, 10])){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityArmBandit')->drawArmBand($activityId, $num);
        return $this->response($result);
    }

    /**
     * @desc 重置招募奖励
     * @return void
     * @throws Exception
     */
    public function resetCardShopRewardAction(){
        $activityId = (int)$this->post('activity_id', 0);
        $cardShopType = (int)$this->post('card_shop_type', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->resetCardShopReward($activityId, $cardShopType);
        $this->response($result);
    }

    /*
     * 新版扭蛋
     */
    public function newGachaponAction(){
        $activityId = (int)$this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityNewGachapon')->gachapon($activityId);
        $this->response($result);
    }

    /*
     * 领取新版扭蛋进度奖励
     */
    public function receiveNewGachaponPointsRewardAction(){
        $activityId = (int)$this->post('activity_id', 0);
        $points = (int)$this->post("points", 0); // 次数
        if (empty($points) || empty($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityNewGachapon')->receivePointsReward($activityId, $points);
        $this->response($result);
    }

    /*
     * 新版扭蛋抽奖
     */
    public function newGachaponDrawAction(){
        $activityId = (int)$this->post('activity_id', 0);
        $num = (int)$this->post('num', 0);
        if(empty($activityId) || empty($num) || !in_array($num, [1, 10])){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivityNewGachapon')->gachaponDraw($activityId, $num);
        $this->response($result);
    }

    /******************************************* NBA2改版 达人冲刺活动 *******************************************/

    /**
     * 达人冲刺活动首页
     * @throws Exception
     */
    public function getActivitySprintIndexAction() {
        $activityId = (int)$this->get('activity_id', 0);
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivitySprint')->getActivitySprintIndex($activityId);
        $this->response($result);
    }
  /**
     * 领取冲刺进度奖励
     * @throws Exception
     */
    public function receiveActivitySprintProgressRewardAction() {
        $activityId  = (int)$this->post('activity_id', 0);
        $progressId  = (int)$this->post('progress_id', 0);
        // 保留兼容性：优先读取 progress_id，若无则读取前端传的 task_id
        if (empty($progressId)) {
            $progressId = (int)$this->post('task_id', 0);
        }
        if(empty($activityId) || !tt_is_int($activityId) || empty($progressId) || !tt_is_int($progressId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_ActivitySprint')->receiveSprintProgressReward($activityId, $progressId);
        $this->response($result);
    }



}