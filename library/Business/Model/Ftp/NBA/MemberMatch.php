<?php

/**
 * Created by liyang
 * Date: 2016-08-04 10:41
 */
class Model_Ftp_NBA_MemberMatch extends Model_Base {
    private $dao;

    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_Cross_FantasyMemberMatch');
    }

    /**
     * 根据ftp保存球员比赛信息
     * 解析自$json["g"]["vls"]["pstsg"]
     * @param $ftpData
     * @param $matchInfo
     * @param $teamId
     * @param $isDisport
     * @param $now
     * @return bool|int 数据不存在false，否则返回变动数量
     */
    public function saveFromFtp($ftpData, $matchInfo, $teamId, $isDisport, $now) {
        $result = false;
        /** @var Model_Ftp_NBA_Member $ftpNbaMemberModel */
        $ftpNbaMemberModel = M('Ftp_NBA_Member');
        $ftpNbaMemberExtraModel = M('Ftp_NBA_MemberExtra');

        $matchId = $matchInfo["id"];
        $memberId = $ftpNbaMemberModel->findMemberIdByPid($ftpData['pid']);

        if (!empty($memberId)) {
            $memberExtra = $ftpNbaMemberExtraModel->getMemberExtra($memberId, ['salary', 'position', 'salary', 'salary_offset']);
            $id = $this->dao->get('match_id = ? and member_id = ?', array($matchId, $memberId), 'id');
            $data = $this->formatData($ftpData);
            $data['init_court'] = (isset($ftpData['pos']) && $ftpData['pos']) ? 1 :0;
            $data['score'] = tt_get_member_score_nba($data);
            $data['is_disport'] = $isDisport; // 是否娱乐[季前赛|全明星赛]性质(0否 1是)
            $salary = $memberExtra['salary'] + $memberExtra['salary_offset'];
            $data['performance'] = $data['score'] / $salary;
            if (empty($id)) {
                $data['match_id'] = $matchId;
                $data['member_id'] = $memberId;
                $data['team_id'] = $teamId;
                $data['salary'] = $salary;
                $data['position'] = $memberExtra['position'];
                $data['create_time'] = $now;
                $result = $this->dao->insert($data);
            } else {
                $data['update_time'] = $now;
                if (isset($ftpData["st"]) && 3 == $ftpData["st"]) {
                    $data["court"] = 0; // 结束，强制下场
                }
                unset($data["match_id"]);
                unset($data["member_id"]);
                $result = $this->dao->updateById($id, $data);
            }
            Static_CrossResetData::fantasyMemberMatchInfo($matchInfo['season'], $memberId, $matchId, $teamId);
        }
        return $result;
    }

    /**
     * 根据ftp保存球员比赛信息
     * 解析自$json["g"]["vls"]["pstsg"]
     * @param $ftpData
     * @param $matchInfo
     * @param $teamId
     * @param $isDisport
     * @param $now
     * @return bool|int 数据不存在false，否则返回变动数量
     */
    public function saveFromFtpV2($ftpData, $matchInfo, $teamId, $isDisport, $now) {
        $result = false;
        /** @var Model_Ftp_NBA_Member $ftpNbaMemberModel */
        $ftpNbaMemberModel = M('Ftp_NBA_Member');
        $ftpNbaMemberExtraModel = M('Ftp_NBA_MemberExtra');

        $matchId = $matchInfo["id"];
        $memberId = $ftpNbaMemberModel->findMemberIdByPid($ftpData['personId']);

        if (!empty($memberId)) {
            $memberExtra = $ftpNbaMemberExtraModel->getMemberExtra($memberId, ['salary', 'position', 'salary', 'salary_offset','team_id']);
            $id = $this->dao->get('match_id = ? and member_id = ?', array($matchId, $memberId), 'id');
            $data = $this->formatDataV2($ftpData);
            //更新球队
            if ($memberExtra['team_id'] != $teamId){
                $ftpNbaMemberExtraModel->updateData($memberId, array (
                    "team_id" => $teamId,
                ));
                Static_CrossResetData::fantasyMemberExtraInfo($memberId);
            }


            $data['init_court'] = (isset($ftpData['pos']) && $ftpData['pos']) ? 1 :0;
            $data['score'] = tt_get_member_score_nba($data);
            $data['is_disport'] = $isDisport; // 是否娱乐[季前赛|全明星赛]性质(0否 1是)
            $salary = $memberExtra['salary'] + $memberExtra['salary_offset'];
            $data['performance'] = $data['score'] / $salary;
            if (empty($id)) {
                $data['match_id'] = $matchId;
                $data['member_id'] = $memberId;
                $data['team_id'] = $teamId;
                $data['salary'] = $salary;
                $data['position'] = $memberExtra['position'];
                $data['create_time'] = $now;
                $result = $this->dao->insert($data);
            } else {
                $data['update_time'] = $now;
                if (isset($ftpData["st"]) && 3 == $ftpData["st"]) {
                    $data["court"] = 0; // 结束，强制下场
                }
                unset($data["match_id"]);
                unset($data["member_id"]);
                $result = $this->dao->updateById($id, $data);
            }
            Static_CrossResetData::fantasyMemberMatchInfo($matchInfo['season'], $memberId, $matchId, $teamId);
        }
        return $result;
    }

    /**
     * 获得所有球员最近的比赛成绩(线上已查不动)
     * 当前赛季，且出场（不出场的不算）
     * 默认10场
     * @param $season
     * @param $num
     * @return array array("member_id"=>"", "score"=>"")
     */
    public function getMemberRecentScore($season, $num = 10) {
        $sql = "
          SELECT round(sum(score) / count(id), 1) score, member_id from(
            SELECT member_id,score,id from fantasy_member_match v
            where (SELECT count(id) from fantasy_member_match where v.member_id = member_id
              and match_total_second > 0  and is_disport = 0
              and id > v.id) < ? and is_disport = 0
              and season = ? and match_total_second > 0) t group by member_id";
        return $this->dao->querySql($sql, array($num, $season));
    }


    public function getMemberRecentScoreV2($memberId, $season, $num = 10) {
        $sql = "SELECT `score` from fantasy_member_match where member_id = ? and season = ? and match_total_second > 0 and is_disport = 0 order by id desc limit 0,{$num}";
        return $this->dao->querySql($sql, array($memberId, $season));
    }

    /**
     * 获得所有球员积分统计值
     * 没有出场时间的不统计
     * @param $season
     * @return array
     */
    public function getAllMatchScore($season) {
        $tableName = 'fantasy_member_match';
        $sql = "SELECT member_id, season, count(id) court_count, sum(match_total_second) match_total_second,
          sum(points) points, sum(rebounds) rebounds, sum(assists) assists,
          sum(steals) steals, sum(blocks) blocks, sum(tournovers) tournovers,
          sum(threepoints) threepoints, round(sum(score) / count(id), 1) score, sum(dreb) dreb, sum(oreb) oreb, sum(fouls) fouls, sum(fgm) fgm, sum(fga) fga, sum(ftm) ftm, sum(fta) fta
          from {$tableName} where season = ? and match_total_second > 0 and is_disport = 0 group by member_id ";
        return $this->dao->querySql($sql, array($season));
    }

    /**
     * 获取近N个自然日的球员平均数据
     * @param $season
     * @return array
     */
    public function getLastNDayAvgScore($season, $day = 0) {
        $tableName = 'fantasy_member_match';
        $date = date('Ymd', tt_time() - $day * 86400);
        $sql = "SELECT member_id, count(id) court_count, round(sum(score) / count(id), 1) score,sum(match_total_second) match_total_second
          from {$tableName} where season = ? and match_total_second > 0 and is_disport = 0  and `date` >= ? group by member_id ";
        $list =  $this->dao->querySql($sql, array($season, $date));
        $result = array();
        if($list){
            foreach($list as $row){
                $result[$row['member_id']]['score'] = $row['score'];
                $result[$row['member_id']]['court_time_avg'] = round($row["match_total_second"] / (60 * $row["court_count"]), 1);
            }
        }
        return $result;
    }

    private function formatData($ftpData) {
        return [
            'season' => $ftpData['season'],
            'date' => $ftpData['date'],
            'period' => $ftpData['period'],
            'match_minute' => $ftpData['min'],
            'match_second' => $ftpData['sec'],
            'match_total_second' => $ftpData['totsec'],
            'court' => $ftpData['court'],
            'points' => $ftpData['pts'],
            'rebounds' => $ftpData['reb'],
            'assists' => $ftpData['ast'],
            'steals' => $ftpData['stl'],
            'blocks' => $ftpData['blk'],
            'tournovers' => $ftpData['tov'],
            'threepoints' => $ftpData['tpm'],
            'tf' => $ftpData['tf'],
            'blka' => $ftpData['blka'],
            'pipm' => $ftpData['pipm'],
            'pipa' => $ftpData['pipa'],
            'pip' => $ftpData['pip'],
            'fbptsm' => $ftpData['fbptsm'],
            'fbptsa' => $ftpData['fbptsa'],
            'fbpts' => $ftpData['fbpts'],
            'dreb' => $ftpData['dreb'],
            'oreb' => $ftpData['oreb'],
            'ftm' => $ftpData['ftm'],
            'fta' => $ftpData['fta'],
            'tpa' => $ftpData['tpa'],
            'fgm' => $ftpData['fgm'],
            'fga' => $ftpData['fga'],
            'fouls' => $ftpData['pf'],
            'pm' => $ftpData['pm'],
            'pos' => $ftpData['pos'],
        ];
    }


    private function formatDataV2($ftpData) {
        //minutes //PT24M14.00S
        list($minuteStr, $secondStr) = explode("M", $ftpData['statistics']['minutes']);
        $ftpData['min'] = intval(trim(str_replace('PT', '', $minuteStr)));
        $ftpData['sec'] = intval(trim(str_replace('S', '', $secondStr)));
        $ftpData['totsec'] = $ftpData['min']*60 + $ftpData['sec'];

        return [
            'season' => $ftpData['season'],
            'date' => $ftpData['date'],
            'period' => $ftpData['period'],
            'match_minute' => $ftpData['min'],
            'match_second' => $ftpData['sec'],
            'match_total_second' => $ftpData['totsec'],
            'court' => $ftpData['oncourt'],
            'points' => $ftpData['statistics']['points'],
            'rebounds' => $ftpData['statistics']['reboundsTotal'],
            'assists' => $ftpData['statistics']['assists'],
            'steals' => $ftpData['statistics']['steals'],
            'blocks' => $ftpData['statistics']['blocks'],
            'tournovers' => $ftpData['statistics']['turnovers'],//失误
            'threepoints' => $ftpData['statistics']['threePointersMade'],//三分命中
            'tf' => $ftpData['statistics']['foulsTechnical'],//技术犯规
            'blka' => $ftpData['statistics']['blocksReceived'],//被盖帽
            /*'pipm' => $ftpData['pipm'],//内线得分次数
            'pipa' => $ftpData['pipa'],//内线进攻次数
            'pip' => $ftpData['pip'],//内线得分
            'fbptsm' => $ftpData['fbptsm'],//快攻成功
            'fbptsa' => $ftpData['fbptsa'],//快攻次数
            'fbpts' => $ftpData['fbpts'],//快攻得分*/
            'dreb' => $ftpData['statistics']['reboundsDefensive'],//后场篮板
            'oreb' => $ftpData['statistics']['reboundsOffensive'],//前场篮板
            'ftm' => $ftpData['statistics']['freeThrowsMade'],//罚球命中数
            'fta' => $ftpData['statistics']['freeThrowsAttempted'],//罚球出手数
            'tpa' => $ftpData['statistics']['twoPointersAttempted'],//两分出手数
            'fgm' => $ftpData['statistics']['fieldGoalsMade'],//投篮命中数
            'fga' => $ftpData['statistics']['fieldGoalsAttempted'],//投篮出手数
            'fouls' => $ftpData['statistics']['foulsPersonal'],//犯规
            'pm' => $ftpData['statistics']['plusMinusPoints'],
            'pos' => !empty($ftpData['position']) ? $ftpData['position'] : '',//比如PF
        ];
    }
}