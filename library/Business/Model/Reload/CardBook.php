<?php
class Model_Reload_CardBook extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        //玩家卡册表
        $key = tt_create_rkey(array(Model_Redis_CardBook::PLAYER_CARD_BOOK_KEY, $playerId));
        $this->redis->expireAt($key, $expireTime);

        //玩家卡册详细表
        $staticCardBookList = Static_Data::getCardBookList();
        if (!empty($staticCardBookList)){
            foreach ($staticCardBookList as $staticCardBookRow){
                $key = tt_create_rkey(array(Model_Redis_CardBook::PLAYER_CARD_BOOK_DETAIL_KEY, $playerId, $staticCardBookRow['id']));
                $this->redis->expireAt($key, $expireTime);


                $key = tt_create_rkey(array(Model_Redis_CardBook::PLAYER_CARD_BOOK_MEMBER_LIST_KEY, $playerId, $staticCardBookRow['id']));
                $this->redis->expireAt($key, $expireTime);

                //获取卡册球员列表
                $staticCardBookMemberList = Static_Data::getCardBookMemberList($staticCardBookRow['id']);
                if (!empty($staticCardBookMemberList)){
                    foreach ($staticCardBookMemberList as $staticCardBookMemberRow){
                        $key = tt_create_rkey(array(Model_Redis_CardBook::PLAYER_CARD_BOOK_MEMBER_KEY, $playerId, $staticCardBookRow['id'], $staticCardBookMemberRow['card_id']));
                        $this->redis->expireAt($key, $expireTime);
                    }
                }

                //获取卡册任务列表
                $staticTaskList = Static_Data::getCardBookTaskList($staticCardBookRow['id']);
                if (!empty($staticTaskList)){
                    foreach ($staticTaskList as $staticTaskRow){
                        $key = tt_create_rkey(array(Model_Redis_CardBook::PLAYER_CARD_BOOK_TASK_KEY, $playerId, $staticTaskRow['id']));
                        $this->redis->expireAt($key, $expireTime);
                    }
                }
                $this->commitMulti();
            }
        }


        //玩家卡册等级表
        $staticCardBookLevelList = Static_Data::getCardBookLevelList();
        if (!empty($staticCardBookLevelList)){
            foreach ($staticCardBookLevelList as $staticCardBookLevelRow){
                $key = tt_create_rkey(array(Model_Redis_CardBook::PLAYER_CARD_BOOK_LEVEL_KEY, $playerId, $staticCardBookLevelRow['id']));
                $this->redis->expireAt($key, $expireTime);
                $this->commitMulti();
            }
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

        /** @var Model_Redis_CardBook $redisCardBook */
        $redisCardBook = Redis('CardBook');

        //玩家卡册表
        $playerCardBook = Dao("Game_PlayerCardBook")->find('id = ?', array($playerId));
        if (!empty($playerCardBook)){
            $redisCardBook->reloadPlayerCardBookInfo($playerId, $playerCardBook, $expireTime);

            // 2.1.6：同步钻石返还到独立 key
            $diamondData = array();
            if (!empty($playerCardBook['diamond_total'])) {
                $diamondData['total'] = (int)$playerCardBook['diamond_total'];
            }
            if (!empty($playerCardBook['diamond_gained'])) {
                $diamondData['gained'] = (int)$playerCardBook['diamond_gained'];
            }
            if (!empty($diamondData)) {
                $redisCardBook->reloadPlayerCardBookDiamond($playerId, $diamondData, $expireTime);
                $this->commitMulti();
            }

            // 2.1.6：同步评分到独立 key
            if (!empty($playerCardBook['score'])) {
                $scoreKey = tt_create_rkey(array(Model_Redis_CardBook::PLAYER_CARD_BOOK_SCORE_KEY, $playerId));
                $this->redis->set($scoreKey, (int)$playerCardBook['score']);
                $this->redis->expireAt($scoreKey, $expireTime);
                $this->commitMulti();
            }

            $this->commitMulti();
        }

        //玩家卡册详细表
        $start = 0;
        while (true) {
            $playerCardBookDetailList = Dao("Game_PlayerCardBookDetail")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerCardBookDetailList)) {
                break;
            }

            foreach ($playerCardBookDetailList as $row) {
                if (empty($row['player_id'])) {
                    continue;
                }
                unset($row['id']);
                $redisCardBook->reloadPlayerCardBookMemberDetailInfo($playerId, $row['card_book_id'], $row, $expireTime);

                //同步宝箱计数到独立 key
                $chestData = array();
                if (!empty($row['chest_count'])) {
                    $chestData['count'] = (int)$row['chest_count'];
                }
                if (!empty($row['chest_last_gain_time'])) {
                    $chestData['last_gain_time'] = (int)$row['chest_last_gain_time'];
                }
                if (!empty($chestData)) {
                    $redisCardBook->reloadPlayerCardBookChest($playerId, $row['card_book_id'], $chestData, $expireTime);
                }
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家卡册等级表
        $start = 0;
        while (true) {
            $playerCardBookLevelList = Dao("Game_PlayerCardBookLevel")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerCardBookLevelList)) {
                break;
            }

            foreach ($playerCardBookLevelList as $row) {
                if (empty($row['player_id'])) {
                    continue;
                }

                //设置玩家卡册等级信息
                unset($row['id']);
                $redisCardBook->setPlayerCardBookLevelInfo($playerId, $row['level'], $row, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家卡册球员表
        $start = 0;
        while (true) {
            $playerCardBookMemberList = Dao("Game_PlayerCardBookMember")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerCardBookMemberList)) {
                break;
            }

            foreach ($playerCardBookMemberList as $row){
                if(empty($row['player_id'])) {
                    continue;
                }
                unset($row['id']);
                $redisCardBook->reloadPlayerCardBookMemberInfo($playerId, $row['card_book_id'], $row['card_id'], $row, $expireTime);
                $redisCardBook->addPlayerCardBookCardList($playerId, $row['card_book_id'], $row['card_id'], $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家卡册任务表
        $start = 0;
        while (true) {
            $playerCardBookTaskList = Dao("Game_PlayerCardBookTask")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerCardBookTaskList)) {
                break;
            }

            foreach ($playerCardBookTaskList as $row) {
                if (empty($row['player_id'])) {
                    continue;
                }

                unset($row['id']);
                $redisCardBook->setPlayerCardBookTaskInfo($playerId, $row['task_id'], $row, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家卡册加成表（2.1.6 新增 v2.1.6）
        $start = 0;
        while (true) {
            $playerCardBookBuffList = Dao("Game_PlayerCardBookBuff")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerCardBookBuffList)) {
                break;
            }

            foreach ($playerCardBookBuffList as $row) {
                if (empty($row['player_id'])) {
                    continue;
                }
                $buffKey = $row['bufftype'] . '_' . $row['buffid'];
                $redisCardBook->reloadPlayerCardBookBuff($playerId, $buffKey, (int)$row['value'], $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        $this->commitMulti();
    }
}