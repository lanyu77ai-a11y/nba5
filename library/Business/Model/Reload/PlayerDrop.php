<?php
class Model_Reload_PlayerDrop extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        $start = 0;
        while (true) {
            $list = Dao("Game_PlayerDrop")->query('player_id = ?', array($playerId), 'drop_id', 'id desc', $start, self::PAGE_LIMIT);
            if (empty($list)) {
                break;
            }
            foreach ($list as $row) {
                $key = tt_create_rkey([Model_Redis_PlayerBag::TABLE_DROP, $playerId, $row['drop_id']]);
                $this->redis->expireAt($key, $expireTime);
            }
            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     */
    public function reload($playerId, $expireTime) {
        $start = 0;
        while (true) {
            $list = Dao("Game_PlayerDrop")->query('player_id = ?', array($playerId), 'drop_id, bingo', 'id desc', $start, self::PAGE_LIMIT);
            if (empty($list)) {
                break;
            }
            foreach ($list as $row) {
                Redis('PlayerBag')->setDrop($playerId, $row['drop_id'],
                    ['bingo' => $row['bingo']], $expireTime);
            }
            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }
    }
}