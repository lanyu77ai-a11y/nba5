<?php
/**
 * Created by liyang
 */

/**
 * 远程get
 * @param $url
 * @param array $data
 * @return mixed
 */
function tt_send_get($url, $data = array()) {
    $url .= "?" . http_build_query($data);
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_HEADER, 0);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1 );
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    $result = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE); //响应码
    $error = curl_error($ch);
    curl_close($ch);
    if($error || $httpCode != 200) {
        E(Constant_Status::NETWORK_ERROR);
    }
    return $result;
}

/**
 * 远程post
 * @param $url
 * @param array $data
 * @param bool $encode
 * @param array $headers
 * @return string
 */
function tt_send_post($url, $data = array(), $encode = false, $headers = array()) {
    if($encode) {
        $params = json_encode($data);
    }
    else {
        $params = http_build_query($data);
    }
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_HEADER, 0);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $params);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $result = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE); //响应码
    $error = curl_error($ch);
    curl_close($ch);
    if($error || $httpCode != 200) {
        E(Constant_Status::NETWORK_ERROR);
    }
    return $result;
}

/**
 * 数据通过API请求通知前端
 * @param int $type 1=广播 2=通知玩家
 * @param int $msgType 消息类型 1000=静态数据更新
 * @param array $data
 * @param array $pids
 * @return string
 */
function tt_api_post_notify(int $type, int $msgType, array $data, array $pids = []) {
    $data = array('type' => $type, 'msg_type' => $msgType, 'content' => json_encode($data, JSON_UNESCAPED_UNICODE));
    if ($type == 2 && $pids) {
        $data['pids'] = implode(',', $pids);
    }
    $data['server_id'] = (int)(C('APP_INFO.server_id'));
    return tt_send_post(C('API_URL').'/notify', $data);
}

/**
 * @param $path
 * @param $data
 * @return array
 */
function tt_api_post($path, $data) {
    return json_decode(M('Common_Curl')->keepSendPost(C('API_URL').'/'.$path, $data), true);
}

/**
 * @param $path
 * @param $data
 * @return array
 */
function tt_api_get($path, $data = []) {
    return json_decode(tt_send_get(C('API_URL').'/'.$path, $data), true);
}

/**
 * NBA data HTTP GET
 * @param $url
 * @return mixed
 */
function tt_nba_http_get($url) 
{
    $headers = array(
        'Referer: https://www.nba.com/',
        'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
      );

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_HEADER, 0);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1 );
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

    $result = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    if ($error || $httpCode != 200)
    {
        E(Constant_Status::NETWORK_ERROR);
    }

    return $result;
}
