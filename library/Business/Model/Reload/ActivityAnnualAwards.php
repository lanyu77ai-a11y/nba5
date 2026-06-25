<?php
class Model_Reload_ActivityAnnualAwards extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $activityList = $this->getActivityAnnualAwards();
        if (!empty($activityList['list'])){
            foreach ($activityList['list'] as $row){
                //玩家活动关卡详细表
                if (!empty($row['type_id_list'])){
                    foreach ($row['type_id_list'] as $typeId){
                        //玩家年度颁奖典礼投票表
                        $key = tt_create_rkey(array(Model_Redis_AnnualAwards::PLAYER_ANNUAL_AWARDS_VOTE_KEY, C('APP_INFO.server_id'), $playerId, $row['activity_id'], $row['batch_no'], $typeId));
                        $this->crossRedis->expireAt($key, $expireTime);
                    }
                }

                if (!empty($row['task_id_list'])){
                    foreach ($row['task_id_list'] as $taskId){
                        //玩家年度颁奖典礼人气奖励信息
                        $key = tt_create_rkey(array(Model_Redis_AnnualAwards::PLAYER_ANNUAL_AWARDS_TASK_KEY, C('APP_INFO.server_id'), $playerId, $row['activity_id'], $row['batch_no'], $taskId));
                        $this->crossRedis->expireAt($key, $expireTime);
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
    private function getActivityAnnualAwards(){
        $activityList = $this->getData('annual_awards_activity_ids');
        if(empty($activityList)){
            $activityList = array();
            $staticActivityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_ANNUAL_AWARDS);
            if(!empty($staticActivityList)){
                foreach ($staticActivityList as $activityInfo){
                    $data = array('activity_id' => $activityInfo['id'], 'batch_no' => date('Ymd', $activityInfo['start_time']));

                    //获取年度颁奖典礼类型ID列表
                    $staticAnnualAwardsTypeList = Static_Data::getAnnualAwardsTypeList($activityInfo['id']);
                    if (!empty($staticAnnualAwardsTypeList)){
                        foreach ($staticAnnualAwardsTypeList as $row){
                            $data['type_id_list'][] = $row['id'];
                            //获取年度颁奖典礼人气奖励类型列表
                            $staticTaskTypeList = Static_Data::getAnnualAwardsTaskTypeList($activityInfo['id'], $row['id']);
                            if (!empty($staticTaskTypeList)){
                                foreach ($staticTaskTypeList as $staticTaskTypeRow){
                                    //获取年度颁奖典礼人气奖励列表
                                    $staticAnnualAwardsTaskList = Static_Data::getAnnualAwardsTaskList($activityInfo['id'], $row['id'], $staticTaskTypeRow['type']);

                                    if (!empty($staticAnnualAwardsTaskList)){
                                        foreach ($staticAnnualAwardsTaskList as $staticAnnualAwardsTaskRow){
                                            $data['task_id_list'][] = $staticAnnualAwardsTaskRow['id'];
                                        }
                                    }
                                }
                            }
                        }
                    }

                    $activityList['list'][] = $data;
                    $activityList['activity_ids'][] = $activityInfo['id'];
                }
            }
            $this->setData('annual_awards_activity_ids', $activityList);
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
        /** @var Model_Redis_AnnualAwards $redisAnnualAwards */
        $redisAnnualAwards = Redis('AnnualAwards');

        $activityList = $this->getActivityAnnualAwards();
        if (!empty($activityList['activity_ids'])){
            $activityIdStr = implode(',', $activityList['activity_ids']);

            //玩家年度颁奖典礼投票表
            $playerAnnualAwardsVoteList = Dao("Game_Cross_PlayerAnnualAwardsVote")->query('server_id = ? AND player_id = ? AND activity_id IN ( '.$activityIdStr.' )', array(C('APP_INFO.server_id'), $playerId));
            if (!empty($playerAnnualAwardsVoteList)) {
                foreach ($playerAnnualAwardsVoteList as $info) {
                    $saveInfo = $info;
                    unset($saveInfo['id']);
                    $redisAnnualAwards->reloadPlayerAnnualAwardsVoteInfo(C('APP_INFO.server_id'), $playerId, $info['activity_id'], $info['period'], $info['type_id'], $saveInfo, $expireTime);
                }
                $this->commitMulti();
            }

            //玩家年度颁奖典礼任务表
            $playerAnnualAwardsTaskList = Dao("Game_Cross_PlayerAnnualAwardsTask")->query('server_id = ? AND player_id = ? AND activity_id IN ( '.$activityIdStr.' )', array(C('APP_INFO.server_id'), $playerId));
            if (!empty($playerAnnualAwardsTaskList)) {
                foreach ($playerAnnualAwardsTaskList as $info) {
                    $saveInfo = $info;
                    unset($saveInfo['id']);
                    $redisAnnualAwards->reloadPlayerAnnualAwardsTaskInfo(C('APP_INFO.server_id'), $playerId, $info['activity_id'], $info['period'], $info['task_id'], $saveInfo, $expireTime);
                }
                $this->commitMulti();
            }
        }

        return true;
    }

}
