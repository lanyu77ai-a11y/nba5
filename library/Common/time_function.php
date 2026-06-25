<?php
/**
 * Created by liyang
 */

/**
 * 创建当前时间戳
 * 默认当前日期
 * @param int $zoneFixed 时间修正
 * @return bool|string
 */
function tt_time($zoneFixed = 0) {
    if(isset($_SERVER['REQUEST_TIME']) && $_SERVER['REQUEST_TIME'] && PHP_SAPI !== 'cli') {
        return $_SERVER['REQUEST_TIME'];
    }
    return time() + $zoneFixed;
}

/**
 * 获取周一的日期格式
 * @param $weeks
 * @return false|string
 */
function tt_monday_date_format($weeks = 0) {
    if(date('N') == 1) {
        $period = date('Ymd');
    } else {
        $period = date('Ymd', strtotime('last monday'));
    }
    if($weeks) {
        $period = date('Ymd', strtotime($period) + $weeks * 7 * 86400);
    }

    return $period;
}

/**
 * 今日凌晨时间戳
 * @return int
 */
function tt_today_zero($timeStamp=0) {
    if(empty($timeStamp)){
        $timeStamp = time();
    }
    return strtotime(date('Ymd', $timeStamp));
}

function  tt_today(){
    return date('Ymd');
}

function  tt_yesterday(){
    return date('Ymd', strtotime('-1 day'));
}

/**
 * 时间戳转换成小数进行排行
 * @param $time
 * @param $len
 * @param $multiple
 * @return float
 */
function tt_rank_decimal($time, $len = 10, $multiple = 1) {
    $decimal = bcsub(1, ('0.'.substr($time, -$len)), $len);
    if($multiple == 1) {
        return $decimal;
    }
    return floatval(bcmul($decimal, $multiple, $len * 2));
}

/**
 * 创建日期
 * 默认当前日期
 * @param string $format
 * @param int $timestamp 0默认为当前时间戳
 * @param string $zone 修改时区
 * @return bool|string
 */
function tt_build_date($format = "Y-m-d H:i:s", $timestamp = 0, $zone = "") {
    if (empty($timestamp)) {
        $timestamp = tt_time();
    }
    $defaultZone = "";
    if (!empty($zone)) {
        $defaultZone = date_default_timezone_get(); // 取服务器默认时区
        date_default_timezone_set($zone);
    }
    $result = date($format, $timestamp);
    if (!empty($defaultZone)) {
        date_default_timezone_set($defaultZone); // 复原服务器默认时区
    }
    return $result;
}

/**
 * 时间字符串转时间戳
 * @param $str
 * @param string $zone 修改时区
 * @return int
 */
function tt_str_to_time($str, $zone = "") {
    $defaultZone = "";
    if (!empty($zone)) {
        $defaultZone = date_default_timezone_get(); // 取服务器默认时区
        date_default_timezone_set($zone);
    }
    $result = strtotime($str);
    if (!empty($defaultZone)) {
        date_default_timezone_set($defaultZone); // 复原服务器默认时区
    }
    return $result;
}

/**
 * 计算年龄
 * @param string $birthday 生日日期
 * @return bool|string
 */
function tt_age($birthday) {
    $age = date('Y', time()) - date('Y', strtotime($birthday)) - 1;
    if (date('m', time()) == date('m', strtotime($birthday))){

        if (date('d', time()) > date('d', strtotime($birthday))){
            $age++;
        }
    }elseif (date('m', time()) > date('m', strtotime($birthday))){
        $age++;
    }
    return $age;
}

/**
 * 获取赛季
 * @return int
 */
function tt_season() {
    $season = (int) date('Y');
    $month = date('n');
    if ($month < 8) {
        --$season;
    }
    return $season;
}

/**
 * 是否新服(开服时间小于等于15天)
 * @param $nowTime
 * @param $serverOpenZeroTime
 * @return bool
 */
function tt_is_new_server($nowTime, $serverOpenZeroTime) {
    $newServerDate = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_NEW_SERVER_DATE);
    if ($serverOpenZeroTime < strtotime($newServerDate)) {
        return false;
    }
    return $nowTime < $serverOpenZeroTime + 15 * 86400;
}

/**
 * 是否未经历2个周4[不包含开服这天],周4是运营活动日
 * @param $nowTime
 * @param $serverOpenTime
 * @return bool
 */
function tt_is_not_pass24($nowTime, $serverOpenTime) {
    return $nowTime < strtotime('next Friday', $serverOpenTime + 86400 * 7);
}

/**
 * 是否合服区(合服时间小于等于7天)
 * @param $nowTime
 * @param $serverOpenZeroTime
 * @return bool
 * @throws Exception
 */
function tt_is_merge_server($nowTime, $serverMergeZeroTime) {
    return $nowTime < $serverMergeZeroTime + 7 * 86400;
}

/**
 * 获取月第三周完整周的星期一
 * @param int $time
 * @return false|string
 */
function tt_month_third_monday($time = 0) {
    if(!empty($time)) {
        $period = date('Ymd', strtotime('third monday of last month', $time));
    } else {
        $period = date('Ymd', strtotime('third monday of this month'));
        //+7 是当前时间段后的下周一时间 因为有排行榜
        $lastDay = date("Ymd",strtotime("+7 days",strtotime($period)));
        $monthDay = date('j', strtotime($lastDay));
        $currentMonthDay = date('j');
        //已结束 取下一期时间
        if($currentMonthDay > $monthDay) {
            $period = date('Ymd', strtotime('third monday of next month'));
        }
    }
    return $period;
}