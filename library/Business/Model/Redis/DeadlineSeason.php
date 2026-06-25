<?php
class Model_Redis_DeadlineSeason extends Model_Redis_Base {
    //入库表：玩家信息
    const TABLE_PLAYER_DEADLINE_SEASON = "player_deadline_season";
    //入库表：玩家单次参赛信息
    const TABLE_PLAYER_DEADLINE_SEASON_PERIOD = "player_deadline_season_period";
    //入库表：玩家单个类型信息
    const TABLE_PLAYER_DEADLINE_SEASON_TYPE = "player_deadline_season_type";
    //单个房间加入的玩家集合zlist
    const DEADLINE_SEASON_PERIOD_LIST = "deadline_season_period_join_list";

    //单周创建的赛季记录(避免重复创建)
    const DEADLINE_SEASON_PERIOD_CREATE_LIST = "deadline_season_period_create_list";


    //玩家活动积分排序 1=积分榜 2=冠军榜
    //const DEADLINE_SEASON_SCORE_RANK = "deadline_season_rank_list";

    //获取玩家限时联赛信息
    public function getPlayerDeadlineSeason($playerId, $fields = array()){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_DEADLINE_SEASON, $playerId));
        $result =  $this->getInfoByKey($key, $fields);
        return $result;
    }

    //设置玩家限时联赛信息
    public function setPlayerDeadlineSeason($playerId, $fields, $playerExpireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_DEADLINE_SEASON, $playerId));
        $this->redis->hMset($key, $fields);
        if($playerExpireTime > 0){
            $this->redis->expireAt($key, $playerExpireTime);
        }
    }

    //玩家限时联赛类型数据++
    public function hincrPlayerDeadlineSeason($playerId, $field, $addNum, $playerExpireTime = 0){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_DEADLINE_SEASON, $playerId));
        $this->redis->hIncrBy($key, $field , $addNum);
        if($playerExpireTime > 0){
            $this->redis->expireAt($key, $playerExpireTime);
        }
    }


    //获取玩家限时联赛期次信息
    public function getPlayerDeadlinePeriodInfo($playerId, $period, $deadlineSeasonId, $fields = array()){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_DEADLINE_SEASON_PERIOD, $playerId,  $period, $deadlineSeasonId));
        $result =  $this->getInfoByKey($key, $fields);
        return $result;
    }

    //获取多个玩家限时联赛期次信息
    public function mGetPlayerDeadlinePeriodInfo($playerIds, $period, $deadlineSeasonId, $hashKeys = array()){
        $keys = [];
        foreach ($playerIds as $playerId) {
            $keys[] = tt_create_rkey(array(self::TABLE_PLAYER_DEADLINE_SEASON_PERIOD, $playerId,  $period, $deadlineSeasonId));
        }
        return $this->redis->pipeline($keys, 'hMGet', $hashKeys);
    }

    //设置玩家限时联赛期次信息
    public function setPlayerDeadlinePeriodInfo($playerId, $period, $deadlineSeasonId, $fields, $playerExpireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_DEADLINE_SEASON_PERIOD, $playerId, $period, $deadlineSeasonId));
        $this->redis->hMset($key, $fields);
        if($playerExpireTime > 0){
            $this->redis->expireAt($key, $playerExpireTime);
        }
    }

    //获取玩家限时联赛类型信息
    public function getPlayerDeadlineTypeInfo($playerId, $type, $fields = array()){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_DEADLINE_SEASON_TYPE, $playerId, $type));
        $result =  $this->getInfoByKey($key, $fields);
        return $result;
    }

    //保存玩家限时联赛类型信息
    public function setPlayerDeadlineTypeInfo($playerId, $type, $fields, $playerExpireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_DEADLINE_SEASON_TYPE, $playerId, $type));
        $this->redis->hMset($key, $fields);
        if($playerExpireTime > 0){
            $this->redis->expireAt($key, $playerExpireTime);
        }
    }

    //玩家限时联赛类型数据++
    public function hincrPlayerDeadlineTypeInfo($playerId, $type, $field, $addNum, $playerExpireTime = 0){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_DEADLINE_SEASON_TYPE, $playerId, $type));
        $this->redis->hIncrBy($key, $field , $addNum);
        if($playerExpireTime > 0){
            $this->redis->expireAt($key, $playerExpireTime);
        }
    }

    //单个房间加入玩家++
    public function addDeadlinePeriodJoinList($playerId, $joinTime, $period, $deadlineSeasonId, $saveServerId, $activityExpireTime){
        $key = tt_create_rkey(array(self::DEADLINE_SEASON_PERIOD_LIST, $period, $deadlineSeasonId, $saveServerId));
        $this->solidRedis->zAdd($key, $joinTime, $playerId);
        if($activityExpireTime > 0){
            $this->solidRedis->expire($key, $activityExpireTime);
        }
    }

    //获取玩家加入房间score
    public function getPlayerDeadlinePeriodJoin($playerId, $period, $deadlineSeasonId, $saveServerId){
        $key = tt_create_rkey(array(self::DEADLINE_SEASON_PERIOD_LIST, $period, $deadlineSeasonId, $saveServerId));
        $this->solidRedis->zScore($key, $playerId);
    }

    //获取单个房间加入玩家列表
    public function getDeadlinePeriodJoinList($period, $deadlineSeasonId, $saveServerId, $start =0, $end =-1 ,$withscores = false){
        $key = tt_create_rkey(array(self::DEADLINE_SEASON_PERIOD_LIST, $period, $deadlineSeasonId, $saveServerId));
        $result = $this->solidRedis->zRevRange($key, $start, $end, $withscores);
        return $result;
    }

    //获取本房间参与人数
    public function getDeadlinePeriodJoinNum($period, $deadlineSeasonId, $saveServerId){
        $key = tt_create_rkey(array(self::DEADLINE_SEASON_PERIOD_LIST, $period, $deadlineSeasonId, $saveServerId));
        return (int)$this->solidRedis->zCard($key);
    }

    /**
     * 创建本周限时联赛
     * @param int $playerId
     */
    public function triggerCreatePeriodDeadlineSeason($currPeriod, $id, $saveServerId, $serverId){
        $data = array(
            'period' =>$currPeriod,
            'id'=>$id,
            'save_server_id' => $saveServerId,
            'server_id' => $serverId,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $id, 'createPeriodDeadlineSeason', $data);
    }

    /**
     * 获取单周创建的赛季列表
     */
    public function getPeriodCreateDeadlineSeason($period, $deadlineSeasonId, $saveCurrServerId){
        $key = tt_create_rkey(array(self::DEADLINE_SEASON_PERIOD_CREATE_LIST, $period, $deadlineSeasonId, $saveCurrServerId));
        return $this->solidRedis->hGetAll($key);
    }

    /**
     * 保存单周创建的赛季列表
     */
    public function setPeriodCreateDeadlineSeason($period, $deadlineSeasonId, $saveCurrServerId, $newSeasonList){
        $key = tt_create_rkey(array(self::DEADLINE_SEASON_PERIOD_CREATE_LIST, $period, $deadlineSeasonId, $saveCurrServerId));
        $this->solidRedis->hMSet($key, $newSeasonList);
        $this->solidRedis->expire($key, 86400 * 15);
    }

    /**
     * 修改key名
     * @param $oldKey
     * @param $newKey
     */
    public function solidRename($oldKey, $newKey){
        $this->solidRedis->rename($oldKey, $newKey);
    }

    //大区排行榜，不分小区
//    public function addDeadlineSeasonScoreRank($type, $batchNo, $addScore, $playerId, $expireTime){
//        $key = tt_create_rkey(array(self::DEADLINE_SEASON_SCORE_RANK, $type, $batchNo));
//        $this->solidRedis->zIncrBy($key, $addScore, $playerId);
//        if($expireTime > 0){
//            $this->solidRedis->expireAt($key, $expireTime);
//        }
//    }
//
//    public function getDeadlineSeasonScoreRank($type, $batchNo, $member){
//        $key = tt_create_rkey(array(self::DEADLINE_SEASON_SCORE_RANK, $type, $batchNo));
//        $rank = $this->solidRedis->zRevRank($key, $member);
//        return $rank;
//    }
//
//    public function getDeadlineSeasonScoreList($type, $batchNo, $start = 0, $end = -1, $withscores = false){
//        $key = tt_create_rkey(array(self::DEADLINE_SEASON_SCORE_RANK, $type, $batchNo));
//        $list = $this->solidRedis->zRevRange($key, $start, $end, $withscores);
//        return $list;
//    }
}
