<?php
class Model_Reload_FanBus extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $batchNo = tt_monday_date_format();

        //玩家球迷巴士表
        $key = tt_create_rkey(array(Model_Redis_FanBus::PLAYER_FAN_BUS_KEY, $playerId, $batchNo));
        $this->redis->expireAt($key, $expireTime);

        //获取球迷巴士成就列表
        $taskList = Static_Data::getFanBusTaskList();
        if (!empty($taskList)){
            foreach ($taskList as $taskRow){
                $key = tt_create_rkey(array(Model_Redis_FanBus::PLAYER_FAN_BUS_TASK_KEY, $playerId, $batchNo, $taskRow['id']));
                $this->redis->expireAt($key, $expireTime);
            }
        }

        $this->commitMulti();
    }

    /**
     * 从数据库重新加载玩家武将数据至redis
     * @param $playerId
     * @param $expireTime
     * @return bool
     * @throws Exception
     */
    public function reload($playerId, $expireTime){
        /** @var Model_Redis_FanBus $redisFanBus */
        $redisFanBus = Redis('FanBus');

        $batchNo = tt_monday_date_format();

        //玩家球迷巴士表
        $playerFanBusList = Dao("Game_PlayerFanBus")->query('player_id = ? AND batch_no = ?', array($playerId, $batchNo));
        if (!empty($playerFanBusList)) {
            foreach ($playerFanBusList as $info) {
                $saveInfo = $info;
                unset($saveInfo['id']);
                $redisFanBus->reloadPlayerFanBusInfo($playerId, $info['batch_no'], $saveInfo, $expireTime);
            }
            $this->commitMulti();
        }

        //玩家球迷巴士任务表
        $playerFanBusTaskList = Dao("Game_PlayerFanBusTask")->query('player_id = ? AND batch_no = ? ', array($playerId, $batchNo));
        if (!empty($playerFanBusTaskList)) {
            foreach ($playerFanBusTaskList as $info) {
                $saveInfo = $info;
                unset($saveInfo['id']);
                $redisFanBus->reloadPlayerFanBusTaskInfo($playerId, $info['batch_no'], $info['task_id'], $saveInfo, $expireTime);
            }
            $this->commitMulti();
        }

        return true;
    }

}
