<?php
class Model_Redis_CoachCardBook extends Model_Redis_Base {

    //玩家教练卡册表
    const PLAYER_COACH_CARD_BOOK_KEY              = 'player_coach_card_book';
    //玩家教练卡册详细表
    const PLAYER_COACH_CARD_BOOK_DETAIL_KEY       = 'player_coach_card_book_detail';
    //玩家教练卡册球员表
    const PLAYER_COACH_CARD_BOOK_MEMBER_KEY       = 'player_coach_card_book_member';
    //玩家教练卡册等级表
    const PLAYER_COACH_CARD_BOOK_LEVEL_KEY        = 'player_coach_card_book_level';
    //玩家教练卡册任务表
    const PLAYER_COACH_CARD_BOOK_TASK_KEY         = 'player_coach_card_book_task';
    //玩家教练卡册卡牌列表
    const PLAYER_COACH_CARD_BOOK_MEMBER_LIST_KEY  = 'player_coach_card_book_member_list';

    /**
     * @desc    获取玩家教练卡册信息
     * @param   $playerId      int  玩家ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerCoachCardBookInfo($playerId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_COACH_CARD_BOOK_KEY, $playerId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家教练卡册信息
     * @param   $playerId      int      玩家ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerCoachCardBookInfo($playerId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_COACH_CARD_BOOK_KEY, $playerId));

        foreach (array('point', 'total_num') as $field){
            if(isset($data[$field])) {
                if (!empty($data[$field])){
                    $this->redis->hIncrBy($key, $field, $data[$field]);
                }
                unset($data[$field]);
            }
        }

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    设置玩家教练卡册信息(从mysql重新载入用)
     * @param   $playerId      int      玩家ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function reloadPlayerCoachCardBookInfo($playerId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_COACH_CARD_BOOK_KEY, $playerId));

        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $ttl);
    }


    /**
     * @desc    获取玩家教练卡册详细信息
     * @param   $playerId      int  玩家ID
     * @param   $cardBookId    int  卡册ID
     * @param   $fields        array
     * @return  array|bool|int|string
     */
    public function getPlayerCoachCardBookMemberDetailInfo($playerId, $cardBookId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_COACH_CARD_BOOK_DETAIL_KEY, $playerId, $cardBookId));

        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }

        return $result;
    }

    /**
     * @desc    设置玩家教练卡册详细信息
     * @param   $playerId      int      玩家ID
     * @param   $cardBookId    int      卡册ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerCoachCardBookMemberDetailInfo($playerId, $cardBookId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_COACH_CARD_BOOK_DETAIL_KEY, $playerId, $cardBookId));

        if(isset($data['num'])) {
            if (!empty($data['num'])){
                $this->redis->hIncrBy($key, 'num', $data['num']);
            }
            unset($data['num']);
        }

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    设置玩家教练卡册详细信息(从mysql重新载入用)
     * @param   $playerId      int      玩家ID
     * @param   $cardBookId    int      卡册ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function reloadPlayerCoachCardBookMemberDetailInfo($playerId, $cardBookId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_COACH_CARD_BOOK_DETAIL_KEY, $playerId, $cardBookId));

        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $ttl);
    }


    /**
     * @desc    获取玩家教练卡册球员信息
     * @param   $playerId      int  玩家ID
     * @param   $cardBookId    int  卡册ID
     * @param   $cardId        int  卡牌ID
     * @param   $fields        array
     * @return  array|bool|int|string
     */
    public function getPlayerCoachCardBookMemberInfo($playerId, $cardBookId, $cardId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_COACH_CARD_BOOK_MEMBER_KEY, $playerId, $cardBookId, $cardId));

        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }

        return $result;
    }

    /**
     * @desc    设置玩家教练卡册球员信息
     * @param   $playerId      int      玩家ID
     * @param   $cardBookId    int      卡册ID
     * @param   $cardId        int      卡牌ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerCoachCardBookMemberInfo($playerId, $cardBookId, $cardId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_COACH_CARD_BOOK_MEMBER_KEY, $playerId, $cardBookId, $cardId));

        if(isset($data['num'])) {
            if (!empty($data['num'])){
                $this->redis->hIncrBy($key, 'num', $data['num']);
            }
            unset($data['num']);
        }

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    设置玩家教练卡册球员信息(从mysql重新载入用)
     * @param   $playerId      int      玩家ID
     * @param   $cardBookId    int      卡册ID
     * @param   $cardId        int      卡牌ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function reloadPlayerCoachCardBookMemberInfo($playerId, $cardBookId, $cardId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_COACH_CARD_BOOK_MEMBER_KEY, $playerId, $cardBookId, $cardId));

        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    获取玩家教练卡册等级信息
     * @param   $playerId      int  玩家ID
     * @param   $level         int  等级
     * @param   $fields        array
     * @return  array|bool|int|string
     */
    public function getPlayerCoachCardBookLevelInfo($playerId, $level, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_COACH_CARD_BOOK_LEVEL_KEY, $playerId, $level));

        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }

        return $result;
    }

    /**
     * @desc    设置玩家教练卡册等级信息
     * @param   $playerId      int      玩家ID
     * @param   $level         int      等级
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerCoachCardBookLevelInfo($playerId, $level, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_COACH_CARD_BOOK_LEVEL_KEY, $playerId, $level));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    获取玩家教练卡册任务信息
     * @param   $playerId      int  玩家ID
     * @param   $taskId        int  任务ID
     * @param   $fields        array
     * @return  array|bool|int|string
     */
    public function getPlayerCoachCardBookTaskInfo($playerId, $taskId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_COACH_CARD_BOOK_TASK_KEY, $playerId, $taskId));

        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }

        return $result;
    }

    /**
     * @desc    设置玩家教练卡册任务信息
     * @param   $playerId      int      玩家ID
     * @param   $taskId        int      任务ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerCoachCardBookTaskInfo($playerId, $taskId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_COACH_CARD_BOOK_TASK_KEY, $playerId, $taskId));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 添加玩家教练卡册卡牌列表
     * @param   $playerId      int      玩家ID
     * @param   $cardBookId    int      卡册ID
     * @param   $staticCardId  int      静态卡牌id(card主键id)
     * @param $expireTime
     * @return void
     */
    public function addPlayerCoachCardBookCardList($playerId, $cardBookId, $staticCardId, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_COACH_CARD_BOOK_MEMBER_LIST_KEY, $playerId, $cardBookId));
        $this->redis->zAdd($key, $staticCardId, $staticCardId);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc 获取玩家教练卡册卡牌列表
     * @param   $playerId      int      玩家ID
     * @param   $cardBookId    int      卡册ID
     * @return array|void
     */
    public function getPlayerCoachCardBookCardList($playerId, $cardBookId) {
        $key = tt_create_rkey(array(self::PLAYER_COACH_CARD_BOOK_MEMBER_LIST_KEY, $playerId, $cardBookId));
        return $this->redis->zRange($key, 0, -1);
    }
}
