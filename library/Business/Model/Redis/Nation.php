<?php
class Model_Redis_Nation extends Model_Redis_Base {

    const PREFIX = 'center_nation';

    //各个服历史参与期数  合服rename
    const SERVER_PERIOD_LIST = 'server_period_list';
    //各批次 正在进行中的期数 (不过期) 不合服
    const PERIOD_INDEX_LIVE = "period_index_live";
    //全国大赛表  合服rename(冠军id)
    const NATION_TABLE = "nation";
    //玩家单期全国大赛信息  合服rename
    const PLAYER_PERIOD_NATION_TABLE = "player_period_nation";

    //玩家历史参与的全国大赛列表  合服rename
    const PLAYER_HISTORY_NATION_LIST = "player_history_nation_list";

    //每一轮玩家坑位列表  合服rename
    const COUNTRY_PLAYER_POS_LIST = "country_player_pos_list";

    //全国大赛种子等级列表 合服rename
    const NATION_SEED_PLSYER_LIST = "nation_seed_player_list";

    //县种子队集合  合服rename
    const NATION_COUNTRY_SEEED_LIST = "nation_country_seed_list";

    //县大赛玩家排名(16天过期)  合服rename
    const COUNTRY_RANK_PLAYER_LIST = 'country_rank_player_list';

    //各个县比赛列表 不用合服
    const COUNTRY_MATCH_LIST = "country_match_list";
    //跨服比赛表   合服rename
    const TABLE_CENTER_MATCH = "center_match";
    //跨服玩家信息  合服rename
    const CENTER_PLAYER_TABLE = "center_player";

    //猜全国总冠军  单服玩家信息不合服
    const NATION_CHAMPION_PLAYER_ODDS = 'nation_champion_player_odds';

    //猜全国大赛比赛胜者 单服玩家信息不合服
    const NATION_ROUND_MATCH_PLAYER_ODDS = 'nation_round_match_player_odds';

    //玩家全国大赛生涯信息 单服玩家信息不合服
    const PLAYER_NATION_CAREER_TABLE = "player_nation_career";

    //全国大赛竞猜玩家id 单服玩家信息不合服
    const NATION_ODDS_PLAYER_LIST = 'nation_odds_player_list';

    /**
     * 修改跨服key名
     * @param $oldKey
     * @param $newKey
     */
    public function crossRename($oldKey, $newKey){
        $this->crossRedis->rename($oldKey, $newKey);
    }

    /**
     * 获取单服最近一次参与信息
     * @param $bigServerId
     * @param $subServerId
     * @param $period
     * @return int
     */
    public function getServerPeriodIndex($bigServerId, $subServerId){
        $historyKey = tt_create_rkey(array(self::PREFIX, self::SERVER_PERIOD_LIST, $bigServerId, $subServerId));
        $list = $this->crossRedis->zRevRange($historyKey, 0, 0);
        if(!empty($list)){
            return current($list);
        }
        return "";
    }

    /**
     * 获取跨服全国大赛信息
     * @param $id
     * @return int
     */
    public function getCenterNationInfo($period, $periodIndex, $fields = array()) {
        $key = tt_create_rkey(array(self::NATION_TABLE, $period, $periodIndex));
        if(!empty($fields)) {
            $result =  $this->crossRedis->hMGet($key, $fields);
        }else{
            $result = $this->crossRedis->hGetAll($key);
            unset($result['server_list'], $result['template_server_list']);
        }
        return $result;
    }

    /**
     * 保存跨服全国大赛信息
     * @param $period
     * @param $periodIndex
     * @param $data
     */
    public function setCenterNationInfo($period, $periodIndex, $data) {
        $key = tt_create_rkey(array(self::NATION_TABLE, $period, $periodIndex));
        $this->crossRedis->hMSet($key, $data);
    }

    /**
     * 获取玩家历史参与记录
     * @param $playerIdStr
     * @param $minScore
     * @param $maxScore
     * @param bool $withscores
     * @return mixed
     */
    public function getPlayerHisListByScore($playerIdStr, $minScore, $maxScore, $withscores = false){
        $historyKey = tt_create_rkey(array(self::PREFIX, self::PLAYER_HISTORY_NATION_LIST, $playerIdStr));
        $list = $this->crossRedis->zRangeByScore($historyKey, $minScore, $maxScore, $withscores);
        return $list;
    }

    /**
     * 获取玩家单期参与信息
     * @param $playerIdStr
     * @param $period
     * @param $periodIndex
     * @param array $fields
     * @return array
     */
    public function getPlayerNationByPeriod($playerIdStr, $period, $periodIndex, $fields = array()){
        if(empty($periodIndex)){
            $historyList = $this->getPlayerHisListByScore($playerIdStr, $period, $period);
            if($historyList) {
                $historyStr = current($historyList);
                list($joinPeriod, $periodIndex) = explode(":", $historyStr);
            }
        }
        $result = array();
        if($periodIndex){
            $key = tt_create_rkey(array(self::PLAYER_PERIOD_NATION_TABLE, $period, $periodIndex, $playerIdStr));
            if(!empty($fields)) {
                $result =  $this->crossRedis->hMGet($key, $fields);
            }else{
                $result = $this->crossRedis->hGetAll($key);
            }
            if($result && isset($result['pos_list'])){
                $result['pos_list'] = json_decode($result['pos_list'] , true);
            }
        }
        return $result;
    }

    /**
     * 批量获取玩家数据
     * @param $matchIds
     * @param $hashKeys
     * @return array|false|null
     * @throws Exception
     */
    public function getPlayerPeriodNationList($playerIdStrs ,$period, $periodIndex, $hashKeys) {
        $keys = [];
        foreach ($playerIdStrs as $playerIdStr) {
            $keys[] = tt_create_rkey(array(self::PLAYER_PERIOD_NATION_TABLE, $period, $periodIndex, $playerIdStr));
        }
        return $this->crossRedis->pipeline($keys, 'hMGet', $hashKeys);
    }

    /**
     * 批量获取跨服玩家信息
     * @param $centerPlayerIdStrs
     * @param $hashKeys
     * @return array|false|void
     * @throws Exception
     */
    public function getCenterPlayerList($centerPlayerIdStrs) {
        $keys = [];
        foreach ($centerPlayerIdStrs as $playerIdStr) {
            $keys[] =  tt_create_rkey([self::CENTER_PLAYER_TABLE, $playerIdStr]);
        }
        return $this->crossRedis->pipeline($keys, 'hGetAll');
    }

    /**
     * 保存玩家单期信息
     * @param $playerIdStr
     * @param $period
     * @param $periodIndex
     * @param $data
     */
    public function setPlayerNationByPeriod($playerIdStr, $period, $periodIndex, $data, $expireTime = 0){
        $key = tt_create_rkey(array(self::PLAYER_PERIOD_NATION_TABLE, $period, $periodIndex, $playerIdStr));
        $this->crossRedis->hMSet($key, $data);
        if($expireTime > 0){
            $this->crossRedis->expireAt($key, $expireTime);
        }
    }

    /**
     * 增加积分
     * @param $playerIdStr
     * @param $period
     * @param $periodIndex
     * @param $score
     */
    public function addPlayerNationByPeriodScore($playerIdStr, $period, $periodIndex, $score){
        $key = tt_create_rkey(array(self::PLAYER_PERIOD_NATION_TABLE, $period, $periodIndex, $playerIdStr));
        $this->crossRedis->hIncrBy($key, 'score', $score);
    }

    /**
     * 按条件查找单轮玩家列表
     * @param $period
     * @param $periodIndex
     * @param $countryId
     * @param $round
     * @param $minScore
     * @param $maxScore
     * @param bool $withscores
     * @return array
     */
    public function getRoundPlayerPosListByScore($period, $periodIndex, $countryId, $round, $minScore, $maxScore, $withscores = false){
        $countryPlayerKey = tt_create_rkey(array(self::PREFIX, self::COUNTRY_PLAYER_POS_LIST, $period , $periodIndex, $countryId , $round));
        $list = $this->crossRedis->zRangeByScore($countryPlayerKey , $minScore , $maxScore , $withscores);
        return $list;
    }

    /**
     * 获取单轮玩家数量
     * @param $period
     * @param $periodIndex
     * @param $countryId
     * @param $round
     * @return int
     */
    public function getRoundPlayerNum($period, $periodIndex, $countryId, $round){
        $countryPlayerKey = tt_create_rkey(array(self::PREFIX, self::COUNTRY_PLAYER_POS_LIST, $period , $periodIndex, $countryId , $round));
        $num = (int)$this->crossRedis->zCard($countryPlayerKey);
        return $num;
    }

    /**
     * 获取单轮玩家列表
     * @param $period
     * @param $periodIndex
     * @param $countryId
     * @param $round
     * @param bool $withScores
     * @return array|void
     */
    public function getRoundPlayerList($period, $periodIndex, $countryId, $round,$withScores = true){
        $roundPlayerKey = tt_create_rkey(array(self::PREFIX, self::COUNTRY_PLAYER_POS_LIST, $period , $periodIndex, $countryId , $round));
        $list = $this->crossRedis->zRange($roundPlayerKey , 0 , -1, $withScores);
        return $list;
    }

    /**
     * 获取玩家单轮/抽签所在位置
     * @param $period
     * @param $periodIndex
     * @param $countryId
     * @param $round
     * @param $playerStr
     * @return float
     */
    public function getRoundPlayerPos($period, $periodIndex, $countryId, $round,$playerStr){
        $roundPlayerKey = tt_create_rkey(array(self::PREFIX, self::COUNTRY_PLAYER_POS_LIST, $period , $periodIndex, $countryId , $round));
        $score = $this->crossRedis->zScore($roundPlayerKey , $playerStr);
        return $score;
    }

    /**
     * 保存玩家新一轮/抽签 所在位置
     * @param $period
     * @param $periodIndex
     * @param $countryId
     * @param $round
     * @param $playerStr
     * @param $pos
     * @return int|void
     */
    public function addRoundPlayerPos($period, $periodIndex, $countryId, $round,$playerStr, $pos){
        $roundPlayerKey = tt_create_rkey(array(self::PREFIX, self::COUNTRY_PLAYER_POS_LIST, $period , $periodIndex, $countryId , $round));
        $score = $this->crossRedis->zAdd($roundPlayerKey , $pos,  $playerStr);
        return $score;
    }

    //玩家单轮所在位置==
    public function remRoundPlayerPos($period, $periodIndex, $countryId, $round,$playerStr){
        $roundPlayerKey = tt_create_rkey(array(self::PREFIX, self::COUNTRY_PLAYER_POS_LIST, $period , $periodIndex, $countryId , $round));
        $this->crossRedis->zRem($roundPlayerKey, $playerStr);
    }

    /**
     * 获取玩家全国大赛种子等级
     * @param $period
     * @param $periodIndex
     * @param $playerId
     * @return int
     */
    public function getPlayerNationSeedLevel($period, $periodIndex, $playerIdStr, $forceInt = false){
        $nationSeedPlayerKey =  tt_create_rkey(array(self::PREFIX , self::NATION_SEED_PLSYER_LIST , $period, $periodIndex));
        $seedLevel = $this->crossRedis->zScore($nationSeedPlayerKey  , $playerIdStr);
        if($forceInt){
            $seedLevel = (int)$seedLevel;
        }
        return $seedLevel;
    }

    /**
     * 获取全国大赛种子名单
     * @param $period
     * @param $periodIndex
     * @param bool $withScores
     * @return array|void
     */
    public function getNationSeedPlayerList($period, $periodIndex, $withScores = true){
        $nationSeedPlayerKey =  tt_create_rkey(array(self::PREFIX , self::NATION_SEED_PLSYER_LIST , $period, $periodIndex));
        $seedList = $this->crossRedis->zRange($nationSeedPlayerKey , 0 , -1 , $withScores);
        return $seedList;
    }

    /**
     * 获取全国大赛种子数量
     * @param $period
     * @param $periodIndex
     * @return int
     */
    public function getNationSeedPlayerNum($period, $periodIndex){
        $nationSeedPlayerKey =  tt_create_rkey(array(self::PREFIX , self::NATION_SEED_PLSYER_LIST , $period, $periodIndex));
        $seedNum = (int)$this->crossRedis->zCard($nationSeedPlayerKey);
        return $seedNum;
    }

    //全国大赛种子++
    public function addNationSeedPlayer($period, $periodIndex, $playerIdStr, $playerLevel){
        $nationSeedPlayerKey =  tt_create_rkey(array(self::PREFIX , self::NATION_SEED_PLSYER_LIST , $period, $periodIndex));
        $this->crossRedis->zAdd($nationSeedPlayerKey, $playerLevel, $playerIdStr);
    }

    //全国大赛种子--
    public function remNationSeedPlayer($period, $periodIndex, $playerIdStr){
        $nationSeedPlayerKey =  tt_create_rkey(array(self::PREFIX , self::NATION_SEED_PLSYER_LIST , $period, $periodIndex));
        $this->crossRedis->zRem($nationSeedPlayerKey, $playerIdStr);

    }

    /**
     * 查找单个县的比赛列表
     * @param $period
     * @param $periodIndex
     * @param $countryId
     * @param $minScore
     * @param $maxScore
     * @return mixe
     */
    public function getCountryMatchList($period, $periodIndex, $countryId, $minScore, $maxScore, $withScores = false){
        $countryMatchKey = tt_create_rkey(array(self::PREFIX, self::COUNTRY_MATCH_LIST, $period , $periodIndex, $countryId));
        $matchList = $this->crossRedis->zRangeByScore($countryMatchKey, $minScore, $maxScore, $withScores);
        return $matchList;
    }

    /**
     * 获取跨服比赛数据信息
     * @param $matchId
     * @param array $hashKeys
     * @return array|bool|int|string
     */
    public function getCenterMatchInfo($centerMatchId, array $fields = []) {
        $key = tt_create_rkey([self::TABLE_CENTER_MATCH, $centerMatchId]);
        if(!empty($fields)) {
            $result =  $this->crossRedis->hMGet($key, $fields);
        }else{
            $result = $this->crossRedis->hGetAll($key);
        }
        return $result;
    }

    /**
     * 批量获取跨服比赛数据信息
     * @param $centerMatchIds
     * @param $hashKeys
     * @return array|false|void
     * @throws Exception
     */
    public function getCenterMatchList($centerMatchIds, $hashKeys) {
        $keys = [];
        foreach ($centerMatchIds as $centerMatchId) {
            $keys[] = tt_create_rkey([self::TABLE_CENTER_MATCH, $centerMatchId]);
        }
        return $this->crossRedis->pipeline($keys, 'hMGet', $hashKeys);
    }

    //更新跨服比赛信息
    public function setCenterMatchInfo($centerMatchId, $data) {
        $key = tt_create_rkey([self::TABLE_CENTER_MATCH, $centerMatchId]);
        $this->crossRedis->hMSet($key, $data);
    }


    /**
     * 获取跨服玩家信息
     * @param $matchId
     * @param array $hashKeys
     * @return array|bool|int|string
     */
    public function getCenterPlayerInfo($centerPlayerIdStr, array $fields = []) {
        $key = tt_create_rkey([self::CENTER_PLAYER_TABLE, $centerPlayerIdStr]);
        if(!empty($fields)) {
            $result =  $this->crossRedis->hMGet($key, $fields);
        }else{
            $result = $this->crossRedis->hGetAll($key);
        }
        return $result;
    }

    /**
     * 保存玩家跨服信息
     * @param $centerPlayerIdStr
     * @param $fields
     */
    public function setCenterPlayerInfo($centerPlayerIdStr, $data) {
        $key = tt_create_rkey([self::CENTER_PLAYER_TABLE, $centerPlayerIdStr]);
        $this->crossRedis->hMSet($key, $data);
        $this->crossRedis->expire($key, 86400 * 60);
    }

    /**
     * 县种子列表
     * @param $period
     * @param $periodIndex
     * @param $countryId
     * @return array|void
     */
    public function getCountrySeedList($period, $periodIndex, $countryId, $withscores = false){
        $countrySeedKey = tt_create_rkey(array(self::PREFIX , self::NATION_COUNTRY_SEEED_LIST, $period, $periodIndex , $countryId));
        $seedList = $this->crossRedis->zRange($countrySeedKey , 0, -1, $withscores);
        return $seedList;
    }

    //县种子列表++
    public function addCountrySeedList($period, $periodIndex, $countryId, $seedStr, $seedRank){
        $countrySeedKey = tt_create_rkey(array(self::PREFIX , self::NATION_COUNTRY_SEEED_LIST, $period, $periodIndex , $countryId));
        $this->crossRedis->zAdd($countrySeedKey , $seedRank, $seedStr);
    }

    //县种子列表--
    public function remCountrySeedList($period, $periodIndex, $countryId, $seedStr){
        $countrySeedKey = tt_create_rkey(array(self::PREFIX , self::NATION_COUNTRY_SEEED_LIST, $period, $periodIndex , $countryId));
        $this->crossRedis->zRem($countrySeedKey , $seedStr);
    }

    /**
     * 获取玩家历史参与记录
     * @param $playerIdStr
     * @return array|void
     */
    public function getPlayerHisList($playerIdStr, $withscores = false){
        $historyKey = tt_create_rkey(array(self::PREFIX, self::PLAYER_HISTORY_NATION_LIST, $playerIdStr));
        $result = $this->crossRedis->zRevRange($historyKey, 0, -1, $withscores);
        return $result;
    }

    /**
     * 玩家历史参与记录++
     * @param $playerIdStr
     * @param $period
     * @param $periodIndex
     */
    public function addPlayerHisList($playerIdStr, $period, $periodIndex, $expireTime = 0){
        $historyKey = tt_create_rkey(array(self::PREFIX, self::PLAYER_HISTORY_NATION_LIST, $playerIdStr));
        $addStr = tt_create_rkey(array($period, $periodIndex));
        $this->crossRedis->zAdd($historyKey, $period, $addStr);
        if($expireTime > 0){
            $this->crossRedis->expireAt($historyKey, $expireTime);
        }
    }

    /**
     * 本服历史参与期数
     * @param $bigServerId
     * @param $subServerId
     * @return array|void
     */
    public function getServerHisList($bigServerId, $subServerId, $withscores = false){
        $historyKey = tt_create_rkey(array(self::PREFIX, self::SERVER_PERIOD_LIST, $bigServerId, $subServerId));
        $result = $this->crossRedis->zRevRange($historyKey, 0, -1, $withscores);
        return $result;
    }

    /**
     * 本服历史参与期数排名
     * @param $bigServerId
     * @param $subServerId
     * @param $period
     * @return int
     */
    public function getServerHisPeriodRank($bigServerId, $subServerId, $periodStr){
        $historyKey = tt_create_rkey(array(self::PREFIX, self::SERVER_PERIOD_LIST, $bigServerId, $subServerId));
        $rank = $this->crossRedis->zRank($historyKey , $periodStr);
        return $rank;
    }

    /**
     * 猜冠军++
     */
    public function addNationChampionOdds($period, $periodIndex, $playerId, $oddsStr, $oddsNum){
        $oddsKey = tt_create_rkey(array(self::NATION_CHAMPION_PLAYER_ODDS, $period, $periodIndex, $playerId));
        $this->redis->hIncrBy($oddsKey, $oddsStr, $oddsNum);
        $this->redis->expire($oddsKey, 86400 * 15);
    }

    /**
     * 猜冠军列表
     */
    public function getNationChampionOddsList($period, $periodIndex, $playerId){
        $oddsKey = tt_create_rkey(array(self::NATION_CHAMPION_PLAYER_ODDS, $period, $periodIndex,$playerId));
        return $this->redis->hGetAll($oddsKey);
    }

    /**
     * 猜比赛数据++
     */
    public function setNationMatchOddsInfo($period, $periodIndex, $matchId,  $playerId, $oddsStr, $data){
        $oddsKey = tt_create_rkey(array(self::NATION_ROUND_MATCH_PLAYER_ODDS, $period, $periodIndex, $matchId, $playerId));
        $this->redis->hset($oddsKey, $oddsStr, $data, true);
        $this->redis->expire($oddsKey, 86400 * 15);
    }

    /**
     * 竞猜玩家++
     * @param $period
     * @param $periodIndex
     * @param $playerId
     * @param $round
     * @param int $type
     */
    public function addOddsPlayerList($period, $periodIndex, $round, $playerId, $type = 1){
        $oddsListKey = tt_create_rkey(array(self::NATION_ODDS_PLAYER_LIST, $period, $periodIndex, $round, $type));
        $this->redis->sAdd($oddsListKey, $playerId);
        $this->redis->expire($oddsListKey, 86400 * 15);
    }

    /**
     * 获取猜比赛列表
     */
    public function getNationMatchOddsInfo($period, $periodIndex, $matchId, $playerId){
        $oddsKey = tt_create_rkey(array(self::NATION_ROUND_MATCH_PLAYER_ODDS, $period, $periodIndex, $matchId, $playerId));
        return $this->redis->hGetAll($oddsKey);
    }

//    /**
//     * 猜比赛数据++
//     */
//    public function setNationMatchOdds($period, $periodIndex, $round,  $playerId, $oddsStr, $data){
//        $oddsKey = tt_create_rkey(array(self::NATION_MATCH_PLAYER_ODDS, $period, $periodIndex, $round, $playerId));
//        $this->redis->hset($oddsKey, $oddsStr, $data, true);
//        $this->redis->expire($oddsKey, 86400 * 15);
//    }
//
//    /**
//     * 获取猜比赛列表
//     */
//    public function getNationMatchOdds($period, $periodIndex, $round, $playerId){
//        $oddsKey = tt_create_rkey(array(self::NATION_MATCH_PLAYER_ODDS, $period, $periodIndex, $round, $playerId));
//        return $this->redis->hGetAll($oddsKey);
//    }

    /**
     * 生涯增加数量
     * @param $playerId
     * @param $type
     * @param $subType
     * @param int $addNum
     */
    public function addPlayerNationCareerNum($playerId, $type, $subType, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_NATION_CAREER_TABLE, $playerId, $type, $subType));
        $this->redis->hIncrBy($key, "num" , 1);
        if($expireTime > 0){
            $this->redis->expireAt($key, $expireTime);
        }
    }

    /**
     * 获取玩家生涯信息
     * @param $playerId
     * @param $type
     * @param $subType
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getNationCareer($playerId, $type, $subType, array $fields = []){
        $key = tt_create_rkey(array(self::PLAYER_NATION_CAREER_TABLE, $playerId, $type, $subType));
        if(!empty($fields)) {
            $result =  $this->redis->hMGet($key, $fields);
        }else{
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * 保存玩家生涯信息
     * @param $playerId
     * @param $type
     * @param $subType
     * @param $data
     */
    public function setNationCareer($playerId, $type, $subType, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_NATION_CAREER_TABLE, $playerId, $type, $subType));
        $this->redis->hMSet($key, $data);
        if($expireTime > 0){
            $this->redis->expireAt($key, $expireTime);
        }
    }

    /**
     * 本服务器历史参与++
     * @param $bigServerId
     * @param $subServerId
     * @param $period
     * @param $periodIndex
     */
    public function addServerLivePeriodIndex($bigServerId, $subServerId, $period, $periodIndex){
        $addStr = tt_create_rkey(array($period, $periodIndex));
        $hisKey = tt_create_rkey(array(self::PREFIX , self::SERVER_PERIOD_LIST , $bigServerId, $subServerId));
        $this->crossRedis->zAdd($hisKey, $period, $addStr);
    }

    /**
     * 获取批次号 正在进行中的期数
     * @param $periodIndex
     * @return array|bool|string
     */
    public function getIndexLivePeriod($periodIndex){
        $periodIndexLiveKey = tt_create_rkey(array(self::PREFIX, self::PERIOD_INDEX_LIVE, $periodIndex));
        return (int)$this->crossRedis->get($periodIndexLiveKey);
    }

    /**
     * 保存批次号 正在进行中的期数
     * @param $periodIndex
     * @param $period
     */
    public function setIndexLivePeriod($periodIndex, $period){
        $periodIndexLiveKey = tt_create_rkey(array(self::PREFIX, self::PERIOD_INDEX_LIVE, $periodIndex));
        $this->crossRedis->set($periodIndexLiveKey, $period);
    }

    /**
     * 获取单服指定期数参与信息
     * @param $bigServerId
     * @param $subServerId
     * @param $period
     * @return int
     */
    public function getServerSelectPeriodIndex($bigServerId, $subServerId, $period){
        $historyKey = tt_create_rkey(array(self::PREFIX, self::SERVER_PERIOD_LIST, $bigServerId, $subServerId));
        $list = $this->crossRedis->zRangeByScore($historyKey, $period, $period);
        if(!empty($list)){
            return current($list);
        }
        return "";
    }

    //获取县大赛玩家排名
    public function getCountryPlayerRank($period, $periodIndex, $withscores = true){
        $countryRankPlayerKey =  tt_create_rkey(array(self::PREFIX ,self::COUNTRY_RANK_PLAYER_LIST , $period, $periodIndex));
        $countryRankList = $this->crossRedis->zRange($countryRankPlayerKey , 0 , -1, $withscores);
        return $countryRankList;
    }

    //县大赛玩家排名++
    public function addCountryPlayerRank($period, $periodIndex, $playerStr, $outRound){
        $countryRankPlayerKey =  tt_create_rkey(array(self::PREFIX ,self::COUNTRY_RANK_PLAYER_LIST , $period, $periodIndex));
        $this->crossRedis->zAdd($countryRankPlayerKey , $outRound , $playerStr);
    }

    //县大赛玩家排名--
    public function remCountryPlayerRank($period, $periodIndex, $playerStr){
        $countryRankPlayerKey =  tt_create_rkey(array(self::PREFIX ,self::COUNTRY_RANK_PLAYER_LIST , $period, $periodIndex));
        $this->crossRedis->zRem($countryRankPlayerKey , $playerStr);
    }

}
