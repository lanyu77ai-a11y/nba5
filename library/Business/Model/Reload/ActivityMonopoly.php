<?php
class Model_Reload_ActivityMonopoly extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $nowTime = tt_time();
        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_TYPE_MONOPOLY);
        if(!empty($activityList)) {
            foreach ($activityList as $staticActivityInfo) {
                if ($nowTime < $staticActivityInfo['start_time'] || $nowTime > $staticActivityInfo['reward_end_time']) {
                    continue;
                }
                $batchNo = date('Ymd', $staticActivityInfo['start_time']);
                $key = tt_create_rkey(array(Model_Redis_ActivityMonopoly::PLAYER_ACTIVITY_MONOPOLY, $staticActivityInfo['id'], $batchNo, $playerId));
                $this->redis->expireAt($key, $expireTime);

                //玩家重置次数
                $playerMonopolyInfo = Redis('ActivityMonopoly')->getPlayerMonopoly($staticActivityInfo['id'], $batchNo, $playerId, array('reset_times', 'all_floor_num', 'move_num'));
                $resetTimes = (int)$playerMonopolyInfo['reset_times'];

                $key = tt_create_rkey(array(Model_Redis_ActivityMonopoly::PLAYER_ACTIVITY_MONOPOLY_CURRENT, $staticActivityInfo['id'], $batchNo, $resetTimes, $playerId));
                $this->redis->expireAt($key, $expireTime);

                $playerCurrentDetailInfo = Redis('ActivityMonopoly')->getPlayerCurrentMonopoly($staticActivityInfo['id'], $batchNo, $resetTimes, $playerId);
                $moveNum = $playerCurrentDetailInfo['move_num'] ?? 0;

                $key = tt_create_rkey(array(Model_Redis_ActivityMonopoly::PLAYER_ACTIVITY_MONOPOLY_DETAIL, $staticActivityInfo['id'], $batchNo, $playerId, $moveNum));
                $this->redis->expireAt($key, $expireTime);

                $monopolyInfo = Static_Data::getMonopolyInfo($staticActivityInfo['id']);
                if(!empty($monopolyInfo)) {
                    $monopolyDetailList = Static_Data::getMonopolyDetailList($monopolyInfo['id']);
                    if(!empty($monopolyDetailList)) {
                        foreach ($monopolyDetailList as $monopolyDetailId => $weight) {
                            $playerMonopolyLevel = Redis('ActivityMonopoly')->getPlayerMonopolyLevel($staticActivityInfo['id'], $batchNo, $resetTimes, $monopolyDetailId, $playerId);
                            if(!empty($playerMonopolyLevel)) {
                                $key = tt_create_rkey(array(Model_Redis_ActivityMonopoly::PLAYER_ACTIVITY_MONOPOLY_DETAIL_LEVEL, $staticActivityInfo['id'], $batchNo, $resetTimes, $playerId, $monopolyDetailId));
                                $this->redis->expireAt($key, $expireTime);
                            }

                        }
                    }

                }

                $pointsRewardList = Static_Data::getPointsRewardList(Constant_Param::ACTIVITY_MONOPOLY_POINTS_TYPE, $staticActivityInfo['id']);

                foreach ($pointsRewardList as $pointsRewardId) {
                    $hasReceived = Redis('ActivityMonopoly')->getPlayerReceivedMonopolyReward($staticActivityInfo['id'], $batchNo, $playerId, $pointsRewardId);
                    if(!empty($hasReceived)) {
                        $key = tt_create_rkey(array(Model_Redis_ActivityMonopoly::PLAYER_ACTIVITY_MONOPOLY_REWARD, $staticActivityInfo['id'], $batchNo, $playerId, $pointsRewardId));
                        $this->redis->expireAt($key, $expireTime);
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
     * @throws Exception
     */
    public function reload($playerId, $expireTime){
        $nowTime = tt_time();
        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_TYPE_MONOPOLY);
        if(!empty($activityList)) {
            foreach ($activityList as $staticActivityInfo) {
                if ($nowTime < $staticActivityInfo['start_time'] || $nowTime > $staticActivityInfo['reward_end_time']) {
                    continue;
                }
                $batchNo = date('Ymd', $staticActivityInfo['start_time']);
                $info = Dao("Game_PlayerActivityMonopoly")->find('activity_id = ? and batch_no = ? and player_id = ? ', array($staticActivityInfo['id'], $batchNo, $playerId));
                if(!empty($info)) {
                    unset($info['id']);
                    $resetTimes = (int)$info['reset_times'];
                    Redis('ActivityMonopoly')->reloadPlayerMonopoly($staticActivityInfo['id'], $batchNo, $playerId, $info, $expireTime);
                    $currentInfo = Dao("Game_PlayerActivityMonopolyCurrent")->find('activity_id = ? and batch_no = ? and reset_times = ? and player_id = ? ', array($staticActivityInfo['id'], $batchNo, $resetTimes, $playerId));
                    unset($currentInfo['id']);
                    Redis('ActivityMonopoly')->reloadPlayerCurrentMonopoly($staticActivityInfo['id'], $batchNo, $resetTimes, $playerId, $currentInfo, $expireTime);

                    $levelList = Dao("Game_PlayerActivityMonopolyDetailLevel")->query('activity_id = ? and batch_no = ? and reset_times = ? and player_id = ? ', array($staticActivityInfo['id'], $batchNo, $resetTimes, $playerId));
                    if(!empty($levelList)) {
                        foreach ($levelList as $levelInfo) {
                            unset($levelInfo['id']);
                            Redis('ActivityMonopoly')->reloadPlayerMonopolyLevel($staticActivityInfo['id'], $batchNo, $resetTimes, $levelInfo['monopoly_detail_id'], $playerId, $levelInfo, $expireTime);
                        }
                    }

                    $receiveList = Dao("Game_PlayerActivityMonopolyReward")->query('activity_id = ? and batch_no = ? and player_id = ? ', array($staticActivityInfo['id'], $batchNo, $playerId));
                    if(!empty($receiveList)) {
                        foreach ($receiveList as $receiveInfo) {
                            unset($receiveInfo['id']);
                            Redis('ActivityMonopoly')->addPlayerReceivedMonopolyReward($staticActivityInfo['id'], $batchNo, $playerId, $receiveInfo['points_id'], $receiveInfo, $expireTime);
                        }
                    }

                }
            }
        }
        $this->commitMulti();
        return true;
    }

}
