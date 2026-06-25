<?php
class Model_Reload_CardSkin extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $allSkinList = Static_Data::getAllCardSkin();
        if(!empty($allSkinList)){
            foreach ($allSkinList as $skinId){
                $playerSkin = Redis("CardSkin")->getPlayerCardSkin($playerId, $skinId);
                if(!empty($playerSkin['out_time'])){
                    $playerCardSkinKey = tt_create_rkey(array(Model_Redis_CardSkin::PLAYER_CARD_SKIN, $playerId, $skinId));
                    $this->redis->expireAt($playerCardSkinKey, $expireTime);
                }
            }
            $this->commitMulti();
        }
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime) {
        $start = 0;
        while(true) {
            $playerCardSkinList = Dao("Game_PlayerCardSkin")->query('player_id = ? ', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerCardSkinList)){
                break;
            }
            foreach ($playerCardSkinList as $row) {
                $saveInfo = $row;
                unset($saveInfo['id']);
                Redis('CardSkin')->setPlayerCardSkin($playerId, $row['skin_id'], $saveInfo, $expireTime);
            }
            $this->commitMulti();
            $start += self::PAGE_LIMIT;

        }
    }
}
