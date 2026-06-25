<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Teamicon.php
 * 摘    要: 球队图标控制器
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/7/7
 */


class TeamiconController extends Parent_Controller_UserCommon {
    /** @var Model_User_TeamIcon $model */
    private $_model;
    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_TeamIcon");
    }

    /**
     * @desc 更换球队图标
     * @throws Exception
     */
    public function changeTeamIconAction(){
        $teamIconId = (int)$this->post('team_icon_id',0);

        if (empty($teamIconId) || !tt_is_int($teamIconId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->changeTeamIcon($teamIconId);
        $this->response($result);
    }

}