<?php
/**
 * Created by PhpStorm.
 * User: weilai
 * Date: 2016/8/8
 * Time: 14:47
 */
Yaf_Loader::import(QUEUE_PATH.'QueueBase.php');
class QueuePlayer extends QueueBase {
    /** @var string $queueName */
    private $queueName = 'queue_player_list';

    public function run($mod){
        self::$mod = $mod;
        self::$type = Model_Redis_Queue::TYPE_PLAYER;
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
     * 玩家升级奖励发放
     * @param $data
     * @return void
     */
    private function levelUpReward($data) {
        M('User_Player')->setPlayerId($data['player_id'])->queueLevelUpReward($data['old_level'], $data['new_level']);
    }

    private function seasonJoin($data) {
        M('User_Season')->setPlayerId($data['player_id'])->queueSeasonJoin($data['level'], $data['type'],
            $data['period'], $data['week'], $data['time'], $data['current_period']);
    }

}
