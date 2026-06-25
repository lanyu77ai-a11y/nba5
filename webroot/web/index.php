<?php
// 应用入口文件
Yaf_Loader::import(__DIR__ . "/../../conf/Constant.php"); // 从公共配置文件中导入配置
$config = require_once(CONFIG_PATH . "Application.php"); // 读取应用配置
$config['application']['directory'] = APP_PATH . "web";
$app = new Yaf_Application($config);
$app->bootstrap()->run();