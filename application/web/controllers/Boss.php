<?php
class BossController extends Parent_Controller_UserCommon {

    public function __construct() {
        parent::__construct();
    }

    /***  个人BOSS  ***/


    /**
     * [personalListAction 个人boss列表]
     * @Time: 2025/1/13   14:50
     */
    public function personalListAction(){
        $result = M('User_BossPersonal')->personalList();
        $this->response($result);
    }


    /**
     * [personalNpcListAction NPC阵容]
     * @throws Exception
     * @Time: 2025/1/14   13:41
     */
    public function personalNpcListAction(){
        $bossId = (int)$this->post('boss_id', 0);
        if(empty($bossId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_BossPersonal')->personalNpcList($bossId);
        $this->response($result);
    }

    /**
     * [personalFightAction 战斗]
     * @Time: 2025/1/14   14:13
     */
    public function personalFightAction(){
        $bossId = (int)$this->post('boss_id', 0);
        if(empty($bossId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_BossPersonal')->personalFight($bossId);
        $this->response($result);
    }

    /**
     * [personalSweptAction 扫荡]
     * @throws Exception
     * @Time: 2025/1/14   14:50
     */
    public function personalSweptAction(){
        $bossId = (int)$this->post('boss_id', 0);
        if(empty($bossId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_BossPersonal')->personalSwept($bossId);
        $this->response($result);
    }}
