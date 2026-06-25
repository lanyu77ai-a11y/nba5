<?php
class BootstrapBase extends Yaf_Bootstrap_Abstract {
    private $configFiles = array();

    /**
     * @param string|array $files 文件全路径名或数组
     */
    protected function addConfigFiles($files) {
        if (is_array($files)) {
            $this->configFiles = array_merge($files, $this->configFiles);
        }
        else if (!empty($files)) {
            array_unshift($this->configFiles, $files);
        }
    }

    /**
     * 设置时区
     */
    public function _initTimeZone() {
        date_default_timezone_set("PRC");
    }

    /**
     * 自动加载类
     */
    public function _initLoader() {
        $globalPath = Yaf_Loader::getInstance()->getLibraryPath();
        foreach (array('MysqlCore', 'SingletonCore', 'HashidsCore') as $file) {
            Yaf_Loader::getInstance()->setLibraryPath(CORE_PATH, true)->autoload($file);
        }

        Yaf_Loader::getInstance()->setLibraryPath($globalPath, true);
    }

    /**
     * 遍历Common文件夹加载所有功能函数
     */
    public function _initCommonFunctions() {
        foreach (array('cache_function', 'core_function', 'time_function', 'algorithm_function', 'regex_function', 'io_function') as $file) {
            Yaf_Loader::import(COMMON_PATH.$file.'.php');
        }
    }

    /**
     * 加载配置文件
     */
    public function _initConfig() {
        $this->addConfigFiles(array(
            CONFIG_PATH . 'TableConfig.php',
            CONFIG_PATH . 'StaticConfig.php',
            CONFIG_PATH . 'ServerConfig.php',
        ));
        foreach($this->configFiles as $file) {
            if (file_exists($file)) {
                $config = include($file);
                C($config);
            }
        }

        //REDIS配置重命名(常规配置和常驻数据共享其他节点)
        C('SOLID_REDIS', C('REDIS'));
        C('SOLID_REDIS.MASTER', C('REDIS.SOLID.MASTER'));
        C('SOLID_REDIS.SLAVES', C('REDIS.SOLID.SLAVES'));
    }

    /**
     * 销毁
     */
    public function _initDestroy() {
        register_shutdown_function(array('SingletonCore', 'destroy'));
    }
}