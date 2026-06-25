<?php
/**
 * 获取和设置配置参数 支持批量定义
 * @param string|array $name 配置变量
 * @param mixed $value 配置值
 * @param mixed $default 默认值
 * @return mixed
 */
function C($name=null, $value=null,$default=null) {
    static $_config = array();
    // 无参数时获取所有
    if (empty($name)) {
        return $_config;
    }
    // 优先执行设置获取或赋值
    if (is_string($name)) {
        if (!strpos($name, '.')) {
            $name = strtoupper($name);
            if (is_null($value))
                return isset($_config[$name]) ? $_config[$name] : $default;
            $_config[$name] = $value;
            return null;
        }
        // 数组设置和获取支持
        $name = explode('.', $name);
        $name[0]   =  strtoupper($name[0]);
        // 多级读取
        if (is_null($value)) {
            $result = $_config;
            foreach ($name as $v) {
                if (isset($result[$v])) {
                    $result = $result[$v];
                }
                else {
                    $result = $default;
                }
            }
            return $result;
        }
        // 二级设置
        $_config[$name[0]][$name[1]] = $value;
        return null;
    }
    // 批量设置 支持两级合并
    else if (is_array($name)){
        $config = array_change_key_case($name,CASE_UPPER);
        foreach ($config as $k => $v) {
            if (array_key_exists($k, $_config) && is_array($v)) {
                $_config[$k] = array_replace_recursive($_config[$k], $v);
            }
            else {
                $_config[$k] = $v;
            }
        }
        return null;
    }
    return null; // 避免非法参数
}

/**
 * 获得Mysql的DB实例
 * @param array $config
 * @return MysqlCore
 */
function DB($config=array()) {
    if(empty($config)) {
        $config = C("MYSQL.DEFAULT");
    }
    return SingletonCore::getSingleton('MysqlCore', $config);
}

/**
 * 抛出异常处理
 * @param string $msg 异常消息
 * @param integer $code 异常代码 默认为0
 * @throws Exception
 */
function E($code, $msg = '') {
    if(!empty($msg)) {
        M('Common_ErrorResult')->setErrorMessage($msg);
    }
    /** @var Model_Common_ErrorResult $errorModel */
    $errorModel = M('Common_ErrorResult');
    if(C('PUBLISH_VERSION') <= 10) {
        $errorModel->setParams(debug_backtrace());
    }
    throw new Exception($msg, $code);
}

/**
 * 实例化Model
 * 默认 Parent_Model_Common
 * @param string $name
 * @param array $config
 * @return Model_Base
 */
function M($name, $config = array()) {
    return SingletonCore::getSingleton("Model_" . $name, $config);
}

/**
 * @desc  实例化 Dao
 * @param string $name
 * @param array $config
 * @return Dao_Base
 */
function Dao($name = "", $config = array()) {
    if (empty($name)) {
        $name = "Dao_Base";
    }
    else {
        $name = "Dao_" . $name;
    }
    return SingletonCore::getSingleton($name, $config);
}

/**
 * 实例化 Redis 数据交互层
 * @param $name
 * @return Model_Redis_Base
 */
function Redis($name = 'Base') {
    return SingletonCore::getSingleton("Model_Redis_" . $name);
}

/**
 * 实例化 跨服Redis
 * @return Model_Redis_CrossBase
 */
function CrossRedis() {
    return SingletonCore::getSingleton("Model_Redis_CrossBase");
}

/**
 * 登录加载
 * @param $name
 * @return Model_Reload_Base
 */
function Reload($name) {
    return SingletonCore::getSingleton("Model_Reload_" . $name);
}

/**
 * @desc 加密解密对象
 * @return HashidsCore
 */
function HASHIDS($config = array()) {
    if (empty($config)){
        $config = array(
            'key'      => Constant_Param::HASHIDS_PLAYER_KEY,
            'len'      => Constant_Param::HASHIDS_PLAYER_LEN,
            'alphabet' => Constant_Param::HASHIDS_PLAYER_ALPHABET,
        );
    }
    return SingletonCore::getSingleton('HashidsCore', $config);
}