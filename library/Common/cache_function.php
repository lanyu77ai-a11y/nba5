<?php
/**
 * Created by PhpStorm.
 * User: weilai
 * Date: 2016/7/5
 * Time: 18:21
 */

/**
 * 获取redis对象
 * @param $config
 * @return Parent_Redis_Base Object
 */
function RDB($config = array()) {
    return SingletonCore::getSingleton('Parent_Redis_Base', $config ?: C('REDIS'));
}

/**
 * 获取key的crc32码
 * @param $key
 * @param $dbNum
 * @return int
 */
function tt_hash_pos($key, $dbNum) {
    $crcCode = sprintf('%u', crc32($key));
    return $crcCode % $dbNum;
}

/**
 * 获取redis的key
 * @param $args
 * @return string
 */
function tt_create_rkey($args) {
    if(!is_array($args)) {
        print_r($args);
    }
    if(count($args) != count($args,1)) {
        print_r(debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS));
    }
    // 使用 strlen 过滤掉空字符串和 null，但保留 0
    $filtered_args = array_filter($args, fn($val) => (string)$val !== '');
    return implode(':', $filtered_args);
}

/**
 * 换取缓存有效期
 * @param int $expire
 * @return int
 */
function tt_get_expire($expire = 0) {
    if(empty($expire)) {
        $expire = C('STATIC_REDIS.expire');
    }
    return (int)($expire / 2);
}
