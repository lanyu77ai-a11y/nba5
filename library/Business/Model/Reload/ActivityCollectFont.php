<?php
class Model_Reload_ActivityCollectFont extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     */
    public function expired($playerId, $expireTime) {
        $nowTime = tt_time();
        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_COLLECT_FONT);
        if(!empty($activityList)) {
            foreach ($activityList as $staticActivityInfo) {
                if ($nowTime < $staticActivityInfo['start_time'] || $nowTime > $staticActivityInfo['reward_end_time']) {
                    continue;
                }
                $activityId = $staticActivityInfo['id'];
                $batchNo = date('Ymd', $staticActivityInfo['start_time']);

                $staticFontList = Static_Data::getActivityCollectFontList($activityId);
                foreach ($staticFontList as $collectFontId) {
                    $key = tt_create_rkey(array(Model_Redis_ActivityCollectFont::PLAYER_ACTIVITY_COLLECT_FONT, $activityId, $batchNo, $playerId, $collectFontId));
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
        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_COLLECT_FONT);
        if(!empty($activityList)) {
            foreach ($activityList as $staticActivityInfo) {
                if ($nowTime < $staticActivityInfo['start_time'] || $nowTime > $staticActivityInfo['reward_end_time']) {
                    continue;
                }
                $activityId = $staticActivityInfo['id'];
                $batchNo = date('Ymd', $staticActivityInfo['start_time']);

                $playerCollectFontList = Dao("Game_PlayerActivityCollectFont")->query('activity_id = ? and batch_no = ? and player_id = ?', array($activityId, $batchNo, $playerId));
                if(!empty($playerCollectFontList)) {
                    foreach ($playerCollectFontList as $playerCollectFontInfo) {
                        $redis->reloadPlayerCollectExchange($activityId, $batchNo, $playerId, $playerCollectFontInfo['collect_font_id'], array('num' => $playerCollectFontInfo['num'], 'create_time' => $playerCollectFontInfo['create_time']), $expireTime);
                    }
                }

            }
        }

        $this->commitMulti();
        return true;
    }

}
