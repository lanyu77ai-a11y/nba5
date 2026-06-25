<?php
class Model_Redis_ActiveSystem extends Model_Redis_Base {
    /**
     * 每日课程任务和赛季课程任务列表
     */
    const SYSTEM_TASK_LIST = 'system_task_list';

    /**
     * 每日课程任务和赛季课程任务列表(解锁特训课程的额外任务)
     */
    const SYSTEM_ADVANCE_TASK_LIST = 'system_advance_task_list';

    /**
     * 活动类型与活动绑定关系（任务进度）
     */
    const PLAYER_TASK_PROGRESS_LIST = 'player_active_task_progress';

    /**
     * 玩家任务等级信息
     */
    const PLAYER_ACTIVE_INFO = 'player_active_info';

    /**
     * 玩家完成任务列表
     */
    const PLAYER_FINISH_TASK_LIST = 'player_active_finish_task';

    /**
     * 玩家领取任务奖励记录
     */
    const PLAYER_RECEIVED_LEVEL_REWARD_LIST = 'player_active_received_reward';

    /**
     * 玩家任务刷新次数
     */
    const PLAYER_FRESH_TASK_TIMES = 'player_active_fresh_task_times';

    /**
     * 玩家刷新的任务列表
     */
    const PLAYER_FRESH_TASK_LIST = 'player_active_fresh_task_list';

    /**
     * 每日课程任务和赛季课程任务列表
     * @param $batchNo
     * @param $type 1 每日 2 课程
     * @return array|bool|int|string
     */
    public function getInitTaskList($batchNo, $type){
        $key = tt_create_rkey([self::SYSTEM_TASK_LIST, $batchNo, $type]);
        $result = $this->solidRedis->hGetAll($key);
        return $result;
    }

    /**
     * 生成活跃任务（每日课程任务和赛季课程任务列表）
     * @param $batchNo
     * @param $type
     * @param $data
     */
    public function setInitTaskList($batchNo, $type, $data){
        $key = tt_create_rkey([self::SYSTEM_TASK_LIST, $batchNo, $type]);
        $this->solidRedis->hMSet($key, $data);
        $this->solidRedis->expire($key, 86400 * 14);
    }

    /**
     * 每日课程任务和赛季课程任务列表(解锁特训课程的额外任务)
     * @param $batchNo
     * @param $type
     * @return array|bool|int|string
     */
    public function getInitAdvanceTaskList($batchNo, $type){
        $key = tt_create_rkey([self::SYSTEM_ADVANCE_TASK_LIST, $batchNo, $type]);
        $result = $this->solidRedis->hGetAll($key);
        return $result;
    }

    /**
     * 生成活跃任务，每日课程任务和赛季课程任务列表(解锁特训课程的额外任务)
     * @param $batchNo
     * @param $type
     * @param $data
     */
    public function setInitAdvanceTaskList($batchNo, $type, $data){
        $key = tt_create_rkey([self::SYSTEM_ADVANCE_TASK_LIST, $batchNo, $type]);
        $this->solidRedis->hMSet($key, $data);
        $this->solidRedis->expire($key, 86400 * 14);
    }

    /**
     * 玩家任务进度累加
     * @param $batchNo
     * @param $type
     * @param $taskType
     * @param $refer
     * @param $data
     * @param $playerId
     * @param $playerExpireTime
     */
    public function addPlayerTaskPress($batchNo, $type, $taskType, $refer, $data, $playerId, $playerExpireTime) {
        $key = tt_create_rkey([self::PLAYER_TASK_PROGRESS_LIST, $batchNo, $type, $taskType, $refer, $playerId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /**
     * 获取玩家任务进度
     * @param $batchNo
     * @param $type
     * @param $taskType
     * @param $refer
     * @param $playerId
     * @return int
     */
    public function getPlayerTaskPress($batchNo, $type, $taskType, $refer, $playerId) {
        $key = tt_create_rkey([self::PLAYER_TASK_PROGRESS_LIST, $batchNo, $type, $taskType, $refer, $playerId]);
        return $this->redis->hGetAll($key);
    }

    /**
     * @param $monthBatchNo
     * @param $data
     * @param $playerId
     * @param $playerExpireTime
     */
    public function setPlayerActiveInfo($monthBatchNo, $data, $playerId, $playerExpireTime) {
        $key = tt_create_rkey([self::PLAYER_ACTIVE_INFO, $monthBatchNo, $playerId]);
        foreach (['score', 'extra_reward_num', 'advance_extra_reward_num'] as $field) {
            if(!empty($data[$field])) {
                $this->redis->hIncrBy($key, $field, $data[$field]);
            }
            unset($data[$field]);
        }

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /**
     * reload数据可读出直接进入redis
     * @param $monthBatchNo
     * @param $data
     * @param $playerId
     * @param $playerExpireTime
     */
    public function reloadPlayerActiveInfo($monthBatchNo, $data, $playerId, $playerExpireTime) {
        $key = tt_create_rkey([self::PLAYER_ACTIVE_INFO, $monthBatchNo, $playerId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /**
     * 获取玩家活跃系统信息
     * @param $monthBatchNo
     * @param $playerId
     * @param array $filed
     * @return array|bool|int|string
     */
    public function getPlayerActiveInfo($monthBatchNo, $playerId, $filed = array()) {
        $key = tt_create_rkey([self::PLAYER_ACTIVE_INFO, $monthBatchNo, $playerId]);
        if(empty($filed)) {
            return $this->redis->hGetAll($key);
        } else {
            return $this->redis->hMGet($key, $filed);
        }
    }

    /**
     * 记录玩家完成任务列表
     * @param $batchNo
     * @param $taskId
     * @param $data
     * @param $playerId
     * @param $playerExpireTime
     */
    public function addPlayerFinishTask($batchNo, $taskId, $data, $playerId, $playerExpireTime) {
        $key = tt_create_rkey([self::PLAYER_FINISH_TASK_LIST, $batchNo, $taskId, $playerId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /**
     * 获取玩家完成任务列表
     * @param $batchNo
     * @param $taskId
     * @param $playerId
     * @return array|bool|int|string
     */
    public function getPlayerFinishTask($batchNo, $taskId, $playerId) {
        $key = tt_create_rkey([self::PLAYER_FINISH_TASK_LIST, $batchNo, $taskId, $playerId]);
        return $this->redis->exists($key);
    }

    /**
     * 获取玩家领取等级奖励列表
     * @param $batchNo
     * @param $levelId
     * @param $playerId
     * @return array|bool|int|string
     */
    public function getReceivedLevelRewardList($batchNo, $levelId, $playerId) {
        $key = tt_create_rkey([self::PLAYER_RECEIVED_LEVEL_REWARD_LIST, $batchNo, $levelId, $playerId]);
        return $this->redis->hGetAll($key);
    }

    /**
     * 添加玩家领取等级奖励
     * @param $batchNo
     * @param $levelId
     * @param $data
     * @param $playerId
     * @param $playerExpireTime
     */
    public function addReceivedLevelReward($batchNo, $levelId, $data, $playerId, $playerExpireTime) {
        $key = tt_create_rkey([self::PLAYER_RECEIVED_LEVEL_REWARD_LIST, $batchNo, $levelId, $playerId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /**
     * 获取玩家刷新次数
     * @param $batchNo
     * @param $playerId
     * @return int
     */
    public function getPlayerFreshTimes($batchNo, $playerId) {
        $key = tt_create_rkey([self::PLAYER_FRESH_TASK_TIMES, $batchNo, $playerId]);
        return (int)$this->redis->hGet($key, 'fresh_num');
    }

    /**
     * 添加每日
     * @param $batchNo
     * @param $data
     * @param $playerId
     * @param $playerExpireTime
     */
    public function setPlayerFreshTimes($batchNo, $data, $playerId, $playerExpireTime) {
        $key = tt_create_rkey([self::PLAYER_FRESH_TASK_TIMES, $batchNo, $playerId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /**
     * 获取玩家刷新列表
     * @param $batchNo
     * @param $systemTaskId
     * @param $playerId
     * @return array|void
     */
    public function getPlayerFreshTaskList($batchNo, $systemTaskId, $playerId) {
        $key = tt_create_rkey([self::PLAYER_FRESH_TASK_LIST, $batchNo, $systemTaskId, $playerId]);
        return $this->redis->hGetAll($key);
    }

    /**
     * 添加玩家刷新列表
     * @param $batchNo
     * @param $systemTaskId
     * @param $data
     * @param $playerId
     * @param $playerExpireTime
     */
    public function addPlayerFreshTask($batchNo, $systemTaskId, $data, $playerId, $playerExpireTime) {
        $key = tt_create_rkey([self::PLAYER_FRESH_TASK_LIST, $batchNo, $systemTaskId, $playerId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }

}