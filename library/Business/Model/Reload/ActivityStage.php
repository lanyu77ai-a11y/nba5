<?php
class Model_Reload_ActivityStage extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $activityList = $this->getStageActivity();
        if (!empty($activityList['list'])){
            foreach ($activityList['list'] as $row){
                //玩家活动关卡信息
                $key = tt_create_rkey(array(Model_Redis_ActivityStage::PLAYER_ACTIVITY_STAGE_KEY, $playerId, $row['activity_id']));
                $this->redis->expireAt($key, $expireTime);

                //玩家活动关卡详细表
                if (!empty($row['stage_list'])){
                    foreach ($row['stage_list'] as $stageId){
                        $key = tt_create_rkey(array(Model_Redis_ActivityStage::PLAYER_ACTIVITY_STAGE_DETAIL_KEY, $playerId, $row['activity_id'], $stageId));
                        $this->redis->expireAt($key, $expireTime);
                    }
                }

                //玩家活动关卡任务表
                if (!empty($row['task_list'])){
                    foreach ($row['task_list'] as $taskId){
                        $key = tt_create_rkey(array(Model_Redis_ActivityStage::PLAYER_ACTIVITY_STAGE_TASK_KEY, $playerId, $taskId));
                        $this->redis->expireAt($key, $expireTime);
                    }
                }

                $levelList = Static_Data::getActivityStageLevelRewardList($row['activity_id']);
                $staticActivityInfo = Static_Data::getActivityInfo($row['activity_id']);
                $batchNo = date('Ymd', $staticActivityInfo['start_time']);
                $playerStageInfo = Redis('ActivityStage')->getPlayerActivityStageInfo($playerId, $row['activity_id'], array('level_id'));
                $playerLevelRewards = Redis('ActivityStage')->getActivityStageLevelRewards($row['activity_id'], $batchNo, array_values($levelList), $playerId);
                foreach ($levelList as $index => $levelId) {
                    if((int)$playerStageInfo['level_id'] < $levelId) {
                        continue;
                    }
                    $playerLevelReward = $playerLevelRewards[$index];
                    if(!empty($playerLevelReward)) {
                        $key = tt_create_rkey([Model_Redis_ActivityStage::PLAYER_ACTIVITY_STAGE_LEVEL_REWARD, $row['activity_id'], $batchNo, $levelId, $playerId]);
                        $this->redis->expireAt($key, $expireTime);
                    }
                }
            }
        }
        $this->commitMulti();
    }

    /**
     * @desc 获取有效期内活动闯关
     * @return mixed|null
     * @throws Exception
     */
    private function getStageActivity(){
        $activityList = $this->getData('stage_activity_ids');
        if(empty($activityList)){
            $activityList = array();
            $staticActivityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_STAGE);
            if(!empty($staticActivityList)){
                foreach ($staticActivityList as $activityInfo){
                    $data = array('activity_id' => $activityInfo['id'], 'batch_no' => date('Ymd', $activityInfo['start_time']));

                    //获取活动关卡列表
                    $activityStageList = Static_Data::getActivityStageList($activityInfo['id']);
                    if (!empty($activityStageList)){
                        foreach ($activityStageList as $row){
                            $data['stage_list'][] = $row['id'];
                        }
                    }

                    //获取活动关卡任务列表
                    $activityStageTaskList = Static_Data::getActivityStageTaskList($activityInfo['id']);
                    if (!empty($activityStageTaskList)){
                        foreach ($activityStageTaskList as $row){
                            $data['task_list'][] = $row['id'];
                            $data['activity_task_ids'][] = $row['id'];
                        }
                    }

                    $activityList['list'][] = $data;
                    $activityList['activity_ids'][] = $activityInfo['id'];
                }
            }
            $this->setData('stage_activity_ids', $activityList);
        }
        return $activityList;
    }

    /**
     * 从数据库重新加载玩家武将数据至redis
     * @param $playerId
     * @param $expireTime
     * @return bool
     * @throws Exception
     */
    public function reload($playerId, $expireTime){
        /** @var Model_Redis_ActivityStage $redisActivityStage */
        $redisActivityStage = Redis('ActivityStage');

        $activityList = $this->getStageActivity();
        if (!empty($activityList['activity_ids'])){
            $activityIdStr = implode(',', $activityList['activity_ids']);

            //玩家活动关卡信息
            $playerActivityStageList = Dao("Game_PlayerActivityStage")->query('player_id = ? and activity_id IN ( '.$activityIdStr.' )', array($playerId));
            if (!empty($playerActivityStageList)) {
                foreach ($playerActivityStageList as $info) {
                    $saveInfo = $info;
                    unset($saveInfo['id']);
                    $redisActivityStage->reloadPlayerActivityStageInfo($playerId, $info['activity_id'], $saveInfo, $expireTime);
                }
                $this->commitMulti();
            }

            //玩家活动关卡详细信息
            $playerActivityStageDetailList = Dao("Game_PlayerActivityStageDetail")->query('player_id = ? and activity_id IN ( '.$activityIdStr.' )', array($playerId));
            if (!empty($playerActivityStageDetailList)) {
                foreach ($playerActivityStageDetailList as $info) {
                    $saveInfo = $info;
                    unset($saveInfo['id']);
                    $redisActivityStage->setPlayerActivityStageDetailInfo($playerId, $info['activity_id'], $info['stage_id'], $saveInfo, $expireTime);
                }
                $this->commitMulti();
            }


            if (!empty($activityList['activity_task_ids'])){
                $taskIdStr = implode(',', $activityList['activity_task_ids']);

                //玩家活动关卡任务信息
                $playerActivityStageTaskList = Dao("Game_PlayerActivityStageTask")->query('player_id = ? and task_id IN ( ? )', array($playerId, $taskIdStr));
                if (!empty($playerActivityStageTaskList)) {
                    foreach ($playerActivityStageTaskList as $info) {
                        $saveInfo = $info;
                        unset($saveInfo['id']);
                        $redisActivityStage->setPlayerActivityStageTaskInfo($playerId, $info['task_id'], $saveInfo, $expireTime);
                    }
                    $this->commitMulti();
                }
            }

            foreach ($activityList['activity_ids'] as $activityId) {
                //玩家等级奖励领取记录
                $staticActivityInfo = Static_Data::getActivityInfo($activityId);
                $batchNo = date('Ymd', $staticActivityInfo['start_time']);

                //获取玩家领取等级奖励列表
                $playerReceivedList = Dao("Game_PlayerActivityStageLevelReward")->query('activity_id = ? and batch_no = ? and player_id = ?', array($activityId, $batchNo, $playerId), 'level_id, is_receive, create_time');
                foreach ($playerReceivedList as $info) {
                    $updateData = array(
                        'is_receive' => $info['is_receive'],
                        'create_time' => $info['create_time'],
                    );
                    Redis('ActivityStage')->addActivityStageLevelReward($activityId, $batchNo, $info['level_id'], $updateData, $playerId, $expireTime);

                }
            }
        }

        return true;
    }

}
