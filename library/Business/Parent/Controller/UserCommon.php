<?php

/**
 * 与模板相关的公共方法
 * Created by liyang
 * Date: 2016-07-01 13:07
 */

class Parent_Controller_UserCommon extends Parent_Controller_Web_Base {
    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();

        // 获取当前已登录用户
        $userToken = $this->get(Model_User_Player::TEAM_USER_TOKEN);
        if(!$userToken){
            $userToken = $this->post(Model_User_Player::TEAM_USER_TOKEN);
        }

        if(empty($userToken)) {
            E(Constant_Status::ILLEGAL_REQUEST);
        }

        $localUserToken = M('User_Player')->getUserByToken($userToken);
        $nowTime = tt_time();
        $player = Redis('Player')->getPlayerById($localUserToken['player_id'], ['id', 'state', 'login_time', 'expire_time', 'server_id', 'channel', 'sub_from', 'cancel_time']);
        if (empty($player['id'])) {
            $player = array();
        }
        if(empty($player)){
            E(Constant_Status::ILLEGAL_REQUEST);
        }

        $controller = $this->getRequest()->getControllerName();
        $action = $this->getRequest()->getActionName();

        // player/start|loading走在了login前，所以做个特殊处理
        $isLogin = false;
        if(!($controller == 'Player' && ($action == 'start' || $action == 'loading'))) {
            //缓存即将过期，玩家强制下线
            if ($player['expire_time'] - $nowTime < Model_User_Player::MIN_EXPIRE_TIME) {
                E(Constant_Status::PLAYER_EXPIRE);
            }
            $isLogin = true;
        }

        //非白名单则提示被冻结
        if(empty($player['state'])){
            if (!$this->checkWhiteList()) {
                E(Constant_Status::PLAYER_FREEZE);
            }
        }

        //账号已注销
        if(!empty($player['cancel_time'])){
            E(Constant_Status::ROLE_HAS_CANCEL);
        }

        /** @var Model_User_Player $playerModel */
        $playerModel = M('User_Player');
        $staticServerInfo = Static_Data::getServerInfo($player['server_id']);
        if (!$staticServerInfo || !$staticServerInfo['state']) {
            E(Constant_Status::ILLEGAL_REQUEST);
        }
        if ($player['server_id']) {
            //白名单可以提前进入游戏
            if ($staticServerInfo['start_time'] >= $nowTime) {
                if (!$this->checkWhiteList()) {
                    E(Constant_Status::ILLEGAL_REQUEST);
                }
            }

            //检查区服维护状态
            $this->checkServerMaintain($staticServerInfo);
        }

        $playerModel->setPlayerId($player['id'], $player);
        $this->playerId = $player['id'];
        $playerModel->setPlayerUid($localUserToken['tzpt_user_id']);
        if ($isLogin) {
            $playerModel->triggerDayLogin();
        }
    }

    /**
     * 析构
     */
    function __destruct() {
        parent::__destruct();
    }
}