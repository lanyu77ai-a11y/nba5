<?php
/**
 * Created by PhpStorm.
 * User: weilai
 * Date: 2016/8/8
 * Time: 14:47
 */
Yaf_Loader::import(QUEUE_PATH.'QueueBase.php');
class QueueFight extends QueueBase {
    /** @var string $queueName */
    private $queueName = 'queue_fight_list';

    public function run($mod){
        self::$mod = $mod;
        self::$type = Model_Redis_Queue::TYPE_FIGHT;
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
     * 赛程战斗结果
     * @param $data
     * @return void
     */
    private function seasonFightResult($data) {
        M('User_Season')->queueFightResult($data['period'], $data['group']);
    }

    private function seasonFight($data) {
        M('User_Season')->queueSeasonFight($data['season_id'], $data['match_ids'], $data['level'] ?? 0);
    }

}
