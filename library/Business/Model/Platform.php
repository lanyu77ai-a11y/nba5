<?php
/**
 * Created by PhpStorm.
 * User: jizhengnan
 * Date: 2016/7/19
 */
require_once(CORE_PATH . "Dsty/EncUtil.php");
class Model_Platform extends Model_User_Base {

    //手机号登录操作加锁
    public $accountLockKey = 'account_login_lock';

    //电信订单操作加锁
    public $dianxinOrderLockKey = 'dianxin_order_lock';

    public static $mobileCodeEx = 60;//设置手机号验证码过期时间

    public function buildDao() {}

    /**
     * 平台类型定义
     *
     * @var array
     */
    protected static $_sources = array(
        'passport'                  => 1,//GM快捷登录
    );

    /**
     * 实例工厂
     * @param string $source
     * @return Model_Platform_Tzpt
     */
    public static function factory($source){
        if(isset(self::$_sources[$source])) {
            $classSource = $source;
        } else {
            $classSource = 'tzpt';
        }
        $className = 'Model_Platform_' . ucfirst($classSource);
        return new $className($source);
    }

    /**
     * 生成验证码
     * @param $userAccount
     * @param $change
     * @return array
     */
    public function verifyCode($userAccount, $change) {
        $lockRes = $this->addLock(tt_create_rkey(array($this->accountLockKey , $userAccount)));
        if(!$lockRes){
            return E(Constant_Status::PLAYER_LOCKED);
        }

        if(empty($userAccount)) {
            E(Constant_Status::USER_ACCOUNT_NULL) ;
        }
        $verifyCode = Redis('Platform')->getVerifyCode($userAccount);
        if(empty($verifyCode) || $change) {
            $verifyCode = tt_random_string(4);
            Redis('Platform')->setVerifyCode($verifyCode, $userAccount);
        }
        /*header("Content-type: image/png");
        $im = imagecreatetruecolor(50, 20);
        $backgroundColor = imagecolorallocate($im, 255, 255, 255);
        $textColor = imagecolorallocate($im, mt_rand(0,255), mt_rand(0,100), mt_rand(0,100));
        imagefill($im, 0, 0, $backgroundColor);
        for($i=0; $i < 5; $i++){
            $color1 = ImageColorAllocate($im, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255)); //干扰线颜色
            ImageArc($im, mt_rand(-5, 200), mt_rand(-5, 50), mt_rand(20, 300), mt_rand(20, 200), 55, 44, $color1); //干扰线
        }
        imagestring($im, 5, 10, 2, $str, $textColor);
        imagepng($im);
        imagedestroy($im);*/
        $result = array(
            'verify_code' => $verifyCode
        );
        return $result;
    }

    /**
     * @param $type 1=注册 2=修改密码 3= sms 登录
     * @param $userAccount
     * @param $verifyCode
     * @return int
     * @return int
     */
    public function smsCode($type, $userAccount, $verifyCode) {
        $lockRes = $this->addLock(tt_create_rkey(array($this->accountLockKey , $userAccount)));
        if(!$lockRes){
            E(Constant_Status::PLAYER_LOCKED);
        }
        $verify = Redis('Platform')->getVerifyCode($userAccount);
        if(empty($verifyCode)) {
            E(Constant_Status::VERIFY_CODE_EXPIRE) ;
        }

        if(strtoupper($verify) != strtoupper($verifyCode)) {
            E(Constant_Status::VERIFY_CODE_ERROR) ;
        }
        Redis('Platform')->delVerifyCode($userAccount);
        //设置一个手机号60s只能发一条
        Redis('Platform')->setMobileEx($userAccount);
        $dstyParams = C('PLATFORM_PARAM_CONF.DSTY');
        $game = $dstyParams['game'];
        $gamekey = $dstyParams['gamekey'];
        $timestamp = tt_time();
        switch($type) {
            //sms免密登陆
            case 3:
                $skey = sha1(md5($userAccount.$game.$timestamp.$gamekey));
                $url = C('DSTY_UCENTER').'/DstyAuth/getGeneralVerification?source='.$game.'&timestamp='.$timestamp.'&skey='.$skey
                    .'&user_account='.$userAccount.'&sms_login=1';
                break;
            case 2:
                $skey = sha1(md5($userAccount.$game.$timestamp.$gamekey));
                $url = C('DSTY_UCENTER').'/DstyAuth/getPwdVerification?source='.$game.'&timestamp='.$timestamp.'&skey='.$skey
                    .'&user_account='.$userAccount;
                break;
            default:
                $skey = sha1(md5($userAccount.$game.$timestamp.$gamekey));
                $url = C('DSTY_UCENTER').'/DstyAuth/getGeneralVerification?source='.$game.'&timestamp='.$timestamp.'&skey='.$skey
                    .'&user_account='.$userAccount;
        }

        $result = json_decode(tt_send_post($url), true);
        if(empty($result) || empty($result['status'])){
            E(Constant_Status::NETWORK_ERROR) ;
        }

        if($result['status'] != 'success'){
            //每天短信达上限
            if(isset($result['message']) && $result['message'] == 1037){
                E(Constant_Status::BIND_ACCOUNT_SMS_SEND_DAY_LIMIT) ;
            }else if(isset($result['message']) && $result['message'] == 1035){
                //短信请求频繁,请稍后再试
                E(Constant_Status::BIND_ACCOUNT_SMS_SEND_OFTEN) ;
            }else if(isset($result['message']) && $result['message'] == 1036){
                //每小时短信达上限
                E(Constant_Status::BIND_ACCOUNT_SMS_SEND_HOUR_LIMIT) ;
            }else if(isset($result['message']) && $result['message'] == 1019){
                //一分钟内只能发送一条短信,请稍后再试
                E(Constant_Status::BIND_ACCOUNT_SMS_SEND_MINUTE_LIMIT) ;
            }else if(isset($result['message']) && $result['message'] == 1003){
                //注册:该手机号已注册
                E(Constant_Status::BIND_ACCOUNT_REGISTERED) ;
            }
            E(Constant_Status::BIND_ACCOUNT_SMS_SEND_ERROR) ;
        }
        return $result;
    }


    /**
     * 校验此手机号码是否在dsty 注册过
     * @param $userAccount
     * @return int
     */
    public function isOfficalDstyAccount($userAccount){
        $dstyParams = C('PLATFORM_PARAM_CONF.DSTY');
        $game = $dstyParams['game'];
        $gamekey = $dstyParams['gamekey'];
        $timestamp = tt_time();

        $skey = sha1(md5($userAccount.$game.$timestamp.$gamekey));
        $url = C('DSTY_UCENTER').'/DstyAuth/isOfficalAccount?source='.$game.'&timestamp='.$timestamp.'&skey='.$skey
            .'&user_account='.$userAccount;
        $result = json_decode(tt_send_post($url), true);
        if($result && isset($result['status']) && $result['status'] == 'success'){
            return $result;
        }
        //网络错误
        E(Constant_Status::NETWORK_ERROR) ;
    }



    /**
     * 短信验证码登录
     */
    public function smsLogin($userAccount , $url){
        $lockRes = $this->addLock(tt_create_rkey(array($this->accountLockKey , $userAccount)));
        if(!$lockRes){
            E(Constant_Status::PLAYER_LOCKED);
        }
        $result = json_decode(tt_send_post($url),true);
        if($result && isset($result['status'])){
            if($result['status'] == 'success'){
                return $result;
            }else if($result['status'] == 'error'){
                if($result['message'] == 1021){
                    E(Constant_Status::PLATFORM_SMS_NOT_EXISTS) ;
                }else if($result['message'] == 1007){
                    E(Constant_Status::PLATFORM_SMS_ERROE) ;
                }
            }
        }
        E(Constant_Status::PLATFORM_SMS_ERROE);
    }

    /**
     * 创建电信订单
     * @param $bankid
     * @param $productid
     * @param $dianxinOrderId
     * @param $account
     * @param $sign
     * @return array
     * @throws Exception
     */
    public function createDianxinOrder($bankid, $productid, $dianxinOrderId, $account, $sign){
        $param = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DIANXIN_ORDER, true);
        if(empty($param['sign_key']) || empty($param['message_id']) || empty($param['bank_id']) || empty($param['product_id'])){
            $result = array(
                'success'=>false,
                'errorDesc'=>"缺少配置！",
            );
            return $result;
        }

        if($bankid != $param['bank_id']){
            $result = array(
                'success'=>false,
                'errorDesc'=>"bank_id错误！",
            );
            return $result;
        }

        if($productid != $param['product_id']){
            $result = array(
                'success'=>false,
                'errorDesc'=>"product_id错误！",
            );
            return $result;
        }

        $staticMessage = Static_Data::getMessageById($param['message_id']);
        if(empty($staticMessage)){
            $result = array(
                'success'=>false,
                'errorDesc'=>"邮件不存在！",
            );
            return $result;
        }
        $signStr = $bankid.$productid.$dianxinOrderId.$account.$param['sign_key'];
        $localSign = strtolower(md5($signStr));
        if($localSign != $sign){
            $result = array(
                'success'=>false,
                'errorDesc'=>"加密串sign错误",
            );
            return $result;
        }

        $myOrderId = Redis('Platform')->getDianXinMyOrderId($dianxinOrderId);
        if(!empty($myOrderId)){
            $result = array(
                'success'=>false,
                'errorDesc'=>"订单号重复",
            );
            return $result;
        }

        $dbOrderInfo = Dao("Game_Player")->querySql("select id from player_dianxin_order where  out_trade_no = ? ", array($dianxinOrderId));
        if(!empty($dbOrderInfo)){
            $result = array(
                'success'=>false,
                'errorDesc'=>"订单号重复！",
            );
            return $result;
        }

        $lockRes = $this->addLock(tt_create_rkey(array($this->dianxinOrderLockKey , $dianxinOrderId)));
        if(!$lockRes){
            $result = array(
                'success'=>false,
                'errorDesc'=>"请求太快！",
            );
            return $result;
        }
        $newOrderId = Redis('Platform')->getNewDianxinOrderId();
        $nowTime = tt_time();
        $newOrderInfo = array(
            'id'=>$newOrderId,
            'out_trade_no'=>$dianxinOrderId,
            'account'=>$account,
            'bankid'=>$bankid,
            'productid'=>$productid,
            'status'=>0,
            'delivery_time'=>0,
            'delivery_player_id'=>0,
            'create_time'=>$nowTime,
        );

        //没有玩家注册，待发货状态
        $playerIds = Redis("Player")->getMobilePlayerList($account);
        if(!empty($playerIds)){
            $playerId = current($playerIds);
            M('User_Message')->setPlayerId($playerId)->createPlayerMessage($staticMessage);
            $newOrderInfo['status'] = 1;
            $newOrderInfo['delivery_time'] = $nowTime;
            $newOrderInfo['delivery_player_id'] = $playerId;
        }else{
            //加入待处理订单列表
            $waitStr = tt_create_rkey(array($newOrderId, $dianxinOrderId));
            Redis('Platform')->addMobileDianXinOrderWaitList($account, $waitStr);
        }
        Redis('Platform')->setPlayerDianXinOrder($newOrderId, $newOrderInfo);
        Redis('Platform')->setDianXinOrderId($dianxinOrderId, $newOrderId);

        $result = array(
            'success'=>true,
            //0:待发货付 , 1=处理完毕,发货成功
            'order_status'=>$newOrderInfo['status'],
            'errorDesc'=>"成功记录！",
        );
        return $result;
    }

    /**
     * 查看电信订单详情
     * @param $dianxinOrderId
     * @param $timestamp
     * @param $sign
     * @return array
     * @throws Exception
     */
    public function getDianxinOrder($dianxinOrderId, $timestamp, $sign){
        $param = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DIANXIN_ORDER, true);
        if(empty($param['sign_key'])){
            $result = array(
                'success'=>false,
                'errorDesc'=>"缺少配置！",
            );
            return $result;
        }

        $signStr = $dianxinOrderId.$timestamp.$param['sign_key'];
        $localSign = strtolower(md5($signStr));
        if($localSign != $sign){
            $result = array(
                'success'=>false,
                'errorDesc'=>"加密串sign错误",
            );
            return $result;
        }
        $myOrderId = Redis('Platform')->getDianXinMyOrderId($dianxinOrderId);
        if(empty($myOrderId)){
            $result = array(
                'success'=>true,
                'content' => array(
                    'status'=>-1,
                    'errorDesc'=>"订单不存在或者已过期",
                ),
            );
            return $result;
        }
        $orderInfo = Redis('Platform')->getPlayerDianXinOrder($myOrderId);
        if(empty($orderInfo)){
            $result = array(
                'success'=>true,
                'content' => array(
                    'status'=>-1,
                    'errorDesc'=>"订单不存在或者已过期",
                ),
            );
            return $result;
        }
        unset($orderInfo['id'], $orderInfo['delivery_player_id']);
        //整数
        $orderInfo['status'] = (int)$orderInfo['status'];
        $result = array(
            'success'=>true,
            'content'=>$orderInfo,
        );
        return $result;
    }

}

