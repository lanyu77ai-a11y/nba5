<?php
class Model_Reload_RedeemCode extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        $key = tt_create_rkey([Model_Redis_RedeemCode::PLAYER_REDEEM_CODE_TABLE, $playerId]);
        $this->redis->expireAt($key, $expireTime);

        $key = tt_create_rkey(array(Model_Redis_RedeemCode::PLAYER_REDEEM_CODE_LIST ,$playerId));
        $this->redis->expireAt($key, $expireTime);

        $key = tt_create_rkey(array(Model_Redis_RedeemCode::PLAYER_REDEEM_CODE_TIMES, $playerId));
        $this->redis->expireAt($key, $expireTime);
        $this->commitMulti();
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     */
    public function reload($playerId, $expireTime) {
        $start = 0;
        while(true) {
            $list = Dao("Game_PlayerRedeemCode")->query('player_id = ?', array($playerId,), '*', 'id asc', $start, self::PAGE_LIMIT);

            if (empty($list)) {
                break;
            }
            foreach ($list as $item) {
                $id = $item['id'];
                unset($item['id']);
                Redis('RedeemCode')->setPlayerRedeemCode($id, $item, $expireTime);
                $this->commitMulti();

                $listKey = tt_create_rkey(array(Model_Redis_RedeemCode::PLAYER_REDEEM_CODE_LIST ,$playerId));
                $this->redis->zAdd($listKey, $item['create_time'], $id);
                $this->commitMulti();

                Redis('RedeemCode')->addRedeemCodeTypeTimes($playerId, $item['channel'], $item['batch'], $expireTime);
                $this->commitMulti();
            }
            $start += self::PAGE_LIMIT;
        }
        return true;


    }
}