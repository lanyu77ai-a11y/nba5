<?php
class Model_Reload_ActiveSystem extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        $dailyBatchNo = date('Ymd');
        $weekBatchNo = M('User_ActiveSystem')->period;
        $monthBatchNo = date('Ym01');

        //玩家任务等级信息
        $playerActiveInfo = Redis('ActiveSystem')->getPlayerActiveInfo($monthBatchNo, $playerId);
        if(!empty($playerActiveInfo)) {
            $key = tt_create_rkey([Model_Redis_ActiveSystem::PLAYER_ACTIVE_INFO, $monthBatchNo, $playerId]);
            $this->redis->expireAt($key, $expireTime);
        }
        foreach (array(Constant_Param::ACTIVE_TYPE => $dailyBatchNo, Constant_Param::ACTIVE_SEASON_TYPE => $weekBatchNo) as $type => $batchNo) {

            //活动类型与活动绑定关系（任务进度）
            $playerFreshTaskList = Dao("Game_PlayerActiveTaskProgress")->query('player_id = ? and batch_no = ?', array($playerId, $batchNo), '*');
            if(!empty($playerFreshTaskList)) {
                foreach ($playerFreshTaskList as $playerFreshTaskInfo) {
                    Redis('ActiveSystem')->addPlayerTaskPress($batchNo, $type, $playerFreshTaskInfo['task_type'], $playerFreshTaskInfo['refer'], $playerFreshTaskInfo, $playerId, $expireTime);
                }

            }

            $initTaskList = Redis('ActiveSystem')->getInitTaskList($batchNo, $type);
            //获取玩家是否解锁特训课程, 解锁取增加的课程任务
            if(!empty($playerActiveInfo['buy_time'])) {
                $initAdvanceTaskList = Redis('ActiveSystem')->getInitAdvanceTaskList($batchNo, $type);
                $initTaskList = array_merge($initTaskList, $initAdvanceTaskList);
            }

            if(!empty($initTaskList)) {
                foreach ($initTaskList as $systemTaskId) {
                    //获取玩家刷新的任务详情
                    $playerFreshTaskInfo = Redis('ActiveSystem')->getPlayerFreshTaskList($batchNo, $systemTaskId, $playerId);
                    if(!empty($playerFreshTaskInfo)) {
                        $key = tt_create_rkey([Model_Redis_ActiveSystem::PLAYER_FRESH_TASK_LIST, $batchNo, $systemTaskId, $playerId]);
                        $this->redis->expireAt($key, $expireTime);
                        $initTaskList[$systemTaskId] = $playerFreshTaskInfo['fresh_task_id'];
                    }
                }
            }

            foreach ($initTaskList as $taskId) {
                //玩家完成任务列表
                $key = tt_create_rkey([Model_Redis_ActiveSystem::PLAYER_FINISH_TASK_LIST, $batchNo, $taskId, $playerId]);
                $this->redis->expireAt($key, $expireTime);

                $playerFreshTask = Redis('ActiveSystem')->getPlayerFreshTaskList($batchNo, $taskId, $playerId);
                if(!empty($playerFreshTask)) {
                    $key = tt_create_rkey([Model_Redis_ActiveSystem::PLAYER_FRESH_TASK_LIST, $batchNo, $taskId, $playerId]);
                    $this->redis->expireAt($key, $expireTime);
                }
            }

            $playerFreshTimes = Redis('ActiveSystem')->getPlayerFreshTimes($batchNo, $playerId);
            if(!empty($playerFreshTimes)) {
                $key = tt_create_rkey([Model_Redis_ActiveSystem::PLAYER_FRESH_TASK_TIMES, $batchNo, $playerId]);
                $this->redis->expireAt($key, $expireTime);
            }

        }

        //玩家等级奖励领取记录
        $levelList = Static_Data::getActiveLevelList();
        foreach ($levelList as $id) {
            if(!isset($playerActiveInfo['level_id']) || $playerActiveInfo['level_id'] < $id) {
                continue;
            }

            //获取玩家领取等级奖励列表
            $playerReceivedLInfo = Redis('ActiveSystem')->getReceivedLevelRewardList($monthBatchNo, $id, $playerId);
            if(!empty($playerReceivedLInfo)) {
                $key = tt_create_rkey([Model_Redis_ActiveSystem::PLAYER_RECEIVED_LEVEL_REWARD_LIST, $monthBatchNo, $playerId]);
                $this->redis->expireAt($key, $expireTime);
            }

        }

        $this->commitMulti();
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     */
    public function reload($playerId, $expireTime) {
        $dailyBatchNo = date('Ymd');
        $weekBatchNo = M('User_ActiveSystem')->period;
        $monthBatchNo = date('Ym01');

        //玩家任务等级信息
        $playerActiveInfo = Dao("Game_PlayerActiveInfo")->find('batch_no = ? and player_id = ?', array($monthBatchNo, $playerId));
        if(!empty($playerActiveInfo)) {
            Redis('ActiveSystem')->reloadPlayerActiveInfo($monthBatchNo, $playerActiveInfo, $playerId, $expireTime);
        }
        foreach (array(Constant_Param::ACTIVE_TYPE => $dailyBatchNo, Constant_Param::ACTIVE_SEASON_TYPE => $weekBatchNo) as $type => $batchNo) {
            //活动类型与活动绑定关系（任务进度）
            $playerFreshTaskList = Dao("Game_PlayerActiveTaskProgress")->query('player_id = ? and batch_no = ?', array($playerId, $batchNo), '*');
            if(!empty($playerFreshTaskList)) {
                foreach ($playerFreshTaskList as $playerFreshTaskInfo) {
                    unset($playerFreshTaskInfo['id']);
                    Redis('ActiveSystem')->addPlayerTaskPress($batchNo, $type, $playerFreshTaskInfo['task_type'], $playerFreshTaskInfo['refer'], $playerFreshTaskInfo, $playerId, $expireTime);
                }

            }
            $initTaskList = Redis('ActiveSystem')->getInitTaskList($batchNo, $type);
            //获取玩家是否解锁特训课程, 解锁取增加的课程任务
            if(!empty($playerActiveInfo['buy_time'])) {
                $initAdvanceTaskList = Redis('ActiveSystem')->getInitAdvanceTaskList($batchNo, $type);
                $initTaskList = array_merge($initTaskList, $initAdvanceTaskList);
            }

            if(!empty($initTaskList)) {
                foreach ($initTaskList as $systemTaskId) {
                    //获取玩家刷新的任务详情
                    $playerFreshTaskInfo = Dao("Game_PlayerActiveFreshTaskList")->find('batch_no = ? and init_task_id = ? and player_id = ?', array($batchNo, $systemTaskId, $playerId), 'pre_task_id, fresh_task_id, create_time');
                    if(!empty($playerFreshTaskInfo)) {
                        Redis('ActiveSystem')->addPlayerFreshTask($batchNo, $systemTaskId, $playerFreshTaskInfo, $playerId, $expireTime);
                        $initTaskList[$systemTaskId] = $playerFreshTaskInfo['fresh_task_id'];
                    }
                }
            }

            foreach ($initTaskList as $taskId) {
                //玩家完成任务列表
                $playerFinishTaskInfo = Dao("Game_PlayerActiveFinishTask")->find('batch_no = ? and task_id = ? and player_id = ?', array($batchNo, $taskId, $playerId), 'create_time');
                if(!empty($playerFinishTaskInfo)) {
                    Redis('ActiveSystem')->addPlayerFinishTask($batchNo, $taskId, $playerFinishTaskInfo, $playerId, $expireTime);
                }

            }

            $playerFreshTimes = Dao("Game_PlayerActiveFreshTaskTimes")->find('batch_no = ? and player_id = ?', array($batchNo, $playerId), 'fresh_num');
            if(!empty($playerFreshTimes)) {
                Redis('ActiveSystem')->setPlayerFreshTimes($batchNo, $playerFreshTimes, $playerId, $expireTime);
            }

        }


        //获取玩家领取等级奖励列表
        $playerReceivedList = Dao("Game_PlayerActiveReceivedReward")->query('batch_no = ? and player_id = ?', array($monthBatchNo, $playerId), 'level_id, is_receive, create_time');
        foreach ($playerReceivedList as $info) {
            $updateData = array(
                'is_receive' => $info['is_receive'],
                'create_time' => $info['create_time'],
            );
            Redis('ActiveSystem')->addReceivedLevelReward($monthBatchNo, $info['level_id'], $updateData, $playerId, $expireTime);
        }

        $this->commitMulti();
    }
}