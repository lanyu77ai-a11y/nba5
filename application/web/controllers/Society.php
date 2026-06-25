<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Society.php
 * 摘    要: 联盟控制器
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/8/1
 */

class SocietyController extends Parent_Controller_UserCommon {
    /** @var Model_User_Society $model */
    private $_model;
    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_Society");
    }

    /**
     * @desc 获取当前玩家所在公会
     * @throws Exception
     */
    public function getMySocietyAction(){
        $result = $this->_model->getMySociety();

        $this->response($result);
    }

    /**
     * @desc 获取联盟列表
     * @throws Exception
     */
    public function getSocietyListAction(){
        $type   = $this->get("type", 1);
        $offset = (int)$this->get('offset', 0);
        $limit  = (int)$this->get('limit', 10);

        if (empty($type) || !tt_is_int($type)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getSocietyList($type, $offset, $limit);

        $this->response($result);
    }

    /**
     * @desc 按名称或ID查找联盟
     * @throws Exception
     */
    public function searchSocietyAction(){
        $keyword = $this->get('keyword');
        if(empty($keyword)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->searchSociety($keyword);

        $this->response($result);
    }

    /**
     * @desc 申请加入联盟
     * @throws Exception
     */
    public function applyAction(){
        $societyId = (int)$this->post('society_id');
        if (empty($societyId) || !tt_is_int($societyId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->apply($societyId);

        $this->response($result);
    }

    /**
     * @desc 取消申请加入联盟
     * @throws Exception
     */
    public function cancelApplyAction(){
        $societyId = (int)$this->post('society_id');
        if (empty($societyId) || !tt_is_int($societyId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->cancelApply($societyId);

        $this->response($result);
    }

    /**
     * @desc 创建联盟
     * @throws Exception
     */
    public function createSocietyAction(){
        $name       = $this->post('name');
        $slogan     = $this->post('slogan');
        $manifesto     = $this->post('manifesto', '');
        $verifyType = $this->post('verify_type');
        $imageList  = $this->post('image_list');

        foreach(array('name', 'slogan', 'manifesto') as $field) {
            $$field = filter_emoji($$field);
            $$field= trim($$field);
        }

        if(empty($name) || empty($slogan) || empty($imageList)) {
            E(Constant_Status::PARAM_ERROR);
        }

        //联盟名只能是 字母数字汉字 组合
        $matchReg = '/^[\x{4e00}-\x{9fa5}A-Za-z0-9_]+$/u';
        if(!preg_match($matchReg , $name)){
            E(Constant_Status::SOCIETY_NAME_ERROR);
        }

        //长度不符
        if(mb_strlen($name) < 2 || mb_strlen($name) > 5){
            E(Constant_Status::SOCIETY_NAME_ERROR);
        }

        if(mb_strlen($manifesto) > 21){
            E(Constant_Status::SOCIETY_NAME_ERROR);
        }

        $result = $this->_model->createNewSociety($name , $slogan, $verifyType ,$imageList, $manifesto);

        $this->response($result);
    }

    /**
     * @desc 联盟主页面
     * @throws Exception
     */
    public function mainAction(){
        $result = $this->_model->main();

        $this->response($result);
    }

    /**
     * @desc 申请继承盟主
     * @throws Exception
     */
    public function applyInheritAction(){
        $result = $this->_model->applyInherit();

        $this->response($result);
    }

    /**
     * @desc 获取联盟成员列表
     * @throws Exception
     */
    public function getMemberListAction(){
        $fromBoss  = $this->get('from_boss', 0);
        $result = $this->_model->memberList($fromBoss);
        $this->response($result);
    }

    /**
     * @desc 获取联盟申请列表
     * @throws Exception
     */
    public function getApplyListAction(){
        $result = $this->_model->applyList();

        $this->response($result);
    }

    /**
     * @desc 处理联盟申请
     * @throws Exception
     */
    public function dealApplyAction(){
        $userCode  = $this->post('user_code');
        $isJoin    = (int)$this->post('is_join');

        if(empty($userCode)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->dealApply($userCode , $isJoin);

        $this->response($result);
    }

    /**
     * @desc 处理联盟申请(全部接受或拒绝)
     * @throws Exception
     */
    public function dealAllApplyAction(){
        $isJoin    = (int)$this->post('is_join');

        $result = $this->_model->dealAllApply($isJoin);

        $this->response($result);
    }

    /**
     * @desc 更新联盟公告
     * @throws Exception
     */
    public function updateSloganAction(){
        $slogan    = $this->post('slogan', '');

        if(empty($slogan)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->updateSlogan($slogan);

        $this->response($result);
    }

    /**
     * 更新联盟宣言
     * @return void
     * @throws Exception
     */
    public function updateManifestoAction(){
        $manifesto = $this->post('manifesto', '');
        foreach(array('manifesto') as $field) {
            $$field = filter_emoji($$field);
            $$field= trim($$field);
        }

        if(empty($manifesto)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->updateManifesto($manifesto);

        $this->response($result);
    }

    /**
     * @desc 更新联盟图标
     * @throws Exception
     */
    public function updateIconAction(){
        $imageList = $this->post('image_list', '');

        if(empty($imageList)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->updateIcon($imageList);

        $this->response($result);
    }

    /**
     * @desc 更新加入方式
     * @throws Exception
     */
    public function updateVerifyTypeAction(){
        $verifyType = $this->post('verify_type', '');

        if(empty($verifyType)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->updateVerifyType($verifyType);

        $this->response($result);
    }

    /**
     * @desc 更新联盟名称
     * @throws Exception
     */
    public function updateSocietyNameAction(){
        $name    = $this->post('name', '');
        if(empty($name)) {
            E(Constant_Status::SOCIETY_NAME_ERROR);
        }

        $name = filter_emoji($name);
        $name = trim($name);

        if(empty($name)) {
            E(Constant_Status::SOCIETY_NAME_ERROR);
        }

        //联盟名只能是 字母数字汉字 组合
        $matchReg = '/^[\x{4e00}-\x{9fa5}A-Za-z0-9_]+$/u';
        if(!preg_match($matchReg , $name)){
            E(Constant_Status::SOCIETY_NAME_ERROR);
        }

        //长度不符
        if(mb_strlen($name) < 2 || mb_strlen($name) > 5){
            E(Constant_Status::SOCIETY_NAME_ERROR);
        }

        $result = $this->_model->updateSocietyName($name);

        $this->response($result);
    }

    /**
     * @desc 单个玩家主动退出联盟
     * @throws Exception
     */
    public function quitSocietyAction(){
        $result = $this->_model->quitSociety();

        $this->response($result);
    }

    /**
     * @desc 会长将某个玩家移出联盟
     * @throws Exception
     */
    public function removeSocietyPlayerAction(){
        $userCode = $this->post('user_code');

        if(empty($userCode)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->removeSocietyPlayer($userCode);

        $this->response($result);
    }

    /**
     * @desc 设置副盟主
     * @throws Exception
     */
    public function setSubLeaderAction(){
        $userCode = $this->post('user_code');

        if(empty($userCode)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->setSubLeader($userCode);

        $this->response($result);
    }

    /**
     * @desc 取消副盟主
     * @throws Exception
     */
    public function cancelSubLeaderAction(){
        $userCode = $this->post('user_code');

        if(empty($userCode)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->cancelSubLeader($userCode);

        $this->response($result);
    }

    /**
     * @desc 将会长职务转移给某个普通会员
     * @throws Exception
     */
    public function transferLeaderAction(){
        $userCode = $this->post('user_code');

        if(empty($userCode)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->transferLeader($userCode);

        $this->response($result);
    }

    /**
     * @desc 获取联盟日志列表
     * @throws Exception
     */
    public function getLogListAction(){
        $offset = (int)$this->get('offset', 0);
        $limit  = (int)$this->get('limit', 10);

        $result = $this->_model->getLogList($offset, $limit);

        $this->response($result);
    }

    /**
     * @desc 联盟聊天发言
     * @throws Exception
     */
    public function speakAction() {
        $message = $this->post('message');
        $message = trim($message);
        if(empty($message)) {
            E(Constant_Status::SOCIETY_SPEAK_MESSAGE_EMPTY);
        }

        //长度不符
        if(mb_strlen($message) > 100){
            E(Constant_Status::SOCIETY_SPEAK_MESSAGE_LENGTH_LIMIT);
        }

        $result = $this->_model->chatSpeak(tt_trim($message));

        $this->response($result);
    }

    /**
     * @desc 联盟聊天首页
     * @throws Exception
     */
    public function getChatListAction() {
        $offset = (int)$this->get('offset', 0);
        $limit  = (int)$this->get('limit', 10);

        $result = $this->_model->chatList($offset, $limit);

        $this->response($result);
    }

    /**
     * @desc 获取联盟签到列表
     * @throws Exception
     */
    public function getSignListAction(){
        $result = $this->_model->getSignList();

        $this->response($result);
    }

    /**
     * @desc 联盟签到
     * @throws Exception
     */
    public function signAction(){
        $type = (int)$this->post('type');
        if (empty($type) || !tt_is_int($type)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->sign($type);

        $this->response($result);
    }

    /**
     * @desc 领取联盟签到任务奖励
     * @throws Exception
     */
    public function gainSignTaskRewardAction(){
        $taskId = (int)$this->post('task_id');
        if (empty($taskId) || !tt_is_int($taskId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->gainSignTaskReward($taskId);

        $this->response($result);
    }

    /**
     * @desc 获取联盟采购
     * @throws Exception
     */
    public function getPurchaseInfoAction(){
        $result = $this->_model->getPurchaseInfo();

        $this->response($result);
    }

    /**
     * @desc 联盟采购砍价
     * @throws Exception
     */
    public function bargainPurchaseAction(){
        $result = $this->_model->bargainPurchase();

        $this->response($result);
    }

    /**
     * @desc 联盟采购购买
     * @throws Exception
     */
    public function buyPurchaseAction(){
        $result = $this->_model->buyPurchase();

        $this->response($result);
    }

    /**
     * @desc 获取联盟充值
     * @throws Exception
     */
    public function getRechargeInfoAction(){
        $result = $this->_model->getRechargeInfo();

        $this->response($result);
    }

    /**
     * @desc 领取联盟充值奖励
     * @throws Exception
     */
    public function gainRechargeRewardAction(){
        $rechargeId = (int)$this->post('recharge_id');
        if (empty($rechargeId) || !tt_is_int($rechargeId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->gainRechargeReward($rechargeId);

        $this->response($result);
    }

    /**
     * @desc 获得联盟打造首页信息
     * @throws Exception
     */
    public function getForgeIndexAction(){
        $result = $this->_model->getForgeIndex();

        $this->response($result);
    }

    /**
     * @desc 获得联盟打造部位信息
     * @throws Exception
     */
    public function getForgePartInfoAction(){
        $type = (int)$this->get('type');
        if (empty($type) || !tt_is_int($type)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getForgePartInfo($type);

        $this->response($result);
    }

    /**
     * @desc 获得联盟打造部位奖励信息
     * @throws Exception
     * 
     */
    public function getForgePartRewardInfoAction(){
        $type = (int)$this->get('type');
        if (empty($type) || !tt_is_int($type)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getForgePartRewardInfo($type);

        $this->response($result);
    }

    /**
     * @desc 联盟打造
     * @throws Exception
     *
     */
    public function forgeAction(){
        $type = (int)$this->post('type');
        if (empty($type) || !tt_is_int($type)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $expId = (int)$this->post('exp_id');
        if (empty($expId) || !tt_is_int($expId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $num = (int)$this->post('num');
        if (empty($num) || !tt_is_int($num)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->forge($type, $expId, $num);

        $this->response($result);
    }

    /**
     * @desc 获取联盟打造每日排行榜
     * @throws Exception
     */
    public function getSocietyForgeDayRankAction(){
        //$offset = (int)$this->get('offset', 0);
        //$limit  = (int)$this->get('limit', 10);

        $offset = 0;
        $limit = 50;

        $result = $this->_model->getSocietyForgeDayRank($offset, $limit);

        $this->response($result);
    }

    /**
     * @desc 获取玩家打造每日排行榜
     * @throws Exception
     */
    public function getPlayerForgeDayRankAction(){
        //$offset = (int)$this->get('offset', 0);
        //$limit  = (int)$this->get('limit', 10);

        $offset = 0;
        $limit = 50;

        $result = $this->_model->getPlayerForgeDayRank($offset, $limit);

        $this->response($result);
    }

    /**
     * @desc 获得联盟打造奖杯奖励信息
     * @throws Exception
     */
    public function getForgeCupRewardInfoAction(){
        $result = $this->_model->getForgeCupRewardInfo();

        $this->response($result);
    }

    /**
     * @desc 领取奖杯奖励
     * @throws Exception
     */
    public function gainForgeCupRewardAction(){
        $no = (int)$this->post('no');
        if (empty($no) || !tt_is_int($no)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->gainForgeCupReward($no);

        $this->response($result);
    }

    /**
     * @desc 获取红包列表
     * @throws Exception
     */
    public function getRedPacketListAction(){
        $result = $this->_model->getRedPacketList();

        $this->response($result);
    }

    /**
     * @desc 领红包
     * @return void
     * @throws Exception
     */
    public function gainRedPacketAction(){
        $redPacketId = (int)$this->post('id');
        if (empty($redPacketId) || !tt_is_int($redPacketId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->gainRedPacket($redPacketId);

        $this->response($result);

    }
}