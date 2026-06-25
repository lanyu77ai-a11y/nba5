<?php
class Model_Reload_CoachCardBook extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        //玩家卡册表
        $key = tt_create_rkey(array(Model_Redis_CoachCardBook::PLAYER_COACH_CARD_BOOK_KEY, $playerId));
        $this->redis->expireAt($key, $expireTime);

        //玩家卡册详细表
        $staticCardBookList = Static_Data::getCoachCardBookList();
        if (!empty($staticCardBookList)){
            foreach ($staticCardBookList as $staticCardBookRow){
                $key = tt_create_rkey(array(Model_Redis_CoachCardBook::PLAYER_COACH_CARD_BOOK_DETAIL_KEY, $playerId, $staticCardBookRow['id']));
                $this->redis->expireAt($key, $expireTime);


                $key = tt_create_rkey(array(Model_Redis_CoachCardBook::PLAYER_COACH_CARD_BOOK_MEMBER_LIST_KEY, $playerId, $staticCardBookRow['id']));
                $this->redis->expireAt($key, $expireTime);

                //获取卡册球员列表
                $staticCardBookMemberList = Static_Data::getCoachCardBookMemberList($staticCardBookRow['id']);
                if (!empty($staticCardBookMemberList)){
                    foreach ($staticCardBookMemberList as $staticCardBookMemberRow){
                        $key = tt_create_rkey(array(Model_Redis_CoachCardBook::PLAYER_COACH_CARD_BOOK_MEMBER_KEY, $playerId, $staticCardBookRow['id'], $staticCardBookMemberRow['card_id']));
                        $this->redis->expireAt($key, $expireTime);
                    }
                }

                //获取卡册任务列表
                $staticTaskList = Static_Data::getCoachCardBookTaskList($staticCardBookRow['id']);
                if (!empty($staticTaskList)){
                    foreach ($staticTaskList as $staticTaskRow){
                        $key = tt_create_rkey(array(Model_Redis_CoachCardBook::PLAYER_COACH_CARD_BOOK_TASK_KEY, $playerId, $staticTaskRow['id']));
                        $this->redis->expireAt($key, $expireTime);
                    }
                }
                $this->commitMulti();
            }
        }


        //玩家卡册等级表
        $staticCardBookLevelList = Static_Data::getCoachCardBookLevelList();
        if (!empty($staticCardBookLevelList)){
            foreach ($staticCardBookLevelList as $staticCardBookLevelRow){
                $key = tt_create_rkey(array(Model_Redis_CoachCardBook::PLAYER_COACH_CARD_BOOK_LEVEL_KEY, $playerId, $staticCardBookLevelRow['id']));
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

        /** @var Model_Redis_CoachCardBook $redisCoachCardBook */
        $redisCoachCardBook = Redis('CoachCardBook');

        //玩家卡册表
        $playerCardBook = Dao("Game_PlayerCoachCardBook")->find('id = ?', array($playerId));
        if (!empty($playerCardBook)){
            $redisCoachCardBook->reloadPlayerCoachCardBookInfo($playerId, $playerCardBook, $expireTime);
            $this->commitMulti();
        }

        //玩家卡册详细表
        $start = 0;
        while (true) {
            $playerCardBookDetailList = Dao("Game_PlayerCoachCardBookDetail")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerCardBookDetailList)) {
                break;
            }

            foreach ($playerCardBookDetailList as $row) {
                if (empty($row['player_id'])) {
                    continue;
                }
                unset($row['id']);
                $redisCoachCardBook->reloadPlayerCoachCardBookMemberDetailInfo($playerId, $row['card_book_id'], $row, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家卡册等级表
        $start = 0;
        while (true) {
            $playerCardBookLevelList = Dao("Game_PlayerCoachCardBookLevel")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerCardBookLevelList)) {
                break;
            }

            foreach ($playerCardBookLevelList as $row) {
                if (empty($row['player_id'])) {
                    continue;
                }

                //设置玩家卡册等级信息
                unset($row['id']);
                $redisCoachCardBook->setPlayerCoachCardBookLevelInfo($playerId, $row['level'], $row, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家卡册球员表
        $start = 0;
        while (true) {
            $playerCardBookMemberList = Dao("Game_PlayerCoachCardBookMember")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerCardBookMemberList)) {
                break;
            }

            foreach ($playerCardBookMemberList as $row){
                if(empty($row['player_id'])) {
                    continue;
                }
                unset($row['id']);
                $redisCoachCardBook->reloadPlayerCoachCardBookMemberInfo($playerId, $row['card_book_id'], $row['card_id'], $row, $expireTime);
                $redisCoachCardBook->addPlayerCoachCardBookCardList($playerId, $row['card_book_id'], $row['card_id'], $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家卡册任务表
        $start = 0;
        while (true) {
            $playerCardBookTaskList = Dao("Game_PlayerCoachCardBookTask")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerCardBookTaskList)) {
                break;
            }

            foreach ($playerCardBookTaskList as $row) {
                if (empty($row['player_id'])) {
                    continue;
                }

                unset($row['id']);
                $redisCoachCardBook->setPlayerCoachCardBookTaskInfo($playerId, $row['task_id'], $row, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        $this->commitMulti();
    }
}