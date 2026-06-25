<?php
class Model_Reload_Honor extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        //玩家荣誉表
        $start = 0;
        while (true) {
            $playerHonorList = Dao("Game_PlayerHonor")->query('player_id = ?', array($playerId), 'player_id,type', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerHonorList)) {
                break;
            }

            foreach ($playerHonorList as $row) {
                if (empty($row['player_id'])) {
                    continue;
                }
                $key = tt_create_rkey(array(Model_Redis_Honor::PLAYER_HONOR_KEY, $playerId, $row['type']));
                $this->redis->expireAt($key, $expireTime);

                $key = tt_create_rkey(array(Model_Redis_Honor::PLAYER_HONOR_TYPE_ID_LIST_KEY, $playerId, $row['type']));
                $this->redis->expireAt($key, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家荣誉子类型表
        $start = 0;
        while (true) {
            $playerHonorSubtypeList = Dao("Game_PlayerHonorSubtype")->query('player_id = ?', array($playerId), 'player_id,type,subtype', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerHonorSubtypeList)) {
                break;
            }

            foreach ($playerHonorSubtypeList as $row) {
                if (empty($row['player_id'])) {
                    continue;
                }

                $key = tt_create_rkey(array(Model_Redis_Honor::PLAYER_HONOR_SUBTYPE_KEY, $playerId, $row['type'], $row['subtype']));
                $this->redis->expireAt($key, $expireTime);

                $key = tt_create_rkey(array(Model_Redis_Honor::PLAYER_HONOR_SUBTYPE_ID_LIST_KEY, $playerId, $row['type'], $row['subtype']));
                $this->redis->expireAt($key, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家卡牌荣誉表
        $start = 0;
        while (true) {
            $playerHonorCardsList = Dao("Game_PlayerHonorCards")->query('player_id = ?', array($playerId), 'player_cards_id,type', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerHonorCardsList)) {
                break;
            }

            foreach ($playerHonorCardsList as $row){
                if(empty($row['player_cards_id'])) {
                    continue;
                }

                $key = tt_create_rkey(array(Model_Redis_Honor::PLAYER_HONOR_CARDS_KEY, $row['player_cards_id'], $row['type']));
                $this->redis->expireAt($key, $expireTime);

                $key = tt_create_rkey(array(Model_Redis_Honor::PLAYER_HONOR_TYPE_CARDS_ID_LIST_KEY, $row['player_cards_id'], $row['type']));
                $this->redis->expireAt($key, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家荣誉球员表
        $start = 0;
        while (true) {
            $playerHonorCardMemberList = Dao("Game_PlayerHonorCardMember")->query('player_id = ?', array($playerId), 'player_id,type,card_member_id', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerHonorCardMemberList)) {
                break;
            }

            foreach ($playerHonorCardMemberList as $row) {
                if (empty($row['player_id'])) {
                    continue;
                }

                $key = tt_create_rkey(array(Model_Redis_Honor::PLAYER_HONOR_CARD_MEMBER_KEY, $playerId, $row['type'], $row['card_member_id']));
                $this->redis->expireAt($key, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        $this->commitMulti();
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime) {
        /** @var Model_Redis_Honor $redisHonor */
        $redisHonor = Redis('Honor');

        //玩家荣誉表
        $start = 0;
        while (true) {
            $playerHonorList = Dao("Game_PlayerHonor")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerHonorList)) {
                break;
            }

            foreach ($playerHonorList as $row) {
                if (empty($row['player_id'])) {
                    continue;
                }
                unset($row['id']);
                $redisHonor->reloadPlayerHonorInfo($playerId, $row['type'], $row, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家荣誉子类型表
        $start = 0;
        while (true) {
            $playerHonorSubtypeList = Dao("Game_PlayerHonorSubtype")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerHonorSubtypeList)) {
                break;
            }

            foreach ($playerHonorSubtypeList as $row) {
                if (empty($row['player_id'])) {
                    continue;
                }

                //设置玩家荣誉子类型信息
                unset($row['id']);
                $redisHonor->reloadPlayerHonorSubtypeInfo($playerId, $row['type'], $row['subtype'], $row, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家卡牌荣誉表
        $start = 0;
        while (true) {
            $playerHonorCardsList = Dao("Game_PlayerHonorCards")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerHonorCardsList)) {
                break;
            }

            foreach ($playerHonorCardsList as $row){
                if(empty($row['player_cards_id'])) {
                    continue;
                }
                unset($row['id']);
                $redisHonor->reloadPlayerHonorCardsInfo($row['player_cards_id'], $row['type'], $row, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家荣誉球员表
        $start = 0;
        while (true) {
            $playerHonorCardMemberList = Dao("Game_PlayerHonorCardMember")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerHonorCardMemberList)) {
                break;
            }

            foreach ($playerHonorCardMemberList as $row) {
                if (empty($row['player_id'])) {
                    continue;
                }

                unset($row['id']);
                $redisHonor->reloadPlayerHonorCardMemberInfo($playerId, $row['type'], $row['card_member_id'], $row, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        $staticHonorRecordList = Static_Data::getHonorList();

        //玩家荣誉详细表
        $start = 0;
        while (true) {
            $playerHonorDetailList = Dao("Game_PlayerHonorDetail")->query('player_id = ? and state = ?', array($playerId, 1), 'id,type,season_level,player_cards_id', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerHonorDetailList)) {
                break;
            }

            foreach ($playerHonorDetailList as $row) {
                //属于玩家荣誉
                if (in_array($staticHonorRecordList[$row['type']]['record_type'], array(Model_User_Honor::RECORD_TYPE_PLAYER, Model_User_Honor::RECORD_TYPE_PLAYER_CARDS))){

                    //添加玩家荣誉类别详细ID列表
                    $redisHonor->addPlayerHonorTypeIdList($playerId, $row['type'], $row['id'], $expireTime);

                    //分区冠军需要根据段位统计
                    if (in_array($row['type'], [Model_User_Honor::HONOR_TYPE_CHAMPION,Model_User_Honor::HONOR_TYPE_CHAMPION_AREA]) && !empty($row['season_level'])){
                        //添加玩家荣誉子类型详细ID列表
                        $redisHonor->addPlayerHonorSubtypeIdList($playerId, $row['type'], $row['season_level'], $row['id'], $expireTime);
                    }
                }

                //属于卡牌荣誉
                if (!empty($row['player_cards_id']) && in_array($staticHonorRecordList[$row['type']]['record_type'], array(Model_User_Honor::RECORD_TYPE_CARDS, Model_User_Honor::RECORD_TYPE_PLAYER_CARDS))){
                    //添加玩家卡牌荣誉类别详细ID列表
                    $redisHonor->addPlayerHonorCardsTypeIdList($row['player_cards_id'], $row['type'], $row['id'], $expireTime);
                }
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }
    }
}