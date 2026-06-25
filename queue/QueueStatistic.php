<?php
/**
 * Created by PhpStorm.
 * User: weilai
 * Date: 2016/8/8
 * Time: 14:47
 */
Yaf_Loader::import(QUEUE_PATH.'QueueBase.php');
class QueueStatistic extends QueueBase {
    /** @var string $queueName */
    private $queueName = 'queue_statistic_list';

    public function run($mod){
        self::$mod = $mod;
        self::$type = Model_Redis_Queue::TYPE_STATISTIC;
        parent::exec(tt_create_rkey(array($this->queueName, $mod)));
    }

    /**
     * 回调函数
     * @param $funcName
     * @param $data
     */
    public function callback($funcName, $data) {
        call_user_func(array($this, $funcName), $data);
    }


    /**
     * [updatePlayerActivity 更新玩家活动]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @return   [type]             [description]
     */
    private function updatePlayerActivity($data) {
        M("User_Activity")->setPlayerId($data['player_id'])->queueUpdatePlayerActivity($data['types'], $data['time'], $data['type_refers'], $data['batch_no']);
    }

    /**
     * @desc 更新卡包活动列表
     * @param $data
     */
    private function updateCardShopActivity($data) {
        M('User_Activity')->queueUpdateCardShopActivity($data['shop_type']);
    }

    /**
     * @desc 更新教练卡包活动列表
     * @param $data
     */
    private function updateCoachCardShopActivity($data) {
        M('User_Activity')->queueUpdateCoachCardShopActivity($data['shop_type']);
    }

    /**
     * @desc 发放卡包奖励
     * @param $data
     */
    private function sendCardShopReward($data) {
        M('User_Activity')->queueSendCardShopReward($data['shop_type']);
    }

    /**
     * @desc 发放教练卡包奖励
     * @param $data
     */
    private function sendCoachCardShopReward($data) {
        M('User_Activity')->queueSendCoachCardShopReward($data['shop_type']);
    }

    /**
     * 更新玩家单个卡牌战力
     * @param array $data
     */
    private function upPlayerCardAbility($data){
        //战力更新记录来源
        Yaf_Dispatcher::getInstance()->getRequest()->setControllerName($data['controller']);
        Yaf_Dispatcher::getInstance()->getRequest()->setActionName($data['action']);
        M('User_Cards')->setPlayerId($data['player_id'])->queueUpPlayerCardAbility($data['player_cards_id']);
    }

    /**
     * @desc 更新玩家阵容战力
     * @param array $data
     */
    private function upPlayerLineupAbility($data){
        //战力更新记录来源
        Yaf_Dispatcher::getInstance()->getRequest()->setControllerName($data['controller']);
        Yaf_Dispatcher::getInstance()->getRequest()->setActionName($data['action']);
        M('User_Lineup')->setPlayerId($data['player_id'])->queueUpPlayerLineupAbility($data['lineup_id']);
    }

    private function upPlayerCoachLineupAbility($data) {
        M('User_CoachLineup')->setPlayerId($data['player_id'])->queueUpPlayerLineupAbility($data['lineup_id']);
    }


    /**
     * @desc 增加成就
     * @param array $data
     */
    private function addAchievement($data){
        M('User_Achievement')->setPlayerId($data['player_id'])->queueAddAchievement($data['player_id'] , $data['subtype'] , $data['condition1'] , $data['condition2'], $data['param']);
    }

    /**
     * 更新兑换码已使用次数
     * @param $data
     */
    public function updateRedeemCodeUsedTimes($data){
        M("User_RedeemCode")->queueUpdateRedeemCodeUsedTimes($data['redeem_code_id'], $data['used_times']);
    }

    /**
     * @desc 增加荣誉
     * @param array $data
     */
    private function addHonor($data){
        M('User_Honor')->setPlayerId($data['player_id'])->queueAddHonor($data['player_id'] , $data['type'], $data['param'], $data['extra'] ?? []);
    }

    /**
     * @desc 随机球队球员皮肤
     * @param array $data
     */
    private function randTeamSkin($data){
        M('User_TeamSkin')->setPlayerId($data['player_id'])->queueRandTeamSkin($data['player_id']);
    }

    /**
     * 新手考核评级
     * @param $data
     * @return void
     */
    private function updateAccessLevel($data) {
        M('User_Activity')->setPlayerId($data['player_id'])->queueUpdateAccessLevel($data['player_access']);
    }

    /**
     * 结算BOSS
     * @param array $data
     */
    private function finishFightBoss($data){
        M('User_Boss')->queueFinishBoss($data['boss_id']);
    }

    /**
     * @desc 添加卡牌进入卡册
     * @param $data
     */
    private function addCardBook($data){
        M('User_CardBook')->setPlayerId($data['player_id'])->queueAddCardBook($data['player_id'], $data['card_id'], $data['is_login']);
    }

    /**
     * @desc 添加卡牌进入卡册
     * @param $data
     */
    private function loginCardBook($data){
        M('User_CardBook')->setPlayerId($data['player_id'])->queueLoginCardBook($data['player_id']);
    }

    /**
     * @desc 更新联盟战力
     * @param array $data
     */
    private function updateSocietyAbility($data){
        M('User_Society')->queueUpdateSocietyAbility($data['society_id']);
    }

    /**
     * @desc 选联盟盟主继承人
     * @param array $data
     */
    private function chooseSocietyInherit($data){
        M('User_Society')->queueChooseSocietyInherit($data['society_id']);
    }

    /**
     * @desc 登陆联盟
     * @param $data
     */
    private function loginSociety($data){
        M('User_Society')->setPlayerId($data['player_id'])->queueLoginSociety($data['player_id']);
    }

    /**
     * [checkTitleProgress 称号检测]多任务进度
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/8/11   16:43
     */
    private function checkTitleProgress($data){
        M('User_Title')->setPlayerId($data['player_id'])->queueCheckTitleProgress($data);
    }

    /**
     * @desc 联盟聊天
     * @param $data
     */
    private function societyChatSpeak($data){
        M('User_Society')->setPlayerId($data['player_id'])->queueSocietyChatSpeak($data['type'], $data['type_id'], $data['player_id'], $data['message_type'], $data['message'], $data['time'], $data['speak_player_info']);
    }

    /**
     * @desc 更新联盟等级
     * @param $data
     */
    private function updateSocietyLevel($data){
        M('User_Society')->queueUpdateSocietyLevel($data['society_id']);
    }

    /**
     * @desc 联盟充值
     * @param $data
     */
    private function updateSocietyRecharge($data){
        M('User_Society')->setPlayerId($data['player_id'])->queueUpdateSocietyRecharge($data['player_id'], $data['glamour']);
    }

    /**
     * 触更新玩家羁绊
     * @param $data
     */
    private function updatePlayerYoke($data){
        //更新记录来源
        Yaf_Dispatcher::getInstance()->getRequest()->setControllerName($data['controller']);
        Yaf_Dispatcher::getInstance()->getRequest()->setActionName($data['action']);
        M('User_PlayerYoke')->setPlayerId($data['player_id'])->queueUpdatePlayerYoke($data['lineup_id']);
    }

    /**
     * 生成好友推荐列表
     * @param array $data
     */
    private function freshRecommendPlayer($data){
        M('User_Friends')->setPlayerId($data['player_id'])->queueFreshRecommendPlayer();
    }

    /**
     * [updateSharePlayerActivityType 分享更新活动进度]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/8/25   10:19
     */
    private function updateSharePlayerActivityType($data){
        M('User_Share')->setPlayerId($data['player_id'])->queueUpdateShare($data);
    }


    /**
     * 球探精英活动发奖
     * @param $data
     * @return void
     */
    private function sendEliteScoutReward($data) {
        M('User_Activity')->setPlayerId($data['player_id'])->queueSendEliteScoutReward();
    }

    /**
     * 补发月签到奖励
     * @param $data
     */
    private function sendMonthSignReward($data){
        M("User_MonthSign")->queueSendMonthSignReward($data['activity_id']);
    }

    /**
     * @desc 更新联盟战力
     * @param array $data
     */
    private function updateStageChapterMax($data){
        M('User_Stage')->queueUpdateStageChapterMax($data['chapter_id']);
    }

    /**
     * [triggerGiftFaceAdd 加入触发礼包列表]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/9/20   15:37
     */
    private function triggerGiftFaceAdd($data){
        M('User_ActivityTriggerGift')->setPlayerId($data['player_id'])->queueTriggerGiftAdd($data);
    }

    /**
     * [triggerGiftFace 心跳计算触发礼包仍打脸图列表]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/9/7   20:17
     */
    private function triggerGiftFace($data){
        M('User_ActivityTriggerGift')->setPlayerId($data['player_id'])->queueTriggerGift($data);
    }

    /**
     * @desc 复制玩家联赛阵容
     * @param array $data
     */
    private function copyPlayerLineup($data){
        M('User_Lineup')->setPlayerId($data['player_id'])->queueCopyPlayerLineup($data['lineup_type']);
    }

    /**
     * @desc 清理征程掉落关卡掉落类型列表
     * @param $data
     */
    private function clearStageDropTypeList($data){
        M('User_Stage')->setPlayerId($data['player_id'])->queueClearStageDropTypeList($data['player_id']);
    }

    /**
     * 刷新活动boss
     * @param $data
     */
    private function freshActivityBoss($data){
        M('User_Boss')->queueFreshActivityBoss($data['boss_id']);
    }

    /**
     * 结算活动Boss
     * @param $data
     */
    private function finishActivityBoss($data){
        M('User_Boss')->queueFinishActivityBoss($data['activity_id'], $data['server_id']);
    }

    /**
     * 写入活动收集卡牌数据
     * @param $data
     */
    private function updatePlayerGatherCards($data){
        M('User_ActivityGather')->setPlayerId($data['player_id'])->queueUpdatePlayerGatherCards($data['activity_id']);
    }

    /**
     * @desc 更新收集排名
     * @param $data
     */
    private function updateGatherRank($data){
        M('User_ActivityGather')->setPlayerId($data['player_id'])->queueUpdateGatherRank($data['activity_id'], $data['player_id'], $data['type']);
    }

    /**
     * 补发活动月卡未领取奖励
     * @param $data
     */
    private function sendActivityMonthCardReward($data){
        M("User_MonthCard")->queueSendActivityMonthCardReward($data['activity_id']);
    }

    /**
     * 更新巨星时刻皮肤
     * @param $data
     */
    private function updateGiantMoment($data) {
        M('User_Lineup')->setPlayerId($data['player_id'])->queueUpdateGiantMoment($data['lineup_id']);
    }

    /**
     * 关闭本大区范特西房间
     * @param $data
     */
    private function closeRoom($data) {
        M('User_FantasyRoom')->queueCloseRoom($data['room_id']);
    }

    /**
     * 房间结算
     * @param $data
     */
    private function finishRoom($data) {
        M('User_FantasyRoom')->queueFinishRoom($data['room_id']);
    }

    /**
     * @desc 首充活动结束发送未领取奖励
     * @param $data
     */
    private function loginSendFirstPayReward($data){
        M('User_Activity')->setPlayerId($data['player_id'])->queueLoginSendFirstPayReward($data['player_id']);
    }

    /**
     * @desc 首充活礼包动结束发送未领取奖励
     * @param $data
     */
    private function loginSendFirstPayGiftReward($data){
        M('User_ActivityFirstPayGift')->setPlayerId($data['player_id'])->queueLoginSendFirstPayGiftReward($data['gift_reward_list']);
    }

    /**
     * @desc 修复新手7日数据
     * @param $data
     */
    private function repairNewHand($data) {
        M('User_Player')->setPlayerId($data['player_id'])->queueRepairNewHand($data);
    }

    /**
     * @desc 新手结束后，未领奖的发送奖励
     * @param $data
     */
    private function newHandSendReward($data) {
        M('User_Player')->setPlayerId($data['player_id'])->queueNewHandSendReward($data);
    }

    /**
     * @desc 第二阶段(新人卡包抽卡次数重置)
     * @param $data
     */
    private function newHandCardShopReset($data) {
        M('User_Player')->setPlayerId($data['player_id'])->queueNewHandCardShopReset($data);
    }

    /**
     * 结算球员集结活动
     * @param $data
     */
    private function finishActivityChequer($data){
        M('User_ActivityChequer')->queueFinishActivityChequer($data['activity_id'], $data['server_id']);
    }

    /**
     * 结算资源消耗积分排行榜活动
     */
    private function finishActivityResScore($data){
        M('User_ActivityResourceScore')->queueFinishActivityResScore($data['activity_id'], $data['server_id']);
    }

    /**
     * 结算资源消耗积分排行榜活动数量++
     */
    private function addActivityResourceScore($data){
        M('User_ActivityResourceScore')->setPlayerId($data['player_id'])->queueAddActivityResourceScore($data['activity_detail_id'], $data['num'], $data['time']);
    }

//    /**
//     * 刷新公会BOSS
//     * @param $data
//     */
//    private function freshSocietyBoss($data){
//        M('User_SocietyBoss')->queueFreshSocietyBoss($data['server_id'], $data['society_id']);
//    }

    /**
     * 结算单个服的扑克牌单轮排行
     * @param $data
     */
    private function finishActivityPokerRound($data){
        M('User_ActivityPoker')->queueFinishActivityPokerRound($data['activity_id'], $data['poker_round'], $data['server_id']);
    }

    /**
     * @desc 结算联合特训
     * @param $data
     * @return void
     */
    private function finishActivityUnionTrain($data){
        M('User_ActivityUnionTrain')->queueFinishActivityUnionTrain($data['activity_id'], $data['server_id']);
    }

    /**
     * @desc 添加教练卡牌进入卡册
     * @param $data
     */
    private function addCoachCardBook($data){
        M('User_CoachCardBook')->setPlayerId($data['player_id'])->queueAddCoachCardBook($data['player_id'], $data['card_id'], $data['is_login']);
    }

    /**
     * @desc 添加教练卡牌进入卡册
     * @param $data
     */
    private function loginCoachCardBook($data){
        M('User_CoachCardBook')->setPlayerId($data['player_id'])->queueLoginCoachCardBook($data['player_id']);
    }

    /**
     * 更新玩家单个教练卡牌战力
     * @param array $data
     */
    private function upPlayerCoachCardAbility($data){
        //战力更新记录来源
        Yaf_Dispatcher::getInstance()->getRequest()->setControllerName($data['controller']);
        Yaf_Dispatcher::getInstance()->getRequest()->setActionName($data['action']);
        M('User_CoachCards')->setPlayerId($data['player_id'])->queueUpdatePlayerCoachCardAbility($data['player_coach_cards_id']);
    }

    /**
     * @desc 结算收集活动
     * @param $data
     * @return void
     */
    private function finishActivityGather($data){
        M('User_ActivityGather')->queueFinishActivityGather($data['activity_id'], $data['server_id']);
    }

    /**
     * @desc 回收联合特训活动道具
     * @param $data
     * @return void
     */
    private function recycleActivityUnionTrainItem($data){
        M('User_ActivityUnionTrain')->queueRecycleActivityUnionTrainItem($data['activity_id'], $data['server_id']);
    }

    /**
     * 创建限时联赛
     * @param $data
     */
    private function createPeriodDeadlineSeason($data){
        M('User_DeadlineSeason')->queueCreatePeriodDeadlineSeason($data['period'], $data['id'], $data['save_server_id'], $data['server_id']);
    }

    /**
     * 释放玩家使用完毕的阵容
     * @param $data
     */
    private function releaseLineup($data){
        M("User_Lineup")->setPlayerId($data['player_id'])->queueReleaseLineup($data['lineup_id']);
    }

    /**
     * @desc 公会战发放淘汰赛奖励
     * @param $data
     * @return void
     */
    private function sendSocietyGvgOutReward($data){
        M('User_SocietyGvg')->queueSendSocietyGvgOutReward($data['period'], $data['period_index'], $data['league_team_id']);
    }

    /**
     * @desc 增加足迹
     * @param array $data
     */
    private function addFootprint($data){
        M('User_Footprint')->setPlayerId($data['player_id'])->queueAddFootprint($data['player_id'] , $data['subtype'] , $data['condition1'] , $data['condition2'], $data['param']);
    }

    /**
     * @desc 更新足迹领奖状态
     * @param array $data
     */
    private function updateFootprintStatus($data){
        M('User_Footprint')->setPlayerId($data['player_id'])->queueUpdateFootprintStatus($data['player_id'] , $data['footprint_id'], $data['report_id']);
    }

    /**
     * @desc 执行足迹达成通知
     * @param $data
     * @return void
     */
    private function loginFootprintSendNotify($data){
        M('User_Footprint')->setPlayerId($data['player_id'])->queueLoginFootprintSendNotify($data['player_id']);
    }

    /**
     * @desc 执行足迹达成通知
     * @param $data
     * @return void
     */
    private function fightReportVip($data){
        M('User_Report')->setPlayerId($data['player_id'])->queueFightReportVip($data['player_id'], $data['report_id']);
    }

    /**
     * 完成卡牌租借竞价/卡牌离队
     * @param $data
     */
    private function finishCardLeaseBid($data){
        M('User_Lease')->queueFinishCardLeaseBid($data['id']);
    }

    /**
     * 租借完成， 卡牌归队
     * @param $data
     */
    private function returnCardLease($data){
        M('User_Lease')->queueReturnCardLease($data['id']);
    }

    /**
     * 联盟解散 下架市场卡牌
     * @param $data
     */
    private function dismissSocietyMarket($data){
        M('User_Lease')->queueDismissSocietyMarket($data['id'], $data['server_id']);
    }

	 /**
     * 荣誉室：底蕴经验值++
     * @param $data
     */
    private function addPlayerCardStoreExp($data){
        M('User_CardStore')->setPlayerId($data['player_id'])->queueAddPlayerCardStoreExp($data['add_exp']);
    }

    /**
     * 修复玩家荣誉室卡牌数据
     * @param $data
     */
    private function repairPlayerStoreCard($data){
        M('User_CardStore')->setPlayerId($data['player_id'])->queueRepairPlayerStoreCard();
    }

    /**
     * 结算翻牌子活动
     * @param $data
     */
    private function finishActivityFlop($data){
        M('User_ActivityFlop')->queueFinishActivityFlop($data['activity_id'], $data['server_id']);
    }

    /**
     * 处理玩家过期时间
     * @param $data
     * @return void
     */
    private function expirePlayer($data) {
        $loadType = !empty($data['load_type']) ? $data['load_type'] : 1;
        M('User_Player')->setPlayerId($data['player_id'])->expirePlayer($data['time'], $loadType);
    }


    /**
     * 修复玩家荣教练扑克牌
     * @param $data
     */
    private function repairPlayerCoachPokerCollect($data){
        M('User_ActivityPoker')->setPlayerId($data['player_id'])->queueRepairPlayerCoachPokerCollect($data['activity_id']);
    }
}
