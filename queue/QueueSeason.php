<?php
/**
 * Created by PhpStorm.
 * User: weilai
 * Date: 2016/8/8
 * Time: 14:47
 */
Yaf_Loader::import(QUEUE_PATH.'QueueBase.php');
class QueueSeason extends QueueBase {
    /** @var string $queueName */
    private $queueName = 'queue_season_list';

    public function run($mod){
        self::$mod = $mod;
        self::$type = Model_Redis_Queue::TYPE_SEASON;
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

    private function seasonJoin($data) {
        M('User_Season')->setPlayerId($data['player_id'])->queueSeasonJoin($data['level'], $data['type'],
            $data['period'], $data['week'], $data['time'], $data['current_period']);
    }

    private function seasonFightTask($data) {
        M('User_Season')->queueSeasonFightTask($data['period'], $data['end_time']);
    }

    private function seasonRank($data) {
        M('User_Season')->queueSeasonRank($data['season_id']);
    }

    private function seasonReward($data) {
        M('User_Season')->queueSeasonReward($data['season_id'], $data['stage'], $data['round'], $data['season_team_ids'], $data['win_info'] ?? []);
    }

    private function seasonData($data) {
        M('User_Season')->queueSeasonData($data['season_id']);
    }

    private function seasonFinish($data) {
        M('User_Season')->queueSeasonFinish($data['period'], $data['stage'], $data['season_id']);
    }

    private function seasonInOffSchedule($data) {
        M('User_Season')->queueCreateInOffSchedule($data['period'], $data['season_id']);
    }

    /**
     * 更新季中赛小组排名
     * @param $data
     */
    private function midSeasonRank($data) {
        M('User_Season')->queueMidSeasonRank($data['season_id']);
    }

    /**
     * 季中赛淘汰发奖
     * @param $data
     */
    private function midSeasonReward($data) {
        M('User_Season')->queueMidSeasonReward($data['season_id'], $data['stage'], $data['out_round'], $data['season_team_ids']);
    }

    /**
     * 季中赛结算
     * @param $data
     */
    private function midSeasonFinish($data) {
        M('User_Season')->queueMidSeasonFinish($data['period'], $data['stage'], $data['season_id']);
    }

    /**
     * 创建季中赛季后赛赛程
     * @param $data
     */
    private function midSeasonOffSchedule($data) {
        M('User_Season')->queueCreateMidSeasonOffSchedule($data['period'], $data['season_id']);
    }
}
