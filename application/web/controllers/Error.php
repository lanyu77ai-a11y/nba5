<?php

/**
 * 错误异常处理器
 */

class ErrorController extends Parent_Controller_Base
{
    public function errorAction()
    {
        $e = $this->_request->getException();

        try {
            $code = $e->getCode();
            if(is_numeric($code) && $code < 0) {
                $this->errorResponse($code);
            } else {
                $this->error($e);
            }
        } catch (Exception $e) {
            $this->error($e);
        }
        return false;
    }

    /**
     * 统一错误输出
     * @param $e
     */
    private function error($e) {
        if(C('PUBLISH_VERSION') > 10) {
            $this->errorResponse(Constant_Status::NETWORK_ERROR);
        }
        else {
            print_r($e);
        }
    }


    /**
     * 错误前端返回(data中会包含一些错误信息)
     * @param $code
     */
    private function errorResponse($code) {
        /** @var Model_Common_ErrorResult $errorModel */
        $errorModel = M('Common_ErrorResult');
        $errorMessage = $errorModel->getErrorMessage();
        if(empty($errorMessage)) {
            $errorResult = $errorModel->getErrorResult();
            $errorMessage = vsprintf(Static_Data::getErrorMessage($code), $errorResult);
        }

        //监控游戏退出错误码
        if (in_array($code, [
            Constant_Status::PLAYER_FREEZE,
            Constant_Status::PLAYER_EXPIRE, -110,
            Constant_Status::COOPERATE_SIGN_ERROR, -113,
            Constant_Status::PLATFORM_CHECK_TOKEN_FAIL,
            Constant_Status::PLATFORM_PARAM_ILLEGAL,
            Constant_Status::PLATFORM_PLAYER_LIST_EMPTY,
            Constant_Status::PLATFORM_PLATFORM_NOT_EXISTS,
            Constant_Status::PLATFORM_TOKEN_REPLACEMENT,
            Constant_Status::PLATFORM_TOKEN_EMPTY,
        ])) {
            M('Common_Tracer')->trace(Model_Common_Tracer::LOGOUT, $this->playerId, 1, abs($code), [$_SERVER['REQUEST_METHOD'] == 'GET' ? 0 : 1], true);
        }

        $errorParams = $errorModel->getParams();
        //必须先执行异常锁释放,才能执行clear
        Redis()->throwUnlock();
        Redis()->clear();
        exit(json_encode(array('status' => $code, 'message' => $errorMessage, 'server_time'=>tt_time(),'params'=> $this->post(), 'extra_params' => $errorParams), JSON_UNESCAPED_UNICODE));
    }
}
