<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Buff.php
 * 摘    要: buff控制器
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/5/24
 */


class BuffController extends Parent_Controller_UserCommon {
    /** @var Model_User_Buff $model */
    private $_model;
    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_Buff");
    }


    /**
     * @desc 刷新玩家球员状态
     * @throws Exception
     */
    /*public function refreshMemberBuffAction(){
        $result = $this->_model->refreshMemberBuff();

        $this->response($result);
    }*/

    /**
     * @desc 获取阵容球员每日状态
     * @throws Exception
     */
    public function getLineupBuffInfoAction(){
        $lineupId = (int)$this->get('lineup_id',0);

        if(!tt_is_int($lineupId) || $lineupId <= 0){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getLineupBuffInfo($lineupId);

        $this->response($result);
    }

    /**
     * @desc 刷新阵容球员每日状态
     * @throws Exception
     */
    public function refreshLineupBuffAction(){
        $lineupId = (int)$this->post('lineup_id',0);

        if(!tt_is_int($lineupId) || $lineupId <= 0){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->refreshLineupBuff($lineupId);

        $this->response($result);
    }

    /**
     * @desc 操作阵容buff（保留、放弃)
     * @throws Exception
     */
    public function operateLineupBuffAction(){
        $lineupId = (int)$this->post('lineup_id',0);
        $isRetain = (int)$this->post('is_retain', 0);

        if(!tt_is_int($lineupId) || $lineupId <= 0){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->operateLineupBuff($lineupId, $isRetain);

        $this->response($result);
    }
}