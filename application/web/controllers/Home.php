<?php

/**
 * @Notes:个人中心
 * @Interface HomeController
 * @author: Lvzhaoxing
 * @Time: 2023/5/31   10:44
 */
class HomeController extends Parent_Controller_UserCommon {

    /**
     * [homeAction 个人中心]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/29   20:25
     */
    public function indexAction(){
        $result = M('User_Home')->index();
        $this->response($result);
    }

    /**
     * [getBindMobileRewardAction 绑定手机号要送的奖励]
     * @Author: Lvzhaoxing
     * @Time: 2023/9/7   12:00
     */
    public function getBindMobileRewardAction(){
        $result = M('User_Home')->getBindMobileReward();
        $this->response($result);
    }

    /**
     * [updatePlayerNameAction 更改昵称]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/5/31   14:05
     */
    public function updatePlayerNameAction(){
        $nickname = $this->post('nickname', '');
        if(mb_strlen($nickname) > 8 || mb_strlen($nickname) < 2){
            E(Constant_Status::PLAYER_NAME_LENGTH);
        }
        $result = M('User_Home')->updatePlayerName($nickname);
        $this->response($result);
    }

    /**
     * [useRedeemCodeAction 使用兑换码]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/5/31   14:32
     */
    public function useRedeemCodeAction(){
        $content = $this->post('content');
        if(empty($content)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_RedeemCode')->getAvailableRedeem($content);
        $this->response($result);
    }

    /**
     * [updateSwitchConfigAction 设置开关]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/31   15:58
     */
    public function updateSwitchConfigAction(){
        $typeName = $this->post('type_name', '');
        if(empty($typeName)){
            E(Constant_Status::PARAM_ERROR);
        }
        $status = (int)$this->post('status', 1);
        if(!in_array($status, [0, 1, 2])){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Home')->updateSwitchConfig($typeName, $status);
        $this->response($result);
    }

    /**
     * [getRollMessageAction 概率公示]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/31   19:36
     */
    public function getRollMessageAction(){
        $pageCount = $this->request("page_count", 20);
        $lastId = $this->request("last_id", 0);
        $result = M('User_Home')->getRollMessage($pageCount, $lastId);
        $this->response($result);
    }


    /**
     * [getLoginNoticeAction 获取登录公告]
     * @return mixed
     * @Author: Lvzhaoxing
     * @Time: 2023/6/9   15:06
     */
    public function getLoginNoticeAction(){
        $result = M('User_Home')->getLoginNotice(Model_User_Home::TYPE_GAME_NOTICE, 1);
        $this->response($result);
    }

    /**
     * [titleAction 称号列表]
     * @Author: Lvzhaoxing
     * @Time: 2023/8/11   11:26
     */
    public function titleAction(){
        $result = M('User_Title')->getTitleList();
        $this->response($result);
    }

    /**
     * [buyTitleAction 购买称号]
     * @Author: Lvzhaoxing
     * @Time: 2023/8/14   16:22
     */
    public function buyTitleAction(){
        $titleId = $this->request('id', 0);
        $num = (int)$this->request('num', 1);
        if(empty($titleId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Title')->buyTitle($titleId, $num);
        $this->response($result);
    }

    /**
     * [saveTitleBattleAction 上阵称号]
     * @Author: Lvzhaoxing
     * @Time: 2023/8/14   17:44
     */
    public function saveTitleBattleAction(){
        $titleId = (int)$this->request('title_id', 0);//0表示下卡牌
        $pos = (int)$this->request('pos', 0);
        if(empty($pos) || $pos>6 || $pos<1){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Title')->saveTitleBattle($titleId, $pos);
        $this->response($result);
    }

    /**
     * [clearFlagAction 清除红点]
     * @Author: Lvzhaoxing
     * @Time: 2023/9/8   17:20
     */
    public function clearFlagAction(){
        $result = M('User_Title')->clearFlag();
        $this->response($result);
    }

    /**
     * [getDropBaseAction 获取宝箱]
     * @Author: Lvzhaoxing
     * @Time: 2024/11/12   18:12
     */
    public function getDropBaseAction(){
        $dropId = (int)$this->request('drop_id', 0);
        if(empty($dropId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Home')->getDropBase($dropId);
        $this->response($result);
    }

    /*
     * 领取订阅奖励(零境-抖音)
     */
    public function receiveSubscriptionAction(){
        $subscriptionId = $this->post('subscription_id', 0);
        $result = M('User_Home')->receiveSubscription($subscriptionId);
        $this->response($result);
    }

    /*
     * 显示切账号的，账号密码
     */
    public function showChangeAccountAction(){
        $result = M('User_Home')->showChangeAccount();
        $this->response($result);
    }

    public function updateShowChangeAccountAction(){
        $account = $this->post('account', '');
        $pwd = $this->post('pwd', '');
        if(empty($account) || empty($pwd)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Home')->updateShowChangeAccount($account, $pwd);
        $this->response($result);
    }
}