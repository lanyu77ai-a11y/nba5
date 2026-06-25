<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Report.php
 * 修改日期: 2023/06/30
 */

class Model_User_Report extends Model_User_Base {
    /**
     * 是否查看过战报
     * @param $reportId
     * @return array
     */
    public function isLooked($reportId) {
        $lookTime = Redis('Match')->getReport($this->uid, $reportId);
        return [
            'is_looked' => $lookTime ? 1 : 0,
        ];
    }

    /**
     * 查看战报
     * @param $reportId
     * @return bool
     */
    public function look($reportId) {
        $this->addLock();
        Redis('Match')->setReport($this->uid, $reportId, tt_time(), Constant_Param::FIGHT_REPORT_EXPIRE_SECONDS);
        return true;
    }

    /**
     * @desc 获取对阵比赛双方信息
     * @param $reportId
     * @return array
     */
    public function getReportOpposingTeam($reportId){

        $fightReport = Redis('FightReport')->getFightReport($reportId, ['end_time', 'period', 'scores', 'host', 'guest', 'match_live']);
        $host = $guest = [];
        if (!empty($fightReport['host'])){
            $host = json_decode($fightReport['host'], true);
        }
        if (!empty($fightReport['host'])){
            $guest = json_decode($fightReport['guest'], true);
        }

        $res = [
            'host_player_id'  => !empty($host['player_id']) ? $host['player_id'] : 0,
            'guest_player_id' => !empty($guest['player_id']) ? $guest['player_id'] : 0,
            'host_score'      => !empty($host['p']) ? $host['p'] : 0,
            'guest_score'     => !empty($guest['p']) ? $guest['p'] : 0,
            'host_name'       => !empty($host['show_team']['name']) ? $host['show_team']['name'] : '',
            'guest_name'      => !empty($guest['show_team']['name']) ? $guest['show_team']['name'] : '',
            'host_team_id'    => !empty($host['show_team']['team_id']) ? $host['show_team']['team_id'] : '',
            'guest_team_id'   => !empty($guest['show_team']['team_id']) ? $host['show_team']['team_id'] : '',
            'is_host_robot'   => !empty($host['show_team']['is_robot']) ? 1 : 0,
            'is_guest_robot'  => !empty($guest['show_team']['is_robot']) ? 1 : 0,
            'report_id'       => $reportId,
        ];

        unset($fightReport, $host, $guest);
        return $res;
    }

    /**
     * @desc 执行足迹达成通知
     * @param $playerId
     * @param $reportId
     * @return bool
     */
    public function queueFightReportVip($playerId, $reportId) {
        //获取战报
        $fields = ['fight_type','fight_stage','match_id','fight_time','end_time','event_list','match_live','host','guest','scores','event_len','period'];
        $fightReport = Dao('Log_FightReport')->findById($reportId, $fields);

        if (!empty($fightReport['period'])){
            // 保存玩家抽卡信息
            $saveData = array(
                "id"          => $reportId,
                "fight_type"  => $fightReport["fight_type"],
                "fight_stage" => $fightReport["fight_stage"],
                "match_id"    => $fightReport["match_id"],
                "fight_time"  => $fightReport["fight_time"],
                "end_time"    => $fightReport["end_time"],
                "event_list"  => $fightReport["event_list"],
                "match_live"  => $fightReport["match_live"],
                "host"        => $fightReport["host"],
                "guest"       => $fightReport["guest"],
                "scores"      => $fightReport["scores"],
                "event_len"   => $fightReport["event_len"],
                "period"      => $fightReport["period"],
                "table"       => "fight_report_vip",
            );

            Redis('Tracer')->addLog($saveData);
            unset($saveData);
            Redis()->commitMulti();
        }
        unset($fightReport);

        //获取战报各个节点球员比赛数据快照
        $fields = ['id','snapshot','team'];
        $fightSnapshot = Dao('Log_FightSnapshot')->findById($reportId, $fields);
        if (!empty($fightSnapshot['id'])){
            // 保存玩家抽卡信息
            $saveData = array(
                "id"       => $reportId,
                "snapshot" => $fightSnapshot["snapshot"],
                "team"     => $fightSnapshot["team"],
                "table"    => "fight_snapshot_vip",
            );

            Redis('Tracer')->addLog($saveData);
            unset($saveData);
            Redis()->commitMulti();
        }
        unset($fightSnapshot);

        return true;
    }
}

