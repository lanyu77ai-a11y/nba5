<?php
/**
 * Copyright (c) 2024,大事科技
 * 文件名称:QueueMatchScore.php
 * 摘    要: 赛季比赛统计
 * 作    者:weilai@somethingbigtech.com
 * 修改日期: 2024/03/11
 */
Yaf_Loader::import(QUEUE_PATH.'QueueBase.php');
class QueueSeasonStatistic extends QueueBase {
    /** @var string $queueName */
    private $queueName = 'queue_season_statistic_list';

    public function run($mod){
        self::$mod = $mod;
        self::$type = Model_Redis_Queue::TYPE_SEASON_STATISTIC;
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

    private function seasonData($data) {
        M('User_SeasonStatistic')->queueSeasonData($data['season_id']);
    }

    private function seasonRank($data) {
        M('User_SeasonStatistic')->queueSeasonRank($data['season_id']);
    }

    /**
     * 赛季比赛荣誉发放
     * @param $data
     */
    private function seasonHonor($data) {
        M('User_SeasonStatistic')->queueHonor($data['season_id'], $data['season_info'], $data['stage'], $data['round'], $data['win_info'] ?? []);
    }

    /**
     * 赛季常规赛统计
     * @param $data
     */
    private function matchStatistics1($data) {
        M('User_SeasonStatistic')->queueMatchStatistics1($data['period'], $data['season_id'], $data['match_info'], $data['expire_time_list'], $data['fight_info'], $data['allstar_squad_list']);
    }

    /**
     * 赛季附加赛统计
     * @param $data
     */
    private function matchStatistics2($data) {
        M('User_SeasonStatistic')->queueMatchStatistics2($data['period'], $data['season_id'], $data['match_info'], $data['fight_info']);
    }

    /**
     * 赛季季后赛统计
     * @param $data
     */
    private function matchStatistics3($data) {
        M('User_SeasonStatistic')->queueMatchStatistics3($data['period'], $data['season_id'], $data['big_match_info'], $data['match_info'], $data['fight_info']);
    }

    /**
     * 赛季全明星统计
     * @param $data
     */
    private function matchStatistics4($data)
    {
        M('User_SeasonStatistic')->queueMatchStatistics4($data['period'], $data['season_id'], $data['season_level'], $data['match_info'], $data['fight_info']);
    }

    /**
     * 赛季季中赛统计数据
     * @param $data
     */
    private function matchStatistics100($data) {
        M('User_SeasonStatistic')->queueMatchStatistics100($data['period'], $data['season_id'], $data['match_info'], $data['season_info'], $data['time'], $data['fight_info']);
    }

    /**
     * 赛季季中赛小组赛比赛统计(比赛结束后才能调用)
     * @param $data
     */
    private function matchStatistics101($data) {
        M('User_SeasonStatistic')->queueMatchStatistics101($data['period'], $data['season_id'], $data['match_info'], $data['expire_time_list']);
    }

    /**
     * 赛季季中赛淘汰赛比赛统计(比赛结束后才能调用)
     * @param $data
     */
    private function matchStatistics102($data) {
        M('User_SeasonStatistic')->queueMatchStatistics102($data['period'], $data['season_id'], $data['match_info'], $data['expire_time_list']);
    }

    /**
     * 赛季联赛数据统计(不包含季中赛)
     * @param $data
     */
    private function matchStatisticsNoMid($data) {
        M('User_SeasonStatistic')->queueMatchStatisticsNoMid($data['period'], $data['season_id'], $data['match_info'], $data['time'], $data['fight_info']);
    }

    /**
     * 赛季球队球员数据统计
     * @param $data
     */
    private function matchStatisticsTeamCards($data) {
        M('User_SeasonStatistic')->queueMatchStatisticsTeamCards($data['period'], $data['stage'], $data['match_info'], $data['time'], $data['expire_time_list'], $data['fight_info']);
    }

    /**
     * 赛季季中赛比赛统计(所有比赛都会调用)
     * @param $data
     */
    private function matchMidSeasonStatistics($data) {
        M('User_SeasonStatistic')->queueMatchMidSeasonStatistics($data['period'], $data['season_id'], $data['match_info'], $data['time'], $data['fight_info']);
    }

    /**
     * 教练数据统计
     * @param $data
     */
    private function matchStatisticsCoach($data) {
        M('User_SeasonStatistic')->queueMatchStatisticsCoach($data['period'], $data['stage'], $data['match_info'], $data['big_match_info'], $data['expire_time_list'], $data['fight_info']);
    }
}
