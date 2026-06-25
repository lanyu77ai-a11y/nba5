<?php
/**
 * Created by PhpStorm.
 * User: weilai
 * Date: 2024/8/16
 * Time: 13:47
 */
Yaf_Loader::import(QUEUE_PATH.'QueueBase.php');
class QueueMerge extends QueueBase {
    /** @var string $queueName */
    private $queueName = 'queue_merge_list';

    public function run($mod){
        self::$mod = $mod;
        self::$type = Model_Redis_Queue::TYPE_MERGE;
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
     * 合服
     * @param array $data
     */
    private function merge($data){
        M('Merge_Player')->queueMergeExec($data['from'], $data['to']);
    }
}
