<?php

/**
 * 自Ftp数据操作
 * Created by liyang
 * Date: 2016-07-22 12:49
 */
class Model_Ftp_NBA_Member extends Model_Base {
    private $dao;

    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_Cross_FantasyMember');
    }
    /**
     * 查询所有球员的id，pid数据
     * @return array|bool|int|string
     */
    public function queryMemberIdPid() {
        return $this->dao->query("member_type = 0", array(), "id, pid", "id");
    }

    /**
     * 查询指定球员的id，pid数据
     * @param $pid
     * @return array|bool|int|string
     */
    public function findMemberIdPid($pid) {
        return $this->dao->find("pid = ? and member_type = ?", array($pid, 0), "id, pid", "id desc");
    }

    /**
     * 查询指定球员的id，pid数据
     * @param $pid
     * @return int
     */
    public function findMemberIdByPid($pid) {
        return $this->dao->get("pid = ? and member_type = ?", array($pid, 0), "id");
    }

    /**
     * 获取球员ID和Pid的对应关系
     * @param bool $idToPid
     * @return array
     */
    public function queryMemberIdMapPid($idToPid=true) {
        $memberList = $this->queryMemberIdPid();
        $result = array();
        foreach ($memberList as $v) {
            if ($idToPid) {
                $result[$v['id']] = $v['pid'];
            } else {
                $result[$v['pid']] = $v['id'];
            }
        }

        return $result;
    }
    /**
     * 更新球员球队
     * @return void
     */
    public function dealTeamInfoRoster() {
        /** @var Model_Ftp_NBA_MemberExtra $memberExtraModel */
        $memberExtraModel = M('Ftp_NBA_MemberExtra');
        /** @var Dao_Static_Team $teamModel */
        $teamModel = Dao('Static_Team');
        // 球队tid => id
        $teamTidIdMap = $teamModel->getTeamTidIdMap(1);
        $memberTeamMap = array();
        $json = M('Ftp_NBA_Remote')->getMember();
        $now = tt_time();
        if (is_array($json) && !empty($json)) {
            $count = count($json);
            while ($count > 0) {
                $tmp = array_shift($json);
                if (!empty($tmp['t']) && !empty($tmp['t']['pl'])) {
                    foreach ($tmp['t']['pl'] as $v) {
                        if (isset($teamTidIdMap[$tmp['t']['tid']])) { // 属于nba球队(过滤其它球队球员)
                            // 保存球员信息
                            $id = $this->saveFtpData($v, $now);
                            if (!empty($id)) {
                                // 保存球员扩展信息
                                $memberExtraModel->saveFtpData($id, $v);
                                // 建立球员球队id映射
                                $memberTeamMap[$id] = $teamTidIdMap[$tmp['t']['tid']];
                            }
                        }
                    }
                }
                --$count;
            }
            $memberExtraModel->resetMemberTeam($memberTeamMap, $now);
        }
    }

    /**
     * 保存来自Ftp原始数据
     * 转换过
     * @param $ftpData
     * @return int
     */
    public function saveFtpData($ftpData, $now) {
        $data = $this->formatData($ftpData);
        $id = $this->dao->get("pid = ? and member_type = ?", array($data['pid'], 0), "id");
        if (!empty($id)) {
            $data['uptime'] = $now;
            $this->dao->updateById($id, $data);
        } else {
            $data['name'] = $data['e_name'];
            $data['short_name'] = $data['e_name'];
            $data['img'] = "default_2.png";
            $data['long_img'] = "default_2.png";
            $id = $this->dao->insert($data);
        }
        return $id;
    }

    private function formatData($ftpData) {
        $data = [
            'e_name' => trim($ftpData['fn'] . " " . $ftpData['ln']),
            'pid' => $ftpData['pid'],
            'number' => $ftpData['num'],
            'year' => $ftpData['y'],
            'e_school' => $ftpData['sn'],
            'birthday' => $ftpData['dob'],
            'e_nationality' => $ftpData['co'],
            'draft_year' => $ftpData['dy'],
        ];
        if (!empty($data['birthday'])) {
            $data['age'] = tt_age($data['birthday']);
        } else {
            unset($data['birthday']);
        }
        if(empty($data['draft_year'])) {
            unset($data['draft_year']);
        }
        if (!empty($ftpData['wt'])) {
            $data['weight'] = (int)($ftpData['wt'] * 0.45359237); // to kg
        }
        if (!empty($ftpData['ht'])) {
            list($ha, $hb) = explode("-", $ftpData['ht']);
            $data['height'] = (int)(($ha * 12 + $hb) * 2.54); // to cm
        }
        return $data;
    }
}