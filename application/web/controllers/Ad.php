<?php
class AdController extends Parent_Controller_UserCommon {

    /**
     * 开始观影
     */
    public function watchStartAction(){
        $adId =  (int)$this->post('ad_id', 0);
        $type =  (int)$this->post('type', 0);
        $other = $this->post('other', []);
        if(empty($adId) || empty($type)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Ad')->watchStart($type, $adId, $other);
        $this->response($result);
    }

    /**
     * 结束观影
     */
    public function watchFinishAction(){
        $adId =  (int)$this->post('ad_id', 0);
        $type =  (int)$this->post('type', 0);
        $other = $this->post('other', []);
        if(empty($adId) || empty($type)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Ad')->watchFinish($type, $adId, $other);
        $this->response($result);
    }


    /**
     * 获取广告信息
     * @return void
     * @throws Exception
     */
    public function getAdRowAction() {
        $adId =  (int)$this->post('id', 0);
        $other = $this->post('other', []);
        if(empty($adId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Ad')->getAdRow($adId, $other);
        $this->response($result);
    }

}
