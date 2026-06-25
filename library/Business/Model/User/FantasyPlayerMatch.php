<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Room.php
 * 摘    要: 范特西逻辑层
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/11/10
 */

class Model_User_FantasyPlayerMatch extends Model_User_Base {

    /** @var Model_Redis_FantasyPlayerMatch $redis */
    private $redis;

    private $bigServerId = 0;

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('FantasyPlayerMatch');
        $this->bigServerId = C('APP_INFO.server_id');
    }

    /**
     * @desc 获取当前玩家参与某个房间总次数
     * @param $roomId
     * @param $bigServerId
     * @param $playerId
     * @return array
     */
    public function getPlayerJoinRoomNum($roomId, $bigServerId, $playerId){
        $serverPlayerId = tt_server_player($bigServerId, $playerId);
        $num = $this->redis->getRoomMatchScoreByPlayerId($roomId, $serverPlayerId);

        $extraNum = $this->redis->getRoomExtraMatchScoreByPlayerId($roomId, $serverPlayerId);

        return array($num + $extraNum, $num, $extraNum);
    }

    /**
     * 新增玩家参与比赛信息
     * @param $roomId
     * @param $matchNum
     * @param $teamInfo
     * @param $isQuick
     * @param bool $isQuickRoom 是否通过快速加入房间
     * @param bool $isSny 是否异步
     * @param array $staticRoom 房间信息(支持后建房间)
     * check:房间是否有效|房间是否开放|人数已满（房间 && 个人）|玩家门票是否足够|布阵信息(是否需要新建)
     * @return array|int
     * @throws Exception
     */
    public function createNewMatch($roomId,$matchNum,$teamInfo,$isQuick,$isQuickRoom = false, $isSny = true, $staticRoom = array()){
        $this->addLock();

        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_FANTASY)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        /** @var Model_User_FantasyRoom $roomMdl */
        $roomMdl = M("User_FantasyRoom");

        /** @var Model_Redis_FantasyRoom $redisRoom */
        $redisRoom = Redis('FantasyRoom');

        $now = tt_time();
        if (empty($staticRoom)) {
            $staticRoom = Static_CrossData::getFantasyRoomInfo($roomId);
        }
        //查无此房间
        if(!$staticRoom){
            E(Constant_Status::FANTASY_ROOM_NOT_EXISTS);
        }

        //不是本服要显示的房间
        if(!tt_is_force_source_room($this->serverId, $staticRoom['force_source'])){
            E(Constant_Status::FANTASY_ROOM_NOT_EXISTS);
        }

        /** @var Model_User_FantasyPlayerTeam $playerTeamMdl */
        $playerTeamMdl = M("User_FantasyPlayerTeam");

        //添加阵容
        $addTeamResult = $playerTeamMdl->addTeam($roomId, $teamInfo, $staticRoom);

        list($teamId) = $addTeamResult;
        $result = $this->createNewMatchNoLock($roomId, $matchNum, $teamInfo, $teamId, $now, $isQuick, $isQuickRoom, $isSny, $staticRoom);

        $this->updateTeamNum($teamId, $teamInfo, array($roomId => $matchNum), array($roomId => $staticRoom), $now);

        //设置跨服玩家信息
        $redisRoom->setPlayerInfo($this->bigServerId, $this->uid, $roomMdl->getPlayerInfo($this->uid), Model_User_FantasyRoom::PLAYER_INFO_EXPIRE_TIME);

        //扣除玩家游戏币
        $exchangeResult = M('User_Player')->exchange($result["consume_resource"]);

        $result['exchange'] = $exchangeResult;

        return $result;
    }

    /**
     * @param $roomId
     * @param $matchNum
     * @param $teamInfo
     * @param $teamId
     * @param $now
     * @param $isQuick
     * @param bool $isQuickRoom
     * @param bool $isSny
     * @param array $staticRoom
     * @return array|int
     * @throws Exception
     */
    public function createNewMatchNoLock($roomId,$matchNum,$teamInfo,$teamId,$now,$isQuick,$isQuickRoom = false, $isSny = true, $staticRoom = array()){
        /** @var Model_User_FantasyRoom $roomMdl */
        $roomMdl = M("User_FantasyRoom");


        /** @var Model_Redis_FantasyRoom $redisRoom */
        $redisRoom = Redis('FantasyRoom');

        if (empty($staticRoom)) {
            $staticRoom = Static_CrossData::getFantasyRoomInfo($roomId);
        }

        //房间已关闭
        if(!$staticRoom['state'] || (isset($staticRoom['is_lock']) && $staticRoom['is_lock'])){
            E(Constant_Status::FANTASY_ROOM_CLOSED);
        }
        //机器人房间普通玩家不能下注
        if(tt_is_robot_room($staticRoom['type'])){
            E(Constant_Status::FANTASY_ROOM_CREATE_MATCH_FAIL);
        }

        //房间开放时间
        $startTime = $staticRoom['start_time'];
        //允许下注时间
        $stakeTime = $staticRoom['stake_time'];
        $stakeEndTime = $staticRoom['stake_end_time'];
        //房间未开放或已截止
        if($now < $startTime ||  $now > $stakeEndTime){
            E(Constant_Status::FANTASY_ROOM_OUT_OF_DATE);
        }

        if(tt_is_room_live_time($staticRoom , $now)){
            E(Constant_Status::FANTASY_ROOM_OUT_OF_DATE);
        }

        //房间未到下注时间
        if($now < $stakeTime){
            E(Constant_Status::FANTASY_ROOM_OUT_OF_DATE);
        }

        //判断是否有相同球员
        $tmpMemberList = array();
        foreach($teamInfo as $pos => $mid) {
            if(isset($tmpMemberList[$mid])) {
                E(Constant_Status::FANTASY_TEAM_MEMBER_REPEATED);
            }
            $tmpMemberList[$mid] = $mid;
        }

        //房间是否已达人数上限
        $gameRoom = $roomMdl->getFantasyRoomFormatInfo($roomId);

        if($gameRoom['num'] >= $staticRoom['max_num']) {
            E(Constant_Status::FANTASY_ROOM_FULL_OF_PLAYERS);
        }

        if($gameRoom['num'] + $matchNum > $staticRoom['max_num']) {
            E(Constant_Status::FANTASY_ROOM_SOON_FULL_OF);
        }

        $serverPlayerId = tt_server_player($this->bigServerId, $this->uid);
        //获取当前玩家参与某个房间总次数
        $matchCount = $this->redis->getRoomMatchScoreByPlayerId($roomId, $serverPlayerId);

        $extraMatchNum = 0;
        //超过单个玩家最大下注数量
        if ($matchCount + $matchNum > $staticRoom['player_max_num']) {
            if(empty($staticRoom['player_extra_num'])) {
                E(Constant_Status::FANTASY_ROOM_OUT_OF_PLAYER_TOP);
            }

            //额外下注上限判断
            $extraMatchCount = $this->redis->getRoomExtraMatchScoreByPlayerId($roomId, $serverPlayerId);

            $extraMatchNum = $matchCount + $matchNum - $staticRoom['player_max_num'];
            if($extraMatchCount + $extraMatchNum > $staticRoom['player_extra_num']) {
                E(Constant_Status::FANTASY_ROOM_OUT_OF_PLAYER_TOP);
            }

            $matchNum = $staticRoom['player_max_num'] - $matchCount;
        }

        //待消耗道具|点券 总数
        $consumeNum = $staticRoom['ticket_num'] * ($matchNum + $extraMatchNum);

        //加锁
        $lockKey = tt_create_rkey(array('LOCK:ROOM', $roomId));
        $lockRes = CrossRedis()->addLock($lockKey, 2);
        if (!$lockRes){
            E(Constant_Status::PLAYER_LOCKED);
        }

        $consumeResource = array();

        //道具抵扣
        if ($staticRoom["ticket_type"] == Constant_Param::AWARD_TYPE_ITEM) { // 道具
            if (empty($staticRoom["ticket_item_id"])){
                E(Constant_Status::CONFIG_ERROR);
            }
            $costItemId = $staticRoom["ticket_item_id"];
            $hasItemNum = M('User_PlayerBag')->getItemNum($costItemId);
            //道具不足，需要抵扣钻石
            if ($hasItemNum < $consumeNum){
                //道具不足时,需要抵扣钻石数量
                $itemDiamondNum = intval($consumeNum - $hasItemNum);

                //扣除已有道具
                tt_cost_to_exchange(array(array($staticRoom['ticket_type'] , $staticRoom['ticket_item_id'] ,$hasItemNum)), $consumeResource);

                //扣除钻石
                tt_cost_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_DIAMOND , 0 ,$itemDiamondNum)), $consumeResource);
            }else{
                tt_cost_to_exchange(array(array($staticRoom['ticket_type'] , $staticRoom['ticket_item_id'] , $consumeNum)), $consumeResource);
            }
        }else{//资源
            tt_cost_to_exchange(array(array($staticRoom['ticket_type'] , 0 , $consumeNum)), $consumeResource);
        }

        if($extraMatchNum) {
            tt_reward_to_exchange(array(array(100, Constant_Param::ITEM_ID_STAKE_EXTRA, -$extraMatchNum)), $consumeResource);
        }

        //新增玩家比赛信息
        $batchId = $this->redis->getPlayerMatchBatchId();

        $playerMatch = array();
        $this->createPlayerMatch($roomId, $teamId, $matchNum, $extraMatchNum, $staticRoom, $batchId , $isSny, $playerMatch);

        //投注
        $traceArgs = array($isQuick, $teamId, (int)$isQuickRoom);
        if($matchNum) {
            //M('Common_Tracer')->trace(Model_Common_Tracer::joinMatchType, $this->uid, $matchNum, $roomId, $traceArgs);
        }

        if($extraMatchNum) {
            //M('Common_Tracer')->trace(Model_Common_Tracer::joinExtraMatchType, $this->uid, $extraMatchNum, $roomId, $traceArgs);
        }

        $matchNum += $extraMatchNum;
        //增加房间参与数量
        $redisRoom->hIncrByFantasyRoomInfo($roomId, array('ticket_num' => $consumeNum, 'num' => $matchNum));

        //房间人数已满
        if($gameRoom['num'] + $matchNum >= $staticRoom['max_num']) {
            //触发更新快速下注房间ID
            $roomMdl->triggerUpdateQuickRoom();

            //满房则降低排序
            $score = tt_room_add_score($staticRoom['stake_end_time'], $staticRoom['sort'], $staticRoom['type'], $staticRoom['ticket_num'], $staticRoom['max_num'], false, true);
            $redisRoom->addRoomList($roomId, $score);
        }

        //下注玩家列表,用来给玩家推动消息
        $mod = $this->uid % Model_User_FantasyRoom::PLAYER_MOD_NUMBER;
        $date = date('Ymd', $staticRoom['stake_end_time']);
        $this->redis->addDayJoinPlayerList($roomId, $serverPlayerId, $date, $mod, $staticRoom['stake_end_time'] + 86400 - $now);

        //删除快速下注玩家
        $this->redis->remQuickMatchList($serverPlayerId);
        //未投注玩家列表
        $this->redis->remUnCreateMatchList($serverPlayerId);

        $result = array(
            'create_match_num'       => $matchNum,
            'team_id'                => $teamId,
            'player_total_match_num' => $matchCount + $matchNum,
            'total_match_num'        => $gameRoom['num'] + $matchNum,
            "consume_resource"       => $consumeResource,
            'batch_id'               => $batchId,
        );
        if (!empty($playerMatch)) {
            $result["player_match"] = $playerMatch;
        }
        return $result;
    }

    /**
     * @desc 新增玩家下注记录
     * @param $roomId
     * @param $teamId
     * @param $matchNum
     * @param $extraMatchNum
     * @param $staticRoom
     * @param $batchId
     * @param bool $isSny
     * @param $playerMatch
     * @return mixed
     */
    private function createPlayerMatch($roomId, $teamId, $matchNum, $extraMatchNum, $staticRoom, $batchId, $isSny, &$playerMatch){
        /** @var Model_Redis_FantasyPlayerTeam $redisPlayerTeam */
        $redisPlayerTeam = Redis('FantasyPlayerTeam');

        //获取和房间相关的有效期
        $expireSeconds = M("User_FantasyRoom")->getRoomExpireTime($staticRoom['stake_end_time']);

        $now = tt_time();
        $score = tt_rank_decimal($now, 10, 0.1);

        if ($isSny) {
            $this->triggerCreateRoomMatch(array(
                'server_id'          => $this->bigServerId,
                'player_id'          => $this->uid,
                'room_id'            => $roomId,
                'team_id'            => $teamId,
                'match_num'          => $matchNum,
                'extra_match_num'    => $extraMatchNum,
                'time'               => $now,
                'expire_seconds'     => $expireSeconds,
                'score'              => $score,
                'batch_id'           => $batchId,
            ));
        }
        else {
            $playerMatch = $this->addPlayerMatchList($roomId, $teamId, $this->bigServerId, $this->uid, $matchNum, $now, $batchId, $expireSeconds);
        }

        $serverPlayerId = tt_server_player($this->bigServerId, $this->uid);
        //更新玩家参与房间总次数
        if($matchNum) {
            $this->redis->addRoomMatchPlayerMatchNum($roomId, $serverPlayerId, $matchNum);
        }

        if($extraMatchNum) {
            $this->redis->addRoomExtraMatchPlayerMatchNum($roomId, $serverPlayerId, $extraMatchNum, $expireSeconds);
        }

        $matchNum += $extraMatchNum;
        if($redisPlayerTeam->getPlayerTeamRoomIdScore($this->bigServerId, $this->uid, $teamId, $roomId)) {
            $redisPlayerTeam->addPlayerTeamRoomMatchNum($this->bigServerId,$this->uid, $teamId, $roomId, $matchNum, $expireSeconds);
        }
        else {
            $redisPlayerTeam->addPlayerTeamRoomList($this->bigServerId, $this->uid, $teamId, $roomId, $matchNum + tt_rank_decimal($now), $this->playerExpireTime);
        }

        //添加玩家房间使用阵容次数
        $redisPlayerTeam->addPlayerRoomTeamMatchNum($this->bigServerId, $this->uid, $roomId, $teamId, $matchNum, $expireSeconds);

        return $matchNum;
    }

    /**
     * @desc 添加玩家下注记录列表
     * @param $roomId
     * @param $teamId
     * @param $bigServerId
     * @param $playerId
     * @param $matchNum
     * @param $now
     * @param $batchId
     * @param bool $commit
     * @param $expireSeconds
     * @return array
     */
    private function addPlayerMatchList($roomId, $teamId, $bigServerId, $playerId, $matchNum, $now, $batchId , $expireSeconds=0, $commit = false) {
        $result = array();
        $score = tt_rank_decimal($now, 10, 0.1);

        for($i=0;$i<$matchNum;$i++){
            $matchId = $this->redis->getNewPlayerMatchId();

            $matchData = array(
                'id'          => $matchId,
                'room_id'     => $roomId,
                'batch_id'    => $batchId,
                'batch_no'    => $i + 1,
                'server_id'   => $bigServerId,
                'player_id'   => $playerId,
                'team_id'     => $teamId,
                'score'       => 0,
                'rank'        => 0,
                'create_time' => $now,
                'refund_time' => 0,
                'reward_time' => 0,
                'reward'      => '',
                'update_time' => $now,
            );

            //设置玩家比赛信息
            $this->redis->setPlayerMatchInfo($matchId, $matchData, $expireSeconds);
            //新增玩家参与比赛信息列表
            $this->redis->addPlayerMatchTeamRoomList($bigServerId, $playerId, $roomId, $teamId, $matchId, $now, $expireSeconds);
            //redis新增房间参与信息
            $this->redis->addRoomMatchList($roomId, $matchId, $score, $expireSeconds);
            //建立批次号和注数的对应关系
            $batchNo = $i + 1;
            $this->redis->addRoomMatchBatchNoList($batchId, $batchNo, $matchId, $expireSeconds);
            //批次号阵容
            $batchMember = tt_create_rkey(array($batchId , $batchNo));
            $this->redis->addPlayerMatchBatchNoTeamRoomList($bigServerId, $playerId, $roomId, $teamId, $batchMember, $now, $expireSeconds);

            if($commit) {
                Redis()->commitMulti();
            }

            $result[$matchId] = $matchId;
        }

        if($commit) {
            Redis()->commitMulti();
        }

        return $result;
    }

    /**
     * @desc 触发房间下注
     * @param $data array
     */
    public function triggerCreateRoomMatch($data){
        Redis('Queue')->addCrossQueue(Model_Redis_Queue::TYPE_FANTASY, 0, 'createRoomMatch', $data);
    }

    /**
     * @desc 房间下注
     * @param $data
     */
    public function queueCreateRoomMatch($data){
        $roomId        = $data['room_id'];
        $teamId        = $data['team_id'];
        $bigServerId   = $data['server_id'];
        $playerId      = $data['player_id'];
        $matchNum      = $data['match_num'];
        $now           = $data['time'];
        $batchId       = $data['batch_id'];
        $expireSeconds = $data['expire_seconds'];


        $matchIds = $this->addPlayerMatchList($roomId, $teamId, $bigServerId, $playerId, $matchNum, $now, $batchId, $expireSeconds, true);
        $matchId = end($matchIds);

        if(isset($matchId) && $matchId) {
            //echo 'add:'.$matchId."\n";
        }
    }

    /**
     * @desc 更新阵容投注数量
     * @param $teamId
     * @param $teamInfo
     * @param $roomMatchNumList
     * @param $staticRoomList
     * @param $now
     * @throws Exception
     */
    public function updateTeamNum($teamId, $teamInfo, $roomMatchNumList, $staticRoomList, $now) {
        /** @var Model_User_FantasyPlayerTeam $playerTeamMdl */
        $playerTeamMdl = M("User_FantasyPlayerTeam");


        $matchNum = array_sum($roomMatchNumList);
        $staticRoom = current($staticRoomList);

        $playerTeamMdl->addTeamNum($teamId, $matchNum, $now, $staticRoom['team_index_id']);

        foreach ($roomMatchNumList as $roomId => $matchNum) {
            $playerTeamMdl->updateRoomMemberSelect($roomId, $teamInfo, $matchNum);
        }
    }

    /**
     * @desc 获取未开赛详细信息
     * 阵容|房间|具体比赛
     * @param $pageCount
     * @param $pageIndex
     * @return array
     * @throws Exception
     */
    public function getNotBeginMatch($pageCount, $pageIndex){
        /** @var Model_Redis_FantasyRoom $redisRoom */
        $redisRoom = Redis('FantasyRoom');

        $roomList = $redisRoom->getRoomList();

        list($totalCount, $list, $isLast) = $this->getRoomMatchList($roomList, $pageCount, $pageIndex, false);

        $result = array(
            'notbegin' => $list,
            'total_count' => $totalCount,
            'is_last' => $isLast,
        );
        return $result;
    }

    /**
     * @desc 获取比赛房间列表信息
     * @param $roomList
     * @param $pageCount
     * @param $pageIndex
     * @param bool $live
     * @return array
     * @throws Exception
     */
    private function getRoomMatchList($roomList, $pageCount, $pageIndex, $live = false) {
        /** @var Model_User_FantasyRoom $roomMdl */
        $roomMdl = M("User_FantasyRoom");

        /** @var Model_Redis_FantasyPlayerTeam $redisPlayerTeam */
        $redisPlayerTeam = Redis('FantasyPlayerTeam');

        $pageCount = 500;
        $list = array();
        $time = tt_time();
        $totalCount = $currentCount = $useCount = $viewCount = 0;
        if($roomList) {
            $teamList = array();
            $staticRoomList = $gameRoomList = $roomMatchList = array();
            foreach($roomList as $roomId) {
                $staticRoom = Static_CrossData::getFantasyRoomInfo($roomId);

                //不是本服要显示的房间
                if(!tt_is_force_source_room($this->serverId, $staticRoom['force_source'])){
                    continue;
                }

                $playerRoomTeamList = $redisPlayerTeam->getPlayerRoomTeamRevList($this->bigServerId, $this->uid, $roomId);

                foreach($playerRoomTeamList as $teamId) {
                    $teamList[$teamId][$roomId] = $roomId;
                    ++$totalCount;
                }
                list($roomMatchList[$roomId]) = $this->getPlayerJoinRoomNum($roomId, $this->bigServerId, $this->uid);
            }

            krsort($teamList);

            $currentPageIndex = 1;
            $index = 0;
            foreach($teamList as $teamId => $rooms) {
                ++$index;
                $roomCount = count($rooms);
                $useCount += $roomCount;
                if($viewCount >= $pageCount) {
                    $currentPageIndex++;
                    $viewCount = 0;
                }
                $viewCount += $roomCount;

                if($currentPageIndex < $pageIndex) {
                    continue;
                }

                //获取玩家阵容参与房间列表(倒序)
                $playerTeamRoomList = $redisPlayerTeam->getRevPlayerRoomListByTeamId($this->bigServerId, $this->uid, $teamId, 0 , -1, true);

                $currentRoomId = 0;
                $teamRoomList = array();
                foreach($rooms as $roomId) {
                    if(!isset($gameRoomList[$roomId])) {
                        $gameRoomList[$roomId] = $roomMdl->getFantasyRoomFormatInfo($roomId);
                    }
                    if(!isset($staticRoomList[$roomId])) {
                        $staticRoomList[$roomId] = Static_CrossData::getFantasyRoomInfo($roomId);
                        //$prizePoolNum = $roomMdl->getRoomRewardMaxPool($staticRoomList[$roomId]);
                        $staticRoomList[$roomId]['first_prize'] = $roomMdl->getFantasyFirstPrizeInfo($staticRoomList[$roomId]['reward_id']);
                    }
                    $roomInfo = $staticRoomList[$roomId];

                    $gameRoom = $gameRoomList[$roomId];
                    if($live) {
                        $roomInfo = $this->getLiveRoomFloorRank($roomId, $teamId, $gameRoom, $roomInfo);
                    }
                    $roomInfo['num'] = $gameRoom['num'];
                    $roomInfo['join_times'] = (int)$playerTeamRoomList[$roomId];
                    $roomInfo['room_join_times'] = $roomMatchList[$roomId];
                    if ($roomInfo["type"] == Model_User_FantasyRoom::ROOM_TYPE_PK) {
                        $extraInfo = $this->getPkRoomAgainstPlayerInfo($teamId, $roomId);
                        $roomInfo = array_merge($roomInfo, $extraInfo);
                    } elseif ($roomInfo["type"] == Model_User_FantasyRoom::ROOM_TYPE_PRIVATE) {
                        $extraInfo = $this->getRoomCreaterInfo($roomInfo);
                        $roomInfo = array_merge($roomInfo, $extraInfo);
                    }
                    $teamRoomList[$roomId] = $roomInfo;
                    $currentRoomId = $roomId;
                    ++$currentCount;
                }

                if(empty($currentRoomId)) {
                    continue;
                }

                $teamInfo = $this->getRoomTeamMatchInfo($staticRoomList[$currentRoomId], $teamId, $time, $live);

                $list[] = array(
                    'index' => $index,
                    'team_info' => $teamInfo['members'],
                    'room_info' => $teamRoomList,
                    'room_num' => count($teamRoomList),
                    'total_scores'=> $teamInfo['total_scores'],
                    'team_id'=> $teamId,
                    'left_seconds' => $teamInfo['left_seconds'],
                    'member_num' => $teamInfo['member_num'],
                    'room_type' => $staticRoomList[$currentRoomId]['type'],
                );

                if($currentCount >= $pageCount) {
                    break;
                }
            }
        }

        return array($totalCount, $list, $useCount >= $totalCount);
    }

    /**
     * 直播房间地板排名详情
     * 第一名|奖区最后一名|当前玩家排名|奖励信息
     * @param $roomId
     * @param $teamId
     * @param $gameRoom
     * @param $roomTemp
     * @return array|bool|int|string
     */
    public function getLiveRoomFloorRank($roomId, $teamId, $gameRoom, $roomTemp){
        //当前房间冠军总分数
        $roomChampionList = $this->redis->getRoomMatchRevList($roomId, 0, 0);

        $championMatchStr = current($roomChampionList);

        $playerMatchInfo = $this->redis->getPlayerMatchInfo($championMatchStr, array('score'));
        $firstScore = !empty($playerMatchInfo['score']) ? $playerMatchInfo['score'] : 0;

        $roomTemp['first_score'] = tt_get_match_score($firstScore);

        //获取当前玩家参与的某一MatchId
        $playerMatchNum = $this->redis->countPlayerMatchTeamRoom($this->bigServerId, $this->uid, $roomId, $teamId);

        if($roomTemp['is_same_rank']) {
            $end = 0;
            $multiple = $playerMatchNum;
        }
        else {
            $end = -1;
            $multiple = 1;
        }
        $playerMatchList = $this->redis->getPlayerMatchTeamRoomList($this->bigServerId, $this->uid, $roomId, $teamId, 0, $end);

        //房间阵容下注数
        $roomTemp['player_match_count'] = $playerMatchNum;

        //玩家当前排名
        $playerMatch = $this->redis->getPlayerMatchInfo($playerMatchList[0]);

        $playerRank = $playerMatch['rank'];
        $roomTemp['player_rank'] = $playerRank;

        //获取当前玩家总分数
        $roomTemp['player_score'] = tt_get_match_score($playerMatch['score']);
        $gameRoom['door_rank'] = $gameRoom['door_rank'] ?? 1;

        $doorMatchList = $this->redis->getRoomMatchRevList($roomId, $gameRoom['door_rank'] - 1, $gameRoom['door_rank'] - 1);
        //奖区最低分数
        $playerMatchDoor = $this->redis->getPlayerMatchInfo(current($doorMatchList));
        $doorScore = !empty($playerMatchDoor['score']) ? $playerMatchDoor['score'] : 0;

        $roomTemp['door_rank_score'] = tt_get_match_score($doorScore);
        if(empty($roomTemp['door_rank_score'])) {
            $roomTemp['door_rank_score'] = 0;
        }
        //奖区最低名次
        $roomTemp['door_rank'] = $gameRoom['door_rank'];
        $roomTemp['player_in_reward_zone']=false;
        //计算实际获得奖励
        $viewTotalRewards = $viewReward = array();
        foreach($playerMatchList as $matchId) {
            //比赛具体信息
            $playerMatchInfo = $this->redis->getPlayerMatchInfo($matchId);

            if($playerMatchInfo['rank'] && tt_in_reward_zone($roomTemp['type'], $playerMatchInfo['rank'], $gameRoom['door_rank'])){
                //进入奖区
                $roomTemp['player_in_reward_zone'] = true;
                tt_view_total_reward($viewTotalRewards, $playerMatchInfo['reward'], $multiple);
                tt_view_first_reward($viewReward, $playerMatchInfo['reward'], $multiple);
            }
        }

        $roomTemp['reward_info'] = $viewReward;
        $roomTemp['total_reward_info'] = $viewTotalRewards ? array_values($viewTotalRewards) : [];

        //当前房间最后一名
        $lastMatchInfo = $this->getRoomLastInfo($roomId);
        $roomTemp['total_rank'] = !empty($lastMatchInfo['rank'])?$lastMatchInfo['rank']:0;
        $roomTemp['reward_same_num'] = 1;

        //玩家信息
        //$player = M('User_Player')->getPlayer()->playerInfo;
        //$roomTemp['player_info'] = tt_get_player_info($player);

        return $roomTemp;
    }

    /**
     * 获取房间最后一名
     * @param $roomId
     * @return array|bool|int|string
     */
    private function getRoomLastInfo($roomId) {
        //当前房间最后一名
        $lastMatchList = $this->redis->getRoomMatchList($roomId, 0, 0);

        $lastMatchId = current($lastMatchList);

        $playerMatchInfo = $this->redis->getPlayerMatchInfo($lastMatchId);

        return $playerMatchInfo;
    }

    /**
     * 单挑房对手信息
     * @param $teamId
     * @param $roomId
     * @return array|bool|int|string
     */
    public function getPkRoomAgainstPlayerInfo($teamId, $roomId) {
        $result = array("head_img" => "", "player_name" => "", "team_id" => 0);

        $playerMatchList = $this->redis->getPlayerMatchTeamRoomList($this->bigServerId, $this->uid, $roomId, $teamId, 0, -1);

        $playerMatchId = current($playerMatchList);

        $playerMatchInfo = $this->redis->getPlayerMatchInfo($playerMatchId, array('arg'));
        $againstPlayerMatchId = !empty($playerMatchInfo['arg']) ? $playerMatchInfo['arg'] : 0;

        if (!empty($againstPlayerMatchId)) {
            $playerInfo = $this->redis->getPlayerMatchInfo($againstPlayerMatchId);

            /*$playerKey = tt_create_rkey(array('player', $playerInfo["player_id"]));
            $result = $this->redis->hMGet($playerKey, array("head_img", "player_name"));
            $result["team_id"] = $playerInfo["team_id"];*/
        }
        return $result;
    }

    /**
     * 私人房创建者信息
     * @param $staticRoomInfo
     * @return array
     */
    public function getRoomCreaterInfo($staticRoomInfo) {
        $result = array(
            'creater_info' => array(),
        );
        /*if(isset($staticRoomInfo['create_by']) && $staticRoomInfo['create_by']) {
            $playerInfo = M('User_Player')->getPlayerById($staticRoomInfo['create_by']);
            $playerExtraInfo = M('User_Player')->getPlayerExtraInfo($staticRoomInfo['create_by']);
            $result['creater_info'] = tt_get_player_info($playerInfo, $playerExtraInfo);
        }*/
        return $result;
    }

    /**
     * @desc 获取房间中玩家所选阵容中各个球员比赛信息
     * @param $staticRoom
     * @param $teamId
     * @param $time
     * @param $live
     * @return array
     * @throws Exception
     */
    public function getRoomTeamMatchInfo($staticRoom, $teamId, $time, $live){
        /** @var Model_Redis_FantasyPlayerTeam $redisPlayerTeam */
        $redisPlayerTeam = Redis('FantasyPlayerTeam');

        /** @var Model_Redis_FantasyMemberMatch $redisMemberMatch */
        $redisMemberMatch = Redis('FantasyMemberMatch');

        $teamInfoList = array();
        $teamFormation = $redisPlayerTeam->getPlayerTeamInfo($teamId);

        //阵容不存在
        if($teamFormation && $teamFormation['state'] && $teamFormation['num']) {
            $formation = explode(',', $teamFormation['formation']);
            $teamInfoList['member_num'] = count($formation);
            $teamScores = 0;
            $leftSeconds = 0;
            $totalSeconds = 48 * 60;

            $matchList = array();

            //获取球员真实比赛列表
            $memberMatchList = $redisMemberMatch->getMemberMatchList($teamFormation['team_index_id'], $formation);
            $fantasyMemberMatchList = $this->getFantasyMemberMatchList($memberMatchList, ['member_id', 'score', 'period', 'remain_minute', 'remain_second', 'salary']);
            foreach ($formation as $pId) {
                //原 Static_Data::getRoomMemberInfo
                //比赛未开始，获取球员详情; 比赛开始：获取球员及得分详情
                $roomMember = Static_CrossData::getFantasyMemberExtraInfo($pId);

                if(!isset($matchList[$memberMatchList[$pId]])) {
                    $matchList[$memberMatchList[$pId]] = Static_CrossData::getFantasyMatchInfo($memberMatchList[$pId]);
                }
                $matchInfo = $matchList[$memberMatchList[$pId]];

                $roomMember['match_id'] = $memberMatchList[$pId];
                $roomMember['match_time'] = $matchInfo['start_time'];
                $roomMember['match_state'] = $matchInfo['state'];

                $memberMatch = $fantasyMemberMatchList[$pId];

                $roomMember ['news_flag'] = false;
                $roomMember['is_locked']= false;
                $roomMember['match_start'] = false;

                //工资调整为房间开启时工资
                $roomMember['salary_offset'] = 0;
                $roomMember['salary'] = $memberMatch['salary'];

                if ($roomMember['match_time'] <= $time) {
                    $roomMember['match_score'] = tt_get_match_score($memberMatch['score']);
                    $memberLeftSeconds = tt_get_nba_left_seconds($matchInfo['period'], $matchInfo['remain_minute'], $matchInfo['remain_second']);
                    $roomMember['left_seconds'] = $memberLeftSeconds;
                    //比赛状态(0=未开赛|1=即将开赛|2=进行中|3=已结束)
                    if ($matchInfo['state'] != 3){
                        $leftSeconds += $memberLeftSeconds;
                    }
                    $teamScores += $roomMember['match_score'];
                    $roomMember['match_start'] = true;
                    $roomMember['is_locked'] = true;
                } else {
                    $roomMember['left_seconds'] = $totalSeconds;
                    $roomMember['match_score'] = 0;
                    $leftSeconds += $totalSeconds;
                    //比赛未开始：未开赛取球员赛季平均积分
                    $teamScores += empty($live) ? $roomMember['score'] : 0;
                }
                $teamInfoList['members'][] = $roomMember;
            }
            $teamInfoList['left_seconds'] = $leftSeconds;
            $teamInfoList['total_scores'] = tt_get_match_score($teamScores);
        }
        return $teamInfoList;
    }

    /**
     * @desc 已结束房间列表(同阵容显示一条)
     * @param $pageCount
     * @param $beginRoomId
     * @param $lastIndex
     * @return array
     * @throws Exception
     */
    public function getFinishedMatch($pageCount, $beginRoomId, $lastIndex){
        /** @var Model_Redis_FantasyRoom $redisRoom */
        $redisRoom = Redis('FantasyRoom');

        /** @var Model_Redis_FantasyPlayerTeam $redisPlayerTeam */
        $redisPlayerTeam = Redis('FantasyPlayerTeam');

        /** @var Model_User_FantasyRoom $roomMdl */
        $roomMdl = M("User_FantasyRoom");

        //已结算房间(保留30天)
        $rank = 0;
        if($beginRoomId) {
            $rank = $redisRoom->getRevRankRoomFinishList($beginRoomId);
            $rank--;
        }
        $roomList = $redisRoom->getRoomFinishRevList($rank, -1);

        $time = tt_time();
        $expireTime = $time - (Model_User_FantasyRoom::DELAY_EXPIRE_TIME + 1) * 86400;
        //$player = M('User_Player')->getPlayer()->playerInfo;
        $staticRooms = $gameRooms = array();

        //是否最后一页
        $isLastPage = true;

        $count = 0;
        $index = -1;
        $list = array();
        //只选出当前玩家参与过的房间
        foreach($roomList as $roomId){
            $staticRoom = Static_CrossData::getFantasyRoomInfo($roomId);
            if(empty($staticRoom)){
                continue;
            }

            //房间过期
            if ($staticRoom['stake_end_time'] <= $expireTime) {
                $redisRoom->remRoomFinishList($roomId);
                continue;
            }

            //不是本服要显示的房间
            if(!tt_is_force_source_room($this->serverId, $staticRoom['force_source'])){
                continue;
            }

            $teamList = $redisPlayerTeam->getPlayerRoomTeamRevList($this->bigServerId, $this->uid, $roomId, true);

            //过滤掉上次已经查询过的数据
            foreach($teamList as $teamId => $num) {
                if($index >= $lastIndex) {
                    break;
                }
                ++$index;
                if($lastIndex && $index <= $lastIndex) {
                    unset($teamList[$teamId]);
                }
            }

            if(empty($teamList)) {
                continue;
            }

            //判断是否最后一页
            if($count >= $pageCount) {
                $isLastPage = false;
                break;
            }

            if(empty($beginRoomId)) {
                $beginRoomId = $roomId;
            }


            if(!isset($staticRooms[$roomId])) {
                $staticRooms[$roomId] = Static_CrossData::getFantasyRoomInfo($roomId);
            }
            $room = $staticRooms[$roomId];

            //M('User_PlayerVipPrivilege')->room($room, $player['vip']);

            if(!isset($gameRooms[$roomId])) {
                $gameRooms[$roomId] = $roomMdl->getFantasyRoomFormatInfo($roomId);
            }
            $gameRoom = $gameRooms[$roomId];

            $room['num'] = $gameRoom['num'];
            $room['door_rank'] = $gameRoom['door_rank'];
            $room['match_num'] = 0;

            //每页会多查找一个数据,判断下一页是否还有数据
            $teamCount = 0;
            foreach($teamList as $teamId => $num) {
                //判断是否最后一页
                if($count >= $pageCount) {
                    $isLastPage = false;
                    break;
                }

                $room['match_num'] = $num;

                if($room['is_same_rank']) {
                    $end = 0;
                    $multiple = $this->redis->countPlayerMatchTeamRoom($this->bigServerId, $this->uid, $roomId, $teamId);
                }
                else {
                    $end = -1;
                    $multiple = 1;
                }
                $matchList = $this->redis->getPlayerMatchTeamRoomList($this->bigServerId, $this->uid, $roomId, $teamId, 0, $end);

                //没有比赛信息
                if(empty($matchList)){
                    continue;
                }
                $viewReward = $viewTotalRewards = array();

                $minRank = 0;
                $inRewardZone = false;
                foreach($matchList as $matchId) {
                    //比赛具体信息
                    $matchInfo = $this->redis->getPlayerMatchInfo($matchId);

                    //进入奖区
                    if(isset($matchInfo['rank']) && $matchInfo['rank'] && tt_in_reward_zone($room['type'] , $matchInfo['rank'] , $room['door_rank'])){
                        $inRewardZone = true;
                        tt_view_total_reward($viewTotalRewards, $matchInfo['reward'], $multiple);
                        tt_view_first_reward($viewReward, $matchInfo['reward'], $multiple);
                    }

                    if(empty($minRank) || (isset($matchInfo['rank']) && $matchInfo['rank'] < $minRank)) {
                        $minRank = $matchInfo['rank'] ?? 0;
                    }
                }

                $matchInfo['in_reward_zone'] = $inRewardZone;
                $matchInfo['rank'] = $minRank;
                $matchInfo['num'] = count($matchList);
                $matchInfo['reward_info'] = $viewReward;
                $matchInfo['total_reward_info'] = $viewTotalRewards ? array_values($viewTotalRewards) : [];

                $dateTime = strtotime(date('Ymd', $room['stake_end_time']));
                if ($room["type"] == Model_User_FantasyRoom::ROOM_TYPE_PK) {
                    $extraInfo = $this->getPkRoomAgainstPlayerInfo($teamId, $roomId);
                    $room = array_merge($room, $extraInfo);
                } elseif ($room["type"] == Model_User_FantasyRoom::ROOM_TYPE_PRIVATE) {
                    $extraInfo = $this->getRoomCreaterInfo($room);
                    $room = array_merge($room, $extraInfo);
                }

                $list[$dateTime]['date_time'] = $dateTime;
                $list[$dateTime]['list'][] = array(
                    'index' => $count,
                    'room_info' => $room,
                    'match_info' => $matchInfo,
                );

                ++$count;
                ++$teamCount;
            }
        }

        if($list) {
            $list = array_values($list);
        }

        $result = array(
            'begin_room_id' => $beginRoomId,
            'last_index'    => $lastIndex ? $lastIndex + $count : $lastIndex + $count - 1,
            'is_last_page'  => $isLastPage,
            'list'          => $list,
            'award_num'     => M('User_FantasyPlayerTeam')->getRewardNum(),
        );

        return $result;
    }

    /**
     * 直播大厅列表
     * 阵容-房间-比赛（排序）
     * 到房间下注截止时间,将room_list移至room_list_live
     * @param $pageCount
     * @param $pageIndex
     * @return array
     * @throws Exception
     */
    public function getMatchingMatch($pageCount, $pageIndex){
        /** @var Model_Redis_FantasyRoom $redisRoom */
        $redisRoom = Redis('FantasyRoom');

        //直播列表
        $roomList = $redisRoom->getLiveRoomList();
        list($totalCount, $list, $isLast) = $this->getRoomMatchList($roomList, $pageCount, $pageIndex,  true);

        $result = array(
            'matching'    => $list,
            'total_count' => $totalCount,
            'is_last'     => $isLast,
        );

        //更新查看直播时间
        Redis('Flag')->setPlayerFlagTime($this->uid, ['fantasy_live_time' => tt_time()], $this->playerExpireTime);

        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'fantasy');

        return $result;
    }

    /**
     * 修改阵容,如果$roomID==0,则修改该阵容下所有房间下注
     * @param $teamId
     * @param $members
     * @param int $roomId
     * @return int|array
     * @throws Exception
     */
    public function editRoomTeam($teamId, $members, $roomId = 0) {
        $this->addLock();

        /** @var Model_Redis_FantasyRoom $redisRoom */
        $redisRoom = Redis('FantasyRoom');

        /** @var Model_Redis_FantasyPlayerTeam $redisPlayerTeam */
        $redisPlayerTeam = Redis('FantasyPlayerTeam');

        /** @var Model_User_FantasyPlayerTeam $playerTeamMdl */
        $playerTeamMdl = M("User_FantasyPlayerTeam");

        /** @var Model_User_FantasyRoom $roomMdl */
        $roomMdl = M("User_FantasyRoom");

        //获取玩家队伍信息
        $playerTeam = $redisPlayerTeam->getPlayerTeamInfo($teamId);
        if(empty($playerTeam)) {
            E(Constant_Status::FANTASY_TEAM_NOT_EXISTS);
        }

        if($roomId) {
            $num = $redisPlayerTeam->getPlayerTeamRoomIdScore($this->bigServerId, $this->uid, $teamId, $roomId);
            if(empty($num)) {
                E(Constant_Status::FANTASY_TEAM_NOT_EXISTS);
            }
        }

        $beforeMembers = explode(',', $playerTeam['formation']);
        if($members == $beforeMembers) {
            E(Constant_Status::FANTASY_TEAM_EDIT_HAS_EXISTS);
        }

        if(empty($roomId)) {
            $roomIds = $redisPlayerTeam->getPlayerRoomListByTeamId($this->bigServerId, $this->uid, $teamId);
        }
        else {
            $roomIds = array($roomId);
        }

        $roomId = current($roomIds);
        $roomInfo = Static_CrossData::getFantasyRoomInfo($roomId);

        //获取和房间相关的有效期
        $expireSeconds = M("User_FantasyRoom")->getRoomExpireTime($roomInfo['stake_end_time']);

        $addTeamResult = $playerTeamMdl->addTeam($roomId, $members, $roomInfo, $beforeMembers);

        list($newTeamId) = $addTeamResult;

        $totalNum = 0;
        $result = $stakes = $allBatchList = array();
        $now = tt_time();
        foreach($roomIds as $roomId) {
            //查无此房间
            $room = Static_CrossData::getFantasyRoomInfo($roomId);
            if(empty($room)) {
                E(Constant_Status::FANTASY_ROOM_NOT_EXISTS);
            }
            //不在房间开放时间
            if($now <= $room['start_time']) {
                E(Constant_Status::FANTASY_ROOM_OUT_OF_DATE);
            }
            //房间已关闭
            if(empty($room['state']) || (isset($room['is_lock']) && $room['is_lock'])) {
                E(Constant_Status::FANTASY_ROOM_CLOSED);
            }

            //不是本服要显示的房间
            if(!tt_is_force_source_room($this->serverId, $roomInfo['force_source'])){
                E(Constant_Status::FANTASY_ROOM_NOT_EXISTS);
            }

            $playerMatchList = $this->redis->getPlayerMatchTeamRoomList($this->bigServerId, $this->uid, $roomId, $teamId, 0, -1, true);

            $num = count($playerMatchList);
            $totalNum += $num;

            $this->redis->delPlayerMatchTeamRoomList($this->bigServerId, $this->uid, $roomId, $teamId);

            //玩家下注列表++
            $batchList = $this->redis->getPlayerMatchBatchNoTeamRoomList($this->bigServerId, $this->uid, $roomId, $teamId);

            $allBatchList = array_merge($allBatchList , $batchList);
            //删除旧阵容
            $this->redis->delPlayerMatchBatchNoTeamRoomList($this->bigServerId, $this->uid, $roomId, $teamId);

            foreach($playerMatchList as $matchId => $score) {
                //更新阵容Id,阵容更新时间
                $this->redis->setPlayerMatchInfo($matchId, array(
                    'team_id'     => $newTeamId,
                    'update_time' => $now,
                ), $expireSeconds);

                $this->redis->addPlayerMatchTeamRoomList($this->bigServerId, $this->uid, $roomId, $newTeamId, $matchId, $score, $expireSeconds);

                //加入新阵容
                $matchInfo = $this->redis->getPlayerMatchInfo($matchId, array('batch_id','batch_no'));

                $batchStr = tt_create_rkey(array($matchInfo['batch_id'] , $matchInfo['batch_no']));

                $this->redis->addPlayerMatchBatchNoTeamRoomList($this->bigServerId, $this->uid, $roomId, $newTeamId, $batchStr, $score, $expireSeconds);
            }

            $score = $redisPlayerTeam->getPlayerTeamRoomIdScore($this->bigServerId, $this->uid, $teamId, $roomId);

            $redisPlayerTeam->remPlayerRoomListByTeamId($this->bigServerId, $this->uid, $teamId, $roomId);

            $redisPlayerTeam->remPlayerRoomTeamList($this->bigServerId, $this->uid, $roomId, $teamId);

            $redisPlayerTeam->addPlayerRoomTeamMatchNum($this->bigServerId, $this->uid, $roomId, $newTeamId, $num);

            if($redisPlayerTeam->getPlayerTeamRoomIdScore($this->bigServerId, $this->uid, $newTeamId, $roomId)) {
                $redisPlayerTeam->addPlayerTeamRoomMatchNum($this->bigServerId, $this->uid, $newTeamId, $roomId, (int)$score, $expireSeconds);
            }
            else {
                $redisPlayerTeam->addPlayerTeamRoomList($this->bigServerId, $this->uid, $newTeamId, $roomId, $score, $this->playerExpireTime);
            }

            $playerTeamMdl->updateRoomMemberSelect($roomId, $members, $num, $beforeMembers);
            $stakes[] = array(
                "room_id" => $roomId,
                "num" => $num
            );
            //修改阵容
            //M('Common_Tracer')->trace(Model_Common_Tracer::changeMatchType, $this->uid, $num, $roomId, array($teamId, $newTeamId));
        }

        $playerTeamMdl->addTeamNum($teamId, -$totalNum, $now, $roomInfo['team_index_id']);
        $playerTeamMdl->addTeamNum($newTeamId, $totalNum, $now, $roomInfo['team_index_id']);

        //设置跨服玩家信息
        $redisRoom->setPlayerInfo($this->bigServerId, $this->uid, $roomMdl->getPlayerInfo($this->uid), Model_User_FantasyRoom::PLAYER_INFO_EXPIRE_TIME);

        $result['stakes'] = $stakes;
        $result['team_id'] = $newTeamId;
        return $result;
    }

    /**
     * 玩家退出当前比赛
     * @param $roomId
     * @param $teamId
     * @return int|array
     * @throws Exception
     */
    public function quitMatch($roomId, $teamId){
        $this->addLock();

        /** @var Model_Redis_FantasyRoom $redisRoom */
        $redisRoom = Redis('FantasyRoom');

        /** @var Model_Redis_FantasyPlayerTeam $redisPlayerTeam */
        $redisPlayerTeam = Redis('FantasyPlayerTeam');

        /** @var Model_User_FantasyRoom $roomMdl */
        $roomMdl = M("User_FantasyRoom");

        /** @var Model_User_FantasyPlayerTeam $playerTeamMdl */
        $playerTeamMdl = M("User_FantasyPlayerTeam");

        $now = tt_time();
        //查无此房间
        $room = Static_CrossData::getFantasyRoomInfo($roomId);
        if(!$room){
            E(Constant_Status::FANTASY_TEAM_NOT_EXISTS);
        }

        //不在房间开放时间
        if($now <= $room['start_time'] || $now >= $room['stake_end_time']){
            E(Constant_Status::FANTASY_ROOM_OUT_OF_DATE);
        }

        //房间已开始直播
        if(tt_is_room_live_time($room , $now)){
            E(Constant_Status::FANTASY_ROOM_OUT_OF_DATE);
        }

        //房间已关闭
        if(!$room['state'] || (isset($room['is_lock']) && $room['is_lock'])){
            E(Constant_Status::FANTASY_ROOM_CLOSED);
        }

        $gameRoom = $roomMdl->getFantasyRoomFormatInfo($roomId);

        //房间已满，不能退出（大厅房间不能忽隐忽现）
        if($gameRoom && $gameRoom['num'] >= $room['max_num']) {
            E(Constant_Status::FANTASY_ROOM_FULL_CANNOT_QUIT);
        }

        //获取玩家队伍信息
        $playerTeam = $redisPlayerTeam->getPlayerTeamInfo($teamId);

        if(!$playerTeam){
            E(Constant_Status::FANTASY_ROOM_TEAM_NOT_EXISTS);
        }
        //阵容已关闭
        if(!$playerTeam['state'] || $playerTeam['num'] <= 0){
            E(Constant_Status::FANTASY_ROOM_TEAM_CLOSED);
        }
        //找出所有符合条件的match
        //score=score+createTime member=matchId
        $matchNum = $redisPlayerTeam->getPlayerRoomTeamListScore($this->bigServerId, $this->uid, $roomId, $teamId);

        if(!$matchNum){
            E(Constant_Status::FANTASY_ROOM_TEAM_NOT_EXISTS);
        }

        //加锁防止并发
        $lockKey = tt_create_rkey(array('LOCK:ROOM', $roomId));
        $lockRes = CrossRedis()->addLock($lockKey, 2);
        if (!$lockRes){
            E(Constant_Status::PLAYER_LOCKED);
        }

        //撤销投注加锁
        $lockKey = tt_create_rkey(array('LOCK:ROOM:QUIT_LOCK', $roomId, $teamId));
        $lockRes = CrossRedis()->addLock($lockKey, 3600);
        if (!$lockRes){
            E(Constant_Status::PLAYER_LOCKED);
        }

        //获取和房间相关的有效期
        $expireSeconds = M("User_FantasyRoom")->getRoomExpireTime($room['stake_end_time']);

        //触发退出房间下注
        $this->triggerQuitRoomMatch(array(
            'server_id'          => $this->bigServerId,
            'player_id'          => $this->uid,
            'room_id'            => $roomId,
            'team_id'            => $teamId,
            'time'               => $now,
            'player_expire_time' => $expireSeconds
        ));

        $serverPlayerId = tt_server_player($this->bigServerId, $this->uid);

        //更新玩家参与某个房间总次数
        if($matchNum) {
            if($this->redis->getRoomMatchScoreByPlayerId($roomId, $serverPlayerId) <= $matchNum) {
                $this->redis->remRoomMatchPlayerMatchNum($roomId, $serverPlayerId);
            }
            else {
                $this->redis->addRoomMatchPlayerMatchNum($roomId, $serverPlayerId, -$matchNum);
            }

            //撤销投注
            //M('Common_Tracer')->trace(Model_Common_Tracer::quitMatchType, $this->uid, $matchNum, $roomId, array($teamId));
        }

        //玩家退款
        $refundResource = array();
        tt_reward_to_exchange(array(array($room['ticket_type'], $room['ticket_item_id'], $room['ticket_num'] * $matchNum)), $refundResource);

        //玩家退款
        $refundResult = array();
        if($refundResource) {
            $refundResult = M('User_Player')->exchange($refundResource);
        }

        //增加房间参与数量
        $redisRoom->hIncrByFantasyRoomInfo($roomId, array('ticket_num' => -($matchNum * $room['ticket_num']), 'num' => -$matchNum));

        //更新已存阵容下注次数
        $redisPlayerTeam->zIncrByPlayerTeamIndex($this->bigServerId, $this->uid, $room['team_index_id'], $teamId, -$matchNum, $this->playerExpireTime);

        //玩家阵容列表
        $redisPlayerTeam->zIncrByPlayerTeam($this->bigServerId, $this->uid, $teamId, -$matchNum, $this->playerExpireTime);

        $redisPlayerTeam->remPlayerRoomListByTeamId($this->bigServerId, $this->uid, $teamId, $roomId);

        $redisPlayerTeam->remPlayerRoomTeamList($this->bigServerId, $this->uid, $roomId, $teamId);

        //获取和房间相关的有效期
        $expireSeconds = M("User_FantasyRoom")->getRoomExpireTime($room['stake_end_time']);

        //减少当前阵容下注数量
        $playerTeam['num'] -= $matchNum;
        $redisPlayerTeam->setPlayerTeamInfo($teamId, array(
            'num' => $playerTeam['num'],
        ), $expireSeconds);


        //减少球员下注量
        $formationList = explode(',', $playerTeam['formation']);
        $playerTeamMdl->updateRoomMemberSelect($roomId, array(), $matchNum, $formationList);

        $result = array(
            'team_id' => $teamId,
            'exchange' => $refundResult,
        );
        return $result;
    }

    /**
     * @desc 触发退出房间下注
     * @param $data array
     */
    public function triggerQuitRoomMatch($data){
        Redis('Queue')->addCrossQueue(Model_Redis_Queue::TYPE_FANTASY, 0, 'quitRoomMatch', $data);
    }

    /**
     * @desc 执行退出房间下注
     * @param $data
     */
    public function queueQuitRoomMatch($data){
        $teamId           = $data['team_id'];
        $roomId           = $data['room_id'];
        $playerId         = $data['player_id'];
        $bigServerId      = $data['server_id'];
        $now              = $data['time'];
        $playerExpireTime = $data['player_expire_time'];

        $matchList = $this->redis->getPlayerMatchTeamRoomList($bigServerId, $playerId, $roomId, $teamId, 0, -1);

        foreach($matchList as $matchId) {
            //开始执行退款操作
            $this->redis->remPlayerMatchTeamRoomList($bigServerId, $playerId, $roomId, $teamId, $matchId);

            $playerMatch = $this->redis->getPlayerMatchInfo($matchId, array('batch_id' ,'batch_no'));

            $matchStr = tt_create_rkey(array($playerMatch['batch_id'] , $playerMatch['batch_no']));
            $this->redis->remPlayerMatchBatchNoTeamRoomList($bigServerId, $playerId, $roomId, $teamId, $matchStr);

            //删除房间下注列表
            $this->redis->remRoomMatchList($roomId, $matchId);

            //更新Match退款时间
            $this->redis->setPlayerMatchInfo($matchId, array(
                'refund_time' => $now,
            ), $playerExpireTime);

            Redis()->commitMulti();
        }
        Redis()->commitMulti();
    }

    /**
     * 获取球员比赛数据
     * @param $memberMatchIdList
     * @param array $fields 必须包含member_id
     * @return array
     */
    public function getFantasyMemberMatchList($memberMatchIdList, array $fields) {
        $list = [];
        $memberMatchList = Redis('FantasyMemberMatch')->getMemberMatchInfos($memberMatchIdList, $fields);
        foreach ($memberMatchList as $memberMatch) {
            $list[$memberMatch['member_id']] = $memberMatch;
        }
        return $list;
    }

    /**
     * @desc 查看他人队伍
     * @param $matchId
     * @return array
     * @throws Exception
     */
    public function viewTeam($matchId) {
        /** @var Model_Redis_FantasyRoom $redisRoom */
        $redisRoom = Redis('FantasyRoom');

        /** @var Model_Redis_FantasyPlayerTeam $redisPlayerTeam */
        $redisPlayerTeam = Redis('FantasyPlayerTeam');

        /** @var Model_User_FantasyPlayerTeam $playerTeamMdl */
        $playerTeamMdl = M("User_FantasyPlayerTeam");

        $matchInfo = $this->redis->getPlayerMatchInfo($matchId);
        if (empty($matchInfo)){
            E(Constant_Status::PARAM_ERROR);
        }

        $roomId = $matchInfo['room_id'];

        //获取玩家队伍信息
        $playerTeam = $redisPlayerTeam->getPlayerTeamInfo($matchInfo['team_id']);
        if(empty($playerTeam['formation'])) {
            E(Constant_Status::FANTASY_TEAM_NOT_EXISTS);
        }

        $teamResult = $playerTeamMdl->getPlayerTeamData(0 , $roomId , explode(',', $playerTeam['formation']));

        $bigServerId = $matchInfo['server_id'];
        $playerId = $matchInfo['player_id'];

        $roomId = $matchInfo['room_id'];
        //获取范特西房间信息
        $roomInfo = $redisRoom->getFantasyRoomInfo($roomId);


        $playerRank = $matchInfo['rank'];
        $viewReward = $viewTotalRewards = array();
        $room = Static_CrossData::getFantasyRoomInfo($roomId);
        if($playerRank  &&  tt_in_reward_zone($room['type'] , $playerRank,$roomInfo['door_rank'])){
            //计算实际获得奖励
            tt_view_total_reward($viewTotalRewards, $matchInfo['reward']);
            tt_view_first_reward($viewReward, $matchInfo['reward']);
        }

        $result = array(
            'player_info'       => $redisRoom->getPlayerInfo($bigServerId, $playerId),
            'team_info'         => $teamResult,
            'reward_info'       => $viewReward,
            'total_reward_info' => $viewTotalRewards,
            'rank'              => $playerRank,
            'last_update_time'  => !empty($matchInfo['update_time']) ? $matchInfo['update_time'] : 0
        );

        return $result;
    }
}

