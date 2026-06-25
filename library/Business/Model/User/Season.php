<?php
class Model_User_Season extends Model_User_Base {
    /**
     * 普通联赛类型
     */
    const COMMON_TYPE = 1;

    /**
     * 限时联赛类型
     */
    const SEASON_TYPE_DEADLINE = 2;

    /**
     * 闯关联赛类型
     */
    const SEASON_TYPE_STAGE = 3;

    /**
     * 未开赛
     */
    const MATCH_STATUS_1 = 1;

    /**
     * 比赛中
     */
    const MATCH_STATUS_2 = 2;

    /**
     * 已完赛
     */
    const MATCH_STATUS_3 = 3;

    /**
     * 常规赛阶段
     */
    const SUB_STAGE_TYPE_1 = 1;

    /**
     * 附加赛阶段
     */
    const SUB_STAGE_TYPE_2 = 2;

    /**
     * 季后赛阶段
     */
    const SUB_STAGE_TYPE_3 = 3;

    /**
     * 全明星赛阶段
     */
    const SUB_STAGE_TYPE_4 = 4;

    /**
     * 季中赛小组赛阶段
     */
    const SUB_STAGE_TYPE_101 = 101;

    /**
     * 季中赛淘汰赛阶段
     */
    const SUB_STAGE_TYPE_102 = 102;

    /**
     * 常规赛
     */
    const STAGE_TYPE_1 = 1;

    /**
     * 季中赛
     */
    const STAGE_TYPE_2 = 2;

    /**
     * 季后赛
     */
    const STAGE_TYPE_3 = 3;

    /**
     * 阶段对应关系[小阶段 => 大阶段]
     */
    const STAGE_LIST = [
        self::SUB_STAGE_TYPE_1 => self::STAGE_TYPE_1,
        self::SUB_STAGE_TYPE_101 => self::STAGE_TYPE_2,
        self::SUB_STAGE_TYPE_102 => self::STAGE_TYPE_2,
        self::SUB_STAGE_TYPE_3 => self::STAGE_TYPE_3,
    ];

    /**
     * 赛季数据排行榜数量限制
     */
    const DATA_RANK_LIMIT = 20;

    /**
     * 有效期2周 + 2(可能从上周六就开始创建新赛季)
     */
    const EXPIRE_TIME = 86400 * (7 * 2 + 2);

    /**
     * 历史赛季保留有效期(10个赛季)
     */
    const HISTORY_EXPIRE_TIME = 86400 * (7 * 10 + 2);

    /**
     * 合同不足时,卡牌能力值
     */
    const MIN_EFFECT = 0.2;

    /**
     * 数据类型对应字段名(常规赛荣誉+MVP)
     * 1=得分 2=三分 3=篮板 4=助攻 5=抢断 6=盖帽
     */
    const DATA_TYPE_FIELDS = [
        Model_User_Honor::HONOR_TYPE_SCORE_NO1 => 'score',
        Model_User_Honor::HONOR_TYPE_THREE_POINT_NO1 => 'three_hit_times',
        Model_User_Honor::HONOR_TYPE_REBOUND_NO1 => 'rebounds',
        Model_User_Honor::HONOR_TYPE_ASSIST_NO1 => 'assists',
        Model_User_Honor::HONOR_TYPE_STEAL_NO1 => 'steals',
        Model_User_Honor::HONOR_TYPE_BLOCK_NO1 => 'blocks',
    ];

    const REGULAR_RANK_MORE_7 = 7;  //前场篮板
    const REGULAR_RANK_MORE_8 = 8;  //后场篮板
    const REGULAR_RANK_MORE_9 = 9;  //失误
    const REGULAR_RANK_MORE_10 = 10;    //投篮次数
    const REGULAR_RANK_MORE_11 = 11;    //投篮命中次数
    const REGULAR_RANK_MORE_12 = 12;    //三分投篮次数
    const REGULAR_RANK_MORE_13 = 13;    //罚球次数
    const REGULAR_RANK_MORE_14 = 14;    //罚球命中次数
    const REGULAR_RANK_MORE_15 = 15;    //出场时间
    const REGULAR_RANK_MORE_16 = 16;    //正负值
    const REGULAR_RANK_MORE_17 = 17;    //犯规数
    const REGULAR_RANK_MORE_35 = 35;    //两双次数
    const REGULAR_RANK_MORE_36 = 36;    //三双次数
    const REGULAR_RANK_MORE_37 = 37;    //首发次数
    //中间空留一段，加新的排行
    const REGULAR_RANK_MORE_51 = 51;    //投篮命中率
    const REGULAR_RANK_MORE_52 = 52;    //三分命中率
    const REGULAR_RANK_MORE_53 = 53;    //罚球命中率

    /**
     * 球员榜单-平均数(总数/出场数)
     */
    const REGULAR_RANK_AVG_FIELDS = [
        Model_User_Honor::HONOR_TYPE_SCORE_NO1   => 'points',
        Model_User_Honor::HONOR_TYPE_THREE_POINT_NO1 => '3hit_times',
        Model_User_Honor::HONOR_TYPE_REBOUND_NO1 => 'rebounds',
        Model_User_Honor::HONOR_TYPE_ASSIST_NO1  => 'assists',
        Model_User_Honor::HONOR_TYPE_STEAL_NO1   => 'steals',
        Model_User_Honor::HONOR_TYPE_BLOCK_NO1   => 'blocks',
        self::REGULAR_RANK_MORE_7                => 'off_rebounds',
        self::REGULAR_RANK_MORE_8                => 'def_rebounds',
        self::REGULAR_RANK_MORE_9                => 'turnovers',
        self::REGULAR_RANK_MORE_10               => 'times',
        self::REGULAR_RANK_MORE_11               => 'hit_times',
        self::REGULAR_RANK_MORE_12               => '3times',
        self::REGULAR_RANK_MORE_13               => 'free_times',
        self::REGULAR_RANK_MORE_14               => 'free_hit_times',
        self::REGULAR_RANK_MORE_15               => 'seconds',
        self::REGULAR_RANK_MORE_16               => 'apm',
        self::REGULAR_RANK_MORE_17               => 'fouls',
    ];

    /**
     * 球员榜单-总数
     */
    const REGULAR_RANK_TOTAL_FIELDS = [
        self::REGULAR_RANK_MORE_35               => 'double2',
        self::REGULAR_RANK_MORE_36               => 'double3',
        self::REGULAR_RANK_MORE_37               => 'starts',
    ];

    /**
     * 球员榜单-命中率(命中数/总数)
     */
    const REGULAR_RANK_AVG_RATIO_FIELDS = [
        self::REGULAR_RANK_MORE_51               => 'hit_ratio',
        self::REGULAR_RANK_MORE_52               => 'hit_ratio3',
        self::REGULAR_RANK_MORE_53               => 'free_hit_ratio',
    ];

    /**
     * 荣誉->成就对应关系
     */
    const HONOR_TYPE_ACHIEVEMENTS = [
        Model_User_Honor::HONOR_TYPE_SCORE_NO1 => Model_User_Achievement::SUBTYPE_KING_SCORE,
        Model_User_Honor::HONOR_TYPE_THREE_POINT_NO1 => Model_User_Achievement::SUBTYPE_KING_THREE_SCORE,
        Model_User_Honor::HONOR_TYPE_REBOUND_NO1 => Model_User_Achievement::SUBTYPE_KING_REBOUNDS,
        Model_User_Honor::HONOR_TYPE_ASSIST_NO1 => Model_User_Achievement::SUBTYPE_KING_ASSISTS,
        Model_User_Honor::HONOR_TYPE_STEAL_NO1 => Model_User_Achievement::SUBTYPE_KING_STEALS,
        Model_User_Honor::HONOR_TYPE_BLOCK_NO1 => Model_User_Achievement::SUBTYPE_KING_BLOCKS,
        Model_User_Honor::HONOR_TYPE_ALL_TEAM1 => Model_User_Achievement::SUBTYPE_BEST_TEAM,
        Model_User_Honor::HONOR_TYPE_ALL_DEFENSIVE_TEAM1 => Model_User_Achievement::SUBTYPE_BEST_DEFENSE_TEAM,
    ];

    /**
     * 荣誉->足迹对应关系
     */
    const HONOR_TYPE_FOOTPRINT = [
        Model_User_Honor::HONOR_TYPE_SCORE_NO1 => Model_User_Footprint::SUBTYPE_KING_SCORE,
        Model_User_Honor::HONOR_TYPE_THREE_POINT_NO1 => Model_User_Footprint::SUBTYPE_KING_THREE_SCORE,
        Model_User_Honor::HONOR_TYPE_REBOUND_NO1 => Model_User_Footprint::SUBTYPE_KING_REBOUNDS,
        Model_User_Honor::HONOR_TYPE_ASSIST_NO1 => Model_User_Footprint::SUBTYPE_KING_ASSISTS,
        Model_User_Honor::HONOR_TYPE_STEAL_NO1 => Model_User_Footprint::SUBTYPE_KING_STEALS,
        Model_User_Honor::HONOR_TYPE_BLOCK_NO1 => Model_User_Footprint::SUBTYPE_KING_BLOCKS,
        Model_User_Honor::HONOR_TYPE_ALL_TEAM1 => Model_User_Footprint::SUBTYPE_BEST_TEAM,
        Model_User_Honor::HONOR_TYPE_ALL_DEFENSIVE_TEAM1 => Model_User_Footprint::SUBTYPE_BEST_DEFENSE_TEAM,
    ];

    /**
     * NPC荣誉排名对应字段
     */
    const NPC_HONOR_FIELDS = [
        Model_User_Honor::HONOR_TYPE_SCORE_NO1 => 'two_points',
        Model_User_Honor::HONOR_TYPE_THREE_POINT_NO1 => 'three_points',
        Model_User_Honor::HONOR_TYPE_REBOUND_NO1 => 'rebounds',
        Model_User_Honor::HONOR_TYPE_ASSIST_NO1 => 'assists',
        Model_User_Honor::HONOR_TYPE_STEAL_NO1 => 'steals',
        Model_User_Honor::HONOR_TYPE_BLOCK_NO1 => 'blocks',
        Model_User_Honor::HONOR_TYPE_REGULAR_MVP => 'ability',
        Model_User_Honor::HONOR_TYPE_DPOY => 'cp_defense',
        Model_User_Honor::HONOR_TYPE_ALL_TEAM1 => 'ability',
        Model_User_Honor::HONOR_TYPE_ALL_DEFENSIVE_TEAM1 => 'cp_defense',
        Model_User_Honor::HONOR_TYPE_EAST_MVP => 'ability',
        Model_User_Honor::HONOR_TYPE_WEST_MVP => 'ability',
        Model_User_Honor::HONOR_TYPE_FMVP => 'ability',
    ];

    /**
     * 近N场比赛战绩
     */
    const DATA_STATIC_TYPE1 = 1;

    /**
     * 常用进攻战术次数
     */
    const DATA_STATIC_TYPE2 = 2;

    /**
     * 常用防守战术次数
     */
    const DATA_STATIC_TYPE3 = 3;

    /**
     * @var int
     */
    private $period;

    /**
     * @var array
     */
    private static $tmpStaticData = array();

    /** @var Model_Redis_Season $redis */
    protected $redis;

    /**
     * @var array
     */
    private $rankTypeList;

    /**
     * 排除累计数据的排行榜(2双、3双)
     * @var array
     */
    private $rankTypeList2;

    public function __construct()
    {
        parent::__construct();
        $this->period = tt_monday_date_format();
        /** @var Model_Redis_Season $redis */
        $this->redis = Redis('Season');
        $this->rankTypeList = self::REGULAR_RANK_AVG_FIELDS + self::REGULAR_RANK_TOTAL_FIELDS + self::REGULAR_RANK_AVG_RATIO_FIELDS;
        $this->rankTypeList2 = self::REGULAR_RANK_AVG_FIELDS + self::REGULAR_RANK_AVG_RATIO_FIELDS;
    }

    /**
     * 是否加入本赛季(只能接口调用[守护进程不能使用])
     * @return array
     */
    public function isJoin() {
        $joinPeriod = $nextPeriod = 0;
        $periods = [$this->period];
        if (date('N') >= 6) {
            $nextPeriod = tt_monday_date_format(1);
            array_unshift($periods, $nextPeriod);
        }

        $lastPeriods = [$this->period => 0, tt_monday_date_format(-1) => -1];

        $join = 0;
        $matchStatus = 0;
        $nextMatchTime = 0;
        $outStage = 0;
        $reportTime = 0;
        $midOutRound = 0;
        $midReportTime = 0;
        $midOutWeek = 0;
        $isRemind = 0;  //加入赛季是否需要提醒(常规赛未结束时提醒)
        foreach ($periods as $period) {
            $seasonTeamId = $this->redis->getPlayerSeasonTeam($this->uid, self::COMMON_TYPE, $period);
            if ($seasonTeamId) {
                $seasonTeamInfo = $this->redis->getSeasonTeamInfo($seasonTeamId, ['match_status', 'match_time', 'out_stage', 'season_id']);
                $matchStatus = $seasonTeamInfo['match_status'] ? 1 : 0;
                $nextMatchTime = (int)$seasonTeamInfo['match_time'];
                if (!$seasonTeamInfo['out_stage']) {
                    $join = 1;
                    $joinPeriod = $period;
                } else {
                    if ($this->period == $period) {
                        $seasonInfo = $this->redis->getSeasonInfo($seasonTeamInfo['season_id'], ['regular_time']);
                        if (!$seasonInfo['regular_time']) {
                            $isRemind = 1;
                        }
                    }
                }
                break;
            }
        }

        $week = null;
        foreach ($lastPeriods as $period => $outWeek) {
            $seasonTeamId = $this->redis->getPlayerSeasonTeam($this->uid, self::COMMON_TYPE, $period);
            if ($seasonTeamId) {
                if (!isset($week)) {
                    $week = $outWeek;
                }
                $seasonTeamInfo = $this->redis->getSeasonTeamInfo($seasonTeamId, ['match_status', 'out_stage', 'report_time', 'mid_report_time', 'mid_out_round']);
                if(!empty($seasonTeamInfo['mid_out_round']) && empty($midOutRound)){
                    $midOutRound = (int)$seasonTeamInfo['mid_out_round'];
                    $midReportTime = (int)$seasonTeamInfo['mid_report_time'];
                    $midOutWeek = $outWeek;
                }
                if ($seasonTeamInfo['out_stage']) {
                    $outStage = $seasonTeamInfo['out_stage'];
                    $reportTime = $seasonTeamInfo['report_time'];
                    break;
                }
            }
        }

        if (!isset($week)) {
            $week = 0;
        }

        //如果加入下赛季
        if ($nextPeriod && $joinPeriod == $nextPeriod) {
            $week = 1;
        }

        return [
            'is_join' => $join,
            'is_remind' => $isRemind,
            'match_status' => $matchStatus,
            'next_match_time' => $nextMatchTime,
            'out_stage' => $outStage,
            'report_time' => $reportTime,
            'week' => $week,
            'mid_out_round' => $midOutRound,
            'mid_report_time' => $midReportTime,
            'mid_out_week' => $midOutWeek,
        ];
    }

    /**
     * 加入联赛
     * @return array
     * @throws Exception
     */
    public function join($choseLevel) {
        $this->addLock();

        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_SEASON)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        //阵容检测
        M('User_Lineup')->checkLineup(Model_User_Lineup::LINEUP_TYPE_SEASON);

        $type = self::COMMON_TYPE;
        $seasonTeamId = $this->redis->getPlayerSeasonTeam($this->uid, $type, $this->period);
        $period = $this->period;
        $week = 0;
        if ($seasonTeamId) {
            $seasonTeamInfo = $this->redis->getSeasonTeamInfo($seasonTeamId, ['out_stage', 'mid_out_round']);
            if (!$seasonTeamInfo['out_stage'] || !$seasonTeamInfo['mid_out_round']) {
                E(Constant_Status::SEASON_HAS_JOIN);
            }
        }

        if (date('N') >= 6) {
            $period = tt_monday_date_format(1);
            if ($this->checkJoin($period, $type)) {
                E(Constant_Status::SEASON_HAS_JOIN);
            }
            $week = 1;
        }

        $nowTime = tt_time();
        $level = $this->getLevelLock($this->uid, $period);
        if ($choseLevel && $choseLevel != $level) {
            //需求是从非跨服段位升到跨服段位，才能自己选择是否停留上个段位，还是进跨服段位

            //只能选择上一个段位
            if ($choseLevel != $level - 1) {
                E(Constant_Status::PARAM_ERROR);
            }

            //如果选择上一个段位，则上一个段位肯定不跨服
            $staticChoseLevel = Static_Data::getSeasonLevelInfo($choseLevel);
            if ($staticChoseLevel['is_cross']) {
                E(Constant_Status::PARAM_ERROR);
            }

            //玩家段位降级
            $this->updateLevel($this->uid, $level, $choseLevel, $period);
            $level = $choseLevel;
        }

        //初级段位，判断联盟上限
        if($level == 1){
            $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array("guide_time"));
            //已完成新手引导
            if(!empty($playerExtra['guide_time'])){
                $seasonCount = $this->redis->getSeasonCount($period);
                $maxCount = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SEAON_PERIOD);
                if($seasonCount >= $maxCount){
                    E(Constant_Status::SEASON_FULL);
                }
            }
        }
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_PLAYER, $level, 'seasonJoin', [
            'level' => $level, 'player_id' => $this->uid, 'type' => $type, 'period' => $period, 'week' => $week,
            'time' => $nowTime, 'current_period' => $this->period]);

        $exchange = [];

        //新手引导后端主动触发
        M('User_Player')->guideExchange(16000, $exchange);

        //签约费用结算
        M('User_Stadium')->courtshipRevenue($period, $exchange);

        $exchangeResult = [];
        if ($exchange) {
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_SEASON_JOIN_TIMES => 1,
            Constant_Param::ACTIVITY_TRIGGER_PLAYER_SEASON_LEVEL => 1,
        ], $this->uid, tt_time(), [
            Constant_Param::ACTIVITY_SEASON_JOIN_TIMES => self::COMMON_TYPE,
            Constant_Param::ACTIVITY_TRIGGER_PLAYER_SEASON_LEVEL => $level,
        ]);

        return [
            'exchange' => $exchangeResult,
            'week' => $week,
        ];
    }

    /**
     * 获取玩家赛季信息
     * @param $week
     */
    public function getTeam($week, $specSeasonTeamInfo = array()) {
        $period = $this->getRealPeriod($week);
        $rewardList = [];
        $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array("guide_time"));
        //未完成新手引导，还没有加入赛季，不报错
        if(empty($playerExtra['guide_time'])){
            $seasonTeamId = $this->redis->getPlayerSeasonTeam($this->uid, self::COMMON_TYPE, $period);
            if (!$seasonTeamId) {
                return array();
            }
        }
        $seasonTeamInfo = $specSeasonTeamInfo?$specSeasonTeamInfo:$this->getMySeasonTeam($period, ['team_id', 'season_id', 'out_stage', 'out_round', 'level', 'out_level', 'rank', 'finally_rank', 'win', 'lose', 'division', 'report_time', 'reward_id', 'season_type']);
        $seasonInfo = $this->redis->getSeasonInfo($seasonTeamInfo['season_id'], ['playoff_time', 'allstar_stage', 'type']);
        if ($week <= 0 && empty($seasonTeamInfo['report_time']) && !empty($seasonTeamInfo['reward_id']) && $seasonInfo['type'] == self::COMMON_TYPE) {
            $this->redis->setSeasonTeamInfo($seasonTeamInfo['id'], ['report_time' => tt_time()]);
            $rewardDetail = Static_Data::getRewardDetailInfo($seasonTeamInfo['reward_id']);
            $rewardList = tt_get_view_rewards($rewardDetail['awards']);
        }
        $player = Redis('Player')->getPlayerById($this->uid, ['team_id']);

        $levelPeriod = $this->period;
        if (date('N') >= 6) {
            $levelPeriod = tt_monday_date_format(1);
        }
        $level = $seasonInfo['type'] == self::COMMON_TYPE ? $this->getLevelLock($this->uid, $levelPeriod) : 1;

        //自主选择是否加入跨服赛季
        $isChoseLevel = 0;
        $choseLevelRewardList = [];
        if ($seasonInfo['type'] == self::COMMON_TYPE && $level > $seasonTeamInfo['level']) {
            $staticLevelInfo = Static_Data::getSeasonLevelInfo($seasonTeamInfo['level']);
            $staticOutLevelInfo = Static_Data::getSeasonLevelInfo($seasonTeamInfo['out_level']);
            if (!$staticLevelInfo['is_cross'] && $staticOutLevelInfo['is_cross']) {
                $isChoseLevel = 1;
                foreach (array($seasonTeamInfo['level'], $seasonTeamInfo['out_level']) as $level){
                    $levelRewardList = Static_Data::getSeasonRewardList($level, Constant_Param::SEASON_REWARD_TYPE_SEASON_REWARD);
                    $seasonReward = end($levelRewardList);
                    $rewardDetail = Static_Data::getRewardDetailInfo($seasonReward['reward_detail_id']);
                    $choseLevelRewardList[$level] = tt_get_view_rewards($rewardDetail['awards']);
                }
            }
        }

        return [
            'allstar' => [
                'stage' => (int)$seasonInfo['allstar_stage'],
            ],
            'out_stage' => $seasonTeamInfo['out_stage'],
            'out_round' => $seasonTeamInfo['out_round'],
            'level' => $seasonTeamInfo['level'],
            'out_level' => $seasonTeamInfo['out_level'],
            'rank' => $seasonTeamInfo['rank'],
            'finally_rank' => $seasonTeamInfo['finally_rank'],
            'division' => $seasonTeamInfo['division'],
            'win' => $seasonTeamInfo['win'],
            'lose' => $seasonTeamInfo['lose'],
            'team_id' => $seasonTeamInfo['team_id'],
            'show_team_id' => $player['team_id'],
            'season_id' => $seasonTeamInfo['season_id'],
            'is_end' => (bool)$seasonInfo['playoff_time'],
            'reward_list' => $rewardList,
            'is_chose_level' => $isChoseLevel,
            'chose_level_reward_list' => $choseLevelRewardList,
        ];
    }

    /**
     * 获取玩家联赛阶段
     * @return array
     * @throws Exception
     */
    public function getStage($specSeasonTeamId = 0) {
        $period = $this->getRealPeriod(0);
        $seasonTeamId = $specSeasonTeamId?$specSeasonTeamId:$this->redis->getPlayerSeasonTeam($this->uid, self::COMMON_TYPE, $period);
        if (!$seasonTeamId) {
            $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array("guide_time"));
            //未完成新手引导，还没有加入赛季，不报错
            if(empty($playerExtra['guide_time'])){
                return array();
            }
            E(Constant_Status::SEASON_NOT_JOIN);
        }
        $round = 0;
        $matchId = 0;
        $seasonTeamInfo = $this->redis->getSeasonTeamInfo($seasonTeamId, ['season_id', 'division', 'playin_match_id', 'playoff_match_id', 'out_stage', 'team_id','mid_group_rank','mid_out_round','mid_report_time']);
        $seasonInfo = $this->redis->getSeasonInfo($seasonTeamInfo['season_id'], ['regular_time', 'playin_time', 'playin_round', 'playoff_time', 'playoff_round','mid_group_time','mid_round','mid_playoff_time']);
        if(!$seasonInfo['regular_time']) {
            $stage = self::SUB_STAGE_TYPE_1;
        } else if(!$seasonInfo['playin_time']) {
            $stage = self::SUB_STAGE_TYPE_2;
            //玩家是否参与附加赛
            if ($seasonTeamInfo['playin_match_id']) {
                $matchId = $seasonTeamInfo['playin_match_id'];
            }
            $round = $seasonInfo['playin_round'];
        } else {
            $stage = self::SUB_STAGE_TYPE_3;
            //玩家是否参与附加赛
            if ($seasonTeamInfo['playoff_match_id']) {
                $matchId = $seasonTeamInfo['playoff_match_id'];
            }
            $round = $seasonInfo['playoff_round'];
        }
        $staticTeam = Static_Data::getTeamInfo($seasonTeamInfo['team_id']);
        return [
            'division' => $seasonTeamInfo['division'],
            'stage' => $stage,
            'round' => $round,
            'match_id' => $matchId,
            'out_stage' => $seasonTeamInfo['out_stage'],
            'season_team_id' => $seasonTeamId,
            'replace_team_id' => $seasonTeamInfo['team_id'],
            'mid'=>array(
                'group_time'=>$seasonInfo['mid_group_time'],
                'round'=>$seasonInfo['mid_round'],
                'playoff_time'=>$seasonInfo['mid_playoff_time'],
                //所在分组
                'group'=>$staticTeam['midseason_group'],
                'group_rank'=>$seasonTeamInfo['mid_group_rank'],
                'out_round'=>$seasonTeamInfo['mid_out_round'],
                'report_time'=>$seasonTeamInfo['mid_report_time'],
            ),
        ];
    }

    /**
     * 常规赛赛程
     * @param int $week -1=上赛季 0=当前赛季 1=下赛季
     * @return array
     * @throws Exception
     */
    public function schedule($week, $selectDay = 0, $specSeasonTeam = array()) {
        $period = $this->getRealPeriod($week);
        $mySeasonTeam = $specSeasonTeam?$specSeasonTeam:$this->getMySeasonTeam($period, ['team_id', 'season_id', 'level']);
        $scheduleList = $this->redis->getStaticTeamMatchList($mySeasonTeam['season_id'], $mySeasonTeam['team_id']);
        $matchList = $this->formatSchedule($mySeasonTeam['season_id'], $period, $scheduleList, $mySeasonTeam['team_id'], false, $selectDay);
        return [
            'list' => $matchList,
            'season_level' => $mySeasonTeam['level'],
            'is_cross' => $this->levelIsCross($mySeasonTeam['level']),
        ];
    }

    /**
     * 查看其他人赛程
     * @param $seasonTeamId
     * @return array[]
     */
    public function teamSchedule($seasonTeamId) {
        $seasonTeam = $this->redis->getSeasonTeamInfo($seasonTeamId, ['team_id', 'season_id', 'period']);
        if (!$seasonTeam['season_id']) {
            E(Constant_Status::PARAM_ERROR);
        }
//        $scheduleList = Static_Data::getTeamMatchList($seasonTeam['team_id']);
        $scheduleList = $this->redis->getStaticTeamMatchList($seasonTeam['season_id'], $seasonTeam['team_id']);
        $matchList = $this->formatSchedule($seasonTeam['season_id'], $seasonTeam['period'], $scheduleList, 0, true);
        return [
            'list' => $matchList
        ];
    }

    /**
     * 每日赛程
     * @param $day
     * @return array
     * @throws Exception
     */
    public function daySchedule($day, $specSeasonTeamId = 0) {
        if($specSeasonTeamId){
            $seasonTeamId = $specSeasonTeamId;
        }else{
            list($seasonTeamId, $period) = $this->getCurrentPeriod();
            if (!$seasonTeamId) {
                E(Constant_Status::SEASON_NOT_JOIN);
            }
        }
        $mySeasonTeam = $this->redis->getSeasonTeamInfo($seasonTeamId, ['team_id', 'season_id', 'level', 'period']);
        $seasonInfo = $this->redis->getSeasonInfo($mySeasonTeam['season_id'], array('type'));
        $matchType = $seasonInfo['type'] == self::COMMON_TYPE?0:$seasonInfo['type'];
        $scheduleList = Static_Data::getDayMatchList($day, $matchType);
        $matchList = $this->formatSchedule($mySeasonTeam['season_id'], $mySeasonTeam['period'], $scheduleList, $mySeasonTeam['team_id']);
        return [
            'list' => $matchList,
            'team_id' => $mySeasonTeam['team_id'],
            'is_cross' => $this->levelIsCross($mySeasonTeam['level']),
        ];
    }

    /**
     * 附加赛赛程
     * @param $week
     *  @param $onlyMe:筛选我参与的比赛
     * @return array
     * @throws Exception
     */
    public function playInSchedule($week, $onlyMe = 0, $specMySeasonTeam = array()) {
        $period = $this->getRealPeriod($week);
        $mySeasonTeam = $specMySeasonTeam?$specMySeasonTeam:$this->getMySeasonTeam($period, ['team_id', 'season_id', 'level']);
        $bracketList = $matchIds = [];
        foreach ([1, 2] as $division) {
            $roundMatchList = $this->redis->getPlayInMatchList($mySeasonTeam['season_id'], $division);
            foreach ($roundMatchList as $round => $matchStr) {
                $roundMatches = json_decode($matchStr, true);
                $bracketList[$division][$round] = $roundMatches;
                array_push($matchIds, ...$roundMatches);
            }
        }
        $seasonTeamIds = array_values($this->redis->getSeasonTeamList($mySeasonTeam['season_id']));
        $seasonInfo = $this->redis->getSeasonInfo($mySeasonTeam['season_id'], array('type'));
        $seasonTeams = $this->redis->getSeasonTeamInfoList($seasonTeamIds, ['player_id', 'team_id', 'npc_id', 'rank', 'division', 'level']);
        list($showTeamList, $showPlayerList, $seasonTeamList) = $this->getTeamPlayer($mySeasonTeam['season_id'], $seasonTeams, $seasonTeamIds);
        $matchList = Redis('Match')->getMatchList($matchIds, ['host_id', 'guest_id', 'host_score', 'guest_score',
            'host_ability', 'guest_ability', 'start_time', 'status', 'round', 'is_rise', 'report_id', 'is_fight', 'is_name_match']);
        $matchInfos = Redis('SeasonLink')->getMatchInfos(Model_User_Fight::FIGHT_TYPE_SEASON, $matchIds, ['heat']);
        $list = [];
        foreach ($matchList as $idx => $matchInfo) {
            //筛选我参与的比赛
            if($onlyMe){
                if($seasonTeamList[$matchInfo['host_id']]['player_id'] != $this->uid && $seasonTeamList[$matchInfo['guest_id']]['player_id'] != $this->uid){
                    continue;
                }
            }
            $list[$matchIds[$idx]] = [
                'match_id' => $matchIds[$idx],
                'host_id' => $matchInfo['host_id'],
                'guest_id' => $matchInfo['guest_id'],
                'match_time' => $matchInfo['start_time'],
                'status' => $matchInfo['status'],
                'round' => (int)$matchInfo['round'],
                'is_rise' => (int)$matchInfo['is_rise'],
                'report_id' => $matchInfo['report_id'],
                'is_fight' => (int)$matchInfo['is_fight'],
                'host_score' => (int)$matchInfo['host_score'],
                'guest_score' => (int)$matchInfo['guest_score'],
                'host_ability' => (int)$matchInfo['host_ability'],
                'guest_ability' => (int)$matchInfo['guest_ability'],
                'host_rank' => $seasonTeamList[$matchInfo['host_id']]['rank'],
                'guest_rank' => $seasonTeamList[$matchInfo['guest_id']]['rank'],
                'host_player' => $showPlayerList[$seasonTeamList[$matchInfo['host_id']]['player_id']] ?? $showTeamList[$seasonTeamList[$matchInfo['host_id']]['team_id']],
                'guest_player' => $showPlayerList[$seasonTeamList[$matchInfo['guest_id']]['player_id']] ?? $showTeamList[$seasonTeamList[$matchInfo['guest_id']]['team_id']],
                'heat'=>(int)$matchInfos[$idx]['heat'],
                'is_name_match'=>(int)$matchInfo['is_name_match'],
            ];
        }

        if($onlyMe){
            return [
                'list' => array_values($list),
                'season_level' => $mySeasonTeam['level'],
            ];
        }
        //东西部前6名
        $rankList = [];
        foreach ($seasonTeamList as $seasonTeam) {
            if ($seasonTeam['rank'] > 10) {
                continue;
            }
            $rankList[$seasonTeam['division']][$seasonTeam['rank']] = [
                'player' => $showPlayerList[$seasonTeam['player_id']] ?? $showTeamList[$seasonTeam['team_id']],
            ];
        }

        return [
            'match_list' => $list,
            'bracket_list' => $bracketList,
            'rank_list' => $rankList,
            'season_level' => $mySeasonTeam['level'],
            'is_cross' => $this->levelIsCross($mySeasonTeam['level']),
        ];
    }

    /**
     * 季后赛赛程
     * @param $week
     * @param int $round
     */
    public function playoffSchedule($week, int $round = 0, $specMySeasonTeam = array()) {
        $period = $this->getRealPeriod($week);
        $mySeasonTeam = $specMySeasonTeam?$specMySeasonTeam:$this->getMySeasonTeam($period, ['team_id', 'season_id', 'level']);
        $seasonInfo = $this->redis->getSeasonInfo($mySeasonTeam['season_id'], ['level' ,'type']);
        $bracketList = $matchIds = [];
        if (!$round) {
            $divisions = [1, 2, 0];
            $rounds = [];
        } else {
            if ($round >= 4) {
                $round = 4;
                $divisions = [0];
            } else {
                $divisions = [1, 2];
            }
            $rounds = [$round];
        }

        foreach ($divisions as $division) {
            $roundMatchList = $this->redis->getPlayOffMatchList($mySeasonTeam['season_id'], $division, $rounds);
            foreach ($roundMatchList as $round => $roundMatchStr) {
                if (!$roundMatchStr) {
                    continue;
                }
                $roundMatches = json_decode($roundMatchStr, true);
                $bracketList[$division][$round] = $roundMatches;
                array_push($matchIds, ...$roundMatches);
            }
        }
        $seasonTeamIds = array_values($this->redis->getSeasonTeamList($mySeasonTeam['season_id']));
        $seasonTeams = $this->redis->getSeasonTeamInfoList($seasonTeamIds, ['player_id', 'team_id', 'npc_id', 'finally_rank', 'level']);
        list($showTeamList, $showPlayerList, $seasonTeamList) = $this->getTeamPlayer($mySeasonTeam['season_id'], $seasonTeams, $seasonTeamIds);
        $matchList = Redis('Match')->getMatchList($matchIds, ['host_id', 'guest_id', 'host_score', 'guest_score',
            'host_ability', 'guest_ability', 'start_time', 'status', 'round', 'report_id', 'is_fight', 'is_name_match']);
        $matchInfos = Redis('SeasonLink')->getMatchInfos(Model_User_Fight::FIGHT_TYPE_SEASON, $matchIds, ['heat']);
        $list = [];
        foreach ($matchList as $idx => $matchInfo) {
            $list[$matchIds[$idx]] = [
                'match_id' => $matchIds[$idx],
                'host_id' => $matchInfo['host_id'],
                'guest_id' => $matchInfo['guest_id'],
                'match_time' => $matchInfo['start_time'],
                'status' => $matchInfo['status'],
                'round' => (int)$matchInfo['round'],
                'host_rank' => $seasonTeamList[$matchInfo['host_id']]['finally_rank'],
                'guest_rank' => $seasonTeamList[$matchInfo['guest_id']]['finally_rank'],
                'report_id' => $matchInfo['report_id'],
                'is_fight' => (int)$matchInfo['is_fight'],
                'host_score' => (int)$matchInfo['host_score'],
                'guest_score' => (int)$matchInfo['guest_score'],
                'host_ability' => (int)$matchInfo['host_ability'],
                'guest_ability' => (int)$matchInfo['guest_ability'],
                'host_player' => $showPlayerList[$seasonTeamList[$matchInfo['host_id']]['player_id']] ?? $showTeamList[$seasonTeamList[$matchInfo['host_id']]['team_id']],
                'guest_player' => $showPlayerList[$seasonTeamList[$matchInfo['guest_id']]['player_id']] ?? $showTeamList[$seasonTeamList[$matchInfo['guest_id']]['team_id']],
                'heat'=>(int)$matchInfos[$idx]['heat'],
                'is_name_match'=>(int)$matchInfo['is_name_match'],
            ];
        }
        return [
            'match_list' => $list,
            'bracket_list' => $bracketList,
            'season_level' => $mySeasonTeam['level'],
            'is_cross' => $this->levelIsCross($mySeasonTeam['level']),
        ];
    }

    /**
     * 玩家附加赛详情
     */
    public function playInMatchDetail($specSeasonTeamId = 0) {
        $seasonTeamId = $specSeasonTeamId?$specSeasonTeamId:$this->redis->getPlayerSeasonTeam($this->uid, self::COMMON_TYPE, $this->period);
        if (!$seasonTeamId) {
            E(Constant_Status::SEASON_NOT_JOIN);
        }
        $fields = ['season_id', 'playin_match_id', 'player_id', 'rank', 'division', 'team_id', 'npc_id', 'level'];
        $seasonTeamInfo = $this->redis->getSeasonTeamInfo($seasonTeamId, $fields);
        if (!$seasonTeamInfo['playin_match_id']) {
            E(Constant_Status::PARAM_ERROR);
        }
        $seasonTeamInfo['id'] = $seasonTeamId;
        $seasonInfo = $this->redis->getSeasonInfo($seasonTeamInfo['season_id'], array('period', 'type', 'type_id', 'sub_type_id'));
        $deadlineNpcTmpId = 0;
        if($seasonInfo['type'] == self::SEASON_TYPE_DEADLINE){
            $staticDeadlineSeason = Static_Data::getDeadLineSeasonInfo($seasonInfo['type_id']);
            $deadlineNpcTmpId = $staticDeadlineSeason['npc_template_id'];
        }

        $matchInfo = Redis('Match')->getMatchInfo($seasonTeamInfo['playin_match_id'], ['host_id', 'guest_id',
            'host_score', 'guest_score', 'status', 'start_time', 'host_ability', 'guest_ability', 'report_id', 'is_fight', 'is_name_match', 'season_id']);
        if (!$matchInfo['host_id'] || !$matchInfo['guest_id']) {
            E(Constant_Status::DATA_EXPIRE);
        }

        if ($seasonTeamId == $matchInfo['host_id']) {
            $hostSeasonTeamInfo = $seasonTeamInfo;
            $guestSeasonTeamInfo = $this->redis->getSeasonTeamInfo($matchInfo['guest_id'], $fields);
            $guestSeasonTeamInfo['id'] = $matchInfo['guest_id'];
            $isHost = 1;
        } else {
            $guestSeasonTeamInfo = $seasonTeamInfo;
            $hostSeasonTeamInfo = $this->redis->getSeasonTeamInfo($matchInfo['host_id'], $fields);
            $hostSeasonTeamInfo['id'] = $matchInfo['host_id'];
            $isHost = 0;
        }

        $showPlayers = [];
        foreach ([$hostSeasonTeamInfo, $guestSeasonTeamInfo] as $seasonTeam) {
            if ($seasonTeam['player_id']) {
                $showInfo = $this->showPlayerInfo($seasonTeam['player_id'], array('season'=>$seasonInfo));
            } else {
                $seasonTeamLevelId = $seasonInfo['type'] == self::SEASON_TYPE_DEADLINE?$deadlineNpcTmpId:$seasonTeam['level'];
                $showInfo = $this->showTeamInfo($seasonInfo['type'], $seasonTeamLevelId, $seasonTeam['team_id'], $seasonTeam['npc_id']);
            }
            $showInfo['season_team_id'] = $seasonTeam['id'];
            $showPlayers[] = $showInfo;
        }

        return [
            'is_cross' => $this->levelIsCross($seasonTeamInfo['level']),
            'is_host' => $isHost,
            'host_info' => $showPlayers[0],
            'guest_info' => $showPlayers[1],
            'match_info' => [
                'id' => $seasonTeamInfo['playin_match_id'],
                'match_id' => $seasonTeamInfo['playin_match_id'],
                'host_score' => $matchInfo['host_score'],
                'host_ability' => $matchInfo['host_ability'],
                'guest_score' => $matchInfo['guest_score'],
                'guest_ability' => $matchInfo['guest_ability'],
                'status' => $matchInfo['status'],
                'is_fight' => $matchInfo['is_fight'],
                'report_id' => $matchInfo['report_id'],
                'start_time' => $matchInfo['start_time'],
                'is_name_match'=>(int)$matchInfo['is_name_match'],
            ],
        ];
    }

    /**
     * 玩家季后赛详情
     * @return array
     * @throws Exception
     */
    public function playoffMatchDetail($specSeasonTeamId = 0) {
        $seasonTeamId = $specSeasonTeamId?$specSeasonTeamId:$this->redis->getPlayerSeasonTeam($this->uid, self::COMMON_TYPE, $this->period);
        if (!$seasonTeamId) {
            E(Constant_Status::SEASON_NOT_JOIN);
        }
        $fields = ['season_id', 'playoff_match_id', 'player_id', 'rank', 'division', 'team_id', 'npc_id', 'level', 'season_id'];
        $seasonTeamInfo = $this->redis->getSeasonTeamInfo($seasonTeamId, $fields);
        if (!$seasonTeamInfo['playoff_match_id']) {
            E(Constant_Status::PARAM_ERROR);
        }
        $seasonTeamInfo['id'] = $seasonTeamId;
        $seasonInfo = $this->redis->getSeasonInfo($seasonTeamInfo['season_id'], array('type', 'type_id', 'sub_type_id', 'period'));
        $isCross = $deadlineNpcTmpId = 0;
        if($seasonInfo['type'] == self::COMMON_TYPE){
            $isCross = $this->levelIsCross($seasonTeamInfo['level']);
        }else if($seasonInfo['type'] == self::SEASON_TYPE_DEADLINE){
            $staticDeadlineSeason = Static_Data::getDeadLineSeasonInfo($seasonInfo['type_id']);
            $deadlineNpcTmpId = $staticDeadlineSeason['npc_template_id'];
            $isCross = $staticDeadlineSeason['is_cross'];
        }

        $bigMatchInfo = Redis('Match')->getMatchInfo($seasonTeamInfo['playoff_match_id'], ['host_id', 'guest_id', 'host_score', 'guest_score', 'matches']);
        if (!$bigMatchInfo['host_id'] || !$bigMatchInfo['guest_id']) {
            E(Constant_Status::DATA_EXPIRE);
        }

        $matchIds = json_decode($bigMatchInfo['matches'], true);
        $matches = Redis('Match')->getMatchList($matchIds, ['host_id', 'guest_id', 'host_ability', 'guest_ability', 'host_score', 'guest_score', 'status', 'start_time', 'report_id', 'is_fight', 'is_name_match']);
        foreach ($matches as $idx => &$match) {
            $match['id'] = $matchIds[$idx];
            $match['match_id'] = $matchIds[$idx];
            $match['is_fight'] = (int)$match['is_fight'];
            $match['is_name_match'] = (int)$match['is_name_match'];
        }

        if ($seasonTeamId == $bigMatchInfo['host_id']) {
            $hostSeasonTeamInfo = $seasonTeamInfo;
            $guestSeasonTeamInfo = $this->redis->getSeasonTeamInfo($bigMatchInfo['guest_id'], $fields);
            $guestSeasonTeamInfo['id'] = $bigMatchInfo['guest_id'];
            $isHost = 1;
        } else {
            $guestSeasonTeamInfo = $seasonTeamInfo;
            $hostSeasonTeamInfo = $this->redis->getSeasonTeamInfo($bigMatchInfo['host_id'], $fields);
            $hostSeasonTeamInfo['id'] = $bigMatchInfo['host_id'];
            $isHost = 0;
        }

        $showPlayers = [];
        foreach ([$hostSeasonTeamInfo, $guestSeasonTeamInfo] as $seasonTeam) {
            if ($seasonTeam['player_id']) {
                $showInfo = $this->showPlayerInfo($seasonTeam['player_id'], array('season'=>$seasonInfo));
            } else {
                $seasonTeamLevelId = $seasonInfo['type'] == self::SEASON_TYPE_DEADLINE?$deadlineNpcTmpId:$seasonTeam['level'];
                $showInfo = $this->showTeamInfo($seasonInfo['type'], $seasonTeamLevelId, $seasonTeam['team_id'], $seasonTeam['npc_id']);
            }
            $showInfo['season_team_id'] = $seasonTeam['id'];
            $showPlayers[] = $showInfo;
        }

        return [
            'is_cross' => $isCross,
            'is_host' => $isHost,
            'host_info' => $showPlayers[0],
            'guest_info' => $showPlayers[1],
            'match_info' => [
                'host_score' => $bigMatchInfo['host_score'],
                'guest_score' => $bigMatchInfo['guest_score'],
            ],
            'matches' => $matches,
        ];
    }

    /**
     * 季后赛小比分列表
     * @return array
     */
    public function playoffScoreList($bigMatchId) {
        $bigMatchInfo = Redis('Match')->getMatchInfo($bigMatchId, ['matches']);
        if (!$bigMatchInfo['matches']) {
            E(Constant_Status::PARAM_ERROR);
        }
        $matchIds = json_decode($bigMatchInfo['matches'], true);
        $matches = Redis('Match')->getMatchList($matchIds, ['host_id', 'guest_id', 'host_ability', 'guest_ability', 'host_score', 'guest_score', 'status', 'start_time', 'report_id', 'is_fight', 'is_name_match']);
        $matchExpireTime = tt_time() - Constant_Param::FIGHT_REPORT_EXPIRE_SECONDS;
        foreach ($matches as $idx => &$match) {
            $match['id'] = $matchIds[$idx];
            $match['match_id'] = $matchIds[$idx];
            if ($match['is_fight'] && $match['start_time'] < $matchExpireTime) {
                $match['is_fight'] = 0;
            }
            $match['is_name_match'] = (int)$match['is_name_match'];
        }
        return ['matches' => $matches];
    }


    /**
     * 统一展示比赛信息
     * @param $matchId
     * @return array
     */
    public function showMatchInfo($matchId, $extraInfo = []) {
        $matchInfo = Redis("Match")->getMatchInfo($matchId, ['host_id', 'guest_id', 'season_id', 'status', 'start_time', 'type', 'subtype', 'round', 'host_ability', 'guest_ability', 'host_score', 'guest_score','is_name_match','report_id','is_fight']);
        $seasonTeamIds = array($matchInfo['host_id'], $matchInfo['guest_id']);
        $seasonTeams = Redis("Season")->getSeasonTeamInfoList($seasonTeamIds, ['player_id', 'team_id', 'npc_id', 'join_time', 'level']);
        $seasonInfo = $this->redis->getSeasonInfo($matchInfo['season_id'], ['type']);
        list($showTeamList, $showPlayerList, $seasonTeamList) = M("User_Season")->getTeamPlayer($matchInfo['season_id'], $seasonTeams, $seasonTeamIds);
        $matchInfo['host_player'] = $showPlayerList[$seasonTeamList[$matchInfo['host_id']]['player_id']] ?? $showTeamList[$seasonTeamList[$matchInfo['host_id']]['team_id']];
        $matchInfo['guest_player'] = $showPlayerList[$seasonTeamList[$matchInfo['guest_id']]['player_id']] ?? $showTeamList[$seasonTeamList[$matchInfo['guest_id']]['team_id']];
        $matchInfo['match_id'] = $matchId;
        $matchInfo['season_level'] = $seasonTeams[0]['level'];
        if ($extraInfo) {
            $matchInfo = array_merge($matchInfo, $extraInfo);
        }
        return $matchInfo;
    }

    /**
     * 获取比赛状态
     * @param $matchId
     * @return array
     */
    public function getMatchStatus($matchId) {
        $matchExpireTime = tt_time() - Constant_Param::FIGHT_REPORT_EXPIRE_SECONDS;
        $matchInfo = Redis('Match')->getMatchInfo($matchId, ['status', 'start_time', 'report_id', 'is_fight']);
        if (($matchInfo['status'] > 1 && !$matchInfo['is_fight']) || (!empty($matchInfo['start_time']) && $matchInfo['start_time'] < $matchExpireTime)) {
            //比赛不允许再次观看，当已过期处理
            $matchInfo['status'] = 0;
            $matchInfo['report_id'] = 0;
        }
        return ['status' => (int)$matchInfo['status'], 'report_id' => (int)$matchInfo['report_id']];
    }

    /**
     * 比赛数据对比(战前比赛详情)
     * @param $matchId
     * @return array
     */
    public function matchDiff($matchId) {
        $matchInfo = Redis('Match')->getMatchInfo($matchId, ['host_id', 'guest_id', 'season_id', 'status', 'start_time', 'subtype']);
        if (!$matchInfo['host_id'] || !$matchInfo['guest_id']) {
            E(Constant_Status::PARAM_ERROR);
        }
        $seasonTeamIds = [$matchInfo['host_id'], $matchInfo['guest_id']];
        $seasonTeams = $this->redis->getSeasonTeamInfoList($seasonTeamIds, ['npc_id', 'player_id', 'team_id', 'division', 'rank', 'level']);
        $seasonInfo = $this->redis->getSeasonInfo($matchInfo['season_id'], ['type', 'type_id', 'sub_type_id', 'period']);
        $deadlineNpcTmpId = 0;

        $isCross = 0;
        if($seasonInfo['type'] == self::COMMON_TYPE){
            $isCross = $this->levelIsCross($seasonTeams[0]['level']);
        }else if($seasonInfo['type'] == self::SEASON_TYPE_DEADLINE){
            $staticDeadlineSeason = Static_Data::getDeadLineSeasonInfo($seasonInfo['type_id']);
            $deadlineNpcTmpId = $staticDeadlineSeason['npc_template_id'];
            $isCross = $staticDeadlineSeason['is_cross'];
        }
        $playerIds = [];
        $seasonTeamList = $showTeamInfoList = $seasonTeamPlayerIdList = $winLoseList = $tacticList = [];
        foreach ($seasonTeams as $idx => $seasonTeam) {
            $winLoseList[$seasonTeamIds[$idx]] = $this->redis->lRangeMatchStatistic($matchInfo['season_id'], $seasonTeamIds[$idx], self::DATA_STATIC_TYPE1);
            foreach ([self::DATA_STATIC_TYPE2, self::DATA_STATIC_TYPE3] as $type) {
                $tacticId = 0;
                $tacticIds = $this->redis->getMatchStatistic($matchInfo['season_id'], $seasonTeamIds[$idx], $type);
                if ($tacticIds) {
                    $tacticId = current($tacticIds);
                }
                $tacticList[$seasonTeamIds[$idx]][$type] = $tacticId;
            }
            $seasonTeamList[$seasonTeamIds[$idx]] = [
                'division' => $seasonTeam['division'],
                'rank' => $seasonTeam['rank'],
            ];
            if ($seasonTeam['player_id']) {
                $playerIds[] = $seasonTeam['player_id'];
                $seasonTeamPlayerIdList[$seasonTeam['player_id']] = $seasonTeamIds[$idx];
            } else {
                $seasonTeamLevelId = $seasonInfo['type'] == self::SEASON_TYPE_DEADLINE?$deadlineNpcTmpId:$seasonTeam['level'];
                $showTeamInfoList[$seasonTeamIds[$idx]] = $this->showTeamInfo($seasonInfo['type'], $seasonTeamLevelId, $seasonTeam['team_id'], $seasonTeam['npc_id']);
                $seasonTeamNpcInfo = Static_Data::getSeasonNpcInfo($seasonTeam['level'], $seasonTeam['team_id'], $seasonInfo['type']);
                $staticNpcInfo = Static_Data::getNpcInfo($seasonTeam['npc_id']);
                $npcLineup = M('User_Lineup')->getFightNPCLineup($seasonTeam['npc_id'], $staticNpcInfo, [], $seasonTeamNpcInfo['npc_float_attr_num']);
                $showTeamInfoList[$seasonTeamIds[$idx]]['lineup_cards'] = $npcLineup['list'];
                $showTeamInfoList[$seasonTeamIds[$idx]]['ability'] = $npcLineup['ability'];
            }
        }

        $playerInfos = $this->showPlayerInfoList($playerIds, Model_User_Lineup::LINEUP_TYPE_SEASON,Model_User_Lineup::LINEUP_SUBTYPE_COMMON, array('season'=>$seasonInfo));

        foreach ($playerInfos as $idx => $playerInfo) {
            $showLineupInfo = M('User_Lineup')->showLineupInfo($playerInfo['lineup_id'], [
                'ability' => $playerInfo['ability'],
                'giant_moment_card_id' => $playerInfo['giant_moment_card_id'],
                'giant_moment_card_skin_id' => $playerInfo['giant_moment_card_skin_id'],
                'giant_moment_card_skin_time' => $playerInfo['giant_moment_card_skin_time'],
            ]);
            $playerInfo['lineup_cards'] = $showLineupInfo['lineup_cards'];
            $playerInfo['coach'] = M('User_CoachLineup')->getFightCoach($playerInfo['lineup_id']);
            $showTeamInfoList[$seasonTeamPlayerIdList[$playerIds[$idx]]] = $playerInfo;
        }

        foreach ($showTeamInfoList as $seasonTeamId => &$showTeamInfo) {
            $showTeamInfo = array_merge($showTeamInfo, $seasonTeamList[$seasonTeamId]);
            $showTeamInfo['win_loses'] = $winLoseList[$seasonTeamId];
            $showTeamInfo['tactics'] = $tacticList[$seasonTeamId];

            $pCIds = $indexList = [];
            $index = 0;
            foreach ($showTeamInfo['lineup_cards'] as $idx => $lineupCard) {
                if(!empty($lineupCard['cards_id'])) {
                    $pCIds[] = $lineupCard['cards_id'];
                    $indexList[$idx] = $index;
                    ++$index;
                }
            }

            if($pCIds) {
                $dataInfos = $this->redis->getSeasonDataInfoList($matchInfo['season_id'], $seasonTeamId, 0, $pCIds,
                    ['games', 'score', 'rebounds', 'assists', 'steals', 'blocks']);
                foreach ($indexList as $idx => $index) {
                    $showTeamInfo['lineup_cards'][$idx]['match_data'] = $dataInfos[$index];
                }
            }
        }

        return [
            'fight_type' => Model_User_Fight::FIGHT_TYPE_SEASON,
            'fight_stage' => $matchInfo['subtype'],
            'start_time' => $matchInfo['start_time'],
            'host' => $showTeamInfoList[$matchInfo['host_id']],
            'guest' => $showTeamInfoList[$matchInfo['guest_id']],
            'is_cross' => $isCross,
        ];
    }

    /**
     * 获取实际批次号(周六后可能报名下赛季)
     * @param $week
     * @return int
     */
    private function getRealPeriod($week) {
        //如果是周六以后，可能是查看下赛季的数据
        if ($week >= 0) {
            $type = self::COMMON_TYPE;
            $periods = [$this->period];
            if (date('N') >= 6) {
                array_unshift($periods, tt_monday_date_format(1));
            }

            foreach ($periods as $period) {
                if ($this->checkJoin($period, $type)) {
                    return $period;
                }
            }
            return $this->period;
        }
        return tt_monday_date_format($week);
    }

    /**
     * 排行榜
     * @param int $division 1=东部 2=西部
     * @param $week
     * @return array[]
     * @throws Exception
     */
    public function rank($division, $week, $specMySeasonTeam = array()) {
        $period = $this->getRealPeriod($week);
        $mySeasonTeam = $specMySeasonTeam?$specMySeasonTeam:$this->getMySeasonTeam($period, ['season_id', 'create_time', 'level']);
        $seasonInfo = $this->redis->getSeasonInfo($mySeasonTeam['season_id'], ['type']);
        $staticTeamIds = Static_Data::getDivisionTeamList(Constant_Param::TEAM_TYPE_COMMON, $division);
        $seasonTeamIds = array_values($this->redis->getSeasonTeamList($mySeasonTeam['season_id'], $staticTeamIds));
        $seasonTeams = $this->redis->getSeasonTeamInfoList($seasonTeamIds, ['rank', 'win', 'lose', 'streak_win', 'player_id', 'team_id', 'npc_id', 'level']);

        array_multisort(array_column($seasonTeams, 'rank'), SORT_ASC, $seasonTeams);
        list($showTeamList, $showPlayerList, $seasonTeamList) = $this->getTeamPlayer($mySeasonTeam['season_id'], $seasonTeams, $seasonTeamIds);
        $list = [];
        foreach ($seasonTeams as $idx => $seasonTeam) {
            $list[] = [
                'rank' => $seasonTeam['rank'],
                'win' => $seasonTeam['win'],
                'lose' => $seasonTeam['lose'],
                'streak_win' => $seasonTeam['streak_win'],
                'player' => $showPlayerList[$seasonTeamList[$seasonTeamIds[$idx]]['player_id']] ?? $showTeamList[$seasonTeamList[$seasonTeamIds[$idx]]['team_id']],
            ];
        }

        return [
            'list' => $list,
            'is_cross' => $this->levelIsCross($mySeasonTeam['level']),
        ];
    }

    /**
     * 数据
     * @param $week
     * @param int $type 1=得分 2=三分 3=篮板 4=助攻 5=抢断 6=盖帽
     * @return array
     */
    public function data($week, int $type, $specMySeasonTeam = array()) {
        $period = $this->getRealPeriod($week);;
        $mySeasonTeam = $specMySeasonTeam ?$specMySeasonTeam:$this->getMySeasonTeam($period, ['season_id', 'level']);
        $cardIds = $this->redis->getSeasonDataList($mySeasonTeam['season_id'], $type, self::DATA_RANK_LIMIT);

        $seasonTeamCardsList = $idx = [];
        foreach ($cardIds as $cardsIdStr) {
            list($cardsId, $seasonTeamId) = explode('|', $cardsIdStr);
            $seasonTeamCardsList[$seasonTeamId][] = $cardsId;
            $idx[] = [$seasonTeamId, $cardsId];
        }

        //games 总出场次数
        //totals 总出手次数
        //hits 总命中次数
        $fields = ['show_player', 'show_card', 'games'];
        if($type == Model_User_Honor::HONOR_TYPE_SCORE_NO1) {
            $fields = ['show_player', 'show_card', 'games', 'totals', 'hits'];
        } else if($type == Model_User_Honor::HONOR_TYPE_THREE_POINT_NO1) {
            $fields = ['show_player', 'show_card', 'games', 'three_times', 'three_hit_times'];
        }
        $fields[] = self::DATA_TYPE_FIELDS[$type];

        $tmpList = [];
        foreach ($seasonTeamCardsList as $seasonTeamId => $cardIds) {
            $dataInfos = $this->redis->getSeasonDataInfoList($mySeasonTeam['season_id'], $seasonTeamId, 0, $cardIds, $fields);
            foreach ($dataInfos as $k => $item) {
                $item['scores'] = $item[self::DATA_TYPE_FIELDS[$type]];
                if ($type == Model_User_Honor::HONOR_TYPE_THREE_POINT_NO1) {
                    $item['totals'] = $item['three_times'];
                    $item['hits'] = $item['scores'];
                    unset($item['three_times']);
                }
                unset($item[self::DATA_TYPE_FIELDS[$type]]);
                $item['show_card'] = json_decode($item['show_card'], true);
                $item['show_card']['id'] = $cardIds[$k];
                $item['show_player'] = json_decode($item['show_player'], true);
                $tmpList[$seasonTeamId][$cardIds[$k]] = $item;
            }
        }

        $list = [];
        foreach ($idx as $ids) {
            $list[] = $tmpList[$ids[0]][$ids[1]];
        }

        return [
            'list' => $list,
            'is_cross' => $this->levelIsCross($mySeasonTeam['level']),
        ];
    }

    /**
     * 联赛冠军
     * @return array
     */
    public function champion($seasonId) {
        $seasonInfo = $this->redis->getSeasonInfo($seasonId, ['champion', 'mid_champion', 'type']);
        if(!$seasonInfo['champion']) {
            E(Constant_Status::DATA_EXPIRE);
        }
        $champion = json_decode($seasonInfo['champion'], true);
        $seasonTeamInfo = $this->redis->getSeasonTeamInfo($champion['season_team_id'], ['honor']);
        $champion['honor'] = (int)$seasonTeamInfo['honor'];

        $midPlayer = array();
        $midHonor = 0;
        if(!empty($seasonInfo['mid_champion'])){
            $midChampionSeason = $this->redis->getSeasonTeamInfo($seasonInfo['mid_champion'], array('player_id', 'team_id', 'npc_id', 'level', 'mid_honor'));
            if(!empty($midChampionSeason['player_id'])){
                $midPlayer = $this->showPlayerInfo($midChampionSeason['player_id']);
            }else{
                $midPlayer = $this->showTeamInfo($seasonInfo['type'], $midChampionSeason['level'], $midChampionSeason['team_id'], $midChampionSeason['npc_id']);
            }
            $midPlayer['season_level'] = $midChampionSeason['level'];
            $midHonor = (int)$midChampionSeason['mid_honor'];
        }
        $champion['mid_honor'] = $midHonor;
        $champion['mid_season'] = $midPlayer;
        return $champion;
    }

    /**
     * 荣誉列表
     * @param $seasonId
     * @param $honorTypes
     * @return array[]
     */
    public function getHonorList($seasonId, $honorTypes) {
        $list = [];
        //lingking image = ''
        $currPlayer = Redis('Player')->getPlayerById($this->uid, ['channel']);
        foreach ($honorTypes as $honorType) {
            if ($honorType == Model_User_Honor::HONOR_TYPE_CHAMPION) {
                $seasonInfo = $this->redis->getSeasonInfo($seasonId, ['champion']);
                $honorList = [];
                if ($seasonInfo['champion']) {
                    $champion = json_decode($seasonInfo['champion'], true);
                    if(!empty($champion['image']) && $currPlayer['channel'] == 'linking'){
                        $champion['image'] = '';
                    }
                    $championSeasonTeam = $this->redis->getSeasonTeamInfo($champion['season_team_id'], ['player_id']);
                    $honorList = [[
                        'snap_player' => json_encode($champion['snap_player']), //前端自己转
                        'player_id' => $championSeasonTeam['player_id'],
                        'snap_card' => '',
                        'score' => 0,
                    ]];
                }
            } else {
                $poss = $this->redis->getSeasonHonorList($seasonId, $honorType);
                $honorList = $this->redis->getSeasonHonors($seasonId, $honorType, $poss, ['player_id', 'snap_player', 'snap_card', 'score']);
            }
            foreach ($honorList as &$honor) {
                $honor['type'] = $honorType;
                $honor['is_self'] = false;
                if ($honor['player_id'] == $this->uid) {
                    $honor['is_self'] = true;
                }
                if(!empty($honor['snap_player']['image']) && $currPlayer['channel'] == 'linking'){
                    $honor['snap_player']['image'] = '';
                }
                unset($honor['player_id']);
            }
            $list[$honorType] = $honorList;
        }
        return [
            'list' => $list,
        ];
    }

    /**
     * 历史记录
     * @return array
     */
    public function history($type = 0, $seasonType = self::COMMON_TYPE) {
        $limit = 10;
        $minPeriod = tt_monday_date_format(-$limit);
        $list = [];
        //取最近10个赛季的数据
        $seasonTeamList = $this->redis->getPlayerSeasonList($this->uid, $seasonType, 0, $limit - 1);
        if($seasonTeamList) {
            $periods = $seasonTeamIds = [];
            foreach ($seasonTeamList as $period => $seasonTeamId) {
                //已经过期的不展示
                if($seasonType == self::SEASON_TYPE_DEADLINE){
                    list($period, $deadlineSeasonId) = explode(':',$period);
                }
                if ($period < $minPeriod) {
                    continue;
                }
                $periods[] = $period;
                $seasonTeamIds[] = $seasonTeamId;
            }

            $seasonTeams = $this->redis->getSeasonTeamInfoList($seasonTeamIds, ['win', 'lose', 'division', 'level', 'out_stage', 'out_round', 'honor', 'season_id', 'mid_out_round','mid_win','mid_lose','mid_group_rank', 'mid_honor']);
            $seasonIds = [];
            foreach ($seasonTeams as $idx => $seasonTeam) {
                $seasonIds[$idx] = $seasonTeam['season_id'];
            }
            $seasons = $this->redis->getSeasonInfoList($seasonIds, ['playoff_time', 'period', 'mid_playoff_time', 'type' ,'type_id','sub_type_id']);
            foreach ($seasonTeams as $idx => $seasonTeam) {
                //季中赛
                if($type == self::SUB_STAGE_TYPE_101){
                    //未结束的赛季不展示
                    if(empty($seasons[$idx]['mid_playoff_time'])) {
                        continue;
                    }
                    $tmp = [
                        'season_id' => $seasonTeam['season_id'],
                        'start_time' => strtotime($periods[$idx]),
                        'win' => $seasonTeam['mid_win'],
                        'lose' => $seasonTeam['mid_lose'],
                        'division' => $seasonTeam['division'],
                        'level' => $seasonTeam['level'],
                        'out_round' => $seasonTeam['mid_out_round'],
                        'group_rank'=>$seasonTeam['mid_group_rank'],
                        'honor'=>(int)$seasonTeam['mid_honor'],
                    ];
                }else{
                    //联赛
                    //未结束的赛季不展示
                    if(empty($seasons[$idx]['playoff_time'])) {
                        continue;
                    }
                    $tmp = [
                        'season_id' => $seasonTeam['season_id'],
                        'start_time' => strtotime($periods[$idx]),
                        'win' => $seasonTeam['win'],
                        'lose' => $seasonTeam['lose'],
                        'division' => $seasonTeam['division'],
                        'level' => $seasonTeam['level'],
                        'out_stage' => $seasonTeam['out_stage'],
                        'out_round' => $seasonTeam['out_round'],
                        'honor' => $seasonTeam['honor'],
                    ];
                    //限时联赛积分
                    if($seasonType == self::SEASON_TYPE_DEADLINE){
                        $tmp['score'] =  (int)$seasonTeam['mid_honor'];
                        $deadlineSeason = Static_Data::getDeadLineSeasonInfo($seasons[$idx]['type_id']);
                        $tmp['title'] = $deadlineSeason['title'];
                        $tmp['season_team_id'] = (int)$seasonTeamIds[$idx];
                    }
                }
                $list[] = $tmp;
            }
        }

        return [
            'num' => $limit,
            'list' => $list,
        ];
    }

    /**
     * @param $week
     * 任务奖励（挑战奖励+常规赛奖励+季后赛奖励）
     */
    public function taskReward($week, $specMySeasonTeam = array(), $seasonInfo = array()) {
        //本周或上周才有奖励数据
        $period = tt_monday_date_format($week);
        $mySeasonTeam = $specMySeasonTeam?$specMySeasonTeam:$this->getMySeasonTeam($period, ['season_id', 'mid_out_round','mid_group_rank','mid_player_win','mid_player_lose']);
        $seasonInfo = $seasonInfo?$seasonInfo:$this->redis->getSeasonInfo($mySeasonTeam['season_id'], ['level', 'mid_group_time','mid_round','type','type_id', 'sub_type_id']);
        $dateRewardTypes = [Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN, Constant_Param::SEASON_REWARD_TYPE_DAILY_FAIL, Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN_UNDERDOG, Constant_Param::SEASON_REWARD_TYPE_DAILY_BUZZER_BEATER, Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN_OVER_TIME];
        $rewardTypes = [Constant_Param::SEASON_REWARD_TYPE_WIN_TIMES, Constant_Param::SEASON_REWARD_TYPE_PLAYOFF_ROUND];
        if($seasonInfo['type'] == self::COMMON_TYPE){
            $rewardTypes = array_merge($rewardTypes, [
                Constant_Param::SEASON_REWARD_TYPE_ALLSTAR_SQUAD,
                Constant_Param::SEASON_REWARD_TYPE_ALLSTAR_LINEUP,
                Constant_Param::SEASON_REWARD_TYPE_ALLSTAR_VOTE,
                Constant_Param::SEASON_REWARD_TYPE_ALLSTAR_NAME,
                Constant_Param::SEASON_REWARD_TYPE_ALLSTAR_WIN,
                Constant_Param::SEASON_REWARD_TYPE_MID_SEASON_GROUP_WIN, Constant_Param::SEASON_REWARD_TYPE_MID_SEASON_GROUP_FIRST,
                Constant_Param::SEASON_REWARD_TYPE_MID_SEASON_PLAYOFF_WIN, Constant_Param::SEASON_REWARD_TYPE_MID_SEASON_NO_FAIL]);
        }
        $playerRewards = $this->redis->getSeasonRewards($seasonInfo['type'], $seasonInfo['type_id'], $seasonInfo['sub_type_id'] ,$period, $this->uid, $rewardTypes, ['num']);

        $seasonTypeId = $seasonInfo['level'];
        if($seasonInfo['type']  == self::SEASON_TYPE_DEADLINE){
            $staticDeadlineSeason = Static_Data::getDeadLineSeasonInfo($seasonInfo['type_id']);
            $seasonTypeId = $staticDeadlineSeason['reward_template_id'];
        }
        $dateRewardIds = $dateList = [];
        foreach ($dateRewardTypes as $dateRewardType) {
            $dateSeasonRewardList = Static_Data::getSeasonRewardList($seasonTypeId, $dateRewardType, $seasonInfo['type']);
            foreach ($dateSeasonRewardList as $seasonReward) {
                $rewardDetail = Static_Data::getRewardDetailInfo($seasonReward['reward_detail_id']);
                $seasonReward['reward_info'] = tt_get_view_rewards($rewardDetail['awards']);
                $dateList[] = $seasonReward;
            }
            array_push($dateRewardIds, ...array_keys($dateSeasonRewardList));
        }

        $date = date('Ymd');
        $datePlayerSeason = $this->redis->getSeasonDate($seasonInfo['type'], $seasonInfo['type_id'], $seasonInfo['sub_type_id'], $date, $this->uid, ['win', 'lose', 'win_underdog', 'win_buzzer_beater', 'win_over_time']);
        if ($week > 0) {
            $datePlayerRewards = [];
            $datePlayerSeason['win'] = $datePlayerSeason['lose'] = $datePlayerSeason['win_underdog'] = $datePlayerSeason['win_buzzer_beater'] = $datePlayerSeason['win_over_time'] = 0;
            foreach ($dateRewardIds as $idx => $dateRewardId) {
                $datePlayerRewards[$idx] = [
                    'reward_times' => 0,
                ];
            }
        } else {
            $datePlayerRewards = $this->redis->getSeasonRewardDates($seasonInfo['type'], $seasonInfo['type_id'], $seasonInfo['sub_type_id'], $date, $this->uid, $dateRewardIds, ['reward_times']);
        }
        $playerRewardList = $datePlayerRewardList = [];
        foreach ($datePlayerRewards as $idx => $playerReward) {
            $datePlayerRewardList[$dateRewardIds[$idx]] = $playerReward;
        }
        foreach ($playerRewards as $idx => $playerReward) {
            $playerRewardList[$rewardTypes[$idx]] = $playerReward;
        }
        $list = $rewardIds = [];
        foreach ($rewardTypes as $rewardType) {
            $seasonRewardList = Static_Data::getSeasonRewardList($seasonTypeId, $rewardType, $seasonInfo['type']);
            foreach ($seasonRewardList as &$seasonReward) {
                $rewardDetail = Static_Data::getRewardDetailInfo($seasonReward['reward_detail_id']);
                $seasonReward['reward_info'] = tt_get_view_rewards($rewardDetail['awards']);
                $rewardIds[] = $seasonReward['id'];
            }
            $list[$rewardType] = array_values($seasonRewardList);
        }
        $playerRewardPeriods = $this->redis->getSeasonRewardPeriods($seasonInfo['type'], $seasonInfo['type_id'], $seasonInfo['sub_type_id'],$period, $this->uid, $rewardIds, ['reward_time']);
        foreach ($playerRewardPeriods as $idx => $playerRewardPeriod) {
            $playerRewardList['list'][$rewardIds[$idx]] = $playerRewardPeriod;
        }

        // 为每日奖励列表标注领取状态并排序：can_receive=1可领取置顶，can_receive=2已领取置底
        $dateTypeFieldMap = [
            Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN => 'win',
            Constant_Param::SEASON_REWARD_TYPE_DAILY_FAIL => 'lose',
            Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN_UNDERDOG => 'win_underdog',
            Constant_Param::SEASON_REWARD_TYPE_DAILY_BUZZER_BEATER => 'win_buzzer_beater',
            Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN_OVER_TIME => 'win_over_time',
        ];
        foreach ($dateList as &$dateItem) {
            $field = $dateTypeFieldMap[$dateItem['reward_type']] ?? '';
            $playerNum = (int)($datePlayerSeason[$field] ?? 0);
            $rewardedTimes = (int)($datePlayerRewardList[$dateItem['id']]['reward_times'] ?? 0);
            $totalTimes = $dateItem['num'] > 0 ? (int)floor($playerNum / $dateItem['num']) : 0;
            if ($totalTimes > $rewardedTimes) {
                $dateItem['can_receive'] = 1; // 可领取
            } else {
                $dateItem['can_receive'] = $rewardedTimes > 0 ? 2 : 0; // 已领取/不可领取
            }
        }
        unset($dateItem);
        usort($dateList, function($a, $b) {
            return $a['can_receive'] == $b['can_receive'] ? 0 : ($a['can_receive'] == 1 ? -1 : ($b['can_receive'] == 1 ? 1 : ($a['can_receive'] == 2 ? 1 : -1)));
        });

        // 为其他奖励列表标注领取状态并排序
        foreach ($list as $rewardType => &$typeList) {
            foreach ($typeList as &$item) {
                $playerNum = (int)($playerRewardList[$rewardType]['num'] ?? 0);
                $isReceived = !empty($playerRewardList['list'][$item['id']]['reward_time']);
                if ($isReceived) {
                    $item['can_receive'] = 2; // 已领取
                } elseif ($playerNum >= $item['num']) {
                    $item['can_receive'] = 1; // 可领取
                } else {
                    $item['can_receive'] = 0; // 不可领取
                }
            }
            unset($item);
            usort($typeList, function($a, $b) {
                return $a['can_receive'] == $b['can_receive'] ? 0 : ($a['can_receive'] == 1 ? -1 : ($b['can_receive'] == 1 ? 1 : ($a['can_receive'] == 2 ? 1 : -1)));
            });
        }
        unset($typeList);

        return [
            'date_list' => $dateList,
            'date_player_reward_list' => $datePlayerRewardList,
            'date_player' => $datePlayerSeason,
            'list' => $list,
            'player_reward_list' => $playerRewardList,
        ];
    }

    /**
     * 领取赛季奖励
     * @param $id
     * @param $week
     * @return array
     * @throws Exception
     */
    public function receiveTaskReward($id, $week, $specMySeasonTeam = array()) {
        $this->addLock();
        $period = tt_monday_date_format($week);
        $mySeasonTeam = $specMySeasonTeam?$specMySeasonTeam:$this->getMySeasonTeam($period, ['season_id']);
        $seasonInfo = $this->redis->getSeasonInfo($mySeasonTeam['season_id'], ['level', 'allstar_stage', 'type', 'type_id', 'sub_type_id']);
        $seasonRewardInfo = Static_Data::getSeasonRewardInfo($id);
        if(empty($seasonRewardInfo['season_type']) || $seasonRewardInfo['season_type'] != $seasonInfo['type']){
            E(Constant_Status::PARAM_ERROR);
        }
        if($seasonInfo['type'] == self::SEASON_TYPE_DEADLINE){
            $staticDeadlineSeason = Static_Data::getDeadLineSeasonInfo($seasonInfo['type_id']);
            if($staticDeadlineSeason['reward_template_id'] != $seasonRewardInfo['season_level']) {
               E(Constant_Status::PARAM_ERROR);
            }
        }else{
            if($seasonInfo['level'] != $seasonRewardInfo['season_level']) {
                E(Constant_Status::PARAM_ERROR);
            }
        }

        $multiple = 1;
        //连胜连败可以倍数领取
        if(in_array($seasonRewardInfo['reward_type'], [Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN, Constant_Param::SEASON_REWARD_TYPE_DAILY_FAIL, Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN_UNDERDOG, Constant_Param::SEASON_REWARD_TYPE_DAILY_BUZZER_BEATER, Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN_OVER_TIME])) {
            $date = date('Ymd');
            if($seasonRewardInfo['reward_type'] == Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN) {
                $field = 'win';
            } else if($seasonRewardInfo['reward_type'] == Constant_Param::SEASON_REWARD_TYPE_DAILY_FAIL){
                $field = 'lose';
            }else if($seasonRewardInfo['reward_type'] == Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN_UNDERDOG){
                $field = 'win_underdog';
            }else if($seasonRewardInfo['reward_type'] == Constant_Param::SEASON_REWARD_TYPE_DAILY_BUZZER_BEATER){
                $field = 'win_buzzer_beater';
            }else if($seasonRewardInfo['reward_type'] == Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN_OVER_TIME){
                $field = 'win_over_time';
            }else{
                E(Constant_Status::PARAM_ERROR);
            }
            $datePlayerSeasonReward = [];
            if ($week > 0) {
                $datePlayerSeason['win'] = $datePlayerSeason['lose'] = $datePlayerSeasonReward['reward_times'] = 0;
            } else {
                $datePlayerSeason = $this->redis->getSeasonDate($seasonInfo['type'],$seasonInfo['type_id'],$seasonInfo['sub_type_id'],$date, $this->uid, ['win', 'lose', 'win_underdog', 'win_buzzer_beater', 'win_over_time']);
                $datePlayerSeasonReward = $this->redis->getSeasonRewardDate($seasonInfo['type'],$seasonInfo['type_id'],$seasonInfo['sub_type_id'], $date, $this->uid, $id, ['reward_times']);
                $datePlayerSeasonReward['reward_times'] = (int)$datePlayerSeasonReward['reward_times'];
            }
            $totalTimes = (int)((int)$datePlayerSeason[$field] / $seasonRewardInfo['num']);
            if ($totalTimes <= $datePlayerSeasonReward['reward_times']) {
                E(Constant_Status::PARAM_ERROR);
            }
            $multiple = $totalTimes - $datePlayerSeasonReward['reward_times'];
            $this->redis->setSeasonRewardDate($seasonInfo['type'],$seasonInfo['type_id'],$seasonInfo['sub_type_id'], $date, $this->uid, $id, ['reward_times' => (int)$datePlayerSeasonReward['reward_times'] + $multiple], 86400 * 2);
        } else {
            $playerSeasonRewardPeriod = $this->redis->getSeasonRewardPeriod($seasonInfo['type'],$seasonInfo['type_id'],$seasonInfo['sub_type_id'], $period, $this->uid, $id, ['reward_time']);
            if ($playerSeasonRewardPeriod['reward_time']) {
                E(Constant_Status::PARAM_ERROR);
            }
            $playerSeasonReward = $this->redis->getSeasonReward($seasonInfo['type'],$seasonInfo['type_id'],$seasonInfo['sub_type_id'],$period, $this->uid, $seasonRewardInfo['reward_type'], ['num']);
            if ($playerSeasonReward['num'] < $seasonRewardInfo['num']) {
                E(Constant_Status::PARAM_ERROR);
            }
            $nowTime = tt_time();
            $this->redis->setSeasonRewardPeriod($seasonInfo['type'],$seasonInfo['type_id'],$seasonInfo['sub_type_id'], $period, $this->uid, $id, ['reward_time' => $nowTime], self::EXPIRE_TIME);
        }
        $rewardDetail = Static_Data::getRewardDetailInfo($seasonRewardInfo['reward_detail_id']);
        tt_reward_to_exchange($rewardDetail['awards'], $exchange, $multiple);
        $exchangeResult = M('User_Player')->exchange($exchange);

        //更新赛季红点
        if($seasonInfo['type'] == self::SEASON_TYPE_DEADLINE){
            //限时联赛红点
            M('User_Flag')->triggerFlag($this->uid, 'deadlineSeason', [
                'period' => $period,
                'season_info' => $seasonInfo
            ]);
        }else{
            M('User_Flag')->triggerFlag($this->uid, 'season', [
                'period' => $period,
                'season_info' => $seasonInfo
            ]);
        }

        return [
            'exchange' => $exchangeResult,
            'add_times' => $multiple,
        ];
    }

    /**
     * 一键领取所有可领取的赛季任务奖励
     * @param $week
     * @return array
     * @throws Exception
     */
    public function receiveAllTaskReward($week) {
        $this->addLock();
        $period = tt_monday_date_format($week);
        $mySeasonTeam = $this->getMySeasonTeam($period, ['season_id', 'mid_out_round', 'mid_group_rank', 'mid_player_win', 'mid_player_lose']);
        $seasonInfo = $this->redis->getSeasonInfo($mySeasonTeam['season_id'], ['level', 'mid_group_time', 'mid_round', 'type', 'type_id', 'sub_type_id']);

        $dateRewardTypes = [Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN, Constant_Param::SEASON_REWARD_TYPE_DAILY_FAIL, Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN_UNDERDOG, Constant_Param::SEASON_REWARD_TYPE_DAILY_BUZZER_BEATER, Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN_OVER_TIME];
        $rewardTypes = [Constant_Param::SEASON_REWARD_TYPE_WIN_TIMES, Constant_Param::SEASON_REWARD_TYPE_PLAYOFF_ROUND];
        if ($seasonInfo['type'] == self::COMMON_TYPE) {
            $rewardTypes = array_merge($rewardTypes, [
                Constant_Param::SEASON_REWARD_TYPE_ALLSTAR_SQUAD,
                Constant_Param::SEASON_REWARD_TYPE_ALLSTAR_LINEUP,
                Constant_Param::SEASON_REWARD_TYPE_ALLSTAR_VOTE,
                Constant_Param::SEASON_REWARD_TYPE_ALLSTAR_NAME,
                Constant_Param::SEASON_REWARD_TYPE_ALLSTAR_WIN,
                Constant_Param::SEASON_REWARD_TYPE_MID_SEASON_GROUP_WIN, Constant_Param::SEASON_REWARD_TYPE_MID_SEASON_GROUP_FIRST,
                Constant_Param::SEASON_REWARD_TYPE_MID_SEASON_PLAYOFF_WIN, Constant_Param::SEASON_REWARD_TYPE_MID_SEASON_NO_FAIL]);
        }

        $seasonTypeId = $seasonInfo['level'];
        if ($seasonInfo['type'] == self::SEASON_TYPE_DEADLINE) {
            $staticDeadlineSeason = Static_Data::getDeadLineSeasonInfo($seasonInfo['type_id']);
            $seasonTypeId = $staticDeadlineSeason['reward_template_id'];
        }

        $date = date('Ymd');
        $exchange = [];
        $receivedIds = [];

        // 一键领取每日奖励（连胜/连败等，支持倍数领取）
        if ($week <= 0) {
            $dateTypeFieldMap = [
                Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN => 'win',
                Constant_Param::SEASON_REWARD_TYPE_DAILY_FAIL => 'lose',
                Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN_UNDERDOG => 'win_underdog',
                Constant_Param::SEASON_REWARD_TYPE_DAILY_BUZZER_BEATER => 'win_buzzer_beater',
                Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN_OVER_TIME => 'win_over_time',
            ];
            $datePlayerSeason = $this->redis->getSeasonDate($seasonInfo['type'], $seasonInfo['type_id'], $seasonInfo['sub_type_id'], $date, $this->uid, ['win', 'lose', 'win_underdog', 'win_buzzer_beater', 'win_over_time']);
            foreach ($dateRewardTypes as $dateRewardType) {
                $dateSeasonRewardList = Static_Data::getSeasonRewardList($seasonTypeId, $dateRewardType, $seasonInfo['type']);
                $dateRewardIds = array_keys($dateSeasonRewardList);
                $datePlayerRewards = $this->redis->getSeasonRewardDates($seasonInfo['type'], $seasonInfo['type_id'], $seasonInfo['sub_type_id'], $date, $this->uid, $dateRewardIds, ['reward_times']);
                $field = $dateTypeFieldMap[$dateRewardType] ?? '';
                $playerNum = (int)($datePlayerSeason[$field] ?? 0);
                foreach ($dateSeasonRewardList as $idx => $seasonReward) {
                    $rewardedTimes = (int)($datePlayerRewards[array_search($idx, $dateRewardIds)]['reward_times'] ?? 0);
                    $totalTimes = $seasonReward['num'] > 0 ? (int)floor($playerNum / $seasonReward['num']) : 0;
                    if ($totalTimes <= $rewardedTimes) {
                        continue;
                    }
                    $multiple = $totalTimes - $rewardedTimes;
                    $this->redis->setSeasonRewardDate($seasonInfo['type'], $seasonInfo['type_id'], $seasonInfo['sub_type_id'], $date, $this->uid, $idx, ['reward_times' => $rewardedTimes + $multiple], 86400 * 2);
                    $rewardDetail = Static_Data::getRewardDetailInfo($seasonReward['reward_detail_id']);
                    tt_reward_to_exchange($rewardDetail['awards'], $exchange, $multiple);
                    $receivedIds[] = $idx;
                }
            }
        }

        // 一键领取其他类型奖励（周期奖励）
        $playerRewards = $this->redis->getSeasonRewards($seasonInfo['type'], $seasonInfo['type_id'], $seasonInfo['sub_type_id'], $period, $this->uid, $rewardTypes, ['num']);
        $playerRewardList = [];
        foreach ($playerRewards as $idx => $playerReward) {
            $playerRewardList[$rewardTypes[$idx]] = $playerReward;
        }
        $rewardIds = [];
        $rewardIdTypeMap = [];
        foreach ($rewardTypes as $rewardType) {
            $seasonRewardList = Static_Data::getSeasonRewardList($seasonTypeId, $rewardType, $seasonInfo['type']);
            foreach ($seasonRewardList as $seasonReward) {
                $rewardIds[] = $seasonReward['id'];
                $rewardIdTypeMap[$seasonReward['id']] = ['rewardType' => $rewardType, 'info' => $seasonReward];
            }
        }
        $playerRewardPeriods = $this->redis->getSeasonRewardPeriods($seasonInfo['type'], $seasonInfo['type_id'], $seasonInfo['sub_type_id'], $period, $this->uid, $rewardIds, ['reward_time']);
        $nowTime = tt_time();
        foreach ($rewardIds as $periodIdx => $rewardId) {
            $playerRewardPeriod = $playerRewardPeriods[$periodIdx];
            if (!empty($playerRewardPeriod['reward_time'])) {
                continue; // 已领取
            }
            $rewardType = $rewardIdTypeMap[$rewardId]['rewardType'];
            $seasonRewardInfo = $rewardIdTypeMap[$rewardId]['info'];
            $playerNum = (int)($playerRewardList[$rewardType]['num'] ?? 0);
            if ($playerNum < $seasonRewardInfo['num']) {
                continue; // 条件未达成
            }
            $this->redis->setSeasonRewardPeriod($seasonInfo['type'], $seasonInfo['type_id'], $seasonInfo['sub_type_id'], $period, $this->uid, $rewardId, ['reward_time' => $nowTime], self::EXPIRE_TIME);
            $rewardDetail = Static_Data::getRewardDetailInfo($seasonRewardInfo['reward_detail_id']);
            tt_reward_to_exchange($rewardDetail['awards'], $exchange);
            $receivedIds[] = $rewardId;
        }

        if (empty($receivedIds)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $exchangeResult = M('User_Player')->exchange($exchange);

        // 更新赛季红点
        if ($seasonInfo['type'] == self::SEASON_TYPE_DEADLINE) {
            M('User_Flag')->triggerFlag($this->uid, 'deadlineSeason', [
                'period' => $period,
                'season_info' => $seasonInfo
            ]);
        } else {
            M('User_Flag')->triggerFlag($this->uid, 'season', [
                'period' => $period,
                'season_info' => $seasonInfo
            ]);
        }

        return [
            'exchange' => $exchangeResult,
            'received_ids' => $receivedIds,
        ];
    }

        /**
     * 一键领取所有可领取的球员荣誉奖励
     * @param $week
     * @return array
     * @throws Exception
     */
    public function receiveAllHonorReward($week) {
        $this->addLock();
        $period = tt_monday_date_format($week);
        $mySeasonTeam = $this->getMySeasonTeam($period, ['season_id']);
        $seasonInfo = $this->redis->getSeasonInfo($mySeasonTeam['season_id'], ['level', 'type', 'type_id', 'sub_type_id']);
        $honorRewardList = Static_Data::getSeasonRewardList($seasonInfo['level'], Constant_Param::SEASON_REWARD_TYPE_MEMBER_HONOR);
        $rewardIds = $honorTypes = $indexList = [];
        $index = 0;
        foreach ($honorRewardList as $honorRewardId => $honorReward) {
            $rewardIds[] = $honorRewardId;
            $honorTypes[] = $honorReward['num'];
            $indexList[$honorRewardId] = $index;
            ++$index;
        }
        $playerRewardPeriods = $this->redis->getSeasonRewardPeriods($seasonInfo['type'], $seasonInfo['type_id'], $seasonInfo['sub_type_id'], $period, $this->uid, $rewardIds, ['reward_time']);
        $playerSeasonHonors = $this->redis->getPlayerSeasonHonors($this->uid, $period, $honorTypes, ['num']);
        $nowTime = tt_time();
        $exchange = [];
        $receivedIds = [];
        foreach ($honorRewardList as $honorRewardId => $honorReward) {
            $idx = $indexList[$honorRewardId];
            if (!empty($playerRewardPeriods[$idx]['reward_time'])) {
                continue; // 已领取
            }
            if (empty($playerSeasonHonors[$idx]['num'])) {
                continue; // 未获得该荣誉
            }
            $this->redis->setSeasonRewardPeriod($seasonInfo['type'], $seasonInfo['type_id'], $seasonInfo['sub_type_id'], $period, $this->uid, $honorRewardId, ['reward_time' => $nowTime], self::EXPIRE_TIME);
            $rewardDetail = Static_Data::getRewardDetailInfo($honorReward['reward_detail_id']);
            tt_reward_to_exchange($rewardDetail['awards'], $exchange);
            $receivedIds[] = $honorRewardId;
        }
        if (empty($receivedIds)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $exchangeResult = M('User_Player')->exchange($exchange);
        M('User_Flag')->triggerFlag($this->uid, 'season', [
            'period' => $period,
            'season_info' => $seasonInfo
        ]);
        return [
            'exchange' => $exchangeResult,
            'received_ids' => $receivedIds,
        ];
    }


    /**
     * 赛季球员荣誉列表
     * @return array[]
     * @throws Exception
     */
    public function honorReward($week) {
        $period = $this->getRealPeriod($week);
        $mySeasonTeam = $this->getMySeasonTeam($period, ['season_id']);
        $seasonInfo = $this->redis->getSeasonInfo($mySeasonTeam['season_id'], ['level', 'type', 'type_id', 'sub_type_id']);
        $honorRewardList = Static_Data::getSeasonRewardList($seasonInfo['level'], Constant_Param::SEASON_REWARD_TYPE_MEMBER_HONOR);
        $rewardIds = $honorTypes = $indexList = [];
        $index = 0;
        foreach ($honorRewardList as $honorRewardId => $honorReward) {
            $rewardIds[] = $honorRewardId;
            $honorTypes[] = $honorReward['num'];
            $indexList[$honorRewardId] = $index;
            ++$index;
        }

        $playerRewardPeriods = $this->redis->getSeasonRewardPeriods($seasonInfo['type'],$seasonInfo['type_id'],$seasonInfo['sub_type_id'],$period, $this->uid, $rewardIds, ['reward_time']);
        $playerSeasonHonors = $this->redis->getPlayerSeasonHonors($this->uid, $period, $honorTypes, ['num']);
        $list = [];
        foreach ($honorRewardList as $honorRewardId => $honorReward) {
            $rewardDetail = Static_Data::getRewardDetailInfo($honorReward['reward_detail_id']);
            $rewardInfo = tt_get_view_rewards($rewardDetail['awards']);
            $list[] = [
                'id' => $honorRewardId,
                'type' => $honorReward['num'],
                'title' => $honorReward['title'],
                'reward_info' => $rewardInfo,
                'is_received' => !empty($playerRewardPeriods[$indexList[$honorRewardId]]['reward_time']) ? 1 : 0,
                'is_have' => !empty($playerSeasonHonors[$indexList[$honorRewardId]]['num']) ? 1 : 0,
            ];
        }
        return [
            'list' => $list
        ];
    }

    /**
     * 领取荣誉奖励
     * @param $id
     * @param $week
     * @return array
     * @throws Exception
     */
    public function receiveHonorReward($id, $week) {
        $this->addLock();
        $period = tt_monday_date_format($week);
        $mySeasonTeam = $this->getMySeasonTeam($period, ['season_id']);
        $seasonInfo = $this->redis->getSeasonInfo($mySeasonTeam['season_id'], ['level', 'allstar_stage','type', 'type_id', 'sub_type_id']);
        $seasonRewardInfo = Static_Data::getSeasonRewardInfo($id);
        if($seasonInfo['level'] != $seasonRewardInfo['season_level']) {
            E(Constant_Status::PARAM_ERROR);
        }
        $playerRewardPeriod = $this->redis->getSeasonRewardPeriod($seasonInfo['type'], $seasonInfo['type_id'], $seasonInfo['sub_type_id'], $period, $this->uid, $id, ['reward_time']);
        if($playerRewardPeriod['reward_time']) {
            E(Constant_Status::PARAM_ERROR);
        }
        $playerSeasonHonor = $this->redis->getPlayerSeasonHonor($this->uid, $period, $seasonRewardInfo['num'], ['num']);
        if (!$playerSeasonHonor['num']) {
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        $this->redis->setSeasonRewardPeriod($seasonInfo['type'], $seasonInfo['type_id'], $seasonInfo['sub_type_id'],$period, $this->uid, $id, ['reward_time' => $nowTime], self::EXPIRE_TIME);
        $rewardDetail = Static_Data::getRewardDetailInfo($seasonRewardInfo['reward_detail_id']);
        tt_reward_to_exchange($rewardDetail['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        //更新赛季红点
        M('User_Flag')->triggerFlag($this->uid, 'season', [
            'period' => $period,
            'season_info' => $seasonInfo
        ]);
        return [
            'exchange' => $exchangeResult,
        ];
    }

    /**
     * 段位奖励
     * @param $level
     * @return array[]
     * @throws Exception
     */
    public function levelReward($level, $seasonType = Model_User_Season::COMMON_TYPE) {
        $rewardTypeList = array(Constant_Param::SEASON_REWARD_TYPE_SEASON_REWARD, Constant_Param::SEASON_REWARD_TYPE_MID_SEASON_REWARD);
        if($seasonType == Model_User_Season::COMMON_TYPE){
            if (empty($level)) {
                $level = $this->getLevel($this->uid);
            }
        }

        $rewardLevelId = $level;
        //限时联赛，使用模板奖励id
        if($seasonType == Model_User_Season::SEASON_TYPE_DEADLINE){
            $rewardTypeList = array(Constant_Param::SEASON_REWARD_TYPE_SEASON_REWARD);
            $staticDeadlineSeason = Static_Data::getDeadLineSeasonInfo($level);
            $rewardLevelId = $staticDeadlineSeason['reward_template_id'];
        }

        $list = [];
        //联赛 + 季中赛
        foreach ($rewardTypeList as $rewardType){
            $list[$rewardType] = array();
            $rewardList = Static_Data::getSeasonRewardList($rewardLevelId, $rewardType, $seasonType);
            foreach ($rewardList as $seasonReward) {
                $rewardDetail = Static_Data::getRewardDetailInfo($seasonReward['reward_detail_id']);
                $seasonReward['reward_info'] = tt_get_view_rewards($rewardDetail['awards']);
                $list[$rewardType][] = $seasonReward;
            }
        }
        return [
            'list' => $list,
            'level' => $level,
        ];
    }

    /**
     * 比赛任务定时器
     * @return bool
     * @throws Exception
     */
    public function cronSeasonFightTask() {
        $period = $this->period;
        $ttl = 600;
        $lockKey = 'LOCK:SEASON_FIGHT_TASK:'.$period;
        if (!$this->redis->addLock($lockKey, $ttl, false)) {
            return false;
        }
        $endTime = tt_time();

        $seasonInfos = [];
        $seasonIds = $this->redis->getSeasonList($period);
        $periodSeasonInfos = $this->redis->getSeasonInfoList($seasonIds, ['level', 'regular_time', 'playin_time', 'playoff_time', 'playin_round', 'playoff_round', 'mid_round', 'mid_end_time', 'type']);

        foreach ($periodSeasonInfos as $idx => $seasonInfo) {
            if ($seasonInfo['playoff_time']) {
                //季后赛已经结束
                continue;
            }
            $seasonInfo['id'] = $seasonIds[$idx];
            $seasonInfos[] = $seasonInfo;
        }

        if (!$seasonInfos) {
            return false;
        }
        array_multisort(array_column($seasonInfos, 'level'), SORT_DESC, $seasonInfos);

        foreach ($seasonInfos as $seasonInfo) {
            $seasonId = $seasonInfo['id'];
            $stage = 0;
            $fightMatchIds = [];
            $teamNextMatches = [];
            if (!$seasonInfo['regular_time']) {
                //常规赛未结束
                $fightMatchIds = $this->redis->getMatchStatusListByTime($seasonId, self::MATCH_STATUS_1, 0, $endTime);
                if ($fightMatchIds) {
                    $matches = Redis('Match')->getMatchList($fightMatchIds, ['subtype', 'status', 'start_time', 'host_id', 'guest_id']);
                    foreach ($matches as $mIdx => $matchInfo) {
                        if ($matchInfo['subtype'] == self::SUB_STAGE_TYPE_4) {
                            continue;
                        }
                        foreach ([$matchInfo['host_id'], $matchInfo['guest_id']] as $seasonTeamId) {
                            if (!isset($teamNextMatches[$seasonTeamId])) {
                                $nextTeamMatchList = $this->redis->getTeamMatchList($seasonTeamId, $endTime + 1, '+inf', 1, true);
                                if ($nextTeamMatchList) {
                                    $teamNextMatches[$seasonTeamId] = current($nextTeamMatchList);
                                }
                            }
                        }
                    }
                }

                $stage = self::SUB_STAGE_TYPE_1;
            } else if (!$seasonInfo['playin_time'] && $seasonInfo['playin_round']) {
                //附加赛未结束
                $stage = self::SUB_STAGE_TYPE_2;
                foreach ([1, 2] as $division) {
                    $roundMatch = $this->redis->getPlayInMatchList($seasonId, $division, [$seasonInfo['playin_round']]);
                    $roundMatches = json_decode($roundMatch[$seasonInfo['playin_round']], true);
                    $matches = Redis('Match')->getMatchList($roundMatches, ['status', 'start_time', 'host_id', 'guest_id']);
                    foreach ($matches as $mIdx => $matchInfo) {
                        //未开赛的比赛加入比赛列表
                        if ($matchInfo['status'] == self::MATCH_STATUS_1 && $matchInfo['start_time'] <= $endTime) {
                            $fightMatchIds[] = $roundMatches[$mIdx];
                        }
                        //下场比赛时间
                        if ($matchInfo['start_time'] > $endTime) {
                            foreach ([$matchInfo['host_id'], $matchInfo['guest_id']] as $seasonTeamId) {
                                if (!isset($teamNextMatches[$seasonTeamId])) {
                                    $teamNextMatches[$seasonTeamId] = $matchInfo['start_time'];
                                }
                            }
                        }
                    }
                }
            } else if ($seasonInfo['playoff_round']) {
                //季后赛未结束
                $stage = self::SUB_STAGE_TYPE_3;
                $divisions = [1, 2];
                if ($seasonInfo['playoff_round'] == 4) {
                    $divisions = [0];
                }
                foreach ($divisions as $division) {
                    $roundMatch = $this->redis->getPlayoffMatchList($seasonId, $division, [$seasonInfo['playoff_round']]);
                    if (!$roundMatch[$seasonInfo['playoff_round']]) {
                        echo "季后赛对阵信息找不到：", ' season_id:'.$seasonId, ' division:'.$division, ' round:'.$seasonInfo['playoff_round'], PHP_EOL;
                        continue;
                    }

                    $roundBigMatches = json_decode($roundMatch[$seasonInfo['playoff_round']], true);
                    $bigMatches = Redis('Match')->getMatchList($roundBigMatches, ['matches']);
                    foreach ($bigMatches as $bigMatchInfo) {
                        $scoreMatchIds = json_decode($bigMatchInfo['matches'], true);
                        $matches = Redis('Match')->getMatchList($scoreMatchIds, ['status', 'start_time', 'host_id', 'guest_id']);
                        foreach ($matches as $mIdx => $matchInfo) {
                            //未开赛的比赛加入比赛列表
                            if ($matchInfo['status'] == self::MATCH_STATUS_1 && $matchInfo['start_time'] <= $endTime) {
                                $fightMatchIds[] = $scoreMatchIds[$mIdx];
                            }

                            //下场比赛时间
                            if ($matchInfo['start_time'] > $endTime) {
                                foreach ([$matchInfo['host_id'], $matchInfo['guest_id']] as $seasonTeamId) {
                                    if (!isset($teamNextMatches[$seasonTeamId])) {
                                        $teamNextMatches[$seasonTeamId] = $matchInfo['start_time'];
                                    }
                                }
                            }
                        }
                    }
                }
            }

            if ($fightMatchIds) {
                Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_FIGHT, $seasonId, 'seasonFight', [
                    'season_id' => $seasonId, 'stage' => $stage, 'match_ids' => $fightMatchIds, 'level' => $seasonInfo['level']]);
                Redis()->commitMulti();
            }

            if ($teamNextMatches) {
                foreach ($teamNextMatches as $seasonTeamId => $nextMatchTime) {
                    $this->redis->setSeasonTeamInfo($seasonTeamId, ['match_time' => $nextMatchTime]);
                }
                Redis()->commitMulti();
            }

            //季中赛(周四五六)
            if(date('N') >= 4){
                //已结束
                if(!empty($seasonInfo['mid_end_time'])){
                    continue;
                }
                //只有普通联赛才有季中赛比赛
                if($seasonInfo['type'] != self::COMMON_TYPE){
                    continue;
                }
                $midFightMatchIds = [];
                $midRound = !empty($seasonInfo['mid_round'])?$seasonInfo['mid_round']:1;
                $midStage = $midRound > 1?self::SUB_STAGE_TYPE_102:self::SUB_STAGE_TYPE_101;
                $midRoundMatchList = $this->redis->getMidMatchList($seasonId, $midRound);
                $midMatches = Redis('Match')->getMatchList($midRoundMatchList, ['status', 'start_time']);
                foreach ($midMatches as $index => $midMatchInfo) {
                    //未开赛的比赛加入比赛列表
                    if ($midMatchInfo['status'] == self::MATCH_STATUS_1 && $midMatchInfo['start_time'] <= $endTime) {
                        $midFightMatchIds[] = $midRoundMatchList[$index];
                    }
                }
                if ($midFightMatchIds) {
                    Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_FIGHT, $seasonId, 'seasonFight', [
                        'season_id' => $seasonId, 'stage' => $midStage, 'match_ids' => $midFightMatchIds, 'level' => $seasonInfo['level']]);
                    Redis()->commitMulti();
                }
            }
        }
        Redis()->delLock($lockKey);
        Redis('Period')->setPeriodInfo($period, ['season_fight_time' => $endTime], self::EXPIRE_TIME);
        Redis()->commitMulti();
        return true;
    }

    /**
     * 常规赛比赛结束检测
     * @return bool
     */
    public function cronSeasonFinishCheck() {
        $dateN = date('N');
        if ($dateN != 6) {
            return false;
        }

        //周六常规赛21:45最后一场比赛
        $dateH = date('H');
        if ($dateH < 22) {
            return false;
        }

        $seasonIds = $this->redis->getSeasonList($this->period);
        foreach ($seasonIds as $seasonId) {
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SEASON, $seasonId, 'seasonFinish',
                [
                    'period' => $this->period,
                    'stage' => self::STAGE_TYPE_1,
                    'season_id' => $seasonId
                ]);
            Redis()->commitMulti();
        }
        return true;
    }

    /**
     * 比赛战斗触发
     * @param $seasonId
     * @param $matchIds
     * @return void
     * @throws Exception
     */
    public function queueSeasonFight($seasonId, $matchIds, $seasonLevel = 0) {
        $nowTime = tt_time();
        $count = C('DAEMON.services.queue_fight');
        $seasonInfo = $this->redis->getSeasonInfo($seasonId, ['period']);
        $matches = Redis('Match')->getMatchList($matchIds, ['status', 'start_time', 'is_host_win', 'host_id', 'guest_id', 'type', 'subtype', 'add_group_time']);
        $seasonTeamIdList = [];
        $matchList = $starMatchList = [];
        foreach ($matches as $idx => $matchInfo) {
            if ($matchInfo['add_group_time']) {
                continue;
            }

            if ($matchInfo['subtype'] == self::SUB_STAGE_TYPE_4) {
                $starMatchList[$matchIds[$idx]] = $matchInfo;
            } else {
                $seasonTeamIdList[$matchInfo['host_id']] = $matchInfo['host_id'];
                $seasonTeamIdList[$matchInfo['guest_id']] = $matchInfo['guest_id'];
                $matchList[$matchIds[$idx]] = $matchInfo;
            }
        }

        if ($seasonTeamIdList) {
            $seasonTeamIds = array_values($seasonTeamIdList);
            $seasonTeams = $this->redis->getSeasonTeamInfoList($seasonTeamIds, ['team_id', 'player_id', 'join_time']);
            $playerList = $joinList = [];
            foreach ($seasonTeams as $idx => $seasonTeam) {
                $seasonTeamId = $seasonTeamIds[$idx];
                $playerList[$seasonTeamId] = $seasonTeam['player_id'];
                $joinList[$seasonTeamId] = $seasonTeam['join_time'];
            }

            foreach ($matchList as $matchId => $matchInfo) {
                $hostPlayerId = $playerList[$matchInfo['host_id']];
                if($matchInfo['start_time'] <= $joinList[$matchInfo['host_id']]) {
                    //加入之前的比赛都算机器人
                    $hostPlayerId = 0;
                }

                $guestPlayerId = $playerList[$matchInfo['guest_id']];
                if($matchInfo['start_time'] <= $joinList[$matchInfo['guest_id']]) {
                    //加入之前的比赛都算机器人
                    $guestPlayerId = 0;
                }

                $playerInfoList = [];
                foreach ([$hostPlayerId, $guestPlayerId] as $playerId) {
                    if ($playerId) {
                        $playerInfoList[$playerId] = [];
                    }
                }
                
                if ($playerInfoList) {
                    $playerIds = array_keys($playerInfoList);
                    $playerInfos = Redis('Player')->getPlayers($playerIds, ['online_time', 'vip', 'expire_time']);
                    foreach ($playerInfos as $pIdx => $playerInfo) {
                        $playerInfoList[$playerIds[$pIdx]] = $playerInfo;
                        //更新玩家最近战斗赛季
                        if($matchInfo['type'] == Model_User_Fight::FIGHT_TYPE_SEASON && $matchInfo['subtype'] == self::SUB_STAGE_TYPE_1){
                            Redis('Season')->setPlayerSeasonInfo($playerIds[$pIdx], self::COMMON_TYPE, array('last_fight_period' => $seasonInfo['period']), $playerInfo['expire_time']);
                        }
                    }
                }

                //赛季模式Lv1段位（仅常规赛），对阵双方离线超过48小时，直接产出结果，无战报
                $unactivated = 0;
                if (!$matchInfo['add_group_time'] && $matchInfo['type'] == Model_User_Fight::FIGHT_TYPE_SEASON && $matchInfo['subtype'] == self::SUB_STAGE_TYPE_1) {
                    if ($hostPlayerId && $guestPlayerId) {
                        $this->staticData();
                        if (!empty(self::$tmpStaticData['params']['newcomer_activate_space'])) {
                            $unactivated = 1;
                            foreach ($playerInfoList as $playerId => $playerInfo) {
                                if (!($nowTime - $playerInfo['online_time'] > self::$tmpStaticData['params']['newcomer_activate_space'])) {
                                    $unactivated = 0;
                                    break;
                                }
                            }

                            if ($unactivated) {
                                $hostPlayerId = $guestPlayerId = 0;
                            }
                        }
                    }
                }

                Redis('Match')->setMatchInfo($matchId, [
                    'add_group_time' => $nowTime,
                    'host_player_id' => $hostPlayerId,
                    'guest_player_id' => $guestPlayerId,
                    'unactivated' => $unactivated,
                ]);

                //对用户做优先级区分(是否在线 vip等级)
                $online = $vip = 0;
                if (!$matchInfo['add_group_time'] && $seasonLevel > 1) {
                    foreach ($playerInfoList as $playerId => $playerInfo) {
                        $vip = max($vip, $playerInfo['vip']);
                        if (abs($nowTime - $playerInfo['online_time']) <= 120) {
                            $online = 1;
                        }
                    }
                }

                $sort = (999 - ($online * 100 + $vip)) * 10 + 1;

                Redis('Match')->addGroupMatchLive(Model_User_Fight::FIGHT_TYPE_SEASON, $matchId % $count, $matchId, $matchInfo['start_time'] + floatval('0.'.$sort));
                $this->redis->delMatchStatusList($seasonId, self::MATCH_STATUS_1, $matchId);
                foreach ([$matchInfo['host_id'], $matchInfo['guest_id']] as $seasonTeamId) {
                    $this->redis->delTeamMatchList($seasonTeamId, $matchId);
                }
                Redis()->commitMulti();
            }
        }

        //赛季全明星
        if ($starMatchList) {
            foreach ($starMatchList as $matchId => $matchInfo) {
                Redis('Match')->addGroupMatchLive(Model_User_Fight::FIGHT_TYPE_SEASON, $matchId % $count, $matchId, $matchInfo['start_time']);
                $this->redis->delMatchStatusList($seasonId, self::MATCH_STATUS_1, $matchId);
                Redis()->commitMulti();
            }
        }

        Redis()->commitMulti();
    }

    /**
     * @param $matchInfo
     * @return array
     * @throws Exception
     */
    private function getMatchTeamInfos($matchInfo) {
        $seasonTeamInfos = $this->redis->getSeasonTeamInfoList([$matchInfo['host_id'], $matchInfo['guest_id']], ['npc_id', 'division', 'rank', 'team_id', 'level']);
        $seasonInfo = $this->redis->getSeasonInfo($matchInfo['season_id'], array('period', 'type', 'type_id'));
        $deadlineNpcTmpId = 0;
        if($seasonInfo['type'] == self::SEASON_TYPE_DEADLINE){
            $staticDeadlineSeason = Static_Data::getDeadLineSeasonInfo($seasonInfo['type_id']);
            $deadlineNpcTmpId = $staticDeadlineSeason['npc_template_id'];
        }
        $lineups = $showInfos = [];
        foreach ([$matchInfo['host_player_id'], $matchInfo['guest_player_id']] as $idx => $playerId) {
            $lineupId = $npcId = 0;
            if ($playerId) {
                if($seasonInfo['type'] == self::SEASON_TYPE_DEADLINE){
                    $playerDeadlineLeaguePeriodInfo = Redis('DeadlineSeason')->getPlayerDeadlinePeriodInfo($playerId, $seasonInfo['period'], $seasonInfo['type_id'], array('lineup_id'));
                    $lineupId = $playerDeadlineLeaguePeriodInfo['lineup_id'];
                }else{
                    $lineupId = M('User_Lineup')->getLineupIdByType($playerId, Model_User_Lineup::LINEUP_TYPE_SEASON, Model_User_Lineup::LINEUP_SUBTYPE_COMMON);
                }
                $showInfo = $this->showPlayerInfo($playerId, $seasonTeamInfos[$idx]);
            } else {
                $npcId = $seasonTeamInfos[$idx]['npc_id'];
                $seasonTeamLevelId = $seasonInfo['type'] == self::SEASON_TYPE_DEADLINE?$deadlineNpcTmpId:$seasonTeamInfos[$idx]['level'];
                $showInfo = $this->showTeamInfo($seasonInfo['type'], $seasonTeamLevelId, $seasonTeamInfos[$idx]['team_id'], $seasonTeamInfos[$idx]['npc_id'], $seasonTeamInfos[$idx]);
            }
            $lineups[] = [$lineupId, $npcId];
            $showInfos[] = $showInfo;
        }
        return [$showInfos, $lineups];
    }

    /**
     * 获取通知玩家id
     * @param $playerIds
     * @return array
     */
    private function getNotifyPlayerIds($playerIds) {
        $notifyPlayerIds = [];
        foreach ($playerIds as $playerId) {
            //走完新手引导的玩家才提示
            $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($playerId, ['guide_time']);
            if ($playerExtra['guide_time']) {
                $notifyPlayerIds[] = $playerId;
            }
        }
        return $notifyPlayerIds;
    }

    /**
     * 段位是否跨服
     * @param $seasonLevel
     * @return int
     */
    private function levelIsCross($seasonLevel) {
        $staticSeasonLevel = Static_Data::getSeasonLevelInfo($seasonLevel);
        return (int)$staticSeasonLevel['is_cross'];
    }

    /**
     * 比赛从未开赛更新到直播中
     * @param $fightResult
     * @param $matchInfo
     * @param $updateMatchInfo
     * @return void
     */
    public function fightStatus1($fightResult, &$matchInfo, &$updateMatchInfo) {
        $matchInfo['report_id'] = $fightResult['report_id'];
        $updateMatchInfo['report_id'] = $fightResult['report_id'];
        $updateMatchInfo['host_ability'] = $fightResult['host_ability'];
        $updateMatchInfo['host_fight_ability'] = $fightResult['host_fight_ability'];
        $updateMatchInfo['guest_ability'] = $fightResult['guest_ability'];
        $updateMatchInfo['guest_fight_ability'] = $fightResult['guest_fight_ability'];
        $updateMatchInfo['host_score'] = 0;
        $updateMatchInfo['guest_score'] = 0;
        $updateMatchInfo['host_offense_tactic'] = $fightResult['host_offense_tactic'];
        $updateMatchInfo['host_defense_tactic'] = $fightResult['host_defense_tactic'];
        $updateMatchInfo['guest_offense_tactic'] = $fightResult['guest_offense_tactic'];
        $updateMatchInfo['guest_defense_tactic'] = $fightResult['guest_defense_tactic'];
    }

    /**
     * 比赛直播中更新比分
     * @param $matchInfo
     * @param $updateMatchInfo
     * @param $nowTime
     * @param $status
     * @param $hostScore
     * @param $guestScore
     * @param $isFight
     * @param $pidStr
     * @return void
     */
    public function fightStatus2($matchInfo, &$updateMatchInfo, $nowTime, $status, $hostScore, $guestScore, $isFight, $pidStr = '') {
        //比赛数据推送
        try {
            tt_api_post('updateMatchLive', [
                'report_id' => (int)$matchInfo['report_id'],
                'match_type' => Model_User_Fight::FIGHT_TYPE_SEASON,
                'match_id' => $matchInfo['id'],
                'server_id' => (int)(C('APP_INFO.server_id')),
                'player_ids' => $pidStr,
                'match_time' => $matchInfo['start_time'],
                'host_score' => $hostScore,
                'guest_score' => $guestScore,
                'is_fight' => (bool)$isFight,
                'subtype' => $matchInfo['subtype'],
                'status' => $status
            ]);
        } catch (Exception $e) {

        }

        $updateMatchInfo['status'] = $status;
        $updateMatchInfo['host_score'] = $hostScore;
        $updateMatchInfo['guest_score'] = $guestScore;
        $updateMatchInfo['update_time'] = $nowTime;
        $updateMatchInfo['is_fight'] = $isFight;
    }


    /**
     * 计划任务执行战报触发和比分更新
     */
    public function cronGetFightResult() {
        $count = C('DAEMON.services.queue_fight');
        for ($mod = 0; $mod < $count; $mod++) {
            //确定未进入季后赛发放赛季奖励
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_FIGHT, $mod, 'seasonFightResult', [
                'group' => $mod, 'period' => $this->period]);
            Redis()->commitMulti();
        }
    }

    /**
     * 定时获取比赛结果
     */
    public function queueFightResult($period, $groupMod) {
        $ttl = 1800;
        $lockKey = 'LOCK:SEASON_FIGHT:'.$period.':'.$groupMod;
        if (!$this->addLock($lockKey, $ttl, false)) {
            return false;
        }

        //RPC清理工作
        $this->period = $period;
        M('User_Fight')->destroy();

        $nowTime = tt_time();

        $matchLiveList = Redis('Match')->getGroupMatchLiveList(Model_User_Fight::FIGHT_TYPE_SEASON, $groupMod);
        //战斗保护
        $protectParam = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FIGHT_PROTECT, true);
        foreach ($matchLiveList as $matchId) {
            $matchInfo = Redis('Match')->getMatchInfo($matchId, ['status', 'season_id', 'subtype', 'is_host_win',
                'start_time', 'host_id', 'guest_id', 'host_player_id', 'guest_player_id', 'is_rise', 'match_pid',
                'division', 'round', 'report_id', 'host_offense_tactic', 'host_defense_tactic', 'guest_offense_tactic',
                'guest_defense_tactic', 'host_num', 'guest_num', 'division','host_ability','guest_ability']);

            if(empty($matchInfo['status'])){
                continue;
            }

            if ($matchInfo['status'] > self::MATCH_STATUS_1) {
                continue;
            }

            if ($matchInfo['start_time'] > $nowTime) {
                continue;
            }

            if ($matchInfo['report_id']) {
                continue;
            }

            $matchInfo['id'] = $matchId;
            $updateMatchInfo = [];
            //赛季季中赛淘汰赛的半决赛和决赛失去主场优势 by 王云飞 @ 2023-08-18
            $noHomeAdvantage = false;
            $isFight = false;
            $protectInfo = array();
            $seasonInfo = $this->redis->getSeasonInfo($matchInfo['season_id'], array('level', 'type', 'type_id', 'sub_type_id'));

            if ($matchInfo['subtype'] == self::SUB_STAGE_TYPE_4) {
                $isFight = true;
            }
            if (!(!$matchInfo['host_player_id'] && !$matchInfo['guest_player_id'])) {
                $isFight = true;
                if ($matchInfo['subtype'] == self::SUB_STAGE_TYPE_102 && $matchInfo['round'] >= 3) {
                    $noHomeAdvantage = true;
                }

                //普通联赛：实习段位比赛（常规、季后赛附加赛季中赛），无视战力保护玩家3场
                if ($seasonInfo['type'] == self::COMMON_TYPE && !empty($protectParam[Model_User_Fight::FIGHT_TYPE_SEASON]['level']) && $seasonInfo['level'] <= $protectParam[Model_User_Fight::FIGHT_TYPE_SEASON]['level'] && (!$matchInfo['host_player_id'] || !$matchInfo['guest_player_id'])) {
                    //只保护玩家(0=不保护 1=保护主队 2=保护客队)
                    if ($matchInfo['host_player_id'] && !$matchInfo['guest_player_id']) {
                        $protectInfo = array(
                            'protect_side' => 1,
                            'protect_num' => $protectParam[Model_User_Fight::FIGHT_TYPE_SEASON]['num'],
                        );
                    } else if (!$matchInfo['host_player_id'] && $matchInfo['guest_player_id']) {
                        $protectInfo = array(
                            'protect_side' => 2,
                            'protect_num' => $protectParam[Model_User_Fight::FIGHT_TYPE_SEASON]['num'],
                        );
                    }
                }
            }

            if ($isFight) {
                //触发比赛
                $fightStage = $matchInfo['subtype'];
                if ($matchInfo['round'] == 4) {
                    //战报总决赛LOGO
                    $fightStage = 105;
                }

                try {
                    if ($matchInfo['subtype'] == self::SUB_STAGE_TYPE_4) {
                        $fightResult = M('User_SeasonAllStar')->fight($matchInfo['season_id'], $seasonInfo['level'], $fightStage, $matchId);
                    } else {
                        list($showInfos, $lineups) = $this->getMatchTeamInfos($matchInfo);
                        $fightResult = M('User_Fight')->fight(Model_User_Fight::FIGHT_TYPE_SEASON, $fightStage, $lineups[0], $lineups[1], $showInfos[0], $showInfos[1], $noHomeAdvantage, $matchId, $protectInfo);
                    }
                    if (!$fightResult) {
                        continue;
                    }
                } catch (Exception $e) {
                    continue;
                }

                $this->fightStatus1($fightResult, $matchInfo, $updateMatchInfo);
            }

            //比赛延迟日志记录
            $this->redis->setMatchDelayList(1, $matchId, $matchInfo['start_time'], $nowTime - $matchInfo['start_time'], 86400);

            //加入到积分更新列表
            $this->redis->setMatchStatusList($matchInfo['season_id'], self::MATCH_STATUS_2, [$matchId => $matchInfo['start_time']], self::EXPIRE_TIME);

            if ($updateMatchInfo) {
                Redis('Match')->setMatchInfo($matchId, $updateMatchInfo, self::EXPIRE_TIME);
            }
            Redis()->commitMulti();
        }

        Redis()->delLock($lockKey);
        Redis()->commitMulti();
        return true;
    }

    /**
     * 赛季战报
     * @param $seasonReport
     * @param $playerIds
     * @param $nowTime
     * @param $expireTime
     * @param $playerExpireTimeList
     * @return void
     */
    private function setSeasonReport($seasonReport, $playerIds, $nowTime, $expireTime, $playerExpireTimeList) {
        $seasonReportId = $this->redis->getNewSeasonReportId();
        foreach ($playerIds as $playerId) {
            $this->redis->setSeasonReport($seasonReportId, $seasonReport, $expireTime);
            $this->redis->addSeasonReportList($playerId, $seasonReportId, $nowTime, $expireTime);

            M('User_Flag')->triggerSetFlag(array('season_report' => 1), $playerId);
            Redis('Flag')->setPlayerFlagTime($playerId, ['season_report_add' => $nowTime], $playerExpireTimeList[$playerId]);
        }
    }

    /**
     * @param $period
     * @param array $fields
     * @return array|bool|int|string
     * @throws Exception
     */
    private function getMySeasonTeam($period, array $fields) {
        $seasonTeamId = $this->redis->getPlayerSeasonTeam($this->uid, self::COMMON_TYPE, $period);
        if (!$seasonTeamId) {
            E(Constant_Status::SEASON_NOT_JOIN);
        }
        $seasonTeam = $this->redis->getSeasonTeamInfo($seasonTeamId, $fields);
        if (!$seasonTeam['season_id']) {
            E(Constant_Status::DATA_EXPIRE);
        }
        $seasonTeam['id'] = $seasonTeamId;
        return $seasonTeam;
    }

    /**
     * 赛程列表格式化
     * @param $seasonId
     * @param $period
     * @param $scheduleList
     * @param $myTeamId
     * @param array $isFinish
     * @return array
     */
    private function formatSchedule($seasonId, $period, $scheduleList, $myTeamId, $isFinish = false, $selectDay = 0) {
        if (!$scheduleList) {
            return [];
        }
        $startTime = strtotime($period);
        $schedules = array_keys($scheduleList);
        $matchIdList = $this->redis->getMatchList($seasonId, $schedules);
        $matchIds = array_values($matchIdList);
        $seasonTeamIds = array_values($this->redis->getSeasonTeamList($seasonId));
        $seasonTeams = $this->redis->getSeasonTeamInfoList($seasonTeamIds, ['player_id', 'team_id', 'npc_id', 'join_time', 'rank', 'level']);
        $seasonInfo = $this->redis->getSeasonInfo($seasonId, ['type', 'type_id', 'sub_type_id']);
        list($showTeamList, $showPlayerList, $seasonTeamList) = $this->getTeamPlayer($seasonId, $seasonTeams, $seasonTeamIds);

        $matchList = Redis('Match')->getMatchList($matchIds, ['host_id', 'guest_id', 'host_score', 'guest_score', 'host_ability', 'guest_ability', 'status', 'report_id', 'is_fight', 'is_name_match']);
        $matchInfos = Redis('SeasonLink')->getMatchInfos(Model_User_Fight::FIGHT_TYPE_SEASON, $matchIds, ['heat']);
        $list = [];
        $matchExpireTime = tt_time() - Constant_Param::FIGHT_REPORT_EXPIRE_SECONDS;
        foreach ($schedules as $index => $scheduleId) {
            //排除没有完赛的比赛
            if ($isFinish && $matchList[$index]['status'] < 3) {
                continue;
            }
            $schedule = $scheduleList[$scheduleId];
            $matchTime = $startTime + ($schedule['start_week'] - 1) * 86400 + $schedule['start_time'];
            //按日期筛选比赛
            if($selectDay && date("Ymd", $matchTime) != $selectDay){
                continue;
            }
            $hostPlayer = $showTeamList[$schedule['host_id']];
            if ($seasonTeamList[$matchList[$index]['host_id']]['join_time']) {
                $hostPlayer = $showPlayerList[$seasonTeamList[$matchList[$index]['host_id']]['player_id']];
            }

            $guestPlayer = $showTeamList[$schedule['guest_id']];
            if ($seasonTeamList[$matchList[$index]['guest_id']]['join_time']) {
                $guestPlayer = $showPlayerList[$seasonTeamList[$matchList[$index]['guest_id']]['player_id']];
            }

            $isFight = (int)$matchList[$index]['is_fight'];
            if ($isFight && $matchTime < $matchExpireTime) {
                $isFight = 0;
            }

            //非自己实际参与，由机器人代打的比赛，不可点开，显示数据过期
            if ($isFight && $myTeamId) {
                if ($myTeamId == $schedule['host_id'] && $matchTime < $seasonTeamList[$matchList[$index]['host_id']]['join_time']) {
                    $isFight = 0;
                } else if ($myTeamId == $schedule['guest_id'] && $matchTime < $seasonTeamList[$matchList[$index]['guest_id']]['join_time']) {
                    $isFight = 0;
                }
            }

            $list[] = [
                'match_id' => $matchIds[$index],
                'host_id' => $matchList[$index]['host_id'],
                'guest_id' => $matchList[$index]['guest_id'],
                'start_week' => $schedule['start_week'],
                'start_time' => $schedule['start_time'],
                'match_time' => $matchTime,
                'host_num' => $schedule['host_num'],
                'guest_num' => $schedule['guest_num'],
                'day' => $schedule['day'],
                'status' => $matchList[$index]['status'],
                'report_id' => $matchList[$index]['report_id'],
                'is_fight' => $isFight,
                'host_score' => (int)$matchList[$index]['host_score'],
                'guest_score' => (int)$matchList[$index]['guest_score'],
                'host_ability' => (int)$matchList[$index]['host_ability'],
                'guest_ability' => (int)$matchList[$index]['guest_ability'],
                'host_player' => $hostPlayer,
                'guest_player' => $guestPlayer,
                'host_rank' => $seasonTeamList[$matchList[$index]['host_id']]['rank'],
                'guest_rank' => $seasonTeamList[$matchList[$index]['guest_id']]['rank'],
                'heat'=>(int)$matchInfos[$index]['heat'],
                'is_name_match'=>(int)$matchList[$index]['is_name_match'],
            ];
        }
        return $list;
    }

    /**
     * 联赛球队玩家数据
     * @param $seasonTeams
     * @return array
     */
    public function getTeamPlayer($seasonId, $seasonTeams, $seasonTeamIds) {
        $seasonTeamList = $playerList = $teamList = $playerIds = [];
        $seasonInfo = $this->redis->getSeasonInfo($seasonId, array('type', 'type_id', 'sub_type_id', 'level', 'period'));
        $seasonLevelId = $seasonInfo['level'];
        if($seasonInfo['type'] == self::SEASON_TYPE_DEADLINE){
            $staticDeadlineSeason = Static_Data::getDeadLineSeasonInfo($seasonInfo['type_id']);
            $seasonLevelId = $staticDeadlineSeason['npc_template_id'];
        }
        foreach ($seasonTeams as $idx => $seasonTeam) {
            $teamList[$seasonTeam['team_id']] = $this->showTeamInfo($seasonInfo['type'], $seasonLevelId, $seasonTeam['team_id'], $seasonTeam['npc_id']);
            if ($seasonTeam['player_id']) {
                $playerIds[] = $seasonTeam['player_id'];
            }
            $seasonTeamList[$seasonTeamIds[$idx]] = $seasonTeam;
        }
        $playerInfos = $this->showPlayerInfoList($playerIds,Model_User_Lineup::LINEUP_TYPE_SEASON,Model_User_Lineup::LINEUP_SUBTYPE_COMMON, array('season'=>$seasonInfo));

        foreach ($playerInfos as $idx => $playerInfo) {
            $playerList[$playerIds[$idx]] = $playerInfo;
        }
        return [$teamList, $playerList, $seasonTeamList];
    }

    /**
     * 用于系统展示玩家数据(排行榜等)
     * @param $playerIds
     * @return array
     */
    public function showPlayerInfoList($playerIds, $type = Model_User_Lineup::LINEUP_TYPE_SEASON, $subType = Model_User_Lineup::LINEUP_SUBTYPE_COMMON, $extraArr = array()) {
        //限时联赛阵容
        if(isset($extraArr['season']['type']) && $extraArr['season']['type'] == self::SEASON_TYPE_DEADLINE){
            $playerLineups = Redis('DeadlineSeason')->mGetPlayerDeadlinePeriodInfo($playerIds, $extraArr['season']['period'], $extraArr['season']['type_id'], ['lineup_id']);
        }else{
            $playerLineups = Redis('Lineup')->getPlayerLineupTypeInfos($playerIds, $type, $subType, ['lineup_id']);
        }
        foreach ($playerIds as $idx => $playerId) {
            Redis('Player')->pGetPlayerById($playerId, ['player_name', 'image', 'team_id', 'level', 'user_code', 'server_id', 'original_server_id','channel']);
            $this->redis->pGetPlayerSeasonInfo($playerId, self::COMMON_TYPE, ['level']);
            Redis('Lineup')->pGetLineupInfo($playerLineups[$idx]['lineup_id'], ['ability', 'max_ability', 'giant_moment_card_id', 'giant_moment_card_skin_id', 'giant_moment_card_skin_time']);
        }
        $result = [];
        //redis的放一堆处理，需要考虑各个redis的位置，如下2代表有2个分类的数据通过redis获取
        //solid的放一堆处理
        $playerInfos = Redis()->sPipeValues();
        $values = Redis()->pipeValues();
        foreach ($playerIds as $idx => $playerId) {
            $playerInfo = $playerInfos[$idx];
            //始终展示原始区服id
            if ($playerInfo['original_server_id']) {
                $playerInfo['server_id'] = $playerInfo['original_server_id'];
            }

            if($playerInfo['channel'] == 'linking'){
                $playerInfo['image'] = '';
            }

            //2=有多少同分类的数据$values[$idx * 2]=赛季数据 $values[$idx * 2 + 1]=阵容数据
            $playerSeason = $values[$idx * 2];
            $playerLineup = $values[$idx * 2 + 1];
            $result[$idx] = [
                'is_robot' => 0,
                'server_id' => $playerInfo['server_id'],
                'user_code' => $playerInfo['user_code'],
                'name' => $playerInfo['player_name'],
                'image' => $playerInfo['image'],
                'team_id' => $playerInfo['team_id'],
                'level' => $playerInfo['level'],
                'season_level' => $playerSeason['level'] ?: 1,
                'lineup_id' => $playerLineups[$idx]['lineup_id'],
                'ability' => $playerLineup['ability'],
                'max_ability' => $playerLineup['max_ability'],
                'giant_moment_card_id' => $playerLineup['giant_moment_card_id'],
                'giant_moment_card_skin_id' => (int)$playerLineup['giant_moment_card_skin_id'],
                'giant_moment_card_skin_time' => (int)$playerLineup['giant_moment_card_skin_time'],
                'titles' => M('User_Title')->getTitleBattleList($playerId)['position'],
            ];

            if (!empty($extraArr['society'])){
                $result[$idx]['society'] = M('User_Society')->getSocietyInfoCross($playerId);
            }
        }
        return $result;
    }

    /**
     * @param $playerId
     * @param $extraInfo
     * @return array
     * @throws Exception
     */
    public function showPlayerInfo($playerId, $extraInfo = [], $lineupType = Model_User_Lineup::LINEUP_TYPE_SEASON) {
        return M('User_Fight')->showPlayerInfo($playerId, $lineupType, Model_User_Lineup::LINEUP_SUBTYPE_COMMON, $extraInfo);
    }

    /**
     * 展示球队数据[npc读取的是原始战力]
     * @param $level
     * @param $teamId
     * @param $npcId
     * @param $extraInfo
     * @return array
     * @throws Exception
     */
    public function showTeamInfo($seasonType, $level, $teamId, $npcId, $extraInfo = []) {
        $seasonNpcInfo = Static_Data::getSeasonNpcInfo($level, $teamId, $seasonType);
        $extraInfo['ability'] = $seasonNpcInfo['ability'];
        $extraInfo['float_attr_num'] = $seasonNpcInfo['npc_float_attr_num'];
        return M('User_Fight')->showNpcInfo($npcId, $teamId, $extraInfo);
    }

    /**
     * 生成附加赛和季后赛赛程
     */
    public function queueCreateInOffSchedule($period, $seasonId) {
        $dateN = date('N');
        if ($dateN < 6) {
            return false;
        }

        $seasonInfo = $this->redis->getSeasonInfo($seasonId, ['playin_time', 'playoff_time']);
        //季后赛结束后无需再次执行
        if ($seasonInfo['playoff_time']) {
            return false;
        }

        $this->staticData();

        if (!$seasonInfo['playin_time']) {
            $this->createInSchedule($period, $seasonId);
        } else {
            $this->createOffSchedule($period, $seasonId);
        }
        return true;
    }

    /**
     * 队列加入赛季
     * @param $level
     * @param $type
     * @param $period
     * @param $week
     * @param $joinTime
     * @param $currentPeriod
     * @return bool
     * @throws Exception
     */
    public function queueSeasonJoin($level, $type, $period, $week, $joinTime, $currentPeriod) {
        //如果玩家连点加入，守护进程延迟，避免重复加入
        if ($this->checkJoin($period, $type)) {
            return false;
        }

        $this->staticData();
        $divisionTeams = self::$tmpStaticData['division_team_list'];

        $serverId = $this->serverId;
        if (!empty(self::$tmpStaticData['season_levels'][$level]['is_cross'])) {
            $serverId = 0;
        }

        $seasonId = $this->redis->getLevelSeason($period, $type, $level, $serverId);
        if ($seasonId) {
            $seasonInfo = $this->redis->getSeasonInfo($seasonId, ['num']);
            if ($seasonInfo['num'] >= count(self::$tmpStaticData['teams'])) {
                $seasonId = 0;
            }
        }
        $fightMatchIds = $fightMidMatchIds = [];
        if (!$seasonId) {
            //初级段位，判断联盟上限
            if($level == 1){
                $seasonCount = $this->redis->getSeasonCount($period);
                $maxCount = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SEAON_PERIOD);
                if($seasonCount >= $maxCount){
                    return false;
                }
            }
            list($seasonId, $teams, $fightMatchIds, $fightMidMatchIds) = $this->newSeason($period, $type, $level, $serverId, $joinTime);
        } else {
            $teams = $this->redis->getSeasonTeamList($seasonId);
            $players = $this->redis->getSeasonPlayerList($seasonId);
            foreach ($players as $teamId => $pid) {
                if (isset($teams[$teamId])) {
                    unset($teams[$teamId]);
                    //从当前的东西部球队里剔除
                    unset($divisionTeams[self::$tmpStaticData['teams'][$teamId]][$teamId]);
                }
            }
            $this->redis->hIncrBySeasonInfo($seasonId, ['num' => 1]);
        }

        //基数从东部,偶数从西部,算法随机给球队
        $division = 1;
        if ((count(self::$tmpStaticData['teams']) - count($teams) + 1) % 2 == 0) {
            $division = 2;
        }

        $teamIds = array_keys($divisionTeams[$division]);
        $randKey = array_rand($teamIds);
        $teamId = $teamIds[$randKey];
        $seasonTeamId = $teams[$teamId];
        $this->redis->setSeasonPlayerList($seasonId, $teamId, $this->uid, self::EXPIRE_TIME);
        //数据延期
        $this->redis->setSeasonTeamInfo($seasonTeamId, ['player_id' => $this->uid, 'join_time' => $joinTime, 'server_id' => $this->serverId], self::HISTORY_EXPIRE_TIME);
        $this->redis->setPlayerSeasonTeam($this->uid, $type, $period, $seasonTeamId, $this->playerExpireTime);
        if($fightMatchIds) {
            //必须等玩家id和加入时间写完后才能执行战斗
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_FIGHT, $seasonId, 'seasonFight', [
                'season_id' => $seasonId, 'stage' => self::SUB_STAGE_TYPE_1, 'match_ids' => $fightMatchIds, 'level' => $level]);
        }
        if($fightMidMatchIds){
            //季中赛小组赛
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_FIGHT, $seasonId, 'seasonFight', [
                'season_id' => $seasonId, 'stage' => self::SUB_STAGE_TYPE_101, 'match_ids' => $fightMidMatchIds, 'level' => $level]);
        }
        Redis()->commitMulti();

        //更新赛季红点
        M('User_Flag')->triggerFlag($this->uid, 'season', [
            'period' => $period,
            'current_period' => $currentPeriod,
            'season_info' => [
                'level' => $level,
                'type'  => $type,
                'type_id'=> 0,
                'sub_type_id'=> 0,
            ]
        ]);

        //通知玩家可进入赛程列表
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['join_season' => [
            'season_id' => $seasonId,
            'season_team_id' => $seasonTeamId,
            'week' => $week,
        ]], [$this->uid]);
        Redis()->commitMulti();

        return true;
    }

    /**
     * @param $seasonTeamInfo
     * @return float
     */
    protected function rankScore($seasonTeamInfo) {
        $matchNum = $seasonTeamInfo['win'] + $seasonTeamInfo['lose'];
        $winRate = $matchNum > 0 ? (int)($seasonTeamInfo['win'] / $matchNum * 1000) : 0;
        $diffAvg = $matchNum > 0 ? (int)($seasonTeamInfo['diff_score'] / $matchNum * 100) : 0;
        $diffAvg += 50000;
        return (int)(sprintf("%04d", $winRate).sprintf("%02d", $seasonTeamInfo['win']).
            sprintf("%05d", $diffAvg).sprintf("%05d", $seasonTeamInfo['total_score'])) + tt_rank_decimal($seasonTeamInfo['join_time']);
    }

    /**
     * 更新排名(只有常规赛调用)
     * @param $seasonId
     * @param bool $isLast 是否最后一次更新
     */
    public function queueSeasonRank($seasonId, $isLast = false) {
        $seasonInfo = $this->redis->getSeasonInfo($seasonId, ['regular_time', 'period', 'type', 'type_id', 'sub_type_id']);
        if (!$isLast && $seasonInfo['regular_time']) {
            return false;
        }
        $seasonTeamIds = $this->redis->getSeasonTeamList($seasonId);
        $values = array_values($seasonTeamIds);
        $seasonTeams = $this->redis->getSeasonTeamInfoList($values, ['win', 'lose', 'division', 'join_time', 'diff_score', 'total_score', 'player_id', 'player_win', 'player_lose']);
        $divisionRanks = [];
        $nowTime = tt_time();
        foreach ($seasonTeams as $index => $seasonTeamInfo) {
            if (!$seasonTeamInfo['join_time']) {
                $seasonTeamInfo['join_time'] = $nowTime;
            }
            $divisionRanks[$seasonTeamInfo['division']][$values[$index]] = $this->rankScore($seasonTeamInfo);
            if($isLast && $seasonInfo['type'] == self::SEASON_TYPE_DEADLINE && !empty($seasonTeamInfo['player_id'])){
                //限时联赛:常规赛全胜次数++
                if (!empty($seasonTeamInfo['player_win']) && empty($seasonTeamInfo['player_lose'])) {
                    Redis('DeadlineSeason')->hincrPlayerDeadlineSeason($seasonTeamInfo['player_id'], 'regular_all_win', 1);
                }
            }
        }

        $outSeasonTeams = [];
        foreach ($divisionRanks as $sorts) {
            arsort($sorts);
            $rank = 0;
            foreach ($sorts as $seasonTeamId => $sortVal) {
                ++$rank;
                // 11名以后的确定无法进入季后赛
                if ($rank >= 11) {
                    $outSeasonTeams[$seasonTeamId] = $rank;
                }
                $this->redis->setSeasonTeamInfo($seasonTeamId, ['rank' => $rank, 'finally_rank' => $rank]);
            }
        }
        Redis()->commitMulti();

        //更新赛季状态
        if ($isLast) {
            //确定未进入季后赛发放赛季奖励
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SEASON, $seasonId, 'seasonReward', [
                'season_id' => $seasonId, 'stage' => self::SUB_STAGE_TYPE_1, 'round' => 0, 'season_team_ids' => $outSeasonTeams]);
            Redis()->commitMulti();
        }
    }

    /**
     * 发放赛季奖励
     * @param $seasonId
     * @param $stage
     * @param $round
     * @param $seasonTeamIdList
     * @param $winInfo
     */
    public function queueSeasonReward($seasonId, $stage, $round, $seasonTeamIdList, $winInfo = []) {
        $this->staticData();
        $seasonInfo = $this->redis->getSeasonInfo($seasonId, ['level', 'period', 'type', 'type_id', 'sub_type_id']);
        $seasonTeamIds = array_keys($seasonTeamIdList);
        $seasonTeams = $this->redis->getSeasonTeamInfoList($seasonTeamIds, ['player_id', 'win' , 'lose' ,'player_win', 'player_lose']);
        $seasonTeamList = [];
        foreach ($seasonTeams as $idx => $seasonTeam) {
            $seasonTeamList[$seasonTeamIds[$idx]] = $seasonTeam;
        }

        $staticRewards =array();
        if($seasonInfo['type'] == self::SEASON_TYPE_DEADLINE){
            $staticDeadlineSeason = Static_Data::getDeadLineSeasonInfo($seasonInfo['type_id']);
            $typeRewardList = Static_Data::getSeasonRewardList($staticDeadlineSeason['reward_template_id'], Constant_Param::SEASON_REWARD_TYPE_SEASON_REWARD, self::SEASON_TYPE_DEADLINE);
            foreach ($typeRewardList as $typeItem) {
                $staticRewards[$typeItem['num']] = $typeItem['reward_detail_id'];
            }
        }else{
            $staticRewards = self::$tmpStaticData['season_rewards'][$seasonInfo['level']];
        }

        $rewardNum = $stage * 10;
        foreach ($seasonTeamIdList as $seasonTeamId => $outRank) {
            $addRank = 0;
            if ($stage == self::SUB_STAGE_TYPE_3) {
                $addRank = $outRank;
            }
            $updateSeasonTeam = [
                'reward_id' => $staticRewards[$rewardNum+$addRank] ?? 0,
                'out_stage' => $stage,
                'out_round' => $stage == self::SUB_STAGE_TYPE_2 ? (($outRank == 10) ? 1 : 2) : $outRank,
            ];

            //限时联赛
            if($seasonInfo['type'] == self::SEASON_TYPE_DEADLINE && $seasonTeamList[$seasonTeamId]['player_id']){
                M('User_DeadlineSeason')->outDeadlineSeason($seasonInfo, $seasonTeamList[$seasonTeamId], $stage, $outRank);
            }

            if ($seasonTeamList[$seasonTeamId]['player_id']) {
                $this->setPlayerId($seasonTeamList[$seasonTeamId]['player_id']);
            }

            if ($updateSeasonTeam['reward_id'] && $seasonTeamList[$seasonTeamId]['player_id']) {
                $exchange = [];
                $rewardDetail = Static_Data::getRewardDetailInfo($updateSeasonTeam['reward_id']);
                tt_reward_to_exchange($rewardDetail['awards'], $exchange);
                M('User_Player')->exchange($exchange, 1);
            }

            if($seasonInfo['type'] == self::COMMON_TYPE){
                if (in_array($stage, [self::SUB_STAGE_TYPE_1, self::SUB_STAGE_TYPE_2])) {
                    //非新手段位(level=1)最后4名降段[初级不能再降低到实习段位了]
                    if ($seasonInfo['level'] > 2 && $outRank >= 12 && $seasonTeamList[$seasonTeamId]['player_id']) {
                        $updateSeasonTeam['out_level'] = $seasonInfo['level'] - 1;
                        $this->updateLevel($seasonTeamList[$seasonTeamId]['player_id'], $seasonInfo['level'], $updateSeasonTeam['out_level'], $seasonInfo['period']);
                    }
                } else if ($stage == self::SUB_STAGE_TYPE_3) {
                    //季后赛第2轮以后升段
                    if ($seasonInfo['level'] < self::$tmpStaticData['season_max_level'] && $outRank >= 2 && $seasonTeamList[$seasonTeamId]['player_id']) {
                        $updateSeasonTeam['out_level'] = $seasonInfo['level'] + 1;
                        $this->updateLevel($seasonTeamList[$seasonTeamId]['player_id'], $seasonInfo['level'], $updateSeasonTeam['out_level'], $seasonInfo['period']);
                    }
                }
            }

            $this->redis->setSeasonTeamInfo($seasonTeamId, $updateSeasonTeam);

            if($seasonInfo['type'] == self::COMMON_TYPE){
                if ($seasonTeamList[$seasonTeamId]['player_id']) {
                    $this->redis->setPlayerSeasonInfo($seasonTeamList[$seasonTeamId]['player_id'], self::COMMON_TYPE, ['level_period' => $seasonInfo['period']], $this->playerExpireTime);
                }
                //成就-完成X个赛季
                if ($seasonTeamList[$seasonTeamId]['player_id']) {
                    M('User_Achievement')->triggerAddAchievement($seasonTeamList[$seasonTeamId]['player_id'], Model_User_Achievement::SUBTYPE_SEASON_REGULAR_FINISH);

                    //完成完整赛季
                    if (($seasonTeamList[$seasonTeamId]['player_win'] + $seasonTeamList[$seasonTeamId]['player_lose']) >= 82){
                        M('User_Footprint')->triggerAddFootprint($seasonTeamList[$seasonTeamId]['player_id'], Model_User_Footprint::SUBTYPE_SEASON_REGULAR_FINISH_ENTIRE);
                    }
                }
            }
        }

        //限时联赛 没有赛季荣誉
        if($seasonInfo['type'] == self::COMMON_TYPE){
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SEASON_STATISTIC, $seasonId, 'seasonHonor', [
                'season_id' => $seasonId,
                'season_info' => $seasonInfo,
                'stage' => $stage,
                'round' => $round,
                'win_info' => $winInfo,
            ]);
        }
        Redis()->commitMulti();
    }

    /**
     * 增加赛季荣誉点数
     * @param $seasonTeamId
     * @param $addHonor
     * @return void
     */
    public function addHonorPoint($seasonTeamId, $addHonor, $field = 'honor') {
        $this->redis->hIncrBySeasonTeamInfo($seasonTeamId, [$field => $addHonor]);
    }

    /**
     * 检查比赛结束(常规赛+附加赛+季后赛都要调用)
     * @param $period
     * @param $stage
     * @param $seasonId
     */
    public function queueSeasonFinish($period, $stage, $seasonId) {
        //周六后才需要检查比赛是否打完
        if (date('N') < 6) {
            return false;
        }
        $this->staticData();

        $nowTime = tt_time();
        $seasonInfo = $this->redis->getSeasonInfo($seasonId, ['regular_time', 'playin_time', 'playin_round', 'playoff_time', 'playoff_round']);
        $isFinish = true;
        if ($stage == self::SUB_STAGE_TYPE_1) {
            $finishNum = $this->redis->getMatchStatusCount($seasonId, self::MATCH_STATUS_3);
            if ($finishNum < count(self::$tmpStaticData['matches']) || $seasonInfo['regular_time']) {
                return false;
            }
            $this->redis->setSeasonInfo($seasonId, ['regular_time' => $nowTime]);
            $this->queueSeasonRank($seasonId, true);
        } else if ($stage == self::SUB_STAGE_TYPE_2) {
            if ($seasonInfo['playin_time']) {
                return false;
            }

            foreach ([1, 2] as $division) {
                $roundMatch = $this->redis->getPlayInMatchList($seasonId, $division, [$seasonInfo['playin_round']]);
                $matchIds = json_decode($roundMatch[$seasonInfo['playin_round']], true);
                if (!$matchIds) {
                    $isFinish = false;
                    break;
                }
                $matches = Redis('Match')->getMatchList($matchIds, ['status']);
                foreach ($matches as $match) {
                    if ($match['status'] != self::MATCH_STATUS_3) {
                        $isFinish = false;
                        break 2;
                    }
                }
            }

            if ($isFinish && $seasonInfo['playin_round'] >= 2) {
                //必须东西部比赛结果都出来以后才能算该阶段完成
                $this->redis->setSeasonInfo($seasonId, ['playin_time' => $nowTime]);
            }
        } else if ($stage == self::SUB_STAGE_TYPE_3) {
            if (!$seasonInfo['playin_time']) {
                return false;
            }
            if ($seasonInfo['playoff_time']) {
                return false;
            }
            if ($seasonInfo['playoff_round'] >= 4) {
                $divisions = [0];
            } else {
                $divisions = [1, 2];
            }
            foreach ($divisions as $division) {
                $roundMatch = $this->redis->getPlayOffMatchList($seasonId, $division, [$seasonInfo['playoff_round']]);
                $roundMatches = json_decode($roundMatch[$seasonInfo['playoff_round']], true);
                foreach ($roundMatches as $roundMatchId) {
                    $roundMatchInfo = Redis('Match')->getMatchInfo($roundMatchId, ['host_score', 'guest_score']);
                    if (max($roundMatchInfo['host_score'], $roundMatchInfo['guest_score']) < 4) {
                        $isFinish = false;
                        break 2;
                    }
                }
            }

            if ($seasonInfo['playoff_round'] >= 4 && $isFinish) {
                //必须东西部比赛结果都出来以后才能算该阶段完成
                $this->redis->setSeasonInfo($seasonId, ['playoff_time' => $nowTime]);
            }
        }

        if ($isFinish) {
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SEASON, $period, 'seasonInOffSchedule', [
                'period' => $period, 'season_id' => $seasonId]);
        }
        Redis()->commitMulti();
        return true;
    }

    /**
     * 更新赛季数据
     * @param $seasonId
     * @return void
     */
    public function queueSeasonData($seasonId) {
        $rankFields = array_merge(array_values($this->rankTypeList2), ['match_times']);
        $fields = array_merge(['games', 'hits', 'totals'], array_values(self::DATA_TYPE_FIELDS));
        $seasonTeamIdList = $this->redis->getSeasonTeamList($seasonId);
        $seasonTeamIds = array_values($seasonTeamIdList);
        $seasonTeams = $this->redis->getSeasonTeamInfoList($seasonTeamIds, ['win', 'lose']);
        $typeList = [];
        foreach ($seasonTeams as $idx => $seasonTeam) {
            $seasonTeamId = $seasonTeamIds[$idx];
            $pCIds = $this->redis->getSeasonDataPcidList($seasonId, $seasonTeamId, 0);
            $dataInfos = $this->redis->getSeasonDataInfoList($seasonId, $seasonTeamId, 0, $pCIds, $fields);
            foreach ($dataInfos as $idx2 => $dataInfo) {
                $ok1 = false;
                if ($seasonTeam['win'] + $seasonTeam['lose'] > 0 && bccomp($dataInfo['games'] / ($seasonTeam['win'] + $seasonTeam['lose']), 0.7, 1) >= 0) {
                    $ok1 = true;
                }
                $member = $pCIds[$idx2].'|'.$seasonTeamId;
                foreach (self::DATA_TYPE_FIELDS as $type => $field) {
                    $ok2 = false;
                    if ($ok1 && $dataInfo[$field] && $dataInfo['games']) {
                        $this->redis->setSeasonDataList($seasonId, $type, $member, bcdiv($dataInfo[$field], $dataInfo['games'], 2));
                        $typeList[$type] = $type;
                        $ok2 = true;
                    }

                    if (!$ok2) {
                        $this->redis->delSeasonDataList($seasonId, $type, $member);
                    }
                }

                //常规赛各种球员数据排行榜
                $historyInfo = $this->redis->getSeasonTeamCard($seasonTeamId, self::STAGE_TYPE_1, $pCIds[$idx2], $rankFields);
                foreach ($this->rankTypeList2 as $type => $field) {
                    $ok2 = false;
                    if ($ok1 && $historyInfo[$field] && $historyInfo['match_times']) {
                        $ok2 = true;
                    }
                    if (!$ok2) {
                        $this->redis->delRegularRank($seasonId, $type, self::STAGE_TYPE_1, $pCIds[$idx2]);
                    }
                }
            }

            Redis()->commitMulti();
        }

        foreach ($typeList as $type) {
            $this->redis->expireSeasonDataList($seasonId, $type, self::EXPIRE_TIME);
        }
        Redis()->commitMulti();
    }

    /**
     * 创建新赛季
     * @param $period
     * @param $type
     * @param $level
     * @param $serverId
     * @param $joinTime
     * @param array $teamPlayerList
     * @param $npcTemId
     * @param int $activityId
     * @param int $activitySeasonId
     * @return array
     * @throws Exception
     */
    public function newSeason($period, $type, $level, $serverId, $joinTime, $teamPlayerList = array(), $deadlineSeasonId=0) {
        $nowTime = tt_time();
        $startTime = strtotime($period);
        $currentPeriod = tt_monday_date_format();
        $seasonId = $this->redis->getNewSeasonId();
        $allStarStage = 0;
        $params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SEASON_ALLSTAR, true);
        if ($type == self::COMMON_TYPE && ($period > $currentPeriod || date('N') <= $params['auction']['deadline'])) {
            $allStarStage = Model_User_SeasonAllStar::STAGE_AUCTION;
        }

        //限时联赛单独的NPC
        if($type == self::SEASON_TYPE_DEADLINE){
            $staticDeadlineSeason = Static_Data::getDeadLineSeasonInfo($deadlineSeasonId);
            $staticNpcTeamList = self::$tmpStaticData['deadline_season_npcs'][$staticDeadlineSeason['npc_template_id']];
        }else{
            $staticNpcTeamList = self::$tmpStaticData['season_npcs'][$level];
        }

        $teams = [];
        $newTeamId = $this->redis->getNewTeamId(count(self::$tmpStaticData['teams']));
        $teamId = $newTeamId - count(self::$tmpStaticData['teams']);
        $ranks = $midRanks = [];
        foreach (self::$tmpStaticData['teams'] as $staticTeamId => $division) {
            if (!isset($ranks[$division])) {
                $ranks[$division] = 0;
            }
            ++$ranks[$division];
            ++$teamId;

            $midGroup = self::$tmpStaticData['mid_team_group'][$staticTeamId];
            if (!isset($midRanks[$midGroup])) {
                $midRanks[$midGroup] = 0;
            }
            ++$midRanks[$midGroup];

            $teams[$staticTeamId] = $teamId;
            $newSeasonTeam = [
                'season_id' => $seasonId,
                'season_type' =>$type,
                'team_id' => $staticTeamId,
                'npc_id' => $staticNpcTeamList[$staticTeamId]['npc_id'],
                'player_id' => 0,
                'period' => $period,
                'level' => $level,
                'out_level' => $level,
                'out_stage' => 0,
                'out_round' => 0,
                'honor' => 0,
                'win' => 0,
                'lose' => 0,
                'streak_win' => 0,
                'player_win' => 0,
                'player_lose' => 0,
                'division' => $division,
                'join_time' => 0,
                'rank' => $ranks[$division],
                'finally_rank' => $ranks[$division],
                'diff_score' => 0,
                'total_score' => 0,
                'reward_id' => 0,
                'report_time' => 0,
                'playin_match_id' => 0,
                'playoff_match_id' => 0,
                'match_status' => 0,
                //季中赛小组排名
                'mid_group_rank' => $midRanks[$midGroup],
                //季中赛淘汰轮次(1=小组赛 2=8进4 3=4进2 4=亚军 5=总冠军)
                'mid_out_round' => 0,
                'mid_diff_score' => 0,
                'mid_total_score' => 0,
                'mid_win' => 0,
                'mid_lose' => 0,
                'mid_player_win' => 0,
                'mid_player_lose' => 0,
                'mid_promote' => 0,
                'mid_report_time' => 0,
                'mid_honor'=>0,
            ];
            //season_team 默认有效期是16天，当有玩家认领后，有效期为10个赛季=72天
            $seasonTeamExpireTime = self::EXPIRE_TIME;
            //限时联赛，加入的玩家已确定
            if($type == self::SEASON_TYPE_DEADLINE && !empty($teamPlayerList[$staticTeamId])){
                $newSeasonTeam['player_id'] = $teamPlayerList[$staticTeamId];
                $seasonTeamExpireTime = self::HISTORY_EXPIRE_TIME;
                $newSeasonTeam['join_time'] = $nowTime;
                $teamPlayerInfo = Redis('Player')->getPlayerById($newSeasonTeam['player_id'], ['expire_time', 'server_id']);
                $newSeasonTeam['server_id'] = $teamPlayerInfo['server_id'];
                $this->redis->setSeasonPlayerList($seasonId, $staticTeamId, $newSeasonTeam['player_id'], self::EXPIRE_TIME);
                //补充玩家限时联赛里对应参与的联赛id
                Redis('DeadlineSeason')->setPlayerDeadlinePeriodInfo($newSeasonTeam['player_id'], $period, $deadlineSeasonId, array('season_team_id' => $teamId, 'season_id'=>$seasonId), $teamPlayerInfo['expire_time']);
                //回写数据，限时联赛玩家参与列表(score = season_team_id, member = period + 限时联赛id)
                $saveMember = tt_create_rkey(array($period, $deadlineSeasonId));
                $this->redis->setPlayerSeasonTeam($newSeasonTeam['player_id'], $type, $saveMember, $teamId,  $teamPlayerInfo['expire_time']);
            }
            $this->redis->setSeasonTeamInfo($teamId, $newSeasonTeam, $seasonTeamExpireTime);

            $matchType = 0;
            //限时联赛比赛类型 =2， 0=联赛 1=季中赛
            if($type == self::SEASON_TYPE_DEADLINE){
                $matchType = self::SEASON_TYPE_DEADLINE;
            }
            $staticTeamMatchList = Static_Data::getTeamMatchList($staticTeamId, $matchType);
            $this->redis->setStaticTeamMatchList($seasonId, $staticTeamId, $staticTeamMatchList, self::EXPIRE_TIME);
        }
        $this->redis->setSeasonTeamList($seasonId, $teams, self::EXPIRE_TIME);
        $newSeasonData = [
            'id'  =>$seasonId,
            'type' => $type,
            'period' => $period,
            'level' => $level,
            'server_id' => $serverId,
            'create_time' => $joinTime,
            'regular_time' => 0,
            'fight_num' => 0,
            'playin_time' => 0,
            'playin_round' => 0,
            'playoff_time' => 0,
            'playoff_round' => 0,
            'num' => 1,
            //季中赛小组赛结束时间
            'mid_group_time' => 0,
            //季中赛当前轮数
            'mid_round' => 1,
            //季中赛结束时间
            'mid_playoff_time' => 0,
            'mid_champion' => 0,
            'name_player_id' => 0,
            'name_time' => 0,
            'auction_num' => 0,
            'allstar_stage' => $allStarStage,
            'allstar_match_id' => 0,
            'type_id'=>$deadlineSeasonId,
            'sub_type_id'=>0,
        ];
        //限时联赛，加入的玩家已确定
        if($type == self::SEASON_TYPE_DEADLINE){
            $newSeasonData['num'] = count($teamPlayerList);
        }
        $this->redis->setSeasonInfo($seasonId, $newSeasonData, self::HISTORY_EXPIRE_TIME);
        $this->redis->setSeasonList($period, $seasonId, self::EXPIRE_TIME);

        if($type != self::SEASON_TYPE_DEADLINE){
            $this->redis->setLevelSeason($period, $type, $level, $serverId, $seasonId, self::EXPIRE_TIME);
            $matchCache ='matches';
        }else{
            $matchCache = 'deadline_season_matches';
        }
        $newMatchId = Redis('Match')->getNewMatchId(count(self::$tmpStaticData[$matchCache]));
        $matches = $matchTimeList = [];
        $matchId = $newMatchId - count(self::$tmpStaticData[$matchCache]);
        $fightMatchIds = [];
        $teamMatches = $teamMatchList = [];
        foreach (self::$tmpStaticData[$matchCache] as $staticMatchId => $staticMatch) {
            $matchId++;
            $matches[$staticMatchId] = $matchId;
            $fightStartTime = $startTime + ($staticMatch['start_week'] - 1) * 86400 + $staticMatch['start_time'];
            $matchTimeList[$matchId] = $fightStartTime;
            $teamMatchList[$teams[$staticMatch['host_id']]][$matchId] = $fightStartTime;
            $teamMatchList[$teams[$staticMatch['guest_id']]][$matchId] = $fightStartTime;
            Redis('Match')->setMatchInfo($matchId, [
                'season_id' => $seasonId,
                'host_id' => $teams[$staticMatch['host_id']],
                'guest_id' => $teams[$staticMatch['guest_id']],
                'host_ability' => $staticNpcTeamList[$staticMatch['host_id']]['ability'],
                'guest_ability' => $staticNpcTeamList[$staticMatch['guest_id']]['ability'],
                'status' => self::MATCH_STATUS_1,
                'type' => Model_User_Fight::FIGHT_TYPE_SEASON,
                'subtype' => self::SUB_STAGE_TYPE_1,
                'host_num' => $staticMatch['host_num'],
                'guest_num' => $staticMatch['guest_num'],
                'start_time' => $fightStartTime,
                'report_id' => 0,
            ], self::EXPIRE_TIME);

            foreach ([$staticMatch['host_id'], $staticMatch['guest_id']] as $staticTeamId) {
                if (!isset($teamMatches[$staticTeamId]) && $fightStartTime > $nowTime) {
                    $teamMatches[$staticTeamId] = $matchId;
                    //下一场比赛id
                    $this->redis->setSeasonTeamInfo($teams[$staticTeamId], [
                        'match_time' => $fightStartTime
                    ]);
                }
            }

            if($fightStartTime <= $joinTime) {
                $fightMatchIds[] = $matchId;
            }
        }
        $this->redis->setMatchList($seasonId, $matches, self::EXPIRE_TIME);
        $this->redis->setMatchStatusList($seasonId, self::MATCH_STATUS_1, $matchTimeList, self::EXPIRE_TIME);

        foreach ($teamMatchList as $teamId => $matchList) {
            $this->redis->setTeamMatchList($teamId, $matchList, self::EXPIRE_TIME);
        }

        $fightMidMatchIds = [];
        //普通联赛才有季中赛
        if($type == self::COMMON_TYPE){
            //季中赛
            $newMidMatchId = Redis('Match')->getNewMatchId(count(self::$tmpStaticData['mid_matches']));
            $midMatchId = $newMidMatchId - count(self::$tmpStaticData['mid_matches']);
            foreach (self::$tmpStaticData['mid_matches'] as $staticMatchId => $staticMatch) {
                $midMatchId++;
                $matchStartTime = $startTime + ($staticMatch['start_week'] - 1) * 86400 + $staticMatch['start_time'];
                $midGroup = self::$tmpStaticData['mid_team_group'][$staticMatch['host_id']];
                $midDivision = self::$tmpStaticData['teams'][$staticMatch['host_id']];
                Redis('Match')->setMatchInfo($midMatchId, [
                    'season_id' => $seasonId,
                    'host_id' => $teams[$staticMatch['host_id']],
                    'guest_id' => $teams[$staticMatch['guest_id']],
                    'host_team'=> $staticMatch['host_id'],
                    'guest_team'=> $staticMatch['guest_id'],
                    'host_ability' => $staticNpcTeamList[$staticMatch['host_id']]['ability'],
                    'guest_ability' => $staticNpcTeamList[$staticMatch['guest_id']]['ability'],
                    'status' => self::MATCH_STATUS_1,
                    'type' => Model_User_Fight::FIGHT_TYPE_SEASON,
                    'subtype' => self::SUB_STAGE_TYPE_101,
                    'start_time' => $matchStartTime,
                    'report_id' => 0,
                    'group' => $midGroup,
                    'division' => $midDivision,
                    'round' => 1,
                    'host_num' => $staticMatch['host_num'],
                    'guest_num' => $staticMatch['guest_num'],
                ], self::EXPIRE_TIME);
                if($matchStartTime <= $joinTime) {
                    $fightMidMatchIds[] = $matchId;
                }
                //round(1=小组赛 2=8进4 3=4进2 4=2进1)
                $this->redis->addMidMatch($seasonId, 1, $midMatchId, $midGroup, self::EXPIRE_TIME);
            }
            //更新季中赛小组赛排名
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SEASON, $seasonId, 'midSeasonRank', [
                'season_id' => $seasonId]);
        }
        return [$seasonId, $teams, $fightMatchIds, $fightMidMatchIds];
    }

    /**
     * 获取玩家赛季段位(加锁，防止计划任务也在更新)
     * 只有这个方法处理段位下降，其他地方不能再次出现
     * @param $playerId
     * @param $joinPeriod
     * @return int
     * @throws Exception
     */
    private function getLevelLock($playerId, $joinPeriod) {
        $playerSeason = $this->redis->getPlayerSeasonInfo($playerId, self::COMMON_TYPE, ['level', 'level_period']);
        if (empty($playerSeason['level']) || empty($playerSeason['level_period'])) {
            $playerSeason['level'] = 1;
        }
        if ($playerSeason['level'] <= 2) {
            return $playerSeason['level'];
        }

        //已经降级
        if ($playerSeason['level_period'] && $playerSeason['level_period'] >= $this->period) {
            return $playerSeason['level'];
        }

        $lastJoinPeriod = date('Ymd', strtotime($joinPeriod) - 7 * 86400);

        //最近2周加入过赛季
        $periods = array_unique([$lastJoinPeriod, $this->period]);
        foreach ($periods as $period) {
            $seasonTeamId = $this->redis->getPlayerSeasonTeam($playerId, self::COMMON_TYPE, $period);
            if ($seasonTeamId) {
                return $playerSeason['level'];
            }
        }

        if($this->addLock('LOCK:PLAYER_SEASON_LEVEL:'.$playerId.':'.$this->period)) {
            //获取玩家serverId
            $playerInfo = Redis('Player')->getPlayerById($playerId, array('server_id'));
            //获取玩家当前段位战力
            $ability = Redis('Player')->getPlayerAbilityByLevelScore($playerInfo['server_id'], $playerId, $playerSeason['level']);
            //删除玩家历史段位战力
            Redis('Player')->remPlayerAbilityByLevel($playerInfo['server_id'], $playerId, $playerSeason['level']);
            //增加玩家段位战力记录
            $playerSeason['level'] -= 1;
            if(!empty($ability)) {
                Redis('Player')->addPlayerAbilityByLevel($playerInfo['server_id'], $playerId, $playerSeason['level'], $ability);
            }
            $playerSeason['level_period'] = $this->period;
            $this->redis->setPlayerSeasonInfo($playerId, self::COMMON_TYPE, array(
                'level' => $playerSeason['level'],
                'level_period' => $playerSeason['level_period'],
            ), $this->playerExpireTime);
        }
        return $playerSeason['level'];
    }

    /**
     * 判断是否加入过该赛季
     * @param $period
     * @param $type
     * @return bool
     */
    private function checkJoin($period, $type = self::COMMON_TYPE) {
        $seasonTeamId = $this->redis->getPlayerSeasonTeam($this->uid, $type, $period);
        return (bool)$seasonTeamId;
    }

    /**
     * 触发静态数据(一定要不能从GM修改的数据，如果更新只能重启守护进程)
     * @throws Exception
     */
    public function staticData() {
        //这里数据基本不会改变，无需考虑缓存脏数据
        if(empty(self::$tmpStaticData['teams'])) {
            self::$tmpStaticData['teams'] = Static_Data::getMatchTeamList();
        }
        if(empty(self::$tmpStaticData['matches'])) {
            self::$tmpStaticData['matches'] = Static_Data::getMatchList();
        }

        if(empty(self::$tmpStaticData['division_teams'])) {
            foreach ([1, 2] as $division) {
                self::$tmpStaticData['division_teams'][$division] = Static_Data::getDivisionTeamList(Constant_Param::TEAM_TYPE_COMMON, $division);
            }
        }
        if(empty(self::$tmpStaticData['params'])) {
            self::$tmpStaticData['params'] = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SEASON, true);
        }
        if(empty(self::$tmpStaticData['division_team_list'])) {
            self::$tmpStaticData['division_team_list'] = [];
            foreach (self::$tmpStaticData['teams'] as $teamId => $division) {
                self::$tmpStaticData['division_team_list'][$division][$teamId] = $teamId;
            }
        }
        if(empty(self::$tmpStaticData['season_rewards'])) {
            $levels = Static_Data::getSeasonLevelList();
            foreach ($levels as $level) {
                $rewardList = Static_Data::getSeasonRewardList($level, Constant_Param::SEASON_REWARD_TYPE_SEASON_REWARD);
                foreach ($rewardList as $item) {
                    self::$tmpStaticData['season_rewards'][$level][$item['num']] = $item['reward_detail_id'];
                }
                self::$tmpStaticData['season_levels'][$level] = Static_Data::getSeasonLevelInfo($level);
            }
            self::$tmpStaticData['season_max_level'] = max($levels);
        }
        if(empty(self::$tmpStaticData['season_npcs'])) {
            foreach (self::$tmpStaticData['season_rewards'] as $level => $tmp) {
                self::$tmpStaticData['season_npcs'][$level] = Static_Data::getSeasonNpcList($level);
            }
        }

        //季中赛比赛
        if(empty(self::$tmpStaticData['mid_matches'])) {
            self::$tmpStaticData['mid_matches'] = Static_Data::getMatchList(1);
        }

        if(empty(self::$tmpStaticData['mid_team_group'])) {
            self::$tmpStaticData['mid_team_group'] = Static_Data::getTeamGroupList();
        }

        if(empty(self::$tmpStaticData['mid_season_rewards'])) {
            $levels = Static_Data::getSeasonLevelList();
            foreach ($levels as $level) {
                $rewardList = Static_Data::getSeasonRewardList($level, Constant_Param::SEASON_REWARD_TYPE_MID_SEASON_REWARD);
                foreach ($rewardList as $item) {
                    self::$tmpStaticData['mid_season_rewards'][$level][$item['num']] = $item['reward_detail_id'];
                }
            }
        }

        //限时联赛NPC && 赛程
        if(empty(self::$tmpStaticData['deadline_season_npcs'])) {
            $npcTemplates = Static_Data::getDeadLineSeasonNpcTmps();
            foreach ($npcTemplates as $npcTmpId) {
                self::$tmpStaticData['deadline_season_npcs'][$npcTmpId] = Static_Data::getSeasonNpcList($npcTmpId, self::SEASON_TYPE_DEADLINE);
            }
        }
        if(empty(self::$tmpStaticData['deadline_season_matches'])) {
            self::$tmpStaticData['deadline_season_matches'] = Static_Data::getMatchList(self::SEASON_TYPE_DEADLINE);
        }
    }

    /**
     * 生成附加赛赛程(排名靠前的球队有主场优势)
     * 第1轮 7VS8 9VS10
     * 第2轮 7VS8输的一方 VS 9VS10赢的一方
     * @param $period
     * @param $seasonId
     */
    private function createInSchedule($period, $seasonId) {
        $this->staticData();
        $startTime = strtotime($period) + 6 * 86400 + self::$tmpStaticData['params']['start_time'];
        $seasonInfo = $this->redis->getSeasonInfo($seasonId, ['regular_time', 'playin_time', 'playin_round', 'server_id', 'level', 'type', 'type_id', 'sub_type_id']);
        //未打完常规赛或已生成附加赛
        if(!$seasonInfo['regular_time'] || $seasonInfo['playin_time']) {
            return false;
        }

        $divisionRiseSeasonTeamList = [1=>[], 2=>[]];
        $newDivisionMatchSeasonTeams = [];
        if (!$seasonInfo['playin_round']) {
            $round = 1;
            foreach (self::$tmpStaticData['division_teams'] as $division => $staticTeamIds) {
                $seasonTeamList = $this->redis->getSeasonTeamList($seasonId, $staticTeamIds);
                $seasonTeamIds = array_values($seasonTeamList);
                $seasonTeams = $this->redis->getSeasonTeamInfoList($seasonTeamIds, ['rank']);

                $rankSeasonList = [];
                foreach ($seasonTeams as $index => $seasonTeam) {
                    $rankSeasonList[$seasonTeam['rank']] = $seasonTeamIds[$index];
                }

                //7、8名胜利方只打一场就晋级,做个标记
                $divisionRiseSeasonTeamList[$division] = [$rankSeasonList[7], $rankSeasonList[8]];
                foreach ([7 => 8, 9 => 10] as $homeRank => $awayRank) {
                    $newDivisionMatchSeasonTeams[$division][$rankSeasonList[$homeRank]] = $rankSeasonList[$awayRank];
                }
            }
        } else {
            $round = 2;
            if ($seasonInfo['playin_round'] == $round) {
                return false;
            }
            $lastRound = $round - 1;
            foreach (self::$tmpStaticData['division_teams'] as $division => $tmp) {
                $roundMatches = $this->redis->getPlayInMatchList($seasonId, $division, [$lastRound]);
                $matchIds = json_decode($roundMatches[$lastRound], true);
                $matchInfos = Redis('Match')->getMatchList($matchIds, ['host_id', 'guest_id', 'host_score', 'guest_score']);
                $matchSeasonTeams = [];
                foreach ($matchInfos as $idx => $matchInfo) {
                    if ($matchInfo['host_score'] || $matchInfo['guest_score']) {
                        if ($matchInfo['host_score'] > $matchInfo['guest_score']) {
                            $matchSeasonTeams[] = !$idx ? $matchInfo['guest_id'] : $matchInfo['host_id'];
                        } else {
                            $matchSeasonTeams[] = !$idx ? $matchInfo['host_id'] : $matchInfo['guest_id'];
                        }
                    }
                }
                if (count($matchSeasonTeams) != 2) {
                    continue;
                }

                $newDivisionMatchSeasonTeams[$division][$matchSeasonTeams[0]] = $matchSeasonTeams[1];
            }
        }

        //必须等东西部全部打完本轮，才能进行下轮
        if(count($newDivisionMatchSeasonTeams) >= 2) {
            $matchNum = 0;
            foreach ($newDivisionMatchSeasonTeams as $newMatchSeasonTeams) {
                $matchNum += count($newMatchSeasonTeams);
            }
            $newMatchId = Redis('Match')->getNewMatchId($matchNum);
            $matchId = $newMatchId - $matchNum;
            $recommendMatchList = [];
            foreach ($newDivisionMatchSeasonTeams as $division => $newMatchSeasonTeams) {
                $newMatches = [];
                foreach ($newMatchSeasonTeams as $hostSeasonTeamId => $guestSeasonTeamId) {
                    ++$matchId;
                    $matchTime = $startTime + ($round - 1) * self::$tmpStaticData['params']['round_space'];
                    Redis('Match')->setMatchInfo($matchId, [
                        'season_id' => $seasonId,
                        'host_id' => $hostSeasonTeamId,
                        'guest_id' => $guestSeasonTeamId,
                        'status' => self::MATCH_STATUS_1,
                        'type' => Model_User_Fight::FIGHT_TYPE_SEASON,
                        'subtype' => self::SUB_STAGE_TYPE_2,
                        'round' => $round,
                        'division' => $division,
                        'is_rise' => (in_array($hostSeasonTeamId, $divisionRiseSeasonTeamList[$division]) && in_array($guestSeasonTeamId, $divisionRiseSeasonTeamList[$division])) ? 1 : 0,
                        'start_time' => $matchTime,
                        'report_id' => 0,
                    ], self::EXPIRE_TIME);
                    $recommendMatchList[$matchId] = $matchTime;
                    $this->redis->setSeasonTeamInfo($hostSeasonTeamId, ['playin_match_id' => $matchId, 'match_time' => $matchTime]);
                    $this->redis->setSeasonTeamInfo($guestSeasonTeamId, ['playin_match_id' => $matchId, 'match_time' => $matchTime]);
                    $newMatches[] = $matchId;
                }
                $this->redis->setPlayInMatchList($seasonId, $division, $round, $newMatches, self::EXPIRE_TIME);
            }
            $this->redis->setSeasonInfo($seasonId, ['playin_round' => $round]);
            //普通联赛
            if($seasonInfo['type'] == self::COMMON_TYPE){
                M('User_SeasonLink')->addSundayRecommendMatchList($seasonInfo['server_id'], $seasonInfo['level'], $recommendMatchList);
            }
            Redis()->commitMulti();
        }
        return true;
    }

    /**
     * 生成季后赛
     * @param $period
     * @param $seasonId
     */
    private function createOffSchedule($period, $seasonId) {
        $startTime = strtotime($period) + 6 * 86400 + self::$tmpStaticData['params']['start_time'];
        //每轮对应的球队数量（对应1个分区-东部）
        $roundTeams = [1 => 8, 2 => 4, 3 => 2, 4 => 1];
        $seasonInfo = $this->redis->getSeasonInfo($seasonId, ['playin_time', 'playoff_time', 'playoff_round', 'level', 'server_id', 'allstar_stage', 'type', 'type_id' ,'sub_type_id']);
        //未打完附加赛或已打完季后赛
        if (!$seasonInfo['playin_time'] || $seasonInfo['playoff_time']) {
            return false;
        }

        //成就
        $roundAchievementTypes = [
            1 => Model_User_Achievement::SUBTYPE_SEASON_PLAYOFF_JOIN,
            2 => Model_User_Achievement::SUBTYPE_SEASON_PLAYOFF_AREA_SEMIFINAL,
            3 => Model_User_Achievement::SUBTYPE_SEASON_PLAYOFF_AREA_FINALS,
            4 => Model_User_Achievement::SUBTYPE_SEASON_FINALS_JOIN,
        ];

        //限时联赛目标
        $deadlineSeasonTargets = [
            1 => "playoff",
            2 => "area_semi",
            3 => "area_final",
            4 => "final",
        ];

        //足迹
        $roundFootprintTypes = [
            1 => Model_User_Footprint::SUBTYPE_SEASON_PLAYOFF_JOIN,
            //2 => Model_User_Footprint::SUBTYPE_SEASON_PLAYOFF_AREA_SEMIFINAL,
            //3 => Model_User_Footprint::SUBTYPE_SEASON_PLAYOFF_AREA_FINALS,
            //4 => Model_User_Footprint::SUBTYPE_SEASON_FINALS_JOIN,
        ];

        $seasonPlayerList = [];
        $newDivisionMatchSeasonTeams = [];
        if(!$seasonInfo['playoff_round']) {
            $round = 1;
            //直接生成赛程
            foreach (self::$tmpStaticData['division_teams'] as $division => $staticTeamIds) {
                $seasonTeamList = $this->redis->getSeasonTeamList($seasonId, $staticTeamIds);
                $seasonTeamIds = array_values($seasonTeamList);
                $seasonTeams = $this->redis->getSeasonTeamInfoList($seasonTeamIds, ['finally_rank', 'player_id']);
                $rankSeasonList = [];
                foreach ($seasonTeams as $index => $seasonTeam) {
                    $rankSeasonList[$seasonTeam['finally_rank']] = $seasonTeamIds[$index];
                    $seasonPlayerList[$seasonTeamIds[$index]] = $seasonTeam['player_id'];
                }

                foreach ([1 => 8, 2 => 7, 3 => 6, 4 => 5] as $homeRank => $awayRank) {
                    if (!isset($rankSeasonList[$homeRank])) {
                        echo date('Y-m-d H:i:s'), ", season_id:", $seasonId, ", division=", $division, ", 未找到finally_rank=", $homeRank, PHP_EOL;
                    }
                    if (!isset($rankSeasonList[$awayRank])) {
                        echo date('Y-m-d H:i:s'), ", season_id:", $seasonId, ", division=", $division, ", 未找到finally_rank=", $awayRank, PHP_EOL;
                    }
                    $newDivisionMatchSeasonTeams[$division][$rankSeasonList[$homeRank]] = $rankSeasonList[$awayRank];
                }
            }
        } else {
            $lastRound = $seasonInfo['playoff_round'];
            $round = $lastRound + 1;

            $sortSeasonTeamList = [];
            foreach ([1, 2] as $division) {
                $roundMatches = $this->redis->getPlayoffMatchList($seasonId, $division, [$lastRound]);
                if (!$roundMatches[$lastRound]) {
                    return false;
                }

                $matchSeasonTeams = [];
                $matchIds = json_decode($roundMatches[$lastRound], true);
                $matchInfos = Redis('Match')->getMatchList($matchIds, ['host_id', 'guest_id', 'host_score', 'guest_score']);
                foreach ($matchIds as $idx => $matchId) {
                    $seasonTeamId = 0;
                    if ($matchInfos[$idx]['host_score'] >= 4) {
                        $seasonTeamId = $matchInfos[$idx]['host_id'];
                    } else if($matchInfos[$idx]['guest_score'] >= 4) {
                        $seasonTeamId = $matchInfos[$idx]['guest_id'];
                    }
                    if ($seasonTeamId) {
                        $matchSeasonTeams[] = $seasonTeamId;
                    }
                }

                if (count($matchSeasonTeams) != $roundTeams[$round]) {
                    return false;
                }

                $divisionRankSeasonTeamList = [];
                $seasonTeams = $this->redis->getSeasonTeamInfoList($matchSeasonTeams, ['finally_rank', 'win', 'lose', 'join_time', 'diff_score', 'total_score', 'player_id']);
                foreach ($seasonTeams as $idx => $seasonTeam) {
                    if($round == 4) {
                        $sortSeasonTeamList[$matchSeasonTeams[$idx]] = $this->rankScore($seasonTeam);
                    } else {
                        $divisionRankSeasonTeamList[$matchSeasonTeams[$idx]] = $seasonTeam['finally_rank'];
                    }
                    $seasonPlayerList[$matchSeasonTeams[$idx]] = $seasonTeam['player_id'];
                }

                if($round != 4) {
                    $endIdx = count($matchSeasonTeams) - 1;
                    for ($i = 0; $i < count($matchSeasonTeams) / 2; $i++) {
                        //常规赛排名决定季后赛主客场
                        if ($divisionRankSeasonTeamList[$matchSeasonTeams[$i]] < $divisionRankSeasonTeamList[$matchSeasonTeams[$endIdx - $i]]) {
                            $newDivisionMatchSeasonTeams[$division][$matchSeasonTeams[$i]] = $matchSeasonTeams[$endIdx - $i];
                        } else {
                            $newDivisionMatchSeasonTeams[$division][$matchSeasonTeams[$endIdx - $i]] = $matchSeasonTeams[$i];
                        }
                    }
                }
            }

            if($round == 4) {
                //总决赛一定要等东/西部都产生冠军
                if (count($sortSeasonTeamList) != 2) {
                    return false;
                }
                //总决赛按照排名规则决定主场优势
                arsort($sortSeasonTeamList);
                $matchSeasonTeams = array_keys($sortSeasonTeamList);
                $newDivisionMatchSeasonTeams[0][$matchSeasonTeams[0]] = $matchSeasonTeams[1];
            }
        }

        if ($newDivisionMatchSeasonTeams) {
            $matchNum = 0;
            foreach ($newDivisionMatchSeasonTeams as $newMatchSeasonTeams) {
                $matchNum += count($newMatchSeasonTeams);
            }
            //比赛开始时间=上一轮最后一场比赛开始时间+每轮的间隔时间(2=2轮附加赛)
            $roundStartTime = $startTime + (2 + $round - 1) * self::$tmpStaticData['params']['round_space'] +
                ($round - 1) * 6 * self::$tmpStaticData['params']['match_space'];
            //每2个球队之间至少打4场比赛+这两球队的大比分比赛(1 + 4 = 5)
            //小比赛主客场规则2 2 1 1 1
            $matchNum *= 5;
            $newMatchId = Redis('Match')->getNewMatchId($matchNum);
            $matchId = $newMatchId - $matchNum;
            $recommendMatchList = [];
            foreach ($newDivisionMatchSeasonTeams as $division => $newMatchSeasonTeams) {
                $newMatches = [];
                foreach ($newMatchSeasonTeams as $hostSeasonTeamId => $guestSeasonTeamId) {
                    ++$matchId;
                    $matchPid = $matchId;
                    $matchIds = [];
                    for ($i = 0; $i < 4; $i++) {
                        ++$matchId;
                        $matchIds[] = $matchId;
                        $matchStartTime = $roundStartTime + $i * self::$tmpStaticData['params']['match_space'];
                        Redis('Match')->setMatchInfo($matchId, [
                            'season_id' => $seasonId,
                            'host_id' => $i < 2 ? $hostSeasonTeamId : $guestSeasonTeamId,
                            'guest_id' => $i < 2 ? $guestSeasonTeamId : $hostSeasonTeamId,
                            'status' => self::MATCH_STATUS_1,
                            'type' => Model_User_Fight::FIGHT_TYPE_SEASON,
                            'subtype' => self::SUB_STAGE_TYPE_3,
                            'round' => $round,
                            'match_pid' => $matchPid,
                            'start_time' => $matchStartTime,
                            'report_id' => 0,
                            'division' => $division,
                        ], self::EXPIRE_TIME);
                        $recommendMatchList[$matchId] = $matchStartTime;
                    }
                    Redis('Match')->setMatchInfo($matchPid, [
                        'season_id' => $seasonId,
                        'host_id' => $hostSeasonTeamId,
                        'guest_id' => $guestSeasonTeamId,
                        'host_player_id' => $seasonPlayerList[$hostSeasonTeamId],
                        'guest_player_id' => $seasonPlayerList[$guestSeasonTeamId],
                        'host_score' => 0,  //主队大比分
                        'guest_score' => 0, //客队大比分
                        'type' => Model_User_Fight::FIGHT_TYPE_SEASON,
                        'subtype' => self::SUB_STAGE_TYPE_3,
                        'round' => $round,
                        'start_time' => $roundStartTime,
                        'matches' => json_encode($matchIds),
                        'division' => $division,
                        'status' => self::MATCH_STATUS_1,
                    ], self::EXPIRE_TIME);
                    foreach ([$hostSeasonTeamId, $guestSeasonTeamId] as $seasonTeamId) {
                        if (!empty($seasonPlayerList[$seasonTeamId])) {
                            $this->redis->setSeasonReward($seasonInfo['type'],$seasonInfo['type_id'],$seasonInfo['sub_type_id'],$period, $seasonPlayerList[$seasonTeamId], Constant_Param::SEASON_REWARD_TYPE_PLAYOFF_ROUND, ['num' => $round], self::EXPIRE_TIME);
                            //限时联赛红点
                            if($seasonInfo['type'] == self::SEASON_TYPE_DEADLINE){
                                M('User_Flag')->triggerFlag($seasonPlayerList[$seasonTeamId], 'deadlineSeason', [
                                    'period' => $period,
                                    'season_info' => $seasonInfo
                                ]);
                            }else{
                                //更新赛季红点
                                M('User_Flag')->triggerFlag($seasonPlayerList[$seasonTeamId], 'season', [
                                    'period' => $period,
                                    'season_info' => $seasonInfo
                                ]);
                            }


                            //普通联赛
                            if($seasonInfo['type'] == self::COMMON_TYPE){
                                //成就-季后赛轮次
                                if (isset($roundAchievementTypes[$round])) {
                                    M('User_Achievement')->triggerAddAchievement($seasonPlayerList[$seasonTeamId], $roundAchievementTypes[$round]);
                                }

                                //足迹-季后赛轮次
                                if (isset($roundFootprintTypes[$round])) {
                                    M('User_Footprint')->triggerAddFootprint($seasonPlayerList[$seasonTeamId], $roundFootprintTypes[$round]);
                                }
                            }else if($seasonInfo['type'] == self::SEASON_TYPE_DEADLINE){
                                //目标-季后赛轮次
                                if (isset($deadlineSeasonTargets[$round]) && !empty($seasonPlayerList[$seasonTeamId])) {
                                    //限时联赛，季后赛轮次目标++
                                    Redis('DeadlineSeason')->hincrPlayerDeadlineSeason($seasonPlayerList[$seasonTeamId], $deadlineSeasonTargets[$round], 1);
                                }
                            }
                        }
                        $this->redis->setSeasonTeamInfo($seasonTeamId, ['playoff_match_id' => $matchPid, 'match_time' => $roundStartTime]);
                    }

                    $newMatches[] = $matchPid;
                }
                $this->redis->setPlayoffMatchList($seasonId, $division, $round, $newMatches, self::EXPIRE_TIME);
            }
            $this->redis->setSeasonInfo($seasonId, ['playoff_round' => $round]);
            //普通联赛
            if($seasonInfo['type'] == self::COMMON_TYPE){
                M('User_SeasonLink')->addSundayRecommendMatchList($seasonInfo['server_id'], $seasonInfo['level'], $recommendMatchList);
            }
            Redis()->commitMulti();
        }
    }

    /**
     * 获取玩家段位
     * @param $playerId
     * @return int
     */
    public function getLevel($playerId, $field='level') {
        $playerSeason = $this->redis->getPlayerSeasonInfo($playerId, self::COMMON_TYPE, [$field]);
        if (empty($playerSeason[$field])) {
            return 1;
        }
        return (int)$playerSeason[$field];
    }

    /**
     * 更新玩家段位
     * @param $playerId
     * @param $oldLevel
     * @param $newLevel
     * @param $levelPeriod
     */
    private function updateLevel($playerId, $oldLevel, $newLevel, $levelPeriod) {
        if ($playerId != $this->uid) {
            $this->setPlayerId($playerId);
        }
        $playerSeason = $this->redis->getPlayerSeasonInfo($playerId, self::COMMON_TYPE, ['max_level']);
        $update = [
            'level' => $newLevel,
            'level_period' => $levelPeriod,
        ];
        if ($newLevel > $playerSeason['max_level']) {
            $update['max_level'] = $newLevel;
            M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_SEASON_LEVEL, 0, 0, ['num' => $newLevel]);
            //最高段位更新，检查更新基金红点
            M('User_Flag')->triggerFlag($playerId, 'activityFund');
        }
        $this->redis->setPlayerSeasonInfo($playerId, self::COMMON_TYPE, $update, $this->playerExpireTime);

        if ($newLevel != $oldLevel) {
            //获取玩家当前段位战力
            $ability = Redis('Player')->getPlayerAbilityByLevelScore($this->serverId, $playerId, $oldLevel);
            //增加玩家段位战力记录
            Redis('Player')->addPlayerAbilityByLevel($this->serverId, $playerId, $newLevel, $ability);
            //删除玩家历史段位战力
            Redis('Player')->remPlayerAbilityByLevel($this->serverId, $playerId, $oldLevel);
            //升到触发
            M('Common_Tracer')->activity([
                Constant_Param::ACTIVITY_PLAYER_SEASON_LEVEL => 1
            ], $playerId, tt_time(), [
                Constant_Param::ACTIVITY_PLAYER_SEASON_LEVEL => $newLevel
            ]);

        }

        if ($newLevel > $oldLevel){
            //足迹升段
            M('User_Footprint')->triggerAddFootprint($playerId, Model_User_Footprint::SUBTYPE_SEASON_LEVEL_UPGRADE);
        }
    }

    /**
     * 获取当前玩家参与的批次号
     * @return array
     */
    public function getCurrentPeriod() {
        $periods = [$this->period];
        if (date('N') >= 6) {
            array_unshift($periods, tt_monday_date_format(1));
        }
        $currentSeasonTeamId = 0;
        $currentPeriod = 0;
        foreach ($periods as $period) {
            $seasonTeamId = $this->redis->getPlayerSeasonTeam($this->uid, self::COMMON_TYPE, $period);
            if ($seasonTeamId) {
                $currentSeasonTeamId = $seasonTeamId;
                $currentPeriod = $period;
                break;
            }
        }

        return [$currentSeasonTeamId, $currentPeriod];
    }

    /**
     * 获取我加入的赛季
     * @return array
     */
    public function getMyPeriod() {
        $isOver = false;
        list($seasonTeamId, $period) = $this->getCurrentPeriod();
        if ($seasonTeamId) {
            $seasonTeamInfo = $this->redis->getSeasonTeamInfo($seasonTeamId, ['out_stage']);
            if ($seasonTeamInfo['out_stage']) {
                $isOver = true;
            }
        }
        return [
            'period' => $period,
            'is_over' => $isOver,
        ];
    }

    /**
     * 每周一自动更新玩家段位
     * @return bool
     * @throws Exception
     */
    public function cronUpdateLevel() {
        $date = date('Ymd');
        if ($date != $this->period) {
            return false;
        }

        $lockKey = tt_create_rkey(['LOCK:SEASON_LEVEL_UPDATE', $this->period]);
        if (!$this->addLock($lockKey, 86400, false)) {
            return false;
        }

        //超过1周没参与的玩家(已经是本周一，所以减2)
        $lastPeriod = tt_monday_date_format(-2);
        $start = 0;
        $count = 100;
        $id = 0;
        while(true) {
            $list = Dao('Game_PlayerSeason')->query("id > ? and type = ? and level > ? and level_period between ? and ?", array($id, self::COMMON_TYPE, 2, 1, $lastPeriod), 'id, player_id', 'id asc', $start, $count);
            if(empty($list)) {
                break;
            }

            foreach ($list as $row) {
                $id = $row['id'];
                $this->setPlayerId($row['player_id']);
                $this->getLevelLock($row['player_id'], $this->period);
            }

            Redis()->commitMulti();
            $start += $count;
        }
        return true;
    }

    /**
     * 赛季卡牌继承
     * @param $mainCardsId
     * @param $inheritCardsId
     * @param $inheritCardInfo
     */
    public function inherit($mainCardsId, $inheritCardsId, $inheritCardInfo) {
        $seasonTeamId = $this->redis->getPlayerSeasonTeam($this->uid, self::COMMON_TYPE, $this->period);
        if (empty($seasonTeamId)) {
            return false;
        }

        $seasonTeamInfo = $this->redis->getSeasonTeamInfo($seasonTeamId, ['season_id']);
        if (empty($seasonTeamInfo['season_id'])) {
            return false;
        }
        $types = array_keys(self::DATA_TYPE_FIELDS);
        $inheritMember = $inheritCardsId.'|'.$seasonTeamId;
        $mainMember = $mainCardsId.'|'.$seasonTeamId;
        $scores = $this->redis->getSeasonDatas($seasonTeamInfo['season_id'], $types, $inheritMember);
        foreach ($types as $idx => $type) {
            if (empty($scores[$idx])) {
                continue;
            }
            $this->redis->setSeasonDataList($seasonTeamInfo['season_id'], $type, $mainMember, $scores[$idx], self::EXPIRE_TIME);
            $this->redis->delSeasonDataList($seasonTeamInfo['season_id'], $type, $inheritMember);
        }

        //联赛排名
        $types = array_keys($this->rankTypeList);
        $scores = $this->redis->zScoresRegularRank($seasonTeamInfo['season_id'], $types, self::STAGE_TYPE_1, $inheritCardsId);
        foreach ($types as $idx => $type) {
            if (empty($scores[$idx])) {
                continue;
            }
            $this->redis->delRegularRank($seasonTeamInfo['season_id'], $type, self::STAGE_TYPE_1, $inheritCardsId);
            $this->redis->zAddRegularRank($seasonTeamInfo['season_id'], $type, self::STAGE_TYPE_1, $mainCardsId, $scores[$idx], self::EXPIRE_TIME);
        }

        $types = [Model_User_Honor::HONOR_TYPE_ALL_TEAM1, Model_User_Honor::HONOR_TYPE_ALL_DEFENSIVE_TEAM1];
        $scores = $this->redis->getSeasonFantasyScores($seasonTeamInfo['season_id'], $types, $inheritCardsId);
        foreach ($types as $idx => $type) {
            if (empty($scores[$idx])) {
                continue;
            }
            $this->redis->zIncrSeasonFantasyScore($seasonTeamInfo['season_id'], $type, $mainCardsId, $scores[$idx], self::EXPIRE_TIME);
            $this->redis->delSeasonFantasyScore($seasonTeamInfo['season_id'], $type, $inheritCardsId);
        }

        //100季中赛
        $rounds = [0, 1, 2, 3, 4, 100];
        $scores = $this->redis->getSeasonTeamFantasyScores($seasonTeamInfo['season_id'], $seasonTeamId, $rounds, $inheritCardsId);
        $exists = $this->redis->existSeasonDataPcids($seasonTeamInfo['season_id'], $seasonTeamId, $rounds, $inheritCardsId);
        $dataInfos = $this->redis->getSeasonRoundDataInfos($seasonTeamInfo['season_id'], $seasonTeamId, $rounds, $inheritCardsId);
        foreach ($rounds as $idx => $round) {
            if (!empty($scores[$idx])) {
                $this->redis->zIncrSeasonTeamFantasyScore($seasonTeamInfo['season_id'], $seasonTeamId, $round, $mainCardsId, $scores[$idx], self::EXPIRE_TIME);
                $this->redis->delSeasonTeamFantasyScore($seasonTeamInfo['season_id'], $seasonTeamId, $round, $inheritCardsId);
            }

            if (!empty($exists[$round])) {
                $this->redis->sAddSeasonDataPcidList($seasonTeamInfo['season_id'], $seasonTeamId, $round, $mainCardsId, self::EXPIRE_TIME);
                $this->redis->delSeasonDataPcidList($seasonTeamInfo['season_id'], $seasonTeamId, $round, $inheritCardsId);
            }

            if(!empty($dataInfos[$round])) {
                $this->redis->setSeasonData($seasonTeamInfo['season_id'], $seasonTeamId, $round, $mainCardsId, $dataInfos[$round], self::EXPIRE_TIME);
                $this->redis->delSeasonData($seasonTeamInfo['season_id'], $seasonTeamId, $round, $inheritCardsId);
            }
        }

        if(!empty($inheritCardInfo['season_team_id'])) {
            Redis('Cards')->changeCardMatchList($inheritCardInfo['season_team_id'], $mainCardsId, $inheritCardsId);
        }

        return true;
    }

    /**
     * 赛季教练卡继承
     */
    public function coachInherit($mainCardsId, $inheritCardsId) {
        $seasonTeamId = $this->redis->getPlayerSeasonTeam($this->uid, self::COMMON_TYPE, $this->period);
        if (empty($seasonTeamId)) {
            return false;
        }

        $seasonTeamInfo = $this->redis->getSeasonTeamInfo($seasonTeamId, ['season_id']);
        if (empty($seasonTeamInfo['season_id'])) {
            return false;
        }

        //主教练和教练组
        foreach ([0, 1] as $type) {
            $times = $this->redis->getCoachTimes($seasonTeamInfo['season_id'], $seasonTeamId, $type, $inheritCardsId);
            if ($times) {
                $this->redis->addCoachTimes($seasonTeamInfo['season_id'], $seasonTeamId, $type, $mainCardsId, $times, $this->playerExpireTime);
            }
            $this->redis->remCoachTimes($seasonTeamInfo['season_id'], $seasonTeamId, $type, $inheritCardsId);
        }
        return true;
    }

    /**
     * 合同是否足够
     * @param $playerId
     * @return array
     */
    public function agreement($playerId) {
        $level = $this->getLevel($playerId);
        $staticLevel = Static_Data::getSeasonLevelInfo($level);
        $playerResource = Redis('Resource')->getById($playerId, ['agreement']);
        return [
            'ok' => $playerResource['agreement'] >= $staticLevel['agreement'],
            'value' => self::MIN_EFFECT,
        ];
    }

    /**
     * 扣除合同
     * @param $playerId
     * @return float|int
     */
    public function costAgreement($playerId) {
        $level = $this->getLevel($playerId);
        $staticLevel = Static_Data::getSeasonLevelInfo($level);
        $playerResource = Redis('Resource')->getById($playerId, ['agreement']);
        $effect = 1;
        if ((int)$playerResource['agreement'] < $staticLevel['agreement']) {
            $cost = (int)$playerResource['agreement'];
            $effect = self::MIN_EFFECT;
        } else {
            $cost = $staticLevel['agreement'];
        }
        $exchange = [];
        tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_AGREEMENT, 0, $cost]], $exchange);
        try {
            M('User_Player')->setPlayerId($playerId)->exchange($exchange, 1);
        } catch (Exception $e) {}
        return $effect;
    }

    /**
     * 更新季中赛小组排名(只有季中赛调用)
     * @param $seasonId
     * @param bool $isLast：是否是最后一次更新
     * @return bool
     * @throws Exception
     */
    public function queueMidSeasonRank($seasonId, $isLast = false) {
        $seasonInfo = $this->redis->getSeasonInfo($seasonId, ['mid_group_time', 'period']);
        if (!$isLast && $seasonInfo['mid_group_time']) {
            return false;
        }
        $this->staticData();
        $seasonTeamIds = $this->redis->getSeasonTeamList($seasonId);
        $values = array_values($seasonTeamIds);
        $seasonTeams = $this->redis->getSeasonTeamInfoList($values, ['mid_win', 'mid_lose', 'mid_player_win', 'mid_player_lose','join_time', 'mid_diff_score', 'mid_total_score', 'team_id']);
        $groupRanks = $groupDivision = [];
        $nowTime = tt_time();
        foreach ($seasonTeams as $index => $seasonTeamInfo) {
            if (!$seasonTeamInfo['join_time']) {
                $seasonTeamInfo['join_time'] = $nowTime;
            }
            $midGroup = self::$tmpStaticData['mid_team_group'][$seasonTeamInfo['team_id']];
            $groupDivision[$midGroup] = self::$tmpStaticData['teams'][$seasonTeamInfo['team_id']];
            $groupRanks[$midGroup][$values[$index]] = $this->midRankScore($seasonTeamInfo);
        }

        $outSeasonTeams = $secondDivisionSort = [];
        foreach ($groupRanks as $group => $sorts) {
            arsort($sorts);
            $rank = 0;
            foreach ($sorts as $seasonTeamId => $sortVal) {
                ++$rank;
                $updateArr = array(
                    'mid_group_rank'=>$rank,
                );
                if($rank == 1){
                    $updateArr['mid_promote'] = 1;
                }
                // 小组3，4，5名确定无法进入淘汰赛
                if ($rank > 2) {
                    $outSeasonTeams[$seasonTeamId] = 1;
                    $updateArr['mid_promote'] = 0;
                }
                //小组第二名排序
                if($rank == 2){
                    $secondDivisionSort[$groupDivision[$group]][$seasonTeamId] = $sortVal;
                }
                //更新小组排名
                $this->redis->setSeasonTeamInfo($seasonTeamId, $updateArr);
            }
        }

        //东西部最好的小组第二名晋级季后赛
        foreach ($secondDivisionSort as $division =>$sortList){
            $divisionRank = 0;
            arsort($sortList);
            foreach ($sortList as $secTeamId =>$secSort){
                $divisionRank ++;
                $isPromote = 0;
                if($divisionRank == 1){
                    $isPromote = 1;
                }else{
                    $outSeasonTeams[$secTeamId] = 1;
                }
                //更新是否晋级淘汰赛
                $this->redis->setSeasonTeamInfo($secTeamId, array('mid_promote' => $isPromote));
            }
        }

        Redis()->commitMulti();

        //更新赛季状态
        if ($isLast) {
            //确定未进入季后赛发放赛季奖励
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SEASON, $seasonId, 'midSeasonReward', [
                'season_id' => $seasonId, 'stage' => self::SUB_STAGE_TYPE_101, 'out_round' => 1, 'season_team_ids' => $outSeasonTeams]);
            Redis()->commitMulti();
        }
        return true;
    }

    /**
     * 季中赛小组赛排名规则
     * @param $seasonTeamInfo
     * @return float
     */
    private function midRankScore($seasonTeamInfo, $isPlayoff = 0) {
        $groupFirst = $isPlayoff && $seasonTeamInfo['mid_group_rank'] == 1?1:0;
        $matchNum = $seasonTeamInfo['mid_win'] + $seasonTeamInfo['mid_lose'];
        $winRate = $matchNum > 0 ? (int)($seasonTeamInfo['mid_win'] / $matchNum * 1000) : 0;
        $diffAvg = $matchNum > 0 ? (int)($seasonTeamInfo['mid_diff_score'] / $matchNum * 100) : 0;
        $diffAvg += 50000;
        return (int)(sprintf("%01d", $groupFirst).sprintf("%04d", $winRate).sprintf("%02d", $seasonTeamInfo['mid_win']).
                sprintf("%05d", $diffAvg).sprintf("%05d", $seasonTeamInfo['mid_total_score'])) + tt_rank_decimal($seasonTeamInfo['join_time']);
    }

    /**
     * 检查季中赛比赛结束(小组赛+季后赛都要调用)
     * @param $period
     * @param $stage
     * @param $seasonId
     * @return bool
     * @throws Exception
     */
    public function queueMidSeasonFinish($period, $stage, $seasonId) {
        //周五后才需要检查比赛是否打完
        if (date('N') < 5 || $stage < self::SUB_STAGE_TYPE_101) {
            return false;
        }
        $this->staticData();

        $nowTime = tt_time();
        $seasonInfo = $this->redis->getSeasonInfo($seasonId, ['mid_group_time', 'mid_round', 'mid_playoff_time']);
        $isFinish = false;
        if ($stage == self::SUB_STAGE_TYPE_101) {
            if (!empty($seasonInfo['mid_group_time']) || empty(self::$tmpStaticData['mid_matches'])) {
                return false;
            }
            //小组赛比赛总数量
            $groupMatchCount = count(self::$tmpStaticData['mid_matches']);
            if($groupMatchCount <= 0){
                return false;
            }
            //小组赛未结束
            $finishCount = 0;
            $matchIds = $this->redis->getMidMatchList($seasonId, 1);
            $matches = Redis('Match')->getMatchList($matchIds, ['status']);
            foreach ($matches as $match) {
                if ($match['status'] == self::MATCH_STATUS_3) {
                    $finishCount ++;
                }else{
                    break;
                }
            }
            if($finishCount >= $groupMatchCount){
                $isFinish = true;
            }
            if ($isFinish) {
                $this->redis->setSeasonInfo($seasonId, ['mid_group_time' => $nowTime]);
                //比赛都结束了，最后一次更新小组排名
                $this->queueMidSeasonRank($seasonId, true);
            }
        } else if ($stage == self::SUB_STAGE_TYPE_102) {
            if (!empty($seasonInfo['mid_playoff_time'])) {
                return false;
            }
            $finishCount = 0;
            $matchNumList = array(2=>4,3=>2,4=>1);
            $matchIds = $this->redis->getMidMatchList($seasonId, $seasonInfo['mid_round']);
            $matches = Redis('Match')->getMatchList($matchIds, ['status']);
            foreach ($matches as $match) {
                if ($match['status'] == self::MATCH_STATUS_3) {
                    $finishCount ++;
                }else{
                    break;
                }
            }
            if($finishCount >= $matchNumList[$seasonInfo['mid_round']]){
                $isFinish = true;
            }
            //总决赛已结束
            if ($seasonInfo['mid_round'] >= 4 && $isFinish) {
                $this->redis->setSeasonInfo($seasonId, ['mid_playoff_time' => $nowTime]);
            }
        }else{
            return false;
        }
        if ($isFinish && $seasonInfo['mid_round'] < 4) {
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SEASON, $period, 'midSeasonOffSchedule', [
                'period' => $period, 'season_id' => $seasonId]);
        }
        Redis()->commitMulti();
        return true;
    }

    /**
     * 发放季中赛淘汰奖励
     * @param $seasonId
     * @param $stage
     * @param $outRound
     * @param $seasonTeamIdList
     * @return bool
     * @throws Exception
     */
    public function queueMidSeasonReward($seasonId, $stage, $outRound, $seasonTeamIdList) {
        if($stage != self::SUB_STAGE_TYPE_101 && $stage != self::SUB_STAGE_TYPE_102){
            return false;
        }
        $this->staticData();
        $nowTime = tt_time();
        $seasonInfo = $this->redis->getSeasonInfo($seasonId, ['level', 'period', 'allstar_stage', 'type', 'type_id', 'sub_type_id']);
        $seasonTeamIds = array_keys($seasonTeamIdList);
        $seasonTeams = $this->redis->getSeasonTeamInfoList($seasonTeamIds, ['player_id', 'mid_out_round', 'mid_player_win', 'mid_player_lose', 'mid_win', 'mid_lose', 'team_id', 'npc_id']);
        $seasonTeamList = [];
        foreach ($seasonTeams as $idx => $seasonTeam) {
            $seasonTeamList[$seasonTeamIds[$idx]] = $seasonTeam;
        }
        $staticRewards = self::$tmpStaticData['mid_season_rewards'][$seasonInfo['level']];
        foreach ($seasonTeamIdList as $seasonTeamId => $outRoundRank) {
            $updateSeasonTeam = [
                'mid_reward_id' => !empty($staticRewards[$outRoundRank])?$staticRewards[$outRoundRank]:0,
                'mid_out_round' => $outRoundRank,
            ];

            if ($updateSeasonTeam['mid_reward_id'] && $seasonTeamList[$seasonTeamId]['player_id'] && empty($seasonTeamList[$seasonTeamId]['mid_out_round'])) {
                $exchange = [];
                $rewardDetail = Static_Data::getRewardDetailInfo($updateSeasonTeam['mid_reward_id']);
                tt_reward_to_exchange($rewardDetail['awards'], $exchange);
                M('User_Player')->setPlayerId($seasonTeamList[$seasonTeamId]['player_id'])->exchange($exchange);
            }
            //没有玩家的NPC球队，不显示战报
            if(empty($seasonTeamList[$seasonTeamId]['player_id'])){
                $updateSeasonTeam['mid_report_time'] = $nowTime;
            }
            $this->redis->setSeasonTeamInfo($seasonTeamId, $updateSeasonTeam);
            //季中赛冠军
            if($seasonTeamList[$seasonTeamId]['player_id'] && $outRoundRank == 5){
                //季中赛冠军奖杯只给玩家
                $championPlayer = $this->showPlayerInfo($seasonTeamList[$seasonTeamId]['player_id']);
                M('User_Honor')->triggerAddHonor($seasonTeamList[$seasonTeamId]['player_id'], Model_User_Honor::HONOR_TYPE_MIDSEASON_CHAMPION, [
                    'win' => $seasonTeamList[$seasonTeamId]['mid_win'],
                    'lose' => $seasonTeamList[$seasonTeamId]['mid_lose'],
                    'season' => $seasonInfo['period'],
                    'season_level' => $seasonInfo['level'],
                    'ability' => $championPlayer['ability'],
                ], ['refer' => $seasonTeamId]);

                //季中赛获得不败战绩(小组赛+淘汰赛)
                if(empty($seasonTeamList[$seasonTeamId]['mid_player_lose'])){
                    $this->setPlayerId($seasonTeamList[$seasonTeamId]['player_id']);
                    $this->redis->hIncrBySeasonReward($seasonInfo['type'],$seasonInfo['type_id'],$seasonInfo['sub_type_id'],$seasonInfo['period'], $seasonTeamList[$seasonTeamId]['player_id'], Constant_Param::SEASON_REWARD_TYPE_MID_SEASON_NO_FAIL, ['num' => 1], self::EXPIRE_TIME);
                }
            }

            if($outRoundRank == 5){
                $this->redis->setSeasonInfo($seasonId, array('mid_champion'=>$seasonTeamId));
                if ($seasonTeamList[$seasonTeamId]['player_id']) {
                    $showPlayer = $this->showPlayerInfo($seasonTeamList[$seasonTeamId]['player_id']);
                } else {
                    $showPlayer = $this->showTeamInfo($seasonInfo['type'], $seasonInfo['level'], $seasonTeamList[$seasonTeamId]['team_id'], $seasonTeamList[$seasonTeamId]['npc_id'], ['season_level' => $seasonInfo['level']]);
                }
                $this->redis->setSeasonHonor($seasonId, Model_User_Honor::HONOR_TYPE_MIDSEASON_CHAMPION, 0, [
                    'player_id' => $seasonTeamList[$seasonTeamId]['player_id'] ?? 0,
                    'snap_player' => json_encode($showPlayer),
                    'score' => 0,
                    'create_time' => $nowTime,
                ], self::HISTORY_EXPIRE_TIME);
                $this->redis->setSeasonHonorList($seasonId, Model_User_Honor::HONOR_TYPE_MIDSEASON_CHAMPION, [0], self::HISTORY_EXPIRE_TIME);
            }

            //小组赛全胜X次
            if(!empty($seasonTeamList[$seasonTeamId]['player_id']) && empty($seasonTeamList[$seasonTeamId]['mid_player_lose'])){
                M('User_Achievement')->triggerAddAchievement($seasonTeamList[$seasonTeamId]['player_id'], Model_User_Achievement::SUBTYPE_MID_SEASON_REGULAR_ALL_WIN, 0, 0, array('num' => 1));
            }

            //更新季中赛结算红点
            if($seasonTeamList[$seasonTeamId]['player_id']){
                M('User_Flag')->triggerFlag($seasonTeamList[$seasonTeamId]['player_id'], 'season', [
                    'period' => $seasonInfo['period'],
                    'season_info' => $seasonInfo
                ]);
            }
        }
        //更新赛程
        if($outRound == 1){
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SEASON, $seasonInfo['period'], 'midSeasonOffSchedule', [
                'period' => $seasonInfo['period'], 'season_id' => $seasonId]);
        }
        Redis()->commitMulti();
    }

    /**
     * 生成季中赛-季后赛赛程
     */
    public function queueCreateMidSeasonOffSchedule($period, $seasonId) {
        $dateN = date('N');
        if ($dateN < 5) {
            return false;
        }
        $seasonInfo = $this->redis->getSeasonInfo($seasonId, ['mid_group_time', 'mid_round', 'mid_playoff_time', 'level', 'allstar_stage', 'type',  'type_id', 'sub_type_id']);
        //季后赛结束后无需再次执行
        if (!empty($seasonInfo['mid_playoff_time']) || empty($seasonInfo['mid_group_time'])) {
            return false;
        }
        if($seasonInfo['type'] != self::COMMON_TYPE){
            return false;
        }
        $nowTime = tt_time();
        $this->staticData();
        $startTime = strtotime($period) + self::$tmpStaticData['params']['mid_start_day'] * 86400 + self::$tmpStaticData['params']['mid_start_time'];
        $newRound = $seasonInfo['mid_round'] + 1;
        //每一轮比赛数量
        $matchNumList = array(2=>4,3=>2,4=>1);
        $seasonTeamIds = $this->redis->getSeasonTeamList($seasonId);
        $values = array_values($seasonTeamIds);
        $seasonTeams = $this->redis->getSeasonTeamInfoList($values, ['mid_win', 'mid_lose', 'mid_player_win', 'mid_player_lose','join_time', 'mid_diff_score', 'mid_total_score', 'team_id', 'player_id', 'mid_group_rank', 'mid_out_round']);
        $groupDivision = $finalList = $seasonStaticTeamIds = $winnerSection = [];
        if($newRound == 3){
            $roundMatchIdList = $this->redis->getMidMatchList($seasonId , $seasonInfo['mid_round']);
            $roundMatchIds = array_values($roundMatchIdList);
            $matchList = Redis('Match')->getMatchList($roundMatchIds, ['status', 'host_score', 'guest_score', 'host_id', 'guest_id' , 'section']);
            foreach ($matchList as $index => $matchInfo) {
                if($matchInfo['status'] != self::MATCH_STATUS_3){
                    return false;
                }
                if($matchInfo['host_score'] > $matchInfo['guest_score']){
                    $winnerSection[$matchInfo['host_id']] = $matchInfo['section'];
                }else{
                    $winnerSection[$matchInfo['guest_id']] = $matchInfo['section'];
                }
            }
        }
        foreach ($seasonTeams as $index => $seasonTeamInfo) {
            if(!empty($seasonTeamInfo['mid_out_round']) || $seasonTeamInfo['mid_group_rank'] > 2 || empty($seasonTeamInfo['mid_group_rank'])){
                continue;
            }
            $seasonTeamId = $seasonTeamIds[$seasonTeamInfo['team_id']];
            //分组
            $midGroup = self::$tmpStaticData['mid_team_group'][$seasonTeamInfo['team_id']];
            //分区
            $division = self::$tmpStaticData['teams'][$seasonTeamInfo['team_id']];
            $seasonStaticTeamIds[$seasonTeamId] = $seasonTeamInfo['team_id'];
            $sort = 0;
            if($newRound == 2){
                //外卡1 vs 第一名 ，第3名vs 第二名
                $rankSort =  $this->midRankScore($seasonTeamInfo , 1);
                $groupFirst = $seasonTeamInfo['mid_group_rank'] == 1?1:0;
                //分区第一 第二 第三 外卡
                $sort = (int)($groupFirst.$rankSort);
                //小组第一名晋级淘汰赛
                if(!empty($seasonTeamInfo['player_id'])){
                    //小组第一名
                    if($seasonTeamInfo['mid_group_rank'] == 1){
                        $this->redis->setSeasonReward($seasonInfo['type'],$seasonInfo['type_id'],$seasonInfo['sub_type_id'],$period, $seasonTeamInfo['player_id'], Constant_Param::SEASON_REWARD_TYPE_MID_SEASON_GROUP_FIRST, ['num' => 1], self::EXPIRE_TIME);
                        M('User_Achievement')->triggerAddAchievement($seasonTeamInfo['player_id'], Model_User_Achievement::SUBTYPE_MID_SEASON_REGULAR_FIRST, 0, 0, array('num' => 1));
                        //更新赛季红点
                        M('User_Flag')->triggerFlag($seasonTeamInfo['player_id'], 'season', [
                            'period' => $period,
                            'season_info' => $seasonInfo
                        ]);
                    }else if($seasonTeamInfo['mid_group_rank'] == 2){
                        //外卡进入淘汰赛X次
                        M('User_Achievement')->triggerAddAchievement($seasonTeamInfo['player_id'], Model_User_Achievement::SUBTYPE_MID_SEASON_REGULAR_EXTRA_PLAYOFF, 0, 0, array('num' => 1));
                    }
                    //进入淘汰赛X次++
                    M('User_Achievement')->triggerAddAchievement($seasonTeamInfo['player_id'], Model_User_Achievement::SUBTYPE_MID_SEASON_PLAYOFF_JOIN, 0, 0, array('num' => 1));

                    //足迹-进入淘汰赛X次++
                    M('User_Footprint')->triggerAddFootprint($seasonTeamInfo['player_id'], Model_User_Footprint::SUBTYPE_MID_SEASON_FINISH_ENTIRE);
                }
            }else if($newRound == 3){
                //1 2 section （1， 2） 正序
                $sort = !empty($winnerSection[$seasonTeamId])?$winnerSection[$seasonTeamId]:0;
            }else if($newRound == 4){
                // 1东 2西
                $sort = $division;
            }
            $groupDivision[$division][$seasonTeamId] = $sort;
            if($newRound == 4){
                $finalList[$seasonTeamId] = $sort;
            }
        }
        if(count($groupDivision) != 2){
            return false;
        }

        //季后赛第一轮
        $matchList = array();
        if($newRound == 2){
            foreach ($groupDivision as $matchDivsion=>$seasonTeamList){
                if(count($seasonTeamList) != 4){
                    return false;
                }
                //倒序
                arsort($seasonTeamList);
                $seasonTeamIdList = array_keys($seasonTeamList);
                //1vs4  2vs3
                for ($index =0; $index<=1; $index++){
                    $matchList[] = array(
                        'host_id'=>$seasonTeamIdList[$index],
                        'guest_id'=>$seasonTeamIdList[3-$index],
                        'division'=>$matchDivsion,
                        'section'=>$index==0?1:2,
                    );
                }
            }
        }else if($newRound == 3){
            foreach ($groupDivision as $matchDivsion=>$seasonTeamList){
                if(count($seasonTeamList) != 2){
                    return false;
                }
                //倒序
                asort($seasonTeamList);
                $seasonTeamIdList = array_keys($seasonTeamList);
                $matchList[] = array(
                    'host_id'=>$seasonTeamIdList[0],
                    'guest_id'=>$seasonTeamIdList[1],
                    'division'=>$matchDivsion,
                    'section'=>1,
                );
            }
        }else if($newRound == 4){
            if(count($finalList) != 2){
                return false;
            }
            //正序
            asort($finalList);
            $finalTeamIdList = array_keys($finalList);
            // 1东 2西
            $matchList[] = array(
                'host_id'=>$finalTeamIdList[0],
                'guest_id'=>$finalTeamIdList[1],
                'division'=>0,
                'section'=>1,
            );
        }else {
            return false;
        }
        $matchNum = count($matchList);
        //比赛数量不符
        if($matchNum != $matchNumList[$newRound]){
            return false;
        }
        $newMatchId = Redis('Match')->getNewMatchId($matchNum);
        $matchId = $newMatchId - $matchNum;
        foreach ($matchList as $row) {
            ++$matchId;
            Redis('Match')->setMatchInfo($matchId, [
                'season_id' => $seasonId,
                'host_id' => $row['host_id'],
                'host_team'=>$seasonStaticTeamIds[$row['host_id']],
                'guest_id' => $row['guest_id'],
                'guest_team'=>$seasonStaticTeamIds[$row['guest_id']],
                'status' => self::MATCH_STATUS_1,
                'type' => Model_User_Fight::FIGHT_TYPE_SEASON,
                'subtype' => self::SUB_STAGE_TYPE_102,
                'round' => $newRound,
                'start_time' => $startTime + ($newRound - 2) * self::$tmpStaticData['params']['mid_round_space'],
                'report_id' => 0,
                'create_time'=>$nowTime,
                'group'=>0,
                'division'=>$row['division'],
                'section'=>$row['section'],
            ], self::EXPIRE_TIME);
            //正序(先东部 后西部)
            $sort = (int)(sprintf("%01d", $row['division']). sprintf("%01d", $row['section']));
            $this->redis->addMidMatch($seasonId, $newRound, $matchId, $sort, self::EXPIRE_TIME);
        }
        $this->redis->setSeasonInfo($seasonId, ['mid_round' => $newRound]);
        Redis()->commitMulti();
        return true;
    }

    /**
     * 季中赛小组分组
     * @param $week
     * @return array
     * @throws Exception
     */
    public function getMidGroupList($week){
        $period = $this->getRealPeriod($week);
        $mySeasonTeam = $this->getMySeasonTeam($period, ['team_id', 'season_id', 'level']);
        $seasonInfo = $this->redis->getSeasonInfo($mySeasonTeam['season_id'], array('type'));
        $staticTeam = Static_Data::getTeamInfo($mySeasonTeam['team_id']);
        $myGroup = $staticTeam['midseason_group'];

        $staticTeamIds = Static_Data::getTeamList();
        $seasonTeamIds = array_values($this->redis->getSeasonTeamList($mySeasonTeam['season_id'], $staticTeamIds));
        $seasonTeams = $this->redis->getSeasonTeamInfoList($seasonTeamIds, ['mid_group_rank', 'mid_win', 'mid_lose',  'player_id', 'team_id', 'npc_id', 'mid_diff_score', 'level']);

        array_multisort(array_column($seasonTeams, 'mid_group_rank'), SORT_ASC, $seasonTeams);
        list($showTeamList, $showPlayerList, $seasonTeamList) = $this->getTeamPlayer($mySeasonTeam['season_id'], $seasonTeams, $seasonTeamIds);
        $list = [];
        foreach ($seasonTeams as $idx => $seasonTeam) {
            $staticTeamInfo = Static_Data::getTeamInfo($seasonTeam['team_id']);
            if(!isset($list[$staticTeamInfo['midseason_group']])){
                $list[$staticTeamInfo['midseason_group']] = array(
                    'group'=>$staticTeamInfo['midseason_group'],
                    'list'=>array()
                );
            }
            $list[$staticTeamInfo['midseason_group']]['list'][] = [
                'group'=>$staticTeamInfo['midseason_group'],
                'rank' => $seasonTeam['mid_group_rank'],
                'win' => $seasonTeam['mid_win'],
                'lose' => $seasonTeam['mid_lose'],
                'diff_score'=>$seasonTeam['mid_diff_score'],
                'player' => $showPlayerList[$seasonTeamList[$seasonTeamIds[$idx]]['player_id']] ?? $showTeamList[$seasonTeamList[$seasonTeamIds[$idx]]['team_id']],
            ];
        }

        if($list){
            ksort($list);
            $list = array_values($list);
        }
        $result = array(
            'list' => $list,
            'my_group' => $myGroup,
            'is_cross' => $this->levelIsCross($mySeasonTeam['level']),
        );
        return $result;
    }

    /**
     * 季中赛赛程
     * @param $week -1=上赛季 0=当前赛季 1=下赛季
     * @param $type 0=小组赛 1=淘汰赛
     * @param $selectDay 按日期筛选当前玩家参与的比赛
     * @return array
     * @throws Exception
     */
    public function midSchedule($week, $type, $selectDay = 0) {
        //周四0点开启赛程
        if((date("N") < 4 && $week == 0) || $week > 0){
            return array(
                'list'=>array()
            );
        }
        $list = $matches = $matchIdList = [];
        $period = $this->getRealPeriod($week);
        $mySeasonTeam = $this->getMySeasonTeam($period, ['team_id', 'season_id','mid_group_rank', 'mid_out_round', 'level']);
        $seasonInfo = $this->redis->getSeasonInfo($mySeasonTeam['season_id'], ['level', 'mid_group_time','mid_round','type']);
        if(!$type){
            //小组赛
            $matchIdList = $this->redis->getMidMatchList($mySeasonTeam['season_id'], 1);
        }else{
            //淘汰赛
//            if(!empty($mySeasonTeam['mid_out_round'])){
//
//            }else{
//                //未淘汰玩家，查看本轮我的赛程
//                if($seasonInfo['mid_round'] >= 2){
//                    $matchIdList = $this->redis->getMidMatchList($mySeasonTeam['season_id'], $seasonInfo['mid_round']);
//                }
//            }

            //查看全部赛程
            $matchIdList = array();
            for ($selectRound = 2; $selectRound <= $seasonInfo['mid_round']; $selectRound ++){
                $roundMatchIdList = $this->redis->getMidMatchList($mySeasonTeam['season_id'], $selectRound);
                $matchIdList = array_merge($matchIdList , $roundMatchIdList);
            }
        }
        $matchIds = array_values($matchIdList);
        $seasonTeamIds = array_values($this->redis->getSeasonTeamList($mySeasonTeam['season_id']));
        $seasonTeams = $this->redis->getSeasonTeamInfoList($seasonTeamIds, ['player_id', 'team_id', 'npc_id', 'join_time', 'level']);
        list($showTeamList, $showPlayerList, $seasonTeamList) = $this->getTeamPlayer($mySeasonTeam['season_id'], $seasonTeams, $seasonTeamIds);
        $matchList = Redis('Match')->getMatchList($matchIds, ['start_time', 'host_id', 'guest_id', 'host_score', 'guest_score', 'host_ability', 'guest_ability', 'status', 'report_id', 'is_fight','host_team','guest_team','group','division','round','is_name_match']);
        $matchInfos = Redis('SeasonLink')->getMatchInfos(Model_User_Fight::FIGHT_TYPE_SEASON, $matchIds, ['heat']);
        $matchExpireTime = tt_time() - Constant_Param::FIGHT_REPORT_EXPIRE_SECONDS;
        foreach ($matchList as $index => $matchInfo) {
            if($selectDay){
                //按日期筛选比赛
                if(date("Ymd", $matchInfo['start_time']) != $selectDay){
                    continue;
                }
                //只能查看当前玩家的比赛
                if($seasonTeamList[$matchInfo['host_id']]['player_id'] != $this->uid && $seasonTeamList[$matchInfo['guest_id']]['player_id'] != $this->uid){
                    continue;
                }
            }else{
                //淘汰赛，还没有被淘汰的玩家只能看到自己的比赛
                if($type && !empty($seasonInfo['mid_round']) && $seasonInfo['mid_round'] > 1 && empty($mySeasonTeam['mid_out_round']) && $matchInfo['round'] == $seasonInfo['mid_round']){
                    if($seasonTeamList[$matchInfo['host_id']]['player_id'] != $this->uid && $seasonTeamList[$matchInfo['guest_id']]['player_id'] != $this->uid){
                        continue;
                    }
                }
            }

            $matchTime = $matchInfo['start_time'];
            $hostPlayer = $showTeamList[$matchInfo['host_team']];
            if ($seasonTeamList[$matchInfo['host_id']]['join_time']) {
                $hostPlayer = $showPlayerList[$seasonTeamList[$matchInfo['host_id']]['player_id']];
            }
            $guestPlayer = $showTeamList[$matchInfo['guest_team']];
            if ($seasonTeamList[$matchInfo['guest_id']]['join_time']) {
                $guestPlayer = $showPlayerList[$seasonTeamList[$matchInfo['guest_id']]['player_id']];
            }
            $isFight = (int)$matchInfo['is_fight'];
            if ($isFight && $matchTime < $matchExpireTime) {
                $isFight = 0;
            }

            //非自己实际参与，由机器人代打的比赛，不可点开，显示数据过期
            if ($isFight) {
                if ($mySeasonTeam['season_id'] == $matchInfo['host_id'] && $matchTime < $seasonTeamList[$matchInfo['host_id']]['join_time']) {
                    $isFight = 0;
                } else if ($mySeasonTeam['season_id'] == $matchInfo['guest_id'] && $matchTime < $seasonTeamList[$matchInfo['guest_id']]['join_time']) {
                    $isFight = 0;
                }
            }

            $w = (int)date('N', $matchTime);
            $showMatch = [
                'match_id' => $matchIds[$index],
                'host_id' => $matchInfo['host_id'],
                'guest_id' => $matchInfo['guest_id'],
                'start_week' => $w,
                'match_time' => $matchInfo['start_time'],
                'status' => $matchInfo['status'],
                'report_id' => $matchInfo['report_id'],
                'is_fight' => $isFight,
                'host_score' => (int)$matchInfo['host_score'],
                'guest_score' => (int)$matchInfo['guest_score'],
                'host_ability' => (int)$matchInfo['host_ability'],
                'guest_ability' => (int)$matchInfo['guest_ability'],
                'host_player' => $hostPlayer,
                'guest_player' => $guestPlayer,
                'heat'=>(int)$matchInfos[$index]['heat'],
                'is_name_match'=>(int)$matchInfo['is_name_match'],
            ];
            if($selectDay){
                $list[] = $showMatch;
            }else{
                if(!$type){
                    $matches[$matchInfo['group']][$matchTime][] = $showMatch;
                }else{
                    $matches[$matchInfo['round']][$matchInfo['division']][] = $showMatch;
                }
            }
        }
        if(!$selectDay){
            ksort($matches);
            foreach ($matches as $subType => $subTypeList){
                ksort($subTypeList);
                $list[] = array(
                    'sub_type'=>$subType,
                    'list'=>$subTypeList,
                );
            }
        }
        $result = array(
            'list' => $list,
            'player_out_round'=>!empty($mySeasonTeam['mid_out_round'])?$mySeasonTeam['mid_out_round']:0,
            'round'=>$seasonInfo['mid_round'],
            'out_round_time_list'=>$this->getMidSeasonRoundTime($period),
            'season_level' => $mySeasonTeam['level'],
            'is_cross' => $this->levelIsCross($mySeasonTeam['level']),
        );
        return $result;
    }

    /**
     * 季中赛晋级名单
     */
    public function midPromoteList($week){
        //周四0点开启
        if((date("N") < 4 && $week == 0) || $week > 0){
            return array();
        }
        $list = $divisionList = [];
        $period = $this->getRealPeriod($week);
        $mySeasonTeam = $this->getMySeasonTeam($period, ['season_id','mid_group_rank','mid_out_round','mid_win',
            'mid_lose', 'mid_player_win', 'mid_player_lose','join_time', 'mid_diff_score', 'mid_total_score', 'team_id', 'level']);
        $seasonInfo = $this->redis->getSeasonInfo($mySeasonTeam['season_id'], ['level', 'mid_group_time','mid_round','type']);
        if(empty($seasonInfo['mid_group_time'])){
            return array();
        }

        $matchIdList = $this->redis->getMidMatchList($mySeasonTeam['season_id'], 2);
        if(empty($matchIdList)){
            return array();
        }

        $matchIds = array_values($matchIdList);
        $seasonTeamIds = array_values($this->redis->getSeasonTeamList($mySeasonTeam['season_id']));
        $seasonTeams = $this->redis->getSeasonTeamInfoList($seasonTeamIds, ['player_id', 'team_id', 'npc_id',  'division','mid_promote','mid_group_rank','mid_out_round','mid_diff_score','mid_total_score','mid_win','mid_lose','mid_player_win','mid_player_lose','join_time','level']);
        list($showTeamList, $showPlayerList, $seasonTeamList) = $this->getTeamPlayer($mySeasonTeam['season_id'], $seasonTeams, $seasonTeamIds);
        $matchList = Redis('Match')->getMatchList($matchIds, ['start_time', 'host_id', 'guest_id', 'host_score', 'guest_score', 'host_ability', 'guest_ability', 'status', 'report_id', 'is_fight','host_team','guest_team','group','division','round']);
        foreach ($matchList as $index => $matchInfo) {
            foreach (array('host'=>$matchInfo['host_id'], 'guest'=>$matchInfo['guest_id']) as $side=>$seasonTeamId){
                $seasonTeam = $seasonTeamList[$seasonTeamId];
                $staticTeam = Static_Data::getTeamInfo($seasonTeam['team_id']);
                $win = (int)$seasonTeam['mid_win'];
                $lose =  (int)$seasonTeam['mid_lose'];
                if($seasonInfo['mid_round'] > 2){
                    if(empty($seasonTeam['mid_out_round'])){
                        $win += $seasonInfo['mid_round'] - 2;
                    }else{
                        if($seasonTeam['mid_out_round'] > 2){
                            $win += $seasonTeam['mid_out_round'] -2;
                        }
                        if($seasonTeam['mid_out_round'] < 5){
                            $lose += 1;
                        }
                    }
                }
                $list[$seasonTeam['division']][] = array(
                    'division'=>$seasonTeam['division'],
                    'group' => $staticTeam['midseason_group'],
                    'rank' => $seasonTeam['mid_group_rank'],
                    'win' => $win,
                    'lose' => $lose,
                    'out_round'=>$seasonTeam['mid_out_round'],
                    'player' => $showPlayerList[$seasonTeam['player_id']] ?? $showTeamList[$matchInfo[$side.'_team']],

                );
            }
        }

        if($list){
            $list = array_values($list);
        }
        $result = array(
            'list'=>$list,
            'round'=>$seasonInfo['mid_round'],
            'is_cross' => $this->levelIsCross($mySeasonTeam['level']),
        );
        return $result;
    }

    /**
     * 季中赛淘汰赛晋级图
     * @param $week
     * @return array
     * @throws Exception
     */
    public function midDraw($week){
        $list = [];
        $period = $this->getRealPeriod($week);

        $paramConf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SEASON, true);
        $startTime = strtotime($period) + $paramConf['mid_start_day'] * 86400 + $paramConf['mid_start_time'];

        $mySeasonTeam = $this->getMySeasonTeam($period, ['season_id','mid_group_rank','mid_out_round','mid_win',
            'mid_lose', 'mid_player_win', 'mid_player_lose','join_time', 'mid_diff_score', 'mid_total_score',
            'team_id', 'level']);
        $seasonInfo = $this->redis->getSeasonInfo($mySeasonTeam['season_id'], ['level', 'mid_group_time','mid_round', 'type']);
        //小组赛未结束
        if(empty($seasonInfo['mid_group_time'])){
            return array(
                'list'=>$list,
                'out_start_time'=>$startTime,
            );
        }
        $seasonTeamIds = array_values($this->redis->getSeasonTeamList($mySeasonTeam['season_id']));
        $seasonTeams = $this->redis->getSeasonTeamInfoList($seasonTeamIds, ['player_id', 'team_id', 'npc_id', 'join_time', 'mid_group_rank', 'mid_out_round', 'level']);
        list($showTeamList, $showPlayerList, $seasonTeamList) = $this->getTeamPlayer($mySeasonTeam['season_id'], $seasonTeams, $seasonTeamIds);
        for ($selectRound = 2; $selectRound <= $seasonInfo['mid_round']; $selectRound ++){
            $roundList = array(
                'round'=>$selectRound,
                'list'=>array(),
            );
            $roundMatchIdList = $this->redis->getMidMatchList($mySeasonTeam['season_id'], $selectRound);
            $roundMatchIds = array_values($roundMatchIdList);
            $matchList = Redis('Match')->getMatchList($roundMatchIds, ['start_time', 'host_id', 'guest_id', 'host_score', 'guest_score', 'host_ability', 'guest_ability', 'status', 'report_id', 'is_fight','host_team','guest_team','group','division','round']);
            foreach ($matchList as $index => $matchInfo) {
                $hostPlayer = $showTeamList[$matchInfo['host_team']];
                if ($seasonTeamList[$matchInfo['host_id']]['join_time']) {
                    $hostPlayer = $showPlayerList[$seasonTeamList[$matchInfo['host_id']]['player_id']];
                }
                $hostTeam = Static_Data::getTeamInfo($seasonTeamList[$matchInfo['host_id']]['team_id']);
                $hostPlayer['group'] = $hostTeam['midseason_group'];
                $hostPlayer['out_round'] = $seasonTeamList[$matchInfo['host_id']]['mid_out_round'];
                $hostPlayer['group_rank'] = $seasonTeamList[$matchInfo['host_id']]['mid_group_rank'];
                $hostPlayer['is_enter'] = empty($hostPlayer['out_round']) ||  $hostPlayer['out_round'] > $matchInfo['round'] ?1:0;
                $guestPlayer = $showTeamList[$matchInfo['guest_team']];
                if ($seasonTeamList[$matchInfo['guest_id']]['join_time']) {
                    $guestPlayer = $showPlayerList[$seasonTeamList[$matchInfo['guest_id']]['player_id']];
                }
                $guestPlayer['out_round'] = $seasonTeamList[$matchInfo['guest_id']]['mid_out_round'];

                $guestTeam = Static_Data::getTeamInfo($seasonTeamList[$matchInfo['guest_id']]['team_id']);
                $guestPlayer['group'] = $guestTeam['midseason_group'];
                $guestPlayer['group_rank'] = $seasonTeamList[$matchInfo['guest_id']]['mid_group_rank'];
                $guestPlayer['is_enter'] = empty($guestPlayer['out_round']) ||  $guestPlayer['out_round'] > $matchInfo['round'] ?1:0;
                if($matchInfo['round'] > 2){
                    $roundList['list'][] = array(
                        'up'=>$hostPlayer,
                        'dowm'=>$guestPlayer,
                    );
                }else{
                    $roundList['list'][] = array(
                        'up'=>$guestPlayer,
                        'dowm'=>$hostPlayer,
                    );
                }
            }
            $list[] = $roundList;
        }
        $result = array(
            'list'=>$list,
            'out_start_time'=>$startTime,
            'is_cross' => $this->levelIsCross($mySeasonTeam['level']),
        );
        return $result;
    }

    /**
     * 获取季中赛玩家赛季信息
     * @param $week
     * @return array
     * @throws Exception
     */
    public function midGetTeam($week) {
        $period =  tt_monday_date_format($week);
        $rewardList = [];
        $seasonTeamInfo = $this->getMySeasonTeam($period, ['team_id', 'season_id', 'division','mid_group_rank','mid_out_round','mid_win', 'mid_lose', 'mid_player_win', 'mid_player_lose','join_time','period','mid_reward_id','mid_honor']);
        if ($week <= 0 && empty($seasonTeamInfo['mid_report_time']) && !empty($seasonTeamInfo['mid_reward_id'])) {
            $this->redis->setSeasonTeamInfo($seasonTeamInfo['id'], ['mid_report_time' => tt_time()]);
            $rewardDetail = Static_Data::getRewardDetailInfo($seasonTeamInfo['mid_reward_id']);
            $rewardList = tt_get_view_rewards($rewardDetail['awards']);
        }
        $staticTeam = Static_Data::getTeamInfo($seasonTeamInfo['team_id']);
        $seasonInfo = $this->redis->getSeasonInfo($seasonTeamInfo['season_id'], ['mid_playoff_time', 'level', 'allstar_stage', 'type', 'type_id', 'sub_type_id']);
        $result = [
            'period' =>$seasonTeamInfo['period'],
            'out_round' => $seasonTeamInfo['mid_out_round'],
            'rank' => $seasonTeamInfo['mid_group_rank'],
            'division' => $seasonTeamInfo['division'],
            'win' => $seasonTeamInfo['mid_win'],
            'lose' => $seasonTeamInfo['mid_lose'],
            'team_id' => $seasonTeamInfo['team_id'],
            'season_id' => $seasonTeamInfo['season_id'],
            'is_end' => (bool)$seasonInfo['mid_playoff_time'],
            'reward_list' => $rewardList,
            'group'=>$staticTeam['midseason_group'],
            'honor' =>(int)$seasonTeamInfo['mid_honor'],
        ];
        M('User_Flag')->triggerFlag($this->uid, 'season', [
            'period' => $period,
            'season_info' => $seasonInfo
        ]);
        return $result;
    }

    /**
     * 球队数据
     * @param $userCode
     * @param $week
     * @return array
     * @throws Exception
     */
    public function teamData($userCode, $week, $specSeasonTeamId = 0) {
        $playerId = Redis('Player')->getPlayerIdByCode($userCode);
        if (!$playerId) {
            E(Constant_Status::PARAM_ERROR);
        }

        $defaultSeasonInfo = [
            'match_times' => 0,
            'points' => 0,
            '2hit_times' => 0,
            '2times' => 0,
            '3hit_times' => 0,
            '3times' => 0,
            'free_times' => 0,
            'free_hit_times' => 0,
            'assists' => 0,
            'off_rebounds' => 0,
            'def_rebounds' => 0,
            'steals' => 0,
            'blocks' => 0,
            'turnovers' => 0,
            'fouls' => 0,
            'inside_points' => 0,
            'bench_points' => 0,
            'win' => 0,
            'lose' => 0,
        ];

        $period = tt_monday_date_format($week);
        $seasonTeamId = $specSeasonTeamId?$specSeasonTeamId:$this->redis->getPlayerSeasonTeam($playerId, self::COMMON_TYPE, $period);
        $mySeasonTeamId = 0;
        if ($seasonTeamId) {
            if ($playerId == $this->uid) {
                $mySeasonTeamId = $seasonTeamId;
            } else {
                $mySeasonTeamId = $this->redis->getPlayerSeasonTeam($this->uid, self::COMMON_TYPE, $period);
            }
        }

        $stageList = [];
        $defaultHashKeys = array_keys($defaultSeasonInfo);
        foreach ([self::STAGE_TYPE_1, self::STAGE_TYPE_2, self::STAGE_TYPE_3] as $stage) {
            $seasonInfo = $defaultSeasonInfo;
            if ($seasonTeamId) {
                $seasonInfo = $this->redis->getSeasonTeamSeason($seasonTeamId, $stage, $defaultHashKeys);
            }

            $stageList[$stage] = $seasonInfo;
        }

        $cardMatchList = [];
        if ($seasonTeamId) {
            $stage = self::STAGE_TYPE_1;
            $pCIds = $this->redis->getSeasonTeamCardList($seasonTeamId, $stage);
            if ($pCIds) {
                $hashKeys = $defaultHashKeys;
                $pCIds = array_keys($pCIds);
                $hashKeys = array_merge($hashKeys, ['card_id', 'name', 'snap_card', 'seconds', 'apm', 'rebounds', 'starts']);
                $cardMatchList = $this->redis->getSeasonTeamCards($seasonTeamId, $stage, $pCIds, $hashKeys);
                foreach ($cardMatchList as $idx => &$cardMatch) {
                    $cardMatch['cards_id'] = $pCIds[$idx];
                    $cardMatch['fantasy_score'] = tt_get_member_fantasy_score([
                        'score' => (int)$cardMatch['points'],
                        'rebounds' => (int)$cardMatch['rebounds'],
                        'assists' => (int)$cardMatch['assists'],
                        'steals' => (int)$cardMatch['steals'],
                        'blocks' => (int)$cardMatch['blocks'],
                        'three_hit_times' => (int)$cardMatch['3hit_times'],
                    ]);
                    $cardMatch['avg_fantasy_score'] = $cardMatch['fantasy_score'] / $cardMatch['match_times'];
                    $cardMatch['avg_points'] = $cardMatch['points'] / $cardMatch['match_times'];
                    $cardMatch['snap_card'] = $cardMatch['snap_card'] ? json_decode($cardMatch['snap_card'], true) : [];
                }
                //按照总评降序、出场次数降序、得分降序
                array_multisort(
                    array_column($cardMatchList, 'avg_fantasy_score'), SORT_DESC,
                    array_column($cardMatchList, 'match_times'), SORT_DESC,
                    array_column($cardMatchList, 'avg_points'), SORT_DESC, $cardMatchList);
            }
        }

        return [
            'stage_list' => $stageList,
            'card_list' => $cardMatchList,
            'season_team_id' => $seasonTeamId,
            'my_season_team_id' => $mySeasonTeamId,
        ];
    }

    /**
     * 卡牌场均数据
     * @param $seasonTeamId
     * @param $cardsId
     * @param $stage
     * @return array
     */
    public function cardAvgData($seasonTeamId, $cardsId, $stage) {
        //最大名次20
        $maxRank = 20 - 1;
        $scoreList = $rankList = [];
        $seasonTeamInfo = $this->redis->getSeasonTeamInfo($seasonTeamId, ['season_id', 'period']);
        if ($seasonTeamInfo['season_id'] && $seasonTeamInfo['period'] == $this->period) {
            $types = array_keys($this->rankTypeList);
            $fields = array_values($this->rankTypeList);
            $fields[] = 'match_times';
            $fields[] = 'max_points';
            if ($stage == self::STAGE_TYPE_1) {
                $ranks = $this->redis->zRanksRegularRank($seasonTeamInfo['season_id'], $types, $stage, $cardsId);
                foreach ($types as $idx => $type) {
                    $rankList[$fields[$idx]] = $ranks[$idx] !== false && $ranks[$idx] <= $maxRank ? (int)$ranks[$idx] + 1 : 0;
                }
            }
            $scoreList = $this->redis->getSeasonTeamCard($seasonTeamId, $stage, $cardsId, $fields);
        }
        return ['scores' => $scoreList, 'ranks' => $rankList];
    }

    /**
     * 触发红点
     * @return bool
     */
    public function triggerFlag() {
        $seasonPeriod = 0;
        $seasonTeamId = 0;
        //更新赛季红点
        foreach ([$this->period, tt_monday_date_format(-1)] as $period) {
            $tmpSeasonTeamId = $this->redis->getPlayerSeasonTeam($this->uid, self::COMMON_TYPE, $period);
            if ($tmpSeasonTeamId) {
                $seasonPeriod = $period;
                $seasonTeamId = $tmpSeasonTeamId;
                break;
            }
        }

        if ($seasonTeamId) {
            $seasonTeamInfo = $this->redis->getSeasonTeamInfo($seasonTeamId, ['level']);
            $seasonInfo = Redis('Season')->getSeasonInfo($seasonTeamId, ['type', 'type_id', 'sub_type_id']);
            $seasonInfo['level'] = $seasonTeamInfo['level'];
            M('User_Flag')->triggerFlag($this->uid, 'season', [
                'period' => $seasonPeriod,
                'season_info' => $seasonInfo,
            ]);
        } else {
            M('User_Flag')->triggerSetFlag(['season' => ['task' => 0, 'honor' => 0, 'mid_season' => 0, 'allstar' => 0]]);
        }
        return true;
    }

    /**
     * 赛季红点
     * @param $period
     */
    public function queueUpdateFlag($period, $currentPeriod, $seasonInfo) {
        //只计算普通联赛红点
        if(!empty($seasonInfo['type']) && $seasonInfo['type'] != self::COMMON_TYPE){
            return false;
        }
        $taskNum = $honorNum = $midSeason = $allStar = 0;
        if ($period == $currentPeriod) {
            $dateRewardTypes = [Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN, Constant_Param::SEASON_REWARD_TYPE_DAILY_FAIL,
                Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN_UNDERDOG,
                Constant_Param::SEASON_REWARD_TYPE_DAILY_BUZZER_BEATER,
                Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN_OVER_TIME];
            $rewardTypes = [Constant_Param::SEASON_REWARD_TYPE_WIN_TIMES, Constant_Param::SEASON_REWARD_TYPE_PLAYOFF_ROUND,
                Constant_Param::SEASON_REWARD_TYPE_ALLSTAR_SQUAD,
                Constant_Param::SEASON_REWARD_TYPE_ALLSTAR_LINEUP,
                Constant_Param::SEASON_REWARD_TYPE_ALLSTAR_VOTE,
                Constant_Param::SEASON_REWARD_TYPE_ALLSTAR_NAME,
                Constant_Param::SEASON_REWARD_TYPE_ALLSTAR_WIN,
                Constant_Param::SEASON_REWARD_TYPE_MID_SEASON_GROUP_WIN, Constant_Param::SEASON_REWARD_TYPE_MID_SEASON_GROUP_FIRST,
                Constant_Param::SEASON_REWARD_TYPE_MID_SEASON_PLAYOFF_WIN, Constant_Param::SEASON_REWARD_TYPE_MID_SEASON_NO_FAIL];
            $playerRewards = $this->redis->getSeasonRewards((int)$seasonInfo['type'], (int)$seasonInfo['type_id'], (int)$seasonInfo['sub_type_id'], $period, $this->uid, $rewardTypes, ['num']);

            $dateRewardIds = [];
            $seasonType = self::COMMON_TYPE;
            $seasonLevelId = $seasonInfo['level'];
            if(!empty($seasonInfo['type'])){
                $seasonType = $seasonInfo['type'];
                $seasonLevelId = $seasonInfo['type_id'];
                if($seasonInfo['type'] == self::SEASON_TYPE_DEADLINE){
                    $staticDeadlineSeason = Static_Data::getDeadLineSeasonInfo($seasonInfo['type_id']);
                    $seasonLevelId = $staticDeadlineSeason['reward_template_id'];
                }
            }
            foreach ($dateRewardTypes as $dateRewardType) {
                $dateSeasonRewardList = Static_Data::getSeasonRewardList($seasonLevelId, $dateRewardType, $seasonType);
                array_push($dateRewardIds, ...array_keys($dateSeasonRewardList));
            }

            $date = date('Ymd');
            $datePlayerSeason = $this->redis->getSeasonDate((int)$seasonInfo['type'],(int)$seasonInfo['type_id'], (int)$seasonInfo['sub_type_id'],$date, $this->uid, ['win', 'lose', 'win_underdog', 'win_buzzer_beater', 'win_over_time']);
            $datePlayerRewards = $this->redis->getSeasonRewardDates((int)$seasonInfo['type'], (int)$seasonInfo['type_id'], (int)$seasonInfo['sub_type_id'], $date, $this->uid, $dateRewardIds, ['reward_times']);
            $playerRewardList = $datePlayerRewardList = [];
            foreach ($datePlayerRewards as $idx => $playerReward) {
                $datePlayerRewardList[$dateRewardIds[$idx]] = $playerReward;
            }
            foreach ($playerRewards as $idx => $playerReward) {
                $playerRewardList[$rewardTypes[$idx]] = $playerReward;
            }
            $list = $rewardIds = [];
            foreach ($rewardTypes as $rewardType) {
                $seasonRewardList = Static_Data::getSeasonRewardList($seasonLevelId, $rewardType, $seasonType);
                foreach ($seasonRewardList as $seasonReward) {
                    $rewardIds[] = $seasonReward['id'];
                }
                $list[$rewardType] = array_values($seasonRewardList);
            }
            $playerRewardPeriods = $this->redis->getSeasonRewardPeriods((int)$seasonInfo['type'],(int)$seasonInfo['type_id'], (int)$seasonInfo['sub_type_id'],$period, $this->uid, $rewardIds, ['reward_time']);
            foreach ($playerRewardPeriods as $idx => $playerRewardPeriod) {
                $playerRewardList['list'][$rewardIds[$idx]] = $playerRewardPeriod;
            }

            //赛季奖励
            foreach ($list as $rewardType => $seasonRewardList) {
                if (empty($playerRewardList[$rewardType]['num'])) {
                    continue;
                }

                foreach ($seasonRewardList as $seasonReward) {
                    if ($playerRewardList[$rewardType]['num'] >= $seasonReward['num'] && empty($playerRewardList['list'][$seasonReward['id']]['reward_time'])) {
                        $taskNum++;
                    }
                }
            }

            foreach ($dateRewardIds as $dateRewardId) {
                $seasonRewardInfo = Static_Data::getSeasonRewardInfo($dateRewardId);
                if ($seasonRewardInfo['reward_type'] == Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN) {
                    $field = 'win';
                } else if($seasonRewardInfo['reward_type'] == Constant_Param::SEASON_REWARD_TYPE_DAILY_FAIL){
                    $field = 'lose';
                }else if($seasonRewardInfo['reward_type'] == Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN_UNDERDOG){
                    $field = 'win_underdog';
                }else if($seasonRewardInfo['reward_type'] == Constant_Param::SEASON_REWARD_TYPE_DAILY_BUZZER_BEATER){
                    $field = 'win_buzzer_beater';
                }else if($seasonRewardInfo['reward_type'] == Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN_OVER_TIME){
                    $field = 'win_over_time';
                }else{
                    continue;
                }
                if (!$datePlayerSeason[$field]) {
                    continue;
                }

                $times = (int)((int)$datePlayerSeason[$field] / $seasonRewardInfo['num']) - (int)$datePlayerRewardList[$dateRewardId]['reward_times'];
                if ($times > 0) {
                    $taskNum += $times;
                }
            }

            //球员荣誉
            $rewardIds = $honorTypes = $indexList = [];
            $index = 0;
            $honorRewardList = Static_Data::getSeasonRewardList($seasonLevelId, Constant_Param::SEASON_REWARD_TYPE_MEMBER_HONOR, $seasonType);
            foreach ($honorRewardList as $honorRewardId => $honorReward) {
                $rewardIds[] = $honorRewardId;
                $honorTypes[] = $honorReward['num'];
                $indexList[$honorRewardId] = $index;
                ++$index;
            }

            $playerRewardPeriods = $this->redis->getSeasonRewardPeriods((int)$seasonInfo['type'],(int)$seasonInfo['type_id'], (int)$seasonInfo['sub_type_id'], $period, $this->uid, $rewardIds, ['reward_time']);
            $playerSeasonHonors = $this->redis->getPlayerSeasonHonors($this->uid, $period, $honorTypes, ['num']);
            foreach ($honorRewardList as $honorRewardId => $honorReward) {
                if (!empty($playerSeasonHonors[$indexList[$honorRewardId]]['num']) && empty($playerRewardPeriods[$indexList[$honorRewardId]]['reward_time'])) {
                    $honorNum++;
                }
            }

            //季中赛战报红点
            $seasonTeamId = $this->redis->getPlayerSeasonTeam($this->uid, self::COMMON_TYPE, $period);
            if ($seasonTeamId) {
                $seasonTeamInfo = $this->redis->getSeasonTeamInfo($seasonTeamId, ['mid_out_round', 'mid_report_time', 'season_id']);
                if ($seasonTeamInfo['mid_out_round'] && !$seasonTeamInfo['mid_report_time']) {
                    $midSeason = 1;
                }

                //全明星红点
                $allStar = M('User_SeasonAllStar')->getFlag($seasonTeamInfo['season_id'], $seasonInfo);
            }
        }

        Redis('Flag')->setPlayerFlag($this->uid, ['season' => json_encode(['task' => $taskNum, 'honor' => $honorNum, 'mid_season' => $midSeason, 'allstar' => $allStar])], $this->playerExpireTime);
        Redis()->commitMulti();

        return [
            'season' => [
                'task' => $taskNum,
                'honor' => $honorNum,
                'mid_season'=> $midSeason,
                'allstar' => $allStar,
            ]
        ];
    }

    /**
     * 获取季中赛淘汰赛每一轮开赛时间
     * @param $period
     * @return array
     * @throws Exception
     */
    private function getMidSeasonRoundTime($period){
        $paramConf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SEASON, true);
        $outStartTime = strtotime($period) + $paramConf['mid_start_day'] * 86400 + $paramConf['mid_start_time'];
        $result = array(
            2=>$outStartTime,
            3=>$outStartTime + $paramConf['mid_round_space'],
            4=>$outStartTime + $paramConf['mid_round_space'] * 2,
        );
        return $result;
    }

    /**
     * 获取赛季战报列白
     * @return array
     */
    public function getSeasonReportList() {
        $nowTime = tt_time();
        $reportList = $this->redis->getSeasonReportList($this->uid);
        $list = array();
        if(!empty($reportList)) {
            $reportIds = $delReportIds = array();
            foreach ($reportList as $seasonReportId => $addTime) {
                if ($nowTime - $addTime > 7 * 86400) {
                    $delReportIds[] = $seasonReportId;
                    continue;
                }
                $reportIds[] = $seasonReportId;

            }

            //删除过期赛报数据
            if(!empty($delReportIds)) {
                foreach ($delReportIds as $delReportId) {
                    $this->redis->remSeasonReportList($this->uid, $delReportId);
                }
            }

            if(!empty($reportIds)) {
                $playerFlagTimeInfo = Redis('Flag')->getPlayerFlagTime($this->uid, array('season_report_view', 'season_report_add'));
                $seasonReportInfos = $this->redis->getSeasonReportInfos($reportIds, ['revenue', 'host_player_id', 'guest_player_id', 'report_id', 'period', 'stage', 'round', 'create_time', 'guest_score', 'host_score', 'host_name', 'guest_name', 'game_num']);
                foreach ($seasonReportInfos as $k => $seasonReportInfo) {
                    //获取玩家浏览时间
                    $seasonReportInfo['is_new'] = $playerFlagTimeInfo['season_report_view'] < $seasonReportInfo['create_time'] ? 1 : 0;
                    $seasonReportInfo['is_host_robot'] = empty($seasonReportInfo['host_player_id']) ? 1 : 0;
                    $seasonReportInfo['is_guest_robot'] = empty($seasonReportInfo['guest_player_id']) ? 1 : 0;
                    $seasonReportInfo['revenue'] = $seasonReportInfo['revenue'] ?: 0;
                    $seasonReportInfo['game_num'] = $seasonReportInfo['game_num'] ?: 0;

                    //全明星特殊处理(获取冠名玩家)
                    if ($seasonReportInfo['stage'] == Model_User_Season::SUB_STAGE_TYPE_4) {
                        $namePlayerInfo = M('User_Season')->showPlayerInfo($seasonReportInfo['host_player_id']);
                        $seasonReportInfo['name_player_info'] = $namePlayerInfo;
                    }

                    $matchDay = strtotime(date('Ymd', $seasonReportInfo['create_time']));
                    $list[$matchDay]['date_time'] = $matchDay;
                    $list[$matchDay]['list'][] = $seasonReportInfo;
                }
                //单日比赛按时间正序
                if ($list) {
                    krsort($list);
                    $list = array_values($list);
                }
            }

            Redis('Flag')->setPlayerFlagTime($this->uid, ['season_report_view' => $nowTime], $this->playerExpireTime);
            //赛报
            M('User_Flag')->triggerFlag($this->uid, 'seasonReport');
        }
        return array(
            'list' => $list,
        );
    }

    /**
     * @desc 赛报红点
     * @return array|bool
     */
    public function queueUpdateReportFlag() {
        $reportList = $this->redis->getSeasonReportList($this->uid);
        $flag = 0;
        if(!empty($reportList)) {
            $playerFlagTimeInfo = Redis('Flag')->getPlayerFlagTime($this->uid, ['season_report_view', 'season_report_add']);
            if($playerFlagTimeInfo['season_report_view'] < $playerFlagTimeInfo['season_report_add']) {
                $flag = 1;
            }
        }

        M('User_Flag')->setPlayerFlag(['season_report' => $flag]);
        Redis()->commitMulti();

        return [
            'season_report' => $flag
        ];
    }

    /**
     * 所有段位列表
     * @return array
     */
    public function getLevelList() {
        $list = Static_Data::getAllSeasonLevelList();
        return [
            'list' => $list,
        ];
    }

    /**
     * 各段位赛季奖励列表
     * @param $level
     * @return array[]
     * @throws Exception
     */
    public function getLevelTaskReward($level) {
        if (empty($level)) {
            $level = $this->getLevel($this->uid);
        }
        $rewardTypes = [Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN, Constant_Param::SEASON_REWARD_TYPE_DAILY_FAIL,
            Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN_UNDERDOG, Constant_Param::SEASON_REWARD_TYPE_DAILY_BUZZER_BEATER,Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN_OVER_TIME,
            Constant_Param::SEASON_REWARD_TYPE_WIN_TIMES, Constant_Param::SEASON_REWARD_TYPE_PLAYOFF_ROUND,
            Constant_Param::SEASON_REWARD_TYPE_ALLSTAR_SQUAD,
            Constant_Param::SEASON_REWARD_TYPE_ALLSTAR_LINEUP,
            Constant_Param::SEASON_REWARD_TYPE_ALLSTAR_VOTE,
            Constant_Param::SEASON_REWARD_TYPE_ALLSTAR_NAME,
            Constant_Param::SEASON_REWARD_TYPE_ALLSTAR_WIN,
            Constant_Param::SEASON_REWARD_TYPE_MID_SEASON_GROUP_WIN, Constant_Param::SEASON_REWARD_TYPE_MID_SEASON_GROUP_FIRST,
            Constant_Param::SEASON_REWARD_TYPE_MID_SEASON_PLAYOFF_WIN, Constant_Param::SEASON_REWARD_TYPE_MID_SEASON_NO_FAIL];
        $list = [];
        foreach ($rewardTypes as $rewardType) {
            $seasonRewardList = Static_Data::getSeasonRewardList($level, $rewardType);
            foreach ($seasonRewardList as &$seasonReward) {
                $rewardDetail = Static_Data::getRewardDetailInfo($seasonReward['reward_detail_id']);
                $seasonReward['reward_info'] = tt_get_view_rewards($rewardDetail['awards']);
            }
            $list[$rewardType] = array_values($seasonRewardList);
        }
        return [
            'list' => $list,
        ];
    }

    /**
     * 我的季后赛赛程
     */
    public function getMyplayoffSchedule() {
        $period = $this->getRealPeriod(0);
        $mySeasonTeamId = $this->redis->getPlayerSeasonTeam($this->uid, self::COMMON_TYPE, $period);
        if (!$mySeasonTeamId) {
            return array();
        }
        $mySeasonTeam = $this->redis->getSeasonTeamInfo($mySeasonTeamId, array('out_stage', 'division', 'season_id', 'level'));
        //未进季后赛
        if(!empty($mySeasonTeam['out_stage']) && $mySeasonTeam['out_stage'] < self::SUB_STAGE_TYPE_3){
            return array();
        }
        $parMatchIds = array();
        $roundMatchList1 = $this->redis->getPlayOffMatchList($mySeasonTeam['season_id'], $mySeasonTeam['division'], array(3,2,1));
        $roundMatchList2 = $this->redis->getPlayOffMatchList($mySeasonTeam['season_id'], 0, array(4));
        foreach (array($roundMatchList2, $roundMatchList1) as $roundMatchList){
            foreach ($roundMatchList as $round => $roundMatchStr) {
                if (!$roundMatchStr) {
                    continue;
                }
                $roundMatches = json_decode($roundMatchStr, true);
                array_push($parMatchIds, ...$roundMatches);
            }
        }
        $seasonTeamIds = array_values($this->redis->getSeasonTeamList($mySeasonTeam['season_id']));
        $seasonTeams = $this->redis->getSeasonTeamInfoList($seasonTeamIds, ['player_id', 'team_id', 'npc_id', 'finally_rank', 'level']);
        $seasonInfo = $this->redis->getSeasonInfo($mySeasonTeam['season_id'], ['level' ,'type']);
        list($showTeamList, $showPlayerList, $seasonTeamList) = $this->getTeamPlayer($mySeasonTeam['season_id'], $seasonTeams, $seasonTeamIds);
        $parMatchList = Redis('Match')->getMatchList($parMatchIds, ['host_id', 'guest_id', 'matches']);
        $list = [];
        foreach ($parMatchList as $bIdx => $bigMatchInfo) {
            if($bigMatchInfo['host_id'] != $mySeasonTeamId && $bigMatchInfo['guest_id'] != $mySeasonTeamId){
                continue;
            }
            $matchIds = json_decode($bigMatchInfo['matches'], true);
            $matches = Redis('Match')->getMatchList($matchIds, ['host_id', 'guest_id', 'host_ability', 'guest_ability', 'host_score', 'guest_score', 'status', 'start_time', 'report_id', 'is_fight', 'round','is_name_match']);
            $matchInfos = Redis('SeasonLink')->getMatchInfos(Model_User_Fight::FIGHT_TYPE_SEASON, $matchIds, ['heat']);
            foreach ($matches as $idx => $matchInfo) {
                $list[] = [
                    'match_id' => $matchIds[$idx],
                    'host_id' => $matchInfo['host_id'],
                    'guest_id' => $matchInfo['guest_id'],
                    'match_time' => $matchInfo['start_time'],
                    'status' => $matchInfo['status'],
                    'round' => (int)$matchInfo['round'],
                    'host_rank' => $seasonTeamList[$matchInfo['host_id']]['finally_rank'],
                    'guest_rank' => $seasonTeamList[$matchInfo['guest_id']]['finally_rank'],
                    'report_id' => $matchInfo['report_id'],
                    'is_fight' => (int)$matchInfo['is_fight'],
                    'host_score' => (int)$matchInfo['host_score'],
                    'guest_score' => (int)$matchInfo['guest_score'],
                    'host_ability' => (int)$matchInfo['host_ability'],
                    'guest_ability' => (int)$matchInfo['guest_ability'],
                    'host_player' => $showPlayerList[$seasonTeamList[$matchInfo['host_id']]['player_id']] ?? $showTeamList[$seasonTeamList[$matchInfo['host_id']]['team_id']],
                    'guest_player' => $showPlayerList[$seasonTeamList[$matchInfo['guest_id']]['player_id']] ?? $showTeamList[$seasonTeamList[$matchInfo['guest_id']]['team_id']],
                    'heat'=>(int)$matchInfos[$idx]['heat'],
                    'is_name_match'=>(int)$matchInfo['is_name_match'],
                ];
            }
        }
        return [
            'match_list' => $list,
            'season_level'=> $mySeasonTeam['level'],
        ];
    }

    /**
     * @desc 更新比赛比分(放入队列)
     */
    public function cronSeasonUpdateMatchScore(){
        //获取赛季联盟列表
        $seasonIds = $this->redis->getSeasonList($this->period);
        if (!empty($seasonIds)){
            $periodSeasonInfos = $this->redis->getSeasonInfoList($seasonIds, ['allstar_stage', 'type']);
            foreach ($seasonIds as $k => $seasonId){
                $matchList = $this->redis->getMatchStatusList($seasonId, self::MATCH_STATUS_2, 0 , -1);
                if (!empty($matchList)){
                    //取全明星大名单(一个盟共享大名单,避免单场比赛重复取数据)
                    $squadList = [];
                    //只有普通联赛有全明星
                    if ($periodSeasonInfos[$k]['type'] == self::COMMON_TYPE && $periodSeasonInfos[$k]['allstar_stage'] && $periodSeasonInfos[$k]['allstar_stage'] == Model_User_SeasonAllStar::STAGE_VOTE) {
                        foreach ([1, 2] as $division) {
                            $divisionSquadList = Redis('SeasonAllStar')->getSquadRankList($seasonId, $division);
                            foreach ($divisionSquadList as $pCId => $score) {
                                $squadList[$pCId] = $division;
                            }
                        }
                    }

                    foreach ($matchList as $matchId){
                        $matchLockKey = "LOCK:SEASON_MATCH:".$matchId;
                        if (!$this->redis->addLock($matchLockKey, 300, false)) {
                            continue;
                        }
                        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_MATCH_SCORE, $seasonId, 'seasonUpdateMatchScore', [
                            'match_id' => $matchId, 'period' => $this->period, 'allstar_squad_list' => $squadList]);
                        Redis()->commitMulti();
                    }
                }
            }
        }
        Redis()->commitMulti();
    }

    /**
     * @desc 执行更新比赛比分
     * @param $period
     * @param $matchId
     * @param $allStarSquadList
     * @return bool
     */
    public function queueSeasonUpdateMatchScore($period, $matchId, $allStarSquadList = []){
        if (empty($matchId)){
            return false;
        }

        $this->period = $period;
        //获取比赛信息
        $bigMatchInfo = [];
        $matchInfo = Redis('Match')->getMatchInfo($matchId, ['status', 'season_id', 'subtype', 'is_host_win',
            'start_time', 'host_id', 'guest_id', 'host_player_id', 'guest_player_id', 'is_rise', 'match_pid',
            'division', 'round', 'report_id', 'host_offense_tactic', 'host_defense_tactic', 'guest_offense_tactic',
            'guest_defense_tactic', 'host_num', 'guest_num', 'division','host_ability','guest_ability', 'name_player_id','host_fight_ability','guest_fight_ability']);

        if ($matchInfo['status'] > self::MATCH_STATUS_2) {
            return false;
        }
        $seasonInfo = $this->redis->getSeasonInfo($matchInfo['season_id'], ['level', 'server_id', 'allstar_stage', 'type', 'type_id', 'sub_type_id']);

        $nowTime = tt_time();
        $oldStatus = $matchInfo['status'];
        $matchInfo['id'] = $matchId;

        $isFight = 1;
        $status = self::MATCH_STATUS_2;

        //是否直接出比分结果
        $firstResult = false;

        //赛季全明星
        if ($matchInfo['subtype'] != self::SUB_STAGE_TYPE_4) {
            if (!$matchInfo['host_player_id'] && !$matchInfo['guest_player_id']) {
                $firstResult = true;
            }
        }

        if ($firstResult) {
            list($hostScore, $guestScore) = tt_rand_cp_card_npc_scores();
            $isFight = 0;
            $status = self::MATCH_STATUS_3;
            list($showInfos) = $this->getMatchTeamInfos($matchInfo);
            $updateMatchInfo['host_ability'] = $showInfos[0]['ability'];
            $updateMatchInfo['guest_ability'] = $showInfos[1]['ability'];
            $fightInfo = [
                'status' => $status,
                'period' => 0,
                'host' => [
                    'score' => $hostScore,
                ],
                'guest' => [
                    'score' => $guestScore,
                ],
            ];
        } else {
            if (empty($matchInfo['report_id'])) {
                return false;
            }
            $fightReport = Redis('FightReport')->getFightReport($matchInfo['report_id'], ['end_time', 'period', 'scores', 'host', 'guest', 'match_live']);
            if (!$fightReport['period']) {
                return false;
            }
            $scores = json_decode($fightReport['scores'], true);
            $eventLen = count($scores);
            $schedule = (int)(($nowTime - $fightReport['end_time']) / Constant_Param::FIGHT_MATCH_LIVE_SPACE);
            if ($schedule >= $eventLen - 1) {
                $schedule = $eventLen - 1;
                $status = self::MATCH_STATUS_3;
            }

            $matchLive = json_decode($fightReport['match_live'], true);

            $event = $scores[$schedule] ?? end($scores);
            $fightInfo = [
                'status' => $status,
                'period' => $fightReport['period'],
                'host' => [
                    'score' => $event[0],
                ],
                'guest' => [
                    'score' => $event[1],
                ],
                'match_live' => [
                    'draw_times'      => !empty($matchLive['draw_times']) ? $matchLive['draw_times'] : 0,//打平次数
                    'lead_turn_times' => !empty($matchLive['lead_turn_times']) ? $matchLive['lead_turn_times'] : 0,//交替领先
                    'period_scores'   => !empty($matchLive['period_scores']) ? $matchLive['period_scores'] : [],
                    'final_times'     => !empty($matchLive['final_times']) ? $matchLive['final_times'] : [],
                    'final_hit'       => !empty($matchLive['final_hit']) ? $matchLive['final_hit'] : 0,//绝杀
                ],
            ];
            $hostScore = $event[0];
            $guestScore = $event[1];

            if ($status >= self::MATCH_STATUS_3) {

                $matchFields = ['twt', 'tht', 'twht', 'thht', 'fht', 'ft', 'p', 'rt', 'at', 'st', 'bt', 'det', 'oft', 'sp', 'fot', 'tt', 'pt', 'po', 'ps'];
                foreach (['host', 'guest'] as $teamStr) {
                    $fightInfo[$teamStr]['team_match'] = $fightInfo[$teamStr]['card_list'] = $fightInfo[$teamStr]['coach'] = $fightInfo[$teamStr]['show_team'] = [];
                    $fightReportTeam = json_decode($fightReport[$teamStr], true);

                    if (!empty($fightReportTeam['show_team'])){
                        $fightInfo[$teamStr]['show_team'] = $fightReportTeam['show_team'];
                    }

                    if (!empty($fightReportTeam['card_list'])) {
                        $fightInfo[$teamStr]['team_match'] = [
                            'rt' => $fightReportTeam['rt'] ?? 0,
                            'at' => $fightReportTeam['at'] ?? 0,
                            'st' => $fightReportTeam['st'] ?? 0,
                            'bt' => $fightReportTeam['bt'] ?? 0,
                            'thht' => $fightReportTeam['thht'] ?? 0,
                            'fht' => $fightReportTeam['fht'] ?? 0,
                            'ft'=> $fightReportTeam['ft'] ?? 0,
                            'tht'=> $fightReportTeam['tht'] ?? 0,
                            'twt'=> $fightReportTeam['twt'] ?? 0,
                            'twht'=>$fightReportTeam['twht'] ?? 0,
                            'p' => $fightReportTeam['p'] ?? 0,
                            'oft' => $fightReportTeam['oft'] ?? 0,
                            'det' => $fightReportTeam['det'] ?? 0,
                            'fot' => $fightReportTeam['fot'] ?? 0,
                            'tt' => $fightReportTeam['tt'] ?? 0,
                            'is' => $fightReportTeam['is'] ?? 0,
                            'bs' => $fightReportTeam['bs'] ?? 0,
                            'ma' => $fightReportTeam['ma'] ?? 0,
                            'ues' => $fightReportTeam['ues'] ?? 0,
                            'fas' => $fightReportTeam['fas'] ?? 0,
                            'sas' => $fightReportTeam['sas'] ?? 0,
                        ];

                        foreach ($fightReportTeam['card_list'] as $matchCard){
                            $fightCard = [
                                'pcid' => $matchCard['pcid'] ?? 0,
                                'card_id' => $matchCard['card_id'] ?? 0,
                                'name' => $matchCard['card_name'] ?? '',
                            ];
                            foreach ($matchFields as $field) {
                                $fightCard[$field] = $matchCard['card_match'][$field] ?? 0;
                            }
                            $fightInfo[$teamStr]['card_list'][] = $fightCard;
                        }
                    }

                    if (!empty($fightReportTeam['coach']['coach_poss'][1]['cards_id'])) {
                        $fightInfo[$teamStr]['coach'] = [
                            'pcid' => $fightReportTeam['coach']['coach_poss'][1]['cards_id'],
                            'card_id' => $fightReportTeam['coach']['coach_cards'][$fightReportTeam['coach']['coach_poss'][1]['cards_id']]['card_id']
                        ];

                        foreach ($fightReportTeam['coach']['coach_poss'] as $pos => $cardsInfo) {
                            $fightInfo[$teamStr]['coach_list'][$pos] = [
                                'pcid' => $cardsInfo['cards_id'],
                                'card_id' => $fightReportTeam['coach']['coach_cards'][$cardsInfo['cards_id']]['card_id'],
                            ];
                        }
                    }
                }
            }
        }

        $this->staticData();

        $matchPlayerIds = $fightSeasonIds = $playerExpireTimeList = [];
        foreach ([$matchInfo['host_player_id'], $matchInfo['guest_player_id']] as $playerId) {
            if ($playerId) {
                $matchPlayerIds[] = $playerId;
                if (!isset($playerExpireTimeList[$playerId])) {
                    $this->setPlayerId($playerId);
                    $playerExpireTimeList[$playerId] = $this->playerExpireTime;
                }
            }
        }

        $pidStr = '';
        $playerList = $this->redis->getSeasonPlayerList($matchInfo['season_id']);
        if ($playerList) {
            $pidStr = implode(',', $playerList);
        }

        $this->fightStatus2($matchInfo, $updateMatchInfo, $nowTime, $status, $hostScore, $guestScore, $isFight, $pidStr);

        //联赛比赛中(不包括季中赛)
        if($oldStatus == self::MATCH_STATUS_1 && $matchInfo['subtype'] < self::SUB_STAGE_TYPE_101){
            foreach ([$matchInfo['host_id'] => $matchInfo['host_player_id'], $matchInfo['guest_id'] => $matchInfo['guest_player_id']] as $seasonTeamId => $playerId) {
                if ($playerId) {
                    $this->redis->setSeasonTeamInfo($seasonTeamId, ['match_status' => 1]);
                }
            }
        }
        Redis()->commitMulti();

        if($matchInfo['status'] != self::MATCH_STATUS_3 && $status == self::MATCH_STATUS_3) {
            $fightSeasonIds[$matchInfo['subtype']][$matchInfo['season_id']] = $matchInfo['season_id'];
            $updateMatchInfo['is_host_win'] = $hostScore > $guestScore ? 1 : 0;
            $matchInfo = array_merge($matchInfo, $updateMatchInfo);
            if($matchInfo['subtype'] == self::SUB_STAGE_TYPE_1) {
                $this->matchStatistics1($matchInfo);
                Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SEASON_STATISTIC, $matchInfo['season_id'], 'matchStatistics1', [
                    'period' => $this->period,
                    'season_id' => $matchInfo['season_id'],
                    'match_info' => $matchInfo,
                    'expire_time_list' => $playerExpireTimeList,
                    'fight_info' => $fightInfo,
                    'allstar_squad_list' => $allStarSquadList,
                ]);
                $this->redis->hIncrBySeasonInfo($matchInfo['season_id'], ['fight_num' => 1]);
            } else if ($matchInfo['subtype'] == self::SUB_STAGE_TYPE_2) {
                $seasonTeamRankList = [];
                $outSeasonTeams = [];
                if ($matchInfo['round'] == 1) {
                    //第一轮7-8名赢的一方晋升为第7名 9-10输了的为第10名
                    if ($fightInfo['host']['score'] > $fightInfo['guest']['score']) {
                        if ($matchInfo['is_rise']) {
                            $seasonTeamRankList[$matchInfo['host_id']] = 7;
                        } else {
                            $seasonTeamRankList[$matchInfo['guest_id']] = 10;
                            $outSeasonTeams[$matchInfo['guest_id']] = 10;
                        }
                    } else {
                        if ($matchInfo['is_rise']) {
                            $seasonTeamRankList[$matchInfo['guest_id']] = 7;
                        } else {
                            $seasonTeamRankList[$matchInfo['host_id']] = 10;
                            $outSeasonTeams[$matchInfo['host_id']] = 10;
                        }
                    }
                }
                if ($matchInfo['round'] == 2) {
                    if ($fightInfo['host']['score'] > $fightInfo['guest']['score']) {
                        $seasonTeamRankList[$matchInfo['host_id']] = 8;
                        $seasonTeamRankList[$matchInfo['guest_id']] = 9;
                        $outSeasonTeams[$matchInfo['guest_id']] = 9;
                    } else {
                        $seasonTeamRankList[$matchInfo['guest_id']] = 8;
                        $seasonTeamRankList[$matchInfo['host_id']] = 9;
                        $outSeasonTeams[$matchInfo['host_id']] = 9;
                    }
                }

                if ($seasonTeamRankList) {
                    foreach ($seasonTeamRankList as $seasonTeamId => $rank) {
                        $this->redis->setSeasonTeamInfo($seasonTeamId, ['finally_rank' => $rank]);
                    }
                }

                if ($outSeasonTeams) {
                    //确定未进入季后赛发放赛季奖励
                    Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SEASON, $matchInfo['season_id'], 'seasonReward', [
                        'season_id' => $matchInfo['season_id'], 'stage' => self::SUB_STAGE_TYPE_2, 'round' => 0, 'season_team_ids' => $outSeasonTeams]);
                }
                //普通联赛
                if($seasonInfo['type'] == self::COMMON_TYPE){
                    Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SEASON_STATISTIC, $matchInfo['season_id'], 'matchStatistics2', [
                        'period' => $this->period,
                        'season_id' => $matchInfo['season_id'],
                        'match_info' => $matchInfo,
                        'fight_info' => $fightInfo,
                    ]);
                }
                Redis()->commitMulti();
            } else if ($matchInfo['subtype'] == self::SUB_STAGE_TYPE_3) {
                $updateBigMatchInfo = [
                    'status' => self::MATCH_STATUS_2,
                ];
                $bigMatchInfo = Redis('Match')->getMatchInfo($matchInfo['match_pid'], ['host_id', 'guest_id',
                    'host_score', 'guest_score', 'matches', 'start_time', 'host_player_id', 'guest_player_id', 'round', 'division', 'status']);
                if ($fightInfo['host']['score'] > $fightInfo['guest']['score']) {
                    if($bigMatchInfo['host_id'] == $matchInfo['host_id']) {
                        $bigMatchInfo['host_score'] += 1;
                        $updateBigMatchInfo['host_score'] = $bigMatchInfo['host_score'];
                    } else {
                        $bigMatchInfo['guest_score'] += 1;
                        $updateBigMatchInfo['guest_score'] = $bigMatchInfo['guest_score'];
                    }
                } else {
                    if($bigMatchInfo['host_id'] == $matchInfo['host_id']) {
                        $bigMatchInfo['guest_score'] += 1;
                        $updateBigMatchInfo['guest_score'] = $bigMatchInfo['guest_score'];
                    } else {
                        $bigMatchInfo['host_score'] += 1;
                        $updateBigMatchInfo['host_score'] = $bigMatchInfo['host_score'];
                    }
                }

                //如果是季后赛，更新大比分战力
                if ($bigMatchInfo['host_id'] == $matchInfo['host_id']) {
                    $updateBigMatchInfo['host_ability'] = $matchInfo['host_ability'];
                    $updateBigMatchInfo['guest_ability'] = $matchInfo['guest_ability'];
                } else {
                    $updateBigMatchInfo['host_ability'] = $matchInfo['guest_ability'];
                    $updateBigMatchInfo['guest_ability'] = $matchInfo['host_ability'];
                }

                $smallMatchIds = json_decode($bigMatchInfo['matches'], true);
                //剩余场次 + 大比分大的一方 < 4 则要补充比赛
                if (count($smallMatchIds) - ($bigMatchInfo['host_score'] + $bigMatchInfo['guest_score']) +
                    max($bigMatchInfo['host_score'], $bigMatchInfo['guest_score']) < 4) {
                    //本轮增加一场比赛(2 2 1 1 1, 只有第6场才需要交换主客场)
                    $num = count($smallMatchIds) + 1;
                    if ($num == 6) {
                        $hostId = $bigMatchInfo['guest_id'];
                        $guestId = $bigMatchInfo['host_id'];
                    } else {
                        $hostId = $bigMatchInfo['host_id'];
                        $guestId = $bigMatchInfo['guest_id'];
                    }
                    $newMatchId = Redis('Match')->getNewMatchId(1);
                    $matchStartTime = $bigMatchInfo['start_time'] + ($num - 1) * self::$tmpStaticData['params']['match_space'];
                    Redis('Match')->setMatchInfo($newMatchId, [
                        'season_id' => $matchInfo['season_id'],
                        'host_id' => $hostId,
                        'guest_id' => $guestId,
                        'status' => self::MATCH_STATUS_1,
                        'type' => Model_User_Fight::FIGHT_TYPE_SEASON,
                        'subtype' => self::SUB_STAGE_TYPE_3,
                        'round' => $matchInfo['round'],
                        'match_pid' => $matchInfo['match_pid'],
                        'start_time' => $matchStartTime,
                        'report_id' => 0,
                        'division' => $bigMatchInfo['division'],
                    ], self::EXPIRE_TIME);
                    $smallMatchIds[] = $newMatchId;
                    $updateBigMatchInfo['matches'] = json_encode($smallMatchIds);
                    //普通联赛
                    if($seasonInfo['type'] == self::COMMON_TYPE){
                        M('User_SeasonLink')->addSundayRecommendMatchList($seasonInfo['server_id'], $seasonInfo['level'], [$newMatchId => $matchStartTime]);
                    }
                }

                if ($bigMatchInfo['host_score'] >= 4 || $bigMatchInfo['guest_score'] >= 4) {
                    $updateBigMatchInfo['status'] = self::MATCH_STATUS_3;
                }

                Redis('Match')->setMatchInfo($matchInfo['match_pid'], $updateBigMatchInfo);
                Redis()->commitMulti();

                //大比分比赛数据推送
                try {
                    tt_api_post('updateMatchLive', [
                        'report_id' => 0,
                        'match_type' => Model_User_Fight::FIGHT_TYPE_SEASON,
                        'match_id' => (int)$matchInfo['match_pid'],
                        'server_id' => (int)(C('APP_INFO.server_id')),
                        'player_ids' => $pidStr,
                        'match_time' => $matchInfo['start_time'],
                        'host_score' => $bigMatchInfo['host_score'],
                        'guest_score' => $bigMatchInfo['guest_score'],
                        'is_fight' => 0,
                        'subtype' => $matchInfo['subtype'],
                        'status' => $updateBigMatchInfo['status'],
                    ]);
                } catch (Exception $e) {

                }

                if ($bigMatchInfo['host_score'] >= 4 || $bigMatchInfo['guest_score'] >= 4) {
                    $winPlayerId = $losePlayerId = 0;
                    $winSeasonTeamId = 0;
                    $outSeasonTeams = [];
                    if ($bigMatchInfo['host_score'] >= 4) {
                        $winSeasonTeamId = $bigMatchInfo['host_id'];
                        $outSeasonTeams[$bigMatchInfo['guest_id']] = $matchInfo['round'];
                        if ($matchInfo['round'] == 4) {
                            $outSeasonTeams[$bigMatchInfo['host_id']] = $matchInfo['round'] + 1;
                        }
                        if ($bigMatchInfo['host_player_id']) {
                            $winPlayerId = $bigMatchInfo['host_player_id'];
                        }
                        if ($bigMatchInfo['guest_player_id']) {
                            $losePlayerId = $bigMatchInfo['guest_player_id'];
                        }
                    }
                    if ($bigMatchInfo['guest_score'] >= 4) {
                        $winSeasonTeamId = $bigMatchInfo['guest_id'];
                        $outSeasonTeams[$bigMatchInfo['host_id']] = $matchInfo['round'];
                        if ($matchInfo['round'] == 4) {
                            $outSeasonTeams[$bigMatchInfo['guest_id']] = $matchInfo['round'] + 1;
                        }
                        if ($bigMatchInfo['guest_player_id']) {
                            $winPlayerId = $bigMatchInfo['guest_player_id'];
                        }
                        if ($bigMatchInfo['host_player_id']) {
                            $losePlayerId = $bigMatchInfo['host_player_id'];
                        }
                    }
                    //季后赛淘汰后发放赛季奖励
                    Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SEASON, $matchInfo['season_id'], 'seasonReward', [
                        'season_id' => $matchInfo['season_id'], 'stage' => self::SUB_STAGE_TYPE_3, 'round' => $matchInfo['round'],
                        'season_team_ids' => $outSeasonTeams, 'win_info' => [
                            'player_id' => $winPlayerId,
                            'lose_player_id' => $losePlayerId,
                            'season_team_id' => $winSeasonTeamId,
                            'games' => $bigMatchInfo['host_score'] + $bigMatchInfo['guest_score'],
                        ]]);

                    //季后赛总冠军产生
                    if ($matchInfo['round'] == 4) {
                        $this->redis->setSeasonInfo($matchInfo['season_id'], ['playoff_time' => $nowTime]);

                        if ($winPlayerId) {
                            //总冠军赛季奖励
                            $this->redis->setSeasonReward($seasonInfo['type'],$seasonInfo['type_id'],$seasonInfo['sub_type_id'],$this->period, $winPlayerId, Constant_Param::SEASON_REWARD_TYPE_PLAYOFF_ROUND, ['num' => $bigMatchInfo['round'] + 1], self::EXPIRE_TIME);
                            //更新赛季红点
                            M('User_Flag')->triggerFlag($winPlayerId, 'season', [
                                'period' => $this->period,
                                'season_info' => $seasonInfo
                            ]);

                            //普通联赛
                            if($seasonInfo['type'] == self::COMMON_TYPE){
                                //球馆生成冠军商品
                                M('User_Stadium')->buildChampionShop($winPlayerId, 1, $playerExpireTimeList[$winPlayerId]);
                            }
                        }
                    }

                    //横扫
                    if (!empty($winPlayerId) && ($bigMatchInfo['host_score'] == 0 || $bigMatchInfo['guest_score'] == 0)){
                        //足迹加时获胜X场
                        M('User_Footprint')->triggerAddFootprint($winPlayerId, Model_User_Footprint::SUBTYPE_SEASON_PLAYOFF_SWEEPING);
                    }
                }

                Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SEASON_STATISTIC, $matchInfo['season_id'], 'matchStatistics3', [
                    'period' => $this->period,
                    'season_id' => $matchInfo['season_id'],
                    'big_match_info' => $bigMatchInfo,
                    'match_info' => $matchInfo,
                    'fight_info' => $fightInfo,
                ]);
                Redis()->commitMulti();
            } else if($matchInfo['subtype'] == self::SUB_STAGE_TYPE_4) {
                Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SEASON_STATISTIC, $matchInfo['season_id'], 'matchStatistics4', [
                    'period' => $this->period,
                    'season_id' => $matchInfo['season_id'],
                    'season_level' => $seasonInfo['level'],
                    'match_info' => $matchInfo,
                    'fight_info' => $fightInfo,
                ]);
            } else if($matchInfo['subtype'] == self::SUB_STAGE_TYPE_101){
                //季中赛小组赛阶段
                $this->matchStatistics101($matchInfo);
                Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SEASON_STATISTIC, $matchInfo['season_id'], 'matchStatistics101', [
                    'period' => $this->period,
                    'season_id' => $matchInfo['season_id'],
                    'match_info' => $matchInfo,
                    'expire_time_list' => $playerExpireTimeList,
                ]);
                Redis()->commitMulti();
            }else if($matchInfo['subtype'] == self::SUB_STAGE_TYPE_102){
                //季中赛淘汰赛阶段
                //一场定胜负，输掉的淘汰
                $outSeasonTeams = array();
                if ($fightInfo['host']['score'] > $fightInfo['guest']['score']) {
                    $outSeasonTeams[$matchInfo['guest_id']] = $matchInfo['round'];
                    //总决赛冠军
                    if($matchInfo['round'] == 4){
                        $outSeasonTeams[$matchInfo['host_id']] = $matchInfo['round'] + 1;
                    }
                }else{
                    $outSeasonTeams[$matchInfo['host_id']] = $matchInfo['round'];
                    if($matchInfo['round'] == 4){
                        $outSeasonTeams[$matchInfo['guest_id']] = $matchInfo['round'] + 1;
                    }
                }
                //发放淘汰奖励
                if ($outSeasonTeams) {
                    Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SEASON, $matchInfo['season_id'], 'midSeasonReward', [
                        'season_id' => $matchInfo['season_id'], 'stage' => self::SUB_STAGE_TYPE_102, 'out_round' => $matchInfo['round'], 'season_team_ids' => $outSeasonTeams]);
                }
                Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SEASON_STATISTIC, $matchInfo['season_id'], 'matchStatistics102', [
                    'period' => $this->period,
                    'season_id' => $matchInfo['season_id'],
                    'match_info' => $matchInfo,
                    'expire_time_list' => $playerExpireTimeList,
                ]);
                Redis()->commitMulti();
            }
            //联赛数据统计(不包含季中赛)
            if($matchInfo['subtype'] < self::SUB_STAGE_TYPE_101){

                Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SEASON_STATISTIC, $matchInfo['season_id'], 'matchStatisticsNoMid', [
                    'period' => $this->period,
                    'season_id' => $matchInfo['season_id'],
                    'match_info' => $matchInfo,
                    'time' => $nowTime,
                    'fight_info' => $fightInfo,
                ]);
                //比赛状态还原
                foreach ([$matchInfo['host_id'], $matchInfo['guest_id']] as $seasonTeamId) {
                    $this->redis->setSeasonTeamInfo($seasonTeamId, ['match_status' => 0]);
                }
            } else {
                Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SEASON_STATISTIC, $matchInfo['season_id'], 'matchStatistics100', [
                    'period' => $this->period,
                    'season_id' => $matchInfo['season_id'],
                    'match_info' => $matchInfo,
                    'season_info' => $seasonInfo,
                    'time' => $nowTime,
                    'fight_info' => $fightInfo,
                ]);
            }

            Redis()->commitMulti();
            //球员球队数据统计
            if (isset(self::STAGE_LIST[$matchInfo['subtype']])) {
                Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SEASON_STATISTIC, $matchInfo['season_id'], 'matchStatisticsTeamCards', [
                    'period' => $this->period,
                    'stage' => self::STAGE_LIST[$matchInfo['subtype']],
                    'match_info' => $matchInfo,
                    'time' => $nowTime,
                    'expire_time_list' => $playerExpireTimeList,
                    'fight_info' => $fightInfo,
                ]);
            }
            //普通联赛
            if($seasonInfo['type'] == self::COMMON_TYPE && $matchInfo['subtype'] != self::SUB_STAGE_TYPE_4){
                //教练生涯统计
                Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SEASON_STATISTIC, $matchInfo['season_id'], 'matchStatisticsCoach', [
                    'period' => $this->period,
                    'stage' => $matchInfo['subtype'],
                    'match_info' => $matchInfo,
                    'big_match_info' => $bigMatchInfo,
                    'expire_time_list' => $playerExpireTimeList,
                    'fight_info' => $fightInfo,
                ]);
            }

            //季中赛比赛统计
            if($matchInfo['subtype'] == self::SUB_STAGE_TYPE_101 || $matchInfo['subtype'] == self::SUB_STAGE_TYPE_102){
                Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SEASON_STATISTIC, $matchInfo['season_id'], 'matchMidSeasonStatistics', [
                    'period' => $this->period,
                    'season_id' => $matchInfo['season_id'],
                    'match_info' => $matchInfo,
                    'time' => $nowTime,
                    'fight_info' => $fightInfo,
                ]);
            }

            $groupMod = $matchId % C('DAEMON.services.queue_fight');
            Redis('Match')->delGroupMatchLive(Model_User_Fight::FIGHT_TYPE_SEASON, $groupMod, $matchId);
            $this->redis->delMatchStatusList($matchInfo['season_id'], self::MATCH_STATUS_2, $matchId);
            if ($matchInfo['subtype'] == self::SUB_STAGE_TYPE_1) {
                Redis('Season')->setMatchStatusList($matchInfo['season_id'], self::MATCH_STATUS_3, [$matchId => $matchInfo['start_time']], self::EXPIRE_TIME);
            }
            Redis()->commitMulti();

            $expireTime = Constant_Param::FIGHT_REPORT_EXPIRE_SECONDS * 2;

            //普通联赛
            if($seasonInfo['type'] == self::COMMON_TYPE){
                //主场门票结算
                $revenue = 0;
                if ($matchInfo['subtype'] == self::SUB_STAGE_TYPE_4) {
                    //全明星结算给冠名玩家
                    if ($matchInfo['name_player_id']) {
                        $teamNames = [];
                        $allStarParams = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SEASON_ALLSTAR, true);
                        foreach ($allStarParams['teams'] as $division => $teamId) {
                            $staticTeam = Static_Data::getTeamInfo($teamId);
                            $teamNames[] = $staticTeam['team_name'];
                        }

                        $this->setPlayerId($matchInfo['name_player_id']);
                        try {
                            $revenue += M('User_Stadium')->race($this->period, 1, (int)$matchInfo['name_player_id'], 0, $matchInfo['subtype'], $matchId);
                        } catch (Exception $e) {
                            echo "User_Stadium_4：race exception", ' uid:'.$matchInfo['name_player_id'], ' period:'.$this->period, ' match_id:'.$matchId,  ", code:", $e->getCode(),PHP_EOL;
                        }

                        $seasonReport = [
                            'host_player_id' => $matchInfo['name_player_id'],
                            'guest_player_id' => $matchInfo['guest_player_id'],
                            'period' => $this->period,
                            'stage' => $matchInfo['subtype'],
                            'create_time' => $nowTime,
                            'host_score' => $matchInfo['host_score'],
                            'guest_score' => $matchInfo['guest_score'],
                            'host_name' => $teamNames[0],
                            'guest_name' => $teamNames[1],
                            'report_id' => $matchInfo['report_id'],
                            'revenue' => $revenue,
                        ];
                        $this->setSeasonReport($seasonReport, [$this->uid], $nowTime, $expireTime, [$this->uid => $this->playerExpireTime]);
                    }
                } else {
                    foreach ($matchPlayerIds as $playerId) {
                        //这里只有我的主场才有收益
                        try {
                            $revenue += M('User_Stadium')->setPlayerId($playerId)->race($this->period, (int)$matchInfo['is_host_win'], (int)$matchInfo['host_player_id'], (int)$matchInfo['guest_player_id'], $matchInfo['subtype'], $matchId);
                        } catch (Exception $e) {
                            echo "User_Stadium：race exception", ' uid:'.$playerId, ' period:'.$this->period, ' match_id:'.$matchId,  ", code:", $e->getCode(),PHP_EOL;
                            continue;
                        }
                    }
                }
                if ($matchPlayerIds) {
                    list($showInfos) = $this->getMatchTeamInfos($matchInfo);
                    $seasonReport = [
                        'host_player_id' => $matchInfo['host_player_id'],
                        'guest_player_id' => $matchInfo['guest_player_id'],
                        'period' => $this->period,
                        'stage' => $matchInfo['subtype'],
                        'create_time' => $nowTime,
                        'host_score' => $matchInfo['host_score'],
                        'guest_score' => $matchInfo['guest_score'],
                        'host_name' => $showInfos[0]['name'],
                        'guest_name' => $showInfos[1]['name'],
                        'report_id' => $matchInfo['report_id'],
                        'revenue' => $revenue,
                    ];
                    if ($matchInfo['subtype'] == self::SUB_STAGE_TYPE_3) {
                        //game_num 十位数： 1 东部 2 西部
                        $gameNum = !empty($matchInfo['division']) ? $matchInfo['division'] * 10 : 0;
                        $seasonReport['game_num'] = $gameNum + 1;
                        if (!empty($smallMatchIds)) {
                            $matchIndex = array_search($matchInfo['id'], $smallMatchIds);
                            $seasonReport['game_num'] = $gameNum + $matchIndex + 1;
                        }
                    }

                    if (in_array($matchInfo['subtype'], [self::SUB_STAGE_TYPE_1, self::SUB_STAGE_TYPE_101])) {
                        if ($matchInfo['host_num']) {
                            if ($matchInfo['host_num'] != $matchInfo['guest_num']) {
                                foreach ([$matchInfo['host_player_id'] => $matchInfo['host_num'], $matchInfo['guest_player_id'] => $matchInfo['guest_num']] as $playerId => $num) {
                                    if ($playerId) {
                                        $seasonReport['round'] = $num;
                                        $this->setSeasonReport($seasonReport, [$playerId], $nowTime, $expireTime, $playerExpireTimeList);
                                    }
                                }
                            } else {
                                $seasonReport['round'] = $matchInfo['host_num'];
                                $this->setSeasonReport($seasonReport, $matchPlayerIds, $nowTime, $expireTime, $playerExpireTimeList);
                            }
                        }
                    } else {
                        $seasonReport['round'] = $matchInfo['round'];
                        $this->setSeasonReport($seasonReport, $matchPlayerIds, $nowTime, $expireTime, $playerExpireTimeList);
                    }
                }
            }

            Redis()->commitMulti();
            //更新赛季红点
            foreach ($matchPlayerIds as $playerId) {
                if ($playerId) {
                    //限时联赛红点
                    if($seasonInfo['type'] == self::SEASON_TYPE_DEADLINE){
                        M('User_Flag')->triggerFlag($playerId, 'deadlineSeason', [
                            'period' => $period,
                            'season_info' => $seasonInfo
                        ]);
                    }else{
                        M('User_Flag')->triggerFlag($playerId, 'season', [
                            'period' => $this->period,
                            'season_info' => $seasonInfo
                        ]);
                    }
                }
            }
        }

        Redis('Match')->setMatchInfo($matchId, $updateMatchInfo);
        Redis()->commitMulti();

        if ($oldStatus == self::MATCH_STATUS_1) {
            $notifyPlayerIds = $this->getNotifyPlayerIds($matchPlayerIds);
            list($showInfos) = $this->getMatchTeamInfos($matchInfo);
            if ($notifyPlayerIds) {
                M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['season_match_notice' => [
                    'match_id' => $matchId,
                    'report_id' => $matchInfo['report_id'],
                    'host_player' => $showInfos[0],
                    'guest_player' => $showInfos[1],
                    'host_ability' => $matchInfo['host_ability'],
                    'guest_ability' => $matchInfo['guest_ability'],
                    'subtype' => $matchInfo['subtype'],
                ]], $notifyPlayerIds);
            }
            //普通联赛
            if($seasonInfo['type'] == self::COMMON_TYPE){
                //订阅推送
                M('User_Player')->autoSendSubscription($matchPlayerIds, Model_User_Player::SUBSCRIPTION_SEASON_START);
            }
            //比赛延迟日志记录
            $this->redis->setMatchDelayList(2, $matchId, $matchInfo['start_time'], $nowTime - $matchInfo['start_time'], 86400);
        }

        if($fightSeasonIds) {
            if(isset($fightSeasonIds[self::SUB_STAGE_TYPE_1])) {
                foreach ($fightSeasonIds[self::SUB_STAGE_TYPE_1] as $seasonId) {
                    //一定要先更新数据，然后更新排名，结算有依赖关系
                    Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SEASON_STATISTIC, $seasonId, 'seasonData', [
                        'season_id' => $seasonId]);
                    Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SEASON_STATISTIC, $seasonId, 'seasonRank', [
                        'season_id' => $seasonId]);
                }
            }

            //季中赛小组赛
            if(isset($fightSeasonIds[self::SUB_STAGE_TYPE_101])) {
                foreach ($fightSeasonIds[self::SUB_STAGE_TYPE_101] as $seasonId) {
                    //更新小组赛排名
                    Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SEASON, $seasonId, 'midSeasonRank', [
                        'season_id' => $seasonId]);
                }
            }

            foreach ($fightSeasonIds as $stage => $seasonIds) {
                foreach ($seasonIds as $seasonId) {
                    if($stage < self::SUB_STAGE_TYPE_101){
                        //联赛
                        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SEASON, $seasonId, 'seasonFinish',
                            [
                                'period' => $this->period,
                                'stage' => $stage,
                                'season_id' => $seasonId
                            ]);
                    }else if(($stage == self::SUB_STAGE_TYPE_101 || $stage == self::SUB_STAGE_TYPE_102) && date('N') >= 5){
                        //季中赛
                        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SEASON, $seasonId, 'midSeasonFinish',
                            [
                                'period' => $this->period,
                                'stage' => $stage,
                                'season_id' => $seasonId
                            ]);
                    }
                }
            }

            Redis()->commitMulti();
        }

        //删除比赛锁
        $matchLockKey = "LOCK:SEASON_MATCH:".$matchId;
        $this->redis->delLock($matchLockKey);
        Redis()->commitMulti();
        return true;
    }

    /**
     * 赛季常规赛统计
     * @param $matchInfo
     */
    private function matchStatistics1($matchInfo)
    {
        $diffScore = abs($matchInfo['host_score'] - $matchInfo['guest_score']);
        if ($matchInfo['is_host_win']) {
            $winId = $matchInfo['host_id'];
            $loseId = $matchInfo['guest_id'];
            $winScore = $matchInfo['host_score'];
            $loseScore = $matchInfo['guest_score'];
            $winPlayerId = $matchInfo['host_player_id'];
            $losePlayerId = $matchInfo['guest_player_id'];
        } else {
            $winId = $matchInfo['guest_id'];
            $loseId = $matchInfo['host_id'];
            $winScore = $matchInfo['guest_score'];
            $loseScore = $matchInfo['host_score'];
            $winPlayerId = $matchInfo['guest_player_id'];
            $losePlayerId = $matchInfo['host_player_id'];
        }

        $this->redis->hIncrBySeasonTeamInfo($winId, [
            'diff_score' => $diffScore,
            'total_score' => $winScore,
            'win' => 1,
            'player_win' => $winPlayerId ? 1 : 0,
        ]);

        //连胜负特殊处理，依赖之前的数据
        $seasonTeamInfos = $this->redis->getSeasonTeamInfoList([$winId, $loseId], ['streak_win']);
        if ($seasonTeamInfos[0]['streak_win'] < 0) {
            $this->redis->setSeasonTeamInfo($winId, ['streak_win' => 1]);
        } else {
            $this->redis->hIncrBySeasonTeamInfo($winId, ['streak_win' => 1]);
        }
        if ($seasonTeamInfos[1]['streak_win'] > 0) {
            $this->redis->setSeasonTeamInfo($loseId, ['streak_win' => -1]);
        } else {
            $this->redis->hIncrBySeasonTeamInfo($loseId, ['streak_win' => -1]);
        }

        $this->redis->hIncrBySeasonTeamInfo($loseId, [
            'diff_score' => -$diffScore,
            'total_score' => $loseScore,
            'lose' => 1,
            'player_lose' => $losePlayerId ? 1 : 0,
        ]);
    }

    /**
     * 季中赛小组赛比赛统计(比赛结束后才能调用)
     * @param $matchInfo
     */
    private function matchStatistics101($matchInfo)
    {
        $diffScore = abs($matchInfo['host_score'] - $matchInfo['guest_score']);
        if ($matchInfo['is_host_win']) {
            $winId = $matchInfo['host_id'];
            $loseId = $matchInfo['guest_id'];
            $winScore = $matchInfo['host_score'];
            $loseScore = $matchInfo['guest_score'];
            $winPlayerId = $matchInfo['host_player_id'];
            $losePlayerId = $matchInfo['guest_player_id'];
        } else {
            $winId = $matchInfo['guest_id'];
            $loseId = $matchInfo['host_id'];
            $winScore = $matchInfo['guest_score'];
            $loseScore = $matchInfo['host_score'];
            $winPlayerId = $matchInfo['guest_player_id'];
            $losePlayerId = $matchInfo['host_player_id'];
        }
        $this->redis->hIncrBySeasonTeamInfo($winId, [
            'mid_diff_score' => $diffScore,
            'mid_total_score' => $winScore,
            'mid_win' => 1,
            'mid_player_win' => $winPlayerId ? 1 : 0,
        ]);

        $this->redis->hIncrBySeasonTeamInfo($loseId, [
            'mid_diff_score' => -$diffScore,
            'mid_total_score' => $loseScore,
            'mid_lose' => 1,
            'mid_player_lose' => $losePlayerId ? 1 : 0,
        ]);
    }

}