<?php
class Model_Redis_SocietyGvg extends Model_Redis_Base {

    const PERIOD_SERVER_SOCIETY_GVG_LIST            = 'period_server_society_gvg_list'; //参与公会战列表公会列表集合（跨服）
    const TABLE_PERIOD_SERVER_SOCIETY_GVG           = 'society_gvg'; //参与公会站的工会信息（跨服）
    const PERIOD_SERVER_SOCIETY_GVG_TEAM_LIST       = 'period_server_society_gvg_team_list';//参与公会战的所有小队列表
    const PLAYER_SOCIETY_GVG_PERIOD_KEY             = 'player_society_gvg_period';    //联盟对抗玩家批次信息表(跨服)
    const PLAYER_SOCIETY_GVG_PERIOD_LIST_KEY        = 'player_society_gvg_period_list';    //联盟对抗玩家批次列表(游戏服)
    const TABLE_SOCIETY_GVG_TEAM                    = 'society_gvg_team';             //联盟对抗小队表(跨服)
    const TABLE_SOCIETY_GVG_TEAM_MEMBER             = 'society_gvg_team_member';      //联盟对抗小队成员表(跨服)
    const TABLE_SOCIETY_GVG_LEAGUE_TEAM             = 'society_gvg_league_team';      //联盟对抗联赛队伍表(跨服)
    const SOCIETY_GVG_TEAM_PLAYER_LIST              = 'society_gvg_team_player_list'; //联盟对抗小队玩家列表[也是出战顺序](跨服)
    const PERIOD_SERVER_TEAM_LIST                   = 'period_society_server_team_list'; //大区小队列表(跨服)
    const SOCIETY_GVG_TEAM_APPLY_PLAYER_LIST        = 'society_gvg_team_apply_player_list'; //联盟对抗小队申请玩家列表(游戏服)
    const PLAYER_GVG_TEAM_APPLY_LIST                = 'player_gvg_team_apply_list';   //玩家申请的联盟对抗小队列表(游戏服)
    const SOCIETY_TEAM_LIST                         = 'society_team_list';            //公会下小组列表(游戏服)
    const TEMPLATE_SOCIETY_GVG_RANK                 = 'template_society_gvg_rank';//工会排名快照，整点刷新(json) 前端显示
    const TEMPLATE_SOCIETY_GVG_RANK_LIST            = 'template_society_gvg_rank_list';//工会排名快照，整点刷新 发奖
    const SOCIETY_GVG_MATCH_PARENT_LIST_KEY         = 'society_gvg_match_parent_list';//公会战联赛父比赛列表(跨服)
    const SOCIETY_GVG_MATCH_PARENT_ROUND_LIST_KEY   = 'society_gvg_match_parent_round_list';//公会战联赛父比赛轮次列表(跨服)
    const TABLE_CENTER_MATCH                        = "center_match";//比赛信息(跨服)
    const TEMPLATE_SOCIETY_GVG_TEAM_RANK_LIST       = 'template_society_gvg_team_rank_list';//工会战小队排名快照，整点刷新 发奖
    const TEMPLATE_SOCIETY_GVG_TEAM_RANK            = 'template_society_gvg_team_rank';//公会战小队排名快照，整点刷新(json) 前端显示
    const TABLE_SOCIETY_GVG_HONOR                   = 'society_gvg_honor';//公会战联盟荣誉(本服)
    const SOCIETY_GVG_HONOR_LIST                    = 'society_gvg_honor_list';//公会战联盟荣誉列表(本服)
    const SOCIETY_GVG_PLAYER_INFO                   = 'society_gvg_player_info'; //公会战玩家信息(展示) json (跨服)
    const SOCIETY_GVG_LEAGUE_KEY                    = 'society_gvg_league';//公会战联赛表(跨服)
    const SOCIETY_GVG_LEAGUE_TEAM_RANK_KEY          = 'society_gvg_league_team_rank';//公会战联赛小组排名表(跨服)
    const SOCIETY_GVG_LEAGUE_TEMPLATE_LIST_KEY      = 'society_gvg_league_template_list';//公会战跨服分组联赛列表(跨服)
    const PLAYER_SOCIETY_GVG_TEAM                   = 'player_society_gvg_team';    //玩家公会战各赛事统计数据
    const SOCIETY_GVG_LEAGUE_OUT_ALL_DELETE_LIST_KEY = 'society_gvg_league_out_all_delete_list';//公会战淘汰赛所有联赛列表(跨服 注意：结束一个联赛就删除这个联赛)
    const PLAYER_SOCIETY_GVG_LEAGUE_REWARD          = 'player_society_gvg_league_reward'; //公会战玩家比赛奖励领取记录
    const TABLE_SOCIETY_GVG_PLAYER_HONOR            = 'society_gvg_player_honor'; //公会玩家荣誉信息(游戏服solid,一直累加)
    const TABLE_SOCIETY_GVG_PLAYER_HONOR_CACHE      = 'society_gvg_player_honor_cache'; //公会玩家荣誉信息(游戏服solid,一直累加) 生成好的排行缓存
    const PLAYER_SOCIETY_GVG_TYPE                   = 'player_society_gvg_type';    //玩家公会战各赛事统计数据
    const SOCIETY_GVG_PERIOD_KEY                    = 'society_gvg_period';//公会战期次信息(跨服)
    const SOCIETY_GVG_DISMISS_TEAM_LIST             = 'society_gvg_dismiss_team_list'; //未参加联盟对抗的小队,需要在游戏服解散(跨服)

    /**
     * @desc 获取联盟对抗玩家批次信息
     * @param $serverPid int 大区ID
     * @param $playerId
     * @param $period
     * @param $fields
     * @return array|bool|int|string
     */
    public function getPlayerSocietyGvgPeriodInfo($serverPid, $playerId, $period, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_GVG_PERIOD_KEY, $serverPid, $playerId, $period));
        if ($fields) {
            $result = $this->crossRedis->hMGet($key, $fields);
        } else {
            $result = $this->crossRedis->hGetAll($key);
        }
        return $result;
    }

    public function getPlayerSocietyGvgPeriodInfos($serverPid, $playerIds, $period, $fields){
        $keys = [];
        foreach ($playerIds as $playerId) {
            $keys[] = tt_create_rkey(array(self::PLAYER_SOCIETY_GVG_PERIOD_KEY, $serverPid, $playerId, $period));
        }
        return $this->crossRedis->pipeline($keys, 'hMGet', $fields);
    }

    public function setPlayerSocietyGvgPeriodInfo($serverPid, $playerId, $period, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_GVG_PERIOD_KEY, $serverPid, $playerId, $period));
        $this->crossRedis->hMSet($key, $data);
        $this->crossRedis->expire($key, $expireTime);
    }

    public function setPlayerSocietyPeriodList($societyId, $playerId, $list) {
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_GVG_PERIOD_LIST_KEY, $societyId, $playerId));
        $this->redis->set($key, $list, true);
        $this->redis->expire($key, 1800);
    }

    public function getPlayerSocietyPeriodList($societyId, $playerId) {
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_GVG_PERIOD_LIST_KEY, $societyId, $playerId));
        $list = $this->redis->get($key, true);
        if ($list) {
            return [$list, true];
        } else {
            return [[], $this->redis->exists($key)];
        }
    }

    public function getTeamCreateId() {
        return $this->getCrossCreateId(self::TABLE_SOCIETY_GVG_TEAM);
    }

    public function setGvgTeamInfo($teamId, $data, $expire = 0) {
        $key = tt_create_rkey([self::TABLE_SOCIETY_GVG_TEAM, $teamId]);
        $this->crossRedis->hMSet($key, $data);
        if ($expire) {
            $this->crossRedis->expire($key, $expire);
        }
    }

    public function incrByGvgTeamInfo($teamId, $data) {
        $key = tt_create_rkey([self::TABLE_SOCIETY_GVG_TEAM, $teamId]);
        foreach ($data as $field => $value) {
            $this->crossRedis->hIncrBy($key, $field, $value);
        }
    }

    public function getGvgTeamInfo($teamId, $fields) {
        $key = tt_create_rkey([self::TABLE_SOCIETY_GVG_TEAM, $teamId]);
        return $this->crossRedis->hMGet($key, $fields);
    }

    public function getGvgTeamInfos($teamIds, $fields) {
        $keys = [];
        foreach ($teamIds as $teamId) {
            $keys[] = tt_create_rkey([self::TABLE_SOCIETY_GVG_TEAM, $teamId]);
        }
        return $this->crossRedis->pipeline($keys, 'hMGet', $fields);
    }

    public function addPeriodTeamList($period, $bigServerId, $teamId, $expire) {
        $key = tt_create_rkey([self::PERIOD_SERVER_TEAM_LIST, $period, $bigServerId]);
        $this->crossRedis->zAdd($key, $teamId, $teamId);
        $this->crossRedis->expire($key, $expire);
    }

    public function getPeriodTeamList($period, $bigServerId) {
        $key = tt_create_rkey([self::PERIOD_SERVER_TEAM_LIST, $period, $bigServerId]);
        return $this->crossRedis->zRevRange($key, 0, -1);
    }

    public function remPeriodTeamList($period, $bigServerId, $teamId) {
        $key = tt_create_rkey([self::PERIOD_SERVER_TEAM_LIST, $period, $bigServerId]);
        return $this->crossRedis->zRem($key, $teamId);
    }

    /**
     * 所有公会战小队列表
     * @param $period
     * @param $periodIndex
     * @param $teamId
     * @param $expire
     * @return void
     */
    public function addPeriodTeamRankList($period, $periodIndex, $teamId, $expire) {
        $key = tt_create_rkey([self::PERIOD_SERVER_SOCIETY_GVG_TEAM_LIST, $period, $periodIndex]);
        $this->crossRedis->sAdd($key, $teamId);
        $this->crossRedis->expire($key, $expire);
    }

    /**
     * 删除解散的小队
     * @param $period
     * @param $periodIndex
     * @param $teamId
     * @return void
     */
    public function remPeriodTeamRankList($period, $periodIndex, $teamId) {
        $key = tt_create_rkey([self::PERIOD_SERVER_SOCIETY_GVG_TEAM_LIST, $period, $periodIndex]);
        $this->crossRedis->sRem($key, $teamId);
    }

    public function getPeriodTeamRankList($period, $periodIndex) {
        $key = tt_create_rkey([self::PERIOD_SERVER_SOCIETY_GVG_TEAM_LIST, $period, $periodIndex]);
        return $this->crossRedis->sMembers($key);
    }

    public function zIncrBySocietyGvgTeam($period, $societyId, $teamId, $num, $expire) {
        $key = tt_create_rkey([self::SOCIETY_TEAM_LIST, $period, $societyId]);
        $this->redis->zIncrBy($key, $num, $teamId);
        $this->redis->expire($key, $expire);
    }

    public function countSocietyGvgTeam($period, $societyId) {
        $key = tt_create_rkey([self::SOCIETY_TEAM_LIST, $period, $societyId]);
        return $this->redis->zCard($key);
    }

    public function getSocietyGvgTeamList($period, $societyId) {
        $key = tt_create_rkey([self::SOCIETY_TEAM_LIST, $period, $societyId]);
        return $this->redis->zRange($key, 0, -1);
    }

    public function remSocietyGvgTeamList($period, $societyId, $teamId) {
        $key = tt_create_rkey([self::SOCIETY_TEAM_LIST, $period, $societyId]);
        $this->redis->zRem($key, $teamId);
    }

    public function setGvgTeamMember($teamId, $bigServerId, $playerId, $data, $expire) {
        $key = tt_create_rkey([self::TABLE_SOCIETY_GVG_TEAM_MEMBER, $teamId, $bigServerId, $playerId]);
        $this->crossRedis->hMSet($key, $data);
        $this->crossRedis->expire($key, $expire);
    }

    public function getGveTeamMembers($teamId, $bigServerId, $playerIds, $fields) {
        $keys = [];
        foreach ($playerIds as $playerId) {
            $keys[] = tt_create_rkey([self::TABLE_SOCIETY_GVG_TEAM_MEMBER, $teamId, $bigServerId, $playerId]);
        }

        return $this->crossRedis->pipeline($keys, 'hMGet', $fields);
    }

    public function getGveTeamMember($teamId, $bigServerId, $playerId, $fields) {
        $key = tt_create_rkey([self::TABLE_SOCIETY_GVG_TEAM_MEMBER, $teamId, $bigServerId, $playerId]);
        return $this->crossRedis->hMGet($key, $fields);
    }

    public function addTeamPlayer($teamId, $playerId, $rank, $expire) {
        $key = tt_create_rkey([self::SOCIETY_GVG_TEAM_PLAYER_LIST, $teamId]);
        $this->crossRedis->zAdd($key, $rank, $playerId);
        $this->crossRedis->expire($key, $expire);
    }

    public function getTeamPlayerList($teamId, $withScores = null) {
        $key = tt_create_rkey([self::SOCIETY_GVG_TEAM_PLAYER_LIST, $teamId]);
        return $this->crossRedis->zRange($key, 0, -1, $withScores);
    }

    public function remTeamPlayerList($teamId, $playerId) {
        $key = tt_create_rkey([self::SOCIETY_GVG_TEAM_PLAYER_LIST, $teamId]);
        return $this->crossRedis->zRem($key, $playerId);
    }

    public function delTeamPlayerList($teamId) {
        $key = tt_create_rkey([self::SOCIETY_GVG_TEAM_PLAYER_LIST, $teamId]);
        $this->crossRedis->delete($key);
    }

    public function getTeamApplyPlayerList($teamId, $num, $withScores = null) {
        $key = tt_create_rkey([self::SOCIETY_GVG_TEAM_APPLY_PLAYER_LIST, $teamId]);
        return $this->redis->zRange($key, 0, $num, $withScores);
    }

    public function addTeamApplyPlayer($teamId, $playerId, $time, $expire) {
        $key = tt_create_rkey([self::SOCIETY_GVG_TEAM_APPLY_PLAYER_LIST, $teamId]);
        $this->redis->zAdd($key, $time, $playerId);
        $this->redis->expire($key, $expire);
    }

    public function scoreTeamApplyPlayer($teamId, $playerId) {
        $key = tt_create_rkey([self::SOCIETY_GVG_TEAM_APPLY_PLAYER_LIST, $teamId]);
        return $this->redis->zScore($key, $playerId);
    }

    public function remTeamApplyPlayer($teamId, $playerId) {
        $key = tt_create_rkey([self::SOCIETY_GVG_TEAM_APPLY_PLAYER_LIST, $teamId]);
        $this->redis->zRem($key, $playerId);
    }

    public function addPlayerApplyTeamList($period, $playerId, $teamId, $time, $expire) {
        $key = tt_create_rkey([self::PLAYER_GVG_TEAM_APPLY_LIST, $period, $playerId]);
        $this->redis->zAdd($key, $time, $teamId);
        $this->redis->expire($key, $expire);
    }

    public function remPlayerApplyTeamList($period, $playerId, $teamId) {
        $key = tt_create_rkey([self::PLAYER_GVG_TEAM_APPLY_LIST, $period, $playerId]);
        $this->redis->zRem($key, $teamId);
    }

    public function getPlayerApplyTeamList($period, $playerId) {
        $key = tt_create_rkey([self::PLAYER_GVG_TEAM_APPLY_LIST, $period, $playerId]);
        return $this->redis->zRevRange($key, 0, -1);
    }

    public function getGvgLeagueTeamInfo($leagueTeamId, $fields) {
        $key = tt_create_rkey([self::TABLE_SOCIETY_GVG_LEAGUE_TEAM, $leagueTeamId]);
        return $this->crossRedis->hMGet($key, $fields);
    }

    public function getGvgLeagueTeamInfos($leagueTeamIds, $fields) {
        $keys = [];
        foreach ($leagueTeamIds as $leagueTeamId) {
            $keys[] = tt_create_rkey([self::TABLE_SOCIETY_GVG_LEAGUE_TEAM, $leagueTeamId]);
        }
        return $this->crossRedis->pipeline($keys, 'hMGet', $fields);
    }

    /**
     * 参与公会战工会列表(跨服)
     * @param $period
     * @param $bigServerId
     * @param $societyId
     * @param $expire
     * @return void
     */
    public function addPeriodSocietyList($period, $periodIndex, $bigServerId, $societyId, $expire) {
        $key = tt_create_rkey([self::PERIOD_SERVER_SOCIETY_GVG_LIST, $period, $periodIndex]);
        $this->crossRedis->sAdd($key, $bigServerId .':'. $societyId);
        $this->crossRedis->expire($key, $expire);
    }

    public function remPeriodSocietyList($period, $periodIndex, $bigServerId, $societyId) {
        $key = tt_create_rkey([self::PERIOD_SERVER_SOCIETY_GVG_LIST, $period, $periodIndex]);
        $this->crossRedis->sRem($key, $bigServerId .':'. $societyId);
    }

    /**
     * 跨服工会信息
     * @param $period
     * @param $bigServerId
     * @param $societyId
     * @param $fields
     * @return array|false|null
     * @throws Exception
     */
    public function getPeriodSocietyInfo($period, $bigServerId, $societyId, $fields) {
        $key = tt_create_rkey([self::TABLE_PERIOD_SERVER_SOCIETY_GVG, $period, $bigServerId, $societyId]);
        return $this->crossRedis->hMGet($key, $fields);
    }

    /**
     * 获取快照榜单列表
     * @param $period
     * @param $periodIndex
     * @return array|bool|string
     */
    public function getTemplateSocietyGvgRank($period, $periodIndex) {
        $key = tt_create_rkey([self::TEMPLATE_SOCIETY_GVG_RANK, $period, $periodIndex]);
        return $this->crossRedis->get($key, true);
    }

    /**
     * 获取工会榜排行列表 发奖
     * @param $period
     * @param $periodIndex
     * @return array|null
     */
    public function getTemplateSocietyGvgRankList($period, $periodIndex) {
        $key = tt_create_rkey([self::TEMPLATE_SOCIETY_GVG_RANK_LIST, $period, $periodIndex]);
        return $this->crossRedis->zRange($key, 0, -1, true);
    }

    public function getTemplateSocietyGvgSocietyRank($period, $periodIndex, $bigServerId, $societyId) {
        $key = tt_create_rkey([self::TEMPLATE_SOCIETY_GVG_RANK_LIST, $period, $periodIndex]);
        return $this->crossRedis->zRank($key, $bigServerId.':'.$societyId);
    }

    /**
     * @desc 获取公会战联赛父比赛列表
     * @param $leagueId
     * @return array|null
     */
    public function getSocietyGvgMatchParentList($leagueId) {
        $key = tt_create_rkey([self::SOCIETY_GVG_MATCH_PARENT_LIST_KEY, $leagueId]);
        return $this->crossRedis->zRange($key, 0, -1);
    }

    /**
     * @desc 获取公会战联赛父比赛轮次列表
     * @param $leagueId
     * @param $minScore
     * @param $maxScore
     * @return array
     */
    public function getSocietyGvgMatchParentRoundList($leagueId, $minScore, $maxScore) {
        $key = tt_create_rkey([self::SOCIETY_GVG_MATCH_PARENT_ROUND_LIST_KEY, $leagueId]);
        return $this->crossRedis->zRangeByScore($key , $minScore, $maxScore);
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
     * 公会战小队排行(发奖)
     * @param $period
     * @param $periodIndex
     * @return array|null
     */
    public function getTemplateSocietyGvgTeamRankList($period, $periodIndex) {
        $key = tt_create_rkey([self::TEMPLATE_SOCIETY_GVG_TEAM_RANK_LIST, $period, $periodIndex]);
        return $this->crossRedis->zRange($key, 0, -1, true);
    }

    /**
     * 公会战小队榜快照（显示）
     * @param $period
     * @param $periodIndex
     * @return array|bool|string
     */
    public function getTemplateSocietyGvgTeamRank($period, $periodIndex) {
        $key = tt_create_rkey([self::TEMPLATE_SOCIETY_GVG_TEAM_RANK, $period, $periodIndex]);
        return $this->crossRedis->get($key, true);
    }

    /**
     * @desc 获取新的荣誉详细id
     * @return int
     */
    public function getNewSocietyHonorDetailId() {
        return $this->getCreateId(self::TABLE_SOCIETY_GVG_HONOR);
    }

    /**
     * 添加公会荣誉详情
     * @param $societyHonorId
     * @param $data
     * @param $expireTime
     * @return void
     */
    public function setSocietyGvgHonorDetailInfo($societyHonorId, $data, $expireTime) {
        $key = tt_create_rkey([self::TABLE_SOCIETY_GVG_HONOR, $societyHonorId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expire($key, $expireTime);
    }

    public function getSocietyGvgHonorDetailInfos($ids, array $fields) {
        $keys = [];
        foreach ($ids as $id) {
            $keys[] = tt_create_rkey(array(self::TABLE_SOCIETY_GVG_HONOR, $id));
        }
        return $this->redis->pipeline($keys, 'hMGet', $fields);
    }

    /**
     * 公会荣誉列表
     * @param $societyId
     * @param $type
     * @param $list
     * @param $expire
     * @return void
     */
    public function setSocietyGvgHonorList($societyId, $type, $list, $expire) {
        $key = tt_create_rkey([self::SOCIETY_GVG_HONOR_LIST, $societyId, $type]);
        $this->solidRedis->set($key, $list, true);
        $this->solidRedis->expire($key, $expire);
    }

    public function getSocietyGvgHonorList($societyId, $type) {
        $key = tt_create_rkey([self::SOCIETY_GVG_HONOR_LIST, $societyId, $type]);
        $result = $this->solidRedis->get($key, true);
        if ($result) {
            return [$result, true];
        } else {
            return [[], $this->redis->exists($key)];
        }
    }

    public function setPlayerInfo($bigServerId, $playerId, $data, $expire) {
        $key = tt_create_rkey([self::SOCIETY_GVG_PLAYER_INFO, $bigServerId, $playerId]);
        $this->crossRedis->set($key, $data, true);
        $this->crossRedis->expire($key, $expire);
    }

    public function getPlayerInfo($bigServerId, $playerId) {
        $key = tt_create_rkey([self::SOCIETY_GVG_PLAYER_INFO, $bigServerId, $playerId]);
        return $this->crossRedis->get($key, true);
    }

    /**
     * @desc 获取公会战联赛信息(跨服)
     * @param $leagueId
     * @param $fields
     * @return array|bool|int|string
     */
    public function getSocietyGvgLeagueInfo($leagueId, $fields = array()){
        $key = tt_create_rkey(array(self::SOCIETY_GVG_LEAGUE_KEY, $leagueId));
        if ($fields) {
            $result = $this->crossRedis->hMGet($key, $fields);
        } else {
            $result = $this->crossRedis->hGetAll($key);
        }
        return $result;
    }

    public function getSocietyGvgLeagueInfos($leagueIds, $fields){
        $keys = [];
        foreach ($leagueIds as $leagueId) {
            $keys[] = tt_create_rkey(array(self::SOCIETY_GVG_LEAGUE_KEY, $leagueId));
        }
        return $this->crossRedis->pipeline($keys, 'hMGet', $fields);
    }

    /**
     * @desc 获取公会战联赛小组排名
     * @param $leagueId
     * @return array|null
     */
    public function getSocietyGvgLeagueTeamRank($leagueId) {
        $key = tt_create_rkey(array(self::SOCIETY_GVG_LEAGUE_TEAM_RANK_KEY, $leagueId));
        return $this->crossRedis->zRange($key, 0, -1, true);
    }

    /**
     * @desc 获取公会战跨服分组联赛列表
     * @param $period
     * @param $periodIndex
     * @param $type
     * @return array|null
     */
    public function getSocietyGvgLeagueTemplateList($period, $periodIndex, $type) {
        $key = tt_create_rkey([self::SOCIETY_GVG_LEAGUE_TEMPLATE_LIST_KEY, $period, $periodIndex, $type]);
        return $this->crossRedis->zRange($key, 0, -1, true);
    }

    /**
     * 获取联盟对抗玩家统计数据
     * @param $period
     * @param $bigServerId
     * @param $playerId
     * @param $type
     * @param $fields
     * @return array
     */
    public function getPlayerSocietyGvgTeamInfo($period, $bigServerId, $playerId, $type, $fields) {
        $key = tt_create_rkey([self::PLAYER_SOCIETY_GVG_TEAM, $period, $bigServerId, $playerId, $type]);
        return $this->crossRedis->hMGet($key, $fields);
    }

    /**
     * 批量获取领取奖励记录
     * @param $playerId
     * @param $pointIds
     * @param $fields
     * @return array
     * @throws Exception
     */
    public function getPointsRewardInfos($period, $playerId, $pointIds, $fields) {
        $keys = [];
        foreach ($pointIds as $pointId) {
            $keys[] = tt_create_rkey([self::PLAYER_SOCIETY_GVG_LEAGUE_REWARD, $period, $playerId, $pointId]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $fields);
    }

    /**
     * 获取领取奖励记录
     * @param $playerId
     * @param $pointId
     * @param $fields
     * @return array|bool|int|string
     */
    public function getPointsRewardInfo($period, $playerId, $pointId, $fields) {
        $key = tt_create_rkey([self::PLAYER_SOCIETY_GVG_LEAGUE_REWARD, $period, $playerId, $pointId]);
        return $this->redis->hMGet($key, $fields);
    }

    /**
     * 领取奖励记录
     * @param $playerId
     * @param $pointId
     * @param $data
     * @param $expireTime
     * @return void
     */
    public function setPointsRewardInfo($period, $playerId, $pointId, $data, $expireTime) {
        $key = tt_create_rkey([self::PLAYER_SOCIETY_GVG_LEAGUE_REWARD, $period, $playerId, $pointId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc 公会战淘汰赛所有联赛列表(注意：结束一个联赛就删除这个联赛)
     * @param $period
     * @param $periodIndex
     * @param $minScore
     * @param $maxScore
     * @return void|array
     */
    public function getSocietyGvgLeagueOutAllDeleteList($period, $periodIndex, $minScore, $maxScore){
        $key = tt_create_rkey([self::SOCIETY_GVG_LEAGUE_OUT_ALL_DELETE_LIST_KEY, $period, $periodIndex]);
        return $this->crossRedis->zRangeByScore($key, $minScore, $maxScore);
    }

    /**
     * 获取指定联盟淘汰赛比赛是否结束
     * @param $period
     * @param $periodIndex
     * @param $leagueId
     * @return float
     */
    public function getSocietyGvgLeagueStatus($period, $periodIndex, $leagueId){
        $key = tt_create_rkey([self::SOCIETY_GVG_LEAGUE_OUT_ALL_DELETE_LIST_KEY, $period, $periodIndex]);
        return $this->crossRedis->zScore($key, $leagueId);
    }

    public function addSocietyGvgPlayerHonor($societyId, $playerId, $data) {
        $key = tt_create_rkey([self::TABLE_SOCIETY_GVG_PLAYER_HONOR, $societyId, $playerId]);
        foreach ($data as $field => $value) {
            $this->solidRedis->hIncrBy($key, $field, $value);
        }
    }

    /**
     * 玩家公会战各赛事统计数据
     * @param $period
     * @param $bigServerId
     * @param $playerId
     * @param $type
     * @param $fields
     * @return array|bool|int|string
     */
    public function getPlayerSocietyGvgMatchScore($period, $bigServerId, $playerId, $type, $fields) {
        $key = tt_create_rkey([self::PLAYER_SOCIETY_GVG_TYPE, $period, $bigServerId, $playerId, $type]);
        return $this->crossRedis->hMGet($key, $fields);
    }

    /**
     * @desc 获取公会战期次信息
     * @param $period
     * @param $periodIndex
     * @param $fields
     * @return array|bool|int|string
     */
    public function getSocietyGvgPeriodInfo($period, $periodIndex, $fields){
        $key = tt_create_rkey(array(self::SOCIETY_GVG_PERIOD_KEY, $period, $periodIndex));
        return $this->crossRedis->hMGet($key, $fields);
    }

    /**
     * 玩家公会战名人堂
     * @param $societyId
     * @return array|bool|string
     */
    public function getSocietyGvgPlayerHonorCache($societyId) {
        $key = tt_create_rkey([self::TABLE_SOCIETY_GVG_PLAYER_HONOR_CACHE, $societyId]);
        $list = $this->solidRedis->get($key, true);
        if ($list) {
            return [$list, true];
        } else {
            return [[], $this->solidRedis->exists($key)];
        }
    }

    /**
     * 玩家公会战名人堂
     * @param $societyId
     * @param $data
     * @return void
     */
    public function setSocietyGvgPlayerHonorCache($societyId, $data, $expireTime) {
        $key = tt_create_rkey([self::TABLE_SOCIETY_GVG_PLAYER_HONOR_CACHE, $societyId]);
        $this->solidRedis->set($key, $data);
        $this->solidRedis->expire($key, $expireTime);
    }

    public function delSocietyGvgPlayerHonorCache($societyId) {
        $key = tt_create_rkey([self::TABLE_SOCIETY_GVG_PLAYER_HONOR_CACHE, $societyId]);
        $this->solidRedis->delete($key);
    }

    /**
     * 获取释放列表
     * @param $period
     * @param $bigServerId
     * @return array
     */
    public function sMembersDismissTeamList($period, $bigServerId) {
        $key = tt_create_rkey([self::SOCIETY_GVG_DISMISS_TEAM_LIST, $period, $bigServerId]);
        return $this->crossRedis->sMembers($key);
    }
}
