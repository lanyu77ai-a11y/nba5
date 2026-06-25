<?php

/**
 * 自Ftp数据操作
 * Created by liyang
 * Date: 2016-07-22 12:49
 */
class Model_Ftp_NBA_Match extends Model_Base {
    private $dao;

    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_Cross_FantasyMatch');
    }

    /**
     * @param $season
     * @return void
     */
    public function dealMatchSchedule($season) {
        $offsetIds = array();
        $list = M('Ftp_NBA_Remote')->getMatchSchedule();
        $tidId = Dao('Static_Team')->getTeamTidIdMap();
        if (!empty($list)) {
            $offsetIds = array_merge($offsetIds, $this->_saveMatchSchedule($season, $list, $tidId));
        }

        // 处理季后赛肯定不打状态
        if (!empty($offsetIds)) {
            $year = $season + 1;
            $month = (int) tt_build_date('n', 0, ZONE);
            if ($month < 4 || ($month > 7 &&  $month <= 12)) {
                $month = 4;
            }
            $cIds = array();
            $list = $this->dao->query(
                'match_type = ? and season = ? and `state` < ? and start_time >= ?',
                array(
                    4,
                    $season,
                    2,
                    tt_str_to_time("{$year}-{$month}-1", ZONE)
                ),
                'id');
            foreach ($list as $v) {
                $cIds[] = $v['id'];
            }
            $cIds = array_diff($cIds, $offsetIds);
            foreach ($cIds as $cid) {
                $this->dao->update(array("is_open" => 2), 'id = ? and `state` < ?', array($cid, 2));
                Static_CrossResetData::fantasyMatch($cid);
            }
        }
    }

    /**
     * @param $season
     * @return void
     */
    public function dealMatchLive($season) {
        $now = tt_time();
        $list = $this->dao->query(
            "season = ? and start_time <= ? and (member_state < ? or end_time = ? or (end_time + 3600) > ?) and is_open < ?",
            array($season, $now + 300, 3, 0, $now, 2),
            "id, gid, start_time, state, member_state, guest_id, host_id, match_type, end_time, season");

        $memberMatchModel = M('Ftp_NBA_MemberMatch');
        foreach ($list as $matchInfo) {
            $data = M("Ftp_NBA_Remote")->getLive($matchInfo['gid'], $matchInfo['start_time']);
            if (!empty($data) && !empty($data["g"]) && !empty($data["g"]["cl"]) && strcasecmp("null", $data["g"]["cl"]) !== 0) {
                //是否娱乐赛(常规赛、附加赛、季后赛为正赛,其他为娱乐赛)
                $isDisport = ($matchInfo["match_type"] == 2 || $matchInfo["match_type"] == 4 || $matchInfo["match_type"] == 5) ? 0 : 1;
                $liveData = $this->saveLiveData($matchInfo["id"], $data, $matchInfo, $now);
                $commonAry = array(
                    'season' => $season,
                    'date' => date('Ymd', $matchInfo['start_time']),
                    'period' => $data['g']['p'],
                    'st' => empty($data['g']['st']) ? 1 : $data['g']['st'],
                    'remain_minute' => $liveData['remain_minute'],
                    'remain_second' => $liveData['remain_second'],
                );

                $teamMemberMatches = [];
                if (!empty($data["g"]["vls"]["pstsg"])) {
                    $teamMemberMatches[$matchInfo['guest_id']] = $data["g"]["vls"]["pstsg"];
                }
                if (!empty($data["g"]["hls"]["pstsg"])) {
                    $teamMemberMatches[$matchInfo['host_id']] = $data["g"]["hls"]["pstsg"];
                }

                foreach ($teamMemberMatches as $teamId => $memberMatches) {
                    foreach ($memberMatches as $memberMatchInfo) {
                        $memberMatchModel->saveFromFtp(array_merge($memberMatchInfo, $commonAry), $matchInfo,
                            $teamId, $isDisport, $now);
                    }
                }
            }
        }
    }

    private function formatData($ftpData) {
        return [
            'gid' => $ftpData['gid'],
            'match_type' => $ftpData['match_type'],
            'vid' => $ftpData['vid'],
            'hid' => $ftpData['hid'],
            'guest_id' => $ftpData['guest_id'],
            'host_id' => $ftpData['host_id'],
            'state' => $ftpData['st'],
            'is_open' => $ftpData['is'],
        ];
    }

    /**
     * 更新比赛数据
     * @param $id
     * @param $liveData
     * @param $oldLive
     */
    private function saveLiveData($id, $liveData, $oldLive, $now) {
        $data = [
            'state' => $liveData['g']['st'],
            'period' => $liveData['g']['p']
        ];
        if($data["state"] == 3) {
            $data["member_state"] = $data["state"]; // 此处已是详情状态
        }
        else if (!empty($oldLive["state"]) && $oldLive["state"] == 3) { // 如果比赛已完结，则使用完结状态
            $data["state"] = 3;
        }
        $data["host_score"] = empty($liveData["g"]["hls"]["s"]) ? 0 : $liveData["g"]["hls"]["s"];
        $data["guest_score"] = empty($liveData["g"]["vls"]["s"]) ? 0 : $liveData["g"]["vls"]["s"];
        $data["update_time"] = $now;
        $data["update_by"] = 0;
        list($m, $s) = explode(":", $liveData["g"]["cl"]);
        $data["remain_minute"] = $m;
        $data["remain_second"] = $s;
        if(empty($oldLive['end_time']) && !empty($data['member_state']) && $data['member_state'] >= 3) {
            $data['end_time'] = $now;
        }
        $this->dao->updateById($id, $data);
        Static_CrossResetData::fantasyMatch($id);
        return $data;
    }

    /**
     * 更新比赛数据
     * @param $id
     * @param $liveData
     * @param $oldLive
     */
    private function saveLiveDataV2($id, $liveData, $oldLive, $now) {
        $data = [
            'state' => $liveData['game']['gameStatus'],
            'period' => $liveData['game']['period']
        ];
        if($data["state"] == 3) {
            $data["member_state"] = $data["state"]; // 此处已是详情状态
        }
        else if (!empty($oldLive["state"]) && $oldLive["state"] == 3) { // 如果比赛已完结，则使用完结状态
            $data["state"] = 3;
        }
        $data["host_score"] = empty($liveData["game"]["homeTeam"]["score"]) ? 0 : $liveData["game"]["homeTeam"]["score"];
        $data["guest_score"] = empty($liveData["game"]["awayTeam"]["score"]) ? 0 : $liveData["game"]["awayTeam"]["score"];
        $data["update_time"] = $now;
        $data["update_by"] = 0;
        if($data["state"] == 2) {
            //Q3 7:36
            if (strpos($liveData["game"]["gameStatusText"], ":") !== false) {
                list($periodText, $timeStr) = explode(" ", $liveData["game"]["gameStatusText"]);
                list($m, $s) = explode(":", $timeStr);
                $data["remain_minute"] = $m;
                $data["remain_second"] = $s;
            }
        }

        if(empty($oldLive['end_time']) && !empty($data['member_state']) && $data['member_state'] >= 3) {
            $data['end_time'] = $now;
        }
        $this->dao->updateById($id, $data);
        Static_CrossResetData::fantasyMatch($id);
        return $data;
    }

    /**
     * 保存数据源数据
     * @param $season
     * @param $ftpData
     * @return int 比赛id
     */
    private function saveFtpData($season, $ftpData) {
        $saveData = $this->formatData($ftpData);
        $saveData['season'] = $season;
        // 未确定时间比赛处理
        if (strcasecmp('TBD', $ftpData['etm']) === 0) {
            $saveData['start_time'] = tt_str_to_time(tt_build_date('Y-m-d 00:00:01', tt_str_to_time($ftpData['gdte']) + (24 * 3600)));
        } else {
            $saveData['start_time'] = tt_str_to_time($ftpData['etm'], ZONE); // tt_str_to_time($ftpData["etm"]) + $this->_toOurTime($ftpData["etm"]);
        }

        $old = $this->dao->find('gid = ? and season = ?', [$saveData['gid'], $season], 'id, start_time, is_open, state, in_transform');
        if (!empty($old)) {
            // 构建需更新数据
            if ($saveData['state'] != 3 || $old['state'] == 3) { // 只更新完结状态
                unset($saveData['state']);
            }
            $diffAry = buildDiffArray($saveData, $old);
            $saveData = $diffAry['new'];
            if (!empty($saveData['start_time'])) {
                if ($old['in_transform'] == 1) { // 锁定了，不能修改开赛时间
                    unset($saveData['start_time']);
                }
            } else if ($old['in_transform'] != 0) { // 官方开赛时间已匹配，有锁定标志，去掉锁定
                $saveData['in_transform'] = 0;
            }
            if (!empty($saveData)) {
                $saveData['update_time'] = tt_time();
                $saveData['update_by'] = 0;
                $this->dao->updateById($old['id'], $saveData);
            }
            $result = $old['id'];
        } else {
            if(isset($ftpData['v']['s']) && $ftpData['v']['s']) {
                $saveData['guest_score'] = $ftpData['v']['s'];
            }

            if(isset($ftpData['h']['s']) && $ftpData['h']['s']) {
                $saveData['host_score'] = $ftpData['h']['s'];
            }
            // 初始数据
            if ($saveData['state'] < 2) {
                $saveData['period'] = 1;
                $saveData['remain_minute'] = 12; // nba默认为12分钟比赛
                $saveData['member_state'] = 1;
            }
            $saveData['create_time'] = tt_time();
            $result = $this->dao->insert($saveData);
        }
        return $result;
    }

    /**
     * @param int $season 赛季
     * @param array $ftpData 数据源数据
     * @param array $tidId [tid=>id,...]
     * @return array 季后赛id
     */
    private function _saveMatchSchedule(int $season, array $ftpData, array $tidId) {
        $offsetIds = array(); // 季后赛id
        $maxStartTime = $this->dao->get('`state` = ?', array(3), 'start_time', 'start_time desc');
        foreach ($ftpData as $v) {
            if (empty($maxStartTime) || $maxStartTime < tt_str_to_time($v['etm'], ZONE)) { // 未有结束赛事或比赛开始时间比已结束的开赛时间大
                $v['match_type'] = $v['gid'][2];
                $v['vid'] = $v['v']['tid'];
                $v['guest_id'] = $tidId[$v['v']['tid']] ?? 0;
                $v['hid'] = $v['h']['tid'];
                $v['host_id'] = $tidId[$v['h']['tid']] ?? 0;

                //不是NBA球队不获取该比赛
                if (!$v['host_id'] || !$v['guest_id']) {
                    continue;
                }

                $id = $this->saveFtpData($season, $v);
                if (empty($id)) {
                    continue;
                }
                if (4 == $v['gid'][2]) { // gid第三位表示比赛类型 1=季前赛|2=常规赛|3=全明星赛|4季后赛
                    $offsetIds[] = $id;
                }
                Static_CrossResetData::fantasyMatch($id);
            }
        }
        return $offsetIds;
    }

    /**
     * @param $season
     * @return void
     */
    public function dealMatchLiveV2($season) {
        $now = tt_time();
        $list = $this->dao->query(
            "season = ? and start_time <= ? and (member_state < ? or end_time = ? or (end_time + 3600) > ?) and is_open < ?",
            array($season, $now + 300, 3, 0, $now, 2),
            "id, gid, start_time, state, member_state, guest_id, host_id, match_type, end_time, season");

        $memberMatchModel = M('Ftp_NBA_MemberMatch');

        foreach ($list as $matchInfo) {
            $url = "https://cdn.nba.com/static/json/liveData/boxscore/boxscore_{$matchInfo['gid']}.json";
			try {
            	$result = tt_nba_http_get($url);
			} catch (Exception $e) {
				echo '[HTTP exception] [', date("Y/m/d H:i:s"), '] ', $url, PHP_EOL;
				continue;
			}
            $data = json_decode($result, true);
            if (!is_array($data) || empty($data['meta']['code']) || $data['meta']['code'] != 200) {
                continue;
            }

            if (!empty($data)) {
                $isDisport = ($matchInfo["match_type"] == 2 || $matchInfo["match_type"] == 4 || $matchInfo["match_type"] == 5) ? 0 : 1;
                $liveData = $this->saveLiveDataV2($matchInfo["id"], $data, $matchInfo, $now);
                $commonAry = array(
                    'season' => $season,
                    'date' => date('Ymd', $matchInfo['start_time']),
                    'period' => $data['game']['period'],
                    'st' => empty($data['game']['gameStatus']) ? 1 : $data['game']['gameStatus'],
                    'remain_minute' => !empty($liveData['remain_minute']) ? $liveData['remain_minute'] : 0,
                    'remain_second' => !empty($liveData['remain_second']) ? $liveData['remain_second'] : 0,
                );

                $teamMemberMatches = [];
                if (!empty($data["game"]["homeTeam"]["players"])) {
                    $teamMemberMatches[$matchInfo['host_id']] = $data["game"]["homeTeam"]["players"];
                }
                if (!empty($data["game"]["awayTeam"]["players"])) {
                    $teamMemberMatches[$matchInfo['guest_id']] = $data["game"]["awayTeam"]["players"];
                }

                foreach ($teamMemberMatches as $teamId => $memberMatches) {
                    foreach ($memberMatches as $memberMatchInfo) {
                        $memberMatchModel->saveFromFtpV2(array_merge($memberMatchInfo, $commonAry), $matchInfo,
                            $teamId, $isDisport, $now);
                    }
                }
            }
        }
    }
}