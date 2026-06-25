<?php
/**
 * 校验渠道登录凭据，生成本地用户凭据
 * Class PlatformController
 */

class PlatformController extends Parent_Controller_Web_Base {

    public function init() {
        $currAction = $this->getRequest()->getActionName();

        //提供给平台的接口，不走维护页
        if(!in_array($currAction, ['getServerList', 'getNoticeList'])) {
            $this->isToMaintain = false;
        }
        parent::init();
    }

    /**
     * 检验参数
     * @param $params
     */
    private function _checkParams($params) {
        if (!isset($params['source']) || !isset($params['type'])) {
            E(Constant_Status::PARAM_ERROR);
        }
    }

    /**
     * 获取渠道用户基本信息
     */
    public function getUserInfoAction(){
        M('User_Flag')->checkBusy();
    	// 所有参数
    	$params = $this->post();
    	// 检验必要参数
    	$this->_checkParams($params);
        // 创建平台模型实例
        $platform = $this->_buildPlatformInstance($params['source']);
        $platform->checkParams($params);
        // 设置参数
        $platform->setParams($params);
        $thirdUser = $platform->getThirdUser();
        $staticServerInfo = Static_Data::getServerInfo($thirdUser['server_id']);
        $this->checkServerMaintain($staticServerInfo);
        $result = M('User_Player')->getThirdUser($thirdUser);
        // 返回信息
        $this->response($result);
    }



    /**
     * 平台获取游戏选区
     * @return array
     */
    public function getServerListAction() {
        $signParams = $this->post();
        if(empty($signParams['user_id'])){
            E(Constant_Status::PLATFORM_PARAM_ILLEGAL);
        }
        //验证签名
        $checkSignRes = M('Common_Sign')->checkSign($signParams);
        if (empty($checkSignRes)){
            E(Constant_Status::PLATFORM_PARAM_ILLEGAL);
        }

        $list = Static_Data::getServerSelectList();
        // 停服状态
        if ($this->isStop) {
            foreach ($list as &$item) {
                $item['is_maintain'] = 1;
            }
        } else {
            $now = tt_time();
            foreach ($list as &$item) {
                if ($item['state'] && $now >= $item['maintain_start_time'] && $now <= $item['maintain_start_time']) {
                    $item['is_maintain'] = 1;
                } else {
                    $item['is_maintain'] = 0;
                }
            }
        }
        $registerAccount = M("User_Player")->getRegisterInfo($signParams['user_id']);
        $result = $registerAccount;
        $result['server_list'] = $list;
        $this->response($result);
    }

    /**
     * 平台获取登录公告
     */
    public function getNoticeListAction() {
        $signParams = $this->post();
        if (!isset($signParams['server_id']) || !tt_is_int($signParams['server_id'])) {
            E(Constant_Status::PLATFORM_PARAM_ILLEGAL);
        }

        //验证签名
        $checkSignRes = M('Common_Sign')->checkSign($signParams);
        if (empty($checkSignRes)){
            E(Constant_Status::PLATFORM_PARAM_ILLEGAL);
        }

        $result = M('User_Home')->getNoticeForApi($signParams['server_id']);
        $this->response($result);
    }


    /**
     * 绑定用户（渠道用户和平台用户绑定）
     */
    public function getBindUserInfoAction(){
        // 所有参数
        $params = $this->post();
        // 检验必要参数
        $this->_checkParams($params);
        // 创建平台模型实例
        $platform = $this->_buildPlatformInstance($params['source']);
        $platform->checkParams($params);
        // 设置参数
        $platform->setParams($params);
        $thirdUser = $platform->getThirdUser();
        $result = M('External')->getBaseThirdUser($thirdUser);
        // 返回信息
        $this->response($result);
    }


    /**
     * 构建第三方实现实例
     * @param $source
     * @return Model_Platform_Tzpt
     */
    private function _buildPlatformInstance($source) {
        $source = strtolower($source);
        $result = Model_Platform::factory($source);
        return $result;
    }

    /**
     * 电信订阅成功，订单保存
     */
    public function dianXinPayAction(){
        $params = $this->post();
        if(empty($params['bankid'])){
            $result = array(
                'success'=>false,
                'errorDesc'=>"缺少参数bankid",
            );
            $this->returnJson($result);
        }
        if(empty($params['productid'])){
            $result = array(
                'success'=>false,
                'errorDesc'=>"缺少参数productid",
            );
            $this->returnJson($result);
        }
        if(empty($params['out_trade_no'])){
            $result = array(
                'success'=>false,
                'errorDesc'=>"缺少参数out_trade_no",
            );
            $this->returnJson($result);
        }
        if(empty($params['account'])){
            $result = array(
                'success'=>false,
                'errorDesc'=>"缺少参数account",
            );
            $this->returnJson($result);
        }
        if(empty($params['sign'])){
            $result = array(
                'success'=>false,
                'errorDesc'=>"缺少参数sign",
            );
            $this->returnJson($result);
        }
        $result = M('Platform')->createDianxinOrder($params['bankid'],$params['productid'],$params['out_trade_no'],$params['account'],$params['sign']);
        if(!empty($result['success'])){
            //成功了才提交redis
            Redis()->commitMulti();
        }
        $this->returnJson($result);
    }

    /**
     * 电信订单查询
     */
    public function getDianXinOrderAction(){
        $params = $this->post();
        if(empty($params['out_trade_no'])){
            $result = array(
                'success'=>false,
                'errorDesc'=>"缺少参数out_trade_no",
            );
            $this->returnJson($result);
        }

        if(empty($params['timestamp'])){
            $result = array(
                'success'=>false,
                'errorDesc'=>"缺少参数timestamp",
            );
            $this->returnJson($result);
        }

        if(empty($params['sign'])){
            $result = array(
                'success'=>false,
                'errorDesc'=>"缺少参数sign",
            );
            $this->returnJson($result);
        }
        $result = M('Platform')->getDianxinOrder($params['out_trade_no'],$params['timestamp'],$params['sign']);
        $this->returnJson($result);

    }

    /**
     * 微信小程序异步通知给玩家发送游戏礼包道具
     * @throws Exception
     */
    public function sendWxGameGiftAction() {
        $signParams = $this->post();
        //验证签名
        $checkSignRes = M('Common_Sign')->checkSign($signParams);
        if (empty($checkSignRes)){
            E(Constant_Status::PLATFORM_PARAM_ILLEGAL);
        }
        if(empty($signParams['uid']) || empty($signParams['openid']) || empty($signParams['create_time']) || empty($signParams['good_list']) || !isset($signParams['gift_type'])){
            E(Constant_Status::PLATFORM_PARAM_ILLEGAL);
        }
        $result = M("User_Home")->sendWxGameGift($signParams['uid'], $signParams['openid'], $signParams['create_time'], $signParams['good_list'], $signParams['gift_type']);
        $this->response($result);
    }


}