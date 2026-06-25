<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Socket.php
 * 修改日期: 2023/08/25
 */

class Model_User_Socket extends Model_User_Base {
    private static $ch;

    /**
     * 添加通知
     * @param int $type 1=全员广播 2=指定玩家通知
     * @param int $msgType
     * @param array $data $data的key参考login的player_data的key
     * @param array $pids
     */
    public function addNotify(int $type, int $msgType, array $data, array $pids = []) {
        $data = array('type' => $type, 'msg_type' => $msgType, 'content' => json_encode($data, JSON_UNESCAPED_UNICODE));
        if ($type == 2 && $pids) {
            $data['pids'] = implode(',', $pids);
        }
        $data['server_id'] = (int)(C('APP_INFO.server_id'));
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SOCKET, $type, 'notify', $data);
    }

    /**
     * socket通知玩家
     * @param $data
     * @return void
     */
    public function queueNotify($data) {
        try {
            M('Common_Curl')->keepSendPost(C('API_URL').'/notify', $data);
        } catch (Exception $e) {
            echo 'date:', date('Y-m-d H:i:s'), ', code:', $e->getCode(), ', data:', json_encode($data), PHP_EOL;
        }
    }
}

