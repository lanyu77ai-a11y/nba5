<?php
class Model_Reload_PlayerBag extends Model_Reload_Base {
    /**
     * 登录加载(更改Redis key有效期)
     * 建议每个玩家有一份参与列表,可以直接定位该取什么数据
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        $key = tt_create_rkey(array(Model_Redis_PlayerBag::TABLE_BAG_SORT_LIST, $playerId));
        $list = $this->redis->zRevRange($key, 0, -1);
        foreach ($list as $itemId) {
            $staticItem = Static_Data::getItemInfo($itemId);
            if(empty($staticItem['batch_no'])) {
                //如果过期则不加载本条数据
                $itemKey = tt_create_rkey([Model_Redis_PlayerBag::TABLE_BAG, $playerId, $itemId]);
                $this->redis->expireAt($itemKey, $expireTime);
            } else {
                //如果是批次号道具
                $itemKey = tt_create_rkey([Model_Redis_PlayerBag::TABLE_BAG_BATCH, $playerId, $itemId, $staticItem['batch_no']]);
                $this->redis->expireAt($itemKey, $expireTime);
            }
        }
        $this->redis->expireAt($key, $expireTime);
        $this->commitMulti();
    }

    /**
     * 登录加载(MySQL拉取数据缓存到Redis)
     * @param $playerId
     * @param $expireTime
     */
    public function reload($playerId, $expireTime) {
        $start = 0;
        $nowTime = tt_time();
        while (true) {
            $playerBagList = Dao("Game_PlayerBag")->query('player_id = ? and num > ?', array($playerId, 0), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerBagList)) {
                break;
            }
            foreach ($playerBagList as $row){
                if(empty($row['item_id'])) {
                    continue;
                }
                $staticItem = Static_Data::getItemInfo($row['item_id']);
                if(empty($staticItem)) {
                    continue;
                }
                //过期道具
                if(!empty($staticItem['validity_time']) && $nowTime > $staticItem['validity_time']) {
                    continue;
                }

                unset($row['id']);
                Redis('PlayerBag')->setBagInfo($row['player_id'], $row['item_id'], $row, $expireTime);
                Redis('PlayerBag')->addSort($row['player_id'], $row['item_id'], $staticItem['sort'], $expireTime);
            }
            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        $start = 0;
        $nowTime = tt_time();
        while (true) {
            $playerBagList = Dao("Game_PlayerBagBatch")->query('player_id = ? and num > ?', array($playerId, 0), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerBagList)) {
                break;
            }
            foreach ($playerBagList as $row){
                if(empty($row['item_id'])) {
                    continue;
                }
                $staticItem = Static_Data::getItemInfo($row['item_id']);
                if(empty($staticItem)) {
                    continue;
                }
                //过期道具
                if(!empty($staticItem['validity_time']) && $nowTime > $staticItem['validity_time']) {
                    continue;
                }

                unset($row['id']);
                Redis('PlayerBag')->setBatchItemInfo($row['player_id'], $row['item_id'], $row['batch_no'], $row, $expireTime);
            }
            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }
    }
}