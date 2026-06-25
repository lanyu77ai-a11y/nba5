<?php

/**
 * 单例对象池
 * Created by liyang
 * Date: 2016-07-01 16:41
 */
class SingletonCore {

    private static $_loadedClass = array(); // 对象池

    /**
     * 获得单例,支持同一个类名,不同参数
     * @param $className
     * @param $args
     * @return static
     */
    public static function getSingleton($className, $args = array())  {
        $key = $className.($args ? '_' . md5(is_array($args) ? json_encode($args) : $args) : '');
        if (!self::isClassExists($className, $key)) {
            if($args) {
                self::$_loadedClass[$className][$key] = new $className($args);
            }
            else {
                self::$_loadedClass[$className][$key] = new $className();
            }
        }
        return self::$_loadedClass[$className][$key];
    }

    /**
     * 判断对象是否存在
     * @param $className
     * @param $key
     * @return bool
     */
    public static function isClassExists($className, $key) {
        $pools = isset(self::$_loadedClass[$className]) ? self::$_loadedClass[$className] : array();
        return array_key_exists($key, $pools);
    }

    /**
     * 销毁对象
     */
    public static function destroy() {
        $destroyClassNames = array('Parent_Redis_Base', 'MysqlCore', 'Static_Redis', 'Model_User_Fight');
        foreach($destroyClassNames as $destroyClassName) {
            if(isset(self::$_loadedClass[$destroyClassName]) && self::$_loadedClass[$destroyClassName]) {
                foreach(self::$_loadedClass[$destroyClassName] as $destroyClass) {
                    if(is_callable(array($destroyClass, 'destroy'))) {
                        $destroyClass->destroy();
                    }
                }
            }
        }
    }
}