<?php
class Model_Reload_TeamSkin extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     */
    public function expired($playerId, $expireTime) {
        //玩家球队皮肤表
        $key = tt_create_rkey(array(Model_Redis_TeamSkin::TABLE_PLAYER_TEAM_SKIN, $playerId));
        $this->redis->expireAt($key, $expireTime);

        //获取玩家球队皮肤详细ID列表
        $playerTeamSkinList = Redis('TeamSkin')->getPlayerTeamSkinList($playerId);
        if (!empty($playerTeamSkinList)){
            $key = tt_create_rkey(array(Model_Redis_TeamSkin::KEY_PLAYER_TEAM_SKIN_LIST, $playerId));
            $this->redis->expireAt($key, $expireTime);

            foreach ($playerTeamSkinList as $teamSkinId){
                $key = tt_create_rkey(array(Model_Redis_TeamSkin::TABLE_PLAYER_TEAM_SKIN_DETAIL, $playerId, $teamSkinId));
                $this->redis->expireAt($key, $expireTime);
            }
            $this->commitMulti();
        }


        $this->commitMulti();
    }

    /**
     * 从数据库重新加载玩家武将数据至redis
     * @param $playerId
     * @param $expireTime
     * @return bool
     */
    public function reload($playerId, $expireTime){
        //玩家球队皮肤表
        $playerTeamSkinInfo = Dao("Game_PlayerTeamSkin")->find('id = ?', array($playerId));
        if (!empty($playerTeamSkinInfo)){
            Redis('TeamSkin')->setPlayerTeamSkinInfo($playerId, $playerTeamSkinInfo, $expireTime);
            $this->commitMulti();
        }

        //玩家球队皮肤详细表
        $playerTeamSkinDetailList = Dao("Game_PlayerTeamSkinDetail")->query('player_id = ?', array($playerId));
        if(!empty($playerTeamSkinDetailList)){
            foreach ($playerTeamSkinDetailList as $playerTeamSkinDetailInfo){
                unset($playerTeamSkinDetailInfo['id']);
                Redis('TeamSkin')->setPlayerTeamSkinDetailInfo($playerId, $playerTeamSkinDetailInfo['team_skin_id'], $playerTeamSkinDetailInfo, $expireTime);
                Redis('TeamSkin')->addPlayerTeamSkinList($playerId, $playerTeamSkinDetailInfo['team_skin_id'], $expireTime);
            }
            $this->commitMulti();
        }

        return true;
    }

}
