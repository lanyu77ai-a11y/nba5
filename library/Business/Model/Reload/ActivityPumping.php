<?php
class Model_Reload_ActivityPumping extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        $activityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_TYPE_PUMPING);
        foreach ($activityList as $activityInfo){
            $key = tt_create_rkey([Model_Redis_ActivityPumping::TABLE_PLAYER_ACTIVITY_PUMPING, $playerId, $activityInfo['id']]);
            $this->redis->expireAt($key, $expireTime);
            //成就奖励
            $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);
            $pointsRewardList = Static_Data::getPointsRewardList(Constant_Param::POINT_REWARD_TYPE_PUMPING, $activityInfo['id']);
            foreach ($pointsRewardList as $pointsRewardId){
                $key = tt_create_rkey([Model_Redis_ActivityPumping::TABLE_PLAYER_ACTIVITY_PUMPING_POINTS_REWARD, $playerId, $activityInfo['id'], $activityInfo['batch_no'], $pointsRewardId]);
                $this->redis->expireAt($key, $expireTime);
                $this->commitMulti();
            }
            $this->commitMulti();
        }
        $this->commitMulti();
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     */
    public function reload($playerId, $expireTime) {
        $activityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_TYPE_PUMPING);
        foreach ($activityList as $activityInfo){
            $playerActivityPumpingList = Dao("Game_PlayerActivityPumping")->query('player_id=? and activity_id=?',[$playerId, $activityInfo['id']]);
            foreach($playerActivityPumpingList as $info){
                unset($info['id']);
                Redis('ActivityPumping')->setPlayerActivityPumping($playerId, $info['activity_id'], $info, $expireTime);
                $this->commitMulti();
            }
            //成就奖励
            $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);
            $playerPointsRewardList = Dao('Game_PlayerActivityPumpingPointsReward')->query('player_id=? and activity_id=? and batch_no=?',[$playerId, $activityInfo['id'], $activityInfo['batch_no']]);
            foreach ($playerPointsRewardList as $playerPointsRewardInfo){
                unset($playerPointsRewardInfo['id']);
                Redis('ActivityPumping')->setPlayerPointsReward($playerId, $playerPointsRewardInfo['activity_id'], $playerPointsRewardInfo['batch_no'],$playerPointsRewardInfo['points_id'],$playerPointsRewardInfo, $expireTime);
                $this->commitMulti();
            }
        }
        $this->commitMulti();
    }
}