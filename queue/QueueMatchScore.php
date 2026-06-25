<?php
/**
 * Copyright (c) 2024,大事科技
 * 文件名称:QueueMatchScore.php
 * 摘    要: 更新比赛比分队列
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2024/01/08
 */
Yaf_Loader::import(QUEUE_PATH.'QueueBase.php');
class QueueMatchScore extends QueueBase {
    /** @var string $queueName */
    private $queueName = 'queue_match_score_list';

    public function run($mod){
        self::$mod = $mod;
        self::$type = Model_Redis_Queue::TYPE_MATCH_SCORE;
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
     * @desc 更新比赛比分
     * @param $data
     */
    private function seasonUpdateMatchScore($data) {
        M('User_Season')->queueSeasonUpdateMatchScore($data['period'], $data['match_id'], $data['allstar_squad_list']);
    }
}
