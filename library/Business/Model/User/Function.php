<?php
/**
 * 功能开关系统
 * Created by PhpStorm.
 * User: weilai
 * Date: 2023/07/18
 * Time: 16:10
 */
class Model_User_Function extends Model_User_Base {
    const TYPE_COMMON = 1;  //通用类型(默认开启)
    const TYPE_LEVEL = 2;   //球队等级类型
    const TYPE_TASK = 3;   //主线任务等级类型
    const TYPE_STAGE = 4;   //主线关卡类型
    const TYPE_SEASON_LEVEL = 5;   //当前段位
    const TYPE_CARD_STORE_LEVEL = 6;   //球馆荣誉室底蕴等级

    const SWITCH_BIND_MOBILE = 'bind_mobile';               //绑定手机号标志
    const SWITCH_STADIUM = 'stadium';                       //球馆
    const SWITCH_BG_MUSIC = 'bg_music';                     //背景音乐开关
    const SWITCH_DRAW_ANIMATION = 'draw_animation';         //抽包动画开关
    const SWITCH_GAME_MUSIC = 'game_music';                 //背景音效开关
    const SWITCH_LIVE_MATCH = 'live_match';                 //比赛动画开关
    const SWITCH_IOS_PAY = 'ios_pay';                       //IOS充值开关(1=开启 0=关闭)
    const SWITCH_NBA_LOGO = 'nba_logo';                     //IOS充值开关(1=开启 0=关闭)
    const SWITCH_STAGE = 'stage';                           //征程开关
    const SWITCH_SEASON = 'season';                         //赛季
    const SWITCH_PVE = 'pve';                               //挑战赛
    const SWITCH_TOWER = 'tower';                           //巅峰之路
    const SWITCH_BOSS = 'boss';                             //BOSS
    const SWITCH_CARD_LEVEL = 'card_level';                 //卡牌升级
    const SWITCH_CARD_STAR = 'card_star';                   //卡牌升星
    const SWITCH_CARD_POINT = 'card_point';                 //卡牌属性加点
    const SWITCH_SOCIETY = 'society';                       //公会
    const SWITCH_ADVERTISING = 'advertising';               //广告
    const SWITCH_TITLE = 'title';                           //称号屏蔽字
    const SWITCH_MATCH_CHAT = 'match_chat';                 //比赛聊天
    const SWITCH_FANTASY = 'fantasy';                       //范特西
    const SWITCH_FLAG_CLOSE = 'red_flag';                   //红点是否关闭
    const SWITCH_TOWER_PASSPORT = 'tower_passport';                   //巅峰之路通行证
    const SWITCH_BOSS_PERSONAL_PASSPORT = 'boss_personal_passport';                   //个人BOSS通行证
    const SWITCH_BOSS_PERSONAL = 'boss_personal';                   //个人BOSS开关
    const SWITCH_NATION = 'nation';                         //全国大赛开关
    const SWITCH_STAGE_TRAIN = 'stage_train';               //征程训练赛开关
    const SWITCH_ADD_DESK = 'add_desk';                     //添加至桌面
    const SWITCH_COACH_CARD_STAR = 'coach_card_star'; //教练卡牌升星
    const SWITCH_DEADLINE_SEASON = 'deadline_season';  //限时联赛
    const SWITCH_COACH = 'coach';  //教练
    const SWITCH_ARENA = 'arena';//竞技场
    const SWITCH_WISH_CARD_SHOP = 'wish_card_shop';//许愿卡包
    const SWITCH_CASH = 'cash';//英雄币
    const SWITCH_SEASON_STAGE = 'season_stage';//赛季闯关
    const SWITCH_CARD_LEASE = 'card_lease';//联盟球员租借市场
    const SWITCH_TASK_GROUP = 'task_group';//任务组
    const SWITCH_SOCIETY_CHAT = 'society_chat';                 //联盟聊天
    const SWITCH_CARD_TRAIN = 'card_train';                 //卡牌专精训练
    const SWITCH_FAMOUS_SUPPER = 'famous_supper';//名人堂
    const SWITCH_PREVIEW = 'preview';//功能预览
    const SWITCH_UNIFORM = 'uniform';//球衣
    const SWITCH_BOSS_MOOD = 'boss_mood';//人气boss
    const SWITCH_CARD_TRAINING = 'card_training';//专精
    const SWITCH_STAR_CAREER = 'star_career';//球星生涯开关
    const SWITCH_BATTLE = 'battle';//血战到底开关
    const SWITCH_PINNACLE_SPORTS = 'pinnacle_sports';//巅峰竞技场普通(入口)
    const SWITCH_PINNACLE_SPORTS_3V3 = 'pinnacle_sports_3v3';//巅峰竞技场3v3
    const SWITCH_COACH_BADGE = 'coach_badge';//教练徽章
    const SWITCH_CHANGE_ACCOUNT = 'change_account';//切账号
    const SWITCH_PAYMENT_STATUS = 'payment_status';//支付开关
    const SWITCH_REG_STATUS = 'reg_status';//创角开关
    const SWITCH_AD            = 'ad';//广告
    const SWITCH_SIMULATE_FIGHT = 'simulate_fight';//模拟战
    const SWITCH_LADDER = 'ladder';//模拟战
    const SWITCH_SKILL = 'skill';//球员技能
    const SWITCH_COACH_CARD_BOOK = 'coach_card_book';//教练图鉴

    const SWITCH_CARD_MASTERY = 'card_mastery';//球员专精
    const SWITCH_TEAM_TRAIN = 'team_train';//密训

    /**
     * 判断功能是否开启
     * @param $identify
     * @param $playerId
     * @param $channel
     * @param $subChannel
     * @return bool
     * @throws Exception
     */
    public function isOpen($identify, $playerId = 0, $channel = "", $subChannel = '') {
        if (!$playerId) {
            $playerId = $this->uid;
        }
        $staticFunction = Static_Data::getFunctionInfo($identify);
        if(empty($staticFunction['state'])) {
            return false;
        }

        //如果有开服时间限制
        if (!empty($staticFunction['open_server_day']) && !empty($this->serverId)){
            $serverInfo = Static_Data::getServerInfo($this->serverId);
            if(!empty($serverInfo['start_time'])){
                $date = strtotime(date('Ymd'));
                $startDate = strtotime(date('Ymd', $serverInfo['start_time']));

                if ($date < ($startDate + ($staticFunction['open_server_day'] - 1)*86400)){
                    return false;
                }
            }
        }

        switch ($staticFunction['type']) {
            case self::TYPE_LEVEL:
                $player = Redis('Player')->getPlayerById($playerId, ['level']);
                if ($player['level'] >= $staticFunction['type_param']) {
                    return true;
                }
                break;
            case self::TYPE_TASK:
                $playerTask = Redis('Task')->getTask($playerId, ['task_id']);
                if ($playerTask['task_id'] > $staticFunction['type_param']) {
                    return true;
                }
                break;
            case self::TYPE_STAGE:
                $playerStage = Redis('Stage')->getPlayerStageInfo($playerId, ['last_stage_id']);
                if ($playerStage['last_stage_id'] >= $staticFunction['type_param']) {
                    return true;
                }
                break;
            case self::TYPE_CARD_STORE_LEVEL:
                $playerStore = Redis('CardStore')->getPlayerStore($playerId);
                if(empty($playerStore['level'])){
                    $playerStore['level'] = 1;
                }
                if ($playerStore['level'] >= $staticFunction['type_param']) {
                    return true;
                }
                break;
            case self::TYPE_COMMON:
                $playerInfo = Redis('Player')->getPlayerById($playerId, ['channel', 'sub_from']);
                //未登录用户指定channel
                if(empty($playerInfo['channel']) && $channel){
                    $playerInfo['channel'] = $channel;
                }
                //零境二级渠道
                if($playerInfo['channel'] == 'linking'){
                    $subChannel =  $subChannel?$subChannel:$playerInfo['sub_from'];
                    $subFroms = explode("|", $subChannel);
                    if(count($subFroms) == 2){
                        $playerInfo['channel'] = $subFroms[0];
                    }
                }
                if(!empty($staticFunction['extra'])){
                    $extras = json_decode($staticFunction['extra'], true);
                    if ($subChannel && isset($extras[$subChannel])) {
                        return $extras[$subChannel];
                    }
                    if (isset($extras[$playerInfo['channel']])) {
                        return $extras[$playerInfo['channel']];
                    } else {
                        $channelList = array_keys($extras);
                        return in_array($playerInfo['channel'], $channelList);
                    }
                }
                return true;
            case self::TYPE_SEASON_LEVEL://当前段位
                $playerSeason = Redis('Season')->getPlayerSeasonInfo($this->uid, Model_User_Season::COMMON_TYPE, ['level']);
                $playerSeason['level'] = !empty($playerSeason['level']) ? $playerSeason['level'] : 1;
                if ($playerSeason['level'] >= $staticFunction['type_param']) {
                    return true;
                }
                break;
            default:
                return true;
        }
        return false;
    }

    /**
     * 开关登录数据返回
     * @return int[]
     */
    public function getLoginInfo() {
        $player = Redis('Player')->getPlayerById($this->uid, ['level']);
        $playerStage = Redis('Stage')->getPlayerStageInfo($this->uid, ['last_stage_id', 'last_chapter_id']);

        return [
            'level'      => (int)$player['level'],
            'stage_id'   => (int)$playerStage['last_stage_id'],
            'chapter_id' => (int)$playerStage['last_chapter_id'],
            'task_id'    => 0,//todo::任务进度
        ];
    }

    /**
     * 是否要绑定手机(state为1则绑定功能开启，渠道是否开放根据extra中channel的值)
     * @return bool
     */
    public function isBindMobile() {
        $staticFunction = Static_Data::getFunctionInfo(self::SWITCH_BIND_MOBILE);
        $state = !empty($staticFunction['state']) ? $staticFunction['state'] : 0;
        if ($state && !empty($staticFunction['extra'])) {
            $extras = json_decode($staticFunction['extra'], true);
            $channelList = array_keys($extras);
            $player = Redis('Player')->getPlayerById($this->uid, ['channel']);
            if (in_array($player['channel'], $channelList)) {
                return $extras[$player['channel']];
            }
        }
        return $state;
    }

    /**
     * 获取开关默认值
     * @param $identify
     * @return int
     */
    public function getDefault($identify) {
        $staticFunction = Static_Data::getFunctionInfo($identify);
        if(!empty($staticFunction['state'])) {
            return (int)$staticFunction['type_param'];
        }
        return 0;
    }

    /**
     * [errMsgFormatter 功能未开启提示语]
     * @param $id
     * @param $simple 简约模式, 优先判定球队等级，其次开服几天
     * @Time: 2025/3/26   11:27
     */
    public function errMsgFormatter($id, $simple=false){
        $functionRow = Static_Data::getFunctionRow($id);
        $msg = '';
        switch ($functionRow['type']){
            case self::TYPE_TASK://提示语：还差多少个主线任务

                break;
            case self::TYPE_LEVEL://提示语：球队等级+[开服几天]
                if($simple){
                    $playerInfo = Redis('Player')->getPlayerById($this->uid, ['level']);
                    if ($functionRow['type_param'] > (int)$playerInfo['level']) {
                        list($teamErrMsg) = explode(' ', $functionRow['err_msg']);
                        $msg = $teamErrMsg;
                        break;
                    }
                    //开服天数
                    if (!empty($functionRow['open_server_day']) && !empty($this->serverId)){
                        $serverInfo = Static_Data::getServerInfo($this->serverId);
                        if(!empty($serverInfo['start_time'])){
                            $date = strtotime(date('Ymd'));
                            $startDate = strtotime(date('Ymd', $serverInfo['start_time']));
                            if ($date < ($startDate + ($functionRow['open_server_day'] - 1)*86400)){
                                list(, $serverErrMsg) = explode(' ', $functionRow['err_msg']);
                                $msg = $serverErrMsg;
                                break;
                            }
                        }
                    }
                }else{
                    $msg = $functionRow['err_msg'];
                }
                break;
            default:
                $msg = $functionRow['err_msg'];
                break;
        }
        //快捷开启:策划 不需要额外提示
        if(!empty($functionRow['shortcut_id']) && !$simple){
            //$msg .= $functionRow['shortcut_err_msg'];
        }
        return $msg;
    }
}
