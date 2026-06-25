<?php
//人气boss
class Model_User_BossMood extends Model_User_Base {
    private $redis;

    public function __construct(){
        parent::__construct();
        $this->redis = Redis('BossMood');
    }


    /**
     * [bossMoodList 人气boss列表]
     * @return array
     * @throws Exception
     * @Time: 2025/1/13   14:52
     */
    public function bossMoodList(){
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_BOSS_MOOD)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $week = date('N');

        $result = [];
        $bossIds = Static_Data::getBossMoodList();
        //周1-6显示前6个，周日显示1-5+7
        foreach ($bossIds as $bossId){
            $bossRow = Static_Data::getBossMood($bossId);
            if($bossRow['week'] <= 5){
                $result[] = $bossRow;
            }else if($bossRow['week']==6 && $week != 7){
                $result[] = $bossRow;
            }else if($bossRow['week']==7 && $week == 7){
                $result[] = $bossRow;
            }
        }
        return ['list'=>$result];
    }

    /**
     * [bossMoodInfo 人气boss详情]
     * @param $bossId
     * @Time: 2025/1/15   14:30
     */
    public function bossMoodInfo($bossId){
        $bossRow = Static_Data::getBossMood($bossId);
        if(empty($bossRow)){
            E(Constant_Status::PARAM_ERROR);
        }
        $bossRow['types'] = json_decode($bossRow['types'], true);

        list($allNum, $leaveNum, $fightCost) = $this->moodCountNum();

        //格式化奖励
        $bossRow['reward_info'] = $this->showDropReward($bossRow['reward_detail_id']);
        //NPC阵容信息
        $cardModel = M('User_Lineup');
        //获取玩家的debuff模式,处理NPC战力
        $npcLineupInfo = $cardModel->getNPCLineup($bossRow['npc_id'], [], $bossRow['npc_float_attr_num']);

        return [
            'boss_info' => $bossRow,
            'npc_lineup_info'=>$npcLineupInfo,
            'all_num' => $allNum,
            'leave_num' => $leaveNum,
            'fight_cost' => $fightCost
        ];
    }

    /**
     * [bossMoodFight 战斗]
     * @param $bossId
     * @Time: 2025/1/15   15:53
     */
    public function bossMoodFight($bossId){
        $this->addLock();
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_BOSS_MOOD)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $bossRow = Static_Data::getBossMood($bossId);
        if(empty($bossRow)){
            E(Constant_Status::BOSS_MOOD_NOT_EXIST);
        }
        $week = date('N');
        if($week != $bossRow['week']){//非当日boss
            E(Constant_Status::CP_CARD_PEV_BOSS_FRESH);
        }

        //是否有次数
        list(, $leaveNum, $fightCost) = $this->moodCountNum();
        if($leaveNum <= 0){
            E(Constant_Status::STAGE_TRAIN_FIGHT_NUM_NOT_ENOUGH);
        }

        $scoreList = Static_Data::getBossMoodScoreList();

        //阵容
        $lineupId = M('User_Lineup')->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_STAGE);
        if(empty($lineupId)){
            E(Constant_Status::LINEUP_NOT_EXIST);
        }

        //检测阵容是否完整
        M('User_Lineup')->checkLineup(Model_User_Lineup::LINEUP_TYPE_STAGE);

        /** @var Model_User_Fight $fightModel */
        $fightModel = M('User_Fight');
        $staticNpcInfo = Static_Data::getNpcInfo($bossRow['npc_id']);
        $showHost = $fightModel->showNpcInfo($bossRow['npc_id'], $staticNpcInfo['team_id'], ['float_attr_num' => $bossRow['npc_float_attr_num']]);

        $showGuest = M("User_Fight")->getShowPlayerInfo($this->uid, $lineupId);
        //战斗
        $protectInfo = array();
        $fightResult = $fightModel->fight(Model_User_Fight::FIGHT_TYPE_BOSS_MOOD, 0, [0, $bossRow['npc_id']], [$lineupId, 0], $showHost, $showGuest, false, 0, $protectInfo);
        //战斗失败
        if (!isset($fightResult['status']) || $fightResult['status'] != 1){
            E(Constant_Status::FIGHT_FAIL);
        }
        $matchInfo = array(
            'report_id'     => $fightResult['match_live']['report_id'],
            'host_score'    => $fightResult['match_live']['host_score'],
            'guest_score'   => $fightResult['match_live']['guest_score'],
            'host_ability'  => $fightResult['host_team']['show_team']['team_ability'],
            'guest_ability' => $fightResult['guest_team']['show_team']['team_ability'],
            'host_player'   => $showHost,
            'guest_player'  => $showGuest,
        );

        $playerScore = 0;
        //是否获胜
        $isWin = ($fightResult['match_live']['guest_score'] > $fightResult['match_live']['host_score']) ? 1 : 0;
        $exchangeRes = [];
        $now = tt_time();
        $typeScore = [];
        $reputationAdd=$workerAdd=$bonusAdd=$vipAdd = 0;
        $exchange = array();
        //扣费用
        if(!empty($fightCost)){
            tt_cost_to_exchange([$fightCost], $exchange);
        }
        if ($isWin){
            $types = [];
            if(!empty($bossRow['types'])){
                $types = json_decode($bossRow['types'], true);
            }

            $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BOSS_MOOD2, true);
            $amend = $config['amend']??0;
            //计算分数
            if(!empty($types)){
                foreach ($types as $type){
                    $typeScore[$type] = 0;
                    switch ($type){
                        case 1://三分命中数
                            $score = (int)$fightResult['guest_team']['thht'];
                            break;
                        case 2://两分命中数
                            $score = (int)$fightResult['guest_team']['twht'];
                            break;
                        case 3://封盖
                            $score = (int)$fightResult['guest_team']['bt'];
                            break;
                        case 4://助攻
                            $score = (int)$fightResult['guest_team']['at'];
                            break;
                        case 5://抢断
                            $score = (int)$fightResult['guest_team']['st'];
                            break;
                        case 6://比分分差
                            $score = $matchInfo['guest_score'] - $matchInfo['host_score'];
                            break;
                        default:
                            $score = 0;
                            break;
                    }
                    $typeScore[$type] = $score;
                }
                $allScore = array_sum($typeScore);
                //获得奖励数量
                $dropNum = 0;

                //获取声望加成
                $bossScoreAdd = 0;

                //获得工作人员加成
                $workerAdd = 0;

                //获取球队训练室加成
                $bonusAdd = 0;

                //vip加成
                $vipConfig = Static_Data::getVipPrivilegeInfo(Model_User_VipPrivilege::VIP_TYPE_BOSS_MOOD);
                $playerInfo = M('User_Player')->getPlayerInfo(['vip']);
                $playerVip = (int)$playerInfo['vip'];
                $vipAdd = $vipConfig['vip'.$playerVip]??0;

                //分值算法：所有类型之和 * 修正系数 * (1 + 声望系数 + ....)
                $playerScore = ($allScore * $amend) * (1 + $bossScoreAdd + $workerAdd + $bonusAdd + $vipAdd);
                foreach ($scoreList as $scoreRow){
                    if($playerScore >= $scoreRow['score']){
                        $dropNum += $scoreRow['drop_num'];
                    }
                }
                //发放奖励
                if(!empty($dropNum)){
                    $rewardRow = Static_Data::getRewardDetailInfo($bossRow['reward_detail_id']);
                    tt_reward_to_exchange($rewardRow['awards'], $exchange, $dropNum);
                }

                $playerScore = (int)$playerScore;

                //榜单
                $rankScore = $playerScore + tt_rank_decimal($now);
                $playerRankScore = $this->redis->getPlayerBossMoodRank($this->serverId, date('Ymd'), $this->uid);
                $this->redis->savePlayerBossMoodRank($this->serverId, date('Ymd'), $this->uid, $rankScore+$playerRankScore);
                //分值
                $this->redis->incrPlayerBossMood($this->uid, date('Ymd'), $playerScore, 'score');
            }
            //发奖励
            $exchangeRes = M('User_Player')->exchange($exchange);

            //触发红点
            M('User_Flag')->triggerFlag($this->uid, 'bossMood');
        }

        //保存记录
        $this->redis->savePlayerBossMood($this->uid, date('Ymd'), ['create_time'=>$now], $this->playerExpireTime);
        $this->redis->incrPlayerBossMood($this->uid, date('Ymd'), 1, 'num');

        //挑战日志
        M('Common_Tracer')->trace(Model_Common_Tracer::BOSS_MOOD_FIGHT, $this->uid, $bossId, 0, array($isWin ?? 0));

        //人气挑战累积X次
        M('Common_Tracer')->activity(array(
            Constant_Param::ACTIVITY_BOSS_MOOD_FIGHT_TIMES => 1,
        ), $this->uid, $now);


        return array(
            'exchange'   => $exchangeRes,
            'match_info' => $matchInfo,
            'fight' =>$protectInfo,
            'score_list' => $scoreList,
            'type_score' => $typeScore,
            'player_score' => $playerScore,
            'reputation_add' => $reputationAdd,
            'worker_add' => $workerAdd,
            'bonus_add' => $bonusAdd,
            'vip_add' => $vipAdd,
        );
    }

    /**
     * [bossMoodRankList 榜单列表]
     * @Time: 2025/1/15   18:10
     */
    public function bossMoodRankList($period=0){
        if(empty($period)){
            $period = date('Ymd');
        }

        $week = date('N', strtotime($period));
        $rankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_BOSS_MOOD[$week]);
        if(empty($rankRewardList)) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $minScore = min(array_column($rankRewardList, 'limit_num'));
        $end = max(array_keys($rankRewardList));
        $rankNum = $rankRewardList[$end]['max_rank']-1;
        //玩家排行
        $rankList = $this->redis->getPlayerBossMoodRankList($this->serverId, $period, $rankNum);
        $rank = 0;
        $myRank = [];
        $resultRankList = [];
        if(!empty($rankList)){
            foreach ($rankList as $playerId => $score){
                $rank++;
                $score = (int)$score;
                if($score < $minScore){
                    continue;
                }
                $playerInfo = M('User_Fight')->showPlayerInfo($playerId, Model_User_Lineup::LINEUP_TYPE_STAGE);
                $playerInfo['max_score'] = $score;
                $playerInfo['rank'] = $rank;
                if($playerId == $this->uid){
                    $myRank = $playerInfo;
                }
                $resultRankList[] = $playerInfo;
            }
        }

        if(empty($myRank)) {
            $playerInfo = M('User_Fight')->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_STAGE);
            $playerBossMoodInfo = $this->redis->getPlayerBossMoodInfo($this->uid, $period, array('score'));
            $playerInfo['max_score'] = (int)$playerBossMoodInfo['score'];
            $playerInfo['rank'] = 0;
            $myRank = $playerInfo;
        }
        $result = array(
            'list' => $resultRankList,
            'my_rank' => $myRank,
            'min_score' => $minScore
        );
        return $result;
    }

    /**
     * [bossMoodRankRewardList 榜单奖励列表]
     * @Time: 2025/1/16   15:13
     */
    public function bossMoodRankRewardList(){
        $period = date('Ymd', strtotime('-1 day'));
        $week = date('N', strtotime('-1 day'));
        //榜单奖励列表
        $rankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_BOSS_MOOD[$week]);
        foreach ($rankRewardList as &$rankRewardRow){
            $rewardRow = Static_Data::getRewardDetailInfo($rankRewardRow['reward_detail_id']);
            $rankRewardRow['reward_info'] = tt_get_view_rewards($rewardRow['awards']);
        }
        //昨日我的排名
        $rankList = $this->bossMoodRankList($period);

        return ['list'=>array_values($rankRewardList), 'yesterday_rank'=>$rankList['my_rank']['rank']];
    }

    /**
     * [cronBossMoodRankReward 排行榜发奖]
     * @Time: 2025/1/16   13:40
     */
    public function cronBossMoodRankReward(){
        //昨日榜单
        $batchNo = date('Ymd', strtotime('-1 day'));
        $week = date('N', strtotime('-1 day'));
        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_BOSS_MOOD[$week]);

        if(empty($staticRankRewardList)) {
            return true;
        }

        list($rankRewardList, $messageList, $scoreLimits, $baseMessageId) = M('User_Rank')->getRankRewardList($staticRankRewardList);

        $serverList = Static_Data::getOpenServerList(0);
        foreach ($serverList as $serverInfo) {
            //当天只能执行一次,加锁处理
            $lockKey = tt_create_rkey(['LOCK_BOSS_MOOD_RANK_REWARD', $serverInfo['id'], $batchNo]);
            $lockResult = $this->addLock($lockKey, 86400 * 2, false);
            if(!$lockResult) {
                continue;
            }
            $rank = 0;
            $rankList = $this->redis->getPlayerBossMoodRankList($serverInfo['id'], $batchNo);
            foreach ($rankList as $playerId => $score) {
                //玩家已有的值
                $intScore = (int)$score;
                $rank ++;
                //对应名次的限制条件
                $rankLimitNum = !empty($scoreLimits[$rank]) ? $scoreLimits[$rank] : 0;
                if(empty($rankLimitNum)){
                    continue;
                }
                //上榜的玩家才有额外奖励(并且积分要大于系统配置的限制次数)
                if ($intScore >= $rankLimitNum){
                    M('User_Message')->setPlayerId($playerId);
                    $messageIds = [$rankRewardList[$rank]];
                    if ($baseMessageId) {
                        $messageIds[] = $baseMessageId;
                    }
                    foreach ($messageIds as $messageId) {
                        $message = $messageList[$messageId];
                        //发送邮件
                        M('User_Message')->createPlayerMessage($message);
                        Redis()->commitMulti();
                    }
                }
            }
        }
        Redis()->commitMulti();
        return true;
    }

    /**
     * [moodCountNum 计算剩余次数]
     * @Time: 2025/1/15   15:19
     */
    private function moodCountNum(){
        //总挑战次数
        $vipConfig = Static_Data::getVipPrivilegeInfo(Model_User_VipPrivilege::VIP_TYPE_BOSS_MOOD_NUM);
        $playerInfo = M('User_Player')->getPlayerInfo(['vip']);
        $playerVip = (int)$playerInfo['vip'];
        $vipNum = $vipConfig['vip'.$playerVip]??5;
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BOSS_MOOD2, true);
        $num = 0;
        if(!empty($config['fight_day_num'])){
            $num = count($config['fight_day_num']);
        }
        if($num > $vipNum){
            $num = $vipNum;
        }

        //获取已挑战的次数
        $playerMoodInfo = $this->redis->getPlayerBossMoodInfo($this->uid, date('Ymd'), ['num']);
        $leaveNum = $num - (int)$playerMoodInfo['num'];
        $fightCost = $config['fight_day_num'][(int)$playerMoodInfo['num']+1]??[];
        if($leaveNum <= 0){
            $leaveNum = 0;
            $fightCost = [];
        }


        //总次数，剩余次数,费用
        return [$num, $leaveNum, $fightCost];
    }


    /**
     * [showDropReward 奖励转换]
     * @param $rewardDetailId
     * @Time: 2025/1/14   20:48
     */
    private function showDropReward($rewardDetailId){
        $result = [];
        if(empty($rewardDetailId)){
            return $result;
        }
        $rewardRow = Static_Data::getRewardDetailInfo($rewardDetailId);
        foreach ($rewardRow['awards'] as $award){
            if($award[0] == 100){
                $itemRow = Static_Data::getItemInfo($award[1]);
                if($itemRow['type'] == Constant_Param::ITEM_TYPE_TREASURE_AUTO){
                    $drops = explode('|', $itemRow['drop_ids']);
                    $drop = $drops[0];
                    $ary = explode(':', $drop);
                    $dropBases = Static_Data::getDropBases($ary[0]);
                    foreach ($dropBases as $dropBase){
                        $award = [$dropBase['award_type'], $dropBase['award_id'], $dropBase['award_num']];
                        $result[] = tt_get_view_reward($award);
                    }
                }
            }else{
                $result[] = tt_get_view_reward([$award]);
            }
        }
        return $result;
    }

    /*
     * 红点
     */
    public function queueBossMood(){
        $flagList = ['boss_mood'=>[
            'leave_num' => 0,//剩余次数
        ]];
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_BOSS_MOOD)) {
            return  $flagList;
        }

        list(, $leaveNum, $fightCost) = $this->moodCountNum();
        if($leaveNum > 0 && empty($fightCost)){
            $flagList['boss_mood']['leave_num'] = 1;
        }

        M('User_Flag')->setPlayerFlag($flagList);
        return $flagList;
    }

}
