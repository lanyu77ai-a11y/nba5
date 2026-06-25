<?php
/**
 * 好友系统
 * Class FriendsController
 */

class FriendsController extends Parent_Controller_UserCommon {

    /**
     * 好友列表
     */
    public function friendListAction() {
        $result = M('User_Friends')->getList();
        $this->response($result);
    }

    /**
     * 好友切磋列表
     */
    public function getFightListAction() {
        $result = M('User_Friends')->getFightList();
        $this->response($result);
    }

    /**
     * 好友申请列表
     */
    public function applyListAction() {
        $result = M('User_Friends')->applyList();
        $this->response($result);
    }

    /**
     * 一键同意好友
     */
    public function oneKeyAcceptAction() {
        $result = M('User_Friends')->oneKeyAccept();
        $this->response($result);
    }

    /**
     * 一键拒绝好友
     */
    public function oneKeyRefuseAction() {
        $result = M('User_Friends')->oneKeyRefuse();
        $this->response($result);
    }

    /**
     * 查找玩家昵称添加好友
     */
    public function searchAction() {
        $name = $this->get('name');
        if(empty($name)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_Friends')->search($name);
        $this->response($result);
    }

    /**
     * 添加申请
     * @throws Exception
     */
    public function applySearchAction() {
        $name = $this->post('name');
        $serverId = $this->post('server_id');
        if(empty($name) || !tt_is_int($serverId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_Friends')->applySearch($name, $serverId);
        $this->response($result);
    }

    /**
     * 一键申请
     */
    public function oneKeyApplySearchAction() {
        $names = $this->post('names');
        if(empty($names)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Friends')->oneKeyApplySearch($names);
        $this->response($result);
    }

    /**
     * 同意好友申请
     */
    public function acceptAction() {
        $userCode = $this->post('user_code');
        if(empty($userCode)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Friends')->accept($userCode);
        $this->response($result);
    }

    /**
     * 拒绝好友申请
     */
    public function refuseAction() {
        $userCode = $this->post('user_code');
        if(empty($userCode)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_Friends')->refuse($userCode);
        $this->response($result);
    }

    /**
     * 删除好友
     */
    public function deleteAction() {
        $userCode = $this->post('user_code');
        if(empty($userCode)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_Friends')->delete($userCode);
        $this->response($result);
    }

    /**
     * 发起挑战|接受挑战
     */
    public function fightStartAction() {
        $userCode = $this->post('user_code');
        if(empty($userCode)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_Friends')->fightStart($userCode);
        $this->response($result);
    }

    /**
     * 撤销挑战
     */
    public function fightCancelAction() {
        $userCode = $this->post('user_code', '');
        $result = M('User_Friends')->fightCancel($userCode);
        $this->response($result);
    }

    /**
     * 好友本周战报
     */
    public function getMatchListAction(){
        $offset = (int)$this->get('offset', 0);
        $limit = $this->get('limit', 20);
        if(empty($limit) || !tt_is_int($limit)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Friends')->getMatchList($offset, $limit);
        $this->response($result);
    }

    /**
     * 扩容好友数量上限
     */
    public function addFriendLimitAction() {
        $result = M("User_Friends")->addFriendLimit();
        $this->response($result);
    }

    /**
     * 玩家等级奖励列表
     */
    public function getPointsRewardListAction() {
        $result = M('User_Friends')->getPointsRewardList();
        $this->response($result);
    }

    /**
     * 领取好友系统等级奖励
     */
    public function receivePointsRewardAction() {
        $id = $this->post('id', 0);
        if(!tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Friends')->receivePointsReward($id);
        $this->response($result);
    }

    /**
     * 选择胜利宣言
     * @throws Exception
     */
    public function selectTauntAction() {
        $id = $this->post('taunt_id', 0);
        if(!tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Friends')->selectTaunt($id);
        $this->response($result);
    }

    /**
     * 设置星标好友
     * @throws Exception
     */
    public function setBestFriendAction() {
        $userCode = $this->post('user_code');
        if(empty($userCode)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Friends')->setBestFriend($userCode);
        $this->response($result);
    }

    /**
     * 获取玩家名片
     * @throws Exception
     */
    public function getPlayerNameCardAction() {
        $userCode = $this->get('user_code');
        if(empty($userCode)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $seasonId = $this->get('season_id', 0);
        $result = M('User_Friends')->getPlayerNameCard($userCode, Model_User_Lineup::LINEUP_TYPE_SEASON , 0, $seasonId);
        $this->response($result);
    }

    /**
     * 获取推荐好友列表
     */
    public function getRecommendFriendListAction() {
        $result = M('User_Friends')->getRecommendFriendList();
        $this->response($result);
    }

    /**
     * 刷新推荐好友列表
     */
    public function freshRecommendFriendListAction() {
        $result = M('User_Friends')->freshRecommendFriendList();
        $this->response($result);
    }

}