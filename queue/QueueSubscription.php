<?php

Yaf_Loader::import(QUEUE_PATH.'QueueBase.php');
class QueueSubscription extends QueueBase {
    /** @var string $queueName */
    private $queueName = 'queue_subscription_list';

    public function run($mod){
        self::$mod = $mod;
        self::$type = Model_Redis_Queue::TYPE_SUBSCRIPTION;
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
     * 订阅
     * @param array $data
     */
    private function sendSubscription($data){
        M('User_Player')->setPlayerId($data['player_id'])->queueSendSubscription($data['player_id'],$data['identify']);
    }


}
