<?php
class ServerapiController extends Parent_Controller_Web_Api
{
    public function init()
    {
        parent::init();
    }

    #[Override]
    protected function inWhiteList()
    {
        return true;
    }
    /**
     * 获取是否新服
     * @throws Exception
     */
    public function getNewServerAction()
    {
        $seasonLevel = $this->post('season_level', 0);
        if (empty($seasonLevel)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Server')->getNewServer($seasonLevel);
        $this->response($result);
    }
}
