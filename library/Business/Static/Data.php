<?php

/**
 * Class Static_Data
 */
class Static_Data {
    /**
     * HASH结构
     */
    const HASH_TYPE = 1;

    /**
     * 字符串结构
     */
    const STRING_TYPE = 2;

    /**
     * @var Static_Redis $cache
     */
    private static $cache = null;

    /**
     * 是否重置(只有初始化才会有重置)
     * @var bool
     */
    public static $reset = false;

    public static $isInit = false;

    /**
     * @var array
     */
    private static $dataList = array();

    private static $resetKeyList = array();

    private static $unixTime = 0;

    public static function resetUnixTime($time) {
        self::$unixTime = $time;
    }

    public static function clear() {
        self::$dataList = [];
    }

    public static function resetKey($keys) {
        foreach ($keys as $key => $tmp) {
            if (!empty(self::$dataList[$key]['_unix_time'])) {
                self::$dataList[$key]['_unix_time'] = 0;
            }
        }
    }

    public static function getResetKey()
    {
        return self::$resetKeyList;
    }

    public static function emptyKey()
    {
        self::$resetKeyList = [];
    }

    /**
     * 静态数据初始化
     */
    private static function initConnect() {
        if(self::$cache !== null && is_object(self::$cache)) {
            return true;
        }
        self::$cache = SingletonCore::getSingleton('Static_Redis', C('STATIC_REDIS'));
    }

    /**
     * 获取函数返回值
     * @param $key
     * @param $func
     * @param $type
     * @param bool $json
     * @param array $params
     * @return array|mixed
     * @throws Exception
     */
    private static function getResult($key, $func, $type, $json = false, $params = array()) {
        self::initConnect();
        if(self::$reset) {
            $result = self::setResult($key, $func, $type, $params, $json);
            if (!self::$isInit) {
                self::$resetKeyList[$key] = 1;
            }
        } else {
            if (!empty(self::$dataList[$key]) && self::$dataList[$key]['_unix_time'] == self::$unixTime) {
                $result = self::$dataList[$key]['result'];
            } else {
                if ($type == self::HASH_TYPE) {
                    $result = self::$cache->hGetAll($key);
                } else {
                    $result = self::$cache->get($key);
                }

                //FPM模式使用PHP缓存
//                if (!tt_is_cli()) {
                    self::$dataList[$key] = [
                        'result' => $result,
                        '_unix_time' => self::$unixTime,
                    ];
//                }
            }
        }

        if(empty($result) && $json) {
            $result = array();
            $json = false;
        }
        return $json ? json_decode($result, true) : $result;
    }

    /**
     * 初始化存储数据
     * @param $key
     * @param $func
     * @param $type
     * @param $params
     * @param $json
     * @return mixed
     * @throws Exception
     */
    private static function setResult($key, $func, $type, $params, $json = false) {
        $result = call_user_func_array('Static_DbData::' . $func, is_array($params) ? $params : array($params));
        if($type == self::HASH_TYPE) {
            self::$cache->hMSet($key, $result);
        } else {
            if($json) {
                $result = json_encode($result);
            }
            self::$cache->set($key, $result);
        }
        self::$cache->expire($key, C('STATIC_REDIS.expire'));
        return $result;
    }

    /**
     * 设置停服
     * @param $value
     * @return void
     * @throws Exception
     */
    public static function setStopCache($value) {
        self::initConnect();
        $key = tt_create_rkey(array('static_parameter', Constant_Param::SOLID_PARAMETER_NOTICE_STOP));
        self::$cache->set($key, $value);
    }

    /**
     * 获取错误信息
     * @param $id
     * @return string
     */
    public static function getErrorMessage($id) {
        $key = tt_create_rkey(array('static_error_message', $id));
        $result = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, $id);
        return $result['message'] ?? '';
    }

    /**
     * 参数信息
     * @param $paramId
     * @param bool $jsonDecode
     * @return string|array
     * @throws Exception
     */
    public static function getParam($paramId, $jsonDecode = false) {
        $key = tt_create_rkey(array('static_parameter', $paramId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, $jsonDecode, $paramId);
    }

    /**
     * [getStadiumList 获取球馆建设列表]
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/5/22   11:59
     */
    public static function getStadiumList(){
        $key = tt_create_rkey(['stadium_list']);
        $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
        return $result;
    }


    /**
     * [getStadiumAreaList 获取球场建设区域列表]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/8   16:30
     */
    public static function getStadiumAreaList($stadiumId){
        $key = tt_create_rkey(['stadium_area_list', $stadiumId]);
        $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$stadiumId]);
        return $result;
    }


    /**
     * [getStadiumAreaInfo 获取球场建设详情]
     * @param $id
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/5/8   17:38
     */
    public static function getStadiumAreaInfo($id){
        $key = tt_create_rkey(['stadium_area', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * [getStadiumUnlockList 球馆区域解锁列表]
     * @param $areaId
     * @Author: Lvzhaoxing
     * @Time: 2024/8/5   13:21
     */
    public static function getStadiumUnlockList($areaId){
        $key = tt_create_rkey(['stadium_unlock_list', $areaId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$areaId]);
    }

    /**
     * [getStadiumUnlockListBy 球馆区域解锁列表]
     * @param $stadiumId
     * @param $type
     * @Time: 2024/10/18   17:49
     */
    public static function getStadiumUnlockListBy($stadiumId, $type){
        $key = tt_create_rkey(['stadium_unlock_list', $stadiumId, $type]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$stadiumId, $type]);
    }

    /**
     * [getStadiumUnlockList 球馆区域解锁行数据]
     * @param $areaId
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/8/5   11:40
     */
    public static function getStadiumUnlockInfo($areaId, $level){
        $key = tt_create_rkey(['stadium_unlock', $areaId, $level]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$areaId, $level]);
    }

    /**
     * [getStadiumUnlockBuffInfo 球馆解锁效果行数据]
     * @param $id
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/10/18   16:15
     *
     */
    public static function getStadiumUnlockBuffInfo($unlockId){
        $key = tt_create_rkey(['stadium_unlock_buff', $unlockId]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$unlockId]);
    }

    /**
     * [getStadiumBuffList 球馆增益效果列表]
     * @Author: Lvzhaoxing
     * @Time: 2024/8/6   13:30
     */
    public static function getStadiumBuffList(){
        $key = tt_create_rkey(['stadium_buff_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * [getStadiumBuffListByType 球馆类型增益效果列表]
     * @param $type
     * @Author: Lvzhaoxing
     * @Time: 2024/8/15   10:49
     */
    public static function getStadiumBuffListByType($type){
        $key = tt_create_rkey(['stadium_buff_list', $type]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$type]);
    }

    /**
     * [getStadiumBuffInfo 球馆增益效果]
     * @param $id
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/8/6   13:31
     */
    public static function getStadiumBuffInfo($id){
        $key = tt_create_rkey(['stadium_buff', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * [getStadiumStandSeatRelation 获取看台与座椅的对应关系]
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/6/20   20:22
     */
    public static function getStadiumStandSeatRelation(){
        $key = tt_create_rkey(['stadium_area_stand_seat_relation']);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false);
    }


    /**
     * [getStadiumAreaLevelList 获取区域等级列表]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/11   11:15
     */
    public static function getStadiumAreaLevelList(){
        $key = tt_create_rkey(['stadium_area_level_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * [getStadiumAreaLevelListByStadiumId 获取某区域等级列表]
     * @param $stadiumAreaId
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/5/12   15:00
     */
    public static function getStadiumAreaLevelListByStadiumId($stadiumAreaId){
        $key = tt_create_rkey(['stadium_area_level_list', $stadiumAreaId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$stadiumAreaId]);
    }

    /**
     * [getStadiumAreaLevelInfo 获取球场建设看台详情]
     * @param $stadiumAreaId
     * @param int $level
     * @param array $hashKeys
     * @Author: Lvzhaoxing
     * @Time: 2023/5/8   19:06
     */
    public static function getStadiumAreaLevelInfo($stadiumAreaId, $level=0, $hashKeys = []){
        $key = tt_create_rkey(['stadium_area_level', $stadiumAreaId, $level]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$stadiumAreaId, $level], $hashKeys);
    }

    /**
     * [getStadiumAreaLevelById 根据ID获取球场建设看台详情]
     * @param $id
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/5/9   16:13
     */
    public static function getStadiumAreaLevelById($id){
        $key = tt_create_rkey(['stadium_area_level', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * [getStadiumSeason 获取球迷人数段位基数]
     * @param $seasonLevel
     * @Author: Lvzhaoxing
     * @Time: 2023/9/12   13:40
     */
    public static function getStadiumSeason($seasonLevel){
        $key = tt_create_rkey(['stadium_season', $seasonLevel]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$seasonLevel]);
    }

    /**
     * [getStadiumSeasonPriceList 获取球馆赛季价格]
     * @param $seasonLevel
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/9/12   20:14
     */
    public static function getStadiumSeasonPriceList($type, $seasonLevel){
        $key = tt_create_rkey(['stadium_season_price_list', $type, $seasonLevel]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$type, $seasonLevel]);
    }

    /**
     * [getStadiumVip 获取球馆vip价格]
     * @param $vip
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/9/12   20:14
     */
    public static function getStadiumVip($type, $vip){
        $key = tt_create_rkey(['stadium_vip', $type, $vip]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$type, $vip]);
    }

    /**
     * [getStadiumVipMax 最大球馆vip价格等级]
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/9/13   10:16
     */
    public static function getStadiumVipMax($type){
        $key = tt_create_rkey(['stadium_vip_max', $type]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$type]);
    }

    /**
     * [getBuffList 获取buff列表]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/12   16:22
     */
    public static function getBuffList(){
        $key = tt_create_rkey(['buff_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * [getBuffInfo 获取buff数据]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/5/12   16:09
     */
    public static function getBuffInfo($id){
        $key = tt_create_rkey(['buff', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * [getStadiumShopCounter 球馆商店柜台]
     * @Author: Lvzhaoxing
     * @Time: 2024/3/15   10:24
     */
    public static function getStadiumShopCounterList($isShow){
        $key = tt_create_rkey(['stadium_shop_counter_list', $isShow]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$isShow]);
    }

    /**
     * [getStadiumShopCounterInfo 获取球馆柜台信息]
     * @param $level
     * @Author: Lvzhaoxing
     * @Time: 2024/3/15   17:03
     */
    public static function getStadiumShopCounterInfo($level){
        $key = tt_create_rkey(['stadium_shop_counter_info', $level]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$level]);
    }

    /**
     * [getStadiumShopInfo 获取球馆商品]
     * @param $type
     * @param $level
     * @Author: Lvzhaoxing
     * @Time: 2023/8/7   15:50
     */
    public static function getStadiumShopInfo($id){
        $key = tt_create_rkey(['stadium_shop', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * [getStadiumShopList 获取球馆商品列表]
     * @param $type
     * @Author: Lvzhaoxing
     * @Time: 2023/5/12   17:05
     */
    public static function getStadiumShopList($type, $limitType){
        $key = tt_create_rkey(['stadium_shop_list', $type, $limitType]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$type, $limitType]);
    }

    /**
     * [getStadiumShopLevelRelation 获取商品等级关系行数据]
     * @param $level
     * @param $shopId
     * @Author: Lvzhaoxing
     * @Time: 2024/3/20   10:44
     */
    public static function getStadiumShopLevelRelation($level, $shopId){
        $key = tt_create_rkey(['stadium_shop_level_relation', $level, $shopId]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$level, $shopId]);
    }

    /**
     * [getStadiumShopCapacityList 商店容纳人数配置]
     * @Author: Lvzhaoxing
     * @Time: 2024/4/3   13:41
     */
    public static function getStadiumShopCapacityList(){
        $key = tt_create_rkey(['stadium_shop_capacity_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * [getStadiumImageList 获取球馆图片列表]
     * @param $stadiumAreaId
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/5/15   11:00
     */
    public static function getStadiumImageList($stadiumAreaId){
        $key = tt_create_rkey(['stadium_image_list', $stadiumAreaId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$stadiumAreaId]);
    }

    /**
     * [getStadiumImageInfo 获取球馆图片行数据]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/5/15   14:31
     */
    public static function getStadiumImageInfo($id){
        $key = tt_create_rkey(['stadium_image', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * [getStadiumImageInfoByLevel 获取球馆图片行数据]
     * @param $stadiumAreaId
     * @param $level
     * @Author: Lvzhaoxing
     * @Time: 2023/5/15   16:17
     */
    public static function getStadiumImageInfoByLevel($stadiumAreaId, $level){
        $key = tt_create_rkey(['stadium_image_level', $stadiumAreaId, $level]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$stadiumAreaId, $level]);
    }

    /**
     * [getStadiumAdvertiserList 根据类型获取球馆广告商列表]
     * @param $type
     * @Author: Lvzhaoxing
     * @Time: 2023/5/17   13:20
     */
    public static function getStadiumAdvertiserList($type){
        $key = tt_create_rkey(['stadium_advertiser_list', $type]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$type]);
    }

    /**
     * [getStadiumAdvertiserInfo 获取球馆广告行数据]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/5/17   15:55
     */
    public static function getStadiumAdvertiserInfo($id){
        $key = tt_create_rkey(['stadium_advertiser', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * [getStadiumTeamRecordInfo 获取胜率+场次的缓存数据]
     * @param $num
     * @param $rate
     * @Author: Lvzhaoxing
     * @Time: 2023/5/18   11:09
     */
    public static function getStadiumTeamRecordInfo($rate, $member){
        self::initConnect();
        $key = tt_create_rkey(['stadium_team_record', $rate]);
        return self::$cache->zScore($key, $member);
    }

    /**
     * [setStadiumTeamRecordInfo 设置胜率+场次的缓存数据]
     * @param $num
     * @param $rate
     * @Author: Lvzhaoxing
     * @Time: 2023/5/18   11:09
     */
    public static function setStadiumTeamRecordInfo($rate, $score, $member){
        self::initConnect();
        $key = tt_create_rkey(['stadium_team_record', $rate]);
        self::$cache->zAdd($key, $score, $member);
        self::$cache->expire($key, C('STATIC_REDIS.expire'));
    }

    /**
     * [getStadiumTeamRecordMaxMatchTimes 球馆球队战绩配置的最大次数]
     * @Author: Lvzhaoxing
     * @Time: 2023/7/19   17:21
     */
    public static function getStadiumTeamRecordMaxMatchTimes(){
        $key = tt_create_rkey(['stadium_team_record_max_match_times']);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE);
    }

    /**
     * [getStadiumFloorTypeList 获得地板类型列表]
     * @Author: Lvzhaoxing
     * @Time: 2023/12/21   19:10
     */
    public static function getStadiumFloorTypeList(){
        $key = tt_create_rkey(['stadium_floor_type_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * [getStadiumFloorList 获得地板列表]
     * @param $type
     * @Author: Lvzhaoxing
     * @Time: 2023/12/21   19:10
     */
    public static function getStadiumFloorList($type){
        $key = tt_create_rkey(['stadium_floor_list', $type]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$type]);
    }

    /**
     * [getStadiumFloor 地板行数据]
     * @param $floorId
     * @Author: Lvzhaoxing
     * @Time: 2023/12/21   20:43
     */
    public static function getStadiumFloor($floorId){
        $key = tt_create_rkey(['stadium_floor', $floorId]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$floorId]);
    }

    /**
     * [getStadiumFloorByTeamId 根据球队获取地板]
     * @param $teamId
     * @Author: Lvzhaoxing
     * @Time: 2023/12/22   15:58
     */
    public static function getStadiumFloorByTeamId($type, $teamId){
        $key = tt_create_rkey(['stadium_floor_team', $type, $teamId]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$type, $teamId]);
    }


    /**
     * [getStadiumFloorAchievementList 成就地板列表]
     * @Author: Lvzhaoxing
     * @Time: 2024/4/7   14:24
     */
    public static function getStadiumFloorAchievementList(){
        $key = tt_create_rkey(['stadium_floor_achievement_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * [getStadiumFloorAchievement 成就地板行]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2024/4/7   14:54
     */
    public static function getStadiumFloorAchievement($id){
        $key = tt_create_rkey(['stadium_floor_achievement', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * [getStadiumFloorExpList 球馆地板经验]
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/10/14   16:43
     */
    public static function getStadiumFloorExpList(){
        $key = tt_create_rkey(['stadium_floor_exp_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * [getStadiumFloorExp 球馆地板经验]
     * @param $level
     * @Author: Lvzhaoxing
     * @Time: 2024/10/14   16:47
     */
    public static function getStadiumFloorExp($level){
        $key = tt_create_rkey(['stadium_floor_exp', $level]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$level]);
    }

    /**
     * [getStadiumFloorExpMaxLevel 球馆地板经验最大等级]
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/10/14   17:37
     */
    public static function getStadiumFloorExpMaxLevel(){
        $key = tt_create_rkey(['stadium_floor_exp_max']);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE);
    }

    /**
     * [getStadiumRecruitList 球馆招聘列表]
     * @Time: 2024/7/30   17:34
     */
    public static function getStadiumRecruitList(){
        $key = tt_create_rkey(['stadium_recruit_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * [getStadiumRecruit 球馆招聘信息]
     * @Time: 2024/8/1   13:46
     */
    public static function getStadiumRecruit($id){
        $key = tt_create_rkey(['stadium_recruit', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * [getStadiumRecruitType 招聘类型]
     * @Time: 2024/8/5   10:59
     */
    public static function getStadiumRecruitType($id){
        $key = tt_create_rkey(['stadium_recruit_type', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * [getStadiumRecruitPeopleList 球馆招聘人员列表]
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/7/30   17:40
     */
    public static function getStadiumRecruitPeopleList($recruitId){
        $key = tt_create_rkey(['stadium_recruit_people_list', $recruitId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$recruitId]);
    }

    /**
     * [getStadiumRecruitPeopleInfo 获取球馆招聘人员信息]
     * @param $id
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/8/1   13:45
     */
    public static function getStadiumRecruitPeopleInfo($id){
        $key = tt_create_rkey(['stadium_recruit_people', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * [getStadiumEventList 获取球馆事件列表]
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/8/28   20:24
     */
    public static function getStadiumEventList(){
        $key = tt_create_rkey(['stadium_event_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * [getStadiumEventTypeList 获取球馆事件列表]
     * @param $eventType
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/8/28   20:36
     */
    public static function getStadiumEventTypeList($eventType){
        $key = tt_create_rkey(['stadium_event_type_list', $eventType]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$eventType]);
    }

    /**
     * [getStadiumEventTriggerTypeList 获取球馆事件列表]
     * @param $triggerType
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/8/29   13:15
     */
    public static function getStadiumEventTriggerTypeList($triggerType){
        $key = tt_create_rkey(['stadium_event_trigger_type_list', $triggerType]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$triggerType]);
    }

    /**
     * [getStadiumEventRow 获取球馆事件行数据]
     * @param $id
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/8/28   20:36
     */
    public static function getStadiumEventRow($id){
        $key = tt_create_rkey(['stadium_event_row', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }


    /**
     * @desc 获取卡包信息
     * @param $id
     * @param array $cacheCard
     * @param array $cacheQuality
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardShop($id, $cacheCard = array(), $cacheQuality = array()) {
        $key = tt_create_rkey(array("card_shop", $id));
        $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($id, $cacheCard, $cacheQuality));
        return $result;
    }

    /**
     * 卡包详情列表
     * @param $cardId
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardShopDetailList($cardId) {
        $key = tt_create_rkey(array("card_shop_detail", $cardId));
        $return = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($cardId));
        return $return;
    }

    /**
     * 所有卡包
     * 注意活动要判断时段
     * @param int $shopType 商城类型
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardShopList($serverId, $shopType = 0 ) {
        $key = tt_create_rkey(array("card_shop_list", $serverId, $shopType));
        $return = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($serverId, $shopType));
        return $return;
    }

    /**
     * @desc 获取指定时间范围内已结束的卡包
     * @param $finishStartTime
     * @param $finishEndTime
     * @param int $shopType
     * @return array|mixed
     * @throws Exception
     */
    public static function getFinishCardShopList($finishStartTime, $finishEndTime, $shopType = 0) {
        return Static_DbData::getFinishCardShopList($finishStartTime, $finishEndTime, $shopType);
    }

    /**
     * @desc 获取指定时间范围内已结束的教练卡包
     * @param $finishStartTime
     * @param $finishEndTime
     * @param int $shopType
     * @return array|mixed
     * @throws Exception
     */
    public static function getFinishCoachCardShopList($finishStartTime, $finishEndTime, $shopType = 0) {
        return Static_DbData::getFinishCoachCardShopList($finishStartTime, $finishEndTime, $shopType);
    }

    /**
     * @desc 所有活动有效卡包(注意活动要判断时段)
     * @param int $activityId 活动id
     * @return array
     * @throws Exception
     */
    public static function getActivityCardShopList($serverId, $activityId){
        $key = tt_create_rkey(array("card_shop_activity_list", $serverId, $activityId));
        $return = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($serverId, $activityId));
        return $return;
    }

    /**
     * @desc 获得卡牌品质map
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardQualityMap() {
        $key = tt_create_rkey(array("card_quality_map"));
        $return = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array());
        return $return;
    }

    /**
     * @desc 获得卡牌品质信息
     * @param $quality
     * @return mixed
     * @throws Exception
     */
    public static function getCardQuality($quality) {
        $key = tt_create_rkey(array("card_quality", $quality));
        $return = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($quality));
        return $return;
    }

    /**
     * @desc 获取卡牌信息
     * @param int $cardId (card主键id)
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardInfo($cardId){
        $key = tt_create_rkey(array('card_info', $cardId));
        $result = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, $cardId);
        return $result;
    }

    /**
     * 卡牌静态数据列表
     * @return array
     * @throws Exception
     */
    public static function getAllCardList() {
        $key = tt_create_rkey(array('card_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 新手引导列表
     * @return array
     * @throws Exception
     */
    public static function getGuideList() {
        $key = tt_create_rkey(array('guide_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 同组新手引导列表
     * @param $pid
     * @return array|mixed
     * @throws Exception
     */
    public static function getGroupGuideList($pid) {
        $key = tt_create_rkey(array('guide_group_list', $pid));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$pid]);
    }

    /**
     * 新手引导详情
     * @param $id
     * @return array
     * @throws Exception
     */
    public static function getGuideInfo($id) {
        $key = tt_create_rkey(array('guide', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /*
     * 首页活动列表
     */
    public static function getIndexActivityList($serverId){
        $key = tt_create_rkey(['index_activity_list', $serverId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$serverId]);
    }

    /**
     * [getActivityList 活动列表]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param $group
     * @return mixed
     * @throws Exception
     */
    public static function getActivityList($serverId, $group){
        $key = tt_create_rkey(['activity_list', $serverId, $group]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$serverId, $group]);
    }

    /**
     * 获取活动行数据
     * @param $id
     * @return mixed
     * @throws Exception
     */
    public static function getActivityInfo($id) {
        $key = tt_create_rkey(['activity', $id]);
        $result = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
        return $result;
    }


    /**
     * 格式化活动
     * @param $activityInfo
     * @param $openZeroTime
     */
    public static function formatActivityInfo(&$activityInfo, $openZeroTime, $mergeZeroTime) {
        if (!empty($activityInfo['is_new_template']) || !empty($activityInfo['is_merge_template'])) {
            $addZeroTime = $openZeroTime;
            //合服0点时间
            if(!empty($activityInfo['is_merge_template']) && !empty($mergeZeroTime)){
                $addZeroTime = $mergeZeroTime;
            }
            foreach (['show_time', 'start_time', 'reward_start_time'] as $field) {
                if (isset($activityInfo[$field]) && $activityInfo[$field]) {
                    $activityInfo[$field] = $addZeroTime + ($activityInfo[$field] - 1) * 86400;
                }
            }

            foreach (['end_time', 'reward_end_time'] as $field) {
                if (isset($activityInfo[$field]) && $activityInfo[$field]) {
                    $activityInfo[$field] = $addZeroTime + $activityInfo[$field] * 86400 - 1;
                }
            }
            $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);
        }
    }

    /**
     * 获取开服活动信息(明确开服活动后可逐渐替换getActivityInfo)
     * @param $serverId
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getServerActivityInfo($serverId, $id) {
        $activityInfo = self::getActivityInfo($id);
        $serverInfo = self::getServerInfo($serverId);
        self::formatActivityInfo($activityInfo, $serverInfo['zero_time'], $serverInfo['merge_zero_time']);
        return $activityInfo;
    }

    /**
     * 获取开服活动详情信息(明确开服活动后可逐渐替换getActivityDetailInfo)
     * @param $serverId
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getServerActivityDetailInfo($serverId, $id) {
        $activityDetailInfo = self::getActivityDetailInfo($id);
        $serverInfo = self::getServerInfo($serverId);
        self::formatActivityInfo($activityDetailInfo, $serverInfo['zero_time'], $serverInfo['merge_zero_time']);
        return $activityDetailInfo;
    }

    /**
     * 子活动列表
     * @param $activityId
     * @return array|mixed|null
     */
    public static function getActivitySubList($activityId) {
        $key = tt_create_rkey(array('activity_sub_list', $activityId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($activityId));
    }

    /**
     * [getActivityDetailList 获取活动详情列表]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $activityId [description]
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityDetailList($activityId){
        $key = tt_create_rkey(['activity_detail_list', $activityId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * 获取活动详情行
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $activityId [description]
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityDetailInfo($id){
        $key = tt_create_rkey(['activity_detail', $id]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$id]);
    }

    /**
     * @desc 根据类型获取活动详情列表
     * @param $condType
     * @param $condRefer
     * @return array|bool|int|string
     */
    public static function getActivityDetailListByCondType($condType, $condRefer) {
        return Static_DbData::getActivityDetailListByCondType($condType, $condRefer);
    }

    /**
     * 类型活动
     * @param $serverId
     * @param $type
     * @return array
     * @throws Exception
     */
    public static function getTypeActivityList($serverId, $type) {
        $key = tt_create_rkey(['type_activity_list', $serverId, $type]);
        $list = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$serverId, $type]);
        $nowTime = tt_time();
        $serverInfo = self::getServerInfo($serverId);
        $openDay = ceil(($nowTime - $serverInfo['zero_time']) / 86400);
        $mergeDay = 0;
        $isNotPass24 = $isMergeServer = false;
        if (tt_is_new_server($nowTime, $serverInfo['zero_time'])) {
            if (tt_is_not_pass24($nowTime, $serverInfo['start_time'])) {
                $isNotPass24 = true;
            }
        }else if(tt_is_merge_server($nowTime, $serverInfo['merge_zero_time'])){
            $isMergeServer = true;
            $mergeDay = ceil(($nowTime - $serverInfo['merge_zero_time']) / 86400);
        }

        $result = [];
        foreach ($list as $row) {
            $start = $nowTime;
            //新服活动或在新服也开放的活动
            if ($isNotPass24 && !$row['is_new_template'] && !$row['is_new_open']) {
                continue;
            }
            if ($row['is_new_template']) {
                $start = $openDay;
            }
            //合服活动
            if(!empty($row['is_merge_template'])){
                if(!$isMergeServer){
                    continue;
                }
                $start = $mergeDay;
            }

            if (!($start >= $row['start_time'] && $start <= $row['end_time'])) {
                continue;
            }
            Static_Data::formatActivityInfo($row, $serverInfo['zero_time'], $serverInfo['merge_zero_time']);
            $result[] = $row;
        }

        return $result;
    }

    /**
     * @desc 获取领奖时间未结束的类型活动
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getTypeActivityListRewardEndTime($serverId, $type) {
        $key = tt_create_rkey(['type_activity_list_reward_end_time', $serverId, $type]);
        $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$serverId, $type]);
        return $result;
    }

    /**
     * [getTypeActivityValidTime 有效期内的活动]
     * @param $type
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/8/22   17:23
     */
    public static function getTypeActivityValidTime($serverId, $type){
        $key = tt_create_rkey(['type_activity_valid', $serverId, $type]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$serverId, $type]);
    }

    /**
     * 获取最近结束的活动(支持同类型多开)
     * @param $serverId
     * @param $type
     * @return array|bool|int|string
     */
    public static function getTypeLastFinishActivity($serverId, $type) {
        return Static_DbData::getTypeLastFinishActivity($serverId, $type);
    }

    /**
     * 静态数据版本
     * @return array|mixed
     * @throws Exception
     */
    public static function version() {
        $key = tt_create_rkey(['version']);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE);
    }

    /**
     * 静态数据差异
     * @return array|mixed
     * @throws Exception
     */
    public static function getDiffStaticData() {
        $key = tt_create_rkey(['version_diff_data']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * @desc 获得奖励详细信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getRewardDetailInfo($id){
        $key = tt_create_rkey(array("static_reward_detail", $id));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($id));
    }

    /**
     * 根据品质和星级 获取升星加成数据
     * @param $qualityId
     * @param $star
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardStarInfo($qualityId, $star) {
        $key = 'card_star:'.$qualityId.':'.$star;
        $return = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($qualityId, $star));
        return $return;
    }

    /*
     * 升星品质概率
     */
    public static function getCardStarQualityRate($quality, $star){
        $key = tt_create_rkey(['card_star_quality_rate', $quality, $star]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$quality, $star]);
    }

    /**
     * 卡牌赛季
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardSeasonDetail($id){
        $key = tt_create_rkey(array('card_season',$id));
        $return = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
        return $return;
    }

    /**
     * 根据品质和等级 获取升级数据
     * @param $qualityId
     * @param $level
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardQualityLevel($qualityId, $level) {
        $key = 'card_quality_level:'.$qualityId.':'.$level;
        $return = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($qualityId, $level));
        return $return;
    }

    /*
     * 根据品质和等级 获取最大等级
     */
    public static function getCardQualityMaxLevel($qualityId){
        $key = tt_create_rkey(['card_quality_max_level', $qualityId]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($qualityId));
    }

    /**
     * @desc 获取卡牌球员信息
     * @param int $cardMemberId
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardMemberInfo($cardMemberId){
        $key = tt_create_rkey(array('card_member_info', $cardMemberId));
        $result = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, $cardMemberId);
        return $result;
    }

    /**
     * @desc 获取点数信息
     * @param int $cardMemberId
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardPoints($field){
        $key = tt_create_rkey(array('card_points_info', $field));
        $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, $field);
        return $result;
    }

    /**
     * 获取道具信息
     * @param $id
     * @return array|mixed|string
     */
    public static function getItemInfo($id){
        $key = tt_create_rkey(array("item", $id));
        $result = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
        //公会BOSS挑战buff-每日重置
        if(!empty($result['type']) && $result['type'] == Constant_Param::ITEM_TYPE_SOCIETY_BOSS_BUFF){
            $result['batch_no'] = date("Ymd");
        }
        return $result;
    }

    /**
     * @desc 根据类型获取道具列表
     * @param $type
     * @param int $subType
     * @return array
     * @throws Exception
     */
    public static function getItemListByType($type, $subType=0){
        $key = tt_create_rkey(array("item_list_by_type", $type, $subType));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type, $subType));
    }

    /**
     * @desc 获取征程训练包道具列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getStageTrainItemList(){
        $key = tt_create_rkey(array("stage_train_item_list"));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 开放段位列表
     */
    public static function getSeasonLevelList(){
        $key = tt_create_rkey(['season_level_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 所有段位列表
     */
    public static function getAllSeasonLevelList(){
        $key = tt_create_rkey(['all_season_level_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * [getSeasonLevelInfo 获取段位行数据]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/5/18   13:15
     */
    public static function getSeasonLevelInfo($id){
        $key = tt_create_rkey(['season_level', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 获得所有道具类型(ok)
     * @param $type
     * @return array
     */
    public static function getAllItemType($type=0){
        $key = 'solid_item_type:'.$type;
        return self::getResult($key, __FUNCTION__ , self::STRING_TYPE, true, array($type));
    }

    /**
     * 道具类型详情
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getItemTypeInfo($id){
        $key = 'solid_item_type_info:'. $id;
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 获取掉落列表
     * @param $dropId
     * @return array|bool|int|string
     */
    public static function getDropBases($dropId) {
        $key = tt_create_rkey(array("drop_base", $dropId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($dropId));
    }

    /**
     * @desc 获取掉落信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getDropInfo($id){
        $key = tt_create_rkey(array("drop" , $id));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($id));
    }

    /**
     * 道具自选包列表
     * @param $itemId
     * @return array|mixed
     */
    public static function getItemPackageList($itemId){
        $key = tt_create_rkey(array('item_package_list', $itemId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($itemId));
    }

    /**
     * 道具自选包信息
     * @param $id
     * @return array|mixed
     */
    public static function getItemPackage($id){
        $key = tt_create_rkey(array('item_package', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 卡牌皮肤列表
     * @param $templateMemberId
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardSkinList($templateMemberId){
        $key = tt_create_rkey(array("card_skin_list" , $templateMemberId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($templateMemberId));
    }

    /**
     * 皮肤详情
     * @param $skinId
     * @return array|mixed
     */
    public static function getCardSkin($skinId){
        $key = tt_create_rkey(array("card_skin" , $skinId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($skinId));
    }

    /**
     * 皮肤类型列表
     * @param $type
     * @return array|mixed
     */
    public static function getCardSkinTypeList($type){
        $key = tt_create_rkey(array("solid_card_skin_type_list" , $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type));
    }

    /**
     * 皮肤类型
     * @param $skinTypeId
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardSkinType($skinTypeId){
        $key = tt_create_rkey(array("solid_card_skin_type_info" , $skinTypeId));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($skinTypeId));
    }

    /**
     * 皮肤收藏奖励
     * @return array|mixed
     */
    public static function getCardSkinReward(){
        $key = tt_create_rkey(array("solid_card_skin_reward"));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 皮肤商城信息
     * @return array|mixed
     */
    public static function getSkinShopList(){
        $key = tt_create_rkey(array('solid_skin_shop_detail'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 根据template_member_id找出cardMemberId列表
     * @param $templateMemberId
     * @return array|mixed|null
     */
    public static function getCardMemberIdList($templateMemberId) {
        $key = tt_create_rkey(array("cp_card_member_id_list", $templateMemberId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($templateMemberId));
    }


    /**
     * 根据card_member_id查询球员
     * @param $cardMemberId
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardByCardMemberId($cardMemberId, $type = Constant_Param::COMMON_CARD_TYPE){
        $key = tt_create_rkey(array("card_list_by_member_id", $cardMemberId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($cardMemberId, $type));
    }

    /**
     * 根据card_member_id查询教练
     * @param $cardMemberId
     * @return array
     * @throws Exception
     */
    public static function getCoachCardByCardMemberId($cardMemberId){
        $key = tt_create_rkey(array("coach_card_list_by_member_id", $cardMemberId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($cardMemberId));
    }

    /**
     *
     * @param $type
     * @param $division
     * @return array|mixed
     * @throws Exception
     */
    public static function getDivisionTeamList($type, $division) {
        $key = tt_create_rkey(array("division_team_list", $type, $division));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type, $division));
    }

    /**
     * 联赛球队列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getMatchTeamList($type = 0) {
        $key = tt_create_rkey(array('match_team_list', $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type));
    }

    /**
     * 球队比赛列表
     * @param $teamId
     * @return array|mixed
     * @throws Exception
     */
    public static function getTeamMatchList($teamId, $type = 0) {
        $key = tt_create_rkey(array('team_match_list', $teamId, $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($teamId, $type));
    }

    /**
     * 联赛比赛列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getMatchList($type = 0) {
        $key = tt_create_rkey(array('match_list', $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type));
    }

    /**
     * 联赛每日比赛列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getDayMatchList($day, $type = 0) {
        $key = tt_create_rkey(array('day_match_list', $day, $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($day, $type));
    }

    /**
     * @desc 获取卡牌体力上场时间信息
     * @param int $id (体力:ard_power_minutes主键id)
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardPowerMinutesInfo($id){
        $key = tt_create_rkey(array('card_power_minutes_info', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, $id);
    }

    /**
     * @desc 获取每日buff的球员id列表
     * @return array|mixed
     * @throws Exception
     */
    /*public static function getDayBuffMemberIdList(){
        $key = tt_create_rkey(array('day_buff_member_id_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }*/


    /**
     * 战术
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getTacticsInfo($id){
        $key = tt_create_rkey(array('tactics_info', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, $id);
    }

    /**
     * 类型战术列表
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardTacticsList($type = 0){
        $key = tt_create_rkey(array('tactics_list', $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type));
    }

    /**
     * 战术等级
     * @param $tacticsId
     * @param $level
     * @return array|mixed
     * @throws Exception
     */
    public static function getTacticsLevelInfo($tacticsId, $level){
        $key = tt_create_rkey(array('tactics_level_info', $tacticsId, $level));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($tacticsId, $level));
    }

    /**
     * 战术最大等级
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getTacticsMaxLevel($tacticsId){
        $key = tt_create_rkey(array('tactics_max_level', $tacticsId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, false, $tacticsId);
    }

    /**
     * 战术经验道具列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getTacticsExpItemList(){
        $key = tt_create_rkey(array('tactics_exp_item_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }


    /**
     * 获取活跃系统详情
     * @return array|mixed
     * @throws Exception
     */
    public static function getActiveInfo() {
        $key = tt_create_rkey(array('active_info'));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false);
    }

    /**
     * 获取活跃系统任务列表
     * @throws Exception
     */
    public static function getActiveTaskList(){
        $key = tt_create_rkey(array('active_task_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 格局任务类型获取任务列表
     * @param $taskType
     * @return array|mixed
     * @throws Exception
     */
    public static function getActiveTaskListByTaskType($taskType) {
        $key = tt_create_rkey(array('active_task_list_by_task_type', $taskType));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($taskType));
    }

    /**
     * 获取活跃系统任务详情
     * @param $id
     * @return mixed
     * @throws Exception
     */
    public static function getActiveTaskInfo($id){
        $key = tt_create_rkey(array('active_task_info', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }

    /**
     * 获取活跃系统等级列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getActiveLevelList(){
        $key = tt_create_rkey(array('active_level_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 获取等级详情
     * @param $id
     * @return mixed
     * @throws Exception
     */
    public static function getActiveLevelInfo($id){
        $key = tt_create_rkey(array('active_level_info', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }

    /**
     * @desc 获取成就等级列表
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getAchievementLevelList($type){
        $key = tt_create_rkey(array('achievement_level_list', $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type));
    }

    /**
     * @desc 获取成就等级信息
     * @param $type
     * @param $level
     * @return array|mixed
     * @throws Exception
     */
    public static function getAchievementLevelInfo($type, $level){
        $key = tt_create_rkey(array('achievement_level', $type, $level));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($type, $level));
    }

    /**
     * @desc 获取成就最大等级
     * @param $type
     * @return int
     * @throws Exception
     */
    public static function getAchievementMaxLevel($type){
        $key = tt_create_rkey(array('achievement_max_level', $type));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($type));
    }

    /**
     * @desc 获取指定类别成就列表
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getAchievementTaskTypeList($type){
        $key = tt_create_rkey(array('achievement_task_type_list', $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type));
    }

    /**
     * @desc 根据类别及成就获取成就任务列表
     * @param $type
     * @param $achievementId
     * @return array|mixed
     * @throws Exception
     */
    public static function getAchievementTaskTypeAchievementList($type, $achievementId){
        $key = tt_create_rkey(array('achievement_task_type_achievement_list', $type, $achievementId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type, $achievementId));
    }

    /**
     * @desc 获取成就任务信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getAchievementTaskInfo($id){
        $key = tt_create_rkey(array('achievement_task', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }

    /**
     * [getAchievementTaskList 获取所有成就任务]
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/8/11   17:22
     */
    public static function getAchievementTaskList($achievementId){
        $key = tt_create_rkey(['achievement_task_list', $achievementId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$achievementId]);
    }

    /**
     * @desc 获取成就条件列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getAchievementConditionList(){
        $key = tt_create_rkey(array('achievement_condition_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 成就id列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getAchievementIdList() {
        $key = tt_create_rkey(array('achievement_id_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * @desc 获取成就信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getAchievementInfo($id){
        $key = tt_create_rkey(array('achievement', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }


    /**
     * 战术风格类型列表
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getTacticsStyleListByType($type){
        $key = tt_create_rkey(array('tactics_style_type_list', $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type));
    }

    /**
     * 默认战术风格列表
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getDefaultTacticsStyleList(){
        $key = tt_create_rkey(array('tactics_style_default_type_list'));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false);
    }

    /**
     * 战术风格详情
     * @return array|mixed
     * @throws Exception
     */
    public static function getTacticsStyleById($id){
        $key = tt_create_rkey(array('tactics_style_info', $id));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, $id);
    }


    /**
     * 赛季奖励列表
     * @param $seasonLevel
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getSeasonRewardList($seasonLevel, $type, $seasonType = Model_User_Season::COMMON_TYPE) {
        $key = tt_create_rkey(['season_reward_list', $seasonLevel, $type, $seasonType]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$seasonLevel, $type, $seasonType]);
    }

    /**
     * 赛季奖励详情
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getSeasonRewardInfo($id) {
        $key = tt_create_rkey(['season_reward', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * [getRedeemCodeInfo 有效兑换码，根据区服+兑换码查询]
     * @param $content
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/7/7   15:37
     */
    public static function getRedeemCodeInfo($content){
        $key = tt_create_rkey(array("redeem_code_content", $content));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($content));
    }

    /**
     * 根据ID查找兑换码
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getRedeemCodeById($id){
        $key = tt_create_rkey(array("redeem_code", $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 职业累积消耗
     * @param $qualityId
     * @param $position
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardDutyCostInfo($floor, $qualityId, $position, $type) {
        $key = tt_create_rkey(['card_duty_cost_info', $floor, $qualityId, $position, $type]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$floor, $qualityId, $position, $type]);
    }

    /**
     * 专职阶段列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardDutyFloorList() {
        $key = tt_create_rkey(['card_duty_floor_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 职业详情
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardDutyInfo($id) {
        $key = tt_create_rkey(['duty_info', $id]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$id]);
    }

    /**
     * [getNoticeLoginList 有效期内的公告列表]
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/5/31   18:02
     */
    public static function getNoticeLoginList($serverId){
        $key = tt_create_rkey(['notice_login_list', $serverId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$serverId]);
    }

    public static function getNoticeLoginRow($id){
        $key = tt_create_rkey(['notice_login', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }


    /**
     * 概率公示列表
     * @return array|mixed
     */
    public static function getRollMessageList() {
        $key = tt_create_rkey(array("roll_message_list"));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 用户最大等级
     * @return array|mixed
     * @throws Exception
     */
    public static function getMaxLevel(){
        $key = tt_create_rkey(array('static_max_level'));
        $result = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false);
        return $result;
    }

    /**
     * 玩家等级表
     * @param $levelId
     * @return mixed|string
     */
    public static function getLevelById($levelId){
        $key = tt_create_rkey(array('static_level_info', $levelId));
        $result = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, $levelId);
        return $result;
    }

    /**
     * @desc 获取荣誉id列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getHonorList(){
        $key = tt_create_rkey(array('honor_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * @desc 根据数据类别获取荣誉id列表
     * @param $recordType
     * @param $gameType int 玩法类型
     * @return array|mixed
     * @throws Exception
     */
    public static function getHonorTypeList($recordType, $gameType = Model_User_Honor::HONOR_GAME_TYPE){
        $key = tt_create_rkey(array('honor_type_list', $recordType, $gameType));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($recordType, $gameType));
    }

    /**
     * @desc 根据数据子类别获取荣誉点列表
     * @param $gameType
     * @param $subtype
     * @return array|mixed
     * @throws Exception
     */
    public static function getHonorPointListBySubtype($gameType, $subtype){
        $key = tt_create_rkey(array('honor_point_subtype_list', $gameType, $subtype));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($gameType, $subtype));
    }

    /**
     * @desc 获取荣誉点信息
     * @param $honorId
     * @param $subtype
     * @return array|mixed
     * @throws Exception
     */
    public static function getHonorPointInfo($honorId, $subtype=0){
        $key = tt_create_rkey(['honor_point', $honorId, $subtype]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$honorId, $subtype]);
    }

    /**
     * 段位NPC列表
     * @param $seasonLevel
     * @return array|mixed
     * @throws Exception
     */
    public static function getSeasonNpcList($seasonLevel, $seasonType = Model_User_Season::COMMON_TYPE) {
        $key = tt_create_rkey(['season_npc_list', $seasonLevel, $seasonType]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($seasonLevel, $seasonType));
    }

    /**
     * 段位球队NPC信息
     * @param $seasonLevel
     * @param $teamId
     */
    public static function getSeasonNpcInfo($seasonLevel, $teamId, $seasonType = Model_User_Season::COMMON_TYPE) {
        $key = tt_create_rkey(['season_npc', $seasonLevel, $teamId, $seasonType]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($seasonLevel, $teamId, $seasonType));
    }

    /**
     * NPC详情
     * @param $npcId
     * @return array|mixed
     * @throws Exception
     */
    public static function getNpcInfo($npcId) {
        $key = tt_create_rkey(['npc', $npcId]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$npcId]);
    }

    /**
     * @desc 根据类型获取NPC阵容列表
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getNpcListByType($type) {
        $key = tt_create_rkey(['npc_list_type', $type]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$type]);
    }

    /**
     * NPC阵容列表
     * @param $npcId
     * @return array|mixed
     * @throws Exception
     */
    public static function getNpcDetailList($npcId) {
        $key = tt_create_rkey(['npc_detail_list', $npcId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$npcId]);
    }

    /**
     * NPC教练详情
     * @param $npcId
     * @return array
     */
    public static function getNpcCoachDetailList($npcId) {
        $key = tt_create_rkey(['npc_coach_detail_list', $npcId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$npcId]);
    }


    /**
     * [getServerRelationInfo 获取区服与其他表的关系]
     * @param $serverId
     * @param $type
     * @param $relationId
     * @Author: Lvzhaoxing
     * @Time: 2023/6/7   14:43
     */
    public static function getServerRelationInfo($serverId, $type, $relationId){
        $key = tt_create_rkey(['server_relation', $serverId, $type, $relationId]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$serverId, $type, $relationId]);
    }

    /**
     * 获得系统的消息集合
     * @return array|bool|int|string
     */
    public static function getMessageList($serverId){
        $key = tt_create_rkey(['message_list', $serverId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$serverId]);
    }

    /**
     * @desc 根据id获取消息详情
     * @param $id
     * @return array|mixed|string
     */
    public static function getMessageById($id){
        $key = tt_create_rkey(['message', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc 获取关卡章节列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getStageChapterList(){
        $key = tt_create_rkey(['stage_chapter_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * @desc @desc 根据id获取关卡章节详情
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getStageChapterInfo($id){
        $key = tt_create_rkey(['stage_chapter', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc 获取最大章节
     * @return array
     * @throws Exception
     */
    public static function getStageChapterMax(){
        $key = tt_create_rkey(['stage_chapter_max']);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false);
    }

    /**
     * @desc 获取关卡列表
     * @param int $chapterId
     * @return array|mixed
     * @throws Exception
     */
    public static function getStageList($chapterId){
        $key = tt_create_rkey(['stage_list', $chapterId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$chapterId]);
    }

    /**
     * @desc 根据id获取关卡详情
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getStageInfo($id){
        $key = tt_create_rkey(['stage', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc 获取最大关卡
     * @param $chapterId
     * @return array
     * @throws Exception
     */
    public static function getStageMax($chapterId){
        $key = tt_create_rkey(['stage_max', $chapterId]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$chapterId]);
    }

    /**
     * @desc 获取关卡章节任务列表
     * @param int $chapterId
     * @return array|mixed
     * @throws Exception
     */
    public static function getStageChapterTaskList($chapterId){
        $key = tt_create_rkey(['stage_chapter_task_list', $chapterId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$chapterId]);
    }

    /**
     * @desc 根据id获取关卡章节任务详情
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getStageChapterTaskInfo($id){
        $key = tt_create_rkey(['stage_chapter_task', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc 获取关卡掉落列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getStageDropList(){
        $key = tt_create_rkey(['stage_drop_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * @desc 获取关卡掉落类型列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getStageDropTypeList(){
        $key = tt_create_rkey(['stage_drop_type_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * @desc 获取关卡掉落信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getStageDropInfo($id){
        $key = tt_create_rkey(['stage_drop', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc 获取关卡掉落上限信息
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getStageDropLimitInfoByType($type){
        $key = tt_create_rkey(['stage_drop_limit_type', $type]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$type]);
    }

    /**
     * @desc 获取关卡掉落上限最大限制周期信息
     * @return array|mixed
     * @throws Exception
     */
    public static function getStageDropLimitMaxCycleInfo(){
        $key = tt_create_rkey(['stage_drop_limit_max_cycle']);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, []);
    }

    /**
     * @desc 获取关卡快速训练消耗列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getStageFastTrainList(){
        $key = tt_create_rkey(['stage_fast_train_cost_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * @desc 获取本服最高通关章节衰减列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getStageDecayMaxChapterList(){
        $key = tt_create_rkey(['stage_decay_max_chapter_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * @desc 获取闯关章节失败次数衰减列表
     * @param int $chapterId
     * @return array|mixed
     * @throws Exception
     */
    public static function getStageDecayFailList($chapterId){
        $key = tt_create_rkey(['stage_decay_fail_list', $chapterId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$chapterId]);
    }

    /**
     * @desc 获取征程训练列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getStageTrainList(){
        $key = tt_create_rkey(['stage_train_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * @desc 获取征程训练信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getStageTrainInfo($id){
        $key = tt_create_rkey(['stage_train', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc 根据关卡等级和关卡号获取征程训练信息
     * @param $level
     * @param $stageNo
     * @return array|mixed
     * @throws Exception
     */
    public static function getStageTrainInfoByLevelStageNo($level, $stageNo){
        $key = tt_create_rkey(['stage_train_info', $level, $stageNo]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$level, $stageNo]);
    }

    /**
     * @desc 获取征程训练同等级最大关卡信息
     * @param $level
     * @return mixed
     * @throws Exception
     */
    public static function getStageTrainMaxStageInfo($level){
        $key = tt_create_rkey(['stage_train_max_stage', $level]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$level]);
    }

    /**
     * @desc 征程训练等级列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getStageTrainLevelList(){
        $key = tt_create_rkey(['stage_train_level_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * @desc 获取征程训练等级信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getStageTrainLevelInfo($id){
        $key = tt_create_rkey(['stage_train_level', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc 获取征程训练最大等级信息
     * @return mixed
     * @throws Exception
     */
    public static function getStageTrainMaxLevelInfo(){
        $key = tt_create_rkey(['stage_train_max_level']);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, []);
    }

    /**
     * @desc 获取征程训练任务类别列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getStageTrainTaskTypeList(){
        $key = tt_create_rkey(array('stage_train_task_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array());
    }

    /**
     * @desc 获取指定类别征程训练任务列表
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getStageTrainTaskListByType($type){
        $key = tt_create_rkey(array('stage_train_task_list_by_type', $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type));
    }

    /**
     * @desc 获取征程训练任务信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getStageTrainTaskInfo($id){
        $key = tt_create_rkey(['stage_train_task', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc 获取征程训练掉落包列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getStageTrainDropList(){
        $key = tt_create_rkey(['stage_train_drop_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * @desc 获取征程训练掉落包信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getStageTrainDropInfo($id){
        $key = tt_create_rkey(['stage_train_drop', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc 获取征程训练宝箱任务列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getStageTrainBoxTaskList(){
        $key = tt_create_rkey(['stage_train_box_task_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * @desc 获取征程训练宝箱任务信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getStageTrainBoxTaskInfo($id){
        $key = tt_create_rkey(['stage_train_box_task', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 获取活跃系统等级列表
     * @param $teamId
     * @return array|mixed
     * @throws Exception
     */
    public static function getTauntTeamList($teamId){
        $key = tt_create_rkey(array('taunt_list', $teamId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($teamId));
    }

    /**
     * 宣言详情
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getTauntInfo($id){
        $key = tt_create_rkey(array('taunt_info', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }

    /**
     * 积分奖励列表
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getPointsRewardList($type, $period = 0){
        $key = tt_create_rkey(array('points_reward_list', $type, $period));
        $result =  self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type, $period));
        if (!empty($period) && empty($result)) { // 获取默认奖励配置
            $key = tt_create_rkey(array('points_reward_list', $type, 0));
            $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type, 0));
        }
        return $result;
    }

    /**
     * 积分奖励详情
     * @param $id
     * @return array
     * @throws Exception
     */
    public static function getPointsRewardInfo($id){
        $key = tt_create_rkey(array('points_reward_info', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }

    /**
     * 玩家好友系统等级列表
     * @return array
     */
    public static function getFriendLevelList(){
        $key = tt_create_rkey(array('friend_level_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 好友系统等级详情
     * @param $id
     * @return mixed
     */
    public static function getFriendLevelInfo($id){
        $key = tt_create_rkey(array('friend_level_info', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }

    /**
     * 限时首充活动列表
     */
    public static function getTimeLimitList($time){
        $key = tt_create_rkey(array('activity_time_limit_list'));
        $result = self::getResult($key, __FUNCTION__ , self::STRING_TYPE, true, array($time));
        return $result;
    }

    /**
     * 单个限时首充活动信息
     * @param $id
     * @return array|mixed
     */
    public static function getTimeLimitById($id){
        $key = tt_create_rkey(array('activity_time_limit' , $id));
        $result = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false , array($id));
        return $result;
    }

    /**
     * 单个触发礼包详情
     * @param $id
     * @return array|mixed
     */
    public static function getTriggerGift($id){
        $key = tt_create_rkey(array('trigger_gift_detail_info_new' , $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 单个触发礼包详情
     * @param $id
     * @return array|mixed
     */
    public static function getTriggerGiftByActivityDetailId($activityDetailId){
        $key = tt_create_rkey(array('trigger_gift_info' , $activityDetailId));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$activityDetailId]);
    }

    /**
     * 资源描述
     * @return array
     */
    public static function getResourceDes($type) {
        $key = tt_create_rkey(array('resource_desc', $type));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$type]);
    }

    /**
     * 积分赛每日奖励列表
     * @param int $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getPveDailyReward($type = Model_User_FightPve::PVE_DAILY_REWARD_TYPE_JOIN){
        $key = tt_create_rkey(array("pve_match_daily_reward", $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type));
    }

    /**
     * 获取排名奖励配置
     * @param $type
     * @param int $subType
     * @return array|mixed
     * @throws Exception
     */
    public static function getRankRewardList($type , $subType = 0) {
        $key = tt_create_rkey(array('rank_reward_list', $type, $subType));
        $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type, $subType));
        if (!empty($subType) && empty($result)) { // 获取默认奖励配置
            $key = tt_create_rkey(array('rank_reward_list', $type, 0));
            $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type, 0));
        }
        return $result;
    }

    /**
     * @desc 获取排名奖励最低上榜信息
     * @param $type
     * @param $subType
     * @return int
     * @throws Exception
     */
    public static function getRankRewardMinLimitNumInfo($type , $subType = 0){
        $key = tt_create_rkey(array('rank_reward_min_limit_num', $type, $subType));
        $result = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($type, $subType));
        if (!empty($subType) && empty($result)) { // 获取默认奖励配置
            $key = tt_create_rkey(array('rank_reward_min_limit_num', $type, 0));
            $result = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($type, 0));
        }
        return $result;
    }

    /**
     * 积分赛消耗(typ 1=刷新对手 && 2=购买挑战次数)
     * @param $type
     * @param $times
     * @return array|mixed
     * @throws Exception
     */
    public static function getPveMatchCost($type, $times){
        $key = tt_create_rkey(array('pve_match_type_cost', $type , $times));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type, $times));
    }

    /**
     * 积分赛刷新对手消耗最大次数
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getPveFreshMaxCost(){
        $key = tt_create_rkey(array('pve_fresh_cost_max_times'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * @desc 获取球队皮肤列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getTeamSkinList(){
        $key = tt_create_rkey(['team_skin_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * @desc 根据球队id获取球队默认皮肤id列表
     * @param int $teamId
     * @return array|mixed
     * @throws Exception
     */
    public static function getTeamSkinDefaultListByTeamId($teamId){
        $key = tt_create_rkey(['team_skin_default_list_id', $teamId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$teamId]);
    }

    /**
     * @desc 根据id获取球队皮肤详情
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getTeamSkinInfo($id){
        $key = tt_create_rkey(['team_skin', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 获得商城类型分组
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getShopListByType($type) {
        $key = tt_create_rkey(array('shop_type_list', $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type));
    }

    /**
     * 根据ID获取商品详情
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getShopById($id){
        $key = 'shop:'.$id;
        $result = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
        return $result;
    }

    /**
     * 活动礼包列表
     * @param $activityId
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityGiftList($activityId , $type){
        $key = tt_create_rkey(array('activity_gift_list', $activityId, $type));
        $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($activityId , $type));
        return $result;
    }

    /**
     * 单个礼包详情
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityGift($serverId, $id){
        $key = tt_create_rkey(array('server_activity_gift_info', $serverId, $id));
        $result = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($serverId, $id));
        return $result;
    }

    /**
     * 获取爬塔关卡奖励列表
     * @return array
     * @throws Exception
     */
    public static function getTowerList(){
        $key = tt_create_rkey(array('tower_list'));
        $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
        return $result;
    }

    /**
     * 爬塔详情
     * @param $id
     * @return mixed
     * @throws Exception
     */
    public static function getTowerInfo($id){
        $key = tt_create_rkey(array('tower_info', $id));
        $result = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
        return $result;
    }

    /**
     * 获取爬塔模式列表
     * @param $towerId
     * @return array
     * @throws Exception
     */
    public static function getTowerTypeList($towerId){
        $key = tt_create_rkey(array('tower_type_list', $towerId));
        $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($towerId));
        return $result;
    }

    /**
     * 获取爬塔模式详情
     * @param $id
     * @return mixed
     * @throws Exception
     */
    public static function getTowerTypeInfo($id){
        $key = tt_create_rkey(array('tower_type_info', $id));
        $result = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
        return $result;
    }

    /**
     * 获取层数对应的所有Buff列表
     * @param $floor
     * @return array
     * @throws Exception
     */
    public static function getTowerBuffList($floor){
        $key = tt_create_rkey(array('tower_buff_list', $floor));
        $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($floor));
        return $result;
    }

    /**
     * 获取爬塔层级奖励列表
     * @return array
     * @throws Exception
     */
    public static function getTowerFloorRewardList(){
        $key = tt_create_rkey(array('tower_floor_reward_list'));
        $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
        return $result;
    }

    /**
     * 获取层数的Buff信息
     * @param $id
     * @return mixed
     * @throws Exception
     */
    public static function getTowerBuffInfo($id){
        $key = tt_create_rkey(array('tower_buff_info', $id));
        $result = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
        return $result;
    }

    // ==================== 巅峰之路  ====================

    public static function getTowerNpcInfo($id){
        $key = tt_create_rkey(array('tower_npc', $id));
        $result = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
        return $result;
    }

    public static function getTowerBuffFloorIds(){
        $key = tt_create_rkey(['tower_buff_floor_ids']);
        $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
        return $result;
    }

    public static function getTowerChapterList(){
        $key = tt_create_rkey(['tower_chapter_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    public static function getTowerChapterRow($chapterId){
        $key = tt_create_rkey(['tower_chapter', $chapterId]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$chapterId]);
    }

    public static function getTowerSweptRewardList(){
        $key = tt_create_rkey(['tower_swept_reward_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    public static function getTowerSweptRewardRow($floor){
        $key = tt_create_rkey(['tower_swept_reward', $floor]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$floor]);
    }


    // ==================== 巅峰之路  End ====================

    /**
     * 按类型获取月卡列表
     * @param $type
     * @param int $activityId
     * @return array|mixed
     * @throws Exception
     */
    public static function getMonthCardList($type, $activityId =0){
        $key = tt_create_rkey(array('month_card_list', $type, $activityId));
        $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type, $activityId));
        return $result;
    }

    /**
     * 所有月卡列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getAllMonthCardList(){
        $key = tt_create_rkey(array('all_month_card_list'));
        $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
        return $result;
    }

    /**
     * 单个月卡信息
     * @return array|mixed
     * @throws Exception
     */
    public static function getMonthCardInfo($id){
        $key = tt_create_rkey(array('month_card_info', $id));
        $result = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
        return $result;
    }

    /**
     * 获取指定类型兑换数据列表
     * @param int $creditType
     * @return array|mixed
     * @throws Exception
     */
    public static function getCurrencyExchangeTypeList($creditType = Constant_Param::RESOURCE_TYPE_DIAMOND) {
        $key = tt_create_rkey(array("solid_currency_exchange_list", $creditType));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($creditType));
    }

    /**
     * 获取兑换数据
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getCurrencyExchangeInfo($id) {
        $key = 'solid_currency_exchange:'. $id;
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }

    /**
     * 获取基金奖励
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getFundRewardList($type) {
        $key = tt_create_rkey(array('fund_reward_list', $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$type]);
    }

    /**
     * 获取最大的vip等级
     * @return array|mixed
     * @throws Exception
     */
    public static function getMaxVipLevel() {
        $key = tt_create_rkey(array('max_vip_level'));
        $result =  self::getResult($key, __FUNCTION__, self::STRING_TYPE, false, []);
        return $result;
    }

    /**
     * 获取vip经验列表
     */
    public static function getVipList() {
        $key = tt_create_rkey(array('vip_level_list'));
        $result =  self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, []);
        return $result;
    }

    /**
     * vip等级信息
     * @param $level
     * @return array|mixed
     * @throws Exception
     */
    public static function getVipInfo($levelId) {
        $key = 'vip_level_info:'.$levelId;
        $result =  self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($levelId));
        return $result;
    }

    /**
     * 获取vip特权列表
     * @param int $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getVipPrivilegeList($type = 0){
        $key = 'vip_privilege_list:' . $type;
        $result =  self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type));
        return $result;
    }

    /**
     * 获取vip特权信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getVipPrivilegeInfo($id) {
        $key = 'vip_privilege_info:'.$id;
        $result =  self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
        return $result;
    }

    /**
     * 新手考核评级信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityAssess($id) {
        $key = tt_create_rkey(['activity_assess', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc 获取球队图标列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getTeamIconList(){
        $key = tt_create_rkey(['team_icon_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * @desc 根据球队id获取球队默认图标id列表
     * @param int $teamId
     * @return array|mixed
     * @throws Exception
     */
    public static function getTeamIconDefaultListByTeamId($teamId){
        $key = tt_create_rkey(['team_icon_default_list_id', $teamId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$teamId]);
    }

    /**
     * @desc 根据id获取球队图标详情
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getTeamIconInfo($id){
        $key = tt_create_rkey(['team_icon', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }


    /**
     * 根据ID获取boss信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getBossInfo($id){
        $key = tt_create_rkey(array("boss_info", $id));
        $result = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
        return $result;
    }
    /**
     * BOSS最大等级
     */
    public static function getBossMaxLevel($type = Model_User_Boss::BOSS_TYPE_WORLD, $subType = 0){
        $key = tt_create_rkey(array("boss_max_level", $type, $subType));
        $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, false, array($type, $subType));
        return $result;
    }

    /**
     * Boss等级集合
     */
    public static function getBossLevelList($type = Model_User_Boss::BOSS_TYPE_WORLD, $subType = 0){
        $key = tt_create_rkey(array("boss_level_list", $type, $subType));
        $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type, $subType));
        return $result;
    }

    /**
     * 按等级查找BOSS列表
     * @param $level
     * @return array|mixed
     * @throws Exception
     */
    public static function getBossListByLevel($level, $type = Model_User_Boss::BOSS_TYPE_WORLD, $subType = 0){
        $key = tt_create_rkey(array("level_boss_list", $level, $type,$subType));
        $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($level, $type,$subType));
        return $result;
    }

    /**
     * Boss克制球队集合
     */
    public static function getBossRestrainTeam(){
        $key = tt_create_rkey(array("boss_restrain_team_list"));
        $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
        return $result;
    }

    /**
     * Boss克制球队buff集合
     */
    public static function bossRestrainTeamBuffList($type = Model_User_Boss::RestrainWorldBossType, $subType = 0){
        $key = tt_create_rkey(array("boss_restrain_team_buff_list", $type, $subType));
        $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type, $subType));
        return $result;
    }

    /**
     * Boss克制球队buff信息
     */
    public static function getBossRestrainTeamBuff($id){
        $key = tt_create_rkey(array("boss_restrain_team_buff_info",$id));
        $result = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
        return $result;
    }

    /**
     * 获取球队列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getTeamList(){
        $key = tt_create_rkey(array("team_list"));
        $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
        return $result;
    }

    /**
     * 单个个人boss信息
     *
     *
     */
    public static function getBossPersonalInfoById($id, $type = Constant_Param::COMMON_CARD_TYPE){
        $key = tt_create_rkey(array("boss_personal_id_info", $id, $type));
        $result = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id, $type));
        return $result;
    }

    /**
     * 单个个人boss信息
     */
    public static function getBossPersonalInfoByNum($num, $type = Constant_Param::COMMON_CARD_TYPE){
        $key = tt_create_rkey(array("boss_personal_num_info", $num, $type));
        $result = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($num, $type));
        return $result;
    }

    /**
     * @desc 获取卡册类型列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardBookTypeList(){
        $key = tt_create_rkey(['card_book_type_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, []);
    }

    /**
     * @desc 获取卡册列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardBookList(){
        $key = tt_create_rkey(['card_book_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, []);
    }

    /**
     * @desc 根据分类获取卡册列表 (2.1.6)
     * @param int $category 1=现役 2=传奇 3=系列
     * @return array|mixed
     * @throws Exception
     */
    /**
     * @desc 根据类型获取卡册列表
     * @param int $type 类型
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardBookListByType($type){
        $key = tt_create_rkey(['card_book_list_type', $type]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$type]);
    }

    /**
     * @desc 获取卡册信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardBookInfo($id){
        $key = tt_create_rkey(['card_book', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc 获取卡册等级列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardBookLevelList(){
        $key = tt_create_rkey(array('card_book_level_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array());
    }

    /**
     * @desc 获取卡册等级信息
     * @param $level
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardBookLevelInfo($level){
        $key = tt_create_rkey(array('card_book_level', $level));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($level));
    }

    /**
     * @desc 获取卡册最大等级
     * @return int
     * @throws Exception
     */
    public static function getCardBookMaxLevel(){
        $key = tt_create_rkey(array('card_book_max_level'));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array());
    }

    /**
     * @desc 获取卡册球员列表
     * @param int $cardBookId 卡册id
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardBookMemberList($cardBookId){
        $key = tt_create_rkey(['card_book_member_list', $cardBookId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$cardBookId]);
    }

    /**
     * @desc 根据卡牌id获取卡册列表
     * @param int $cardId 卡牌id
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardBookListByCardId($cardId){
        $key = tt_create_rkey(['card_book_list_by_card_id', $cardId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$cardId]);
    }

    /**
     * @desc 获取卡册球员信息
     * @param int $cardBookId   卡册id
     * @param int $cardId       卡牌id
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardBookMemberInfo($cardBookId, $cardId){
        $key = tt_create_rkey(['card_book_member', $cardBookId, $cardId]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$cardBookId, $cardId]);
    }

    /**
     * @desc 获取卡册任务列表
     * @param int $cardBookId 卡册id
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardBookTaskList($cardBookId){
        $key = tt_create_rkey(['card_book_task_list', $cardBookId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$cardBookId]);
    }

    /**
     * @desc 获取卡册任务信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardBookTaskInfo($id){
        $key = tt_create_rkey(['card_book_task', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc 获取卡册收集点列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardBookPointList(){
        $key = tt_create_rkey(array('card_book_point_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array());
    }

    /**
     * @desc 获取卡册配置值（v2.1.6：钻石价值映射、钻石返还率等）
     * @param string $configKey 配置键名
     * @return string|mixed 配置值（JSON 原串，调用方自行 json_decode）
     * @throws Exception
     */
    public static function getCardBookConfig($configKey){
        $key = tt_create_rkey(['card_book_config', $configKey]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$configKey]);
    }

    /**
     * 功能信息
     * @param $identify
     */
    public static function getFunctionInfo($identify) {
        $key = tt_create_rkey(array("functions", $identify));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($identify));
    }

    /**
     * 开启类型对应功能列表
     * @param $type
     */
    public static function getTypeFunctionList($type) {
        $key = tt_create_rkey(array("functions_list", $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type));
    }

    /**
     * 功能开关列表
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getFunctionList($type) {
        $key = tt_create_rkey(array("functions_list_by_type", $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type));
    }

    /**
     * 功能信息
     * @param $identify
     */
    public static function getFunctionRow($id){
        $key = tt_create_rkey(array("functions_row", $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }


    /**
     * 获取第一个个人boss的id
     * @return array|mixed
     * @throws Exception
     */
    public static function getFirstBossPersonalId($type = Constant_Param::COMMON_CARD_TYPE){
        $key = tt_create_rkey(array("first_boss_personal_id", $type));
        $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, false, array($type));
        return $result;
    }

    /**
     * 联盟等级信息
     * @param $level
     * @return array|mixed
     * @throws Exception
     */
    public static function getSocietyLevelInfo($level){
        $key = tt_create_rkey(['society_level_info', $level]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$level]);
    }

    /**
     * 最大等级联盟信息
     * @return mixed
     * @throws Exception
     */
    public static function getSocietyMaxLevelInfo(){
        $key = tt_create_rkey(['society_max_level_info']);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, []);
    }

    /**
     *  根据活跃度查找联盟对应等级
     * @param $active
     * @return mixed
     * @throws Exception
     */
    public static function getSocietyLevelByActive($active){
        $key = tt_create_rkey(['society_level_info_by_active', $active]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$active]);
    }

    /**
     * @desc 获取联盟签到列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getSocietySignList(){
        $key = tt_create_rkey(array('society_sign_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array());
    }

    /**
     * @desc 获取联盟签到信息
     * @param $type
     * @return mixed
     * @throws Exception
     */
    public static function getSocietySignInfo($type){
        $key = tt_create_rkey(['society_sign_info', $type]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$type]);
    }

    /**
     * @desc 获取联盟签到任务列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getSocietySignTaskList(){
        $key = tt_create_rkey(array('society_sign_task_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array());
    }

    /**
     * @desc 获取联盟签到任务信息
     * @param $id
     * @return mixed
     * @throws Exception
     */
    public static function getSocietySignTaskInfo($id){
        $key = tt_create_rkey(['society_sign_task_info', $id]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$id]);
    }

    /**
     * @desc 获取联盟采购礼包列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getSocietyPurchaseList(){
        $key = tt_create_rkey(array('society_purchase_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array());
    }

    /**
     * @desc 获取联盟采购礼包信息
     * @param $id
     * @return mixed
     * @throws Exception
     */
    public static function getSocietyPurchaseInfo($id){
        $key = tt_create_rkey(['society_purchase_info', $id]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$id]);
    }

    /**
     * @desc 获取联盟充值列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getSocietyRechargeList(){
        $key = tt_create_rkey(array('society_recharge_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array());
    }

    /**
     * @desc 获取联盟充值信息
     * @param $id
     * @return mixed
     * @throws Exception
     */
    public static function getSocietyRechargeInfo($id){
        $key = tt_create_rkey(['society_recharge_info', $id]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$id]);
    }

    /**
     * @desc 获取联盟打造奖杯列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getSocietyForgeCupList(){
        $key = tt_create_rkey(array('society_forge_cup_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array());
    }

    /**
     * @desc 获取联盟打造奖杯信息
     * @param $id
     * @return mixed
     * @throws Exception
     */
    public static function getSocietyForgeCupInfo($id){
        $key = tt_create_rkey(['society_forge_cup', $id]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$id]);
    }

    /**
     * @desc 获取联盟打造部位经验列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getSocietyForgePartExpList(){
        $key = tt_create_rkey(array('society_forge_part_exp_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array());
    }

    /**
     * @desc 获取联盟打造部位经验信息
     * @param $id
     * @return mixed
     * @throws Exception
     */
    public static function getSocietyForgePartExpInfo($id){
        $key = tt_create_rkey(['society_forge_part_exp', $id]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$id]);
    }

    /**
     * @desc 获取联盟打造部位类别列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getSocietyForgePartTypeList(){
        $key = tt_create_rkey(array('society_forge_part_type_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array());
    }

    /**
     * @desc 获取联盟打造部位等级列表
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getSocietyForgePartLevelList($type){
        $key = tt_create_rkey(array('society_forge_part_level_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type));
    }

    /**
     * @desc 获取联盟打造部位等级信息
     * @param $type
     * @param $level
     * @return mixed
     * @throws Exception
     */
    public static function getSocietyForgePartLevelInfo($type, $level){
        $key = tt_create_rkey(['society_forge_part_level', $type, $level]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$type, $level]);
    }

    /**
     * @desc 获取联盟打造奖杯奖励列表
     * @param $level
     * @return array|mixed
     * @throws Exception
     */
    public static function getSocietyForgeCupRewardList($level){
        $key = tt_create_rkey(array('society_forge_cup_reward_list', $level));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($level));
    }

    /**
     * @desc 获取联盟打造奖杯奖励信息
     * @param $id
     * @return mixed
     * @throws Exception
     */
    public static function getSocietyForgeCupRewardInfo($id){
        $key = tt_create_rkey(['society_forge_cup_reward', $id]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$id]);
    }

    public static function getDefaultTaskId() {
        $key = tt_create_rkey(['task_default_id']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, false);
    }

    /**
     * 获取主线任务详情
     * @param $taskId
     * @return array|mixed
     * @throws Exception
     */
    public static function getTaskInfo($taskId) {
        $key = tt_create_rkey(['task', $taskId]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$taskId]);
    }

    /**
     * 天赋列表
     * @param $type
     * @param int $cardType
     * @param int $quality
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardFactorList($type, $cardType = Constant_Param::COMMON_CARD_TYPE, $quality = 0){
        $key = tt_create_rkey(['card_factor_list', $type, $cardType, $quality]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$type, $cardType, $quality]);
    }

    /**
     * 天赋层详情
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardFactorInfo($id) {
        $key = tt_create_rkey(['card_factor_info', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 根据刷新类型获取天赋buff列表
     * @param $cardFactorId
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardFactorBuffList($cardFactorId){
        $key = tt_create_rkey(['card_factor_buff_list', $cardFactorId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$cardFactorId]);
    }

    /**
     * 获取同属性的天赋buff列表
     * @param $cardFactorId
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getAttrCardFactorBuffList($cardFactorId, $type){
        $key = tt_create_rkey(['attr_card_factor_buff_list', $cardFactorId, $type]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$cardFactorId, $type]);
    }

    /**
     * 获取天赋buff详情
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardFactorBuffInfo($id) {
        $key = tt_create_rkey(['card_factor_buff_info', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 季中赛球队分组列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getTeamGroupList() {
        $key = tt_create_rkey(array('team_group_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 获取单个球队详情
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getTeamInfo($id) {
        $key = tt_create_rkey(['team_info', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     *季中赛分组球队
     * @param $type
     * @param $division
     * @return array|mixed
     * @throws Exception
     */
    public static function getMidSeasonGroupTeamList($type, $group) {
        $key = tt_create_rkey(array("mid_season_group_team_list", $type, $group));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type, $group));
    }


    /**
     * [getTitleList 称号列表]
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/8/11   11:29
     */
    public static function getTitleList(){
        $key = tt_create_rkey(['title_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * [getTitleByTypeList 根据类型获取称号列表]
     * @param $type
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/8/11   17:12
     */
    public static function getTitleByTypeList($type){
        $key = tt_create_rkey(['title_type_list', $type]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$type]);
    }

    /**
     * [getTitleInfo 获取称号行数据]
     * @param $titleId
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/8/14   16:25
     */
    public static function getTitleInfo($titleId){
        $key = tt_create_rkey(['title', $titleId]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$titleId]);
    }

    /**
     * 月签到类型列表
     * @param $activityId
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getMonthSignList($activityId, $type) {
        $key = tt_create_rkey(array("month_sign_type_list", $activityId, $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($activityId, $type));
    }

    /**
     * 月签到单个详情
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getMonthSignDetail($id){
        $key = tt_create_rkey(array("month_sign_info", $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }


    /**
     * 羁绊列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardYokeList()
    {
        $key = tt_create_rkey(['card_yoke_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 获取羁绊详情
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardYoke($id)
    {
        $key = tt_create_rkey(['card_yoke_info', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 根据球员Pid获取羁绊列表
     * @param $templateMemberId
     * @return array|mixed
     * @throws Exception
     */
    public static function getTemplateMemberYokeList($templateMemberId) {
        $key = tt_create_rkey(array("card_yoke_list_by_template_member_id", $templateMemberId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($templateMemberId));
    }

    /**
     * 根据ID 获取羁绊detail列表
     * @param $yokeId
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardYokeDetail($yokeId) {
        $key = tt_create_rkey(array("card_yoke_detail_list", $yokeId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($yokeId));
    }

    /**
     * 获取羁绊detail详情
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardYokeDetailById($id)
    {
        $key = tt_create_rkey(['card_yoke_detail_info', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 获取羁绊等级列表
     * @param $yokeId
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardYokeLevelList($yokeId) {
        $key = tt_create_rkey(array("card_yoke_level_list", $yokeId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($yokeId));
    }

    /**
     * 获取羁绊等级详情
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardYokeLevelInfo($id) {
        $key = tt_create_rkey(['card_yoke_level_info', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 根据卡牌升星专职获取羁绊等级详情
     * @param $yokeId
     * @param $stage
     * @param $star
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardYokeLevelInfoByStar($yokeId, $stage, $star) {
        $key = tt_create_rkey(['card_yoke_level_info', $yokeId, $stage, $star]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$yokeId, $stage, $star]);
    }

    /**
     * 获取羁绊等级buff列表
     * @param $yokeBuffLevelId
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardYokeLevelBuffList($yokeBuffLevelId){
        $key = tt_create_rkey(array("card_yoke_level_buff_list", $yokeBuffLevelId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($yokeBuffLevelId));
    }

    /**
     * 获取羁绊等级buff详情
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardYokeLevelBuffInfo($id) {
        $key = tt_create_rkey(['card_yoke_level_buff_info', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 根据活动获取转盘
     * @param $activityId
     * @return array|mixed
     * @throws Exception
     */
    public static function getWheelByActivityId($activityId){
        $key = tt_create_rkey(['wheel_activity', $activityId]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$activityId]);
    }

    /**
     * 根据ID 获取转盘信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getWheelById($id){
        $key = tt_create_rkey(['wheel', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 转盘奖励详情
     * @param $wheelId
     * @return array|mixed
     * @throws Exception
     */
    public static function getWheelDetailList($wheelId){
        $key = tt_create_rkey(['wheel_detail_list', $wheelId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$wheelId]);
    }

    /**
     * 获取转盘单个详情
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getWheelDetailById($id){
        $key = tt_create_rkey(['wheel_detail', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 球员转换卡牌信息
     * @param $templateMemberId
     * @return array
     * @throws Exception
     */
    public static function getYokeMemberChangeCpCard($templateMemberId){
        $key = tt_create_rkey(['card_list_by_template_member_id', $templateMemberId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$templateMemberId]);
    }

    /**
     * 头像框列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getHeadFrameList() {
        $key = tt_create_rkey(['head_frame_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 获取头像框详情
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getHeadFrameInfo($id){
        $key = tt_create_rkey(['head_frame_Info', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 获取商城类型配置
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getShopType($shopType){
        $key = tt_create_rkey(['shop_type_conf', $shopType]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$shopType]);
    }

    /**
     * 获取商城类型列表
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getShopTypeList(){
        $key = tt_create_rkey(['shop_type_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 球队激励活动列表
     * @param $activityId
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityInspireList($activityId, $progress = 1){
        $key = tt_create_rkey(['activity_inspire_list', $activityId, $progress]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($activityId, $progress));
    }

    /**
     * 球队激励活动信息
     * @param $activityId
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityInspire($activityId, $condition){
        $key = tt_create_rkey(['activity_inspire', $activityId, $condition]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($activityId, $condition));
    }

    /**
     * [getActivityPayGearDetailList 获取每日充值累计明细列表]
     * @param $activityId
     * @Author: Lvzhaoxing
     * @Time: 2023/8/25   16:17
     */
    public static function getActivityPayGearDetailList($activityId){
        $key = tt_create_rkey(['activity_pay_gear_detail_list', $activityId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * [getActivityPayGearDetailInfo 获取每日累计明细]
     * @param $id
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/8/28   13:14
     */
    public static function getActivityPayGearDetailInfo($id){
        $key = tt_create_rkey(['activity_pay_gear_detail', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * [getActivityPayGearInfo 获取充值挡位]
     * @param $id
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/8/25   16:24
     */
    public static function getActivityPayGearInfo($id){
        $key = tt_create_rkey(['activity_pay_gear', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc 获取技能品质信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getSkillQualityInfo($id){
        $key = tt_create_rkey(['skill_quality', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc 获取技能信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getSkillInfo($id){
        $key = tt_create_rkey(['skill', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc 获取技能强化信息
     * @param $skillId
     * @param $level
     * @return array|mixed
     * @throws Exception
     */
    public static function getSkillIntensifyInfo($skillId, $level){
        $key = tt_create_rkey(['skill_intensify', $skillId, $level]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$skillId, $level]);
    }

    /**
     * @desc 指定技能最大强化等级
     * @param $skillId
     * @return mixed
     * @throws Exception
     */
    public static function getSkillIntensifyMaxLevelInfo($skillId){
        $key = tt_create_rkey(['skill_intensify_max_level_info', $skillId]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$skillId]);
    }

    /**
     * @desc 获取技能进阶信息
     * @param $skillId
     * @param $level
     * @return array|mixed
     * @throws Exception
     */
    public static function getSkillAdvanceInfo($skillId, $level){
        $key = tt_create_rkey(['skill_advance', $skillId, $level]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$skillId, $level]);
    }

    /**
     * @desc 指定技能最大进阶等级
     * @param $skillId
     * @return mixed
     * @throws Exception
     */
    public static function getSkillAdvanceMaxLevelInfo($skillId){
        $key = tt_create_rkey(['skill_advance_max_level_info', $skillId]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$skillId]);
    }

    /**
     * @desc 获取技能副属性buff列表
     * @param $quality int 品质
     * @return array|mixed
     * @throws Exception
     */
    public static function getSkillSubBuffListByQuality($quality){
        $key = tt_create_rkey(array('skill_sub_buff_list', $quality));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($quality));
    }

    /**
     * 昵称
     * @param $nickname
     * @return array|mixed
     * @throws Exception
     */
    public static function getNickname($nickname) {
        $key = tt_create_rkey(array('static_nickname', $nickname));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, false, array($nickname));
    }

    /**
     * 积分赛购买挑战次数消耗最大次数
     * @param $vip
     * @return array|mixed
     * @throws Exception
     */
    public static function getPveBuyTimesMaxCost($vip){
        $key = tt_create_rkey(array('pve_buy_times_cost_max_times', $vip));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($vip));
    }

    /**
     * 所有区服列表
     * @param int $type 0=当前开放的区服 1=当前开放的区服+已被合服的区服
     * @return array|mixed
     * @throws Exception
     */
    public static function getAllServerList($type = 0) {
        return Static_CrossData::getAllServerList($type);
    }

    /**
     * 所有区服列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getAllOpenServerList() {
        $list = [];
        $nowTime = tt_time();
        $serverList = self::getAllServerList();
        foreach ($serverList as $item) {
            if ($item['start_time'] > $nowTime) {
                continue;
            }
            $list[] = $item;
        }
        return $list;
    }

    /**
     * 区服列表(这里可能展示未开服的区)(当前大区服务器下所有服务器) 有效的区服
     * @return array|mixed
     * @throws Exception
     */
    public static function getServerList() {
        return Static_CrossData::getServerList(C('APP_INFO.server_id'));
    }

    /**
     * 已开服区服列表(当前大区服务器下所有服务器)
     * @return array
     * @throws Exception
     */
    public static function getOpenServerList() {
        $list = [];
        $nowTime = tt_time();
        $serverList = self::getServerList();
        foreach ($serverList as $item) {
            if ($item['start_time'] > $nowTime) {
                continue;
            }
            $list[] = $item;
        }
        return $list;
    }

    /**
     * 区服详情
     * @param $serverId
     * @return array|mixed
     * @throws Exception
     */
    public static function getServerInfo($serverId) {
        return Static_CrossData::getServerInfo($serverId);
    }

    /**
     * 选区列表
     * @return array
     */
    public static function getServerSelectList() {
        $serverId = C('APP_INFO.server_id');
        return Static_CrossData::getServerSelectList($serverId);
    }

    /**
     * 获取被合服区的最新区服
     * @param $oldServerId
     * @return array
     */
    public static function getLatestServerByOldId($oldServerId) {
        return Static_CrossData::getLatestServerByOldId($oldServerId);
    }

    /**
     * 个人boss精力道具列表（球员=27，教练=43）
     * @return array|mixed
     * @throws Exception
     */
    public static function getBossPersonalEnergyItemList($itemType = Constant_Param::ITEM_TYPE_BOSS_PERSONAL_ENERGY){
        $key = tt_create_rkey(array('boss_personal_energy_item_list', $itemType));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($itemType));
    }

    /**
     * 连锁礼包列表
     * @param $activityId
     * @return array|mixed
     */
    public static function getActivityGiftChainList($activityId) {
        $key = tt_create_rkey(array('activity_gift_chain_list', $activityId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * 连锁礼包信息
     * @param $id
     * @return array|mixed
     */
    public static function getActivityGiftChain($id) {
        $key = tt_create_rkey(array('activity_gift_chain',$id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 获取强手棋详情
     * @param $activityId
     * @return array|bool|int|string
     * @throws Exception
     */
    public static function getMonopolyInfo($activityId) {
        $key = tt_create_rkey(array('activity_monopoly_info', $activityId));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$activityId]);
    }

    /**
     * 获取强手棋详情列表
     * @param $monopolyId
     * @return array
     */
    public static function getMonopolyDetailList($monopolyId) {
        $key = tt_create_rkey(array('activity_monopoly_detail_list', $monopolyId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$monopolyId]);
    }

    /**
     * 强手棋详情
     * @param $monopolyDetailId
     * @return mixed
     */
    public static function getMonopolyDetailInfo($monopolyDetailId) {
        $key = tt_create_rkey(array('activity_monopoly_detail_info', $monopolyDetailId));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$monopolyDetailId]);
    }

    /**
     * 强手棋格子等级列表
     * @param $detailId
     * @return array|mixed|null
     */
    public static function getMonopolyDetailLevelList($detailId) {
        $key = tt_create_rkey(array('activity_monopoly_level_list', $detailId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$detailId]);
    }

    /**
     * 强手棋事件权重列表
     * @return array
     */
    public static function getMonopolyEventWeightList() {
        $key = tt_create_rkey(array('activity_monopoly_event_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 强手棋事件权重详情
     * @param $id
     * @return mixed
     */
    public static function getMonopolyEventInfo($id) {
        $key = tt_create_rkey(array('activity_monopoly_event_info', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 获得活动商城列表
     * @param $type
     * @param $activityId
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityShopList($type, $activityId) {
        $key = tt_create_rkey(array('activity_shop_list', $type, $activityId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$type, $activityId]);
    }

    /**
     * @desc 获取限时礼包类别列表
     * @param $activityId
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityGiftTimeTypeList($activityId) {
        $key = tt_create_rkey(array('activity_gift_time_limit_type_list', $activityId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * @desc 限时礼包列表
     * @param $activityId
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityGiftTimeLimitList($activityId, $type) {
        $key = tt_create_rkey(array('activity_gift_time_limit_list', $activityId, $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId, $type]);
    }

    /**
     * @desc 获取限时礼包信息
     * @param $serverId
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityGiftTimeLimitInfo($serverId, $id) {
        $key = tt_create_rkey(array('activity_gift_time_limit', $serverId, $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$serverId, $id]);
    }

    /**
     * 获取任务组列表
     * @return array
     */
    public static function getTaskGroupList() {
        $key = tt_create_rkey(array('task_group_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 获取任务组详情
     * @param $id
     * @return bool|int|mixed|string|null
     */
    public static function getTaskGroupInfo($id) {
        $key = tt_create_rkey(array('task_group_info', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 获取任务组任务列表
     * @param $id
     */
    public static function getTaskGroupDetailList($id) {
        $key = tt_create_rkey(array('task_group_detail_list', $id));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$id]);
    }

    /**
     * 九宫格礼包列表
     * @param $activityId
     * @return array|mixed
     * @throws Exception
     */
    public static function getJiuGongGeDetail($activityId) {
        $key = tt_create_rkey(array('activity_jiugongge_detail_list', $activityId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * 获取经典时刻详情
     * @param $id
     * @return array|mixed
     */
    public static function getActivityMomentInfo($id) {
        $key = tt_create_rkey(array('activity_moment_info', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 获取经典时刻阶段列表
     * @param $momentId
     * @return array|mixed
     */
    public static function getActivityMomentStageList($momentId) {
        $key = tt_create_rkey(array('activity_moment_stage_list', $momentId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$momentId]);
    }

    /**
     * 获取经典时刻阶段动作列表
     * @param $momentId
     * @param $stageId
     * @return array|mixed
     */
    public static function getActivityMomentStageActionList($momentId, $stageId) {
        $key = tt_create_rkey(array('activity_moment_stage_action_list', $momentId, $stageId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$momentId, $stageId]);
    }

    /**
     * 获取经典时刻阶段动作详情
     * @param $stageActionId
     * @return array|mixed
     */
    public static function getActivityMomentStageActionInfo($stageActionId) {
        $key = tt_create_rkey(array('activity_moment_stage_action_info', $stageActionId));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$stageActionId]);
    }

    /**
     * 经典时刻奖励列表
     * @param $momentId
     * @param $type
     * @return array|mixed
     */
    public static function getActivityMomentRewardList($momentId, $type) {
        $key = tt_create_rkey(array('activity_moment_reward_list', $momentId, $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$momentId, $type]);
    }

    /**
     * 经典时刻奖励信息
     * @param $id
     * @return array|mixed
     */
    public static function getActivityMomentRewardInfo($id) {
        $key = tt_create_rkey(array('activity_moment_reward_info', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc    获取广告列表
     * @return  mixed
     */
    public static function getAdvertisingList()
    {
        $key = tt_create_rkey(array('advertising_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * @desc    获取广告信息
     * @param   $id int 主键ID
     * @return  mixed
     */
    public static function getAdvertisingInfo($id)
    {
        $key = tt_create_rkey(array('advertising_info', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    public static function getAdvertisingAchievementList()
    {
        $key = tt_create_rkey(array('advertising_achievement_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    public static function getAdvertisingAchievementInfo($id)
    {
        $key = tt_create_rkey(array('advertising_achievement', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }


    /**
     * @desc    获取广告位战力段列表
     * @return  mixed
     */
    public static function getAdvertisingAbilityList()
    {
        $key = tt_create_rkey(array('advertising_ability_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * @desc    根据指定广告位获取广告位战力段列表
     * @param $adId int 广告位id
     * @return  mixed
     */
    public static function getAdvertisingAbilityListByAdId($adId)
    {
        $key = tt_create_rkey(array('advertising_ability_list_buy_id', $adId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$adId]);
    }

    /**
     * @desc    获取广告位战力段信息
     * @param   $id int 主键ID
     * @return  mixed
     */
    public static function getAdvertisingAbilityInfo($id)
    {
        $key = tt_create_rkey(array('advertising_ability_info', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /*
     * 订阅渠道类型
     */
    public static function getSubscriptionChannelTypeList(){
        $key = tt_create_rkey(array('subscription_channel_type_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 获取订阅列表
     * @return array
     */
    public static function getSubscriptionList($channelType) {
        $key = tt_create_rkey(array('subscription_list', $channelType));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$channelType]);
    }

    /**
     * 获取定时触发订阅列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getSubscriptionCronList($channelType) {
        $key = tt_create_rkey(array('subscription_cron_list', $channelType));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$channelType]);
    }

    /**
     * 获取订阅详情
     * @param $id
     * @return array
     */
    public static function getSubscriptionInfo($id) {
        $key = tt_create_rkey(array('subscription_info', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 获取订阅详情
     * @param $identify
     * @return array|mixed
     * @throws Exception
     */
    public static function getSubscriptionInfoByIdentify($channelType, $identify) {
        $key = tt_create_rkey(array('subscription_info_by_identify', $channelType, $identify));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$channelType, $identify]);
    }

    /**
     * @desc 获取闪耀蓝卡卡牌信息
     * @param int $cardId (card主键id)
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardShineInfo($cardId){
        $key = tt_create_rkey(array('card_shine_info', $cardId));
        $result = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, $cardId);
        return $result;
    }
    /**
     * 活动Boss模板集合
     * @param $subType
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityBossList($subType){
        $key = tt_create_rkey(array("activity_template_boss_list", $subType));
        $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($subType));
        return $result;
    }

    /**
     * 活动Boss成就集合
     */
    public static function activityBossAchievementList($activityId, $type){
        $key = tt_create_rkey(array("activity_boss_achievement_list", $activityId, $type));
        $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($activityId, $type));
        return $result;
    }

    /**
     * 活动Boss成就信息
     */
    public static function getActivityBossAchievement($id){
        $key = tt_create_rkey(array("activity_boss_achievement_info", $id));
        $result = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
        return $result;
    }

    /**
     * 获取球队保卫升级详情
     * @param $id
     * @return mixed
     * @throws Exception
     */
    public static function getTeamDefenseLevelInfo($id) {
        $key = tt_create_rkey(array('activity_team_defense_level_info', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 获取球队保卫战关卡列表
     * @return array|bool|int|string
     * @throws Exception
     */
    public static function getTeamDefenseStageList() {
        $key = tt_create_rkey(array('activity_team_defense_stage_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 获取保卫战关卡奖励
     * @param $activityId
     * @return array|mixed
     * @throws Exception
     */
    public static function getTeamDefenseStageRewardList($activityId) {
        $key = tt_create_rkey(array('activity_team_defense_stage_reward_list', $activityId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * 关卡战力阵容集合
     * @return array|mixed|null
     * @throws Exception
     */
    public static function getTeamDefenseStageAbilityList() {
        $key = tt_create_rkey(array('activity_team_defense_stage_ability_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 获取球队保卫关卡详情
     * @param $id
     * @return mixed
     * @throws Exception
     */
    public static function getTeamDefenseStageInfo($id) {
        $key = tt_create_rkey(array('activity_team_defense_stage_info', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public static function getTeamDefenseItemList($activityId) {
        $key = tt_create_rkey(array('activity_team_defense_item_list', $activityId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * 根据战力比分列表
     * @return array|bool|int|string
     * @throws Exception
     */
    public static function getAbilityScoreList() {
        $key = tt_create_rkey(array('ability_score_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 获取战力比分列表
     */
    public static function getAbilityDiffList() {
        $key = tt_create_rkey(array('ability_diff_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 获取球队保卫阵容卡牌升级列表
     * @return array
     * @throws Exception
     */
    public static function getTeamDefenseLevelList() {
        $key = tt_create_rkey(array('activity_team_defense_level_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 获取当前位置最大等级
     * @param $pos
     * @return array
     * @throws Exception
     */
    public static function getTeamDefenseMaxLevel($pos) {
        $key = tt_create_rkey(array('activity_team_defense_max_level', $pos));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, false, [$pos]);
    }

    /**
     * 获取当前位置最小等级
     * @param $pos
     * @return array
     * @throws Exception
     */
    public static function getTeamDefenseMinLevel($pos) {
        $key = tt_create_rkey(array('activity_team_defense_min_level', $pos));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, false, [$pos]);
    }

    /**
     * 球队保卫等级列表
     * @return array
     * @throws Exception
     */
    public static function getTeamDefenseStageLevelList() {
        $key = tt_create_rkey(array('activity_team_defense_stage_level_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 球队保卫战掉落奖励列表
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public static function getTeamDefenseDropList($activityId) {
        $key = tt_create_rkey(array('activity_team_defense_stage_drop_list', $activityId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * 球队保卫战掉落奖励详情
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getTeamDefenseDropInfo($id) {
        $key = tt_create_rkey(array('activity_team_defense_stage_drop_info', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 礼物
     * @param $giftId
     * @return array|mixed
     * @throws Exception
     */
    public static function getGiftInfo($giftId) {
        $key = tt_create_rkey(array('gift', $giftId));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$giftId]);
    }

    /**
     * 所有皮肤
     * @return array|mixed
     * @throws Exception
     */
    public static function getAllCardSkin(){
        $key = tt_create_rkey(array("all_card_skin_list"));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 所有皮肤球员数量
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardSkinMemberList(){
        $key = tt_create_rkey(array("card_skin_memebr_num"));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 获取收集内容
     * @param $activityId
     * @return mixed
     * @throws Exception
     */
    public static function getActivityGather($activityId) {
        $key = tt_create_rkey(array('activity_gather_list', $activityId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($activityId));
    }

    /**
     * 获取收集奖励
     * @param $activityId
     * @return mixed
     * @throws Exception
     */
    public static function getActivityGatherReward($activityId) {
        $key = tt_create_rkey(array('activity_gather_reward_list', $activityId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * 获取收集奖励详情
     * @param $gatherRewardId
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityGatherRewardInfo($gatherRewardId) {
        $key = tt_create_rkey(array('activity_gather_reward_info', $gatherRewardId));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$gatherRewardId]);
    }

    /**
     * 获取单周卡牌收集数量列表
     * @param $activityId
     * @return array
     */
    public static function getActivityGatherCardRewardList($activityId, $cardType = Constant_Param::COMMON_CARD_TYPE) {
        $key = tt_create_rkey(array('activity_gather_card_reward_list', $activityId, $cardType));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId, $cardType]);
    }

    /**
     * 获取单周卡牌收集奖励
     * @param $activityId
     * @param $cardId
     * @return array
     */
    public static function getActivityGatherCardReward($id) {
        $key = tt_create_rkey(['activity_gather_card_reward_info', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc 获取收集活动指定多张卡牌收集奖励列表
     * @param $activityId
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityGatherCardUnionRewardList($activityId) {
        $key = tt_create_rkey(array('activity_gather_card_union_reward_list', $activityId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * @desc 获取收集活动指定多张卡牌收集奖励信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityGatherCardUnionRewardInfo($id) {
        $key = tt_create_rkey(['activity_gather_card_union_reward', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc 获取活动关卡列表
     * @param $activityId int 活动ID
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityStageList($activityId){
        $key = tt_create_rkey(['activity_stage_list', $activityId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * 根据关卡类型获取关卡
     * @param $activityId
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityStageListForType($activityId, $type){
        $key = tt_create_rkey(['activity_stage_list_for_type', $activityId, $type]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId, $type]);
    }

    /**
     * @desc 获取活动关卡信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityStageInfo($id){
        $key = tt_create_rkey(['activity_stage', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc 获取活动关卡附加奖励列表
     * @param $stageId int 活动关卡ID
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityStageRewardExtraList($stageId){
        $key = tt_create_rkey(['activity_stage_reward_extra_list', $stageId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$stageId]);
    }

    /**
     * @desc 获取活动关卡附加奖励信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityStageRewardExtraInfo($id){
        $key = tt_create_rkey(['activity_stage_reward_extra', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc 获取活动关卡任务列表
     * @param $activityId int 活动ID
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityStageTaskList($activityId){
        $key = tt_create_rkey(['activity_stage_task_list', $activityId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * @desc 获取活动关卡任务信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityStageTaskInfo($id){
        $key = tt_create_rkey(['activity_stage_task', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 获取圣诞节活动列表
     * @param $activityId
     * @return mixed
     * @throws Exception
     */
    public static function getActivityChristmasList($activityId) {
        $key = tt_create_rkey(['activity_christmas_list', $activityId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * 获取圣诞节活动详情
     * @param $id
     * @return mixed
     * @throws Exception
     */
    public static function getActivityChristmasInfo($serverId, $id) {
        $key = tt_create_rkey(['activity_christmas_info', $serverId, $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$serverId, $id]);
    }

    /**
     * 跨服组详情
     * @param $id
     * @return mixed
     * @throws Exception
     */
    public static function getServerGroupInfo($id) {
        return Static_CrossData::getServerGroupInfo($id);
    }

    /**
     * 圣诞大战活动NPC列表
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public static function getActivityChristmasNpcList($activityId) {
        $key = tt_create_rkey(['activity_christmas_npc_list', $activityId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * 渠道联系客服信息
     * @param $channel
     * @return array|mixed
     * @throws Exception
     */
    public static function getCustomerService($channel){
        $key = tt_create_rkey(['customer_service', $channel]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$channel]);
    }

    /**
     * 圣诞大战积分奖励列表
     * @param $npcId
     * @param $type
     * @param int $period
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityChristmasPointsRewardList($npcId, $type, $period = 0){
        $key = tt_create_rkey(array('activity_christmas_points_reward_list', $npcId, $type, $period));
        $result =  self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($npcId, $type, $period));
        if (!empty($period) && empty($result)) { // 获取默认奖励配置
            $key = tt_create_rkey(array('activity_christmas_points_reward_list', $npcId, $type, 0));
            $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($npcId, $type, 0));
        }
        return $result;
    }

    /**
     * 积分奖励详情
     * @param $id
     * @return array
     * @throws Exception
     */
    public static function getActivityChristmasPointsRewardInfo($id){
        $key = tt_create_rkey(array('activity_christmas_points_reward_info', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }


    /**
     * @desc 获取活动新手活跃度任务列表
     * @param $activityId int 活动ID
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityNewHandTaskList($activityId){
        $key = tt_create_rkey(['activity_new_hand_task_list', $activityId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * @desc 获取新手活跃度任务信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityNewHandTaskInfo($id){
        $key = tt_create_rkey(['activity_new_hand_task', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc 获取新手活动每日签到奖励列表
     * @param $activityId int 活动ID
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityNewHandDaySignList($activityId){
        $key = tt_create_rkey(['activity_new_hand_day_sign_list', $activityId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * @desc 获取新手活动每日签到奖励信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityNewHandDaySignInfo($id){
        $key = tt_create_rkey(['activity_new_hand_day_sign', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * [getGachaponList 获取扭蛋机人物列表]
     * @param $activityId
     * @Author: Lvzhaoxing
     * @Time: 2024/1/19   17:52
     */
    public static function getGachaponList($activityId){
        $key = tt_create_rkey(['gachapon_list', $activityId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * [getGachaponDefault 获取默认扭蛋机]
     * @param $activityId
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/1/22   11:11
     */
    public static function getGachaponDefault($activityId){
        $key = tt_create_rkey(['gachapon_default', $activityId]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$activityId]);
    }

    /**
     * [getGachapon 获取扭蛋机]
     * @param $id
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/1/22   20:03
     */
    public static function getGachapon($id){
        $key = tt_create_rkey(['gachapon', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * [getGachaponReward 扭蛋机奖励]
     * @param $gachaponId
     * @param $num
     * @Author: Lvzhaoxing
     * @Time: 2024/1/22   11:36
     */
    public static function getGachaponReward($gachaponId, $num){
        $key = tt_create_rkey(['gachapon_reward', $gachaponId, $num]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$gachaponId, $num]);
    }

    /**
     * [getGachaponWeight 扭蛋机权重增量]
     * @param $gachaponId
     * @Author: Lvzhaoxing
     * @Time: 2024/2/23   18:16
     */
    public static function getGachaponWeight($gachaponId, $num){
        $key = tt_create_rkey(['gachapon_weight', $gachaponId, $num]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$gachaponId, $num]);
    }

    /**
     * [getGachaponRewardList 扭蛋机奖励预览]
     * @param $gachaponId
     * @Author: Lvzhaoxing
     * @Time: 2024/1/23   17:28
     */
    public static function getGachaponRewardList($gachaponId){
        $key = tt_create_rkey(['gachapon_reward_list', $gachaponId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$gachaponId]);
    }


    /**
     * 获取集字列表
     * @param $activityId
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityCollectFontList($activityId) {
        $key = tt_create_rkey(['activity_collect_font_list', $activityId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * 获取集字详情
     * @param $collectFontId
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityCollectFontInfo($collectFontId) {
        $key = tt_create_rkey(['activity_collect_font_info', $collectFontId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$collectFontId]);
    }



    /**
     * 全明星球员池
     * @param $activityId
     * @return array|mixed|null
     */
    public static function getAllStarCardList($activityId) {
        $key = tt_create_rkey(array('activity_all_star_card_list', $activityId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($activityId));
    }

    /**
     * 全明星东/西、前/后球员池
     * @param $activityId
     * @param $division
     * @param $position
     * @return array|mixed|null
     */
    public static function getAllStarPositionCardList($activityId, $division, $position) {
        $key = tt_create_rkey(array('activity_all_star_position_card_list', $activityId, $division, $position));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($activityId, $division, $position));
    }

    /**
     * 全明星球员信息
     * @param $activityId
     * @param $cardId
     * @return array|mixed|null
     */
    public static function getAllStarCardInfo($activityId, $cardId) {
        $key = tt_create_rkey(array('activity_all_star_card_info', $activityId, $cardId));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($activityId, $cardId));
    }

    /**
     * 全明星球员东西部列表
     * @param $activityId
     * @return array|mixed|null
     */
    public static function getAllStarCardDivisionList($activityId) {
        $key = tt_create_rkey(array('activity_all_star_card_division_list', $activityId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($activityId));
    }

    /**
     * 全明星阶段
     * @param $activityId
     * @return array|mixed|null
     */
    public static function getAllStarStageList($activityId) {
        $key = tt_create_rkey(array('activity_all_star_stage_list', $activityId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($activityId));
    }

    /**
     * @param $activityId
     * @param $stage
     * @param $round
     * @return array|mixed
     * @throws Exception
     */
    public static function getAllStarStageRoundInfo($activityId, $stage, $round) {
        $key = tt_create_rkey(array('activity_all_star_stage_round_info', $activityId, $stage, $round));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($activityId, $stage, $round));
    }

    /**
     * 获取活动闯关等级列表
     * @param $activityId
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityStageLevelRewardList($activityId){
        $key = tt_create_rkey(array('activity_stage_level_reward_list', $activityId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * 获取等级详情
     * @param $id
     * @return mixed
     * @throws Exception
     */
    public static function getActivityStageLevelRewardInfo($id){
        $key = tt_create_rkey(array('activity_stage_level_reward_info', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }

    /**
     * [getActivityAmassFortunesList 招财进宝挡位列表]
     * @param $activityId
     * @Author: Lvzhaoxing
     * @Time: 2024/1/24   20:25
     */
    public static function getActivityAmassFortunesList($activityId){
        $key = tt_create_rkey(['activity_amass_fortunes_list', $activityId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * [getActivityAmassFortunes 招财进宝挡位]
     * @param $activityId
     * @param $buyType
     * @param $buyNum
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/1/25   11:22
     */
    public static function getActivityAmassFortunes($activityId, $buyType, $buyNum){
        $key = tt_create_rkey(['activity_amass_fortunes', $activityId, $buyType, $buyNum]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$activityId, $buyType, $buyNum]);
    }

    /**
     * 巅峰之路通行证
     * @return array
     */
    public static function getTowerPassportLevelList() {
        $key = tt_create_rkey(array('tower_passport_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 巅峰之路通行证
     * @param $star
     * @return mixed
     */
    public static function getTowerPassportLevelInfo($star)
    {
        $key = tt_create_rkey(array('tower_passport_info', $star));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$star]);
    }

    /**
     * [getActivityBlindBoxList 盲盒盒子列表]
     * @param $activityId
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/1/26   14:48
     */
    public static function getActivityBlindBoxList($activityId){
        $key = tt_create_rkey(['activity_blind_box_list', $activityId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * [getActivityBlindBox 盲盒盒子]
     * @param $boxId
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/1/26   15:36
     */
    public static function getActivityBlindBox($boxId){
        $key = tt_create_rkey(['activity_blind_box', $boxId]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$boxId]);
    }

    /**
     * [getActivityBlindBoxDetailList 获取盲盒盒子内容列表]
     * @param $boxId
     * @Author: Lvzhaoxing
     * @Time: 2024/1/26   15:49
     */
    public static function getActivityBlindBoxDetailList($boxId){
        $key = tt_create_rkey(['activity_blind_box_detail_list', $boxId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$boxId]);
    }

    /**
     * [getActivityBlindBoxDetail 获取盲盒盒子内容行]
     * @param $detailId
     * @Author: Lvzhaoxing
     * @Time: 2024/1/27   10:47
     */
    public static function getActivityBlindBoxDetail($detailId){
        $key = tt_create_rkey(['activity_blind_box_detail', $detailId]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$detailId]);
    }

    /**
     * [getBlindBoxDetailMaxLevel 获取盲盒盒子奖励最大等级]
     * @param $boxId
     * @Author: Lvzhaoxing
     * @Time: 2024/1/27   14:15
     */
    public static function getBlindBoxDetailMaxLevel($boxId){
        $key = tt_create_rkey(['activity_blind_box_detail_max_level', $boxId]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$boxId]);
    }

    /**
     * [getActivityBlindBoxRewardList 盲盒抽取次数奖励]
     * @param $boxId
     * @param $type
     * @Author: Lvzhaoxing
     * @Time: 2024/1/29   18:26
     */
    public static function getActivityBlindBoxRewardList($boxId, $type){
        $key = tt_create_rkey(['activity_blind_box_reward_list', $boxId, $type]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$boxId, $type]);
    }

    /**
     * [getActivityBlindBoxReward 盲盒抽取次数奖励]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2024/1/30   15:09
     */
    public static function getActivityBlindBoxReward($id){
        $key = tt_create_rkey(['activity_blind_box_reward', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 关卡通行证
     * @param $categoryId
     * @return array
     * @throws Exception
     */
    public static function getActivityStagePassportList($categoryId) {
        $key = tt_create_rkey(array('stage_passport_list', $categoryId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$categoryId]);
    }

    /**
     * 关卡通行证
     * @param $id
     * @return mixed
     * @throws Exception
     */
    public static function getStagePassportInfo($id)
    {
        $key = tt_create_rkey(array('stage_passport_info', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * BOSS通行证
     * @param $type
     * @return array
     * @throws Exception
     */
    public static function getBossPassportLevelList($type) {
        $key = tt_create_rkey(array('boss_passport_list', $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$type]);
    }

    /**
     * BOSS通行证
     * @param $id
     * @return mixed
     * @throws Exception
     */
    public static function getBossPassportLevelInfo($id)
    {
        $key = tt_create_rkey(array('boss_passport_info', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 限购商品id
     * @return array|mixed
     * @throws Exception
     */
    public static function getLimitShopList(){
        $key = tt_create_rkey(array('limit_times_shop_ids'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 植树活动等级列表
     * @param $activityId
     * @return array|mixed|null
     */
    public static function getShootingTrainingLevelList($activityId) {
        $key = tt_create_rkey(array('activity_shooting_training_level_list', $activityId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($activityId));
    }

    /**
     * 植树活动单个等级信息
     * @param $activityId
     * @param $level
     * @return array|mixed|null
     * @throws Exception
     */
    public static function getShootingTrainingLevelInfo($activityId, $level) {
        $key = tt_create_rkey(array('activity_shooting_training_level_info', $activityId, $level));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($activityId, $level));
    }

    /**
     * 植树活动最大等级信息
     * @param $activityId
     * @return array|mixed|null
     * @throws Exception
     */
    public static function getShootingTrainingMaxLevel($activityId) {
        $key = tt_create_rkey(array('activity_shooting_training_level_info', $activityId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, false, array($activityId));
    }

    /**
     * 累积触发礼包类型列表
     * @param $type
     * @param $subType
     * @return array|mixed
     * @throws Exception
     */
    public static function getTypeTriggerGiftList($type, $subType){
        $key = tt_create_rkey(array('type_trigger_gift_subtype_list', $type, $subType));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type, $subType));
    }

    /**
     * 触发列表类型详情
     * @param $typeId
     * @return array|mixed
     * @throws Exception
     */
    public static function getTriggerGifTypeInfo($type){
        $key = tt_create_rkey(array('trigger_gift_type_info', $type));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($type));
    }

    /**
     * 触发礼包触发类型列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getTriggerGifTypeList(){
        $key = tt_create_rkey(array('trigger_gift_type_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array());
    }

    /**
     * 商业投资类型天数
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityInvestMaxDay($activityId, $type){
        $key = tt_create_rkey(array('activity_invest_max_day', $activityId, $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, false, array($activityId, $type));
    }

    /**
     * 投资详情
     * @param $activityId
     * @param $type
     * @param $num
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityInvest($activityId, $type, $num){
        $key = tt_create_rkey(array('activity_invest_info', $activityId, $type, $num));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($activityId, $type, $num));
    }

    /**
     * 单类型投资列表
     * @param $activityId
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityInvestList($activityId, $type){
        $key = tt_create_rkey(array('activity_invest_list', $activityId, $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($activityId, $type));
    }

    /**
     * 球员集结活动轮数列表
     * @param $activityId
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityChequerRoundList($activityId){
        $key = tt_create_rkey(array('activity_chequer_round_list', $activityId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($activityId));
    }

    /**
     * 球员集结活动单轮详情
     * @param $activityId
     * @param $round
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityChequerRoundDetail($activityId, $round){
        $key = tt_create_rkey(array('activity_chequer_round_detail', $activityId, $round));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($activityId, $round));
    }

    /**
     * 累积积分成就列表
     * @param $activityId
     * @return array|mixed
     * @throws Exception
     */
    public static function getResourceScoreAchievementList($activityId){
        $key = tt_create_rkey(array('activity_resource_score_achievement_list', $activityId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($activityId));
    }

    //累积积分成就
    public static function getResourceScoreAchievement($id){
        $key = tt_create_rkey(array('activity_resource_score_achievement', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }

    /**
     * 活动成就进度列表
     * @param $activityId
     * @return array|mixed
     * @throws Exception
     */
    public static function activityAchievementProgressList($activityId){
        $key = tt_create_rkey(array('activity_achievement_progress_list', $activityId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($activityId));
    }

    /**
     * 活动成就进度详情
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function activityAchievementProgressById($id){
        $key = tt_create_rkey(array('activity_achievement_progress_info', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }

    /**
     * @desc    获取年度颁奖典礼类型列表
     * @param   $activityId
     * @return  mixed
     * @throws Exception
     */
    public static function getAnnualAwardsTypeList($activityId) {
        $key = tt_create_rkey(array('annual_awards_type_list', $activityId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * @desc    获取年度颁奖典礼类型信息
     * @param   $id
     * @return  mixed
     * @throws Exception
     */
    public static function getAnnualAwardsTypeInfo($id) {
        $key = tt_create_rkey(array('annual_awards_type', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc    获取年度颁奖典礼球员池列表
     * @param   $activityId
     * @param   $typeId
     * @return  mixed
     * @throws Exception
     */
    public static function getAnnualAwardsCardList($activityId, $typeId) {
        $key = tt_create_rkey(array('annual_awards_card_list', $activityId, $typeId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId, $typeId]);
    }

    /**
     * @desc    获取年度颁奖典礼球员池信息
     * @param   $activityId
     * @param   $typeId
     * @param   $cardId
     * @return  mixed
     * @throws Exception
     */
    public static function getAnnualAwardsCardInfo($activityId, $typeId, $cardId) {
        $key = tt_create_rkey(array('annual_awards_card', $activityId, $typeId, $cardId));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$activityId, $typeId, $cardId]);
    }

    /**
     * @desc    获取年度颁奖典礼人气奖励类型列表
     * @param   $activityId
     * @param   $typeId
     * @return  mixed
     * @throws Exception
     */
    public static function getAnnualAwardsTaskTypeList($activityId, $typeId) {
        $key = tt_create_rkey(array('annual_awards_task_type_list', $activityId, $typeId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId, $typeId]);
    }

    /**
     * @desc    获取年度颁奖典礼人气奖励列表
     * @param   $activityId
     * @param   $typeId
     * @param   $type
     * @return  mixed
     * @throws Exception
     */
    public static function getAnnualAwardsTaskList($activityId, $typeId, $type) {
        $key = tt_create_rkey(array('annual_awards_task_list', $activityId, $typeId, $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId, $typeId, $type]);
    }

    /**
     * @desc    获取年度颁奖典礼人气奖励信息
     * @param   $id
     * @return  mixed
     * @throws Exception
     */
    public static function getAnnualAwardsTaskInfo($id) {
        $key = tt_create_rkey(array('annual_awards_task', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 获取开服活动数据
     * @param $activityType
     * @return array|mixed
     * @throws Exception
     */
    public static function getOpenServerTypeActivityList($activityType){
        $key = tt_create_rkey(array('open_server_type_activity_list', $activityType));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityType]);
    }

    /**
     * 卡牌球员昵称
     * @param $nicknameId
     */
    public static function getCardNickname($nicknameId)
    {
        $key = tt_create_rkey(array('card_nickname', $nicknameId));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$nicknameId]);
    }

    /**
     * 公会boss等级列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getSocietyBossLevelList(){
        $key = tt_create_rkey(array('society_boss_level_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 扑克牌活动轮数列表
     * @param $activityId
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityPokerRoundList($activityId){
        $key = tt_create_rkey(array('activity_poker_round_list', $activityId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($activityId));
    }

    /**
     * 扑克牌单轮信息
     * @param $activityId
     * @param $round
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityPokerRound($activityId, $round){
        $key = tt_create_rkey(array('activity_poker_round', $activityId, $round));
        $result =  self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($activityId, $round));
        return $result;
    }

    /**
     * 获取扑克牌活动卡库
     * @param $activityId
     * @param bool $decode
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityPokerCards($activityId) {
        $key = tt_create_rkey(array('activity_poker_cards', $activityId));
        $result =  self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($activityId));
        return $result;
    }

    /**
     * @desc 获取球星抱团成就列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getStarHuddleTaskList(){
        $key = tt_create_rkey(['star_huddle_task_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, []);
    }

    /**
     * @desc 获取球星抱团成就信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getStarHuddleTaskInfo($id){
        $key = tt_create_rkey(['star_huddle_task', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc 获取球星抱团积分奖励列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getStarHuddleScoreRewardList(){
        $key = tt_create_rkey(['star_huddle_score_reward_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, []);
    }

    /**
     * @desc 获取球星抱团积分奖励信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getStarHuddleScoreRewardInfo($id){
        $key = tt_create_rkey(['star_huddle_score_reward', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc 获取球星抱团列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getStarHuddleList(){
        $key = tt_create_rkey(['star_huddle_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, []);
    }

    /**
     * @desc 获取球星抱团信息
     * @param $no
     * @return array|mixed
     * @throws Exception
     */
    public static function getStarHuddleInfo($no){
        $key = tt_create_rkey(['star_huddle', $no]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$no]);
    }

    /**
     * 获取扑克活动轮次增加卡牌配置
     * @param $activityId
     * @param $round
     * @param array $cardsList
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityPokerRoundCards($activityId, $round, $cardsList = array()) {
        $key = tt_create_rkey(array('activity_poker_round_cards', $activityId, $round));
        $result =  self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($activityId, $round, $cardsList));
        return $result;
    }

    //获取排名奖励配置
    public static function getRankRewardListByExtra($type , $subType = 0, $extra ="") {
        $key = tt_create_rkey(array('rank_reward_list', $type , $subType, $extra));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type, $subType, $extra));
    }

    //扑克牌单轮消耗进度奖励列表
    public static function getActivityPokerRoundReward($activityId, $round, $type){
        $key = tt_create_rkey(array('activity_poker_round_reward_list', $activityId, $round, $type));
        $result =  self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($activityId, $round, $type));
        return $result;
    }

    //扑克牌单轮消耗进度奖励信息
    public static function getActivityPokerRoundRewardById($id){
        $key = tt_create_rkey(array('activity_poker_round_reward_info', $id));
        $result =  self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
        return $result;
    }

    //扑克牌收集花色奖励列表
    public static function getActivityPokerCollectList($activityId){
        $key = tt_create_rkey(array('activity_poker_collect_list', $activityId));
        $result =  self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($activityId));
        return $result;
    }

    //扑克牌收集花色奖励信息
    public static function getActivityPokerCollectById($id){
        $key = tt_create_rkey(array('activity_poker_collect_info', $id));
        $result =  self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($id));
        return $result;
    }

    /**
     * @desc    获取联合特训奖励类型列表
     * @param   $activityId
     * @return  mixed
     * @throws Exception
     */
    public static function getActivityUnionTrainRewardTypeList($activityId) {
        $key = tt_create_rkey(array('activity_union_train_reward_type_list', $activityId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * @desc 根据类型获取联合特训奖励列表
     * @param $activityId
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityUnionTrainRewardByType($activityId, $type) {
        $key = tt_create_rkey(array('activity_union_train_reward_list', $activityId, $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId, $type]);
    }

    /**
     * @desc 获取联合特训奖励信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityUnionTrainRewardInfo($id){
        $key = tt_create_rkey(['activity_union_train_reward', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc 根据类型获取联合特训倍率列表
     * @param $activityId
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityUnionTrainMultipleListByType($activityId, $type) {
        $key = tt_create_rkey(array('activity_union_train_multiple_list', $activityId, $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId, $type]);
    }

    /**
     * @desc 获取联合特训倍率信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityUnionTrainMultipleInfo($id){
        $key = tt_create_rkey(['activity_union_train_multiple', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 活动通行证等级
     * @param $categoryId
     * @return array
     * @throws Exception
     */
    public static function getActivityPassportLevelList($activityId) {
        $key = tt_create_rkey(array('activity_passport_level_list', $activityId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * 活动通行证等级
     * @param $id
     * @return mixed
     * @throws Exception
     */
    public static function getActivityPassportLevelInfo($id) {
        $key = tt_create_rkey(array('activity_passport_level_info', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 活动通行证等级
     * @param $level
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityPassportLevelInfoForLevel($activityId, $level) {
        $key = tt_create_rkey(array('activity_passport_level_info_for_level', $activityId, $level));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$activityId, $level]);
    }

    /**
     * [getActivityDollRewardList 娃娃机奖励列表]
     * @param $activityId
     * @Author: Lvzhaoxing
     * @Time: 2024/6/20   17:27
     */
    public static function getActivityDollRewardList($activityId){
        $key = tt_create_rkey(['activity_doll_reward_list', $activityId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * [getActivityDollRewardInfo 娃娃机奖励行数据]
     * @param $id
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/6/21   15:30
     */
    public static function getActivityDollRewardInfo($id){
        $key = tt_create_rkey(['activity_doll_reward', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * [getActivityEggRewardList 砸金蛋奖励列表]
     * @param $activityId
     * @Author: Lvzhaoxing
     * @Time: 2024/6/20   17:27
     */
    public static function getActivityEggRewardList($activityId){
        $key = tt_create_rkey(['activity_egg_reward_list', $activityId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * [getActivityEggRewardInfo 砸金蛋奖励行数据]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2024/6/21   15:31
     */
    public static function getActivityEggRewardInfo($id){
        $key = tt_create_rkey(['activity_egg_reward', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc 获取教练卡包信息
     * @param $id
     * @param array $cacheCard
     * @param array $cacheQuality
     * @return array|mixed
     * @throws Exception
     */
    public static function getCoachCardShop($id, $cacheCard = array(), $cacheQuality = array()) {
        $key = tt_create_rkey(array("coach_card_shop", $id));
        $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($id, $cacheCard, $cacheQuality));
        return $result;
    }


    /**
     * @desc 获取卡包详情列表
     * @param $coachShopId 教练卡包id
     * @return array|mixed
     * @throws Exception
     */
    public static function getCoachCardShopDetailList($coachShopId) {
        $key = tt_create_rkey(array("coach_card_shop_detail", $coachShopId));
        $return = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($coachShopId));
        return $return;
    }

    /**
     * @desc 获取教练卡包列表
     * 注意活动要判断时段
     * @param int $shopType 商城类型
     * @return array|mixed
     * @throws Exception
     */
    public static function getCoachCardShopList($serverId, $shopType = 0 ) {
        $key = tt_create_rkey(array("coach_card_shop_list", $serverId, $shopType));
        $return = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($serverId, $shopType));
        return $return;
    }

    /**
     * @desc 获取活动教练卡包列表(注意活动要判断时段)
     * @param int $activityId 活动id
     * @return array
     * @throws Exception
     */
    public static function getCoachActivityCardShopList($serverId, $activityId){
        $key = tt_create_rkey(array("coach_card_shop_activity_list", $serverId, $activityId));
        $return = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($serverId, $activityId));
        return $return;
    }

    /**
     * @desc 获取教练卡牌信息
     * @param int $id (coach_card主键id)
     * @return array|mixed
     * @throws Exception
     */
    public static function getCoachCardInfo($id){
        $key = tt_create_rkey(array('coach_card', $id));
        $result = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, $id);
        return $result;
    }

    /**
     * 教练卡牌：根据品质和星级 获取升星加成数据
     * @param $qualityId
     * @param $star
     * @return array|mixed
     * @throws Exception
     */
    public static function getCoachCardStarInfo($qualityId, $star) {
        $key = tt_create_rkey(array("coach_card_star", $qualityId, $star));
        $return = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($qualityId, $star));
        return $return;
    }

    /**
     * 教练卡牌：根据品质和等级 获取升级数据
     * @param $qualityId
     * @param $level
     * @return array|mixed
     * @throws Exception
     */
    public static function getCoachCardQualityLevel($qualityId, $level) {
        $key = 'coach_card_quality_level:'.$qualityId.':'.$level;
        $return = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($qualityId, $level));
        return $return;
    }

    /**
     * @desc 获取教练卡册列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getCoachCardBookList(){
        $key = tt_create_rkey(['coach_card_book_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, []);
    }

    /**
     * @desc 获取教练卡册类型列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getCoachCardBookTypeList(){
        $key = tt_create_rkey(['coach_card_book_type_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, []);
    }

    /**
     * @desc 根据类型获取教练卡册列表
     * @param int $type 类型
     * @return array|mixed
     * @throws Exception
     */
    public static function getCoachCardBookListByType($type){
        $key = tt_create_rkey(['coach_card_book_list_type', $type]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$type]);
    }

    /**
     * @desc 获取教练卡册信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getCoachCardBookInfo($id){
        $key = tt_create_rkey(['coach_card_book', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc 获取教练卡册球员列表
     * @param int $cardBookId 卡册id
     * @return array|mixed
     * @throws Exception
     */
    public static function getCoachCardBookMemberList($cardBookId){
        $key = tt_create_rkey(['coach_card_book_member_list', $cardBookId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$cardBookId]);
    }

    /**
     * @desc 获取教练卡册球员信息
     * @param int $cardBookId   卡册id
     * @param int $cardId       卡牌id
     * @return array|mixed
     * @throws Exception
     */
    public static function getCoachCardBookMemberInfo($cardBookId, $cardId){
        $key = tt_create_rkey(['coach_card_book_member', $cardBookId, $cardId]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$cardBookId, $cardId]);
    }

    /**
     * @desc 获取教练卡册任务列表
     * @param int $cardBookId 卡册id
     * @return array|mixed
     * @throws Exception
     */
    public static function getCoachCardBookTaskList($cardBookId){
        $key = tt_create_rkey(['coach_card_book_task_list', $cardBookId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$cardBookId]);
    }

    /**
     * @desc 获取教练卡册任务信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getCoachCardBookTaskInfo($id){
        $key = tt_create_rkey(['coach_card_book_task', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc 获取教练卡册等级列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getCoachCardBookLevelList(){
        $key = tt_create_rkey(array('coach_card_book_level_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * @desc 获取教练卡册等级信息
     * @param $level
     * @return array|mixed
     * @throws Exception
     */
    public static function getCoachCardBookLevelInfo($level){
        $key = tt_create_rkey(array('coach_card_book_level', $level));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($level));
    }

    /**
     * @desc 获取教练卡册最大等级
     * @return int
     * @throws Exception
     */
    public static function getCoachCardBookMaxLevel(){
        $key = tt_create_rkey(array('coach_card_book_max_level'));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE);
    }

    /**
     * @desc 获取教练卡册收集点列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getCoachCardBookPointList(){
        $key = tt_create_rkey(array('coach_card_book_point_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array());
    }

    /**
     * @desc 根据卡牌id获取教练卡册列表
     * @param int $cardId 卡牌id
     * @return array|mixed
     * @throws Exception
     */
    public static function getCoachCardBookListByCardId($cardId){
        $key = tt_create_rkey(['coach_card_book_list_by_card_id', $cardId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$cardId]);
    }

    /**
     * 教练位置开启列表
     */
    public static function getCoachPositionList() {
        $key = tt_create_rkey(array("coach_position_list"));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * @desc 获取教练位置信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getCoachPositionInfo($id){
        $key = tt_create_rkey(['coach_position', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 教练战力增加额外属性
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getCoachAbilityAttrList($type) {
        $key = tt_create_rkey(array("coach_ability_attr_list", $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$type]);
    }

    /**
     * 教练克制加成
     * @param $quality
     * @param $star
     */
    public static function getCoachRestraintInfo($quality, $star) {
        $key = tt_create_rkey(array("coach_restraint", $quality, $star));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$quality, $star]);
    }

    /**
     * 根据品质获取进修列表
     * @param $quality
     * @return array
     */
    public static function getCoachFurtherList($quality) {
        $key = tt_create_rkey(array("coach_further_list", $quality));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$quality]);
    }

    /**
     * 获取教练进修详情
     * @param $coachFurtherId
     * @return mixed
     */
    public static function getCoachFurtherInfo($coachFurtherId) {
        $key = tt_create_rkey(array("coach_further_info", $coachFurtherId));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$coachFurtherId]);
    }

    /**
     * 获取进修详情列表
     * @param $coachFurtherId
     * @return array
     */
    public static function getCoachFurtherDetailList($coachFurtherId) {
        $key = tt_create_rkey(array("coach_further_detail_list", $coachFurtherId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$coachFurtherId]);
    }

    /**
     * 获取进修详情信息
     * @param $coachFurtherDetailId
     * @return mixed
     */
    public static function getCoachFurtherDetailInfo($coachFurtherDetailId) {
        $key = tt_create_rkey(array("coach_further_info", $coachFurtherDetailId));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$coachFurtherDetailId]);
    }

    /**
     * 根据获取详情列表
     * @param $coachFurtherDetailId
     * @return array
     */
    public static function getCoachFurtherDetailLevelList($coachFurtherDetailId) {
        $key = tt_create_rkey(array("coach_further_detail_level_list", $coachFurtherDetailId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$coachFurtherDetailId]);
    }

    /**
     * 教练进修等级详情
     * @param $coachFurtherDetailLevelId
     * @return mixed
     */
    public static function getCoachFurtherDetailLevelInfo($coachFurtherDetailLevelId) {
        $key = tt_create_rkey(array("coach_further_info", $coachFurtherDetailLevelId));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$coachFurtherDetailLevelId]);
    }

    /**
     * 根据等级获取升级所需消耗
     * @param $coachFurtherId
     * @param $level
     * @return mixed
     */
    public static function getCoachFurtherCostInfo($coachFurtherId, $level) {
        $key = tt_create_rkey(array("coach_further_cost_info", $coachFurtherId, $level));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$coachFurtherId, $level]);
    }

    /**
     * @desc 获取球迷巴士信息
     * @param $no int 模版号
     * @return array|mixed
     * @throws Exception
     */
    public static function getFanBusInfo($no){
        $key = tt_create_rkey(['fan_bus_no', $no]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$no]);
    }

    /**
     * @desc 获取球迷巴士模版号列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getFanBusTemplateNoList(){
        $key = tt_create_rkey(['fan_bus_template_no_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, []);
    }

    /**
     * @desc 获取球迷巴士列表
     * @param $no int 模版号
     * @return array|mixed
     * @throws Exception
     */
    public static function getFanBusList($no){
        $key = tt_create_rkey(['fan_bus_list', $no]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$no]);
    }

    /**
     * @desc 获取球迷巴士成就列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getFanBusTaskList(){
        $key = tt_create_rkey(['fan_bus_task_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, []);
    }

    /**
     * @desc 获取球迷巴士成就信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getFanBusTaskInfo($id){
        $key = tt_create_rkey(['fan_bus_task', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 宝藏活动格子列表
     * @param $activityId
     * @return array
     */
    public static function getActivityTreasureList($activityId) {
        $key = tt_create_rkey(['activity_treasure_list', $activityId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * 宝藏活动格子详情
     * @param $id
     * @return mixed
     */
    public static function getActivityTreasureInfo($id) {
        $key = tt_create_rkey(['activity_treasure_info', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 宝藏活动商店列表
     * @param $activityId
     * @return array
     */
    public static function getActivityTreasureShopList($activityId) {
        $key = tt_create_rkey(['activity_treasure_shop_list', $activityId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * 宝藏活动商店详情
     * @param $id
     * @return mixed
     */
    public static function getActivityTreasureShopInfo($id) {
        $key = tt_create_rkey(['activity_treasure_shop_info', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 宝藏活动礼包列表
     * @param $activityId
     * @return array
     */
    public static function getActivityTreasureGiftList($activityId) {
        $key = tt_create_rkey(['activity_treasure_gift_list', $activityId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * 宝藏活动礼包详情
     * @param $id
     * @return mixed
     */
    public static function getActivityTreasureGiftInfo($id) {
        $key = tt_create_rkey(['activity_treasure_gift_info', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 宝藏活动奖励列表
     * @param $activityId
     * @return array
     */
    public static function getActivityTreasureRewardList($treasureId) {
        $key = tt_create_rkey(['activity_treasure_reward_list', $treasureId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$treasureId]);
    }

    /**
     * 宝藏活动奖励详情
     * @param $id
     * @return mixed
     */
    public static function getActivityTreasureRewardInfo($id) {
        $key = tt_create_rkey(['activity_treasure_reward_info', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 根据战力比分列表
     * @return array|bool|int|string
     * @throws Exception
     */
    public static function getActivityAbilityScoreList() {
        $key = tt_create_rkey(array('activity_ability_score_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 单个限时联赛信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getDeadLineSeasonInfo($id){
        $key = tt_create_rkey(['deadline_season_detail', $id]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$id]);
    }

    /**
     * 获取英雄币兑换数据列表
     * @param int $creditType
     * @return array|mixed
     * @throws Exception
     */
    public static function getCashExchangeList() {
        $key = tt_create_rkey(array("solid_cash_exchange_list"));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array());
    }

    /**
     * 获取英雄币兑换数据
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getCashExchangeInfo($id) {
        $key = tt_create_rkey(array("solid_cash_exchange_info", $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }

    /**
     * 限时联赛NPC模板id列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getDeadLineSeasonNpcTmps(){
        $key = tt_create_rkey(array('deadline_season_npc_template_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array());
    }

    /**
     * 按批次号查找限时联赛Id列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getPeriodDeadLineSeasonList($period){
        $key = tt_create_rkey(array('period_deadline_season_id_list', $period));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($period));
    }

    //限时联赛类型列表
    public static function getDeadLineSeasonTypeList(){
        $key = tt_create_rkey(array('deadline_season_type_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array());
    }

    //限时联赛目标类型列表
    public static function getDeadLineSeasonTargetList($type){
        $key = tt_create_rkey(array('deadline_season_target_type_list', $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type));
    }

    //限时联赛目标详情
    public static function getDeadLineSeasonTarget($id){
        $key = tt_create_rkey(array('deadline_season_target_info', $id));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($id));
    }

    /**
     * 联盟宝藏奖励列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getSocietyGvgWightRewardList() {
        $key = tt_create_rkey(array('society_gvg_weight_reward_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array());
    }

    /**
     * 联盟宝藏奖励详情
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getSocietyGvgWightRewardInfo($id) {
        $key = tt_create_rkey(array('society_gvg_weight_reward_info', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }

    public static function getSocietyGvgMoraleMaxLevel() {
        $key = tt_create_rkey(array('society_gvg_morale_max_level'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE);
    }

    public static function getSocietyGvgMoraleLevelList() {
        $key = tt_create_rkey(array('society_gvg_morale_level_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    public static function getSocietyGvgMoraleLevelInfo($level) {
        $key = tt_create_rkey(array('society_gvg_morale_level', $level));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$level]);
    }

    /**
     * 公会战成就奖励列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getSocietyGvgPointsRewardList() {
        $key = tt_create_rkey(array('society_gvg_points_reward_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 公会战成就奖励详情
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getSocietyGvgPointsRewardInfo($id) {
        $key = tt_create_rkey(array('society_gvg_points_reward_info', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * [getActivityPumpingList 欧气十连抽列表]
     * @return array|mixed
     * @throws Exception
     * @Time: 2024/9/19   19:41
     */
    public static function getActivityPumpingList($activityId){
        $key = tt_create_rkey(['activity_pumping_list',$activityId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true,[$activityId]);
    }

    /**
     * 首充礼包
     * @param $activityId
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityFirstPayGiftList($activityId) {
        $key = tt_create_rkey(['activity_first_pay_gift_list',$activityId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true,[$activityId]);
    }

    /**
     * @desc 获取足迹条件列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getFootprintConditionList(){
        $key = tt_create_rkey(array('footprint_condition_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 开服龙年大战
     * @return array|mixed
     * @throws Exception
     */
    public static function getNewTemplateActivityChristmas(){
        $key = tt_create_rkey(array('new_template_activity_christmas_ids'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * @desc 获取足迹玩法类型列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getFootprintGameTypeList(){
        $key = tt_create_rkey(['footprint_game_type_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * @desc 获取足迹任务列表
     * @param $gameType
     * @return array|mixed
     * @throws Exception
     */
    public static function getFootprintTaskList($gameType){
        $key = tt_create_rkey(['footprint_task_list', $gameType]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$gameType]);
    }

    /**
     * @desc 获取足迹任务奖杯列表
     * @param $gameType
     * @return array|mixed
     * @throws Exception
     */
    public static function getFootprintTaskCupTypeList($gameType){
        $key = tt_create_rkey(['footprint_task_cup_type_list', $gameType]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$gameType]);
    }

    /**
     * @desc 获取足迹任务信息
     * @param $footprintTaskId
     * @return array|mixed
     * @throws Exception
     */
    public static function getFootprintTaskInfo($footprintTaskId) {
        $key = tt_create_rkey(['footprint_task', $footprintTaskId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true,[$footprintTaskId]);
    }

    /**
     * @desc 获取足迹信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getFootprintInfo($id){
        $key = tt_create_rkey(array('footprint', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }

    /**
     * @desc 根据足迹ID获取所有任务列表
     * @param $footprintId
     * @return array|mixed
     * @throws Exception
     */
    public static function getFootprintTaskListByFootprintId($footprintId){
        $key = tt_create_rkey(['footprint_task_list_by_footprint_id', $footprintId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$footprintId]);
    }

    /**
     * @desc 获取足迹奖杯任务列表
     * @param int $gameType
     * @return array|mixed
     * @throws Exception
     */
    public static function getFootprintCupTaskList($gameType){
        $key = tt_create_rkey(['footprint_cup_task_list', $gameType]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$gameType]);
    }

    /**
     * @desc 获取足迹奖杯任务信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getFootprintCupTaskInfo($id) {
        $key = tt_create_rkey(['footprint_cup_task', $id]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true,[$id]);
    }

    /**
     * @desc 获取铁卡牌信息
     * @param int $cardId (card主键id)
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardIronInfo($cardId){
        $key = tt_create_rkey(array('card_iron_info', $cardId));
        $result = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, $cardId);
        return $result;
    }

    /**
     * @desc 获取联盟红包信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getSocietyRedPacketInfo($id){
        $key = tt_create_rkey(['society_red_packet', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc 根据金额获取联盟红包信息
     * @param $conditionNum
     * @return array|mixed
     * @throws Exception
     */
    public static function getSocietyRedPacketInfoByConditionNum($conditionNum){
        $key = tt_create_rkey(['society_red_packet_by_condition_num', $conditionNum]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$conditionNum]);
    }

    /**
     * @desc 获取许愿卡包类型列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getWishCardShopTypeList(){
        $key = tt_create_rkey(['wish_card_shop_type_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, []);
    }


    /**
     * @desc 按id查找活动许愿卡包详情信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getWishCardShopDetailById($id){
        $key = tt_create_rkey(array("wish_card_shop_detail", $id));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$id]);
    }

    /**
     * @desc 按类型查找活动许愿卡包信息
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getWishCardShopTypeInfo($type){
        $key = tt_create_rkey(array("activity_type_wish_card_shop_type",$type));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$type]);
    }

    /**
     * @desc 按类型查找活动许愿卡包
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getWishCardShopTypeDetailList($type){
        $key = tt_create_rkey(array("activity_wish_card_shop_type_detail_list",$type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$type]);
    }

    /**
     * @desc 获取许愿卡包奖励列表
     * @param int $firstId
     * @return array|mixed
     * @throws Exception
     */
    public static function getWishCardShopRewardList($firstId){
        $key = tt_create_rkey(['wish_card_shop_reward_list', $firstId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$firstId]);
    }

    /**
     * @desc 获取许愿卡包奖励信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getWishCardShopRewardInfo($id) {
        $key = tt_create_rkey(['wish_card_shop_reward', $id]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true,[$id]);
    }

    //赛季闯关单个章节信息
    public static function getSeasonStage($seasonStageId){
        $key = tt_create_rkey(array('season_stage_info', $seasonStageId));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($seasonStageId));
    }

    //赛季闯关列表
    public static function getSeasonStageList(){
        $key = tt_create_rkey(array('season_stage_num_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 赛季闯关球队比赛列表
     * @param $teamId
     * @return array|mixed
     * @throws Exception
     */
    public static function getSeasonStageTeamMatchs($teamId,  $type = 0) {
        $key = tt_create_rkey(array('season_stage_team_matchs', $type, $teamId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($teamId, $type));
    }

    /**
     * 赛季闯关球队单日比赛列表
     * @param $teamId
     * @return array|mixed
     * @throws Exception
     */
    public static function getSeasonStageDayMatchs($type = 0) {
        $key = tt_create_rkey(array('season_stage_day_matchs', $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type));
    }

    //赛季闯关单个章节奖励详情
    public static function getSeasonStageDetail($seasonStageId, $type, $subType){
        $key = tt_create_rkey(array('season_stage_detail_info', $seasonStageId, $type, $subType));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($seasonStageId, $type, $subType));
    }

    //赛季闯关成就类型列表
    public static function getSeasonStageAchievementTypes(){
        $key = tt_create_rkey(array('season_stage_achievement_type_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array());
    }

    //赛季闯关成就列表
    public static function getSeasonStageAchievementList($season, $type, $subType){
        $key = tt_create_rkey(array('season_stage_achievement_list', $season, $type, $subType));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($season, $type, $subType));
    }

    //赛季闯关单个成就信息
    public static function getSeasonStageAchievement($id){
        $key = tt_create_rkey(array('season_stage_achievement_detail', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }

    //赛季闯关球队表
    public static function getSeasonStageTeam($seasonStageId, $teamId){
        $key = tt_create_rkey(array('season_stage_team_rank', $seasonStageId, $teamId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($seasonStageId, $teamId));
    }

    /**
     * 等级奖励列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getArenaLevelRewardList() {
        $key = tt_create_rkey(array('arena_level_reward_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 竞技场每日奖励
     * @return array|mixed
     * @throws Exception
     */
    public static function getArenaDayRewardList() {
        $key = tt_create_rkey(array('arena_day_reward_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 竞技场生涯奖励
     * @return array|mixed
     * @throws Exception
     */
    public static function getArenaSeasonRewardList() {
        $key = tt_create_rkey(array('arena_season_reward_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 老玩家回归邮件列表
     * @return array|bool|int|string
     */
    public static function getReturnMessageList($serverId){
        $key = tt_create_rkey(['returner_message_list', $serverId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$serverId]);
    }

    /**
     * 专精培养等级列表
     * @param $cardType
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardProficientTrainLevelList($cardType) {
        $key = tt_create_rkey(array('card_proficient_train_level_list', $cardType));
        $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($cardType));
        return $result;
    }

    //专精培养维度详情
    public static function getCardProficientTrainInfo($cardType, $level, $attrType) {
        $key = tt_create_rkey(array('card_proficient_train', $cardType, $level, $attrType));
        $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($cardType, $level, $attrType));
        return $result;
    }

    //专精培养等级详情
    public static function getCardProficientTrainLevelInfo($cardType, $level) {
        $key = tt_create_rkey(array('card_proficient_train_level', $cardType, $level));
        $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($cardType, $level));
        return $result;
    }

    //单个自选礼包信息
    public static function getActivityGiftOptionalInfo($id){
        $key = tt_create_rkey(array('activity_optional_gift_info', $id));
        $result = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
        return $result;
    }

    //按活动id查找自选礼包列表
    public static function getActivityGiftOptionalList($activityId){
        $key = tt_create_rkey(array('activity_optional_gift_ids', $activityId));
        $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($activityId));
        return $result;
    }

    /**
     * @desc 卡牌回收配置列表
     * @param $quality
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getCardRecycleListByQuality($type, $quality) {
        $key = tt_create_rkey(array('card_recycle_list', $type, $quality));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type, $quality));
    }

    /**
     * @desc 获得抽奖id列表
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getLotteryList($type) {
        $key = tt_create_rkey(array('lottery_list' , $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$type]);
    }

    /**
     * @desc 获得抽奖id列表
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getLotteryInfo($id) {
        $key = tt_create_rkey(array('lottery_info' , $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, $id);
    }

    /**
     * @desc 获得抽奖明细
     * @param $lotteryId
     * @return array|mixed
     * @throws Exception
     */
    public static function getLotteryDetailList($lotteryId) {
        $key = tt_create_rkey(array('lottery_detail_list' , $lotteryId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($lotteryId));
    }

    //卡牌收集墙列表
    public static function getCardStoreList($cardType = Constant_Param::COMMON_CARD_TYPE){
        $key = tt_create_rkey(['card_store_list', $cardType]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$cardType]);
    }

    //卡牌收集墙详情
    public static function getCardStoreInfo($id){
        $key = tt_create_rkey(['card_store_detail', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    //单个收集墙卡牌id列表
    public static function getCardStoreMemberIds($id){
        $key = tt_create_rkey(['card_store_member_ids', $id]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$id]);
    }

    //单个收集墙卡牌详情
    public static function getCardStoreMemberInfo($id, $cardId){
        $key = tt_create_rkey(['card_store_member_info', $id, $cardId]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id, $cardId]);
    }

    //单个收集墙卡牌收集数量列表
    public static function getCardStoreMemberNumList($id, $cardId){
        $key = tt_create_rkey(['card_store_member_num_list', $id, $cardId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$id, $cardId]);
    }

    //单个收集墙卡牌收集数量详情
    public static function getCardStoreMemberNumInfo($storeId, $staticCardId, $num){
        $key = tt_create_rkey(['card_store_member_num_detail', $storeId,$staticCardId,$num]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$storeId,$staticCardId,$num]);
    }

    //单个收集墙收集卡牌数量列表
    public static function getCardStoreNumList($storeId, $type){
        $key = tt_create_rkey(['card_store_num_list', $storeId, $type]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$storeId, $type]);
    }

    //单个收集墙收集卡牌数量详情
    public static function getCardStoreNumInfo($storeId, $type, $num){
        $key = tt_create_rkey(['card_store_num_detail', $storeId, $type, $num]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$storeId, $type, $num]);
    }

    //收集墙羁绊类型数量列表
    public static function getCardStoreYokeTypeNums($storeId){
        $key = tt_create_rkey(['card_store_yoke_type_nums', $storeId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$storeId]);
    }

    //收集墙羁绊单个详情
    public static function getCardStoreYokeInfo($storeId, $type, $num){
        $key = tt_create_rkey(['card_store_yoke_type_info', $storeId, $type, $num]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$storeId, $type, $num]);
    }

    //底蕴最大等级
    public static function getCardStoreMaxLevel($cardType = Constant_Param::COMMON_CARD_TYPE){
        $key = tt_create_rkey(['card_store_max_level', $cardType]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, false, [$cardType]);
    }

    //底蕴等级详情
    public static function getCardStoreLevelInfo($level, $cardType = Constant_Param::COMMON_CARD_TYPE){
        $key = tt_create_rkey(['card_store_level_info', $level, $cardType]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$level, $cardType]);
    }

    /**
     * 球员墙礼包id列表
     * @param $storeId
     * @return array|mixed
     * @throws Exception
     */
    public static function getStoreGiftList($storeId, $type = 0){
        $key = tt_create_rkey(['card_store_gift_ids', $storeId, $type]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$storeId, $type]);
    }

    /**
     * 球员墙礼包详情
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getStoreGiftInfo($id){
        $key = tt_create_rkey(['card_store_gift_info', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 获取吉星高照倍率列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getAuspiciousStarRatioList($activityId) {
        $key = tt_create_rkey(array('activity_auspicious_star_ratio_list', $activityId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($activityId));
    }

    /**
     * 获取吉星高照倍率信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getAuspiciousStarRatioInfo($id) {
        $key = tt_create_rkey(array('activity_auspicious_star_ratio', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);

    }

    /**
     * 获取翻牌奖项列表
     * @param $activityId
     * @return array|mixed
     * @throws Exception
     */
    public static function getFlopRewardList($activityId) {
        $key = tt_create_rkey(array('activity_flop_reward_ids', $activityId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($activityId));
    }

    /**
     * 获取翻牌奖项信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getFlopRewardInfo($id) {
        $key = tt_create_rkey(array('activity_flop_reward_info', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));

    }

    /**
     * 获取翻牌指定位置的相邻位置信息
     * @param $posNo
     * @return array|mixed
     * @throws Exception
     */
    public static function getFlopPosInfoByPos($posNo) {
        $key = tt_create_rkey(array('activity_flop_pos_info', $posNo));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($posNo));
    }

    /**
     * 吉祥好物奖励列表
     * @param $activityId
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityMascotMascotGifts($activityId) {
        $key = tt_create_rkey(array('activity_mascot_gift_list', $activityId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($activityId));
    }

    /**
     * 基金列表
     * @return array|mixed|null
     */
    public static function getFundList() {
        $key = tt_create_rkey(array('fund_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array());
    }

    /**
     * [getPreviewList 功能预览列表]
     * @Time: 2025/3/25   17:40
     */
    public static function getPreviewList(){
        $key = tt_create_rkey(['preview_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * [getPreview 功能预览行]
     * @Author: Lvzhaoxing
     * @Time: 2025/3/25   17:40
     */
    public static function getPreview($id){
        $key = tt_create_rkey(['preview', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /*
     * 资源礼包
     */
    public static function getResourceGift($type, $itemId){
        $key = tt_create_rkey(['resource_gift', $type, $itemId]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$type, $itemId]);
    }



    /**
     * 球衣赛季列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getUniformSeasonList() {
        $key = tt_create_rkey(array("uniform_season_list"));
        $return = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
        return $return;
    }

    /**
     * 球衣赛季详情
     * @return array|mixed
     * @throws Exception
     */
    public static function getUniformSeasonInfo($id) {
        $key = tt_create_rkey(array("uniform_season_info", $id));
        $return = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
        return $return;
    }

    //单个赛季球衣id列表
    public static function getSeasonUniformIds($seasonId){
        $key = tt_create_rkey(['season_uniform_ids', $seasonId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$seasonId]);
    }

    /**
     * 单个球衣详情
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getUniformInfo($id) {
        $key = tt_create_rkey(array("uniform_info", $id));
        $return = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
        return $return;
    }

    /**
     * 球衣升星奖励列表
     * @param $uniformId
     * @return array|mixed
     * @throws Exception
     */
    public static function getUniformStarRewardList($uniformId) {
        $key = tt_create_rkey(array("uniform_star_reward_list", $uniformId));
        $return = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($uniformId));
        return $return;
    }

    /**
     * 球衣星级奖励详情
     * @param $uniformId
     * @param $star
     * @return array|mixed
     * @throws Exception
     */
    public static function getUniformStarRewardInfo($uniformId, $star) {
        $key = tt_create_rkey(array("uniform_star_reward_info", $uniformId, $star));
        $return = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($uniformId, $star));
        return $return;
    }

    /**
     * @desc 获得球衣品质map
     * @return array|mixed
     * @throws Exception
     */
    public static function getUniformQualityMap() {
        $key = tt_create_rkey(array("uniform_quality_map"));
        $return = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array());
        return $return;
    }

    /**
     * 球衣品质单星级详情
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getUniformQualityStar($quality, $star) {
        $key = tt_create_rkey(array("uniform_quality_star_info", $quality, $star));
        $return = self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($quality, $star));
        return $return;
    }


    //球衣羁绊类型数量列表
    public static function getUniformYokeTypeNums($seasonId){
        $key = tt_create_rkey(['uniform_yoke_type_nums', $seasonId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$seasonId]);
    }

    //球衣羁绊单个详情
    public static function getUniformYokeInfo($seasonId, $type, $star){
        $key = tt_create_rkey(['uniform_yoke_type_info', $seasonId, $type, $star]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$seasonId, $type, $star]);
    }

    /**
     * 球衣主题列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getUniformSeasonThemeList($seasonId) {
        $key = tt_create_rkey(array("uniform_season_theme_list", $seasonId));
        $return = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($seasonId));
        return $return;
    }

    /**
     * 单个球衣主题详情
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getUniformThemeInfo($id) {
        $key = tt_create_rkey(array("uniform_theme", $id));
        $return = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($id));
        return $return;
    }

    /**
     * 球衣主题详情列表
     * @param $uniformThemeType
     * @return array|mixed
     * @throws Exception
     */
    public static function getUniformThemeDetailList($uniformThemeType) {
        $key = tt_create_rkey(array("uniform_theme_detail", $uniformThemeType));
        $return = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($uniformThemeType));
        return $return;
    }


    /*
     * 活动通行证列表
     */
    public static function getActivityPassportCommonList($activityId){
        $key = tt_create_rkey(['activity_passport_common_list', $activityId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /*
     * 活动通行证
     */
    public static function getActivityPassportCommon($id){
        $key = tt_create_rkey(['activity_passport_common', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /*
     * 通行证等级
     */
    public static function getActivityPassportCommonLevel($activityId, $level){
        $key = tt_create_rkey(['activity_passport_common_level', $activityId, $level]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$activityId, $level]);
    }

    /**
     * 球衣类型列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getUniformTypeList() {
        $key = tt_create_rkey(array("uniform_type_list"));
        $return = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array());
        return $return;
    }

    /**
     * [getBossMoodList 人气boss列表]
     * @Time: 2025/1/14   20:33
     */
    public static function getBossMoodList(){
        $key = tt_create_rkey(['boss_mood_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * [getBossMood 人气boss行数据]
     * @param $id
     * @Time: 2025/1/15   14:14
     */
    public static function getBossMood($id){
        $key = tt_create_rkey(['boss_mood', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * [getBossMoodScoreList 人气boss积分列表]
     * @return array|mixed
     * @throws Exception
     * @Time: 2025/1/15   16:54
     */
    public static function getBossMoodScoreList(){
        $key = tt_create_rkey(['boss_mood_score_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 三分大赛
     * @param $activityId
     * @return array|mixed
     * @throws Exception
     */
    public static function getThreePointDetail($activityId) {
        $key = tt_create_rkey(array('activity_three_point_detail_list', $activityId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * 灌篮大赛球员列表
     */
    public static function getDunkMemberList(){
        $key = tt_create_rkey(array('dunk_member_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 灌篮大赛单个球员信息
     * @param $id
     * @return array|mixed
     */
    public static function getDunkMemberById($id){
        $key = tt_create_rkey(array('dunk_member_info', $id));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$id]);
    }

    /**
     * 灌篮大赛动作集合
     * @param $id
     * @return array|mixed
     */
    public static function getDunkDifficultMoveList($difficultyType){
        $key = tt_create_rkey(array('dunk_difficult_move_list' , $difficultyType));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$difficultyType]);
    }

    /**
     * 灌篮动作详情
     * @param $moveId
     * @return array|mixed
     */
    public static function getDunkMemberMoveInfo($moveId){
        $key = tt_create_rkey(array('dunk_move_info' , $moveId));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$moveId]);
    }

    /**
     * 使用该球员达成成就
     * @param $moveId
     * @return array|mixed
     */
    public static function getDunkMemberAchieveList($memberId){
        $key = tt_create_rkey(array('dunk_achievement_member_list' , $memberId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$memberId]);
    }

    /**
     * 两轮得分大于某分数
     * @param $moveId
     * @return array|mixed
     */
    public static function getDunkFullScoreAchieveList(){
        $key = tt_create_rkey(array('dunk_achievement_full_score_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 成就总列表
     * @param $moveId
     * @return array|mixed
     */
    public static function getDunkAchieveList(){
        $key = tt_create_rkey(array('dunk_achievement_all_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 单个成就信息
     * @param $id
     * @return array|mixed
     */
    public static function getDunkAchivevById($id){
        $key = tt_create_rkey(array('dunk_achievement_info' , $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 扣篮大赛掉落
     * @param $luckyId
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityDunkExtraRewardList($luckyId){
        $key = tt_create_rkey(array('dunk_lucky_reward_list', $luckyId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$luckyId]);
    }
    /**
     * @desc 获取基金合集列表
     * @param $activityId
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityFundUnionList($activityId, $type){
        $key = tt_create_rkey(array('activity_fund_union_list', $activityId, $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($activityId, $type));
    }

    /**
     * @desc 根据活动id获取基金合集类型
     * @param $activityId
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityFundUnionTypeByActivityId($activityId){
        $key = tt_create_rkey(['activity_fund_union_type_by_activity_id', $activityId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /**
     * @desc 根据类型获取基金合集活动id
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityFundUnionActivityIdByType($type){
        $key = tt_create_rkey(['activity_fund_union_type', $type]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$type]);
    }

    /**
     * @desc 获取基金合集信息
     * @param $fundUnionId
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityFundUnionInfo($fundUnionId){
        $key = tt_create_rkey(['activity_fund_union', $fundUnionId]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$fundUnionId]);
    }

    /**
     * @desc 获取基金合集详细列表
     * @param $fundUnionId
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityFundUnionDetailList($fundUnionId){
        $key = tt_create_rkey(array('activity_fund_union_detail_list', $fundUnionId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($fundUnionId));
    }

    /**
     * @desc 获取基金合集详细信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getActivityFundUnionDetailInfo($id){
        $key = tt_create_rkey(['activity_fund_union_detail', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc 获取球员特训区域列表
     * @return mixed
     */
    public static function getCardTrainingAreaList() {
        $key = tt_create_rkey(array('card_training_area_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array());
    }

    /**
     * @desc 获取球员特训区域信息
     * @param $id
     * @return mixed
     */
    public static function getCardTrainingAreaInfo($id){
        $key = tt_create_rkey(array('card_training_area', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }


    /**
     * @desc 获取球员特训属性值列表
     * @return mixed
     */
    public static function getCardTrainingAttrValueList() {
        $key = tt_create_rkey(array('card_training_attr_value_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array());
    }

    /**
     * @desc 获取球员特训属性值信息
     * @param $id
     * @return mixed
     */
    public static function getCardTrainingAttrValueInfo($id){
        $key = tt_create_rkey(array('card_training_attr_value', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }

    /**
     * @desc 卡牌球员特训提升消耗信息
     * @param $lockNum       int 锁住属性数
     * @return int
     */
    public static function getCardTrainingCostInfo(int $lockNum) {
        $key = tt_create_rkey(array('card_training_cost', $lockNum));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($lockNum));
    }

    /**
     * @desc 获取红包寄语列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getRedPacketMessageList() {
        $key = tt_create_rkey(array('red_packet_message'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * @desc 获取红包信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getRedPacketMessageInfo($id) {
        $key = tt_create_rkey(array('red_packet_message', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }

    /**
     * @desc    获取发红包奖励列表
     * @return  mixed
     */
    public static function getRedPacketSendRewardList() {
        $key = tt_create_rkey(array('red_packet_send_reward_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * @desc 获取发红包奖励信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getRedPacketSendRewardInfo($id) {
        $key = tt_create_rkey(array('red_packet_send_reward', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }

    /**
     * @desc 获取许愿宝箱奖励分类子列表
     * @param $id
     * @return mixed
     */
    public static function getWishChestRewardCategoryChildList($activityId, $pid) {
        $key = tt_create_rkey(array('activity_wish_chest_reward_category_child_list', $activityId, $pid));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($activityId, $pid));
    }

    /**
     * @desc 获取许愿宝箱奖励顶级分类列表
     * @param $type
     * @return mixed
     */
    public static function getWishChestRewardCategoryParentList($activityId, $type) {
        $key = tt_create_rkey(array('activity_wish_chest_reward_category_parent_list', $activityId, $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($activityId, $type));
    }

    /**
     * @desc 获取许愿宝箱奖励列表
     * @param $categoryId
     * @return mixed
     */
    public static function getWishChestRewardListByCategoryId($activityId, $categoryId) {
        $key = tt_create_rkey(array('activity_wish_chest_reward_list', $activityId, $categoryId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($activityId, $categoryId));
    }

    /**
     * @desc 获取许愿宝箱奖励信息
     * @param $id  int id
     * @return int
     */
    public static function getWishChestRewardInfo($id) {
        $key = tt_create_rkey(array('activity_wish_chest_reward_info', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }

    /**
     * @desc 获得球星生涯id列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getStarCareerMemberList() {
        $key = tt_create_rkey(array('star_career_member_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * @desc 获得球星生涯
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getStarCareerMember($id) {
        $key = tt_create_rkey(array('star_career_member', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }

    /**
     * @desc 获得球星生涯阶段达成条件
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getStarCareerMemberStageMissionByMemberStageId($id) {
        $key = tt_create_rkey(array('star_career_member_stage_mission_list', $id));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($id));
    }

    /**
     * @desc 根据球员ID和阶段等级获得球星生涯阶段信息
     * @param $cardMemberId int 球员ID
     * @param $stageLevel   int 球员阶段
     * @return array|mixed
     * @throws Exception
     */
    public static function getStarCareerMemberStageInfoByLevel($cardMemberId, $stageLevel) {
        $key = tt_create_rkey(array('star_career_member_stage', $cardMemberId, $stageLevel));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($cardMemberId, $stageLevel));
    }

    /**
     * 获取球星生涯各阶段默认球队ID
     * @param $level
     * @return int
     */
    public static function getStarCareerDefaultTeamIdByLevel($level) {
        $key = tt_create_rkey(array('star_career_team_default_id', $level));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, false, [$level]);
    }

    /**
     * 球星生涯球队详情
     * @param $id
     * @return int
     */
    public static function getStarCareerTeamInfo($id) {
        $key = tt_create_rkey(array('star_career_team', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }

    /*
     * 心想事成奖励列表
     */
    public static function getArmBanditRewardList($activityId){
        $key = tt_create_rkey(['activity_arm_bandit_reward_list', $activityId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /*
     * 心想事成奖励行数据
     */
    public static function getArmBanditReward($id){
        $key = tt_create_rkey(['activity_arm_bandit_reward', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /*
     * 心想事成权重列表
     */
    public static function getArmBanditWeightList($times, $sameType) {
        $key = tt_create_rkey(['activity_arm_bandit_weight_list', $times, $sameType]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$times, $sameType]);
    }

    /*
     * 心想事成权重行数据
     */
    public static function getArmBanditWeight($id) {
        $key = tt_create_rkey(['activity_arm_bandit_weight', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /*
     * 球星对对碰类型奖励列表
     */
    public static function getStarMatchTypeRewardList($activityId){
        $key = tt_create_rkey(['activity_star_match_type_reward_list', $activityId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /*
     * 球星对对碰类型奖励行数据
     */
    public static function getStarMatchTypeRewardRow($activityId, $type){
        $key = tt_create_rkey(['activity_star_match_type_reward', $activityId, $type]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$activityId, $type]);
    }

    /*
     * 获取球星对对碰卡池列表
     */
    public static function getStarMatchPondList($activityId){
        $key = tt_create_rkey(['activity_star_match_pond_list', $activityId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /*
     * 获取球星对对碰卡池行数据
     */
    public static function getStarMatchPondRow($id){
        $key = tt_create_rkey(['activity_star_match_pond', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc 血战到底关卡星级信息
     * @param $barrierNo int 关卡号
     * @param $starNum   int 星级
     * @return int
     * @throws Exception
     */
    public static function getBattleBarrierStarInfo($barrierNo, $starNum) {
        $key = tt_create_rkey(array('battle_barrier_star', $barrierNo, $starNum));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($barrierNo, $starNum));
    }

    /**
     * @desc 血战到底关卡最大星数
     * @param $barrierNo int 关卡号
     * @return int
     * @throws Exception
     */
    public static function getBattleBarrierMaxStar($barrierNo) {
        $key = tt_create_rkey(array('battle_barrier_max_star', $barrierNo));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, false, [$barrierNo]);
    }

    /**
     * @desc 血战到底关卡星级列表
     * @param $barrierNo int 关卡号
     * @return array|mixed
     * @throws Exception
     */
    public static function getBattleBarrierStarList($barrierNo) {
        $key = tt_create_rkey(array('battle_barrier_star_list', $barrierNo));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($barrierNo));
    }

    /**
     * @desc 血战到底关卡星数奖励列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getBattleStarRewardList() {
        $key = tt_create_rkey(array('battle_star_reward_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array());
    }

    /**
     * @desc 血战到底关卡星数奖励信息
     * @param $id int id
     * @return int
     * @throws Exception
     */
    public static function getBattleStarRewardInfo($id) {
        $key = tt_create_rkey(array('battle_star_reward', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }

    /**
     * @desc 获取血战到底通行证奖励列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getBattlePassportRewardList(){
        $key = tt_create_rkey(array('battle_passport_reward_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, []);
    }

    /**
     * @desc 获取血战到底通行证奖励信息
     * @param $id
     * @return mixed
     * @throws Exception
     */
    public static function getBattlePassportRewardInfo($id){
        $key = tt_create_rkey(array('battle_passport_reward_info', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }

    /*
     * 获取巅峰竞技场类型列表
     */
    public static function getPinnacleSportsTypeList(){
        $key = tt_create_rkey(['pinnacle_sports_type']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /*
     * 获取巅峰竞技场类型行数据
     */
    public static function getPinnacleSportsTypeInfo($id){
        $key = tt_create_rkey(['pinnacle_sports_type_info', $id]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$id]);
    }

    /*
     * 获取巅峰竞技场NPC列表
     */
    public static function getPinnacleSportsNpcList($typeId, $rank){
        $key = tt_create_rkey(['pinnacle_sports_npc_list', $typeId, $rank]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$typeId, $rank]);
    }

    /*
     * 获取巅峰竞技场NPC行数据
     */
    public static function getPinnacleSportsNpcInfo($id){
        $key = tt_create_rkey(['pinnacle_sports_npc_info', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 巅峰竞技场任务奖励列表
     * @param int $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getPinnacleTaskRewardList($typeId, $type){
        $key = tt_create_rkey(array("pinnacle_task_reward_list", $typeId, $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($typeId, $type));
    }

    /*
     * 巅峰竞技场任务奖励
     */
    public static function getPinnacleTaskRewardRow($id){
        $key = tt_create_rkey(array("pinnacle_task_reward_row", $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }

    /*
     * 功能通行证类型列表
     */
    public static function getPassportCommonTypeList(){
        $key = tt_create_rkey(['passport_common_type_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, []);
    }

    /*
     * 功能通行证类型行数据
     */
    public static function getPassportCommonTypeInfo($type){
        $key = tt_create_rkey(['passport_common_type', $type]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$type]);
    }

    /**
     * @desc 获取血战到底通行证奖励列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getPassportCommonList($type){
        $key = tt_create_rkey(array('passport_common_list', $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$type]);
    }

    /**
     * @desc 获取血战到底通行证奖励信息
     * @param $id
     * @return mixed
     * @throws Exception
     */
    public static function getPassportCommonInfo($id){
        $key = tt_create_rkey(array('passport_common_info', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }

    /**
     * @desc 教练名人堂回收配置列表
     * @param $quality
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getCoachFamousRecycleListByQuality($quality, $type = 1) {
        $key = tt_create_rkey(array('coach_famous_recycle_list', $quality, $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($quality, $type));
    }


    /**
     * @desc 获得教练抽奖id列表
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getCoachLotteryList($type) {
        $key = tt_create_rkey(array('coach_lottery_list' , $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$type]);
    }

    /**
     * @desc 获得教练抽奖id列表
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getCoachLotteryInfo($id) {
        $key = tt_create_rkey(array('coach_lottery_info' , $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, $id);
    }

    /**
     * @desc 获得教练抽奖明细
     * @param $lotteryId
     * @return array|mixed
     * @throws Exception
     */
    public static function getCoachLotteryDetailList($lotteryId) {
        $key = tt_create_rkey(array('coach_lottery_detail_list' , $lotteryId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($lotteryId));
    }


    /**
     * @desc 获取徽章卡包信息
     * @param $id
     * @param array $cacheCard
     * @param array $cacheQuality
     * @return array|mixed
     * @throws Exception
     */
    public static function getCoachBadgeShop($id, $cacheCard = array(), $cacheQuality = array()) {
        $key = tt_create_rkey(array("coach_badge_shop", $id));
        $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($id, $cacheCard, $cacheQuality));
        return $result;
    }


    /**
     * @desc 获取卡包详情列表
     * @param $coachShopId 徽章卡包id
     * @return array|mixed
     * @throws Exception
     */
    public static function getCoachBadgeShopDetailList($coachShopId) {
        $key = tt_create_rkey(array("coach_badge_shop_detail", $coachShopId));
        $return = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($coachShopId));
        return $return;
    }

    /**
     * @desc 获取徽章卡包列表
     * 注意活动要判断时段
     * @param int $shopType 商城类型
     * @return array|mixed
     * @throws Exception
     */
    public static function getCoachBadgeShopList($serverId, $shopType = 0 ) {
        $key = tt_create_rkey(array("coach_badge_shop_list", $serverId, $shopType));
        $return = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($serverId, $shopType));
        return $return;
    }

    /**
     * @desc 获取活动徽章卡包列表(注意活动要判断时段)
     * @param int $activityId 活动id
     * @return array
     * @throws Exception
     */
    public static function getCoachActivityBadgeShopList($serverId, $activityId){
        $key = tt_create_rkey(array("coach_badge_shop_activity_list", $serverId, $activityId));
        $return = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($serverId, $activityId));
        return $return;
    }

    public static function getCoachBadgeQualityMap() {
        $key = tt_create_rkey(array("coach_Badge_quality_map"));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array());
    }

    /**
     * 徽章信息
     * @param $badgeId
     * @return array|mixed
     * @throws Exception
     */
    public static function getCoachBadgeInfo($badgeId) {
        $key = tt_create_rkey(array("coach_Badge_info", $badgeId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($badgeId));
    }

    public static function getCoachBadgeQualityInfo($qualityId) {
        $key = tt_create_rkey(array("coach_Badge_quality_info", $qualityId));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($qualityId));
    }

    public static function getCoachBadgeLevelInfo($qualityId, $position, $level) {
        $key = tt_create_rkey(array("coach_Badge_quality_info", $qualityId, $position, $level));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($qualityId, $position, $level));
    }

    public static function getBadgeAdditionalBuffById($id) {
        $key = tt_create_rkey(array("coach_Badge_additional_buff_info_buy_id", $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }

    /**
     * 副属性buff
     * @param $qualityId
     * @param $level
     * @param $type
     *
     * @return mixed
     */
    public static function getBadgeAdditionalBuff($qualityId, $level, $type)
    {
        $key = tt_create_rkey(array("coach_Badge_additional_buff_info", $qualityId, $level, $type));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($qualityId, $level, $type));
    }

    /**
     * 副属性类型随机权重
     * @return array
     */
    public static function getBadgeAdditionalBuffWeight()
    {
        $key = tt_create_rkey(array("coach_Badge_additional_buff_weight_list"));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array());
    }

    /**
     * 获取套装属性加成
     * @param $id
     *
     * @return array
     */
    public static function getBadgeSuitBuffList($suitId)
    {
        $key = tt_create_rkey(array("coach_Badge_suit_buff_list", $suitId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($suitId));
    }

    /**
     * 获取基础套装列表
     * @return array
     */
    public static function getBadgeBaseSuitList() {
        $key = tt_create_rkey(array("coach_badge_suit_list"));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array());
    }

    /**
     * 根据type|quality获取徽章
     * @param $type
     * @param $qualityId
     * @return array|bool|int|string
     */
    public static function getBadgeBySuitQualityList($suitId, $qualityId) {
        $key = tt_create_rkey(['coach_badge_suit_quality_list', $suitId, $qualityId]);
        return self::getResult($key, __FUNCTION__,self::STRING_TYPE, true, [$suitId, $qualityId]);
    }

    /**
     * 获取徽章合成信息
     * @param $badgeId
     * @return void
     */
    public static function getBadgeCompositeInfo($badgeId) {
        $key = tt_create_rkey(['coach_badge_composite_info', $badgeId]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$badgeId]);
    }

    /**
     * 合成徽章的所需徽章列表
     * @param $badgeId
     * @return array|mixed|null
     */
    public static function getCompositeNeedBadgeList($badgeId) {
        $key = tt_create_rkey(['coach_badge_composite_need_list', $badgeId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$badgeId]);
    }

    /*
     * 获取推广场景列表
     */
    public static function getAdSceneList($type){
        $key = tt_create_rkey(['ad_scene_list', $type]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$type]);
    }
    /*
     * 获取广告列表
     */
    public static function getAdRowByType($type, $subType){
        $key = tt_create_rkey(['ad_info', $type, $subType]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$type, $subType]);
    }

    /*
     * 获取广告行数据
     */
    public static function getAdRow($adId){
        $key = tt_create_rkey(['ad_row', $adId]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, $adId);
    }

    /*
     * 新版活动扭蛋
     */
    public static function getActivityNewGachaponList($activityId){
        $key = tt_create_rkey(['activity_new_gachapon_list', $activityId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /*
     * 新版扭蛋行数据
     */
    public static function getActivityNewGachaponRow($gachaponId){
        $key = tt_create_rkey(['activity_new_gachapon_row', $gachaponId]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$gachaponId]);
    }

    /*
     * 新版扭蛋奖励列表
     */
    public static function getActivityNewGachaponRewardList($gachaponId){
        $key = tt_create_rkey(['activity_new_gachapon_reward_list', $gachaponId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$gachaponId]);
    }

    public static function getActivityNewGachaponRewardRow($id){
        $key = tt_create_rkey(['activity_new_gachapon_reward_row', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }


    /*
     * 获取特性卡的特性
     */
    public static function getCardFeatureRow($id){
        $key = tt_create_rkey(['card_feature', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /*
     * 获取特性卡的比赛buff效果
     */
    public static function getCardFeatureMatchBuffRow($matchBuff, $level){
        $key = tt_create_rkey(['card_feature_match_buff', $matchBuff, $level]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$matchBuff, $level]);
    }

    /*
     * 获取特性卡的特性等级
     */
    public static function getCardFeatureLevelRow($quality, $level){
        $key = tt_create_rkey(['card_feature_level', $quality, $level]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$quality, $level]);
    }

    /*
     * 获取特性卡的特性最大等级
     */
    public static function getCardFeatureLevelMaxRow($quality){
        $key = tt_create_rkey(['card_feature_level_max', $quality]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$quality]);
    }

    /*
     * 获取特性卡的默认属性
     */
    public static function getCardFeatureAttrRow($id){
        $key = tt_create_rkey(['card_feature_attr', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /*
     * 获取特性卡属性列表
     */
    public static function getCardFeatureAttrList($quality){
        $key = tt_create_rkey(['card_feature_attr_list', $quality]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$quality]);
    }

    /*
     * 获取特性的品质
     */
    public static function getCardFeatureQualityRow($id){
        $key = tt_create_rkey(['card_feature_quality', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }


    /*
     * 获取特性卡属性星级信息
     */
    public static function getCardFeatureQualityStageLevelRow($quality, $level){
        $key = tt_create_rkey(['card_feature_quality_stage_level', $quality, $level]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$quality, $level]);
    }

    /*
     * 获取特性卡满级属性
     */
    public static function getCardFeatureQualityStageMaxRow($quality){
        $key = tt_create_rkey(['card_feature_quality_stage_level_max', $quality]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$quality]);
    }

    /**
     * 获取达人冲刺活动任务列表（以任务ID为key）
     * @param $activityId
     * @return array
     */
    public static function getActivitySprint($activityId){
        $key = tt_create_rkey(['activity_sprint', $activityId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$activityId]);
    }

    /*
     * 获取活动开放条件
     */
    public static function getActivityFunctionsRow($activityType){
        $key = tt_create_rkey(['activity_functions', $activityType]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$activityType]);
    }

    /*
     * 获取卡牌专精信息
     */
    public static function getCardMasteryRow($quality, $attr, $level){
        $key = tt_create_rkey(['card_mastery', $quality, $attr, $level]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$quality, $attr, $level]);
    }

    /*
     * 获取卡牌特训：吃评分卡
     */
    public static function getCardNewTraingRow($quality, $level){
        $key = tt_create_rkey(['card_new_traing', $quality, $level]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$quality, $level]);
    }

    /*
     * 获取卡牌特训：吃评分卡 最大等级
     */
    public static function getCardNewTrainMaxRow($quality){
        $key = tt_create_rkey(['card_new_traing_max', $quality]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$quality]);
    }


    /**
     * [getTeamTrainSecretStageList 球队密训阶段列表]
     * @Time: 2025/3/4   16:17
     */
    public static function getTeamTrainSecretStageList(){
        $key = tt_create_rkey(['team_train_secret_stage_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * [getTeamTrainSecretStage 球队密训阶段列]
     * @param $id
     * @return array|mixed
     * @Time: 2025/3/4   16:22
     */
    public static function getTeamTrainSecretStage($id){
        $key = tt_create_rkey(['team_train_secret_stage', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * [getTeamTrainSecretEventList 球队密训事件列表]
     * @param $stageId
     * @return array|mixed
     * @throws Exception
     * @Time: 2025/3/4   16:23
     */
    public static function getTeamTrainSecretEventList($stageId){
        $key = tt_create_rkey(['team_train_secret_event_list', $stageId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$stageId]);
    }

    /***
     * [getTeamTrainSecretEvent 球队密训事件行]
     * @param $id
     * @return array|mixed
     * @throws Exception
     * @Time: 2025/3/4   16:24
     */
    public static function getTeamTrainSecretEvent($id){
        $key = tt_create_rkey(['team_train_secret_event', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /***
     * [getTeamTrainSecretEventChildList 球队密训事件子事件列表]
     * @param $eventType
     * @return array|mixed
     * @throws Exception
     * @Time: 2025/3/4   16:24
     */
    public static function getTeamTrainSecretEventChildList($eventType, $stageId){
        $key = tt_create_rkey(['team_train_secret_event_child_list', $eventType, $stageId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$eventType, $stageId]);
    }

    /**
     * [getTeamTrainSecretEventChildListByStageId 球队密训事件子事件列表]
     * @param $stageId
     * @return array|mixed
     * @throws Exception
     * @Time: 2025/3/8   11:07
     */
    public static function getTeamTrainSecretEventChildListByStageId($stageId){
        $key = tt_create_rkey(['team_train_secret_event_child_stage_list', $stageId]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$stageId]);
    }

    /**
     * Summary of getTeamTrainSecretEventChild 球队密训事件子事件行
     * @param mixed $id
     * @return array|mixed
     */
    public static function getTeamTrainSecretEventChild($id){
        $key = tt_create_rkey(['team_train_secret_event_child', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * [getBossPersonalList 个人boss列表]
     * @Time: 2025/1/13   14:55
     */
    public static function getBossPersonalList($type){
        $key = tt_create_rkey(['boss_personal_list', $type]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$type]);
    }

    /**
     * [getBossPersonalRow 获取个人boss信息]
     * @param $id
     * @return array|mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2025/1/13   17:35
     */
    public static function getBossPersonalRow($id){
        $key = tt_create_rkey(['boss_personal', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }


    // ==================== 新版征程 Journey Start ====================

    /**
     * 获取征程主配置
     * @return array|mixed
     * @throws Exception
     */
        public static function getJourneyParam()
    {
        return self::getParam(Constant_Param::SOLID_PARAMETER_JOURNEY, true);
    }

    /**
     * 获取章节列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getJourneyChapterList()
    {
        $key = tt_create_rkey(array('journey_chapter_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 获取指定章节信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getJourneyChapterInfo($id)
    {
        $key = tt_create_rkey(array('journey_chapter', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }

    /**
     * 获取指定章节下关卡列表
     * @param $chapterId
     * @return array|mixed
     * @throws Exception
     */
    public static function getJourneyLevelList($chapterId)
    {
        $key = tt_create_rkey(array('journey_level_list', $chapterId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($chapterId));
    }

    /**
     * 获取指定关卡信息
     * @param $levelId
     * @return array|mixed
     * @throws Exception
     */
    public static function getJourneyLevelInfo($levelId)
    {
        $key = tt_create_rkey(array('journey_level_info', $levelId));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($levelId));
    }




}