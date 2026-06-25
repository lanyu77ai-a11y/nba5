<?php
//卡牌租借
class Model_Redis_Lease extends Model_Redis_Base {
    //玩家卡牌租借表（系统20天过期 不用reload） ||  不用合服
    const TABLE_PLAYER_CARDS_LEASE  = 'player_cards_lease';

    //卡牌租借市场列表（本公会 || 本服）（solid内 永不过期 不用reload） || 本服市场key需要合服
    const CARDS_LEASE_MARKEY_LIST  = 'cards_lease_market_list';

    //玩家卡牌借出列表（玩家key 已做reload）||  玩家key不用合服
    const PLAYER_CARDS_LEASE_OUT_LIST  = 'player_cards_lease_out_list';

    //玩家卡牌借入列表（玩家key 已做reload）||  玩家key不用合服
    const PLAYER_CARDS_LEASE_IN_LIST  =  'player_cards_lease_in_list';


    //竞价历史（系统20天过期 不用reload）||  不用合服
    const CARDS_LEASE_BID_HISTORY  = 'player_cards_lease_bid_history';

    //卡牌已借出， 待归还列表（本公会 || 本服） （solid内 永不过期 不用reload）|| 本服市场key需要合服
    const CARDS_LEASE_TRANSFER_LIST  = 'cards_lease_transfer_list';


    public function getNewCardsLeaseId() {
        return $this->getCreateId(self::TABLE_PLAYER_CARDS_LEASE);
    }


    /**
     * 获取卡牌租借信息
     * @param $id
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getCardsLeaseInfo($id, $fields = array()){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_CARDS_LEASE, $id));
        $result =  $this->getInfoByKey($key, $fields);
        return $result;
    }

    /**
     * 保存卡牌租借信息
     * @param $id
     * @param array $fields
     * @return array|bool|int|string
     */
    public function setCardsLeaseInfo($id, $fields, $expireSeconds = 0){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_CARDS_LEASE, $id));
        $this->redis->hMSet($key , $fields);
        if($expireSeconds > 0){
            $this->redis->expire($key, $expireSeconds);
        }
    }

    //玩家租出列表++
    public function addPlayerLeaseOutList($playerId, $playerCardsId, $leaseId, $expireTime = 0){
        $key = tt_create_rkey(array(self::PLAYER_CARDS_LEASE_OUT_LIST, $playerId));
        $this->redis->zAdd($key, $leaseId, $playerCardsId);
        if($expireTime > 0){
            $this->redis->expireAt($key, $expireTime);
        }
    }

    //玩家租出列表--
    public function remPlayerLeaseOutList($playerId, $playerCardsId){
        $key = tt_create_rkey(array(self::PLAYER_CARDS_LEASE_OUT_LIST, $playerId));
        $this->redis->zRem($key, $playerCardsId);
    }

    //获取玩家租出列表
    public function getPlayerLeaseOutList($playerId){
        $key = tt_create_rkey(array(self::PLAYER_CARDS_LEASE_OUT_LIST, $playerId));
        $result = $this->redis->zRange($key, 0, -1, true);
        return $result;
    }

    //交易市场上架卡牌++
    public function addCardsMarketList($marketType, $marketTypeId, $leaseId, $endTime){
        $key = tt_create_rkey(array(self::CARDS_LEASE_MARKEY_LIST, $marketType, $marketTypeId));
        $this->solidRedis->zAdd($key, $endTime, $leaseId);
    }

    //交易市场上架卡牌--
    public function remCardsMarketList($marketType, $marketTypeId, $leaseId){
        $key = tt_create_rkey(array(self::CARDS_LEASE_MARKEY_LIST, $marketType, $marketTypeId));
        $this->solidRedis->zRem($key, $leaseId);
    }

    //交易市场列表
    public function getCardsMarketList($marketType, $marketTypeId, $start, $end, $withscores = false){
        $key = tt_create_rkey(array(self::CARDS_LEASE_MARKEY_LIST, $marketType, $marketTypeId));
        $result = $this->solidRedis->zRevRange($key, $start, $end, $withscores);
        return $result;
    }

    //根据挂牌截止时间获取交易列表
    public function getCardsMarketListByScore($marketType, $marketTypeId, $minScore, $maxScore,  $withscores = false){
        $key = tt_create_rkey(array(self::CARDS_LEASE_MARKEY_LIST, $marketType, $marketTypeId));
        $result = $this->solidRedis->zRangeByScore($key, $minScore, $maxScore, $withscores);
        return $result;
    }

    //公会解散 交易市场关闭
    public function expireCardsMarketKey($marketType, $marketTypeId){
        $key = tt_create_rkey(array(self::CARDS_LEASE_MARKEY_LIST, $marketType, $marketTypeId));
        $this->solidRedis->expire($key, 86400 * 10);
    }

    //竞价历史++
    public function addLeaseBidHistory($leaseId, $logType, $bidPlayerId, $bidType, $price, $bidTime, $expireSeconds = 0){
        $key = tt_create_rkey(array(self::CARDS_LEASE_BID_HISTORY, $leaseId));
        $addStr = tt_create_rkey(array($bidPlayerId, $bidType, $price, $logType));
        $this->redis->zAdd($key, $bidTime, $addStr);
        if($expireSeconds > 0){
            $this->redis->expire($key, $expireSeconds);
        }
    }

    //获取竞价历史
    public function getLeaseBidHistory($leaseId){
        $key = tt_create_rkey(array(self::CARDS_LEASE_BID_HISTORY, $leaseId));
        $result = $this->redis->zRevRange($key, 0, -1, true);
        return $result;
    }

    //玩家租进列表++
    public function addPlayerLeaseInList($playerId, $playerCardsId, $leaseId, $expireTime = 0){
        $key = tt_create_rkey(array(self::PLAYER_CARDS_LEASE_IN_LIST, $playerId));
        $this->redis->zAdd($key, $leaseId, $playerCardsId);
        if($expireTime > 0){
            $this->redis->expireAt($key, $expireTime);
        }
    }

    //玩家租进列表--
    public function remPlayerLeaseInList($playerId, $playerCardsId){
        $key = tt_create_rkey(array(self::PLAYER_CARDS_LEASE_IN_LIST, $playerId));
        $this->redis->zRem($key, $playerCardsId);
    }

    //获取玩家租进列表
    public function getPlayerLeaseInList($playerId, $withscores = true){
        $key = tt_create_rkey(array(self::PLAYER_CARDS_LEASE_IN_LIST, $playerId));
        $result =  $this->redis->zRange($key, 0, -1, $withscores);
        return $result;
    }


    //待归队卡牌列表++
    public function addCardsLeaseTransferList($marketType, $marketTypeId, $leaseId, $returnTime){
        $key = tt_create_rkey(array(self::CARDS_LEASE_TRANSFER_LIST, $marketType, $marketTypeId));
        $this->solidRedis->zAdd($key, $returnTime, $leaseId);
    }

    //待归队卡牌列表--
    public function remCardsLeaseTransferList($marketType, $marketTypeId, $leaseId){
        $key = tt_create_rkey(array(self::CARDS_LEASE_TRANSFER_LIST, $marketType, $marketTypeId));
        $this->solidRedis->zRem($key, $leaseId);
    }

    //待归队卡牌列表
    public function getCardsLeaseTransferList($marketType, $marketTypeId, $minScore, $maxScore, $withscores = false){
        $key = tt_create_rkey(array(self::CARDS_LEASE_TRANSFER_LIST, $marketType, $marketTypeId));
        $result = $this->solidRedis->zRangeByScore($key, $minScore, $maxScore, $withscores);
        return $result;
    }

    //所有待归队列表
    public function getAllCardsLeaseTransfer($marketType, $marketTypeId,  $start, $end, $withscores = false){
        $key = tt_create_rkey(array(self::CARDS_LEASE_TRANSFER_LIST, $marketType, $marketTypeId));
        $result = $this->solidRedis->zRevRange($key, $start, $end, $withscores);
        return $result;
    }

    //获取归队时间
    public function getCardsLeaseReturnTime($marketType, $marketTypeId,  $id){
        $key = tt_create_rkey(array(self::CARDS_LEASE_TRANSFER_LIST, $marketType, $marketTypeId));
        $returnTime = (int)$this->solidRedis->zScore($key, $id);
        return $returnTime;
    }

    //公会解散 交易市场关闭,公会数据移至全服key,公会key 失效
    public function expireCardsTransferKey($marketType, $marketTypeId){
        $key = tt_create_rkey(array(self::CARDS_LEASE_TRANSFER_LIST, $marketType, $marketTypeId));
        $this->solidRedis->expire($key, 86400 * 10);
    }

    //分页排序
    public function getLeaseSortLastRank($key, $lastIndexId){
        $result = $this->solidRedis->zRevRank($key, $lastIndexId);
        return $result;
    }

    //分页排序
    public function getLeaseSortLlistByRank($key, $rank){
        $result = $this->solidRedis->zRevRange($key, $rank, -1);
        return $result;
    }

    /**
     * 完成卡牌租借竞价/卡牌离队
     * @param int $playerId
     */
    public function triggerFinishCardLeaseBid($leaseId){
        $data = array(
            'id' => $leaseId,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $leaseId, 'finishCardLeaseBid', $data);
    }

    /**
     * 完成租借/卡牌归队
     * @param int $playerId
     */
    public function triggerReturnCardLease($dealPlayerId, $leaseId){
        $data = array(
            'id' => $leaseId,
        );
        //一个买家一条队列
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $dealPlayerId, 'returnCardLease', $data);
    }

    /**
     * 联盟解散, 下架市场卡牌
     * @param $societyId
     */
    public function triggerDismissSocietyMarket($societyId, $serverId){
        $data = array(
            'id' => $societyId,
            'server_id'=>$serverId,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $societyId, 'dismissSocietyMarket', $data);
    }





}
