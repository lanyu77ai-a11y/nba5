<?php
/**
 * 定时器
 */
Yaf_Loader::import(QUEUE_PATH.'QueueBase.php');
class QueueTimer extends QueueBase {
    /** @var string $queueName */
    private $queueName = 'queue_timer_list';

    public function run($mod) {
        self::$mod = $mod;
        self::$type = Model_Redis_Queue::TYPE_TIMER;
        parent::exec(tt_create_rkey(array($this->queueName, $mod)));
    }

    /**
     * [stadiumBuilding 球馆建设升级中]
     * @param $data
     * @return bool
     * @Author: Lvzhaoxing
     * @Time: 2023/5/10   20:09
     */
    private function stadiumBuilding($data) {
        M('User_Stadium')->setPlayerId($data['player_id'])->queueBuilding($data['stadium_area_id']);
        return true;
    }

    /**
     * 回调函数
     * @param $funcName
     * @param $data
     */
    public function callback($funcName, $data) {
        call_user_func(array($this, $funcName), $data);
    }
}