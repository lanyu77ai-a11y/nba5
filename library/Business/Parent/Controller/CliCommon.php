<?php
/**
 * 命令行公共类
 */
class Parent_Controller_CliCommon extends Parent_Controller_Base {
    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        if(empty(Yaf_Dispatcher::getInstance()->getRequest()->isCli())) {
            exit("Error: Request not exists");
        }
        parent::init();
    }

    /**
     * @return array
     */
    protected function getParams() {
        $params = Yaf_Dispatcher::getInstance()->getRequest()->getParams();
        return $params;
    }
}