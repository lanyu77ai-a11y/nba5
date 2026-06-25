<?php
class Model_User_DeadlineSeason extends Model_User_Base {
    private $redis;

    const MONDAY_VIEW_START_HOUR = 2;//周一2点后才可以查看本期联赛

    const EXPIRE_SECONDS = 86400 * 16;

    const DEADLINE_SEASON_RANK_SCORE = 1;
    const DEADLINE_SEASON_RANK_CHAMPION = 2;


    public function __construct(){
        parent::__construct();
        $this->redis = Redis('DeadlineSeason');
    }

    /**
     * 限时联赛首页
     * @return array|mixed
     * @throws Exception
     */
    public function index(){
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_DEADLINE_SEASON)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $this->addLock();
        $nowTime = tt_time();
        //本周 && 下周
        $list = $nextList = array();
        $currPeriod = tt_monday_date_format();
        $nextPeriod = tt_monday_date_format(1);
        foreach (array(0, $currPeriod, $nextPeriod) as $showPeriod){
            $staticDeadlineSeasonIds = Static_Data::getPeriodDeadLineSeasonList($showPeriod);
            if(empty($staticDeadlineSeasonIds)){
                continue;
            }
            foreach ($staticDeadlineSeasonIds as $staticDeadlineSeasonId){
                $staticDeadlineSeason = Static_Data::getDeadLineSeasonInfo($staticDeadlineSeasonId);
                if(empty($staticDeadlineSeason['state']) || $staticDeadlineSeason['period'] != $showPeriod){
                    continue;
                }
                $staticDeadlineSeason['join_time'] = $staticDeadlineSeason['has_reward']= 0;
                //不限日期
                if (empty($showPeriod)){
                    if (empty($list[$staticDeadlineSeasonId])){
                        //格式化联盟信息(包括玩家参与信息)
                        $staticDeadlineSeason = $this->_formatDeadlineSeasonInfo($this->uid, $staticDeadlineSeason, $currPeriod);
                        //本周加入，
                        if (!empty($staticDeadlineSeason['join_time'])){
                            $staticDeadlineSeason['period'] = $currPeriod;
                            $list[$staticDeadlineSeasonId] = $staticDeadlineSeason;
                        }
                    }

                    if (empty($nextList[$staticDeadlineSeasonId])){
                        //格式化联盟信息(包括玩家参与信息)
                        $staticDeadlineSeason = $this->_formatDeadlineSeasonInfo($this->uid,$staticDeadlineSeason, $nextPeriod);
                        $staticDeadlineSeason['has_reward']= 0;
                        $staticDeadlineSeason['period'] = $nextPeriod;
                        $nextList[$staticDeadlineSeasonId] = $staticDeadlineSeason;
                    }
                }else{
                    //本周 || 下周
                    if ($showPeriod == $currPeriod){
                        //格式化联盟信息($staticDeadlineSeasonInfo)
                        $staticDeadlineSeason = $this->_formatDeadlineSeasonInfo($this->uid,$staticDeadlineSeason, $currPeriod);
                        //本周没有加入，则不显示
                        if (!empty($staticDeadlineSeason['join_time'])){
                            //常规赛红点
                            $staticDeadlineSeason['has_reward'] = 0;//$fightModel->hasNormalSeasonReward(Model_User_PlayerFight::SHOW_TYPE_DEADLINE_LEAGUE, 0, $staticDeadlineLeagueRow['id']);
                            $list[$staticDeadlineSeasonId] = $staticDeadlineSeason;
                        }
                    }elseif ($showPeriod == $nextPeriod){
                        //格式化联盟信息(包括玩家参与信息)
                        $staticDeadlineSeason = $this->_formatDeadlineSeasonInfo($this->uid,$staticDeadlineSeason, $nextPeriod);
                        $staticDeadlineSeason['has_reward']= 0;
                        $nextList[$staticDeadlineSeasonId] = $staticDeadlineSeason;
                    }
                }
            }
        }
        if(!empty($list)){
            $list = array_values($list);
        }
        if(!empty($nextList)){
            $nextList = array_values($nextList);
        }
        //NEW红点
        $lastCheckPeriod = Redis("Player")->getPlayerCheckTime($this->uid, 'deadline_season_period');
        Redis("Player")->setPlayerCheckTime($this->uid, 'deadline_season_period', $currPeriod, $this->playerExpireTime);
        if($lastCheckPeriod < $currPeriod){
            M('User_Flag')->triggerFlag($this->uid, 'deadlineSeason', [
                'period' => $currPeriod,
                'season_info' => array(
                    'type'=>Model_User_Season::SEASON_TYPE_DEADLINE,
                ),
            ]);
        }
        $result = array(
            'list' => $list,
            'next_list' => $nextList,
            'report_list'=>$this->reportList(),
        );
        return $result;
    }

    /**
     * 历史参与赛季战报，最多10周前
     * @return array
     * @throws Exception
     */
    public function reportList() {
        $nowTime = tt_time();
        $minPeriod = tt_monday_date_format(-10);
        $list = [];
        $player = Redis('Player')->getPlayerById($this->uid, ['team_id']);
        //取最近10个赛季的数据
        $seasonTeamList = Redis("Season")->getPlayerSeasonList($this->uid, Model_User_Season::SEASON_TYPE_DEADLINE, 0, 100);
        if($seasonTeamList) {
            $periods = $seasonTeamIds = [];
            foreach ($seasonTeamList as $hisPeriod => $seasonTeamId) {
                //已经过期的不展示
                list($period, $deadlineSeasonId) = explode(':',$hisPeriod);
                if ($period < $minPeriod) {
                    continue;
                }
                $periods[] = $period;
                $seasonTeamIds[] = $seasonTeamId;
            }
            $seasonTeams = Redis("Season")->getSeasonTeamInfoList($seasonTeamIds, ['report_time', 'reward_id',  'win', 'lose',
                'division', 'level', 'out_stage', 'out_round', 'honor', 'season_id',  'mid_honor', 'rank', 'finally_rank', 'season_id','team_id']);
            $seasonIds = [];
            foreach ($seasonTeams as $idx => $seasonTeam) {
                $seasonIds[$idx] = $seasonTeam['season_id'];
            }
            $seasons = Redis("Season")->getSeasonInfoList($seasonIds, ['playoff_time', 'period', 'mid_playoff_time', 'type' ,'type_id','sub_type_id']);
            foreach ($seasonTeams as $idx => $seasonTeam) {
                if(empty($seasonTeam['reward_id']) || empty($seasons[$idx]['type_id']) || !empty($seasonTeam['report_time'])){
                    continue;
                }
                if(empty($seasonTeamIds[$idx])){
                    continue;
                }
                //未结束的赛季不展示
                if(empty($seasons[$idx]['playoff_time'])) {
                //    continue;
                }
                $deadlineSeason = Static_Data::getDeadLineSeasonInfo($seasons[$idx]['type_id']);
                $seasonTeamId = (int)$seasonTeamIds[$idx];
                $rewardDetail = Static_Data::getRewardDetailInfo($seasonTeam['reward_id']);
                $rewardList = tt_get_view_rewards($rewardDetail['awards']);
                $tmp = [
                    'out_stage' => $seasonTeam['out_stage'],
                    'out_round' => $seasonTeam['out_round'],
                    'start_time' => strtotime($periods[$idx]),
                    'rank' => $seasonTeam['rank'],
                    'finally_rank' => $seasonTeam['finally_rank'],
                    'division' => $seasonTeam['division'],
                    'win' => $seasonTeam['win'],
                    'lose' => $seasonTeam['lose'],
                    'team_id' => $seasonTeam['team_id'],
                    'show_team_id' => $player['team_id'],
                    'season_id' => $seasonTeam['season_id'],
                    'is_end' => (bool)$seasons[$idx]['playoff_time'],
                    'reward_list' => $rewardList,
                    //限时联赛积分
                    'score' => (int)$seasonTeam['mid_honor'],
                    'deadline_season_title' => $deadlineSeason['title'],
                    'season_team_id'=>$seasonTeamId,
                ];
                Redis("Season")->setSeasonTeamInfo($seasonTeamId, ['report_time' => $nowTime]);
                $list[] = $tmp;
            }
        }
        $result =  array(
            'list' => $list,
        );
        return $result;
    }

    /**
     * @desc 格式化联盟信息
     * @param $staticDeadlineSeason
     * @param $period
     * @return mixed
     */
    private function _formatDeadlineSeasonInfo($playerId, $staticDeadlineSeason, $period){
        $staticDeadlineSeason['period'] = $period;
        $staticDeadlineSeason['start_time'] = strtotime($period);
        $staticDeadlineSeason['end_time'] = strtotime($period)+86400*7-1;
        //当前玩家是否已参与
        $playerDeadlineLeaguePeriodInfo = $this->redis->getPlayerDeadlinePeriodInfo($playerId, $period, $staticDeadlineSeason['id'], array('join_time', 'season_team_id', 'lineup_id', 'season_id'));
        $staticDeadlineSeason['join_time'] = !empty($playerDeadlineLeaguePeriodInfo['join_time'])?$playerDeadlineLeaguePeriodInfo['join_time']:0;
        $staticDeadlineSeason['season_team_id'] = !empty($playerDeadlineLeaguePeriodInfo['season_team_id'])?$playerDeadlineLeaguePeriodInfo['season_team_id']:0;
        $staticDeadlineSeason['season_id'] = !empty($playerDeadlineLeaguePeriodInfo['season_id'])?$playerDeadlineLeaguePeriodInfo['season_id']:0;
        $staticDeadlineSeason['lineup_id'] = !empty($playerDeadlineLeaguePeriodInfo['lineup_id'])?$playerDeadlineLeaguePeriodInfo['lineup_id']:0;
        return $staticDeadlineSeason;
    }

    private function _getExpireTime($time){
        $nowTime = tt_time();
        return $time - $nowTime + 86400 * 15;
    }

    /**
     * 获取限时联赛详情
     * @param $checkPeriod: 期数
     * @param $id: deadline_season_id
     * @return array
     * @throws Exception
     */
    public function detail($checkPeriod, $id){
        $nowTime = tt_time();
        $currPeriod = tt_monday_date_format();
        $nextPeriod = tt_monday_date_format(1);
        //只能查看本周 || 下周
        if($checkPeriod != $currPeriod && $checkPeriod != $nextPeriod){
            E(Constant_Status::PARAM_ERROR);
        }
        $staticDeadlineSeason = Static_Data::getDeadLineSeasonInfo($id);
        if(empty($staticDeadlineSeason['state'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $permanentList = Static_Data::getPeriodDeadLineSeasonList(0);
        $checkPeriodList = Static_Data::getPeriodDeadLineSeasonList($checkPeriod);
        if(!in_array($id, $permanentList) && !in_array($id, $checkPeriodList)){
            E(Constant_Status::PARAM_ERROR);
        }

        if(!empty($staticDeadlineSeason['period']) && $staticDeadlineSeason['period'] != $checkPeriod){
            E(Constant_Status::PARAM_ERROR);
        }

        //操作加锁
        $this->addLock();
        $staticDeadlineSeason['period'] = $checkPeriod;
        //玩家单期单个联赛信息
        $playerDeadlineSeasonPeriodInfo = $this->redis->getPlayerDeadlinePeriodInfo($this->uid, $checkPeriod, $id);
        //本周比赛未参加，不能查看
        if($checkPeriod == $currPeriod && empty($playerDeadlineSeasonPeriodInfo['join_time'])){
            E(Constant_Status::DEADLINE_LEAGUE_JOIN_END_TIME);
        }
        $prevPeriod = date('Ymd', (strtotime($checkPeriod) - 86400*7));
        //获取上一期阵容id
        $prevPlayerDeadlineSeasonPeriodInfo = $this->redis->getPlayerDeadlinePeriodInfo($this->uid, $prevPeriod, $id);
        $isFullAbleLineup = 0;
        $newLineupInfo = array();
        if (empty($playerDeadlineSeasonPeriodInfo['lineup_id'])){
            $lastLineupId = !empty($prevPlayerDeadlineSeasonPeriodInfo['lineup_id']) ? $prevPlayerDeadlineSeasonPeriodInfo['lineup_id'] : 0;
            //创建阵容
            list($lineupId , $isFullAbleLineup , $newLineupInfo) = $this->createLineup($lastLineupId);
            if(empty($lineupId)) {
                E(Constant_Status::CREATE_LINEUP_FAIL);
            }
            //保存阵容关联的活动id ，赛季id， 批次号
            $updateTeamList = array(
                'deadline_id'=>$id,
                'period'=>$checkPeriod
            );
            //没有加入赛季前，也不算备选阵容，阵容上的卡牌不能被吃
            Redis('Lineup')->setLineupInfo($lineupId, array('team_list' => json_encode($updateTeamList)), $this->playerExpireTime);
            $this->redis->setPlayerDeadlinePeriodInfo($this->uid, $checkPeriod, $id, array('lineup_id' => $lineupId), $this->playerExpireTime);
        }else{
            $lineupId = $playerDeadlineSeasonPeriodInfo['lineup_id'];
            $isFullAbleLineup = $this->checkDeadLineLineup($lineupId);
        }
        $lastSeasonId = !empty($prevPlayerDeadlineSeasonPeriodInfo['season_team_id'])?$prevPlayerDeadlineSeasonPeriodInfo['season_team_id']:0;
        //教练限制条件
        $triggerGift = false;
        if(!empty($staticDeadlineSeason['trigger_gift_sub_type'])){
            //检查触发礼包
            $triggerGift = M('User_ActivityTriggerGift')->checkAddTypeTriggerGift(Model_User_ActivityTriggerGift::TRIGGER_TYPE_DEADLINE_SEASON, $staticDeadlineSeason['trigger_gift_sub_type'], 0);
        }
        $result = array(
            'deadline_league_info' => $staticDeadlineSeason,
            'curr_period' =>$currPeriod,
            'next_period' =>$nextPeriod,
            'period'      =>$checkPeriod,
            'period_time' =>strtotime($checkPeriod),
            'lineup_id'   => $lineupId,
            'join_time'   => !empty($playerDeadlineSeasonPeriodInfo['join_time'])?$playerDeadlineSeasonPeriodInfo['join_time']:0,
            'season_team_id'=> !empty($playerDeadlineSeasonPeriodInfo['season_team_id'])?$playerDeadlineSeasonPeriodInfo['season_team_id']:0,
            'season_id'=> !empty($playerDeadlineSeasonPeriodInfo['season_id'])?$playerDeadlineSeasonPeriodInfo['season_id']:0,
            'last_season_info'=>array('season_team_id'=>$lastSeasonId),
            //阵容是否完整
            'is_able_lineup'=>$isFullAbleLineup,
            'new_lineup_info' => $newLineupInfo,
            'trigger_gift'=>$triggerGift,
    );
        return $result;
    }



    /**
     * 创建阵容
     * @param int $oldLineupId 上一期阵容ID:每一期阵容单独控制 本期不影响下一期阵容
     * @param int $isAdvance
     * @return mixed
     * @throws Exception
     */
    public function createLineup($lastLineupId=0){
        $newLineupInfo = array();
        $copyLastLineupId = $newLineupId = $isFullAbleLineup =0;
        //TODO::判断玩家上一期阵容是否完整，如果完整 复制给本期，如果不完整 为本期创建新阵容
        //TODO::等玩家确定报名再创建阵容，不然浪费阵容id， 还是要先创建阵容id，否则布阵操作+报名要求一次成功难度太高
        if (!empty($lastLineupId) && $lastLineupId  > 0){
            //判断上期阵容是否完整
            $isAbleLineup = $this->checkDeadLineLineup($lastLineupId);
            if($isAbleLineup){
                $copyLastLineupId = $lastLineupId;
            }
        }
        if (!empty($copyLastLineupId)){
            $sourceLineup = M("User_Lineup")->getLineupInfoAll($copyLastLineupId, true);
            $lineupInfo = M("User_Lineup")->_copyLineup(Model_User_Lineup::LINEUP_TYPE_DEADLINE_SEASON, Model_User_Lineup::LINEUP_SUBTYPE_COMMON, $sourceLineup);
            if(empty($lineupInfo['lineup_info']['id'])){
                E(Constant_Status::CREATE_LINEUP_FAIL);
            }
            $newLineupId = $lineupInfo['lineup_info']['id'];
            $isFullAbleLineup = 1;
            //获取复制阵容格式化数据(返回给前端用)
            $newLineupInfo = M("User_Lineup")->getFormatCopyLineData($lineupInfo);
        }else{
            //创建新的空阵容
            $lineupData = M("User_Lineup")->createPlayerLineup(Model_User_Lineup::LINEUP_TYPE_DEADLINE_SEASON);
            if(empty($lineupData['id'])){
                E(Constant_Status::CREATE_LINEUP_FAIL);
            }
            $newLineupId = $lineupData['id'];
        }
        return array($newLineupId, $isFullAbleLineup, $newLineupInfo);
    }

    /**
     * 报名
     * @param $joinPeriod
     * @param $id
     * @return array
     * @throws Exception
     */
    public function join($joinPeriod, $id){
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_DEADLINE_SEASON)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $nowTime = tt_time();

        $currPeriod = tt_monday_date_format();
        $nextPeriod = tt_monday_date_format(1);
        //只能加入下一期
        if($joinPeriod != $nextPeriod){
            E(Constant_Status::PARAM_ERROR);
        }
        $permanentList = Static_Data::getPeriodDeadLineSeasonList(0);
        $nextPeriodList = Static_Data::getPeriodDeadLineSeasonList($nextPeriod);
        if(!in_array($id, $permanentList) && !in_array($id, $nextPeriodList)){
            E(Constant_Status::PARAM_ERROR);
        }
        $staticDeadlineSeason = Static_Data::getDeadLineSeasonInfo($id);
        if(empty($staticDeadlineSeason['state'])){
            E(Constant_Status::PARAM_ERROR);
        }
        if(!empty($staticDeadlineSeason['period']) && $staticDeadlineSeason['period'] != $nextPeriod){
            E(Constant_Status::PARAM_ERROR);
        }
        //玩家单期单个联赛信息
        $playerDeadlineSeasonPeriodInfo = $this->redis->getPlayerDeadlinePeriodInfo($this->uid, $joinPeriod, $id);
        //阵容未创建
        if (empty($playerDeadlineSeasonPeriodInfo['lineup_id'])){
            E(Constant_Status::DEADLINE_LEAGUE_LINEUP_NOT_CREATE);
        }

        //阵容不完整，无法加入
        $isFullLineup = $this->checkDeadLineLineup($playerDeadlineSeasonPeriodInfo['lineup_id']);
        if(empty($isFullLineup)){
            E(Constant_Status::DEADLINE_LEAGUE_LINEUP_NOT_FULL);
        }

        $lineupInfo = Redis('Lineup')->getLineupInfo($playerDeadlineSeasonPeriodInfo['lineup_id']);
        //不满足阵容最低战力
        if(!empty($staticDeadlineSeason['min_ability']) && $lineupInfo['ability'] < $staticDeadlineSeason['min_ability']){
            E(Constant_Status::LINEUP_MIN_ABILITY_LIMIT);
        }

        //是否已经加入过
        if (!empty($playerDeadlineSeasonPeriodInfo['join_time'])){
            E( Constant_Status::DEADLINE_LEAGUE_IS_JOIN);
        }
        //操作加锁
        $this->addLock();

        $nowTime = tt_time();
        //报名时间是否截止
        $joinEndTime = strtotime($joinPeriod)+86400*7-1;
        if ($nowTime > $joinEndTime){
            E(Constant_Status::DEADLINE_LEAGUE_JOIN_END_TIME);
        }
        //本房间是否跨服
        $saveServerId = !empty($staticDeadlineSeason['is_cross'])?0:$this->serverId;
        //已加入该房间
        $joinScore = $this->redis->getPlayerDeadlinePeriodJoin($this->uid, $joinPeriod, $id, $saveServerId);
        if(!empty($joinScore)){
            E(Constant_Status::DEADLINE_LEAGUE_JOIN_END_TIME);
        }

        //消耗
        $exchange = array();
        if(!empty($staticDeadlineSeason['cost'])){
            tt_cost_to_exchange(array($staticDeadlineSeason['cost']), $exchange);
        }
        $exchangeResult = array();
        if(!empty($exchange)){
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        //保存玩家加入时间
        $this->redis->setPlayerDeadlinePeriodInfo($this->uid, $joinPeriod, $id, array('join_time' => $nowTime), $this->playerExpireTime);
        //本房间参赛名单++
        $expireTime = strtotime($joinPeriod) + self::EXPIRE_SECONDS;
        $this->redis->addDeadlinePeriodJoinList($this->uid, $nowTime, $joinPeriod, $id, $saveServerId,  $expireTime);

        //--3.玩家限时联赛指定期次参与的联盟列表
        //$this->setPlayerDeadlineLeaguePeriodJoinList($period, $deadlineLeagueId, $expireTime);
        $result = array(
            'id'=>$id,
            'exchange'=>$exchangeResult,
        );
        return $result;
    }

    /**
     * 周一系统创建联盟
     * @return bool
     * @throws Exception
     */
    public function cronCreatePeriodSeason(){
        //必须是周一
        $day = date('N');
        if ($day != 1) {
            return false;
        }
        $openServerList = Static_Data::getOpenServerList();
        if(empty($openServerList)){
            return false;
        }
        $currPeriod = tt_monday_date_format();
        //默认模板 + 指定本周的模板
        $allIds = Static_Data::getPeriodDeadLineSeasonList(0);
        $currIds = Static_Data::getPeriodDeadLineSeasonList($currPeriod);
        if(!empty($currIds)){
            $allIds = array_merge($allIds, $currIds);
        }
        if(empty($allIds)){
            return false;
        }
        //去重
        $allIds = array_unique($allIds);
        $result = array();
        foreach ($allIds as $id){
            $staticDeadlineSeason = Static_Data::getDeadLineSeasonInfo($id);
            if(empty($staticDeadlineSeason['state'])){
                continue;
            }
            if(!empty($staticDeadlineSeason['period']) && $staticDeadlineSeason['period'] != $currPeriod){
                continue;
            }
            foreach ($openServerList as $openServer) {
                $serverId = $openServer['id'];
                $saveServerId = !empty($staticDeadlineSeason['is_cross'])?0:$serverId;
                $saveStr = tt_create_rkey(array($id, $saveServerId));
                if(isset($result[$saveStr])){
                    continue;
                }
                //报名人数
                $joinNum = $this->redis->getDeadlinePeriodJoinNum($currPeriod, $id, $saveServerId);
                if(empty($joinNum)){
                    continue;
                }
                //赛季已创建
                $createSeasonList = $this->redis->getPeriodCreateDeadlineSeason($currPeriod, $id, $saveServerId);
                if(!empty($createSeasonList)){
                    continue;
                }
                $this->redis->triggerCreatePeriodDeadlineSeason($currPeriod, $id, $saveServerId, $serverId);
                $result[$saveStr] = $serverId;
                Redis()->commitMulti();
            }
        }
        return $result;
    }

    /**
     * 创建限时联赛
     * @param $createPeriod
     * @param $id
     * @param $saveServerId
     * @param $serverId
     * @return array|bool
     * @throws Exception
     */
    public function queueCreatePeriodDeadlineSeason($createPeriod, $id, $saveServerId, $serverId){
        $nowTime = tt_time();
        $currPeriod = tt_monday_date_format();
        if($createPeriod != $currPeriod){
            return false;
        }
        $staticDeadlineSeason = Static_Data::getDeadLineSeasonInfo($id);
        if(empty($staticDeadlineSeason['state'])){
            return false;
        }
        if(!empty($staticDeadlineSeason['period']) && $staticDeadlineSeason['period'] != $currPeriod){
            return false;
        }
        $saveCurrServerId = !empty($staticDeadlineSeason['is_cross'])?0:$serverId;
        if($saveCurrServerId != $saveServerId){
            return false;
        }

        //赛季已创建
        $createSeasonList = $this->redis->getPeriodCreateDeadlineSeason($currPeriod, $id, $saveCurrServerId);
        if(!empty($createSeasonList)){
            return false;
        }

        $joinList = $this->redis->getDeadlinePeriodJoinList($currPeriod, $id, $saveCurrServerId, 0, -1, true);
        if(empty($joinList)){
            return false;
        }

        $playerList = array();
        foreach ($joinList as $uid =>$joinScore){
            $playerDeadlineSeasonPeriodInfo = $this->redis->getPlayerDeadlinePeriodInfo($uid, $currPeriod, $id);
            if(empty($playerDeadlineSeasonPeriodInfo['lineup_id']) || empty($playerDeadlineSeasonPeriodInfo['join_time'])){
                continue;
            }
            //过滤已过期的玩家
            $playerInfo = Redis('Player')->getPlayerById($uid, ['expire_time', 'server_id', 'vip', 'vip_exp']);
            if(empty($playerInfo['expire_time']) || $playerInfo['expire_time'] < $nowTime){
                continue;
            }
            //检查玩家阵容是否完整
            $isLineupAble = $this->checkDeadLineLineup($playerDeadlineSeasonPeriodInfo['lineup_id'], $uid);
            if(empty($isLineupAble)){
                continue;
            }
            $lineupInfo = Redis('Lineup')->getLineupInfo($playerDeadlineSeasonPeriodInfo['lineup_id'], ['ability', 'max_ability']);
            if(empty($lineupInfo['max_ability'])){
                $lineupInfo['max_ability'] = 0;
            }
            if(empty($lineupInfo['ability'])){
                $lineupInfo['ability'] = 0;
            }
            //分组排序sort：阵容最大战力 + vip经验值
            $abilitySort = !empty($lineupInfo['max_ability'])?$lineupInfo['max_ability']:$lineupInfo['ability'];
            $sort = (int)(sprintf("%04d", $abilitySort).sprintf("%08d", $playerInfo['vip_exp']));
            $playerList[$uid] = $sort;
        }
        if(empty($playerList)){
            return false;
        }

        $areaTeamList = array();
        $seasonTeamList = Static_Data::getMatchTeamList();
        foreach ($seasonTeamList as $staticTeamId =>$teamArea){
            if(!isset($areaTeamList[$teamArea])){
                $areaTeamList[$teamArea] = array();
            }
            $areaTeamList[$teamArea][] = $staticTeamId;
        }

        //按战力倒序
        arsort($playerList);
        //总分组数量
        $groupNum = ceil(count($playerList) / count($seasonTeamList));
        $groupNum = (int)$groupNum;

        $index = 0;
        $modeNumber = $groupNum * 2;
        $modeAdd = $modeNumber + 1;
        //分进盟 || 分进盟里的东西部
        $groupPlayerList = $groupAreaPlayerList = array();
        //东西部均匀分组
        $areaNum = 2;
        foreach ($playerList as $uid=>$uSort){
            $index ++;
            $modeResult = $index % $modeNumber;
            $group = 0;
            if($modeResult == 0 || $modeResult == 1){
                $group = 1;
            }else if($groupNum > 1){
                if($modeResult > $groupNum){
                    $group = $modeAdd - $modeResult;
                }else{
                    $group = $modeResult;
                }
            }
            if(!isset($groupPlayerList[$group])){
                $groupPlayerList[$group] = array();
            }
            if(!isset($groupAreaPlayerList[$group])){
                $groupAreaPlayerList[$group] = array();
            }
            //分组
            if($group > 0 && $group <= $groupNum){
                //分组内东部西再分组
                $areaId = (count($groupPlayerList[$group]) % $areaNum) + 1;
                if(!isset($groupAreaPlayerList[$group][$areaId])){
                    $groupAreaPlayerList[$group][$areaId] = array();
                }
                //0-14
                $playerStaticTeamId = $areaTeamList[$areaId][count($groupAreaPlayerList[$group][$areaId])];
                $groupAreaPlayerList[$group][$areaId][] = $uid;
                $groupPlayerList[$group][$playerStaticTeamId] = $uid;
            }
        }
        //分组数量一致
        if (empty($groupPlayerList) || count($groupPlayerList) != $groupNum){
            return false;
        }

        $lockKey = tt_create_rkey(array('QUEUE_PERIOD_DEADLINE_SEASON_CREATE_LOCK', $currPeriod, $id, $saveCurrServerId));
        $lockRes = $this->addLock($lockKey,  86400 * 8, false);
        if(!$lockRes){
            return false;
        }
        //刷新静态数据缓存
        M("User_Season")->staticData();
        $newSeasonList = array();
        foreach ($groupPlayerList as $teamPlayerList){
            Redis()->clear();
            if(empty($teamPlayerList)){
                continue;
            }
            //创建新联盟
            list($newSeasonId, $teams, $fightMatchIds, $fightMidMatchIds) = M("User_Season")->newSeason($currPeriod, Model_User_Season::SEASON_TYPE_DEADLINE, 1, $saveCurrServerId, $nowTime, $teamPlayerList, $id);
            $newSeasonList[$newSeasonId] = count($teamPlayerList);
            if($fightMatchIds) {
                //必须等玩家id和加入时间写完后才能执行战斗
                Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_FIGHT, $newSeasonId, 'seasonFight', [
                    'season_id' => $newSeasonId, 'stage' => Model_User_Season::SUB_STAGE_TYPE_1, 'match_ids' => $fightMatchIds, 'level' => 1]);
            }
            Redis()->commitMulti();
        }
        //保存创建的新赛季
        if($newSeasonList){
            $this->redis->setPeriodCreateDeadlineSeason($currPeriod, $id, $saveCurrServerId, $newSeasonList);
        }
        Redis()->commitMulti();
        return true;
    }

    /**
     * 获取玩家联赛id
     * @param $checkPeriod
     * @param $id
     * @return mixed
     * @throws Exception
     */
    public function checkSeasonTeamId($seasonTeamId, $checkPlayerId = 0){
        if(empty($checkPlayerId)){
            $checkPlayerId = $this->uid;
        }
        $seasonTeamInfo = Redis('Season')->getSeasonTeamInfo($seasonTeamId);
        if(empty($seasonTeamInfo['season_id']) || $seasonTeamInfo['player_id'] != $checkPlayerId){
            E(Constant_Status::PARAM_ERROR);
        }
        $seasonInfo = Redis('Season')->getSeasonInfo($seasonTeamInfo['season_id'], [ 'type', 'type_id', 'sub_type_id']);
        if($seasonInfo['type'] != Model_User_Season::SEASON_TYPE_DEADLINE || empty($seasonInfo['type_id']) ){
            E(Constant_Status::PARAM_ERROR);
        }
        $checkPeriod = $seasonTeamInfo['period'];
        $seasonTeamInfo['id'] = $seasonTeamId;
        $id = $seasonInfo['type_id'];
        $nowTime = tt_time();
        $staticDeadlineSeason = Static_Data::getDeadLineSeasonInfo($id);
        if(empty($staticDeadlineSeason['state'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $staticDeadlineSeason['period'] = $checkPeriod;
        //玩家单期单个联赛信息
        $playerDeadlineSeasonPeriodInfo = $this->redis->getPlayerDeadlinePeriodInfo($checkPlayerId, $checkPeriod, $id);
        if (empty($playerDeadlineSeasonPeriodInfo['season_team_id'])  || $playerDeadlineSeasonPeriodInfo['season_team_id'] != $seasonTeamId){
            E( Constant_Status::DEADLINE_LEAGUE_IS_JOIN);
        }
        $result = array(
            'static_season'=>$staticDeadlineSeason,
            'season_team_info'=>$seasonTeamInfo,
        );
        return $result;
    }

    /**
     * 获取玩家赛季信息
     * @param $checkPeriod
     * @param $id
     * @return mixed
     * @throws Exception
     */
    public function getSeasonTeamInfo($seasonTeamId) {
        $checkRes = $this->checkSeasonTeamId($seasonTeamId);
        $seasonTeamInfo = $checkRes['season_team_info'];
        $week = 0;
        $lastPeriod = tt_monday_date_format(-1);
        if($seasonTeamInfo['period'] == $lastPeriod){
            $week = -1;
        }
        $result = M("User_Season")->getTeam($week, $seasonTeamInfo);
        return $result;
    }

    //获取玩家赛季阶段
    public function getSeasonStage($seasonTeamId) {
        $this->checkSeasonTeamId($seasonTeamId);
        $result = M("User_Season")->getStage($seasonTeamId);
        return $result;
    }

    //常规赛赛程
    public function getSeasonSchedule($seasonTeamId, $selectDay =0) {
        $checkRes = $this->checkSeasonTeamId($seasonTeamId);
        $seasonTeamInfo = $checkRes['season_team_info'];
        $week = 0;
        $lastPeriod = tt_monday_date_format(-1);
        if($seasonTeamInfo['period'] == $lastPeriod){
            $week = -1;
        }
        $result = M("User_Season")->schedule($week, $selectDay, $seasonTeamInfo);
        $result['is_cross'] = $checkRes['static_season']['is_cross'];
        return $result;
    }

    //常规赛排名
    public function getSeasonRank($seasonTeamId, $division) {
        $checkRes = $this->checkSeasonTeamId($seasonTeamId);
        $seasonTeamInfo = $checkRes['season_team_info'];
        $week = 0;
        $lastPeriod = tt_monday_date_format(-1);
        if($seasonTeamInfo['period'] == $lastPeriod){
            $week = -1;
        }
        $result = M("User_Season")->rank($division, $week, $seasonTeamInfo);
        $result['is_cross'] = $checkRes['static_season']['is_cross'];
        return $result;
    }

    //常规赛球员各项数据排名 2分 3分 篮板
    public function getSeasonData($seasonTeamId, $type) {
        $checkRes = $this->checkSeasonTeamId($seasonTeamId);
        $seasonTeamInfo = $checkRes['season_team_info'];
        $week = 0;
        $lastPeriod = tt_monday_date_format(-1);
        if($seasonTeamInfo['period'] == $lastPeriod){
            $week = -1;
        }
        $result = M("User_Season")->data($week, $type, $seasonTeamInfo);
        $result['is_cross'] = $checkRes['static_season']['is_cross'];
        return $result;
    }

    // 任务奖励（挑战奖励+常规赛奖励+季后赛奖励）
    public function getSeasonTaskReward($seasonTeamId, $deadlineSeasonId) {
        if(empty($seasonTeamId)){
            if(empty($deadlineSeasonId)){
                E(Constant_Status::PARAM_ERROR);
            }
            $seasonTeamInfo = array('player_id'=>$this->uid);
            $seasonInfo = array('type'=>Model_User_Season::SEASON_TYPE_DEADLINE,'type_id'=>$deadlineSeasonId,'sub_type_id'=>0,'level'=>1);
            $result = M("User_Season")->taskReward(1, $seasonTeamInfo, $seasonInfo);
        }else{
            $checkRes = $this->checkSeasonTeamId($seasonTeamId);
            $seasonTeamInfo = $checkRes['season_team_info'];
            $week = 0;
            $lastPeriod = tt_monday_date_format(-1);
            if($seasonTeamInfo['period'] == $lastPeriod){
                $week = -1;
            }
            $result = M("User_Season")->taskReward($week, $seasonTeamInfo);
        }
        return $result;
    }

    //领取赛季战绩奖励
    public function receiveSeasonTaskReward($id, $seasonTeamId) {
        $checkRes = $this->checkSeasonTeamId($seasonTeamId);
        $seasonTeamInfo = $checkRes['season_team_info'];
        $week = 0;
        $lastPeriod = tt_monday_date_format(-1);
        if($seasonTeamInfo['period'] == $lastPeriod){
            $week = -1;
        }
        $result = M("User_Season")->receiveTaskReward($id, $week, $seasonTeamInfo);
        return $result;
    }

    //附加赛赛程
    public function getSeasonPlayInSchedule($seasonTeamId, $onlyMe){
        $checkRes = $this->checkSeasonTeamId($seasonTeamId);
        $seasonTeamInfo = $checkRes['season_team_info'];
        $week = 0;
        $lastPeriod = tt_monday_date_format(-1);
        if($seasonTeamInfo['period'] == $lastPeriod){
            $week = -1;
        }
        $result = M("User_Season")->playInSchedule($week, $onlyMe, $seasonTeamInfo);
        $result['is_cross'] = $checkRes['static_season']['is_cross'];
        return $result;
    }

    //玩家附加赛详情
    public function getSeasonPlayInMatchDetail($seasonTeamId){
        $checkRes = $this->checkSeasonTeamId($seasonTeamId);
        $seasonTeamInfo = $checkRes['season_team_info'];
        $result = M("User_Season")->playInMatchDetail($seasonTeamId);
        $result['is_cross'] = $checkRes['static_season']['is_cross'];
        return $result;
    }

    //玩家季后赛详情
    public function getSeasonPlayoffMatchDetail($seasonTeamId){
        $checkRes = $this->checkSeasonTeamId($seasonTeamId);
        $result = M("User_Season")->playoffMatchDetail($seasonTeamId);
        $result['is_cross'] = $checkRes['static_season']['is_cross'];
        return $result;
    }

    //季后赛赛程
    public function getSeasonPlayoffSchedule($seasonTeamId, $round){
        $checkRes = $this->checkSeasonTeamId($seasonTeamId);
        $seasonTeamInfo = $checkRes['season_team_info'];
        $week = 0;
        $lastPeriod = tt_monday_date_format(-1);
        if($seasonTeamInfo['period'] == $lastPeriod){
            $week = -1;
        }
        $result = M("User_Season")->playoffSchedule($week, $round, $seasonTeamInfo);
        $result['is_cross'] = $checkRes['static_season']['is_cross'];
        return $result;
    }

    //球队数据
    public function getSeasonteamData($userCode, $seasonTeamId){
        $checkPlayerId = Redis('Player')->getPlayerIdByCode($userCode);
        if(empty($checkPlayerId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $checkRes = $this->checkSeasonTeamId($seasonTeamId, $checkPlayerId);
        $seasonTeamInfo = $checkRes['season_team_info'];
        $week = 0;
        $lastPeriod = tt_monday_date_format(-1);
        if($seasonTeamInfo['period'] == $lastPeriod){
            $week = -1;
        }
        $result = M('User_Season')->teamData($userCode, $week, $seasonTeamId);

        $seasonInfo = Redis("Season")->getSeasonInfo($seasonTeamInfo['season_id'], array('type', 'type_id', 'sub_type_id', 'level', 'period'));
        $myPeriodInfo = $this->redis->getPlayerDeadlinePeriodInfo($this->uid, $seasonInfo['period'], $seasonInfo['type_id'], array('join_time', 'season_team_id'));
        $result['my_season_team_id'] = $myPeriodInfo['season_team_id'];
        return $result;
    }

    public function getCardSeasonData($cardsId, $stage, $seasonId){
        $playerCardsInfo = Redis('Cards')->getPlayerCardsInfo($cardsId, array('player_id'));
        if(empty($playerCardsInfo['player_id'])){
            E(Constant_Status::PLAYER_CARD_NOT_EXISTS);
        }
        $seasonInfo = Redis("Season")->getSeasonInfo($seasonId, array('type', 'type_id', 'sub_type_id', 'level', 'period'));
        $playerDeadlineLeaguePeriodInfo = $this->redis->getPlayerDeadlinePeriodInfo($playerCardsInfo['player_id'], $seasonInfo['period'], $seasonInfo['type_id'], array('join_time', 'season_team_id'));
        if(empty($playerDeadlineLeaguePeriodInfo['season_team_id'])){
            E(Constant_Status::PLAYER_CARD_NOT_EXISTS);
        }
        $result = M("User_Cards")->seasonData($cardsId, $stage, $playerDeadlineLeaguePeriodInfo['season_team_id']);
        return $result;
    }

    public function getCardSeasonAvgData($cardsId, $stage, $seasonId){
        $playerCardsInfo = Redis('Cards')->getPlayerCardsInfo($cardsId, array('player_id'));
        if(empty($playerCardsInfo['player_id'])){
            E(Constant_Status::PLAYER_CARD_NOT_EXISTS);
        }
        $seasonInfo = Redis("Season")->getSeasonInfo($seasonId, array('type', 'type_id', 'sub_type_id', 'level', 'period'));
        $playerDeadlineLeaguePeriodInfo = $this->redis->getPlayerDeadlinePeriodInfo($playerCardsInfo['player_id'], $seasonInfo['period'], $seasonInfo['type_id'], array('join_time', 'season_team_id'));
        if(empty($playerDeadlineLeaguePeriodInfo['season_team_id'])){
            E(Constant_Status::PLAYER_CARD_NOT_EXISTS);
        }
        $result = M("User_Cards")->seasonAvgData($cardsId, $stage, $playerDeadlineLeaguePeriodInfo['season_team_id']);
        return $result;
    }

    /**
     * @desc 检测阵容是否完整
     * @param $lineupType
     * @param $subtype
     * @return array
     * @throws Exception
     */
    public function checkDeadLineLineup($lineupId, $playerId = 0){
        $isAbleLineup = 0;
        if(empty($playerId)){
            $playerId = $this->uid;
        }
        $lineupInfo = Redis('Lineup')->getLineupInfo($lineupId);
        if(empty($lineupInfo['player_id']) || $lineupInfo['player_id'] != $playerId || empty($lineupInfo['team_list'])){
            return $isAbleLineup;
        }
        $lineupTeamList = json_decode($lineupInfo['team_list'], true);
        if(empty($lineupTeamList['deadline_id'])){
            return $isAbleLineup;
        }
        $staticDeadlineSeason = Static_Data::getDeadLineSeasonInfo($lineupTeamList['deadline_id']);
        if(!empty($staticDeadlineSeason['condition'])){
            $maxPos = M("User_Lineup")->getMaxPos();
            for ($_pos = 1; $_pos <= $maxPos; $_pos++) {
                $lineupCardsInfoOther = Redis('Lineup')->getLineupCardsInfo($lineupId, $_pos);
                //每个位置都必须有人
                if (empty($lineupCardsInfoOther['cards_id'])){
                    return $isAbleLineup;
                }
                $playerCardsInfo = Redis('Cards')->getPlayerCardsInfo($lineupCardsInfoOther['cards_id']);
                if(empty($playerCardsInfo['state']) || empty($playerCardsInfo['player_id']) || ($playerCardsInfo['player_id'] != $playerId) || empty($playerCardsInfo['card_id'])){
                    return $isAbleLineup;
                }
                $staticCardInfo = Static_Data::getCardInfo($playerCardsInfo['card_id']);
                if (empty($staticCardInfo)){
                    return $isAbleLineup;
                }
                foreach ($staticDeadlineSeason['condition'] as $typeField => $condList){
                    if(empty($staticCardInfo[$typeField]) || !in_array($staticCardInfo[$typeField], $condList)){
                        return $isAbleLineup;
                    }
                }
            }
        }

        //教练卡牌检查,教练位置已开启，但是不上阵是可以的(只检查已上阵的位置)
        $coachPos = M('User_CoachLineup')->getMaxPos($this->uid);
        for ($cpos = 1; $cpos <= $coachPos; $cpos ++){
            $lineupCardsInfos = Redis('CoachLineup')->getLineupCardsInfo($lineupId, $cpos, array('cards_id'));
            //限时联赛，如果可以配置教练的情况下一定要上至少1个教练,至少有主教练
            if(!empty($staticDeadlineSeason['coach_condition']) && $cpos == 1 && empty($lineupCardsInfos['cards_id'])){
                return $isAbleLineup;
            }
            //教练限制条件
            if(!empty($staticDeadlineSeason['coach_condition'])){
                //教练位置已开启，但是不上阵是可以的
                if(empty($lineupCardsInfos['cards_id'])){
                    continue;
                }
                $playerCoachCardsInfo = Redis('CoachCards')->getPlayerCardsInfo($lineupCardsInfos['cards_id']);
                if(empty($playerCoachCardsInfo['state']) || empty($playerCoachCardsInfo['player_id']) || ($playerCoachCardsInfo['player_id'] != $playerId) || empty($playerCoachCardsInfo['card_id'])){
                    return $isAbleLineup;
                }
                $staticCoachCardInfo = Static_Data::getCoachCardInfo($playerCoachCardsInfo['card_id']);
                if (empty($staticCoachCardInfo)){
                    return $isAbleLineup;
                }
                foreach ($staticDeadlineSeason['coach_condition'] as $coachField => $coachCondList){
                    if(empty($staticCoachCardInfo[$coachField]) || !in_array($staticCoachCardInfo[$coachField], $coachCondList)){
                        return $isAbleLineup;
                    }
                }
            }
        }
        return 1;
    }

    /**
     * 参赛名单
     * @param $checkPeriod
     * @param $id
     * @return array
     * @throws Exception
     */
    public function joinList($checkPeriod, $id){
        $nowTime = tt_time();
        $staticDeadlineSeason = Static_Data::getDeadLineSeasonInfo($id);
        if(empty($staticDeadlineSeason['state'])){
            E(Constant_Status::PARAM_ERROR);
        }
        if(!empty($staticDeadlineSeason['period']) && $staticDeadlineSeason['period'] != $checkPeriod){
            E(Constant_Status::PARAM_ERROR);
        }
        $saveCurrServerId = !empty($staticDeadlineSeason['is_cross'])?0:$this->serverId;
        //最近50名
        $joinList = $this->redis->getDeadlinePeriodJoinList($checkPeriod, $id, $saveCurrServerId, 0, 49, true);
        $list = array();
        if(!empty($joinList)){
            foreach ($joinList as $uid =>$joinScore){
                $playerDeadlineSeasonPeriodInfo = $this->redis->getPlayerDeadlinePeriodInfo($uid, $checkPeriod, $id);
                if(empty($playerDeadlineSeasonPeriodInfo['lineup_id']) || empty($playerDeadlineSeasonPeriodInfo['join_time'])){
                    continue;
                }
                $lineupInfo = Redis('Lineup')->getLineupInfo($playerDeadlineSeasonPeriodInfo['lineup_id'], ['ability']);
                $itemPlayerInfo = M('User_Fight')->showPlayerInfo($uid, Model_User_Lineup::LINEUP_TYPE_SEASON);
                $itemPlayerInfo['ability'] = $lineupInfo['ability'];

                $list[] = $itemPlayerInfo;
            }
        }
        $result = array(
            'list'=>$list,
        );
        return $result;
    }

    /**
     * @desc 获取荣誉
     * @return array
     */
    public function getHonorList($onlyTotalNum = 0){
        $result = array();
        $totalNum = 0;
        $currPeriod = tt_monday_date_format();
        $staticTypeList = Static_Data::getDeadLineSeasonTypeList();
        if (!empty($staticTypeList)){
            foreach ($staticTypeList as $type =>$typeTitle){
                $playerTypeInfo = $this->redis->getPlayerDeadlineTypeInfo($this->uid, $type);
                $playerTypeInfo['type'] = $type;
                $playerTypeInfo['join_num'] = !empty($playerTypeInfo['join_num'])?$playerTypeInfo['join_num']:0;
                $playerTypeInfo['area_champion'] = !empty($playerTypeInfo['area_champion'])?$playerTypeInfo['area_champion']:0;
                $playerTypeInfo['champion']      =!empty($playerTypeInfo['champion'])?$playerTypeInfo['champion']:0;
                $playerTypeInfo['title'] = $typeTitle;
                $totalNum += $playerTypeInfo['area_champion'];
                $totalNum += $playerTypeInfo['champion'];
                $result[] = $playerTypeInfo;
            }
        }
        if($onlyTotalNum){
            return $totalNum;
        }else{
            $lastCheckHonorNum = Redis("Player")->getPlayerCheckTime($this->uid, 'deadline_season_honor');
            //保存玩家最后一次查看荣誉时的总数量
            Redis("Player")->setPlayerCheckTime($this->uid, 'deadline_season_honor', $totalNum, $this->playerExpireTime);
            if($totalNum != $lastCheckHonorNum){
                M('User_Flag')->triggerFlag($this->uid, 'deadlineSeason', [
                    'period' => $currPeriod,
                    'season_info' => array(
                        'type'=>Model_User_Season::SEASON_TYPE_DEADLINE,
                    ),
                ]);
            }
            return $result;
        }
    }

    /**
     * 赛季结束，限时联赛数据++
     * @param $seasonTeam
     * @param $addScore
     * @param $deadlineId
     * @param $outStage
     * @param $outRank
     * @return bool
     * @throws Exception
     */
    public function outDeadlineSeason($seasonInfo, $seasonTeam ,$outStage, $outRank){
        if(empty($seasonTeam['player_id'])){
            return false;
        }
        $period = $seasonInfo['period'];
        $deadlineSeasonId = $seasonInfo['type_id'];
        //积分排行榜 按自然月累积
        $dateMonth = date("Ym");
        $playerId = $seasonTeam['player_id'];
        $playerInfo = Redis('Player')->getPlayerById($playerId, ['expire_time', 'server_id']);
        //积分榜单
        //$this->redis->addDeadlineSeasonScoreRank(Model_User_DeadlineSeason::DEADLINE_SEASON_RANK_SCORE, $dateMonth, $addScore, $playerId, 86400 * 60);
        //玩家总积分++
        //$addScore = 0;
        //$this->redis->hincrPlayerDeadlineSeason($playerId, 'score', $addScore, $playerInfo['expire_time']);
        //玩家该类型的赛事参与次数++
        $staticSeason = Static_Data::getDeadLineSeasonInfo($deadlineSeasonId);
        //玩家该类型赛事参与次数++
        $this->redis->hincrPlayerDeadlineTypeInfo($playerId, $staticSeason['type'], "join_num", 1, $playerInfo['expire_time']);
        if ($outStage == Model_User_Season::SUB_STAGE_TYPE_3) {
            if($outRank >= 4){
                //总冠军
                if($outRank == 5){
                    //总冠军榜单++
                    //$this->redis->addDeadlineSeasonScoreRank(Model_User_DeadlineSeason::DEADLINE_SEASON_RANK_CHAMPION, $dateMonth, 1, $playerId, 86400 * 60);
                    //玩家单类型总冠军++
                    $this->redis->hincrPlayerDeadlineTypeInfo($playerId, $staticSeason['type'], 'champion', 1, $playerInfo['expire_time']);
                    //玩家总冠军++
                    $this->redis->hincrPlayerDeadlineSeason($playerId, 'champion', 1, $playerInfo['expire_time']);
                    //限时联赛总冠军荣誉++
                    $snapExtra = json_encode([
                        'id' => $deadlineSeasonId,
                        'name' => $staticSeason['title'],
                    ]);
                    M('User_Honor')->triggerAddHonor($playerId, Model_User_Honor::HONOR_TYPE_DEADLINE_SEASON_CHAMPION,
                        ['season' => $period, 'season_level'=>$deadlineSeasonId, 'cards_extra'=>$snapExtra]);
                }
                //玩家单类型分区冠军++
                $this->redis->hincrPlayerDeadlineTypeInfo($playerId, $staticSeason['type'], 'area_champion', 1, $playerInfo['expire_time']);
            }
        }
        //释放玩家使用完毕的阵容
        $playerDeadlineInfo = $this->redis->getPlayerDeadlinePeriodInfo($playerId, $period, $deadlineSeasonId, array('lineup_id'));
        Redis('Lineup')->triggerReleaseLineup($playerId, $playerDeadlineInfo['lineup_id']);
        //红点更新
        M('User_Flag')->triggerFlag($playerId, 'deadlineSeason', [
            'period' => $period,
            'season_info' => $seasonInfo
        ]);
        return true;
    }

    /**
     * @param $type1=积分榜单 2=冠军榜单
     * @param $count
     * @param int $lastId
     * @return array
     */
//    public function rankList($type ,$count, $lastId = 0){
//        $start = 0;
//        $batchNo = date("Ym");
//        if($lastId){
//            $startRank = $this->redis->getDeadlineSeasonScoreRank($type, $batchNo, $lastId);
//            if($startRank){
//                $start = $startRank -1;
//            }
//        }
//        $isLastPage = 1;
//        $pageLastId = 0;
//        $list = array();
//        $rankList = $this->redis->getDeadlineSeasonScoreList($type, 0, $start, -1, true);
//        if($rankList){
//            foreach ($rankList as $uid=>$score){
//                if(count($list) < $count){
//                    $itemPlayerInfo = M('User_Fight')->showPlayerInfo($uid, Model_User_Lineup::LINEUP_TYPE_SEASON);
//                    $itemPlayerInfo['is_self'] = 0;
//                    if($uid == $this->uid){
//                        $itemPlayerInfo['is_self'] = 1;
//                    }
//                    $itemPlayerInfo['score'] = (int)$score;
//                    $list[] = $itemPlayerInfo;
//                    $pageLastId = $uid;
//                }else{
//                    $isLastPage = 0;
//                    break;
//                }
//            }
//        }
//        $result = array(
//            'list'=>$list,
//            'last_id'=>$pageLastId,
//            'is_last_page'=>$isLastPage,
//        );
//        return $result;
//    }

    /**
     * 目标奖励
     * @param int $flag
     * @return array|int
     * @throws Exception
     */
    public function targetList($flag = 0){
        $typeFields = array(
            //总胜场（所有比赛）
            1=>'win',
            //总积分达到XX分 1
            //2=>'score',
            //总冠军次数达到XX  1
            3=>'champion',
            //进入季后赛次数 1
            4=>'playoff',
            //进入分区半决赛次数 1
            5=>'area_semi',
            //进入分区决赛次数 1
            6=>'area_final',
            //常规赛全胜
            7=>'regular_all_win',
            //进入总决赛次数 1
            8=>'final',
        );
        $playerTargetInfo = $this->redis->getPlayerDeadlineSeason($this->uid);
        $list = array();
        foreach ($typeFields as $type=>$field){
           $typeIdList = Static_Data::getDeadLineSeasonTargetList($type);
            $typeCount = count($typeIdList);
            $count = 0;
           foreach ($typeIdList as $id){
               $count ++;
               $targetInfo = Static_Data::getDeadLineSeasonTarget($id);
               if(empty($playerTargetInfo[$field])){
                   $playerTargetInfo[$field] = 0;
               }
               if(empty($playerTargetInfo[$field."_reward"])){
                   $playerTargetInfo[$field."_reward"] = 0;
               }
               if($playerTargetInfo[$field] < $targetInfo['num'] || $playerTargetInfo[$field."_reward"] < $targetInfo['num'] || $count >= $typeCount){
                   $targetInfo['player_num'] =  $playerTargetInfo[$field];
                   $targetInfo['is_receive'] =  $playerTargetInfo[$field."_reward"] >= $targetInfo['num'] ?1:0;
                   if($flag){
                       if($targetInfo['player_num'] >= $targetInfo['num'] && empty($targetInfo['is_receive'])){
                           return 1;
                       }
                   }
                   $rewardDetail = Static_Data::getRewardDetailInfo($targetInfo['reward_detail_id']);
                   $targetInfo['reward_info'] = tt_get_view_rewards($rewardDetail['awards']);
                   $list[] = $targetInfo;
                   break;
               }
           }
        }
        if($flag){
            return 0;
        }
        $result = array(
            'list'=>$list
        );
        return $result;
    }

    /**
     * 领取目标奖励
     * @param $id
     * @return array
     * @throws Exception
     */
    public function receiveTarget($id){
        $this->addLock();
        $targetInfo = Static_Data::getDeadLineSeasonTarget($id);
        if(empty($targetInfo['state'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $typeFields = array(
            //总胜场（所有比赛）
            1=>'win',
            //总积分达到XX分 1
            //2=>'score',
            //总冠军次数达到XX  1
            3=>'champion',
            //进入季后赛次数 1
            4=>'playoff',
            //进入分区半决赛次数 1
            5=>'area_semi',
            //进入分区决赛次数 1
            6=>'area_final',
            //常规赛全胜
            7=>'regular_all_win',
            //进入总决赛次数 1
            8=>'final',
        );
        $field = $typeFields[$targetInfo['type']];
        $rewardField = $field."_reward";
        $playerTargetInfo = $this->redis->getPlayerDeadlineSeason($this->uid, array($field, $rewardField));
        //数量不足
        if(empty($playerTargetInfo[$field]) || $playerTargetInfo[$field] < $targetInfo['num']){
            E(Constant_Status::DEADLINE_TARGET_SHORT);
        }
        //已领奖
        if(!empty($playerTargetInfo[$rewardField]) && $playerTargetInfo[$rewardField] >= $targetInfo['num']){
            E(Constant_Status::DEADLINE_TARGET_RECEIVED);
        }
        $exchange = array();
        $rewardDetail = Static_Data::getRewardDetailInfo($targetInfo['reward_detail_id']);
        tt_reward_to_exchange($rewardDetail['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        $this->redis->setPlayerDeadlineSeason($this->uid, array($rewardField=>$targetInfo['num']), $this->playerExpireTime);
        $result = array(
            'id'=>$id,
            'exchange' => $exchangeResult,
        );
        $currPeriod = tt_monday_date_format();
        M('User_Flag')->triggerFlag($this->uid, 'deadlineSeason', [
            'period' => $currPeriod,
            'season_info' => array(
                'type'=>Model_User_Season::SEASON_TYPE_DEADLINE,
            ),
        ]);
        return $result;
    }

    /**
     * 获取玩家正在使用中的限时联赛阵容列表
     * 本周 + 下周
     */
    public function getDeadlineSeasonLineupList($playerId = 0){
        if(empty($playerId)){
            $playerId = $this->uid;
        }
        $currPeriod = tt_monday_date_format();
        $nextPeriod = tt_monday_date_format(1);
        $useLineupIds = array();
        foreach (array(0, $currPeriod, $nextPeriod) as $checkPeriod){
            $staticDeadlineSeasonIds = Static_Data::getPeriodDeadLineSeasonList($checkPeriod);
            if(empty($staticDeadlineSeasonIds)){
                continue;
            }
            if(empty($checkPeriod)){
                $selectPeriods = array($currPeriod, $nextPeriod);
            }else{
                $selectPeriods = array($checkPeriod);
            }
            foreach ($staticDeadlineSeasonIds as $staticDeadlineSeasonId){
                foreach ($selectPeriods as $selectPeriod){
                    $playerDeadlinePeriod = $this->redis->getPlayerDeadlinePeriodInfo($playerId, $selectPeriod, $staticDeadlineSeasonId, array('join_time', 'season_team_id', 'lineup_id'));
                    if(empty($playerDeadlinePeriod['lineup_id'])){
                        continue;
                    }
                    //TODO:有阵容id，但是没有加入限时联赛，卡牌是否算占用？？ 20240905：算！
                    if(empty($playerDeadlinePeriod['season_team_id'])){
                        $useLineupIds[] = $playerDeadlinePeriod['lineup_id'];
                    }else{
                        $seasonInfo = Redis("Season")->getSeasonTeamInfo($playerDeadlinePeriod['season_team_id'], array('period', 'out_stage'));
                        //本周比赛已经被淘汰,阵容释放
                        if($seasonInfo['period'] == $currPeriod && !empty($seasonInfo['out_stage'])){
                            continue;
                        }
                        $useLineupIds[] = $playerDeadlinePeriod['lineup_id'];
                    }
                }
            }
        }
        return $useLineupIds;
    }

    /**
     * 红点
     * @param $period
     * @param $currentPeriod
     * @param $seasonInfo
     * @return array|bool
     * @throws Exception
     */
    public function queueUpdateFlag($period, $seasonInfo) {
        //只计算限时联赛红点
        if(empty($seasonInfo['type']) || $seasonInfo['type'] != Model_User_Season::SEASON_TYPE_DEADLINE){
            return false;
        }
        $date = date('Ymd');
        $seasonTeamId = 0;
        $taskNum = $targetNum = $honorNum = $newNum = 0;
        $currentPeriod = tt_monday_date_format();
        //指定单个限时联赛 && 本周
        if(!empty($seasonInfo['type_id']) && $period &&  $period == $currentPeriod){
            $playerDeadlinePeriodInfo = $this->redis->getPlayerDeadlinePeriodInfo($this->uid, $period, $seasonInfo['type_id'], array('season_team_id'));
            if(!empty($playerDeadlinePeriodInfo['season_team_id'])){
                $seasonTeamId = $playerDeadlinePeriodInfo['season_team_id'];
            }
            $taskNum = $this->getDeadlineSeasonTaskNum($currentPeriod, $date, $seasonInfo);
        }
        $targetNum = $this->targetList(1);
        $lastCheckHonorNum = Redis("Player")->getPlayerCheckTime($this->uid, 'deadline_season_honor');
        $currHonorNum =  $this->getHonorList(1);
        if($currHonorNum > $lastCheckHonorNum){
            $honorNum = $currHonorNum;
        }
        $playerFlagInfo = M('User_Flag')->getPlayerFlag($this->uid, ['deadline_season']);
        $taskList = !empty($playerFlagInfo['deadline_season']['task'])?$playerFlagInfo['deadline_season']['task']:array();
        if($seasonTeamId){
            $taskList[$seasonTeamId] = $taskNum;
        }else if(empty($period)){
            //新的一天  重新检查赛季红点
            $newTaskList = array();
            foreach ($taskList as $taskSeasonTeamId =>$seasonTeamNum){
               $seasonTeamInfo =  Redis("Season")->getSeasonTeamInfo($taskSeasonTeamId, array('season_id', 'period'));
               if(!empty($taskSeasonTeamId['season_id']) && !empty($seasonTeamInfo['period']) && $seasonTeamInfo['period'] == $currentPeriod){
                   $checkSeasonInfo = Redis("Season")->setSeasonInfo($taskSeasonTeamId['season_id'], ['level', 'period', 'type', 'type_id', 'sub_type_id']);
                   $newTaskList[$taskSeasonTeamId] = $this->getDeadlineSeasonTaskNum($currentPeriod, $date, $checkSeasonInfo);
               }
            }
            $taskList = $newTaskList;
        }
        //NEW红点
        $lastCheckPeriod = Redis("Player")->getPlayerCheckTime($this->uid, 'deadline_season_period');
        if($lastCheckPeriod < $currentPeriod){
            $newNum = 1;
        }
        Redis('Flag')->setPlayerFlag($this->uid, ['deadline_season' => json_encode(['task'=>$taskList, 'target'=>$targetNum, 'honor' => $honorNum, 'new'=>$newNum])], $this->playerExpireTime);
        Redis()->commitMulti();
        $result = [
            'deadline_season' => [
                'task' => $taskList,
                'target' => $targetNum,
                'honor' => $honorNum,
                'new'=>$newNum
            ]
        ];
        return $result;
    }

    /**
     * 获取赛季奖励数量
     * @param $period
     * @param $date
     * @param $seasonInfo
     * @return int
     * @throws Exception
     */
    public function getDeadlineSeasonTaskNum($period, $date, $seasonInfo){
        $taskNum = 0;
        if(empty($seasonInfo['sub_type_id'])){
            $seasonInfo['sub_type_id'] = 0;
        }
        $dateRewardTypes = [Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN, Constant_Param::SEASON_REWARD_TYPE_DAILY_FAIL, Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN_UNDERDOG, Constant_Param::SEASON_REWARD_TYPE_DAILY_BUZZER_BEATER, Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN_OVER_TIME];
        $rewardTypes = [Constant_Param::SEASON_REWARD_TYPE_WIN_TIMES, Constant_Param::SEASON_REWARD_TYPE_PLAYOFF_ROUND];
        $playerRewards = Redis("Season")->getSeasonRewards((int)$seasonInfo['type'], (int)$seasonInfo['type_id'], (int)$seasonInfo['sub_type_id'], $period, $this->uid, $rewardTypes, ['num']);
        $dateRewardIds = [];
        $seasonType = Model_User_Season::SEASON_TYPE_DEADLINE;
        $staticDeadlineSeason = Static_Data::getDeadLineSeasonInfo($seasonInfo['type_id']);
        $seasonLevelId = $staticDeadlineSeason['reward_template_id'];
        foreach ($dateRewardTypes as $dateRewardType) {
            $dateSeasonRewardList = Static_Data::getSeasonRewardList($seasonLevelId, $dateRewardType, $seasonType);
            array_push($dateRewardIds, ...array_keys($dateSeasonRewardList));
        }
        $datePlayerSeason = Redis("Season")->getSeasonDate((int)$seasonInfo['type'],(int)$seasonInfo['type_id'], (int)$seasonInfo['sub_type_id'],$date, $this->uid, ['win', 'lose', 'win_underdog', 'win_buzzer_beater', 'win_over_time']);
        $datePlayerRewards = Redis("Season")->getSeasonRewardDates((int)$seasonInfo['type'], (int)$seasonInfo['type_id'], (int)$seasonInfo['sub_type_id'], $date, $this->uid, $dateRewardIds, ['reward_times']);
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
        $playerRewardPeriods = Redis("Season")->getSeasonRewardPeriods((int)$seasonInfo['type'],(int)$seasonInfo['type_id'], (int)$seasonInfo['sub_type_id'],$period, $this->uid, $rewardIds, ['reward_time']);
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
                    return $taskNum;
                }
            }
        }
        foreach ($dateRewardIds as $dateRewardId) {
            $seasonRewardInfo = Static_Data::getSeasonRewardInfo($dateRewardId);
            if ($seasonRewardInfo['reward_type'] == Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN) {
                $field = 'win';
            } else if ($seasonRewardInfo['reward_type'] == Constant_Param::SEASON_REWARD_TYPE_DAILY_FAIL){
                $field = 'lose';
            }else if ($seasonRewardInfo['reward_type'] == Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN_UNDERDOG){
                $field = 'win_underdog';
            }else if ($seasonRewardInfo['reward_type'] == Constant_Param::SEASON_REWARD_TYPE_DAILY_BUZZER_BEATER){
                $field = 'win_buzzer_beater';
            }else if ($seasonRewardInfo['reward_type'] == Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN_OVER_TIME){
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
                return $taskNum;
            }
        }
        return $taskNum;
    }

    /**
     * 获取玩家限时联赛 单个赛季的阵容id
     * @param $seasonId
     * @param $playerId
     * @return array
     */
    public function getPlayerLineupBySeasonId($seasonId, $playerId){
        $result = array(
            'lineup_id'=>0,
            'season_team_id'=>0,
        );
        $currPeriod = tt_monday_date_format();
        //本周赛事，阵容才有效，本周结束 阵容已释放
        $seasonInfo = Redis("Season")->getSeasonInfo($seasonId, array('type', 'type_id', 'sub_type_id', 'level', 'period'));
        //限时联赛玩家参与列表(score = season_team_id, member = period + 限时联赛id)
        $saveMember = tt_create_rkey(array($seasonInfo['period'], $seasonInfo['type_id']));
        $seasonTeamId = Redis("Season")->getPlayerSeasonTeam($playerId, Model_User_Season::SEASON_TYPE_DEADLINE, $saveMember);
        if (!$seasonTeamId) {
            return $result;
        }
        $seasonTeam = Redis("Season")->getSeasonTeamInfo($seasonTeamId, array('out_stage', 'out_round'));
        //还没有被淘汰
        $playerDeadlinePeriod = Redis('DeadlineSeason')->getPlayerDeadlinePeriodInfo($playerId, $seasonInfo['period'], $seasonInfo['type_id'], array('lineup_id'));
        if($seasonInfo['type'] == Model_User_Season::SEASON_TYPE_DEADLINE && $seasonInfo['period'] == $currPeriod && empty($seasonTeam['out_stage'])){
            if(!empty($playerDeadlinePeriod['lineup_id'])){
                $result['lineup_id'] = $playerDeadlinePeriod['lineup_id'];
                $result['season_team_id'] = $seasonTeamId;
            }
        }else{
            if(!empty($playerDeadlinePeriod['lineup_id'])){
                $lineup = Redis('Lineup')->getLineupInfo($playerDeadlinePeriod['lineup_id'], array('ability'));
                $result['invalid_lineup_ability'] = !empty($lineup['ability'])?$lineup['ability']:0;
            }
        }
        return $result;
    }

    /**
     * 释放未成功加入房间的玩家的阵容
     * @return bool
     */
    public function cronReleasePeriodSeasonLineup(){
        $currPeriod = tt_monday_date_format();
        //必须是周一
        $day = date('N');
        if ($day != 1) {
            if($currPeriod != 20241014){
                return false;
            }
        }
        $playerPeriods = Dao("Game_PlayerDeadlineSeason")->querySql('select  * from player_deadline_season_period where  period <= ? and join_time = ? and  lineup_release_time = ?', array($currPeriod, 0, 0));
        if(empty($playerPeriods)){
            return false;
        }
        foreach ($playerPeriods as $playerPeriod){
            $playerPeriodInfo = $this->redis->getPlayerDeadlinePeriodInfo($playerPeriod['player_id'], $playerPeriod['period'], $playerPeriod['deadline_season_id']);
            if(!empty($playerPeriodInfo['join_time']) || !empty($playerPeriodInfo['season_team_id'])){
                continue;
            }
            Redis('Lineup')->triggerReleaseLineup($playerPeriod['player_id'], $playerPeriod['lineup_id']);
            Redis()->commitMulti();
        }
        return true;
    }


}
