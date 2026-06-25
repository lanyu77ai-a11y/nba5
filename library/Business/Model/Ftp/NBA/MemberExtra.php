<?php

/**
 * 自Ftp数据操作
 * Created by liyang
 * Date: 2016-07-22 12:49
 */
class Model_Ftp_NBA_MemberExtra extends Model_Base {
    private $dao;

    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_Cross_FantasyMemberExtra');
    }

    /**
     * @param $id
     * @param $fields
     * @return mixed
     */
    public function getMemberExtra($id, $fields) {
        return $this->dao->findById($id, $fields);
    }

    /**
     * 保存来自Ftp原始数据
     * player_info
     * @param int $id 球员id
     * @param $ftpData
     * @return int
     */
    public function saveFtpData($id, $ftpData) {
        // 球员扩展表用户数据
        $oldId = $this->dao->getById($id, "id");
        if (empty($oldId)) {
            $data = $this->formatData($ftpData); // 存储数据
            unset($data["team_id"]); // 不设置team_id
            if (strcasecmp("C", $ftpData["pos"]) === 0) {
                $data["position"] = 5; // 中锋
            }
            $data["is_show"] = 0;
            $data["id"] = $id;
            $data["salary"] = 10;
            $this->dao->insert($data);
        }
    }

    /**
     * 重置球员所属球队为0
     * @param array $memberTeamMap 更新球员的map数据。 memberId=>teamId
     * @param int $now
     */
    public function resetMemberTeam(array &$memberTeamMap, int $now) {
        $memberIds = array_keys($memberTeamMap); // 球队接口下属所有球员的id
        // 所有相关球员信息
        $memberIdStr = implode(",", $memberIds);
        $list = $this->dao->query("(id in ({$memberIdStr}) or team_id > ?)",
            array(0), "id, team_id");

        foreach ($list as $k => $v) {
            if (!isset($memberTeamMap[$v["id"]])) {
                $memberTeamMap[$v["id"]] = 0;
            }
            // 成为无球队，或者球队id不同
            if ($v["team_id"] != $memberTeamMap[$v["id"]]) {
                $data["team_id"] = !isset($memberTeamMap[$v["id"]]) ? 0 : $memberTeamMap[$v["id"]];
                $data["update_time"] = $now;
                $data["update_by"] = 0;
                $this->dao->updateById($v["id"], $data);
            }

            unset($list[$k]);
        }
    }

    /**
     * 更新当前赛季球员工资
     * @param $season
     */
    public function refreshSalary($season) {
        // 今天需要更新比赛的球员
        $today = tt_str_to_time(tt_build_date("Y-m-d"));
        $matchMember = $this->getTodayCourtMember($today);
        if (!empty($matchMember)) {
            $matchMember = array_flip($matchMember);
            $memberAry = $this->_buildMemberScoreAry();
            /** @var Model_Ftp_NBA_MemberSeason $memberSeasonModel */
            $memberSeasonModel = M('Ftp_NBA_MemberSeason');

            $fullCourtMember = $memberSeasonModel->getFullCourtCountMember($season, 20);
            foreach ($memberAry as $m) {
                // 工资为0或今天有比赛且没有计算过的球员更新工资
                if (isset($matchMember[$m["id"]])) {
                    $recentScore = 0;
                    //近5场比赛
                    $memberMatchScoreList = M('Ftp_NBA_MemberMatch')->getMemberRecentScoreV2($m["id"], $season, 5);
                    if (!empty($memberMatchScoreList)){
                        $totalScore = 0;
                        foreach ($memberMatchScoreList as $memberMatchScoreRow){
                            $totalScore= bcadd($totalScore, $memberMatchScoreRow['score'], 1);
                        }
                        $recentScore = bcdiv($totalScore, count($memberMatchScoreList), 1);
                    }

                    $temp["id"] = $m["id"];
                    $temp["salary_date"] = $today;
                    $temp["salary"] = tt_count_salary(
                        $m["last_match_score"],
                        $m["score"],
                        $recentScore,
                        $m["salary_offset"],
                        $m["salary"],
                        isset($fullCourtMember[$m["id"]])
                    );
                    $this->dao->updateById($temp["id"], $temp);
                }
            }
        }
    }

    /**
     * 更新数据
     * @param $memberId
     * @param $data
     * @return void
     */
    public function updateData($memberId, $data) {
        $this->dao->updateById($memberId, $data);
    }

    /**
     * 获得今天上场打比赛的球员及工资为0的球员
     * @param $today
     * @return array
     */
    private function getTodayCourtMember($today) {
        $list = $this->dao->querySql("
          select member_id
          from fantasy_member_match m, fantasy_match n, fantasy_member_extra e
          where n.id = m.match_id AND e.id = m.member_id AND ((m.match_total_second > 0
            AND n.start_time > {$today} AND e.salary_date < {$today}) or e.salary = 0)
            AND is_disport = 0
        ");
        $result = array();
        foreach ($list as $v) {
            $result[] = $v["member_id"];
        }
        return $result;
    }

    private function _buildRecentScoreAry($season, $num = 10) {
        $result = array();
        $list = M('Ftp_NBA_MemberMatch')->getMemberRecentScore($season, $num);
        foreach ($list as $v) {
            $result[$v["member_id"]] = $v["score"];
        }
        return $result;
    }

    /**
     * 获得球员比赛情况
     * @return array
     */
    private function _buildMemberScoreAry() {
        return $this->dao->query('', [], "id, team_id, last_match_score, score, salary, salary_offset, is_show");
    }

    private function formatData($ftpData) {
        return [];
    }
}