<?php
//月签到活动
class Model_Reload_MonthSign extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $monthSignIds = $this->getMonthSignActivityIds($playerId);
        if(!empty($monthSignIds)){
            foreach ($monthSignIds as $monthSignActivityId=>$detailIds) {
                $playerSignInfo = Redis('MonthSign')->getPlayerMonthSign($playerId, $monthSignActivityId, array('login_num'));
                if(!empty($playerSignInfo['login_num'])){
                    $signKey = tt_create_rkey([Model_Redis_MonthSign::TABLE_PLAYER_MONTH_SIGN, $playerId, $monthSignActivityId]);
                    $this->redis->expireAt($signKey, $expireTime);
                    foreach ($detailIds as $detailId){
                        $signDetail = Redis('MonthSign')->getPlayerMonthSignDay($playerId, $monthSignActivityId, $detailId);
                        if(!empty($signDetail)){
                            $signDetailKey = tt_create_rkey([Model_Redis_MonthSign::TABLE_PLAYER_MONTH_SIGN_DAY, $playerId, $monthSignActivityId, $detailId]);
                            $this->redis->expireAt($signDetailKey, $expireTime);
                        }
                    }
                }
            }
            $this->commitMulti();
        }
        return true;
    }

    /**
     * 获取所有月签到活动id
     * @return mixed|null
     * @throws Exception
     */
    private function getMonthSignActivityIds($playerId){
        $monthSignActivitys = $this->getData('month_sign_activity_ids');
        if(empty($monthSignActivitys)){
            $monthSignActivitys = array();
            $monthSignActivityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_TYPE_MONTH_SIGN);
            if(!empty($monthSignActivityList)){
                foreach ($monthSignActivityList as $info){
                    $ordinary = Static_Data::getMonthSignList($info['id'], Model_User_MonthSign::MONTH_SING_DAY_TYPE);//普通奖励
                    $ids = array_column($ordinary, "id");
                    $cumulative = Static_Data::getMonthSignList($info['id'], Model_User_MonthSign::MONTH_SING_ACCRUE_TYPE);//累计奖励
                    $cumIds = array_column($cumulative, "id");
                    $monthSignActivitys[$info['id']] = array_merge($ids, $cumIds);
                }
            }
            $this->setData('month_sign_activity_ids', $monthSignActivitys);
        }
        return $monthSignActivitys;
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime){
        $monthSignIds = $this->getMonthSignActivityIds($playerId);
        if($monthSignIds){
            $activityIds = array_keys($monthSignIds);
            $playerSignList = Dao("Game_PlayerMonthSign")->query('player_id = ? and activity_id in ( '.implode(',',$activityIds).') ', array($playerId));
            if (!empty($playerSignList)) {
                foreach ($playerSignList as $info) {
                    $saveInfo = $info;
                    unset($saveInfo['id']);
                    Redis('MonthSign')->setPlayerMonthSign($playerId, $info['activity_id'], $saveInfo, $expireTime);
                    if(!empty($info['unlock_time'])){
                        Redis('MonthSign')->addUnlockPlayerList($info['activity_id'], $playerId, $info['unlock_time'], 0);
                    }
                    $playerSignDetailList = Dao("Game_PlayerMonthSignDay")->query('player_id = ? and activity_id = ?', array($playerId, $info['activity_id']));
                    if (!empty($playerSignDetailList)) {
                        foreach ($playerSignDetailList as $detail) {
                            $saveDetail = $detail;
                            unset($saveDetail['id']);
                            Redis('MonthSign')->setPlayerMonthSignDay($playerId, $detail['activity_id'], $detail['month_sign_id'], $saveDetail, $expireTime);
                        }
                    }
                    $this->commitMulti();
                }
            }
        }
    }

}
