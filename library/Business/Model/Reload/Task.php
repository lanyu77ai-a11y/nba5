<?php
class Model_Reload_Task extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        //玩家任务
        $key = tt_create_rkey(array(Model_Redis_Task::TABLE_PLAYER_TASK, $playerId));
        $this->redis->expireAt($key, $expireTime);

        //玩家任务组
        $key = tt_create_rkey(array(Model_Redis_Task::TABLE_PLAYER_TASK_GROUP, $playerId));
        $this->redis->expireAt($key, $expireTime);

        $this->commitMulti();
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime) {
        /** @var Model_Redis_Task $redis */
        $redis = Redis('Task');

        //玩家
        $info = Dao("Game_PlayerTask")->find('id = ?', array($playerId));
        if (!empty($info)){
            $redis->setTask($playerId, $info, $expireTime);
            $this->commitMulti();
        }

        $info = Dao("Game_PlayerTaskGroup")->find('id = ?', array($playerId));
        if (!empty($info)){
            $redis->setTaskGroup($playerId, $info, $expireTime);
            $this->commitMulti();
        }
    }
}