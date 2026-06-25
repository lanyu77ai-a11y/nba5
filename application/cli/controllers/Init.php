<?php
/**
 * 数据初始化
 */
class InitController extends Parent_Controller_CliCommon {
    /**
     * 卡牌
     */
    private static $cardMap = array();

    /**
     * 卡包品质
     * @var array
     */
    private static $cardShopQualityMap = array();

    /**
     * 教练卡牌
     */
    private static $coachCardMap = array();

    /**
     * 卡包品质
     * @var array
     */
    private static $coachBadgeShopQualityMap = array();

    /**
     * 教练卡牌
     */
    private static $coachBadgeMap = array();

    /**
     * 执行函数列表
     * @var array
     */
    private $execFuncList = array(
        'parameter'             => 'parameter',
        'errorMessage'          => 'error_message',
        'card'                  => 'card',
        'cardQuality'           => 'card_quality',
        'stadium'               => 'stadium',//球馆
        'stadiumAreaLevel'      => 'stadium_area_level',//球馆各区域等级
        'stadiumShop'           => 'stadium_shop',//球馆商店
        'stadiumImage'          => 'stadium_image', //球馆区域图片
        'stadiumAdvertiser'     => 'stadium_advertiser',//球馆招商广告
        'stadiumVip'            => 'stadium_vip',
        'stadiumSeason'         => 'stadium_season',
        'stadiumSeasonPrice'    => 'stadium_season_price',
        'stadiumFloor'          => 'stadium_floor',
        'stadiumRecruit'        => 'stadium_recruit',
        'stadiumEvent'          => 'stadium_event',
        'dropBase'              => 'drop_base',
        'item'                  => 'item',
        'rewardDetail'          => 'reward_detail',
        'rankReward'            => 'rank_reward',
        'activityChristmasPointsReward' => 'activity_christmas_points_reward',
        'version'               => 'version',
        'buff'                  => 'buff',//buff
        'cardSeason'            => 'card_season',
        'cardStar'              => 'card_star',
        'cardLevel'             => 'card_level',
        'cardPoints'            => 'card_points',
        'seasonLevel'           => 'season_level',//段位
        'match'                 => 'match',
        'cardPowerMinutes'      => 'card_power_minutes',//卡牌体力上场时间
        'team'                  => 'team',
        'tactics'               => 'tactics',
        'active'                => 'active',
        'achievement'           => 'achievement',
        'cardDuty'              => 'card_duty',
        'rollMessage'           => 'roll_message',
        'level'                 => 'level',
        'honor'                 => 'honor',
        'npc'                   => 'npc',
        'message'               => 'message',
        'stage'                 => 'stage',
        'pointsReward'          => 'points_reward',
        'friendLevel'           => 'friend_level',
        'triggerGift'           => 'activity_trigger_gift',
        'resource'              => 'resource',
        'pveMatch'              => 'pve_match',
        'teamSkin'              => 'team_skin',
        'shop'                  => 'shop',
        'tower'                 => 'tower',
        'activityGift'          => 'activity_gift',
        'monthCard'             => 'month_card',
        'currencyExchange'      => 'currency_exchange',
        'vip'                   => 'vip',
        'teamIcon'              => 'team_icon',
        'bossPersonal'          => 'boss_personal',
        'cardBook'              => 'card_book',
        'functions'             => 'functions',
        'society'               => 'society',
        'task'                  => 'task',
        'cardFactor'            => 'card_factor',
        'title'                 => 'title',
        'yoke'                  => 'yoke',
        'guide'                 => 'guide',
        'skill'                 => 'skill',
        'server'                => 'server',
        'taskGroup'             => 'task_group',
        'activityMoment'        => 'activity_moment',
        'advertising'           => 'advertising',//广告
        'subscription'          => 'subscription',//订阅
        'adScene'               => 'ad_scene',//推广场景
        'fantasy'               => 'fantasy',//范特西
        'cardSkin'              => 'card_skin',
        'gift'                  => 'gift', //礼物
        'activityTeamDefenseStage' => 'activity_team_defense_stage', //球队保卫战
        'activityPayGear'       => 'activity_pay_gear',
        'activityPayGearDetail' => 'activity_pay_gear_detail',
        'nation'              => 'nation',
        'gachapon'             => 'gachapon',
        'amassFortunes'        => 'activity_amass_fortunes',
        'blindBox'             => 'activity_blind_box',
        'bossPassport'         => 'boss_passport',
        'cardNickname'         => 'card_nickname',
        'starHuddle'           => 'star_huddle',
        'coachCard'            => 'coach_card',
        'coachCardBook'        => 'coach_card_book',
        'coach'                => 'coach_position',
        'coachFurther'         => 'coach_further',
        'fanBus'               => 'fan_bus_template',
        'deadLineSeason'       => 'activity_deadline_season',
        'societyGvg'           => 'society_gvg',
        'activityAbilityScore' => 'activity_ability_score',
        'footprint'            => 'footprint',
        'ballotRoom'           => 'ballot_room',
        'wishCardShop'         => 'wish_card_shop',
        'seasonStage'          => 'season_stage',
        'arena'                => 'arena',
        'cardTrain'            => 'card_train',
        'cardRecycler'         => 'card_recycler',
        'lottery'              => 'lottery',
        'cardStore'            => 'card_store',
        'flop'                 =>  'flop',
        'preview'              => 'preview',
        'resourceGift'         => 'resource_gift',
        // 'uniform'              => 'uniform',
        'bossMood'             => 'boss_mood',
        'dunk'                 => 'dunk',//灌篮大赛
        'cardTraining'         => 'card_training_area',        //球员专精
        'redPacket'            => 'red_packet',//发红包
        'starCareer'           => 'star_career',//球星生涯
        'battle'               => 'battle',//血战到底
        'pinnacleSports'       => 'pinnacle_sports',//巅峰竞技场
        'coachFamous'          => 'coach_famous',//教练名人堂回收配置
        'coachLottery'         => 'coach_lottery',//教练名人堂抽包
        'coachBadge'           => 'coach_badge',
        'passportCommon'       => 'passport_common',//功能通行证(普用)
        'ad'                   => 'ad',//广告
        'simulate'             => 'simulate',//模拟对战
        'activityFundUnion'    => 'activity_fund_union',//成长基金
        'feature'              => 'card_feature',//特性卡
        'activitySprint'       => 'activity_sprint',//达人冲刺活动
        'ladderNpc'            => 'ladder_npc',//天梯npc

        //新版
        'activityFunctions'    => 'activity_functions',//活动开启限定
        'cardMastery'          => 'card_mastery',//球员专精
        'cardNewTraing'        => 'card_new_training',//新球员特训：吃评分卡
        'teamTrain'            => 'team_train_secret_stage',//密训
        'journey'               => 'journey',//新版征程
    );

    /**
     * 开服需要执行的函数(调用Static_Data::getServerList)
     * @var string[]
     */
    private $openServerExecFuncList = array(
        'cardShop'              => 'card_shop',              //卡包
        'noticeLogin'           => 'notice_login',
        'activityFund'          => 'fund_reward',
        'activityGift'          => 'activity_gift',
        'activityPayGearDetail' => 'activity_pay_gear_detail',
        'coachCardShop'         => 'coach_card_shop',
        'coachBadgeShop'         => 'coach_badge_shop',
    );

    /**
     * 活动初始化
     * @var string[]
     */
    private $activityExecFuncList = array(
        'server'                => 'server',
        'activity'              => 'activity',
        'activityAllStar'       => 'activity_all_star',
    );

    /**
     * 活动初始化
     * @var string[]
     */
    private $activityAllServerExecFuncList = array(
        'activityAllServer'              => 'activity_all_server',
    );

    /**
     * 初始化公共数据
     */
    public function indexAction() {
        foreach (array(C('REDIS'), C('SOLID_REDIS'), C('REDIS.CROSS')) as $config) {
            $rds = RDB($config);
            $rds->initServer()->set('init_key', tt_time());
            $rds->commitMulti();
        }

        //只初始化某个函数
        $params = $this->getParams();
        if(isset($params['func'])) {
            $funcs = explode(',', $params['func']);
            $funcList = array();
            foreach ($funcs as $func) {
                $funcList[$func] = !empty($this->execFuncList[$func]) ? $this->execFuncList[$func] : $func;
            }
            $this->execFuncList = $funcList;
        }

        $start = microtime(true);
        Static_Data::$isInit = true;
        foreach($this->execFuncList as $func => $table) {
            Static_Data::$reset = true;
            $this->$func();
            echo $table." ok\n";
        }

        if (!isset($params['func'])) {
            $this->openServerExec();
        }

        Redis('Queue')->updateStaticCache();
        $end = microtime(true);
        echo $end - $start, "\n";

        echo mt_rand(10000, 100000)." static init ok\n";
    }

    /**
     * 昵称初始化
     * @return void
     */
    public function nicknameAction() {
        $params = $this->getParams();
        $id = $params['id'] ?? 0;
        $count = 1000;
        $start = 0;
        $useList = [];
        while (true) {
            $list = Dao('Game_Nickname')->query('id >= ?', array($id), 'id', 'id asc', $start, $count);
            if (!$list) {
                break;
            }

            foreach ($list as $row) {
                $useList[$row['id']] = '';
            }

            $start += $count;
        }

        Static_Data::$isInit = true;

        echo "ADD", PHP_EOL;
        $start = 0;
        while (true) {
            $list = Dao('Static_Nickname')->query('id >= ?', array($id), 'id, nickname', 'id asc', $start, $count);
            if (!$list) {
                break;
            }

            foreach ($list as $row) {
                if (isset($useList[$row['id']])) {
                    $useList[$row['id']] = $row['nickname'];
                    continue;
                }

                Redis('Nickname')->add($row['nickname']);
                Static_Data::$reset = true;
                Static_Data::getNickname($row['nickname']);
                Redis()->commitMulti();
            }

            echo $start, PHP_EOL;
            $start += $count;
        }

        echo "DEL OLD", PHP_EOL;
        foreach ($useList as $nickname) {
            if (!$nickname) {
                continue;
            }
            Redis('Nickname')->del($nickname);
            Redis()->commitMulti();
        }

        Redis('Queue')->updateStaticCache();
        echo "OK", PHP_EOL;
    }

    /**
     * 活动初始化
     * @return void
     */
    public function activityAction() {
        $this->activityExec();
        Redis('Queue')->updateStaticCache();
    }

    /**
     * 活动初始化
     * @return void
     */
    public function activityAllServerAction() {
        $this->activityAllServerExec();
        Redis('Queue')->updateStaticCache();
    }

    /**
     * 开服执行(GM后台执行或手动执行)
     */
    public function openServerAction() {
        $this->openServerExec();
        $this->activityExec();
        $this->activityAllServerExec();
        Redis('Queue')->updateStaticCache();
    }

    /**
     * 真正开服执行函数
     */
    private function openServerExec() {
        foreach($this->openServerExecFuncList as $func => $table) {
            Static_Data::$reset = true;
            $this->$func();
            echo $table." ok\n";
        }
    }

    /**
     * @return void
     */
    private function activityExec()
    {
        foreach($this->activityExecFuncList as $func => $table) {
            Static_Data::$reset = true;
            $this->$func();
            echo $table." ok\n";
        }
    }

    /**
     * @return void
     */
    private function activityAllServerExec()
    {
        foreach($this->activityAllServerExecFuncList as $func => $table) {
            Static_Data::$reset = true;
            $this->$func();
            echo $table." ok\n";
        }
    }

    /**
     * 错误码
     */
    private function errorMessage() {
        $list = Dao('Static_ErrorMessage')->query('', array(), 'id');
        foreach ($list as $info) {
            Static_Data::getErrorMessage($info['id']);
        }
    }

    /**
     * 参数
     */
    private function parameter() {
        $list = Dao('Static_Parameter')->query('', array(), 'id');
        foreach ($list as $info) {
            Static_Data::getParam($info['id']);
        }

    }

    /**
     * @desc 卡牌
     * @throws Exception
     */
    private function card(){
        $list = Dao('Static_Card')->query('', array(), 'id, quality');
        foreach ($list as $item) {
            Static_Data::getCardInfo($item['id']);
            if($item['quality'] == Constant_Param::CARD_QUALITY_SHINE){
                Static_Data::getCardShineInfo($item['id']);
            }else if($item['quality'] == Constant_Param::CARD_QUALITY_IRON){
                Static_Data::getCardIronInfo($item['id']);
            }
        }

        $cardMemberList = Dao('Static_CardMember')->query('', array(), 'id, type');
        if($cardMemberList){
            foreach ($cardMemberList as $row){
                Static_Data::getCardMemberInfo($row['id']);
                Static_Data::getCardByCardMemberId($row['id'], $row['type']);
                if (!$row['type']) {
                } else if($row['type'] == Constant_Param::COACH_CARD_TYPE){
                    Static_Data::getCoachCardByCardMemberId($row['id']);
                }
            }
        }
    }

    /**
     * @desc 卡牌品质
     * @throws Exception
     */
    private function cardQuality() {
        $list = Static_Data::getCardQualityMap();
        foreach ($list as $id=>$info) {
            Static_Data::getCardQuality($id);
        }
    }

    /**
     * @desc 卡包品质列表
     */
    private function cardShopMap() {
        if(empty(self::$cardShopQualityMap)) {
            $qMap = array();
            $list = Dao("Static_CardQuality")->query("", array(), "*", "id");
            foreach ($list as $v) {
                $qMap[0][$v["id"]] = $v;
            }

            self::$cardShopQualityMap = $qMap;
        }

        if(empty(self::$cardMap)) {
            $map = array();
            $cardList = Dao('Static_Card')->query("", array(), "id, quality");
            foreach ($cardList as $v) {
                $map[0][$v["id"]] = array("quality" => $v["quality"]);
            }

            self::$cardMap = $map;
        }
    }

    /**
     * @desc 卡包商城
     * @return bool
     * @throws Exception
     */
    private function cardShop() {
        self::cardShopMap();

        $initCardShopList = [];
        $relationType = Constant_Param::SERVER_RELATION_CARD_SHOP;
        $serverList = Static_Data::getServerList();
        foreach ($serverList as $serverRow){
            $serverIds = [C('APP_INFO.server_id'), $serverRow['id']];
            $serverIds = implode(',', $serverIds);
            $shopTypeArr = array();
            $shopActivityIdArr = array();
            $list = Dao('Static_CardShop')->querySql("
                    SELECT
                        id, 
                        shop_type,
                        `type`,
                        activity_id  
                    FROM
                        card_shop 
                    WHERE
                        state = 1 
                        AND server_type = 1 
                    UNION ALL
                    SELECT
                        m.id, 
                        m.shop_type,
                        m.`type`,
                        m.activity_id  
                    FROM
                        card_shop AS m
                        INNER JOIN server_relation AS s ON s.server_id in ($serverIds) 
                        AND s.type = $relationType 
                        AND s.relation_id = m.id 
                        AND s.state = 1 
                    WHERE
                        m.state = 1 
               ");

            foreach ($list as $v) {
                if (isset($initCardShopList[$v["id"]])) {
                    continue;
                }
                $initCardShopList[$v["id"]] = 1;
                Static_Data::getCardShop($v["id"], self::$cardMap[$v["shop_type"]] ?? array(), self::$cardShopQualityMap[$v["shop_type"]] ?? array());
                Static_Data::getCardShopDetailList($v["id"]);
            }

            foreach ($list as $v) {
                $shopTypeArr[$v['shop_type']] = $v['shop_type'];
                if (!empty($v['activity_id'])){
                    $shopActivityIdArr[$v['activity_id']] = $v['activity_id'];
                }
            }

            foreach ($shopTypeArr as $shopType) {
                Static_Data::getCardShopList($serverRow['id'], $shopType);
            }
            //活动卡包
            foreach ($shopActivityIdArr as $activityId) {
                Static_Data::getActivityCardShopList($serverRow['id'], $activityId);
            }
        }


        return true;
    }

    /**
     * [stadium 球馆]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/11   10:55
     */
    private function stadium(){
        $stadiumList = Static_Data::getStadiumList();
        foreach ($stadiumList as $stadium){
            $areaList = Static_Data::getStadiumAreaList($stadium['id']);
            foreach ($areaList as $area){
                $row = Static_Data::getStadiumAreaInfo($area['id']);
                Static_Data::getStadiumUnlockList($row['id']);
                Static_Data::getStadiumUnlockListBy($row['stadium_id'], $row['type']);
            }
        }
        //看台与座椅的对应关系
        Static_Data::getStadiumStandSeatRelation();
        $stadiumBuffTypes = [];
        $list = Static_Data::getStadiumBuffList();
        foreach ($list as $row){
            if(!in_array($row['area_type'], $stadiumBuffTypes)){
                $stadiumBuffTypes[] = $row['area_type'];
            }
            Static_Data::getStadiumBuffInfo($row['id']);
        }
        foreach ($stadiumBuffTypes as $type){
            Static_Data::getStadiumBuffListByType($type);
        }
    }

    /**
     * [stadiumAreaLevel 球馆区域等级]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/11   11:05
     */
    private function stadiumAreaLevel(){
        $levelList = Static_Data::getStadiumAreaLevelList();
        foreach ($levelList as $info){
            Static_Data::getStadiumAreaLevelInfo($info['stadium_area_id'], $info['level']);
            Static_Data::getStadiumAreaLevelById($info['id']);
            $unlockRow = Static_Data::getStadiumUnlockInfo($info['stadium_area_id'], $info['level']);
            if(!empty($unlockRow)){
                Static_Data::getStadiumUnlockBuffInfo($unlockRow['id']);
            }
        }
    }

    /**
     * [stadiumImage 球馆区域图片]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/15   11:05
     */
    private function stadiumImage(){
        $list = Dao('Static_StadiumImage')->query('state=?', [1]);
        foreach ($list as $row){//不用全部
            Static_Data::getStadiumImageInfo($row['id']);
            Static_Data::getStadiumImageInfoByLevel($row['stadium_area_id'], $row['level']);
            Static_Data::getStadiumImageList($row['stadium_area_id']);
        }
    }

    /**
     * [stadiumAdvertiser 球馆招商广告]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/17   14:58
     */
    private function stadiumAdvertiser(){
        foreach([1,2] as $type){
            $list = Static_Data::getStadiumAdvertiserList($type);
            foreach ($list as $row){
                Static_Data::getStadiumAdvertiserInfo($row['id']);
            }
        }
    }


    /**
     * [stadiumVip 球馆vip价格]
     * @Author: Lvzhaoxing
     * @Time: 2023/9/13   14:07
     */
    private function stadiumVip(){
        foreach ([1,2] as $type){
            $list = Dao('Static_StadiumVip')->query('type=?', $type);
            foreach ($list as $row){
                Static_Data::getStadiumVip($type, $row['vip']);
            }
            Static_Data::getStadiumVipMax($type);
        }
    }

    /**
     * [stadiumSeason 球迷人数段位基数]
     * @Author: Lvzhaoxing
     * @Time: 2023/9/13   14:09
     */
    private function stadiumSeason(){
        $list = Dao('Static_StadiumSeason')->query();
        foreach ($list as $row){
            Static_Data::getStadiumSeason($row['season_level']);
        }
    }

    /**
     * [stadiumSeasonPrice 球馆赛季段位]
     * @Author: Lvzhaoxing
     * @Time: 2023/9/13   14:10
     */
    private function stadiumSeasonPrice(){
        foreach ([1,2] as $type){
            $list = Dao('Static_StadiumSeasonPrice')->query('type=?', [$type]);
            $seasonList = [];
            foreach ($list as $row){
                $seasonList[] = $row['season_level'];
            }
            $seasonList = array_unique($seasonList);
            foreach ($seasonList as $seasonLevel){
                Static_Data::getStadiumSeasonPriceList($type, $seasonLevel);
            }
        }
    }

    /**
     * [stadiumFloor 球馆地板]
     * @Author: Lvzhaoxing
     * @Time: 2023/12/21   19:18
     */
    private function stadiumFloor(){
        $floorTypes = Static_Data::getStadiumFloorTypeList();
        foreach ($floorTypes as $floorTypeRow){
            Static_Data::getStadiumFloorList($floorTypeRow['id']);
        }
        $list = Dao('Static_StadiumFloor')->query();
        foreach ($list as $row){
            Static_Data::getStadiumFloor($row['id']);
            Static_Data::getStadiumFloorByTeamId($row['type'], $row['team_id']);
        }
        //地板成就
        $list = Static_Data::getStadiumFloorAchievementList();
        foreach ($list as $row){
            Static_Data::getStadiumFloorAchievement($row['id']);
        }
        //地板经验
        $list = Static_Data::getStadiumFloorExpList();
        foreach ($list as $row){
            Static_Data::getStadiumFloorExp($row['level']);
        }
        Static_Data::getStadiumFloorExpMaxLevel();
    }

    /**
     * [stadiumRecruit 球馆工作人员]
     * @Time: 2024/7/30   17:33
     */
    private function stadiumRecruit(){
        $list = Static_Data::getStadiumRecruitList();
        foreach ($list as $row){
            Static_Data::getStadiumRecruit($row['id']);
            Static_Data::getStadiumRecruitType($row['type']);
            $peopleList = Static_Data::getStadiumRecruitPeopleList($row['id']);
            foreach ($peopleList as $peopleRow){
                Static_Data::getStadiumRecruitPeopleInfo($peopleRow['id']);
            }
        }
    }

    /**
     * [stadiumEvent 球馆事件 ]
     * @Time: 2024/8/30   14:13
     */
    private function stadiumEvent(){
        $eventList = Static_Data::getStadiumEventList();
        $eventTypes = [];
        $triggerTypes = [];
        foreach ($eventList as $eventRow){
            if(!in_array($eventRow['event_type'], $eventTypes)){
                $eventTypes[] = $eventRow['event_type'];
                Static_Data::getStadiumEventTypeList($eventRow['event_type']);
            }
            if(!in_array($eventRow['trigger_type'], $triggerTypes)){
                $triggerTypes[] = $eventRow['trigger_type'];
                Static_Data::getStadiumEventTriggerTypeList($eventRow['trigger_type']);
            }
            Static_Data::getStadiumEventRow($eventRow['id']);
        }
    }


    /**
     * @desc 活动
     * @throws Exception
     */
    private function activity() {
        $serverList = Static_Data::getServerList();

        $serverTypeList = $pidList = [];
        $activityIdList = [];
        foreach ($serverList as $serverRow){
            foreach (Model_User_Activity::ACTIVITY_GROUP as $group) {
                $list = Static_Data::getActivityList($serverRow['id'], $group);
                Static_ResetData::initActivity($list, $serverRow['id'],$activityIdList, $serverTypeList, $pidList);
            }
        }

        Static_ResetData::activityTypes($serverTypeList);
        Static_ResetData::activityPids($pidList);
        Static_Data::getNewTemplateActivityChristmas();

        //活动计划任务
        M('User_Activity')->cronUpdateActivity();

        foreach ($activityIdList as $activityId) {
            Static_Data::getActivityInfo($activityId);
            $detailList = Static_Data::getActivityDetailList($activityId);
            foreach ($detailList as $detailItem) {
                Static_Data::getActivityDetailInfo($detailItem['id']);
            }
            Static_Data::getActivitySubList($activityId);
        }

        //新手考核
        $list = Dao('Static_ActivityAssess')->query('', [], 'id');
        foreach ($list as $item) {
            Static_Data::getActivityAssess($item['id']);
        }
    }

    /**
     * @desc 活动
     * @throws Exception
     */
    private function activityAllServer() {
        if (!C('IS_CROSS_SERVER')) {
            return false;
        }
        $serverList = Static_Data::getAllServerList();

        $serverTypeList = $pidList = [];
        $activityIdList = [];
        foreach ($serverList as $serverRow){
            foreach (Model_User_Activity::ACTIVITY_GROUP as $group) {
                $list = Static_Data::getActivityList($serverRow['id'], $group);
                Static_ResetData::initActivity($list, $serverRow['id'],$activityIdList, $serverTypeList, $pidList);
            }
        }
    }

    /**
     * 成长基金初始化
     */
    public function activityFundUnion() {
        $start = 0;
        $count = 1000;
        while (true) {
            $list = Dao('Static_ActivityFundUnion')->query('', array(), 'id', 'id asc', $start, $count);
            if (empty($list)) {
                break;
            }
            foreach ($list as $info) {
                Static_Data::getActivityFundUnionInfo($info['id']);
            }
            $start += $count;
        }
    }

    /**
     * 奖励详情
     */
    public function rewardDetail() {
        $start = 0;
        $count = 1000;
        while (true) {
            $list = Dao('Static_RewardDetail')->query('', array(), 'id', 'update_time desc, create_time desc, id desc', $start, $count);
            if (empty($list)) {
                break;
            }
            foreach($list as $info) {
                Static_Data::getRewardDetailInfo($info['id']);
            }
            $start += $count;
        }
    }

    /**
     * 版本和静态数据
     * @return void
     * @throws Exception
     */
    public function version() {
        Static_Data::version();
        Static_Data::getDiffStaticData();
    }

    /**
     * [buff]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/12   16:26
     */
    public function buff(){
        $buffList = Static_Data::getBuffList();
        foreach ($buffList as $buff){
            Static_Data::getBuffInfo($buff['id']);
        }
    }

    /**
     * [stadiumShop 球馆商店]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/12   17:13
     */
    public function stadiumShop(){
        $levels = [];
        $types = [0,1];//1:柜台0：非
        //获取柜台
        foreach ($types as $type){
            $counterList = Static_Data::getStadiumShopCounterList($type);
            foreach ($counterList as $counterRow){
                $levels[] = $counterRow['level'];
            }
        }
        $levels = array_unique($levels);
        foreach ($levels as $level){
            Static_Data::getStadiumShopCounterInfo($level);
        }
        //获取商品
        foreach (Model_User_Stadium::GOODS_LIMIT_TYPE as $limitType){
            $shopList = Static_Data::getStadiumShopList(Model_User_Stadium::GOODS_TYPE, $limitType);
            foreach ($shopList as $shopRow){
                Static_Data::getStadiumShopInfo($shopRow['id']);
            }
        }

        //获取商店升级后与商品的加成
        $shopLevelRelationList = Dao('Static_StadiumShopLevelRelation')->query();
        foreach ($shopLevelRelationList as $shopLevelRelationRow){
            Static_Data::getStadiumShopLevelRelation($shopLevelRelationRow['level'], $shopLevelRelationRow['shop_id']);
        }
        //获取商店容纳人数配置
        Static_Data::getStadiumShopCapacityList();
    }

    /**
     * 卡牌赛季
     * @throws Exception
     */
    private function cardSeason(){
        $list = Dao('Static_CardSeason')->query('', array());
        foreach ($list as $row){
            Static_Data::getCardSeasonDetail($row['id']);
        }
    }

    /**
     * 卡牌星级
     * @return bool
     * @throws Exception
     */
    private function cardStar(){
        $list = Dao("Static_CardStar")->query('', array(), "quality, star");
        foreach ($list as $row) {
            Static_Data::getCardStarInfo($row['quality'], $row['star']);
        }
        $rateList = Dao('Static_CardStarQualityRate')->query();
        foreach ($rateList as $row){
            Static_Data::getCardStarQualityRate($row['quality'], $row['star']);
        }
        return true;
    }

    /**
     * 卡牌等级
     * @return bool
     * @throws Exception
     */
    private function cardLevel(){
        $list = Dao("Static_CardLevel")->query('', array(), "quality, level");
        $qualityMap = [];
        foreach ($list as $row) {
            Static_Data::getCardQualityLevel($row['quality'], $row['level']);
            $qualityMap[] = $row['quality'];
        }
        foreach ($qualityMap as $qualityId){
            Static_Data::getCardQualityMaxLevel($qualityId);
        }
        return true;
    }

    /**
     * 卡牌点数
     * @return bool
     * @throws Exception
     */
    private function cardPoints(){
        $list = Dao("Static_CardPoints")->query('', array(), 'field');
        foreach ($list as $row) {
            Static_Data::getCardPoints($row['field']);
        }
        return true;
    }

    /**
     * [seasonLevel 段位]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/18   13:17
     */
    private function seasonLevel(){
        $list = Dao("Static_SeasonLevel")->query();
        $rewardList = Dao("Static_SeasonReward")->query('season_type =?', [Model_User_Season::COMMON_TYPE], 'reward_type', '', 0, 0, true);
        Static_Data::getAllSeasonLevelList();
        Static_Data::getSeasonLevelList();
        foreach ($list as $row){
            Static_Data::getSeasonLevelInfo($row['id']);
            $teamList = Static_Data::getSeasonNpcList($row['id']);
            foreach ($teamList as $teamId => $item) {
                Static_Data::getSeasonNpcInfo($row['id'], $teamId);
            }

            foreach ($rewardList as $reward) {
                $seasonRewardList = Static_Data::getSeasonRewardList($row['id'], $reward['reward_type']);
                foreach ($seasonRewardList as $seasonRewardId => $item) {
                    Static_Data::getSeasonRewardInfo($seasonRewardId);
                }
            }
        }
    }

    private function match() {
        //联赛
        Static_Data::getMatchList();
        //季中赛
        Static_Data::getMatchList(1);
        //限时联赛
        Static_Data::getMatchList(Model_User_Season::SEASON_TYPE_DEADLINE);
        $teamList = Static_Data::getMatchTeamList();
        $dayList = $deadlineDayList = [];
        foreach ($teamList as $teamId => $division) {
            $matchList = Static_Data::getTeamMatchList($teamId);
            foreach ($matchList as $item) {
                $dayList[$item['day']] = $item['day'];
            }

            $deadlineMatchList = Static_Data::getTeamMatchList($teamId, Model_User_Season::SEASON_TYPE_DEADLINE);
            foreach ($deadlineMatchList as $deadItem) {
                $deadlineDayList[$deadItem['day']] = $deadItem['day'];
            }
        }
        foreach ($dayList as $day) {
            Static_Data::getDayMatchList($day);
        }
        foreach ($deadlineDayList as $deadlineDay) {
            Static_Data::getDayMatchList($deadlineDay, Model_User_Season::SEASON_TYPE_DEADLINE);
        }
    }

    /**
     * @desc 卡牌体力上场时间
     * @throws Exception
     */
    private function cardPowerMinutes() {
        $list = Dao('Static_CardPowerMinutes')->query('', array(), 'id');
        foreach ($list as $row) {
            Static_Data::getCardPowerMinutesInfo($row['id']);
        }
    }

    /**
     * 球队
     * @throws Exception
     */
    private function team() {
        //球队列表
        Static_Data::getTeamList();
        Static_Data::getTeamGroupList();
        foreach ([Constant_Param::TEAM_TYPE_COMMON] as $type) {
            $allTauntList = Static_Data::getTauntTeamList(0);
            foreach ([1, 2] as $division) {
                $list = Static_Data::getDivisionTeamList($type, $division);
                foreach ($list as $teamId) {
                    //胜利宣言
                    $tauntList = Static_Data::getTauntTeamList($teamId);
                    $allTauntList = array_merge($allTauntList, $tauntList);
                }

            }
            foreach ($allTauntList as $tauntId) {
                Static_Data::getTauntInfo($tauntId);
            }
        }
        $teamList =  Dao('Static_Team')->query('', array(), 'id');
        if($teamList){
            foreach ($teamList as $row){
                Static_Data::getTeamInfo($row['id']);
            }
        }
        for ($group =1;$group<=6;$group++){
            Static_Data::getMidSeasonGroupTeamList(Constant_Param::TEAM_TYPE_COMMON, $group);
        }
    }

    /**
     * 战术
     * @throws Exception
     */
    private function tactics(){
        $list = Dao('Static_Tactics')->query('', array(), 'id, type');
        foreach ($list as $row) {
            Static_Data::getTacticsInfo($row['id']);
            Static_Data::getTacticsMaxLevel($row['id']);
        }
        Static_Data::getCardTacticsList();
        Static_Data::getCardTacticsList(1);
        Static_Data::getCardTacticsList(2);

        $levelList = Dao('Static_TacticsLevel')->query("", array(), 'tactics_id, level');
        foreach ($levelList as $row){
            Static_Data::getTacticsLevelInfo($row['tactics_id'], $row['level']);
        }
        Static_Data::getTacticsExpItemList();
        //战术风格
        $styleList = Dao('Static_TacticsStyle')->query('', array(), 'id');
        if($styleList){
            foreach ($styleList as $info){
                Static_Data::getTacticsStyleById($info['id']);
            }
        }
        $defaultStyleList = Static_Data::getDefaultTacticsStyleList();
        if($defaultStyleList){
            foreach ($defaultStyleList as $type =>$defaultId){
                Static_Data::getTacticsStyleListByType($type);
            }
        }
    }

    /**
     * @desc 道具
     * @throws Exception
     */
    private function item() {
        $start = 0;
        $count = 1000;
        $types = array();
        while (true) {
            $list = Dao('Static_Item')->query('', array(), 'id, type', 'uptime desc, create_time desc, id desc', $start, $count);
            if (empty($list)) {
                break;
            }
            foreach($list as $info) {
                Static_Data::getItemInfo($info['id']);
//                if(!empty($info['attribute'])) {
//                    Static_Data::getItemAttribute($info['id']);
//                }
                if ($info["type"] == Constant_Param::ITEM_TYPE_PACKAGE) {
                    $list = Static_Data::getItemPackageList($info['id']);
                    foreach ($list as $v) {
                        Static_Data::getItemPackage($v["id"]);
                    }
                }
                $types[$info['type']] = $info['type'];
            }
            echo 'item:', $start, '-', $count, "\n";
            $start += $count;
        }

        $itemTypeList = Static_Data::getAllItemType();
        if(!empty($itemTypeList)) {
            foreach ($itemTypeList as $itemTypeInfo)
            Static_Data::getItemTypeInfo($itemTypeInfo['id']);
        }
        foreach($types as $type) {
            Static_Data::getAllItemType($type);
        }

        //征程训练赛宝箱
        Static_Data::getStageTrainItemList();

        $itemTypeArr = array(
            Constant_Param::ITEM_TYPE_FANTASY_KING => 0,
            Constant_Param::ITEM_TYPE_EXCHANGE => [Constant_Param::ITEM_SUB_TYPE_GUESS_CARD_TICKET, Constant_Param::ITEM_SUBTYPE_AREAN_POPULAR_TICKET, Constant_Param::ITEM_SUBTYPE_UNIFORM_TICKET],
            Constant_Param::ITEM_TYPE_CARD_TRAIN_SPEED => 0,
            Constant_Param::ITEM_TYPE_BADGE_EXP => 0,
            Constant_Param::ITEM_TYPE_CARD_TRAING => 0,
        );

        //根据类型获取道具列表
        foreach ($itemTypeArr as $type => $subTypeArr) {
            if (is_array($subTypeArr)){
                foreach ($subTypeArr as $subType){
                    Static_Data::getItemListByType($type, $subType);
                }
            }else{
                Static_Data::getItemListByType($type, $subTypeArr);
            }
        }
    }

    /**
     * 活跃系统
     * @throws Exception
     */
    private function active() {
        Static_Data::getActiveInfo();
        $taskList = Static_Data::getActiveTaskList();
        foreach ($taskList as $type => $ids) {
            foreach ($ids as $id => $weight) {
                $info = Static_Data::getActiveTaskInfo($id);
                Static_Data::getActiveTaskListByTaskType($info['task_type']);
            }
        }
        $levelList = Static_Data::getActiveLevelList();
        foreach ($levelList as $id) {
            Static_Data::getActiveLevelInfo($id);

        }
    }

    /**
     * @desc 成就
     * @throws Exception
     */
    private function achievement(){
        foreach (array(Model_User_Achievement::TYPE_CAREER_HONOR_TIME, Model_User_Achievement::TYPE_CAREER_STAR_HONOR, Model_User_Achievement::TYPE_CAREER_GROWING_UP, Model_User_Achievement::TYPE_CAREER_COLLECT) as $type){
            $levelList = Static_Data::getAchievementLevelList($type);
            if (!empty($levelList)){
                foreach ($levelList as $levelRow){
                    Static_Data::getAchievementLevelInfo($type, $levelRow['level']);
                }
            }
            Static_Data::getAchievementMaxLevel($type);
        }

        //成就
        Static_Data::getAchievementConditionList();
        Static_Data::getAchievementIdList();
        $achievementList = Dao('Static_Achievement')->query("", array(), 'id');
        foreach ($achievementList as $row){
            Static_Data::getAchievementInfo($row['id']);
            Static_Data::getAchievementTaskList($row['id']);
        }

        $taskTypeList = Dao('Static_AchievementTask')->querySql('SELECT DISTINCT(`type`) AS type FROM achievement_task WHERE state=1');
        foreach ($taskTypeList as $taskTypeRow) {
            $taskAchievementTypeList = Static_Data::getAchievementTaskTypeList($taskTypeRow['type']);
            if (!empty($taskAchievementTypeList)){
                foreach ($taskAchievementTypeList as $taskAchievementTypeRow){
                    $list = Static_Data::getAchievementTaskTypeAchievementList($taskTypeRow['type'], $taskAchievementTypeRow['achievement_id']);
                    if (!empty($list)){
                        foreach ($list as $row){
                            Static_Data::getAchievementTaskInfo($row['id']);
                        }
                    }
                }
            }
        }
    }

    /**
     * @desc 兑换码
     * @throws Exception
     */
    private function redeemCode(){
        $params = $this->getParams();

        $lastId = 0;
        $count = 1000;

        while (true) {
            if(!empty($params['channel']) && !empty($params['batch'])) {
                $list = Dao('Static_RedeemCode')->query(' id > ? and channel = ? and batch = ? ',array($lastId, $params['channel'], $params['batch']), 'id', 'id asc',  0, $count);
            }else{
                $list = Dao('Static_RedeemCode')->query(' id > ?',array($lastId), 'id', 'id asc',  0, $count);
            }

            if (empty($list)) {
                break;
            }
            foreach ($list as $row){
                $redeemCodeInfo = Static_Data::getRedeemCodeById($row['id']);

                if(!empty($redeemCodeInfo['redeem_content'])){
                    Static_Data::getRedeemCodeInfo($redeemCodeInfo['redeem_content']);
                }
                $lastId = $row['id'];
            }
            echo 'redeem_code last id', $lastId, " ok\n";
        }
    }

    /**
     * 卡牌职业
     * @return bool
     * @throws Exception
     */
    private function cardDuty(){
        //专职列表
        Static_Data::getCardDutyFloorList();
        $list =  Dao("Static_CardDuty")->query('', array(), 'id');
        foreach ($list as $row) {
            $staticDutyInfo = Static_Data::getCardDutyInfo($row['id']);
            //职业消耗
            Static_Data::getCardDutyCostInfo($staticDutyInfo['floor'], $staticDutyInfo['quality'], $staticDutyInfo['position'], $staticDutyInfo['type']);
        }
        return true;
    }

    /**
     * [noticeLogin 公告]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/5/31   19:12
     */
    private function noticeLogin(){
        $serverList = Static_Data::getServerList();
        foreach ($serverList as $serverRow){
            $list = Static_Data::getNoticeLoginList($serverRow['id']);
            foreach ($list as $row){
                Static_Data::getNoticeLoginRow($row['id']);
            }
        }
    }

    /**
     * [rollMessage 概率公示]
     * @Author: Lvzhaoxing
     * @Time: 2023/6/1   10:41
     */
    private function rollMessage(){
        $list = Static_Data::getRollMessageList();
    }

    /**
     * [level 等级]
     * @Author: Lvzhaoxing
     * @Time: 2023/6/1   13:53
     */
    private function level(){
        $list = Dao('Static_Level')->query();
        foreach ($list as $info){
            Static_Data::getLevelById($info['id']);
        }
        Static_Data::getMaxLevel();
    }

    /**
     * @desc 荣誉
     * @throws Exception
     */
    private function honor(){
        Static_Data::getHonorList();

        $list = Dao('Static_Honor')->querySql('select game_type,record_type from `honor` where state = 1 group by game_type,record_type');
        if (!empty($list)){
            foreach ($list as $row){
                Static_Data::getHonorTypeList($row['record_type'], $row['game_type']);
            }
        }

        //荣誉点
        $list = Dao('Static_HonorPoint')->querySql('SELECT h.game_type,hp.subtype FROM honor_point as hp LEFT JOIN honor AS h ON h.id=hp.honor_id WHERE h.state = 1 AND hp.state = 1 GROUP BY h.game_type,hp.subtype');
        if (!empty($list)){
            foreach ($list as $row) {
                $subtypeList = Static_Data::getHonorPointListBySubtype($row['game_type'], $row['subtype']);
                if (!empty($subtypeList)){
                    foreach ($subtypeList as $subtypeRow){
                        Static_Data::getHonorPointInfo($subtypeRow['honor_id'], $subtypeRow['subtype']);
                    }
                }
            }
        }

    }

    /**
     * NPC
     * @throws Exception
     */
    private function npc() {
        $list = Dao('Static_Npc')->query();
        $typeArr = [];
        foreach ($list as $item) {
            Static_Data::getNpcInfo($item['id']);
            Static_Data::getNpcDetailList($item['id']);
            Static_Data::getNpcCoachDetailList($item['id']);
            $typeArr[$item['type']] = $item['type'];
        }

        if (!empty($typeArr)){
            foreach ($typeArr as $type){
                Static_Data::getNpcListByType($type);
            }
        }
    }

    /**
     * 消息
     */
    private function message() {
        Static_ResetData::message(0);
    }

    /**
     * @desc 关卡
     * @throws Exception
     */
    private function stage(){
        //获取关卡章节列表
        $stageChapterList = Static_Data::getStageChapterList();
        if (!empty($stageChapterList)){
            foreach ($stageChapterList as $stageChapterRow){
                //根据id获取关卡章节详情
                Static_Data::getStageChapterInfo($stageChapterRow['id']);
                //获取关卡列表
                $stageList = Static_Data::getStageList($stageChapterRow['id']);
                if (!empty($stageList)){
                    foreach ($stageList as $stageRow){
                        //根据id获取关卡详情
                        Static_Data::getStageInfo($stageRow['id']);
                    }
                }

                //获取关卡章节任务列表
                $taskList =Static_Data::getStageChapterTaskList($stageChapterRow['id']);
                if (!empty($taskList)){
                    foreach ($taskList as $taskRow){
                        //根据id获取关卡章节任务详情
                        Static_Data::getStageChapterTaskInfo($taskRow['id']);
                    }
                }

                //获取最大关卡
                Static_Data::getStageMax($stageChapterRow['id']);
                //获取闯关章节失败次数衰减列表
                Static_Data::getStageDecayFailList($stageChapterRow['id']);
            }
        }

        //获取最大章节
        Static_Data::getStageChapterMax();

        //获取关卡掉落列表
        $stageDropList = Static_Data::getStageDropList();
        if (!empty($stageDropList)){
            foreach ($stageDropList as $stageDropRow){
                Static_Data::getStageDropInfo($stageDropRow['id']);
            }
        }

        //获取关卡掉落类型列表
        $stageDropTypeList = Static_Data::getStageDropTypeList();
        if (!empty($stageDropTypeList)){
            foreach ($stageDropTypeList as $stageDropTypeRow){
                Static_Data::getStageDropLimitInfoByType($stageDropTypeRow['type']);
            }
        }

        //获取关卡快速训练消耗列表
        Static_Data::getStageFastTrainList();

        //获取本服最高通关章节衰减列表
        Static_Data::getStageDecayMaxChapterList();

        //获取关卡掉落上限最大限制周期信息
        Static_Data::getStageDropLimitMaxCycleInfo();

        //获取征程训练列表
        $stageTrainList = Static_Data::getStageTrainList();
        if (!empty($stageTrainList)){
            foreach ($stageTrainList as $stageTrainRow){
                $stageTrainInfo = Static_Data::getStageTrainInfo($stageTrainRow['id']);
                if (!empty($stageTrainInfo)){
                    Static_Data::getStageTrainInfoByLevelStageNo($stageTrainInfo['level'], $stageTrainInfo['stage_no']);
                }
            }
        }

        //获取征程训练等级列表
        $stageTrainLevelList = Static_Data::getStageTrainLevelList();
        if (!empty($stageTrainLevelList)){
            foreach ($stageTrainLevelList as $stageTrainLevelRow){
                Static_Data::getStageTrainLevelInfo($stageTrainLevelRow['id']);
                //获取征程训练同等级最大关卡信息
                Static_Data::getStageTrainMaxStageInfo($stageTrainLevelRow['id']);
            }
        }

        //获取征程训练最大等级信息
        Static_Data::getStageTrainMaxLevelInfo();

        //征程训练任务
        $stageTrainTaskTypeList = Static_Data::getStageTrainTaskTypeList();
        foreach ($stageTrainTaskTypeList as $stageTrainTaskTypeRow) {
            $stageTrainTaskList = Static_Data::getStageTrainTaskListByType($stageTrainTaskTypeRow['type']);
            if (!empty($stageTrainTaskList)){
                foreach ($stageTrainTaskList as $stageTrainTaskRow){
                    Static_Data::getStageTrainTaskInfo($stageTrainTaskRow['id']);
                }
            }
        }

        //获取征程训练掉落包列表
        $stageTrainDropList = Static_Data::getStageTrainDropList();
        if (!empty($stageTrainDropList)){
            foreach ($stageTrainDropList as $stageTrainDropRow){
                Static_Data::getStageTrainDropInfo($stageTrainDropRow['id']);
            }
        }

        //获取征程训练宝箱任务列表
        $stageTrainBoxTaskList = Static_Data::getStageTrainBoxTaskList();
        if (!empty($stageTrainBoxTaskList)){
            foreach ($stageTrainBoxTaskList as $stageTrainBoxTaskRow){
                Static_Data::getStageTrainBoxTaskInfo($stageTrainBoxTaskRow['id']);
            }
        }
    }

    /**
     * 达成数量奖励
     * @throws Exception
     */
    private function pointsReward() {
        //支持不同期数配不同奖励
        $list = Dao("Static_PointsReward")->query("state = ?", array(1), 'id, type, period');
        $typeList = [];
        foreach ($list as $item) {
            $typeList[$item['type']][$item['period']][$item['id']] = $item['id'];
        }

        foreach ($typeList as $type => $periods) {
            foreach ($periods as $period => $ids) {
                Static_Data::getPointsRewardList($type, $period);
                foreach ($ids as $id) {
                    Static_Data::getPointsRewardInfo($id);
                }
            }
        }
    }

    /**
     * 好友系统等级
     */
    private function friendLevel() {
        $list = Static_Data::getFriendLevelList();
        foreach ($list as $id) {
            Static_Data::getFriendLevelInfo($id);
        }
    }

    /**
     * 触发礼包
     * @return bool
     * @throws Exception
     */
    private function triggerGift(){
        $list = Dao('Static_ActivityTriggerGift')->query('' , array());
        $subTypeList = array();
        $period = tt_monday_date_format();
        foreach ($list as $row){
            Static_Data::getTriggerGift($row['id']);
           // Static_Data::getTriggerGiftByActivityDetailId($row['activity_detail_id']);
            if($row['type']){
                if(!isset($subTypeList[$row['type']])){
                    $subTypeList[$row['type']] = array();
                }
                //每日 每周触发礼包,本周之前的不再初始化
                if(in_array($row['type'], array(Model_User_ActivityTriggerGift::TRIGGER_TYPE_LOGIN_DAY, Model_User_ActivityTriggerGift::TRIGGER_TYPE_LOGIN_WEEK ))){
                    if($row['sub_type'] && $row['sub_type'] < $period){
                        continue;
                    }
                }
                $subTypeList[$row['type']][$row['sub_type']] = $row['sub_type'];
            }
        }

        Static_Data::getTriggerGifTypeList();
        if($subTypeList){
            foreach ($subTypeList as $type =>$subList){
                foreach ($subList as $subType){
                    Static_Data::getTypeTriggerGiftList($type, $subType);
                }
                Static_Data::getTypeTriggerGiftList($type, 0);
            }
        }
        $typeList = Dao('Static_ActivityTriggerGiftType')->query('' , array());
        if($typeList){
            foreach ($typeList as $typeInfo){
                Static_Data::getTriggerGifTypeInfo($typeInfo['type']);
            }
        }
        return true;
    }

    /**
     * 资源
     */
    private function resource() {
        $list = Dao('Static_Resource')->query("", [], 'id');
        foreach ($list as $row) {
            Static_Data::getResourceDes($row['id']);
        }
    }

    /**
     * 掉落
     */
    private function dropBase() {
        $dropList = Dao('Static_Drop')->query('', array(), 'id');
        if (!empty($dropList)){
            foreach ($dropList as $dropRow){
                Static_Data::getDropInfo($dropRow['id']);
            }
        }


        $list = Dao('Static_DropBase')->query('', array(), 'drop_id');
        $drops = array();
        foreach($list as $info) {
            $drops[$info['drop_id']] = $info['drop_id'];
        }

        foreach($drops as $dropId) {
            Static_Data::getDropBases($dropId);
        }
    }

    /**
     * 积分挑战赛
     * @throws Exception
     */
    private function pveMatch(){
        Static_Data::getPveDailyReward(Model_User_FightPve::PVE_DAILY_REWARD_TYPE_JOIN);
        Static_Data::getPveDailyReward(Model_User_FightPve::PVE_DAILY_REWARD_TYPE_WIN);
        Static_Data::getPveDailyReward(Model_User_FightPve::PVE_DAILY_REWARD_TYPE_STREAK_WIN);
        $freshMaxInfo = Static_Data::getPveFreshMaxCost();
        if(!empty($freshMaxInfo['times'])){
            for ($freshTimes =1;$freshTimes <=$freshMaxInfo['times'];$freshTimes ++){
                Static_Data::getPveMatchCost(Model_User_FightPve::PVE_FRESH_COST, $freshTimes);
            }
        }

        $maxVipLevel = Static_Data::getMaxVipLevel();
        for ($vip = 0; $vip <= $maxVipLevel; $vip ++){
            Static_Data::getPveBuyTimesMaxCost($vip);
        }
        $maxVipTimes = Static_Data::getPveBuyTimesMaxCost($maxVipLevel);
        if(!empty($maxVipTimes['times'])){
            for ($buyTime =1;$buyTime <=$maxVipTimes['times'];$buyTime ++){
                Static_Data::getPveMatchCost(Model_User_FightPve::PVE_BUY_TIMES_COST, $buyTime);
            }
        }
    }

    /**
     * 排名奖励
     * @return bool
     * @throws Exception
     */
    private function rankReward() {
        $list = Dao('Static_RankReward')->querySql("select  `type` , `sub_type` from `rank_reward` GROUP BY `type` , `sub_type`");
        foreach ($list as $row) {
            Static_Data::getRankRewardList($row['type'] , $row['sub_type']);
            Static_Data::getRankRewardMinLimitNumInfo($row['type'] , $row['sub_type']);
        }
        return true;
    }

    /**
     * @desc 球队皮肤
     * @return bool
     * @throws Exception
     */
    private function teamSkin() {
        $list = Static_Data::getTeamSkinList();
        if (!empty($list)){
            foreach ($list as $row) {
                Static_Data::getTeamSkinInfo($row['id']);
            }
        }

        $list = Dao('Static_TeamSkin')->querySql("SELECT `team_id` FROM `team_skin` WHERE `state`=1 GROUP BY `team_id`");
        foreach ($list as $row) {
            Static_Data::getTeamSkinDefaultListByTeamId($row['team_id']);
        }

        return true;
    }

    /**
     * 商城
     * @return bool
     * @throws Exception
     */
    private function shop() {
        $expireTime = tt_time() - 86400 * 30;
        $list = Dao('Static_Shop')->query('state = ? and (end_time = 0 or end_time > ?)', array(1, $expireTime), 'id, type, activity_id');
        $activityShopList = array();
        foreach($list as $info) {
            Static_Data::getShopById($info['id']);
            if($info['type'] == Constant_Param::SHOP_TYPE_ACTIVITY) {
                $activityShopList[$info['activity_id']] = $info['type'];
            }
        }
        // 初始化玩法商城
        $shopRedis = Redis('Shop');
        $model = M("User_Shop");
        $types = Static_Data::getShopTypeList();
        foreach ($types as $type) {
            $typeInfo = Static_Data::getShopType($type);
            Static_Data::getShopListByType($type);
            if($shopRedis->noneTypeShopData($type)) {
                if(!empty($typeInfo['fresh_hour'])){
                    $model->freshTypeShop($type);
                    Redis()->commitMulti();
                }
            }
        }

        // 初始化活动商城
        if(!empty($activityShopList)) {
            foreach ($activityShopList as $activityId => $row) {
                Static_Data::getActivityShopList(Constant_Param::SHOP_TYPE_ACTIVITY, $activityId);
            }
        }
        Static_Data::getLimitShopList();

        // 初始化名宿商城
        if ($model->initCurrentSuper()) {
            RDB()->commitMulti();
        }

        // 初始化教练名宿商城
        if ($model->initCoachCurrentSuper()) {
            RDB()->commitMulti();
        }

        return true;
    }

    /**
     * 爬塔
     * @throws Exception
     */
    private function tower() {
        $list = Dao('Static_Tower')->query('state = ?', array(1), 'id, floor', 'floor asc, id asc');
        foreach ($list as $row) {
            Static_Data::getTowerInfo($row['id']);
            //爬塔模式列表
            $towerTypeList = Static_Data::getTowerTypeList($row['id']);
            foreach ($towerTypeList as $towerTypeId) {
                Static_Data::getTowerTypeInfo($towerTypeId);
            }
        }
        //爬塔列表
        $towerList = Static_Data::getTowerList();
        foreach ($towerList as $floor => $ids) {
            //爬塔buff列表
            $towerBuffList = Static_Data::getTowerBuffList($floor);
            foreach ($towerBuffList as $towerBuffId) {
                //爬塔buff详情
                Static_Data::getTowerBuffInfo($towerBuffId);
            }
        }
        //层级奖励
        Static_Data::getTowerFloorRewardList();
        //通行证
        $passportList = Static_Data::getTowerPassportLevelList();
        foreach ($passportList as $star) {
            Static_Data::getTowerPassportLevelInfo($star);
        }
    }


    //活动礼包
    private function activityGift(){
        $activityList = [];
        $nowTime = tt_time();
        $list = Dao('Static_ActivityGift')->query("state = ? and (end_time = ? or end_time > ? or end_time < ?)", array(1, 0, $nowTime, 100),'id, activity_id, type');
        if($list){
            $serverList = Static_Data::getServerList();
            foreach ($serverList as $serverRow) {
                foreach ($list as $row){
                    Static_Data::getActivityGift($serverRow['id'], $row['id']);
                    $activityList[$row['activity_id']][$row['type']] = $row['type'];
                }
            }
        }
        foreach ($activityList as $activityId => $types) {
            foreach ($types as $type) {
                Static_Data::getActivityGiftList($activityId, $type);
            }
            Static_Data::getActivityGiftList($activityId, 0);
        }
        //设置免费礼包更新时间
        M("User_ActivityGift")->checkSetActivityGiftFreeTime();
        return true;
    }

    //月卡
    private function monthCard(){
        $types = array();
        $list = Dao('Static_MonthCard')->query('', array(), 'id, type, activity_id');
        if($list){
            foreach ($list as $info) {
                Static_Data::getMonthCardInfo($info['id']);
                $types[$info['type']][$info['activity_id']] = $info['activity_id'];
            }
        }
        foreach ($types as $type => $activityIds) {
            foreach ($activityIds as $activityId) {
                Static_Data::getMonthCardList($type, $activityId);
                Static_Data::getMonthCardList(0, $activityId);
            }
            Static_Data::getMonthCardList($type);
        }
        Static_Data::getMonthCardList(0);
        Static_Data::getAllMonthCardList();
        return true;
    }

    //充值
    private function currencyExchange(){
        $types = array();
        $list = Dao('Static_CurrencyExchange')->query('state =?', array(1), 'id, credit_type');
        if($list){
            foreach ($list as $row){
                Static_Data::getCurrencyExchangeInfo($row['id']);
                if(!isset($types[$row['credit_type']])){
                    $types[$row['credit_type']] = $row['credit_type'];
                    Static_Data::getCurrencyExchangeTypeList($row['credit_type']);
                }
            }
        }
        //英雄币兑换数据列表
        $cashList = Dao('Static_CashExchange')->query('', array(), 'id');
        if($cashList){
            foreach ($cashList as $cashRow){
                Static_Data::getCashExchangeInfo($cashRow['id']);
            }
        }
        Static_Data::getCashExchangeList();
        return true;
    }

    /**
     * 成长基金活动
     */
    private function activityFund(){
        //基金列表
        $fundList = Static_Data::getFundList();
        //基金奖励
        if (!empty($fundList)){
            foreach ($fundList as $fundInfo) {
                Static_Data::getFundRewardList($fundInfo['id']);
            }
        }
        return true;
    }

    /**
     * vip等级+vip特权
     * @throws Exception
     */
    private function vip() {
        $list = Dao('Static_Vip')->query('', array(), 'id, max_exp');
        foreach($list as $info) {
            Static_Data::getVipInfo($info['id']);
        }

        Static_Data::getVipList();
        Static_Data::getMaxVipLevel();

        //vip特权
        $list = Dao('Static_VipPrivilege')->query('', array(), 'id');
        foreach ($list as $info) {
            Static_Data::getVipPrivilegeInfo($info['id']);
        }
        Static_Data::getVipPrivilegeList();
    }

    /**
     * @desc 球队图标
     * @return bool
     * @throws Exception
     */
    private function teamIcon() {
        $list = Static_Data::getTeamIconList();
        if (!empty($list)){
            foreach ($list as $row) {
                Static_Data::getTeamIconInfo($row['id']);
            }
        }

        $list = Dao('Static_TeamIcon')->querySql("SELECT `team_id` FROM `team_icon` WHERE `state`=1 GROUP BY `team_id`");
        foreach ($list as $row) {
            Static_Data::getTeamIconDefaultListByTeamId($row['team_id']);
        }

        return true;
    }

     /**
      * boss
      * @return bool
      * @throws Exception
      */
    private function boss(){
       
        return true;
    }

    /**
     * @desc 卡册
     * @throws Exception
     */
    private function cardBook(){

        $cardIdArr = array();

        Static_Data::getCardBookList();

        $typeList = Static_Data::getCardBookTypeList();
        foreach ($typeList as $typeRow) {
            $list = Static_Data::getCardBookListByType($typeRow['type']);
            if (!empty($list)){
                foreach ($list as $row){
                    Static_Data::getCardBookInfo($row['id']);

                    $memberList = Static_Data::getCardBookMemberList($row['id']);
                    if (!empty($memberList)){
                        foreach ($memberList as $memberRow){
                            $staticCardBookMemberInfo = Static_Data::getCardBookMemberInfo($row['id'], $memberRow['card_id']);
                            $cardIdArr[$staticCardBookMemberInfo['card_id']] = $staticCardBookMemberInfo['card_id'];
                        }
                    }

                    $taskList = Static_Data::getCardBookTaskList($row['id']);
                    if (!empty($taskList)){
                        foreach ($taskList as $taskRow){
                            Static_Data::getCardBookTaskInfo($taskRow['id']);
                        }
                    }
                }
            }
        }

        $levelList = Static_Data::getCardBookLevelList();
        if (!empty($levelList)){
            foreach ($levelList as $levelRow){
                Static_Data::getCardBookLevelInfo($levelRow['id']);
            }
        }
        Static_Data::getCardBookMaxLevel();

        Static_Data::getCardBookPointList();

        if (!empty($cardIdArr)){
            foreach ($cardIdArr as $cardId){
                //根据卡牌id获取卡册列表
                Static_Data::getCardBookListByCardId($cardId);
            }
        }
    }

    /**
     * 功能列表
     * @return bool
     */
    private function functions() {
        $types = [];
        $list = Dao('Static_Functions')->query('', [], 'id,identify, type');
        foreach ($list as $item) {
            Static_Data::getFunctionRow($item['id']);
            Static_Data::getFunctionInfo($item['identify']);
            $types[$item['type']] = $item['type'];
        }
        foreach ($types as $type) {
            Static_Data::getTypeFunctionList($type);
            Static_Data::getFunctionList($type);
        }
        return true;
    }

    /**
     * 联盟
     * @return bool
     * @throws Exception
     */
    private function society(){
        $list = Dao('Static_SocietyLevel')->query();
        if($list){
            foreach($list as $row){
                Static_Data::getSocietyLevelInfo($row['level']);
            }
        }
        Static_Data::getSocietyMaxLevelInfo();

        //联盟签到
        $societySignList = Static_Data::getSocietySignList();
        if (!empty($societySignList)){
            foreach ($societySignList as $societySignRow){
                Static_Data::getSocietySignInfo($societySignRow['type']);
            }
        }

        //联盟签到任务
        $societySignTaskList = Static_Data::getSocietySignTaskList();
        if (!empty($societySignTaskList)){
            foreach ($societySignTaskList as $societySignTaskRow){
                Static_Data::getSocietySignTaskInfo($societySignTaskRow['id']);
            }
        }

        //联盟采购礼包
        $societyPurchaseList = Static_Data::getSocietyPurchaseList();
        if (!empty($societyPurchaseList)){
            foreach ($societyPurchaseList as $societyPurchaseRow){
                Static_Data::getSocietyPurchaseInfo($societyPurchaseRow['id']);
            }
        }

        //联盟充值
        $societyRechargeList = Static_Data::getSocietyRechargeList();
        if (!empty($societyRechargeList)){
            foreach ($societyRechargeList as $societyRechargeRow){
                Static_Data::getSocietyRechargeInfo($societyRechargeRow['id']);
            }
        }

        //联盟打造奖杯
        $societyForgeCupList = Static_Data::getSocietyForgeCupList();
        if (!empty($societyForgeCupList)){
            foreach ($societyForgeCupList as $societyForgeCupRow){
                Static_Data::getSocietyForgeCupInfo($societyForgeCupRow['id']);
                //获取联盟打造奖杯奖励列表
                $societyForgeCupRewardList = Static_Data::getSocietyForgeCupRewardList($societyForgeCupRow['id']);
                if (!empty($societyForgeCupRewardList)){
                    foreach ($societyForgeCupRewardList as $societyForgeCupRewardRow){
                        //获取联盟打造奖杯奖励信息
                        Static_Data::getSocietyForgeCupRewardInfo($societyForgeCupRewardRow['id']);
                    }
                }
            }
        }

        //联盟打造经验
        $societyForgePartExpList = Static_Data::getSocietyForgePartExpList();
        if (!empty($societyForgePartExpList)){
            foreach ($societyForgePartExpList as $societyForgePartExpRow){
                Static_Data::getSocietyForgePartExpInfo($societyForgePartExpRow['id']);
            }
        }

        //获取联盟打造部位类别列表
        $societyForgePartTypeList = Static_Data::getSocietyForgePartTypeList();
        if (!empty($societyForgePartTypeList)){
            foreach ($societyForgePartTypeList as $type){
                $societyForgePartLevelList = Static_Data::getSocietyForgePartLevelList($type);
                if (!empty($societyForgePartLevelList)){
                    foreach ($societyForgePartLevelList as $societyForgePartLevelRow){
                        Static_Data::getSocietyForgePartLevelInfo($type, $societyForgePartLevelRow['level']);
                    }
                }
            }
        }

        //联盟红包
        $list = Dao('Static_SocietyRedPacket')->query('state = ?', array(1), 'id,condition_num', 'condition_num asc');
        if($list){
            foreach($list as $row){
                Static_Data::getSocietyRedPacketInfo($row['id']);
                Static_Data::getSocietyRedPacketInfoByConditionNum($row['condition_num']);
            }
        }

        return true;
    }

    private function task() {
        $list = Dao('Static_Task')->query();
        foreach ($list as $item) {
            Static_Data::getTaskInfo($item['id']);
        }
        Static_Data::getDefaultTaskId();
    }

    /**
     * 天赋
     */
    private function cardFactor() {
        $list = Dao('Static_CardFactor')->query('state = ?', array(1), 'id', 'floor asc');
        foreach ($list as $row) {
            $factorInfo = Static_Data::getCardFactorInfo($row['id']);
            $factorBuffList = Static_Data::getCardFactorBuffList($row['id']);
            for($i = 1; $i <= 3; $i ++) {
                Static_Data::getAttrCardFactorBuffList($factorInfo['id'], $i);
            }
            foreach ($factorBuffList as $factorBuffId) {
                Static_Data::getCardFactorBuffInfo($factorBuffId);
            }

            Static_Data::getCardFactorList($factorInfo['type'], $factorInfo['card_type'], $factorInfo['quality']);
        }
    }

    /**
     * [title 称号]
     * @Author: Lvzhaoxing
     * @Time: 2023/8/15   13:38
     */
    private function title(){
        $list = Static_Data::getTitleList();
        foreach ($list as $row){
            Static_Data::getTitleInfo($row['id']);
        }
        $types = Model_User_Title::TITLE_TYPE;
        foreach ($types as $type){
            Static_Data::getTitleByTypeList($type);
        }
    }

    /**
     * 羁绊
     * @throws Exception
     */
    private function yoke() {
        $list = Static_Data::getCardYokeList();
        $templateMemberIds = array();
        foreach ($list as $row) {
            Static_Data::getCardYoke($row['id']);
            $yokeDetailList = Static_Data::getCardYokeDetail($row['id']);
            foreach ($yokeDetailList as $templateMemberId => $detailId) {
                Static_Data::getCardYokeDetailById($detailId);
                $templateMemberIds[$templateMemberId] = $templateMemberId;
            }

            $yokeLevelList = Static_Data::getCardYokeLevelList($row['id']);
            foreach ($yokeLevelList as $yokeLevelId) {
                $yokeLevelInfo = Static_Data::getCardYokeLevelInfo($yokeLevelId);
                Static_Data::getCardYokeLevelInfoByStar($yokeLevelInfo['yoke_id'], $yokeLevelInfo['stage'], $yokeLevelInfo['star']);

                $yokeLevelBuffList = Static_Data::getCardYokeLevelBuffList($yokeLevelId);
                foreach ($yokeLevelBuffList as $yokeLevelBuffId) {
                    Static_Data::getCardYokeLevelBuffInfo($yokeLevelBuffId);
                }
            }
        }

        //球员转换羁绊球员列表
        foreach ($templateMemberIds as $templateMemberId) {
            Static_Data::getTemplateMemberYokeList($templateMemberId);
            Static_Data::getYokeMemberChangeCpCard($templateMemberId);
        }
    }

    /**
     * 新手引导
     */
    private function guide() {
        $staticGuideIds = Static_Data::getGuideList();
        $pidList = [];
        foreach ($staticGuideIds as $staticGuideId) {
            $staticGuideInfo = Static_Data::getGuideInfo($staticGuideId);
            if (!empty($staticGuideInfo['pid'])) {
                $pidList[$staticGuideInfo['pid']] = $staticGuideInfo['pid'];
            }
        }

        foreach ($pidList as $pid) {
            Static_Data::getGroupGuideList($pid);
        }
    }

    /**
     * [activityPayGearDetail 每日累计充值明细]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/8/25   17:00
     */
    private function activityPayGearDetail(){
        $serverList = Static_Data::getServerList();
        foreach ($serverList as $serverRow){
            $activityList = Static_Data::getTypeActivityListRewardEndTime($serverRow['id'], Constant_Param::ACTIVITY_TYPE_DAY_PAY_SUM);
            foreach ($activityList as $activityInfo){
                $list = Static_Data::getActivityPayGearDetailList($activityInfo['id']);
                foreach ($list as $info){
                    Static_Data::getActivityPayGearDetailInfo($info['id']);
                    Static_Data::getActivityPayGearInfo($info['gear_id']);
                }
            }
        }
    }

    /**
     * [activityPayGear 每日累计充值挡位]
     * @Author: Lvzhaoxing
     * @Time: 2023/12/6   13:39
     */
    private function activityPayGear(){
        $list = Dao('Static_ActivityPayGear')->query();
        foreach ($list as $info){
            Static_Data::getActivityPayGearInfo($info['id']);
        }
    }

    /**
     * @desc 技能
     * @return bool
     * @throws Exception
     */
    private function skill(){
        //技能
        $list = Dao('Static_Skill')->query('', array(), "id", 'id');
        if($list){
            foreach($list as $row){
                Static_Data::getSkillInfo($row['id']);
            }
        }

        //强化
        $intensifyMaxLevelArr = array();
        $list = Dao('Static_SkillIntensify')->querySql('SELECT skill_id,`level` FROM `skill_intensify` GROUP BY skill_id,`level`');
        if (!empty($list)){
            foreach ($list as $row){
                Static_Data::getSkillIntensifyInfo($row['skill_id'], $row['level']);
                if (empty($intensifyMaxLevelArr[$row['skill_id']])){
                    $intensifyMaxLevelArr[$row['skill_id']] = Static_Data::getSkillIntensifyMaxLevelInfo($row['skill_id']);
                }
            }
        }

        //进阶
        $advanceMaxLevelArr = array();
        $list = Dao('Static_SkillAdvance')->querySql('SELECT skill_id,`level` FROM `skill_advance` GROUP BY skill_id,`level`');
        if (!empty($list)){
            foreach ($list as $row){
                Static_Data::getSkillAdvanceInfo($row['skill_id'], $row['level']);
                if (empty($advanceMaxLevelArr[$row['skill_id']])){
                    $advanceMaxLevelArr[$row['skill_id']] = Static_Data::getSkillAdvanceMaxLevelInfo($row['skill_id']);
                }
            }
        }

        //品质
        $list = Dao('Static_SkillQuality')->query('', array(), "id", 'id');
        if($list){
            foreach($list as $row){
                Static_Data::getSkillQualityInfo($row['id']);
            }
        }

        //技能副属性buff
        $list = Dao('Static_SkillSubBuff')->querySql('SELECT quality FROM `skill_sub_buff` GROUP BY quality');
        if (!empty($list)){
            foreach ($list as $row){
                Static_Data::getSkillSubBuffListByQuality($row['quality']);
            }
        }

        return true;
    }

    /**
     * 服务器列表
     */
    private function server() {
        Static_ResetData::serverList();
        Static_Data::$reset = true;
        Static_CrossData::getNewOpenServerList();
        $list = Dao('Static_Cross_Server')->query('state > ? or plan_merge_time > ?', array(0, tt_time()), 'id, state');
        foreach ($list as $server) {
            Static_Data::getServerInfo($server['id']);
            if ($server['state'] == 2) {
                Static_Data::getLatestServerByOldId($server['id']);
            }
        }
        //服务器分组
        $list = Dao('Static_Cross_ServerGroup')->query('', array(), 'id');
        foreach ($list as $row) {
            Static_Data::getServerGroupInfo($row['id']);
        }
    }

    /**
     * 任务组 球员签约
     * @throws Exception
     */
    private function taskGroup() {
        $list = Static_Data::getTaskGroupList();
        foreach ($list as $taskGroupId) {
            Static_Data::getTaskGroupInfo($taskGroupId);
            Static_Data::getTaskGroupDetailList($taskGroupId);
        }
    }

    /**
     * 经典时刻活动
     * @return bool
     */
    private function activityMoment() {
        $list = Dao('Static_ActivityMoment')->query();
        foreach ($list as $row) {
            Static_ResetData::activityMoment($row['id']);
        }
        return true;
    }

    /**
     * @desc 广告
     * @return bool
     */
    private function advertising() {
        $adList = Static_Data::getAdvertisingList();
        foreach ($adList as $v) {
            Static_Data::getAdvertisingInfo($v['id']);
        }

        $achievementList = Static_Data::getAdvertisingAchievementList();
        foreach ($achievementList as $v) {
            Static_Data::getAdvertisingAchievementInfo($v['id']);
        }

        return true;
    }

    /**
     * 订阅
     */
    private function subscription() {
        $channelTypeList = Static_Data::getSubscriptionChannelTypeList();
        foreach ($channelTypeList as $channelType) {
            $list = Static_Data::getSubscriptionList($channelType);
            if(!empty($list)) {
                foreach ($list as $type => $subscriptionList) {
                    foreach ($subscriptionList as $id) {
                        $info = Static_Data::getSubscriptionInfo($id);
                        Static_Data::getSubscriptionInfoByIdentify($channelType, $info['identify']);
                    }
                }
            }
            Static_Data::getSubscriptionCronList($channelType);
        }

    }

    /*
     * 推广场景
     */
    private function adScene(){
        $list = Dao('Static_AdScene')->query('', [], 'type,scene_type');
        foreach ($list as $row){
            Static_Data::getAdSceneList($row['type']);
        }
    }

    /**
     * @desc 范特西
     *  @throws Exception
     */
    private function fantasy(){
        if(empty(C('IS_CROSS_SERVER'))) {
            return false;
        }

        $season = tt_season();

        $startTime = tt_time() - Model_User_FantasyRoom::FINISH_ROOM_EXPIRE_TIME - Model_User_FantasyRoom::DELAY_EXPIRE_TIME;
        $list = Dao('Static_Cross_FantasyRoom')->query('stake_end_time >= ?', array($startTime), 'id');
        foreach($list as $info) {
            Static_CrossData::getFantasyRoomInfo($info['id']);
        }

        //球员
        $list = Dao('Static_Cross_FantasyMember')->query('', array(), 'id, pid, member_type');
        foreach($list as $info) {
            Static_CrossData::getFantasyMemberIdByPid($info['pid'] , $info['member_type']);
            Static_CrossData::getFantasyMemberInfo($info['id']);
            Static_CrossData::getFantasyMemberMatch($info['id'], $season);
            Static_CrossData::getFantasyMemberSeasonInfo($info['id'], $season);
            Static_CrossData::getFantasyMemberNextMatch($info['id'], $season);
            Static_CrossData::getFantasyMemberNextMatchList($info['id'], $season);
        }

        //球员扩展信息
        $list = Dao('Static_Cross_FantasyMemberExtra')->query('', array(), 'id, team_id, roto_id');
        $teams = array();
        foreach($list as $info) {
            Static_CrossData::getFantasyMemberExtraInfo($info['id']);

            Static_CrossData::getFantasyMemberLastMatchInfo($season , $info['id'] , $info['team_id']);
            Static_CrossData::getFantasyMemberLastTenMatchs($info['id'] , $season);
            $teams[$info['team_id']] = $info['team_id'];
        }

        //比赛信息
        $list = Dao('Static_Cross_FantasyMatch')->query('season = ?', array($season), 'id,start_time');
        $dayList = [];
        foreach($list as $info) {
            Static_CrossData::getFantasyMatchInfo($info['id']);
        }

        //房间奖励
        $list = Dao('Static_Cross_FantasyReward')->query('', array(), 'id');
        foreach($list as $info) {
            $rewardInfo = Static_CrossData::getFantasyRewardInfo($info['id']);
            Static_CrossData::getFantasyRewardRangeInfo($rewardInfo['reward_range_id']);
        }

        //获取范特西之王阶段列表
        $stageList = Static_CrossData::getFantasyKingStageList();
        if (!empty($stageList)){
            foreach ($stageList as $stageRow){
                Static_CrossData::getFantasyKingStageInfo($stageRow['id']);
            }
        }
    }

    /**
     * 卡牌皮肤
     */
    private function cardSkin() {
        $tmpList = array();
        $list = Dao('Static_CardSkin')->query('state = ?', array(1), 'id, template_member_id', 'sort asc');
        if(!empty($list)) {
            foreach ($list as $tmp) {
                if(!isset($tmpList[$tmp['template_member_id']])){
                    Static_Data::getCardSkinList($tmp['template_member_id']);
                }
                Static_Data::getCardSkin($tmp['id']);
            }
        }
        Static_Data::getAllCardSkin();
        Static_Data::getCardSkinMemberList();

    }

    private function gift() {
        $list = Dao('Static_Gift')->query('state = ?', array(1), 'id');
        foreach ($list as $item) {
            Static_Data::getGiftInfo($item['id']);
        }
    }

    /**
     * 球队保卫
     */
    private function activityTeamDefenseStage() {
        $teamDefenseStageList = Static_Data::getTeamDefenseStageList();
        foreach ($teamDefenseStageList as $teamDefenseStageIdList) {
            foreach ($teamDefenseStageIdList as $teamDefenseStageId) {
                Static_Data::getTeamDefenseStageInfo($teamDefenseStageId);
            }
        }
        //获取战力比分列表
        Static_Data::getAbilityDiffList();
        //根据战力比分列表
        Static_Data::getAbilityScoreList();
        //获取球队保卫阵容卡牌升级列表
        $teamDefenseUpgradeLevelList = Static_Data::getTeamDefenseLevelList();
        foreach ($teamDefenseUpgradeLevelList as $pos => $teamDefenseUpgradeLevel) {
            Static_Data::getTeamDefenseMinLevel($pos);
            Static_Data::getTeamDefenseMaxLevel($pos);
            foreach ($teamDefenseUpgradeLevel as $teamDefenseUpgradeLevelInfo) {
                Static_Data::getTeamDefenseLevelInfo($teamDefenseUpgradeLevelInfo['id']);
            }
        }

        Static_Data::getTeamDefenseStageLevelList();
        Static_Data::getTeamDefenseStageAbilityList();
    }

    /**
     * 圣诞大战奖励
     * @throws Exception
     */
    private function activityChristmasPointsReward() {
        //支持不同期数配不同奖励
        $list = Dao("Static_ActivityChristmasPointsReward")->query("state = ?", array(1), '*');
        foreach ($list as $row) {
            Static_Data::getActivityChristmasPointsRewardInfo($row['id']);
            Static_Data::getActivityChristmasPointsRewardList($row['npc_id'], $row['type'], $row['period']);
        }
    }

    /**
     * 全国大赛 跨服缓存
     * @throws Exception
     */
    private function nation() {
        if(empty(C('IS_CROSS_SERVER'))) {
            return false;
        }
        $list = Dao('Static_Cross_NationReward')->query('', array(), 'type, round');
        if($list){
            foreach ($list as $row) {
                Static_CrossData::getNationRoundReward($row['type'], $row['round']);
            }
        }
        Static_CrossData::getNationRelatedRewardList();

        $careerList = Dao('Static_Cross_NationCareer')->query('', array(), 'id');
        if($careerList){
            foreach ($careerList as $row){
                Static_CrossData::getNationCareer($row['id']);
            }
        }
        $careerTypes = Static_CrossData::getNationCareerTypeList();
        if($careerTypes){
            foreach ($careerTypes as $type=>$subList){
                foreach ($subList as $subType){
                    Static_CrossData::getNationCareerList($type, $subType);
                }
            }
        }
        Static_CrossData::getNationTemplate();
        Static_CrossData::getParam(Model_User_Nation::CROSS_SOLID_NATION_PARAMETER);
    }

    /**
     * [gachapon 扭蛋]
     * @Author: Lvzhaoxing
     * @Time: 2024/1/22   11:23
     */
    private function gachapon(){
        $list = Dao('Static_Gachapon')->query('', [], 'id,activity_id,state');
        $activityIds = [];
        foreach ($list as $row){
            Static_Data::getGachapon($row['id']);
            if(!empty($row['state']) && !empty($row['activity_id']) && !in_array($row['activity_id'], $activityIds)){
                $activityIds[] = $row['activity_id'];
            }
        }
        foreach ($activityIds as $activityId){
            Static_Data::getGachaponDefault($activityId);
            $list = Static_Data::getGachaponList($activityId);
            foreach ($list as $row){
                Static_Data::getGachaponRewardList($row['id']);
            }
        }
        $list = Dao('Static_GachaponReward')->query('state=?', [1], 'gachapon_id,num');
        foreach ($list as $row){
            Static_Data::getGachaponReward($row['gachapon_id'], $row['num']);
        }

        $list = Dao('Static_GachaponWeight')->query('state=?', [1]);
        foreach ($list as $row){
            Static_Data::getGachaponWeight($row['gachapon_id'], $row['num']);
        }
    }


    /**
     * 全明星
     */
    private function activityAllStar() {
        $nowTime = tt_time();
        $list = Dao("Static_ActivityAllStar")->query("", array(), "activity_id", "id asc", 0, 0, true);
        foreach ($list as $info) {
            $activityInfo = Static_Data::getActivityInfo($info['activity_id']);
            if (!($nowTime >= $activityInfo['start_time'] - Constant_Param::ACTIVITY_LEAD_TIME && $nowTime <= $activityInfo['reward_end_time'])) {
                continue;
            }
            $cardList = Static_Data::getAllStarCardList($info['activity_id']);
            foreach (array(1, 2) as $division) {
                foreach (array(10, 20) as $position) {
                    Static_Data::getAllStarPositionCardList($info['activity_id'], $division, $position);
                }
            }
            Static_Data::getAllStarCardDivisionList($info['activity_id']);
            $stageList = Static_Data::getAllStarStageList($info['activity_id']);
            foreach ($stageList as $item) {
                Static_Data::getAllStarStageRoundInfo($info['activity_id'], $item['stage'], $item['round']);
            }
            foreach ($cardList as $row) {
                Static_Data::getAllStarCardInfo($row['activity_id'], $row['card_id']);
            }
        }
    }

    /**
     * [amassFortunes 招财进宝]
     * @Author: Lvzhaoxing
     * @Time: 2024/1/24   20:18
     */
    private function amassFortunes(){
        $now = tt_time();
        $list = Dao("Static_ActivityAmassFortunes")->query('state=?', [1]);
        foreach ($list as $row){
            $activityRow = Static_Data::getActivityInfo($row['activity_id']);
            if (empty($activityRow) || empty($activityRow['state']) || $now < $activityRow['start_time'] || $now > $activityRow['reward_end_time']) {
                if(empty($activityRow['is_new_template'])){
                    continue;
                }
            }
            $amassFortunesList = Static_Data::getActivityAmassFortunesList($activityRow['id']);
            foreach ($amassFortunesList as $amassFortunesRow){
                Static_Data::getActivityAmassFortunes($amassFortunesRow['activity_id'], $amassFortunesRow['buy_type'], $amassFortunesRow['buy_num']);
            }
        }
    }

    /**
     * [blindBox 盲盒活动]
     * @Author: Lvzhaoxing
     * @Time: 2024/1/26   14:53
     */
    private function blindBox(){
        $now = tt_time();
        $list = Dao("Static_ActivityBlindBox")->query();
        foreach ($list as $row){
            Static_Data::getActivityBlindBox($row['id']);
            Static_Data::getBlindBoxDetailMaxLevel($row['id']);
            $blindBoxList = Static_Data::getActivityBlindBoxList($row['activity_id']);
            foreach ($blindBoxList as $blindBox){
                $detailList = Static_Data::getActivityBlindBoxDetailList($blindBox['id']);
                foreach ($detailList as $detail){
                    Static_Data::getActivityBlindBoxDetail($detail['id']);
                }
            }
            //次数奖励
            $boxRewardList = Dao('Static_ActivityBlindBoxReward')->query('box_id= ? and state=?', [$row['id'], 1]);
            foreach ($boxRewardList as $boxRewardRow){
                Static_Data::getActivityBlindBoxRewardList($boxRewardRow['box_id'], $boxRewardRow['type']);
                Static_Data::getActivityBlindBoxReward($boxRewardRow['id']);
            }
        }
    }

    /**
     * boos/个人boss通行证 1boss 2个人boss
     * @throws Exception
     */
    private function bossPassport() {
        foreach ([1, 2] as $type) {
            $list = Static_Data::getBossPassportLevelList($type);
            if(!empty($list)) {
                foreach ($list as $id) {
                    Static_Data::getBossPassportLevelInfo($id);
                }
            }
        }
    }

    /**
     * 球员昵称
     */
    private function cardNickname()
    {
        $list = Dao('Static_CardNickname')->query('state=?', [1], 'id');
        foreach ($list as $row) {
            Static_Data::getCardNickname($row['id']);
        }
    }

    /**
     * @desc 球星抱团
     * @throws Exception
     */
    private function starHuddle(){
        //球星抱团
        $starHuddleList = Static_Data::getStarHuddleList();
        if (!empty($starHuddleList)){
            foreach ($starHuddleList as $starHuddleRow){
                Static_Data::getStarHuddleInfo($starHuddleRow['no']);
            }
        }

        $taskList = Static_Data::getStarHuddleTaskList();
        if (!empty($taskList)){
            foreach ($taskList as $taskRow){
                Static_Data::getStarHuddleTaskInfo($taskRow['id']);
            }
        }

        $scoreRewardList = Static_Data::getStarHuddleScoreRewardList();
        if (!empty($scoreRewardList)){
            foreach ($scoreRewardList as $scoreRewardRow){
                Static_Data::getStarHuddleScoreRewardInfo($scoreRewardRow['id']);
            }
        }
    }

    /**
     * @desc 球迷巴士
     * @throws Exception
     */
    private function fanBus(){
        $fanBusTemplateNoList = Static_Data::getFanBusTemplateNoList();
        if (!empty($fanBusTemplateNoList)){
            foreach ($fanBusTemplateNoList as $no){
                Static_Data::getFanBusList($no);
            }
        }

        $taskList = Static_Data::getFanBusTaskList();
        if (!empty($taskList)){
            foreach ($taskList as $taskRow){
                Static_Data::getFanBusTaskInfo($taskRow['id']);
            }
        }

        $list = Dao('Static_FanBusNo')->query('', [], 'id');
        foreach ($list as $row) {
            Static_Data::getFanBusInfo($row['id']);
        }
    }

    /**
     * @desc 教练卡包品质列表
     */
    private function coachCardShopMap() {
        if(empty(self::$cardShopQualityMap)) {
            $qMap = array();
            $list = Dao("Static_CardQuality")->query("", array(), "*", "id");
            foreach ($list as $v) {
                $qMap[0][$v["id"]] = $v;
            }

            self::$cardShopQualityMap = $qMap;
        }

        if(empty(self::$coachCardMap)) {
            $map = array();
            $cardList = Dao('Static_CoachCard')->query("", array(), "id, quality");
            foreach ($cardList as $v) {
                $map[0][$v["id"]] = array("quality" => $v["quality"]);
            }

            self::$coachCardMap = $map;
        }
    }

    /**
     * @desc 教练卡包商城
     * @return bool
     * @throws Exception
     */
    private function coachCardShop() {
        self::coachCardShopMap();

        $initCoachCardShopList = [];
        $relationType = Constant_Param::SERVER_RELATION_COACH_CARD_SHOP;
        $serverList = Static_Data::getServerList();
        foreach ($serverList as $serverRow){
            $serverIds = [C('APP_INFO.server_id'), $serverRow['id']];
            $serverIds = implode(',', $serverIds);
            $shopTypeArr = array();
            $shopActivityIdArr = array();
            $list = Dao('Static_CoachCardShop')->querySql("
                    SELECT
                        id, 
                        shop_type,
                        `type`,
                        activity_id  
                    FROM
                        coach_card_shop 
                    WHERE
                        state = 1 
                        AND server_type = 1 
                    UNION ALL
                    SELECT
                        m.id, 
                        m.shop_type,
                        m.`type`,
                        m.activity_id  
                    FROM
                        coach_card_shop AS m
                        INNER JOIN server_relation AS s ON s.server_id in ($serverIds) 
                        AND s.type = $relationType 
                        AND s.relation_id = m.id 
                        AND s.state = 1 
                    WHERE
                        m.state = 1 
               ");

            foreach ($list as $v) {
                if (isset($initCoachCardShopList[$v["id"]])) {
                    continue;
                }
                $initCoachCardShopList[$v["id"]] = 1;
                Static_Data::getCoachCardShop($v["id"], self::$coachCardMap[$v["shop_type"]] ?? array(), self::$cardShopQualityMap[$v["shop_type"]] ?? array());
                Static_Data::getCoachCardShopDetailList($v["id"]);
            }

            foreach ($list as $v) {
                $shopTypeArr[$v['shop_type']] = $v['shop_type'];
                if (!empty($v['activity_id'])){
                    $shopActivityIdArr[$v['activity_id']] = $v['activity_id'];
                }
            }

            foreach ($shopTypeArr as $shopType) {
                Static_Data::getCoachCardShopList($serverRow['id'], $shopType);
            }
            //活动卡包
            foreach ($shopActivityIdArr as $activityId) {
                Static_Data::getCoachActivityCardShopList($serverRow['id'], $activityId);
            }
        }


        return true;
    }

    /**
     * @desc 教练卡牌
     * @throws Exception
     */
    private function coachCard(){
        $list = Dao('Static_CoachCard')->query('', array(), 'id, quality');
        foreach ($list as $item) {
            Static_Data::getCoachCardInfo($item['id']);
        }
    }

    /**
     * @desc 教练卡册
     * @throws Exception
     */
    private function coachCardBook(){

        $cardIdArr = array();

        Static_Data::getCoachCardBookList();

        $typeList = Static_Data::getCoachCardBookTypeList();
        foreach ($typeList as $typeRow) {
            $list = Static_Data::getCoachCardBookListByType($typeRow['type']);
            if (!empty($list)){
                foreach ($list as $row){
                    Static_Data::getCoachCardBookInfo($row['id']);

                    $memberList = Static_Data::getCoachCardBookMemberList($row['id']);
                    if (!empty($memberList)){
                        foreach ($memberList as $memberRow){
                            $staticCardBookMemberInfo = Static_Data::getCoachCardBookMemberInfo($row['id'], $memberRow['card_id']);
                            $cardIdArr[$staticCardBookMemberInfo['card_id']] = $staticCardBookMemberInfo['card_id'];
                        }
                    }

                    $taskList = Static_Data::getCoachCardBookTaskList($row['id']);
                    if (!empty($taskList)){
                        foreach ($taskList as $taskRow){
                            Static_Data::getCoachCardBookTaskInfo($taskRow['id']);
                        }
                    }
                }
            }
        }

        $levelList = Static_Data::getCoachCardBookLevelList();
        if (!empty($levelList)){
            foreach ($levelList as $levelRow){
                Static_Data::getCoachCardBookLevelInfo($levelRow['id']);
            }
        }
        Static_Data::getCoachCardBookMaxLevel();

        Static_Data::getCoachCardBookPointList();

        if (!empty($cardIdArr)){
            foreach ($cardIdArr as $cardId){
                //根据卡牌id获取卡册列表
                Static_Data::getCoachCardBookListByCardId($cardId);
            }
        }
    }

    /**
     * 教练
     */
    private function coach() {
        $list = Static_Data::getCoachPositionList();
        if (!empty($list)){
            foreach ($list as $row){
                Static_Data::getCoachPositionInfo($row['id']);
            }
        }
        $list = Dao("Static_CoachCardLevel")->query('', array(), "quality, level");
        foreach ($list as $row) {
            Static_Data::getCoachCardQualityLevel($row['quality'], $row['level']);
        }
        $list = Dao("Static_CoachCardStar")->query('', array(), "quality, star");
        foreach ($list as $row) {
            Static_Data::getCoachCardStarInfo($row['quality'], $row['star']);
        }

        $list = Dao('Static_CoachAbilityAttr')->query('', [], 'type', 'type', 0, 0, true);
        foreach ($list as $row) {
            Static_Data::getCoachAbilityAttrList($row['type']);
        }

        $list = Dao('Static_CoachRestraint')->query('', [], 'quality, star');
        foreach ($list as $row) {
            Static_Data::getCoachRestraintInfo($row['quality'], $row['star']);
        }
        return true;
    }

    /**
     * 教练进修
     * @return true
     */
    public function coachFurther() {
        $list = Dao("Static_CoachFurther")->query('', array(), "id, quality, max_level");
        $qualityArr = array();
        foreach ($list as $row) {
            Static_Data::getCoachFurtherInfo($row['id']);
            $furtherDetailList = Static_Data::getCoachFurtherDetailList($row['id']);
            foreach ($furtherDetailList as $detailId) {
                Static_Data::getCoachFurtherDetailInfo($detailId);
                $furtherLevelList = Static_Data::getCoachFurtherDetailLevelList($detailId);
                foreach ($furtherLevelList as $level => $levelId) {
                    Static_Data::getCoachFurtherDetailLevelInfo($levelId);
                }
            }

            for ($i = 1; $i <= $row['max_level']; $i++) {
                Static_Data::getCoachFurtherCostInfo($row['id'], $i);
            }
            $qualityArr[$row['quality']] = $row['quality'];
        }
        //进修列表
        foreach ($qualityArr as $quality) {
            Static_Data::getCoachFurtherList($quality);
        }
        return true;
    }

    //限时联赛
    private function deadLineSeason(){
        $rewardTmpList = array();
        $idList = Dao("Static_DeadlineSeason")->query('state =?' , array(1), 'id, reward_template_id');
        foreach ($idList as $idRow){
            Static_Data::getDeadLineSeasonInfo($idRow['id']);
            if(!isset($rewardTmpList[$idRow['reward_template_id']])){
                $rewardTmpList[$idRow['reward_template_id']] = $idRow['reward_template_id'];
                $typeRewardList = Dao("Static_SeasonReward")->query('season_type =? and season_level =? ', [Model_User_Season::SEASON_TYPE_DEADLINE, $idRow['reward_template_id']], 'reward_type', '', 0, 0, true);
                foreach ($typeRewardList as $reward) {
                    $seasonRewardList = Static_Data::getSeasonRewardList($idRow['reward_template_id'], $reward['reward_type'], Model_User_Season::SEASON_TYPE_DEADLINE);
                    foreach ($seasonRewardList as $seasonRewardId => $item) {
                        Static_Data::getSeasonRewardInfo($seasonRewardId);
                    }
                }
            }

        }
        $currPeriod = tt_monday_date_format();
        $nextPeriod = tt_monday_date_format(1);
        Static_Data::getPeriodDeadLineSeasonList(0);
        Static_Data::getPeriodDeadLineSeasonList($currPeriod);
        Static_Data::getPeriodDeadLineSeasonList($nextPeriod);

        Static_Data::getDeadLineSeasonTypeList();

        $npcTemplates = Static_Data::getDeadLineSeasonNpcTmps();
        foreach ($npcTemplates as $npcTemplateId) {
            $teamList = Static_Data::getSeasonNpcList($npcTemplateId, Model_User_Season::SEASON_TYPE_DEADLINE);
            foreach ($teamList as $teamId => $item) {
                Static_Data::getSeasonNpcInfo($npcTemplateId, $teamId, Model_User_Season::SEASON_TYPE_DEADLINE);
            }
        }

        //目标
        $targetList = Dao('Static_DeadlineSeasonTarget')->query('state = ?', array(1), 'id, type');
        $targetTypes = array();
        foreach ($targetList as $targetInfo){
            Static_Data::getDeadLineSeasonTarget($targetInfo['id']);
            if(!isset($targetTypes[$targetInfo['type']])){
                Static_Data::getDeadLineSeasonTargetList($targetInfo['type']);
                $targetTypes[$targetInfo['type']] = $targetInfo['type'];
            }
        }
    }

    /**
     * 公会战
     * @return false|void
     */
    private function societyGvg() {
        if(!empty(C('IS_CROSS_SERVER'))) {
            Static_CrossData::getSocietyGvgTemplateList();

            $matchTypeList = Dao('Static_Cross_SocietyGvgMatch')->querySql('SELECT `type` FROM `society_gvg_match` GROUP BY `type`');
            if (!empty($matchTypeList)){
                foreach ($matchTypeList as $matchTypeRow){
                    Static_CrossData::getSocietyGvgMatchList($matchTypeRow['type']);
                }
            }
        }
        $list = Static_Data::getSocietyGvgWightRewardList();
        foreach ($list as $type => $ids) {
            foreach ($ids as $id => $wight) {
                Static_Data::getSocietyGvgWightRewardInfo($id);
            }
        }
        Static_Data::getSocietyGvgMoraleMaxLevel();
        $list = Static_Data::getSocietyGvgMoraleLevelList();
        foreach ($list as $row) {
            Static_Data::getSocietyGvgMoraleLevelInfo($row['id']);
        }

        $pointsRewardList = Static_Data::getSocietyGvgPointsRewardList();
        foreach ($pointsRewardList as $type => $rewardList) {
            foreach ($rewardList as $matchType => $ids) {
                foreach ($ids as $id) {
                    Static_Data::getSocietyGvgPointsRewardInfo($id);
                }
            }
        }
    }

    /**
     * 3v3活动比分
     * @return void
     * @throws Exception
     */
    private function activityAbilityScore(){
        //根据战力比分列表
        Static_Data::getActivityAbilityScoreList();
    }

    /**
     * @desc 足迹
     * @throws Exception
     */
    private function footprint(){
        $list = Static_Data::getFootprintGameTypeList();
        if (!empty($list)){
            foreach ($list as $row){
                $taskList = Static_Data::getFootprintTaskList($row['game_type']);
                if (!empty($taskList)){
                    foreach ($taskList as $taskRow){
                        Static_Data::getFootprintTaskInfo($taskRow['id']);
                    }
                }
                Static_Data::getFootprintTaskCupTypeList($row['game_type']);
            }
        }
        Static_Data::getFootprintConditionList();

        $footprintList = Dao('Static_Footprint')->query("", array(), 'id');
        foreach ($footprintList as $row){
            Static_Data::getFootprintInfo($row['id']);
            Static_Data::getFootprintTaskListByFootprintId($row['id']);
        }

        $list = Dao('Static_FootprintCupTask')->querySql('SELECT `game_type` FROM `footprint_cup_task` WHERE state = 1 GROUP BY game_type');
        if (!empty($list)){
            foreach ($list as $row){
                $cupTaskList = Static_Data::getFootprintCupTaskList($row['game_type']);
                if (!empty($cupTaskList)){
                    foreach ($cupTaskList as $cupTaskRow){
                        Static_Data::getFootprintCupTaskInfo($cupTaskRow['id']);
                    }
                }
            }
        }
    }

    /*
     * 选票房间
     */
    private function ballotRoom(){
        if(empty(C('IS_CROSS_SERVER'))) {
            return false;
        }
        $roomList = Static_CrossData::ballotRoomList();
        foreach ($roomList as $roomRow){
            Static_CrossData::ballotRoomRow($roomRow['id']);
            Static_CrossData::ballotRoomInfo($roomRow['match_date']);
        }
        if(!empty($roomList)){
            $list = array_column($roomList, 'match_date');
            $min = min($list);
            $days = (int)(strtotime(max($list)) - strtotime(min($list)))/86400;
            for ($i=0; $i<=$days; $i++){
                $period = date('Ymd', strtotime($min)+86400*$i);
                Static_CrossData::getFantasyDayMatch($period);
            }
        }

    }

    /**
     * @desc 许愿卡包
     * @throws Exception
     */
    private function wishCardShop(){
        $typeList = Static_Data::getWishCardShopTypeList();
        if($typeList){
            foreach ($typeList as $type =>$typeInfo){
                Static_Data::getWishCardShopTypeDetailList($type);
                Static_Data::getWishCardShopTypeInfo($type);
            }
        }
        $list = Dao("Static_WishCardShopDetail")->query('' , array(),'id');
        if($list){
            foreach ($list as $row){
                Static_Data::getWishCardShopDetailById($row['id']);
            }
        }

        $list = Dao('Static_WishCardShopReward')->querySql('SELECT `first_id` FROM `wish_card_shop_reward` WHERE state = 1 GROUP BY first_id');
        if (!empty($list)){
            foreach ($list as $row){
                $wishRewardList = Static_Data::getWishCardShopRewardList($row['first_id']);
                if (!empty($wishRewardList)){
                    foreach ($wishRewardList as $wishRewardRow){
                        Static_Data::getWishCardShopRewardInfo($wishRewardRow['id']);
                    }
                }
            }
        }
    }

    //赛季闯关
    private function seasonStage(){
        $teamList = Static_Data::getTeamList();
        $list = Dao("Static_SeasonStage")->query();
        if($list){
            foreach ($list as $row){
                Static_Data::getSeasonStage($row['id']);
                for($num=1; $num<=82; $num++){
                    Static_Data::getSeasonStageDetail($row['id'], 1, $num);
                }
                for($round=1; $round<=5; $round++){
                    Static_Data::getSeasonStageDetail($row['id'], 2, $round);
                }
                foreach ($teamList as $teamId) {
                    Static_Data::getSeasonNpcInfo($row['id'], $teamId, Model_User_Season::SEASON_TYPE_STAGE);
                    Static_Data::getSeasonStageTeam($row['id'], $teamId);
                }
            }
        }

        foreach ($teamList as $teamId) {
            Static_Data::getSeasonStageTeamMatchs($teamId);
        }
        Static_Data::getSeasonStageDayMatchs();
        Static_Data::getSeasonStageList();
        //成就
        $typeList = Static_Data::getSeasonStageAchievementTypes();
        if($typeList){
            foreach ($typeList as $typeStr){
                list($season, $type, $subType) = explode(":", $typeStr);
                Static_Data::getSeasonStageAchievementList($season, $type, $subType);
            }
        }
        $achList = Dao("Static_SeasonStageAchievement")->query("", array(),"id");
        if($achList){
            foreach ($achList as $achInfo){
                Static_Data::getSeasonStageAchievement($achInfo['id']);
            }
        }
    }

    /**
     * @desc 竞技场
     * @return void
     * @throws Exception
     */
    public function arena(){
        if(!empty(C('IS_CROSS_SERVER'))) {
            Static_CrossData::getArenaTemplateList();

            Static_CrossData::getParam(Constant_Param::CROSS_SOLID_ARENA);

            $arenaList = Static_CrossData::getArenaList();
            foreach ($arenaList as $type => $id) {
                Static_CrossData::getArenaInfo($id);
            }

            $arenaEventList = Static_CrossData::getArenaEventList();
            foreach ($arenaEventList as $eventId) {
                Static_CrossData::getArenaEventInfo($eventId);
            }
            //静态赛程列表
            Static_CrossData::getArenaMatchList();

            //获取竞技场比赛任务信息
            $list = Dao("Static_Cross_ArenaFightTask")->query("state = ? ", array(1),"id");
            if($list){
                foreach ($list as $row){
                    Static_CrossData::getArenaFightTaskInfo($row['id']);
                }
            }
            //升降段规则
            $list = Dao('Static_Cross_ArenaRules')->querySql('SELECT `week` FROM `arena_rules` GROUP BY `week`');
            foreach ($list as $row) {
                Static_CrossData::getArenaRulesList($row['week']);
            }
        }

        Static_Data::getArenaLevelRewardList();
        //每日奖励
        Static_Data::getArenaDayRewardList();
        //生涯奖励
        Static_Data::getArenaSeasonRewardList();
    }

    /**
     * 卡牌专精训练
     * @return bool
     * @throws Exception
     */
    private function cardTrain(){
        foreach(array(Constant_Param::COMMON_CARD_TYPE) as $cardType) {
            $levelList = Static_Data::getCardProficientTrainLevelList($cardType);
            foreach($levelList as $level) {
                Static_Data::getCardProficientTrainLevelInfo($cardType, $level);
                for($attrType = 1; $attrType <= 10; $attrType++) {
                    Static_Data::getCardProficientTrainInfo($cardType, $level, $attrType);
                }
            }
        }
        return true;
    }

    /**
     * @desc 卡牌回收配置
     * @return void
     * @throws Exception
     */
    public function cardRecycler(){
        $qualitys = [];
        $list = Dao("Static_CardRecycle")->query();
        foreach ($list as $row){
            $qualitys[$row['type']][$row['quality']] = $row['quality'];
        }

        foreach ($qualitys as $type => $qualityInfo){
            foreach ($qualityInfo as $quality){
                Static_Data::getCardRecycleListByQuality($type, $quality);
            }
        }

    }

    /**
     * @desc 名人堂抽包
     * @return void
     * @throws Exception
     */
    private function lottery() {
        $list = Dao("Static_Lottery")->query("state = ?", array(1), "id, type", "id");
        $type = array();
        foreach ($list as $v) {
            $type[$v["type"]] = 1;
            Static_Data::getLotteryInfo($v["id"]);
            Static_Data::getLotteryDetailList($v["id"]);
        }
        foreach ($type as $t => $n) {
            Static_Data::getLotteryList($t);
        }
    }

    /**
     * 卡牌收集墙(荣誉室)
     */
    public function cardStore(){
        Static_Data::getCardStoreList();
        $list = Dao('Static_CardStore')->query('card_type = ? AND state > ? ', array(Constant_Param::COMMON_CARD_TYPE, 0), 'id', 'sort desc');
        if($list){
            foreach ($list as $row){
                $storeId = $row['id'];
                Static_Data::getCardStoreInfo($storeId);
                $memberIds = Static_Data::getCardStoreMemberIds($storeId);
                foreach ($memberIds as $staticCardId){
                    Static_Data::getCardStoreMemberInfo($storeId, $staticCardId);
                    $memberNumList = Static_Data::getCardStoreMemberNumList($storeId, $staticCardId);
                    foreach ($memberNumList as $memberNum){
                        Static_Data::getCardStoreMemberNumInfo($storeId, $staticCardId, $memberNum);
                    }
                }
                foreach (array(1,2) as $type){
                    $numList = Static_Data::getCardStoreNumList($storeId, $type);
                    foreach ($numList as $num){
                        Static_Data::getCardStoreNumInfo($storeId, $type, $num);
                    }
                }
                //羁绊
                $yokeTypes = Static_Data::getCardStoreYokeTypeNums($storeId);
                foreach ($yokeTypes as $type =>$typeInfo){
                    foreach ($typeInfo['num_list'] as $num){
                        Static_Data::getCardStoreYokeInfo($storeId, $type, $num);
                    }
                }

                //礼包
                $giftIds = Static_Data::getStoreGiftList($storeId);
                if(!empty($giftIds)){
                    foreach ($giftIds as $giftId){
                        Static_Data::getStoreGiftInfo($giftId);
                    }
                }
            }
        }

        Static_Data::getCardStoreMaxLevel();
        $levelList = Dao('Static_CardStoreLevel')->query("", array());
        if($levelList){
            foreach ($levelList as $levelInfo){
                Static_Data::getCardStoreLevelInfo($levelInfo['level'], $levelInfo['card_type']);
            }
        }
    }

    /**
     * 翻牌子位置信息
     * @throws Exception
     */
    public function flop(){
        $posList = Dao("Static_ActivityFlopPos")->query("", array(), 'id');
        if($posList){
            foreach ($posList as $posRow){
                Static_Data::getFlopPosInfoByPos($posRow['id']);
            }
        }
    }

    /**
     * [preview 功能预告]
     * @Time: 2025/3/25   17:44
     */
    private function preview(){
        $list = Dao('Static_Preview')->query('', [], '*', 'id asc');
        foreach ($list as $row){
            Static_Data::getPreview($row['id']);
        }
        Static_Data::getPreviewList();
    }

    /*
     * 资源礼包
     */
    private function resourceGift(){
        $list = Dao('Static_ResourceGift')->query('', [], '*', 'id asc');
        foreach ($list as $row){
            Static_Data::getResourceGift($row['type'], $row['item_id']);
        }
    }


    /**
     * 球衣
     */
    public function uniform(){
        $seasonList = Dao('Static_UniformSeason')->query('' , array() , 'id');
        if($seasonList){
            foreach ($seasonList as $row){
                $seasonId = $row['id'];
                Static_Data::getUniformSeasonInfo($seasonId);
                $uniformIds = Static_Data::getSeasonUniformIds($seasonId);
                foreach ($uniformIds as $uniformId){
                    Static_Data::getUniformInfo($uniformId);
                    $starList = Static_Data::getUniformStarRewardList($uniformId);
                    foreach ($starList as $star){
                        Static_Data::getUniformStarRewardInfo($uniformId, $star);
                    }
                }

                //羁绊
                $yokeTypes = Static_Data::getUniformYokeTypeNums($seasonId);
                foreach ($yokeTypes as $type =>$typeInfo){
                    foreach ($typeInfo['star_list'] as $star){
                        Static_Data::getUniformYokeInfo($seasonId, $type, $star);
                    }
                }

                //主题娃娃机
                $themeIds = Static_Data::getUniformSeasonThemeList($seasonId);
                foreach ($themeIds as $themeId){
                    $staticUniformThemeInfo = Static_Data::getUniformThemeInfo($themeId);
                    Static_Data::getUniformThemeDetailList($staticUniformThemeInfo['theme_type']);
                }
            }
        }
        Static_Data::getUniformSeasonList();

        //礼包
        $giftIds = Static_Data::getStoreGiftList(0, 1);
        if(!empty($giftIds)){
            foreach ($giftIds as $giftId){
                Static_Data::getStoreGiftInfo($giftId);
            }
        }

        //品质及其星级
        Static_Data::getUniformQualityStarList();
        $qualityList = Static_Data::getUniformQualityMap();
        foreach ($qualityList  as $qualityId=>$qualityRow){
            for ($qualityStar = 1; $qualityStar <= $qualityRow['star_limit']; $qualityStar ++){
                Static_Data::getUniformQualityStar($qualityId, $qualityStar);
            }
        }
        //招募道具列表
        Static_Data::getItemListByType(Constant_Param::ITEM_TYPE_EXCHANGE, Constant_Param::ITEM_SUBTYPE_UNIFORM_TICKET);
        //球衣类型
        Static_Data::getUniformTypeList();
    }


    /**
     * [bossMood 人气BOSS]
     * @Time: 2025/1/14   20:46
     */
    public function bossMood(){
        $bossIds = Static_Data::getBossMoodList();
        foreach ($bossIds as $bossId){
            Static_Data::getBossMood($bossId);
        }
        Static_Data::getBossMoodScoreList();
    }

    /**
     * 灌篮大赛
     * @return bool
     */
    public function dunk(){
        //灌篮球员
        $memberList = Dao('Static_DunkMember')->query("state = ?", array(1) ,'id');
        if($memberList){
            foreach ($memberList as $row){
                Static_Data::getDunkMemberById($row['id']);
                //球员成就
                Static_Data::getDunkMemberAchieveList($row['id']);
            }
        }
        //灌篮
        $diffType = array();
        $moveList = Dao('Static_DunkMove')->query("state = ? ", array(1));
        if($moveList){
            foreach ($moveList as $row){
                Static_Data::getDunkMemberMoveInfo($row['id']);
                if(!isset($diffType[$row['difficulty_type']])){
                    $diffType[$row['difficulty_type']] =  $row['difficulty_type'];
                }
            }
        }
        foreach ($diffType as $type){
            Static_Data::getDunkDifficultMoveList($type);
        }
        $achieveList = Dao('Static_DunkAchievement')->query('state = ?' , array(1));
        if($achieveList){
            foreach ($achieveList as $row){
                Static_Data::getDunkAchivevById($row['id']);
            }
        }
        Static_Data::getDunkMemberList();
        Static_Data::getDunkFullScoreAchieveList();
        Static_Data::getDunkAchieveList();

        return true;
    }

    /**
     * @desc 球员特训
     * @param $table
     * @return bool
     */
    private function cardTraining() {
        //获取球员特训区域表
        $areaList = Static_Data::getCardTrainingAreaList();
        if (!empty($areaList)){
            foreach ($areaList as $areaValue) {
                Static_Data::getCardTrainingAreaInfo($areaValue['id']);
            }
        }

        //获取球员特训属性值列表
        $attrNumList = Static_Data::getCardTrainingAttrValueList();
        if (!empty($attrNumList)){
            foreach ($attrNumList as $attrNumValue) {
                Static_Data::getCardTrainingAttrValueInfo($attrNumValue['id']);
            }
        }

        //卡牌球员特训提升消耗表
        $costList = Dao('Static_CardTrainingCost')->query('', array(), 'lock_num');
        if(!empty($costList)){
            foreach($costList as $costValue){
                Static_Data::getCardTrainingCostInfo($costValue['lock_num']);
            }
        }

        return true;
    }

    /**
     * @desc 发红包
     */
    private function redPacket(){
        $list = Static_Data::getRedPacketMessageList();
        foreach ($list as $v) {
            Static_Data::getRedPacketMessageInfo($v['id']);
        }

        //发红包奖励
        $sendRewardList = Static_Data::getRedPacketSendRewardList();
        if (!empty($sendRewardList)){
            foreach ($sendRewardList as $v) {
                Static_Data::getRedPacketSendRewardInfo($v['id']);
            }
        }
    }

    /**
     * @desc 球星生涯
     * @return void
     * @throws Exception
     */
    private function starCareer() {
        $levels = array();
        $list = Static_Data::getStarCareerMemberList();
        foreach ($list as $id) {
            Static_Data::getStarCareerMember($id);
            $stageList = Dao('Static_StarCareerMemberStage')->query('card_member_id = ?' , array($id) , 'stage_level');
            foreach ($stageList as $stage) {
                $info = Static_Data::getStarCareerMemberStageInfoByLevel($id, $stage['stage_level']);
                Static_Data::getStarCareerMemberStageMissionByMemberStageId($info["id"]);
                $levels[$stage['stage_level']] = $stage['stage_level'];
            }
        }
        foreach ($levels as $level) {
            Static_Data::getStarCareerDefaultTeamIdByLevel($level);
        }
        $list = Dao('Static_StarCareerTeam')->query('state = ?' , array(1) , 'id', 'sort asc, id asc');
        foreach ($list as $v) {
            Static_Data::getStarCareerTeamInfo($v["id"]);
        }
    }

    /**
     * @desc 血战到底
     * @param $table
     */
    private function battle() {
        $barrierNoArr = [];
        //星级
        $list = Dao('Static_BattleBarrierStar')->query('' , array() ,array('barrier_no', 'star_num'));
        if($list){
            foreach($list as $row){
                Static_Data::getBattleBarrierStarInfo($row['barrier_no'], $row['star_num']);
                $barrierNoArr[$row['barrier_no']] = $row['barrier_no'];
            }
        }

        if (!empty($barrierNoArr)){
            foreach ($barrierNoArr as $barrierNo){
                Static_Data::getBattleBarrierStarList($barrierNo);
                Static_Data::getBattleBarrierMaxStar($barrierNo);
            }
        }

        $starRewardList = Static_Data::getBattleStarRewardList();
        if (!empty($starRewardList)){
            foreach ($starRewardList as $starRewardRow){
                Static_Data::getBattleStarRewardInfo($starRewardRow['id']);
            }
        }

        $passportRewardList = Static_Data::getBattlePassportRewardList();
        if (!empty($passportRewardList)){
            foreach ($passportRewardList as $passportRewardId){
                Static_Data::getBattlePassportRewardInfo($passportRewardId);
            }
        }

        return true;
    }

    /**
     * @desc 教练名人堂抽包
     * @return void
     * @throws Exception
     */
    private function coachLottery() {
        $list = Dao("Static_CoachLottery")->query("state = ?", array(1), "id, type", "id");
        $type = array();
        foreach ($list as $v) {
            $type[$v["type"]] = 1;
            Static_Data::getCoachLotteryInfo($v["id"]);
            Static_Data::getCoachLotteryDetailList($v["id"]);
        }
        foreach ($type as $t => $n) {
            Static_Data::getCoachLotteryList($t);
        }
    }

    /**
     * @desc 教练名人堂回收配置
     * @return void
     * @throws Exception
     */
    public function coachFamous(){
        $list = Dao("Static_CardQuality")->query("`type` = ?", array(1), "id", "id");
        if (!empty($list)){
            foreach ($list as $v){
                Static_Data::getCoachFamousRecycleListByQuality($v['id']);
            }
        }
    }

    /*
     * 巅峰竞技场
     */
    public function pinnacleSports(){
        $typeIds = Static_Data::getPinnacleSportsTypeList();
        foreach ($typeIds as $typeId){
            Static_Data::getPinnacleSportsTypeInfo($typeId);
            for($rank=1; $rank<=Model_User_PinnacleSports::FIGHT_PLAYER_LIMIT; $rank++){
                $pinnacleNpcIds = Static_Data::getPinnacleSportsNpcList($typeId, $rank);
                foreach ($pinnacleNpcIds as $pinnacleNpcId){
                    Static_Data::getPinnacleSportsNpcInfo($pinnacleNpcId);
                }
            }

            //任务奖励
            foreach (Model_User_PinnacleSports::PINNACLE_TASK_TYPE as $k => $type){
                $ids = Static_Data::getPinnacleTaskRewardList($typeId, $type);
                foreach ($ids as $id){
                    Static_Data::getPinnacleTaskRewardRow($id);
                }
            }

        }
    }

    /**
     * @desc 教练卡包商城
     * @return bool
     * @throws Exception
     */
    private function coachBadgeShop() {
        self::coachBadgeShopMap();

        $initCoachBadgeShopList = [];
        $relationType = Constant_Param::SERVER_RELATION_COACH_BADGE_SHOP;
        $serverList = Static_Data::getServerList();
        foreach ($serverList as $serverRow){
            $serverIds = [C('APP_INFO.server_id'), $serverRow['id']];
            $serverIds = implode(',', $serverIds);
            $shopTypeArr = array();
            $shopActivityIdArr = array();
            $list = Dao('Static_CoachBadgeShop')->querySql("
                    SELECT
                        id, 
                        shop_type,
                        `type`,
                        activity_id  
                    FROM
                        coach_badge_shop 
                    WHERE
                        state = 1 
                        AND server_type = 1 
                    UNION ALL
                    SELECT
                        m.id, 
                        m.shop_type,
                        m.`type`,
                        m.activity_id  
                    FROM
                        coach_badge_shop AS m
                        INNER JOIN server_relation AS s ON s.server_id in ($serverIds) 
                        AND s.type = $relationType 
                        AND s.relation_id = m.id 
                        AND s.state = 1 
                    WHERE
                        m.state = 1 
               ");

            foreach ($list as $v) {
                if (isset($initCoachBadgeShopList[$v["id"]])) {
                    continue;
                }
                $initCoachBadgeShopList[$v["id"]] = 1;
                Static_Data::getCoachBadgeShop($v["id"], self::$coachBadgeMap[$v["shop_type"]] ?? array(), self::$coachBadgeShopQualityMap[$v["shop_type"]] ?? array());
                Static_Data::getCoachBadgeShopDetailList($v["id"]);
            }

            foreach ($list as $v) {
                $shopTypeArr[$v['shop_type']] = $v['shop_type'];
                if (!empty($v['activity_id'])){
                    $shopActivityIdArr[$v['activity_id']] = $v['activity_id'];
                }
            }

            foreach ($shopTypeArr as $shopType) {
                Static_Data::getCoachBadgeShopList($serverRow['id'], $shopType);
            }
            //活动卡包
            foreach ($shopActivityIdArr as $activityId) {
                Static_Data::getCoachActivityBadgeShopList($serverRow['id'], $activityId);
            }
        }


        return true;
    }

    /**
     * @desc 教练卡包品质列表
     */
    private function coachBadgeShopMap() {
        if(empty(self::$coachBadgeShopQualityMap)) {
            $qMap = array();
            $list = Dao("Static_CoachBadgeQuality")->query("", array(), "*", "id");
            foreach ($list as $v) {
                $qMap[0][$v["id"]] = $v;
            }

            self::$coachBadgeShopQualityMap = $qMap;
        }

        if(empty(self::$coachBadgeMap)) {
            $map = array();
            $cardList = Dao('Static_CoachBadge')->query("", array(), "id, quality_id");
            foreach ($cardList as $v) {
                $map[0][$v["id"]] = array("quality_id" => $v["quality_id"]);
            }

            self::$coachBadgeMap = $map;
        }
    }

    private function coachBadge() {
        $list = Dao("Static_CoachBadge")->query("state = ?", array(1), "id", "id");
        if (!empty($list)){
            foreach ($list as $v){
                $staticBadgeInfo = Static_Data::getCoachBadgeInfo($v['id']);
                Static_Data::getBadgeBySuitQualityList($staticBadgeInfo['suit_id'], $staticBadgeInfo['quality_id']);
                Static_Data::getBadgeCompositeInfo($v['id']);
                Static_Data::getCompositeNeedBadgeList($v['id']);
            }
        }

        $list = Dao("Static_CoachBadgeQuality")->query("", array(), "id", "id");
        if (!empty($list)){
            foreach ($list as $v){
                Static_Data::getCoachBadgeQualityInfo($v['id']);
            }
        }

        Static_Data::getBadgeAdditionalBuffWeight();

        $list = Dao("Static_CoachBadgeLevel")->query("", array(), "id, quality_id, position, level", "id");
        if (!empty($list)){
            foreach ($list as $v){
                Static_Data::getCoachBadgeLevelInfo($v['quality_id'], $v['position'], $v['level']);
            }
        }

        $list = Dao("Static_CoachBadgeAdditionalBuff")->query("", array(), "id, quality_id, `type`, level", "id");
        if (!empty($list)){
            foreach ($list as $v){
                Static_Data::getBadgeAdditionalBuffById($v['id']);
                Static_Data::getBadgeAdditionalBuff($v['quality_id'], $v['level'], $v['type']);
            }
        }

        Static_Data::getBadgeBaseSuitList();

        $list = Dao("Static_CoachBadgeSuitBuff")->query("", array(), "id, suit_id", "num asc");
        if (!empty($list)){
            foreach ($list as $v){
                Static_Data::getBadgeSuitBuffList($v['suit_id']);
            }
        }
    }

    /*
     * 功能通行证(普用)
     */
    public function passportCommon(){
        $typeIds = Static_Data::getPassportCommonTypeList();
        foreach ($typeIds as $type){
            Static_Data::getPassportCommonTypeInfo($type);

            $passportIds = Static_Data::getPassportCommonList($type);
            foreach ($passportIds as $passportId){
                Static_Data::getPassportCommonInfo($passportId);
            }
        }
    }

    /*
     * 广告
     */
    public function ad(){
        $adList = Dao('Static_Ad')->query('state=?', [1], '*', 'id asc');
        foreach ($adList as $row) {
            Static_Data::getAdRowByType($row['type'], $row['sub_type']);
            Static_Data::getAdRow($row['id']);
        }
    }

    /*
     * 模拟对战
     */
    public function simulate(){
        $types = Model_User_Simulate::SIMULATE_TYPE;
        foreach ($types as $type) {
            Static_CrossData::getSimulateFightType($type);
            $simulateCardsIds = Static_CrossData::getSimulateCardsList($type);
            foreach ($simulateCardsIds as $simulateCardsId){
                Static_CrossData::getSimulateCardsRow($simulateCardsId);
            }
        }

        $simulateNpcIds = Static_CrossData::getSimulateNpcList();
        foreach ($simulateNpcIds as $simulateNpcId){
            Static_CrossData::getSimulateNpcRow($simulateNpcId);
        }

        $list = Dao("Static_Cross_SimulateFightType")->query();
        foreach ($list as $row) {
            Static_CrossData::getSimulateFightRow($row['id']);
        }

        for($group=1; $group<=3; $group++){
            Static_CrossData::getSimulateTmpCardsList($group);
        }

        Static_CrossData::getSimulateSpeakList();
    }

    /*
     * 特性卡
     */
    public function feature(){
        $featureList = Dao('Static_CardFeature')->query("", array(), "id", "id asc");
        foreach ($featureList as $featureRow){
            Static_Data::getCardFeatureRow($featureRow['id']);
        }

        $featureLevelList = Dao('Static_CardFeatureLevel')->query('', [], 'quality, level', 'id asc');
        foreach ($featureLevelList as $featureLevelRow){
            Static_Data::getCardFeatureLevelRow($featureLevelRow['quality'], $featureLevelRow['level']);
        }

        $featureAttrList = Dao('Static_CardFeatureAttr')->query('', [], 'id, quality', 'id asc');
        foreach ($featureAttrList as $featureAttrRow){
            Static_Data::getCardFeatureAttrRow($featureAttrRow['id']);

        }

        $featureQualityStageLevelList = Dao('Static_CardFeatureQualityStageLevel')->query('', [], 'quality,level', 'id asc');
        foreach ($featureQualityStageLevelList as $featureQualityStageLevelRow){
            Static_Data::getCardFeatureQualityStageLevelRow($featureQualityStageLevelRow['quality'], $featureQualityStageLevelRow['level']);
        }

        $featureMatchBuffList = Dao('Static_CardFeatureMatchBuff')->query('', [], 'match_buff, level', 'id asc');
        foreach ($featureMatchBuffList as $featureMatchBuffRow){
            Static_Data::getCardFeatureMatchBuffRow($featureMatchBuffRow['match_buff'], $featureMatchBuffRow['level']);
        }

        $qualityList = Dao('Static_CardFeatureQuality')->query('', [], 'id', 'id asc');
        foreach ($qualityList as $qualityRow){
            Static_Data::getCardFeatureQualityRow($qualityRow['id']);
            Static_Data::getCardFeatureAttrList($qualityRow['id']);
            Static_Data::getCardFeatureLevelMaxRow($qualityRow['id']);
            Static_Data::getCardFeatureQualityStageMaxRow($qualityRow['id']);
        }
    }

  

    /**
     * 达人冲刺活动初始化
     */
    private function activitySprint() {
        $start = 0;
        $count = 1000;
        $serverList = Static_Data::getServerList();
        while (true) {
            $list = Dao('Static_Activity')->query('type = ?', array(Constant_Param::ACTIVITY_TYPE_SPRINT), 'id', 'id asc', $start, $count);
            if (empty($list)) {
                break;
            }
            foreach ($list as $info) {
                Static_Data::getActivitySprint($info['id']);
                // 轮次奖励配置预热（activity_achievement_progress）——直接查库，防止列表缓存本身就是旧的
                Static_Data::activityAchievementProgressList($info['id']);
                $allProgressRows = Dao('Static_ActivityAchievementProgress')->query('activity_id =?', array($info['id']), 'id');
                if (!empty($allProgressRows)) {
                    foreach ($allProgressRows as $row) {
                        Static_Data::activityAchievementProgressById($row['id']);
                    }
                }
                // 常规任务节点缓存预热（activity_detail 表）
                $detailList = Static_Data::getActivityDetailList($info['id']);
                if (!empty($detailList)) {
                    foreach ($detailList as $detail) {
                        Static_Data::getActivityDetailInfo($detail['id']);
                    }
                }
                // 限时礼包缓存预热
                $giftTimeLimitTypeList = Static_Data::getActivityGiftTimeTypeList($info['id']);
                if (!empty($giftTimeLimitTypeList)) {
                    foreach ($giftTimeLimitTypeList as $row) {
                        $giftTimeLimitList = Static_Data::getActivityGiftTimeLimitList($info['id'], $row['type']);
                        if (!empty($giftTimeLimitList)) {
                            foreach ($giftTimeLimitList as $giftTimeLimitRow) {
                                foreach ($serverList as $serverRow) {
                                    Static_Data::getActivityGiftTimeLimitInfo($serverRow['id'], $giftTimeLimitRow['id']);
                                }
                            }
                        }
                    }
                }
            }
            $start += $count;
        }
    }

    /**
     * 天梯赛 NPC 初始化
     * @return void
     */
    public function ladderNpc()
    {
        $list = Static_CrossData::getLadderNpcList();
        foreach ($list as $ladder_npc_id){
            Static_CrossData::getLadderNpcInfo($ladder_npc_id);
        }
    }

    /*
     * 活动开启条件
     */
    public function activityFunctions(){
        $list = Dao('Static_ActivityFunctions')->query();
        foreach ($list as $row){
            Static_Data::getActivityFunctionsRow($row['functions_identify']);
        }
    }

    /*
     *卡牌专精
     */
    public function cardMastery(){
         $list = Dao('Static_CardMastery')->query();
         foreach ($list as $row){
             Static_Data::getCardMasteryRow($row['quality'], $row['attrs'], $row['level']);
         }
    }

    /*
     * 球员特训：吃特训卡
     */
    public function cardNewTraing(){
        $list = Dao('Static_CardNewTraing')->query();
        $qualityMap = [];
        foreach ($list as $row){
            Static_Data::getCardNewTraingRow($row['quality'], $row['level']);
            $qualityMap[] = $row['quality'];
        }
        foreach ($qualityMap as $quality){
            Static_Data::getCardNewTrainMaxRow($quality);
        }
    }

    /*
     * 密训
     */
    public function teamTrain(){
        $ids = Static_Data::getTeamTrainSecretStageList();
        foreach ($ids as $id){
            Static_Data::getTeamTrainSecretStage($id);
            $eventIds = Static_Data::getTeamTrainSecretEventList($id);
            $eventTypeList = [];
            foreach ($eventIds as $eventId){
                $eventRow = Static_Data::getTeamTrainSecretEvent($eventId);
                $eventTypeList[] = $eventRow['type'];
            }
            foreach ($eventTypeList as $eventType){
                $eventIds = Static_Data::getTeamTrainSecretEventChildList($eventType, $id);
                foreach ($eventIds as $eventId){
                    Static_Data::getTeamTrainSecretEventChild($eventId);
                }
            }
            Static_Data::getTeamTrainSecretEventChildListByStageId($id);
        }
    }

    /**
     * [BossPersonal 个人boss]
     * @Time: 2025/1/13   17:39
     */
    public function bossPersonal()
    {
        foreach (Model_User_BossPersonal::BOSS_TYPE as $type){
            Static_Data::getBossPersonalList($type);
        }

        $bossPersonalList = Dao('Static_BossPersonal')->query('', array(), 'id');
        foreach ($bossPersonalList as $bossPersonalRow){
            Static_Data::getBossPersonalRow($bossPersonalRow['id']);
        }
    }

    /**
     * 新版征程
     */
    public function journey()
    {
        $chapterList = Static_Data::getJourneyChapterList();
        foreach ($chapterList as $chapter) {
            Static_Data::getJourneyChapterInfo($chapter['id']);
            $levelList = Static_Data::getJourneyLevelList($chapter['id']);
            foreach ($levelList as $level) {
                Static_Data::getJourneyLevelInfo($level['id']);
            }
        }
    }
}
