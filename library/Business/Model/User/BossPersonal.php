<?php
//个人boss
class Model_User_BossPersonal extends Model_User_Base {
    
    private $redis;

    public function __construct(){
        parent::__construct();
        $this->redis = Redis('BossPersonal');
    }
    //boss类型
    const BOSS_TYPE = [0];
    //前端显示个数
    const PAGE_NUM = 6;

    /**
     * [personalList 个人boss列表]
     * @return array
     * @throws Exception
     * @Time: 2025/1/13   14:52
     */
    public function personalList(){
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_BOSS_PERSONAL)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $bossIds = Static_Data::getBossPersonalList(self::BOSS_TYPE[0]);
        //剩余扫荡信息
        list($leaveNum, $sweptCost, $allNum) = $this->sweptInfo();
        if(!empty($sweptCost)){
            $sweptCost = tt_get_view_rewards([$sweptCost]);
        }

        //玩家boss信息
        $playerBossPersonalInfo = $this->redis->getPlayerBossPersonal($this->uid, ['last_boss_id']);
        $playerLastBossId = (int)$playerBossPersonalInfo['last_boss_id'];
        if(empty($playerLastBossId)){
            $playerLastBossId = $bossIds[0];
        }

        $lastBossId = end($bossIds);
        $lastBossRow = Static_Data::getBossPersonalRow($lastBossId);

        $staticBossRow = Static_Data::getBossPersonalRow($playerLastBossId);
        $playerBossIndex = $staticBossRow['index']??0;
        $playerBossIndex += 1;
        $idx = 1;
        $pre = 2;
        $result = [];
        foreach ($bossIds as $bossId){
            $bossRow = Static_Data::getBossPersonalRow($bossId);
            if(empty($bossRow['state'])){
                continue;
            }
            if($lastBossRow['index'] < $bossRow['index']+6) {
                $pre = 6;
            }

            if($playerBossIndex > $bossRow['index']+$pre) {
                continue;
            }
            if($idx > self::PAGE_NUM) {
                break;
            }
            //is_current == 1 已通过 2 要挑战 3未通关
            $bossRow['is_current'] = 3;
            if($bossId <= $playerLastBossId) {
                $bossRow['is_current'] = 1;
            }

            if(empty($playerBossPersonalInfo['last_boss_id'])){
                if($bossId == $playerLastBossId){
                    $bossRow['is_current'] = 2;
                }
            }else{
                if($playerBossIndex == $bossRow['index']){
                    $bossRow['is_current'] = 2;
                }
            }

            $rewardRow = Static_Data::getRewardDetailInfo($bossRow['first_reward_detail_id']);
            $bossRow['first_reward_info'] = tt_get_view_rewards($rewardRow['awards']);
            $rewardRow = Static_Data::getRewardDetailInfo($bossRow['swept_reward_detail_id']);
            $bossRow['swept_reward_info'] = tt_get_view_rewards($rewardRow['awards']);
            $result[] = $bossRow;
            $idx ++;
        }

        //查看boss时的球队等级
        $playerLevel = M('User_Player')->getPlayerInfo(['level'])['level'] ?? 0;
        Redis('Flag')->setPlayerFlagTime($this->uid, ['player_level'=>$playerLevel], $this->playerExpireTime);
        

        // $flagList = $this->queueBoxerBossPersonal();
        return ['list' => $result, 'can_num'=>$leaveNum, 'all_num'=>$allNum,'swept_cost'=>$sweptCost];
    }

    /**
     * [personalNpcList NPC]
     * @param $bossId
     * @return array
     * @throws Exception
     * @Time: 2025/1/14   13:18
     */
    public function personalNpcList($bossId){
        $bossRow = Static_Data::getBossPersonalRow($bossId);
        if(empty($bossRow['state'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        //获取玩家的debuff模式,处理NPC战力
        $buffList = array();
        //获取玩法属性buff列表
        /*$buffIds = $this->getPlayerTowerBuffList($this->uid);

        if(!empty($buffIds)) {
            foreach ($buffIds as $buffId) {
                $staticBuffInfo = Static_Data::getBoxerBuffInfo($buffId);
                if(empty($staticBuffInfo['is_debuff'])) {
                    continue;
                }
                $buffList[] = $staticBuffInfo;
            }
        }*/
        //获取npc阵容信息
        $npcLineupInfo = M('User_Lineup')->getNPCLineup($bossRow['npc_id'], $buffList, $bossRow['npc_float_attr_num']);

        return array(
            'npc_lineup_info' => $npcLineupInfo,
            'boss_info' => $bossRow,
        );
    }

    /**
     * [personalFight 战斗]
     * @param $bossId
     * @Time: 2025/1/14   14:14
     */
    public function personalFight($bossId){
        $this->addLock();
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_BOSS_PERSONAL)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $bossRow = Static_Data::getBossPersonalRow($bossId);
        if(empty($bossRow['state'])) {
            E(Constant_Status::PARAM_ERROR);
        }

       
        $playerLevel = M('User_Player')->getPlayerInfo(['level'])['level'] ?? 0;
        if((int)$playerLevel < $bossRow['limit_level']) {
            E(Constant_Status::SOCIETY_UNDER_MIN_LEVEL_CANNOT_CREATE);
        }

        //获取玩家boss信息
        $playerBossPersonalInfo = $this->redis->getPlayerBossPersonal($this->uid, ['last_boss_id']);
        $playerLastBossId = (int)$playerBossPersonalInfo['last_boss_id'];
        $playerBossInfo = Static_Data::getBossPersonalRow($playerLastBossId);
        $playerBoxerIndex = $playerBossInfo['index']??0;
        if($playerBoxerIndex+1 != $bossRow['index']){//是否是下一个boss
            E(Constant_Status::PARAM_ERROR);
        }

        //阵容
        $lineupId = M('User_Lineup')->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);
        if(empty($lineupId)){
            E(Constant_Status::LINEUP_NOT_EXIST);
        }

        //检测阵容是否完整
        M('User_Lineup')->checkLineup(Model_User_Lineup::LINEUP_TYPE_SEASON);

        /** @var Model_User_Fight $fightModel */
        $fightModel = M('User_Fight');
        $staticNpcInfo = Static_Data::getNpcInfo($bossRow['npc_id']);
        $showHost = $fightModel->showNpcInfo($bossRow['npc_id'], $staticNpcInfo['team_id'], ['float_attr_num' => $bossRow['npc_float_attr_num']]);

        $showGuest = M("User_Fight")->showPlayerInfo($this->uid,Model_User_Lineup::LINEUP_TYPE_SEASON);
        //战斗
        $fightResult = $fightModel->fight(Model_User_Fight::FIGHT_TYPE_BOSS_PERSONAL, 0, [0, $bossRow['npc_id']], [$lineupId, 0], $showHost, $showGuest);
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

        //是否获胜
        $isWin = ($fightResult['match_live']['guest_score'] > $fightResult['match_live']['host_score']) ? 1 : 0;
        $exchangeRes = array();
        $now = tt_time();
        if ($isWin){
            $exchange = array();
            //关卡奖励
            if (!empty($bossRow['first_reward_detail_id'])){
                $reward =  Static_Data::getRewardDetailInfo($bossRow['first_reward_detail_id']);
                if(isset($reward['awards']) && $reward['awards']) {
                    tt_reward_to_exchange($reward['awards'], $exchange);
                }
            }
            //挑战记录
            $this->redis->savePlayerBossPersonal($this->uid, ['last_boss_id'=>$bossId, 'create_time'=>$now], $this->playerExpireTime);
            //发奖励
            $exchangeRes = M('User_Player')->exchange($exchange);

            M('Common_Tracer')->activity([
                Constant_Param::ACTIVITY_PERSONAL_BOSS_STAGE => 1,
            ], $this->uid, tt_time(), [
                Constant_Param::ACTIVITY_PERSONAL_BOSS_STAGE => $bossId,
            ]);

            //个人BOSS挑战次数
            M('Common_Tracer')->activity(array(
                Constant_Param::ACTIVITY_PERSONAL_BOSS_TIMES => 1,
            ), $this->uid, tt_time());

            //触发红点
            M('User_Flag')->triggerFlag($this->uid, 'bossPersonal');
        }
        //挑战日志
        M('Common_Tracer')->trace(Model_Common_Tracer::BOSS_PERSONAL_FIGHT, $this->uid, $bossId, 0,array($isWin ?? 0));

        return array(
            'exchange'   => $exchangeRes,
            'match_info' => $matchInfo,
        );
    }

    /**
     * [personalSwept 扫荡]
     * @param $bossId
     * @Time: 2025/1/14   14:51
     */
    public function personalSwept($bossId){
        $this->addLock();
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_BOSS_PERSONAL)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $bossRow = Static_Data::getBossPersonalRow($bossId);
        if(empty($bossRow['state'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $now = tt_time();

        //获取玩家boss信息
        $playerBossPersonalInfo = $this->redis->getPlayerBossPersonal($this->uid, ['last_boss_id']);
        $playerLastBossId = (int)$playerBossPersonalInfo['last_boss_id'];
        $playerBossInfo = Static_Data::getBossPersonalRow($playerLastBossId);
        $playerBossIndex = $playerBossInfo['index']??0;
        if($playerBossIndex != $bossRow['index']){
            E(Constant_Status::PARAM_ERROR);
        }

        $exchange = [];
        //扫荡剩余信息
        list($leaveNum, $sweptCost) = $this->sweptInfo();
        if($leaveNum <= 0){
            E(Constant_Status::BOSS_PERSONAL_FIGHT_NUM_LESS);
        }
        if(!empty($sweptCost)){//扣除消耗资源
            tt_cost_to_exchange([$sweptCost], $exchange);
        }
        $playerBossPersonalPeriodInfo = $this->redis->getPlayerBossPersonalPeriod($this->uid, date('Ymd'), ['swept_boss_id']);

        //记录扫荡
        if($playerBossPersonalPeriodInfo['swept_boss_id'] != $bossId){
            $this->redis->savePlayerBossPersonalPeriod($this->uid, date('Ymd'), ['swept_boss_id'=>$bossId, 'create_time'=>$now], $this->playerExpireTime);
        }
        $this->redis->incrPlayerBossPersonalPeriod($this->uid, date('Ymd'), 1, $this->playerExpireTime);

        //发放奖励
        //扫荡奖励
        if(!empty($bossRow['swept_reward_detail_id'])){
            $rewardRow = Static_Data::getRewardDetailInfo($bossRow['swept_reward_detail_id']);
            tt_reward_to_exchange($rewardRow['awards'], $exchange);
        }

        M('Common_Tracer')->activity([
                Constant_Param::ACTIVITY_PERSONAL_BOSS_STAGE => 1,
            ], $this->uid, tt_time(), [
                Constant_Param::ACTIVITY_PERSONAL_BOSS_STAGE => $bossId,
            ]);

        //个人BOSS挑战次数
        M('Common_Tracer')->activity(array(
            Constant_Param::ACTIVITY_PERSONAL_BOSS_TIMES => 1,
        ), $this->uid, time: tt_time());

        //触发红点
        M('User_Flag')->triggerFlag($this->uid, 'bossPersonal');
        $resultExchange = M('User_Player')->exchange($exchange);
        return ['exchange'=>$resultExchange];
    }

    /**
     * [sweptInfo 剩余扫荡次数信息]
     * @Time: 2025/1/14   15:13
     */
    private function sweptInfo(){
        //vip挑战次数
        $vipConfig = Static_Data::getVipPrivilegeInfo(Model_User_VipPrivilege::VIP_TYPE_BOSS_PERSONAL);
        $playerInfo = M('User_Player')->getPlayerInfo(['vip']);
        $playerVip = (int)$playerInfo['vip'];
        $vipNum = $vipConfig['vip'.$playerVip]??0;
        //月卡增加上限
        //月卡增加招募券上限
        $monthCardEquity = 0;
        $vipNum += $monthCardEquity;

        //计算剩余次数
        $playerBossPersonalPeriodInfo = $this->redis->getPlayerBossPersonalPeriod($this->uid, date('Ymd'), ['swept_num']);
        $playerSweptNum = (int)$playerBossPersonalPeriodInfo['swept_num'];
        //扫荡扣除资源,为空时免费
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_BOSS_PERSONAL, true);
        $sweptCost = $config[$playerSweptNum+1]??end($config);
        $num = ($vipNum-$playerSweptNum) > 0 ? ($vipNum-$playerSweptNum) : 0;
        return [$num, $sweptCost, $vipNum];
    }

    /**
     * [ 获取红点]
     * @Time: 2025/4/1   17:46
     */
    public function queueBoxerBossPersonal(){
        $flagList = ['boss_personal'=>[
            'free' => 0,//免费次数
            'boss_open' => 0,//新解锁boss
        ]];
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_BOSS_PERSONAL)) {
            return  $flagList;
        }

        //是否有免费次数
        list($leaveNum, $sweptCost) = $this->sweptInfo();
        if(empty($sweptCost)){
            $flagList['boxer_boss_personal']['free'] = 1;
        }

        //boss是否解锁
        $playerFlagInfo = Redis('Flag')->getPlayerFlagTime($this->uid, ['boss_personal_team_level']);
        $playerLevel = M('User_Player')->getPlayerInfo(['level'])['level'] ?? 0;
        //是否看过，看过后boss_personal_team_level=team_level
        if((int)$playerLevel > (int)$playerFlagInfo['boss_personal_team_level']){
            $playerBossInfo = $this->redis->getPlayerBossPersonal($this->uid, ['last_boss_id']);
            $bossList = Static_Data::getBossPersonalList(self::BOSS_TYPE[0]);
            foreach ($bossList as $idx => $bossId){//寻找将要打的boss
                if($bossId > $playerBossInfo['last_boss_id']){
                    $bossRow = Static_Data::getBossPersonalRow($bossId);
                    if((int)$playerLevel >= $bossRow['limit_level']){
                        $flagList['boss_personal']['boss_open'] = 1;
                    }
                    break;
                }
            }
        }
        M('User_Flag')->setPlayerFlag($flagList);
        return $flagList;
    }
}
