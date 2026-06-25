<?php
//卡牌租借
class LeaseController extends Parent_Controller_UserCommon {

    //发布租借卡牌
    public function publishAction() {
        $playerCardsId = $this->post('player_cards_id', 0);
        $autoServer = $this->post('auto_server', 0);

        if(!tt_is_int($playerCardsId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_Lease")->publish($playerCardsId, $autoServer);
        $this->response($result);
    }

    //下架租借卡牌
    public function OffShelfAction() {
        $leaseId = $this->post('id', 0);
        if(!tt_is_int($leaseId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_Lease")->OffShelf($leaseId);
        $this->response($result);
    }

    //租借竞价
    public function bidAction() {
        $id = $this->post('id', 0);
        $bidType = $this->post('type', 0);
        if(!tt_is_int($id)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_Lease")->bid($id, $bidType);
        $this->response($result);
    }

    //竞价历史记录
    public function bidHistoryAction() {
        $leaseId = $this->post('id', 0);
        if(!tt_is_int($leaseId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_Lease")->bidHistory($leaseId);
        $this->response($result);
    }

    //我的挂牌列表
    public function myPublishListAction() {
        $result = M("User_Lease")->myPublishList();
        $this->response($result);
    }

    //我的交易列表
    public function myOrderListAction() {
        $result = M("User_Lease")->myOrderList();
        $this->response($result);
    }

    //交易市场
    public function marketListAction() {
        $marketType = $this->post('type', 0);
        $selectState = $this->post('state', 1);
        $selectPos = $this->post('position', 0);
        $selectQuality = $this->post('quality', 0);
        $selectTeamId = $this->post('team_id', 0);

        $pageCount = $this->post('page_count', 0);
        $lastIndexId = $this->post('last_index_id', 0);
        $sortType = $this->post('sort_type', 0);

        if(!tt_is_int($marketType)){
            E(Constant_Status::PARAM_ERROR);
        }
        if(!tt_is_int($selectState)){
            E(Constant_Status::PARAM_ERROR);
        }
        if(!tt_is_int($pageCount)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_Lease")->marketList($marketType, $selectState, $selectPos, $selectQuality, $selectTeamId ,$pageCount, $lastIndexId, $sortType);
        $this->response($result);
    }

}
