<?php
class Model_Reload_ActivityStagePassport extends Model_Reload_Base {
    /**
     * 登录加载(缓存延期)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        //通行证奖励
        $staticActivityInfo = M("User_Activity")->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_STAGE_PASSPORT);
        if(!empty($staticActivityInfo)) {
            $passportCategoryList = json_decode($staticActivityInfo['arg'], true);
            foreach ($passportCategoryList as $categoryId => $categoryInfo) {
                $passportList = Static_Data::getActivityStagePassportList($categoryId);
                foreach ($passportList as $id) {
                    $key = tt_create_rkey(array(Model_Redis_ActivityStagePassport::PLAYER_ACTIVITY_STAGE_PASSPORT_REWARD, $staticActivityInfo['id'], $staticActivityInfo['batch_no'], $playerId, $categoryId, $id));
                    $this->redis->expireAt($key, $expireTime);
                    $this->commitMulti();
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
        //玩家通行证奖励
        $staticActivityInfo = M("User_Activity")->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_STAGE_PASSPORT);
        if(!empty($staticActivityInfo)) {
            $playerStagePassportRewardList = Dao("Game_PlayerActivityStagePassportReward")->query('activity_id = ? and batch_no = ? and player_id = ?', array($staticActivityInfo['id'], $staticActivityInfo['batch_no'], $playerId));
            if(!empty($playerStagePassportRewardList)){
                foreach ($playerStagePassportRewardList as $playerStagePassportRewardInfo){
                    unset($playerStagePassportRewardInfo['id']);
                    Redis('ActivityStagePassport')->addPlayerStagePassport($staticActivityInfo['id'], $staticActivityInfo['batch_no'], $playerId, $playerStagePassportRewardInfo['category_id'], $playerStagePassportRewardInfo['level_id'], $playerStagePassportRewardInfo, $expireTime);
                }
                $this->commitMulti();
            }
        }
    }


}
