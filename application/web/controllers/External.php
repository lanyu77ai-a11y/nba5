<?php
/**
 * 校验渠道登录凭据，生成本地用户凭据
 * Class PlatformController
 */
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Credentials: true");
header('Content-Type:application/json; charset=utf-8');
class ExternalController extends Parent_Controller_Base {

    public function init() {
        parent::init();
        // 获取当$前已登录用户
        $userToken = $this->get(Model_User_Player::TEAM_USER_TOKEN);
        if(!$userToken){
            $userToken = $this->post(Model_User_Player::TEAM_USER_TOKEN);
        }
        if(empty($userToken)) {
            E(Constant_Status::ILLEGAL_REQUEST);
        }
        M('External')->init($userToken);
    }
    /**
     * [getBallotRoomAction 选票房间]
     */
    public function getBallotRoomAction(){
        $result = M('External')->ballotRoom();
        $this->response($result);
    }

    /**
     * [saveBallotAction 保存选票]
     * @Author: Lvzhaoxing
     * @Time: 2024/11/13   18:07
     */
    public function saveBallotAction(){
        $pos = [];
        for($i=1; $i<=5; $i++){
            $pos[$i] = $this->post('pos'.$i, 0);
            if(empty($pos[$i])){//必须全选
                E(Constant_Status::PARAM_ERROR);
            }
        }
        $roomId = $this->post('room_id', 0);
        $result = M('External')->saveBallot($pos, $roomId);
        $this->response($result);
    }


    /**
     * [getPlayerBallotListAction 我的选票历史]
     * @Author: Lvzhaoxing
     * @Time: 2024/11/14   15:04
     */
    public function getPlayerBallotListAction(){
        $result = M('External')->getPlayerBallotList();
        $this->response($result);
    }

    /**
     * [getRankListAction 排行榜]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/11/14   17:37
     */
    public function getRankListAction(){
        $type = $this->post('type', 0);
        if(!in_array($type, Model_External::RANK_TYPE) && $type != Model_External::RANK_TYPE[4]){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('External')->getRankList($type);
        $this->response($result);
    }

    /**
     * [get7DayRankListAction 7日排行]
     * @Time: 2024/11/22   13:16
     */
    public function get7DayRankListAction(){
        $result = M('External')->get7RankList();
        $this->response($result);
    }

}