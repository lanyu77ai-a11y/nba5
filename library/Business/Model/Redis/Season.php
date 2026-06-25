<?php
class Model_Redis_Season extends Model_Redis_Base {
    /**
     * 联赛赛季表
     */
    const TABLE_SEASON = 'season';

    /**
     * 联赛球队表
     */
    const TABLE_SEASON_TEAM = 'season_team';

    /**
     * 联赛荣誉
     */
    const TABLE_SEASON_HONOR = 'season_honor';

    /**
     * 联赛荣誉列表
     */
    const SEASON_HONOR_LIST = 'season_honor_list';

    /**
     * 联赛-玩家赛季
     */
    const TABLE_PLAYER_SEASON = 'player_season';

    /**
     * 联赛-玩家荣誉
     */
    const TABLE_PLAYER_SEASON_HONOR = 'player_season_honor';

    /**
     * 联赛-赛季奖励（手动领取）
     */
    const TABLE_PLAYER_SEASON_REWARD = 'player_season_reward';

    /**
     * 联赛-每日数据
     */
    const TABLE_PLAYER_SEASON_DATE = 'player_season_date';

    /**
     * 联赛-赛季奖励数据
     */
    const TABLE_PLAYER_SEASON_REWARD_PERIOD = 'player_season_reward_period';

    /**
     * 联赛-每日奖励数据
     */
    const TABLE_PLAYER_SEASON_REWARD_DATE = 'player_season_reward_date';

    /**
     * 联赛-玩家参与赛季列表
     */
    const PLAYER_SEASON_LIST = 'player_season_list';

    /**
     * 段位对应可加入赛季列表
     */
    const LEVEL_SEASON_LIST = 'level_season_list';

    /**
     * 每期列赛列表
     */
    const SEASON_LIST = 'season_list';

    /**
     * 联赛球队-联赛id对应列表
     * hash[球队id => season_team.id]
     */
    const SEASON_TEAM_LIST = 'season_team_list';

    /**
     * 联赛球队-玩家id对应列表
     * hash[球队id => player_id]
     */
    const SEASON_TEAM_PLAYER_LIST = 'season_team_player_list';

    /**
     * 联赛赛程
     * hash [static.match.id => match.id]
     */
    const SEASON_MATCH_LIST = 'season_match_list';

    /**
     * 联赛比赛状态列表
     */
    const SEASON_MATCH_STATUS_LIST = 'season_match_status_list';

    /**
     * 联赛球队比赛列表
     */
    const SEASON_TEAM_MATCH_LIST = 'season_team_match_list';

    /**
     * 联赛球队比赛列表(静态数据备份，稳定后可替换成静态数据方法)
     */
    const SEASON_TEAM_MATCH_LIST_STATIC = 'season_team_match_list_static';

    /**
     * 联赛附加赛赛程
     * hash [static.match.id => match.id]
     */
    const SEASON_PLAYIN_MATCH_LIST = 'season_match_playin_list';


    /**
     * 联赛季后赛赛程
     * hash [static.match.id => match.id]
     */
    const SEASON_PLAYOFF_MATCH_LIST = 'season_match_playoff_list';

    /**
     * 联赛数据排行榜
     */
    const SEASON_DATA_LIST = 'season_data_list';

    /**
     * 联赛出战卡牌列表
     */
    const SEASON_DATA_PCID_LIST = 'season_data_pcid_list';

    /**
     * 联赛范特西积分列表[member=卡牌id score=范特西分]
     */
    const SEASON_FANTASY_SCORE_LIST = 'season_fantasy_score_list';

    /**
     * 联赛玩家范特西积分列表[member=卡牌id score=范特西分]
     */
    const SEASON_TEAM_FANTASY_SCORE_LIST = 'season_team_fantasy_score_list';

    /**
     * 联赛排行榜数据
     */
    const SEASON_DATA_INFO = 'season_data_info';

    /**
     * 联赛比赛数据统计(1=近5场胜利、2=进攻战术、3=防守战术)
     */
    const SEASON_MATCH_STATISTIC = 'season_match_statistic';

    /**
     * 季中赛赛程
     * round=game matchId
     */
    const MID_SEASON_MATCH_LIST = 'mid_season_match_list';

    /**
     * 联赛球队赛季数据
     */
    const TABLE_SEASON_TEAM_MATCH = 'season_team_match';

    /**
     * 联赛球队赛季球员数据
     */
    const TABLE_SEASON_TEAM_CARD = 'season_team_cards';

    /**
     * 联赛球队赛季球员列表
     */
    const SEASON_TEAM_CARD_LIST = 'season_team_card_list';

    /**
     * 赛季赛报
     */
    const TABLE_SEASON_REPORT = 'season_report';

    /**
     * 赛季赛报玩家浏览时间
     */
    const TABLE_PLAYER_SEASON_REPORT = 'player_season_report';

    /**
     * 赛季赛报玩家浏览时间
     */
    const SEASON_REPORT_LIST = 'season_report_list';


    /**
     * 常规赛卡牌排名列表
     */
    const REGULAR_CARD_LIST_RANK = 'season_regular_cards_rank';

    /**
     * 联赛比赛延迟列表
     */
    const SEASON_DELAY_MATCH_LIST = 'season_delay_match_list';

    /**
     * 季中赛仅限进入拉斯维加斯的4支球队(最后2场比赛)
     */
    const SEASON_MID_LAST_TEAM_LIST = 'season_mid_last_team_list';

    /**
     * 教练出场次数(0=主教练 1=所有教练)
     */
    const SEASON_COACH_TIMES_LIST = 'season_coach_times_list';

    public function getNewSeasonId() {
        return $this->getCreateId(self::TABLE_SEASON);
    }

    public function getNewTeamId($step) {
        return $this->getCreateId(self::TABLE_SEASON_TEAM, $step);
    }

    /**
     * 获取season_report表自增ID
     * @return int
     */
    public function getNewSeasonReportId() {
        return $this->getCreateId(self::TABLE_SEASON_REPORT);
    }

    public function getSeasonInfo($seasonId, array $hashKeys = []) {
        $key = tt_create_rkey([self::TABLE_SEASON, $seasonId]);
        return $this->getInfoByKey($key, $hashKeys, true);
    }

    public function getSeasonInfoList($seasonIds, array $hashKeys = []) {
        $keys = [];
        foreach ($seasonIds as $seasonId) {
            $keys[] = tt_create_rkey([self::TABLE_SEASON, $seasonId]);
        }
        return $this->solidRedis->pipeline($keys, 'hMGet', $hashKeys);
    }

    public function setSeasonInfo($seasonId, $hashKeys, $expireTime = 0) {
        $key = tt_create_rkey([self::TABLE_SEASON, $seasonId]);
        $this->solidRedis->hMSet($key, $hashKeys);
        if ($expireTime) {
            $this->solidRedis->expire($key, $expireTime);
        }
    }

    public function hIncrBySeasonInfo($seasonId, $hashKeys) {
        $key = tt_create_rkey([self::TABLE_SEASON, $seasonId]);
        foreach ($hashKeys as $k => $v) {
            $this->solidRedis->hIncrBy($key, $k, $v);
        }
    }

    public function setSeasonList($period, $seasonId, $expireTime = 0) {
        $key = tt_create_rkey([self::SEASON_LIST, $period]);
        $this->solidRedis->sAdd($key, $seasonId);
        if($expireTime) {
            $this->solidRedis->expire($key, $expireTime);
        }
    }

    /**
     * 赛季联盟列表
     * key=season_id value=常规赛结束时间
     * @param $period
     * @return array[]
     */
    public function getSeasonList($period) {
        $key = tt_create_rkey([self::SEASON_LIST, $period]);
        return $this->solidRedis->sMembers($key);
    }

    public function getSeasonTeamInfoList($seasonTeamIds, array $hashKeys = []) {
        $keys = [];
        foreach ($seasonTeamIds as $seasonTeamId) {
            $keys[] = tt_create_rkey([self::TABLE_SEASON_TEAM, $seasonTeamId]);
        }
        return $this->solidRedis->pipeline($keys, 'hMGet', $hashKeys);
    }

    public function getSeasonTeamInfo($seasonTeamId, $hashKeys = []) {
        $key = tt_create_rkey([self::TABLE_SEASON_TEAM, $seasonTeamId]);
        return $this->getInfoByKey($key, $hashKeys, true);
    }

    public function setSeasonTeamInfo($seasonTeamId, $hashKeys, $expireTime = 0) {
        $key = tt_create_rkey([self::TABLE_SEASON_TEAM, $seasonTeamId]);
        $this->solidRedis->hMSet($key, $hashKeys);
        if ($expireTime) {
            $this->solidRedis->expire($key, $expireTime);
        }
    }

    public function hIncrBySeasonTeamInfo($seasonTeamId, $hashKeys) {
        $key = tt_create_rkey([self::TABLE_SEASON_TEAM, $seasonTeamId]);
        foreach ($hashKeys as $k => $v) {
            $this->solidRedis->hIncrBy($key, $k, $v);
        }
    }

    public function getSeasonTeamList($seasonId, $hashKeys = []) {
        $key = tt_create_rkey([self::SEASON_TEAM_LIST, $seasonId]);
        return $this->getInfoByKey($key, $hashKeys, true);
    }

    public function setSeasonTeamList($seasonId, $teams, $expireTime) {
        $key = tt_create_rkey([self::SEASON_TEAM_LIST, $seasonId]);
        $this->solidRedis->hMSet($key, $teams);
        if($expireTime) {
            $this->solidRedis->expire($key, $expireTime);
        }
    }

    public function getSeasonPlayerList($seasonId) {
        $key = tt_create_rkey([self::SEASON_TEAM_PLAYER_LIST, $seasonId]);
        return $this->getInfoByKey($key, [], true);
    }

    /**
     * 玩家加入赛季
     * @param $seasonId
     * @param $teamId
     * @param $playerId
     * @param $expireTime
     */
    public function setSeasonPlayerList($seasonId, $teamId, $playerId, $expireTime) {
        $key = tt_create_rkey([self::SEASON_TEAM_PLAYER_LIST, $seasonId]);
        $this->solidRedis->hSet($key, $teamId, $playerId);
        $this->solidRedis->expire($key, $expireTime);
    }

    public function getPlayerSeasonInfo($playerId, $type, array $hashKeys = []) {
        $key = tt_create_rkey([self::TABLE_PLAYER_SEASON, $playerId, $type]);
        return $this->getInfoByKey($key, $hashKeys);
    }

    public function pGetPlayerSeasonInfo($playerId, $type, array $hashKeys) {
        $key = tt_create_rkey([self::TABLE_PLAYER_SEASON, $playerId, $type]);
        $this->redis->addPipelineKeys($key, $hashKeys);
    }

    public function setPlayerSeasonInfo($playerId, $type, $hashKeys, $expireAtTime) {
        $key = tt_create_rkey([self::TABLE_PLAYER_SEASON, $playerId, $type]);
        $this->redis->hMSet($key, $hashKeys);
        $this->redis->expireAt($key, $expireAtTime);
    }

    public function hIncrByPlayerSeasonInfo($playerId, $type, $hashKeys) {
        $key = tt_create_rkey([self::TABLE_PLAYER_SEASON, $playerId, $type]);
        foreach ($hashKeys as $k => $v) {
            $this->redis->hIncrBy($key, $k, $v);
        }
    }

    /**
     * 获取赛季球队信息(member=批次号 score=season_team.id)
     * @param $playerId
     * @param $type
     * @param $period
     * @return float
     */
    public function getPlayerSeasonTeam($playerId, $type, $period) {
        $key = tt_create_rkey([self::PLAYER_SEASON_LIST, $playerId, $type]);
        return $this->redis->zScore($key, $period);
    }

    public function setPlayerSeasonTeam($playerId, $type, $period, $seasonTeamId, $expireAtTime) {
        $key = tt_create_rkey([self::PLAYER_SEASON_LIST, $playerId, $type]);
        $this->redis->zAdd($key, $seasonTeamId, $period);
        $this->redis->expireAt($key, $expireAtTime);
    }

    /**
     * 玩家参与赛季列表
     * @param $playerId
     * @param $type
     * @param int $start
     * @param int $end
     * @return array|null
     */
    public function getPlayerSeasonList($playerId, $type, int $start = 0, int $end = -1) {
        $key = tt_create_rkey([self::PLAYER_SEASON_LIST, $playerId, $type]);
        return $this->redis->zRevRange($key, $start, $end, true);
    }

    /**
     * @param $period
     * @param $type
     * @param $level
     * @param $serverId
     * @return array|bool|int|string
     */
    public function getLevelSeason($period, $type, $level, $serverId) {
        $key = tt_create_rkey([self::LEVEL_SEASON_LIST, $period, $type, $serverId]);
        return $this->solidRedis->hGet($key, $level);
    }

    /**
     * @param $period
     * @param $type
     * @param $level
     * @param $serverId
     * @param $seasonId
     * @param $expireTime
     */
    public function setLevelSeason($period, $type, $level, $serverId, $seasonId, $expireTime) {
        $key = tt_create_rkey([self::LEVEL_SEASON_LIST, $period, $type, $serverId]);
        $this->solidRedis->hSet($key, $level, $seasonId);
        $this->solidRedis->expire($key, $expireTime);
    }

    /**
     * 添加赛季比赛
     * @param $seasonId
     * @param $matches
     * @param $expireTime
     * @return void
     */
    public function setMatchList($seasonId, $matches, $expireTime) {
        $key = tt_create_rkey([self::SEASON_MATCH_LIST, $seasonId]);
        $this->solidRedis->hMSet($key, $matches);
        if(!empty($expireTime)) {
            $this->solidRedis->expire($key, $expireTime);
        }
    }

    /**
     * 获取赛程比赛id
     * @param $seasonId
     * @param $matchIds
     * @return array|bool|int|string
     */
    public function getMatchList($seasonId, $matchIds) {
        $key = tt_create_rkey([self::SEASON_MATCH_LIST, $seasonId]);
        return $this->solidRedis->hMGet($key, $matchIds);
    }

    /**
     * @param $seasonId
     * @param $division
     * @param $round
     * @param $matchIds
     * @param $expireTime
     */
    public function setPlayInMatchList($seasonId, $division, $round, $matchIds, $expireTime) {
        $key = tt_create_rkey([self::SEASON_PLAYIN_MATCH_LIST, $seasonId, $division]);
        $this->solidRedis->hSet($key, $round, $matchIds, true);
        $this->solidRedis->expire($key, $expireTime);
    }

    /**
     * @param $seasonId
     * @param $division
     * @param array $rounds
     */
    public function getPlayInMatchList($seasonId, $division, array $rounds = []) {
        $key = tt_create_rkey([self::SEASON_PLAYIN_MATCH_LIST, $seasonId, $division]);
        return $this->getInfoByKey($key, $rounds, true);
    }

    /**
     * @param $seasonId
     * @param $division
     * @param $round
     * @param $matchIds
     * @param int $expireTime
     */
    public function setPlayoffMatchList($seasonId, $division, $round, $matchIds, int $expireTime = 0) {
        $key = tt_create_rkey([self::SEASON_PLAYOFF_MATCH_LIST, $seasonId, $division]);
        $this->solidRedis->hSet($key, $round, $matchIds, true);
        if($expireTime) {
            $this->solidRedis->expire($key, $expireTime);
        }
    }

    public function getPlayoffMatchList($seasonId, $division, array $rounds = []) {
        $key = tt_create_rkey([self::SEASON_PLAYOFF_MATCH_LIST, $seasonId, $division]);
        return $this->getInfoByKey($key, $rounds, true);
    }

    /**
     * 获取联赛数据排行榜(已经排除掉赛季出场数少于70%的数据)
     * member=卡牌id score=场均数据 * 100
     * @param $seasonId
     * @param $type
     * @param $count
     * @return array
     */
    public function getSeasonDataList($seasonId, $type, $count) {
        $key = tt_create_rkey([self::SEASON_DATA_LIST, $seasonId, $type]);
        return $this->solidRedis->zRevRange($key, 0, $count - 1);
    }

    /**
     * @param $seasonId
     * @param $types
     * @param $cardsId
     * @return array
     */
    public function getSeasonDatas($seasonId, $types, $cardsId) {
        $keys = [];
        foreach ($types as $type) {
            $keys[] = tt_create_rkey([self::SEASON_DATA_LIST, $seasonId, $type]);
        }
        return $this->solidRedis->pipeline($keys, 'zScore', $cardsId);
    }

    public function expireSeasonDataList($seasonId, $type, $expireTime) {
        $key = tt_create_rkey([self::SEASON_DATA_LIST, $seasonId, $type]);
        $this->solidRedis->expire($key, $expireTime);
    }

    public function setSeasonDataList($seasonId, $type, $cardsId, $score, $expireTime = 0) {
        $key = tt_create_rkey([self::SEASON_DATA_LIST, $seasonId, $type]);
        $this->solidRedis->zAdd($key, $score, $cardsId);
        if ($expireTime) {
            $this->solidRedis->expire($key, $expireTime);
        }
    }

    public function delSeasonDataList($seasonId, $type, $cardsId) {
        $key = tt_create_rkey([self::SEASON_DATA_LIST, $seasonId, $type]);
        $this->solidRedis->zRem($key, $cardsId);
    }

    public function sAddSeasonDataPcidList($seasonId, $seasonTeamId, $round, $cardsId, $expireTime) {
        $key = tt_create_rkey([self::SEASON_DATA_PCID_LIST, $seasonId, $seasonTeamId, $round]);
        $this->solidRedis->sAdd($key, $cardsId);
        $this->solidRedis->expire($key, $expireTime);
    }

    public function existSeasonDataPcids($seasonId, $seasonTeamId, $rounds, $cardsId) {
        $keys = [];
        foreach ($rounds as $round) {
            $keys[] = tt_create_rkey([self::SEASON_DATA_PCID_LIST, $seasonId, $seasonTeamId, $round]);
        }
        return $this->solidRedis->pipeline($keys, 'sIsMember', $cardsId);
    }

    public function getSeasonDataPcidList($seasonId, $seasonTeamId, $round) {
        $key = tt_create_rkey([self::SEASON_DATA_PCID_LIST, $seasonId, $seasonTeamId, $round]);
        return $this->solidRedis->sMembers($key);
    }

    public function delSeasonDataPcidList($seasonId, $seasonTeamId, $round, $cardsId) {
        $key = tt_create_rkey([self::SEASON_DATA_PCID_LIST, $seasonId, $seasonTeamId, $round]);
        $this->solidRedis->sRem($key, $cardsId);
    }

    public function getSeasonFantasyScoreList($seasonId, $type) {
        $key = tt_create_rkey([self::SEASON_FANTASY_SCORE_LIST, $seasonId, $type]);
        return $this->solidRedis->zRevRange($key, 0, -1, true);
    }

    public function getSeasonFantasyScores($seasonId, $types, $cardsId) {
        $keys = [];
        foreach ($types as $type) {
            $keys[] = tt_create_rkey([self::SEASON_FANTASY_SCORE_LIST, $seasonId, $type]);
        }
        return $this->solidRedis->pipeline($keys, 'zScore', $cardsId);
    }

    public function zIncrSeasonFantasyScore($seasonId, $type, $cardsId, $score, $expireTime) {
        $key = tt_create_rkey([self::SEASON_FANTASY_SCORE_LIST, $seasonId, $type]);
        $this->solidRedis->zIncrBy($key, $score, $cardsId);
        $this->solidRedis->expire($key, $expireTime);
    }

    public function delSeasonFantasyScore($seasonId, $type, $cardsId) {
        $key = tt_create_rkey([self::SEASON_FANTASY_SCORE_LIST, $seasonId, $type]);
        $this->solidRedis->zRem($key, $cardsId);
    }

    public function getSeasonTeamFantasyScoreList($seasonId, $seasonTeamId, $round, $end = -1) {
        $key = tt_create_rkey([self::SEASON_TEAM_FANTASY_SCORE_LIST, $seasonId, $seasonTeamId, $round]);
        return $this->solidRedis->zRevRange($key, 0, $end, true);
    }

    public function getSeasonTeamFantasyScores($seasonId, $seasonTeamId, $rounds, $cardsId) {
        $keys = [];
        foreach ($rounds as $round) {
            $keys[] = tt_create_rkey([self::SEASON_TEAM_FANTASY_SCORE_LIST, $seasonId, $seasonTeamId, $round]);
        }
        return $this->solidRedis->pipeline($keys, 'zScore', $cardsId);
    }

    public function zIncrSeasonTeamFantasyScore($seasonId, $seasonTeamId, $round, $cardsId, $score, $expireTime) {
        $key = tt_create_rkey([self::SEASON_TEAM_FANTASY_SCORE_LIST, $seasonId, $seasonTeamId, $round]);
        $this->solidRedis->zIncrBy($key, $score, $cardsId);
        $this->solidRedis->expire($key, $expireTime);
    }

    public function delSeasonTeamFantasyScore($seasonId, $seasonTeamId, $round, $cardsId) {
        $key = tt_create_rkey([self::SEASON_TEAM_FANTASY_SCORE_LIST, $seasonId, $seasonTeamId, $round]);
        $this->solidRedis->zRem($key, $cardsId);
    }

    /**
     * @param $seasonId
     * @param $seasonTeamId
     * @param $round
     * @param $cardsIds
     * @param $hashKeys
     * @return array[]
     * @throws Exception
     */
    public function getSeasonDataInfoList($seasonId, $seasonTeamId, $round, $cardsIds, $hashKeys) {
        $keys = [];
        foreach ($cardsIds as $cardsId) {
            $keys[] = tt_create_rkey([self::SEASON_DATA_INFO, $seasonId, $seasonTeamId, $round, $cardsId]);
        }
        return $this->solidRedis->pipeline($keys, 'hMGet', $hashKeys);
    }

    public function getSeasonRoundDataInfos($seasonId, $seasonTeamId, $rounds, $cardsId) {
        $keys = [];
        foreach ($rounds as $round) {
            $keys[] = tt_create_rkey([self::SEASON_DATA_INFO, $seasonId, $seasonTeamId, $round, $cardsId]);
        }
        return $this->solidRedis->pipeline($keys, 'hGetAll');
    }

    public function hIncrBySeasonData($seasonId, $seasonTeamId, $round, $cardsId, $hashKeys) {
        $key = tt_create_rkey([self::SEASON_DATA_INFO, $seasonId, $seasonTeamId, $round, $cardsId]);
        foreach ($hashKeys as $k => $v) {
            $this->solidRedis->hIncrBy($key, $k, $v);
        }
    }

    public function setSeasonData($seasonId, $seasonTeamId, $round, $cardsId, $hashKeys, $expireTime) {
        $key = tt_create_rkey([self::SEASON_DATA_INFO, $seasonId, $seasonTeamId, $round, $cardsId]);
        $this->solidRedis->hMSet($key, $hashKeys);
        $this->solidRedis->expire($key, $expireTime);
    }

    public function delSeasonData($seasonId, $seasonTeamId, $round, $cardsId) {
        $key = tt_create_rkey([self::SEASON_DATA_INFO, $seasonId, $seasonTeamId, $round, $cardsId]);
        $this->solidRedis->delete($key);
    }

    public function getSeasonReward($seasonType , $seasonTypeId, $seasonSubTypeId, $period, $playerId, $seasonRewardType, $hashKeys = []) {
        if($seasonType == Model_User_Season::SEASON_TYPE_DEADLINE){
            $key = tt_create_rkey([self::TABLE_PLAYER_SEASON_REWARD, $seasonType, $seasonTypeId, $seasonSubTypeId, $period,$playerId, $seasonRewardType]);
        }else{
            $key = tt_create_rkey([self::TABLE_PLAYER_SEASON_REWARD, $period, $playerId, $seasonRewardType]);
        }
        return $this->getInfoByKey($key, $hashKeys);
    }

    public function setSeasonReward($seasonType , $seasonTypeId, $seasonSubTypeId, $period, $playerId, $seasonRewardType, $hashKeys, $expireTime) {
        if($seasonType == Model_User_Season::SEASON_TYPE_DEADLINE){
            $key = tt_create_rkey([self::TABLE_PLAYER_SEASON_REWARD,  $seasonType, $seasonTypeId, $seasonSubTypeId, $period, $playerId, $seasonRewardType]);
        }else{
            $key = tt_create_rkey([self::TABLE_PLAYER_SEASON_REWARD, $period, $playerId, $seasonRewardType]);
        }
        $this->redis->hMSet($key, $hashKeys);
        $this->redis->expire($key, $expireTime);
    }

    public function hIncrBySeasonReward($seasonType , $seasonTypeId, $seasonSubTypeId, $period, $playerId, $seasonRewardType, $hashKeys, $expireTime) {
        if($seasonType == Model_User_Season::SEASON_TYPE_DEADLINE){
            $key = tt_create_rkey([self::TABLE_PLAYER_SEASON_REWARD, $seasonType, $seasonTypeId, $seasonSubTypeId,$period,  $playerId, $seasonRewardType]);
        }else{
            $key = tt_create_rkey([self::TABLE_PLAYER_SEASON_REWARD, $period, $playerId, $seasonRewardType]);
        }
        foreach ($hashKeys as $k => $v) {
            $this->redis->hIncrBy($key, $k, $v);
        }
        $this->redis->expire($key, $expireTime);
    }

    public function getSeasonRewards($seasonType , $seasonTypeId, $seasonSubTypeId, $period, $playerId, $seasonRewardTypes, $hashKeys) {
        $keys = [];
        foreach ($seasonRewardTypes as $seasonRewardType) {
            if($seasonType == Model_User_Season::SEASON_TYPE_DEADLINE){
                $key = tt_create_rkey([self::TABLE_PLAYER_SEASON_REWARD, $seasonType, $seasonTypeId, $seasonSubTypeId, $period, $playerId, $seasonRewardType]);
            }else{
                $key = tt_create_rkey([self::TABLE_PLAYER_SEASON_REWARD, $period, $playerId, $seasonRewardType]);
            }
            $keys[] = $key;
        }
        return $this->redis->pipeline($keys, 'hMGet', $hashKeys);
    }

    public function getSeasonDate($seasonType , $seasonTypeId, $seasonSubTypeId,$date, $playerId, $hashKeys) {
        if($seasonType == Model_User_Season::SEASON_TYPE_DEADLINE){
            $key = tt_create_rkey([self::TABLE_PLAYER_SEASON_DATE, $seasonType , $seasonTypeId, $seasonSubTypeId, $date, $playerId]);
        }else{
            $key = tt_create_rkey([self::TABLE_PLAYER_SEASON_DATE, $date, $playerId]);
        }
        return $this->getInfoByKey($key, $hashKeys);
    }

    public function hIncrBySeasonDate($seasonType , $seasonTypeId, $seasonSubTypeId, $date, $playerId, $hashKeys, $expireTime) {
        if($seasonType == Model_User_Season::SEASON_TYPE_DEADLINE){
            $key = tt_create_rkey([self::TABLE_PLAYER_SEASON_DATE, $seasonType , $seasonTypeId, $seasonSubTypeId, $date, $playerId]);
        }else{
            $key = tt_create_rkey([self::TABLE_PLAYER_SEASON_DATE, $date, $playerId]);
        }
        foreach ($hashKeys as $k => $v) {
            $this->redis->hIncrBy($key, $k, $v);
        }
        $this->redis->expire($key, $expireTime);
    }

    public function getSeasonRewardDate($seasonType , $seasonTypeId, $seasonSubTypeId,$date, $playerId, $seasonRewardId, $hashKeys) {
        if($seasonType == Model_User_Season::SEASON_TYPE_DEADLINE){
            $key = tt_create_rkey([self::TABLE_PLAYER_SEASON_REWARD_DATE, $seasonType , $seasonTypeId, $seasonSubTypeId, $date, $playerId, $seasonRewardId]);
        }else{
            $key = tt_create_rkey([self::TABLE_PLAYER_SEASON_REWARD_DATE, $date, $playerId, $seasonRewardId]);
        }
        return $this->getInfoByKey($key, $hashKeys);
    }

    public function getSeasonRewardDates($seasonType, $seasonTypeId, $seasonSubTypeId, $date, $playerId, $seasonRewardIds, $hashKeys) {
        $keys = [];
        foreach ($seasonRewardIds as $seasonRewardId) {
            if($seasonType == Model_User_Season::SEASON_TYPE_DEADLINE){
                $key = tt_create_rkey([self::TABLE_PLAYER_SEASON_REWARD_DATE, $seasonType, $seasonTypeId, $seasonSubTypeId, $date, $playerId, $seasonRewardId]);
            }else{
                $key = tt_create_rkey([self::TABLE_PLAYER_SEASON_REWARD_DATE, $date, $playerId, $seasonRewardId]);
            }
            $keys[] = $key;
        }
        return $this->redis->pipeline($keys, 'hMGet', $hashKeys);
    }

    public function setSeasonRewardDate($seasonType, $seasonTypeId, $seasonSubTypeId, $date, $playerId, $seasonRewardId, $hashKeys, $expireTime) {
        if($seasonType == Model_User_Season::SEASON_TYPE_DEADLINE){
            $key = tt_create_rkey([self::TABLE_PLAYER_SEASON_REWARD_DATE, $seasonType , $seasonTypeId, $seasonSubTypeId, $date, $playerId, $seasonRewardId]);
        }else{
            $key = tt_create_rkey([self::TABLE_PLAYER_SEASON_REWARD_DATE, $date, $playerId, $seasonRewardId]);
        }
        $this->redis->hMSet($key, $hashKeys);
        $this->redis->expire($key, $expireTime);
    }

    public function getSeasonRewardPeriod($seasonType, $seasonTypeId, $seasonSubTypeId, $period, $playerId, $seasonRewardId, $hashKeys) {
        if($seasonType == Model_User_Season::SEASON_TYPE_DEADLINE){
            $key = tt_create_rkey([self::TABLE_PLAYER_SEASON_REWARD_PERIOD, $seasonType, $seasonTypeId, $seasonSubTypeId,$period, $playerId, $seasonRewardId]);
        }else{
            $key = tt_create_rkey([self::TABLE_PLAYER_SEASON_REWARD_PERIOD, $period, $playerId, $seasonRewardId]);
        }
        return $this->getInfoByKey($key, $hashKeys);
    }

    public function getSeasonRewardPeriods($seasonType, $seasonTypeId, $seasonSubTypeId, $period, $playerId, $seasonRewardIds, $hashKeys) {
        $keys = [];
        foreach ($seasonRewardIds as $seasonRewardId) {
            if($seasonType == Model_User_Season::SEASON_TYPE_DEADLINE){
                $key = tt_create_rkey([self::TABLE_PLAYER_SEASON_REWARD_PERIOD, $seasonType, $seasonTypeId, $seasonSubTypeId, $period, $playerId, $seasonRewardId]);
            }else{
                $key = tt_create_rkey([self::TABLE_PLAYER_SEASON_REWARD_PERIOD, $period, $playerId, $seasonRewardId]);
            }
            $keys[] = $key;
        }
        return $this->redis->pipeline($keys, 'hMGet', $hashKeys);
    }

    public function setSeasonRewardPeriod($seasonType, $seasonTypeId, $seasonSubTypeId, $period, $playerId, $seasonRewardId, $hashKeys, $expireTime) {
        if($seasonType == Model_User_Season::SEASON_TYPE_DEADLINE){
            $key = tt_create_rkey([self::TABLE_PLAYER_SEASON_REWARD_PERIOD, $seasonType, $seasonTypeId, $seasonSubTypeId, $period, $playerId, $seasonRewardId]);
        }else{
            $key = tt_create_rkey([self::TABLE_PLAYER_SEASON_REWARD_PERIOD, $period, $playerId, $seasonRewardId]);
        }
        $this->redis->hMSet($key, $hashKeys);
        $this->redis->expire($key, $expireTime);
    }

    public function setSeasonHonor($seasonId, $honorType, $pos, $hashKeys, $expireTime) {
        $key = tt_create_rkey([self::TABLE_SEASON_HONOR, $seasonId, $honorType, $pos]);
        $this->solidRedis->hMSet($key, $hashKeys);
        $this->solidRedis->expire($key, $expireTime);
    }

    public function getSeasonHonors($seasonId, $honorType, $poss, $hashKeys) {
        $keys = [];
        foreach ($poss as $pos) {
            $keys[] = tt_create_rkey([self::TABLE_SEASON_HONOR, $seasonId, $honorType, $pos]);
        }
        return $this->solidRedis->pipeline($keys, 'hMGet', $hashKeys);
    }

    public function setSeasonHonorList($seasonId, $honorType, $poss, $expireTime) {
        $key = tt_create_rkey([self::SEASON_HONOR_LIST, $seasonId, $honorType]);
        $this->solidRedis->set($key, $poss, true);
        $this->solidRedis->expire($key, $expireTime);
    }

    public function getSeasonHonorList($seasonId, $honorType) {
        $key = tt_create_rkey([self::SEASON_HONOR_LIST, $seasonId, $honorType]);
        return $this->solidRedis->get($key, true);
    }

    public function setPlayerSeasonHonor($playerId, $period, $honorType, $hashKeys, $expireTime) {
        $key = tt_create_rkey([self::TABLE_PLAYER_SEASON_HONOR, $period, $playerId, $honorType]);
        $this->redis->hMSet($key, $hashKeys);
        $this->redis->expire($key, $expireTime);
    }

    public function getPlayerSeasonHonor($playerId, $period, $honorType, $hashKeys) {
        $key = tt_create_rkey([self::TABLE_PLAYER_SEASON_HONOR, $period, $playerId, $honorType]);
        return $this->getInfoByKey($key, $hashKeys);
    }

    public function getPlayerSeasonHonors($playerId, $period, $honorTypes, $hashKeys) {
        $keys = [];
        foreach ($honorTypes as $honorType) {
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_SEASON_HONOR, $period, $playerId, $honorType]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $hashKeys);
    }

    public function pushMatchStatistic($seasonId, $seasonTeamId, $type, $value, $limit, $expireTime) {
        $key = tt_create_rkey([self::SEASON_MATCH_STATISTIC, $seasonId, $seasonTeamId, $type]);
        $this->solidRedis->lPush($key, $value);
        $this->solidRedis->lTrim($key, 0, $limit);
        $this->solidRedis->expire($key, $expireTime);
    }

    public function lRangeMatchStatistic($seasonId, $seasonTeamId, $type) {
        $key = tt_create_rkey([self::SEASON_MATCH_STATISTIC, $seasonId, $seasonTeamId, $type]);
        return $this->solidRedis->lRange($key, 0, -1);
    }

    public function getMatchStatistic($seasonId, $seasonTeamId, $type) {
        $key = tt_create_rkey([self::SEASON_MATCH_STATISTIC, $seasonId, $seasonTeamId, $type]);
        return $this->solidRedis->zRevRange($key, 0, 0);
    }

    public function incrMatchStatistic($seasonId, $seasonTeamId, $type, $member, $addScore, $expireTime) {
        $key = tt_create_rkey([self::SEASON_MATCH_STATISTIC, $seasonId, $seasonTeamId, $type]);
        $this->solidRedis->zIncrBy($key, $addScore, $member);
        $this->solidRedis->expire($key, $expireTime);
    }

    /**
     * 添加季中赛赛季比赛
     * round=game matchId
     * @param $seasonId
     * @param $matches
     * @param $expireTime
     * @return void
     */
    public function addMidMatch($seasonId, $round, $matchId, $addScore, $expireTime) {
        $key = tt_create_rkey([self::MID_SEASON_MATCH_LIST, $seasonId, $round]);
        $this->solidRedis->zAdd($key, $addScore, $matchId);
        $this->solidRedis->expire($key, $expireTime);
    }

    /**
     * 获取赛程比赛id
     * @param $seasonId
     * @param $round
     * @param $selectScore
     * @return array|bool|int|string
     */
    public function getMidMatchList($seasonId, $round, $selectScore = 0) {
        $key = tt_create_rkey([self::MID_SEASON_MATCH_LIST, $seasonId, $round]);
        if($selectScore){
            $result = $this->solidRedis->zRangeByScore($key, $selectScore, $selectScore);
        }else{
            $result = $this->solidRedis->zRange($key, 0, -1);
        }
        return $result;
    }

    public function getSeasonTeamSeason($seasonTeamId, $stage, $hashKeys) {
        $key = tt_create_rkey([self::TABLE_SEASON_TEAM_MATCH, $seasonTeamId, $stage]);
        return $this->getInfoByKey($key, $hashKeys, true);
    }

    public function setSeasonTeamSeason($seasonTeamId, $stage, $hashKeys, $expireTime) {
        $key = tt_create_rkey([self::TABLE_SEASON_TEAM_MATCH, $seasonTeamId, $stage]);
        $this->solidRedis->hMSet($key, $hashKeys);
        $this->solidRedis->expire($key, $expireTime);
    }

    public function hIncrBySeasonTeamSeason($seasonTeamId, $stage, $hashKeys) {
        $key = tt_create_rkey([self::TABLE_SEASON_TEAM_MATCH, $seasonTeamId, $stage]);
        foreach ($hashKeys as $k => $v) {
            $this->solidRedis->hIncrBy($key, $k, $v);
        }
    }

    public function getSeasonTeamCard($seasonTeamId, $stage, $cardsId, $hashKeys) {
        $key = tt_create_rkey([self::TABLE_SEASON_TEAM_CARD, $seasonTeamId, $stage, $cardsId]);
        return $this->getInfoByKey($key, $hashKeys, true);
    }

    public function getSeasonTeamCards($seasonTeamId, $stage, $cardsIds, $hashKeys) {
        $keys = [];
        foreach ($cardsIds as $cardsId) {
            $keys[] = tt_create_rkey([self::TABLE_SEASON_TEAM_CARD, $seasonTeamId, $stage, $cardsId]);
        }
        return $this->solidRedis->pipeline($keys, 'hMGet', $hashKeys);
    }

    public function setSeasonTeamCard($seasonTeamId, $stage, $cardsId, $hashKeys, $expireTime) {
        $key = tt_create_rkey([self::TABLE_SEASON_TEAM_CARD, $seasonTeamId, $stage, $cardsId]);
        $this->solidRedis->hMSet($key, $hashKeys);
        $this->solidRedis->expire($key, $expireTime);
    }

    public function hIncrBySeasonTeamCard($seasonTeamId, $stage, $cardsId, $hashKeys) {
        $key = tt_create_rkey([self::TABLE_SEASON_TEAM_CARD, $seasonTeamId, $stage, $cardsId]);
        foreach ($hashKeys as $k => $v) {
            $this->solidRedis->hIncrBy($key, $k, $v);
        }
    }

    public function getSeasonTeamCardList($seasonTeamId, $stage) {
        $key = tt_create_rkey([self::SEASON_TEAM_CARD_LIST, $seasonTeamId, $stage]);
        return $this->solidRedis->hGetAll($key);
    }

    public function setSeasonTeamCardList($seasonTeamId, $stage, $hashKeys, $expireTime) {
        $key = tt_create_rkey([self::SEASON_TEAM_CARD_LIST, $seasonTeamId, $stage]);
        $this->solidRedis->hMSet($key, $hashKeys);
        $this->solidRedis->expire($key, $expireTime);
    }

    /**
     * 添加玩家赛季赛报列表
     * @param $playerId
     * @param $seasonReportId
     * @param $createTime
     * @param $expireTime
     */
    public function addSeasonReportList($playerId, $seasonReportId, $createTime, $expireTime) {
        $key = tt_create_rkey([self::SEASON_REPORT_LIST, $playerId]);
        $this->redis->zAdd($key, $createTime, $seasonReportId);
        $this->redis->expire($key, $expireTime);
    }

    /**
     * 获取赛季赛报列表
     * @param $playerId
     * @return array|void
     */
    public function getSeasonReportList($playerId) {
        $key = tt_create_rkey([self::SEASON_REPORT_LIST, $playerId]);
        return $this->redis->zRevRange($key, 0, -1, true);
    }

    /**
     * 删除过期赛报数据列表
     * @param $playerId
     * @param $seasonReportId
     */
    public function remSeasonReportList($playerId, $seasonReportId) {
        $key = tt_create_rkey([self::SEASON_REPORT_LIST, $playerId]);
        $this->redis->zRem($key, $seasonReportId);
    }

    /**
     * 添加赛季战报
     * @param $seasonReportId
     * @param $data
     * @param $expireTime
     */
    public function setSeasonReport($seasonReportId, $data, $expireTime) {
        $key = tt_create_rkey([self::TABLE_SEASON_REPORT, $seasonReportId]);
        $this->solidRedis->hMSet($key, $data);
        $this->solidRedis->expire($key, $expireTime);
    }

    /**
     * 获取赛季赛报详情
     * @param $seasonReportIds
     * @param $fields
     * @return array|bool|int|string
     * @throws Exception
     */
    public function getSeasonReportInfos($seasonReportIds, $fields) {
        $keys = array();
        foreach ($seasonReportIds as $seasonReportId) {
            $keys[] = tt_create_rkey([self::TABLE_SEASON_REPORT, $seasonReportId]);
        }
        return $this->solidRedis->pipeline($keys, 'hMGet', $fields);
    }

    /**
     * 获取单个战报信息
     * @param $seasonReportId
     * @param $fields
     * @return array|bool|int|string
     */
    public function getSeasonReportInfo($seasonReportId, $fields) {
        $key = tt_create_rkey([self::TABLE_SEASON_REPORT, $seasonReportId]);
        return $this->solidRedis->hMGet($key,  $fields);
    }

    /**
     * @param $seasonId
     * @param $type
     * @param $stage
     * @param $expireTime
     */
    public function expireRegularRank($seasonId, $type, $stage, $expireTime) {
        $key = tt_create_rkey([self::REGULAR_CARD_LIST_RANK, $seasonId, $type, $stage]);
        $this->solidRedis->expire($key, $expireTime);
    }

    /**
     * 替换常规赛排名数据
     * @param $seasonId
     * @param $type
     * @param $stage
     * @param $cardsId
     * @param $score
     * @param $expireTime
     */
    public function zAddRegularRank($seasonId, $type, $stage, $cardsId, $score, $expireTime = 0) {
        $key = tt_create_rkey([self::REGULAR_CARD_LIST_RANK, $seasonId, $type, $stage]);
        $this->solidRedis->zAdd($key, $score, $cardsId);
        if ($expireTime) {
            $this->solidRedis->expire($key, $expireTime);
        }
    }

    /**
     * 批量获取常规赛排名分数
     * @param $seasonId
     * @param $types
     * @param $stage
     * @param $cardsId
     * @return []float
     */
    public function zScoresRegularRank($seasonId, $types, $stage, $cardsId) {
        $keys = [];
        foreach ($types as $type) {
            $keys[] = tt_create_rkey([self::REGULAR_CARD_LIST_RANK, $seasonId, $type, $stage]);
        }
        return $this->solidRedis->pipeline($keys, 'zScore', $cardsId);
    }

    /**
     * 批量获取常规赛排名
     * @param $seasonId
     * @param $types
     * @param $stage
     * @param $cardsId
     * @return []int
     */
    public function zRanksRegularRank($seasonId, $types, $stage, $cardsId) {
        $keys = [];
        foreach ($types as $type) {
            $keys[] = tt_create_rkey([self::REGULAR_CARD_LIST_RANK, $seasonId, $type, $stage]);
        }
        return $this->solidRedis->pipeline($keys, 'zRevRank', $cardsId);
    }

    /**
     * 增加常规赛排名数据
     * @param $seasonId
     * @param $type
     * @param $stage
     * @param $cardsId
     * @param $add
     * @param $expireTime
     * @return void
     */
    public function zIncrRegularRank($seasonId, $type, $stage, $cardsId, $add, $expireTime) {
        $key = tt_create_rkey([self::REGULAR_CARD_LIST_RANK, $seasonId, $type, $stage]);
        $this->solidRedis->zIncrBy($key, $add, $cardsId);
        $this->solidRedis->expire($key, $expireTime);
    }

    /**
     * 删除常规赛排名数据
     * @param $seasonId
     * @param $type
     * @param $stage
     * @param $cardsId
     */
    public function delRegularRank($seasonId, $type, $stage, $cardsId) {
        $key = tt_create_rkey([self::REGULAR_CARD_LIST_RANK, $seasonId, $type, $stage]);
        $this->solidRedis->zRem($key, $cardsId);
    }

    /**
     * 添加赛季比赛状态列表
     * @param $seasonId
     * @param $status
     * @param $matchList
     * @param $expireTime
     */
    public function setMatchStatusList($seasonId, $status, $matchList, $expireTime) {
        $key = tt_create_rkey([self::SEASON_MATCH_STATUS_LIST, $seasonId, $status]);
        foreach ($matchList as $matchId => $startTime) {
            $this->solidRedis->zAdd($key, $startTime, $matchId);
        }
        $this->solidRedis->expire($key, $expireTime);
    }

    /**
     * 依据比赛时间获取赛程比赛id
     * @param $seasonId
     * @param $status
     * @param $start
     * @param $end
     * @return array
     */
    public function getMatchStatusListByTime($seasonId, $status, $start, $end) {
        $key = tt_create_rkey([self::SEASON_MATCH_STATUS_LIST, $seasonId, $status]);
        return $this->solidRedis->zRangeByScore($key, $start, $end);
    }

    /**
     * 获取比赛状态列表
     * @param $seasonId
     * @param $status
     * @param $start
     * @param $end
     * @return array
     */
    public function getMatchStatusList($seasonId, $status, $start, $end) {
        $key = tt_create_rkey([self::SEASON_MATCH_STATUS_LIST, $seasonId, $status]);
        return $this->solidRedis->zRange($key, $start, $end);
    }

    /**
     * 获取比赛状态数量
     * @param $seasonId
     * @param $status
     * @return int
     */
    public function getMatchStatusCount($seasonId, $status) {
        $key = tt_create_rkey([self::SEASON_MATCH_STATUS_LIST, $seasonId, $status]);
        return $this->solidRedis->zCard($key);
    }

    /**
     * 删除比赛状态列表
     * @param $seasonId
     * @param $status
     * @param $matchId
     */
    public function delMatchStatusList($seasonId, $status, $matchId) {
        $key = tt_create_rkey([self::SEASON_MATCH_STATUS_LIST, $seasonId, $status]);
        $this->solidRedis->zRem($key, $matchId);
    }

    /**
     * 获取球队比赛列表
     * @param $seasonTeamId
     * @param $start
     * @param $end
     * @param $count
     * @return array
     */
    public function getTeamMatchList($seasonTeamId, $start, $end, $count, $withScores = false) {
        $key = tt_create_rkey([self::SEASON_TEAM_MATCH_LIST, $seasonTeamId]);
        return $this->solidRedis->zRangeByScoreWithOptions($key, $start, $end, [
            'limit' => array(0, $count), 'withscores' => $withScores
        ]);
    }

    /**
     * 添加球队比赛列表
     * @param $seasonTeamId
     * @param $matchList
     * @param $expireTime
     */
    public function setTeamMatchList($seasonTeamId, $matchList, $expireTime) {
        $key = tt_create_rkey([self::SEASON_TEAM_MATCH_LIST, $seasonTeamId]);
        foreach ($matchList as $matchId => $startTime) {
            $this->solidRedis->zAdd($key, $startTime, $matchId);
        }
        $this->solidRedis->expire($key, $expireTime);
    }

    /**
     * 删除球队比赛列表
     * @param $seasonTeamId
     * @param $matchId
     */
    public function delTeamMatchList($seasonTeamId, $matchId) {
        $key = tt_create_rkey([self::SEASON_TEAM_MATCH_LIST, $seasonTeamId]);
        $this->solidRedis->zRem($key, $matchId);
    }

    /**
     * 添加比赛延迟列表
     * @param $type 1=触发比赛延迟(触发比赛时间-比赛开始时间)，2=比赛更新比分延迟(第1次更新比分时间-比赛开始时间)
     * @param $matchId
     * @param $startTime
     * @param $delayTime
     * @param $expireTime
     */
    public function setMatchDelayList($type, $matchId, $startTime, $delayTime, $expireTime) {
        $key = tt_create_rkey([self::SEASON_DELAY_MATCH_LIST, $type, $startTime]);
        $this->solidRedis->zAdd($key, $delayTime, $matchId);
        $this->solidRedis->expire($key, $expireTime);
    }

    /**
     * @param $seasonId
     * @param $seasonTeamId
     * @param $expireTime
     */
    public function addLastTeam($seasonId, $seasonTeamId, $expireTime) {
        $key = tt_create_rkey([self::SEASON_MID_LAST_TEAM_LIST, $seasonId]);
        $this->solidRedis->sAdd($key, $seasonTeamId);
        $this->solidRedis->expire($key, $expireTime);
    }

    /**
     * @param $seasonId
     * @return array
     */
    public function getLastTeam($seasonId) {
        $key = tt_create_rkey([self::SEASON_MID_LAST_TEAM_LIST, $seasonId]);
        return $this->solidRedis->sMembers($key);
    }


    /**
     * 获取赛季联盟数量
     * @param $period
     * @return int
     */
    public function getSeasonCount($period) {
        $key = tt_create_rkey([self::SEASON_LIST, $period]);
        return $this->solidRedis->sCard($key);
    }

    public function setStaticTeamMatchList($seasonId, $staticTeamId, $staticMatchList, $expireTime) {
        $key = tt_create_rkey([self::SEASON_TEAM_MATCH_LIST_STATIC, $seasonId, $staticTeamId]);
        $this->solidRedis->set($key, $staticMatchList, true);
        if($expireTime) {
            $this->solidRedis->expire($key, $expireTime);
        }
    }

    public function getStaticTeamMatchList($seasonId, $staticTeamId) {
        $key = tt_create_rkey([self::SEASON_TEAM_MATCH_LIST_STATIC, $seasonId, $staticTeamId]);
        return $this->solidRedis->get($key, true);
    }

    public function addCoachTimes($seasonId, $seasonTeamId, $type, $pCid, $score, $expireTime) {
        $key = tt_create_rkey([self::SEASON_COACH_TIMES_LIST, $seasonId, $seasonTeamId, $type]);
        $this->solidRedis->zIncrBy($key, $score, $pCid);
        $this->solidRedis->expire($key, $expireTime);
    }

    public function getCoachTimesList($seasonId, $seasonTeamId, $type, $end, $withScores = null) {
        $key = tt_create_rkey([self::SEASON_COACH_TIMES_LIST, $seasonId, $seasonTeamId, $type]);
        return $this->solidRedis->zRevRange($key, 0, $end, $withScores);
    }

    public function getCoachTimes($seasonId, $seasonTeamId, $type, $pCId) {
        $key = tt_create_rkey([self::SEASON_COACH_TIMES_LIST, $seasonId, $seasonTeamId, $type]);
        return $this->solidRedis->zScore($key, $pCId);
    }

    public function remCoachTimes($seasonId, $seasonTeamId, $type, $pCId) {
        $key = tt_create_rkey([self::SEASON_COACH_TIMES_LIST, $seasonId, $seasonTeamId, $type]);
        return $this->solidRedis->zRem($key, $pCId);
    }
}