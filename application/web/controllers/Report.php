<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Report.php
 * 修改日期: 2023/06/30
 */


class ReportController extends Parent_Controller_UserCommon {
    /** @var Model_User_Report $model */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_Report");
    }

    /**
     * 是否查看过战报
     */
    public function isLookedAction() {
        $reportId = $this->get('report_id', 0);
        if (!tt_is_int($reportId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->isLooked($reportId);
        $this->response($result);
    }

    /**
     * 比赛战报查看
     */
    public function lookAction(){
        $reportId = $this->post('report_id', 0);
        if (!tt_is_int($reportId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->look($reportId);
        $this->response($result);
    }

    /**
     * @desc 获取对阵比赛双方信息
     * @return void
     * @throws Exception
     */
    public function getReportOpposingTeamAction(){
        $reportId = $this->get('report_id', 0);
        if (!tt_is_int($reportId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getReportOpposingTeam($reportId);
        $this->response($result);
    }
}