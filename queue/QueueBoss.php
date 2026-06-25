<?php
/**
 * Created by PhpStorm.
 * User: weilai
 * Date: 2016/8/8
 * Time: 14:47
 */
Yaf_Loader::import(QUEUE_PATH.'QueueBase.php');
class QueueBoss extends QueueBase {
    /** @var string $queueName */
    private $queueName = 'queue_boss_list';

    public function run($mod){
        self::$mod = $mod;
        self::$type = Model_Redis_Queue::TYPE_BOSS;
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
     * 击杀BOSS
     * @param array $data
     */
    private function killBoss($data){
        M('User_Boss')->setPlayerId($data['player_id'])->queueKillBoss($data['boss_id'], $data['player_id'], $data['fight_player_id'], $data['params']);
    }

    /**
     * 生成赛季全明星球员池大名单
     * @param $data
     */
    private function seasonAllStarMemberPool($data)
    {
        M('User_SeasonAllStar')->queueCreateMemberPool($data['season_id']);
    }

}
