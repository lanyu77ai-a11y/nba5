<?php
/**
 * Created by PhpStorm.
 * User: weilai
 * Date: 2016/8/8
 * Time: 14:47
 */
Yaf_Loader::import(QUEUE_PATH.'QueueBase.php');
class QueueReload extends QueueBase {
    /** @var string $queueName */
    private $queueName = 'queue_reload_list';

    public function run($mod){
        self::$mod = $mod;
        self::$type = Model_Redis_Queue::TYPE_RELOAD;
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
     * 重载玩家数据(1=REDIS读取，统一设置过期时间 2=MYSQL读取，设置过期时间)
     * @param array $data
     */
    private function reloadPlayer(array $data) {
        M('User_Player')->setPlayerId($data['player_id'])->queueReloadPlayer();
    }

}
