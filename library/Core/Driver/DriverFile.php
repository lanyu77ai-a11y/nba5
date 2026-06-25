<?php

/**
 * 文件日志驱动
 * Created by liyang
 * Date: 2016-07-04 14:01
 */
class DriverFile {
    protected $config  =   array(
        'log_time_format'   =>  ' c ',
        'log_file_size'     =>  5097152,
        'log_path'          =>  '',
    );

    // 实例化并传入参数
    public function __construct($config=array()){
        $this->config = array_merge($this->config, $config);
    }

    /**
     * 日志写入接口
     * @access public
     * @param string $log 日志信息
     * @param string $destination  写入目标
     */
    public function write($log, $destination='') {
        $now = date($this->config['log_time_format']);
        if(empty($destination)){
            $destination = $this->config['log_path'] . date('y_m_d') . '.log';
        }
        // 自动创建日志目录
        $log_dir = dirname($destination);
        if (!is_dir($log_dir)) {
            mkdir($log_dir, 0755, true);
        }        
        //检测日志文件大小，超过配置大小则备份日志文件重新生成
        if(is_file($destination) && floor($this->config['log_file_size']) <= filesize($destination) ){
            rename($destination,dirname($destination).'/'.time().'-'.basename($destination));
        }
        error_log("[{$now}] " . (isset($_SERVER['REMOTE_ADDR'])?$_SERVER['REMOTE_ADDR']:'') . ' ' . (isset($_SERVER['REQUEST_URI'])?$_SERVER['REQUEST_URI']:'')
            . " \n{$log}\n", 3, $destination);

    }
}
