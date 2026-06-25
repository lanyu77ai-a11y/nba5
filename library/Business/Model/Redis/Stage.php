<?php
class Model_Redis_Stage extends Model_Redis_Base {

    //玩家关卡表
    const PLAYER_STAGE_KEY                 = 'player_stage';
    //玩家不同玩法关卡表
    const PLAYER_MODULE_STAGE_KEY            = 'player_module_stage';

    //玩家关卡章节表
    const PLAYER_STAGE_CHAPTER_KEY         = 'player_stage_chapter';
    //玩家关卡章节任务奖励表
    const PLAYER_STAGE_TASK_REWARD_KEY     = 'player_stage_task_reward';
    //玩家关卡挂机表
    const PLAYER_STAGE_ON_HOOK_KEY         = 'player_stage_on_hook';
    //玩家关卡挂机表
    const PLAYER_STAGE_ON_HOOK_LIST_KEY    = 'player_stage_on_hook_list';
    //玩家关卡掉落类型表
    const PLAYER_STAGE_DROP_TYPE_KEY       = 'player_stage_drop_type';
    //全服最大通关章节id
    const STAGE_CHAPTER_MAX_KEY            = 'stage_chapter_max';
    //玩家关卡掉落类型详细表
    const PLAYER_STAGE_DROP_TYPE_DETAIL_KEY  = 'player_stage_drop_type_detail';
    //玩家关卡掉落类型列表
    const PLAYER_STAGE_DROP_TYPE_LIST_KEY    = 'player_stage_drop_type_list';

    //玩家征程训练表
    const PLAYER_STAGE_TRAIN_KEY             = 'player_stage_train';
    //玩家征程训练任务奖励表
    const PLAYER_STAGE_TRAIN_TASK_REWARD_KEY = 'player_stage_train_task_reward';
    //玩家征程训练宝箱奖励表
    const PLAYER_STAGE_TRAIN_BOX_REWARD_KEY  = 'player_stage_train_box_reward';

    /**
     * @desc    获取玩家关卡信息
     * @param   $playerId      int  玩家ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerStageInfo($playerId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_STAGE_KEY, $playerId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家关卡信息
     * @param   $playerId      int      玩家ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerStageInfo($playerId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_STAGE_KEY, $playerId));
        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    获取玩家关卡章节信息
     * @param   $playerId      int  玩家ID
     * @param   $chapterId     int  章节ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerStageChapterInfo($playerId, $chapterId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_STAGE_CHAPTER_KEY, $playerId, $chapterId));

        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家关卡章节信息
     * @param   $playerId      int      玩家ID
     * @param   $chapterId     int      章节ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerStageChapterInfo($playerId, $chapterId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_STAGE_CHAPTER_KEY, $playerId, $chapterId));

        $this->redis->hMSet($key, $data);

        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    获取玩家关卡章节任务奖励信息
     * @param   $playerId      int  玩家ID
     * @param   $taskId        int  任务ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerStageTaskRewardInfo($playerId, $taskId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_STAGE_TASK_REWARD_KEY, $playerId, $taskId));

        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家关卡章节信息
     * @param   $playerId      int      玩家ID
     * @param   $taskId        int      任务ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerStageTaskRewardInfo($playerId, $taskId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_STAGE_TASK_REWARD_KEY, $playerId, $taskId));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    添加玩家关卡挂机列表
     * @param   $playerId         int      玩家ID
     * @param   $onHookPeriod     int      当前挂机批次号(开始时间)
     * @param   $stageId          int      关卡ID
     * @param   $stageStartTime        int      计算此关卡收益开始时间
     * @param   $expireTime
     * @return void
     */
    public function addPlayerStageOnHookList($playerId, $onHookPeriod, $stageId, $stageStartTime, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_STAGE_ON_HOOK_LIST_KEY, $playerId, $onHookPeriod));
        $this->redis->zAdd($key, $stageId, $stageStartTime);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc 获取玩家关卡挂机列表
     * @param   $playerId       int      玩家ID
     * @param   $onHookPeriod   int      当前挂机批次号(开始时间)
     * @return array|void
     */
    public function getPlayerStageOnHookList($playerId, $onHookPeriod) {
        $key = tt_create_rkey(array(self::PLAYER_STAGE_ON_HOOK_LIST_KEY, $playerId, $onHookPeriod));
        return $this->redis->zRange($key, 0, -1, true);
    }

    /**
     * @desc 删除玩家关卡挂机列表
     * @param   $playerId       int      玩家ID
     * @param   $onHookPeriod   int      当前挂机批次号(开始时间)
     * @return array|void
     */
    public function delPlayerStageOnHookList($playerId, $onHookPeriod) {
        $key = tt_create_rkey(array(self::PLAYER_STAGE_ON_HOOK_LIST_KEY, $playerId, $onHookPeriod));
        $this->redis->delete($key);
    }

    /**
     * @desc    获取玩家关卡挂机信息
     * @param   $playerId          int  玩家ID
     * @param   $onHookStartTime   int  开始时间
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerStageOnHookInfo($playerId, $onHookStartTime, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_STAGE_ON_HOOK_KEY, $playerId, $onHookStartTime));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家关卡挂机信息
     * @param   $playerId           int      玩家ID
     * @param   $onHookStartTime    int      开始时间
     * @param   $data               array    要设置的信息
     * @param   $ttl                int      有效期
     */
    public function setPlayerStageOnHookInfo($playerId, $onHookStartTime, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_STAGE_ON_HOOK_KEY, $playerId, $onHookStartTime));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expire($key, $ttl);
    }

    /**
     * @desc    删除玩家关卡挂机信息
     * @param   $playerId          int  玩家ID
     * @param   $onHookStartTime   int  开始时间
     * @return  array|bool|int|string
     */
    public function delPlayerStageOnHookInfo($playerId, $onHookStartTime){
        $key = tt_create_rkey(array(self::PLAYER_STAGE_ON_HOOK_KEY, $playerId, $onHookStartTime));

        $this->redis->delete($key);
    }

    /**
     * @desc    获取玩家关卡掉落类型信息
     * @param   $playerId      int  玩家ID
     * @param   $type          int  类型
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerStageDropTypeInfo($playerId, $type, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_STAGE_DROP_TYPE_KEY, $playerId, $type));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家关卡掉落类型信息
     * @param   $playerId      int      玩家ID
     * @param   $type          int      类型
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerStageDropTypeInfo($playerId, $type, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_STAGE_DROP_TYPE_KEY, $playerId, $type));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 获取全服最大通关章节id
     * @return array|bool|int|string
     */
    public function getStageChapterMax(){
        $key = tt_create_rkey(array(self::STAGE_CHAPTER_MAX_KEY));
        return $this->solidRedis->get($key);
    }

    /**
     * @desc 设置全服最大通关章节id
     * @param $chapterId
     */
    public function setStageChapterMax($chapterId){
        $key = tt_create_rkey(array(self::STAGE_CHAPTER_MAX_KEY));
        $this->solidRedis->set($key, $chapterId);
    }

    /**
     * @desc 玩家关卡掉落类型详细id
     * @return int
     */
    public function getPlayerStageDropTypeDetailCreateId() {
        return $this->getCreateId(self::PLAYER_STAGE_DROP_TYPE_DETAIL_KEY);
    }

    /**
     * @desc    获取玩家关卡掉落类型信息
     * @param   $dropTypeDetailId
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerStageDropTypeDetailInfo($dropTypeDetailId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_STAGE_DROP_TYPE_DETAIL_KEY, $dropTypeDetailId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家关卡掉落类型信息
     * @param   $dropTypeDetailId
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerStageDropTypeDetailInfo($dropTypeDetailId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_STAGE_DROP_TYPE_DETAIL_KEY, $dropTypeDetailId));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 添加玩家关卡掉落类型列表
     * @param $playerId
     * @param $type
     * @param $dropTypeDetailId
     * @param $time
     * @param $ttl
     */
    public function addPlayerStageDropTypeList($playerId, $type, $dropTypeDetailId, $time, $ttl) {
        $key = tt_create_rkey(array(self::PLAYER_STAGE_DROP_TYPE_LIST_KEY, $playerId, $type));
        $this->redis->zAdd($key, $time, $dropTypeDetailId);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 获取玩家关卡掉落类型列表
     * @param $playerId
     * @param $type
     * @param $startTime
     * @param $endTime
     * @return array
     */
    public function getPlayerStageDropTypeList($playerId, $type, $startTime, $endTime) {
        $key = tt_create_rkey(array(self::PLAYER_STAGE_DROP_TYPE_LIST_KEY, $playerId, $type));
        return $this->redis->zRangeByScore($key, $startTime, $endTime);
    }

    /**
     * @desc 删除玩家关卡掉落类型列表
     * @param $playerId
     * @param $type
     * @param $minTime
     * @param $maxTime
     */
    public function remPlayerStageDropTypeList($playerId, $type, $minTime, $maxTime) {
        $key = tt_create_rkey(array(self::PLAYER_STAGE_DROP_TYPE_LIST_KEY, $playerId, $type));
        $this->redis->zRemRangeByScore($key, $minTime, $maxTime);
    }

    /**
     * @desc    获取玩家征程训练信息
     * @param   $playerId      int  玩家ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerStageTrainInfo($playerId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_STAGE_TRAIN_KEY, $playerId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家征程训练信息
     * @param   $playerId      int      玩家ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerStageTrainInfo($playerId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_STAGE_TRAIN_KEY, $playerId));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    计数玩家征程训练信息
     * @param   $playerId      int      玩家ID
     * @param   $data          array    要计数的信息
     * @param   $ttl           int      有效期
     */
    public function hIncrByPlayerStageTrainInfo($playerId, $data, $ttl) {
        $key = tt_create_rkey(array(self::PLAYER_STAGE_TRAIN_KEY, $playerId));

        foreach ($data as $filed => $num) {
            $this->redis->hIncrBy($key, $filed, $num);
        }

        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    获取玩家征程训练任务奖励信息
     * @param   $playerId           int      玩家ID
     * @param   $taskId             int      任务ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerStageTrainTaskRewardInfo($playerId, $taskId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_STAGE_TRAIN_TASK_REWARD_KEY, $playerId, $taskId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家征程训练任务奖励信息
     * @param   $playerId           int      玩家ID
     * @param   $taskId             int      任务ID
     * @param   $data               array    要设置的信息
     * @param   $ttl                int      有效期
     */
    public function setPlayerStageTrainTaskRewardInfo($playerId, $taskId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_STAGE_TRAIN_TASK_REWARD_KEY, $playerId, $taskId));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    获取玩家征程训练宝箱奖励信息
     * @param   $playerId           int      玩家ID
     * @param   $taskId             int      任务ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerStageTrainBoxRewardInfo($playerId, $taskId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_STAGE_TRAIN_BOX_REWARD_KEY, $playerId, $taskId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家征程训练宝箱奖励信息
     * @param   $playerId           int      玩家ID
     * @param   $taskId             int      任务ID
     * @param   $data               array    要设置的信息
     * @param   $ttl                int      有效期
     */
    public function setPlayerStageTrainBoxRewardInfo($playerId, $taskId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_STAGE_TRAIN_BOX_REWARD_KEY, $playerId, $taskId));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    计数玩家征程训练宝箱奖励信息
     * @param   $playerId      int      玩家ID
     * @param   $taskId        int      任务ID
     * @param   $data          array    要计数的信息
     * @param   $ttl           int      有效期
     */
    public function hIncrByPlayerStageTrainBoxRewardInfo($playerId, $taskId, $data, $ttl) {
        $key = tt_create_rkey(array(self::PLAYER_STAGE_TRAIN_BOX_REWARD_KEY, $playerId, $taskId));

        foreach ($data as $filed => $num) {
            $this->redis->hIncrBy($key, $filed, $num);
        }

        $this->redis->expireAt($key, $ttl);
    }
}
