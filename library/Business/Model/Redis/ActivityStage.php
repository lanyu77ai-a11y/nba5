<?php
class Model_Redis_ActivityStage extends Model_Redis_Base {


    const PLAYER_ACTIVITY_STAGE_KEY        = 'player_activity_stage';//玩家活动关卡表
    const PLAYER_ACTIVITY_STAGE_DETAIL_KEY = 'player_activity_stage_detail';//玩家活动关卡详细表
    const PLAYER_ACTIVITY_STAGE_TASK_KEY   = 'player_activity_stage_task';//玩家活动关卡任务表
    const PLAYER_ACTIVITY_STAGE_LEVEL_REWARD   = 'player_activity_stage_level_reward';//玩家领取等级奖励

    /**
     * @desc    获取玩家活动关卡信息
     * @param   $playerId      int  玩家ID
     * @param   $activityId    int  活动ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerActivityStageInfo($playerId, $activityId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_STAGE_KEY, $playerId, $activityId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家活动关卡信息
     * @param   $playerId      int      玩家ID
     * @param   $activityId    int      活动ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerActivityStageInfo($playerId, $activityId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_STAGE_KEY, $playerId, $activityId));

        if(!empty($data)) {
            foreach (['all_exp'] as $field) {
                if(!empty($data[$field])) {
                    $this->redis->hIncrBy($key, $field, $data[$field]);
                }
                unset($data[$field]);
            }
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    public function reloadPlayerActivityStageInfo($playerId, $activityId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_STAGE_KEY, $playerId, $activityId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 计数玩家活动关卡信息
     * @param   $playerId      int      玩家ID
     * @param   $activityId    int      活动ID
     * @param   $hashKeys
     * @param   $ttl           int      有效期
     */
    public function hIncrByPlayerActivityStageInfo($playerId, $activityId, $hashKeys, $ttl) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_STAGE_KEY, $playerId, $activityId));

        foreach ($hashKeys as $k => $v) {
            $this->redis->hIncrBy($key, $k, $v);
        }

        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    获取玩家活动关卡详细信息
     * @param   $playerId      int      玩家ID
     * @param   $activityId    int      活动ID
     * @param   $stageId       int      关卡ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerActivityStageDetailInfo($playerId, $activityId, $stageId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_STAGE_DETAIL_KEY, $playerId, $activityId, $stageId));

        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家活动关卡详细信息
     * @param   $playerId      int      玩家ID
     * @param   $activityId    int      活动ID
     * @param   $stageId       int      关卡ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerActivityStageDetailInfo($playerId, $activityId, $stageId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_STAGE_DETAIL_KEY, $playerId, $activityId, $stageId));

        $this->redis->hMSet($key, $data);

        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    获取玩家活动关卡任务信息
     * @param   $playerId      int  玩家ID
     * @param   $taskId        int  任务ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerActivityStageTaskInfo($playerId, $taskId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_STAGE_TASK_KEY, $playerId, $taskId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家活动关卡任务信息
     * @param   $playerId      int      玩家ID
     * @param   $taskId        int      任务ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerActivityStageTaskInfo($playerId, $taskId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_STAGE_TASK_KEY, $playerId, $taskId));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * 获取玩家领取等级奖励列表
     * @param $activityId
     * @param $batchNo
     * @param $levelId
     * @param $playerId
     * @return array|bool|int|string
     */
    public function getActivityStageLevelReward($activityId, $batchNo, $levelId, $playerId) {
        $key = tt_create_rkey([self::PLAYER_ACTIVITY_STAGE_LEVEL_REWARD, $activityId, $batchNo, $levelId, $playerId]);
        return $this->redis->hGetAll($key);
    }

    /**
     * 批量获取玩家等级领取详情
     * @param $activityId
     * @param $batchNo
     * @param $levelIds
     * @param $playerId
     * @param $fields
     * @return array|false|void
     * @throws Exception
     */
    public function getActivityStageLevelRewards($activityId, $batchNo, $levelIds, $playerId)
    {
        $keys = [];
        foreach ($levelIds as $levelId) {
            $keys[] = tt_create_rkey([self::PLAYER_ACTIVITY_STAGE_LEVEL_REWARD, $activityId, $batchNo, $levelId, $playerId]);
        }
        return $this->redis->pipeline($keys, 'hGetAll');
    }

    /**
     * 添加玩家领取等级奖励
     * @param $activityId
     * @param $batchNo
     * @param $levelId
     * @param $data
     * @param $playerId
     * @param $playerExpireTime
     */
    public function addActivityStageLevelReward($activityId, $batchNo, $levelId, $data, $playerId, $playerExpireTime) {
        $key = tt_create_rkey([self::PLAYER_ACTIVITY_STAGE_LEVEL_REWARD, $activityId, $batchNo, $levelId, $playerId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }
}
