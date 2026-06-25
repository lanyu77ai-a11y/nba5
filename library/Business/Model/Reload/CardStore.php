<?php
//球员卡牌荣誉墙
class Model_Reload_CardStore extends Model_Reload_Base {

    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $storeIds = Static_Data::getCardStoreList();
        if(!empty($storeIds)){
            foreach ($storeIds as $storeId){
                $playerStoreKey = tt_create_rkey(array(Model_Redis_CardStore::PLAYER_CARD_STORE, $playerId, $storeId));
                $this->redis->expireAt($playerStoreKey, $expireTime);

                $staticCardIds = Static_Data::getCardStoreMemberIds($storeId);
                foreach ($staticCardIds as $staticCardId){
                    $playerStoreMemberKey = tt_create_rkey(array(Model_Redis_CardStore::PLAYER_CARD_STORE_MEMBER, $playerId, $storeId, $staticCardId));
                    $this->redis->expireAt($playerStoreMemberKey, $expireTime);
                }

                $typeNumList = Static_Data::getCardStoreYokeTypeNums($storeId);
                foreach ($typeNumList as $type => $typeInfo){
                    $playerYokekey = tt_create_rkey(array(Model_Redis_CardStore::PLAYER_CARD_STORE_YOKE, $playerId, $storeId, $type));
                    $this->redis->expireAt($playerYokekey, $expireTime);
                }
                $this->commitMulti();
            }
        }
        $playerKey = tt_create_rkey(array(Model_Redis_CardStore::PLAYER_STORE, $playerId));
        $this->redis->expireAt($playerKey, $expireTime);
        $this->commitMulti();
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime){
        $playerStore = Dao("Game_PlayerStore")->findById($playerId);
        if(!empty($playerStore)){
            Redis('CardStore')->setPlayerStore($playerId, $playerStore, $expireTime);
        }
        $playerStoreList = Dao("Game_PlayerStore")->querySql("SELECT *  FROM `player_card_store` WHERE player_id = $playerId");
        if(!empty($playerStoreList)){
            foreach ($playerStoreList as $playerStore){
                $savePlayerStore = $playerStore;
                unset($savePlayerStore['id']);
                Redis('CardStore')->setPlayerCardStore($playerId, $savePlayerStore['store_id'], $savePlayerStore, $expireTime);
            }
        }
        $this->commitMulti();

        $playerMemberList = Dao("Game_PlayerStore")->querySql("SELECT *  FROM `player_card_store_member` WHERE player_id = $playerId");
        if(!empty($playerMemberList)){
            foreach ($playerMemberList as $playerMember){
                $saveMember = $playerMember;
                unset($saveMember['id']);
                Redis('CardStore')->setPlayerStoreMember($playerId, $saveMember['store_id'], $saveMember['card_id'], $saveMember, $expireTime);
            }
        }
        $this->commitMulti();

        $playerYokeList = Dao("Game_PlayerStore")->querySql("SELECT *  FROM `player_card_store_yoke` WHERE player_id = $playerId");
        if(!empty($playerYokeList)){
            foreach ($playerYokeList as $playerYoke){
                $saveYoke = $playerYoke;
                unset($saveYoke['id']);
                Redis('CardStore')->setPlayerStoreYoke($playerId, $saveYoke['store_id'], $saveYoke['type'], $saveYoke, $expireTime);
            }
        }
        $this->commitMulti();
    }

}
