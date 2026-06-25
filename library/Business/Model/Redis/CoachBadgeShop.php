<?php
class Model_Redis_CoachBadgeShop extends Model_Redis_Base {

    //玩家卡包表
    const PLAYER_COACH_BADGE_SHOP_KEY                          = 'player_coach_badge_shop';
    //玩家卡包奖励列表key
    const PLAYER_COACH_BADGE_SHOP_REWARD_LIST_KEY              = 'player_coach_badge_shop_reward_list';
    //卡包参与玩家数
    const COACH_BADGE_SHOP_PLAYERS_KEY                         = 'coach_badge_shop_players';
    //卡包累计抽卡次数及累计消耗资源数
    const COACH_BADGE_SHOP_STAT_KEY                            = 'coach_badge_shop_stat';
    //卡包关联活动明细列表
    const COACH_BADGE_SHOP_CONNECT_ACTIVITY_DETAIL_LIST_KEY    = 'coach_badge_shop_connect_activity_detail_list';
    //对应的活动id列表
    const COACH_BADGE_SHOP_CONNECT_ACTIVITY_ID_LIST_KEY        = 'coach_badge_shop_connect_activity_id_list';
    //卡包已发奖励
    const COACH_BADGE_SHOP_SEND_REWARD_KEY                     = 'coach_badge_shop_send_reward';

    /**
     * @desc 获取玩家教练奖励卡包列表
     * @param $playerId
     * @return array|bool|string
     */
    public function getPlayerCoachBadgeShopRewardList($playerId){
        $playerRewardListKey = tt_create_rkey(array(self::PLAYER_COACH_BADGE_SHOP_REWARD_LIST_KEY, $playerId));
        return $this->redis->zRevRange($playerRewardListKey, 0, -1, true);
    }

    /**
     * @desc 添加玩家教练奖励卡包列表
     * @param $playerId         int         玩家id
     * @param $cardShopId       int         卡包id
     * @param $ttl              int         有效期
     */
    public function addPlayerCoachBadgeShopRewardList($playerId, $cardShopId, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_COACH_BADGE_SHOP_REWARD_LIST_KEY, $playerId));
        $this->redis->zAdd($key, $cardShopId, $cardShopId);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    获取玩家教练卡包信息
     * @param   $playerId      int  玩家ID
     * @param   $cardShopId    int  卡包ID
     * @param   $fields    array
     * @return  array|bool|int|string
     * @date    2022-9-20
     */
    public function getPlayerCoachBadgeShopInfo($playerId, $cardShopId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_COACH_BADGE_SHOP_KEY, $playerId, $cardShopId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家教练卡包信息
     * @param   $playerId      int      玩家ID
     * @param   $cardShopId    int      卡包ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerCoachBadgeShopInfo($playerId, $cardShopId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_COACH_BADGE_SHOP_KEY, $playerId, $cardShopId));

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
     * @desc    设置玩家教练卡包信息
     * @param   $playerId      int      玩家ID
     * @param   $cardShopId    int      卡包ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function reloadPlayerCoachBadgeShopInfo($playerId, $cardShopId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_COACH_BADGE_SHOP_KEY, $playerId, $cardShopId));

        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    重置玩家教练卡包信息(新人7天第二天使用)
     * @param   $playerId      int      玩家ID
     * @param   $cardShopId    int      卡包ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function resetPlayerCoachBadgeShopInfo($playerId, $cardShopId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_COACH_BADGE_SHOP_KEY, $playerId, $cardShopId));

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
    public function incrPlayerCoachBadgeShopInfo($playerId, $cardShopId, $filedName, $count, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_COACH_BADGE_SHOP_KEY, $playerId, $cardShopId));
        $this->redis->hIncrBy($key, $filedName, $count);

        $this->redis->expireAt($key, $ttl);
    }


    /**
     * @desc 卡包参与玩家数
     * @param $cardShopId    int      玩家id
     * @param $playerId      int      卡包id
     * @param $ttl           int      有效期
     */
    public function addCoachBadgeShopPlayer($cardShopId, $playerId, $ttl=0){
        $key = tt_create_rkey(array(self::COACH_BADGE_SHOP_PLAYERS_KEY, $cardShopId));

        $this->solidRedis->sAdd($key, $playerId);
        if (!empty($ttl)){
            $this->solidRedis->expireAt($key, $ttl);
        }
    }

    /**
     * @param $cardShopId
     * @return int
     */
    public function getCoachBadgeShopPlayerCount($cardShopId) {
        $key = tt_create_rkey(array(self::COACH_BADGE_SHOP_PLAYERS_KEY, $cardShopId));
        return $this->solidRedis->sCard($key);
    }

    /**
     * @desc 获取抽卡玩家列表
     * @param $cardShopId
     * @return array
     */
    public function getCoachBadgeShopPlayerList($cardShopId){
        $key = tt_create_rkey(array(self::COACH_BADGE_SHOP_PLAYERS_KEY, $cardShopId));
        return $this->solidRedis->sMembers($key);
    }

    /**
     * @desc 卡包累计抽卡次数及累计消耗资源数
     * @param $cardShopId   int     玩家id
     * @param $costType     int     消耗资源类型 0:累计抽包次数
     * @param $costNum      int     消耗资源数
     * @param $ttl          int     有效期
     */
    public function setCoachBadgeShopStat($cardShopId, $costType, $costNum, $ttl=0){
        $key = tt_create_rkey(array(self::COACH_BADGE_SHOP_STAT_KEY, $cardShopId));
        $this->solidRedis->zIncrBy($key, $costNum, $costType);
        if (!empty($ttl)){
            $this->solidRedis->expireAt($key, $ttl);
        }
    }

    /**
     * @param $cardShopId
     * @return array
     */
    public function getCoachBadgeShopStat($cardShopId) {
        $key = tt_create_rkey(array(self::COACH_BADGE_SHOP_STAT_KEY, $cardShopId));
        return $this->solidRedis->zRange($key, 0, -1, true);
    }

    /**
     * @desc 获取教练卡包关联活动明细列表
     * @param $shopType
     * @return array|bool|string
     */
    public function getCoachBadgeShopActivityList($serverId, $shopType){
        $key = tt_create_rkey(array(self::COACH_BADGE_SHOP_CONNECT_ACTIVITY_DETAIL_LIST_KEY , $serverId, $shopType));
        return $this->solidRedis->get($key , true);
    }

    /**
     * @desc 设置教练卡包关联活动明细列表
     * @param $shopType
     * @param $cardShopActivityList
     * @return array|bool|string
     * @throws Exception
     */
    public function setCoachBadgeShopActivityList($serverId, $shopType, $cardShopActivityList){
        $key = tt_create_rkey(array(self::COACH_BADGE_SHOP_CONNECT_ACTIVITY_DETAIL_LIST_KEY , $serverId, $shopType));
        $this->solidRedis->set($key ,$cardShopActivityList , true);
    }

    /**
     * @desc 获取卡包对应的活动id列表
     * @param $shopType
     * @return array|bool|string
     */
    public function getCoachBadgeShopActivityIdList($serverId, $shopType){
        $key = tt_create_rkey(array(self::COACH_BADGE_SHOP_CONNECT_ACTIVITY_ID_LIST_KEY , $serverId, $shopType));
        return $this->solidRedis->get($key , true);
    }

    /**
     * @desc 设置教练卡包对应的活动id列表
     * @param $shopType
     * @param $cardShopActivityIdList
     * @return array|bool|string
     * @throws Exception
     */
    public function setCoachBadgeShopActivityIdList($serverId, $shopType, $cardShopActivityIdList){
        $key = tt_create_rkey(array(self::COACH_BADGE_SHOP_CONNECT_ACTIVITY_ID_LIST_KEY , $serverId, $shopType));
        $this->solidRedis->set($key ,$cardShopActivityIdList , true);
    }

    /**
     * @desc 获取教练卡包已发奖励信息
     * @param $cardShopId
     * @return array|bool|string
     */
    public function getCoachBadgeShopSendRewardInfo($cardShopId){
        $key = tt_create_rkey(array(self::COACH_BADGE_SHOP_SEND_REWARD_KEY , $cardShopId));
        return $this->solidRedis->get($key);
    }

    /**
     * @desc 设置教练卡包已发奖励信息
     * @param $cardShopId
     * @param $sendTime
     * @param $ttl
     */
    public function setCoachBadgeShopSendRewardInfo($cardShopId, $sendTime, $ttl){
        $key = tt_create_rkey(array(self::COACH_BADGE_SHOP_SEND_REWARD_KEY , $cardShopId));
        $this->solidRedis->set($key, $sendTime);
        $this->solidRedis->expire($key, $ttl);
    }
}
