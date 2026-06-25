<?php

/**
 * Created by liyang
 * Date: 2016-07-04 14:53
 */
require_once("Driver/DriverFile.php");
class LogCore {
    // 日志级别 从上到下，由低到高
    const EXCEPTION = 'EXCEPTION';  // 异常
    const ALERT = 'ALERT';  // 警戒性错误: 必须被立即修改的错误
    const CRIT = 'CRIT';  // 临界值错误: 超过临界值的错误，例如一天24小时，而输入的是25小时这样
    const ERR = 'ERR';  // 一般错误: 一般性错误
    const WARN = 'WARN';  // 警告性错误: 需要发出警告的错误
    const NOTICE = 'NOTICE';  // 通知: 程序可以运行但是还不够完美的错误
    const INFO = 'INFO';  // 信息: 程序输出信息
    const DEBUG = 'DEBUG';  // 调试: 调试信息
    const SQL = 'SQL';  // SQL：SQL语句 注意只在调试模式开启时有效

    // 日志信息
    static protected $log = array();

    // 日志存储
    static protected $storage = null;

    /**
     * 日志直接写入
     * @static
     * @access public
     * @param string $message 日志信息
     * @param string $level  日志级别
     * @param string $destination  写入目标
     * @return void
     */
    static function write($message, $level=self::ERR, $destination='') {
        if (defined('PHP_LOG_PATH')) {
            if (!self::$storage) {
                $config['log_path'] = PHP_LOG_PATH;
                self::$storage = new DriverFile($config);
            }
            if (empty($destination)) {
                $destination = PHP_LOG_PATH . date('y_m_d') . '.log';
            }
            self::$storage->write("{$level}: {$message}", $destination);
        }
    }
}