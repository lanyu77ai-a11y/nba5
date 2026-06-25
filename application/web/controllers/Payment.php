<?php

class PaymentController extends Parent_Controller_UserCommon
{
    public function init() {
        $currAction = $this->getRequest()->getActionName();

        //充值回调不走token验证,需要验签
        if($currAction != 'recharge') {
            parent::init();
        }
    }

    /**
     * 支付回调
     * @throws Exception
     */
    public function rechargeAction(){
        $signParams = $this->post();
        //验证签名
        $checkSignRes = M('Common_Sign')->checkSign($signParams);
        if (empty($checkSignRes)){
            E(Constant_Status::PLATFORM_PARAM_ILLEGAL);
        }

        $orderId = $this->post('order_id', 0);
        $centerOrderId = $this->post('center_order_id', 0);
        $rmbAmount = $this->post('amount', 0);
        $channel = $this->post('channel', '');
        $mode = $this->post('mode', '');
        $os = $this->post('os', '');
        $tzptUserId = $this->post('user_id', 0);

        if(empty($rmbAmount) || empty($tzptUserId)){
            E(Constant_Status::PLATFORM_PARAM_ILLEGAL);
        }

        //检查停服状态
        $gameOrder = Redis('Payment')->getPlayerPaymentOrder($orderId);
        if(empty($gameOrder['server_id'])){
            E(Constant_Status::PLATFORM_PARAM_ILLEGAL);
        }
        $staticServerInfo = Static_Data::getServerInfo($gameOrder['server_id']);
        if(empty($staticServerInfo)){
            E(Constant_Status::PLATFORM_PARAM_ILLEGAL);
        }
        $this->checkServerMaintain($staticServerInfo);

        /** @var Model_User_Payment $paymentModel */
        $paymentModel = M("User_Payment");
        $result = $paymentModel->recharge($orderId, $centerOrderId, $rmbAmount, $channel, $mode, $os, $tzptUserId);
        $this->response($result);
    }
}