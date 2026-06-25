<?php
/**
 * 校验渠道登录凭据，生成本地用户凭据
 * Class PlatformController
 */

class PlayerController extends Parent_Controller_UserCommon {
    /**
     * 请求前过滤: 检查功能是否开启
     * @throws Exception
     */
    public function init(){
        parent::init();
        $currAction = $this->getRequest()->getActionName();
        //检查接口
        $filters = array(
            'signteam' , 'addguide' , 'randomname'
        );
        if(in_array($currAction, $filters)){
            $player = Redis("Player")->getPlayerById($this->playerId, array("server_id"));
            $staticServer = Static_Data::getServerInfo($player['server_id']);
        }
    }


    /**
     * 进入游戏(只是选择账号，可能数据还没加载到REDIS)
     */
    public function startAction() {
        $userCode = $this->post('user_code', '');
        if(empty($userCode)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Player')->start($userCode);
        $this->response($result);
    }

    /**
     * 获取长连接信息
     */
    public function loadingAction() {
        $result = M('User_Player')->loading();
        $this->response($result);
    }

    /**
     * 游戏登录（数据加载完成后才调用，此时可以获取到完整的REDIS数据）
     */
    public function loginAction() {
	    //by 尚文清
        $lastUptime = $this->post('last_uptime', 0);
        $channelType = (int)$this->post('channel_type', 0);
        $result = M('User_Player')->login($lastUptime, $channelType);
        $this->response($result);
    }

    /**
     * 登录成功后调用(一定要在长连接建立[包含签名]之后),触发长连接推送(login可能存在长连接还没连上，就已经推送的问题，所以拆成2个接口)
     */
    public function loginOkAction() {
        //淘宝二楼登录游戏
        $isFromSecondFloor = $this->post('isFromSecondFloor',0);
        $result = M('User_Player')->loginOk($isFromSecondFloor);
        $this->response($result);
    }

    /**
     * 游戏心跳机制
     */
    public function heartbeatAction() {
        $result = M('User_Player')->heartbeat();
        $this->response($result);
    }

    /**
     * 使用背包道具
     */
    public function useItemAction() {
        $itemId = $this->post('item_id');
        $num = $this->post('num');
        $extraArg = $this->post('extra'); // 自选包使用json字符串，结构{item_package_id: 选择次数,...} 战术经验道具: 使用的战术id
        if(empty($itemId) || !tt_is_int($itemId) || empty($num) || !tt_is_int($num)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_PlayerBag')->useItem($itemId, $num, $extraArg);
        $this->response($result);
    }

    /**
     * 玩家背包列表
     */
    public function getBagListAction() {
        $pageType = (int)$this->get('page_type',1);
        $itemType = (int)$this->get('item_type', 0);
        $result = M('User_PlayerBag')->getBagList($itemType, $pageType);
        $this->response($result);
    }

    /**
     * 获得背包道具自选列表
     */
    public function getBagSelfSelAction() {
        $itemId = $this->get("item_id");
        $num = $this->get("num", 1);
        if(empty($itemId) || !tt_is_int($itemId) || empty($num) || !tt_is_int($num)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_PlayerBag')->getBagSelfSel($itemId, $num);
        $this->response($result);
    }

    /*
     * 获取特性背包列表
     */
    public function getBagFeatureListAction(){
        $qualitys = $this->post("qualitys", []);
        $result = M('User_PlayerBag')->getBagFeatureList($qualitys);
        $this->response($result);
    }

    /**
     * [getPaymentFlagAction 获取充值页面icon控制]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @return   [type]       [description]
     */
    public function getPaymentInfoAction(){
        $result = M('User_Payment')->getPaymentInfo();
        $this->response($result);
    }

    /**
     * 月卡列表
     */
    public function monthCardListAction(){
        $type = $this->post("type", 0);
        $activityId = $this->post("activity_id", 0);
        $result = M('User_MonthCard')->monthCardList($type, $activityId);
        $this->response($result);
    }

    /**
     * 购买月卡
     */
    public function buyMonthCardAction(){
        $id = $this->post("id", 0);
        if(empty($id) || !tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $extraParam = array(
            'channel' => $this->post("channel", ''),
            'mode' => $this->post("mode", ''),
            'uri' => $this->post("redirect_web_uri", ''),
            'platform' => $this->post('platform', ''),
            'tx_extra' => $this->post('extra', ''),
        );
        $result = M('User_MonthCard')->byMonthCard($id, $extraParam);
        $this->response($result);
    }

    /**
     * 领取月卡每日奖励
     */
    public function rewardMonthCardAction(){
        $id = $this->post("id", 0);
        if(empty($id) || !tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_MonthCard')->rewardMonthCard($id);
        $this->response($result);
    }

    /**
     * 兑换货币列表
     */
    public function currencyExchangeListAction() {
        $creditType = (int)$this->post('credit_type', Constant_Param::RESOURCE_TYPE_DIAMOND);
        if(empty($creditType) || !tt_is_int($creditType)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Player')->currencyExchangeList($creditType);
        $this->response($result);
    }

    /**
     * 兑换货币
     */
    public function exchangeVoucherAction() {
        $exchangeId = (int)$this->post('id', 0);
        $platform = $this->post('platform', '');
        $costNum = $this->post('cost_num', 0);
        $extra = array(
            'channel' => $this->post("channel", ''),
            'mode' => $this->post("mode", ''),
        );
        if(empty($exchangeId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Player')->currencyExchange($exchangeId, $costNum, $platform, $extra);
        $this->response($result);
    }

    /**
     * VIP中心
     */
    public function vipHomeAction(){
        $vipLevel = (int)$this->post("vip_level", 0);
        $result = M('User_VipPrivilege')->home($vipLevel);
        $this->response($result);
    }

    /**
     * 领取VIP奖励
     */
    public function receivePrivilegeRewardAction(){
        $vipLevel = $this->post("vip_level", 0);
        if(!tt_is_int($vipLevel)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_VipPrivilege')->receivePrivilegeReward($vipLevel);
        $this->response($result);
    }

    /**
     * 购买VIP礼包
     */
    public function buyPrivilegeGiftAction(){
        $vipLevel = $this->post("vip_level", 0);
        if(!tt_is_int($vipLevel)){
            E(Constant_Status::PARAM_ERROR);
        }
        $extra = array(
            'channel' => $this->post("channel", ''),
            'mode' => $this->post("mode", ''),
        );
        $result = M('User_VipPrivilege')->buyPrivilegeGift($vipLevel, $extra);
        $this->response($result);
    }

    /**
     * 获取vip特权开关设置
     */
    public function getVipSettingAction() {
        $result = M('User_VipPrivilege')->getSetting();
        $this->response($result);
    }

    /**
     * 设置vip特权开关
     */
    public function vipSettingAction() {
        $ids = $this->post('ids', array());
        if(empty($ids)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_VipPrivilege')->setting($ids);
        $this->response($result);
    }

    /**
     * 获取主线任务信息
     */
    public function getTaskAction() {
        $result = M('User_Task')->getTaskInfo();
        $this->response($result);
    }

    /**
     * 领取主线任务奖励
     */
    public function taskRewardAction() {
        $result = M('User_Task')->reward();
        $this->response($result);
    }

    /**
     * 随机昵称
     */
    public function randomNameAction() {
        $result = M('User_Player')->randomName();
        $this->response($result);
    }

    /**
     * 签约球队(修改昵称)
     * @return void
     * @throws Exception
     */
    public function signTeamAction() {
        $nickname = $this->post('nickname', '');
        $teamIconId = (int)$this->post('team_icon_id',0);
        if (empty($teamIconId) || !tt_is_int($teamIconId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if(mb_strlen($nickname) > 8 || mb_strlen($nickname) < 2){
            E(Constant_Status::PLAYER_NAME_LENGTH);
        }
        $result = M('User_Player')->signTeam($teamIconId, $nickname);
        $this->response($result);
    }

    /**
     * 完成某个新手引导
     * @return void
     * @throws Exception
     */
    public function addGuideAction() {
        $guideId = $this->post('guide_id', '');
        if(!tt_is_int($guideId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Player')->addGuide($guideId);
        $this->response($result);
    }

    /**
     * 设置头像框
     */
    public function setPlayerUseHeadFrameAction(){
        $id = $this->post("head_frame_id");
        if (empty($id) || !tt_is_int($id)) {
           E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Frame')->setPlayerUseHeadFrame($id);

        $this->response($result);
    }

    /**
     * 头像框列表
     */
    public function getHeadFrameListAction(){
        $result = M('User_Frame')->getHeadFrameList();
        $this->response($result);
    }

    /**
     * 获取主线任务信息
     */
    public function getTaskGroupAction() {
        $result = M('User_Task')->getTaskGroup();
        $this->response($result);
    }

    /**
     * 领取主线任务奖励
     */
    public function receiveTaskGroupRewardAction() {
        $result = M('User_Task')->receiveTaskGroupReward();
        $this->response($result);
    }

    /**
     * 领取一次性奖励
     */
    public function onceRewardAction() {
        $type = $this->post('type');
        $result = M('User_Player')->onceReward($type);
        $this->response($result);
    }

    /**
     * 获取VIP客服配置
     */
    public function getVipCustomServiceAction() {
        $result = M('User_Player')->getVipCustomService();
        $this->response($result);
    }

    /**
     * 领取VIP客服奖励
     */
    public function receiveVipCustomServiceRewardAction() {
        $result = M('User_Player')->receiveVipCustomServiceReward();
        $this->response($result);
    }

    /**
     * 获取订阅列表
     */
    public function getSubscriptionListAction() {
        $result = M('User_Player')->getSubscriptionList();
        $this->response($result);
    }

    /**
     * 玩家订阅
     * @throws Exception
     */
    public function subscribeAction(){
        $ids = $this->post('ids', '');//玩家订阅id列表
        if (empty($ids)  || !is_array($ids)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Player')->subscribe($ids);

        $this->response($result);
    }

    /**
     * 取消订阅
     * @throws Exception
     */
    public function cancelSubscribeAction(){
        $id = $this->post("id");
        if (empty($id) || !tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Player')->cancelSubscribe($id);

        $this->response($result);
    }

    /**
     * 小程序渠道 更新玩家授权头像
     * @throws Exception
     */
    public function updateHeadImgAction(){
        $headImg = $this->post("head_img");
        if (empty($headImg) ) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Player')->updateHeadImg($headImg);
        $this->response($result);
    }

    /**
     * @desc 获取道具数量
     * @throws Exception
     */
    public function getItemsNumAction(){
        $itemIds = $this->get("item_ids");
        if (empty($itemIds)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Player')->getItemsNum($itemIds);
        $this->response($result);
    }

    public function getItemsNumsAction(){
        $itemIds = $this->get("item_ids");
        if (empty($itemIds)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $itemIds = explode(',', $itemIds);
        $result = M('User_Player')->getItemsNum($itemIds);
        $this->response($result);
    }

    /**
     * 注销账号
     */
    public function cancelAction() {
        $result = M('User_Player')->cancel();
        $this->response($result);
    }

    /**
     * 玩家回收或丢弃道具
     * @throws Exception
     */
    public function tradeItemAction() {
        $itemId = $this->post("item_id");
        if (empty($itemId) || !tt_is_int($itemId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_PlayerBag')->tradeItem($itemId);
        $this->response($result);
    }

    /**
     * 添加至桌面开关/奖励
     */
    public function addToDeskInfoAction() {
        $result = M('User_Player')->addToDeskInfo();
        $this->response($result);
    }

    /**
     * 添加至桌面
     */
    public function addToDeskAction() {
        $result = M('User_Player')->addToDesk();
        $this->response($result);
    }

    /**
     * 零境发送绑定手机短信验证码
     * @throws Exception
     */
    public function sendLinkingBindCodeAction(){
        $mobile = $this->post('mobile', '');
        if(empty($mobile)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Player')->sendLinkingBindCode($mobile);
        $this->response($result);
    }

    /**
     * 零境发绑定手机
     * @throws Exception
     */
    public function bindLinkingMobileAction(){
        $mobile = $this->post('mobile', '');
        $smsCode = $this->post('code', '');
        if(empty($mobile) || empty($smsCode)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Player')->bindLinkingMobile($mobile, $smsCode);
        $this->response($result);
    }

    /**
     * 英雄币兑换列表
     */
    public function cashExchangeListAction() {
        $result = M('User_Player')->cashExchangeList();
        $this->response($result);
    }

    /**
     * 兑换英雄币
     */
    public function cashExchangeAction() {
        $exchangeId = (int)$this->post('id', 0);
        $platform = $this->post('platform', '');
        $extra = array(
            'channel' => $this->post("channel", ''),
            'mode' => $this->post("mode", ''),
        );
        if(empty($exchangeId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Player')->cashExchange($exchangeId, $platform, $extra);
        $this->response($result);
    }

    /**
     * 申请注销账号
     * @throws Exception
     */
    public function applyLogoffAction(){
        $name = $this->post('name', '');
        $idCardNum = $this->post('id_card', '');
        if(empty($name) || empty($idCardNum)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Home')->applyLogoff($name, $idCardNum);
        $this->response($result);
    }

    /**
     * @desc 获取位置buff
     * @return void
     */
    public function getPosBuffAttrAction(){
        $lineupType = (int)$this->get('lineup_type', 1);

        $result = M('User_Player')->getPosBuffAttr($lineupType);
        $this->response($result);
    }

    /*
     * 购买道具
     */
    public function buyItemAction(){
        $type = (int)$this->post('type', 0);
        $buyNum = (int)$this->post('num', 0);
        if(empty($type) || empty($buyNum)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_PlayerBag')->buyItem($type, $buyNum);
        $this->response($result);
    }
}