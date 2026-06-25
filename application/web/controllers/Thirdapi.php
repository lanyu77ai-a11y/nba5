<?php

/**
 * @Notes:web请求
 * @Interface ThirdapiController
 * @Time: 2024/11/19   15:39
 */
class ThirdapiController extends Parent_Controller_Web_Base
{
    public function init() {
        parent::init();
    }

    private function _checkParams($params){
        if (!isset($params['game_id']) || $params['game_id'] != C('THIRD_INFO.game_id')) {
            E(Constant_Status::PLATFORM_PARAM_ILLEGAL);
        }
        $now = tt_time();
        $time = (int)$params['timestamp']??0;
        if($time < ($now - 300) || $time > ($now+300)){//有效期+-5分钟
            E(Constant_Status::PLATFORM_PARAM_ILLEGAL);
        }
        //验证签名
        $checkSignRes = M('Common_Sign', C('THIRD_INFO.hupu.private_key'))->checkSign($params);
        if (empty($checkSignRes)){
            E(Constant_Status::PLATFORM_PARAM_ILLEGAL);
        }
    }

    /**
     * [getHupuBallotListAction 虎扑：获取投票榜单]
     * @throws Exception
     * @Time: 2024/11/19   15:53
     */
    public function getHupuBallotListAction() {
        $signParams = $this->post();//['sign'=>1,'period'=>2,'timestamp'=>3,'game_id'=>4]
        $this->_checkParams($signParams);
        $period = (int)$signParams['period']??0;//Ymd
        if(empty($period)){
            E(Constant_Status::PLATFORM_PARAM_ILLEGAL);
        }
        //强制15天最近
        $result = M('External')->get7RankApiList($period);
        $this->response($result);
    }
}