<?php

/**
 *  基本Controller实现
 */
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Credentials: true");
header('Content-Type:application/json; charset=utf-8');
class Parent_Controller_Web_Base extends Parent_Controller_Base {
    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        Yaf_Dispatcher::getInstance()->autoRender(false);

        // 获取当前已登录用户
        $os = $this->get('os', '');
        if(empty($os)){
            $os = $this->post('os', '');
        }

        Yaf_Dispatcher::getInstance()->getRequest()->setParam('os', $os);
    }

    /**
     * 检查区服维护状态
     * @param $staticServerInfo
     * @return void
     * @throws Exception
     */
    protected function checkServerMaintain($staticServerInfo) {
        if (!empty($staticServerInfo['is_maintain'])) {
            $nowTime = tt_time();
            if ($nowTime >= $staticServerInfo['maintain_start_time'] && $nowTime < $staticServerInfo['maintain_end_time']) {
                if (!$this->checkWhiteList()) {
                    $noticeStop = [
                        'show_start_time' => $staticServerInfo['maintain_start_time'],
                        'show_end_time' => $staticServerInfo['maintain_end_time'],
                        'state' => 1,
                        'is_abnormal' => 0,
                    ];
                    $this->maintain($noticeStop);
                }
            }
        }

        //判断是否被合服(已经到达合服计划时间,但未执行合服,则不能进入游戏)
        if ($staticServerInfo['toid']) {
            $staticMergeServerInfo = Static_Data::getServerInfo($staticServerInfo['toid']);
            if (!$staticMergeServerInfo['state']) {
                //未完成合服,直接踢掉玩家
                if (date('Ymd') >= date('Ymd', $staticMergeServerInfo['plan_merge_time'])) {
                    //提示维护中,用不一样的错误码
                    E(Constant_Status::SERVER_MERGING);
                }
            }
        }

        // 停服检测
        $this->checkNoticeStop();
    }
}
