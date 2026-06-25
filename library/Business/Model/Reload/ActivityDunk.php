<?php
class Model_Reload_ActivityDunk extends Model_Reload_Base {
    /**
     * 登录加载(缓存延期)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $nowTime = tt_time();
        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_DUNK);
        if(!empty($activityList)) {
            foreach ($activityList as $staticActivityInfo) {
                if ($nowTime < $staticActivityInfo['start_time'] || $nowTime > $staticActivityInfo['reward_end_time']) {
                    continue;
                }

                $batchNo = date('Ymd',$staticActivityInfo["start_time"]);
                $key = tt_create_rkey(array(Model_Redis_ActivityDunk::PLAYER_ACTIVITY_DUNK, $playerId, $staticActivityInfo['id'], $batchNo));
                $this->redis->expireAt($key, $expireTime);

                $list = Dao("Game_PlayerActivityDunkDetail")->query('player_id = ? and activity_id = ? and batch_no = ? ', array($playerId, $staticActivityInfo['id'], $batchNo));
                if(!empty($list)) {
                    foreach ($list as $info) {
                        $id = $info['id'];
                        unset($info['id']);
                        Redis('ActivityDunk')->setPlayerDunkDetail($id, $info, $expireTime);
                    }
                }

            }
        }
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime){
        $nowTime = tt_time();
        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_DUNK);
        if(!empty($activityList)) {
            foreach ($activityList as $staticActivityInfo) {
                if ($nowTime < $staticActivityInfo['start_time'] || $nowTime > $staticActivityInfo['reward_end_time']) {
                    continue;
                }

                $batchNo = date('Ymd',$staticActivityInfo["start_time"]);
                $info = Dao("Game_PlayerActivityDunk")->find('player_id = ? and activity_id = ? and batch_no = ?', array($playerId, $staticActivityInfo['id'], $batchNo));
                if(!empty($info)) {
                    unset($info['id']);
                    Redis('ActivityDunk')->reloadPlayerDunkPeriod($staticActivityInfo['id'], $batchNo, $playerId, $info, $expireTime);
                }

                $detailList = Dao("Game_PlayerActivityDunkDetail")->query('player_id = ? and activity_id = ? and batch_no = ? ', array($playerId, $staticActivityInfo['id'], $batchNo));
                if(!empty($detailList)) {
                    foreach ($detailList as $detailInfo) {
                        $id = $detailInfo['id'];
                        unset($detailInfo['id']);
                        Redis('ActivityDunk')->setPlayerDunkDetail($id, $info, $expireTime);
                    }
                }

            }
        }
    }

}
