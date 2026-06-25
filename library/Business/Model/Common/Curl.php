<?php
/**
 * curl请求
 */
class Model_Common_Curl extends Model_Base {
    private static $ch;

    /**
     * 长链POST发送
     * @param $url
     * @param $data
     * @param $encode
     * @param $headers
     * @return bool|string
     * @throws Exception
     */
    public function keepSendPost($url, $data = array(), $encode = false, $headers = array()) {
        if($encode) {
            $params = json_encode($data);
        } else {
            $params = http_build_query($data);
        }

        if (!self::$ch) {
            self::$ch = curl_init();
            curl_setopt(self::$ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt(self::$ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt(self::$ch, CURLOPT_HEADER, 0);
            curl_setopt(self::$ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt(self::$ch, CURLOPT_CONNECTTIMEOUT, 10);
            curl_setopt(self::$ch, CURLOPT_POST, 1);
            curl_setopt(self::$ch, CURLOPT_TCP_KEEPALIVE, 1);
        }

        curl_setopt(self::$ch, CURLOPT_URL, $url);
        curl_setopt(self::$ch, CURLOPT_POSTFIELDS, $params);
        curl_setopt(self::$ch, CURLOPT_HTTPHEADER, $headers);
        $result = curl_exec(self::$ch);
        $httpCode = curl_getinfo(self::$ch, CURLINFO_HTTP_CODE); //响应码
        $error = curl_error(self::$ch);
        if($error || $httpCode != 200) {
            curl_close(self::$ch);
            self::$ch = null;
            E(Constant_Status::NETWORK_ERROR);
        }
        return $result;
    }
}