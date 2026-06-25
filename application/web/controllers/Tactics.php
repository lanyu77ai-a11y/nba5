<?php
//战术
class TacticsController extends Parent_Controller_UserCommon{
    /** @var Model_User_Tactics $model */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_Tactics");
    }
    /**
     * 战术列表
     */
    public function getTacticsListAction(){
        $type = (int)$this->post('type', 1);
        $lineUpId = (int)$this->post('player_line_up_id', 0);
        if(empty($type) || empty($lineUpId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getTacticsList($type , $lineUpId);
        $this->response($result);
    }

    /*
     * 战术解锁
     */
    public function unlockTacticsAction(){
        $tacticsId = (int)$this->post('tactics_id', 0);
        if(empty($tacticsId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->unlockTactics($tacticsId);
        $this->response($result);
    }

    /**
     * 战术详情
     */
    public function getTacticsInfoAction(){
        $lineUpId = (int)$this->post('player_line_up_id', 0);
        $tacticsId = (int)$this->post('tactics_id', 0);
        $type = (int)$this->post('type', 1);
        if(empty($type)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getTacticsInfo($type , $lineUpId , $tacticsId);
        $this->response($result);
    }

    /**
     * 使用该战术
     */
    public function useTacticsAction(){
        $lineUpId = (int)$this->post('player_line_up_id', 0);
        $tacticsId = (int)$this->post('tactics_id', 0);
        if(empty($tacticsId) || empty($lineUpId) || !tt_is_int($lineUpId) || !tt_is_int($tacticsId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->useTactics($tacticsId , $lineUpId);
        $this->response($result);
    }

    /**
     * 战术升级
     */
    public function upgradeAction(){
        $tacticsId = (int)$this->post('tactics_id', 0);
        if(empty($tacticsId) || !tt_is_int($tacticsId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->upgrade($tacticsId);
        $this->response($result);
    }

    /**
     * 战术升级重置
     */
    public function levelResetAction(){
        $staticTacticsId = (int)$this->post('static_tactics_id', 0);
        if(empty($staticTacticsId) || !tt_is_int($staticTacticsId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->levelReset($staticTacticsId);
        $this->response($result);
    }

    /**
     * 战术风格列表
     * @throws Exception
     */
    public function styleListAction(){
        $lineUpId = (int)$this->post('player_line_up_id', 0);
        if(empty($lineUpId) || !tt_is_int($lineUpId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->styleList($lineUpId);
        $this->response($result);
    }

    /**
     * 使用该战术风格
     * @throws Exception
     */
    public function useStyleAction(){
        $lineUpId = (int)$this->post('player_line_up_id', 0);
        $type = (int)$this->post('type', 0);
        $styleId = (int)$this->post('style_id', 0);

        if(empty($lineUpId) || !tt_is_int($lineUpId)){
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($type) || !tt_is_int($type)){
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($styleId) || !tt_is_int($styleId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->useStyle($lineUpId, $type, $styleId);
        $this->response($result);
    }

}