<?php
class ToolController extends Parent_Controller_Base {
    public function init()
    {
        if(C('PUBLISH_VERSION') > 10) {
            exit;
        }
    }

    /**
     * 打包静态数据
     * @return void
     */
    public function packStaticAction()
    {
        Yaf_Dispatcher::getInstance()->autoRender(false);
        header('Content-Type:application/json');
        header( "Content-Disposition:attachment;filename=static.json");
        $nowTime = tt_time();
        $result = M('Static_PackData')->create($nowTime);
        Dao('Static_Version')->update(array('uptime' => $nowTime), 'id > ?', array(0));
        Static_ResetData::version();
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
    }
}