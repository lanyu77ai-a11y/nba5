<?php

/**
 * 红点
 */
class Model_User_Flag extends Model_User_Base
{
    const FLAG_SERVER_ACTIVE_DATE = 'active_date';//系统每日课程
    const FLAG_SERVER_ACTIVE_SEASON = 'active_season';//系统赛季课程

    const JSON_FIELDS = [
        'card_book'           => 1,
        'stage'               => 1,
        'society'             => 1,
        'society_gvg'         => 1,
        'card_shop'           => 1,
        'achievement'         => 1,
        'season'              => 1,
        'month_card'          => 1,
        'title'               => 1,
        'activity_fund'       => 1,
        'active_finish'       => 1,
        'active'              => 1,
        'activity_gift'       => 1,
        'pve'                 => 1,
        'activity'            => 1,
        'bag'                 => 1,
        'activity_month_sign' => 1,
        'stadium'             => 1,
        'card_skin'           => 1,
        'fantasy'             => 1,
        'star_huddle'         => 1,
        'coach_card_shop'     => 1,
        'coach_card_book'     => 1,
        'fan_bus'             => 1,
        'deadline_season'     => 1,
        'footprint'           => 1,
        'wish_card_shop'      => 1,
        'card_store'          => 1,
        'pre'                 => 1,
        'uniform'             => 1,
        'boss_mood'           => 1,
        'battle'              => 1,
        'change_account'      => 1,
        'coach_badge_shop'    => 1,
        'simulate'            => 1,
        'ladders'              => 1,
    ];

    /**
     * @desc 获取红点
     * @param $playerId
     * @param $fields
     * @return mixed
     */
    public function getPlayerFlag($playerId, $fields = []){
        $playerFlagInfo = Redis('Flag')->getPlayerFlag($playerId, $fields);
        if ($fields) {
            foreach ($fields as $filedName) {
                if (isset(self::JSON_FIELDS[$filedName])) {
                    $playerFlagInfo[$filedName] = json_decode($playerFlagInfo[$filedName], true);
                }
            }
        } else {
            foreach (self::JSON_FIELDS as $filedName => $tmp) {
                if (!empty($playerFlagInfo[$filedName])) {
                    $playerFlagInfo[$filedName] = json_decode($playerFlagInfo[$filedName], true);
                } else {
                    $playerFlagInfo[$filedName] = [];
                }
            }
        }

        return $playerFlagInfo;
    }

    /**
     * @param $playerFlagInfo
     * @return void
     */
    public function setPlayerFlag($playerFlagInfo) {
        foreach ($playerFlagInfo as $field => &$value) {
            if (isset(self::JSON_FIELDS[$field])) {
                $value = json_encode($value);
            }
        }
        Redis('Flag')->setPlayerFlag($this->uid, $playerFlagInfo, $this->playerExpireTime);
    }

    /**
     * @desc 更新玩家活动红点
     * @param $playerId
     * @param $activityId
     * @param $data
     * @param $playerExpireTime
     */
    public function updatePlayerFlagActivity($playerId, $activityId, $data, $playerExpireTime){
        Redis('Flag')->setPlayerActivity($playerId, $activityId, $data, $playerExpireTime);

        if (isset($data['num'])){
            if ($data['num'] > 0){
                Redis('Flag')->addPlayerFlagActivityList($playerId, $activityId, $playerExpireTime);
            }else{
                Redis('Flag')->delPlayerFlagActivityList($playerId, $activityId);
            }
        }
    }

    /**
     * 更新红点信息(这里是异步处理)
     * @param $playerFlagInfo
     * @param int $playerId
     * @return bool
     */
    public function triggerSetFlag($playerFlagInfo, $playerId = 0) {
        if (!$playerFlagInfo) {
            return false;
        }

        if (!$playerId) {
            $playerId = $this->uid;
        }

        $data = [
            'player_id' => $playerId, 'data' => $playerFlagInfo, 'params' => []
        ];

        $md5Key = md5($playerId.'setFlag'.json_encode($data));
        $data['params']['unique_key'] = $md5Key;

        //获取红点唯一key
        $res = Redis('Flag')->getFlagUnique($md5Key);
        //存在
        if (!empty($res)){
            $isAdd = 0;
        }else{
            $isAdd = 1;
            //设置红点唯一key
            Redis('Flag')->setFlagUnique($md5Key);
        }

        if (!empty($isAdd)){
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_FLAG, $playerId, 'setFlag', $data);
        }

        return true;
    }

    /**
     * @desc 心跳触发红点
     */
    public function triggerHeartbeatFlag(){
        //积分赛(有广告)
        $this->triggerFlag($this->uid, 'pve');
        //征程
        $this->triggerFlag($this->uid, 'stage');
        //邮件
        $this->triggerFlag($this->uid, 'message');
        //联盟
        $this->triggerFlag($this->uid, 'society');
        //公会战
        $this->triggerFlag($this->uid, 'societyGvg');
        //卡包商城
        $this->triggerFlag($this->uid, 'cardShop');
        //称号
        $this->triggerFlag($this->uid, 'title');
        //特惠商店免费礼包
        $this->triggerFlag($this->uid, 'activityGift');
        //世界boss
        $this->triggerFlag($this->uid, 'boss');
        //赛报
        $this->triggerFlag($this->uid, 'seasonReport');
        //每日活动红点
        $this->triggerFlag($this->uid, 'activityFlag');
        //球馆
        $this->triggerFlag($this->uid, 'stadium');
        //个人boss
        $this->triggerFlag($this->uid, 'bossPersonal');
        //教练个人boss
        $this->triggerFlag($this->uid, 'bossPersonal', ['personal_type' => 1]);
        //个人boss通行证
        $this->triggerFlag($this->uid, 'bossPersonalPassport', []);
        //卡牌皮肤
        $this->triggerFlag($this->uid, 'cardSkin');
        //范特西
        $this->triggerFlag($this->uid, 'fantasy');
        //成就红点(每次触发改成心跳触发) add @ 2023-12-30 10:53
        $this->triggerFlag($this->uid, 'achievement', ['achievement_id' => 0]);
        //卡册红点(每次触发改成心跳触发)  add @ 2023-12-30 10:53
        $this->triggerFlag($this->uid, 'cardBook');
        //更新红点
        $this->triggerFlag($this->uid, 'tower', array('reset_times' => 0));
        //全国大赛红点
        $this->triggerFlag($this->uid, 'nation');
        //赛季(有每日活动和中间点(周五21点后不能投票)全明星)
        M('User_Season')->triggerFlag();
        //扭蛋
        $this->triggerFlag($this->uid, 'activityGachapon');
        //球星抱团
        $this->triggerFlag($this->uid, 'starHuddle');
        //砸金蛋
        $this->triggerFlag($this->uid, 'activityDoll');
        //教练卡包商城
        $this->triggerFlag($this->uid, 'coachCardShop');
        //教练卡册红点(每次触发改成心跳触发)  add @ 2023-12-30 10:53
        $this->triggerFlag($this->uid, 'coachCardBook');
        //球迷巴士
        $this->triggerFlag($this->uid, 'fanBus');
        //许愿卡包
        $this->triggerFlag($this->uid, 'wishCardShop');
        //更新红点
        $this->triggerFlag($this->uid, 'taskGroup', array('task_group_id' => 0));
        //竞技场
        $this->triggerFlag($this->uid, 'arena');
        //球员卡牌专精训练
        $this->triggerFlag($this->uid, 'cardTrain');
        //功能预览
        $this->triggerFlag($this->uid, 'preview');
        //球衣
        $this->triggerFlag($this->uid, 'uniform');
        $this->triggerFlag($this->uid, 'bossMood');
        $this->triggerFlag($this->uid, 'cardTraining');
        $this->triggerFlag($this->uid, 'battle');
        //徽章卡包商城
        $this->triggerFlag($this->uid, 'coachBadgeShop');
        //巅峰竞技场
        $this->triggerFlag($this->uid, 'pinnacleSports');
        //切用户
        $this->triggerFlag($this->uid, 'changeAccount');
        //模拟战
        $this->triggerFlag($this->uid, 'simulate');
        //天梯赛奖励
        $this->triggerFlag($this->uid, 'ladders');
        //密训
        $this->triggerFlag($this->uid, 'teamTrain');
    }

    /**
     * @desc 心跳触发每日红点
     */
    public function triggerHeartbeatDayFlag(){
        //单日触发一次的红点
        $dayLockKey = tt_create_rkey(array('LOCK:TRIGGER_HEART_BEAT_DAY_FLAG_NEW4', date("Ymd"), $this->uid));
        $lockRes = $this->addLock($dayLockKey, 86400, false);
        if(!$lockRes){
            return false;
        }
        //月卡
        $this->triggerFlag($this->uid, 'monthCard');
        //触发课程
        $this->triggerFlag($this->uid, 'activeFinish');
        //触发课程奖励
        $this->triggerFlag($this->uid, 'activeReward');

        //九宫格活动(每日重置)
        M('User_ActivityJiugongge')->updateJiugongeFlag();
        //更新VIP客服奖励
        $this->triggerFlag($this->uid, 'vipCustomService');
        //广告
        $this->triggerFlag($this->uid, 'advertising');
        //限时联赛，单日重新计算红点
        $this->triggerFlag($this->uid, 'deadlineSeason',  ['period' => 0, 'season_info' => array('type'=>Model_User_Season::SEASON_TYPE_DEADLINE)]);
        //英雄币
        $this->triggerFlag($this->uid, 'cash');
        //赛季闯关
        $this->triggerFlag($this->uid, 'seasonStage');
        //球员墙
        $this->triggerFlag($this->uid, 'cardStore');
        //球衣
        $this->triggerFlag($this->uid, 'uniform');
    }

    /**
     * @param $playerId
     * @param $type
     * @param $param
     * @return bool
     */
    public function triggerFlag($playerId, $type, $param = []) {
        if (M('User_Function')->isOpen(Model_User_Function::SWITCH_FLAG_CLOSE)) {
            return false;
        }

        $data = array(
            'player_id'  => $playerId,
            'type'       => $type,
            'param'      => $param
        );

        $md5Key = md5($playerId.'updateFlag'.json_encode($data));
        $data['param']['unique_key'] = $md5Key;
        //获取红点唯一key
        $res = Redis('Flag')->getFlagUnique($md5Key);
        //存在
        if (!empty($res)){
            $isAdd = 0;
        }else{
            $isAdd = 1;
            //设置红点唯一key
            Redis('Flag')->setFlagUnique($md5Key);
        }

        if ($isAdd){
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_FLAG, $playerId, 'updateFlag', $data);
        }

        return true;
    }

    /**
     * 更新红点
     * @param $data
     */
    public function queueUpdateFlag($data) {
        if (method_exists($this, $data['type'])) {
            $this->setPlayerId($data['player_id']);
            try {
                $result = call_user_func(array($this, $data['type']), $data['param']);

                if ($result) {
                    //通知玩家更新红点信息
                    $this->notify($data['player_id'], $result);
                }
                //删除红点唯一key
                if (!empty($data['param']['unique_key'])){
                    Redis('Flag')->delFlagUnique($data['param']['unique_key']);
                }
                Redis()->commitMulti();
            } catch (Exception $e) {

            }
        }
    }

    /**
     * 队列设置红点数据
     * @param $playerFlagInfo
     * @return void
     */
    public function queueSetFlag($playerFlagInfo, $params=[]) {
        $this->notify($this->uid, $playerFlagInfo);
        $this->setPlayerFlag($playerFlagInfo);

        //删除红点唯一key
        if (!empty($params['unique_key'])){
            Redis('Flag')->delFlagUnique($params['unique_key']);
        }

        Redis()->commitMulti();
    }

    /**
     * 活动红点列表
     * @param $activityIds
     * @return array
     */
    public function getActivityListFlag($activityIds) {
        $result = [];
        $playerActivityFlags = Redis('Flag')->getPlayerActivities($this->uid, $activityIds, ['num']);
        foreach ($playerActivityFlags as $k => $playerActivityFlag) {
            $result[$activityIds[$k]] = (int)$playerActivityFlag['num'];
        }
        return $result;
    }

    /**
     * 判断服务器是否繁忙
     * @return void
     * @throws Exception
     */
    public function checkBusy() {
        if (Redis('Flag')->getBusy()) {
            E(Constant_Status::SERVER_IS_BUSY);
        }
    }

    /**
     * ws服务器是否繁忙
     * @return void
     */
    public function isBusy() {
        try {
            $result = tt_api_post('isBusy', []);
            if (isset($result['result'])) {
                Redis('Flag')->setBusy($result['result']);
                Redis()->commitMulti();
            }
        } catch (Exception $e) {

        }
    }

    /**
     * 通知客户端红点变化
     * @param $playerId
     * @param $flagList
     * @return void
     */
    private function notify($playerId, $flagList) {
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => $flagList], [$playerId]);
    }

    /**
     * 赛季
     * @param $data
     * @return array
     */
    private function season($data) {
        return M('User_Season')->queueUpdateFlag($data['period'], $data['current_period'] ?? $data['period'], $data['season_info']);
    }

    /**
     * 生涯成就
     * @param $data
     * @return array
     */
    private function achievement($data) {
        return M('User_Achievement')->queueUpdateFlag($data['achievement_id']);
    }

    /**
     * @desc 成就等级
     * @param $data
     * @return array
     */
    private function achievementLevel($data) {
        return M('User_Achievement')->queueUpdateLevelFlag($data['type']);
    }

    /**
     * @desc 卡册
     */
    private function cardBook() {
        return M('User_CardBook')->queueUpdateFlag();
    }

    /**
     * @desc 征程(关卡)
     */
    private function stage() {
        return M('User_Stage')->queueUpdateFlag();
    }

    /**
     * [message 消息]
     * @Time: 2023/9/2   15:52
     */
    private function message(){
        return M('User_Message')->queueUpdateFlag();
    }


    /**
     * @desc 联盟
     */
    private function society() {
        return M('User_Society')->queueUpdateFlag();
    }

    /**
     * 公会战
     */
    private function societyGvg() {
        return M('User_SocietyGvg')->queueUpdateFlag();
    }

    /**
     * 爬塔
     * @param $data
     * @return array
     */
    private function tower($data) {
        return M('User_Tower')->queueUpdateFlag($data);
    }

    /**
     * @desc 卡包商城
     */
    private function cardShop() {
        return M('User_CardShop')->queueUpdateFlag();
    }

    /**
     * [message 称号]
     * @Time: 2023/9/2   15:52
     */
    private function title($data){
        return M('User_Title')->queueUpdateFlag($data);
    }

    /**
     * 月卡
     * @param $data
     * @return array
     */
    private function monthCard($data) {
        return M('User_MonthCard')->queueUpdateFlag();
    }

    /**
     * 基金
     * @param $data
     * @return array
     */
    private function activityFund($data) {
        return M('User_ActivityFund')->queueUpdateFlag($data);
    }

    /**
     * 课程可完成任务
     * @param $data
     * @return array
     */
    private function activeFinish($data) {
        return M('User_ActiveSystem')->queueUpdateFlag();
    }

    /**
     * 课程奖励
     * @param $data
     * @return array
     */
    private function activeReward($data) {
        return M('User_ActiveSystem')->queueUpdateRewardFlag();
    }

    /**
     * vip礼包
     * @param $data
     * @return array
     */
    private function vipPrivilege($data) {
        return M('User_VipPrivilege')->queueUpdateFlag();
    }

    /**
     * 好友奖励红点
     * @param $data
     * @return mixed
     */
    private function friendReward($data) {
        return M('User_Friends')->queueUpdateFlag($data['points_reward_id']);
    }

    /**
     * 特惠商店免费礼包
     * @param $data
     * @return mixed
     */
    private function activityGift($data){
        return M('User_ActivityGift')->queueUpdateFlag();
    }

    /**
     * 个人boss
     * @param $data
     * @return mixed
     */
    private function bossPersonal($data){
        $personalType = !empty($data['personal_type'])?$data['personal_type']:0;
        return M('User_BossPersonal')->queueUpdateFlag($personalType);
    }

    /**
     * 个人boss通行证
     * @param $data
     * @return mixed
     */
    private function bossPersonalPassport($data){
        return M('User_BossPersonal')->queuePassportUpdateFlag($data);
    }

    /**
     * 世界boss
     * @param $data
     * @return mixed
     */
    private function boss($data){
        return M('User_Boss')->queueUpdateFlag();
    }

    /**
     * 战术
     * @param $data
     * @return mixed
     */
    private function tactics($data){
        return M('User_Tactics')->queueUpdateFlag();
    }

    /**
     * 积分赛
     * @param $data
     * @return mixed
     */
    private function pve($data){
        return M('User_FightPve')->queueUpdateFlag();
    }

    /**
     * 活动(新活动)
     * @param $data
     * @return mixed
     */
    private function activity($data) {
        return M('User_Activity')->queueUpdateFlag();
    }

    /**
     * 父活动
     * @param $data
     * @return mixed
     */
    private function activityParent($data) {
        return M('User_Activity')->queueUpdateParentFlag($data['activity_pid']);
    }

    /**
     * 活动分组
     * @param $data
     * @return mixed
     */
    private function activityGroup($data) {
        return M('User_Activity')->queueUpdateGroupFlag($data['activity_group']);
    }

    /**
     * 活动红点重置
     * @param $data
     * @return mixed
     */
    private function activityFlag($data) {
        return M('User_Activity')->queueResetAll();
    }

    /**
     * 球队激励活动
     * @param $data
     * @return mixed
     */
    private function activityInspire($data){
        return M('User_ActivityInspire')->queueUpdateFlag();
    }

    /**
     * 赛报红点
     * @param $data
     * @return mixed
     */
    private function seasonReport($data) {
        return M('User_Season')->queueUpdateReportFlag();
    }
    /**
     * 月签到红点
     * @param $data
     * @return mixed
     */
    private function activityMonthSign($data) {
        return M('User_MonthSign')->queueUpdateFlag();
    }


    /**
     * [stadium 球馆]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/9/21   13:50
     */
    private function stadium($data){
        return M('User_Stadium')->queueUpdateFlag($data);
    }

    /**
     * 任务组 签约球员
     * @param $data
     * @return array
     */
    private function taskGroup($data) {
        return M('User_Task')->queueUpdateFlag($data['task_group_id']);
    }

    /**
     * VIP客服奖励红点
     * @param $data
     * @return mixed
     */
    private function vipCustomService($data) {
        return M('User_Player')->queueUpdateFlag();
    }

    /**
     * 卡牌皮肤
     * @param $data
     * @return array
     */
    private function cardSkin($data) {
        return M('User_CardSkin')->queueUpdateFlag();
    }

    /**
     * @desc 范特西
     */
    private function fantasy() {
        return M('User_FantasyRoom')->queueUpdateFlag();
    }

    /**
     * @desc 广告
     */
    private function advertising() {
        return M('User_Advertising')->queueUpdateFlag();
    }

    /**
     * 全国大赛
     * @param $data
     * @return mixed
     */
    private function nation($data) {
        return M('User_Nation')->queueUpdateFlag();
    }

    /**
     * @desc 球星抱团
     */
    private function starHuddle() {
        return M('User_StarHuddle')->queueUpdateFlag();
    }

    /**
     * [vipCustomService 娃娃机]
     * @param $data
     * @return mixed
     * @Time: 2024/7/1   17:23
     */
    private function activityDoll() {
        return M('User_ActivityDoll')->queueUpdateFlag();
    }

    /**
     * @desc 教练卡册
     */
    private function coachCardBook() {
        return M('User_CoachCardBook')->queueUpdateFlag();
    }

    /**
     * @desc 教练卡包商城
     */
    private function coachCardShop() {
        return M('User_CoachCardShop')->queueUpdateFlag();
    }

    /**
     * @desc 球迷巴士
     */
    private function fanBus() {
        return M('User_FanBus')->queueUpdateFlag();
    }

    /**
     * 限时联赛
     * @param $data
     * @return array
     */
    private function deadlineSeason($data) {
        return M('User_DeadlineSeason')->queueUpdateFlag($data['period'], $data['season_info']);
    }

    /**
     * @desc 足迹
     */
    private function footprint() {
        return M('User_Footprint')->queueUpdateFlag();
    }

    /**
     * @desc 许愿卡包
     */
    private function wishCardShop() {
        return M('User_WishCardShop')->queueUpdateFlag();
    }

    /**
     * 英雄币新功能开启红点
     * @param $data
     * @return mixed
     */
    private function cash($data){
        return M('User_Player')->queueUpdateCashFlag();
    }

    /**
     * 赛季闯关红点
     * @param $data
     * @return mixed
     */
    private function seasonStage($data){
        return M('User_SeasonStage')->queueUpdateFlag();
    }

    /**
     * 竞技场
     * @param $data
     * @return array
     */
    private function arena($data) {
        return M('User_Arena')->queueUpdateFlag($data);
    }

    /**
     * @desc 球员卡牌专精
     */
    private function cardTrain() {
        return M('User_CardTrain')->queueUpdateFlag();
    }

    /**
     * 球员卡牌荣誉墙
     * @return mixed
     */
    private function cardStore() {
        $storeId = !empty($data['id'])?$data['id']:0;
        return M('User_CardStore')->queueUpdateFlag($storeId);
    }

    /*
     * 功能预览
     */
    private function preview($data){
        return M('User_Preview')->queuePreview();
    }

    /**
     * 球衣
     * @return mixed
     */
    private function uniform() {
        $seasonId = !empty($data['id'])?$data['id']:0;
        return M('User_Uniform')->queueUpdateFlag($seasonId);
    }

    /**
     * 人气boss红点
     */
    private function bossMood(){
        return M('User_BossMood')->queueBossMood();
    }

    /**
     * @desc 专精红点
     */
    private function cardTraining(){
        return M('User_CardTraining')->queueUpdateFlag();
    }

    /**
     * @desc 血战到底
     * @return mixed
     */
    private function battle() {
        return M('User_Battle')->queueUpdateFlag();
    }

    /**
     * @desc 徽章卡包商城
     */
    private function coachBadgeShop() {
        return M('User_CoachBadgeShop')->queueUpdateFlag();
    }

    /*
     * 巅峰竞技场
     */
    private function pinnacleSports(){
        return M('User_PinnacleSports')->queuePinnacleSportsRed();
    }

    /**
     * [changeAccount 切账号]
     */
    private function changeAccount($data){
        return M('User_Home')->queueUpdateChangeAccountFlag($data);
    }

    /**
     * [activityGachapon 扭蛋]
     * @param $data
     * @return mixed
     * @Time: 2024/7/1   17:23
     */
    private function activityGachapon() {
        return M('User_ActivityGachapon')->queueUpdateFlag();
    }

    /*
     * 模拟战
     */
    private function simulate(){
        return M('User_Simulate')->queueUpdateFlag();
    }

    /**
     * 天梯赛红点
     * @param $data
     * @return mixed
     */
    private function ladders(){
        return M('User_Ladder')->queueUpdateFlag();
    }

    /*
     * 密训
     */
    private function teamTrain(){
        return M('User_TeamTrain')->queueTeamTrain();
    }
}