<?php

/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Activitystage.php
 * 摘    要: 活动关卡控制器
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/12/7
 */
class ActivityfundunionController extends Parent_Controller_UserCommon {
    /** @var Model_User_ActivityFundUnion $model */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_ActivityFundUnion");
    }

    /**
     * @desc 获取基金合集类型列表
     * @throws Exception
     */
    public function getFundUnionTypeListAction(){
        $activityId = $this->get("activity_id");

        if (empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getFundUnionTypeList($activityId);

        $this->response($result);
    }

    /**
     * @desc 获取基金合集列表
     * @throws Exception
     */
    public function getFundUnionListAction(){
        $activityId = $this->get("activity_id");
        $type       = $this->get("type");

        if (empty($activityId) || !tt_is_int($activityId) || empty($type) || !tt_is_int($type)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getFundUnionList($activityId, $type);

        $this->response($result);
    }

    /**
     * @desc 领取基金合集奖励
     * @throws Exception
     */
    public function receiveFundUnionRewardAction(){
        $fundUnionId = $this->post('fund_union_id', 0);

        if (empty($fundUnionId) || !tt_is_int($fundUnionId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->receiveFundUnionReward($fundUnionId);

        $this->response($result);
    }

    /**
     * @desc 购买基金合集
     * @throws Exception
     */
    public function buyFundUnionAction(){
        $fundUnionId = $this->post('fund_union_id', 0);

        if (empty($fundUnionId) || !tt_is_int($fundUnionId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $extra = array(
            'channel' => $this->post("channel", ''),
            'mode' => $this->post("mode", ''),
            'uri' => $this->post("redirect_web_uri", ''),
            'platform' => $this->post('platform', ''),
            'tx_extra' => $this->post('extra', ''),
        );

        $result = $this->_model->buyFundUnion($fundUnionId, $extra);
        $this->response($result);
    }
}