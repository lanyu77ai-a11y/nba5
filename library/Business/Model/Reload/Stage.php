<?php
class Model_Reload_Stage extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        //玩家关卡表
        $key = tt_create_rkey(array(Model_Redis_Stage::PLAYER_STAGE_KEY, $playerId));
        $this->redis->expireAt($key, $expireTime);

        //获取玩家关卡信息
        $playerStageInfo = Redis('Stage')->getPlayerStageInfo($playerId);

        //玩家关卡章节表
        $playerStageChapterList = Dao("Game_PlayerStageChapter")->query('player_id = ?', array($playerId), 'chapter_id');
        if(!empty($playerStageChapterList)){
            foreach ($playerStageChapterList as $playerStageChapterInfo){
                $key = tt_create_rkey(array(Model_Redis_Stage::PLAYER_STAGE_CHAPTER_KEY, $playerId, $playerStageChapterInfo['chapter_id']));
                $this->redis->expireAt($key, $expireTime);
            }
            $this->commitMulti();
        }
        //玩家关卡掉落类型表
        $playerStageDropTypeList = Dao("Game_PlayerStageDropType")->query('player_id = ?', array($playerId), 'type');
        if(!empty($playerStageDropTypeList)){
            foreach ($playerStageDropTypeList as $playerStageDropTypeInfo){
                $key = tt_create_rkey(array(Model_Redis_Stage::PLAYER_STAGE_DROP_TYPE_KEY, $playerId, $playerStageDropTypeInfo['type']));
                $this->redis->expireAt($key, $expireTime);
            }
            $this->commitMulti();
        }
        //玩家关卡章节任务奖励表
        $playerStageTaskRewardList = Dao("Game_PlayerStageTaskReward")->query('player_id = ?', array($playerId), 'task_id');
        if(!empty($playerStageTaskRewardList)){
            foreach ($playerStageTaskRewardList as $playerStageTaskRewardInfo){
                $key = tt_create_rkey(array(Model_Redis_Stage::PLAYER_STAGE_TASK_REWARD_KEY, $playerId, $playerStageTaskRewardInfo['task_id']));
                $this->redis->expireAt($key, $expireTime);
            }
            $this->commitMulti();
        }

        //玩家关卡挂机表
        if (!empty($playerStageInfo['on_hook_period'])){
            $playerStageOnHookList = Redis('Stage')->getPlayerStageOnHookList($playerId, $playerStageInfo['on_hook_period']);
            if (!empty($playerStageOnHookList)){
                $key = tt_create_rkey(array(Model_Redis_Stage::PLAYER_STAGE_ON_HOOK_LIST_KEY, $playerId, $playerStageInfo['on_hook_period']));
                $this->redis->expireAt($key, $expireTime);

                /*foreach ($playerStageOnHookList as $onHookStartTime => $stageId){
                    $key = tt_create_rkey(array(Model_Redis_Stage::PLAYER_STAGE_ON_HOOK_KEY, $playerId, $onHookStartTime));
                    $this->redis->expireAt($key, $expireTime);
                }*/
                $this->commitMulti();
            }
        }

        //玩家征程训练表
        $key = tt_create_rkey(array(Model_Redis_Stage::PLAYER_STAGE_TRAIN_KEY, $playerId));
        $this->redis->expireAt($key, $expireTime);

        //征程训练任务
        $stageTrainTaskTypeList = Static_Data::getStageTrainTaskTypeList();
        foreach ($stageTrainTaskTypeList as $stageTrainTaskTypeRow) {
            $stageTrainTaskList = Static_Data::getStageTrainTaskListByType($stageTrainTaskTypeRow['type']);
            if (!empty($stageTrainTaskList)){
                foreach ($stageTrainTaskList as $stageTrainTaskRow){
                    $key = tt_create_rkey(array(Model_Redis_Stage::PLAYER_STAGE_TRAIN_TASK_REWARD_KEY, $playerId, $stageTrainTaskRow['id']));
                    $this->redis->expireAt($key, $expireTime);
                }
            }
        }

        //获取征程训练宝箱任务列表
        $stageTrainBoxTaskList = Static_Data::getStageTrainBoxTaskList();
        if (!empty($stageTrainBoxTaskList)){
            foreach ($stageTrainBoxTaskList as $stageTrainBoxTaskRow){
                $key = tt_create_rkey(array(Model_Redis_Stage::PLAYER_STAGE_TRAIN_BOX_REWARD_KEY, $playerId, $stageTrainBoxTaskRow['id']));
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
     */
    public function reload($playerId, $expireTime){
        /** @var Model_Redis_Stage $redisStage */
        $redisStage = Redis('Stage');

        //玩家关卡表
        $playerStageInfo = Dao("Game_PlayerStage")->find('id = ?', array($playerId));
        if (!empty($playerStageInfo)){
            $redisStage->setPlayerStageInfo($playerId, $playerStageInfo, $expireTime);
            $this->commitMulti();
        }

        //玩家关卡章节表
        $playerStageChapterList = Dao("Game_PlayerStageChapter")->query('player_id = ?', array($playerId));
        if(!empty($playerStageChapterList)){
            foreach ($playerStageChapterList as $playerStageChapterInfo){
                unset($playerStageChapterInfo['id']);
                $redisStage->setPlayerStageChapterInfo($playerId, $playerStageChapterInfo['chapter_id'], $playerStageChapterInfo, $expireTime);
            }
            $this->commitMulti();
        }

        //玩家关卡掉落类型表
        $playerStageDropTypeList = Dao("Game_PlayerStageDropType")->query('player_id = ?', array($playerId));
        if(!empty($playerStageDropTypeList)){
            foreach ($playerStageDropTypeList as $playerStageDropTypeInfo){
                unset($playerStageDropTypeInfo['id']);
                $redisStage->setPlayerStageDropTypeInfo($playerId, $playerStageDropTypeInfo['type'], $playerStageDropTypeInfo, $expireTime);
            }
            $this->commitMulti();
        }

        //玩家关卡章节任务奖励表
        $start = 0;
        while (true) {
            $playerStageTaskRewardList = Dao("Game_PlayerStageTaskReward")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerStageTaskRewardList)) {
                break;
            }

            foreach ($playerStageTaskRewardList as $playerStageTaskRewardInfo){
                unset($playerStageTaskRewardInfo['id']);
                $redisStage->setPlayerStageTaskRewardInfo($playerId, $playerStageTaskRewardInfo['task_id'], $playerStageTaskRewardInfo, $expireTime);
            }
            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家关卡挂机表
        if (!empty($playerStageInfo['on_hook_period'])){
            $start = 0;
            while (true) {
                $playerStageOnHookList = Dao("Game_PlayerStageOnHook")->query('player_id = ? AND on_hook_start_time >= ? ', array($playerId, $playerStageInfo['on_hook_period']), '*', 'id desc', $start, self::PAGE_LIMIT);
                if(empty($playerStageOnHookList)){
                    break;
                }

                foreach ($playerStageOnHookList as $playerStageOnHookInfo){
                    unset($playerStageOnHookInfo['id']);
                    //添加玩家关卡挂机列表
                    $redisStage->addPlayerStageOnHookList($playerId, $playerStageInfo['on_hook_period'], $playerStageOnHookInfo['stage_id'], $playerStageOnHookInfo['on_hook_start_time'], $expireTime);
                }
                $this->commitMulti();
                $start += self::PAGE_LIMIT;
            }
        }


        //玩家征程训练表
        $playerStageTrainInfo = Dao("Game_PlayerStageTrain")->find('id = ?', array($playerId));
        if (!empty($playerStageTrainInfo)){
            $redisStage->setPlayerStageTrainInfo($playerId, $playerStageTrainInfo, $expireTime);
            $this->commitMulti();
        }

        //玩家征程训练任务奖励表
        $start = 0;
        while (true) {
            $playerStageTrainTaskRewardList = Dao("Game_PlayerStageTrainTaskReward")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerStageTrainTaskRewardList)){
                break;
            }

            foreach ($playerStageTrainTaskRewardList as $playerStageTrainTaskRewardInfo){
                unset($playerStageTrainTaskRewardInfo['id']);
                $redisStage->setPlayerStageTrainTaskRewardInfo($playerId, $playerStageTrainTaskRewardInfo['task_id'], $playerStageTrainTaskRewardInfo, $expireTime);
            }
            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家征程训练宝箱奖励表
        $start = 0;
        while (true) {
            $playerStageTrainBoxRewardList = Dao("Game_PlayerStageTrainBoxReward")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerStageTrainBoxRewardList)){
                break;
            }
            foreach ($playerStageTrainBoxRewardList as $playerStageTrainBoxRewardInfo){
                unset($playerStageTrainBoxRewardInfo['id']);
                $redisStage->setPlayerStageTrainBoxRewardInfo($playerId, $playerStageTrainBoxRewardInfo['task_id'], $playerStageTrainBoxRewardInfo, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        return true;
    }

}
