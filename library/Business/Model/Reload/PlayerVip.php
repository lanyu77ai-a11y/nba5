<?php
class Model_Reload_PlayerVip extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        $playerInfo = Redis('Player')->getPlayerById($playerId, array('vip', 'vip_exp'));
        if(!empty($playerInfo['vip'])){
            for ($level =1; $level <= $playerInfo['vip']; $level ++){
                $key = tt_create_rkey([Model_Redis_Vip::PLAYER_VIP_TABLE, $playerId, $level]);
                $this->redis->expireAt($key, $expireTime);
            }
            $this->commitMulti();
        }
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     */
    public function reload($playerId, $expireTime) {
        $list = Dao("Game_PlayerVip")->query('player_id = ? ', array($playerId));
        if($list){
            foreach ($list as $row){
                $saveInfo = $row;
                unset($saveInfo['id']);
                Redis('Vip')->setPlayerVip($playerId, $row['vip_level'], $saveInfo, $expireTime);
            }
            $this->commitMulti();
        }
    }
}
