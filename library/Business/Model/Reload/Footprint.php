<?php
class Model_Reload_Footprint extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {

        $list = Dao('Static_FootprintTask')->querySql('SELECT `game_type` FROM `footprint_task` WHERE state = 1 GROUP BY game_type');
        if (!empty($list)){
            foreach ($list as $row){
                //玩家足迹表
                $key = tt_create_rkey(array(Model_Redis_Footprint::PLAYER_FOOTPRINT_KEY, $playerId, $row['game_type']));
                $this->redis->expireAt($key, $expireTime);
            }
        }

        //玩家成就子类型表
        $start = 0;
        while (true) {
            $playerFootprintSubtypeList = Dao("Game_PlayerFootprintSubtype")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerFootprintSubtypeList)) {
                break;
            }

            foreach ($playerFootprintSubtypeList as $row){
                if(empty($row['player_id'])) {
                    continue;
                }

                //玩家足迹子类型表
                $key = tt_create_rkey(array(Model_Redis_Footprint::PLAYER_FOOTPRINT_SUBTYPE_KEY, $playerId, $row['subtype'], $row['condition1'], $row['condition2']));
                $this->redis->expireAt($key, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家足迹子类型唯一数据记录表
        $start = 0;
        while (true) {
            $list = Dao("Game_PlayerFootprintSubtypeUnique")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($list)) {
                break;
            }

            foreach ($list as $row){
                if(empty($row['player_id'])) {
                    continue;
                }

                //玩家足迹子类型唯一数据记录表
                $key = tt_create_rkey(array(Model_Redis_Footprint::PLAYER_FOOTPRINT_SUBTYPE_UNIQUE_KEY, $playerId, $row['subtype'], $row['data_id']));
                $this->redis->expireAt($key, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家足迹任务表
        $start = 0;
        while (true) {
            $playerFootprintTaskList = Dao("Game_PlayerFootprintTask")->query('player_id = ?', array($playerId), 'task_id', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerFootprintTaskList)) {
                break;
            }

            foreach ($playerFootprintTaskList as $row){
                if(empty($row['task_id'])) {
                    continue;
                }

                //玩家足迹奖励表
                $key = tt_create_rkey(array(Model_Redis_Footprint::PLAYER_FOOTPRINT_TASK_KEY, $playerId, $row['task_id']));
                $this->redis->expireAt($key, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家足迹奖杯任务表
        $start = 0;
        while (true) {
            $playerFootprintCupTaskList = Dao("Game_PlayerFootprintCupTask")->query('player_id = ?', array($playerId), 'task_id', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerFootprintCupTaskList)) {
                break;
            }

            foreach ($playerFootprintCupTaskList as $row){
                if(empty($row['task_id'])) {
                    continue;
                }

                //玩家足迹奖杯任务表
                $key = tt_create_rkey(array(Model_Redis_Footprint::PLAYER_FOOTPRINT_CUP_TASK_KEY, $playerId, $row['task_id']));
                $this->redis->expireAt($key, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        $this->commitMulti();
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime) {
        /** @var Model_Redis_Footprint $redisFootprint */
        $redisFootprint = Redis('Footprint');

        //玩家足迹表
        $start = 0;
        while (true) {
            $playerFootprintList = Dao("Game_PlayerFootprint")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerFootprintList)) {
                break;
            }

            foreach ($playerFootprintList as $row){
                if(empty($row['player_id'])) {
                    continue;
                }
                unset($row['id']);
                $redisFootprint->reloadPlayerFootprintInfo($playerId, $row['game_type'], $row, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家足迹子类型表
        $start = 0;
        while (true) {
            $playerFootprintSubtypeList = Dao("Game_PlayerFootprintSubtype")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerFootprintSubtypeList)) {
                break;
            }

            foreach ($playerFootprintSubtypeList as $row){
                if(empty($row['player_id'])) {
                    continue;
                }
                unset($row['id']);
                $redisFootprint->reloadPlayerFootprintSubTypeInfo($playerId, $row['subtype'], $row['condition1'], $row['condition2'], $row, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家成就子类型唯一数据记录表
        $start = 0;
        while (true) {
            $list = Dao("Game_PlayerFootprintSubtypeUnique")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($list)) {
                break;
            }

            foreach ($list as $row){
                if(empty($row['player_id'])) {
                    continue;
                }

                //设置玩家成就子类型唯一数据记录
                unset($row['id']);
                $redisFootprint->reloadPlayerFootprintSubtypeUniqueInfo($playerId, $row['subtype'], $row['data_id'], $row, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家足迹任务表
        $start = 0;
        while (true) {
            $playerFootprintTaskList = Dao("Game_PlayerFootprintTask")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerFootprintTaskList)) {
                break;
            }

            foreach ($playerFootprintTaskList as $row){
                if(empty($row['task_id'])) {
                    continue;
                }
                unset($row['id']);
                $redisFootprint->reloadPlayerFootprintTaskInfo($playerId, $row['task_id'], $row, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家足迹奖杯任务表
        $start = 0;
        while (true) {
            $playerFootprintCupTaskList = Dao("Game_PlayerFootprintCupTask")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerFootprintCupTaskList)) {
                break;
            }

            foreach ($playerFootprintCupTaskList as $row){
                if(empty($row['task_id'])) {
                    continue;
                }
                unset($row['id']);
                $redisFootprint->reloadPlayerFootprintCupTaskInfo($playerId, $row['task_id'], $row, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

    }
}