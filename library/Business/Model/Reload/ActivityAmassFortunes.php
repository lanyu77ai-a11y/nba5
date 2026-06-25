<?php
class Model_Reload_ActivityAmassFortunes extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        $activityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_AMASS_FORTUNES);
        foreach ($activityList as $activityInfo){
            $key = tt_create_rkey([Model_Redis_ActivityAmassFortunes::TABLE_PLAYER_ACTIVITY_AMASS_FORTUNES, $playerId, $activityInfo['id']]);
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
        $activityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_AMASS_FORTUNES);
        foreach ($activityList as $activityInfo){
            $playerActivityList = Dao("Game_PlayerActivityAmassFortunes")->query('player_id=? and activity_id=?',[$playerId, $activityInfo['id']]);
            foreach($playerActivityList as $info){
                unset($info['id']);
                Redis('ActivityAmassFortunes')->setPlayerActivityAmassFortunes($playerId, $info['activity_id'], $info, $expireTime);
            }
        }
        $this->commitMulti();
    }
}