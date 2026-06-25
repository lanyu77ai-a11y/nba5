<?php
// 物理路径(以 / 结尾)
define('PROJECT_PATH', dirname(__DIR__) . "/"); // 工程目录
define('APP_PATH', PROJECT_PATH . "application/"); // 应用模块目录


define('LIBRARY_PATH', PROJECT_PATH . "library/"); // 公共库目录
define('COMMON_PATH', LIBRARY_PATH . "Common/"); // 公共函数库
define('BUSINESS_PATH', LIBRARY_PATH . "Business/"); // 业务库路径
define('CONFIG_PATH', PROJECT_PATH . "conf/"); // 配置文件路径
define('VENDOR_PATH', PROJECT_PATH . "vendor/"); // 第三方类库

define('UTIL_PATH', LIBRARY_PATH . "Util/"); // 公共工具类库
define('CORE_PATH', LIBRARY_PATH . "Core/"); // 框架用类库

define('MODEL_PATH', BUSINESS_PATH . "Model/"); // 业务库中的 业务层
define('STATIC_PATH', BUSINESS_PATH . "Static/"); // 业务库中的静态数据业务层
define('DAO_PATH', BUSINESS_PATH . "Dao/"); // 业务库中的 数据库层
define('PARENT_PATH', BUSINESS_PATH . "Parent/"); // 业务库中的基类
define('CONSTANT_PATH', BUSINESS_PATH . "Constant/"); // 业务相关的常量类

define('QUEUE_PATH', PROJECT_PATH . "queue/"); // 队列服务目录

define('LOG_PATH', PROJECT_PATH . "log/"); // 日志文件目录
define('DAEMON_LOG_PATH', LOG_PATH . "daemon/"); // 守护进程日志

define('ZONE', 'America/New_York');     //定义范特西直播时区
