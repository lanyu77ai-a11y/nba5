<?php
Yaf_Loader::import(PROJECT_PATH.'pb/vendor/autoload.php');
Yaf_Loader::import(PROJECT_PATH.'pb/Pb/GreeterClient.php');
Yaf_Loader::import(PROJECT_PATH.'pb/Pb/CardInfo.php');
Yaf_Loader::import(PROJECT_PATH.'pb/Pb/CardFeatureInfo.php');
Yaf_Loader::import(PROJECT_PATH.'pb/Pb/CardSkill.php');
Yaf_Loader::import(PROJECT_PATH.'pb/Pb/FightTeam.php');
Yaf_Loader::import(PROJECT_PATH.'pb/Pb/ShowTeam.php');
Yaf_Loader::import(PROJECT_PATH.'pb/Pb/ShowTeamTitle.php');
Yaf_Loader::import(PROJECT_PATH.'pb/Pb/FightCoach.php');
Yaf_Loader::import(PROJECT_PATH.'pb/Pb/FightCoachPos.php');
Yaf_Loader::import(PROJECT_PATH.'pb/Pb/FightCoachCard.php');
Yaf_Loader::import(PROJECT_PATH.'pb/GPBMetadata/Fight.php');
Yaf_Loader::import(PROJECT_PATH.'pb/Pb/FightRequest.php');
Yaf_Loader::import(PROJECT_PATH.'pb/Pb/FightResponse.php');
Yaf_Loader::import(PROJECT_PATH.'pb/Pb/FightCoachBadge.php');

/**
 * 好友系统
 * Created by PhpStorm.
 * User: weilai
 * Date: 2023/06/10
 * Time: 14:20
 */
class Model_User_Fight extends Model_User_Base{
    /**
     * 联赛战斗类型
     */
    const FIGHT_TYPE_SEASON = 1;

    /**
     * 关卡战斗类型
     */
    const FIGHT_TYPE_STAGE = 2;

    /**
     * 爬塔战斗类型
     */
    const FIGHT_TYPE_TOWER = 3;


    /**
     * 积分挑战赛战斗类型
     */
    const FIGHT_TYPE_PVE = 4;

    /**
     * 好友挑战赛战斗类型
     */
    const FIGHT_TYPE_FRIEND = 5;

    /**
     * 世界boss挑战战斗类型
     */
    const FIGHT_TYPE_WORLD_BOSS = 6;

    const FIGHT_TYPE_BOSS_PERSONAL = 7; //个人boss战斗类型

    const FIGHT_TYPE_BOSS_MOOD = 8;//人气boss战斗类型
    const FIGHT_TYPE_STAR_CAREER = 9;//球星生涯
    const FIGHT_TYPE_BATTLE = 10;//血战到底
    const FIGHT_TYPE_PINNACLE_SPORTS = 11;//巅峰竞技场类型
    const FIGHT_TYPE_SIMULATE = 12;//模拟对战
    const FIGHT_TYPE_LADDER = 13;//天梯对战

    /**
     * 跨服全国大赛战斗类型
     */
    const FIGHT_TYPE_CENTER_NATION = 1001;

    /**
     * 全明星大战活动战斗类型
     */
    const FIGHT_TYPE_ACTIVITY_ALL_STAR = 1002;

    /**
     * 圣诞大战活动战斗类型
     */
    const FIGHT_TYPE_ACTIVITY_CHRISTMAS = 1003;

    const FIGHT_TYPE_SOCIETY_GVG = 1004;//公会战
    const FIGHT_TYPE_ARENA_PVE = 1005;//竞技场积分赛
    const FIGHT_TYPE_ARENA_TOP = 1006;//竞技场巅峰赛



    /**
     * 直播模式，所有人共享进度
     */
    const RESULT_TYPE_LIVE = 1;

    /**
     * 中立场地板id
     */
    const NEUTRAL_FLOOR_ID = 84;

    //走直播的战斗类型
    const FIGHT_RESULT_LIVE_TYPE = [
        self::FIGHT_TYPE_SEASON => self::RESULT_TYPE_LIVE,
        self::FIGHT_TYPE_ACTIVITY_ALL_STAR => self::RESULT_TYPE_LIVE,
        self::FIGHT_TYPE_ACTIVITY_CHRISTMAS => self::RESULT_TYPE_LIVE,
        self::FIGHT_TYPE_SOCIETY_GVG => self::RESULT_TYPE_LIVE,
        self::FIGHT_TYPE_ARENA_TOP => self::RESULT_TYPE_LIVE,
    ];

    //TODO::只记录缓存不入数据库战斗类型(打完立即看，没有回看功能)
    const FIGHT_RESULT_CACHE_ONLY_TYPE = [
        self::FIGHT_TYPE_STAGE ,
        self::FIGHT_TYPE_TOWER ,
        self::FIGHT_TYPE_BOSS_MOOD,
        self::FIGHT_TYPE_BATTLE,
        self::FIGHT_TYPE_WORLD_BOSS ,
        self::FIGHT_TYPE_LADDER,
    ];

    /** @var \Pb\GreeterClient */
    private $rpcClient = null;

    /**
     * 战前缓冲区[0主场 1客场]
     * @var array
     */
    private $beforBuffers = [];

    private function normalizeLineupFeatureInfo(&$lineup) {
        if (empty($lineup['list']) || !is_array($lineup['list'])) {
            return;
        }
        foreach ($lineup['list'] as $idx => $cardInfo) {
            if (!is_array($cardInfo)) {
                $lineup['list'][$idx] = ['feature_info' => []];
                continue;
            }
            if (!array_key_exists('feature_info', $cardInfo) || !is_array($cardInfo['feature_info'])) {
                $cardInfo['feature_info'] = [];
            }
            $lineup['list'][$idx] = $cardInfo;
        }
    }

    private function getFightInfo($fightType, $fightStage, $hosts, $guests, $showHost, $showGuest, $noHomeAdvantage, $protectInfo) {
        if (!isset($hosts[0]) && !isset($hosts[1])) {
            E(Constant_Status::DATA_EXCEPTION);
        }

        if (!isset($guests[0]) && !isset($guests[1])) {
            E(Constant_Status::DATA_EXCEPTION);
        }

        /** @var Model_User_Lineup $lineupModel */
        $lineupModel = M('User_Lineup');

        $shows = [$showHost, $showGuest];
        $customLineupInfos = $customFightLineups = [];
        foreach ($shows as $idx => $showTeam) {
            if (!empty($showTeam[1]['is_custom'])) {
                $customLineupInfos[$idx] = $showTeam[0];
                $shows[$idx] = $showTeam[1];
                $customFightLineups[$idx] = $showTeam[2];
            }
        }

        $lineups = $isNPCs = $lineupIds = [];
        //战斗阵容id  isNPc=>lineupid(玩家:玩家阵容id， NPC:NPC表id)
        $fightLineupIds = [];
        foreach ([$hosts, $guests] as $idx => $objectIds) {
            $lineupIds[] = $objectIds[0];
            if ($objectIds[0]) {
                $fightLineupIds[] = array(false, $objectIds[0]);
                $lineupInfo = Redis('Lineup')->getLineupInfo($objectIds[0], ['type', 'player_id', 'max_ability', 'ability',
                    'offense_tactic', 'defense_tactic', 'tactic_style']);
                //限时联赛：不扣合同，不加战术经验
                if ($fightType == self::FIGHT_TYPE_SEASON && $lineupInfo['type'] != Model_User_Lineup::LINEUP_TYPE_DEADLINE_SEASON) {
                    if ($fightStage != Model_User_Season::SUB_STAGE_TYPE_4) {
                        if ($fightStage < Model_User_Season::SUB_STAGE_TYPE_101) {
                            //赛季合同扣除
                            $agreementEffect = M('User_Season')->costAgreement($lineupInfo['player_id']);
                            if ($agreementEffect < 1) {
                                $lineupInfo['add_rate'] = $agreementEffect - 1;
                            }
                        }
                    }
                }

                $playerTacticsInfos = Redis('Tactics')->getPlayerTacticsInfos($lineupInfo['player_id'], [$lineupInfo['offense_tactic'], $lineupInfo['defense_tactic']], ['level']);
                foreach (['offense', 'defense'] as $idx2 => $field) {
                    $lineupInfo[$field.'_tactic_level'] = $playerTacticsInfos[$idx2]['level'];
                }
                $lineupInfo['object_id'] = $objectIds[0];
                $isNPCs[$idx] = false;
            } else {
                if (isset($customLineupInfos[$idx])) {
                    $lineupInfo = $customLineupInfos[$idx];
                    $lineupInfo['object_id'] = $lineupInfo['team_id'];
                    $fightLineupIds[] = array(true, 0);
                } else {
                    $lineupInfo = Static_Data::getNpcInfo($objectIds[1]);
                    $lineupInfo['object_id'] = $objectIds[1];
                    $fightLineupIds[] = array(true, $objectIds[1]);
                }
                $lineupInfo['player_id'] = 0;
                $isNPCs[$idx] = true;
            }
            $lineupModel->getFightLineupTactic($lineupInfo);
            $lineupInfo['object_show'] = $shows[$idx];
            $lineups[$idx] = $lineupInfo;
        }

        //教练克制加成
        list($isRestraint, $isHostRestraint, $restraint) = M('User_CoachLineup')->getFightCoachRestraint($fightLineupIds);
        $restraintIdx = -1;
        if ($isRestraint) {
            if ($isHostRestraint) {
                $restraintIdx = 0;
            } else {
                $restraintIdx = 1;
            }
            $lineups[$restraintIdx]['buff_ids'][] = array('id' => Model_User_CoachLineup::RESTRAINT_BUFF_ID, 'multiple' => $restraint);
        }

        //比赛双方战前buff处理
        foreach ($lineups as $idx => $lineup) {
            if($lineup['player_id']) {
                M('User_Lineup')->getBeforeFightBuffs($lineups[$idx]);

                //获取教练徽章buff和debuff列表
                if (!empty($lineup['object_id'])) {
                    list($coachBadgeBuffList, $coachBadgeDebuffList) = M('User_Lineup')->getCoachBadgeBuffList($lineup['object_id']);
                    if (!empty($coachBadgeBuffList)) {
                        $lineups[$idx]['buff_ids'] = array_merge($lineups[$idx]['buff_ids'] ?? [], $coachBadgeBuffList);
                    }
                    if (!empty($coachBadgeDebuffList)) {
                        $lineups[$idx]['debuff_ids'] = array_merge($lineups[$idx]['debuff_ids'] ?? [], $coachBadgeDebuffList);
                    }
                }

                //战前自带buff数据
                if (!empty($this->beforBuffers[$idx]['buff_ids'])) {
                    //$lineups[$idx]['buff_ids'] = array_merge($lineups[$idx]['buff_ids'], $this->beforBuffers[$idx]['buff_ids']);
                    foreach ($this->beforBuffers[$idx]['buff_ids'] as $buffId){
                        $lineups[$idx]['buff_ids'][] = array('id' => $buffId, 'multiple' => 1);
                    }
                }
                if (!empty($this->beforBuffers[$idx]['debuff_ids'])) {
                    $lineups[$idx]['debuff_ids'] = array_merge($lineups[$idx]['debuff_ids'], $this->beforBuffers[$idx]['debuff_ids']);
                }
            }
        }

        $playerTriggerMatchBuffCards = [];//生效的卡牌特性比赛效果
        //获取阵容卡牌特性卡生效的特性buff
        $playerFeatureMatchBuffList = M('User_Feature')->getLineupFeatureCardMatchBuff($lineups, $fightType);
        $playerFeatureMatchBuffIds = [];
        if(!empty($playerFeatureMatchBuffList)){
            foreach ($lineups as $idx => $lineup) {
                if($lineup['player_id'] && !empty($playerFeatureMatchBuffList[$idx])){
                    foreach ($playerFeatureMatchBuffList[$idx] as $playerCardId => $playerFeatureMatchBuffInfo){
                        foreach ($playerFeatureMatchBuffInfo as $pos => $info){
                            $playerTriggerMatchBuffCards[$playerCardId][$pos] = $playerCardId;//特性的槽位生效
                        }
                        $buffIds = array_merge(...$playerFeatureMatchBuffInfo);
                        $buffIds = array_count_values($buffIds);

                        foreach ($buffIds as $buffId=>$count){
                            $buffRow = Static_Data::getBuffInfo($buffId);
                            if($buffRow['is_debuff']){
                                for($i=1; $i<=$count;$i++){
                                    $lineups[$idx]['debuff_ids'] = array_merge($lineups[$idx]['debuff_ids'], [$buffId]);
                                }
                            }else{
                                $lineups[$idx]['buff_ids'][] = ['id'=>$buffId, 'multiple'=>$count];
                                for($i=1; $i<=$count;$i++){
                                    $playerFeatureMatchBuffIds[$playerCardId][] = [$buffId];
                                }
                            }
                        }
                    }
                }
            }
        }
        //debuff加给对手
        foreach ($lineups as $idx => $lineup) {
            $otherIdx = 1 - $idx;
            if ($lineup['debuff_ids']) {
                //$lineups[$otherIdx]['buff_ids'] = array_merge($lineups[$otherIdx]['buff_ids'], $lineup['debuff_ids']);
                foreach ($lineup['debuff_ids'] as $buffId){
                    $lineups[$otherIdx]['buff_ids'][] = array('id' => $buffId, 'multiple' => 1);
                }
            }
        }


        $fightLineups = $fightPlayerIds = [];
        foreach ($lineups as $idx => $lineup) {
            $lineup['is_host'] = !$idx;
            $lineup['is_home_advantage'] = !$noHomeAdvantage;
            $lineup['fight_type'] = $fightType;
            $lineup['fight_stage'] = $fightStage;
            if($isNPCs[$idx]) {
                if (isset($customFightLineups[$idx])) {
                    $fightLineups[$idx] = $customFightLineups[$idx];
                } else {
                    $fightLineups[$idx] = $lineupModel->getFightNPCLineup($lineup['object_id'], $lineup, $lineup['buff_ids'], $lineup['object_show']['float_attr_num'] ?? 0, true);
                }
                $fightPlayerIds[$idx] = 0;
            } else {
                $fightLineups[$idx] = $lineupModel->getFightLineup($lineup['object_id'], $lineup, $lineup['buff_ids'], $playerFeatureMatchBuffIds);
                //标识生效的特性比赛效果
                foreach ($fightLineups[$idx]['list'] as &$lineupPlayerCardsInfo) {
                    if(!empty($lineupPlayerCardsInfo['feature_info'])){
                        foreach ($lineupPlayerCardsInfo['feature_info'] as $idxx => $featureInfo){
                            $pos = $featureInfo['pos'];
                            if(isset($playerTriggerMatchBuffCards[$lineupPlayerCardsInfo['id']][$pos])){//存在生效的特性
                                $lineupPlayerCardsInfo['feature_info'][$idxx]['card_enabled'] = 1;
                            }else{
                                $lineupPlayerCardsInfo['feature_info'][$idxx]['card_enabled'] = 0;
                            }
                        }
                    }
                }
                $fightPlayerIds[$idx] = $lineup['player_id'];
            }
            if (empty($fightLineups[$idx]['list'])) {
                E(Constant_Status::DATA_EXCEPTION);
            }
        }
        //设置双方教练组克制信息
        foreach ($fightLineups as $idx => &$fightLineup) {
            if ($isRestraint && $idx == $restraintIdx && $restraint) {
                $fightLineup['coach']['restraint'] = $restraint;
                $fightLineup['coach']['is_restraint'] = true;
            }
        }

        $protectSide = $protectInfo['protect_side'] ?? 0;
        $protectNum = $protectInfo['protect_num'] ?? 0;
        $protectDiffScore = $protectInfo['protect_diff_score'] ?? 0;
        if(!$protectNum){
            list($protectSide, $protectNum, $protectDiffScore) = $this->getFightProtect($fightType, $fightLineups[0]['ability'], $fightLineups[1]['ability'], $fightPlayerIds[0], $fightPlayerIds[1]);
        }
        //比赛结束,清除缓冲区数据
        $this->beforBuffers = [];
        return [$fightLineups, $shows, $protectSide, $protectNum, $protectDiffScore];
    }

    /**
     * 跨服战斗
     * @param int $fightType
     * @param int $fightStage
     * @param array $hosts
     * @param array $guests
     * @param array $showHost
     * @param array $showGuest
     * @param bool $noHomeAdvantage
     * @param $matchId
     * @param $protectInfo
     * @return string
     */
    public function centerFight(int $fightType, int $fightStage, array $hosts, array $guests, array $showHost, array $showGuest, bool $noHomeAdvantage = false, $matchId = 0, $protectInfo = array()) {
        /** @var Model_Center_Fight $centerModel */
        $centerModel = M('Center_Fight');
        list($fightLineups, $shows, $protectSide, $protectNum, $protectDiffScore) = $this->getFightInfo($fightType, $fightStage, $hosts, $guests, $showHost, $showGuest, $noHomeAdvantage, $protectInfo);
        return $centerModel->fight($fightType, $fightStage, [$fightLineups[0], $fightLineups[1], $shows[0], $shows[1], $noHomeAdvantage, $matchId, ['protect_side' => $protectSide, 'protect_num' => $protectNum, 'protect_diff_score' => $protectDiffScore]]);
    }

    /**
     * @param int $fightType
     * @param int $fightStage
     * @param array $hosts [主场阵容ID,主场NPC_ID]
     * @param array $guests [客场阵容ID,客场NPC_ID]
     * @param array $showHost
     * @param array $showGuest
     * @param bool $noHomeAdvantage 是否失去主场优势[true=失去主场优势]
     * @param int $matchId
     * @param array $protectInfo
     * @return array
     * @throws Exception
     */
    public function fight(int $fightType, int $fightStage, array $hosts, array $guests, array $showHost, array $showGuest, bool $noHomeAdvantage = false, $matchId = 0, $protectInfo = array()) {
        list($fightLineups, $shows, $protectSide, $protectNum, $protectDiffScore) = $this->getFightInfo($fightType, $fightStage, $hosts, $guests, $showHost, $showGuest, $noHomeAdvantage, $protectInfo);
        $result = $this->rpcFightResult($fightType, $fightStage, $fightLineups[0], $fightLineups[1], $shows[0], $shows[1], $matchId, $protectSide, $protectNum, $protectDiffScore);
        return $result;
    }

    /**
     * 设置战前缓冲数据[0主场 1客场]
     * M('User_Fight')->setBuffers([['buff_ids' => [1,2], 'debuff_ids' => [3,4]], ['buff_ids' => [5,6], 'debuff_ids' => [7,8]]]);
     * @param $buffers
     */
    public function setBuffers($buffers) {
        $this->beforBuffers = $buffers;
    }

    /**
     * @desc 获取玩家展示信息(如果玩家未过期，则读取redis, 否则走临时缓存)
     * @param $playerId
     * @param $lineupType
     * @param int $lineupSubtype
     * @param array $extraInfo
     * @return array
     * @throws Exception
     */
    public function showPlayerInfoDispatch($playerId, $lineupType, $lineupSubtype = Model_User_Lineup::LINEUP_SUBTYPE_COMMON, $extraInfo = []){
        $nowTime = tt_time();
        //是否过期
        $friendPlayerInfo = Redis('Player')->getPlayerById($playerId, ['expire_time']);
        if (!empty($friendPlayerInfo['expire_time']) && $friendPlayerInfo['expire_time'] >= $nowTime){
            $playerInfo = $this->showPlayerInfo($playerId, $lineupType, $lineupSubtype, $extraInfo);
        }else{
            $playerInfo = $this->showPlayerInfoByDb($playerId, $lineupType, $lineupSubtype, $extraInfo);
        }

        return $playerInfo;
    }

    /**
     * @param $playerId
     * @param $lineupType
     * @param $lineupSubtype
     * @param $extraInfo
     * @return array
     */
    public function showPlayerInfo($playerId, $lineupType, $lineupSubtype = Model_User_Lineup::LINEUP_SUBTYPE_COMMON, $extraInfo = []) {
        //限时联赛阵容
        if(isset($extraInfo['season']['type']) && $extraInfo['season']['type'] == Model_User_Season::SEASON_TYPE_DEADLINE){
            $playerDeadLineSeason = Redis('DeadlineSeason')->getPlayerDeadlinePeriodInfo($playerId, $extraInfo['season']['period'], $extraInfo['season']['type_id'], ['lineup_id']);
            $lineupId = $playerDeadLineSeason['lineup_id'];
        }else{
            $lineupId = M('User_Lineup')->getLineupIdByType($playerId, $lineupType, $lineupSubtype);
        }
        return $this->getShowPlayerInfo($playerId, $lineupId, $extraInfo);

    }

    /**
     * @param $playerId
     * @param $lineupId
     * @param $extraInfo
     * @return array|mixed
     * @throws Exception
     */
    public function getShowPlayerInfo($playerId, $lineupId, $extraInfo = []) {
        Redis('Player')->pGetPlayerById($playerId, ['player_name', 'image', 'team_id', 'level', 'user_code', 'server_id', 'original_server_id', 'online_time','channel']);
        Redis('Season')->pGetPlayerSeasonInfo($playerId, Model_User_Season::COMMON_TYPE, ['level']);
        Redis('Lineup')->pGetLineupInfo($lineupId, ['ability', 'max_ability', 'giant_moment_card_id', 'giant_moment_card_skin_id', 'giant_moment_card_skin_time']);
        list($playerInfo) = Redis()->sPipeValues();
        list($playerSeason, $playerLineup) = Redis()->pipeValues();

        //始终展示原始区服id
        if ($playerInfo['original_server_id']) {
            $playerInfo['server_id'] = $playerInfo['original_server_id'];
        }

        //联盟
        $playerSocietyInfo = M('User_Society')->getLoginData($playerId);
        if($playerInfo['channel'] == 'linking'){
            $playerInfo['image'] = '';
        }
        return [
            'is_robot' => 0,
            'server_id' => $playerInfo['server_id'],
            'user_code' => $playerInfo['user_code'],
            'name' => $playerInfo['player_name'],
            'image' => $playerInfo['image'],
            'team_id' => $playerInfo['team_id'],
            'level' => $playerInfo['level'],
            'online_time' => $playerInfo['online_time'],
            'season_level' => $playerSeason['level'] ?: 1,
            'ability' => $playerLineup['ability'],
            'max_ability' => $playerLineup['max_ability'],
            'giant_moment_card_id' => $playerLineup['giant_moment_card_id'],
            'giant_moment_card_skin_id' => (int)$playerLineup['giant_moment_card_skin_id'],
            'giant_moment_card_skin_time' => (int)$playerLineup['giant_moment_card_skin_time'],
            'lineup_id' => $lineupId,
            'titles' => M('User_Title')->getTitleBattleList($playerId)['position'],
            'society_id' => $playerSocietyInfo['society_id'],
            'society_name' => $playerSocietyInfo['society_name'],
            'society_image' => $playerSocietyInfo['society_image_list'],
        ] + $extraInfo;
    }

    /**
     * @desc 获取玩家显示信息(mysql)
     * @param $playerId
     * @param $lineupType
     * @param int $lineupSubtype
     * @param array $extraInfo
     * @return array
     * @throws Exception
     */
    public function showPlayerInfoByDb($playerId, $lineupType, $lineupSubtype = Model_User_Lineup::LINEUP_SUBTYPE_COMMON, $extraInfo = []) {
        $showPlayerInfoCache = Redis('Player')->getShowPlayerInfoCache($playerId, $lineupType, $lineupSubtype);
        if (empty($showPlayerInfoCache)){
            $playerLineupTypeInfo = Dao("Game_PlayerLineupType")->find('player_id = ? AND `type` = ? AND subtype = ? ', array($playerId, $lineupType, $lineupSubtype));

            $lineupId = $playerLineupTypeInfo['lineup_id'];

            $playerInfo = Dao("Game_Player")->find('id = ?', array($playerId), 'player_name, image, team_id, level, user_code, server_id, online_time');

            $playerSeason = Dao("Game_PlayerSeason")->find('player_id = ? AND `type` = ? ', array($playerId, Model_User_Season::COMMON_TYPE), 'level');

            $playerLineup = Dao("Game_PlayerLineup")->find('id = ?', array($lineupId), 'ability, max_ability, giant_moment_card_id, giant_moment_card_skin_id, giant_moment_card_skin_time');

            //联盟
            $playerSocietyInfo = M('User_Society')->getPlayerSocietyInfoByDb($playerId);

            $showPlayerInfoCache = [
                'is_robot'                    => 0,
                'server_id'                   => $playerInfo['server_id'],
                'user_code'                   => $playerInfo['user_code'],
                'name'                        => $playerInfo['player_name'],
                'image'                       => $playerInfo['image'],
                'team_id'                     => $playerInfo['team_id'],
                'level'                       => $playerInfo['level'],
                'online_time'                 => $playerInfo['online_time'],
                'season_level'                => $playerSeason['level'] ?: 1,
                'ability'                     => $playerLineup['ability'],
                'max_ability'                 => $playerLineup['max_ability'],
                'giant_moment_card_id'        => $playerLineup['giant_moment_card_id'],
                'giant_moment_card_skin_id'   => (int)$playerLineup['giant_moment_card_skin_id'],
                'giant_moment_card_skin_time' => (int)$playerLineup['giant_moment_card_skin_time'],
                'lineup_id'                   => $lineupId,
                'titles'                      => M('User_Title')->getTitleBattleListByDb($playerId)['position'],
                'society_id'                  => $playerSocietyInfo['society_id'],
                'society_name'                => $playerSocietyInfo['society_name'],
                'society_image'               => $playerSocietyInfo['society_image_list'],
            ];

            Redis('Player')->setShowPlayerInfoCache($playerId, $lineupType, $lineupSubtype, $showPlayerInfoCache, Model_User_Player::CACHE_MYSQL_EXPIRE);
        }

        return $showPlayerInfoCache + $extraInfo;
    }

    /**
     * NPC展示信息
     * @param $npcId
     * @param $teamId
     * @param $extraInfo
     * @return array
     */
    public function showNpcInfo($npcId, $teamId = 0, $extraInfo = []) {
        $lineupInfo = Static_Data::getNpcInfo($npcId);
        return array_merge([
                'is_robot' => 1,
                'name' => $lineupInfo['name'],
                'team_id' => $teamId ?: $lineupInfo['team_id'],
                'npc_id' => $npcId,
                'level' => $lineupInfo['level'],
                'ability' => $lineupInfo['ability'],
                'giant_moment_card_id' => $lineupInfo['giant_moment_card_id'],
                'giant_moment_card_skin_id' => 0,
                'giant_moment_card_skin_time' => 0,
                'titles' => [],
            ], $extraInfo);
    }

    /**
     * 自定义组装展示信息(如全明星自己投票决定哪些球员出战)
     * @param int $teamId 一定要指定个球队吧
     * @param $extraInfo
     * @return mixed
     * @throws Exception
     */
    public function showCustomInfo($teamId, $extraInfo = []) {
        $staticTeam = Static_Data::getTeamInfo($teamId);
        return array_merge([
            'is_robot' => 1,
            'is_custom' => 1,
            'name' => $staticTeam['team_name'],
            'team_id' => $teamId,
            'npc_id' => 0,
            'level' => 1,
            'ability' => $extraInfo['ability'] ?? 0,
            'giant_moment_card_id' => $extraInfo['giant_moment_card_id'] ?? 0,
            'giant_moment_card_skin_id' => 0,
            'giant_moment_card_skin_time' => 0,
            'titles' => [],
        ], $extraInfo);
    }

    /**
     * @param $fightType
     * @param $fightStage
     * @param $hostLineup
     * @param $guestLineup
     * @param $showHost
     * @param $showGuest
     * @param $matchId
     * @param $protectSide
     * @param $protectNum
     * @param $protectDiffScore
     * @return array
     */
    private function rpcFightResult($fightType, $fightStage, $hostLineup, $guestLineup, $showHost, $showGuest, $matchId, $protectSide, $protectNum, $protectDiffScore) {
        if (is_null($this->rpcClient)) {
            $this->rpcClient = new \Pb\GreeterClient(C('RPC_HOST'), [
                'credentials' => \Grpc\ChannelCredentials::createInsecure(),
                'timeout' => 2000000,
//                'grpc_target_persist_bound' => 0,  //0禁用连接持久化|负整数:除非遇到异常或客户端明确调用了 close()|正整数:达到或超过这个值，连接将被关闭
            ]);
        }

        $hostTeam = new \Pb\FightTeam();
        $guestTeam = new \Pb\FightTeam();

        $showHost['ability'] = $hostLineup['ability'];
        $showHost['original_ability'] = $hostLineup['original_ability'];
        $showGuest['ability'] = $guestLineup['ability'];
        $showGuest['original_ability'] = $guestLineup['original_ability'];

        $this->normalizeLineupFeatureInfo($hostLineup);
        $this->normalizeLineupFeatureInfo($guestLineup);
        $this->setFightTeam($hostTeam, $hostLineup, $showHost, 1);
        $this->setFightTeam($guestTeam, $guestLineup, $showGuest, 2);

        $request = new \Pb\FightRequest();
        $request->setFightType($fightType);
        $request->setFightStage($fightStage);
        $request->setHostTeam($hostTeam);
        $request->setGuestTeam($guestTeam);
        $request->setMatchId($matchId);
        $request->setProtectSide($protectSide);
        $request->setProtectNum($protectNum);
        $request->setProtectDiffscore($protectDiffScore);
        $cacheOnly = in_array($fightType, self::FIGHT_RESULT_CACHE_ONLY_TYPE);
        $request->setCacheOnly($cacheOnly);

        $ok = false;
        $try = 3;
        do {
            if (isset(self::FIGHT_RESULT_LIVE_TYPE[$fightType])) {
                list($reply, $status) = $this->rpcClient->FightChannelGreeter($request)->wait();
            } else {
                //同步则每个玩家只保留最后一场战斗
                $request->setPlayerId($this->uid);
                list($reply, $status) = $this->rpcClient->FightGreeter($request)->wait();
            }
            if ($status->code !== Grpc\STATUS_OK) {
                $this->rpcClient->getConnectivityState(true);
            } else {
                $ok = true;
                break;
            }
            $try--;
        } while ($try > 0);

        $hostTeam->clear();
        $guestTeam->clear();
        $request->clear();
        unset($hostTeam, $guestTeam, $request);
        //成功后code=0
        if (!$ok) {
            $this->destroy();
            return [];
        }

        return json_decode($reply->getReply(), true) + [
            'host_ability' => $hostLineup['original_ability'],
            'host_fight_ability' => $hostLineup['ability'],
            'guest_ability' => $guestLineup['original_ability'],
            'guest_fight_ability' => $guestLineup['ability'],
            'host_offense_tactic' => $hostLineup['setting']['offense_tactic'],
            'host_defense_tactic' => $hostLineup['setting']['defense_tactic'],
            'guest_offense_tactic' => $guestLineup['setting']['offense_tactic'],
            'guest_defense_tactic' => $guestLineup['setting']['defense_tactic'],
        ];
    }

    /**
     * @param \Pb\FightTeam $fightTeam
     * @param array $lineup
     * @param array $showTeam
     * @param int $teamId
     * @return void
     */
    private function setFightTeam($fightTeam, $lineup, $showTeam, $teamId) {
        $fightCardList = [];
        foreach ($lineup['list'] as $cardInfo) {
            if (!array_key_exists('feature_info', $cardInfo) || !is_array($cardInfo['feature_info'])) {
                $cardInfo['feature_info'] = [];
            }
            $cardObject = new \Pb\CardInfo();
            $cardObject->setPcid(!empty($cardInfo['is_npc']) ? 0 : $cardInfo['id']);
            $cardObject->setCardId($cardInfo['card_id']);
            $cardObject->setHeight($cardInfo['height']);
            $cardObject->setCardName($cardInfo['card_name']);
            $cardObject->setTwoPoints($cardInfo['two_points']);
            $cardObject->setThreePoints($cardInfo['three_points']);
            $cardObject->setAssists($cardInfo['assists']);
            $cardObject->setRebounds($cardInfo['rebounds']);
            $cardObject->setSteals($cardInfo['steals']);
            $cardObject->setBlocks($cardInfo['blocks']);
            $cardObject->setTwoPointsAccuracy($cardInfo['two_points_accuracy']);
            $cardObject->setThreePointsAccuracy($cardInfo['three_points_accuracy']);
            //罚球精度 (1~99直接当命中率用 不能提升)，最大99
            $cardObject->setFreeThrowAccuracy(min($cardInfo['free_throw_accuracy'], 99));
            $cardObject->setCpDefense($cardInfo['cp_defense']);
            $cardObject->setPass($cardInfo['pass']);
            $cardObject->setAggress($cardInfo['aggress']);
            $cardObject->setGiantMoment($cardInfo['giant_moment']);
            $cardObject->setPower($cardInfo['power']);
            $cardObject->setPowerDist(json_encode($cardInfo['power_dist']));
            $cardObject->setSetPlayedSeconds(((int)$cardInfo['match_time'] * 60));
            $cardObject->setAbility($cardInfo['ability']);
            $cardObject->setStar($cardInfo['star'] ?? 0);
            $cardObject->setLevel($cardInfo['level'] ?? 0);
            $cardObject->setDutyIds(!empty($cardInfo['duty_ids']) ? json_encode($cardInfo['duty_ids']) : '');
            $cardObject->setYokeLevelId(!empty($cardInfo['yoke_level_id'])?(int)$cardInfo['yoke_level_id']:0);
            $cardObject->setSkinId((int)$cardInfo['skin_id']);
            $cardObject->setSkinTime((int)$cardInfo['skin_time']);
            $cardObject->setShowQuality((int)!empty($cardInfo['show_quality']) ? $cardInfo['show_quality'] : 0);

            $featureInfoList = [];
            if (!empty($cardInfo['feature_info']) && is_array($cardInfo['feature_info'])) {
                foreach ($cardInfo['feature_info'] as $featureInfo) {
                    if (is_object($featureInfo)) {
                        $featureInfo = (array)$featureInfo;
                    }
                    if (!is_array($featureInfo)) {
                        continue;
                    }
                    $featureObject = new \Pb\CardFeatureInfo();
                    $featureObject->setFeatureId((int)($featureInfo['feature_id'] ?? 0));
                    $featureObject->setStageLevel((int)($featureInfo['stage_level'] ?? 0));
                    $featureObject->setLevel((int)($featureInfo['level'] ?? 0));
                    $featureObject->setPos((int)($featureInfo['pos'] ?? 0));
                    $featureObject->setCardEnabled((int)($featureInfo['card_enabled'] ?? 0));
                    $attrIds = $featureInfo['feature_attr_ids'] ?? [];
                    if (is_string($attrIds) && $attrIds !== '') {
                        $decodedAttrIds = json_decode($attrIds, true);
                        if (is_array($decodedAttrIds)) {
                            $attrIds = $decodedAttrIds;
                        }
                    } elseif (is_object($attrIds)) {
                        $attrIds = (array)$attrIds;
                    }
                    $featureObject->setFeatureAttrIds(array_map('intval', (array)$attrIds));
                    $featureInfoList[] = $featureObject;
                    unset($featureObject);
                }
            }
            if (method_exists($cardObject, 'setFeatureInfo')) {
                // Pb\CardInfo::setFeatureInfo 会严格校验元素类型，避免混入错误类型导致异常
                $featureInfoList = array_values(array_filter(
                    $featureInfoList,
                    function ($v) { return $v instanceof \Pb\CardFeatureInfo; }
                ));
                $cardObject->setFeatureInfo($featureInfoList);

            }

            if (!empty($cardInfo['skill'])) {
                $cardSkillMap = [];
                foreach ($cardInfo['skill'] as $key => $cardSkill) {
                    $cardSkillObject = new Pb\CardSkill();
                    $cardSkillObject->setId($cardSkill['id']);
                    $cardSkillObject->setSkillId($cardSkill['skill_id']);
                    $cardSkillObject->setIntensifyLevel($cardSkill['intensify_level']);
                    $cardSkillObject->setAdvanceLevel($cardSkill['advance_level']);
                    $cardSkillObject->setSubBuffIds($cardSkill['sub_buff_ids']);
                    $cardSkillMap[$key] = $cardSkillObject;
                    unset($cardSkillObject);
                }
                $cardObject->setSkill($cardSkillMap);
            }

            $fightCardList[] = $cardObject;
            unset($cardObject);
        }

        //比赛双方展示信息
        $showTeamObj = new \Pb\ShowTeam();
        $showTeamObj->setServerId($showTeam['server_id'] ?? 0);
        $showTeamObj->setTeamId($showTeam['team_id'] ?? 0);
        $showTeamObj->setUserCode($showTeam['user_code'] ?? '');
        $showTeamObj->setName($showTeam['name'] ?? '');
        $showTeamObj->setImage($showTeam['image'] ?? '');
        $showTeamObj->setTeamAbility($showTeam['ability'] ?? 0);
        $showTeamObj->setOriginalTeamAbility($showTeam['original_ability'] ?? 0);
        $showTeamObj->setGiantMomentCardId($showTeam['giant_moment_card_id']);
        $showTeamObj->setGiantMomentCardSkinId($showTeam['giant_moment_card_skin_id'] ?? 0);
        $showTeamObj->setGiantMomentCardSkinTime($showTeam['giant_moment_card_skin_time'] ?? 0);
        $showTeamObj->setDivision($showTeam['division'] ?? 0);
        $showTeamObj->setRank($showTeam['rank'] ?? 0);
        $showTeamObj->setIsRobot((bool)($showTeam['is_robot'] ?? 0));
        $showTeamObj->setFloorId($lineup['floor_id']);
        $showTeamObj->setIsFloorNew(true);
        $showTeamObj->setOffenseTactic($lineup['setting']['offense_tactic']);
        $showTeamObj->setOffenseTacticLevel($lineup['setting']['offense_tactic_level']);
        $showTeamObj->setDefenseTactic($lineup['setting']['defense_tactic']);
        $showTeamObj->setDefenseTacticLevel($lineup['setting']['defense_tactic_level']);

        if (!empty($showTeam['titles'])) {
            $showTeamTitles = [];
            foreach ($showTeam['titles'] as $title) {
                $showTeamTitleObj = new \Pb\ShowTeamTitle();
                $showTeamTitleObj->setId($title['id']);
                $showTeamTitleObj->setValidTime($title['id']);
                $showTeamTitles[] = $showTeamTitleObj;
                unset($showTeamTitleObj);
            }
            $showTeamObj->setTitles($showTeamTitles);
        }

        $tacticStyles = [];
        foreach (json_decode($lineup['setting']['tactic_style'], true) as $k => $v) {
            $tacticStyles[(int)$k] = (int)$v;
        }

        $fightTeam->setInitCardList($fightCardList);
        $fightTeam->setPlayerId($lineup['owner']);
        $fightTeam->setTeamId($teamId); //区分球队id，不能重复，目前用1，2代替
        $fightTeam->setTeamName($showTeam['name']);
        $fightTeam->setShowTeam($showTeamObj);
        $fightTeam->setTacticsStyle(json_encode($tacticStyles));
        if (!empty($lineup['coach']['coach_poss'])) {
            $coach = $lineup['coach'];
            $fightTeamCoach = new \Pb\FightCoach();
            $fightTeamCoach->setThreePoints($coach['three_points']);
            $fightTeamCoach->setTwoPoints($coach['two_points']);
            $fightTeamCoach->setAssists($coach['assists']);
            $fightTeamCoach->setRebounds($coach['rebounds']);
            $fightTeamCoach->setSteals($coach['steals']);
            $fightTeamCoach->setBlocks($coach['blocks']);
            $fightTeamCoach->setTwoPointsAccuracy($coach['two_points_accuracy']);
            $fightTeamCoach->setThreePointsAccuracy($coach['three_points_accuracy']);
            $fightTeamCoach->setCpDefense($coach['cp_defense']);
            $fightTeamCoach->setPass($coach['pass']);
            $fightTeamCoach->setAbility($coach['ability']);
            $fightTeamCoach->setAddFreeThrowAccuracy($coach['add_free_throw_accuracy']);
            $fightTeamCoach->setAddPower($coach['add_power']);
            $fightTeamCoach->setAttackType($coach['attack_type']);
            $fightTeamCoach->setRestraint((float)$coach['restraint']);
            $fightTeamCoach->setIsRestraint((bool)$coach['is_restraint']);
            $fightTeamCoach->setOffenseAddition((float)$coach['offense_addition']);
            $fightTeamCoach->setDefenseAddition((float)$coach['defense_addition']);

            $possMap = [];
            foreach ($coach['coach_poss'] as $key => $coachPos) {
                $fightTeamCoachPos = new \Pb\FightCoachPos();
                $fightTeamCoachPos->setCardsId($coachPos['cards_id']);
                $fightTeamCoachPos->setOffenseAddition((float)$coachPos['offense_addition']);
                $fightTeamCoachPos->setDefenseAddition((float)$coachPos['defense_addition']);
                $possMap[$key] = $fightTeamCoachPos;
                unset($fightTeamCoachPos);
            }
            $fightTeamCoach->setCoachPoss($possMap);

            $cardsMap = [];
            foreach ($coach['coach_cards'] as $key => $coachCard) {
                $fightTeamCoachCard = new \Pb\FightCoachCard();
                $fightTeamCoachCard->setThreePoints($coachCard['three_points']);
                $fightTeamCoachCard->setTwoPoints($coachCard['two_points']);
                $fightTeamCoachCard->setAssists($coachCard['assists']);
                $fightTeamCoachCard->setRebounds($coachCard['rebounds']);
                $fightTeamCoachCard->setSteals($coachCard['steals']);
                $fightTeamCoachCard->setBlocks($coachCard['blocks']);
                $fightTeamCoachCard->setTwoPointsAccuracy($coachCard['two_points_accuracy']);
                $fightTeamCoachCard->setThreePointsAccuracy($coachCard['three_points_accuracy']);
                $fightTeamCoachCard->setCpDefense($coachCard['cp_defense']);
                $fightTeamCoachCard->setPass($coachCard['pass']);
                $fightTeamCoachCard->setAbility($coachCard['ability']);
                $fightTeamCoachCard->setCardId($coachCard['card_id']);
                $fightTeamCoachCard->setStar($coachCard['star']);
                $fightTeamCoachCard->setLevel($coachCard['level']);
                $fightTeamCoachCard->setCoachBadges($this->buildCoachBadgesMap(!isset($coachCard['coach_badges'])?[]:$coachCard['coach_badges']));
                $cardsMap[$key] = $fightTeamCoachCard;
                unset($fightTeamCoachCard);
            }
            $fightTeamCoach->setCoachCards($cardsMap);
            $fightTeam->setCoach($fightTeamCoach);
        }
        unset($showTeamObj);
    }

    function buildCoachBadgesMap(array $data): array {
        $map = [];
        foreach ($data as $k => $v) {
            $badge = new \Pb\FightCoachBadge();
            $badge->setId((int)$v['id']);
            $badge->setBadgeId((int)$v['badge_id']);
            $badge->setLevel((int)$v['level']);
            $badge->setAdditionalBuffs($v['additional_buffs']);

            $map[(string)$k] = $badge;
        }
        return $map;
    }

    /**
     * 获取战斗高战力保护一方
     * @param $fightType
     * @param $hostAbility
     * @param $guestAbility
     * @return array
     * @throws Exception
     * 20241101 V3.2.2更新战力保护 by@大哥
     * 限时联赛&普通联赛：
     *  战力35点以内：不保护；
     *  战力35~50，保护1场；
     *  战力50~100点，保护2场；
     *  战力100点以上，保护3场；
     */
    private function getFightProtect($fightType, $hostAbility, $guestAbility, $hostPlayerId, $guestPlayerId){
        $diffList = array();
        $protectSide = $protectNum = $specSide = $protectDiffScore = 0;
        $param = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FIGHT_PROTECT, true);
        if(!empty($param['common']['fight_types']) && !empty($param['common']['diff']) && in_array($fightType, $param['common']['fight_types'])){
            $diffList = $param['common']['diff'];
        }else if(!empty($param[$fightType]['diff'])){
            $diffList = $param[$fightType]['diff'];
        }
        if($diffList){
            //可以保护NPC的战斗类型
            if(empty($param['protect_npc_types']) ||  !in_array($fightType, $param['protect_npc_types'])){
                if($hostPlayerId && !$guestPlayerId){
                    //保护主队
                    $specSide = 1;
                    if($hostAbility < $guestAbility){
                        return array($protectSide, $protectNum, 0);
                    }
                }else if(!$hostPlayerId && $guestPlayerId){
                    //保护客队
                    $specSide = 2;
                    if($guestAbility < $hostAbility){
                        return array($protectSide, $protectNum, 0);
                    }
                }
            }
            $diffAbility = abs($hostAbility - $guestAbility);
            krsort($diffList);
            foreach ($diffList as $minDiff =>$num){
                if($diffAbility >= $minDiff){
                    $protectNum = $num;
                    if($hostAbility >= $guestAbility){
                        $protectSide = 1;
                    }else{
                        $protectSide = 2;
                    }
                    break;
                }
            }

            if($specSide > 0 && $protectSide > 0 && $specSide != $protectSide){
                $protectSide = $protectNum = 0;
            }
        }
        //没有战力保护，再判断是否需要分差保护
        if(empty($protectSide) && empty($protectNum)){
            $diffScoreParam = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FIGHT_SCORE_PROTECT, true);
            if(!empty($diffScoreParam['fight_types'][$fightType]['diff_score']) && !empty($diffScoreParam['fight_types'][$fightType]['num'])){
                $protectDiffScore = $diffScoreParam['fight_types'][$fightType]['diff_score'];
                $protectNum = $diffScoreParam['fight_types'][$fightType]['num'];
            }
        }
        return array($protectSide, $protectNum, $protectDiffScore);
    }

    public function __destruct()
    {
        parent::__destruct();
        $this->destroy();
    }

    public function destroy() {
        if($this->rpcClient) {
            $this->rpcClient->close();
            $this->rpcClient = null;
        }
    }
}