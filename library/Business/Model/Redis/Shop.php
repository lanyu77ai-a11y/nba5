<?php
//商城
class Model_Redis_Shop extends Model_Redis_Base {

    const TYPE_SHOP_LIST = 'type_shop_list';//商城单类型商品列表
    const TYPE_SHOP_DISCOUNT_LIST = 'type_shop_discount_list';//商城单类型商品折扣列表
    const TYPE_SHOP_LUCKY = 'type_shop_lucky';//商城单类型商品系统刷新手气值


    const TYPE_SHOP_PLAYER_LIST = "type_shop_player_list"; // 商城玩家刷新商品列表
    const TYPE_SHOP_PLAYER_DISCOUNT = "type_shop_player_discount"; // 商城玩家刷新折扣列表
    const TYPE_SHOP_PLAYER_FRESH_COUNT = "type_shop_player_fresh_count"; // 商城玩家刷新商城次数
    const TYPE_SHOP_PLAYER_BUY = "type_shop_player_buy"; // 商城商品玩家限购数量
    const TYPE_SHOP_BUY = "type_shop_buy"; // 商城单类型商品全服限购数量
    const TYPE_SHOP_PLAYER_DEL  = "type_shop_player_del"; // 商城商品玩家刷新商品id列表(用于删除)
    const TYPE_SHOP_PLAYER_DAY_BUY = "type_shop_player_day_buy"; // 商城商品玩家单日限购数量
    const TYPE_SHOP_PLAYER_WEEK_BUY = "type_shop_player_week_buy"; // 商城商品玩家单周限购数量


    const LIMIT_DROP_BASE_SHOP_PLAYER_BINGO_BUY = "limit_drop_base_shop_player_bingo_buy"; // 限量宝箱玩家购买计数
    const LIMIT_DROP_BASE_SHOP_PLAYER_RARE_BUY =  "limit_drop_base_shop_player_rare_buy"; // 限量宝箱玩家稀有获得

    const PLAYER_SHOP_TABLE = "player_shop";

    const GLOBAL_SHOP_DATA_KEY = "global_shop_data"; // 商城全局配置数据
    const PLAYER_SUPPER_FAMOUS_KEY = "player_supper_famous"; // 玩家名人堂抽包表

    const COACH_GLOBAL_SHOP_DATA_KEY = "coach_global_shop_data"; // 教练商城全局配置数据
    const PLAYER_COACH_SUPPER_FAMOUS_KEY = "player_coach_supper_famous"; // 玩家教练名人堂抽包表

    /**
     * 获得商城单类型商品列表
     * @return array|mixed
     */
    public function getShopListByType($type) {
        $key = tt_create_rkey(array(self::TYPE_SHOP_LIST, $type));
        $result = $this->redis->get($key, true);
        if (empty($result)) {
            $result = array();
        }
        return $result;
    }

    /**
     * 设置商城单类型商品列表
     * @param $list
     */
    public function setTypeShopList($list, $type) {
        $key = tt_create_rkey(array(self::TYPE_SHOP_LIST, $type));
        $this->redis->set($key, $list, true);
    }

    /**
     * 商城是否存在
     * @return bool
     */
    public function noneTypeShopData($type) {
        $key = tt_create_rkey(array(self::TYPE_SHOP_LIST, $type));
        return !$this->redis->exists($key);
    }

    /**
     * 获得商城的手气值
     * @return int
     */
    public function getTypeShopLucky($type) {
        $key = tt_create_rkey(array(self::TYPE_SHOP_LUCKY, $type));
        return (int)$this->redis->get($key);
    }

    /**
     * 设置商城的手气值
     * @param $lucky
     */
    public function setTypeShopLucky($lucky, $type) {
        $key = tt_create_rkey(array(self::TYPE_SHOP_LUCKY, $type));
        $this->redis->set($key, $lucky);
    }

    /**
     * 获得商城折扣列表
     * @return array|mixed
     */
    public function getTypeShopDiscount($type) {
        $key = tt_create_rkey(array(self::TYPE_SHOP_DISCOUNT_LIST, $type));
        $result = $this->redis->get($key, true);
        if (empty($result)) {
            $result = array();
        }
        return $result;
    }

    /**
     * 设置商城折扣列表
     * @param $list
     */
    public function setTypeShopDiscount($list, $type) {
        if (!empty($list)){
            $key = tt_create_rkey(array(self::TYPE_SHOP_DISCOUNT_LIST, $type));
            $this->redis->set($key, $list, true);
        }
    }

    /**
     * 删除商城全局购买数量
     */
    public function delTypeShopBuy($type, $serverId) {
        $key = tt_create_rkey(array(self::TYPE_SHOP_BUY, $serverId, $type));
        $this->redis->unlink($key);
    }

    /**
     * 获得商城全局购买数量
     * @param $shopId
     * @return int
     */
    public function getTypeShopBuy($shopId, $type, $serverId) {
        $key = tt_create_rkey(array(self::TYPE_SHOP_BUY, $serverId ,$type));
        return (int)$this->redis->hGet($key, $shopId);
    }


    /**
     * 设置商城全局购买数量
     * @param $shopId
     * @param $count
     */
    public function incrTypeShopBuy($shopId, $type,  $count, $serverId) {
        $key = tt_create_rkey(array(self::TYPE_SHOP_BUY, $serverId, $type));
        $this->redis->hIncrBy($key, $shopId, $count);
    }

    /**
     * 删除所有玩家折扣
     */
    public function delTypeShopPlayerDiscount($type) {
        $key = tt_create_rkey(array(self::TYPE_SHOP_PLAYER_DISCOUNT, $type));
        $this->redis->unlink($key);
    }

    /**
     * 获得商城玩家折扣列表
     * @return array|mixed
     */
    public function getTypeShopPlayerDiscount($playerId, $type) {
        $key = tt_create_rkey(array(self::TYPE_SHOP_PLAYER_DISCOUNT, $type));
        $result = $this->redis->hGet($key, $playerId, true);
        if (empty($result)) {
            $result = array();
        }
        return $result;
    }

    /**
     * 设置商城玩家折扣列表
     * @param $list
     */
    public function setTypeShopPlayerDiscount($playerId, $list, $type) {
        if (!empty($list)){
            $key = tt_create_rkey(array(self::TYPE_SHOP_PLAYER_DISCOUNT, $type));
            $this->redis->hSet($key, $playerId, $list, true);
        }
    }

    /**
     * 获得商城玩家刷新商城列表
     * @return array|mixed
     */
    public function getTypeShopPlayerList($playerId, $type) {
        $key = tt_create_rkey(array(self::TYPE_SHOP_PLAYER_LIST, $type));
        $result = $this->redis->hGet($key, $playerId, true);
        if (empty($result)) {
            $result = array();
        }
        return $result;
    }

    /**
     * 设置商城玩家刷新商城列表
     * @param $list
     */
    public function setTypeShopPlayerList($playerId, $list, $type) {
        if (empty($list)) {
            $list = array();
        }
        $key = tt_create_rkey(array(self::TYPE_SHOP_PLAYER_LIST, $type));
        $this->redis->hSet($key, $playerId, $list, true);
    }

    /**
     * 删除所有玩家手动刷新商城列表
     */
    public function delTypeShopPlayerList($type ) {
        $key = tt_create_rkey(array(self::TYPE_SHOP_PLAYER_LIST, $type));
        $this->redis->unlink($key);
    }

    /**
     * 获得商城玩家刷新商城id(用于清理玩家限购计数)
     * @return array
     */
    public function getTypeShopPlayerDel($type) {
        $result = array();
        $key = tt_create_rkey(array(self::TYPE_SHOP_PLAYER_DEL, $type));
        $str = $this->redis->get($key);
        if (!empty($str)) {
            $result = json_decode($str, true);
        }
        return $result;
    }

    /**
     * 记录商城玩家刷新商城id(用于清理玩家限购计数)
     * @param $list
     * @return array|mixed
     */
    public function setTypeShopPlayerDel($list, $type) {
        $key = tt_create_rkey(array(self::TYPE_SHOP_PLAYER_DEL, $type));
        $this->redis->set($key, json_encode($list));
    }

    /**
     * 删除商城玩家刷新商城id
     */
    public function delTypeShopPlayerDel($type) {
        $key = tt_create_rkey(array(self::TYPE_SHOP_PLAYER_DEL, $type));
        $this->redis->unlink($key);
    }

    /**
     * 获得商城玩家购买数量
     * @param $shopId
     * @return int
     */
    public function getTypeShopPlayerBuy($playerId, $shopId) {
        $key = tt_create_rkey(array(self::TYPE_SHOP_PLAYER_BUY, $shopId));
        return (int)$this->redis->hGet($key, $playerId);
    }

    /**
     * 设置商城玩家购买数量
     * @param $shopId
     * @param $count
     */
    public function incrTypeShopPlayerBuy($playerId, $shopId, $count, $expireSeconds) {
        $key = tt_create_rkey(array(self::TYPE_SHOP_PLAYER_BUY, $shopId));
        $this->redis->hIncrBy($key, $playerId, $count);
        if($expireSeconds > 0){
            $this->redis->expire($key, $expireSeconds);
        }
    }

    /**
     * 获取商品购买玩家及其购买数量
     * @param $shopId
     * @return array|bool|int|string
     */
    public function getShopPlayerBuy($shopId) {
        $key = tt_create_rkey(array(self::TYPE_SHOP_PLAYER_BUY, $shopId));
        $result = $this->redis->hGetAll($key);
        return $result;
    }

    /**
     * 删除商城指定玩家限购商品购买数量
     * @param $shopId
     */
    public function hDelTypeShopPlayerBuy($playerId, $shopId) {
        $key = tt_create_rkey(array(self::TYPE_SHOP_PLAYER_BUY, $shopId));
        $this->redis->hDel($key, $playerId);
    }

    /**
     * 删除商城所有玩家限购商品购买数量
     * @param $shopId
     */
    public function delTypeShopPlayerBuy($shopId) {
        $key = tt_create_rkey(array(self::TYPE_SHOP_PLAYER_BUY, $shopId));
        $this->redis->unlink($key);
    }

    /**
     * 设置商城玩家单日购买数量
     * @param $shopId
     * @param $count
     */
    public function incrShopPlayerDayBuy($playerId, $shopId, $count, $today) {
        $key = tt_create_rkey(array(self::TYPE_SHOP_PLAYER_DAY_BUY, $shopId, $today));
        $this->redis->hIncrBy($key, $playerId, $count);
        $this->redis->expire($key, 86400 * 3);
    }

    /**
     * 获得商城玩家单日购买数量
     * @param $shopId
     * @return int
     */
    public function getShopPlayerDayBuy($playerId, $shopId) {
        $today = date("Ymd");
        $key = tt_create_rkey(array(self::TYPE_SHOP_PLAYER_DAY_BUY, $shopId, $today));
        return (int)$this->redis->hGet($key, $playerId);
    }

    /**
     * 设置商城玩家单周购买数量
     * @param $shopId
     * @param $count
     */
    public function incrShopPlayerWeekBuy($playerId, $shopId, $count, $period) {
        $key = tt_create_rkey(array(self::TYPE_SHOP_PLAYER_WEEK_BUY, $shopId, $period));
        $this->redis->hIncrBy($key, $playerId, $count);
        $this->redis->expire($key, 86400 * 10);
    }

    /**
     * 获得商城玩家单周购买数量
     * @param $shopId
     * @return int
     */
    public function getShopPlayerWeekBuy($playerId, $shopId) {
        $period = tt_monday_date_format();
        $key = tt_create_rkey(array(self::TYPE_SHOP_PLAYER_WEEK_BUY, $shopId, $period));
        return (int)$this->redis->hGet($key, $playerId);
    }

    /**
     * 获得商城玩家手动刷新次数
     * @return mixed
     */
    public function getTypeShopPlayerFreshCount($playerId, $type) {
        $key = tt_create_rkey(array(self::TYPE_SHOP_PLAYER_FRESH_COUNT, $type));
        return (int)$this->redis->hGet($key, $playerId);
    }

    /**
     * 增加商城玩家手动刷新次数
     * @param $count
     */
    public function incrTypeShopPlayerFreshCount($playerId, $count, $type) {
        $key = tt_create_rkey(array(self::TYPE_SHOP_PLAYER_FRESH_COUNT, $type));
        $this->redis->hIncrBy($key, $playerId, $count);
    }

    /**
     * 删除商城玩家手动刷新计数
     * @param $type
     * @return bool
     * @throws Exception
     */
    public function delTypeShopPlayerFreshCount($type, $config) {
        $result = false;
        $hour = (int)date("H");
        if ($config["refresh_player_fresh"] == $hour) {
            $key = tt_create_rkey(array(self::TYPE_SHOP_PLAYER_FRESH_COUNT, $type));
            $this->redis->delete($key);
            $result = true;
        }
        return $result;
    }

    /**
     * 设置玩家限量宝箱手气值
     * @param $shopId
     * @param $dropId
     * @param $count
     */
    public function setLimitDropBaseShopPlayerBuy($playerId, $shopId, $dropId, $count) {
        $key = tt_create_rkey(array(self::LIMIT_DROP_BASE_SHOP_PLAYER_BINGO_BUY, $playerId, $shopId));
        $this->redis->hSet($key, $dropId, $count);
    }

    /**
     * 获得玩家限量宝箱手气值
     * @param $shopId
     * @param $dropId
     * @return int
     */
    public function getLimitDropBaseShopPlayerBuy($playerId, $shopId, $dropId) {
        $key = tt_create_rkey(array(self::LIMIT_DROP_BASE_SHOP_PLAYER_BINGO_BUY , $playerId, $shopId));
        return (int)$this->redis->hGet($key, $dropId);
    }

    /**
     * 设置玩家已获限量宝箱购买次数
     * @param $shopId
     * @param $dropId
     * @param $dropBaseId
     */
    public function setLimitDropBaseShopPlayerRareBuy($playerId, $shopId, $dropId, $dropBaseId) {
        $key = tt_create_rkey(array(self::LIMIT_DROP_BASE_SHOP_PLAYER_RARE_BUY, $playerId, $shopId, $dropId));
        $this->redis->sAdd($key, $dropBaseId);
    }

    /**
     * 获得玩家已获限量宝箱购买次数
     * @param $shopId
     * @param $dropId
     * @return array
     */
    public function getLimitDropBaseShopPlayerRareBuy($playerId, $shopId, $dropId) {
        $key = tt_create_rkey(array(self::LIMIT_DROP_BASE_SHOP_PLAYER_RARE_BUY, $playerId, $shopId, $dropId));
        return $this->redis->sMembers($key);
    }

    /**
     * 保存玩家商品购买信息
     * @param $playerId
     * @param $shopId
     * @param $data
     * @param $expireTime
     */
    public function savePlayerShop($playerId, $shopId, $limitType , $limitSubType, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_SHOP_TABLE, $playerId, $shopId, $limitType , $limitSubType));
        $this->redis->hMSet($key, $data);
        if($expireTime > 0){
            $this->redis->expireAt($key, $expireTime);
        }
    }

    /**
     * 玩家商城购买次数++
     * @param $playerId
     * @param $shopId
     * @param $addNum
     * @param $expireTime
     */
    public function addPlayerShopNum($playerId, $shopId, $addNum, $limitType , $limitSubType, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_SHOP_TABLE, $playerId, $shopId, $limitType, $limitSubType));
        $this->redis->hIncrBy($key, "buy_num", $addNum);
        if($expireTime > 0){
            $this->redis->expireAt($key, $expireTime);
        }
    }

    /**
     * 获得当前名宿殿堂
     * @return array|mixed
     */
    public function getCurrentSuper() {
        $key = tt_create_rkey(array(self::GLOBAL_SHOP_DATA_KEY));
        return (int)$this->redis->hget($key, "current_super");
    }

    /**
     * 设置名人堂商城巨星兑换
     * @param $id
     */
    public function setCurrentSuper($id) {
        $key = tt_create_rkey(array(self::GLOBAL_SHOP_DATA_KEY));
        $this->redis->hset($key, "current_super", $id);
    }

    /**
     * 获得当前名宿殿堂刷新时间
     * @return array|mixed
     */
    public function getCurrentSuperTime() {
        $key = tt_create_rkey(array(self::GLOBAL_SHOP_DATA_KEY));
        return (int)$this->redis->hget($key, "current_super_time");
    }

    /**
     * 设置当前名宿殿堂刷新时间
     * @param $time
     */
    public function setCurrentSuperTime($time) {
        $key = tt_create_rkey(array(self::GLOBAL_SHOP_DATA_KEY));
        $this->redis->hset($key, "current_super_time", $time);
    }

    /**
     * @desc    获取玩家名人堂抽包信息
     * @param   $playerId      int  玩家ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerSupperFamousInfo($playerId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_SUPPER_FAMOUS_KEY, $playerId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc  设置玩家名人堂抽包信息
     * @param $playerId
     * @param $data
     * @param $ttl
     * @return void
     */
    public function setPlayerSupperFamousInfo($playerId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_SUPPER_FAMOUS_KEY, $playerId));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc  重载玩家名人堂抽包信息
     * @param $playerId
     * @param $data
     * @param $ttl
     * @return void
     */
    public function reloadPlayerSupperFamousInfo($playerId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_SUPPER_FAMOUS_KEY, $playerId));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 获得教练当前名宿殿堂
     * @return array|mixed
     */
    public function getCoachCurrentSuper() {
        $key = tt_create_rkey(array(self::COACH_GLOBAL_SHOP_DATA_KEY));
        return (int)$this->redis->hget($key, "coach_current_super");
    }

    /**
     * @desc 设置教练名人堂商城巨星兑换
     * @param $id
     */
    public function setCoachCurrentSuper($id) {
        $key = tt_create_rkey(array(self::COACH_GLOBAL_SHOP_DATA_KEY));
        $this->redis->hset($key, "coach_current_super", $id);
    }

    /**
     * @desc 获得教练当前名宿殿堂刷新时间
     * @return array|mixed
     */
    public function getCoachCurrentSuperTime() {
        $key = tt_create_rkey(array(self::COACH_GLOBAL_SHOP_DATA_KEY));
        return (int)$this->redis->hget($key, "coach_current_super_time");
    }

    /**
     * @desc 设置当前名宿殿堂刷新时间
     * @param $time
     */
    public function setCoachCurrentSuperTime($time) {
        $key = tt_create_rkey(array(self::COACH_GLOBAL_SHOP_DATA_KEY));
        $this->redis->hset($key, "coach_current_super_time", $time);
    }

    /**
     * @desc    获取玩家教练名人堂抽包信息
     * @param   $playerId      int  玩家ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerCoachSupperFamousInfo($playerId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_COACH_SUPPER_FAMOUS_KEY, $playerId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc  设置玩家教练名人堂抽包信息
     * @param $playerId
     * @param $data
     * @param $ttl
     * @return void
     */
    public function setPlayerCoachSupperFamousInfo($playerId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_COACH_SUPPER_FAMOUS_KEY, $playerId));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc  重载玩家教练名人堂抽包信息
     * @param $playerId
     * @param $data
     * @param $ttl
     * @return void
     */
    public function reloadPlayerCoachSupperFamousInfo($playerId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_COACH_SUPPER_FAMOUS_KEY, $playerId));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }
}
