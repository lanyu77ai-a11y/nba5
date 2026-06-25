<?php
class SimulateapiController extends Parent_Controller_Web_Api {
    public function init()
    {
        $this->privateKey = C('CENTER_CONFIG.app_key');
        parent::init();
    }

    /**
     * 获取玩家战斗信息
     * @throws Exception
     */
    public function getPlayerFightInfoAction(){
        $bigServerId = $this->post('big_server_id');
        $playerId = $this->post('player_id');
        $isRobot = $this->post('is_robot');
        $isHost = $this->post('is_host');
        $debuffIds = $this->post('debuff_ids');

        if(!tt_is_int($playerId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Simulate')->getPlayerFightInfo($bigServerId, $playerId, $isRobot, $isHost, $debuffIds);
        $this->response($result);
    }

    /*
     * 创建阵容卡牌
     */
    public function createPlayerLineupCardsAction(){
        $bigServerId = $this->post('big_server_id');
        $playerId = $this->post('player_id');
        $type = $this->post('type', 1);
        $roomId = $this->post('room_id', 0);
        if(empty($playerId) || empty($roomId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Simulate')->createPlayerLineupCards($bigServerId, $playerId, $roomId, $type);
        $this->response($result);
    }
}

