<?php

/**
 * 范特西计时任务调用接口
 * Created by liyang
 * Date: 2023-11-14 11:33
 */
class FtpnbaController extends Parent_Controller_CliCommon {
    /**
     * @var Model_Ftp_NBA_Api
     */
    private $_nbaApiModel;

    private $_season;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_season = tt_season();
    }

    private function _initModel() {
        if (empty($this->_nbaApiModel)) {
            $this->_nbaApiModel = M("Ftp_NBA_Api");
        }
    }

    /**
     * 更新赛程
     * 每小时更新一次
     */
    public function scheduleAction() {
        if(empty(C('IS_CROSS_SERVER'))) {
            return false;
        }
        $this->_initModel();
        $this->_nbaApiModel->matchSchedule($this->_season);
    }

    /**
     * 比赛直播
     * 10s执行一次
     */
    public function matchLiveAction() {
        if(empty(C('IS_CROSS_SERVER'))) {
            return false;
        }
        $this->_initModel();
        $this->_nbaApiModel->matchLive($this->_season);
    }

    /**
     * 更新球员信息
     * 每小时更新一次
     */
    public function memberAction() {
        if(empty(C('IS_CROSS_SERVER'))) {
            return false;
        }
        $this->_initModel();

        $this->_nbaApiModel->member($this->_season);
    }
}