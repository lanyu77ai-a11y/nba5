<?php
/**
 * Created by PhpStorm.
 * User: weilai
 * Date: 2016/8/23
 * Time: 10:22
 */
class Model_Common_ErrorResult extends Model_Base {
    private $errorResult = array();
    private $params = array();
    private $errorMessage = '';

    /**
     * 设置错误信息
     * @param $error
     */
    public function setErrorResult($error) {
        $this->errorResult = $error;
    }

    /**
     * 获取错误信息
     * @return array
     */
    public function getErrorResult() {
        return $this->errorResult;
    }

    /**
     * 设置参数信息
     * @param $params
     */
    public function setParams($params) {
        $this->params = $params;
    }

    /**
     * 获取参数
     * @return array
     */
    public function getParams() {
        return $this->params;
    }

    /**
     * 设置错误输出
     * @param $msg
     */
    public function setErrorMessage($msg) {
        $this->errorMessage = $msg;
    }

    /**
     * 获取错误输出
     * @return string
     */
    public function getErrorMessage() {
        return $this->errorMessage;
    }
}