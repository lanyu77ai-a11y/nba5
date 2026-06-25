<?php
class Model_Redis_Player extends Model_Redis_Base {
    /**
     * code表
     * @var string
     */
    const TABLE_CODE = 'user_code';

    /**
     * server_user_code表
     */
    const TABLE_SERVER_USER_CODE = 'server_user_code';

    /**
     * 玩家表
     * @var string
     */
    const TABLE_PLAYER = 'player';

    /**
     * @var string
     */
    const TABLE_LOCK = 'PLAYER_LOCK';

    /**
     * 平台玩家列表
     */
    const TABLE_USER_PLAYER_LIST = 'user_player_list';

    /**
     * 在线玩家列表
     */
    const TABLE_ONLINE_PLAYER_LIST = 'online_player_list';

    /**
     * 玩家等级列表(有序集合)
     */
    const TABLE_PLAYER_LEVEL_LIST = 'player_level_list';

    /**
     * 设定用户延长过期数据
     */
    const PLAYERRELOADEX = 'player_reload_ex';

    /**
     * 昵称列表 player_name => id
     */
    const TABLE_PLAYER_NAME_LIST = 'player_name_list';

    /**
     * 玩家绑定手机号
     */
    const PLAYER_BIND_MOBILE = 'player_bind_mobile';

    /**
     * 玩家段位战力集合（排行）
     */
    const PLAYER_ABILITY_LIST_BY_LEVEL = 'player_ability_list_by_level';

    /**
     * 玩家段位战力集合（排行）
     */
    const PLAYER_ABILITY_LIST_BY_TEAM = 'player_ability_list_by_team';

   //玩家最后查看玩法时间(红点使用)
    const PLAYER_LAST_CHECK_TIME = 'player_module_last_check_time';

    /**
     * 玩家订阅信息
     */
    const PLAYER_SUBSCRIPTION = 'player_subscription';

    /**
     * 玩家订阅列表
     */
    const PLAYER_SUBSCRIPTION_LIST = 'player_subscription_list';

    /**
     * 玩家订阅已推送列表
     */
    const PLAYER_SUBSCRIPTION_SENT_LIST = 'player_subscription_sent_list';

    /**
     * 玩家订阅已推送列表
     */
    const PLAYER_SUBSCRIPTION_DOUYIN_SENT_LIST = 'player_subscription_douyin_sent_list';

    /**
     * 玩家头像待检测
     */
    const PLAYER_IMAGE_TRACE_LIST = 'player_image_trace_list';

    /**
     * 玩家头像不通过
     */
    const PLAYER_IMAGE_TRACE_ERROR_LIST = 'player_image_trace_error_list';

    //玩家展示信息缓存(从mysql拉取)
    const CACHE_SHOW_PLAYER_INFO_KEY  = 'cache_show_player_info';

    /**
     * 系统内部redis立即过期玩家列表
     */
    const SEER_RELOAD_PLAYER_LIST  =  "seer_reload_player_list";

    /**
     * 最后执行立即过期玩家id
     */
    const LAST_EXPIRE_PLAYER_ID  =  "last_expire_player_id";

    /**
     * 天众平台玩家表
     * @var string
     */
    const TABLE_TZPT_USER = 'tzpt_user';

    /**
     * 手机号对应天众平台玩家id
     * @var string
     */
    const MOBILE_BIND_TZPT_USER = 'mobile_bind_tzpt_user';

    /**
     * 天众平台玩家表
     * @var string
     */
    const LINKING_MOBILE_SMS_CODE = 'linking_mobile_sms_code';

    const SERVER_PLAYER_NUMBER_EXCEPT_NEW_KEY = 'server_player_number_except_new';//玩家数量(不包含新手)

    const TABLE_PLAYER_EXTERNAL = 'player_external';//外部玩家信息

    //手机号关联的玩家id列表
    const MOBILE_PLAYER_LIST = 'mobile_player_list';


    //申请注销账号列表
    const USER_APPLY_LOGOFF_LIST = 'user_apply_logoff_list';

    //用户申请注销账号详情
    const TABLE_USER_APPLY_LOGOFF = 'user_apply_logoff';

    //零境（跨服key）：注册上报数据，他们要改成同一个openid在不同的区只上报一次
    const CROSS_LINKING_UPLOAD_OPENID_LIST = 'cross:linking_upload_openid_list';

    const CROSS_LINKING_DOUYING_OPENID_LIST = 'cross:linking_douying_openid_list';
    const LINKING_WX_GIFT_USER_NUM = 'linking_wx_game_gift_user_day_num';
    const LINKING_WX_GIFT_ORDER_ID = 'linking_wx_game_gift_order_id';
    const LINKING_WX_OPENID_FIELD= 'openid';
    


    /**
     * 获取用户token
     * @param $userCode
     * @param array $fields
     * @return array
     */
    public function getUserCodeInfo($userCode, $fields = array()){
        $key = tt_create_rkey(array(self::TABLE_CODE, $userCode));
        return $this->getInfoByKey($key, $fields, true);
    }

    /**
     * 主库获取token(登录时调用)
     * @deprecated
     * @param $serverId
     * @param $userCode
     * @return array|bool|int|string
     */
    public function getServerUserCodeByMaster($serverId, $userCode){
        $key = tt_create_rkey(array(self::TABLE_SERVER_USER_CODE, $serverId, $userCode));
        return $this->solidRedis->hGetAll($key, true);
    }

    /**
     * @deprecated
     * @param $serverId
     * @param $userCode
     * @param $hashKeys
     */
    public function setServerUserCode($serverId, $userCode, $hashKeys) {
        $key = tt_create_rkey(array(self::TABLE_SERVER_USER_CODE, $serverId, $userCode));
        $this->solidRedis->hMSet($key, $hashKeys);
    }

    /**
     * @param $userCode
     * @param $fields
     */
    public function setUserCodeInfo($userCode, $fields) {
        $key = tt_create_rkey(array(self::TABLE_CODE, $userCode));
        $this->solidRedis->hMSet($key, $fields);
    }

    /**
     * 根据玩家编码获取玩家ID
     * @param $userCode
     * @return int
     */
    public function getPlayerIdByCode($userCode) {
        $userCodeInfo = $this->getUserCodeInfo($userCode, ['player_id']);
        return (int)$userCodeInfo['player_id'];
    }

    /**
     * @param $playerId
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerById($playerId, array $fields = array()) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER, $playerId));
        return $this->getInfoByKey($key, $fields, true);
    }

    /**
     * @param $playerId
     * @param array $hashKeys
     */
    public function pGetPlayerById($playerId, array $hashKeys) {
        $key = tt_create_rkey([self::TABLE_PLAYER, $playerId]);
        $this->solidRedis->addPipelineKeys($key, $hashKeys);
    }

    /**
     * 批量获取玩家数据
     * @param $playerIds
     * @param $fields
     * @return array
     * @throws Exception
     */
    public function getPlayers($playerIds, $fields) {
        $keys = [];
        foreach ($playerIds as $playerId) {
            $keys[] = tt_create_rkey(array(self::TABLE_PLAYER, $playerId));
        }
        return $this->solidRedis->pipeline($keys, 'hMGet', $fields);
    }

    /**
     * @param $playerId
     * @param $player
     */
    public function save($playerId, $player) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER, $playerId));
        $this->solidRedis->hMSet($key, $player);
    }

    /**
     * @param $playerId
     * @param $fields
     */
    public function hIncr($playerId, $fields) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER, $playerId));
        foreach ($fields as $field => $value) {
            $this->solidRedis->hIncrBy($key, $field, $value);
        }
    }

    /**
     * 平台uid获取玩家列表 玩家id => 最后登录时间
     * @param $uid
     * @param $isMaster
     * @return array
     */
    public function getPlayerList($uid, $isMaster = false) {
        $key = tt_create_rkey(array(self::TABLE_USER_PLAYER_LIST, $uid));
        if ($isMaster) {
            return $this->solidRedis->zRevRangeByMaster($key, 0, -1);
        }
        return $this->solidRedis->zRevRange($key, 0, -1);
    }

    /**
     * 添加平台uid玩家
     * @param $uid
     * @param $playerId
     * @param $loginTime
     */
    public function addPlayerList($uid, $playerId, $loginTime) {
        $key = tt_create_rkey(array(self::TABLE_USER_PLAYER_LIST, $uid));
        $this->solidRedis->zAdd($key, $loginTime, $playerId);
    }

    /**
     * 删除平台uid玩家
     * @param $uid
     * @param $playerId
     */
    public function remPlayerList($uid, $playerId) {
        $key = tt_create_rkey(array(self::TABLE_USER_PLAYER_LIST, $uid));
        $this->solidRedis->zRem($key, $playerId);
    }

    /**
     * 在线玩家添加
     * @param $playerId
     * @param $onlineTime
     */
    public function addOnlinePlayer($playerId, $onlineTime) {
        $key = tt_create_rkey(array(self::TABLE_ONLINE_PLAYER_LIST));
        $this->solidRedis->zAdd($key, $onlineTime, $playerId);
    }

    /**
     * 删除离线玩家
     * @param $deleteTime
     */
    public function deleteOfflinePlayer($deleteTime) {
        $key = tt_create_rkey(array(self::TABLE_ONLINE_PLAYER_LIST));
        $this->solidRedis->zRemRangeByScore($key, 0, $deleteTime);
    }

    /**
     * 加入玩家等级列表
     * @param $level
     * @param $playerId
     * @param $expireTime
     */
    public function addLevelList($level, $playerId, $expireTime) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_LEVEL_LIST, $level));
        $this->solidRedis->zAdd($key, $expireTime, $playerId);
    }

    /**
     * 删除玩家等级列表
     * @param $level
     * @param $playerId
     */
    public function delLevelList($level, $playerId) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_LEVEL_LIST, $level));
        $this->solidRedis->zRem($key, $playerId);
    }

    /**
     * @param $level
     * @param $start
     * @param $end
     * @return array
     */
    public function getLevelList($level, $start, $end) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_LEVEL_LIST, $level));
        return $this->solidRedis->zRevRange($key, $start, $end, true);
    }

    /**
     * @param $level
     * @return int
     */
    public function getLevelCount($level) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_LEVEL_LIST, $level));
        return $this->solidRedis->zCard($key);
    }

    /**
     * [getSeerBool 是否用户先知白单]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $playerId [description]
     * @return   [type]                 [description]
     */
    public function getSeerBool($playerId){
        $seerKey = tt_create_rkey(array('seer_player_list'));
        return $this->solidRedis->sIsMember($seerKey, $playerId);
    }

    /**
     * [setPlayerLoginNum 用户登录次数]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $playerId [description]
     */
    public function setPlayerLoginNum($playerId){
        
    }

    /**
     * 获取所有在线玩家
     * @return array|void
     */
    public function getOnlinePlayerList() {
        $key = tt_create_rkey(array(self::TABLE_ONLINE_PLAYER_LIST));
        return $this->solidRedis->zRange($key, 0, -1);
    }

    /**
     * [setPlayerReload 设置用户排行榜相关数据延期]
     * @param $playerId
     * @param $type
     * @param $playerExpireTime
     * @Author: Lvzhaoxing
     * @Time: 2022/11/15   14:32
     */
    public function setPlayerReload($playerId, $type, $playerExpireTime){
        $key = tt_create_rkey([self::PLAYERRELOADEX, $type]);
        $this->solidRedis->zAdd($key, $playerExpireTime, $playerId);
    }

    /**
     * @param $playerId
     * @param $type
     */
    public function delPlayerReload($playerId, $type) {
        $key = tt_create_rkey([self::PLAYERRELOADEX, $type]);
        $this->solidRedis->zRem($key, $playerId);
    }

    /**
     * 设置过期时间
     * @param $type
     * @param $expireTime
     */
    public function setPlayerReloadEx($type, $expireTime){
        $key = tt_create_rkey([self::PLAYERRELOADEX, $type]);
        $this->solidRedis->expireAt($key, $expireTime);
    }

    /**
     * 清空用户排行榜设置数据
     * @param $type
     */
    public function delPlayerReloadEx($type){
        $key = tt_create_rkey([self::PLAYERRELOADEX, $type]);
        $this->solidRedis->delete($key);
    }

    /**
     * 获取过期用户
     * @param $type
     * @param $endTime
     * @return array
     */
    public function getPlayerReload($type, $endTime) {
        $key = tt_create_rkey([self::PLAYERRELOADEX, $type]);
        return $this->solidRedis->zRangeByScore($key, 0, $endTime, true);
    }

    /**
     * @param $serverId
     * @param $playerName
     * @param $playerId
     */
    public function addPlayerName($serverId, $playerName, $playerId) {
        $key = tt_create_rkey([self::TABLE_PLAYER_NAME_LIST, $serverId]);
        $this->solidRedis->zAdd($key, $playerId, $playerName);
    }

    public function delPlayerNameList($serverId) {
        $key = tt_create_rkey([self::TABLE_PLAYER_NAME_LIST, $serverId]);
        $this->solidRedis->expire($key, 86400 * 7);
    }

    /**
     * @param $serverId
     * @param $playerName
     * @return bool
     */
    public function getPlayerIdByName($serverId, $playerName) {
        $key = tt_create_rkey([self::TABLE_PLAYER_NAME_LIST, $serverId]);
        return (int)$this->solidRedis->zScore($key, $playerName);
    }

    /**
     * @param $serverId
     * @param $playerName
     */
    public function remPlayerName($serverId, $playerName) {
        $key = tt_create_rkey([self::TABLE_PLAYER_NAME_LIST, $serverId]);
        $this->solidRedis->zRem($key, $playerName);
    }

    /**
     * @desc 获取指定手机号绑定信息
     * @param $serverId
     * @param $mobile
     * @return array|bool|int|string
     */
    public function getBindMobile($serverId, $mobile, $field=[]){
        $key = tt_create_rkey([self::PLAYER_BIND_MOBILE, $serverId, $mobile]);
        return $this->getInfoByKey($key, $field, true);
    }

    /**
     * [setBindMobile 设置绑定手机号]
     * @param $serverId
     * @param $mobile
     * @param $playerId
     * @Author: Lvzhaoxing
     * @Time: 2023/5/30   19:13
     */
    public function setBindMobile($serverId, $playerId, $mobile){
        $key = tt_create_rkey([self::PLAYER_BIND_MOBILE, $serverId, $mobile]);
        $data = array(
            'player_id' => $playerId,
            'create_time' => tt_time()
        );
        $this->solidRedis->hMSet($key,$data);
    }

    /**
     * 玩家段位战力榜集合
     * @param $serverId
     * @param $playerId
     * @param $level
     * @param $ability
     */
    public function addPlayerAbilityByLevel($serverId, $playerId, $level, $ability) {
        $key = tt_create_rkey([self::PLAYER_ABILITY_LIST_BY_LEVEL, $serverId, $level]);
        $this->solidRedis->zAdd($key, $ability, $playerId);
    }

    /**
     * 获取玩家段位集合
     * @param $serverId
     * @param $level
     * @param int $end
     * @return array|void
     */
    public function getPlayerAbilityByLevelList($serverId, $level, $end = -1) {
        $key = tt_create_rkey([self::PLAYER_ABILITY_LIST_BY_LEVEL, $serverId, $level]);
        return $this->solidRedis->zRevRange($key, 0, $end, true);
    }

    public function getPlayerAbilityByLevelListBuyPage($serverId, $level, $start = 0, $end = -1) {
        $key = tt_create_rkey([self::PLAYER_ABILITY_LIST_BY_LEVEL, $serverId, $level]);
        return $this->solidRedis->zRevRange($key, $start, $end, false);
    }

    /**
     * 获取玩家段位战力
     * @param $serverId
     * @param $playerId
     * @param $level
     * @return int
     */
    public function getPlayerAbilityByLevelScore($serverId, $playerId, $level) {
        $key = tt_create_rkey([self::PLAYER_ABILITY_LIST_BY_LEVEL, $serverId, $level]);
        return (int)$this->solidRedis->zScore($key, $playerId);
    }

    /**
     * 删除玩家历史段位战力
     * @param $serverId
     * @param $playerId
     * @param $level
     */
    public function remPlayerAbilityByLevel($serverId, $playerId, $level) {
        $key = tt_create_rkey([self::PLAYER_ABILITY_LIST_BY_LEVEL, $serverId, $level]);
        $this->solidRedis->zRem($key, $playerId);
    }

    public function delPlayerAbilityByLevel($serverId, $level) {
        $key = tt_create_rkey([self::PLAYER_ABILITY_LIST_BY_LEVEL, $serverId, $level]);
        $this->solidRedis->expire($key, 86400 * 7);
    }

    /**
     * 玩家球队战力榜集合
     * @param $serverId
     * @param $playerId
     * @param $teamId
     * @param $ability
     */
    public function addPlayerAbilityByTeam($serverId, $playerId, $teamId, $ability) {
        $key = tt_create_rkey([self::PLAYER_ABILITY_LIST_BY_TEAM, $serverId, $teamId]);
        $this->solidRedis->zAdd($key, $ability, $playerId);
    }

    /**
     * 玩家段位战力榜集合
     * @param $serverId
     * @param $teamId
     * @param int $limit
     * @return array|void
     */
    public function getPlayerAbilityByTeamList($serverId, $teamId, $limit = -1) {
        $key = tt_create_rkey([self::PLAYER_ABILITY_LIST_BY_TEAM, $serverId, $teamId]);
        return $this->solidRedis->zRevRange($key, 0, $limit, true);
    }

    /**
     * 获取玩家球队战力
     * @param $serverId
     * @param $playerId
     * @param $teamId
     * @return int
     */
    public function getPlayerAbilityByTeamScore($serverId, $playerId, $teamId) {
        $key = tt_create_rkey([self::PLAYER_ABILITY_LIST_BY_TEAM, $serverId, $teamId]);
        return (int)$this->solidRedis->zScore($key, $playerId);
    }

    /**
     * 删除玩家历史球队战力
     * @param $serverId
     * @param $playerId
     * @param $teamId
     */
    public function remPlayerAbilityByTeam($serverId, $playerId, $teamId) {
        $key = tt_create_rkey([self::PLAYER_ABILITY_LIST_BY_TEAM, $serverId, $teamId]);
        $this->solidRedis->zRem($key, $playerId);
    }

    public function delPlayerAbilityByTeam($serverId, $teamId) {
        $key = tt_create_rkey([self::PLAYER_ABILITY_LIST_BY_TEAM, $serverId, $teamId]);
        $this->solidRedis->expire($key, 86400 * 7);
    }

    /**
     * 保存玩家最后查看玩法时间
     * @param $playerId
     * @param $module
     * @param $checkTime
     * @param $expireTime
     */
    public function setPlayerCheckTime($playerId, $module, $checkTime, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_LAST_CHECK_TIME, $playerId));
        $this->redis->hset($key, $module, $checkTime);
        if($expireTime){
            $this->redis->expireAt($key, $expireTime);
        }
    }

    /**
     * 获取玩家最后查看玩法时间
     * @param $playerId
     * @return int
     */
    public function getPlayerCheckTime($playerId, $module){
        $key = tt_create_rkey(array(self::PLAYER_LAST_CHECK_TIME, $playerId));
        return (int)$this->redis->hGet($key, $module);
    }

    /**
     * 获取玩家订阅信息
     * @param $playerId
     * @param $subscriptionId
     * @return array|bool|int|string
     */
    public function getPlayerSubscription($playerId, $subscriptionId) {
        $key = tt_create_rkey(array(self::PLAYER_SUBSCRIPTION, $playerId, $subscriptionId));
        return $this->redis->hGetAll($key);
    }

    /**
     * 添加玩家爱订阅信息
     * @param $playerId
     * @param $subscriptionId
     * @param $data
     * @param $expireTime
     */
    public function setPlayerSubscription($playerId, $subscriptionId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_SUBSCRIPTION, $playerId, $subscriptionId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 清除订阅
     * @param $playerId
     * @param $subscriptionId
     */
    public function delPlayerSubscription($playerId, $subscriptionId) {
        $key = tt_create_rkey(array(self::PLAYER_SUBSCRIPTION, $playerId, $subscriptionId));
        $this->redis->delete($key);
    }

    /**
     * 添加玩家订阅列表
     * @param $subscriptionId
     * @param $playerId
     * @param $expireTime
     */
    public function addPlayerSubscriptionList($subscriptionId, $playerId, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_SUBSCRIPTION_LIST, $subscriptionId));
        $this->solidRedis->zAdd($key, $expireTime, $playerId);
    }

    /**
     * 删除玩家订阅列表
     * @param $subscriptionId
     * @param $playerId
     */
    public function remPlayerSubscriptionList($subscriptionId, $playerId) {
        $key = tt_create_rkey(array(self::PLAYER_SUBSCRIPTION_LIST, $subscriptionId));
        $this->solidRedis->zRem($key, $playerId);
    }

    /**
     * 获取玩家订阅列表
     * @param $subscriptionId
     * @return array|void
     */
    public function getPlayerSubscriptionList($subscriptionId) {
        $key = tt_create_rkey(array(self::PLAYER_SUBSCRIPTION_LIST, $subscriptionId));
        return $this->solidRedis->zRangeByScore($key, tt_time(), "+inf");
    }

    /**
     * 玩家是否订阅
     * @param $subscriptionId
     * @param $playerId
     * @return float
     */
    public function hasPlayerSubscription($subscriptionId, $playerId) {
        $key = tt_create_rkey(array(self::PLAYER_SUBSCRIPTION_LIST, $subscriptionId));
        return $this->solidRedis->zScore($key, $playerId);
    }

    /**
     * 添加玩家今日已推送列表
     * @param $batchNo
     * @param $type
     * @param $playerId
     */
    public function addPlayerSentList($batchNo, $type, $playerId) {
        $key = tt_create_rkey(array(self::PLAYER_SUBSCRIPTION_SENT_LIST, $batchNo, $type));
        $this->solidRedis->zAdd($key, tt_time(), $playerId);
        $this->solidRedis->expire($key, 86400 * 2);
    }

    /**
     * 获取玩家今日已推送列表
     * @param $batchNo
     * @param $type
     * @return array|void
     */
    public function getPlayerSentList($batchNo, $type) {
        $key = tt_create_rkey(array(self::PLAYER_SUBSCRIPTION_SENT_LIST, $batchNo, $type));
        return $this->solidRedis->zRange($key, 0, -1, true);
    }

    /**
     * 获取玩家今日是否推送
     * @param $batchNo
     * @param $type
     * @param $playerId
     * @return int
     */
    public function getPlayerSentInfo($batchNo, $type, $playerId) {
        $key = tt_create_rkey(array(self::PLAYER_SUBSCRIPTION_SENT_LIST, $batchNo, $type));
        return (int)$this->solidRedis->zScore($key, $playerId);
    }

    /**
     * 删除玩家今日已推送列表
     * @param $batchNo
     * @param $type
     * @param $playerId
     */
    public function remPlayerSentList($batchNo, $type, $playerId) {
        $key = tt_create_rkey(array(self::PLAYER_SUBSCRIPTION_SENT_LIST, $batchNo, $type));
        $this->solidRedis->zRem($key, $playerId);
    }

    /**
     * 添加玩家今日已推送列表
     * @param $batchNo
     * @param $type
     * @param $playerId
     */
    public function addPlayerDouyinSentList($batchNo, $channelType, $type, $playerId) {
        $key = tt_create_rkey(array(self::PLAYER_SUBSCRIPTION_DOUYIN_SENT_LIST, $batchNo, $channelType, $type));
        $this->solidRedis->zAdd($key, tt_time(), $playerId);
        $this->solidRedis->expire($key, 86400 * 2);
    }

    /**
     * 获取玩家今日已推送列表
     * @param $batchNo
     * @param $type
     * @return array|void
     */
    public function getPlayerDouyinSentList($batchNo, $channelType, $type) {
        $key = tt_create_rkey(array(self::PLAYER_SUBSCRIPTION_DOUYIN_SENT_LIST, $batchNo, $channelType, $type));
        return $this->solidRedis->zRange($key, 0, -1, true);
    }

    /**
     * 获取玩家今日是否推送
     * @param $batchNo
     * @param $type
     * @param $playerId
     * @return int
     */
    public function getPlayerDouyinSentInfo($batchNo, $channelType, $type, $playerId) {
        $key = tt_create_rkey(array(self::PLAYER_SUBSCRIPTION_DOUYIN_SENT_LIST, $batchNo, $channelType, $type));
        return (int)$this->solidRedis->zScore($key, $playerId);
    }

    /**
     * 删除玩家今日已推送列表
     * @param $batchNo
     * @param $type
     * @param $playerId
     */
    public function remPlayerDouyinSentList($batchNo, $channelType, $type, $playerId) {
        $key = tt_create_rkey(array(self::PLAYER_SUBSCRIPTION_DOUYIN_SENT_LIST, $batchNo, $channelType, $type));
        $this->solidRedis->zRem($key, $playerId);
    }

    /**
     * 玩家头像图片待检测列表
     * @param $traceId
     * @param $playerId
     * @param $imageUrl
     */
    public function addMediaTraceList($traceId, $value){
        $key = tt_create_rkey(array(self::PLAYER_IMAGE_TRACE_LIST ));
        $this->redis->hset($key, $traceId, json_encode($value));
        $this->redis->expire($key, 86400);
    }

    /**
     * 删除成功验证的key
     * @param $traceId
     */
    public function delMediaTraceList($traceId){
        $key = tt_create_rkey(array(self::PLAYER_IMAGE_TRACE_LIST ));
        $this->redis->hdel($key, $traceId);
        $this->redis->expire($key, 86400);
    }

    /**
     * 获取图像信息
     * @param $traceId
     * @return array|bool|int|string
     */
    public function getMediaByTraceId($traceId){
        $key = tt_create_rkey(array(self::PLAYER_IMAGE_TRACE_LIST));
        return $this->redis->hGet($key, $traceId, true);
    }

    /**
     * 头像不通过检测列表
     * @param $day
     * @param $traceId
     * @param $value
     */
    public function addMediaTraceErrorList($day, $traceId, $value){
        $key = tt_create_rkey(array(self::PLAYER_IMAGE_TRACE_ERROR_LIST, $day));
        $this->redis->hset($key, $traceId, json_encode($value));
        $this->redis->expire($key, 86400 * 3);
    }

    /**
     * @desc 获取玩家展示信息缓存
     * @param $playerId
     * @param $lineupType
     * @param $lineupSubtype
     * @return array|bool|string
     */
    public function getShowPlayerInfoCache($playerId, $lineupType, $lineupSubtype){
        $key = tt_create_rkey(array(self::CACHE_SHOW_PLAYER_INFO_KEY, $playerId, $lineupType, $lineupSubtype));
        return $this->redis->get($key, true);
    }

    /**
     * @desc 设置玩家展示信息缓存
     * @param $playerId
     * @param $lineupType
     * @param $lineupSubtype
     * @param $data
     * @param $ttl
     */
    public function setShowPlayerInfoCache($playerId, $lineupType, $lineupSubtype, $data, $ttl){
        $key = tt_create_rkey(array(self::CACHE_SHOW_PLAYER_INFO_KEY, $playerId, $lineupType, $lineupSubtype));
        $this->redis->set($key, $data, true);
        $this->redis->expire($key, $ttl);
    }

    /**
     * 获取系统内部redis立即过期玩家列表
     * @return array
     */
    public function getSeerReloadPlayerList() {
        $key = tt_create_rkey(array(self::SEER_RELOAD_PLAYER_LIST));
        return $this->solidRedis->sMembers($key);
    }

    /**
     * 获取最后执行立即过期玩家id
     * @return array|bool|string
     */
    public function getLastExpirePlayerId() {
        $key = tt_create_rkey(array(self::LAST_EXPIRE_PLAYER_ID));
        return (int)$this->redis->get($key);
    }

    /**
     * 保存最后执行立即过期玩家id
     * @param $lastPlayerId
     */
    public function setLastExpirePlayerId($lastPlayerId) {
        $key = tt_create_rkey(array(self::LAST_EXPIRE_PLAYER_ID));
        $this->redis->set($key, $lastPlayerId);
    }

    /**
     * 获取user_id的手机号
     * @param $playerId
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getTzptUserById($userId, array $fields = array()) {
        $key = tt_create_rkey(array(self::TABLE_TZPT_USER, $userId));
        return $this->getInfoByKey($key, $fields, true);
    }

    /**
     * 保存user_id的手机号
     * @param $playerId
     * @param $player
     */
    public function setTzptUserById($userId, $user) {
        $key = tt_create_rkey(array(self::TABLE_TZPT_USER, $userId));
        $this->solidRedis->hMSet($key, $user);
    }

    //获取手机号绑定的user_id
    public function getMobileTzptUser($channel, $mobile){
        $key = tt_create_rkey(array(self::MOBILE_BIND_TZPT_USER, $channel));
        return (int)$this->solidRedis->hGet($key, $mobile);
    }

    //保存手机号绑定的user_id
    public function setNxMobileTzptUser($channel, $mobile, $userId){
        $key = tt_create_rkey(array(self::MOBILE_BIND_TZPT_USER, $channel));
        return $this->solidRedis->hSetNx($key, $mobile, $userId);
    }

    //保存短信验证码
    public function setLinkingSmsCode($userId, $mobile, $type, $code ){
        $key = tt_create_rkey(array(self::LINKING_MOBILE_SMS_CODE, $userId, $mobile, $type));
        $this->redis->set($key, $code);
        $this->redis->expire($key, 86400);
    }

    //获取短信验证码
    public function getLinkingSmsCode($userId, $mobile, $type){
        $key = tt_create_rkey(array(self::LINKING_MOBILE_SMS_CODE, $userId, $mobile, $type));
        return $this->redis->get($key);
    }

    //删除短信验证码
    public function delLinkingSmsCode($userId, $mobile, $type){
        $key = tt_create_rkey(array(self::LINKING_MOBILE_SMS_CODE, $userId, $mobile, $type));
        $this->redis->delete($key);
    }

    /**
     * @desc 设置玩家数量(不包含新手)
     * @param $serverId
     * @param $num
     * @return void
     */
    public function setPlayerNumberExceptNew($serverId, $num){
        $key = tt_create_rkey(array(self::SERVER_PLAYER_NUMBER_EXCEPT_NEW_KEY, $serverId));
        $this->solidRedis->set($key, $num);
    }

    /**
     * @desc 获取玩家数量(不包含新手)
     * @param $serverId
     * @return int
     */
    public function getPlayerNumberExceptNew($serverId){
        $key = tt_create_rkey(array(self::SERVER_PLAYER_NUMBER_EXCEPT_NEW_KEY, $serverId));
        return (int)$this->solidRedis->get($key);
    }

    /**
     * [getExternalPlayerInfo 获取外部用户信息]
     * @param $uid
     * @param $isMaster
     * @return array|null
     * @Time: 2024/11/13   18:46
     */
    public function getExternalPlayerInfo($uid, $field=[]){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_EXTERNAL, $uid));
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [setExternaPlayerInfo 保存外部用户信息]
     * @param $uid
     * @param $field
     * @Time: 2024/11/14   11:13
     */
    public function setExternaPlayerInfo($uid, $field){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_EXTERNAL, $uid));
        $this->redis->hMSet($key, $field);
        $this->redis->expire($key, 86400 * 30);
    }

    /**
     * 手机号关联玩家id集合++
     * @param $mobile
     * @param $playerId
     * @param $lastLoginTime
     */
    public function addMobilePlayerList($mobile, $playerId, $lastLoginTime){
        $key = tt_create_rkey(array(self::MOBILE_PLAYER_LIST, $mobile));
        $this->redis->zAdd($key, $lastLoginTime, $playerId);
        //玩家最长过期时间*2
        $this->redis->expire($key, 86400 * 62);
    }


    /**
     * 获取手机号关联玩家id集合
     * @param $mobile
     * @param bool $withscores
     * @return array|void
     */
    public function getMobilePlayerList($mobile, $withscores = false){
        $key = tt_create_rkey(array(self::MOBILE_PLAYER_LIST, $mobile));
        $result = $this->redis->zRevRange($key, 0, -1, $withscores);
        return $result;
    }

    /**
     * 申请注销账号NEW ID
  */
    public function getNewApplyLogoffId() {
        return $this->getCreateId(self::TABLE_USER_APPLY_LOGOFF);
    }

    /**
     * 申请注销账号列表++
     * @param $userId
     * @param $addTime
     */
    public function addApplyLogoffList($userId, $applyId){
        $key = tt_create_rkey(array(self::USER_APPLY_LOGOFF_LIST));
        $this->redis->zAdd($key, $applyId, $userId);
    }

    /**
     * 获取用户最近申请id
     * @param $userId
     * @return int
     */
    public function getUserApplyLogoffId($userId){
        $key = tt_create_rkey(array(self::USER_APPLY_LOGOFF_LIST));
        $lastApplyId = (int)$this->redis->zScore($key, $userId);
        return $lastApplyId;
    }

    /**
     * 删除用户申请id
     * @param $userId
     */
    public function remApplyLogoffList($userId){
        $key = tt_create_rkey(array(self::USER_APPLY_LOGOFF_LIST));
        $this->redis->zRem($key, $userId);
    }

    /**
     * 获取申请列表
     * @param $withscores
     * @return array|void
     */
    public function getApplyLogoffList(){
        $key = tt_create_rkey(array(self::USER_APPLY_LOGOFF_LIST));
        $list = $this->redis->zRange($key, 0, -1, true);
        return $list;
    }

    /**
     * 获取玩家申请注销账号详情
     * @param $userId
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getUserApplyLogoff($applyId, $fields = array()){
        $key = tt_create_rkey(array(self::TABLE_USER_APPLY_LOGOFF, $applyId));
        $result =  $this->getInfoByKey($key, $fields);
        return $result;
    }

    /**
     * 保存玩家申请注销账号详情
     * @param $userId
     * @param array $fields
     * @return array|bool|int|string
     */
    public function setUserApplyLogoff($applyId, $fields, $expireSeconds = 0){
        $key = tt_create_rkey(array(self::TABLE_USER_APPLY_LOGOFF, $applyId));
        $this->redis->hMset($key, $fields);
        if($expireSeconds > 0){
            $this->redis->expire($key, $expireSeconds);
        }
    }

    /**
     * 零境openid是否已上报过
     * @param $openid
     * @return int
     */
    public function isLinkingOpenidUpload($openid){
        $key = tt_create_rkey(array(self::CROSS_LINKING_UPLOAD_OPENID_LIST));
        $isMember = $this->crossRedis->sIsMember($key, $openid);
        return !empty($isMember)?1:0;
    }

    /**
     * 零境上报openid++
     * @param $openid
     */
    public function addLinkingOpenidUpload($openid){
        $key = tt_create_rkey(array(self::CROSS_LINKING_UPLOAD_OPENID_LIST));
        $this->crossRedis->sAdd($key, $openid);
    }

    /*
     * 零境抖音openid
     */
    public function getLinkingDouyinOpenid($openid){
        $key = tt_create_rkey(array(self::CROSS_LINKING_DOUYING_OPENID_LIST));
        return (int)$this->crossRedis->zScore($key, $openid);
    }

    /*
     * 零境抖音openid
     */
    public function addLinkingDouyinOpenid($openid, $playerId){
        $key = tt_create_rkey(array(self::CROSS_LINKING_DOUYING_OPENID_LIST));
        $this->crossRedis->zAdd($key, $playerId, $openid);
    }

    /**
     * 零境账号游戏圈领奖次数
     * @param $today
     * @param $userId
     * @return array|bool|int|string
     */
    public function getLinkingWxUserGameGiftNum($today, $userId){
        $key = tt_create_rkey(array(self::LINKING_WX_GIFT_USER_NUM, $today, $userId));
        $result = $this->crossRedis->hGetAll($key);
        return $result;
    }

        /**
     * 零境账号游戏圈领奖次数 ++
     * @param $today
     * @param $userId
     * @param $rewardDetailId
     */
    public function hincrLinkingWxUserGameGiftNum($today, $userId, $rewardDetailId,$goodNum){
        $key = tt_create_rkey(array(self::LINKING_WX_GIFT_USER_NUM, $today, $userId));
        $this->crossRedis->hIncrBy($key, $rewardDetailId, $goodNum);
        $this->crossRedis->expire($key, 86400 * 3);
    }

}