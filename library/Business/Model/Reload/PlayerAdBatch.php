<?php
class Model_Reload_PlayerAdBatch extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $list = $this->getPlayerAdBatchList($playerId);
        foreach ($list as $info){
            $key = tt_create_rkey([Model_Redis_Ad::TABLE_AD, $info['player_id'], $info['ad_id'], $info['batch']]);
            $this->redis->expireAt($key, $expireTime);
            $this->commitMulti();
        }
        $this->commitMulti();
        return true;
    }

    /**
     * @return array
     * @throws Exception
     */
    private function getPlayerAdBatchList($playerId){
        $time = strtotime(date('Ymd')) - 20*86400;//19天以前的不要
        return Dao('Game_PlayerAdBatch')->query('player_id=? and create_time >=?', [$playerId, $time], '*', 'id asc');
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @return bool
     * @throws Exception
     */
    public function reload($playerId, $expireTime){
        $list = $this->getPlayerAdBatchList($playerId);
        foreach ($list as $info){
            $key = tt_create_rkey([Model_Redis_Ad::TABLE_AD, $info['player_id'], $info['ad_id'], $info['batch']]);
            $this->redis->expireAt($key, $expireTime);
            $this->commitMulti();
        }
        $this->commitMulti();
        return true;
    }
}
