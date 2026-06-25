<?php
class Model_Reload_ActivityTeamDefense extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     */
    public function expired($playerId, $expireTime) {
        $nowTime = tt_time();
        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE);
        $date = date('Ymd');
        if(!empty($activityList)) {
            foreach ($activityList as $staticActivityInfo) {
                if ($nowTime < $staticActivityInfo['start_time'] || $nowTime > $staticActivityInfo['reward_end_time']) {
                    continue;
                }
                $activityId = $staticActivityInfo['id'];
                $batchNo = date('Ymd', $staticActivityInfo['start_time']);
                //玩家球队保卫战详情
                $key = tt_create_rkey(array(Model_Redis_ActivityTeamDefense::PLAYER_ACTIVITY_TEAM_DEFENSE_STAGE, $activityId, $batchNo, $playerId));
                if($this->redis->exists($key)) {
                    //获取玩家关卡信息
                    $playerStageInfo = Redis('ActivityTeamDefense')->getPlayerTeamDefenseInfo($activityId, $batchNo, $playerId, array('on_hook_period', 'on_hook_fixed_period'));
                    $this->redis->expireAt($key, $expireTime);
                }

                //玩家球队保卫位置卡牌升级详情列表
                for ($pos = 1; $pos <= Model_User_Lineup::MAX_POS; $pos++) {
                    $key = tt_create_rkey(array(Model_Redis_ActivityTeamDefense::PLAYER_TEAM_DEFENSE_POS_LEVEL, $activityId, $batchNo, $playerId, $pos));
                    if($this->redis->exists($key)) {
                        $this->redis->expireAt($key, $expireTime);
                    }
                }

                //19球队保卫积分奖励 20开启宝箱数量
                foreach(array('score_reward_info' => Constant_Param::ACTIVITY_TEAM_DEFENSE_SCORE_TYPE, 'open_box_num' => Constant_Param::ACTIVITY_TEAM_DEFENSE_OPEN_BOX_NUM_TYPE) as $key => $type) {
                    $pointsRewardList = Static_Data::getPointsRewardList($type, $batchNo);
                    foreach ($pointsRewardList as $pointsId) {
                        $key = tt_create_rkey(array(Model_Redis_ActivityTeamDefense::PLAYER_ACTIVITY_TEAM_DEFENSE_POINTS_REWARD, $activityId, $batchNo, $playerId, $pointsId));
                        if($this->redis->exists($key)) {
                            $this->redis->expireAt($key, $expireTime);
                        }
                    }
                }

                $key = tt_create_rkey(array(Model_Redis_ActivityTeamDefense::PLAYER_ACTIVITY_TEAM_DEFENSE_CHALLENGE_INFO, $activityId, $batchNo, $date, $playerId));
                $this->redis->expireAt($key, $expireTime);

                //玩家关卡挂机表
                if (!empty($playerStageInfo['on_hook_period'])){
                    $playerStageOnHookList = Redis('ActivityTeamDefense')->getPlayerActivityTeamDefenseOnHookList($activityId, $batchNo, $playerId, $playerStageInfo['on_hook_period']);
                    if (!empty($playerStageOnHookList)){
                        $key = tt_create_rkey(array(Model_Redis_ActivityTeamDefense::PLAYER_ACTIVITY_TEAM_DEFENSE_HOOK_LIST_KEY, $activityId, $batchNo, $playerId, $playerStageInfo['on_hook_period']));
                        if($this->redis->exists($key)) {
                            $this->redis->expireAt($key, $expireTime);
                        }

                        foreach ($playerStageOnHookList as $onHookStartTime => $stageId){
                            $key = tt_create_rkey(array(Model_Redis_ActivityTeamDefense::PLAYER_ACTIVITY_TEAM_DEFENSE_HOOK_KEY, $activityId, $batchNo, $playerId, $onHookStartTime));
                            $this->redis->expireAt($key, $expireTime);
                        }
                        $this->commitMulti();
                    }
                }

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

        $redis = Redis('ActivityTeamDefense');
        $nowTime = tt_time();
        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE);
        if(!empty($activityList)) {
            foreach ($activityList as $staticActivityInfo) {
                if ($nowTime < $staticActivityInfo['start_time'] || $nowTime > $staticActivityInfo['reward_end_time']) {
                    continue;
                }
                $activityId = $staticActivityInfo['id'];
                $batchNo = date('Ymd', $staticActivityInfo['start_time']);

                //玩家球队保卫战详情
                $playerStageInfo = Dao("Game_PlayerActivityTeamDefense")->find('activity_id = ? and batch_no = ? and player_id = ?', array($activityId, $batchNo, $playerId));
                if(!empty($playerStageInfo)) {
                    unset($playerStageInfo['id']);
                    $redis->reloadPlayerTeamDefenseInfo($activityId, $batchNo, $playerId, $playerStageInfo, $expireTime);
                }

                for ($pos = 1; $pos <= Model_User_Lineup::MAX_POS; $pos++) {
                    $playerStageCardsInfo = Dao("Game_PlayerActivityTeamDefenseLevel")->find('activity_id = ? and batch_no = ? and player_id = ? and pos = ?', array($activityId, $batchNo, $playerId, $pos));
                    if(!empty($playerStageCardsInfo)) {
                        unset($playerStageCardsInfo['id']);
                        $redis->addPlayerUpdateCards($activityId, $batchNo, $playerId, $pos, $playerStageCardsInfo, $expireTime);
                    }
                }

                $playerStagePointsRewardList = Dao("Game_PlayerActivityTeamDefensePointsReward")->query('activity_id = ? and batch_no = ? and player_id = ?', array($activityId, $batchNo, $playerId));
                if(!empty($playerStagePointsRewardList)) {
                    foreach ($playerStagePointsRewardList as $playerStagePointsRewardInfo) {
                        unset($playerStagePointsRewardInfo['id']);
                        $redis->reloadPlayerDefenseReceivedReward($activityId, $batchNo, $playerId, $playerStagePointsRewardInfo['points_id'], $playerStagePointsRewardInfo, $expireTime);
                    }
                }

                $playerStageDateInfo = Dao("Game_PlayerActivityTeamDefenseChallengeDetail")->find('activity_id = ? and batch_no = ? and player_id = ?', array($activityId, $batchNo, $playerId));
                if(!empty($playerStageDateInfo)) {
                    unset($playerStageDateInfo['id']);
                    $redis->reloadPlayerChallengeDateInfo($activityId, $batchNo, $playerStageDateInfo, $playerId, $expireTime);
                }

                //玩家关卡挂机表
                if (!empty($playerStageInfo['on_hook_period'])){
                    $playerStageOnHookList = Dao("Game_PlayerActivityTeamDefenseHook")->query('activity_id = ? and batch_no = ? and player_id = ? AND hook_start_time >= ? ', array($activityId, $batchNo, $playerId, $playerStageInfo['on_hook_period']));
                    if(!empty($playerStageOnHookList)){
                        foreach ($playerStageOnHookList as $playerStageOnHookInfo){
                            unset($playerStageOnHookInfo['id']);
                            //添加玩家关卡挂机列表
                            $redis->addPlayerActivityTeamDefenseOnHookList($activityId, $batchNo, $playerId, $playerStageInfo['on_hook_period'], $playerStageOnHookInfo['stage_id'], $playerStageOnHookInfo['hook_start_time'], $expireTime);
                        }
                        $this->commitMulti();
                    }
                }
            }
        }

        $this->commitMulti();
        return true;
    }

}
