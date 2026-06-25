<?php
class Model_Reload_Payment extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool
     */
    public function expired($playerId, $expireTime) {
        $creditType = Constant_Param::RESOURCE_TYPE_DIAMOND;
        list($isOpen, $period) = M('User_Player')->getFirstPurchaseStatus($creditType);
        if (!$isOpen) {
            return false;
        }

        $key = tt_create_rkey(array(Model_Redis_Payment::CURRY_EXCHANGE_PERIOD_LIST, $creditType, $period, $playerId));
        $this->redis->expireAt($key, $expireTime);

        return true;
    }

    /**
     * 从数据库重新加载玩家武将数据至redis
     * @param $playerId
     * @param $expireTime
     * @return bool
     */
    public function reload($playerId, $expireTime){
        $creditType = Constant_Param::RESOURCE_TYPE_DIAMOND;
        list($isOpen, $period, $startTime, $endTime) = M('User_Player')->getFirstPurchaseStatus($creditType);
        if (!$isOpen) {
            return false;
        }

        $expireAtTime = $endTime + 86400 * 15;
        $start = 0;
        while(true) {
            $list = Dao("Game_PlayerPaymentOrder")->query('player_id = ? and status = ? and type = ? and type_id = ? and create_time >= ?', array($playerId, 1, Constant_Param::EXCHANGE_TO_CREDIT, $creditType, $startTime), 'payment_id', 'id desc', $start, self::PAGE_LIMIT);
            if (empty($list)) {
                break;
            }
            foreach ($list as $item) {
                Redis('Payment')->setFirstPurchaseByPeriod($period, $item['payment_id'], $playerId, $creditType, $expireAtTime);
                $this->commitMulti();
            }
            $start += self::PAGE_LIMIT;
        }
        return true;
    }

}
