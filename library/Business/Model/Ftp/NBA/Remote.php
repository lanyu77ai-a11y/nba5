<?php

/**
 * Created by liyang
 * Date: 2018/4/16
 * Time: 14:20
 */
class Model_Ftp_NBA_Remote extends Model_Base
{
    const MATCH_TYPE_NAME = "NBA";
    /**
     * 获得赛程
     * @param $startTime
     * @return mixed
     */
    public function getMatchSchedule($startTime = 0) {
        $json = tt_send_get(C("DATA_SOURCE.SCHEDULE"), array(
            "match" => self::MATCH_TYPE_NAME,
            "start_time" => empty($startTime) ? tt_time() : $startTime));
        return json_decode($json, true);
    }

    /**
     * 获得球员
     * @param $startTime
     * @return mixed
     */
    public function getMember($startTime = 0) {
        $json = tt_send_get(C("DATA_SOURCE.MEMBER"), array(
            "match" => self::MATCH_TYPE_NAME,
            "start_time" => empty($startTime) ? tt_time() : $startTime));
        return json_decode($json, true);
    }

    /**
     * 取得实况信息
     * @param string $gid 官方比赛id
     * @param int $startTime 开始时间
     * @param int $debug 0否1是
     * @param string $project 官方比赛id
     * @return mixed
     */
    public function getLive($gid, $startTime, $debug = 0, $project = "") {
        $result = array();
        $param = array(
            "match" => self::MATCH_TYPE_NAME,
            "gid" => $gid,
            "start_time" => $startTime,
            "debug" => (int)$debug,
            "project" => $project);
        $json = tt_send_get(C("DATA_SOURCE.LIVE"), $param);
        if (!empty($json)) {
            $result = json_decode($json, true);
        }
        return $result;
    }

    /**
     * 取得roto信息
     * @param $season
     * @param $pid
     * @param $seasonType 01–Preseason  02–Regular Season 04–Playoffs
     * @return mixed
     */
    public function getMemberRank($season, $pid, $seasonType) {
        $json = tt_send_get(C("DATA_SOURCE.MEMBER_RANK"), array(
            "match" => self::MATCH_TYPE_NAME,
            "season" => $season,
            "pid" => $pid,
            "type" => $seasonType
        ));
        return json_decode($json, true);
    }

    /**
     * 取得伤病信息
     * @return mixed
     */
    public function getInjury() {
        $json = tt_send_get(C("DATA_SOURCE.INJURY"), array(
            "match" => self::MATCH_TYPE_NAME,
        ));
        return json_decode($json, true);
    }

    /**
     * 取得roto信息
     * @return mixed
     */
    public function getRoto($eShortName) {
        $json = tt_send_get(C("DATA_SOURCE.ROTO"), array(
            "match" => self::MATCH_TYPE_NAME,
            "eShortName" => $eShortName
        ));
        return json_decode($json, true);
    }
}