<?php
class Model_Redis_CardStore extends Model_Redis_Base {

    //玩家荣誉墙信息（reloaded）
    const PLAYER_STORE= 'player_store';

    //玩家单个卡牌领奖记录（reloaded）
    const PLAYER_CARD_STORE= 'player_card_store';

    //玩家单个卡牌领奖记录（reloaded）
    const PLAYER_CARD_STORE_MEMBER = 'player_card_store_member';

    //玩家羁绊领奖记录（reloaded）
    const PLAYER_CARD_STORE_YOKE = 'player_card_store_yoke';

    //荣誉墙周期礼包购买记录(周期限购：不用reload)
    const PLAYER_CARD_STORE_BATCH_GIFT = 'player_card_store_batch_gift';

    //玩家底蕴经验值排行榜(不用reload, 合服done)
    const CARD_STORE_PLAYER_LEVEL_RANK = 'card_store_player_level_exp_rank';


    //保存玩家荣誉墙信息
    public function setPlayerStore($playerId, $fields, $expireTime = 0){
        $key = tt_create_rkey(array(self::PLAYER_STORE, $playerId));
        $this->redis->hMSet($key , $fields);
        if($expireTime) {
            $this->redis->expireAt($key, $expireTime);
        }
    }

    //获取玩家荣誉墙信息
    public function getPlayerStore($playerId, $datas = array()){
        $key = tt_create_rkey(array(self::PLAYER_STORE, $playerId));
        $result = $this->getInfoByKey($key, $datas);
        return $result;
    }


    //保存荣誉墙领奖记录
    public function setPlayerCardStore($playerId, $storeId, $fields, $expireTime = 0){
        $key = tt_create_rkey(array(self::PLAYER_CARD_STORE, $playerId, $storeId));
        $this->redis->hMSet($key , $fields);
        if($expireTime > 0) {
            $this->redis->expireAt($key, $expireTime);
        }
    }

    //获取荣誉墙领奖记录
    public function getPlayerCardStore($playerId, $storeId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_CARD_STORE, $playerId, $storeId));
        $result = $this->getInfoByKey($key, $fields);
        foreach (array('reward_list_1', 'reward_list_2', 'gift_list') as $field){
            if(isset($fields[$field]) || isset($result[$field])){
                $result[$field] = !empty($result[$field])?json_decode($result[$field], true):array();
            }
        }
        return $result;
    }


    //保存荣誉墙卡牌领奖记录
    public function setPlayerStoreMember($playerId, $storeId, $staticCardId, $fields, $expireTime = 0){
        $key = tt_create_rkey(array(self::PLAYER_CARD_STORE_MEMBER, $playerId, $storeId, $staticCardId));
        $this->redis->hMSet($key , $fields);
        if($expireTime > 0) {
            $this->redis->expireAt($key, $expireTime);
        }
    }

    //获取荣誉墙卡牌领奖记录
    public function getPlayerStoreMember($playerId, $storeId, $staticCardId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_CARD_STORE_MEMBER, $playerId, $storeId, $staticCardId));
        $result = $this->getInfoByKey($key, $fields);
        foreach (array('reward_list') as $field){
            if(isset($fields[$field]) || isset($result[$field])){
                $result[$field] = !empty($result[$field])?json_decode($result[$field], true):array();
            }
        }
        return $result;
    }

    //批量获取玩家荣誉墙卡牌领奖记录
    public function pGetPlayerStoreMember($playerId, $storeId, $staticCardIds, $fields){
        $keys = [];
        foreach ($staticCardIds as $staticCardId) {
            $keys[] = tt_create_rkey(array(self::PLAYER_CARD_STORE_MEMBER, $playerId, $storeId, $staticCardId));
        }
        return $this->redis->pipeline($keys, 'hMGet', $fields);
    }

    //保存荣誉墙羁绊领奖记录
    public function setPlayerStoreYoke($playerId, $storeId, $type, $fields, $expireTime = 0){
        $key = tt_create_rkey(array(self::PLAYER_CARD_STORE_YOKE, $playerId, $storeId, $type));
        $this->redis->hMSet($key , $fields);
        if($expireTime > 0) {
            $this->redis->expireAt($key, $expireTime);
        }
    }

    //获取荣誉墙羁绊领奖记录
    public function getPlayerStoreYoke($playerId, $storeId, $type, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_CARD_STORE_YOKE, $playerId, $storeId, $type));
        $result = $this->getInfoByKey($key, $fields);
        foreach (array('reward_list') as $field){
            if(isset($fields[$field]) || isset($result[$field])){
                $result[$field] = !empty($result[$field])?json_decode($result[$field], true):array();
            }
        }
        return $result;
    }

    //批量获取荣誉墙羁绊领奖记录
    public function pGetPlayerStoreYoke($playerId, $storeId, $types, $fields){
        $keys = [];
        foreach ($types as $type) {
            $keys[] =  tt_create_rkey(array(self::PLAYER_CARD_STORE_YOKE, $playerId, $storeId, $type));
        }
        return $this->redis->pipeline($keys, 'hMGet', $fields);
    }

    /**
     * 底蕴等级排行榜++
     * @param $playerId
     * @param $level
     * @param $exp
     * @param $serverId
     * @param int $cardType
     */
    public function addCardStoreLevelRank($playerId, $exp, $serverId, $cardType = Constant_Param::COMMON_CARD_TYPE){
        $key = tt_create_rkey(array(self::CARD_STORE_PLAYER_LEVEL_RANK, $cardType, $serverId));
        $this->solidRedis->zAdd($key, $exp, $playerId);
    }

    /**
     * 获取底蕴等级排行榜
     * @param $serverId
     * @param int $cardType
     * @param int $start
     * @param int $end
     * @return array|void
     */
    public function getCardStoreLevelList($serverId, $cardType = Constant_Param::COMMON_CARD_TYPE, $start =0, $end = -1){
        $key = tt_create_rkey(array(self::CARD_STORE_PLAYER_LEVEL_RANK, $cardType, $serverId));
        $result = $this->solidRedis->zRevRange($key, $start, $end, true);
        return $result;
    }

    //合服，旧服务器榜单key过期
    public function expireCardStoreLevelKey($serverId, $expireSeconds, $cardType = Constant_Param::COMMON_CARD_TYPE){
        $key = tt_create_rkey(array(self::CARD_STORE_PLAYER_LEVEL_RANK, $cardType, $serverId));
        if($expireSeconds > 0){
            $this->solidRedis->expire($key, $expireSeconds);
        }
    }

    //获取玩家礼包已购买数量
    public function getPlayerStoreGift($playerId, $storeId, $giftId, $giftBatchNo){
        $key = tt_create_rkey(array(self::PLAYER_CARD_STORE_BATCH_GIFT, $storeId, $giftId, $giftBatchNo));
        $buyNum = (int)$this->redis->hGet($key, $playerId);
        return $buyNum;
    }

    //玩家礼包购买数量++
    public function hcrPlayerStoreGift($playerId, $storeId, $giftId, $giftBatchNo, $expireSeconds) {
        $key = tt_create_rkey(array(self::PLAYER_CARD_STORE_BATCH_GIFT, $storeId, $giftId, $giftBatchNo));
        $this->redis->hIncrBy($key, $playerId, 1);
        if($expireSeconds > 0){
            $this->redis->expire($key, $expireSeconds);
        }
    }


    /**
     * 荣誉室：底蕴经验值++
     * @param $playerId
     * @param int $addExpTimes
     */
    public function triggerAddPlayerCardStoreExp($playerId, $addExp){
        $data = array(
            'player_id' => $playerId,
            'add_exp'   => $addExp,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'addPlayerCardStoreExp', $data);
    }

    /**
     * 修复玩家球员墙卡牌数据
     * @param $playerId
     */
    public function triggerRepairPlayerStoreCard($playerId){
        $data = array(
            'player_id' => $playerId,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'repairPlayerStoreCard', $data);
    }

}
