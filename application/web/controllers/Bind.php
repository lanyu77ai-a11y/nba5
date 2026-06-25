<?php
/**
 * Copyright (c) 2019,大事科技
 * 文件名称:Bind.php
 * 摘    要: 绑定手机号(腾讯体育绑定老的手机用户号)
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2019/11/01
 */
class BindController extends Parent_Controller_UserCommon{



    /**
     * 生成4位图形验证码
     */
    public function verifyCodeAction(){
        $change = $this->post('change' , 0);
        if(empty($change)){
            $change=0;
        }
        $userAccount = $this->post('user_account');
        $result = M('Platform')->verifyCode($userAccount, $change);
        $this->response($result);
    }

    /**
     * 验证玩家输入的图形验证码是否正确
     * 只能是注册页
     * 发送手机短信验证码
     */
    public function smsCodeAction() {
        $userAccount = $this->post('user_account');
        $verifyCode = $this->post('verify_code');
        $playerModel = M('User_Player');
        $playerInfo = $playerModel->getPlayerInfo(['channel', 'third_uid', 'mobile', 'server_id']);
        if(in_array($playerInfo['channel'], Model_User_Player::NO_BIND_CHANNEL)){
            E(Constant_Status::BIND_MOBILE_NO);
        }
        //是否绑定过手机号
        if(!empty($playerInfo['mobile'])){
            E(Constant_Status::BIND_MOBILE_USER_IS_BIND) ;
        }

        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_BIND_MOBILE)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        //默认短信登陆
        $type = 3;
        //--1:验证此玩家是否是大事体育已注册用户
        $checkDstyRes = M('Platform')->isOfficalDstyAccount($userAccount);
        //在大事体育不存在
        if(empty($checkDstyRes['id'])) {
            //发送注册请求到大事体育
            $type = 1;
        }
        //不是大事正式用户
        if(!isset($checkDstyRes['is_offical']) || !$checkDstyRes['is_offical']){
            //发送注册请求到大事体育
            $type = 1;
        }

        //是否输入的手机号对应的大事体育账号是当前登陆用户的手机号，则提示不用绑定
        if (!empty($playerInfo['channel']) && in_array($playerInfo['channel'], Model_User_Player::NO_BIND_CHANNEL) && $playerInfo['third_uid'] == $checkDstyRes['id']){
            E(Constant_Status::BIND_MOBILE_IS_EXIST);
        }

        //手机号有没被其他用户绑定
        $bindMobileInfo = Redis('Player')->getBindMobile($playerInfo['server_id'], $userAccount, ['player_id']);
        if (!empty($bindMobileInfo['player_id'])){
            E(Constant_Status::BIND_MOBILE_IS_EXIST);
        }

        //--3:发送短信验证码
        //手机验证码是否已发送60s内
        $mobileEx = Redis('Platform')->getMobileEx($userAccount);
        if($mobileEx){
            E(Constant_Status::BIND_ACCOUNT_SMS_SEND_OFTEN);
        }
        $result = M('Platform')->smsCode($type, $userAccount, $verifyCode);
        $this->response($result);
    }
    /**
     * @desc 绑定手机号
     * @return int
     */
    public function mobileAction(){
        //短信验证
        $params = $this->post();
        if(!isset($params['user_account']) || !isset($params['password_code'])){
            E(Constant_Status::PLATFORM_PARAM_ILLEGAL);
        }
        //功能开关(当前渠道不支持绑定)
        $bindStatus = M('User_Function')->isBindMobile();
        if(empty($bindStatus)){
            E(Constant_Status::CP_CARD_PEV_BOSS_STATE_IS_CLOSE);
        }

        $timestamp = tt_time();
        $userAccount = $params['user_account'];
        //smsCode
        $pwdCode = $params['password_code'];
        $dstyParams = C('PLATFORM_PARAM_CONF.DSTY');
        $game = $dstyParams['game'];
        $gamekey = $dstyParams['gamekey'];
        $skey = sha1(md5($userAccount.$pwdCode.$game.$timestamp.$gamekey));
        $url = C('DSTY_UCENTER').'/DstyAuth/smsLogin?source='.$game.'&timestamp='.$timestamp.'&skey='.$skey
            .'&user_account='.$userAccount.'&password_code='.$pwdCode;
        M('Platform')->smsLogin($userAccount ,$url);
        //获取信息
        $checkDstyRes = M('Platform')->isOfficalDstyAccount($userAccount);

        //在大事体育不存在
        if(empty($checkDstyRes['id']) || !$checkDstyRes['id']){
            E(Constant_Status::BIND_DSTY_OFFICAL_ACCOUNT_FAIL);
        }
        //绑定手机号
        $result = M('User_Player')->setBindMobile($userAccount);
        $this->response($result);
    }
}
