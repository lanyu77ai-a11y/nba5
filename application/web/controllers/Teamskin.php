<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Teamskin.php
 * 摘    要: 皮肤控制器
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/6/28
 */


class TeamskinController extends Parent_Controller_UserCommon {
    /** @var Model_User_TeamSkin $model */
    private $_model;
    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_TeamSkin");
    }

    /**
     * @desc 购买球队皮肤
     * @throws Exception
     */
    public function buyTeamSkinAction(){
        $teamSkinId = (int)$this->post('team_skin_id',0);

        if (empty($teamSkinId) || !tt_is_int($teamSkinId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->buyTeamSkin($teamSkinId);
        $this->response($result);
    }

    /**
     * @desc 使用球队皮肤
     * @throws Exception
     */
    public function useTeamSkinAction(){
        $teamSkinId = (int)$this->post('team_skin_id',0);

        if (empty($teamSkinId) || !tt_is_int($teamSkinId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->useTeamSkin($teamSkinId);
        $this->response($result);
    }

    /**
     * @desc 随机皮肤开关
     * @throws Exception
     */
    public function randSwitchAction(){
        $isOpenRand = (int)$this->post('is_open_rand',0);

        if (!empty($isOpenRand) && !tt_is_int($isOpenRand)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->randSwitch($isOpenRand);
        $this->response($result);
    }

}