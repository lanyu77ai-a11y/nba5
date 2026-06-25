<?php
/**
 * 好友系统
 * Created by PhpStorm.
 * User: wanrende
 * Date: 2023/6/5
 * Time: 14:20
 */
class Model_User_Friends extends Model_User_Base{

    /**
     * 删除
     */
    const STATE_DEL = 0;

    /**
     * 申请
     */
    const STATE_APPLY = 1;

    /**
     * 同意
     */
    const STATE_AGREE = 2;

    /**
     * 拒绝
     */
    const STATE_REFUSE = 3;

    /**
     * 好友切磋战斗类型
     */
    const FIGHT_MATCH_TYPE = 5;

    /**
     * 申请好友上限
     */
    const APPLY_MAX = 100;

    /**
     * 申请有效期(单位:天)
     */
    const APPLY_EXPIRE_DAY = 3;

    /**
     * 挑战有效期(单位:天)
     */
    const FIGHT_EXPIRE_DAY = 1;

    /**
     * 战报过期时间
     */
    const PERIOD_EXPIRE_SECONDS = 86400 * 10;

    /**
     * 好友切磋
     * @var string
     */
    private $_playerFightKey = 'friends_player_friend_fight';


    function buildDao()
    {

    }

    /** @var Model_Redis_Friends $redis */
    private $redis;
    private $period;

    public function __construct()
    {
        parent::__construct();
        /** @var Model_Redis_Friends $redis */
        $this->redis = Redis('Friends');
        $this->period = tt_monday_date_format();
    }

    /**
     * @desc 好友列表
     * @return array
     * @throws Exception
     */
    public function getList()
    {
        $nowTime = tt_time();
        $list = array();
        /** @var Model_User_Fight $fightModel */
        $fightModel = M('User_Fight');
        $friendList = $this->redis->getFriendsList($this->uid);
        //lingking image = ''
        $currPlayer = Redis('Player')->getPlayerById($this->uid, ['channel']);
        foreach ($friendList as $friendPlayerId => $addTime) {
            $friendInfo = $this->redis->getPlayerFriendInfo($this->uid, $friendPlayerId);
            //剔除没同意或者拒绝的玩家
            if(empty($friendInfo['state']) || $friendInfo['state'] != self::STATE_AGREE) {
                continue;
            }
            $playerInfo = $fightModel->showPlayerInfoDispatch($friendPlayerId, Model_User_Lineup::LINEUP_TYPE_SEASON);
            $minPlayerId = min($this->uid, $friendPlayerId);
            $maxPlayerId = max($this->uid, $friendPlayerId);

            $playerInfo['add_time'] = $addTime;
            $fightInfo = $this->redis->getPlayerFightInfo($minPlayerId, $maxPlayerId, array('fight_time', 'defier'));
            if ($nowTime - $fightInfo['fight_time'] > self::FIGHT_EXPIRE_DAY * 86400) {
                $fightInfo['defier'] = 0;
            }

            $playerInfo['fight_state'] = 0; //可发起挑战
            if ($fightInfo['defier']) {
                if ($fightInfo['defier'] == $this->uid) {
                    $playerInfo['fight_state'] = 1; //自己发起挑战，可撤销挑战
                } else {
                    $playerInfo['fight_state'] = 2; //对方发起挑战，可接受挑战
                }
            }

            //获取嘲讽信息
            $playerInfo['is_best'] = $friendInfo['is_best'] ?? 0;
            if (!empty($friendInfo['taunt_id']) && empty($friendInfo['view_time'])) {
                $playerInfo['taunt_info'] = Static_Data::getTauntInfo($friendInfo['taunt_id']);
                //更新玩家宣言查看时间
                $this->redis->setPlayerFriendInfo($this->uid, $friendPlayerId, array('view_time' => $nowTime), $this->playerExpireTime);
            }

            //玩家在线时间
            if (!empty($playerInfo['online_time'])){
                //心跳每2分钟一次,所以这里+5分钟
                $playerInfo['online_time'] += 300;
            }
            if(!empty($playerInfo['image']) && $currPlayer['channel'] == 'linking'){
                $playerInfo['image'] = '';
            }
            $list[] = $playerInfo;
        }

        //排序规则  星标好友列前  战力降序  加入时间降序
        if (!empty($list)) {
            array_multisort(array_column($list, 'is_best'), SORT_DESC, array_column($list, 'ability'), SORT_DESC, array_column($list, 'add_time'), SORT_DESC, $list);
        }
        //获取头部公共信息
        $headInfo = $this->_head();

        $result = array(
            'list' => $list,
        ) + $headInfo;
        return $result;
    }

    /**
     * 好友切磋列表
     */
    public function getFightList()
    {
        $nowTime = tt_time();
        $list = array();
        /** @var Model_User_Fight $fightModel */
        $fightModel = M('User_Fight');
        $friendList = $this->redis->getFriendsList($this->uid);
        foreach ($friendList as $friendPlayerId => $addTime) {
            $playerInfo = $fightModel->showPlayerInfo($friendPlayerId, Model_User_Lineup::LINEUP_TYPE_SEASON);
            $minPlayerId = min($this->uid, $friendPlayerId);
            $maxPlayerId = max($this->uid, $friendPlayerId);

            $fightInfo = $this->redis->getPlayerFightInfo($minPlayerId, $maxPlayerId, array('fight_time', 'defier'));
            if ($nowTime - $fightInfo['fight_time'] > self::FIGHT_EXPIRE_DAY * 86400) {
                $fightInfo['defier'] = 0;
            }

            if(empty($fightInfo['defier']) || $fightInfo['defier'] == $this->uid) {
                continue;
            }
            //获取嘲讽信息
            $friendInfo = $this->redis->getPlayerFriendInfo($this->uid, $friendPlayerId);
            $playerInfo['is_best'] = $friendInfo['is_best'] ?? 0;

            $playerInfo['fight_state'] = 2;
            $playerInfo['fight_time'] = $fightInfo['fight_time'];

            $list[] = $playerInfo;
        }

        //排序规则  星标好友列前  战力降序  加入时间降序
        if (!empty($list)) {
            array_multisort(array_column($list, 'is_best'), SORT_DESC, array_column($list, 'fight_time'), SORT_DESC, $list);
        }

        $batchNo = $this->period;
        $periodFriendInfo = $this->redis->getPlayerMatchRecord($batchNo, $this->uid, array('win', 'lose'));
        //好友切磋红点
        M('User_Flag')->triggerSetFlag(array('friend_fight' => 0));

        $result = array(
            'list' => $list,
            'period_info' => array(
                'win' => (int)$periodFriendInfo['win'],
                'lose' => (int)$periodFriendInfo['lose'],
            ),
        );
        return $result;
    }

    /**
     * 好友头部
     * @return array
     * @throws Exception
     */
    private function _head() {
        $zeroTime = strtotime(date('Ymd'));
        $extraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('friend_fight_time', 'friend_fight_times'));
        $extraInfo['friend_fight_time'] = (int)$extraInfo['friend_fight_time'];
        if ($extraInfo['friend_fight_time'] < $zeroTime) {
            $extraInfo['friend_fight_times'] = 0;
        }

        $friendConfig = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FRIEND_CONFIG, true);

        //购买好友数量
        $buyNum = $this->getFriendLimit();

        //玩家友情等级详情
        $friendLevelInfo = $this->redis->getPlayerFriendSystemInfo($this->uid);
        $currentLevelId = $friendLevelInfo['level_id'] ?? 1;
        $friendLevelInfo['exp'] = $friendLevelInfo['exp'] ?? 0;
        $staticLevelInfo = Static_Data::getFriendLevelInfo($currentLevelId);
        $friendLevelInfo['level'] = $staticLevelInfo['level'];
        $friendLevelInfo['next_exp'] = 0;
        $friendLevelInfo['is_max'] = 1;
        if (!empty($staticLevelInfo['exp'])) {
            $friendLevelInfo['next_exp'] = $staticLevelInfo['exp'];
            $friendLevelInfo['is_max'] = 0;
        }
        //好友列表
        $friendNum = $this->redis->getFriendsNum($this->uid);

        //好友宣言列表
        $playerInfo = M('User_Fight')->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);
        $tauntList = array();
        $playerTauntId = $this->redis->getPlayerTauntId($this->uid, $playerInfo['team_id']);
        if (!empty($playerInfo['team_id'])) {
            $tauntIdList = Static_Data::getTauntTeamList($playerInfo['team_id']);
            if (!empty($tauntIdList)) {
                foreach ($tauntIdList as $tauntId) {
                    $tauntInfo = Static_Data::getTauntInfo($tauntId);
                    $tauntInfo['is_checked'] = 0;
                    if ($playerTauntId == $tauntId) {
                        $tauntInfo['is_checked'] = 1;
                    }
                    $tauntList[] = $tauntInfo;
                }
            }
        }

        $result = array(
            'buy_list' => $friendConfig['buy_num'],
            'friend_limit' => $friendConfig['default_friend_num'] + $buyNum,
            'buy_num' => $buyNum,
            'fight_max_times' => $friendConfig['friend_fight_num'] - $extraInfo['friend_fight_times'],
            'level_info' => $friendLevelInfo,
            'current_num' => $friendNum,
            'taunt_list' => $tauntList,
        );
        return $result;
    }

    /**
     * 好友上限扩容
     * @param $userFriendLimit
     * @return array|bool|int
     */
    public function addFriendLimit()
    {
        $this->addLock();
        $friendConfig = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FRIEND_CONFIG, true);
        //玩家扩容好友数量
        $addNum = $this->getFriendLimit($this->uid);
        if (!isset($friendConfig['buy_num'][$addNum])) {
            E(Constant_Status::STAGE_CHALLENGE_BUY_TIMES);
        }

        $nextBuyNum = $friendConfig['buy_num'][$addNum];
        $exchange = array();
        tt_cost_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_DIAMOND, 0, abs($nextBuyNum["c"]))), $exchange);
        M('Common_Tracer')->setArgs(array(3 => $nextBuyNum["a"])); // 本次扩容数量
        $exchangeResult = M('User_Player')->exchange($exchange);

        Redis('PlayerExtra')->hIncrPlayerExtra($this->uid, array('add_friend_limit' => $nextBuyNum["a"]), $this->playerExpireTime);

        $result = array(
            'user_limit' => $friendConfig['default_friend_num'] + $addNum,// 当前
            'add_limit' => $nextBuyNum["a"], // 增量
            'total_limit' => $friendConfig['default_friend_num'] + $addNum + $nextBuyNum["a"], //扩容后
            'has_next_limit' => (int)isset($friendConfig['buy_num'][$addNum + $friendConfig['buy_num'][$addNum]["a"]]), //下个扩容信息
            'exchange' => $exchangeResult,
        );
        return $result;
    }

    /**
     * 玩家根据球队选择胜利宣言
     * @param $tauntId
     * @return mixed
     * @throws Exception
     */
    public function selectTaunt($tauntId)
    {
        $this->addLock();
        //好友宣言列表
        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('team_id'));
        if (empty($playerInfo['team_id'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $tauntList = Static_Data::getTauntTeamList($playerInfo['team_id']);
        if (empty($tauntList[$tauntId])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $this->redis->setPlayerTauntId($this->uid, $playerInfo['team_id'], $tauntId, $this->playerExpireTime);
        return $tauntId;
    }

    /**
     * 设置星标好友
     * @param $userCode
     * @return bool
     * @throws Exception
     */
    public function setBestFriend($userCode)
    {
        $this->addLock();
        $otherPlayerId = Redis('Player')->getPlayerIdByCode($userCode);
        if (empty($otherPlayerId)) {
            E(Constant_Status::PLATFORM_PLAYER_NOT_EXISTS);
        }

        //获取嘲讽信息
        $friendInfo = $this->redis->getPlayerFriendInfo($this->uid, $otherPlayerId);
        if (empty($friendInfo['state']) && $friendInfo['state'] != self::STATE_AGREE) {
            E(Constant_Status::PARAM_ERROR);
        }
        $upData['is_best'] = !empty($friendInfo['is_best']) ? 0 : 1;
        $this->redis->setPlayerFriendInfo($this->uid, $otherPlayerId, $upData, $this->playerExpireTime);
        return $upData['is_best'];
    }


    /**
     * 好友申请列表
     * @return array
     */
    public function applyList()
    {
        $list = array();
        $nowTime = tt_time();
        $minTime = $nowTime - 86400 * self::APPLY_EXPIRE_DAY;

        /** @var Model_User_Fight $fightModel */
        $fightModel = M('User_Fight');
        $applyList = $this->redis->getPlayerApplyList($this->uid, $minTime, $nowTime);
        foreach ($applyList as $otherPlayerId => $applyTime) {
            $playerInfo = $fightModel->showPlayerInfo($otherPlayerId, Model_User_Lineup::LINEUP_TYPE_SEASON);
            $list[] = $playerInfo;
        }

        //删除过期申请
        $this->redis->remPlayerApplyList($this->uid, 0, $minTime);
        //删除好友申请红点
        M('User_Flag')->triggerSetFlag(array('friend_apply' => 0));

        $result = array(
            'list' => $list,
        );
        return $result;
    }

    /**
     * 搜索添加好友
     * @param $playerName
     * @return array|bool|int
     */
    public function search($playerName)
    {
        $this->addLock();
        //游客不能添加好友|或被添加好友
        $otherPlayerId = Redis('Player')->getPlayerIdByName($this->serverId, $playerName);
        if (empty($otherPlayerId)) {
            E(Constant_Status::FRIEND_PLAYER_NOT_EXISTS);
        }

        //不能是自己
        if ($otherPlayerId == $this->uid) {
            E(Constant_Status::FRIEND_PLAYER_CANT_SELF);
        }

        //已经是好友
        $isFriend = $this->redis->getPlayerIsFriend($this->uid, $otherPlayerId);
        if ($isFriend) {
            E(Constant_Status::FRIEND_PLAYER_HAS_FRIEND);
        }

        $nowTime = tt_time();
        $minTime = $nowTime - self::APPLY_EXPIRE_DAY * 86400;

        //检查玩家和被申请玩家好友数量
        $playerLimit = $this->checkLimit($this->uid);
        if (empty($playerLimit)) {
            E(Constant_Status::FRIEND_PLAYER_LIMIT);
        }
        $otherPlayerLimit = $this->checkLimit($otherPlayerId);
        if (empty($otherPlayerLimit)) {
            E(Constant_Status::FRIEND_PLAYER_OTHER_LIMIT);
        }

        //是否已经申请
        $applyList = $this->redis->getPlayerApplyList($otherPlayerId, $minTime, $nowTime);
        if (!empty($applyList[$this->uid]) && $applyList[$this->uid] > $minTime) {
            E(Constant_Status::FRIEND_PLAYER_APPLIED);
        }

        //对方是否达到申请上限
        if (count($applyList) >= self::APPLY_MAX) {
            E(Constant_Status::FRIEND_PLAYER_APPLY_HAS_MAX);
        }

        //阵容
        /** @var Model_User_Lineup $lineupModel */
        $lineupModel = M('User_Lineup');
        $lineupId = $lineupModel->getLineupIdByType($otherPlayerId, Model_User_Lineup::LINEUP_TYPE_SEASON);
        if (empty($lineupId)) {
            E(Constant_Status::LINEUP_NOT_EXIST);
        }

        $playerInfo = M('User_Fight')->showPlayerInfo($otherPlayerId, Model_User_Lineup::LINEUP_TYPE_SEASON);

        return $playerInfo;
    }

    /**
     * 搜索添加好友
     * @param $playerName
     * @return array|bool|int
     */
    public function applySearch($playerName, $serverId)
    {
        $this->addLock();
        //游客不能添加好友|或被添加好友
        $otherPlayerId = Redis('Player')->getPlayerIdByName($this->serverId, $playerName);
        if (empty($otherPlayerId)) {
            E(Constant_Status::FRIEND_PLAYER_NOT_EXISTS);
        }

        //不能是自己
        if ($otherPlayerId == $this->uid) {
            E(Constant_Status::FRIEND_PLAYER_CANT_SELF);
        }

        $playerInfo = Redis('Player')->getPlayerById($otherPlayerId, array('server_id', 'original_server_id'));
        $otherServerId = !empty($playerInfo['original_server_id']) ? $playerInfo['original_server_id'] : $playerInfo['server_id'];
        if($serverId != $otherServerId) {
            E(Constant_Status::FRIEND_PLAYER_NOT_IN_SERVER);
        }

        //已经是好友
        $isFriend = $this->redis->getPlayerIsFriend($this->uid, $otherPlayerId);
        if ($isFriend) {
            E(Constant_Status::FRIEND_PLAYER_HAS_FRIEND);
        }

        $nowTime = tt_time();
        $minTime = $nowTime - self::APPLY_EXPIRE_DAY * 86400;

        //检查玩家和被申请玩家好友数量
        $playerLimit = $this->checkLimit($this->uid);
        if (empty($playerLimit)) {
            E(Constant_Status::FRIEND_PLAYER_LIMIT);
        }
        $otherPlayerLimit = $this->checkLimit($otherPlayerId);
        if (empty($otherPlayerLimit)) {
            E(Constant_Status::FRIEND_PLAYER_OTHER_LIMIT);
        }

        //是否已经申请
        $applyList = $this->redis->getPlayerApplyList($otherPlayerId, $minTime, $nowTime);
        if (!empty($applyList[$this->uid]) && $applyList[$this->uid] > $minTime) {
            E(Constant_Status::FRIEND_PLAYER_APPLIED);
        }

        //对方是否达到申请上限
        if (count($applyList) >= self::APPLY_MAX) {
            E(Constant_Status::FRIEND_PLAYER_APPLY_HAS_MAX);
        }

        $currentPlayerId = $this->uid;
        //触发删除被申请玩家过期数据
        $this->redis->remPlayerApplyList($otherPlayerId, 0, $minTime);

        //清理过期申请数据
        $this->redis->remPlayerApplyList($this->uid, 0, $minTime);

        $data = array(
            'player_id' => $this->uid,
            'other_id' => $otherPlayerId,
            'state' => self::STATE_APPLY,
            'create_time' => $nowTime,
        );

        $this->redis->setPlayerFriendInfo($this->uid, $otherPlayerId, $data, $this->playerExpireTime);

        //删除推荐列表
        $batchNo = date("Ymd");
        $this->redis->remDayRecommendFriendList($batchNo, $this->uid, $otherPlayerId);

        //好友申请红点
        M('User_Flag')->triggerSetFlag(array('friend_apply' => 1), $otherPlayerId);

        //添加好友申请列表
        M('User_Player')->setPlayerId($otherPlayerId);
        $this->redis->addPlayerApplyList($otherPlayerId, $currentPlayerId, $this->playerExpireTime);
        return true;
    }

    /**
     * 一键搜索添加好友
     * @param $playerNames
     * @return array|bool|int
     * @throws Exception
     */
    public function oneKeyApplySearch($playerNames)
    {
        $this->addLock();
        $nowTime = tt_time();
        //检查玩家和被申请玩家好友数量
        $playerLimit = $this->checkLimit($this->uid);

        $minTime = $nowTime - self::APPLY_EXPIRE_DAY * 86400;

        $batchNo = date("Ymd");
        $applyPlayerIds = array();
        $currentPlayerId = $this->uid;
        foreach ($playerNames as $playerName) {

            //好友位不足
            if($playerLimit <= 0) {
               continue;
            }
            //游客不能添加好友|或被添加好友
            $otherPlayerId = Redis('Player')->getPlayerIdByName($this->serverId, $playerName);
            if (empty($otherPlayerId)) {
                continue;
            }

            //不能是自己
            if ($otherPlayerId == $this->uid) {
                continue;
            }

            //已经是好友
            $isFriend = $this->redis->getPlayerIsFriend($this->uid, $otherPlayerId);
            if ($isFriend) {
                continue;
            }

            $otherPlayerLimit = $this->checkLimit($otherPlayerId);
            if (empty($otherPlayerLimit)) {
                continue;
            }

            //是否已经申请
            $applyList = $this->redis->getPlayerApplyList($otherPlayerId, $minTime, $nowTime);
            if (!empty($applyList[$this->uid]) && $applyList[$this->uid] > $minTime) {
                continue;
            }

            //对方是否达到申请上限
            if (count($applyList) >= self::APPLY_MAX) {
                continue;
            }

            //添加好友申请列表
            M('User_Player')->setPlayerId($otherPlayerId);
            $this->redis->addPlayerApplyList($otherPlayerId, $currentPlayerId, $this->playerExpireTime);
            M('User_Player')->setPlayerId($currentPlayerId);

            //触发删除被申请玩家过期数据
            $this->redis->remPlayerApplyList($otherPlayerId, 0, $minTime);

            //清理过期申请数据
            $this->redis->remPlayerApplyList($this->uid, 0, $minTime);

            $data = array(
                'player_id' => $this->uid,
                'other_id' => $otherPlayerId,
                'state' => self::STATE_APPLY,
                'create_time' => $nowTime,
            );

            $this->redis->setPlayerFriendInfo($this->uid, $otherPlayerId, $data, $this->playerExpireTime);

            //删除推荐列表
            $this->redis->remDayRecommendFriendList($batchNo, $this->uid, $otherPlayerId);

            $playerLimit --;
        }

        if(!empty($applyPlayerIds)) {
            foreach ($applyPlayerIds as $playerId) {
                //好友申请红点
                M('User_Flag')->triggerSetFlag(array('friend_apply' => 1), $playerId);
            }
        }
        return true;
    }

    /**
     * 接受邀请
     * @param $userCode
     * @return array|bool|int
     */
    public function accept($userCode)
    {
        $this->addLock();
        $otherPlayerId = Redis('Player')->getPlayerIdByCode($userCode);
        if (empty($otherPlayerId)) {
            E(Constant_Status::PLATFORM_PLAYER_NOT_EXISTS);
        }

        if ($this->uid == $otherPlayerId) {
            E(Constant_Status::FRIEND_PLAYER_CANT_SELF);
        }
        //检查好友上限
        $playerLimit = $this->checkLimit($this->uid);
        if (empty($playerLimit)) {
            E(Constant_Status::FRIEND_PLAYER_LIMIT);
        }
        $otherPlayerLimit = $this->checkLimit($otherPlayerId);
        if (empty($otherPlayerLimit)) {
            E(Constant_Status::FRIEND_PLAYER_OTHER_LIMIT);
        }

        $nowTime = tt_time();
        $minTime = $nowTime - self::APPLY_EXPIRE_DAY * 86400;

        //是否已经申请
        $applyList = $this->redis->getPlayerApplyList($this->uid, $minTime, $nowTime);

        if (empty($applyList[$otherPlayerId]) && $minTime >= $applyList[$otherPlayerId]) {
            E(Constant_Status::FRIEND_PLAYER_NOT_APPLY);
        }

        $this->addFriend($this->uid, $otherPlayerId, $nowTime);

        //删除过期邀请
        $this->redis->remPlayerApplyList($this->uid, 0, $minTime);

        foreach (array($this->uid, $otherPlayerId) as $playerId) {
            //活动||活跃任务次数统计
            M('Common_Tracer')->activity([
                Constant_Param::ACTIVITY_ADD_FRIEND => 1,
            ], $playerId, $nowTime, array(), tt_monday_date_format());
        }

        return true;
    }

    /**
     * 一键同意
     * @return array|bool|int
     */
    public function oneKeyAccept()
    {
        $this->addLock();

        //好友系统配置
        $friendConfig = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FRIEND_CONFIG, true);

        //扩容数量
        $buyNum = $this->getFriendLimit($this->uid);
        //好友数量
        $friendNum = $this->redis->getPlayerFriendNum($this->uid);

        $friendLimit = $friendConfig['default_friend_num'] + $buyNum;
        //检查好友上限
        if ($friendNum >= $friendLimit) {
            E(Constant_Status::FRIEND_PLAYER_LIMIT);
        }
        $nowTime = tt_time();
        $minTime = $nowTime - 86400 * self::APPLY_EXPIRE_DAY;
        $applyList = $this->redis->getPlayerApplyList($this->uid, $minTime, $nowTime);
        if (empty($applyList)) {
            E(Constant_Status::FRIEND_PLAYER_APPLY_NULL);
        }

        $addNum = 0;
        foreach ($applyList as $otherPlayerId => $applyTime) {
            if ($friendNum >= $friendLimit) {
                break;
            }
            //对方好友也不能超过上限
            $playerLimit = $this->checkLimit($otherPlayerId);
            if (empty($playerLimit)) {
                continue;
            }
            $this->addFriend($this->uid, $otherPlayerId, $nowTime);
            $friendNum++;
            $addNum++;

            //活跃系统统计（添加好友）
            foreach (array($this->uid, $otherPlayerId) as $addPlayerId) {
                M('Common_Tracer')->activity([
                    Constant_Param::ACTIVITY_ADD_FRIEND => 1,
                ], $addPlayerId, $nowTime, array(), tt_monday_date_format());
            }
        }

        if (empty($addNum)) {
            E(Constant_Status::FRIEND_PLAYER_OTHER_LIMIT);
        }

        //删除过期邀请
        $this->redis->remPlayerApplyList($this->uid, 0, $minTime);

        $result = array(
            'is_max' => (int)($friendNum >= $friendLimit),
            'add_num' => $addNum,
        );

        return $result;
    }

    /**
     * 拒绝邀请
     * @param $userCode
     * @return array|bool|int
     */
    public function refuse($userCode)
    {
        $this->addLock();
        $currentPlayerId = $this->uid;
        $otherPlayerId = Redis('Player')->getPlayerIdByCode($userCode);
        if (empty($otherPlayerId)) {
            E(Constant_Status::PLATFORM_PLAYER_NOT_EXISTS);
        }

        //是否已经申请
        $nowTime = tt_time();
        $minTime = $nowTime - self::APPLY_EXPIRE_DAY * 86400;
        $applyList = $this->redis->getPlayerApplyList($this->uid, $minTime, $nowTime);
        if (empty($applyList[$otherPlayerId]) && $minTime >= $applyList[$otherPlayerId]) {
            E(Constant_Status::FRIEND_PLAYER_NOT_APPLY);
        }

        //更新申请玩家状态
        M('User_Player')->setPlayerId($otherPlayerId);
        $this->redis->setPlayerFriendInfo($otherPlayerId, $currentPlayerId, array('state' => self::STATE_REFUSE), $this->playerExpireTime);
        M('User_Player')->setPlayerId($currentPlayerId);
        //清除申请列表
        $this->redis->remPlayerApply($this->uid, $otherPlayerId);

        return true;
    }

    /**
     * 一键拒绝
     */
    public function oneKeyRefuse()
    {
        $this->addLock();
        $nowTime = tt_time();
        $currentPlayerId = $this->uid;
        $minTime = $nowTime - 86400 * self::APPLY_EXPIRE_DAY;
        $applyList = $this->redis->getPlayerApplyList($this->uid, $minTime, $nowTime);
        if (empty($applyList)) {
            E(Constant_Status::FRIEND_PLAYER_APPLY_NULL);
        }

        foreach ($applyList as $otherPlayerId => $applyTime) {
            //更新申请玩家状态
            M('User_Player')->setPlayerId($otherPlayerId);
            $this->redis->setPlayerFriendInfo($otherPlayerId, $currentPlayerId, array('state' => self::STATE_REFUSE), $this->playerExpireTime);
        }
        M('User_Player')->setPlayerId($currentPlayerId);
        //清空被申请列表
        $this->redis->delPlayerApply($this->uid);
        return true;
    }

    /**
     * 删除好友
     * @param $userCode
     * @return array|bool|int
     */
    public function delete($userCode)
    {
        $this->addLock();
        $otherPlayerId = Redis('Player')->getPlayerIdByCode($userCode);
        if (empty($otherPlayerId)) {
            E(Constant_Status::PLATFORM_PLAYER_NOT_EXISTS);
        }

        //非好友关系
        $isFriend = $this->redis->getPlayerIsFriend($this->uid, $otherPlayerId);
        if (empty($isFriend)) {
            E(Constant_Status::FRIEND_PLAYER_NOT_FRIEND);
        }

        //好友列表中删除
        $this->redis->remPlayerFriendList($this->uid, $otherPlayerId);

        //对方好友列表中删除
        $this->redis->remPlayerFriendList($otherPlayerId, $this->uid);

        //更新好友关系
        $this->redis->setPlayerFriendInfo($this->uid, $otherPlayerId, array('state' => self::STATE_DEL), $this->playerExpireTime);

        $this->redis->deletePlayerFriendInfoCache($this->uid, $otherPlayerId, 0);
        //非好友关系
        $minPlayerId = min($this->uid, $otherPlayerId);
        $maxPlayerId = max($this->uid, $otherPlayerId);


        $this->redis->setPlayerFightInfo($minPlayerId, $maxPlayerId, array('defier' => 0), $this->playerExpireTime);

        $currentPlayerId = $this->uid;
        //更新好友关系
        M('User_Player')->setPlayerId($otherPlayerId);
        $this->redis->setPlayerFriendInfo($otherPlayerId, $currentPlayerId, array('state' => self::STATE_DEL), $this->playerExpireTime);
        $this->redis->deletePlayerFriendInfoCache($this->uid, $currentPlayerId, 0);
        return true;
    }

    /**
     * 发起挑战|接受挑战
     * @param $userCode
     * @return bool|int|array
     */
    public function fightStart($userCode)
    {
        $this->addLock();
        $otherPlayerId = Redis('Player')->getPlayerIdByCode($userCode);
        if (empty($otherPlayerId)) {
            E(Constant_Status::PLATFORM_PLAYER_NOT_EXISTS);
        }
        //非好友关系
        $friendInfo = $this->redis->getPlayerFriendInfo($this->uid, $otherPlayerId);
        if (empty($friendInfo['state']) || $friendInfo['state'] != self::STATE_AGREE) {
            E(Constant_Status::FRIEND_PLAYER_NOT_FRIEND);
        }

        $todayZeroTime = strtotime(date('Ymd'));
        $extraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('friend_fight_time', 'friend_fight_times'));
        $extraInfo['friend_fight_time'] = (int)$extraInfo['friend_fight_time'];
        if ($extraInfo['friend_fight_time'] < $todayZeroTime) {
            $extraInfo['friend_fight_times'] = 0;
        }

        $otherExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($otherPlayerId, array('friend_fight_time', 'friend_fight_times'));
        $otherExtraInfo['friend_fight_time'] = (int)$otherExtraInfo['friend_fight_time'];
        if ($otherExtraInfo['friend_fight_time'] < $todayZeroTime) {
            $otherExtraInfo['friend_fight_times'] = 0;
        }

        //好友系统配置
        $friendConfig = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FRIEND_CONFIG, true);

        if ($extraInfo['friend_fight_times'] >= $friendConfig['friend_fight_num']) {
            E(Constant_Status::FRIEND_PLAYER_FIGHT_LIMIT);
        }

        if ($otherExtraInfo['friend_fight_times'] >= $friendConfig['friend_fight_num']) {
            E(Constant_Status::FRIEND_PLAYER_OTHER_FIGHT_LIMIT);
        }

        $minPlayerId = min($this->uid, $otherPlayerId);
        $maxPlayerId = max($this->uid, $otherPlayerId);

        //双方战斗并发锁
        $lockKey = tt_create_rkey(array('LOCK_FRIENDS_FIGHT', $minPlayerId, $maxPlayerId));
        $lockRes = $this->addLock($lockKey);
        if(empty($lockRes)){
            E(Constant_Status::PLAYER_LOCKED);
        }

        $currentPlayerId = $this->uid;
        $fightInfo = $this->redis->getPlayerFightInfo($minPlayerId, $maxPlayerId, array('fight_time', 'defier'));
        $updateFightInfo = array();
        $nowTime = tt_time();

        if (!empty($fightInfo['defier'])) {
            if ($nowTime - $fightInfo['fight_time'] > self::FIGHT_EXPIRE_DAY * 86400) {
                $fightInfo['defier'] = 0;
            }
        }

        $updateFightInfo['fight_time'] = $nowTime;

        $matchInfo = array();
        if (empty($fightInfo['defier'])) {
            $updateFightInfo['defier'] = $this->uid;
            //好友切磋红点
            M('User_Flag')->triggerSetFlag(array('friend_fight' => 1), $otherPlayerId);
        } else {
            if ($fightInfo['defier'] == $this->uid) {
                E(Constant_Status::PARAM_ERROR);
            }

            //战斗
            $matchInfo = $this->friendFight($this->uid, $fightInfo['defier'], $nowTime);
            $updateFightInfo['defier'] = 0;

            //更新双方每日挑战次数
            foreach (array($this->uid => $extraInfo, $fightInfo['defier'] => $otherExtraInfo) as $playerId => $extra) {
                $data = array(
                    'friend_fight_times' => $extra['friend_fight_times'] + 1,
                    'friend_fight_time' => $nowTime,
                );
                M('User_Player')->setPlayerId($playerId);
                Redis('PlayerExtra')->savePlayerExtra($playerId, $data, $this->playerExpireTime);
                //活跃任务次数统计
                M('Common_Tracer')->activity([
                    Constant_Param::ACTIVITY_FRIEND_FIGHT => 1,
                ], $playerId, tt_time(), array(), tt_monday_date_format());

            }

            //好友战报红点
            M('User_Flag')->triggerSetFlag(array('friend_report' => 1), $fightInfo['defier']);

        }

        M('User_Player')->setPlayerId($currentPlayerId);
        $this->redis->setPlayerFightInfo($minPlayerId, $maxPlayerId, $updateFightInfo, $this->playerExpireTime);

        $result = array(
            'match_info' => $matchInfo,
            'type' => self::FIGHT_MATCH_TYPE,
        );
        return $result;
    }

    /**
     * 撤销挑战
     * @param $userCode
     * @return array|bool|int
     */
    public function fightCancel($userCode)
    {
        $this->addLock();
        $list = array();
        if(empty($userCode)) {
            $nowTime = tt_time();
            $friendList = $this->redis->getFriendsList($this->uid);
            foreach ($friendList as $friendPlayerId => $addTime) {
                $minPlayerId = min($this->uid, $friendPlayerId);
                $maxPlayerId = max($this->uid, $friendPlayerId);

                $fightInfo = $this->redis->getPlayerFightInfo($minPlayerId, $maxPlayerId, array('fight_time', 'defier'));
                if ($nowTime - $fightInfo['fight_time'] > self::FIGHT_EXPIRE_DAY * 86400) {
                    $fightInfo['defier'] = 0;
                }

                if(empty($fightInfo['defier']) || $fightInfo['defier'] == $this->uid) {
                    continue;
                }

                $info['min_player_id'] = $minPlayerId;
                $info['max_player_id'] = $maxPlayerId;
                $list[] = $info;
            }
        } else {
            $otherPlayerId = Redis('Player')->getPlayerIdByCode($userCode);
            if (empty($otherPlayerId)) {
                E(Constant_Status::PLATFORM_PLAYER_NOT_EXISTS);
            }
            //非好友关系
            $friendInfo = $this->redis->getPlayerFriendInfo($this->uid, $otherPlayerId);
            if (empty($friendInfo['state']) || $friendInfo['state'] != self::STATE_AGREE) {
                E(Constant_Status::FRIEND_PLAYER_NOT_FRIEND);
            }
            //挑战关系不存在
            $minPlayerId = min($this->uid, $otherPlayerId);
            $maxPlayerId = max($this->uid, $otherPlayerId);

            $fightInfo = $this->redis->getPlayerFightInfo($minPlayerId, $maxPlayerId, array('fight_time'));
            if (empty($fightInfo['fight_time'])) {
                E(Constant_Status::PARAM_ERROR);
            }

            $info['min_player_id'] = $minPlayerId;
            $info['max_player_id'] = $maxPlayerId;
            $list[] = $info;
        }

        if(!empty($list)) {
            foreach ($list as $cancelInfo) {
                $updateFightInfo = array(
                    'defier' => 0,//取消挑战
                );
                $this->redis->setPlayerFightInfo($cancelInfo['min_player_id'], $cancelInfo['max_player_id'], $updateFightInfo, $this->playerExpireTime);
            }
        }

        return true;
    }

    /**
     * 添加好友
     * @param $playerId
     * @param $otherPlayerId
     * @param $nowTime
     */
    private function addFriend($playerId, $otherPlayerId, $nowTime)
    {
        //更新申请状态为同意
        $data = array(
            'player_id' => $playerId,
            'other_id' => $otherPlayerId,
            'state' => self::STATE_AGREE,
            'create_time' => $nowTime,
        );
        $this->redis->setPlayerFriendInfo($playerId, $otherPlayerId, $data, $this->playerExpireTime);

        //更新好友申请状态为同意
        $otherData = array(
            'state' => self::STATE_AGREE,
        );


        //清除申请列表
        $this->redis->remPlayerApply($playerId, $otherPlayerId);
        $this->redis->remPlayerApply($otherPlayerId, $playerId);

        //添加好友列表
        $this->redis->addPlayerFriendList($playerId, $otherPlayerId, $nowTime, $this->playerExpireTime);
        M('User_Player')->setPlayerId($otherPlayerId);
        $this->redis->setPlayerFriendInfo($otherPlayerId, $playerId, $otherData, $this->playerExpireTime);
        $this->redis->addPlayerFriendList($otherPlayerId, $playerId, $nowTime, $this->playerExpireTime);
        M('User_Player')->setPlayerId($playerId);
        return true;
    }

    /**
     * 获取好友上限
     * @param int $playerId
     * @return int
     */
    private function getFriendLimit($playerId = 0)
    {
        if (empty($playerId)) {
            $playerId = $this->uid;
        }
        //用户当前扩容数量
        $extraInfo = Redis('PlayerExtra')->getPlayerExtraById($playerId, array('add_friend_limit'));
        return (int)$extraInfo['add_friend_limit'];
    }

    /**
     * 本周战报
     * @param $offset
     * @param $limit
     * @return array|int
     */
    public function getMatchList($offset, $limit)
    {
        $batchNo = $this->period;
        $periodFriendInfo = $this->redis->getPlayerMatchRecord($batchNo, $this->uid, array('win', 'lose'));
        $matchList = $this->redis->getPlayerMatchList($batchNo, $this->uid, $offset, $limit);

        $isLastPage = 0;
        if (count($matchList) <= $limit) {
            $isLastPage = 1;
        } else {
            array_pop($matchList);
        }

        $list = array();
        $playerList = array();
        foreach ($matchList as $matchId) {
            $matchInfo = Redis('Match')->getMatchInfo($matchId);
            if (!$matchInfo) {
                continue;
            }

            if (!isset($playerList[$matchInfo['host_player_id']])) {
                $playerList[$matchInfo['host_player_id']] = M('User_Fight')->showPlayerInfo($matchInfo['host_player_id'], Model_User_Lineup::LINEUP_TYPE_SEASON, Model_User_Lineup::LINEUP_SUBTYPE_COMMON);
            }
            if (!isset($playerList[$matchInfo['guest_player_id']])) {
                $playerList[$matchInfo['guest_player_id']] = M('User_Fight')->showPlayerInfo($matchInfo['guest_player_id'], Model_User_Lineup::LINEUP_TYPE_SEASON, Model_User_Lineup::LINEUP_SUBTYPE_COMMON);
            }
            $matchInfo['host_player'] = $playerList[$matchInfo['host_player_id']];
            $matchInfo['guest_player'] = $playerList[$matchInfo['guest_player_id']];

            $matchInfo['is_host'] = (int)($this->uid == $matchInfo['host_player_id']);
            $matchInfo['is_guest'] = (int)($this->uid == $matchInfo['guest_player_id']);

            $list[] = $matchInfo;

            /*$matchDay = strtotime(date('Ymd', $matchInfo['start_time']));
            $list[$matchDay]['date_time'] = $matchDay;
            $list[$matchDay]['list'][] = $matchInfo;*/
        }

        //单日比赛按时间正序
        /*if ($list) {
            krsort($list);
            $list = array_values($list);
        }*/

        if (!empty($list)) {
            array_multisort(array_column($list, 'start_time'), SORT_DESC, $list);
        }

        //获取头部公共信息
        $headInfo = $this->_head();
        //好友战报红点
        M('User_Flag')->triggerSetFlag(array('friend_report' => 0));

        $result = array(
            'period_info' => array(
                'win' => (int)$periodFriendInfo['win'],
                'lose' => (int)$periodFriendInfo['lose'],
            ),
            'list' => $list,
            'offset' => $offset + $limit,
            'is_last_page' => $isLastPage,
        ) + $headInfo;
        return $result;
    }

    /**
     * 检查双方好友上限
     * @param $playerId
     * @return int|bool
     */
    private function checkLimit($playerId)
    {
        //好友系统配置
        $friendConfig = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FRIEND_CONFIG, true);

        //扩容数量
        $buyNum = $this->getFriendLimit($playerId);
        //好友数量
        $friendNum = $this->redis->getPlayerFriendNum($playerId);

        $num = max($friendConfig['default_friend_num'] + $buyNum - $friendNum, 0);

        return $num;
    }

    /**
     * 好友切磋
     * @param $hostPlayerId
     * @param $guestPlayerId
     * @param $nowTime
     * @return int|array
     */
    private function friendFight($hostPlayerId, $guestPlayerId, $nowTime)
    {
        //周一批次号
        $batchNo = $this->period;

        $hostPlayerInfo = Redis('Player')->getPlayerById($hostPlayerId, array('user_code', 'player_name', 'image', 'team_id'));
        $guestPlayerInfo = Redis('Player')->getPlayerById($guestPlayerId, array('user_code', 'player_name', 'image', 'team_id'));
        //战斗
        /** @var Model_User_Lineup $lineupModel */
        $lineupModel = M('User_Lineup');
        $hostLineupId = $lineupModel->getLineupIdByType($hostPlayerId, Model_User_Lineup::LINEUP_TYPE_SEASON);
        if (empty($hostLineupId)) {
            E(Constant_Status::LINEUP_NOT_EXIST);
        }

        $guestLineupId = $lineupModel->getLineupIdByType($guestPlayerId, Model_User_Lineup::LINEUP_TYPE_SEASON);
        if (empty($guestLineupId)) {
            E(Constant_Status::LINEUP_NOT_EXIST);
        }

        /** @var Model_User_Fight $fightModel */
        $fightModel = M('User_Fight');
        $showHost = $fightModel->showPlayerInfo($hostPlayerId, Model_User_Lineup::LINEUP_TYPE_SEASON, Model_User_Lineup::LINEUP_SUBTYPE_COMMON);
        $showGuest = $fightModel->showPlayerInfo($guestPlayerId, Model_User_Lineup::LINEUP_TYPE_SEASON, Model_User_Lineup::LINEUP_SUBTYPE_COMMON);

        /** @var Model_User_Fight $fightModel */
        $fightModel = M('User_Fight');

        $matchId = Redis('Match')->getNewMatchId(1);
        $fightResult = $fightModel->fight(Model_User_Fight::FIGHT_TYPE_FRIEND, 0, [$hostLineupId, 0], [$guestLineupId, 0], $showHost, $showGuest, false, $matchId);

        //战斗失败
        if (!isset($fightResult['status']) || $fightResult['status'] != 1) {
            E(Constant_Status::FIGHT_FAIL);
        }

        //是否获胜
        $winner = ($fightResult['match_live']['host_score'] > $fightResult['match_live']['guest_score']) ? $hostPlayerId : $guestPlayerId;

        //记录玩家每周战报
        foreach (array($hostPlayerId => $fightResult['match_live']['host_score'], $guestPlayerId => $fightResult['match_live']['guest_score']) as $playerId => $score) {
            //添加比赛列表
            $this->redis->addPlayerMatchList($batchNo, $playerId, $matchId, $this->playerExpireTime);

            if ($winner == $playerId) {
                $isWin = 1;
                $this->redis->addPlayerMatchRecord($batchNo, $playerId, array('win' => 1), $this->playerExpireTime);

            } else {
                $isWin = 0;
                $this->redis->addPlayerMatchRecord($batchNo, $playerId, array('lose' => 1), $this->playerExpireTime);
            }
            //添加比赛列表详情（入库）
            $this->redis->addPlayerMatch($batchNo, $playerId, $matchId, array('score' => $score, 'is_win' => $isWin, 'report_id' => $fightResult['match_live']['report_id'], 'create_time' => $nowTime), $this->playerExpireTime);

        }

        //胜利玩家发送胜利宣言
        if ($winner == $hostPlayerId) {
            $tauntId = $this->redis->getPlayerTauntId($hostPlayerId, $hostPlayerInfo['team_id']);
            M('User_Player')->setPlayerId($guestPlayerId);
            $this->redis->setPlayerFriendInfo($guestPlayerId, $hostPlayerId, array('taunt_id' => $tauntId, 'view_time' => 0), $this->playerExpireTime);
        } else {
            $tauntId = $this->redis->getPlayerTauntId($guestPlayerId, $guestPlayerInfo['team_id']);
            M('User_Player')->setPlayerId($hostPlayerId);
            $this->redis->setPlayerFriendInfo($hostPlayerId, $guestPlayerId, array('taunt_id' => $tauntId, 'view_time' => 0), $this->playerExpireTime);
        }

        //切磋增加好友友情值
        list($addShipNum, $addOtherShipNum) = $this->addPlayerFriendShip($hostPlayerId, $guestPlayerId);

        $matchInfo = array(
            'type' => Model_User_Fight::FIGHT_TYPE_FRIEND,
            'report_id' => $fightResult['match_live']['report_id'],
            'match_id' => $matchId,
            'host_id' => $hostPlayerInfo['team_id'],
            'guest_id' => $guestPlayerInfo['team_id'],
            'host_player_id' => $hostPlayerId,
            'guest_player_id' => $guestPlayerId,
            'winner' => $winner,
            'host_score' => $fightResult['match_live']['host_score'],
            'guest_score' => $fightResult['match_live']['guest_score'],
            'host_ability' => $fightResult['host_team']['show_team']['team_ability'],
            'guest_ability' => $fightResult['guest_team']['show_team']['team_ability'],
            'host_add_ship' => $addShipNum,
            'guest_add_ship' => $addOtherShipNum,
            'start_time' => $nowTime,
        );

        //保存比赛信息
        Redis('Match')->setMatchInfo($matchId, $matchInfo, self::PERIOD_EXPIRE_SECONDS);

        //添加挑战次数
        $day = date('Ymd');
        M('User_Player')->setPlayerId($hostPlayerId);
        $this->redis->addPlayerFightNum($hostPlayerId, $day, array('num' => 1), $this->playerExpireTime);
        M('User_Player')->setPlayerId($guestPlayerId);
        $this->redis->addPlayerFightNum($guestPlayerId, $day, array('num' => 1), $this->playerExpireTime);

        M('User_Player')->setPlayerId($hostPlayerId);
        $matchInfo['host_player'] = $showHost;
        $matchInfo['guest_player'] = $showGuest;
        $matchInfo['host_add_ship'] = $addShipNum;
        $matchInfo['guest_add_ship'] = $addOtherShipNum;
        return $matchInfo;
    }

    /**
     * 增加好友友情等级
     * @param $playerId
     * @param $otherPlayerId
     * @return array
     * @throws Exception
     */
    public function addPlayerFriendShip($playerId, $otherPlayerId)
    {
        //好友系统配置
        $friendConfig = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FRIEND_CONFIG, true);
        if (empty($friendConfig['friend_ship'])) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $batchNo = date('Ymd');
        //获取玩家挑战次数
        $fightNum = $this->redis->getPlayerFightNum($playerId, $batchNo, 'num');

        $addShipNum = $addOtherShipNum = 0;
        if (!empty($friendConfig['friend_ship'][$fightNum])) {
            $addShipNum = $friendConfig['friend_ship'][$fightNum];
            $playerFriendLevel = Redis('Friends')->getPlayerFriendSystemInfo($playerId);
            //增加好友友情等级
            $updateData = $this->expToLevel($friendConfig['friend_ship'][$fightNum], $playerFriendLevel);
            M('User_Player')->setPlayerId($playerId);
            $this->redis->setPlayerFriendSystemInfo($playerId, $updateData, $this->playerExpireTime);

            //好友等级奖励红点
            $playerLevelId = $playerFriendLevel['level_id'] ?? 1;
            if($updateData['level_id'] > $playerLevelId) {
                M('User_Flag')->triggerSetFlag(array('friend_reward' => 1), $playerId);
            }
        }

        $otherFightNum = $this->redis->getPlayerFightNum($otherPlayerId, $batchNo, 'num');
        if (!empty($friendConfig['friend_ship'][$otherFightNum])) {
            $addOtherShipNum = $friendConfig['friend_ship'][$otherFightNum];
            $oPlayerFriendLevel = Redis('Friends')->getPlayerFriendSystemInfo($otherPlayerId);
            //增加好友友情等级
            $updateDataOther = $this->expToLevel($friendConfig['friend_ship'][$otherFightNum], $oPlayerFriendLevel);
            M('User_Player')->setPlayerId($otherPlayerId);
            $this->redis->setPlayerFriendSystemInfo($otherPlayerId, $updateDataOther, $this->playerExpireTime);

            //好友等级奖励红点
            $oPlayerLevelId = $oPlayerFriendLevel['level_id'] ?? 1;
            if($updateDataOther['level_id'] > $oPlayerLevelId) {
                M('User_Flag')->triggerSetFlag(array('friend_reward' => 1), $otherPlayerId);
            }
        }

        M('User_Player')->setPlayerId($playerId);

        return array($addShipNum, $addOtherShipNum);

    }

    /**
     * 玩家好友等级积分奖励
     * @return array
     * @throws Exception
     */
    public function getPointsRewardList()
    {
        $list = array();
        $rewardList = Static_Data::getPointsRewardList(Constant_Param::FRIENDS_SYSTEM_TYPE);
        $playerPoints = Redis('Friends')->getInfos($this->uid, $rewardList, ['reward_time']);
        //获取玩家等级
        $playerFriendLevel = Redis('Friends')->getPlayerFriendSystemInfo($this->uid);
        $playerFriendLevelId = $playerFriendLevel['level_id'] ?? 1;
        $friendLevelInfo = Static_Data::getFriendLevelInfo($playerFriendLevelId);
        $hasReward = 0;
        foreach ($rewardList as $index => $pointsId) {
            $pointsInfo = Static_Data::getPointsRewardInfo($pointsId);
            $rewardDetail = Static_Data::getRewardDetailInfo($pointsInfo['reward_detail_id']);
            //领取状态 0未达成 1可领取 2已领取
            $state = 0;
            if (!empty($playerPoints[$index]['reward_time'])) {
                $state = 2;
            } else {
                if ($friendLevelInfo['level'] >= $pointsInfo['num']) {
                    $state = 1;
                    $hasReward = 1;
                }
            }
            $list[] = array(
                'id' => $pointsId,
                'num' => $pointsInfo['num'],
                'reward_list' => tt_get_view_rewards($rewardDetail['awards']),
                'state' => $state
            );
        }

        return array(
            'score' => $friendLevelInfo['level'],
            'list' => $list,
        );
    }

    /**
     * 领取积分奖励
     *
     * @param $id
     * @return array
     * @throws Exception
     */
    public function receivePointsReward($id)
    {
        $this->addLock();
        $playerPoint = Redis('Friends')->getInfo($this->uid, $id, ['reward_time']);
        if (!empty($playerPoint['reward_time'])) {
            E(Constant_Status::PEV_MATCH_POINTS_REWARDED);
        }

        $staticPointReward = Static_Data::getPointsRewardInfo($id);
        if (empty($staticPointReward) || $staticPointReward['type'] != Constant_Param::FRIENDS_SYSTEM_TYPE) {
            E(Constant_Status::PARAM_ERROR);
        }

        $playerFriendLevel = Redis('Friends')->getPlayerFriendSystemInfo($this->uid);
        $playerFriendLevelId = $playerFriendLevel['level_id'] ?? 1;
        $friendLevelInfo = Static_Data::getFriendLevelInfo($playerFriendLevelId);

        if (empty($friendLevelInfo) || $friendLevelInfo['level'] < $staticPointReward['num']) {
            E(Constant_Status::PARAM_ERROR);
        }

        $staticRewardDetail = Static_Data::getRewardDetailInfo($staticPointReward['reward_detail_id']);
        $exchange = array();
        tt_reward_to_exchange($staticRewardDetail['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        $nowTime = tt_time();
        Redis('Friends')->setInfo($this->uid, $id, ['reward_time' => $nowTime], $this->playerExpireTime);
        Redis('Friends')->addList($this->uid, $id, $this->playerExpireTime);

        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'friendReward', array('points_reward_id' => $id));
        return array(
            'exchange' => $exchangeResult,
        );
    }

    /**
     * 玩家好友等级积分奖励
     * @param $id
     * @return int[]
     * @throws Exception
     */
    public function queueUpdateFlag($id)
    {
        $rewardList = Static_Data::getPointsRewardList(Constant_Param::FRIENDS_SYSTEM_TYPE);
        $playerPoints = Redis('Friends')->getInfos($this->uid, $rewardList, ['reward_time']);
        //获取玩家等级
        $playerFriendLevel = Redis('Friends')->getPlayerFriendSystemInfo($this->uid);
        $playerFriendLevelId = $playerFriendLevel['level_id'] ?? 1;
        $friendLevelInfo = Static_Data::getFriendLevelInfo($playerFriendLevelId);
        $hasReward = 0;
        foreach ($rewardList as $index => $pointsId) {
            if($pointsId == $id) {
                continue;
            }
            $pointsInfo = Static_Data::getPointsRewardInfo($pointsId);
            if (empty($playerPoints[$index]['reward_time']) && $friendLevelInfo['level'] >= $pointsInfo['num']) {
                $hasReward = 1;
            }
        }

        //好友等级奖励红点
        M('User_Flag')->setPlayerFlag(array('friend_reward' => $hasReward));
        Redis()->commitMulti();
        return array(
            'friend_reward' => $hasReward,
        );
    }

    /**
     * 处理经验提升等级
     * @param $exp
     * @param $playerFriendLevel
     * @return mixed
     * @throws Exception
     */
    private function expToLevel($exp, $playerFriendLevel = array())
    {
        $playerFriendLevel['exp'] = $playerFriendLevel['exp'] ?? 0;
        $playerFriendLevel['level_id'] = $playerFriendLevel['level_id'] ?? 1;
        $playerFriendLevel['level_up_exp'] = $playerFriendLevel['level_up_exp'] ?? 0;
        $addExp = $playerFriendLevel['exp'] + $exp;
        //任务等级信息
        $levelInfo = Static_Data::getFriendLevelInfo($playerFriendLevel['level_id']);

        if (!empty($levelInfo)) {
            //为0表示已升级到满级
            if (empty($levelInfo['next_level_id'])) {
                $playerFriendLevel['exp'] = $playerFriendLevel['level_up_exp'];
            } else {
                //减去当前升级所需经验得到剩余经验
                $surplusExp = $addExp - $levelInfo['exp'];
                if ($surplusExp < 0) {
                    $playerFriendLevel['level_up_exp'] = $levelInfo['exp'];
                    $playerFriendLevel['exp'] = $addExp;
                } else {
                    //递归调用
                    $playerFriendLevel['exp'] = 0;
                    $playerFriendLevel['level_id'] = $levelInfo['next_level_id'];
                    $levelInfo = Static_Data::getFriendLevelInfo($playerFriendLevel['level_id']);
                    $playerFriendLevel['level_up_exp'] = $levelInfo['exp'];
                    $playerFriendLevel = $this->expToLevel($surplusExp, $playerFriendLevel);
                }
            }
        }

        return $playerFriendLevel;
    }


    /**
     * 玩家名片
     * @param $userCode
     * @return array
     * @throws Exception
     */
    public function getPlayerNameCard($userCode, $lineupType = Model_User_Lineup::LINEUP_TYPE_SEASON, $isCenter = 0, $seasonId = 0)
    {
        $otherPlayerId = Redis('Player')->getPlayerIdByCode($userCode);
        if (empty($otherPlayerId)) {
            E(Constant_Status::PLATFORM_PLAYER_NOT_EXISTS);
        }

        $nowTime = tt_time();

        //是否过期
        $player = Redis('Player')->getPlayerById($otherPlayerId, ['expire_time', 'cancel_time']);
        //账号已注销
        if(!empty($player['cancel_time'])){
            E(Constant_Status::ROLE_HAS_CANCEL);
        }
        if (!empty($player['expire_time']) && $player['expire_time'] >= $nowTime){
            //获取朋友信息
            $friendInfo = $isCenter?array():$this->redis->getPlayerFriendInfo($this->uid, $otherPlayerId);

            $playerInfo = M('User_Fight')->showPlayerInfo($otherPlayerId, $lineupType);
            $playerInfo['lineup_type'] = $lineupType;
            $playerInfo['is_best'] = !empty($friendInfo['is_best']) ? 1 : 0;
            $playerInfo['is_friend'] = !empty($friendInfo['state']) && $friendInfo['state'] == self::STATE_AGREE ? 1 : 0;

            $minPlayerId = min($this->uid, $otherPlayerId);
            $maxPlayerId = max($this->uid, $otherPlayerId);
            $fightInfo = $this->redis->getPlayerFightInfo($minPlayerId, $maxPlayerId, array('fight_time', 'defier'));
            if ($nowTime - $fightInfo['fight_time'] > self::FIGHT_EXPIRE_DAY * 86400) {
                $fightInfo['defier'] = 0;
            }

            $playerInfo['fight_state'] = 0; //可发起挑战
            if (!$isCenter && $fightInfo['defier']) {
                if ($fightInfo['defier'] == $this->uid) {
                    $playerInfo['fight_state'] = 1; //自己发起挑战，可撤销挑战
                } else {
                    $playerInfo['fight_state'] = 2; //对方发起挑战，可接受挑战
                }
            }

            //阵容
            /** @var Model_User_Lineup $lineupModel */
            $lineupModel = M('User_Lineup');
            $lineupId = $lineupModel->getLineupIdByType($otherPlayerId, $lineupType);
            $playerInfo['ability'] = 0;
            if($seasonId){
                //限时联赛阵容
                $seasonInfo = Redis("Season")->getSeasonInfo($seasonId, array('type', 'type_id', 'sub_type_id', 'level', 'period'));
                if($seasonInfo['type'] == Model_User_Season::SEASON_TYPE_DEADLINE){
                    $lineupId = 0;
                    $playerInfo['season_team_id'] = 0;
                    $playerDeadlineInfo = M('User_DeadlineSeason')->getPlayerLineupBySeasonId($seasonId, $otherPlayerId);
                    if(!empty($playerDeadlineInfo['lineup_id'])){
                        $lineupId = $playerDeadlineInfo['lineup_id'];
                        $playerInfo['season_team_id'] = $playerDeadlineInfo['season_team_id'];
                    }
                    if(!empty($playerDeadlineInfo['invalid_lineup_ability'])){
                        $playerInfo['ability'] = $playerDeadlineInfo['invalid_lineup_ability'];
                    }
                }
            }
            $playerInfo['lineup_id'] = $lineupId;
            if (!empty($lineupId)) {
                $lineup = Redis('Lineup')->getLineupInfo($lineupId, array('ability'));
                $playerInfo['ability'] = $lineup['ability'];
            }
            //成就列表
            $achievementList = M('User_Achievement')->getPlayerLevelList($otherPlayerId);
            return array(
                'player_info' => $playerInfo,
                'achievement_list' => $achievementList,
            );
        }else{
            return $this->getPlayerNameCardByDbCache($otherPlayerId, $lineupType, $isCenter);
        }
    }

    public function getPlayerNameCardByDbCache($otherPlayerId, $lineupType, $isCenter){
        //临时缓存是否有数据
        $result = $this->redis->getPlayerNameCardInfoCache($otherPlayerId, $lineupType, $isCenter);
        if (empty($result)){
            //从mysql读取
            $result = $this->getPlayerNameCardByDb($otherPlayerId, $lineupType, $isCenter);
        }

        return $result;
    }

    /**
     * @param $otherPlayerId
     * @param $lineupType
     * @param $isCenter
     * @return array
     */
    public function getPlayerNameCardByDb($otherPlayerId, $lineupType, $isCenter){
        $playerInfo = $this->getPlayerFriendDbInfo($otherPlayerId, $lineupType, $isCenter);
        //阵容
        $playerLineupTypeInfo = Dao("Game_PlayerLineupType")->find('player_id = ? AND `type` = ? AND subtype = ? ', array($otherPlayerId, $lineupType, Model_User_Lineup::LINEUP_SUBTYPE_COMMON));
        $lineupId = $playerLineupTypeInfo['lineup_id'];
        $playerInfo['lineup_id'] = $lineupId;
        $playerInfo['ability'] = 0;
        if (!empty($lineupId)) {
            $lineup = Dao("Game_PlayerLineup")->find('id = ?', array($lineupId), 'ability');
            $playerInfo['ability'] = $lineup['ability'];
        }

        //成就列表
        $achievementList = M('User_Achievement')->getPlayerLevelListByDb($otherPlayerId);

        $res = array(
            'player_info' => $playerInfo,
            'achievement_list' => $achievementList,
        );

        $this->redis->setPlayerNameCardInfoCache($otherPlayerId, $lineupType, $isCenter, $res, Model_User_Player::CACHE_MYSQL_EXPIRE);

        return $res;
    }

    /**
     * 好友关系缓存
     * @param $otherPlayerId
     * @param $lineupType
     * @param $isCenter
     * @return array
     */
    public function getPlayerFriendDbInfo($otherPlayerId, $lineupType, $isCenter) {
        $playerInfo = $this->redis->getPlayerFriendInfoCache($this->uid, $otherPlayerId, $isCenter);
        if(empty($playerInfo)) {
            $nowTime = tt_time();
            //获取朋友信息
            $friendInfo = $isCenter?array():Dao("Game_PlayerFriend")->find('player_id = ? AND other_id = ? ', array($this->uid, $otherPlayerId));

            $playerInfo = M('User_Fight')->showPlayerInfoByDb($otherPlayerId, $lineupType);
            $playerInfo['lineup_type'] = $lineupType;
            $playerInfo['is_best'] = !empty($friendInfo['is_best']) ? 1 : 0;
            $playerInfo['is_friend'] = !empty($friendInfo['state']) && $friendInfo['state'] == self::STATE_AGREE ? 1 : 0;

            $minPlayerId = min($this->uid, $otherPlayerId);
            $maxPlayerId = max($this->uid, $otherPlayerId);

            $fightInfo = Dao("Game_PlayerFriendFight")->find('player_id = ? or other_id = ?', array($minPlayerId, $maxPlayerId), 'fight_time,defier');
            $fightInfo['fight_time'] = !empty($fightInfo['fight_time']) ? $fightInfo['fight_time'] : 0;

            if ($nowTime - $fightInfo['fight_time'] > self::FIGHT_EXPIRE_DAY * 86400) {
                $fightInfo['defier'] = 0;
            }

            $playerInfo['fight_state'] = 0; //可发起挑战
            if (!$isCenter && $fightInfo['defier']) {
                if ($fightInfo['defier'] == $this->uid) {
                    $playerInfo['fight_state'] = 1; //自己发起挑战，可撤销挑战
                } else {
                    $playerInfo['fight_state'] = 2; //对方发起挑战，可接受挑战
                }
            }

            $this->redis->setPlayerFriendInfoCache($this->uid, $otherPlayerId, $isCenter, $playerInfo, Model_User_Player::CACHE_MYSQL_EXPIRE);
        }

        return $playerInfo;
    }

    /**
     * 获取好友推荐列表
     * @return array[]
     * @throws Exception
     */
    public function getRecommendFriendList() {
        $playerId = $this->uid;
        $list = $this->redis->getRecommendFriendList($this->uid);
        $recommendFriendList = array();
        $nowTime = tt_time();
        if(!empty($list)) {
            foreach ($list as $otherPlayerId) {
                //获取嘲讽信息
                $friendInfo = $this->redis->getPlayerFriendInfo($playerId, $otherPlayerId);

                $playerInfo = M('User_Fight')->showPlayerInfo($otherPlayerId, Model_User_Lineup::LINEUP_TYPE_SEASON);
                $playerInfo['is_best'] = !empty($friendInfo['is_best']) ? 1 : 0;
                $playerInfo['is_friend'] = !empty($friendInfo['state']) && $friendInfo['state'] == self::STATE_AGREE ? 1 : 0;

                //是否已经申请
                $minTime = $nowTime - self::APPLY_EXPIRE_DAY * 86400;
                $applyList = $this->redis->getPlayerApplyList($otherPlayerId, $minTime, $nowTime);
                if (!empty($applyList[$this->uid]) && $applyList[$this->uid] > $minTime) {
                    $playerInfo['is_friend'] = 2;
                }

                //好友上限
                $playerInfo['has_limit'] = $this->checkLimit($playerId);

                $minPlayerId = min($playerId, $otherPlayerId);
                $maxPlayerId = max($playerId, $otherPlayerId);
                $fightInfo = $this->redis->getPlayerFightInfo($minPlayerId, $maxPlayerId, array('fight_time', 'defier'));
                if ($nowTime - $fightInfo['fight_time'] > self::FIGHT_EXPIRE_DAY * 86400) {
                    $fightInfo['defier'] = 0;
                }

                $playerInfo['fight_state'] = 0; //可发起挑战
                if ($fightInfo['defier']) {
                    if ($fightInfo['defier'] == $playerId) {
                        $playerInfo['fight_state'] = 1; //自己发起挑战，可撤销挑战
                    } else {
                        $playerInfo['fight_state'] = 2; //对方发起挑战，可接受挑战
                    }
                }

                $recommendFriendList[] = $playerInfo;
            }
        } else {
            //刷新推荐好友列表
            $this->freshRecommendFriendList();
        }
        return array(
            'list' => $recommendFriendList,
        );
    }

    /**
     * 手动刷新推荐列表
     * @return bool
     * @throws Exception
     */
    public function freshRecommendFriendList() {
        $this->addLock();
        $this->_freshPlayer();
        return true;
    }

    /**
     * 手动刷新推荐列表
     * @throws Exception
     */
    public function triggerFreshRecommendFriendList() {
        $data = array(
            'player_id' => $this->uid,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $this->uid, 'freshRecommendPlayer', $data);
        return true;
    }

    /**
     * 生成推荐好友列表
     * @return bool
     * @throws Exception
     */
    public function queueFreshRecommendPlayer()
    {
        $this->_freshPlayer();
        Redis()->commitMulti();
        return true;
    }

    /**
     * 刷新
     * @return bool
     * @throws Exception
     */
    public function _freshPlayer() {
        //好友系统配置
        $friendConfig = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FRIEND_CONFIG, true);
        if (empty($friendConfig['recommend_friend_num'])) {
            return false;
        }
        $recommendPlayerIds = array();
        //今日已匹配列表
        $batchNo = date("Ymd");
        $dayReplaceList = $this->redis->getDayRecommendFriendList($batchNo, $this->uid);

        $lineupId = M('User_Lineup')->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_PVE);
        $playerMaxAbility = Redis('Lineup')->getLineupInfo($lineupId, array('max_ability'));
        $playerMaxAbility = (int)$playerMaxAbility['max_ability'];
        //战力临界值
        $boundary = Redis('Lineup')->getPlayerAbilityBoundary($this->serverId, Model_User_Lineup::LINEUP_TYPE_PVE);
        $serverMinAbility = (int)$boundary['min'];
        $serverMaxAbility = (int)$boundary['max'];
        if (empty($serverMaxAbility)) {
            $serverMaxAbility = 1000;
        }

        //玩家好友列表
        $playerFriendList = $this->redis->getFriendsList($this->uid);

        $nowTime = tt_time();
        //查找战力上下范围
        $playerRange = $this->redis->getRecommendFriendAbilityRange($batchNo, $this->uid);
        $range = $playerRange ?: 10;
        //用户战力值向下取整
        $roundMaxAbility = tt_round_ability($playerMaxAbility);
        while (count($recommendPlayerIds) < $friendConfig['recommend_friend_num']) {
            $selectList = $selectScoreList = array();
            $min = $roundMaxAbility - $range;
            $max = $roundMaxAbility + $range;

            //已经找到临界值
            if ($min + 9 < $serverMinAbility && $max > $serverMaxAbility) {
                break;
            }

            if ($min + 9 >= $serverMinAbility) {
                $minList = Redis('Lineup')->getPlayerAbilityRangeList($this->serverId, Model_User_Lineup::LINEUP_TYPE_PVE, $min, $min + 9, true);
                if ($minList) {
                    $minKeysList = array_keys($minList);
                    $selectList = $minKeysList;
                }
            }
            if ($max != $min && $max <= $serverMaxAbility) {
                $maxList = Redis('Lineup')->getPlayerAbilityRangeList($this->serverId, Model_User_Lineup::LINEUP_TYPE_PVE, $max, $max + 9, true);
                if ($maxList) {
                    $maxKeysList = array_keys($maxList);
                    $selectList = array_merge($selectList, $maxKeysList);
                }
            }
            //首次循环,累加当前范围
            if ($range == 10) {
                $currList = Redis('Lineup')->getPlayerAbilityRangeList($this->serverId, Model_User_Lineup::LINEUP_TYPE_PVE, $roundMaxAbility, $roundMaxAbility + 9, true);
                if ($currList) {
                    $currKeysList = array_keys($currList);
                    $selectList = array_merge($selectList, $currKeysList);
                }
            }
            if (!empty($selectList)) {
                shuffle($selectList);
                $list = array_chunk($selectList, 10);
                foreach ($list as $playerIds) {
                    $playerList = Redis('Player')->getPlayers($playerIds, ['login_time']);
                    $playerExtraList = Redis('PlayerExtra')->getPlayersExtra($playerIds, array('add_friend_limit'));
                    foreach ($playerIds as $k => $userId) {
                        if (!empty($recommendPlayerIds) && in_array($userId, $recommendPlayerIds)) {
                            continue;
                        }
                        //不能匹配自己
                        if ($userId == $this->uid) {
                            continue;
                        }

                        //已经是好友
                        if(!empty($playerFriendList[$userId])) {
                            continue;
                        }

                        //好友上限
                        $otherPlayerLimit = max($friendConfig['default_friend_num'] + $playerExtraList[$k]['add_friend_limit'] - count($playerFriendList), 0);
                        if (empty($otherPlayerLimit)) {
                            continue;
                        }

                        //过滤玩家id
                        if (!empty($filterUids) && in_array($userId, $filterUids)) {
                            continue;
                        }

                        //近期登录的玩家
                        if ($playerList[$k]['login_time'] + 86400 * 3 < $nowTime) {
                            continue;
                        }

                        //今日已匹配的对手
                        if(isset($dayReplaceList[$userId])){
                            continue;
                        }

                        $recommendPlayerIds[] = $userId;
                        if(count($recommendPlayerIds) >= $friendConfig['recommend_friend_num']){
                            break 3;
                        }
                    }
                }

            }
            $range += 10;
        }

        $hasNum = count($recommendPlayerIds);
        if($hasNum < $friendConfig['recommend_friend_num'] && !empty($dayReplaceList)) {
            //过滤已推荐列表随机
            if(!empty($dayReplaceList)) {
                $diffRecommendPlayerIds = array_diff(array_keys($dayReplaceList), $recommendPlayerIds);
                if(!empty($diffRecommendPlayerIds)) {
                    shuffle($diffRecommendPlayerIds);
                    $addIds = array_slice($diffRecommendPlayerIds, 0, $friendConfig['recommend_friend_num'] - $hasNum);
                    $recommendPlayerIds = array_merge($recommendPlayerIds, $addIds);
                }
            }
        }

        if(!empty($recommendPlayerIds)) {
            foreach ($recommendPlayerIds as $recommendPlayerId) {
                //添加已推荐玩家
                $this->redis->addDayRecommendFriendList($batchNo, $this->uid, $recommendPlayerId);
                //添加当前推荐玩家列表
                $this->redis->addRecommendFriendList($this->uid, $recommendPlayerId, $this->playerExpireTime);
            }

            $lastRecommendFriendList = $this->redis->getRecommendFriendList($this->uid);
            if(!empty($lastRecommendFriendList)) {
                $diffLastList = array_diff($lastRecommendFriendList, $recommendPlayerIds);
                foreach ($diffLastList as $lastId) {
                    //清空列表
                    $this->redis->remRecommendFriend($this->uid, $lastId);
                }
            }
            //记录玩家最后刷新的战力区间
            $this->redis->addRecommendFriendAbilityRange($batchNo, $this->uid, $range);
        } else {
            //记录玩家最后刷新的战力区间
            $this->redis->delRecommendFriendAbilityRange($batchNo, $this->uid);
        }
        
        return true;
    }
}