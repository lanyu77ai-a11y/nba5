<?php
class Model_Redis_Arena extends Model_Redis_Base {
    const ARENA_PVE = 'arena_pve';//竞技场-记录最大积分玩家（跨服）
    const PLAYER_DATE_KEY = 'player_date';//玩家每日数据信息(跨服)
    const PLAYER_ARENA_KEY = 'player_arena';//玩家竞技场 (跨服)
    const PLAYER_ARENA_PERIOD_KEY = 'player_arena_period';//玩家竞技场期次 (跨服)
    const PLAYER_ARENA_SNAP_INFO = 'player_arena_snap_info'; //玩家信息(展示) json (跨服)
    const ARENA_LEVEL_RANK_LIST = 'arena_level_rank_list';//段位榜单（跨服）

    const ARENA_ALL_PLAYER_LIST = 'arena_all_player_list';
    const PLAYER_ARENA_MATCH = 'player_arena_match'; //玩家竞技场匹配保存 (跨服)

    const PLAYER_ARENA_LINEUP_ABILITY = 'player_arena_lineup_ability';//玩家竞技场阵容战力有序集合普通和巅峰都有 用于巅峰赛生成赛程的
    const ARENA_EVENT_LIST = 'arena_event_list';//事件列表
    const ARENA_POPULAR_PLAYER_KEY = 'arena_popular_player_list';//玩家竞技场热门玩家列表(跨服)
    const ARENA_STATUS_INFO = 'arena_status_info';//竞技场各个状态 游戏服根据这个进行(跨服)

    const PLAYER_ARENA_POPULAR_FIGHT_LIST_KEY = 'player_arena_popular_fight_list';//玩家热门挑战战斗列表(跨服)
    const PLAYER_ARENA_FIGHT_FINISH_TASK_KEY = 'player_arena_fight_finish_task';//竞技场玩家战斗完成任务表(跨服)

    const ARENA_PERIOD_KEY                     = 'arena_period';//竞技场期次信息(跨服)
    const ARENA_LEAGUE_MATCH_LIST_KEY = 'arena_league_match_list';//竞技场轮次盟的所有ID列表（跨服）
    const PLAYER_ARENA_TYPE                    = 'player_arena_type';    //玩家竞技场淘汰详情(跨服)
    const ARENA_LEAGUE_TEMPLATE_LIST_KEY       = 'arena_league_template_list';//竞技场分组联赛列表（跨服）
    const TABLE_CENTER_MATCH                        = "center_match";//比赛信息(跨服)
    const ARENA_LINEUP_ID_FOR_LINEUP_TYPE = 'arena_lineup_id_for_lineup_type';//根据阵容类型获取阵容ID(跨服)

    const PLAYER_ARENA_MATCH_PVE_LIST = 'player_arena_match_list';//匹配挑战列表(跨服)
    const ARENA_TOP_PLAYER_LIST = 'arena_top_player_list';//玩家竞技场巅峰赛玩家有序集合 根据战力(跨服)
//    const PLAYER_ARENA_DAY_KEY = 'player_arena_day';//玩家竞技场 (跨服)
    const PLAYER_ARENA_DAY_REWARD_INFO = 'player_arena_day_reward';//玩家竞技场每日奖励领取状态(游戏服)
    const PLAYER_ARENA_SEASON_REWARD_INFO = 'player_arena_season_reward';//玩家竞技场生涯奖励领取状态(游戏服)

    const ARENA_HISTORY_PVE_DATA = 'arena_history_pve_data';//积分赛名人堂数据 永久(跨服)
    const ARENA_HISTORY_TOP_DATA = 'arena_history_top_data';//巅峰赛名人堂数据 永久(跨服)
    const ARENA_HISTORY_PLAYER_INFO = 'arena_history_player_info';//玩家信息快照 永久(跨服)
    const ARENA_HISTORY_PLAYER_LEVEL_INFO = 'arena_history_player_level_info';//玩家段位信息快照(跨服)
    const ARENA_HISTORY_PLAYER_LINEUP_INFO = 'player_arena_lineup_info';//玩家竞技场阵容信息快照(跨服)
    const ARENA_SOCIETY_RANK_LIST = 'arena_society_rank_list';//公会积分榜单(跨服)

    const EXPIRT_TIME = 86400 * 62;


    public function getArenaPveInfo($filed) {
        $key = tt_create_rkey([self::ARENA_PVE]);
        return $this->crossRedis->hMGet($key, $filed);
    }

    public function setPlayerInfo($bigServerId, $playerId, $data) {
        $key = tt_create_rkey([self::PLAYER_ARENA_SNAP_INFO, $bigServerId, $playerId]);
        $this->crossRedis->set($key, $data, true);
        $this->crossRedis->expire($key, self::EXPIRT_TIME);
    }

    public function getPlayerInfo($bigServerId, $playerId) {
        $key = tt_create_rkey([self::PLAYER_ARENA_SNAP_INFO, $bigServerId, $playerId]);
        return $this->crossRedis->get($key, true);
    }

    public function getPlayerInfos($playerStrs){
        $keys = [];
        foreach ($playerStrs as $playerStr) {
            list($bigServerId, $playerId) = explode(':', $playerStr);
            $keys[] = tt_create_rkey(array(self::PLAYER_ARENA_SNAP_INFO, $bigServerId, $playerId));
        }

        $list = array();
        $res = $this->crossRedis->pipeline($keys, 'get');
        if (!empty($res)){
            foreach ($res as $row){
                $list[] = json_decode($row, true);
            }
        }
        return $list;
    }

    /**
     * 玩家段位排行榜
     * @param $batchNo
     * @param $periodIndex
     * @param $level
     * @return array|null
     */
    public function getArenaLevelRank($batchNo, $periodIndex, $level, $start = 0, $end = -1, $withScore = true) {
        $key = tt_create_rkey(array(self::ARENA_LEVEL_RANK_LIST, $batchNo, $periodIndex, $level));
        return $this->crossRedis->zRevRange($key, $start, $end, $withScore);
    }

    /**
     * 过期玩家从列表删除
     * @param $batchNo
     * @param $periodIndex
     * @param $level
     * @param $playerStr
     * @return int|null
     */
    public function delArenaLevelRank($batchNo, $periodIndex, $level, $playerStr) {
        $key = tt_create_rkey(array(self::ARENA_LEVEL_RANK_LIST, $batchNo, $periodIndex, $level));
        return $this->crossRedis->zRem($key, $playerStr);
    }

    public function addArenaLevelRank($batchNo, $periodIndex, $level, $playerStr, $score, $expireTime) {
        $key = tt_create_rkey(array(self::ARENA_LEVEL_RANK_LIST, $batchNo, $periodIndex, $level));
        $this->crossRedis->zAdd($key, $score, $playerStr);
        $this->crossRedis->expire($key, $expireTime);
    }

    public function getPlayerArenaRankLevel($batchNo, $periodIndex, $level, $playerStr) {
        $key = tt_create_rkey(array(self::ARENA_LEVEL_RANK_LIST, $batchNo, $periodIndex, $level));
        return (int)$this->crossRedis->zRevRank($key, $playerStr);
    }

    public function setPlayerArenaPeriodInfo($batchNo, $periodIndex, $bigServerId, $playerId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ARENA_PERIOD_KEY, $batchNo, $periodIndex, $bigServerId, $playerId));
        foreach (['cost_item_1', 'cost_item_2', 'cost_item_3'] as $field) {
            if(!empty($data[$field])) {
                $this->crossRedis->hIncrBy($key, $field, $data[$field]);
            }
            unset($data[$field]);
        }
        $this->crossRedis->hMSet($key, $data);
        $this->crossRedis->expire($key, $expireTime);
    }

    public function getPlayerArenaPeriodInfos($batchNo, $periodIndex, $playerStrs, $filed) {
        $keys = [];
        foreach ($playerStrs as $playerStr) {
            list($bigServerId, $playerId) = explode(':', $playerStr);
            $keys[] = tt_create_rkey(array(self::PLAYER_ARENA_PERIOD_KEY, $batchNo, $periodIndex, $bigServerId, $playerId));
        }
        return $this->crossRedis->pipeline($keys, 'hMGet', $filed);
    }

    /**
     * @param $batchNo
     * @param $periodIndex
     * @param $bigServerId
     * @param $playerId
     * @param $filed
     * @return array|bool|int|string
     */
    public function getPlayerArenaPeriodInfo($batchNo, $periodIndex, $bigServerId, $playerId, $filed) {
        $key = tt_create_rkey(array(self::PLAYER_ARENA_PERIOD_KEY, $batchNo, $periodIndex, $bigServerId, $playerId));
        return $this->crossRedis->hMGet($key, $filed);
    }

    public function setMatchPlayer($batchNo, $periodIndex, $day, $bigServerId, $playerId, $data) {
        $key = tt_create_rkey(array(self::PLAYER_ARENA_MATCH, $batchNo, $periodIndex, $day, $bigServerId, $playerId));
        $this->crossRedis->set($key, $data);
        $this->crossRedis->expire($key, 86400 * 2);
    }

    public function getMatchPlayer($batchNo, $periodIndex, $day, $bigServerId, $playerId) {
        $key = tt_create_rkey(array(self::PLAYER_ARENA_MATCH, $batchNo, $periodIndex, $day, $bigServerId, $playerId));
        return $this->crossRedis->get($key,true);
    }

    /**
     * 更新玩家阵容战力
     * @param $thirdMonday
     * @param $periodIndex
     * @param $playerStr
     * @param $lineupAbility
     * @return void
     */
    public function addPlayerArenaLineupAbility($thirdMonday, $periodIndex, $bigServerId, $playerId, $lineupType, $lineupTypeAbility) {
        $key = tt_create_rkey(array(self::PLAYER_ARENA_LINEUP_ABILITY, $thirdMonday, $periodIndex, $bigServerId, $playerId, $lineupType));
        $this->crossRedis->set($key, $lineupTypeAbility);
        $this->crossRedis->expire($key, self::EXPIRT_TIME);
    }

    public function getPlayerArenaLineupAbility($thirdMonday, $periodIndex, $bigServerId, $playerId, $lineupType) {
        $key = tt_create_rkey(array(self::PLAYER_ARENA_LINEUP_ABILITY, $thirdMonday, $periodIndex, $bigServerId, $playerId, $lineupType));
        return $this->crossRedis->get($key, true);
    }

    public function addAllPlayerList($thirdMonday, $periodIndex, $playerStr, $ability) {
        $key = tt_create_rkey(array(self::ARENA_ALL_PLAYER_LIST, $thirdMonday, $periodIndex));
        $this->crossRedis->zAdd($key, $ability, $playerStr);
        $this->crossRedis->expire($key, self::EXPIRT_TIME);
    }
    /**
     * 阵容类型对应阵容id
     * @param $period
     * @param $periodIndex
     * @param $playerStr
     * @param $targetLineupType
     * @param $targetLineupSubType
     * @param $lineupId
     * @return void
     */
    public function addLineupIdForLineupType($period, $periodIndex, $playerStr, $targetLineupType, $targetLineupSubType, $lineupId) {
        $key = tt_create_rkey(array(self::ARENA_LINEUP_ID_FOR_LINEUP_TYPE, $period, $periodIndex, $targetLineupType, $targetLineupSubType));
        $this->crossRedis->zAdd($key, $lineupId, $playerStr);
    }

    /**
     * 获取事件
     * @param $periodIndex
     * @param $period
     * @return float
     */
    public function getArenaEvent($periodIndex, $period) {
        $key = tt_create_rkey(array(self::ARENA_EVENT_LIST, $periodIndex));
        return $this->crossRedis->zScore($key, $period);
    }

    /**
     * 获取事件列表
     * @param $periodIndex
     * @param $period
     * @return float
     */
    public function getArenaEventList($periodIndex) {
        $key = tt_create_rkey(array(self::ARENA_EVENT_LIST, $periodIndex));
        return $this->crossRedis->zRange($key, 0, -1, true);
    }

    /**
     * @desc 获取热门球队列表
     * @param $period
     * @param $periodIndex
     * @param $start
     * @param $end
     * @return array|null
     */
    public function getPopularPlayerStrList($period, $periodIndex, $start = 0, $end = -1) {
        $key = tt_create_rkey([self::ARENA_POPULAR_PLAYER_KEY, $period, $periodIndex]);
        return $this->crossRedis->zRevRange($key, $start, $end, true);
    }

    /**
     * @desc 获取玩家热门挑战战斗列表
     * @param $period
     * @param $periodIndex
     * @param $bigServerId
     * @param $playerId
     * @param $start
     * @param $end
     * @return array|null
     */
    public function getPlayerPopularFightList($period, $periodIndex, $bigServerId ,$playerId, $start = 0, $end = -1) {
        $key = tt_create_rkey(array(self::PLAYER_ARENA_POPULAR_FIGHT_LIST_KEY, $period, $periodIndex, $bigServerId, $playerId));
        return $this->crossRedis->zRevRange($key, $start, $end);
    }

    /**
     * @desc 获取指定热门球队的加入时间
     * @param $period
     * @param $periodIndex
     * @param $playerStr
     * @return float
     */
    public function getPopularScore($period, $periodIndex, $playerStr){
        $key = tt_create_rkey([self::ARENA_POPULAR_PLAYER_KEY, $period, $periodIndex]);
        return $this->crossRedis->zScore($key, $playerStr);
    }

    /**
     * 竞技场状态 游戏服根据这个状态发奖等操作
     * @param $period
     * @param $periodIndex
     * @param $filed
     * @return array|bool|int|string
     */
    public function getArenaStatus($period, $periodIndex, $filed) {
        $key = tt_create_rkey(array(self::ARENA_STATUS_INFO, $period, $periodIndex));
        return $this->crossRedis->hMGet($key, $filed);
    }

    public function setArenaStatus($period, $periodIndex, $data, $expireTime) {
        $key = tt_create_rkey(array(self::ARENA_STATUS_INFO, $period, $periodIndex));
        $this->crossRedis->hMSet($key, $data);
        $this->crossRedis->expire($key, $expireTime);
    }

    /**
     * @desc 设置玩家竞技场信息
     * @param $bigServerId
     * @param $playerId
     * @param $data
     * @return void
     */
    public function setPlayerArenaInfo($bigServerId, $playerId, $data) {
        $key = tt_create_rkey(array(self::PLAYER_ARENA_KEY, $bigServerId, $playerId));
        $this->crossRedis->hMSet($key, $data);
    }

    /**
     * @desc 获取玩家竞技场信息
     * @param $bigServerId
     * @param $playerId
     * @param $filed
     * @return array|bool|int|string
     */
    public function getPlayerArenaInfo($bigServerId, $playerId, $filed) {
        $key = tt_create_rkey(array(self::PLAYER_ARENA_KEY, $bigServerId, $playerId));
        return $this->crossRedis->hMGet($key, $filed);
    }

    /**
     * @desc 获取竞技场玩家战斗完成任务信息
     * @param $bigServerId
     * @param $playerId
     * @param $reportId
     * @param $fields
     * @return array|bool|int|string
     */
    public function getPlayerArenaFightFinishTaskInfo($bigServerId, $playerId, $reportId, $fields=array()) {
        $key = tt_create_rkey(array(self::PLAYER_ARENA_FIGHT_FINISH_TASK_KEY, $bigServerId, $playerId, $reportId));

        if ($fields) {
            $result = $this->crossRedis->hMGet($key, $fields);
        } else {
            $result = $this->crossRedis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc 获取竞技场期次信息
     * @param $period
     * @param $periodIndex
     * @param $fields
     * @return array|bool|int|string
     */
    public function getArenaPeriodInfo($period, $periodIndex, $fields = array()){
        $key = tt_create_rkey(array(self::ARENA_PERIOD_KEY, $period, $periodIndex));
        if ($fields) {
            $result = $this->crossRedis->hMGet($key, $fields);
        } else {
            $result = $this->crossRedis->hGetAll($key);
        }
        return $result;
    }

    /**
     * 轮次盟的比赛ID列表
     * @param $leagueId
     * @param $round
     * @return array
     */
    public function getArenaLeagueMatchList($leagueId, $round) {
        $key = tt_create_rkey([self::ARENA_LEAGUE_MATCH_LIST_KEY, $leagueId, $round]);
        return $this->crossRedis->sMembers($key);
    }

    /**
     * 玩家比赛相关信息
     * @param $period
     * @param $bigServerId
     * @param $playerId
     * @param $lineupSubType
     * @param $type
     * @param $filed
     * @return array|bool|int|string
     */
    public function getPlayerArenaTeamInfo($period, $periodIndex, $bigServerId, $playerId, $lineupSubType, $type, $filed) {
        $key = tt_create_rkey([self::PLAYER_ARENA_TYPE, $period, $periodIndex, $bigServerId, $playerId, $lineupSubType, $type]);
        return $this->crossRedis->hMGet($key, $filed);
    }

    /**
     * 玩家比赛相关信息
     * @param $period
     * @param $bigServerId
     * @param $playerId
     * @param $lineupSubType
     * @param $type
     * @param $data
     * @param $expire
     * @return void
     */
    public function setPlayerArenaTeamInfo($period, $periodIndex, $bigServerId, $playerId, $lineupSubType, $type, $data) {
        $key = tt_create_rkey([self::PLAYER_ARENA_TYPE, $period, $periodIndex, $bigServerId, $playerId, $lineupSubType, $type]);
        $this->crossRedis->hMSet($key, $data);
        $this->crossRedis->expire($key, self::EXPIRT_TIME);
    }

    /**
     * 联盟列表
     * @param $period
     * @param $periodIndex
     * @param $type
     * @return array|null
     */
    public function getArenaLeagueTemplateList($period, $periodIndex, $type) {
        $key = tt_create_rkey([self::ARENA_LEAGUE_TEMPLATE_LIST_KEY, $period, $periodIndex, $type]);
        return $this->crossRedis->zRange($key, 0, -1, true);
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

    /**
     * @desc 获取跨服比赛数据信息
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
     * 竞技场积分赛战报列表
     * @param $batchNo
     * @param $periodIndex
     * @param $playerStr
     * @param $end
     * @return array|null
     */
    public function getPlayerPveMatchList($batchNo, $periodIndex, $playerStr, $end) {
        $key = tt_create_rkey(array(self::PLAYER_ARENA_MATCH_PVE_LIST, $batchNo, $periodIndex, $playerStr));
        return $this->crossRedis->zRevRange($key, 0, $end);
    }

    /**
     * 巅峰赛玩家列表
     * @param $thirdMonday
     * @param $periodIndex
     * @param $playerStr
     * @param $ability
     * @return void
     */
    public function addArenaTopPlayerList($thirdMonday, $periodIndex, $playerStr, $ability) {
        $key = tt_create_rkey(array(self::ARENA_TOP_PLAYER_LIST, $thirdMonday, $periodIndex));
        $this->crossRedis->zAdd($key, $ability, $playerStr);
        $this->crossRedis->expire($key, self::EXPIRT_TIME);
    }

    public function getArenaTopPlayerScore($thirdMonday, $periodIndex, $playerStr) {
        $key = tt_create_rkey(array(self::ARENA_TOP_PLAYER_LIST, $thirdMonday, $periodIndex));
        return (int)$this->crossRedis->zScore($key, $playerStr);
    }

    public function getArenaTopPlayerList($thirdMonday, $periodIndex) {
        $key = tt_create_rkey(array(self::ARENA_TOP_PLAYER_LIST, $thirdMonday, $periodIndex));
        return $this->crossRedis->zRange($key, 0, -1, true);
    }

    /**
     * 玩家竞技场日数据
     * @param $batchNo
     * @param $periodIndex
     * @param $bigServerId
     * @param $playerId
     * @param $filed
     * @return array|bool|int|string
     */
//    public function getPlayerArenaDayInfo($batchNo, $periodIndex, $day, $bigServerId, $playerId, $filed) {
//        $key = tt_create_rkey(array(self::PLAYER_ARENA_DAY_KEY, $batchNo, $periodIndex, $day, $bigServerId, $playerId));
//        return $this->crossRedis->hMGet($key, $filed);
//    }

    /**
     * 获取每日奖励领取记录
     * @param $batchNo
     * @param $periodIndex
     * @param $day
     * @param $playerId
     * @param $dayArenaIds
     * @param $filed
     * @return array|false|null
     * @throws Exception
     */
    public function getPlayerDayRewardInfos($batchNo, $periodIndex, $day, $playerId, $dayArenaIds, $filed) {
        $keys = [];
        foreach ($dayArenaIds as $dayArenaId) {
            $keys[] = tt_create_rkey(array(self::PLAYER_ARENA_DAY_REWARD_INFO, $batchNo, $periodIndex, $day, $playerId, $dayArenaId));
        }
        return $this->redis->pipeline($keys, 'hMGet', $filed);
    }

    /**
     * 获取每日奖励林领取记录
     * @param $batchNo
     * @param $periodIndex
     * @param $day
     * @param $playerId
     * @param $dayArenaId
     * @param $filed
     * @return array|bool|int|string
     */
    public function getPlayerDayRewardInfo($batchNo, $periodIndex, $day, $playerId, $dayArenaId, $filed) {
        $key = tt_create_rkey(array(self::PLAYER_ARENA_DAY_REWARD_INFO, $batchNo, $periodIndex, $day, $playerId, $dayArenaId));
        return $this->redis->hMGet($key, $filed);
    }

    /**
     * 获取每日奖励林领取记录
     * @param $batchNo
     * @param $periodIndex
     * @param $day
     * @param $playerId
     * @param $dayArenaId
     * @param $data
     */
    public function setPlayerDayRewardInfo($batchNo, $periodIndex, $day, $playerId, $dayArenaId, $data, $playerExpireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ARENA_DAY_REWARD_INFO, $batchNo, $periodIndex, $day, $playerId, $dayArenaId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /**
     * 获取每日奖励领取记录
     * @param $batchNo
     * @param $periodIndex
     * @param $playerId
     * @param $seasonArenaIds
     * @param $filed
     * @return array|false|null
     * @throws Exception
     */
    public function getPlayerSeasonRewardInfos($batchNo, $periodIndex, $playerId, $seasonArenaIds, $filed) {
        $keys = [];
        foreach ($seasonArenaIds as $seasonArenaId) {
            $keys[] = tt_create_rkey(array(self::PLAYER_ARENA_SEASON_REWARD_INFO, $batchNo, $periodIndex, $playerId, $seasonArenaId));
        }
        return $this->redis->pipeline($keys, 'hMGet', $filed);
    }

    /**
     * 获取生涯奖励林领取记录
     * @param $batchNo
     * @param $periodIndex
     * @param $playerId
     * @param $dayArenaId
     * @param $filed
     * @return array|bool|int|string
     */
    public function getPlayerSeasonRewardInfo($batchNo, $periodIndex, $playerId, $dayArenaId, $filed) {
        $key = tt_create_rkey(array(self::PLAYER_ARENA_SEASON_REWARD_INFO, $batchNo, $periodIndex, $playerId, $dayArenaId));
        return $this->redis->hMGet($key, $filed);
    }

    /**
     * 获取每日奖励林领取记录
     * @param $batchNo
     * @param $periodIndex
     * @param $playerId
     * @param $dayArenaId
     * @param $data
     */
    public function setPlayerSeasonRewardInfo($batchNo, $periodIndex, $playerId, $dayArenaId, $data, $playerExpireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ARENA_SEASON_REWARD_INFO, $batchNo, $periodIndex, $playerId, $dayArenaId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /**
     * 积分赛名人堂
     * @param $batchNo
     * @param $periodIndex
     * @param $level
     * @param $end
     * @return array|null
     */
    public function getArenaHistoryPveData($batchNo, $periodIndex, $level, $end) {
        $key = tt_create_rkey(array(self::ARENA_HISTORY_PVE_DATA, $batchNo, $periodIndex, $level));
        return $this->crossRedis->zRange($key, 0, $end, true);
    }

    /**
     * 巅峰赛名人堂
     * @param $batchNo
     * @param $periodIndex
     * @param $round
     * @return array
     */
    public function getArenaHistoryTopData($batchNo, $periodIndex, $round) {
        $key = tt_create_rkey(array(self::ARENA_HISTORY_TOP_DATA, $batchNo, $periodIndex, $round));
        return $this->crossRedis->sMembers($key);
    }

    /**
     * 玩家历史快照信息
     * @param $bigServerId
     * @param $playerId
     * @return array|bool|string
     */
    public function getArenaHistoryPlayerInfo($bigServerId, $playerId) {
        $key = tt_create_rkey(array(self::ARENA_HISTORY_PLAYER_INFO, $bigServerId, $playerId));
        return $this->crossRedis->get($key, true);
    }

    public function getArenaHistoryPlayerLevelInfo($batchNo, $periodIndex, $bigServerId, $playerId) {
        $key = tt_create_rkey(array(self::ARENA_HISTORY_PLAYER_LEVEL_INFO, $batchNo, $periodIndex, $bigServerId, $playerId));
        return $this->crossRedis->hGetAll($key);
    }

    public function getArenaHistoryPlayerLineupInfo($batchNo, $periodIndex, $bigServerId, $playerId, $lineupType, $lineupSubType) {
        $key = tt_create_rkey(array(self::ARENA_HISTORY_PLAYER_LINEUP_INFO, $batchNo, $periodIndex, $bigServerId, $playerId, $lineupType, $lineupSubType));
        return $this->crossRedis->get($key, true);
    }

    /**
     * @desc 获取玩家每日数据信息
     * @param $bigServerId
     * @param $playerId
     * @param $date
     * @param $fields
     * @return array|bool|int|string
     */
    public function getPlayerDateInfo($bigServerId, $playerId, $date, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_DATE_KEY, $bigServerId, $playerId, $date));

        if ($fields) {
            $result = $this->crossRedis->hMGet($key, $fields);
        } else {
            $result = $this->crossRedis->hGetAll($key);
        }
        return $result;
    }

    /**
     * 公会积分榜
     * @param $period
     * @param $periodIndex
     * @param $bigServerId
     * @param $societyId
     * @return array|null
     */
    public function getArenaSocietyRank($period, $periodIndex, $bigServerId, $societyId) {
        $key = tt_create_rkey(array(self::ARENA_SOCIETY_RANK_LIST, $period, $periodIndex, $bigServerId, $societyId));
        return $this->crossRedis->zRevRange($key, 0, -1, true);
    }
}
