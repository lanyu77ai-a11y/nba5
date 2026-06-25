<?php
/**
 * Created by PhpStorm.
 * User: weilai
 * Date: 2016/8/22
 * Time: 19:09
 */
class CronjobController extends Parent_Controller_CliCommon {
    public function init() {
        parent::init();
        C('REDIS.SLAVES', array(C('REDIS.MASTER')));
        C('SOLID_REDIS.SLAVES', array(C('SOLID_REDIS.MASTER')));
    }

    /**
     * 每小时0点任务
     * @return void
     */
    public function everyHourZeroAction() {
        $hour = (int)date("H", tt_time());
        if ($hour == 0){
            //经历2个周四的服务器活动
            Static_ResetData::everyZeroActivity();
        }
        M('User_Season')->cronUpdateLevel();
        //生成活跃系统任务
        M('User_ActiveSystem')->generateInitTask();
        //每小时刷新榜单
        M('User_Rank')->cronUpdateRank();
        $week = (int)date('N');
        //定时刷新玩法商城（暂无商城需要刷新）
        $typeList = Static_Data::getShopTypeList();
        foreach ($typeList as $type){
            $typeConf = Static_Data::getShopType($type);
            //不支持系统刷新
            if(empty($typeConf['fresh_hour'])){
                continue;
            }
            if(!empty($typeConf['fresh_week']) && is_array($typeConf['fresh_week'])){//周刷
                if(!in_array($week, $typeConf['fresh_week'])){
                    continue;
                }
            }

            if(in_array($hour, $typeConf['fresh_hour'])){//时间点刷
                M("User_Shop")->freshTypeShop($type);
                Redis()->commitMulti();
            }

            if (Redis('Shop')->delTypeShopPlayerFreshCount($type, $typeConf)) {
                Redis()->commitMulti();
            }
        }
        //重置每日每周每月礼包
        M("User_ActivityGift")->cronResetActivityLoopGift();
        //刷新世界boss
        M('User_Boss')->cronFreshWorldBoss();
        //周一0点
        if($week == 1 && $hour == 0){
            //积分挑战赛发奖
            M('User_FightPve')->cronSendPvePointsReward();
            //爬塔星数排行奖励
            M('User_Tower')->cronSendTowerRankReward();
        }

        if ($hour == 0){
            //脚本生成联盟采购礼包
            M('User_Society')->cronCreatePurchaseGift();
            //更新名宿殿堂池
            M('User_Shop')->cronFreshSuperLottery();
            //更新教练名宿殿堂池
            M('User_Shop')->cronFreshCoachSuperLottery();
        }

        //巨星时刻活动结算
        M('User_ActivityMoment')->cronActivityMomentFinish();

        //订阅定时推送给玩家爱
        M('User_Player')->cronSendSubscription();

        //活动boss结算发奖
        M('User_Boss')->cronFinishActivityBoss();

        //赛季直播热度榜发奖
        M('User_SeasonLink')->cronHeatRankReward();

        //赛季直播推荐赛事
        M('User_SeasonLink')->cronCreateRecommend();

        //冠名比赛结算
        M('User_NameMatch')->cronFinishNamebid();

        //球队保卫战等级排行发奖
        M('User_ActivityTeamDefense')->cronActivityTeamDefenseRankReward();

        //球队保卫战等级发奖
        M('User_ActivityTeamDefense')->cronActivityTeamDefenseLevelReward();

        //圣诞大战排行榜发奖
        M('User_ActivityChristmas')->cronActivityChristmasRankReward();

        //全明星排行榜发奖
        M('User_ActivityAllStar')->cronSendRankReward();

        //投篮训练活动榜单发奖
        M('User_ActivityShootingTraining')->cronActivityShootingTrainingRankReward();

        //发放年度颁奖典礼排行奖励
        M("User_AnnualAwards")->cronSendRankReward();
        //年度颁奖典礼评选结果
        M("User_AnnualAwards")->cronSelectResults();

        //赛季全明星球员池生成
        M('User_SeasonAllStar')->cronCreateMemberPool();

        //消耗资源累积积分排行榜活动-结算并发奖
        M('User_ActivityResourceScore')->cronFinishActivityResScore();
        //球员集结活动-结算并发奖
        M('User_ActivityChequer')->cronFinishActivityChequer();

        //发放卡包奖励
        M('User_Activity')->cronSendCardShopReward();
        //发放已过期许愿卡包奖励
        M('User_WishCardShop')->cronSendWishCardShopReward();

        //结算单周公会BOSS排名奖励
        if($week == 1){
            M('User_SocietyBoss')->cronFinishPeriodSocietyBoss();
        }

        //球星抱团发放排名奖励
        M('User_StarHuddle')->cronSendRankReward();

        //联合特训活动-结算并发奖
        M('User_ActivityUnionTrain')->cronSendRankReward();
        //发放教练卡包奖励
        M('User_Activity')->cronSendCoachCardShopReward();
        //收集活动-结算并发奖
        M('User_ActivityGather')->cronSendRankReward();
        //宝藏活动排行榜发奖
        M('User_ActivityTreasure')->cronActivityTreasureRankReward();

        if($hour == 2){
            //联盟打造未领奖发放邮件奖励
            M('User_Society')->cronSendForgeReward();
        }

        //球迷巴士发放排名奖励
        M('User_FanBus')->cronSendRankReward();
        //公会战  联盟榜发奖
        M('User_SocietyGvg')->cronSendSocietyGvgRankReward();
        //公会战  小队榜发奖
        M('User_SocietyGvg')->cronSendSocietyGvgTeamRankReward();
        //传奇3v3活动
        M('User_ActivityBigThree')->cronActivityBigThreeRankReward();
        //欧气抽行榜发奖
        M('User_ActivityPumping')->cronActivityPumpingRankReward();
        //系统检查租借卡牌归队
        M('User_Lease')->cronReturnLeaseCards();
        //竞技场拉取战力列表玩家
        M('User_Arena')->cronPlayerAbilityList();
        //跨服竞技场发奖
        M('User_Arena')->cronArenaLevelReward();
        M('User_Arena')->cronArenaRankReward();

        if($hour == 0){
            //系统处理玩家注销账号申请
            M("User_Home")->cronDealApplyLogoff();
        }
        //结算翻牌子活动并发奖
        M('User_ActivityFlop')->cronFinishActivityFlop();
        //人气boss排行榜发奖
        M('User_BossMood')->cronBossMoodRankReward();
        //巅峰竞技场排行榜发奖
        M('User_PinnacleSports')->cronPinnacleSportsRankReward();
    }

    /**
     * 30秒计划任务
     * @return void
     */
    public function second30Action() {
        //自动击杀boss
        M('User_Boss')->cronAutoKillWorldBoss();
        //自动击杀世界boss
        M('User_Boss')->cronAutoKillActivityBoss();
        //圣诞大战战斗
        M('User_ActivityChristmas')->cronActivityChristmasFight();
        //全明星大战战斗
        M('User_ActivityAllStar')->cronFight();
    }

    /**
     * 10秒计划任务
     * @return void
     */
    public function second10Action() {
        M('User_Season')->cronGetFightResult();
        //圣诞大战获取战斗比分
        M('User_ActivityChristmas')->cronChristmasGetFightResult();
        //全明星大战战斗比分
        M('User_ActivityAllStar')->cronFightResult();
    }

    /**
     * 60秒计划任务
     * @return void
     */
    public function second60Action(){
        M('User_Activity')->cronUpdateActivity();
        M('User_Message')->cronUpdateMessageList();
        //脚本选盟主继承人
        M('User_Society')->cronChooseSocietyInherit();
        //系统预约红包推送
        M('User_RedPacket')->cronSysNotify();
    }

    /**
     * 定时器任务5秒
     */
    public function timerAction() {
        M('Common_Timer')->dispatch();

        //ws服务器状态
        M('User_Flag')->isBusy();

        //全明星评选结果
        M("User_ActivityAllStar")->cronSelectionResults();

        //全明星生成球队阵容
        M("User_ActivityAllStar")->cronTeamLineup();
    }

    /**
     * 2分钟计划任务
     * @return void
     */
    public function minute2Action(){
        //范特西更新所有直播房间比分
        M('User_FantasyRoom')->cronUpdateScore();

        //范特西房间结算检测
        M('User_FantasyRoom')->cronCheckFinishRooms();

        //范特西房间结算
        M('User_FantasyRoom')->cronFinishRooms();

        //范特西房间关闭
        M('User_FantasyRoom')->cronCloseRooms();
        //扑克牌结算
        M('User_ActivityPoker')->cronActivityRoundFinish();
        //系统检查卡牌租借成交
        M('User_Lease')->cronFinishLeaseCardBid();
    }

    /**
     * 每5分钟运行一次
     */
    public function minute5Action() {
        //清理在线玩家
        M('User_Player')->cronClearOnlinePlayer();
        //活动boss
        M('User_Boss')->cronCreateActivityBoss();

        //赛季全明星-阵容确定
        M('User_SeasonAllStar')->cronFightLineup();

        //公会战小队解散
        M('User_SocietyGvg')->cronDismissTeam();
    }

    /**
     * 10分钟任务
     */
    public function minute10Action(){
        //世界boss结算
        M('User_Boss')->cronFinishWorldBoss();
        //赛季比赛结束检测
        M('User_Season')->cronSeasonFinishCheck();
        //周日推荐比赛
        M('User_SeasonLink')->cronSundayCreateRecommend();
        //公会战荣誉发放
        M('User_SocietyGvg')->cronSendHonor();
    }

    /**
     * 每日任务
     */
    public function everyDayAction(){
        //付费月签到补发奖励
        M("User_MonthSign")->cronSendReward();
        //活动月卡补发奖励
        M("User_MonthCard")->cronSendActivityMonthCardReward(Constant_Param::ACTIVITY_TYPE_MONTH_CARD);
        //扑克牌活动月卡补发奖励
        M("User_MonthCard")->cronSendActivityMonthCardReward(Constant_Param::ACTIVITY_POKER);
        //计算本服除新手段位的玩家数
        M("User_Footprint")->cronStatServerPlayerNum();
    }

    /**
     * @desc 刷新广告奖励
     */
    public function refreshAdRewardAction(){
        return false;
    }

    /**
     * @desc 更新范特西房间列表
     */
    public function updateFantasyRoomListAction(){
        M('User_FantasyRoom')->cronUpdateFantasyRoomList();
    }

    /**
     * 战斗任务分配
     */
    public function seasonFightTaskAction() {
        M('User_Season')->cronSeasonFightTask();
    }

    /**
     * @desc 更新比分
     */
    public function seasonUpdateMatchScoreAction(){
        M('User_Season')->cronSeasonUpdateMatchScore();
    }

    /**
     * @desc 创建限时联赛
     */
    public function cronCreateDeadlineSeasonAction(){
        M('User_DeadlineSeason')->cronCreatePeriodSeason();
        M('User_DeadlineSeason')->cronReleasePeriodSeasonLineup();
    }


    /**
     * 周四1点后 检查是否有合服任务
     */
    public function mergeServerAction(){
        $week = (int)date('N');
        $hour = (int)date("H", tt_time());
        if($week == 4 && $hour >= 1){
            M('Merge_Player')->cronCheckMergeServer();
        }
    }
}