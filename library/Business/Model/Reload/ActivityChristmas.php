<?php
class Model_Reload_ActivityChristmas extends Model_Reload_Base {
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

                //圣诞大战活动玩家投票领奖详情
                $christmasNpcList = Static_Data::getActivityChristmasNpcList($activityId);
                foreach ($christmasNpcList as $npcId => $scoreImage) {
                    $key = tt_create_rkey(array(Model_Redis_ActivityChristmas::PLAYER_ACTIVITY_CHRISTMAS, $activityId, $batchNo, $playerId, $npcId));
                    if($this->redis->exists($key)) {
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


                //圣诞大战活动玩家投票领奖详情
                $playerChristmasList = Dao("Game_PlayerActivityChristmas")->query('activity_id = ? and batch_no = ? and player_id = ?', array($activityId, $batchNo, $playerId));
                if(!empty($playerChristmasList)) {
                    foreach ($playerChristmasList as $playerChristmasInfo) {
                        unset($playerChristmasInfo['id']);
                        $redis->reloadPlayerActivityChristmas($activityId, $batchNo, $playerId, $playerChristmasInfo['npc_id'], $playerChristmasInfo, $expireTime);
                    }
                }

            }
        }

        $this->commitMulti();
        return true;
    }

}
