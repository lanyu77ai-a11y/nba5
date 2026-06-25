<?php
class Model_User_Boss extends Model_User_Base {
    private $redis;

    public function __construct(){
        parent::__construct();
        $this->redis = Redis('Boss');
    }

    const BOSS_STATE_ALIVE      = 0;
    const BOSS_STATE_DEAD       = 1;
    const BOSS_STATE_RECOVERY   = 2;

    //世界boss
    const BOSS_TYPE_WORLD = 1;
    //活动boss
    const BOSS_TYPE_ACTIVITY = 2;
    //公会boss
    const BOSS_TYPE_SOCIETY = 3;


    //10天
    const BOSS_PERIOD_EXPIRE_SECONDS =  864000;
    //3天
    const BOSS_DAY_EXPIRE_SECONDS =     259200 ;

    //克制球队数量
    const RestrainTeamNum = 3;

    //克制加成类型(1=世界Boss克制球队 2=个人boss明星指导)
    const RestrainWorldBossType = 1;
    const RestrainPersonalBossType = 2;

    /**
     * boss排行过期时间
     */
    const BOSS_RANK_EXPIRE_TIME = 86400 * 15;


    /**
     * Boss静态数据列表
     * @var array
     */
    public $tmpBossList = array();



    /**
     * 系统刷新boss
     * 一次性刷新今天所有时间段的boss,即使所有boss都已离开
     */
    public function cronFreshWorldBoss($openServerList = []){
        //TODO::功能开关
        //if(!$this->moduleStatus){
        //    return false;
        ///}
        ///

        $nowTime = tt_time();
        $dateH = date("G");
        $dateI = intval(date("i"));
        $today = date("Ymd");
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BOSS_PARAM, true);
        if(!$paramData){
            return false;
        }

        //克制球队
        $restrainTeamList = Static_Data::getBossRestrainTeam();
        $restrainTeamBuffList = Static_Data::bossRestrainTeamBuffList();
        if(count($restrainTeamList) < self::RestrainTeamNum || count($restrainTeamBuffList) < self::RestrainTeamNum){
            return false;
        }

        if (!$openServerList) {
            $openServerList = Static_Data::getOpenServerList();
        }
        if(empty($openServerList)){
            return false;
        }
        $serverFreshList = array();
        foreach ($openServerList as $openServer){
            Redis()->clear();
            $serverId = $openServer['id'];
            //今日boss已生成
            $bossList = $this->redis->getDayBossList($serverId, $today);
            if(!empty($bossList)){
                continue;
            }

            //加锁
            $lockKey = tt_create_rkey(array('FRESH_WORLD_BOSS_LOCK', $today, $serverId));
            $lockResult = $this->addLock($lockKey, 86400 , false);
            if(!$lockResult){
                return false;
            }

            $lastBossList = array();
            for ($i = 1; $i <= 7; $i ++){
                $lastCheckDay = date("Ymd", $nowTime - (86400 * $i));
                $lastCheckBossList = $this->redis->getDayBossList($serverId, $lastCheckDay);
                if(!empty($lastCheckBossList)){
                    $lastBossList = $lastCheckBossList;
                    break;
                }
            }

            //杀死Boss秒数,超过 ,刷新level-1 , 没超过level ,没杀死 level -1
            $killLevelSeconds = $paramData['upgrade_seconds'];
            $hours = $paramData['hours'];
            sort($hours);
            $startH = $hours[0];
            $endH = $hours[count($hours) - 1];
            $freshList = array();
            foreach ($hours as $dayHour){
                $direct = 0;
                $directLevel = 1;
                $lastStaticBossId = 0;
                $bossLevelList = array();
                $lastDayHourBossId = !empty($lastBossList[$dayHour])?$lastBossList[$dayHour]:0;
                if(!empty($lastDayHourBossId)){
                    $lastDayHourBoss = $this->redis->getBossInfo($lastDayHourBossId);
                    if(!empty($lastDayHourBoss)){
                        $directLevel = $lastDayHourBoss['level'];
                        if($lastDayHourBoss['state'] == self::BOSS_STATE_DEAD){
                            $lastStaticBossId = $lastDayHourBoss['boss_id'];
                            $staticLastBoss = Static_Data::getBossInfo($lastDayHourBoss['boss_id']);
                            $startKillTime = strtotime($lastDayHourBoss['day']) + $lastDayHourBoss['hour'] * 3600;
                            $endKillTime = $startKillTime + $staticLastBoss['duration'];
                            if($lastDayHourBoss['kill_time'] <= $startKillTime + $killLevelSeconds){
                                $direct = 1;
                            }
                        }else if($lastDayHourBoss['state'] == self::BOSS_STATE_RECOVERY){
                            $direct = -1;
                        }
                    }
                }
                //本时段boss最大等级
                $hourMaxBossLevel = Static_Data::getBossMaxLevel(self::BOSS_TYPE_WORLD, $dayHour);
                if($direct == 0){
                    //60分钟内击杀 平级 先往下找
                    for ($i = $directLevel ; $i >= 1; $i--) {
                        $bossLevelList[$i] = $i;
                    }
                    //++ 再往上找
                    for ($i = $directLevel + 1; $i <= $hourMaxBossLevel; $i++) {
                        $bossLevelList[$i] = $i;
                    }
                }else if($direct > 0){
                    //30分钟内击杀成功, 等级 ++
                    //++ 先往上找
                    for ($i = $directLevel + 1; $i <= $hourMaxBossLevel; $i++) {
                        $bossLevelList[$i] = $i;
                    }
                    //-- 再往下找
                    for ($i = $directLevel; $i >= 1; $i--) {
                        $bossLevelList[$i] = $i;
                    }
                }else if ($direct < 0){
                    //60分钟内没有被击杀, 等级--
                    //-- 从当前等级先往下找
                    for ($i = $directLevel - 1 ; $i >= 1; $i--) {
                        $bossLevelList[$i] = $i;
                    }
                    //++ 再往上找
                    for ($i = $directLevel ; $i <= $hourMaxBossLevel; $i++) {
                        $bossLevelList[$i] = $i;
                    }
                }

                $selectBoss = array();
                //按顺序查找BOSS
                foreach($bossLevelList as $selectLevel){
                    $levelBossList = Static_Data::getBossListByLevel($selectLevel, self::BOSS_TYPE_WORLD, $dayHour);
                    if($levelBossList){
                        //打散
                        shuffle($levelBossList);
                        foreach($levelBossList as $row){
                            //如果boss数量>1：过滤昨天同时期的BOSS
                            if(count($levelBossList) < 2 || (count($levelBossList) >= 2 && $row['id'] != $lastStaticBossId)){
                                $selectBoss = $row;
                                break 2;
                            }
                        }
                    }
                }
                if(!$selectBoss){
                    continue;
                }
                //筛选克制球队
                $currRestrainTeamList = $restrainTeamList;
                shuffle($currRestrainTeamList);
                $currRestrainTeamList = array_slice($currRestrainTeamList, 0, self::RestrainTeamNum);
                $currRestrainTeamBuffList = $restrainTeamBuffList;
                $teamList = array();
                foreach ($currRestrainTeamList as $teamId){
                    $buffId = tt_random_by_weight($currRestrainTeamBuffList, 1);
                    if($buffId > 0){
                        $teamList[$teamId] = $buffId;
                    }
                    //buff去重
                    unset($currRestrainTeamBuffList[$buffId]);
                }
                //克制球队不满3个
                if(count($teamList) != self::RestrainTeamNum){
                    return false;
                }
                $newBossData = array(
                    'server_id'=>$serverId,
                    'type'=>!empty($selectBoss['type'])?$selectBoss['type']:0,
                    'boss_id'=>$selectBoss['id'],
                    'day'=>$today,
                    'hour'=>$dayHour,
                    'level'=>$selectBoss['level'],
                    'state'=>0,
                    'score'=>0,
                    'killer_player_id'=>0,
                    'kill_time'=>0,
                    'rank_list' =>json_encode(array()),
                    'kill_player_num'=>0,
                    'total_kill_times'=>0,
                    'end_time'=>0,//结束击杀时间，回收时间(已死||已被刷新)
                    'finish_time'=>0,
                    'last_push_time'=>0,
                    //TODO::双倍战术经验
                    'double_exp'=>0,
                    'restrain_team'=>json_encode($teamList),
                    'create_time'=>$nowTime,
                );
                $newBossId = $this->redis->setBossInfo(0, $newBossData, self::BOSS_PERIOD_EXPIRE_SECONDS);
                $newBossData['id'] = $newBossId;
                $freshList[$dayHour] = $newBossData;
            }
            $serverFreshList[$serverId] = $freshList;
            Redis()->commitMulti();
        }
        return $serverFreshList;
    }

    /**
     * boss首页
     */
    public function index($checkHour = 0){
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BOSS_PARAM, true);
        if(!$paramData['hours']){
            E(Constant_Status::CONFIG_ERROR);
        }
        $hours = $paramData['hours'];
        sort($hours);
        $startH = $hours[0];
        $endH = $hours[count($hours) - 1];
        $dayFreeTimes = $paramData['day_free'];
        $dayBuyLimitNum = $paramData['day_buy_limit'];

        $costType = $paramData['cost_type'];
        $costNum = $paramData['cost_num'];
        $coolSeconds = $paramData['cd_seconds'];

        $today = date("Ymd");
        $todayTime = strtotime($today);
        $dayBossList = $this->redis->getDayBossList($this->serverId, $today);
        //Boss刷新中
        if(empty($dayBossList)){
            E(Constant_Status::CP_CARD_PEV_BOSS_WAIT_FREAH);
        }
        $bossHours = array_keys($dayBossList);
        $dateH = date("G");
        if(empty($checkHour)){
            foreach ($hours as $dayHour){
                if($dateH <= $dayHour && !empty($dayBossList[$dayHour])){
                    $rowBossInfo = $this->redis->getBossInfo($dayBossList[$dayHour]);
                    if($rowBossInfo['state'] == self::BOSS_STATE_ALIVE){
                        $checkHour = $dayHour;
                        break;
                    }
                }
            }
        }
        if(empty($checkHour)){
            $checkHour = end($bossHours);
        }
        if(!in_array($checkHour, $hours) || empty($dayBossList[$checkHour])){
            E(Constant_Status::CP_CARD_PEV_BOSS_NOT_SHOW_HOUR);
        }
        $checkBossInfo = $this->redis->getBossInfo($dayBossList[$checkHour]);
        $staticBoss = Static_Data::getBossInfo($checkBossInfo['boss_id']);
        if(empty($checkBossInfo) || empty($staticBoss)){
            E(Constant_Status::CP_CARD_PEV_BOSS_WAIT_FREAH);
        }

        //1秒钟锁
        $lockKey = tt_create_rkey(array('PLAYER_WORLD_BOSS_INDEX_LOCK', $checkHour , $this->uid));
        $lockRes = $this->addLock($lockKey, 1, false);
        if(empty($lockRes)){
            E(Constant_Status::PLAYER_LOCKED);
        }

        $newLineupInfo = array();
        //玩家Boss赛阵容复制
        $lineupId = M('User_Lineup')->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_BOSS);
        if(empty($lineupId)){
            $lineupInfo = M("User_Lineup")->copyLineup(Model_User_Lineup::LINEUP_TYPE_SEASON, Model_User_Lineup::LINEUP_TYPE_BOSS);
            if(empty($lineupInfo['lineup_info']['id'])){
                E(Constant_Status::DATA_EXCEPTION);
            }
            $lineupId = $lineupInfo['lineup_info']['id'];
            $lineupAbility = $lineupInfo['lineup_info']['ability'];

            //获取复制阵容格式化数据(返回给前端用)
            $newLineupInfo = M("User_Lineup")->getFormatCopyLineData($lineupInfo);
        }else{
            $lineupInfo = Redis('Lineup')->getLineupInfo($lineupId, array('ability'));
            $lineupAbility = $lineupInfo['ability'];
        }
        $nowTime = tt_time();
        //击杀次数||冷却次数||玩家击杀状态(0=可击杀 1=排队中 2=有战报未查看)||击杀血量||上次击杀时间||自动分数
        $killTimes = $coolTimes = $status = $score = $lastKillTime = $autoScore = 0;
        //即将登场的Boss
        $isNextBoss = 1;
        //Boss开始击杀时间
        $killStartTime = strtotime($checkBossInfo['day']) + $checkBossInfo['hour'] * 3600;
        $killEndTime = $killStartTime + $staticBoss['duration'];
        if($nowTime >= $killStartTime){
            $isNextBoss = 0;
            //最近一次击杀的BOSS
            $playerKillBoss = $this->redis->getPlayerKillBossInfo($this->uid, $checkBossInfo['id']);
            if(!empty($playerKillBoss)){
                $score  =$playerKillBoss['score'];
                $killTimes = $playerKillBoss['kill_times'];
                $coolTimes = $playerKillBoss['cooling_times'];
                //击杀中
                if($checkBossInfo['state'] == self::BOSS_STATE_ALIVE && $nowTime < $killEndTime){
                    $lastKillTime = $playerKillBoss['last_kill_time'];
                    $autoScore = (int)$this->redis->getPlayerAutoScore($this->serverId, $this->uid, $checkBossInfo['id']);
                }
                if($playerKillBoss['state'] == 0){
                    //正在排队中
                    $status = 1;
                }
//                else if($playerKillBoss['state'] != 0 && !$playerKillBoss['check_time'] && $isFresh){
//                    //处理完毕没有查看
//                    $status = 2;
//                }
            }
        }

        $dayFinish = 0;
        $dayLastHour = end($bossHours);
        if($dayLastHour){
            $lastBossInfo = $this->redis->getBossInfo($dayBossList[$dayLastHour]);
            if(!empty($lastBossInfo['state']) || $dateH > $dayLastHour){
                $dayFinish = 1;
            }
        }

        $freeReceive = $leftFreeTimes = 0;
        //今日免费次数已领取
        $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('boss_challenge_time', 'boss_challenge_left', 'auto_kill_boss'));
        if(!empty($playerExtra['boss_challenge_time']) && $playerExtra['boss_challenge_time'] >= $todayTime){
            $leftFreeTimes = $playerExtra['boss_challenge_left'];
        }else if(!$dayFinish){//今日boss都结束了，不能再领免费次数
            //领取
            $freeReceive = 1;
            Redis('PlayerExtra')->savePlayerExtra($this->uid, array('boss_challenge_time'=>$nowTime, 'boss_challenge_left'=>$dayFreeTimes), $this->playerExpireTime);
            $leftFreeTimes = $dayFreeTimes;
        }
        $diamondExchange = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DIAMOND_RATIO, true);
        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('level', 'vip'));
        //是否可以开启自动挑战boss
        $isAbleAuto = M('User_VipPrivilege')->vvip(Model_User_VipPrivilege::VIP_TYPE_AUTO_KILL_BOSS, $playerInfo['vip']);
        $playerResource = Redis('Resource')->getById($this->uid, array('boss_ticket', 'diamond'));

        $result = array(
            //玩家状态(0=自由 1=排队中 2=新报告待查看)
            'status'=>$status,
            'is_next_boss' => $isNextBoss,
            //单日可领免费次数
            'day_free_boss_ticket'=>$dayFreeTimes,
            //剩余免费挑战币数量
            'free_boss_ticket'=> $leftFreeTimes,
            //是否领取单日免费挑战券
            'free_receive'=>$freeReceive,
            'boss_info' => $this->buildBossInfo($checkBossInfo, $staticBoss),
            //单次消耗比赛券类型及数量
            'cost_type'=>$costType,
            'cost_num'=>$costNum,
            //冷却消耗资源类型
            'cd_type'=> $paramData['cd_type'],
            'cd_diff'=> $paramData['cd_diff'],
            'cd_basic'=> $paramData['cd_basic'],
            'cd_raise'=> $paramData['cd_raise'],
            //boss挑战券-钻石比例
            'diamond_boss_ticket'=>$diamondExchange[$costType],
            'player_lineup_id' => $lineupId,
            'player_lineup_ability' => $lineupAbility,
            // 今日已购买boss挑战券数量
            'day_buy_limit'=>$dayBuyLimitNum,
            'day_buy_num'=>$this->redis->getDayBuyBossTicket($today, $this->uid),
            'restrain_list'=>$this->getRestrainList($checkBossInfo, $lineupId),
            //是否可以开启自动打boss
            'auto_able'=>!empty($isAbleAuto)?1:0,
            //是否已经开启自动打boss
            'is_auto'=>!empty($playerExtra['auto_kill_boss'])?$playerExtra['auto_kill_boss']:0,
            'boss_ticket'=>!empty($playerResource['boss_ticket'])?$playerResource['boss_ticket']:0,
            'diamond'=>!empty($playerResource['diamond'])?$playerResource['diamond']:0,
            'new_lineup_info' => $newLineupInfo,
        );
        if(!$isNextBoss){
            $result['player_info'] = array(
                'score'=>$score,
                'kill_times'=>$killTimes,
                'cooling_times'=>$coolTimes,
                //自动分数（=0 手动中 >0 自动中 <0自动中，挑战券不足）
                'auto_score'=>$autoScore,
            );
            $result['cooling_seconds']= $coolSeconds;
            //上次击杀时间
            $result['last_kill_time']= $lastKillTime > 0 ? $lastKillTime:0;
        }
        $lastCheckTime = Redis("Player")->getPlayerCheckTime($this->uid, 'boss');
        //更新红点
        if($checkHour == $dateH && $lastCheckTime < $todayTime + $dateH * 3600){
            M('User_Flag')->triggerFlag($this->uid, 'boss');
        }
        Redis("Player")->setPlayerCheckTime($this->uid, 'boss', $nowTime, $this->playerExpireTime);

        //广告
        $adRow = M('User_Ad')->getAdInfo(Model_User_Ad::AD_TYPE_BOSS, 2);
        $result['ad_info'] = $adRow;
        return $result;
    }

    /**
     * 购买boss挑战券
     * @param $num
     * @return array
     * @throws Exception
     */
    public function buyBossTicket($num){
        $this->addLock();
        $today = date("Ymd");
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BOSS_PARAM, true);
        if(!$paramData['day_buy_limit']){
            E(Constant_Status::CONFIG_ERROR);
        }
        $diamondExchange = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DIAMOND_RATIO, true);
        if(empty($diamondExchange[Constant_Param::RESOURCE_TYPE_BOSS_TICKET])){
            E(Constant_Status::CONFIG_ERROR);
        }
        if(empty($num) || !tt_is_int($num)){
            E(Constant_Status::PARAM_ERROR);
        }
        $buyedNum = $this->redis->getDayBuyBossTicket($today, $this->uid);
        if($buyedNum + $num > $paramData['day_buy_limit']){
            E(Constant_Status::CP_CARD_PEV_BOSS_DAILY_BUY_CHALLENGE_TOP);
        }
        $playerCostNum = intval($num * $diamondExchange[Constant_Param::RESOURCE_TYPE_BOSS_TICKET]);
        if(!tt_is_int($playerCostNum)){
            E(Constant_Status::PARAM_ERROR);
        }
        $exchange = array();
        tt_cost_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_DIAMOND , 0 , $playerCostNum)), $exchange);
        tt_reward_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_BOSS_TICKET , 0 , $num)), $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        //玩家单日购买数量++
        $this->redis->setDayBuyBossTicket($today, $this->uid, $num, self::BOSS_DAY_EXPIRE_SECONDS);
        $result = array(
            'num'=>$num,
            'cost_diamond'=>$playerCostNum,
            'exchange'=>$exchangeResult,
        );
        return $result;
    }

    /**
     * 查看Boss阵容
     * @param $cpCardBossId
     * @return array
     * @throws Exception
     */
    public function getBossLineup($gameBossId){
        $cpCardBoss = $this->redis->getBossInfo($gameBossId);
        if(empty($cpCardBoss['boss_id'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $staticBoss = Static_Data::getBossInfo($cpCardBoss['boss_id']);
        if(empty($staticBoss)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = array(
            'npc_lineup_info'=> M('User_Lineup')->getNPCLineup($staticBoss['npc_id'], [], $staticBoss['npc_float_attr_num']),
        );
        return $result;
    }

    /**
     * Boss 奖励信息
     */
    public function getBossRewardList($cpCardBossId){
        $list = array();
        $cpCardBoss = $this->redis->getBossInfo($cpCardBossId);
        if(empty($cpCardBoss['boss_id'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $staticBoss = Static_Data::getBossInfo($cpCardBoss['boss_id']);
        if(empty($staticBoss)){
            E(Constant_Status::PARAM_ERROR);
        }
        //参与奖
        $joinRewardDetail = Static_Data::getRewardDetailInfo($staticBoss['reward']);
        $list['join_reward'] = tt_get_view_rewards($joinRewardDetail['awards']);
        //击杀前3名奖励
        for($rank=1;$rank<=3;$rank++){
            $rankRewardDetail = Static_Data::getRewardDetailInfo($staticBoss['rank_'.$rank.'_reward']);
            $list['rank_reward_'.$rank] = tt_get_view_rewards($rankRewardDetail['awards']);
            if(!empty($staticBoss['rank_'.$rank.'_extra_reward'])){
                list($minScore, $rankExtraReward) = explode('|', $staticBoss['rank_'.$rank.'_extra_reward']);
                $rankExtraRewardDetail = Static_Data::getRewardDetailInfo($rankExtraReward);
                $list['rank_extra_reward_'.$rank] = array(
                    'min_score'=>$minScore,
                    'reward'=>tt_get_view_rewards($rankExtraRewardDetail['awards']),
                );
            }
        }
        //击杀Boss奖励
        $killRewardDetail = Static_Data::getRewardDetailInfo($staticBoss['kill_reward']);
        $list['kill_boss_reward'] = tt_get_view_rewards($killRewardDetail['awards']);
        $result = array(
            'list'=>$list,
        );
        return $result;
    }

    /**
     * 获取克制球队加成信息
     * @param $gameBoss
     * @return array
     */
    public function getRestrainList($gameBoss, $lineupId){
        $list = array();
        if(!empty($gameBoss['restrain_team'])){
            $lineupInfo = Redis('Lineup')->getLineupInfo($lineupId, ['offense_tactic', 'defense_tactic', 'team_list']);
            $teamList = json_decode($lineupInfo['team_list'], true);
            $restrainList = json_decode($gameBoss['restrain_team'], true);
            foreach ($restrainList as $teamId =>$restrainId){
                $info = Static_Data::getBossRestrainTeamBuff($restrainId);
                $list[] = array(
                    'team_id'=>$teamId,
                    'active'=>!empty($teamList[$teamId])?$teamList[$teamId]:0,
                    'info'=>array(
                        'basic'=>$info['basic'],
                        'ratio'=>$info['ratio'],
                    ),
                );
            }
        }
        return $list;
    }

    /**
     * Boss基础信息
     * @param $cpCardBoss
     * @param $staticBoss
     * @return array
     */
    public function buildBossInfo($cpCardBoss , $staticBoss){
        $bossLineup = M("User_Lineup")->getNPCLineup($staticBoss['npc_id'], [], $staticBoss['npc_float_attr_num']);
        //世界Boss已离开
        if($cpCardBoss['type'] == self::BOSS_TYPE_WORLD){
            if($cpCardBoss['state'] == self::BOSS_STATE_ALIVE && tt_time() > strtotime($cpCardBoss['day']) + 3600 * $cpCardBoss['hour'] + $staticBoss['duration']){
                $cpCardBoss['state'] = self::BOSS_STATE_RECOVERY;
            }
        }
        $bossInfo = array(
            'type'=>$cpCardBoss['type'],
            'day'=>$cpCardBoss['day'] ,
            'hour' =>$cpCardBoss['hour'],
            'game_boss_id'=>$cpCardBoss['id'],
            'name'=>$staticBoss['name'],
            'max_score'=>$staticBoss['max_score'],
            'level'=>$staticBoss['level'],
            'score'=>$cpCardBoss['score'] > $staticBoss['max_score']?$staticBoss['max_score']:$cpCardBoss['score'],
            //boss当前状态:0=击杀中 1=已击杀 2=已回收
            'state'=>$cpCardBoss['state'],
            'team_id'=>$staticBoss['team_id'],
            'start_time'=>strtotime($cpCardBoss['day']) + 3600 * $cpCardBoss['hour'],
            'ability'=>$bossLineup['ability'],
        );
        return $bossInfo;
    }

    /**
     * 手动击杀世界boss
     * @return array
     * @throws Exception
     */
    public function killBoss(){
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_BOSS)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BOSS_PARAM, true);
        if(empty($paramData['hours'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $this->addLock();
        $hours = $paramData['hours'];
        sort($hours);
        $startH = $hours[0];
        $endH = $hours[count($hours) - 1];
        $dayFreeTimes = $paramData['day_free'];

        $costType = $paramData['cost_type'];
        $costNum = $paramData['cost_num'];
        $coolingSeconds = $paramData['cd_seconds'];

        $dateH = date("G");
        $nowTime = tt_time();
        $today = date("Ymd");
        $todayTime = strtotime($today);
        //未开始
        if($dateH < $startH){
            E(Constant_Status::CP_CARD_PEV_BOSS_NOT_SHOW_HOUR);
        }
        if($dateH > $endH){
            E(Constant_Status::CP_CARD_PEV_BOSS_END);
        }

        if(!in_array($dateH, $hours)){
            E(Constant_Status::CP_CARD_PEV_BOSS_NOT_SHOW_HOUR);
        }
        $dayBossList = $this->redis->getDayBossList($this->serverId, $today);
        if(empty($dayBossList[$dateH])){
            E(Constant_Status::CP_CARD_PEV_BOSS_NOT_SHOW_HOUR);
        }
        $currBoss = $this->redis->getBossInfo($dayBossList[$dateH]);
        //等待BOSS刷新
        if(empty($currBoss['id']) || empty($currBoss['server_id']) || $currBoss['day'] != $today ||  $currBoss['server_id'] != $this->serverId){
            E(Constant_Status::CP_CARD_PEV_BOSS_WAIT_FREAH);
        }
        //Boss 已死
        if($currBoss['state'] != self::BOSS_STATE_ALIVE){
            E(Constant_Status::CP_CARD_PEV_BOSS_DEAD);
        }
        $staticBoss = Static_Data::getBossInfo($currBoss['boss_id']);

        if(empty($staticBoss)){
            E(Constant_Status::CONFIG_ERROR);
        }
        //未到击杀开始时间
        $killStartTime = strtotime($currBoss['day']) + $currBoss['hour'] * 3600;
        $killEndTime = $killStartTime + $staticBoss['duration'];
        if($nowTime < $killStartTime || $nowTime > $killEndTime){
            E(Constant_Status::CP_CARD_PEV_BOSS_NOT_SHOW_HOUR);
        }
        //系统自动挑战中
        $autoScore = $this->redis->getPlayerAutoScore($this->serverId, $this->uid, $currBoss['id']);
        if($autoScore !== false){
            E(Constant_Status::CP_CARD_PEV_BOSS_AUTOING);
        }
        $lineupId =  M('User_Lineup')->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_BOSS);
        //阵容不完整
        if(empty($lineupId)){
            E(Constant_Status::LINEUP_NOT_FULL);
        }

        //玩家击杀当前BossId
        $playerKillBoss = $this->redis->getPlayerKillBossInfo($this->uid, $currBoss['id']);
        //上一次击杀还在排队
        if(isset($playerKillBoss['state']) && $playerKillBoss['state'] == 0){
            E(Constant_Status::CP_CARD_PEV_BOSS_WAIT_ONLINE);
        }
        //判断是否正在冷却中
        if(isset($playerKillBoss['last_kill_time']) && $playerKillBoss['last_kill_time'] > ($nowTime - $coolingSeconds)){
            E(Constant_Status::CP_CARD_PEV_BOSS_COOLING);
        }
        $playerCostNum = $costNum;
        $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('boss_challenge_time', 'boss_challenge_left'));
        //今日免费次数未领取
        if(empty($playerExtra['boss_challenge_time']) || $playerExtra['boss_challenge_time'] < $todayTime){
            $playerExtra['boss_challenge_left'] = 0;
        }
        $exchangeResult = array();
        //免费
        if($playerExtra['boss_challenge_left'] > 0){
            $playerCostNum = 0;
            $playerExtra['boss_challenge_left'] -= 1;
            Redis('PlayerExtra')->savePlayerExtra($this->uid, array('boss_challenge_left'=>$playerExtra['boss_challenge_left']), $this->playerExpireTime);
        }else{
            $exchange = array();
            tt_cost_to_exchange(array(array($costType , 0 , $playerCostNum)), $exchange);
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        $period = tt_monday_date_format();
        $showBoss = $this->getBossFightTeam($staticBoss);
        $result = $this->pushKillBossInfo($this->serverId, $period, $lineupId, $playerKillBoss, $currBoss , $staticBoss , $showBoss,  $paramData , $playerCostNum, 0, $this->uid);
        $result['exchange'] = $exchangeResult;
        $result['pc_num'] = $playerCostNum;
        return $result;
    }

    /**
     * 挑战Boss 进队列
     * @param $playerKillInfo
     * @param $bossInfo
     * @param $staticBoss
     * @param $suppressList
     * @param $hostFightTeam
     * @param $fightData
     * @param $coolingSeconds
     * @param $costTicketNum
     * @param $ticketType
     * @param int $playerId
     * @param int $isAuto
     * @return array
     * @throws Exception
     */
    public function pushKillBossInfo($serverId , $period, $lineupId, $playerKillInfo, $bossInfo , $staticBoss ,$showHost,  $fightData , $costNum, $isAuto , $playerId, $fightPlayerId = 0 ){
        $coolingSeconds = $fightData['cd_seconds'];
        $costType = $fightData['cost_type'];
        $nowTime = tt_time();
        if(empty($fightPlayerId)){
            $fightPlayerId = $playerId;
        }
        if(empty($playerKillInfo)){
            $playerKillInfo = array(
                'player_id'=>$playerId,
                'boss_id'=>$bossInfo['id'],
                'server_id'=>$serverId,
                'day'=>$bossInfo['day'],
                'hour'=>$bossInfo['hour'],
                //正在排队中
                'state'=>0,
                'score'=>0,
                'check_time'=>0,
                'kill_times'=>0,
                'last_kill_time'=>0,
                'rank'=>0,
                'is_kill_boss'=>0,
                'cooling_times'=>0,
                'join_reward'=>'',
                'rank_reward'=>'',
                'kill_boss_reward'=>0,
                'reward_time'=>0,
                'is_auto'=>$isAuto,
                'create_time'=>$nowTime,
            );
            $this->redis->setPlayerKillBossInfo($playerId, $bossInfo['id'], $playerKillInfo, self::BOSS_DAY_EXPIRE_SECONDS);
        }else{
            //更新状态,正在排队中
            $this->redis->setPlayerKillBossInfo($playerId, $bossInfo['id'], array('state'=>0 ,'check_time'=>0, 'is_auto'=>$isAuto), self::BOSS_DAY_EXPIRE_SECONDS);
        }
        //阵容
        $lineupInfo = Redis('Lineup')->getLineupInfo($lineupId, ['offense_tactic', 'defense_tactic', 'team_list', 'type']);
        //玩家阵容克制球队加成
        $addBasic = $addRatio = 0;
        $teamList = json_decode($lineupInfo['team_list'], true);
        //准备战斗 玩家客场挑战
        $fightModel = M('User_Fight');
        //玩家战斗完毕,增加战术使用熟练度
        $addExpNum = 1;
        if($bossInfo['type'] == self::BOSS_TYPE_WORLD){
            $restrainTeam = json_decode($bossInfo['restrain_team'], true);
            if(!empty($teamList) && !empty($restrainTeam)){
                foreach ($teamList as $teamId =>$num){
                    if(!empty($restrainTeam[$teamId])){
                        $info = Static_Data::getBossRestrainTeamBuff($restrainTeam[$teamId]);
                        if(!empty($info['basic'])){
                            $addBasic += $info['basic'] * $num;
                        }
                        if(!empty($info['ratio'])){
                            $addRatio += $info['ratio'] * $num;
                        }
                    }
                }
            }
        }else if($bossInfo['type'] == self::BOSS_TYPE_ACTIVITY){
            //活动boss球队加成
            $bossTeamNum = !empty($teamList[$staticBoss['team_id']])?$teamList[$staticBoss['team_id']]:0;
            $addBasic = $bossTeamNum * $fightData['activity_boss_team_basic'];
        }else if($bossInfo['type'] == self::BOSS_TYPE_SOCIETY){
            //公会BOSS不加战术经验 by@刘宦卿
            $addExpNum = 0;
            //公会BOSS挑战buff-战力buff
            if(!empty($fightData['use_item']) && $fightData['use_item']['sub_type'] == Constant_Param::ITEM_SUB_TYPE_SOCIETY_BOSS_BUFF && !empty($fightData['use_item']['args'])){
                $staticBuff = Static_Data::getBuffInfo($fightData['use_item']['args']);
                $hostBuff = $guestBuff = array();
                if(!empty($staticBuff['is_debuff'])){
                    $guestBuff['debuff_ids'] = array($fightData['use_item']['args']);
                }else{
                    $guestBuff['buff_ids'] = array($fightData['use_item']['args']);
                }
                //设置战前缓冲数据[0主场 1客场]
                $fightModel->setBuffers([$hostBuff, $guestBuff]);
            }
        }

        $showGuest = $fightModel->showPlayerInfo($fightPlayerId, $lineupInfo['type']);
        $fightResult = $fightModel->fight(Model_User_Fight::FIGHT_TYPE_WORLD_BOSS, 0,  [0, $staticBoss['npc_id']], [$lineupId, 0], $showHost, $showGuest);
        //战斗失败
        if (!isset($fightResult['status']) || $fightResult['status'] != 1){
            E(Constant_Status::FIGHT_FAIL);
        }
        //玩家总积分(扣除BOSS血量)
        $hostScore = $fightResult['match_live']['host_score'];
        $guestScore = $fightResult['match_live']['guest_score'];
        $reportId = $fightResult['match_live']['report_id'];

        //战斗参数
        //玩家段位加分
        $seasonLevelId = M('User_Season')->getLevel($fightPlayerId);
        $seasonLevel = Static_Data::getSeasonLevelInfo($seasonLevelId);

        //玩家击杀Boss分数
        //基础分(10分)
        $fightScore = $fightData['fight_basic'];
        //玩家段位加分
        $fightScore += $seasonLevel['boss_score'];

        //玩家比Boss多的净胜分
        if($guestScore > $hostScore){
            $fightScore +=  intval(($guestScore- $hostScore) * (1+ $fightData['fight_ratio']));
        }

        //公式确认 实际人气值=比赛净胜分*（1+百分比加成）+固定值加成+基础人气值+段位人气值

        //克制球员加分
        $fightScore += intval($fightScore * $addRatio / 100);
        $fightScore += $addBasic;
        if($bossInfo['type'] == self::BOSS_TYPE_SOCIETY && !empty($fightData['use_item'])){
            //公会BOSS挑战buff-人气值增加固定值
            if($fightData['use_item']['sub_type'] == Constant_Param::ITEM_SUB_TYPE_SOCIETY_BOSS_BASIC_SCORE){
                $fightScore += $fightData['use_item']['args'];
            }else if($fightData['use_item']['sub_type'] == Constant_Param::ITEM_SUB_TYPE_SOCIETY_BOSS_PERCENT_SCORE){
                //公会BOSS挑战buff-人气值增加百分比
                $fightScore += intval($fightScore * $fightData['use_item']['args'] / 100);
            }
        }

        //BOSS结算发奖
        $queueData = array(
            'boss_id'=>$bossInfo['id'],
            'player_id'=>$playerId,
            'fight_player_id'=>$fightPlayerId,
            'server_id'=>$serverId,
            'params'=>array(
                'cost_type'=>$costType,
                'fight_score' =>$fightScore,
                'exp_num'=>$addExpNum,
                'cooling_seconds'=>$coolingSeconds,
                'cost_num'=>$costNum,
                'basic'=>$addBasic,
                'ratio'=>$addRatio,
                'offense_id'=>$lineupInfo['offense_tactic'],
                'denense_id'=>$lineupInfo['defense_tactic'],
                'period'=>$period,
                'now_time'=>$nowTime,
                'report_id'=>$reportId,
                'host_score'=>$hostScore,
                'guest_score'=>$guestScore,
                //公会boss额外奖励道具id
                'extra_reward_item_id' =>!empty($fightData['extra_reward_item_id'])?$fightData['extra_reward_item_id']:0,
            ),
        );
        // 达人冲刺：世界Boss挑战次数（cond_type=1012），队列异步前先记录一次
        if ($bossInfo['type'] == self::BOSS_TYPE_WORLD) {
            $queueData['params']['sprint_hooked'] = 1;
        }
        $this->redis->triggerKillBoss($queueData);
        //$killResult = $this->queueKillBoss($queueData['boss_id'],$queueData['player_id'],$queueData['params']);
        return array(
            'score'=>$fightScore
        );
    }


    /**
     * 守护进程处理：击杀世界boss
     * @param $gameBossId
     * @param $playerId
     * @param $fightLineup
     * @param $params
     * @return array|bool
     * @throws Exception
     */
    public function queueKillBoss($gameBossId, $playerId, $fightPlayerId, $params){

        $playerKillBoss = $this->redis->getPlayerKillBossInfo($playerId, $gameBossId);
        if(empty($playerKillBoss['boss_id'])){
            return false;
        }
        $bossInfo = $this->redis->getBossInfo($gameBossId);
        if(empty($bossInfo['boss_id'])){
            return false;
        }
        $staticBoss = Static_Data::getBossInfo($bossInfo['boss_id']);
        if(empty($staticBoss)){
            return false;
        }

        //已处理完毕（0=排队中 1=击杀成功 2=Boss已死,没有击杀到 3=参数错误 4=系统处理超时 5=扣券失败 6=战斗失败）
        if($playerKillBoss['state'] > 0){
            return false;
        }
        //真实战斗玩家信息
        $fightPlayer = Redis("Player")->getPlayerById($fightPlayerId, array('server_id', 'user_code', 'player_name'));
        $dateH = date("G");
        $nowTime = $params['now_time'];
        $period = $params['period'];
        $reportId = $params['report_id'];
        $hostScore = $params['host_score'];
        $guestScore = $params['guest_score'];
        $today = date("Ymd", $nowTime);
        //获取玩家serverID
        $playerInfo = Redis('Player')->getPlayerById($playerId, array('server_id'));
        $dayExpireSeconds = self::BOSS_DAY_EXPIRE_SECONDS;
        $periodExpireSeconds = self::BOSS_PERIOD_EXPIRE_SECONDS;
        //过期时间区分
        if($bossInfo['type'] == self::BOSS_TYPE_ACTIVITY){
            $activityInfo = Static_Data::getActivityInfo($bossInfo['day']);
            $dayExpireSeconds = $periodExpireSeconds = $activityInfo['reward_end_time'] + 86400 * 7 - $nowTime;
        }
        //不是当前BOSS,已过期
        if($bossInfo['type'] == self::BOSS_TYPE_WORLD && $bossInfo['hour'] != $dateH){
            //如果消费了,返还挑战券
            if($params['cost_num']){
                $exchange = array();
                tt_reward_to_exchange(array(array($params['cost_type'] , 0 , $params['cost_num'])), $exchange);
                M('User_Player')->setPlayerId($playerId)->exchange($exchange, 1);
            }
            $this->redis->setPlayerKillBossInfo($playerId, $gameBossId, array('state'=>Constant_Status::CP_CARD_PEV_BOSS_FRESH), self::BOSS_DAY_EXPIRE_SECONDS);
            $this->notifyFightResult($bossInfo['type'], $gameBossId , $playerId, $playerKillBoss['is_auto'], array('fight_score'=>0));
            Redis()->commitMulti();
            return true;
        }
        //未到击杀开始时间
        $killStartTime = strtotime($bossInfo['day']) + $bossInfo['hour'] * 3600;
        if($bossInfo['type'] == self::BOSS_TYPE_WORLD &&  $nowTime < $killStartTime){
            $this->redis->setPlayerKillBossInfo($playerId, $gameBossId, array('state'=>Constant_Status::CP_CARD_PEV_BOSS_NOT_SHOW_HOUR), self::BOSS_DAY_EXPIRE_SECONDS);
            $this->notifyFightResult($bossInfo['type'], $gameBossId , $playerId, $playerKillBoss['is_auto'], array('fight_score'=>0));
            Redis()->commitMulti();
            return true;
        }

        //BOSS 已被击杀 || 已被回收
        if($bossInfo['state'] != self::BOSS_STATE_ALIVE || $bossInfo['end_time'] > 0){
            //如果消费了,返还挑战券
            if($params['cost_num']){
                $exchange = array();
                tt_reward_to_exchange(array(array($params['cost_type'] , 0 , $params['cost_num'])), $exchange);
                M('User_Player')->setPlayerId($playerId)->exchange($exchange, 1);
            }
            $this->redis->setPlayerKillBossInfo($playerId, $gameBossId, array('state'=>Constant_Status::CP_CARD_PEV_BOSS_DEAD), $dayExpireSeconds);
            $this->notifyFightResult($bossInfo['type'], $gameBossId , $playerId , $playerKillBoss['is_auto'], array('fight_score'=>0));
            Redis()->commitMulti();
            return true;
        }

        $fightScore = $params['fight_score'];
        //玩家击杀该BOSS分数++
        $playerkillScore = $this->redis->getPlayerKillScore($playerId, $gameBossId);
        $newKillPlayerNum = $this->redis->getKillPlayerNum($gameBossId);
        if($playerkillScore){
            list($playerScore) = explode('.' , $playerkillScore);
            $newScore = $playerScore + $fightScore;
        }else{
            $newScore = $fightScore;
            $newKillPlayerNum ++;
        }

        //积分一样 按最后一次击杀时间正序
        $sortTime = tt_rank_decimal($nowTime);
        $newScore = $newScore + $sortTime;

        $this->redis->setPlayerKillScore($playerId, $gameBossId, $newScore, $dayExpireSeconds);
        //活动boss击杀榜单
        $playerExchange = array();
        if($bossInfo['type'] == self::BOSS_TYPE_ACTIVITY){
            $activityTimeScore = tt_rank_decimal($nowTime);
            $activityKillScore = $this->redis->getPlayerActivityKillScore($playerInfo['server_id'], $bossInfo['day'] , $playerId);
            $addActivityScore = $activityKillScore + $fightScore + $activityTimeScore;
            $this->redis->setPlayerActivityKillScore($playerInfo['server_id'], $playerId, $bossInfo['day'], $addActivityScore, $periodExpireSeconds);
            //增加玩家活动boss击杀血量
            $this->redis->hIncrPlayerActivityBossScore($bossInfo['day'], $playerId, $fightScore);
            //单次打boss奖励
            $joinReward = Static_Data::getRewardDetailInfo($staticBoss['reward']);
            tt_reward_to_exchange($joinReward['awards'], $playerExchange);
            //活动红点重置
            $activityInfo = Static_Data::getActivityInfo($bossInfo['day']);
            M('User_Activity')->triggerFlag($activityInfo['type'], $activityInfo['id'], $activityInfo['pid'], $activityInfo['group']);
        }

        //更新玩家一周boss挑战的总积分
        if($bossInfo['type'] == self::BOSS_TYPE_WORLD){
            $playerPeriodBoss = $this->redis->getPlayerPeriodBoss($playerId, $period);
            if(empty($playerPeriodBoss)){
                $playerPeriodBoss = array(
                    'score'=>0,
                    'score_reward'=>'',
                );
            }
            $playerPeriodBoss['score'] += $fightScore;
            $playerPeriodBoss['last_kill_time'] = $nowTime;
            $weekScore = $playerPeriodBoss['score'] + $sortTime;
            $this->redis->setPeriodKillScore($playerInfo['server_id'], $playerId, $period,$weekScore, self::BOSS_PERIOD_EXPIRE_SECONDS);
            $this->redis->setPlayerPeriodBoss($playerId, $period, $playerPeriodBoss, self::BOSS_PERIOD_EXPIRE_SECONDS);
            //更新积分奖励红点
            M('User_Flag')->triggerFlag($playerId, 'boss');
        }

        //公会BOSS单次击杀奖励
        if($bossInfo['type'] == self::BOSS_TYPE_SOCIETY){
            $joinReward = Static_Data::getRewardDetailInfo($staticBoss['reward']);
            tt_reward_to_exchange($joinReward['awards'], $playerExchange);
            //公会boss额外奖励道具id
            if(!empty($params['extra_reward_item_id'])){
                tt_reward_to_exchange(array(array(Constant_Param::AWARD_TYPE_ITEM, $params['extra_reward_item_id'], 1)), $playerExchange);
            }
            //玩家单周人气值
            $playerSocietyPeriodBoss = Redis("SocietyBoss")->getPlayerSocietyPeriodBoss($playerId, $period);
            if(empty($playerSocietyPeriodBoss)){
                $playerSocietyPeriodBoss = array(
                    'score'=>0,
                    'score_reward'=>'',
                );
            }
            $playerSocietyPeriodBoss['score'] += $fightScore;
            $playerSocietyPeriodBoss['last_kill_time'] = $nowTime;
            $playerSocietyPeriodBoss['last_society_id'] = $bossInfo['hour'];
            Redis("SocietyBoss")->setPlayerSocietyPeriodBoss($playerId, $period, $playerSocietyPeriodBoss, self::BOSS_PERIOD_EXPIRE_SECONDS);

            //公会内部单日玩家榜单
            $societyTimeScore = tt_rank_decimal($nowTime);
            $playerSocietyDayoldScore = Redis("SocietyBoss")->getPlayerSocietyBossDayScore($playerId, $today, $bossInfo['hour']);
            $playerSocietyDayNewScore = $playerSocietyDayoldScore + $fightScore + $societyTimeScore;
            Redis("SocietyBoss")->setPlayerSocietyBossDayScore($playerId, $today, $bossInfo['hour'], $playerSocietyDayNewScore, self::BOSS_DAY_EXPIRE_SECONDS);

            //公会单周人气值
            $societyPeriodInfo = Redis("SocietyBoss")->getSocietyBossPeriodInfo($bossInfo['hour'], $period);
            if(empty($societyPeriodInfo)){
                $societyPeriodInfo = array(
                    'score'=>0,
                );
            }
            $societyPeriodInfo['score'] += $fightScore;
            $societyPeriodInfo['last_kill_time'] = $nowTime;
            Redis("SocietyBoss")->setSocietyBossPeriodInfo($bossInfo['hour'], $period, $societyPeriodInfo,self::BOSS_PERIOD_EXPIRE_SECONDS);
            //公会单周积分排行榜
            $societyPeriodoldScore = Redis("SocietyBoss")->getSocietyBossPeriodScore($playerInfo['server_id'], $period, $bossInfo['hour']);
            $societyPeriodNewScore = $societyPeriodoldScore + $fightScore + $societyTimeScore;
            Redis("SocietyBoss")->setSocietyBossPeriodScore($playerInfo['server_id'], $period, $bossInfo['hour'], $societyPeriodNewScore, self::BOSS_PERIOD_EXPIRE_SECONDS);
            //更新积分奖励红点
            M('User_Flag')->triggerFlag($playerId, 'society');
        }

        //更新Boss被击杀信息
        $bossUpdateData = array(
            'id' =>$gameBossId,
            'score' =>$bossInfo['score'] + $fightScore,
            'total_kill_times'=>$bossInfo['total_kill_times'] + 1,
            'kill_player_num' =>$newKillPlayerNum,
        );

        //更新玩家击杀信息
        $playerKillUpdateData = array(
            'state'=>1,
            'score'=>$playerKillBoss['score'] + $fightScore,
            'kill_times'=>$playerKillBoss['kill_times'] + 1,
            'last_kill_time'=>$nowTime,
        );

        //结果推送信息
        $lineUpSaveInfo = array(
            'report_id'=>$reportId,
            'fight_score'=>$fightScore,
            'max_score'=>$staticBoss['max_score'],
            'curr_score'=>$bossInfo['score'] + $fightScore,
            'is_kill_boss'=>0,
            'host_score'=>$hostScore,
            'guest_score'=>$guestScore,
            'last_kill_time'=>$nowTime,
            'cool_seconds'=>$params['cooling_seconds'],
            'fight_player_user_code'=>$fightPlayer['user_code'],
        );

        //击杀成功
        if($bossInfo['score'] + $fightScore >= $staticBoss['max_score']){
            $bossUpdateData['state'] = self::BOSS_STATE_DEAD;
            $bossUpdateData['end_time'] = $nowTime;
            $bossUpdateData['killer_player_id'] = $playerId;
            $bossUpdateData['kill_time'] = $nowTime;
            //玩家成功击杀BOSS
            $playerKillUpdateData['is_kill_boss'] = 1;
            //结算世界BOSS
            if($bossInfo['type'] == self::BOSS_TYPE_WORLD){
                $this->redis->triggerFinishFightBoss($gameBossId);
            }
            //删除缓存
            unset($this->tmpBossList[$bossInfo['boss_id']]);
            $lineUpSaveInfo['is_kill_boss'] = 1;
            //活动boss击杀,刷新boss
            if($bossInfo['type'] == self::BOSS_TYPE_ACTIVITY){
                //击杀boss奖励
                $killReward = Static_Data::getRewardDetailInfo($staticBoss['kill_reward']);
                tt_reward_to_exchange($killReward['awards'], $playerExchange);
                $activityInfo = Static_Data::getActivityInfo($bossInfo['day']);
                $args = json_decode($activityInfo['arg'], true);
                if(!empty($args['template'])){
                    $staticBossList = Static_Data::getActivityBossList($args['template']);
                    //全部打死结算活动boss
                    if($bossInfo['hour'] >= count($staticBossList)){
                        $this->redis->triggerFinishActivityBoss($bossInfo['day'], $bossInfo['server_id']);
                    }else{
                        //刷新下一个活动boss
                        $this->redis->triggerFreshActivityBoss($gameBossId);
                    }
                }
            }else if($bossInfo['type'] == self::BOSS_TYPE_SOCIETY){
                //公会boss被击杀 刷新下一个BOSS
                //$this->redis->triggerFreshSocietyBoss($bossInfo['server_id'], $bossInfo['hour']);
            }
        }

        //Boss血量发生变化
        $killedScore = intval($bossInfo['score'] + $fightScore);
        $leftScore = intval($staticBoss['max_score'] - $killedScore);
        if($leftScore < 0){
            $leftScore = intval(0);
        }

        //是否需要推送消息
        $pushFlag = false;
        if( $leftScore <= 0){
            $pushFlag = true;
        }else{
            //上一次推送消息时间
            $lastPushTime = isset($bossInfo['last_push_time'])?$bossInfo['last_push_time']:0;
            $leftPercent = intval(($leftScore / $staticBoss['max_score']) * 100);
            if($leftPercent > 70){
                $spcaSeconds = 5;
            }else if($leftPercent > 30){
                $spcaSeconds = 3;
            }else if($leftPercent > 10){
                $spcaSeconds = 2;
            }else{
                $spcaSeconds =1;
            }
            if($nowTime - $lastPushTime >= $spcaSeconds){
                $pushFlag = true;
            }
        }

        //到达推送间隔时间 || boss被击杀
        if($pushFlag){
            //boss血量--广播通知
            M('User_Socket')->addNotify(1, Constant_Param::SOCKET_PLAYER_DATA, ['boss_score' => [
                //boss_id
                'boss_id'=>intval($gameBossId),
                //已击杀血量
                'kill_score'=>$killedScore,
                //剩余血量
                'left_score'=>$leftScore,
                'boss_type' =>$bossInfo['type'],
            ]]);

            //更新上一次推送消息时间
            $bossUpdateData['last_push_time'] = $nowTime;
        }
        $this->redis->setBossInfo($gameBossId, $bossUpdateData , $periodExpireSeconds);
        //日志
        $traceType = Model_Common_Tracer::KILL_WORLD_BOSS;
        if($bossInfo['type'] == self::BOSS_TYPE_ACTIVITY){
            $traceType = Model_Common_Tracer::KILL_ACTIVITY_BOSS;
        }else if($bossInfo['type'] == self::BOSS_TYPE_SOCIETY){
            $traceType = Model_Common_Tracer::KILL_SOCIETY_BOSS;
        }
        M('Common_Tracer')->trace($traceType , $playerId, $fightScore, $gameBossId , array($params['cost_num'] , $playerKillBoss['is_auto'], $lineUpSaveInfo['is_kill_boss'], $bossInfo['day']));
        //自动打Boss
        if($playerKillBoss['is_auto']){
            //冷却截至时间
            $autoBossId = $gameBossId;
            if($bossInfo['type'] == self::BOSS_TYPE_ACTIVITY){
                $autoBossId = tt_create_rkey(array($playerInfo['server_id'], $bossInfo['day']));
            }
            $autoScore = $this->redis->getPlayerAutoScore($playerInfo['server_id'], $playerId,  $autoBossId);
            if($autoScore){
                $this->redis->addAutoKillerList($playerInfo['server_id'], $playerId, $nowTime + $params['cooling_seconds'], $autoBossId, $dayExpireSeconds);
            }
        }else{
            //手动击杀Boss
            //新的击杀结果待查看
            $playerKillUpdateData['check_time'] = 0;
        }
        $this->redis->setPlayerKillBossInfo($playerId, $gameBossId, $playerKillUpdateData, $dayExpireSeconds);

        //活动boss立即发奖 || 公会boss立即发奖
        if($bossInfo['type'] == self::BOSS_TYPE_ACTIVITY || $bossInfo['type'] == self::BOSS_TYPE_SOCIETY){
            try {
                $lineUpSaveInfo['exchange'] = M('User_Player')->exchange($playerExchange, 1);
            }catch (Exception $e) {
            }
        }

        //推送本次击杀结果
        $this->notifyFightResult($bossInfo['type'], $gameBossId, $playerId, $playerKillBoss['is_auto'], $lineUpSaveInfo);

        //世界BOSS
        if($bossInfo['type'] == self::BOSS_TYPE_WORLD){
            $batchNo = $period;
            //时间戳排序
            $timeScore = tt_rank_decimal($nowTime);
            $totalFightScore = $this->redis->getBossFightScore($playerInfo['server_id'], $batchNo, $playerId);
            //玩家伤害值
            $addFightScore = $totalFightScore + $fightScore + $timeScore;
            //添加玩家世界boss伤害榜单排行
            $this->redis->addBossFightScore($playerInfo['server_id'], $batchNo, $playerId, $addFightScore, self::BOSS_RANK_EXPIRE_TIME);

            //活动||活跃任务世界boss挑战次数统计
            M('Common_Tracer')->activity([
                Constant_Param::ACTIVITY_FIGHT_BOSS_TIMES => 1,
                Constant_Param::ACTIVITY_FIGHT_BOSS_REFER => 1,
                Constant_Param::ACTIVITY_FIGHT_BOSS_SCORE => $fightScore,
            ], $playerId, $nowTime, [
                Constant_Param::ACTIVITY_FIGHT_BOSS_REFER => $bossInfo['boss_id'],
            ], tt_monday_date_format());


            //记录成就点数(挑战世界bossX次)

            M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_BOSS_NUM, 0, 0, array('num' => 1));
            //记录成就点数(获得世界boss人气值X)
            M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_BOSS_POPULARITY, 0, 0, array('num' => $fightScore));

        }else if($bossInfo['type'] == self::BOSS_TYPE_SOCIETY){
            //挑战公会BOSS次数
            M('Common_Tracer')->activity([
                Constant_Param::ACTIVITY_CHALLENGE_SOCIETY_BOSS => 1,
            ], $playerId, tt_time(), array(), tt_monday_date_format());
        }
        Redis()->commitMulti();
        return array($bossUpdateData , $playerKillUpdateData, $lineUpSaveInfo);
    }


    /**
     *Boss赛 推送单个玩家 击杀boss结果
     * @param $cpCardBossId
     * @param $playerId
     * @param int $isAuto
     * @return mixed
     */
    public function notifyFightResult($bossType, $gameBossId , $playerId , $isAuto, $data = array()){
        $data['boss_id'] = intval($gameBossId);
        $data['is_auto'] = intval($isAuto);
        $data['boss_type'] = intval($bossType);
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['boss_result' => $data], [$playerId]);
    }

    /**
     * 结算boss
     */
    public function cronFinishWorldBoss(){
        //今日boss已生成
        $today = date("Ymd");
        $dateH = date("G");

        $openServerList = Static_Data::getOpenServerList();
        if(empty($openServerList)){
            return false;
        }
        foreach ($openServerList as $openServer){
            $bossList = $this->redis->getDayBossList($openServer['id'], $today);
            if(!empty($bossList)){
                foreach ($bossList as $hour =>$gameBossId){
                    if($dateH > $hour){
                        $bossInfo = $this->redis->getBossInfo($gameBossId, array('finish_time', 'type'));
                        if(empty($bossInfo['finish_time']) && $bossInfo['type'] == self::BOSS_TYPE_WORLD){
                            $this->redis->triggerFinishFightBoss($gameBossId);
                            Redis()->commitMulti();
                        }
                    }
                }
            }
        }
        return true;
    }

    /**
     * 结算Boss发奖(只能是世界BOSS)
     * @param $gameBossId
     * @return bool
     * @throws Exception
     */
    public function queueFinishBoss($gameBossId){
        $bossInfo = $this->redis->getBossInfo($gameBossId);
        if(empty($bossInfo['boss_id']) || $bossInfo['type'] != self::BOSS_TYPE_WORLD){
            return false;
        }
        if(!empty($bossInfo['finish_time'])){
            return false;
        }
        $nowTime = tt_time();
        $staticCurrBoss = Static_Data::getBossInfo($bossInfo['boss_id']);
        if($staticCurrBoss['type'] != self::BOSS_TYPE_WORLD){
            return false;
        }
        $currStartKill = strtotime($bossInfo['day']) + $bossInfo['hour'] * 3600;
        $currEndKill = $currStartKill + $staticCurrBoss['duration'];
        //boss击杀中
        if($bossInfo['state'] == self::BOSS_STATE_ALIVE && $nowTime < $currEndKill){
            return false;
        }

        $updateArr = array();
        //回收1小时内没有打死的boss
        if($bossInfo['state'] == self::BOSS_STATE_ALIVE){
            $updateArr['state'] = self::BOSS_STATE_RECOVERY;
            if(empty($bossInfo['end_time'])){
                $updateArr['end_time'] = $nowTime;
            }
        }

        //boss奖励
        if(empty($staticCurrBoss['reward']) || empty($staticCurrBoss['rank_1_reward']) || empty($staticCurrBoss['rank_2_reward'])
            || empty($staticCurrBoss['rank_3_reward']) || empty($staticCurrBoss['kill_reward'])){
            return false;
        }
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BOSS_PARAM, true);
        if(empty($paramData['join_message']) || empty($paramData['rank_message']) || empty($paramData['kill_message'])
        || empty($paramData['rank_min_score'])){
            return false;
        }
        //排名最低积分
        $minScore = $paramData['rank_min_score'];
        //结算锁
        $lockKey = tt_create_rkey(array('WORLD_BOSS_FINISH_LOCK', $gameBossId));
        $lockResult = $this->addLock($lockKey, 86400, false);
        if(!$lockResult){
            return false;
        }
        $rankList = array();
        //参与奖励邮件
        $joinMessage = Static_Data::getMessageById($paramData['join_message']);
        $playerkillList = $this->redis->getKillPlayerList($gameBossId);
        //参与击杀人数
        $killPlayerNum = $this->redis->getKillPlayerNum($gameBossId);
        if($playerkillList){
            $rank = 0;
            foreach($playerkillList as $playerId ){
                Redis()->clear();
                $rank ++;
                $playerScore = $this->redis->getPlayerKillBossInfo($playerId, $gameBossId, array('score', 'kill_times'));
                $killerPlayerScore = $playerScore['score'];
                //参与次数奖励
                if(!empty($playerScore['kill_times']) && !empty($joinMessage)){
                    $joinRewardId = $staticCurrBoss['reward'];
                    M('User_Message')->setPlayerId($playerId)->createPlayerMessage($joinMessage, array(), $joinRewardId, $playerScore['kill_times']);
                }
                //BOSS挑战击杀前三名奖励 && 需要满足最低积分
                if($rank <= 3 && $killerPlayerScore >= $minScore){
                    $rankList[$playerId] = $killerPlayerScore;
                    $rankRewardId = $staticCurrBoss['rank_'.$rank.'_reward'];
                    $rankMessage = Static_Data::getMessageById($paramData['rank_message']);
                    if(!empty($rankMessage)){
                        M('User_Message')->setPlayerId($playerId)->createPlayerMessage($rankMessage, array($rank), $rankRewardId, 1);
                    }

                    //排名额外奖励（只看本排名的额外奖励， 第一名只看第一名，不会获得第二名的额外奖励）
                    if(!empty($staticCurrBoss['rank_'.$rank.'_extra_reward']) && !empty($paramData['extra_rank_message'])){
                        list($extraMinScore, $rankExtraReward) = explode('|', $staticCurrBoss['rank_'.$rank.'_extra_reward']);
                        //满足最低积分才发奖
                        $extraRankMessage = Static_Data::getMessageById($paramData['extra_rank_message']);
                        if($killerPlayerScore >= $extraMinScore && $rankExtraReward && !empty($extraRankMessage)){
                            M('User_Message')->setPlayerId($playerId)->createPlayerMessage($extraRankMessage, array($rank), $rankExtraReward, 1);
                        }
                    }
                }
                //BOSS挑战击杀Boss 次数
                if($bossInfo['state']==self::BOSS_STATE_DEAD && $bossInfo['killer_player_id'] && $bossInfo['killer_player_id'] == $playerId){
                    //击杀boss奖励
                    $killRewardId = $staticCurrBoss['kill_reward'];
                    $killMessage = Static_Data::getMessageById($paramData['kill_message']);
                    if(!empty($killMessage)){
                        M('User_Message')->setPlayerId($playerId)->createPlayerMessage($killMessage, array(), $killRewardId, 1);
                    }
                }
                Redis()->commitMulti();
            }
        }
        //更新结算时间
        $updateArr['rank_list'] = json_encode($rankList);
        $updateArr['kill_player_num'] = $killPlayerNum;
        $updateArr['finish_time'] = $nowTime;

        $this->redis->setBossInfo($gameBossId , $updateArr , self::BOSS_PERIOD_EXPIRE_SECONDS);
        Redis()->commitMulti();
        return true;
    }

    /**
     * 获取boss 战斗阵容
     * @param $staticBossId
     * @return mixed
     */
    public function getBossFightTeam($staticBoss){
        $nowTime = tt_time();
        $staticBossId = $staticBoss['id'];
        if(isset($this->tmpBossList[$staticBossId])) {
            if($this->tmpBossList[$staticBossId]['expire_time'] <= $nowTime) {
                $this->tmpBossList[$staticBossId] = array();
            }
        }
        if (empty($this->tmpBossList[$staticBossId])) {
            $this->tmpBossList[$staticBossId] = M('User_Fight')->showNpcInfo($staticBoss['npc_id'], $staticBoss['team_id'], array('float_attr_num' => $staticBoss['npc_float_attr_num']));
            $this->tmpBossList[$staticBossId]['expire_time'] = $nowTime + 700;
        }
        return $this->tmpBossList[$staticBossId];
    }

    /**
     * 自动击杀boss
     */
    public function cronAutoKillWorldBoss(){
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BOSS_PARAM, true);
        if(!$paramData){
            return false;
        }
        $nowTime = tt_time();
        $dateH = date("G");
        $today = date("Ymd");
        $hours = $paramData['hours'];
        sort($hours);
        $startH = $hours[0];
        $endH = $hours[count($hours) - 1];
        if($dateH < $startH  || $dateH > $endH){
            return false;
        }
        if(!in_array($dateH, $hours)){
            return false;
        }

        $openServerList = Static_Data::getOpenServerList();
        if(empty($openServerList)){
            return false;
        }
        $autoMinVip = M('User_VipPrivilege')->startLevel(Model_User_VipPrivilege::VIP_TYPE_AUTO_KILL_BOSS);
        foreach ($openServerList as $openServer){
            Redis()->clear();
            $serverId = $openServer['id'];
            $dayBossList = $this->redis->getDayBossList($serverId, $today);
            if(empty($dayBossList[$dateH])){
                continue;
            }
            //系统当前Boss
            $currBossInfo = $this->redis->getBossInfo($dayBossList[$dateH]);
            if(empty($currBossInfo)){
                continue;
            }
            //Boss 已死
            if($currBossInfo['state'] != self::BOSS_STATE_ALIVE){
                continue;
            }
            $staticBoss = Static_Data::getBossInfo($currBossInfo['boss_id']);
            if(empty($staticBoss)){
                continue;
            }
            //系统自动挑战加锁
            $lockKey = tt_create_rkey(array('SYSTEM_CRON_AUTO_KILL_BOSS_LOCK', $serverId));
            $lockRes = $this->addLock($lockKey,  30, false);
            if(!$lockRes){
                continue;
            }

            //获取自动打boss的玩家列表
            $playerList = $this->redis->getAutoKillerListByScore($serverId, $currBossInfo['id'],  1 , $nowTime, false);
            $allList = $this->redis->getAutoKillerList($serverId, 0);
            if(empty($playerList) || count($playerList) < count($allList)){
                //总列表
                $fromDb = 0;
                if(!$allList){
                    $allList = Dao('Game_Player')->querySql('SELECT  p.id   FROM  player p JOIN player_extra e ON p.id = e.id and  p.vip >= ? and e.auto_kill_boss =? and  p.expire_time > ? and p.server_id =? '  , array($autoMinVip , 1, $nowTime, $serverId));
                    if(empty($allList)){
                        continue;
                    }
                    $fromDb = 1;
                }
                foreach ($allList as $row){
                    $playerId = $row;
                    if($fromDb){
                        $playerId = $row['id'];
                    }
                    $playerList[] = $playerId;
                    $this->redis->addAutoKillerList($serverId, $playerId, 100, $currBossInfo['id'], self::BOSS_DAY_EXPIRE_SECONDS);
                    $this->redis->addAutoKillerList($serverId, $playerId, 100, 0, self::BOSS_DAY_EXPIRE_SECONDS);
                }
            }

            if(!$playerList){
                continue;
            }
            Redis()->commitMulti();

            //未到击杀开始时间
            $killStartTime = strtotime($currBossInfo['day']) + $currBossInfo['hour'] * 3600 ;
            $killEndTime = $killStartTime + $staticBoss['duration'];
            //击杀未开始
            if($nowTime < $killStartTime || $nowTime > $killEndTime){
                continue;
            }
            $period = tt_monday_date_format();
            //去重
            $playerList = array_unique($playerList);
            //Boss 主场(依赖php缓存)
            $showHost = $this->getBossFightTeam($staticBoss);
            $dayFreeTimes = $paramData['day_free'];
            $costType = $paramData['cost_type'];
            $costNum = $paramData['cost_num'];
            $coolingSeconds = $paramData['cd_seconds'];
            $resourceField = Constant_HashMap::$resourceDes[$costType];

            $today = date("Ymd");
            $todayTime = strtotime($today);
            //挑战Boss
            foreach ($playerList as $playerId){
                Redis()->clear();
                //单个玩家自动挑战加锁
                $playerLockRes = $this->addLock('PLAYER_AUTO_KILL_BOSS_LOCK:'.$playerId);
                if(!$playerLockRes){
                    continue;
                }
                if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_BOSS, $playerId)) {
                    continue;
                }
                $lineupId = M('User_Lineup')->getLineupIdByType($playerId, Model_User_Lineup::LINEUP_TYPE_BOSS);
                if(empty($lineupId)){
                    continue;
                }
                $playerInfo = Redis("Player")->getPlayerById($playerId, array('expire_time', 'vip'));
                //玩家已过期,删除
                if($playerInfo['expire_time'] < $nowTime){
                    $this->redis->remPlayerAutoList($serverId, $playerId, 0);
                    $this->redis->remPlayerAutoList($serverId, $playerId, $currBossInfo['id']);
                    Redis()->commitMulti();
                    continue;
                }

                $playerKillBoss = $this->redis->getPlayerKillBossInfo($playerId, $currBossInfo['id']);
                //上一次击杀还在排队
                if(isset($playerKillBoss['state']) && $playerKillBoss['state'] == 0){
                    continue;
                }
                //判断是否正在冷却中
                if(isset($playerKillBoss['last_kill_time']) && $playerKillBoss['last_kill_time'] > ($nowTime - $coolingSeconds)){
                    continue;
                }
                $playerCostNum = $costNum;
                //今日免费次数
                $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($playerId, array('boss_challenge_time', 'boss_challenge_left'));
                //今天没有领取，免费次数 = 0
                if(empty($playerExtra['boss_challenge_time']) || $playerExtra['boss_challenge_time'] < $todayTime){
                    $playerExtra['boss_challenge_left'] = 0;
                }
                //不帮玩家领取每日免费次数

                M('User_Player')->setPlayerId($playerId);
                //免费
                if($playerExtra['boss_challenge_left'] > 0){
                    $playerCostNum = 0;
                    //免费次数--
                    Redis('PlayerExtra')->savePlayerExtra($playerId, array('boss_challenge_left'=>$playerExtra['boss_challenge_left'] -1), $playerInfo['expire_time']);
                }else{
                    //付费
                    $playerResource = Redis('Resource')->getById($playerId, array('boss_ticket'));
                    //boss挑战券不足
                    if(empty($playerResource[$resourceField]) || $playerResource[$resourceField] < $playerCostNum){
                        $this->redis->addAutoKillerList($serverId, $playerId, 1, $currBossInfo['id'], self::BOSS_DAY_EXPIRE_SECONDS);
                        continue;
                    }
                    try {
                        $exchange = array();
                        tt_cost_to_exchange(array(array($costType , 0 , $playerCostNum)), $exchange);
                        M('User_Player')->exchange($exchange, 1);
                    }catch (Exception $e) {
                        continue;
                    }
                }
                try {
                    $this->pushKillBossInfo($serverId, $period, $lineupId, $playerKillBoss, $currBossInfo, $staticBoss, $showHost, $paramData, $playerCostNum, 1, $playerId);
                    Redis()->commitMulti();
                } catch (Exception $e) {
                    continue;
                }
            }
            Redis()->delLock($lockKey);
            Redis()->commitMulti();
        }
        return true;
    }

    /**
     * 获取当前boss
     * @param array $paramData
     * @return array
     * @throws Exception
     */
    public function getCurrentBossInfo($paramData = array()){
        $currBoss = array();
        if(empty($paramData)){
            $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BOSS_PARAM, true);
        }
        $today = date("Ymd");
        $dateH = date("G");
        $hours = $paramData['hours'];
        if(!in_array($dateH, $hours)){
            return $currBoss;
        }
        $dayBossList = $this->redis->getDayBossList($this->serverId, $today);
        if(empty($dayBossList[$dateH])){
            return $currBoss;
        }
        //系统当前Boss
        $currBoss = $this->redis->getBossInfo($dayBossList[$dateH]);
        return $currBoss;
    }

    /**
     * vip特权开关
     * 添加自动击杀Boss列表
     * @param $value
     * @return bool
     * @throws Exception
     */
    public function addAutoList($value){
        $gameBossId = 0;
        $cpCardBoss = $this->getCurrentBossInfo();
        if($cpCardBoss){
            $nowTime = tt_time();
            $killStartTime = strtotime($cpCardBoss['day']) + $cpCardBoss['hour'] * 3600;
            //正在击杀中
            if($nowTime >= $killStartTime - 60 && $cpCardBoss['state'] == self::BOSS_STATE_ALIVE){
                $gameBossId = $cpCardBoss['id'];
            }
        }
        if($gameBossId){
            $addScore  = 100;
            $addScore = $value ? $addScore:0;
            $autoList = $this->redis->getAutoKillerList($this->serverId, $gameBossId);
            //确认自动列表已生成
            if(count($autoList) > 0){
                if($value){
                    $this->redis->addAutoKillerList($this->serverId, $this->uid, $addScore, $gameBossId, self::BOSS_DAY_EXPIRE_SECONDS);
                }else{
                    $this->redis->remPlayerAutoList($this->serverId, $this->uid, $gameBossId);
                }
            }
        }
        if($value){
            $this->redis->addAutoKillerList($this->serverId, $this->uid, 100, 0, self::BOSS_DAY_EXPIRE_SECONDS);
        }else{
            $this->redis->remPlayerAutoList($this->serverId, $this->uid, 0);
        }
        $result = array(
            'value'=>$value,
        );
        return $result;
    }

    /**
     * TODO::解除自动挑战
     */
    public function cancelAutoKillBoss(){
        $this->addLock();
        $nowTime = tt_time();
        //当前Boss信息
        $currBoss = $this->getCurrentBossInfo();
        //等待BOSS刷新
        if(empty($currBoss['id'])){
            E(Constant_Status::CP_CARD_PEV_BOSS_WAIT_FREAH);
        }
        if($currBoss['state'] != self::BOSS_STATE_ALIVE){
            E(Constant_Status::CP_CARD_PEV_BOSS_DEAD);
        }
        //Boss开始击杀时间
        $killStartTime = strtotime($currBoss['day']) + $currBoss['hour'] * 3600;
        if($nowTime < $killStartTime){
            E(Constant_Status::CP_CARD_PEV_BOSS_NOT_SHOW_HOUR);
        }
        //自动挑战Boss中,无需切换
        $autoScore = $this->redis->getPlayerAutoScore($this->serverId, $this->uid,  $currBoss['id']);
        if($autoScore !== false){
            E(Constant_Status::CP_CARD_PEV_BOSS_NOT_AUTO_LIST);
        }
        $this->redis->addAutoKillerList($this->serverId, $this->uid, 0, $currBoss['id'], self::BOSS_DAY_EXPIRE_SECONDS);
        $result = array(
            'boss_id'=>$currBoss['id'],
        );
        return $result;
    }


    /**
     * 单周积分奖励列表
     * @return array
     * @throws Exception
     */
    public function scoreRewardList($flag = 0){
        $list = array();
        $period = tt_monday_date_format();
        $rewardList = Static_Data::getPointsRewardList(Constant_Param::BOSS_PERIOD_POINTS_TYPE, $period);
        if(empty($rewardList)){
            if($flag){
                return 0;
            }
            E(Constant_Status::CONFIG_ERROR);
        }
        $playerPeriod = $this->redis->getPlayerPeriodBoss($this->uid, $period);
        //已领奖状态
        $score = !empty($playerPeriod['score'])?$playerPeriod['score']:0;
        $rewardIds = !empty($playerPeriod['score_reward'])?json_decode($playerPeriod['score_reward'], true):array();
        foreach ($rewardList as $pointsId) {
            $pointsInfo = Static_Data::getPointsRewardInfo($pointsId);
            $rewardDetail = Static_Data::getRewardDetailInfo($pointsInfo['reward_detail_id']);
            //领取状态 0未达成 1可领取 2已领取
            $state = 0;
            //未完成未领奖
            $rewardState = 1;
            if(!empty($rewardIds[$pointsId])) {
                $state = 2;
                //已完成已领奖
                $rewardState = 0;
            } else {
                if($score >= $pointsInfo['num']) {
                    $state = 1;
                    //已完成未领奖
                    $rewardState = 2;
                    if($flag){
                        return 1;
                    }
                }
            }

            $list[] = array(
                'id' => $pointsId,
                'score' => $pointsInfo['num'],
                'reward_list' => tt_get_view_rewards($rewardDetail['awards']),
                'state' => $state,
                //倒序
                'sort'=>intval($rewardState . sprintf("%06d", 999999 - $pointsInfo['num']))
            );
        }
        if($flag){
            return 0;
        }
        if($list){
            $list = tt_array_sort($list , 'sort' ,'SORT_DESC');
        }
        $result = array(
            'score' => $score,
            'list' => $list,
        );
        return $result;
    }

    /**
     * 领取积分奖励
     * @param $pointsId
     * @return array
     * @throws Exception
     */
    public function receiveScoreReward($pointsId){
        $this->addLock();
        $period = tt_monday_date_format();
        $playerPeriod = $this->redis->getPlayerPeriodBoss($this->uid, $period);
        if(empty($playerPeriod['score'])){
            E(Constant_Status::PEV_MATCH_POINTS_SHORT);
        }
        //领奖状态
        $rewardIds = !empty($playerPeriod['score_reward'])?json_decode($playerPeriod['score_reward'], true):array();
        //奖励已领取
        if(!empty($rewardIds[$pointsId])){
            E(Constant_Status::PEV_MATCH_POINTS_REWARDED);
        }
        $pointsInfo = Static_Data::getPointsRewardInfo($pointsId);
        if(empty($pointsInfo['num'])){
            E(Constant_Status::PARAM_ERROR);
        }
        //积分不足
        if($playerPeriod['score'] < $pointsInfo['num']){
            E(Constant_Status::PEV_MATCH_POINTS_SHORT);
        }
        $exchange = array();
        $staticRewardDetail = Static_Data::getRewardDetailInfo($pointsInfo['reward_detail_id']);
        tt_reward_to_exchange($staticRewardDetail['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        $rewardIds[$pointsId] = $playerPeriod['score'];
        $this->redis->setPlayerPeriodBoss($this->uid, $period, array('score_reward'=>json_encode($rewardIds)), self::BOSS_PERIOD_EXPIRE_SECONDS);
        //更新积分奖励红点
        M('User_Flag')->triggerFlag($this->uid, 'boss');
        $result = array(
            'exchange' => $exchangeResult,
        );
        return $result;
    }

    /**
     * 解除冷却
     */
    public function dissolutionCooling(){
        $this->addLock();
        $nowTime = tt_time();
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BOSS_PARAM, true);
        if(empty($paramData['cd_type'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $coolingSeconds = $paramData['cd_seconds'];
        $coolingType = $paramData['cd_type'];

        //当前Boss信息
        $cpCardBoss = $this->getCurrentBossInfo();
        //等待BOSS刷新
        if(!$cpCardBoss){
            E(Constant_Status::CP_CARD_PEV_BOSS_WAIT_FREAH);
        }
        if($cpCardBoss['state'] != self::BOSS_STATE_ALIVE){
            E(Constant_Status::CP_CARD_PEV_BOSS_DEAD);
        }
        $staticBoss = Static_Data::getBossInfo($cpCardBoss['boss_id']);
        //Boss开始击杀时间
        $killStartTime = strtotime($cpCardBoss['day']) + $cpCardBoss['hour'] * 3600;
        $killEndTime = $killStartTime + $staticBoss['duration'];
        if($nowTime < $killStartTime || $nowTime > $killEndTime){
            E(Constant_Status::CP_CARD_PEV_BOSS_NOT_SHOW_HOUR);
        }
        //自动挑战Boss中,无法手动冷却
        $autoScore = $this->redis->getPlayerAutoScore($this->serverId, $this->uid, $cpCardBoss['id']);
        if($autoScore !== false){
            E(Constant_Status::CP_CARD_PEV_BOSS_AUTO_NOT_COOL);
        }

        $playerKillBoss = $this->redis->getPlayerKillBossInfo($this->uid,  $cpCardBoss['id']);
        if(empty($playerKillBoss['last_kill_time']) || $playerKillBoss['last_kill_time'] <= 0){
            E(Constant_Status::CP_CARD_PEV_BOSS_FREE);
        }
        //上一次击杀还在排队
        if(isset($playerKillBoss['state']) && $playerKillBoss['state'] == 0){
            E(Constant_Status::CP_CARD_PEV_BOSS_WAIT_ONLINE);
        }
        //判断是否正在冷却中
        if($playerKillBoss['last_kill_time'] < ($nowTime - $coolingSeconds)){
            E(Constant_Status::CP_CARD_PEV_BOSS_FREE);
        }
        $leftSeconds = $playerKillBoss['last_kill_time'] + $coolingSeconds - $nowTime;
        if($leftSeconds <= 0){
            E(Constant_Status::CP_CARD_PEV_BOSS_FREE);
        }
        $tenSecNum = ceil($leftSeconds / $paramData['cd_diff']) * $paramData['cd_basic'];
        //超过最大次数按最大次数计算冷却金额
        $coolTimes = $playerKillBoss['cooling_times'];
        if($coolTimes > $paramData['cd_max']){
            $coolTimes = $paramData['cd_max'];
        }
        $costNum = $tenSecNum + $paramData['cd_raise'] * $coolTimes;

        //冷却次数 && 冷却金额
        $exchangeResult = array();
        if($costNum > 0){
            $exchange = array();
            tt_cost_to_exchange(array(array($coolingType, 0, $costNum)), $exchange);
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        //更新冷却时间和冷却次数
        $updateArr = array(
            'last_kill_time'=>-$playerKillBoss['last_kill_time'],
            'cooling_times'=>$playerKillBoss['cooling_times'] + 1,
        );
        $this->redis->setPlayerKillBossInfo($this->uid, $cpCardBoss['id'], $updateArr, self::BOSS_DAY_EXPIRE_SECONDS);
        $result = array(
            'exchange'=>$exchangeResult,
            'cost'=>$costNum,
        );
        return $result;
    }


    /**
     * boss击杀排行榜
     */
    public function killBosRank($gameBossId){
        $list = array();
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BOSS_PARAM, true);
        $minScore = $paramData['rank_min_score'];
        $rankNum = $paramData['rank_num'];
        $killPlayer = array();
        $cpcardBoss = $this->redis->getBossInfo($gameBossId);
        if(!$cpcardBoss){
            E(Constant_Status::PARAM_ERROR);
        }
        //击杀单个BOSS玩家积分
        if($cpcardBoss['state'] == self::BOSS_STATE_DEAD && $cpcardBoss['killer_player_id']){
            //玩家信息
            $killPlayer = M('User_Fight')->showPlayerInfo($cpcardBoss['killer_player_id'], Model_User_Lineup::LINEUP_TYPE_BOSS);
            $killBossInfo = $this->redis->getPlayerKillBossInfo($cpcardBoss['killer_player_id'], $gameBossId, array('score'));
            $killPlayer['kill_score'] = $killBossInfo['score'];
            $playerInfo['is_self'] = $cpcardBoss['killer_player_id'] == $this->uid?1:0;
        }
        $playerRank = 0;
        //击杀排行榜
        //近50名
        $killList = $this->redis->getKillPlayerList($gameBossId);
        if($killList){
            $rank = 0;
            foreach($killList as $playerId){
                $rank ++;
                $playerKillBoss = $this->redis->getPlayerKillBossInfo($playerId, $gameBossId, array('score'));
                if(empty($playerKillBoss['score']) || $playerKillBoss['score'] < $minScore){
                    break;
                }
                $playerInfo = M('User_Fight')->showPlayerInfo($playerId, Model_User_Lineup::LINEUP_TYPE_BOSS);
                $playerInfo['rank'] = $rank;
                $playerInfo['is_self'] = 0;
                $playerInfo['kill_score']=$playerKillBoss['score'];
                if($playerId == $this->uid){
                    $playerRank = $rank;
                    $playerInfo['is_self'] = 1;
                }
                $list [] = $playerInfo;
                if(count($list) >= $rankNum){
                    break;
                }
            }
        }
        $myKillBoss = $this->redis->getPlayerKillBossInfo($this->uid, $gameBossId, array('score'));
        $result = array(
            'boss_day' =>$cpcardBoss['day'],
            'boss_hour'=>$cpcardBoss['hour'],
            'boss_state'=> $cpcardBoss['state'],
            'min_score'=>$minScore,
            'kill_player_info'=>$killPlayer,
            'rank_list'=>$list,
            'rank_num'=>$rankNum,
            'player_rank'=>array(
                'score'=>!empty($myKillBoss['score'])?$myKillBoss['score']:0,
                'rank'=>$playerRank,
                'player_info'=> M('User_Fight')->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_BOSS),
            ),
        );
        return $result;
    }


    /**
     * 单日BOSS集合
     * 已经开始打的才展示
     */
    public function getDaybossList($day = 0){
        $nowTime = tt_time();
        $list = array();
        if(empty($day)){
            $day = date("Ymd");
        }
        $dateH = date("G");
        //今天击杀过的Boss集合
        $bossList = $this->redis->getDayBossList($this->serverId, $day);
        if($bossList){
            $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BOSS_PARAM, true);
            $killLevelSeconds = $paramData['upgrade_seconds'];

            foreach($bossList as $hour => $cpCardBossId){
                $boss = $this->redis->getBossInfo($cpCardBossId);
                if(empty($boss)){
                    continue;
                }
                $staticBoss = Static_Data::getBossInfo($boss['boss_id']);
                $killStartTime = strtotime($boss['day']) + 3600 * $boss['hour'];
                $killEndTime = $killStartTime + $staticBoss['duration'];
                if($staticBoss && $boss){
                    $staticBoss['boss_id']=$cpCardBossId;
                    //已回收
                    if($nowTime > $killEndTime && $boss['state'] == self::BOSS_STATE_ALIVE){
                        $boss['state'] = self::BOSS_STATE_RECOVERY;
                    }
                    $upgrade = 0;
                    if($boss['kill_time'] > $killStartTime && $boss['kill_time'] <= $killStartTime + $killLevelSeconds){
                        $hourMaxBossLevel = Static_Data::getBossMaxLevel(self::BOSS_TYPE_WORLD, $boss['hour']);
                        if($boss['level'] < $hourMaxBossLevel){
                            $upgrade = 1;
                        }
                    }
                    $showInfo = array(
                        'hour'=>$boss['hour'],
                        'boss_info'=>array(
                            'boss_id'=>$cpCardBossId,
                            'name'=>$staticBoss['name'],
                            'level'=>$staticBoss['level'],
                            'state'=>$boss['state'],
                            'team_id'=>$staticBoss['team_id'],
                            'icon_id'=>0,
                            'kill_start_time'=>$killStartTime,
                            'upgrade'=>$upgrade,
                        ),
                    );
                    $list[] = $showInfo;
                }
            }
        }
        $result = array(
            'list'=>$list,
            'hour'=>$dateH,
        );
        return $result;
    }

    /**
     * 领取每日免费挑战次数
     * @return array
     * @throws Exception
     */
    public function receiveDayTicket(){
        return false;
        $this->addLock();
        $paramData =  Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BOSS_PARAM, true);
        if(empty($paramData['day_free'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $nowTime = tt_time();
        $today = date("Ymd");
        $todayTime = strtotime($today);
        $dayFreeTimes = $paramData['day_free'];
        //今日免费次数已领取
        $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('boss_challenge_time', 'boss_challenge_left'));
        if(!empty($playerExtra['boss_challenge_time']) && $playerExtra['boss_challenge_time'] >= $todayTime){
            E(Constant_Status::PEV_MATCH_POINTS_REWARDED);
        }
        //免费次数++
        $playerExtra['boss_challenge_time'] = $nowTime;
        $playerExtra['boss_challenge_left'] = $dayFreeTimes;
        Redis('PlayerExtra')->savePlayerExtra($this->uid, $playerExtra, $this->playerExpireTime);
        $result = array(
            'boss_challenge_time'=>$nowTime,
            'boss_challenge_left'=>$dayFreeTimes,
        );
        return $result;
    }

    /**
     * @desc 更新世界boss红点（新Boss抵达）
     * @return array
     * @throws Exception
     */
    public function queueUpdateFlag(){
        $result = 0;
        //boss开启了才有红点
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_BOSS)) {
            return false;
        }
        $hasReward = $this->scoreRewardList(1);
        if($hasReward){
            $result = 2;
        }else{
            $today = date("Ymd");
            $dayBossList = $this->redis->getDayBossList($this->serverId, $today);
            //新Boss抵达
            $dateH = date("G");
            if(!empty($dayBossList[$dateH])){
                $startTime = strtotime($today) + 3600* $dateH;
                $checkTime = Redis("Player")->getPlayerCheckTime($this->uid, 'boss');
                if($startTime > $checkTime){
                    $result = 1;
                }
            }
        }

        //观影
        if(empty($result)){
            $unWatchNum = M('User_Ad')->unWatchNum(Model_User_Ad::AD_TYPE_BOSS, 2);
            if(!empty($unWatchNum) && $result==1){//存在可击杀的boss
                $result = 3;
            }
        }
        $playerFlagInfo = M('User_Flag')->getPlayerFlag($this->uid, ['boss']);
        if(empty($playerFlagInfo['boss'])){
            $playerFlagInfo['boss'] = 0;
        }
        //更新红点
        if($playerFlagInfo['boss'] != $result){
            M('User_Flag')->setPlayerFlag(['boss' => $result]);
            Redis()->commitMulti();
            return array(
                'boss' => $result,
            );
        }else{
            return array();
        }
    }

    /**
     * 生成活动boss
     * @return array|bool
     * @throws Exception
     */
    public function cronCreateActivityBoss(){
        $openServerList = Static_Data::getOpenServerList();
        if(empty($openServerList)){
            return false;
        }
        $result = array();
        $nowTime = tt_time();
        foreach ($openServerList as $openServer){
            $serverId = $openServer['id'];
            $bossActivityList = Static_Data::getTypeActivityList($serverId, Constant_Param::ACTIVITY_TYPE_BOSS);
            if(empty($bossActivityList)){
                continue;
            }
            foreach ($bossActivityList as $activityRow){
                $activityInfo = Static_Data::getActivityInfo($activityRow['id']);
                if(empty($activityInfo['state']) || $nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['end_time']){
                    continue;
                }
                $bossActivity = $this->redis->getActivityBossInfo($activityInfo['id'], $serverId, array('current', 'boss_list'));
                if(!empty($bossActivity['current']) || !empty($bossActivity['boss_list'])){
                    continue;
                }
                $args = json_decode($activityInfo['arg'], true);
                if(empty($args['template'])){
                    continue;
                }
                $staticBossList = Static_Data::getActivityBossList($args['template']);
                if(empty($staticBossList[0]['id'])){
                    continue;
                }
                $currBoss = current($staticBossList);
                $currStaticId = $currBoss['id'];
                $staticBoss = Static_Data::getBossInfo($currStaticId);
                if(empty($staticBoss)){
                    continue;
                }
                $lockKey = tt_create_rkey(array('CRON_CREATE_ACTIVITY_BOSS_LOCK', $activityInfo['id'], $serverId, 1));
                $lockRes = $this->addLock($lockKey ,  86400 * 3, false);
                if(!$lockRes){
                    continue;
                }
                $expireTime = $activityInfo['reward_end_time'] + 86400 * 7;
                $expireSeconds = $expireTime - $nowTime;
                $newBossData = array(
                    'server_id'=>$serverId,
                    'type'=>self::BOSS_TYPE_ACTIVITY,
                    'boss_id'=>$currStaticId,
                    //活动id
                    'day'=>$activityInfo['id'],
                    //活动的第几个boss
                    'hour'=>1,
                    'level'=>$staticBoss['level'],
                    'state'=>0,
                    'score'=>0,
                    'killer_player_id'=>0,
                    'kill_time'=>0,
                    'rank_list' =>json_encode(array()),
                    'kill_player_num'=>0,
                    'total_kill_times'=>0,
                    'end_time'=>0,//结束击杀时间，回收时间(已死||已被刷新)
                    'finish_time'=>0,
                    'last_push_time'=>0,
                    'double_exp'=>0,
                    'restrain_team'=>json_encode(array()),
                    'create_time'=>$nowTime,
                );
                $newBossId = $this->redis->setBossInfo(0, $newBossData, $expireSeconds);
                $bossActivityInfo = array(
                    'activity_id'=>$activityInfo['id'],
                    'server_id'=>$serverId,
                    'current'=>$newBossId,
                    'boss_list'=>json_encode(array(1=>$newBossId)),
                    'create_time'=>$nowTime,
                    //结算时间
                    'finish_time'=>0,
                );
                $this->redis->setActivityBossInfo($activityInfo['id'], $serverId, $bossActivityInfo, $expireTime);
                $result[$activityInfo['id']][$serverId] = $bossActivityInfo;
                Redis()->commitMulti();
            }
        }
        return $result;
    }

    /**
     * 活动boss首页
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function activityBossInfo($activityId){
        $nowTime = tt_time();
        $activityInfo = Static_Data::getActivityInfo($activityId);
        if(empty($activityInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_BOSS){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $argList = json_decode($activityInfo['arg'], true);
        if(empty($argList['template']) || empty($argList['buy_ticket_limit']) ||empty($argList['team_buff_id'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $bossActivity = $this->redis->getActivityBossInfo($activityInfo['id'], $this->serverId);
        if(empty($bossActivity['current'])){
            E(Constant_Status::ACTIVITY_NOT_BEGIN);
        }
        $gameBossId = $bossActivity['current'];
        $gameBoss = $this->redis->getBossInfo($gameBossId);
        if(empty($gameBoss['day']) || $gameBoss['day'] != $activityId  || $gameBoss['type'] != self::BOSS_TYPE_ACTIVITY){
            E(Constant_Status::ACTIVITY_NOT_BEGIN);
        }
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ACTIVITY_BOSS_PARAM, true);
        if(empty($paramData['start_hour'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        //1秒钟锁
        $lockKey = tt_create_rkey(array('PLAYER_ACTIVITY_BOSS_INDEX_LOCK', $gameBossId, $this->uid));
        $lockRes = $this->addLock($lockKey, 1, false);
        if(empty($lockRes)){
            E(Constant_Status::PLAYER_LOCKED);
        }
        $newLineupInfo = array();
        //玩家Boss赛阵容复制
        $lineupId = M('User_Lineup')->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_BOSS);
        if(empty($lineupId)){
            $lineupInfo = M("User_Lineup")->copyLineup(Model_User_Lineup::LINEUP_TYPE_SEASON, Model_User_Lineup::LINEUP_TYPE_BOSS);
            if(empty($lineupInfo['lineup_info']['id'])){
                E(Constant_Status::DATA_EXCEPTION);
            }
            $lineupId = $lineupInfo['lineup_info']['id'];
            $lineupAbility = $lineupInfo['lineup_info']['ability'];
            //获取复制阵容格式化数据(返回给前端用)
            $newLineupInfo = M("User_Lineup")->getFormatCopyLineData($lineupInfo);
        }else{
            $lineupInfo = Redis('Lineup')->getLineupInfo($lineupId, array('ability'));
            $lineupAbility = $lineupInfo['ability'];
        }

        //击杀次数||冷却次数||玩家击杀状态(0=可击杀 1=排队中 2=有战报未查看)||击杀血量||上次击杀时间||自动分数
        $killTimes = $coolTimes = $status = $score = $lastKillTime = $autoScore = 0;
        $playerKillBoss = $this->redis->getPlayerKillBossInfo($this->uid, $gameBossId);
        if(!empty($playerKillBoss)){
            $score = $playerKillBoss['score'];
            $killTimes = $playerKillBoss['kill_times'];
            $coolTimes = $playerKillBoss['cooling_times'];
            //击杀中
            if($gameBoss['state'] == self::BOSS_STATE_ALIVE ){
                $lastKillTime = $playerKillBoss['last_kill_time'];
                $activityAutoId = tt_create_rkey(array($this->serverId, $activityId));
                $autoScore = (int)$this->redis->getPlayerAutoScore($this->serverId, $this->uid, $activityAutoId);
            }
            if($playerKillBoss['state'] == 0){
                //正在排队中
                $status = 1;
            }
        }
        $staticBoss = Static_Data::getBossInfo($gameBoss['boss_id']);
        $lineupInfo = Redis('Lineup')->getLineupInfo($lineupId, ['offense_tactic', 'defense_tactic', 'team_list']);
        $lineupTeamList = !empty($lineupInfo['team_list'])?json_decode($lineupInfo['team_list'], true):array();
        $playerBoss = $this->redis->getPlayerActivityBoss($activityId, $this->uid);
        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('level', 'vip'));
        //是否可以开启自动挑战boss
        $isAbleAuto = M('User_VipPrivilege')->vvip(Model_User_VipPrivilege::VIP_TYPE_AUTO_KILL_BOSS, $playerInfo['vip']);
        $playerResource = Redis('Resource')->getById($this->uid, array('activity_boss_ticket', 'diamond', 'activity_boss_gold'));
        $teamBuff = Static_Data::getBossRestrainTeamBuff($argList['team_buff_id']);
        //更新玩家最后查看活动时间
        $expireSeconds = $activityInfo['reward_end_time'] + 86400 * 7 - $nowTime;
        $this->redis->setPlayerActivityBoss($activityId, $this->uid, array('check_time'=>$nowTime), $expireSeconds);
        $result = array(
            //玩家状态(0=自由 1=排队中 2=新报告待查看)
            'status'=>$status,
            'boss_info' => $this->buildBossInfo($gameBoss, $staticBoss),
            //单次消耗比赛券类型及数量
            'cost_type'=>$paramData['cost_type'],
            'cost_num'=>$paramData['cost_num'],
            //冷却消耗资源类型
            'cd_type'=> $paramData['cd_type'],
            'cd_diff'=> $paramData['cd_diff'],
            'cd_basic'=> $paramData['cd_basic'],
            'cd_raise'=> $paramData['cd_raise'],
            'cooling_seconds'=>$paramData['cd_seconds'],
            'start_hour'=>$paramData['start_hour'],
            'end_hour'=>$paramData['end_hour'],
            'player_lineup_id' => $lineupId,
            'player_lineup_ability' => $lineupAbility,
            // 活动期间限制购买boss挑战券数量
            'buy_limit'=>$argList['buy_ticket_limit'],
            //玩家已购买数量
            'buyed_num'=>!empty($playerBoss['buy_ticket_num'])?$playerBoss['buy_ticket_num']:0,
            //跟boss球队一致的球员数量(包含替补)
            'boss_team_num'=>!empty($lineupTeamList[$staticBoss['team_id']])?$lineupTeamList[$staticBoss['team_id']]:0,
            //球队固定加成
            'boss_restrain_team_buff'=>$teamBuff['basic'],
            //是否可以开启自动打boss
            'auto_able'=>!empty($isAbleAuto)?1:0,
            //是否已经开启自动打boss
            'is_auto'=>!empty($playerBoss['auto_kill_boss'])?$playerBoss['auto_kill_boss']:0,
            'activity_boss_ticket'=>!empty($playerResource['activity_boss_ticket'])?$playerResource['activity_boss_ticket']:0,
            'activity_boss_gold'=>!empty($playerResource['activity_boss_gold'])?$playerResource['activity_boss_gold']:0,
            'diamond'=>!empty($playerResource['diamond'])?$playerResource['diamond']:0,
            'new_lineup_info' => $newLineupInfo,
            'player_info'=>array(
                'score'=>$score,
                'kill_times'=>$killTimes,
                'cooling_times'=>$coolTimes,
                //自动分数（=0 手动中 >0 自动中 <0自动中，挑战券不足）
                'auto_score'=>$autoScore,
            ),
            //上次击杀时间
            'last_kill_time'=> $lastKillTime > 0 ? $lastKillTime:0,
            'activity'=>array(
                'start_time'=>$activityInfo['start_time'],
                'end_time'=>$activityInfo['end_time'],
                'image'=>$activityInfo['image'],
                'image_bg'=>$activityInfo['image_bg'],
                'content'=>$activityInfo['content'],
            ),
        );
        return $result;
    }

    /**
     * 手动击杀世界boss
     * @return array
     * @throws Exception
     */
    public function killActivityBoss($activityId){
        $nowTime = tt_time();
        $activityInfo = Static_Data::getActivityInfo($activityId);
        if(empty($activityInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_BOSS){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $argList = json_decode($activityInfo['arg'], true);
        if(empty($argList['template']) || empty($argList['buy_ticket_limit']) || empty($argList['team_buff_id'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $bossActivity = $this->redis->getActivityBossInfo($activityInfo['id'], $this->serverId);
        if(empty($bossActivity['current'])){
            E(Constant_Status::ACTIVITY_NOT_BEGIN);
        }
        $gameBossId = $bossActivity['current'];
        $gameBoss = $this->redis->getBossInfo($gameBossId);
        if(empty($gameBoss['boss_id']) || empty($gameBoss['day']) || $gameBoss['day'] != $activityId  || $gameBoss['type'] != self::BOSS_TYPE_ACTIVITY){
            E(Constant_Status::ACTIVITY_NOT_BEGIN);
        }
        //不是本服的Boss
        if(empty($gameBoss['server_id']) ||  $gameBoss['server_id'] != $this->serverId){
            E(Constant_Status::CP_CARD_PEV_BOSS_WAIT_FREAH);
        }
        //Boss 已死
        if($gameBoss['state'] != self::BOSS_STATE_ALIVE){
            E(Constant_Status::CP_CARD_PEV_BOSS_DEAD);
        }
        $staticBoss = Static_Data::getBossInfo($gameBoss['boss_id']);
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ACTIVITY_BOSS_PARAM, true);
        if(empty($staticBoss) || empty($paramData['start_hour'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $currHour = date("H");
        //未到击杀开始时间 （10-20 前开后闭）
        if($currHour < $paramData['start_hour'] || $currHour >= $paramData['end_hour'] ){
            E(Constant_Status::CP_CARD_PEV_BOSS_NOT_SHOW_HOUR);
        }
        //系统自动挑战中
        $activityAutoId = tt_create_rkey(array($this->serverId, $activityId));
        $autoScore = $this->redis->getPlayerAutoScore($this->serverId, $this->uid, $activityAutoId);
        if($autoScore !== false){
            E(Constant_Status::CP_CARD_PEV_BOSS_AUTOING);
        }
        $lineupId =  M('User_Lineup')->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_BOSS);
        //阵容不完整
        if(empty($lineupId)){
            E(Constant_Status::LINEUP_NOT_FULL);
        }

        //玩家击杀当前BossId
        $playerKillBoss = $this->redis->getPlayerKillBossInfo($this->uid, $gameBoss['id']);
        //上一次击杀还在排队
        if(isset($playerKillBoss['state']) && $playerKillBoss['state'] == 0){
            E(Constant_Status::CP_CARD_PEV_BOSS_WAIT_ONLINE);
        }
        //判断是否正在冷却中
        if(isset($playerKillBoss['last_kill_time']) && $playerKillBoss['last_kill_time'] > ($nowTime - $paramData['cd_seconds'])){
            E(Constant_Status::CP_CARD_PEV_BOSS_COOLING);
        }

        $this->addLock();

        $exchange = array();
        $playerCostNum = $paramData['cost_num'];
        tt_cost_to_exchange(array(array($paramData['cost_type'] , 0 , $playerCostNum)), $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        $period = tt_monday_date_format();
        $showBoss = $this->getBossFightTeam($staticBoss);
        $teamBuff = Static_Data::getBossRestrainTeamBuff($argList['team_buff_id']);
        //Boss同球队固定加成
        $paramData['activity_boss_team_basic'] = $teamBuff['basic'];
        $worldParamData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BOSS_PARAM, true);
        $paramData['fight_basic'] = $worldParamData['fight_basic'];
        $paramData['fight_ratio'] = $worldParamData['fight_ratio'];
        $result = $this->pushKillBossInfo($this->serverId, $period, $lineupId, $playerKillBoss, $gameBoss , $staticBoss , $showBoss,  $paramData , $playerCostNum, 0, $this->uid);
        $result['exchange'] = $exchangeResult;
        $result['pc_num'] = $playerCostNum;
        return $result;
    }

    /**
     * 活动boss预览
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function activityBossList($activityId){
        $nowTime = tt_time();
        $activityInfo = Static_Data::getActivityInfo($activityId);
        if(empty($activityInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_BOSS){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $argList = json_decode($activityInfo['arg'], true);
        if(empty($argList['template']) || empty($argList['buy_ticket_limit']) ||empty($argList['team_buff_id'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $bossActivity = $this->redis->getActivityBossInfo($activityInfo['id'], $this->serverId);
        if(empty($bossActivity['current']) || empty($bossActivity['boss_list'])){
            E(Constant_Status::ACTIVITY_NOT_BEGIN);
        }
        $staticBossList = Static_Data::getActivityBossList($argList['template']);
        if(empty($staticBossList)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $index = $currentNum = 0;
        $list = array();
        foreach ($staticBossList as $row){
            $index ++;
            $staticBoss = Static_Data::getBossInfo($row['id']);
            $tmp = array(
                'is_show'=>0,
                'num'=>$index,
                'is_current'=>0,
                'level'=>$staticBoss['level'],
                'name'=>$staticBoss['name'],
                //未出现
                'state'=>2,
            );
            if(!empty($bossActivity['boss_list'][$index])){
                $tmp['is_show'] = 1;
                $gameBossId = $bossActivity['boss_list'][$index];
                $gameBoss = $this->redis->getBossInfo($gameBossId);
                if($gameBossId == $bossActivity['current']){
                    $tmp['is_current'] = 1;
                    $currentNum = $index;
                }
                //0=击杀中 1=已杀死 2=未出现
                $tmp['state'] = $gameBoss['state'];
                //击杀BOSS玩家
                if($gameBoss['state'] == self::BOSS_STATE_DEAD && $gameBoss['killer_player_id']){
                    //玩家信息
                    $tmp['killer_player'] = M('User_Fight')->showPlayerInfo($gameBoss['killer_player_id'], Model_User_Lineup::LINEUP_TYPE_BOSS);
                    $killBossInfo = $this->redis->getPlayerKillBossInfo($gameBoss['killer_player_id'], $gameBossId, array('score'));
                    $tmp['killer_player']['kill_score'] = $killBossInfo['score'];
                    $tmp['killer_player']['is_self'] = $gameBoss['killer_player_id'] == $this->uid?1:0;
                }
            }
            if($index == $currentNum +1 || $tmp['is_show']){
                $tmp['is_show'] = 1;
                $tmp['static_boss_id'] = $row['id'];
                $tmp['team_id'] = $staticBoss['team_id'];
            }
            $list[] = $tmp;
        }
        $result = array(
            'list'=>$list,
        );
        return $result;
    }

    /**
     * 活动boss击杀排行榜
     */
    public function activityKillBosRank($activityId){
        $list = array();
        $nowTime = tt_time();
        $activityInfo = Static_Data::getActivityInfo($activityId);
        if(empty($activityInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_BOSS){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $argList = json_decode($activityInfo['arg'], true);
        if(empty($argList['template']) || empty($argList['buy_ticket_limit']) ||empty($argList['team_buff_id'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_ACTIVITY_BOSS_SCORE, $activityId);
        $staticRankExtraRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_ACTIVITY_BOSS_SCORE_EXTRA, $activityId);
        if(empty($staticRankRewardList) ) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $rankNum = $minScore = 0;
        $minPointsList = array();
        foreach ($staticRankRewardList as $minRank =>$info){
            if(!$minScore || $info['limit_num'] < $minScore){
                $minScore = $info['limit_num'];
            }
            //最低积分
            for ($index =$info['min_rank'];$index<= $info['max_rank'];$index++){
                $minPointsList[$index] = $info;
            }
            if($info['max_rank'] > $rankNum){
                $rankNum = $info['max_rank'];
            }
        }
        if(empty($rankNum)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $extraRewardList = array();
        if(!empty($staticRankExtraRewardList)){
            foreach ($staticRankExtraRewardList as $minRank =>$info){
                for ($extraIndex =$info['min_rank'];$extraIndex <= $info['max_rank'];$extraIndex++){
                    $extraRewardList[$extraIndex] = $info;
                }
            }
        }
        $playerRank = 0;
        //击杀排行榜
        $killList = $this->redis->getActivityKillPlayerList($this->serverId, $activityId);
        if($killList){
            $rank = 0;
            foreach($killList as $playerId=>$sortScore){
                $killScore = (int)$sortScore;
                if($killScore < $minScore){
                    break;
                }
                $rank ++;
                $playerInfo = M('User_Fight')->showPlayerInfo($playerId, Model_User_Lineup::LINEUP_TYPE_BOSS);
                $playerInfo['rank'] = $rank;
                $playerInfo['is_self'] = 0;
                $playerInfo['kill_score']= $killScore;
                if($playerId == $this->uid){
                    $playerRank = $rank;
                    $playerInfo['is_self'] = 1;
                }
//                $playerInfo['rank_reward'] = array();
//                if(!empty($minPointsList[$rank]) && $killScore >= $minPointsList[$rank]['limit_num']){
//                    $message = Static_Data::getMessageById($minPointsList[$rank]['message_id']);
//                    $rankReward = Static_Data::getRewardDetailInfo($message['reward_detail_id']);
//                    $playerInfo['rank_reward'] = tt_get_view_rewards($rankReward['awards']);
//                }
//                $playerInfo['rank_extra_reward'] = array();
//                if(!empty($extraRewardList[$rank]) && $killScore >= $extraRewardList[$rank]['limit_num']){
//                    $extraMessage = Static_Data::getMessageById($extraRewardList[$rank]['message_id']);
//                    $rankReward = Static_Data::getRewardDetailInfo($extraMessage['reward_detail_id']);
//                    $playerInfo['rank_extra_reward'] = tt_get_view_rewards($rankReward['awards']);
//                }

                $list [] = $playerInfo;
                if(count($list) >= $rankNum){
                    break;
                }
            }
        }
        $myKillScore =$this->redis->getPlayerActivityKillScore($this->serverId, $activityId, $this->uid);
        $result = array(
            'min_score'=>$minScore,
            'rank_list'=>$list,
            'rank_num'=>$rankNum,
            'player_rank'=>array(
                'score'=>$myKillScore,
                'rank'=>$playerRank,
                'player_info'=> M('User_Fight')->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_BOSS),
            ),
        );
        return $result;
    }

    /**
     * 活动boss排行榜奖励
     */
    public function activityBosRewardList($activityId){
        $list = array();
        $nowTime = tt_time();
        $activityInfo = Static_Data::getActivityInfo($activityId);
        if (empty($activityInfo['state'])) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if ($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_BOSS) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $bossActivity = $this->redis->getActivityBossInfo($activityId, $this->serverId);
        if(empty($bossActivity['current'])){
            E(Constant_Status::ACTIVITY_NOT_BEGIN);
        }
        $gameBoss = $this->redis->getBossInfo($bossActivity['current']);
        $staticBoss = Static_Data::getBossInfo($gameBoss['boss_id']);
        //当前boss参与奖
        $joinRewardDetail = Static_Data::getRewardDetailInfo($staticBoss['reward']);
        $list['join_reward'] = tt_get_view_rewards($joinRewardDetail['awards']);

        //当前boss击杀奖励
        $killRewardDetail = Static_Data::getRewardDetailInfo($staticBoss['kill_reward']);
        $list['kill_boss_reward'] = tt_get_view_rewards($killRewardDetail['awards']);
        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_ACTIVITY_BOSS_SCORE, $activityId);
        $staticRankExtraRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_ACTIVITY_BOSS_SCORE_EXTRA, $activityId);
        if (empty($staticRankRewardList)) {
            E(Constant_Status::CONFIG_ERROR);
        }
        //排名奖励
        foreach ($staticRankRewardList as $minRank => $info) {
            $rankReward = Static_Data::getRewardDetailInfo($info['reward_detail_id']);
            $list['rank_reward'][] = array(
                'min'=>$info['min_rank'],
                'max'=>$info['max_rank'],
                'limit_num'=>$info['limit_num'],
                'reward'=> tt_get_view_rewards($rankReward['awards'])
            );
        }
        //额外排名奖励（一封邮件，填充奖励）
        if (!empty($staticRankExtraRewardList)) {
            foreach ($staticRankExtraRewardList as $minExtraRank => $extraInfo) {
                $extraRankReward = Static_Data::getRewardDetailInfo($extraInfo['reward_detail_id']);
                $list['extra_rank_reward'][] = array(
                    'min'=>$extraInfo['min_rank'],
                    'max'=>$extraInfo['max_rank'],
                    'limit_num'=>$extraInfo['limit_num'],
                    'reward'=> tt_get_view_rewards($extraRankReward['awards'])
                );
            }
        }
        $result = array(
            'list'=>$list,
        );
        return $result;
    }

    /**
     * 添加||删除 自动击杀活动Boss列表
     * @param $value
     * @return bool
     * @throws Exception
     */
    public function addActivityAutoKill($activityId){
        $this->addLock();
        $nowTime = tt_time();
        $activityInfo = Static_Data::getActivityInfo($activityId);
        if (empty($activityInfo['state'])) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if ($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_BOSS) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('level', 'vip'));
        //是否可以开启自动挑战boss
        $isAbleAuto = M('User_VipPrivilege')->vvip(Model_User_VipPrivilege::VIP_TYPE_AUTO_KILL_BOSS, $playerInfo['vip']);
        if(empty($isAbleAuto)){
            E(Constant_Status::CP_CARD_VIP_REWARD_LEVEL_NOT_ENOUGH);
        }
        $playerBoss = $this->redis->getPlayerActivityBoss($activityId, $this->uid);
        $newValue = !empty($playerBoss['auto_kill_boss'])?0:1;
        $activityAutoId = tt_create_rkey(array($this->serverId, $activityId));
        $expireSeconds = $activityInfo['reward_end_time'] + 86400 * 7 - $nowTime;
        if($newValue){
            $this->redis->addAutoKillerList($this->serverId, $this->uid, $newValue, $activityAutoId, $expireSeconds);
        }else{
            $this->redis->remPlayerAutoList($this->serverId, $this->uid, $activityAutoId);
        }
        $this->redis->setPlayerActivityBoss($activityId, $this->uid, array('auto_kill_boss'=>$newValue , 'server_id'=>$this->serverId), $expireSeconds);
        $result = array(
            'value'=>$newValue,
        );
        return $result;
    }

    /**
     * 购买boss挑战券
     * @param $num
     * @return array
     * @throws Exception
     */
    public function buyActivityBossTicket($activityId, $num){
        $this->addLock();
        $nowTime = tt_time();
        $activityInfo = Static_Data::getActivityInfo($activityId);
        if (empty($activityInfo['state'])) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if ($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_BOSS) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if(empty($num) || !tt_is_int($num)){
            E(Constant_Status::PARAM_ERROR);
        }
        //活动期间限制购买boss挑战券数量
        $args = json_decode($activityInfo['arg'], true);
        if(empty($args['buy_ticket_limit'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $playerBoss = $this->redis->getPlayerActivityBoss($activityId, $this->uid);
        if(empty($playerBoss['buy_ticket_num'])){
            $playerBoss['buy_ticket_num'] = 0;
        }
        //购买数量量已达上限
        if($playerBoss['buy_ticket_num'] + $num > $args['buy_ticket_limit']){
            E(Constant_Status::CP_CARD_PEV_BOSS_BUY_CHALLENGE_TOP);
        }
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ACTIVITY_BOSS_PARAM, true);
        $diamondExchange = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DIAMOND_RATIO, true);
        if(empty($diamondExchange[$paramData['cost_type']])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $playerCostNum = intval($num * $diamondExchange[$paramData['cost_type']]);
        if(!tt_is_int($playerCostNum)){
            E(Constant_Status::PARAM_ERROR);
        }
        $exchange = array();
        tt_cost_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_DIAMOND , 0 , $playerCostNum)), $exchange);
        tt_reward_to_exchange(array(array($paramData['cost_type'] , 0 , $num)), $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        //玩家购买数量++
        $this->redis->hIncrPlayerActivityBossScore($activityId, $this->uid, $num, 'buy_ticket_num');
        $result = array(
            'num'=>$num,
            'cost_diamond'=>$playerCostNum,
            'exchange'=>$exchangeResult,
        );
        return $result;
    }

    /**
     * 成就列表
     * @param $activityId
     * @param $type
     * @return array
     * @throws Exception
     */
    public function getBossAchievementList($activityId, $type, $flag = 0){
        $hasReward = 0;
        $nowTime = tt_time();
        $activityInfo = Static_Data::getActivityInfo($activityId);
        if (empty($activityInfo['state'])) {
            if($flag){
                return 0;
            }
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if ($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_BOSS) {
            if($flag){
                return 0;
            }
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $achieveList = Static_Data::activityBossAchievementList($activityId, $type);
        if(empty($achieveList)){
            if($flag){
                return 0;
            }
            E(Constant_Status::CONFIG_ERROR);
        }
        if($type != 1 && $type != 2){
            if($flag){
                return 0;
            }
            E(Constant_Status::PARAM_ERROR);
        }

        $playerBoss = $this->redis->getPlayerActivityBoss($activityId, $this->uid);
        $currScore = 0;
        //玩家击杀血量
        if($type == 1){
            if(!empty($playerBoss['score'])){
                $currScore = $playerBoss['score'];
            }
        }else{
            //系统击杀boss
            $bossActivity = $this->redis->getActivityBossInfo($activityInfo['id'], $this->serverId, array('boss_list'));
            if(empty($bossActivity['boss_list'])){
                E(Constant_Status::ACTIVITY_NOT_BEGIN);
            }
            foreach ($bossActivity['boss_list'] as $index =>$gameBossId){
                $gameBoss = $this->redis->getBossInfo($gameBossId);
                if($gameBoss && $gameBoss['state'] == self::BOSS_STATE_DEAD){
                    $currScore ++;
                }
            }
        }

        $list = array();
        foreach ($achieveList as $row){
            $info = Static_Data::getActivityBossAchievement($row['id']);
            $rankReward = Static_Data::getRewardDetailInfo($info['reward_id']);
            $info['reward'] =  tt_get_view_rewards($rankReward['awards']);
            $info['reward_time'] = 0;
            if($currScore >= $info['num']){
                $info['reward_time'] = !empty($playerBoss['achievement_reward'][$row['id']])?$playerBoss['achievement_reward'][$row['id']]:0;
                if(empty($info['reward_time'])){
                    $hasReward = 1;
                    if($flag){
                        return 1;
                    }
                }
            }
            unset($info['activity_id'], $info['type'], $info['state'], $info['reward_id']);
            $isReceive = !empty($info['reward_time'])?1:0;
            $sort = $isReceive. sprintf("%06d", $info['num']);
            $info['sort'] = intval($sort);
            $list[] = $info;
        }
        if($flag){
            return 0;
        }
        if($list){
            //正序
            $list = tt_array_sort($list , 'sort' , "SORT_ASC");
        }
        $result = array(
            'list'=>$list,
            'curr_score'=>$currScore,
            'flag_'.$type=>$hasReward,
        );
        return $result;
    }

    /**
     * 活动Boss成就领奖
     * @param $id
     * @return array
     * @throws Exception
     */
    public function rewardBossAchievement($id){
        $this->addLock();
        $info = Static_Data::getActivityBossAchievement($id);
        if(empty($info['num']) || empty($info['activity_id'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        $activityInfo = Static_Data::getActivityInfo($info['activity_id']);
        if (empty($activityInfo['state'])) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if ($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_BOSS) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $playerBoss = $this->redis->getPlayerActivityBoss($info['activity_id'], $this->uid);
        //已领取该奖励
        if(!empty($playerBoss['achievement_reward'][$id])){
            E(Constant_Status::ACTIVITY_REWARD_RECEIVED);
        }
        $currScore = 0;
        //玩家击杀血量
        if($info['type'] == 1){
            if(!empty($playerBoss['score'])){
                $currScore = $playerBoss['score'];
            }
        }else{
            //系统击杀boss
            $bossActivity = $this->redis->getActivityBossInfo($activityInfo['id'], $this->serverId, array('boss_list'));
            if(empty($bossActivity['boss_list'])){
                E(Constant_Status::ACTIVITY_NOT_BEGIN);
            }
            foreach ($bossActivity['boss_list'] as $index =>$gameBossId){
                $gameBoss = $this->redis->getBossInfo($gameBossId, ['state']);
                if($gameBoss['state'] == self::BOSS_STATE_DEAD){
                    $currScore ++;
                }
            }
        }
        if($currScore < $info['num']){
            E(Constant_Status::ACTIVITY_NOT_ENOUGH);
        }
        $exchange = array();
        $staticRewardDetail = Static_Data::getRewardDetailInfo($info['reward_id']);
        tt_reward_to_exchange($staticRewardDetail['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        $playerBoss['achievement_reward'][$id] = $currScore;
        $expireSeconds = $activityInfo['reward_end_time'] + 86400 * 7 - $nowTime;
        $this->redis->setPlayerActivityBoss($info['activity_id'], $this->uid, array('achievement_reward'=>json_encode($playerBoss['achievement_reward'])), $expireSeconds);
        //活动红点重置
        M('User_Activity')->triggerFlag($activityInfo['type'], $info['activity_id'], $activityInfo['pid'], $activityInfo['group']);
        $result = array(
            'exchange' => $exchangeResult,
        );
        return $result;
    }


    /**
     * 一键领奖
     * @param $id
     * @return array
     * @throws Exception
     */
    public function oneKeyReward($id, $type){
        $this->addLock();

        $nowTime = tt_time();
        $info = Static_Data::getActivityBossAchievement($id);
        $activityId = $info['activity_id']??0;
        $activityInfo = Static_Data::getActivityInfo($activityId);
        if (empty($activityInfo['state'])) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if ($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_BOSS) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $playerBoss = $this->redis->getPlayerActivityBoss($activityId, $this->uid);
        $exchange = array();
        $actList = Static_Data::activityBossAchievementList($activityId, $type);
        foreach ($actList as $actRow){
            $id = $actRow['id'];
            $info = Static_Data::getActivityBossAchievement($id);
            if(empty($info['num']) || empty($info['activity_id'])){
                continue;
            }

            //已领取该奖励
            if(!empty($playerBoss['achievement_reward'][$id])){
                continue;
            }
            $currScore = 0;
            //玩家击杀血量
            if($info['type'] == 1){
                if(!empty($playerBoss['score'])){
                    $currScore = $playerBoss['score'];
                }
            }else{
                //系统击杀boss
                $bossActivity = $this->redis->getActivityBossInfo($activityInfo['id'], $this->serverId, array('boss_list'));
                if(empty($bossActivity['boss_list'])){
                    continue;
                }
                foreach ($bossActivity['boss_list'] as $index =>$gameBossId){
                    $gameBoss = $this->redis->getBossInfo($gameBossId, ['state']);
                    if($gameBoss['state'] == self::BOSS_STATE_DEAD){
                        $currScore ++;
                    }
                }
            }
            if($currScore < $info['num']){
                continue;
            }

            $staticRewardDetail = Static_Data::getRewardDetailInfo($info['reward_id']);
            tt_reward_to_exchange($staticRewardDetail['awards'], $exchange);
            $playerBoss['achievement_reward'][$id] = $currScore;
            $expireSeconds = $activityInfo['reward_end_time'] + 86400 * 7 - $nowTime;
            $this->redis->setPlayerActivityBoss($info['activity_id'], $this->uid, array('achievement_reward'=>json_encode($playerBoss['achievement_reward'])), $expireSeconds);
        }
        $exchangeResult = M('User_Player')->exchange($exchange);
        //活动红点重置
        M('User_Activity')->triggerFlag($activityInfo['type'], $info['activity_id'], $activityInfo['pid'], $activityInfo['group']);
        $result = array(
            'exchange' => $exchangeResult,
        );
        return $result;
    }

    /**
     * 解除冷却活动boss
     */
    public function dissolutionActivityBoss($activityId){
        $this->addLock();
        $nowTime = tt_time();
        $activityInfo = Static_Data::getActivityInfo($activityId);
        if (empty($activityInfo['state'])) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if ($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_BOSS) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }

        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ACTIVITY_BOSS_PARAM, true);
        if(empty($paramData['cd_type'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $coolingSeconds = $paramData['cd_seconds'];
        $coolingType = $paramData['cd_type'];
        $bossActivity = $this->redis->getActivityBossInfo($activityInfo['id'], $this->serverId, array('current'));
        if(empty($bossActivity['current'])){
            E(Constant_Status::ACTIVITY_NOT_BEGIN);
        }
        //当前Boss信息
        $cpCardBoss = $this->redis->getBossInfo($bossActivity['current']);
        //等待BOSS刷新
        if(!$cpCardBoss){
            E(Constant_Status::ACTIVITY_NOT_BEGIN);
        }
        if($cpCardBoss['state'] != self::BOSS_STATE_ALIVE){
            E(Constant_Status::CP_CARD_PEV_BOSS_DEAD);
        }
        //自动挑战Boss中,无法手动冷却
        $autoStrId = $activityAutoId = tt_create_rkey(array($this->serverId, $activityId));
        $autoScore = $this->redis->getPlayerAutoScore($this->serverId, $this->uid, $autoStrId);
        if($autoScore !== false){
            E(Constant_Status::CP_CARD_PEV_BOSS_AUTO_NOT_COOL);
        }

        $playerKillBoss = $this->redis->getPlayerKillBossInfo($this->uid,  $cpCardBoss['id']);
        if(empty($playerKillBoss['last_kill_time']) || $playerKillBoss['last_kill_time'] <= 0){
            E(Constant_Status::CP_CARD_PEV_BOSS_FREE);
        }
        //上一次击杀还在排队
        if(isset($playerKillBoss['state']) && $playerKillBoss['state'] == 0){
            E(Constant_Status::CP_CARD_PEV_BOSS_WAIT_ONLINE);
        }
        //判断是否正在冷却中
        if($playerKillBoss['last_kill_time'] < ($nowTime - $coolingSeconds)){
            E(Constant_Status::CP_CARD_PEV_BOSS_FREE);
        }
        $leftSeconds = $playerKillBoss['last_kill_time'] + $coolingSeconds - $nowTime;
        if($leftSeconds <= 0){
            E(Constant_Status::CP_CARD_PEV_BOSS_FREE);
        }
        $tenSecNum = ceil($leftSeconds / $paramData['cd_diff']) * $paramData['cd_basic'];
        //超过最大次数按最大次数计算冷却金额
        $coolTimes = $playerKillBoss['cooling_times'];
        if($coolTimes > $paramData['cd_max']){
            $coolTimes = $paramData['cd_max'];
        }
        $costNum = $tenSecNum + $paramData['cd_raise'] * $coolTimes;

        //冷却次数 && 冷却金额
        $exchangeResult = array();
        if($costNum > 0){
            $exchange = array();
            tt_cost_to_exchange(array(array($coolingType, 0, $costNum)), $exchange);
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        //更新冷却时间和冷却次数
        $updateArr = array(
            'last_kill_time'=>-$playerKillBoss['last_kill_time'],
            'cooling_times'=>$playerKillBoss['cooling_times'] + 1,
        );
        $expireSeconds = $activityInfo['reward_end_time'] + 86400 * 7 - $nowTime;
        $this->redis->setPlayerKillBossInfo($this->uid, $cpCardBoss['id'], $updateArr, $expireSeconds);
        $result = array(
            'exchange'=>$exchangeResult,
            'cost'=>$costNum,
        );
        return $result;
    }

    /**
     * 自动击杀活动boss
     */
    public function cronAutoKillActivityBoss(){
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ACTIVITY_BOSS_PARAM, true);
        if(!$paramData){
            return false;
        }
        $nowTime = tt_time();
        $dateH = date("G");
        if($dateH < $paramData['start_hour'] || $dateH >= $paramData['end_hour']){
            return false;
        }
        $openServerList = Static_Data::getOpenServerList();
        if(empty($openServerList)){
            return false;
        }
        $worldParamData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BOSS_PARAM, true);
        $paramData['fight_basic'] = $worldParamData['fight_basic'];
        $paramData['fight_ratio'] = $worldParamData['fight_ratio'];
        $costType = $paramData['cost_type'];
        $costNum = $paramData['cost_num'];
        $coolingSeconds = $paramData['cd_seconds'];
        $resourceField = Constant_HashMap::$resourceDes[$costType];
        foreach ($openServerList as $openServer){
            $serverId = $openServer['id'];
            $bossActivityList = Static_Data::getTypeActivityList($serverId, Constant_Param::ACTIVITY_TYPE_BOSS);
            if(empty($bossActivityList)){
                continue;
            }
            foreach ($bossActivityList as $activityRow) {
                $activityInfo = Static_Data::getActivityInfo($activityRow['id']);
                if (empty($activityInfo['state']) || $nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['end_time']) {
                    continue;
                }
                $bossActivity = $this->redis->getActivityBossInfo($activityInfo['id'], $serverId, array('current', 'boss_list'));
                if (empty($bossActivity['current']) || empty($bossActivity['boss_list'])) {
                    continue;
                }
                $currBossInfo = $this->redis->getBossInfo($bossActivity['current']);
                if(empty($currBossInfo) || $currBossInfo['state'] != self::BOSS_STATE_ALIVE){
                    continue;
                }
                $argList = json_decode($activityInfo['arg'], true);
                $staticBoss = Static_Data::getBossInfo($currBossInfo['boss_id']);
                if(empty($staticBoss)){
                    continue;
                }
                //系统自动挑战加锁
                $lockKey = tt_create_rkey(array('SYSTEM_CRON_AUTO_KILL_ACTIVITY_BOSS_LOCK', $serverId, $bossActivity['current']));
                $lockRes = $this->addLock($lockKey,  30, false);
                if(!$lockRes){
                    continue;
                }
                $expireSeconds = $activityInfo['reward_end_time'] + 86400 * 7 - $nowTime;
                $activityAutoId = tt_create_rkey(array($serverId, $activityRow['id']));
                //获取自动打boss的玩家列表
                $playerList = $this->redis->getAutoKillerListByScore($serverId, $activityAutoId,  1 , $nowTime, false);
                if(empty($playerList)){
                    $allList = Dao('Game_Player')->querySql('SELECT player_id   FROM  player_activity_boss WHERE  activity_id = ?  and server_id = ? and auto_kill_boss > ?  ' , array($activityInfo['id'] , $serverId, 0));
                    if(empty($allList)){
                        continue;
                    }
                    foreach ($allList as $row){
                        $playerList[] = $row['player_id'];
                        $this->redis->addAutoKillerList($serverId, $row['player_id'], 1, $activityAutoId, $expireSeconds);
                    }
                }
                if(empty($playerList)){
                    continue;
                }
                Redis()->commitMulti();
                //Boss 主场(依赖php缓存)
                $showHost = $this->getBossFightTeam($staticBoss);
                //去重
                $playerList = array_unique($playerList);
                $period = tt_monday_date_format();
                $teamBuff = Static_Data::getBossRestrainTeamBuff($argList['team_buff_id']);
                $paramData['activity_boss_team_basic'] = $teamBuff['basic'];
                foreach ($playerList as $playerId){
                    Redis()->clear();
                    $playerInfo = Redis('Player')->getPlayerById($playerId, array('server_id', 'vip'));
                    if($playerInfo['server_id'] != $serverId){
                        continue;
                    }

                    //单个玩家自动挑战加锁
                    $playerLockRes = $this->addLock('PLAYER_AUTO_KILL_ACTIVITY_BOSS_LOCK:'.$playerId);
                    if(!$playerLockRes){
                        continue;
                    }
                    $lineupId = M('User_Lineup')->getLineupIdByType($playerId, Model_User_Lineup::LINEUP_TYPE_BOSS);
                    if(empty($lineupId)){
                        continue;
                    }

                    $playerKillBoss = $this->redis->getPlayerKillBossInfo($playerId, $currBossInfo['id']);
                    //上一次击杀还在排队
                    if(isset($playerKillBoss['state']) && $playerKillBoss['state'] == 0){
                        continue;
                    }
                    //判断是否正在冷却中
                    if(isset($playerKillBoss['last_kill_time']) && $playerKillBoss['last_kill_time'] > ($nowTime - $coolingSeconds)){
                        continue;
                    }
                    $playerResource = Redis('Resource')->getById($playerId, array($resourceField));
                    //boss军团挑战券不足
                    if(empty($playerResource[$resourceField]) || $playerResource[$resourceField] < $costNum){
                        continue;
                    }
                    M('User_Player')->setPlayerId($playerId);
                    try {
                        try {
                            $exchange = array();
                            tt_cost_to_exchange(array(array($costType , 0 , $costNum)), $exchange);
                            M('User_Player')->exchange($exchange, 1);
                        } catch (Exception $e) {
                            continue;
                        }
                        $this->pushKillBossInfo($serverId, $period, $lineupId, $playerKillBoss, $currBossInfo, $staticBoss, $showHost, $paramData, $costNum, 1, $playerId);
                        Redis()->commitMulti();
                    } catch (Exception $e) {
                        continue;
                    }
                }
                Redis()->delLock($lockKey);
                Redis()->commitMulti();
            }
        }
        return true;
    }

    /**
     * 刷新活动boss
     * @param $gameBossId
     * @return array|bool
     * @throws Exception
     */
    public function queueFreshActivityBoss($gameBossId){
        $gameBoss = $this->redis->getBossInfo($gameBossId);
        if($gameBoss['type'] != self::BOSS_TYPE_ACTIVITY){
            return false;
        }
        if(empty($gameBoss['day']) || empty($gameBoss['server_id']) || empty($gameBoss['hour'])){
            return false;
        }
        //当前Boss未死
        if($gameBoss['state'] != self::BOSS_STATE_DEAD){
            return false;
        }
        $activityId = $gameBoss['day'];
        $serverId = $gameBoss['server_id'];
        $newNum = $gameBoss['hour'] + 1;
        $nowTime = tt_time();
        $activityInfo = Static_Data::getActivityInfo($activityId);
        if (empty($activityInfo['state'])) {
            return false;
        }
        if ($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_BOSS) {
            return false;
        }
        $bossActivity = $this->redis->getActivityBossInfo($activityId, $serverId, array('current', 'boss_list'));
        if(empty($bossActivity['current']) || $bossActivity['current'] != $gameBossId || empty($bossActivity['boss_list']) || !empty($bossActivity['boss_list'][$newNum])){
            return false;
        }
        $args = json_decode($activityInfo['arg'], true);
        if(empty($args['template'])){
            return false;
        }
        $staticBossList = Static_Data::getActivityBossList($args['template']);
        if(empty($staticBossList) || $newNum > count($staticBossList)){
            return false;
        }
        //所有boss已刷新完毕
        if(count($bossActivity['boss_list']) >= count($staticBossList)){
            return false;
        }
        $currStaticId = $staticBossList[$gameBoss['hour']]['id'];
        $staticBoss = Static_Data::getBossInfo($currStaticId);
        if(empty($staticBoss)){
            return false;
        }
        $lockKey = tt_create_rkey(array('CRON_CREATE_ACTIVITY_BOSS_LOCK', $activityInfo['id'], $serverId, $newNum));
        $lockRes = $this->addLock($lockKey ,  86400 * 3, false);
        if(!$lockRes){
            return false;
        }
        $expireTime = $activityInfo['reward_end_time'] + 86400 * 7;
        $expireSeconds = $expireTime - $nowTime;
        $newBossData = array(
            'server_id'=>$serverId,
            'type'=>self::BOSS_TYPE_ACTIVITY,
            'boss_id'=>$currStaticId,
            'day'=>$activityInfo['id'],
            //活动的第几个boss
            'hour'=>$newNum,
            'level'=>$staticBoss['level'],
            'state'=>0,
            'score'=>0,
            'killer_player_id'=>0,
            'kill_time'=>0,
            'rank_list' =>json_encode(array()),
            'kill_player_num'=>0,
            'total_kill_times'=>0,
            'end_time'=>0,//结束击杀时间，回收时间(已死||已被刷新)
            'finish_time'=>0,
            'last_push_time'=>0,
            'double_exp'=>0,
            'restrain_team'=>json_encode(array()),
            'create_time'=>$nowTime,
        );
        $newBossId = $this->redis->setBossInfo(0, $newBossData, $expireSeconds);
        $bossActivity['boss_list'][$newNum] = $newBossId;
        $bossActivityUpdate = array(
            'current'=>$newBossId,
            'boss_list'=>json_encode($bossActivity['boss_list']),
        );
        $this->redis->setActivityBossInfo($activityId, $serverId, $bossActivityUpdate, $expireTime);
        $result = $bossActivityUpdate;
        Redis()->commitMulti();
        return $result;
    }

    /**
     * 结算活动boss并发奖
     */
    public function cronFinishActivityBoss(){
        $openServerList = Static_Data::getOpenServerList();
        if(empty($openServerList)){
            return false;
        }
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ACTIVITY_BOSS_PARAM, true);
        if(empty($paramData['end_hour'])){
            return false;
        }
        $result = array();
        $nowTime = tt_time();
        $today = date("Ymd");
        $currHour = date("H");
        foreach ($openServerList as $openServer){
            $serverId = $openServer['id'];
            $bossActivityList = Static_Data::getTypeLastFinishActivity($serverId, Constant_Param::ACTIVITY_TYPE_BOSS);
            if(empty($bossActivityList)){
                continue;
            }
            foreach ($bossActivityList as $activityRow){
                $activityInfo = Static_Data::getActivityInfo($activityRow['id']);
                if(empty($activityInfo['state']) || $nowTime > $activityInfo['end_time'] + 86400 * 3){
                    continue;
                }
                $bossActivity = $this->redis->getActivityBossInfo($activityInfo['id'], $serverId, array('current', 'boss_list', 'finish_time'));
                //已结算
                if(!empty($bossActivity['finish_time'])){
                    continue;
                }
                if($nowTime > $activityInfo['end_time'] + 86400 * 3){
                    continue;
                }
                $needFinish = 0;
                if($nowTime > $activityInfo['end_time']){
                    $needFinish = 1;
                }else {
                    $endDate = date("Ymd", $activityInfo['end_time']);
                    if($today == $endDate && $currHour >= $paramData['end_hour']){
                        $needFinish = 1;
                    }
                }
                if(!$needFinish){
                    continue;
                }
                $this->redis->triggerFinishActivityBoss($activityInfo['id'], $serverId);
                $result[$activityRow['id']][$serverId] = $serverId;
                Redis()->commitMulti();
            }
        }
        return $result;
    }

    /**
     * 结算活动Boss
     * @param $activityId
     * @param $serverId
     * @return bool
     * @throws Exception
     */
    public function queueFinishActivityBoss($activityId, $serverId){
        $nowTime = tt_time();
        $today = date("Ymd");
        $currHour = date("H");
        $activityInfo = Static_Data::getActivityInfo($activityId);
        if(empty($activityInfo['state']) || empty($activityInfo['arg'])){
            return false;
        }
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ACTIVITY_BOSS_PARAM, true);
        if(empty($paramData['end_hour'])){
            return false;
        }

        $bossActivity = $this->redis->getActivityBossInfo($activityId, $serverId, array('current', 'boss_list', 'finish_time'));
        //已结算
        if(!empty($bossActivity['finish_time'])){
            return false;
        }
        $needFinish = 0;
        if($nowTime > $activityInfo['end_time']){
            $needFinish = 1;
        }else {
            $endDate = date("Ymd", $activityInfo['end_time']);
            //活动最后一天 已过击杀时间，可以结算
            if($today == $endDate && $currHour >= $paramData['end_hour']){
                $needFinish = 1;
            }
        }
        //所有Boss都已击杀完毕，可以结算
        if(!$needFinish){
            $args = json_decode($activityInfo['arg'], true);
            if(empty($args['template'])){
                return false;
            }
            $staticBossList = Static_Data::getActivityBossList($args['template']);
            $allNum = count($staticBossList);
            if(empty($bossActivity['boss_list'][$allNum]) || count($bossActivity['boss_list']) != $allNum || $bossActivity['boss_list'][$allNum] != $bossActivity['current']){
                return false;
            }
            $lastBossInfo = $this->redis->getBossInfo($bossActivity['boss_list'][$allNum]);
            if(empty($lastBossInfo) || $lastBossInfo['state'] != self::BOSS_STATE_DEAD){
                return false;
            }
            $needFinish = 1;
        }
        if(!$needFinish){
            return false;
        }
        $expireTime = $activityInfo['reward_end_time'] + 86400 * 7;
        $expireSeconds = $expireTime - $nowTime;
        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_ACTIVITY_BOSS_SCORE, $activityId);
        $staticRankExtraRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_ACTIVITY_BOSS_SCORE_EXTRA, $activityId);
        if(empty($staticRankRewardList) ) {
            return false;
        }
        $rankNum = $minScore = 0;
        $minPointsList = array();
        foreach ($staticRankRewardList as $minRank =>$info){
            if(!$minScore || $info['limit_num'] < $minScore){
                $minScore = $info['limit_num'];
            }
            //最低积分
            for ($index =$info['min_rank'];$index<= $info['max_rank'];$index++){
                $minPointsList[$index] = $info;
            }
            if($info['max_rank'] > $rankNum){
                $rankNum = $info['max_rank'];
            }
        }
        if(empty($rankNum)){
            return false;
        }

        $lockKey = tt_create_rkey(array('CRON_FINISH_ACTIVITY_BOSS_LOCK', $activityId, $serverId));
        $lockRes = $this->addLock($lockKey ,  86400 * 5, false);
        if(!$lockRes){
            return false;
        }
        $extraRewardList = array();
        if(!empty($staticRankExtraRewardList)){
            foreach ($staticRankExtraRewardList as $minRank =>$info){
                for ($extraIndex =$info['min_rank'];$extraIndex <= $info['max_rank'];$extraIndex++){
                    $extraRewardList[$extraIndex] = $info;
                }
            }
        }
        //击杀排行榜
        $killList = $this->redis->getActivityKillPlayerList($serverId, $activityId);
        if($killList) {
            $rank = 0;
            foreach ($killList as $playerId => $sortScore) {
                Redis()->clear();
                $killScore = (int)$sortScore;
                if ($killScore < $minScore) {
                    break;
                }
                $rank++;
                if (!empty($minPointsList[$rank]) && $killScore >= $minPointsList[$rank]['limit_num'] && !empty($minPointsList[$rank]['message_id'])) {
                    $message = Static_Data::getMessageById($minPointsList[$rank]['message_id']);
                    M('User_Message')->setPlayerId($playerId)->createPlayerMessage($message, array($rank));
                }
                if (!empty($extraRewardList[$rank]) && $killScore >= $extraRewardList[$rank]['limit_num'] && !empty($extraRewardList[$rank]['message_id']) && !empty($extraRewardList[$rank]['reward_detail_id'])) {
                    $extraMessage = Static_Data::getMessageById($extraRewardList[$rank]['message_id']);
                    M('User_Message')->setPlayerId($playerId)->createPlayerMessage($extraMessage, array($rank), $extraRewardList[$rank]['reward_detail_id'], 1);
                }
                Redis()->commitMulti();
                if ($rank >= $rankNum) {
                    break;
                }
            }
        }
        $this->redis->setActivityBossInfo($activityInfo['id'], $serverId, array('finish_time'=>$nowTime), $expireTime);
        Redis()->commitMulti();
    }

    /*
     * 获取 活动是否开启/玩家是否有红点按钮
     */
    public function getPlayerActivityBossInfo($activityId){
        $activityShow = $playerFlag = 0;
        $bossActivity = Redis('Boss')->getActivityBossInfo($activityId, $this->serverId , array('current'));

        if(!empty($bossActivity['current'])){
            $activityShow = 1;
            $currHour = date("H");
            $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ACTIVITY_BOSS_PARAM, true);
            if($currHour >= $paramData['start_hour'] && $currHour < $paramData['end_hour'] ){
                $playerBoss = $this->redis->getPlayerActivityBoss($activityId, $this->uid, array('check_time'));
                $dayStartTime = strtotime(date("Ymd")) + 3600 * $paramData['start_hour'];
                if(empty($playerBoss['check_time']) || $playerBoss['check_time'] < $dayStartTime){
                    $playerFlag = 1;
                }
            }
        }
        return array($activityShow, $playerFlag);
    }

    /**
     * 活动Boss红点
     * @param $activityId
     * @return array|int
     * @throws Exception
     */
    public function getActivityBossFlag($activityId){
        $flag = 0;
        foreach (array(1,2) as $type){
            $flag = $this->getBossAchievementList($activityId, $type, 1);
            if($flag > 0){
                return $flag;
            }
        }
        return $flag;
    }
}
