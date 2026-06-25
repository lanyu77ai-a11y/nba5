<?php
class Model_Reload_ActivityUnionTrain extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $activityList = $this->getActivityUnionTrain();
        if (!empty($activityList['list'])){
            foreach ($activityList['list'] as $row){
                //玩家联合特训表
                $key = tt_create_rkey(array(Model_Redis_ActivityUnionTrain::PLAYER_ACTIVITY_UNION_TRAIN_KEY, $playerId, $row['activity_id'], $row['batch_no']));
                $this->redis->expireAt($key, $expireTime);
            }
        }
        $this->commitMulti();
    }

    /**
     * @desc 获取有效期内活动闯关
     * @return mixed|null
     * @throws Exception
     */
    private function getActivityUnionTrain(){
        $activityList = $this->getData('union_train_activity_ids');
        if(empty($activityList)){
            $activityList = array();
            $staticActivityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_UNION_TRAIN);
            if(!empty($staticActivityList)){
                foreach ($staticActivityList as $activityInfo){
                    $data = array('activity_id' => $activityInfo['id'], 'batch_no' => date('Ymd', $activityInfo['start_time']));

                    $activityList['list'][] = $data;
                    $activityList['activity_ids'][] = $activityInfo['id'];
                }
            }
            $this->setData('union_train_activity_ids', $activityList);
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
        /** @var Model_Redis_ActivityUnionTrain $redisActivityUnionTrain */
        $redisActivityUnionTrain = Redis('ActivityUnionTrain');

        $activityList = $this->getActivityUnionTrain();
        if (!empty($activityList['activity_ids'])){
            $activityIdStr = implode(',', $activityList['activity_ids']);

            //玩家联合特训表
            $playerActivityUnionTrainList = Dao("Game_PlayerActivityUnionTrain")->query('player_id = ? AND activity_id IN ( '.$activityIdStr.' )', array($playerId));
            if (!empty($playerActivityUnionTrainList)) {
                foreach ($playerActivityUnionTrainList as $info) {
                    $saveInfo = $info;
                    unset($saveInfo['id']);
                    $redisActivityUnionTrain->reloadPlayerActivityUnionTrainInfo($playerId, $info['activity_id'], $info['period'], $saveInfo, $expireTime);
                }
                $this->commitMulti();
            }
        }

        return true;
    }

}
