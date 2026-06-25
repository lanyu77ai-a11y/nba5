<?php

/**
 * @Notes: GM 快捷登录
 * @Interface Model_Platform_Passport
 * @author: Lvzhaoxing
 * @Time: 2023/8/4   15:12
 */
class Model_Platform_Passport extends Model_Platform_Abstract {

    private $validH = 3600;//链接有效期1h
    /**
     * 检查各平台独有参数是否合法
     * @param $params
     * @return int
     */
    public function checkParams($params) {
        if(empty($params['sign_params'])) {
            E(Constant_Status::PARAM_ERROR);
        }
    }

    /**
     * 获取天众天平台用户数据
     * @return array|int
     */
    public function getThirdUser(){
        $signParams = json_decode($this->_params['sign_params'], true);
        if(empty($signParams) || empty($this->_params['sign'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        //验证时间
        if(tt_time() > ((int)$signParams['time']+$this->validH)){
            E(Constant_Status::PLATFORM_CHECK_TOKEN_FAIL);
        }
        //验证签名
        $checkSignRes = M('Common_Sign', C('APP_INFO.gm.private_key'))->checkSign($signParams + array('sign' => $this->_params['sign']));
        if (empty($checkSignRes)){
            E(Constant_Status::PLATFORM_PARAM_ILLEGAL);
        }

        return $this->getThirdUserInfo($signParams);

    }

    private function getThirdUserInfo($signParams) {
        $userCode = $signParams['user_code'];
        $playerId = Redis('Player')->getPlayerIdByCode($userCode);
        if (!$playerId) {
            E(Constant_Status::PARAM_ERROR);
        }
        $playerInfo = Redis('Player')->getPlayerById($playerId);
        return array(
            'uid' => $playerInfo['user_id'],
            'isGuest' => 0,
            'player_name' => $playerInfo['player_name'],
            'head_img' => $playerInfo['image'],
            'use_player_name' => 0,
            'tz_third_uid' => $playerInfo['user_id'] ?? '',
            'user_code'=>$playerInfo['user_code'],
            'birthday' => $playerInfo['birthday'] ?? 0,
            'platform_params' => $signParams,
            'server_id' => C('APP_INFO.game_id'),
            'tz_channel' => $signParams['channel'],
        );
    }

}