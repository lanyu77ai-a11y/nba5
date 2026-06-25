<?php
/**
 * 基类
 * Created by liyang
 * Date: 2016-07-01 10:28
 */

class Parent_Controller_Base extends Yaf_Controller_Abstract {
    protected $playerId = 0;
    /**
     * 是否停服状态
     * @var bool
     */
    protected $isStop = false;

    /**
     * 停服后是否跳转到维护页面
     * @var bool
     */
    protected $isToMaintain = true;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        //
    }

    /**
     *
     */
    function __destruct() {
        //
    }

    /**
     * 停服检测
     */
    protected function checkNoticeStop() {
        // 停服状态
        /** @var Model_Static_Parameter $paramModel */
        $paramModel = M("Static_Parameter");
        $noticeStop = $paramModel->getFrontNoticeStop();
        // 维护中 && 不在白名单内
        if ($noticeStop && $noticeStop["state"] == 1) {
            if(!$this->checkWhiteList()) {
                $this->isStop = true;
                if ($this->isToMaintain) {
                    $this->maintain($noticeStop);
                }
            }
        }
    }

    /**
     * 判断是否在白名单
     * @return bool
     */
    protected function checkWhiteList() {
        /** @var Model_Static_Parameter $paramModel */
        $paramModel = M("Static_Parameter");
        $whiteList = $paramModel->getWhiteList();
        if(in_array(tt_get_ip(), $whiteList)) {
            return true;
        }
        return false;
    }

    /**
     * 停服
     * @param $noticeStop
     * @return void
     */
    protected function maintain($noticeStop) {
        $this->maintainResponse(Constant_Status::SERVER_IS_STOP, $noticeStop);
    }

    /**
     * 正常前端返回
     * @param $result
     */
    public function response($result) {
        Redis()->commitMulti();
        exit(json_encode(array('status' => 0, 'result' => $result, 'server_time'=>tt_time()), JSON_UNESCAPED_UNICODE));
    }

    /**
     * 返回json
     * @param $data
     */
    protected function returnJson($data) {
        header('Content-Type:application/json; charset=utf-8');
        exit(json_encode($data, JSON_UNESCAPED_UNICODE));
    }

    /**
     * 停服维护 返回
     * @param $code
     * @param $result
     */
    public function maintainResponse($code,$result) {
        /** @var Model_Common_ErrorResult $errorModel */
        $errorModel = M('Common_ErrorResult');
        $errorResult = $errorModel->getErrorResult();
        $errorMessage = vsprintf(Static_Data::getErrorMessage($code), $errorResult);
        $errorParams = $errorModel->getParams();
        exit(json_encode(array('status' => $code, 'message' => $errorMessage, 'extra_params' => $errorParams,'result' => $result, 'server_time' => tt_time()), JSON_UNESCAPED_UNICODE));
    }

    /**
     * 开服 返回
     */
    public function openServerResponse() {
        exit(json_encode(array('status' => 0, 'server_time' => tt_time()), JSON_UNESCAPED_UNICODE));
    }

    /**
     * 获得请求数据
     * @param array $params 请求参数数据 !传地址
     * @param $key
     * @param mixed $default 默认值（该值默认为null）
     * @param mixed $filters 过滤条件，单个函数名字符串或或多个函数名数组
     * @return mixed 当key不存在，取默认值；key存在则取值，最后进行数据过滤
     */
    private function _request(&$params, $key, $default, $filters) {
        if (null !== $key && !isset($params[$key])) {
            $result = $default;
        }
        else {
            if (null === $key) {
                $result = &$params;
            }
            else {
                $result = $params[$key];
            }
            if (!empty($filters) && !empty($result)) {
                if (!is_array($filters)) {
                    $filters = array($filters);
                }

                foreach($filters as $filter) {
                    // 参数过滤
                    $result = is_array($result) ? $this->_array_map_recursive($filter, $result) : $filter($result);
                }
            }
        }
        return $result;
    }


    /**
     * 递归判断数组所有的值
     * @param $filter
     * @param $data
     * @return array
     */
    private function _array_map_recursive($filter, $data) {
        $result = array();
        foreach ($data as $key => $val) {
            $result[$key] = is_array($val)
                ? $this->_array_map_recursive($filter, $val)
                : call_user_func($filter, $val);
        }
        return $result;
    }

    /**
     * 获得get参数数据
     * @param string $key
     * @param mixed $default 默认值（该值默认为null）
     * @param mixed $filter 过滤条件，单个函数名字符串或单个正则表达（/[0-9]/... /格式）式或多个函数名数组
     * @return mixed 当key不存在，取默认值；key存在则取值，最后进行数据过滤
     */
    protected function get($key = null, $default = null, $filter = array("strip_tags")) {
        return $this->_request($_GET, $key, $default, $filter);
    }

    /**
     * 获得post参数数据
     * @param $key
     * @param mixed $default 默认值（该值默认为null）
     * @param mixed $filter 过滤条件，单个函数名字符串或多个函数名数组
     * @return mixed 当key不存在，取默认值；key存在则取值，最后进行数据过滤
     */
    protected function post($key = null, $default = null, $filter = array("strip_tags")) {
        $post = file_get_contents('php://input');
        if($post) {
            $post = json_decode($post, true);
        }
        if(empty($post)) {
            $post = $_POST;
        }
        return $this->_request($post, $key, $default, $filter);
    }

    /**
     * 获得request参数数据
     * @param $key
     * @param mixed $default 默认值（该值默认为null）
     * @param mixed $filter 过滤条件，单个函数名字符串或多个函数名数组
     * @return mixed 当key不存在，取默认值；key存在则取值，最后进行数据过滤
     */
    protected function request($key = null, $default = null, $filter = array("strip_tags")) {
        $request = $_REQUEST;

        $requestInput = file_get_contents('php://input');
        if (!empty($requestInput)){
            $requestInput = json_decode($requestInput, true);
            if (!empty($requestInput)){
                $request = array_merge($requestInput, $request);
            }
        }

        return $this->_request($request, $key, $default, $filter);
    }

    /**
     * 获取某个响应头信息
     * @param $key
     * @return mixed
     */
    protected function header($key) {
        $servers = Yaf_Dispatcher::getInstance()->getRequest()->getServer();
        return !empty($servers['HTTP_'.$key]) ? $servers['HTTP_'.$key] : '';
    }
}