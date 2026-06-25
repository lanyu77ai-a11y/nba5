<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Room.php
 * 摘    要: 范特西逻辑层
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/11/10
 */

class Model_User_FantasyPlayerTeam extends Model_User_Base {

    /** @var Model_Redis_FantasyPlayerTeam $redis */
    private $redis;

    private $bigServerId = 0;

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('FantasyPlayerTeam');
        $this->bigServerId = C('APP_INFO.server_id');
    }

    /**
     * @desc 已存阵容数量
     * @param $roomId
     * @return array
     * @throws Exception
     */
    public function getIndexInfo($roomId) {
        $now = tt_time();
        $roomInfo = Static_CrossData::getFantasyRoomInfo($roomId);
        if(empty($roomInfo)) {
            E(Constant_Status::FANTASY_ROOM_NOT_EXISTS);
        }

        //不是本服要显示的房间
        if(!tt_is_force_source_room($this->serverId, $roomInfo['force_source'])){
            E(Constant_Status::FANTASY_ROOM_NOT_EXISTS);
        }

        /** @var Model_User_FantasyPlayerMatch $playerMatchMdl */
        $playerMatchMdl = M("User_FantasyPlayerMatch");

        /** @var Model_User_FantasyRoom $roomMdl */
        $roomMdl = M("User_FantasyRoom");

        /** @var Model_User_PlayerBag $playerBagMdl */
        $playerBagMdl = M("User_PlayerBag");

        /** @var Model_Redis_FantasyPlayerMatch $redisPlayerMatch */
        $redisPlayerMatch = Redis('FantasyPlayerMatch');

        $gameRoomInfo = $roomMdl->getFantasyRoomFormatInfo($roomInfo['id']);

        //获取阵容次数
        $count = $this->redis->getPlayerTeamIndexCount($this->bigServerId, $this->uid, $roomInfo['team_index_id']);

        list($totalJoinTimes, $joinTimes, $extraJoinTimes) = $playerMatchMdl->getPlayerJoinRoomNum($roomInfo['id'], $this->bigServerId, $this->uid);

        $extraItemNum = $playerBagMdl->getItemNum(Constant_Param::ITEM_ID_STAKE_EXTRA);
        $ticketNum = 0;
        if($roomInfo['ticket_type'] == 100) {
            $ticketNum = $playerBagMdl->getItemNum($roomInfo['ticket_item_id']);
        }
        else {
            if(isset(Constant_HashMap::$resourceDes[$roomInfo['ticket_type']])) {
                $resourceType = Constant_HashMap::$resourceDes[$roomInfo['ticket_type']];

                $playerResource = M("User_Resource")->getAllResource(array($resourceType));
                $ticketNum = $playerResource[$resourceType];
            }
        }

        $day = date('Ymd');
        $recommendTeamTimes = $this->redis->getPlayerDayTimes($this->bigServerId, $this->uid, $day, 'recommend_team');

        //房间剩余投注数量
        $roomLeftTimes = $roomInfo['max_num'] - $gameRoomInfo['num'];
        //单个玩家剩余投注数量
        $userLeftTimes = $roomInfo['player_max_num'] - $totalJoinTimes;
        //第一场比赛开始时间
        $roomMatchStartTime = tt_room_match_start_time($roomInfo['match_ids']);
        $prizePoolNum = $roomMdl->getRoomRewardMaxPool($roomInfo);

        $serverPlayerId = tt_server_player($this->bigServerId, $this->uid);

        //删除快速下注玩家
        $redisPlayerMatch->remQuickMatchList($serverPlayerId);

        $result = array(
            'stake_end_time'           => $roomInfo['stake_end_time'],
            'save_team_num'            => $count,
            'name'                     => $roomInfo['name'],
            'room_type'                => $roomInfo['type'],
            'member_num'               => Model_User_FantasyRoom::$roomTypeNum[$roomInfo['num_type']],
            'ticket_type'              => $roomInfo['ticket_type'],
            'ticket_name'              => $roomInfo["ticket_name"],
            'ticket_item_id'           => $roomInfo['ticket_item_id'],
            'shop_id'                  => isset($roomInfo['shop_id']) ? $roomInfo['shop_id'] : 0,
            'ticket_num'               => $roomInfo['ticket_num'],
            'ticket_item_info'         => $roomInfo['ticket_item_info'],
            'extra_item_info'          => tt_get_item_info(Static_Data::getItemInfo(Constant_Param::ITEM_ID_STAKE_EXTRA)),
            'recommend_team_item_info' => tt_get_item_info(Static_Data::getItemInfo(Constant_Param::ITEM_ID_RECOMMEND_TEAM)),
            'recommend_item_cost'      => $this->getRecommendItemCost($recommendTeamTimes),
            'recommend_item_num'       => $playerBagMdl->getItemNum(Constant_Param::ITEM_ID_RECOMMEND_TEAM),
            'ticket_has_num'           => $ticketNum,
            'extra_item_has_num'       => $extraItemNum,
            'left_join_times'          => min($roomLeftTimes, $userLeftTimes),
            'room_num'                 => $gameRoomInfo['num'],
            'max_num'                  => $roomInfo['max_num'],
            'player_max_num'           => $roomInfo['player_max_num'],
            'player_room_num'          => $joinTimes,
            'player_room_extra_num'    => $extraJoinTimes,
            'first_prize'              => $roomMdl->getFantasyFirstPrizeInfo($roomInfo['reward_id']),
            //玩家尚未投注列表
            'user_first_match'         => $redisPlayerMatch->getPlayerUnCreateMatch($serverPlayerId),
            'period'                   => $roomInfo['period'],
            'remain_minute'            => $roomInfo['remain_minute'],
            //房间比赛是否开始
            'room_match_start'         => $now >= $roomMatchStartTime,
            //房间比赛直播时间
            'match_start_time'         => $roomMatchStartTime,
        );

        return $result;
    }

    /**
     * 推荐阵容道具的本次消耗数量
     * @param $useTimes
     * @return int
     */
    public function getRecommendItemCost($useTimes) {
        $result = 0;
        return $result;
    }

    /**
     * @desc 根据队伍ID获取已存阵容信息
     * @param $teamId
     * @return array
     * @throws Exception
     */
    public function getIndexInfoByTeamId($teamId) {
        $roomIds = $this->redis->getPlayerRoomListByTeamId($this->bigServerId, $this->uid, $teamId);
        if(empty($roomIds)) {
            E(Constant_Status::FANTASY_TEAM_NOT_EXISTS);
        }
        $roomId = current($roomIds);
        $result = $this->getIndexInfo($roomId);
        return $result;
    }

    /**
     * @desc 获取房间球员列表
     * @param $roomId
     * @return array
     * @throws Exception
     */
    public function getMemberListByRoomId($roomId) {
        $staticRoom = Static_CrossData::getFantasyRoomInfo($roomId);
        if(empty($staticRoom)){
            return array();
        }

        //不是本服要显示的房间
        if(!tt_is_force_source_room($this->serverId, $staticRoom['force_source'])){
            E(Constant_Status::FANTASY_ROOM_NOT_EXISTS);
        }

        $nowTime = tt_time();
        //未到投注时间
        if(empty($staticRoom['stake_time']) || $nowTime < $staticRoom['stake_time']){
            E(Constant_Status::FANTASY_ROOM_OUT_OF_DATE);
        }
        $result = $this->getMemberList($staticRoom['match_ids'], $staticRoom, $staticRoom['type']);
        return $result;
    }

    /**
     * @desc 根据队伍ID球员列表
     * @param $teamId
     * @return array
     * @throws Exception
     */
    public function getTeamMemberList($teamId) {
        //获取玩家阵容参与房间列表
        $roomIds = $this->redis->getRevPlayerRoomListByTeamId($this->bigServerId, $this->uid, $teamId, 0, -1, false);

        $roomId = current($roomIds);
        $staticRoom = Static_CrossData::getFantasyRoomInfo($roomId);
        $result = $this->getMemberList($staticRoom['match_ids'], $staticRoom, $staticRoom['type']);
        return $result;
    }

    /**
     * @desc 汇总球员信息给前端
     * @param $matchIds
     * @param array $staticRoom
     * @param int $roomType
     * @return array
     * @throws Exception
     */
    public function getMemberList($matchIds, $staticRoom = array(), $roomType = 0) {
        /** @var Model_Redis_FantasyRoom $redisRoom */
        $redisRoom = Redis('FantasyRoom');

        /** @var Model_Redis_FantasyMemberMatch $redisMemberMatch */
        $redisMemberMatch = Redis('FantasyMemberMatch');

        //获取房间比赛列表
        $matchList = $this->getMatchList($matchIds);
        //获取球员工资备份(房间对外时的快照)
        $memberList = $redisRoom->getMemberSalaries($staticRoom['team_index_id']);

        //获取球员真实比赛列表
        $memberMatchList = $redisMemberMatch->getMemberMatchList($staticRoom['team_index_id']);

        $now = tt_time();

        $season = tt_season();

        $memberListRes = array();
        if (!empty($memberList)){
            foreach ($memberList as $memberId => $salary){
                $staticFantasyMemberExtraInfo = Static_CrossData::getFantasyMemberExtraInfo($memberId);

                $matchInfo = $matchList[$memberMatchList[$memberId]];

                $lastMemberMatchInfo = Static_CrossData::getFantasyMemberLastMatchInfo($season , $memberId , $staticFantasyMemberExtraInfo['team_id']);

                $memberListRes[$memberId] = array(
                    'id'              => $memberId,
                    'salary'          => $salary,
                    'position'        => $staticFantasyMemberExtraInfo['position'],
                    'pos_options'     => $staticFantasyMemberExtraInfo['pos_options'],
                    'score'           => $staticFantasyMemberExtraInfo['score'],
                    'court_time_avg'  => $staticFantasyMemberExtraInfo['court_time_avg'],
                    'team_id'         => $staticFantasyMemberExtraInfo['team_id'],
                    'last_init_court' => isset($lastMemberMatchInfo['init_court']) ? $lastMemberMatchInfo['init_court'] : 0,
                    'last_ten_scores' => Static_CrossData::getFantasyMemberLastTenMatchs($memberId, $season),
                    'is_locked' => $this->isMemberMatchStart($staticRoom, $now , $memberId , $memberMatchList[$memberId] , $matchInfo['start_time']),//球员是否被锁定
                );

                $memberListRes[$memberId]['guest_id'] = $matchInfo['guest_id'];
                $memberListRes[$memberId]['host_id'] = $matchInfo['host_id'];
            }
        }

        $result = array(
            'member_list' => $memberListRes,
            'match_list'  => $matchList,
            'member_num'  => count($memberList),
            'room_info'   => array(
                'type' => $roomType ? $roomType : (isset($staticRoom['type']) ? $staticRoom['type'] : 0),
            )
        );
        return $result;
    }

    /**
     * 判断球员比赛是否已开始开始
     * 区分 滚盘房
     * @param $room
     * @param $time
     * @param $memberId
     * @param $matchId
     * @param $memberMatchTime
     * @return bool
     * @throws Exception
     */
    public function isMemberMatchStart($room, $time , $memberId , $matchId , $memberMatchTime){
        $isMatchStart = false;
        //滚盘房:判断球员比赛进度是否超过房间设定截至时间
        if($room && isset($room['type']) && tt_is_rolling_room($room['type'])){
            if($time >= $room['stake_end_time']){
                $isMatchStart = true;
            }else{
                $memberMatchInfo = Static_CrossData::getFantasyMemberMatchInfo($memberId , $matchId);
                if($memberMatchInfo){
                    if($memberMatchInfo['period'] > $room['period']){
                        $isMatchStart = true;
                    }else if($memberMatchInfo['period'] == $room['period'] && $memberMatchInfo['remain_minute'] <= $room['remain_minute']){
                        $isMatchStart = true;
                    }
                }
            }
        }else{
            //非滚盘房:只判断新编辑的球员是否超过比赛时间
            if($time >= $memberMatchTime ){
                $isMatchStart = true;
            }
        }
        return $isMatchStart;
    }

    /**
     * @desc 获取房间比赛列表
     * @param $matchIds
     * @return array
     * @throws Exception
     */
    public function getMatchList($matchIds) {
        $result = array();
        foreach($matchIds as $matchId) {
            $result[$matchId] = Static_CrossData::getFantasyMatchInfo($matchId);
        }
        return $result;
    }

    /**
     * @desc 添加阵容
     * @param int $roomId 房间ID
     * @param array $members 各位置球员
     * @param array $roomInfo 房间信息
     * @param array $beforeMembers
     * @return int|array
     * @throws Exception
     */
    public function addTeam($roomId, $members, $roomInfo, $beforeMembers = array()) {
        /** @var Model_Redis_FantasyRoom $redisRoom */
        $redisRoom = Redis('FantasyRoom');

        /** @var Model_Redis_FantasyMemberMatch $redisMemberMatch */
        $redisMemberMatch = Redis('FantasyMemberMatch');

        //判断球员人数
        $members = array_unique($members);
        $memberCount = Model_User_FantasyRoom::$roomTypeNum[$roomInfo['num_type']];
        if(count($members) != $memberCount) {
            E(Constant_Status::FANTASY_TEAM_MEMBER_NOT_ENOUGH);
        }

        $staticRoom = Static_CrossData::getFantasyRoomInfo($roomId);
        if(empty($staticRoom)){
            E(Constant_Status::FANTASY_ROOM_NOT_EXISTS);
        }

        //获取球员工资备份(房间对外时的快照)
        $memberList = $redisRoom->getMemberSalaries($staticRoom['team_index_id']);

        //获取球员真实比赛列表
        $matchMemberList = array();
        if (!empty($memberList)) {
            $memberIdList    = array_keys($memberList);
            $matchMemberList = $redisMemberMatch->getMemberMatchList($staticRoom['team_index_id'], $memberIdList);
        }

        $teamLimit = Model_User_FantasyRoom::$teamLimit[$memberCount];
        $salaryCap = $teamLimit['salary_cap'];
        $time = tt_time();

        //判断各个位置
        $positions = array_values(Model_User_FantasyRoom::$areaPositions);
        $salary = 0;
        $totalScore = 0;
        $teams = array();

        foreach($members as $pos => $memberId) {
            if(!isset($beforeMembers[$pos])) {
                $beforeMemberId = 0;
            }
            else {
                $beforeMemberId = $beforeMembers[$pos];
            }
            if(empty($memberId)) {
                E(Constant_Status::FANTASY_TEAM_MEMBER_POSITION_NULL);
            }

            if(!isset($matchMemberList[$memberId])){
                E(Constant_Status::FANTASY_TEAM_MEMBER_NOT_EXISTS);
            }

            $memberInfo = Static_CrossData::getFantasyMemberExtraInfo($memberId);
            if(empty($memberInfo)) {
                E(Constant_Status::FANTASY_TEAM_MEMBER_NOT_EXISTS);
            }

            //获取球员比赛信息
            $memberInfo['match_id'] = $matchMemberList[$memberId];
            $matchInfo = Static_CrossData::getFantasyMatchInfo($memberInfo['match_id']);
            $memberInfo['match_time'] = $matchInfo['start_time'];
            $memberInfo['salary'] = $memberList[$memberId];

            //球员被锁定，不能替换
            if($memberId != $beforeMemberId){
                $tmpMembers = array($memberId => $memberInfo);
                if ($beforeMemberId) {
                    $beforeMemberInfo = Static_CrossData::getFantasyMemberExtraInfo($beforeMemberId);

                    //获取球员比赛信息
                    $beforeMemberInfo['match_id'] = $matchMemberList[$beforeMemberId];
                    $beforeMatchInfo = Static_CrossData::getFantasyMatchInfo($beforeMemberInfo['match_id']);
                    $beforeMemberInfo['match_time'] = $beforeMatchInfo['start_time'];

                    $tmpMembers[$beforeMemberId] = $beforeMemberInfo;
                }
                foreach ($tmpMembers as $mInfo) {
                    if($time >= $mInfo['match_time']){
                        E(Constant_Status::FANTASY_TEAM_MEMBER_MATCH_STARTED);
                    }
                }
            }

            $poss = array();
            if(isset($memberInfo['pos_options']) && $memberInfo['pos_options']) {
                $poss = explode(',', $memberInfo['pos_options']);
            }
            $poss[] = $memberInfo['position'];

            if(!array_intersect($poss, $positions[$pos])) {
                E(Constant_Status::FANTASY_TEAM_MEMBER_POSITION_ERROR);
            }

            $salary += $memberInfo['salary'];
            $totalScore += $memberInfo['score'];
            if($salary > $salaryCap) {
                E(Constant_Status::FANTASY_TEAM_MEMBER_SALARY_MAX);
            }

            if(!isset($teams[$memberInfo['team_id']])) {
                $teams[$memberInfo['team_id']] = 0;
            }
            $teams[$memberInfo['team_id']]++;
            if($teams[$memberInfo['team_id']] > $teamLimit['same_team_num']) {
                E(Constant_Status::FANTASY_TEAM_MEMBER_SAME_TEAM_NUM_MAX);
            }
        }


        //判断阵容是否已经存在
        $formation = implode(',', $members);
        $teamId = $this->redis->getPlayerTeamFormationTeamId($this->bigServerId, $this->uid, $roomInfo['team_index_id'], $formation);

        //获取和房间相关的有效期
        $expireSeconds = M("User_FantasyRoom")->getRoomExpireTime($roomInfo['stake_end_time']);

        if(empty($teamId)) {
            $teamId = $this->redis->getNewPlayerTeamId();
            //添加玩家队伍列表
            $this->redis->addPlayerTeamFormationList($this->bigServerId, $this->uid, $roomInfo['team_index_id'], $teamId, $formation, $expireSeconds);

            $this->redis->setPlayerTeamInfo($teamId, array(
                'id'            => $teamId,
                'player_id'     => $this->uid,
                'server_id'     => $this->bigServerId,
                'formation'     => $formation,
                'create_time'   => $time,
                'salary'        => $salary,
                'score'         => $totalScore,
                'num'           => 0,
                'team_index_id' => $roomInfo['team_index_id'],
                'state'         => 1,
            ), $expireSeconds);
        }

        return array($teamId, $formation);
    }

    /**
     * @desc 添加玩家队伍次数
     * @param $teamId
     * @param $num
     * @param $time
     * @param $teamIndexId
     */
    public function addTeamNum($teamId, $num, $time, $teamIndexId) {
        //获取玩家队伍信息
        $playerTeamInfo = $this->redis->getPlayerTeamInfo($teamId);
        $defaultScore = 0;
        if(empty($playerTeamInfo)) {
            $defaultScore = tt_rank_decimal($time);
        }

        if(!isset($playerTeamInfo['num'])) {
            $playerTeamInfo['num'] = 0;
        }
        $playerTeamInfo['num'] += $num;

        //设置玩家队伍信息
        $this->redis->setPlayerTeamInfo($teamId, array('num' => $playerTeamInfo['num']));

        //设置阵容次数
        $this->redis->zIncrByPlayerTeamIndex($this->bigServerId, $this->uid, $teamIndexId, $teamId, $num + $defaultScore, $this->playerExpireTime);

        //设置球队次数
        $this->redis->zIncrByPlayerTeam($this->bigServerId, $this->uid, $teamId, $num + $defaultScore, $this->playerExpireTime);
    }

    /**
     * @desc 房间球员选择概率
     * @param $roomId
     * @param $members
     * @param $num
     * @param array $beforeMembers
     * @throws Exception
     */
    public function updateRoomMemberSelect($roomId, $members, $num, $beforeMembers = array()) {
        /** @var Model_Redis_FantasyRoom $redisRoom */
        $redisRoom = Redis('FantasyRoom');

        $staticRoomInfo = Static_CrossData::getFantasyRoomInfo($roomId);

        //获取和房间相关的有效期
        $expireSeconds = M("User_FantasyRoom")->getRoomExpireTime($staticRoomInfo['stake_end_time']);

        // 球员选择比率修改
        foreach($members as $memberId) {
            if(!in_array($memberId, $beforeMembers)) {
                //获取房间球员列表指定球员分数
                $roomMemberId = $redisRoom->getRoomMemberScoreByMemberId($roomId, $memberId);
                if(empty($roomMemberId)) {
                    $roomMemberId = $redisRoom->getNewRoomMemberId();
                    $roomMemberInfo = array(
                        'id'        => $roomMemberId,
                        'room_id'   => $roomId,
                        'member_id' => $memberId,
                        'num'       => $num,
                    );

                    //设置范特西房间球员信息
                    $redisRoom->setRoomMemberInfo($roomMemberId, $roomMemberInfo, $expireSeconds);
                }
                else {
                    //计数房间球员
                    $redisRoom->hIncrByRoomMemberInfo($roomMemberId, array('num' => $num));
                }

                //添加房间球员列表
                $redisRoom->addRoomMemberList($roomId, $memberId, $roomMemberId, $expireSeconds);
            }
        }
        foreach($beforeMembers as $memberId) {
            if(!in_array($memberId, $members)) {
                //获取房间球员列表指定球员分数
                $roomMemberId = $redisRoom->getRoomMemberScoreByMemberId($roomId, $memberId);

                //计数房间球员
                $redisRoom->hIncrByRoomMemberInfo($roomMemberId, array('num' => -$num));
            }
        }
    }

    /**
     * @desc 单挑房已存阵容
     * @param $templateId
     * @param $teamIndexId
     * @return array
     * @throws Exception
     */
    function getPkTeamIndexList($templateId, $teamIndexId) {
        $templateInfo = Static_CrossData::getFantasyRoomPkTemplate($templateId);
        $memberNum = Model_User_FantasyRoom::$roomTypeNum[$templateInfo['num_type']];
        $teamLimit = Model_User_FantasyRoom::$teamLimit[$memberNum];
        $maxSalary = $teamLimit['salary_cap'];
        $result = array(
            'max_salary' => $maxSalary,
            'list' => $this->getIndexListByTeamIndex($teamIndexId),
        );
        return $result;
    }

    /**
     * 通过比赛索引id获取已存阵容列表
     * @param $teamIndexId
     * @return array
     */
    public function getIndexListByTeamIndex($teamIndexId) {
        $result = array();
        //获取玩家阵容列表
        $list =$this->redis->getPlayerTeamIndexList($this->bigServerId, $this->uid, $teamIndexId);

        foreach($list as $teamId) {
            //获取玩家队伍信息
            $teamInfo = $this->redis->getPlayerTeamInfo($teamId);

            $result[] = array(
                'formation' => $teamInfo['formation'],
                'salary'    => $teamInfo['salary'],
                'score'     => tt_get_match_score($teamInfo['score']),
                'num'       => $teamInfo['num']
            );
        }
        return $result;
    }

    /**
     * @desc 通过索引id获取已存阵容
     * @param $teamIndexId
     * @return array
     * @throws Exception
     */
    public function getTeamListByTeamIndexId($teamIndexId) {
        //通过索引id获取比赛和房间类型
        $staticTeamIndexInfo = Static_CrossData::getFantasyRoomTeamIndexInfo($teamIndexId);
        if(empty($staticTeamIndexInfo) || empty($staticTeamIndexInfo['num'])) {
            $staticTeamIndexInfo['num'] = 5;
        }
        $teamLimit = Model_User_FantasyRoom::$teamLimit[$staticTeamIndexInfo['num']];
        $maxSalary = $teamLimit['salary_cap'];
        $result = array(
            'max_salary' => $maxSalary,
            'list'       => $this->getIndexListByTeamIndex($teamIndexId),
        );
        return $result;
    }

    /**
     * @desc 已存阵容列表
     * @param $roomId
     * @return array
     * @throws Exception
     */
    public function getIndexList($roomId) {
        $room = Static_CrossData::getFantasyRoomInfo($roomId);
        if(empty($room)){
            E(Constant_Status::FANTASY_ROOM_NOT_EXISTS);
        }
        $memberNum = Model_User_FantasyRoom::$roomTypeNum[$room['num_type']];
        $teamLimit = Model_User_FantasyRoom::$teamLimit[$memberNum];
        $maxSalary = $teamLimit['salary_cap'];
        $teamIndexId = $room['team_index_id'];
        $result = array(
            'max_salary' => $maxSalary,
            'list'       => $this->getIndexListByTeamIndex($teamIndexId),
        );
        return $result;
    }

    /**
     * @desc 根据队伍ID获取已存阵容列表
     * @param $teamId
     * @param int $recommend
     * @return array
     * @throws Exception
     */
    public function getTeamIndexList($teamId, $recommend = 0) {
        //获取玩家阵容参与房间列表(倒序)
        $roomIds = $this->redis->getRevPlayerRoomListByTeamId($this->bigServerId, $this->uid, $teamId, 0, 0);


        $roomId = current($roomIds);
        if($recommend) {
            $result = $this->getRecommendIndexList($roomId);
        }
        else {
            $result = $this->getIndexList($roomId);
        }
        return $result;
    }

    /**
     * @desc 已存阵容列表
     * @param $roomId
     * @return array
     * @throws Exception
     */
    public function getRecommendIndexList($roomId) {
        $room        = Static_CrossData::getFantasyRoomInfo($roomId);
        $memberNum   = Model_User_FantasyRoom::$roomTypeNum[$room['num_type']];
        $teamLimit   = Model_User_FantasyRoom::$teamLimit[$memberNum];
        $maxSalary   = $teamLimit['salary_cap'];
        $teamIndexId = $room['team_index_id'];

        //获取推荐球队列表
        $list = $this->redis->getPlayerRecommendTeamIndexList($this->bigServerId, $this->uid, $teamIndexId);

        $result = array(
            'max_salary' => $maxSalary,
            'list'       => array(),
        );

        foreach($list as $teamId) {
            //获取玩家推荐阵容信息
            $teamInfo = $this->redis->getPlayerRecommendTeamInfo($teamId);

            $result['list'][] = array(
                'formation' => $teamInfo['formation'],
                'salary'    => $teamInfo['salary'],
                'score'     => tt_get_match_score($teamInfo['score']),
            );
        }

        return $result;
    }

    /**
     * @desc 根据房间ID以及阵容ID
     * 获取当前阵容中球员数据详情
     * 未开赛|直播中
     * @param $teamId
     * @param $roomId
     * @param array $formation
     * @return array
     * @throws Exception
     */
    public function getPlayerTeamData($teamId, $roomId, $formation = array()){
        /** @var Model_User_FantasyRoom $roomMdl */
        $roomMdl = M("User_FantasyRoom");

        /** @var Model_Redis_FantasyRoom $redisRoom */
        $redisRoom = Redis('FantasyRoom');

        /** @var Model_Redis_FantasyMemberMatch $redisMemberMatch */
        $redisMemberMatch = Redis('FantasyMemberMatch');

        /** @var Model_Redis_FantasyPlayerMatch $redisPlayerMatch */
        $redisPlayerMatch = Redis('FantasyPlayerMatch');

        $room = Static_CrossData::getFantasyRoomInfo($roomId);
        if (empty($room)){
            E(Constant_Status::FANTASY_ROOM_NOT_EXISTS);
        }

        //不是本服要显示的房间
        if(!tt_is_force_source_room($this->serverId, $room['force_source'])){
            E(Constant_Status::FANTASY_ROOM_NOT_EXISTS);
        }

        $matchCount = 0;
        if(empty($formation)){
            //获取玩家阵容所在房间id的分数
            $matchCount = $this->redis->getPlayerTeamRoomIdScore($this->bigServerId, $this->uid, $teamId, $roomId);
            if(empty($matchCount)){
                E(Constant_Status::FANTASY_TEAM_NOT_EXISTS);
            }

            //获取玩家队伍信息
            $playerTeam = $this->redis->getPlayerTeamInfo($teamId);
            if(empty($playerTeam)) {
                E(Constant_Status::FANTASY_TEAM_NOT_EXISTS);
            }
            //阵容球员列表
            $formation = explode(',',$playerTeam['formation']);
        }
        $now = tt_time();
        $memberList = array();

        //已投注数
        $memberList['match_count'] = $matchCount;
        $memberList['member_list'] = array();

        //获取范特西房间信息
        $roomInfo = $redisRoom->getFantasyRoomInfo($roomId);

        //总工资
        $salaryTotal = 0;
        $memberCount = Model_User_FantasyRoom::$roomTypeNum[$room["num_type"]];
        $teamLimit = Model_User_FantasyRoom::$teamLimit[$memberCount];
        $salaryCap = $teamLimit['salary_cap'];
        //阵容平均分总和
        $formationScores = 0;
        //阵容当前积分总和
        $formationCurrentScores = 0;

        $staticMatchLiveList = array();

        //获取球员真实比赛列表
        $matchMemberList = $redisMemberMatch->getMemberMatchList($room['team_index_id'], $formation);
        $memberSalaries = $redisRoom->getMemberSalaries($room['team_index_id'], $formation);
        foreach($room['match_ids'] as $matchId) {
            $matchInfo = Static_CrossData::getFantasyMatchInfo($matchId);
            $staticMatchLiveList[$matchId] = $matchInfo;
        }

        $season = tt_season();

        $memberMatchList = $redisMemberMatch->getMemberMatchList($room['team_index_id'], $formation);
        $fantasyMemberMatchList = M('User_FantasyPlayerMatch')->getFantasyMemberMatchList($memberMatchList, [
            'member_id', 'score', 'period', 'remain_minute', 'remain_second', 'salary', 'points', 'rebounds', 'assists',
            'steals', 'blocks', 'tournovers', 'threepoints', 'init_court', 'court', 'fga', 'fgm', 'fta', 'ftm', 'oreb',
            'dreb'
        ]);
        foreach($formation as $memberId){
            $matchId = $matchMemberList[$memberId];
            $member = Static_CrossData::getFantasyMemberExtraInfo($memberId);
            $member['match_time'] = $staticMatchLiveList[$matchId]['start_time'];
            $member['match_id'] = $matchId;
            $member['transform_match_id'] = 0;
            $member['match_state'] = $staticMatchLiveList[$matchId]['state'];
            $member['salary'] = $memberSalaries[$memberId];
            $salaryTotal += $member['salary'];
            $formationScores += $member['score'];
            $member['host_id'] = $staticMatchLiveList[$matchId]['host_id'];
            $member['guest_id'] = $staticMatchLiveList[$matchId]['guest_id'];
            $member['news_flag'] = false;
            //未开赛(需要检查标记球员新闻小红点)
            if($member['match_time'] > $now){
                //memcache 缓存球员最近10场比赛得分
                $member['last_ten_scores'] = Static_CrossData::getFantasyMemberLastTenMatchs($memberId, $season);
                $member['match_start'] = false;
                $member['is_locked'] = false;
                $formationCurrentScores += 0;
            }else{
                //已开赛,获取直播数据
                $member['match_start'] = true;
                $memberMatchInfo = $fantasyMemberMatchList[$memberId];

                $member['match_info'] = $memberMatchInfo;
                $member['selected'] = 0;
                $member['is_locked'] = $now >= $member['match_time'];
                $formationCurrentScores += $memberMatchInfo['score'];
                //直播中
                if($staticMatchLiveList[$matchId]['state'] >= 2){
                    //球员被选择率
                    $memberSelected = $roomMdl->getMemberSelectedProb($roomId, $memberId, $roomInfo['num']);
                    if($memberSelected > 0){
                        $member['selected'] = $memberSelected;
                    }
                }
            }
            $member['match_live'] = $staticMatchLiveList[$member['match_id']];
            $memberList['member_list'][] = $member;
        }
        $leftSalary = $salaryCap - $salaryTotal;

        //阵容剩余工资
        $memberList['left_salary'] = $leftSalary;
        //球员剩余时间(直播中使用)

        $memberList['left_seconds'] = 0;
        if(!$redisRoom->getRoomFinishListScore($roomId)) {
            $memberList['left_seconds'] = $this->getRoomTeamLeftSeconds($room['team_index_id'],$formation,$now);
        }

        //房间截止下注时间(未开赛使用)
        $memberList['room_stake_end_time'] = $room['stake_end_time'];
        //阵容平均分(未开赛使用)
        $memberList['formation_avg_score'] = tt_get_match_score($formationScores);
        //阵容当前积分(直播中|已完赛)
        $memberList['formation_current_score'] = tt_get_match_score($formationCurrentScores);
        //房间类型
        $memberList['room_type'] = $room['type'];
        $memberList['room_name'] = $room['name'];
        $memberList['is_quit'] = true;

        //房间第一场比赛信息
        $firMatchInfo = current($staticMatchLiveList);
        $memberList['match_info'] = array(
            'match_id'    => $firMatchInfo['id'],
            'host_id'     => $firMatchInfo['host_id'],
            'guest_id'    => $firMatchInfo['guest_id'],
            'match_start' => $now >= $firMatchInfo['start_time']
        );

        //获取最后更新阵容时间
        $lastUpdateTime = 0;
        $matchList = $redisPlayerMatch->getPlayerMatchTeamRoomList($this->bigServerId, $this->uid, $roomId, $teamId,  0, 0);

        foreach($matchList as $matchId) {
            $playerMatchInfo = $redisPlayerMatch->getPlayerMatchInfo($matchId, ['update_time']);

            if ((!empty($playerMatchInfo['update_time']) && empty($lastUpdateTime)) || $playerMatchInfo['update_time'] > $lastUpdateTime){
                $lastUpdateTime = $playerMatchInfo['update_time'];
            }
        }
        $memberList['last_update_time'] = $lastUpdateTime;

        return $memberList;
    }

    /**
     * @desc 获取房间中某个阵容球员所剩时间总和
     * @param $teamIndexId
     * @param $formation
     * @param $now
     * @return float|int
     * @throws Exception
     */
    public function getRoomTeamLeftSeconds($teamIndexId,$formation,$now){
        /** @var Model_Redis_FantasyMemberMatch $redisMemberMatch */
        $redisMemberMatch = Redis('FantasyMemberMatch');

        //秒数
        $leftSeconds = 0;
        $totalSeconds = 48*60;

        //获取球员真实比赛列表
        $memberMatchList = $redisMemberMatch->getMemberMatchList($teamIndexId, $formation);
        foreach ($formation as $memberId) {
            //原 Static_Data::getRoomMemberInfo
            //比赛未开始，获取球员详情; 比赛开始：获取球员及得分详情
            $roomMember = Static_CrossData::getFantasyMemberExtraInfo($memberId);

            if(!isset($memberMatchList[$memberId])) {
                continue;
            }

            $roomMember['match_id'] = $memberMatchList[$memberId];
            $matchInfo = Static_CrossData::getFantasyMatchInfo($roomMember['match_id']);
            $roomMember['match_time'] = $matchInfo['start_time'];

            //未开赛
            if ($roomMember['match_time'] > $now) {
                $leftSeconds += $totalSeconds;
            } else {
                //秒数
                if ($matchInfo['state'] != 3){
                    $leftSeconds += tt_get_nba_left_seconds($matchInfo['period'], $matchInfo['remain_minute'], $matchInfo['remain_second']);
                }
            }
        }

        return $leftSeconds;
    }

    /**
     * @desc 获取奖励数量
     * @return int
     */
    public function getRewardNum() {
        /** @var Model_Redis_FantasyRoom $redisRoom */
        $redisRoom = Redis('FantasyRoom');

        /** @var Model_Redis_FantasyPlayerMatch $redisPlayerMatch */
        $redisPlayerMatch = Redis('FantasyPlayerMatch');

        $count = 0;
        $teamList = $this->redis->getPlayerTeamList($this->bigServerId, $this->uid, 0, -1);

        foreach($teamList as $teamId) {
            $roomScores = $this->redis->getRevPlayerRoomListByTeamId($this->bigServerId, $this->uid, $teamId, 0, -1, true);

            foreach($roomScores as $roomId => $num) {
                $num = (int)$num;
                if(empty($num)) {
                    continue;
                }

                //未开赛的房间,不显示
                $roomScore = $redisRoom->getRoomFinishListScore($roomId);
                if(empty($roomScore)) {
                    continue;
                }

                $matchList = $redisPlayerMatch->getPlayerMatchTeamRoomList($this->bigServerId, $this->uid, $roomId, $teamId,  0, 0);

                foreach($matchList as $matchId) {
                    $playerMatchInfo = $redisPlayerMatch->getPlayerMatchInfo($matchId, ['rank', 'reward_time', 'reward']);

                    $roomInfo = $redisRoom->getFantasyRoomInfo($roomId, ['door_rank']);

                    if(isset($playerMatchInfo['rank']) && $playerMatchInfo['rank'] > $roomInfo['door_rank']) {
                        continue;
                    }

                    if(isset($playerMatchInfo['reward_time']) && $playerMatchInfo['reward_time']) {
                        continue;
                    }

                    //奖励不为空
                    $rewardInfo = isset($playerMatchInfo['reward']) && $playerMatchInfo['reward'] ? json_decode($playerMatchInfo['reward'], true) : array();
                    if(empty($rewardInfo) || empty($rewardInfo['total'])){
                        continue;
                    }
                    // 奖励数量 > 0
                    $rewardNum = array_sum($rewardInfo['total']);

                    if($rewardNum <= 0) {
                        continue;
                    }


                    $count++;
                }
            }
        }
        return $count;
    }

    /**
     * 领奖中心-竞猜列表
     * @param $pageCount
     * @param $lastIndex
     * @param $lastRewardMatchType
     * @param $lastId
     * @return array
     * @throws Exception
     */
    public function getRewardList($pageCount, $lastIndex, $lastRewardMatchType, $lastId) {
        /** @var Model_Redis_FantasyRoom $redisRoom */
        $redisRoom = Redis('FantasyRoom');

        /** @var Model_Redis_FantasyPlayerMatch $redisPlayerMatch */
        $redisPlayerMatch = Redis('FantasyPlayerMatch');

        //获取玩家房间奖励数量
        $rewardCount = Redis('PlayerFantasy')->getPlayerRoomRewardTotal($this->bigServerId, $this->uid);

        $expireTime = tt_time() - (Model_User_FantasyRoom::DELAY_EXPIRE_TIME + 1) * 86400;
        $decode = false;
        if($rewardCount && $rewardCount > 0) {
            $startIndex = empty($lastIndex) ? 0 : $lastIndex + 1;

            $newLastIndex = $startIndex + $pageCount - 1;
            $list = Redis('PlayerFantasy')->getPlayerRoomRewardList($this->bigServerId, $this->uid, $startIndex, $newLastIndex + 1);// 多取一个，判断是否有下一页

            if($list){
                $decode = true;
            }
        }
        else {
            $newLastIndex = $pageCount - 1;
            $dataList = array();
            $expireTeamList = [];

            $teamList = $this->redis->getPlayerTeamList($this->bigServerId, $this->uid, 0, -1);

            foreach($teamList as $teamId) {
                $roomScores = $this->redis->getRevPlayerRoomListByTeamId($this->bigServerId, $this->uid, $teamId, 0, -1, true);

                foreach($roomScores as $roomId => $num) {
                    $num = (int)$num;
                    if(empty($num)) {
                        continue;
                    }

                    //未完成的房间,不显示
                    $roomScore = $redisRoom->getRoomFinishListScore($roomId);
                    if(empty($roomScore)) {
                        continue;
                    }

                    $staticRoomInfo = Static_CrossData::getFantasyRoomInfo($roomId);
                    if(empty($staticRoomInfo)){
                        continue;
                    }

                    //不是本服要显示的房间
                    if(!tt_is_force_source_room($this->serverId, $staticRoomInfo['force_source'])){
                        continue;
                    }

                    $expireSeconds =  M("User_FantasyRoom")->getRoomExpireTime($staticRoomInfo['stake_end_time']);

                    $roomInfo = $redisRoom->getFantasyRoomInfo($roomId, ['door_rank']);

                    if($staticRoomInfo['is_same_rank']) {
                        $end = 0;
                        $multiple = $redisPlayerMatch->countPlayerMatchTeamRoom($this->bigServerId, $this->uid, $roomId, $teamId);
                    }
                    else {
                        $end = -1;
                        $multiple = 1;
                    }

                    $minRank = 0;
                    $rewardTime = 0;
                    $playerMatchInfo = $viewReward = array();

                    $matchList = $redisPlayerMatch->getPlayerMatchTeamRoomList($this->bigServerId, $this->uid, $roomId, $teamId, 0, $end);

                    foreach($matchList as $matchId) {
                        $playerMatchInfo = $redisPlayerMatch->getPlayerMatchInfo($matchId, ['rank', 'reward_time', 'reward', 'score']);

                        if(empty($minRank) || $playerMatchInfo['rank'] < $minRank) {
                            $minRank = $playerMatchInfo['rank'];
                        }

                        if(empty($rewardTime) && isset($playerMatchInfo['reward_time']) && $playerMatchInfo['reward_time']) {
                            $rewardTime = $playerMatchInfo['reward_time'];
                        }

                        if ($playerMatchInfo['reward_time'] < $expireTime) {
                            $expireTeamList[$teamId] = $teamId;
                            continue;
                        }

                        if($playerMatchInfo['rank'] > $roomInfo['door_rank']) {
                            continue;
                        }
                        //奖励合并
                        tt_view_total_reward($viewReward, $playerMatchInfo['reward'], $multiple);
                    }

                    if(empty($viewReward)) {
                        continue;
                    }

                    $viewReward = $viewReward ? array_values($viewReward) : [];

                    $dataList[$rewardTime][] = array(
                        'date_time'         => strtotime(date('Y-m-d', $rewardTime)),
                        'reward_match_type' => 1, // 一定得含此值
                        'id'                => $staticRoomInfo["id"], // 一定得含此值
                        'room_id'           => $roomId,
                        'team_id'           => $teamId,
                        'room_info'         => $staticRoomInfo,
                        'num'               => $num,
                        'rank'              => $minRank,
                        'score'             => tt_get_match_score($playerMatchInfo['score']),
                        'reward_time'       => $rewardTime,
                        'reward_list'       => $viewReward,
                        'reward_end_time'   => $expireSeconds,
                    );
                }
            }

            foreach ($expireTeamList as $teamId) {
                $this->redis->remPlayerTeamList($this->bigServerId, $this->uid, $teamId);
            }

            $list = array();
            krsort($dataList);
            $count = $index = 0;

            foreach($dataList as $arrList) {
                foreach($arrList as $info) {
                    Redis('PlayerFantasy')->addPlayerRoomRewardList($this->bigServerId, $this->uid, $index, json_encode($info), 86400);

                    ++$index;
                    if($count <= $pageCount) {
                        $list[] = $info;
                        ++$count; // 多取一个
                    }
                }
            }
        }

        $pageList = array();
        $newLastRewardMatchType = 0;
        $newLastId = 0;
        $isLastPage = count($list) <= $pageCount;
        $count = 0;

        foreach($list as $info) {
            ++$count;
            if ($count > $pageCount) {
                break;
            }
            if($decode) {
                $info = json_decode($info, true);
            }
            $dateTime = $info['date_time'];
            unset($info['date_time']);
            $pageList[$dateTime]['date_time'] = $dateTime;
            $pageList[$dateTime]['list'][] = $info;
            $newLastRewardMatchType = $info["reward_match_type"];
            $newLastId = $info["reward_match_type"] == 1 ? $info["id"] . "|" . $info["team_id"] : $info["id"];
        }


        if($pageList){
            $pageList = array_values($pageList);
        }

        $result = array(
            'list'                   => $pageList,
            'is_last_page'           => (int)$isLastPage,
            'last_index'             => $newLastIndex,
            'last_reward_match_type' => $newLastRewardMatchType,
            'last_id'                => $newLastId,
            'has_reward'             => 1,
        );


        //更新查看直播时间
        Redis('Flag')->setPlayerFlagTime($this->uid, ['fantasy_view_reward_time' => tt_time()], $this->playerExpireTime);

        return $result;
    }

    /**
     * @param $lastIndex
     * @param $lastRewardMatchType
     * @param $lastId
     * @return int
     * @throws Exception
     */
    private function _posStartRewardList($lastIndex, $lastRewardMatchType, $lastId) {
        $result = $lastIndex;
        if ($lastIndex > 0) {
            $list = Redis('PlayerFantasy')->getPlayerRoomRewardList($this->bigServerId, $this->uid, $result, $result);// 判断当前是否变动

            if (!empty($list[0])) {
                $info = json_decode($list[0], true);
                if ($lastRewardMatchType == 1) { // 房间
                    list($id, $teamId) = explode("|", $lastId);
                    if ($info["reward_match_type"] != $lastRewardMatchType || $info["id"] != $id || $teamId != $info["team_id"]) {
                        while (true) {
                            $flag = $this->_loopPosRewardList($result, $result + 1, $lastRewardMatchType, $id, $teamId);
                            if ($flag) {
                                break;
                            }
                        }
                    }
                }
                else {  // 其它
                    $id = $lastId;
                    if ($info["reward_match_type"] != $lastRewardMatchType || $info["id"] != $id) {
                        while (true) {
                            $flag = $this->_loopPosRewardList($result, $result + 1, $lastRewardMatchType, $id);
                            if ($flag) {
                                break;
                            }
                        }
                    }
                }
                ++$result;
            }
            else {
                E(Constant_Status::PARAM_ERROR);
            }
        }

        return $result;
    }

    /**
     * @param $posIndex
     * @param $from
     * @param $lastRewardMatchType
     * @param $id
     * @param int $teamId
     * @return bool
     * @throws Exception
     */
    private function _loopPosRewardList(&$posIndex, $from, $lastRewardMatchType, $id, $teamId = 0) {
        $result = false;

        $list = array();

        if ($lastRewardMatchType == 1){
            $list = Redis('PlayerFantasy')->getPlayerRoomRewardList($this->bigServerId, $this->uid, $from, $from + 19);
        }

        if (empty($list)) {
            E(Constant_Status::PARAM_ERROR);
        }
        foreach ($list as $v) {
            ++$posIndex;
            $info = json_decode($v, true);
            if ($lastRewardMatchType == $info["reward_match_type"]) {
                if ($lastRewardMatchType == 1) { // 房间
                    if ($info["id"] == $id && $teamId == $info["team_id"]) {
                        $result = true;
                        break;
                    }
                }
                else {
                    if ($info["id"] == $id) {
                        $result = true;
                        break;
                    }
                }
            }
        }
        return $result;
    }

    /**
     * 创建已存阵容(只布阵,不下注房间)
     * @param $roomId
     * @param $teamInfo
     * @return array
     * @throws Exception
     */
    public function onlyTeam($roomId, $teamInfo) {
        $this->addLock();

        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_FANTASY)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $now = tt_time();
        $staticRoom = Static_CrossData::getFantasyRoomInfo($roomId);
        //查无此房间
        if(!$staticRoom){
            E(Constant_Status::FANTASY_ROOM_NOT_EXISTS);
        }

        //不是本服要显示的房间
        if(!tt_is_force_source_room($this->serverId, $staticRoom['force_source'])){
            E(Constant_Status::FANTASY_ROOM_NOT_EXISTS);
        }

        //添加阵容
        $addTeamResult = $this->addTeam($roomId, $teamInfo, $staticRoom);

        list($teamId) = $addTeamResult;
        $this->addTeamNum($teamId, 0, $now, $staticRoom['team_index_id']);

        return [
            'team_id' => $teamId,
        ];
    }
}

