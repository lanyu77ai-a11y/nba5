<?php
/**
 * Created by PhpStorm.
 * User: weilai
 * Date: 2016/8/8
 * Time: 14:47
 */
Yaf_Loader::import(QUEUE_PATH.'QueueBase.php');
class QueueSocket extends QueueBase {
    /** @var string $queueName */
    private $queueName = 'queue_socket_list';

    public function run($mod){
        self::$mod = $mod;
        self::$type = Model_Redis_Queue::TYPE_SOCKET;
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
     * socket通知
     * @param array $data
     */
    private function notify($data){
        M('User_Socket')->queueNotify($data);
    }


}
