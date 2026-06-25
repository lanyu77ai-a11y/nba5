<?php

Yaf_Loader::import(QUEUE_PATH.'QueueBase.php');
class QueueSimulate extends QueueBase {
    /** @var string $queueName */
    private $queueName = 'queue_simulate_list';

    public function run($mod){
        self::$mod = $mod;
        self::$type = Model_Redis_Queue::TYPE_SIMULATE;
        parent::exec(tt_create_rkey(array($this->queueName, $mod)));
    }

    /**
     * 回调函数
     * @param $funcName
     * @param $data
     */
    public function callback($funcName, $data) {
        call_user_func(array($this, $funcName), $data);
    }

    /**
     * [playerToRoom 分发玩家]
     * @Time: 2026/1/24   15:19
     */
    private function playerToRoom($data){
        M('User_Simulate')->setPlayerId($data['player_id'])->queuePlayerToRoom($data['type']);
    }

    /**
     * 房间推送
     * @param array $data
     */
    private function sendSimulateRoomNotice($data){
        M('User_Simulate')->setPlayerId($data['player_id'])->queueSendSimulateRoomNotice($data['room_id']);
    }

    /**
     * [sendSimulateRoomConfirm 房间已准备就绪，通知对方已准备(或进入战斗)]
     * @param $data
     * @Time: 2026/1/21   18:02
     */
    private function sendSimulateRoomConfirm($data){
        M('User_Simulate')->setPlayerId($data['player_id'])->queueSendSimulateRoomConfirm($data['room_id']);
    }

    /*
     * 上阵保存阵容到跨服redis
     */
    private function saveSimulatePlayerLineup($data){
        M('User_Simulate')->setPlayerId($data['player_id'])->queueSaveSimulatePlayerLineup($data['lineup_id']);
    }
}
