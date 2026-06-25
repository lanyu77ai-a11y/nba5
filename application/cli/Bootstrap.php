<?php
/**
 * Created by liyang
 * Date: 2016-06-30 9:40
 */
require_once(PROJECT_PATH . "conf/BootstrapBase.php");
class Bootstrap extends BootstrapBase {
    public function _initCliConfig() {
        // 关闭自动加载模板
        Yaf_Dispatcher::getInstance()->autoRender(false);
    }
}