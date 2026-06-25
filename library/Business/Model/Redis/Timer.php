<?php
class Model_Redis_Timer extends Model_Redis_Base {
    private $listTable = 'timer_list';
    private $infoTable = 'timer_info';

    /**
     * 添加定时器
     * @param $funcName
     * @param $data
     * @param $execTime
     * @param $timerId
     */
    public function add($funcName, $data, $execTime, $timerId = 0) {
        if(empty($timerId)) {
            $timerId = $this->getCreateId('timer');
        }
        $timerListKey = tt_create_rkey(array($this->listTable));
        $timerInfoKey = tt_create_rkey(array($this->infoTable));
        $this->solidRedis->zAdd($timerListKey, $execTime, $timerId);
        $data = array('func' => $funcName, 'data' => $data);
        $this->solidRedis->hSet($timerInfoKey, $timerId, $data, true);
    }

    /**
     * 删除定时器
     * @param $timerId
     */
    public function del($timerId) {
        $timerListKey = tt_create_rkey(array($this->listTable));
        $timerInfoKey = tt_create_rkey(array($this->infoTable));
        $this->solidRedis->zRem($timerListKey, $timerId);
        $this->solidRedis->hDel($timerInfoKey, $timerId);
    }

    /**
     * @param $timerIds
     * @return array|bool|int|string
     */
    public function mGetTimers($timerIds) {
        $timerInfoKey = tt_create_rkey(array($this->infoTable));
        return $this->solidRedis->hMGet($timerInfoKey, $timerIds);
    }

    /**
     * @param $time
     * @return array
     */
    public function getList($time) {
        $timerListKey = tt_create_rkey(array($this->listTable));
        return $this->solidRedis->zRangeByScore($timerListKey, 0, $time);
    }
}