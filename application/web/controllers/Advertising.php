<?php

class AdvertisingController extends Parent_Controller_UserCommon {
    /** @var Model_User_Advertising */
    private $_model;

    public function init() {
        parent::init();

        $this->_model = M("User_Advertising");
    }

    /**
     * @desc 获取广告列表页
     */
    public function getListAction(){
        $result = $this->_model->getList();
        $this->response($result);
    }

    /**
     * 观影开始
     */
    public function watchStartAction()
    {
        //广告ID
        $adId = $this->post('ad_id');
        if (empty($adId) || !tt_is_int($adId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->watchStart($adId);
        $this->response($result);
    }

    /**
     * @desc 看完广告(免费)
     */
    public function watchFinishAction(){
        //广告ID
        $adId = $this->post('ad_id');
        if (empty($adId) || !tt_is_int($adId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->watchFinish($adId);
        $this->response($result);
    }

    /**
     * @desc 领取累计观看次数奖励
     */
    public function receiveAchievementAction(){
        $achievementId = $this->post('id');
        if (!tt_is_int($achievementId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->receiveAchievement($achievementId);
        $this->response($result);
    }
}