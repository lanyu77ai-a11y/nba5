<?php
class Model_Redis_NameMatch extends Model_Redis_Base {
    /**
     * 冠名比赛详情表
     */
    const NAME_MATCH_TABLE = 'name_match';

    /**
     * 冠名比赛记录
     */
    const NAME_MATCH_HISTORY = 'name_match_history';

    /**
     *  订阅比赛记录
     */
    const SUBSCRIBE_MATCH_LIST = 'subscribe_match_list';

    /**
     * 玩家分享比赛列表
     */
    const PLAYER_SHARE_MATCH_LIST = 'player_share_match_list';

    /**
     * 全服分享比赛列表
     */
    const SERVER_SHARE_MATCH_LIST = 'server_share_match_list';

    /**
     *  单日分享比赛列表
     */
    const DAILY_SHARE_MATCH_LIST = 'dayily_share_match_list';
    /**
     * 获取单个冠名比赛信息
     * @param $serverId
     * @param $day
     * @param $num
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getNameMatchInfo($serverId, $day, $num, $fields=[]){
        $key = tt_create_rkey([self::NAME_MATCH_TABLE, $serverId, $day, $num]);
        return $this->getInfoByKey($key, $fields);
    }

    /**
     * 设置单个冠名比赛信息
     * @param $serverId
     * @param $day
     * @param $num
     * @param $fields
     * @param $expireSeconds
     */
    public function setNameMatchInfo($serverId, $day, $num, $fields, $expireSeconds){
        $key = tt_create_rkey([self::NAME_MATCH_TABLE, $serverId, $day, $num]);
        $this->redis->hMset($key, $fields);
        $this->redis->expire($key, $expireSeconds);
    }

    /**
     * 获取冠名比赛记录
     * @param $serverId
     * @param $day
     * @param $num
     * @param bool $withScores
     * @return array|void
     */
    public function getNameMatchHistory($serverId, $day, $num, $withScores = false){
        $key = tt_create_rkey([self::NAME_MATCH_HISTORY, $serverId, $day, $num]);
        return $this->redis->zRevRange($key, 0, -1 , $withScores);
    }

    /**
     * 新增冠名比赛记录
     * @param $serverId
     * @param $day
     * @param $num
     * @param bool $withScores
     * @return array|void
     */
    public function addNameMatchHistory($serverId, $day, $num, $score, $member, $expireSeconds){
        $key = tt_create_rkey([self::NAME_MATCH_HISTORY, $serverId, $day, $num]);
        $this->redis->zAdd($key, $score, $member);
        $this->redis->expire($key, $expireSeconds);
    }

    /**
     * 获取玩家已订阅的比赛列表
     * @param $serverId
     * @param $day
     * @param $num
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getSubscribeMatchList($playerId, $day, $withscores = false){
        $key = tt_create_rkey([self::SUBSCRIBE_MATCH_LIST, $playerId, $day]);
        return $this->redis->zRevRange($key, 0, -1,  $withscores);
    }

    /**
     * 添加玩家已订阅的比赛列表
     * @param $playerId
     * @param $day
     * @param $matchId
     * @param $expireSeconds
     */
    public function setSubscribeMatchList($playerId, $day, $matchId, $expireSeconds){
        $key = tt_create_rkey([self::SUBSCRIBE_MATCH_LIST, $playerId, $day]);
        $this->redis->zAdd($key, tt_time(), $matchId);
        $this->redis->expire($key, $expireSeconds);
    }

    /**
     * 取消订阅比赛
     * @param $playerId
     * @param $day
     * @param $matchId
     */
    public function remSubscribeMatchList($playerId, $day, $matchId){
        $key = tt_create_rkey([self::SUBSCRIBE_MATCH_LIST, $playerId, $day]);
        $this->redis->zRem($key, $matchId);
    }

    /**
     * 一键取消全部订阅比赛
     * @param $playerId
     * @param $day
     * @param $matchId
     */
    public function delSubscribeMatchList($playerId, $day){
        $key = tt_create_rkey([self::SUBSCRIBE_MATCH_LIST, $playerId, $day]);
        $this->redis->delete($key);
    }

    /**
     * 订阅score
     */
    public function getSubscribeScore($playerId, $day, $matchId){
        $key = tt_create_rkey([self::SUBSCRIBE_MATCH_LIST, $playerId, $day]);
        return $this->redis->zScore($key, $matchId);
    }

    /**
     * 新增玩家分享比赛记录
     * @param $serverId
     * @param $day
     * @param $num
     * @param bool $withScores
     * @return array|void
     */
    public function addPlayerShareMatchList($playerId, $day,$member, $time, $expireSeconds){
        $key = tt_create_rkey([self::PLAYER_SHARE_MATCH_LIST, $playerId, $day]);
        $this->redis->zAdd($key, $time, $member);
        $this->redis->expire($key, $expireSeconds);
    }

    /**
     * 获取玩家分享比赛记录
     * @param $playerId
     * @param $day
     * @param bool $withscores
     * @return array|void
     */
    public function getPlayerShareMatchList($playerId, $day, $withscores = false){
        $key = tt_create_rkey([self::PLAYER_SHARE_MATCH_LIST, $playerId, $day]);
        return $this->redis->zRevRange($key, 0, -1,  $withscores);
    }

    /**
     * 新增全服分享比赛记录
     * @param $serverId
     * @param $day
     * @param $num
     * @param bool $withScores
     * @return array|void
     */
    public function addServerShareMatchList($serverId, $day, $member, $time, $maxNum , $expireSeconds){
        $key = tt_create_rkey([self::SERVER_SHARE_MATCH_LIST, $serverId, $day]);
        $this->redis->zAdd($key, $time, $member);
        $currCount = (int)$this->redis->zCard($key);
        if($currCount >= $maxNum){
            $this->redis->zRemRangeByRank($key, 0, $currCount - $maxNum);
        }
        $this->redis->expire($key, $expireSeconds);
    }

    /**
     * 获取全服分享比赛记录
     * @param $playerId
     * @param $day
     * @param bool $withscores
     * @return array|void
     */
    public function getServerShareMatchList($serverId, $day, $start, $end, $withscores = false){
        $key = tt_create_rkey([self::SERVER_SHARE_MATCH_LIST, $serverId, $day]);
        return $this->redis->zRevRange($key, $start, $end,  $withscores);
    }

    /**
     * 获取排序
     */
    public function getServerShareMatchRank($serverId, $day,$member){
        $key = tt_create_rkey([self::SERVER_SHARE_MATCH_LIST, $serverId, $day]);
        return (int)$this->redis->zRevRank($key, $member);
    }

    /**
     * 获取总量
     */
    public function getServerShareMatchCount($serverId, $day){
        $key = tt_create_rkey([self::SERVER_SHARE_MATCH_LIST, $serverId, $day]);
        return (int)$this->redis->zCard($key);
    }

    /**
     * 保存单日分享比赛列表
     * @param $serverId
     * @param $day
     * @param $code
     * @param $str
     * @param $expireSeconds
     */
    public function addDayShareMatch($serverId, $day, $code, $str, $expireSeconds){
        $key = tt_create_rkey([self::DAILY_SHARE_MATCH_LIST, $serverId, $day]);
        $this->redis->hset($key, $code, $str);
        $this->redis->expire($key, $expireSeconds);
    }

    /**
     * 获取单日分享的比赛信息
     * @param $serverId
     * @param $day
     * @param $code
     * @return array|bool|int|string
     */
    public function getDayShareMatch($serverId, $day, $code){
        $key = tt_create_rkey([self::DAILY_SHARE_MATCH_LIST, $serverId, $day]);
        return $this->redis->hGet($key, $code);
    }



}