<?php
class Model_Reload_TeamIcon extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     */
    public function expired($playerId, $expireTime) {
        //获取玩家球队图标详细ID列表
        $playerTeamIconList = Redis('TeamIcon')->getPlayerTeamIconList($playerId);
        if (!empty($playerTeamIconList)){
            $key = tt_create_rkey(array(Model_Redis_TeamIcon::KEY_PLAYER_TEAM_ICON_LIST, $playerId));
            $this->redis->expireAt($key, $expireTime);

            foreach ($playerTeamIconList as $teamIconId){
                $key = tt_create_rkey(array(Model_Redis_TeamIcon::TABLE_PLAYER_TEAM_ICON_DETAIL, $playerId, $teamIconId));
                $this->redis->expireAt($key, $expireTime);
            }
            $this->commitMulti();
        }

        $this->commitMulti();
    }

    /**
     * 从数据库重新加载数据至redis
     * @param $playerId
     * @param $expireTime
     * @return bool
     */
    public function reload($playerId, $expireTime){
        //玩家球队图标详细表
        $playerTeamIconDetailList = Dao("Game_PlayerTeamIconDetail")->query('player_id = ?', array($playerId));
        if(!empty($playerTeamIconDetailList)){
            foreach ($playerTeamIconDetailList as $playerTeamIconDetailInfo){
                unset($playerTeamIconDetailInfo['id']);
                Redis('TeamIcon')->setPlayerTeamIconDetailInfo($playerId, $playerTeamIconDetailInfo['team_con_id'], $playerTeamIconDetailInfo, $expireTime);
                Redis('TeamIcon')->addPlayerTeamIconList($playerId, $playerTeamIconDetailInfo['team_con_id'], $expireTime);
            }
            $this->commitMulti();
        }

        return true;
    }

}
