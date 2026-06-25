<?php
/**
 * Created by PhpStorm.
 * User: weilai
 * Date: 2022/12/05
 * Time: 14:03
 */
class RepairController extends Parent_Controller_CliCommon {
    public function init() {
        parent::init();
        C('REDIS.SLAVES', array(C('REDIS.MASTER')));
        C('SOLID_REDIS.SLAVES', array(C('SOLID_REDIS.MASTER')));
    }

    /**
     *
     * @return void
     */
    public function mainTaskAction() {
        M('Repair_Player')->mainTask();
    }

    /**
     * @return void
     */
    public function mainTaskActivityAction() {
        M('Repair_Player')->mainTaskActivity();
    }

    /**
     * 戒指修复
     * @return void
     */
    public function honorRingAction() {
        M('Repair_Player')->honorRing();
    }

    /**
     * @return void
     */
    public function firstServerAction() {
        M('Repair_Player')->firstServer();
    }

    /**
     * 球馆修复
     * @return void
     */
    public function stadiumAction() {
        M('Repair_Player')->delStadium();
    }

    /**
     * 新手奖励补发
     * @return void
     */
    public function newComerRewardAction() {
        M('Repair_Player')->newComerReward();
    }

    /**
     * 积分赛补发单周奖励
     */
    public function pvePeriodRewardAction(){
        M('User_FightPve')->cronSendPvePointsReward();
    }

    /**
     * 系统邮件发送时间变更根据区服设定
     */
    public function messageFlagAction(){
        M('Repair_Player')->messageFlag();
    }

    /**
     * 补充球员比赛数据
     */
    public function saveMatchCardAction(){
        M('Repair_Player')->saveMatchCard();
    }

    /**
     * [stadiumRegInitAction 更衣室默认建造修复脚本]
     */
    public function stadiumRoomBuildAction(){
        M('Repair_Player')->stadiumRoomBuild();
    }

    /**
     * 修复玩家榜单数据
     */
    public function repairHonorRankAction() {
        M('User_Honor')->repairHonorRank();
    }

    /**
     * [stadiumRoomBuildRev 更衣室默认建造修复脚本]
     */
    public function stadiumRoomBuildRevAction(){
        M('Repair_Player')->stadiumRoomBuildRev();
    }

    /**
     * @desc 卡册任务红点触发
     */
    public function cardBookTaskAction(){
        M('Repair_Player')->cardBookTask();
    }

    /**
     * 每日重置改成跟活动
     */
    public function repairActivityTeamDefenseAction(){
        M('Repair_Player')->repairActivityTeamDefense();
    }

    /**
     * [stadiumRemTvAction 删除玩家的转播数据脚本]
     */
    public function stadiumRemTvAction(){
        M('Repair_Player')->stadiumRemTv();
    }

    /**
     * 直播送礼加入赛事类型
     */
    public function seasonLinkMatchTypeAction(){
        M('Repair_Player')->seasonLinkMatchType();
    }


    /**
     * [stadiumFloorBuildAction 地板默认建造修复脚本]
     */
    public function stadiumFloorBuildAction(){
        M('Repair_Player')->stadiumFloorBuild();
    }


    /**
     * @desc 成就等级(新增等级后需要修复)
     */
    public function achievementLevelAction(){
        M('Repair_Player')->achievementLevel();
    }

    public function activityLineupAction() {
        M('Repair_Player')->activityLineup();
    }

    public function activityCoachLineupAction() {
        $params = $this->getParams();
        $types = isset($params['types']) ? $params['types'] : '';
        if(empty($types)){
            echo "参数错误"."\n";
            exit;
        }
        M('Repair_Player')->activityCoachLineup($types);
    }

    /**
     * 赛季matchId改为有序集合，根据比赛开始时间
     */
    public function repairSeasonMatchAction() {
        M('Repair_Player')->repairSeasonMatch();
    }

    /**
     * 赛季下场比赛开始时间
     */
    public function seasonNextMatchAction() {
        M('Repair_Player')->seasonNextMatch();
    }

     /**
     * [stadiumFloorAction 玩家获得的球队图标 转成获得对应的地板]
     * @Author: Lvzhaoxing
     * @Time: 2023/12/26   17:25
     */
    public function stadiumFloorAction(){
        M('Repair_Player')->stadiumFloor();
    }

    /**
     * 修复充值天数活动
     */
    public function paymentDaysAction(){
        M('Repair_Player')->paymentDays();
    }

    /**
     * [stadiumRevenueAction 球馆营收]
     */
    public function stadiumRevenueAction(){
        M('Repair_Player')->stadiumRevenue();
    }

    /**
     * @desc 赛季奖励
     */
    public function seasonRewardAction() {
        M('Repair_Player')->seasonReward();
    }

    /**
     * 修复玩家最近参与赛季数据
     */
     public function seasonPeriodAction() {
         M('Repair_Player')->seasonPeriod();
     }

     public function seasonMatchAction() {
         M('Repair_Player')->seasonMatch();
     }

    /**
     * @desc 修复计数活动返还范特西门票
     */
    public function fantasyReturnItemAction() {
        M('Repair_Player')->fantasyReturnItem();
    }

    /**
     * 范特西比赛关闭退款
     * @return void
     */
    public function fantasyCloseMatchAction() {
        $params = $this->getParams();
        if (empty($params['match_id'])) {
            echo "match_id 必须有值", PHP_EOL;
            exit;
        }
        M('Repair_Fantasy')->closeMatch($params['match_id'], $params['member_id'] ?? 0);
    }

    /**
     * @desc 修复线上老的新手7日活动有效期内的类型
     */
    public function newHandNewSevenTypeAction() {
        M('Repair_Player')->newHandNewSevenType();
    }

    /**
     * 重置一个引导
     */
    public function resetGuideAction() {
        $params = $this->getParams();
        if (empty($params['guide_id'])) {
            echo "guide_id 必须有值", PHP_EOL;
            exit;
        }
        M('Repair_Player')->resetGuide($params['guide_id']);
    }

    /**
     * 全明星生成模拟比赛
     */
    public function allStarFightAction() {
        M('Repair_Player')->allStarFight();
    }

    /**
     * 首充换key
     */
    public function firstPayAction() {
        M('Repair_Player')->firstPay();
    }

    /**
     * 玩家数据过期
     */
    public function playerExpireAction() {
        M('Repair_Player')->expire();
    }


    /**
     * 玩家vip数据落地
     */
    public function playerVipAction() {
        M('Repair_Player')->vip();
    }

    /**
     * 玩家商城限购
     */
    public function playerShopAction() {
        M('Repair_Player')->playerShop();
    }

    /**
     * 长久不登陆数据未过期的玩家过期
     */
    public function expirePlayerAction(){
        M('Repair_Player')->expirePlayer();
    }

    /**
     * 修复过期时间设置太长的活跃玩家
     */
    public function longExpirePlayerAction() {
        M('Repair_Player')->expirePlayer();
        M('Repair_Player')->longExpirePlayer();
    }

    /**
     * 部分玩家数据立即过期并从数据库重新加载
     */
    public function seerReloadPlayerAction(){
        M('Repair_Player')->seerReloadPlayer();
    }

    /**
     * 指定区服玩家数据立即过期并从数据库重新加载
     */
    public function serverReloadPlayerAction() {
        $params = $this->getParams();
        $serverId = $params['server_id'] ?? 0;
        if(empty($serverId) ) {
            echo "参数错误(server_id)";
            exit;
        }
        M('Repair_Player')->serverReloadPlayer($serverId);
    }

    /**
     * 活动阵容数据入库
     */
    public function activityLineupInsetDbAction() {
        M('Repair_Player')->activityLineupInsetDb();
    }

    /**
     * 巅峰之路榜单
     */
    public function insertTowerRankAction() {
        M('Repair_Player')->insertTowerRank();
    }

    /**
     * [resetPlayerStadiumAction 重置玩家球馆]
     * @Author: Lvzhaoxing
     * @Time: 2024/3/12   14:58
     */
    public function resetPlayerStadiumAction(){
        $params = $this->getParams();
        $playerId = $params['player_id'] ?? 0;
        if(empty($playerId) ) {
            echo "参数错误($playerId)";
            exit;
        }
        M('Repair_Player')->resetPlayerStadium($playerId);
    }

    /**
     * @desc 设置玩家联盟主表(切到主redis)
     * @return void
     */
    public function playerSocietyMasterAction() {
        M('Repair_Player')->playerSocietyMaster();
    }

    /**
     * [stadiumShopBuildRev 商店默认建造]
     */
    public function stadiumShopBuildRevAction(){
        M('Repair_Player')->stadiumShopBuildRev();
    }

    /**
     * 球队激励
     */
    public function activityInspireAction(){
        M('Repair_Player')->reloadActivityInspire();

    }

    /**
     * [stadiumSiginAction 修复reload问题key过期时间]
     * @Author: Lvzhaoxing
     * @Time: 2024/3/25   14:59
     */
    public function stadiumSiginAction(){
        M('Repair_Player')->stadiumSigin();
    }

    /**
     * @desc 范特西之王排名
     */
    public function fantasyKingItemRankAction(){
        M('Repair_Fantasy')->fantasyKingItemRank();
    }

    /**
     * 活动数据延期
     */
    public function activityExpireAction() {
        M('Repair_Player')->activityExpire();
    }

    /**
     * 过期玩家数据删除
     */
    public function delExpireDataAction()
    {
        M('Repair_Player')->delExpireData();
    }

    /**
     * 好友延期
     */
    public function friendExpireAction() {
        M('Repair_Player')->friendExpire();
    }



    /**
     * 卡牌替换
     */
    public function changePlayerCardAction()
    {
        $params = $this->getParams();
        $errorCardId = $params['error_card_id'] ?? 0;
        $rightCardId = $params['right_card_id'] ?? 0;
        if(empty($errorCardId) || empty($rightCardId)) {
            echo "参数错误(error_card_id || right_card_id)为空";
            exit;
        }
        M('Repair_Player')->changePlayerCard($errorCardId, $rightCardId);
    }

    /**
     * 修复玩家批次号道具重载
     * @return void
     */
    public function playerBagBatchItemExpireAction() {
        M('Repair_Player')->playerBagBatchItemExpire();
    }

    /**
     * [playerStadiumAdExpireAction 球馆广告商报价延期重载]
     * @Author: Lvzhaoxing
     * @Time: 2024/4/16   13:53
     */
    public function playerStadiumAdExpireAction(){
        M('Repair_Player')->playerStadiumAdExpire();
    }

    /**
     * VIP等级修复
     */
    public function vipLevelAction(){
        $params = $this->getParams();
        $vipExp = isset($params['exp']) ? $params['exp'] : 0;
        M('Repair_Player')->vipLevel($vipExp);
    }

    //征程基金
    public function playerStagePassportExpireAction()
    {
        M('Repair_Player')->playerStagePassportExpire();
    }

     /**
     * 个人Boss缓存延期
     */
    public function reloadBossPersonalAction(){
        M('Repair_Player')->reloadBossPersonal();
    }

    /**
     * 单日充值玩家补发邮件
     */
    public function dayRechargeMessageAction(){
        $params = $this->getParams();
        $selectDay = isset($params['day']) ? $params['day'] : 0;
        $messageId = isset($params['message']) ? $params['message'] : 0;
        $activityId = isset($params['activity']) ? $params['activity'] : 0;
        if(empty($selectDay) || empty($messageId) || empty($activityId)){
            echo "参数错误(day || message || activity)为空"."\n";
            exit;
        }
        M('Repair_Player')->dayRechargeMessage($selectDay, $messageId, $activityId);
    }

    /**
     * @desc 最佳阵容评选结果修复
     */
    public function annualAwardsSelectResultsAction(){
        M("User_AnnualAwards")->repairSelectResults();
    }

    /**
     * 赛季加入全明星玩法
     */
    public function joinSeasonAllStarAction()
    {
        M("Repair_Player")->joinSeasonAllStar();
    }


    /**
     * [stadiumShopAction 球馆商店修复]
     * @Author: Lvzhaoxing
     * @Time: 2024/5/20   11:34
     */
    public function stadiumShopAction(){
        $params = $this->getParams();
        $resetBatch = $params['reset_batch']??20240513;
        $dbResetBatch = $params['db_reset_batch']??20240506;
        $lockBatch = $params['lock_batch']??20240520;
        M("Repair_Player")->stadiumShop($resetBatch, $dbResetBatch, $lockBatch);
    }


    /**
     * 所有玩家过期
     */
    public function clearAllPlayerAction()
    {
        M("Repair_Player")->clearAllPlayer();
    }

    /**
     * 清理未过期也长久未登陆的玩家
     */
    public function clearNoLoginPlayerAction()
    {
        M("Repair_Player")->clearNoLoginPlayer();
    }

    /**
     * 缩短玩家过期时间
     */
    public function shortExpirePlayerAction()
    {
        M("Repair_Player")->shortExpirePlayer();
    }

    /**
     * 修复玩家订阅列表
     * @return void
     */
    public function repairSubscriptionAction() {
        M("Repair_Player")->repairSubscription();
    }

    /**
     * 归还玩家集结币回收数量
     */
    public function activityChequerItemAction() {
        $params = $this->getParams();
        $activityId = isset($params['activity_id']) ? $params['activity_id'] : 0;
        $itemId = isset($params['item_id']) ? $params['item_id'] : 0;
        $serverId = isset($params['server_id']) ? $params['server_id'] : 0;
        if(empty($activityId) || empty($itemId) || empty($serverId)){
            echo "参数错误(activity_id || item_id || server_id)为空"."\n";
            exit;
        }
        M("Repair_Player")->activityChequerItem($activityId, $itemId, $serverId);
    }

    /**
     * [stadiumShopRevAction 商店默认建造redis key重载]
     */
    public function stadiumShopRevAction(){
        M('Repair_Player')->stadiumShopRev();
    }
    /**
     * 回收集结币
     */
    public function recycleChequerItemAction(){
        $params = $this->getParams();
        $activityId = isset($params['activity_id']) ? $params['activity_id'] : 0;
        if(empty($activityId)){
            echo "参数错误activity_id为空"."\n";
            exit;
        }
        M('Repair_Player')->recycleChequerItem($activityId);
    }
    /**
     * 活动进度补+1
     */
    public function pushActivityAction(){
        $params = $this->getParams();
        $activityId = isset($params['activity_id']) ? $params['activity_id'] : 0;
        $batchNo = isset($params['batch_no']) ? $params['batch_no'] : 0;
        $startTime = isset($params['start_time']) ? $params['start_time'] : 0;
        $endTime = isset($params['end_time']) ? $params['end_time'] : 0;

        if(empty($activityId) || empty($batchNo) || empty($startTime) || empty($endTime)){
            echo "参数错误或为空"."\n";
            exit;
        }
        M('Repair_Player')->pushActivity($activityId, $batchNo, $startTime, $endTime);
    }

    /**
     * 修复技能达人积分
     */
    public function resScoreAction()
    {
        $params = $this->getParams();
        $activityId = isset($params['activity_id']) ? $params['activity_id'] : 0;
        if(empty($activityId)){
            echo "参数错误, activity_id为空"."\n";
            exit;
        }
        $endTime = isset($params['end_time']) ? $params['end_time'] : 0;
        if(empty($endTime)){
            echo "参数错误, end_time为空"."\n";
            exit;
        }
        M('Repair_Player')->resScore($activityId, $endTime);
    }

    /**
     * 修复专职数据
     * @return void
     */
    public function repairValidityPlayerDutyAction() {
        M('Repair_Player')->repairValidityPlayerDuty();
    }

    /**
     * 触发卡牌战力
     * @return void
     */
    public function repairCardAbilityAction() {
        M('Repair_Player')->repairCardAbility();
    }
    /**
     * [stadiumRegInitAction 工作人员默认建造修复脚本]
     */
    public function stadiumRecruitBuildAction(){
        M('Repair_Player')->stadiumRecruitBuild();
    }

    /**
     * 首充奖励发送（更换奖励，配置新活动，将上一个活动的奖励发给玩家）
     * @return void
     */
    public function repairSendFirstPayRewardAction() {
        $params = $this->getParams();
        $startTime = isset($params['start_time']) ? $params['start_time'] : 0;
        if(empty($startTime)){
            echo "参数错误, start_time"."\n";
            exit;
        }
        M('Repair_Player')->repairSendFirstPayReward($startTime);
    }


    /**
     * 已过期道具延期后  重写玩家背包数据
     * @return void
     */
    public function repairPlayerExpireItemAction() {
        $params = $this->getParams();
        $itemIds = isset($params['item_ids']) ? $params['item_ids'] : '';
        $startTime = isset($params['start_time']) ? $params['start_time'] : 0;
        if(empty($startTime) || empty($itemIds)){
            echo "参数错误"."\n";
            exit;
        }
        M('Repair_Player')->repairPlayerExpireItem($itemIds, $startTime);
    }

    /**
     * 达人活动新增活动批次号
     */
    public function addResActivityBatchNoAction(){
        M('Repair_Player')->addResActivityBatchNo();
    }

    /**
     * [stadiumEventWeightAction 球馆历史事件脚本]
     * @Time: 2024/9/3   16:39
     */
    public function stadiumEventWeightAction(){
        M('Repair_Player')->stadiumEventWeight();
    }
    /**
     * [stadiumEventWeightRevAction 球馆历史事件脚本rev]
     * @Time: 2024/9/3   16:39
     */
    public function stadiumEventWeightRevAction(){
        M('Repair_Player')->stadiumEventWeightRev();
    }

    /**
     * @desc 教练组卡牌占用
     * @return void
     */
    public function lineupCoachCardAction(){
        M('Repair_Player')->lineupCoachCard();
    }

    /**
     * @desc 教练组卡牌不存在处理
     * @return void
     */
    public function lineupCoachCardEmptyAction(){
        M('Repair_Player')->lineupCoachCardEmpty();
    }

    /**
     * @desc 成就个人boss改为等级
     * @return void
     */
    public function achievementBossPersonalAction(){
        M('Repair_Player')->achievementBossPersonal();
    }

    /**
     * [stadiumFloorExpAction 球馆地板经验]
     * @Author: Lvzhaoxing
     * @Time: 2024/10/15   11:32
     */
    public function stadiumFloorExpAction(){
        M('Repair_Player')->stadiumFloorExp();
    }

    /**
     * 合服邮件奖励补发
     * @return void
     */
    public function sendHefuGoldMessageAction() {
        $params = $this->getParams();
        $oldMessageId = isset($params['old_message_id']) ? $params['old_message_id'] : '';
        $newMessageId = isset($params['new_message_id']) ? $params['new_message_id'] : 0;
        $startTime = isset($params['start_time']) ? $params['start_time'] : 0;
        $endTime = isset($params['end_time']) ? $params['end_time'] : 0;
        if(empty($oldMessageId) || empty($newMessageId) || empty($startTime) || empty($endTime)){
            echo "参数错误"."\n";
            exit;
        }
        M('Repair_Player')->sendHefuGoldMessage($oldMessageId, $newMessageId, $startTime, $endTime);
    }

    /**
     * 20241024 策划合服活动邮件64奖励配错， 需要扣玩家钻石
     */
    public function costHefuDiamondAction() {
        $params = $this->getParams();
        $messageId = isset($params['message_id']) ? $params['message_id'] : '';
        $startTime = isset($params['start_time']) ? $params['start_time'] : 0;
        $endTime = isset($params['end_time']) ? $params['end_time'] : 0;
        if(empty($messageId)  || empty($startTime) || empty($endTime)){
            echo "参数错误"."\n";
            exit;
        }
        M('Repair_Player')->costHefuDiamond($messageId, $startTime, $endTime);
    }

    /**
     * @desc 计算本服除新手段位的玩家数
     * @return void
     */
    public function footprintPlayerNumAction(){
        M("User_Footprint")->cronStatServerPlayerNum();
        echo 'success';
    }

    /**
     * @desc 教练卡牌战力更新
     * @return void
     */
    public function coachCardAbilityAction(){
        M('Repair_Player')->coachCardAbility();
    }

    /**
     * 首充礼包领奖记录重载
     */
    public function reloadActivityFirstPayGiftAction(){
        M('Repair_Player')->reloadActivityFirstPayGift();

    }

    /**
     * 提前发送玩家首充礼包奖励，为了开新一期
     * @return void
     */
    public function sendFirstPayGiftRewardAction() {
        $params = $this->getParams();
        $activityId = isset($params['activity_id']) ? $params['activity_id'] : '';
        $startTime = isset($params['start_time']) ? $params['start_time'] : 0;
        if(empty($activityId)  || empty($startTime)){
            echo "参数错误"."\n";
            exit;
        }
        M('Repair_Player')->sendFirstPayGiftReward($activityId, $startTime);
    }

    /**
     * @desc 征程试炼当前关卡id更新(功能未改之前当前和通关id是一致的)
     * @return void
     */
    public function stageTrainAction() {
        M('Repair_Player')->stageTrain();
    }

    /**
     * @desc 征程任务触发
     * @return void
     */
    public function stageTaskAction() {
        $params = $this->getParams();
        $startStageId = isset($params['start_stage_id']) ? $params['start_stage_id'] : 0;
        if(empty($startStageId)){
            echo "参数错误"."\n";
            exit;
        }

        M('Repair_Player')->stageTask($startStageId);
    }

    /**
     * 修复玩家荣誉墙卡牌数据
     */
    public function storeCardAction(){
        M('Repair_Player')->storeCard();
    }

    /**
     *  boxing 活动签到数据修复
     */
    public function boxerActivitySignInsetDbAction() {
        $params = $this->getParams();
        $activityId = isset($params['activity_id']) ? $params['activity_id'] : '';
        if(empty($activityId)){
            echo "参数错误"."\n";
            exit;
        }
        M('Repair_Player')->boxerActivitySignInsetDb($activityId);
    }

    /*
     * 分享，玩家邀请关系重走延期
     */
    public function shareReloadAction(){
        M('Repair_Player')->shareReload();
    }

    /*
     * 修复人气挑战部分区服榜单没结算
     */
    public function bossMoodRankAction(){
        $params = $this->getParams();
        if(empty($params['server'])){
            echo "参数错误"."\n";
            exit;
        }
        M('Repair_Player')->bossMoodRank($params['server']);
    }
    
    /**
     * @desc 延期一年
     * @return void
     */
    public function delayYearPlayerAction() {
        M('Repair_Player')->delayYearPlayer();
    }

    /**
     * @desc 延期一年(31天未登陆)
     * @return void
     */
    public function delayYearPlayer2Action() {
        $params = $this->getParams();
        $needNum = isset($params['num']) ? $params['num'] : '';
        if(empty($needNum)){
            echo "参数错误"."\n";
            exit;
        }
        M('Repair_Player')->delayYearPlayer2($needNum);
    }

    /**
     * @desc 删除延期一年未参加全国大赛的玩家
     * @return void
     */
    public function delYearPlayerAction() {
        $params = $this->getParams();
        $period = isset($params['period']) ? $params['period'] : '';
        if(empty($period)){
            echo "参数错误"."\n";
            exit;
        }
        M('Repair_Player')->delYearPlayer($period);
    }

    /*
     * 零境推广抖音，写入openid
     */
    public function setLinkingDouyingOpenIdAction(){
        M('Repair_Player')->setLinkingDouyingOpenId();
    }

    /**
     * @desc 修复教练扑克牌趣味收集
     */
    public function coachPokerCollectAction(){
        $params = $this->getParams();
        $activityId = isset($params['activity_id']) ? $params['activity_id'] : '';
        if(empty($activityId)){
            echo "参数错误"."\n";
            exit;
        }
        M('Repair_Player')->coachPokerCollect($activityId);
    }

    /**
     * @desc 返还包含指定球员的门票
     * @return void
     */
    // match_id/11619/member_ids/10329,12313,12349,13123,13311,13399,13434,13461,13530,13716,13900,13902,13903,13905
    public function fantasyReturnHasMemberAction() {
        $params = $this->getParams();
        if (empty($params['match_id'])) {
            echo "match_id 必须有值", PHP_EOL;
            exit;
        }
        if (empty($params['member_ids'])) {
            echo "member_ids 必须有值", PHP_EOL;
            exit;
        }
        M('Repair_Fantasy')->returnHasMember($params['match_id'], $params['member_ids'] ?? 0);
    }

    /*
     * 巅峰竞技场结算
     */
    public function repairPinnacleSportsAction(){
        M('Repair_Player')->repairPinnacleSports();
    }

    /**
     * 修复活动关卡等级
     * @return void
     */
    public function repairActivityStageLevelAction() {
        $params = $this->getParams();
        if (empty($params['activity_ids'])) {
            echo "activity_ids 必须有值", PHP_EOL;
            exit;
        }

        M('Repair_Player')->repairActivityStageLevel($params['activity_ids']);
    }

    /**
     * @desc 修复player_coach_cards中player_badge_ids为null的数据
     * @return void
     */
    public function repairPlayerCoachCardsBadgeIdsAction() {
        M('Repair_Player')->repairPlayerCoachCardsBadgeIds();
    }

    /**
     * [repairActivityCrossResourceScoreAction 跨服排行榜玩家写入缓存]
     * @Time: 2026/5/8   14:46
     */
    public function repairActivityCrossResourceScoreAction() {
        $params = $this->getParams();
        $activityId = isset($params['activity_id']) ? $params['activity_id'] : 0;
        if(empty($activityId)){
            echo "参数错误"."\n";
            exit;
        }
        M('Repair_Player')->repairActivityCrossResourceScore($activityId);
    }
}