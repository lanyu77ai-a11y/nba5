<?php
//赛季模式的PVE闯关
class Model_User_SeasonStage extends Model_User_Base {
    //常规赛
    const MATCH_TYPE_REGULAR = 1;
    //季后赛
    const MATCH_TYPE_PLAYOFF = 2;

    //常规赛总数量
    const REGULAR_MATCH_NUM = 82;

    //常规赛最大比赛日
    const REGULAR_MAX_DAY = 174;


    //成就类型 1=常规赛首胜次数(不指定赛季)
    const ACHIEVE_TYPE_REGULAR_FIRST_WIN = 1;
    //成就类型 2=常规赛总挑战次数(不指定赛季)
    const ACHIEVE_TYPE_REGULAR_FIGHT     = 2;
    //成就类型 3=指定赛季季后赛进入第几轮(指定赛季)
    const ACHIEVE_TYPE_PLAYOFF_ROUND     = 3;
    //成就类型 4=指定赛季达成完美赛季(指定赛季)
    const ACHIEVE_TYPE_PERFECT_SEASON   = 4;
    //成就类型 5=指定球队获得冠军(指定球队)
    const ACHIEVE_TYPE_TEAM_CHAMPION  = 5;

    protected $redis;

    public function __construct(){
        parent::__construct();
        $this->redis = Redis('SeasonStage');
    }

    /**
     * 赛季列表
     * @return array
     * @throws Exception
     */
    public function getList(){
        //功能开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_SEASON_STAGE)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $numList = Static_Data::getSeasonStageList();
        if(empty($numList)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SEASON_STAGE, true);
        if(!$paramData['day_free_times']){
            E(Constant_Status::CONFIG_ERROR);
        }
        $playerSeasonStage = $this->redis->getPlayerSeasonStage($this->uid);
        if(!isset($playerSeasonStage['num'])){
            $playerSeasonStage['num'] = 0;
        }
        if(!isset($playerSeasonStage['max_num'])){
            $playerSeasonStage['max_num'] = 1;
        }
        $list = array();
        $playerMaxNum = $playerSeasonStage['max_num'];
        foreach ($numList as $num =>$seasonStageId){
            $staticSeasonStage = Static_Data::getSeasonStage($seasonStageId);
            if(empty($staticSeasonStage['state'])){
                E(Constant_Status::CONFIG_ERROR);
            }
            $staticSeasonStage['player_pass_time'] = 0;
            $playerChapter = $this->redis->getPlayerChapter($this->uid, $seasonStageId);
            //玩家通关时间
            if(!empty($playerChapter['pass_time'])){
                $staticSeasonStage['player_pass_time'] = $playerChapter['pass_time'];
                if(!empty($numList[$staticSeasonStage['num'] + 1])){
                    if($playerMaxNum < $staticSeasonStage['num'] + 1){
                        $playerMaxNum = $staticSeasonStage['num'] + 1;
                    }
                }
            }
            //完美赛季
            $staticSeasonStage['is_perfect_season'] = !empty($playerChapter['perfect_season'])?1:0;

            //玩家重置次数 -1=不收费， 0开始收费
            $staticSeasonStage['times'] = isset($playerChapter['times'])?$playerChapter['times']:0;
            $staticSeasonStage['player_join_time'] = !empty($playerChapter['join_time'])?$playerChapter['join_time']:0;
            $staticSeasonStage['player_team_id'] = !empty($playerChapter['team_id'])?$playerChapter['team_id']:0;
            $staticSeasonStage['regular_end_time'] = !empty($playerChapter['regular_end_time'])?$playerChapter['regular_end_time']:0;
            $staticSeasonStage['playoff_round'] = !empty($playerChapter['playoff_round'])?$playerChapter['playoff_round']:0;
            $staticSeasonStage['end_time'] = !empty($playerChapter['end_time'])?$playerChapter['end_time']:0;
            $staticSeasonStage['out_time'] = !empty($playerChapter['out_time'])?$playerChapter['out_time']:0;
            $staticSeasonStage['is_champion'] = !empty($playerChapter['end_time'])?1:0;
            $list[] = $staticSeasonStage;
        }

        //确认阵容是否存在
        //玩家阵容信息
        $lineupId =  M('User_Lineup')->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON_STAGE);
        if(empty($lineupId)){
            $lineupInfo = M("User_Lineup")->copyLineup(Model_User_Lineup::LINEUP_TYPE_STAGE, Model_User_Lineup::LINEUP_TYPE_SEASON_STAGE);
            if(empty($lineupInfo['lineup_info']['id'])){
                E(Constant_Status::DATA_EXCEPTION);
            }
            //获取复制阵容格式化数据(返回给前端用)
            $newLineupInfo = M("User_Lineup")->getFormatCopyLineData($lineupInfo);
            $lineupId = $lineupInfo['lineup_info']['id'];
        }
        //更新玩家最大通过数量
        if($playerSeasonStage['max_num'] <  $playerMaxNum){
            $playerSeasonStage['max_num'] = $playerMaxNum;
            $this->redis->setPlayerSeasonStage($this->uid, array('max_num'=> $playerMaxNum), $this->playerExpireTime);
        }
        $result = array(
            'list'=>$list,
            'player_num'=>empty($playerSeasonStage['num'])?1:$playerSeasonStage['num'],
            'player_max_num'=>empty($playerSeasonStage['max_num'])?1:$playerSeasonStage['max_num'],
        );
        return $result;
    }

    /**
     * 赛季球队列表
     * @param $seasonStageId
     * @return array
     * @throws Exception
     */
    public function getSeasonTeamList($seasonStageId){
        $teamIds = Static_Data::getTeamList();
        $list = array();
        foreach ($teamIds as $teamId){
            $staticTeam = Static_Data::getTeamInfo($teamId);
            $division = $staticTeam['division'];
            $detail = Static_Data::getSeasonStageTeam($seasonStageId, $teamId);
            if(!isset($list[$division])){
                $list[$division] = array(
                    'division'=>$division,
                    'list'=>array(),
                );
            }
            $list[$division]['list'][] = array(
                'team_id'=>$teamId,
                'icon'=>$detail['icon'],
                'team_name'=>$detail['team_name'],
            );
        }
        if($list){
            $list = array_values($list);
        }
        $result = array(
            'list'=>$list,
        );
        return $result;
    }


    /**
     * 玩家加入某个赛季 ||  重置赛季
     * @param $seasonStageId
     * @param int $teamId
     * @return array
     * @throws Exception
     */
    public function join($seasonStageId, $teamId = 0){
        //功能开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_SEASON_STAGE)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $this->addLock();
        if(empty($teamId)){
            $playerInfo = Redis('Player')->getPlayerById($this->uid, array('team_id'));
            $teamId = $playerInfo['team_id'];
        }
        if(!tt_is_int($teamId) || $teamId <= 0 ){
            E(Constant_Status::PARAM_ERROR);
        }
        $staticTeam = Static_Data::getTeamInfo($teamId);
        if(empty($staticTeam) || $staticTeam['type'] != 1){
            E(Constant_Status::PARAM_ERROR);
        }
        //查无此球队赛程
        $teamMatchs = Static_Data::getSeasonStageTeamMatchs($teamId);
        if(count($teamMatchs) != self::REGULAR_MATCH_NUM){
            E(Constant_Status::PARAM_ERROR);
        }
        $staticSeasonStage = Static_Data::getSeasonStage($seasonStageId);
        if(empty($staticSeasonStage['state'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SEASON_STAGE, true);
        if(!$paramData['day_free_times'] || !isset($paramData['reset_cost_type']) || !isset($paramData['reset_cost'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $playerSeasonStage = $this->redis->getPlayerSeasonStage($this->uid);
        if(empty($playerSeasonStage['num'])){
            $playerSeasonStage['num'] = 0;
        }
        $currNum = $playerSeasonStage['num'];
        if(empty($playerSeasonStage['max_num'])){
            $playerSeasonStage['max_num'] = 1;
        }
        if($staticSeasonStage['num'] > $playerSeasonStage['max_num']){
            E(Constant_Status::SEASON_STAGE_IS_LOCKED);
        }
        $numList = Static_Data::getSeasonStageList();
        $newNum = $staticSeasonStage['num'];
        if(empty($numList[$newNum])){
            E(Constant_Status::SEASON_STAGE_IS_LOCKED);
        }
        //检查玩家上赛季是否通关
        if($newNum > 1){
            $lastNum = $newNum - 1;
            if(empty($numList[$lastNum])){
                E(Constant_Status::SEASON_STAGE_IS_LOCKED);
            }
            $lastId = $numList[$lastNum];
            $lastChapter = $this->redis->getPlayerChapter($this->uid, $lastId);
            //只有总冠军才能开启下一章
            if(empty($lastChapter['pass_time'])){
                E(Constant_Status::SEASON_STAGE_IS_LOCKED);
            }
        }
        $playerChapter = $this->redis->getPlayerChapter($this->uid, $seasonStageId);
        if($currNum){
            if(empty($numList[$currNum])){
                E(Constant_Status::SEASON_STAGE_IS_LOCKED);
            }
        }
        //清空玩家当前关卡上一次挑战数据
        if(!empty($playerChapter['times'])){
            $this->clearCurrStage($seasonStageId, $playerChapter['times']);
        }
        $exchangeResult = array();
        //首次开启
        if(empty($playerChapter['times'])){
            $newTimes = 1;
        }else{
            $newTimes = $playerChapter['times'] + 1;

            //重置需要花钻石
            $exchange = array();
            tt_cost_to_exchange(array(array($paramData['reset_cost_type'] , 0 , $paramData['reset_cost'])), $exchange);
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        $nowTime = tt_time();
        $lastTeamId = !empty($playerChapter['team_id'])?$playerChapter['team_id']:0;
        //重置次数++
        $updateArr = array(
            'times'=>$newTimes,
            'team_id'=>$teamId,
            'join_time'=>$nowTime,
            'last_team_id'=>$lastTeamId,
        );
        $this->redis->setPlayerChapter($this->uid, $seasonStageId, $updateArr, $this->playerExpireTime);
        //保存玩家最后所在章节
        $this->redis->setPlayerSeasonStage($this->uid, array("num"=>$newNum), $this->playerExpireTime);
        //记录开启时间
        $this->redis->setChapterTeam($this->uid, $seasonStageId, $newTimes ,$teamId , array('join_time'=>$nowTime), $this->playerExpireTime);
        $result = array(
            'stage_id'=>$seasonStageId,
            'exchange' => $exchangeResult,
        );
        return $result;
    }


    /**
     * 开启新赛季，清除上赛季数据
     * @param $seasonStageId
     * @return bool
     * @throws Exception
     */
    public function clearCurrStage($seasonStageId, $times){
        $staticSeasonStage = Static_Data::getSeasonStage($seasonStageId);
        $playerChapter = $this->redis->getPlayerChapter($this->uid, $seasonStageId);
        $teamIds = Static_Data::getTeamList();
        foreach ($teamIds as $teamId){
            $this->redis->delPlayerChapterTeam($this->uid, $seasonStageId, $times ,$teamId);
        }
        $updateChapter = array(
            'team_id'=>0,
            'join_time'=>0,
            'regular_end_time'=>0,
            'playoff_round'=>0,
            'end_time'=>0,
            'out_time'=>0,
        );
        $this->redis->setPlayerChapter($this->uid, $seasonStageId, $updateChapter, $this->playerExpireTime);
        return true;
    }

    /**
     * 常规赛赛程列表
     */
    public function schedule($seasonStageId){
        $staticSeason = Static_Data::getSeasonStage($seasonStageId);
        if(empty($staticSeason['state']) || empty($staticSeason['num'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $numList = Static_Data::getSeasonStageList();
        if(empty($numList[$staticSeason['num']])){
            E(Constant_Status::SEASON_STAGE_IS_LOCKED);
        }
        $currStageId = $numList[$staticSeason['num']];
        if($currStageId != $seasonStageId){
            E(Constant_Status::PARAM_ERROR);
        }
        $playerChapter = $this->redis->getPlayerChapter($this->uid, $currStageId);
        //本章节未开启
        if(empty($playerChapter['team_id'])){
            E(Constant_Status::SEASON_STAGE_NOT_JOIN);
        }
        //常规赛已结束
        if(!empty($playerChapter['regular_end_time'])){
        //    E(Constant_Status::SEASON_STAGE_SCHEDULE_END);
        }
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SEASON_STAGE, true);
        if(!$paramData['day_free_times'] || !isset($paramData['reset_cost_type']) || !isset($paramData['reset_cost'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        //玩家球队信息
        $playerTeamId = $playerChapter['team_id'];
        $staticTeam = Static_Data::getTeamInfo($playerTeamId);
        $times = !empty($playerChapter['times'])?$playerChapter['times']:0;
        $playerChapterTeam = $this->redis->getPlayerChapterTeam($this->uid, $currStageId, $times, $playerTeamId);
        if(empty($playerChapterTeam['win'])){
            $playerChapterTeam['win'] = 0;
        }
        if(empty($playerChapterTeam['lose'])){
            $playerChapterTeam['lose'] = 0;
        }
        //常规赛已打次数
        $regularFightNum = $playerChapterTeam['win'] + $playerChapterTeam['lose'];
        if($regularFightNum >= self::REGULAR_MATCH_NUM){
        //    E(Constant_Status::SEASON_STAGE_SCHEDULE_END);
        }
        //0-81
        $teamMatchs = Static_Data::getSeasonStageTeamMatchs($playerTeamId);
        if(count($teamMatchs) != self::REGULAR_MATCH_NUM){
            E(Constant_Status::CONFIG_ERROR);
        }
        $list = array();
        //所有未开赛的比赛
        foreach ($teamMatchs as $index => $teamMatch){
            $indexNum = $index + 1;
            if($regularFightNum >= $indexNum){
                continue;
            }
            //已打完
            if($teamMatch['host_id'] == $playerTeamId){
                $matchNum = $teamMatch['host_num'];
                $fightTeamId = $teamMatch['guest_id'];
            }else if($teamMatch['guest_id'] == $playerTeamId){
                $matchNum = $teamMatch['guest_num'];
                $fightTeamId = $teamMatch['host_id'];
            }else{
                E(Constant_Status::CONFIG_ERROR);
            }
            $fightTeam = Static_Data::getSeasonStageTeam($currStageId, $fightTeamId);
            $list[] = array(
                'team_id'=>$fightTeamId,
                //玩家的第几场比赛
                'num'=>$matchNum,
                'icon'=>$fightTeam['icon'],
            );
        }
        $rankInfo = $this->regularRank($currStageId);

        $today = date("Ymd");
        $player = Redis('Player')->getPlayerById($this->uid, ['vip']);
        $dayLimitTimes = M('User_VipPrivilege')->vvip(Model_User_VipPrivilege::VIP_TYPE_SEASON_STAGE_POWER_BUY_TIMES, $player['vip']);
        $buyedTimes = $this->redis->getDayBuyPowerTimes($today, $this->uid);
        M('User_Flag')->triggerFlag($this->uid, 'seasonStage');
        $result = array(
            'list'=>$list,
            'player_team_id'=>$playerTeamId,
            'fight_num'=>$regularFightNum,
            'left_free_times'=>$this->getFreeLeft(),
            'reset_cost_type'=>$paramData['reset_cost_type'],
            'reset_cost'=>$paramData['reset_cost'],
            'win'=>$playerChapterTeam['win'],
            'lose'=>$playerChapterTeam['lose'],
            'player_rank'=>$rankInfo['player_rank'],
            'regular_end_time'=>!empty($playerChapter['regular_end_time'])?$playerChapter['regular_end_time']:0,
            'playoff_round'=>!empty($playerChapter['playoff_round'])?$playerChapter['playoff_round']:0,
            'player_out_time'=>!empty($playerChapterTeam['out_time'])?$playerChapterTeam['out_time']:0,
            'player_team_division'=>$staticTeam['division'],
            'buyed_power_times'=>$buyedTimes,
            'max_buy_power_times'=>$dayLimitTimes,
            'buy_power_cost_type'=>$paramData['buy_power_cost_type'],
            'buy_power_cost'=>$paramData['buy_power_cost'],
            'power_single_buy'=>$paramData['power_single_buy'],
        );
        return $result;
    }

    /**
     * 常规赛赛程胜利场次列表
     */
    public function regularWinList($seasonStageId){
        $staticSeason = Static_Data::getSeasonStage($seasonStageId);
        if(empty($staticSeason['state']) || empty($staticSeason['num'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $numList = Static_Data::getSeasonStageList();
        if(empty($numList[$staticSeason['num']])){
            E(Constant_Status::SEASON_STAGE_IS_LOCKED);
        }
        $currStageId = $numList[$staticSeason['num']];
        if($currStageId != $seasonStageId){
            E(Constant_Status::PARAM_ERROR);
        }
        $playerChapter = $this->redis->getPlayerChapter($this->uid, $currStageId);
        //本章节未开启
        if(empty($playerChapter['team_id'])){
            E(Constant_Status::SEASON_STAGE_NOT_JOIN);
        }

        //玩家球队信息
        $playerTeamId = $playerChapter['team_id'];
        $times = !empty($playerChapter['times'])?$playerChapter['times']:0;
        $playerChapterTeam = $this->redis->getPlayerChapterTeam($this->uid, $currStageId, $times, $playerTeamId);
        if(empty($playerChapterTeam['win'])){
            $playerChapterTeam['win'] = 0;
        }
        if(empty($playerChapterTeam['lose'])){
            $playerChapterTeam['lose'] = 0;
        }
        $winList = array();
        if(isset($playerChapterTeam['win_list'])){
            $winList = explode("-", $playerChapterTeam['win_list']);
        }
        $staticTeam = Static_Data::getTeamInfo($playerTeamId);
        if(empty($playerChapter['regular_end_time'])){
            $rankInfo = $this->regularRank($currStageId);
            $playerRank = $rankInfo['player_rank'];
        }else{
            $playerRank = $playerChapterTeam['rank'];
        }
        $result = array(
            'win_list'=>$winList,
            'player_team_id'=>$playerTeamId,
            'win'=>$playerChapterTeam['win'],
            'lose'=>$playerChapterTeam['lose'],
            'player_rank'=>$playerRank,
            'player_team_division'=>$staticTeam['division'],
            'regular_end_time'=>!empty($playerChapter['regular_end_time'])?$playerChapter['regular_end_time']:0,
            'playoff_round'=>!empty($playerChapter['playoff_round'])?$playerChapter['playoff_round']:0,
            'player_out_time'=>!empty($playerChapterTeam['out_time'])?$playerChapterTeam['out_time']:0,

        );
        return $result;
    }

    /**
     * 常规赛赛程详情
     */
    public function detail($seasonStageId, $num){
        if(!tt_is_int($num) || $num <= 0 || $num > 82){
            E(Constant_Status::PARAM_ERROR);
        }
        $staticSeason = Static_Data::getSeasonStage($seasonStageId);
        if(empty($staticSeason['state']) || empty($staticSeason['num'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $numList = Static_Data::getSeasonStageList();
        if(empty($numList[$staticSeason['num']])){
            E(Constant_Status::SEASON_STAGE_IS_LOCKED);
        }
        $currStageId = $numList[$staticSeason['num']];
        if($currStageId != $seasonStageId){
            E(Constant_Status::PARAM_ERROR);
        }
        $playerChapter = $this->redis->getPlayerChapter($this->uid, $currStageId);
        //本章节未开启
        if(empty($playerChapter['team_id'])){
            E(Constant_Status::SEASON_STAGE_NOT_JOIN);
        }
        //常规赛已结束
        if(!empty($playerChapter['regular_end_time'])){
            E(Constant_Status::SEASON_STAGE_SCHEDULE_END);
        }
        //玩家球队信息
        $playerTeamId = $playerChapter['team_id'];
        $times = !empty($playerChapter['times'])?$playerChapter['times']:0;
        $playerChapterTeam = $this->redis->getPlayerChapterTeam($this->uid, $currStageId, $times, $playerTeamId);
        if(empty($playerChapterTeam['win'])){
            $playerChapterTeam['win'] = 0;
        }
        if(empty($playerChapterTeam['lose'])){
            $playerChapterTeam['lose'] = 0;
        }
        //常规赛已打次数
        $regularFightNum = $playerChapterTeam['win'] + $playerChapterTeam['lose'];
        if($regularFightNum >= self::REGULAR_MATCH_NUM){
            E(Constant_Status::SEASON_STAGE_SCHEDULE_END);
        }
        //0-81
        $teamMatchs = Static_Data::getSeasonStageTeamMatchs($playerTeamId);
        if(count($teamMatchs) != self::REGULAR_MATCH_NUM){
            E(Constant_Status::CONFIG_ERROR);
        }
        if(empty($teamMatchs[$num -1])){
            E(Constant_Status::PARAM_ERROR);
        }
        $currStageDetail = Static_Data::getSeasonStageDetail($currStageId, self::MATCH_TYPE_REGULAR, $num);
        if(empty($currStageDetail['first_reward']) || empty($currStageDetail['reward']) || empty($currStageDetail['state'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        $fightMatch = $teamMatchs[$num -1];
        if($fightMatch['host_id'] == $playerTeamId){
            $fightTeamId = $fightMatch['guest_id'];
        }else if($fightMatch['guest_id'] == $playerTeamId){
            $fightTeamId = $fightMatch['host_id'];
        }else{
            E(Constant_Status::CONFIG_ERROR);
        }
        $seasonNpc = Static_Data::getSeasonNpcInfo($currStageId, $fightTeamId, Model_User_Season::SEASON_TYPE_STAGE);
        if(empty($seasonNpc)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $lineup = M('User_Lineup')->getNPCLineup($seasonNpc['npc_id'], [], $seasonNpc['npc_float_attr_num']);

        //比较战力
        $lineupId =  M('User_Lineup')->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON_STAGE);
        if(empty($lineupId)){
            E(Constant_Status::LINEUP_CARD_POS_EMPTY);
        }
        $playerLineupInfo = Redis("Lineup")->getLineupInfo($lineupId);
        if(empty($playerLineupInfo['ability'])){
            E(Constant_Status::LINEUP_CARD_POS_EMPTY);
        }

        $firstReward = Static_Data::getRewardDetailInfo($currStageDetail['first_reward']);
        $fightReward = Static_Data::getRewardDetailInfo($currStageDetail['reward']);

        $firstPass = $this->redis->getPlayerChapterReward($this->uid, $currStageId, $num);

        $result = array(
            'npc_lineup'=>$lineup,
            'first_reward'=>tt_get_view_rewards($firstReward['awards']),
            'reward'=>tt_get_view_rewards($fightReward['awards']),
            'fight_team_id'=>$fightTeamId,
            'player_team_id'=>$playerTeamId,
            'is_pass'=>!empty($firstPass['pass_time'])?1:0,
            'player_ability'=>$playerLineupInfo['ability'],
        );
        return $result;
    }

    //剩余免费次数
    private function getFreeLeft(){
        $nowTime = tt_time();
        $today = date("Ymd");
        $todayTime = strtotime($today);
        $freeReceive = $leftFreeTimes = 0;
        //领取今日免费次数
        $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('season_stage_time', 'season_stage_left'));
        if(!empty($playerExtra['season_stage_time']) && $playerExtra['season_stage_time'] >= $todayTime){
            $leftFreeTimes = $playerExtra['season_stage_left'];
        }else {
            //领取
            $freeReceive = 1;
            $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SEASON_STAGE, true);
            if(!$paramData['day_free_times']){
                E(Constant_Status::CONFIG_ERROR);
            }
            $dayFreeTimes = $paramData['day_free_times'];
            Redis('PlayerExtra')->savePlayerExtra($this->uid, array('season_stage_time'=>$nowTime, 'season_stage_left'=>$dayFreeTimes), $this->playerExpireTime);
            $leftFreeTimes = $dayFreeTimes;
        }
        //广告
        $adHasFreeNum = $this->_getAdFreeNum($this->uid, $today);

        $leftFreeTimes += $adHasFreeNum;
        return $leftFreeTimes;
    }

    /**
     * 常规赛战斗
     * @param $seasonStageId
     * @return array
     * @throws Exception
     */
    public function regularFight($seasonStageId, $selectNum){
        //功能开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_SEASON_STAGE)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $this->addLock();
        if(!tt_is_int($selectNum) || $selectNum <= 0 || $selectNum > 82){
            E(Constant_Status::PARAM_ERROR);
        }
        $staticSeason = Static_Data::getSeasonStage($seasonStageId);
        if(empty($staticSeason['state']) || empty($staticSeason['num'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $numList = Static_Data::getSeasonStageList();
        if(empty($numList[$staticSeason['num']])){
            E(Constant_Status::SEASON_STAGE_IS_LOCKED);
        }
        $currStageId = $numList[$staticSeason['num']];
        if($currStageId != $seasonStageId){
            E(Constant_Status::PARAM_ERROR);
        }
        $currStageInfo = Static_Data::getSeasonStage($currStageId);
        if(empty($currStageInfo['state']) || empty($currStageInfo['cost'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $playerChapter = $this->redis->getPlayerChapter($this->uid, $currStageId);
        //本章节未开启
        if(empty($playerChapter['team_id'])){
            E(Constant_Status::SEASON_STAGE_NOT_JOIN);
        }
        //常规赛已结束
        if(!empty($playerChapter['regular_end_time'])){
            E(Constant_Status::SEASON_STAGE_SCHEDULE_END);
        }

        //玩家球队信息
        $playerTeamId = $playerChapter['team_id'];
        $times = !empty($playerChapter['times'])?$playerChapter['times']:0;
        $playerChapterTeam = $this->redis->getPlayerChapterTeam($this->uid, $currStageId, $times, $playerTeamId);
        if(empty($playerChapterTeam['win'])){
            $playerChapterTeam['win'] = 0;
        }
        if(empty($playerChapterTeam['lose'])){
            $playerChapterTeam['lose'] = 0;
        }
        $winList = array();
        if(isset($playerChapterTeam['win_list'])){
            $winList = explode("-", $playerChapterTeam['win_list']);
        }
        //常规赛已打次数
        $regularFightNum = $playerChapterTeam['win'] + $playerChapterTeam['lose'];

        if($regularFightNum >= self::REGULAR_MATCH_NUM){
            E(Constant_Status::SEASON_STAGE_SCHEDULE_END);
        }
        //0-81
        $teamMatchs = Static_Data::getSeasonStageTeamMatchs($playerTeamId);
        if(count($teamMatchs) != self::REGULAR_MATCH_NUM){
            E(Constant_Status::CONFIG_ERROR);
        }
        $newFightNum = $regularFightNum + 1;
        if($selectNum != $newFightNum){
            E(Constant_Status::PARAM_ERROR);
        }
        $currStageDetail = Static_Data::getSeasonStageDetail($currStageId, self::MATCH_TYPE_REGULAR, $newFightNum);
        if(empty($currStageDetail['first_reward']) || empty($currStageDetail['reward']) || empty($currStageDetail['state'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        $fightMatch = $teamMatchs[$newFightNum -1];
        $lastMatch = $regularFightNum?$teamMatchs[$regularFightNum -1]:array();
        if($fightMatch['host_id'] == $playerChapter['team_id']){
            $fightTeamId = $fightMatch['guest_id'];
            $fightTeamNum = $fightMatch['guest_num'];
        }else if($fightMatch['guest_id'] == $playerChapter['team_id']){
            $fightTeamId = $fightMatch['host_id'];
            $fightTeamNum = $fightMatch['host_num'];
        }else{
            E(Constant_Status::CONFIG_ERROR);
        }
        $lastMatchDay = $lastMatch ?$lastMatch['day']:0;
        $currMatchDay = $fightMatch['day'];
        //82场打完
        if($newFightNum >= self::REGULAR_MATCH_NUM){
            $currMatchDay = self::REGULAR_MAX_DAY;
        }
        $fightTeamStatic = Static_Data::getSeasonStageTeam($currStageId, $fightTeamId);
        if(empty($fightTeamStatic)){
            E(Constant_Status::CONFIG_ERROR);
        }
        list($playerScore, $npcScore) = $this->seasonStageFight($currStageId, $fightTeamId);
        $isWin = $playerScore >= $npcScore?1:0;
        //NPC按配置的战绩计算
        $isNpcWin = $fightTeamStatic['win_str'][$fightTeamNum -1];
        $isPlayerHost = $playerTeamId == $fightMatch['host_id']?1:0;
        $matchInfo = array(
            'host_id'=>$fightMatch['host_id'],
            'guest_id'=>$fightMatch['guest_id'],
            'host_score'=>$isPlayerHost?$playerScore:$npcScore,
            'guest_score'=>$isPlayerHost?$npcScore:$playerScore,
            'player_team_id'=>$playerTeamId,
        );
        $winList[] = $isWin;
        $winListStr = implode('-', $winList);
        //保存玩家胜利记录
        $this->redis->setChapterTeam($this->uid, $currStageId, $times, $playerTeamId ,array('win_list'=>$winListStr), $this->playerExpireTime);

        $teamIds = Static_Data::getTeamList();
        $chapterTeams = $this->redis->pGetChapterTeams($this->uid, $currStageId, $times, $teamIds);
        $chapterTeamInfos = array();
        foreach ($teamIds as $idx => $teamId) {
            $teamInfo = $chapterTeams[$idx];
            foreach (array('win', 'lose') as $field){
                if(empty($teamInfo[$field])){
                    $teamInfo[$field] = 0;
                }
            }
            $chapterTeamInfos[$teamId] = $teamInfo;
            $chapterTeamInfos[$teamId]['is_player'] = $teamId == $playerTeamId?1:0;
        }
        $nowTime = tt_time();
        $exchange = array();
        //挑战奖励，无论输赢
        $fightReward = Static_Data::getRewardDetailInfo($currStageDetail['reward']);
        tt_reward_to_exchange($fightReward['awards'], $exchange);
        if($isWin){
            $this->redis->hincrChapterTeam($this->uid, $currStageId, $times, $playerTeamId, "win",1, $this->playerExpireTime);
            $chapterTeamInfos[$playerTeamId]['win'] ++;
            //判断是否首通
            $firstPass = $this->redis->getPlayerChapterReward($this->uid, $currStageId, $newFightNum);
            if(empty($firstPass['pass_time'])){
                $firstReward = Static_Data::getRewardDetailInfo($currStageDetail['first_reward']);
                tt_reward_to_exchange($firstReward['awards'], $exchange);
                $this->redis->setPlayerChapterReward($this->uid, $currStageId, $newFightNum, array('pass_time'=>$nowTime), $this->playerExpireTime);
                //首通成就++
                $this->redis->hincrPlayerSeasonStageAchieve($this->uid, 0, self::ACHIEVE_TYPE_REGULAR_FIRST_WIN, 0, 1, $this->playerExpireTime);
            }
        }else{
            $this->redis->hincrChapterTeam($this->uid, $currStageId, $times, $playerTeamId, "lose", 1,$this->playerExpireTime);
            $chapterTeamInfos[$playerTeamId]['lose'] ++;
        }

        //NPC战绩
        if($isNpcWin){
            $this->redis->hincrChapterTeam($this->uid, $currStageId, $times, $fightTeamId, "win",1, $this->playerExpireTime);
            $chapterTeamInfos[$fightTeamId]['win'] ++;
        }else{
            $this->redis->hincrChapterTeam($this->uid, $currStageId, $times, $fightTeamId, "lose",1, $this->playerExpireTime);
            $chapterTeamInfos[$fightTeamId]['win'] ++;
        }

        $dayMatchs = Static_Data::getSeasonStageDayMatchs();
        //玩家上次 -本次之间的比赛日的比赛 全部打完
        for ($checkDay = $lastMatchDay + 1 ; $checkDay <= $currMatchDay; $checkDay ++){
            if(empty($dayMatchs[$checkDay])){
                continue;
            }
            foreach ($dayMatchs[$checkDay] as $dayMatch){
                //过滤玩家比赛
                if($dayMatch['host_id'] == $playerTeamId || $dayMatch['guest_id'] == $playerTeamId){
                    continue;
                }
                $hostTeamStatic = Static_Data::getSeasonStageTeam($currStageId, $dayMatch['host_id']);
                $guestTeamStatic = Static_Data::getSeasonStageTeam($currStageId, $dayMatch['guest_id']);
                if(empty($hostTeamStatic) || empty($guestTeamStatic)){
                    E(Constant_Status::CONFIG_ERROR);
                }
                //NPC按配置的战绩计算
                $hostNum = $dayMatch['host_num'];
                $guestNum = $dayMatch['guest_num'];
                $isHostWin = $hostTeamStatic['win_str'][$hostNum -1];
                $isGuestWin = $guestTeamStatic['win_str'][$guestNum -1];

                if($isHostWin){
                    $this->redis->hincrChapterTeam($this->uid, $currStageId, $times, $dayMatch['host_id'], "win",1, $this->playerExpireTime);
                    $chapterTeamInfos[$dayMatch['host_id']]['win'] ++;
                }else{
                    $this->redis->hincrChapterTeam($this->uid, $currStageId, $times, $dayMatch['host_id'], "lose",1, $this->playerExpireTime);
                    $chapterTeamInfos[$dayMatch['host_id']]['lose'] ++;
                }

                if($isGuestWin){
                    $this->redis->hincrChapterTeam($this->uid, $currStageId, $times, $dayMatch['guest_id'], "win",1, $this->playerExpireTime);
                    $chapterTeamInfos[$dayMatch['guest_id']]['win'] ++;
                }else{
                    $this->redis->hincrChapterTeam($this->uid, $currStageId, $times, $dayMatch['guest_id'], "lose",1, $this->playerExpireTime);
                    $chapterTeamInfos[$dayMatch['guest_id']]['lose'] ++;
                }

            }
        }

        //比赛扣体力
        $today = date("Ymd");
        $todayTime = strtotime($today);
        $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('season_stage_time', 'season_stage_left'));
        //今日免费次数未领取
        if(empty($playerExtra['season_stage_time']) || $playerExtra['season_stage_time'] < $todayTime){
            $playerExtra['season_stage_left'] = 0;
        }
        //免费
        if($playerExtra['season_stage_left'] > 0){
            $playerExtra['season_stage_left'] -= 1;
            Redis('PlayerExtra')->savePlayerExtra($this->uid, array('season_stage_left'=>$playerExtra['season_stage_left']), $this->playerExpireTime);
        }else{
            //广告免费次数
            $adHasFreeNum = $this->_getAdFreeNum($this->uid, $today);
            if ($adHasFreeNum > 0){
                Redis('PlayerExtra')->hIncrByPlayerDate($this->uid, $today, ['ad_season_stage_used_num' => 1]);
            }else{
                tt_cost_to_exchange(array(array($currStageInfo['cost_type'] , 0 , $currStageInfo['cost'])), $exchange);
            }
        }

        $isPlayerOut = 0;
        $updateChapter = array();
        //常规赛82场比赛结束
        if($newFightNum >= self::REGULAR_MATCH_NUM){
            $divisionRanks = [];
            $nowTime = tt_time();
            foreach ($chapterTeamInfos as $cTeamId => $cTeamInfo) {
                $staticTeam = Static_Data::getTeamInfo($cTeamId);
                //1=东部 2=西部, 战绩排名
                $divisionRanks[$staticTeam['division']][$cTeamId] = $this->rankScore($cTeamInfo);
            }

            $outTeams = [];
            $roundList = array(
                //东部
                '1'=>array(
                    1=>1,
                    8=>2,
                    2=>3,
                    7=>4,
                    3=>5,
                    6=>6,
                    4=>7,
                    5=>8,
                ),
                //西部
                '2'=>array(
                    1=>9,
                    8=>10,
                    2=>11,
                    7=>12,
                    3=>13,
                    6=>14,
                    4=>15,
                    5=>16,
                ),
            );
            foreach ($divisionRanks as $division => $sorts) {
                //倒序
                arsort($sorts);
                $rank = 0;
                foreach ($sorts as $oTeamId => $sortVal) {
                    ++$rank;
                    // 9名以后的确定无法进入季后赛
                    if ($rank >= 9) {
                        $outTeams[$oTeamId] = $rank;
                        if($oTeamId == $playerTeamId){
                            //玩家被淘汰，赛季结束
                            $isPlayerOut = 1;
                            //记录淘汰时间
                            $this->redis->setPlayerChapter($this->uid, $currStageId, array('out_time' => $nowTime), $this->playerExpireTime);
                            //打满常规赛加入玩家历史记录
                            $chapterTeamInfos[$playerTeamId]['rank'] = $rank;
                            $this->addHistoryList($currStageId, $times, $playerTeamId, $chapterTeamInfos[$playerTeamId]);
                        }
                        $this->redis->setChapterTeam($this->uid, $currStageId, $times, $oTeamId, ['out_time' => $nowTime], $this->playerExpireTime);
                    }else{
                        //东西部排名靠前的各8名玩家 获得季后赛资格
                        //1vs8 , 2vs7, 3vs6 , 4vs5
                        //季后赛首轮位置,东部 1-8， 西部9-16
                        $this->redis->setChapterTeam($this->uid, $currStageId, $times, $oTeamId , ['round_pos_1' => $roundList[$division][$rank]], $this->playerExpireTime);
                    }
                    $this->redis->setChapterTeam($this->uid, $currStageId, $times, $oTeamId ,['rank' => $rank], $this->playerExpireTime);
                }
            }
            $updateChapter['regular_end_time'] = $nowTime;
            //玩家没淘汰的情况下 更新季后赛轮数
            if(!$isPlayerOut){
                $updateChapter['playoff_round'] = 1;
                //季后赛进入第一轮成就++
                $this->redis->hincrPlayerSeasonStageAchieve($this->uid, $currStageId,self::ACHIEVE_TYPE_PLAYOFF_ROUND, 1, 1, $this->playerExpireTime);
                //季后赛进入第一轮奖励++
                $currStagePlayoff = Static_Data::getSeasonStageDetail($currStageId, self::MATCH_TYPE_PLAYOFF, 1);
                if(!empty($currStagePlayoff['reward']) || !empty($currStagePlayoff['state'])){
                    $playoffReward = Static_Data::getRewardDetailInfo($currStagePlayoff['reward']);
                    tt_reward_to_exchange($playoffReward['awards'], $exchange);
                }
            }
        }

        $exchangeResult = M('User_Player')->exchange($exchange);

        if($updateChapter){
            $this->redis->setPlayerChapter($this->uid, $currStageId, $updateChapter, $this->playerExpireTime);
        }

        //活动计数
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_FIGHT_SEASON_STAGE_TIMES => 1,
        ], $this->uid, $nowTime, [], tt_monday_date_format());


        //常规赛战斗次数成就++
        $this->redis->hincrPlayerSeasonStageAchieve($this->uid, 0,self::ACHIEVE_TYPE_REGULAR_FIGHT, 0, 1, $this->playerExpireTime);
        M('User_Flag')->triggerFlag($this->uid, 'seasonStage');
        $result = array(
            'season_stage_id'=>$currStageId,
            'exchange' => $exchangeResult,
            'is_out'=>$isPlayerOut,
            'fight_num'=>$newFightNum,
            'match_info'=>$matchInfo,
            'regular_end'=>!empty($updateChapter['regular_end_time'])?1:0,
        );
        return $result;
    }

    //常规赛排名排序
    protected function rankScore($seasonTeamInfo) {
        $matchNum = $seasonTeamInfo['win'] + $seasonTeamInfo['lose'];
        $winRate = $matchNum > 0 ? (int)($seasonTeamInfo['win'] / $matchNum * 1000) : 0;
        $diffLose = 99 -  $seasonTeamInfo['lose'];
        return (int)(sprintf("%04d", $winRate).sprintf("%02d", $seasonTeamInfo['win']).sprintf("%02d", $diffLose).sprintf("%01d", $seasonTeamInfo['is_player'])) ;
    }

    //加入玩家历史记录
    private function addHistoryList($currStageId, $times, $playerTeamId, $chapterTeamInfo){
        //常规赛打满 加入玩家历史记录
        $nowTime = tt_time();
        $chapterTeamInfo['team_id'] = $playerTeamId;
        $chapterTeamInfo['out_time'] = $nowTime;
        $chapterTeamInfo['season_id'] = $currStageId;
        $chapterTeamInfo['times'] = $times;
        unset($chapterTeamInfo['win_list']);
        $this->redis->addPlayerChapterHistory($this->uid, $chapterTeamInfo,$this->playerExpireTime);
    }

    //常规赛排名
    public function regularRank($seasonStageId){
        $staticSeason = Static_Data::getSeasonStage($seasonStageId);
        if(empty($staticSeason['state']) || empty($staticSeason['num'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $numList = Static_Data::getSeasonStageList();
        if(empty($numList[$staticSeason['num']])){
            E(Constant_Status::SEASON_STAGE_IS_LOCKED);
        }
        $currStageId = $numList[$staticSeason['num']];
        if($currStageId != $seasonStageId){
            E(Constant_Status::PARAM_ERROR);
        }
        $playerChapter = $this->redis->getPlayerChapter($this->uid, $currStageId);
        //本章节未开启
        if(empty($playerChapter['team_id'])){
            E(Constant_Status::SEASON_STAGE_NOT_JOIN);
        }
        //玩家球队信息
        $playerTeamId = $playerChapter['team_id'];
        $divisionRanks = [];
        $teamIds = Static_Data::getTeamList();
        $times = !empty($playerChapter['times'])?$playerChapter['times']:0;
        $chapterTeams = $this->redis->pGetChapterTeams($this->uid, $currStageId, $times, $teamIds);
        $chapterTeamInfos = array();
        foreach ($teamIds as $idx => $teamId) {
            $teamInfo = $chapterTeams[$idx];
            foreach (array('win', 'lose') as $field){
                if(empty($teamInfo[$field])){
                    $teamInfo[$field] = 0;
                }
            }
            $chapterTeamInfos[$teamId] = $teamInfo;
            $chapterTeamInfos[$teamId]['is_player'] = $teamId == $playerTeamId?1:0;
        }
        foreach ($chapterTeamInfos as $cTeamId => $cTeamInfo) {
            $staticTeam = Static_Data::getTeamInfo($cTeamId);
            //1=东部 2=西部
            $divisionRanks[$staticTeam['division']][$cTeamId] = $this->rankScore($cTeamInfo);
        }

        $list = array();
        $playerRank = 0;
        foreach ($divisionRanks as $division => $sorts) {
            arsort($sorts);
            $rank = 0;
            if(!isset($list[$division])){
                $list[$division] = array(
                    'division'=>$division,
                    'list'=>array(),
                );
            }
            foreach ($sorts as $oTeamId => $sortVal) {
                ++$rank;
                if($oTeamId == $playerTeamId){
                    $playerRank = $rank;
                }
                $list[$division]['list'][] = array(
                    'team_id'=>$oTeamId,
                    'is_player'=>$chapterTeamInfos[$oTeamId]['is_player'],
                    'win'=>$chapterTeamInfos[$oTeamId]['win'],
                    'lose'=>$chapterTeamInfos[$oTeamId]['lose'],
                );
            }
        }
        $playerStaticTeam = Static_Data::getTeamInfo($playerTeamId);
        $result = array(
            'list'=>$list,
            'player_rank'=>$playerRank,
            'player_team_id' =>$playerTeamId,
            'player_team_division'=>$playerStaticTeam['division'],
        );
        return $result;
    }

    /**
     * npc战斗
     * @param $currStageId
     * @param $leftTeamId
     * @param $rightTeamId
     * @param $npcWinRate
     * @return int
     * @throws Exception
     */
    public function npcFight($currStageId, $leftTeamId, $rightTeamId, $npcWinRate){
        $leftSeasonNpc = Static_Data::getSeasonNpcInfo($currStageId, $leftTeamId, Model_User_Season::SEASON_TYPE_STAGE);
        $rightSeasonNpc = Static_Data::getSeasonNpcInfo($currStageId, $rightTeamId, Model_User_Season::SEASON_TYPE_STAGE);
        if(empty($leftSeasonNpc['ability']) || empty($rightSeasonNpc['ability'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        if($leftSeasonNpc['ability'] >= $rightSeasonNpc['ability']){
            $highTeamId = $leftTeamId;
            $lowerTeamId = $rightTeamId;
        }else{
            $highTeamId = $rightTeamId;
            $lowerTeamId = $leftTeamId;
        }
        $diffAbility = $leftSeasonNpc['ability'] - $rightSeasonNpc['ability'];
        $diffAbsAbility = abs($diffAbility);
        //正序
        ksort($npcWinRate);
        $winner =  0;
        foreach ($npcWinRate as $diff => $winRate){
            if($diffAbsAbility <= $diff){
                $rand = rand(1, 100);
                if($rand <= $winRate){
                    $winner = $highTeamId;
                }else{
                    $winner = $lowerTeamId;
                }
                break;
            }
        }
        //战斗失败
        if(empty($winner) ){
            E(Constant_Status::FIGHT_FAIL);
        }
        return $winner;
    }

    /**
     * 战斗
     * @param $currStageId
     * @param $fightTeamId
     * @return array
     * @throws Exception
     */
    public function seasonStageFight($currStageId, $fightTeamId){
        $seasonNpc = Static_Data::getSeasonNpcInfo($currStageId, $fightTeamId, Model_User_Season::SEASON_TYPE_STAGE);
        if(empty($seasonNpc['ability'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        //比较战力
        $lineupId =  M('User_Lineup')->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON_STAGE);
        if(empty($lineupId)){
            E(Constant_Status::LINEUP_CARD_POS_EMPTY);
        }
        $lineupInfo = Redis("Lineup")->getLineupInfo($lineupId);
        if(empty($lineupInfo['ability'])){
            E(Constant_Status::LINEUP_CARD_POS_EMPTY);
        }
        $diffAbility = $lineupInfo['ability'] - $seasonNpc['ability'];
        $diffAbsAbility = abs($diffAbility);

        $fightParam = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SEASON_STAGE_SCORE, true);
        if(empty($fightParam['basic']) || empty($fightParam['diff'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $playerScore = rand($fightParam['basic']['min'], $fightParam['basic']['max']);
        $diffs = $fightParam['diff'];
        ksort($diffs);
        $diffScore = 0;
        foreach ($diffs as $maxDiff=>$diffRow){
            if($diffAbsAbility < $maxDiff){
                $diffScore = rand($diffRow['min'], $diffRow['max']);
                break;
            }
        }
        if(empty($diffScore)){
            $diffScore = rand(1, 10);
        }
        $npcScore = $diffAbility >= 0?$playerScore - $diffScore:$playerScore + $diffScore;
        return array($playerScore, $npcScore);
    }

    /**
     * 季后赛赛程
     * @param $seasonStageId
     * @param int $checkRound
     * @return array
     * @throws Exception
     */
    public function playoffSchedule($seasonStageId, $checkRound = 0){
        $staticSeason = Static_Data::getSeasonStage($seasonStageId);
        if(empty($staticSeason['state']) || empty($staticSeason['num'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $numList = Static_Data::getSeasonStageList();
        if(empty($numList[$staticSeason['num']])){
            E(Constant_Status::SEASON_STAGE_IS_LOCKED);
        }
        $currStageId = $numList[$staticSeason['num']];
        if($currStageId != $seasonStageId){
            E(Constant_Status::PARAM_ERROR);
        }
        $playerChapter = $this->redis->getPlayerChapter($this->uid, $currStageId);
        //本章节未开启
        if(empty($playerChapter['team_id'])){
            E(Constant_Status::SEASON_STAGE_NOT_JOIN);
        }
        //常规赛未结束
        if(empty($playerChapter['regular_end_time'])){
            E(Constant_Status::SEASON_STAGE_SCHEDULE_NOT_END);
        }

        if(empty($playerChapter['playoff_round'])){
            E(Constant_Status::SEASON_STAGE_NO_SCHEDULE);
        }
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SEASON_STAGE, true);
        if(!$paramData['day_free_times'] || !isset($paramData['reset_cost_type']) || !isset($paramData['reset_cost'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        //玩家球队信息
        $playerTeamId = $playerChapter['team_id'];
        $times = !empty($playerChapter['times'])?$playerChapter['times']:0;
        $playerChapterTeam = $this->redis->getPlayerChapterTeam($this->uid, $currStageId, $times, $playerTeamId);

        if(empty($checkRound)){
            $checkRound = $playerChapter['playoff_round'];
        }
        if(!tt_is_int($checkRound) || $checkRound < 1 || $checkRound > 4){
            E(Constant_Status::PARAM_ERROR);
        }

        $teamIds = Static_Data::getTeamList();
        $chapterTeams = $this->redis->pGetChapterTeams($this->uid, $currStageId, $times, $teamIds);
        $chapterTeamInfos = array();

        $lineupId =  M('User_Lineup')->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON_STAGE);
        if(empty($lineupId)){
            E(Constant_Status::LINEUP_CARD_POS_EMPTY);
        }
        $playerLineupInfo = Redis("Lineup")->getLineupInfo($lineupId);
        if(empty($playerLineupInfo['ability'])){
            E(Constant_Status::LINEUP_CARD_POS_EMPTY);
        }

        $playerAbility = $playerLineupInfo['ability'];
        foreach ($teamIds as $idx => $teamId) {
            $teamInfo = $chapterTeams[$idx];
            if(empty($teamInfo['round_pos_'.$checkRound])){
                continue;
            }
            //总决赛不分东西部
            if($checkRound == 4){
                $division = 0;
            }else{
                $staticTeam = Static_Data::getTeamInfo($teamId);
                $division = $staticTeam['division'];
            }
            $teamInfo['team_id'] = $teamId;
            if(!isset($chapterTeamInfos[$division])){
                $chapterTeamInfos[$division] = array();
            }
            $seasonNpc = Static_Data::getSeasonNpcInfo($currStageId, $teamId, Model_User_Season::SEASON_TYPE_STAGE);
            if(empty($seasonNpc['ability'])){
                E(Constant_Status::CONFIG_ERROR);
            }
            $showTeam = array(
                'team_id'=>$teamId,
                'round_win'=>!empty($teamInfo['round_win_'.$checkRound])?$teamInfo['round_win_'.$checkRound]:0,
                'round_lose'=>!empty($teamInfo['round_los_'.$checkRound])?$teamInfo['round_losn_'.$checkRound]:0,
                'is_player'=>$teamId == $playerTeamId?1:0,
                'ability'=>$teamId == $playerTeamId?$playerAbility:$seasonNpc['ability'],
            );
            $chapterTeamInfos[$division][$teamInfo['round_pos_'.$checkRound]] = $showTeam;
        }

        $roundTeams = array(1=>8,2=>4,3=>2,4=>2);
        $list = array();
        foreach ($chapterTeamInfos as $division=>$divList){
            ksort($divList);
            if(count($divList) != $roundTeams[$checkRound]){
                E(Constant_Status::DATA_EXCEPTION);
            }
            $indexStart = 1;
            $indexEnd = count($divList);

            if($division == 2){
                $indexStart = count($divList) + 1;
                $indexEnd = count($divList) * 2;
            }
            for ($index = $indexStart; $index <= $indexEnd; $index=$index +2){
                $leftTeam = $divList[$index];
                $rightTeam = $divList[$index + 1];
                if($division){
                    $list[$division][] = array(
                        'host'=>$leftTeam,
                        'guest'=>$rightTeam
                    );
                }else{
                    $list[] = array(
                        'host'=>$leftTeam,
                        'guest'=>$rightTeam
                    );
                }
            }
        }
        $playoffWin = $playoffLose = 0;
        for ($round =1;$round<=4;$round ++){
            if(!empty($playerChapterTeam['round_win_'.$round])){
                $playoffWin += $playerChapterTeam['round_win_'.$round];
            }
            if(!empty($playerChapterTeam['round_lose_'.$round])){
                $playoffLose += $playerChapterTeam['round_lose_'.$round];
            }
        }

        $today = date("Ymd");
        $player = Redis('Player')->getPlayerById($this->uid, ['vip']);
        $dayLimitTimes = M('User_VipPrivilege')->vvip(Model_User_VipPrivilege::VIP_TYPE_SEASON_STAGE_POWER_BUY_TIMES, $player['vip']);
        $buyedTimes = $this->redis->getDayBuyPowerTimes($today, $this->uid);
        M('User_Flag')->triggerFlag($this->uid, 'seasonStage');
        $playerStaticTeam = Static_Data::getTeamInfo($playerTeamId);
        $result = array(
            'list'=>$list,
            'left_free_times'=>$this->getFreeLeft(),
            'reset_cost_type'=>$paramData['reset_cost_type'],
            'reset_cost'=>$paramData['reset_cost'],
            'playoff_win'=>$playoffWin,
            'playoff_lose'=>$playoffLose,
            'curr_round'=>$playerChapter['playoff_round'],

            'buyed_power_times'=>$buyedTimes,
            'max_buy_power_times'=>$dayLimitTimes,
            'buy_power_cost_type'=>$paramData['buy_power_cost_type'],
            'buy_power_cost'=>$paramData['buy_power_cost'],
            'power_single_buy'=>$paramData['power_single_buy'],

            'player_team_id' =>$playerTeamId,
            'player_team_division'=>$playerStaticTeam['division'],
        );
        return $result;
    }

    /**
     * 季后赛战斗
     * @param $seasonStageId
     * @return array
     * @throws Exception
     */
    public function playoffFight($seasonStageId){
        $this->addLock();
        $staticSeason = Static_Data::getSeasonStage($seasonStageId);
        if(empty($staticSeason['state']) || empty($staticSeason['num'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $numList = Static_Data::getSeasonStageList();
        if(empty($numList[$staticSeason['num']])){
            E(Constant_Status::SEASON_STAGE_IS_LOCKED);
        }
        $currStageId = $numList[$staticSeason['num']];
        if($currStageId != $seasonStageId){
            E(Constant_Status::PARAM_ERROR);
        }
        $currStageInfo = Static_Data::getSeasonStage($currStageId);
        if(empty($currStageInfo['state']) || empty($currStageInfo['cost'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $currNum = $currStageInfo['num'];
        $playerSeasonStage = $this->redis->getPlayerSeasonStage($this->uid);
        if(!isset($playerSeasonStage['max_num']) || $playerSeasonStage['max_num'] == 0){
            $playerSeasonStage['max_num'] = 1;
        }
        $playerChapter = $this->redis->getPlayerChapter($this->uid, $currStageId);
        //本章节未开启
        if(empty($playerChapter['team_id'])){
            E(Constant_Status::SEASON_STAGE_NOT_JOIN);
        }
        //常规赛未结束
        if(empty($playerChapter['regular_end_time'])){
            E(Constant_Status::SEASON_STAGE_SCHEDULE_NOT_END);
        }

        if(empty($playerChapter['playoff_round'])){
            E(Constant_Status::SEASON_STAGE_NO_SCHEDULE);
        }

        if(!empty($playerChapter['end_time'])){
            E(Constant_Status::SEASON_STAGE_IS_PASS);
        }
        //玩家球队信息
        $nowTime = tt_time();
        $playerTeamId = $playerChapter['team_id'];
        $currRound = $playerChapter['playoff_round'];
        $times = !empty($playerChapter['times'])?$playerChapter['times']:0;
        $playerChapterTeam = $this->redis->getPlayerChapterTeam($this->uid, $currStageId, $times, $playerTeamId);
        if(!empty($playerChapterTeam['out_time']) || !empty($playerChapterTeam['out_round'])){
            E(Constant_Status::SEASON_STAGE_IS_END);
        }
        $playerChapterTeam['team_id'] = $playerTeamId;
        if(empty($playerChapterTeam['round_pos_'.$currRound])){
            E(Constant_Status::SEASON_STAGE_NO_SCHEDULE);
        }
        if(empty($playerChapterTeam['round_win_'.$currRound])){
            $playerChapterTeam['round_win_'.$currRound] = 0;
        }
        if(empty($playerChapterTeam['round_lose_'.$currRound])){
            $playerChapterTeam['round_lose_'.$currRound] = 0;
        }
        $fightNum = $playerChapterTeam['round_win_'.$currRound] + $playerChapterTeam['round_lose_'.$currRound];
        $playerPos = $playerChapterTeam['round_pos_'.$currRound];
        $mode = $playerPos % 2;
        //玩家主场
        $isPlayerUpper = 0;
        if($mode == 0){
            //客
            $againstPos = $playerPos - 1;
        }else{
            $againstPos = $playerPos + 1;
            //主
            $isPlayerUpper = 1;
        }

        $teamIds = Static_Data::getTeamList();
        $chapterTeams = $this->redis->pGetChapterTeams($this->uid, $currStageId, $times, $teamIds);
        $fightTeamId = 0;
        $otherFightList = array();
        foreach ($teamIds as $idx => $teamId) {
            $teamInfo = $chapterTeams[$idx];
            $teamInfo['team_id'] = $teamId;
            if(empty($teamInfo['round_pos_'.$currRound])){
                continue;
            }
            if($teamInfo['round_pos_'.$currRound] == $againstPos){
                $fightTeamId = $teamId;
            }

            if(empty($teamInfo['round_win_'.$currRound])){
                $teamInfo['round_win_'.$currRound] = 0;
            }

            if(empty($teamInfo['round_lose_'.$currRound])){
                $teamInfo['round_lose_'.$currRound] = 0;
            }

            //总决赛不分东西部
            if($currRound == 4){
                $division = 0;
            }else{
                $staticTeam = Static_Data::getTeamInfo($teamId);
                $division = $staticTeam['division'];
            }
            if(!isset($otherFightList[$division])){
                $otherFightList[$division] = array();
            }
            if($teamId != $fightTeamId && $teamId != $playerTeamId){
                $otherPos = $teamInfo['round_pos_'.$currRound];
                $group = ceil($otherPos / 2);
                if(!isset($otherFightList[$division][$group])){
                    $otherFightList[$division][$group] = array();
                }
                $otherMode = $otherPos % 2;
                if($otherMode == 0){
                    $otherFightList[$division][$group]['right'] = $teamInfo;
                }else{
                    $otherFightList[$division][$group]['left'] = $teamInfo;
                }
            }
        }

        if(empty($fightTeamId)){
            E(Constant_Status::DATA_EXCEPTION);
        }
        $exchange = array();
        //TODO::季后赛单轮奖励
        //比赛扣体力
        $today = date("Ymd");
        $todayTime = strtotime($today);
        $playerCostNum = $currStageInfo['cost'];
        $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('season_stage_time', 'season_stage_left'));
        //今日免费次数未领取
        if(empty($playerExtra['season_stage_time']) || $playerExtra['season_stage_time'] < $todayTime){
            $playerExtra['season_stage_left'] = 0;
        }
        //免费
        if($playerExtra['season_stage_left'] > 0){
            $playerCostNum = 0;
            $playerExtra['season_stage_left'] -= 1;
            Redis('PlayerExtra')->savePlayerExtra($this->uid, array('season_stage_left'=>$playerExtra['season_stage_left']), $this->playerExpireTime);
        }else{
            tt_cost_to_exchange(array(array($currStageInfo['cost_type'] , 0 , $playerCostNum)), $exchange);
        }

        $fightParam = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SEASON_STAGE_SCORE, true);
        if(empty($fightParam['basic']) || empty($fightParam['diff']) || empty($fightParam['npc_win_rate'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        $npcWinRate = $fightParam['npc_win_rate'];

        $newFightNum = $fightNum + 1;

        $isPlayerHost = 0;
        if($isPlayerUpper && $newFightNum % 2 == 1){
            $isPlayerHost = 1;
        }
        list($playerScore, $npcScore) = $this->seasonStageFight($currStageId, $fightTeamId);
        $isWin = $playerScore >= $npcScore?1:0;
        $matchInfo = array(
            'host_id'=>$isPlayerHost ?$playerTeamId:$fightTeamId,
            'guest_id'=>$isPlayerHost ?$fightTeamId:$playerTeamId,
            'host_score'=>$isPlayerHost ?$playerScore:$npcScore,
            'guest_score'=>$isPlayerHost ?$npcScore:$playerScore,
            'player_team_id'=>$playerTeamId,
        );
        if($isWin){
            $playerChapterTeam['round_win_'.$currRound] ++;
            $this->redis->setChapterTeam($this->uid, $currStageId, $times, $playerTeamId ,array('round_win_'.$currRound=>$playerChapterTeam['round_win_'.$currRound]), $this->playerExpireTime);
            $this->redis->setChapterTeam($this->uid, $currStageId, $times, $fightTeamId ,array('round_lose_'.$currRound=>$playerChapterTeam['round_win_'.$currRound]), $this->playerExpireTime);
        }else{
            $playerChapterTeam['round_lose_'.$currRound] ++;
            $this->redis->setChapterTeam($this->uid, $currStageId, $times, $playerTeamId ,array('round_lose_'.$currRound=>$playerChapterTeam['round_lose_'.$currRound]), $this->playerExpireTime);
            $this->redis->setChapterTeam($this->uid, $currStageId, $times, $fightTeamId , array('round_win_'.$currRound=>$playerChapterTeam['round_lose_'.$currRound]), $this->playerExpireTime);
        }
        $isPlayerOut = $isPlayerChampion = $isPerfectSeason = 0;
        //玩家胜||负4场,本轮结束
        if($playerChapterTeam['round_win_'.$currRound] >= 4 || $playerChapterTeam['round_lose_'.$currRound] >= 4){
            $newFightNum = 7;
        }
        $updateArr = $enterList = array();

        //玩家淘汰
        if($playerChapterTeam['round_lose_'.$currRound] >= 4){
            $isPlayerOut = 1;
            $updateArr['out_time'] = $nowTime;
            $this->redis->setChapterTeam($this->uid, $currStageId, $times, $playerTeamId,array('out_round'=> $currRound, 'out_time'=>$nowTime), $this->playerExpireTime);
            //打满常规赛加入玩家历史记录
            $playerChapterTeam['out_round'] = $currRound;
            $this->addHistoryList($currStageId, $times, $playerTeamId, $playerChapterTeam);
        }
        //玩家进入下一轮
        if($playerChapterTeam['round_win_'.$currRound] >= 4){
            $enterList[$playerPos] = $playerChapterTeam;
            //对手被淘汰
            $this->redis->setChapterTeam($this->uid, $currStageId, $times, $fightTeamId,array('out_round'=> $currRound, 'out_time'=>$nowTime), $this->playerExpireTime);
        }

        //本次所加场次
        $addFightNum = $newFightNum - $fightNum;
        if($otherFightList){
            foreach ($otherFightList as $division =>$divList){
                foreach ($divList as $group =>$sides){
                    $leftScore = $sides['left']['round_win_'.$currRound];
                    $rightScore = $sides['right']['round_win_'.$currRound];

                    $leftPos = $sides['left']['round_pos_'.$currRound];
                    $rightPos = $sides['right']['round_pos_'.$currRound];

                    $leftTeamId = $sides['left']['team_id'];
                    $rightTeamId = $sides['right']['team_id'];

                    //一方得4分 不用再加分数
                    if($leftScore < 4 && $rightScore < 4){
                        //一场一场加分数
                        for ($addIndex = 1; $addIndex <= $addFightNum; $addIndex ++){
                            $winner = $this->npcFight($currStageId, $leftTeamId, $rightTeamId, $npcWinRate);
                            if($winner == $leftTeamId){
                                $leftScore += 1;
                            }else{
                                $rightScore += 1;
                            }
                            $this->redis->setChapterTeam($this->uid, $currStageId, $times, $sides['left']['team_id'] ,array('round_win_'.$currRound=>$leftScore,'round_lose_'.$currRound=>$rightScore), $this->playerExpireTime);
                            $this->redis->setChapterTeam($this->uid, $currStageId, $times, $sides['right']['team_id'] ,array('round_win_'.$currRound=>$rightScore,'round_lose_'.$currRound=>$leftScore), $this->playerExpireTime);
                            if($leftScore >= 4 || $rightScore >= 4){
                                break;
                            }
                        }
                    }

                    //本轮结束,淘汰NPC
                    if($newFightNum >= 7){
                        $sides['left']['round_win_'.$currRound] = $leftScore;
                        $sides['left']['round_lose_'.$currRound] = $rightScore;
                        $sides['right']['round_win_'.$currRound] = $rightScore;
                        $sides['right']['round_lose_'.$currRound] = $leftScore;

                        if($leftScore > $rightScore){
                            $this->redis->setChapterTeam($this->uid, $currStageId, $times, $sides['right']['team_id'] ,array('out_round'=>$currRound, 'out_time'=>$nowTime), $this->playerExpireTime);
                            $enterList[$leftPos] = $sides['left'];
                        }else{
                            $this->redis->setChapterTeam($this->uid, $currStageId, $times, $sides['left']['team_id'] ,array('out_round'=>$currRound, 'out_time'=>$nowTime), $this->playerExpireTime);
                            $enterList[$rightPos] = $sides['right'];
                        }
                    }

                }
            }
        }
        $roundTeams = array(1=>16,2=>8,3=>4,4=>2);
        if($newFightNum >= 7 && !$isPlayerOut && $currRound < 4){
            $newRound = $currRound + 1;
            //晋级球队数量必须一致
            if(count($enterList) != $roundTeams[$newRound]){
                E(Constant_Status::FIGHT_FAIL);
            }
            foreach ($enterList as $lastPos =>$posTeamInfo){
                $newPos = ceil($lastPos / 2);
                $this->redis->setChapterTeam($this->uid, $currStageId, $times, $posTeamInfo['team_id'] ,array('round_pos_'.$newRound=>$newPos), $this->playerExpireTime);
            }
            //进入下一轮
            $updateArr['playoff_round'] = $newRound;
            //季后赛进入下一轮成就++
            $this->redis->hincrPlayerSeasonStageAchieve($this->uid, $currStageId,self::ACHIEVE_TYPE_PLAYOFF_ROUND, $newRound, 1, $this->playerExpireTime);
            //季后赛进入第一轮奖励++
            $currStagePlayoff = Static_Data::getSeasonStageDetail($currStageId, self::MATCH_TYPE_PLAYOFF, $newRound);
            if(!empty($currStagePlayoff['reward']) || !empty($currStagePlayoff['state'])){
                $playoffReward = Static_Data::getRewardDetailInfo($currStagePlayoff['reward']);
                tt_reward_to_exchange($playoffReward['awards'], $exchange);
            }
        }

        //玩家总冠军
        if($newFightNum >= 7 && $currRound == 4 && $playerChapterTeam['round_win_'.$currRound] >= 4){
            $updateArr['end_time'] = $nowTime;
            $updateArr['pass_time'] = $nowTime;
            $updateArr['out_time'] = $nowTime;
            //首次通关指定章节
            if(empty($playerChapter['pass_time'])){
                M('Common_Tracer')->activity([
                    Constant_Param::ACTIVITY_FIRST_PASS_SEASON_SATGE => 1,
                ], $this->uid, $nowTime,[
                    Constant_Param::ACTIVITY_FIRST_PASS_SEASON_SATGE => $currStageId,
                ], tt_monday_date_format());
            }
            $isPlayerChampion = 1;
            //玩家最大可开启关卡
            if($currNum == $playerSeasonStage['max_num']){
                $nextNum = $currNum + 1;
                if(!empty($numList[$nextNum])){
                    $this->redis->setPlayerSeasonStage($this->uid, array('max_num'=>$nextNum), $this->playerExpireTime);
                }
            }

            $this->redis->setChapterTeam($this->uid, $currStageId, $times, $playerTeamId, array('out_round'=> 5, 'out_time'=>$nowTime), $this->playerExpireTime);
            //季后赛进入下一轮成就++
            $this->redis->hincrPlayerSeasonStageAchieve($this->uid, $currStageId,self::ACHIEVE_TYPE_PLAYOFF_ROUND, 5, 1, $this->playerExpireTime);
            //指定球队指定赛季获得总冠军
            $this->redis->hincrPlayerSeasonStageAchieve($this->uid, $currStageId,self::ACHIEVE_TYPE_TEAM_CHAMPION, $playerTeamId, 1, $this->playerExpireTime);

            //打满常规赛加入玩家历史记录
            $playerChapterTeam['out_round'] = 5;
            $this->addHistoryList($currStageId, $times, $playerTeamId, $playerChapterTeam);

            //季后赛总冠军奖励++
            $currStagePlayoffCham = Static_Data::getSeasonStageDetail($currStageId, self::MATCH_TYPE_PLAYOFF, 5);
            if(!empty($currStagePlayoffCham['reward']) || !empty($currStagePlayoffCham['state'])){
                $playoffChamReward = Static_Data::getRewardDetailInfo($currStagePlayoffCham['reward']);
                tt_reward_to_exchange($playoffChamReward['awards'], $exchange);
            }


            //完美赛季成就++
            if(empty($playerChapterTeam['lose']) && $playerChapterTeam['win'] >= 82){
                $playoffWin = $playoffLose = 0;
                for ($round =1;$round<=4;$round ++){
                    if(!empty($playerChapterTeam['round_win_'.$round])){
                        $playoffWin += $playerChapterTeam['round_win_'.$round];
                    }
                    if(!empty($playerChapterTeam['round_lose_'.$round])){
                        $playoffLose += $playerChapterTeam['round_lose_'.$round];
                    }
                }
                //季后赛未尝一败
                if(empty($playoffLose) && $playoffWin >= 16){
                    $isPerfectSeason = 1;
                    $this->redis->hincrPlayerSeasonStageAchieve($this->uid, $currStageId,self::ACHIEVE_TYPE_PERFECT_SEASON, 0, 1, $this->playerExpireTime);
                    $updateArr['perfect_season'] = tt_create_rkey(array($times, $playerTeamId));
                }
            }
        }

        $exchangeResult = M('User_Player')->exchange($exchange);

        if($updateArr){
            $this->redis->setPlayerChapter($this->uid, $currStageId, $updateArr, $this->playerExpireTime);
        }
        M('User_Flag')->triggerFlag($this->uid, 'seasonStage');
        //活动计数，季后赛也算
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_FIGHT_SEASON_STAGE_TIMES => 1,
        ], $this->uid, $nowTime, [], tt_monday_date_format());


        $result = array(
            'is_out'=>$isPlayerOut,
            'is_perfect_season'=>$isPerfectSeason,
            'is_champion'=>$isPlayerChampion,
            'exchange' => $exchangeResult,
            'curr_round'=>!empty($newRound)?$newRound:$currRound,
            'update'=>$updateArr,
            'round_fight_num'=>$newFightNum,
            'match_info'=>$matchInfo,
        );
        return $result;
    }

    /**
     * 成就列表
     * 一个类型显示一个最近未完成||未领奖得数据
     */
    public function achievementList($flag = 0){
        $list = array();
        $typeList = Static_Data::getSeasonStageAchievementTypes();
        foreach ($typeList as $typeStr){
            list($season, $type, $subType) = explode(":", $typeStr);
            $ids = Static_Data::getSeasonStageAchievementList($season, $type, $subType);
            if(empty($ids)){
                continue;
            }
            $playerAchieve = $this->redis->getPlayerSeasonStageAchieve($this->uid, $season, $type, $subType);
            if(empty($playerAchieve['num'])){
                $playerAchieve['num'] = 0;
            }
            $rewardList = !empty($playerAchieve['reward_list'])?json_decode($playerAchieve['reward_list'], true):array();
            foreach ($ids as $id){
                $achieveInfo = Static_Data::getSeasonStageAchievement($id);
                if(empty($achieveInfo)){
                    continue;
                }

                //红点
                if($playerAchieve['num'] >= $achieveInfo['num'] && empty($rewardList[$achieveInfo['num']]) && $flag){
                    return 1;
                }

                //未完成 || 未领奖
                if($playerAchieve['num'] < $achieveInfo['num'] || ($playerAchieve['num'] >= $achieveInfo['num'] && empty($rewardList[$achieveInfo['num']]))){
                    $rewardInfo = Static_Data::getRewardDetailInfo($achieveInfo['reward_detail_id']);
                    $list[] = array(
                        'id'=>$id,
                        'title'=>$achieveInfo['title'],
                        'need_num'=>$achieveInfo['num'],
                        'player_num'=>$playerAchieve['num'],
                        'reward_list'=>tt_get_view_rewards($rewardInfo['awards']),
                    );
                    break;
                }
            }
        }
        if($flag){
            return 0;
        }
        $result = array(
            'list'=>$list,
        );
        return $result;
    }

    /**
     * 成就领奖
     * @param $id
     * @return array
     * @throws Exception
     */
    public function rewardAchievement($id){
        //功能开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_SEASON_STAGE)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $this->addLock();
        $achieveInfo = Static_Data::getSeasonStageAchievement($id);
        if(empty($achieveInfo['state'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $playerAchieve = $this->redis->getPlayerSeasonStageAchieve($this->uid, $achieveInfo['season'], $achieveInfo['type'], $achieveInfo['sub_type']);
        if(empty($playerAchieve['num'])){
            E(Constant_Status::SEASON_STAGE_ACHIEVE_SHORT);
        }
        //数量不足
        if($playerAchieve['num'] < $achieveInfo['num']){
            E(Constant_Status::SEASON_STAGE_ACHIEVE_SHORT);
        }
        $rewardList = !empty($playerAchieve['reward_list'])?json_decode($playerAchieve['reward_list'], true):array();
        //已领奖
        if(!empty($rewardList[$achieveInfo['num']])){
            E(Constant_Status::SEASON_STAGE_ACHIEVE_REWARDED);
        }
        $exchange = array();
        $staticRewardDetail = Static_Data::getRewardDetailInfo($achieveInfo['reward_detail_id']);
        tt_reward_to_exchange($staticRewardDetail['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        $rewardList[$achieveInfo['num']] = $id;
        $this->redis->setPlayerSeasonStageAchieve($this->uid, $achieveInfo['season'], $achieveInfo['type'], $achieveInfo['sub_type'], array('reward_list'=>json_encode($rewardList)), $this->playerExpireTime);
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'seasonStage');
        $result = array(
            'exchange' => $exchangeResult,
        );
        return $result;
    }

    /**
     * 玩家历史记录
     * @return array
     */
    public function historyList(){
        $list = array();
        $hisList = $this->redis->getPlayerChapterHistory($this->uid);
        $maxNum = 30;
        $seasonList = array();
        if($hisList){
            foreach ($hisList as $str){
                $playerChapterTeam = json_decode($str, true);
                $playoffWin = $playoffLose = 0;
                for ($round =1;$round<=4;$round ++){
                    if(!empty($playerChapterTeam['round_win_'.$round])){
                        $playoffWin += $playerChapterTeam['round_win_'.$round];
                    }
                    if(!empty($playerChapterTeam['round_lose_'.$round])){
                        $playoffLose += $playerChapterTeam['round_lose_'.$round];
                    }
                }
                $str = tt_create_rkey(array($playerChapterTeam['season_id'], $playerChapterTeam['times']));
                //过滤重复数据
                if(isset($seasonList[$str])){
                    continue;
                }
                $seasonList[$str] = $playerChapterTeam['team_id'];
                $stageInfo = Static_Data::getSeasonStage($playerChapterTeam['season_id']);
                $info = array(
                    'season'=>$stageInfo['season'],
                    'name'=>$stageInfo['name'],
                    'team_id'=>!empty($playerChapterTeam['team_id'])?$playerChapterTeam['team_id']:0,
                    'win'=>!empty($playerChapterTeam['win'])?$playerChapterTeam['win']:0,
                    'lose'=>!empty($playerChapterTeam['lose'])?$playerChapterTeam['lose']:0,
                    'playoff_win'=>$playoffWin,
                    'playoff_lose'=>$playoffLose,
                    'rank'=>!empty($playerChapterTeam['rank'])?$playerChapterTeam['rank']:0,
                    'out_round'=>!empty($playerChapterTeam['out_round'])?$playerChapterTeam['out_round']:0,
                    'perfect_season'=>0,
                );
                if(empty($info['lose']) && $info['win'] == 82 && empty($info['playoff_lose']) && $info['playoff_win'] >= 14){
                    $info['perfect_season'] = 1;
                }
                $list[] = $info;
                if(count($list) >= $maxNum){
                    break;
                }
            }
        }
        $result = array(
            'list'=>$list,
        );
        return $result;
    }

    /**
     * 季后赛赛程详情
     */
    public function playoffDetail($seasonStageId){
        $staticSeason = Static_Data::getSeasonStage($seasonStageId);
        if(empty($staticSeason['state']) || empty($staticSeason['num'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $numList = Static_Data::getSeasonStageList();
        if(empty($numList[$staticSeason['num']])){
            E(Constant_Status::SEASON_STAGE_IS_LOCKED);
        }
        $currStageId = $numList[$staticSeason['num']];
        if($currStageId != $seasonStageId){
            E(Constant_Status::PARAM_ERROR);
        }
        $playerChapter = $this->redis->getPlayerChapter($this->uid, $currStageId);
        //本章节未开启
        if(empty($playerChapter['team_id'])){
            E(Constant_Status::SEASON_STAGE_NOT_JOIN);
        }
        //常规赛未结束
        if(empty($playerChapter['playoff_round'])){
            E(Constant_Status::SEASON_STAGE_NO_SCHEDULE);
        }
        //玩家球队信息
        $playerTeamId = $playerChapter['team_id'];
        $times = !empty($playerChapter['times'])?$playerChapter['times']:0;
        $currRound = $playerChapter['playoff_round'];
        $playerChapterTeam = $this->redis->getPlayerChapterTeam($this->uid, $currStageId, $times, $playerTeamId);
        if(empty($playerChapterTeam['round_pos_'.$currRound])){
            E(Constant_Status::SEASON_STAGE_NO_SCHEDULE);
        }
        $playerPos = $playerChapterTeam['round_pos_'.$currRound];
        $mode = $playerPos % 2;
        if($mode == 0){
            $againstPos = $playerPos - 1;
        }else{
            $againstPos = $playerPos + 1;
        }
        $teamIds = Static_Data::getTeamList();
        $chapterTeams = $this->redis->pGetChapterTeams($this->uid, $currStageId, $times, $teamIds);
        $fightTeamId = 0;
        foreach ($teamIds as $idx => $teamId) {
            $teamInfo = $chapterTeams[$idx];
            $teamInfo['team_id'] = $teamId;
            if(empty($teamInfo['round_pos_'.$currRound])){
                continue;
            }
            if($teamInfo['round_pos_'.$currRound] == $againstPos){
                $fightTeamId = $teamId;
                break;
            }
        }
        if(empty($fightTeamId)){
            E(Constant_Status::SEASON_STAGE_NO_SCHEDULE);
        }
        $seasonNpc = Static_Data::getSeasonNpcInfo($currStageId, $fightTeamId, Model_User_Season::SEASON_TYPE_STAGE);
        if(empty($seasonNpc)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $lineup = M('User_Lineup')->getNPCLineup($seasonNpc['npc_id'], [], $seasonNpc['npc_float_attr_num']);

        //比较战力
        $lineupId =  M('User_Lineup')->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON_STAGE);
        if(empty($lineupId)){
            E(Constant_Status::LINEUP_CARD_POS_EMPTY);
        }
        $playerLineupInfo = Redis("Lineup")->getLineupInfo($lineupId);
        if(empty($playerLineupInfo['ability'])){
            E(Constant_Status::LINEUP_CARD_POS_EMPTY);
        }
        //晋级到下一轮的奖励
        $enterReward = array();
        $currStageDetail = Static_Data::getSeasonStageDetail($currStageId, self::MATCH_TYPE_PLAYOFF, $currRound + 1);
        if(!empty($currStageDetail['reward']) && !empty($currStageDetail['state'])){
            $fightReward = Static_Data::getRewardDetailInfo($currStageDetail['reward']);
            $enterReward = tt_get_view_rewards($fightReward['awards']);
        }
        $result = array(
            'npc_lineup'=>$lineup,
            'reward'=>$enterReward,
            'fight_team_id'=>$fightTeamId,
            'player_team_id'=>$playerTeamId,
            'player_ability'=>$playerLineupInfo['ability'],
        );
        return $result;
    }


    /**
     * 购买体力资源
     * @param $num
     * @return array
     * @throws Exception
     */
    public function buyPower($times){
        $this->addLock();
        $today = date("Ymd");
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SEASON_STAGE, true);
        if(!$paramData['buy_power_cost_type'] ||  !$paramData['buy_power_cost'] || !$paramData['power_single_buy']){
            E(Constant_Status::CONFIG_ERROR);
        }
        if(!tt_is_int($times)){
            E(Constant_Status::PARAM_ERROR);
        }
        $addPower = (int)($times * $paramData['power_single_buy']);
        if(!tt_is_int($addPower)){
            E(Constant_Status::PARAM_ERROR);
        }
        $player = Redis('Player')->getPlayerById($this->uid, ['id', 'vip']);
        $dayLimitTimes = M('User_VipPrivilege')->vvip(Model_User_VipPrivilege::VIP_TYPE_SEASON_STAGE_POWER_BUY_TIMES, $player['vip']);
        $buyedTimes = $this->redis->getDayBuyPowerTimes($today, $this->uid);
        //单日购买上限
        if(empty($dayLimitTimes) || $buyedTimes + $times > $dayLimitTimes){
            E(Constant_Status::CP_CARD_PEV_BOSS_DAILY_BUY_CHALLENGE_TOP);
        }
        $playerCostNum = intval($times * $paramData['buy_power_cost']);
        if(!tt_is_int($playerCostNum)){
            E(Constant_Status::PARAM_ERROR);
        }
        $exchange = array();
        tt_cost_to_exchange(array(array($paramData['buy_power_cost_type'] , 0 , $playerCostNum)), $exchange);
        tt_reward_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_POWER , 0 , $addPower)), $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        //玩家单日购买数量++
        $this->redis->incrDayBuyPowerTimes($today, $this->uid, $times, Model_User_Boss::BOSS_DAY_EXPIRE_SECONDS);
        $result = array(
            'times'=>$times,
            'exchange'=>$exchangeResult,
        );
        return $result;
    }

    /**
     * 赛季奖励预览
     * @param $seasonStageId
     * @return array
     * @throws Exception
     */
    public function rewardList($seasonStageId){
        $staticSeason = Static_Data::getSeasonStage($seasonStageId);
        if(empty($staticSeason['state']) || empty($staticSeason['num'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $playerSeasonStage = $this->redis->getPlayerSeasonStage($this->uid);
        if(empty($playerSeasonStage['max_num'])){
            $playerSeasonStage['max_num'] = 1;
        }
        //本章节未解锁
        if($staticSeason['num'] > $playerSeasonStage['max_num']){
            E(Constant_Status::SEASON_STAGE_IS_LOCKED);
        }
        $list = array();
        for ($round = 1; $round <= 5; $round ++){
            $currStagePlayoff = Static_Data::getSeasonStageDetail($seasonStageId, self::MATCH_TYPE_PLAYOFF, $round);
            if(empty($currStagePlayoff['state']) || empty($currStagePlayoff['reward'])){
                continue;
            }
            $showReward = Static_Data::getRewardDetailInfo($currStagePlayoff['reward']);
            $list[] = array(
                'round'=>$round,
                'reward'=>tt_get_view_rewards($showReward['awards']),
            );
        }
        $result = array(
            'season_info'=>$staticSeason,
            'list'=>$list,
        );
        return $result;
    }

    /**
     * @desc 更新赛季闯关红点
     * @return array
     * @throws Exception
     */
    public function queueUpdateFlag(){
        //功能开启了才有红点
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_SEASON_STAGE)) {
            return false;
        }
        $today = date("Ymd");
        $todayTime = strtotime($today);
        //领取今日免费次数
        $free = 0;
        $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('season_stage_time', 'season_stage_left'));
        if(empty($playerExtra['season_stage_time']) || $playerExtra['season_stage_time'] < $todayTime){
            $free = 1;
        }else{
            //广告
            $unWatchNum = M('User_Ad')->unWatchNum(Model_User_Ad::AD_TYPE_SEASON_STAGE);
            if (!empty($unWatchNum)){
                $free = 1;
            }else{
                $adHasFreeNum = $this->_getAdFreeNum($this->uid, $today);
                if (!empty($adHasFreeNum)){
                    $free = 1;
                }
            }
        }

        $achReward = 0;
        $hasAchieveReward = $this->achievementList(1);
        if($hasAchieveReward){
            $achReward = 2;
        }
        $result = $free + $achReward;
        $playerFlagInfo = M('User_Flag')->getPlayerFlag($this->uid, ['season_stage']);
        if(empty($playerFlagInfo['season_stage'])){
            $playerFlagInfo['season_stage'] = 0;
        }
        //更新红点
        if($playerFlagInfo['season_stage'] != $result){
            M('User_Flag')->setPlayerFlag(['season_stage' => $result]);
            Redis()->commitMulti();
            return array(
                'season_stage' => $result,
            );
        }else{
            return array();
        }
    }

    /**
     * @desc 获取当日免费广告次数
     * @param $playerId
     * @param $date
     * @return int|mixed
     */
    private function _getAdFreeNum($playerId, $date){
        //广告免费次数
        $playerDateInfo = Redis('PlayerExtra')->getPlayerDate($playerId, $date, ['ad_season_stage_num', 'ad_season_stage_used_num']);
        $playerDateInfo['ad_season_stage_num'] = !empty($playerDateInfo['ad_season_stage_num']) ? $playerDateInfo['ad_season_stage_num'] : 0;
        $playerDateInfo['ad_season_stage_used_num'] = !empty($playerDateInfo['ad_season_stage_used_num']) ? $playerDateInfo['ad_season_stage_used_num'] : 0;

        $adHasFreeNum = $playerDateInfo['ad_season_stage_num'] - $playerDateInfo['ad_season_stage_used_num'];
        $adHasFreeNum = ($adHasFreeNum >= 0) ? $adHasFreeNum : 0;

        return $adHasFreeNum;
    }

    /**
     * @desc 增加广告免费次数
     * @param $num
     * @return true
     */
    public function addAdFreeNum($num){
        $date = date("Ymd");
        //广告免费次数
        Redis('PlayerExtra')->hIncrByPlayerDate($this->uid, $date, ['ad_season_stage_num' => $num]);

        return true;
    }
}
