<?php
class Model_Redis_CardShop extends Model_Redis_Base {

    //玩家卡包表
    const PLAYER_CARD_SHOP_KEY                          = 'player_card_shop';
    //玩家卡包奖励列表key
    const PLAYER_CARD_SHOP_REWARD_LIST_KEY              = 'player_card_shop_reward_list';
    //卡包参与玩家数
    const CARD_SHOP_PLAYERS_KEY                         = 'card_shop_players';
    //卡包累计抽卡次数及累计消耗资源数
    const CARD_SHOP_STAT_KEY                            = 'card_shop_stat';
    //抽卡广播列表
    const CARD_SHOP_NOTICE_LIST_KEY                     = 'card_shop_notice_list';
    //卡包关联活动明细列表
    const CARD_SHOP_CONNECT_ACTIVITY_DETAIL_LIST_KEY    = 'card_shop_connect_activity_detail_list';
    //对应的活动id列表
    const CARD_SHOP_CONNECT_ACTIVITY_ID_LIST_KEY        = 'card_shop_connect_activity_id_list';
    //卡包已发奖励
    const CARD_SHOP_SEND_REWARD_KEY                     = 'card_shop_send_reward';


    /**
     * @desc  获取玩家许愿球员card_id
     * @param  int   $playerId
     * @param  int   $cardShopId
     * @return array|false  球员card_id数组，或false
     */
    public function getPlayerWishCardIds($playerId, $cardShopId) {
        $key = tt_create_rkey(array(self::PLAYER_CARD_SHOP_KEY, $playerId, $cardShopId));
        $val = $this->redis->hGet($key, 'wished_card_ids');
        if (empty($val)) return false;
        return explode(',', $val);
    }

    /**
     * @desc 获取玩家奖励卡包列表
     * @param $playerId
     * @return array|bool|string
     */
    public function getPlayerCardShopRewardList($playerId){
        $playerRewardListKey = tt_create_rkey(array(self::PLAYER_CARD_SHOP_REWARD_LIST_KEY, $playerId));
        return $this->redis->zRevRange($playerRewardListKey, 0, -1, true);
    }

    /**
     * @desc 添加玩家奖励卡包列表
     * @param $playerId         int         玩家id
     * @param $cardShopId       int         卡包id
     * @param $ttl              int         有效期
     */
    public function addPlayerCardShopRewardList($playerId, $cardShopId, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_CARD_SHOP_REWARD_LIST_KEY, $playerId));
        $this->redis->zAdd($key, $cardShopId, $cardShopId);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    获取玩家卡包信息
     * @param   $playerId      int  玩家ID
     * @param   $cardShopId    int  卡包ID
     * @param   $fields    array
     * @return  array|bool|int|string
     * @date    2022-9-20
     */
    public function getPlayerCardShopInfo($playerId, $cardShopId, $fields = array())
    {
        $key = tt_create_rkey(array(self::PLAYER_CARD_SHOP_KEY, $playerId, $cardShopId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家卡包信息
     * @param   $playerId      int      玩家ID
     * @param   $cardShopId    int      卡包ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerCardShopInfo($playerId, $cardShopId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_CARD_SHOP_KEY, $playerId, $cardShopId));

        if(isset($data['total_num'])) {
            if (!empty($data['total_num'])){
                $this->redis->hIncrBy($key, 'total_num', $data['total_num']);
            }
            unset($data['total_num']);
        }

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    设置玩家卡包信息
     * @param   $playerId      int      玩家ID
     * @param   $cardShopId    int      卡包ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function reloadPlayerCardShopInfo($playerId, $cardShopId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_CARD_SHOP_KEY, $playerId, $cardShopId));

        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    重置玩家卡包信息(新人7天第二天使用)
     * @param   $playerId      int      玩家ID
     * @param   $cardShopId    int      卡包ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function resetPlayerCardShopInfo($playerId, $cardShopId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_CARD_SHOP_KEY, $playerId, $cardShopId));

        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $ttl);
    }


    /**
     * @desc 增量设置玩家卡包数量
     * @param   $playerId      int      玩家ID
     * @param   $cardShopId    int      卡包ID
     * @param   $filedName     string   字段名
     * @param   $ttl           int      有效期
     * @param $count
     */
    public function incrPlayerCardShopInfo($playerId, $cardShopId, $filedName, $count, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_CARD_SHOP_KEY, $playerId, $cardShopId));
        $this->redis->hIncrBy($key, $filedName, $count);

        $this->redis->expireAt($key, $ttl);
    }


    /**
     * @desc 卡包参与玩家数
     * @param $cardShopId    int      玩家id
     * @param $playerId      int      卡包id
     * @param $ttl           int      有效期
     */
    public function addCardShopPlayer($cardShopId, $playerId, $ttl=0){
        $key = tt_create_rkey(array(self::CARD_SHOP_PLAYERS_KEY, $cardShopId));
        $this->solidRedis->sAdd($key, $playerId);
        if (!empty($ttl)){
            $this->solidRedis->expireAt($key, $ttl);
        }
    }

    /**
     * @param $cardShopId
     * @return int
     */
    public function getCardShopPlayerCount($cardShopId) {
        $key = tt_create_rkey(array(self::CARD_SHOP_PLAYERS_KEY, $cardShopId));
        return $this->solidRedis->sCard($key);
    }

    /**
     * @desc 获取抽卡玩家列表
     * @param $cardShopId
     * @return array
     */
    public function getCardShopPlayerList($cardShopId){
        $key = tt_create_rkey(array(self::CARD_SHOP_PLAYERS_KEY, $cardShopId));
        return $this->solidRedis->sMembers($key);
    }

    /**
     * @desc 卡包累计抽卡次数及累计消耗资源数
     * @param $cardShopId   int     玩家id
     * @param $costType     int     消耗资源类型 0:累计抽包次数
     * @param $costNum      int     消耗资源数
     * @param $ttl          int     有效期
     */
    public function setCardShopStat($cardShopId, $costType, $costNum, $ttl=0){
        $key = tt_create_rkey(array(self::CARD_SHOP_STAT_KEY, $cardShopId));
        $this->solidRedis->zIncrBy($key, $costNum, $costType);
        if (!empty($ttl)){
            $this->solidRedis->expireAt($key, $ttl);
        }
    }

    /**
     * @param $cardShopId
     * @return array
     */
    public function getCardShopStat($cardShopId) {
        $key = tt_create_rkey(array(self::CARD_SHOP_STAT_KEY, $cardShopId));
        return $this->solidRedis->zRange($key, 0, -1, true);
    }

    /**
     * @desc 添加抽卡广播列表
     * @param $value    string      广播值
     * @param $stop     int
     */
    public function addCardShopNoticeList($value, $stop){
        $key = tt_create_rkey(array(self::CARD_SHOP_NOTICE_LIST_KEY));
        $this->solidRedis->lPush($key, $value);
        $this->solidRedis->lTrim($key, 0, $stop); // 保留10条
    }

    /**
     * @desc 获得抽卡广播列表
     * @result array
     * @throws Exception
     */
    public function getCardShopNoticeList() {
        $key = tt_create_rkey(array(self::CARD_SHOP_NOTICE_LIST_KEY));
        return $this->solidRedis->lRange($key, 0, -1);
    }

    /**
     * @desc 获取卡包关联活动明细列表
     * @param $shopType
     * @return array|bool|string
     */
    public function getCardShopActivityList($serverId, $shopType){
        $key = tt_create_rkey(array(self::CARD_SHOP_CONNECT_ACTIVITY_DETAIL_LIST_KEY , $serverId, $shopType));
        return $this->solidRedis->get($key , true);
    }

    /**
     * @desc 设置卡包关联活动明细列表
     * @param $shopType
     * @param $cardShopActivityList
     * @return array|bool|string
     * @throws Exception
     */
    public function setCardShopActivityList($serverId, $shopType, $cardShopActivityList){
        $key = tt_create_rkey(array(self::CARD_SHOP_CONNECT_ACTIVITY_DETAIL_LIST_KEY , $serverId, $shopType));
        $this->solidRedis->set($key ,$cardShopActivityList , true);
    }

    /**
     * @desc 获取卡包对应的活动id列表
     * @param $shopType
     * @return array|bool|string
     */
    public function getCardShopActivityIdList($serverId, $shopType){
        $key = tt_create_rkey(array(self::CARD_SHOP_CONNECT_ACTIVITY_ID_LIST_KEY , $serverId, $shopType));
        return $this->solidRedis->get($key , true);
    }

    /**
     * @desc 设置卡包对应的活动id列表
     * @param $shopType
     * @param $cardShopActivityIdList
     * @return array|bool|string
     * @throws Exception
     */
    public function setCardShopActivityIdList($serverId, $shopType, $cardShopActivityIdList){
        $key = tt_create_rkey(array(self::CARD_SHOP_CONNECT_ACTIVITY_ID_LIST_KEY , $serverId, $shopType));
        $this->solidRedis->set($key ,$cardShopActivityIdList , true);
    }

    /**
     * @desc 获取卡包已发奖励信息
     * @param $cardShopId
     * @return array|bool|string
     */
    public function getCardShopSendRewardInfo($cardShopId){
        $key = tt_create_rkey(array(self::CARD_SHOP_SEND_REWARD_KEY , $cardShopId));
        return $this->solidRedis->get($key);
    }

    /**
     * @desc 设置卡包已发奖励信息
     * @param $cardShopId
     * @param $sendTime
     * @param $ttl
     */
    public function setCardShopSendRewardInfo($cardShopId, $sendTime, $ttl){
        $key = tt_create_rkey(array(self::CARD_SHOP_SEND_REWARD_KEY , $cardShopId));
        $this->solidRedis->set($key, $sendTime);
        $this->solidRedis->expire($key, $ttl);
    }
}
