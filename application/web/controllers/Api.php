<?php

/**
 * 同步接口
 * Class MaintainController
 */
class ApiController extends Parent_Controller_Web_Api
{

    public function init()
    {
        $action = $this->getRequest()->getActionName();
        if ($action == 'getdaystat') {
            //日统计接口数据验证
            $sign = tt_get_api_sign($this->get('app_id'), C('APP_INFO.day_stat_key'), $this->get('time'));
            if ($sign != $this->get('sign')) {
                E(Constant_Status::ILLEGAL_REQUEST);
            }
        } else if ($action == 'sharenotice') {//被邀请人服通知邀请人服 触发
            $this->privateKey = C('APP_INFO.game_to_game_private_key');
            parent::init();
        } else if($action == 'getscenelist'){//零境抖音获取用户场景
            $this->linkingDyGetSceneList();
        } else if($action == 'simulatenoticeplayer'){//通知玩家
            $this->simulateNoticePlayer();
        } else {
            $this->privateKey = C('APP_INFO.gm.private_key');
            parent::init();
        }
    }

    /**
     * [pushDataAction 同步]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @return   [type]       [description]
     */
    public function pushDataAction()
    {
        $data = $this->post(null, null, []);//不过滤html标签,但签名过滤
        if (!isset($data['_model']) || empty($data['_model'])) {
            E(-500, '未定义的模型');
        }
        if (!in_array($data['_action'], ['add', 'edit', 'copy', 'sync', 'copybatch'])) {
            E(-500, '标识位参数错误');
        }
        if(empty($data['master_server_id'])){
            E(-500,'未发现主区服ID');
        }
        $modelName = 'Admin_' . $data['_model'];
        if (!$this->_isClassExit($modelName)) {
            E(-500, '模型不存在:' . $data['_model']);
        }
        $data['id'] = $data['id'] ?? 0;
        $result = $this->synData($data, $modelName);
        $this->response($result);
    }

    /**
     * [synData 同步数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @return   [type]             [description]
     */
    private function synData($data, $modelName)
    {
        $model = M($modelName);
        unset($data['_model']);
        $row = [];
        if(empty($data['RESERT_TABLE_IDS'])){
            if($data['_action'] == 'copybatch'){
                $result = $model->saveDataBatch($data, $row);
            }else{
                $model->validData($data, $row);
                $result = $model->saveData($data, $row);
            }
        }else{
            $result['id'] = json_decode($data['RESERT_TABLE_IDS'], true);
        }
        if(!is_array($result['id'])){
            $result['id'] = [$result['id']];
        }
        foreach ($result['id'] as $key=>$id){
            //模块缓存
            $model->clearCache($id);
        }
        //守护进程缓存更新触发
        Static_ResetData::resetCache();
        return $result;
    }


    /**
     * 日统计
     */
    public function getDayStatAction()
    {
        $result = M('User_Payment')->dayStat($this->get());
        $this->returnJson($result);
    }

    /**
     * cache
     */
    public function cacheAction()
    {
        $type = $this->post('type', 0);
        $key = $this->post('key', '');
        if (empty($type) || empty($key)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('Admin_PlayerExtra')->cache($type, $key);
        $this->response($result);
    }

    /**
     * 卡包统计
     */
    public function cardShopStatAction()
    {
        $data = [
            'id' => (int)$this->post('id', 0),
        ];
        if (empty($data['id'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('Admin_Player')->cardShopStat($data['id']);
        $this->response($result);
    }

    /**
     * 卡教练包统计
     */
    public function coachCardShopStatAction()
    {
        $data = [
            'id' => (int)$this->post('id', 0),
        ];
        if (empty($data['id'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('Admin_Player')->coachCardShopStat($data['id']);
        $this->response($result);
    }

    /**
     * 徽章包统计
     */
    public function coachBadgeShopStatAction()
    {
        $data = [
            'id' => (int)$this->post('id', 0),
        ];
        if (empty($data['id'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('Admin_Player')->coachBadgeShopStat($data['id']);
        $this->response($result);
    }

    /**
     * [shareNoticeAction 被邀请人回调]
     * @Author: Lvzhaoxing
     * @Time: 2023/8/17   14:35
     */
    public function shareNoticeAction()
    {
        $data = [
            'type' => $this->request('type', 0),
            'game_id' => $this->request('game_id', 0),
            'server_id' => $this->request('server_id', 0),
            'channel' => $this->request('channel', ''),
            'user_code' => $this->request('user_code', ''),
            'time' => $this->request('time', 0),
            'bind_time' => $this->request('bind_time', 0),
            'third_uid' => $this->request('third_uid', ''),
            'bind_type' => $this->request('bind_type', 0),
        ];
        if (empty($data['user_code'])
                || empty($data['type'])
                || empty($data['game_id'])
                || empty($data['server_id'])
                || empty($data['channel'])
                || empty($data['time']
                || empty($data['third_uid'])
                ||empty($data['bind_type'])
            )
        ) {
            E(Constant_Status::PARAM_ERROR);
        }
        $bindType = $data['bind_type'];
        $result = false;
        switch ($data['type']) {
            case Constant_Param::ACTIVITY_WX_SHARE_INVITE_NUM://注册人数
                $result = M('User_Share')->sourceRegTrigger($data['user_code'], $data['third_uid'], $bindType, $data['bind_time']);
                break;
            case Constant_Param::ACTIVITY_WX_SHARE_LEVEL://玩家等级
                $level = $this->request('level', 0);
                if (!empty($level)) {
                    $result = M('User_Share')->sourceLevelTrigger($data['user_code'], $data['third_uid'], $level, $bindType, $data['bind_time'], $data['type']);
                }
                break;
            case Constant_Param::ACTIVITY_SHARE_PAY://充值
                $amount = $this->request('amount', 0);
                if (!empty($amount)) {
                    $result = M('User_Share')->sourcePayTrigger($data['user_code'], $data['third_uid'], $amount, $bindType, $data['bind_time']);
                }
                break;
        }
        if (!$result) {
            E(Constant_Status::PARAM_ERROR);
        }
        $this->response($result);
    }

    /**
     * [getRankListAction 获取排行榜列表]
     * @Author: Lvzhaoxing
     * @Time: 2024/7/16   13:10
     */
    public function getRankListAction(){
        $data = $this->post(null, null, []);
        if (!isset($data['_model']) || empty($data['_model'])) {
            E(-500, '未定义的模型');
        }

        $activityId = (int)$data['activity_id'];
        $serverId = (int)$data['server_id'];
        $modelName = 'User_' . $data['_model'];
        if (!$this->_isClassExit($modelName)) {
            E(-500, '模型不存在:' . $data['_model']);
        }
        $model = M($modelName);
        if(!method_exists($model, 'getRankListGM')){
            E(-500, '方法不存在:getRankListGM');//需要加个gm标识，父类中可能已存在getranklist方法
        }
        unset($data['_model']);
        $activityInfo = Dao('Static_Activity')->findById($activityId);
        $result = $model->getRankListGM($activityInfo, $serverId);
        $this->response($result);
    }

    /**
     * 类文件是否存在
     * @param $model
     * @return bool
     */
    private function _isClassExit($model)
    {
        $path = MODEL_PATH . "/" . str_replace("_", "/", $model) . ".php";
        return is_file($path);
    }

    /*
     * 零境抖音获取场景列表
     */
    private function linkingDyGetSceneList(){
        $result = [
            'err_no'=>500,
            'err_msg'=>'参数错误',
            'data'=>[]
        ];
        $params = $this->get();
        $sign = $this->header('X_SIGNATURE');

        if(empty($sign)){
            $this->returnJson($result);
        }
        list($newSign, $result) = M('User_Home')->getSceneList($params, $sign);
        Redis()->commitMulti();
        header('x-signature:'.$newSign);
        header('Content-Type:application/json;');
        exit(json_encode($result, JSON_UNESCAPED_UNICODE));
    }

    /*
     * 模拟战通知玩家
     */
    private function simulateNoticePlayer(){
        $type = $this->request('type', '');
        $playerStr = $this->request('player_str', []);
        $roomId = (int)$this->request('room_id', 0);
        $matchId = (int)$this->request('match_id', 0);
        if(empty($playerStr) || empty($roomId)){
            exit(json_encode(['err_no'=>500,
                'data'=>[]], JSON_UNESCAPED_UNICODE));
        }

        $bol = M('User_Simulate')->noticePlayer($playerStr, $type, $roomId, $matchId);
        if(!$bol){
            //TODO::没有收到推送
            exit(json_encode(['err_no'=>500,
                'result'=>[['mate_room' => $roomId, 'player_str'=>$playerStr]]], JSON_UNESCAPED_UNICODE));
        }
        //TODO::没有收到推送
        exit(json_encode(['err_no'=>0,
            'result'=>[['mate_room' => $roomId, 'player_str'=>$playerStr]]], JSON_UNESCAPED_UNICODE));
    }

 
}
