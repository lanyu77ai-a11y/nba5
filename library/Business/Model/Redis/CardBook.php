<?php
class Model_Redis_CardBook extends Model_Redis_Base {

    //玩家卡册表
    const PLAYER_CARD_BOOK_KEY              = 'player_card_book';
    //玩家卡册详细表
    const PLAYER_CARD_BOOK_DETAIL_KEY       = 'player_card_book_detail';
    //玩家卡册球员表
    const PLAYER_CARD_BOOK_MEMBER_KEY       = 'player_card_book_member';
    //玩家卡册等级表 (已废弃)
    const PLAYER_CARD_BOOK_LEVEL_KEY        = 'player_card_book_level';
    //玩家卡册任务表
    const PLAYER_CARD_BOOK_TASK_KEY         = 'player_card_book_task';
    //玩家卡册卡牌列表
    const PLAYER_CARD_BOOK_MEMBER_LIST_KEY  = 'player_card_book_member_list';

    //2.1.6 新增：玩家卡册加成表
    const PLAYER_CARD_BOOK_BUFF_KEY         = 'player_card_book_buff';
    //2.1.6 新增：玩家卡册传奇钻石返还
    const PLAYER_CARD_BOOK_DIAMOND_KEY      = 'player_card_book_diamond';
    //2.1.6 新增：玩家卡册系列宝箱
    const PLAYER_CARD_BOOK_CHEST_KEY        = 'player_card_book_chest';
    //2.1.6 新增：玩家卡册评分计数（累加，避免O(n)遍历）
    const PLAYER_CARD_BOOK_SCORE_KEY        = 'player_card_book_score';

    /**
     * @desc    获取玩家卡册信息
     * @param   $playerId      int  玩家ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerCardBookInfo($playerId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_CARD_BOOK_KEY, $playerId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家卡册信息
     * @param   $playerId      int      玩家ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerCardBookInfo($playerId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_CARD_BOOK_KEY, $playerId));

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
     * @desc    设置玩家卡册信息(从mysql重新载入用)
     * @param   $playerId      int      玩家ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function reloadPlayerCardBookInfo($playerId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_CARD_BOOK_KEY, $playerId));

        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $ttl);
    }


    /**
     * @desc    获取玩家卡册详细信息
     * @param   $playerId      int  玩家ID
     * @param   $cardBookId    int  卡册ID
     * @param   $fields        array
     * @return  array|bool|int|string
     */
    public function getPlayerCardBookMemberDetailInfo($playerId, $cardBookId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_CARD_BOOK_DETAIL_KEY, $playerId, $cardBookId));

        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }

        return $result;
    }

    /**
     * @desc    设置玩家卡册详细信息
     * @param   $playerId      int      玩家ID
     * @param   $cardBookId    int      卡册ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerCardBookMemberDetailInfo($playerId, $cardBookId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_CARD_BOOK_DETAIL_KEY, $playerId, $cardBookId));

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
     * @desc    设置玩家卡册详细信息(从mysql重新载入用)
     * @param   $playerId      int      玩家ID
     * @param   $cardBookId    int      卡册ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function reloadPlayerCardBookMemberDetailInfo($playerId, $cardBookId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_CARD_BOOK_DETAIL_KEY, $playerId, $cardBookId));

        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $ttl);
    }


    /**
     * @desc    获取玩家卡册球员信息
     * @param   $playerId      int  玩家ID
     * @param   $cardBookId    int  卡册ID
     * @param   $cardId        int  卡牌ID
     * @param   $fields        array
     * @return  array|bool|int|string
     */
    public function getPlayerCardBookMemberInfo($playerId, $cardBookId, $cardId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_CARD_BOOK_MEMBER_KEY, $playerId, $cardBookId, $cardId));

        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }

        return $result;
    }

    /**
     * @desc 管道获取玩家卡册球员信息
     * @param $playerId
     * @param $cardBookId
     * @param $cardIds
     * @param $field
     * @return array|false|null
     * @throws Exception
     */
    public function pipePlayerCardBookMemberInfo($playerId, $cardBookId, $cardIds, $field){
        $keys = [];
        foreach ($cardIds as $cardId){
            $keys[] = tt_create_rkey(array(self::PLAYER_CARD_BOOK_MEMBER_KEY, $playerId, $cardBookId, $cardId));
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * @desc    设置玩家卡册球员信息
     * @param   $playerId      int      玩家ID
     * @param   $cardBookId    int      卡册ID
     * @param   $cardId        int      卡牌ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerCardBookMemberInfo($playerId, $cardBookId, $cardId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_CARD_BOOK_MEMBER_KEY, $playerId, $cardBookId, $cardId));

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
     * @desc    设置玩家卡册球员信息(从mysql重新载入用)
     * @param   $playerId      int      玩家ID
     * @param   $cardBookId    int      卡册ID
     * @param   $cardId        int      卡牌ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function reloadPlayerCardBookMemberInfo($playerId, $cardBookId, $cardId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_CARD_BOOK_MEMBER_KEY, $playerId, $cardBookId, $cardId));

        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    获取玩家卡册等级信息
     * @param   $playerId      int  玩家ID
     * @param   $level         int  等级
     * @param   $fields        array
     * @return  array|bool|int|string
     */
    public function getPlayerCardBookLevelInfo($playerId, $level, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_CARD_BOOK_LEVEL_KEY, $playerId, $level));

        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }

        return $result;
    }

    /**
     * @desc 通过管道获取玩家卡册等级信息
     * @param $playerId
     * @param $levels
     * @param $field
     * @return array|false|null
     * @throws Exception
     */
    public function pipePlayerCardBookLevelInfo($playerId, $levels, $field){
        $keys = [];
        foreach ($levels as $level){
            $keys[] = tt_create_rkey(array(self::PLAYER_CARD_BOOK_LEVEL_KEY, $playerId, $level));
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * @desc    设置玩家卡册等级信息
     * @param   $playerId      int      玩家ID
     * @param   $level         int      等级
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerCardBookLevelInfo($playerId, $level, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_CARD_BOOK_LEVEL_KEY, $playerId, $level));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    获取玩家卡册任务信息
     * @param   $playerId      int  玩家ID
     * @param   $taskId        int  任务ID
     * @param   $fields        array
     * @return  array|bool|int|string
     */
    public function getPlayerCardBookTaskInfo($playerId, $taskId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_CARD_BOOK_TASK_KEY, $playerId, $taskId));

        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }

        return $result;
    }

    /**
     * @desc 通过管道获取玩家卡册任务信息
     * @param $playerId
     * @param $taskIds
     * @param $field
     * @return array|false|null
     * @throws Exception
     */
    public function pipePlayerCardBookTaskInfo($playerId, $taskIds, $field){
        $keys = [];
        foreach ($taskIds as $taskId){
            $keys[] = tt_create_rkey(array(self::PLAYER_CARD_BOOK_TASK_KEY, $playerId, $taskId));
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * @desc    设置玩家卡册任务信息
     * @param   $playerId      int      玩家ID
     * @param   $taskId        int      任务ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerCardBookTaskInfo($playerId, $taskId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_CARD_BOOK_TASK_KEY, $playerId, $taskId));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 添加玩家卡册卡牌列表
     * @param   $playerId      int      玩家ID
     * @param   $cardBookId    int      卡册ID
     * @param   $staticCardId  int      静态卡牌id(card主键id)
     * @param $expireTime
     * @return void
     */
    public function addPlayerCardBookCardList($playerId, $cardBookId, $staticCardId, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_CARD_BOOK_MEMBER_LIST_KEY, $playerId, $cardBookId));
        $this->redis->zAdd($key, $staticCardId, $staticCardId);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc 获取玩家卡册卡牌列表
     * @param   $playerId      int      玩家ID
     * @param   $cardBookId    int      卡册ID
     * @return array|void
     */
    public function getPlayerCardBookCardList($playerId, $cardBookId) {
        $key = tt_create_rkey(array(self::PLAYER_CARD_BOOK_MEMBER_LIST_KEY, $playerId, $cardBookId));
        return $this->redis->zRange($key, 0, -1);
    }

    // ==================== 2.1.6 新增方法 ====================

    /**
     * @desc 获取玩家卡册加成信息
     */
    public function getPlayerCardBookBuff($playerId) {
        $key = tt_create_rkey(array(self::PLAYER_CARD_BOOK_BUFF_KEY, $playerId));
        return $this->redis->hGetAll($key);
    }

    /**
     * @desc 累加玩家卡册加成
     */
    public function incrPlayerCardBookBuff($playerId, $buffKey, $score, $ttl) {
        $key = tt_create_rkey(array(self::PLAYER_CARD_BOOK_BUFF_KEY, $playerId));
        $this->redis->hIncrBy($key, $buffKey, $score);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 重载玩家卡册加成（从 MySQL 加载用）
     */
    public function reloadPlayerCardBookBuff($playerId, $buffKey, $value, $ttl) {
        $key = tt_create_rkey(array(self::PLAYER_CARD_BOOK_BUFF_KEY, $playerId));
        $this->redis->hSet($key, $buffKey, $value);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 获取玩家卡册钻石返还信息
     */
    public function getPlayerCardBookDiamond($playerId) {
        $key = tt_create_rkey(array(self::PLAYER_CARD_BOOK_DIAMOND_KEY, $playerId));
        return $this->redis->hGetAll($key);
    }

    /**
     * @desc 设置玩家卡册钻石返还
     */
    public function setPlayerCardBookDiamond($playerId, $data, $ttl) {
        $key = tt_create_rkey(array(self::PLAYER_CARD_BOOK_DIAMOND_KEY, $playerId));
        $cbKey = tt_create_rkey(array(self::PLAYER_CARD_BOOK_KEY, $playerId));
        if (isset($data['total'])) {
            if (!empty($data['total'])) {
                $this->redis->hIncrBy($key, 'total', $data['total']);
                // 持久化到 player_card_book hash（diamond_total 列）
                $this->redis->hIncrBy($cbKey, 'diamond_total', $data['total']);
            }
            unset($data['total']);
        }
        if (isset($data['gained'])) {
            if (!empty($data['gained'])) {
                $this->redis->hIncrBy($key, 'gained', $data['gained']);
                // 持久化到 player_card_book hash（diamond_gained 列）
                $this->redis->hIncrBy($cbKey, 'diamond_gained', $data['gained']);
            }
            unset($data['gained']);
        }
        if (!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 重载钻石返还（从 MySQL 加载用，直接覆盖而非累加）
     */
    public function reloadPlayerCardBookDiamond($playerId, $data, $ttl) {
        $key = tt_create_rkey(array(self::PLAYER_CARD_BOOK_DIAMOND_KEY, $playerId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 重载宝箱计数（从 MySQL 加载用，直接覆盖而非累加）
     */
    public function reloadPlayerCardBookChest($playerId, $cardBookId, $data, $ttl) {
        $key = tt_create_rkey(array(self::PLAYER_CARD_BOOK_CHEST_KEY, $playerId, $cardBookId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 获取玩家卡册宝箱信息
     */
    public function getPlayerCardBookChest($playerId, $cardBookId) {
        $key = tt_create_rkey(array(self::PLAYER_CARD_BOOK_CHEST_KEY, $playerId, $cardBookId));
        return $this->redis->hGetAll($key);
    }

    /**
     * @desc 设置玩家卡册宝箱计数（同时持久化到 player_card_book_detail hash）
     */
    public function setPlayerCardBookChest($playerId, $cardBookId, $data, $ttl) {
        $key = tt_create_rkey(array(self::PLAYER_CARD_BOOK_CHEST_KEY, $playerId, $cardBookId));
        $detailKey = tt_create_rkey(array(self::PLAYER_CARD_BOOK_DETAIL_KEY, $playerId, $cardBookId));
        if (isset($data['count'])) {
            // count 可以为正（增加）或负（减少），0 则跳过
            if ($data['count'] != 0) {
                $this->redis->hIncrBy($key, 'count', $data['count']);
                // 持久化到 player_card_book_detail hash（chest_count 列）
                $this->redis->hIncrBy($detailKey, 'chest_count', $data['count']);
            }
            unset($data['count']);
        }
        if (isset($data['last_gain_time'])) {
            $this->redis->hMSet($key, ['last_gain_time' => $data['last_gain_time']]);
            // 持久化到 player_card_book_detail hash（chest_last_gain_time 列）
            $this->redis->hMSet($detailKey, ['chest_last_gain_time' => $data['last_gain_time']]);
            unset($data['last_gain_time']);
        }
        if (!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 获取玩家卡册评分
     *        优先读取独立字符串 key（incrBy 方式累加），
     *        若为空则回退到 reload 后写入 player_card_book hash 的 score 字段。
     */
    public function getPlayerCardBookScore($playerId) {
        $key = tt_create_rkey(array(self::PLAYER_CARD_BOOK_SCORE_KEY, $playerId));
        $score = (int)$this->redis->get($key);

        // 回退：reloadPlayerCardBookInfo 写入 player_card_book hash 的 score 字段
        if ($score === 0) {
            $info = $this->getPlayerCardBookInfo($playerId, array('score'));
            if (!empty($info['score'])) {
                $score = (int)$info['score'];
            }
        }

        return $score;
    }

    /**
     * @desc 累加玩家卡册评分（同时持久化到 player_card_book hash）
     */
    public function incrPlayerCardBookScore($playerId, $score, $ttl) {
        $key = tt_create_rkey(array(self::PLAYER_CARD_BOOK_SCORE_KEY, $playerId));
        $this->redis->incrBy($key, $score);
        $this->redis->expireAt($key, $ttl);
        // 持久化到 player_card_book hash（score 列）
        $cbKey = tt_create_rkey(array(self::PLAYER_CARD_BOOK_KEY, $playerId));
        $this->redis->hIncrBy($cbKey, 'score', $score);
    }
}
