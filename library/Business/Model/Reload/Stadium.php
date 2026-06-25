<?php
class Model_Reload_Stadium extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        $now = tt_time();
        $playerStadiumInfo = Redis('PlayerStadium')->getPlayerStadium($playerId, ['create_time','shop_revenue_last_time','first_shop_stock_time','use_floor_id']);
        if(empty($playerStadiumInfo['create_time'])){//没有球馆数据
            //解锁地板
            $key = tt_create_rkey([Model_Redis_PlayerStadium::TABLE_PLAYER_STADIUM_FLOOR, $playerId, $playerStadiumInfo['use_floor_id']]);
            $this->redis->expireAt($key, $expireTime);
            //设置使用
            $key = tt_create_rkey([Model_Redis_PlayerStadium::TABLE_PLAYER_STADIUM, $playerId]);
            $this->redis->expireAt($key, $expireTime);
            return false;
        }
        //球馆
        $key = tt_create_rkey([Model_Redis_PlayerStadium::TABLE_PLAYER_STADIUM, $playerId]);
        $this->redis->expireAt($key, $expireTime);
        //球馆建造的区域
        $playerBuildAreaList = Redis('PlayerStadium')->getPlayerStadiumBuildIDLevelList($playerId);
        foreach ($playerBuildAreaList as $areaId => $buildLevel){
            //球馆区域建造
            $key = tt_create_rkey([Model_Redis_PlayerStadium::TABLE_PLAYER_STADIUM_BUILD, $playerId, $areaId]);
            $this->redis->expireAt($key , $expireTime);
            $this->commitMulti();
        }
        //区域建造的等级
        $key = tt_create_rkey([Model_Redis_PlayerStadium::PLAYER_STADIUM_AREA_ID_LEVEL_LIST, $playerId]);
        $this->redis->expireAt($key , $expireTime);
        $this->commitMulti();
        //2个大模块下每个模块下只能同时建造2个
        foreach ([Model_User_Stadium::STADIUM_BUILDING_FACILITIES, Model_User_Stadium::STADIUM_BUILDING_RECRUIT] as $type){
            $key = tt_create_rkey([Model_Redis_PlayerStadium::PLAYER_STADIUM_AREA_ID_LIST, $playerId, $type]);
            $this->redis->expireAt($key, $expireTime);
            $this->commitMulti();
        }
        //招商（5个广告位）
        $areaList = Static_Data::getStadiumAreaList(Model_User_Stadium::COURTSHIP);
        $todayPeriod = tt_monday_date_format();
        $yesMondayPeriod = tt_monday_date_format(-1);//上周的赛季批次（玩家有可能本周6已淘汰且已加入下周赛季且已签约新广告）
        //加入的赛季列表
        $seasonTeamList = Redis('Season')->getPlayerSeasonList($playerId, Model_User_Season::COMMON_TYPE, 0, 5);
        $periods = array_keys($seasonTeamList);
        $adList = Static_Data::getStadiumAdvertiserList(1);
        $tvAdList = Static_Data::getStadiumAdvertiserList(2);
        foreach ($areaList as $areaRow){
            $areaId = $areaRow['id'];
            if($areaRow['type'] == 1){//广告招商
                //当前赛季广告位下生成的广告商
                foreach ($periods as $period) {
                    $key = tt_create_rkey([Model_Redis_PlayerStadium::PLAYER_STADIUM_ADVERTISER_LIST, $playerId, $areaId, $period]);
                    $this->redis->expireAt($key, $expireTime);
                    foreach ($adList as $adRow) {
                        //广告商下的广告
                        $key = tt_create_rkey([Model_Redis_PlayerStadium::TABLE_PLAYER_STADIUM_ADVERTISER, $playerId, $areaId, $period, $adRow['id']]);
                        $this->redis->expireAt($key, $expireTime);
                        //签约的广告
                        $key = tt_create_rkey([Model_Redis_PlayerStadium::TABLE_PLAYER_STADIUM_SIGNING, $playerId, $areaId, $adRow['id']]);
                        $this->redis->expireAt($key, $expireTime);
                        $this->commitMulti();
                    }
                    $this->commitMulti();
                }
                //广告位的有效期
                $key = tt_create_rkey([Model_Redis_PlayerStadium::PLAYER_STADIUM_SIGING_AD_ID_LIST, $playerId, $areaId]);
                $this->redis->expireAt($key, $expireTime);
                $this->commitMulti();
            }else if($areaRow['type'] == 2){//转播
                //当前赛季广告位下生成的广告商
                foreach ($periods as $period) {
                    $key = tt_create_rkey([Model_Redis_PlayerStadium::PLAYER_STADIUM_ADVERTISER_LIST, $playerId, $areaId, $period]);
                    $this->redis->expireAt($key, $expireTime);
                    foreach ($tvAdList as $adRow) {
                        //广告商下的广告
                        $key = tt_create_rkey([Model_Redis_PlayerStadium::TABLE_PLAYER_STADIUM_ADVERTISER, $playerId, $areaId, $period, $adRow['id']]);
                        $this->redis->expireAt($key, $expireTime);
                        //签约的广告
                        $key = tt_create_rkey([Model_Redis_PlayerStadium::TABLE_PLAYER_STADIUM_SIGNING, $playerId, $areaId, $adRow['id']]);
                        $this->redis->expireAt($key, $expireTime);
                        $this->commitMulti();
                    }
                    $this->commitMulti();
                }
                //广告位的有效期
                $key = tt_create_rkey([Model_Redis_PlayerStadium::PLAYER_STADIUM_SIGING_AD_ID_LIST, $playerId, $areaId]);
                $this->redis->expireAt($key, $expireTime);
                $this->commitMulti();
            }
        }

        //球馆日营收
        $todayTime = tt_today_zero();
        for($i=0; $i<15; $i++){//15日
            $period = date('Ymd', $todayTime+86400*$i);
            $key = tt_create_rkey([Model_Redis_PlayerStadium::TABLE_PLAYER_STADIUM_REVENUE, $playerId, $period]);
            $this->redis->expireAt($key, $expireTime);
            $this->commitMulti();
        }
        //赛季营收(本周和上周)
        foreach ([$todayPeriod, $yesMondayPeriod] as $period) {
            $key = tt_create_rkey([Model_Redis_PlayerStadium::PLAYER_STADIUM_SEASON_REVENUE, $playerId, $period]);
            $this->redis->expireAt($key, $expireTime);
            $this->commitMulti();
        }
        /**
         * 座椅
         */
        foreach ([2,3] as $seatType){
            //座椅分类
            $key = tt_create_rkey([Model_Redis_PlayerStadium::PLAYER_STADIUM_SEAT_IDS, $playerId, $seatType]);
            $this->redis->expireAt($key, $expireTime);
            //座椅数量
            $seatAreaIds = Redis('PlayerStadium')->getPlayerStadiumSeatAreaIds($playerId, $seatType);
            foreach ($seatAreaIds as $seatAreaId){
                $key = tt_create_rkey([Model_Redis_PlayerStadium::TABLE_PLAYER_STADIUM_SEAT, $playerId, $seatAreaId]);
                $this->redis->expireAt($key, $expireTime);
            }
        }

        /**
         * 资源使用进度
         */
        $facilitiesAreaIds = [];
        //资源使用进度(设施)
        $areaList = Static_Data::getStadiumAreaList(Model_User_Stadium::FACILITIES);
        foreach ($areaList as $areaRow){
            if(in_array($areaRow['type'], [1,3])){//目前只有1，3是资源进度升级
                $facilitiesAreaIds[] = $areaRow['id'];
            }
        }
        //资源使用进度(商店-商品)
        $areaList = Static_Data::getStadiumAreaList(Model_User_Stadium::SHOP);
        foreach ($areaList as $areaRow){
            if($areaRow['type'] == 1){//商品
                //目前只有1是资源进度升级
                $facilitiesAreaIds[] = $areaRow['id'];
            }
        }
        //资源使用进度(工作人员)
        $areaList = Static_Data::getStadiumAreaList(Model_User_Stadium::WORKING);
        foreach ($areaList as $areaRow){
            if(in_array($areaRow['type'], [1,2])){//目前只有1(经理)，2(啦啦队)是资源进度升级
                $facilitiesAreaIds[] = $areaRow['id'];
            }
        }
        //获取设施下的每个子模块的当前等级
        $playerAreaBuildLevelList = Redis('PlayerStadium')->getPlayerStadiumBuildList($playerId, $facilitiesAreaIds, ['level']);
        foreach ($playerAreaBuildLevelList as $idx=> $playerAreaBuildLevelInfo){
            $areaLevelRow = Static_Data::getStadiumAreaLevelInfo($facilitiesAreaIds[$idx], (int)$playerAreaBuildLevelInfo['level']);
            if(empty($areaLevelRow) || empty($areaLevelRow['other_cost'])){
                continue;
            }
            $otherCosts = json_decode($areaLevelRow['other_cost'], true);
            foreach ($otherCosts as $costType => $costNum){
                $key = tt_create_rkey([Model_Redis_PlayerStadium::TABLE_PLAYER_STADIUM_PROGRESS, $playerId, $facilitiesAreaIds[$idx], (int)$playerAreaBuildLevelInfo['level'], $costType]);
                $this->redis->expireAt($key, $expireTime);
                $this->commitMulti();
            }
        }

        /**
         * 地板
         */
        $floorTypes = Static_Data::getStadiumFloorTypeList();
        $floorList = [];
        foreach ($floorTypes as $floorTypeRow){
            $floorList = array_merge($floorList, Static_Data::getStadiumFloorList($floorTypeRow['id']));
        }
        $floorIds = array_column($floorList, 'id');
        $playerFloorList = Redis('PlayerStadium')->pipePlayerStadiumFloor($playerId, $floorIds, ['create_time']);
        foreach ($playerFloorList as $idx=> $playerFloorInfo){
            if(empty($playerFloorInfo['create_time'])){
                continue;
            }
            $key = tt_create_rkey([Model_Redis_PlayerStadium::TABLE_PLAYER_STADIUM_FLOOR, $playerId, $floorIds[$idx]]);
            $this->redis->expireAt($key, $expireTime);
            $this->commitMulti();
        }

        /**
         * 商店
         */
        $lastRevenueTime = $playerStadiumInfo['shop_revenue_last_time'];//获取最后结算时间(生成柜台商品，用于回退商品)
        if(empty($lastRevenueTime)){
            $lastRevenueTime = $playerStadiumInfo['first_shop_stock_time'];
        }
        if(!empty($lastRevenueTime)){
            $batch = date('Ymd', strtotime("last monday", $lastRevenueTime));
            //柜台
            $counterList = Static_Data::getStadiumShopCounterList(Model_User_Stadium::ISCOUNTER);
            foreach ($counterList as $counterRow){
                $key = tt_create_rkey([Model_Redis_PlayerStadium::TABLE_PLAYER_STADIUM_SHOP_COUNTER, $playerId, $batch, $counterRow['id']]);
                $this->redis->expireAt($key, $expireTime);
                $this->commitMulti();
            }
            $counterIds = array_column($counterList, 'id');
            //商品
            $playerShopCounterList = Redis('PlayerStadium')->pipePlayerStadiumShopCounterList($playerId, $batch, $counterIds, ['shop_id']);
            foreach ($playerShopCounterList as $playerShopCounterInfo){
                //柜台上架的商品
                $key = tt_create_rkey([Model_Redis_PlayerStadium::TABLE_PLAYER_STADIUM_SHOP, $playerId, $batch, $playerShopCounterInfo['shop_id']]);
                $this->redis->expireAt($key, $expireTime);
                $this->commitMulti();
                //商品所在柜台
                $key = tt_create_rkey([Model_Redis_PlayerStadium::PLAYER_STADIUM_SHOP_COUNTER_RELATION, $playerId, $batch, $playerShopCounterInfo['shop_id']]);
                $this->redis->expireAt($key, $expireTime);
                $this->commitMulti();
                //商品日收益
                $key = tt_create_rkey([Model_Redis_PlayerStadium::PLAYER_STADIUM_SHOP_REVENUE_HISTORY, $playerId, $batch.$playerShopCounterInfo['shop_id']]);
                $this->redis->expireAt($key, $expireTime);
                $this->commitMulti();
            }
            $this->commitMulti();
        }
        /**
         * 地板成就
         */
        $floorAchievementList = Static_Data::getStadiumFloorAchievementList();
        foreach ($floorAchievementList as $floorAchievementRow){
            $key = tt_create_rkey([Model_Redis_PlayerStadium::TABLE_PLAYER_STADIUM_FLOOR_ACHIEVEMENT, $playerId, $floorAchievementRow['id']]);
            $this->redis->expireAt($key, $expireTime);
            $this->commitMulti();
        }
        /**
         * 工作人员
         */
        $recruitList = Static_Data::getStadiumRecruitList();
        foreach ($recruitList as $recruitRow){
            $recruitId = $recruitRow['id'];
            //招聘批次
            $key = tt_create_rkey([Model_Redis_PlayerStadium::TABLE_PLAYER_STADIUM_RECRUIT_BATCH, $playerId, $recruitId]);
            $this->redis->expireAt($key, $expireTime);
            $this->commitMulti();
            //招聘批次
            $playerRecruitBatchInfo = Redis('PlayerStadium')->getPlayerStadiumRecruitBatch($playerId, $recruitId, ['batch']);
            $period = (int)$playerRecruitBatchInfo['batch'];
            if(empty($period)){
                continue;
            }
            //招聘批次的人员id集合
            $key = tt_create_rkey([Model_Redis_PlayerStadium::PLAYER_STADIUM_RECRUIT_PERIOD_PEOPLE_LIST, $playerId, $recruitId, $period]);
            $this->redis->expireAt($key, $expireTime);
            $this->commitMulti();
            //招聘时长
            $key = tt_create_rkey([Model_Redis_PlayerStadium::TABLE_PLAYER_STADIUM_RECRUIT_TIME, $playerId, $recruitId, $period]);
            $this->redis->expireAt($key, $expireTime);
            $this->commitMulti();
            //招聘名单人员id
            $key = tt_create_rkey([Model_Redis_PlayerStadium::PLAYER_STADIUM_RECRUIT_PEOPLE_LIST, $playerId, $recruitId]);
            $this->redis->expireAt($key, $expireTime);
            $this->commitMulti();
            //招聘名单人员信息
            $playerRecruitPeopleIds = Redis('PlayerStadium')->getPlayerStadiumRecruitPeriodPeopleIds($playerId, $recruitId, $period);
            foreach ($playerRecruitPeopleIds as $recruitPeopleId){
                $key = tt_create_rkey([Model_Redis_PlayerStadium::TABLE_PLAYER_STADIUM_RECRUIT, $playerId, $recruitId, $period, $recruitPeopleId]);
                $this->redis->expireAt($key, $expireTime);
                $this->commitMulti();
                //本期签约名单
                $key = tt_create_rkey([Model_Redis_PlayerStadium::TABLE_PLAYER_STADIUM_RECRUIT_PERIOD_SIGN, $playerId, $recruitId, $period, $recruitPeopleId]);
                $this->redis->expireAt($key, $expireTime);
                $this->commitMulti();
                //本期签约人员id
                $key = tt_create_rkey([Model_Redis_PlayerStadium::PLAYER_STADIUM_RECRUIT_PERIOD_SIGN_LIST, $playerId, $recruitId, $period, $recruitPeopleId]);
                $this->redis->expireAt($key, $expireTime);
                $this->commitMulti();
            }
        }
        //1经理 2啦啦队
        foreach (Model_User_Stadium::RECRUIT_PEOPLE_TYPE as $type){
            //签约名单人员id
            $key = tt_create_rkey([Model_Redis_PlayerStadium::PLAYER_STADIUM_RECRUIT_SIGN_LIST, $playerId, $type]);
            $this->redis->expireAt($key, $expireTime);
            $this->commitMulti();
            //签约名单人员信息
            $playerSignPeopleIds = Redis('PlayerStadium')->getPlayerStadiumRecruitSignPeopleIds($playerId, $type);
            foreach ($playerSignPeopleIds as $recruitPeopleId){
                $key = tt_create_rkey([Model_Redis_PlayerStadium::TABLE_PLAYER_STADIUM_RECRUIT_SIGN, $playerId, $recruitPeopleId]);
                $this->redis->expireAt($key, $expireTime);
                $this->commitMulti();
            }
            //签约的管理者
            $key = tt_create_rkey([Model_Redis_PlayerStadium::PLAYER_STADIUM_RECRUIT_MANAGEMENT_PEOPLE, $playerId, $type]);
            $this->redis->expireAt($key, $expireTime);
            $this->commitMulti();
            //候选人名单人员ID
            $key = tt_create_rkey([Model_Redis_PlayerStadium::PLAYER_STADIUM_RECRUIT_CANDIDATE_SIGN_LIST, $playerId, $type]);
            $this->redis->expireAt($key, $expireTime);
            $this->commitMulti();
            //候选人签约信息
            $playerCandidateSignPeopleIds = Redis('PlayerStadium')->getPlayerStadiumRecruitCandidateSignPeopleIds($playerId, $type);
            foreach ($playerCandidateSignPeopleIds as $playerCandidateSignPeopleId){
                $key = tt_create_rkey([Model_Redis_PlayerStadium::TABLE_PLAYER_STADIUM_RECRUIT_CANDIDATE_SIGN, $playerId, $playerCandidateSignPeopleId]);
                $this->redis->expireAt($key, $expireTime);
                $this->commitMulti();
            }
        }
        //工作人员buff Ids
        $key = tt_create_rkey([Model_Redis_PlayerStadium::PLAYER_STADIUM_BUFF_LIST, $playerId]);
        $this->redis->expireAt($key, $expireTime);
        $this->commitMulti();
        //工作人员buff
        $playerStadiumBuffIds = Redis('PlayerStadium')->getPlayerStadiumBuffIds($playerId);
        foreach ($playerStadiumBuffIds as $playerStadiumBuffId){
            $key = tt_create_rkey([Model_Redis_PlayerStadium::TABLE_PLAYER_STADIUM_BUFF, $playerStadiumBuffId]);
            $this->redis->expireAt($key, $expireTime);
            $this->commitMulti();
        }
        //事件
        $period = date('Ymd', $now);
        $eventList = Static_Data::getStadiumEventList();
        foreach ($eventList as $eventRow){
            //事件权重
            $key = tt_create_rkey([Model_Redis_PlayerStadium::TABLE_PLAYER_STADIUM_EVENT_WEIGHT, $playerId, $eventRow['id']]);
            $this->redis->expireAt($key, $expireTime);
            $this->commitMulti();
        }
        //事件类型集合
        $key = tt_create_rkey([Model_Redis_PlayerStadium::PLAYER_STADIUM_PERIOD_EVENT_TYPE_LIST, $playerId, $period]);
        $this->redis->expireAt($key, $expireTime);
        $this->commitMulti();
        //事件id集合
        $key = tt_create_rkey([Model_Redis_PlayerStadium::PLAYER_STADIUM_PERIOD_EVENT_LIST, $playerId, $period]);
        $this->redis->expireAt($key, $expireTime);
        $this->commitMulti();
        //事件
        $playerPeriodEventIds = Redis('PlayerStadium')->getPlayerStadiumPeriodEventList($playerId, $period, 0, 2);
        foreach ($playerPeriodEventIds as $playerPeriodEventId){
            $key = tt_create_rkey([Model_Redis_PlayerStadium::TABLE_PLAYER_STADIUM_EVENT, $playerId, $period, $playerPeriodEventId]);
            $this->redis->expireAt($key, $expireTime);
            $this->commitMulti();
        }

        $this->commitMulti();
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     */
    public function reload($playerId, $expireTime) {
        $now = tt_time();
        //球馆
        $playerStadiumInfo = Dao('Game_PlayerStadium')->findById($playerId);
        if(empty($playerStadiumInfo) || empty($playerStadiumInfo['create_time'])){//create_time为空说明球馆未开启
            if(!empty($playerStadiumInfo['use_floor_id'])){
                //解锁地板
                Redis('PlayerStadium')->setPlayerStadiumFloorInfo($playerId, $playerStadiumInfo['use_floor_id'], ['create_time'=>$now], $expireTime);
                //设置使用
                Redis('PlayerStadium')->setPlayerStadium($playerId, ['use_floor_id'=>$playerStadiumInfo['use_floor_id']], $expireTime);
            }
            return false;
        }
        Redis('PlayerStadium')->setPlayerStadium($playerId, $playerStadiumInfo, $expireTime);
        $this->commitMulti();
        //区域建造
        $playerBuildList = Dao('Game_PlayerStadiumBuild')->query('player_id=?', [$playerId]);
        foreach ($playerBuildList as $playerBuildInfo){
            unset($playerBuildInfo['id']);
            Redis('PlayerStadium')->setPlayerStadiumBuild($playerId, $playerBuildInfo['stadium_area_id'], $playerBuildInfo, $expireTime);
            //2个队列的建造时间集合
            $areaRow = Static_Data::getStadiumAreaInfo($playerBuildInfo['stadium_area_id']);
            $type = Model_User_Stadium::STADIUM_BUILDING_FACILITIES;
            if($areaRow['stadium_id'] == Model_User_Stadium::STADIUM_BUILDING_RECRUIT){
                $type = Model_User_Stadium::STADIUM_BUILDING_RECRUIT;
            }
            Redis('PlayerStadium')->setPlayerStadiumBuildIDList($playerId, $type, $playerBuildInfo['stadium_area_id'], $playerBuildInfo['end_time'], $expireTime);
            //区域建造的等级
            Redis('PlayerStadium')->setPlayerStadiumBuildIDLevelList($playerId, $playerBuildInfo['stadium_area_id'], $playerBuildInfo['level'], $expireTime);
            $this->commitMulti();
        }
        //加入的赛季
        $seasonTeamList = Dao('Game_SeasonTeam')->query("player_id=?", [$playerId], "period", "id desc", 0, 6);
        /**
         * 广告商
         */
        //最长5个赛季
        foreach ($seasonTeamList as $seasonRow){
            $playerAdvertiserList = Dao('Game_PlayerStadiumAdvertiser')->query("player_id=? and period >= ?", [$playerId, $seasonRow['period']]);
            foreach ($playerAdvertiserList as $playerAdvertiserInfo){
                unset($playerAdvertiserInfo['id']);
                //广告商
                Redis('PlayerStadium')->setPlayerAdvertiserInfo($playerId, $playerAdvertiserInfo['area_id'], $playerAdvertiserInfo['period'], $playerAdvertiserInfo['ad_id'], $playerAdvertiserInfo, $expireTime);
                //广告位下的广告商
                Redis('PlayerStadium')->addPlayerAdvertiserList($playerId, $playerAdvertiserInfo['area_id'], $playerAdvertiserInfo['period'], $playerAdvertiserInfo['ad_id'], $expireTime);
                $this->commitMulti();
            }
        }

        //签约,有效期内的
        $playerSigningList = Dao('Game_PlayerStadiumSigning')->query('player_id=? and signing_end_time>?', [$playerId, $now]);
        foreach ($playerSigningList as $playerSigningInfo){
            unset($playerSigningInfo['id']);
            //签约信息
            Redis('PlayerStadium')->setPlayerSigningInfo($playerId, $playerSigningInfo['area_id'], $playerSigningInfo['ad_id'],$playerSigningInfo, $expireTime);
            //签约的有效期
            Redis('PlayerStadium')->addPlayerSigningAdValidTimeList($playerId, $playerSigningInfo['area_id'], $playerSigningInfo['ad_id'], $playerSigningInfo['signing_end_time'], $expireTime);
            $this->commitMulti();
        }
        //日营收(只拿15天的)
        $shiwuDays = date('Ymd', strtotime("- 15 days"));
        $playerRevenueList = Dao('Game_PlayerStadiumRevenue')->query("player_id = ? and period >= ?", [$playerId, $shiwuDays]);
        foreach ($playerRevenueList as $playerRevenueInfo){
            unset($playerRevenueInfo['id']);
            Redis('PlayerStadium')->setPlayerStadiumRevenue($playerId, $playerRevenueInfo['period'], $playerRevenueInfo, $expireTime);
            $weekday = date('N', strtotime($playerRevenueInfo['period'])); // 获取星期几
            $monday_offset = $weekday - 1; // 计算距离星期一的天数
            $monday = date('Ymd', strtotime("-$monday_offset days", strtotime($playerRevenueInfo['period']))); // 计算周一的日期
            //赛季营收
            Redis('PlayerStadium')->setPlayerStadiumSeasonRevenue($playerId, $monday, $playerRevenueInfo, $expireTime);
            $this->commitMulti();
        }
        /**
         * 资源进度
         */
        $playerProgressList = Dao('Game_PlayerStadiumProgress')->query('player_id = ?', [$playerId]);
        foreach ($playerProgressList as $playerProgressInfo){
            unset($playerProgressInfo['id']);
            Redis('PlayerStadium')->setPlayerStadiumProgress($playerId, $playerProgressInfo['stadium_area_id'],
                $playerProgressInfo['level'], $playerProgressInfo['resource'],
                $playerProgressInfo, $expireTime);
            $this->commitMulti();
        }
        /**
         * 座椅
         */
        $playerSeatList = Dao('Game_PlayerStadiumSeat')->query('player_id=?', [$playerId]);
        foreach ($playerSeatList as $playerSeatInfo){
            unset($playerSeatInfo['id']);
            Redis('PlayerStadium')->setPlayerStadiumSeat($playerId, $playerSeatInfo['stadium_area_id'], $playerSeatInfo, $expireTime);
            $this->commitMulti();
            $areaRow = Static_Data::getStadiumAreaInfo($playerSeatInfo['stadium_area_id']);
            Redis('PlayerStadium')->addPlayerStadiumSeatAreaId($playerId, $areaRow['type'], $playerSeatInfo['stadium_area_id'], $expireTime);
            $this->commitMulti();
        }

        /**
         * 地板
         */
        $playerFloorList = Dao('Game_PlayerStadiumFloor')->query('player_id=?', [$playerId]);
        foreach ($playerFloorList as $playerFloorInfo){
            unset($playerFloorInfo['id']);
            Redis('PlayerStadium')->setPlayerStadiumFloorInfo($playerId, $playerFloorInfo['floor_id'], $playerFloorInfo, $expireTime);
            $this->commitMulti();
        }

        /**
         * 商店
         */
        $playerShopCounterInfo = Dao('Game_PlayerStadiumShopCounter')->find('player_id=?', [$playerId], 'max(batch) as batch');
        if(!empty($playerShopCounterInfo['batch'])){
            //柜台
            $playerShopCounterList = Dao('Game_PlayerStadiumShopCounter')->query('player_id=? and batch=?', [$playerId, $playerShopCounterInfo['batch']]);
            foreach ($playerShopCounterList as $playerShopCounterInfo){
                unset($playerShopCounterInfo['id']);
                Redis('PlayerStadium')->setPlayerStadiumShopCounter($playerId, $playerShopCounterInfo['batch'], $playerShopCounterInfo['counter_id'], $playerShopCounterInfo, $expireTime);
                $this->commitMulti();
                //商品所在柜台
                Redis('PlayerStadium')->setPlayerStadiumShopCounterId($playerId, $playerShopCounterInfo['batch'], $playerShopCounterInfo['shop_id'], $playerShopCounterInfo['counter_id'], $expireTime);
                $this->commitMulti();
            }
            //商品
            $playerShopList = Dao('Game_PlayerStadiumShop')->query('player_id=? and batch=?', [$playerId, $playerShopCounterInfo['batch']]);
            foreach ($playerShopList as $playerShopInfo){
                unset($playerShopInfo['id']);
                Redis('PlayerStadium')->setPlayerStadiumShop($playerId, $playerShopInfo['batch'], $playerShopInfo['shop_id'], $playerShopInfo, $expireTime);
                $this->commitMulti();
                //商品日收益(db不恢复，1天有效)
                //冠军商品（不恢复只有1周有效）
            }
            $this->commitMulti();
        }
        /**
         * 地板成就
         */
        $playerFloorAchievementList = Dao('Game_PlayerStadiumFloorAchievement')->query('player_id=?', [$playerId]);
        foreach ($playerFloorAchievementList as $playerFloorAchievementInfo){
            unset($playerFloorAchievementInfo['id']);
            Redis('PlayerStadium')->setPlayerStadiumFloorAchievement($playerId, $playerFloorAchievementInfo['floor_achievement_id'], $playerFloorAchievementInfo, $expireTime);
            $this->commitMulti();
        }
        /**
         * 工作人员
         */
        //招聘批次
        $playerRecruitBatchList = Dao('Game_PlayerStadiumRecruitBatch')->query('player_id=?', [$playerId]);
        foreach ($playerRecruitBatchList as $playerRecruitBatchInfo){
            unset($playerRecruitBatchInfo['id']);
            Redis('PlayerStadium')->setPlayerStadiumRecruitBatch($playerId, $playerRecruitBatchInfo['recruit_id'], $playerRecruitBatchInfo, $expireTime);
            $this->commitMulti();
            //招聘时长
            $playerRecruitTimeInfo = Dao('Game_PlayerStadiumRecruitTime')->find('player_id=? and recruit_id=? and period=?', [$playerId, $playerRecruitBatchInfo['recruit_id'], $playerRecruitBatchInfo['batch']]);
            unset($playerRecruitTimeInfo['id']);
            Redis('PlayerStadium')->setPlayerStadiumRecruitTime($playerId, $playerRecruitBatchInfo['recruit_id'], $playerRecruitBatchInfo['batch'], $playerRecruitTimeInfo, $expireTime);
            $this->commitMulti();
            //招聘名单
            $playerRecruitList = Dao('Game_PlayerStadiumRecruit')->query('player_id=? and recruit_id=? and period=?', [$playerId, $playerRecruitBatchInfo['recruit_id'], $playerRecruitBatchInfo['batch']]);
            foreach ($playerRecruitList as $playerRecruitInfo){
                unset($playerRecruitInfo['id']);
                //招聘人员信息
                Redis('PlayerStadium')->setPlayerStadiumRecruit($playerId, $playerRecruitBatchInfo['recruit_id'], $playerRecruitBatchInfo['batch'], $playerRecruitInfo['recruit_people_id'], $playerRecruitInfo, $expireTime);
                $this->commitMulti();
                //招聘人员ids
                Redis('PlayerStadium')->setPlayerStadiumRecruitPeriodPeopleIds($playerId, $playerRecruitBatchInfo['recruit_id'], $playerRecruitBatchInfo['batch'], $playerRecruitInfo['recruit_people_id'], $expireTime);
                $this->commitMulti();
            }
            //本期签约
            $playerPeriodSignList = Dao('Game_PlayerStadiumRecruitPeriodSign')->query('player_id=? and recruit_id=? and period=?', [$playerId, $playerRecruitBatchInfo['recruit_id'], $playerRecruitBatchInfo['batch']]);
            foreach ($playerPeriodSignList as $playerPeriodSignInfo){
                unset($playerPeriodSignInfo['id']);
                Redis('PlayerStadium')->setPlayerStadiumRecruitPeriodSign($playerId, $playerPeriodSignInfo['recruit_id'], $playerPeriodSignInfo['period'], $playerPeriodSignInfo['recruit_people_id'], $playerPeriodSignInfo, $expireTime);
                $this->commitMulti();
                //本期签约列表
                Redis('PlayerStadium')->setPlayerStadiumRecruitPeriodSignPeopleIds($playerId, $playerPeriodSignInfo['recruit_id'], $playerPeriodSignInfo['period'], $playerPeriodSignInfo['recruit_people_id'], $expireTime);
                $this->commitMulti();
            }
        }
        //签约信息
        $playerRecruitSignList = Dao('Game_PlayerStadiumRecruitSign')->query('player_id=? and dismissed_time=?', [$playerId, 0]);
        foreach ($playerRecruitSignList as $playerRecruitSignInfo){
            unset($playerRecruitSignInfo['id']);
            //签约信息
            Redis('PlayerStadium')->setPlayerStadiumRecruitSign($playerId, $playerRecruitSignInfo['recruit_people_id'], $playerRecruitSignInfo, $expireTime);
            $this->commitMulti();
            //签约人员ids
            $peopleRow = Static_Data::getStadiumRecruitPeopleInfo($playerRecruitSignInfo['recruit_people_id']);
            Redis('PlayerStadium')->setPlayerStadiumRecruitSignPeopleIds($playerId, $peopleRow['type'], $playerRecruitSignInfo['recruit_people_id'], $expireTime);
            $this->commitMulti();
            //签约的管理人员
            if($playerRecruitSignInfo['position'] == 1){
                Redis('PlayerStadium')->setPlayerStadiumRecruitPeopleManagement($playerId, $peopleRow['type'], $playerRecruitSignInfo['recruit_people_id'], $expireTime);
                $this->commitMulti();
            }
            //招聘人员ids
            Redis('PlayerStadium')->setPlayerStadiumRecruitPeopleIds($playerId, $peopleRow['recruit_id'],$playerRecruitSignInfo['recruit_people_id'], $expireTime);
            $this->commitMulti();
        }
        //候选人信息
        $playerRecruitCandidateSignList = Dao('Game_PlayerStadiumRecruitCandidateSign')->query('player_id=? and dismissed_time=?', [$playerId, 0]);
        foreach ($playerRecruitCandidateSignList as $playerRecruitCandidateSignInfo){
            unset($playerRecruitCandidateSignInfo['id']);
            //候选人签约
            Redis('PlayerStadium')->setPlayerStadiumRecruitCandidateSign($playerId, $playerRecruitCandidateSignInfo['recruit_people_id'], $playerRecruitCandidateSignInfo, $expireTime);
            $this->commitMulti();
            //候选人员ids
            $peopleRow = Static_Data::getStadiumRecruitPeopleInfo($playerRecruitCandidateSignInfo['recruit_people_id']);
            Redis('PlayerStadium')->setPlayerStadiumRecruitCandidateSignPeopleIds($playerId, $peopleRow['type'], $playerRecruitCandidateSignInfo['recruit_people_id'], $expireTime);
            $this->commitMulti();
            //招聘人员ids
            Redis('PlayerStadium')->setPlayerStadiumRecruitPeopleIds($playerId, $peopleRow['recruit_id'],$playerRecruitCandidateSignInfo['recruit_people_id'], $expireTime);
            $this->commitMulti();
        }
        //buff信息
        $playerBuffList = Dao('Game_PlayerStadiumBuff')->query('player_id=? and end_time>?', [$playerId, $now]);//end_time可负数表示过期
        foreach ($playerBuffList as $playerBuffInfo){
            $id = $playerBuffInfo['id'];
            unset($playerBuffInfo['id']);
            Redis('PlayerStadium')->setStadiumBuff($id, $playerBuffInfo, $expireTime);
            $this->commitMulti();
            //buff集合
            Redis('PlayerStadium')->setPlayerStadiumBuffIds($playerId, $id, $expireTime);
            $this->commitMulti();
        }
        //事件
        $period = date('Ymd', $now);
        $playerEventList = Dao('Game_PlayerStadiumEvent')->query('player_id=? and period>=?', [$playerId, $period]);
        foreach ($playerEventList as $playerEventInfo){
            unset($playerEventInfo['id']);
            //玩家事件
            Redis('PlayerStadium')->setPlayerStadiumEvent($playerId, $playerEventInfo['period'], $playerEventInfo['event_id'], $playerEventInfo, $expireTime);
            $eventRow = Static_Data::getStadiumEventRow($playerEventInfo['event_id']);
            //玩家事件类型集合
            Redis('PlayerStadium')->setPlayerStadiumPeriodEventType($playerId, $playerEventInfo['period'], $eventRow['event_type'], $expireTime);
            //玩家事件id集合
            Redis('PlayerStadium')->setPlayerStadiumPeriodEventList($playerId, $playerEventInfo['period'], $playerEventInfo['event_id'], $expireTime);
            $this->commitMulti();
        }
        $playerEventWeightList = Dao('Game_PlayerStadiumEventWeight')->query('player_id=?', [$playerId]);
        foreach ($playerEventWeightList as $playerEventWeightInfo){
            unset($playerEventWeightInfo['id']);
            Redis('PlayerStadium')->setPlayerStadiumEventWeight($playerId, $playerEventWeightInfo['event_id'], $playerEventWeightInfo, $expireTime);
            $this->commitMulti();
        }
        $this->commitMulti();
    }
}