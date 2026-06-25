<?php
//模拟对战
class SimulateController extends Parent_Controller_UserCommon {
    public function init() {
        parent::init();
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_SIMULATE_FIGHT)) {
            E(Constant_Status::FUNCTION_PROVISIONAL_CLOSED);
        }
    }

    /*
     * 主页
     */
    public function indexAction(){
        $type = (int)$this->post('type', 1);
        $result = M('User_Simulate')->index($type);
        $this->response($result);
    }

    /*
     * 分享
     */
    public function shareAction(){
        $type = (int)$this->post('type', 1);
        $result = M('User_Simulate')->share($type);
        $this->response($result);
    }

    /*
     * 获取对手信息
     */
    public function getOpponentInfoAction(){
        $roomId = (int)$this->post('room_id', 0);
        if(empty($roomId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Simulate')->getOpponentInfo($roomId);
        $this->response($result);
    }

    /*
     * 匹配比赛
     */
    public function startMateMatchAction(){
        $type = (int)$this->post('type', 1);
        if(!in_array($type, Model_User_Simulate::SIMULATE_TYPE)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Simulate')->startMateMatch($type);
        $this->response($result);
    }

    /*
     * 取消匹配
     */
    public function cancelMateMatchAction(){
        $type = (int)$this->post('type', 1);
        if(!in_array($type, Model_User_Simulate::SIMULATE_TYPE)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Simulate')->cancelMateMatch($type);
        $this->response($result);
    }


    /**
     * [roomInfoAction 房间信息]
     * @Time: 2026/1/21   10:49
     */
    public function roomInfoAction(){
        $roomId = (int)$this->post('room_id', 0);
        if(empty($roomId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Simulate')->roomInfo($roomId);
        $this->response($result);
    }



    /**
     * [getMyCardsPoolAction 获取我的卡池]
     * @Time: 2026/1/24   17:49
     */
    public function getMyCardsPoolAction(){
        $roomId = (int)$this->post('room_id', 0);
        if(empty($roomId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Simulate')->getMyCardsPool($roomId);
        $this->response($result);
    }


    /**
     * [getPlayerCardsAction 获取玩家卡池]
     * @Time: 2026/1/21   11:57
     */
    public function getPlayerCardsAction(){
        $roomId = (int)$this->post('roomId', 0);
        if(empty($roomId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Simulate')->getPlayerCards($roomId);
        $this->response($result);
    }

    /**
     * [refreshCardsAction 刷新卡池]
     * @Author: Lvzhaoxing
     * @Time: 2026/1/21   16:14
     */
    public function refreshCardsAction(){
        $roomId = (int)$this->post('room_id', 0);
        if(empty($roomId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $isRare = (int)$this->post('is_rare', 0);
        if(!in_array($isRare, [0, 1])){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Simulate')->refreshCards($roomId, $isRare);
        $this->response($result);
    }

    /**
     * [confirmLineupAction 确认阵容]
     * @Time: 2026/1/21   16:39
     */
    public function confirmLineupAction(){
        $roomId = (int)$this->post('room_id', 0);
        if(empty($roomId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Simulate')->confirmLineup($roomId);
        $this->response($result);
    }

    /*
     * 获取比赛信息
     */
    public function getMatchInfoAction(){
        $matchId = (int)$this->post('match_id', 0);
        if(empty($matchId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Simulate')->getMatchInfo($matchId);
        $this->response($result);
    }

    /*
     * 创建房间
     */
    public function createRoomAction(){
        $type = 2;
        $result = M('User_Simulate')->createRoom($type);
        $this->response($result);
    }

    /*
     * 排行榜列表
     */
    public function getCrossRankListAction(){
        $result = M('User_Simulate')->getCrossRankList();
        $this->response($result);
    }

}
