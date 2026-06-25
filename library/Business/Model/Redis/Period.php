<?php
class Model_Redis_Period extends Model_Redis_Base {
    /**
     * 联赛赛季表
     */
    const TABLE_PERIOD = 'period';

    public function getPeriodInfo($period, $hashKeys = []) {
        $key = tt_create_rkey([self::TABLE_PERIOD, $period]);
        return $this->getInfoByKey($key, $hashKeys, true);
    }

    public function setPeriodInfo($period, $hashKeys, $expireTime) {
        $key = tt_create_rkey([self::TABLE_PERIOD, $period]);
        $this->solidRedis->hMSet($key, $hashKeys);
        $this->solidRedis->expire($key, $expireTime);
    }
}