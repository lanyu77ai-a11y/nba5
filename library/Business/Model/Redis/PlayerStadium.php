<?php

/**
 * @Notes:玩家球馆
 * @Interface Model_Redis_PlayerStadium
 * @author: Lvzhaoxing
 * @Time: 2023/5/9   11:56
 */
class Model_Redis_PlayerStadium extends Model_Redis_Base {
    const TABLE_PLAYER_STADIUM = 'player_stadium';//球馆表

    const TABLE_PLAYER_STADIUM_BUILD = 'player_stadium_build';//球场建设表

    const PLAYER_STADIUM_AREA_ID_LIST = 'player_stadium_area_id_list';//建设区域时间集合
    const PLAYER_STADIUM_AREA_ID_LEVEL_LIST = 'player_stadium_area_id_level_list';//建设id与等级关系

    const TABLE_PLAYER_STADIUM_ADVERTISER = 'player_stadium_advertiser';//生成的广告商表
    const PLAYER_STADIUM_ADVERTISER_LIST = 'player_stadium_advertiser_list';//广告位下的批次广告商
    const TABLE_PLAYER_STADIUM_SIGNING = 'player_stadium_signing';//广告位的签约广告表
    const PLAYER_STADIUM_SIGING_AD_ID_LIST = 'player_stadium_siging_ad_id_list';//广告位签约的广告有效期集合

    const TABLE_PLAYER_STADIUM_REVENUE = 'player_stadium_revenue';//球馆日营收
    const PLAYER_STADIUM_SEASON_REVENUE = 'player_stadium_season_revenue';//赛季营收
    const PLAYER_STADIUM_RACE_PERIOD = 'player_stadium_race_period';//比赛批次
    const PLAYER_STADIUM_REVENUE_LIST = 'player_stadium_revenue_list';//玩家获得星币记录（一周）

    const PLAYER_STADIUM_NUMBER_SEAT_LIST = 'player_stadium_number_seat_list';//玩家上座人数（一周）

    const TABLE_PLAYER_STADIUM_PROGRESS = 'player_stadium_progress';//玩家球馆资源使用进度表

    const TABLE_PLAYER_STADIUM_FLOOR = 'player_stadium_floor';//玩家拥有的地板
    const TABLE_PLAYER_STADIUM_FLOOR_ACHIEVEMENT = 'player_stadium_floor_achievement';//玩家领取的地板成就

    const TABLE_PLAYER_STADIUM_SHOP_COUNTER = 'player_stadium_shop_counter';//玩家球馆商店柜台表

    const TABLE_PLAYER_STADIUM_SHOP = 'player_stadium_shop';//玩家球馆商品库存表

    const PLAYER_STADIUM_SHOP_COUNTER_RELATION = 'player_stadium_shop_counter_relation';//商品-柜台关系,商品查柜台

    const PLAYER_STADIUM_SHOP_REVENUE_HISTORY = 'player_stadium_shop_revenue_history';//玩家球馆商店日结算

    const PLAYER_STADIUM_SHOP_CHAMPION_BATCH = 'player_stadium_shop_champion_batch';//玩家冠军商品ID对应的批次号集合

    const TABLE_PLAYER_STADIUM_RECRUIT_TIME = 'player_stadium_recruit_time';//球馆招聘时间表
    const TABLE_PLAYER_STADIUM_RECRUIT_BATCH = 'player_stadium_recruit_batch';//球馆招聘批次表
    const TABLE_PLAYER_STADIUM_RECRUIT = 'player_stadium_recruit';//玩家球馆招聘表
    const PLAYER_STADIUM_RECRUIT_PERIOD_PEOPLE_LIST = 'player_stadium_recruit_period_people_list';//玩家球馆招聘批次人员id集合
    const PLAYER_STADIUM_RECRUIT_PEOPLE_LIST = 'player_stadium_recruit_people_list';//玩家球馆招聘人员id集合
    const TABLE_PLAYER_STADIUM_RECRUIT_SIGN = 'player_stadium_recruit_sign';//玩家球馆招聘签约表
    const PLAYER_STADIUM_RECRUIT_SIGN_LIST = 'player_stadium_recruit_sign_list';//玩家球馆签约人员id集合
    const PLAYER_STADIUM_RECRUIT_CANDIDATE_SIGN_LIST = 'player_stadium_recruit_candidate_sign_list';//候选人签约人员id集合
    const TABLE_PLAYER_STADIUM_RECRUIT_CANDIDATE_SIGN = 'player_stadium_recruit_candidate_sign';//候选人签约表
    const TABLE_PLAYER_STADIUM_RECRUIT_PERIOD_SIGN = 'player_stadium_recruit_period_sign';//本期签约表
    const PLAYER_STADIUM_RECRUIT_PERIOD_SIGN_LIST = 'player_stadium_recruit_period_sign_list';//本期签约人员id集合
    const PLAYER_STADIUM_RECRUIT_MANAGEMENT_PEOPLE = 'player_stadium_recruit_management_people';//签约的管理人员
    const TABLE_PLAYER_STADIUM_BUFF = 'player_stadium_buff';//球馆增益记录表（有效性）
    const PLAYER_STADIUM_BUFF_LIST = 'player_stadium_buff_list';//玩家球馆增益记录表（有效性）
    const TABLE_PLAYER_STADIUM_EVENT_WEIGHT = 'player_stadium_event_weight';//玩家球馆事件权重表
    const TABLE_PLAYER_STADIUM_EVENT = 'player_stadium_event';//玩家球馆事件
    const PLAYER_STADIUM_PERIOD_EVENT_TYPE_LIST = 'player_stadium_period_event_type_list';//玩家本批次事件类型集合（每个类型只能触发一次）
    const PLAYER_STADIUM_PERIOD_EVENT_LIST = 'player_stadium_period_event_list';//玩家本批次事件id集合
    const TABLE_PLAYER_STADIUM_SEAT = 'player_stadium_seat';//座椅增量表
    const PLAYER_STADIUM_SEAT_IDS = 'player_stadium_seat_ids';//座椅升级的area_id集合



    /**
     * [getPlayerStadium 获取玩家球馆信息]
     * @param $playerId
     * @param array $field
     * @return array|bool|int|string
     * @Author: Lvzhaoxing
     * @Time: 2023/5/9   20:18
     */
    public function getPlayerStadium($playerId, $field=[]){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM, $playerId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [setPlayerStadium 设置玩家球馆信息]
     * @param $playerId
     * @param $field
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2023/5/9   20:19
     */
    public function setPlayerStadium($playerId, $field, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM, $playerId]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [incrPlayerStadium 球馆信息增量]
     * @param $playerId
     * @param $count
     * @Author: Lvzhaoxing
     * @Time: 2023/9/12   15:06
     */
    public function incrPlayerStadium($playerId, $count, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM, $playerId]);
        $this->redis->hIncrBy($key, $field, $count);
    }

    /**
     * [getPlayerStadiumBuildList 批量获取玩家球场建设数据]
     * @param $playerId
     * @param $stadiumAreaIds
     * @param array $field
     * @return array|false|void
     * @Author: Lvzhaoxing
     * @Time: 2023/5/29   14:04
     */
    public function getPlayerStadiumBuildList($playerId, $stadiumAreaIds, $field=[]){
        $keys= [];
        foreach ($stadiumAreaIds as $stadiumAreaId) {
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_STADIUM_BUILD, $playerId, $stadiumAreaId]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * [getPlayerStadiumBuild 获取玩家球场建设数据]
     * @param $playerId
     * @param $stadiumAreaId
     * @param array $field
     * @return array|bool|int|string
     * @Author: Lvzhaoxing
     * @Time: 2023/5/9   13:15
     */
    public function getPlayerStadiumBuild($playerId, $stadiumAreaId, $field=[]){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_BUILD, $playerId, $stadiumAreaId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [pipePlayerStadium 批量获取玩家球场建设数据]
     * @param $playerId
     * @param $areaIds
     * @param $field
     * @return array|false|void
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/1/19   17:19
     */
    public function pipePlayerStadium($playerId, $areaIds, $field){
        $keys = [];
        foreach ($areaIds as $areaId){
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_STADIUM_BUILD, $playerId, $areaId]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * [setPlayerStadiumBuild 设置玩家球场建设数据]
     * @param $playerId
     * @param $stadiumAreaId
     * @param $fields
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2023/5/9   13:14
     */
    public function setPlayerStadiumBuild($playerId, $stadiumAreaId, $field, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_BUILD, $playerId, $stadiumAreaId]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key , $expireTime);
    }

    /**
     * [incrPlayerStadiumBuild 自增玩家球馆建设信息]
     * @param $playerId
     * @param $stadiumAreaId
     * @param $filedName
     * @param $count
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2023/5/9   20:29
     */
    public function incrPlayerStadiumBuild($playerId, $stadiumAreaId, $filedName, $count=1){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_STADIUM_BUILD, $playerId, $stadiumAreaId));
        $this->redis->hIncrBy($key, $filedName, $count);
    }

    /**
     * [setPlayerStadiumBuildIDList 设置玩家球场建设时长集合:只能同时建造2个]
     * @param $playerId
     * @param $stadiumAreaId
     * @param $exTime
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2023/5/9   14:13
     */
    public function setPlayerStadiumBuildIDList($playerId, $type, $stadiumAreaId, $exTime, $expireTime){
        $key = tt_create_rkey([self::PLAYER_STADIUM_AREA_ID_LIST, $playerId, $type]);
        $this->redis->zAdd($key, $exTime, $stadiumAreaId);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [getPlayerStadiumBuildIDList 获取玩家球场建设时长集合]
     * @param $playerId
     * @param $type
     * @param int $start
     * @param int $end
     * @return array|void
     * @Author: Lvzhaoxing
     * @Time: 2023/5/22   21:02
     */
    public function getPlayerStadiumBuildIDList($playerId, $type, $start=0, $end=-1){
        $key = tt_create_rkey([self::PLAYER_STADIUM_AREA_ID_LIST, $playerId, $type]);
        return $this->redis->zRevRange($key, $start, $end, true);
    }

    /**
     * [setPlayerStadiumBuildIDLevelList 设置玩家球场建设id与等级关系：快速获取人数]
     * @param $playerId
     * @param $stadiumAreaId
     * @param $level
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2023/5/18   16:53
     */
    public function setPlayerStadiumBuildIDLevelList($playerId, $stadiumAreaId, $level, $expireTime){
        $key = tt_create_rkey([self::PLAYER_STADIUM_AREA_ID_LEVEL_LIST, $playerId]);
        $this->redis->zAdd($key, $level, $stadiumAreaId);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [getPlayerStadiumBuildIDList 获取玩家球场建设id与等级关系：快速获取人数]
     * @param $playerId
     * @param int $start
     * @param int $end
     * @return array|void
     * @Author: Lvzhaoxing
     * @Time: 2023/5/9   14:17
     */
    public function getPlayerStadiumBuildIDLevelList($playerId, $start=0, $end=-1){
        $key = tt_create_rkey([self::PLAYER_STADIUM_AREA_ID_LEVEL_LIST, $playerId]);
        return $this->redis->zRevRange($key, $start, $end, true);
    }

    /**
     * [getPlayerStadiumBuildIdLevelScore 获取玩家某建造区域的等级]
     * @param $playerId
     * @param $stadiumAreaId
     * @return float
     * @Author: Lvzhaoxing
     * @Time: 2023/7/28   17:22
     */
    public function getPlayerStadiumBuildIdLevelScore($playerId, $stadiumAreaId){
        $key = tt_create_rkey([self::PLAYER_STADIUM_AREA_ID_LEVEL_LIST, $playerId]);
        return $this->redis->zScore($key, $stadiumAreaId);
    }




    /**
     * [getPlayerStadiumRevenueInfo 获取球馆日营收]
     * @param $playerId
     * @param $periods
     * @param array $field
     * @Author: Lvzhaoxing
     * @Time: 2023/5/23   13:57
     */
    public function getPlayerStadiumRevenueInfo($playerId, $period, $field=[]){
        $key= tt_create_rkey([self::TABLE_PLAYER_STADIUM_REVENUE, $playerId, $period]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [getPlayerStadiumRevenue 批量获取球馆日营收]
     * @param $playerId
     * @param $periods
     * @param array $field
     * @Author: Lvzhaoxing
     * @Time: 2023/5/23   13:57
     */
    public function getPlayerStadiumRevenue($playerId, $periods, $field=[]){
        $keys= [];
        foreach ($periods as $period) {
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_STADIUM_REVENUE, $playerId, $period]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * [incrPlayerStadiumRevenue 设置球馆日营收]
     * @param $playerId
     * @param $period
     * @param $fieldName
     * @param $value
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2023/5/22   19:56
     */
    public function incrPlayerStadiumRevenue($playerId, $period, $fieldName, $value, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_REVENUE, $playerId, $period]);
        $this->redis->hIncrBy($key, $fieldName, $value);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [setPlayerStadiumRevenue 设置球馆日营收]
     * @param $playerId
     * @param $period
     * @param array $fields
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2023/5/23   19:04
     */
    public function setPlayerStadiumRevenue($playerId, $period, $fields, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_REVENUE, $playerId, $period]);
        $this->redis->hMSet($key, $fields);
        $this->redis->expireAt($key, $expireTime);
    }


    /**
     * [incrPlayerStadiumSeasonRevenue 设置赛季总营收]
     * @param $playerId
     * @param $period
     * @param $fieldName
     * @param $value
     * @Author: Lvzhaoxing
     * @Time: 2023/5/22   20:38
     */
    public function incrPlayerStadiumSeasonRevenue($playerId, $period, $fieldName, $value, $expireTime){
        $key = tt_create_rkey([self::PLAYER_STADIUM_SEASON_REVENUE, $playerId, $period]);
        $this->redis->hIncrBy($key, $fieldName, $value);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [setPlayerStadiumSeasonRevenue 设置赛季总营收]
     * @param $playerId
     * @param $period
     * @param array $field
     * @Author: Lvzhaoxing
     * @Time: 2023/5/23   19:13
     */
    public function setPlayerStadiumSeasonRevenue($playerId, $period, $field, $expireTime){
        $key = tt_create_rkey([self::PLAYER_STADIUM_SEASON_REVENUE, $playerId, $period]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [getPlayerStadiumSeasonRevenue 获取赛季总营收]
     * @param $playerId
     * @param $period
     * @param array $field
     * @Author: Lvzhaoxing
     * @Time: 2023/5/23   19:13
     */
    public function getPlayerStadiumSeasonRevenue($playerId, $period, $field){
        $key = tt_create_rkey([self::PLAYER_STADIUM_SEASON_REVENUE, $playerId, $period]);
        return $this->getInfoByKey($key, $field);
    }















    /******************  招商  */

    /**
     * [getPlayerAdvertiserList 获取广告位的批次广告商列表：广告位的批次广告商列表(广告id)]
     * @param $playerId
     * @param $areaId
     * @param $period
     * @Author: Lvzhaoxing
     * @Time: 2023/9/25   15:14
     */
    public function getPlayerAdvertiserList($playerId, $areaId, $period){
        $key = tt_create_rkey([self::PLAYER_STADIUM_ADVERTISER_LIST, $playerId, $areaId, $period]);
        return $this->redis->sMembers($key);
    }

    /**
     * [addPlayerAdvertiserList 设置广告位的批次广告商列表：广告位的批次广告商列表(广告id)]
     * @param $playerId
     * @param $areaId
     * @param $period
     * @param $adId
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2023/9/25   15:25
     */
    public function addPlayerAdvertiserList($playerId, $areaId, $period, $adId, $expireTime){
        $key = tt_create_rkey([self::PLAYER_STADIUM_ADVERTISER_LIST, $playerId, $areaId, $period]);
        $this->redis->sAdd($key, $adId);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [getPlayerAdvertiserInfo 获取广告位的批次广告商信息]
     * @param $playerId
     * @param $areaId
     * @param $period
     * @param $adId
     * @param $field
     * @return array|bool|int|string
     * @Author: Lvzhaoxing
     * @Time: 2023/9/25   15:12
     */
    public function getPlayerAdvertiserInfo($playerId, $areaId, $period, $adId, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_ADVERTISER, $playerId, $areaId, $period, $adId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [pipePlayerAdvertiserList 批量获取广告位的批次广告商信息]
     * @param $playerId
     * @param $areaAdIds
     * @param $field
     * @return array|false|void
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/10/16   13:42
     */
    public function pipePlayerAdvertiserList($playerId, $areaAdIds, $field){
        $keys = [];
        foreach ($areaAdIds as $area){
            $period = $area[0];
            $areaId = $area[1];
            $adId = $area[2];
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_STADIUM_ADVERTISER, $playerId, $areaId, $period, $adId]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * [setPlayerAdvertiserInfo 设置广告位的批次广告商信息]
     * @param $playerId
     * @param $areaId
     * @param $period
     * @param $adId
     * @param $field
     * @Author: Lvzhaoxing
     * @Time: 2023/9/25   15:22
     */
    public function setPlayerAdvertiserInfo($playerId, $areaId, $period, $adId, $field, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_ADVERTISER, $playerId, $areaId, $period, $adId]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }



    /**
     * [getPlayerSigningAdValidTimeList 获取广告位的广告有效期列表:广告位下的广告有效期集合]
     * @param $playerId
     * @param $areaId
     * @param $adId
     * @param $exTime
     * @Author: Lvzhaoxing
     * @Time: 2023/9/25   15:45
     */
    public function getPlayerSigningAdValidTimeList($playerId, $areaId, $start, $end){
        $key = tt_create_rkey([self::PLAYER_STADIUM_SIGING_AD_ID_LIST, $playerId, $areaId]);
        return $this->redis->zRevRange($key, $start, $end, true);
    }

    /**
     * [pipePlayerSigningAdValidTimeList 批量获取广告位的广告有效期列表:广告位下的广告有效期集合]
     * @param $playerId
     * @param $areaIds
     * @param $start
     * @param $end
     * @Author: Lvzhaoxing
     * @Time: 2024/4/3   14:38
     */
    public function pipePlayerSigningAdValidTimeList($playerId, $areaIds, $start, $end){
        $keys = [];
        foreach ($areaIds as $areaId){
            $keys[] = tt_create_rkey([self::PLAYER_STADIUM_SIGING_AD_ID_LIST, $playerId, $areaId]);
        }
        return $this->redis->pipeline($keys, 'zRevRange', $start, $end, true);
    }

    /**
     * [addPlayerSigningAdValidTimeList 设置广告位的广告有效期列表：广告位下的广告有效期集合]
     * @param $playerId
     * @param $areaId
     * @param $adId
     * @param $exTime
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2023/9/25   15:53
     */
    public function addPlayerSigningAdValidTimeList($playerId, $areaId, $adId, $exTime, $expireTime){
        $key = tt_create_rkey([self::PLAYER_STADIUM_SIGING_AD_ID_LIST, $playerId, $areaId]);
        $this->redis->zAdd($key, $exTime, $adId);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [getPlayerSigningInfo 获取广告位签约的广告信息]
     * @param $playerId
     * @param $areaId
     * @param $adId
     * @param $field
     * @return array|bool|int|string
     * @Author: Lvzhaoxing
     * @Time: 2023/9/25   15:42
     */
    public function getPlayerSigningInfo($playerId, $areaId, $adId, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_SIGNING, $playerId, $areaId, $adId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [pipePlayerSigningList 批量获取广告位签约的广告信息]
     * @param $playerId
     * @param $areaId
     * @param $field
     * @Author: Lvzhaoxing
     * @Time: 2023/10/16   13:12
     */
    public function pipePlayerSigningList($playerId, $areaAdIds, $field){
        $keys = [];
        foreach ($areaAdIds as $area){
            $areaId = $area[0];
            $adId = $area[1];
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_STADIUM_SIGNING, $playerId, $areaId, $adId]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * [setPlayerSigningInfo 设置广告位签约的广告信息]
     * @param $playerId
     * @param $areaId
     * @param $adId
     * @param $field
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2023/9/25   15:43
     */
    public function setPlayerSigningInfo($playerId, $areaId, $adId, $field, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_SIGNING, $playerId, $areaId, $adId]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [incrPlayerSigningInfo 广告位签约的广告信息的结算赛季数量]
     * @param $playerId
     * @param $areaId
     * @param $adId
     * @Author: Lvzhaoxing
     * @Time: 2023/10/23   10:51
     */
    public function incrPlayerSigningInfo($playerId, $areaId, $adId){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_SIGNING, $playerId, $areaId, $adId]);
        $this->redis->hIncrBy($key, 'revenue_season_num', 1);
    }

    /**
     * [getPlayerStadiumRacePeriodList 获取比赛批次的比赛id]
     * @param $playerId
     * @param $period
     * @return array|false|void
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/10/17   16:27
     */
    public function getPlayerStadiumRacePeriodList($playerId, $period){
        $key = tt_create_rkey([self::PLAYER_STADIUM_RACE_PERIOD, $playerId, $period]);
        return $this->redis->lRange($key, 0, -1);
    }

    /**
     * [setPlayerStadiumRacePeriod 设置比赛批次的比赛id]
     * @param $playerId
     * @param $period
     * @param $matchId
     * @Author: Lvzhaoxing
     * @Time: 2023/10/17   16:37
     */
    public function setPlayerStadiumRacePeriod($playerId, $period, $matchId){
        $key = tt_create_rkey([self::PLAYER_STADIUM_RACE_PERIOD, $playerId, $period]);
        $this->redis->rPush($key, $matchId);
        $this->redis->expireAt($key, strtotime($period)+15*86400);
    }

    /**
     * 玩家球馆星币收益列表（本周）
     * @param $serverId
     * @param $period
     * @param $playerId
     * @param $score
     */
    public function addPlayerStadiumRevenueList($serverId, $period, $playerId, $score) {
        $key = tt_create_rkey([self::PLAYER_STADIUM_REVENUE_LIST, $serverId, $period]);
        $this->solidRedis->zIncrBy($key, $score, $playerId);
        $this->solidRedis->expire($key, 86400 * 15);
    }

    public function addPlayerStadiumRevenueListNoTTL($serverId, $period, $playerId, $score) {
        $key = tt_create_rkey([self::PLAYER_STADIUM_REVENUE_LIST, $serverId, $period]);
        $this->solidRedis->zIncrBy($key, $score, $playerId);
    }

    public function expirePlayerStadiumRevenueList($serverId, $period, $expire) {
        $key = tt_create_rkey([self::PLAYER_STADIUM_REVENUE_LIST, $serverId, $period]);
        $this->solidRedis->expire($key, $expire);
    }

    /**
     * 获取球馆星币收益（本周）
     * @param $serverId
     * @param $period
     * @param $end
     * @return array|void
     */
    public function getPlayerStadiumRevenueList($serverId, $period, $end) {
        $key = tt_create_rkey([self::PLAYER_STADIUM_REVENUE_LIST, $serverId, $period]);
        return $this->solidRedis->zRevRange($key, 0, $end, true);
    }

    /**
     * 获取玩家球馆收益（本周）
     * @param $serverId
     * @param $period
     * @param $playerId
     * @return float
     */
    public function getPlayerStadiumRevenueScore($serverId, $period, $playerId) {
        $key = tt_create_rkey([self::PLAYER_STADIUM_REVENUE_LIST, $serverId, $period]);
        return (int)$this->solidRedis->zScore($key, $playerId);
    }

    /**
     * 玩家球馆上座人数列表（本周）
     * @param $serverId
     * @param $period
     * @param $playerId
     * @param $num
     */
    public function addPlayerStadiumNumberSeatList($serverId, $period, $playerId, $num) {
        $key = tt_create_rkey([self::PLAYER_STADIUM_NUMBER_SEAT_LIST, $serverId, $period]);
        $this->solidRedis->zIncrBy($key, $num, $playerId);
        $this->solidRedis->expire($key, 86400 * 15);
    }

    public function addPlayerStadiumNumberSeatListNoTTL($serverId, $period, $playerId, $num) {
        $key = tt_create_rkey([self::PLAYER_STADIUM_NUMBER_SEAT_LIST, $serverId, $period]);
        $this->solidRedis->zIncrBy($key, $num, $playerId);
    }

    public function expirePlayerStadiumNumberSeatList($serverId, $period, $expire) {
        $key = tt_create_rkey([self::PLAYER_STADIUM_NUMBER_SEAT_LIST, $serverId, $period]);
        $this->solidRedis->expire($key, $expire);
    }

    /**
     * 获取球馆星币收益（本周）
     * @param $serverId
     * @param $period
     * @param $end
     * @return array|void
     */
    public function getPlayerStadiumNumberSeatList($serverId, $period, $end) {
        $key = tt_create_rkey([self::PLAYER_STADIUM_NUMBER_SEAT_LIST, $serverId, $period]);
        return $this->solidRedis->zRevRange($key, 0, $end, true);
    }

    /**
     * 获取玩家球馆上座人数（本周）
     * @param $serverId
     * @param $period
     * @param $playerId
     * @return float
     */
    public function getPlayerStadiumNumberSeatNum($serverId, $period, $playerId) {
        $key = tt_create_rkey([self::PLAYER_STADIUM_NUMBER_SEAT_LIST, $serverId, $period]);
        return (int)$this->solidRedis->zScore($key, $playerId);
    }

    /**
     * [getPlayerStadiumProgress 获取玩家资源进度]
     * @param $playerId
     * @param $stadiumAreaId
     * @param $level
     * @param $resource
     * @Author: Lvzhaoxing
     * @Time: 2023/11/14   10:10\
     */
    public function getPlayerStadiumProgress($playerId, $stadiumAreaId, $level, $resource, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_PROGRESS, $playerId, $stadiumAreaId, $level, $resource]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [pipePlayerStadiumProgress 批量获取玩家资源进度]
     * @param $playerId
     * @param $stadiumAreaId
     * @param $level
     * @param $resources
     * @param $field
     * @return array|false|void
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/11/14   10:20
     */
    public function pipePlayerStadiumProgress($playerId, $stadiumAreaId, $level, $resources, $field){
        $keys = [];
        foreach ($resources as $resource){
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_STADIUM_PROGRESS, $playerId, $stadiumAreaId, $level, $resource]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * [hincrPlayerStadiumProgress 增加玩家资源进度]
     * @param $playerId
     * @param $stadiumAreaId
     * @param $level
     * @param $resource
     * @param $value
     * @Author: Lvzhaoxing
     * @Time: 2023/11/14   10:11
     */
    public function hincrPlayerStadiumProgress($playerId, $stadiumAreaId, $level, $resource, $value, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_PROGRESS, $playerId, $stadiumAreaId, $level, $resource]);
        $this->redis->hIncrBy($key, 'progress', $value);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @param $playerId
     * @param $stadiumAreaId
     * @param $level
     * @param $resource
     * @param $data
     * @param $expireTime
     * @return void
     */
    public function setPlayerStadiumProgress($playerId, $stadiumAreaId, $level, $resource, $data, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_PROGRESS, $playerId, $stadiumAreaId, $level, $resource]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [getPlayerStadiumFloorInfo 获取玩家获得的某个地板]
     * @param $playerId
     * @param $floorId
     * @param $field
     * @return array|bool|int|string
     * @Author: Lvzhaoxing
     * @Time: 2023/12/21   21:13
     */
    public function getPlayerStadiumFloorInfo($playerId, $floorId, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_FLOOR, $playerId, $floorId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [pipePlayerStadiumFloor 批量获取玩家获得的某个地板]
     * @param $playerId
     * @param $floorIds
     * @param $field
     * @Author: Lvzhaoxing
     * @Time: 2023/12/22   15:31
     */
    public function pipePlayerStadiumFloor($playerId, $floorIds, $field){
        $keys = [];
        foreach ($floorIds as $floorId){
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_STADIUM_FLOOR, $playerId, $floorId]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * [setPlayerStadiumFloorInfo 保存获得的地板]
     * @param $playerId
     * @param $floorId
     * @param $field
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2023/12/21   21:18
     */
    public function setPlayerStadiumFloorInfo($playerId, $floorId, $field, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_FLOOR, $playerId, $floorId]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [getPlayerStadiumFloorAchievementInfo 获取玩家获得地板成就行]
     * @param $playerId
     * @param $achievementId
     * @param $field
     * @Author: Lvzhaoxing
     * @Time: 2024/4/7   14:35
     */
    public function getPlayerStadiumFloorAchievementInfo($playerId, $achievementId, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_FLOOR_ACHIEVEMENT, $playerId, $achievementId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [pipePlayerStadiumFloorAchievement 批量获取玩家获得地板成就]
     * @param $playerId
     * @param $achievementIds
     * @param $field
     * @return array|false|void
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/4/7   14:38
     */
    public function pipePlayerStadiumFloorAchievement($playerId, $achievementIds, $field){
        $keys = [];
        foreach ($achievementIds as $achievementId){
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_STADIUM_FLOOR_ACHIEVEMENT, $playerId, $achievementId]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * [setPlayerStadiumFloorAchievement 保存玩家获得地板成就]
     * @param $playerId
     * @param $achievementId
     * @param $field
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/4/7   14:44
     */
    public function setPlayerStadiumFloorAchievement($playerId, $achievementId, $field, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_FLOOR_ACHIEVEMENT, $playerId, $achievementId]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }


    /**
     * [getPlayerStadiumShopInfo 获取玩家商品信息]
     * @param $playerId
     * @param $batch
     * @param $shopId
     * @param $field
     * @return array|bool|int|string
     * @Author: Lvzhaoxing
     * @Time: 2024/3/15   11:09
     */
    public function getPlayerStadiumShopInfo($playerId, $batch, $shopId, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_SHOP, $playerId, $batch, $shopId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [pipePlayerStadiumShopList 批量获取玩家商品信息]
     * @param $playerId
     * @param $batch
     * @param $shopIds
     * @param $field
     * @Author: Lvzhaoxing
     * @Time: 2024/3/15   11:10
     */
    public function pipePlayerStadiumShopList($playerId, $batch, $shopIds, $field){
        $keys = [];
        foreach ($shopIds as $shopId){
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_STADIUM_SHOP, $playerId, $batch, (int)$shopId]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * [setPlayerStadiumShop 保存玩家商品信息]
     * @param $playerId
     * @param $batch
     * @param $shopId
     * @param $field
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/3/15   11:14
     */
    public function setPlayerStadiumShop($playerId, $batch, $shopId, $field, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_SHOP, $playerId, $batch, $shopId]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [hincrPlayerStadiumShop 玩家商品库存增量]
     * @param $playerId
     * @param $batch
     * @param $shopId
     * @param $value
     * @Author: Lvzhaoxing
     * @Time: 2024/3/15   11:30
     */
    public function hincrPlayerStadiumShop($playerId, $batch, $shopId, $field, $value, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_SHOP, $playerId, $batch, $shopId]);
        $this->redis->hIncrBy($key, $field, $value);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [getPlayerStadiumShopCounterInfo 获取玩家柜台的商品]
     * @param $playerId
     * @param $batch
     * @param $counterId
     * @param $field
     * @Author: Lvzhaoxing
     * @Time: 2024/3/15   13:08
     */
    public function getPlayerStadiumShopCounterInfo($playerId, $batch, $counterId, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_SHOP_COUNTER, $playerId, $batch, $counterId]);
        return $this->redis->hMGet($key, $field);
    }

    /**
     * [pipePlayerStadiumShopCounterList 批量获取玩家柜台的商品]
     * @param $playerId
     * @param $batch
     * @param $counterIds
     * @param $field
     * @return array|false|void
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/3/15   13:11
     */
    public function pipePlayerStadiumShopCounterList($playerId, $batch, $counterIds, $field){
        $keys = [];
        foreach ($counterIds as $counterId){
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_STADIUM_SHOP_COUNTER, $playerId, $batch, $counterId]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * [setPlayerStadiumShopCounter 保存玩家柜台上架的商品]
     * @param $playerId
     * @param $batch
     * @param $counterId
     * @param $field
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/3/18   10:46
     */
    public function setPlayerStadiumShopCounter($playerId, $batch, $counterId, $field, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_SHOP_COUNTER, $playerId, $batch, $counterId]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }


    /**
     * [pipePlayerStadiumShopRevenueDayHistory 批量获取球馆商店日收益]
     * @param $playerId
     * @param $batch
     * @param $field
     * @return array|bool|int|string
     * @Author: Lvzhaoxing
     * @Time: 2024/3/19   11:51
     */
    public function pipePlayerStadiumShopRevenueDayHistory($playerId, $batchs, $field){
        $keys = [];
        foreach ($batchs as $batch){
            $keys[] = tt_create_rkey([self::PLAYER_STADIUM_SHOP_REVENUE_HISTORY, $playerId, $batch]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * [hincrPlayerStadiumShopRevenueDayHistory 保存球馆商店商品日收益]
     * @param $playerId
     * @param $batch（ymd.shop_id）
     * @param $field
     * @param $value
     * @return int
     * @Author: Lvzhaoxing
     * @Time: 2024/3/21   13:10
     */
    public function hincrPlayerStadiumShopRevenueDayHistory($playerId, $batch, $field, $value){
        $key = tt_create_rkey([self::PLAYER_STADIUM_SHOP_REVENUE_HISTORY, $playerId, $batch]);
        return $this->redis->hIncrBy($key, $field, $value);
    }

    /**
     * [setPlayerStadiumShopRevenueDayHistory 保存球馆商店商品日收益]
     * @param $playerId
     * @param $batch （ymd.shop_id）
     * @param $field
     * @Author: Lvzhaoxing
     * @Time: 2024/3/19   11:50
     */
    public function setPlayerStadiumShopRevenueDayHistory($playerId, $batch, $field, $expireTime){
        $key = tt_create_rkey([self::PLAYER_STADIUM_SHOP_REVENUE_HISTORY, $playerId, $batch]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }


    /**
     * [getPlayerStadiumShopCounterId 获取商品所在的柜台]
     * @param $playerId
     * @param $batch
     * @param $shopId
     * @param $counterId
     * @Author: Lvzhaoxing
     * @Time: 2024/3/20   13:52
     */
    public function getPlayerStadiumShopCounterId($playerId, $batch, $shopId){
        $key = tt_create_rkey([self::PLAYER_STADIUM_SHOP_COUNTER_RELATION, $playerId, $batch, $shopId]);
        return $this->redis->get($key);
    }

    /**
     * [pipePlayerStadiumShopCounterId 批量获取商品所在的柜台]
     * @param $playerId
     * @param $batch
     * @param $shopIds
     * @Author: Lvzhaoxing
     * @Time: 2024/3/20   13:56
     */
    public function pipePlayerStadiumShopCounterId($playerId, $batch, $shopIds){
        $keys = [];
        foreach ($shopIds as $shopId){
            $keys[] = tt_create_rkey([self::PLAYER_STADIUM_SHOP_COUNTER_RELATION, $playerId, $batch, $shopId]);
        }
        return $this->redis->pipeline($keys, 'get');
    }

    /**
     * [setPlayerStadiumShopCounterRelation 设置商品所在的柜台]
     * @param $playerId
     * @param $batch
     * @param $shopId
     * @param $counterId
     * @Author: Lvzhaoxing
     * @Time: 2024/3/20   13:54
     */
    public function setPlayerStadiumShopCounterId($playerId, $batch, $shopId, $counterId, $expireTime){
        $key = tt_create_rkey([self::PLAYER_STADIUM_SHOP_COUNTER_RELATION, $playerId, $batch, $shopId]);
        $this->redis->set($key, $counterId);
        $this->redis->expireAt($key, $expireTime);
    }


    /**
     * [getPlayerStadiumShopChampionBatch 获取玩家获得冠军商店]
     * @param $playerId
     * @param $expireTime
     * @return array
     * @Author: Lvzhaoxing
     * @Time: 2024/3/22   16:23
     */
    public function getPlayerStadiumShopChampionBatch($playerId, $field){
        $key = tt_create_rkey([self::PLAYER_STADIUM_SHOP_CHAMPION_BATCH, $playerId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [setPlayerStadiumShopChampionBatch 设置玩家获得冠军商店]
     * @param $playerId
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/3/22   16:25
     */
    public function setPlayerStadiumShopChampionBatch($playerId, $field, $expireTime){
        $key = tt_create_rkey([self::PLAYER_STADIUM_SHOP_CHAMPION_BATCH, $playerId]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [pipePlayerStadiumRecruitTime 批量获取招聘时长]
     * @param $playerId
     * @param $type
     * @Author: Lvzhaoxing
     * @Time: 2024/8/1   11:25
     */
    public function pipePlayerStadiumRecruitTime($playerId, $recruitArr, $field){
        $keys = [];
        foreach ($recruitArr as $row){
            $recruitId = $row[0];
            $batch = $row[1];
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_STADIUM_RECRUIT_TIME, $playerId, $recruitId, $batch]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * [getPlayerStadiumRecruitTimeInfo 获取招聘时长]
     * @param $playerId
     * @param $recruitId
     * @param $batch
     * @Author: Lvzhaoxing
     * @Time: 2024/8/1   13:37
     */
    public function getPlayerStadiumRecruitTime($playerId, $recruitId, $batch, $field=[]){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_RECRUIT_TIME, $playerId, $recruitId, $batch]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [setPlayerStadiumRecruitTime 设置招聘时长]
     * @param $playerId
     * @param $batch
     * @param $recruitId
     * @param $field
     * @param $expireTime
     * @Author: Lvzhaoxing
    */
    public function setPlayerStadiumRecruitTime($playerId, $recruitId, $batch, $field, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_RECRUIT_TIME, $playerId, $recruitId, $batch]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [delPlayerStadiumRecruitTime 删除招聘时长（已取消招聘）]
     * @param $playerId
     * @param $recruitId
     * @param $batch
     * @Author: Lvzhaoxing
     * @Time: 2024/8/1   17:47
     */
    public function delPlayerStadiumRecruitTime($playerId, $recruitId, $batch){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_RECRUIT_TIME, $playerId, $recruitId, $batch]);
        $this->redis->delete($key);
    }

    /**
     * [getPlayerStadiumRecruitPeriodPeopleIds 获取玩家批次招聘人员id集合]
     * @param $playerId
     * @param $type
     * @param $batch
     * @return array
     * @Author: Lvzhaoxing
     * @Time: 2024/8/1   11:15
     */
    public function getPlayerStadiumRecruitPeriodPeopleIds($playerId, $recruitId, $batch){
        $key = tt_create_rkey([self::PLAYER_STADIUM_RECRUIT_PERIOD_PEOPLE_LIST, $playerId, $recruitId, $batch]);
        return $this->redis->sMembers($key);
    }

    /**
     * [setPlayerStadiumRecruitPeriodPeopleIds 设置玩家批次招聘人员id集合]
     * @param $playerId
     * @param $batch
     * @param $recruitPeopleId
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/8/1   11:16
     */
    public function setPlayerStadiumRecruitPeriodPeopleIds($playerId, $recruitId, $batch, $recruitPeopleId, $expireTime){
        $key = tt_create_rkey([self::PLAYER_STADIUM_RECRUIT_PERIOD_PEOPLE_LIST, $playerId, $recruitId, $batch]);
        $this->redis->sAdd($key, $recruitPeopleId);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [delPlayerStadiumRecruitPeriodPeopleIds 删除批次招聘人员id集合]
     * @Time: 2024/8/1   18:04
     */
    public function delPlayerStadiumRecruitPeriodPeopleIds($playerId, $recruitId, $batch){
        $key = tt_create_rkey([self::PLAYER_STADIUM_RECRUIT_PERIOD_PEOPLE_LIST, $playerId, $recruitId, $batch]);
        $this->redis->delete($key);
    }

    /**
     * [pipePlayerStadiumRecruitPeopleIds 批量获取玩家招聘人员id集合]
     * @param $playerId
     * @param $recruitIds
     * @return array|false|null
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/8/21   16:16
     */
    public function pipePlayerStadiumRecruitPeopleIds($playerId, $recruitIds){
        $keys = [];
        foreach ($recruitIds as $recruitId){
            $keys[] = tt_create_rkey([self::PLAYER_STADIUM_RECRUIT_PEOPLE_LIST, $playerId, $recruitId]);
        }
        return $this->redis->pipeline($keys, 'sMembers');
    }

    /**
     * [getPlayerStadiumRecruitPeopleIds 获取玩家招聘人员id集合]
     * @param $playerId
     * @param $type
     * @return array
     * @Author: Lvzhaoxing
     * @Time: 2024/8/1   11:15
     */
    public function getPlayerStadiumRecruitPeopleIds($playerId, $recruitId){
        $key = tt_create_rkey([self::PLAYER_STADIUM_RECRUIT_PEOPLE_LIST, $playerId, $recruitId]);
        return $this->redis->sMembers($key);
    }

    /**
     * [setPlayerStadiumRecruitPeopleIds 设置玩家招聘人员id集合]
     * @param $playerId
     * @param $recruitPeopleId
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/8/1   11:16
     */
    public function setPlayerStadiumRecruitPeopleIds($playerId, $recruitId, $recruitPeopleId, $expireTime){
        $key = tt_create_rkey([self::PLAYER_STADIUM_RECRUIT_PEOPLE_LIST, $playerId, $recruitId]);
        $this->redis->sAdd($key, $recruitPeopleId);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [remPlayerStadiumRecruitPeopleIds 删除招聘人员id集合]
     * @Time: 2024/8/1   18:04
     */
    public function remPlayerStadiumRecruitPeopleIds($playerId, $recruitId, $peopleId){
        $key = tt_create_rkey([self::PLAYER_STADIUM_RECRUIT_PEOPLE_LIST, $playerId, $recruitId]);
        $this->redis->sRem($key, $peopleId);
    }

    /**
     * [pipePlayerStadiumRecruit 批量获取招聘人信息]
     * @param $playerId
     * @param $batch
     * @param $recruitPeopleIds
     * @return array|false|null
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/7/30   17:52
     */
    public function pipePlayerStadiumRecruit($playerId, $recruitId, $batch, $recruitPeopleIds){
        $keys = [];
        foreach ($recruitPeopleIds as $recruitPeopleId){
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_STADIUM_RECRUIT, $playerId, $recruitId, $batch, $recruitPeopleId]);
        }
        return $this->redis->pipeline($keys, 'get');
    }

    /**
     * [getPlayerStadiumRecruit 获取招聘人信息]
     * @Author: Lvzhaoxing
     * @Time: 2024/8/2   10:44
     */
    public function getPlayerStadiumRecruit($playerId, $recruitId, $batch, $recruitPeopleId, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_RECRUIT, $playerId, $recruitId, $batch, $recruitPeopleId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [setPlayerStadiumRecruit 保存招聘人信息]
     * @param $playerId
     * @param $batch
     * @param $recruitPeopleId
     * @param $field
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/8/1   15:02
     */
    public function setPlayerStadiumRecruit($playerId, $recruitId, $batch, $recruitPeopleId, $field, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_RECRUIT, $playerId, $recruitId, $batch, $recruitPeopleId]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [getPlayerStadiumRecruitBatch 获取玩家招聘批次号]
     * @param $playerId
     * @param $recruitId
     * @Author: Lvzhaoxing
     * @Time: 2024/8/5   14:46
     */
    public function getPlayerStadiumRecruitBatch($playerId, $recruitId, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_RECRUIT_BATCH, $playerId, $recruitId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [pipePlayerStadiumRecruitBatch 批量获取玩家招聘批次号]
     * @param $playerId
     * @param $recruitIds
     * @param $field
     * @return array|false|null
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/8/5   14:57
     */
    public function pipePlayerStadiumRecruitBatch($playerId, $recruitIds, $field){
        $keys = [];
        foreach ($recruitIds as $recruitId){
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_STADIUM_RECRUIT_BATCH, $playerId, $recruitId]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * [hincrPlayerStadiumRecruitBatch 设置玩家招聘批次号]
     * @param $playerId
     * @param $recruitId
     * @param $num
     * @Author: Lvzhaoxing
     * @Time: 2024/8/5   14:48
     */
    public function hincrPlayerStadiumRecruitBatch($playerId, $recruitId, $num, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_RECRUIT_BATCH, $playerId, $recruitId]);
        $this->redis->hIncrBy($key, 'batch', $num);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [setPlayerStadiumRecruitBatch 设置玩家招聘手气值]
     * @param $playerId
     * @param $recruitId
     * @param $field
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/8/5   16:18
     */
    public function setPlayerStadiumRecruitBatch($playerId, $recruitId, $field, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_RECRUIT_BATCH, $playerId, $recruitId]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [getPlayerStadiumRecruitSignPeopleIds 获取招聘签约名单id集合]
     * @param $playerId
     * @param $type 1：经理  2：啦啦队
     * @Author: Lvzhaoxing
     * @Time: 2024/8/2   16:01
     */
    public function getPlayerStadiumRecruitSignPeopleIds($playerId, $type){
        $key = tt_create_rkey([self::PLAYER_STADIUM_RECRUIT_SIGN_LIST, $playerId, $type]);
        return $this->redis->sMembers($key);
    }

    /**
     * [setPlayerStadiumRecruitSignPeopleIds 设置招聘签约名单id集合]
     * @param $playerId
     * @param $type
     * @param $peopleId
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/8/2   16:04
     */
    public function setPlayerStadiumRecruitSignPeopleIds($playerId, $type, $peopleId, $expireTime){
        $key = tt_create_rkey([self::PLAYER_STADIUM_RECRUIT_SIGN_LIST, $playerId, $type]);
        $this->redis->sAdd($key, $peopleId);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [remPlayerStadiumRecruitSignPeopleIds 移除招聘签约名单id]
     * @param $playerId
     * @param $type
     * @param $peopleId
     * @Author: Lvzhaoxing
     * @Time: 2024/8/2   16:31
     */
    public function remPlayerStadiumRecruitSignPeopleIds($playerId, $type, $peopleId){
        $key = tt_create_rkey([self::PLAYER_STADIUM_RECRUIT_SIGN_LIST, $playerId, $type]);
        $this->redis->sRem($key, $peopleId);
    }

    /**
     * [getPlayerStadiumRecruitCandidateSignPeopleIds 获取招候选人名单id集合]
     * @param $playerId
     * @param $type 1：经理  2：啦啦队
     * @Author: Lvzhaoxing
     * @Time: 2024/8/2   16:01
     */
    public function getPlayerStadiumRecruitCandidateSignPeopleIds($playerId, $type){
        $key = tt_create_rkey([self::PLAYER_STADIUM_RECRUIT_CANDIDATE_SIGN_LIST, $playerId, $type]);
        return $this->redis->sMembers($key);
    }

    /**
     * [setPlayerStadiumRecruitCandidateSignPeopleIds 设置候选人名单id集合]
     * @param $playerId
     * @param $type
     * @param $peopleId
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/8/2   16:04
     */
    public function setPlayerStadiumRecruitCandidateSignPeopleIds($playerId, $type, $peopleId, $expireTime){
        $key = tt_create_rkey([self::PLAYER_STADIUM_RECRUIT_CANDIDATE_SIGN_LIST, $playerId, $type]);
        $this->redis->sAdd($key, $peopleId);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [remPlayerStadiumRecruitCandidateSignPeopleIds 移除候选人名单id]
     * @param $playerId
     * @param $type
     * @param $peopleId
     * @Author: Lvzhaoxing
     * @Time: 2024/8/2   16:31
     */
    public function remPlayerStadiumRecruitCandidateSignPeopleIds($playerId, $type, $peopleId){
        $key = tt_create_rkey([self::PLAYER_STADIUM_RECRUIT_CANDIDATE_SIGN_LIST, $playerId, $type]);
        $this->redis->sRem($key, $peopleId);
    }

    /**
     * [pipePlayerStadiumRecruitCandidateSign 批量获取候选人签约信息]
     * @param $playerId
     * @param $peopleIds
     * @param $field
     * @return array|false|null
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/8/20   19:04
     */
    public function pipePlayerStadiumRecruitCandidateSign($playerId, $peopleIds, $field){
        $keys = [];
        foreach ($peopleIds as $peopleId){
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_STADIUM_RECRUIT_CANDIDATE_SIGN, $playerId, $peopleId]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * [getPlayerStadiumRecruitCandidateSign 获取候选人签约信息]
     * @Author: Lvzhaoxing
     * @Time: 2024/8/20   19:02
     */
    public function getPlayerStadiumRecruitCandidateSign($playerId, $peopleId, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_RECRUIT_CANDIDATE_SIGN, $playerId, $peopleId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [setPlayerStadiumRecruitCandidateSign 设置候选人签约信息]
     * @param $playerId
     * @param $peopleId
     * @param $field
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/8/20   19:03
     */
    public function setPlayerStadiumRecruitCandidateSign($playerId, $peopleId, $field, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_RECRUIT_CANDIDATE_SIGN, $playerId, $peopleId]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }


    /**
     * [getPlayerStadiumRecruitPeriodSign 获取本期签约人员信息]
     * @return array|bool|int|string
     * @Author: Lvzhaoxing
     * @Time: 2024/8/14   10:35
     */
    public function getPlayerStadiumRecruitPeriodSign($playerId, $recruitId, $period, $peopleId, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_RECRUIT_PERIOD_SIGN, $playerId, $recruitId, $period, $peopleId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [setPlayerStadiumRecruitPeriodSign 设置本期签约人员信息]
     * @Author: Lvzhaoxing
     * @Time: 2024/8/14   10:36
     */
    public function setPlayerStadiumRecruitPeriodSign($playerId, $recruitId, $period, $peopleId, $data, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_RECRUIT_PERIOD_SIGN, $playerId, $recruitId, $period, $peopleId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [getPlayerStadiumRecruitPeriodSignPeopleIds 获取本期签约人员id集合]
     * @return array
     * @Author: Lvzhaoxing
     * @Time: 2024/8/14   11:58
     */
    public function getPlayerStadiumRecruitPeriodSignPeopleIds($playerId, $recruitId, $period){
        $key = tt_create_rkey([self::PLAYER_STADIUM_RECRUIT_PERIOD_SIGN_LIST, $playerId, $recruitId, $period]);
        return $this->redis->sMembers($key);
    }

    /**
     * [setPlayerStadiumRecruitPeriodSignPeopleIds 设置本期签约人员id集合]
     * @Author: Lvzhaoxing
     * @Time: 2024/8/14   11:57
     */
    public function setPlayerStadiumRecruitPeriodSignPeopleIds($playerId, $recruitId, $period, $peopleId, $expireTime){
        $key = tt_create_rkey([self::PLAYER_STADIUM_RECRUIT_PERIOD_SIGN_LIST, $playerId, $recruitId, $period]);
        $this->redis->sAdd($key, $peopleId);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [pipePlayerStadiumRecruitSign 批量获取签约记录]
     * @param $playerId
     * @param $recruitPeopleIds
     * @Author: Lvzhaoxing
     * @Time: 2024/8/1   13:22
     */
    public function pipePlayerStadiumRecruitSign($playerId, $recruitPeopleIds, $field=[]){
        $keys = [];
        foreach ($recruitPeopleIds as $recruitPeopleId) {
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_STADIUM_RECRUIT_SIGN, $playerId, $recruitPeopleId]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * [getPlayerStadiumRecruitSign 获取签约记录]
     * @param $playerId
     * @param $recruitPeopleId
     * @Author: Lvzhaoxing
     * @Time: 2024/8/1   16:51
     */
    public function getPlayerStadiumRecruitSign($playerId, $recruitPeopleId, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_RECRUIT_SIGN, $playerId, $recruitPeopleId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [setPlayerStadiumRecruitSign 保存签约记录]
     * @param $playerId
     * @param $recruitPeopleId
     * @param $field
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/8/1   16:57
     */
    public function setPlayerStadiumRecruitSign($playerId, $recruitPeopleId, $field, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_RECRUIT_SIGN, $playerId, $recruitPeopleId]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }


    /**
     * [getPlayerStadiumRecruitPeopleManagement 获取管理人员id]
     * @param $playerId
     * @param $type 1经理 2啦啦队
     * @param $peopleId
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/8/7   16:14
     */
    public function getPlayerStadiumRecruitPeopleManagement($playerId, $type){
        $key = tt_create_rkey([self::PLAYER_STADIUM_RECRUIT_MANAGEMENT_PEOPLE, $playerId, $type]);
        return $this->redis->get($key);
    }

    /**
     * [setPlayerStadiumRecruitPeopleManagement 设置管理人员id]
     * @param $playerId
     * @param $type
     * @param $peopleId
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/8/7   16:14
     */
    public function setPlayerStadiumRecruitPeopleManagement($playerId, $type, $peopleId, $expireTime){
        $key = tt_create_rkey([self::PLAYER_STADIUM_RECRUIT_MANAGEMENT_PEOPLE, $playerId, $type]);
        $this->redis->set($key, $peopleId);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 玩家新buffid
     * @return int
     */
    public function getPlayerStadiumBuffCreateId() {
        return $this->getCreateId(self::TABLE_PLAYER_STADIUM_BUFF);
    }

    /**
     * [pipeStadiumBuff 批量获取球馆buff使用效果记录]
     * @param $id
     * @param $field
     * @Author: Lvzhaoxing
     * @Time: 2024/8/6   14:41
     */
    public function pipeStadiumBuff($ids, $field){
        $keys = [];
        foreach ($ids as $id){
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_STADIUM_BUFF, $id]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * [getStadiumBuff 获取球馆buff使用效果记录]
     * @param $id
     * @param $field
     * @Author: Lvzhaoxing
     * @Time: 2024/8/6   14:11
     */
    public function getStadiumBuff($id, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_BUFF, $id]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [setStadiumBuff 保存球馆buff使用效果记录]
     * @param $field
     * @Author: Lvzhaoxing
     * @Time: 2024/8/6   13:42
     */
    public function setStadiumBuff($id, $field, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_BUFF, $id]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [getPlayerStadiumBuffIds 获取玩家球馆buff使用效果id集合]
     * @param $playerId
     * @param $field
     * @return array
     * @Author: Lvzhaoxing
     * @Time: 2024/8/6   14:10
     */
    public function getPlayerStadiumBuffIds($playerId){
        $key = tt_create_rkey([self::PLAYER_STADIUM_BUFF_LIST, $playerId]);
        return $this->redis->sMembers($key);
    }

    /**
     * [setPlayerStadiumBuffIds 保存玩家球馆buff使用效果id集合]
     * @param $playerId
     * @param $field
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/8/6   13:43
     */
    public function setPlayerStadiumBuffIds($playerId, $id, $expireTime){
        $key = tt_create_rkey([self::PLAYER_STADIUM_BUFF_LIST, $playerId]);
        $this->redis->sAdd($key, $id);
        $this->redis->expireAt($key, $expireTime);
    }



    /**
     * [pipeGetPlayerStadiumEventWeight 批量获取玩家事件]
     * @param $playerId
     * @param $eventIds
     * @param $field
     * @return array|false|null
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/8/29   11:49
     */
    public function pipeGetPlayerStadiumEventWeight($playerId, $eventIds, $field){
        $keys = [];
        foreach ($eventIds as $eventId){
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_STADIUM_EVENT_WEIGHT, $playerId, $eventId]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * [hincrPlayerStadiumEventWeight 设置玩家事件权重增量]
     * @param $playerId
     * @param $eventId
     * @param $num
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/8/28   20:21
     */
    public function hincrPlayerStadiumEventWeight($playerId, $eventId, $addWeight, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_EVENT_WEIGHT, $playerId, $eventId]);
        $this->redis->hIncrBy($key, 'weight',$addWeight);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [setPlayerStadiumEventWeight 设置玩家事件权重]
     * @param $playerId
     * @param $eventId
     * @param $field
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/9/3   11:08
     */
    public function setPlayerStadiumEventWeight($playerId, $eventId, $field, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_EVENT_WEIGHT, $playerId, $eventId]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [pipePlayerStadiumEvent 批量获取玩家事件]
     * @param $playerId
     * @param $period
     * @param $eventIds
     * @param $field
     * @return array|false|null
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/9/3   10:43
     */
    public function pipePlayerStadiumEvent($playerId, $period, $eventIds, $field){
        $keys = [];
        foreach ($eventIds as $eventId){
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_STADIUM_EVENT, $playerId, $period, $eventId]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * [getPlayerStadiumEvent 获取玩家事件]
     * @param $playerId
     * @param $eventId
     * @param $field
     * @Author: Lvzhaoxing
     * @Time: 2024/8/30   17:35
     */
    public function getPlayerStadiumEvent($playerId, $period, $eventId, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_EVENT, $playerId, $period, $eventId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [setPlayerStadiumEvent 设置玩家事件]
     * @param $playerId
     * @param $period
     * @param $eventId
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/8/29   13:41
     */
    public function setPlayerStadiumEvent($playerId, $period, $eventId, $field, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_EVENT, $playerId, $period, $eventId]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [getPlayerStadiumPeriodEventType 获取玩家批次事件类型]
     * @param $playerId
     * @param $period
     * @return array
     * @Author: Lvzhaoxing
     * @Time: 2024/8/29   19:42
     */
    public function getPlayerStadiumPeriodEventType($playerId, $period){
        $key = tt_create_rkey([self::PLAYER_STADIUM_PERIOD_EVENT_TYPE_LIST, $playerId, $period]);
        return $this->redis->sMembers($key);
    }

    /**
     * [setPlayerStadiumPeriodEventType 设置玩家批次事件类型]
     * @param $playerId
     * @param $period
     * @param $eventType
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/8/29   19:39
     */
    public function setPlayerStadiumPeriodEventType($playerId, $period, $eventType, $expireTime){
        $key = tt_create_rkey([self::PLAYER_STADIUM_PERIOD_EVENT_TYPE_LIST, $playerId, $period]);
        $this->redis->sAdd($key, $eventType);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [getPlayerStadiumPeriodEventList 获取玩家本次触发的事件id列表]
     * @param $playerId
     * @return array
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/8/30   16:45
     */
    public function getPlayerStadiumPeriodEventList($playerId, $period, $start=0, $end=-1){
        $key = tt_create_rkey([self::PLAYER_STADIUM_PERIOD_EVENT_LIST, $playerId, $period]);
        return $this->redis->lRange($key, $start, $end);
    }

    /**
     * [setPlayerStadiumPeriodEventList 设置玩家本次触发的事件id列表]
     * @param $playerId
     * @Author: Lvzhaoxing
     * @Time: 2024/8/30   16:45
     */
    public function setPlayerStadiumPeriodEventList($playerId, $period, $eventId, $expireTime){
        $key = tt_create_rkey([self::PLAYER_STADIUM_PERIOD_EVENT_LIST, $playerId, $period]);
        $this->redis->rPush($key,$eventId);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [getPlayerStadiumSeat 获取球馆座椅增量]
     * @param $playerId
     * @param $areaId
     * @param $field
     * @return array|bool|int|string
     * @Author: Lvzhaoxing
     * @Time: 2024/10/21   20:44
     */
    public function getPlayerStadiumSeat($playerId, $areaId, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_SEAT, $playerId, $areaId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [pipeGetPlayerStadiumSeat 批量获取球馆座椅增量]
     * @param $playerId
     * @param $areaIds
     * @param $field
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/10/21   20:55
     */
    public function pipeGetPlayerStadiumSeat($playerId, $areaIds, $field){
        $keys =[];
        foreach ($areaIds as $areaId){
            $keys[] =tt_create_rkey([self::TABLE_PLAYER_STADIUM_SEAT, $playerId, $areaId]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * [incrPlayerStadiumSeat 球馆座椅增量]
     * @param $playerId
     * @param $count
     * @param $field
     * @Author: Lvzhaoxing
     * @Time: 2024/10/21   20:33
     */
    public function incrPlayerStadiumSeat($playerId, $areaId, $count, $field, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_SEAT, $playerId, $areaId]);
        $this->redis->hIncrBy($key, $field, $count);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [setPlayerStadiumSeat 设置球馆座椅]
     * @param $playerId
     * @param $areaId
     * @param $field
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/10/25   13:46
     */
    public function setPlayerStadiumSeat($playerId, $areaId, $field, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_STADIUM_SEAT, $playerId, $areaId]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [getPlayerStadiumSeatAreaIds 获取玩家座椅升级的id集合 ]
     * @param $playerId
     * @param $type 2高级座椅  3vip座椅
     * @return array
     * @Author: Lvzhaoxing
     * @Time: 2024/10/21   20:50
     */
    public function getPlayerStadiumSeatAreaIds($playerId, $type){
        $key = tt_create_rkey([self::PLAYER_STADIUM_SEAT_IDS, $playerId, $type]);
        return $this->redis->sMembers($key);
    }

    /**
     * [addPlayerStadiumSeatAreaId 保存玩家座椅升级的id集合]
     * @param $playerId
     * @param $areaId
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/10/21   20:49
     */
    public function addPlayerStadiumSeatAreaId($playerId, $type, $areaId, $expireTime){
        $key = tt_create_rkey([self::PLAYER_STADIUM_SEAT_IDS, $playerId, $type]);
        $this->redis->sAdd($key, $areaId);
        $this->redis->expireAt($key, $expireTime);
    }
}


