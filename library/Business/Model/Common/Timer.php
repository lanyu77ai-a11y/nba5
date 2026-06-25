<?php
/**
 * 定时器
 */
class Model_Common_Timer extends Model_Base {
    // 停服维护定时器id
    const SERVER_STOP_TIMER_ID = -1;
    // 开服维护定时器id
    const SERVER_RESTART_TIMER_ID = -2;

    /**
     * 添加定时器
     * @param $funcName
     * @param $data
     * @param $execTime
     * @param $timerId
     */
    public function add($funcName, $data, $execTime, $timerId = 0) {
        if(empty($timerId)) {
            $timerId = $this->getTimerId();
        }
        $timerListKey = tt_create_rkey(array('timer_list'));
        $timerInfoKey = tt_create_rkey(array('timer_info'));
        RDB(C('SOLID_REDIS'))->zAdd($timerListKey, $execTime, $timerId);
        $data = array('func' => $funcName, 'data' => $data);
        RDB(C('SOLID_REDIS'))->hSet($timerInfoKey, $timerId, $data, true);
        return $timerId;
    }

    /**
     * 删除定时器
     * @param $timerId
     */
    public function del($timerId) {
        if(empty($timerId)) {
            $timerId = $this->getTimerId();
        }

        $timerListKey = tt_create_rkey(array('timer_list'));
        $timerInfoKey = tt_create_rkey(array('timer_info'));
        RDB(C('SOLID_REDIS'))->zRem($timerListKey, $timerId);
        RDB(C('SOLID_REDIS'))->hDel($timerInfoKey, $timerId);
    }

    /**
     * 定时器分配处理
     */
    public function dispatch() {
        $time = tt_time();
        $timerIds = Redis('Timer')->getList($time);
        if($timerIds) {
            $timers = Redis('Timer')->mGetTimers($timerIds);
            foreach($timers as $timerId => $info) {
                $info = json_decode($info, 1);
                Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_TIMER, $timerId, $info['func'], $info['data']);
                Redis('Timer')->del($timerId);
                Redis()->commitMulti();
            }
        }
    }

    /**
     * 获取定时器id
     * @return string
     */
    private function getTimerId() {
        $time = tt_time();
        $key = 'timer_id';
        $id = RDB(C('SOLID_REDIS'))->rawIncrBy($key);
        return $time.$id;
    }
}