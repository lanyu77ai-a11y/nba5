<?php
/**
 * Copyright (c) 2020,大事科技
 * 文件名称:Sign.php
 * 摘    要: 签名验签服务
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2020/4/20
 */
class Model_Common_Sign extends Model_Base {

    protected $secretKey = '';//加密key

    public function __construct($secretKey = '') {
        parent::__construct();
        if (empty($secretKey)){
            $secretKey = C('APP_INFO.private_key');
        }
        $this->secretKey = $secretKey;
    }

    /**
     * @desc 验证签名正确性
     * @param $params array 接收参数
     * @return bool 签名结果
     * @throws Exception
     */
    public function checkSign($params) {
        $sign           = $params['sign'];
        $paramFilter    = $this->_paraFilter($params);          //除去待签名参数数组中的空值和签名参数
        $paramSort      = $this->_argSort($paramFilter);        //对待签名参数数组排序
        $preStr         = $this->_createLinkstring($paramSort); //把数组所有元素，按照“参数=参数值”的模式用“&”字符拼接成字符串
        return $this->_md5Verify($preStr, $sign, $this->secretKey);
    }

    /**
     * @desc 获取签名
     * @param $params array 需要签名的参数
     * @return string 签名结果
     * @throws Exception
     */
    public function getSign($params) {
        $paramFilter    = $this->_paraFilter($params);           //除去待签名参数数组中的空值和签名参数
        $paramSort      = $this->_argSort($paramFilter);        //对待签名参数数组排序
        $preStr         = $this->_createLinkstring($paramSort); //把数组所有元素，按照“参数=参数值”的模式用“&”字符拼接成字符串

        return $this->_md5Sign($preStr, $this->secretKey);
    }

    /**
     * @desc 除去数组中的空值和签名参数
     * @param $para array 签名参数组
     * @return array 去掉空值与签名参数后的新签名参数组
     * @throws Exception
     */
    private function _paraFilter($para) {
        $paramFilter = array();
        if (empty(!$para)){
            foreach ($para as $key => $val){
                if ($key == "sign" || empty($val)) {
                    continue;
                } else {
                    $paramFilter[$key] = $para[$key];
                }
            }
        }
        return $paramFilter;
    }

    /**
     * @desc 对数组排序
     * @param $para array 排序前的数组
     * @return array 排序后的数组
     * @throws Exception
     */
    private function _argSort($para) {
        ksort($para);
        reset($para);
        return $para;
    }

    /**
     * @desc 签名字符串
     * @param $preStr string 需要签名的字符串
     * @param $key string 私钥
     * @return string 签名结果
     * @throws Exception
     */
    private function _md5Sign($preStr, $key) {
        $preStr = $preStr . $key;
        return md5($preStr);
    }

    /**
     * @desc 验证签名
     * @param $preStr string 需要签名的字符串
     * @param $sign string 签名结果
     * @param $key string 私钥
     * @return bool 签名结果
     * @throws Exception
     */
    private function _md5Verify($preStr, $sign, $key) {
        $mySign = $this->_md5Sign($preStr, $key);

        if ($mySign == $sign) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * @desc 把数组所有元素，按照“参数=参数值”的模式用“&”字符拼接成字符串
     * @param $para array 需要拼接的数组
     * @return string 拼接完成以后的字符串
     */
    private function _createLinkstring($para) {
        if (empty($para)){
            return '';
        }

        return urldecode(http_build_query($para));
    }
}