<?php

/**
 * @Notes:玩家球馆
 * @Interface Model_User_Stadium
 * @author: Lvzhaoxing
 * @Time: 2023/5/8   16:26
 */
class Model_User_Stadium extends Model_User_Base{
    const COURT = 1;//建设
    const FACILITIES = 2;//设施
    const RESTAURANT = 3;//餐饮
    const SHOP = 4;//商店
    const WORKING = 5;//工作人员
    const COURTSHIP = 6;//招商

    const FLOOR_RESOURCE = 1;//资源购买地板
    const FLOOR_SHOP = 2;//商店兑换地板
    const FLOOR_TEAM = 3;//球队更改地板
    const FLOOR_ACTIVITY = 4;//活动获得地板

    const ISCOUNTER = 1;//是否柜台

    const STADIUM = [
        'court' => self::COURT,
        'facilities' => self::FACILITIES,
        'restaurant' => self::RESTAURANT,
        'shop' => self::SHOP,
        'working' => self::WORKING,
        'courtship' => self::COURTSHIP,
    ];

    /**
     * 不需要建造的区域
     */
    const NOT_BUILD = [
        self::FACILITIES => [2,3],//设施:地板，更衣室
        self::SHOP => [1],//商店-商店
    ];

    /**
     * 每个最大只能同时建造2个
     */
    const STADIUM_BUILDING_FACILITIES = 1;//设施
    const STADIUM_BUILDING_RECRUIT = 5;//工作人员


    /**
     * 商店区域类型
     */
    const SHOP_TYPE = [1];
    //商店-商品
    const GOODS_TYPE = 2;
    //商店-商品的限制类型0：普通 1：联赛冠军 2：全国大赛冠军
    const GOODS_LIMIT_TYPE = [0,1,2];
    //工作人员类型 1经理  2啦啦队
    const RECRUIT_PEOPLE_TYPE = [1, 2];

    const STADIUM_BUFF_TYPE = [
        'buff' => 0,//buff表
        'ad_rate' => 1,//广告收入率
        'tv_rate' => 2,//转播收入率
        'shop_sell_price' => 3,//商店售价
        'price' => 4,//票价
        'shop_buy_rate' => 5,//商店购买率
        'seat_rate' => 6,//上座率
        'fan_base' => 7,//球迷基数
    ];


    /**
     * 球迷下限
     */
    const FAN_NUM_MIN = 500;
    //球迷上限
    const FAN_NUM_MAX = 100000;

    const STADIUMEVENTCHAMPION = [8];//事件冠军类型
    private $signValidTime = 7*86400;

    private $stadiumBuffId = 0;
    private $stadiumBuffTimes = [];



    public function __construct() {
        parent::__construct();
        $this->redis = Redis('PlayerStadium');
    }

    /**
     * [registerInitStadium 初始球馆 玩家注册时调用:只能调用一次]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/9   19:49
     */
    public function registerInitStadium(){
        $now = tt_time();
        $type = self::STADIUM_BUILDING_FACILITIES;
        $stadiumList = Static_Data::getStadiumList();
        $buildNum = 0;//看台建造次数
        foreach ($stadiumList as $stadium){
            $stadiumAreaList = Static_Data::getStadiumAreaList($stadium['id']);
            if($stadium['id'] == self::STADIUM_BUILDING_RECRUIT){
                $type = self::STADIUM_BUILDING_RECRUIT;
            }
            foreach ($stadiumAreaList as $info) {
                if(in_array($info['stadium_id'], array_keys(self::NOT_BUILD)) && in_array($info['type'], self::NOT_BUILD[$info['stadium_id']])){//指定区域的默认需要建造完成

                }else{
                    if(empty($info['build_level']) || $info['limit_level'] != 1){//0级表示需要手动建造
                        continue;
                    }
                }
                //看台建设成功埋点
                if($info['stadium_id'] == 1 && $info['type'] == 1){//看台
                    $buildNum ++;
                }
                $filed = [
                    'start_time' => $now,
                    'end_time' => $now,//初始构建直接完成
                    'level' => $info['build_level'],//建造等级
                    'status' => 0,//正常建造
                ];
                $this->redis->setPlayerStadium($this->uid,['create_time'=>$now],$this->playerExpireTime);
                //设置建造信息
                $this->redis->setPlayerStadiumBuild($this->uid, $info['id'], $filed, $this->playerExpireTime);
                $this->redis->setPlayerStadiumBuildIDList($this->uid, $type, $info['id'], $filed['end_time'], $this->playerExpireTime);
                $this->redis->setPlayerStadiumBuildIDLevelList($this->uid, $info['id'], $info['build_level'], $this->playerExpireTime);
                //升级解锁功能
                $this->unlockLevelNum($info['id'], $info['build_level']);
            }
        }
        //红点
        M('User_Flag')->triggerFlag($this->uid, 'stadium', []);
        //看台建造次数埋点
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_STADIUM_BUILD_NUM => $buildNum,
        ], $this->uid, tt_time());
        return true;
    }


    /**
     * [race 玩家比赛结果]
     * @param $isHostWin
     * @param $type 比赛类型
     * @Author: Lvzhaoxing
     * @Time: 2023/5/18   19:32
     */
    public function race($period, int $isHostWin, $hostPlayerId, $guestPlayerId, $type, $matchId){
        $myHost = 0;//我的主场
        if($this->uid == $hostPlayerId){
            $myHost = 1;
        }
        $isWin = 0;//失败
        if ($this->uid == $hostPlayerId && $isHostWin) {
            //自己主场+胜
            $isWin = 1;
        } else if($this->uid == $guestPlayerId && !$isHostWin) {
            //自己客场+胜
            $isWin = 1;
        }
        //球馆状态
        if(!$this->getStadiumOpenStatus()){
            return 0;
        }
        //获取球馆赛季配置
        $playerSeasonLevel = M('User_Season')->getLevel($this->uid);
        $stadiumSeasonRow = Static_Data::getStadiumSeason($playerSeasonLevel);
        $rate = 0;
        $num = 0;
        switch ($type){
            case Model_User_Season::SUB_STAGE_TYPE_1://常规赛
                $rate = $stadiumSeasonRow['regular_seat_rate'];
                if($isWin){
                    $num = $stadiumSeasonRow['regular_season_win'];
                }else{
                    $num = $stadiumSeasonRow['regular_season_los'];
                }
                break;
            case Model_User_Season::SUB_STAGE_TYPE_4://全明星
                $params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STADIUM_REV_BUILDING, true);
                $rate = $params['seat_incr_rate']??0;//下面会取此值的负数区间随机
                $rate += 100;//保证$rate一定大于等于100，超出100下面会保护
                break;
            case Model_User_Season::SUB_STAGE_TYPE_2://附加赛
                $rate = $stadiumSeasonRow['runoff_seat_rate'];
                if($isWin){
                    $num = $stadiumSeasonRow['runoff_season_win'];
                }else{
                    $num = $stadiumSeasonRow['runoff_season_los'];
                }
                break;
            case Model_User_Season::SUB_STAGE_TYPE_3://季后赛
                $rate = $stadiumSeasonRow['bowl_seat_rate'];
                if($isWin){
                    $num = $stadiumSeasonRow['bowl_season_win'];
                }else{
                    $num = $stadiumSeasonRow['bowl_season_los'];
                }
                break;
            case Model_User_Season::SUB_STAGE_TYPE_101://季中赛小组赛
            case Model_User_Season::SUB_STAGE_TYPE_102://季中赛淘汰赛
                $rate = $stadiumSeasonRow['mid_seat_rate'];
                if($isWin){
                    $num = $stadiumSeasonRow['mid_season_win'];
                }else{
                    $num = $stadiumSeasonRow['mid_season_los'];
                }
                break;
        }
        if(empty($rate)){//未配置
            return 0;
        }
        //增量上座人数
        $this->redis->incrPlayerStadium($this->uid, $num, 'seat_num');
        $matchInfo = $this->getMatchInfo($matchId);
        $matchPeriod = date('Ymd', $matchInfo['start_time']);
        //保存比赛id
        $this->redis->setPlayerStadiumRacePeriod($this->uid, $matchPeriod, $matchId);
        $revenue = 0;
        $people = $this->getPeopleNum($num, 0, $rate);
        if($myHost){//我的主场
            //营收计算
            $result = $this->stadiumRevenue($period, $people);//这里会通知前端资源变化
            $revenue = (int)($result['revenue'] ?? 0);
            $data = [
                'revenue' => $revenue,//本次收益
                'stadium_price'=>$people['price'],//总票价（不含座椅）
                'stadium_gaoji_seat_num'=>$people['gaoji_seat_num'],//高级座椅上座人数
                'stadium_gaoji_price' => $people['gaoji_seat_price'],//高级座椅票价
                'stadium_vip_seat_num'=>$people['vip_seat_num'],//vip座椅上座人数
                'stadium_vip_price' => $people['vip_seat_price'],//vip座椅票价
                'stadium_avg_price' => $people['avg_price'],//均价
                'stadium_seat_num'=>$people['real_seat_num'],//总上座
                'stadium_capacity_num'=>$people['capacity_num'],
                'stadium_host_base_num'=>$people['base_num'],//基数
                'stadium_host_race_add_num' => $num,//当前比赛增加人数(可负)
                'stadium_host_tv_price' => (int)($result['tv_revenue'] ?? 0),
                'stadium_vip_revenue' => (int)($result['vip_revenue']??0),//vip收益,只为显示
            ];
            $this->redis->addPlayerStadiumNumberSeatList($this->serverId, tt_monday_date_format(), $this->uid, $people['base_num']+$num);
            if($isWin){//我的主场胜利加事件
                $this->setPlayerEvent(4);
            }
        }else{//我是客场
            $data = [
                'stadium_guess_base_num'=>$people['base_num'],//基数+上一次基数
                'stadium_guess_race_add_num' => $num,//当前比赛增加人数(可负)
            ];
        }
        Redis('Match')->setMatchInfo($matchId, $data);
        return $revenue;
    }

    /**
     * [dayTrigger 每日登录触发一次]
     * @Author: Lvzhaoxing
     * @Time: 2024/8/29   14:18
     */
    public function dayTrigger(){
        //触发球馆商店结算
        $this->countShopRevenue();

    }



    /**
     * [index 球馆建设主页]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/19   18:30
     */
    public function index(){
        $now = tt_time();
        //球馆状态
        if(!$this->getStadiumOpenStatus()){
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $stadiumList = Static_Data::getStadiumList();
        //建造队列
        $typeList = [
            self::STADIUM_BUILDING_FACILITIES,
            self::STADIUM_BUILDING_RECRUIT
        ];
        $exBuildList = [];
        foreach ($typeList as $type){
            $exBuildList[$type] = [];
            $exBuildIdList = $this->redis->getPlayerStadiumBuildIDList($this->uid, $type);
            foreach ($exBuildIdList as $id => $exTime){
                if(count($exBuildList[$type]) >=2 ){
                    break;
                }
                if($exTime > $now){
                    $stadiumAreaInfo = Static_Data::getStadiumAreaInfo($id);
                    $playerStadiumBuildInfo = $this->redis->getPlayerStadiumBuild($this->uid, $id, ['level']);
                    $exBuildList[$type][] = [
                        'ex_time' => $exTime,
                        'title' => $stadiumAreaInfo['title'],
                        'build_level' => (int)$playerStadiumBuildInfo['level'],
                        'stadium_id' => $stadiumAreaInfo['stadium_id'],
                        'type' => $stadiumAreaInfo['type'],
                        'area_id' => $id
                    ];
                }
            }
        }
        //建造参数
        $stadiumBuilding = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STADIUM_REV_BUILDING, true);

        //当前赛季的收入
        //$seasonRevenue = $this->getSeasonRevenue($nowWeek);
        $seasonRevenue = 0;

        //引导弹一次
        $playerStadiumInfo = $this->redis->getPlayerStadium($this->uid, ['guide']);
        if(empty((int)$playerStadiumInfo['guide'])){
            $this->redis->setPlayerStadium($this->uid, ['guide'=>1, 'create_time'=>$now], $this->playerExpireTime);
        }
        $guide = (int)$playerStadiumInfo['guide'];
        //触发球馆商店结算
        $this->countShopRevenue();
        //红点
        M('User_Stadium')->queueUpdateFlag([]);
        return ['stadium_list'=>$stadiumList, 'revenue'=>$seasonRevenue,'build_list'=>$exBuildList, 'build_rev'=>$stadiumBuilding, 'dialog'=>[], 'guide'=>$guide];
    }


    /**
     * [courtshipRevenue 加入赛季时,广告签约费用结算]
     * @Author: Lvzhaoxing
     * @Time: 2023/6/5   19:27
     */
    public function courtshipRevenue($nowWeek, &$exchange){
        //球馆状态
        if(!$this->getStadiumOpenStatus()){
            return false;
        }
        $now = tt_time();
        $nowWeekTime = strtotime($nowWeek);
        //所有广告位
        $areaIds = [];
        $stadiumAreaList = Static_Data::getStadiumAreaList(self::COURTSHIP);
        foreach ($stadiumAreaList as $areaInfo){
            $areaIds[] = $areaInfo['id'];
        }
        $buildIds = [];//以建造的广告位
        $playerBuildList = $this->redis->getPlayerStadiumBuildList($this->uid, $areaIds, ['level','status']);
        foreach ($playerBuildList as $key=> $playerBuildInfo){
            if(empty((int)$playerBuildInfo['level'])){//未建造
                continue;
            }
            $buildIds[] = $areaIds[$key];
        }

        $due = 0;//是否有广告位的广告即将过期
        $amount = 0;//结算星币
        //签约的费率
        $params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STADIUM_REV_BUILDING, true);
        $seasonRate = $params['signing_rate']??20;
        $areaAdIds = [];
        //广告位签约的广告的最长有效期
        foreach ($buildIds as $areaId){
            $playerSigningAdValidTimeInfo = $this->redis->getPlayerSigningAdValidTimeList($this->uid, $areaId, 0 ,0);
            if(!empty($playerSigningAdValidTimeInfo)){
                $areaAdIds[] = [$areaId, array_keys($playerSigningAdValidTimeInfo)[0]];
            }
        }
        $settleAreaAdIds = [];//需要结算的广告
        //获取广告位签约的广告信息
        $playerSigningList = $this->redis->pipePlayerSigningList($this->uid, $areaAdIds, ['signing_time', 'signing_end_time', 'period', 'revenue_season_num','down_payment_price']);
        foreach ($playerSigningList as $key=> $playerSigningInfo){
            if(empty($playerSigningInfo['period'])){
                continue;
            }
            if($nowWeekTime >= $playerSigningInfo['signing_time'] && $nowWeekTime < $playerSigningInfo['signing_end_time']){//有效期内的
                $settleAreaAdIds[] = [$playerSigningInfo['period'],$areaAdIds[$key][0], $areaAdIds[$key][1], $playerSigningInfo['revenue_season_num'],$playerSigningInfo['down_payment_price']];
            }
            //发放邮件
            if($nowWeekTime >=$playerSigningInfo['signing_end_time']-$this->signValidTime){//本周到期的发邮件
                $due = 1;
            }
        }
        //加成
        $playerStadiumInfo = $this->redis->getPlayerStadium($this->uid, ['add_ad_price_rate','add_ad_price_rate_tack_time', 'add_tv_price_rate', 'add_tv_price_rate_tack_time']);
        //加成(有效期的)
        $validPlayerBuffList = $this->getValidPlayerBuffList([self::STADIUM_BUFF_TYPE['ad_rate'], self::STADIUM_BUFF_TYPE['tv_rate']], $nowWeekTime);
        //广告位的广告商信息
        $playerAdvertiserList = $this->redis->pipePlayerAdvertiserList($this->uid, $settleAreaAdIds, ['season_num','price']);
        foreach ($playerAdvertiserList as $idx => $playerAdvertiserInfo){
            if(empty($playerAdvertiserInfo['season_num'])){
                continue;
            }
            $seasonNum = $settleAreaAdIds[$idx][3];
            if($seasonNum >= $playerAdvertiserInfo['season_num']){//全部已结算
                continue;
            }
            $areaId = $settleAreaAdIds[$idx][1];
            $adId = $settleAreaAdIds[$idx][2];
            //结算赛季数量
            $this->redis->incrPlayerSigningInfo($this->uid, $areaId, $adId);
            //广告商的总金额
            $playerAdvertiserPrice = (int)$playerAdvertiserInfo['price'];
            $areaInfo = Static_Data::getStadiumAreaInfo($areaId);
            $rate = 0;
            if(!empty($validPlayerBuffList[$areaInfo['type']])){//1广告2转播
                foreach ($validPlayerBuffList[$areaInfo['type']] as $playerBuffRow){
                    $rate += $playerBuffRow[0];
                }
            }
            if($areaInfo['type'] == 1){//广告
                if($now > (int)$playerStadiumInfo['add_ad_price_rate_tack_time']){
                    $rate += (int)$playerStadiumInfo['add_ad_price_rate'];
                }
            }else if($areaInfo['type'] == 2){//转播
                if($now > (int)$playerStadiumInfo['add_tv_price_rate_tack_time']){
                    $rate += (int)$playerStadiumInfo['add_tv_price_rate'];
                }
            }
            $downPaymentPrice = (int)$settleAreaAdIds[$idx][4];//签约时的首付金额
            if(empty($downPaymentPrice)){
                $downPaymentPrice = $playerAdvertiserPrice*$seasonRate/100;
            }
            $playerAdvertiserPrice = $playerAdvertiserPrice + ($playerAdvertiserPrice * $rate)/100;
            //广告位的结算金额=(广告商的总金额- (广告商的总金额*率))/赛季数
            $amount += intval(($playerAdvertiserPrice - $downPaymentPrice)/(int)$playerAdvertiserInfo['season_num']);
        }

        //发放星币
        //招商日营收
        $this->redis->incrPlayerStadiumRevenue($this->uid, date('Ymd', $now), 'courtship_revenue', $amount, $this->playerExpireTime);
        //赛季总收入
        $this->redis->incrPlayerStadiumSeasonRevenue($this->uid, $nowWeek, 'revenue', $amount, $this->playerExpireTime);
        tt_reward_to_exchange([[Constant_Param::RESOURCE_TYPE_ADMISSION, 0, $amount]], $exchange);
        //榜单收益
        if(!empty($amount)){
            $this->redis->addPlayerStadiumRevenueList($this->serverId, tt_monday_date_format(), $this->uid, $amount);
        }
        return true;
    }

    /**
     * [getPlayerStadiumBuffList 根据类型获取加成]
     * @return array
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/8/6   15:15
     */
    private function getValidPlayerBuffList($areaTypes, $now = 0){
        if(empty($now)){
            $now = tt_time();
        }
        if(!is_array($areaTypes)){
            $areaTypes = [$areaTypes];
        }

        $result = [];
        //当前玩家身上的球馆buff
        $playerBuffIds = $this->redis->getPlayerStadiumBuffIds($this->uid);
        if(!empty($playerBuffIds)){
            $stadiumBuffList = $this->redis->pipeStadiumBuff($playerBuffIds, ['stadium_buff_id','start_time', 'end_time']);
            foreach ($stadiumBuffList as $idx => $playerBuffInfo){
                if($now >= $playerBuffInfo['start_time'] && $now < $playerBuffInfo['end_time']){
                    $stadiumBuffRow = Static_Data::getStadiumBuffInfo($playerBuffInfo['stadium_buff_id']);
                    if(!empty($stadiumBuffRow) && in_array($stadiumBuffRow['area_type'], $areaTypes) && $now >= (int)$playerBuffInfo['start_time'] && $now <= (int)$playerBuffInfo['end_time']){
                        $areaType = (int)$stadiumBuffRow['area_type'];
                        $result[$stadiumBuffRow['area_type']][] = [(int)$stadiumBuffRow['num'], (int)$stadiumBuffRow['args']];
                    }
                }
            }
        }
        return $result;
    }

    /**
     * [buffList 玩家获得的球馆加成]
     * @Author: Lvzhaoxing
     * @Time: 2023/6/5   17:35
     */
    public function buffList($stadiumId, $type){
        //球馆状态
        if(!$this->getStadiumOpenStatus()){
            return [];
        }

        $buffIds = $this->getBuff($this->uid);
        if(!empty($buffIds)){//获取指定区域的buff
            $stadiumIds = explode(',', $stadiumId);
            foreach ($stadiumIds as $stadiumId){
                $appointBuffIds = [];
                $areaList = Static_Data::getStadiumAreaList($stadiumId);
                foreach ($areaList as $areaRow){
                    if(isset($buffIds[$areaRow['id']])){
                        $appointBuffIds[$areaRow['stadium_id']][$areaRow['type']][] = $buffIds[$areaRow['id']];
                    }
                }
                $buffIds = $appointBuffIds;
            }
        }
        return $buffIds;
    }

    /**
     * [getOperate 获取营收]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/23   10:49
     */
    public function getOperate(){
        $joinInfo = M('User_Season')->getMyPeriod();
        if (!($joinInfo['period'] && !$joinInfo['is_over'])) {
            $joinInfo['period'] = tt_monday_date_format();
        }
        $period = $joinInfo['period'];
        $prePeriod = date('Ymd',strtotime($period)-$this->signValidTime);

        $response = [
            'old_season_price' => 0,//上赛季营收
            'season_price' => 0,//本赛季营收
            'yestoday_price' => [
                'stadium_ticket' => 0,//门票收入(上座人数)
                'stadium_shop' => 0,//商店收入
                'stadium_restaurant' => 0,//餐厅收入
                'stadium_courtship' => 0,//招商收入
            ],//昨日营收
            'day_list_price' => [],//每日营收
        ];
        //上赛季营收
        $seasonRevenueInfo = $this->redis->getPlayerStadiumSeasonRevenue($this->uid, $prePeriod, ['revenue']);
        $response['old_season_price'] = (int)$seasonRevenueInfo['revenue'];
        //本赛季营收
        $seasonRevenueInfo = $this->redis->getPlayerStadiumSeasonRevenue($this->uid, $period, ['revenue']);
        $response['season_price'] = (int)$seasonRevenueInfo['revenue'];
        //昨日营收
        $period = date('Ymd', strtotime('-1 day'));
        $playerYesterdayRevenueInfo = $this->redis->getPlayerStadiumRevenueInfo($this->uid, $period, ['ticket_revenue', 'shop_revenue', 'restaurant_revenue', 'courtship_revenue']);
        $response['yestoday_price']['stadium_ticket'] = (int)$playerYesterdayRevenueInfo['ticket_revenue'];
        $response['yestoday_price']['stadium_shop'] = (int)$playerYesterdayRevenueInfo['shop_revenue'];
        $response['yestoday_price']['stadium_restaurant'] = (int)$playerYesterdayRevenueInfo['restaurant_revenue'];
        $response['yestoday_price']['stadium_courtship'] = (int)$playerYesterdayRevenueInfo['courtship_revenue'];
        //日营收(7天)
        $periods = [];
        for($i=6; $i>=0; $i--){
            $period = date('Ymd', strtotime("-$i day"));
            $periods[] = $period;
        }
        $playerStadiumRevenueList = $this->redis->getPlayerStadiumRevenue($this->uid, $periods, ['ticket_revenue', 'shop_revenue', 'restaurant_revenue', 'courtship_revenue']);
        $dayRevenueList = [];
        foreach ($playerStadiumRevenueList as $key => $row){
            $dayRevenueList[$periods[$key]] = array_sum($row);
        }
        $response['day_list_price'] = $dayRevenueList;
        return $response;
    }

    /**
     * [getYesterdayOperate 昨日营收明细]
     * @Author: Lvzhaoxing
     * @Time: 2023/10/19   11:15
     */
    public function getYesterdayOperate(){
        $period = date('Ymd', strtotime('-1 day'));
        $periodMatchList = $this->getPeriodMatchInfo($period, 0);
        if(empty($periodMatchList)){
            return [];
        }

        $matchList = $periodMatchList['match_list'];
        $matchPlayerInfo = $periodMatchList['my_match_info'];
        $matchNum = count($matchList);//总比赛场次
        $winNum = 0;//总胜利场次
        $addFanNum = 0;//昨日增加的球迷数
        $fanNum = 0;//总观众人次
        foreach ($matchList as $matchInfo){
            $addFanNum += (int)$matchInfo['stadium_race_add_num'];//基数增量
            if($matchInfo['host_player_id'] == $this->uid){//我的主场
                $fanNum += (int)$matchInfo['stadium_seat_num'];//观众
                if($matchInfo['is_host_win']){//胜
                    $winNum ++;
                }
            }else if($matchInfo['guest_player_id'] == $this->uid && !$matchInfo['is_host_win']){//我的客场+胜
                $winNum ++;
            }
        }

        $lastMatchInfo = array_pop($matchList);
        $seatNum = $lastMatchInfo['stadium_base_num'] + $lastMatchInfo['stadium_race_add_num'];//球迷基数
        //昨日各区域收益
        $revenue = 0;
        $playerYesterdayRevenueInfo = $this->redis->getPlayerStadiumRevenueInfo($this->uid, $period, ['ticket_revenue', 'shop_revenue', 'restaurant_revenue', 'courtship_revenue']);
        foreach ($playerYesterdayRevenueInfo as $field => $amount){
            $revenue += (int)$amount;
        }
        //赛季比赛单场消耗的合同数量
        $seasonLevelRow = Static_Data::getSeasonLevelInfo($matchPlayerInfo['season_level']);
        $costAgreement = $seasonLevelRow['agreement']*$matchNum; //消耗的合同数量
        return [
            'match_num' => $matchNum,
            'win_num' => $winNum,
            'add_fun_num' => $addFanNum,
            'seat_num' => $seatNum,
            'fan_num' => $fanNum,
            'revenue' => $revenue,
            'cost_agreement' => $costAgreement
        ];
    }


    /**
     * [getStandBuildList 获取球馆建设看台列表]
     * @return array
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/5/8   16:27
     */
    public function getStandBuildList($stadiumId, $type){
        $areaList = $this->getStadiumArea($stadiumId, $type);
        foreach ($areaList as &$row){
            $row['build_status'] = 1;//可建造
            //获取玩家建造状态
            $this->playerBuildValid($row['id'], $row, $row['build_level']);
            $buildLevel = $row['build_level'];//已升的等级
            $standAreaId = $row['id'];
            if($row['stadium_id'] == 1 && $row['type']==1){//看台，如果看台满级则查高级座椅，再满级再查vip座椅
                $seatType = 1;
                $areaRow = Static_Data::getStadiumAreaLevelInfo($row['id'], $buildLevel+1);
                if(empty($areaRow)){//满级
                    $seatType = 2;
                    $seatAreaList = $this->getStadiumArea($row['stadium_id'], 2, $row['floor'], $row['position']);
                    $seatAreaInfo = array_shift($seatAreaList);
                    //座椅建造状态
                    $this->playerBuildValid($seatAreaInfo['id'], $seatAreaInfo, $seatAreaInfo['build_level']);
                    $row = $seatAreaInfo;
                    $row['build_level'] = $buildLevel;//要求等级必须是看台的等级
                    $areaRow = Static_Data::getStadiumAreaLevelInfo($seatAreaInfo['id'], $seatAreaInfo['build_level']+1);
                    if(empty($areaRow)) {//vip满级
                        $seatAreaList = $this->getStadiumArea($row['stadium_id'], 3, $row['floor'], $row['position']);
                        $seatAreaInfo = array_shift($seatAreaList);
                        if(!empty($seatAreaInfo)){
                            $seatType = 3;//必须配置vip座椅才能显示
                            //座椅建造状态
                            $this->playerBuildValid($seatAreaInfo['id'], $seatAreaInfo, $seatAreaInfo['build_level']);
                            $row = $seatAreaInfo;
                            $row['build_level'] = $seatAreaInfo['build_level'];//要求等级必须是看台的等级
                        }
                    }
                }
                $row['id'] = $standAreaId;
                $row['seat_type'] = $seatType;
            }
        }
        $people = $this->getPeopleNum();
        M('User_Flag')->triggerFlag($this->uid, 'stadium', ['stadium_id'=>$stadiumId, 'type'=>$type, 'flag'=>0]);
        return ['list'=>$areaList, 'fan_num'=>$people['fan_num'], 'capacity_num'=>$people['capacity_num'], 'price'=>$people['price'], 'avg_price'=>$people['avg_price'], 'seat_gaoji_price'=>$people['gaoji_seat_price']+$people['price'], 'gaoji_seat_num'=>$people['gaoji_seat_num'], 'vip_seat_num'=>$people['vip_seat_num'], 'seat_vip_price'=>$people['vip_seat_price']+$people['price']];
    }

    /**
     * [getStandBuildInfo 获取球馆建设看台详情]
     * @param $stadiumAreaId
     * @Author: Lvzhaoxing
     * @Time: 2023/5/8   17:36
     */
    public function getStandBuildInfo($stadiumAreaId){
        $areaInfo = Static_Data::getStadiumAreaInfo($stadiumAreaId);
        $areaInfo['build_status'] = 1;
        //获取玩家建造状态
        $buildLevel = $areaInfo['build_level'];
        $this->playerBuildValid($areaInfo['id'], $areaInfo, $buildLevel);

        $levelInfo = Static_Data::getStadiumAreaLevelInfo($areaInfo['id'], $buildLevel);
        $areaInfo['limit_level'] = $levelInfo['limit_level']??0;//区域建造等级
        $levelInfo['capacity_num'] = $levelInfo['capacity_num']??0;
        $levelInfo['weight'] = $levelInfo['weight']??0;
        $people = $this->getPeopleNum();
        //当前等级
        $areaInfo['current'] = [
            'build_level' => $buildLevel,//场地等级
            'real_seat_num' =>
                (intval($people['fan_num']*$levelInfo['weight']/$people['sum_weight'])>$levelInfo['capacity_num']
                    ?$levelInfo['capacity_num']
                    :intval($people['fan_num']*$levelInfo['capacity_num']/$people['sum_weight'])),
            'capacity_num' => $levelInfo['capacity_num']??0,//场地容纳(特殊场地如0级不存在)
        ];
        //下一等级
        $areaInfo['next'] = [];
        $nextLevelInfo = Static_Data::getStadiumAreaLevelInfo($stadiumAreaId, $buildLevel+1);
        if(!empty($nextLevelInfo)){
            $playerInfo = M('User_Player')->getPlayerInfo(['level']);
            if($nextLevelInfo['limit_level'] > (int)$playerInfo['level']){
                $areaInfo['build_status'] = 0;//不可建设
            }
            $realSeatNum = 0;
            if(!empty($people['sum_weight'])) {
                $realSeatNum = intval($people['fan_num'] * $nextLevelInfo['weight'] / $people['sum_weight']) > $nextLevelInfo['capacity_num'] ? $nextLevelInfo['capacity_num']: intval($people['fan_num']* $nextLevelInfo['capacity_num'] / $people['sum_weight']);
            }
            $areaInfo['next'] = [
                'build_level' => $nextLevelInfo['level'],
                'capacity_num' => $nextLevelInfo['capacity_num'],
                'real_seat_num' => $realSeatNum,
                'limit_level' => $nextLevelInfo['limit_level'],
                'ex_time' => $nextLevelInfo['ex_time'],
            ];
            $cost = [];
            if(!empty($nextLevelInfo['gold_cost'])){
                $cost[] = [Constant_Param::RESOURCE_TYPE_GOLD, 0, $nextLevelInfo['gold_cost']];
            }
            if(!empty($nextLevelInfo['gem_cost'])){
                $cost[] = [Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $nextLevelInfo['gem_cost']];
            }
            $areaInfo['next']['cost'] = tt_get_view_rewards($cost);
        }else{//达到顶级，升座椅质量
            //根据看台找座椅
            $seatAreaList = $this->getStadiumArea($areaInfo['stadium_id'], 2, $areaInfo['floor'], $areaInfo['position']);
            $seatState = 2;//高级座椅
            $seatAreaInfo = array_shift($seatAreaList);
            $buildLevel = $seatAreaInfo['build_level'];
            //座椅建造状态
            $this->playerBuildValid($seatAreaInfo['id'], $seatAreaInfo, $buildLevel);
            //座椅等级
            $seatAreaCountLevel =  $buildLevel;
            //查找座椅，如果座椅等级达到最大，则开启vip座椅
            $tmpNextAreaLevelInfo = Static_Data::getStadiumAreaLevelInfo($seatAreaInfo['id'], $buildLevel+1);
            if(empty($tmpNextAreaLevelInfo)){//已达到高级座椅最大等级，需要拿vip座椅
                $seatAreaList = $this->getStadiumArea($areaInfo['stadium_id'], 3, $areaInfo['floor'], $areaInfo['position']);
                if(!empty($seatAreaList)){
                    $seatState = 3;//vip座椅
                    $seatAreaInfo = array_shift($seatAreaList);
                    $buildLevel = $seatAreaInfo['build_level'];
                    //座椅建造状态
                    $this->playerBuildValid($seatAreaInfo['id'], $seatAreaInfo, $buildLevel);
                    $seatAreaCountLevel += $buildLevel;
                }
            }
            $seatAreaInfo['seat_type'] = $seatState;
            $seatAreaInfo['seat_count_current_level']=$seatAreaInfo['seat_count_next_level'] = $seatAreaCountLevel;
            $seatAreaInfo['unlock_limit'] = [];
            //其他解锁条件（当前级数据）
            $unlockRow = Static_Data::getStadiumUnlockInfo($seatAreaInfo['id'], $buildLevel);
            $current =$next= [];
            $current['unlock_row'] = $unlockRow;
            $tmpResult = [];
            $this->unlockLimit($unlockRow['stadium_id'], 1, $unlockRow['type'], $unlockRow['num'], $tmpResult);
            $current['unlock_limit_info'] = $tmpResult;
            $unlockBuffRow = Static_Data::getStadiumUnlockBuffInfo($unlockRow['id']);
            $current['unlock_buff'] = $unlockBuffRow;
            $playerStadiumSeatInfo = $this->redis->getPlayerStadiumSeat($this->uid ,$areaInfo['id'], ['add_gaoji_seat_num','add_vip_seat_num']);
            if($seatState == 2){//高级座椅
                $current['putong_seat_num'] = $levelInfo['capacity_num']-(int)$playerStadiumSeatInfo['add_gaoji_seat_num'];
                $current['gaoji_seat_num'] = (int)$playerStadiumSeatInfo['add_gaoji_seat_num'];
                $current['vip_seat_num'] = 0;
                $current['vip_price'] = 0;
                $current['putong_price'] = $people['price'];
                $current['gaoji_price'] = $people['gaoji_seat_price']+$people['price'];
            }else{//vip座椅,高级升满后数量=普通数量，这里$gaojiseatnum实际变成vip的
                $current['putong_seat_num'] = 0;
                $current['putong_price'] = 0;
                $current['gaoji_seat_num'] = (int)$playerStadiumSeatInfo['add_gaoji_seat_num'];
                $current['gaoji_price'] = $people['gaoji_seat_price']+$people['price'];
                $current['vip_seat_num'] = (int)$playerStadiumSeatInfo['add_vip_seat_num'];
                $current['vip_price'] = $people['vip_seat_price']+$people['price'];
            }
            //下一级数据
            $nextAreaLevelInfo = Static_Data::getStadiumAreaLevelInfo($seatAreaInfo['id'], $buildLevel+1);
            if(!empty($nextAreaLevelInfo)){
                $seatAreaInfo['seat_count_next_level'] = $seatAreaCountLevel+1;
                $nextUnlockRow = Static_Data::getStadiumUnlockInfo($seatAreaInfo['id'], $buildLevel+1);
                $next['unlock_row'] = $nextUnlockRow;
                if(!empty($nextUnlockRow)){
                    $next['area_level_info'] = $nextAreaLevelInfo;
                    $cost = [];
                    if(!empty($nextAreaLevelInfo['gold_cost'])){
                        $cost[] = [Constant_Param::RESOURCE_TYPE_GOLD, 0, $nextAreaLevelInfo['gold_cost']];
                    }
                    if(!empty($nextAreaLevelInfo['gem_cost'])){
                        $cost[] = [Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $nextAreaLevelInfo['gem_cost']];
                    }
                    $otherCost = json_decode($nextAreaLevelInfo['other_cost'], true);
                    if(!empty($otherCost)) {
                        foreach ($otherCost as $costType=>$costNum){
                            $cost[] = [$costType, 0, $costNum];
                        }
                    }

                    $next['cost'] = tt_get_view_rewards($cost);
                    $nextUnlockBuffRow = Static_Data::getStadiumUnlockBuffInfo($nextUnlockRow['id']);
                    $next['unlock_buff'] = $nextUnlockBuffRow;
                    $gaojiSeatNum = $nextUnlockBuffRow['num']??0;//高级/vip座椅数量
                    if($seatState == 2){//高级座椅
                        $next['putong_seat_num'] = $levelInfo['capacity_num']-(int)$playerStadiumSeatInfo['add_gaoji_seat_num']-$gaojiSeatNum;
                        $next['gaoji_seat_num'] = (int)$playerStadiumSeatInfo['add_gaoji_seat_num']+$gaojiSeatNum;
                        $next['vip_seat_num'] = 0;
                        $next['putong_price'] = $people['price'];
                        $next['gaoji_price'] = $people['gaoji_seat_price']+$people['price'];;
                    }else{//vip座椅
                        $next['putong_seat_num'] = 0;
                        $next['putong_price'] = 0;
                        $next['gaoji_seat_num'] = (int)$playerStadiumSeatInfo['add_gaoji_seat_num']-$gaojiSeatNum;
                        $next['gaoji_price'] = $people['gaoji_seat_price']+$people['price'];
                        $next['vip_seat_num'] = (int)$playerStadiumSeatInfo['add_vip_seat_num']+$gaojiSeatNum;
                        $next['vip_price'] = $people['vip_seat_price']+$people['price'];
                    }
                }
            }
            $seatAreaInfo['unlock_limit']['current'] = $current;
            $seatAreaInfo['unlock_limit']['next'] = $next;
            $areaInfo['seat_area_info'] = $seatAreaInfo;
        }
        return $areaInfo;
    }


    /**
     * [getScreenBuildInfo 球场大屏建设主页]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/11   13:49
     */
    public function getScreenBuildInfo($stadiumId, $type){
        $now = tt_time();
        //获取大屏列表
        $areaList = $this->getStadiumArea($stadiumId, $type);
        $level = 1;
        $playerInfo = M('User_Player')->getPlayerInfo(['level']);
        foreach ($areaList as &$areaInfo){
            //等级限定
            $levelInfo = Static_Data::getStadiumAreaLevelInfo($areaInfo['id'], $level);
            if($levelInfo['limit_level'] > (int)$playerInfo['level']){
                $areaInfo['build_status'] = 1;//不可建设，等级不够
            }
            //建设状态
            $tmpLevel = 0;
            $this->playerBuildValid($areaInfo['id'], $areaInfo, $tmpLevel, 0);
        }
        return $areaList;
    }

    /**
     * [screenBuildInfo 球场大屏详情]
     * @param $stadiumAreaId
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/5/11   15:28
     */
    public function screenBuildInfo($stadiumAreaId){
        $now = tt_time();
        //建造信息（选择的）
        $areaInfo = Static_Data::getStadiumAreaInfo($stadiumAreaId);
        //获取玩家建造状态
        $buildLevel = $areaInfo['build_level'];
        $this->playerBuildValid($areaInfo['id'], $areaInfo, $buildLevel);
        $cost = [];
        if(empty($buildLevel)){//建造
            //大屏0级建造
            $stadiumAreaLevelInfo = Static_Data::getStadiumAreaLevelInfo($areaInfo['id'], $buildLevel+1);
            if(empty($stadiumAreaLevelInfo)){
                E(Constant_Status::PARAM_ERROR);
            }
	    if($areaInfo['build_status'] != 2){
                $areaInfo['ex_time'] = $stadiumAreaLevelInfo['ex_time'];
            }
            $areaInfo['add_base_num'] = 0;
            $params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STADIUM_REV_BUILDING, true);
            if(!empty($params['screen'])){
                $areaInfo['add_base_num'] = $params['screen'][$stadiumAreaId]??0;
            }
            if(!empty($stadiumAreaLevelInfo['gold_cost'])){
                $cost[] = [Constant_Param::RESOURCE_TYPE_GOLD, 0, $stadiumAreaLevelInfo['gold_cost']];
            }
            if(!empty($stadiumAreaLevelInfo['gem_cost'])){
                $cost[] = [Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $stadiumAreaLevelInfo['gem_cost']];
            }
            $areaInfo['current']['buff_id'] = $stadiumAreaLevelInfo['buff_id'];
        }else{//升级
            //当前级的
            $stadiumAreaLevelInfo = Static_Data::getStadiumAreaLevelInfo($areaInfo['id'], $buildLevel);
            $areaInfo['current'] = [
                'build_level' => $buildLevel,//建造等级
                'buff_id' => $stadiumAreaLevelInfo['buff_id'],
            ];
            //下一级的
            $areaInfo['next'] = [];
            $nextStadiumAreaLevelInfo = Static_Data::getStadiumAreaLevelInfo($areaInfo['id'], $buildLevel+1);
            if(!empty($nextStadiumAreaLevelInfo)){
                //进度
                $levelUpCost = [];//升级资源
                $otherCost = json_decode($nextStadiumAreaLevelInfo['other_cost'], true);
                if(empty($otherCost)){
                    E(Constant_Status::PARAM_ERROR);
                }
                foreach ($otherCost as $costType => $costNum){
                    $levelUpCost[] = [$costType, 0, $costNum];
                }
                $resources = array_keys($otherCost);
                $playerProgressList = $this->redis->pipePlayerStadiumProgress($this->uid, $stadiumAreaId, $buildLevel, $resources, ['progress']);
                $areaInfo['next'] = [
                    'buff_id' => $nextStadiumAreaLevelInfo['buff_id'],
                    'level_progress' => array_map(function ($val){
                        return (int)$val;
                    }, array_column($playerProgressList, 'progress')),
                    'levelup_cost' => tt_get_view_rewards($levelUpCost),
                    'vip_level' => $nextStadiumAreaLevelInfo['vip_level'],
                ];
                $cost = [];
                if(!empty($nextStadiumAreaLevelInfo['gold_cost'])){
                    $cost[] = [Constant_Param::RESOURCE_TYPE_GOLD, 0, $nextStadiumAreaLevelInfo['gold_cost']];
                }
                if(!empty($nextStadiumAreaLevelInfo['gem_cost'])){
                    $cost[] = [Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $nextStadiumAreaLevelInfo['gem_cost']];
                }
            }
        }
        $areaInfo['cost'] = tt_get_view_rewards($cost);
        //已建造个数
        $buildNum = $this->getBuildNum($areaInfo['stadium_id'], $areaInfo['type']);
        $areaInfo['current']['build_num'] = $buildNum;
        Redis('Flag')->setPlayerFlagTime($this->uid, ['stadium_screen_view_'.$areaInfo['id']=>$now], $this->playerExpireTime);
        M('User_Flag')->triggerFlag($this->uid, 'stadium', []);
        return $areaInfo;
    }

    /**
     * [floorBuildInfo 地板详情]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/11   20:42
     */
    public function floorBuildInfo($stadiumId, $type, $floorType){
        $areaList = $this->getStadiumArea($stadiumId, $type);
        if(empty($areaList)){
            E(Constant_Status::PARAM_ERROR);
        }
        $areaInfo = array_shift($areaList);
        //获取玩家当前使用的地板
        $playerStadiumInfo = $this->redis->getPlayerStadium($this->uid, ['use_floor_id']);
        $stadiumAreaId = $areaInfo['id'];
        $buildLevel = $areaInfo['build_level'];
        $areaInfo['use_floor_id'] = (int)$playerStadiumInfo['use_floor_id'];
        //获取建造状态
        $this->playerBuildValid($stadiumAreaId, $areaInfo, $buildLevel);
        $levelInfo = Static_Data::getStadiumAreaLevelInfo($stadiumAreaId, $buildLevel);
        $areaInfo['limit_level'] = $levelInfo['limit_level']??0;//区域建造等级
        $areaInfo['build_status'] = 3;
        //获取玩家当前球队
        $playerInfo = Redis('Player')->getPlayerById($this->uid, ['team_id']);
        $floorList = Static_Data::getStadiumFloorList($floorType);
        $maxCreateTime = 0;
        if(!empty($floorList)){
            $playerStadiumViewTimes = Redis('StadiumFlag')->getPlayerFlagTime($this->uid, ['stadium_floor_'.$floorType]);
            $floorIds = array_column($floorList, 'id');
            $maxCreateTime = max(array_column($floorList, 'last_create_time'));
            $playerFloorList = $this->redis->pipePlayerStadiumFloor($this->uid, $floorIds, ['create_time']);
            foreach ($floorList as $idx=> &$floorRow){
                if(empty($floorRow['is_show'])){//暂时不显示，解决未配置图时404
                    unset($floorList[$idx]);
                }
                $floorRow['is_have'] = 0;
                if(!empty($playerFloorList[$idx]['create_time'])){
                    $floorRow['is_have'] = 1;
                }
                if((int)$playerInfo['team_id'] == $floorRow['team_id']){//当前球队置顶
                    $floorRow['sort'] = 0;
                }
                $floorRow['is_new'] = 0;
                if($floorRow['last_create_time'] > $playerStadiumViewTimes['stadium_floor_'.$floorType]){
                    $floorRow['is_new'] = 1;
                }
            }
        }
        if(empty($maxCreateTime)){
            $maxCreateTime = tt_time();
        }
        $floorList = tt_array_sort($floorList, 'sort', 'SORT_ASC');
        $areaInfo['floor_list'] = $floorList;
        $areaInfo['floor_type_list'] = Static_Data::getStadiumFloorTypeList();
        //记录查看消息的时间
        Redis('StadiumFlag')->setPlayerFlagTime($this->uid, ['stadium_floor_'.$floorType=>$maxCreateTime], $this->playerExpireTime);
        M('User_Flag')->triggerFlag($this->uid, 'stadium', ['stadium_id'=>$areaInfo['stadium_id'],'type'=>$areaInfo['type'], 'flag'=>1]);
        return $areaInfo;
    }


    /**
     * [changingRoomBuildInfo 更衣室详情]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/12   13:58
     */
    public function changingRoomBuildInfo($stadiumId, $type){
        $areaList = $this->getStadiumArea($stadiumId, $type);
        if(empty($areaList)){
            E(Constant_Status::PARAM_ERROR);
        }
        $now = tt_time();
        $cost = [];
        $areaInfo = array_shift($areaList);
        $stadiumAreaId = $areaInfo['id'];
        $buildLevel = $areaInfo['build_level'];
        //获取建造状态
        $this->playerBuildValid($stadiumAreaId, $areaInfo, $buildLevel);
        $stadiumAreaLevelInfo = Static_Data::getStadiumAreaLevelInfo($stadiumAreaId, $buildLevel);
        $areaInfo['current'] = [
            'build_level' => $buildLevel,//建造等级
            'buff_id' => $stadiumAreaLevelInfo['buff_id']
        ];
        //下一级
        $areaInfo['next'] = [];
        $nextStadiumAreaLevelInfo = Static_Data::getStadiumAreaLevelInfo($stadiumAreaId, $buildLevel+1);
        if(!empty($nextStadiumAreaLevelInfo)){
            if(!empty($nextStadiumAreaLevelInfo['gold_cost'])){
                $cost[] = [Constant_Param::RESOURCE_TYPE_GOLD, 0, $nextStadiumAreaLevelInfo['gold_cost']];
            }
            if(!empty($nextStadiumAreaLevelInfo['gem_cost'])){
                $cost[] = [Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $nextStadiumAreaLevelInfo['gem_cost']];
            }
            $levelUpCost = [];//升级资源
            $otherCost = json_decode($nextStadiumAreaLevelInfo['other_cost'], true);
            if(empty($otherCost)){
                E(Constant_Status::PARAM_ERROR);
            }
            foreach ($otherCost as $costType => $costNum){
                $levelUpCost[] = [$costType, 0, $costNum];
            }
            //进度
            $resources = array_keys($otherCost);
            $playerProgressList = $this->redis->pipePlayerStadiumProgress($this->uid, $stadiumAreaId, $buildLevel, $resources, ['progress']);
            $areaInfo['next'] = [
                'buff_id' => $nextStadiumAreaLevelInfo['buff_id'],
                'level_progress' => array_map(function ($val){
                    return (int)$val;
                }, array_column($playerProgressList, 'progress')),
                'levelup_cost' => tt_get_view_rewards($levelUpCost),
                'vip_level' => $nextStadiumAreaLevelInfo['vip_level'],
            ];
        }

        //获取当前等级图片
        $imageInfo = Static_Data::getStadiumImageInfoByLevel($stadiumAreaId, $buildLevel);
        $areaInfo['image'] = $imageInfo['image']??'';
        $areaInfo['cost'] = tt_get_view_rewards($cost);
        //记录查看消息的时间
        Redis('Flag')->setPlayerFlagTime($this->uid, ['stadium_changing_room'=>$now], $this->playerExpireTime);
        M('User_Flag')->triggerFlag($this->uid, 'stadium', []);
        return $areaInfo;
    }


    /**
     * [courtShipBuildList 招商建设列表]
     * @return array
     * @Author: Lvzhaoxing
     * @Time: 2023/5/16   20:29
     */
    public function courtShipBuildList($stadiumId, $type){
        $joinInfo = M('User_Season')->getMyPeriod();
        if(empty($joinInfo['period'])){
            $joinInfo['period'] = tt_monday_date_format();
        }

        $areaList = $this->getStadiumArea($stadiumId, $type);
        $level = 1;
        $playerInfo = M('User_Player')->getPlayerInfo(['level']);
        foreach ($areaList as $key=> &$areaInfo){
            if($areaInfo['limit_level'] > (int)$playerInfo['level']){
                unset($areaList[$key]);
                continue;
            }
            //获取签约记录(当前的(可空)和未生效的)
            $playerSigningInfo = $this->getPlayerSigningInfo($areaInfo['id']);
            $playerCurrentSigningInfo = $playerSigningInfo['current'];
            $playerNextSigningInfo = $playerSigningInfo['next'];
            $areaInfo['signing_status'] = 0;//未签约
            if(!empty($playerCurrentSigningInfo)){
                $advertiserInfo = Static_Data::getStadiumAdvertiserInfo($playerCurrentSigningInfo['advertiser_id']);
                $areaInfo['image'] = $advertiserInfo['image']??'';
                $areaInfo['signing_status'] = 3;//已签约已生效
            }else if(!empty($playerNextSigningInfo)){
                $advertiserInfo = Static_Data::getStadiumAdvertiserInfo($playerNextSigningInfo['advertiser_id']);
                $areaInfo['image'] = $advertiserInfo['image']??'';
                $areaInfo['signing_status'] = 4;//已签约未生效
            }
            //等级限定
            $areaLevelInfo = Static_Data::getStadiumAreaLevelInfo($areaInfo['id'], $level);
            $areaInfo['limit_level'] = $areaLevelInfo['limit_level']??0;
            //建设状态
            $tmpLevel = 0;
            $this->playerBuildValid($areaInfo['id'], $areaInfo, $tmpLevel,0);
        }
        return $areaList;
    }

    /**
     * [screenBuildInfo 球场招商建造详情]
     * @param $stadiumAreaId
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/5/11   15:28
     */
    public function courtShipBuildInfo($stadiumAreaId){
        $now = tt_time();
        $joinInfo = M('User_Season')->getMyPeriod();
        if(empty($joinInfo['period'])){
            $joinInfo['period'] = tt_monday_date_format();
        }
        $nowSeasonTime = strtotime($joinInfo['period']);
        //建造信息（选择的）
        $areaInfo = Static_Data::getStadiumAreaInfo($stadiumAreaId);

        $areaInfo['season_period'] = $nowSeasonTime;//这个赛季批次号用来判定可签约的前一周(前端)
        //获取玩家建造状态
        $buildLevel = 1;
        //等级限定
        $areaLevelInfo = Static_Data::getStadiumAreaLevelInfo($areaInfo['id'], $buildLevel);
        $openLevel = $areaLevelInfo['limit_level']??0;
        $areaInfo['limit_level'] = $areaInfo['limit_level'] > $openLevel ? $areaInfo['limit_level'] : $openLevel;
        $areaInfo['ex_time'] = $areaLevelInfo['ex_time']??0;//建设时长(如是建造中则playerBuildValid里面的ex_time覆盖这里的值)
        $areaInfo['cost'] = [];
        //建设状态
        $tmpLevel = 0;
        $isCreateAd = 0;//是否已生成广告商
        $areaInfo['is_create_ad_button'] = 0;//是否显示创建广告商按钮0不显示
        $this->playerBuildValid($areaInfo['id'], $areaInfo, $tmpLevel);
        if($areaInfo['build_status'] == 3) {//已建造完成，可以招商
            /**
             * 先判定广告位是否已签约广告，若没有签约广告则判定生成的广告商是否存在
             */
            $playerAdvertiserList = $this->getPlayerAdvertiserList($areaInfo['id']);
            if(!empty($playerAdvertiserList)){//本周批次号已经生成过
                $isCreateAd = 1;
            }
            $areaInfo['is_created_ad'] = $isCreateAd;
            //获取签约记录
            $playerSigningInfo = $this->getPlayerSigningInfo($areaInfo['id']);
            $areaInfo['current'] = $playerSigningInfo['current'];//当前的
            $areaInfo['next'] = $playerSigningInfo['next'];//未生效的
            if(!empty($areaInfo['current'])){
                if(isset($areaInfo['current']['signing_end_time']) && $nowSeasonTime > $areaInfo['current']['signing_end_time']){
                    $areaInfo['is_create_ad_button'] = 1;//可以显示生成按钮
                }
            }
        }
        $cost = [];
        if(!empty($areaLevelInfo['gold_cost'])){
            $cost[] = [Constant_Param::RESOURCE_TYPE_GOLD, 0, $areaLevelInfo['gold_cost']];
        }
        if(!empty($areaLevelInfo['gem_cost'])){
            $cost[] = [Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $areaLevelInfo['gem_cost']];
        }
        $areaInfo['cost'] = tt_get_view_rewards($cost);
        if($areaInfo['type']==2){
            Redis('StadiumFlag')->setPlayerFlagTime($this->uid, ['stadium_courtship_view_'.$areaInfo['id']=>$now], $this->playerExpireTime);
        }else{
            Redis('Flag')->setPlayerFlagTime($this->uid, ['stadium_courtship_view_'.$areaInfo['id']=>$now], $this->playerExpireTime);
        }
        M('User_Flag')->triggerFlag($this->uid, 'stadium', []);
        return $areaInfo;
    }

    /**
     * [createAdvertiser 签约前生成广告商报价]
     * 只生成原始价格(带vip加成)，加成价格不在这里体现
     * @param $areaId
     * @Author: Lvzhaoxing
     * @Time: 2023/9/12   20:32
     */
    public function createAdvertiser($areaId){
        //球馆状态
        if(!$this->getStadiumOpenStatus()){
            E(Constant_Status::FUNCTION_CLOSED);
        }
        //是否已加入赛季（赛季，是否赛季结束）
        $joinInfo = M('User_Season')->getMyPeriod();
        if (!($joinInfo['period'] && !$joinInfo['is_over'])) {
            E(Constant_Status::STADIUM_SEASON_UN);//未加入赛季
        }
        $now = tt_time();
        $period = $joinInfo['period'];
        $areaInfo = Static_Data::getStadiumAreaInfo($areaId);
        if(empty($areaInfo)){
            E(Constant_Status::PARAM_ERROR);
        }
        //区域限制条件
        $this->areaValid($areaInfo);

        //当前广告位的建造状态
        $buildLevel = $areaInfo['build_level'];
        $this->playerBuildValid($areaInfo['id'], $areaInfo, $buildLevel);
        if($areaInfo['build_status'] != 3){
            E(Constant_Status::STADIUM_ADVERSITER_PRICE);
        }

        //是否已生成生成广告商报价
        $playerAdvertiserAdIdList = $this->redis->getPlayerAdvertiserList($this->uid, $areaId, $period);
        if(!empty($playerAdvertiserAdIdList)){
            E(Constant_Status::STADIUM_ADVERSITER_PRICE);
        }
        /*
         * 获取广告位的签约广告
         * */
        //广告位最长的广告有效期
        $adId = 0;
        $playerSigningAdValidTimeInfo = $this->redis->getPlayerSigningAdValidTimeList($this->uid, $areaId, 0, 0);
        if(!empty($playerSigningAdValidTimeInfo)){
            $advertiserExtime = array_values($playerSigningAdValidTimeInfo)[0];
            if($advertiserExtime > strtotime($joinInfo['period'])){//未过期过期，不能生成（最大有效期的前赛季结束可生成）
                E(Constant_Status::STADIUM_ADVERSITER_PRICE);
            }
            $adId = array_key_first($playerSigningAdValidTimeInfo);
        }

        //生成广告商报价
        $playerSeasonLevel = M('User_Season')->getLevel($this->uid);
        $stadiumSeasonPriceList = Static_Data::getStadiumSeasonPriceList($areaInfo['type'], $playerSeasonLevel);
        if(empty($stadiumSeasonPriceList)){
            E(Constant_Status::STADIUM_SEASON_LIMIT);
        }
        $playerInfo = Redis('Player')->getPlayerById($this->uid, ['vip']);
        $stadiumVipRow = Static_Data::getStadiumVip($areaInfo['type'], (int)$playerInfo['vip']??1);
        if(empty($stadiumVipRow)){
            $stadiumVipMaxRow = Static_Data::getStadiumVipMax($areaInfo['type']);
            $stadiumVipRow = Static_Data::getStadiumVip($areaInfo['type'], $stadiumVipMaxRow['vip']);
        }
        $weights = array_column($stadiumSeasonPriceList, 'rate');
        $createAdNum = $stadiumVipRow['ad_num'];//可生成广告商的数量
        $params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STADIUM_REV_BUILDING, true);
        $racePriceRate = isset($params['race_price_rate'])? (int)$params['race_price_rate'] : 0;
        //获取随机广告商
        $adIds = $this->getAdvertiserInfo($areaInfo['type'], $adId, $createAdNum);
        for($i=0; $i<$createAdNum; $i++){
            $idx = tt_random_by_weight($weights, 1);
            $price = (int)$stadiumSeasonPriceList[$idx]['season_price'];//广告商价格(原始价格)
            $rate = mt_rand($stadiumVipRow['min_price_rate'], $stadiumVipRow['max_price_rate']);
            $racePrice = 0;
            if($areaInfo['type'] == 2){//tv
                $price = $price*$rate/100;//浮动价格
                //扣除首付的20%
                $signingRate = 20;
                if(isset($params['signing_rate']) && !empty($params['signing_rate'])){
                    $signingRate = (int)$params['signing_rate'];
                }
                $costRatePrice = $price - intval($price*$signingRate/100);
                //(总的-随机的)/45/100*剩余的价格(单赛季金额*随机的-扣除20%的)
                $racePrice = empty($racePriceRate)?(($stadiumVipRow['total_price_rate']-$rate)/100*$costRatePrice):(($stadiumVipRow['total_price_rate']-$rate)/$racePriceRate/100*$costRatePrice);
            }else if($areaInfo['type'] == 1){//广告
                $price = $price*$rate/100;//浮动价格
            }
            $field = [
                'price' => $price*(int)$stadiumSeasonPriceList[$idx]['season_num'],
                'season_num' => (int)$stadiumSeasonPriceList[$idx]['season_num'],
                'race_price' => intval($racePrice>0?$racePrice:0),
                'create_time' => $now
            ];
            //广告位的广告集合
            $this->redis->addPlayerAdvertiserList($this->uid, $areaId, $period, $adIds[$i], $this->playerExpireTime);
            //广告位的广告
            $this->redis->setPlayerAdvertiserInfo($this->uid, $areaId, $period, $adIds[$i], $field, $this->playerExpireTime);
        }
        return $adIds;
    }

    /**
     * [getAdvertiser 获取广告位的广告商]
     * @param $areaId
     * @Author: Lvzhaoxing
     * @Time: 2023/9/13   20:22
     */
    public function getAdvertiser($areaId){
        $joinInfo = M('User_Season')->getMyPeriod();
        if (!($joinInfo['period'] && !$joinInfo['is_over'])) {
            E(Constant_Status::STADIUM_SEASON_UN);
        }
        $playerAdvertiserList = $this->getPlayerAdvertiserList($areaId);
        return $playerAdvertiserList;
    }

    /**
     * [getPlayerAdvertiserList 获取当前广告位签约的广告商列表]
     * 需要额外显示其他加成
     * @Author: Lvzhaoxing
     * @Time: 2023/9/13   11:34
     */
    private function getPlayerAdvertiserList($areaId){
        $now = tt_time();
        $result = [];
        //必须加入赛季
        $joinInfo = M('User_Season')->getMyPeriod();
        if (!($joinInfo['period'] && !$joinInfo['is_over'])) {
            return [];
        }
        $period = $joinInfo['period'];
        $areaRow = Static_Data::getStadiumAreaInfo($areaId);
        //获取广告位下的广告商列表
        $playerAdvertiserList = $this->redis->getPlayerAdvertiserList($this->uid, $areaId, $period);
        if(empty($playerAdvertiserList)){//没有生成广告商或广告商批次不存在
            return [];
        }
        //加成(有效期的)
        $validPlayerBuffList = $this->getValidPlayerBuffList([
            self::STADIUM_BUFF_TYPE['ad_rate'],
            self::STADIUM_BUFF_TYPE['tv_rate']
        ], strtotime($period));
        //增加临时招商收入率
        $tmpCourtShip = 0;
        if(!empty($validPlayerBuffList[$areaRow['type']])){
            foreach ($validPlayerBuffList[$areaRow['type']] as $playerBuffRow){
                $tmpCourtShip += $playerBuffRow[0];
            }
        }
        $areaAdIds = [];//本期广告位的广告商列表
        foreach ($playerAdvertiserList as $adId){
            $areaAdIds[] = [$areaId, $adId];
        }
        //额外加成
        $playerStadiumInfo = $this->redis->getPlayerStadium($this->uid, ['add_ad_price_rate','add_ad_price_rate_tack_time', 'add_tv_price_rate', 'add_tv_price_rate_tack_time']);
        $settleAreaAdIds = [];
        $playerSigningList = $this->redis->pipePlayerSigningList($this->uid, $areaAdIds, ['signing_end_time']);
        foreach ($playerSigningList as $key=> $playerSigningInfo){
            //未过期的签约广告不能再展示签约（周日生成的广告是下周一的批次号时，签约的是下周一的批次生效广告(1个赛季的)，时间到下周一时可以再次签约但无法生成广告商，同批次已经存在）
            /*if((int)$playerSigningInfo['signing_end_time'] > $now){
                continue;
            }*/
            $settleAreaAdIds[] = [$period, $areaAdIds[$key][0], $areaAdIds[$key][1]];
        }

        $playerAdvertiserList = $this->redis->pipePlayerAdvertiserList($this->uid, $settleAreaAdIds, ['season_num', 'price', 'race_price', 'create_time']);
        foreach ($playerAdvertiserList as $key=> $playerAdvertiserInfo){
            if(!empty($playerAdvertiserInfo)){
                $adRow = Static_Data::getStadiumAdvertiserInfo($settleAreaAdIds[$key][2]);
                $addAdPriceRate = 0;//广告加成
                if((int)$playerAdvertiserInfo['create_time'] > $playerStadiumInfo['add_ad_price_rate_tack_time']){//这里不能>=,create_time为新字段
                    $addAdPriceRate = (int)$playerStadiumInfo['add_ad_price_rate'];
                }

                $addTvPriceRate = 0;//广播加成
                if((int)$playerAdvertiserInfo['create_time'] > (int)$playerStadiumInfo['add_tv_price_rate_tack_time']){
                    $addTvPriceRate = (int)$playerStadiumInfo['add_tv_price_rate'];
                }

                if($areaRow['type'] == self::STADIUM_BUFF_TYPE['ad_rate']){
                    $addAdPriceRate += $tmpCourtShip;
                }else if($areaRow['type'] == self::STADIUM_BUFF_TYPE['tv_rate']){
                    $addTvPriceRate += $tmpCourtShip;
                }

                $result[] = $playerAdvertiserInfo+['advertiser_info'=>$adRow, 'add_ad_price_rate'=>$addAdPriceRate, 'add_tv_price_rate'=>$addTvPriceRate];
            }
        }
        return $result;
    }

    /**
     * [getAdvertiserInfo 随机获取一个广告商]
     * @param $oldAdId 要剔除的广告ID
     * @param int $num
     * @return array|int|string
     * @Author: Lvzhaoxing
     * @Time: 2023/9/25   15:36
     */
    private function getAdvertiserInfo($type, $oldAdId=0, &$num=1){
        //获取广告商
        $adList = Static_Data::getStadiumAdvertiserList($type);
        $adIdArr = array_column($adList, 'id', 'id');
        unset($adIdArr[$oldAdId]);//剔除该广告位的上一次的广告
        if($num > count($adIdArr)){
            $num = count($adIdArr);
        }
        $newAdArr = array_rand($adIdArr,$num);
        if(!is_array($newAdArr)){
            $newAdArr = [$newAdArr];
        }
        return $newAdArr;
    }

    /**
     * [courtShipSiging 广告签约]
     * @param $adId
     * @param $areaId
     * @Author: Lvzhaoxing
     * @Time: 2023/5/17   15:54
     */
    public function courtShipSiging($areaId, $adId){
        //球馆状态
        if(!$this->getStadiumOpenStatus()){
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $joinInfo = M('User_Season')->getMyPeriod();
        if (!($joinInfo['period'] && !$joinInfo['is_over'])) {
            E(Constant_Status::STADIUM_SEASON_UN);//未加入赛季
        }
        $now = tt_time();
        $period = $joinInfo['period'];
        $advertiserInfo = Static_Data::getStadiumAdvertiserInfo($adId);
        if(empty($advertiserInfo)){
            E(Constant_Status::STADIUM_BUILD_ADVERTISER);
        }
        $areaInfo = Static_Data::getStadiumAreaInfo($areaId);

        //当前广告位的建造状态
        $buildLevel = $areaInfo['build_level'];
        $this->playerBuildValid($areaInfo['id'], $areaInfo, $buildLevel);
        if($areaInfo['build_status'] != 3){
            E(Constant_Status::STADIUM_ADVERSITER_PRICE);
        }

        //广告商是否存在此广告
        $playerAdvertiserInfo = $this->redis->getPlayerAdvertiserInfo($this->uid, $areaId, $period, $adId, ['season_num','price']);
        if(empty($playerAdvertiserInfo['season_num'])){
            E(Constant_Status::STADIUM_ADVERSITER_NOT_EXIST);
        }

        //签约1个赛季的，已经签约的不能再签约
        $playerSigningInfo = $this->redis->getPlayerSigningInfo($this->uid, $areaId, $adId, ['signing_end_time']);
        if((int)$playerSigningInfo['signing_end_time'] > $now){
            E(Constant_Status::STADIUM_ADVERSITER_NOT_EXIST);
        }

        //广告位是否有有效的签约广告，如果有，当前周可签
        $playerSigningAdValidTimeInfo = $this->redis->getPlayerSigningAdValidTimeList($this->uid, $areaId, 0, 0);
        if(!empty($playerSigningAdValidTimeInfo)){//存在签约的广告，判定有效期
            $advertiserExtime = array_values($playerSigningAdValidTimeInfo)[0];
            if($advertiserExtime > strtotime($period)){//未过期过期，不能生成
                E(Constant_Status::STADIUM_SIGING_LIMIT);
            }
            $advertiserExtime += 1;//签约的广告有效期的结束时间是59:59:59
            if($advertiserExtime < $now){//防止长时间不登录
                $advertiserExtime = strtotime($period);
            }
        }else{
            $advertiserExtime = strtotime($period);
        }

        $field = [
            'create_time' => $now,
            'signing_time' => $advertiserExtime,
            'signing_end_time' => $advertiserExtime+((int)$playerAdvertiserInfo['season_num']*$this->signValidTime)-1,
            'revenue_season_num' => 1,//已结算赛季数量
            'period' => $period,//广告商的批次号（签约5个赛季时，当前是3个赛季，需要在列表时找对应的广告商信息）
        ];
        //添加到广告位签约的广告有效期集合
        $this->redis->addPlayerSigningAdValidTimeList($this->uid, $areaId, $adId, $field['signing_end_time'], $this->playerExpireTime);

        //发放星币(总币的%+单赛季金额)
        $params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STADIUM_REV_BUILDING, true);
        $exchange = [];
        $amount = (int)$playerAdvertiserInfo['price'];
        //加成(有效期的)
        $validPlayerBuffList = $this->getValidPlayerBuffList([
            self::STADIUM_BUFF_TYPE['ad_rate'],
            self::STADIUM_BUFF_TYPE['tv_rate']
        ],strtotime($period));
        //增加临时招商收入率
        $tmpCourtShip = 0;
        if(!empty($validPlayerBuffList[$areaInfo['type']])){
            foreach ($validPlayerBuffList[$areaInfo['type']] as $playerBuffRow){
                $tmpCourtShip += $playerBuffRow[0];
            }
        }
        //加成
        $rate = 0;
        $rate += $tmpCourtShip;
        $playerStadiumInfo = $this->redis->getPlayerStadium($this->uid, ['add_ad_price_rate','add_ad_price_rate_tack_time', 'add_tv_price_rate', 'add_tv_price_rate_tack_time']);
        if($areaInfo['type'] == 1){//广告
            if($now > (int)$playerStadiumInfo['add_ad_price_rate_tack_time']){
                $rate += (int)$playerStadiumInfo['add_ad_price_rate'];
            }
        }else if($areaInfo['type'] == 2){//转播
            if($now > (int)$playerStadiumInfo['add_tv_price_rate_tack_time']){
                $rate += (int)$playerStadiumInfo['add_tv_price_rate'];
            }
        }
        $amount = intval($amount + ($amount * $rate)/100);
        $signingRate = 20;//默认20%
        if(isset($params['signing_rate']) && $params['signing_rate']>0 && $params['signing_rate']<100){
            $signingRate = $params['signing_rate'];
        }
        $percentageAmount = intval($amount*$signingRate/100);//百分比发放,
        $seasonAmount = intval(($amount-$percentageAmount)/$playerAdvertiserInfo['season_num']);//单赛季发放
        //设置广告签约数据
        $field['down_payment_price'] = $percentageAmount;//首付金额，付完后不变
        $this->redis->setPlayerSigningInfo($this->uid, $areaId, $adId, $field, $this->playerExpireTime);
        //发放星币
        $deductAmount = $percentageAmount + $seasonAmount;
        $rewards = [[Constant_Param::RESOURCE_TYPE_ADMISSION, 0, $deductAmount]];
        tt_reward_to_exchange($rewards, $exchange);
        $result = M('User_Player')->exchange($exchange);
        //招商日营收
        $this->redis->incrPlayerStadiumRevenue($this->uid, date('Ymd', $now), 'courtship_revenue', $deductAmount, $this->playerExpireTime);
        //赛季总收入
        $this->redis->incrPlayerStadiumSeasonRevenue($this->uid, $period, 'revenue', $deductAmount, $this->playerExpireTime);
        //榜单收益
        if(!empty($amount)) {
            $this->redis->addPlayerStadiumRevenueList($this->serverId, tt_monday_date_format(), $this->uid, $deductAmount);
        }
        M('User_Flag')->triggerFlag($this->uid, 'stadium', []);
        return ['exchange'=>$result];
    }




    /**
     * [building 统一建造]
     * @param $stadiumId
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/5/9   13:58
     */
    public function building($stadiumAreaId){
        //球馆状态
        if(!$this->getStadiumOpenStatus()){
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $this->addLock();
        $now = tt_time();
        $areaInfo = Static_Data::getStadiumAreaInfo($stadiumAreaId);
        if(empty($areaInfo)){
            E(Constant_Status::PARAM_ERROR);
        }
        //开启限定
        $this->areaValid($areaInfo);

        $stadiumAreaId = $areaInfo['id'];
        $buildLevel = $areaInfo['build_level'];
        //建造
        $playerBuildInfo = $this->redis->getPlayerStadiumBuild($this->uid, $stadiumAreaId, ['level', 'start_time','end_time']);
        if(!empty($playerBuildInfo['start_time'])){
            //上一次建造是否已完成
            if($playerBuildInfo['end_time'] > $now){//建造中
                E(Constant_Status::STADIUM_BUILD_ING);
            }
            $buildLevel = $playerBuildInfo['level'];
        }

        //等级上限判定
        $nextLevelInfo = Static_Data::getStadiumAreaLevelInfo($stadiumAreaId, $buildLevel+1);
        if(empty($nextLevelInfo)){
            E(Constant_Status::STADIUM_BUILD_MAX);
        }

        $player = Redis('Player')->getPlayerById($this->uid, ['level', 'vip']);
        //vip等级限定
        if($nextLevelInfo['vip_level'] > (int)$player['vip']){
            E(Constant_Status::CP_CARD_VIP_REWARD_LEVEL_NOT_ENOUGH);
        }
        //前置开启限制
        if(!empty($nextLevelInfo['area_level_id'])){
            $limitLevelInfo = Static_Data::getStadiumAreaLevelById($nextLevelInfo['area_level_id']);
            $playerStadiumInfo = $this->redis->getPlayerStadiumBuild($this->uid, $limitLevelInfo['stadium_area_id'], ['level']);
            if($limitLevelInfo['level'] > (int)$playerStadiumInfo['level']){//需前置看台开启
                $limitAreaInfo = Static_Data::getStadiumAreaInfo($limitLevelInfo['stadium_area_id']);
                M('Common_ErrorResult')->setErrorResult([$limitAreaInfo['title'], $limitLevelInfo['level']]);
                E(Constant_Status::STADIUM_BUILD_LEVEL_LIMIT);
            }
        }
        //商店需要额外的限定升级
        if($areaInfo['stadium_id'] == self::SHOP && $areaInfo['type'] == self::SHOP_TYPE[0]){
            //获取当前等级
            $buildLevel = $areaInfo['build_level'];
            $this->playerBuildValid($areaInfo['id'], $areaInfo, $buildLevel);
            $nextCounterRow = Static_Data::getStadiumShopCounterInfo($buildLevel+1);
            if(empty($nextCounterRow)){//没有下一等级
                E(Constant_Status::PARAM_ERROR);
            }
            $result = [];
            $this->unlockLimit($nextCounterRow['stadium_id'], 0, $nextCounterRow['type'], $nextCounterRow['num'], $result);
            if(empty($result['is_open'])){//不满足升级条件
                E(Constant_Status::STADIUM_SHOP_NOT_LEVEL_UP);
            }
        }else{
            //其他解锁条件
            $unlockRow = Static_Data::getStadiumUnlockInfo($areaInfo['id'], $buildLevel+1);
            if(!empty($unlockRow)){
                $tmpResult = [];
                $this->unlockLimit($unlockRow['stadium_id'], $unlockRow['unlock_type'], $unlockRow['type'], $unlockRow['num'], $tmpResult);
                if(empty($tmpResult['is_open'])){//未达到解锁条件
                    E(Constant_Status::STADIUM_UNLOCK_WHERE);
                }
            }
        }

        $type = self::STADIUM_BUILDING_FACILITIES;
        if($areaInfo['stadium_id'] == self::STADIUM_BUILDING_RECRUIT){
            $type = self::STADIUM_BUILDING_RECRUIT;
        }
        if(!empty($nextLevelInfo['ex_time'])){
            //只能同时2个在建设（包含其他建造）
            $exBuildIdList = $this->redis->getPlayerStadiumBuildIDList($this->uid, $type,0, 1);//最近的2条
            $exNum = 0;
            foreach ($exBuildIdList as $id => $exTime){
                if($exTime > $now){
                    $exNum++;
                }
            }
            if($exNum >= 2){
                E(Constant_Status::STADIUM_BUILD_EX_TIME);
            }
        }
        //下一级建造
        $filed = [
            'start_time' => $now,
            'end_time' => $now+$nextLevelInfo['ex_time'],
            'level' => $buildLevel,//建造等级(完成时+1)
            'status' => 0,//正常建造
        ];

        //扣资源
        $exchange = [];
        $costAward = [];
        if(!empty($nextLevelInfo['gem_cost'])){//宝石费用
            $costAward[] = [Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $nextLevelInfo['gem_cost']];
        }
        if(!empty($nextLevelInfo['gold_cost'])){//金币费用
            $costAward[] = [Constant_Param::RESOURCE_TYPE_GOLD, 0, $nextLevelInfo['gold_cost']];
        }
        if($areaInfo['stadium_id'] == self::COURT) {//球场
            if(in_array($areaInfo['type'], [2,3])){//座椅消耗
                $otherCost = json_decode($nextLevelInfo['other_cost'], true);
                if(!empty($otherCost)) {
                    foreach ($otherCost as $costType=>$costNum){
                        $costAward[] = [$costType, 0, $costNum];
                    }
                }
            }
        }
        if($nextLevelInfo['ex_time'] > 0){//有建造时长
            //定时任务
            $execTime = $filed['end_time'];
            $stadiumBuilding = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STADIUM_REV_BUILDING, true);
            $execTime = $execTime - (int)$stadiumBuilding['delay_time'];
            $timerId = M('Common_Timer')->add('stadiumBuilding', ['player_id'=>$this->uid, 'stadium_area_id'=>$stadiumAreaId], $execTime);
            $filed['timer_id'] = $timerId;
            //设置建造信息
            $this->redis->setPlayerStadiumBuild($this->uid, $stadiumAreaId, $filed, $this->playerExpireTime);
            $this->redis->setPlayerStadiumBuildIDList($this->uid, $type, $stadiumAreaId, $filed['end_time'], $this->playerExpireTime);
        }else{//直接建造完成的
            //设施/商店建造需判定进度
            $stadiumAreaList = $this->getStadiumArea(self::SHOP, self::SHOP_TYPE[0]);
            $stadiumAreaList2 = Static_Data::getStadiumAreaList(self::FACILITIES);
            $stadiumAreaIds = array_merge(array_column($stadiumAreaList, 'id'), array_column($stadiumAreaList2, 'id'));
            if(in_array($stadiumAreaId, $stadiumAreaIds)){
                //进度材料
                $otherCost = json_decode($nextLevelInfo['other_cost'], true);
                if(empty($otherCost)){
                    E(Constant_Status::PARAM_ERROR);
                }
                $resources = array_keys($otherCost);
                $costNums = array_values($otherCost);
                $playerProgressList = $this->redis->pipePlayerStadiumProgress($this->uid, $stadiumAreaId, $buildLevel, $resources, ['progress']);
                foreach ($playerProgressList as $idx=> $playerProgress){
                    if((int)$playerProgress['progress'] < $costNums[$idx]){//材料升级进度
                        E(Constant_Status::STADIUM_MATERIAL_PROGRESS_LACK);
                    }
                }
            }
            //升级
            $this->updatePlayerBuild($stadiumAreaId, $buildLevel+1);
            if(in_array($stadiumAreaId, array_column($stadiumAreaList, 'id'))){//球馆商店升级需要红点
                M('User_Flag')->triggerFlag($this->uid, 'stadium', ['stadium_id'=>$areaInfo['stadium_id'],'type'=>$areaInfo['type'], 'level_up'=>1,'level'=>$buildLevel+1, 'flag'=>1]);
            }
            //统计
            if(!empty($nextLevelInfo['gem_cost'])){
                M('Common_Tracer')->activity([
                    Constant_Param::ACTIVITY_RESOURCE_COST => $nextLevelInfo['gem_cost'],
                ], $this->uid, tt_time(), [
                    Constant_Param::ACTIVITY_RESOURCE_COST=>Constant_Param::RESOURCE_TYPE_DIAMOND,
                ], tt_monday_date_format());
            }
        }
        M('Common_Tracer')->setArgs(array(2 => $stadiumAreaId));
        tt_cost_to_exchange($costAward, $exchange);
        $result = M('User_Player')->exchange($exchange);
        return ['ex_time'=>$filed['end_time'], 'exchange'=>$result];
    }

    /**
     * [revBuilding 统一加速建造]
     * @param $stadiumAreaId
     * @Author: Lvzhaoxing
     * @Time: 2023/5/10   16:35
     */
    public function revBuilding($stadiumAreaId){
        //球馆状态
        if(!$this->getStadiumOpenStatus()){
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $this->addLock();
        $now = tt_time();
        $params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STADIUM_REV_BUILDING, true);
        if(!is_array($params) || empty($params)){
            E(Constant_Status::PARAM_ERROR);
        }
        $areaInfo = Static_Data::getStadiumAreaInfo($stadiumAreaId);
        if(empty($areaInfo)){
            E(Constant_Status::PARAM_ERROR);
        }
        //建造
        $playerBuildInfo = $this->redis->getPlayerStadiumBuild($this->uid, $stadiumAreaId, ['level', 'start_time', 'end_time', 'timer_id']);
        if((int)$playerBuildInfo['end_time']-$now <= (int)$params['delay_time']){//剩余最后5秒不能加速完成
            E(Constant_Status::STADIUM_BUILD_UNCANCEL);
        }
        if(empty($playerBuildInfo['start_time'])){//这里不用level，level会存在0级情况
            E(Constant_Status::STADIUM_BUILD_UN);
        }
        $exTime = (int)$playerBuildInfo['end_time'] - $now;//剩余时长
        //上一次建造是否已完成
        if($exTime <= 0){//已完成
            E(Constant_Status::STADIUM_BUILD_END);
        }
        //修改玩家球馆数据
        $level = (int)$playerBuildInfo['level'];//(部分升级是从0开始升)
        $stadiumAreaLevelInfo = Static_Data::getStadiumAreaLevelInfo($stadiumAreaId, $level+1);//升级后的信息
        if(empty($stadiumAreaLevelInfo)){
            E(Constant_Status::STADIUM_BUILD_MAX);
        }
        $this->updatePlayerBuild($stadiumAreaId, $level+1);
        //删除定时器
        M('Common_Timer')->del($playerBuildInfo['timer_id']);
        //计算扣资源
        $exchange = [];
        $costAward = [];
        if(!empty($params['gem_cost'])){//宝石费用
            $costAward[] = [Constant_Param::RESOURCE_TYPE_DIAMOND, 0, intval(ceil($exTime/3600)*$params['gem_cost'])];
        }
        if(!empty($params['gold_cost'])){//金币费用
            $costAward[] = [Constant_Param::RESOURCE_TYPE_GOLD, 0, intval(ceil($exTime/3600)*$params['gold_cost'])];
        }
        M('Common_Tracer')->setArgs(array(4 => $stadiumAreaId));
        tt_cost_to_exchange($costAward, $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        $currentStadiumAreaLevelInfo = Static_Data::getStadiumAreaLevelInfo($stadiumAreaId, $level);
        $standAreaRow = [];
        if($areaInfo['stadium_id'] == 1 && in_array($areaInfo['type'], [2,3])){
            $standStadiumAreaList = $this->getStadiumArea($areaInfo['stadium_id'], 1, $areaInfo['floor'], $areaInfo['position']);
            $standStadiumAreaInfo = array_shift($standStadiumAreaList);
            $standAreaRow = $this->getStandBuildInfo($standStadiumAreaInfo['id']);
        }
        //推送建造信息
        $noticeBuildInfo = [
            'function' => __FUNCTION__,//用于前端判定是哪种方式
            'current_image' => Static_Data::getStadiumImageInfoByLevel($areaInfo['id'], $level),
            'next_image' => Static_Data::getStadiumImageInfoByLevel($areaInfo['id'], $level+1),
            'current' => $currentStadiumAreaLevelInfo,//未升级的
            'next' => $stadiumAreaLevelInfo,//已升级的
            'stadium_area_info' => $areaInfo,
            'seat_area_info' =>$standAreaRow,
            'current_buff' => (isset($currentStadiumAreaLevelInfo['buff_id']) && !empty($currentStadiumAreaLevelInfo['buff_id'])) ? Static_Data::getBuffInfo($currentStadiumAreaLevelInfo['buff_id']) : [],
            'next_buff' => (isset($stadiumAreaLevelInfo['buff_id']) && !empty($stadiumAreaLevelInfo['buff_id'])) ? Static_Data::getBuffInfo($stadiumAreaLevelInfo['buff_id']) : [],
        ];
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['build_info' => $noticeBuildInfo], [$this->uid]);
        $type = $areaInfo['type'];
        if($areaInfo['stadium_id'] == 1 && in_array($areaInfo['type'], [1,2,3])){//看台和座椅,vip座椅合并成看台
            $type = 1;
        }
        M('User_Flag')->triggerFlag($this->uid, 'stadium', ['stadium_id'=>$areaInfo['stadium_id'],'type'=>$type, 'flag'=>1]);
        //看台建设成功埋点
        if($areaInfo['stadium_id'] == 1 && $areaInfo['type'] == 1){//看台
            M('Common_Tracer')->activity([
                Constant_Param::ACTIVITY_STADIUM_BUILD_NUM => 1,
            ], $this->uid, tt_time());
            //事件
            $this->setPlayerEvent(2, true);
        }
        //补齐建造时的钻石消耗
        if(!empty($stadiumAreaLevelInfo['gem_cost'])){
            M('Common_Tracer')->activity([
                Constant_Param::ACTIVITY_RESOURCE_COST => $stadiumAreaLevelInfo['gem_cost'],
            ], $this->uid, tt_time(), [
                Constant_Param::ACTIVITY_RESOURCE_COST=>Constant_Param::RESOURCE_TYPE_DIAMOND,
            ], tt_monday_date_format());
        }
        return ['exchange'=>$exchangeResult];
    }

    /**
     * [cancelBuilding 统一取消建造]
     * @param $stadiumAreaId
     * @Author: Lvzhaoxing
     * @Time: 2023/5/10   20:41
     */
    public function cancelBuilding($stadiumAreaId){
        //球馆状态
        if(!$this->getStadiumOpenStatus()){
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $this->addLock();
        $now = tt_time();
        $params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STADIUM_REV_BUILDING, true);
        if(!is_array($params) || empty($params) || !isset($params['cancel_cost']) || empty($params['cancel_cost'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $areaInfo = Static_Data::getStadiumAreaInfo($stadiumAreaId);
        if(empty($areaInfo)){
            E(Constant_Status::PARAM_ERROR);
        }
        $stadiumAreaId = $areaInfo['id'];
        //建造
        $playerBuildInfo = $this->redis->getPlayerStadiumBuild($this->uid, $stadiumAreaId, ['level', 'start_time', 'end_time', 'timer_id']);
        if(empty($playerBuildInfo['start_time'])){
            E(Constant_Status::STADIUM_BUILD_UN);
        }
        //当前建造的信息
        $levelInfo = Static_Data::getStadiumAreaLevelInfo($stadiumAreaId, $playerBuildInfo['level']+1);//建造时没有+1
        if(empty($levelInfo)){//没有当前建造的信息
            E(Constant_Status::PARAM_ERROR);
        }
        $exTime = (int)$playerBuildInfo['end_time'] - $now;//剩余时长
        //上一次建造是否已完成
        if($exTime <= 0){//已完成
            E(Constant_Status::STADIUM_BUILD_UNCANCEL);
        }
        $type = self::STADIUM_BUILDING_FACILITIES;
        if($areaInfo['stadium_id'] == self::STADIUM_BUILDING_RECRUIT){
            $type = self::STADIUM_BUILDING_RECRUIT;
        }
        //取消建造（上一次状态）
        $this->redis->setPlayerStadiumBuild($this->uid, $stadiumAreaId, ['end_time'=>(int)$playerBuildInfo['start_time'], 'status'=>2, 'timer_id'=>0], $this->playerExpireTime);
        $this->redis->setPlayerStadiumBuildIDList($this->uid, $type, $stadiumAreaId, (int)$playerBuildInfo['start_time'], $this->playerExpireTime);
        //删除定时器
        if(!empty($playerBuildInfo['timer_id'])){
            M('Common_Timer')->del($playerBuildInfo['timer_id']);
        }
        //计算返还资源
        $exchange = [];
        $award = [];
        $costDiamond = $levelInfo['gem_cost'];//扣除钻石费用
        if(!empty($costDiamond)){//宝石费用
            $award[] = [Constant_Param::RESOURCE_TYPE_DIAMOND, 0, intval(ceil($costDiamond*$params['cancel_cost']/100))];
        }
        if(!empty($levelInfo['gold_cost'])){//金币费用
            $award[] = [Constant_Param::RESOURCE_TYPE_GOLD, 0, intval(ceil($levelInfo['gold_cost']*$params['cancel_cost']/100))];
        }
        M('Common_Tracer')->setArgs(array(3 => $stadiumAreaId));
        tt_reward_to_exchange($award, $exchange);
        $result =  M('User_Player')->exchange($exchange);
        //补齐建造时的钻石消耗（100-80=20%）
        if(!empty($costDiamond) && (100-$params['cancel_cost']) >0){
            M('Common_Tracer')->activity([
                Constant_Param::ACTIVITY_RESOURCE_COST => intval($costDiamond*(100-$params['cancel_cost'])/100),
            ], $this->uid, tt_time(), [
                Constant_Param::ACTIVITY_RESOURCE_COST=>Constant_Param::RESOURCE_TYPE_DIAMOND,
            ], tt_monday_date_format());
        }
        return ['cancel_cost' => $params['cancel_cost'], 'exchange'=>$result];
    }


    /**
     * [useProgressRes 进度资源使用]
     * @param $stadiumAreaId
     * @param $resourceType
     * @Author: Lvzhaoxing
     * @Time: 2023/11/14   11:06
     */
    public function useProgressRes($stadiumAreaId, $resourceType){
        $areaInfo = Static_Data::getStadiumAreaInfo($stadiumAreaId);
        $buildLevel = $areaInfo['build_level'];
        $this->playerBuildValid($stadiumAreaId, $areaInfo, $buildLevel);
        if($areaInfo['build_status'] != 3){//3=建造完成
            E(Constant_Status::STADIUM_BUILD_UN);
        }
        $areaLevelInfo = Static_Data::getStadiumAreaLevelInfo($stadiumAreaId, $buildLevel+1);
        if(empty($areaLevelInfo)){
            E(Constant_Status::STADIUM_FACILITIES_NOT_EXIST);
        }
        $otherCost = json_decode($areaLevelInfo['other_cost'], true);
        if(empty($otherCost)){
            E(Constant_Status::PARAM_ERROR);
        }

        //获取玩家资源
        $resourceFields = [];
        if(empty($resourceType)){//一键使用
            $i = 0;
            //获取进度
            $playerProgressList = $this->redis->pipePlayerStadiumProgress($this->uid, $stadiumAreaId, $buildLevel, array_keys($otherCost), ['progress']);
            foreach ($otherCost as $type => $num){
                $progress = (int)$playerProgressList[$i]['progress'];
                $i++;
                if($progress >= $num){//已满
                    continue;
                }
                $resourceFields[Constant_HashMap::$resourceDes[$type]] = ['cost_num'=>$num-$progress, 'cost_type'=>$type];//需要扣除的资源
            }
            if(empty($resourceFields)){//所有进度都已满
                E(Constant_Status::STADIUM_RESOURCE_LEVEL_MAX);
            }
        }else{
            if(!in_array($resourceType, array_keys($otherCost))){//非配置的资源
                E(Constant_Status::PARAM_ERROR);
            }
            $playerProgress = $this->redis->getPlayerStadiumProgress($this->uid, $stadiumAreaId, $buildLevel, $resourceType, ['progress']);
            $progress = (int)$playerProgress['progress'];
            if($progress >= $otherCost[$resourceType]){//当前等级已满
                E(Constant_Status::STADIUM_RESOURCE_LEVEL_MAX);
            }
            $resourceFields[Constant_HashMap::$resourceDes[$resourceType]] = ['cost_num'=>$otherCost[$resourceType]-$progress, 'cost_type'=>$resourceType];//需要扣除的资源
        }
        $exchange = [];
        //获取玩家当前资源
        $playerResourceInfo = Redis('Resource')->getById($this->uid, array_keys($resourceFields));
        foreach ($resourceFields as $field => $cost){
            $playerNum = (int)$playerResourceInfo[$field];
            if(!empty($playerNum)){
                $costNum = $playerNum >= $cost['cost_num'] ? $cost['cost_num'] : $playerNum;
                tt_cost_to_exchange([[$cost['cost_type'], 0, $costNum]], $exchange);//给玩家扣资源
                //加进度
                $this->redis->hincrPlayerStadiumProgress($this->uid, $stadiumAreaId, $buildLevel, $cost['cost_type'], $costNum, $this->playerExpireTime);
            }
        }
        if(empty($exchange)){
            E(Constant_Status::STADIUM_MATERIAL_LACK);
        }
        M('Common_Tracer')->setArgs(array(2 => $stadiumAreaId));
        $result = M('User_Player')->exchange($exchange, 1);
        return ['exchange'=>$result];
    }


    /**
     * [queueBuilding 定时任务 建设是否升级完成]
     * @param $stadiumAreaId
     * @Author: Lvzhaoxing
     * @Time: 2023/5/10   20:17
     */
    public function queueBuilding($stadiumAreaId){
        $now = tt_time();
        $stadiumBuilding = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STADIUM_REV_BUILDING, true);
        $playerBuildInfo = $this->redis->getPlayerStadiumBuild($this->uid, $stadiumAreaId, ['end_time', 'timer_id', 'level']);
        if((int)$playerBuildInfo['end_time']-(int)$stadiumBuilding['delay_time'] > $now){//未完成建造
            return true;
        }
        if(empty($playerBuildInfo['timer_id'])){//防止取消或加速建造后，队列中未执行
            return true;
        }
        $level = (int)$playerBuildInfo['level'];//(部分升级是从0开始升，需获取1级的人数)
        $stadiumAreaLevelInfo = Static_Data::getStadiumAreaLevelInfo($stadiumAreaId, $level+1);//升级后的信息
        if(empty($stadiumAreaLevelInfo)){//下一级不存在的
            return true;
        }
        //修改玩家球馆数据
        $this->updatePlayerBuild($stadiumAreaId, $level+1);
        //删除timerId
        $this->redis->setPlayerStadiumBuild($this->uid, $stadiumAreaId, ['timer_id'=>0], $this->playerExpireTime);
        //推送建造信息
        $currentStadiumAreaLevelInfo = Static_Data::getStadiumAreaLevelInfo($stadiumAreaId, $level);
        $stadiumAreaInfo = Static_Data::getStadiumAreaInfo($stadiumAreaId);
        $standAreaRow = [];
        if($stadiumAreaInfo['stadium_id'] == 1 && in_array($stadiumAreaInfo['type'], [2,3])){
            $standStadiumAreaList = $this->getStadiumArea($stadiumAreaInfo['stadium_id'], 1, $stadiumAreaInfo['floor'], $stadiumAreaInfo['position']);
            $standStadiumAreaInfo = array_shift($standStadiumAreaList);
            $standAreaRow = $this->getStandBuildInfo($standStadiumAreaInfo['id']);
        }
        $noticeBuildInfo = [
            'function' => __FUNCTION__,//用于前端判定是哪种方式
            'current_image' => Static_Data::getStadiumImageInfoByLevel($stadiumAreaId, $level),
            'next_image' => Static_Data::getStadiumImageInfoByLevel($stadiumAreaId, $level+1),
            'current' => $currentStadiumAreaLevelInfo,//未升级的
            'next' => $stadiumAreaLevelInfo,//已升级的
            'stadium_area_info' => $stadiumAreaInfo,
            'seat_area_info' => $standAreaRow,
            'current_buff' => (isset($currentStadiumAreaLevelInfo['buff_id']) && !empty($currentStadiumAreaLevelInfo['buff_id'])) ? Static_Data::getBuffInfo($currentStadiumAreaLevelInfo['buff_id']) : [],
            'next_buff' => (isset($stadiumAreaLevelInfo['buff_id']) && !empty($stadiumAreaLevelInfo['buff_id'])) ? Static_Data::getBuffInfo($stadiumAreaLevelInfo['buff_id']) : [],
        ];
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['build_info' => $noticeBuildInfo], [$this->uid]);
        $type = $stadiumAreaInfo['type'];
        if($stadiumAreaInfo['stadium_id'] == 1 && in_array($stadiumAreaInfo['type'], [1,2,3])){//看台和座椅合并成看台
            $type = 1;
        }
        M('User_Flag')->triggerFlag($this->uid, 'stadium', ['stadium_id'=>$stadiumAreaInfo['stadium_id'],'type'=>$type, 'flag'=>1]);
        //看台建设成功埋点
        if($stadiumAreaInfo['stadium_id'] == 1 && $stadiumAreaInfo['type'] == 1){//看台
            M('Common_Tracer')->activity([
                Constant_Param::ACTIVITY_STADIUM_BUILD_NUM => 1,
            ], $this->uid, tt_time());
            //事件
            $this->setPlayerEvent(2, true);
        }
        //补齐建造时的钻石消耗
        if(!empty($stadiumAreaLevelInfo['gem_cost'])){
            M('Common_Tracer')->activity([
                Constant_Param::ACTIVITY_RESOURCE_COST => $stadiumAreaLevelInfo['gem_cost'],
            ], $this->uid, tt_time(), [
                Constant_Param::ACTIVITY_RESOURCE_COST=>Constant_Param::RESOURCE_TYPE_DIAMOND,
            ], tt_monday_date_format());
        }
        Redis()->commitMulti();
    }

    /**
     * [getBuff 获取球馆增加的buff]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/24   17:05
     */
    public function getBuff($playerId){
        $buffIds = [];
        //玩家建造等级
        $playerStadiumBuildIdLevelList = $this->redis->getPlayerStadiumBuildIDLevelList($playerId);
        foreach ($playerStadiumBuildIdLevelList as $stadiumAreaId => $buildLevel){
            $areaLevelInfo = Static_Data::getStadiumAreaLevelInfo($stadiumAreaId, $buildLevel, ['stadium_area_id', 'buff_id']);
            if(!empty($areaLevelInfo['buff_id'])){
                $buffIds[$areaLevelInfo['stadium_area_id']] = $areaLevelInfo['buff_id'];
            }
        }
        //地板
        $areaList = Static_Data::getStadiumAreaList(self::FACILITIES);
        $areaIds = array_column($areaList, 'id', 'type');
        $areaId = $areaIds[2];
        $playerStadiumInfo = $this->redis->getPlayerStadium($playerId, ['use_floor_id','floor_level']);
        $floorRow = Static_Data::getStadiumFloor((int)$playerStadiumInfo['use_floor_id']);
        if(!empty($floorRow) && !empty($floorRow['buff_id'])){
            $buffIds[$areaId] = $floorRow['buff_id'];
        }
        //地板经验
        $floorExpRow = Static_Data::getStadiumFloorExp((int)$playerStadiumInfo['floor_level']);
        if(!empty($floorExpRow) && !empty($floorExpRow['buff_id'])){
            $tmpAreaId = '200000';
            $buffIds[$tmpAreaId] = $floorExpRow['buff_id'];
        }
        //工作人员buff
        $stadiumBuffList = Static_Data::getStadiumBuffListByType(self::STADIUM_BUFF_TYPE['buff']);
        if(!empty($stadiumBuffList)){
            //加成(有效期的)
            $validPlayerBuffList = $this->getValidPlayerBuffList([
                self::STADIUM_BUFF_TYPE['buff']
            ]);
            //增加临时buff
            $tmpAreaId = self::STADIUM_BUILDING_RECRUIT.'00000';//特殊标记，每个区域area只能加一个buff，但是这里增加了N个buff
            if(!empty($validPlayerBuffList[self::STADIUM_BUFF_TYPE['buff']])){
                foreach ($validPlayerBuffList[self::STADIUM_BUFF_TYPE['buff']] as $idx=> $playerBuffRow){
                    $buffIds[$tmpAreaId.$idx] = $playerBuffRow[1];
                }
            }
        }
        return $buffIds;
    }

    /**
     * [getSeatNum 上座人数]
     * @return int
     * @Author: Lvzhaoxing
     * @Time: 2023/6/16   16:35
     */
    public function getSeatNum(){
        return 0;//功能暂时不要
        //球馆状态
        if(!$this->getStadiumOpenStatus()){
            return 0;
        }
        $result = $this->getPeopleNum();
        return (int)$result['real_seat_num'];
    }

    /**
     * [useStadiumItemResource 使用进度资源道具]
     * @param $itemId
     * @param $num
     * @param $exchange
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/11/28   15:38
     */
    public function useStadiumItemResource($itemId, $num, &$exchange){
        $itemRow = Static_Data::getItemInfo($itemId);
        if (empty($itemRow['args'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $args = explode(':', $itemRow['args']);
        foreach ($args as $arg){
            list($resourceId, $numRange) = explode('|', $arg);
            list($startNum, $endNum) = explode(',', $numRange);
            $awardNum = 0;
            for($i=1; $i<=$num; $i++){
                $awardNum += mt_rand($startNum, $endNum);
            }
            if(!empty($awardNum)){
                tt_reward_to_exchange([[$resourceId, 0, $awardNum]], $exchange);
            }
        }
    }


    /**
     * [playerBuildValid 玩家当前建造状态]
     * build_status 1:可以建造 2：建造中 3：建造完成
     * @param $stadiumAreaId
     * @param $areaInfo
     * @param $buildLevel
     * @param int $isLevelModel 等级模式需要取下一等级数据，个数数据则需要取当前数据
     * @param int $limit 是否需要限制（座椅不需要限制）
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/6/6   16:06
     */
    private function playerBuildValid($stadiumAreaId, &$areaInfo, &$buildLevel, $isLevelModel=1, $limit=1){
        $areaInfo['build_status'] = 1;//可以建造
        $playerStadiumBuildInfo = $this->redis->getPlayerStadiumBuild($this->uid, $stadiumAreaId, ['start_time','end_time','level', 'status']);
        $buildLevel = (int)$playerStadiumBuildInfo['level'];
        $level = $buildLevel;
        if($isLevelModel){
            $level += 1;
        }
        $levelInfo = Static_Data::getStadiumAreaLevelInfo($areaInfo['id'], $level);
        if(!empty($playerStadiumBuildInfo['start_time'])){
            $exTime = (int)$playerStadiumBuildInfo['end_time'] - tt_time();
            $buildExTime = $exTime > 0 ? (int)$playerStadiumBuildInfo['end_time'] : 0;
            if($exTime > 0){
                $areaInfo['build_status'] = 2;//建造中
            }else{
                $areaInfo['build_status'] = 3;//已完成建造
            }
            if($playerStadiumBuildInfo['status'] == 2){//取消建造状态，需还原初始建造状态
                $buildExTime = $levelInfo['ex_time']??0;
                if($buildLevel > 0){//初始建造等级
                    $areaInfo['build_status'] = 3;
                }else{
                    $areaInfo['build_status'] = 1;
                }
            }
            $areaInfo['ex_time'] = $buildExTime;
        }
        $areaInfo['max_ex_time'] = $levelInfo['ex_time']??0;
        //前置条件
        if($limit && !empty($levelInfo) && !empty($levelInfo['area_level_id'])){
            //前置条件等级数据
            $levelLimitInfo = Static_Data::getStadiumAreaLevelById($levelInfo['area_level_id']);
            //前置条件区域
            $limitStadiumAreaInfo = Static_Data::getStadiumAreaInfo($levelLimitInfo['stadium_area_id']);
            $levelLimitInfo['areaInfo'] = $limitStadiumAreaInfo;
            //玩家前置区域的建造等级
            $playerLimitStadiumBuildInfo = $this->redis->getPlayerStadiumBuild($this->uid, $limitStadiumAreaInfo['id'], ['level']);
            $levelLimitInfo['limit_stadium_area_level'] = (int)$playerLimitStadiumBuildInfo['level'];
            //前置数据
            $areaInfo['pre_limit_info'] = $levelLimitInfo;
            $playerLimitStadiumBuildInfo = $this->redis->getPlayerStadiumBuild($this->uid, $levelLimitInfo['stadium_area_id'], ['level']);
            if($levelLimitInfo['level'] > $playerLimitStadiumBuildInfo['level']){//需前置看台开启
                $areaInfo['build_status'] = 0;
            }
        }
    }

    /**
     * [updatePlayerBuild 修改玩家球馆数据]
     * @param $stadiumAreaId
     * @param $buildLevel
     * @Author: Lvzhaoxing
     * @Time: 2023/5/11   17:56
     */
    public function updatePlayerBuild($stadiumAreaId, $buildLevel){
        $now = tt_time();
        $stadiumAreaInfo = Static_Data::getStadiumAreaInfo($stadiumAreaId);
        $type = self::STADIUM_BUILDING_FACILITIES;
        if($stadiumAreaInfo['stadium_id'] == self::STADIUM_BUILDING_RECRUIT){
            $type = self::STADIUM_BUILDING_RECRUIT;
        }
        /**
         * 看台创建后，座椅自动创建1级完成
         */
        if($stadiumAreaInfo['stadium_id'] == self::COURT) {//球场
            if($stadiumAreaInfo['type'] == 1){//看台
                //若stadiumAreaId是看台数据时则寻找对应的座椅
                $seatStadiumAreaList = $this->getStadiumArea($stadiumAreaInfo['stadium_id'], 2, $stadiumAreaInfo['floor'], $stadiumAreaInfo['position']);
                if (!empty($seatStadiumAreaList)) {
                    $seatStadiumAreaInfo = array_shift($seatStadiumAreaList);
                    if (empty($seatStadiumAreaInfo['build_level'])) {//座椅若配置的初始等级是0时，则座椅直接完成1级建造
                        $seatBuildLevel = $this->redis->getPlayerStadiumBuildIdLevelScore($this->uid, $seatStadiumAreaInfo['id']);
                        if (empty($seatBuildLevel)) {//第一次
                            $this->redis->setPlayerStadiumBuild($this->uid, $seatStadiumAreaInfo['id'], ['start_time' => $now, 'end_time' => $now, 'status' => 1, 'timer_id' => 0, 'level' => 1], $this->playerExpireTime);
                            $this->redis->setPlayerStadiumBuildIDLevelList($this->uid, $seatStadiumAreaInfo['id'], 1, $this->playerExpireTime);
                        }
                    }
                }
            }else if($stadiumAreaInfo['type'] == 2){//座椅
                //高级座椅+票价
                $unlockRow = Static_Data::getStadiumUnlockInfo($stadiumAreaInfo['id'], $buildLevel);
                if(!empty($unlockRow)){
                    $unlockBuffRow = Static_Data::getStadiumUnlockBuffInfo($unlockRow['id']);
                    //座椅找看台
                    $standStadiumAreaList = $this->getStadiumArea($stadiumAreaInfo['stadium_id'], 1, $stadiumAreaInfo['floor'], $stadiumAreaInfo['position']);
                    $standStadiumAreaRow = array_shift($standStadiumAreaList);
                    $this->redis->incrPlayerStadiumSeat($this->uid, $standStadiumAreaRow['id'], $unlockBuffRow['num']??0, 'add_gaoji_seat_num', $this->playerExpireTime);
                    $this->redis->addPlayerStadiumSeatAreaId($this->uid, 2, $standStadiumAreaRow['id'], $this->playerExpireTime);
                }
            }else if($stadiumAreaInfo['type'] == 3){//高级座椅
                //vip座椅+票价
                $unlockRow = Static_Data::getStadiumUnlockInfo($stadiumAreaInfo['id'], $buildLevel);
                if(!empty($unlockRow)){
                    $unlockBuffRow = Static_Data::getStadiumUnlockBuffInfo($unlockRow['id']);
                    //座椅找看台
                    $standStadiumAreaList = $this->getStadiumArea($stadiumAreaInfo['stadium_id'], 1, $stadiumAreaInfo['floor'], $stadiumAreaInfo['position']);
                    $standStadiumAreaRow = array_shift($standStadiumAreaList);
                    $this->redis->incrPlayerStadiumSeat($this->uid, $standStadiumAreaRow['id'], $unlockBuffRow['num']??0, 'add_vip_seat_num', $this->playerExpireTime);
                    $this->redis->addPlayerStadiumSeatAreaId($this->uid, 3, $standStadiumAreaRow['id'], $this->playerExpireTime);
                    //减去高级座椅数
                    $this->redis->incrPlayerStadiumSeat($this->uid, $standStadiumAreaRow['id'], -$unlockBuffRow['num']??0, 'add_gaoji_seat_num', $this->playerExpireTime);
                }
            }


        }
        //结束建造时间
        $playerStadiumBuildInfo = $this->redis->getPlayerStadiumBuild($this->uid, $stadiumAreaId, ['start_time']);
        $field = ['end_time'=>$now, 'status'=>1, 'timer_id'=>0];
        if(empty($playerStadiumBuildInfo['start_time'])){//首次
            $field['start_time'] = $now;
            $field['status'] = 0;
        }
        $this->redis->setPlayerStadiumBuild($this->uid, $stadiumAreaId, $field, $this->playerExpireTime);
        //等级+1
        $this->redis->incrPlayerStadiumBuild($this->uid, $stadiumAreaId, 'level');
        //类型（招募类/建设类）只能同时各有2个建造队列
        $this->redis->setPlayerStadiumBuildIDList($this->uid, $type, $stadiumAreaId, $now, $this->playerExpireTime);
        //玩家建造集合
        $this->redis->setPlayerStadiumBuildIDLevelList($this->uid, $stadiumAreaId, $buildLevel, $this->playerExpireTime);
        //升级解锁功能
        $this->unlockLevelNum($stadiumAreaId, $buildLevel);
        //部分设施增加球迷基数
        $stadiumAreaList = Static_Data::getStadiumAreaList(self::FACILITIES);
        $stadiumAreaIds = array_column($stadiumAreaList, 'id');
        if(in_array($stadiumAreaId, $stadiumAreaIds) && $stadiumAreaInfo['type'] == 1 && $buildLevel==1){//大屏增加球迷基数
            $params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STADIUM_REV_BUILDING, true);
            if(!empty($params['screen'][$stadiumAreaId])){
                $this->redis->incrPlayerStadium($this->uid, (int)$params['screen'][$stadiumAreaId], 'seat_num');
            }
        }
        //活动
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_STADIUM_LEVEL_REFER => 1,
            Constant_Param::ACTIVITY_NO_STADIUM_LEVEL_REFER => 1,
        ], $this->uid, $now, [
            Constant_Param::ACTIVITY_STADIUM_LEVEL_REFER => [$stadiumAreaId, $buildLevel],
            Constant_Param::ACTIVITY_NO_STADIUM_LEVEL_REFER => $buildLevel,
        ]);
    }

    /**
     * [unlockLevelNum 解锁占位格子数]
     * @param $areaId
     * @param $level
     * @Author: Lvzhaoxing
     * @Time: 2024/8/5   11:39
     */
    public function unlockLevelNum($areaId, $level){
        $unlockRow = Static_Data::getStadiumUnlockInfo($areaId, $level);
        if(empty($unlockRow)){//未配置
            return false;
        }
        //不同区域解锁不一样
        $areaRow = Static_Data::getStadiumAreaInfo($areaId);
        switch ($areaRow['stadium_id']){
            case self::COURT:
            case self::FACILITIES:
            case self::RESTAURANT:
            case self::SHOP:
            case self::COURTSHIP://以上暂无功能
                break;
            case self::WORKING://工作人员
                if($areaRow['type'] == self::RECRUIT_PEOPLE_TYPE[0]){//经理
                    $this->redis->incrPlayerStadium($this->uid, 1, 'unlock_manage_num');
                }else if($areaRow['type'] == self::RECRUIT_PEOPLE_TYPE[1]){//啦啦队
                    $this->redis->incrPlayerStadium($this->uid, 1, 'unlock_cheerleading_num');
                }
                break;
        }
        return true;
    }

    /**
     * [getStadiumArea 获取建造区域信息]
     * @param $stadiumId
     * @param int $type tag标签
     * @return array|array[]|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/5/22   11:13
     */
    public function getStadiumArea($stadiumId, $type=0, $floor=0, $positon=0){
        $stadiumAreaList = Static_Data::getStadiumAreaList($stadiumId);
        foreach ($stadiumAreaList as $key => $stadiumArea){
            if(!empty($type) && $type != $stadiumArea['type']){
                unset($stadiumAreaList[$key]);
            }
            if(!empty($floor) && $floor != $stadiumArea['floor']){
                unset($stadiumAreaList[$key]);
            }
            if(!empty($positon) && $positon != $stadiumArea['position']){
                unset($stadiumAreaList[$key]);
            }
        }
        return array_values($stadiumAreaList);
    }

    /**
     * [getBuildNum 建造个数]
     * @param $type
     * @return int
     * @Author: Lvzhaoxing
     * @Time: 2023/5/17   11:36
     */
    private function getBuildNum($stadiumId, $type=0){
        $now = tt_time();
        //获取ID集合
        $stadiumAreaList = Static_Data::getStadiumAreaList($stadiumId);
        $areaIds = [];
        foreach ($stadiumAreaList as $row){
            if($row['type'] != $type){
                continue;
            }
            $areaIds[] = $row['id'];
        }

        //当前信息
        $type = self::STADIUM_BUILDING_FACILITIES;
        if($stadiumId == self::STADIUM_BUILDING_RECRUIT){
            $type = self::STADIUM_BUILDING_RECRUIT;
        }
        $playerStadiumIds = $this->redis->getPlayerStadiumBuildIDList($this->uid, $type);
        $playerStadiumAreaIds = array_keys($playerStadiumIds);
        $playerStadiumBuildList = $this->redis->getPlayerStadiumBuildList($this->uid, $playerStadiumAreaIds, ['status', 'end_time']);
        $buildingIds = [];
        foreach ($playerStadiumBuildList as $key=> $playerBuildInfo){
            if($playerBuildInfo['end_time'] <= $now && $playerBuildInfo['status'] != 2){//2取消建造
                $buildingIds[] = $playerStadiumAreaIds[$key];
            }
        }
        $buildNum = count(array_intersect($areaIds, $buildingIds));
        return $buildNum;
    }

    /**
     * [getPeopleNum 计算实际上座人数]
     * @param int $num 每场比赛累计的人数
     * @param int $buildCount 建造中的看台是否计算容纳人数 0不计算
     * @param int $seatRate 上座率
     * @return int[]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/9/14   15:39
     */
    private function getPeopleNum($num=0, $buildCount=1, $seatRate=0){
        //加成(有效期的)
        $validPlayerBuffList = $this->getValidPlayerBuffList([
            self::STADIUM_BUFF_TYPE['fan_base'],
            self::STADIUM_BUFF_TYPE['seat_rate'],
            self::STADIUM_BUFF_TYPE['price']
        ]);
        //增加临时球迷人数
        $tmpFanNum = 0;
        if(!empty($validPlayerBuffList[self::STADIUM_BUFF_TYPE['fan_base']])){
            foreach ($validPlayerBuffList[self::STADIUM_BUFF_TYPE['fan_base']] as $playerBuffRow){
                $tmpFanNum += $playerBuffRow[0];
            }
        }
        //增加临时上座率
        if(!empty($validPlayerBuffList[self::STADIUM_BUFF_TYPE['seat_rate']])){
            foreach ($validPlayerBuffList[self::STADIUM_BUFF_TYPE['seat_rate']] as $playerBuffRow){
                $seatRate += $playerBuffRow[0];
            }
        }
        //增加临时票价
        $tmpPrice = 0;
        if(!empty($validPlayerBuffList[self::STADIUM_BUFF_TYPE['price']])){
            foreach ($validPlayerBuffList[self::STADIUM_BUFF_TYPE['price']] as $playerBuffRow){
                $tmpPrice += $playerBuffRow[0];
            }
        }
        $now = tt_time();
        $response = [
            'capacity_num' => 0,//容纳人数
            'real_seat_num' => 0,//总实际上座人数（观众）,必须有seatRate才能计算
            'gaoji_seat_num' => 0,//高座椅人数
            'vip_seat_num' => 0,//vip座椅人数
            'gaoji_seat_price' => 0,//高级座椅票价
            'vip_seat_price' => 0,//vip座椅票价
            'fan_num' => 0,//球迷人数
            'price' => 0,//总票价（不含座椅票价）
            'sum_weight' =>0,//权重(看台)
            'base_num' => 0,//球迷基数
            'avg_price' => 0,//均价
        ];
        //这里的seat_num实际是增量球迷基数，每场比赛后都会变
        $playerStadiumInfo = $this->redis->getPlayerStadium($this->uid, ['seat_num', 'add_base_num', 'add_price']);
        $playerSeasonLevel = M('User_Season')->getLevel($this->uid);
        $stadiumSeasonRow = Static_Data::getStadiumSeason($playerSeasonLevel);
        //球迷基数=基数+原始比赛增量(可负)+自身的+临时球迷基数
        $baseNum = $stadiumSeasonRow['base_num']+(int)$playerStadiumInfo['add_base_num']+(int)$playerStadiumInfo['seat_num']+$tmpFanNum;
        //$baseNum最终可能为负数，需要保护
        $num += $baseNum;
        //球迷人数=比赛新增的+比赛原始的+商店增量
        $fanNum = $num;
        if($fanNum < self::FAN_NUM_MIN){//保护
            $fanNum = self::FAN_NUM_MIN;
        }
        if($fanNum > self::FAN_NUM_MAX){
            $fanNum = self::FAN_NUM_MAX;
        }
        if($baseNum < self::FAN_NUM_MIN){//保护
            $baseNum = self::FAN_NUM_MIN;
        }
        if($baseNum > self::FAN_NUM_MAX){
            $baseNum = self::FAN_NUM_MAX;
        }
        if($baseNum > $fanNum){
            $baseNum = $fanNum;
        }
        $response['base_num'] = $baseNum;//保证大于0
        $response['fan_num'] = $fanNum;//保证大于0
        //上座率
        $params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STADIUM_REV_BUILDING, true);
        if(isset($params['seat_incr_rate']) && !empty($params['seat_incr_rate'])){//增量上座率
            $rand = mt_rand(-$params['seat_incr_rate']*100, $params['seat_incr_rate']*100)/100;
            $seatRate += $rand;
        }
        if($seatRate > 100){//保护
            $seatRate = 100;
        }
        if(!empty($seatRate) && $seatRate>0){//上座率
            $fanNum = intval($fanNum*$seatRate/100);
        }

        $basePrice = $stadiumSeasonRow['price'];//基础票价

        //基础票价+额外票价+临时票价（注意，这里不含座椅票价）
        $response['price'] = $basePrice+(int)$playerStadiumInfo['add_price']+$tmpPrice;

        /**
         * 看台上座人数分区域计算
         * 所有已建造的看台的总容纳人数，如果容纳人数>上座人数时，根据权重计算。如果容纳人数小于等于上座人数时属于满员情况则直接用容纳人数计算
         */
        //获取看台列表
        $standStadiumAreaList = $this->getStadiumArea(self::COURT, 1);
        $standStadiumAreaIds = array_column($standStadiumAreaList, 'id');
        $playerStadiumBuildLevelList = $this->redis->getPlayerStadiumBuildIDLevelList($this->uid);
        $weight = [];
        foreach ($playerStadiumBuildLevelList as $stadiumAreaId => $level){
            $levelInfo = Static_Data::getStadiumAreaLevelInfo($stadiumAreaId, $level);
            if(empty($levelInfo)){
                continue;
            }
            if(in_array($stadiumAreaId, $standStadiumAreaIds)){//看台权重
                $weight[$stadiumAreaId] = $levelInfo['weight'];
            }
        }
        $realSeatNum = 0;//实际上座人数
        $gaojiSeatNum = 0;//高级座椅数量
        $vipSeatNum = 0;//vip座椅数量
        //获取高级座椅数量
        $gaojiAreaIds = $this->redis->getPlayerStadiumSeatAreaIds($this->uid, 2);
        $playerStadiumSeatList = $this->redis->pipeGetPlayerStadiumSeat($this->uid, $gaojiAreaIds, ['add_gaoji_seat_num']);
        foreach ($playerStadiumSeatList as $playerStadiumSeatInfo){
            $gaojiSeatNum += (int)$playerStadiumSeatInfo['add_gaoji_seat_num'];
        }
        //获取vip座椅数量
        $vipAreaIds = $this->redis->getPlayerStadiumSeatAreaIds($this->uid, 3);
        $playerStadiumSeatList = $this->redis->pipeGetPlayerStadiumSeat($this->uid,$vipAreaIds, ['add_vip_seat_num']);
        foreach ($playerStadiumSeatList as $playerStadiumSeatInfo){
            $vipSeatNum += (int)$playerStadiumSeatInfo['add_vip_seat_num'];
        }

        $sumWeight = array_sum($weight);//建造的看台总权重
        $capacityNum = 0;
        //玩家建造列表ID
        $playerStandStadiumInfo = [];
        $playerStadiumBuildLevelList = $this->redis->getPlayerStadiumBuildIDLevelList($this->uid);
        foreach ($playerStadiumBuildLevelList as $stadiumAreaId => $buildLevel){
            if(array_key_exists($stadiumAreaId, $weight)){//看台
                $playerStandStadiumInfo[] = ['area_id'=>$stadiumAreaId, 'build_level'=>$buildLevel];
            }
        }
        $playerStandStadiumAreaIds = array_column($playerStandStadiumInfo, 'area_id');
        $playerBuildList = $this->redis->getPlayerStadiumBuildList($this->uid, $playerStandStadiumAreaIds, ['level','end_time']);
        foreach ($playerBuildList as $key=>$buildInfo){
            $areaId = $playerStandStadiumAreaIds[$key];
            //获取看台数据
            $standInfo = Static_Data::getStadiumAreaLevelInfo($areaId, (int)$buildInfo['level']);
            if(empty($standInfo)){
                continue;
            }

            if(!$buildCount && $now < (int)$buildInfo['end_time']){//未完成建造:看台在升级时，不加人数(3升4时，4级以前的都不算)
                $sumWeight -= $standInfo['weight'];//剔除建造中的权重
            }
        }

        foreach ($playerBuildList as $key=>$buildInfo){
            $areaId = $playerStandStadiumAreaIds[$key];
            //获取看台数据
            $standInfo = Static_Data::getStadiumAreaLevelInfo($areaId, (int)$buildInfo['level']);
            if(empty($standInfo)){
                continue;
            }
            //剔除建造中的
            if(!$buildCount && $now < (int)$buildInfo['end_time']){//未完成建造:看台在升级时，整个看台不加人数(3升4时，4级以前的都不算)
                continue;
            }
            $seatNum = intval($fanNum*($weight[$areaId]/$sumWeight));
            if($seatNum > $standInfo['capacity_num']){//按权重计算后，当前看台上座人数>容纳人数时，按容纳人数计算
                $seatNum = $standInfo['capacity_num'];
            }
            $realSeatNum += $seatNum;
            $capacityNum += $standInfo['capacity_num'];
        }
        if($realSeatNum>=$baseNum){
            $realSeatNum = $baseNum;
        }
        //高级地板价格
        $params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STADIUM_BUY_RATE, true);
        $gaojiSeatPrice = $params['seat_price'][0]??5;
        $vipSeatPrice = $params['seat_price'][1]??0;
        $response['sum_weight'] = $sumWeight;
        $response['gaoji_seat_num'] = $gaojiSeatNum;//总的，只是座椅数量，上座人数可能较少
        $response['vip_seat_num'] = $vipSeatNum;//总的
        $response['gaoji_seat_price'] = $gaojiSeatPrice;//总的
        $response['vip_seat_price'] = $vipSeatPrice;//总的
        $response['real_seat_num'] = $realSeatNum;
        $response['capacity_num'] = $capacityNum;
        if($capacityNum){
            $avg = ($response['price']*($capacityNum-$gaojiSeatNum-$vipSeatNum)+($response['price']+$gaojiSeatPrice)*$gaojiSeatNum+($response['price']+$vipSeatPrice)*$vipSeatNum)/$capacityNum;
            $response['avg_price'] = (float)number_format($avg, 1, '.', '');
        }
        return $response;
    }


    /**
     * [stadiumRevenue 营收计算]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/22   19:51
     */
    private function stadiumRevenue($period, $people){
        $now = tt_time();
        //特权
        $playerInfo = M('User_Player')->getPlayerInfo(['vip']);
        $vipPrivilegeInfo = Static_Data::getVipPrivilegeInfo(Model_User_VipPrivilege::VIP_TYPE_STADIUM);
        $rate = $vipPrivilegeInfo['vip'.(int)$playerInfo['vip']];//百分比2

        $putongSetNum = 0;
        if($people['vip_seat_num'] >= $people['real_seat_num']){//优先算vip座椅
            $people['vip_seat_num'] = $people['real_seat_num'];
        }else if($people['gaoji_seat_num'] >= $people['real_seat_num']){//次级优先算高级座椅
            $people['gaoji_seat_num'] = $people['real_seat_num'];
        }else if(($people['gaoji_seat_num']+$people['vip_seat_num']) >= $people['real_seat_num']){//高级+vip大于上座人数，则优先给vip
            $people['gaoji_seat_num'] = $people['real_seat_num']-$people['vip_seat_num'];
        }else{
            //普通座椅数量
            $putongSetNum = $people['real_seat_num']-$people['gaoji_seat_num']-$people['vip_seat_num'];
        }
        //高级座椅
        $gaojiSeatNum = $people['gaoji_seat_num'];
        //vip座椅
        $vipSeatNum = $people['vip_seat_num'];
        $admission = ($people['price']*$putongSetNum)+(($people['gaoji_seat_price']+$people['price'])*$gaojiSeatNum)+(($people['vip_seat_price']+$people['price'])*$vipSeatNum);
        //门票
        $vipRevenue = 0;//vip额外营收，只为显示
        if(!empty($rate)){//策划说只给门票加成
            $vipRevenue = ($admission*$rate/100);
            $admission = $admission+$vipRevenue;
        }
        $admission = intval($admission);

        //广告(招商在签约时已给)
        $courtshipRevenue = 0;
        //转播加成
        $playerStadiumInfo = $this->redis->getPlayerStadium($this->uid, ['add_tv_price_rate','add_tv_price_rate_tack_time']);
        //加成(有效期的)
        $validPlayerBuffList = $this->getValidPlayerBuffList([
            self::STADIUM_BUFF_TYPE['tv_rate']
        ]);
        $tvRate = 0;
        if(!empty($validPlayerBuffList[self::STADIUM_BUFF_TYPE['tv_rate']])){
            foreach ($validPlayerBuffList[self::STADIUM_BUFF_TYPE['tv_rate']] as $playerBuffRow){
                $tvRate += $playerBuffRow[0];
            }
        }
        $tvRevenue = 0;
        $stadiumRevenue = $admission;
        //获取转播机位的签约有效期内的广告
        $areaList = Static_Data::getStadiumAreaList(self::COURTSHIP);
        $areaAdIds = [];
        foreach ($areaList as $areaRow){
            if($areaRow['type']==2){
                $playerSignAdInfo = $this->redis->getPlayerSigningAdValidTimeList($this->uid, $areaRow['id'], 0, 1);
                if(!empty($playerSignAdInfo) && array_values($playerSignAdInfo)[0]>$now){
                    $areaAdIds[] = [$areaRow['id'], array_keys($playerSignAdInfo)[0]];
                }
            }
        }
        if(!empty($areaAdIds)){
            $settleAreaAdIds = [];
            $playerSigningList = $this->redis->pipePlayerSigningList($this->uid, $areaAdIds, ['period']);
            foreach ($playerSigningList as $idx=> $playerSignPeriod){
                if(!empty($playerSignPeriod['period'])){
                    $settleAreaAdIds[] = [$playerSignPeriod['period'], $areaAdIds[$idx][0], $areaAdIds[$idx][1]];
                }
            }
            if(!empty($settleAreaAdIds)){
                $racePriceList = $this->redis->pipePlayerAdvertiserList($this->uid, $settleAreaAdIds, ['race_price', 'create_time']);
                foreach ($racePriceList as $idx => $racePriceInfo){
                    if(!empty($racePriceInfo['race_price'])){//转播
                        if((int)$racePriceInfo['create_time'] >= $playerStadiumInfo['add_tv_price_rate_tack_time']){
                            $tvRate += $playerStadiumInfo['add_tv_price_rate'];
                        }
                        $tvRevenue += (int)$racePriceInfo['race_price'] + intval($racePriceInfo['race_price']*$tvRate/100);;
                    }
                }
            }
        }
        if($admission <= 0){
            $admission = 0;
        }
        //门票日收益
        $this->redis->incrPlayerStadiumRevenue($this->uid, date('Ymd', $now), 'ticket_revenue', $admission, $this->playerExpireTime);
        //赛季总收入
        $this->redis->incrPlayerStadiumSeasonRevenue($this->uid, $period, 'revenue', $admission+$tvRevenue, $this->playerExpireTime);
        //招商日营收
        $this->redis->incrPlayerStadiumRevenue($this->uid, date('Ymd', $now), 'courtship_revenue', $tvRevenue, $this->playerExpireTime);
        //当前收益
        $seasonRevenue = $stadiumRevenue+$courtshipRevenue+$tvRevenue;
        if($seasonRevenue <= 0){
            $seasonRevenue = 0;
        }
        //榜单收益
        if(!empty($seasonRevenue)){
            $this->redis->addPlayerStadiumRevenueList($this->serverId, tt_monday_date_format(), $this->uid, $seasonRevenue);
        }
        $exchange = [];
        tt_reward_to_exchange([[Constant_Param::RESOURCE_TYPE_ADMISSION,0,$seasonRevenue]], $exchange);
        M('User_Player')->exchange($exchange, 1);

        return ['revenue'=>$seasonRevenue, 'vip_revenue'=>$vipRevenue, 'tv_revenue'=>$tvRevenue,'people'=>$people];
    }


    /**
     * [getPlayerSigningInfo 获取当前有效的签约记录]
     * 签约记录中的金额已经是加成后的金额
     * TV中的转播金额签约时不需要给，比赛的时候另算
     * @param $stadiumAreaId
     * @return array|mixed
     * @Author: Lvzhaoxing
     * @Time: 2023/6/2   11:06
     */
    private function getPlayerSigningInfo($areaId){
        $now = tt_time();
        $joinInfo = M('User_Season')->getMyPeriod();
        if (!($joinInfo['period'] && !$joinInfo['is_over'])) {
            $joinInfo['period'] = tt_monday_date_format();
        }
        $result = [
            'current' => [],
            'next' => [],
        ];
        //获取广告位的广告有效期
        $playerSigningAdValidTimeList = $this->redis->getPlayerSigningAdValidTimeList($this->uid, $areaId, 0, 1);
        if(empty($playerSigningAdValidTimeList)){//没有广告
            return $result;
        }
        $areaAdIds = [];
        foreach ($playerSigningAdValidTimeList as $adId => $exTime){
            $areaAdIds[] = [$areaId, $adId];
        }
        $areaRow = Static_Data::getStadiumAreaInfo($areaId);
        //加成(有效期的)
        $validPlayerBuffList = $this->getValidPlayerBuffList([
            self::STADIUM_BUFF_TYPE['ad_rate'],
            self::STADIUM_BUFF_TYPE['tv_rate']
        ], strtotime($joinInfo['period']));
        //加成
        $playerStadiumInfo = $this->redis->getPlayerStadium($this->uid, ['add_ad_price_rate','add_ad_price_rate_tack_time','add_tv_price_rate', 'add_tv_price_rate_tack_time']);
        $playerSigningList = $this->redis->pipePlayerSigningList($this->uid, $areaAdIds, ['period','signing_time','signing_end_time','revenue_season_num','down_payment_price']);
        foreach ($playerSigningList as $key=> $playerSigningInfo){
            if(!empty($playerSigningInfo['signing_time'])){
                $adId = $areaAdIds[$key][1];
                //当前有效的
                if($now >= (int)$playerSigningInfo['signing_time'] && $now < (int)$playerSigningInfo['signing_end_time']){
                    //广告
                    $advertiserInfo = Static_Data::getStadiumAdvertiserInfo($adId);
                    $result['current'] += $advertiserInfo;
                    //获取广告商
                    $playerAdvertiserInfo = $this->redis->getPlayerAdvertiserInfo($this->uid, $areaId, $playerSigningInfo['period'], $adId, ['price','season_num','race_price', 'create_time']);
                    $rate = 0;
                    if(!empty($validPlayerBuffList[$areaRow['type']])){
                        foreach ($validPlayerBuffList[$areaRow['type']] as $playerBuffRow){
                            $rate += $playerBuffRow[0];
                        }
                    }
                    if($areaRow['type'] == 1){//广告
                        if((int)$playerAdvertiserInfo['create_time'] > (int)$playerStadiumInfo['add_ad_price_rate_tack_time']){
                            $rate += (int)$playerStadiumInfo['add_ad_price_rate'];
                        }
                    }else if($areaRow['type'] == 2){//招商
                        if((int)$playerAdvertiserInfo['create_time'] > (int)$playerStadiumInfo['add_tv_price_rate_tack_time']){
                            $rate += (int)$playerStadiumInfo['add_tv_price_rate'];
                            //招商才有race_price值
                            $playerAdvertiserInfo['race_price'] = intval($playerAdvertiserInfo['race_price'] + ($playerAdvertiserInfo['race_price'] * $rate)/100);
                        }
                    }
                    $playerAdvertiserInfo['price'] = intval($playerAdvertiserInfo['price'] + ($playerAdvertiserInfo['price']*$rate)/100);//原始价格+加成价格
                    $result['current'] += $playerAdvertiserInfo;
                    $result['current']['signing_time'] = $playerSigningInfo['signing_time'];
                    $result['current']['signing_end_time'] = $playerSigningInfo['signing_end_time'];
                    $result['current']['down_payment_price'] = (int)$playerSigningInfo['down_payment_price'];
                    $result['current']['advertiser_id'] = $adId;
                    $result['current']['leave_season_num'] = $playerAdvertiserInfo['season_num'] - (int)$playerSigningInfo['revenue_season_num'];
                    $result['current']['race_price'] = (int)$playerAdvertiserInfo['race_price']??0;
                }else if((int)$playerSigningInfo['signing_time'] > $now){//下一个未生效的
                    //广告
                    $advertiserInfo = Static_Data::getStadiumAdvertiserInfo($adId);
                    $result['next'] += $advertiserInfo;
                    //获取广告商
                    $playerAdvertiserInfo = $this->redis->getPlayerAdvertiserInfo($this->uid, $areaId, $playerSigningInfo['period'], $adId, ['price','season_num','race_price', 'create_time']);
                    $rate = 0;
                    if(!empty($validPlayerBuffList[$areaRow['type']])){
                        foreach ($validPlayerBuffList[$areaRow['type']] as $playerBuffRow){
                            $rate += $playerBuffRow[0];
                        }
                    }
                    if($areaRow['type'] == 1){//广告
                        if((int)$playerAdvertiserInfo['create_time'] > (int)$playerStadiumInfo['add_ad_price_rate_tack_time']){
                            $rate += (int)$playerStadiumInfo['add_ad_price_rate'];
                        }
                    }else if($areaRow['type'] == 2){//招商
                        if((int)$playerAdvertiserInfo['create_time'] > (int)$playerStadiumInfo['add_tv_price_rate_tack_time']){
                            $rate += (int)$playerStadiumInfo['add_tv_price_rate'];
                            //招商才有race_price值
                            $playerAdvertiserInfo['race_price'] = intval($playerAdvertiserInfo['race_price'] + ($playerAdvertiserInfo['race_price'] * $rate)/100);
                        }
                    }
                    $playerAdvertiserInfo['price'] = intval($playerAdvertiserInfo['price'] + ($playerAdvertiserInfo['price']*$rate)/100);//原始价格+加成价格
                    $result['next'] += $playerAdvertiserInfo;
                    $result['next']['signing_time'] = $playerSigningInfo['signing_time'];
                    $result['next']['signing_end_time'] = $playerSigningInfo['signing_end_time'];
                    $result['next']['down_payment_price'] = (int)$playerSigningInfo['down_payment_price'];
                    $result['next']['advertiser_id'] = $adId;
                    $result['next']['leave_season_num'] = $playerAdvertiserInfo['season_num'] - (int)$playerSigningInfo['revenue_season_num'];;
                    $result['next']['race_price'] = (int)$playerAdvertiserInfo['race_price']??0;
                }
            }
        }

        return $result;
    }

    /**
     * [getMatchInfo 获取比赛信息]
     * @param $matchId
     * @return mixed
     * @Author: Lvzhaoxing
     * @Time: 2023/9/14   20:00
     */
    public function getMatchInfo($matchId){
        $matchInfo = Redis('Match')->getMatchInfo($matchId);
        if(!empty($matchInfo)){
            if(!empty($matchInfo['host_player_id']) && $matchInfo['host_player_id'] == $this->uid){//我的主场，有收入
                $matchInfo['revenue'] = $matchInfo['stadium_host_revenue']??$matchInfo['revenue']??0;
                if(isset($matchInfo['stadium_vip_revenue'])){//TODO::下个版本去掉判定
                    $matchInfo['stadium_vip_revenue'] = $matchInfo['stadium_vip_revenue']??0;
                }
                $matchInfo['stadium_price'] = $matchInfo['stadium_host_price']??$matchInfo['stadium_price']??0;
                $matchInfo['stadium_avg_price'] = $matchInfo['stadium_avg_price']??0;
                $matchInfo['stadium_gaoji_seat_num'] = $matchInfo['stadium_gaoji_seat_num']??0;
                $matchInfo['stadium_gaoji_price'] = $matchInfo['stadium_gaoji_price']??0;
                $matchInfo['stadium_vip_seat_num'] = $matchInfo['stadium_vip_seat_num']??0;
                $matchInfo['stadium_vip_price'] = $matchInfo['stadium_vip_price']??0;
                $matchInfo['stadium_seat_num'] = $matchInfo['stadium_host_seat_num']??$matchInfo['stadium_seat_num']??0;
                $matchInfo['stadium_capacity_num'] = $matchInfo['stadium_host_capacity_num']??$matchInfo['stadium_capacity_num']??0;
                $matchInfo['stadium_base_num'] = $matchInfo['stadium_host_base_num']??$matchInfo['stadium_base_num']??0;
                $matchInfo['stadium_race_add_num'] = $matchInfo['stadium_host_race_add_num']??$matchInfo['stadium_race_add_num']??0;
                $matchInfo['stadium_host_tv_price'] = $matchInfo['stadium_host_tv_price']??0;
            }
        }
        return $matchInfo;
    }

    /**
     * [getPeriodMatchInfo 获取日比赛信息]
     * @param $period
     * @param $isShowMyHost =1只返回主场比赛
     * @Author: Lvzhaoxing
     * @Time: 2023/10/17   16:46
     */
    public function getPeriodMatchInfo($date, $isShowMyHost=1){
        $matchIds = $this->redis->getPlayerStadiumRacePeriodList($this->uid, $date);
        if(empty($matchIds)){
            return [];
        }
        $matchList = Redis('Match')->getMatchList($matchIds, [
            'subtype',
            'season_id',
            'host_id',
            'host_player_id',
            'guest_id',
            'guest_player_id',
            'host_score',
            'guest_score',
            'host_ability',
            'guest_ability',
            'status',
            'start_time',
            'is_host_win',
            'revenue',
            'stadium_price',
            'stadium_avg_price',
            'stadium_seat_num',
            'stadium_capacity_num',
            'stadium_host_base_num',
            'stadium_host_race_add_num',
            'stadium_guess_base_num',
            'stadium_guess_race_add_num',
            'stadium_host_tv_price',
            'stadium_gaoji_seat_num',
            'stadium_gaoji_price',
            'stadium_vip_seat_num',
            'stadium_vip_price',
        ]);

        //获取npc信息
        $seasonTeamIds = array_column($matchList, 'guest_id');
        $seasonTeamList = Redis('Season')->getSeasonTeamInfoList($seasonTeamIds, ['level', 'team_id', 'npc_id', 'season_id']);
        $teamList = $npcTeamList = [];
        foreach ($seasonTeamList as $idx=> $seasonTeamInfo){
            if ($matchList[$idx]['subtype'] == Model_User_Season::SUB_STAGE_TYPE_4) {
                $npcTeamList[$matchList[$idx]['host_id']] = M('User_Fight')->showCustomInfo($matchList[$idx]['host_id'], ['ability' => $matchList[$idx]['host_ability']]);
                $npcTeamList[$matchList[$idx]['guest_id']] = M('User_Fight')->showCustomInfo($matchList[$idx]['guest_id'], ['ability' => $matchList[$idx]['guest_ability']]);
            } else {
                $seasonInfo = Redis('Season')->getSeasonInfo($seasonTeamInfo['season_id'], ['type', 'type_id', 'sub_type_id']);
                $deadlineNpcTmpId = 0;
                if($seasonInfo['type'] == Model_User_Season::SEASON_TYPE_DEADLINE){
                    $staticDeadlineSeason = Static_Data::getDeadLineSeasonInfo($seasonInfo['type_id']);
                    $deadlineNpcTmpId = $staticDeadlineSeason['npc_template_id'];
                }
                $seasonTeamLevelId = $seasonInfo['type'] == Model_User_Season::SEASON_TYPE_DEADLINE?$deadlineNpcTmpId:$seasonTeamInfo['level'];
                $teamList[$seasonTeamIds[$idx]] = M('User_Season')->showTeamInfo($seasonInfo['type'], $seasonTeamLevelId, $seasonTeamInfo['team_id'], $seasonTeamInfo['npc_id']);
            }
        }

        $guestPlayerIds = array_column($matchList, 'guest_player_id');
        $hostPlayerIds = array_column($matchList, 'host_player_id');
        $playerIds = array_values(array_filter(array_unique(array_merge($guestPlayerIds, $hostPlayerIds))));
        $playerList = M('User_Season')->showPlayerInfoList($playerIds);//真实玩家
        $myMatchInfo = $playerList[array_keys($playerIds, $this->uid)[0]];
        $myHostList = [];
        foreach ($matchList as $key=> &$matchInfo) {
            //排除没有完赛的比赛
            if ($matchInfo['status'] < 3) {
                continue;
            }

            if ($matchInfo['subtype'] == Model_User_Season::SUB_STAGE_TYPE_4) {
                //玩家冠名的全明星
                $matchInfo['stadium_base_num'] = $matchInfo['stadium_host_base_num']??$matchInfo['stadium_base_num'];
                $matchInfo['stadium_race_add_num'] = $matchInfo['stadium_host_race_add_num']??$matchInfo['stadium_race_add_num'];
                $matchInfo['host_player'] = $npcTeamList[$matchInfo['host_id']];
                $matchInfo['guest_player'] = $npcTeamList[$matchInfo['guest_id']];
                $myHostList[] = $matchInfo;
            } else {
                if ($matchInfo['host_player_id'] == $this->uid) {//我的主场
                    $matchInfo['stadium_base_num'] = $matchInfo['stadium_host_base_num'] ?? $matchInfo['stadium_base_num'];
                    $matchInfo['stadium_race_add_num'] = $matchInfo['stadium_host_race_add_num'] ?? $matchInfo['stadium_race_add_num'];
                    $idx = array_keys($playerIds, $this->uid)[0];
                    $hostPlayer = $playerList[$idx];
                    $matchInfo['host_player'] = $hostPlayer;
                    if (empty($matchInfo['guest_player_id'])) {//客场npc
                        $guestPlayer = $teamList[$matchInfo['guest_id']];
                    } else {//客场玩家
                        $idx = array_keys($playerIds, $matchInfo['guest_player_id'])[0];
                        $guestPlayer = $playerList[$idx];
                    }
                    $matchInfo['guest_player'] = $guestPlayer;

                    $myHostList[] = $matchInfo;
                } else {//我的客场
                    $matchInfo['stadium_base_num'] = $matchInfo['stadium_guess_base_num'] ?? $matchInfo['stadium_base_num'];
                    $matchInfo['stadium_race_add_num'] = $matchInfo['stadium_guess_race_add_num'] ?? $matchInfo['stadium_race_add_num'];
                    $idx = array_keys($playerIds, $matchInfo['guest_player_id'])[0];
                    $guestPlayer = $playerList[$idx];
                    $matchInfo['guest_player'] = $guestPlayer;
                    if (empty($matchInfo['host_player_id'])) {//主场npc
                        $hostPlayer = $teamList[$matchInfo['guest_id']];
                    } else {//主场玩家
                        $idx = array_keys($playerIds, $matchInfo['host_player_id'])[0];
                        $hostPlayer = $playerList[$idx];
                    }
                    $matchInfo['host_player'] = $hostPlayer;
                }
            }

        }
        $lastMatchInfo = end($matchList);
        $stadiumTodayBaseNum = $lastMatchInfo['stadium_base_num']+$lastMatchInfo['stadium_race_add_num'];
        if($isShowMyHost){
            $matchList = $myHostList;
        }
        return ['my_match_info'=>$myMatchInfo,'match_list'=>$matchList, 'stadium_today_base_num'=>$stadiumTodayBaseNum];
    }

    /**
     * [getStadiumOpenStatus 当前球馆开启状态]
     * @Author: Lvzhaoxing
     * @Time: 2023/9/15   10:11
     */
    public function getStadiumOpenStatus(){
        //开启球馆
        $stadiumRow = Static_Data::getFunctionInfo(Model_User_Function::SWITCH_STADIUM);
        $switchOpenLevel = !empty($stadiumRow) && !empty($stadiumRow['state']) && $stadiumRow['type_param'] ? $stadiumRow['type_param'] : 0;
        if(empty($switchOpenLevel)){
            return 0;
        }
        $playerStageInfo = Redis('Stage')->getPlayerStageInfo($this->uid, ['last_stage_id']);
        if($switchOpenLevel > (int)$playerStageInfo['last_stage_id']){
            return 0;
        }
        return 1;
    }

    /**
     * [areaValid 区域限制]
     * @param $areaInfo
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/9/15   11:45
     */
    private function areaValid($areaInfo){
        //玩家等级
        $player = Redis('Player')->getPlayerById($this->uid, ['level', 'vip']);
        if($areaInfo['limit_level'] > (int)$player['level']){//未解锁
            E(Constant_Status::STADIUM_BUILD_PLAYER_LEVEL_LIMIT);
        }
        //玩家vip
        if($areaInfo['vip_level'] > (int)$player['vip']){
            E(Constant_Status::CP_CARD_VIP_REWARD_LEVEL_NOT_ENOUGH);
        }
        //玩家段位
        $playerMaxSeason = M('User_Season')->getLevel($this->uid, 'max_level');
        if($areaInfo['season_level'] > $playerMaxSeason){
            E(Constant_Status::STADIUM_SEASON_LIMIT);
        }
    }

    /**
     * [areaLevelValid 区域等级限制]
     * @param $areaLevelInfo
     * @Author: Lvzhaoxing
     * @Time: 2023/11/20   16:46
     */
    private function areaLevelValid($areaLevelInfo){
        $now = tt_time();
        $player = Redis('Player')->getPlayerById($this->uid, ['level', 'vip']);
        $playerBuildInfo = $this->redis->getPlayerStadiumBuild($this->uid, $areaLevelInfo['stadium_area_id'], ['level', 'start_time','end_time']);
        //vip等级限定
        if($areaLevelInfo['vip_level'] > (int)$player['vip']){
            E(Constant_Status::CP_CARD_VIP_REWARD_LEVEL_NOT_ENOUGH);
        }
        //前置开启限制
        if(!empty($areaLevelInfo['area_level_id'])){
            $playerStadiumInfo = $this->redis->getPlayerStadiumBuild($this->uid, $areaLevelInfo['stadium_area_id'], ['level']);
            if($areaLevelInfo['level'] > (int)$playerStadiumInfo['level']){//需前置看台开启
                $areaInfo = Static_Data::getStadiumAreaInfo($areaLevelInfo['stadium_area_id']);
                M('Common_ErrorResult')->setErrorResult([$areaInfo['title'], $areaLevelInfo['level']]);
                E(Constant_Status::STADIUM_BUILD_LEVEL_LIMIT);
            }
        }
    }

    /**
     * [getSeasonRevenue 获取赛季收入]
     * @Author: Lvzhaoxing
     * @Time: 2023/9/16   10:19
     */
    private function getSeasonRevenue($period){
        $periods = [];
        $seasonTime = strtotime($period);
        for($i=0; $i<7; $i++){
            $period = date('Ymd', $seasonTime+86400*$i);
            $periods[] = $period;
        }
        $seasonAmount = 0;
        $playerSeasonRevenueList = $this->redis->getPlayerStadiumRevenue($this->uid, $periods, ['ticket_revenue', 'shop_revenue', 'restaurant_revenue', 'courtship_revenue']);
        foreach ($playerSeasonRevenueList as $info){
            $seasonAmount += array_sum($info);
        }
        return $seasonAmount;
    }


    /**
     * [queueUpdateFlag 红点计算]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/9/21   13:52
     */
    public function queueUpdateFlag($data){
        if(!$this->getStadiumOpenStatus()){
            return true;
        }
        $now = tt_time();
        $playerFlag = M('User_Flag')->getPlayerFlag($this->uid, ['stadium']);
        $playerFlag = $playerFlag['stadium'];
        for($i=25; $i<=29; $i++){
            if(!isset($playerFlag['screen'][$i])){
                $playerFlag['screen'][$i] = 0;
            }
        }

        $playerFlag['floor'][0] = 0;//成就
        $floorTypeList = Static_Data::getStadiumFloorTypeList();
        $floorTypes = array_column($floorTypeList, 'id');
        unset($floorTypes[2]);//全明星无红点(不对外展示)
        foreach ($floorTypes as $floorType){
            $playerFlag['floor'][$floorType] = 0;
        }

        $playerViewTimes = Redis('Flag')->getPlayerFlagTime($this->uid, [
            'stadium_courtship_view_38','stadium_courtship_view_39','stadium_courtship_view_40','stadium_courtship_view_41','stadium_courtship_view_42','stadium_courtship_view_43',
            'stadium_courtship_38','stadium_courtship_39','stadium_courtship_40','stadium_courtship_41','stadium_courtship_42','stadium_courtship_43',
            'stadium_screen_view_25','stadium_screen_view_26','stadium_screen_view_27','stadium_screen_view_28','stadium_screen_view_29',
            'stadium_screen_25','stadium_screen_26','stadium_screen_27','stadium_screen_28','stadium_screen_29',
            'stadium_changing_room'
        ]);
        $floorTypeFiled = [];
        foreach ($floorTypes as $floorType){
            $floorTypeFiled[] = 'stadium_floor_'.$floorType;
        }
        $playerStadiumViewTimes = Redis('StadiumFlag')->getPlayerFlagTime($this->uid, array_merge([
            'stadium_courtship_view_44','stadium_courtship_view_45','stadium_courtship_view_46',
            'stadium_courtship_44','stadium_courtship_45','stadium_courtship_46',
            'stadium_shop','stadium_shop_level','stadium_worker_view','stadium_worker_view_1','stadium_worker_view_2',
            'stadium_floor_exp_view'
        ], $floorTypeFiled));
        $playerViewTimes = array_merge($playerViewTimes, $playerStadiumViewTimes);
        $playerInfo = M('User_Player')->getPlayerInfo(['level','vip']);
        $playerInfo['season'] = M('User_Season')->getLevel($this->uid);
        //所有大屏
        $screenList = $this->getStadiumArea(self::FACILITIES, 1);
        //地板
        $floorList = $this->getStadiumArea(self::FACILITIES, 2);
        //所有招商
        $courtshipList = $this->getStadiumArea(self::COURTSHIP);
        //商店
        $shopList = $this->getStadiumArea(self::SHOP, self::SHOP_TYPE[0]);
        $areaList = array_merge($screenList, $courtshipList,$floorList, $shopList);
        $constructable = [];
        foreach ($areaList as $areaInfo){
            if($areaInfo['limit_level'] <= (int)$playerInfo['level'] &&
                $areaInfo['vip_level'] <= (int)$playerInfo['vip'] &&
                $areaInfo['season_level'] <= $playerInfo['season']
            ){//可建造条件满足
                $constructable[] = ['id'=>$areaInfo['id'],'stadium_id'=>$areaInfo['stadium_id'], 'type'=>$areaInfo['type'], 'level'=>$areaInfo['limit_level'], 'vip'=>$areaInfo['vip_level'], 'season'=>$areaInfo['season_level']];
            }
        }

        $areaIds = array_column($constructable, 'id');
        $playerBuildList = $this->redis->getPlayerStadiumBuildList($this->uid, $areaIds, ['level']);
        $idx = -1;
        //可建造状态的（不是可升级的）
        foreach ($constructable as $key=> $info){
            $flag = 0;
            $idx++;
            if($info['stadium_id'] == self::COURTSHIP){//招商
                if(!empty($playerBuildList[$idx]['level'])){//已建造过的
                    //是否已招商
                    $playerSigningAdValidTimeInfo = $this->redis->getPlayerSigningAdValidTimeList($this->uid, $info['id'], 0 ,0);
                    if(!empty($playerSigningAdValidTimeInfo)){
                        $validTime = max(array_values($playerSigningAdValidTimeInfo));
                        if($now > $validTime){//签约已过期
                            $flag = 1;
                        }
                    }else{//未签约
                        $flag = 1;
                    }
                }else{//未建造,有红点
                    if(empty($playerViewTimes['stadium_courtship_'.$info['id']])){//可建造时间
                        $flag = 1;
                        if($info['type'] ==2){
                            Redis('StadiumFlag')->setPlayerFlagTime($this->uid, ['stadium_courtship_'.$info['id']=>$now], $this->playerExpireTime);
                        }else{
                            Redis('Flag')->setPlayerFlagTime($this->uid, ['stadium_courtship_'.$info['id']=>$now], $this->playerExpireTime);
                        }
                    }
                    if((int)$playerViewTimes['stadium_courtship_view_'.$info['id']] < (int)$playerViewTimes['stadium_courtship_'.$info['id']]){
                        $flag = 1;
                    }
                }
                $playerFlag['courtship'][$info['id']] = $flag;
            }
            if($info['stadium_id'] == self::FACILITIES){//设施
                if($info['type'] == 1){//大屏
                    if(empty($playerBuildList[$idx]['level'])){//已建造过的
                        if(empty($playerViewTimes['stadium_screen_'.$info['id']])){//可建造时间
                            $flag = 1;
                            Redis('Flag')->setPlayerFlagTime($this->uid, ['stadium_screen_'.$info['id']=>$now], $this->playerExpireTime);
                        }
                        if((int)$playerViewTimes['stadium_screen_view_'.$info['id']] < (int)$playerViewTimes['stadium_screen_'.$info['id']]){
                            $flag = 1;
                        }
                    }
                    $playerFlag['screen'][$info['id']] = $flag;
                }else if($info['type'] == 2){//地板

                    /*//获得新地板有红点,特殊类型的
                    //获取玩家解锁的所有地板的最大时间
                    foreach (self::FLOOR_TYPE as $floorType){
                        if($floorType == 5){
                            $floorIds = array_column(Static_Data::getStadiumFloorList($floorType), 'id');
                            $playerFloorList = $this->redis->pipePlayerStadiumFloor($this->uid, $floorIds, ['create_time']);
                            $createTimes = array_unique($playerFloorList['create_time']);
                            if(!empty($createTimes)){
                                $floorCreateMaxTime = max($createTimes);
                                $floorCreateMaxTime = max(array_unique($playerFloorList['create_time']));
                                $playerFlagInfo = Redis('StadiumFlag')->getPlayerFlagTime($this->uid, ['stadium_floor_'.$floorType]);
                                if($floorCreateMaxTime > (int)$playerFlagInfo['stadium_floor_'.$floorType]){
                                    $playerFlag['floor'][$floorType] = 1;
                                }
                            }
                        }
                    }*/
                    foreach ($floorTypes as $floorType){
                        $playerFlag['floor'][$floorType] = 1;
                        //需求变更，季中赛地板一次性红点，其他无红点
                        $floorList = Static_Data::getStadiumFloorList($floorType);
                        $maxCreateTime = 0;
                        foreach ($floorList as $floorRow){
                            if(empty($floorRow['is_show'])){
                                continue;
                            }
                            if($floorRow['last_create_time'] > $maxCreateTime){
                                $maxCreateTime = $floorRow['last_create_time'];
                            }
                        }
                        if(!empty($playerViewTimes['stadium_floor_'.$floorType]) && $playerViewTimes['stadium_floor_'.$floorType] >= $maxCreateTime){
                            $playerFlag['floor'][$floorType] = 0;
                        }
                    }
                }
            }
            if($info['stadium_id'] == self::SHOP) {//商店
                if ($info['type'] == 1) {//商店
                    $flag = $playerFlag['shop']??0;
                    if(empty($playerViewTimes['stadium_shop'])){//首次
                        $flag = 1;
                        $playerFlag['shop_counter'][1] = $flag;//默认第一个已建完
                    }
                    if(!$flag){
                        $batch = date('Ymd', strtotime('monday this week', $playerViewTimes['stadium_shop']));
                        if($batch != date('Ymd', strtotime('monday this week', $now))){//每周第一次
                            $flag = 1;
                        }
                    }
                    if(!$flag) {
                        //有新商品红点,且有新柜台
                        list($counterIds,) = $this->getShopCounterList();
                        $playerStadiumInfo = $this->redis->getPlayerStadium($this->uid, ['shop_view_ids']);
                        $buildLevel = intval($playerBuildList[$idx]['level']);
                        $this->playerBuildValid($areaInfo['id'], $areaInfo, $buildLevel);
                        $validShopList = $this->getValidShopList($buildLevel);
                        $diffArr = array_diff(array_column($validShopList, 'id'), explode(',', $playerStadiumInfo['shop_view_ids']));
                        if (count($diffArr) > 0 && count($counterIds)>0) {
                            $flag = 1;
                        }
                    }
                    $playerFlag['shop'] = $flag;
                }
            }
        }

        //更衣室一次性红点
        if(empty($playerViewTimes['stadium_changing_room'])){
            $flag = 1;
        }else{
            $flag = 0;
        }
        $playerFlag['changingroom'] = $flag;
        $playerFlag['working'] = 0;
        //看台红点逻辑
        if(isset($data['stadium_id'])){
            if($data['stadium_id'] == self::COURT){//球场
                if(in_array($data['type'], [1,2,3])){//看台/座椅/vip座椅(只需要总红点)
                    $playerFlag['stand'] = $data['flag'];
                }
            }
            if($data['stadium_id'] == self::SHOP){//商店
                if($data['type'] == self::SHOP_TYPE[0]){//商品
                    if(isset($data['level_up'])){//升级时柜台+1有红点
                        $shopCounterRow = Static_Data::getStadiumShopCounterInfo($data['level']);
                        if(!empty($shopCounterRow['is_show'])){
                            $playerFlag['shop_counter'][$shopCounterRow['id']] = $data['flag'];
                            $playerFlag['shop'] = 1;
                        }
                    }else if(isset($data['view_after'])){//查看商品列表后，消除所有柜台红点
                        $playerFlag['shop_counter'] = [];
                        $playerFlag['shop'] = 0;
                        $playerFlag['shop_view_period'] = tt_monday_date_format();//用于每周初次红点
                    }else if(isset($data['view_level_up'])){//查看升级页面后，消除红点
                        $playerFlag['shop'] = 0;
                        if(!empty($playerFlag['shop_counter']) && array_sum(array_values($playerFlag['shop_counter'])) > 0){
                            $playerFlag['shop'] = 1;
                        }
                        $playerFlag['shop_is_can_level'] = 0;
                    }
                }
            }
            if($data['stadium_id'] == self::WORKING) {//工作人员
                if($data['type'] == 0){//外层的
                    $playerFlag['working'] = $data['flag'];
                }else{
                    $playerFlag['worker'][$data['type']] = $data['flag'];
                }
            }
        }
        //商店可升级时的红点
        if(empty($playerFlag['shop_is_can_level'])){//没有红点
            $playerFlag['shop_is_can_level'] = 0;
            $counterLevelInfo = $this->counterLevel(0);
            if(!empty($counterLevelInfo['is_open'])){//限制条件已完成
                if(!empty($counterLevelInfo['next']) && !empty($counterLevelInfo['next']['level_progress'])){
                    $levelUp = 0;
                    //需要对应
                    $playerResource = M("User_Resource")->getAllResource(['drawing','rebar','cement']);
                    $idx = 0;
                    foreach ($playerResource as $field=>$value){
                        if($value >= $counterLevelInfo['next']['levelup_cost'][$idx]['award_num']){
                            $levelUp++;
                        }
                        $idx++;
                    }
                    if($levelUp >= count($counterLevelInfo['next']['level_progress'])){//材料都已用满
                        if($counterLevelInfo['current']['build_level'] > $playerViewTimes['stadium_shop_level']){
                            $playerFlag['shop'] = 1;
                            $playerFlag['shop_is_can_level'] = 1;
                        }
                    }
                }
            }
        }
        //地板成就
        $playerFloorAchievementList = $this->floorAchievement();
        foreach ($playerFloorAchievementList as $playerFloorAchievementInfo){
            if($playerFloorAchievementInfo['link_state'] == 1){//存在未领取的成就
                $playerFlag['floor'][0] = 1;
                break;
            }
        }
        //地板经验
        if(empty($playerViewTimes['stadium_floor_exp_view'])){
            $playerFlag['floor'][1000] = 1;
        }else{
            $playerFlag['floor'][1000] = 0;
        }
        /**
         * 工作人员红点
         */
        if(empty($playerFlag['working'])){
            if(empty($playerViewTimes['stadium_worker_view'])){//首次红点
                $playerFlag['working'] = 1;
            }else{
                if($playerViewTimes['stadium_worker_view'] > $now) {//工作人员查看时间
                    $playerFlag['working'] = 1;
                }
            }
        }
        if(empty($playerFlag['working'])){
            //招聘倒计时结束后给红点
            $recruitList = Static_Data::getStadiumRecruitList();
            $recruitIds = array_column($recruitList, 'id');
            $playerRecruitBatchList = $this->redis->pipePlayerStadiumRecruitBatch($this->uid, $recruitIds, ['batch']);
            $recruitArr = [];
            foreach ($playerRecruitBatchList as $idx => $playerRecruitBatchInfo){
                if(!empty($playerRecruitBatchInfo['batch'])){
                    $recruitArr[] = [$recruitIds[$idx], $playerRecruitBatchInfo['batch']];
                }
            }
            if(!empty($recruitArr)){
                $playerRecruitTimeList = $this->redis->pipePlayerStadiumRecruitTime($this->uid, $recruitArr, ['end_time']);
                $maxEndTime = max(array_column($playerRecruitTimeList, 'end_time'));
                if($maxEndTime <= $now){//已完成
                    if($playerViewTimes['stadium_worker_view'] < $maxEndTime){
                        $playerFlag['working'] = 1;
                    }
                }
            }
            //到期给红点一次性红点
            if(empty($playerFlag['working'])){
                foreach (self::RECRUIT_PEOPLE_TYPE as $recruitType){
                    $playerSignPeopleIds = $this->redis->getPlayerStadiumRecruitSignPeopleIds($this->uid, $recruitType);
                    $playerSignList = $this->redis->pipePlayerStadiumRecruitSign($this->uid, $playerSignPeopleIds, ['sign_end_time','dismissed_time']);
                    foreach ($playerSignList as $playerSignInfo){
                        if(empty($playerSignInfo['dismissed_time']) && $playerSignInfo['sign_end_time'] < $now){//过期
                            if((int)$playerViewTimes['stadium_worker_view_'.$recruitType] < $playerSignInfo['sign_end_time']){
                                $playerFlag['worker'][$recruitType] = ['formal'=>1];
                                $playerFlag['working'] = 1;
                            }
                            break;
                        }
                    }
                }
            }
        }

        /**
         * 事件红点
         */
        $playerFlag['eventing'] = [];
        $period = date('Ymd', $now);
        //获取触发事件列表
        $playerEventIds = $this->redis->getPlayerStadiumPeriodEventList($this->uid, $period, 0 , 2);
        //领取记录
        $playerEventList = $this->redis->pipePlayerStadiumEvent($this->uid, $period, $playerEventIds, ['reward_time']);
        foreach ($playerEventIds as $idx => $eventId){
            if((int)$playerEventList[$idx]['reward_time'] <= 0){
                $playerFlag['eventing'][$eventId] = 1;
            }
        }

        M('User_Flag')->setPlayerFlag(['stadium'=>$playerFlag]);
        Redis()->commitMulti();
        return ['stadium'=>$playerFlag];
    }

    /**
     * [buyFloor 购买地板]
     * @Author: Lvzhaoxing
     * @Time: 2023/12/21   20:39
     */
    public function buyFloor($floorId){
        $floorRow = Static_Data::getStadiumFloor($floorId);
        if(empty($floorRow)){
            E(Constant_Status::STADIUM_FLOOR_NO);
        }
        if(!in_array($floorRow['buy_type'], [self::FLOOR_RESOURCE, self::FLOOR_SHOP])){
            E(Constant_Status::STADIUM_FLOOR_RESOURCE);
        }
        $exchange = [];
        $costAward = [[$floorRow['cost_type'], $floorRow['cost_item_id'], $floorRow['cost_num']]];
        tt_cost_to_exchange($costAward, $exchange);
        $result = $this->sendFloor($floorId, $exchange);
        return $result;
    }

    /**
     * [useFloor 使用当前地板]
     * @param $floorId
     * @Author: Lvzhaoxing
     * @Time: 2023/12/25   17:06
     */
    public function useFloor($floorId){
        //设置使用
        $floorRow = Static_Data::getStadiumFloor($floorId);
        if(empty($floorRow)){
            E(Constant_Status::STADIUM_FLOOR_EXIST);
        }
        $playerFloorInfo = $this->redis->getPlayerStadiumFloorInfo($this->uid, $floorId, ['create_time']);
        if(empty($playerFloorInfo['create_time'])){
            E(Constant_Status::STADIUM_FLOOR_UN);
        }
        $this->redis->setPlayerStadium($this->uid, ['use_floor_id'=>$floorId], $this->playerExpireTime);
        //推送使用的地板
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['floor_info' => $floorId], [$this->uid]);
        return $floorRow;
    }

    /**
     * [sendFloor 发货]
     * @param $floorId
     * @Author: Lvzhaoxing
     * @Time: 2023/12/21   21:08
     */
    public function sendFloor($floorId, $exchange){
        if(!$this->unlockFloor([self::FLOOR_RESOURCE=>$floorId])){
            E(Constant_Status::STADIUM_FLOOR_EXIST);
        }
        $result = M('User_Player')->exchange($exchange);
        return ['exchange'=>$result];
    }

    /**
     * [unlockFloor 解锁地板]
     * @param $floorArr ['type'=>id]
     * @Author: Lvzhaoxing
     * @Time: 2023/12/22   15:57
     */
    public function unlockFloor($floorArr){
        $now = tt_time();
        $type = array_keys($floorArr)[0];
        $id = array_values($floorArr)[0];
        $floorRow = [];
        switch ($type){
            case self::FLOOR_RESOURCE://资源购买
            case self::FLOOR_SHOP://商店购买的道具类型
            case self::FLOOR_ACTIVITY://活动获得
                $floorRow = Static_Data::getStadiumFloor($id);
                break;
            case self::FLOOR_TEAM://球队更换
                $floorTypeList = Static_Data::getStadiumFloorTypeList();
                $floorTypes = array_column($floorTypeList, 'id');
                $floorRow = Static_Data::getStadiumFloorByTeamId($floorTypes[0], $id);
                break;
        }
        if(empty($floorRow)){
            return false;
        }
        $playerFloorInfo = $this->redis->getPlayerStadiumFloorInfo($this->uid, $floorRow['id'], ['create_time']);
        if(!empty($playerFloorInfo['create_time'])){//已获得过不报错刘宦卿需求
            return true;
        }
        //解锁地板
        $this->redis->setPlayerStadiumFloorInfo($this->uid, $floorRow['id'], ['create_time'=>$now], $this->playerExpireTime);
        //设置使用
        $this->redis->setPlayerStadium($this->uid, ['use_floor_id'=>$floorRow['id']], $this->playerExpireTime);
        //推送使用的地板
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['floor_info' => $floorRow['id']], [$this->uid]);
        //地板经验
        $this->floorExp($floorRow);
        //红点计算
        M('User_Flag')->triggerFlag($this->uid, 'stadium', []);
        return true;
    }

    /**
     * [floorExp 加地板经验]
     * @param $floorRow
     * @return true
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/10/15   11:28
     */
    public function floorExp($floorRow){
        //地板经验,达到最大等级继续加经验，不加等级
        $this->redis->incrPlayerStadium($this->uid, (int)$floorRow['exp'], 'floor_exp');
        $playerStadiumInfo = $this->redis->getPlayerStadium($this->uid, ['floor_level','floor_exp']);
        $playerFloorLevel =$playerFloorNewLevel= (int)$playerStadiumInfo['floor_level'];
        $maxFloorExpRow = Static_Data::getStadiumFloorExpMaxLevel();
        if($playerFloorLevel >= $maxFloorExpRow['level']){//等级上限
            return true;
        }
        $lastExp = (int)$playerStadiumInfo['floor_exp'] + (int)$floorRow['exp'];
        for ($level = $playerFloorLevel + 1; $level <= $maxFloorExpRow['level']; $level++) {
            $levelInfo = Static_Data::getStadiumFloorExp($level);
            if ($lastExp < $levelInfo['max_exp']) {
                break;
            }
            $playerFloorNewLevel = $level;
        }
        $crLevel = $playerFloorNewLevel - $playerFloorLevel;
        if($crLevel>0){//增加等级
            $this->redis->incrPlayerStadium($this->uid, $crLevel, 'floor_level');
            //升级后重置查看时间,给红点
            Redis('StadiumFlag')->setPlayerFlagTime($this->uid, ['stadium_floor_exp_view' => 0], $this->playerExpireTime);
        }
        return true;
    }

    /**
     * [addFloors 添加地板]
     * @Author: Lvzhaoxing
     * @Time: 2023/12/22   17:08
     */
    public function addFloors($floors, $staticItems){
        foreach ($floors as $itemId => $num) {
            $staticItem = $staticItems[$itemId];
            if($staticItem['type'] == Constant_Param::ITEM_TYPE_STADIUM_FLOOR){
                $floorIds = explode(',', $staticItem['args']);
                foreach ($floorIds as $floorId){
                    $floorRow = Static_Data::getStadiumFloor($floorId);
                    if(!$this->unlockFloor([$floorRow['buy_type']=>$floorId])){
                        E(Constant_Status::STADIUM_FLOOR_ERROR);
                    }
                }
            }
        }
    }

    /**
     * [floorAchievement 地板成就列表]
     * @Author: Lvzhaoxing
     * @Time: 2024/4/7   14:22
     */
    public function floorAchievement(){
        //成就列表
        $floorAchievementList = Static_Data::getStadiumFloorAchievementList();
        $achievementIds = array_column($floorAchievementList, 'id');
        //领取记录
        $playerFloorAchievementList = $this->redis->pipePlayerStadiumFloorAchievement($this->uid, $achievementIds, ['create_time']);
        //获得地板个数
        $floorTypeList = Static_Data::getStadiumFloorTypeList();
        $floorIds = [];
        foreach ($floorTypeList as $floorTypeRow){
            $floorList = Static_Data::getStadiumFloorList($floorTypeRow['id']);
            foreach ($floorList as $floorRow){
                $floorIds[] = $floorRow['id'];
            }
        }
        $playerFloorList = $this->redis->pipePlayerStadiumFloor($this->uid, $floorIds, ['create_time']);
        $playerFloorNum = count(array_filter(array_column($playerFloorList, 'create_time')));
        foreach ($floorAchievementList as $idx => &$floorAchievementRow){
            $floorAchievementRow['have_floor_num'] = $playerFloorNum;
            $floorAchievementRow['link_state'] = 0;//不可领
            if($playerFloorNum >= (int)$floorAchievementRow['floor_num']){
                $floorAchievementRow['link_state'] = 1;//可领
            }
            if(!empty($playerFloorAchievementList[$idx]['create_time'])){
                $floorAchievementRow['link_state'] = 2;//已领
            }
            $rewardRow = Static_Data::getRewardDetailInfo($floorAchievementRow['reward_detail_id']);
            $floorAchievementRow['reward_info'] = $rewardRow;
            $floorAchievementRow['reward_detail'] = tt_get_view_rewards($rewardRow['awards']);
        }
        return $floorAchievementList;
    }

    /**
     * [receiveFloorAchievement 领取地板成就奖励]
     * @param $achievementId
     * @Author: Lvzhaoxing
     * @Time: 2024/4/7   14:53
     */
    public function receiveFloorAchievement($achievementId){
        $this->addLock();
        //球馆状态
        if(!$this->getStadiumOpenStatus()){
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $now = tt_time();
        $floorAchievementRow = Static_Data::getStadiumFloorAchievement($achievementId);
        if(empty($floorAchievementRow['state'])){
            E(Constant_Status::STADIUM_FLOOR_ACHIEVEMENT_NOT_EXIST);
        }
        //是否已领取
        $playerFloorAchievementInfo = $this->redis->getPlayerStadiumFloorAchievementInfo($this->uid, $achievementId, ['create_time']);
        if(!empty($playerFloorAchievementInfo['create_time'])){
            E(Constant_Status::STADIUM_FLOOR_ACHIEVEMENT_RECEIVED);
        }
        //添加领取记录
        $this->redis->setPlayerStadiumFloorAchievement($this->uid, $achievementId, ['create_time'=>$now], $this->playerExpireTime);
        //发放奖励
        $rewardRow = Static_Data::getRewardDetailInfo($floorAchievementRow['reward_detail_id']);
        if (empty($rewardRow['awards'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $exchange = [];
        tt_reward_to_exchange($rewardRow['awards'], $exchange);
        $result = M('User_Player')->exchange($exchange);

        M('User_Flag')->triggerFlag($this->uid, 'stadium', []);
        return ['exchange'=>$result];
    }

    /**
     * [floorExp 地板经验]
     * @Author: Lvzhaoxing
     * @Time: 2024/10/14   18:24
     */
    public function floorExpIndex(){
        $playerStadiumInfo = $this->redis->getPlayerStadium($this->uid, ['floor_level','floor_exp', 'use_floor_id']);
        $currentFloorExpRow = Static_Data::getStadiumFloorExp((int)$playerStadiumInfo['floor_level']);
        $nextFloorExpRow = Static_Data::getStadiumFloorExp((int)$playerStadiumInfo['floor_level']+1);
        $maxFloorExpRow = Static_Data::getStadiumFloorExpMaxLevel();
        $isMaxLevel = ($playerStadiumInfo['floor_level']>=$maxFloorExpRow['level'])?1:0;
        $useFloorRow = Static_Data::getStadiumFloor((int)$playerStadiumInfo['use_floor_id']);
        return [
            'level' => (int)$playerStadiumInfo['floor_level'],
            'is_max_level' => $isMaxLevel,
            'exp' => $isMaxLevel ? 0 :((int)$nextFloorExpRow['max_exp'] - (int)$currentFloorExpRow['max_exp']),
            'player_exp' =>$isMaxLevel ? 0 : ((int)$playerStadiumInfo['floor_exp']-(int)$currentFloorExpRow['max_exp']),
            'use_floor_row' => $useFloorRow
        ];
    }

    /**
     * [floorExpBuffIndex 地板经验buff明细]
     * @Author: Lvzhaoxing
     * @Time: 2024/10/15   15:09
     */
    public function floorExpBuffIndex(){
        Redis('StadiumFlag')->setPlayerFlagTime($this->uid, ['stadium_floor_exp_view' => tt_time()], $this->playerExpireTime);
        M('User_Flag')->triggerFlag($this->uid, 'stadium', []);
        return ['list'=>Static_Data::getStadiumFloorExpList()];
    }


    /**
     * [addStadium 球馆类型数据增量]
     * @param $type
     * @param $staticItems
     * @Author: Lvzhaoxing
     * @Time: 2024/4/3   18:16
     */
    public function addStadium($type, $awards, $staticItems=[]){
        $joinInfo = M('User_Season')->getMyPeriod();
        if (!($joinInfo['period'] && !$joinInfo['is_over'])) {
            $dayOfWeek = date('w');
            //未加入赛季则获取当前时间，如果是大于周5则下个赛季
            if($dayOfWeek >=1 && $dayOfWeek <=5){//周一 - 周五
                $joinInfo['period'] = tt_monday_date_format();
            }else{
                $joinInfo['period'] = tt_monday_date_format(1);
            }
        }
        $time = tt_time();
        foreach ($awards as $itemId => $num) {
            switch ($type){
                case Constant_Param::ITEM_TYPE_STADIUM_BASE://增加球迷基数
                    $this->redis->incrPlayerStadium($this->uid, $num, 'add_base_num');
                    break;
                case Constant_Param::ITEM_TYPE_STADIUM_PRICE://增加票价
                    $this->redis->incrPlayerStadium($this->uid, $num, 'add_price');
                    break;
                case Constant_Param::ITEM_TYPE_STADIUM_AD_PRICE://增加广告费用率
                    $this->redis->incrPlayerStadium($this->uid, $num, 'add_ad_price_rate');
                    //生效时间
                    $this->redis->setPlayerStadium($this->uid, ['add_ad_price_rate_tack_time'=>$time], $this->playerExpireTime);
                    break;
                case Constant_Param::ITEM_TYPE_STADIUM_TV_PRICE://增加转播费用率
                    $this->redis->incrPlayerStadium($this->uid, $num, 'add_tv_price_rate');
                    //生效时间
                    $this->redis->setPlayerStadium($this->uid, ['add_tv_price_rate_tack_time'=>$time], $this->playerExpireTime);
                    break;
                case Constant_Param::ITEM_TYPE_STADIUM_BUFF://增加球馆增益(有效期)
                    foreach ($staticItems as $staticItem){
                        $args = explode('|', $staticItem['args']);
                        if(empty($args)){
                            continue;
                        }
                        foreach ($args as $stadiumBuffId){
                            $buffRow = Static_Data::getStadiumBuffInfo($stadiumBuffId);
                            if(empty($buffRow)){
                                continue;
                            }
                            $startTime = $endTime = 0;
                            if(!empty($this->stadiumBuffTimes)){
                                $startTime = $this->stadiumBuffTimes['start_time'];
                                $endTime = $this->stadiumBuffTimes['end_time'];
                            }else{
                                if($buffRow['type'] == 1){//赛季
                                    $startTime = strtotime($joinInfo['period']);
                                    $endTime = $startTime + ($num * 7 * 86400)-1;//$num是指道具个数
                                }else if($buffRow['type'] == 2){//天
                                    $startTime = strtotime($joinInfo['period']);
                                    $endTime = $startTime + ($num * 86400)-1;
                                }
                            }
                            $playerStadiumBuffId = $this->redis->getPlayerStadiumBuffCreateId();
                            $this->stadiumBuffId = $playerStadiumBuffId;
                            $this->redis->setStadiumBuff($playerStadiumBuffId, ['player_id'=>$this->uid,'start_time'=>$startTime, 'end_time'=>$endTime, 'stadium_buff_id'=>$stadiumBuffId], $this->playerExpireTime);
                            $this->redis->setPlayerStadiumBuffIds($this->uid, $playerStadiumBuffId, $this->playerExpireTime);
                        }
                    }
                    break;
                default:
                    return false;
                    break;
            }
        }

    }

    /**
     * [getUseFloor 获取当前使用的地板]
     * @Author: Lvzhaoxing
     * @Time: 2023/12/25   10:32
     */
    public function getUseFloor($playerId){
        $playerStadiumInfo = $this->redis->getPlayerStadium($playerId, ['use_floor_id']);
        return (int)$playerStadiumInfo['use_floor_id'];
    }

    /**
     * [; 获取区域建造次数]
     * @param $areaId
     * @param $type
     * @param $isOutSysBuild 默认剔除系统建造的次数
     * @Author: Lvzhaoxing
     * @Time: 2024/1/17   15:22
     */
    public function getBuildTimes($stadiumId, $type, $isOutSysBuild=true)
    {
        $buildTimes = 0;
        //获取ID集合
        $stadiumAreaList = Static_Data::getStadiumAreaList($stadiumId);
        $areaIds = [];
        foreach ($stadiumAreaList as $row) {
            if ($row['type'] != $type) {
                continue;
            }
            $areaIds[] = $row['id'];
        }
        if(empty($areaIds)){
            return $buildTimes;
        }
        $playerBuildList = $this->redis->pipePlayerStadium($this->uid, $areaIds, ['level']);
        foreach ($playerBuildList as $playerBuildInfo){
            $buildTimes += (int)$playerBuildInfo['level'];
        }
        //是否剔除系统建造的个数
        if($isOutSysBuild){
            switch ($stadiumId){
                case self::COURT://看台
                    $buildTimes -= 4;//系统建造4个
                    break;
            }
        }
        return $buildTimes > 0 ? $buildTimes : 0;
    }

    /**
     * [shopCounterList 商店柜台列表]
     * @Author: Lvzhaoxing
     * @Time: 2024/3/14   14:09
     */
    public function shopCounterList(){
        $batch = tt_monday_date_format();
        //区域
        $areaRow = $this->getStadiumArea(self::SHOP, self::SHOP_TYPE[0]);
        if(empty($areaRow)){
            E(Constant_Status::PARAM_ERROR);
        }
        //加成(有效期的)
        $validPlayerBuffList = $this->getValidPlayerBuffList([
            self::STADIUM_BUFF_TYPE['shop_sell_price']
        ]);
        //增加临时售价
        $tmpSellPrice = 0;
        if(!empty($validPlayerBuffList[self::STADIUM_BUFF_TYPE['shop_sell_price']])){
            foreach ($validPlayerBuffList[self::STADIUM_BUFF_TYPE['shop_sell_price']] as $playerBuffRow){
                $tmpSellPrice += $playerBuffRow[0];
            }
        }
        //区域
        $areaRow = $this->getStadiumArea(self::SHOP, self::SHOP_TYPE[0])[0];
        //获取当前等级
        $buildLevel = $areaRow['build_level'];
        $this->playerBuildValid($areaRow['id'], $areaRow, $buildLevel);
        //获取柜台列表
        $shopCounterList = Static_Data::getStadiumShopCounterList(self::ISCOUNTER);
        $counterIds = array_column($shopCounterList, 'id');
        //获取柜台商品
        $playerShopCounterList = $this->redis->pipePlayerStadiumShopCounterList($this->uid, $batch, $counterIds, ['shop_id']);
        $playerShopIds = array_column($playerShopCounterList, 'shop_id');
        //获取商品库存
        $playerShopList = $this->redis->pipePlayerStadiumShopList($this->uid, $batch, $playerShopIds, ['num','sell_num', 'stock_level']);
        foreach ($shopCounterList as $idx=> &$shopCounterRow){
            $shopCounterRow['is_open'] = 0;//未开启
            $shopCounterRow['shop_info'] = [];//上家的商品
            $shopId = (int)$playerShopIds[$idx];
            if($buildLevel >= $shopCounterRow['level']){
                $shopCounterRow['is_open'] = 1;//已开启
                //上架的商品
                $shopRow = Static_Data::getStadiumShopInfo($shopId);
                if(empty($shopRow) || empty($shopRow['state'])){
                    continue;
                }
                //获取进货时商店等级对应的价格率
                $playerShopStockLevel = $this->getShopLevelPriceRate((int)$playerShopList[$idx]['stock_level']);
                $unitPrice = $shopRow['price'];
                $unitPriceRate = $shopRow['profit_base_rate']+$playerShopStockLevel;
                if(!empty($unitPriceRate)){
                    $unitPrice = $unitPrice+($unitPrice*$unitPriceRate/100);
                }
                $unitPrice = intval($unitPrice)+$tmpSellPrice;
                $shopCounterRow['shop_info'] = [
                    'shop_id' => $shopRow['id'],
                    'title' => $shopRow['title'],
                    'price' => $shopRow['price'],//进价
                    'leave_num' => (int)$playerShopList[$idx]['num'],//商品数量
                    'sell_num' => (int)$playerShopList[$idx]['sell_num'],//商品数量
                    'unit_price' => $unitPrice,//单价(售价)=商品价格*(进货时等级价格率+初始商品价格率)
                    'image' => $shopRow['image']
                ];
            }
        }
        $params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STADIUM_BUY_RATE, true);
        //触发球馆商店结算
        $this->countShopRevenue();
        //去除每周红点
        Redis('StadiumFlag')->setPlayerFlagTime($this->uid, [
            'stadium_shop'=>tt_time()
        ], $this->playerExpireTime);

        //是否有新商品,且有空柜台
        list($counterIds,) = $this->getShopCounterList();
        $newShopRed = 0;
        $playerStadiumInfo = $this->redis->getPlayerStadium($this->uid, ['shop_view_ids']);
        $validShopList = $this->getValidShopList($buildLevel);
        $diffArr = array_diff(array_column($validShopList, 'id'), explode(',', $playerStadiumInfo['shop_view_ids']));
        if(!empty($diffArr) && count($counterIds)>0){
            $newShopRed = 1;
        }
        if(!$newShopRed){//每周1次红点
            $playerFlag = M('User_Flag')->getPlayerFlag($this->uid, ['stadium']);
            if(isset($playerFlag['stadium']['shop_view_period']) &&  $playerFlag['stadium']['shop_view_period'] != tt_monday_date_format()){
                $newShopRed = 1;
            }
        }
        return ['counter_list'=>$shopCounterList, 'business_hours'=>$params['shop']['revenue_time'], 'new_red'=>$newShopRed, 'build_level'=>$buildLevel];
    }

    /**
     * [counterLevel 柜台升级前所需材料及条件]
     * @param 是否查看(查看时间)
     * @Author: Lvzhaoxing
     * @Time: 2024/3/19   19:08
     */
    public function counterLevel($isView=1){
        //区域
        $areaRow = $this->getStadiumArea(self::SHOP, self::SHOP_TYPE[0]);
        if(empty($areaRow)){
            E(Constant_Status::PARAM_ERROR);
        }
        $areaRow = $areaRow[0];
        //获取当前等级
        $buildLevel = $areaRow['build_level'];
        $this->playerBuildValid($areaRow['id'], $areaRow, $buildLevel);
        $areaRow['current'] = [
            'build_level' => $buildLevel,//建造等级
        ];
        //下一级
        $areaRow['next'] = [];
        $areaRow['cost'] = [];
        $counterRow = Static_Data::getStadiumShopCounterInfo($buildLevel+1);
        $nextStadiumAreaLevelInfo = Static_Data::getStadiumAreaLevelInfo($areaRow['id'], $buildLevel+1);
        if(!empty($nextStadiumAreaLevelInfo) && !empty($counterRow)){
            $stadiumId = (int)$counterRow['stadium_id'];
            $areaId = (int)$areaRow['id'];
            $type = (int)$counterRow['type'];
            $num = (int)$counterRow['num'];
            $cost = [];
            $areaRow['cost'] = $cost;
            if(!empty($nextStadiumAreaLevelInfo['gold_cost'])){
                $cost[] = [Constant_Param::RESOURCE_TYPE_GOLD, 0, $nextStadiumAreaLevelInfo['gold_cost']];
            }
            if(!empty($nextStadiumAreaLevelInfo['gem_cost'])){
                $cost[] = [Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $nextStadiumAreaLevelInfo['gem_cost']];
            }
            if(!empty($cost)){
                $areaRow['cost'] = tt_get_view_rewards($cost);
            }

            $levelUpCost = [];//升级资源
            $otherCost = json_decode($nextStadiumAreaLevelInfo['other_cost'], true);
            if(empty($otherCost)){
                E(Constant_Status::PARAM_ERROR);
            }
            foreach ($otherCost as $costType => $costNum){
                $levelUpCost[] = [$costType, 0, $costNum];
            }
            //进度
            $resources = array_keys($otherCost);
            $playerProgressList = $this->redis->pipePlayerStadiumProgress($this->uid, $areaId, $buildLevel, $resources, ['progress']);
            $areaRow['next'] = [
                'level_progress' => array_map(function ($val){
                    return (int)$val;
                }, array_column($playerProgressList, 'progress')),
                'levelup_cost' => tt_get_view_rewards($levelUpCost),
                'vip_level' => $nextStadiumAreaLevelInfo['vip_level'],
            ];
            //解锁条件
            $areaRow['limit_info'] = $counterRow;
            //解锁状态
            $this->unlockLimit($stadiumId, 0, $type, $num, $areaRow);
        }
        //红点
        if($isView && !empty($areaRow['is_open'])) {
            if(!empty($areaRow['next']) && !empty($areaRow['next']['level_progress'])){
                $levelUp = 0;
                //需要对应
                $playerResource = M("User_Resource")->getAllResource(['rebar','drawing','cement']);
                $idx = 0;
                foreach ($playerResource as $field=>$value){
                    if($value >= $areaRow['next']['levelup_cost'][$idx]['award_num']){
                        $levelUp++;
                    }
                    $idx++;
                }
                if($levelUp >= count($areaRow['next']['level_progress'])){//材料都已用满
                    $playerFlagTime = Redis('StadiumFlag')->getPlayerFlagTime($this->uid, ['stadium_shop_level']);
                    if((int)$playerFlagTime['stadium_shop_level'] != $buildLevel){
                        Redis('StadiumFlag')->setPlayerFlagTime($this->uid, ['stadium_shop_level' => $buildLevel], $this->playerExpireTime);
                        M('User_Flag')->triggerFlag($this->uid, 'stadium', ['stadium_id' => $areaRow['stadium_id'], 'type' => $areaRow['type'], 'view_level_up'=>1, 'flag' => 0]);
                    }
                }
            }
        }
        return $areaRow;
    }

    /**
     * [unlockLimit 解锁条件]
     * @param $stadiumId
     * @param $unlockType 解锁类型 0:等级解锁  1：自定义解锁
     * @param $type
     * @param $num
     * @return array
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/3/19   20:12
     */
    private function unlockLimit($stadiumId, $unlockType, $type, $num, &$result){
        $result['is_open'] = 0;//不满足条件
        switch ($stadiumId.'-'.$unlockType.'-'.$type){
            case '1-0-1'://看台建造个数
                $buildNum = $this->getBuildNum(self::COURT, 1);
                if($buildNum >= $num){
                    $result['is_open'] = 1;
                }
                $result['ready_num'] = $buildNum;
                break;
            case '1-1-1'://看台容纳人数
            case '1-1-2'://高级座椅容纳人数
            case '1-1-3'://vip座椅容纳人数
                $peopleInfo = $this->getPeopleNum();
                $capacityNum = (int)$peopleInfo['capacity_num'];
                if($capacityNum >= $num){
                    $result['is_open'] = 1;
                }
                $result['ready_num'] = $capacityNum;
                break;
            case '2-0-1'://大屏个数
                $buildNum = $this->getBuildNum(self::FACILITIES, 1);
                if($buildNum >= $num){
                    $result['is_open'] = 1;
                }
                $result['ready_num'] = $buildNum;
                break;
            case '2-0-2'://地板数量
                $floorIds = [];
                $floorTypeList = Static_Data::getStadiumFloorTypeList();
                foreach ($floorTypeList as $floorTypeRow){
                    $floorList = Static_Data::getStadiumFloorList($floorTypeRow['id']);
                    foreach ($floorList as $floorRow){
                        $floorIds[] = $floorRow['id'];
                    }
                }
                $playerFloorNum = 0;
                if(!empty($floorIds)){
                    $playerFloorList = $this->redis->pipePlayerStadiumFloor($this->uid, $floorIds, ['create_time']);
                    $playerFloorNum = count(array_filter(array_column($playerFloorList, 'create_time')));
                }
                if($playerFloorNum >= $num){
                    $result['is_open'] = 1;
                }
                $result['ready_num'] = $playerFloorNum;
                break;
            case '2-0-3'://更衣室等级
                $areaList = $this->getStadiumArea(self::FACILITIES, 3);
                if(empty($areaList)){
                    E(Constant_Status::PARAM_ERROR);
                }
                $areaRow = $areaList[0];
                $buildLevel = $areaRow['build_level'];
                //获取建造状态
                $this->playerBuildValid($areaRow['id'], $areaRow, $buildLevel);
                if($buildLevel >= $num){
                    $result['is_open'] = 1;
                }
                $result['ready_num'] = $buildLevel;
                break;
            case '6-0-1'://广告位个数
                $buildNum = $this->getBuildNum(self::COURTSHIP, 1);
                if($buildNum >= $num){
                    $result['is_open'] = 1;
                }
                $result['ready_num'] = $buildNum;
                break;
            case '6-0-2'://转播机位个数
                $buildNum = $this->getBuildNum(self::COURTSHIP, 2);
                if($buildNum >= $num){
                    $result['is_open'] = 1;
                }
                $result['ready_num'] = $buildNum;
                break;
        }
    }

    /**
     * [shopList 商品列表]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/3/15   13:33
     */
    public function shopList(){
        //区域
        $areaRow = $this->getStadiumArea(self::SHOP, self::SHOP_TYPE[0]);
        if(empty($areaRow)){
            E(Constant_Status::PARAM_ERROR);
        }
        //区域
        $areaRow = $this->getStadiumArea(self::SHOP, self::SHOP_TYPE[0])[0];
        //获取当前等级
        $buildLevel = $areaRow['build_level'];
        $this->playerBuildValid($areaRow['id'], $areaRow, $buildLevel);
        //获取商品列表
        $validShopList = $this->getValidShopList($buildLevel);
        if(empty($validShopList)){
            E(Constant_Status::STADIUM_SHOP_NOT_EXIST);
        }
        $batch = tt_monday_date_format();
        $shopIds = array_column($validShopList, 'id');
        $playerStadiumInfo = $this->redis->getPlayerStadium($this->uid, ['shop_champion_batch','shop_champion_shop_1','shop_champion_shop_2','shop_view_ids']);
        //获取上周的商品
        $playerOldShopList = $this->redis->pipePlayerStadiumShopList($this->uid, tt_monday_date_format(-1), $shopIds, ['num','sell_num']);
        //获取商品是否在柜台中
        $shopCounterIds = $this->redis->pipePlayerStadiumShopCounterId($this->uid, $batch, $shopIds);
        //商品库存
        $playerShopList = $this->redis->pipePlayerStadiumShopList($this->uid, $batch, $shopIds, ['num','sell_num']);
        //上一次查看的商品ID列表
        $viewShopIds = explode(',', $playerStadiumInfo['shop_view_ids']);
        //加成(有效期的)
        $validPlayerBuffList = $this->getValidPlayerBuffList([
            self::STADIUM_BUFF_TYPE['shop_sell_price']
        ]);
        //增加临时售价
        $tmpSellPrice = 0;
        if(!empty($validPlayerBuffList[self::STADIUM_BUFF_TYPE['shop_sell_price']])){
            foreach ($validPlayerBuffList[self::STADIUM_BUFF_TYPE['shop_sell_price']] as $playerBuffRow){
                $tmpSellPrice += $playerBuffRow[0];
            }
        }
        //获取未被占用的柜台
        list($counterIds,) = $this->getShopCounterList();
        foreach ($validShopList as $idx => &$shopRow){
            $shopRow['is_stocking'] = 0;
            if(!empty($shopCounterIds[$idx])){
                $shopRow['is_stocking'] = 1;//已上架的商品
            }
            $shopId = $shopIds[$idx];
            $baseNum = $validShopList[$idx]['base_num'];
            if(!empty($playerShopList[$idx]['stock_level'])){//已上架过,需要拿上架时的等级
                $buildLevel = (int)$playerShopList[$idx]['stock_level'];
            }
            $shopLevelRelationRow = Static_Data::getStadiumShopLevelRelation($buildLevel, $shopId);
            if(!empty($shopLevelRelationRow)){
                $baseNum += $shopLevelRelationRow['add_num'];
            }
            //库存上限
            $shopRow['leave_max'] = $baseNum;
            //库存
            $shopRow['leave_num'] = (int)$playerShopList[$idx]['num'];
            //销量
            $shopRow['sell_num'] = (int)$playerShopList[$idx]['sell_num'];
            //获取当前等级对应的价格率，不能用进货时的价格率
            $playerShopStockLevel = $this->getShopLevelPriceRate($buildLevel);
            //单价 = 商品价格*(本周初始等级价格率+基础率)
            $unitPrice = $shopRow['price'];
            $unitPriceRate = $shopRow['profit_base_rate'] + $playerShopStockLevel;
            if(!empty($unitPrice)){
                $unitPrice = $unitPrice+($unitPrice*$unitPriceRate/100);
            }
            $unitPrice = intval($unitPrice)+$tmpSellPrice;
            //商品单价
            $shopRow['unit_price'] = $unitPrice;
            //上周购买率
            $shopRow['buy_rate'] = 0;
            if(!empty($playerOldShopList[$idx]['sell_num'])){
                $shopRow['buy_rate'] = (float)number_format(((int)$playerOldShopList[$idx]['sell_num']/((int)$playerOldShopList[$idx]['num']+(int)$playerOldShopList[$idx]['sell_num'])*100), 2, '.', '');
            }
            //上周的销量
            $shopRow['old_sell_num'] = $playerOldShopList[$idx]['sell_num']??0;
            //解锁商品一次性新
            $shopRow['is_new'] = 0;
            if(!in_array($shopRow['id'], $viewShopIds) && count($counterIds)>0){//解锁新商品(且有空柜台)
                $shopRow['is_new'] = 1;
            }
        }
        //去除新
        $isNew = array_sum(array_column($validShopList, 'is_new'));
        if($isNew > 0){
            $shopIds = array_column($validShopList, 'id');
            $this->redis->setPlayerStadium($this->uid, ['shop_view_ids'=>implode(',', $shopIds)], $this->playerExpireTime);
        }

        M('User_Flag')->triggerFlag($this->uid, 'stadium', ['stadium_id'=>$areaRow['stadium_id'],'type'=>$areaRow['type'], 'view_after'=>1]);

        return ['shop_list'=>$validShopList, 'reset_time'=>strtotime(tt_monday_date_format(+1)), 'valid_counter_num'=>count($counterIds)];
    }


    /**
     * [getValidShopList 获取等级下的所有可展示的商品列表]
     * @param $buildLevel
     * @return array
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/4/17   16:38
     */
    private function getValidShopList($buildLevel){
        //所有商品
        $shopList = [];
        foreach (self::GOODS_LIMIT_TYPE as $limitType){
            $shopList = array_merge($shopList,Static_Data::getStadiumShopList(self::GOODS_TYPE, $limitType));
        }
        //有效的商品列表
        $tmpValidShopList = [];
        foreach ($shopList as $shopRow){
            if($buildLevel >= $shopRow['level']){
                $tmpValidShopList[] = $shopRow;
            }
        }
        $shopIds = array_column($tmpValidShopList, 'id');
        if(empty($shopIds)){
            E(Constant_Status::STADIUM_SHOP_NOT_EXIST);
        }
        $playerStadiumInfo = $this->redis->getPlayerStadium($this->uid, ['shop_champion_batch','shop_champion_shop_1','shop_champion_shop_2','shop_view_ids']);
        //获得的冠军商品
        $batch = tt_monday_date_format();
        $specialShopIds = [];
        if($playerStadiumInfo['shop_champion_batch'] == $batch){//有效批次
            $specialShopIds = [(int)$playerStadiumInfo['shop_champion_shop_1'], (int)$playerStadiumInfo['shop_champion_shop_2']];
        }
        $validShopList = [];
        foreach ($tmpValidShopList as $idx => &$shopRow){
            $shopId = $shopIds[$idx];
            if(!empty($shopRow['limit_type'])){//特殊商品
                if(in_array($shopId, $specialShopIds)){//没有获得联赛冠军/全国大赛冠军
                    $validShopList[] = $shopRow;
                }
            }else{
                $validShopList[] = $shopRow;
            }
        }
        return $validShopList;
    }


    /**
     * [buildChampionShop 球馆商店生成冠军商品：夺冠后调用]
     * @param $type 1:联赛冠军
     * @param $type 2:全国大赛冠军
     * @Author: Lvzhaoxing
     * @Time: 2024/3/15   14:41
     */
    public function buildChampionShop($playerId, $type, $playerExpireTime){
        $batch = tt_monday_date_format(1);
        $field = [
            'shop_champion_batch' => $batch
        ];
        $shopList = [];
        switch ($type){
            case 1://联赛冠军
            case 2://全国大赛冠军
                $shopList = Static_Data::getStadiumShopList(self::GOODS_TYPE, $type);
                $field['champion_batch_'.$type] = $batch;
                break;
        }
        if(empty($shopList)){
            return false;
        }
        //区域
        $areaRow = $this->getStadiumArea(self::SHOP, self::SHOP_TYPE[0]);
        if(empty($areaRow)){
            return false;
        }
        //区域
        $areaRow = $areaRow[0];
        //获取当前等级
        $buildLevel = $areaRow['build_level'];
        $this->playerBuildValid($areaRow['id'], $areaRow, $buildLevel);
        $shopIds = [];
        foreach ($shopList as $shopRow){
            if($shopRow['level'] <= $buildLevel){
                $shopIds[] = $shopRow['id'];
            }
        }
        if(empty($shopIds)){
            return false;
        }
        $shopId = $shopIds[array_rand($shopIds)];
        $field['shop_champion_shop_'.$type] = $shopId;
        $this->redis->setPlayerStadium($playerId, $field, $playerExpireTime);
        //冠军商品
        $playerStadiumShopChampionBatchList = $this->redis->getPlayerStadiumShopChampionBatch($playerId, [$shopId]);
        if(empty($playerStadiumShopChampionBatchList[$shopId])){
            $this->redis->setPlayerStadiumShopChampionBatch($playerId, [$shopId=>$batch], $playerExpireTime);
        }
        return true;
    }



    /**
     * [shopStock 球馆进货]
     * @param $shopJson
     * @Author: Lvzhaoxing
     * @Time: 2024/3/15   18:11
     */
    public function shopStock($shopJson){
        $this->addLock();
        $batch = tt_monday_date_format();
        $now = tt_time();
        //每周日最后时间不能上架
        $params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STADIUM_BUY_RATE, true);
        $revenueEndTime = $params['shop']['revenue_time'][1];
        if (date('w') == 0 && date('H') >= $revenueEndTime) {
            E(Constant_Status::STADIUM_SHOP_NOT_TIME);
        }
        //已解锁的柜台,已剔除已存在商品的柜台
        list($counterIds, $shopCounterIds) = $this->getShopCounterList();
        if(count($shopJson) > count($counterIds) || empty($counterIds)){
            E(Constant_Status::STADIUM_SHOP_COUNTER_NOT_UNLOCK_NUM);
        }
        //上架的所有商品id
        $stockShopIds = array_values($shopCounterIds);

        $list = $this->shopList();
        $shopList = $list['shop_list'];
        //商品是否都是有权限的
        $diffArr = array_diff(array_keys($shopJson), array_column($shopList, 'id'));
        if(!empty($diffArr)){//不能买
            E(Constant_Status::STADIUM_SHOP_GOODS_NO_PERMISSION);
        }

        //获取当前等级
        $areaRow = $this->getStadiumArea(self::SHOP, self::SHOP_TYPE[0])[0];
        $buildLevel = $areaRow['build_level'];
        $this->playerBuildValid($areaRow['id'], $areaRow, $buildLevel);
        //将商品添加到柜台上
        //总价格
        $price = 0;
        $counterIdx = 0;
        foreach ($shopJson as $shopId => $num){
            if(in_array($shopId, $stockShopIds)){//商品已在其他柜台上架
                E(Constant_Status::STADIUM_SHOP_EXISTS_STOCK);
            }

            //单商品库存上限
            $shopRow = Static_Data::getStadiumShopInfo($shopId);
            if(empty($shopRow) || empty($shopRow['state'])){
                E(Constant_Status::STADIUM_SHOP_NOT_EXIST);
            }
            $maxNum = $shopRow['base_num'];
            $shopLevelRelationRow = Static_Data::getStadiumShopLevelRelation($buildLevel, $shopId);
            if(!empty($shopLevelRelationRow)){
                $maxNum += $shopLevelRelationRow['add_num'];
            }
            if($num > $maxNum){
                E(Constant_Status::STADIUM_SHOP_LEAVE_MAX);
            }
            //设置进货时的商品等级
            $this->redis->setPlayerStadiumShop($this->uid, $batch, $shopId, ['stock_level'=>$buildLevel, 'create_time'=>$now], $this->playerExpireTime);
            //添加库存,已清理过=0
            $this->redis->hincrPlayerStadiumShop($this->uid, $batch, $shopId, 'num', $num, $this->playerExpireTime);
            //上架商品
            $this->redis->setPlayerStadiumShopCounter($this->uid, $batch, $counterIds[$counterIdx], ['shop_id'=>$shopId, 'create_time'=>tt_time()], $this->playerExpireTime);
            //设置商品和柜台关系
            $this->redis->setPlayerStadiumShopCounterId($this->uid, $batch, $shopId, $counterIds[$counterIdx], $this->playerExpireTime);
            $showRow = Static_Data::getStadiumShopInfo($shopId);
            if(!empty($showRow) && !empty($shopRow['state'])){
                $price += intval($showRow['price']*$num);
            }
            $counterIdx ++;
        }
        //进货批次
        $field = ['shop_stock_batch'=>$batch];
        $playerStadiumInfo = $this->redis->getPlayerStadium($this->uid, ['first_shop_stock_time']);
        if(empty($playerStadiumInfo['first_shop_stock_time'])){
            //首次进货
            $field['first_shop_stock_time'] = tt_time();
        }

        $this->redis->setPlayerStadium($this->uid, $field, $this->playerExpireTime);
        //扣资源
        $exchange = [];
        tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_ADMISSION, 0, $price]], $exchange);
        $result = M('User_Player')->exchange($exchange);
        return ['exchange' => $result];
    }



    /**
     * [getShopYesterdayRevenue 获取昨日商店营收]
     * @Author: Lvzhaoxing
     * @Time: 2024/3/19   13:13
     */
    public function getShopYesterdayRevenue($batch){
        //获取所有商品列表
        $shopIds = [];
        foreach (Model_User_Stadium::GOODS_LIMIT_TYPE as $limitType){
            $shopList = Static_Data::getStadiumShopList(Model_User_Stadium::GOODS_TYPE, $limitType);
            foreach ($shopList as $shopRow){
                $shopIds[] = $batch.$shopRow['id'];
            }
        }
        $result = [];
        $playerStadiumShopRevenueDayHistory = $this->redis->pipePlayerStadiumShopRevenueDayHistory($this->uid, $shopIds, ['title','unit_price','leave_num','revenue', 'sell_num']);
        foreach ($playerStadiumShopRevenueDayHistory as $idx => $playerStadiumShopRevenueDayHistoryRow){
            if(!empty($playerStadiumShopRevenueDayHistoryRow['unit_price'])){
                $result[] = $playerStadiumShopRevenueDayHistoryRow;
            }
        }
        return ['shop_revenue_list'=>array_values($result)];
    }


    /**
     * [countShopRevenue 每小时计算收益]
     * @return bool
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/3/18   17:44
     */
    public function countShopRevenue(){
        $lockKey = tt_create_rkey(['LOCK:PLAYER_STADIUM_SHOP_REVENUE', date("YmdH"), $this->uid]);
        $lockRes = $this->addLock($lockKey, 3600, false);
        if(!$lockRes){
            return false;
        }
        $now = tt_time();
        $weekBatch = date('Ymd', strtotime('monday this week', $now));
        $params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STADIUM_BUY_RATE, true);
        if(empty($params['shop']['revenue_time'])){//未配置结算期
            return false;
        }
        //每日浮动率
        $dayRates = $params['shop']['days_rate']??[];

        $revenueTime = [];
        $minRevenue = min($params['shop']['revenue_time'])+1;//10点营业，11点结算
        $maxRevenue = max($params['shop']['revenue_time']);
        for($i=$minRevenue; $i<= $maxRevenue; $i++){
            $revenueTime[] = $i;
        }
        $playerStadiumInfo = $this->redis->getPlayerStadium($this->uid, ['shop_revenue_last_time', 'first_shop_stock_time']);
        //计算最后结算数据距离现在的小时集
        $lastRevenueTime = (int)$playerStadiumInfo['shop_revenue_last_time'];
        $lastDayH = [];
        if(empty($lastRevenueTime)){//第一次结算,有可能很长时间不来
            $lastRevenueTime = (int)$playerStadiumInfo['first_shop_stock_time'];
            if(empty($lastRevenueTime)){//未进货
                return false;
            }
        }
        $lastTime = $lastRevenueTime;
        //结算所在周的最后时间
        $lastStockWeekEndTime = strtotime('this sunday', $lastTime)+86399;
        if($now < $lastStockWeekEndTime){
            $lastStockWeekEndTime = $now;
        }

        //保留到下个整点+1秒
        $lastTime = strtotime(date('YmdH:00:00', $lastTime))+3601;
        while ($lastTime <= $lastStockWeekEndTime) {//只结算当周的
            $lh = date('H', $lastTime);
            $d = date('Ymd', $lastTime);
            if(in_array($lh, $revenueTime)){
                $lastDayH[$d][] =  date('H', $lastTime);
            }
            //最后时间所在周日的最后时间
            $sundayTimestamp = strtotime(date('Ymd',$lastTime)) + (8 * 86400 - date('w', $lastTime) * 86400)-1;
            if($lastTime > $sundayTimestamp){//跳出
                break;
            }
            $lastTime += 3600;
        }
        $leaveShopArr = [];//剩余商品和库存
        //最后结算所在的周一
        $batch = date('Ymd', strtotime('monday this week', $lastRevenueTime));
        if(empty($lastDayH)){
            //最后结算时间是周日18点后,lastDayH结算时间点是空，但需要在下周退邮件
            $nextWeekTime = strtotime($batch)+7*86400;
            if($now >= $nextWeekTime){//下周一后登录的直接退款邮件
                //获取柜台列表
                $shopCounterList = Static_Data::getStadiumShopCounterList(self::ISCOUNTER);
                $counterIds = array_column($shopCounterList, 'id');
                //获取柜台商品
                $playerShopCounterList = $this->redis->pipePlayerStadiumShopCounterList($this->uid, $batch, $counterIds, ['shop_id']);
                $playerShopIds = array_column($playerShopCounterList, 'shop_id');
                //获取玩家商品库存
                $playerShopList = $this->redis->pipePlayerStadiumShopList($this->uid, $batch, $playerShopIds, ['num','stock_level', 'create_time']);
                foreach ($playerShopList as $idx => $playerShopInfo) {
                    $shopId = $playerShopIds[$idx];
                    //库存
                    $leaveNum = (int)$playerShopInfo['num'];
                    if (empty($leaveNum)) {//没有库存
                        continue;
                    }
                    $leaveShopArr[$shopId] = $leaveNum;
                }
                //结算时间（这里解决跨周后再次结算时，一直时上周的结算时间导致到下周后新上商品无法结算(上面不结算跨周商品)）
                $this->redis->setPlayerStadium($this->uid, ['shop_revenue_last_time'=>$now], $this->playerExpireTime);
                //退款（跨周且不在结算期内走）
                $this->resetPlayerShop($batch, $leaveShopArr);
            }
            return false;
        }
        //获取柜台列表
        $shopCounterList = Static_Data::getStadiumShopCounterList(self::ISCOUNTER);
        $counterIds = array_column($shopCounterList, 'id');
        //获取柜台商品
        $playerShopCounterList = $this->redis->pipePlayerStadiumShopCounterList($this->uid, $batch, $counterIds, ['shop_id']);
        $playerShopIds = array_column($playerShopCounterList, 'shop_id');
        //获取玩家商品库存
        $playerShopList = $this->redis->pipePlayerStadiumShopList($this->uid, $batch, $playerShopIds, ['num','stock_level', 'create_time']);
        //区域
        $areaList = Static_Data::getStadiumAreaList(self::SHOP);
        if(empty($areaList[0])){
            return false;
        }
        $areaRow = $areaList[0];
        if($areaRow['type'] != self::SHOP_TYPE[0]){
            return false;
        }
        //计算购买数量
        $people = $this->getPeopleNum(0, 0);
        //本周营业额计算=初始营业额*(100+段位加成+广告加成)/100
        $weekShopRevenue = $this->getShopInitRevenue($people['capacity_num']);
        if(empty($weekShopRevenue)){
            return false;
        }
        //获取广告位
        $areaList = $this->getStadiumArea(self::COURTSHIP, 1);
        $areaIds = array_column($areaList, 'id');
        $playerSigningAdList = $this->redis->pipePlayerSigningAdValidTimeList($this->uid, $areaIds, 0 , 1);
        $validAreaAdIds = [];//签约本周及以后的所有广告的ID
        foreach ($playerSigningAdList as $idx => $playerSigningAdInfos){
            if(!empty($playerSigningAdInfos)){
                foreach ($playerSigningAdInfos as $adId=> $expireTime){
                    if($expireTime > strtotime($weekBatch)){
                        $validAreaAdIds[] = [$areaIds[$idx], $adId];
                    }
                }
            }
        }
        $validAdIds = [];
        if(!empty($validAreaAdIds)){
            //本周有效的
            $playerSigningList = $this->redis->pipePlayerSigningList($this->uid, $validAreaAdIds, ['period','signing_time','signing_end_time','revenue_season_num']);
            foreach ($playerSigningList as $idx => $playerSigningInfo){
                if(strtotime($weekBatch) >= $playerSigningInfo['signing_time'] && strtotime($weekBatch) < $playerSigningInfo['signing_end_time']){//有效期内的
                    $validAdIds[] = $validAreaAdIds[$idx][1];
                }
            }
        }
        //段位加成
        $playerSeasonLevel = M('User_Season')->getLevel($this->uid);
        $stadiumSeasonRow = Static_Data::getStadiumSeason($playerSeasonLevel);
        $seasonLevelRate = $stadiumSeasonRow['shop_profit_rate']??0;
        //获取当前等级
        $buildLevel = 1;
        $this->playerBuildValid($areaRow['id'], $areaRow, $buildLevel);
        $exchange = [];
        //加成(有效期的)
        $validPlayerBuffList = $this->getValidPlayerBuffList([
            self::STADIUM_BUFF_TYPE['shop_sell_price'],
            self::STADIUM_BUFF_TYPE['shop_buy_rate']
        ], strtotime(array_keys($lastDayH)[0]));//array_keys($lastDayH)[0]不会跨周，第一天有效则本赛季有效

        //增加临时售价
        $tmpSellPrice = 0;
        if(!empty($validPlayerBuffList[self::STADIUM_BUFF_TYPE['shop_sell_price']])){
            foreach ($validPlayerBuffList[self::STADIUM_BUFF_TYPE['shop_sell_price']] as $playerBuffRow){
                $tmpSellPrice += $playerBuffRow[0];
            }
        }
        //增加临时购买率
        $tmpBuyRate = 0;
        if(!empty($validPlayerBuffList[self::STADIUM_BUFF_TYPE['shop_buy_rate']])){
            foreach ($validPlayerBuffList[self::STADIUM_BUFF_TYPE['shop_buy_rate']] as $playerBuffRow){
                $tmpBuyRate += $playerBuffRow[0];
            }
        }

        foreach ($playerShopList as $idx => $playerShopInfo){
            $shopId = $playerShopIds[$idx];
            //库存
            $leaveNum = (int)$playerShopInfo['num'];
            if(empty($leaveNum)){//没有库存
                continue;
            }
            $shopRow = Static_Data::getStadiumShopInfo($shopId);
            if(empty($shopRow['state']) || $shopRow['type'] != self::GOODS_TYPE){
                continue;
            }
            //广告加成
            $adRate = 0;
            if(!empty($shopRow['ad_id']) && in_array($shopRow['ad_id'], $validAdIds) && !empty($shopRow['ad_rate'])){
                $adRate = $shopRow['ad_rate']??0;
            }
            //本周营业额
            $weekRevenue = intval($weekShopRevenue*(100+$seasonLevelRate+$adRate)/100);
            //获取进货时商店等级对应的价格率
            $playerShopStockLevel = $this->getShopLevelPriceRate((int)$playerShopInfo['stock_level']);
            $unitPriceRate = $shopRow['profit_base_rate'] + $playerShopStockLevel;
            foreach ($lastDayH as $day => $hs){//每日卖出
                if($leaveNum <= 0){//库存已卖完
                    continue;
                }
                $w = date('N', strtotime($day))-1;
                $rate = $dayRates[$w] ?? 0;
                //单价计算
                $unitPrice = $shopRow['price'];
                if(!empty($unitPriceRate)){//进货时等级价格率
                    $unitPrice = $unitPrice + ($unitPrice*$unitPriceRate/100);
                }
                $unitPrice = intval($unitPrice)+$tmpSellPrice;
                $daySellNum = 0;
                $dayRevenue = 0;
                //日浮动率
                foreach ($hs as $h){//每小时
                    if((strtotime($day)+$h*3600) <= $playerShopInfo['create_time']){//只能跑当前上架后的(防止后面上架的新品会在前面跑到)
                        continue;
                    }
                    if($leaveNum <= 0){//已卖完
                        break;
                    }
                    //浮动营业额率
                    $revenueRate = $rate;
                    $revenueMinRate = $params['shop']['revenue_min_rate']??0;
                    $revenueMaxRate = $params['shop']['revenue_max_rate']??0;
                    if(!empty($revenueMaxRate)){
                        //revenue_min_rate>=0不能设负数
                        $revenueRate += mt_rand(abs($revenueMinRate)*100, abs($revenueMaxRate)*100)/100;
                    }
                    //每小时卖出数量=本周营业额*(今日每小时营业额率+每小时营业额浮动率)/单价
                    $sellNum = intval(($weekRevenue * $revenueRate/100)/$unitPrice);
                    if(empty($sellNum)){
                        continue;
                    }
                    $sellNum = $sellNum + intval($sellNum * $tmpBuyRate/100);
                    if($sellNum > $leaveNum){//库存不足
                        $sellNum = $leaveNum;
                    }
                    $leaveNum -= $sellNum;
                    $daySellNum += $sellNum;
                    $leaveShopArr[$shopId] = $leaveNum;
                    //减库存
                    $this->redis->hincrPlayerStadiumShop($this->uid, $batch, $shopRow['id'], 'num', -$sellNum, $this->playerExpireTime);
                    $this->redis->hincrPlayerStadiumShop($this->uid, $batch, $shopRow['id'], 'sell_num', $sellNum, $this->playerExpireTime);
                    //总收益
                    $revenue = intval($sellNum * $unitPrice);
                    $dayRevenue += $revenue;
                    //每小时营收log
                    M('Common_Tracer')->trace(Model_Common_Tracer::PLAYER_STADIUM_SHOP_REVENUE, $this->uid, $revenue, $shopRow['id'], [$sellNum, $leaveNum, $h, $weekRevenue, $seasonLevelRate+$adRate]);
                }
                tt_reward_to_exchange([[Constant_Param::RESOURCE_TYPE_ADMISSION, 0, $dayRevenue]], $exchange);
                //日统计
                $this->redis->setPlayerStadiumShopRevenueDayHistory($this->uid, $day.$shopId, [
                    'title' => $shopRow['title'],
                    'unit_price' => $unitPrice,
                    'leave_num' => $leaveNum
                ], $this->playerExpireTime);
                $this->redis->hincrPlayerStadiumShopRevenueDayHistory($this->uid, $day.$shopId, 'revenue', $dayRevenue);
                $this->redis->hincrPlayerStadiumShopRevenueDayHistory($this->uid, $day.$shopId, 'sell_num', $daySellNum);
                //日营收
                $this->redis->incrPlayerStadiumRevenue($this->uid, $day, 'shop_revenue', $dayRevenue, $this->playerExpireTime);
                //当前赛季营收
                $nowWeek = date('Ymd',strtotime('monday this week', strtotime($day)));
                $this->redis->incrPlayerStadiumSeasonRevenue($this->uid, $nowWeek, 'revenue', $dayRevenue, $this->playerExpireTime);
            }
        }
        M('User_Player')->exchange($exchange, 1);
        //结算时间
        $this->redis->setPlayerStadium($this->uid, ['shop_revenue_last_time'=>$now], $this->playerExpireTime);
        //退款（跨周且在结算期内走）
        $this->resetPlayerShop($batch, $leaveShopArr);
        return true;
    }


    /**
     * [getShopLevelPriceRate 获取进货时商店的等级对应的商品价格率]
     * @param $buildLevel
     * @Author: Lvzhaoxing
     * @Time: 2024/3/22   11:17
     */
    private function getShopLevelPriceRate($buildLevel){
        $shopWeekLevelPrice = 0;
        for($i=$buildLevel; $i>=0; $i--){
            $counterRow = Static_Data::getStadiumShopCounterInfo($i);
            if(!empty($counterRow) && $counterRow['effect_type'] == 1){
                $shopWeekLevelPrice += $counterRow['effect_num'];
            }
        }
        return $shopWeekLevelPrice;
    }

    /**
     * [getShopCounterNum 获取已解锁的柜台]
     * @throws Exception
     * @param $isDelExitsShop是否剔除已存在商品的柜台
     * @Author: Lvzhaoxing
     * @Time: 2024/3/19   14:15
     */
    private function getShopCounterList(){
        $batch = tt_monday_date_format();
        $counterIds = $shopCounterIds=[];
        //区域
        $areaRow = $this->getStadiumArea(self::SHOP, self::SHOP_TYPE[0]);
        if(!empty($areaRow)){
            $areaRow = $areaRow[0];
            $buildLevel = 1;
            $this->playerBuildValid($areaRow['id'], $areaRow, $buildLevel);
            //获取柜台列表
            $shopCounterList = Static_Data::getStadiumShopCounterList(self::ISCOUNTER);
            foreach ($shopCounterList as $idx=> &$shopCounterRow){
                if($buildLevel >= $shopCounterRow['level']){
                    $counterIds[] = $shopCounterRow['id'];
                }
            }

            if(!empty($counterIds)){
                $delCounterIds = [];
                $playerShopList = $this->redis->pipePlayerStadiumShopCounterList($this->uid, $batch, $counterIds, ['shop_id']);
                foreach ($playerShopList as $idx => $playerShopInfo){
                    if(!empty($playerShopInfo['shop_id'])){
                        $delCounterIds[] = $counterIds[$idx];
                        $shopCounterIds[$counterIds[$idx]] = $playerShopInfo['shop_id'];
                    }
                }
                //剔除已有商品的柜台
                $counterIds = array_diff($counterIds, $delCounterIds);
            }
        }
        //未上架商品的柜台 ，商品对应柜台
        return [array_values($counterIds), $shopCounterIds];
    }

    /**
     * [resetPlayerShop 清理球馆商店未卖出的商品]
     * @param $resetBatch 结算所在的批次号
     * @param $leaveShopArr 剩余的商品ID=》库存
     * @Author: Lvzhaoxing
     * @Time: 2024/3/19   15:55
     */
    public function resetPlayerShop($resetBatch, $leaveShopArr){
        $batch = tt_monday_date_format(-1);
        if(!empty($resetBatch)){//指定周的上周
            $batch = $resetBatch;
        }
        $nowWeekBatch = tt_monday_date_format();
        if($batch == $nowWeekBatch){//不能退款当前周的
            return false;
        }
        if(empty($leaveShopArr)){//没有要回退的商品
            return false;
        }
        $lockKey = tt_create_rkey(array('LOCK:RESETPLAYERSHOP', $this->uid, $nowWeekBatch));
        if (!$this->addLock($lockKey, 7*86400, false)) {
            return false;
        }
        $playerStadiumInfo = $this->redis->getPlayerStadium($this->uid, ['shop_reset_batch']);
        if(!empty($playerStadiumInfo['shop_reset_batch']) && $resetBatch==$playerStadiumInfo['shop_reset_batch']){//已回退邮件
            return false;
        }
        //获取商品库存
        $shopIds = array_keys($leaveShopArr);
        $playerShopList = $this->redis->pipePlayerStadiumShopList($this->uid, $batch, $shopIds, ['stock_level']);
        $resetPriceArr = [];
        foreach ($playerShopList as $idx => $playerShopInfo){
            $leaveNum = $leaveShopArr[$shopIds[$idx]];
            if(empty($leaveNum)){//已卖光或未进货
                continue;
            }
            $shopRow = Static_Data::getStadiumShopInfo($shopIds[$idx]);
            //进货时的商店等级
            $shopId = $shopIds[$idx];
            $resetPrice = intval($leaveNum * $shopRow['price']);
            $resetPriceArr[$shopId] = $resetPrice;
        }
        if(!empty($resetPriceArr)){
            foreach ($resetPriceArr as $shopId => $price){
                $shopRow = Static_Data::getStadiumShopInfo($shopId);
                if(empty($shopRow) || empty($shopRow['state'])){
                    continue;
                }
                $content = [$shopRow['title'], $price];
                //发放邮件
                $messageRow = Static_Data::getMessageById(Constant_Param::MESSAGE_STADIUM_SHOP);
                M('User_Message')->createPlayerMessage($messageRow, $content, 0, 0, [[Constant_Param::RESOURCE_TYPE_ADMISSION, 0, $price, Constant_Param::MESSAGE_STADIUM_SHOP]]);
            }
            $this->redis->setPlayerStadium($this->uid, ['shop_reset_batch'=>$resetBatch], $this->playerExpireTime);
        }
        return true;
    }

    /**
     * [getShopInitRevenue 商店 根据容纳人数获取周营业额]
     * @param $capacityNum
     * @Author: Lvzhaoxing
     * @Time: 2024/4/3   13:49
     */
    private function getShopInitRevenue($capacityNum){
        $result = 0;
        $shopCapacityList = Static_Data::getStadiumShopCapacityList();
        foreach ($shopCapacityList as $item) {
            if ($capacityNum >= $item['start_num'] && $capacityNum <= $item['end_num']) {
                // 如果给定数值 A 在某个区间的范围内，则返回该区间对应的 num 值
                $result = $item['admission_num'];
                break;
            }
        }
        if(empty($result)){//超出范围取最后一个
            $result = end($shopCapacityList)['admission_num'];
        }
        return $result;
    }

    /**
     * [getRecruitTypeList 获取招聘类型列表]
     * @Author: Lvzhaoxing
     * @Time: 2024/7/30   17:43
     */
    public function getRecruitTypeList(){
        $now = tt_time();
        $recruitList = Static_Data::getStadiumRecruitList();
        $recruitIds = array_column($recruitList, 'id');
        //本期批次号（每个类型招聘不同）
        $playerRecruitBatchList = $this->redis->pipePlayerStadiumRecruitBatch($this->uid, $recruitIds, ['batch']);
        //获取招聘倒计时
        $recruitArr = [];
        foreach ($playerRecruitBatchList as $idx => $playerRecruitBatchInfo){
            $recruitArr[] = [$recruitIds[$idx], $playerRecruitBatchInfo['batch']];
        }

        //应聘的所有人员ID(池子里的所有人)
        $playerPeopleIds = $this->redis->pipePlayerStadiumRecruitPeopleIds($this->uid, $recruitIds);

        $playerRecruitTimeList = $this->redis->pipePlayerStadiumRecruitTime($this->uid, $recruitArr, ['end_time','cancel_time','cancel_sign_time']);
        foreach ($recruitList as $idx => $recruitRow){
            $recruitEndTime = (int)$playerRecruitTimeList[$idx]['end_time'];//0表示未开始
            $cancelTime = (int)$playerRecruitTimeList[$idx]['cancel_time'];//0表示未取消
            $cancelSignTime = (int)$playerRecruitTimeList[$idx]['cancel_sign_time'];//0表示未取消签约
            $recruitEndTime = $recruitEndTime;
            if(!empty($cancelTime) || !empty($cancelSignTime)){//结束招聘或结束签约
                $recruitEndTime = 0;
            }
            $recruitList[$idx]['recruit_end_time'] = $recruitEndTime;
            //获取人数
            $peopleList = Static_Data::getStadiumRecruitPeopleList($recruitRow['id']);
            /**
             * 剩余应聘人数不足以够本次招聘时不能招聘
             */
            $validPeopleList = [];
            $peopleIds = [];
            foreach ($peopleList as $peopleRow){
                if(!empty($peopleRow['weight']) || (!empty($peopleRow['is_rare']) && !empty($peopleRow['rare_weight']))){//没有权重的人不能算
                    $peopleIds[] = $peopleRow['id'];
                    $rewardInfo = Static_Data::getRewardDetailInfo($peopleRow['reward_detail_id']);
                    $peopleRow['reward_info'] = tt_get_view_rewards($rewardInfo['awards']);
                    $validPeopleList[] = $peopleRow;
                }
            }
            $recruitList[$idx]['people_list'] = $validPeopleList;
            if(empty($recruitEndTime) || !empty($cancelTime) || !empty($cancelSignTime)){//取消招聘
                $recruitList[$idx]['schedule'] = 0;//未开始招聘
                //剩余可用人员
                $peopleDiffList = array_diff($peopleIds, $playerPeopleIds[$idx]);
                if($recruitRow['min_people'] > count($peopleDiffList)){//人数不够
                    $recruitList[$idx]['schedule'] = 3;//不能招聘
                }else{
                    //剩余可用人员最高的品质
                    $peopleQuality = [];
                    foreach ($peopleList as $peopleRow){
                        if(in_array($peopleRow['id'], $peopleDiffList)){
                            $peopleQuality[] = $peopleRow['quality'];
                        }
                    }
                    $maxQuality = max($peopleQuality);
                    if($recruitRow['max_quality'] < $maxQuality) {//品质不够
                        $recruitList[$idx]['schedule'] = 3;//不能招聘
                    }
                }
            }else if($recruitEndTime >= $now){
                $recruitList[$idx]['schedule'] = 1;//招聘中
            }else{
                $recruitList[$idx]['schedule'] = 2;//招聘结束（有名单）
            }
        }
        //获取签约的人员
        $signPeopleIds = [];
        foreach (self::RECRUIT_PEOPLE_TYPE as $type) {
            $peopleIds = $this->redis->getPlayerStadiumRecruitSignPeopleIds($this->uid, $type);
            $signPeopleIds = array_merge($signPeopleIds, $peopleIds);
            $peopleIds = $this->redis->getPlayerStadiumRecruitCandidateSignPeopleIds($this->uid, $type);
            $signPeopleIds = array_merge($signPeopleIds, $peopleIds);
        }

        //工作人员查看时间
        $playerStadiumInfo = redis('StadiumFlag')->getPlayerFlagTime($this->uid, ['stadium_worker_view']);
        Redis('StadiumFlag')->setPlayerFlagTime($this->uid, ['stadium_worker_view'=>$now], $this->playerExpireTime);
        M('User_Flag')->triggerFlag($this->uid, 'stadium', []);
        //首次引导使用
        return ['list'=>$recruitList, 'stadium_worker_view'=>(int)$playerStadiumInfo['stadium_worker_view'], 'sign_people_ids'=>$signPeopleIds];
    }

    /**
     * [pubRecruit 发布招聘]
     * @param $recruitId
     * @Author: Lvzhaoxing
     * @Time: 2024/8/1   17:52
     */
    public function pubRecruit($recruitId){
        //球馆状态
        if(!$this->getStadiumOpenStatus()){
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $this->addLock();
        $now = tt_time();
        $recruitRow = Static_Data::getStadiumRecruit($recruitId);
        if(empty($recruitRow) || empty($recruitRow['state'])){
            E(Constant_Status::STADIUM_RECRUIT_END);
        }
        //本期批次号
        $playerRecruitBatchInfo = $this->redis->getPlayerStadiumRecruitBatch($this->uid, $recruitId, ['batch']);
        $prePeriod = intval($playerRecruitBatchInfo['batch']);
        $period = $prePeriod+1;
        //解锁条件
        $playerInfo = Redis('Player')->getPlayerById($this->uid, ['vip']);
        if($recruitRow['vip_level'] > (int)$playerInfo['vip']){
            E(Constant_Status::CP_CARD_VIP_REWARD_LEVEL_NOT_ENOUGH);
        }
        //玩家段位
        $playerMaxSeason = M('User_Season')->getLevel($this->uid, 'max_level');
        if($recruitRow['season_level'] > $playerMaxSeason){
            E(Constant_Status::STADIUM_SEASON_LIMIT);
        }
        //上期招聘是否已结束
        $playerRecruitTimeInfo = $this->redis->getPlayerStadiumRecruitTime($this->uid, $recruitId, $prePeriod, ['end_time','cancel_time']);
        if((int)$playerRecruitTimeInfo['end_time'] > $now && empty($playerRecruitTimeInfo['cancel_time'])){
            E(Constant_Status::STADIUM_RECRUITING);
        }
        //应聘的所有人员ID(池子里的所有人)
        $playerPeopleIds = $this->redis->getPlayerStadiumRecruitPeopleIds($this->uid, $recruitId);
        //获取人数
        $peopleList = Static_Data::getStadiumRecruitPeopleList($recruitId);
        $peopleIds = [];
        foreach ($peopleList as $peopleRow){
            if(!empty($peopleRow['weight']) || (!empty($peopleRow['is_rare']) && !empty($peopleRow['rare_weight']))){//没有权重的人不能算
                $peopleIds[] = $peopleRow['id'];
            }
        }
        //剩余可用人员
        $peopleDiffList = array_diff($peopleIds, $playerPeopleIds);
        if($recruitRow['min_people'] > count($peopleDiffList)){//人数不够
            E(Constant_Status::STADIUM_RECRUIT_APPLICATION_PEOPLE_NOT_EXIST);
        }
        //招聘批次+1
        $this->redis->hincrPlayerStadiumRecruitBatch($this->uid, $recruitId, 1, $this->playerExpireTime);
        //招聘时长
        $this->redis->setPlayerStadiumRecruitTime($this->uid, $recruitId, $period, ['create_time'=>tt_time(),'end_time'=>$now+$recruitRow['recruit_time']], $this->playerExpireTime);
        //扣除资源
        $exchange = [];
        $award = [[$recruitRow['cost_type'], 0, $recruitRow['cost_num']]];
        tt_cost_to_exchange($award, $exchange);
        M('Common_Tracer')->setArgs(array(3 => $recruitId));
        $result =  M('User_Player')->exchange($exchange);
        return ['exchange' => $result];
    }

    /**
     * [recruitPeopleList 获取应聘名单]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2024/8/1   14:09
     */
    public function recruitPeopleList($recruitId){
        $now = tt_time();
        $recruitRow = Static_Data::getStadiumRecruit($recruitId);
        if(empty($recruitRow) || empty($recruitRow['state'])){
            E(Constant_Status::STADIUM_RECRUIT_END);
        }
        //本期批次号
        $playerRecruitBatchInfo = $this->redis->getPlayerStadiumRecruitBatch($this->uid, $recruitId, ['batch']);
        $period = intval($playerRecruitBatchInfo['batch']);
        //解锁条件
        $playerInfo = Redis('Player')->getPlayerById($this->uid, ['vip']);
        if($recruitRow['vip_level'] > (int)$playerInfo['vip']){
            E(Constant_Status::CP_CARD_VIP_REWARD_LEVEL_NOT_ENOUGH);
        }
        //玩家段位
        $playerMaxSeason = M('User_Season')->getLevel($this->uid, 'max_level');
        if($recruitRow['season_level'] > $playerMaxSeason){
            E(Constant_Status::STADIUM_SEASON_LIMIT);
        }
        $playerRecruitTimeInfo = $this->redis->getPlayerStadiumRecruitTime($this->uid, $recruitId, $period, ['end_time']);
        if(empty($playerRecruitTimeInfo['end_time'])){//没有招聘
            E(Constant_Status::STADIUM_RECRUIT_END);
        }
        $exTime = (int)$playerRecruitTimeInfo['end_time'] - $now;//剩余时长
        if($exTime > 0){//招聘中
            E(Constant_Status::STADIUM_RECRUITING);
        }
        $isJoinSeason = 1;
        $joinInfo = M('User_Season')->getMyPeriod();
        if (!($joinInfo['period'] && !$joinInfo['is_over'])) {
            $isJoinSeason = 0;
        }
        //总签约个数
        $jlPeopleIds = $this->redis->getPlayerStadiumRecruitSignPeopleIds($this->uid, self::RECRUIT_PEOPLE_TYPE[0]);
        $jlCount = count($jlPeopleIds);
        $lldPeopleIds = $this->redis->getPlayerStadiumRecruitSignPeopleIds($this->uid, self::RECRUIT_PEOPLE_TYPE[1]);
        $lldCount = count($lldPeopleIds);
        //获取本期招聘名单
        $playerRecruitPeopleIds = $this->redis->getPlayerStadiumRecruitPeriodPeopleIds($this->uid, $recruitId, $period);
        $list = [];
        if(empty($playerRecruitPeopleIds)){//创建名单
            $peopleList = $this->createRecruitPeople($recruitId, $period);
            foreach ($peopleList as $idx => $peopleRow){
                $peopleRow['season_1_start_time'] = strtotime($joinInfo['period']);
                $peopleRow['season_1_end_time'] = strtotime($joinInfo['period'])+7*86400-1;
                $peopleRow['season_2_start_time'] = strtotime($joinInfo['period']);
                $peopleRow['season_2_end_time'] = strtotime($joinInfo['period'])+2*7*86400-1;
                $list[$idx]['people_info'] = $peopleRow;
                $list[$idx]['sign_info'] = [];
            }
        }else{
            $playerRecruitInfo = $this->redis->getPlayerStadiumRecruit($this->uid, $recruitId, $period, $playerRecruitPeopleIds[0], ['end_time']);
            if(!empty($playerRecruitInfo['end_time'])){//已结束本期签约
                E(Constant_Status::STADIUM_RECRUIT_END);
            }
            //获取本期签约人员名单
            $playerPeriodSignPeopleIds = $this->redis->getPlayerStadiumRecruitPeriodSignPeopleIds($this->uid, $recruitId, $period);
            //签约信息
            $playerRecruitSignList = $this->redis->pipePlayerStadiumRecruitSign($this->uid, $playerRecruitPeopleIds, ['sign_start_time','sign_end_time', 'dismissed_time']);
            $recruitList = [];
            foreach ($playerRecruitSignList as $idx => $playerSignInfo){
                $peopleRow = Static_Data::getStadiumRecruitPeopleInfo($playerRecruitPeopleIds[$idx]);
                if(!in_array($peopleRow['id'], $playerPeriodSignPeopleIds)){//要签约的人,本批次未签约时签约数据为空(之前签约过)
                    $playerSignInfo = [];
                }
                $recruitList[$idx]['sign_info'] = $playerSignInfo;
                //取普通职员加成数值
                $rewardInfo = Static_Data::getRewardDetailInfo($peopleRow['reward_detail_id']);
                $peopleRow['reward_info'] = tt_get_view_rewards($rewardInfo['awards']);
                $peopleRow['season_1_start_time'] = strtotime($joinInfo['period']);
                $peopleRow['season_1_end_time'] = strtotime($joinInfo['period'])+7*86400-1;
                $peopleRow['season_2_start_time'] = strtotime($joinInfo['period']);
                $peopleRow['season_2_end_time'] = strtotime($joinInfo['period'])+2*7*86400-1;
                $recruitList[$idx]['people_info'] = $peopleRow;
            }
            $list = $recruitList;
        }
        return ['list'=>$list, 'is_join_season'=>$isJoinSeason];
    }

    /**
     * [createRecruitPeople 生成招聘名单]
     * @Time: 2024/8/1   14:14
     */
    private function createRecruitPeople($recruitId, $period){
        $this->addLock();
        $now = tt_time();
        $recruitRow = Static_Data::getStadiumRecruit($recruitId);
        //获取所有招聘名单
        $peopleList = Static_Data::getStadiumRecruitPeopleList($recruitId);
        $peopleIds = array_column($peopleList, 'id');
        //签约人员+候选人员
        $playerPeopleIds = [];
        foreach (self::RECRUIT_PEOPLE_TYPE as $type){
            $playerCandidateSignPeopleIds = $this->redis->getPlayerStadiumRecruitCandidateSignPeopleIds($this->uid, $type);
            foreach ($playerCandidateSignPeopleIds as $peopleId){
                $playerPeopleIds[] = $peopleId;
            }
            $playerSignPeopleIds = $this->redis->getPlayerStadiumRecruitSignPeopleIds($this->uid, $type);
            foreach ($playerSignPeopleIds as $peopleId){
                $playerPeopleIds[] = $peopleId;
            }
        }
        foreach ($peopleList as $idx => $peopleRow){
            if(in_array($peopleRow['id'], $playerPeopleIds)){
                unset($peopleList[$idx]);
                continue;
            }
            $rewardInfo = Static_Data::getRewardDetailInfo($peopleRow['reward_detail_id']);
            $peopleList[$idx]['reward_info'] = tt_get_view_rewards($rewardInfo['awards']);
        }
        $peopleList = array_values($peopleList);
        //招聘手气值
        $playerRecruitBatchInfo = $this->redis->getPlayerStadiumRecruitBatch($this->uid, $recruitId, ['bingo']);
        $playerRecruitBingo = (int)$playerRecruitBatchInfo['bingo'];
        //招聘人数
        $validPeopleList = [];
        $weights = array_column($peopleList, 'weight');
        $rareWeights = array_column($peopleList, 'rare_weight');
        if((array_sum($weights)+array_sum($rareWeights)) <= 0){
            E(Constant_Status::STADIUM_RECRUIT_APPLICATION_PEOPLE_NOT_EXIST);
        }
        $recruitPeopleNum = rand($recruitRow['min_people'], $recruitRow['max_people']);
        for($i=0; $i<$recruitPeopleNum; $i++){
            if($playerRecruitBingo >= $recruitRow['bingo']){
                $idx = tt_random_by_weight($rareWeights, 1);
                if($idx < 0) {//防止没有稀有
                    $idx = tt_random_by_weight($weights, 1);
                }
                if($idx <0){
                    continue;
                }
                $playerRecruitBingo = 0;//重置手气值
            }else{
                $idx = tt_random_by_weight($weights, 1);
                if($idx <0){
                    continue;
                }
                $playerRecruitBingo ++;
            }
            $validPeopleList[] = $peopleList[$idx];
            //添加本次招聘人员id集合
            $this->redis->setPlayerStadiumRecruitPeriodPeopleIds($this->uid, $recruitId, $period, $peopleList[$idx]['id'], $this->playerExpireTime);
            //添加招聘人员id集合
            $this->redis->setPlayerStadiumRecruitPeopleIds($this->uid, $recruitId, $peopleList[$idx]['id'], $this->playerExpireTime);
            //保存招聘人员记录
            $this->redis->setPlayerStadiumRecruit($this->uid, $recruitId, $period, $peopleList[$idx]['id'], ['create_time'=>$now], $this->playerExpireTime);
            unset($peopleList[$idx], $rareWeights[$idx], $weights[$idx]);//剔除刚选中的
            if(empty($peopleList)){//防止没有可选人员(招聘人员不足)
                break;
            }
        }
        if(empty($validPeopleList)){
            E(Constant_Status::STADIUM_RECRUIT_APPLICATION_PEOPLE_NOT_EXIST);
        }
        //保存手气值
        $this->redis->setPlayerStadiumRecruitBatch($this->uid, $recruitId, ['bingo'=>$playerRecruitBingo], $this->playerExpireTime);
        //移除上一次数据
        $this->remOldPeriodRecruit($recruitId, $period-1);
        return tt_array_sort($validPeopleList, 'id', 'SORT_ASC');
    }

    /**
     * [remOldPeriodRecruit 清理上一次招聘数据]
     * @param $period
     * @Author: Lvzhaoxing
     * @Time: 2024/8/2   18:06
     */
    private function remOldPeriodRecruit($recruitId, $period){
        $this->redis->delPlayerStadiumRecruitTime($this->uid, $recruitId, $period);
        $this->redis->delPlayerStadiumRecruitPeriodPeopleIds($this->uid, $recruitId, $period);
    }


    /**
     * [cancelRecruit 取消招聘]
     * @Author: Lvzhaoxing
     * @Time: 2024/8/1   13:31
     */
    public function cancelRecruit($recruitId){
        //球馆状态
        if(!$this->getStadiumOpenStatus()){
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $this->addLock();
        $now = tt_time();
        $recruitRow = Static_Data::getStadiumRecruit($recruitId);
        if(empty($recruitRow) || empty($recruitRow['state']) || empty($recruitRow['cancel_rate'])){
            E(Constant_Status::PARAM_ERROR);
        }

        //本期批次号
        $playerRecruitBatchInfo = $this->redis->getPlayerStadiumRecruitBatch($this->uid, $recruitId, ['batch']);
        $period = intval($playerRecruitBatchInfo['batch']);

        $playerRecruitTimeInfo = $this->redis->getPlayerStadiumRecruitTime($this->uid, $recruitId, $period, ['end_time']);
        $exTime = (int)$playerRecruitTimeInfo['end_time'] - $now;//剩余时长
        if($exTime <= 0){//已完成
            E(Constant_Status::STADIUM_RECRUIT_END);
        }
        //结束招聘
        $this->redis->setPlayerStadiumRecruitTime($this->uid, $recruitId, $period, ['cancel_time' => $now], $this->playerExpireTime);
        //计算返还资源
        $exchange = [];
        $award = [[$recruitRow['cost_type'], 0, intval($recruitRow['cost_num']*$recruitRow['cancel_rate']/100)]];
        M('Common_Tracer')->setArgs(array(3 => $recruitId));
        tt_reward_to_exchange($award, $exchange);
        $result =  M('User_Player')->exchange($exchange);
        return ['cancel_cost' => intval($recruitRow['cost_num']*$recruitRow['cancel_rate']/100), 'exchange'=>$result];
    }

    /**
     * [revRecruit 加速招聘]
     * @param $stadiumAreaId
     * @return array
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/8/1   13:58
     */
    public function revRecruit($recruitId){
        //球馆状态
        if(!$this->getStadiumOpenStatus()){
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $this->addLock();
        $now = tt_time();
        $recruitRow = Static_Data::getStadiumRecruit($recruitId);
        if(empty($recruitRow) || empty($recruitRow['state']) || empty($recruitRow['cancel_rate'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $areaList = $this->getStadiumArea(self::WORKING, self::RECRUIT_PEOPLE_TYPE[0]);
        if(empty($areaList)){
            E(Constant_Status::PARAM_ERROR);
        }
        $areaInfo = array_shift($areaList);
        //本期批次号
        $playerRecruitBatchInfo = $this->redis->getPlayerStadiumRecruitBatch($this->uid, $recruitId, ['batch']);
        $period = intval($playerRecruitBatchInfo['batch']);
        $playerRecruitTimeInfo = $this->redis->getPlayerStadiumRecruitTime($this->uid, $recruitId, $period, ['end_time','cancel_time']);
        $exTime = (int)$playerRecruitTimeInfo['end_time'] - $now;//剩余时长
        //上一次建造是否已完成
        if($exTime <= 0 || !empty($playerRecruitTimeInfo['cancel_time'])){//已完成
            E(Constant_Status::STADIUM_RECRUIT_END);
        }
        //修改完成时间
        $this->redis->setPlayerStadiumRecruitTime($this->uid, $recruitId, $period, ['end_time'=>$now-1], $this->playerExpireTime);//这里需要-1秒，同一秒内请求列表状态不会变
        //计算扣资源
        $exchange = [];
        M('Common_Tracer')->setArgs(array(4 => $recruitId));
        tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_DIAMOND, 0, intval(ceil($exTime/3600)*$recruitRow['rev_cost_num'])]], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        M('User_Flag')->triggerFlag($this->uid, 'stadium', ['stadium_id'=>$areaInfo['stadium_id'],'type'=>0, 'flag'=>1]);
        return ['exchange'=>$exchangeResult];
    }




    /**
     * [overRecruitSign 结束本期招聘签约]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2024/8/1   15:47
     */
    public function overRecruitSign($recruitId){
        //球馆状态
        if(!$this->getStadiumOpenStatus()){
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $this->addLock();
        $now = tt_time();
        $recruitRow = Static_Data::getStadiumRecruit($recruitId);
        if(empty($recruitRow) || empty($recruitRow['state'])){
            E(Constant_Status::STADIUM_RECRUIT_END);
        }
        //本期批次号
        $playerRecruitBatchInfo = $this->redis->getPlayerStadiumRecruitBatch($this->uid, $recruitId, ['batch']);
        $period = intval($playerRecruitBatchInfo['batch']);
        //取消签约时间
        $this->redis->setPlayerStadiumRecruitTime($this->uid, $recruitId, $period, ['cancel_sign_time'=>$now], $this->playerExpireTime);
        //获取本期招聘人员名单
        $playerRecruitPeopleIds = $this->redis->getPlayerStadiumRecruitPeriodPeopleIds($this->uid, $recruitId, $period);
        if(!empty($playerRecruitPeopleIds)){
            $playerPeriodSignPeopleIds = $this->redis->getPlayerStadiumRecruitPeriodSignPeopleIds($this->uid, $recruitId, $period);
            foreach ($playerRecruitPeopleIds as $playerRecruitPeopleId){
                //将上述人员置为已结束本次招聘
                $this->redis->setPlayerStadiumRecruit($this->uid, $recruitId, $period, $playerRecruitPeopleId, ['end_time'=>$now], $this->playerExpireTime);
                if(!in_array($playerRecruitPeopleId, $playerPeriodSignPeopleIds)){
                    //剔除未签约的应聘人员
                    $this->redis->remPlayerStadiumRecruitPeopleIds($this->uid, $recruitId, $playerRecruitPeopleId);
                }
            }
        }
        return $recruitRow;
    }

    /**
     * [recruitSign 应聘人员签约]
     * @param $peopleId
     * @param $seasonNum 签约赛季数
     * @Author: Lvzhaoxing
     * @Time: 2024/8/1   16:01
     */
    public function recruitSign($peopleId, int $seasonNum){
        //球馆状态
        if(!$this->getStadiumOpenStatus()){
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $joinInfo = M('User_Season')->getMyPeriod();
        if (!($joinInfo['period'] && !$joinInfo['is_over'])) {
            E(Constant_Status::STADIUM_SEASON_UN);//未加入赛季
        }
        $this->addLock();
        $now = tt_time();
        $peopleRow = Static_Data::getStadiumRecruitPeopleInfo($peopleId);
        if(empty($peopleRow)){
            E(Constant_Status::STADIUM_RECRUIT_PEOPLE_NOT_EXIST);
        }
        $recruitRow = Static_Data::getStadiumRecruit($peopleRow['recruit_id']);
        if(empty($recruitRow) || empty($recruitRow['state'])){
            E(Constant_Status::STADIUM_RECRUIT_END);
        }
        $areaInfo = $this->getStadiumArea(self::WORKING, self::RECRUIT_PEOPLE_TYPE[0])[0];
        $recruitId = $recruitRow['id'];
        //本期批次号
        $playerStadiumInfo = $this->redis->getPlayerStadium($this->uid, ['unlock_manage_num','unlock_cheerleading_num']);
        $playerRecruitBatchInfo = $this->redis->getPlayerStadiumRecruitBatch($this->uid, $recruitId, ['batch']);
        $period = intval($playerRecruitBatchInfo['batch']);
        //获取本期招聘人员名单
        $recruitPeopleIds = $this->redis->getPlayerStadiumRecruitPeriodPeopleIds($this->uid, $recruitId, $period);
        if(!in_array($peopleId, $recruitPeopleIds)){
            E(Constant_Status::STADIUM_RECRUIT_PEOPLE_NOT_EXIST);
        }
        //是否已签约过
        $playerSignPeopleIds = $this->redis->getPlayerStadiumRecruitSignPeopleIds($this->uid, $peopleRow['type']);
        if(in_array($peopleId, $playerSignPeopleIds)) {
            E(Constant_Status::STADIUM_RECRUIT_PEOPLE_SIGNEND);
        }
        //是否已在候选列表
        $playerCandidateSignPeopleIds = $this->redis->getPlayerStadiumRecruitCandidateSignPeopleIds($this->uid, $peopleRow['type']);
        if(in_array($peopleId, $playerCandidateSignPeopleIds)) {
            E(Constant_Status::STADIUM_RECRUIT_PEOPLE_SIGNEND);
        }

        $nowSeasonTime = strtotime($joinInfo['period']);
        //招聘人数是否已满，如果满了只能调用替换岗位接口
        $playerUnlockNum = 0;
        if($peopleRow['type'] == 1){//经理
            $playerUnlockNum = (int)$playerStadiumInfo['unlock_manage_num'];
        }else if($peopleRow['type'] == 2){//啦啦队
            $playerUnlockNum = (int)$playerStadiumInfo['unlock_cheerleading_num'];
        }
        //保存签约数据(已签约过的记录不能改变position)
        $data = ['sign_time'=>$now, 'sign_start_time'=>$nowSeasonTime, 'sign_end_time'=> ($nowSeasonTime + $seasonNum * 86400 * 7)-1, 'dismissed_time'=>0];
        if(empty($playerSignPeopleIds)){//添加经理或队长
            //第一个必定是经理或队长
            $data['position'] = 1;
            //队长需要拿管理者加成
            $peopleRow['reward_detail_id'] = $peopleRow['manage_reward_detail_id'];
            $this->redis->setPlayerStadiumRecruitPeopleManagement($this->uid, $peopleRow['type'], $peopleId, $this->playerExpireTime);
        }else{
            $data['position'] = count($playerSignPeopleIds)+1;
        }
        //扣除签约费用
        $exchange = [];
        M('Common_Tracer')->setArgs(array(3 => $recruitId, 4 => $peopleId));
        tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $peopleRow['season_'.$seasonNum.'_price']]], $exchange);
        if((count($playerSignPeopleIds)+1) > $playerUnlockNum){//职位数量不足,仍到候选列表中
            //获取候选人数
            $data['position'] = count($playerCandidateSignPeopleIds);
            //添加候选人名单
            $this->addCandidateSign($peopleRow, $period, $data, $exchange);
            $result = M('User_Player')->exchange($exchange);
            $flagData = ['candidate'=>1];
        }else{
            //添加签约人员名单
            $this->addSign($peopleRow, $period, $data, $exchange);
            $result = M('User_Player')->exchange($exchange);
            //添加签约buff
            $this->redis->setPlayerStadiumRecruitSign($this->uid, $peopleRow['id'], ['player_stadium_buff_id'=>$this->stadiumBuffId], $this->playerExpireTime);
            $flagData = ['formal'=>1];
        }
        $this->setPlayerEvent(7, true);
        M('User_Flag')->triggerFlag($this->uid, 'stadium', ['stadium_id'=>$areaInfo['stadium_id'],'type'=>$peopleRow['type'], 'flag'=>$flagData]);
        return ['exchange' => $result];
    }

    /**
     * [addCandidateSign 添加候选人信息]
     * @param $peopleRow 候选人信息
     * @param $period //应聘人员直接签约的有值，通过候选签约的=0
     * @param $data 候选人签约信息
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/8/21   11:27
     */
    private function addCandidateSign($peopleRow, $period, $data, &$exchange){
        $now = tt_time();
        //候选人数是否达到上限
        $playerCandidateSignPeopleIds = $this->redis->getPlayerStadiumRecruitCandidateSignPeopleIds($this->uid, $peopleRow['type']);
        $params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STADIUM_BUY_RATE, true);
        $playerUnlockNum = 0;
        if($peopleRow['type'] == 1){//经理
            $playerUnlockNum = (int)$params['recruit']['manage_pit_num']??10;
        }else if($peopleRow['type'] == 2){//啦啦队
            $playerUnlockNum = (int)$params['recruit']['cheerleading_pit_num']??10;
        }
        if((count($playerCandidateSignPeopleIds)+1) > $playerUnlockNum){//候选人数量达到上限
            E(Constant_Status::STADIUM_RECRUIT_SIGN_CANDIDATE_LESS);
        }
        //添加候选人信息
        $this->redis->setPlayerStadiumRecruitCandidateSign($this->uid, $peopleRow['id'], $data, $this->playerExpireTime);
        //添加候选人ID集合
        $this->redis->setPlayerStadiumRecruitCandidateSignPeopleIds($this->uid, $peopleRow['type'], $peopleRow['id'], $this->playerExpireTime);
        if(!empty($period)) {
            //本期签约人员
            $this->redis->setPlayerStadiumRecruitPeriodSign($this->uid, $peopleRow['recruit_id'], $period, $peopleRow['id'], ['sign_time' => $now], $this->playerExpireTime);
            //本期签约人员id集合
            $this->redis->setPlayerStadiumRecruitPeriodSignPeopleIds($this->uid, $peopleRow['recruit_id'], $period, $peopleRow['id'], $this->playerExpireTime);
        }else{//剔除签约列表
            $this->redis->remPlayerStadiumRecruitSignPeopleIds($this->uid, $peopleRow['type'], $peopleRow['id']);
            //老员工设为解约
            $this->redis->setPlayerStadiumRecruitSign($this->uid, $peopleRow['id'], ['dismissed_time'=>$now], $this->playerExpireTime);
        }
    }

    /**
     * [addSign 添加签约信息]
     * @param $peopleRow
     * @param $period  //应聘人员直接签约的有值，通过候选签约的=0
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2024/8/21   11:34
     */
    private function addSign($peopleRow, $period, $data, &$exchange){
        $now = tt_time();
        //添加效果
        $rewardRow = Static_Data::getRewardDetailInfo($peopleRow['reward_detail_id']);//这里的reward_detail_id可能已被外面重新赋值manage_reward_detail_id的值
        tt_reward_to_exchange($rewardRow['awards'], $exchange);
        $this->redis->setPlayerStadiumRecruitSign($this->uid, $peopleRow['id'], $data, $this->playerExpireTime);
        //签约人员id集合
        $this->redis->setPlayerStadiumRecruitSignPeopleIds($this->uid, $peopleRow['type'], $peopleRow['id'], $this->playerExpireTime);
        if(!empty($period)){
            //本期签约人员
            $this->redis->setPlayerStadiumRecruitPeriodSign($this->uid, $peopleRow['recruit_id'], $period, $peopleRow['id'], ['sign_time'=>$now],$this->playerExpireTime);
            //本期签约人员id集合
            $this->redis->setPlayerStadiumRecruitPeriodSignPeopleIds($this->uid, $peopleRow['recruit_id'], $period, $peopleRow['id'], $this->playerExpireTime);
        }else{//通过候选进来的，需要剔除候选名单
            $this->redis->remPlayerStadiumRecruitCandidateSignPeopleIds($this->uid, $peopleRow['type'], $peopleRow['id']);
            //设候选人解约时间
            $this->redis->setPlayerStadiumRecruitCandidateSign($this->uid, $peopleRow['id'], ['dismissed_time'=>$now], $this->playerExpireTime);
        }
    }

    /**
     * [recruitPeopleReplace 转正替换名单]
     * @param $recruitId
     * @param $signPeopleId  新员工
     * @param $oldPeopleId 老员工(被替换的员工)
     * @Author: Lvzhaoxing
     * @Time: 2024/8/2   10:34
     */
    public function recruitPeopleReplace($signPeopleId, $oldPeopleId){
        //球馆状态
        if(!$this->getStadiumOpenStatus()){
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $joinInfo = M('User_Season')->getMyPeriod();
        if (!($joinInfo['period'] && !$joinInfo['is_over'])) {
            E(Constant_Status::STADIUM_SEASON_UN);//未加入赛季
        }
        $this->addLock();

        //检测人员是否存在
        $signPeopleRow = Static_Data::getStadiumRecruitPeopleInfo($signPeopleId);
        if(empty($signPeopleRow)){
            E(Constant_Status::STADIUM_RECRUIT_PEOPLE_NOT_EXIST);
        }
        $replacedPeopleRow = Static_Data::getStadiumRecruitPeopleInfo($oldPeopleId);
        if(empty($replacedPeopleRow)){
            E(Constant_Status::STADIUM_RECRUIT_PEOPLE_NOT_RESIGN);
        }
        //签约人员和被替换的人员是否是同一类型
        if($signPeopleRow['type'] != $replacedPeopleRow['type']){
            E(Constant_Status::STADIUM_RECRUIT_PEOPLE_NOT_SIGN);
        }
        //签约人员是否是备选人员
        $playerCandidateSignPeopleIds = $this->redis->getPlayerStadiumRecruitCandidateSignPeopleIds($this->uid, $signPeopleRow['type']);
        if(!in_array($signPeopleId, $playerCandidateSignPeopleIds)){
            E(Constant_Status::STADIUM_RECRUIT_PEOPLE_CANDIDATE_NOT_EXIST);
        }
        $playerCandidateSignInfo = $this->redis->getPlayerStadiumRecruitCandidateSign($this->uid, $signPeopleId, ['sign_time','dismissed_time','sign_start_time','sign_end_time','position']);

        //被替换人员是否是签约人员
        $playerSignPeopleIds = $this->redis->getPlayerStadiumRecruitSignPeopleIds($this->uid, $replacedPeopleRow['type']);
        if(!in_array($oldPeopleId, $playerSignPeopleIds)){
            E(Constant_Status::STADIUM_RECRUIT_PEOPLE_NOT_SIGN);
        }
        $playerReplaceSignInfo = $this->redis->getPlayerStadiumRecruitSign($this->uid, $oldPeopleId, ['sign_time','dismissed_time','sign_start_time','sign_end_time','position','player_stadium_buff_id']);

        /**老员工处理*/
        $exchange = [];
        //添加到候选人中
        $this->addCandidateSign($replacedPeopleRow, 0, [
            'sign_time'=>$playerReplaceSignInfo['sign_time'],
            'position' => $playerCandidateSignInfo['position'],//位置不能换
            'sign_start_time'=>$playerReplaceSignInfo['sign_start_time'],
            'sign_end_time'=>$playerReplaceSignInfo['sign_end_time'],
            'dismissed_time'=>0,
        ], $exchange);

        //老员工之前的buff效果解除
        $stadiumBuffInfo = $this->redis->getStadiumBuff((int)$playerReplaceSignInfo['player_stadium_buff_id'], ['end_time']);
        $this->redis->setStadiumBuff((int)$playerReplaceSignInfo['player_stadium_buff_id'], ['end_time'=>-$stadiumBuffInfo['end_time']], $this->playerExpireTime);
        /**
         * 候选人员转正（需要顶替老员工的position）
         */
        if($playerReplaceSignInfo['position'] == 1){//被替换的人是管理者
            $position = $playerReplaceSignInfo['position'];
            $rewardDetailId = $signPeopleRow['manage_reward_detail_id'];
            //添加管理者
            $this->redis->setPlayerStadiumRecruitPeopleManagement($this->uid, $signPeopleRow['type'], $signPeopleId, $this->playerExpireTime);
        }else{
            $rewardDetailId = $signPeopleRow['reward_detail_id'];
            $position = $playerReplaceSignInfo['position'];
        }
        $signPeopleRow['reward_detail_id'] = $rewardDetailId;
        $this->addSign($signPeopleRow, 0, [
            'sign_time'=>$playerCandidateSignInfo['sign_time'],
            'position' => $position,
            'sign_start_time'=>$playerCandidateSignInfo['sign_start_time'],
            'sign_end_time'=>$playerCandidateSignInfo['sign_end_time'],
            'dismissed_time'=>0,
        ], $exchange);
        $this->stadiumBuffTimes = ['start_time'=>$playerCandidateSignInfo['sign_start_time'], 'end_time'=>$playerCandidateSignInfo['sign_end_time']];
        $result = M('User_Player')->exchange($exchange);
        //添加签约buff
        $this->redis->setPlayerStadiumRecruitSign($this->uid, $signPeopleRow['id'], ['player_stadium_buff_id'=>$this->stadiumBuffId], $this->playerExpireTime);
        return ['exchange' => $result];
    }

    /**
     * [staffList 员工列表]
     * @param $type 1经理  2啦啦队
     * @Author: Lvzhaoxing
     * @Time: 2024/8/5   13:13
     */
    public function staffList($type){
        $areaRow = $this->getStadiumArea(self::STADIUM_BUILDING_RECRUIT, $type)[0];
        if(empty($areaRow)){
            E(Constant_Status::PARAM_ERROR);
        }
        $isJoinSeason = 1;
        $joinInfo = M('User_Season')->getMyPeriod();
        if (!($joinInfo['period'] && !$joinInfo['is_over'])) {
            $isJoinSeason = 0;
        }
        //获取当前等级
        $buildLevel = $areaRow['build_level'];
        $this->playerBuildValid($areaRow['id'], $areaRow, $buildLevel);
        //下一级
        $nextAreaLevelRow = Static_Data::getStadiumAreaLevelInfo($areaRow['id'], $buildLevel + 1);
        //获取招募人员列表
        $playerSignPeopleIds = $this->redis->getPlayerStadiumRecruitSignPeopleIds($this->uid, $type);
        $playerSignList = $this->redis->pipePlayerStadiumRecruitSign($this->uid, $playerSignPeopleIds, ['sign_time','sign_start_time','sign_end_time','dismissed_time','position']);
        foreach ($playerSignList as $idx => $playerSignInfo){
            $peopleRow = Static_Data::getStadiumRecruitPeopleInfo($playerSignPeopleIds[$idx]);
            $rewardRow = Static_Data::getRewardDetailInfo($peopleRow['reward_detail_id']);
            $peopleRow['reward_info'] = tt_get_view_rewards($rewardRow['awards']);
            $manageRewardRow = Static_Data::getRewardDetailInfo($peopleRow['manage_reward_detail_id']);
            $peopleRow['manage_reward_info'] = tt_get_view_rewards($manageRewardRow['awards']);
            $playerSignList[$idx]['people_info'] = $peopleRow;//签约人员信息
        }
        if(!empty($playerSignList)){
            $playerSignList = tt_array_sort($playerSignList, 'position', 'SORT_ASC');
        }
        $maxSignExpireTime = 0;
        $unlockList = Static_Data::getStadiumUnlockList($areaRow['id']);
        foreach ($unlockList as $idx => $unlockRow){
            $playerSignInfo = !empty($playerSignList[$idx]) ? $playerSignList[$idx] : [];
            $peopleRow = $playerSignInfo['people_info']??[];
            if(!empty($playerSignInfo)) {//签约信息
                //续约
                $seasonNum = ceil(($playerSignInfo['sign_end_time'] - $playerSignInfo['sign_start_time'])/86400/7);
                if(!in_array($seasonNum, [1,2])){//只能配置2个赛季,不是2个赛季，强制转2个赛季
                    $seasonNum = 2;
                }
                $playerSignInfo['season_num'] = $seasonNum;
                if((int)$playerSignInfo['sign_end_time'] > $maxSignExpireTime){
                    $maxSignExpireTime = (int)$playerSignInfo['sign_end_time'];
                }
            }
            unset($playerSignInfo['people_info']);
            if(!empty($peopleRow)){
                $peopleRow['season_1_start_time'] = strtotime($joinInfo['period']);
                $peopleRow['season_1_end_time'] = strtotime($joinInfo['period'])+7*86400-1;
                $peopleRow['season_2_start_time'] = strtotime($joinInfo['period']);
                $peopleRow['season_2_end_time'] = strtotime($joinInfo['period'])+2*7*86400-1;
            }
            $unlockList[$idx]['people_info'] = $peopleRow;
            $unlockList[$idx]['sign_info'] = $playerSignInfo;//签约信息
        }
        M('User_Flag')->triggerFlag($this->uid, 'stadium', ['stadium_id' => $areaRow['stadium_id'], 'type' => $areaRow['type'], 'flag' => ['formal'=>0]]);
        Redis('StadiumFlag')->setPlayerFlagTime($this->uid, ['stadium_worker_view_'.$type=>tt_time()], $this->playerExpireTime);
        return ['list'=>$unlockList, 'build_level'=>$buildLevel, 'next_area_info'=>$nextAreaLevelRow, 'is_join_season'=>$isJoinSeason];
    }

    /**
     * [reSign 工作人员续约]
     * @param $peopleId
     * @Author: Lvzhaoxing
     * @Time: 2024/8/7   15:28
     */
    public function reSign($peopleId, $seasonNum){
        //球馆状态
        if(!$this->getStadiumOpenStatus()){
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $joinInfo = M('User_Season')->getMyPeriod();
        if (!($joinInfo['period'] && !$joinInfo['is_over'])) {
            E(Constant_Status::STADIUM_SEASON_UN);//未加入赛季
        }

        $this->addLock();
        $now = tt_time();
        $playerSignInfo = $this->redis->getPlayerStadiumRecruitSign($this->uid, $peopleId, ['position','sign_time', 'sign_start_time', 'sign_end_time', 'dismissed_time']);
        if(empty($playerSignInfo['sign_time']) || !empty($playerSignInfo['dismissed_time'])){//已解约的不能续
            E(Constant_Status::STADIUM_RECRUIT_PEOPLE_NOT_RESIGN);
        }
        if($playerSignInfo['sign_end_time'] > $now) {//未到期不能续
            E(Constant_Status::STADIUM_RECRUIT_PEOPLE_EXPIREING);
        }

        $nowSeasonTime = strtotime($joinInfo['period']);

        $peopleRow = Static_Data::getStadiumRecruitPeopleInfo($peopleId);
        //扣除签约费用
        $exchange = [];
        M('Common_Tracer')->setArgs(array(3 => $peopleRow['recruit_id'], 4 => $peopleId));
        tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $peopleRow['season_'.$seasonNum.'_price']]], $exchange);
        //添加效果
        if($playerSignInfo['position'] == 1){//队长
            $rewardDetailId = $peopleRow['manage_reward_detail_id'];
        }else{
            $rewardDetailId = $peopleRow['reward_detail_id'];
        }
        $rewardRow = Static_Data::getRewardDetailInfo($rewardDetailId);
        tt_reward_to_exchange($rewardRow['awards'], $exchange);
        $result = M('User_Player')->exchange($exchange);
        //续约
        $this->redis->setPlayerStadiumRecruitSign($this->uid, $peopleId, ['sign_time'=>$now, 'sign_start_time'=>$nowSeasonTime, 'sign_end_time'=>($nowSeasonTime + 86400 * 7 * $seasonNum)-1,'player_stadium_buff_id'=>$this->stadiumBuffId], $this->playerExpireTime);
        return ['exchange' => $result];
    }

    /**
     * [promotion 工作人员升职]
     * @param $peopleId
     * @Author: Lvzhaoxing
     * @Time: 2024/8/7   15:52
     */
    public function promotion($peopleId){
        $now = tt_time();
        $peopleRow = Static_Data::getStadiumRecruitPeopleInfo($peopleId);
        if(empty($peopleRow)){
            E(Constant_Status::STADIUM_RECRUIT_PEOPLE_NOT_RESIGN);
        }
        //是否是签约人员
        $playerSignPeopleIds = $this->redis->getPlayerStadiumRecruitSignPeopleIds($this->uid, $peopleRow['type']);
        if(!in_array($peopleId, $playerSignPeopleIds)){
            E(Constant_Status::STADIUM_RECRUIT_PEOPLE_NOT_RESIGN);
        }
        $playerSignInfo = $this->redis->getPlayerStadiumRecruitSign($this->uid, $peopleId, ['sign_time', 'sign_start_time', 'sign_end_time', 'dismissed_time','position','player_stadium_buff_id']);
        if($playerSignInfo['sign_end_time'] < $now) {//已过期不能升
            E(Constant_Status::STADIUM_RECRUIT_PEOPLE_NOT_EXPIRED_PROMOTION);
        }
        //查找经理/队长
        $playerPeopleManagementId = $this->redis->getPlayerStadiumRecruitPeopleManagement($this->uid, $peopleRow['type']);
        if($peopleId == $playerPeopleManagementId){//已是管理 不能再升
            E(Constant_Status::STADIUM_RECRUIT_SELF_PEOPLE_NOT_PROMOTION);
        }
        //原理者的签约信息
        $oldPlayerSignInfo = $this->redis->getPlayerStadiumRecruitSign($this->uid, $playerPeopleManagementId, ['sign_time', 'sign_start_time', 'sign_end_time', 'dismissed_time','position','player_stadium_buff_id']);
        /**
         * 原管理者处理
         */
        //设置原管理者过期buff
        $oldPlayerStadiumBuffInfo = $this->redis->getStadiumBuff($oldPlayerSignInfo['player_stadium_buff_id'], ['end_time']);
        $this->redis->setStadiumBuff($oldPlayerSignInfo['player_stadium_buff_id'], ['end_time'=>-(int)$oldPlayerStadiumBuffInfo['end_time']], $this->playerExpireTime);
        //设置原管理者变成普通人的buff
        $oldPeopleRow = Static_Data::getStadiumRecruitPeopleInfo($playerPeopleManagementId);
        $rewardInfo = Static_Data::getRewardDetailInfo($oldPeopleRow['reward_detail_id']);
        $staticItems = [];
        $awards = [];
        foreach ($rewardInfo['awards'] as $aa) {
            if($aa[0] == 100){
                $staticItem = Static_Data::getItemInfo($aa[1]);
                $staticItems[$aa[1]] = $staticItem;
                $awards[$aa[1]] = $aa[2];
            }
        }
        $this->stadiumBuffTimes = ['start_time'=>$oldPlayerSignInfo['sign_start_time'], 'end_time'=>$oldPlayerSignInfo['sign_end_time']];
        $this->addStadium(Constant_Param::ITEM_TYPE_STADIUM_BUFF, $awards, $staticItems);
        $this->redis->setPlayerStadiumRecruitSign($this->uid, $playerPeopleManagementId, ['position'=>$playerSignInfo['position'], 'player_stadium_buff_id'=>$this->stadiumBuffId], $this->playerExpireTime);

        /**
         * 当前管理者处理
         */
        //设置当前人员不是管理者时的buff过期
        $playerStadiumBuffInfo = $this->redis->getStadiumBuff($playerSignInfo['player_stadium_buff_id'], ['end_time']);
        $this->redis->setStadiumBuff($playerSignInfo['player_stadium_buff_id'], ['end_time'=>-(int)$playerStadiumBuffInfo['end_time']], $this->playerExpireTime);
        //设置当前管理者
        $this->redis->setPlayerStadiumRecruitPeopleManagement($this->uid, $peopleRow['type'], $peopleId, $this->playerExpireTime);
        //设置当前管理者buff
        $rewardInfo = Static_Data::getRewardDetailInfo($peopleRow['manage_reward_detail_id']);
        $staticItems = [];
        $awards = [];
        foreach ($rewardInfo['awards'] as $aa) {
            if($aa[0] == 100){
                $staticItem = Static_Data::getItemInfo($aa[1]);
                $staticItems[$aa[1]] = $staticItem;
                $awards[$aa[1]] = $aa[2];
            }
        }
        //重新加管理者的buff
        $this->stadiumBuffTimes = ['start_time'=>$playerSignInfo['sign_start_time'], 'end_time'=>$playerSignInfo['sign_end_time']];
        $this->addStadium(Constant_Param::ITEM_TYPE_STADIUM_BUFF, $awards, $staticItems);
        $this->redis->setPlayerStadiumRecruitSign($this->uid, $peopleId, ['position'=>1,'player_stadium_buff_id'=>$this->stadiumBuffId], $this->playerExpireTime);
        return $playerSignInfo;
    }

    /**
     * [unlockLevel 升级前所需材料及解锁条件]
     * @param 是否查看(查看时间)
     * @Author: Lvzhaoxing
     * @Time: 2024/3/19   19:08
     */
    public function unlockLevel($areaId){
        //区域
        $areaRow = Static_Data::getStadiumAreaInfo($areaId);
        if(empty($areaRow)){
            E(Constant_Status::PARAM_ERROR);
        }
        //获取当前等级
        $buildLevel = $areaRow['build_level'];
        $this->playerBuildValid($areaRow['id'], $areaRow, $buildLevel);
        $areaRow['current'] = [
            'build_level' => $buildLevel,//建造等级
        ];
        //下一级
        $areaRow['next'] = [];
        $areaRow['cost'] = [];
        $unlockRow = Static_Data::getStadiumUnlockInfo($areaRow['id'], $buildLevel+1);
        $nextStadiumAreaLevelInfo = Static_Data::getStadiumAreaLevelInfo($areaRow['id'], $buildLevel+1);
        if(!empty($nextStadiumAreaLevelInfo) && !empty($unlockRow)){
            $stadiumId = (int)$unlockRow['stadium_id'];
            $areaId = (int)$areaRow['id'];
            $type = (int)$unlockRow['type'];
            $num = (int)$unlockRow['num'];
            $cost = [];
            $areaRow['cost'] = $cost;
            if(!empty($nextStadiumAreaLevelInfo['gold_cost'])){
                $cost[] = [Constant_Param::RESOURCE_TYPE_GOLD, 0, $nextStadiumAreaLevelInfo['gold_cost']];
            }
            if(!empty($nextStadiumAreaLevelInfo['gem_cost'])){
                $cost[] = [Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $nextStadiumAreaLevelInfo['gem_cost']];
            }
            if(!empty($cost)){
                $areaRow['cost'] = tt_get_view_rewards($cost);
            }

            $levelUpCost = [];//升级资源
            $otherCost = json_decode($nextStadiumAreaLevelInfo['other_cost'], true);
            if(empty($otherCost)){
                E(Constant_Status::PARAM_ERROR);
            }
            foreach ($otherCost as $costType => $costNum){
                $levelUpCost[] = [$costType, 0, $costNum];
            }
            //进度
            $resources = array_keys($otherCost);
            $playerProgressList = $this->redis->pipePlayerStadiumProgress($this->uid, $areaId, $buildLevel, $resources, ['progress']);
            $areaRow['next'] = [
                'level_progress' => array_map(function ($val){
                    return (int)$val;
                }, array_column($playerProgressList, 'progress')),
                'levelup_cost' => tt_get_view_rewards($levelUpCost),
                'vip_level' => $nextStadiumAreaLevelInfo['vip_level'],
            ];
            //解锁条件
            $areaRow['limit_info'] = $unlockRow;
            //解锁状态
            $this->unlockLimit($stadiumId, $unlockRow['unlock_type'], $type, $num, $areaRow);
        }
        //红点
        if(!empty($areaRow['is_open'])) {
            if(!empty($areaRow['next']) && !empty($areaRow['next']['level_progress'])){
                $levelUp = 0;
                //需要对应
                $playerResource = M("User_Resource")->getAllResource(['rebar','drawing','cement']);
                $idx = 0;
                foreach ($playerResource as $field=>$value){
                    if($value >= $areaRow['next']['levelup_cost'][$idx]['award_num']){
                        $levelUp++;
                    }
                    $idx++;
                }
                if($levelUp >= count($areaRow['next']['level_progress'])){//材料都已用满
                    $playerFlagTime = Redis('StadiumFlag')->getPlayerFlagTime($this->uid, ['stadium_shop_level']);
                    if((int)$playerFlagTime['stadium_shop_level'] != $buildLevel){
                        Redis('StadiumFlag')->setPlayerFlagTime($this->uid, ['stadium_shop_level' => $buildLevel], $this->playerExpireTime);
                        if($areaRow['stadium_id'] != self::WORKING){
                            M('User_Flag')->triggerFlag($this->uid, 'stadium', ['stadium_id' => $areaRow['stadium_id'], 'type' => $areaRow['type'], 'view_level_up'=>1, 'flag' => 0]);
                        }
                    }
                }
            }
        }
        return $areaRow;
    }

    /**
     * [candidateList 候选人员列表]
     * @param $type
     * @Author: Lvzhaoxing
     * @Time: 2024/8/20   17:45
     */
    public function candidateList($type){
        $areaRow = $this->getStadiumArea(self::WORKING, $type)[0];
        $playerCandidateSignPeopleIds = $this->redis->getPlayerStadiumRecruitCandidateSignPeopleIds($this->uid, $type);
        $playerCandidateSignList = $this->redis->pipePlayerStadiumRecruitCandidateSign($this->uid, $playerCandidateSignPeopleIds, ['sign_time','sign_start_time', 'sign_end_time','dismissed_time','position']);
        $result = [];
        $playerSignPeopleIds = $this->redis->getPlayerStadiumRecruitSignPeopleIds($this->uid, $type);
        $count = count($playerSignPeopleIds);
        //签约坑位状态(是否已满)
        $playerStadiumInfo = $this->redis->getPlayerStadium($this->uid, ['unlock_manage_num','unlock_cheerleading_num']);
        foreach ($playerCandidateSignList as $idx => $playerCandidateSignInfo){
            if(empty($playerCandidateSignInfo['sign_time']) || !empty($playerStadiumInfo['dismissed_time'])){//未签约或解约
                continue;
            }
            $peopleRow = Static_Data::getStadiumRecruitPeopleInfo($playerCandidateSignPeopleIds[$idx]);
            $rewardRow = Static_Data::getRewardDetailInfo($peopleRow['reward_detail_id']);
            $peopleRow['reward_info'] = tt_get_view_rewards($rewardRow['awards']);
            //1：可直接签约  0：替换签约
            if($peopleRow['type'] == 1 ) {//经理
                $peopleRow['sign_type'] = (int)$playerStadiumInfo['unlock_manage_num']>$count?1:0;
            }else if($peopleRow['type'] == 2) {//啦啦队
                $peopleRow['sign_type'] = (int)$playerStadiumInfo['unlock_cheerleading_num']>$count?1:0;
            }
            $result[$idx]['people_info'] = $peopleRow;
            $result[$idx]['sign_info'] = $playerCandidateSignInfo;
            $result[$idx]['sort'] = $playerCandidateSignInfo['position'];//排序使用
        }
        if(!empty($result)){
            $result = tt_array_sort($result, 'sort', 'SORT_ASC');
        }
        M('User_Flag')->triggerFlag($this->uid, 'stadium', ['stadium_id' => $areaRow['stadium_id'], 'type' => $areaRow['type'], 'flag' => ['candidate'=>0]]);
        return array_values($result);
    }

    /**
     * [candidateSign 候选人直接签约]
     * @param $peopleId
     * @Author: Lvzhaoxing
     * @Time: 2024/8/20   20:54
     */
    public function candidateSign($peopleId){
        //球馆状态
        if(!$this->getStadiumOpenStatus()){
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $joinInfo = M('User_Season')->getMyPeriod();
        if (!($joinInfo['period'] && !$joinInfo['is_over'])) {
            E(Constant_Status::STADIUM_SEASON_UN);//未加入赛季
        }

        $this->addLock();
        $now = tt_time();
        $peopleRow = Static_Data::getStadiumRecruitPeopleInfo($peopleId);
        if(empty($peopleRow)){
            E(Constant_Status::STADIUM_RECRUIT_PEOPLE_NOT_EXIST);
        }
        //候选人是否在候选列表中
        $playerCandidateSignPeopleIds = $this->redis->getPlayerStadiumRecruitCandidateSignPeopleIds($this->uid, $peopleRow['type']);
        if(!in_array($peopleId, $playerCandidateSignPeopleIds)){
            E(Constant_Status::STADIUM_RECRUIT_PEOPLE_CANDIDATE_NOT_EXIST);
        }

        //候选人是否在签约列表中
        $playerSignPeopleIds = $this->redis->getPlayerStadiumRecruitSignPeopleIds($this->uid, $peopleRow['type']);
        if(in_array($peopleId, $playerSignPeopleIds)){
            E(Constant_Status::STADIUM_RECRUIT_PEOPLE_SIGNEND);
        }

        //签约列表是否已满
        $playerStadiumInfo = $this->redis->getPlayerStadium($this->uid, ['unlock_manage_num','unlock_cheerleading_num']);
        $playerUnlockNum = 0;
        if($peopleRow['type'] == 1){//经理
            $playerUnlockNum = (int)$playerStadiumInfo['unlock_manage_num'];
        }else if($peopleRow['type'] == 2){//啦啦队
            $playerUnlockNum = (int)$playerStadiumInfo['unlock_cheerleading_num'];
        }
        if((count($playerSignPeopleIds)+1) > $playerUnlockNum){//职位数量不足
            E(Constant_Status::STADIUM_RECRUIT_SIGN_POSITION_LESS);
        }

        $playerCandidateSignInfo = $this->redis->getPlayerStadiumRecruitCandidateSign($this->uid, $peopleId, ['position','sign_time','sign_start_time','sign_end_time',]);
        /**
         * 候选人员转正
         */
        $exchange = [];
        $this->addSign($peopleRow, 0, [
            'position' => count($playerSignPeopleIds)+1,
            'dismissed_time' => 0,
            'sign_time' => $playerCandidateSignInfo['sign_time'],
            'sign_start_time' => $playerCandidateSignInfo['sign_start_time'],
            'sign_end_time' => $playerCandidateSignInfo['sign_end_time'],
        ], $exchange);
        $this->stadiumBuffTimes = ['start_time'=>$playerCandidateSignInfo['sign_start_time'], 'end_time'=>$playerCandidateSignInfo['sign_end_time']];
        $result = M('User_Player')->exchange($exchange);
        //添加签约buff
        $this->redis->setPlayerStadiumRecruitSign($this->uid, $peopleRow['id'], ['player_stadium_buff_id'=>$this->stadiumBuffId], $this->playerExpireTime);
        return ['exchange' => $result];
    }

    /**
     * [dismissPeople 解雇]
     * 只能在候选名单中解雇，不需要处理效果
     * @param $peopleId
     * @Author: Lvzhaoxing
     * @Time: 2024/8/20   20:32
     */
    public function dismissPeople($peopleId){
        $peopleRow = Static_Data::getStadiumRecruitPeopleInfo($peopleId);
        if(empty($peopleRow)) {//人员不存在
            E(Constant_Status::STADIUM_RECRUIT_PEOPLE_NOT_EXIST);
        }
        /**
         * 只能解雇候选人员，不能解雇签约人员
         */
        //解雇的人是否是候选人
        $playerCandidateSignPeopleIds = $this->redis->getPlayerStadiumRecruitCandidateSignPeopleIds($this->uid, $peopleRow['type']);
        if(!in_array($peopleId, $playerCandidateSignPeopleIds)){
            E(Constant_Status::STADIUM_RECRUIT_PEOPLE_CANDIDATE_NOT_EXIST);
        }
        //解雇的人是否是正式员工
        $playerSignPeopleIds = $this->redis->getPlayerStadiumRecruitSignPeopleIds($this->uid, $peopleRow['type']);
        if(in_array($peopleId, $playerSignPeopleIds)){
            E(Constant_Status::STADIUM_RECRUIT_PEOPLE_SIGN_NOT_DISMISS);
        }
        $now = time();
        /**
         * 解聘候选人员
         */
        $playerCandidateSignInfo = $this->redis->getPlayerStadiumRecruitCandidateSign($this->uid, $peopleId, ['sign_end_time']);
        //解约
        $this->redis->setPlayerStadiumRecruitCandidateSign($this->uid, $peopleId, ['dismissed_time'=>$now, 'sign_end_time'=>-$playerCandidateSignInfo['sign_end_time']], $this->playerExpireTime);
        //删除招聘id集合（不需要处理批次号的招聘信息）
        $this->redis->remPlayerStadiumRecruitCandidateSignPeopleIds($this->uid, $peopleRow['type'], $peopleId);
        //剔除应聘人员名单
        $this->redis->remPlayerStadiumRecruitPeopleIds($this->uid, $peopleRow['recruit_id'], $peopleId);
        return [$peopleId];
    }

    /**
     * [getEventList 获取触发列表]
     * @Author: Lvzhaoxing
     * @Time: 2024/8/30   16:38
     */
    public function getEventList(){
        $now = tt_time();
        $period = date('Ymd', $now);
        //获取触发事件列表
        $playerEventIds = $this->redis->getPlayerStadiumPeriodEventList($this->uid, $period, 0 , 2);
        //领取记录
        $playerEventList = $this->redis->pipePlayerStadiumEvent($this->uid, $period, $playerEventIds, ['reward_time']);
        $list = [];
        foreach ($playerEventIds as $idx => $eventId){
            $eventRow = Static_Data::getStadiumEventRow($eventId);
            if(empty($eventRow)){
                continue;
            }
            $rewardRow = Static_Data::getRewardDetailInfo($eventRow['reward_detail_id']);
            $eventRow['reward_info'] = tt_get_view_rewards($rewardRow['awards']);
            $eventRow['player_reward_time'] = (int)$playerEventList[$idx]['reward_time']??0;
            $list[] = $eventRow;
        }
        return $list;
    }

    /**
     * [linkEventReward 领取事件奖励]
     * @param $eventId
     * @Author: Lvzhaoxing
     * @Time: 2024/8/30   17:32
     */
    public function linkEventReward($eventId){
        $this->addLock();
        $eventRow = Static_Data::getStadiumEventRow($eventId);
        if(empty($eventRow)){
            E(Constant_Status::STADIUM_EVENT_NOT_EXIST);
        }
        $rewardRow = Static_Data::getRewardDetailInfo($eventRow['reward_detail_id']);
        if(empty($rewardRow)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }
        //是否是本次触发的事件
        $now = tt_time();
        $period = date('Ymd', $now);
        $playerEventIds = $this->redis->getPlayerStadiumPeriodEventList($this->uid, $period, 0 , 2);
        if(!in_array($eventId, $playerEventIds)){
            E(Constant_Status::STADIUM_EVENT_NOT_EXIST);
        }
        //是否已领取奖励
        $playerEventInfo = $this->redis->getPlayerStadiumEvent($this->uid, $period, $eventId, ['reward_time']);
        if((int)$playerEventInfo['reward_time'] > 0){
            E(Constant_Status::STADIUM_EVENT_REWARDED);
        }
        //领奖时间
        $this->redis->setPlayerStadiumEvent($this->uid, $period, $eventId, ['reward_time'=>$now], $this->playerExpireTime);
        $exchange = [];
        M('Common_Tracer')->setArgs(array(4 => $eventId));
        tt_reward_to_exchange($rewardRow['awards'], $exchange);
        $result = M('User_Player')->exchange($exchange);
        M('User_Flag')->triggerFlag($this->uid, 'stadium', []);
        return ['exchange' => $result];
    }


    /**
     * [stadiumEvent 球馆事件每日触发]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/8/29   14:54
     */
    public function stadiumDayEvent(){
        $lockKey = tt_create_rkey(['LOCK:DAY_PLAYER_STADIUM_EVENT_LOCK', date('Ymd'), $this->uid]);
        if (!$this->addLock($lockKey, 86400, false)) {
            return false;
        }
        $now = tt_time();
        $period = date('Ymd', $now);
        $sundayPeriod = date('Ymd', strtotime('this sunday'));
        //触发事件普通事件
        $this->setPlayerEvent();
        //触发联赛夺冠事件,其他夺冠类型不能在用(同类型的只能触发一次)
        $playerStadiumInfo = $this->redis->getPlayerStadium($this->uid, ['champion_batch_1']);//联赛夺冠后下周一的批次号
        if(!empty($playerStadiumInfo['champion_batch_1']) && (int)$playerStadiumInfo['champion_batch_1'] <= $period && (int)$playerStadiumInfo['champion_batch_1'] <= $sundayPeriod){//夺冠后下周一到周日都可以触发一次
            $this->setPlayerEvent(8);//冠军触发
        }
    }

    /**
     * [setPlayerEvent 添加玩家事件]
     * @param $eventType 指定事件类型
     * @param $isResetCount 是否额外累计本次权重（升级完成后需要累计一次）
     * @return bool
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/8/29   14:21
     */
    public function setPlayerEvent($eventType=-1, $isResetCount = false){
        //获取触发数据
        $eventRow = $this->_getEventsTrigger($eventType, $isResetCount);
        //trigger_type=0的必须要有奖励，否则无法触发到，且权重已计算
        if(empty($eventRow) || empty($eventRow['reward_detail_id'])){
            return false;
        }
        $now = tt_time();
        $period = date('Ymd', $now);
        //每个类型的事件只能触发一次
        $playerPeriodEventTypes = $this->redis->getPlayerStadiumPeriodEventType($this->uid, $period);
        if(in_array($eventRow['event_type'], $playerPeriodEventTypes)){//已存在的事件类型
            return false;
        }
        //最大触发次数(冠军事件不受限)
        $params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STADIUM_BUY_RATE, true);
        $triggerNum = $params['event_num']??2;
        if(!in_array($eventRow['event_type'], self::STADIUMEVENTCHAMPION)){//当前触发的冠军类型不算限制
            $triggerNum += 1;
        }else if(!empty(array_intersect($playerPeriodEventTypes, self::STADIUMEVENTCHAMPION))){//已触发的冠军类型不算限制
            $triggerNum += 1;
        }

        if(count($playerPeriodEventTypes)+1 >= $triggerNum){
            return false;
        }
        //冠军夺冠预生成period_event（防止本周下一天继续添加）
        if(in_array($eventRow['event_type'], self::STADIUMEVENTCHAMPION)){
            $week = date('w') == 0 ? 7 : date('w');
            $days = 7-$week;
            for($day=1; $day<=$days; $day++){
                $tmpPeriod = date('Ymd', strtotime($period)+$day*86400);
                $this->redis->setPlayerStadiumPeriodEventType($this->uid, $tmpPeriod, $eventRow['event_type'], $this->playerExpireTime);
            }
        }
        //本期触发的事件类型
        $this->redis->setPlayerStadiumPeriodEventType($this->uid, $period, $eventRow['event_type'], $this->playerExpireTime);
        //本期触发的事件id
        $this->redis->setPlayerStadiumPeriodEventList($this->uid, $period, $eventRow['id'], $this->playerExpireTime);
        //将触发事件添加到触发列表中
        $this->redis->setPlayerStadiumEvent($this->uid, $period, $eventRow['id'], ['create_time'=>$now], $this->playerExpireTime);
        return true;
    }


    /**
     * [_getEventsTrigger 获取事件]
     * @param $eventType 事件类型
     * @param $triggerType 1:主动事件触发  0：被动事件触发
     * @param $isResetCount 是否累计本次权重
     * @Author: Lvzhaoxing
     * @Time: 2024/8/28   19:50
     */
    private function _getEventsTrigger($eventType=-1, $isResetCount=false){
        if($eventType >= 0){//获取主动型事件数据，如xx升级后触发
            $eventList = Static_Data::getStadiumEventTypeList($eventType);
        }else{//获取被动型事件数据
            $eventList = Static_Data::getStadiumEventTriggerTypeList(0);
        }
        $eventIds = array_column($eventList, 'id');
        $playerEventWeightList = $this->redis->pipeGetPlayerStadiumEventWeight($this->uid, $eventIds, ['weight']);
        $weights = [];
        foreach ($eventList as $idx => $eventRow){
            $weight = $eventRow['weight'] + (int)$playerEventWeightList[$idx]['weight'];
            if($isResetCount && !empty($eventRow['add_weight'])){
                $weight += $eventRow['add_weight'];
                //累计一次权重
                $this->redis->hincrPlayerStadiumEventWeight($this->uid, $eventRow['id'], $eventRow['add_weight'], $this->playerExpireTime);
            }
            $weights[] =  $weight;
        }
        $idx = tt_random_by_weight($weights, 1);
        return $eventList[$idx]??[];
    }

    /*
     * 看台总等级
     */
    public function getStandBuildAllLevel(){
        $levelAll = 0;
        if(!$this->getStadiumOpenStatus()){
            return $levelAll;
        }
        $list = Static_Data::getStadiumAreaList(self::COURT);
        $areaIds = [];
        foreach ($list as $row){
            if($row['type'] == 1){
                $areaIds[] = $row['id'];
            }
        }

        $playerStadiumBuildIdLevelList = $this->redis->getPlayerStadiumBuildIDLevelList($this->uid);
        foreach ($playerStadiumBuildIdLevelList as $stadiumAreaId => $buildLevel){
            if(!in_array($stadiumAreaId, $areaIds)){
                continue;
            }
            $levelAll += (int)$buildLevel;
        }
        return $levelAll;
    }
}
