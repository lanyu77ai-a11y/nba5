<?php

/**
 * Created by liyang
 * Date: 2016-08-05 17:05
 */
class Model_Ftp_NBA_MemberSeason extends Model_Base {
    private $dao;

    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_Cross_FantasyMemberSeason');
    }

    /**
     * 获得球员上场次数
     * @param $season
     * @param $courtCount
     * @return array array(member_id => member_id)
     */
    public function getFullCourtCountMember($season, $courtCount) {
        $list = $this->dao->query("season = ? and court_count >= ?", array($season, $courtCount), "member_id");
        $result = array();
        foreach ($list as $v) {
            $result[$v['member_id']] = $v['member_id'];
        }
        return $result;
    }

    /**
     * 更新当前赛季球员比赛情况
     * @param $season
     */
    public function refreshMatchInfo($season){
        // 重置可全清season，清部分比赛成绩
        /** @var Model_Ftp_NBA_MemberMatch $viewMemberMatchModel */
        $viewMemberMatchModel = M('Ftp_NBA_MemberMatch');
        $list = $viewMemberMatchModel->getAllMatchScore($season);
        $lastSevenList = $viewMemberMatchModel->getLastNDayAvgScore($season, 7);
        $lastFourteenList = $viewMemberMatchModel->getLastNDayAvgScore($season, 14);
        /** @var Model_Ftp_NBA_MemberExtra $memberExtraModel */
        $memberExtraModel = M('Ftp_NBA_MemberExtra');
        /** @var Model_Ftp_NBA_Member $memberModel */
        $memberModel = M('Ftp_NBA_Member');
        $mIdMapPid = $memberModel->queryMemberIdMapPid();
        $now = tt_time();

        $memberIds = array();
        foreach ($list as $v) {
            $memberIds[$v['member_id']] = 1;

            $score7 = $courtTime7  = $score14 = $courtTime14 = 0.0;
            if(isset($lastSevenList[$v['member_id']])){
                $score7 = $lastSevenList[$v['member_id']]['score'];
                $courtTime7 = $lastSevenList[$v['member_id']]['court_time_avg'];
            }

            if(isset($lastFourteenList[$v['member_id']])){
                $score14 = $lastFourteenList[$v['member_id']]['score'];
                $courtTime14 = $lastFourteenList[$v['member_id']]['court_time_avg'];
            }

            $memberExtraModel->updateData($v['member_id'], array (
                "score" => $v['score'],
                "court_time_avg" => round($v['match_total_second'] / (60 * $v['court_count']), 1),
                "update_time" => $now,
                'score_7'=>$score7,
                'court_time_avg_7'=>$courtTime7,
                'score_14'=>$score14,
                'court_time_avg_14'=>$courtTime14,
            ));
            $data = M('Ftp_NBA_Remote')->getMemberRank($season, $mIdMapPid[$v['member_id']], '02');
            if (empty($data) || !is_array($data) || empty($data['pl']['avg'])){
                continue;
            }
            $mAvg = $data['pl']['avg'];
            $mTot = $data['pl']['tot'];

            // 防守篮板球
            $v['dreb'] = (int)$mTot['dreb']['val'];
            $v['dreb_avg'] = (int)$mAvg['dreb']['val'];
            // 进攻篮板球
            $v['oreb'] = (int)$mTot['oreb']['val'];
            $v['oreb_avg'] = (int)$mAvg['oreb']['val'];
            // 犯规
            $v['fouls'] = (int)$mTot['pf']['val'];
            $v['fouls_avg'] = $v['court_count'] > 0 ? tt_format_number($mTot['pf']['val']/$v['court_count'], 1) : 0.0;

            // 总进球
            $v['fgm'] = (int)$mTot['fgm']['val'];
            // 总出手
            $v['fga'] = (int)$mTot['fga']['val'];
            // 三分进球
            $v['tpm'] = (int)$mTot['tpm']['val'];
            // 三分出手
            $v['tpa'] = (int)$mTot['tpa']['val'];
            // 二分进球
            $v['dpm'] = ((int)$mTot['fgm']['val']) - ((int)$mTot['tpm']['val']);
            // 二分出手
            $v['dpa'] = ((int)$mTot['fga']['val']) - ((int)$mTot['tpa']['val']);
            // 罚球进球
            $v['ftm'] = (int)$mTot['ftm']['val'];
            // 罚球出手
            $v['fta'] = (int)$mTot['fta']['val'];
            // 两双
            $v['dd'] = (int)$mTot['dd']['val'];
            // 三双
            $v['td'] = (int)$mTot['td']['val'];

            $this->saveData($v, $now);
        }

        unset($list);
    }

    /**
     * 保存信息
     * 来自Model_Static_ViewMemberMatch->getAllMatchScore
     * @param $data
     */
    private function saveData(&$data, $now) {
        $data['court_time'] = round($data['match_total_second'] / 60, 1); // 出场时间(分钟)
        $data['court_time_avg'] = round($data['match_total_second'] / (60 * $data['court_count']), 1); // 平均出场时间(分钟)
        $data['points_avg'] = round($data['points'] / $data['court_count'], 1);
        $data['rebounds_avg'] = round($data['rebounds'] / $data['court_count'], 1);
        $data['assists_avg'] = round($data['assists'] / $data['court_count'], 1);
        $data['steals_avg'] = round($data['steals'] / $data['court_count'], 1);
        $data['blocks_avg'] = round($data['blocks'] / $data['court_count'], 1);
        $data['tournovers_avg'] = round($data['tournovers'] / $data['court_count'], 1);
        $data['threepoints_avg'] = round($data['threepoints'] / $data['court_count'], 1);

        $id = $this->dao->get("season=? and member_id=?", array($data['season'], $data['member_id']), "id");

        unset($data['match_total_second']);
        // 过滤非数据库中的字段
        if (empty($id)) {
            $data['create_time'] = $now;
            $this->dao->insert($data);
        } else {
            $data['update_time'] = $now;
            $this->dao->updateById($id, $data);
        }
    }

    /**
     * @desc 更新当前赛季球员比赛情况(自己算)
     * @param $season
     */
    public function refreshMatchInfoV2($season){
        // 重置可全清season，清部分比赛成绩
        /** @var Model_Ftp_NBA_MemberMatch $viewMemberMatchModel */
        $viewMemberMatchModel = M('Ftp_NBA_MemberMatch');
        $list = $viewMemberMatchModel->getAllMatchScore($season);

        $lastSevenList = $viewMemberMatchModel->getLastNDayAvgScore($season, 7);
        $lastFourteenList = $viewMemberMatchModel->getLastNDayAvgScore($season, 14);
        /** @var Model_Ftp_NBA_MemberExtra $memberExtraModel */
        $memberExtraModel = M('Ftp_NBA_MemberExtra');
        $now = tt_time();

        $memberIds = array();
        foreach ($list as $v) {
            $memberIds[$v['member_id']] = 1;

            $score7 = $courtTime7  = $score14 = $courtTime14 = 0.0;
            if(isset($lastSevenList[$v['member_id']])){
                $score7 = $lastSevenList[$v['member_id']]['score'];
                $courtTime7 = $lastSevenList[$v['member_id']]['court_time_avg'];
            }

            if(isset($lastFourteenList[$v['member_id']])){
                $score14 = $lastFourteenList[$v['member_id']]['score'];
                $courtTime14 = $lastFourteenList[$v['member_id']]['court_time_avg'];
            }

            $memberExtraModel->updateData($v['member_id'], array (
                "score" => $v['score'],
                "court_time_avg" => round($v['match_total_second'] / (60 * $v['court_count']), 1),
                "update_time" => $now,
                'score_7'=>$score7,
                'court_time_avg_7'=>$courtTime7,
                'score_14'=>$score14,
                'court_time_avg_14'=>$courtTime14,
            ));

            $this->saveDataV2($v, $now);
        }

        unset($list);
    }

    /**
     * 保存信息
     * 来自Model_Static_ViewMemberMatch->getAllMatchScore
     * @param $data
     */
    private function saveDataV2(&$data, $now) {
        $data['court_time'] = round($data['match_total_second'] / 60, 1); // 出场时间(分钟)
        $data['court_time_avg'] = round($data['match_total_second'] / (60 * $data['court_count']), 1); // 平均出场时间(分钟)
        $data['points_avg'] = round($data['points'] / $data['court_count'], 1);
        $data['rebounds_avg'] = round($data['rebounds'] / $data['court_count'], 1);
        $data['assists_avg'] = round($data['assists'] / $data['court_count'], 1);
        $data['steals_avg'] = round($data['steals'] / $data['court_count'], 1);
        $data['blocks_avg'] = round($data['blocks'] / $data['court_count'], 1);
        $data['tournovers_avg'] = round($data['tournovers'] / $data['court_count'], 1);
        $data['threepoints_avg'] = round($data['threepoints'] / $data['court_count'], 1);

        // 防守篮板球
        $data['dreb_avg'] =  round($data['dreb'] / $data['court_count'], 1);
        // 进攻篮板球
        $data['oreb_avg'] =  round($data['oreb'] / $data['court_count'], 1);
        // 犯规
        $data['fouls_avg'] = $data['court_count'] > 0 ? tt_format_number($data['fouls']/$data['court_count'], 1) : 0.0;

        $id = $this->dao->get("season=? and member_id=?", array($data['season'], $data['member_id']), "id");

        unset($data['match_total_second']);
        // 过滤非数据库中的字段
        if (empty($id)) {
            $data['create_time'] = $now;
            $this->dao->insert($data);
        } else {
            $data['update_time'] = $now;
            $this->dao->updateById($id, $data);
        }
    }
}