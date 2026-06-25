<?php

/**
 * 新版征程
 */
class JourneyController extends Parent_Controller_UserCommon
{

    /** @var Model_User_Journey */
    private $_model;

    public function init()
    {
        parent::init();
        $this->_model = M("User_Journey");
    }

    /**
     * 征程主界面
     */
    public function getJourneyListAction()
    {
        $result = $this->_model->getJourneyList();
        $this->response($result);
    }

    /**
     * 关卡详情
     */
    public function getLevelInfoAction()
    {
        $levelId = (int)$this->post("level_id", 0);
        if (empty($levelId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getLevelInfo($levelId);
        $this->response($result);
    }

    /**
     * 挑战关卡
     */
    public function levelFightAction()
    {
        $levelId = (int)$this->post("level_id", 0);
        if (empty($levelId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->levelFight($levelId);
        $this->response($result);
    }

}
