<?php
/**
 * Copyright (c) 2024,大事科技
 * 文件名称:SocietyGvg.php
 * 摘    要: SocietyGvg逻辑层
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2024/8/20
 */

class Model_User_SocietyGvg extends Model_User_Base {

    /** @var Model_Redis_SocietyGvg $redis */
    private $redis;

    /**
     * 大区服务器id
     * @var int
     */
    private $bigServerId = 0;

    /**
     * 第一期批次号
     * @var array|string
     */
    private $firstPeriod = 0;

    /**
     * 批次号
     * @var int
     */
    private $period = 0;

    /**
     * 下一期批次号
     * @var int
     */
    private $nextPeriod = 0;

    /**
     * 组队批次号
     * @var int
     */
    private $teamPeriod = 0;

    /**
     * 是否比赛期间
     * @var bool
     */
    private $isMathing = false;

    /**
     * 过期时间
     * @var int
     */
    private $expire = 86400 * 21;

    /**
     * 公会商店-公会战公会排名
     */
    private $shopSocietyRank = null;

    /**
     * 小组最大成员数量
     */
    const MAX_TEAM_MEMBER_NUM = 7;


    /**
     * 小组最小成员数量
     */
    const MIN_TEAM_MEMBER_NUM = 4;

    /**
     * 组队申请类型=队长审核
     */
    const VERIFY_TYPE_AUDIT = 2;

    const RANK_SUB_TYPE = 1; //公会榜
    const RANK_SUB_TYPE_TEAM = 2; //小队榜

    const SOCIETY_HONOR_EXPIRE_TIME = 3600;//荣誉数据有效期 无效从数据库取

    const LEAGUE_TYPE_1 = 1;//小组赛
    const LEAGUE_TYPE_2 = 2;//冠军杯
    const LEAGUE_TYPE_3 = 3;//联盟杯
    const LEAGUE_TYPE_4 = 4;//发展杯

    const RANK_MAX_NUM = 100; //排行显示
    const RANK_TEAM_MAX_NUM = 200; //排行显示

    const SHOW_RANK_MAX_NUM = 50; //排行显示
    const SHOW_RANK_TEAM_MAX_NUM = 100; //排行显示

    const TEAM_POINTS_TYPE = 1;
    const PERSONAL_POINTS_TYPE = 2;

    const WIN_POINTS_TYPE = 1; //胜利场数（大分）
    const WIN_MEMBER_POINTS_TYPE = 2; //胜利场次（小分）
    const RANK_POINTS_TYPE = 3; //名次

    const GVG_STATUS_0 = 0;//未开启
    const GVG_STATUS_1 = 1;//报名期
    const GVG_STATUS_2 = 2;//小组赛
    const GVG_STATUS_3 = 3;//淘汰赛

    const DISMISS_TEAM_MESSAGE_ID = 1139;   //小队解散通知邮件id

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('SocietyGvg');
        $this->bigServerId = C('APP_INFO.server_id');
        $params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SOCIETY_GVG, true);
        $this->firstPeriod = $params['first_period'] ?? 0;
    }

    /**
     * @param int $verifyType 1=无需验证 2=待队长验证
     * @return array
     * @throws Exception
     */
    public function createTeam($verifyType){
        $this->addLock();
        list($societyId, $lineupId, $society) = $this->checkTeam();

        $teamNum = $this->redis->countSocietyGvgTeam($this->teamPeriod, $societyId);
        if ($teamNum * self::MIN_TEAM_MEMBER_NUM >= $society['num']) {
            E(Constant_Status::SOCIETY_HAS_MAX_TEAM);
        }

        //是否已经在小队中
        $playerSocietyGvgPeriodInfo = $this->redis->getPlayerSocietyGvgPeriodInfo($this->bigServerId, $this->uid, $this->teamPeriod, ['team_id']);
        if (!empty($playerSocietyGvgPeriodInfo['team_id'])){
            E(Constant_Status::SOCIETY_GVG_ALREADY_JOIN_TEAM);
        }

        //获取批次
        $periodIndex = $this->getPeriodIndex($this->teamPeriod);
        if(empty($periodIndex)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $lineupInfo = Redis('Lineup')->getLineupInfo($lineupId, ['max_ability', 'ability']);
        $nowTime = tt_time();

        //创建小队
        $teamId = $this->redis->getTeamCreateId();
        $this->redis->setGvgTeamInfo($teamId, [
            'big_server_id' => $this->bigServerId,
            'society_id' => $societyId,
            'leader_player_id' => $this->uid,
            'period' => $this->teamPeriod,
            'ability' => $lineupInfo['ability'],
            'max_ability' => $lineupInfo['max_ability'],
            'member_num' => 1,
            'morale' => 0,
            'morale_level' => 0,
            'verify_type' => $verifyType,
            'create_time' => $nowTime,
            'dismiss_time' => 0,
            'league_team_id' => 0,
            'league_id' => 0,
            'knockout_league_id' => 0,
            'knockout_league_team_id' => 0,
            'honor' => 0,
            'score' => 0,
        ], $this->expire);
        $this->addTeamMember($societyId, $teamId, [$this->uid => 1], $nowTime);
        $this->redis->zIncrBySocietyGvgTeam($this->teamPeriod, $societyId, $teamId, 1, $this->expire);
        $this->redis->addPeriodTeamList($this->teamPeriod, $this->bigServerId, $teamId, $this->expire);
        //新增跨服所有小队
        $this->redis->addPeriodTeamRankList($this->teamPeriod, $periodIndex, $teamId, $this->expire);
        $this->redis->addPeriodSocietyList($this->teamPeriod, $periodIndex, $this->bigServerId, $societyId, $this->expire);
        return [];
    }

    /**
     * 分享小队
     * @return array
     * @throws Exception
     */
    public function shareTeam() {
        $this->addLock();
        $date = date('Ymd');
        $playerDateInfo = Redis('PlayerExtra')->getPlayerDate($this->uid, $date, ['share_gvg_team_time']);
        if ($playerDateInfo['share_gvg_team_time']) {
            E(Constant_Status::SOCIETY_GVG_MAX_SHARE_TIMES);
        }

        $this->genPeriod();
        if (!$this->period) {
            E(Constant_Status::SOCIETY_GVG_NOT_PERIOD);
        }

        $this->checkTeamTime();

        $playerSocietyGvgPeriodInfo = $this->redis->getPlayerSocietyGvgPeriodInfo($this->bigServerId, $this->uid, $this->teamPeriod, ['team_id']);
        if (!$playerSocietyGvgPeriodInfo['team_id']) {
            E(Constant_Status::PARAM_ERROR);
        }

        $teamInfo = $this->redis->getGvgTeamInfo($playerSocietyGvgPeriodInfo['team_id'], ['leader_player_id', 'member_num', 'ability']);
        if (!$teamInfo['leader_player_id']) {
            E(Constant_Status::DATA_EXCEPTION);
        }
        $leaderInfos = M('User_Season')->showPlayerInfoList([$teamInfo['leader_player_id']], Model_User_Lineup::LINEUP_TYPE_SOCIETY_BOSS);
        $leaderInfo = current($leaderInfos);
        $message = json_encode([
            'leader_player_info' => $leaderInfo,
            'team_id' => $playerSocietyGvgPeriodInfo['team_id'],
            'member_num' => $teamInfo['member_num'],
            'max_member_num' => self::MAX_TEAM_MEMBER_NUM,
            'ability' => $teamInfo['ability'],
        ]);
        M('User_Society')->societyChatSpeak($message, Constant_Param::CHAT_MESSAGE_TYPE_GVG_TEAM_SHARE);
        Redis('PlayerExtra')->setPlayerDate($this->uid, $date, ['share_gvg_team_time' => tt_time()]);
        return [];
    }

    /**
     * 联盟小队列表(充当玩法首页)
     * @return array[]
     * @throws Exception
     */
    public function getTeamList() {
        $societyId = M('User_Society')->getPlayerSocietyId();
        if(empty($societyId)) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //联盟不存在或者已经解散
        $society = Redis('Society')->getSocietyInfo($societyId, ['state']);
        if(empty($society['state'])) {
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        $this->genPeriod();
        if (!$this->period) {
            E(Constant_Status::SOCIETY_GVG_NOT_PERIOD);
        }

        $playerSocietyGvgPeriodInfo = $this->redis->getPlayerSocietyGvgPeriodInfo($this->bigServerId, $this->uid, $this->teamPeriod, ['team_id']);
        $applyTeamIds = $this->redis->getPlayerApplyTeamList($this->teamPeriod, $this->uid);

        //获取当前玩家所在小队的小组赛和淘汰赛的联赛id
        $myTeamId = (int)$playerSocietyGvgPeriodInfo['team_id'];
        $myTeamInfo = array('league_id' => 0, 'knockout_league_id' => 0, 'knockout_league_type' => 0);

        $bestTeamLeader = '';
        $list = [];
        $teamIds = $this->redis->getSocietyGvgTeamList($this->teamPeriod, $societyId);
        if ($teamIds) {
            $rankList = [];
            $teamInfos = $this->redis->getGvgTeamInfos($teamIds, ['leader_player_id', 'honor', 'member_num', 'ability', 'morale', 'morale_level', 'verify_type', 'create_time', 'league_id', 'knockout_league_id']);
            foreach ($teamInfos as $k => &$teamInfo) {
                $teamId = $teamIds[$k];
                $teamInfo['member_list'] = $this->getShowTeamMemberList($teamId, $teamInfo['leader_player_id']);
                $teamInfo['id'] = $teamIds[$k];
                $teamInfo['morale_info'] = $this->formatTeamMorale($teamInfo);
                $rankList[] = $teamInfo;
            }

            array_multisort(array_column($rankList, 'honor'), SORT_DESC, array_column($rankList, 'ability'), SORT_DESC, $rankList);
            $bestTeamInfo = current($rankList);
            $leaderPlayerInfo = Redis('Player')->getPlayerById($bestTeamInfo['leader_player_id'], ['player_name']);
            $bestTeamLeader = $leaderPlayerInfo['player_name'];

            if ($myTeamId) {
                $myRankKey = -1;
                foreach ($rankList as $k => $rankTeamInfo) {
                    if ($myTeamId == $rankTeamInfo['id']) {
                        $myRankKey = $k;
                        break;
                    }
                }

                $myGvgTeamInfo = $rankList[$myRankKey];
                $myTeamInfo['league_id'] = (int)$myGvgTeamInfo['league_id'];
                $myTeamInfo['knockout_league_id'] = (int)$myGvgTeamInfo['knockout_league_id'];

                unset($rankList[$myRankKey]);
                if ($rankList) {
                    $rankList = array_merge([$myGvgTeamInfo], $rankList);
                } else {
                    $rankList = [$myGvgTeamInfo];
                }
            }

            $list = $rankList;
        }

        M('User_Society')->buildLineup();

        $periodIndex = $this->getPeriodIndex($this->teamPeriod);
        $rank = $this->redis->getTemplateSocietyGvgSocietyRank($this->teamPeriod, $periodIndex, $this->bigServerId, $societyId);
        $societyGvgInfo = $this->redis->getPeriodSocietyInfo($this->teamPeriod, $this->bigServerId, $societyId, ['honor']);

        $timeInfo = array();
        //下赛季开启时间
        $timeInfo['next_start_time'] = 0;

        //报名截止时间
        $timeInfo['join_end_time'] = 0;
        if (!$this->isMathing){
            $timeInfo['join_end_time'] = strtotime( '+ 1 day', strtotime($this->teamPeriod)) -1;
        }

        //淘汰赛联赛类型
        if (!empty($myTeamInfo['knockout_league_id'])){
            $leagueInfo = $this->redis->getSocietyGvgLeagueInfo($myTeamInfo['knockout_league_id'], ['type']);
            if (!empty($leagueInfo['type'])){
                $myTeamInfo['knockout_league_type'] = $leagueInfo['type'];
            }
        }

        $gvgInfo = [
            'rank' => $rank,
            'team_num' => count($teamIds),
            'honor' => (int)$societyGvgInfo['honor'],
            'best_leader' => $bestTeamLeader,
        ];

        return [
            'list'           => $list,
            'apply_team_ids' => $applyTeamIds,
            'join_team_id'   => $myTeamId,
            'max_member_num' => self::MAX_TEAM_MEMBER_NUM,
            'min_member_num' => self::MIN_TEAM_MEMBER_NUM,
            'my_team_info'   => $myTeamInfo,
            'gvg_info'       => $gvgInfo,
            'time_info'      => $timeInfo,
        ];
    }

    /**
     * 小队详情
     * @return array
     * @throws Exception
     */
    public function getTeamInfo() {
        $societyId = M('User_Society')->getPlayerSocietyId();
        if(empty($societyId)) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //联盟不存在或者已经解散
        $society = Redis('Society')->getSocietyInfo($societyId, ['state']);
        if(empty($society['state'])) {
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        $this->genPeriod();
        if (!$this->period) {
            E(Constant_Status::SOCIETY_GVG_NOT_PERIOD);
        }

        $playerSocietyGvgPeriodInfo = $this->redis->getPlayerSocietyGvgPeriodInfo($this->bigServerId, $this->uid, $this->teamPeriod, ['team_id']);
        if (!$playerSocietyGvgPeriodInfo['team_id']) {
            E(Constant_Status::SOCIETY_GVG_NOT_TEAM);
        }

        $teamInfo = $this->redis->getGvgTeamInfo($playerSocietyGvgPeriodInfo['team_id'], ['league_id', 'league_team_id', 'ability', 'leader_player_id', 'big_server_id', 'knockout_league_id', 'knockout_league_team_id', 'morale', 'morale_level']);
        $teamLeagueInfo = $this->getTeamLeagueInfo($playerSocietyGvgPeriodInfo['team_id'], $teamInfo, 2);

        $list = $this->getShowTeamMemberList($playerSocietyGvgPeriodInfo['team_id'], $teamInfo['leader_player_id']);

        $date = date('Ymd');
        $playerDateInfo = Redis('PlayerExtra')->getPlayerDate($this->uid, $date, ['share_gvg_team_time', 'gvg_morale_times']);
        $params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SOCIETY_GVG, true);

        $teamMorale = $this->formatTeamMorale($teamInfo);

        return [
            'list' => $list,
            'info' => $teamLeagueInfo,
            'is_leader' => $this->uid == $teamInfo['leader_player_id'],
            'share_time' => (int)$playerDateInfo['share_gvg_team_time'],
            'morale_config' => $params['morale'],
            'morale' => $teamMorale + [
                    'day_times' => (int)$playerDateInfo['gvg_morale_times'],
                ],
        ];
    }

    /**
     * @desc 获取玩家士气战斗战力
     * @param $playerId
     * @return int|mixed
     */
    public function getMoraleFightAbility($playerId) {
        $this->genPeriod();
        if ($this->period && $this->isMathing) {
            $playerSocietyGvgPeriodInfo = $this->redis->getPlayerSocietyGvgPeriodInfo($this->bigServerId, $playerId, $this->period, ['team_id']);
            if ($playerSocietyGvgPeriodInfo['team_id']) {
                $teamInfo = $this->redis->getGvgTeamInfo($playerSocietyGvgPeriodInfo['team_id'], ['morale_level']);
                if ($teamInfo['morale_level']) {
                    $staticGvgMoraleLevelInfo = Static_Data::getSocietyGvgMoraleLevelInfo($teamInfo['morale_level']);
                    if ($staticGvgMoraleLevelInfo['fight_ability']) {
                        return $staticGvgMoraleLevelInfo['fight_ability'];
                    }
                }
            }
        }
        return 0;
    }

    /**
     * 获取士气数据
     * @param $teamInfo
     * @return array
     */
    private function formatTeamMorale($teamInfo) {
        $level = (int)$teamInfo['morale_level'];
        $morale = (int)$teamInfo['morale'];
        $addAbility = 0;
        $maxLevel = Static_Data::getSocietyGvgMoraleMaxLevel();
        if ($level >= $maxLevel) {
            $maxExp = 0;
            $levelInfo = Static_Data::getSocietyGvgMoraleLevelInfo($level);
            $addAbility = $levelInfo['ability'];
        } else {
            if ($level <= 0) {
                $levelInfo = Static_Data::getSocietyGvgMoraleLevelInfo(1);
                $maxExp = $levelInfo['exp'];
            } else {
                $levelInfo = Static_Data::getSocietyGvgMoraleLevelInfo($level);
                $nextLevelInfo = Static_Data::getSocietyGvgMoraleLevelInfo($level + 1);
                $maxExp = $nextLevelInfo['exp'] - $levelInfo['exp'];
                $morale = $morale - $levelInfo['exp'];
                $addAbility = $levelInfo['ability'];
            }
        }
        return [
            'exp' => $morale,
            'max_exp' => (int)$maxExp,
            'level' => $level,
            'add_ability' => (int)$addAbility,
        ];
    }

    /**
     * 获取小队联赛头部信息
     * @param int $teamId
     * @param array $teamInfo
     * @param int $stage 0=小组赛 1=淘汰赛 2=自动识别阶段(淘汰赛>小组赛)
     * @return array
     */
    private function getTeamLeagueInfo($teamId, array $teamInfo = [], $stage=0) {
        $teamLeagueInfo = [];
        if (!$teamInfo) {
            $teamInfo = $this->redis->getGvgTeamInfo($teamId, ['league_id', 'league_team_id', 'ability', 'leader_player_id', 'big_server_id', 'knockout_league_id', 'knockout_league_team_id', 'morale', 'morale_level']);
            if (!empty($teamInfo)){
                $teamInfo['leader_player_info'] = $this->redis->getPlayerInfo($teamInfo['big_server_id'], $teamInfo['leader_player_id']);
            }
        }

        if (!$stage) {
            $leagueTeamIds = [(int)$teamInfo['league_team_id']];
        } else {
            if ($stage == 1) {
                $leagueTeamIds = [(int)$teamInfo['knockout_league_team_id']];
            } else {
                $leagueTeamIds = [(int)$teamInfo['knockout_league_team_id'], (int)$teamInfo['league_team_id']];
            }
        }
        foreach ($leagueTeamIds as $leagueTeamId) {
            if (!$leagueTeamId) {
                continue;
            }
            $teamLeagueInfo = $this->redis->getGvgLeagueTeamInfo($leagueTeamId, ['win', 'lose', 'rank', 'honor', 'score', 'league_id', 'out_round']);
            $leagueInfo = $this->redis->getSocietyGvgLeagueInfo($teamLeagueInfo['league_id'], ['type', 'league_no', 'round']);
            $teamLeagueInfo['type'] = $leagueInfo['type'];
            $teamLeagueInfo['round'] = $leagueInfo['round'];
            $teamLeagueInfo['league_no'] = $leagueInfo['league_no'];
            break;
        }

        $res = $teamLeagueInfo + ['ability' => $teamInfo['ability']] + $this->formatTeamMorale($teamInfo);

        if (!empty($teamInfo['leader_player_info'])){
            $res =  $res + ['leader_player_info' => $teamInfo['leader_player_info']];
        }

        return $res;
    }

    /**
     * @desc 获取小组赛小队信息（根据society_gvg_league_team主键id）
     * @param $leagueTeamId
     * @return array|bool|int|string
     */
    private function getLeagueTeamMemberInfo($leagueTeamId) {
        $teamLeagueInfo = $this->redis->getGvgLeagueTeamInfo($leagueTeamId, ['win', 'lose', 'rank', 'honor', 'score', 'team_id', 'member_win']);
        if (!empty($teamLeagueInfo['team_id'])){
            $teamInfo = $this->redis->getGvgTeamInfo($teamLeagueInfo['team_id'], ['ability', 'leader_player_id', 'big_server_id']);
            if (!empty($teamInfo)){
                $teamInfo['leader_player_info'] = $this->redis->getPlayerInfo($teamInfo['big_server_id'], $teamInfo['leader_player_id']);
            }
        }

        $teamInfo['leader_player_info'] = !empty($teamInfo['leader_player_info']) ? $teamInfo['leader_player_info'] : [];
        $teamInfo['ability'] = !empty($teamInfo['ability']) ? $teamInfo['ability'] : 0;

        return $teamLeagueInfo + ['leader_player_info' => $teamInfo['leader_player_info'], 'ability' => $teamInfo['ability']];
    }

    /**
     * 更新小队战力
     * @param $before
     * @param $update
     * @return bool
     */
    public function updateAbility($before, $update) {
        $this->genPeriod();
        if (!$this->period) {
            return false;
        }

        $playerSocietyGvgPeriodInfo = $this->redis->getPlayerSocietyGvgPeriodInfo($this->bigServerId, $this->uid, $this->period, ['team_id']);
        if (!$playerSocietyGvgPeriodInfo['team_id']) {
            return false;
        }

        if ($update['ability'] != $before['ability']) {
            $addAbility = $update['ability'] - $before['ability'];
            $incrByUpdate = [
                'ability' => $addAbility,
            ];

            if ($update['ability'] > $before['max_ability']) {
                $addMaxAbility = $update['ability'] - $before['max_ability'];
                $incrByUpdate['max_ability'] = $addMaxAbility;
            }
            $this->redis->incrByGvgTeamInfo($playerSocietyGvgPeriodInfo['team_id'], $incrByUpdate);
            return true;
        }
        return false;
    }

    /**
     * 小队成员展示
     * @param $teamId
     * @param $leaderPlayerId
     * @param $playerIds
     * @return array
     */
    private function getShowTeamMemberList($teamId, $leaderPlayerId, $playerIds = []) {
        if (!$playerIds) {
            $playerIds = $this->redis->getTeamPlayerList($teamId);
        }
        $showPlayers = M('User_Season')->showPlayerInfoList($playerIds, Model_User_Lineup::LINEUP_TYPE_SOCIETY_BOSS);
        $teamMembers = $this->redis->getGveTeamMembers($teamId, $this->bigServerId, $playerIds, ['create_time', 'morale']);
        $list = $leaderPlayer = [];
        foreach ($showPlayers as $k => &$showPlayer) {
            $showPlayer['player_id'] = $playerIds[$k];
            $showPlayer['join_team_time'] = $teamMembers[$k]['create_time'];
            $showPlayer['morale'] = $teamMembers[$k]['morale'];
            if ($playerIds[$k] == $leaderPlayerId) {
                $leaderPlayer = $showPlayer;
            } else {
                $list[] = $showPlayer;
            }
        }
        if ($list) {
            array_multisort(array_column($list, 'join_team_time'), SORT_ASC, $list);
        }
        array_unshift($list, $leaderPlayer);
        return $list;
    }

    /**
     * [申请]加入小队
     * @param $teamId
     * @return array
     * @throws Exception
     */
    public function joinTeam($teamId) {
        $this->addLock();

        list($societyId, $lineupId) = $this->checkTeam();
        $teamInfo = $this->redis->getGvgTeamInfo($teamId, ['member_num', 'society_id', 'verify_type', 'dismiss_time', 'period']);

        if ($teamInfo['society_id'] != $societyId) {
            E(Constant_Status::SOCIETY_GVG_CANT_OTHER_SOCIETY);
        }

        if ($teamInfo['dismiss_time']) {
            E(Constant_Status::SOCIETY_GVG_TEAM_NOT_EXIST);
        }

        if ($teamInfo['member_num'] >= self::MAX_TEAM_MEMBER_NUM) {
            E(Constant_Status::SOCIETY_GVG_TEAM_MAX_MEMBER);
        }

        //必须是当前组队批次
        if (empty($teamInfo['period']) || $teamInfo['period'] != $this->teamPeriod){
            E(Constant_Status::PARAM_ERROR);
        }

        //是否已经在小队中
        $playerSocietyGvgPeriodInfo = $this->redis->getPlayerSocietyGvgPeriodInfo($this->bigServerId, $this->uid, $this->teamPeriod, ['team_id']);
        if (!empty($playerSocietyGvgPeriodInfo['team_id'])){
            E(Constant_Status::SOCIETY_GVG_ALREADY_JOIN_TEAM);
        }

        $applyTeamIds = $this->redis->getPlayerApplyTeamList($this->teamPeriod, $this->uid);
        if (in_array($teamId, $applyTeamIds)) {
            E(Constant_Status::SOCIETY_GVG_HAS_JOIN_SAME_TEAM);
        }

        if (count($applyTeamIds) >= 3) {
            E(Constant_Status::SOCIETY_GVG_JOIN_MAX_TEAM);
        }

        $nowTime = tt_time();
        if ($teamInfo['verify_type'] == self::VERIFY_TYPE_AUDIT) {
            $this->redis->addTeamApplyPlayer($teamId, $this->uid, $nowTime, $this->expire);
            $this->redis->addPlayerApplyTeamList($this->teamPeriod, $this->uid, $teamId, $nowTime, $this->expire);
        } else {
            $this->joinTeamMember($societyId, $teamId, [$this->uid => [$lineupId, $teamInfo['member_num'] + 1]], $nowTime);
        }
        return [
            'verify_type' => $teamInfo['verify_type'],
            'team_id' => $teamId,
        ];
    }

    /**
     * 审核列表
     * @return array
     * @throws Exception
     */
    public function getTeamAuditList() {
        $this->addLock();
        $this->genPeriod();
        if (!$this->period) {
            E(Constant_Status::SOCIETY_GVG_NOT_PERIOD);
        }
        $playerSocietyGvgPeriodInfo = $this->redis->getPlayerSocietyGvgPeriodInfo($this->bigServerId, $this->uid, $this->teamPeriod, ['team_id']);
        if (empty($playerSocietyGvgPeriodInfo['team_id'])){
            E(Constant_Status::SOCIETY_GVG_NOT_TEAM);
        }

        $teamInfo = $this->redis->getGvgTeamInfo($playerSocietyGvgPeriodInfo['team_id'], ['leader_player_id', 'verify_type']);
        if ($teamInfo['leader_player_id'] != $this->uid) {
            E(Constant_Status::SOCIETY_GVG_NOT_TEAM_LEADER);
        }
        $playerList = $this->redis->getTeamApplyPlayerList($playerSocietyGvgPeriodInfo['team_id'], -1, true);
        $playerIds = array_keys($playerList);
        $showPlayers = M('User_Season')->showPlayerInfoList($playerIds, Model_User_Lineup::LINEUP_TYPE_SOCIETY_BOSS);
        foreach ($showPlayers as $k => &$showPlayer) {
            $showPlayer['apply_team_time'] = $playerList[$playerIds[$k]];
        }
        return [
            'list' => $showPlayers,
            'verify_type' => $teamInfo['verify_type'],
        ];
    }

    /**
     * 队长审核通过|拒绝
     * @param $userCode
     * @param $isPass
     * @return array
     * @throws Exception
     */
    public function auditTeam($userCode, $isPass = true) {
        $this->addLock();
        $playerId = Redis('Player')->getPlayerIdByCode($userCode);
        if (empty($playerId)) {
            E(Constant_Status::PLATFORM_PLAYER_NOT_EXISTS);
        }

        list($societyId) = $this->checkTeam();
        $playerSocietyGvgPeriodInfo = $this->redis->getPlayerSocietyGvgPeriodInfo($this->bigServerId, $this->uid, $this->teamPeriod, ['team_id']);
        if (empty($playerSocietyGvgPeriodInfo['team_id'])){
            E(Constant_Status::SOCIETY_GVG_NOT_TEAM);
        }

        $teamInfo = $this->redis->getGvgTeamInfo($playerSocietyGvgPeriodInfo['team_id'], ['leader_player_id', 'member_num', 'period']);
        if ($teamInfo['leader_player_id'] != $this->uid) {
            E(Constant_Status::SOCIETY_GVG_NOT_TEAM_LEADER);
        }

        //必须是当前组队批次
        if (empty($teamInfo['period']) || $teamInfo['period'] != $this->teamPeriod){
            E(Constant_Status::PARAM_ERROR);
        }

        $applyTime = $this->redis->scoreTeamApplyPlayer($playerSocietyGvgPeriodInfo['team_id'], $playerId);
        if (!$applyTime) {
            E(Constant_Status::PARAM_ERROR);
        }

        if ($isPass) {
            if ($teamInfo['member_num'] >= self::MAX_TEAM_MEMBER_NUM) {
                E(Constant_Status::SOCIETY_GVG_TEAM_MAX_MEMBER);
            }

            $nowTime = tt_time();
            /** @var Model_User_Lineup $lineupModel */
            $lineupModel = M('User_Lineup');
            $lineupId = $lineupModel->getLineupIdByType($playerId, Model_User_Lineup::LINEUP_TYPE_SOCIETY_BOSS);
            $this->joinTeamMember($societyId, $playerSocietyGvgPeriodInfo['team_id'], [$playerId => [$lineupId, $teamInfo['member_num'] + 1]], $nowTime);
        } else {
            $this->redis->remTeamApplyPlayer($playerSocietyGvgPeriodInfo['team_id'], $playerId);
            $this->redis->remPlayerApplyTeamList($this->teamPeriod, $playerId, $playerSocietyGvgPeriodInfo['team_id']);
        }

        return [];
    }

    /**
     * 保存设置
     * @param $verifyType
     * @throws Exception
     */
    public function saveTeamSetting($verifyType) {
        $this->addLock();
        list($societyId) = $this->checkTeam();
        $playerSocietyGvgPeriodInfo = $this->redis->getPlayerSocietyGvgPeriodInfo($this->bigServerId, $this->uid, $this->teamPeriod, ['team_id']);
        if (empty($playerSocietyGvgPeriodInfo['team_id'])){
            E(Constant_Status::SOCIETY_GVG_NOT_TEAM);
        }

        $teamInfo = $this->redis->getGvgTeamInfo($playerSocietyGvgPeriodInfo['team_id'], ['leader_player_id', 'member_num', 'verify_type']);
        if ($teamInfo['leader_player_id'] != $this->uid) {
            E(Constant_Status::SOCIETY_GVG_NOT_TEAM_LEADER);
        }

        if ($verifyType == $teamInfo['verify_type']) {
            E(Constant_Status::PARAM_ERROR);
        }

        $nowTime = tt_time();
        if ($teamInfo['verify_type'] == self::VERIFY_TYPE_AUDIT && $verifyType != self::VERIFY_TYPE_AUDIT) {
            //数量验证
            if ($teamInfo['member_num'] < self::MAX_TEAM_MEMBER_NUM){
                $applyPlayerIds = $this->redis->getTeamApplyPlayerList($playerSocietyGvgPeriodInfo['team_id'], self::MAX_TEAM_MEMBER_NUM - $teamInfo['member_num'] - 1);
                if ($applyPlayerIds) {
                    $playerLists = [];

                    /** @var Model_User_Lineup $lineupModel */
                    $lineupModel = M('User_Lineup');
                    foreach ($applyPlayerIds as $playerId) {
                        $lineupId = $lineupModel->getLineupIdByType($playerId, Model_User_Lineup::LINEUP_TYPE_SOCIETY_BOSS);
                        $playerLists[$playerId] = [$lineupId, ++$teamInfo['member_num']];
                    }

                    $this->joinTeamMember($societyId, $playerSocietyGvgPeriodInfo['team_id'], $playerLists, $nowTime);
                }
            }
        }
        $this->redis->setGvgTeamInfo($playerSocietyGvgPeriodInfo['team_id'], ['verify_type' => $verifyType]);
        return [];
    }

    /**
     * 玩家退出小队(队长解散小队)
     * @return array
     * @throws Exception
     */
    public function quitTeam() {
        $this->addLock();
        list($societyId, $lineupId) = $this->checkTeam();
        $playerSocietyGvgPeriodInfo = $this->redis->getPlayerSocietyGvgPeriodInfo($this->bigServerId, $this->uid, $this->teamPeriod, ['team_id']);
        if (empty($playerSocietyGvgPeriodInfo['team_id'])){
            E(Constant_Status::SOCIETY_GVG_NOT_TEAM);
        }

        $teamInfo = $this->redis->getGvgTeamInfo($playerSocietyGvgPeriodInfo['team_id'], ['leader_player_id', 'member_num', 'verify_type']);
        if ($teamInfo['leader_player_id'] == $this->uid) {
            //队长退出,则解散小队
            $this->dismissTeam($societyId, $playerSocietyGvgPeriodInfo['team_id']);
        } else {
            $this->leaveTeam($playerSocietyGvgPeriodInfo['team_id'], [$this->uid => $lineupId]);
        }
        return [];
    }

    /**
     * 队长踢人
     * @param $userCode
     * @return array
     * @throws Exception
     */
    public function kickOutTeam($userCode) {
        $this->addLock();

        $playerId = Redis('Player')->getPlayerIdByCode($userCode);
        if (empty($playerId)) {
            E(Constant_Status::PLATFORM_PLAYER_NOT_EXISTS);
        }

        //不能踢出队长自己
        if ($playerId == $this->uid) {
            E(Constant_Status::PARAM_ERROR);
        }

        $this->checkTeam();
        $playerSocietyGvgPeriodInfo = $this->redis->getPlayerSocietyGvgPeriodInfo($this->bigServerId, $this->uid, $this->teamPeriod, ['team_id']);
        if (empty($playerSocietyGvgPeriodInfo['team_id'])){
            E(Constant_Status::SOCIETY_GVG_NOT_TEAM);
        }

        $teamInfo = $this->redis->getGvgTeamInfo($playerSocietyGvgPeriodInfo['team_id'], ['leader_player_id', 'member_num', 'verify_type']);
        if ($teamInfo['leader_player_id'] != $this->uid) {
            E(Constant_Status::SOCIETY_GVG_NOT_TEAM_LEADER);
        }

        $this->leaveTeam($playerSocietyGvgPeriodInfo['team_id'], [$playerId => 0]);
        return [];
    }

    /**
     * 小队士气提升
     * @return array
     * @throws Exception
     */
    public function moraleTeam() {
        $this->addLock();
        $this->genPeriod();
        if (!$this->period || !$this->isMathing) {
            E(Constant_Status::SOCIETY_GVG_NOT_PERIOD);
        }

        $playerSocietyGvgPeriodInfo = $this->redis->getPlayerSocietyGvgPeriodInfo($this->bigServerId, $this->uid, $this->period, ['team_id']);
        if (!$playerSocietyGvgPeriodInfo['team_id']) {
            E(Constant_Status::SOCIETY_GVG_NOT_TEAM);
        }

        $maxLevel = Static_Data::getSocietyGvgMoraleMaxLevel();
        $teamInfo = $this->redis->getGvgTeamInfo($playerSocietyGvgPeriodInfo['team_id'], ['morale_level', 'morale', 'society_id']);
        $level = (int)$teamInfo['morale_level'];
        $morale = (int)$teamInfo['morale'];
        if ($level >= $maxLevel) {
            E(Constant_Status::SOCIETY_GVG_MORALE_MAX_LEVEL);
        }

        $lockKey = tt_create_rkey(['LOCK:SOCIETY_GVG_MORALE_TEAM', $playerSocietyGvgPeriodInfo['team_id']]);
        if (!$this->redis->addCrossLock($lockKey)) {
            E(Constant_Status::SOCIETY_GVG_TEAM_LOCKED);
        }

        $params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SOCIETY_GVG, true);
        if (empty($params['morale']['costs'])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $date = date('Ymd');
        $playerDateInfo = Redis('PlayerExtra')->getPlayerDate($this->uid, $date, ['gvg_morale_times']);
        $times = (int)$playerDateInfo['gvg_morale_times'];

        if (isset($params['morale']['costs'][$times])) {
            $cost = $params['morale']['costs'][$times];
        } else {
            $cost = end($params['morale']['costs']);
        }

        $exchangeResult = [];
        if ($cost) {
            $exchange = [];
            tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $cost]], $exchange);

            //返回指定比例的联盟贡献度
            if (!empty($params['diamond_exp_ratio'])){
                tt_reward_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_SOCIETY_CONTRIBUTE , 0 , intval($cost*$params['diamond_exp_ratio']))), $exchange);
            }
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        $levelList = Static_Data::getSocietyGvgMoraleLevelList();

        $levelArr = array();
        if (!empty($levelList)){
            foreach ($levelList as $levelRow){
                $levelArr[$levelRow['id']] = $levelRow;
            }
        }

        $morale += $params['morale']['add'];
        $oldLevel = $level;
        foreach ($levelList as $levelInfo) {
            if ($level >= $levelInfo['id']) {
                continue;
            }
            if ($levelInfo['exp'] > $morale) {
                break;
            }
            $level = $levelInfo['id'];
        }

        //最大等级
        $maxLevel = Static_Data::getSocietyGvgMoraleMaxLevel();
        $nextLevel = $nextAddAbility = $nextMorale = $nextTotalMorale = 0;
        //下一个等级
        if ($level + 1 <= $maxLevel){
            $nextLevel = $level + 1;
            $nextAddAbility = !empty($levelArr[$nextLevel]['ability']) ? $levelArr[$nextLevel]['ability'] : 0;
            $nextMorale = $levelArr[$nextLevel]['exp'] - $morale;
            $prevTotalMorale = !empty($levelArr[$level]['exp']) ? $levelArr[$level]['exp'] : 0;
            $nextTotalMorale = $levelArr[$nextLevel]['exp'] - $prevTotalMorale;
        }

        $update = [
            'morale' => $morale,
        ];

        $oldAddAbility = !empty($levelArr[$oldLevel]['ability']) ? $levelArr[$oldLevel]['ability'] : 0;
        if ($level > $oldLevel) {
            $update['morale_level'] = $level;
        }
        $this->redis->setGvgTeamInfo($playerSocietyGvgPeriodInfo['team_id'], $update);
        $teamMemberInfo = $this->redis->getGveTeamMember($playerSocietyGvgPeriodInfo['team_id'], $this->bigServerId, $this->uid, ['morale']);
        $this->redis->setGvgTeamMember($playerSocietyGvgPeriodInfo['team_id'], $this->bigServerId, $this->uid, [
            'morale' => (int)$teamMemberInfo['morale'] + $params['morale']['add'],
        ], $this->expire);
        Redis('PlayerExtra')->setPlayerDate($this->uid, $date, ['gvg_morale_times' => $times + 1]);

        //公会战红点
        M('User_Flag')->triggerFlag($this->uid, 'societyGvg');

        return [
            'exchange'    => $exchangeResult,
            'old_level'   => $oldLevel,
            'level'       => $level,
            'level_info'  => array(
                'curr' => array('level' => $level, 'ability' => !empty($levelArr[$level]['ability']) ? $levelArr[$level]['ability'] : 0, 'morale' => $params['morale']['add']),
                'old' => array('level' => $oldLevel, 'ability' => $oldAddAbility),
                'next' => array('level' => $nextLevel, 'ability' => $nextAddAbility, 'morale' => $nextMorale, 'next_total_morale' => $nextTotalMorale),
            ),
        ];
    }

    /**
     * 退出联盟则退出联盟小队
     * @param $societyId
     * @param $playerId
     * @param $isDismiss
     * @throws Exception
     */
    public function societyOut($societyId, $playerId, $isDismiss = true) {
        $this->genPeriod();
        if ($this->period) {
            $playerSocietyGvgPeriodInfo = $this->redis->getPlayerSocietyGvgPeriodInfo($this->bigServerId, $playerId, $this->teamPeriod, ['team_id']);
            if ($playerSocietyGvgPeriodInfo['team_id']) {
                $teamInfo = $this->redis->getGvgTeamInfo($playerSocietyGvgPeriodInfo['team_id'], ['league_team_id', 'leader_player_id']);
                //报名期间退出公会则从小队里面也退出,比赛期间退出,则以报名的公会进行比赛
                if (!$this->isMathing) {
                    if ($isDismiss) {
                        //解散联盟,则踢出该联盟下所有小队
                        $teamIds = $this->redis->getSocietyGvgTeamList($this->teamPeriod, $societyId);
                        foreach ($teamIds as $teamId) {
                            $this->dismissTeam($societyId, $teamId);
                        }
                    } else {
                        if ($teamInfo['leader_player_id'] == $playerId) {
                            //队长退出,则解散小队
                            $this->dismissTeam($societyId, $playerSocietyGvgPeriodInfo['team_id']);
                        } else {
                            $this->leaveTeam($playerSocietyGvgPeriodInfo['team_id'], [$playerId => 0]);
                        }
                    }
                }
            }

            //从公会战排行榜删除
            if ($isDismiss) {
                $periodIndex = $this->getPeriodIndex($this->teamPeriod);
                $this->redis->remPeriodSocietyList($this->teamPeriod, $periodIndex, $this->bigServerId, $societyId);
            }
        }
    }

    /**
     * 小队布阵列表
     * @return array
     */
    public function teamLineupList() {
        list(, $teamId) = $this->checkTeamLineup();
        $playerList = $this->redis->getTeamPlayerList($teamId, true);
        $playerIds = array_keys($playerList);
        $showPlayers = M('User_Season')->showPlayerInfoList($playerIds, Model_User_Lineup::LINEUP_TYPE_SOCIETY_BOSS);
        $list = [];
        foreach ($showPlayers as $k => $showPlayer) {
            $showPlayer['rank'] = $playerList[$playerIds[$k]];
            $list[] = $showPlayer;
        }

        //随机布阵
        $teamInfo = $this->redis->getGvgTeamInfo($teamId, ['is_rand_pos']);

        return [
            'list' => $list,
            'team_info' => array('is_rand_pos' => (int)$teamInfo['is_rand_pos']),
        ];
    }

    /**
     * 小队队长布阵
     * @param $userCodeRankList array 玩家布阵顺序
     * @param $isRandPos int 是否比赛开启随机战斗顺序
     * @return array
     */
    public function teamLineup($userCodeRankList, $isRandPos) {
        $this->addLock();
        list(, $teamId) = $this->checkTeamLineup();
        $playerIdList = $this->redis->getTeamPlayerList($teamId, true);
        if (count($userCodeRankList) != count($playerIdList)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $ranks = array_unique(array_values($userCodeRankList));
        if (count($playerIdList) != count($ranks)) {
            E(Constant_Status::PARAM_ERROR);
        }

        foreach ($userCodeRankList as $userCode => $rank) {
            $playerId = Redis('Player')->getPlayerIdByCode($userCode);
            if (empty($playerId)) {
                E(Constant_Status::PLATFORM_PLAYER_NOT_EXISTS);
            }
            if (!isset($playerIdList[$playerId])) {
                E(Constant_Status::PARAM_ERROR);
            }
            $this->redis->addTeamPlayer($teamId, $playerId, $rank, $this->expire);
            $this->redis->setGvgTeamMember($teamId, $this->bigServerId, $playerId, [
                'no' => $rank,
            ], $this->expire);
        }

        //更新随机布阵
        $this->redis->setGvgTeamInfo($teamId, ['is_rand_pos' => $isRandPos]);
        return [];
    }

    /**
     * 我的联盟战绩
     * @return array
     * @throws Exception
     */
    public function getPlayerHistory() {
        $societyId = M('User_Society')->getPlayerSocietyId();
        if(empty($societyId)) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }
        list($list, $ok) = $this->redis->getPlayerSocietyPeriodList($societyId, $this->uid);
        if (!$ok) {
            $this->addLock();
            $list = Dao('Game_Cross_PlayerSocietyGvgPeriod')->query('big_server_id = ? and player_id = ? and society_id = ? and out_round > ?', [$this->bigServerId, $this->uid, $societyId, 0], 'period, rank, out_round, ability, subtype', 'id desc', 0, 50);
            $this->redis->setPlayerSocietyPeriodList($societyId, $this->uid, $list);
        }
        return [
            'list' => $list,
        ];
    }

    /**
     * 解散小队
     * @param $societyId
     * @param $teamId
     * @return void
     * @throws Exception
     */
    private function dismissTeam($societyId, $teamId) {
        $lockKey = tt_create_rkey(['LOCK:SOCIETY_GVE_JOIN_TEAM', $teamId]);
        if (!$this->redis->addCrossLock($lockKey)) {
            E(Constant_Status::SOCIETY_GVG_TEAM_LOCKED);
        }
        $staticMessage = Static_Data::getMessageById(self::DISMISS_TEAM_MESSAGE_ID);
        //获取批次
        $periodIndex = $this->getPeriodIndex($this->teamPeriod);
        $this->_dismissTeam($societyId, $teamId, $staticMessage, $periodIndex);
    }

    /**
     * @param $societyId
     * @param $teamId
     * @param $staticMessage
     * @param $periodIndex
     */
    private function _dismissTeam($societyId, $teamId, $staticMessage, $periodIndex) {
        $oldPlayerId = $this->uid;
        $nowTime = tt_time();
        $this->redis->setGvgTeamInfo($teamId, [
            'dismiss_time' => $nowTime,
            'member_num' => 0,
            'ability' => 0,
            'max_ability' => 0,
        ], $this->expire);
        $playerIds = $this->redis->getTeamPlayerList($teamId);
        foreach ($playerIds as $playerId) {
            $this->redis->setGvgTeamMember($teamId, $this->bigServerId, $playerId, [
                'state' => 0,
            ], $this->expire);
            $this->redis->setPlayerSocietyGvgPeriodInfo($this->bigServerId, $playerId, $this->teamPeriod, [
                'team_id' => 0,
            ], $this->expire);
            M('User_Message')->setPlayerId($playerId)->createPlayerMessage($staticMessage);
        }
        $this->redis->delTeamPlayerList($teamId);

        $applyPlayerIds = $this->redis->getTeamApplyPlayerList($teamId, -1);
        foreach ($applyPlayerIds as $applyPlayerId) {
            $this->redis->remPlayerApplyTeamList($this->teamPeriod, $applyPlayerId, $teamId);
        }

        $this->redis->remPeriodTeamList($this->teamPeriod, $this->bigServerId, $teamId);

        //从跨服所有小队中删除解散的小队
        $this->redis->remPeriodTeamRankList($this->teamPeriod, $periodIndex, $teamId);
        $this->redis->remSocietyGvgTeamList($this->teamPeriod, $societyId, $teamId);
        if ($oldPlayerId) {
            $this->setPlayerId($oldPlayerId);
        }
    }

    /**
     * 离开小队(内部)
     * @param $teamId
     * @param $playerList
     * @return void
     * @throws Exception
     */
    private function leaveTeam($teamId, $playerList) {
        $lockKey = tt_create_rkey(['LOCK:SOCIETY_GVE_JOIN_TEAM', $teamId]);
        if (!$this->redis->addCrossLock($lockKey)) {
            E(Constant_Status::SOCIETY_GVG_TEAM_LOCKED);
        }

        /** @var Model_User_Lineup $lineupModel */
        $lineupModel = M('User_Lineup');

        $ability = $maxAbility = 0;
        $lineupIds = [];
        foreach ($playerList as $playerId => $lineupId) {
            if (!$lineupId) {
                $lineupId = $lineupModel->getLineupIdByType($playerId, Model_User_Lineup::LINEUP_TYPE_SOCIETY_BOSS);
            }
            $this->redis->setGvgTeamMember($teamId, $this->bigServerId, $playerId, [
                'state' => 0,
            ], 60);
            $this->redis->remTeamPlayerList($teamId, $playerId);
            $this->redis->setPlayerSocietyGvgPeriodInfo($this->bigServerId, $playerId, $this->teamPeriod, [
                'team_id' => 0,
            ], $this->expire);
            $lineupIds[] = $lineupId;
        }
        $lineupInfos = Redis('Lineup')->getLineupInfos($lineupIds, ['max_ability', 'ability']);
        foreach ($lineupInfos as $lineupInfo) {
            $ability += $lineupInfo['ability'];
            $maxAbility += $lineupInfo['max_ability'];
        }

        $this->redis->incrByGvgTeamInfo($teamId, [
            'ability' => -$ability,
            'max_ability' => -$maxAbility,
            'member_num' => -count($playerList),
        ]);
    }

    private function checkTeam() {
        $societyId = M('User_Society')->getPlayerSocietyId();
        if(empty($societyId)) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //联盟不存在或者已经解散
        $society = Redis('Society')->getSocietyInfo($societyId, ['state', 'num']);
        if(empty($society['state'])) {
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        $this->genPeriod();
        if (!$this->period) {
            E(Constant_Status::SOCIETY_GVG_NOT_PERIOD);
        }

        $this->checkTeamTime();

        /** @var Model_User_Lineup $lineupModel */
        $lineupModel = M('User_Lineup');
        $lineupId = $lineupModel->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_SOCIETY_BOSS);
        if (empty($lineupId)) {
            E(Constant_Status::LINEUP_NOT_EXIST);
        }
        return [$societyId, $lineupId, $society];
    }

    /**
     * 布阵检测
     * @return array
     * @throws Exception
     */
    private function checkTeamLineup() {
        $societyId = M('User_Society')->getPlayerSocietyId();
        if(empty($societyId)) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //联盟不存在或者已经解散
        $society = Redis('Society')->getSocietyInfo($societyId, ['state', 'num']);
        if(empty($society['state'])) {
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        $this->genPeriod();
        if (!$this->period) {
            E(Constant_Status::SOCIETY_GVG_NOT_PERIOD);
        }

        $playerSocietyGvgPeriodInfo = $this->redis->getPlayerSocietyGvgPeriodInfo($this->bigServerId, $this->uid, $this->teamPeriod, ['team_id']);
        if (!$playerSocietyGvgPeriodInfo['team_id']) {
            E(Constant_Status::SOCIETY_GVG_NOT_TEAM);
        }

        $teamInfo = $this->redis->getGvgTeamInfo($playerSocietyGvgPeriodInfo['team_id'], ['leader_player_id']);
        if ($teamInfo['leader_player_id'] != $this->uid) {
            E(Constant_Status::SOCIETY_GVG_NOT_TEAM_LEADER);
        }

        return [$societyId, $playerSocietyGvgPeriodInfo['team_id']];
    }

    /**
     * @param $societyId
     * @param $teamId
     * @param $playerLists
     * @param $nowTime
     * @throws Exception
     */
    private function joinTeamMember($societyId, $teamId, $playerLists, $nowTime) {
        $lockKey = tt_create_rkey(['LOCK:SOCIETY_GVE_JOIN_TEAM', $teamId]);
        if (!$this->redis->addCrossLock($lockKey)) {
            E(Constant_Status::SOCIETY_GVG_TEAM_LOCKED);
        }

        $playerList = [];
        $ability = $maxAbility = 0;
        foreach ($playerLists as $playerId => $list) {
            list($lineupId, $no) = $list;
            $playerList[$playerId] = $no;
            $lineupInfo = Redis('Lineup')->getLineupInfo($lineupId, ['max_ability', 'ability']);
            $ability += $lineupInfo['ability'];
            $maxAbility += $lineupInfo['max_ability'];
        }

        $this->addTeamMember($societyId, $teamId, $playerList, $nowTime);
        $this->redis->incrByGvgTeamInfo($teamId, [
            'ability' => $ability,
            'max_ability' => $maxAbility,
            'member_num' => count($playerList),
        ]);
        $this->redis->zIncrBySocietyGvgTeam($this->teamPeriod, $societyId, $teamId, count($playerList), $this->expire);
    }

    /**
     * 添加小组成员
     * @param $societyId
     * @param $teamId
     * @param $playerList
     * @param $nowTime
     */
    private function addTeamMember($societyId, $teamId, $playerList, $nowTime) {
        $noList = $this->redis->getTeamPlayerList($teamId, true);
        $posList = [];
        if ($noList) {
            $oldList = [];
            foreach ($noList as $pid => $rank) {
                $rank = (int)$rank;
                $oldList[$rank] = $pid;
            }
            for ($pos = 1; $pos <= count($oldList) + count($playerList); $pos++) {
                if (!isset($oldList[$pos])) {
                    $posList[] = $pos;
                }
            }
        }

        foreach ($playerList as $playerId => $no) {
            if ($posList) {
                $no = array_shift($posList);
            }
            $applyTeamIds = $this->redis->getPlayerApplyTeamList($this->teamPeriod, $playerId);
            foreach ($applyTeamIds as $applyTeamId) {
                $this->redis->remTeamApplyPlayer($applyTeamId, $playerId);
                $this->redis->remPlayerApplyTeamList($this->teamPeriod, $playerId, $applyTeamId);
            }
            $this->redis->setGvgTeamMember($teamId, $this->bigServerId, $playerId, [
                'no' => $no,
                'morale' => 0,
                'create_time' => $nowTime,
                'state' => 1,
            ], $this->expire);
            $this->redis->addTeamPlayer($teamId, $playerId, $no, $this->expire);
            $this->redis->setPlayerSocietyGvgPeriodInfo($this->bigServerId, $playerId, $this->teamPeriod, [
                'society_id' => $societyId,
                'team_id' => $teamId,
            ], $this->expire);
        }
        $playerIds = array_keys($playerList);
        $showPlayers = M('User_Season')->showPlayerInfoList($playerIds, Model_User_Lineup::LINEUP_TYPE_SOCIETY_BOSS, Model_User_Lineup::LINEUP_SUBTYPE_COMMON, array('society' => 1));
        foreach ($showPlayers as $k => $showPlayer) {
            $this->redis->setPlayerInfo($this->bigServerId, $playerIds[$k], $showPlayer, $this->expire);
        }
    }

    /**
     * 组队期间批次号
     */
    private function genPeriod() {
        if ($this->firstPeriod) {
            $period = tt_monday_date_format();
            //首次
            if ($period < $this->firstPeriod) {
                $this->period = $this->firstPeriod;
                $this->teamPeriod = $this->firstPeriod;
            } else {
                $addWeek = 0;
                $week = date('N');
                if ($week == 7) {
                    $addWeek = 1;
                }
                $period = tt_monday_date_format($addWeek);

                $firstPeriodTime = strtotime($this->firstPeriod);
                $periodTime = strtotime($period);
                $days = intval(($periodTime - $firstPeriodTime)/86400);

                if ($days % 14 == 0){
                    $this->period = $period;
                    $this->teamPeriod = $period;
                    if ($week >= 2 && $week <= 6) {
                        $this->isMathing = true;
                    }
                } else {
                    //上一个批次
                    $this->period = date('Ymd', strtotime($period) - 7 * 86400);
                    //下一个批次
                    $this->teamPeriod = $this->nextPeriod = date('Ymd', strtotime($period) + 7 * 86400);
                }
            }
        }
    }

    /**
     * 组队时间检查
     */
    private function checkTeamTime() {
        if ($this->period == $this->firstPeriod) {
            //第一次特别处理下 上线一直到下周二都可以组队
            if ($this->period > tt_monday_date_format()) {
                return true;
            }
        }
        //比赛期间，不允许组队
        if ($this->isMathing) {
            E(Constant_Status::SOCIETY_GVG_NOT_TEAM_TIME);
        }
        return true;
    }

    /**
     * 获取批次
     * @param $period
     * @return false|void
     */
    private function getPeriodIndex($period) {
        $periodIndex = 0;
        $templateList = $this->getTemplateList($period);
        if(!empty($templateList)){
            foreach ($templateList as $template){
                $templateServerList = json_decode($template['server_list'] , true);
                if(empty($templateServerList)){
                    continue;
                }
                if(in_array($this->bigServerId, $templateServerList)) {
                    $periodIndex = $template['period_index'];
                    break;
                }
            }
        }
        return $periodIndex;
    }

    /**
     * @desc 获取模版列表
     * @param $period
     * @return array
     */
    public function getTemplateList($period){
        $time = strtotime($period);
        $res = [];
        //生成模板
        $templateList = Static_CrossData::getSocietyGvgTemplateList();
        if(empty($templateList)){
            return $res;
        }

        //默认模版
        $defaultList = [];
        //指定时间范围模版
        $appointList = [];
        foreach ($templateList as $row){
            if (!empty($row['is_default'])){
                $defaultList[] = $row;
            }else{
                if (!empty($row['start_time']) && $row['start_time'] <= $time && ($row['end_time'] >= $time || empty($row['end_time']))){
                    $appointList[] = $row;
                }
            }
        }

        return !empty($appointList) ? $appointList : $defaultList;
    }

    /**
     * 获取公会榜排名
     * @return array[]
     * @throws Exception
     */
    public function getSocietyGvgRankList() {
        $societyId = M('User_Society')->getPlayerSocietyId();
        if(empty($societyId)) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //联盟不存在或者已经解散
        $society = Redis('Society')->getSocietyInfo($societyId, ['state']);
        if(empty($society['state'])) {
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        $this->genPeriod();
        if (!$this->period) {
            E(Constant_Status::SOCIETY_GVG_NOT_PERIOD);
        }

        //获取批次
        $periodIndex = $this->getPeriodIndex($this->period);
        if(empty($periodIndex)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $rankList = $this->redis->getTemplateSocietyGvgRank($this->period, $periodIndex);
        $myRank = array();
        //有序集合排名
        $list = $this->redis->getTemplateSocietyGvgRankList($this->period, $periodIndex);
        $rank = $list[$this->bigServerId.':'.$societyId] ?? 0;
        $periodSocietyInfo = $this->redis->getPeriodSocietyInfo($this->period, $this->bigServerId, $societyId, ['score', 'honor']);
        $myRank['society_info'] = M('User_Society')->getSocietyInfo($societyId);
        $myRank['honor'] = (int)$periodSocietyInfo['honor'];
        $myRank['score'] = (int)$periodSocietyInfo['score'];
        $myRank['rank'] = $rank;
        //截取前50名
        $rankList = array_slice($rankList, 0, self::SHOW_RANK_MAX_NUM);
        return [
            'list' => $rankList,
            'my_rank' => $myRank,
            'max_rank_num' => self::RANK_MAX_NUM,
            'show_max_rank_num' => self::SHOW_RANK_MAX_NUM,
        ];
    }

    /**
     * 获取公会战小队榜排名
     * @return array[]
     * @throws Exception
     */
    public function getSocietyGvgTeamRankList() {
        $societyId = M('User_Society')->getPlayerSocietyId();
        if(empty($societyId)) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //联盟不存在或者已经解散
        $society = Redis('Society')->getSocietyInfo($societyId, ['state']);
        if(empty($society['state'])) {
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        $this->genPeriod();
        if (!$this->period) {
            E(Constant_Status::SOCIETY_GVG_NOT_PERIOD);
        }

        //获取批次
        $periodIndex = $this->getPeriodIndex($this->period);
        if(empty($periodIndex)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $rankList = $this->redis->getTemplateSocietyGvgTeamRank($this->period, $periodIndex);
        $playerSocietyGvgPeriodInfo = $this->redis->getPlayerSocietyGvgPeriodInfo($this->bigServerId, $this->uid, $this->period, array('team_id'));
        //有序集合排名
        $list = $this->redis->getTemplateSocietyGvgTeamRankList($this->period, $periodIndex);
        $rank = $isJoin = 0;
        if(!empty($playerSocietyGvgPeriodInfo['team_id'])) {
            $isJoin = 1;
            $rank = $list[$playerSocietyGvgPeriodInfo['team_id']] ?? 0;
        }
        $myRank = array();
        $myRank['honor'] = $myRank['score'] = 0;
        $myRank['player_info'] = [];
        if(!empty($playerSocietyGvgPeriodInfo['team_id'])) {
            $myRank = $this->redis->getGvgTeamInfo($playerSocietyGvgPeriodInfo['team_id'], array('big_server_id', 'society_id', 'leader_player_id', 'member_num', 'ability', 'morale', 'honor', 'score'));
            $myRank['honor'] = (int)$myRank['honor'];
            $myRank['score'] = (int)$myRank['score'];
            //队长信息
            $myRank['player_info'] = $this->redis->getPlayerInfo($this->bigServerId, $myRank['leader_player_id']);
        }
        $myRank['is_join'] = $isJoin;
        $myRank['rank'] = $rank;

        //截取前100名
        $rankList = array_slice($rankList, 0, self::SHOW_RANK_TEAM_MAX_NUM);
        return [
            'list' => $rankList,
            'my_rank' => $myRank,
            'max_num' => self::MAX_TEAM_MEMBER_NUM,
            'max_rank_num' => self::RANK_TEAM_MAX_NUM,
            'show_max_rank_num' => self::SHOW_RANK_TEAM_MAX_NUM,
        ];
    }

    /**
     * 发送公会战公会榜排行奖励 没有上榜限制（刘智慧）
     * @return bool
     * @throws Exception
     */
    public function cronSendSocietyGvgRankReward() {
        //时间验证
        $week = (int)date('N');
        //周日
        if($week != 7){
            return false;
        }
        $period = tt_monday_date_format();
        //获取批次
        $periodIndex = $this->getPeriodIndex($period);
        if(empty($periodIndex)) {
            return false;
        }

        $rankList = $this->redis->getTemplateSocietyGvgRankList($period, $periodIndex);
        if(empty($rankList)) {
            return false;
        }

        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_SOCIETY_GVG, self::RANK_SUB_TYPE);
        if(empty($staticRankRewardList)) {
            return false;
        }

        //list($rankRewardList, $messageList, $scoreLimits, $baseMessageId) = M('User_Rank')->getRankRewardList($staticRankRewardList);

        //联盟经验
        $rankExtraList = [];
        foreach ($staticRankRewardList as $rankReward) {
            if($rankReward['min_rank'] > 0) {
                for($i = $rankReward['min_rank']; $i <= $rankReward['max_rank']; $i++) {
                    $rankExtraList[$i] = $rankReward['extra'];
                }
            }
        }

        $lockKey = tt_create_rkey(['LOCK_SOCIETY_GVG_RANK_REWARD', $period, $periodIndex, $this->bigServerId, self::RANK_SUB_TYPE]);
        $lockResult = $this->addLock($lockKey, 86400 * 2, false);
        if(!$lockResult) {
            return false;
        }

        foreach ($rankList as $societyGvgStr => $rank) {

            list($bigServerId, $societyId) = explode(':', $societyGvgStr);
            //玩家已有的值
            if($bigServerId != $this->bigServerId) {
                continue;
            }

            /*if(empty($rankRewardList[$rank])) {
                continue;
            }*/

            //--.增加联盟经验
            if (!empty($rankExtraList[$rank])){
                $totalAddSocietyExp = $rankExtraList[$rank];
                //设置联盟信息(增加经验)
                Redis('Society')->setSocietyInfo($societyId, array('exp' => $totalAddSocietyExp));
                //--添加日志
                M('User_Society')->addSocietyLogList($societyId, Model_User_Society::LOG_TYPE_SOCIETY_GVG_RANK, array('exp' => $totalAddSocietyExp));
                //--.联盟等级队列更新
                M('User_Society')->triggerUpdateSocietyLevel($societyId);
                Redis()->commitMulti();
            }

            //获取联盟下小队列表
            /*$teamList = $this->redis->getSocietyGvgTeamList($period, $societyId);
            if(empty($teamList)) {
                continue;
            }

            $rankMessageId = $rankRewardList[$rank];
            foreach ($teamList as $teamId) {
                $playerIds = $this->redis->getTeamPlayerList($teamId);
                if(empty($playerIds)) {
                    continue;
                }
                foreach ($playerIds as $playerId) {
                    $messageIds = [$rankMessageId];
                    if ($baseMessageId) {
                        $messageIds[] = $baseMessageId;
                    }
                    M('User_Message')->setPlayerId($playerId);
                    foreach ($messageIds as $messageId) {
                        $message = $messageList[$messageId];
                        //发送邮件
                        M('User_Message')->createPlayerMessage($message);
                        Redis()->commitMulti();
                    }
                }
            }*/
        }
        return true;
    }

    /**
     * 公会战小队榜单发奖
     * @return bool
     * @throws Exception
     */
    public function cronSendSocietyGvgTeamRankReward() {
        //时间验证
        $week = (int)date('N');
        //周天
        if($week != 7){
            return false;
        }
        $period = tt_monday_date_format();

        //获取批次
        $periodIndex = $this->getPeriodIndex($period);
        if(empty($periodIndex)) {
            return false;
        }

        $rankList = $this->redis->getTemplateSocietyGvgTeamRankList($period, $periodIndex);
        if(empty($rankList)) {
            return false;
        }

        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_SOCIETY_GVG, self::RANK_SUB_TYPE_TEAM);
        if(empty($staticRankRewardList)) {
            return false;
        }

        list($rankRewardList, $messageList, $scoreLimits, $baseMessageId) = M('User_Rank')->getRankRewardList($staticRankRewardList);

        $lockKey = tt_create_rkey(['LOCK_SOCIETY_GVG_TEAM_RANK_REWARD', $period, $periodIndex, $this->bigServerId, self::RANK_SUB_TYPE]);
        $lockResult = $this->addLock($lockKey, 86400 * 2, false);
        if(!$lockResult) {
            return false;
        }

        foreach ($rankList as $teamId => $rank) {
            $teamInfo = $this->redis->getGvgTeamInfo($teamId, array('big_server_id'));
            //玩家所在大区
            if($teamInfo['big_server_id'] != $this->bigServerId) {
                continue;
            }

            if(empty($rankRewardList[$rank])) {
                continue;
            }

            $rankMessageId = $rankRewardList[$rank];
            $playerIds = $this->redis->getTeamPlayerList($teamId);
            if(empty($playerIds)) {
                continue;
            }
            foreach ($playerIds as $playerId) {
                $messageIds = [$rankMessageId];
                if ($baseMessageId) {
                    $messageIds[] = $baseMessageId;
                }
                M('User_Message')->setPlayerId($playerId);
                foreach ($messageIds as $messageId) {
                    $message = $messageList[$messageId];
                    //发送邮件
                    M('User_Message')->createPlayerMessage($message);
                    Redis()->commitMulti();
                }
            }
        }
        return true;
    }

    /**
     * 解散未参加公会战的小队(数据由跨服产生)
     * 5分钟执行1次
     * @return bool
     * @throws Exception
     */
    public function cronDismissTeam() {
        $hour = date('G');
        if (!$hour) {
            return false;
        }

        $this->genPeriod();
        if (!$this->period) {
            return false;
        }

        //非比赛期间或休赛期
        if (!$this->isMathing) {
            return false;
        }

        $lockKey = tt_create_rkey(['LOCK:DISMISS_TEAM_CRON', $this->period, $this->bigServerId]);
        if (!$this->redis->addCrossLock($lockKey, $this->expire, false)) {
            return false;
        }

        $periodIndex = $this->getPeriodIndex($this->period);
        $staticMessage = Static_Data::getMessageById(self::DISMISS_TEAM_MESSAGE_ID);
        $teamIds = $this->redis->sMembersDismissTeamList($this->period, $this->bigServerId);
        $teamInfos = $this->redis->getGvgTeamInfos($teamIds, ['society_id']);
        foreach ($teamInfos as $k => $teamInfo) {
            $this->_dismissTeam($teamInfo['society_id'], $teamIds[$k], $staticMessage, $periodIndex);
            Redis()->commitMulti();
        }

        return true;
    }

    /**
     * @desc 获取赛程
     * @param $teamId
     * @param $leagueId
     * @return void|array
     */
    public function getSchedule($teamId, $leagueId){
        $this->genPeriod();
        $matchRes = array();
        $teamLeagueInfo = array();
        $teamLeagueCache = array();

        if (!empty($this->period)) {
            //默认获取玩家自己的小队赛程
            if (empty($teamId) && empty($leagueId)){
                $playerSocietyGvgPeriodInfo = $this->redis->getPlayerSocietyGvgPeriodInfo($this->bigServerId, $this->uid, $this->period, ['team_id']);
                if (!empty($playerSocietyGvgPeriodInfo['team_id'])) {
                    $teamId = $playerSocietyGvgPeriodInfo['team_id'];
                }
            }

            if (!empty($teamId)) {
                $teamLeagueInfo = $this->getTeamLeagueInfo($teamId);
                $teamLeagueCache[$teamId] = $teamLeagueInfo;
            }else{
                if (!empty($leagueId)){
                    $teamLeagueInfo['league_id'] = $leagueId;
                }
            }

            if (!empty($teamLeagueInfo['league_id'])){
                $leagueInfo = $this->redis->getSocietyGvgLeagueInfo($teamLeagueInfo['league_id'], ['type', 'round']);
                $teamLeagueInfo['type'] = $leagueInfo['type'];

                $matchParentList = $this->redis->getSocietyGvgMatchParentList($teamLeagueInfo['league_id']);

                if (!empty($matchParentList)){
                    $matchList = $this->redis->getCenterMatchList($matchParentList, ['status', 'host_team_id', 'guest_team_id', 'host_id', 'guest_id', 'round', 'start_time', 'host_score', 'guest_score', 'matches', 'host_morale_level', 'guest_morale_level']);
                    if (!empty($matchList)){
                        foreach ($matchList as $key => $match){
                            //指定小队，则只看指定小队的赛程
                            if (empty($leagueId) && !in_array($teamId, array($match['host_team_id'], $match['guest_team_id']))){
                                continue;
                            }
                            $match['parent_match_id'] = $matchParentList[$key];

                            foreach (array('host', 'guest') as $position){
                                $match[$position.'_morale_total_ability'] = 0;
                                $match[$position.'_player_info'] = array();
                                if (!empty($match[$position.'_team_id'])){
                                    if (empty($teamLeagueCache[$match[$position.'_team_id']])){
                                        $teamLeagueCache[$match[$position.'_team_id']] = $this->getTeamLeagueInfo($match[$position.'_team_id']);
                                    }

                                    $match[$position.'_player_info'] = $teamLeagueCache[$match[$position.'_team_id']];
                                    //士气
                                    //比赛未开始
                                    $teamInfo = $this->redis->getGvgTeamInfo($match[$position.'_team_id'], ['morale_level', 'member_num']);
                                    $teamInfo['morale_level'] = !empty($teamInfo['morale_level']) ? $teamInfo['morale_level'] : 0;
                                    if ($match['status'] == Model_User_Season::MATCH_STATUS_1){
                                        if (!empty($teamInfo['morale_level'])){
                                            $staticMoraleLevelInfo = Static_Data::getSocietyGvgMoraleLevelInfo($teamInfo['morale_level']);
                                            $match[$position.'_morale_total_ability'] = !empty($staticMoraleLevelInfo['ability']) ? $staticMoraleLevelInfo['ability']*$teamInfo['member_num'] : 0;
                                        }
                                    }else{
                                        $matchIds = json_decode($match['matches'], true);
                                        $match[$position.'_morale_total_ability'] = $this->_getParentMatchTotalMoraleAbility($position, $teamInfo['morale_level'], $matchIds);
                                    }
                                }
                            }
                            $matchRes[] = $match;
                        }
                    }
                }
            }
        }

        return array('match_list' => $matchRes, 'team_league_info' => $teamLeagueInfo);
    }

    /**
     * @desc 获取一开始比赛的战力
     * @param $position
     * @param $baseLevel
     * @param $matchIds
     * @return int|mixed
     * @throws Exception
     */
    private function _getParentMatchTotalMoraleAbility($position, $baseLevel, $matchIds){
        $totalAbility = 0;

        $matchList = $this->redis->getCenterMatchList($matchIds, ['host_player_id', 'guest_player_id', 'host_morale_level', 'guest_morale_level', 'status']);
        if (!empty($matchList)){
            foreach ($matchList as $key => $match){
                if (empty($match[$position.'_player_id'])){
                    continue;
                }

                $moraleLevel = !empty($match[$position.'_morale_level']) ? $match[$position.'_morale_level'] : $baseLevel;
                if (!empty($moraleLevel)){
                    $staticMoraleLevelInfo = Static_Data::getSocietyGvgMoraleLevelInfo($moraleLevel);
                    if (!empty($staticMoraleLevelInfo['ability'])){
                        $totalAbility += $staticMoraleLevelInfo['ability'];
                    }
                }
            }
        }

        return $totalAbility;
    }

    /**
     * @desc 获取父比赛信息
     * @param $parentMatchId
     * @return void|array
     * @throws Exception
     */
    public function getParentMatchInfo($parentMatchId){
        $matchList = array();

        $parentMatchInfo = $this->redis->getCenterMatchInfo($parentMatchId);

        //进行中、已完赛才可查看
        if (!in_array($parentMatchInfo['status'], [Model_User_Season::MATCH_STATUS_2,Model_User_Season::MATCH_STATUS_3])){
            E(Constant_Status::PARAM_ERROR);
        }

        $this->genPeriod();
        //批次号验证
        if (empty($parentMatchInfo['period']) || $parentMatchInfo['period'] != $this->period) {
            E(Constant_Status::PARAM_ERROR);
        }

        //比赛类型验证
        if (empty($parentMatchInfo['type']) || $parentMatchInfo['type'] != Model_User_Fight::FIGHT_TYPE_SOCIETY_GVG) {
            E(Constant_Status::PARAM_ERROR);
        }

        foreach (array('host', 'guest') as $position){
            $parentMatchInfo[$position.'_player_info'] = array();
            $parentMatchInfo[$position.'_morale_level_new'] = 0;
            if (!empty($parentMatchInfo[$position.'_team_id'])){
                $parentMatchInfo[$position.'_player_info'] = $this->getTeamLeagueInfo($parentMatchInfo[$position.'_team_id']);
                $teamRow = $this->redis->getGvgTeamInfo($parentMatchInfo[$position.'_team_id'], ['morale_level']);
                $parentMatchInfo[$position.'_morale_level_new'] = !empty($teamRow['morale_level']) ? $teamRow['morale_level'] : 0;
            }
            $parentMatchInfo[$position.'_morale_level'] = !empty($parentMatchInfo[$position.'_morale_level']) ? $parentMatchInfo[$position.'_morale_level'] : 0;

            $parentMatchInfo[$position.'_morale_total_ability'] = 0;
        }

        $matchIds = json_decode($parentMatchInfo['matches'], true);
        if (!empty($matchIds)){
            $matchList = $this->redis->getCenterMatchList($matchIds, ['status', 'host_team_id', 'guest_team_id', 'host_id', 'guest_id', 'round', 'start_time', 'host_player_id', 'guest_player_id', 'host_score', 'guest_score', 'report_id', 'host_ability', 'guest_ability', 'host_morale_level', 'guest_morale_level']);

            if (!empty($matchList)){
                foreach ($matchList as $key => &$match){
                    $match['match_id'] = $matchIds[$key];

                    foreach (array('host', 'guest') as $position){
                        $match[$position.'_morale_ability'] = 0;
                        $match[$position.'_player_info'] = array();
                        if (!empty($match[$position.'_player_id'])){
                            $match[$position.'_player_info'] = $this->redis->getPlayerInfo($parentMatchInfo[$position.'_big_server_id'], $match[$position.'_player_id']);
                            if (!empty($match[$position.'_ability'])){
                                $match[$position.'_player_info']['ability'] = $match[$position.'_ability'];
                            }

                            //个人士气
                            //未开赛则获取最新士气等级
                            if ($match['status'] == Model_User_Season::MATCH_STATUS_1){
                                $moraleLevel = $parentMatchInfo[$position.'_morale_level_new'];
                            }else{
                                $moraleLevel = !empty($match[$position.'_morale_level']) ? $match[$position.'_morale_level'] : $parentMatchInfo[$position.'_morale_level'];
                            }
                            if (!empty($moraleLevel)){
                                $staticMoraleLevelInfo = Static_Data::getSocietyGvgMoraleLevelInfo($moraleLevel);
                                if (!empty($staticMoraleLevelInfo['ability'])){
                                    $parentMatchInfo[$position.'_morale_total_ability'] += $staticMoraleLevelInfo['ability'];
                                    $match[$position.'_morale_ability'] = $staticMoraleLevelInfo['ability'];
                                }
                            }
                        }
                    }
                }
            }
        }

        $parentMatchData = array(
            'league_id'                  => $parentMatchInfo['league_id'],
            'host_score'                 => $parentMatchInfo['host_score'],
            'guest_score'                => $parentMatchInfo['guest_score'],
            'status'                     => $parentMatchInfo['status'],
            'start_time'                 => $parentMatchInfo['start_time'],
            'host_player_info'           => $parentMatchInfo['host_player_info'],
            'guest_player_info'          => $parentMatchInfo['guest_player_info'],
            'subtype'                    => $parentMatchInfo['subtype'],
            'host_team_id'               => $parentMatchInfo['host_team_id'],
            'guest_team_id'              => $parentMatchInfo['guest_team_id'],
            'host_morale_total_ability'  => $parentMatchInfo['host_morale_total_ability'],
            'guest_morale_total_ability' => $parentMatchInfo['guest_morale_total_ability'],
        );
        return array('parent_match_info' => $parentMatchData, 'match_list' => $matchList);
    }

    public function getLeagueRank($leagueId){
        $this->genPeriod();

        if (!empty($this->period)) {
            if (empty($leagueId)){
                $playerSocietyGvgPeriodInfo = $this->redis->getPlayerSocietyGvgPeriodInfo($this->bigServerId, $this->uid, $this->period, ['team_id']);
                if (!empty($playerSocietyGvgPeriodInfo['team_id'])) {
                    $teamId = $playerSocietyGvgPeriodInfo['team_id'];
                }
            }

            if (!empty($teamId)) {
                $teamInfo = $this->redis->getGvgTeamInfo($teamId, ['league_id']);
                $leagueId = !empty($teamInfo['league_id']) ? $teamInfo['league_id'] : 0;
            }
        }

        $leagueInfo = array();
        if (!empty($leagueId)){
            $leagueInfo = $this->redis->getSocietyGvgLeagueInfo($leagueId);
        }

        //批次号验证
        if (empty($leagueInfo['period']) || $leagueInfo['period'] != $this->period) {
            E(Constant_Status::PARAM_ERROR);
        }
        $list = array();

        $leagueTeamRank = $this->redis->getSocietyGvgLeagueTeamRank($leagueId);

        foreach ($leagueTeamRank as $leagueTeamId => $rank){
            $list[] = $this->getLeagueTeamMemberInfo($leagueTeamId);
        }

        return $list;
    }

    /**
     * @desc 获取赛区列表
     * @param $type
     * @return array|null
     * @throws Exception
     */
    public function getLeagueList($type){
        $this->genPeriod();

        //获取批次
        $periodIndex = $this->getPeriodIndex($this->period);
        if(empty($periodIndex)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $leagueList = $this->redis->getSocietyGvgLeagueTemplateList($this->period, $periodIndex, $type);
        return $leagueList;
    }


    /**
     * @desc 获取联盟荣誉列表(根据类型)
     * @param $type
     * @param $offset
     * @return array
     * @throws Exception
     */
    public function getSocietyHonorTypeList($type, $offset){
        $societyId = M('User_Society')->getPlayerSocietyId();
        if(empty($societyId)) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //联盟不存在或者已经解散
        $society = Redis('Society')->getSocietyInfo($societyId, ['state']);
        if(empty($society['state'])) {
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }
        $limit = 10;
        //获取荣誉详细数据(包含从mysql读取缓存到redis)
        $list = $this->_getSocietyHonorDetail($societyId, $type);

        $isLastPage = isset($list[$offset + $limit]) ? 0 : 1;
        if ($list) {
            $list = array_slice($list, $offset, $limit);
        }

        return array(
            'list'         => $list,
            'offset'       => $offset + $limit,
            'is_last_page' => $isLastPage,
            'team_max_num' => self::MAX_TEAM_MEMBER_NUM,
        );
    }

    /**
     * @desc 获取荣誉详细数据(包含从mysql读取缓存到redis)
     * @param $societyId
     * @param $type
     * @return array
     * @throws Exception
     */
    private function _getSocietyHonorDetail($societyId, $type){
        list($list, $ok) = $this->redis->getSocietyGvgHonorList($societyId, $type);
        if (!$ok) {
            if ($this->addLock(tt_create_rkey(['LOCK:SOCIETY_HONOR_LIST', $societyId, $type]))) {
                $list = Dao('Game_SocietyGvgHonor')->query("society_id = ? and type = ?", [$societyId, $type], 'extra,ability,team_id,num,create_time', 'id desc');
                foreach ($list as &$row){
                    if (!empty($row['extra'])){
                        $row['extra'] = json_decode($row['extra'], true);
                    }
                }
                $this->redis->setSocietyGvgHonorList($societyId, $type, $list, 1800);
            }
        }

        return $list;
    }

    /**
     * 玩家公会战成就奖励
     * @return array
     * @throws Exception
     */
    public function getPointsRewardList($type, $matchType)
    {
        if(!in_array($type, array(self::PERSONAL_POINTS_TYPE, self::TEAM_POINTS_TYPE))) {
            E(Constant_Status::PARAM_ERROR);
        }

        $this->genPeriod();
        //获取批次
        $periodIndex = $this->getPeriodIndex($this->period);

        $list = array();
        $pointsRewardList = Static_Data::getSocietyGvgPointsRewardList();
        if(empty($pointsRewardList[$type][$matchType])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $rewardList = $pointsRewardList[$type][$matchType];
        $playerPoints = $this->redis->getPointsRewardInfos($this->period, $this->uid, $rewardList, ['reward_time']);

        //获取玩家小队信息
        $playerGvgTeamInfo = $this->redis->getPlayerSocietyGvgPeriodInfo($this->bigServerId, $this->uid, $this->period, array('team_id'));
        if(!empty($playerGvgTeamInfo['team_id'])) {
            $teamInfo = $this->redis->getGvgTeamInfo($playerGvgTeamInfo['team_id'], ['league_team_id', 'knockout_league_team_id', 'leader_player_id', 'big_server_id']);
        }


        $rank = $win = $memberWin = $leagueStatus = 0;
        if($type == self::PERSONAL_POINTS_TYPE) {
            //个人
            $playerMatchInfo = $this->redis->getPlayerSocietyGvgMatchScore($this->period, $this->bigServerId, $this->uid, $matchType, array('win'));
            $win = (int)$playerMatchInfo['win'];
        } else {
            //小队
            //小组
            if($matchType == self::LEAGUE_TYPE_1) {
                if(!empty($teamInfo['league_team_id'])) {
                    $leagueTeamInfo = $this->redis->getGvgLeagueTeamInfo($teamInfo['league_team_id'], array('rank', 'win', 'member_win'));
                    $rank = $leagueTeamInfo['rank'] ?: 0;
                }
            } else {
                //淘汰赛
                if(!empty($teamInfo['knockout_league_team_id'])) {
                    $leagueTeamInfo = $this->redis->getGvgLeagueTeamInfo($teamInfo['knockout_league_team_id'], array('league_id', 'out_round', 'win', 'member_win'));
                    $leagueInfo = $this->redis->getSocietyGvgLeagueInfo($leagueTeamInfo['league_id'], ['type']);
                    if ($leagueInfo['type'] == $matchType) {
                        $rank = $leagueTeamInfo['out_round'] ?: 0;
                    } else {
                        $leagueTeamInfo = [];
                        $periodIndex = 0;
                    }
                }
            }
            //获胜次数（大分）
            $win = $leagueTeamInfo['win'] ?? 0;
            //获胜场次（小分）
            $memberWin = $leagueTeamInfo['member_win'] ?? 0;

            $leagueId = $leagueTeamInfo['league_id'] ?? 0;
            //<0代表联盟比赛结束 可以领取名次奖励
            if(!empty($periodIndex)) {
                $leagueStatus = $this->redis->getSocietyGvgLeagueStatus($this->period, $periodIndex, $leagueId);
            }
        }

        foreach ($rewardList as $index => $pointsId) {
            $pointsInfo = Static_Data::getSocietyGvgPointsRewardInfo($pointsId);
            $rewardDetail = Static_Data::getRewardDetailInfo($pointsInfo['reward_detail_id']);
            //领取状态 0未达成 1可领取 2已领取
            $state = 0;
            if (!empty($playerPoints[$index]['reward_time'])) {
                $state = 2;
            } else {
                if($type == self::PERSONAL_POINTS_TYPE) {
                    if($pointsInfo['reward_type'] != self::WIN_POINTS_TYPE) {
                        continue;
                    }
                    //个人
                    if ($win >= $pointsInfo['num']) {
                        $state = 1;
                    }
                } else {
                    //小队
                    switch ($pointsInfo['reward_type']) {
                        case self::WIN_POINTS_TYPE:
                            if ($win >= $pointsInfo['num']) {
                                $state = 1;
                            }
                            break;
                        case self::WIN_MEMBER_POINTS_TYPE:
                            if ($memberWin >= $pointsInfo['num']) {
                                $state = 1;
                            }
                            break;
                        case self::RANK_POINTS_TYPE:
                            if($matchType == self::LEAGUE_TYPE_1) {
                                if(!empty($teamInfo['knockout_league_team_id']) && $rank == $pointsInfo['num']) {
                                    $state = 1;
                                }
                            } else {
                                if ($leagueStatus < 0 && $rank == $pointsInfo['num']) {
                                    $state = 1;
                                }
                            }
                            break;
                    }
                }
            }
            $list[] = array(
                'id' => $pointsId,
                'num' => $pointsInfo['num'],
                'type' => $pointsInfo['type'],
                'reward_type' => $pointsInfo['reward_type'],
                'title' => $pointsInfo['title'],
                'reward_list' => tt_get_view_rewards($rewardDetail['awards']),
                'state' => $state
            );
        }

        return array(
            'score' => $win,
            'list' => $list,
            'win' => $win,
            'member_win' => $memberWin,
            'rank' => $rank,
        );
    }

    /**
     * 领取胜场奖励
     *
     * @param $id
     * @return array
     * @throws Exception
     */
    public function receivePointsReward($id)
    {
        $this->addLock();
        $this->genPeriod();
        //获取批次
        $periodIndex = $this->getPeriodIndex($this->period);
        if(empty($periodIndex)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $playerPoint = $this->redis->getPointsRewardInfo($this->period,$this->uid, $id, ['reward_time']);
        if (!empty($playerPoint['reward_time'])) {
            E(Constant_Status::PEV_MATCH_POINTS_REWARDED);
        }

        $staticPointReward = Static_Data::getSocietyGvgPointsRewardInfo($id);
        if (empty($staticPointReward)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $playerGvgTeamInfo = $this->redis->getPlayerSocietyGvgPeriodInfo($this->bigServerId, $this->uid, $this->period, array('team_id'));
        if(empty($playerGvgTeamInfo['team_id'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        //获取玩家小队信息
        $teamInfo = $this->redis->getGvgTeamInfo($playerGvgTeamInfo['team_id'], ['league_team_id', 'knockout_league_team_id', 'leader_player_id', 'big_server_id']);
        if(empty($teamInfo['league_team_id'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        if($staticPointReward['type'] == self::PERSONAL_POINTS_TYPE) {
            //个人
            $playerMatchInfo = $this->redis->getPlayerSocietyGvgMatchScore($this->period, $this->bigServerId, $this->uid, $staticPointReward['match_type'], array('win'));
            $win = (int)$playerMatchInfo['win'];
            if (empty($win) || $win < $staticPointReward['num']) {
                E(Constant_Status::PARAM_ERROR);
            }
        } else {

            $leagueTeamInfo = array();
            //小组
            if($staticPointReward['match_type'] == self::LEAGUE_TYPE_1) {
                $leagueTeamInfo = $this->redis->getGvgLeagueTeamInfo($teamInfo['league_team_id'], array('league_id', 'rank', 'out_round', 'win', 'member_win'));
                $rank = $leagueTeamInfo['rank'] ?: 0;
            } else {
                //淘汰赛
                $rank = 0;
                if(!empty($teamInfo['knockout_league_team_id'])) {
                    $leagueTeamInfo = $this->redis->getGvgLeagueTeamInfo($teamInfo['knockout_league_team_id'], array('league_id', 'rank', 'out_round', 'win', 'member_win'));
                    $leagueInfo = $this->redis->getSocietyGvgLeagueInfo($leagueTeamInfo['league_id'], array('type'));
                    if ($leagueInfo['type'] != $staticPointReward['match_type']) {
                        E(Constant_Status::PARAM_ERROR);
                    }
                    $rank = $leagueTeamInfo['out_round'] ?: 0;
                }
            }

            //获胜次数（大分）
            $win = $leagueTeamInfo['win'] ?? 0;
            //获胜场次（小分）
            $memberWin = $leagueTeamInfo['member_win'] ?? 0;
            $leagueId = $leagueTeamInfo['league_id'] ?? 0;
            //<0代表联盟比赛结束 可以领取名次奖励
            $leagueStatus = $this->redis->getSocietyGvgLeagueStatus($this->period, $periodIndex, $leagueId);
            //小队
            switch ($staticPointReward['reward_type']) {
                case self::WIN_POINTS_TYPE:
                    if ($win < $staticPointReward['num']) {
                        E(Constant_Status::PARAM_ERROR);
                    }
                    break;
                case self::WIN_MEMBER_POINTS_TYPE:
                    if ($memberWin < $staticPointReward['num']) {
                        E(Constant_Status::PARAM_ERROR);
                    }
                    break;
                case self::RANK_POINTS_TYPE:
                    if($staticPointReward['match_type'] == self::LEAGUE_TYPE_1) {
                        if(empty($teamInfo['knockout_league_team_id']) || $rank != $staticPointReward['num']) {
                            E(Constant_Status::PARAM_ERROR);
                        }
                    } else {
                        if ($rank != $staticPointReward['num'] || $leagueStatus >= 0) {
                            E(Constant_Status::PARAM_ERROR);
                        }
                    }
                    break;
            }
        }

        $staticRewardDetail = Static_Data::getRewardDetailInfo($staticPointReward['reward_detail_id']);
        $exchange = array();
        tt_reward_to_exchange($staticRewardDetail['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        $nowTime = tt_time();
        $this->redis->setPointsRewardInfo($this->period, $this->uid, $id, ['reward_time' => $nowTime], $this->playerExpireTime);

        //公会战红点
        M('User_Flag')->triggerFlag($this->uid, 'societyGvg');

        return array(
            'exchange' => $exchangeResult,
        );
    }

    /**
     * @desc 获取淘汰赛赛赛程
     * @param $teamId
     * @param $leagueId
     * @return void|array
     */
    public function getOutSchedule($teamId, $leagueId, $round){
        $this->genPeriod();
        $matchRes = array();
        $teamLeagueInfo = array();
        $teamLeagueCache = array();
        $currRound = 0;

        if (!empty($this->period)) {
            //默认获取玩家自己的小队赛程
            if (empty($teamId) && empty($leagueId)){
                $playerSocietyGvgPeriodInfo = $this->redis->getPlayerSocietyGvgPeriodInfo($this->bigServerId, $this->uid, $this->period, ['team_id']);
                if (!empty($playerSocietyGvgPeriodInfo['team_id'])) {
                    $teamId = $playerSocietyGvgPeriodInfo['team_id'];
                }
            }

            if (!empty($teamId)) {
                $teamLeagueInfo = $this->getTeamLeagueInfo($teamId, [], 1);
                $teamLeagueCache[$teamId] = $teamLeagueInfo;
            }else{
                if (!empty($leagueId)){
                    $teamLeagueInfo['league_id'] = $leagueId;
                }
            }

            if (!empty($teamLeagueInfo['league_id'])){
                if (!empty($teamLeagueInfo['league_id'])){
                    $leagueInfo = $this->redis->getSocietyGvgLeagueInfo($teamLeagueInfo['league_id'], ['type', 'round']);
                    $teamLeagueInfo['type'] = $leagueInfo['type'];
                    $teamLeagueInfo['round'] = (int)$leagueInfo['round'];
                    $currRound = $teamLeagueInfo['round'];
                    if (empty($round)){
                        $round = $currRound;
                    }
                }

                if (empty($round)){
                    $matchParentList = $this->redis->getSocietyGvgMatchParentList($teamLeagueInfo['league_id']);
                }else{//查看指定轮次的比赛
                    $matchParentList = $this->redis->getSocietyGvgMatchParentRoundList($teamLeagueInfo['league_id'], $round, $round);
                }

                if (!empty($matchParentList)){
                    $matchList = $this->redis->getCenterMatchList($matchParentList, ['status', 'host_team_id', 'guest_team_id', 'host_id', 'guest_id', 'round', 'start_time', 'host_score', 'guest_score', 'matches', 'host_morale_level', 'guest_morale_level']);
                    if (!empty($matchList)){
                        foreach ($matchList as $key => $match){
                            $match['parent_match_id'] = $matchParentList[$key];

                            foreach (array('host', 'guest') as $position){
                                $match[$position.'_morale_total_ability'] = 0;
                                $match[$position.'_player_info'] = array();
                                if (!empty($match[$position.'_team_id'])){
                                    if (empty($teamLeagueCache[$match[$position.'_team_id']])){
                                        $teamLeagueCache[$match[$position.'_team_id']] = $this->getTeamLeagueInfo($match[$position.'_team_id']);
                                    }

                                    $match[$position.'_player_info'] = $teamLeagueCache[$match[$position.'_team_id']];

                                    //士气
                                    //比赛未开始
                                    $teamInfo = $this->redis->getGvgTeamInfo($match[$position.'_team_id'], ['morale_level', 'member_num']);
                                    $teamInfo['morale_level'] = !empty($teamInfo['morale_level']) ? $teamInfo['morale_level'] : 0;
                                    if ($match['status'] == Model_User_Season::MATCH_STATUS_1){
                                        if (!empty($teamInfo['morale_level'])){
                                            $staticMoraleLevelInfo = Static_Data::getSocietyGvgMoraleLevelInfo($teamInfo['morale_level']);
                                            $match[$position.'_morale_total_ability'] = !empty($staticMoraleLevelInfo['ability']) ? $staticMoraleLevelInfo['ability']*$teamInfo['member_num'] : 0;
                                        }
                                    }else{
                                        $matchIds = json_decode($match['matches'], true);
                                        $match[$position.'_morale_total_ability'] = $this->_getParentMatchTotalMoraleAbility($position, $teamInfo['morale_level'], $matchIds);
                                    }
                                }
                            }
                            $matchRes[] = $match;
                        }
                    }
                }
            }
        }

        return array('match_list' => $matchRes, 'team_league_info' => $teamLeagueInfo, 'curr_round' => $currRound, 'round' => $round);
    }

    /**
     * 联盟公会宝藏列表
     * @return array[]
     * @throws Exception
     */
    public function getSocietyGvgWightReward() {
        $this->genPeriod();
        $societyGvgWightRewardList = Static_Data::getSocietyGvgWightRewardList();
        $list = array();
        if (!empty($societyGvgWightRewardList)) {
            foreach ($societyGvgWightRewardList as $type => $ids) {
                foreach ($ids as $id => $wight) {
                    $info = Static_Data::getSocietyGvgWightRewardInfo($id);
                    $rewardInfo = Static_Data::getRewardDetailInfo($info['reward_detail_id']);
                    $list[$type][] = array(
                        'id' => $info['id'],
                        'proportion' => $info['proportion'],
                        'reward_info' => tt_get_view_rewards($rewardInfo['awards']),
                    );
                }
            }
        }
        return array(
            'list' => $list,
        );
    }

    /**
     * 开启联盟战宝藏
     * @param $type
     * @param $num
     * @return array
     * @throws Exception
     */
    public function receiveSocietyGvgWightReward($type, $num) {
        $this->genPeriod();
        $list = Static_Data::getSocietyGvgWightRewardList();
        if(empty($list[$type])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $exchange = array();
        $weights = $list[$type];
        for($i = 1; $i <= $num; $i++) {
            $id = tt_random_by_weight($weights);
            if(empty($id)) {
                E(Constant_Status::CONFIG_ERROR);
            }
            $info = Static_Data::getSocietyGvgWightRewardInfo($id);
            if(empty($info)) {
                E(Constant_Status::CONFIG_ERROR);
            }
            $staticRewardDetail = Static_Data::getRewardDetailInfo($info['reward_detail_id']);
            tt_reward_to_exchange($staticRewardDetail['awards'], $exchange);
        }

        tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_SOCIETY_KEY, 0, $num]], $exchange);

        $exchangeResult = M('User_Player')->exchange($exchange);
        return array(
            'exchange' => $exchangeResult,
        );
    }

    /**
     * @desc 是否所有淘汰赛都结束
     * @param $period
     * @param $periodIndex
     * @return int 0:未结束 1:已结束
     */
    public function isAllOutOver($period, $periodIndex){
        $societyGvgPeriodInfo = $this->redis->getSocietyGvgPeriodInfo($period, $periodIndex, array('is_generate_out'));
        if(empty($societyGvgPeriodInfo['is_generate_out'])) {
            return 0;
        }

        $list = $this->redis->getSocietyGvgLeagueOutAllDeleteList($period, $periodIndex, 0 ,'+inf');

        return count($list) > 0 ? 0 : 1;
    }

    /**
     * @desc 公会战发奖(淘汰赛)
     * @param $period
     * @param $periodIndex
     * @param $leagueTeamId
     * @return true
     */
    public function sendSocietyGvgOutReward($period, $periodIndex, $leagueTeamId){
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $leagueTeamId, 'sendSocietyGvgOutReward', [
            'period' => $period,
            'period_index' => $periodIndex,
            'league_team_id' => $leagueTeamId,
        ]);
        return true;
    }

    public function queueSendSocietyGvgOutReward($period, $periodIndex, $leagueTeamId){
        if (empty($period) || empty($periodIndex) || empty($leagueTeamId)){
            return false;
        }

        //公会战联赛小组
        $leagueTeamInfo = $this->redis->getGvgLeagueTeamInfo($leagueTeamId, ['period', 'period_index', 'team_id', 'out_round', 'league_id']);
        if (empty($leagueTeamInfo['league_id']) || empty($leagueTeamInfo['out_round']) || empty($leagueTeamInfo['team_id']) || $leagueTeamInfo['period'] != $period || $leagueTeamInfo['period_index'] != $periodIndex){
            return false;
        }

        //获取公会战联赛信息(跨服)
        $leagueInfo = $this->redis->getSocietyGvgLeagueInfo($leagueTeamInfo['league_id'], ['type']);
        if (empty($leagueInfo['type'])){
            return false;
        }

        $bigServerId = C('APP_INFO.server_id');
        $teamInfo = $this->redis->getGvgTeamInfo($leagueTeamInfo['team_id'], ['big_server_id']);
        if (empty($teamInfo['big_server_id']) || $teamInfo['big_server_id'] != $bigServerId){
            return false;
        }

        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_SOCIETY_GVG_OUT, $leagueInfo['type']);
        if(empty($staticRankRewardList)) {
            return false;
        }

        if (empty($staticRankRewardList[$leagueTeamInfo['out_round']]['message_id'])){
            return false;
        }

        $message = Static_Data::getMessageById($staticRankRewardList[$leagueTeamInfo['out_round']]['message_id']);
        if(empty($message)) {
            return false;
        }

        //获取小队成员
        $playerList = $this->redis->getTeamPlayerList($leagueTeamInfo['team_id']);
        if (empty($playerList)){
            return false;
        }

        $time = tt_time();
        foreach ($playerList as $pk => $playerId) {
            M('User_Message')->setPlayerId($playerId);
            //发送邮件
            M('User_Message')->createPlayerMessage($message);

            //保存信息
            $this->redis->setGvgTeamMember($leagueTeamInfo['team_id'], $bigServerId, $playerId, ['send_out_message_id' => $message['id'], 'send_out_message_time' => $time], $this->expire);
            Redis()->commitMulti();
        }

        return true;
    }

    /**
     * 获取公会战公会排名
     * @return int
     */
    public function getSocietyRank() {
        if (is_null($this->shopSocietyRank)) {
            $this->shopSocietyRank = $this->_getSocietyRank();
        }

        return $this->shopSocietyRank;
    }

    /**
     * 公会排名(内部)
     * 公会排名结束且自己赛季结束
     * @return int
     */
    private function _getSocietyRank() {
        $this->genPeriod();
        if (!$this->period) {
            return 0;
        }

        $playerSocietyGvgPeriodInfo = $this->redis->getPlayerSocietyGvgPeriodInfo($this->bigServerId, $this->uid, $this->period, ['team_id', 'society_id', 'out_round']);
        if (!$playerSocietyGvgPeriodInfo['team_id'] || !$playerSocietyGvgPeriodInfo['society_id'] || !$playerSocietyGvgPeriodInfo['out_round']) {
            return 0;
        }

        $periodIndex = $this->getPeriodIndex($this->period);
        $gvgPeriodInfo = $this->redis->getSocietyGvgPeriodInfo($this->period, $periodIndex, ['society_rank_over_time']);
        if (!$gvgPeriodInfo['society_rank_over_time']) {
            return 0;
        }

        $rank = $this->redis->getTemplateSocietyGvgSocietyRank($this->period, $periodIndex, $this->bigServerId, $playerSocietyGvgPeriodInfo['society_id']);
        return $rank;
    }

    /**
     * 公会战荣誉发放
     * 10分钟执行1次
     * @return bool
     * @throws Exception
     */
    public function cronSendHonor() {
        $week = date('N');
        if ($week != 6) {
            return false;
        }

        $this->genPeriod();
        if (!$this->period) {
            return false;
        }

        $periodIndex = $this->getPeriodIndex($this->period);
        if (!$periodIndex) {
            return false;
        }

        //检查本跨区所有淘汰赛是否结束
        if (!$this->isAllOutOver($this->period, $periodIndex)) {
            return false;
        }

        $lockKey = tt_create_rkey(['LOCK:SOCIETY_GVG_SEND_HONOR', $this->period, $this->bigServerId, $periodIndex]);
        if (!$this->redis->addCrossLock($lockKey, 86400 * 30, false)) {
            return false;
        }

        $teamList = $leagueList = $leagueIds = $leagueTeamList = [];
        $teamIds = $this->redis->getPeriodTeamList($this->period, $this->bigServerId);
        $teamInfos = $this->redis->getGvgTeamInfos($teamIds, ['knockout_league_id', 'knockout_league_team_id', 'society_id', 'ability', 'leader_player_id']);
        $societyList = [];
        foreach ($teamInfos as $k => $teamInfo) {
            $leagueIds[] = $teamInfo['knockout_league_id'];
            $leagueTeamList[$teamInfo['knockout_league_team_id']] = $teamIds[$k];

            //添加名人堂荣誉
            $playerList = $this->redis->getTeamPlayerList($teamIds[$k]);
            $teamInfo['player_list'] = $playerList;
            $teamList[$teamIds[$k]] = $teamInfo;

            $playerGvgInfos = $this->redis->getPlayerSocietyGvgPeriodInfos($this->bigServerId, $playerList, $this->period, ['honor']);
            foreach ($playerList as $pk => $playerId) {
                if ($playerGvgInfos[$pk]['honor']) {
                    $this->redis->addSocietyGvgPlayerHonor($teamInfo['society_id'], $playerId, ['honor' => $playerGvgInfos[$pk]['honor']]);
                }
            }
            $societyList[$teamInfo['society_id']] = $teamInfo['society_id'];
            Redis()->commitMulti();
        }

        $leagueTeamIds = array_keys($leagueTeamList);
        $leagueInfos = $this->redis->getSocietyGvgLeagueInfos($leagueIds, ['type']);
        $leagueTeamInfos = $this->redis->getGvgLeagueTeamInfos($leagueTeamIds, ['out_round']);

        foreach ($leagueInfos as $k => $leagueInfo) {
            $leagueList[$leagueIds[$k]] = $leagueInfo;
        }

        $societyUpdateList = [];
        $typeList = [
            self::LEAGUE_TYPE_2 => 'honor_champion',
            self::LEAGUE_TYPE_3 => 'honor_league',
            self::LEAGUE_TYPE_4 => 'honor_development',
        ];
        $honorList = [
            self::LEAGUE_TYPE_2 => Model_User_Honor::HONOR_TYPE_SOCIETY_GVG_CHAMPION,
            self::LEAGUE_TYPE_3 => Model_User_Honor::HONOR_TYPE_SOCIETY_GVG_LEAGUE,
            self::LEAGUE_TYPE_4 => Model_User_Honor::HONOR_TYPE_SOCIETY_GVG_DEVELOPMENT,
        ];
        $nowTime = tt_time();
        foreach ($leagueTeamInfos as $k => $leagueTeamInfo) {
            //冠军
            if ($leagueTeamInfo['out_round'] == 7) {
                $leagueTeamId = $leagueTeamIds[$k];
                $teamId = $leagueTeamList[$leagueTeamId];
                $leagueId = $teamList[$teamId]['knockout_league_id'];
                $societyId = $teamList[$teamId]['society_id'];
                if (!isset($societyUpdateList[$societyId])) {
                    $societyUpdateList[$societyId] = [];
                }

                if (!isset($societyUpdateList[$societyId][$typeList[$leagueList[$leagueId]['type']]])) {
                    $societyUpdateList[$societyId][$typeList[$leagueList[$leagueId]['type']]] = 0;
                }
                $societyUpdateList[$societyId][$typeList[$leagueList[$leagueId]['type']]]++;

                if ($leagueList[$leagueId]['type'] == self::LEAGUE_TYPE_2) {
                    //冠军杯戒指
                    $societyInfo = Redis('Society')->getSocietyInfo($societyId, ['name', 'image_list']);
                    $societyInfo['society_id'] = $societyId;
                    foreach ($teamList[$leagueTeamList[$leagueTeamId]]['player_list'] as $playerId) {
                        M('User_Honor')->triggerAddHonor($playerId, Model_User_Honor::HONOR_TYPE_SOCIETY_GVG_PLAYER_CHAMPION, [
                            'win' => 0,
                            'lose' => 0,
                            'season' => $this->period,
                            'season_level' => 1,
                            'ability' => 0,
                            'cards_extra' => json_encode($societyInfo),
                        ]);
                    }
                    Redis()->commitMulti();
                }

                //夺冠阵容
                $newHonorId = $this->redis->getNewSocietyHonorDetailId();
                $memberList = $this->getShowTeamMemberList($teamId, $teamList[$teamId]['leader_player_id'], $teamList[$teamId]['player_list']);
                $societyGvgTeamInfo = $this->redis->getGvgTeamInfo($teamId, ['member_num']);
                $this->redis->setSocietyGvgHonorDetailInfo($newHonorId, [
                    'id' => $newHonorId,
                    'society_id' => $societyId,
                    'type' => $honorList[$leagueList[$leagueId]['type']],
                    'extra' => !empty($memberList) ? json_encode($memberList) : '',
                    'ability' => $teamList[$teamId]['ability'],
                    'team_id' => $teamId,
                    'num' => $societyGvgTeamInfo['member_num'] ?: 0,
                    'create_time' => $nowTime,
                ], self::SOCIETY_HONOR_EXPIRE_TIME);

                //名人堂
                foreach ($teamList[$teamId]['player_list'] as $playerId) {
                    $this->redis->addSocietyGvgPlayerHonor($societyId, $playerId, [$typeList[$leagueList[$leagueId]['type']] => 1]);
                }
                Redis()->commitMulti();
            }
        }

        foreach ($societyUpdateList as $societyId => $data) {
            Redis('Society')->setSocietyInfo($societyId, $data);
            Redis()->commitMulti();
        }

        foreach ($societyList as $societyId) {
            $this->redis->delSocietyGvgPlayerHonorCache($societyId);
            Redis()->commitMulti();
        }

        Redis()->commitMulti();
        return true;
    }

    /**
     * @desc 获取公会战状态
     * @return int
     * @throws Exception
     */
    public function getSocietyGvgStatus()
    {
        $this->genPeriod();
        if (!$this->period) {
            $status = self::GVG_STATUS_0;
        } else {
            //第一次特别处理下 上线一直到下周二都可以组队
            if ($this->period > tt_monday_date_format()) {
                $status = self::GVG_STATUS_1;
            } else {
                $week = date('N');
                if ($this->isMathing){
                    if (in_array($week, [2, 3, 4, 5])){
                        $status = self::GVG_STATUS_2;
                    }else{
                        $status = self::GVG_STATUS_3;
                    }
                }else{
                    $status = self::GVG_STATUS_1;
                }
            }
        }

        return $status;
    }

    public function getSocietyGvgInfo(){
        $popInfo = array();
        $time = tt_time();

        $this->genPeriod();

        //获取批次
        $periodIndex = $this->getPeriodIndex($this->teamPeriod);
        $gvgPeriodInfo = $this->redis->getSocietyGvgPeriodInfo($this->teamPeriod, $periodIndex, ['is_generate_group', 'is_generate_out']);
        $generateInfo = [
            'is_generate_group' => intval($gvgPeriodInfo['is_generate_group']),
            'is_generate_out' => intval($gvgPeriodInfo['is_generate_out']),
        ];

        //上赛季弹框
        //是否已经在小队中
        $playerSocietyGvgPeriodInfo = $this->redis->getPlayerSocietyGvgPeriodInfo($this->bigServerId, $this->uid, $this->period, ['team_id']);
        if (!empty($playerSocietyGvgPeriodInfo['team_id'])){
            //
            $teamInfo = $this->redis->getGvgTeamInfo($playerSocietyGvgPeriodInfo['team_id'], ['knockout_league_id', 'knockout_league_team_id']);
            if (!empty($teamInfo['knockout_league_id'])) {

                $leagueInfo = $this->redis->getSocietyGvgLeagueInfo($teamInfo['knockout_league_id'], ['type']);

                $teamMemberInfo = $this->redis->getGveTeamMember($playerSocietyGvgPeriodInfo['team_id'], $this->bigServerId, $this->uid, ['send_out_message_id', 'send_out_message_time', 'view_out_reward_time', 'view_join_out_time']);
                $teamLeagueInfo = $this->redis->getGvgLeagueTeamInfo($teamInfo['knockout_league_team_id'], ['out_round']);
                if (!empty($teamMemberInfo['send_out_message_id'])){
                    //是否查看了淘汰赛奖励的弹框
                    if (empty($teamMemberInfo['view_out_reward_time'])){
                        $message = Static_Data::getMessageById($teamMemberInfo['send_out_message_id']);
                        if (!empty($message['reward_detail_id'])){
                            //获取奖励奖品
                            $rewardDetailInfo = Static_Data::getRewardDetailInfo($message['reward_detail_id']);
                            if (!empty($rewardDetailInfo)){
                                $rewardList = tt_get_view_rewards($rewardDetailInfo['awards']);
                                $popInfo['pop_type'] = 'out';
                                $popInfo['type'] = $leagueInfo['type'];
                                $popInfo['reward_list'] = $rewardList;
                                $popInfo['out_round'] = $teamLeagueInfo['out_round'];

                                $this->redis->setGvgTeamMember($playerSocietyGvgPeriodInfo['team_id'], $this->bigServerId, $this->uid, [
                                    'view_out_reward_time' => $time,
                                ], $this->expire);
                            }
                        }
                    }
                }else{
                    //是否查看了晋级淘汰赛的弹框
                    if (empty($teamMemberInfo['view_join_out_time'])){
                        $gvgMatchList = Static_CrossData::getSocietyGvgMatchList($leagueInfo['type']);
                        $staticMatch = $gvgMatchList[0];

                        $popInfo['pop_type'] = 'promoted';
                        $popInfo['type'] = $leagueInfo['type'];
                        $popInfo['match_time_info'] = array('start_week' => $staticMatch['start_week'], 'start_time' => $staticMatch['start_time']);

                        $this->redis->setGvgTeamMember($playerSocietyGvgPeriodInfo['team_id'], $this->bigServerId, $this->uid, [
                            'view_join_out_time' => $time,
                        ], $this->expire);
                    }
                }
            }
        }

        return array('pop_info' => $popInfo, 'generate_info' => $generateInfo);
    }

    /**
     * @desc 获取淘汰赛奖励
     * @param $type
     * @return array
     * @throws Exception
     */
    public function getOutRewardList($type)
    {
        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_SOCIETY_GVG_OUT, $type);
        if(empty($staticRankRewardList) ) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $list = array();
        foreach ($staticRankRewardList as $rankReward) {
            $message = Static_Data::getMessageById($rankReward['message_id']);
            $rewardDetail = Static_Data::getRewardDetailInfo($message['reward_detail_id']);
            $list[] = array(
                'rank'=>$rankReward['min_rank'],
                'reward_info'=>tt_get_view_rewards($rewardDetail['awards'])
            );
        }

        return $list;
    }

    /**
     * 获取公会玩家名人堂
     * @return array|bool|string
     * @throws Exception
     */
    public function getSocietyGvgPlayerHonorList() {
        $societyId = M('User_Society')->getPlayerSocietyId();
        if(empty($societyId)) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //联盟不存在或者已经解散
        $society = Redis('Society')->getSocietyInfo($societyId, ['state']);
        if(empty($society['state'])) {
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }
        list($societyHonorList, $ok) = $this->redis->getSocietyGvgPlayerHonorCache($societyId);
        /** @var Model_User_Fight $fightModel */
        $fightModel = M('User_Fight');
        if (!$ok){
            $list = Dao("Game_SocietyGvgPlayerHonor")->query('society_id = ? ', array($societyId), 'society_id, player_id, honor, honor_champion, honor_league, honor_development, create_time');
            array_multisort(array_column($list, 'honor'), SORT_DESC, array_column($list, 'honor_champion'), SORT_DESC, array_column($list, 'honor_league'), SORT_DESC, array_column($list, 'honor_development'), SORT_DESC, array_column($list, 'create_time'), SORT_ASC, $list);
            //截取前100名
            $societyHonorList = array_slice($list, 0, self::RANK_MAX_NUM);
            foreach ($societyHonorList as &$honorInfo) {
                $honorInfo['player_info'] = $fightModel->showPlayerInfoDispatch($honorInfo['player_id'], Model_User_Lineup::LINEUP_TYPE_SEASON);
                unset($honorInfo['player_id']);
            }
            $this->redis->setSocietyGvgPlayerHonorCache($societyId, json_encode($societyHonorList), 86400*14);
        }

        return array(
            'max_num' => self::RANK_MAX_NUM,
            'list' => $societyHonorList,
        );
    }

    /**
     * 玩家公会战成就奖励
     */
    public function queueUpdateFlag() {
        $data = array(
            'gvg1_rank' => 0,       //小组赛排名成就
            'gvg1_team' => 0,       //小组赛小队成就
            'gvg1_personal' => 0,   //小组赛个人成就
            'gvg2_team' => 0,       //冠军杯小队成就
            'gvg2_personal' => 0,   //冠军杯个人成就
            'gvg3_team' => 0,       //联盟杯小队成就
            'gvg3_personal' => 0,   //联盟杯个人成就
            'gvg4_team' => 0,       //发展杯小队成就
            'gvg4_personal' => 0,   //发展杯个人成就
            'morale_free'   => 0,   //免费士气
        );

        //获取批次
        $this->genPeriod();
        $periodIndex = $this->getPeriodIndex($this->period);

        //免费士气(取的是报名批次的小队)
        $joinPlayerGvgTeamInfo = $this->redis->getPlayerSocietyGvgPeriodInfo($this->bigServerId, $this->uid, $this->teamPeriod, array('team_id'));
        if($joinPlayerGvgTeamInfo['team_id']) {
            $joinTeamInfo = $this->redis->getGvgTeamInfo($joinPlayerGvgTeamInfo['team_id'], ['league_team_id', 'knockout_league_team_id', 'leader_player_id', 'big_server_id', 'morale_level']);
            if (!empty($joinTeamInfo['league_team_id']) && $this->isMathing) {
                $maxLevel = Static_Data::getSocietyGvgMoraleMaxLevel();
                $level = (int)$joinTeamInfo['morale_level'];
                if ($level < $maxLevel){
                    //免费士气
                    $params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SOCIETY_GVG, true);
                    if (!empty($params['morale']['costs'])) {
                        $date = date('Ymd');
                        $playerDateInfo = Redis('PlayerExtra')->getPlayerDate($this->uid, $date, ['gvg_morale_times']);
                        $times = (int)$playerDateInfo['gvg_morale_times'];
                        if (isset($params['morale']['costs'][$times])) {
                            $cost = $params['morale']['costs'][$times];
                        } else {
                            $cost = end($params['morale']['costs']);
                        }
                        if (empty($cost)){
                            $data['morale_free'] = 1;
                        }
                    }
                }
            }
        }

        //获取玩家小队信息
        $playerGvgTeamInfo = $this->redis->getPlayerSocietyGvgPeriodInfo($this->bigServerId, $this->uid, $this->period, array('team_id'));
        if($playerGvgTeamInfo['team_id']) {
            $teamInfo = $this->redis->getGvgTeamInfo($playerGvgTeamInfo['team_id'], ['league_team_id', 'knockout_league_team_id', 'leader_player_id', 'big_server_id']);
            if ($teamInfo['league_team_id']) {

                $pointsRewardList = Static_Data::getSocietyGvgPointsRewardList();
                $fieldStrList = [
                    self::TEAM_POINTS_TYPE => 'team',
                    self::PERSONAL_POINTS_TYPE => 'personal',
                ];

                $leagueTeamInfo = $this->redis->getGvgLeagueTeamInfo($teamInfo['league_team_id'], ['rank', 'member_win', 'win']);
                $matchTypeList = [self::LEAGUE_TYPE_1 => [
                    'rank' => (int)$leagueTeamInfo['rank'],
                    'member_win' => (int)$leagueTeamInfo['member_win'],
                    'win' => (int)$leagueTeamInfo['win'],
                ]];

                //淘汰赛
                $leagueStatus = 0;
                if ($teamInfo['knockout_league_team_id']) {
                    $leagueTeamInfo = $this->redis->getGvgLeagueTeamInfo($teamInfo['knockout_league_team_id'], ['league_id', 'out_round', 'member_win', 'win']);
                    $leagueInfo = $this->redis->getSocietyGvgLeagueInfo($leagueTeamInfo['league_id'], ['type']);
                    $leagueStatus = $this->redis->getSocietyGvgLeagueStatus($this->period, $periodIndex, $leagueTeamInfo['league_id']);
                    $matchTypeList[$leagueInfo['type']] = [
                        'rank' => (int)$leagueTeamInfo['out_round'],
                        'member_win' => (int)$leagueTeamInfo['member_win'],
                        'win' => (int)$leagueTeamInfo['win'],
                    ];
                }
                foreach ($matchTypeList as $matchType => $matchTypeInfo) {
                    $playerMatchInfo = $this->redis->getPlayerSocietyGvgMatchScore($this->period, $this->bigServerId, $this->uid, $matchType, array('win'));
                    $playerWin = (int)$playerMatchInfo['win'];
                    foreach (array(self::TEAM_POINTS_TYPE, self::PERSONAL_POINTS_TYPE) as $type) {
                        if (empty($pointsRewardList[$type][$matchType])) {
                            continue;
                        }
                        $pointsRewardIds = $pointsRewardList[$type][$matchType];
                        $playerPoints = $this->redis->getPointsRewardInfos($this->period, $this->uid, $pointsRewardIds, ['reward_time']);
                        foreach ($pointsRewardIds as $k => $pointsId) {
                            //已领取
                            if (!empty($playerPoints[$k]['reward_time'])) {
                                continue;
                            }

                            $pointsInfo = Static_Data::getSocietyGvgPointsRewardInfo($pointsId);
                            $state = 0;
                            $fieldStr = $fieldStrList[$type];
                            if ($type == self::PERSONAL_POINTS_TYPE) {
                                if ($pointsInfo['reward_type'] != self::WIN_POINTS_TYPE) {
                                    continue;
                                }
                                //个人
                                if ($playerWin >= $pointsInfo['num']) {
                                    $state = 1;
                                }
                            } else {
                                //小队
                                switch ($pointsInfo['reward_type']) {
                                    case self::WIN_POINTS_TYPE:
                                        if ($matchTypeInfo['win'] >= $pointsInfo['num']) {
                                            $state = 1;
                                        }
                                        break;
                                    case self::WIN_MEMBER_POINTS_TYPE:
                                        if ($matchTypeInfo['member_win'] >= $pointsInfo['num']) {
                                            $state = 1;
                                        }
                                        break;
                                    case self::RANK_POINTS_TYPE:
                                        if ($matchType == self::LEAGUE_TYPE_1) {
                                            $fieldStr = 'rank';
                                            if (!empty($teamInfo['knockout_league_team_id']) && $matchTypeInfo['rank'] == $pointsInfo['num']) {
                                                $state = 1;
                                            }
                                        } else {
                                            if ($leagueStatus < 0 && $matchTypeInfo['rank'] == $pointsInfo['num']) {
                                                $state = 1;
                                            }
                                        }
                                        break;
                                }
                            }

                            if (!empty($data['gvg' . $matchType . '_' . $fieldStr])) {
                                continue;
                            }
                            $data['gvg' . $matchType . '_' . $fieldStr] = $state;
                        }
                    }
                }
            }
        }

        M('User_Flag')->setPlayerFlag(['society_gvg' => $data]);
        Redis()->commitMulti();
        return array('society_gvg' => $data);
    }

    /**
     * @desc 获取士气配置
     * @return array|mixed
     */
    public function getMoraleConfig(){
        return Static_Data::getSocietyGvgMoraleLevelList();
    }
}

