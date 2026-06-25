<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Achievement.php
 * 摘    要: 成就逻辑层
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/05/27
 */

class Model_User_Achievement extends Model_User_Base {

    const ADD_NUM_TYPE_ACCUMULATION   = 1;//累加
    const ADD_NUM_TYPE_MAX            = 2;//记录最大值(比大小)
    const ADD_NUM_TYPE_STREAK         = 3;//连续(连胜、连冠之类)
    const ADD_NUM_TYPE_STREAK_APPOINT = 4;//连续指定值(例如:用勇士连续夺冠之类)
    const ADD_NUM_TYPE_UNIQUE_APPOINT = 5;//不同数据去重(例如:不同球队冠军戒指X个)
    const ADD_NUM_TYPE_CUSTOM         = 100;//自定义(需要新增代码)

    const TYPE_CAREER_HONOR_TIME = 1; //生涯-荣耀时刻
    const TYPE_CAREER_STAR_HONOR = 2; //生涯-球星荣誉
    const TYPE_CAREER_GROWING_UP = 3; //生涯-成长之路
    const TYPE_CAREER_COLLECT    = 4; //生涯-收集典藏
    const TYPE_SEASON_OVERALL    = 5; //赛季成就-总战绩
    const TYPE_SEASON_REGULAR    = 6; //赛季成就-常规赛
    const TYPE_SEASON_PLAYOFF    = 7; //赛季成就-季后赛
    const TYPE_SEASON_FINALS     = 8; //赛季成就-总决赛
    const TYPE_TEAM_SKIN         = 9; //球队球员皮肤
    const TYPE_SEASON_MID_OVERALL= 10; //赛季成就-季中赛-(总战绩 + 小组赛 + 淘汰赛)
    const TYPE_SEASON_ALLSTAR    = 11; //赛季成就-全明星
    const TYPE_TEAM_TRAIN        = 12; //密训成就

    //生涯类型
    const TYPE_CAREER_ACHIEVEMENT_LIST = array(
        self::TYPE_CAREER_HONOR_TIME,
        self::TYPE_CAREER_STAR_HONOR,
        self::TYPE_CAREER_GROWING_UP,
        self::TYPE_CAREER_COLLECT,
    );

    //荣耀时刻子类型
    const SUBTYPE_CHAMPION                       = 1001; //获得总冠军X次
    const SUBTYPE_CHAMPION_CONSECUTIVE           = 1002; //连续获得冠军X次
    const SUBTYPE_CHAMPION_CONSECUTIVE_TEAM      = 1003; //连续使用同球队获得X次冠军
    const SUBTYPE_BOSS_KILL                      = 1005; //击杀X次BOSS(未启用)
    const SUBTYPE_BOSS_CHALLENGE                 = 1006; //BOSS挑战X次(未启用)
    const SUBTYPE_NATION_CHAMPION                = 1007; //全国大赛X次冠军(未启用)
    const SUBTYPE_STAGE_THREE_STAR               = 1008; //挑战闯关达到X关(未启用)
    const SUBTYPE_CHAMPION_EAST                  = 1009; //获得东部分区冠军X次
    const SUBTYPE_CHAMPION_WEST                  = 1010; //获得西部分区冠军X次
    const SUBTYPE_POINT_RACE_SCORE               = 1011; //累计挑战赛获得X分
    const SUBTYPE_TOWER_LEVEL                    = 1012; //挑战爬塔最高层数达到X层(未启用)
    const SUBTYPE_PERSONAGE_BOSS_LEVEL           = 1013; //挑战个人BOSS达到X层(未启用)
    const SUBTYPE_POINT_RACE_CONSECUTIVE         = 1014; //累计挑战赛获胜X场连胜
    const SUBTYPE_PLAYER_LEVEL                   = 1015; //球队等级达到X级
    const SUBTYPE_STAGE                          = 1016; //征程通关第X章第X关
    const SUBTYPE_TOWER_FLOOR                    = 1017; //巅峰之路最高通关第X层
    const SUBTYPE_TOWER_STAR                     = 1018; //巅峰之路单周最高获得X星
    const SUBTYPE_BOSS_PERSONAL_NUM              = 1019; //击退X级个人bossY次
    const SUBTYPE_BOSS_PERSONAL_ENERGY           = 1020; //挑战个人boss消耗精力X点
    const SUBTYPE_BOSS_NUM                       = 1021; //挑战世界bossX次
    const SUBTYPE_BOSS_POPULARITY                = 1022; //获得世界boss人气值X
    const SUBTYPE_POINT_PINNACLE_SPORT_SCORE     = 1011; //累计巅峰竞技场获得X分

    //球星荣誉子类型
    const SUBTYPE_MVP                            = 2001; //获得MPV X次
    const SUBTYPE_KING_SCORE                     = 2002; //获得得分王X次
    const SUBTYPE_KING_REBOUNDS                  = 2003; //获得篮板王X次
    const SUBTYPE_KING_STEALS                    = 2004; //获得抢断王X次
    const SUBTYPE_KING_ASSISTS                   = 2005; //获得助攻王X次
    const SUBTYPE_KING_BLOCKS                    = 2006; //获得盖帽王X次
    const SUBTYPE_EAST_MVP                       = 2007; //获得东部MVPX次
    const SUBTYPE_WEST_MVP                       = 2008; //获得西部MVPX次
    const SUBTYPE_FMVP                           = 2009; //获得总决赛MVPX次

    const SUBTYPE_BEST_TEAM                      = 2011; //入选赛季最佳阵容X次
    const SUBTYPE_BEST_DEFENSE_TEAM              = 2012; //入选赛季最佳防守阵容X次
    const SUBTYPE_KING_THREE_SCORE               = 2013; //获得三分王X次
    const SUBTYPE_CHAMPION_RING                  = 2014; //不同球队冠军戒指X个
    const SUBTYPE_MID_MVP                        = 2015; //获得季中赛MVP X次
    const SUBTYPE_MID_BEST_TEAM                  = 2016; //获得季中赛最佳阵容 X次
    const SUBTYPE_MID_MEDAL                      = 2017; //获得季中赛冠军奖牌 X次

    //成长之路子类型
    const SUBTYPE_SEASON_LEVEL                   = 3001; //达到XX段位
    const SUBTYPE_ABILITY                        = 3002; //战力达到XX
    const SUBTYPE_CARD_QUALITY_STAR              = 3003; //指定品质卡升值X星    (condition1:卡牌品质,condition2:星数)
    const SUBTYPE_CARD_QUALITY_LEVEL             = 3004; //指定品质卡卡升值X级  (condition1:卡牌品质,condition2:等级)
    const SUBTYPE_CARD_QUALITY_ABILITY           = 3005; //指定品质卡战力达到X  (condition1:卡牌品质)

    const SUBTYPE_COACH_ABILITY                  = 3501; //教练组战力达到XX
    const SUBTYPE_COACH_BEST                     = 3502; //获得最佳教练X次
    const SUBTYPE_COACH_CARD_QUALITY_STAR        = 3503; //指定品质教练卡升值X星    (condition1:卡牌品质,condition2:星数)
    const SUBTYPE_COACH_CARD_QUALITY_LEVEL       = 3504; //指定品质教练卡升到X级  (condition1:卡牌品质,condition2:等级)
    const SUBTYPE_COACH_CARD_QUALITY_ABILITY     = 3505; //指定品质教练卡战力达到X  (condition1:卡牌品质)


    //收集典藏子类型
    const SUBTYPE_CARD_QUALITY_NUM               = 4001; //收集指定品质卡牌X张(同card_id算一张)
    const SUBTYPE_CARD_TEAM_NUM                  = 4002; //收集指定球队球员X张(同card_id算一张，例如:收集勇士球员X张)
    const SUBTYPE_COACH_CARD_QUALITY_NUM         = 4501; //收集指定品质教练卡牌X张(同card_id算一张)

    //赛季成就-总战绩
    const SUBTYPE_SEASON_OVERALL_FIGHT        = 5001; //参与总场次X场
    const SUBTYPE_SEASON_OVERALL_WIN          = 5002; //获得总胜场X场
    const SUBTYPE_SEASON_OVERALL_PLAYIN       = 5003; //参与附加赛X次
    const SUBTYPE_SEASON_OVERALL_WIN_STREAK   = 5004; //总连胜X场
    const SUBTYPE_SEASON_OVERALL_REBOUNDS     = 5005; //总X个篮板
    const SUBTYPE_SEASON_OVERALL_ASSISTS      = 5006; //总X个助攻
    const SUBTYPE_SEASON_OVERALL_STEALS       = 5007; //总X个抢断
    const SUBTYPE_SEASON_OVERALL_BLOCKS       = 5008; //总X个封盖
    const SUBTYPE_SEASON_OVERALL_THREE_POINTS = 5009; //总3分命中X个
    const SUBTYPE_SEASON_OVERALL_FREE_THROW   = 5010; //总罚球命中X个

    //赛季成就-常规赛
    const SUBTYPE_SEASON_REGULAR_WIN_SCORE           = 5101; //单场净胜X分
    const SUBTYPE_SEASON_REGULAR_SINGLE_SCORE        = 5102; //单场得X分
    const SUBTYPE_SEASON_REGULAR_WIN_STREAK          = 5103; //连胜X场(跨赛季)
    const SUBTYPE_SEASON_REGULAR_FINISH              = 5104; //完成X个赛季
    const SUBTYPE_SEASON_REGULAR_SINGLE_REBOUNDS     = 5105; //单场X个篮板
    const SUBTYPE_SEASON_REGULAR_SINGLE_ASSISTS      = 5106; //单场X个助攻
    const SUBTYPE_SEASON_REGULAR_SINGLE_STEALS       = 5107; //单场X个抢断
    const SUBTYPE_SEASON_REGULAR_SINGLE_BLOCKS       = 5108; //单场X个封盖
    const SUBTYPE_SEASON_REGULAR_SINGLE_THREE_POINTS = 5109; //单场3分命中X个
    const SUBTYPE_SEASON_REGULAR_SINGLE_FREE_THROW   = 5110; //单场罚球命中X个
    const SUBTYPE_SEASON_REGULAR_WIN                 = 5111; //获胜X场
    const SUBTYPE_SEASON_REGULAR_WIN_OVERTIME        = 5112; //加时获胜X场
    const SUBTYPE_SEASON_REGULAR_FIGHT               = 5113; //参与场次X场

    //赛季成就-季后赛
    const SUBTYPE_SEASON_PLAYOFF_WIN_SCORE           = 5201; //单场净胜X分
    const SUBTYPE_SEASON_PLAYOFF_SINGLE_SCORE        = 5202; //单场得X分
    const SUBTYPE_SEASON_PLAYOFF_WIN_STREAK          = 5203; //连胜X场(跨赛季)
    const SUBTYPE_SEASON_PLAYOFF_JOIN                = 5204; //进入季后赛X次
    const SUBTYPE_SEASON_PLAYOFF_SINGLE_REBOUNDS     = 5205; //单场X个篮板
    const SUBTYPE_SEASON_PLAYOFF_SINGLE_ASSISTS      = 5206; //单场X个助攻
    const SUBTYPE_SEASON_PLAYOFF_SINGLE_STEALS       = 5207; //单场X个抢断
    const SUBTYPE_SEASON_PLAYOFF_SINGLE_BLOCKS       = 5208; //单场X个封盖
    const SUBTYPE_SEASON_PLAYOFF_SINGLE_THREE_POINTS = 5209; //单场3分命中X个
    const SUBTYPE_SEASON_PLAYOFF_SINGLE_FREE_THROW   = 5210; //单场罚球命中X个
    const SUBTYPE_SEASON_PLAYOFF_AREA_SEMIFINAL      = 5211; //进入东西半决X次
    const SUBTYPE_SEASON_PLAYOFF_AREA_FINALS         = 5212; //进入东西决X次
    const SUBTYPE_SEASON_PLAYOFF_WIN                 = 5213; //获胜X场
    const SUBTYPE_SEASON_PLAYOFF_WIN_OVERTIME        = 5214; //加时获胜X场
    const SUBTYPE_SEASON_PLAYOFF_FIGHT               = 5215; //参与场次X场

    //赛季成就-总决赛
    const SUBTYPE_SEASON_FINALS_WIN_SCORE           = 5301; //单场净胜X分
    const SUBTYPE_SEASON_FINALS_SINGLE_SCORE        = 5302; //单场得X分
    const SUBTYPE_SEASON_FINALS_WIN_STREAK          = 5303; //连胜X场(跨赛季)
    const SUBTYPE_SEASON_FINALS_JOIN                = 5304; //进入总决赛X次
    const SUBTYPE_SEASON_FINALS_SINGLE_REBOUNDS     = 5305; //单场X个篮板
    const SUBTYPE_SEASON_FINALS_SINGLE_ASSISTS      = 5306; //单场X个助攻
    const SUBTYPE_SEASON_FINALS_SINGLE_STEALS       = 5307; //单场X个抢断
    const SUBTYPE_SEASON_FINALS_SINGLE_BLOCKS       = 5308; //单场X个封盖
    const SUBTYPE_SEASON_FINALS_SINGLE_THREE_POINTS = 5309; //单场3分命中X个
    const SUBTYPE_SEASON_FINALS_SINGLE_FREE_THROW   = 5310; //单场罚球命中X个
    const SUBTYPE_SEASON_FINALS_WIN                 = 5311; //获胜X场
    const SUBTYPE_SEASON_FINALS_WIN_OVERTIME        = 5312; //加时获胜X场
    const SUBTYPE_SEASON_FINALS_FIGHT               = 5313; //参与场次X场
    const SUBTYPE_SEASON_ALLSTAR_SQUAD              = 5314; //全明星-X名球员进入全明星候选名单
    const SUBTYPE_SEASON_ALLSTAR_WIN                = 5315; //全明星-获得全明星赛胜利X次
    const SUBTYPE_SEASON_ALLSTAR_MVP                = 5316; //全明星-获得全明星MVP奖杯
    const SUBTYPE_SEASON_ALLSTAR_NAME               = 5317; //全明星-举办全明星赛X次
    const SUBTYPE_SEASON_ALLSTAR_REBOUNDS           = 5318; //全明星-累计X个篮板
    const SUBTYPE_SEASON_ALLSTAR_ASSISTS            = 5319; //全明星-累计X个助攻
    const SUBTYPE_SEASON_ALLSTAR_STEALS             = 5320; //全明星-累计X个抢断
    const SUBTYPE_SEASON_ALLSTAR_BLOCKS             = 5321; //全明星-累汁X个封盖
    const SUBTYPE_SEASON_ALLSTAR_THREE_POINTS       = 5322; //全明星-累计3分命中X个
    const SUBTYPE_SEASON_ALLSTAR_FREE_THROW         = 5323; //全明星-累计罚球命中X个

    const SUBTYPE_TEAM_TRAIN_1                        = 5501; //密训积分
    const SUBTYPE_TEAM_TRAIN_2                        = 5502; //密训积分
    const SUBTYPE_TEAM_TRAIN_3                        = 5503; //密训积分
    const SUBTYPE_TEAM_TRAIN_4                        = 5504; //密训积分
    const SUBTYPE_TEAM_TRAIN_99                       = 5505; //密训总积分



    //球队皮肤
    const SUBTYPE_TEAM_SKIN                         = 9001; //获得球队皮肤


    //赛季成就-季中赛-总战绩
    const SUBTYPE_MID_SEASON_OVERALL_FIGHT        = 10001; //参与总场次X场
    const SUBTYPE_MID_SEASON_OVERALL_WIN          = 10002; //获得总胜场X场
    const SUBTYPE_MID_SEASON_OVERALL_WIN_STREAK   = 10003; //总连胜X场
    const SUBTYPE_MID_SEASON_OVERALL_REBOUNDS     = 10004; //总X个篮板
    const SUBTYPE_MID_SEASON_OVERALL_ASSISTS      = 10005; //总X个助攻
    const SUBTYPE_MID_SEASON_OVERALL_STEALS       = 10006; //总X个抢断
    const SUBTYPE_MID_SEASON_OVERALL_BLOCKS       = 10007; //总X个封盖
    const SUBTYPE_MID_SEASON_OVERALL_THREE_POINTS = 10008; //总3分命中X个
    const SUBTYPE_MID_SEASON_OVERALL_FREE_THROW   = 10009; //总罚球命中X个
    const SUBTYPE_MID_SEASON_OVERALL_ALL_WIN      = 10010; //季中赛全胜X次

    //赛季成就-季中赛-小组赛
    const SUBTYPE_MID_SEASON_REGULAR_WIN_SCORE           = 10011; //小组赛单场净胜X分
    const SUBTYPE_MID_SEASON_REGULAR_SINGLE_SCORE        = 10012; //小组赛单场得X分
    const SUBTYPE_MID_SEASON_REGULAR_WIN_STREAK          = 10013; //小组赛连胜X场(跨赛季)
    const SUBTYPE_MID_SEASON_REGULAR_SINGLE_REBOUNDS     = 10014; //小组赛单场X个篮板
    const SUBTYPE_MID_SEASON_REGULAR_SINGLE_ASSISTS      = 10015; //小组赛单场X个助攻
    const SUBTYPE_MID_SEASON_REGULAR_SINGLE_STEALS       = 10016; //小组赛单场X个抢断
    const SUBTYPE_MID_SEASON_REGULAR_SINGLE_BLOCKS       = 10017; //小组赛单场X个封盖
    const SUBTYPE_MID_SEASON_REGULAR_SINGLE_THREE_POINTS = 10018; //小组赛单场3分命中X个
    const SUBTYPE_MID_SEASON_REGULAR_SINGLE_FREE_THROW   = 10019; //小组赛单场罚球命中X个
    const SUBTYPE_MID_SEASON_REGULAR_WIN                 = 10020; //小组赛获胜X场
    const SUBTYPE_MID_SEASON_REGULAR_WIN_OVERTIME        = 10021; //小组赛加时获胜X场
    const SUBTYPE_MID_SEASON_REGULAR_FIGHT               = 10022; //小组赛参与场次X场
    const SUBTYPE_MID_SEASON_REGULAR_FIRST               = 10023; //小组赛第1名X次
    const SUBTYPE_MID_SEASON_REGULAR_EXTRA_PLAYOFF       = 10024; //外卡进入淘汰赛X次
    const SUBTYPE_MID_SEASON_REGULAR_ALL_WIN             = 10025; //小组赛全胜X次


    //赛季成就-季中赛-淘汰赛
    const SUBTYPE_MID_SEASON_PLAYOFF_WIN_SCORE           = 10026; //淘汰赛单场净胜X分
    const SUBTYPE_MID_SEASON_PLAYOFF_SINGLE_SCORE        = 10027; //淘汰赛单场得X分
    const SUBTYPE_MID_SEASON_PLAYOFF_WIN_STREAK          = 10028; //淘汰赛连胜X场(跨赛季)
    const SUBTYPE_MID_SEASON_PLAYOFF_JOIN                = 10029; //进入淘汰赛X次
    const SUBTYPE_MID_SEASON_PLAYOFF_SINGLE_REBOUNDS     = 10030; //淘汰赛单场X个篮板
    const SUBTYPE_MID_SEASON_PLAYOFF_SINGLE_ASSISTS      = 10031; //淘汰赛单场X个助攻
    const SUBTYPE_MID_SEASON_PLAYOFF_SINGLE_STEALS       = 10032; //淘汰赛单场X个抢断
    const SUBTYPE_MID_SEASON_PLAYOFF_SINGLE_BLOCKS       = 10033; //淘汰赛单场X个封盖
    const SUBTYPE_MID_SEASON_PLAYOFF_SINGLE_THREE_POINTS = 10034; //淘汰赛单场3分命中X个
    const SUBTYPE_MID_SEASON_PLAYOFF_SINGLE_FREE_THROW   = 10035; //淘汰赛单场罚球命中X个
    const SUBTYPE_MID_SEASON_PLAYOFF_FINAL               = 10036; //进入季中赛决赛X次
    const SUBTYPE_MID_SEASON_PLAYOFF_WIN                 = 10037; //淘汰赛获胜X场
    const SUBTYPE_MID_SEASON_PLAYOFF_WIN_OVERTIME        = 10038; //淘汰赛加时获胜X场
    const SUBTYPE_MID_SEASON_PLAYOFF_FIGHT               = 10039; //淘汰赛参与场次X场
    const SUBTYPE_MID_SEASON_PLAYOFF_FINAL_WIN_SCORE     = 10040; //季中赛决赛单场净胜X分
    const SUBTYPE_MID_SEASON_PLAYOFF_FINAL_SCORE         = 10041; //季中赛决赛单场得X分
    const SUBTYPE_MID_SEASON_PLAYOFF_FINAL_WIN_STREAK    = 10042; //季中赛决赛连胜X场(跨赛季)
    const SUBTYPE_MID_SEASON_PLAYOFF_FINAL_REBOUNDS      = 10043; //季中赛决赛X个篮板
    const SUBTYPE_MID_SEASON_PLAYOFF_FINAL_ASSISTS       = 10044; //季中赛决赛X个助攻
    const SUBTYPE_MID_SEASON_PLAYOFF_FINAL_STEALS        = 10045; //季中赛决赛X个抢断
    const SUBTYPE_MID_SEASON_PLAYOFF_FINAL_BLOCKS        = 10046; //季中赛决赛X个封盖
    const SUBTYPE_MID_SEASON_PLAYOFF_FINAL_THREE_POINTS  = 10047; //季中赛决赛3分命中X个
    const SUBTYPE_MID_SEASON_PLAYOFF_FINAL_FREE_THROW    = 10048; //季中赛决赛罚球命中X个
    const SUBTYPE_MID_SEASON_PLAYOFF_FINAL_WIN           = 10049; //季中赛决赛获胜冠军X次
    const SUBTYPE_MID_SEASON_PLAYOFF_FINAL_WIN_OVERTIME  = 10050; //季中赛决赛加时获胜X场


    /** @var Model_Redis_Achievement $redis */
    private $redis;

    //静态数据
    public $staticConditionList = array();

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('Achievement');
    }


    /**
     * @desc 获取玩家成就等级列表
     * @param $playerId
     * @return array
     */
    public function getPlayerLevelList($playerId = 0){
        $list = array();

        if(empty($playerId)) {
            $playerId = $this->uid;
        }
        foreach (array(self::TYPE_CAREER_HONOR_TIME, self::TYPE_CAREER_STAR_HONOR, self::TYPE_CAREER_GROWING_UP, self::TYPE_CAREER_COLLECT) as $type){
            $playerAchievementLevelInfo = $this->redis->getPlayerAchievementLevelInfo($playerId, $type);

            $list[] = array(
                'type'            => $type,
                'level'           => !empty($playerAchievementLevelInfo['level']) ? intval($playerAchievementLevelInfo['level']) : 0,
                'achievement_num' => !empty($playerAchievementLevelInfo['achievement_num']) ? intval($playerAchievementLevelInfo['achievement_num']) : 0,
            );
        }

        return $list;
    }

    /**
     * @desc 获取玩家成就等级列表
     * @param $playerId
     * @return array
     */
    public function getPlayerLevelListByDb($playerId = 0){
        $list = array();

        if(empty($playerId)) {
            $playerId = $this->uid;
        }
        foreach (array(self::TYPE_CAREER_HONOR_TIME, self::TYPE_CAREER_STAR_HONOR, self::TYPE_CAREER_GROWING_UP, self::TYPE_CAREER_COLLECT) as $type){

            $playerAchievementLevelInfo = Dao("Game_PlayerAchievementLevel")->find('player_id = ? AND `type` = ? ', array($playerId, $type), 'level, achievement_num');

            $list[] = array(
                'type'            => $type,
                'level'           => !empty($playerAchievementLevelInfo['level']) ? intval($playerAchievementLevelInfo['level']) : 0,
                'achievement_num' => !empty($playerAchievementLevelInfo['achievement_num']) ? intval($playerAchievementLevelInfo['achievement_num']) : 0,
            );
        }

        return $list;
    }

    /**
     * @desc 获取玩家成就列表(根据类型)
     * @param $type
     * @param $hasLevel int 是否需要返回等级
     * @return array
     * @throws Exception
     */
    public function getAchievementList($type, $hasLevel=0){
        $list = array();
        $levelInfo = array();

        //获取等级信息
        if (!empty($hasLevel)){
            $levelInfo = $this->_getLevelInfo($type);
        }

        $taskAchievementTypeList = Static_Data::getAchievementTaskTypeList($type);
        if (!empty($taskAchievementTypeList)){
            foreach ($taskAchievementTypeList as $taskAchievementTypeRow){
                $staticAchievementTaskList = Static_Data::getAchievementTaskTypeAchievementList($type, $taskAchievementTypeRow['achievement_id']);
                if (!empty($staticAchievementTaskList)){
                    foreach ($staticAchievementTaskList as $key => $staticAchievementTaskInfo){
                        //获取玩家成就领奖信息
                        $playerAchievementRewardInfo = $this->redis->getPlayerAchievementRewardInfo($this->uid, $staticAchievementTaskInfo['id']);

                        //获取成就信息
                        $staticAchievementInfo = Static_Data::getAchievementInfo($staticAchievementTaskInfo['achievement_id']);
                        if (empty($staticAchievementInfo)){
                            continue;
                        }

                        //获取玩家成就子类型信息
                        $playerAchievementSubTypeInfo = $this->redis->getPlayerAchievementSubTypeInfo($this->uid, $staticAchievementInfo['subtype'], $staticAchievementInfo['condition1'], $staticAchievementInfo['condition2']);
                        $playerAchievementSubTypeInfo['max_num'] = !empty($playerAchievementSubTypeInfo['max_num']) ? $playerAchievementSubTypeInfo['max_num'] : 0;

                        //最后一条无论是否领奖都显示
                        if ($key == (count($staticAchievementTaskList) - 1)){
                            $list[] = $this->_formatAchievementTaskInfo($staticAchievementTaskInfo, $playerAchievementSubTypeInfo, $playerAchievementRewardInfo);
                            break;
                        }

                        //已领取的不显示
                        if (!empty($playerAchievementRewardInfo['gain_reward_time'])){
                            continue;
                        }

                        //未达成或者已达成未领奖则显示此数据
                        if ($playerAchievementSubTypeInfo['max_num'] < $staticAchievementTaskInfo['condition_num'] || ($playerAchievementSubTypeInfo['max_num'] >= $staticAchievementTaskInfo['condition_num'] && empty($playerAchievementRewardInfo['gain_reward_time']))){
                            $list[] = $this->_formatAchievementTaskInfo($staticAchievementTaskInfo, $playerAchievementSubTypeInfo, $playerAchievementRewardInfo);
                            break;
                        }
                    }
                }
            }
        }

        return array('list' => $list, 'level_info' => $levelInfo);
    }

    /**
     * @desc 获取等级信息
     * @param $type
     * @return array|bool|int|string
     * @throws Exception
     */
    private function _getLevelInfo($type){
        //获取玩家成就类型信息
        $levelInfo                         = $this->redis->getPlayerAchievementLevelInfo($this->uid, $type);
        $levelInfo['level']                = !empty($levelInfo['level']) ? $levelInfo['level'] : 0;
        $levelInfo['last_reward_level']    = !empty($levelInfo['last_reward_level']) ? $levelInfo['last_reward_level'] : 0;
        $levelInfo['achievement_num']      = !empty($levelInfo['achievement_num']) ? $levelInfo['achievement_num'] : 0;
        $levelInfo['next_level_achievement_num'] = 0;//下一等级需要的成就点数
        $levelInfo['curr_level_achievement_num'] = 0;//当前等级需要的成就点数

        //获取当前等级的信息
        if (!empty($levelInfo['level'])){
            //获取成就等级信息
            $staticLevelInfo = Static_Data::getAchievementLevelInfo($type, $levelInfo['level']);
            $levelInfo['curr_level_achievement_num'] = $staticLevelInfo['achievement_num'];
        }

        $nextLevel = $levelInfo['level'] + 1;
        $staticLevelInfo = Static_Data::getAchievementLevelInfo($type, $nextLevel);
        $levelInfo['is_last_level'] = 0;
        if (!empty($staticLevelInfo)){
            $levelInfo['next_level_achievement_num'] = $staticLevelInfo['achievement_num'];
        }else{
            $levelInfo['is_last_level'] = 1;
        }

        //reward_status 0:不可领取 1:可领取 2:已领取
        //如果有未领取的等级奖励，则显示该等级奖励
        if ($levelInfo['level'] > $levelInfo['last_reward_level']){
            $rewardLevel = $levelInfo['last_reward_level'] + 1;
            $levelInfo['reward_status'] = 1;
        }else{//没有奖励可领取
            if ($levelInfo['level'] == $levelInfo['last_reward_level'] && $levelInfo['is_last_level'] == 1){
                $rewardLevel = $levelInfo['level'];
                $levelInfo['reward_status'] = 2;
            }else{
                $rewardLevel = $levelInfo['level'] + 1;
                $levelInfo['reward_status'] = 0;
            }
        }

        //获取成就等级信息
        $staticLevelInfo = Static_Data::getAchievementLevelInfo($type, $rewardLevel);
        if (!empty($staticLevelInfo['reward_detail_id'])){
            //获取奖励奖品
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticLevelInfo['reward_detail_id']);
            if (!empty($rewardDetailInfo)){
                $levelInfo['reward_list'] = tt_get_view_rewards($rewardDetailInfo['awards']);
            }
        }

        return $levelInfo;
    }

    /**
     * @desc 格式化成就任务信息
     * @param $staticAchievementTaskInfo        array 静态成就任务数据
     * @param $playerAchievementSubTypeInfo     array 玩家成就子类型数据
     * @param $playerAchievementRewardInfo      array 玩家成就任务领奖信息
     * @return array
     * @throws Exception
     */
    private function _formatAchievementTaskInfo($staticAchievementTaskInfo, $playerAchievementSubTypeInfo, $playerAchievementRewardInfo){
        $rewardList = array();
        if (!empty($staticAchievementTaskInfo['reward_detail_id'])){
            //获取奖励奖品
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticAchievementTaskInfo['reward_detail_id']);
            if (!empty($rewardDetailInfo)){
                $rewardList = tt_get_view_rewards($rewardDetailInfo['awards']);
            }
        }

        //reward_status 0:不可领取 1:可领取 2:已领取
        $rewardStatus = 0;
        if ($playerAchievementSubTypeInfo['max_num'] >= $staticAchievementTaskInfo['condition_num']){
            $rewardStatus = 1;
            if (!empty($playerAchievementRewardInfo['gain_reward_time'])){
                $rewardStatus = 2;
            }
        }

        return array(
            'achievement_task_id' => $staticAchievementTaskInfo['id'],
            'has_num'             => $playerAchievementSubTypeInfo['max_num'],
            'condition_num'       => $staticAchievementTaskInfo['condition_num'],
            'title'               => $staticAchievementTaskInfo['title'],
            'achievement_num'     => $staticAchievementTaskInfo['achievement_num'],
            'reward_status'       => $rewardStatus,
            'reward_list'         => $rewardList,
        );
    }

    /**
     * @desc 领取成就等级奖励
     * @param $type
     * @return mixed
     * @throws Exception
     */
    public function gainLevelReward($type){
        $this->addLock();

        //获取玩家成就类型信息
        $playerAchievementLevelInfo                      = $this->redis->getPlayerAchievementLevelInfo($this->uid, $type);
        $playerAchievementLevelInfo['level']             = !empty($playerAchievementLevelInfo['level']) ? $playerAchievementLevelInfo['level'] : 0;
        $playerAchievementLevelInfo['last_reward_level'] = !empty($playerAchievementLevelInfo['last_reward_level']) ? $playerAchievementLevelInfo['last_reward_level'] : 0;
        //等级是否足够
        if (empty($playerAchievementLevelInfo['level']) || $playerAchievementLevelInfo['level'] <= $playerAchievementLevelInfo['last_reward_level']){
            E(Constant_Status::ACHIEVEMENT_LEVEL_NOT_ENOUGH);
        }

        //本次领奖等级
        $rewardLevel = $playerAchievementLevelInfo['last_reward_level'] + 1;
        //获取玩家成就等级领奖信息
        $playerAchievementLevelRewardInfo = $this->redis->getPlayerAchievementLevelRewardInfo($this->uid, $type, $rewardLevel, ['gain_reward_time']);
        //是否已领取过
        if (!empty($playerAchievementLevelRewardInfo['gain_reward_time'])){
            E(Constant_Status::ACHIEVEMENT_LEVEL_REWARD_HAS_GIAN);
        }

        //获取成就等级信息
        $staticLevelInfo = Static_Data::getAchievementLevelInfo($type, $rewardLevel);
        if (empty($staticLevelInfo['reward_detail_id'])){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取奖励奖品
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticLevelInfo['reward_detail_id']);
        if (empty($rewardDetailInfo)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        $exchange = array();
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeRes = M('User_Player')->exchange($exchange);

        //--1.设置玩家成就等级领奖信息
        $this->redis->setPlayerAchievementLevelRewardInfo($this->uid, $type, $rewardLevel, array('gain_reward_time' => tt_time()), $this->playerExpireTime);

        //--2.设置玩家成就类型信息
        $this->redis->setPlayerAchievementLevelInfo($this->uid, $type, array('last_reward_level' => $rewardLevel), $this->playerExpireTime);

        //更新成就等级红点
        M('User_Flag')->triggerFlag($this->uid, 'achievementLevel', [
            'type' => $type
        ]);

        $result = array(
            'exchange'   => $exchangeRes
        );

        return $result;
    }


    /**
     * @desc 领取成就任务奖励
     * @param $achievementTaskId
     * @return mixed
     * @throws Exception
     */
    public function gainAchievementTaskReward($achievementTaskId){
        $this->addLock();

        //获取成就任务信息
        $staticAchievementTaskInfo = Static_Data::getAchievementTaskInfo($achievementTaskId);
        if (empty($staticAchievementTaskInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        if (empty($staticAchievementTaskInfo['reward_detail_id'])){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取奖励奖品
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticAchievementTaskInfo['reward_detail_id']);
        if (empty($rewardDetailInfo)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取成就信息
        $staticAchievementInfo = Static_Data::getAchievementInfo($staticAchievementTaskInfo['achievement_id']);
        if (empty($staticAchievementInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取玩家成就领奖信息
        $playerAchievementRewardInfo = $this->redis->getPlayerAchievementRewardInfo($this->uid, $staticAchievementTaskInfo['id']);

        //是否已领奖
        if (!empty($playerAchievementRewardInfo['gain_reward_time'])){
            E(Constant_Status::ACHIEVEMENT_REWARD_HAS_GIAN);
        }

        //获取玩家成就子类型信息
        $playerAchievementSubTypeInfo = $this->redis->getPlayerAchievementSubTypeInfo($this->uid, $staticAchievementInfo['subtype'], $staticAchievementInfo['condition1'], $staticAchievementInfo['condition2']);

        //是否满足条件
        if (empty($playerAchievementSubTypeInfo['max_num']) || $playerAchievementSubTypeInfo['max_num'] < $staticAchievementTaskInfo['condition_num']){
            E(Constant_Status::ACHIEVEMENT_CONDITION_NUM_NOT_ENOUGH);
        }

        $nowTime = tt_time();
        //--1.设置玩家成就领奖信息
        $this->redis->setPlayerAchievementRewardInfo($this->uid, $achievementTaskId, array('gain_reward_time' => $nowTime), $this->playerExpireTime);

        //--2.领取奖励
        $exchange = array();
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeRes = M('User_Player')->exchange($exchange);

        $oldLevel = $newLevel = $totalAchievementNum = 0;
        //--3.领取积分(包含升级)
        if (!empty($staticAchievementTaskInfo['achievement_num'])){
            //获取玩家成就等级信息
            $playerAchievementLevelInfo = $this->redis->getPlayerAchievementLevelInfo($this->uid, $staticAchievementTaskInfo['type']);
            $playerAchievementLevelInfo['achievement_num'] = !empty($playerAchievementLevelInfo['achievement_num']) ? $playerAchievementLevelInfo['achievement_num'] : 0;
            $oldLevel  = !empty($playerAchievementLevelInfo['level']) ? $playerAchievementLevelInfo['level'] : 0;

            //累加成就点数
            $updateLevelData = array('achievement_num' => $staticAchievementTaskInfo['achievement_num']);

            //本次新增后的总成就点数
            $totalAchievementNum = $playerAchievementLevelInfo['achievement_num'] + $staticAchievementTaskInfo['achievement_num'];

            $newLevel = $this->getAchievementLevel($staticAchievementTaskInfo['type'], $totalAchievementNum);

            if ($newLevel != $oldLevel){
                $updateLevelData['level'] = $newLevel;
                $playerAchievementLevelInfo['level'] = $newLevel;
            }

            //设置玩家成就等级信息
            $this->redis->setPlayerAchievementLevelInfo($this->uid, $staticAchievementTaskInfo['type'], $updateLevelData, $this->playerExpireTime);

            if(in_array($staticAchievementTaskInfo['type'], self::TYPE_CAREER_ACHIEVEMENT_LIST)) {
                //添加玩家成就点排行
                //时间戳排序
                $timeScore = tt_rank_decimal($nowTime);
                $achievementNum = $this->redis->getPlayerAchievementNum($this->serverId, $this->uid);
                //玩家总成就点数(带上时间戳排序)
                $addAchievementNum = $achievementNum + $staticAchievementTaskInfo['achievement_num'] + $timeScore;
                $this->redis->addPlayerAchievementList($this->serverId, $this->uid, 0, $addAchievementNum);

                $achievementByTypeNum = $this->redis->getPlayerAchievementNum($this->serverId, $this->uid, $staticAchievementTaskInfo['type']);
                //玩家总荣誉值(带上时间戳排序)
                $addAchievementByTypeNum = $achievementByTypeNum + $staticAchievementTaskInfo['achievement_num'] + $timeScore;
                $this->redis->addPlayerAchievementList($this->serverId, $this->uid, $staticAchievementTaskInfo['type'], $addAchievementByTypeNum);
            }
            //更新成就等级红点
            M('User_Flag')->triggerFlag($this->uid, 'achievementLevel', [
                'type' => $staticAchievementTaskInfo['type']
            ]);
        }

        $next = array();
        $staticAchievementTaskList = Static_Data::getAchievementTaskTypeAchievementList($staticAchievementTaskInfo['type'], $staticAchievementTaskInfo['achievement_id']);
        if (!empty($staticAchievementTaskList)) {
            foreach ($staticAchievementTaskList as $currStaticAchievementTaskInfo) {
                //排除已经领过的奖励
                if ($currStaticAchievementTaskInfo['condition_num'] <= $staticAchievementTaskInfo['condition_num']) {
                    continue;
                }
                $next = $this->_formatAchievementTaskInfo($currStaticAchievementTaskInfo, $playerAchievementSubTypeInfo, []);
                break;
            }
        }

        //更新成就红点
        M('User_Flag')->triggerFlag($this->uid, 'achievement', [
            'achievement_id' => $staticAchievementInfo['id']
        ]);

        $result = array(
            'exchange'   => $exchangeRes,
            'level_info' => array('old_level' => $oldLevel, 'new_level' => $newLevel, 'total_achievement_num' => $totalAchievementNum),
            'next' => $next,
        );

        return $result;
    }

    /**
     * @desc 获取成就等级
     * @param $type
     * @param $achievementNum
     * @return int
     * @throws Exception
     */
    public function getAchievementLevel($type, $achievementNum){
        $level = 0;
        $levelList = Static_Data::getAchievementLevelList($type);
        if (!empty($levelList)){
            foreach ($levelList as $levelRow){
                $staticAchievementLevelInfo = Static_Data::getAchievementLevelInfo($type, $levelRow['level']);
                if ($achievementNum >= $staticAchievementLevelInfo['achievement_num'] && $level < $levelRow['level']){
                    $level = $levelRow['level'];
                }
            }
        }

        return $level;
    }

    /**
     * @desc 一键领取成就任务奖励
     * @param $type
     * @return array
     * @throws Exception
     */
    public function oneKeyTaskReward($type){
        $this->addLock();

        $exchange = array();

        //---------成就任务奖励--------------//
        //新增成就点
        $addAchievementNum = 0;

        $nowTime = tt_time();
        //获取指定类别成就列表
        $taskAchievementTypeList = Static_Data::getAchievementTaskTypeList($type);
        if (!empty($taskAchievementTypeList)){
            foreach ($taskAchievementTypeList as $taskAchievementTypeRow){

                //获取成就信息
                $staticAchievementInfo = Static_Data::getAchievementInfo($taskAchievementTypeRow['achievement_id']);
                if (empty($staticAchievementInfo)){
                    continue;
                }

                //获取玩家成就子类型信息
                $playerAchievementSubTypeInfo = $this->redis->getPlayerAchievementSubTypeInfo($this->uid, $staticAchievementInfo['subtype'], $staticAchievementInfo['condition1'], $staticAchievementInfo['condition2']);
                $playerAchievementSubTypeInfo['max_num'] = !empty($playerAchievementSubTypeInfo['max_num']) ? $playerAchievementSubTypeInfo['max_num'] : 0;

                //根据类别及成就获取成就任务列表
                $staticAchievementTaskList = Static_Data::getAchievementTaskTypeAchievementList($type, $taskAchievementTypeRow['achievement_id']);

                if (!empty($staticAchievementTaskList)){
                    foreach ($staticAchievementTaskList as $key => $staticAchievementTaskInfo){
                        //获取玩家成就领奖信息
                        $playerAchievementRewardInfo = $this->redis->getPlayerAchievementRewardInfo($this->uid, $staticAchievementTaskInfo['id']);
                        //已领取过奖励
                        if (!empty($playerAchievementRewardInfo['gain_reward_time'])){
                            continue;
                        }

                        //已达成
                        if (!empty($playerAchievementSubTypeInfo['max_num']) && $playerAchievementSubTypeInfo['max_num'] >= $staticAchievementTaskInfo['condition_num']){
                            if (!empty($staticAchievementTaskInfo['reward_detail_id'])){
                                //获取奖励奖品
                                $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticAchievementTaskInfo['reward_detail_id']);
                                if (!empty($rewardDetailInfo)){
                                    tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);

                                    //--1.设置玩家成就领奖信息
                                    $this->redis->setPlayerAchievementRewardInfo($this->uid, $staticAchievementTaskInfo['id'], array('gain_reward_time' => $nowTime), $this->playerExpireTime);

                                    //--3.领取积分(包含升级)
                                    if (!empty($staticAchievementTaskInfo['achievement_num'])){
                                        $addAchievementNum += $staticAchievementTaskInfo['achievement_num'];
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }

        //获取玩家成就类型信息
        $playerAchievementLevelInfo = $this->redis->getPlayerAchievementLevelInfo($this->uid, $type);
        $playerAchievementLevelInfo['level'] = !empty($playerAchievementLevelInfo['level']) ? $playerAchievementLevelInfo['level'] : 0;
        $playerAchievementLevelInfo['last_reward_level'] = !empty($playerAchievementLevelInfo['last_reward_level']) ? $playerAchievementLevelInfo['last_reward_level'] : 0;
        $playerAchievementLevelInfo['achievement_num'] = !empty($playerAchievementLevelInfo['achievement_num']) ? $playerAchievementLevelInfo['achievement_num'] : 0;

        $newLevel = $playerAchievementLevelInfo['level'];

        //更新等级数据
        $updateLevelData = array();
        //领取积分(包含升级)
        if (!empty($addAchievementNum)){
            //累加成就点数
            $updateLevelData = array('achievement_num' => $addAchievementNum);
            if(in_array($type, self::TYPE_CAREER_ACHIEVEMENT_LIST)) {
                //添加玩家成就点排行
                //时间戳排序
                $timeScore = tt_rank_decimal($nowTime);
                $achievementNum = $this->redis->getPlayerAchievementNum($this->serverId, $this->uid);
                //玩家总成就点数(带上时间戳排序)
                $addRankAchievementNum = $achievementNum + $addAchievementNum + $timeScore;
                $this->redis->addPlayerAchievementList($this->serverId, $this->uid, 0, $addRankAchievementNum);


                $achievementByTypeNum = $this->redis->getPlayerAchievementNum($this->serverId, $this->uid, $type);
                //玩家总荣誉值(带上时间戳排序)
                $addRankAchievementByTypeNum = $achievementByTypeNum + $addAchievementNum + $timeScore;
                $this->redis->addPlayerAchievementList($this->serverId, $this->uid, $type, $addRankAchievementByTypeNum);
            }

            //本次新增后的总成就点数
            $totalAchievementNum = $playerAchievementLevelInfo['achievement_num'] + $addAchievementNum;
            //获取新等级
            $newLevel = $this->getAchievementLevel($type, $totalAchievementNum);
            //设置新等级
            if ($newLevel != $playerAchievementLevelInfo['level']){
                $updateLevelData['level'] = $newLevel;
            }
        }

        //---------成就等级奖励--------------//
        //是否有等级奖励可领取
        $lastRewardLevel = 0;
        if (!empty($newLevel) && $newLevel > $playerAchievementLevelInfo['last_reward_level']){
            for ($level = $playerAchievementLevelInfo['last_reward_level'] + 1; $level <= $newLevel; $level++){
                //获取成就等级信息
                $staticLevelInfo = Static_Data::getAchievementLevelInfo($type, $level);
                if (!empty($staticLevelInfo['reward_detail_id'])){
                    //获取奖励奖品
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticLevelInfo['reward_detail_id']);
                    if (!empty($rewardDetailInfo)){
                        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
                        //--1.设置玩家成就等级领奖信息
                        $this->redis->setPlayerAchievementLevelRewardInfo($this->uid, $type, $level, array('gain_reward_time' => $nowTime), $this->playerExpireTime);

                        $lastRewardLevel = $level;
                    }
                }
            }
        }

        if (!empty($lastRewardLevel)){
            $updateLevelData['last_reward_level'] = $lastRewardLevel;
            //更新成就等级红点
            M('User_Flag')->triggerFlag($this->uid, 'achievementLevel', [
                'type' => $type
            ]);
        }

        //设置玩家成就等级信息
        if (!empty($updateLevelData)){
            $this->redis->setPlayerAchievementLevelInfo($this->uid, $type, $updateLevelData, $this->playerExpireTime);
        }

        //修改玩家资源奖励
        $exchangeRes = M('User_Player')->exchange($exchange);

        //更新成就红点
        if (!empty($staticAchievementInfo['id'])){
            M('User_Flag')->triggerFlag($this->uid, 'achievement', [
                'achievement_id' => $staticAchievementInfo['id']
            ]);
        }

        $result = array(
            'exchange'   => $exchangeRes,
        );

        return $result;
    }

    /**
     * @desc 添加成就点数
     * @param $playerId     int     玩家id
     * @param $subtype      int     子类型
     * @param $condition1   int     条件1
     * @param $condition2   int     条件2
     * @param array $param  array   参数
     * @return bool
     * @throws Exception
     */
    public function queueAddAchievement($playerId, $subtype, $condition1 = 0, $condition2 = 0, $param = array()){
        return $this->addAchievement($playerId, $subtype, $condition1, $condition2, $param);
    }

    /**
     * @desc 添加成就点数
     * @param $playerId     int     玩家id
     * @param $subtype      int     子类型
     * @param $condition1   int     条件1
     * @param $condition2   int     条件2
     * @param array $param  array   参数 (num 默认为1, 条件add_num_type的值 == 2:必须传num; 3:必传is_success; 4:必传is_success和appoint_id;)
     * @return bool
     * @throws Exception
     */
    public function addAchievement($playerId, $subtype, $condition1 = 0, $condition2 = 0, $param = array()){
        if (empty($this->staticConditionList)){
            $this->staticConditionList = Static_Data::getAchievementConditionList();
        }

        //类型条件是否存在
        if (empty($this->staticConditionList[$subtype][$condition1][$condition2])){
            return true;
        }
        $staticAchievementInfo = $this->staticConditionList[$subtype][$condition1][$condition2];

        $playerAchievementSubTypeInfo = $this->redis->getPlayerAchievementSubTypeInfo($playerId, $subtype, $condition1, $condition2);
        $playerAchievementSubTypeInfo['max_num']    = !empty($playerAchievementSubTypeInfo['max_num']) ? $playerAchievementSubTypeInfo['max_num'] : 0;
        $playerAchievementSubTypeInfo['curr_num']   = !empty($playerAchievementSubTypeInfo['curr_num']) ? $playerAchievementSubTypeInfo['curr_num'] : 0;
        $playerAchievementSubTypeInfo['appoint_id'] = !empty($playerAchievementSubTypeInfo['appoint_id']) ? $playerAchievementSubTypeInfo['appoint_id'] : 0;

        $updateData = array();

        //本次新增数值
        $addNum = !empty($param['num']) ? $param['num'] : 1;
        switch ($staticAchievementInfo['add_num_type']){
            case self::ADD_NUM_TYPE_ACCUMULATION:
                //数据累加
                $updateData['max_num'] = $playerAchievementSubTypeInfo['max_num'] + $addNum;
                break;
            case self::ADD_NUM_TYPE_MAX:
                //数据记录最大值(比大小)
                if (!empty($param['num']) && $param['num'] > $playerAchievementSubTypeInfo['max_num']){
                    $updateData['max_num'] = $param['num'];
                }
                break;
            case self::ADD_NUM_TYPE_STREAK:
                //数据记录连续(连胜、连冠之类)
                if (!empty($param['is_success'])){//本次成功
                    $updateData['curr_num'] = $playerAchievementSubTypeInfo['curr_num'] + $addNum;
                }else{
                    $updateData['curr_num'] = 0;
                }

                //最大值
                if ($updateData['curr_num'] > $playerAchievementSubTypeInfo['max_num']){
                    $updateData['max_num'] = $updateData['curr_num'];
                }
                break;
            case self::ADD_NUM_TYPE_STREAK_APPOINT:
                //连续指定值(例如:用勇士连续夺冠之类)
                if (!empty($param['appoint_id'])){
                    if (!empty($param['is_success'])){//本次成功
                        //同球队夺冠
                        if ($param['appoint_id'] == $playerAchievementSubTypeInfo['appoint_id']){
                            $updateData['curr_num'] = $playerAchievementSubTypeInfo['curr_num'] + $addNum;
                        }else{//更换了球队，则重新从1开始计算
                            $updateData['curr_num'] = $addNum;
                        }
                    }else{
                        $updateData['curr_num'] = 0;
                    }

                    //最大值
                    if ($updateData['curr_num'] > $playerAchievementSubTypeInfo['max_num']){
                        $updateData['max_num'] = $updateData['curr_num'];
                    }
                }
                break;
            case self::ADD_NUM_TYPE_UNIQUE_APPOINT://不同数据去重(例如:不同球队冠军戒指X个)
                if (!empty($param['appoint_id'])){
                    $playerAchievementSubtypeUniqueInfo = $this->redis->getPlayerAchievementSubtypeUniqueInfo($playerId, $subtype, $param['appoint_id']);

                    $this->redis->setPlayerAchievementSubtypeUniqueInfo($playerId, $subtype, $param['appoint_id'], array('total_num' => 1), $this->playerExpireTime);
                    //从未获得
                    if (empty($playerAchievementSubtypeUniqueInfo['total_num'])){
                        //数据累加
                        $updateData['max_num'] = $playerAchievementSubTypeInfo['max_num'] + $addNum;
                    }
                }

                break;
            case self::ADD_NUM_TYPE_CUSTOM:
                //数据记录自定义
                break;
        }
        //更新数据
        if (!empty($updateData)){
            $this->redis->setPlayerAchievementSubTypeInfo($playerId, $subtype, $condition1, $condition2, $updateData, $this->playerExpireTime);
            //多任务完成度检测
            $data = $updateData;
            $data['achievement_id'] = $staticAchievementInfo['id'];
            $data['player_id'] = $playerId;
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'checkTitleProgress', $data);
        }

        //更新成就红点(这里不触发红点，改成心跳触发)
        /*M('User_Flag')->triggerFlag($playerId, 'achievement', [
            'achievement_id' => $staticAchievementInfo['id']
        ]);*/
        Redis()->commitMulti();
        return true;
    }

    /**
     * @desc 添加成就
     * @param $playerId
     * @param $subtype
     * @param int $condition1
     * @param int $condition2
     * @param array $param
     */
    public function triggerAddAchievement($playerId, $subtype, $condition1 = 0, $condition2 = 0, $param = array()){
        $data = array(
            'player_id'  => $playerId,
            'subtype'    => $subtype,
            'condition1' => $condition1,
            'condition2' => $condition2,
            'param'      => $param,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'addAchievement', $data);
    }

    /**
     * @desc 生涯成就红点
     * @param $achievementId
     * @return array|bool
     * @throws Exception
     */
    public function queueUpdateFlag($achievementId) {
        //获取所有成就任务
        if (empty($achievementId)) {
            $achievementIdList = Static_Data::getAchievementIdList();
        } else {
            $achievementIdList = [$achievementId => $achievementId];
        }

        $playerFlagInfo = M('User_Flag')->getPlayerFlag($this->uid, ['achievement']);
        $flagAchievement = $playerFlagInfo['achievement'];
        $idx = $index = 0;
        $achievementTaskIds = $achievementTaskList = [];

        $types = [];
        $staticAchievementTaskList = $achievementIds = $achievementList = $subtypes = [];

        foreach ($achievementIdList as $achId) {
            $staticAchievementTaskList1 = Static_Data::getAchievementTaskList($achId);
            if (empty($staticAchievementTaskList1)) {
                continue;
            }

            foreach ($staticAchievementTaskList1 as $staticAchievementTask) {
                $types[$staticAchievementTask['type']] = $staticAchievementTask['type'];
            }
        }

        foreach ($types as $type) {
            $flagAchievement[$type]['task'] = 0;
            $staticAchievementList = Static_Data::getAchievementTaskTypeList($type);
            if (empty($staticAchievementList)) {
                continue;
            }

            foreach ($staticAchievementList as $staticAchievement) {
                $achievementIds[$staticAchievement['achievement_id']] = $staticAchievement['achievement_id'];
                $achievementList[$staticAchievement['achievement_id']] = $index;
                $staticTaskList = Static_Data::getAchievementTaskList($staticAchievement['achievement_id']);
                foreach ($staticTaskList as $staticAchievementTaskInfo) {
                    if (empty($staticAchievementTaskInfo['reward_detail_id'])) {
                        continue;
                    }

                    $staticAchievementTaskList[] = $staticAchievementTaskInfo;
                    $achievementTaskIds[] = $staticAchievementTaskInfo['id'];
                    $achievementTaskList[$staticAchievementTaskInfo['id']] = $idx;
                    $idx++;
                }
                $index++;
            }
        }

        $achievementIds = array_values($achievementIds);
        foreach ($achievementIds as $achievementId) {
            $staticAchievementInfo = Static_Data::getAchievementInfo($achievementId);
            $subtypes[] = [$staticAchievementInfo['subtype'], $staticAchievementInfo['condition1'], $staticAchievementInfo['condition2']];
        }

        $playerAchievementSubTypeList = [];
        $playerAchievementSubTypeInfos = $this->redis->getPlayerAchievementSubTypeInfos($this->uid, $subtypes, ['max_num']);
        foreach ($playerAchievementSubTypeInfos as $idx => $playerAchievementSubTypeInfo) {
            $playerAchievementSubTypeList[$achievementIds[$idx]] = $playerAchievementSubTypeInfo;
        }
        $playerAchievementRewardInfos = $this->redis->getPlayerAchievementRewardInfos($this->uid, $achievementTaskIds, ['gain_reward_time']);
        foreach ($staticAchievementTaskList as $staticAchievementTaskInfo) {
            $playerAchievementSubTypeInfo = $playerAchievementSubTypeList[$staticAchievementTaskInfo['achievement_id']];
            if ((int)$playerAchievementSubTypeInfo['max_num'] < $staticAchievementTaskInfo['condition_num']) {
                continue;
            }

            //已领过奖励
            if (!empty($playerAchievementRewardInfos[$achievementTaskList[$staticAchievementTaskInfo['id']]]['gain_reward_time'])) {
                continue;
            }

            $flagAchievement[$staticAchievementTaskInfo['type']]['task']++;
        }

        M('User_Flag')->setPlayerFlag(['achievement' => $flagAchievement]);
        Redis()->commitMulti();

        return [
            'achievement' => $flagAchievement
        ];
    }

    /**
     * @desc 成就等级红点
     * @param $type
     * @return array
     */
    public function queueUpdateLevelFlag($type){
        $flag = 0;

        //获取玩家成就等级信息
        $playerAchievementLevelInfo = $this->redis->getPlayerAchievementLevelInfo($this->uid, $type);
        $lastRewardLevel = $playerAchievementLevelInfo['last_reward_level'] ?? 0;
        $level           = $playerAchievementLevelInfo['level'] ?? 0;

        //最后领奖等级小于玩家当前等级
        if ($lastRewardLevel < $level) {
            $flag = 1;
        }

        $playerFlagInfo = M('User_Flag')->getPlayerFlag($this->uid, ['achievement']);
        $flagAchievement = $playerFlagInfo['achievement'];

        $flagAchievement[$type]['level'] = $flag;

        M('User_Flag')->setPlayerFlag(['achievement' => $flagAchievement]);
        Redis()->commitMulti();

        return [
            'achievement' => $flagAchievement
        ];
    }
}

