<?php
/**
 * 行为追踪
 */
class Model_Common_Tracer extends Model_Base {

    /**
     * 参数
     * @var array
     */
    private $args = array();

    const PLAYER_CARDS_GAIN       = 101; //获得卡牌
    const CARD_ADD_STAR           = 103; //玩家卡牌升星
    const CARD_ADD_UPGRADE        = 104; //玩家卡牌升级
    const CARD_ABILITY_CHANGE     = 105; //玩家卡牌战力变化
    const TACTICS_LEVEL_RESET     = 106; //战术等级重置
    const CARD_ADD_DUTY           = 107; //专职
    const CARD_RESET_DUTY         = 108; //专职重置
    const CARD_UNLOCK_DUTY        = 109; //专职解锁阶段
    const CARD_ADD_LEVEL_IMPART   = 110; //卡牌传授（等级）
    const TOWER_FIGHT             = 111; //爬塔挑战
    const LOGOUT                  = 112; //退出登陆日志(前端跳到选区界面，错误码由前端定义)
    const LINEUP_ABILITY_UPGRADE  = 117; //阵容战力提升
    const STAGE_FIGHT             = 120; //关卡挑战
    const CARD_SHOP_GUESS_RECYCLE = 121; //抽卡自动回收卡牌
    const RECEIVE_PVE_DAILY_REWARD = 122;//积分赛领取每日奖励
    const PURCHASE_FIRST_EXTRA_ADD = 123;//首充额外赠送
    const ADD_VIP_EXP              = 124;  //增加vip 经验值
    const KILL_WORLD_BOSS          = 125;  //击杀世界boss
    const CARD_ADD_LEVEL_INHERIT   = 126;//同名卡继承
    const CARD_ADD_FACTOR          = 127;//天赋
    const WHEEL_LUCKDRAW_TYPE       = 128;//转盘
    const PLAYER_HEAD_FRAME         = 129;//获得头像库
    const DEDUCTION_RESOURCE        = 130;//玩家钻石抵扣资源
    const CARD_DISTINT_POINT        = 131; //玩家卡牌分配专精点数
    const CARD_DISTINT_POINT_1      = 132; //玩家卡牌分配专精点数详情1
    const CARD_DISTINT_POINT_2      = 133; //玩家卡牌分配专精点数详情2
    const CARD_DISTINT_POINT_RESET  = 134; //重置玩家卡牌分配专精点数
    const CARD_SET_INHERIT          = 135; //同名卡牌继承
    const KILL_PERSONAL_BOSS       = 136;  //击杀个人boss
    const OPEN_JIUGONGGE_ONE       = 137;  //九宫格活动单次开奖
    const OPEN_JIUGONGGE_ALL       = 138;  //九宫格活动一键开奖
    const PLAYER_PVE_FIGHT         = 140;  //积分挑战赛
    const KILL_ACTIVITY_BOSS       = 141;  //击杀活动boss
    const PLAYER_CARD_SKIN_UP      = 142;  //玩家卡牌装载皮肤
    const GIFT                     = 143;  //送礼物
    const ACTIVITY_STAGE_FIGHT     = 144; //活动关卡挑战
    const NAME_MATCH_BID           = 145; //冠名比赛竞价
    const SHARE_MATCH              = 146; //分享比赛
    const TEAM_DEFENSE_CHALLENGE   = 147; //球队保卫战
    const STAR_HUDDLE_OPEN         = 148; //球星抱团开启
    const FAN_BUS_OPEN             = 149; //球迷巴士开启
    const PLAYER_LOGIN             = 150; //玩家登录
    const TRAIN_STAGE_FIGHT        = 151; //训练赛关卡战斗
    const TRAIN_STAGE_SWEEP        = 152; //训练赛关卡扫荡
    const TRAIN_STAGE_ROLLING      = 153; //训练赛关卡碾压

    const ACTIVITY_TEAM_DEFENSE_COST = 154; //球队保卫战消耗

    const ACTIVITY_INVEST_RISK = 156; //风险投资活动

    const PLAYER_STADIUM_SHOP_REVENUE  = 157;//玩家球馆商店每小时营收

    const KILL_SOCIETY_BOSS       = 158;  //击杀公会boss
    const ACTIVITY_POKER_VOTE              = 159;//扑克牌活动投票
    const ACTIVITY_SHOOTING_TRAINING_LOG       = 160;  //投篮训练获取体力日志
    const QUEUE_RELOAD_PLAYER            = 161;  //队列重载玩家数据
    const COACH_CARD_SHOP_GUESS_RECYCLE = 162; //教练抽卡自动回收卡牌
    const COACH_CARD_ADD_LEVEL_IMPART   = 163; //教练卡牌传授（等级）
    const COACH_CARD_SET_INHERIT        = 164; //同名教练卡牌继承
    const PLAYER_UNIFORM_PIECE_GAIN = 168; //获得球衣碎片
    const PLAYER_UNIFORM_PIECE_COST = 169; //消耗球衣碎片
    const BATTLE_END_BARRIER = 170;//血战到底
    const BOSS_PERSONAL_FIGHT = 171;//个人BOSS战斗

    const UPDATE_QUEUE_STATIC_CACHE_TYPE = 203;//更新守护进程缓存日志

    const RESOURCE_BUY_GIFT = 205; //资源购买礼包
    const PLAYER_COACH_CARDS_GAIN       = 206; //获得教练卡牌
    const COACH_CARD_ADD_UPGRADE        = 208; //玩家教练卡牌升级
    const COACH_CARD_ABILITY_CHANGE     = 210; //玩家教练卡牌战力变化
    const PLAYER_LOGIN_MONTH_SIGN       = 211; //玩家月签到登录天数++
    const BUY_ACTIVITY_GIFT_TIME_LIMIT  = 212; //购买限时礼包
    const MESSAGE_REWARD = 214;//邮件奖励
    const KILL_COACH_PERSONAL_BOSS       = 215;  //击杀教练个人boss

    const PLAYER_PAYMENT_EXCHANGE_TO_CASH = 216; //玩家购买英雄币
    const LEASE_MARKET_CARD_OFFSHELF = 217; //联盟球员市场卡牌下架
    const LEASE_MARKET_CARD_TRANSFER = 218; //联盟球员市场卡牌成交
    const LEASE_MARKET_CARD_FINISH = 219; //联盟球员市场卡牌归队
    const LEASE_MARKET_CARD_MARKET = 220; //联盟球员市场卡牌成交类型(公会||全服)
    const LEASE_MARKET_CARD_RETURN = 221; //联盟球员市场卡牌归还
    const LEASE_MARKET_CARD_RETURN_SYNC = 222; //联盟球员市场卡牌归还失败 同步阵容
    const ACTIVITY_MASCOT_GIFT_OPEN = 223; //吉祥好物开奖
    const ACTIVITY_MASCOT_GIFT_RESET = 224; //吉祥好物重置
    const BOSS_MOOD_FIGHT             = 225; //人气boss挑战
    const CARD_TRAINING             = 226; //球员特训-专精
    const STAR_MATCH_POND_FINISH         = 227;//球星对对碰结算
    const STAR_MATCH_POND_COLLISION      = 228;//球星对对碰-配对
    const PINNACLE_SPORTS_FIGHT         = 229;  //巅峰竞技场挑战
    const PLAYER_COACH_BADGE_PIECE_CONSUME= 230; //消耗教练徽章碎片
    const LADDER_FIGHT         = 231;  //天梯赛挑战
    const CARD_TRAING_LEVEL_UP         = 232;  //卡牌特训升级

    const PLAYER_MOBILE_SMS_CODE  = 300; //零境玩家手机号绑定

    const PLAYER_COACH_BADGE_GAIN       = 413; //获得教练卡牌徽章
    const RECEIVE_PINNACLE_REWARD = 415;//巅峰竞技场领取奖励



    const UES_ITEM_TYPE           = 500;//使用道具类型
    const TRADE_ITEM_TYPE         = 501;//回收或丢弃道具

    const REPAIR_SYS_COST_DIAMOND_TYPE   = 503;//系统扣玩家钻石
    const BUY_ACTIVITY_OPTIONAL_GIFT   = 504;//购买自选礼包
    const FINISH_CARD_TRAIN            = 505;//完成卡牌专精训练
    const UPGRADE_CARD_TRAIN           = 506;//卡牌专精训练升级
    const COACH_CARD_RESET_ALL_FURTHER    = 507; //教练卡牌进修全部重置
    const TEAM_TRAIN_CREATE_ROWS           = 510;//密训生成行数据

    const LINKING_WX_GAME_GIFT_SEND    = 601;//零境微信小游戏礼包发奖

    //触发礼包
    const ACTIVITY_TRIGGER_GIFT = 968;

    //一键领取邮件奖励
    const ONE_KEY_RECEIVE_MESSAGE_REWARD = 969;

    //玩家徽章升级日志
    const BADGE_LEVEL_BUFF_LOG = 983;

    const BADGE_LEVEL_UP = 984;

    //许愿卡包许愿
    const ACTIVITY_WISH_CARD_SHOP_WISH = 993;

    //程序debug类型
    const PROGRAMMER_DEBUG_TYPE = 99999;


    const ADD_RESOURCE  = 1000;  //获得资源
    const COST_RESOURCE = 2000; //消耗资源

    const ADD_CASH_RESOURCE =  199999; //获得英雄币
    const COST_CASH_RESOURCE = 299999; //消耗英雄币

    /**
     * 设置参数
     * @param $args
     * @return $this
     */
    public function setArgs($args) {
        if($args) {
            $this->args = $args;
        }
        return $this;
    }

    /**
     * 重置参数
     * @return $this
     */
    public function resetArgs() {
        $this->args = array();
        return $this;
    }

    /**
     * 获取错误信息
     * @param $type
     * @param $playerId
     * @param $amount
     * @param $refer
     * @param $args
     * @param $isRaw
     * @return bool
     */
    public function trace($type, $playerId, $amount, $refer = 0, $args = array(), $isRaw = false) {
        $module = Yaf_Dispatcher::getInstance()->getRequest()->getModuleName();
        $controller = Yaf_Dispatcher::getInstance()->getRequest()->getControllerName();
        $action = Yaf_Dispatcher::getInstance()->getRequest()->getActionName();
        if($module != 'Index') {
            $controller = $module.'.'.$controller;
        }

        //有些情况需要指定额外的参数
        if($this->args) {
            foreach($this->args as $pos => $arg) {
                if(!isset($args[$pos])) {
                    $args[$pos] = $arg;
                }
            }
        }

        $nodes = C('REDIS.QUEUE_NODES');
        if($nodes) {
            $node = $playerId % count($nodes);
        } else {
            $node = 0;
        }

        $time = tt_time();
        Redis('Tracer')->add($node, $type, $playerId, $amount, $refer, $args, $controller, $action, $time, $isRaw);
    }

    /**
     * 事件分发器
     * @param $data
     * @return bool
     */
    public function dispatch($data) {
        for($i = 1; $i <= 5; $i++) {
            if(isset($data['args'][$i - 1])) {
                $data['arg_'.$i] = $data['args'][$i - 1];
            }
            else {
                $data['arg_'.$i] = 0;
            }
        }
        $data['source'] = $data['controller'] . '.' . $data['action'];
        unset($data['args'], $data['controller'], $data['action']);

        Redis('Tracer')->addLog($data);
        RDB(C('REDIS'))->setSync(false)->commitMulti();

        return true;
    }

    /**
     * 检查来源是否统计
     * @param $resourceType
     * @param $type
     * @param $itemId int 道具id
     * @return bool
     */
    private function checkActionSource($resourceType, $type, $itemId=0) {
        //触发资源消耗活动(只有定义的行为才能触发活动计数)
        $controller = Yaf_Dispatcher::getInstance()->getRequest()->getControllerName();
        $action = Yaf_Dispatcher::getInstance()->getRequest()->getActionName();
        if($controller && $action) {
            $controller = strtolower($controller);
            $action = strtolower($action);
            if($type == 1) {
                $sources = Constant_HashMap::$activityReduceResourceSources;
            } else {
                $sources = Constant_HashMap::$activityRaiseResourceSources;
            }

            //被剔除的行为不参与活动计数
            if ($resourceType == Constant_Param::AWARD_TYPE_ITEM){
                if(isset($sources[$resourceType][$itemId][$controller])) {
                    if($sources[$resourceType][$itemId][$controller] == '*'
                        || isset($sources[$resourceType][$itemId][$controller][$action])) {
                        return false;
                    }
                }
            }else{
                if(isset($sources[$resourceType][$controller])) {
                    if($sources[$resourceType][$controller] == '*'
                        || isset($sources[$resourceType][$controller][$action])) {
                        return false;
                    }
                }
            }
        }
        return true;
    }

    /**
     * 资源消耗或者获得活动
     * @param $type
     * @param $resourceType
     * @param $playerId
     * @param $amount
     * @param $time
     * @return bool
     */
    public function resourceActivity($type, $resourceType, $playerId, $amount, $time) {
        if ($this->checkActionSource($resourceType, $type)) {
            if($type == 1) {
                $activityTypes = array(
                    Constant_Param::ACTIVITY_RESOURCE_COST => $amount,
                );
                $activityRefers = array(
                    Constant_Param::ACTIVITY_RESOURCE_COST => $resourceType,
                );
            } else {
                $activityTypes = array();
                $activityRefers = array();
            }
            $this->activity($activityTypes, $playerId, $time, $activityRefers, tt_monday_date_format());
            return true;
        }

        return false;
    }

    /**
     * 活动
     * @param $types
     * @param $playerId
     * @param $time
     * @param array $typeRefers
     * @param string $weekBatchNo
     */
    public function activity($types, $playerId, $time, $typeRefers = array(), $weekBatchNo = 0) {
        //消耗道具检查来源
        if (isset($types[Constant_Param::ACTIVITY_ITEM_COST_TIMES])) {
            $itemId = !empty($typeRefers[Constant_Param::ACTIVITY_ITEM_COST_TIMES]) ? $typeRefers[Constant_Param::ACTIVITY_ITEM_COST_TIMES] : 0;
            if (!$this->checkActionSource(Constant_Param::AWARD_TYPE_ITEM, 1, $itemId)) {
                unset($types[Constant_Param::ACTIVITY_ITEM_COST_TIMES]);
                if (isset($typeRefers[Constant_Param::ACTIVITY_ITEM_COST_TIMES])) {
                    unset($typeRefers[Constant_Param::ACTIVITY_ITEM_COST_TIMES]);
                }
            }
        }

        if ($types) {
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'updatePlayerActivity', ['player_id' => $playerId, 'types' => $types, 'time' => $time, 'type_refers' => $typeRefers, 'batch_no' => $weekBatchNo]);
            //  M("User_Activity")->setPlayerId(13)->queueUpdatePlayerActivity($types, $time, $typeRefers, $weekBatchNo);
        }
    }

}