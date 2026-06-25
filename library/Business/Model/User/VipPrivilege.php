<?php
//vip + vip特权
class Model_User_VipPrivilege extends Model_User_Base{

    private $redis;

    public function __construct(){
        parent::__construct();
        $this->period = tt_monday_date_format();
        $this->redis = Redis('Vip');
    }

    const VIP_TYPE_STAGE_FAST_TRAIN_TIMES      = 2;//征程(闯关)快速挑战次数
    const VIP_TYPE_STAGE_ON_HOOK_MAX_HOUR      = 3;//征程(闯关)挂机小时上限
    const VIP_TYPE_TEAM_DEFENSE_HOOK_MAX_HOUR  = 4;//挂机小时上限
    const VIP_TYPE_BUY_MORE_PVE_MATCH_TIMES    = 6;//购买挑战赛挑战次数
    const CP_CARD_FULL_PERCENT_FACTOR          = 8;//开启百分百3级天赋功能
    const VIP_TYPE_SEASON_MULTI_LINE_UP        = 9;//联赛支持多阵容
    const VIP_TYPE_STAR_CAREER_DAILY_CHALLENGE_COUNT = 18; // 每日挑战次数
    const VIP_TYPE_STAR_CAREER_FIVE_CHALLENGE_SWITCH = 19; // 连续五次挑战
    const VIP_TYPE_BATTLE_COUNT = 20; // 血战到底重置次数
    const VIP_TYPE_BATTLE_RECOVER_COUNT = 24; // 血战到底每轮恢复体力次数
    const VIP_TYPE_AUTO_KILL_BOSS              = 26;//自动挑战Boss
    const VIP_TYPE_PROFICIENT_TRAIN_NUM         = 43;//专精训练槽位开启最大数量
    const VIP_TYPE_CARDS_TRAINING_COUNT = 46;//球员特训每日次数
    const VIP_TYPE_PERSONAL_BOSS_ADVANCD_GUIDE = 50;//个人boss一键邀请高级明星指导
    const VIP_TYPE_UNLOCK_PERSONAL_BOSS        = 51;//解锁个人boss
    const VIP_TYPE_STADIUM                     = 52;//球馆增加星币收入
    const VIP_TYPE_TITLES                      = 53;//称号
    const VIP_TYPE_STADIUM_AD                  = 54;//球馆招商广告位上限
    const VIP_TYPE_STADIUM_SCREEN              = 55;//球馆大屏等级上限
    const VIP_TYPE_STADIUM_ROOM                = 56;//球馆更衣室等级上限
    const VIP_TYPE_TEAM_DEFENSE_FREE_NUM       = 57;//球队保卫战免费体力
    const VIP_TYPE_TRAIN_STAGE_ENERGY_BUY_NUM  = 58;//征程训练赛碾压
    const VIP_TYPE_SEASON_ALLSTAR_VOTE_BUY_NUM  = 59;//赛季全明星每日投票数
    const VIP_TYPE_PERSONAL_BOSS_ENERGY_LIMIT   = 60;//个人BOSS体力恢复上限
    const VIP_TYPE_COACH_PERSONAL_BOSS_ENERGY_LIMIT   = 61;//教练个人BOSS体力恢复上限
    const VIP_TYPE_COACH_PERSONAL_BOSS_BUY_NUM   = 62;//教练个人BOSS单日购买额外击杀次数上限
    const VIP_TYPE_CARD_SHOP_REWARD_HUNDRED   = 63;//奖励卡包百连抽
    const VIP_TYPE_WISH_CARD_SHOP             = 64;//许愿卡包次数(许愿成功有效期内的卡包数)
    const VIP_TYPE_STAGE_TRAIN_FIGHT          = 65;//征程拉练每日挑战次数
    const VIP_TYPE_SEASON_STAGE_POWER_BUY_TIMES   = 66;//赛季闯关每天购买体力次数上限
    const VIP_TYPE_ARENA_FREE_TIMES   = 67;//竞技场每日免费次数
    const VIP_TYPE_BOSS_MOOD       = 76;//人气挑战加人气
    const VIP_TYPE_BOSS_MOOD_NUM   = 77;//人气挑战加次数
    const VIP_TYPE_PINNACLE_SPORTS_FREE_NUM  = 78;//巅峰竞技场免费次数
    const VIP_TYPE_PINNACLE_SPORTS_FIGHT_NUM  = 79;//巅峰竞技场战斗次数
    const VIP_TYPE_BUY_MORE_LADDER_MATCH_TIMES    = 80;//购买天梯赛挑战次数
    const VIP_TYPE_STAGE_POWER                    = 81;//征程训练赛体力上限

    const VIP_LIMIT_CHECK_LEVEL = 15;//限制查看vip等级

    //BOSS
    const VIP_TYPE_BOSS_PERSONAL   = 72;//个人boss扫荡次数




    /**
     * vip特权
     * @param $vipPrivilegeId
     * @param $vipId
     * @return int
     * @throws Exception
     */
    public function vvip($vipPrivilegeId, $vipId) {
        $vipPrivilege = Static_Data::getVipPrivilegeInfo($vipPrivilegeId);
        if (!isset($vipPrivilege['vip'.$vipId])) {
            return 0;
        }
        return $vipPrivilege['vip'.$vipId];
    }

    /**
     * vip 特权开启等级
     * @param $id
     * @return array|int|mixed
     * @throws Exception
     */
    public function startVip($id){
        $maxLevel = Static_Data::getMaxVipLevel();
        $startLevel = $maxLevel;
        $vipPrivilege = Static_Data::getVipPrivilegeInfo($id);
        for($i=0 ;$i<=$maxLevel;$i++){
            if(isset($vipPrivilege['vip'.$i]) && (int)$vipPrivilege['vip'.$i]){
                $startLevel = $i;
                break;
            }
        }
        return $startLevel;
    }

    /**
     * VIP中心
     * @param int $vipLevel
     * @return array|int
     * @throws Exception
     */
    public function home($vipLevel = 0){
        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('vip', 'vip_exp'));
        $playerVipLevel = isset($playerInfo['vip']) ? $playerInfo['vip'] : 0;
        //获取VIP最高等级
        $maxLevel = Static_Data::getMaxVipLevel();
        //超过15级,最多只能查看+1级
        if($playerVipLevel < self::VIP_LIMIT_CHECK_LEVEL){
            $maxLevel = self::VIP_LIMIT_CHECK_LEVEL;
        }else if ($playerVipLevel < $maxLevel){
            $maxLevel = $playerVipLevel + 1;
        }
        //默认等级(前端传值)
        if (empty($vipLevel)) {
            $vipLevel = $playerInfo['vip'] ? $playerInfo['vip'] : 1;
        }
        //超过可查看的最大等级
        if($vipLevel > $maxLevel){
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        //VIP详情 （设置最低1级）
        $vipInfo = Static_Data::getVipInfo($playerInfo['vip'] ? $playerInfo['vip'] : 1);
        $currentLevelMaxExp = 0;
        if($playerInfo['vip']) {
            $currentLevelMaxExp = $vipInfo['max_exp'];
        }
        //最高等级限制
        $isTopLevel = $playerInfo['vip'] >= $maxLevel ? true : false;
        //下一等级经验值（固定值）
        $nextVipInfo = Static_Data::getVipInfo($isTopLevel ? $playerInfo['vip'] : $playerInfo['vip']+1);
        //vip最高等级限制
        if ($vipLevel >= $maxLevel) {
            $vipLevel = $maxLevel;
        }
        //vip等级奖励 (根据前端传值显示不同的奖励)
        $vipPrivilegeType = 0;
        $vipLevelInfo = Static_Data::getVipInfo($vipLevel);
        $levelReward = Static_Data::getRewardDetailInfo($vipLevelInfo['reward_detail_id']);
        //可购买礼包详情
        $giftReward = Static_Data::getRewardDetailInfo($vipLevelInfo['gift_reward_detail_id']);
        //vip等级对应奖励领取时间
        $playerVipInfo = $this->redis->getPlayerVip($this->uid, $vipLevel, array('reward_time', 'buy_gift_time'));
        //vip特权
        $vipPrivilegeList = Static_Data::getVipPrivilegeList($vipPrivilegeType);
        $privilege = array();
        foreach ($vipPrivilegeList as $privilegeInfo) {
            $value = $privilegeInfo['vip'.$vipLevel];
            if ($value > 0) {

                $name = sprintf($privilegeInfo['intro'], $value);
                if(in_array($privilegeInfo['id'], [self::VIP_TYPE_STADIUM])){
                    $name .= "%";
                }
                $privilege[] = array(
                    'name' => $name,
                );
            }
        }
        //更新玩家vip最后查看时间
        $lastCheckTime = Redis("Player")->getPlayerCheckTime($this->uid, 'vipPrivilege');
        if(empty($lastCheckTime)){
            //更新红点
            M('User_Flag')->triggerFlag($this->uid, 'vipPrivilege');
        }
        Redis("Player")->setPlayerCheckTime($this->uid, 'vipPrivilege', $nowTime, $this->playerExpireTime);
        $result = array(
            'current_vip_level' => $playerInfo['vip'],
            'current_vip_exp' => $playerInfo['vip_exp'] - $currentLevelMaxExp,
            'max_level' => $maxLevel,
            'level' => $vipLevel,
            'level_max_exp' => $vipLevelInfo['max_exp'],
            'next_vip_exp' => $nextVipInfo['max_exp'] - $currentLevelMaxExp,
            'level_reward' => tt_get_view_rewards($levelReward['awards']),
            'level_reward_time' => !empty($playerVipInfo['reward_time'])?$playerVipInfo['reward_time']:0,
            'gift_cost' => M("User_Payment")->getInitPrice($vipLevelInfo['gift_cost']),
            'gift_cost_type'=>$vipLevelInfo['gift_cost_type'],
            //限购一次
            'gift_limit_num'=>1,
            'gift_reward' => tt_get_view_rewards($giftReward['awards']),
            'buy_gift_time' => !empty($playerVipInfo['buy_gift_time'])?$playerVipInfo['buy_gift_time']:0,
            'privilege' => $privilege,
        );
        return $result;
    }

    /**
     * 获取开关设置
     * @return array
     */
    public function getSetting() {
        $fields = array(
            //self::CP_CARD_GUESS => 'card_guess',
            //self::CP_CARD_FIGHT => 'card_fight',
            //self::CP_CARD_ARENA => 'card_arena',
            // self::CP_CARD_SKIN_SHOW => 'card_skin_show',
            //self::CP_CARD_SHOP_PROTECT_ADD => 'vip_card_shop_add',
            self::VIP_TYPE_AUTO_KILL_BOSS =>"auto_kill_boss",
            //self::VIP_LINEUP_CARD_AUTO_REPLACE_BADGE =>"auto_replace_badge",
            //self::VIP_TYPE_TEAM_DEFENSE_AUTO_FIGHT => 'team_defense_auto_fight'
        );
        $maxLevel = Static_Data::getMaxVipLevel();
        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('level', 'vip'));
        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array_values($fields));
        $list = array();
        foreach ($fields as $id => $field) {
            $vipPrivilege = Static_Data::getVipPrivilegeInfo($id);
            if(empty($vipPrivilege)){
                continue;
            }
            $vipPrivilege['is_open'] = isset($vipPrivilege['vip'.$playerInfo['vip']]) && (int)$vipPrivilege['vip'.$playerInfo['vip']] ? 1 : 0;
            $vipPrivilege['setting_on'] = 0;
            if(isset($playerExtraInfo[$field]) && $playerExtraInfo[$field]) {
                $vipPrivilege['setting_on'] = 1;
            }

            $vipPrivilege['name'] = $vipPrivilege['intro'];
            // if ($id == self::CP_CARD_SHOP_PROTECT_ADD) {
            //    $vipPrivilege['name'] = str_replace("<span>%d</span>", (int)$vipPrivilege['vip'.$playerInfo['vip']], $vipPrivilege['intro']);
            // }
            //开启等级
            $startLevel = $maxLevel;
            for($i=0 ;$i<=$maxLevel;$i++){
                if(isset($vipPrivilege['vip'.$i]) && (int)$vipPrivilege['vip'.$i]){
                    $startLevel = $i;
                    break;
                }
            }
            $vipPrivilege['start_level'] = $startLevel;
            $list[] = $vipPrivilege;
        }

        //按开启等级正序
        if($list){
            $list = tt_array_sort($list, 'start_level', 'SORT_ASC');
        }

        $result = array(
            'list' => $list,
            'vip' => $playerInfo['vip'],
        );
        return $result;
    }

    /**
     * vip设置
     * @param $ids
     * @return array
     * @throws Exception
     */
    public function setting($ids) {
        $this->addLock();
        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('vip'));
        $fields = array(
            //self::CP_CARD_GUESS => 'card_guess',
            // self::CP_CARD_FIGHT => 'card_fight',
            //self::CP_CARD_ARENA => 'card_arena',
            // self::CP_CARD_SKIN_SHOW => 'card_skin_show',
            //self::CP_CARD_SHOP_PROTECT_ADD => 'vip_card_shop_add',
            self::VIP_TYPE_AUTO_KILL_BOSS =>"auto_kill_boss",
            // self::VIP_LINEUP_CARD_AUTO_REPLACE_BADGE =>"auto_replace_badge",
            // self::VIP_TYPE_TEAM_DEFENSE_AUTO_FIGHT => 'team_defense_auto_fight'
        );

        $setting = array();
        foreach ($ids as $id => $value) {
            if(!isset($fields[$id])) {
                E(Constant_Status::PARAM_ERROR);
            }
            $vipPrivilege = Static_Data::getVipPrivilegeInfo($id);
            if(!isset($vipPrivilege['vip'.$playerInfo['vip']]) || empty((int)$vipPrivilege['vip'.$playerInfo['vip']])) {
                continue;
            }
            $setting[$fields[$id]] = $value;
        }

        if(empty($setting)) {
            E(Constant_Status::CP_CARD_VIP_REWARD_LEVEL_NOT_ENOUGH);
        }
        Redis('PlayerExtra')->savePlayerExtra($this->uid, $setting, $this->playerExpireTime);
        // 切换自动挑战Boss
        $killBossField = $fields[self::VIP_TYPE_AUTO_KILL_BOSS];
        if(isset($setting[$killBossField])){
            $extraSetting = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array($killBossField));
            if($setting[$killBossField] != intval($extraSetting[$killBossField])){
                M("User_Boss")->addAutoList($setting[$killBossField]);
            }
        }
        $result = array(
            'list' => $setting,
        );
        return $result;
    }

    /**
     * 领取vip等级对应的奖励
     * @param int $vipLevel
     * @return bool|int
     * @throws Exception
     */
    public function receivePrivilegeReward($vipLevel = 1){
        $this->addLock();
        $vipInfo = Static_Data::getVipInfo($vipLevel);
        if (empty($vipInfo) || empty($vipInfo['reward_detail_id'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('vip', 'vip_exp'));
        $currentVipLevel = (int)$playerInfo['vip'];
        if ($currentVipLevel < $vipLevel) {
            E(Constant_Status::CP_CARD_VIP_REWARD_LEVEL_NOT_ENOUGH);
        }
        $playerVipInfo = $this->redis->getPlayerVip($this->uid, $vipLevel, array('reward_time', 'buy_gift_time'));
        //奖励已领取
        if (!empty($playerVipInfo['reward_time'])) {
            E(Constant_Status::CP_CARD_VIP_REWARD_LEVEL_RECEIVED);
        }
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($vipInfo['reward_detail_id']);
        $exchange = array();
        //VIP奖励
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        $nowTime = tt_time();
        $saveInfo = array(
            'player_id' => $this->uid,
            'vip_level' => $vipLevel,
            'reward_time' => $nowTime,
        );
        $this->redis->setPlayerVip($this->uid, $vipLevel, $saveInfo, $this->playerExpireTime);
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'vipPrivilege');
        $result = array(
            'exchange' => $exchangeResult,
            'level' => $vipLevel,
        );
        return $result;
    }

    /**
     * vip用户奖励可领取数量
     */
    public function privilegeRewardNum(){
        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('vip', 'vip_exp'));
        $vipLevel = (int)$playerInfo['vip'];
        if (!$vipLevel) {
            return 0;
        }
        $vipList = array();
        //vip特权大礼包可领取数量
        $num = 0;
        for ($level=1; $level<=$vipLevel; $level++) {
            $vipList[$level] = Static_Data::getVipInfo($level);
            if(empty($vipList[$level]['reward_detail_id'])) {
                continue;
            }
            $playerVipInfo = $this->redis->getPlayerVip($this->uid, $level, array('reward_time', 'buy_gift_time'));
            //未领奖
            if (empty($playerVipInfo['reward_time'])) {
                $num = $level;
                break;
            }
        }
        return $num;
    }

    /**
     * 获取某个特权最低开放vip等级
     * @param $vipPrivilegeId
     * @return int
     * @throws Exception
     */
    public function getMinUseVipLevel($vipPrivilegeId) {
        $vipPrivilege = Static_Data::getVipPrivilegeInfo($vipPrivilegeId);
        unset($vipPrivilege['id'], $vipPrivilege['name'], $vipPrivilege['type'], $vipPrivilege['sort'], $vipPrivilege['intro']);
        $minLevel = 0;
        foreach ($vipPrivilege as $level => $value) {
            if((int)$value > 0) {
                $minLevel = (int)str_replace('vip', '', $level);
                break;
            }
        }
        return $minLevel;
    }

    /**
     * 购买vip礼包
     * @param $vip
     * @return int
     * @throws Exception
     */
    public function buyPrivilegeGift($vipLevel, $extraParam){
        $this->addLock();
        $vipInfo = Static_Data::getVipInfo($vipLevel);
        if (empty($vipInfo) || empty($vipInfo['gift_reward_detail_id']) || empty($vipInfo['gift_cost'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('vip', 'vip_exp'));
        $currentVipLevel = (int)$playerInfo['vip'];
        if ($currentVipLevel < $vipLevel) {
            E(Constant_Status::CP_CARD_VIP_REWARD_LEVEL_NOT_ENOUGH);
        }
        $playerVipInfo = $this->redis->getPlayerVip($this->uid, $vipLevel, array('reward_time', 'buy_gift_time'));
        //礼包已购买
        if (!empty($playerVipInfo['buy_gift_time'])) {
            E(Constant_Status::CP_CARD_VIP_REWARD_GIFT_BUYED);
        }
        $exchange = array();
        $args = array_merge($extraParam, array(
            'type' => Constant_Param::VIP_LEVEL_GIFT,
            'type_id' => $vipLevel,
            'payment_id' => $vipLevel,
            'num' => $vipInfo['gift_cost'],
            'name' => "vip".$vipLevel."礼包",
            'extra' => $vipInfo['gift_reward_detail_id'],
        ));
        M("User_Payment")->setArgs($args);
        list($payOk, $result) = M('User_Player')->pay($exchange);
        return $result;
    }

    /**
     * vip等级礼包购买成功
     * @param $vipLevel
     * @param $playerId
     * @param array $exchange
     * @return array
     * @throws Exception
     */
    public function addPrivilegeLevelGift($vipLevel, $playerId, $exchange = array()) {
        $nowTime = tt_time();
        $vipInfo = Static_Data::getVipInfo($vipLevel);
        if (empty($vipInfo) || empty($vipInfo['gift_reward_detail_id']) || empty($vipInfo['gift_cost'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $playerInfo = Redis('Player')->getPlayerById($playerId, array('vip', 'vip_exp'));
        $currentVipLevel = (int)$playerInfo['vip'];
        if ($currentVipLevel < $vipLevel) {
            E(Constant_Status::CP_CARD_VIP_REWARD_LEVEL_NOT_ENOUGH);
        }
        $playerVipInfo = $this->redis->getPlayerVip($playerId, $vipLevel, array('buy_gift_time'));
        //已购买
        if (!empty($playerVipInfo['buy_gift_time'])) {
            E(Constant_Status::CP_CARD_VIP_REWARD_GIFT_BUYED);
        }

        $rewardDetailInfo = Static_Data::getRewardDetailInfo($vipInfo['gift_reward_detail_id']);
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        M('Common_Tracer')->setArgs(array(3 => Constant_Param::VIP_LEVEL_GIFT, 4=>$vipLevel));
        $exchangeResult = M('User_Player')->exchange($exchange);
        $this->redis->setPlayerVip($playerId, $vipLevel, array('buy_gift_time'=>$nowTime), $this->playerExpireTime);
        $result = array(
            'exchange'=>$exchangeResult,
            'vip'=>$vipLevel,
        );
        return $result;
    }

    /**
     * 获取某一项特权开启的VIP等级
     * @param $id
     * @return array|int|mixed
     * @throws Exception
     */
    public function startLevel($id){
        $maxLevel = Static_Data::getMaxVipLevel();
        $vipPrivilege = Static_Data::getVipPrivilegeInfo(Model_User_VipPrivilege::VIP_TYPE_AUTO_KILL_BOSS);
        //开启等级
        $startLevel = $maxLevel;
        for($i=0 ;$i<=$maxLevel;$i++){
            if(isset($vipPrivilege['vip'.$i]) && (int)$vipPrivilege['vip'.$i]){
                $startLevel = $i;
                break;
            }
        }
        return $startLevel;
    }


    /**
     * @desc 更新vip未领奖礼包红点
     * @return array
     * @throws Exception
     */
    public function queueUpdateFlag(){
        $result = -1;
        $lastCheckTime = Redis("Player")->getPlayerCheckTime($this->uid, 'vipPrivilege');
        if(empty($lastCheckTime)){
            $result = 0;
        }
        if($result < 0){
            $rewardVip = $this->privilegeRewardNum();
            if($rewardVip > 0 && $rewardVip > $result){
                $result = $rewardVip;
            }
        }
        //更新红点
        M('User_Flag')->setPlayerFlag(['vip_privilege' => $result]);
        $data = array(
            'vip_privilege' => $result,
        );
        Redis()->commitMulti();
        return $data;
    }

    /**
     * 获取某一项特权开启的VIP等级
     * @param $id
     * @return array|int|mixed
     * @throws Exception
     */
    public function privilegeStartLevel($id){
        $maxLevel = Static_Data::getMaxVipLevel();
        $vipPrivilege = Static_Data::getVipPrivilegeInfo($id);
        //开启等级
        $result = array();
        for($i=0 ;$i<=$maxLevel;$i++){
            if(empty($vipPrivilege['vip'.$i])){
                continue;
            }
            if(!isset($result[$vipPrivilege['vip'.$i]])){
                $result[$vipPrivilege['vip'.$i]] = $i;
            }

        }
        return $result;
    }
}