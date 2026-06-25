<?php
class Model_Reload_Player extends Model_Reload_Base {
    /**
     * NBA2.0游戏功能列表
     */
    const FUNC_LIST = array(
        'Player',
        'Lineup',                 //阵容
        'CardShop',               //卡包
        'Achievement',            //成就
        'Honor',                  //荣誉
        'PlayerActivity',         //玩家计数活动
        'ActiveSystem',
        'Cards',                 //玩家卡牌
        'Friends',
        'Message',
        'PlayerBag',
        'PlayerDrop',
        'Season',
        'Stadium',
        'Tactics',               //战术
        'TriggerGift',
        'MonthCard',             //月卡
        'ActivityFund',          //基金
        'Stage',                 //闯关
        'FightPve',              //积分赛
        'TeamSkin',              //球队皮肤
        'TeamIcon',              //球队图标
        'Boss',                  //世界Boss
        'BossPersonal',          //个人Boss
        'CardBook',              //卡册
        'MonthSign',             //月签到活动
        'Wheel',                 //转盘活动
        'Society',               //联盟
        'ActivityInspire',       //球队激励活动
        'Skill',                 //技能
        'Flag',                  //红点
        'Guide',                 //新手引导
        'ActivityJiugongge',     //九宫格活动
        'ActivityGiftTimeLimit', //限时礼包活动
        'ActivityMoment',        //巨星时刻
        'ActivityBoss',         //活动boss
        'CardSkin',             //卡牌皮肤
        'NameMatch',            //冠名比赛
        'ActivityStage',        //活动闯关
        'ActivityPayGear',      //每日特惠
        'ActivityGachapon',     //扭蛋机
        'ActivityAmassFortunes',     //招财进宝
        'Nation',               //全国大赛
        'ActivityBlindBox',     //盲盒
        'Title',                //称号
        'Task',                 //任务
        'PlayerVip',            //VIP等级
        'ActivityChristmas',    //圣诞大战
        'Tower',                //巅峰之路
        'Payment',              //充值
        'ActivityTeamDefense',//球队保卫战
        'Shop',                 //玩家商城限购
        'ShareRelation',        //分享关系
        'ShareInvited',         //被邀请人
        'ActivityNewHand',      //新手任务(新版)
        'ActivityMonopoly',      //强手棋活动
        'ActivityCollectFont',      //集字活动
        'ActivityGather',      //收集活动
        'ActivityGiftChains',      //连锁礼包
        'Advertising',      //广告
        'ActivityLineup',      //活动阵容
        'ActivityStagePassport',      //征程通行证
        'ActivityShootingTraining', //投篮训练
        'ActivityInvest',           //商业投资活动
        'ActivityChequer',        //球员集结活动
        'ActivityResourceScore',  //消耗资源累积积分排名活动
        'ActivityMiningDiamonds',  //开采钻石活动
        'ActivityAnnualAwards',  //最佳阵容评选(年度颁奖典礼)
        'StarHuddle',  //球星抱团
        'ActivityPoker',         //扑克牌投票活动
        'ActivityDoll', //娃娃机乐活动
        'ActivityPassport', //通行证活动
        'ActivityUnionTrain', //联合特训活动
        //'CoachCards',         //教练卡牌
        //'CoachCardShop',      //教练卡包
        //'CoachCardBook',      //教练卡包
        'FanBus',      //球迷巴士
        'ActivityTreasure',//宝藏活动
        'ActivityBigThree',//传奇3v3活动
        'DeadlineSeason', //限时联赛
        'SocietyGvg', //公会战
        'ActivityPumping',//欧气抽活动
        'ActivityFirstPayGift',//首充礼包活动
        'Footprint',//足迹
        'Lease', //卡牌租借
        'SeasonStage',//赛季PVE闯关
        'Arena',//赛季PVE闯关
        'CardStore',//球员卡牌荣誉墙
        'ActivityAuspiciousStar',//吉星高照活动
        'ActivityFlop',//翻牌子活动
        'RedeemCode',//兑换码
        'ActivityMascotGift',//吉祥好物活动
        'Preview',//功能预览
        'Uniform',//球衣
        'ActivityPassportCommon',//通行证通用活动
        'BossMood',//人气boss
        'ActivityDunk',//扣篮大赛
        'ActivityThreePoint',//三分大赛
        'ActivityFundUnion',//基金合集
        'ActivityArmBandit',//心想事成
        'StarCareer',//球星生涯
        'ActivityStarMatch',//球星对对碰
        'Battle',//血战到底
        'PinnacleSports',//巅峰竞技场
        'PassportCommon',//功能通行证
        'PlayerAdBatch',//广告
        'CoachBadge',//教练徽章
        'CoachBadgeShop',//教练徽章卡包
        'Simulate',//模拟战
        'ActivityNewGachapon',//新版扭蛋
        'Ladder',//天梯赛
        'TeamTrain',//密训
    );

    /**
     * 重新加载玩家数据到REDIS
     * @param $loadType
     * @param $playerId
     * @param $serverId
     * @param $expireTime
     */
    public function exec($loadType, $playerId, $serverId, $expireTime) {
        $this->clear();
        self::$staticSid = $serverId;

        if($loadType == 1) {
            //更改redis key有效期
            $funcName = 'expired';
        } else {
            //MySQL拉取数据缓存到redis
            $funcName = 'reload';
        }

        $staticServer = Static_Data::getServerInfo($this->serverId);
        $funList = self::FUNC_LIST;

//        echo $playerId, PHP_EOL;
        $this->setData('period', tt_monday_date_format());
        Redis()->ignoreSync(true);
        //执行逻辑不能调用setPlayerId方法(调用之前已经设置过，且有新的过期时间算法，重新调用会还原新的过期时间)
        foreach ($funList as $func) {
//            $startTime = microtime(true);
            Reload($func)->$funcName($playerId, $expireTime);
            Redis()->commitMulti();
//            $endTime = tt_time(true);
//            echo $func, '->', $funcName, ', time:', $endTime - $startTime, PHP_EOL;
        }
        Redis()->ignoreSync(false);
    }

    protected function expired($playerId, $expireTime) {
        $key = tt_create_rkey(array(Model_Redis_PlayerExtra::TABLE_PLAYER_EXTRA, $playerId));
        $this->redis->expireAt($key, $expireTime);
        //订阅
        $channelTypeList = Static_Data::getSubscriptionChannelTypeList();
        foreach ($channelTypeList as $channelType) {
            $staticList = Static_Data::getSubscriptionList($channelType);
            if(!empty($staticList)) {
                foreach ($staticList as $type => $subscriptionList) {
                    foreach ($subscriptionList as $id) {
                        $key = tt_create_rkey(array(Model_Redis_Player::PLAYER_SUBSCRIPTION, $playerId, $id));
                        $this->redis->expireAt($key, $expireTime);
                        $hasSubscription = Redis('Player')->hasPlayerSubscription($id, $playerId);
                        if(!empty($hasSubscription)) {
                            Redis('Player')->addPlayerSubscriptionList($id, $playerId, $expireTime);
                        }
                    }
                }
            }
        }


        //每日数据
        $date = date('Ymd');
        $key = tt_create_rkey(array(Model_Redis_PlayerExtra::TABLE_PLAYER_DATE, $playerId, $date));
        $this->redis->expire($key, 86400 * 2);

        //查看功能时间
        $key = tt_create_rkey([Model_Redis_Player::PLAYER_LAST_CHECK_TIME, $playerId]);
        $this->redis->expireAt($key, $expireTime);
    }

    protected function reload($playerId, $expireTime) {
        $playerExtra = Dao("Game_PlayerExtra")->findById($playerId);
        Redis('PlayerExtra')->savePlayerExtra($playerId, $playerExtra, $expireTime);

        //订阅
        $playerSubscriptionList = Dao('Game_PlayerSubscription')->query('player_id = ? and state = ?', array($playerId, 1));
        if(!empty($playerSubscriptionList)) {
            foreach ($playerSubscriptionList as $playerSubscriptionInfo) {
                unset($playerSubscriptionInfo['id']);
                Redis('Player')->setPlayerSubscription($playerId, $playerSubscriptionInfo['subscription_id'], $playerSubscriptionInfo, $expireTime);
                Redis('Player')->addPlayerSubscriptionList($playerSubscriptionInfo['subscription_id'], $playerId, $expireTime);
            }
        }

        $date = date('Ymd');
        $playerDate = Dao("Game_PlayerDate")->find("player_id = ? and date = ?", [$playerId, $date]);
        if ($playerDate) {
            unset($playerDate['id']);
            Redis('PlayerExtra')->setPlayerDate($playerId, $date, $playerDate);
        }
    }
}