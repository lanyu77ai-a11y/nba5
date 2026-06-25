<?php

/**
 * 正则表达式判断
 * @param $pattern
 * @param $subject
 * @return bool
 */
function tt_is_by_preg($pattern, $subject) {
    return preg_match($pattern, $subject) === 1;
}

/**
 * 是否是正整数
 * @param $value
 * @return bool
 */
function tt_is_int($value) {
    return tt_is_by_preg('/^(([1-9][0-9]*))$/', $value);
}

/**
 * 去除空白字符
 * @param $str
 * @return string
 */
function tt_trim($str) {
    return preg_replace("/(\r\n|\n|\r|\t|\s)/i", '', $str);
}

/**
 * 检查昵称是否合法
 * @param $args
 * @return string
 */
function tt_preg_player_name($playerName) {
    $pattern ='/^[A-Za-z0-9-\\x{4e00}-\\x{9fa5}]{2,8}$/u';
    return tt_is_by_preg($pattern, $playerName);
}