<?php
//公会boss：type = 3， level =公会boss等级， sub_type = 所需公会等级
//创建boss
class Model_User_SocietyBoss extends Model_User_Base {
    private $redis;
    private $bossRedis;
    private $societyRedis;
    private $_societyModel;


    const SOCIETY_BOSS_EXPIRE_SECONDS = 86400 * 3;
    const SOCIETY_BOSS_PERIOD_EXPIRE_SECONDS = 86400 * 10;


    public function __construct(){
        parent::__construct();
        $this->redis = Redis('SocietyBoss');
        $this->bossRedis = Redis('Boss');
        $this->societyRedis = Redis('Society');
        $this->_societyModel = M("User_Society");
    }

    /**
     * 是否可以进公会BOSS页面
     * @param $societyId
     * @return int
     * @throws Exception
     */
    public function isAble($societyId){
        $dateH = date("G");
        $today = date("Ymd");
        $lastBossId = $this->redis->getSocaityLastBossId($societyId, $today);
        if($lastBossId){
            return 1;
        }
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BOSS_SOCIETY_PARAM, true);
        if($dateH < $paramData['end_hour']){
            return 1;
        }
        return 0;
    }

    /**
     * 公会BOSS首页
     * @return array
     * @throws Exception
     */
    public function index(){
        $societyId = $this->_societyModel->getPlayerSocietyId($this->uid);
        if(empty($societyId)){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }
        $society = $this->societyRedis->getSocietyInfo($societyId);
        //联盟不存在或者已经解散
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BOSS_SOCIETY_PARAM, true);
        if(empty($paramData['end_hour'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        //今日boss  ||  $societyId
        $dateH = date("G");
        $today = date("Ymd");
        $lastBossId = $this->redis->getSocaityLastBossId($societyId, $today);
        $currBossInfo = $lastBossId ?$this->bossRedis->getBossInfo($lastBossId):array();
        $dayList = $this->redis->getDailyBossList($societyId, $today);
        //暂无BOSS || 当前BOSS已死 || 公会升级后刷出新BOSS
        if(empty($currBossInfo) || ($currBossInfo && $currBossInfo['state'] == Model_User_Boss::BOSS_STATE_DEAD)){
            if($dateH < $paramData['end_hour']){
                $freshNewBossInfo = $this->freshScoietyBoss($this->serverId, $societyId, $paramData['end_hour'], $dayList);
                if($freshNewBossInfo){
                    $currBossInfo = $freshNewBossInfo;
                    $lastBossId = $freshNewBossInfo['id'];
                }
            }
        }
        //22点后还未刷出第一个Boss 或者22点后创建的公会
        if(empty($currBossInfo)){
            E(Constant_Status::CP_CARD_PEV_BOSS_WAIT_FREAH);
        }
        $dayLevelList = $this->getDayLevelList($dayList);
        //活着的boss 加锁 1秒钟锁
        if($dateH >= $paramData['start_hour'] && $currBossInfo['state'] == Model_User_Boss::BOSS_STATE_ALIVE){
            $lockKey = tt_create_rkey(array('PLAYER_SOCIETY_BOSS_INDEX_LOCK', $currBossInfo['level'] , $this->uid));
            $lockRes = $this->addLock($lockKey, 1, false);
            if(empty($lockRes)){
                E(Constant_Status::PLAYER_LOCKED);
            }
        }

        list($lineupId, $lineupAbility, $newLineupInfo) = M('User_Society')->buildLineup();

        $nowTime = tt_time();
        //击杀次数||玩家击杀状态(0=可击杀 1=排队中 2=有战报未查看)||击杀血量||上次击杀时间
        $killTimes = $status = $score = $lastKillTime = 0;
        $playerKillBoss = $this->bossRedis->getPlayerKillBossInfo($this->uid, $currBossInfo['id']);
        if(!empty($playerKillBoss)){
            $score  =$playerKillBoss['score'];
            $killTimes = $playerKillBoss['kill_times'];
            if($playerKillBoss['state'] == 0){
                //正在排队中
                $status = 1;
            }
        }
        $dayFinish = 0;
        if($dateH >= $paramData['end_hour']){
            $dayFinish = 1;
        }
        $todayTime = strtotime($today);
        $freeReceive = $leftFreeTimes = 0;
        //今日免费次数已领取
        $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('society_boss_free_time', 'society_boss_free_left'));
        $dayFreeTimes = 0;
        if(!empty($paramData['day_free'])){
            $dayFreeTimes = $paramData['day_free'];
            if(!empty($playerExtra['society_boss_free_time']) && $playerExtra['society_boss_free_time'] >= $todayTime){
                $leftFreeTimes = $playerExtra['society_boss_free_left'];
            }else if(!$dayFinish){//今日boss都结束了，不能再领免费次数
                //领取
                $freeReceive = 1;
                Redis('PlayerExtra')->savePlayerExtra($this->uid, array('society_boss_free_time'=>$nowTime, 'society_boss_free_left'=>$dayFreeTimes), $this->playerExpireTime);
                $leftFreeTimes = $dayFreeTimes;
            }
        }
        $playerResource = Redis('Resource')->getById($this->uid, array('diamond'));
        $staticBoss = Static_Data::getBossInfo($currBossInfo['boss_id']);

        $societyBossLevelList = Static_Data::getSocietyBossLevelList();
        $dayBossList = array();
        foreach ($societyBossLevelList as $npcLevel =>$levelStaticBossId){
            $levelStaticBoss = Static_Data::getBossInfo($levelStaticBossId);
            $tmp = array(
                'team_id'=>$levelStaticBoss['team_id'],
                'name'=>$levelStaticBoss['name'],
                'is_show'=>0,
                'is_lock'=>$society['level'] >= $levelStaticBoss['sub_type']?0:1,
                'need_level'=>$levelStaticBoss['sub_type'],
            );
            if(isset($dayLevelList[$npcLevel])){
                $levelGameBoss = $lastBossId == $dayLevelList[$npcLevel]?$currBossInfo: $this->bossRedis->getBossInfo($dayLevelList[$npcLevel]);
                $tmp['is_show'] = 1;
                $tmp['is_dead'] = $levelGameBoss['state'] == Model_User_Boss::BOSS_STATE_DEAD?1:0;
             }
            $dayBossList[] = $tmp;
        }
        $lastCheckTime = Redis("Player")->getPlayerCheckTime($this->uid, 'society_boss');
        //更新公会红点
        if($lastCheckTime < $currBossInfo['create_time']){
            M('User_Flag')->triggerFlag($this->uid, 'society');
        }
        Redis("Player")->setPlayerCheckTime($this->uid, 'society_boss', $nowTime, $this->playerExpireTime);
        $result = array(
            //每日开始时间
            'start_hour'=>$paramData['start_hour'],
            //每日结束时间
            'end_hour'=>$paramData['end_hour'],
            //玩家状态(0=自由 1=排队中 2=新报告待查看)
            'status'=>$status,
            //单日可领免费次数
            'day_free_boss_ticket'=>$dayFreeTimes,
            //剩余免费挑战币数量
            'free_boss_ticket'=> $leftFreeTimes,
            //是否领取单日免费挑战券
            'free_receive'=>$freeReceive,
            'boss_info' => M("User_Boss")->buildBossInfo($currBossInfo, $staticBoss),
            //单次消耗比赛券类型及数量
            'cost_type'=>$paramData['cost_type'],
            'cost_num'=>$paramData['cost_num'],
            'player_lineup_id' => $lineupId,
            'player_lineup_ability' => $lineupAbility,
            'diamond'=>!empty($playerResource['diamond'])?$playerResource['diamond']:0,
            'new_lineup_info' => $newLineupInfo,
            'player_info'=>array(
                'score'=>$score,
                'kill_times'=>$killTimes,
            ),
            'boss_list'=>$dayBossList,
            'last_kill_time'=>$lastKillTime > 0 ? $lastKillTime:0,
            'period'=>$this->periodScorePlayerNextInfo(),
            'period_flag'=> $this->playerSocietyBossPeriodScore(1),
            'target_flag'=> $this->societyBossDayTarget(1),
            'society_level'=>$society['level'],
        );

        //公会BOSS挑战buff-每日重置
        if(!empty($paramData['buff_items'])){
            foreach ($paramData['buff_items'] as $buffItemId=>$weight){
                if(!$buffItemId){
                    continue;
                }
                $itemInfo = tt_get_item_info(Static_Data::getItemInfo($buffItemId));
                $itemInfo['has_num'] = M('User_PlayerBag')->getItemNum($buffItemId);
                $result['buff_items'][] = $itemInfo;
            }
        }
        return $result;
    }

    /**
     * 击杀公会BOSS
     * @param $bossId
     * @return mixed
     * @throws Exception
     */
    public function killSocietyBoss($bossId, $useItemId = 0, $useItemArg = ''){
        if(!tt_is_int($bossId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $societyId = $this->_societyModel->getPlayerSocietyId($this->uid);
        if(empty($societyId)){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }
        $society = $this->societyRedis->getSocietyInfo($societyId);
        //联盟不存在或者已经解散
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }
        //今日boss  ||  $societyId
        $dateH = date("G");
        $today = date("Ymd");
        $todayTime = strtotime($today);
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BOSS_SOCIETY_PARAM, true);
        if(empty($paramData)){
            E(Constant_Status::CONFIG_ERROR);
        }
        if($dateH < $paramData['start_hour']){
            E(Constant_Status::CP_CARD_PEV_BOSS_NOT_SHOW_HOUR);
        }
        //boss已离开
        if($dateH >= $paramData['end_hour']){
            E(Constant_Status::CP_CARD_PEV_BOSS_END);
        }
        $lastBossId = $this->redis->getSocaityLastBossId($societyId, $today);
        if(empty($lastBossId) || $lastBossId != $bossId){
            E(Constant_Status::CP_CARD_PEV_BOSS_FRESH);
        }
        $currBoss = $this->bossRedis->getBossInfo($lastBossId);
        //boss信息错误
        if(empty($currBoss['id'])  || $currBoss['day'] != $today ||  $currBoss['server_id'] != $this->serverId || $currBoss['hour'] != $societyId){
            E(Constant_Status::PARAM_ERROR);
        }
        //Boss 已死
        if($currBoss['state'] != Model_User_Boss::BOSS_STATE_ALIVE){
            E(Constant_Status::CP_CARD_PEV_BOSS_DEAD);
        }
        $staticBoss = Static_Data::getBossInfo($currBoss['boss_id']);
        if(empty($staticBoss)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $fightLineupId =  M('User_Lineup')->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_SOCIETY_BOSS);
        //阵容不完整
        if(empty($fightLineupId)){
            E(Constant_Status::LINEUP_NOT_FULL);
        }
        //玩家击杀当前BossId
        $playerKillBoss = $this->bossRedis->getPlayerKillBossInfo($this->uid, $currBoss['id']);
        //上一次击杀还在排队
        if(isset($playerKillBoss['state']) && $playerKillBoss['state'] == 0){
            E(Constant_Status::CP_CARD_PEV_BOSS_WAIT_ONLINE);
        }
        $fightPlayerId = $this->uid;
        //使用buffId
        $exchange = $exchangeResult = $useItem = array();
        if(!empty($useItemId)){
            if(empty($paramData['buff_items']) || !isset($paramData['buff_items'][$useItemId]) ){
                E(Constant_Status::PARAM_ERROR);
            }
            $staticItem = Static_Data::getItemInfo($useItemId);
            if($staticItem['type'] != Constant_Param::ITEM_TYPE_SOCIETY_BOSS_BUFF){
                E(Constant_Status::PARAM_ERROR);
            }
            $useItem = array(
                'id'=>$useItemId,
                'type'=>$staticItem['type'],
                'sub_type'=>$staticItem['sub_type'],
                'args'=>(int)$staticItem['args'],
            );
            //镜像盟友出战
            if($staticItem['sub_type'] == Constant_Param::ITEM_SUB_TYPE_SOCIETY_BOSS_ALLY){
                if(empty($useItemArg)){
                    E(Constant_Status::PARAM_ERROR);
                }
                $callPlayerId = Redis('Player')->getPlayerIdByCode($useItemArg);
                if(empty($callPlayerId) || $callPlayerId == $this->uid){
                    E(Constant_Status::PARAM_ERROR);
                }
                $callPlayerSocietyId = $this->_societyModel->getPlayerSocietyId($callPlayerId);
                if($callPlayerSocietyId != $societyId){
                    E(Constant_Status::PARAM_ERROR);
                }
                $callPlayerLineupId = M('User_Lineup')->getLineupIdByType($callPlayerId, Model_User_Lineup::LINEUP_TYPE_SOCIETY_BOSS);
                //外援阵容不完整
                if(empty($callPlayerLineupId)){
                    E(Constant_Status::LINEUP_NOT_FULL);
                }
                $fightLineupId = $callPlayerLineupId;
                $useItem['call_player_id'] = $callPlayerId;
                $fightPlayerId = $callPlayerId;
            }
            tt_cost_to_exchange(array(array(Constant_Param::AWARD_TYPE_ITEM , $useItemId , 1)), $exchange);
        }
        $playerCostNum = $paramData['cost_num'];
        $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('society_boss_free_time', 'society_boss_free_left'));
        //今日免费次数未领取
        if(empty($playerExtra['society_boss_free_time']) || $playerExtra['society_boss_free_time'] < $todayTime){
            $playerExtra['society_boss_free_left'] = 0;
        }
        //免费
        if($playerExtra['society_boss_free_left'] > 0){
            $playerCostNum = 0;
            $playerExtra['society_boss_free_left'] -= 1;
            Redis('PlayerExtra')->savePlayerExtra($this->uid, array('society_boss_free_left'=>$playerExtra['society_boss_free_left']), $this->playerExpireTime);
        }else{
            tt_cost_to_exchange(array(array($paramData['cost_type'] , 0 , $playerCostNum)), $exchange);
        }
        if(!empty($exchange)){
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        //公会BOSS挑战buff-按权重随机给一个道具
        $extraItem = 0;
        if(!empty($paramData['buff_items'])){
            $rewardItemId = tt_random_by_weight($paramData['buff_items']);
            //随机失败
            if($rewardItemId < 0){
                E(Constant_Status::CONFIG_ERROR);
            }
            //==0表示本次没有额外掉落道具
            if($rewardItemId > 0){
                $paramData['extra_reward_item_id'] = $extraItem = $rewardItemId;
            }
        }

        $period = tt_monday_date_format();
        $showBoss = M("User_Boss")->getBossFightTeam($staticBoss);
        $paramData['use_item'] = $useItem;
        $result = M("User_Boss")->pushKillBossInfo($this->serverId, $period, $fightLineupId, $playerKillBoss, $currBoss , $staticBoss , $showBoss,  $paramData , $playerCostNum, 0, $this->uid, $fightPlayerId);
        $result['exchange'] = $exchangeResult;
        $result['pc_num'] = $playerCostNum;
        $result['extra'] = $extraItem;
        return $result;
    }

    private function getDayLevelList($dayList){
        $dayLevelList = array();
        foreach ($dayList as $gameBossId=>$bossLevel){
            $dayLevelList[$bossLevel] = $gameBossId;
        }
        return $dayLevelList;
    }

    /**
     * 刷新公会boss
     */
    public function freshScoietyBoss($serverId, $societyId, $endHour, &$dayList){
        $today = date("Ymd");
        $dateH = date("G");
        //超过22点不再刷新BOSS
        if($dateH >= $endHour){
            return array();
        }
        $lastBossId = $this->redis->getSocaityLastBossId($societyId, $today);

        //type = 3 level =公会boss等级， sub_type = 所需公会等级
        $societyBossLevelList = Static_Data::getSocietyBossLevelList();
        $lastLevel = 0;
        $society = $this->societyRedis->getSocietyInfo($societyId);
        //联盟不存在或者已经解散
        if(empty($society) || empty($society['state'])){
            return array();
        }
        if(!empty($lastBossId)){
            $lastBossInfo = $this->bossRedis->getBossInfo($lastBossId);
            //上一个boss存活着
            if(empty($lastBossInfo) || $lastBossInfo['state'] != Model_User_Boss::BOSS_STATE_DEAD){
                return array();
            }
            $lastStaticBoss = Static_Data::getBossInfo($lastBossInfo['boss_id']);
            $lastLevel = $lastStaticBoss['level'];
        }
        $selectBoss = array();
        foreach ($societyBossLevelList as $npcLevel =>$staticBossId){
            if($npcLevel <= $lastLevel){
                continue;
            }
            $npcStaticBoss = Static_Data::getBossInfo($staticBossId);
            //sub_type = 所需公会等级
            if($society['level'] >= $npcStaticBoss['sub_type']){
                $selectBoss = $npcStaticBoss;
                break;
            }
        }
        $dayList = $this->redis->getDailyBossList($societyId, $today);
        $dayLevelList = $this->getDayLevelList($dayList);
        //一个等级一天只生成一个boss
        if(empty($selectBoss['level']) || !empty($dayLevelList[$selectBoss['level']])){
            return array();
        }
        //创建锁
        $lockKey = tt_create_rkey(array('CREATE_SOCIETY_BOSS_LOCK', $societyId, $today, $selectBoss['level']));
        $createLockRes = $this->addLock($lockKey, 30, false);
        if(empty($createLockRes)){
            E(Constant_Status::PLAYER_LOCKED);
        }
        $nowTime = tt_time();
        //克制球队
        $teamList = array();
        $newBossData = array(
            'server_id'=>$serverId,
            'type'=>!empty($selectBoss['type'])?$selectBoss['type']:0,
            'boss_id'=>$selectBoss['id'],
            'day'=>$today,
            //公会id
            'hour'=>$societyId,
            //NPC等级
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
            'double_exp'=>0,
            'restrain_team'=>json_encode($teamList),
            'create_time'=>$nowTime,
        );
        $newBossId = $this->bossRedis->setBossInfo(0, $newBossData, self::SOCIETY_BOSS_EXPIRE_SECONDS);
        $newBossData['id'] = $newBossId;
        //加入今日boss集合
        $this->redis->addSocaityDailyBoss($societyId, $today, $selectBoss['level'], $newBossId, self::SOCIETY_BOSS_EXPIRE_SECONDS);
        $dayList[$newBossId] = $selectBoss['level'];
        return $newBossData;
    }

    /**
     * 刷新公会BOSS
     * @param $societyId
     * @return bool
     * @throws Exception
     */
//    public function queueFreshSocietyBoss($serverId, $societyId){
//        $society = $this->societyRedis->getSocietyInfo($societyId);
//        //联盟不存在或者已经解散
//        if(empty($society) || empty($society['state'])){
//            return false;
//        }
//        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BOSS_SOCIETY_PARAM, true);
//        if(!isset($paramData['end_hour'])){
//            return false;
//        }
//        try {
//            $dayList = array();
//            $result = $this->freshScoietyBoss($serverId, $societyId, $paramData['end_hour'], $dayList);
//            if(empty($result)){
//                return false;
//            }
//            Redis()->commitMulti();
//            return $result;
//        }catch (Exception $e) {
//            return false;
//        }
//    }


    /**
     * 公会内部单日击杀玩家排行榜，没有奖励
     * @param int $societyId
     * @param int $rankNum
     * @return array
     * @throws Exception
     */
     public function getDayPlayerRank($rankNum = 0){
         $today = date("Ymd");
         $societyId = $this->_societyModel->getPlayerSocietyId($this->uid);
         if(empty($societyId)){
             E(Constant_Status::SOCIETY_NOT_JOIN_IN);
         }
         $society = $this->societyRedis->getSocietyInfo($societyId);
         //联盟不存在或者已经解散
         if(empty($society) || empty($society['state'])){
             E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
         }
         $list = array();
         $rank = $myRank = 0;
         //玩家离开公会清数据
         $rankList = $this->redis->getSocietyBossDayList($today, $societyId);
         if($rankList){
             foreach ($rankList as $playerId =>$uScore){
                 $playerCurrSocietyId = $this->_societyModel->getPlayerSocietyId($playerId);
                 //玩家离开公会
                 if(empty($playerCurrSocietyId) || $playerCurrSocietyId != $societyId){
                     continue;
                 }
                 $rank ++;
                 $playerInfo = M('User_Fight')->showPlayerInfo($playerId, Model_User_Lineup::LINEUP_TYPE_BOSS);
                 $playerInfo['rank'] = $rank;
                 $playerInfo['is_self'] = 0;
                 $playerInfo['kill_score']= (int)$uScore;
                 if($playerId == $this->uid){
                     $myRank = $rank;
                     $playerInfo['is_self'] = 1;
                 }
                 $list [] = $playerInfo;
                 if($rankNum && count($list) >= $rankNum){
                     break;
                 }
             }
         }
         $result = array(
             'list'=>$list,
         );
         if(!$rankNum){
             $myScore = !empty($rankList[$this->uid])?(int)$rankList[$this->uid]:0;
             $result['player'] =array(
                 'score'=>$myScore,
                 'rank'=>$myRank,
                 'player_info'=> M('User_Fight')->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_BOSS),
             );
         }
         return $result;
     }

     //公会单周积分排行榜（分页）
     public function periodScoreSocietyRank($pageCount, $lastIndexRank = 0){
         $period = tt_monday_date_format();
         $mySocietyId = $this->_societyModel->getPlayerSocietyId($this->uid);
         if(empty($mySocietyId)){
             E(Constant_Status::SOCIETY_NOT_JOIN_IN);
         }
         $society = $this->societyRedis->getSocietyInfo($mySocietyId);
         //联盟不存在或者已经解散
         if(empty($society) || empty($society['state'])){
             E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
         }
         $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_SOCIETY_BOSS_PERIOD_SCORE);
         if(empty($staticRankRewardList) ) {
             E(Constant_Status::CONFIG_ERROR);
         }
         $scoreLimits = array();
         $maxRank = $rankMinScore = 0;
         foreach ($staticRankRewardList as $rankReward) {
             $message = Static_Data::getMessageById($rankReward['message_id']);
             $rewardDetail = Static_Data::getRewardDetailInfo($message['reward_detail_id']);
             if($rankReward['max_rank'] > $maxRank) {
                 $maxRank = $rankReward['max_rank'];
             }
             if(!$rankMinScore || $rankReward['limit_num'] < $rankMinScore){
                 $rankMinScore = $rankReward['limit_num'];
             }
             for($i = $rankReward['min_rank']; $i <= $rankReward['max_rank']; $i++) {
                 $rankRewardList[$i] = ['rewards' => $rewardDetail, 'message_id'=>$rankReward['message_id']];
                 if(empty($scoreLimits[$i]) && !empty($rankReward['limit_num'])) {
                     $scoreLimits[$i] = $rankReward['limit_num'];
                 }
             }
         }
         if(empty($maxRank)){
             E(Constant_Status::CONFIG_ERROR);
         }
         $rankList = $this->redis->getSocietyBossPeriodRankList($this->serverId, $period, 0, $maxRank -1, true);
         $list = $rankPlayerList = $playerRankList = [];
         $playerSocietyRank = 0;
         $isLastPage = 1;
         $lastRank = 0;
         foreach ($rankRewardList as $rank => $rankReward) {
             $intScore = $scoreLimits[$rank] ;
             $minScore = $scoreLimits[$rank];
             $currentScore = $rankList ? (int)current($rankList) : 0;
             if($currentScore >= $minScore) {
                 foreach ($rankList as $societyStr => $score) {
                     $playerRankList[$societyStr] = $rank;
                     $rankPlayerList[$rank] = $societyStr;
                     unset($rankList[$societyStr]);
                     if($societyStr == $mySocietyId){
                         $playerSocietyRank = $rank;
                     }
                     break;
                 }
             }
             if($rank <= $lastIndexRank){
                 continue;
             }
             if(count($list) < $pageCount){
                 $list[] = [
                     'score' => $intScore,
                     'rank' => $rank,
                 ];
                 $lastRank = $rank;
             }else{
                 $isLastPage = 0;
             }
         }
         foreach ($list as &$item) {
             $itemSocietyInfo = [];
             if (!empty($rankPlayerList[$item['rank']])) {
                 $rankSocietyId = $rankPlayerList[$item['rank']];
                 //玩家信息列表
                 $itemSocietyInfo = $this->buildSocietyInfo($rankSocietyId);
                 $itemSocietyInfo['rank'] = $item['rank'];
                 $itemSocietyInfo['is_self'] = 0;
                 $societyPeriod = $this->redis->getSocietyBossPeriodInfo($rankSocietyId, $period);
                 $itemSocietyInfo['score'] = !empty($societyPeriod['score'])?$societyPeriod['score']:0;
                 if($rankSocietyId == $mySocietyId){
                     $playerSocietyRank = $item['rank'];
                     $itemSocietyInfo['is_self'] = 1;
                 }
             }
             $item['society_info'] = $itemSocietyInfo;
         }
         $mySocietyPeriod = $this->redis->getSocietyBossPeriodInfo($mySocietyId, $period);
         $result = array(
             'min_score'=>$rankMinScore,
             'rank_list'=>$list,
             'rank_num'=>$maxRank,
             'last_index_id'=>$lastRank,
             'is_last_page'=>$isLastPage,
             'my'=>array(
                 'score'=>!empty($mySocietyPeriod['score'])?(int)$mySocietyPeriod['score']:0,
                 'rank'=>$playerSocietyRank,
                 'society_info'=> $this->buildSocietyInfo($mySocietyId),
             ),
         );
         return $result;
     }

    /**
     * 公会单周排名奖励列表
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function societyPeriodRankReward(){
        $mySocietyId = $this->_societyModel->getPlayerSocietyId($this->uid);
        if(empty($mySocietyId)){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }
        $society = $this->societyRedis->getSocietyInfo($mySocietyId);
        //联盟不存在或者已经解散
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }
        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_SOCIETY_BOSS_PERIOD_SCORE);
        if(empty($staticRankRewardList) ) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $list = array();
        foreach ($staticRankRewardList as $minRank =>$info){
            $message = Static_Data::getMessageById($info['message_id']);
            $rewardDetail = Static_Data::getRewardDetailInfo($message['reward_detail_id']);
            $list[] = array(
                'min_rank'=>$info['min_rank'],
                'max_rank'=>$info['max_rank'],
                'limit_num'=>$info['limit_num'],
                'reward_list' => tt_get_view_rewards($rewardDetail['awards']),
            );
        }
        $result = array(
            'list'=>$list,
        );
        return $result;
    }

     //公会基本信息
     public function buildSocietyInfo($societyId){
         $info = array();
         $societyInfo = $this->societyRedis->getSocietyInfo($societyId);
         if($societyInfo && $societyInfo['state']){
             $info = array(
                 'id'          => $societyInfo['id'],
                 'name'        => $societyInfo['name'],
                 'image_list'  => !empty($societyInfo['image_list']) ? json_decode($societyInfo['image_list'], true) : [],
                 'ability'     => !empty($societyInfo['ability']) ? $societyInfo['ability'] : 0,
                 'level'       => $societyInfo['level'],
                 'num'         => !empty($societyInfo['num']) ? $societyInfo['num'] : 0,
                 'max_num'     => $societyInfo['max_num'],
                 'verify_type' => $societyInfo['verify_type'],
             );
         }
         return $info;
     }

    /**
     * 玩家本周积分下一目标值
     * @return array
     * @throws Exception
     */
    public function periodScorePlayerNextInfo(){
        $period = tt_monday_date_format();
        $playerPeriod = $this->redis->getPlayerSocietyPeriodBoss($this->uid, $period);
        $score = !empty($playerPeriod['score'])?$playerPeriod['score']:0;
        $rewardList = Static_Data::getPointsRewardList(Constant_Param::SOCIETY_BOSS_PERIOD_POINTS_TYPE, $period);
        $nextScore = 0;
        if($rewardList){
            $maxScore = 0;
            foreach ($rewardList as $pointsId){
                $pointsInfo = Static_Data::getPointsRewardInfo($pointsId);
                if($score < $pointsInfo['num']){
                    $nextScore = $pointsInfo['num'];
                    break;
                }
                if($pointsInfo['num'] > $maxScore){
                    $maxScore = $pointsInfo['num'];
                }
            }
        }
        $result = array(
            'player_score'=>$score,
            'next_score'=>$nextScore?$nextScore:$maxScore,
        );
        return $result;
    }


    /**
     * 玩家单周积分奖励列表
     * @return array
     * @throws Exception
     */
    public function playerSocietyBossPeriodScore($flag = 0){
        $list = array();
        $period = tt_monday_date_format();
        $rewardList = Static_Data::getPointsRewardList(Constant_Param::SOCIETY_BOSS_PERIOD_POINTS_TYPE, $period);
        if(empty($rewardList)){
            if($flag){
                return 0;
            }
            E(Constant_Status::CONFIG_ERROR);
        }
        $playerPeriod = $this->redis->getPlayerSocietyPeriodBoss($this->uid, $period);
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
     * 领取玩家公会boss单周积分奖励
     * @param $pointsId
     * @return array
     * @throws Exception
     */
    public function rewardPlayerSocietyBossPeriodScore($pointsId){
        $this->addLock();
        $period = tt_monday_date_format();
        $playerPeriod = $this->redis->getPlayerSocietyPeriodBoss($this->uid, $period);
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
        $this->redis->setPlayerSocietyPeriodBoss($this->uid, $period, array('score_reward'=>json_encode($rewardIds)), self::SOCIETY_BOSS_PERIOD_EXPIRE_SECONDS);
        //更新公会红点
        M('User_Flag')->triggerFlag($this->uid, 'society');
        $result = array(
            'exchange' => $exchangeResult,
        );
        return $result;
    }

    /**
     * 每日击杀目标奖励
     * @return array
     * @throws Exception
     */
    public function societyBossDayTarget($flag = 0){
        $societyId = $this->_societyModel->getPlayerSocietyId($this->uid);
        if(empty($societyId)){
            if($flag){
                return 0;
            }
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }
        $society = $this->societyRedis->getSocietyInfo($societyId);
        //联盟不存在或者已经解散
        if(empty($society) || empty($society['state'])){
            if($flag){
                return 0;
            }
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BOSS_SOCIETY_PARAM, true);
        if(empty($paramData['day_target_title'])){
            if($flag){
                return 0;
            }
            E(Constant_Status::CONFIG_ERROR);
        }
        //今日boss  ||  $societyId
        $today = date("Ymd");
        $dayList = $this->redis->getDailyBossList($societyId, $today);
        $dayLevelList = $this->getDayLevelList($dayList);
        $societyBossLevelList = Static_Data::getSocietyBossLevelList();
        $dayBossList = array();
        $playerDayTarget = $this->redis->getPlayerDayTarget($this->uid, $today);
        foreach ($societyBossLevelList as $npcLevel =>$levelStaticBossId){
            $levelStaticBoss = Static_Data::getBossInfo($levelStaticBossId);
            $rewardDetail = Static_Data::getRewardDetailInfo($levelStaticBoss['kill_reward']);
            $tmp = array(
                'static_boss_id'=>$levelStaticBossId,
                'team_id'=>$levelStaticBoss['team_id'],
                'name'=>$levelStaticBoss['name'],
                'reward_list' => tt_get_view_rewards($rewardDetail['awards']),
                'is_receive'=>!empty($playerDayTarget[$levelStaticBossId])?1:0,
                'title'=>$paramData['day_target_title'],
            );
            $tmp['can_receive'] = $tmp['is_receive']?1:0;
            if(empty($tmp['is_receive']) && isset($dayLevelList[$npcLevel])){
                $levelGameBoss = $this->bossRedis->getBossInfo($dayLevelList[$npcLevel]);
                if($levelGameBoss['state'] == Model_User_Boss::BOSS_STATE_DEAD){
                    $tmp['can_receive'] = 1;
                }
            }
            if($tmp['can_receive'] && !$tmp['is_receive'] && $flag){
                return 1;
            }
            $dayBossList[] = $tmp;
        }
        if($flag){
            return 0;
        }
        $result = array(
            'list'=>$dayBossList,
        );
        return $result;
    }

    /**
     * 领取每日击杀目标奖励
     * @param $staticBossId
     * @return array
     * @throws Exception
     */
    public function receiveSocietyBossDayTarget($staticBossId){
        $this->addLock();
        $today = date("Ymd");
        $playerDayTarget = $this->redis->getPlayerDayTarget($this->uid, $today);
        //奖励已领取
        if(!empty($playerDayTarget[$staticBossId])){
            E(Constant_Status::PEV_MATCH_POINTS_REWARDED);
        }
        $staticBoss = Static_Data::getBossInfo($staticBossId);
        if(empty($staticBoss['state']) && $staticBoss['type'] != Model_User_Boss::BOSS_TYPE_SOCIETY || empty($staticBoss['kill_reward'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $societyId = $this->_societyModel->getPlayerSocietyId($this->uid);
        if(empty($societyId)){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }
        $society = $this->societyRedis->getSocietyInfo($societyId);
        //联盟不存在或者已经解散
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }
        $dayList = $this->redis->getDailyBossList($societyId, $today);
        if(empty($dayList)){
            E(Constant_Status::PARAM_ERROR);
        }
        $exchange = array();
        foreach ($dayList as $gameBossId =>$staticBossLevel){
            $gameBossInfo = $this->bossRedis->getBossInfo($gameBossId);
            if($gameBossInfo['boss_id'] == $staticBossId && $gameBossInfo['state'] == Model_User_Boss::BOSS_STATE_DEAD){
                $staticRewardDetail = Static_Data::getRewardDetailInfo($staticBoss['kill_reward']);
                tt_reward_to_exchange($staticRewardDetail['awards'], $exchange);
                break;
            }
        }
        //不满足领奖条件
        if(empty($exchange)){
            E(Constant_Status::REWARD_CONDITION_NUM_NOT_ENOUGH);
        }
        $exchangeResult = M('User_Player')->exchange($exchange);
        //保存领奖id
        $this->redis->setPlayerDayTarget($this->uid, $today, array($staticBossId=>$societyId), self::SOCIETY_BOSS_EXPIRE_SECONDS);
        //更新公会红点
        M('User_Flag')->triggerFlag($this->uid, 'society');
        $result = array(
            'exchange' => $exchangeResult,
        );
        return $result;
    }

    /**
     * 结算单周公会BOSS排名奖励
     * @return bool
     * @throws Exception
     */
    public function cronFinishPeriodSocietyBoss(){
        //结算上一周
        $period =  tt_monday_date_format(-1);
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BOSS_SOCIETY_PARAM, true);
        //玩家单周最低积分
        if(empty($paramData['player_period_min_score'])){
            return false;
        }
        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_SOCIETY_BOSS_PERIOD_SCORE);
        if(empty($staticRankRewardList) ) {
            return false;
        }
        $scoreLimits = array();
        $maxRank = 0;
        foreach ($staticRankRewardList as $rankReward) {
            $message = Static_Data::getMessageById($rankReward['message_id']);
            $rewardDetail = Static_Data::getRewardDetailInfo($message['reward_detail_id']);
            if($rankReward['max_rank'] > $maxRank) {
                $maxRank = $rankReward['max_rank'];
            }
            for($i = $rankReward['min_rank']; $i <= $rankReward['max_rank']; $i++) {
                $rankRewardList[$i] = ['rewards' => $rewardDetail, 'message_id'=>$rankReward['message_id']];
                if(empty($scoreLimits[$i]) && !empty($rankReward['limit_num'])) {
                    $scoreLimits[$i] = $rankReward['limit_num'];
                }
            }
        }
        if(empty($maxRank) || empty($rankRewardList)){
            return false;
        }

        $openServerList = Static_Data::getOpenServerList();
        if(empty($openServerList)){
            return false;
        }
        foreach ($openServerList as $openServer) {
            $serverId = $openServer['id'];
            $rankList = $this->redis->getSocietyBossPeriodRankList($serverId, $period, 0, $maxRank -1, true);
            if(empty($rankList)){
                continue;
            }
            $list = $rankPlayerList = $playerRankList = [];
            foreach ($rankRewardList as $rank => $rankReward) {
                $intScore = $scoreLimits[$rank] ;
                $minScore = $scoreLimits[$rank];
                $currentScore = $rankList ? (int)current($rankList) : 0;
                if($currentScore >= $minScore) {
                    $intScore = $currentScore;
                    foreach ($rankList as $playerStr => $score) {
                        $playerRankList[$playerStr] = $rank;
                        $rankPlayerList[$rank] = $playerStr;
                        unset($rankList[$playerStr]);
                        break;
                    }
                }
            }
            if(empty($playerRankList) || empty($rankPlayerList)){
                continue;
            }
            $lockKey = tt_create_rkey(array('CRON_FINISH_SERVER_PERIOD_SOCIETY_BOSS_LOCK', $period, $serverId));
            $lockRes = $this->addLock($lockKey,  86400 * 8, false);
            if(!$lockRes){
                continue;
            }
            $nowTime = tt_time();
            foreach ($rankPlayerList as $finalRank=>$rankSocietyId){
                Redis()->clear();
                //玩家信息列表
                $societyBossPeriod = $this->redis->getSocietyBossPeriodInfo($rankSocietyId, $period);
                if(!empty($societyBossPeriod['finish_time']) || !empty($societyBossPeriod['finish_rank'])){
                    continue;
                }
                if(empty($societyBossPeriod['score']) || empty($scoreLimits[$finalRank]) || $societyBossPeriod['score'] < $scoreLimits[$finalRank]){
                    continue;
                }
                if(empty($playerRankList[$rankSocietyId]) || $playerRankList[$rankSocietyId] != $finalRank){
                    continue;
                }
                //	结算时，联盟中当前的成员给与邮件发放
                //	结算时，联盟成员本周联盟boss人气＞100，给与发奖，不足不发奖
                //	结算时，非联盟成员，不发奖
                //	如联盟解散，则玩家无法获得该奖励
                if(!empty($rankRewardList[$finalRank]['message_id'])){
                    $message = Static_Data::getMessageById($rankRewardList[$finalRank]['message_id']);
                    //给公会成员发送奖励邮件
                    //所有玩家列表
                    $rankSociety = $this->societyRedis->getSocietyInfo($rankSocietyId);
                    //已解散
                    if(empty($rankSociety) || empty($rankSociety['state'])){
                        continue;
                    }
                    $idList = $this->societyRedis->getSocietyPlayerList($rankSocietyId);
                    if($idList){
                        foreach ($idList as $playerSocietyId){
                            Redis()->clear();
                            $playerSocietyInfo = $this->societyRedis->getPlayerSocietyInfo($playerSocietyId);
                            if(!$playerSocietyInfo || $playerSocietyInfo['state'] != Model_User_Society::STATE_NORMAL || empty($playerSocietyInfo['player_id'])){
                                continue;
                            }
                            //结算时，联盟成员本周联盟boss人气＞100，给与发奖，不足不发奖
                            $playerPeriod = $this->redis->getPlayerSocietyPeriodBoss($playerSocietyInfo['player_id'], $period);
                            if(empty($playerPeriod['score']) || $playerPeriod['score'] < $paramData['player_period_min_score']){
                                continue;
                            }
                            $this->setPlayerId($playerSocietyInfo['player_id']);
                            M('User_Message')->createPlayerMessage($message, array($finalRank));
                            Redis()->commitMulti();
                        }
                    }
                    //结算时间
                    $this->redis->setSocietyBossPeriodInfo($rankSocietyId, $period, array('finish_time'=>$nowTime, 'finish_rank'=>$finalRank), self::SOCIETY_BOSS_PERIOD_EXPIRE_SECONDS);
                    Redis()->commitMulti();
                }
            }
        }
        return true;
    }

    /**
     * 公会boss红点
     * @param $societyId
     * @return int
     * @throws Exception
     */
    public function getSocietyBossFlag($societyId){
        $playerFlag = 0;
        $today = date("Ymd");
        $todayTime = strtotime($today);
        $dateH = date("G");
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BOSS_SOCIETY_PARAM, true);
        if($dateH >= $paramData['start_hour'] && $dateH < $paramData['end_hour']){
            //有新BOSS刷新出来了
            $lastCheckTime = Redis("Player")->getPlayerCheckTime($this->uid, 'society_boss');
            $lastBossId = $this->redis->getSocaityLastBossId($societyId, $today);
            if($lastBossId){
                $currBossInfo = $this->bossRedis->getBossInfo($lastBossId, array('create_time', 'state'));
                if($lastCheckTime < $currBossInfo['create_time'] && $currBossInfo['state'] == Model_User_Boss::BOSS_STATE_ALIVE){
                    $playerFlag = 1;
                }
            }
            //剩余免费次数 >0
            if(empty($playerFlag)){
                $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('society_boss_free_time', 'society_boss_free_left'));
                if(empty($playerExtra['society_boss_free_time'])){
                    $playerExtra['society_boss_free_time'] = 0;
                }
                if($playerExtra['society_boss_free_time'] < $todayTime || ($playerExtra['society_boss_free_time'] >= $todayTime && !empty($playerExtra['society_boss_free_left']))){
                    $playerFlag = 1;
                }
            }
        }
        //玩家单周积分奖励
        if(empty($playerFlag)){
            $playerFlag = $this->playerSocietyBossPeriodScore(1);
        }
        //玩家单日击杀目标奖励
        if(empty($playerFlag)){
            $playerFlag = $this->societyBossDayTarget(1);
        }
        if($playerFlag){
            return 1;
        }
        return 0;
    }
}
