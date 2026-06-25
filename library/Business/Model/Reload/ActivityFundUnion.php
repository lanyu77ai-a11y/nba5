<?php
class Model_Reload_ActivityFundUnion extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $activityList = $this->getActivityData();
        if (!empty($activityList['list'])){
            foreach ($activityList['list'] as $row){

                if (!empty($row['fund_union_list'])){
                    foreach ($row['fund_union_list'] as $passport){
                        $key = tt_create_rkey([Model_Redis_ActivityFundUnion::PLAYER_ACTIVITY_FUND_UNION_KEY, $playerId, $row['activity_id'], $row['batch_no'], $passport['fund_union_id']]);
                        $this->redis->expireAt($key, $expireTime);

                        if (!empty($passport['detail_list'])){
                            foreach ($passport['detail_list'] as $detail){
                                $key = tt_create_rkey([Model_Redis_ActivityFundUnion::PLAYER_ACTIVITY_FUND_UNION_REWARD_KEY, $playerId, $row['activity_id'], $row['batch_no'], $passport['fund_union_id'], $detail['id']]);
                                $this->redis->expireAt($key, $expireTime);
                            }
                        }
                    }
                }
            }
        }
        $this->commitMulti();
    }

    /**
     * @desc 获取有效期内活动
     * @return mixed|null
     * @throws Exception
     */
    private function getActivityData(){
        $activityList = $this->getData('fund_union_activity_ids');
        if(empty($activityList)){
            $activityList = array();
            $staticActivityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_TYPE_FUND_UNION);
            if(!empty($staticActivityList)){
                foreach ($staticActivityList as $activityInfo){
                    $data = array('activity_id' => $activityInfo['id'], 'batch_no' => date('Ymd', $activityInfo['start_time']));
                    //获取基金合集列表
                    $fundUnionTypeList = Static_Data::getActivityFundUnionTypeByActivityId($activityInfo['id']);
                    if (!empty($fundUnionTypeList)) {
                        foreach ($fundUnionTypeList as $fundUnionTypeRow) {
                            $activityFundUnionList = Static_Data::getActivityFundUnionList($activityInfo['id'], $fundUnionTypeRow['type']);
                            if (!empty($activityFundUnionList)){
                                foreach ($activityFundUnionList as $row){
                                    $fundUnionData = array(
                                        'fund_union_id' => $row['id'],
                                        'detail_list'   => Static_Data::getActivityFundUnionDetailList($row['id']),
                                    );
                                    $data['fund_union_list'][] = $fundUnionData;
                                }
                            }
                        }
                    }

                    $activityList['list'][] = $data;
                    $activityList['activity_ids'][] = $activityInfo['id'];
                }
            }
            $this->setData('fund_union_activity_ids', $activityList);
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
        /** @var Model_Redis_ActivityFundUnion $redisActivityFundUnion */
        $redisActivityFundUnion = Redis('ActivityFundUnion');

        $activityList = $this->getActivityData();
        if (!empty($activityList['activity_ids'])){
            $activityIdStr = implode(',', $activityList['activity_ids']);

            $playerFundUnionList = Dao("Game_PlayerActivityFundUnion")->query('player_id = ? and activity_id IN ( '.$activityIdStr.' )', array($playerId));
            if (!empty($playerFundUnionList)) {
                foreach ($playerFundUnionList as $info) {
                    $saveInfo = $info;
                    unset($saveInfo['id']);
                    $redisActivityFundUnion->reloadPlayerActivityFundUnionInfo($playerId, $info['activity_id'], $info['batch_no'], $info['fund_union_id'], $saveInfo, $expireTime);
                }
                $this->commitMulti();
            }

            $playerFundUnionRewardList = Dao("Game_PlayerActivityFundUnionReward")->query('player_id = ? and activity_id IN ( '.$activityIdStr.' )', array($playerId));
            if (!empty($playerFundUnionRewardList)) {
                foreach ($playerFundUnionRewardList as $info) {
                    $saveInfo = $info;
                    unset($saveInfo['id']);
                    $redisActivityFundUnion->reloadPlayerActivityFundUnionRewardInfo($playerId, $info['activity_id'], $info['batch_no'], $info['fund_union_id'], $info['detail_id'], $saveInfo, $expireTime);
                }
                $this->commitMulti();
            }
        }

        return true;
    }

}
