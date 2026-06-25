<?php
//卡牌租借
class Model_Reload_Lease extends Model_Reload_Base {

    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $outKey = tt_create_rkey(array(Model_Redis_Lease::PLAYER_CARDS_LEASE_OUT_LIST, $playerId));
        $this->redis->expireAt($outKey, $expireTime);

        $inKey = tt_create_rkey(array(Model_Redis_Lease::PLAYER_CARDS_LEASE_IN_LIST, $playerId));
        $this->redis->expireAt($inKey, $expireTime);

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
        //玩家挂牌列表 || 出价列表
        $playerLeaseList = Dao("Game_PlayerCardsLease")->query('state > ? and finish_time = ? and (player_id = ?  or last_offer_player_id =? or deal_player_id =? )', array(0, 0, $playerId, $playerId, $playerId));
        if(!empty($playerLeaseList)){
            foreach ($playerLeaseList as $row){
                if($row['player_id'] == $playerId){
                    Redis('Lease')->addPlayerLeaseOutList($playerId, $row['cards_id'], $row['id'], $expireTime);
                }else if($row['last_offer_player_id'] == $playerId  || $row['deal_player_id'] == $playerId){
                    Redis('Lease')->addPlayerLeaseInList($playerId, $row['cards_id'], $row['id'], $expireTime);
                }
                $this->commitMulti();
            }
        }
        return true;
    }


}
