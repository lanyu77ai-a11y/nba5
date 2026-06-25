<?php

/**
 * @Notes: 功能预览
 * @Interface PreviewController
 * @Time: 2025/3/25   17:46
 */
class PreviewController extends Parent_Controller_UserCommon {

    /**
     * 列表
     */
    public function getListAction(){
        $result = M("User_Preview")->getList();
        $this->response($result);
    }

    /**
     * [receiveAction 领奖]
     * @Time: 2025/3/25   20:56
     */
    public function receiveAction(){
        $id = (int)$this->post('id', 0);
        if(empty($id)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_Preview")->receive($id);
        $this->response($result);
    }

}
