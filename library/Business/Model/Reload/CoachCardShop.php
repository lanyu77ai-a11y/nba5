<?php
class Model_Reload_CoachCardShop extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        $start = 0;
        while (true) {
            $playerCardShopList = Dao("Game_PlayerCoachCardShop")->query('player_id = ?', array($playerId), 'card_shop_id', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerCardShopList)) {
                break;
            }

            foreach ($playerCardShopList as $row){
                if(empty($row['card_shop_id'])) {
                    continue;
                }
                //玩家抽卡信息
                $playerCardShopKey = tt_create_rkey(array(Model_Redis_CoachCardShop::PLAYER_COACH_CARD_SHOP_KEY, $playerId, $row['card_shop_id']));
                $this->redis->expireAt($playerCardShopKey, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家卡包奖励列表
        $playerRewardListKey = tt_create_rkey(array(Model_Redis_CoachCardShop::PLAYER_COACH_CARD_SHOP_REWARD_LIST_KEY, $playerId));
        $this->redis->expireAt($playerRewardListKey, $expireTime);

        $this->commitMulti();
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime) {
        $start = 0;
        while (true) {
            $playerCardShopList = Dao("Game_PlayerCoachCardShop")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerCardShopList)) {
                break;
            }

            foreach ($playerCardShopList as $row) {
                if (empty($row['player_id']) || empty($row['card_shop_id'])) {
                    continue;
                }
                $staticCardShopInfo = Static_Data::getCoachCardShop($row['card_shop_id']); // 获得卡包详情
                if (empty($staticCardShopInfo)) {
                    continue;
                }

                unset($row['id']);
                Redis('CoachCardShop')->reloadPlayerCoachCardShopInfo($row['player_id'], $row['card_shop_id'], $row, $expireTime);

                //奖励卡包
                if ($staticCardShopInfo['type'] == Constant_Param::CARD_SHOP_TYPE_REWARD) {
                    Redis('CoachCardShop')->addPlayerCoachCardShopRewardList($row['player_id'], $row['card_shop_id'], $expireTime);
                }
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }
    }
}