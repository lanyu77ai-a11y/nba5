<?php
class Model_User_Player extends Model_User_Base {
    /**
     * token:前端通过该字段和后端进行交互
     * @var string
     */
    const TEAM_USER_TOKEN = 'TEAM_USER_TOKEN';

    /**
     * 唯一token key
     */
    const UNIQUIDKEY = '37c2n2991qd3v81v9te23fbds8715c06';

    /**
     * 玩家缓存有效期
     */
    const EXPIRE_TIME = 86400 * 31;

    /**
     * 最小有效期(有效期小于这个时间，意味玩家数据需要重新从DB加载)
     */
    const MIN_EXPIRE_TIME = 86400;

    /**
     * 新手天数
     */
    const NEW_COMER_DAY = 7;

    /**
     * 新手引导结束id
     */
    const FINISH_GUIDE_ID = 44000;

    /**
     * 玩家对应的uid
     * @var int
     */
    private $playerUid = 0;

    /**
     * [$playerSource 用户来源]
     * @var string
     */
    private $playerSource = '';

    /**
     * 免绑定渠道(注册时直接发放邮件)
     */
    const NO_BIND_CHANNEL = ['dsty'];

    //订阅功能类型
    const SUBSCRIPTION_STAGE_ON_HOOK = 'stage_on_hook';//征程挂机
    const SUBSCRIPTION_BOSS_ENERGY = 'boss_energy'; //个人boss精力
    const SUBSCRIPTION_BOSS_START = 'boss_start'; //boss到达
    const SUBSCRIPTION_SEASON_START = 'season_start'; //赛季比赛开始
    const SUBSCRIPTION_TEAM_DEFENSE = 'team_defense'; //球队保卫战(活动)

    const CACHE_MYSQL_EXPIRE = 86400*7;//从mysql获取的阵容信息缓存时间

    /**
     * 获取当前已登录用户信息
     *
     * @param string $userTokens
     * @return int|array
     */
    public function getUserByToken(string $userTokens){
        $userTokens = explode('-', $userTokens);
        $userCode = $userTokens[0] ?? '';
        $userToken = $userTokens[1] ?? '';

        // 根据token获取用户信息
        $localUserToken = Redis('Player')->getUserCodeInfo($userCode, array('token', 'expire_time', 'player_id', 'tzpt_user_id'));
        //redis不存在或者已过期
        if(empty($localUserToken['token']) || $localUserToken['expire_time'] < tt_time()){
            E(Constant_Status::PLATFORM_CHECK_TOKEN_FAIL);
        }
        //参数非法
        if($localUserToken['token'] != $userToken){
            E(Constant_Status::PLATFORM_TOKEN_REPLACEMENT);
        }

        return $localUserToken;
    }

    /**
     * 获取游戏玩家列表
     * @param $thirdUser
     * @return array
     */
    public function getThirdUser($thirdUser) {
        $lockResult = $this->addLock('LOCK:GET_USER_INFO:'.$thirdUser['user_code']);
        if(!$lockResult) {
            E(Constant_Status::PLAYER_LOCKED);
        }

        $thirdUser['original_server_id'] = $thirdUser['server_id'];
        $lastServer = Static_Data::getLatestServerByOldId($thirdUser['original_server_id']);
        if ($lastServer) {
            //被合服过
            $thirdUser['server_id'] = $lastServer['id'];
        }
        $registerPlayerId = 0;
        $list = [];
        $playerIds = Redis('Player')->getPlayerList($thirdUser['uid'], true);

        if ($playerIds) {
            $isCancel = false;
            $fields = ['player_name', 'image', 'user_code', 'state', 'login_time', 'third_uid', 'channel', 'id', 'create_time', 'level', 'team_id', 'server_id', 'original_server_id', 'user_id', 'os', 'sub_from', 'cancel_time', 'is_merge_out', 'mobile'];
            $playerInfos = Redis('Player')->getPlayers($playerIds, $fields);
            foreach ($playerInfos as $k => $playerInfo) {
                if (!$playerInfo['original_server_id']) {
                    $playerInfo['original_server_id'] = $playerInfo['server_id'];
                }
                if ($playerInfo['original_server_id'] != $thirdUser['original_server_id']) {
                    continue;
                }

                //过滤已注销账号
                if ($playerInfo['cancel_time']) {
                    //合服剔除的玩家不算自动注销
                    if (!$playerInfo['is_merge_out']) {
                        $isCancel = true;
                    }
                    continue;
                }
                $playerId = $playerIds[$k];
                $playerInfo['id'] = $playerId;

                //更换成新图像
                if (!empty($thirdUser['head_img']) && $thirdUser['head_img'] != $playerInfo['image']) {
                    $playerInfo['image'] = $thirdUser['head_img'];
                    Redis('Player')->save($playerId, ['image' => $playerInfo['image']]);
                    M("User_Nation")->updateCenetrPlayerInfo(array('image' => $playerInfo['image']), $playerId);
                }

                //更换操作系统
                if (!empty($thirdUser['os']) && (empty($playerInfo['os']) || $thirdUser['os'] != $playerInfo['os'])) {
                    $playerInfo['os'] = $thirdUser['os'];
                    Redis('Player')->save($playerId, ['os' => $playerInfo['os']]);
                }

                //记录零境用户注册渠道
                if($playerInfo['channel'] == 'linking' && $playerInfo['sub_from'] == 'linking' && !empty($thirdUser['platform_params']['sub_channel_cn']) && $thirdUser['platform_params']['sub_channel_cn'] != $playerInfo['sub_from']){
                    $playerInfo['sub_from'] = $thirdUser['platform_params']['sub_channel_cn'];
                    Redis('Player')->save($playerId, ['sub_from' => $playerInfo['sub_from']]);
                }

                //记录玩家手机号
                if (!empty($thirdUser['platform_params']['bind_mobile'])) {
                    if(empty($playerInfo['mobile'])){
                        $playerInfo['mobile'] = $thirdUser['platform_params']['bind_mobile'];
                        Redis('Player')->save($playerId, ['mobile' => $playerInfo['mobile']]);
                    }
                    //记录手机号对应的玩家++
                    Redis('Player')->addMobilePlayerList($thirdUser['platform_params']['bind_mobile'], $playerId, tt_time());
                }

                $list[] = $this->getLoginPlayerInfo($playerInfo, 1, 0);
            }

            //账号已注销
            if ($isCancel && !$list) {
                E(Constant_Status::ROLE_HAS_CANCEL);
            }
        }

        if (!$list) {
            $playerInfo = $this->register($thirdUser);
            $list[] = $this->getLoginPlayerInfo($playerInfo , 1, 1);
            $registerPlayerId = $playerInfo['id'];
        }

        $onceRewardParam = [];
        $todayZero = 0;
        if (in_array($thirdUser['tz_channel'], ['zhijian', 'qqgame'])) {
            $todayZero = strtotime(date('Ymd'));
            $onceRewardParam = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ONCE_REWARD, true);
        }

        $expireTime = tt_time() + C('TOKEN_EXPIRE');
        foreach ($list as &$item) {
            $token = $this->genUserToken($item['user_code']);
            $item[self::TEAM_USER_TOKEN] = $item['user_code'].'-'.$token;
            $saveTokenInfo = [
                'token' => $token,
                'expire_time' => $expireTime,
                'tzpt_user_id' => $thirdUser['uid'],
                'ip' => tt_get_ip(),
            ];
            if ($registerPlayerId) {
                $saveTokenInfo['player_id'] = $registerPlayerId;
            }

            Redis('Player')->setUserCodeInfo($item['user_code'], $saveTokenInfo);

            $onceReward = [];
            if ($onceRewardParam) {
                $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($item['player_id'], array_keys($onceRewardParam));
                foreach ($onceRewardParam as $key => $rewardDetailId) {
                    $rewardDetail = Static_Data::getRewardDetailInfo($rewardDetailId);
                    $rewardList = tt_get_view_rewards($rewardDetail['awards']);
                    if ($key == 'share' && !empty($playerExtraInfo[$key]) && $playerExtraInfo[$key] < $todayZero) {
                        $playerExtraInfo[$key] = 0;
                    }
                    $onceReward[$key] = array(
                        'time' => !empty($playerExtraInfo[$key]) ? $playerExtraInfo[$key] : 0,
                        'reward_list' => $rewardList,
                    );
                }
            }

            $item['once_reward'] = $onceReward;
            unset($item['player_id']);
        }

        $staticServerInfo = Static_Data::getServerInfo($thirdUser['server_id']);
        $staticLogoFunction = Static_Data::getFunctionInfo(Model_User_Function::SWITCH_NBA_LOGO);
        //功能开关
        $switchList = Static_Data::getFunctionList(Model_User_Function::TYPE_COMMON);
        if (!empty($staticLogoFunction['state']) && !empty($staticLogoFunction['extra'])) {
            if (in_array($thirdUser['tz_channel'], json_decode($staticLogoFunction['extra'], true))) {
                $staticLogoFunction['state'] = 0;
            }
        }

        $subChannel = '';
        if (!empty($thirdUser['platform_params']['sub_channel_cn'])) {
            $subChannels = explode('|', $thirdUser['platform_params']['sub_channel_cn']);
            if ($subChannels) {
                $subChannel = current($subChannels);
            }
        }

        //零境账号 更新已绑定手机号(可能在其他区服绑过)
        if($thirdUser['tz_channel'] == 'linking' && !empty($thirdUser['platform_params']['bind_mobile'])){
            $tzptUser = Redis('Player')->getTzptUserById($thirdUser['uid'], array('mobile'));
            if(empty($tzptUser['mobile'])){
                //保存tzpt_uid对应的手机号
                Redis('Player')->setTzptUserById($thirdUser['uid'], array('mobile'=>$thirdUser['platform_params']['bind_mobile'], 'bind_time'=>tt_time()));
                Redis('Player')->setNxMobileTzptUser($thirdUser['tz_channel'], $thirdUser['platform_params']['bind_mobile'], $thirdUser['uid']);
            }
        }
        //用户重新登录，检查是否有申请注销账号的请求
        M("User_Home")->cancelLogoffApply($thirdUser['uid']);
        $staticServerInfo = Static_Data::getServerInfo($thirdUser['server_id']);
        $iosPay = (int)M('User_Function')->isOpen(Model_User_Function::SWITCH_IOS_PAY, 0, $thirdUser['tz_channel'], $subChannel);
        return [
            'ios_pay' => $iosPay,
            'nba_logo' => !empty($staticLogoFunction['state'])?(int)$staticLogoFunction['state']:0,
            'list' => $list,
            'switch_list' => $switchList,
        ];
    }



    /**
     * 设置玩家用户id
     * @param $uid
     */
    public function setPlayerUid($uid) {
        $this->playerUid = $uid;
    }

    /**
     * 生成唯一的随机 userToken
     * @return string
     */
    private function genUserToken($userCode) {
        return sha1(uniqid($userCode) . mt_rand(1, 10000). self::UNIQUIDKEY);
    }

    /**
     * 注册
     * @param $thirdUser
     * @return array
     */
    private function register($thirdUser) {
        $serverId = $thirdUser['server_id'];
        $nowTime = tt_time();
        $playerId = Redis('Player')->getCreateId('player');
        $userCode = HASHIDS()->encodeNum($playerId);
        if($thirdUser['use_player_name'] && $thirdUser['player_name']) {
            $playerName = $thirdUser['player_name'];
            //昵称不能重复
            if(Redis('Player')->getPlayerIdByName($serverId, $playerName)) {
                $playerName = $playerName.'_'.$userCode;
            }
        } else {
            $playerName = '网友'.$userCode;
        }


        $regStatus = $this->getRegStatus($thirdUser);
        if(empty($regStatus)){
            E(Constant_Status::FUNCTION_CLOSED);
        }
        //玩家昵称=》ID 列表（查找添加好友）
        Redis('Player')->addPlayerName($serverId, $playerName, $playerId);

        $playerOutInfo = Redis('PlayerOut')->getPlayerOut($thirdUser['uid'], ['state']);
        $playerInfo = [
            'id' => $playerId,
            'user_id' => $thirdUser['uid'],
            'server_id' => $serverId,
            'original_server_id' => $thirdUser['original_server_id'],
            'player_name' => $playerName,
            'image' => $thirdUser['head_img'] ?? '',
            'team_id' => 0,
            'team_icon_id' => 0,
            'user_code' => $userCode,
            'channel' => $thirdUser['tz_channel'],
            'third_uid' => $thirdUser['tz_third_uid'],
            'from' => $thirdUser['platform_params']['channel_cn'] ?? '',
            'sub_from' => $thirdUser['platform_params']['sub_channel_cn'] ?? '',
            'level' => 1,
            'state' => 1,
            'vip'   => 0,
            'vip_exp' => 0,
            'create_time' => $nowTime,
            'login_time' => $nowTime,
            'expire_time' => $nowTime + self::EXPIRE_TIME,
            'online_time' => $nowTime,
            //是否进过父游戏（只在注册时记录，后续登录不再更新此字段）
            'parent_game' => !empty($thirdUser['parent_game'])?$thirdUser['parent_game']:0,
            'is_out' => (int)$playerOutInfo['state'],
            'openid'=> $thirdUser['openid'] ?? '',
            'os'=>!empty($thirdUser['os'])?$thirdUser['os']:"",
            'mobile'=>!empty($thirdUser['platform_params']['bind_mobile'])?$thirdUser['platform_params']['bind_mobile']:"",
        ];
        $this->setPlayerId($playerId, $playerInfo);
        //日志库记录玩家登录
        M('Common_Tracer')->trace(Model_Common_Tracer::PLAYER_LOGIN, $playerId, 1);
        Redis('Player')->save($playerId, $playerInfo);
        Redis('Player')->addPlayerList($thirdUser['uid'], $playerId, $nowTime);

        //被邀请人注册
        M('User_Share')->shareInvitedRegTrigger($thirdUser);
        //称号初始化
        M('User_Title')->initTitleUnlockNum();

        //发放绑定手机号邮件
        $this->sendBindMobileMessage($playerInfo['channel']);
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'vipPrivilege');
        //上报用户信息:注册角色
        if($playerInfo['channel'] == 'zuiyou'){
            M("User_Home")->reportChannel($playerInfo, "TYPE_CREATE_ROLE", array(
                'server_id'=>$this->serverId,
                'role_id'=>$playerInfo['user_code'],
                'role_name'=>$playerInfo['player_name'],
            ));
        }
        //零境抖音:添加抖音openid
        if($playerInfo['channel'] == 'linking' && strpos($playerInfo['sub_from'], 'linking_douyin') !== false && !empty($playerInfo['openid'])){
            Redis('Player')->addLinkingDouyinOpenid($playerInfo['openid'], $this->uid);
        }
        return $playerInfo;
    }

    /**
     * 登录信息
     * @param $playerInfo
     * @return array
     */
    private function getLoginPlayerInfo($playerInfo, $uploadPlayer = 0 , $isRegister = 0) {
        $result = [
            'player_id' => $playerInfo['id'],
            'player_name' => $playerInfo['player_name'],
            'user_code' => $playerInfo['user_code'],
            'state' => $playerInfo['state'],
            'login_time' => $playerInfo['login_time'],
            'server_id' => $playerInfo['server_id'],
        ];
        //渠道上传用户信息
        if($uploadPlayer){
            $thirdUid = $playerInfo['third_uid'];
            if($playerInfo['channel'] == 'quick'){
                list($channelId, $thirdUid) = explode(":", $playerInfo['third_uid']);
            }
            $serverInfo = Static_Data::getServerInfo($playerInfo['server_id']);
//            $playerResource = Redis('Resource')->getById($playerInfo['id'], array("credit"));
            $result['channel_info'] = array(
                'isCreateRole'=>$isRegister,
                'roleCreateTime'=>$playerInfo['create_time'],
                'third_uid'=>$thirdUid,
                'serverId'=> C('APP_INFO.server_id'),
                'serverName'=> C('APP_INFO.server_name'),
//                'userRoleBalance'=>!empty($playerResource['credit'])?$playerResource['credit']:0,
                'vipLevel'=>0,
                'userRoleLevel'=>$playerInfo['level'],
                'partyId'=>$playerInfo['team_id'],
                'user_id'=>$playerInfo['user_id'],
                'user_server_id'=>$playerInfo['server_id'],
                'user_server_name'=>$serverInfo['name'],
                'user_code'=>$playerInfo['user_code'],
            );
        }
        return $result;
    }

    /**
     * 进入游戏
     * @param $userCode
     * @return array
     */
    public function start($userCode) {
        $playerIds = Redis('Player')->getPlayerList($this->playerUid);
        if(empty($playerIds)) {
            E(Constant_Status::PLATFORM_PLAYER_LIST_EMPTY);
        }
        $player = [];
        foreach ($playerIds as $playerId) {
            $playerInfo = Redis('Player')->getPlayerById($playerId, ['id', 'team_id', 'user_code', 'expire_time', 'server_id', 'channel', 'sub_from', 'vip', 'online_time','openid']);
            if($playerInfo['user_code'] == $userCode) {
                $player = $playerInfo;
                break;
            }
        }

        if(empty($player['id'])) {
            E(Constant_Status::ILLEGAL_REQUEST);
        }

        $nowTime = tt_time();
        $isNew = 0;
        if(empty($player['team_id'])) {
            $isNew = 1;
        }
        $this->setPlayerId($player['id'], $player);

        $this->addLock();
        $isWait = 0;
        $loadType = 0;
        if($player['expire_time'] - $nowTime < self::MIN_EXPIRE_TIME) {
            //缓存过期小于1天（包含已过期，则从数据库加载），必须等待加载完成后才能进入游戏
            $isWait = 1;
            $loadType = 2;
        } elseif (($player['expire_time'] - $nowTime) < self::EXPIRE_TIME / 2) {
            //队列重置缓存过期时间
            $loadType = 1;
            //延期也需要等待，数据延期好了 玩家才能进游戏
            $isWait = 1;
        }
        if($loadType) {
            $this->checkSendReturnMessage($player);
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_RELOAD, $this->uid, 'reloadPlayer', ['player_id' => $this->uid, 'load_type' => $loadType]);
            //执行reload的玩家,先写入login_time,可能玩家走不到loginOk方法,就关闭浏览器
            Redis('Player')->save($this->uid, ['login_time' => $nowTime, 'online_time' => $nowTime]);
        }
        $staticServer = Static_Data::getServerInfo($player['server_id']);
        $isOpenidUpload = 0;
        if($player['channel'] == 'linking' && !empty($player['openid'])){
            $isOpenidUpload = Redis('Player')->isLinkingOpenidUpload($player['openid']);
        }
        //抖音获客免费改球队一次标记(过期不处理)
        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($player['id'], ['douyin_simulate_free_team']);

        $result = [
            'is_new' => $isNew,
            'is_wait' => $isWait,
            'server_id' => $player['server_id'],
            'user_code' => $userCode,
            'load_type' => $loadType,
            'linking_upload'=>$isOpenidUpload,
            'douyin_simulate_free_team'=>(int)$playerExtraInfo['douyin_simulate_free_team'],
        ];
        return $result;
    }

    /**
     * 心跳(2分钟1次)
     */
    public function heartbeat() {
        $nowTime = tt_time();
        Redis('Player')->save($this->uid, ['online_time' => $nowTime]);
        Redis('Player')->addOnlinePlayer($this->uid, $nowTime);
        //----NBA2.0-------------
        //心跳触发每日红点
        M('User_Flag')->triggerHeartbeatDayFlag();
        //心跳触发红点
        M('User_Flag')->triggerHeartbeatFlag();
        //心跳计算触发礼包
        M('User_ActivityTriggerGift')->triggerGift();
        //球队保卫战玩家自动恢复体力
        M('User_ActivityTeamDefense')->giveTeamDefenseTimes();
        //恢复征程体力
        M('User_Stage')->restorePower();
        $result = array(
            'show_player' => json_encode(M('User_Season')->showPlayerInfo($this->uid)),
        );
        return $result;
    }

    /**
     * 是否加载完成
     * @return array
     */
    public function loading() {
        $nowTime = tt_time();
        $player = Redis('Player')->getPlayerById($this->uid, ['expire_time']);
        $isWait = 0;
        if(($player['expire_time'] - $nowTime) < self::EXPIRE_TIME / 2){
            $isWait = 1;
        }
        $ok = (int)(!$isWait);
        $result = [
            'ok' => $ok,
        ];
        return $result;
    }

    /**
     * 游戏登录
     * @return array
     * @throws Exception
     */
    public function login($lastUptime, $channelType=0) {
        $player = Redis('Player')->getPlayerById($this->uid, ['user_code', 'player_name', 'image', 'team_id','team_icon_id',
            'level', 'vip', 'vip_exp', 'state', 'channel', 'third_uid', 'create_time', 'mobile', 'server_id', 'user_id']);
        if($player['channel'] == 'linking'){
            $player['image'] = '';
        }
        //不能去掉，长连接用到
        $player['id'] = $this->uid;
        $player['server_pid'] = C('APP_INFO.server_id');

        //联系客服玩家渠道
        $player['service_channel'] = $this->getPlayerServiceChannel($player);
        $player['season_level'] = M('User_Season')->getLevel($this->uid);
        $player['max_season_level'] = M('User_Season')->getLevel($this->uid, 'max_level');
        $playerLoginData = $this->getLoginPlayerData($player);
        //检查注销账号申请
        M("User_Home")->cancelLogoffApply($player['user_id']);
        $showPlayer = M('User_Season')->showPlayerInfo($this->uid);
        $staticServer = Static_Data::getServerInfo($player['server_id']);
        $result = array(
            'ws_url' => C('WS.url'),
            'player_data' => $playerLoginData,
            'show_player' => json_encode($showPlayer),
            'static_data' => $this->getLoginStaticData($lastUptime),
            'server_list' => Static_Data::getAllServerList(1),
        );
        //上报用户信息:开始游戏
        if($player['channel'] == 'zuiyou'){
            M("User_Home")->reportChannel($player, "TYPE_START_GAME", array(
                    'server_id'=>$this->serverId,
                    'role_id'=>$player['user_code'],
                    'role_name'=>$player['player_name'],
                    'role_level'=>$player['level'],
                ));
        }
        if(!empty($channelType)){//特殊渠道参数
            M('User_Home')->playerChannelSp($channelType);
        }
        return $result;
    }

    /**
     * 登录成功后调用(一定要在长连接建立[包含签名]之后)
     * @return array
     */
    public function loginOk($isFromSecondFloor = false) {
        $player = Redis('Player')->getPlayerById($this->uid, ['create_time', 'login_time', 'online_time', 'vip', 'mobile', 'store_repair_time']);
        $this->_login($player, $isFromSecondFloor);
        return [];
    }


    /**
     * 登录玩家数据统一在这里实现
     * @return array
     * @throws Exception
     */
    private function getLoginPlayerData($player) {
        $playerExtra = $this->getPlayerExtra($player);
        //一个天众平台账号  只能绑定一个手机号
        $bindMobile = 0;
        $user = Redis('Player')->getTzptUserById($player['user_id'], array('mobile'));
        if(empty($user['mobile'])){
            if (M('User_Function')->isOpen(Model_User_Function::SWITCH_BIND_MOBILE)) {
                $bindMobile = 1;
            }
        }

        $result = array(
            'guide_list'       => $this->getGuideList(),
            'card_list'        => M('User_Cards')->getCardList(),
            'lineup_card_list' => M('User_Lineup')->getLoginLineupList(),
            'coach_card_list'  => M('User_CoachCards')->getCardList(),
            'coach_member_list'=> M('User_CoachCards')->getPlayerCoachCardMemberList(),
            'resource'         => M('User_Resource')->getAllResource(),
            'player_extra'     => $playerExtra,
            'socket_sign'      => $this->getSocketSign([$this->uid, $player['user_code'], tt_time()]),
            'card_shop'        => M('User_CardShop')->getLoginCardShop(),
            'notice_list'      => $this->getNoticeList(),
            'team_skin'        => M('User_TeamSkin')->getLoginTeamSkinList($player),
            'team_icon'        => M('User_TeamIcon')->getLoginTeamIconList($player),
            'player'           => $player,
            'function'         => M('User_Function')->getLoginInfo(),
            'society'          => M('User_Society')->getLoginData(),
            'skill'            => M('User_Skill')->getLoginData(),
            'flag_list'        => M('User_Flag')->getPlayerFlag($this->uid),
            'stage'            => M('User_Stage')->getLoginData(),
            'member_list'       => M('User_Cards')->getPlayerCardMemberList(),
            'vip_custom_service' => M('User_Player')->hasVipCustomService(),
            'floor'            => M('User_Stadium')->getUseFloor($this->uid),
            'day_buff_refresh_num' => M('User_Buff')->getRefreshNum(),
            'member_nickname_list' => M('User_Cards')->getLoginNicknameList(),
            'subscription' => $this->getPlayerPushedSubscription(),
            'bind_mobile'  => $bindMobile,
            //功能预览
            'preview_status' => M('User_Preview')->previewStatus(),
            'red_packet_info' => M('User_RedPacket')->getLoginRedPacketInfo(),
            'star_career_list' => M('User_StarCareer')->getMemberList($this->uid),
            'coach_badge_list' => M('User_PlayerCoachBadge')->getCoachBadgeList(),
            'payment_status' => M('User_Home')->getPaymentStatus(),
        );
        M("User_Flag")->triggerFlag($this->uid, 'nation');
        return $result;
    }

    /**
     * websocket登录验签
     * @param $signArr
     * @return array
     */
    public function getSocketSign($signArr) {
        $md5Str = md5(implode('', $signArr));
        return array(
            'sign_str' => $md5Str,
            'sign' => sha1($md5Str.C('WS.private_key')),
        );
    }

    /**
     * 获取登录静态数据(前端static.json+前端localStorage.static_data+本次更新的static_data=完整静态数据)
     * @param $lastUptime
     * @return array|mixed
     * @throws Exception
     */
    private function getLoginStaticData($lastUptime) {
        $diffStaticData = Static_Data::getDiffStaticData();
        if(empty($lastUptime) || (!empty($diffStaticData['last_uptime']) && $lastUptime < $diffStaticData['last_uptime'])) {
            $lastUptime = !empty($diffStaticData['last_uptime']) ? $diffStaticData['last_uptime'] : 0;
        }
        unset($diffStaticData['last_uptime']);
        foreach ($diffStaticData as $table => &$data) {
            foreach ($data as $k => $v) {
                if ($v['uptime'] <= $lastUptime) {
                    unset($data[$k]);
                }
            }
            if(empty($data)) {
                unset($diffStaticData[$table]);
            }
        }
        $diffStaticData['last_uptime'] = tt_time();
        return $diffStaticData;
    }

    /**
     * 登录活动(首页活动列表【七日、首充等】)
     * @param $player
     * @param $playerLoginData
     * @return array
     */
    private function getLoginActivityData($player, &$playerLoginData) {
        list($isNewComer, , $endTime) = $this->checkNewComer(self::NEW_COMER_DAY, $player);

        $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('new_seven_type', 'open_new_fourteen_time', 'new_hand_send_reward_time'));

        $activityIds = [];
        $sevenDay = [
            'activity_id'     => 0,
            'reward_end_time' => $endTime,
            'new_seven_type'  => 0,
            'type'            => 0,//1:7天 2:14天
        ];

        //新手7日类型配置
        $newHandParam = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_NEW_HAND, true);

        $newHandType = $newHandParam['new_hand_type'];
        //7日内
        if($isNewComer) {
            //新注册
            if (empty($playerExtra['new_seven_type'])){

                //设置新手7日类型
                Redis('PlayerExtra')->savePlayerExtra($this->uid, ['new_seven_type' => $newHandType], $this->playerExpireTime);

                $playerExtra['new_seven_type'] = $newHandType;
            }

            if ($playerExtra['new_seven_type'] == 1){
                $static7DayActivity = M('User_Activity')->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_TYPE_NEW_COMER);
                if ($static7DayActivity) {
                    $activityIds[] = $static7DayActivity['id'];
                    $sevenDay['activity_id'] = $static7DayActivity['id'];
                }
            }elseif ($playerExtra['new_seven_type'] == 2){
                $static7DayActivity = M('User_Activity')->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_NEW_HAND);
                if ($static7DayActivity) {
                    $activityIds[] = $static7DayActivity['id'];
                    $sevenDay['activity_id'] = $static7DayActivity['id'];
                }
            }
            $sevenDay['new_seven_type'] = $playerExtra['new_seven_type'];
            $sevenDay['type']           = 1;
        }else{
            //第二种才有14天阶段的新手
            if ($newHandType == 2 || !empty($playerExtra['open_new_fourteen_time'])){
                //未开启14天新手
                if (empty($playerExtra['open_new_fourteen_time'])){
                    $openNewFourteenTime = strtotime(date('Ymd'));
                    //设置新手7日类型
                    Redis('PlayerExtra')->savePlayerExtra($this->uid, ['open_new_fourteen_time' => $openNewFourteenTime], $this->playerExpireTime);

                    $playerExtra['open_new_fourteen_time'] = $openNewFourteenTime;

                    //触发添加修复新手7日数据
                    $this->triggerRepairNewHand($this->uid);

                    //第二阶段(新人卡包抽卡次数重置)
                    $this->triggerNewHandCardShopReset($this->uid);
                }

                //14日是否结束
                $currDateTime = strtotime(date('Ymd'));
                $sevenEndTime = $playerExtra['open_new_fourteen_time'] + 6*86400;
                if ($currDateTime <= $sevenEndTime){
                    $static7DayActivity = M('User_Activity')->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_NEW_HAND);
                    if ($static7DayActivity) {
                        $activityIds[] = $static7DayActivity['id'];
                        $sevenDay['activity_id'] = $static7DayActivity['id'];
                        $sevenDay['new_seven_type'] = $newHandType;
                        $sevenDay['type']           = 2;
                        $sevenDay['reward_end_time'] = $sevenEndTime + 86399;
                    }
                }else{//14日结束发未领取的奖励
                    if (empty($playerExtra['new_hand_send_reward_time'])){
                        $this->triggerNewHandSendReward($this->uid);
                    }
                }
            }
        }

        //首充
        $firstPayActivityRow = M('User_Activity')->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_TYPE_FIRST_PAY);
        $firstPay = array();
        if(!empty($firstPayActivityRow)){
            $staticActivityInfo = Static_Data::getActivityInfo($firstPayActivityRow['id']);
            M('User_Activity')->getActivityTimeByPlayer($staticActivityInfo);

            if(tt_time() < $staticActivityInfo['reward_end_time']) {
                $playerActivity = Redis('Flag')->getPlayerActivity($this->uid, $firstPayActivityRow['id'], ['num']);
                $firstPay['has_red'] = (int)$playerActivity['num'];
                //资源转换
                $firstPay['activity_id'] = $firstPayActivityRow['id'];
                $firstPay['dialog'] = Redis('PlayerActivity')->firstPayIsShow($this->uid);
            }
        }

        //首充礼包
        $firstPayGiftActivityRow = M('User_Activity')->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_TYPE_FIRST_PAY_GIFT);
        $firstPayGift = array();
        if(!empty($firstPayGiftActivityRow)){
            $staticActivityInfo = Static_Data::getActivityInfo($firstPayGiftActivityRow['id']);
            $staticActivityInfo['batch_no'] = date('Ymd', $staticActivityInfo['start_time']);

            //购买首充礼包信息
            $playerFistPayGiftInfo = Redis('Activity')->getPlayerFirstPayGiftInfo($firstPayGiftActivityRow['id'], $staticActivityInfo['batch_no'], $this->uid, array('first_buy_time', 'buy_time_list'));

            if(!empty($playerFistPayGiftInfo['first_buy_time'])) {
                //全部领完直接消失礼包
                $giftList = Static_Data::getActivityFirstPayGiftList($firstPayGiftActivityRow['id']);
                $receiveNum = 0;
                $giftDetailNum = count(array_merge(...array_column($giftList, 'reward_details')));
                foreach ($giftList as $giftInfo) {
                    foreach ($giftInfo['reward_details'] as $dayIndex => $rewardDetailId) {
                        $playerFistPayGiftRewardInfo = Redis('Activity')->getPlayerFirstPayGiftRewardInfo($staticActivityInfo['id'], $staticActivityInfo['batch_no'], $giftInfo['id'], $dayIndex + 1, $this->uid, array('create_time'));
                        if(!empty($playerFistPayGiftRewardInfo['create_time'])) {
                            $receiveNum++;
                        }
                    }
                }
                if($receiveNum >= $giftDetailNum) {//已领完不显示
                    $staticActivityInfo['reward_end_time'] = 0;
                }else{
                    //第一天不管什么时候开始充,第二天都是0点开始 算剩余天数2天
                    $dateTime = strtotime(date('Y-m-d 23:59:59', $playerFistPayGiftInfo['first_buy_time']));
                    $endTime = $dateTime + 86400 * 2;
                    $staticActivityInfo['end_time'] = $staticActivityInfo['reward_end_time'] = $endTime;
                }
            }

            if(tt_time() < $staticActivityInfo['reward_end_time']) {
                $flag = M('User_ActivityFirstPayGift')->getFirstPayGiftRed($firstPayGiftActivityRow);
                $firstPayGift['has_red'] = (int)$flag;
                //资源转换
                $firstPayGift['activity_id'] = $firstPayGiftActivityRow['id'];
//                $firstPayGift['dialog'] = Redis('PlayerActivity')->firstPayGigtIsShow($this->uid);
                //没有买 每次登录弹
                $firstPayGift['dialog'] = 0;
                if(empty($playerFistPayGiftInfo['first_buy_time'])) {
                    $firstPayGift['dialog'] = 1;
                }
            }
        }

        //获得强手棋广播列表
        $activityMonopolyList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_TYPE_MONOPOLY);
        $noticeList = array();
        if(!empty($activityMonopolyList)) {
            foreach ($activityMonopolyList as $staticActivityInfo) {
                $notice = M('User_ActivityMonopoly')->getMonopolyNotice($staticActivityInfo['id']);
                $noticeList[$staticActivityInfo['id']] = $notice;
            }
        }

        //累积充值天数活动
        $nowTime = tt_time();
        $rechargeDaysActivityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_RECHARGE_DAY);
        $rechargeDayActivity = array();
        if($rechargeDaysActivityList){
            foreach ($rechargeDaysActivityList as $recharge){
                if(!empty($recharge['id']) && $nowTime >= $recharge['start_time'] && $nowTime < $recharge['end_time']){
                    $rechargeDayActivity = array(
                        'activity_id'=>$recharge['id']
                    );
                    break;
                }
            }
        }

        //开采钻石活动
        $miningDiamonds = M('User_ActivityMiningDiamonds')->getMiningDiamondsActivity();

        //合服活动
        $mergeActivity = M('User_ActivityMergeServer')->getMergeActivity();

        //基金合集
        $fundUnionActivityRow = M('User_Activity')->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_TYPE_FUND_UNION);
        $fundUnionActivity = array('activity_id' => 0);
        if(!empty($fundUnionActivityRow)){
            $fundUnionActivity['activity_id'] = $fundUnionActivityRow['id'];
        }

        return [
            '7day'            => $sevenDay,
            'first_pay'       => $firstPay,
            'first_pay_gift'  => $firstPayGift,
            'monopoly'        => $noticeList,
            'recharge_day'    => $rechargeDayActivity,
            'mining_diamonds' => $miningDiamonds,
            'merge'           => $mergeActivity,
            'fund_union'      => $fundUnionActivity,
        ];
    }



    /**
     * 获取新手引导完成列表
     * @return array
     * @throws Exception
     */
    private function getGuideList() {
        $result = array();
        $staticGuideIds = Static_Data::getGuideList();
        $playerGuideList = Redis('Guide')->getGuides($this->uid, $staticGuideIds);
        foreach ($staticGuideIds as $k => $guideId) {
            $result[$guideId] = 0;
            if(!empty($playerGuideList[$k])) {
                $result[$guideId] = 1;
            }
        }
        return $result;
    }

    /**
     * 清除离线玩家(2次没有接收到心跳)
     */
    public function cronClearOnlinePlayer() {
        $nowTime = tt_time();
        $spaceTime = 5 * 60;
        $deleteTime = $nowTime - $spaceTime;
        Redis('Player')->deleteOfflinePlayer($deleteTime);
        Redis()->commitMulti();
    }

    /**
     * 登录逻辑(如：登录任务等)
     * 仅仅处理NBA2.0登录
     */
    private function _login(&$player, $isFromSecondFloor = false) {
        //卡册
        M('User_CardBook')->triggerLoginCardBook($this->uid);
        //公会
        M('User_Society')->triggerLoginSociety($this->uid);
        //登录触发玩家阵容羁绊
        M('User_PlayerYoke')->loginTriggerYoke($this->uid);
        //刷新推荐好友列表
        M('User_Friends')->triggerFreshRecommendFriendList();
        //收集活动玩家卡库数据快照
        M('User_ActivityGather')->loginTriggerGatherCards();

        //领取玩家首充未领取奖励
//        M('User_Activity')->triggerLoginSendFirstPayReward($this->uid);
        //领取玩家首充礼包未领取奖励
//        M('User_ActivityFirstPayGift')->triggerLoginSendFirstPayGiftReward($this->uid);
        //检查全国大赛连带奖励发放
        M("User_Nation")->sendNationRelatedRewards();
        //重置玩家背包SORT排序
        M('User_PlayerBag')->resetPlayerBagSortList($player, 0);
        //检查全国大赛竞猜奖励发放
        //M("User_Nation")->getOddsReward();
        //教练卡册
        M('User_CoachCardBook')->triggerLoginCoachCardBook($this->uid);
        //球馆每日触发一次（10点前已登录过的需要触发）
        M('User_Stadium')->stadiumDayEvent();
        //足迹达成通知
        M('User_Footprint')->triggerSendNotify($this->uid);
        //清除玩家阵容
        M('User_Arena')->cleanupArenaLineup($this->uid);
        //登录触发礼包检查
        $this->triggerLoginGift();
        $this->dayLogin($player, $isFromSecondFloor);
        //球员墙卡牌修复
        if(empty($player['store_repair_time']) && $player['create_time'] < strtotime('2025-3-20')){
            Redis('CardStore')->triggerRepairPlayerStoreCard($this->uid);
        }
        //切用户发放奖励
        M('User_Home')->changeAccountRewardSend();
        //巅峰竞技场释放阵容
        M('User_PinnacleSports')->pinnacleSportsRelease();
    }

    /**
     *  仅仅处理NBA2.0每日触发登录
     * @param array $player
     */
    private function dayLogin(array &$player = [], $isFromSecondFloor = false) {
        $lockKey = tt_create_rkey(['LOCK:DAY_PLAYER_LOGIN', date('Ymd'), $this->uid]);
        if (!$this->addLock($lockKey)) {
            return false;
        }
        $nowTime = tt_time();
        //触发登录计数
        M('Common_Tracer')->activity([Constant_Param::ACTIVITY_LOGIN=>1], $this->uid, $nowTime, array(), tt_monday_date_format());
        //月签到登录次数
        M('User_MonthSign')->setPlayerMonthSignLogin();
        //登录触发老玩家回归邮件
        $this->checkSendReturnMessage($player);
        $player['login_time'] = $player['online_time'] = $nowTime;
        Redis('Player')->save($this->uid, ['login_time' => $nowTime, 'online_time' => $nowTime]);
        //日志库记录玩家登录
        M('Common_Tracer')->trace(Model_Common_Tracer::PLAYER_LOGIN, $this->uid, 1);
        //触发球馆
        M('User_Stadium')->dayTrigger();
        $playerInfo = Redis('Player')->getPlayerById($this->uid, ['channel', 'sub_from']);
        //淘宝二楼登录 ||  零境抖音侧边栏 登录进游戏
        if($isFromSecondFloor){
            if(($playerInfo['channel'] == 'meituan' && $playerInfo['sub_from'] == 'taobaomini') || $playerInfo['channel'] == 'linking'){
                //直接触发by:刘
                M('User_Activity')->queueUpdatePlayerActivity([Constant_Param::ACTIVITY_TAOBAO_CEILING_LOGIN =>1], $nowTime, [], date('Ymd'));
                //M('Common_Tracer')->activity([Constant_Param::ACTIVITY_TAOBAO_CEILING_LOGIN =>1], $this->uid, $nowTime, array(), tt_monday_date_format());
            }
        }
        //电信手机号奖励邮件发放
        $this->checkSendDianXinMessage($player);
    }

    /**
     * 每日触发登录逻辑
     * 仅仅处理NBA2.0登录
     * @return false|void
     */
    public function triggerDayLogin() {
        //单日触发一次的红点
        $dayLockKey = tt_create_rkey(array('TRIGGER_DAY_LOGIN', date("Ymd"), $this->uid));
        $lockRes = $this->addLock($dayLockKey, 86400 * 2, false);
        if(!$lockRes){
            return false;
        }
        $this->dayLogin();
        //新手考核
        M('User_Activity')->triggerAssess();
        //球探活动没有领的奖励 到期自动发
        M('User_Activity')->sendEliteScoutReward($this->uid);
    }

    /**
     * 队列重载玩家(重载玩家数据(1=REDIS读取，统一设置过期时间 2=MYSQL读取，设置过期时间))
     * @param $loadType
     */
    public function queueReloadPlayer($loadType = 0) {
        $nowTime = tt_time();
        //避免重复加载玩家数据
        if($this->playerExpireTime - $nowTime >= self::EXPIRE_TIME / 2) {
            return false;
        }
        if(!$loadType){
            if($this->playerExpireTime - $nowTime < self::MIN_EXPIRE_TIME) {
                //缓存过期小于1天（包含已过期，则从数据库加载），必须等待加载完成后才能进入游戏
                $loadType = 2;
            } elseif (($this->playerExpireTime - $nowTime) < self::EXPIRE_TIME / 2) {
                //队列重置缓存过期时间
                $loadType = 1;
            }
        }
        if(!$loadType){
            return false;
        }
        $beforeExpireTime = $this->playerExpireTime;
        $this->setPlayerExpireTime($nowTime + self::EXPIRE_TIME);
        Reload('Player')->exec($loadType, $this->uid, $this->serverId, $this->playerExpireTime);
        $this->addTotalExchange();
        //设置过期时间
        Redis('Player')->save($this->uid, ['expire_time' => $this->playerExpireTime]);
        //add Trace
        M("Common_Tracer")->trace(Model_Common_Tracer::QUEUE_RELOAD_PLAYER, $this->uid , $loadType, $beforeExpireTime,
            array($this->playerExpireTime));
        Redis()->commitMulti();
        return true;
    }

    /**
     * 玩家升级奖励发放
     * @param $oldLevel
     * @param $newLevel
     * @return void
     * @throws Exception
     */
    public function queueLevelUpReward($oldLevel, $newLevel) {
        $exchange = [];
        $staticFunctionIdentifies = [];
        $rewards = [];
        $staticFuncList = Static_Data::getTypeFunctionList(Model_User_Function::TYPE_LEVEL);
        for($level = $oldLevel + 1; $level <= $newLevel; $level++) {
            $staticLevel = Static_Data::getLevelById($level);
            if ($staticLevel['reward_detail_id']) {
                $staticRewardDetail = Static_Data::getRewardDetailInfo($staticLevel['reward_detail_id']);
                tt_reward_to_exchange($staticRewardDetail['awards'], $exchange);
                $rewards[] = $staticRewardDetail['awards'];
            }

            if (isset($staticFuncList[$level])) {
                array_push($staticFunctionIdentifies, ...array_values($staticFuncList[$level]));
            }
        }

        //第一次升级加入球队升级奖励
        if ($oldLevel < 2 && $newLevel >= 2) {
            $player = $this->getPlayerInfo(['team_id']);
            if ($player['team_id']) {
                $staticTeamInfo = Static_Data::getTeamInfo($player['team_id']);
                if ($staticTeamInfo['level_reward_id']) {
                    $staticRewardDetail = Static_Data::getRewardDetailInfo($staticTeamInfo['level_reward_id']);
                    tt_reward_to_exchange($staticRewardDetail['awards'], $exchange);
                    $rewards[] = $staticRewardDetail['awards'];
                }
            }
        }

        $openFuncs = $this->openFuncs($staticFunctionIdentifies);
        $sendData = [
            'level_up' => [
                'old_level' => $oldLevel,
                'new_level' => $newLevel,
                'reward_list' => tt_view_total_rewards($rewards),
            ],
        ];

        if ($exchange) {
            $sendData['exchange'] = M('User_Player')->exchange($exchange);
        }

        if ($openFuncs) {
            $sendData['open_funcs'] = $openFuncs;
        }

        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, $sendData, [$this->uid]);
        Redis()->commitMulti();
    }

    /**
     * 资源流转
     * @param $exchange
     * @param int $isSocketNotify 是否socket通知(1=是)
     * @return mixed
     */
    public function exchange($exchange, $isSocketNotify = 0) {
        $exchangeResult = M('User_Resource')->exchange($exchange);
        if ($isSocketNotify) {
            M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['exchange' => $exchangeResult], [$this->uid]);
        }
        return $exchangeResult;
    }

    /**
     * @desc 新功能开启
     * @param $staticFunctionIdentifies
     * @param bool $isNotify
     * @return array
     * @throws Exception
     */
    public function openFuncs($staticFunctionIdentifies, $isNotify = false) {
        $serverInfo = Static_Data::getServerInfo($this->serverId);
        $date = strtotime(date('Ymd'));

        $openFuncs = [];
        foreach ($staticFunctionIdentifies as $staticFunctionIdentify) {
            $staticFunction = Static_Data::getFunctionInfo($staticFunctionIdentify);
            if(!empty($staticFunction['is_quietly'])){//静默开启不推送
                continue;
            }

            //如果有开服时间限制
            if (!empty($staticFunction['open_server_day']) && !empty($serverInfo['start_time'])){
                $startDate = strtotime(date('Ymd', $serverInfo['start_time']));
                if ($date < ($startDate + ($staticFunction['open_server_day'] - 1)*86400)){
                    continue;
                }
            }

            $openFuncs[] = [
                'name' => $staticFunction['name'],
                'icon' => $staticFunction['icon'],
                'link' => $staticFunction['link'],
            ];
        }

        if ($openFuncs && $isNotify) {
            M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['open_funcs' => $openFuncs], [$this->uid]);
        }

        return $openFuncs;
    }


    /**
     * 判断玩家是否过期(返回true，则代表过期)
     * @param $playerId
     * @return bool
     */
    public function isExpire($playerId) {
        $nowTime = tt_time();
        $player = Redis('Player')->getPlayerById($playerId, ['expire_time']);
        if($player['expire_time'] - $nowTime < self::MIN_EXPIRE_TIME) {
            return true;
        }
        return false;
    }

    public function isSeer(){
        return 0;
    }

    /**
     * [getPlayerInfo 获取玩家信息]
     * @param array $field
     * @return mixed
     * @Author: Lvzhaoxing
     * @Time: 2023/5/30   17:54
     */
    public function getPlayerInfo($field=[]){
        return Redis('Player')->getPlayerById($this->uid, $field);
    }

    /**
     * [sendBindMobileMessage 注册时发放绑定手机号邮件]
     * @Author: Lvzhaoxing
     * @Time: 2023/9/8   17:39
     */
    private function sendBindMobileMessage($channel){
        if(in_array($channel, Model_User_Player::NO_BIND_CHANNEL)){
            //发放邮件
            $paramInfo = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BIND_MOBILE, true);
            if (!empty($paramInfo['message_id'])) {
                $messageRow = Static_Data::getMessageById($paramInfo['message_id']);
                if(!empty($messageRow)){
                    M('User_Message')->createPlayerMessage($messageRow);
                }
            }
        }
        return true;
    }

    /**
     * [setBindMobile 保存绑定手机号]
     * @param $mobile
     * @Author: Lvzhaoxing
     * @Time: 2023/5/30   20:31
     */
    public function setBindMobile($mobile){
        //该手机号是否已被注册过
        $playerInfo = $this->getPlayerInfo(['mobile']);
        if(!empty($playerInfo['mobile'])){
            E(Constant_Status::BIND_MOBILE_USER_IS_BIND);
        }
        //手机号有没被绑定过
        $bindMobileInfo = Redis('Player')->getBindMobile($this->serverId, $mobile, ['player_id']);
        if (!empty($bindMobileInfo['player_id'])){
            E(Constant_Status::BIND_MOBILE_IS_EXIST);
        }
        //绑定记录
        Redis('Player')->setBindMobile($this->serverId, $this->uid, $mobile);
        //发放邮件
        $paramInfo = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BIND_MOBILE, true);
        $playerMessageInfo = [];
        if (!empty($paramInfo['message_id'])) {
            $messageId = $paramInfo['message_id']??0;
            $messageRow = Static_Data::getMessageById($messageId);
            $playerMessageInfo = M('User_Message')->createPlayerMessage($messageRow);
        }

        Redis('Player')->save($this->uid, ['mobile'=>$mobile]);
        return [
            'message_info' => $playerMessageInfo,
        ];
    }

    /**
     * 增加玩家vip经验值
     * @param $addVipExp
     * @return bool
     * @throws Exception
     */
    public function addVipExp($addVipExp){
        if(!tt_is_int($addVipExp)) {
            return false;
        }
        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('vip', 'vip_exp'));

        $oldLevel = $newLevel = (int)$playerInfo['vip'];
        $oldVipExp = $newVipExp = (int)$playerInfo['vip_exp'];
        $vipList = Static_Data::getVipList();
        $vipLevel = !empty($playerInfo['vip']) ? $playerInfo['vip'] : min(array_keys($vipList));
        $vipInfo = Static_Data::getVipInfo($vipLevel);
        $newVipExp += $addVipExp;
        $vipData = array(
            'vip_exp' => $newVipExp,
        );
        $nowTime = tt_time();
        if($newVipExp >= $vipInfo['max_exp']) {
            foreach($vipList as $level => $maxExp) {
                if($newVipExp < $maxExp) {
                    break;
                }
                $newLevel = $level;
                $vipData['vip'] = $level;
            }
        }
        //更新玩家VIP信息
        Redis('Player')->save($this->uid, $vipData);
        if($newLevel > $oldLevel){
            for ($addLevel = $oldLevel + 1; $addLevel <= $newLevel; $addLevel ++){
                //新等级
                $saveData = array(
                    'player_id' => $this->uid,
                    'vip_level' => $addLevel,
                    'reward_time' => 0,
                    'buy_gift_time'=>0,
                    'create_time'=>$nowTime,
                );
                Redis('Vip')->setPlayerVip($this->uid, $addLevel, $saveData, $this->playerExpireTime);
                //触发称号
                M('User_Title')->triggerTitleLevelUp($addLevel, 'vip');
            }
            //vip升级触发
            M('Common_Tracer')->activity([
                Constant_Param::ACTIVITY_VIP_LEVEL=>1,
            ], $this->uid, $nowTime, [
                Constant_Param::ACTIVITY_VIP_LEVEL=>$newLevel
            ]);
            //更新vip奖励红点
            M('User_Flag')->triggerFlag($this->uid, 'vipPrivilege');
            //长链接通知玩家vip升级
            M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['vip' => array('new_level'=>$newLevel)], [$this->uid]);
            //更新VIP客服奖励
            M('User_Flag')->triggerFlag($this->uid, 'vipCustomService');
        }
        //VIP经验日志
        M('Common_Tracer')->trace(Model_Common_Tracer::ADD_VIP_EXP, $this->uid, $addVipExp, $oldVipExp, array($newVipExp, $oldLevel, $newLevel));
        return $addVipExp;
    }

    /**
     * 用户经验值增加
     * @param $exp
     * @return bool
     */
    public function addPlayerExp($exp){
        $playerResourceInfo = Redis('Resource')->getById($this->uid, ['exp']);
        //当前用户等级
        $playerInfo = Redis('Player')->getPlayerById($this->uid, ['level']);
        $playerNewLevel = $playerLevel = (int)$playerInfo['level'];
        $maxLevelInfo = Static_Data::getMaxLevel();
        if(empty($maxLevelInfo)){
            return false;
        }
        $maxLevel = $maxLevelInfo['id'];
        if($playerLevel < $maxLevel) {
            //用户最后实际拥有的经验
            $lastExp = $playerResourceInfo['exp'] + $exp;
            for ($level = $playerLevel + 1; $level <= $maxLevel; $level++) {
                $levelInfo = Static_Data::getLevelById($level);
                if ($lastExp < $levelInfo['exp']) {
                    break;
                }
                $playerNewLevel = $level;
            }
        }

        //玩家升级
        if ($playerLevel != $playerNewLevel) {
            //更新玩家信息
            Redis('Player')->save($this->uid, ['level'=>$playerNewLevel]);
            $this->levelUp($playerLevel, $playerNewLevel);
        }
        return true;
    }

    /**
     * 玩家等級提升
     * @param $oldLevel
     * @param $newLevel
     */
    private function levelUp($oldLevel, $newLevel) {
        //升级必须一级一级升
        for($level = $oldLevel + 1; $level <= $newLevel; $level++) {

            //触发称号
            M('User_Title')->triggerTitleLevelUp($level, 'level');
        }
        //加入玩家新等级列表
        Redis('Player')->addLevelList($newLevel, $this->uid, $this->playerExpireTime);
        if($oldLevel) {
            Redis('Player')->delLevelList($oldLevel, $this->uid);
        }

        //活动
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_PLAYER_LEVEL => 1,
        ], $this->uid, tt_time(), [
            Constant_Param::ACTIVITY_PLAYER_LEVEL => $newLevel,
        ]);

        //发放升级奖励
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_PLAYER, $this->uid, 'levelUpReward', [
            'player_id' => $this->uid, 'old_level' => $oldLevel, 'new_level' => $newLevel]);
        //分享:被邀请人升级触发
        M('User_Share')->levelUpShareTrigger($newLevel);

        //记录成就点数
        M('User_Achievement')->triggerAddAchievement($this->uid, Model_User_Achievement::SUBTYPE_PLAYER_LEVEL, 0, 0, array('num' => $newLevel));
        //更新球队激励红点
        M('User_ActivityInspire')->updateInspireFlag($newLevel);
        //赛季闯关红点
        M('User_Flag')->triggerFlag($this->uid, 'seasonStage');
    }

    /**
     * [getPlayerExtra 玩家扩展信息]
     * @Author: Lvzhaoxing
     * @Time: 2023/6/7   20:48
     */
    private function getPlayerExtra($player){
        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid);
        $switchConfigs = [
            'bg_music' => Constant_Param::SOLID_PARAMETER_BG_MUSIC,
            'draw_animation' =>Constant_Param::SOLID_PARAMETER_DRAW_ANIMATION,
            'game_music' => Constant_Param::SOLID_PARAMETER_GAME_MUSIC,
            'live_match' => Constant_Param::SOLID_PARAMETER_LIVE_MATCH,
        ];
        foreach ($switchConfigs as $identify => $paramId){
            if (!isset($playerExtraInfo[$identify])) {
                $conf = Static_Data::getParam($paramId, true);
                //渠道自定义，以渠道为准， 否则看系统默认开关
                $playerExtraInfo[$identify] = $conf[$player['channel']] ?? M('User_Function')->getDefault($identify);
            }
        }
        $playerExtraInfo['ad_dialog_leave_num'] = M('User_Ad')->getLeaveNum();
        return $playerExtraInfo;
    }

    /**
     * [getNoticeList 公告]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/6/8   15:41
     */
    private function getNoticeList(){
        $now = tt_time();
        $todayTime = tt_today_zero()+86400;

        //版本公告
        $show = 0;//今日弹窗,0不弹
        $loginNoticeList = M('User_Home')->getLoginNotice(Model_User_Home::TYPE_GAME_NOTICE);
        $count = count($loginNoticeList);
        $key = ['NOTICE_DAY', $this->uid, $count];
        //有新增重新弹（张雷需求）
        if($this->addLock(tt_create_rkey($key),$todayTime-$now, false)) {
            if($count > 0){
                $show = 1;
            }
        }
        //活动公告
        $activityNoticeList = M('User_Home')->getLoginNotice(Model_User_Home::TYPE_ACTIVITY_NOTICE);
        return ['login_notice_is_show'=>$show, 'activity_notice'=>$activityNoticeList];
    }


    /**
     * [getLimitChannel 渠道限制]
     * @param $staticInfo
     * @Author: Lvzhaoxing
     * @Time: 2023/10/30   10:59
     */
    public function getLimitChannel($staticInfo, $type){
        if(empty($staticInfo)){
            return false;
        }
        if(empty($staticInfo['channel_condition'])){//不限制渠道
            return true;
        }

        //区服类型1：所有服 2：指定服
        if (in_array($staticInfo['server_type'], [1, 2])) {
            $this->checkChannel($staticInfo['channel_condition']);
        }

        return false;
    }

    /**
     * 检测渠道
     * @param $channelCondition
     * @return bool
     */
    public function checkChannel($channelCondition) {
        if(empty($channelCondition)){//不限制渠道
            return true;
        }
        $channelLimit = explode('|', $channelCondition);
        foreach ($channelLimit as $channelStr){
            //0=channel, 1=sub_from
            $channelConds = explode(':', $channelStr);
            if(empty($channelConds)){
                continue;
            }
            if(!empty($channelConds[1])){
                if($this->channel == $channelConds[0] && !empty($this->subFrom) && $this->subFrom == $channelConds[1]){
                    return true;
                }
            }else{
                if($this->channel == $channelConds[0]){
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * [getLimitServerChannel 渠道限制  后续废弃]
     * @param $staticInfo
     * @param $type
     * @return bool  true：限定
     * @Author: Lvzhaoxing
     * @Time: 2023/8/10   16:23
     */
    public function getLimitServerChannel($staticInfo, $type){
        if(empty($staticInfo)){
            return false;
        }
        $channelLimit = $staticInfo['channel_condition'];//限制渠道
        $serverType = $staticInfo['server_type'];//区服类型1：所有服 2：指定服
        if($serverType == 1 && empty($channelLimit)){
            return true;
        }
        if(!empty($channelLimit) && $serverType == 1){//所有服 限渠道
            $channelLimit = explode('|', $channelLimit);
            if(in_array($this->channel, $channelLimit)){
                return true;
            }
        }else if(!empty($channelLimit) && $serverType == 2){//指定服 限渠道
            $channelLimit = explode('|', $channelLimit);
            if(in_array($this->channel, $channelLimit)){
                //大区限制
                $serverRealtionInfo = Static_Data::getServerRelationInfo(C('APP_INFO.server_id'), $type, $staticInfo['id']);
                if(!empty($serverRealtionInfo) && !empty($serverRealtionInfo['state'])){
                    return true;
                }
                //小区限制(当前小区)
                $serverRealtionInfo = Static_Data::getServerRelationInfo($this->serverId, $type, $staticInfo['id']);
                if(!empty($serverRealtionInfo) && !empty($serverRealtionInfo['state'])){
                    return true;
                }
            }
        }else if(empty($channelLimit) && $serverType == 2){//所有渠道 限区服
            //大区限制
            $serverRealtionInfo = Static_Data::getServerRelationInfo(C('APP_INFO.server_id'), $type, $staticInfo['id']);
            if(!empty($serverRealtionInfo) && !empty($serverRealtionInfo['state'])){
                return true;
            }
            //小区限制(当前小区)
            $serverRealtionInfo = Static_Data::getServerRelationInfo($this->serverId, $type, $staticInfo['id']);
            if(!empty($serverRealtionInfo) && !empty($serverRealtionInfo['state'])){
                return true;
            }
        }
        return false;
    }

    /**
     * 支付
     * @param $exchange
     * @return array
     * @throws Exception
     */
    public function pay(&$exchange){
        $payStatus = M('User_Home')->getPaymentStatus();
        if(empty($payStatus)){
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $paymentModel = M("User_Payment");
        $args = $paymentModel->getArgs();
        $rmbAmount = $args['num'] / 10;
        $args['num'] = $rmbAmount;
        $args['player_id'] = $this->uid;
        list($payResult, $gameOrder) = M('Platform_Tzpt')->pay($args, $exchange);
        $payOk = M('Platform_Tzpt')->isPayOk();
        if($payOk) {
            $payResult = [];
            M('User_Payment')->payOk($gameOrder, $exchange, tt_time());
        }
        return array($payOk, $payResult);
    }

    /**
     * 累计资源发放(数据过期期间[过期后30天]奖励)
     */
    private function addTotalExchange() {
        $exchange = Redis('Resource')->getExchange($this->uid);
        M('User_Player')->exchange($exchange);
        Redis('Resource')->delExchange($this->uid);
    }

    /**
     * 判断玩家是否是新手(注冊7天内)
     * @return array
     */
    public function checkNewComer($day = self::NEW_COMER_DAY, $player = []){
        if (!$player) {
            $player = Redis('Player')->getPlayerById($this->uid, ['create_time']);
        }
        $regTime = (int)$player["create_time"];
        $endTime = strtotime(date("Ymd", $regTime)) + $day * 86400 - 1;
        $nowTime = tt_time();
        return [$endTime >= $nowTime, $regTime, $endTime];
    }

    /**
     * 首充活动
     * @return array
     */
    public function checkFirstPay($player = []){
        if (!$player) {
            $player = Redis('Player')->getPlayerById($this->uid, ['id', 'create_time']);
        }
        $regTime = (int)$player["create_time"];
        //获取玩家领取状态
        $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('first_pay_time'));
        if(empty($playerExtra['first_pay_time'])) {
            $endTime = strtotime(date("Ymd")) + 86400;
        } else {
            //第一天不管什么时候开始充,第二天都是0点开始 算剩余天数2天
            $dateTime = strtotime(date('Y-m-d 23:59:59', $playerExtra['first_pay_time']));
            $endTime = $dateTime + 86400 * 2;
        }
        return [$regTime, $endTime];
    }

    /**
     * @desc 获取用户的渠道来源
     * @return mixed|string
     */
    public function getPlayerSource(){
        if(empty($this->playerSource)) {
            //获取玩家用户来源
            $player = Redis('Player')->getPlayerById($this->uid, array('channel', 'sub_from'));
            $source = $player['channel'] ?: 'dsty';
            $this->playerSource = $source;
        }

        return $this->playerSource;
    }

    /**
     * 首充额外赠送活动是否开启
     * @return array
     */
    public function getFirstPurchaseStatus($rewardType = Constant_Param::RESOURCE_TYPE_DIAMOND){
        $isOpen = $period = $startTime = $endTime = 0;
        $now = tt_time();
        $info = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FIRST_PURCHASE_ACTIVITY , true);
        if (!empty($info[$rewardType])) {
            $value = $info[$rewardType];
            if($value['state'] && $now >= $value['start_time'] && $now < $value['end_time'] && $value['period']){
                $isOpen = 1;
                $period = $value['period'];
                $startTime = $value['start_time'];
                $endTime = $value['end_time'];
            }
        }
        return array($isOpen , $period, $startTime, $endTime);
    }

    /**
     * @desc 货币兑换列表
     * @param $creditType int 货币类型：默认宝玉
     * @return array
     */
    public function currencyExchangeList($creditType = Constant_Param::RESOURCE_TYPE_DIAMOND) {
        $playerInfo = Redis('Resource')->getById($this->uid, array('glamour', 'diamond' ,'gold'));
        $player = Redis('Player')->getPlayerById($this->uid, array('channel'));
        //首充额外赠送活动是否开启
        list($isOpen , $period) = $this->getFirstPurchaseStatus($creditType);
        $staticCurrencyExchangeList = Static_Data::getCurrencyExchangeTypeList($creditType);
        foreach($staticCurrencyExchangeList as $index=>&$row){
            //腾讯最大998
            if($row['cost_num'] > 9980 && ($player['channel'] == 'sportsqq' || $player['channel'] == 'videoqq')){
                unset($staticCurrencyExchangeList[$index]);
                continue;
            }
            $row['cost_num'] = M('User_Payment')->getInitPrice($row['cost_num']);
            //是否首充
            $row['first_purchase'] = 0;
            if($isOpen && $row['first_extra_credit']){
                $isPurchase = Redis('Payment')->getFirstPurchaseByPeriod($period , $row['id'], $this->uid, $creditType);
                if(!$isPurchase){
                    $row['first_purchase'] = 1;
                }
            }
        }
        $staticCurrencyExchangeInfo = current($staticCurrencyExchangeList);
        $multiple = (int)($staticCurrencyExchangeInfo['credit'] / $staticCurrencyExchangeInfo['cost_num']);
        $result = array(
            'list' => $staticCurrencyExchangeList,
            'diamond' => (int)$playerInfo['diamond'],
            'multiple' => $multiple,
        );
        return $result;
    }

    /**
     * @desc 兑换钻石
     * @param $exchangeId   int 兑换id
     * @param $costNum
     * @param $platform     string      所在平台，枚举值: ios/android
     * @param array $extra
     * @return array|int
     * @throws Exception
     */
    public function currencyExchange($exchangeId, $costNum =0 , $platform = '', $extra = array()) {
        $exchange = array();
        if(!empty($exchangeId)) {
            $staticCurrencyExchangeInfo = Static_Data::getCurrencyExchangeInfo($exchangeId);
            if(empty($staticCurrencyExchangeInfo)) {
                E(Constant_Status::PARAM_ERROR);
            }
            //首充额外赠送活动是否开启
            list($isOpen , $period) = $this->getFirstPurchaseStatus($staticCurrencyExchangeInfo['credit_type']);
            //首充活动期间,额外赠送
            if($isOpen){
                $isPurchase = Redis('Payment')->getFirstPurchaseByPeriod($period , $exchangeId , $this->uid, $staticCurrencyExchangeInfo['credit_type']);
                if(!$isPurchase && $staticCurrencyExchangeInfo['first_extra_credit']){
                    $staticCurrencyExchangeInfo['credit'] += $staticCurrencyExchangeInfo['first_extra_credit'];
                }
            }
            $costPlatformCoin = $staticCurrencyExchangeInfo['cost_num'];
            $addCredit = $staticCurrencyExchangeInfo['credit'];
            $creditType = $staticCurrencyExchangeInfo['credit_type'];
        } else {
            //一键兑换
            $staticCurrencyExchangeList = Static_Data::getCurrencyExchangeTypeList();
            if(empty($staticCurrencyExchangeList)) {
                E(Constant_Status::PARAM_ERROR);
            }
            $staticCurrencyExchangeInfo = current($staticCurrencyExchangeList);
            $creditType = $staticCurrencyExchangeInfo['credit_type'];
            $multiple = (int)($staticCurrencyExchangeInfo['credit'] / $staticCurrencyExchangeInfo['cost_num']);
            if(empty($costNum) || $costNum < 0) {
                E(Constant_Status::THIRD_RESOURCE_NOT_ENOUGH);
            }
            $addCredit = (int)($costNum * $multiple);
            $costPlatformCoin = $costNum;
        }

        $type = Constant_Param::EXCHANGE_TO_CREDIT;
        $orderExtra = json_encode(array($costPlatformCoin, $addCredit));
        $args = array_merge(array(
            'platform' => $platform,
            'num' => $costPlatformCoin,
            'type' => $type,
            'name' => '充值',
            'payment_id' => $exchangeId,
            'type_id' => $creditType ,
            'extra' => $orderExtra,
        ), $extra);
        M("User_Payment")->setArgs($args);
        list($payOk, $result) = $this->pay($exchange);
        return $result;
    }

    /**
     * 充值完成
     * @param $exchangeId
     * @param int $playerId
     * @param array $exchange
     * @param string $orderExtra
     * @return array
     * @throws Exception
     */
    public function addCurrencyExchange($exchangeId, $creditType, $playerId = 0 , $exchange = array(), $orderExtra = ''){
        if(empty($playerId)) {
            $playerId = $this->uid;
        }
        if(!empty($exchangeId)) {
            $staticCurrencyExchangeInfo = Static_Data::getCurrencyExchangeInfo($exchangeId);
            if(empty($staticCurrencyExchangeInfo)) {
                E(Constant_Status::PARAM_ERROR);
            }
            //首充额外赠送活动是否开启
            list($isOpen , $period, $startTime, $endTime) = $this->getFirstPurchaseStatus($staticCurrencyExchangeInfo['credit_type']);
            //首充活动期间,额外赠送
            if($isOpen){
                $isPurchase = Redis('Payment')->getFirstPurchaseByPeriod($period , $exchangeId , $playerId, $staticCurrencyExchangeInfo['credit_type']);
                if(!$isPurchase){
                    $staticCurrencyExchangeInfo['credit'] += $staticCurrencyExchangeInfo['first_extra_credit'];
                    //加入本期本档位首充玩家列表
                    Redis('Payment')->setFirstPurchaseByPeriod($period , $exchangeId , $playerId, $staticCurrencyExchangeInfo['credit_type'], $endTime + 86400 * 15);
                    //日志库记录首充赠送
                    M('Common_Tracer')->trace(Model_Common_Tracer::PURCHASE_FIRST_EXTRA_ADD , $playerId , $staticCurrencyExchangeInfo['first_extra_credit'] , $exchangeId , array($period));
                }else{
                    //非首充才有额外赠送
                    $staticCurrencyExchangeInfo['credit'] += $staticCurrencyExchangeInfo['extra_credit'];
                }
            }
            tt_reward_to_exchange(array(array($staticCurrencyExchangeInfo['credit_type'] , 0 , (int)($staticCurrencyExchangeInfo['credit']))), $exchange);
            $costPlatformCoin = $staticCurrencyExchangeInfo['cost_num'];
        } else {
            $orderExtra = json_decode($orderExtra, true);
            tt_reward_to_exchange(array(array($creditType, 0 , $orderExtra[1])), $exchange);
            $costPlatformCoin = $orderExtra[0];
        }
        $exchangeResult = $this->exchange($exchange);
        $result = array(
            'cost_num' => $costPlatformCoin,
            'exchange' => $exchangeResult,
        );
        return $result;
    }

    /**
     * 随机昵称
     * @return array
     * @throws Exception
     */
    public function randomName() {
        $this->addLock();
        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, ['douyin_simulate_free_team']);
        $player = Redis('Player')->getPlayerById($this->uid, ['sign_time', 'player_name']);
        if ($player['sign_time'] && empty($playerExtraInfo['douyin_simulate_free_team'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $nicknames = Redis('Nickname')->rand();
        if (!$nicknames) {
            $nickname = $player['player_name'];
        } else {
            $nickname = current($nicknames);
        }

        return [
            'nickname' => $nickname,
        ];
    }

    /**
     * 签约球队
     * @param $teamIconId
     * @param $playerName
     * @return array
     * @throws Exception
     */
    public function signTeam($teamIconId, $playerName) {
        $this->addLock();
        if (!$this->addLock('LOCK_SIGN_TEAM:'.$playerName)) {
            E(Constant_Status::PLAYER_LOCKED);
        }
        $nowTime = tt_time();
        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, ['douyin_simulate_free_team']);
        $player = Redis('Player')->getPlayerById($this->uid, ['sign_time', 'player_name', 'server_id', 'channel', 'openid']);
        if ($player['sign_time'] && empty($playerExtraInfo['douyin_simulate_free_team'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        //判断服务器模式
        $exchange = array();
        $staticServer = Static_Data::getServerInfo($player['server_id']);

        if ($playerName != $player['player_name']) {
            M('User_Home')->checkPlayerName($playerName);
            Redis('Player')->remPlayerName($this->serverId, $player['player_name']);
            Redis('Player')->addPlayerName($this->serverId, $playerName, $this->uid);
            if (Redis('Nickname')->exists($playerName)) {
                $nicknameId = Static_Data::getNickname($playerName);
                if ($nicknameId) {
                    Redis('Nickname')->set($nicknameId, ['use_time' => $nowTime]);
                }
                Redis('Nickname')->del($playerName);
            }
        }
        M('User_TeamIcon')->changeTeamIcon($teamIconId, false);
        Redis('Player')->save($this->uid, ['player_name' => $playerName, 'sign_time' => $nowTime]);
        $exchangeResult = [];
        //零境上报openid++
        if($player['channel'] == 'linking' && !empty($player['openid'])){
            Redis('Player')->addLinkingOpenidUpload($player['openid']);
        }
        return [
            'exchange' => $exchangeResult,
        ];
    }

    /**
     * 完成新手引导
     * @param $staticGuideId
     * @return array
     * @throws Exception
     */
    public function addGuide($staticGuideId) {
        $this->addLock();
        $exchangeResult = [];
        $exchange = [];
        $this->guideExchange($staticGuideId, $exchange);
        if ($exchange) {
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        return [
            'exchange' => $exchangeResult,
        ];
    }

    /**
     * 新手引导奖励
     * @param $staticGuideId
     * @param $exchange
     * @throws Exception
     */
    public function guideExchange($staticGuideId, &$exchange) {
        $playerGuide = Redis('Guide')->getGuide($this->uid, $staticGuideId, ['create_time', 'finish_time']);
        if(!$playerGuide['finish_time']) {
            $staticGuide = Static_Data::getGuideInfo($staticGuideId);
            if (!$staticGuide) {
                E(Constant_Status::PARAM_ERROR);
            }

            if($staticGuide['state']) {
                if ($staticGuide['is_by_team']) {
                    $player = Redis('Player')->getPlayerById($this->uid, ['team_id']);
                    //必须有球队才能继续
                    if (!$player['team_id']) {
                        E(Constant_Status::DATA_EXCEPTION);
                    }

                    $staticTeam = Static_Data::getTeamInfo($player['team_id']);
                    if (!$staticTeam['guide_reward_id']) {
                        E(Constant_Status::CONFIG_ERROR);
                    }
                    $staticGuide['reward_detail_id'] = $staticTeam['guide_reward_id'];
                }

                if ($staticGuide['reward_detail_id']) {
                    $staticRewardDetail = Static_Data::getRewardDetailInfo($staticGuide['reward_detail_id']);
                    tt_reward_to_exchange($staticRewardDetail['awards'], $exchange);
                }

                $nowTime = tt_time();
                if (!empty($staticGuide['pid'])) {
                    $groupGuideList = Static_Data::getGroupGuideList($staticGuide['pid']);
                    $groupEndGuideId = end($groupGuideList);
                    if ($groupEndGuideId == $staticGuideId) {
                        reset($groupGuideList);
                        foreach ($groupGuideList as $guideId) {
                            Redis('Guide')->setGuide($this->uid, $guideId, ['finish_time' => $nowTime], $this->playerExpireTime);
                        }
                    } else {
                        Redis('Guide')->setGuide($this->uid, $staticGuideId, ['create_time' => $nowTime], $this->playerExpireTime);
                    }
                } else {
                    Redis('Guide')->setGuide($this->uid, $staticGuideId, ['create_time' => $nowTime, 'finish_time' => $nowTime], $this->playerExpireTime);
                }

                M('Common_Tracer')->activity([
                    Constant_Param::ACTIVITY_FINISH_GUIDE_REFER => 1,
                ], $this->uid, $nowTime, [
                    Constant_Param::ACTIVITY_FINISH_GUIDE_REFER => $staticGuideId,
                ]);

                //完成新手引导
                if ($staticGuideId == self::FINISH_GUIDE_ID) {
                    Redis('PlayerExtra')->savePlayerExtra($this->uid, ['guide_time' => $nowTime], $this->playerExpireTime);
                }
            }
        }
    }

    /**
     * 领取一次性奖励
     * @param $type
     * @return array
     */
    public function onceReward($type) {
        $this->addLock();

        if (!in_array($this->channel, ['zhijian', 'qqgame'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $onceRewardParam = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ONCE_REWARD, true);
        if (empty($onceRewardParam[$type])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $todayZero = strtotime(date('Ymd'));
        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, [$type]);
        if ($type == 'share' && !empty($playerExtraInfo[$type]) && $playerExtraInfo[$type] < $todayZero) {
            $playerExtraInfo[$type] = 0;
        }
        if(!empty($playerExtraInfo[$type])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $rewardDetail = Static_Data::getRewardDetailInfo($onceRewardParam[$type]);
        tt_reward_to_exchange($rewardDetail['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        Redis('PlayerExtra')->savePlayerExtra($this->uid, [$type => tt_time()], $this->playerExpireTime);

        $result = array(
            'exchange' => $exchangeResult,
        );
        return $result;
    }

    /**
     * 玩家VIP客服奖励红点
     * @return int[]|mixed
     * @throws Exception
     */
    public function queueUpdateFlag(){
        $flag = 0;
        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('vip_custom_service'));
        $vipCustomService = (int)$playerExtraInfo['vip_custom_service'];
        //vip_custom_service 0没有申请加客服或者运营未审核 1 已通过运营审核 2奖励已领取
        if(empty($vipCustomService)) {
            $playerFlagTimeInfo = Redis('Flag')->getPlayerFlagTime($this->uid, ['vip_custom_service']);
            $lastViewTime = !empty($playerFlagTimeInfo['vip_custom_service']) ? $playerFlagTimeInfo['vip_custom_service'] : 0;
            if(empty($lastViewTime) || strtotime(date('Ymd', $lastViewTime)) < strtotime(date('Ymd'))) {
                $flag = $this->hasVipCustomService();
            }
        } else if($vipCustomService == 1) {
            $flag = $vipCustomService;
        }

        //更新红点
        Redis('Flag')->setPlayerFlag($this->uid, ['vip_custom_service' => $flag], $this->playerExpireTime);
        Redis()->commitMulti();
        return array(
            'vip_custom_service' => $flag,
        );
    }

    /**
     * 获取是否满足VIP客服
     * @return int
     * @throws Exception
     */
    public function hasVipCustomService() {
        $flag = 0;
        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('vip_custom_service'));
        //vip_custom_service 0没有申请加客服或者运营未审核 1 已通过运营审核 2奖励已领取
        $vipCustomService = (int)$playerExtraInfo['vip_custom_service'];
        if($vipCustomService == 2) {
            return $flag;
        }
        $flag = $vipCustomService;
        if(empty($flag)) {
            $data = [
                'game_id' => C('APP_INFO.game_id'),
                'channel' => $this->channel,
            ];
            $data['sign'] = M('Common_Sign', C('APP_INFO.api.private_key'))->getSign($data);
            $result = tt_send_post(C('APP_INFO.api.domain').'/Platform/getCustomService', $data);
            $result = json_decode($result , true);
            if(isset($result['status']) && $result['status'] == 0 && !empty($result['result'])){
                $playerInfo = Redis('Player')->getPlayerById($this->uid, array('vip'));
                $playerVip = (int)$playerInfo['vip'];
                if($playerVip >= $result['result']['vip']) {
                    $flag = 1;
                }
            }
        }

        return $flag;
    }

    /**
     * 获取VIP客服奖励
     * @return array[]
     * @throws Exception
     */
    public function getVipCustomService(){
        $info = array();
        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('vip_custom_service'));
        //vip_custom_service 0没有申请加客服或者运营未审核 1 已通过运营审核 2奖励已领取
        $vipCustomService = (int)$playerExtraInfo['vip_custom_service'];
        if($vipCustomService != 2) {
            $playerInfo = Redis('Player')->getPlayerById($this->uid, ['channel', 'third_uid', 'vip', 'sub_from']);
            $serviceChannel = $this->getPlayerServiceChannel($playerInfo);
            $data = [
                'game_id' => C('APP_INFO.game_id'),
                'channel' => $serviceChannel,
                'from'    =>$playerInfo['sub_from']
            ];
            $data['sign'] = M('Common_Sign', C('APP_INFO.api.private_key'))->getSign($data);
            $result = tt_send_post(C('APP_INFO.api.domain').'/Platform/getCustomService', $data);
            $result = json_decode($result , true);
            if(isset($result['status']) && $result['status'] == 0 && !empty($result['result'])){
                $playerVip = (int)$playerInfo['vip'];
                if($playerVip >= $result['result']['vip']) {
                    $info = $result['result'];
                    $info['reward_info'] = array();
                    $param = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_VIP_CUSTOM_SERVICE, true);
                    $rewardDetailId = $param['default_reward'];
                    if(!empty($param[$serviceChannel])) {
                        $rewardDetailId = $param[$serviceChannel];
                    }
                    if(!empty($rewardDetailId)) {
                        $rewardDetail = Static_Data::getRewardDetailInfo($rewardDetailId);
                        $info['reward_info'] = tt_get_view_rewards($rewardDetail['awards']);
                    }
                }
            }
        }

        //玩家最后一次查看时间
        Redis('Flag')->setPlayerFlagTime($this->uid, ['vip_custom_service' => tt_time()], $this->playerExpireTime);
        //活动new标签重新计算
        M('User_Flag')->triggerFlag($this->uid, 'vipCustomService');

        return array(
            'info' => $info,
            'status' => $vipCustomService,
        );
    }


    /**
     * 获取VIP客服奖励
     * @return array[]
     * @throws Exception
     */
    public function receiveVipCustomServiceReward(){
        $this->addLock();
        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('vip_custom_service'));
        //vip_custom_service 0没有申请加客服或者运营未审核 1 已通过运营审核 2奖励已领取
        $vipCustomService = (int)$playerExtraInfo['vip_custom_service'];
        if(empty($vipCustomService)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if($vipCustomService == 2) {
            E(Constant_Status::REWARD_HAS_DRAW);
        }

        $data = [
            'game_id' => C('APP_INFO.game_id'),
            'channel' => $this->channel,
        ];
        $data['sign'] = M('Common_Sign', C('APP_INFO.api.private_key'))->getSign($data);
        $result = tt_send_post(C('APP_INFO.api.domain').'/Platform/getCustomService', $data);
        $result = json_decode($result , true);
        if(!isset($result['status']) || $result['status'] < 0 || empty($result['result'])){
            E(Constant_Status::PLATFORM_PARAM_ILLEGAL, $result['message'] ?? '');
        }
        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('vip',  'channel'));
        $playerVip = (int)$playerInfo['vip'];
        if($playerVip < $result['result']['vip']) {
            E(Constant_Status::REWARD_NOT_EXISTS);
        }
        $param = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_VIP_CUSTOM_SERVICE, true);
        $rewardDetailId = $param['default_reward'];
        if(!empty($param[$playerInfo['channel']])) {
            $rewardDetailId = $param[$playerInfo['channel']];
        }
        $rewardDetail = Static_Data::getRewardDetailInfo($rewardDetailId);
        if (empty($rewardDetail['awards'])) {
            E(Constant_Status::REWARD_NOT_EXISTS);
        }
        $exchange = array();
        tt_reward_to_exchange($rewardDetail['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        //更新玩家VIP客服领奖记录
        Redis('PlayerExtra')->savePlayerExtra($this->uid, ['vip_custom_service' => 2], $this->playerExpireTime);
        //更新VIP客服奖励
        M('User_Flag')->triggerFlag($this->uid, 'vipCustomService');

        return array(
            'exchange' => $exchangeResult,
        );
    }

    /*
     * 获取玩家订阅类型
     */
    private function getPlayerSubscriptionType($playerId=0){
        if(empty($playerId)){
            $playerId = $this->uid;
        }
        $playerInfo = Redis('Player')->getPlayerById($playerId, ['channel', 'sub_from']);
        if($playerInfo['channel'] != 'linking'){
            return 0;
        }
        if(strpos($playerInfo['sub_from'], 'linking_douyin') !== false){//抖音=1 ，微信=1
            return 2;
        }
        return 1;
    }

    /**
     * 玩家今日是否推送，已推送并且勾选永久，前端直接重新订阅
     * @return array
     */
    public function getPlayerPushedSubscription() {
        $list = array();
        $channelType = $this->getPlayerSubscriptionType();
        if(empty($channelType)){
            return $list;
        }
        $staticList = Static_Data::getSubscriptionList($channelType);

        if(!empty($staticList)) {
            foreach ($staticList as $type => $subscriptionList) {
                foreach ($subscriptionList as $id) {
                    $subscriptionInfo = Static_Data::getSubscriptionInfo($id);
                    //获取玩家是否需要重新订阅
                    $playerSubscription = Redis('Player')->getPlayerSubscription($this->uid, $id);
                    if(empty($playerSubscription['state']) || empty($playerSubscription['is_keep']) || empty($playerSubscription['is_send'])) {
                        continue;
                    }

                    $info = array(
                        'id' => $id,
                        'template_id' => $subscriptionInfo['template_id'],
                        'name' => $subscriptionInfo['name'],
                        'identify' => $subscriptionInfo['identify'],
                    );
                    $list[] = $info;
                }
            }
        }
        return $list;
    }

    /**
     * 获取订阅列表
     * @return array
     */
    public function getSubscriptionList() {
        $list = array();
        $channelType = $this->getPlayerSubscriptionType();
        if(empty($channelType)){
            return $list;
        }
        $staticList = Static_Data::getSubscriptionList($channelType);

        if(!empty($staticList)) {
            foreach ($staticList as $type => $subscriptionList) {
                foreach ($subscriptionList as $id) {
                    $info = Static_Data::getSubscriptionInfo($id);
                    $info['reward_info'] = [];
                    if(!empty($info['reward_detail_id'])) {
                        $rewardRow = Static_Data::getRewardDetailInfo($info['reward_detail_id']);
                        $info['reward_info'] = tt_get_view_rewards($rewardRow['awards']);
                    }
                    //获取玩家是否订阅
                    $playerSubscription = Redis('Player')->getPlayerSubscription($this->uid, $id);
                    $info['is_subscription'] = !empty($playerSubscription['state']) ? 1 : 0;
                    $info['is_reward'] = !empty($playerSubscription['is_reward']) ? 1 : 0;

                    $list[$type][] = $info;
                }
            }
        }
        return $list;
    }

    /**
     * 玩家订阅
     * @param $subscriptionId
     * @return bool
     * @throws Exception
     */
    public function subscribe($subscriptionIds) {
        $this->addLock();
        foreach ($subscriptionIds as $subscriptionId => $isKeep) {
            $info = Static_Data::getSubscriptionInfo($subscriptionId);
            if(empty($info)) {
                E(Constant_Status::PARAM_ERROR);
            }
            $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SUBSCRIPTION, true);
            if(empty($config['channel'])) {
                E(Constant_Status::CONFIG_ERROR);
            }
            $playerInfo = Redis('Player')->getPlayerById($this->uid, array('openid', 'channel'));
            if(empty($config['channel'][$playerInfo['channel']]) || empty($playerInfo['openid'])) {
                E(Constant_Status::PARAM_ERROR);
            }

            //添加玩家订阅
            Redis('Player')->setPlayerSubscription($this->uid, $subscriptionId, array('create_time' => tt_time(), 'state' => 1, 'is_keep' => $isKeep, 'is_send' => 0), $this->playerExpireTime);
            //添加玩家订阅列表
            Redis('Player')->addPlayerSubscriptionList($subscriptionId, $this->uid, $this->playerExpireTime);
        }

        return true;
    }

    /**
     * 取消订阅
     * @param $subscriptionId
     * @return bool
     * @throws Exception
     */
    public function cancelSubscribe($subscriptionId) {
        $this->addLock();
        $info = Static_Data::getSubscriptionInfo($subscriptionId);
        if(empty($info)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SUBSCRIPTION, true);
        if(empty($config['channel'])) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('openid', 'channel', 'server_id'));
        if(empty($config['channel'][$playerInfo['channel']]) || empty($playerInfo['openid'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        //取消玩家订阅
        Redis('Player')->setPlayerSubscription($this->uid, $subscriptionId, array('state' => 0), $this->playerExpireTime);

        Redis('Player')->delPlayerSubscription($this->uid, $subscriptionId);
        //取消玩家订阅列表
        Redis('Player')->remPlayerSubscriptionList($subscriptionId, $this->uid);

        return true;
    }

    /**
     * 定时推送
     * @throws Exception
     */
    public function cronSendSubscription() {
        $nowTime = tt_time();
        $channelTypeList = Static_Data::getSubscriptionChannelTypeList();
        foreach ($channelTypeList as $channelType){
            $list = Static_Data::getSubscriptionCronList($channelType);
            $batchNo = date('Ymd');
            $sendPlayerList = array();
            foreach ($list as $info) {
                $subscriptionInfo = Static_Data::getSubscriptionInfo($info['id']);
                if($channelType == 2){
                    $playerSentList = Redis('Player')->getPlayerDouyinSentList($batchNo, $channelType, $subscriptionInfo['identify']);
                }else{
                    $playerSentList = Redis('Player')->getPlayerSentList($batchNo, $subscriptionInfo['identify']);
                }

                $playerList = Redis('Player')->getPlayerSubscriptionList($info['id']);
                if(empty($playerList)) {
                    continue;
                }
                switch ($subscriptionInfo['identify']) {
                    case Model_User_Player::SUBSCRIPTION_BOSS_ENERGY:
                        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BOSS_PERSONAL_PARAM, true);
                        if(!empty($paramData['energy_seconds'])){
                            foreach ($playerList as $playerId) {
                                if(!empty($playerSentList[$playerId])) {
                                    continue;
                                }
                                $playerInfo = Redis('Player')->getPlayerById($playerId, array('openid', 'channel', 'level'));
                                if(empty($playerInfo['openid'])) {
                                    continue;
                                }
                                $playerChannelType = $this->getPlayerSubscriptionType($playerId);
                                if(empty($playerChannelType)){
                                    continue;
                                }
                                $playerBossPersonal = Redis('BossPersonal')->getPlayerBossPersonal($playerId, Constant_Param::COMMON_CARD_TYPE);
                                $levelInfo = Static_Data::getLevelById($playerInfo['level']);
                                $maxDiff = $levelInfo['boss_max_energy'] - $playerBossPersonal['energy'];
                                $recoverNum = intval(($nowTime - $playerBossPersonal['energy_time']) / $paramData['energy_seconds']);
                                //精力恢复点数已满
                                if($recoverNum < $maxDiff){
                                    continue;
                                }
                                $sendPlayerList[$subscriptionInfo['identify']][$playerId] = $info['id'];
                            }
                        }
                        break;
                    case Model_User_Player::SUBSCRIPTION_STAGE_ON_HOOK:
                        foreach ($playerList as $playerId) {
                            if(!empty($playerSentList[$playerId])) {
                                continue;
                            }
                            $playerChannelType = $this->getPlayerSubscriptionType($playerId);
                            if(empty($playerChannelType)){
                                continue;
                            }
                            $playerStageInfo = Redis('Stage')->getPlayerStageInfo($playerId);
                            //未开启征程
                            if(empty($playerStageInfo['on_hook_period'])) {
                                continue;
                            }

                        $hourNum = bcdiv($nowTime - $playerStageInfo['on_hook_period'], 3600);
                        if($hourNum < $subscriptionInfo['num']) {
                            continue;
                        }

                        $sendPlayerList[$subscriptionInfo['identify']][$playerId] = $info['id'];
                    }
                    break;
                case Model_User_Player::SUBSCRIPTION_BOSS_START:
                    $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BOSS_PARAM, true);
                    if(!empty($paramData['hours'])) {
                        $hour = (int)date("H");
                        if(in_array($hour, $paramData['hours'])) {
                            foreach ($playerList as $playerId) {
                                if(!empty($playerSentList[$playerId])) {
                                    continue;
                                }
                                $sendPlayerList[$subscriptionInfo['identify']][$playerId] = $info['id'];
                            }
                        }
                    }
                    break;

            }
        }
        if(!empty($sendPlayerList)) {
            foreach ($sendPlayerList as $identify => $playerIds) {
                foreach ($playerIds as $playerId => $subscriptionId) {
                    Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SUBSCRIPTION, $subscriptionId, 'sendSubscription', array('player_id' => $playerId, 'identify' => $identify));
                    Redis()->commitMulti();
                }
            }
            Redis()->commitMulti();
        }
    }

    }

    /**
     * 推送订阅
     * @param $playerIds
     * @param $identify
     * @return bool
     * @throws Exception
     */
    public function autoSendSubscription($playerIds, $identify, $channelType=1) {
        $info = Static_Data::getSubscriptionInfoByIdentify($channelType, $identify);
        if (!$info) {
            return false;
        }
        foreach ($playerIds as $playerId) {
            $playerSubscription = Redis('Player')->getPlayerSubscription($playerId, $info['id']);
            if(!empty($playerSubscription['state'])) {
                Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SUBSCRIPTION, $info['id'], 'sendSubscription', array('player_id' => $playerId, 'identify' => $identify));
            }
        }
        return true;
    }

    /**
     * 推送订阅
     * @param $playerId
     * @param $identify
     * @return bool
     * @throws Exception
     */
    public function queueSendSubscription($playerId, $identify) {
        $playerInfo = Redis('Player')->getPlayerById($playerId, ['channel', 'sub_from', 'openid']);
        $channelType = 1;

        if(strpos($playerInfo['sub_from'], 'linking_douyin') !== false){//抖音=1 ，微信=1
            $channelType = 2;
        }
        $info = Static_Data::getSubscriptionInfoByIdentify($channelType, $identify);
        if(empty($info)){
            return false;
        }
        $batchNo = date('Ymd');
        if($channelType == 2){
            $douyinConfig = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_LINKING_DOUYIN_SUBSCRIPTION, true);
            $url = $douyinConfig['access_token_url'];
            $data = [
                'appid' => $douyinConfig['appid'],
                'secret' => $douyinConfig['secret'],
                'grant_type' => 'client_credential'
            ];
            $result = tt_send_post($url, $data, true, [
                'content-type: application/json',
            ]);
            $result = json_decode($result, true);
            if(!empty($result['err_no'])){
                return false;
            }
            $accessToken = $result['data']['access_token'];
            $url = $douyinConfig['subscription_url'];
            $data = [
                'access_token' => $accessToken,
                'app_id' => $douyinConfig['appid'],
                'tpl_id' => $info['template_id'],
                'open_id' => $playerInfo['openid'],
                'page' => '1',
                'data' =>[$info['identify']=>$info['intro']],
            ];
            $result = tt_send_post($url, $data, true, [
                'content-type: application/json',
            ]);
            $result = json_decode($result, true);
            if(!empty($result['err_no'])){
                return false;
            }
            //添加玩家已推送列表（用于是否继续推送该玩家）
            Redis('Player')->addPlayerDouyinSentList($batchNo, $channelType, $identify, $playerId);
        }else{
            $url = C('LIN_KING.subscription_url');

            $data = array(
                "open_id" => $playerInfo['openid'],
                "game_id" => C('LIN_KING.game_id'),
                "template_id" => $info['template_id'],
            );
            $result = tt_send_get($url, $data);
            //$result = json_decode($result , true);
            //添加玩家已推送列表（用于是否继续推送该玩家）
            Redis('Player')->addPlayerSentList($batchNo, $identify, $playerId);
        }

//

        //已推送表示
        Redis('Player')->setPlayerSubscription($this->uid, $info['id'], array('is_send' => 1), $this->playerExpireTime);
        Redis()->commitMulti();
        return true;
    }

    /**
     * 更新玩家头像
     * @param $headImg
     * @return array
     * @throws Exception
     */
    public function updateHeadImg($headImg) {
        $this->addLock();
        $result = array();
        $player = Redis('Player')->getPlayerById($this->uid, ['image', 'channel']);
        if($player['channel'] == 'linking'){
            E(Constant_Status::FUNCTION_CLOSED);
        }
        //头像没有变化
        if($player['image'] == $headImg){
            return $result;
        }
        M("User_Home")->checkMaskImage($headImg);
        Redis('Player')->save($this->uid, array('image' => $headImg), $this->playerExpireTime);
        //更新玩家跨服信息
        M("User_Nation")->updateCenetrPlayerInfo(array('image' => $headImg));
        return $result;
    }

    /**
     * 获取玩家完整渠道
     * @param $player
     * @return mixed
     * @throws Exception
     */
    private function getPlayerServiceChannel($player){
        $serviceChannel = $player['channel'];
        if($player['channel'] == 'quick'){
            list($channelId, $channelUid) = explode(':', $player['third_uid']);
            $serviceChannel = tt_create_rkey(array($player['channel'], $channelId));
        }
        //微信登录渠道统一
        if(strcasecmp($serviceChannel , 'wechatJSAPIMini') === 0 || strcasecmp($serviceChannel , 'wechatSDK') === 0  || strcasecmp($serviceChannel , 'weixinapp') === 0 || strcasecmp($serviceChannel , 'weixinjsapi') === 0){
            $serviceChannel = 'wechat';
        }
        //dsty登录渠道统一
        if(strcasecmp($serviceChannel , 'dstyapp') === 0 || strcasecmp($serviceChannel , 'dstyweb') === 0){
            $serviceChannel = 'dsty';
        }
        return $serviceChannel;
    }

    /**
     * @desc 获取道具数量
     * @param $itemIds
     * @return array
     */
    public function getItemsNum($itemIds){
        if (!is_array($itemIds)){
            $itemIdArr[] = $itemIds;
        }else{
            $itemIdArr = $itemIds;
        }

        //已有的道具数量
        $hasItemList = array();
        foreach ($itemIdArr as $itemId){
            $itemId = intval($itemId);
            if (empty($itemId)){
                continue;
            }
            $hasItemList[$itemId] = M('User_PlayerBag')->getItemNum($itemId);
        }

        return $hasItemList;
    }

    /**
     * @desc 触发添加修复新手7日数据
     * @param $playerId
     */
    public function triggerRepairNewHand($playerId){
        $data = array(
            'player_id'  => $playerId,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'repairNewHand', $data);
    }

    /**
     * @desc 添加修复新手7日数据
     * @param $data
     * @throws Exception
     */
    public function queueRepairNewHand($data){

        $lineupId = M('User_Lineup')->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);
        if (!empty($lineupId)){
            //更新赛季阵容所有卡牌等级之和
            $lineupCardsLevelTotal = M('User_Lineup')->getLineupCardsLevelTotal($lineupId);
            M('Common_Tracer')->activity([
                Constant_Param::ACTIVITY_SEASON_LINEUP_CARD_LEVEL_TOTAL => $lineupCardsLevelTotal,
            ], $this->uid, tt_time());
        }

        //赛季阵容所有卡牌天赋属性之和&&赛季阵容所有卡牌点数之和
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_SEASON_LINEUP_CARD_FACTOR_TOTAL => 1,
            Constant_Param::ACTIVITY_SEASON_LINEUP_CARD_POINTS_TOTAL => 1,
        ], $this->uid, tt_time());

        //球馆建设
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_STADIUM_BUILD_NUM => 1,
        ], $this->uid, tt_time());


        //X张金卡球员达到Y星
        $newHandActivity = M('User_Activity')->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_NEW_HAND);
        if (!empty($newHandActivity)){
            $list = Static_Data::getActivitySubList($newHandActivity['id']);
            //找出当前有效期内活动
            foreach ($list as $row){
                $staticActivityInfo = Static_Data::getActivityInfo($row['id']);
                if (in_array($staticActivityInfo['type'], array(Constant_Param::ACTIVITY_NEW_HAND_FOURTEEN))){
                    $activityDetailList = Static_Data::getActivityDetailList($staticActivityInfo['id']);
                    foreach ($activityDetailList as $activityDetailValue) {
                        //活动详情
                        $activityDetailRow = Static_Data::getActivityDetailInfo($activityDetailValue['id']);
                        if(empty($activityDetailRow) || empty($activityDetailRow['state'])){
                            continue;
                        }

                        M('Common_Tracer')->activity([
                            Constant_Param::ACTIVITY_STAR_CARD_QUALITY_TIMES => 1,
                        ], $this->uid, tt_time(), [
                            Constant_Param::ACTIVITY_STAR_CARD_QUALITY_TIMES => $activityDetailRow['cond_refer'],
                        ], tt_monday_date_format());
                        Redis()->commitMulti();
                    }
                }
            }
        }

        $maxLevel = 0;
        //战术最高等级
        $tacticsList = Static_Data::getCardTacticsList();
        if(!empty($tacticsList)){
            foreach ($tacticsList as $row){
                $playerTacticsInfo = Redis('Tactics')->getPlayerTacticsInfo($this->uid, $row['id']);
                if(!empty($playerTacticsInfo['level']) && $playerTacticsInfo['level'] > $maxLevel){
                    $maxLevel = $playerTacticsInfo['level'];
                }
            }
        }

        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_PLAYER_TACTICS_MAX => $maxLevel,
        ], $this->uid, tt_time());

        //战力
        $lineupTypeInfo = Redis('Lineup')->getPlayerLineupTypeInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON, Model_User_Lineup::LINEUP_SUBTYPE_COMMON, ['lineup_id']);
        if (!empty($lineupTypeInfo['lineup_id'])) {
            $playerLineupInfo = Redis('Lineup')->getLineupInfo($lineupTypeInfo['lineup_id'], ['max_ability']);
            M('Common_Tracer')->activity([
                Constant_Param::ACTIVITY_PLAYER_ABILITY => $playerLineupInfo['max_ability'],
            ], $this->uid, tt_time(), [
                Constant_Param::ACTIVITY_PLAYER_ABILITY => Model_User_Lineup::LINEUP_TYPE_SEASON,
            ]);
            Redis()->commitMulti();
        }

        //征程
        $playerStageInfo = Redis('Stage')->getPlayerStageInfo($this->uid, ['last_stage_id']);
        if (!empty($playerStageInfo['last_stage_id'])){
            M('Common_Tracer')->activity([
                Constant_Param::ACTIVITY_STAGE_REFER => 1,
            ], $this->uid, tt_time(), [
                Constant_Param::ACTIVITY_STAGE_REFER => $playerStageInfo['last_stage_id'],
            ]);
        }

        //玩家等级
        $playerInfo = Redis('Player')->getPlayerById($this->uid, ['level']);
        $playerLevel = (int)$playerInfo['level'];
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_PLAYER_LEVEL => 1,
        ], $this->uid, tt_time(), [
            Constant_Param::ACTIVITY_PLAYER_LEVEL => $playerLevel,
        ]);


        //获得品质卡
        $qualityCardNumRes = M('User_CardGroup')->getQualityCardNum();
        if (!empty($qualityCardNumRes)){
            foreach ($qualityCardNumRes as $quality => $num){
                M('Common_Tracer')->activity([
                    Constant_Param::ACTIVITY_CARD_QUALITY_TIMES => $num,
                ], $this->uid, tt_time(), [
                    Constant_Param::ACTIVITY_CARD_QUALITY_TIMES => $quality,
                ], tt_monday_date_format());
            }
        }

        Redis()->commitMulti();
    }

    /**
     * @desc 触发新手结束后，未领奖的发送奖励
     * @param $playerId
     */
    public function triggerNewHandSendReward($playerId){
        $data = array(
            'player_id'  => $playerId,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'newHandSendReward', $data);
    }

    /**
     * @desc 新手结束后，未领奖的发送奖励
     * @return bool
     * @throws Exception
     */
    public function queueNewHandSendReward(){
        $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('new_seven_type', 'open_new_fourteen_time', 'new_hand_send_reward_time'));
        //是否已发过奖励
        if (!empty($playerExtra['new_hand_send_reward_time'])){
            return false;
        }
        //是否新手第二阶段开启过
        if (empty($playerExtra['open_new_fourteen_time'])){
            return false;
        }

        $newHandParam = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_NEW_HAND, true);
        if (empty($newHandParam['message_id'])){
            return false;
        }

        $staticMessage = Static_Data::getMessageById($newHandParam['message_id']);
        if (empty($staticMessage)){
            return false;
        }

        $playerExtra['new_seven_type'] = !empty($playerExtra['new_seven_type']) ? $playerExtra['new_seven_type'] : 0;

        $nowTime = tt_time();
        $rewardList = array();

        list($isNewComer, $startTime, $endTime) = M('User_Player')->checkNewComer();

        $newHandActivity = M('User_Activity')->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_NEW_HAND);
        if (!empty($newHandActivity)){
            $list = Static_Data::getActivitySubList($newHandActivity['id']);
            //找出当前有效期内活动
            foreach ($list as $row){
                $staticActivityInfo = Static_Data::getActivityInfo($row['id']);
                if (in_array($staticActivityInfo['type'], array(Constant_Param::ACTIVITY_NEW_HAND_SEVEN, Constant_Param::ACTIVITY_NEW_HAND_FOURTEEN))){
                    //第一阶段新7日，只能触发的为新的才发奖励
                    if ($staticActivityInfo['type'] == Constant_Param::ACTIVITY_NEW_HAND_SEVEN && $playerExtra['new_seven_type'] != 2){
                        continue;
                    }

                    //未领取的签到奖励
                    $staticDaySignList = Static_Data::getActivityNewHandDaySignList($staticActivityInfo['id']);
                    if (!empty($staticDaySignList)){
                        foreach ($staticDaySignList as $key => $staticDaySignRow){
                            //获取任务信息
                            $staticSignInfo = Static_Data::getActivityNewHandDaySignInfo($staticDaySignRow['id']);
                            if (empty($staticSignInfo['reward_detail_id'])){
                                continue;
                            }

                            //获取奖励奖品
                            $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticSignInfo['reward_detail_id']);
                            if (empty($rewardDetailInfo)){
                                continue;
                            }

                            //获取玩家领奖信息
                            $playerSignInfo = Redis('ActivityNewHand')->getPlayerActivityNewHandDaySignInfo($this->uid, $staticDaySignRow['id']);

                            //是否已领奖
                            if (!empty($playerSignInfo['gain_reward_time'])){
                                continue;
                            }

                            //--2.设置玩家领奖信息
                            Redis('ActivityNewHand')->setPlayerActivityNewHandDaySignInfo($this->uid, $staticSignInfo['id'], array('gain_reward_time' => $nowTime, 'gain_reward_type' => 2), $this->playerExpireTime);

                            //--3.奖励
                            tt_reward_to_gather($rewardDetailInfo['awards'], $rewardList);
                        }
                    }

                    //获取玩家新手活跃度信息
                    $playerNewHandInfo = Redis('ActivityNewHand')->getPlayerActivityNewHandInfo($this->uid, $staticActivityInfo['id']);

                    //未领取的活跃度任务奖励
                    $staticTaskList = Static_Data::getActivityNewHandTaskList($staticActivityInfo['id']);
                    if (!empty($staticTaskList)){
                        foreach ($staticTaskList as $key => $staticTaskRow){
                            //获取任务信息
                            $staticTaskInfo = Static_Data::getActivityNewHandTaskInfo($staticTaskRow['id']);
                            if (empty($staticTaskInfo['reward_detail_id'])){
                                continue;
                            }

                            //获取奖励奖品
                            $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticTaskInfo['reward_detail_id']);
                            if (empty($rewardDetailInfo)){
                                continue;
                            }

                            //获取玩家领奖信息
                            $playerTaskInfo = Redis('ActivityNewHand')->getPlayerActivityNewHandTaskInfo($this->uid, $staticTaskInfo['id']);

                            //是否已领奖
                            if (!empty($playerTaskInfo['gain_reward_time'])){
                                continue;
                            }

                            //是否满足条件
                            if (empty($playerNewHandInfo['active_num']) || $playerNewHandInfo['active_num'] < $staticTaskInfo['num']){
                                continue;
                            }

                            //--1.设置玩家关卡任务领奖信息
                            Redis('ActivityNewHand')->setPlayerActivityNewHandTaskInfo($this->uid, $staticTaskInfo['id'], array('gain_reward_time' => $nowTime, 'gain_reward_type' => 2), $this->playerExpireTime);

                            //--2.奖励
                            tt_reward_to_gather($rewardDetailInfo['awards'], $rewardList);
                        }
                    }

                    //计数活动未领取奖励
                    if ($staticActivityInfo['type'] == Constant_Param::ACTIVITY_NEW_HAND_SEVEN){
                        $batchStartTime = $startTime;
                    }else{
                        $batchStartTime = $playerExtra['open_new_fourteen_time'];
                    }

                    $activityDetailList = Static_Data::getActivityDetailList($staticActivityInfo['id']);
                    foreach ($activityDetailList as $activityDetailValue) {
                        //活动详情
                        $activityDetailRow = Static_Data::getActivityDetailInfo($activityDetailValue['id']);
                        if(empty($activityDetailRow) || empty($activityDetailRow['state'])){
                            continue;
                        }
                        if(empty($activityDetailRow['condition']['num'])){
                            continue;
                        }
                        if(empty($activityDetailRow['reward_detail_id'])){
                            continue;
                        }

                        $activityDetailRow['batch_no'] = date('Ymd', $batchStartTime);
                        $batchNo = M("User_Activity")->getBatchNo($activityDetailRow, $batchStartTime);

                        $playerActivityInfo = Redis('PlayerActivity')->getPlayerActivity($this->uid, $activityDetailRow['id'], $batchNo, ['state', 'reward_time', 'reward_times']);
                        $playerActivityInfo['state'] = (int) $playerActivityInfo['state'];
                        $playerActivityInfo['reward_time'] = (int) $playerActivityInfo['reward_time'];
                        $playerActivityInfo['reward_times'] = (int) $playerActivityInfo['reward_times'];

                        if(empty($playerActivityInfo['state'])){
                            continue;
                        }

                        if($playerActivityInfo['reward_time']) {
                            continue;
                        }

                        //达到最大领取次数
                        if ($activityDetailRow['loop_max_num']) {
                            if($playerActivityInfo['reward_times'] >= $activityDetailRow['loop_max_num']) {
                                continue;
                            }
                        }

                        //获取奖励奖品
                        $rewardDetailRow = Static_Data::getRewardDetailInfo($activityDetailRow['reward_detail_id']);
                        if(empty($rewardDetailRow['awards'])) {
                            continue;
                        }

                        $multiple = 1;
                        if ($activityDetailRow['loop']) {
                            $value = M('User_Activity')->getValue($batchNo, $activityDetailRow);
                            $min = $activityDetailRow['condition']['num'];
                            if ($value) {
                                $value -= $min * $playerActivityInfo['reward_times'];
                            }
                            $multiple = (int)($value / $min);

                            //剩余领奖次数不足
                            if (!$multiple) {
                                continue;
                            }

                            //剩余最大领奖次数
                            if ($activityDetailRow['loop_max_num']) {
                                $multiple = min($multiple, $activityDetailRow['loop_max_num'] - $playerActivityInfo['reward_times']);
                            }
                        }

                        tt_reward_to_gather($rewardDetailRow['awards'], $rewardList, $multiple);
                        Redis('PlayerActivity')->setPlayerActivityHIncr($this->uid, $activityDetailRow['id'], $batchNo, 'reward_times', $multiple);
                        Redis('PlayerActivity')->setPlayerActivity($this->uid, $activityDetailRow['id'], $batchNo, array('reward_time' => $nowTime, 'is_sys_send' => 1), $this->playerExpireTime);
                    }
                }
            }
        }

        //设置新手7日类型发送奖励时间
        Redis('PlayerExtra')->savePlayerExtra($this->uid, ['new_hand_send_reward_time' => $nowTime], $this->playerExpireTime);

        if (!empty($rewardList)){
            M('User_Message')->createPlayerMessage($staticMessage, null, 0, 0, $rewardList);
        }

        Redis()->commitMulti();
    }

    /**
     * @desc 触发第二阶段(新人卡包抽卡次数重置)
     * @param $playerId
     */
    public function triggerNewHandCardShopReset($playerId){
        $data = array(
            'player_id'  => $playerId,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'newHandCardShopReset', $data);
    }

    /**
     * @desc 第二阶段(新人卡包抽卡次数重置)
     * @return bool
     * @throws Exception
     */
    public function queueNewHandCardShopReset(){
        $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('new_seven_type', 'open_new_fourteen_time', 'new_hand_send_reward_time', 'new_hand_card_shop_reset_time'));
        if (!empty($playerExtra['new_hand_card_shop_reset_time'])){
            return false;
        }
        //是否新手第二阶段开启过
        if (empty($playerExtra['open_new_fourteen_time'])){
            return false;
        }

        $playerExtra['new_seven_type'] = !empty($playerExtra['new_seven_type']) ? $playerExtra['new_seven_type'] : 0;

        $nowTime = tt_time();

        $newHandActivity = M('User_Activity')->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_NEW_HAND);
        if (!empty($newHandActivity)){
            $list = Static_Data::getActivitySubList($newHandActivity['id']);
            //找出当前有效期内活动
            foreach ($list as $row){
                $staticActivityInfo = Static_Data::getActivityInfo($row['id']);
                if (in_array($staticActivityInfo['type'], array(Constant_Param::ACTIVITY_TYPE_CARD_SHOP))){
                    $list = Static_Data::getActivityCardShopList($this->serverId, $staticActivityInfo['id']); // 活动卡包
                    if (!empty($list)){
                        foreach ($list as $id) {
                            Redis('CardShop')->resetPlayerCardShopInfo($this->uid, $id, array(
                                'total_num'         => 0,
                                'free_buy_num'      => 0,
                                'free_day_use_date' => 0,
                                'free_day_use_num'  => 0,
                                'half_buy_num'      => 0,
                                'half_day_use_date' => 0,
                                'half_day_use_num'  => 0,
                                'bingo_num'         => 0,
                                'debingo_num'       => 0,
                                'normal_bingo_num'  => 0,
                                'user_max_num'      => 0,
                                'limit_draw_date'   => 0,
                                'limit_draw_num'    => 0,
                            ), $this->playerExpireTime);
                        }
                    }
                }
            }
        }

        //新手第二阶段卡包重置时间
        Redis('PlayerExtra')->savePlayerExtra($this->uid, ['new_hand_card_shop_reset_time' => $nowTime], $this->playerExpireTime);

        Redis()->commitMulti();

        return true;
    }

    /**
     * 注销账号
     * @return array
     */
    public function cancel() {
        $this->addLock();
        $player = Redis('Player')->getPlayerById($this->uid, ['cancel_time']);
        if ($player['cancel_time']) {
            E(Constant_Status::PARAM_ERROR);
        }

        $nowTime = tt_time();
        Redis('Player')->save($this->uid, ['cancel_time' => $nowTime]);
        return array();
    }

    /**
     * 系统设置玩家数据过期
     * @param $expireTime
     * @param $loadType
     * @return bool
     */
    public function expirePlayer($expireTime, $loadType=1) {
        $beforeExpireTime = $this->playerExpireTime;
        //系统删除玩家, redis 立即过期
        $this->setPlayerExpireTime($expireTime);
        Reload('Player')->exec($loadType, $this->uid, $this->serverId, $this->playerExpireTime);
        //设置过期时间
        Redis('Player')->save($this->uid, ['expire_time' => $this->playerExpireTime]);
        //add Trace
        M("Common_Tracer")->trace(Model_Common_Tracer::QUEUE_RELOAD_PLAYER, $this->uid , $loadType, $beforeExpireTime, array($expireTime));

        Redis()->commitMulti();
        return true;
    }

    /**
     * 添加桌面信息/奖励
     * @return array
     * @throws Exception
     */
    public function addToDeskInfo(){
        $isOpen = (int)M('User_Function')->isOpen(Model_User_Function::SWITCH_ADD_DESK);
        $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('add_desk_time'));
        $isAdd = !empty($playerExtra['add_desk_time'])?1:0;
        $rewardList = array();
        if($isOpen){
            if(!$isAdd){
                $staticFunction = Static_Data::getFunctionInfo(Model_User_Function::SWITCH_ADD_DESK);
                if(!empty($staticFunction['type_param'])){
                    $staticMessage = Static_Data::getMessageById($staticFunction['type_param']);
                    if(!empty($staticMessage['reward_detail_id'])){
                        $staticReward = Static_Data::getRewardDetailInfo($staticMessage['reward_detail_id']);
                        $rewardList = tt_get_view_rewards($staticReward['awards']);
                    }
                }
            }
        }
        $result = array(
            'is_open'=>$isOpen,
            'is_add'=>$isAdd,
            'reward_list'=>$rewardList,
        );
        return $result;
    }


    /**
     * 添加至桌面奖励邮件
     * @return array
     */
    public function addToDesk(){
        $result = array(
            'is_add'=>0
        );
        $nowTime = tt_time();
        $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('add_desk_time'));
        if(empty($playerExtra['add_desk_time'])){
            $isOpen = (int)M('User_Function')->isOpen(Model_User_Function::SWITCH_ADD_DESK);
            if($isOpen){
                $staticFunction = Static_Data::getFunctionInfo(Model_User_Function::SWITCH_ADD_DESK);
                if(!empty($staticFunction['type_param'])){
                    $staticMessage = Static_Data::getMessageById($staticFunction['type_param']);
                    if(!empty($staticMessage)){
                        M('User_Message')->createPlayerMessage($staticMessage);
                        Redis('PlayerExtra')->savePlayerExtra($this->uid, array('add_desk_time'=>$nowTime), $this->playerExpireTime);
                        $result['is_add'] = $nowTime;
                    }
                }
            }
        }
        return $result;
    }

    /**
     * 检测是否合服中
     * 判断是否在合服当天或者正在合服中(已经到达合服计划时间,但未执行合服,则不能进入游戏)
     * state=0还未开始执行合服 1=已经对外(开启) 2=被合服 3=合服中(合服程序会自动加上停服维护时间,供白名单测试)
     * @param $staticServerInfo
     * @throws Exception
     */
    public function checkMerging($staticServerInfo) {
        //判断是否被合服(已经到达合服计划时间,但未执行合服,则不能进入游戏)
        if ($staticServerInfo['toid']) {
            $staticMergeServerInfo = Static_Data::getServerInfo($staticServerInfo['toid']);
            if (!$staticMergeServerInfo['state']) {
                //未完成合服,直接踢掉玩家
                if (date('Ymd') >= date('Ymd', $staticMergeServerInfo['plan_merge_time'])) {
                    //提示维护中,用不一样的错误码
                    E(Constant_Status::SERVER_MERGING);
                }
            }
        }
    }

    /**
     * 玩家基础信息展示
     * @param $playerId
     * @return array
     */
    public function showBasePlayerInfo($playerId) {
        $player =  Redis('Player')->getPlayerById($playerId, array('server_id', 'original_server_id', 'user_code',
            'player_name', 'image', 'team_id', 'team_icon_id', 'level'));
        //始终展示原始区服id
        if ($player['original_server_id']) {
            $player['server_id'] = $player['original_server_id'];
        }
        unset($player['original_server_id']);

        $player['season_level'] = M('User_Season')->getLevel($playerId);
        return $player;
    }

    /**
     * 零境绑定手机账号发送验证码
     * @param $mobile
     * @return array
     * @throws Exception
     */
    public function sendLinkingBindCode($mobile){
        $player =  Redis('Player')->getPlayerById($this->uid, array('mobile', 'channel', 'user_id', 'sub_from'));
        if($player['channel'] != 'linking'){
            E(Constant_Status::PARAM_ERROR);
        }
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_BIND_MOBILE)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        //一个天众平台账号  只能绑定一个手机号
        $user = Redis('Player')->getTzptUserById($player['user_id'], array('mobile'));
        if(!empty($user['mobile'])){
            E(Constant_Status::BIND_MOBILE_USER_IS_BIND);
        }
        //一个手机账号只能绑定一个天众平台账号
        $mobileUserId = Redis('Player')->getMobileTzptUser($player['channel'], $mobile);
        if(!empty($mobileUserId)){
            E(Constant_Status::BIND_MOBILE_IS_EXIST);
        }

        $lockResult = $this->addLock('LOCK:SEND_LINKING_SMS_CODE:'. $player['user_id']);
        if(!$lockResult) {
            E(Constant_Status::PLAYER_LOCKED);
        }
        //零境发送短信验证码地址
        $url = 'https://payh5mzlyxgzh.shenlingame.com/index.php/index/index/get_phone_server';
        $params = array(
            'phone'=>$mobile
        );
        $resCode = tt_send_post($url, $params);
        if(empty($resCode)){
            E(Constant_Status::NETWORK_ERROR);
        }
        $resCode = json_decode($resCode, true);
        if(!isset($resCode['code']) || $resCode['code'] != 0 || empty($resCode['data'])){
            E(Constant_Status::BIND_ACCOUNT_SMS_SEND_ERROR);
        }
        Redis('Player')->setLinkingSmsCode($player['user_id'], $mobile, "bind", $resCode['data']);
        //绑定手机号:TraceLog
        $refer = substr($mobile, 0, 6);
        $lastStr = substr($mobile, -5);
        $strs = str_split($lastStr);
        M('Common_Tracer')->trace(Model_Common_Tracer::PLAYER_MOBILE_SMS_CODE, $this->uid, (int)$resCode['data'], $refer, $strs);
        $result = array();
        return $result;
    }

    /**
     * 绑定手机号
     * @param $mobile
     * @param $smsCode
     * @return array|mixed|string
     * @throws Exception
     */
    public function bindLinkingMobile($mobile, $smsCode){
        if(empty($mobile) || empty($smsCode)){
            E(Constant_Status::PARAM_ERROR);
        }
        $player = Redis('Player')->getPlayerById($this->uid, array('mobile', 'channel', 'user_id', 'sub_from'));
        if($player['channel'] != 'linking'){
            E(Constant_Status::PARAM_ERROR);
        }
        $user = Redis('Player')->getTzptUserById($player['user_id'], array('mobile'));
        if(!empty($user['mobile'])){
            E(Constant_Status::BIND_MOBILE_USER_IS_BIND);
        }
        //一个手机账号只能绑定一个大事体育平台账号
        $mobileBindUserId = Redis('Player')->getMobileTzptUser($player['channel'], $mobile);
        if(!empty($mobileBindUserId)){
            E(Constant_Status::BIND_MOBILE_IS_EXIST);
        }
        $lockResult = $this->addLock('LOCK:BIND_LINKING_SMS_CODE:'. $player['user_id']);
        if(!$lockResult) {
            E(Constant_Status::PLAYER_LOCKED);
        }
        $saveCode = Redis('Player')->getLinkingSmsCode($player['user_id'], $mobile, "bind");
        if(empty($saveCode) || $smsCode != $saveCode){
            E(Constant_Status::PLATFORM_SMS_ERROE);
        }
        $subChannel = '';
        if(!empty($player['sub_from'])){
            $subFroms = explode("|", $player['sub_from']);
            if(count($subFroms) == 2){
                $subChannel = $subFroms[0];
            }
        }
        //告知天众平台，uid绑定
        $platformConfig = C('APP_INFO');
        $data = array(
            'game_id' => $platformConfig['game_id'],
            'channel' => $player['channel'],
            'sub_channel' => $subChannel,
            //天众平台uid
            'uid'=> $player['user_id'],
            'mobile'=> $mobile,
        );
        $data['sign'] = M('Common_Sign', $platformConfig['api']['private_key'])->getSign($data);
        $result = tt_send_post($platformConfig['api']['domain'].'/Platform/bindMobile', $data);
        $result = json_decode($result , true);
        if(!isset($result['status']) || $result['status'] < 0){
            E(Constant_Status::BIND_DSTY_OFFICAL_ACCOUNT_FAIL, $result['message'] ?? '');
        }

        $setRes = Redis('Player')->setNxMobileTzptUser($player['channel'], $mobile, $player['user_id']);
        //写入失败
        if(empty($setRes)) {
            E(Constant_Status::BIND_MOBILE_IS_EXIST);
        }
        $nowTime = tt_time();
        //保存tzpt_uid对应的手机号
        Redis('Player')->setTzptUserById($player['user_id'], array('mobile'=>$mobile, 'bind_time'=>$nowTime));
        //绑定成功 删除验证码
        Redis('Player')->delLinkingSmsCode($player['user_id'], $mobile, "bind");
        $result = array(
            'mobile'=>$mobile,
        );
        return $result;
    }

    /**
     * 英雄币兑换列表
     * @return array
     * @throws Exception
     */
    public function cashExchangeList() {
        //英雄币功能开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_CASH)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $playerInfo = Redis('Resource')->getById($this->uid, array('diamond' ,'cash'));
        $player = Redis('Player')->getPlayerById($this->uid, array('channel'));
        $staticCashExchangeList = Static_Data::getCashExchangeList();
        foreach($staticCashExchangeList as $index=>&$row){
            //腾讯系最大998
            if($row['cost_num'] > 9980 && ($player['channel'] == 'sportsqq' || $player['channel'] == 'videoqq')){
                unset($staticCashExchangeList[$index]);
                continue;
            }
            $row['cost_num'] = M('User_Payment')->getInitPrice($row['cost_num']);
        }
        Redis("Player")->setPlayerCheckTime($this->uid, 'cash', tt_time(), $this->playerExpireTime);
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'cash');
        $result = array(
            'list' => $staticCashExchangeList,
            'diamond' => (int)$playerInfo['diamond'],
            'cash'    => (int)$playerInfo['cash'],
        );
        return $result;
    }

    /**
     * @desc 兑换英雄币
     * @param $exchangeId 兑换id
     * @param $platform 所在平台，枚举值: ios/android
     * @param array $extra
     * @return array|int
     * @throws Exception
     */
    public function cashExchange($exchangeId, $platform = '', $extra = array()) {
        //英雄币功能开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_CASH)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $exchange = array();
        $staticCashExchangeInfo = Static_Data::getCashExchangeInfo($exchangeId);
        if(empty($staticCashExchangeInfo['state'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($staticCashExchangeInfo['cost_num']) || empty($staticCashExchangeInfo['add_num'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $costPlatformCoin = $staticCashExchangeInfo['cost_num'];
        $addNum = $staticCashExchangeInfo['add_num'];
        //兑换英雄币
        $type = Constant_Param::EXCHANGE_TO_CASH;
        $orderExtra = json_encode(array($costPlatformCoin, $addNum));
        $args = array_merge(array(
            'platform' => $platform,
            'num' => $costPlatformCoin,
            'type' => $type,
            'name' => '兑换英雄币',
            'payment_id' => $exchangeId,
            'type_id' => 0 ,
            'extra' => $orderExtra,
        ), $extra);
        M("User_Payment")->setArgs($args);
        list($payOk, $result) = $this->pay($exchange);
        return $result;
    }

    /**
     * 玩家购买英雄币发货
     * @param $exchangeId
     * @param array $exchange
     * @return array
     * @throws Exception
     */
    public function addCashExchange($exchangeId, $exchange = array()){
        $staticCashExchangeInfo = Static_Data::getCashExchangeInfo($exchangeId);
        if(empty($staticCashExchangeInfo['state'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $playerInfo = Redis('Resource')->getById($this->uid, array('diamond' ,'cash', 'glamour'));
        if(empty($playerInfo['cash'])){
            $playerInfo['cash'] = 0;
        }
        if(empty($playerInfo['glamour'])){
            $playerInfo['glamour'] = 0;
        }
        tt_reward_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_CASH, 0 , $staticCashExchangeInfo['add_num'])), $exchange);
        $exchangeResult = $this->exchange($exchange);
        $result = array(
            'exchange' => $exchangeResult,
        );
        //add Trace Log:玩家购买英雄币
        M('Common_Tracer')->trace(Model_Common_Tracer::PLAYER_PAYMENT_EXCHANGE_TO_CASH , $this->uid , $staticCashExchangeInfo['add_num'] , $exchangeId, array($staticCashExchangeInfo['cost_num'], $playerInfo['cash'], $playerInfo['glamour']));
        return $result;
    }

    //检查登录触发礼包
    public function triggerLoginGift(){
        $today = date("Ymd");
        $period = tt_monday_date_format();
        //每日礼包  + 每周礼包
        foreach (array(Model_User_ActivityTriggerGift::TRIGGER_TYPE_LOGIN_DAY =>$today, Model_User_ActivityTriggerGift::TRIGGER_TYPE_LOGIN_WEEK =>$period) as $checkType =>$subType){
            $triggerGift = M('User_ActivityTriggerGift')->checkAddTypeTriggerGift($checkType, $subType, 0);
            if($triggerGift){
                break;
            }
        }
    }

    /**
     * @desc 更新英雄币新功能开启红点
     * @return array
     * @throws Exception
     */
    public function queueUpdateCashFlag(){
        $result = 0;
        //功能开启了才有红点
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_CASH)) {
            return false;
        }
        $checkTime = Redis("Player")->getPlayerCheckTime($this->uid, 'cash');
        if(empty($checkTime)){
            $result = 1;
        }
        //更新红点
        M('User_Flag')->setPlayerFlag(['cash' => $result]);
        Redis()->commitMulti();
        return array(
            'cash' => $result,
        );
    }

    //老玩家回归发送邮件
    public function checkSendReturnMessage($player){
        $nowTime = tt_time();
        if(empty($player['vip'])){
            $player['vip'] = 0;
        }
        $returnMessageList = Static_Data::getReturnMessageList($this->serverId);
        if(!empty($returnMessageList[$player['vip']]['id']) && !empty($returnMessageList[$player['vip']]['days']) && !empty($player['online_time'])){
            if($nowTime - $player['online_time'] >= 86400 * $returnMessageList[$player['vip']]['days']){
                $staticMessage = Static_Data::getMessageById($returnMessageList[$player['vip']]['id']);
                if(!empty($staticMessage)){
                    M('User_Message')->createPlayerMessage($staticMessage);
                }
            }
        }
    }

    //电信手机号奖励邮件发放
    public function checkSendDianXinMessage($player){
        if(empty($player['mobile'])){
            return false;
        }
        $orderList = Redis('Platform')->getMobileDianXinOrderWaitList($player['mobile']);
        if(empty($orderList)){
            return false;
        }
        $param = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DIANXIN_ORDER, true);
        if(empty($param['message_id'])){
            return false;
        }
        $staticMessage = Static_Data::getMessageById($param['message_id']);
        if(empty($staticMessage)){
            return false;
        }

        $nowTime = tt_time();
        foreach ($orderList as $waitStr){
            M('User_Message')->createPlayerMessage($staticMessage);
            //更新订单状态
            $updateArr = array(
                'status'=>1,
                'delivery_time'=>$nowTime,
                'delivery_player_id'=>$this->uid,
            );
            list($orderId, $dianxinOrderId) = explode(":", $waitStr);
            Redis('Platform')->setPlayerDianXinOrder($orderId, $updateArr);
            Redis('Platform')->remMobileDianXinOrderWaitList($player['mobile'], $waitStr);
        }
        return true;
    }

    /**
     * 查找UserId是否玩过2.0
     * @param $userId
     * @return array
     * @throws Exception
     */
    public function getRegisterInfo($userId){
        $heroAccount = 0;
        $userPlayerIds = Redis('Player')->getPlayerList($userId, true);
        if(!empty($userPlayerIds)){
            foreach ($userPlayerIds as $userPlayerId){
                $userPlayer = Redis('Player')->getPlayerById($userPlayerId, ['server_id']);
                $userPlayerServer = Static_Data::getServerInfo($userPlayer['server_id']);
                if(empty($heroAccount)){
                    $heroAccount = 1;
                }
                if($heroAccount){
                    break;
                }
            }
        }
        $result = array(
            'account_list'=>array(
                'has_hero'=>$heroAccount,
            ),
        );
        return $result;
    }

    /**
     * @desc 获取位置buff
     * @param $lineupType
     * @return array[]
     */
    public function getPosBuffAttr($lineupType){
        $storeBuffRes = [];

        $buffAttrs = Constant_HashMap::$cardFightAttrs;
        $buffAttrs[] = 'free_throw_accuracy';

        $storePosBuffList = M('User_CardStore')->getPosBuffList($lineupType, $this->uid);
        if (!empty($storePosBuffList)){
            foreach ($storePosBuffList as $targetPos => $buffRow){
                foreach ($buffRow as $buffId => $buffNum){
                    $staticBuffInfo = Static_Data::getBuffInfo($buffId);

                    foreach ($buffAttrs as $field) {
                        if(!empty($staticBuffInfo[$field])) {
                            if (empty($storeBuffRes[$targetPos][$field])){
                                $storeBuffRes[$targetPos][$field] = $staticBuffInfo[$field] * $buffNum;
                            }else{
                                $storeBuffRes[$targetPos][$field] += $staticBuffInfo[$field] * $buffNum;
                            }
                        }
                    }
                }
            }
        }

        $uniformBuffRes = [];
        $uniformPosBuffList = [];
        M('User_Uniform')->getUniformPosBuffList($lineupType, $this->uid, $uniformPosBuffList);
        if (!empty($uniformPosBuffList)){
            foreach ($uniformPosBuffList as $targetPos => $buffRow){
                foreach ($buffRow as $buffId => $buffNum){
                    $staticBuffInfo = Static_Data::getBuffInfo($buffId);

                    foreach ($buffAttrs as $field) {
                        if(!empty($staticBuffInfo[$field])) {
                            if (empty($uniformBuffRes[$targetPos][$field])){
                                $uniformBuffRes[$targetPos][$field] = $staticBuffInfo[$field] * $buffNum;
                            }else{
                                $uniformBuffRes[$targetPos][$field] += $staticBuffInfo[$field] * $buffNum;
                            }
                        }
                    }
                }
            }
        }

        return array('store' => $storeBuffRes, 'uniform' => $uniformBuffRes);
    }

    /*
     * 获取可创角状态
     */
    public function getRegStatus($thirdUser){
        $status = 1;//开启
        $functionsRow = Static_Data::getFunctionInfo(Model_User_Function::SWITCH_REG_STATUS);

        if(empty($functionsRow)){
            return $status;
        }
        if($functionsRow['state'] == 0){//全关
            return 0;
        }
        if(!empty($functionsRow['extra'])){
            $config = json_decode($functionsRow['extra'], true);
            if(!empty($config)){
                foreach ($config as $channels => $value){
                    $subChannel = '';
                    if(strpos($channels , ':') !== false){
                        list($channel, $subChannel) = explode(':', $channels);
                    }else{
                        $channel = $channels;
                    }
                    if(empty($subChannel)){//没有子，直接主
                        if($thirdUser['tz_channel'] == $channel){
                            return $value;
                        }
                    }else{//有子有主
                        if($thirdUser['tz_channel'] == $channel && $thirdUser['platform_params']['sub_channel_cn'] == $subChannel){
                            return $value;
                        }
                    }
                }
            }
        }
        return $status;
    }

    public function getPlayerInfoById($playerId=0, array $fields=[]){
        $playerInfo = Redis('Player')->getPlayerById($playerId, $fields);
        return $playerInfo;
    }

}