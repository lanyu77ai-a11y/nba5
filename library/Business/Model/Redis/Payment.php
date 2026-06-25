<?php
class Model_Redis_Payment extends Model_Redis_Base {

    /**
     * 订单(入库)
     */
    const TABLE_PLAYER_PAYMENT_ORDER = 'player_payment_order';

    /**
     * 玩家首充列表(根据订单可以回写redis 不入库)
     */
    const CURRY_EXCHANGE_PERIOD_LIST = 'player_first_purchase_list';

    /**
     * 首充玩家列表(根据订单可以回写redis 不入库)
     */
    const CURRY_EXCHANGE_PERIOD_PLAYER_LIST = 'period_first_purchase_player_list';

    /**
     * 新订单id
     * @return array|bool|int|string
     */
    public function getPaymentOrderCreateId() {
        return $this->getCreateId(self::TABLE_PLAYER_PAYMENT_ORDER);
    }

    /**
     * 获取玩家订单信息
     * @param $id
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerPaymentOrder($id, array $fields = array()) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_PAYMENT_ORDER, $id));
        return $this->getInfoByKey($key, $fields);
    }

    /**
     * 保存玩家订单信息
     * @param $id
     * @param $fields
     */
    public function setPlayerPaymentOrder($id, $fields, $expireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_PAYMENT_ORDER, $id));
        $this->redis->hMSet($key , $fields);
        $this->redis->expire($key, $expireTime);
    }

    /**
     * 获取玩家首充状态
     * @param $period
     * @param $exchangeId
     * @param int $playerId
     * @param int $exchangeType
     * @return int
     */
    public function getFirstPurchaseByPeriod($period, $exchangeId , $playerId, $exchangeType){
        $isPurchase = 0;
        $key = tt_create_rkey(array(self::CURRY_EXCHANGE_PERIOD_LIST, $exchangeType, $period , $playerId));
        if($this->redis->sIsMember($key, $exchangeId)){
            $isPurchase = 1;
        } else {
            //后期放弃 modify@2024-02-19
            $key = tt_create_rkey(array(self::CURRY_EXCHANGE_PERIOD_PLAYER_LIST, $exchangeType, $period , $exchangeId));
            //已经购买过
            if($this->redis->sIsMember($key, $playerId)){
                $isPurchase = 1;
            }
        }
        return $isPurchase;
    }

    /**
     * 保存玩家首充状态
     * @param $period
     * @param $exchangeId
     * @param int $playerId
     * @param int $exchangeType
     * @param int $expireAtTime
     * @return int
     */
    public function setFirstPurchaseByPeriod($period, $exchangeId, $playerId, $exchangeType, $expireAtTime){
        $key = tt_create_rkey(array(self::CURRY_EXCHANGE_PERIOD_LIST, $exchangeType, $period , $playerId));
        $this->redis->sAdd($key, $exchangeId);
        $this->redis->expireAt($key, $expireAtTime);
    }
}
