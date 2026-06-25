<?php
class Model_Redis_ActivityGift extends Model_Redis_Base {
    //玩家礼包购买数量(单日 || 单周 || 单月 重置)
    const ACTIVITY_GIFT_BUY = "activity_gift_player_buy";
    //免费礼包重置时间
    const ACTIVITY_GIFT_FREE_RESET_TIME = "activity_gift_free_reset_time";

    //玩家购买免费礼包时间
    const ACTIVITY_GIFT_BUY_FREE = "activity_gift_player_buy_free";

    /**
     * 获得玩家已购礼包数量
     * @param $id
     * @return int
     */
    public function getPlayerGiftBuy($playerId, $id) {
        $key = tt_create_rkey(array(self::ACTIVITY_GIFT_BUY , $id));
        return (int)$this->redis->hGet($key, $playerId);
    }

    /**
     * 玩家已购礼包数量
     * @param $id
     * @param $num
     * @return int
     */
    public function incrPlayerGiftBuy($playerId, $id, $num, $expireTime = 0) {
        $key = tt_create_rkey(array(self::ACTIVITY_GIFT_BUY, $id));
        $this->redis->hIncrBy($key, $playerId, $num);
        if($expireTime > 0){
            $this->redis->expireAt($key, $expireTime);
        }

    }

    /**
     * 删除玩家已购礼包数量
     * @param $id
     */
    public function delGiftBuy($id) {
        $key = tt_create_rkey(array(self::ACTIVITY_GIFT_BUY, $id));
        $this->redis->unlink($key);
    }

    /**
     * 获取系统免费礼包重置时间
     * @return array|bool|int|string
     */
    public function getActivityGiftFreeTime(){
        $key = tt_create_rkey(array(self::ACTIVITY_GIFT_FREE_RESET_TIME));
        return $this->redis->hGetAll($key);
    }

    /**
     * 设置系统免费礼包重置时间
     * @return array|bool|int|string
     */
    public function setActivityGiftFreeTime($times){
        $key = tt_create_rkey(array(self::ACTIVITY_GIFT_FREE_RESET_TIME));
        $this->redis->hMSet($key, $times);
    }

    /**
     * 获得玩家已购免费礼包时间
     * @param $id
     * @return int
     */
    public function setPlayerGiftBuyFree($playerId, $type, $nowTime, $expireTime) {
        $key = tt_create_rkey(array(self::ACTIVITY_GIFT_BUY_FREE , $playerId));
        $this->redis->hSet($key, $type, $nowTime);
        if($expireTime > 0){
            $this->redis->expireAt($key, $expireTime);
        }
    }

    /**
     * 获得玩家已购免费礼包时间
     * @param $id
     * @return int
     */
    public function getPlayerGiftBuyFree($playerId, $type) {
        $key = tt_create_rkey(array(self::ACTIVITY_GIFT_BUY_FREE , $playerId));
        return (int)$this->redis->hGet($key, $type);
    }
}
