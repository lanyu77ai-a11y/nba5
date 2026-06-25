<?php
class Static_CrossDbData
{
    private static $serverList = [];
    private static $_serverList = [];

    public static function clear() {
        self::$serverList = [];
        self::$_serverList = [];
    }
    
    public static function getFantasyRoomInfo($roomId) {
        $result = Dao('Static_Cross_FantasyRoom')->findById($roomId);
        if($result) {
            // 比赛场次信息
            $result['match_ids'] = array();
            for($i = 1; $i <= 20; $i++) {
                $field = 'match_id_' . $i;
                if($result[$field]) {
                    $result['match_ids'][$result[$field]] = $result[$field];
                }
                unset($result[$field]);
            }

            $delFields = array('create_time', 'update_time', 'update_by', 'stake_num', 'player_num');
            foreach($delFields as $delField) {
                unset($result[$delField]);
            }
        }
        return $result;
    }

    /**
     * @desc 获取范特西房间列表
     * @param $time
     * @return array|bool|int|string
     */
    public static function getFantasyRoomList($time) {
        $result = Dao('Static_Cross_FantasyRoom')->query('stake_end_time > ? and state = ?', array($time, 1), 'id,start_time,stake_end_time,is_open,sort,type,ticket_num,min_num,max_num,is_recommend,recommend_sort,is_same_rank,team_index_id,force_source,parent_room_id');
        return $result;
    }


    /**
     * @dedc 获取范特西比赛信息
     * @param $id
     * @return array|bool|int|string
     */
    public static function getFantasyMatchInfo($id) {
        return Dao('Static_Cross_FantasyMatch')->findById($id);
    }

    /**
     * [getFantasyDayMatch 每2日比赛列表]
     * @param $ymd
     * @Time: 2024/11/19   17:42
     */
    public static function getFantasyDayMatch($ymd){
        $preList = [];
        $preRow = Dao('Static_Cross_FantasyMatch')->find('start_time < ?', [strtotime($ymd)], 'start_time', 'start_time desc');
        if(!empty($preRow)){
            $preList = Dao('Static_Cross_FantasyMatch')->query('start_time >= ? and start_time <=?', [strtotime(date('Ymd',$preRow['start_time'])), strtotime(date('Ymd',$preRow['start_time']))+86399], 'id,start_time', 'start_time asc');
        }
        $nextList = [];
        $nextRow = Dao('Static_Cross_FantasyMatch')->find('start_time >= ?', [strtotime($ymd)], 'start_time', 'start_time asc');
        if(!empty($nextRow)){
            $nextList = Dao('Static_Cross_FantasyMatch')->query('start_time >= ? and start_time <=?', [$nextRow['start_time'], strtotime(date('Ymd',$nextRow['start_time']))+86399], 'id,start_time', 'start_time asc');
        }
        return array_merge($preList, $nextList);
    }

    /**
     * @desc 获取范特西房间奖励详情
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getFantasyRewardInfo($id) {
        $result = Dao('Static_Cross_FantasyReward')->findById($id);
        $result['reward_detail_ids'] = array();
        for($i=1;$i<=20;$i++) {
            if(!empty($result['reward_detail_id_'.$i])) {
                $result['reward_detail_ids'][] = $result['reward_detail_id_'.$i];
            }
            unset($result['reward_detail_id_'.$i]);
        }
        return $result;
    }

    /**
     * @desc 获取区间段奖励列表
     * @param $rewardId
     * @param $maxNum
     * @return array|int|string
     * @throws Exception
     */
    public static function getRewardListByRewardId($rewardId, $maxNum) {
        $rewardInfo = self::getFantasyRewardInfo($rewardId);
        $rangeInfo = self::getFantasyRewardRangeInfo($rewardInfo['reward_range_id']);
        //奖励档位分区间
        $lastRange = 0;
        $start = 0;
        $result = array();
        foreach ($rangeInfo['ranges'] as $rangeKey => $range) {
            $rewardTemp = array();
            $ranks = explode(':', $range);
            if (count($ranks) > 1) {
                list($start, $end) = $ranks;
            } else {
                $start += 1;
                $end = ceil($maxNum * ($range + $lastRange));
                $lastRange += $range;
            }

            $detailId = $rewardInfo['reward_detail_ids'][$rangeKey];

            $rewardTemp['start'] = $start;
            $rewardTemp['end'] = $end;
            $rewardTemp['reward_detail_id'] = $detailId;
            $result[] = $rewardTemp;
            $start = $end;
        }

        return $result;
    }

    /**
     * @desc 获取奖励档位
     * @param $id
     * @return array|mixed|string
     * @throws Exception
     */
    public static function getFantasyRewardRangeInfo($id) {
        $result = Dao('Static_Cross_FantasyRewardRange')->findById($id);
        $result['ranges'] = array();
        for($i=1;$i<=20;$i++) {
            if(!empty($result['range_'.$i])) {
                $result['ranges'][] = trim($result['range_'.$i]);
            }
            unset($result['range_'.$i]);
        }
        return $result;
    }

    /**
     * @desc 获取球员信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getFantasyMemberExtraInfo($id) {
        return Dao('Static_Cross_FantasyMemberExtra')->findById($id);
    }

    /**
     * @desc  获取球员比赛数据
     * @param $memberId
     * @param $matchId
     * @return array|mixed
     * @throws Exception
     */
    public static function getFantasyMemberMatchInfo($memberId, $matchId) {
        $result = Dao('Static_Cross_FantasyMemberMatch')->find('match_id = ? and member_id = ?', array($matchId, $memberId));
        if(empty($result)) {
            $result = array_merge(Dao('Static_Cross_FantasyMemberMatch')->defaultFields(), array(
                'match_id'           => $matchId,
                'member_id'          => $memberId,
            ));
        }

        return $result;
    }

    /**
     * @desc 获取单挑房模板信息
     * @param $id
     * @return array|mixed
     */
    public static function getFantasyRoomPkTemplate($id) {
        return Dao("Static_Cross_FantasyRoomPkTemplate")->findById($id, "id, name, num_type, ticket_type, ticket_num, reward_id, state, update_time");
    }

    /**
     * 通过索引id获取比赛和房间类型
     * @param $id
     * @return array
     */
    public static function getFantasyRoomTeamIndexInfo($id) {
        $result = array();
        $info = Dao('Static_Cross_FantasyRoomTeamIndex')->findById($id);
        if($info) {
            $list = explode('|', $info['value']);
            $num = $list[0];
            unset($list[0]);
            $result = array(
                'id' => $id,
                'num' => $num,
                'list' => array_values($list),
            );
        }

        return $result;
    }

    /**
     * @desc  获取球员数据
     * @param $memberId
     * @return array|mixed
     * @throws Exception
     */
    public static function getFantasyMemberInfo($memberId) {
        return Dao('Static_Cross_FantasyMember')->findById($memberId);
    }

    /**
     * @desc  通过pid获取球员id
     * @param $pid
     * @param $memberType
     * @return array|mixed
     * @throws Exception
     */
    public static function getFantasyMemberIdByPid($pid, $memberType = 0) {
        $result = Dao("Static_Cross_FantasyMember")->find('pid = ? and member_type = ?', array($pid, $memberType), 'id');
        $result = isset($result['id']) ? $result['id'] : 0;
        return $result;
    }

    /**
     * @desc  获取球员赛季数据
     * @param $memberId
     * @param $season
     * @return array|mixed
     * @throws Exception
     */
    public static function getFantasyMemberSeasonInfo($memberId, $season) {
        return Dao('Static_Cross_FantasyMemberSeason')->find('member_id=? and season=?',array($memberId, $season));
    }

    /**
     * @desc  根据球员ID获取球员最近的10场比赛积分
     * @param $memberId
     * @param $season
     * @return array|string
     * @throws Exception
     */
    public static function getFantasyMemberLastTenMatchs($memberId , $season){
        $result = array();
        $matchScores = Dao('Static_Cross_FantasyViewMemberMatch')->query('season = ? and member_id = ? and state = ? and is_disport = ?',array($season, $memberId, 3, 0),'score',"start_time desc",0,10);
        foreach($matchScores as $row){
            $result[] = $row['score'];
        }
        if($result) {
            $result = array_reverse($result);
        }

        return $result;
    }

    /**
     * 获取某个球员下一场比赛信息
     * @param $memberId
     * @param $season
     * @return array|string
     * @throws Exception
     */
    public static function getFantasyMemberNextMatch($memberId , $season){
        $result = array();
        $memberTeam = self::getFantasyMemberExtraInfo($memberId);
        $viewMatch = self::getFantasyTeamMatch($season, $memberTeam['team_id']);
        //未开赛
        if($viewMatch) {
            $result = array(
                'match_id'   => $viewMatch['id'],
                'start_time' => $viewMatch['start_time'],
                'guest_id'   => $viewMatch['guest_id'],
                'host_id'    => $viewMatch['host_id'],
            );
        }

        return $result;
    }

    /**
     * @desc 获取球员的下场比赛对手历史战绩
     * @param $memberId
     * @param $season
     * @return array|mixed
     * @throws Exception
     */
    public static function getFantasyMemberNextMatchList($memberId, $season) {
        $result = array();
        $memberTeam = self::getFantasyMemberExtraInfo($memberId);
        $viewMatch = self::getFantasyTeamMatch($season, $memberTeam['team_id']);
        //未开赛
        if($viewMatch) {
            $otherTeamId = $viewMatch['host_id'] == $memberTeam['team_id'] ? $viewMatch['guest_id'] : $viewMatch['host_id'];

            $matchList1 = Dao('Static_Cross_FantasyViewMatch')->query('host_id = ? and guest_id = ? and season = ? and state = ?',
                array($memberTeam['team_id'], $otherTeamId, $season, 3),'id, start_time','start_time');
            $matchList2 = Dao('Static_Cross_FantasyViewMatch')->query('host_id = ? and guest_id = ? and season = ? and state = ?',
                array($otherTeamId, $memberTeam['team_id'], $season, 3),'id, start_time','start_time');

            $matchList = array_merge($matchList1, $matchList2);
            if ($matchList) {
                array_multisort(array_column($matchList, 'start_time'), SORT_ASC, $matchList);
            }

            $matchIdList = array();
            foreach($matchList as $row) {
                $matchIdList[] = $row['id'];
            }

            if($matchIdList) {
                $result = self::getFantasyMemberMatch($memberId, 3, $matchIdList, $season);
            }
        }

        return $result;
    }

    private static function getFantasyTeamMatch($season, $teamId) {
        $list = [];
        $result = Dao('Static_Cross_FantasyViewMatch')->find('host_id = ? and season = ? and state = ? and is_open = ?',
            array($teamId, $season, 1, 1),'*','start_time');
        if ($result) {
            $list[] = $result;
        }
        $result = Dao('Static_Cross_FantasyViewMatch')->find('guest_id = ? and season = ? and state = ? and is_open = ?',
            array($teamId, $season, 1, 1),'*','start_time');
        if ($result) {
            $list[] = $result;
        }
        if ($list) {
            if (count($list) > 1) {
                array_multisort(array_column($list, 'start_time'), SORT_ASC, $list);
            }
            $list = current($list);
        }
        return $list;
    }

    /**
     * 获取球员本赛季所有比赛信息
     * 比赛已结束
     * 出场总秒数 > 0
     * @param $memberId
     * @param $state
     * @param $matchIds
     * @param $season
     * @return array|string
     * @throws Exception
     */
    public static function getFantasyMemberMatch($memberId , $state, $matchIds, $season){
        $result = array();
        $pageSize = 10;
        $index = 0;
        $condition = $matchIds ? ' and match_id in ('.implode(',', $matchIds).')' : '';
        while (true) {
            $list = Dao("Static_Cross_FantasyViewMemberMatch")->query("season = ? and member_id = ? and state = ?
                 and is_disport = ?".$condition, array($season, $memberId, $state, 0), "id, match_id, team_id, 
                 salary, member_id, match_total_second, state, points, rebounds, assists, steals, blocks, tournovers, 
                 threepoints, tf, blka, pipm, pipa, pip, fbptsm, fbptsa, fbpts, dreb, oreb, ftm, fta, tpa, fgm, fga, 
                 fouls, pm, pos, position, score, host_id, guest_id, start_time , match_minute , match_second ",
                "start_time, id", $index, $pageSize);
            if (empty($list)) {
                break;
            }
            foreach ($list as $v) {
                $live = Static_CrossData::getFantasyMatchInfo($v["match_id"]);
                $v["host_score"] = $live["host_score"];
                $v["guest_score"] = $live["guest_score"];
                $result[] = $v;
            }
            if (count($list) < $pageSize) {
                break;
            }
            $index += $pageSize;
        }

        return $result;
    }

    /**
     * 根据球员ID获取球员最近1场比赛
     * @param $season
     * @param $memberId
     * @param $teamId
     * @return array|string
     * @throws Exception
     */
    public static function getFantasyMemberLastMatchInfo($season, $memberId, $teamId){
        $result = Dao('Static_Cross_FantasyViewMemberMatch')->find('season = ? and member_id = ? and team_id = ? and state = ?',array($season, $memberId, $teamId, 3),'*','start_time desc');
        return $result;
    }

    /**
     * @desc 获取范特西之王阶段列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getFantasyKingStageList() {
        $time = tt_time();
        $result = Dao('Static_Cross_FantasyKingStage')->query('show_end_time > ? and state = ?', array($time, 1), 'id', 'start_time asc');
        return $result;
    }

    /**
     * @desc  获取范特西之王阶段信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getFantasyKingStageInfo($id) {
        $result = Dao('Static_Cross_FantasyKingStage')->find('id = ? ',array($id));
        return $result;
    }

    /**
     * 获取全国大赛轮数奖励
     * @param $type
     * @param $round
     * @return mixed
     */
    public static function getNationRoundReward($type, $round){
        return Dao('Static_Cross_NationReward')->find('type=? and round =?', [$type, $round]);
    }

    /**
     * 全国大赛连带奖励
     * @return array|mixed
     * @throws Exception
     */
    public static function getNationRelatedRewardList() {
        $result = array();
        $list = Dao('Static_Cross_NationRelatedReward')->query('state = ? ', array(1), '*', 'type asc');
        if($list){
            foreach ($list as $row){
                $result[$row['type']] = $row;
            }
        }
        return $result;
    }

    /**
     * 单个全国大赛生涯
     * @param $id
     * @return mixed
     */
    public static function getNationCareer($id){
        $result = Dao('Static_Cross_NationCareer')->findById($id);
        return $result;
    }

    /**
     * 全国大赛生涯类型
     * @return array|mixed
     * @throws Exception
     */
    public static function getNationCareerTypeList() {
        $result = array();
        $list = Dao('Static_Cross_NationCareer')->query('state = ?', array(1));
        if($list){
            foreach ($list as $row){
                if(!isset($result[$row['type']])){
                    $result[$row['type']] = array();
                }
                $result[$row['type']][$row['sub_type']] = $row['sub_type'];
            }
        }
        return $result;
    }

    /**
     * 按类型获取全国大赛生涯列表
     * @param $type
     * @param $subType
     * @return array|mixed
     * @throws Exception
     */
    public static function getNationCareerList($type, $subType) {
        $result = Dao('Static_Cross_NationCareer')->query('state = ? and type =? and sub_type= ?', array(1, $type, $subType), '*', 'num asc');
        return $result;
    }

    /**
     * 获取参数信息
     * @param $paramId
     * @return mixed
     */
    public static function getParam($paramId){
        $param = Dao('Static_Cross_Parameter')->findById($paramId);
        return $param['value'] ?? '';
    }

    /**
     * 按类型获取全国大赛生涯列表
     * @param $type
     * @param $subType
     * @return array|mixed
     * @throws Exception
     */
    public static function getNationTemplate() {
        $result = Dao('Static_Cross_NationTemplate')->query('state = ? ', array(1));
        return $result;
    }

    public static function getAllServerList($type) {
        $result = array();
        if (!$type) {
            $condition = 'state in (1, 3)';
            $values = [];
        } else {
            $condition = 'state in (1, 2)';
            $values = [];
        }
        $list = Dao('Static_Cross_Server')->query($condition, $values, 'id, pid, area_name, name, short_name, start_time, image, number', 'sort desc');
        foreach ($list as $item) {
            $result[$item['id']] = $item;
        }
        return $result;
    }

    public static function getServerList($serverId) {
        $result = [];
        $nowTime = tt_time();
        $list = Dao('Static_Cross_Server')->query('pid = ? and state in (1, 3)', array($serverId), 'id, area_name, name, short_name, label, start_time, state, is_maintain, maintain_start_time, maintain_end_time, sort', 'sort desc');
        foreach ($list as $item) {
            if (!($item['is_maintain'] && $nowTime >= $item['maintain_start_time'] && $nowTime < $item['maintain_end_time'])) {
                $item['is_maintain'] = 0;
            }
            $item['pid'] = $serverId;
            $result[] = $item;
        }
        return $result;
    }

    /**
     * 区服详情
     * @param $serverId
     * @return mixed
     */
    public static function getServerInfo($serverId) {
        $today = date("Ymd");
        if (!isset(self::$serverList[$serverId])) {
            $result = self::getBaseServer($serverId);
            $result['zero_time'] = strtotime(date('Ymd', $result['start_time']));
            //合服0点时间
            $result['merge_zero_time'] = !empty($result['merge_time'])?strtotime(date('Ymd', $result['merge_time'])):0;
            self::formatServerInfo($result);
            //合服期间也算停服维护：被合服的区 0点开始自动挂维护
            if($result['toid'] && $result['state'] == 1){
                $toServer = self::_getServerInfo($result['toid']);
                if($toServer && $toServer['state'] == 0 && $toServer['plan_merge_time'] && $today >= date("Ymd", $toServer['plan_merge_time'])){
                    self::maintainServerInfo($result, $toServer['plan_merge_time']);
                }
            }
            self::$serverList[$serverId] = $result;
        }
        return self::$serverList[$serverId];
    }

    private static function getBaseServer($serverId) {
        return self::_getServerInfo($serverId);
    }

    public static function getServerSelectList($serverId) {
        $result = [];
        $nowTime = tt_time();
        $list = Dao('Static_Cross_Server')->query('pid = ? and state in (1, 2) and plan_merge_time = ?', array($serverId, 0), 'id, toid, area_name, name, short_name, label, start_time, state, is_maintain, maintain_start_time, maintain_end_time, sort,plan_merge_time,merge_time', 'sort desc');
        $today = date("Ymd");
        foreach ($list as $item) {
            if (!($item['is_maintain'] && $nowTime >= $item['maintain_start_time'] && $nowTime < $item['maintain_end_time'])) {
                $item['is_maintain'] = 0;
            }

            self::formatServerInfo($item);

            //合服期间也算停服维护：被合服的区 0点开始自动挂维护
            if($item['toid'] && $item['state'] == 1){
                $toServer = self::_getServerInfo($item['toid']);
                if($toServer && $toServer['state'] == 0 && $toServer['plan_merge_time'] && $today >= date("Ymd", $toServer['plan_merge_time'])){
                    self::maintainServerInfo($item, $toServer['plan_merge_time']);
                }
            }

            $item['pid'] = $serverId;
            $result[] = $item;
        }
        return $result;
    }

    public static function getLatestServerByOldId($oldServerId) {
        while ($oldServerId) {
            $server = self::_getServerInfo($oldServerId);
            if (!$server || $server['state'] == 1) {
                return $server;
            }
            $oldServerId = $server['toid'];
        }
        return [];
    }

    private static function _getServerInfo($serverId) {
        if (!isset(self::$_serverList[$serverId])) {
            self::$_serverList[$serverId] = Dao('Static_Cross_Server')->findById($serverId);
        }
        return self::$_serverList[$serverId];
    }

    public static function formatServerInfo(&$serverInfo) {
        //被合服区没到合服当天,则还是继续展示本服
        //被合服后(含当天),则使用合服区 ：state有值即可
        if ($serverInfo['toid'] && $serverInfo['state'] == 2) {
            $lastServerInfo = self::getLatestServerByOldId($serverInfo['toid']);
            if (date('Ymd') >= date('Ymd', $lastServerInfo['plan_merge_time'])) {
                if (!$lastServerInfo['state']) {
                    self::maintainServerInfo($serverInfo, $lastServerInfo['plan_merge_time']);
                } else {
                    $serverInfo['is_maintain'] = $lastServerInfo['is_maintain'];
                    $serverInfo['maintain_start_time'] = $lastServerInfo['maintain_start_time'];
                    $serverInfo['maintain_end_time'] = $lastServerInfo['maintain_end_time'];
                }
            }
        }
    }

    public static function getServerGroupInfo($id) {
        return Dao("Static_Cross_ServerGroup")->findById($id);
    }

    /**
     * @desc 公会战生成模板
     * @return array|mixed
     * @throws Exception
     */
    public static function getSocietyGvgTemplateList(){
        $result = Dao("Static_Cross_SocietyGvgTemplate")->query("state =?", array(1));
        return $result;
    }

    /**
     * @desc 获取公会战比赛列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getSocietyGvgMatchList($type = 0) {
        $result = array();
        return Dao("Static_Cross_SocietyGvgMatch")->query('type = ?', array($type), '*', 'start_week asc, start_time asc');
    }

    /**
     * 合服维护时间
     * @param $serverInfo
     * @param $planMergeTime
     */
    private static function maintainServerInfo(&$serverInfo, $planMergeTime){
        $serverInfo['is_maintain'] = 1;
        $serverInfo['maintain_start_time'] = strtotime(date('Ymd'));
        $serverInfo['maintain_end_time'] = $planMergeTime + 3600 * 2;
    }

    /**
     * 开服15天以内的服务器id
     * @return array
     */
    public static function getNewOpenServerList(){
        $todayTime = strtotime(date("Ymd")) ;
        $lastOpenTime = $todayTime - 15 * 86400;
        $list = Dao('Static_Cross_Server')->query('start_time >= ? and state in (1, 3)', array($lastOpenTime), 'id', 'sort desc');
        return array_column($list, 'id');
    }

    /**
     * 竞技场跨服配置模板
     * @return array|bool|int|string
     */
    public static function getArenaTemplateList(){
        $result = Dao("Static_Cross_ArenaTemplate")->query("state =?", array(1));
        return $result;
    }

    /**
     * [static 选票房间列表]
     * @Time: 2024/11/13   16:03
     */
    public static function ballotRoomList() {
        $limitTime = date('Ymd', strtotime('-30 days'));//只拿最近30天数据
        $list = Dao('Static_Cross_BallotRoom')->query('match_date>=? and state=?', array($limitTime, 1), '*', 'match_date asc');
        return $list;
    }

    /**
     * [static 选票房间]
     * @Time: 2024/11/13   16:03
     */
    public static function ballotRoomInfo($matchDate) {
        return Dao('Static_Cross_BallotRoom')->find('match_date=?', array($matchDate));
    }

    /**
     * [static 选票房间]
     * @Time: 2024/11/13   16:03
     */
    public static function ballotRoomRow($roomId) {
        return Dao('Static_Cross_BallotRoom')->findById($roomId);
    }

    /**
     * 竞技场
     * @return array
     */
    public static function getArenaList() {
        $list = Dao('Static_Cross_Arena')->query('state = ? ', array(1), 'id, type');
        $result = array();
        foreach ($list as $row) {
            $result[$row['type']] = $row['id'];
        }
        return $result;
    }

    /**
     * 竞技场
     * @param $id
     * @return mixed
     */
    public static function getArenaInfo($id) {
        return Dao('Static_Cross_Arena')->findById($id);
    }

    /**
     * 竞技场事件列表
     * @return array
     */
    public static function getArenaEventList() {
        $list = Dao('Static_Cross_ArenaEvent')->query('', array(), 'id', 'sort asc');
        return array_column($list, 'id');
    }

    /**
     * @desc 获取许竞技场事件信息
     * @param $id
     * @return mixed
     */
    public static function getArenaEventInfo($id) {
        return Dao('Static_Cross_ArenaEvent')->findById($id);
    }

    /**
     * 静态竞技场比赛列表
     * @return array
     */
    public static function getArenaMatchList() {
        $list = Dao('Static_Cross_ArenaMatch')->query('', array(), '*', 'type asc, round asc');
        $result = array();
        foreach ($list as $row) {
            $result[$row['round']] = $row;
        }
        return $result;
    }

    /**
     * @desc 获取竞技场比赛任务信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getArenaFightTaskInfo($id) {
        return Dao('Static_Cross_ArenaFightTask')->findById($id);
    }

    /**
     * 竞技场段位晋升规则
     * @param $day
     * @return array
     */
    public static function getArenaRulesList($week){
        $result = Dao("Static_Cross_ArenaRules")->query("week = ? and state =?", array($week, 1), '*', 'level desc');
        $list = array();
        foreach ($result as $row){
            $list[$row['level']] = $row;
        }
        return $list;
    }

    /*
     * 获取模拟对战配置信息
     */
    public static function getSimulateFightType($type){
        return Dao("Static_Cross_SimulateFightType")->find("type = ?", array($type));
    }

    /*
     * 获取模拟对战类型配置
     */
    public static function getSimulateFightRow($id){
        return Dao("Static_Cross_SimulateFightType")->findById($id);
    }

    /*
     * 获取模拟对战卡池列表
     */
    public static function getSimulateCardsList($type){
        $list = Dao('Static_Cross_SimulateCards')->query('type = ? and state=?', [$type, 1], 'id', 'id asc');
        return array_column($list, 'id');
    }

    /*
     * 获取模拟对战卡池行数据
     */
    public static function getSimulateCardsRow($id){
        return Dao('Static_Cross_SimulateCards')->findById($id);
    }

    /*
     * 获取模拟对战npc列表
     */
    public static function getSimulateNpcList(){
        $list = Dao('Static_Cross_SimulateNpc')->query('state=?', [1], 'id', 'id asc');
        return array_column($list, 'id');
    }

    /*
     * 获取模拟对战npc行数据
     */
    public static function getSimulateNpcRow($id){
        return Dao('Static_Cross_SimulateNpc')->findById($id);
    }

    /*
     * 获取模块卡牌
     */
    public static function getSimulateTmpCardsList($group){
        $list = Dao('Static_Cross_SimulateTmpCards')->query('gps = ?', [$group], 'card_id,pos', 'card_id asc');
        return array_column($list, 'card_id', 'pos');
    }

    /*
     * getSimulateSpeakList
     */
    public static function getSimulateSpeakList(){
        return Dao('Static_Cross_SimulateSpeak')->query('state=?', [1], '*', 'sort asc');
    }

    /**
     * 天梯NPC列表
     * @return array
     */
    public static function getLadderNpcList() {
        $list =  Dao('Static_Cross_LadderNpc')->query('',[],'id', 'id asc');
        return array_column($list, 'id');
    }

    /**
     * 天梯NPC信息
     * @param int $npcId NPCID
     * @return array
     */
    public static function getLadderNpcInfo($npcId) {
        return Dao('Static_Cross_LadderNpc')->findById($npcId);
    }

}
