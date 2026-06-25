<?php
class Model_Reload_ActivityGather extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     */
    public function expired($playerId, $expireTime) {
        $nowTime = tt_time();
        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_GATHER);
        if(!empty($activityList)) {
            foreach ($activityList as $staticActivityInfo) {
                if ($nowTime < $staticActivityInfo['start_time'] || $nowTime > $staticActivityInfo['reward_end_time']) {
                    continue;
                }
                $activityId = $staticActivityInfo['id'];
                $batchNo = date('Ymd', $staticActivityInfo['start_time']);

                //收集活动玩家收集信息
                $key = tt_create_rkey(array(Model_Redis_ActivityGather::PLAYER_ACTIVITY_GATHER_DETAIL, $activityId, $batchNo, $playerId));
                $this->redis->expireAt($key, $expireTime);

                //玩家收集详情
                foreach (array(Constant_Param::COMMON_CARD_TYPE, Constant_Param::COACH_CARD_TYPE) as $type) {
                    $key = tt_create_rkey(array(Model_Redis_ActivityGather::PLAYER_ACTIVITY_GATHER_LIST, $activityId, $batchNo, $playerId, $type));
                    $this->redis->expireAt($key, $expireTime);

                    //单张卡数量领奖
                    $gatherCardRewardList = Static_Data::getActivityGatherCardRewardList($activityId, $type);
                    foreach ($gatherCardRewardList as $cardId => $gatherCardRewardIds) {
                        foreach ($gatherCardRewardIds as $gatherCardRewardId) {
                            $key = tt_create_rkey(array(Model_Redis_ActivityGather::PLAYER_ACTIVITY_GATHER_CARD_REWARD, $activityId, $batchNo, $playerId, $gatherCardRewardId));
                            $this->redis->expireAt($key, $expireTime);
                        }
                    }
                }

                $gatherRewardList = Static_Data::getActivityGatherReward($activityId);
                foreach ($gatherRewardList as $gatherRewardInfo) {
                    $key = tt_create_rkey(array(Model_Redis_ActivityGather::PLAYER_ACTIVITY_GATHER_REWARD, $activityId, $batchNo, $playerId, $gatherRewardInfo['id']));
                    $this->redis->expireAt($key, $expireTime);
                }

                //组合收集奖励
                $staticCardUnionRewardList = Static_Data::getActivityGatherCardUnionRewardList($activityId);
                if (!empty($staticCardUnionRewardList)) {
                    foreach ($staticCardUnionRewardList as $staticCardUnionRewardRow) {
                        $key = tt_create_rkey(array(Model_Redis_ActivityGather::PLAYER_ACTIVITY_GATHER_CARD_UNION_REWARD, $activityId, $batchNo, $playerId, $staticCardUnionRewardRow['id']));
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
     */
    public function reload($playerId, $expireTime){

        /** @var Model_Redis_Stage $redisStage */
        $redis = Redis('ActivityGather');
        $nowTime = tt_time();
        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_GATHER);
        if(!empty($activityList)) {
            foreach ($activityList as $staticActivityInfo) {
                if ($nowTime < $staticActivityInfo['start_time'] || $nowTime > $staticActivityInfo['reward_end_time']) {
                    continue;
                }
                $activityId = $staticActivityInfo['id'];
                $batchNo = date('Ymd', $staticActivityInfo['start_time']);


                //玩家收集详情
                $playerGatherList = Dao("Game_PlayerActivityGather")->query('activity_id = ? and batch_no = ? and player_id = ?', array($activityId, $batchNo, $playerId));
                if(!empty($playerGatherList)) {
                    foreach ($playerGatherList as $playerGatherInfo) {
                        //新增的num字段 兼容之前的数据
                        $playerGatherInfo['num'] = empty($playerGatherInfo['num']) ? 1 : $playerGatherInfo['num'];
                        $redis->addPlayerGatherCardList($activityId, $batchNo, $playerId, $playerGatherInfo['type'], $playerGatherInfo['card_id'], $playerGatherInfo['num'], $expireTime);
                    }
                }

                //收集奖励领奖
                $playerGatherRewardList = Dao("Game_PlayerActivityGatherReward")->query('activity_id = ? and batch_no = ? and player_id = ?', array($activityId, $batchNo, $playerId));
                if(!empty($playerGatherRewardList)) {
                    foreach ($playerGatherRewardList as $playerGatherRewardInfo) {
                        $redis->addPlayerGatherReward($activityId, $batchNo, $playerId, $playerGatherRewardInfo['gather_reward_id'], array('create_time' => $playerGatherRewardInfo['create_time']), $expireTime);
                    }
                }

                //单张卡数量领奖
                $playerGatherRewardList = Dao("Game_PlayerActivityGatherCardReward")->query('activity_id = ? and batch_no = ? and player_id = ?', array($activityId, $batchNo, $playerId));
                if(!empty($playerGatherRewardList)) {
                    foreach ($playerGatherRewardList as $playerGatherRewardInfo) {
                        $redis->addPlayerGatherCardReward($activityId, $batchNo, $playerId, $playerGatherRewardInfo['gather_card_reward_id'], array('create_time' => $playerGatherRewardInfo['create_time']), $expireTime);
                    }
                }

                //收集活动玩家指定多张卡牌收集奖励
                $playerGatherUnionRewardList = Dao("Game_PlayerActivityGatherCardUnionReward")->query('activity_id = ? and batch_no = ? and player_id = ?', array($activityId, $batchNo, $playerId));
                if(!empty($playerGatherUnionRewardList)) {
                    foreach ($playerGatherUnionRewardList as $playerGatherUnionRewardInfo) {
                        $redis->reloadPlayerActivityGatherCardUnionRewardInfo($activityId, $batchNo, $playerId, $playerGatherUnionRewardInfo['union_reward_id'], array('create_time' => $playerGatherUnionRewardInfo['create_time']), $expireTime);
                    }
                }

                //收集活动玩家收集信息
                $playerGatherDetailList = Dao("Game_PlayerActivityGatherDetail")->query('activity_id = ? and batch_no = ? and player_id = ?', array($activityId, $batchNo, $playerId));
                if(!empty($playerGatherDetailList)) {
                    foreach ($playerGatherDetailList as $playerGatherDetailInfo) {
                        unset($playerGatherDetailInfo['id']);
                        $redis->reloadPlayerActivityGatherDetailInfo($activityId, $batchNo, $playerId, $playerGatherDetailInfo, $expireTime);
                    }
                }
            }
        }

        $this->commitMulti();
        return true;
    }

}
