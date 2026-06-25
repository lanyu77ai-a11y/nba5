<?php
//商城
class RankController extends Parent_Controller_UserCommon {
    /** @var Model_User_Rank $model */
    private $_model;

    private $type = 0;
    public function init()
    {
        parent::init();
        $this->_model = M("User_Rank");
    }

    /**
     * 排行列表
     */
    public function getRankListAction(){
        $rankKind = (int)$this->get("rank_kind");
        $childKind = (int)$this->get("child_kind");
        if(empty($rankKind)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getRankList($rankKind, $childKind);
        $this->response($result);
    }
}
