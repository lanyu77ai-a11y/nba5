<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Room.php
 * 摘    要: 范特西逻辑层
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/11/10
 */

class Model_User_FantasyRoom extends Model_User_Base {
    /** @var Model_Redis_FantasyRoom $redis */
    private $redis;

    private $bigServerId = 0;

    /**
     * 缓存过期时间(房间到期后的延期时间)
     */
    const DELAY_EXPIRE_TIME = 86400 * 3;

    /**
     * 已完赛房间过期时间
     */
    const FINISH_ROOM_EXPIRE_TIME = 86400 * 7;

    /**
     * 房间结算延迟时间(秒)
     */
    const DELAY_FINISH_TIME = 3600;

    /**
     * 非重要数据变更时间
     */
    const NON_IMPORTANT_MATCH_DATA_TIME = 300;

    const PLAYER_MOD_NUMBER = 10; // 玩家群发消息取模（根据玩家量级做相应调整，避免内存溢出）

    //官方奖励抽水
    const PRIZE_COMMISSION = 0.1;

    // 单挑房
    const ROOM_TYPE_PK = 14;

    // 私人房type
    const ROOM_TYPE_PRIVATE = 15;

    //玩家信息有效期
    const PLAYER_INFO_EXPIRE_TIME = 40 * 86400;

    //房间自动创建最大重试次数
    const ROOM_AUTO_CREATE_FAIL_MAX_NUM = 10;

    /**
     * 房间类型对应球员数量
     * @var array
     */
    public static $roomTypeNum = array(
        1 => 5,
        2 => 8,
    );

    /**
     * 首页房间类型
     * 不显示"机器人房"
     * @var array
     */
    public static $indexRoomType = array(
        1 => "新手房",
        2 => "八人房",
        6 => "五人房",
        9 => "活动房",
        10 => "名人房",
        12 => "1V1房",
        13 => "滚盘房",
        15 => "私人房",
    );

    /**
     * 房间类型对应球员人数类型
     * @var array
     */
    public static $roomTypeMemberNum = array(
        2 =>2,
        6 =>1,
    );

    /**
     * 工资帽限制
     * @var array
     */
    public static $teamLimit = array(
        5 => array(
            'salary_cap' => 125, //工资帽限制
            'same_team_num' => 5, //同队球员数量限制
            'auto_last_num' => 1,   //自动匹配最后N个球员(计算最接近的工资)
            'recommend_num' => 1000, //推荐阵容数量
        ),
        8 => array(
            'salary_cap' => 200,
            'same_team_num' => 8,
            'auto_last_num' => 2,
            'recommend_num' => 10000,
        ),
    );

    /**
     * 球场可选择位置
     * @var array
     */
    public static $areaPositions = array(
        'PG' => array(1),
        'SG' => array(2),
        'SF' => array(3),
        'PF' => array(4),
        'C' => array(5),
        'G' => array(1, 2),
        'F' => array(3, 4),
        'UTIL' => array(1, 2, 3, 4, 5),
    );

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('FantasyRoom');
        $this->bigServerId = C('APP_INFO.server_id');
    }

    /**
     * @desc 获取当前大厅显示公共房间列表
     * @param $indexType
     * @param $pageCount
     * @param $lastRoomId
     * @param int $ticketMin
     * @param int $ticketMax
     * @return array
     * @throws Exception
     */
    public function getPublicRoomList($indexType, $pageCount, $lastRoomId, $ticketMin = 0, $ticketMax = 0){
        $now = tt_time();

        $playerFlagTimeInfo = Redis('Flag')->getPlayerFlagTime($this->uid, ['fantasy']);
        $playerFlagTimeInfo['fantasy'] = !empty($playerFlagTimeInfo['fantasy']) ? $playerFlagTimeInfo['fantasy'] : 0;

        //是否有满房(如果当前页有满房或者下一页第一个满房,则更新红点时间)
        $isFull = false;

        //是否最后一页
        $isLastPage = true;

        $rank = 0;
        $currentLastRoomId = 0;

        if($lastRoomId) {
            //获取指定房间ID排名
            $rank = $this->redis->getRankByRoomId($lastRoomId);
        }

        //获取房间列表
        $roomIdList = $this->redis->getRoomList($rank, -1, true);

        /** @var Model_User_FantasyPlayerMatch $playerMatchMdl */
        $playerMatchMdl = M("User_FantasyPlayerMatch");

        //$roomFlagList = M('User_PlayerFlag')->getRoomAddList($now);
        //$player = M('User_Player')->getPlayer()->playerInfo;
        $roomList = array();
        if($roomIdList){
            $count = 0;
            $roomTypeNum = self::$roomTypeMemberNum;
            foreach($roomIdList as $roomId => $endTime){

                $roomTemp = Static_CrossData::getFantasyRoomInfo($roomId);
                if(!$roomTemp) {
                    continue;
                }

                //不是本服要显示的房间
                if(!tt_is_force_source_room($this->serverId, $roomTemp['force_source'])){
                    continue;
                }

                //机器人房间不对玩家显示
                if(tt_is_robot_room($roomTemp['type'])){
                    continue;
                }

                //检查门票数量
                //符合条件
                if(($ticketMin < 0 || ($roomTemp['ticket_num'] >= $ticketMin)) && ($ticketMax < 0 || ($roomTemp['ticket_num'] <= $ticketMax))) {
                }
                else {
                    continue;
                }

                $roomReward = Static_CrossData::getFantasyRewardInfo($roomTemp['reward_id']);

                //获取房间最大奖池数量
                $roomTemp['first_prize'] = $this->getFantasyFirstPrizeInfo(0, $roomReward);
                $roomTemp['first_prize_pool_num'] = $this->getRoomRewardMaxPool($roomTemp);

                //检查房间分类
                if($indexType){
                    if(isset($roomTypeNum[$indexType])) {
                        if($roomTypeNum[$indexType] != $roomTemp['num_type']){
                            continue;
                        }
                    }else {
                        if($roomTemp['type'] != $indexType){
                            continue;
                        }
                    }
                }

                $startTime = $roomTemp['start_time'];
                $stakeEndTime = $roomTemp['stake_end_time'];

                //开放时间内，且有效
                if($now < $startTime || $now >= $stakeEndTime) {
                    continue;
                }

                //进入直播时间
                if(tt_is_room_live_time($roomTemp , $now)){
                    continue;
                }

                //房间已投注数量|奖池总数
                $gameRoom = $this->getFantasyRoomFormatInfo($roomId);
                $gameRoomNum = isset($gameRoom['num']) ? $gameRoom['num'] : 0;

                //满房判断
                if($gameRoomNum >= $roomTemp['max_num']) {
                    $isFull = true;
                }

                //每页会多查找一个下页数据,判断满房和最后一页
                if($count < $pageCount) {
                    $roomTemp['num'] = $gameRoomNum;

                    //当前玩家已投注数量
                    list($playerJoinNum) = $playerMatchMdl->getPlayerJoinRoomNum($roomId, $this->bigServerId, $this->uid);
                    $roomTemp['player_join_num'] = $playerJoinNum;

                    //奖励详情(状态正常)
                    $roomTemp['room_reward'] = $roomReward;
                    $roomTemp['flag'] = isset($roomFlagList[$roomId]) ? 1 : 0;
                    if(tt_is_rolling_room($roomTemp['type'])){
                        $currMatchId = current($roomTemp['match_ids']);
                        $match = Static_CrossData::getFantasyMatchInfo($currMatchId);
                        $roomTemp['match_info'] = array(
                            'id'         => $match['id'],
                            'host_id'    => $match['host_id'],
                            'guest_id'   => $match['guest_id'],
                            'start_time' => $match['start_time'],
                        );
                    }

                    $roomTemp['is_new'] = ($roomTemp['start_time'] > $playerFlagTimeInfo['fantasy']) ? 1 : 0;

                    $roomList[] = $roomTemp;

                    $currentLastRoomId = $roomId;
                }
                else {
                    $isLastPage = false;
                    break;
                }

                ++$count;
            }
        }

        Redis('Flag')->setPlayerFlagTime($this->uid, ['fantasy' => $now], $this->playerExpireTime);

        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'fantasy');

        $result = array(
            'list'                => $roomList,
            'last_room_id'        => $currentLastRoomId,
            'is_last_page'        => $isLastPage,
        );

        return $result;
    }

    /**
     * @desc 获取房间最大奖池数量
     * @param $staticRoom
     * @return int
     */
    public function getRoomRewardMaxPool($staticRoom) {
        $prizePoolNum = 0;
        if(isset($staticRoom['is_prize_dynamic']) && $staticRoom['is_prize_dynamic']) {
            $prizePoolNum = (int)($staticRoom['ticket_num'] * $staticRoom['max_num'] * (1 - self::PRIZE_COMMISSION));
        }
        return $prizePoolNum;
    }

    /**
     * @desc 获取范特西某房间的冠军奖信息
     * @param $rewardId
     * @param $roomReward
     * @return mixed
     * @throws Exception
     */
    public function getFantasyFirstPrizeInfo($rewardId, $roomReward=array()){
        if (empty($roomReward)){
            $roomReward = Static_CrossData::getFantasyRewardInfo($rewardId);
        }

        //奖励第一档为冠军奖
        $rewardDetailId = current($roomReward['reward_detail_ids']);

        $rewardDetailInfo = Static_Data::getRewardDetailInfo($rewardDetailId);

        return tt_get_view_rewards($rewardDetailInfo['awards']);
    }

    /**
     * @desc 更新范特西房间列表
     * @return array|bool|int|string
     * @throws Exception
     */
    public function cronUpdateFantasyRoomList() {
        $time = tt_time();
        $lockKey = tt_create_rkey(array('LOCK:FANTASY_UPDATE_ROOM_LIST'));
        $lockRes = CrossRedis()->addLock($lockKey, 120, false);
        if (!$lockRes){
            return false;
        }

        //本次有新增的服务器组
        $currCreateServerGroup = array();

        //本次有新增直播中的服务器组
        $currLiveServerGroup = array();

        $list = Static_CrossData::getFantasyRoomList($time);
        //获取房间列表
        $roomList = $this->redis->getRoomList();
        $roomTeamList = [];

        //加入赛前房间列表
        foreach($list as $room) {
            //获取指定房间在房间列表的分值
            $roomScore = $this->redis->getRoomScoreByRoomId($room['id']);

            if(!$roomScore && $room['start_time'] <= $time && !tt_is_room_live_time($room , $time)) {
                //添加房间列表
                $this->redis->addRoomList($room['id'], tt_room_add_score($room['stake_end_time'], $room['sort'], $room['type'], $room['ticket_num'], $room['max_num']));

                if (!isset($roomTeamList[$room['team_index_id']])) {
                    $teamIndexInfo = Dao('Static_Cross_FantasyRoomTeamIndex')->findById($room['team_index_id']);
                    //球员比赛数据触发生成
                    $sortMatchIds = explode('|', $teamIndexInfo['value']);
                    unset($sortMatchIds[0]);
                    sort($sortMatchIds);
                    $expireAtTime = $this->getRoomExpireTime($room['stake_end_time']);
                    list($memberSalaries, $memberMatches) = $this->createMemberMatch($sortMatchIds, $expireAtTime, $time);
                    $this->redis->setMemberSalaries($room['team_index_id'], $memberSalaries, $expireAtTime);

                    Redis('FantasyMemberMatch')->setMemberMatchList($room['team_index_id'], $memberMatches, $expireAtTime);
                    $roomTeamList[$room['team_index_id']] = 1;
                }

                if (empty($room['parent_room_id'])){
                    //本次有新增
                    if (!empty($room['force_source'])){
                        $groupIds = explode(',', $room['force_source']);
                        if (!empty($groupIds) && is_array($groupIds)){
                            foreach ($groupIds as $groupId){
                                $currCreateServerGroup[] = $groupId;
                            }
                        }
                    }
                }

                Redis()->commitMulti();
            }

            //获取指定房间在推荐房间列表的分值
            $recommendRoomScore = $this->redis->getRoomRecommendScoreByRoomId($room['id']);

            //推荐房间列表
            if(!$recommendRoomScore && $room['start_time'] <= $time) {
                //添加推荐房间列表
                $this->redis->addRoomRecommendList($room['id'], $room['recommend_sort'].'.'.$room['stake_end_time']);
            }
        }

        //加入直播列表中,删除推荐房间列表
        foreach($roomList as $roomId) {
            $room = Static_CrossData::getFantasyRoomInfo($roomId);
            if(!$room){
                continue;
            }

            //获取和房间相关的有效期
            $expireSeconds = $this->getRoomExpireTime($room['stake_end_time']);

            //获取范特西房间信息
            $roomInfo = $this->getFantasyRoomFormatInfo($roomId);

            $isLiveTime = tt_is_room_live_time($room , $time);
            if($isLiveTime) {
                $score = tt_room_add_score($room['stake_end_time'], $room['sort'], $room['type'], $room['ticket_num'], $room['max_num']);

                //在房间列表中移除指定房间ID
                $this->redis->remRoomList($roomId);

                //在推荐房间列表中移除指定房间ID
                $this->redis->remRoomRecommendList($roomId);

                //添加直播房间列表
                $this->redis->addRoomLiveList($roomId, $score);

                //本次有新增直播中
                if (!empty($room['force_source']) && !$this->redis->getRoomLiveScoreByRoomId($roomId)){
                    $groupIds = explode(',', $room['force_source']);
                    if (!empty($groupIds) && is_array($groupIds)){
                        foreach ($groupIds as $groupId){
                            $currLiveServerGroup[] = $groupId;
                        }
                    }
                }

                $this->redis->remRoomDangerList($roomId);

                if($roomInfo) {
                    $rewardInfo = Static_CrossData::getFantasyRewardInfo($room['reward_id']);
                    $maxNum = $rewardInfo['style'] == 1 ? $roomInfo['num'] : $room['max_num'];
                    $doorRank = Static_CrossData::getFantasyRoomDoorRank($room['reward_id'], $maxNum);
                    $roomInfo['door_rank'] = $doorRank;

                    //设置范特西房间信息
                    $this->redis->setFantasyRoomInfo($roomId, $roomInfo, $expireSeconds);
                }
            }else{
                //未开赛
                //满房则降低排序
                if($roomInfo['num'] >= $room['max_num']) {
                    $fullScore = tt_room_add_score($room['stake_end_time'], $room['sort'], $room['type'], $room['ticket_num'], $room['max_num'], false, true);
                    //添加房间列表
                    $this->redis->addRoomList($roomId, $fullScore);
                }
            }

            if($roomInfo['num'] >= $room['max_num'] && $room['state'] && $time < $room['stake_end_time'] && $room['is_auto_create'] && empty($room['is_auto_create_finish'])){
                //触发自动创建房间
                $this->triggerAutoCreateRoom($roomId);
            }
        }

        //设置最后生成房间时间
        if (!empty($currCreateServerGroup)){
            //加入到新增房间列表(小红点展示)
            foreach ($currCreateServerGroup as $groupId){
                $this->redis->addRoomCreateGroupTimeList($groupId, tt_time());
            }
        }

        //设置最后生成直播中房间时间
        if (!empty($currLiveServerGroup)){
            //加入到新增直播中房间列表(小红点展示)
            foreach ($currLiveServerGroup as $groupId){
                $this->redis->addRoomLiveGroupTimeList($groupId, tt_time());
            }
        }

        //更新快速下注房间ID
        $this->updateQuickRoom();

        CrossRedis()->delLock($lockKey);

        Redis()->commitMulti();
        return $list;
    }


    /**
     * @desc 获取范特西房间信息
     * @param $roomId
     * @return array|bool|int|string
     */
    public function getFantasyRoomFormatInfo($roomId){
        $info = $this->redis->getFantasyRoomInfo($roomId);

        $info['id'] = $info['id'] ?? $roomId;
        $info['num'] = $info['num'] ?? 0;
        $info['ticket_num'] = $info['ticket_num'] ?? 0;
        $info['door_rank'] = $info['door_rank'] ?? 0;
        $info['end_time'] = $info['end_time'] ?? 0;
        $info['close_time'] = $info['close_time'] ?? 0;
        $info['robot_num'] = $info['robot_num'] ?? 0;

        return $info;
    }

    /**
     * @desc 触发自动创建房间
     * @param $roomId int 房间ID
     */
    public function triggerAutoCreateRoom($roomId){
        $data = array(
            'room_id'  => $roomId
        );
        Redis('Queue')->addCrossQueue(Model_Redis_Queue::TYPE_FANTASY, 0, 'autoCreateRoom', $data);
    }

    /**
     * @desc 自动创建房间
     * @param $roomId
     * @return bool
     * @throws Exception
     */
    public function queueAutoCreateRoom($roomId) {
        $lockKey = tt_create_rkey(array('LOCK:FANTASY_AUTO_CREATE_ROOM', $roomId));
        $lockRes = CrossRedis()->addLock($lockKey, 120, false);
        if (!$lockRes){
            return false;
        }

        $origRoomInfo = Static_CrossData::getFantasyRoomInfo($roomId);
        if(empty($origRoomInfo['state'])){
            return false;
        }

        //已经完成复制
        if(!empty($room['is_auto_create_finish'])){
            return false;
        }

        $currTime = tt_time();

        $success = false;
        $addRoomId = Dao('Static_Cross_FantasyRoom')->copy($roomId);
        if($addRoomId) {
            Dao('Static_Cross_FantasyRoom')->updateById($addRoomId, array('parent_room_id' => $roomId));
            Static_CrossResetData::fantasyRoom($addRoomId);
            $staticRoomInfo = Static_CrossData::getFantasyRoomInfo($addRoomId);
            if($staticRoomInfo) {
                $data = array(
                    'id'             => $addRoomId,
                    'start_time'     => $currTime,
                    'stake_end_time' => $staticRoomInfo['stake_end_time'],
                    'state'          => $staticRoomInfo['state'],
                    'sort'           => $staticRoomInfo['sort'],
                    'type'           => $staticRoomInfo['type'],
                    'ticket_num'     => $staticRoomInfo['ticket_num'],
                    'max_num'        => $staticRoomInfo['max_num'],
                    'is_recommend'   => $staticRoomInfo['is_recommend'],
                    'recommend_sort' => $staticRoomInfo['recommend_sort'],
                    'force_source'   => $staticRoomInfo['force_source'],
                    'parent_room_id' => $roomId,
                );
                //更新房间列表
                $this->updateRoomList($data);
                Redis()->commitMulti();
                $success = true;

                //更新为已复制
                Dao('Static_Cross_FantasyRoom')->updateById($roomId, array('is_auto_create_finish' => 1));
                Static_CrossResetData::fantasyRoom($roomId);
            }
        }

        if(empty($success)) {
            //获取最多尝试重连次数
            $failNum = $this->redis->setRoomAutoCreateFailNum($roomId);
            if ($failNum <= self::ROOM_AUTO_CREATE_FAIL_MAX_NUM){
                //触发自动创建房间
                $this->triggerAutoCreateRoom($roomId);
            }

            if($addRoomId) {
                //关闭创建失败的房间
                Dao('Static_Cross_FantasyRoom')->updateById($addRoomId, array('state' => 0, 'create_time' => $currTime));
                //在房间列表中移除指定房间ID(防止已被加入到房间列表中)
                $this->redis->remRoomList($addRoomId);
            }
        }

        CrossRedis()->delLock($lockKey);
        Redis()->commitMulti();
    }

    /**
     * @desc 更新房间列表
     * @param $data
     * @throws Exception
     */
    public function updateRoomList($data) {
        $time = tt_time();

        if($data && $data['start_time'] <= $time) {
            if($data['state']) {
                $score = tt_room_add_score($data['stake_end_time'], $data['sort'], $data['type'], $data['ticket_num'], $data['max_num']);
                //添加房间列表
                $this->redis->addRoomList($data['id'], $score);

                if(isset($data['is_recommend']) && $data['is_recommend']) {
                    //添加推荐房间列表
                    $this->redis->addRoomRecommendList($data['id'], $data['recommend_sort'].'.'.$data['stake_end_time']);
                }

                //获取指定房间在房间列表的分值
                if(empty($data['parent_room_id']) && !empty($data['force_source']) && !$this->redis->getRoomScoreByRoomId($data['id'])) {
                    $groupIds = explode(',', $data['force_source']);
                    if (!empty($groupIds) && is_array($groupIds)){
                        foreach ($groupIds as $groupId){
                            //加入到新增房间列表(小红点展示)
                            $this->redis->addRoomCreateGroupTimeList($groupId, $time);
                        }
                    }
                }
            }
            else {
                //在房间列表中移除指定房间ID
                $this->redis->remRoomList($data['id']);
                //在推荐房间列表中移除指定房间ID
                $this->redis->remRoomRecommendList($data['id']);
            }
            Redis()->commitMulti();
        }

        $this->updateQuickRoom();

        Redis()->commitMulti();
    }


    /**
     * @desc 生成快速加入房间ID
     * @throws Exception
     */
    public function updateQuickRoom() {
        $roomList = $this->redis->getRoomList();

        //获取可快速下注房间列表
        $quickRoomIds = $this->getQuickRoomList($roomList, true);

        //设置可快速下注房间列表
        $this->redis->setQuickRoomIds($quickRoomIds);

        //获取可快速下注房间列表
        $oldQuickRoomIds = $this->getQuickRoomList($roomList, false);

        //设置老的可快速下注房间列表
        $this->redis->setOldQuickRoomIds($oldQuickRoomIds);
    }

    /**
     * @desc 获取可快速下注房间列表
     * @param $roomList
     * @param bool $isNovice 是否新用户
     * @return array
     * @throws Exception
     */
    private function getQuickRoomList($roomList, $isNovice = true) {
        $dateRoomList = array();
        $i = 0;
        foreach($roomList as $roomId) {
            $i++;
            $staticRoomInfo = Static_CrossData::getFantasyRoomInfo($roomId);
            if(empty($staticRoomInfo)){
                continue;
            }
            if(isset(self::$roomTypeNum[$staticRoomInfo['num_type']]) && self::$roomTypeNum[$staticRoomInfo['num_type']] != 5) {
                continue;
            }

            //房间最大下注人数太少,需要过滤掉
            if($staticRoomInfo['max_num'] && $staticRoomInfo['max_num'] <= 10) {
                continue;
            }

            //老用户去除新手房
            if(empty($isNovice) && $staticRoomInfo['is_novice']) {
                continue;
            }

            if($staticRoomInfo['max_num']) {
                $gameRoomInfo = $this->getFantasyRoomFormatInfo($roomId);
                if($gameRoomInfo['num'] >= $staticRoomInfo['max_num']) {
                    continue;
                }
            }

            $date = date('Ymd', $staticRoomInfo['stake_end_time']);
            $dateRoomList[$date][$roomId] = (float)($staticRoomInfo['ticket_num'].'.'.$i);
        }

        $quickRoomIds = array();
        if($dateRoomList) {
            ksort($dateRoomList);
            foreach($dateRoomList as $date => $ticketRoomList) {
                asort($ticketRoomList);
                foreach($ticketRoomList as $roomId => $ticketNum) {
                    $quickRoomIds[] = $roomId;
                    if(count($quickRoomIds) >= 3) {
                        break 2;
                    }
                }
            }
        }
        return $quickRoomIds;
    }

    /**
     * 计划任务更新所有直播房间比分(2分钟执行1次)
     * @return bool
     */
    public function cronUpdateScore() {
        $roomList = $this->redis->getLiveRoomRevList();
        if (!$roomList) {
            return false;
        }

        $date = date('Ymd');

        //获取今日比赛球员范特西分
        $memberMatchList = Dao('Static_Cross_FantasyMemberMatch')->query('date = ?', $date);
        foreach ($memberMatchList as $item) {
            Redis('FantasyMemberMatch')->setMemberMatchInfo($item['member_id'], $item['match_id'], $item);
            Redis()->commitMulti();
        }

        foreach ($roomList as $roomId) {
            $data = [
                'room_id'  => $roomId
            ];
            Redis('Queue')->addCrossQueue(Model_Redis_Queue::TYPE_FANTASY, $roomId, 'updateRoomScore', $data);
            Redis()->commitMulti();
        }

        return true;
    }

    /**
     * 获取房间当前奖池数量
     * @param $staticRoom
     * @param $roomNum
     * @return int
     */
    private function getRoomRewardNowPool($staticRoom, $roomNum) {
        $prizePoolNum = 0;
        if(isset($staticRoom['is_prize_dynamic']) && $staticRoom['is_prize_dynamic']) {
            $prizePoolNum = (int)($staticRoom['ticket_num'] * $roomNum * (1 -  0.1));
        }
        return $prizePoolNum;
    }

    /**
     * @param $staticRoomInfo
     * @param $roomNum
     * @return array
     * @throws Exception
     */
    private function getRankRewardList($staticRoomInfo, $roomNum) {
        $rewardInfo = Static_CrossData::getFantasyRewardInfo($staticRoomInfo['reward_id']);
        $maxNum = $rewardInfo['style'] == 1 ? $roomNum : $staticRoomInfo['max_num'];
        $rangeInfo = Static_CrossData::getFantasyRewardRangeInfo($rewardInfo['reward_range_id']);
        $poolNum = 0;
        if(isset($staticRoomInfo['is_prize_dynamic']) && $staticRoomInfo['is_prize_dynamic']) {
            $poolNum = $this->getRoomRewardNowPool($staticRoomInfo, $roomNum);
        }

        $rankRewards = array();
        //奖励档位分区间
        $lastRange = 0;
        $start = 0;
        foreach ($rangeInfo['ranges'] as $rangeKey => $range) {
            $ranks = explode(':', $range);
            if (count($ranks) > 1) {
                list($start, $end) = $ranks;
            } else {
                $start += 1;
                $end = ceil($maxNum * ($range + $lastRange));
                $lastRange += $range;
            }

            $detailId = $rewardInfo['reward_detail_ids'][$rangeKey];
            $rewardDetail = Static_CrossData::getRewardDetailInfoByPool($detailId, $poolNum);

            $rewards = array();
            foreach($rewardDetail['awards'] as $k => $reward) {
                if (isset(Constant_HashMap::$resourceDes[$reward[0]])) {
                    if(!isset($rewards[$reward[0]])) {
                        $rewards[$reward[0]] = 0;
                    }
                    $rewards[$reward[0]] += $reward[2];
                } else {
                    if(!isset($rewards[$reward[0]][$reward[1]])) {
                        $rewards[$reward[0]][$reward[1]] = 0;
                    }
                    $rewards[$reward[0]][$reward[1]] += $reward[2];
                }
            }

            for($i=$start; $i<=$end; $i++) {
                $rankRewards[$i] = $rewards;
            }
            $start = $end;
        }

        return $rankRewards;
    }

    /**
     * 更新房间的投注比分
     * @param $roomId
     * @return bool
     * @throws Exception
     */
    public function queueUpdateRoomScore($roomId) {
        $staticRoomInfo = Static_CrossData::getFantasyRoomInfo($roomId);
        if (!$staticRoomInfo) {
            return false;
        }

        $nowTime = tt_time();
        $roomInfo = $this->redis->getFantasyRoomInfo($roomId, ['end_time', 'num']);

        //房间人数不足处理
        if(empty($staticRoomInfo['is_open']) && $staticRoomInfo['min_num']) {
            if((int)$roomInfo['num'] < $staticRoomInfo['min_num']) {
                $staticRoomInfo['state'] = 0;
                $this->closeRoom($staticRoomInfo, $nowTime);
                return false;
            }
        }

        //结算前5分钟停止更新排名
        if(!empty($roomInfo['end_time']) && $nowTime >= $roomInfo['end_time'] + self::DELAY_FINISH_TIME - self::NON_IMPORTANT_MATCH_DATA_TIME) {
            return false;
        }

        $memberMatches = Redis('FantasyMemberMatch')->getMemberMatchList($staticRoomInfo['team_index_id']);
        if (!$memberMatches) {
            return false;
        }
        $memberScores = [];
        $memberMatchList = Redis('FantasyMemberMatch')->getMemberMatchInfos($memberMatches, ['member_id', 'score']);
        foreach ($memberMatchList as $item) {
            $memberScores[$item['member_id']] = $item['score'];
        }
        if (!$memberScores) {
            return false;
        }

        $lockKey = "LOCK:FANTASY_ROOM_UPDATE_SCORE:".$roomId;
        if (!CrossRedis()->addLock($lockKey)) {
            return false;
        }

        //比赛是否结束
        $finish = true;
        foreach($staticRoomInfo['match_ids'] as $matchId) {
            $staticMatchInfo = Static_CrossData::getFantasyMatchInfo($matchId);
            //比赛未结束 || 球员数据是否更新完毕
            if($staticMatchInfo['state'] < 3 || $staticMatchInfo['member_state'] < 3) {
                $finish = false;
                break;
            }
        }

        $isSameRank = false;
        if($staticRoomInfo['is_same_rank']) {
            $isSameRank = true;
        }

        $list = Redis('FantasyPlayerMatch')->getRoomMatchRevList($roomId, 0, -1);
        $maxRank = count($list) + 1;
        $maxLen = strlen($maxRank);
        $playerTeamMatchList = [];
        $count = 100;
        for ($i = 0; $i < ceil(count($list) / $count); $i++) {
            $matchIds = array_slice($list, $i * $count, $count);
            $playerMatches = Redis('FantasyPlayerMatch')->getPlayerMatchInfos($matchIds, ['team_id', 'update_time']);
            foreach ($playerMatches as $k => $playerMatch) {
                $matchId = $matchIds[$k];
                if (!isset($playerTeamMatchList[$playerMatch['team_id']])) {
                    $playerTeamMatchList[$playerMatch['team_id']] = [];
                }
                $playerTeamMatchList[$playerMatch['team_id']][] = ['update_time' => $playerMatch['update_time'], 'match_id' => $matchId];
            }
        }

        $formationList = $sameScores = $sameRankRewardList = [];
        $playerTeamIds = array_keys($playerTeamMatchList);
        for ($i = 0; $i < ceil(count($playerTeamIds) / $count); $i++) {
            $teamIds = array_slice($playerTeamIds, $i * $count, $count);
            $playerTeams = Redis('FantasyPlayerTeam')->getPlayerTeamInfos($teamIds, ['formation']);
            foreach ($playerTeams as $k => $playerTeam) {
                //同一组球员直接使用相同积分
                if(!isset($formationList[$playerTeam['formation']])) {
                    $teamScore = 0;
                    foreach(explode(',', $playerTeam['formation']) as $memberId) {
                        $teamScore += $memberScores[$memberId] ?? 0;
                    }
                    $formationList[$playerTeam['formation']] = sprintf("%.1f", $teamScore);
                } else {
                    $teamScore = $formationList[$playerTeam['formation']];
                }

                $rankScore = (int)(round($teamScore * 10));
                if (!isset($sameScores[$rankScore])) {
                    $sameScores[$rankScore] = [];
                }

                $sameScores[$rankScore] = array_merge($sameScores[$rankScore], $playerTeamMatchList[$teamIds[$k]]);
            }
            Redis()->commitMulti();
        }

        $rankRewardList = $this->getRankRewardList($staticRoomInfo, $roomInfo['num']);

        $rank = $showRank = 0;
        krsort($sameScores);
        foreach ($sameScores as $rankScore => $matchList) {
            array_multisort(array_column($matchList, 'update_time'), SORT_ASC, array_column($matchList, 'match_id'), SORT_ASC, $matchList);
            $showRank++;
            foreach ($matchList as $matchInfo) {
                $rank++;
                $viewRank = $isSameRank ? $showRank : $rank;

                if(!isset($sameRankRewardList[$viewRank])) {
                    $reward = $this->getSameRankRewards($rankRewardList, $viewRank, $isSameRank ? count($matchList) : 1);
                    $sameRankRewardList[$viewRank] = $reward;
                } else {
                    $reward = $sameRankRewardList[$viewRank];
                }

                $updateScore = sprintf("%0".$maxLen."d", $maxRank - $rank);
                Redis('FantasyPlayerMatch')->addRoomMatchList($roomId, $matchInfo['match_id'], $rankScore.$updateScore);
                Redis('FantasyPlayerMatch')->setPlayerMatchInfo($matchInfo['match_id'], ['score' => $rankScore / 10, 'rank' => $viewRank, 'reward' => $reward]);
                Redis()->commitMulti();
            }
            $showRank += count($matchList) - 1;
        }

        $updateTime = tt_time();
        $roomInfo['update_time'] = $updateTime;
        if($finish) {
            //房间比赛结束时间
            if(empty($roomInfo['end_time'])) {
                $roomInfo['end_time'] = $updateTime;
            }
        }
        $this->redis->setFantasyRoomInfo($roomId, $roomInfo);
        CrossRedis()->delLock($lockKey);
        Redis()->commitMulti();
        return true;
    }

    /**
     * 范特西房间结算检测
     * @return bool
     * @throws Exception
     */
    public function cronCheckFinishRooms() {
        if (!C('IS_CROSS_SERVER')) {
            return false;
        }
        $roomList = $this->redis->getLiveRoomRevList();
        if (!$roomList) {
            return false;
        }

        $nowTime = tt_time();
        $endTime = $nowTime - 3600;

        foreach($roomList as $roomId) {
            $staticRoom = Static_CrossData::getFantasyRoomInfo($roomId);
            if (!$staticRoom) {
                continue;
            }

            $gameRoom = $this->redis->getFantasyRoomInfo($roomId, ['end_time', 'finish_time']);
            if(!(!empty($gameRoom['end_time']) && $gameRoom['end_time'] <= $endTime)) {
                continue;
            }

            if ($gameRoom['finish_time']) {
                continue;
            }

            $serverPidList = tt_get_server_pid_by_group($staticRoom['force_source']);
            foreach ($serverPidList as $serverPid) {
                $this->redis->addFinishingRoomList($serverPid, $roomId, $gameRoom['end_time']);
            }

            $score = tt_room_add_score($staticRoom['stake_end_time'], $staticRoom['sort'], $staticRoom['type'],
                $staticRoom['ticket_num'], $staticRoom['max_num'], true);
            Redis('FantasyRoom')->addRoomFinishList($roomId, $score);
            Redis('FantasyRoom')->remLiveRoomList($roomId);
            $this->redis->setFantasyRoomInfo($roomId, ['finish_time' => $nowTime]);
            //更新房间状态为已结算(只做后台显示使用,不能用于逻辑处理)
            Dao('Static_Cross_FantasyRoom')->updateById($roomId, array('state' => 9));
            Static_CrossResetData::fantasyRoom($roomId);
            Redis()->commitMulti();
        }
        return true;
    }

    /**
     * 批量结算本大区房间
     */
    public function cronFinishRooms() {
        $serverPid = C("APP_INFO.server_id");
        $roomList = $this->redis->getFinishingRoomList($serverPid);
        foreach ($roomList as $roomId) {
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $roomId, 'finishRoom', ['room_id' => $roomId]);
        }
        Redis()->commitMulti();
    }

    /**
     * 结算单个房间
     * @param $roomId
     * @return bool
     * @throws Exception
     */
    public function queueFinishRoom($roomId) {
        $serverPid = C("APP_INFO.server_id");
        $gameRoom = $this->redis->getFantasyRoomServerInfo($roomId, $serverPid, ['finish_time']);
        if ($gameRoom['finish_time']) {
            return false;
        }

        $staticRoomInfo = Static_CrossData::getFantasyRoomInfo($roomId);
        if (!$staticRoomInfo) {
            return false;
        }

        $lockKey = 'LOCK:FANTASY_FINISH_ROOM:'.$serverPid.':'.$roomId;
        $lockResult = CrossRedis()->addLock($lockKey, 86400, false);
        if (!$lockResult) {
            return false;
        }

        $nowTime = tt_time();

        $playerRewardList = $playerMaxScoreList = [];
        $list = Redis('FantasyPlayerMatch')->getRoomMatchList($roomId, 0, -1);
        $count = 100;

        //范特西消耗
        $costArr = array();

        $playerMatchList = array();

        for ($i = 0; $i < ceil(count($list) / $count); $i++) {
            $matchIds = array_slice($list, $i * $count, $count);
            $playerMatches = Redis('FantasyPlayerMatch')->getPlayerMatchInfos($matchIds, ['reward', 'server_id', 'player_id', 'score', 'update_time']);
            foreach ($playerMatches as $k => $playerMatch) {
                //只处理本服的玩家
                if ($playerMatch['server_id'] != $serverPid) {
                    continue;
                }

                //范特西消耗
                if (isset($costArr[$playerMatch['player_id']])){
                    $costArr[$playerMatch['player_id']]++;
                }else{
                    $costArr[$playerMatch['player_id']] = 1;
                }

                //排行榜
                if (!isset($playerMaxScoreList[$playerMatch['player_id']]) || $playerMatch['score'] > $playerMaxScoreList[$playerMatch['player_id']]['score']) {
                    $playerMaxScoreList[$playerMatch['player_id']] = [
                        'score' => $playerMatch['score'],
                        'server_id' => $playerMatch['server_id'],
                    ];
                }

                $matchId = $matchIds[$k];
                Redis('FantasyPlayerMatch')->setPlayerMatchInfo($matchId, ['reward_time' => $nowTime]);

                if (!$playerMatch['reward']) {
                    continue;
                }

                $reward = json_decode($playerMatch['reward'], true);
                if(!isset($playerRewardList[$playerMatch['player_id']])) {
                    $playerRewardList[$playerMatch['player_id']] = [];
                }
                tt_reward_to_exchange2($reward['total'], $playerRewardList[$playerMatch['player_id']]);

                //同一个房间，不同注，以最晚的时间为准
                if (empty($playerMatchList[$playerMatch['player_id']]) || $playerMatch['update_time'] > $playerMatchList[$playerMatch['player_id']]['update_time']){
                    $playerMatchList[$playerMatch['player_id']] = $playerMatch;
                }

            }
            Redis()->commitMulti();
        }

        $kingStageInfo = $itemIdList = array();
        //如果房间是范特西之王，并且在有效活动阶段内
        if (!empty($staticRoomInfo['king_stage_id'])){
            $kingStageInfo = Static_CrossData::getFantasyKingStageInfo($staticRoomInfo['king_stage_id']);
            $itemIdList = Static_Data::getItemListByType(Constant_Param::ITEM_TYPE_FANTASY_KING);
        }

        //范特西之王排行榜
        $kingPlayerIdArr = array();

        /** @var Model_User_Player $userModel */
        $userModel = M('User_Player');
        foreach($playerRewardList as $playerId => $totalRewards) {
            Redis()->clear();
            $userModel->setPlayerId($playerId)->exchange($totalRewards, 1);

            //$staticRoomInfo 奖励道具
            if (!empty($kingStageInfo) && !empty($totalRewards['items'])){
                foreach ($totalRewards['items'] as $itemId => $itemNum){
                    if (!empty($itemIdList) && in_array($itemId, $itemIdList) && !empty($playerMatchList[$playerId])){
                        $playerMatchInfo = $playerMatchList[$playerId];
                        $kingPlayerIdArr[$playerId] = array('stage_id' => $kingStageInfo['id'], 'server_id' => $playerMatchInfo['server_id'], 'player_id' => $playerId, 'item_id' => $itemId, 'show_end_time' => $kingStageInfo['show_end_time']);
                    }
                }
            }

            //删除领奖中心缓存
            Redis('PlayerFantasy')->deletePlayerRoomRewardList($this->bigServerId, $this->uid);

            //范特西最后领奖时间
            Redis('Flag')->setPlayerFlagTime($playerId, ['fantasy_last_reward_time' => $nowTime], $this->playerExpireTime);

            Redis()->commitMulti();
        }

        $this->redis->setFantasyRoomServerInfo($serverPid, $roomId, ['finish_time' => tt_time()], $this->getRoomExpireTime($staticRoomInfo['stake_end_time']));
        $this->redis->remFinishingRoomList($serverPid, $roomId);
        Redis()->commitMulti();

        //排行榜
        foreach ($playerMaxScoreList as $playerId => $playerScore) {
            M('User_FantasyRank')->writeRankList($playerScore['server_id'], $playerId, $staticRoomInfo['num_type'], $playerScore['score'], $nowTime);
            Redis()->commitMulti();
        }

        //计入范特西消耗
        if (!empty($costArr)){
            foreach ($costArr as $playerId => $joinNum){
                if ($staticRoomInfo['ticket_type'] == Constant_Param::AWARD_TYPE_ITEM){
                    //道具消费活动
                    M('Common_Tracer')->activity(array(
                        Constant_Param::ACTIVITY_ITEM_COST_TIMES => intval($joinNum * $staticRoomInfo['ticket_num']),
                    ), $playerId, $nowTime, array(
                        Constant_Param::ACTIVITY_ITEM_COST_TIMES => $staticRoomInfo['ticket_item_id'],
                    ));
                }else{
                    //资源消耗活动
                    M('Common_Tracer')->resourceActivity(1, $staticRoomInfo['ticket_type'], $playerId, intval($joinNum * $staticRoomInfo['ticket_num']), $nowTime);
                }
                Redis()->commitMulti();
            }
        }

        //范特西之王排行榜
        if (!empty($kingPlayerIdArr)){
            foreach ($kingPlayerIdArr as $playerId => $kingPlayerInfo){
                M('User_FantasyRank')->addKingRank($kingPlayerInfo['stage_id'], $kingPlayerInfo['server_id'], $kingPlayerInfo['player_id'], $kingPlayerInfo['item_id'], $kingPlayerInfo['show_end_time']);
                Redis()->commitMulti();
            }
        }

        Redis()->commitMulti();

        return true;
    }

    /**
     * 房间列表结算
     * @return bool
     * @throws Exception
     */
    public function cronCloseRooms() {
        $serverPid = C("APP_INFO.server_id");
        $roomList = $this->redis->getCloseRoomList($serverPid);

        foreach($roomList as $roomId) {
            $staticRoom = Static_CrossData::getFantasyRoomInfo($roomId);
            if (!$staticRoom) {
                continue;
            }

            $gameRoom = $this->redis->getFantasyRoomInfo($roomId, ['close_time']);
            if(!$gameRoom['close_time']) {
                continue;
            }

            $gameRoomServer = $this->redis->getFantasyRoomServerInfo($serverPid, $roomId, ['close_time']);
            if ($gameRoomServer['close_time']) {
                continue;
            }

            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $roomId, 'closeRoom', ['room_id' => $roomId]);
            Redis()->commitMulti();
        }
        return true;
    }

    /**
     * 关闭房间
     * @param $roomId
     * @return bool
     * @throws Exception
     */
    public function queueCloseRoom($roomId) {
        $serverPid = C("APP_INFO.server_id");

        $gameRoomServer = $this->redis->getFantasyRoomServerInfo($serverPid, $roomId, ['finish_time', 'close_time']);
        if ($gameRoomServer['finish_time'] || $gameRoomServer['close_time']) {
            return false;
        }
        $staticRoomInfo = Static_CrossData::getFantasyRoomInfo($roomId);
        //必须关闭的房间才能执行退款
        if (!$staticRoomInfo || !$staticRoomInfo['close_time']) {
            return false;
        }

        $lockKey = 'LOCK:FANTASY_CLOSE_ROOM:'.$serverPid.':'.$roomId;
        $lockResult = CrossRedis()->addLock($lockKey, 86400, false);
        if (!$lockResult) {
            return false;
        }

        $nowTime = tt_time();
        $list = Redis('FantasyPlayerMatch')->getRoomMatchList($roomId, 0, -1);
        $count = 100;
        $playerList = $playerMatchBatchList = [];
        for ($i = 0; $i < ceil(count($list) / $count); $i++) {
            $matchIds = array_slice($list, $i * $count, $count);
            $playerMatches = Redis('FantasyPlayerMatch')->getPlayerMatchInfos($matchIds, ['server_id', 'player_id', 'batch_id', 'team_id']);
            foreach ($playerMatches as $k => $playerMatch) {
                //只处理本服的玩家
                if ($playerMatch['server_id'] != $serverPid) {
                    continue;
                }

                $matchId = $matchIds[$k];
                Redis('FantasyPlayerMatch')->setPlayerMatchInfo($matchId, ['refund_time' => $nowTime]);
                if ($playerMatch['batch_id'] && !isset($playerMatchBatchList[$playerMatch['batch_id']])) {
                    $playerMatchBatchList[$playerMatch['batch_id']] = $playerMatch['batch_id'];
                    Redis('FantasyPlayerMatch')->delRoomMatchBatchNoList($playerMatch['batch_id']);
                }

                if(!isset($playerList[$playerMatch['player_id']][$playerMatch['team_id']])) {
                    $playerList[$playerMatch['player_id']][$playerMatch['team_id']] = 0;
                }
                $playerList[$playerMatch['player_id']][$playerMatch['team_id']]++;
            }
            Redis()->commitMulti();
        }

        $message = Static_Data::getMessageById(Constant_Param::MESSAGE_ROOM_DISSOLVE_ID);
        foreach($playerList as $playerId => $teams) {
            Redis()->clear();
            $matchNum = 0;
            $this->setPlayerId($playerId);
            foreach($teams as $teamId => $num) {
                //更新已存阵容下注次数
                Redis('FantasyPlayerTeam')->zIncrByPlayerTeamIndex($this->bigServerId, $this->uid, $staticRoomInfo['team_index_id'], $teamId, -$matchNum, $this->playerExpireTime);

                //玩家阵容列表
                Redis('FantasyPlayerTeam')->zIncrByPlayerTeam($this->bigServerId, $this->uid, $teamId, -$matchNum, $this->playerExpireTime);

                Redis('FantasyPlayerTeam')->remPlayerRoomListByTeamId($this->bigServerId, $this->uid, $teamId, $roomId);

                Redis('FantasyPlayerTeam')->remPlayerRoomTeamList($this->bigServerId, $this->uid, $roomId, $teamId);
                $matchNum += $num;
            }

            $exchange = [];
            $rewards = [[$staticRoomInfo['ticket_type'], $staticRoomInfo['ticket_item_id'], $staticRoomInfo['ticket_num'] * $matchNum]];

            //退换玩家门票
            tt_reward_to_exchange($rewards, $exchange);
            M('User_Player')->exchange($exchange);

            //房间关闭：消息通知玩家
            M('User_Message')->createPlayerMessage($message, [date('Y-m-d', $staticRoomInfo['stake_time']), $staticRoomInfo['name']]);
            Redis()->commitMulti();
        }

        $this->redis->setFantasyRoomServerInfo($serverPid, $roomId, ['close_time' => tt_time()], $this->getRoomExpireTime($staticRoomInfo['stake_end_time']));
        $this->redis->remCloseRoomList($serverPid, $roomId);

        Redis()->commitMulti();

        return true;
    }

    private function getServerIdList() {
        $list = [];
        $serverList = Static_Data::getServerList();
        foreach ($serverList as $item) {
            $list[$item['id']] = $item['id'];
        }
        return $list;
    }

    /**
     * 生成球员比赛数据(范特西房间对外时触发)
     * @param $matchIds
     * @param $expireAtTime
     * @param $nowTime
     * @return array
     */
    private function createMemberMatch($matchIds, $expireAtTime, $nowTime) {
        $memberSalaries = [];
        $memberMatches = [];
        foreach ($matchIds as $matchId) {
            $matchInfo = Dao('Static_Cross_FantasyMatch')->find('id = ?', $matchId);
            if ($matchInfo) {
                $matchInfo['date'] = date('Ymd', $matchInfo['start_time']);
                $memberList = Dao('Static_Cross_FantasyMemberExtra')->query('team_id in ('.implode(',', [$matchInfo['host_id'], $matchInfo['guest_id']]).') and is_show = ?', [1], ['id', 'salary', 'salary_offset', 'team_id']);
                foreach ($memberList as $member) {
                    $memberMatch = Dao('Static_Cross_FantasyMemberMatch')->find('match_id = ? and member_id = ?', [$matchId, $member['id']]);
                    if (!$memberMatch) {
                        $memberMatch = array_merge(Dao('Static_Cross_FantasyMemberMatch')->defaultFields(), [
                            'match_id' => $matchId,
                            'member_id' => $member['id'],
                            'salary' => $member['salary'] + $member['salary_offset'],
                            'team_id' => $member['team_id'],
                            'season' => $matchInfo['season'],
                            'date' => $matchInfo['date'],
                            'create_time' => $nowTime,
                        ]);
                        $id = Dao('Static_Cross_FantasyMemberMatch')->insert($memberMatch);
                        $memberMatch['id'] = $id;
                        Static_CrossResetData::fantasyMemberMatchInfo($matchInfo['season'], $member['id'], $matchId, $member['team_id']);
                    }

                    Redis('FantasyMemberMatch')->setMemberMatchInfo($member['id'], $matchId, $memberMatch, $expireAtTime);

                    $memberMatches[$member['id']] = $matchId;
                    $memberSalaries[$member['id']] = $memberMatch['salary'];
                }
            }
        }

        return [$memberSalaries, $memberMatches];
    }

    /**
     * 关闭房间(GM或者人数不足时调用)
     * @param $room
     * @param $time
     * @return bool
     * @throws Exception
     */
    public function closeRoom($room, $time) {
        if (!empty($room['state'])) {
            return false;
        }
        //房间状态更新为关闭
        Dao('Static_Cross_FantasyRoom')->updateById($room['id'], ['state' => 0, 'close_time' => $time]);
        Static_CrossResetData::fantasyRoom($room['id']);
        $this->redis->setFantasyRoomInfo($room['id'], ['close_time' => $time], $this->getRoomExpireTime($room['stake_end_time']));
        $this->redis->remRoomList($room['id']);
        $this->redis->remLiveRoomList($room['id']);

        $serverPidList = tt_get_server_pid_by_group($room['force_source']);
        foreach ($serverPidList as $serverPid) {
            $this->redis->addCloseRoomList($serverPid, $room['id'], $time);
        }

        Redis()->commitMulti();
        return true;
    }

    /**
     * @desc 触发生成快速加入房间ID
     */
    public function triggerUpdateQuickRoom(){
        $data = array();
        Redis('Queue')->addCrossQueue(Model_Redis_Queue::TYPE_FANTASY, 0, 'updateQuickRoom', $data);
    }

    /**
     * @desc 生成快速加入房间ID
     * @throws Exception
     */
    public function queueUpdateQuickRoom() {
        $lockKey = tt_create_rkey(array('LOCK:FANTASY_UPDATE_QUICK_ROOM'));
        $lockRes = CrossRedis()->addLock($lockKey, 120, false);
        if (!$lockRes){
            return false;
        }

        //获取房间列表
        $roomList = $this->redis->getRoomList(0 , -1);

        //获取可快速下注房间列表
        $quickRoomIds = $this->getQuickRoomList($roomList, true);

        //设置可快速下注房间列表
        $this->redis->setQuickRoomIds($quickRoomIds);

        $oldQuickRoomIds = $this->getQuickRoomList($roomList, false);

        //设置老的可快速下注房间列表
        $this->redis->setOldQuickRoomIds($oldQuickRoomIds);

        CrossRedis()->delLock($lockKey);

        Redis()->commitMulti();
    }

    /**
     * @desc 获取快速加入房间
     * @return array
     * @throws Exception
     */
    public function getQuickRoomId() {
        /** @var Model_User_FantasyPlayerMatch $playerMatchMdl */
        $playerMatchMdl = M("User_FantasyPlayerMatch");


        list($isNewComer) = M('User_Player')->checkNewComer();
        if($isNewComer) {
            //获取可快速下注房间列表
            $quickRoomIds = $this->redis->getQuickRoomIds();
        } else {
            //获取老的可快速下注房间列表
            $quickRoomIds = $this->redis->getOldQuickRoomIds();
        }

        $quickRoomId = 0;
        if($quickRoomIds) {
            //$player = M('User_Player')->getPlayer()->playerInfo;
            foreach($quickRoomIds as $roomId) {
                //获取当前玩家参与某个房间总次数
                list($playerJoinNum) = $playerMatchMdl->getPlayerJoinRoomNum($roomId, $this->bigServerId, $this->uid);

                $staticRoomInfo = Static_CrossData::getFantasyRoomInfo($roomId);
                //玩家可最大下注数量
                //M('User_PlayerVipPrivilege')->room($staticRoomInfo, $player['vip']);
                if(empty($staticRoomInfo['player_max_num']) || $staticRoomInfo['player_max_num'] > $playerJoinNum) {
                    $quickRoomId = $roomId;
                    break;
                }
            }
        }

        $result = array(
            'room_id' => $quickRoomId,
        );
        return $result;
    }

    /**
     * @desc 进入房间
     * @param $roomId
     * @return array
     * @throws Exception
     */
    public function enterCheck($roomId) {
        /** @var Model_Redis_FantasyPlayerMatch $redisPlayerMatch */
        $redisPlayerMatch = Redis('FantasyPlayerMatch');

        $now = tt_time();
        $staticRoom = Static_CrossData::getFantasyRoomInfo($roomId);
;
        //查无此房间
        if(!$staticRoom) {
            E(Constant_Status::FANTASY_ROOM_NOT_EXISTS);
        }

        //不是本服要显示的房间
        if(!tt_is_force_source_room($this->serverId, $staticRoom['force_source'])){
            E(Constant_Status::FANTASY_ROOM_NOT_EXISTS);
        }

        //房间已关闭
        if(!$staticRoom['state'] || (isset($staticRoom['is_lock']) && $staticRoom['is_lock'])){
            E(Constant_Status::FANTASY_ROOM_CLOSED);
        }

        //房间未开放或已截止
        if($now < $staticRoom['start_time'] || $now < $staticRoom['stake_time'] || $now > $staticRoom['stake_end_time']){
            E(Constant_Status::FANTASY_ROOM_OUT_OF_DATE);
        }

        //房间是否已达人数上限
        $gameRoom = $this->getFantasyRoomFormatInfo($roomId);
        if($gameRoom['num'] >= $staticRoom['max_num']) {
            E(Constant_Status::FANTASY_ROOM_FULL_OF_PLAYERS);
        }

        // 房间是否是新手房
        if (isset($staticRoom['is_novice']) && $staticRoom['is_novice']){
            // 玩家是否是新手
            list($isNewComer) = M('User_Player')->checkNewComer();

            if (!$isNewComer) {
                E(Constant_Status::FANTASY_ROOM_PLAYER_IS_NOT_NOVICE);
            }
        }

        if($gameRoom['num'] >= $staticRoom['max_num']) {
            E(Constant_Status::FANTASY_ROOM_SOON_FULL_OF);
        }

        $serverPlayerId = tt_server_player($this->bigServerId, $this->uid);
        //获取当前玩家参与某个房间总次数
        $matchCount = $redisPlayerMatch->getRoomMatchScoreByPlayerId($roomId, $serverPlayerId);

        //超过单个玩家最大下注数量
        if ($matchCount >= $staticRoom['player_max_num']) {
            if(empty($staticRoom['player_extra_num'])) {
                E(Constant_Status::FANTASY_ROOM_OUT_OF_PLAYER_TOP);
            }

            //额外下注上限判断
            $extraMatchCount = $redisPlayerMatch->getRoomExtraMatchScoreByPlayerId($roomId, $serverPlayerId);
            $extraMatchNum = $matchCount - $staticRoom['player_max_num'];
            if($extraMatchCount + $extraMatchNum > $staticRoom['player_extra_num']) {
                E(Constant_Status::FANTASY_ROOM_OUT_OF_PLAYER_TOP);
            }
        }

        $result = array();
        return $result;
    }

    /**
     * 获取当前房间中某个球员被选择率
     * @param $roomId
     * @param $memberId
     * @param $totalNum
     * @return float
     */
    public function getMemberSelectedProb($roomId,$memberId,$totalNum){
        //获取房间球员列表指定球员分数
        $id = $this->redis->getRoomMemberScoreByMemberId($roomId, $memberId);

        $num = 0;
        if($id) {
            $info = $this->redis->getRoomMemberInfo($id);

            if ($info) {
                $num = $info['num'];
            }
        }
        return $num / $totalNum;
    }

    /**
     * 房间详情|奖金分配|赛事对阵|参与玩家
     * @param $roomId
     * @return array
     * @throws Exception
     */
    public function getRoomDetail($roomId){
        $room = Static_CrossData::getFantasyRoomInfo($roomId);
        if (empty($room)){
            E(Constant_Status::FANTASY_ROOM_NOT_EXISTS);
        }

        //不是本服要显示的房间
        if(!tt_is_force_source_room($this->serverId, $room['force_source'])){
            E(Constant_Status::FANTASY_ROOM_NOT_EXISTS);
        }

        $result = array();
        $gameRoom = $this->getFantasyRoomFormatInfo($roomId);
        $room['num'] = $gameRoom['num'];
        //$prizePoolMaxNum = $this->getRoomRewardMaxPool($room);

        $room['first_prize'] = $this->getFantasyFirstPrizeInfo($room['reward_id']);
        $result['room_detail'] = $room;

        $rewardInfo = Static_CrossData::getFantasyRewardInfo($room['reward_id']);
        $rewardDetailList = Static_CrossData::getFantasyRewardListByRewardId($room['reward_id'], $room['num']);

        $result['style'] = $rewardInfo['style'];
        $result['is_prize_dynamic'] = $room['is_prize_dynamic'];
        $result['reward_detail'] = array(
            'style' => $rewardInfo['style'],
            'is_same_rank' => $room['is_same_rank'],
            'list' => $rewardDetailList,
        );
        $result['match_detail'] = $this->getRoomGameInfo($room['match_ids']);
        $result['players_detail'] = $this->getNotBeginRank($roomId);

        return $result;
    }

    /**
     * @desc 获取赛事详情
     * @param $roomId
     * @return array
     * @throws Exception
     */
    public function getGameDetail($roomId){
        $room = Static_CrossData::getFantasyRoomInfo($roomId);
        if (empty($room)){
            E(Constant_Status::FANTASY_ROOM_NOT_EXISTS);
        }

        //不是本服要显示的房间
        if(!tt_is_force_source_room($this->serverId, $room['force_source'])){
            E(Constant_Status::FANTASY_ROOM_NOT_EXISTS);
        }

        return $this->getRoomGameInfo($room['match_ids']);
    }

    /**
     * 获得当前房间所有赛事
     * @param $matchIdList
     * @return array
     * @throws Exception
     */
    public function getRoomGameInfo($matchIdList){
        $matchList = array();
        foreach($matchIdList as $matchId){
            $match = Static_CrossData::getFantasyMatchInfo($matchId);
            $teamInfo = Static_Data::getTeamInfo($match['host_id']);
            $match['location'] = $teamInfo['location'];
            $matchList[] = $match;
        }
        return $matchList;
    }

    /**
     * 未开赛
     * 按投注数量倒序
     * 获得玩家在房间下注排名
     * 不分阵容
     * @param $roomId
     * @return array
     * @throws Exception
     */
    public function getNotBeginRank($roomId){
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

        $result = $redisPlayerMatch->getRoomMatchPlayerList($roomId, 0, 49, true);
        $playerList =array();
        if($result){
            foreach($result as $playerServer => $num){
                list($bigServerId, $playerId) = explode(':',$playerServer);
                $player = $this->redis->getPlayerInfo($bigServerId, $playerId);

                $player['join_times'] = $num;
                //是否是当前玩家
                if($bigServerId == $this->bigServerId && $playerId == $this->uid){
                    $player['person'] = true;
                }else{
                    $player['person'] = false;
                }

                //最后更新阵容时间
                $player['last_update_time'] = $this->getPlayerRoomLastUpdateTime($bigServerId, $playerId, $roomId);

                $playerList[] = $player;
                //只取前50
                if( count($playerList) >= 50 ){
                    break;
                }
            }
        }
        return $playerList;
    }

    /**
     * @param $roomId
     * @param $position [位置1=控球后卫|2=得分后卫|3=小前锋|4=大前锋|5=中锋]
     * @param $teamId
     * @param $lastRank
     * @return array
     * @throws Exception
     */
    public function getRoomMemberInfo($roomId, $position, $teamId, $lastRank){
        /** @var Model_Redis_FantasyPlayerTeam $redisPlayerTeam */
        $redisPlayerTeam = Redis('FantasyPlayerTeam');

        $playerTeam = $redisPlayerTeam->getPlayerTeamInfo($teamId, ['formation']);
        $lineupMembers = explode( ",", $playerTeam['formation']);

        // 通过球员位置获取球员列表
        $memberList = $this->getMatchMemberListByPosition($roomId, $position);

        $myLineup = array();
        foreach ($memberList as $no => &$info)
        {
            if (in_array($info['member_id'], $lineupMembers))
            {
                $myLineup[] = $info;
            }
        }

        $list = array_slice($memberList, 0, $lastRank);

        $isLast = count($memberList) < $lastRank ? 1 : 0;

        return array("member_list"=>$list, "my_lineup"=>$myLineup, "is_last"=>$isLast);
    }

    /**
     * 通过球员位置获取球员列表
     *
     * @param [type] $roomId
     * @param [type] $position
     * @return array
     * @throws Exception
     */
    public function getMatchMemberListByPosition($roomId, $position){
        /** @var Model_Redis_FantasyMemberMatch $redisMemberMatch */
        $redisMemberMatch = Redis('FantasyMemberMatch');

        $room = Static_CrossData::getFantasyRoomInfo($roomId);

        //不是本服要显示的房间
        if(!tt_is_force_source_room($this->serverId, $room['force_source'])){
            E(Constant_Status::FANTASY_ROOM_NOT_EXISTS);
        }

        $memberSalaries = $this->redis->getMemberSalaries($room['team_index_id']);

        $memberIdArr = $courtScoreArr = $salaryArr = $scoreArr = array();
        $memberList = array();

        if (!empty($memberSalaries)){
            $matchMemberList = $redisMemberMatch->getMemberMatchList($room['team_index_id']);
            $memberMatchList = M('User_FantasyPlayerMatch')->getFantasyMemberMatchList($matchMemberList, ['member_id', 'score', 'salary', 'match_total_second']);

            if (!empty($matchMemberList)){
                foreach ($matchMemberList as $mId=>$matchId)
                {
                    $memberInfo = Static_CrossData::getFantasyMemberExtraInfo($mId);
                    $memberMatchInfo = $memberMatchList[$mId];
                    $match = Static_CrossData::getFantasyMatchInfo($matchId);
                    if ((int)$memberInfo['position'] !== (int)$position) {
                        continue;
                    }

                    $salary = $memberMatchInfo['salary'];

                    $memberData = array(
                        "member_id"   => $mId,
                        "team_id"     => $memberInfo['team_id'],
                        "court_score" => tt_get_match_score($memberInfo['score']),
                        "score"       => tt_get_match_score($memberMatchInfo['score']),
                        "salary"      => $salary,
                        "up_time"     => $memberMatchInfo['match_total_second'],
                        "match_info"  => array(
                            "host_id"       => $match['host_id'],
                            "host_score"    => $match['host_score'],
                            "away_id"       => $match['guest_id'],
                            "away_score"    => $match['guest_score'],
                            "state"         => $match['state'],
                            "period"        => $match['period'],
                            "remain_minute" => $match['remain_minute'],
                            "remain_second" => $match['remain_second'],
                        ),
                    );

                    $memberIdArr[$mId] = $mId;
                    $courtScoreArr[$mId] = $memberInfo['score'];
                    $scoreArr[$mId] = $memberMatchInfo['score'];
                    $memberList[$mId] = $memberData;
                    $salaryArr[$mId] = $salary;
                }

                array_multisort($scoreArr, SORT_DESC, $courtScoreArr, SORT_DESC, $salaryArr, SORT_DESC, $memberIdArr, SORT_DESC, $memberList);

                foreach ($memberList as $no => &$info)
                {
                    $info['rank'] = $no + 1;
                }
            }
        }

        return $memberList;
    }

    /**
     * 获取房间中某个球员详情
     * 赛季均分
     * 不同场次均分
     * @param $memberId
     * @return array
     * @throws Exception
     */
    public function getMemberDetail($memberId){
        $result = array();

        $currentMemberExtra = array();
        $memberInfo = Static_CrossData::getFantasyMemberInfo($memberId);
        //如果非普通球员,则依据pid找到普通球员id
        if(isset($memberInfo['member_type']) && $memberInfo['member_type']) {
            $currentMemberExtra = Static_CrossData::getFantasyMemberExtraInfo($memberId);
            $memberId = Static_CrossData::getFantasyMemberIdByPid($memberInfo['pid']);
        }

        $season = tt_season();

        //赛季平均分
        $seasonAvg['season_avg'] = Static_CrossData::getFantasyMemberSeasonInfo($memberId, $season);

        if (!empty($seasonAvg['season_avg']['court_count'])){
            //投中
            $seasonAvg['season_avg']['fgm_avg'] = bcdiv($seasonAvg['season_avg']['fgm'], $seasonAvg['season_avg']['court_count'], 1);
            //投丢
            $seasonAvg['season_avg']['fgp_avg'] = bcdiv($seasonAvg['season_avg']['fga'] - $seasonAvg['season_avg']['fgm'], $seasonAvg['season_avg']['court_count'], 1);
            //罚中
            $seasonAvg['season_avg']['ftm_avg'] = bcdiv($seasonAvg['season_avg']['ftm'], $seasonAvg['season_avg']['court_count'], 1);
            //罚丢
            $seasonAvg['season_avg']['ftp_avg'] = bcdiv($seasonAvg['season_avg']['fta'] - $seasonAvg['season_avg']['ftm'], $seasonAvg['season_avg']['court_count'], 1);
        }

        //最新10场
        $seasonAvg['last_ten_scores'] = Static_CrossData::getFantasyMemberLastTenMatchs($memberId , $season);

        //球员下场比赛信息
        $seasonAvg['next_match'] = Static_CrossData::getFantasyMemberNextMatch($memberId , $season);

        //赛季所有比赛
        $matchInfo = Static_CrossData::getFantasyMemberMatch($memberId, $season);

        $result["short_name"] = $memberInfo["short_name"];
        $result["name"] = $memberInfo["name"];
        $result['season_avg'] = $seasonAvg;
        $result['match_info'] = $matchInfo;
        $result['next_match_list'] = Static_CrossData::getFantasyMemberNextMatchList($memberId, $season);
        $memberExtra = Static_CrossData::getFantasyMemberExtraInfo($memberId);
        if(isset($currentMemberExtra['salary']) && $currentMemberExtra['salary']) {
            $memberExtra['salary'] = $currentMemberExtra['salary'];
        }

        $result['member_extra'] = $memberExtra;

        return $result;
    }

    /**
     * @desc 获取玩家基础信息
     * @param int $playerId
     * @return mixed
     */
    public function getPlayerInfo($playerId = 0){
        if(!$playerId){
            $playerId = $this->uid;
        }
        $playerInfo = M('User_Season')->showPlayerInfo($playerId);
        return $playerInfo;
    }

    /**
     * @desc 获取和房间相关的有效期
     * @param $roomStakeEndTime int 房间投注截止时间
     * @return int
     */
    public function getRoomExpireTime($roomStakeEndTime){
        return $roomStakeEndTime + self::DELAY_EXPIRE_TIME + self::FINISH_ROOM_EXPIRE_TIME;
    }

    /**
     * 获取直播中|已完赛房间投注排名
     * 不分是否并列排名
     * @param $roomId
     * @param $teamId
     * @return array|null
     * @throws Exception
     */
    public function getRoomRankList($roomId, $teamId){
        $resultMatchList = array();
        $gameRoom = $this->redis->getFantasyRoomInfo($roomId);
        $room = Static_CrossData::getFantasyRoomInfo($roomId);
        if($gameRoom && $room){
            $list = $this->getMatchRankList($roomId, $teamId, $room, $gameRoom);
            if(!empty($list[1])) {
                //直播房间地板详情(以及玩家排名)
                $resultMatchList['live_floor'] = M('User_FantasyPlayerMatch')->getLiveRoomFloorRank($roomId, $teamId, $gameRoom, $room);
                $resultMatchList['room_num'] = $gameRoom['num'];
                $resultMatchList['my_rank_index'] = $list[0];
                $resultMatchList['rank_data'] = $list[1];
                $resultMatchList['end_time'] = isset($gameRoom['end_time']) && $gameRoom['end_time'] ? $gameRoom['end_time'] + self::DELAY_FINISH_TIME - 180 * 2 : 0;
            }
        }
        return $resultMatchList;
    }

    /**
     * 获取下注排名列表
     * @param $roomId
     * @param $teamId
     * @param $room
     * @param $gameRoom
     * @return array
     * @throws Exception
     */
    private function getMatchRankList($roomId, $teamId, $room, $gameRoom) {
        $amount = 20;
        $now = tt_time();

        $count = Redis('FantasyPlayerMatch')->getRoomMatchCount($roomId);
        if(empty($count)) {
            return array(0, array());
        }

        //第一段，取榜首前20名
        $firstRangeList = Redis('FantasyPlayerMatch')->getRoomMatchRevList($roomId, 0, $amount - 1, true);
        $playerTeam = Redis('FantasyPlayerTeam')->getPlayerTeamInfo($teamId, ['formation']);
        $formation = $playerTeam['formation'];
        $teamFormationList = explode(',', $formation);
        sort($teamFormationList);

        //第二段，我当前名次y的所处奖励段首个名次z的+- 10 行，z+10，z-10
        $secondRangeList = $thirdRangeList = $fourRangeList = array();
        if($count > $amount) {
            //我的排名(最大)
            $matchIdList = Redis('FantasyPlayerMatch')->getPlayerMatchTeamRoomList($this->bigServerId, $this->uid, $roomId, $teamId, 0, -1);
            $matchId = current($matchIdList);
            $currRank = Redis('FantasyPlayerMatch')->getRoomMatchRevRank($roomId, $matchId);
            $rangeFirstRank = $this->getRewardRangeResult($room['reward_id'], $gameRoom['num'], $currRank, 'range');

            $secondRangeList = Redis('FantasyPlayerMatch')->getRoomMatchRevList($roomId, $rangeFirstRank-10-1, $rangeFirstRank+9, true);

            //第三段，我的前后10名
            $thirdRangeList = Redis('FantasyPlayerMatch')->getRoomMatchRevList($roomId, $currRank-10-1, $currRank+9, true);
            //第四段，我的所有排名
            foreach($matchIdList as $matchId) {
                $fourRangeList[$matchId] = 0;
            }
        }

        $list = array();
        $myPos = 0; // 我的第一个排名位置
        $matchList = $firstRangeList + $secondRangeList + $thirdRangeList + $fourRangeList;

        $matchIds = array_keys($matchList);
        $playerMatches = Redis('FantasyPlayerMatch')->getPlayerMatchInfos($matchIds, ['score', 'rank', 'team_id', 'reward', 'server_id', 'player_id', 'update_time']);
        $matchRankList = [];
        $teamMatchList = [];
        $serverPlayerList = [];
        foreach($playerMatches as $k => &$playerMatch) {
            $playerMatch['id'] = $matchIds[$k];
            $teamMatchList[$playerMatch['team_id']][$playerMatch['id']] = $playerMatch['id'];
            $serverPlayerList[$playerMatch['server_id']][$playerMatch['player_id']] = $playerMatch['player_id'];
            $matchRankList[] = $playerMatch;
        }
        array_multisort(array_column($matchRankList, 'rank'), SORT_ASC, $matchRankList);

        $teamIds = array_keys($teamMatchList);
        $teamFlip = array_flip($teamIds);
        $playerTeams = Redis('FantasyPlayerTeam')->getPlayerTeamInfos($teamIds, ['formation']);

        $index = 0;
        $serverPlayers = $serverPlayerIndexes = [];
        foreach ($serverPlayerList as $serverId => $serverPlayerIds) {
            foreach ($serverPlayerIds as $playerId) {
                $serverPlayers[] = [$serverId, $playerId];
                $serverPlayerIndexes[$serverId][$playerId] = $index;
                $index++;
            }
        }
        $players = $this->redis->getPlayerInfos($serverPlayers);

        $i = 0;
        foreach($playerMatches as $matchInfo){
            $teamIndex = $teamFlip[$matchInfo['team_id']];
            $matchInfo['formation'] = $playerTeams[$teamIndex]['formation'];
            $matchInfo['player'] = $players[$serverPlayerIndexes[$matchInfo['server_id']][$matchInfo['player_id']]];
            $matchTemp = array();
            //球员当前积分
            $matchTemp['member_score'] = $matchInfo['score'];
            $rank = $matchInfo['rank'];
            $matchTemp['rank'] = $matchInfo['rank'];
            $matchTemp['team_id'] = $matchInfo['team_id'];
            $matchTemp['update_time'] = $matchInfo['update_time'];
            $matchTemp['server_id'] = $matchInfo['server_id'];
            $matchTemp['match_id'] = $matchInfo['id'];

            //获取混服玩家基础信息
            $matchTemp['player'] = $players[$serverPlayerIndexes[$matchInfo['server_id']][$matchInfo['player_id']]];
            //本人
            if ($matchInfo['player_id'] == $this->uid && $matchInfo['server_id'] == $this->bigServerId && $matchInfo['team_id'] == $teamId) {
                $matchTemp['person'] = true;
                if ($myPos === 0) {
                    $myPos = $i;
                }
            } else {
                $matchTemp['person'] = false;
            }
            //阵容所剩时间
            if ($matchInfo['formation']) {
                $teamFormation = explode(',' , $matchInfo['formation']);
                $matchTemp['left_seconds'] = M('User_FantasyPlayerTeam')->getRoomTeamLeftSeconds($room['team_index_id'], $teamFormation, $now);
            }
            //奖区内
            $matchTemp['in_reward_zone'] = false;
            if($rank && tt_in_reward_zone($room['type'], $rank, $gameRoom['door_rank'])){
                //奖励ID
                $matchTemp['in_reward_zone'] = true;
                //奖励详情
                $viewReward = $viewTotalRewards = array();
                tt_view_total_reward($viewTotalRewards, $matchInfo['reward']);
                tt_view_first_reward($viewReward, $matchInfo['reward']);
                $matchTemp['reward_info'] = $viewReward;
                $matchTemp['total_reward_info'] = $viewTotalRewards ? array_values($viewTotalRewards) : [];
            }
            $list[] = $matchTemp;
            ++$i;
        }
        return array($myPos, $list);
    }

    /**
     * @param $rewardId
     * @param $maxNum
     * @param $rank
     * @param $type
     * @return false|float|int|mixed|string
     * @throws Exception
     */
    private function getRewardRangeResult($rewardId, $maxNum, $rank, $type) {
        $rewardInfo = Static_CrossData::getFantasyRewardInfo($rewardId);
        $rangeInfo = Static_CrossData::getFantasyRewardRangeInfo($rewardInfo['reward_range_id']);
        //奖励档位分区间
        $lastRange = 0;
        $start = 0;
        $result = 0;
        foreach ($rangeInfo['ranges'] as $rangeKey => $range) {
            $ranks = explode(':', $range);
            if (count($ranks) > 1) {
                list($start, $end) = $ranks;
            } else {
                $start += 1;
                $end = ceil($maxNum * ($range + $lastRange));
                $lastRange += $range;
            }

            $detailId = $rewardInfo['reward_detail_ids'][$rangeKey];

            if ($rank >= $start && $rank <= $end) {
                if($type == 'range') {
                    $result = $start;
                }
                else {
                    $result = $detailId;
                }

                break;
            }

            $start = $end;
        }

        if(empty($result) && $type == 'range') {
            $result = $start + 1;
        }

        return $result;

    }

    /**
     * 获取同一排名奖励
     * @param $rankRewards
     * @param $viewRank
     * @param $sameRankNum
     * @return string
     */
    private function getSameRankRewards($rankRewards, $viewRank, $sameRankNum) {
        $rewards = $firstReward = array();
        for($i = 0; $i < $sameRankNum; $i++) {
            $list = isset($rankRewards[$viewRank + $i]) ? $rankRewards[$viewRank + $i] : array();
            foreach($list as $type => $sundry) {
                if (isset(Constant_HashMap::$resourceDes[$type])) {
                    if (!isset($rewards[$type])) {
                        $rewards[$type] = 0;
                    }
                    $rewards[$type] += $sundry;

                    if($firstReward && $firstReward[0] == $type) {
                        $firstReward[2] += $sundry;
                    }

                    if(empty($firstReward)) {
                        $firstReward = array($type, 0, $sundry);
                    }
                } else {
                    foreach ($sundry as $itemId => $itemNum) {
                        if (!isset($rewards[$type][$itemId])) {
                            $rewards[$type][$itemId] = 0;
                        }
                        $rewards[$type][$itemId] += $itemNum;

                        if($firstReward && $firstReward[0] == $type && $firstReward[1] == $itemId) {
                            $firstReward[2] += $itemNum;
                        }

                        if(empty($firstReward)) {
                            $firstReward = array($type, $itemId, $itemNum);
                        }
                    }

                }

            }

        }

        if($rewards) {
            foreach($rewards as $type => &$sundry) {
                if (isset(Constant_HashMap::$resourceDes[$type])) {
                    $sundry = tt_get_reward_num($sundry / $sameRankNum);
                } else {
                    foreach($sundry as &$itemNum) {
                        $itemNum = tt_get_reward_num($itemNum / $sameRankNum);
                    }
                }
            }
        }

        if($firstReward) {
            $firstReward[2] = tt_get_reward_num($firstReward[2] / $sameRankNum);
        }

        if($firstReward || $rewards) {
            $result = json_encode(array(
                'first' => $firstReward,
                'total' => $rewards,
            ));
        }
        else {
            $result = '';
        }

        return $result;
    }

    /**
     * @desc 获取相同阵容索引的房间列表
     * @param $teamId
     * @return array
     * @throws Exception
     */
    public function sameTeamIndexRoom($teamId){
        /** @var Model_Redis_FantasyPlayerTeam $redisPlayerTeam */
        $redisPlayerTeam = Redis('FantasyPlayerTeam');

        /** @var Model_User_FantasyPlayerMatch $playerMatchMdl */
        $playerMatchMdl = M("User_FantasyPlayerMatch");

        /** @var Model_User_PlayerBag $playerBagMdl */
        $playerBagMdl = M("User_PlayerBag");

        $roomIdList = $this->redis->getRoomList(0, -1, true);

        $playerTeam = $redisPlayerTeam->getPlayerTeamInfo($teamId);

        $formation = explode(',', $playerTeam['formation']);

        $roomList = array();
        $itemNums = array();
        $now = tt_time();
        if($roomIdList) {
            foreach($roomIdList as $key => $endTime){
                $roomTemp = Static_CrossData::getFantasyRoomInfo($key);
                if(!$roomTemp) {
                    continue;
                }

                //不是本服要显示的房间
                if(!tt_is_force_source_room($this->serverId, $roomTemp['force_source'])){
                    continue;
                }

                //机器人房间不显示
                if(tt_is_robot_room($roomTemp['type'])){
                    continue;
                }

                // 新手房不显示
                if (isset($roomTemp['is_novice']) && $roomTemp['is_novice'])
                {
                    // 玩家是否是新手
                    list($isNewComer) = M('User_Player')->checkNewComer();
                    if (!$isNewComer) {
                        continue;
                    }
                }

                $roomReward = Static_CrossData::getFantasyRewardInfo($roomTemp['reward_id']);

                //获取房间最大奖池数量
                $roomTemp['first_prize'] = $this->getFantasyFirstPrizeInfo(0, $roomReward);
                $roomTemp['first_prize_pool_num'] = $this->getRoomRewardMaxPool($roomTemp);

                if($roomTemp['team_index_id'] != $playerTeam['team_index_id']){
                    continue;
                }

                $startTime = $roomTemp['start_time'];
                $stakeEndTime = $roomTemp['stake_end_time'];
                //开放时间内，且有效
                if($now < $startTime || $now >= $stakeEndTime) {
                    continue;
                }
                //房间已投注数量|奖池总数
                $gameRoom = $this->getFantasyRoomFormatInfo($roomTemp['id']);
                $roomTemp['num'] = $gameRoom['num'] ?? 0;
                //房间人数达上限，不显示
                if($roomTemp['num'] >= $roomTemp['max_num']){
                    continue;
                }
                //当前玩家已投注数量
                list($playerJoinNum) = $playerMatchMdl->getPlayerJoinRoomNum($roomTemp['id'], $this->bigServerId, $this->uid);
                if($playerJoinNum >= $roomTemp['player_max_num']) {
                    continue;
                }
                $roomTemp['player_join_num'] = $playerJoinNum;
                if($roomTemp['ticket_type'] == Constant_Param::AWARD_TYPE_ITEM) {
                    if(!isset($itemNums[$roomTemp['ticket_item_id']])) {
                        $itemNums[$roomTemp['ticket_item_id']] = $playerBagMdl->getItemNum($roomTemp['ticket_item_id']);
                    }
                    $roomTemp['ticket_has_num'] = $itemNums[$roomTemp['ticket_item_id']];
                } else {
                    if(isset(Constant_HashMap::$resourceDes[$roomTemp['ticket_type']])) {
                        $resourceType = Constant_HashMap::$resourceDes[$roomTemp['ticket_type']];
                        $playerResource = M("User_Resource")->getAllResource(array($resourceType));
                        $roomTemp['ticket_has_num'] = $playerResource[$resourceType];
                    }
                }
                //奖励详情(状态正常)
                $roomReward = Static_CrossData::getFantasyRewardInfo($roomTemp['reward_id']);
                $roomTemp['room_reward'] = $roomReward;

                $roomList[] = $roomTemp;
            }
        }

        $teamList = array();
        foreach($formation as $pos => $memberId) {
            $staticMemberExtraInfo = Static_CrossData::getFantasyMemberExtraInfo($memberId);
            $teamList[$pos] = array(
                'id'                => $memberId,
                'score'             => $staticMemberExtraInfo['score'],
                'position'          => $staticMemberExtraInfo['position'],
                'state'             => $staticMemberExtraInfo['state'],
                //'news_flag'         => M('User_PlayerTeam')->getMemberNewsFlag($memberId),
            );
        }

        $result = array(
            'list' => $roomList,
            'team_list' => $teamList,
            'team_score' => tt_get_match_score($playerTeam['score']),
        );
        return $result;
    }

    /**
     * @desc 更新红点
     * @return array
     * @throws Exception
     */
    public function queueUpdateFlag(){
        /** @var Model_User_FantasyPlayerMatch $playerMatchMdl */
        $playerMatchMdl = M("User_FantasyPlayerMatch");

        $data = array('new' => 0, 'live' => 0, 'live_new' => 0, 'reward' => 0);

        //开关
        if (M('User_Function')->isOpen(Model_User_Function::SWITCH_FANTASY)) {
            $playerFlagTimeInfo = Redis('Flag')->getPlayerFlagTime($this->uid, ['fantasy', 'fantasy_live_time', 'fantasy_last_reward_time', 'fantasy_view_reward_time']);
            $playerFlagTimeInfo['fantasy'] = !empty($playerFlagTimeInfo['fantasy']) ? $playerFlagTimeInfo['fantasy'] : 0;
            $playerFlagTimeInfo['fantasy_live_time'] = !empty($playerFlagTimeInfo['fantasy_live_time']) ? $playerFlagTimeInfo['fantasy_live_time'] : 0;
            $playerFlagTimeInfo['fantasy_last_reward_time'] = !empty($playerFlagTimeInfo['fantasy_last_reward_time']) ? $playerFlagTimeInfo['fantasy_last_reward_time'] : 0;
            $playerFlagTimeInfo['fantasy_view_reward_time'] = !empty($playerFlagTimeInfo['fantasy_view_reward_time']) ? $playerFlagTimeInfo['fantasy_view_reward_time'] : 0;

            //获取生成房间服务器组时间列表
            $groupList = $this->redis->getRoomCreateGroupTimeList($playerFlagTimeInfo['fantasy'] + 1);

            //查看时间小于最后一次生成房间时间
            if (!empty($groupList)){
                foreach ($groupList as $groupId => $lastCreateTime){
                    $staticServerGroupInfo = Static_Data::getServerGroupInfo($groupId);
                    if (!empty($staticServerGroupInfo['server_ids'])){
                        $serverIdArr = json_decode($staticServerGroupInfo['server_ids'], true);
                        if(is_array($serverIdArr) && in_array($this->serverId, $serverIdArr)) {
                            $data['new'] = 1;
                            break;
                        }
                    }
                }
            }

            //有直播中的(live识别)
            $roomList = $this->redis->getLiveRoomList();
            if (!empty($roomList)){
                foreach ($roomList as $roomId){
                    list($joinNum) = $playerMatchMdl->getPlayerJoinRoomNum($roomId, $this->bigServerId, $this->uid);
                    if ($joinNum >= 1){
                        $data['live'] = 1;
                    }
                }
            }

            //获取生成直播中房间服务器组时间列表
            /*$groupList = $this->redis->getRoomLiveGroupTimeList($playerFlagTimeInfo['fantasy_live_time'] + 1);

            //查看时间小于最后一次生成直播中房间时间
            if (!empty($groupList)){
                foreach ($groupList as $groupId => $lastCreateTime){
                    $staticServerGroupInfo = Static_Data::getServerGroupInfo($groupId);
                    if (!empty($staticServerGroupInfo['server_ids'])){
                        $serverIdArr = json_decode($staticServerGroupInfo['server_ids'], true);
                        if(is_array($serverIdArr) && in_array($this->serverId, $serverIdArr)) {
                            $data['live_new'] = 1;
                            break;
                        }
                    }
                }
            }*/

            //领奖红点
            if ($playerFlagTimeInfo['fantasy_last_reward_time'] > $playerFlagTimeInfo['fantasy_view_reward_time']){
                $data['reward'] = 1;
            }
        }

        M('User_Flag')->setPlayerFlag(['fantasy' => $data]);

        Redis()->commitMulti();

        return array('fantasy' => $data);
    }

    /**
     * @desc 修复消耗门票返还
     * @param $roomId
     * @return bool
     * @throws Exception
     */
    public function fantasyReturnItem($roomId){
        //返还锁
        $lockKey = tt_create_rkey(array('FANTASY_RETURN_ITEM_SYS_LOCK', $roomId));
        $lockResult = $this->addLock($lockKey, 86400, false);
        if(!$lockResult){
            return false;
        }

        $staticRoomInfo = Static_CrossData::getFantasyRoomInfo($roomId);
        if (empty($staticRoomInfo)) {
            echo "room_id:{$roomId} staticRoomInfo is empty \r\n";
            return false;
        }

        $nowTime = tt_time();
        $serverPid = C("APP_INFO.server_id");

        $list = Redis('FantasyPlayerMatch')->getRoomMatchList($roomId, 0, -1);
        $count = 100;

        //范特西消耗
        $costArr = array();

        for ($i = 0; $i < ceil(count($list) / $count); $i++) {
            $matchIds = array_slice($list, $i * $count, $count);
            $playerMatches = Redis('FantasyPlayerMatch')->getPlayerMatchInfos($matchIds, ['server_id', 'player_id', 'refund_time']);
            foreach ($playerMatches as $k => $playerMatch) {
                //只处理本服的玩家
                if ($playerMatch['server_id'] != $serverPid) {
                    continue;
                }

                //退款的不处理
                if (!empty($playerMatch['refund_time'])){
                    continue;
                }

                //范特西消耗
                if (isset($costArr[$playerMatch['player_id']])){
                    $costArr[$playerMatch['player_id']]++;
                }else{
                    $costArr[$playerMatch['player_id']] = 1;
                }
            }
        }

        //计入范特西消耗
        if (!empty($costArr)){
            foreach ($costArr as $playerId => $joinNum){
                if ($staticRoomInfo['ticket_type'] == Constant_Param::AWARD_TYPE_ITEM){
                    //道具消费活动
                    M('Common_Tracer')->activity(array(
                        Constant_Param::ACTIVITY_ITEM_COST_TIMES => intval($joinNum * $staticRoomInfo['ticket_num']),
                    ), $playerId, $nowTime, array(
                        Constant_Param::ACTIVITY_ITEM_COST_TIMES => $staticRoomInfo['ticket_item_id'],
                    ));
                }else{
                    //资源消耗活动
                    M('Common_Tracer')->resourceActivity(1, $staticRoomInfo['ticket_type'], $playerId, intval($joinNum * $staticRoomInfo['ticket_num']), $nowTime);
                }
                Redis()->commitMulti();
                echo '.';
            }
        }
        Redis()->commitMulti();

        return true;
    }

    /**
     * @desc 获取最后更新阵容时间
     * @param $serverId
     * @param $playerId
     * @param $roomId
     * @return int
     */
    public function getPlayerRoomLastUpdateTime($serverId, $playerId, $roomId){

        $lastUpdateTime = 0;

        /** @var Model_Redis_FantasyPlayerTeam $redisPlayerTeam */
        $redisPlayerTeam = Redis('FantasyPlayerTeam');

        /** @var Model_Redis_FantasyPlayerMatch $redisPlayerMatch */
        $redisPlayerMatch = Redis('FantasyPlayerMatch');

        $playerRoomTeamList = $redisPlayerTeam->getPlayerRoomTeamRevList($serverId, $playerId, $roomId);

        foreach($playerRoomTeamList as $teamId) {
            $matchList = $redisPlayerMatch->getPlayerMatchTeamRoomList($serverId, $playerId, $roomId, $teamId,  0, 0);

            foreach($matchList as $matchId) {
                $playerMatchInfo = $redisPlayerMatch->getPlayerMatchInfo($matchId, ['update_time']);

                if ((!empty($playerMatchInfo['update_time']) && empty($lastUpdateTime)) || $playerMatchInfo['update_time'] > $lastUpdateTime){
                    $lastUpdateTime = $playerMatchInfo['update_time'];
                }
            }
        }

        return $lastUpdateTime;
    }
}

