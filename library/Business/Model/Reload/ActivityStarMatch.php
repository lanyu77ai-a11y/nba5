<?php
class Model_Reload_ActivityStarMatch extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        $activityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_TYPE_STAR_MATCH);
        foreach ($activityList as $activityInfo){
            //许愿信息
            $key = tt_create_rkey([Model_Redis_ActivityStarMatch::TABLE_PLAYER_ACTIVITY_STAR_MATCH, $playerId, $activityInfo['id']]);
            $this->redis->expireAt($key, $expireTime);
            $this->commitMulti();
            //轮次信息
            $playerRoundInfo = Redis('ActivityStarMatch')->getPlayerStarMatchInfo($playerId, $activityInfo['id'], ['round']);
            for($i=1; $i<=(int)$playerRoundInfo['round']; $i++){
                $key = tt_create_rkey([Model_Redis_ActivityStarMatch::TABLE_PLAYER_ACTIVITY_STAR_MATCH_DATA, $playerId, $activityInfo['id'], $i]);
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
        $activityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_TYPE_STAR_MATCH);
        foreach ($activityList as $activityInfo){
            //许愿信息
            $playerActivityStarMatchList = Dao("Game_PlayerActivityStarMatch")->query('player_id=? and activity_id=?',[$playerId, $activityInfo['id']], '*', 'id asc');
            foreach($playerActivityStarMatchList as $info){
                unset($info['id']);
                Redis('ActivityStarMatch')->savePlayerStarMatchInfo($playerId, $info['activity_id'], $info, $expireTime);
                $this->commitMulti();
            }
            //轮次信息
            $playerRoundList = Dao('Game_PlayerActivityStarMatchData')->query('player_id=? and activity_id=?',[$playerId, $activityInfo['id']], '*', 'round asc');
            foreach ($playerRoundList as $playerRoundInfo){
                unset($playerRoundInfo['id']);
                Redis('ActivityStarMatch')->savePlayerStarMatchDataInfo($playerId, $playerRoundInfo['activity_id'], $playerRoundInfo['round'], $playerRoundInfo, $expireTime);
                $this->commitMulti();
            }
            $this->commitMulti();
        }
        $this->commitMulti();
    }
}