<?php
/*
 * 模拟对战
 */
class Model_Redis_Simulate extends Model_Redis_Base {
    const CROSS_ROOM_LIST = 'simulate_cross_room_list';//跨服房间列表(未满)
    const CROSS_PLAYER_JOIN_ROOM_PLAYER = 'simulate_cross_join_room_player';//正在进行的玩家房间，比赛结束删除

    const CROSS_PLAYER_SIMULATE_MATE_MATCH_LIST = 'player_simulate_mate_match_list';//匹配列表

    const TABLE_CROSS_PLAYER_SIMULATE_FIGHT_ROOM = 'player_simulate_fight_room';//模拟对战房间

    const TABLE_PLAYER_SIMULATE_ROOM = 'player_simulate_room';//玩家加入或创建的当前房间

    const CROSS_PLAYER_SIMULATE_SIMPLE_INFO = 'player_simulate_simple_info';//玩家简单信息：永久
    const CROSS_PLAYER_SIMULATE_INFO = 'player_simulate_info';//玩家名片信息

    const TABLE_PLAYER_SIMULATE_CARDS = 'player_simulate_cards';//玩家刷新的卡牌
    const CROSS_PLAYER_SIMULATE_CARDS = 'cross_player_simulate_cards';//玩家刷新的卡牌在跨服
    const TABLE_PLAYER_SIMULATE_LINEUP_CARDS = 'player_simulate_lineup_cards';//玩家当前阵容卡牌

    const TABLE_PLAYER_SIMULATE_MATE = 'player_simulate_mate';//模拟战匹配次数
    const PLAYER_SIMULATE_MATE_TIME = 'player_simulate_mate_time';//模拟战点击匹配开始时间，只用来倒计时

    const PLAYER_MATCH_LINEUP_INFO = 'player_match_lineup_info';  //玩家阵容信息
    const CROSS_PLAYER_MATCH_INFO = 'center_match';  //跨服比赛信息：需要和跨服key保持一致
    const CROSS_PLAYER_SIMULATE = 'player_simulate';//跨服战绩
    const CROSS_PLAYER_SIMULATE_DATE = 'player_simulate_date';//跨服每日战绩
    const CROSS_PLAYER_SIMULATE_STREAK = 'player_simulate_streak';//最佳得主

    const CROSS_RANK_LIST = 'cross_simulate_rank_list';//排名列表

    const CROSS_ROOM_EXPIRE_TIME = 2*86400;//房间过期时间
    const CROSS_PLAYER_INFO_TIME = 3600;//玩家名片过期时间：1h，结算后丢弃

    public function playerStrKey($serverId, $playerId){
        return $serverId.':'.$playerId;
    }


    /*
     * 获取未满的房间列表
     */
    public function getCrossRoomId(){
        $key = tt_create_rkey([self::CROSS_ROOM_LIST]);
        return $this->crossRedis->get($key);
    }


    /*
     * 删除房间(已满或取消)
     */
    public function delCrossRoomId(){
        $key = tt_create_rkey([self::CROSS_ROOM_LIST]);
        $this->crossRedis->delete($key);
    }

    /*
     * 获取正在进行中的玩家房间
     */
    public function getCrossPlayerJoinRoomId($playerStr){
        $key = tt_create_rkey([self::CROSS_PLAYER_JOIN_ROOM_PLAYER, $playerStr]);
        return (int)$this->crossRedis->get($key);
    }

    /*
     * 清理正在进行中的玩家房间
     */
    public function delCrossPlayerJoinRoomId($playerStr){
        $key = tt_create_rkey([self::CROSS_PLAYER_JOIN_ROOM_PLAYER, $playerStr]);
        $this->crossRedis->delete($key);
    }


    /**
     * [isExistPlayerSimulateMateMatch 玩家是否在等待列表中]
     * @param $playerId
     * @param $serverId
     * @param $count
     * @return array
     * @throws Exception
     * @Time: 2026/1/23   16:38
     */
    public function isExistPlayerSimulateMateMatch($playerStr){
        $key = tt_create_rkey([self::CROSS_PLAYER_SIMULATE_MATE_MATCH_LIST]);
        return (int)$this->crossRedis->sIsMember($key, $playerStr);
    }

    /*
     * 删除玩家进入等待列表
     */
    public function delPlayerSimulateMateMatchList($playerStr){
        $key = tt_create_rkey([self::CROSS_PLAYER_SIMULATE_MATE_MATCH_LIST]);
        $this->crossRedis->sRem($key, $playerStr);
    }

    /**
     * [addPlayerSimulateMateMatchList 添加玩家进入等待列表]
     * @param $playerStr
     * @Time: 2026/1/23   16:09
     */
    public function addPlayerSimulateMateMatchList($playerStr){
        $key = tt_create_rkey([self::CROSS_PLAYER_SIMULATE_MATE_MATCH_LIST]);
        $this->crossRedis->sAdd($key, $playerStr);
    }

    /**
     * [getPlayerCampItemId 获取房间ID]
     * @return int
     * @Time: 2026/1/19   17:17
     */
    public function getPlayerSimulateRoomId(){
        return $this->getCrossCreateId(self::TABLE_CROSS_PLAYER_SIMULATE_FIGHT_ROOM);
    }

    /**
     * [getCrossPlayerSimulateFightRoomInfo 获取跨服房间信息]
     * @param $roomId
     * @param $field
     * @return array|bool|int|string
     * @Time: 2026/1/20   13:26
     */
    public function getCrossPlayerSimulateFightRoomInfo($roomId, $field){
        $key = tt_create_rkey([self::TABLE_CROSS_PLAYER_SIMULATE_FIGHT_ROOM, $roomId]);
        return $this->crossRedis->hMGet($key, $field);
    }

    /**
     * [saveCrossPlayerSimulateFightRoomInfo 保存跨服房间信息]
     * @param $roomId
     * @param $data
     * @Time: 2026/1/20   13:26
     */
    public function saveCrossPlayerSimulateFightRoomInfo($roomId, $data){
        $key = tt_create_rkey([self::TABLE_CROSS_PLAYER_SIMULATE_FIGHT_ROOM, $roomId]);
        $this->crossRedis->hMSet($key, $data);
        $this->crossRedis->expire($key, self::CROSS_ROOM_EXPIRE_TIME);
    }

    /*
     * 获取玩家名片信息
     */
    public function getPlayerInfo($playerStr){
        $key = tt_create_rkey(array(self::CROSS_PLAYER_SIMULATE_INFO));
        return $this->crossRedis->hGet($key, $playerStr, true);
    }



    /**
     * [addPlayerInfo 添加玩家名片信息]
     * @param $playerStr
     * @param $info
     * @Time: 2026/1/20   15:37
     */
    public function addPlayerInfo($playerStr, $info) {
        $key = tt_create_rkey(array(self::CROSS_PLAYER_SIMULATE_INFO));
        $this->crossRedis->hSet($key, $playerStr, $info);
        $this->crossRedis->expire($key, self::CROSS_PLAYER_INFO_TIME);
    }

    /**
     * [getPlayerSimpleInfo 获取玩家简介信息，包含玩法上阵卡牌]
     * @param $playerStr
     * @return array|bool|int|string
     * @Time: 2026/1/20   16:10
     */
    public function getPlayerSimpleInfo($playerStr){
        $key = tt_create_rkey(array(self::CROSS_PLAYER_SIMULATE_SIMPLE_INFO));
        return $this->crossRedis->hGet($key, $playerStr, true);
    }

    /**
     * [addPlayerSimpleInfo 添加玩家简介信息,永久信息不含名片]
     * @param $playerStr
     * @param $info
     * @Author: Lvzhaoxing
     * @Time: 2026/1/20   15:53
     */
    public function addPlayerSimpleInfo($playerStr, $info){
        $key = tt_create_rkey(array(self::CROSS_PLAYER_SIMULATE_SIMPLE_INFO));
        $this->crossRedis->hSet($key, $playerStr, $info, true);
    }








    /**
     * [getPlayerSimulateRoomInfo 获取我当前加入的房间或创建的房间]
     * @param $playerId
     * @param $field
     * @return array|bool|int|string
     * @Time: 2026/1/19   17:44
     */
    public function getPlayerSimulateRoomInfo($playerId, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_SIMULATE_ROOM, $playerId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [savePlayerSimulateRoomInfo 保存我当前加入的房间或创建的房间]
     * @param $playerId
     * @param $data
     * @param $expireTime
     * @Time: 2026/1/19   17:46
     */
    public function savePlayerSimulateRoomInfo($playerId, $data, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_SIMULATE_ROOM, $playerId]);
        $this->redis->hMSet($key, $data);
        //$this->redis->expireAt($key, $expireTime);
        // 临时补丁：防止战斗出错，房间信息不释放，玩家无法短时间恢复加入
        $this->redis->expire($key, 1200);
    }

    /**
     * [getPlayerSimulateCards 获取玩家刷出的卡牌]
     * @param $playerId
     * @param $roomId
     * @param $field
     * @return array|bool|int|string
     * @Time: 2026/1/21   15:23
     */
    public function getPlayerSimulateCards($playerId, $roomId, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_SIMULATE_CARDS, $playerId, $roomId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [incrPlayerSimulateCards 保存玩家刷出的卡牌]
     * @param $playerId
     * @param $roomId
     * @param $field
     * @param $value
     * @Time: 2026/1/21   15:45
     */
    public function incrPlayerSimulateCards($playerId, $roomId, $field, $value){
        $key = tt_create_rkey([self::TABLE_PLAYER_SIMULATE_CARDS, $playerId, $roomId]);
        $this->redis->hIncrBy($key, $field, $value);
    }

        /**
     * [savePlayerSimulateCards 保存玩家刷出的卡牌]
     * @param $playerId
     * @param $roomId
     * @param $data
     * @param $expireTime
     * @Time: 2026/1/21   15:23
     */
    public function savePlayerSimulateCards($playerId, $roomId, $data, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_SIMULATE_CARDS, $playerId, $roomId]);
        $this->redis->hMSet($key, $data);
        //$this->redis->expireAt($key, $expireTime);
        // 房间过期，本信息无需保留，缩短生命维持期
        $this->redis->expire($key, self::CROSS_ROOM_EXPIRE_TIME);
    }

    /**
     * [getPlayerSimulateCards 获取玩家刷出的卡牌]
     * @param $playerId
     * @param $roomId
     * @param $field
     * @return array|bool|int|string
     * @Time: 2026/1/21   15:23
     */
    public function getCrossPlayerSimulateCards($playerStr){
        $key = tt_create_rkey([self::CROSS_PLAYER_SIMULATE_CARDS, $playerStr]);
        return $this->crossRedis->get($key, true);
    }

    /**
     * [savePlayerSimulateCards 保存玩家刷出的卡牌]
     * @param $playerId
     * @param $roomId
     * @param $data
     * @param $expireTime
     * @Time: 2026/1/21   15:23
     */
    public function saveCrossPlayerSimulateCards($playerStr, $data){
        $key = tt_create_rkey([self::CROSS_PLAYER_SIMULATE_CARDS, $playerStr]);
        $this->crossRedis->set($key, $data, true);
        $this->crossRedis->expire($key, self::CROSS_ROOM_EXPIRE_TIME);
    }


    /**
     * [getPlayerSimulateLineupCards 获取玩家阵容的卡牌]
     * @param $playerId
     * @param $roomId
     * @param $field
     * @return array|bool|int|string
     * @Time: 2026/1/21   15:23
     */
    public function getPlayerSimulateLineupCards($playerId, $roomId, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_SIMULATE_LINEUP_CARDS, $playerId, $roomId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [savePlayerSimulateLineupCards 保存玩家阵容的卡牌]
     * @param $playerId
     * @param $roomId
     * @param $data
     * @param $expireTime
     * @Time: 2026/1/21   15:23
     */
    public function savePlayerSimulateLineupCards($playerId, $roomId, $data, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_SIMULATE_LINEUP_CARDS, $playerId, $roomId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /*
     * 玩家阵容信息
     */
    public function getPlayerMatchLineupInfo($matchId){
        $key = tt_create_rkey([self::PLAYER_MATCH_LINEUP_INFO, $matchId]);
        return $this->crossRedis->get($key, true);
    }

    /*
     * 获取跨服比赛信息
     */
    public function getMatchInfo($matchId){
        $key = tt_create_rkey([self::CROSS_PLAYER_MATCH_INFO, $matchId]);
        return $this->crossRedis->hGetAll($key);
    }

    /*
     * 获取跨服总战绩
     */
    public function getCrossPlayerSimulateInfo($bigServerId, $playerId, $field){
        $key = tt_create_rkey(array(self::CROSS_PLAYER_SIMULATE, $bigServerId, $playerId));
        return $this->crossRedis->hMGet($key, $field);
    }

    /*
     * 批量获取跨服总战绩
     */
    public function pipeCrossPlayerSimulateList($playerStrs, $field){
        $keys = [];
        foreach ($playerStrs as $playerStr){
            list($bigServerId, $playerId) = explode(':', $playerStr);
            $keys[] = tt_create_rkey(array(self::CROSS_PLAYER_SIMULATE, $bigServerId, $playerId));
        }
        return $this->crossRedis->pipeline($keys, 'hMGet', $field);
    }

    /*
     * 获取今日跨服战绩
     */
    public function getCrossPlayerSimulateDateInfo($bigServerId, $playerId, $batch, $field){
        $key = tt_create_rkey(array(self::CROSS_PLAYER_SIMULATE_DATE, $bigServerId, $playerId, $batch));
        return $this->crossRedis->hMGet($key, $field);
    }

    /*
     * 获取最佳得主
     */
    public function getCrossPlayerSimulateStreakInfo($field){
        $key = tt_create_rkey([self::CROSS_PLAYER_SIMULATE_STREAK, 1]);
        return $this->crossRedis->hMGet($key, $field);
    }

    /*
     * 获取玩家点击匹配时间
     * type: 1 双人匹配
     */
    public function getPlayerSimulateMateTime($playerId, $type){
        $key = tt_create_rkey([self::PLAYER_SIMULATE_MATE_TIME, $playerId, $type]);
        return (int)$this->redis->get($key);
    }

    /*
     * 保存玩家点击匹配时间
     */
    public function savePlayerSimulateMateTime($playerId, $type, $time){
        $key = tt_create_rkey([self::PLAYER_SIMULATE_MATE_TIME, $playerId, $type]);
        $this->redis->set($key, $time);
        $this->redis->expire($key, 1200);
    }


    /***通行证*/

    /*
     * 获取通行证
     */
    public function getPlayerSimulateMateInfo($playerId, $batchNo, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_SIMULATE_MATE, $playerId, $batchNo]);
        return $this->getInfoByKey($key, $field);
    }

    /*
     * 保存通行证
     */
    public function incrPlayerSimulateMateInfo($playerId, $batchNo, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_SIMULATE_MATE, $playerId, $batchNo]);
        $this->redis->hIncrBy($key, 'mate_num', 1);
        $this->redis->expireAt($key, $expireTime);
    }

    /*
    * 获取跨服排行榜
    */
    public function getPlayerRankList($limit=-1 ,$withScore = true){
        $key = tt_create_rkey([self::CROSS_RANK_LIST]);
        return $this->crossRedis->zRevRange($key, 0, $limit, $withScore);
    }
}
