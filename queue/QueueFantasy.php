<?php
/**
 * 范特西玩法队列(此队列有多个客户端执行，)
 * Created by PhpStorm.
 * User: weilai
 * Date: 2023/11/8
 * Time: 11:07
 */
Yaf_Loader::import(QUEUE_PATH.'QueueBase.php');
class QueueFantasy extends QueueBase {
    /** @var string $queueName */
    private $queueName = 'queue_fantasy_list';

    public function run($mod){
        self::$mod = $mod;
        self::$type = Model_Redis_Queue::TYPE_FANTASY;
        //修改成跨服配置
        $this->redisConfig = C('REDIS.CROSS');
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
     * @desc 自动创建房间
     * @param $data
     */
    private function autoCreateRoom($data) {
        M('User_FantasyRoom')->queueAutoCreateRoom($data['room_id']);
    }

    /**
     * @desc 房间下注
     * @param $data
     */
    private function createRoomMatch($data) {
        M('User_FantasyPlayerMatch')->queueCreateRoomMatch($data);
    }

    /**
     * 更新快速下注房间id
     */
    private function updateQuickRoom() {
        M('User_FantasyRoom')->queueUpdateQuickRoom();
    }

    private function quitRoomMatch($data){
        M('User_FantasyPlayerMatch')->queueQuitRoomMatch($data);
    }

    /**
     * 更新房间比分排名
     * @param $data
     */
    private function updateRoomScore($data) {
        M('User_FantasyRoom')->queueUpdateRoomScore($data['room_id']);
    }
}
