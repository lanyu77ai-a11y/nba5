<?php
class Model_Reload_ActivityInvest extends Model_Reload_Base {
    /**
     * 登录加载(缓存延期)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $investActivitys = $this->getInvestActivity();
        if(!empty($investActivitys)){
            foreach ($investActivitys as $activityId =>$typeList){
                foreach ($typeList as $type =>$subTypeList){
                    foreach ($subTypeList as $subType){
                        $playerInvestDetail = Redis('ActivityInvest')->getPlayerActivityTypeInvest($playerId, $activityId, $type, $subType);
                        if(!empty($playerInvestDetail['buy_time']) || !empty($playerInvestDetail['reward_time']) || !empty($playerInvestDetail['buy_num'])){
                            $playerInvestDetailkey = tt_create_rkey(array(Model_Redis_ActivityInvest::TABLE_PLAYER_ACTIVITY_INVEST, $playerId, $activityId, $type, $subType));
                            $this->redis->expireAt($playerInvestDetailkey, $expireTime);
                        }
                    }
                }
            }
            $this->commitMulti();
        }
    }

    /**
     * 获取商业投资活动信息
     * @return mixed|null
     * @throws Exception
     */
    private function getInvestActivity(){
        $investActivitys = $this->getData('invest_activity_ids');
        if(empty($investActivitys)){
            $investActivitys = array();
            $investActivityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_INVEST);
            if(!empty($investActivityList)){
                foreach ($investActivityList as $info){
                    $investActivitys[$info['id']][Model_User_ActivityInvest::INVEST_TYPE_BUSINESS] = Static_Data::getActivityInvestList($info['id'], Model_User_ActivityInvest::INVEST_TYPE_BUSINESS);
                    $investActivitys[$info['id']][Model_User_ActivityInvest::INVEST_TYPE_RISK] = Static_Data::getActivityInvestList($info['id'], Model_User_ActivityInvest::INVEST_TYPE_RISK);
                }
            }
            $this->setData('invest_activity_ids', $investActivitys);
        }
        return $investActivitys;
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime){
        $investActivitys = $this->getInvestActivity();
        if($investActivitys){
            $activityIds = array_keys($investActivitys);
            $activityIdStr = implode(',', $activityIds);
            $playerInvestList = Dao("Game_Player")->querySql("SELECT *  FROM `player_activity_invest` WHERE player_id = $playerId AND activity_id IN ( $activityIdStr )");
            if (!empty($playerInvestList)) {
                foreach ($playerInvestList as $info) {
                    $saveInfo = $info;
                    unset($saveInfo['id']);
                    Redis('ActivityInvest')->setPlayerActivityTypeInvest($playerId, $info['activity_id'], $info['type'], $info['sub_type'], $saveInfo, $expireTime);
                }
                $this->commitMulti();
            }
        }
    }


}
