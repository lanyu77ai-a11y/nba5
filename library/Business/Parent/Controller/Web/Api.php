<?php
/**
 * 第三方通用接口
 * Created by weilai
 * Date: 2017-04-24 13:48
 */

class Parent_Controller_Web_Api extends Parent_Controller_Base {
    protected $privateKey = '';

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        if(!$this->inWhiteList()){
            $this->_checkApp();
        }
        parent::init();
    }

    protected function inWhiteList(){
        return false;
    }

    /**
     * 验证第三方应用
     */
    private function _checkApp() {
        $signParams = $this->post();
        $checkSignRes = M('Common_Sign', $this->privateKey)->checkSign($signParams);
        if (empty($checkSignRes)){
            E(Constant_Status::COOPERATE_SIGN_ERROR);
        }
    }

    /**
     * 析构
     */
    function __destruct() {
        parent::__destruct();
    }
}