<?php
class Model_Reload_Ladder extends Model_Reload_Base {

    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $key = tt_create_rkey(array(Model_Redis_Ladder::TABLE_PLAYER_LADDER_SEASON, $playerId));
        $this->redis->expireAt($key, $expireTime);
        $this->commitMulti();
        return true;
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     */
    public function reload($playerId, $expireTime){
        $playeladderSeasonList = Dao("Game_PlayerLadderSeason")->querySql("SELECT *  FROM `player_ladder_season` WHERE player_id = $playerId");
        if(!empty($playeladderSeasonList)){
            foreach ($playeladderSeasonList as $row){
                if($row['player_id'] == $playerId){
                    Redis('Ladder')->setPlayerLadderInfo($playerId, $row, $expireTime);
                    $this->commitMulti();
                }  
            }
        }
        return true;
    }


}
