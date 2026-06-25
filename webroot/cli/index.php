<?php
// 应用入口文件
if (PHP_SAPI !== 'cli') {
    exit("Error: Request not exists");
}
set_time_limit(0);
ini_set('default_socket_timeout', -1);
Yaf_Loader::import(__DIR__ . "/../../conf/Constant.php"); // 从公共配置文件中导入配置
$config = require_once(CONFIG_PATH . "Application.php"); // 读取应用配置

$config['application']['directory'] = APP_PATH . "cli";
$app = new Yaf_Application($config);
$app->bootstrap()->getDispatcher()
    ->dispatch(new Yaf_Request_Simple());