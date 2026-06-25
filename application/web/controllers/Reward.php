<?php
/**
 * 奖励控制器
 */
class RewardController extends Parent_Controller_UserCommon {

    /** @var Model_User_Reward $model */
    private $model;
    public function init() {
        parent::init();
        $this->model = M("User_Reward");
    }
    public function getRewardsInfoAction(){
        $rewardDetailIds = $this->get('reward_detail_ids', "");
        $isPreview = $this->get('is_preview', 1);
        if(empty($rewardDetailIds)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->model->getRewardsByRewardDetailId($rewardDetailIds,$isPreview);
        $this->response($result);
    }
}