<?php
/**
 * Created by PhpStorm.
 * User: weilai@somethingbigtech.com
 * Date: 2021/02/04
 */
class Model_Platform_Tzpt extends Model_Platform_Abstract {
    private $payOk = false;
    public function isPayOk() {
        return $this->payOk;
    }

    /**
     * 检查各平台独有参数是否合法
     * @param $params
     * @return int
     */
    public function checkParams($params) {
        if(empty($params['sign_params'])) {
            E(Constant_Status::PARAM_ERROR);
        }
    }

    /**
     * 获取天众天平台用户数据
     * @return array|int
     */
    public function getThirdUser(){
        $signParams = json_decode($this->_params['sign_params'], true);
        if(empty($signParams) || empty($this->_params['sign'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        //验证签名
        $checkSignRes = M('Common_Sign')->checkSign($signParams + array('sign' => $this->_params['sign']));
        if (empty($checkSignRes)){
            E(Constant_Status::PLATFORM_PARAM_ILLEGAL);
        }
        $params = !empty($signParams['params']) ? $signParams['params'] : array();
        $platformConfig = C('APP_INFO');
        $data = array(
            'game_id' => $signParams['game_id'],
            'server_id' => $signParams['server_id'],
            'login_ticket' => $signParams['login_ticket'],
            'timestamp' => tt_time(),
        );
        $data['sign'] = M('Common_Sign', $platformConfig['api']['private_key'])->getSign($data);
        $result = tt_send_post($platformConfig['api']['domain'].'/Platform/checkLoginTicket', $data);
        $result = json_decode($result , true);
        if(!isset($result['status']) || $result['status'] < 0){
            E(Constant_Status::PLATFORM_CHECK_TOKEN_FAIL, $result['message'] ?? '');
        }
        if(empty($result['result']['user_info']['user_id'])){
            E(Constant_Status::PLATFORM_CHECK_TOKEN_FAIL);
        }

        $user = $result['result']['user_info'];

        if(empty($user)){
            E(Constant_Status::PLATFORM_CHECK_TOKEN_FAIL);
        }

        if (!empty($user['head_img'])) {
            tt_to_https($user['head_img']);
        }

        return array(
            'uid' => $user['user_id'],
            'isGuest' => !empty($user['is_guest'])?1:0,
            'player_name' => $user['user_name'],
            'head_img' => $user['head_img'],
            'use_player_name' => $user['use_official_name'] ?? 0,
            'tz_third_uid' => $user['third_uid'] ?? '',
            'user_code' => $user['user_code'],
            'birthday' => $user['birthday'] ?? 0,
            'platform_params' => $params,
            'server_id' => $signParams['server_id'],
            'tz_channel' => $user['channel'],
            'parent_game' => !empty($signParams['user_info']['parent_game'])?$signParams['user_info']['parent_game']:0,
            'share_sign' => $params['share_sign']??'',//share开头的为分享带来的信息
            'share_game_id' => $params['share_game_id']??0,
            'share_server_id' => $params['share_server_id']??0,
            'share_channel' => $params['share_channel']??'',
            'share_time' => $params['share_time']??0,
            'share_third_uid' => $params['share_third_uid']??'',
            'share_user_code' => $params['share_user_code']??'',
            'share_activity_id' => $params['share_activity_id']??0,
            'openid'=>!empty($signParams['user_info']['openid'])?$signParams['user_info']['openid']:"",
            'os'=>!empty($this->_params['os'])?$this->_params['os']:"",
        );
    }

    /**
     * 天众平台支付
     * @param $args
     * @return array
     */
    public function pay($args, &$exchange) {
        /** @var Model_User_Payment $paymentModel */
        $paymentModel = M("User_Payment");
        $type = $args['type'];
        $typeId = $args['type_id'];
        $channel = $args['channel'] ?? '';
        $mode = $args['mode'] ?? '';
        $num = $args['num'];
        $paymentId = $args['payment_id'] ?? 0;
        $name = $args['name'] ?? '';
        $extra = $args['extra'] ?? '';
        $tzptExtra = $args['tzpt_extra'] ?? '';
        $txExtra = $args['tx_extra'] ?? '';
        //平台(ios || android)
        $os = $args['platform'] ?? '';
        if(empty($os) && !empty($txExtra)) {
            $txExtraArray = json_decode($txExtra, true);
            if(!empty($txExtraArray['os'])) {
                $os = $txExtraArray['os'];
            }
        }

        $playerInfo = Redis('Player')->getPlayerById($args['player_id'], array('player_name', 'sub_from', 'user_code', 'is_out', 'server_id', 'level'));

        $feeField = Constant_HashMap::$resourceDes[Constant_Param::RESOURCE_TYPE_FEE];
        $cashField = Constant_HashMap::$resourceDes[Constant_Param::RESOURCE_TYPE_CASH];
        $resource = Redis('Resource')->getById($args['player_id'], [$feeField, $cashField]);
        $status = 0;
        //消耗人民币
        $costType = 0;
        $this->payOk = false;
        //购买英雄币 必须使用人民币
        if(!in_array($type, [Constant_Param::EXCHANGE_TO_CASH])){
            //一定要排除统计的玩家才走内部扣费
            if ($playerInfo['is_out']) {
                if ($resource[$feeField]) {
                    if ($resource[$feeField] >= $num) {
                        tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_FEE, 0, $num]], $exchange);
                        //1=正常充值 10=虚拟充值
                        $status = 10;
                        $this->payOk = true;
                        //消耗天众币
                        $costType = Constant_Param::RESOURCE_TYPE_FEE;
                    }
                }
            }
            //天众币不足，判断玩家是否还有英雄币
            if(empty($this->payOk)){
                if (!empty($resource[$cashField])) {
                    if ($resource[$cashField] >= $num) {
                        //单个玩家加锁，不能并发扣英雄币，exchange底层已加锁
                        tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_CASH, 0, $num]], $exchange);
                        //1=正常充值 10=虚拟充值 100=英雄币充值
                        $status = 100;
                        $this->payOk = true;
                        //消耗英雄币
                        $costType = Constant_Param::RESOURCE_TYPE_CASH;
                    }
                }
            }
        }
        $paymentOrder = $paymentModel->createPaymentOrder($type, $typeId, $paymentId, $channel, $mode, $num, $name, $costType, $status, $extra, $os);
        $serverInfo = Static_Data::getServerInfo($playerInfo['server_id']);
        $result = array(
            'orderInfo' => array(
                'gameId' => C('APP_INFO.game_id'),
                'serverId' => C('APP_INFO.server_id'),
                'userCode' => $playerInfo['user_code'],
                'cpOrderNo' => $paymentOrder['id'],
                'orderDesc' => $name,
                'amount' => $num,
                'extra' => $tzptExtra,
                'order_type'=>$type,
                'orderType'=>$type,
                'payLock' => !empty($args['pay_lock']) ? 1 : 0,
                'game_user_name'=>$playerInfo['player_name'],
                'game_user_level' => $playerInfo['level'],
                //携带玩家来源，跟平台sub_channel比较， 如果不一致，以游戏内的sub_from为准
                'game_sub_from'=> !empty($playerInfo['sub_from']) ? $playerInfo['sub_from'] : '',
                'gameServerId' => C('APP_INFO.server_id'),
                'user_server_id' => $playerInfo['server_id'],
                'user_server_name'=> $serverInfo['name'],
                "notifyUrl" => "",
                "remark" => "",
                "redirectWebUri" => "",
                'os'=>$os,
                'cost_type'=>$costType,
            )
        );
        return [$result, $paymentOrder];
    }
}