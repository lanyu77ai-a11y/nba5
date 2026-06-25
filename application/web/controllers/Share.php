<?php

/**
 * @Notes:分享
 * A(1服)分享给B(2服)，B注册后保存关系并通知A，A得到通知后处理(根据type处理不同业务逻辑，type=activity_detail.cond_type)
 * @Interface ActivityController
 * @author: Lvzhaoxing
 * @Time: 2023/8/17   13:46
 */
class ShareController extends Parent_Controller_UserCommon {

    /**
     * [indexAction 生成分享地址]
     * @Author: Lvzhaoxing
     * @Time: 2023/8/17   11:57
     */
    public function indexAction(){
        $activityId = $this->request('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Share')->createShareUrl($activityId);
        $this->response($result);
    }

    /**
     * [shareNumAction 分享成功后调用：分享次数+1]
     * @Author: Lvzhaoxing
     * @Time: 2023/8/17   20:24
     */
    public function shareNumAction(){
        $activityId = (int)$this->post('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Share')->shareNumTrigger($activityId);
        $this->response($result);
    }

    /**
     * [bindShareCodeAction 绑定关系（被邀请人 输入邀请码）]
     * @Author: Lvzhaoxing
     * @Time: 2023/8/21   19:27
     */
    public function bindShareCodeAction(){
        $shareCode = $this->request('share_code', '');
        $activityId = $this->request('activity_id', 0);
        if(empty($shareCode)){
            E(Constant_Status::SHARE_UN_CODE);
        }
        if(empty($activityId)){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $result = M('User_Share')->saveShareCode($shareCode, $activityId);
        $this->response($result);
    }

    /**
     * 获取获取分享人信息
     * @throws Exception
     */
    public function getShareInfoAction(){
        $activityId = $this->request('activity_id', 0);
        if(empty($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Share')->getShareInfo($activityId);
        $this->response($result);
    }
}