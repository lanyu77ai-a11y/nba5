<?php
/**
 * @Notes:个人中心
 * @Interface Model_User_Home
 * @author: Lvzhaoxing
 * @Time: 2023/5/29   20:27
 */
class Model_User_Home extends Model_User_Base {
    /**
     * 公告类型
     */
    const TYPE_GAME_NOTICE = 1; //游戏公告(内)
    const TYPE_ACTIVITY_NOTICE = 2; //活动公告
    const TYPE_LOGIN_NOTICE = 3; //登录公告(外)

    //开关
    const SWITCH_LIST = [
        'bg_music' => Model_User_Function::SWITCH_BG_MUSIC,
        'draw_animation' => Model_User_Function::SWITCH_DRAW_ANIMATION,
        'game_music' => Model_User_Function::SWITCH_GAME_MUSIC,
        'live_match' => Model_User_Function::SWITCH_LIVE_MATCH,
    ];

    //推广场景类型
    const AD_TYPE = [
        1 => 2,//零境-抖音-保卫战 => 抖音类型
        2 => 2,//零境-抖音-征程挂机 => 抖音类型
        3 => 2,//零境-抖音-模拟赛 => 抖音类型
    ];

    /**
     * [index 主页]
     * @return string[]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/6/5   16:56
     */
    public function index(){
        //改名消耗
        $params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CHANGE_NAME_COST_NUM, true);
        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, ['change_name_times']);
        $cost = isset($params['source_num'][$playerExtraInfo['change_name_times']]) ? $params['source_num'][$playerExtraInfo['change_name_times']] : end($params['source_num']);
        $changeNameCost = ['source_type'=>$params['source_type'], 'cost_num'=>$cost];
        //称号
        $titleList = M('User_Title')->getTitleBattleList($this->uid)['position'];

        //绑定手机号开关(1=弹，弱绑定，2:弹，强绑定 0：关闭) extra
        //段位
        $seasonLevel = M('User_Season')->getLevel($this->uid);
        $seasonInfo = Static_Data::getSeasonLevelInfo($seasonLevel);
        //获取个人中心首页荣誉
        $honorInfo = M('User_Honor')->getHonorHome();

        //获取玩家成就等级列表
        $achievementList = M("User_Achievement")->getPlayerLevelList();

        return array(
            'season' => $seasonInfo,
            'change_name_cost' => $changeNameCost,
            'honor_info'       => $honorInfo,
            'achievement_list' => $achievementList,
            'title_list' => $titleList,
        );
    }

    /**
     * [getBindMobileReward 绑定手机号要发放的奖励]
     * @return array
     * @Author: Lvzhaoxing
     * @Time: 2023/9/7   11:59
     */
    public function getBindMobileReward(){
        //绑定奖励
        $bindMobileReward = $this->bindMobileReward();
        return $bindMobileReward;
    }

    /**
     * [index 绑定手机号显示的奖励]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/29   20:28
     */
    private function bindMobileReward(){
        $paramInfo = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BIND_MOBILE, true);
        $messageId = $paramInfo['message_id']??0;
        $messageRow = Static_Data::getMessageById($messageId);
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($messageRow['reward_detail_id']);
        return tt_get_view_rewards($rewardDetailInfo['awards']);
    }


    /**
     * 更新用户昵称
     * @param $playerName
     * @return array|int
     * @throws Exception
     */
    public function updatePlayerName($playerName){
        $this->addLock();
        $player = Redis('Player')->getPlayerById($this->uid, ['player_name']);
        if($player['player_name'] == $playerName) {
            E(Constant_Status::PLAYER_NAME_SAME);
        }
        $this->checkPlayerName($playerName);

        $costInfo = $this->getUpdatePlayerNameCost();
        $exchange = array();
        tt_cost_to_exchange([[$costInfo['cost_type'], 0, $costInfo['cost_num']]], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        Redis('Player')->remPlayerName($this->serverId, $player['player_name']);
        Redis('Player')->addPlayerName($this->serverId, $playerName, $this->uid);
        Redis('Player')->save($this->uid, ['player_name' => $playerName]);
        Redis('PlayerExtra')->hIncrPlayerExtra($this->uid, ['change_name_times' => 1], $this->playerExpireTime);
        //更新玩家跨服信息
        M("User_Nation")->updateCenetrPlayerInfo(array('player_name' => $playerName));
        return [
            'exchange' => $exchangeResult,
        ];
    }

    /**
     * @param $playerName
     * @return void
     * @throws Exception
     */
    public function checkPlayerName($playerName) {
        if(mb_strlen($playerName) > 8 || mb_strlen($playerName) < 1){
            E(Constant_Status::PLAYER_NAME_LENGTH);
        }

        //仅支持 中文英文数字-
        if(!tt_preg_player_name($playerName)){
            E(Constant_Status::PLAYER_NAME_LENGTH);
        }
        $this->checkMaskWord($playerName);
        if(Redis('Player')->getPlayerIdByName($this->serverId, $playerName)) {
            E(Constant_Status::PLAYER_NAME_UNIQUE);
        }
    }

    /**
     * [updateSwitchConfig 设置开关]
     * @param $typeName
     * @Author: Lvzhaoxing
     * @Time: 2023/5/31   16:00
     */
    public function updateSwitchConfig($typeName, $status){
        if(!isset(self::SWITCH_LIST[$typeName])) {
            E(Constant_Status::PARAM_ERROR);
        }

        if(!M('User_Function')->isOpen(self::SWITCH_LIST[$typeName])) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        Redis('PlayerExtra')->savePlayerExtra($this->uid, [$typeName => $status], $this->playerExpireTime);
        return [$typeName=>$status];
    }

    /**
     * [getRollMessage 概率公示]
     * @param $pageCount
     * @param $lastId
     * @return array
     * @Author: Lvzhaoxing
     * @Time: 2023/5/31   20:59
     */
    public function getRollMessage($pageCount, $lastId){
        $result = array("list" => array(), "have_next" => 0, "last_id" => 0);
        $list = Static_Data::getRollMessageList();
        $haveCount = 0; // 返回数据数量
        if(!empty($lastId)) {
            $search = array_search($lastId, array_column($list, 'id'));
            if($search !== false) {
                $list = array_slice($list, $search + 1);
            }
        }
        foreach ($list as $info) {
            if ($haveCount >= $pageCount) {
                $result["have_next"] = 1;
                break;
            }
            $result["list"][] = $info;
            $result["last_id"] = $info["id"];
            ++$haveCount;
        }
        return $result;
    }

    /**
     * 屏蔽字检测
     * @param $word
     * @throws Exception
     */
    public function checkMaskWord($word) {
        $player = Redis('Player')->getPlayerById($this->uid, ['channel', 'user_id']);
        $result = $this->checkWordForPlatform($word, $player);
        if(!isset($result['status']) || $result['status'] < 0){
            E(Constant_Status::PLATFORM_PARAM_ILLEGAL, $result['message'] ?? '');
        }

        if(!empty($result['result']['is_mask_word'])) {
            E(Constant_Status::FORBIDDEN_CHARACTER);
        }
    }

    /**
     * 屏蔽字检查
     * @param $word
     * @param $player
     * @return mixed
     */
    public function checkWordForPlatform($word, $player) {
        $platformConfig = C('APP_INFO');
        $data = array(
            'game_id' => $platformConfig['game_id'],
            'channel' => $player['channel'],
            'word' => $word,
            'server_id' => $platformConfig['server_id'],
            'timestamp' => tt_time(),
            'uid'=> $player['user_id']
        );
        $data['sign'] = M('Common_Sign', $platformConfig['api']['private_key'])->getSign($data);
        $result = tt_send_post($platformConfig['api']['domain'].'/Platform/checkMaskWord', $data);
        $result = json_decode($result , true);

        return $result;
    }

    /**
     * 获取改名消耗宝玉数量
     * @return mixed|string
     */
    private function getUpdatePlayerNameCost() {
        $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, ['change_name_times']);
        $changeTimes = (int)$playerExtra['change_name_times'];
        $costs = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CHANGE_NAME_COST_NUM, true);
        if(empty($costs) || empty($costs['source_type']) || empty($costs['source_num']) || !is_array($costs['source_num'])){
            E(Constant_Status::PARAM_ERROR);
        }
        if(isset($costs['source_num'][$changeTimes])) {
            $cost = $costs['source_num'][$changeTimes];
        } else {
            $cost = end($costs['source_num']);
        }
        return ['cost_type'=>$costs['source_type'], 'cost_num'=>$cost];
    }


    /**
     * @desc 获取登录公告
     * @param $type
     * @return array
     * @throws Exception
     */
    public function getLoginNotice($type, $isShow = 0){
        //版本公告
        $noticeList = [];
        $noticeLoginList = Static_Data::getNoticeLoginList($this->serverId);
        $day = date('Ymd');
        $nowTime = tt_time();
        $redis = Redis('NoticeLogin');
        foreach ($noticeLoginList as $notice){
            if($notice['type'] != $type){
                continue;
            }

            //渠道限制
            if(!M('User_Player')->getLimitChannel($notice, Constant_Param::SERVER_RELATION_LOGIN_NOTICE_TYPE)){
                continue;
            }

            //每日只弹一次
            $playerNoticeLoginInfo = $redis->getPlayerNoticeLoginInfo($this->uid, $notice['id'], $day);
            //今日未显示
            if (empty($playerNoticeLoginInfo['show_time'])){
                $redis->setPlayerNoticeLoginInfo($this->uid, $notice['id'], $day, array('show_time' => $nowTime), 86400);
            }
            //前端调接口公告一直显示
            if(empty($isShow)) {
                if(empty($playerNoticeLoginInfo['show_time'])) {
                    $noticeList[] = $notice;
                }
            } else {
                $noticeList[] = $notice;
            }
        }
        return $noticeList;
    }

    /**
     * 非法图片检测
     * @param $word
     * @throws Exception
     */
    public function checkMaskImage($imageUrl) {
        $player = Redis('Player')->getPlayerById($this->uid, ['channel', 'user_id']);
        if($player['channel'] == 'linking'){
            $platformConfig = C('APP_INFO');
            $data = array(
                'game_id' => $platformConfig['game_id'],
                'channel' => $player['channel'],
                'media_url' => $imageUrl,
                'server_id' => $platformConfig['server_id'],
                'timestamp' => tt_time(),
                'uid'=> $player['user_id']
            );
            $data['sign'] = M('Common_Sign', $platformConfig['api']['private_key'])->getSign($data);
            $result = tt_send_post($platformConfig['api']['domain'].'/Platform/checkMaskImage', $data);
            $result = json_decode($result , true);
            if(!isset($result['status']) || $result['status'] < 0){
                E(Constant_Status::PLATFORM_PARAM_ILLEGAL, $result['message'] ?? '');
            }
            if(!empty($result['result'])) {
                $traceId = $result['result'];
                //保存
                $saveValue = array(
                    'player_id'=>$this->uid,
                    'image_url'=>$imageUrl,
                );
                Redis('Player')->addMediaTraceList($traceId, $saveValue);
            }
        }
    }

    /**
     * 微信小程序异步通知玩家头像是否合法
     * @param $notifyData
     * @return bool
     */
    public function notifyMediaCheckByTraceId($notifyData){
        if(empty($notifyData['trace_id'])){
            return "success";
        }
        if(!isset($notifyData['errcode']) || !isset($notifyData['errmsg']) ){
            return "success";
        }
        $isPass = 0;
        if($notifyData['errcode'] == 0 && $notifyData['errmsg'] == "ok" && $notifyData['result']['suggest'] == "pass"){
            $isPass = 1;
        }
        $traceInfo = Redis('Player')->getMediaByTraceId($notifyData['trace_id']);
        if(!$isPass){
            if(!empty($traceInfo['player_id']) && !empty($traceInfo['image_url'])){
                $player = Redis('Player')->getPlayerById($traceInfo['player_id'], ['image']);
                //非法头像， 更新玩家头像为空头像
                if($player['image'] == $traceInfo['image_url']){
                    Redis('Player')->save($traceInfo['player_id'], array('image' => ""));
                    Redis()->commitMulti();
                }
            }
            $today = date("Ymd");
            Redis('Player')->addMediaTraceErrorList($notifyData['trace_id'], $today, $traceInfo);
        }else{
            //删除成功验证的key
            Redis('Player')->delMediaTraceList($notifyData['trace_id']);
        }
        return "success";
    }

    /**
     * 渠道玩家数据上报
     * @param $player
     * @param $dataType
     * @param $reportInfo
     * @return mixed|string
     */
    public function reportChannel($player, $dataType, $reportInfo) {
        $platformConfig = C('APP_INFO');
        $data = array(
            'game_id' => $platformConfig['game_id'],
            'channel' => $player['channel'],
            'data_type' => $dataType,
            //天众平台uid
            'uid'=> $player['user_id'],
            'ip'=> tt_get_ip(),
            'report'=>$reportInfo,
        );
        $data['sign'] = M('Common_Sign', $platformConfig['api']['private_key'])->getSign($data);
        $result = tt_send_post($platformConfig['api']['domain'].'/Platform/channelReport', $data);
        $result = json_decode($result , true);
        return $result;
    }

    /**
     * 支付宝小游戏用户行为上报
     *  征程单日每挑战5次：     mzlyx_game_stage_every_5
     *  巅峰之路单日每挑战10次：mzlyx_game_tower_every_10
     *  个人BOSS单日每挑战2次：mzlyx_game_personalboss_every_2
     * @param $playerId
     * @param $module
     * @param $addTimes
     * @return array|bool|mixed|string
     */
    public function alipayGameActionSubmit($playerId, $module, $addTimes){
        $player = Redis('Player')->getPlayerById($playerId, ['user_code', 'channel', 'third_uid','user_id']);
        if($player['channel'] != 'alipaygame'){
            return false;
        }
        $today = date("Ymd");
        $lastTimes = Redis("PlayerExtra")->getPlayerModuleActionSubmit($playerId, $today, array($module, $module."_submit"));
        list($gameName, $game, $moduleName, $every, $everyTimes) = explode("_", $module);
        $newTimes = !empty($lastTimes[$module])?$lastTimes[$module]+$addTimes:$addTimes;
        $lastSubmitTimes = !empty($lastTimes[$module."_submit"])?$lastTimes[$module."_submit"]:0;
        $newSubmitTimes = (int)($newTimes / $everyTimes);
        $result = array();
        $updateArr = array(
            //次数
            $module =>$newTimes,
        );
        if($newSubmitTimes > $lastSubmitTimes){
            $platformConfig = C('APP_INFO');
            $data = array(
                'game_id' => $platformConfig['game_id'],
                'channel' => $player['channel'],
                'data_type' => $module,
                //天众平台uid
                'uid'=> $player['user_id'],
            );
            $data['sign'] = M('Common_Sign', $platformConfig['api']['private_key'])->getSign($data);
            try{
                $result = tt_send_post($platformConfig['api']['domain'].'/Platform/channelReport', $data);
                $result = json_decode($result , true);
                if(!isset($result['status']) || $result['status'] < 0){
                    return false;
                }

                if(!empty($result['result'])) {
                    $postData = $result['result'];
                    unset($postData['alipay_user_id'],$postData['action_code'],$postData['responseCode']);
                    //返回值
                    $updateArr[$module."_response"] = json_encode($postData);
                    //成功提交次数 总数/单次
                    if(!empty($postData['response']) && $postData['response'] == 10000){
                        $updateArr[$module."_submit"] = $newSubmitTimes;
                    }
                }
                //保存
                Redis("PlayerExtra")->setPlayerModuleActionSubmit($playerId, $today, $updateArr);
            }catch (Exception $e) {
                return false;
            }
        }else{
            //保存
            Redis("PlayerExtra")->setPlayerModuleActionSubmit($playerId, $today, $updateArr);
        }
        return $result;
    }

    /**
     * 游戏登录公告(为平台服务)
     * @param $serverId
     * @return array[]
     * @throws Exception
     */
    public function getNoticeForApi($serverId) {
        $list = [];
        $realServerId = $serverId;
        $serverInfo = Static_Data::getServerInfo($serverId);
        //被合服区，找到最新服务器id
        if($serverInfo['toid'] && $serverInfo['state'] == 2){
            $lastServer = Static_Data::getLatestServerByOldId($serverId);
            if(!empty($lastServer['id'])){
                $realServerId = $lastServer['id'];
            }
        }
        $noticeList = Static_Data::getNoticeLoginList($realServerId);
        foreach ($noticeList as $notice){
            if($notice['type'] != self::TYPE_LOGIN_NOTICE){
                continue;
            }

            $list[] = $notice;
        }
        return [
            'list' => $list
        ];
    }

    /**
     * [getDrapBase 获取宝箱]
     * @param $dropId
     * @Author: Lvzhaoxing
     * @Time: 2024/11/12   18:13
     */
    public function getDropBase($dropId){
        $result = [];
        $dropRow = Static_Data::getDropInfo($dropId);
        if(!empty($dropRow)){
            $dropBaseList = Static_Data::getDropBases($dropId);
            $result = $dropBaseList;
        }
        return $result;
    }

    /**
     * 申请注销账号
     * @param $name
     * @param $idCardNum
     * @return array
     * @throws Exception
     */
    public function applyLogoff($name, $idCardNum){
        if(empty($name) || empty($idCardNum)){
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        $player = Redis('Player')->getPlayerById($this->uid, ['user_code', 'channel', 'third_uid', 'user_id']);
        $userId = $player['user_id'];
        $lastApplyId = Redis('Player')->getUserApplyLogoffId($userId);
        //注销账号已申请
        if(!empty($lastApplyId)){
            E(Constant_Status::APPLY_LOGOFF_EXISTS);
        }
        $param = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_LOGOFF, true);
        if(!isset($param['days'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        //加锁
        $lockKey = tt_create_rkey(array('LOCK:APPLY_LOGOFF_ACCOUNT', $this->uid));
        $lockRes = $this->addLock($lockKey, 30, false);
        if(empty($lockRes)){
            E(Constant_Status::PLAYER_LOCKED);
        }
        $birthday = $this->tzptLogOffCheck($player, $name, $idCardNum);
        if(empty($birthday)){
            E(Constant_Status::TZPT_CHECK_IDCARD_ERROR);
        }
        $logoffUids = array();
        $newApplyId = Redis('Player')->getNewApplyLogoffId();
        $newApplyInfo = array(
            'id'               =>$newApplyId,
            'user_id'          =>$userId,
            'apply_player_id'  =>$this->uid,
            'birthday'         =>$birthday,
            'apply_time'       =>$nowTime,
            //执行注销账号时间
            'logoff_time'      =>0,
            'logoff_player_ids'=>json_encode($logoffUids),
            //0=已申请  1=已成功注销  2=玩家再次登录游戏导致申请失效
            'state'            =>0,
            'cancel_time'      =>0,
            'apply_ip'         =>tt_get_ip(),
        );
        //新的申请信息++
        Redis('Player')->setUserApplyLogoff($newApplyId, $newApplyInfo, 86400 * 30);
        Redis('Player')->addApplyLogoffList($userId, $newApplyId);

        //把该用户关联的所有玩家踢下线
        $userPlayerIds = Redis('Player')->getPlayerList($userId, true);
        foreach ($userPlayerIds as $userPlayerId){
            $userPlayer = Redis('Player')->getPlayerById($userPlayerId, ['user_code']);
            Redis('Player')->setUserCodeInfo($userPlayer['user_code'], array('token'=>""));
        }

        $applyDayTime = strtotime(date("Ymd", $nowTime));
        //第二天0点开始生效
        $applyStartTime = $applyDayTime + 86400;
        //注销开始时间
        $applyExecTime = $applyStartTime + $param['days'] * 86400;
        $result = array(
            'id'=>$newApplyId,
            'logoff_time'=>$applyExecTime,
        );
        return $result;
    }

    /**
     * 用户重新登录游戏 || 注册游戏账号 ，取消申请注销账号申请
     * @throws Exception
     */
    public function cancelLogoffApply($userId){
        $lastApplyId = Redis('Player')->getUserApplyLogoffId($userId);
        if(empty($lastApplyId)){
           return false;
        }
        $applyInfo = Redis('Player')->getUserApplyLogoff($lastApplyId);
        //不存在 || 已经取消 || 已注销
        if(empty($applyInfo['apply_time']) || !empty($applyInfo['cancel_time']) || !empty($applyInfo['logoff_time'])){
            Redis('Player')->remApplyLogoffList($userId);
            return false;
        }
        //重新登录就： 取消注销账号的申请
        $nowTime = tt_time();
        $applyZeroTime = strtotime(date("Ymd", $applyInfo['apply_time']));
        $cancelStartTime = $applyZeroTime + 86400;
        //取消申请
        $updateArr = array(
            'cancel_time'=>$nowTime,
            'state'=>2,
        );
        Redis('Player')->setUserApplyLogoff($lastApplyId, $updateArr, 3600);
        Redis('Player')->remApplyLogoffList($userId);
        return $lastApplyId;
    }

    /**
     * 天众平台检查玩家实名认证身份证号码
     * @param $player
     * @param $name
     * @param $idCardNum
     * @return bool
     */
    public function tzptLogOffCheck($player, $name, $idCardNum){
        $platformConfig = C('APP_INFO');
        $data = array(
            'game_id' => $platformConfig['game_id'],
            'name' => $name,
            'id_card_num' => $idCardNum,
            //天众平台uid
            'uid'=> $player['user_id'],
        );
        $data['sign'] = M('Common_Sign', $platformConfig['api']['private_key'])->getSign($data);
        try{
            $result = tt_send_post($platformConfig['api']['domain'].'/Platform/logoffCheckIdCard', $data);
            $result = json_decode($result , true);
            if(!isset($result['status']) || $result['status'] < 0){
                E(Constant_Status::TZPT_EXCEPTION);
            }
            if(!empty($result['result'])) {
                $restData = $result['result'];
                //实名认证结果查询中，请稍后重试
                if(empty($restData['birthday'])){
                    E(Constant_Status::TZPT_CHECK_IDCARD_WAITING);
                }
                return $restData['birthday'];
            }
        }catch (Exception $e) {
            //实名认证错误，请稍后重试
            return false;
        }
        return false;
    }

    /**
     * 系统处理玩家注销账号申请
     * @return bool
     * @throws Exception
     */
    public function cronDealApplyLogoff(){
        $param = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_LOGOFF, true);
        if(!isset($param['days'])){
            return false;
        }
        $today = date("Ymd");
        $lockKey = tt_create_rkey(array('CRON_DEAL_APPLY_LOGOFF_LOCK', $today));
        $lockRes = $this->addLock($lockKey,  86400 * 2 , false);
        if(!$lockRes){
            return false;
        }
        $nowTime = tt_time();
        $applyList = Redis('Player')->getApplyLogoffList();
        if($applyList){
            foreach ($applyList as $userId =>$applyId){
                Redis()->clear();
                $applyInfo = Redis('Player')->getUserApplyLogoff($applyId);
                //不存在 || 已经取消 || 已成功注销
                if(empty($applyInfo['apply_time']) || !empty($applyInfo['cancel_time']) || !empty($applyInfo['logoff_time'])){
                    continue;
                }
                //0=已申请  1=已成功注销  2=玩家再次登录游戏导致申请失效
                if(!isset($applyInfo['state']) || $applyInfo['state'] != 0){
                    continue;
                }
                if(empty($applyInfo['user_id']) || $applyInfo['user_id'] != $userId){
                    continue;
                }
                $applyDayTime = strtotime(date("Ymd", $applyInfo['apply_time']));
                //第二天0点开始生效
                $applyStartTime = $applyDayTime + 86400;
                //注销开始时间
                $applyExecTime = $applyStartTime + $param['days'] * 86400;
                if($nowTime < $applyExecTime){
                    continue;
                }
                $playerIds = Redis('Player')->getPlayerList($applyInfo['user_id'], true);
                if(empty($playerIds)){
                    continue;
                }
                $isAble = 1;
                foreach ($playerIds as $checkPlayerId){
                    $checkPlayer = Redis('Player')->getPlayerById($checkPlayerId, ['login_time', 'online_time', 'cancel_time']);
                    //玩家再次登录游戏账号，取消注销
                    if($checkPlayer['login_time'] > $applyInfo['apply_time'] || $checkPlayer['online_time'] > $applyInfo['apply_time']){
                        $isAble = 0;
                        break;
                    }
                }

                if(!$isAble){
                    //取消申请
                    $updateArr = array(
                        'cancel_time'=>$nowTime,
                        'state'=>2,
                    );
                    Redis('Player')->setUserApplyLogoff($applyId, $updateArr, 3600);
                    Redis('Player')->remApplyLogoffList($userId);
                    Redis()->commitMulti();
                }else{
                    //清除玩家平台实名认证信息
                    $isLogOff = $this->tzptGameLogOff($applyInfo['user_id']);
                    if(empty($isLogOff)){
                        continue;
                    }
                    //执行注销
                    foreach ($playerIds as $cancelPlayerId){
                        Redis('Player')->remPlayerList($applyInfo['user_id'], $cancelPlayerId);
                        $cancelPlayer = Redis('Player')->getPlayerById($checkPlayerId, ['server_id', 'login_time', 'online_time', 'cancel_time','player_name','user_code']);
                        $origPlayerName = '网友'.$cancelPlayer['user_code'];
                        $updatePlayer = array(
                            'cancel_time' => $nowTime,
                            //头像为空
                            'image'       =>'',
                        );
                        //玩家昵称回归初始昵称
                        if($cancelPlayer['player_name'] != $origPlayerName){
                            Redis('Player')->remPlayerName($cancelPlayer['server_id'], $cancelPlayer['player_name']);
                            Redis('Player')->addPlayerName($cancelPlayer['server_id'], $origPlayerName, $cancelPlayerId);
                            $updatePlayer['player_name'] = $origPlayerName;
                        }
                        Redis('Player')->save($cancelPlayerId, $updatePlayer);
                    }
                    //申请完成
                    $updateArr = array(
                        //执行注销账号时间
                        'logoff_time'=>$nowTime,
                        'logoff_player_ids'=>json_encode($playerIds),
                        //0=已申请  1=已成功注销  2=玩家再次登录游戏导致申请失效
                        'state'=>1,
                    );
                    Redis('Player')->setUserApplyLogoff($applyId, $updateArr, 3600);
                    Redis('Player')->remApplyLogoffList($userId);
                    Redis()->commitMulti();
                }
            }
        }
        return true;
    }

    /**
     * 天众平台注销游戏玩家的实名认证信息
     * @param $userId
     * @return bool
     */
    public function tzptGameLogOff($userId){
        $platformConfig = C('APP_INFO');
        $data = array(
            'game_id' => $platformConfig['game_id'],
            'uid'=> $userId,
        );
        $data['sign'] = M('Common_Sign', $platformConfig['api']['private_key'])->getSign($data);
        try{
            $result = tt_send_post($platformConfig['api']['domain'].'/Platform/logoffGameUser', $data);
            $result = json_decode($result , true);
            if(!isset($result['status']) || $result['status'] != 0){
                return false;
            }
            return true;
        }catch (Exception $e) {
            //实名认证错误，请稍后重试
            return false;
        }
        return false;
    }
    /*
     * 领取订阅奖励-零境-抖音
     */
    public function receiveSubscription($id){
        $this->addLock();

        $subscriptionRow = Static_Data::getSubscriptionInfo($id);
        if(empty($subscriptionRow['state'])){
            E(Constant_Status::PARAM_ERROR);
        }
        //获取玩家是否订阅
        $playerSubscription = Redis('Player')->getPlayerSubscription($this->uid, $id);
        if(empty($playerSubscription['state'])){//没有订阅
            E(Constant_Status::PARAM_ERROR);
        }
        if(!empty($playerSubscription['is_reward'])){//已领取奖励
            E(Constant_Status::PARAM_ERROR);
        }
        $exchange = [];
        if(!empty($subscriptionRow['reward_detail_id'])){
            Redis('Player')->setPlayerSubscription($this->uid, $id, ['is_reward'=>1], $this->playerExpireTime);
            $rewardRow = Static_Data::getRewardDetailInfo($subscriptionRow['reward_detail_id']);
            tt_reward_to_exchange($rewardRow['awards'], $exchange);
            $exchange = M('User_Player')->exchange($exchange);
        }
        return [
            'exchange' => $exchange
        ];
    }

    /*
     * 获取场景列表
     */
    public function getSceneList($params, $sign){
        $result = [
            'err_no'=>500,
            'err_msg'=>'参数错误',
            'data'=>[]
        ];
        ksort($params);
        $kv_list = [];
        foreach ($params as $key => $value) {
            $kv_list[] = "$key=$value";
        }
        $body_str = '';
        $url_params = implode("&", $kv_list);
        $list = [];
        $newSign = '';
        $secret = '';
        foreach (self::AD_TYPE as $idx => $adType){
            $sceneList = Static_Data::getAdSceneList($idx);
            if(empty($sceneList)) {//没有场景或取消
                continue;
            }
            $current = current($sceneList);
            if(empty($current) || $current['appid'] != $params['appid']){
                $result['err_no'] = 501;
                break;
            }
            foreach ($sceneList as $sceneRow){
                if(empty($sceneRow['state'])){
                    continue;
                }
                $raw_data = $url_params . $body_str . $sceneRow['secret'];
                $md5_result = md5($raw_data, true);
                $baseSign = base64_encode($md5_result);
                if($baseSign != $sign){
                    $result['err_msg'] = '签名错误';
                    $result['err_no'] = 502;
                    $list = [];
                    break 2;
                }
                $secret = $sceneRow['secret'];
                $list[] = [
                    'scene_type'=>$sceneRow['scene_type'],//推广特定场景类型
                    'scene_id' => $sceneRow['scene_id'],//场景id
                    'intro' => $sceneRow['intro'],//介绍，100个子以内
                    'type' => $sceneRow['type'],//广告类型
                ];
            }
        }
        if(!empty($list)){//存在场景，则获取当前用户
            $openId = $params['openid'];
            $playerId = Redis('Player')->getLinkingDouyinOpenid($openId);
            if(empty($playerId)){//没有
                $result['err_msg'] = '用户不存在';
                return ['',$result];
            }
            $playerInfo = Redis('Player')->getPlayerById($playerId);

            if(empty($playerInfo)){
                $result['err_msg'] = '用户不存在';
                return ['',$result];
            }
            $result['err_msg'] = '未定义的类型';
            M('User_Player')->setPlayerId($playerId);
            $adTypes = array_keys(self::AD_TYPE);
            foreach ($list as $sceneRow){
                if($sceneRow['type'] == $adTypes[0]){//保卫战体力活动,同类型活动只要有1个达成条件即可
                    //获取体力是否满了
                    $isFull = M('User_ActivityTeamDefense')->powerIsFull();
                    if($isFull){
                        $result['err_no'] = 0;
                        $result['err_msg'] = '';
                        $result['data']['scenes'][] = [
                            'scene'=>$sceneRow['scene_type'],//推广特定场景类型
                            'content_ids' => [$sceneRow['scene_id']],//场景id
                            'extra' => $sceneRow['intro'],//介绍，100个子以内
                        ];
                    }
                }else if($sceneRow['type'] == $adTypes[1]){//征程挂机奖励
                    $playerHookInfo = M('User_Stage')->getLoginData();
                    $result['err_msg'] = '不满足挂机达成条件';
                    if(!empty($playerHookInfo['is_on_hook_hour'])){//挂机1小时
                        $result['err_no'] = 0;
                        $result['err_msg'] = '';
                        $result['data']['scenes'][] = [
                            'scene'=>$sceneRow['scene_type'],//推广特定场景类型
                            'content_ids' => [$sceneRow['scene_id']],//场景id
                            'extra' => $sceneRow['intro'],//介绍，100个子以内
                        ];
                    }
                }else if($sceneRow['type'] == $adTypes[2]) {//模拟战
                    $result['err_no'] = 0;
                    $result['err_msg'] = '';
                    $result['data']['scenes'][] = [
                        'scene'=>$sceneRow['scene_type'],//推广特定场景类型
                        'content_ids' => [$sceneRow['scene_id']],//场景id
                        'extra' => $sceneRow['intro'],//介绍，100个子以内
                    ];
                }
            }
        }

        if(!empty($result['data'])){
            $bodyStr = json_encode($result, JSON_UNESCAPED_UNICODE);
            $raw_data = $url_params . $bodyStr . $secret;
            $md5_result = md5($raw_data, true);
            $newSign = base64_encode($md5_result);

        }
        return [$newSign, $result];
    }

    /*
     * 切账号
     */
    private function isShowChangeAccount(){
        //渠道
        $functionsRow = Static_Data::getFunctionInfo(Model_User_Function::SWITCH_CHANGE_ACCOUNT);
        if(empty($functionsRow['extra']) || empty($functionsRow['state'])){
            return 0;
        }
        $extra = json_decode($functionsRow['extra'], true);
        if(empty($extra)){
            return 0;
        }

        $playerInfo = M('User_Player')->getPlayerInfo(['channel']);
        if(isset($extra[$playerInfo['channel']]) && $extra[$playerInfo['channel']] == 1){
            return 1;
        }

        return 0;
    }

    /*
     * 创建切账号的账号密码
     */
    public function showChangeAccount(){
        $isChange = $this->isShowChangeAccount();
        if(empty($isChange)){
            E(Constant_Status::PARAM_ERROR);
        }

        //是否存在切账号的数据，不存在则创建账号密码
        $playerInfo = M('User_Player')->getPlayerInfo(['user_id','channel']);
        if(empty($playerInfo['user_id'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        $channelList = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CHANGE_ACCOUNT, true);

        //获取平台切用户产生的唯一可修改的用户名
        $data = [
            'game_id' => C('APP_INFO.game_id'),
            'user_id' => $playerInfo['user_id'],
            'channel' => $playerInfo['channel'],
            'create_time' => tt_time()
        ];
        $data['sign'] = M('Common_Sign', C('APP_INFO.api.private_key'))->getSign($data);
        $result = tt_send_post(C('APP_INFO.api.domain').'/Platform/getChangeAccount', $data);
        $result = json_decode($result , true);
        if(!empty($result['status']) || empty($result['result'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $result = $result['result'];

        //账号更改次数
        $result['update_account_num'] = $channelList['update_account_num'];

        //奖励
        $rewardInfo = [];
        if(!empty($channelList['message_id'])){
            $messageRow = Static_Data::getMessageById($channelList['message_id']);
            $rewardRow = Static_Data::getRewardDetailInfo((int)$messageRow['reward_detail_id']);
            if(!empty($rewardRow['awards'])){
                $rewardInfo = tt_get_view_rewards($rewardRow['awards']);
            }
        }
        $result['reward_info'] = $rewardInfo;

        //渠道文字
        if(isset($channelList['intro'][$playerInfo['channel']])){
            $result['intro'] = $channelList['intro'][$playerInfo['channel']];
        }else{
            $result['intro'] = $channelList['intro']['dsty'];
        }
        //一次性查看红点
        Redis('Flag')->setPlayerFlagTime($this->uid, ['change_account_view_time' => tt_time()], $this->playerExpireTime);
        M('User_Flag')->triggerFlag($this->uid, 'changeAccount');
        return $result;
    }

    /*
     * 切账号一次性红点
     */
    public function queueUpdateChangeAccountFlag($data=[]){
        $flag = ['is_view'=>0];
        $isChange = $this->isShowChangeAccount();
        if(empty($isChange)){
            return ['change_account'=>$flag];
        }
        $flag = ['is_view'=>1];
        $playerFlagTime = Redis('Flag')->getPlayerFlagTime($this->uid, ['change_account_view_time']);
        if(!empty($playerFlagTime['change_account_view_time'])){
            $flag = ['is_view'=>0];
        }
        M('User_Flag')->setPlayerFlag(['change_account' => $flag]);

        Redis()->commitMulti();
        return ['change_account' => $flag];
    }

    /*
     * 更改切用户账号密码
     */
    public function updateShowChangeAccount($account, $pwd){
        $this->addLock();

        $isChange = $this->isShowChangeAccount();
        if(empty($isChange)){
            E(Constant_Status::PARAM_ERROR);
        }

        $channelList = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CHANGE_ACCOUNT, true);

        $playerInfo = M('User_Player')->getPlayerInfo(['user_id','channel']);
        if(empty($playerInfo['user_id'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        if(mb_strlen($account) > 20 || mb_strlen($account) < 6){
            E(Constant_Status::PLAYER_CHANGE_ACCOUNT_LENGTH);
        }
        $pattern ='/^[A-Za-z\d]{6,20}$/u';
        if(!tt_is_by_preg($pattern, $account)){
            E(Constant_Status::PLAYER_CHANGE_ACCOUNT_LENGTH);
        }

        $newPwd = trim($pwd);
        $newPwd = preg_replace('/\s+/', '', $newPwd);
        if(mb_strlen($pwd) != mb_strlen($newPwd)){
            E(Constant_Status::PLAYER_CHANGE_PWD_LENGTH);
        }
        $pwdPattern = '/^[A-Za-z\d]{6,12}$/u';
        if(!tt_is_by_preg($pwdPattern, $newPwd)){
            E(Constant_Status::PLAYER_CHANGE_PWD_LENGTH);
        }
        if(mb_strlen($pwd) > 12 || mb_strlen($pwd) < 6){
            E(Constant_Status::PLAYER_CHANGE_PWD_LENGTH);
        }

        $this->checkMaskWord($account);

        //更改密码及昵称
        $data = [
            'game_id' => C('APP_INFO.game_id'),
            'account' => $account,
            'pwd' => $pwd,
            'user_id' => $playerInfo['user_id'],//平台玩家id
            'create_time' => tt_time(),
            'update_num' => $channelList['update_account_num'],//最大修改次数
        ];
        $data['sign'] = M('Common_Sign', C('APP_INFO.api.private_key'))->getSign($data);
        $result = tt_send_post(C('APP_INFO.api.domain').'/Platform/updateChangeAccount', $data);
        $result = json_decode($result , true);

        if(!empty($result['status']) || empty($result['result'])){
            E($result['status'], $result['message']);
        }
        return $result['result'];
    }

    /*
     * 切用户 发放奖励
     */
    public function changeAccountRewardSend(){
        $isChange = $this->isShowChangeAccount();
        if(empty($isChange)){
            return false;
        }

        $data = array(
            'player_id'=>$this->uid,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $this->uid, 'sendChangeAccountReward', $data);
    }

    /*
     * 发放切用户奖励
     */
    public function queueSendChangeAccountReward(){
        $lockResult = $this->addLock(tt_create_rkey(['CHANGE_ACCOUNT', $this->uid]), 3600, false);
        if(!$lockResult) {
            return false;
        }

        $isChange = $this->isShowChangeAccount();
        if(empty($isChange)){
            return false;
        }

        $playerInfo = M('User_Player')->getPlayerInfo(['user_id','channel', 'create_time']);
        $channelList = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CHANGE_ACCOUNT, true);

        //更改密码及昵称
        $data = [
            'game_id' => C('APP_INFO.game_id'),
            'user_id' => $playerInfo['user_id'],
            'channel' => $playerInfo['channel'],
            'create_time' => tt_time()
        ];
        $data['sign'] = M('Common_Sign', C('APP_INFO.api.private_key'))->getSign($data);
        $result = tt_send_post(C('APP_INFO.api.domain').'/Platform/getChangeAccountBindInfo', $data);
        $result = json_decode($result , true);
        if(!empty($result['status']) || empty($result['result'])){
            return false;
        }
        if(empty($result['result']['bind_time'])){//没有绑定
            return false;
        }
        if($playerInfo['create_time'] > $result['result']['bind_time']) {//绑定时间比注册时间早
            return false;
        }

        //领取记录
        $playerChangeAccountInfo = Redis('Player')->getPlayerChangeAccount($this->uid, ['create_time']);
        if(!empty($playerChangeAccountInfo['create_time'])){
            return false;
        }
        $messageId = $channelList['message_id']??0;
        $messageRow = Static_Data::getMessageById($messageId);
        if(empty($messageRow)){
            return false;
        }
        $rewardRow = Static_Data::getRewardDetailInfo($messageRow['reward_detail_id']);
        if(empty($rewardRow)){
            return false;
        }

        //保存领记录
        Redis('Player')->savePlayerChangeAccount($this->uid, ['message_id'=>$messageId, 'create_time'=>tt_time()], $this->playerExpireTime);

        //发放邮件
        M('User_Message')->createPlayerMessage($messageRow, null, $messageRow['reward_detail_id']);
        Redis()->commitMulti();
        return true;
    }

    /*
     * 获取可支付状态(只适用于老nba2)
     */
    public function getPaymentStatus(){
        $status = 1;//开启
        return $status;
        $playerInfo = M('User_Player')->getPlayerInfo(['user_id', 'channel', 'sub_from']);

        //去平台验证是否是切用户玩家
        $data = [
            'game_id' => C('APP_INFO.game_id'),
            'user_id' => $playerInfo['user_id'],
            'channel' => $playerInfo['channel'],
            'create_time' => tt_time()
        ];
        $data['sign'] = M('Common_Sign', C('APP_INFO.api.private_key'))->getSign($data);
        $result = tt_send_post(C('APP_INFO.api.domain').'/Platform/getChangeAccountBindInfo', $data);
        $result = json_decode($result , true);
        $result = $result['result']??[];
        if(!empty($result['bind_time'])){
            return $status;
        }

        $functionsRow = Static_Data::getFunctionInfo(Model_User_Function::SWITCH_PAYMENT_STATUS);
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
                        if($playerInfo['channel'] == $channel){
                            return $value;
                        }
                    }else{//有子有主
                        if($playerInfo['channel'] == $channel && $playerInfo['sub_from'] == $subChannel){
                            return $value;
                        }
                    }
                }
            }
        }
        return $status;
    }
    /**
     * 微信小程序异步通知给玩家发送游戏礼包道具
     * @param $notifyData
     * @return string
     * @throws Exception
     */
    public function sendWxGameGift($userId, $openid, $createTime, $goodList, $giftType){
        $nowTime = tt_time();
        $today = date("Ymd");
        $playerIds = Redis('Player')->getPlayerList($userId);
        $playerList = array();
        foreach ($playerIds as $playerId) {
            $playerInfo = Redis('Player')->getPlayerById($playerId, ['id', 'online_time', 'openid', 'expire_time']);
            //玩家未过期
            if($playerInfo['openid'] == $openid && $playerInfo['expire_time'] > $nowTime) {
                $playerList[$playerId] = $playerInfo['online_time'];
            }
        }

        //零境微信游戏圈指定奖励id列表
        $ableRewardIds = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_LINKING_WX_GAME_GIFT_IDS, true);
        if(empty($ableRewardIds)){
            return "not able rewards";
        }
        $isRoleUse = 1;
        if(empty($playerList)){//没有游戏角色
            $isRoleUse = 0;
        }else{
            //找到最近登录的账号
            arsort($playerList);
            $playerIdList = array_keys($playerList);
            $sendPlayerId = current($playerIdList);
            if(empty($sendPlayerId)){
                return "no player";
            }
        }

        $receiveList = Redis('Player')->getLinkingWxUserGameGiftNum($today, $openid);
        $isDailyGift = Constant_GiftBagType::isDailyGift($giftType);
        $exchange = $traceArgs = array();
        $awards = [];
        foreach ($goodList as $goodId => $goodNum){
            //一个奖励一天只能领一次
            if($isDailyGift && !empty($receiveList[$goodId])){
                return "one gift a day";
            }
            //数量只能 =1
            if($goodNum != 1){
                return "num invalid";
            }
            //只能是指定的奖励id
            if(!in_array($goodId, $ableRewardIds)){
                return "not able reward";
            }
            $rewardDetail = Static_Data::getRewardDetailInfo($goodId);
            if(empty($rewardDetail) || !tt_is_int($goodNum)){
                return "invalid reward";
            }
            if($isRoleUse){
                foreach ($rewardDetail['awards'] as &$award){
                    $award[2] = $award[2] * $goodNum;
                }
                $awards = array_merge($awards, $rewardDetail["awards"]);
                //tt_reward_to_exchange($rewardDetail["awards"], $exchange, $goodNum);
            }

            if(count($traceArgs) < 5){
                $traceArgs[] = $goodId;
            }

            //仅日常礼包限制每日领取一次（按奖励id维度）
            if($isDailyGift){
                Redis('Player')->hincrLinkingWxUserGameGiftNum($today, $openid, $goodId, $goodNum);
            }
        }

        try {
            if($isRoleUse){
                $paramInfo = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_LINKING_WX_MESSAGE, true);
                if (!empty($paramInfo['message_id']) && !empty($awards)) {
                    $messageRow = Static_Data::getMessageById($paramInfo['message_id']);
                    M('User_Player')->setPlayerId($sendPlayerId);
                    M('User_Message')->createPlayerMessage($messageRow, null, 0, 0, $awards);
                    M('Common_Tracer')->trace(Model_Common_Tracer::LINKING_WX_GAME_GIFT_SEND, $sendPlayerId, $createTime, $userId, $traceArgs);
                }
            }
        } catch (Exception $e) {
            return "unknown error";
        }
        //add TraceLog
        return "success";
    }

    /*
     * 针对不通渠道的不同功能单元做不同处理
     */
    public function playerChannelSp($channelType){
        $playerInfo = Redis('Player')->getPlayerById($this->uid, ['channel', 'sub_from']);
        if(strpos($playerInfo['sub_from'], 'linking_douyin') !== false){
            $exchange = [];
            switch ($channelType){
                case 1://零境抖音，获客,发放模拟战斗奖励
                    $data =[ ];
                    $data['douyin_simulate_free_team'] = 1;//标记用户重新选择球队
                    $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, ['simulate_reward_time']);
                    if(empty($playerExtraInfo['simulate_reward_time'])){//发放奖励
                        $data['simulate_reward_time'] = tt_time();
                        $simulateTypeRow = Static_CrossData::getSimulateFightType(Model_User_Simulate::SIMULATE_TYPE[0]);
                        tt_reward_to_exchange([[100, $simulateTypeRow['cost_item_id'], 1]], $exchange);
                        M('User_Player')->exchange($exchange);
                    }
                    Redis('PlayerExtra')->savePlayerExtra($this->uid, $data, $this->playerExpireTime);
                    break;
            }
        }
    }
}