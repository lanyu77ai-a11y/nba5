<?php
//商城
class ShopController extends Parent_Controller_UserCommon {
    /** @var Model_User_Shop $model */
    private $_model;

    private $type = 0;
    public function init()
    {
        parent::init();
        $this->_model = M("User_Shop");
        $this->type = (int)$this->request("type", Constant_Param::SHOP_TYPE_PVE_MATCH);
    }

    private function setActionType() {
        //统计接口分开
        $actionName = Yaf_Dispatcher::getInstance()->getRequest()->getActionName();
        Yaf_Dispatcher::getInstance()->getRequest()->setActionName($actionName.$this->type);
    }

    /**
     * 商城商品列表
     */
    public function getShopListAction(){
        $type = (int)$this->get("type", Constant_Param::SHOP_TYPE_PVE_MATCH);
        $this->setActionType();
        $result = $this->_model->getTypeShopInfoList($type);
        $this->response($result);
    }

    /**
     * 购买商城商品
     * @throws Exception
     */
   public function buyShopAction(){
       $id = (int)$this->post("id");
       $count = (int)$this->post("count", 1);
       $type = (int)$this->post("type", Constant_Param::SHOP_TYPE_PVE_MATCH);
       if(empty($id) || empty($count) || !tt_is_int($id) || !tt_is_int($count)){
           E(Constant_Status::PARAM_ERROR);
       }
       $this->setActionType();
       $result = $this->_model->buyTypeShop($type, $id, $count);
       $this->response($result);
   }

    /**
     * 手动刷新商城
     */
    public function freshShopAction() {
        $type = (int)$this->post("type", Constant_Param::SHOP_TYPE_PVE_MATCH);
        $this->setActionType();
        $result = $this->_model->userFreshTypeShop($type);
        $this->response($result);
    }

    /**
     * 活动商城列表
     */
    public function getActivityShopListAction() {
        $activityId = (int)$this->get("activity_id", 0);
        if(empty($activityId) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getActivityShopList($activityId);

        $this->response($result);
    }

    /**
     * 购买活动商城商品
     */
    public function buyActivityShopAction() {
        $activityId = (int)$this->post("activity_id");
        $id = (int)$this->post("id");
        $count = (int)$this->post("count", 1);
        if(empty($activityId) || empty($id) || empty($count) || !tt_is_int($activityId) || !tt_is_int($id) || !tt_is_int($count)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->buyActivityShop($activityId, $id, $count);

        $this->response($result);
    }

    /**
     * @desc 获得名宿殿堂
     * @throws Exception
     */
    public function getSuperInfoAction() {
        $result = $this->_model->getSuperInfo();
        $this->response($result);
    }

    /**
     * @desc 获得名宿殿堂奖励
     * @throws Exception
     */
    public function getSuperRewardListAction() {
        $result = $this->_model->getSuperRewardList();

        $this->response($result);
    }

    /**
     * @desc 名宿殿堂抽奖
     * @throws Exception
     */
    public function guessLotteryAction() {
        $result = $this->_model->guessLottery((int)$this->post("count", 1));

        $this->response($result);
    }

    /**
     * @desc 购买名宿殿堂券
     * @throws Exception
     */
    public function buySuperFamousTicketAction() {
        $ticketNum = (int)$this->post("ticket_num", 1);
        if(empty($ticketNum) || !tt_is_int($ticketNum)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->buySuperFamousTicket($ticketNum);

        $this->response($result);
    }

    /**
     * @desc 获得教练名宿殿堂
     * @throws Exception
     */
    public function getCoachSuperInfoAction() {
        $result = $this->_model->getCoachSuperInfo();
        $this->response($result);
    }

    /**
     * @desc 获得教练名宿殿堂奖励
     * @throws Exception
     */
    public function getCoachSuperRewardListAction() {
        $result = $this->_model->getCoachSuperRewardList();

        $this->response($result);
    }

    /**
     * @desc 教练名宿殿堂抽奖
     * @throws Exception
     */
    public function guessCoachLotteryAction() {
        $result = $this->_model->guessCoachLottery((int)$this->post("count", 1));

        $this->response($result);
    }

    /**
     * @desc 购买教练名宿殿堂券
     * @throws Exception
     */
    public function buyCoachSuperFamousTicketAction() {
        $ticketNum = (int)$this->post("ticket_num", 1);
        if(empty($ticketNum) || !tt_is_int($ticketNum)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->buyCoachSuperFamousTicket($ticketNum);

        $this->response($result);
    }
}
