<?php

/**
 * 错误异常处理器
 * Created by PhpStorm.
 * User: weilai
 * Date: 2016/7/4
 * Time: 18:17
 */

class ErrorController extends Parent_Controller_CliCommon
{
    public function errorAction()
    {
        $e = $this->_request->getException();
        print_r($e);

        return false;
    }
}
