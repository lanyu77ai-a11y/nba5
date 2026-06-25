<?php
/**
 * Created by PhpStorm.
 * User: weilai
 * Date: 2016/8/8
 * Time: 14:47
 */
Yaf_Loader::import(QUEUE_PATH.'QueueBase.php');
class QueueFlag extends QueueBase {
    /** @var string $queueName */
    private $queueName = 'queue_flag_list';

    public function run($mod){
        self::$mod = $mod;
        self::$type = Model_Redis_Queue::TYPE_FLAG;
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
     * 重新计算红点数据
     * @param $data
     * @return void
     */
    private function updateFlag($data) {
        M('User_Flag')->queueUpdateFlag($data);
    }

    /**
     * 直接设置红点数据
     * @param $data
     * @return void
     */
    private function setFlag($data) {
        M('User_Flag')->setPlayerId($data['player_id'])->queueSetFlag($data['data'], $data['params'] ?? null);
    }

    /**
     * 新课程红点更新
     * @param $data
     */
    private function updateFlagTask($data) {
        M('User_ActiveSystem')->setPlayerId($data['player_id'])->queueUpdateFlagTask();
    }

    private function resetActivityFlag($data) {
        M('User_Activity')->setPlayerId($data['player_id'])->queueResetActivityFlag($data['activity_id'], $data['activity_type'], $data['activity_pid'], $data['activity_group'], $data['params'] ?? null);
    }
}
