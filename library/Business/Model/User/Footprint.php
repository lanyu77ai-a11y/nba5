<?php
/**
 * Copyright (c) 2024,大事科技
 * 文件名称:Footprint.php
 * 摘    要: 足迹逻辑层
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2024/10/18
 */

class Model_User_Footprint extends Model_User_Base {

    const REWARD_STATUS_NOT_LIMIT  = 0; //不可领取
    const REWARD_STATUS_ALLOW_GAIN = 1; //可领取
    const REWARD_STATUS_HAS_GAIN   = 2; //已领取

    const CUP_TYPE_1  = 1; //青铜
    const CUP_TYPE_2 = 2; //白银
    const CUP_TYPE_3 = 3; //黄金
    const CUP_TYPE_4 = 4; //白金

    //奖杯类型列表
    const CUP_TYPE_LIST = array(
        self::CUP_TYPE_1,
        self::CUP_TYPE_2,
        self::CUP_TYPE_3,
        self::CUP_TYPE_4,
    );

    const ADD_NUM_TYPE_ACCUMULATION   = 1;//累加
    const ADD_NUM_TYPE_MAX            = 2;//记录最大值(比大)
    const ADD_NUM_TYPE_STREAK         = 3;//连续(连胜、连冠之类)
    const ADD_NUM_TYPE_STREAK_APPOINT = 4;//连续指定值(例如:用勇士连续夺冠之类)
    const ADD_NUM_TYPE_UNIQUE_APPOINT = 5;//不同数据去重(例如:不同球队冠军戒指X个)
    const ADD_NUM_TYPE_MIN            = 6;//记录最大值(比小)
    const ADD_NUM_TYPE_CUSTOM         = 100;//自定义(需要新增代码)


    //subtype类型
    const SUBTYPE_SEASON_PLAYOFF_JOIN                           = 10001; //打入X次季后赛
    const SUBTYPE_CHAMPION_AREA                                 = 10002;//打入X次东西部决赛
    const SUBTYPE_SEASON_REGULAR_FINISH_ENTIRE                  = 10003; //完成X次完整的赛季
    const SUBTYPE_MID_SEASON_FINISH_ENTIRE                      = 10004; //进入季中赛淘汰赛X次
    const SUBTYPE_SEASON_REVERSE_VICTORY                        = 10005; //完成X场10分逆转
    const SUBTYPE_SEASON_ABILITY_SMALL                          = 10006; //完成X场战力落后的胜利
    const SUBTYPE_SEASON_WIN_OVERTIME                           = 10007; //完成X次加时赛获胜
    const SUBTYPE_SEASON_PLAYOFF_SWEEPING                       = 10008; //完成X次季后赛横扫
    const SUBTYPE_SEASON_SINGLE_STREAK_WIN                      = 10009;//单赛季常规赛完成X次Y连胜
    const SUBTYPE_SEASON_LEVEL_UPGRADE                          = 10010; //完成X次赛季升段
    const SUBTYPE_SEASON_ALLSTAR_MEMBER                         = 10011; //我的球员进入X次全明星赛
    const SUBTYPE_BEST_TEAM                                     = 10012; //我的球员入选赛季最佳阵容
    const SUBTYPE_BEST_DEFENSE_TEAM                             = 10013; //我的球员入选赛季最佳防守阵容
    const SUBTYPE_SEASON_CARD_STRAIGHT_NUM                      = 10014; //单场比赛所有球员的正负值为正
    const SUBTYPE_SEASON_SINGLE_SCORE                           = 10015; //单场比赛得分超过XXX分
    const SUBTYPE_SEASON_SINGLE_HIT_TIMES                       = 10016; //单场比赛命中XX个投篮
    const SUBTYPE_SEASON_SINGLE_SHOOT_TIMES                     = 10017; //单场比赛出手XX个投篮
    const SUBTYPE_SEASON_SINGLE_FREE_THROW_HIT_TIMES            = 10018; //单场比赛命中XX个罚球
    const SUBTYPE_SEASON_SINGLE_FREE_THROW_TIMES                = 10019; //单场比赛出手XX个罚球
    const SUBTYPE_SEASON_SINGLE_THREE_POINTS_HIT_TIMES          = 10020; //单场比赛命中XX个三分
    const SUBTYPE_SEASON_SINGLE_THREE_POINTS_TIMES              = 10021; //单场比赛出手XX个三分
    const SUBTYPE_SEASON_SINGLE_OFF_REBOUNDS_TIMES              = 10022; //单场比赛获得XX个前场篮板
    const SUBTYPE_SEASON_SINGLE_DEF_REBOUNDS_TIMES              = 10023; //单场比赛获得XX个后场篮板
    const SUBTYPE_SEASON_SINGLE_REBOUNDS_TIMES                  = 10024;//单场比赛获得XX个总篮板
    const SUBTYPE_SEASON_SINGLE_ASSISTS_TIMES                   = 10025;//单场比赛获得XX个助攻
    const SUBTYPE_SEASON_SINGLE_STEALS_TIMES                    = 10026;//单场比赛获得XX个抢断
    const SUBTYPE_SEASON_SINGLE_BLOCKS_TIMES                    = 10027;//单场比赛获得XX个封盖
    const SUBTYPE_SEASON_SINGLE_ALLOW_OUTSCORE                  = 10028;//单场比赛中全场未曾落后过并获得胜利
    const SUBTYPE_SEASON_SINGLE_HIT_RATE                        = 10029;//单场比赛投篮命中率达到XX%
    const SUBTYPE_SEASON_SINGLE_THREE_POINTS_RATE               = 10030;//单场比赛三分命中率达到XX%
    const SUBTYPE_SEASON_SINGLE_SUBSTITUTE_TOTAL_POINTS         = 10031;//单场比赛替补得分达到XX分
    const SUBTYPE_SEASON_SINGLE_FREE_THROW_RATE                 = 10032;//单场比赛罚球命中率达到X%
    const SUBTYPE_SEASON_SINGLE_FAST_ATTACK_SCORE               = 10033;//单场比赛快攻得分达到XX分
    const SUBTYPE_SEASON_SINGLE_SECOND_ATTACK_SCORE             = 10034;//单场比赛二次进攻得分达到XX分
    const SUBTYPE_SEASON_SINGLE_USE_ERROR_SCORE                 = 10035;//单场比赛利用失误得分达到XX分
    const SUBTYPE_SEASON_SINGLE_INNERSIDE_SCORE                 = 10036;//单场比赛内线得分达到XX分
    const SUBTYPE_SEASON_SINGLE_OPPONENT_TURN_OVER_TIMES        = 10037;//单场比赛造成对方XX次失误
    const SUBTYPE_SEASON_SINGLE_OPPONENT_FOUL_TIMES             = 10038;//单场比赛造成对方XX次犯规
    const SUBTYPE_SEASON_SINGLE_MAX_AHEAD                       = 10039;//单场比赛最大领先分数达到XX
    const SUBTYPE_SEASON_SINGLE_ALL_PERIOD_POINTS_BIG           = 10040;//单场比赛每节得分都比对手高
    const SUBTYPE_SEASON_SINGLE_REBOUNDS_TIMES_TEN              = 10042;//单场比赛有X人篮板上双
    const SUBTYPE_SEASON_SINGLE_ASSISTS_TIMES_TEN               = 10043;//单场比赛有X人助攻上双
    const SUBTYPE_SEASON_SINGLE_MEMBER_TEN_NUM_2                = 10044;//单场比赛有X人获得两双
    const SUBTYPE_SEASON_SINGLE_MEMBER_TEN_NUM_3                = 10045;//单场比赛有X人获得三双
    const SUBTYPE_SEASON_SINGLE_MEMBER_TWO_POINTS_RATE          = 10046;//单场比赛有X人两分命中率达到Y
    const SUBTYPE_SEASON_SINGLE_MEMBER_THREE_POINTS_RATE        = 10047;//单场比赛有X人三分命中率达到Y
    const SUBTYPE_SEASON_SINGLE_MEMBER_FREE_THROW_RATE          = 10048;//单场比赛有X人罚球命中率达到Y
    const SUBTYPE_SEASON_SINGLE_MEMBER_TWO_POINTS_HIT           = 10049;//单场比赛有X人两分命中数达到Y个
    const SUBTYPE_SEASON_SINGLE_MEMBER_THREE_POINTS_HIT         = 10050;//单场比赛有X人三分命中数达到Y个
    const SUBTYPE_SEASON_SINGLE_MEMBER_FREE_THROW_HIT           = 10051;//单场比赛有X人罚球命中数达到Y个
    const SUBTYPE_SEASON_SINGLE_MEMBER_TURN_OVER_TIMES          = 10052;//单场比赛有X人失误次数达到Y个
    const SUBTYPE_SEASON_SINGLE_MEMBER_OFF_REBOUNDS_TIMES       = 10053;//单场比赛有X人前场篮板达到Y个
    const SUBTYPE_SEASON_SINGLE_MEMBER_DEF_REBOUNDS_TIMES       = 10054;//单场比赛有X人后场篮板达到Y个
    const SUBTYPE_SEASON_SINGLE_MEMBER_FOUL_TIMES               = 10055;//单场比赛有X人犯规次数达到Y个
    const SUBTYPE_SEASON_SINGLE_MEMBER_STEALS_TIMES             = 10056;//单场比赛有X人抢断达到Y
    const SUBTYPE_SEASON_SINGLE_MEMBER_BLOCKS_TIMES             = 10057;//单场比赛有X人封盖达到Y
    const SUBTYPE_SEASON_SINGLE_MINUTE_PLAYED_MAX               = 10058;//单场比赛有球员出场超过X分钟
    const SUBTYPE_SEASON_ALLSTAR_WIN                            = 10059; //全明星-获得全明星赛胜利X次
    const SUBTYPE_SEASON_COACH_BEST                             = 10060;//获得X次最佳教练
    const SUBTYPE_SEASON_CHAMPION                               = 10061; //获得X次赛季冠军
    const SUBTYPE_SEASON_MID_MEDAL                              = 10062; //获得X次季中赛冠军
    const SUBTYPE_SEASON_ALL_WIN                                = 10063;//完成X次赛季全胜
    const SUBTYPE_MID_SEASON_OVERALL_ALL_WIN                    = 10064;//完成X次季中赛全胜
    const SUBTYPE_SEASON_SINGLE_FINAL_HIT                       = 10065;//单场比赛投入绝杀球获胜
    const SUBTYPE_SEASON_SINGLE_WIN_POINTS                      = 10066;//单场比赛净胜对手X分
    const SUBTYPE_SEASON_SINGLE_TEN_NUM_ZERO                    = 10067;//单场比赛无人数据上双
    const SUBTYPE_SEASON_SINGLE_LEAD_TURN_TIMES                 = 10068;//单场比赛交替领先次数超过X次并获胜
    const SUBTYPE_SEASON_SINGLE_DRAW_TIMES                      = 10069;//单场比赛双方战平超过X次并获胜
    const SUBTYPE_SEASON_SINGLE_CUSTOM_180_RATE                 = 10070;//单场比赛3项命中率达到180俱乐部（50%-40%-90%）
    const SUBTYPE_SEASON_SINGLE_MAX_AHEAD_WIN                   = 10071;//单场比赛以全场最大的分差赢得比赛
    const SUBTYPE_SEASON_SINGLE_STEALS_BLOCKS_MIN               = 10072;//单场比赛抢断和盖帽次数都大于X次
    const SUBTYPE_SEASON_SINGLE_ZERO_FREE_THROW_AND_POINTS      = 10073;//单场比赛0罚球且得分大于XX分
    const SUBTYPE_SEASON_SINGLE_ZERO_TURN_OVER_AND_ASSISTS      = 10074;//单场比赛0失误的情况下助攻次数不小于XX次
    const SUBTYPE_SEASON_SINGLE_POINTS_REBOUNDS_MIN             = 10075;//单场比赛有球员得分和篮板达到双XX
    const SUBTYPE_SEASON_SINGLE_SCORE_BENCH_GREATER_MAIN        = 10076;//单场比赛替补球员得分大于主力得分
    const SUBTYPE_SEASON_SINGLE_POINTS_TIMES_TEN                = 10077;//单场比赛X名球员得分达到两位数
    const SUBTYPE_SEASON_SINGLE_CRITICAL_MOMENT_WIN             = 10079;//单场比赛进入关键时刻（最后5分钟分差5分以内）并获胜
    const SUBTYPE_SEASON_SINGLE_MEMBER_THREE_TERMS_HUNDRED_RATE = 10080; //球员-单场比赛1名球员三项命中都为100%
    const SUBTYPE_SEASON_SINGLE_MEMBER_SCORE_TIMES              = 10081;//单场比赛有X人得分超过YY分
    const SUBTYPE_SEASON_SINGLE_MEMBER_HIT_THREE_POINTS_MAX     = 10082; //球员-单场比赛命中超过XX个三分
    const SUBTYPE_SEASON_SINGLE_MEMBER_STRAIGHT_TIMES           = 10083; //球员-单场比赛有X人正负值达到+YY
    const SUBTYPE_SEASON_SINGLE_MEMBER_MAX_POINT                = 10084; //球员-单场比赛个人得分超过XX分
    const SUBTYPE_SEASON_MVP                                    = 10086; //我的球员获得赛季MVP
    const SUBTYPE_SEASON_ALLSTAR_MVP                            = 10087; //全明星-获得全明星MVP奖杯
    const SUBTYPE_KING_SCORE                                    = 10088; //获得得分王X次
    const SUBTYPE_KING_REBOUNDS                                 = 10089; //获得篮板王X次
    const SUBTYPE_KING_ASSISTS                                  = 10090; //获得助攻王X次
    const SUBTYPE_KING_STEALS                                   = 10091; //获得抢断王X次
    const SUBTYPE_KING_BLOCKS                                   = 10092; //获得盖帽王X次
    const SUBTYPE_KING_THREE_SCORE                              = 10093; //获得三分王X次
    const SUBTYPE_SEASON_AREA_MVP                               = 10094; //我的球员获得东西决MVP
    const SUBTYPE_SEASON_FMVP                                   = 10095; //我的球员获得FMVP
    const SUBTYPE_SEASON_MID_MVP                                = 10096; //获得季中赛MVP X次
    const SUBTYPE_SEASON_SINGLE_RATE_MIN_WIN                    = 10102;//单场比赛三项命中率低于XX并获胜
    const SUBTYPE_SEASON_SINGLE_RATE_MIN_OPPONENT_WIN           = 10103;//单场比赛三项命中率全部落后对手并取胜
    const SUBTYPE_SEASON_SINGLE_MEMBER_TEN_NUM_4                = 10104;//单场比赛有X人获得四双
    const SUBTYPE_SEASON_SINGLE_MEMBER_THREE_TERMS_RATE_MAX     = 10105;//单场比赛有球员三项命中率达到240%
    const SUBTYPE_ALL_TASK_FINISH                               = 10106;//完成所有足迹奖杯任务
    //const SUBTYPE_SEASON_SINGLE_MEMBER_TEN_NUM_5 = 49;//单场比赛有X人获得五双



    /** @var Model_Redis_Footprint $redis */
    private $redis;

    //静态数据
    public $staticConditionList = array();

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('Footprint');
    }

    /**
     * @desc 触发添加足迹
     * @param $playerId
     * @param $subtype
     * @param int $condition1
     * @param int $condition2
     * @param array $param
     * @return bool
     */
    public function triggerAddFootprint($playerId, $subtype, $condition1 = 0, $condition2 = 0, $param = array()){
        $playerSeason = Redis('Season')->getPlayerSeasonInfo($playerId, Model_User_Season::COMMON_TYPE, ['level']);
        //新手段位不触发足迹
        if (!empty($playerSeason['level']) && $playerSeason['level'] > 1) {
            //防止新手段位刚打完总决赛，淘汰或者夺冠后，此时段位变为了2
            if ($playerSeason['level'] == 2){
                $seasonTeamId = Redis('Season')->getPlayerSeasonTeam($playerId, Model_User_Season::COMMON_TYPE, tt_monday_date_format());
                if (!empty($seasonTeamId)){
                    //加入时的段位
                    $seasonTeamInfo = Redis('Season')->getSeasonTeamInfo($seasonTeamId, ['level']);
                    if (empty($seasonTeamInfo['level']) || $seasonTeamInfo['level'] < 2){
                        return false;
                    }
                }
            }
            $data = array(
                'player_id'  => $playerId,
                'subtype'    => $subtype,
                'condition1' => $condition1,
                'condition2' => $condition2,
                'param'      => $param,
            );
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'addFootprint', $data);
        }
    }

    /**
     * @desc 添加足迹
     * @param $playerId     int     玩家id
     * @param $subtype      int     子类型
     * @param $condition1   int     条件1
     * @param $condition2   int     条件2
     * @param array $param  array   参数
     * @return bool
     * @throws Exception
     */
    public function queueAddFootprint($playerId, $subtype, $condition1 = 0, $condition2 = 0, $param = array()){
        return $this->addFootprint($playerId, $subtype, $condition1, $condition2, $param);
    }

    /**
     * @desc 执行添加足迹
     * @param $playerId     int     玩家id
     * @param $subtype      int     子类型
     * @param $condition1   int     条件1
     * @param $condition2   int     条件2
     * @param array $param  array   参数 (num 默认为1, 条件add_num_type的值 == 2:必须传num; 3:必传is_success; 4:必传is_success和appoint_id;)
     * @return bool
     * @throws Exception
     */
    public function addFootprint($playerId, $subtype, $condition1 = 0, $condition2 = 0, $param = array()){
        if (empty($this->staticConditionList)){
            $this->staticConditionList = Static_Data::getFootprintConditionList();
        }

        //类型条件是否存在
        if (empty($this->staticConditionList[$subtype][$condition1][$condition2])){
            return true;
        }
        $staticFootprintInfo = $this->staticConditionList[$subtype][$condition1][$condition2];

        $playerFootprintSubTypeInfo = $this->redis->getPlayerFootprintSubTypeInfo($playerId, $subtype, $condition1, $condition2);
        $playerFootprintSubTypeInfo['max_num']    = !empty($playerFootprintSubTypeInfo['max_num']) ? $playerFootprintSubTypeInfo['max_num'] : 0;
        $playerFootprintSubTypeInfo['curr_num']   = !empty($playerFootprintSubTypeInfo['curr_num']) ? $playerFootprintSubTypeInfo['curr_num'] : 0;
        $playerFootprintSubTypeInfo['appoint_id'] = !empty($playerFootprintSubTypeInfo['appoint_id']) ? $playerFootprintSubTypeInfo['appoint_id'] : 0;

        $updateData = array();

        //本次新增数值
        $addNum = !empty($param['num']) ? $param['num'] : 1;
        switch ($staticFootprintInfo['add_num_type']){
            case self::ADD_NUM_TYPE_ACCUMULATION:
                //数据累加
                $updateData['max_num'] = $playerFootprintSubTypeInfo['max_num'] + $addNum;
                break;
            case self::ADD_NUM_TYPE_MAX:
                //数据记录最大值(比大小)
                if (!empty($param['num']) && $param['num'] > $playerFootprintSubTypeInfo['max_num']){
                    $updateData['max_num'] = $param['num'];
                }
                break;
            case self::ADD_NUM_TYPE_STREAK:
                //数据记录连续(连胜、连冠之类)
                if (!empty($param['is_success'])){//本次成功
                    $updateData['curr_num'] = $playerFootprintSubTypeInfo['curr_num'] + $addNum;
                }else{
                    $updateData['curr_num'] = 0;
                }

                //最大值
                if ($updateData['curr_num'] > $playerFootprintSubTypeInfo['max_num']){
                    $updateData['max_num'] = $updateData['curr_num'];
                }
                break;
            case self::ADD_NUM_TYPE_STREAK_APPOINT:
                //连续指定值(例如:用勇士连续夺冠之类)
                if (!empty($param['appoint_id'])){
                    $updateData['appoint_id'] = $param['appoint_id'];
                    if (!empty($param['is_success'])){//本次成功
                        //同球队夺冠
                        if ($param['appoint_id'] == $playerFootprintSubTypeInfo['appoint_id']){
                            $updateData['curr_num'] = $playerFootprintSubTypeInfo['curr_num'] + $addNum;
                        }else{//更换了球队，则重新从1开始计算
                            $updateData['curr_num'] = $addNum;
                        }
                    }else{
                        $updateData['curr_num'] = 0;
                    }

                    //最大值
                    if ($updateData['curr_num'] > $playerFootprintSubTypeInfo['max_num']){
                        $updateData['max_num'] = $updateData['curr_num'];
                    }
                }
                break;
            case self::ADD_NUM_TYPE_UNIQUE_APPOINT://不同数据去重(例如:不同球队冠军戒指X个)
                if (!empty($param['appoint_id'])){
                    $updateData['appoint_id'] = $param['appoint_id'];
                    $playerFootprintSubtypeUniqueInfo = $this->redis->getPlayerFootprintSubtypeUniqueInfo($playerId, $subtype, $param['appoint_id']);

                    $this->redis->setPlayerFootprintSubtypeUniqueInfo($playerId, $subtype, $param['appoint_id'], array('total_num' => 1), $this->playerExpireTime);
                    //从未获得
                    if (empty($playerFootprintSubtypeUniqueInfo['total_num'])){
                        //数据累加
                        $updateData['max_num'] = $playerFootprintSubTypeInfo['max_num'] + $addNum;
                    }
                }
                break;
            case self::ADD_NUM_TYPE_MIN:
                //数据记录最大值(比小)
                if (empty($playerFootprintSubTypeInfo['max_num']) || (!empty($param['num']) && $param['num'] < $playerFootprintSubTypeInfo['max_num'])){
                    $updateData['max_num'] = $param['num'];
                }
                break;
            case self::ADD_NUM_TYPE_CUSTOM:
                //数据记录自定义
                break;
        }

        //更新数据
        if (!empty($updateData)){
            $this->redis->setPlayerFootprintSubTypeInfo($playerId, $subtype, $condition1, $condition2, $updateData, $this->playerExpireTime);
            //更新足迹领奖状态
            $data = array(
                'player_id'    => $playerId,
                'footprint_id' => $staticFootprintInfo['id'],
                'report_id'    => !empty($param['report_id']) ? $param['report_id'] : 0
            );
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'updateFootprintStatus', $data);

            Redis()->commitMulti();
        }

        return true;
    }

    /**
     * @desc desc 更新足迹领奖状态
     * @param $playerId
     * @param $footprintId
     * @param $reportId
     * @return true
     * @throws Exception
     */
    public function queueUpdateFootprintStatus($playerId, $footprintId, $reportId){
        $playerFootprintArr = [];
        $currTime = tt_time();
        //获取足迹信息
        $staticFootprintInfo = Static_Data::getFootprintInfo($footprintId);
        if (!empty($staticFootprintInfo)){
            $playerFootprintSubTypeInfo = $this->redis->getPlayerFootprintSubTypeInfo($playerId, $staticFootprintInfo['subtype'], $staticFootprintInfo['condition1'], $staticFootprintInfo['condition2']);
            $playerFootprintSubTypeInfo['max_num'] = !empty($playerFootprintSubTypeInfo['max_num']) ? $playerFootprintSubTypeInfo['max_num'] : 0;

            $staticTaskList = Static_Data::getFootprintTaskListByFootprintId($footprintId);
            if (!empty($staticTaskList)){
                foreach ($staticTaskList as $staticTaskRow){
                    //获取足迹任务信息
                    $staticTaskInfo = Static_Data::getFootprintTaskInfo($staticTaskRow['id']);
                    //获取玩家足迹领奖信息
                    $playerFootprintTaskInfo = $this->redis->getPlayerFootprintTaskInfo($playerId, $staticTaskInfo['id'], ['gain_reward_status']);

                    //是否满足条件
                    $isAllow = 0;
                    //比小
                    if ($staticFootprintInfo['add_num_type'] == self::ADD_NUM_TYPE_MIN){
                        if (!empty($playerFootprintSubTypeInfo['max_num']) && $playerFootprintSubTypeInfo['max_num'] < $staticTaskInfo['condition_num']){
                            $isAllow = 1;
                        }
                    }else{//比大
                        if ($playerFootprintSubTypeInfo['max_num'] >= $staticTaskInfo['condition_num']){
                            $isAllow = 1;
                        }
                    }

                    if (empty($playerFootprintTaskInfo['gain_reward_status']) && $isAllow){
                        //设置玩家足迹领奖信息
                        $this->redis->setPlayerFootprintTaskInfo($playerId, $staticTaskInfo['id'], ['gain_reward_status' => self::REWARD_STATUS_ALLOW_GAIN, 'achieve_time' => $currTime, 'report_id' => $reportId], $this->playerExpireTime);
                        //计数玩家玩家足迹信息
                        $this->redis->hIncrByPlayerFootprintInfo($playerId, $staticTaskInfo['game_type'], ['achieve_num' => 1, 'cup_'.$staticTaskInfo['cup_type'] => 1], $this->playerExpireTime);

                        //推送玩家
                        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, [
                            'footprint' => [
                                'id'       => $staticTaskInfo['id'],
                                'cup_type' => $staticTaskInfo['cup_type'],
                                'type'     => $staticTaskInfo['type'],
                                'title'    => $staticTaskInfo['title'],
                            ],
                        ], [$playerId]);

                        //加入登陆推送列表(玩家未在线下次登陆需要再次推送)
                        $this->redis->addPlayerFootprintNotifyList($playerId, $staticTaskInfo['id'], $currTime, $this->playerExpireTime);

                        //获取奖杯等数据
                        if (empty($playerFootprintArr[$staticTaskInfo['game_type']])){
                            $playerFootprintArr[$staticTaskInfo['game_type']] = $this->redis->getPlayerFootprintInfo($playerId, $staticTaskInfo['game_type']);
                        }

                        //重新计算奖杯等数据，排行榜使用
                        if (empty($playerFootprintArr[$staticTaskInfo['game_type']]['cup_'.$staticTaskInfo['cup_type']])){
                            $playerFootprintArr[$staticTaskInfo['game_type']]['cup_'.$staticTaskInfo['cup_type']] = 1;
                        }else{
                            $playerFootprintArr[$staticTaskInfo['game_type']]['cup_'.$staticTaskInfo['cup_type']] += 1;
                        }

                        //计数总完成数量
                        if (empty($playerFootprintArr[$staticTaskInfo['game_type']]['achieve_num'])){
                            $playerFootprintArr[$staticTaskInfo['game_type']]['achieve_num'] = 1;
                        }else{
                            $playerFootprintArr[$staticTaskInfo['game_type']]['achieve_num'] += 1;
                        }
                        //计数足迹信息
                        $this->redis->hIncrByFootprintInfo($this->serverId, $staticTaskInfo['game_type'], $staticTaskInfo['id'], ['achieve_num' => 1]);
                    }
                }
            }

            if (!empty($playerFootprintArr)){
                //获取配置信息
                $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FOOTPRINT, true);

                foreach ($playerFootprintArr as $gameType => $row){
                    $totalCupNum = 0;//总奖杯数
                    $totalCupPoint = 0;//总积分
                    foreach (self::CUP_TYPE_LIST as $cupType){
                        if (!empty($row['cup_'.$cupType])){
                            $totalCupNum += $row['cup_'.$cupType];
                            $totalCupPoint += $row['cup_'.$cupType]*$config['cup_type'][$cupType]['point'];
                        }
                    }

                    //设置足迹分数
                    $this->redis->setPlayerFootprintInfo($playerId, $gameType, ['point' => $totalCupPoint], $this->playerExpireTime);

                    //排行榜
                    $rankScore =  (int)(sprintf("%04d", $totalCupNum).sprintf("%07d", $totalCupPoint)) + tt_rank_decimal(tt_time());
                    $this->redis->addPlayerFootprintList($this->serverId, $gameType, $playerId, $rankScore);

                    //所有任务都完成
                    $staticTaskList = Static_Data::getFootprintTaskList($gameType);
                    if (!empty($row['achieve_num']) && $row['achieve_num'] >= (count($staticTaskList)-1)){
                        if (empty($this->staticConditionList)){
                            $this->staticConditionList = Static_Data::getFootprintConditionList();
                        }
                        $staticFootprintInfo = $this->staticConditionList[self::SUBTYPE_ALL_TASK_FINISH][0][0];

                        $staticTaskList = Static_Data::getFootprintTaskListByFootprintId($staticFootprintInfo['id']);
                        if (!empty($staticTaskList[0]['id'])) {
                            $playerFootprintTaskInfo = $this->redis->getPlayerFootprintTaskInfo($playerId, $staticTaskList[0]['id'], ['gain_reward_status']);
                            if (empty($playerFootprintTaskInfo['gain_reward_status'])){
                                $this->triggerAddFootprint($playerId, self::SUBTYPE_ALL_TASK_FINISH);
                            }
                        }
                    }
                }

                //更新红点
                M('User_Flag')->triggerFlag($this->uid, 'footprint');
            }
            Redis()->commitMulti();
        }
        return true;
    }

    /**
     * @desc 获取首页信息
     * @param $gameType
     * @return array
     * @throws Exception
     */
    public function getIndexInfo($gameType){
        //获取玩家数量(不包含新手)
        $playerNum = Redis('Player')->getPlayerNumberExceptNew($this->serverId);

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FOOTPRINT, true);

        $currTime = tt_time();

        //获取奖杯信息
        $playerFootprintInfo = $this->redis->getPlayerFootprintInfo($this->uid, $gameType);
        $reserveReportIds = !empty($playerFootprintInfo['reserve_report_ids']) ? json_decode($playerFootprintInfo['reserve_report_ids'], true) : [];

        $taskList = [];
        $staticTaskList = Static_Data::getFootprintTaskList($gameType);
        if (!empty($staticTaskList)){
            foreach ($staticTaskList as $staticTaskRow){
                $staticTaskInfo = Static_Data::getFootprintTaskInfo($staticTaskRow['id']);
                $row = array(
                    'id'                   => $staticTaskInfo['id'],
                    'cup_type'             => $staticTaskInfo['cup_type'],
                    'type'                 => 0,
                    'title'                => '',
                    'gain_reward_status'   => 0,
                    'achieve_time'         => 0,
                    'achieve_rate'         => 0,
                    'report_id'            => 0,
                    'reward_list'          => [],
                    'is_allow_view_report' => 0,
                    'sort'                 => $staticTaskInfo['sort'],
                    'no'                   => $staticTaskInfo['no'],
                    'report_end_time'      => 0
                );

                //获取玩家足迹领奖信息
                $playerFootprintTaskInfo = $this->redis->getPlayerFootprintTaskInfo($this->uid, $staticTaskInfo['id'], ['gain_reward_status', 'unlock_time', 'achieve_time', 'report_id']);
                $playerFootprintTaskInfo['gain_reward_status'] = intval($playerFootprintTaskInfo['gain_reward_status']);
                $row['gain_reward_status'] = $playerFootprintTaskInfo['gain_reward_status'];
                $row['achieve_time'] = !empty($playerFootprintTaskInfo['achieve_time']) ? $playerFootprintTaskInfo['achieve_time'] : 0;
                //显示任务
                if ($staticTaskInfo['cup_type'] == self::CUP_TYPE_4 || in_array($playerFootprintTaskInfo['gain_reward_status'], [self::REWARD_STATUS_ALLOW_GAIN,self::REWARD_STATUS_HAS_GAIN]) || !empty($playerFootprintTaskInfo['unlock_time'])){
                    $row['type'] = $staticTaskInfo['type'];
                    $row['title'] = $staticTaskInfo['title'];
                    $row['report_id'] = !empty($playerFootprintTaskInfo['report_id']) ? $playerFootprintTaskInfo['report_id'] : 0;
                }

                //达成百分比
                $footprintInfo = $this->redis->getFootprintInfo($this->serverId, $gameType, $staticTaskInfo['id'], ['achieve_num']);
                $footprintInfo['achieve_num'] = !empty($footprintInfo['achieve_num']) ? $footprintInfo['achieve_num'] : 0;
                if (!empty($footprintInfo['achieve_num']) && !empty($playerNum)){
                    $row['achieve_rate'] = floatval(bcmul(bcdiv($footprintInfo['achieve_num'], $playerNum , 4), 100, 1));
                    if ($row['achieve_rate'] > 100){
                        $row['achieve_rate'] = 100;
                    }
                }

                if (!empty($staticTaskInfo['reward_detail_id'])){
                    //获取奖励奖品
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticTaskInfo['reward_detail_id']);
                    if (!empty($rewardDetailInfo)){
                        $row['reward_list'] = tt_get_view_rewards($rewardDetailInfo['awards']);
                    }
                }

                //是否允许查看战报
                if (in_array($playerFootprintTaskInfo['report_id'], $reserveReportIds)){//已操作过永久保留
                    $row['is_allow_view_report'] = 1;
                    $row['report_end_time'] = -1;
                }else{
                    if (!empty($playerFootprintTaskInfo['report_id']) && !empty($playerFootprintTaskInfo['achieve_time'])){
                        if ($currTime <= ($playerFootprintTaskInfo['achieve_time'] + $config['report_hours']*3600)){
                            $row['is_allow_view_report'] = 1;
                            $row['report_end_time'] = $playerFootprintTaskInfo['achieve_time'] + $config['report_hours']*3600;
                        }
                    }
                }

                $taskList[] = $row;
            }
        }

        $playerFootprintInfo['total_cup_num'] = count($staticTaskList);
        $playerFootprintInfo['achieve_num'] = !empty($playerFootprintInfo['achieve_num']) ? $playerFootprintInfo['achieve_num'] : 0;
        //收集总进度
        $playerFootprintInfo['achieve_rate'] = floatval(bcmul(bcdiv($playerFootprintInfo['achieve_num'], $playerFootprintInfo['total_cup_num'] , 4), 100, 1));

        $targetInfo = $this->getCupTaskList($gameType, 1);
        if (!empty($targetInfo)){
            $targetInfo['has_num'] = $playerFootprintInfo['achieve_num'];
            unset($targetInfo['id'], $targetInfo['reward_list']);
        }

        //奖杯数
        foreach (self::CUP_TYPE_LIST as $cupType){
            $playerFootprintInfo['cup_'.$cupType] = !empty($playerFootprintInfo['cup_'.$cupType]) ? $playerFootprintInfo['cup_'.$cupType] : 0;
        }

        //获取配置信息
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FOOTPRINT, true);

        //解锁消耗
        $cupTypeUnlockArr = [];
        foreach ($config['cup_type'] as $cupTypeValue => $cupTypeRow){
            $cupTypeUnlockArr[$cupTypeValue] = ['cost_type' => $cupTypeRow['cost_type'], 'cost_num' => $cupTypeRow['cost_num']];
        }

        //奖杯类型数量
        $cupTypeList = Static_Data::getFootprintTaskCupTypeList($gameType);

        return array(
            'list'                  => $taskList,
            'target_info'           => $targetInfo,
            'player_footprint_info' => $playerFootprintInfo,
            'cup_type_unlock_list'  => $cupTypeUnlockArr,
            'cup_type_list'         => $cupTypeList,
            'reserve_cost_info'     => $config['reserve']
        );
    }

    /**
     * @desc 解锁任务
     * @param $taskId int 任务id
     * @return mixed
     * @throws Exception
     */
    public function unlockTask($taskId){
        $this->addLock();

        //获取任务信息
        $staticTaskInfo = Static_Data::getFootprintTaskInfo($taskId);
        if (empty($staticTaskInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //白金不需要解锁
        if ($staticTaskInfo['cup_type'] == self::CUP_TYPE_4){
            E(Constant_Status::CONFIG_ERROR);
        }
        $cupType = $staticTaskInfo['cup_type'];

        //获取玩家任务信息
        $playerFootprintTaskInfo = $this->redis->getPlayerFootprintTaskInfo($this->uid, $taskId);
        //是否已领奖
        if (!empty($playerFootprintTaskInfo['gain_reward_time'])){
            E(Constant_Status::CARD_BOOK_TASK_REWARD_HAS_GIAN);
        }

        //任务已完成或已解锁
        if (!empty($playerFootprintTaskInfo['gain_reward_status']) || !empty($playerFootprintTaskInfo['unlock_time'])){
            E(Constant_Status::PARAM_ERROR);
        }

        //获取配置信息
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FOOTPRINT, true);

        //--1.设置玩家领奖信息
        $this->redis->setPlayerFootprintTaskInfo($this->uid, $taskId, array('unlock_time' => tt_time()), $this->playerExpireTime);

        //--2.消耗资源
        $exchange = array();
        //抵扣
        tt_cost_to_exchange(array(array($config['cup_type'][$cupType]['cost_type'], 0, $config['cup_type'][$cupType]['cost_num'])), $exchange);
        $exchangeRes = M('User_Player')->exchange($exchange);

        $result = array(
            'exchange'   => $exchangeRes,
        );

        return $result;
    }

    /**
     * @desc 领取任务奖励
     * @param $taskId int 任务id
     * @return mixed
     * @throws Exception
     */
    public function gainTaskReward($taskId){
        $this->addLock();

        //获取任务信息
        $staticTaskInfo = Static_Data::getFootprintTaskInfo($taskId);
        if (empty($staticTaskInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        if (empty($staticTaskInfo['reward_detail_id'])){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取奖励奖品
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticTaskInfo['reward_detail_id']);
        if (empty($rewardDetailInfo)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取玩家任务信息
        $playerFootprintTaskInfo = $this->redis->getPlayerFootprintTaskInfo($this->uid, $taskId);
        //是否已领奖
        if (!empty($playerFootprintTaskInfo['gain_reward_time'])){
            E(Constant_Status::CARD_BOOK_TASK_REWARD_HAS_GIAN);
        }

        if (empty($playerFootprintTaskInfo['gain_reward_status']) || $playerFootprintTaskInfo['gain_reward_status'] != self::REWARD_STATUS_ALLOW_GAIN){
            E(Constant_Status::CARD_BOOK_TASK_REWARD_NOT_ENOUGH);
        }

        //--1.设置玩家领奖信息
        $this->redis->setPlayerFootprintTaskInfo($this->uid, $taskId, array('gain_reward_time' => tt_time(), 'gain_reward_status' => self::REWARD_STATUS_HAS_GAIN), $this->playerExpireTime);

        //--2.领取奖励
        $exchange = array();
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeRes = M('User_Player')->exchange($exchange);

        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'footprint');

        $result = array(
            'exchange'   => $exchangeRes,
        );

        return $result;
    }

    /**
     * @desc 获取奖杯任务列表
     * @param $gameType
     * @param $isReturnFlag
     * @return array|array[]|int
     * @throws Exception
     */
    public function getCupTaskList($gameType, $isReturnFlag=0){

        //获取奖杯信息
        $playerFootprintInfo = $this->redis->getPlayerFootprintInfo($this->uid, $gameType);
        $playerFootprintInfo['achieve_num'] = !empty($playerFootprintInfo['achieve_num']) ? $playerFootprintInfo['achieve_num'] : 0;

        //获取任务列表
        $staticTaskList = Static_Data::getFootprintCupTaskList($gameType);

        $returnTaskInfo = array();

        $list = array();
        if (!empty($staticTaskList)){
            foreach ($staticTaskList as $staticTaskRow){

                //获取卡册任务信息
                $staticTaskInfo = Static_Data::getFootprintCupTaskInfo($staticTaskRow['id']);

                $info = array('id' => $staticTaskRow['id'], 'condition_num' => $staticTaskInfo['num'],'reward_list' => array(), 'status' =>  self::REWARD_STATUS_NOT_LIMIT);

                if (!empty($staticTaskInfo['reward_detail_id'])){
                    //获取奖励奖品
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticTaskInfo['reward_detail_id']);
                    if (!empty($rewardDetailInfo)){
                        $info['reward_list'] = tt_get_view_rewards($rewardDetailInfo['awards']);
                    }
                }

                if ($playerFootprintInfo['achieve_num'] >= $staticTaskInfo['num']){
                    //可领取
                    $info['status'] = self::REWARD_STATUS_ALLOW_GAIN;

                    //获取玩家任务信息
                    $playerCardBookTaskInfo = $this->redis->getPlayerFootprintCupTaskInfo($this->uid, $staticTaskRow['id']);
                    if (!empty($playerCardBookTaskInfo['gain_reward_time'])){
                        //已领取
                        $info['status'] = self::REWARD_STATUS_HAS_GAIN;
                    }
                }

                //返回领奖状态
                if (!empty($isReturnFlag)){
                    if ($isReturnFlag == 1){
                        if (in_array($info['status'], [self::REWARD_STATUS_NOT_LIMIT, self::REWARD_STATUS_ALLOW_GAIN])){
                            return $info;
                        }
                        $returnTaskInfo = $info;
                    }else{
                        //红点(可领取)
                        if ($info['status'] == self::REWARD_STATUS_ALLOW_GAIN){
                            return 1;
                        }
                    }
                }

                $list[] = $info;
            }
        }

        //返回领奖状态
        if (!empty($isReturnFlag)){
            if ($isReturnFlag == 1){
                return $returnTaskInfo;
            }else{
                return 0;
            }
        }

        return array('list' => $list);
    }

    /**
     * @desc 领取奖杯任务奖励
     * @param $taskId int 任务id
     * @return mixed
     * @throws Exception
     */
    public function gainCupTaskReward($taskId){
        $this->addLock();

        //获取任务信息
        $staticTaskInfo = Static_Data::getFootprintCupTaskInfo($taskId);
        if (empty($staticTaskInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        if (empty($staticTaskInfo['reward_detail_id'])){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取奖励奖品
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticTaskInfo['reward_detail_id']);
        if (empty($rewardDetailInfo)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取玩家任务信息
        $playerCardBookTaskInfo = $this->redis->getPlayerFootprintCupTaskInfo($this->uid, $taskId);
        //是否已领奖
        if (!empty($playerCardBookTaskInfo['gain_reward_time'])){
            E(Constant_Status::CARD_BOOK_TASK_REWARD_HAS_GIAN);
        }

        //获取奖杯信息
        $playerFootprintInfo = $this->redis->getPlayerFootprintInfo($this->uid, $staticTaskInfo['game_type']);
        $playerFootprintInfo['achieve_num'] = !empty($playerFootprintInfo['achieve_num']) ? $playerFootprintInfo['achieve_num'] : 0;

        //是否满足条件
        if ($playerFootprintInfo['achieve_num'] < $staticTaskInfo['num']){
            E(Constant_Status::CARD_BOOK_TASK_REWARD_NOT_ENOUGH);
        }

        //--1.设置玩家领奖信息
        $this->redis->setPlayerFootprintCupTaskInfo($this->uid, $taskId, array('gain_reward_time' => tt_time()), $this->playerExpireTime);

        //--2.领取奖励
        $exchange = array();
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeRes = M('User_Player')->exchange($exchange);

        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'footprint');

        $result = array(
            'exchange'   => $exchangeRes,
        );

        return $result;
    }

    /**
     * @desc 获取足迹排行榜
     * @param $gameType
     * @param $offset
     * @param $limit
     * @return array
     * @throws Exception
     */
    public function getRankList($gameType, $offset, $limit){
        $myRankInfo = array();
        //获取足迹排行榜
        $playerFootprintList = $this->redis->getPlayerFootprintList($this->serverId, $gameType, $offset, $offset + $limit - 1);

        $list = array();
        if($playerFootprintList){
            $rank = 1;
            foreach($playerFootprintList as $playerId){
                //格式玩家足迹排行榜信息
                $row = $this->_formatPlayerRankInfo($playerId, $gameType, $rank);

                $list[] = $row;

                if ($this->uid == $playerId){
                    $myRankInfo = $row;
                }
                $rank++;
            }
        }

        if(empty($myRankInfo)){
            //格式玩家足迹排行榜信息
            $myRankInfo = $this->_formatPlayerRankInfo($this->uid, $gameType, 0);
        }

        $result = array(
            'list'         => $list,
            'my_rank_info' => $myRankInfo
        );

        return $result;
    }

    /**
     * @desc 格式玩家足迹排行榜信息
     * @param $playerId
     * @param $rank
     * @return array
     */
    private function _formatPlayerRankInfo($playerId, $gameType, $rank){
        //玩家信息
        $itemPlayerInfo = M('User_Fight')->showPlayerInfo($playerId, Model_User_Lineup::LINEUP_TYPE_SEASON);

        //获取玩家足迹信息
        $playerFootprintInfo = $this->redis->getPlayerFootprintInfo($playerId, $gameType);
        $playerFootprintInfo['achieve_num'] = !empty($playerFootprintInfo['achieve_num']) ? $playerFootprintInfo['achieve_num'] : 0;

        $myRankInfo = array(
            'detail_info' => $itemPlayerInfo,
            'rank'        => $rank,
            'cup_num'     => $playerFootprintInfo['achieve_num'],
            'point'       => !empty($playerFootprintInfo['point']) ? $playerFootprintInfo['point'] : 0
        );

        return $myRankInfo;
    }

    /**
     * @desc 计算本服除新手段位的玩家数
     * @return bool
     */
    public function cronStatServerPlayerNum(){
        $serverList = Static_Data::getServerList();
        if (!empty($serverList)){
            foreach ($serverList as $server){
                $list = Dao('Game_Player')->querySql("SELECT count(*) as total_num FROM player_season ps left join player p on ps.player_id = p.id WHERE p.server_id = ? and  ps.type = ? and ps.max_level > ?", [$server['id'], Model_User_Season::COMMON_TYPE, 1]);

                //设置玩家数量(不包含新手)
                Redis('Player')->setPlayerNumberExceptNew($server['id'], intval($list[0]['total_num']));
                Redis()->commitMulti();
            }
        }
        return true;
    }

    /**
     * @desc 足迹通知已读
     * @param $idStr
     * @return true
     */
    public function readNotify($idStr){
        $idArr = explode(',', $idStr);
        if (!empty($idArr)){
            foreach ($idArr as $id){
                $this->redis->remPlayerFootprintNotifyList($this->uid, $id);
            }
        }
        return true;
    }

    /**
     * @desc 足迹达成通知(登陆)
     * @param $playerId
     */
    public function triggerSendNotify($playerId){
        $data = array(
            'player_id'  => $playerId,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'loginFootprintSendNotify', $data);
    }

    /**
     * @desc 执行足迹达成通知
     * @param $playerId
     * @return true
     * @throws Exception
     */
    public function queueLoginFootprintSendNotify($playerId){
        //获取玩家足迹达成推送列表
        $playerFootprintNotifyList = $this->redis->getPlayerFootprintNotifyList($playerId);
        if (!empty($playerFootprintNotifyList)){
            foreach ($playerFootprintNotifyList as $taskId){
                $staticTaskInfo = Static_Data::getFootprintTaskInfo($taskId);
                if (!empty($staticTaskInfo)){
                    //推送玩家
                    M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, [
                        'footprint' => [
                            'id'       => $staticTaskInfo['id'],
                            'cup_type' => $staticTaskInfo['cup_type'],
                            'type'     => $staticTaskInfo['type'],
                            'title'    => $staticTaskInfo['title'],
                        ],
                    ], [$playerId]);
                    Redis()->commitMulti();
                }
            }
        }
        return true;
    }

    /**
     * @desc 保留战报
     * @param $taskId
     * @return array
     * @throws Exception
     */
    public function reserveReport($taskId){
        $this->addLock();

        //获取足迹任务信息
        $staticTaskInfo = Static_Data::getFootprintTaskInfo($taskId);
        if (empty($staticTaskInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //是否已经达成
        $playerFootprintTaskInfo = $this->redis->getPlayerFootprintTaskInfo($this->uid, $taskId, ['achieve_time', 'report_id']);
        if (empty($playerFootprintTaskInfo['achieve_time'])){
            E(Constant_Status::FOOTPRINT_TASK_NOT_ACHIEVE);
        }
        if (empty($playerFootprintTaskInfo['report_id'])){
            E(Constant_Status::FOOTPRINT_TASK_NO_REPORT);
        }

        //是否已经保留
        $playerFootprintInfo = $this->redis->getPlayerFootprintInfo($this->uid, $staticTaskInfo['game_type'], ['reserve_report_ids']);
        $reserveReportIds = !empty($playerFootprintInfo['reserve_report_ids']) ? json_decode($playerFootprintInfo['reserve_report_ids'], true) : [];
        if (in_array($playerFootprintTaskInfo['report_id'], $reserveReportIds)){
            E(Constant_Status::FOOTPRINT_TASK_REPORT_HAS_RESERVE);
        }

        $currTime = tt_time();
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FOOTPRINT, true);
        //是否在可保留时间范围内
        if ($currTime > ($playerFootprintTaskInfo['achieve_time'] + $config['report_hours']*3600)){
            E(Constant_Status::FOOTPRINT_TASK_REPORT_IS_EXPIRE_RESERVE);
        }

        //获取战报
        $fightReport = Redis('FightReport')->getFightReport($playerFootprintTaskInfo['report_id'], ['end_time', 'period', 'scores', 'host', 'guest', 'match_live']);
        if (empty($fightReport['period'])){
            E(Constant_Status::FOOTPRINT_TASK_REPORT_IS_EXPIRE_RESERVE);
        }

        $exchange = [];
        //抵扣
        tt_cost_to_exchange(array(array($config['reserve']['cost_type'], 0, $config['reserve']['cost_num'])), $exchange);
        $exchangeRes = M('User_Player')->exchange($exchange);

        //触发保存战报队列
        $data = array(
            'player_id' => $this->uid,
            'report_id' => $playerFootprintTaskInfo['report_id'],
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $this->uid, 'fightReportVip', $data);

        //保留战报
        $reserveReportIds[] = $playerFootprintTaskInfo['report_id'];
        $this->redis->setPlayerFootprintInfo($this->uid, $staticTaskInfo['game_type'], ['reserve_report_ids' => json_encode($reserveReportIds)], $this->playerExpireTime);

        $result = array(
            'exchange'   => $exchangeRes,
        );

        return $result;
    }

    /**
     * @desc 更新红点
     * @return array
     * @throws Exception
     */
    public function queueUpdateFlag(){
        $data = array(
            'cup' => 0,
            'task' => 0,
        );

        $gameType = 1;
        //获取奖杯奖励红点
        $data['cup'] = $this->getCupTaskList($gameType, 2);

        //获取任务奖励红点
        $staticTaskList = Static_Data::getFootprintTaskList($gameType);
        if (!empty($staticTaskList)){
            foreach ($staticTaskList as $staticTaskRow){
                //获取玩家足迹领奖信息
                $playerFootprintTaskInfo = $this->redis->getPlayerFootprintTaskInfo($this->uid, $staticTaskRow['id'], ['gain_reward_status']);
                if (!empty($playerFootprintTaskInfo['gain_reward_status']) && $playerFootprintTaskInfo['gain_reward_status'] == self::REWARD_STATUS_ALLOW_GAIN){
                    $data['task'] = 1;
                    break;
                }
            }
        }

        M('User_Flag')->setPlayerFlag(['footprint' => $data]);

        Redis()->commitMulti();

        return array('footprint' => $data);
    }
}

