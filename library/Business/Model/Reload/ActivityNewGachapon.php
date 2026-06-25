<?php
class Model_Reload_ActivityNewGachapon extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        $activityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_TYPE_NEW_GACHAPON);
        foreach ($activityList as $activityInfo){
            $key = tt_create_rkey([Model_Redis_ActivityNewGachapon::TABLE_PLAYER_ACTIVITY_NEW_GACHAPON, $playerId, $activityInfo['id']]);
            $this->redis->expireAt($key, $expireTime);
        }
        $this->commitMulti();
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     */
    public function reload($playerId, $expireTime) {
        $activityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_TYPE_NEW_GACHAPON);
        foreach ($activityList as $activityInfo){
            $playerActivityGachaponList = Dao("Game_PlayerActivityNewGachapon")->query('player_id=? and activity_id=?',[$playerId, $activityInfo['id']]);
            foreach($playerActivityGachaponList as $info){
                unset($info['id']);
                Redis('ActivityNewGachapon')->setPlayerActivityGachapon($playerId, $info['activity_id'], $info, $expireTime);
            }
        }
        $this->commitMulti();
    }
}