<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Lineup.php
 * 摘    要: 布阵逻辑层
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/05/22
 */

class Model_User_Lineup extends Model_User_Base{

    //玩家卡牌阵容类型
    const LINEUP_TYPE_SEASON = 1; //赛季阵容
    const LINEUP_TYPE_STAGE  = 2; //关卡阵容
    const LINEUP_TYPE_TOWER  = 3; //爬塔阵容
    const LINEUP_TYPE_BOSS   = 4; //Boss阵容
    const LINEUP_TYPE_PVE   = 5; //积分挑战赛阵容
    const LINEUP_TYPE_TEAM_DEFENSE   = 6; //球队保卫战阵容
    const LINEUP_TYPE_NATION   = 7; //全国大赛阵容
    const LINEUP_TYPE_SOCIETY_BOSS   = 8; //公会Boss阵容
    const LINEUP_TYPE_BIG_THREE   = 9; //传奇3V3
    const LINEUP_TYPE_DEADLINE_SEASON   = 10; //限时联赛
    const LINEUP_TYPE_ACTIVITY_STAGE   = 11; //活动精英关卡
    const LINEUP_TYPE_ARENA_TOP   = 12; //跨服竞技场-巅峰赛
    const LINEUP_TYPE_ARENA_PVE   = 13; //跨服竞技场-积分赛
    const LINEUP_TYPE_SEASON_STAGE   = 14; //赛季闯关
    const LINEUP_TYPE_STAR_CAREER   = 17; //球星生涯
    const LINEUP_TYPE_BATTLE        = 18; //血战到底
    const LINEUP_TYPE_PINNACLE_SPORTS = 19;//巅峰竞技场(1v1)
    const LINEUP_TYPE_PINNACLE_SPORTS_3V3 = 20;//巅峰竞技场(3v3)
    const LINEUP_TYPE_PINNACLE_SPORTS_ACTIVITY = 21;//巅峰竞技场活动
    const LINEUP_TYPE_SIMULATE = 22;//模拟战阵容
    const LINEUP_TYPE_LADDER = 23;//天梯阵容


    //阵容类型数组 is_copy_season 初始是否需要复制常规赛阵容 0:不需要 1:需要; lineup_num:最多阵容数量; is_sync_season:是否可以直接同步赛季主阵容
    public $lineupTypeArr = array(
        self::LINEUP_TYPE_SEASON => array('is_copy_season' => 0, 'lineup_num' => 1, 'is_sync_season' => 1),
        /*self::LINEUP_TYPE_STAGE  => array('is_copy_season' => 1, 'lineup_num' => 1, 'is_sync_season' => 1),
        self::LINEUP_TYPE_TOWER  => array('is_copy_season' => 1, 'lineup_num' => 1, 'is_sync_season' => 1),
        self::LINEUP_TYPE_BOSS  => array('is_copy_season'  => 1, 'lineup_num' => 1, 'is_sync_season' => 1),
        self::LINEUP_TYPE_PVE  => array('is_copy_season'   => 1, 'lineup_num' => 1, 'is_sync_season' => 1),
        self::LINEUP_TYPE_TEAM_DEFENSE  => array('is_copy_season'   => 0, 'lineup_num' => 1, 'is_sync_season' => 0),
        self::LINEUP_TYPE_NATION  => array('is_copy_season'  => 0, 'lineup_num' => 1, 'is_sync_season' => 1, 'spec_copy_type'=> self::LINEUP_TYPE_STAGE),
        self::LINEUP_TYPE_SOCIETY_BOSS  => array('is_copy_season'   => 1, 'lineup_num' => 1, 'is_sync_season' => 1),
        self::LINEUP_TYPE_BIG_THREE  => array('is_copy_season'   => 0, 'lineup_num' => 1, 'is_sync_season' => 0),
        self::LINEUP_TYPE_DEADLINE_SEASON  => array('is_copy_season' => 0, 'lineup_num' => 1, 'is_sync_season' => 0),
        self::LINEUP_TYPE_ACTIVITY_STAGE  => array('is_copy_season'   => 0, 'lineup_num' => 1, 'is_sync_season' => 0),
        self::LINEUP_TYPE_ARENA_TOP  => array('is_copy_season'  => 0, 'lineup_num' => 3, 'is_sync_season' => 0, 'spec_copy_type'=> self::LINEUP_TYPE_STAGE, 'is_copy_sub_lineup_type' => self::LINEUP_SUBTYPE_ARENA_ONE),
        self::LINEUP_TYPE_ARENA_PVE  => array('is_copy_season'  => 0, 'lineup_num' => 1, 'is_sync_season' => 0, 'spec_copy_type'=> self::LINEUP_TYPE_STAGE),
        self::LINEUP_TYPE_SEASON_STAGE=> array('is_copy_season'  => 0, 'lineup_num' => 1, 'is_sync_season' => 1, 'spec_copy_type'=> self::LINEUP_TYPE_STAGE),
        self::LINEUP_TYPE_STAR_CAREER  => array('is_copy_season' => 0, 'lineup_num' => 1, 'is_sync_season' => 0),
        self::LINEUP_TYPE_BATTLE  => array('is_copy_season' => 0, 'lineup_num' => 1, 'is_sync_season' => 0),
        self::LINEUP_TYPE_PINNACLE_SPORTS  => array('is_copy_season' => 1, 'lineup_num' => 1, 'is_sync_season' => 1),
        self::LINEUP_TYPE_PINNACLE_SPORTS_ACTIVITY  => array('is_copy_season' => 0, 'lineup_num' => -1, 'is_sync_season' => 0),
        self::LINEUP_TYPE_PINNACLE_SPORTS_3V3  => array('is_copy_season' => 0, 'lineup_num' => 4, 'is_sync_season' => 0),
        self::LINEUP_TYPE_LADDER  => array('is_copy_season' => 1, 'lineup_num' => 1, 'is_sync_season' => 1),*/
        );

    /**
     * 活动类型=>阵容类型
     * @var int[]
     */
    public $lineupActivityTypeArr = array(
        Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE => self::LINEUP_TYPE_TEAM_DEFENSE,
        Constant_Param::ACTIVITY_TYPE_BIG_THREE => self::LINEUP_TYPE_BIG_THREE,
        Constant_Param::ACTIVITY_STAGE => self::LINEUP_TYPE_ACTIVITY_STAGE,
    );

    /**
     * 不需要出场时间得阵容
     * @var int[]
     */
    public $lineupTypeExcludeMatchTimeList = array(
        self::LINEUP_TYPE_BIG_THREE => self::LINEUP_TYPE_BIG_THREE,
        self::LINEUP_TYPE_SIMULATE => self::LINEUP_TYPE_SIMULATE,
     );

    //首发最多人数
    const STARTERS_MAX_POS = 5;

    /**
     * 阵容最大槽位
     */
    const MAX_POS = 10;

    //教练最大槽位
    const COACH_MAX_POS = 5;

    //三人阵容
    const LINEUP_THREE_POS = 3;
    //五人阵容
    const LINEUP_FIVE_POS = 5;

    //传奇3v3位置规则, 1:后卫球员(控卫、分卫),2:锋线球员(小前、大前),3:内线球员(中锋)
    const THREE_POS_RULE = array(1 => array(1, 2), 2 => array(3, 4), 3 => array(5));

    /**
     * 通用阵容子类型
     */
    const LINEUP_SUBTYPE_COMMON         = 0;
    //竞技场阵容子类型 巅峰赛
    const LINEUP_SUBTYPE_ARENA_ONE = 1;
    //竞技场阵容子类型 巅峰赛
    const LINEUP_SUBTYPE_ARENA_TOW = 2;
    //巅峰竞技场3v3子类型
    const LINEUP_SUBTYPE_PINNACLE_SPORTS_ONE = [1,2,3];




    //首发球员默认上场时间(分钟)
    const STARTERS_DEFAULT_MINUTES      = 36;
    //首发球员最多上场时间(分钟)
    const STARTERS_MAX_MINUTES          = 48;
    //替补球员默认上场时间(分钟)
    const BENCH_PALYERS_DEFAULT_MINUTES = 12;
    //上下限上场时间(分钟)
    const LIMIT_MINUTES                 = 24;
    //总上场时间
    const FULL_MINUTES                  = 240;
    //每衰减间隔分钟
    const ATTENUATION_EVERY_MINUTES     = 2;

    //卡牌所在球队(操作多阵容读取需要用到)
    public $cachePlayerCardsLineupList = array();
    //教练卡牌所在球队(操作多阵容读取需要用到)
    public $cachePlayerCoachCardsLineupList = array();

    //临时阵容数据有效期(10分钟)
    const TMP_LINEUP_EXPIRE = 600;


    /** @var Model_Redis_Lineup $redis */
    private $redis;

    public function __construct()
    {
        parent::__construct();
        $this->redis = Redis('Lineup');
    }

    /**
     * @desc 获取阵容最大槽位数
     * @return int
     */
    public function getMaxPos($lineupType = 0) {
        $max = self::MAX_POS;
        switch ($lineupType){
            case self::LINEUP_TYPE_BIG_THREE:
                $max = self::LINEUP_THREE_POS;
                break;
            case self::LINEUP_TYPE_SIMULATE:
                $max = self::LINEUP_FIVE_POS;
                break;
        }
        return $max;
    }

    /**
     * @desc 创建新类型阵容
     * @param $type
     * @param int $subtype
     * @param int $activityId
     * @param int $batchNo
     * @return array
     * @throws Exception
     */
    public function createPlayerLineup($type, $subtype = self::LINEUP_SUBTYPE_COMMON, $activityId = 0, $batchNo = 0){
        //如果是活动阵容，必须带着活动ID
        $activityLineupTypeList = array_flip($this->lineupActivityTypeArr);
        if(!empty($activityLineupTypeList[$type])) {
            if(empty($activityId)) {
                E(Constant_Status::LINEUP_ACTIVITY_DIFF);
            } else {
                $activity = Static_Data::getActivityInfo($activityId);
                if($activityLineupTypeList[$type] != $activity['type']) {
                    E(Constant_Status::LINEUP_ACTIVITY_DIFF);
                }
            }
        }
        $nowTime = tt_time();
        //默认战术风格
        $tacticsStyle = Static_Data::getDefaultTacticsStyleList();
        //默认战术
        $defaultTactics = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DEFAULT_TACTICS, true);
        $data = array(
            'id'             => $this->redis->getPlayerLineupCreateId(),
            'type'           => $type,
            'sub_type'           => $subtype,
            'player_id'      => $this->uid,
            'create_time'    => $nowTime,
            'tactic_style'   => json_encode($tacticsStyle),
            'offense_tactic' => $defaultTactics['offense_tactic'],
            'defense_tactic' => $defaultTactics['defense_tactic'],
            'ability'        => 0,
        );

        for ($pos = 1; $pos <= self::STARTERS_MAX_POS; $pos++){
            //设置阵容指定位置卡牌信息
            $this->redis->setLineupCardsInfo($data['id'], $pos, array(
                'cards_id' => 0,
                'player_id' => $this->uid,
                'yoke_level_id' => 0,
                'add_free_throw_accuracy' => 0,
                'add_power' => 0,
            ), $this->playerExpireTime);
        }

        //赛季备选阵容
        if ($type == self::LINEUP_TYPE_SEASON && !empty($subtype)){
            $data['is_spare'] = 1;
        }

        $data['lineup_no'] = $subtype + 1;
        //保存玩家阵容信息
        $this->redis->setLineupInfo($data['id'], $data, $this->playerExpireTime);

        //活动阵容类型
        if(!empty($activityId)) {
            if(empty($activityLineupTypeList[$type])) {
                E(Constant_Status::LINEUP_ACTIVITY_DIFF);
            }
            //设置阵容类型的阵容id
            $this->redis->setPlayerActivityLineupTypeInfo($this->uid, $activityId, $batchNo, $type, $subtype, array('lineup_id' => $data['id']), $this->playerExpireTime);
            //获取玩家类型阵容列表
            $this->redis->setPlayerActivityTypeLineupList($this->uid, $activityId, $batchNo, $type, $data['create_time'], $data['id'], $this->playerExpireTime);

            //设置阵容类型的阵容id
            $activityLineupInfo = array(
                'activity_id' => $activityId,
                'batch_no' => $batchNo,
                'lineup_type' => $type,
                'lineup_sub_type' => $subtype,
                'lineup_id' => $data['id'],
            );
            $this->redis->setPlayerActivityLineupList($this->uid, json_encode($activityLineupInfo), $this->playerExpireTime);
        } else if($type != self::LINEUP_TYPE_DEADLINE_SEASON){
            //设置阵容类型的阵容id
            $this->redis->setPlayerLineupTypeInfo($this->uid, $type, $subtype, array('lineup_id' => $data['id']), $this->playerExpireTime);
            //获取玩家类型阵容列表
            $this->redis->setPlayerTypeLineupList($this->uid, $type, $data['create_time'], $data['id'], $this->playerExpireTime);
        }
        //使用默认战术
        M("User_Tactics")->useTacticsWithLevel($defaultTactics['offense_tactic'], 1);
        M("User_Tactics")->useTacticsWithLevel($defaultTactics['defense_tactic'], 2);
        return $data;
    }

    /**
     * @desc 单位置布阵
     * @param int $lineupId 玩家阵容id
     * @param int $pos 上阵位置
     * @param int $playerCardsId 玩家卡牌id
     * @return array
     * @throws Exception
     */
    /*public function lineup($lineupId, $pos, $playerCardsId){
        $this->addLock();
        if(!tt_is_int($pos) || $pos <= 0){
            E(Constant_Status::PARAM_ERROR);
        }
        $lineupInfo = $this->redis->getLineupInfo($lineupId);
        if(empty($lineupInfo)){
            E(Constant_Status::LINEUP_NOT_EXIST);
        }
        //是否为当前玩家的阵容
        if($lineupInfo['player_id'] != $this->uid){
            E(Constant_Status::LINEUP_NOT_EXIST);
        }
        //获取玩家卡牌信息(验证卡牌是否有效、是否为用户的卡牌)
        $playerCardsInfo = Redis('Cards')->getPlayerCardsInfo($playerCardsId);
        if(empty($playerCardsInfo['state']) || empty($playerCardsInfo['player_id']) || ($playerCardsInfo['player_id'] != $this->uid) || empty($playerCardsInfo['card_id'])){
            E(Constant_Status::PLAYER_CARD_NOT_EXISTS);
        }

        //获取静态卡牌信息
        $staticCardInfo = Static_Data::getCardInfo($playerCardsInfo['card_id']);
        if (empty($staticCardInfo)){
            E(Constant_Status::CARD_NOT_EXISTS);
        }

        $realPos = ($pos <= self::STARTERS_MAX_POS) ? $pos : $pos-self::STARTERS_MAX_POS;
        //验证卡牌位置
        if ($staticCardInfo['position'] != $realPos && $staticCardInfo['pos_options'] != $realPos) {
            E(Constant_Status::LINEUP_CARD_POSITION_DIFF);
        }
        //获取球员模版id
        $staticCardMemberInfo = Static_Data::getCardMemberInfo($staticCardInfo['card_member_id']);

        $maxPos = $this->getMaxPos();
        //超过最大位置
        if($pos > $maxPos){
            E(Constant_Status::LINEUP_POS_ERROR);
        }

        //获取阵容指定位置卡牌信息
        $lineupCardsInfo = $this->redis->getLineupCardsInfo($lineupId, $pos);

        //卡牌已上阵(阵容没有变化)
        if(!empty($lineupCardsInfo['pos_'.$pos]) && $lineupCardsInfo['pos_'.$pos] == $playerCardsId){
            E(Constant_Status::LINEUP_CARD_ALREADY_LINEUP);
        }

        $updateLineupCardsData = array('cards_id' => $playerCardsId);

        //总上场时间
        $totalMatchTime = 0;
        //同样的球员不能出现在一套阵容中
        for ($_pos = 1; $_pos <= $maxPos; $_pos++) {
            $lineupCardsInfoOther = $this->redis->getLineupCardsInfo($lineupId, $_pos);
            //总上场时间
            if (!empty($lineupCardsInfoOther['match_time'])){
                $totalMatchTime += $lineupCardsInfoOther['match_time'];
            }

            // 过滤空位和当前的位置
            if (empty($lineupCardsInfoOther['cards_id']) || $_pos == $pos) {
                continue;
            }

            ///获取玩家卡牌信息
            $playerCardsInfoOther = Redis('Cards')->getPlayerCardsInfo($lineupCardsInfoOther['cards_id']);

            if(empty($playerCardsInfoOther['state']) || empty($playerCardsInfoOther['player_id']) || ($playerCardsInfoOther['player_id'] != $this->uid) || empty($playerCardsInfoOther['card_id'])){
                continue;
            }

            //获取静态卡牌信息
            $otherStaticCardInfo = Static_Data::getCardInfo($playerCardsInfoOther['card_id']);
            if (empty($otherStaticCardInfo)){
                continue;
            }

            // 同样的球员不能出现在一套阵容中
            if ($otherStaticCardInfo['card_member_id'] == $staticCardInfo['card_member_id']) {
                E(Constant_Status::LINEUP_CARD_SAME_TEMPLATE_MEMBER_ID);
            }

            //获取球员模版id
            $otherStaticCardMemberInfo = Static_Data::getCardMemberInfo($otherStaticCardInfo['card_member_id']);
            if ($otherStaticCardMemberInfo['template_member_id'] == $staticCardMemberInfo['template_member_id']) {
                E(Constant_Status::LINEUP_CARD_SAME_TEMPLATE_MEMBER_ID);
            }
        }

        //删除旧卡牌所在阵容列表
        if(!empty($lineupCardsInfo['pos_'.$pos])){
            $oldPlayerCardsId = $lineupCardsInfo['pos_'.$pos];
            $oldLineupIds = $this->redis->getPlayerCardsLineupList($this->uid, $oldPlayerCardsId);
            if(isset($oldLineupIds[$lineupId])){
                unset($oldLineupIds[$lineupId]);
                $this->redis->setPlayerCardsLineupList($this->uid, $oldPlayerCardsId, $oldLineupIds, $this->playerExpireTime);
            }
        }else{
            //剩余出场时间
            $residueMatchTime = self::FULL_MINUTES - $totalMatchTime;
            $residueMatchTime = ($residueMatchTime > 0) ? $residueMatchTime : 0;
            //首发第一次布阵 (默认上场时间)
            if($pos <= self::STARTERS_MAX_POS){
                $updateLineupCardsData['match_time'] = ($residueMatchTime > self::STARTERS_DEFAULT_MINUTES) ? self::STARTERS_DEFAULT_MINUTES : $residueMatchTime;
                //主力不能低于24分钟
                if ($updateLineupCardsData['match_time'] < self::LIMIT_MINUTES){
                    E(Constant_Status::LINEUP_STARTERS_MATCH_TIME_LOW);
                }
            }else{//替补第一次布阵则要验证总上场时间
                $updateLineupCardsData['match_time'] = ($residueMatchTime > self::BENCH_PALYERS_DEFAULT_MINUTES) ? self::BENCH_PALYERS_DEFAULT_MINUTES : $residueMatchTime;
            }
        }

        //保存新卡牌所在阵容列表
        $newLineupIds = $this->redis->getPlayerCardsLineupList($this->uid, $playerCardsId);
        if(!isset($newLineupIds[$lineupId])){
            $newLineupIds[$lineupId] = $lineupId;
            $this->redis->setPlayerCardsLineupList($this->uid, $playerCardsId, $newLineupIds, $this->playerExpireTime);
        }

        //保存新的卡牌阵容
        $this->redis->setLineupCardsInfo($lineupId, $pos, $updateLineupCardsData, $this->playerExpireTime);
        //更新阵容战力
        $this->triggerUpPlayerLineupAbility($this->uid, $lineupId);

        return array($pos => $playerCardsId);
    }*/


    /**
     * @desc 多位置布阵
     * @param int $lineupId 玩家阵容id
     * @param array $playerCardsIdList 玩家卡牌ids
     * @param array $matchTimes 上场时间
     * @param int $activityId 活动id
     * @param array $playerCoachCardsIdList 玩家教练卡牌ids
     * @return array|int
     * @throws Exception
     */
    public function lineupMore($lineupId, $playerCardsIdList, $matchTimes, $activityId = 0, $playerCoachCardsIdList = [], $params=0){
        $this->addLock();
        $now = tt_time();
        $teamIds = $activity = $result = array();
        if(!empty($activityId)) {
            $activity = Static_Data::getServerActivityInfo($this->serverId, $activityId);
            if($activity && !empty($activity['start_time'])) {
                $activity['batch_no'] = date('Ymd', $activity['start_time']);
            }
            if (empty($activity['state']) || $now >= $activity['reward_end_time']) {
                E(Constant_Status::ACTIVITY_NOT_EXIST);
            } else if ($now < $activity['start_time']) {
                E(Constant_Status::ACTIVITY_NOT_BEGIN);
            }
            if(empty($this->lineupActivityTypeArr[$activity['type']])) {
                E(Constant_Status::PARAM_ERROR);
            }
            $activityLineupId = M("User_Lineup")->getActivityLineupIdByType($this->uid, $activityId, $activity['batch_no'], $this->lineupActivityTypeArr[$activity['type']]);
            if($activityLineupId != $lineupId) {
                E(Constant_Status::PARAM_ERROR);
            }
            //获取配置信息
            $args = json_decode($activity['arg'], true);
            $teamIds = $args['team'] ?? 0;
            //限制显示品质
            $showQualities = $args['show_quality'] ?? [];
        }

        $lineupInfo = $this->redis->getLineupInfo($lineupId);
        if(empty($lineupInfo)){
            E(Constant_Status::LINEUP_NOT_EXIST);
        }
        //是否为当前玩家的阵容
        if($lineupInfo['player_id'] != $this->uid){
            E(Constant_Status::LINEUP_NOT_EXIST);
        }

        if(empty($this->lineupTypeExcludeMatchTimeList[$lineupInfo['type']])) {
            if (empty($matchTimes) || !is_array($matchTimes)){
                E(Constant_Status::PARAM_ERROR);
            }
        }

        //如果是活动阵容，必须带着活动ID
        $activityLineupTypeList = array_flip($this->lineupActivityTypeArr);
        if(!empty($activityLineupTypeList[$lineupInfo['type']])) {
            if(empty($activityId)) {
                E(Constant_Status::LINEUP_ACTIVITY_DIFF);
            } else {
                if($activityLineupTypeList[$lineupInfo['type']] != $activity['type']) {
                    E(Constant_Status::LINEUP_ACTIVITY_DIFF);
                }
            }
        }
        //限时联赛阵容
        $deadlineConditions = $deadlineCoachConditions = $saveLineupCardsInfos = array();
        $deadlineSeasonMinAbility = 0;
        if($lineupInfo['type'] == self::LINEUP_TYPE_DEADLINE_SEASON) {
            if(empty($lineupInfo['team_list'])){
                E(Constant_Status::LINEUP_ACTIVITY_DIFF);
            }
            $lineupTeamList = json_decode($lineupInfo['team_list'], true);
            //只能编辑本周||下周的阵容
            if($lineupTeamList['period'] != tt_monday_date_format() && $lineupTeamList['period'] != tt_monday_date_format(1)){
                E(Constant_Status::DEADLINE_LEAGUE_JOIN_END_TIME);
            }
            $staticDeadlineSeason = Static_Data::getDeadLineSeasonInfo($lineupTeamList['deadline_id']);
            if(empty($staticDeadlineSeason['state'])){
                E(Constant_Status::DEADLINE_LEAGUE_PERIOD_CLOSE);
            }
            //限时联赛，如果可以配置教练的情况下一定要上至少1个教练,至少有主教练
            if(!empty($staticDeadlineSeason['coach_condition']) && empty($playerCoachCardsIdList[Model_User_CoachLineup::COACH_TYPE_HEAD])){
                E(Constant_Status::COACH_HEAD_COACH_NOT_EXIST);
            }
            $deadlineConditions = $staticDeadlineSeason['condition'];
            $deadlineCoachConditions = $staticDeadlineSeason['coach_condition'];
            if(!empty($staticDeadlineSeason['min_ability'])){
                $deadlineSeasonMinAbility = $staticDeadlineSeason['min_ability'];
            }
        }

        if($lineupInfo['type'] == self::LINEUP_TYPE_ARENA_PVE) {
            $period = tt_month_third_monday();
            M('User_Arena')->checkOpen($period);
        }
        if($lineupInfo['type'] == self::LINEUP_TYPE_ARENA_TOP) {
            $score = M('User_Arena')->checkInArenaTop(C('APP_INFO.server_id'), $this->uid, self::LINEUP_SUBTYPE_ARENA_ONE);
            if(empty($score)) {
                E(Constant_Status::PARAM_ERROR);
            }
        }

        //巅峰竞技场
        if(in_array($lineupInfo['type'], [self::LINEUP_TYPE_PINNACLE_SPORTS, self::LINEUP_TYPE_PINNACLE_SPORTS_3V3, self::LINEUP_TYPE_PINNACLE_SPORTS_ACTIVITY]) ){//巅峰竞技场
            M('User_PinnacleSports')->checkOpen($lineupInfo['type'], $lineupInfo['sub_type'], $lineupId, $playerCardsIdList);
        }

        $maxPos = $this->getMaxPos($lineupInfo['type']);
        //卡牌租借
        $leaseParamData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_LEASE, true);
        $leaseAble = 0;
        if(!empty($leaseParamData['lineup_types']) &&  in_array($lineupInfo['type'], $leaseParamData['lineup_types'])){
            $leaseAble = 1;
        }

        //获取所有卡牌id数组
        $playerCardsIdValueArr = array_values($playerCardsIdList);
        $cardMemberIdArr = $templateMemberIdArr = $updateLineupCardsData = $cardPowerList = array();
        //工资配置
        $simulateTypeRow = Static_CrossData::getSimulateFightType(Model_User_Simulate::SIMULATE_TYPE[0]);
        $contract = 0;
        $simulateCardsCache = [];
        //同样的球员不能出现在一套阵容中
        for ($_pos = 1; $_pos <= $maxPos; $_pos++) {
            $lineupCardsInfo = $this->redis->getLineupCardsInfo($lineupId, $_pos);
            //本次布阵有位置
            if (!empty($playerCardsIdList[$_pos]) || $lineupInfo['type'] == self::LINEUP_TYPE_SIMULATE){
                $cardsId = $playerCardsIdList[$_pos]??0;
                $simulateCardRow = [];
                ///获取玩家卡牌信息
                if($lineupInfo['type'] == self::LINEUP_TYPE_SIMULATE){
                    if(empty($cardsId)) {
                        $updateLineupCardsData[$_pos] = [
                            'cards_id' => 0,
                            'player_id' => $this->uid,
                            'ability' => 0,
                            'yoke_level_id' =>0
                        ];
                        continue;
                    }
                    $simulateCardRow = Static_CrossData::getSimulateCardsRow($cardsId);
                    $playerCardsInfoOther = ['player_id'=>$this->uid, 'card_id'=>$simulateCardRow['card_id'], 'star'=>5, 'duty_ids'=>$simulateCardRow['duty_ids']];
                    $simulateCardsCache[$_pos] = $simulateCardRow['card_id'];
                }else{
                    $playerCardsInfoOther = Redis('Cards')->getPlayerCardsInfo($cardsId);
                    if(empty($playerCardsInfoOther['state']) || empty($playerCardsInfoOther['player_id']) || empty($playerCardsInfoOther['card_id'])){
                        E(Constant_Status::PLAYER_CARD_NOT_EXISTS);
                    }

                    //玩家id不一致判断是否是租借卡牌
                    if($playerCardsInfoOther['player_id'] != $this->uid){
                        //租借来的卡牌 只能上阵公会阵容
                        if(!$leaseAble || empty($playerCardsInfoOther['lease_state']) || empty($playerCardsInfoOther['lease_player_id']) || $playerCardsInfoOther['lease_state'] != Model_User_Lease::LEASE_STATE_TRANSFER || $playerCardsInfoOther['lease_player_id'] != $this->uid){
                            E(Constant_Status::PLAYER_CARD_NOT_EXISTS);
                        }
                    }

                    //本人卡牌，租借中 所有阵容都不能上阵
                    if($playerCardsInfoOther['player_id'] == $this->uid){
                        if(!empty($playerCardsInfoOther['lease_state']) || !empty($playerCardsInfoOther['lease_player_id'])){
                            E(Constant_Status::PLAYER_CARDS_LEASEING_LINEUP);
                        }
                    }
                }


                //获取静态卡牌信息
                $otherStaticCardInfo = Static_Data::getCardInfo($playerCardsInfoOther['card_id']);
                if (empty($otherStaticCardInfo)){
                    E(Constant_Status::CARD_NOT_EXISTS);
                }

                //限制卡牌球队
                if(!empty($teamIds) && !in_array($otherStaticCardInfo['team_id'], $teamIds)) {
                    E(Constant_Status::LINEUP_CARD_POSITION_DIFF);
                }

                //限制显示卡牌品质
                if(!empty($showQualities) && !in_array($otherStaticCardInfo['show_quality'], $showQualities)) {
                    E(Constant_Status::LINEUP_CARD_POSITION_DIFF);
                }

                //限时联赛阵容
                if($lineupInfo['type'] == self::LINEUP_TYPE_DEADLINE_SEASON) {
                    foreach ($deadlineConditions as $typeField => $condList){
                        if(empty($otherStaticCardInfo[$typeField]) || !in_array($otherStaticCardInfo[$typeField], $condList)){
                            E(Constant_Status::DEADLINE_LINEUP_CARDS_ERROR);
                        }
                    }
                }

                if($lineupInfo['type'] == self::LINEUP_TYPE_BIG_THREE) {
                    //验证卡牌位置(替补不验证)
                    if (!in_array($otherStaticCardInfo['position'], self::THREE_POS_RULE[$_pos]) && !in_array($otherStaticCardInfo['pos_options'], self::THREE_POS_RULE[$_pos])) {
                        E(Constant_Status::LINEUP_CARD_POSITION_DIFF);
                    }
                } else if($lineupInfo['type'] == self::LINEUP_TYPE_SIMULATE){

                }else {
                    //验证卡牌位置(替补不验证)
                    if ($_pos <= self::STARTERS_MAX_POS && $otherStaticCardInfo['position'] != $_pos && $otherStaticCardInfo['pos_options'] != $_pos) {
                        E(Constant_Status::LINEUP_CARD_POSITION_DIFF);
                    }
                    //是否有空时间
                    if (empty($matchTimes[$_pos])){
                        E(Constant_Status::LINEUP_MATCH_TIME_POS_EMPTY_TIME);
                    }

                }

                //同样的球员不能出现在一套阵容中
                if (!empty($cardMemberIdArr) && in_array($otherStaticCardInfo['card_member_id'], $cardMemberIdArr)){
                    E(Constant_Status::LINEUP_CARD_SAME_TEMPLATE_MEMBER_ID);
                }
                $cardMemberIdArr[] = $otherStaticCardInfo['card_member_id'];

                //获取球员模版id
                $otherStaticCardMemberInfo = Static_Data::getCardMemberInfo($otherStaticCardInfo['card_member_id']);
                if (!empty($templateMemberIdArr) && in_array($otherStaticCardMemberInfo['template_member_id'], $templateMemberIdArr)){
                    E(Constant_Status::LINEUP_CARD_SAME_TEMPLATE_MEMBER_ID);
                }
                if($lineupInfo['type'] == Model_User_Lineup::LINEUP_TYPE_SIMULATE){//工资
                    $fantasyMemberRow = Static_CrossData::getFantasyMemberExtraInfo($simulateCardRow['fantasy_id']);
                    $contract += $fantasyMemberRow['salary']??$simulateCardRow['contract']??0;
                }
                $templateMemberIdArr[] = $otherStaticCardMemberInfo['template_member_id'];

                //更新布阵卡牌数据
                $updateLineupCardsData[$_pos] = array('cards_id' => $cardsId, 'player_id' => $this->uid);
                $cardPowerList[$_pos] = $otherStaticCardInfo['power'];

                //保存新卡牌所在阵容列表
                $newLineupIds = $this->redis->getPlayerCardsLineupList($this->uid, $cardsId);
                if(!isset($newLineupIds[$lineupId])){
                    $newLineupIds[$lineupId] = intval($lineupId);
                    $this->redis->setPlayerCardsLineupList($this->uid, $cardsId, $newLineupIds, $this->playerExpireTime);
                }

            }else{
                //不允许为空
                E(Constant_Status::LINEUP_CARD_POS_EMPTY);
            }

            //删除旧卡牌所在阵容列表
            if (!empty($lineupCardsInfo['cards_id']) && !in_array($lineupCardsInfo['cards_id'], $playerCardsIdValueArr)){

                $oldPlayerCardsId = $lineupCardsInfo['cards_id'];
                $oldLineupIds = $this->redis->getPlayerCardsLineupList($this->uid, $oldPlayerCardsId);
                if(isset($oldLineupIds[$lineupId])){
                    unset($oldLineupIds[$lineupId]);
                    $this->redis->setPlayerCardsLineupList($this->uid, $oldPlayerCardsId, $oldLineupIds, $this->playerExpireTime);
                }
            }
        }

        if($lineupInfo['type'] == Model_User_Lineup::LINEUP_TYPE_SIMULATE && empty($params)){//模拟战
            if($contract > $simulateTypeRow['contract_max_num']){//工资
                E(Constant_Status::FANTASY_TEAM_MEMBER_SALARY_MAX);
            }
        }
        //验证跨服竞技场巅峰赛阵容1和阵容2不能出现相同球员
        if($lineupInfo['type'] == self::LINEUP_TYPE_ARENA_TOP) {
            $otherLineupTempMemberIds = $this->getLineupCardsTempMemberIds($lineupInfo['type'], array(self::LINEUP_SUBTYPE_ARENA_ONE, self::LINEUP_SUBTYPE_ARENA_TOW), $maxPos, $lineupInfo['sub_type']);
            $hasDiff = array_intersect($otherLineupTempMemberIds, $templateMemberIdArr);
            if(!empty($hasDiff)) {
                E(Constant_Status::ARENA_LINEUP_SAME_TEMPLATE_MEMBER);
            }
        }

        //剔除不需要配置上场时间得阵容
        if(empty($this->lineupTypeExcludeMatchTimeList[$lineupInfo['type']])) {
            //总上场时间
            $totalMatchTime = 0;

            for ($_pos = 1; $_pos <= $maxPos; $_pos++) {
                // 空位置不允许设置上场时间
                if (empty($playerCardsIdList[$_pos]) && !empty($matchTimes[$_pos])) {
                    E(Constant_Status::LINEUP_EMPTY_POS_SET_MATCH_TIME);
                }

                $currPosMatchTime = !empty($matchTimes[$_pos]) ? $matchTimes[$_pos] : 0;

                //主力不能低于24分钟
                if ($_pos <= self::STARTERS_MAX_POS){
                    if ($currPosMatchTime < self::LIMIT_MINUTES){
                        E(Constant_Status::LINEUP_STARTERS_MATCH_TIME_LOW);
                    }
                }else{
                    //替补不能高于24分钟
                    if ($currPosMatchTime > self::LIMIT_MINUTES){
                        E(Constant_Status::LINEUP_BENCH_PALYERS_MATCH_TIME_HIGH);
                    }
                }

                $totalMatchTime += $currPosMatchTime;
            }

            //总出场时间
            if ($totalMatchTime != self::FULL_MINUTES){
                E(Constant_Status::LINEUP_MATCH_TIME_ERROR);
            }
        }

        //教练布阵
        $coachLineupInfo = M('User_CoachLineup')->lineupMore($lineupId, $playerCoachCardsIdList, $deadlineCoachConditions);
        if (isset($coachLineupInfo['add_power'])) {
            //玩家卡牌能力值最大到99,100属于5人NPC(不能上场48分钟)
            $cardMaxPowerId = 99;
            foreach ($cardPowerList as $_pos => $powerId) {
                //这里直接用静态数据的ID + 增长值(属于约定)
                $maxPower = min($powerId + (int)$coachLineupInfo['add_power'], $cardMaxPowerId);
                $updateLineupCardsData[$_pos]['add_power'] = $maxPower - $powerId;
            }
        }
        if (isset($coachLineupInfo['add_free_throw_accuracy'])) {
            foreach ($updateLineupCardsData as $_pos => $updateLineupCardsRow){
                $updateLineupCardsData[$_pos]['add_free_throw_accuracy'] = (int)$coachLineupInfo['add_free_throw_accuracy'];
            }
        }

        //更新阵容位置卡牌及上场时间
        foreach ($updateLineupCardsData as $_pos => $updateLineupCardsRow){
            //出场时间
            $updateLineupCardsRow['match_time'] = $matchTimes[$_pos] ?? 0;
            //保存新的卡牌阵容
            $this->redis->setLineupCardsInfo($lineupId, $_pos, $updateLineupCardsRow, $this->playerExpireTime);
            $saveLineupCardsInfos[$_pos] = $updateLineupCardsRow;
        }

        //限时联赛最低阵容限制
        if($lineupInfo['type'] == self::LINEUP_TYPE_DEADLINE_SEASON && !empty($deadlineSeasonMinAbility)) {
            $tmpLineupAbility = $this->getTemporaryLineupAbility($lineupId, $saveLineupCardsInfos, $coachLineupInfo);
            if($tmpLineupAbility < $deadlineSeasonMinAbility){
                E(Constant_Status::LINEUP_MIN_ABILITY_LIMIT);
            }
            $result['tmp'] = $tmpLineupAbility;
        }

        if($lineupInfo['type'] == self::LINEUP_TYPE_SIMULATE){
            //需要异步队列
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SIMULATE, $lineupId, 'saveSimulatePlayerLineup', array('lineup_id' => $lineupId, 'player_id'=>$this->uid));
        }

        //更新羁绊
        M('User_PlayerYoke')->triggerSetPlayerYoke($this->uid, $lineupId);

        //更新阵容战力
        $this->triggerUpPlayerLineupAbility($this->uid, $lineupId);
        //触发阵容巨星时刻更新
        $this->triggerUpdateGiantMoment($this->uid, $lineupId);

        $nowTime = tt_time();
        //更换一次球员
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_CHANGE_LINEUP => 1,
        ], $this->uid, $nowTime, array(), tt_monday_date_format());

        return $result;
    }

    /**
     * 检测阵容下子类型阵容不能有重名卡
     * @param $lineupType
     * @param $subTypeList
     * @param $maxPos
     * @return array
     * @throws Exception
     */
    public function getLineupCardsTempMemberIds($lineupType, $subTypeList, $maxPos, $lineupSubType) {
        if(!in_array($lineupSubType, $subTypeList)) {
            E(Constant_Status::PARAM_ERROR);
        }
        //根据类型获取阵容ID
        $tempMemberList = array();
        foreach ($subTypeList as $subType) {
            if($subType == $lineupSubType) {
                continue;
            }
            $lineupId = M('User_Lineup')->getLineupIdByType($this->uid, $lineupType, $subType);
            if(empty($lineupId)) {
                continue;
            }
            for ($_pos = 1; $_pos <= $maxPos; $_pos++) {
                $lineupCardsInfo = $this->redis->getLineupCardsInfo($lineupId, $_pos);
                if(empty($lineupCardsInfo['cards_id'])) {
                    continue;
                }
                $playerCardsInfo = Redis('Cards')->getPlayerCardsInfo($lineupCardsInfo['cards_id']);
                //获取静态卡牌信息
                $staticCardInfo = Static_Data::getCardInfo($playerCardsInfo['card_id']);
                $staticCardMemberInfo = Static_Data::getCardMemberInfo($staticCardInfo['card_member_id']);
                $tempMemberList[] = $staticCardMemberInfo['template_member_id'];
            }
        }

        return $tempMemberList;
    }

    /**
     * @desc 更新上场时间
     * @param int $lineupId 玩家阵容id
     * @param array $matchTimes 玩家卡牌id
     * @return array
     * @throws Exception
     */
    public function updateMatchTime($lineupId, $matchTimes){
        $this->addLock();
        $lineupInfo = $this->redis->getLineupInfo($lineupId);
        if(empty($lineupInfo)){
            E(Constant_Status::LINEUP_NOT_EXIST);
        }
        //是否为当前玩家的阵容
        if($lineupInfo['player_id'] != $this->uid){
            E(Constant_Status::LINEUP_NOT_EXIST);
        }

        //剔除不需要配置上场时间得阵容
        if(!empty($this->lineupTypeExcludeMatchTimeList[$lineupInfo['type']])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $maxPos = $this->getMaxPos();

        $totalMatchTime = 0;

        for ($_pos = 1; $_pos <= $maxPos; $_pos++) {
            $lineupCardsInfoOther = $this->redis->getLineupCardsInfo($lineupId, $_pos);
            //每个位置都必须有卡牌
            if (empty($lineupCardsInfoOther['cards_id'])){
                E(Constant_Status::LINEUP_NOT_FULL);
            }

            // 空位置不允许设置上场时间
            if (empty($lineupCardsInfoOther['cards_id']) && !empty($matchTimes[$_pos])) {
                E(Constant_Status::LINEUP_EMPTY_POS_SET_MATCH_TIME);
            }

            $currPosMatchTime = !empty($matchTimes[$_pos]) ? $matchTimes[$_pos] : 0;

            //主力不能低于24分钟
            if ($_pos <= self::STARTERS_MAX_POS){
                if ($currPosMatchTime < self::LIMIT_MINUTES){
                    E(Constant_Status::LINEUP_STARTERS_MATCH_TIME_LOW);
                }
            }else{
                //替补不能高于24分钟
                if ($currPosMatchTime > self::LIMIT_MINUTES){
                    E(Constant_Status::LINEUP_BENCH_PALYERS_MATCH_TIME_HIGH);
                }
            }

            $totalMatchTime += $currPosMatchTime;

            //设置出场时间
            if (!empty($lineupCardsInfoOther['cards_id'])){
                //是否有空时间
                if (empty($currPosMatchTime)){
                    E(Constant_Status::LINEUP_MATCH_TIME_POS_EMPTY_TIME);
                }

                $this->redis->setLineupCardsInfo($lineupId, $_pos, array('match_time' => $currPosMatchTime), $this->playerExpireTime);
            }
        }

        //总出场时间
        if ($totalMatchTime != self::FULL_MINUTES){
            E(Constant_Status::LINEUP_MATCH_TIME_ERROR);
        }

        //更新阵容战力
        $this->triggerUpPlayerLineupAbility($this->uid, $lineupId);
        return $matchTimes;
    }

    /**
     * @desc 获取登陆阵容信息
     * @throws Exception
     */
    public function getLoginLineupList(){
        $res = array();
        $lineupIdArr = array();

        $coachPos = M('User_CoachLineup')->getMaxPos($this->uid);

        foreach ($this->lineupTypeArr as $lineupType => $lineupConfig){
            $lineupIdArr[] = $this->redis->getPlayerTypeLineupList($this->uid, $lineupType);
        }

        //玩家活动类阵容
        $activityLineupList = $this->redis->getPlayerActivityLineupList($this->uid);
        $activityList = array();
        if(!empty($activityLineupList)) {
            $now = tt_time();
            $activityCardsLineupList = $activityCardsCoachLineupList = [];
            $poss = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10];
            $coachPoss = [];
            foreach ($activityLineupList as $activityLineupInfo) {
                $info = json_decode($activityLineupInfo, true);
                $activity = Static_Data::getServerActivityInfo($this->serverId, $info['activity_id']);
                $isValid = 1;
                if (empty($activity['state']) || $now >= $activity['reward_end_time']) {
                    $isValid = 0;
                } else if ($now < $activity['start_time']) {
                    $isValid = 0;
                }
                if(empty($isValid)) {
                    //清除当前过期数据
                    $this->redis->remPlayerActivityLineupList($this->uid, $activityLineupInfo);
                    $this->redis->remPlayerActivityTypeLineupList($this->uid, $info['activity_id'], $info['batch_no'], $info['lineup_type'], $info['lineup_id']);
                    $this->redis->delPlayerActivityLineupTypeInfo($this->uid, $info['activity_id'], $info['batch_no'], $info['lineup_type'], $info['lineup_sub_type']);
                    $lineupCardsInfos = $this->redis->getLineupCardsInfos($info['lineup_id'], $poss, ['cards_id']);
                    //标记该阵容为无效阵容
                    Redis('Lineup')->setLineupInfo($info['lineup_id'], array('is_invalid'=>1), $this->playerExpireTime);

                    foreach ($lineupCardsInfos as $lineupCardsInfo) {
                        $activityCardsLineupList[$lineupCardsInfo['cards_id']][$info['lineup_id']] = $info['lineup_id'];
                    }

                    //教练
                    for ($pos = 1; $pos <= $coachPos; $pos++){
                        $coachPoss[] = $pos;
                    }
                    $coachLineupCardsInfos = Redis('CoachLineup')->getLineupCardsInfos($info['lineup_id'], $coachPoss, ['cards_id']);
                    foreach ($coachLineupCardsInfos as $coachLineupCardsInfo) {
                        $activityCardsCoachLineupList[$coachLineupCardsInfo['cards_id']][$info['lineup_id']] = $info['lineup_id'];
                    }
                } else {
                    $activityList[$info['lineup_id']] = $info;
                    $lineupIdArr[] = array($info['lineup_id']);
                }
            }

            //清除卡牌对应的阵容数据
            foreach ($activityCardsLineupList as $cardsId => $lineupList) {
                if(empty($cardsId)) {
                    continue;
                }
                $oldLineupList = $this->redis->getPlayerCardsLineupList($this->uid, $cardsId);
                foreach ($lineupList as $lineupId) {
                    unset($oldLineupList[$lineupId]);
                }
                $this->redis->setPlayerCardsLineupList($this->uid, $cardsId, $oldLineupList, $this->playerExpireTime);
            }

            //清除卡牌对应的阵容数据-教练
            foreach ($activityCardsCoachLineupList as $cardsId => $lineupList) {
                if(empty($cardsId)) {
                    continue;
                }
                $oldCoachLineupList = Redis('CoachLineup')->getPlayerCardsLineupList($this->uid, $cardsId);
                foreach ($lineupList as $lineupId) {
                    unset($oldCoachLineupList[$lineupId]);
                }
                Redis('CoachLineup')->setPlayerCardsLineupList($this->uid, $cardsId, $oldCoachLineupList, $this->playerExpireTime);
            }
        }

        //限时联赛阵容
        $deadlineLineups = M("User_DeadlineSeason")->getDeadlineSeasonLineupList();
        if($deadlineLineups){
            $lineupIdArr[] = $deadlineLineups;
        }
        if(!empty($lineupIdArr)) {
            foreach ($lineupIdArr as $lineupIds){
                foreach ($lineupIds as $lineupId) {
                    //获取阵容信息
                    $lineupInfo = $this->redis->getLineupInfo($lineupId, ['is_spare', 'type', 'sub_type', 'lineup_no', 'ability']);
                    $cardList = $coachCardList = [];
                    $poss = [];
                    $maxPos = $this->getMaxPos($lineupInfo['type']);
                    for ($pos = 1; $pos <= $maxPos; $pos++){
                        $poss[] = $pos;
                    }
                    $lineupCardsInfos = $this->redis->getLineupCardsInfos($lineupId, $poss, ['cards_id']);
                    foreach ($poss as $k => $pos) {
                        if ($lineupCardsInfos[$k]['cards_id']){
                            $cardList[$pos] = $lineupCardsInfos[$k]['cards_id'];
                        }
                    }

                    //教练组阵容
                    if ($coachPos) {
                        $poss = [];
                        for ($pos = 1; $pos <= $coachPos; $pos++){
                            $poss[] = $pos;
                        }
                        $lineupCardsInfos = Redis('CoachLineup')->getLineupCardsInfos($lineupId, $poss, ['cards_id']);
                        foreach ($poss as $k => $pos) {
                            if ($lineupCardsInfos[$k]['cards_id']) {
                                $coachCardList[$pos] = $lineupCardsInfos[$k]['cards_id'];
                            }
                        }
                    }

                    $res[$lineupId]['list'] = $cardList;
                    $res[$lineupId]['coach_list'] = $coachCardList;
                    $res[$lineupId]['type'] = $lineupInfo['type'];
                    $res[$lineupId]['subtype'] = $lineupInfo['sub_type'];

                    $res[$lineupId]['is_spare'] = !empty($lineupInfo['is_spare']) ? $lineupInfo['is_spare'] : 0;
                    $res[$lineupId]['lineup_no'] = $lineupInfo['lineup_no'];
                    $res[$lineupId]['ability'] = $lineupInfo['ability'];
                    //活动信息
                    $res[$lineupId]['extra_info'] = !empty($activityList[$lineupId]) ? $activityList[$lineupId] : [];
                }
            }
        }

        return $res;
    }

    /**
     * @desc 用于内部获取，所有阵容字段都包括
     * @param $lineupId
     * @return array
     */
    public function getLineupInfoAll($lineupId, $withCoach = false){
        $lineupInfo = $this->redis->getLineupInfo($lineupId);

        $lineupCardsArr = array();
        $maxPos = $this->getMaxPos($lineupInfo['type']);
        $poss = [];
        for ($pos = 1; $pos <= $maxPos; $pos ++){
            $poss[] = $pos;
        }
        $lineupCardsInfos = $this->redis->getLineupCardsInfos($lineupId, $poss, ['cards_id', 'player_id', 'match_time', 'yoke_level_id', 'add_power', 'add_free_throw_accuracy']);
        foreach ($lineupCardsInfos as $k => $lineupCardsInfo) {
            $lineupCardsArr[$poss[$k]] = $lineupCardsInfo;
        }

        $lineupInfo['id'] = $lineupId;

        $coachLineupInfo = $coachCardsAttr = [];
        if ($withCoach) {
            $coachLineupInfo = Redis('CoachLineup')->getLineupInfo($lineupId);
            $coachCardsAttr = $this->getCoachCardList($lineupId, $coachLineupInfo);
        }
        return array(
            'lineup_info' => $lineupInfo,
            'lineup_cards' => $lineupCardsArr,
            'coach_lineup_info' => $coachLineupInfo,
            'coach_lineup_cards' => $coachCardsAttr
        );
    }

    /**
     * 获取教练组卡牌列表
     * @param $lineupId
     * @param $lineupInfo
     * @param $isOther
     * @return array
     */
    private function getCoachCardList($lineupId, $lineupInfo, $isOther = false)
    {
        $coachCardsAttr = [];
        if (!empty($lineupInfo['update_time'])) {
            $playerId = !empty($lineupInfo['player_id']) ? $lineupInfo['player_id'] : $this->uid;
            $coachPos = M('User_CoachLineup')->getMaxPos($playerId);

            $poss = [];
            for ($pos = 1; $pos <= $coachPos; $pos ++){
                $poss[] = $pos;
            }
            $posCardsList = [];
            $lineupCardsInfos = Redis('CoachLineup')->getLineupCardsInfos($lineupId, $poss);
            foreach ($lineupCardsInfos as $k => $lineupCardsInfo) {
                if (empty($lineupCardsInfo['cards_id'])) {
                    continue;
                }
                unset($lineupCardsInfo['player_id']);
                $coachCardsAttr[$poss[$k]] = $lineupCardsInfo;
                $posCardsList[$poss[$k]] = $lineupCardsInfo['cards_id'];
            }

            if ($isOther && $posCardsList) {
                $poss = array_keys($posCardsList);
                $cardsIds = array_values($posCardsList);
                $cardsInfos = Redis('CoachCards')->getPlayerCardsInfos($cardsIds, ['three_points', 'two_points',
                    'assists', 'rebounds', 'steals', 'blocks', 'two_points_accuracy', 'three_points_accuracy', 'cp_defense',
                    'pass', 'ability', 'card_id', 'star', 'level', 'player_badge_ids']);
                $cardsInfos = Model_User_CoachLineup::addCoachBadgesToCards($cardsInfos);
                foreach ($cardsInfos as $k => $cardsInfo) {
                    $coachCardsAttr[$poss[$k]] = array_merge($coachCardsAttr[$poss[$k]], $cardsInfo);
                }
            }
        }
        return $coachCardsAttr;
    }

    /**
     * 玩家展示阵容数据
     * @param $lineupId
     * @return array
     */
    public function showLineupInfo($lineupId, $lineupInfo = []) {
        if (!$lineupInfo) {
            $lineupInfo = $this->redis->getLineupInfo($lineupId, ['ability']);
        }
        $lineupCardsArr = $this->getLineupCards($lineupId, ['card_id', 'name', 'aggress', 'level', 'star', 'duty_ids', 'ability', 'skin_id', 'skin_time', 'show_quality']);
        return array('lineup_info' => $lineupInfo, 'lineup_cards' => $lineupCardsArr);
    }

    /**
     * @desc 获取玩家阵容信息(用于返回给前端,只有指定字段)
     * @param $lineupId
     * @return array
     * @throws Exception
     */
    public function getLineupInfo($lineupId, $lineupInfo = []){
        $cardsList = $coachCardsList = array();
        $isOther = false;
        if (!$lineupInfo) {
            $lineupInfo = $this->redis->getLineupInfo($lineupId);
        } else {
            $isOther = true;
        }
        $lineupInfo['ability'] = !empty($lineupInfo['ability']) ? $lineupInfo['ability'] : 0;
        if(empty($lineupInfo['player_id'])){
            return array('lineup_info' => $lineupInfo, 'lineup_cards' => $cardsList, 'coach_lineup_cards' => $coachCardsList);
        }
        //卡牌租借
        $leaseParamData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_LEASE, true);
        $leaseAble = 0;
        if(!empty($leaseParamData['lineup_types']) &&  in_array($lineupInfo['type'], $leaseParamData['lineup_types'])){
            $leaseAble = 1;
        }
        $maxPos = $this->getMaxPos($lineupInfo['type']);
        $poss = array();
        for ($pos = 1; $pos <= $maxPos; $pos++){
            $poss[] = $pos;
        }
        $lineupCardsInfos = $this->redis->getLineupCardsInfos($lineupId, $poss, ['cards_id', 'match_time', 'yoke_level_id', 'add_power', 'add_free_throw_accuracy']);
        $playerCardsInfos = [];
        if ($isOther) {
            $cardsIds = [];
            foreach ($lineupCardsInfos as $k => $lineupCardsInfo) {
                $cardsIds[$k] = (int)$lineupCardsInfo['cards_id'];
            }
            $playerCardsInfos = Redis('Cards')->getPlayerCardsInfos($cardsIds, array('card_id', 'name', 'star', 'level', 'ability', 'duty_ids', 'skin_id', 'skin_time', 'lease_state', 'lease_player_id', 'show_quality'));
        }
        for ($pos = 1; $pos <= $maxPos; $pos++){
            $lineupCardsInfo = $lineupCardsInfos[$pos - 1];
            if (!empty($lineupCardsInfo['cards_id'])){
                $cardsList[$pos] = array(
                    'cards_id' => $lineupCardsInfo['cards_id'],
                    'yoke_level_id' => $lineupCardsInfo['yoke_level_id'],
                    'match_time' => !empty($lineupCardsInfo['match_time']) ? $lineupCardsInfo['match_time'] : 0,
                    'add_power' => !empty($lineupCardsInfo['add_power']) ? $lineupCardsInfo['add_power'] : 0,
                    'add_free_throw_accuracy' => !empty($lineupCardsInfo['add_free_throw_accuracy']) ? $lineupCardsInfo['add_free_throw_accuracy'] : 0,
                );
                if (isset($playerCardsInfos[$pos - 1])) {
                    $cardsList[$pos] = array_merge($cardsList[$pos], $playerCardsInfos[$pos - 1]);
                    if(!empty($cardsList[$pos]['lease_state']) || !empty($cardsList[$pos]['lease_player_id'])){
                        //非公会战阵容 不能上阵
                        if(!$leaseAble){
                           E(Constant_Status::PLAYER_CARDS_IS_LEASEING);
                        }else{
                            //公会战阵容 只能当前租借玩家上阵
                            if(!empty($lineupInfo['player_id']) && !empty($cardsList[$pos]['lease_player_id']) && $lineupInfo['player_id'] != $cardsList[$pos]['lease_player_id']){
                                E(Constant_Status::PLAYER_CARDS_IS_LEASEING);
                            }
                        }
                    }
                    $cardsList[$pos]['skin_id'] = (int)$cardsList[$pos]['skin_id'];
                    $cardsList[$pos]['skin_time'] = (int)$cardsList[$pos]['skin_time'];
                }
            }else{
                $cardsList[$pos] = array();
            }
        }

        $lineupInfo['id'] = $lineupId;
        $coachLineupInfo = Redis('CoachLineup')->getLineupInfo($lineupId);
        $coachCardsList = $this->getCoachCardList($lineupId, $coachLineupInfo, $isOther);
        unset($lineupInfo['create_time'], $lineupInfo['player_id']);
        if ($coachLineupInfo) {
            unset($coachLineupInfo['player_id']);
        }
        return array(
            'lineup_info' => $lineupInfo,
            'lineup_cards' => $cardsList,
            'coach_lineup_info' => $coachLineupInfo,
            'coach_lineup_cards' => $coachCardsList
        );
    }

    /**
     * @desc 根据阵容类型查看他人阵容信息
     * @param $playerId
     * @param $lineupType
     * @param $subtype
     * @return array|bool|int|string
     * @throws Exception
     */
    public function getOtherLineupInfoByType($playerId, $lineupType, $subtype = Model_User_Lineup::LINEUP_SUBTYPE_COMMON){
        //战力
        $lineupTypeInfo = Redis('Lineup')->getPlayerLineupTypeInfo($playerId, $lineupType, $subtype, ['lineup_id']);
        if (empty($lineupTypeInfo['lineup_id'])) {
            $lineupTypeInfo = $this->getOtherLineupTypeInfoByDbCache($playerId, $lineupType, $subtype);
        }

        if (empty($lineupTypeInfo['lineup_id'])){
            E(Constant_Status::LINEUP_NOT_EXIST);
        }

        return $this->getOtherLineupInfo($lineupTypeInfo['lineup_id']);
    }

    /**
     * @desc 获取玩家自身阵容
     * @param $playerId
     * @param $lineupType
     * @param $subtype
     * @return array|bool|int|string
     * @throws Exception
     */
    public function getLineupInfoByType( $lineupType, $subtype = Model_User_Lineup::LINEUP_SUBTYPE_COMMON){
        return $this->getOtherLineupInfoByType($this->uid, $lineupType, $subtype);
    }

    /**
     * @desc 查看他人阵容信息
     * @param $lineupId
     * @return array
     * @throws Exception
     */
    public function getOtherLineupInfo($lineupId){
        $lineupInfo = $this->redis->getLineupInfo($lineupId);

        if (!empty($lineupInfo)){
            $playerId = $lineupInfo['player_id'];
            $player = Redis('Player')->getPlayerById($playerId, ['user_code']);
            $result = $this->setPlayerId($playerId)->getLineupInfo($lineupId, $lineupInfo);
            $result['user_code'] = $player['user_code'];
        }else{
            $result = $this->getOtherLineupInfoByDbCache($lineupId);
        }

        //玩家当前用的地板ID
        $playerId = Redis('Player')->getPlayerIdByCode($result['user_code']);
        $playerStadiumInfo = Redis('PlayerStadium')->getPlayerStadium($playerId, ['use_floor_id']);
        $result['use_floor_id'] = (int)$playerStadiumInfo['use_floor_id'];

        return $result;
    }

    /**
     * @desc 获取阵容缓存信息
     * @param $lineupId
     * @return array|bool|int|string
     * @throws Exception
     */
    public function getOtherLineupInfoByDbCache($lineupId){
        //临时缓存是否有数据
        $result = $this->redis->getPlayerLineupInfoCache($lineupId);
        if (empty($result)){
            //从mysql读取
            $result = $this->getOtherLineupInfoByDb($lineupId);
        }

        return $result;
    }

    /**
     *  @desc 查看他人阵容信息(mysql)
     * @param $lineupId
     * @return array
     * @throws Exception
     */
    public function getOtherLineupInfoByDb($lineupId){
        $lineupInfo = Dao("Game_PlayerLineup")->find('id = ?', array($lineupId));

        $playerId = $lineupInfo['player_id'];
        $player = Redis('Player')->getPlayerById($playerId, ['user_code']);
        $result = $this->getLineupInfoByDb($lineupId, $lineupInfo);
        $result['user_code'] = $player['user_code'];

        $this->redis->setPlayerLineupInfoCache($lineupId, $result, Model_User_Player::CACHE_MYSQL_EXPIRE);

        return $result;
    }

    /**
     * @desc 获取玩家阵容信息 mysql(用于返回给前端,只有指定字段)
     * @param $lineupId
     * @param $lineupInfo
     * @return array
     * @throws Exception
     */
    public function getLineupInfoByDb($lineupId, $lineupInfo = []){
        $cardsList = array();

        if (!$lineupInfo) {
            $lineupInfo = Dao("Game_PlayerLineup")->find('id = ?', array($lineupId));
        }

        $lineupInfo['ability'] = !empty($lineupInfo['ability']) ? $lineupInfo['ability'] : 0;
        if(empty($lineupInfo['player_id'])){
            return array('lineup_info' => $lineupInfo, 'lineup_cards' => $cardsList);
        }

        $list = Dao('Game_PlayerLineupCards')->querySql('SELECT lc.pos,lc.cards_id,lc.yoke_level_id,lc.add_free_throw_accuracy,lc.add_power,lc.match_time,pc.card_id,pc.star,pc.level,pc.ability,pc.duty_ids,pc.skin_id,pc.skin_time,pc.show_quality FROM player_lineup_cards as lc LEFT JOIN player_cards AS pc ON lc.cards_id=pc.id WHERE lc.lineup_id='.$lineupId);

        if (!empty($list)){
            foreach ($list as $row){
                $cardsList[$row['pos']] = $row;
            }
        }

        $coachLineupInfo = Dao('Game_PlayerCoachLineup')->find('id = ?', [$lineupId]);
        $list = Dao('Game_PlayerCoachLineupCards')->querySql('SELECT 
    lc.pos,lc.cards_id,lc.offense_addition,lc.defense_addition,
    pc.card_id,pc.star,pc.level,pc.ability,pc.three_points,pc.two_points,pc.assists,pc.rebounds,
    pc.steals,pc.blocks,pc.two_points_accuracy,pc.three_points_accuracy,pc.cp_defense,pc.pass 
FROM player_coach_lineup_cards as lc LEFT JOIN player_coach_cards AS pc ON lc.cards_id=pc.id WHERE lc.lineup_id='.$lineupId.' AND lc.cards_id <> 0');

        $coachCardsList = [];
        if (!empty($list)){
            foreach ($list as $row){
                $coachCardsList[$row['pos']] = $row;
            }
        };
        unset($lineupInfo['create_time'], $lineupInfo['player_id']);
        if ($coachLineupInfo) {
            unset($coachLineupInfo['player_id']);
        }

        return array(
            'lineup_info' => $lineupInfo,
            'lineup_cards' => $cardsList,
            'coach_lineup_info' => $coachLineupInfo,
            'coach_lineup_cards' => $coachCardsList
        );
    }

    /**
     * @desc 根据类型获取玩家阵容ID(缓存)
     * @param $playerId
     * @param $lineupType
     * @param $subtype
     * @return array|bool|mixed|string
     */
    public function getOtherLineupTypeInfoByDbCache($playerId, $lineupType, $subtype){
        //临时缓存是否有数据
        $result = $this->redis->getPlayerLineupTypeInfoCache($playerId, $lineupType, $subtype);
        if (empty($result)){
            //从mysql读取
            $result = $this->getOtherLineupTypeInfoByDb($playerId, $lineupType, $subtype);
        }

        return $result;
    }

    /**
     * @desc 根据类型获取玩家阵容ID(mysql)
     * @param $playerId
     * @param $lineupType
     * @param $subtype
     * @return mixed
     */
    public function getOtherLineupTypeInfoByDb($playerId, $lineupType, $subtype){
        $result = Dao("Game_PlayerLineupType")->find('player_id = ? AND `type` = ? AND subtype = ?', array($playerId, $lineupType, $subtype));

        $this->redis->setPlayerLineupTypeInfoCache($playerId, $lineupType, $subtype, $result, Model_User_Player::CACHE_MYSQL_EXPIRE);

        return $result;
    }

    /**
     * @desc 根据类型获取玩家阵容ID
     * @param $playerId
     * @param $type
     * @param int $subtype
     * @return int
     */
    public function getLineupIdByType($playerId, $type, $subtype = self::LINEUP_SUBTYPE_COMMON) {
        $lineupTypeInfo = $this->redis->getPlayerLineupTypeInfo($playerId, $type, $subtype, ['lineup_id']);
        return (int)$lineupTypeInfo['lineup_id'];
    }

    /**
     * @desc 获取阵容列表阵容类型列表
     * @param int $playerId
     * @return array[]
     */
    public function getLineupList($playerId = 0) {
        if(empty($playerId)) {
            $playerId = $this->uid;
        }
        $res = array();
        foreach ($this->lineupTypeArr as $lineupType => $lineupConfig){
            $lineupIdArr = $this->redis->getPlayerTypeLineupList($playerId, $lineupType);
            foreach ($lineupIdArr as $lineupId){
                $res[] = $lineupId;
            }
        }

        return $res;
    }

    /**
     * 更新玩家阵容战力
     * @param int $lineupId
     * @return bool
     * @throws Exception
     */
    public function queueUpPlayerLineupAbility($lineupId = 0){
        if(empty($lineupId)){
            $lineupList = $this->getLineupList();
        }else{
            $lineupList = array($lineupId);
        }

        if (!empty($lineupList)){
            foreach ($lineupList as $lineupId) {
                Redis()->clear();
                try{
                    $this->updatePlayerLineupAbility($lineupId);
                    Redis()->commitMulti();
                } catch (Exception $e) {
                }
            }
        }

        return true;
    }

    /**
     * @desc 更新玩家单个阵容战力
     * @param $lineupId
     * @param $isUpMore bool (临时战力)除了战力，最大战力，日志是否也记录，默认都记录
     * @return int
     * @throws Exception
     */
    public function updatePlayerLineupAbility($lineupId, $isUpMore = true){
        $lineupInfo = $this->redis->getLineupInfo($lineupId, ['type', 'sub_type', 'player_id', 'max_ability', 'ability', 'is_spare', 'is_invalid']);
        if($lineupInfo['player_id'] != $this->uid){
            E(Constant_Status::PARAM_ERROR);
        }
        //已失效的阵容 不再更新战力
        if(!empty($lineupInfo['is_invalid']) && $lineupInfo['type'] == self::LINEUP_TYPE_DEADLINE_SEASON ){
            E(Constant_Status::LINEUP_IS_INVALID);
        }

        foreach (['ability', 'max_ability'] as $field) {
            if (empty($lineupInfo[$field])) {
                $lineupInfo[$field] = 0;
            }
        }

        $lineupCards = $this->getLineupCards($lineupId, Model_User_Cards::CARD_ATTR);
        //教练组属性加入每张球员卡
        $coachLineupInfo = Redis('CoachLineup')->getLineupInfo($lineupId, Constant_HashMap::$cardFightAttrs);

        $this->getLineupCardsAbilityAttr($lineupCards);
        //获取阵容战力
        $lineupAbility = $this->_getLineupAbility($lineupCards, [], $coachLineupInfo);
        $updateArr = array(
            'ability' => $lineupAbility,
        );
        //更新阵容最高战力
        if($lineupAbility > $lineupInfo['max_ability']){
            $updateArr['max_ability'] = $lineupAbility;

            //记录阵容战力提升日志
            M('Common_Tracer')->trace(Model_Common_Tracer::LINEUP_ABILITY_UPGRADE, $this->uid, $lineupId, $lineupInfo['type'], array($lineupAbility, $lineupInfo['ability'], $lineupInfo['max_ability']));
        }

        //记录成就点数(阵容战力)
        M('User_Achievement')->triggerAddAchievement($this->uid, Model_User_Achievement::SUBTYPE_ABILITY, 0, 0, array('num' => $lineupAbility));
        //活动
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_PLAYER_ABILITY => $lineupAbility,
        ], $this->uid, tt_time(), [
            Constant_Param::ACTIVITY_PLAYER_ABILITY => $lineupInfo['type'],
        ]);

        if ($lineupInfo['ability'] != $lineupAbility && $lineupInfo['type'] == Model_User_Lineup::LINEUP_TYPE_SEASON) {
            //赛季阵容战力更新，通知前端清空赛季赛程缓存
            M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['update_season_ability' => $lineupAbility], [$this->uid]);
        }

        if ($isUpMore){
            //保存玩家阵容信息
            $this->redis->setLineupInfo($lineupId, $updateArr, $this->playerExpireTime);
            //移除玩家临时阵容数据
            $this->redis->delTmpLineupInfo($lineupId);

            //更新玩家赛季玩法最大战力
            if($lineupInfo['type'] == Model_User_Lineup::LINEUP_TYPE_SEASON){
                $playerSeasonInfo = Redis('Season')->getPlayerSeasonInfo($this->uid, $lineupInfo['type'], array('max_ability', 'level'));
                $playerSeasonInfo['level'] = $playerSeasonInfo['level'] ?: 1;
                if(empty($playerSeasonInfo['max_ability']) || $lineupAbility > $playerSeasonInfo['max_ability']){
                    Redis('Season')->setPlayerSeasonInfo($this->uid, $lineupInfo['type'], array('max_ability'=> $lineupAbility), $this->playerExpireTime);
                    //最大战力更新，检查更新基金红点
                    M('User_Flag')->triggerFlag($this->uid, 'activityFund');
                }

                if(!empty($lineupAbility) && empty($lineupInfo['is_spare'])) {
                    //获取玩家球队
                    $playerInfo = Redis('Player')->getPlayerById($this->uid, array('team_id'));
                    //记录玩家战力集合（用于排行）--球队
                    Redis('Player')->addPlayerAbilityByTeam($this->serverId, $this->uid, 0, $lineupAbility);
                    if(!empty($playerInfo['team_id'])) {
                        Redis('Player')->addPlayerAbilityByTeam($this->serverId, $this->uid, $playerInfo['team_id'], $lineupAbility);
                    }
                    //记录玩家战力集合（用于排行）--段位
                    Redis('Player')->addPlayerAbilityByLevel($this->serverId, $this->uid, 0, $lineupAbility);
                    if(!empty($playerSeasonInfo['level'])) {
                        Redis('Player')->addPlayerAbilityByLevel($this->serverId, $this->uid, $playerSeasonInfo['level'], $lineupAbility);
                    }

                    //联盟成员战力更新
                    M('User_Society')->updateMemberAbility($this->uid, $lineupAbility);
                }

                //更新赛季阵容所有卡牌等级之和
                $lineupCardsLevelTotal = $this->getLineupCardsLevelTotal($lineupId);
                M('Common_Tracer')->activity([
                    Constant_Param::ACTIVITY_SEASON_LINEUP_CARD_LEVEL_TOTAL => $lineupCardsLevelTotal,
                ], $this->uid, tt_time());

                //赛季阵容
                M('Common_Tracer')->activity([
                    Constant_Param::ACTIVITY_SEASON_LINEUP_CARD_FACTOR_TOTAL => 1,
                    Constant_Param::ACTIVITY_SEASON_LINEUP_CARD_POINTS_TOTAL => 1,
                ], $this->uid, tt_time());

            }else if($lineupInfo['type'] == Model_User_Lineup::LINEUP_TYPE_PVE){
                //积分赛阵容：更新系统战力临界值（阵容完整才行）
                $isFull = 1;
                for ($_pos = 1; $_pos <= self::STARTERS_MAX_POS; $_pos++) {
                    $lineupCardsInfoOther = $this->redis->getLineupCardsInfo($lineupId, $_pos);
                    //主力必须都布阵后，才允许调整上场时间
                    if (empty($lineupCardsInfoOther['cards_id'])){
                        $isFull = 0;
                        break;
                    }
                }

                if($isFull){
                    $this->updatePlayerAbilityRange($this->serverId, $this->uid, $lineupInfo['ability'], $lineupAbility, $lineupInfo['type']);
                }
            } else if ($lineupInfo['type'] == Model_User_Lineup::LINEUP_TYPE_SOCIETY_BOSS) {
                $this->updateSocietyGvgAbility($lineupInfo, $lineupAbility);
            } else if($lineupInfo['type'] == Model_User_Lineup::LINEUP_TYPE_BOSS){
                //Boss阵容，更新球队对应卡牌数量
                $teamList = array();
                $lineupfos = Redis("Lineup")->getLineupCardsInfos($lineupId, array(1,2,3,4,5), ['cards_id']);
                foreach ($lineupfos as $lineupCards) {
                    if (!empty($lineupCards['cards_id'])) {
                        $cardsInfo = Redis("Cards")->getPlayerCardsInfo($lineupCards['cards_id'], array('card_id'));
                        if(!empty($cardsInfo['card_id'])){
                            $staticCard = Static_Data::getCardInfo($cardsInfo['card_id']);
                            if(!empty($staticCard['team_id'])){
                                if(!isset($teamList[$staticCard['team_id']])){
                                    $teamList[$staticCard['team_id']] = 0;
                                }
                                $teamList[$staticCard['team_id']] ++;
                            }
                        }
                    }
                }
                $this->redis->setLineupInfo($lineupId, array('team_list' => json_encode($teamList)), $this->playerExpireTime);
            } else if ($lineupInfo['type'] == Model_User_Lineup::LINEUP_TYPE_NATION) {
                //全国大赛阵容，更新跨服玩家战力
                M("User_Nation")->updateNationAbility($lineupAbility);
            } else if ($lineupInfo['type'] == Model_User_Lineup::LINEUP_TYPE_ARENA_TOP || $lineupInfo['type'] == Model_User_Lineup::LINEUP_TYPE_ARENA_PVE) {
                //竞技场阵容，更新跨服玩家战力
                M("User_Arena")->updateArenaAbility($lineupInfo['type'], $lineupInfo['sub_type'], $lineupAbility);
            }else if($lineupInfo['type'] == Model_User_Lineup::LINEUP_TYPE_SIMULATE){
                //阵容战力更新
                M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['update_simulate_ability' => $lineupAbility], [$this->uid]);
            }
        }else{
            $this->redis->setTmpLineupInfo($lineupId, array('ability' => $lineupAbility), self::TMP_LINEUP_EXPIRE);
        }

        return $lineupAbility;
    }

    /**
     * 更新公会战战力
     * @param $oldLineupInfo
     * @param $lineupAbility
     */
    private function updateSocietyGvgAbility($oldLineupInfo, $lineupAbility) {
        $before = ['ability' => $oldLineupInfo['ability'], 'max_ability' => $oldLineupInfo['max_ability']];
        $update = ['ability' => $lineupAbility];
        M('User_SocietyGvg')->updateAbility($before, $update);
    }

    /**
     * @desc 获取每日buff战力
     * @param $lineupId
     * @return array
     * @throws Exception
     */
    public function getDayBuffLineup($lineupId) {
        $lineupCards = $this->getLineupCards($lineupId, Model_User_Cards::CARD_ATTR);

        foreach ($lineupCards as &$lineupCard) {
            M('User_Cards')->getLineupCardAbilityAttr($lineupCard, true);
        }

        //教练组属性加入每张球员卡
        $coachLineupInfo = Redis('CoachLineup')->getLineupInfo($lineupId, Constant_HashMap::$cardFightAttrs);
        //获取阵容战力
        $lineupAbility = $this->_getLineupAbility($lineupCards, [], $coachLineupInfo);

        return [
            'ability' => $lineupAbility,
        ];
    }

    /**
     * 战前buff
     * @param $lineup
     * @return void
     */
    public function getBeforeFightBuffs(&$lineup) {
        switch ($lineup['type']){
            case self::LINEUP_TYPE_STAGE://关卡阵容
                $deBuffIds = M('User_Stage')->getBuffList($lineup['player_id']);
                if ($deBuffIds) {
                    $lineup['debuff_ids'] = array_merge($lineup['debuff_ids'], $deBuffIds);
                }
                break;
        }
    }

    /**
     * 获取阵容类型buff:动态buff不能在这里处理
     * @param $lineupInfo
     * @return array
     */
    private function getLineupTypeBuffs($lineupInfo) {
        $buffIds = [];
        //爬塔战斗时加载塔防buff（通过fight_type判断，避免泄露到其他玩法）
        if(!empty($lineupInfo['fight_type']) && $lineupInfo['fight_type'] == Model_User_Fight::FIGHT_TYPE_TOWER){
            $towerBuffIds = M('User_Tower')->getPlayerTowerBuffList($lineupInfo['player_id']);
            if(!empty($towerBuffIds)){
                $buffIds = $towerBuffIds;
            }
        }
        /*case self::LINEUP_TYPE_STAGE://关卡阵容
            $buffIds = M('User_Stage')->getBuffList($lineupInfo['player_id']);
            break;*/

        //主场球馆加成(季中赛淘汰赛阶段没有主场加成)
        if(!empty($lineupInfo['is_host']) && !empty($lineupInfo['is_home_advantage'])) {
            $hostBuffIds = M('User_Stadium')->getBuff($lineupInfo['player_id']);
            if ($hostBuffIds) {
                $buffIds = array_merge($buffIds, array_values($hostBuffIds));
            }
        }

        return $buffIds;
    }

    /**
     * 获取主场地板id
     * @param $lineupInfo
     * @return int
     */
    private function getHostFloorId($lineupInfo) {
        $floorId = 0;
        //主场球馆加成(季中赛淘汰赛阶段没有主场加成)
        if(!empty($lineupInfo['is_host'])) {
            if (!empty($lineupInfo['is_home_advantage'])) {
                $floorId = M('User_Stadium')->getUseFloor($lineupInfo['player_id']);
            } else {
                if (!empty($lineupInfo['floor_id'])) {
                    $floorId = $lineupInfo['floor_id'];
                }
            }
        }
        return $floorId;
    }

    /**
     * 获取阵容卡牌属性(属性全重新计算)[战斗+战力更新调用]
     * @param $lineupCards
     * @param array $lineupBuffList 阵容buff
     * @param $isFight
     * @param float $addRate 加成(负数代表衰减值)
     * @param array $posBuffList 位置buff
     * @return void
     */
    private function getLineupCardsAbilityAttr(&$lineupCards, $lineupBuffList = [], $isFight = false, $addRate = 0, $posBuffList = array()) {
        foreach ($lineupCards as &$lineupCard) {
            $lineupCard['buff_list'] = $lineupBuffList;
            if(!empty($lineupCard['fight_pos_index']) && !empty($posBuffList[$lineupCard['fight_pos_index']])){
                foreach ($posBuffList[$lineupCard['fight_pos_index']] as $posBuffId =>$posBuffNum){
                    $lineupCard['buff_list'][] = array('id' => $posBuffId, 'multiple' => $posBuffNum);
                }
            }
            M('User_Cards')->getPlayerCardsInfo($lineupCard['id'], $lineupCard);
            M('User_Cards')->getLineupCardAbilityAttr($lineupCard, $isFight, $addRate);
        }
    }
    
    /**
     * 获取教练徽章套装buff列表（仅套装属性，用于加到球员卡上）
     * @param int $lineupId 阵容ID
     * @return array [buff列表, debuff列表]
     */
    public function getCoachBadgeBuffList($lineupId) {
        $buffList = [];
        $debuffList = [];
        
        //获取教练阵容信息
        $coachLineupInfo = Redis('CoachLineup')->getLineupInfo($lineupId, ['pos']);
        if (empty($coachLineupInfo['pos'])) {
            return [$buffList, $debuffList];
        }
        
        $coachPos = (int)$coachLineupInfo['pos'];
        $poss = [];
        for ($pos = 1; $pos <= $coachPos; $pos++) {
            $poss[] = $pos;
        }
        
        //获取教练卡列表
        $lineupCardsInfos = Redis('CoachLineup')->getLineupCardsInfos($lineupId, $poss, ['cards_id']);
        foreach ($lineupCardsInfos as $lineupCardsInfo) {
            if (empty($lineupCardsInfo['cards_id'])) {
                continue;
            }
            //只获取套装buff（徽章本身的buff已经在教练卡属性计算时处理了）
            list($suitBuffList, $suitDebuffList) = M('User_PlayerCoachBadge')->getCoachBadgeSuitBuffList($lineupCardsInfo['cards_id']);
            if (!empty($suitBuffList)) {
                $buffList = array_merge($buffList, $suitBuffList);
            }
            if (!empty($suitDebuffList)) {
                $debuffList = array_merge($debuffList, $suitDebuffList);
            }
        }
        
        return [$buffList, $debuffList];
    }

    /**
     * 获取阵容卡牌列表
     * @param $lineupId
     * @param array $addShowFields
     * @return array
     * @throws Exception
     */
    private function getLineupCards($lineupId, array $addShowFields = []) {
        $fields = Constant_HashMap::$cardFightAttrs;
        if ($addShowFields) {
            $fields = array_merge($fields, $addShowFields);
        }

        $lineupInfo = $this->redis->getLineupInfo($lineupId, ['type']);
        $maxPos = $this->getMaxPos($lineupInfo['type']);
        $poss = [];
        for ($pos = 1; $pos <= $maxPos; $pos++){
            $poss[] = $pos;
        }

        $cardsList = [];
        if($lineupInfo['type'] == self::LINEUP_TYPE_SIMULATE){
            $playerSimulateRoomInfo = Redis('Simulate')->getPLayerSimulateRoomInfo($this->uid, ['room_id']);
            $lineupCardsInfos = [];
            if(!empty($playerSimulateRoomInfo['room_id'])){
                /*$playerSimulateCardsInfo = Redis('Simulate')->getPlayerSimulateCards($this->uid, $playerSimulateRoomInfo['room_id'], ['pos_1','pos_2','pos_3','pos_4','pos_5']);
                die(print_r($playerSimulateCardsInfo));
                foreach ($playerSimulateCardsInfo as $field => $value) {
                    if(strpos($field, 'pos_') !== false){
                        $lineupCardsInfos[] = ['cards_id' => $value, 'yoke_level_id'=>0, 'match_time'=>0, 'yoke_level_id'=>0, 'add_free_throw_accuracy'=>0,'add_power'=>0];
                    }
                }*/
                $simulateFightTypeRow = Static_CrossData::getSimulateFightType(Model_User_Simulate::SIMULATE_TYPE[0]);
                $lineupCardsInfos = $this->redis->getLineupCardsInfos($lineupId, $poss, ['match_time', 'cards_id',
                    'yoke_level_id', 'add_free_throw_accuracy', 'add_power']);
            }
        }else{
            $lineupCardsInfos = $this->redis->getLineupCardsInfos($lineupId, $poss, ['match_time', 'cards_id',
                'yoke_level_id', 'add_free_throw_accuracy', 'add_power']);
        }

        $posIndex = 0;
        foreach ($lineupCardsInfos as $lineupCardsInfo) {
            $posIndex ++;
            if (!empty($lineupCardsInfo['cards_id'])) {
                //战斗位置1-10
                $lineupCardsInfo['fight_pos_index'] = $posIndex;
                $cardsList[$lineupCardsInfo['cards_id']] = $lineupCardsInfo;
            }
        }

        $lineupCards = [];
        if ($cardsList) {
            $cardsIds = array_keys($cardsList);
            if($lineupInfo['type'] == self::LINEUP_TYPE_SIMULATE) {//模拟战的
                foreach ($cardsIds as $idx => $cardsId) {
                    $simulateCardRow = Static_CrossData::getSimulateCardsRow($cardsId);
                    $cardRow = Static_Data::getCardInfo($simulateCardRow['card_id']);
                    $cardRow['card_id'] = $cardRow['id'];
                    unset($cardRow['id']);
                    if(!empty($simulateCardRow['duty_ids'])){
                        $cardsList[$cardsId]['duty_ids'] = json_decode($simulateCardRow['duty_ids'], true);
                    }
                    $cardsList[$cardsId]['level'] = $simulateCardRow['level'];
                    $cardsList[$cardsId]['star'] = 5;
                    $cardsList[$cardsId]['id'] = $cardsId;
                    $cardsList[$cardsId]['lineup_id'] = $lineupId;
                    $cardsList[$cardsId]['skill'] = [];
                    $lineupCards[] = array_merge($cardRow, $cardsList[$cardsId]);
                }

            }else{
                $playerCardsInfos = Redis('Cards')->getPlayerCardsInfos($cardsIds, $fields);
                //技能
                $cardsSkillList = M('User_Skill')->getCardsList($cardsIds);
                foreach ($playerCardsInfos as $idx => $playerCardsInfo) {
                    //补充卡牌特性详情，用于战斗入参与战报透传
                    M('User_Feature')->getCardsInfo($cardsIds[$idx], $playerCardsInfo);
                    $cardsList[$cardsIds[$idx]]['id'] = $cardsIds[$idx];
                    $cardsList[$cardsIds[$idx]]['lineup_id'] = $lineupId;
                    $cardsList[$cardsIds[$idx]]['skill'] = [];
                    if (!empty($cardsSkillList[$cardsIds[$idx]])) {
                        $cardsList[$cardsIds[$idx]]['skill'] = $cardsSkillList[$cardsIds[$idx]];
                    }
                    $lineupCards[] = array_merge($playerCardsInfo, $cardsList[$cardsIds[$idx]]);
                }
            }
        }
        return $lineupCards;
    }

    /**
     * 更新玩家阵容战力
     * @param int $playerId
     */
    public function triggerUpPlayerLineupAbility($playerId, $lineupId = 0){
        $controller = Yaf_Dispatcher::getInstance()->getRequest()->getControllerName();
        $action = Yaf_Dispatcher::getInstance()->getRequest()->getActionName();
        $data = array(
            'player_id'  => $playerId,
            'lineup_id'  => $lineupId,
            'controller' => $controller,
            'action'     => $action,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'upPlayerLineupAbility', $data);
    }

    /**
     * @desc 更新战力（默认布阵走队列更新，需要及时返回更新则前端调用此方法）
     * @param $lineupId
     * @return array
     * @throws Exception
     */
    public function updateLineupAbility($lineupId){
        $this->addLock();

        $lineupAbility = $this->updatePlayerLineupAbility($lineupId, false);
        return array('ability' => $lineupAbility);
    }

    /**
     * 通过浮动总属性计算阵容战力
     * @param $lineupCards
     * @param $floatAttrNum
     * @return int
     * @throws Exception
     */
    public function getNPCAbilityByFloatAttr($lineupCards, $floatAttrNum) {
        $ab = ['float_attr_num' => $floatAttrNum, 'is_npc'=>1];
        return $this->_getLineupAbility($lineupCards, $ab);
    }

    /**
     * 阵容属性增加|减少属性值（或百分比）
     * A=球员实际分配的出场分钟数
     * B=可满战力出场的分钟数
     * 如果A<=B  球员阵容战力=(球员战力/48)*A
     * 如果A>B   球员阵容战力=(球员战力/48)*B+衰减战力
     * 衰减战力:超过球员满战力分钟数之后，每2分钟衰减10%的分钟战力，最多衰减上限为50%；
     * @param $lineupCards
     * @param $extra array 额外加成
     * @param $coachAttrsArr array 教练组属性追加到每个球员身上
     * @return int
     * @throws Exception
     */
    public function _getLineupAbility(&$lineupCards, $extra = [], $coachAttrsArr=[]) {
        //NPC战力修正系数
        $abilityConf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_ABILITY, true);
        if(!empty($abilityConf['npc_final_odds']) && !empty($extra['is_npc'])){
            $abilityConf['final_odds'] = $abilityConf['npc_final_odds'];
            unset($extra['is_npc']);
        }
        //总计10维属性
        $totalBaseAttrsArr = [];
        $attrAllNum = 0;
        foreach (Constant_HashMap::$cardFightAttrs as $attr) {
            $totalBaseAttrsArr[$attr] = 0;
            $attrAllNum += $abilityConf[$attr];
        }

        $staticCardPowerMinutesList = [];
        //小数保留位数
        $scale = 8;

        //需要浮动的总属性
        $totalFloatNum = !empty($extra['float_attr_num']) ? $extra['float_attr_num'] : 0;
        //阵容新增战力
        $extraAddAttr = $extraModeAttr = array();

        if (!empty($totalFloatNum)){
            //战力总加十维总数
            $totalAddAttrs = $totalFloatNum / $abilityConf['final_odds'];
            //每一个维度按战力占比计算所加属性值
            foreach (Constant_HashMap::$cardFightAttrs as $addAttr) {
                $singleTotal = (int)round($totalAddAttrs * ($abilityConf[$addAttr]/($attrAllNum)));
                $singleAdd = (int)round($singleTotal / $abilityConf[$addAttr]);
                //余数
                $extraModeAttr[$addAttr] = $singleAdd % count($lineupCards);
                //平均数
                $extraAddAttr[$addAttr] = intdiv($singleAdd, count($lineupCards));
            }
        }

        foreach ($lineupCards as &$lineupCardsInfo) {
            $staticCardInfo = Static_Data::getCardInfo($lineupCardsInfo['card_id']);
            if (!empty($lineupCardsInfo['power'])){
                $staticCardInfo['power'] = $lineupCardsInfo['power'];
            }
            if (!empty($lineupCardsInfo['add_power'])) {
                $staticCardInfo['power'] += $lineupCardsInfo['add_power'];
            }
            if (!empty($lineupCardsInfo['add_free_throw_accuracy'])) {
                $staticCardInfo['free_throw_accuracy'] += $lineupCardsInfo['add_free_throw_accuracy'];
            }
            //获取体力衰减配置
            if (!isset($staticCardPowerMinutesList[$staticCardInfo['power']])) {
                $staticCardPowerMinutesInfo = Static_Data::getCardPowerMinutesInfo($staticCardInfo['power']);
                if ($staticCardPowerMinutesInfo) {
                    $powerDist = [];
                    for ($period = 1; $period <= 4; $period++) {
                        $powerDist[$period] = (int)$staticCardPowerMinutesInfo['period_total_'.$period];
                    }
                    $staticCardPowerMinutesInfo['power_dist'] = $powerDist;
                }
                $staticCardPowerMinutesList[$staticCardInfo['power']] = $staticCardPowerMinutesInfo ?: array();
            }
            $staticCardPowerMinutesInfo = $staticCardPowerMinutesList[$staticCardInfo['power']];
            if (empty($staticCardPowerMinutesInfo)) {
                continue;
            }

            $currFloatNum = 0;
            $normalMatchTimeRation = 1;
            //超出满战力的分钟数
            $exceedMatchTime = 0;
            if (!empty($lineupCardsInfo['match_time'])) {

                //正常无衰减的上场时间
                if ($lineupCardsInfo['match_time'] <= $staticCardPowerMinutesInfo['full']) {
                    $normalMatchTime = $lineupCardsInfo['match_time'];
                } else {
                    $normalMatchTime = $staticCardPowerMinutesInfo['full'];
                    $exceedMatchTime = $lineupCardsInfo['match_time'] - $staticCardPowerMinutesInfo['full'];
                }

                //正常无衰减时间占比
                $normalMatchTimeRation = bcdiv($normalMatchTime, self::STARTERS_MAX_MINUTES, $scale);
            }

            //正常无衰减
            foreach (Constant_HashMap::$cardFightAttrs as $attr) {
                //战斗增加属性值
                $lineupCardsInfo[$attr] += !empty($extraAddAttr[$attr])?$extraAddAttr[$attr]:0;
                $lineupCardsInfo[$attr] += $coachAttrsArr[$attr] ?? 0;
                if(!empty($extraModeAttr[$attr]) && $extraModeAttr[$attr] > 0){
                    $lineupCardsInfo[$attr] += 1;
                    $extraModeAttr[$attr] -= 1;
                }
                if (empty($lineupCardsInfo[$attr]) || $lineupCardsInfo[$attr] < 1) {
                    $lineupCardsInfo[$attr] = 1;
                }

                $currExceedMatchTime = $exceedMatchTime;
                if (!empty($lineupCardsInfo[$attr])) {
                    $totalBaseAttrsArr[$attr] = bcadd($totalBaseAttrsArr[$attr], bcmul($lineupCardsInfo[$attr], $normalMatchTimeRation, $scale), $scale);
                    //衰减
                    if ($exceedMatchTime > 0) {
                        $needLoopNum = ceil($exceedMatchTime / 2);
                        for ($i = 1; $i <= $needLoopNum; $i++) {
                            //每2分钟衰减20%的分钟战力，此后每两分钟递增20%,最多衰减上限为80%
                            if ($currExceedMatchTime <= self::ATTENUATION_EVERY_MINUTES) {
                                //本次衰减时间
                                $attenuationMatchTime = $currExceedMatchTime;
                            } else {
                                //本次衰减时间
                                $attenuationMatchTime = self::ATTENUATION_EVERY_MINUTES;
                            }

                            //本次衰减时间占比
                            $matchTimeRation = bcdiv($attenuationMatchTime, self::STARTERS_MAX_MINUTES, $scale);
                            //本次衰减的(最多衰减80%)
                            $attenuation = $i * 20;
                            if ($attenuation >= 80) {
                                $attenuation = 80;
                            }
                            //衰减后属性百分比
                            $attenuationRatio = bcdiv((100 - $attenuation), 100, 2);
                            //衰减后属性值
                            $attrValue = bcmul($lineupCardsInfo[$attr], $attenuationRatio, $scale);
                            //需要加的属性值
                            $totalBaseAttrsArr[$attr] = bcadd($totalBaseAttrsArr[$attr], bcmul($attrValue, $matchTimeRation, $scale), $scale);

                            //累计衰减时间扣除
                            $currExceedMatchTime -= $attenuationMatchTime;
                        }
                    }
                }
                $lineupCardsInfo[$attr] = round($lineupCardsInfo[$attr]);
            }

            //补充额外信息(战斗使用)
            $lineupCardsInfo['height'] = $staticCardInfo['height'] ?? 0;
            $lineupCardsInfo['card_name'] = !empty($lineupCardsInfo['name']) ? $lineupCardsInfo['name'] : $staticCardInfo['name'];
            $lineupCardsInfo['free_throw_accuracy'] = $staticCardInfo['free_throw_accuracy'];
            $lineupCardsInfo['giant_moment'] = $staticCardInfo['giant_moment'];
            $lineupCardsInfo['power'] = $staticCardInfo['power'];
            $lineupCardsInfo['power_dist'] = $staticCardPowerMinutesInfo['power_dist'];

            //计算下最终卡牌战力
            $lineupCardsInfo['ability'] = tt_card_ability($lineupCardsInfo, $abilityConf);
        }
        return tt_lineup_ability($totalBaseAttrsArr, $abilityConf);
    }

    /**
     * 战斗战术
     * @param $lineupInfo
     * @throws Exception
     */
    public function getFightLineupTactic(&$lineupInfo, $fightModel=1) {
        $lineupInfo['offense_tactic'] = $lineupInfo['offense_tactic'] ?: 1;
        $lineupInfo['defense_tactic'] = $lineupInfo['defense_tactic'] ?: 101;
        $lineupInfo['offense_tactic_level'] = $lineupInfo['offense_tactic_level'] ?: 1;
        $lineupInfo['defense_tactic_level'] = $lineupInfo['defense_tactic_level'] ?: 1;

        $lineupInfo['buff_ids'] = $lineupInfo['debuff_ids'] = [];

        //获取教练战术倍数
        if (!empty($lineupInfo['player_id']) && !empty($lineupInfo['object_id']) && $fightModel==1){
            $tacticMultipleRes = M('User_CoachLineup')->getTacticMultiple($lineupInfo['player_id'], $lineupInfo['object_id']);
        }

        //获取阵容等级
        foreach (['offense_tactic', 'defense_tactic'] as $field) {
            if($lineupInfo['type'] == self::LINEUP_TYPE_SIMULATE){//给最大战术
                $maxLevel = Static_Data::getTacticsMaxLevel($lineupInfo[$field]);
                $staticTacticsLevel = Static_Data::getTacticsLevelInfo($lineupInfo[$field], $maxLevel);
            }else{
                $staticTacticsLevel = Static_Data::getTacticsLevelInfo($lineupInfo[$field], $lineupInfo[$field.'_level']);
            }

            if ($staticTacticsLevel['buff_ids']) {
                //$lineupInfo['buff_ids'] = array_merge($lineupInfo['buff_ids'], $staticTacticsLevel['buff_ids']);
                foreach ($staticTacticsLevel['buff_ids'] as $buffId){
                    $multiple = !empty($tacticMultipleRes[$lineupInfo[$field]]) ? $tacticMultipleRes[$lineupInfo[$field]] : 1;
                    $lineupInfo['buff_ids'][] = array('id' => $buffId, 'multiple' => $multiple);
                }
            }
            if ($staticTacticsLevel['debuff_ids']) {
                $lineupInfo['debuff_ids'] = array_merge($lineupInfo['debuff_ids'], $staticTacticsLevel['debuff_ids']);
            }
        }
    }

    /**
     * 获取玩家战斗阵容
     * @param $lineupId
     * @param $lineupInfo
     * @param array $lineupBuffIds 阵容buff列表
     * @return array
     * @throws Exception
     */
    public function getFightLineup($lineupId, $lineupInfo, $lineupBuffIds = [], $playerFeatureMatchBuffIds=[]) {
        $lineupCards = $this->getLineupCards($lineupId, Model_User_Cards::CARD_ATTR);

        foreach ($lineupCards as &$lineupCard){
            $lineupCard['feature_match_buff_ids'] = [];
            foreach ($playerFeatureMatchBuffIds as $playerCardId => $featureMatchBuffIds){
                if($lineupCard['cards_id'] == $playerCardId){
                    $lineupCard['feature_match_buff_ids'] = array_values($featureMatchBuffIds);
                }
            }
        }


        $lineupTypeBuffIds = $this->getLineupTypeBuffs($lineupInfo);
        $hostFloorId = $this->getHostFloorId($lineupInfo);
        //球员荣誉墙buff加成 +  球衣加成 ，只针对首发球员（1-5号位）有效
        $posBuffList = array();
        if (!empty($lineupInfo['type'])  && !empty($lineupInfo['player_id']) ){
            $posBuffList = M('User_CardStore')->getPosBuffList($lineupInfo['type'], $lineupInfo['player_id']);
            M('User_Uniform')->getUniformPosBuffList($lineupInfo['type'], $lineupInfo['player_id'], $posBuffList);
        }

        if (!empty($lineupTypeBuffIds)){
            foreach ($lineupTypeBuffIds as $buffId){
                $lineupBuffIds[] = array('id' => $buffId, 'multiple' => 1);
            }
        }
        //教练组属性加入每张球员卡
        $coachLineupInfo = Redis('CoachLineup')->getLineupInfo($lineupId, Constant_HashMap::$cardFightAttrs);
        $this->getLineupCardsAbilityAttr($lineupCards, $lineupBuffIds, true, $lineupInfo['add_rate'] ?? 0, $posBuffList);

        $fightExtra = [];
        if ($lineupInfo['fight_type'] == Model_User_Fight::FIGHT_TYPE_SOCIETY_GVG) {
            //公会战士气提升战力加给每张卡牌
            $addAbility = M('User_SocietyGvg')->getMoraleFightAbility($lineupInfo['player_id']);
            if ($addAbility) {
                $fightExtra['add_ability'] = $addAbility;
            }
        }
        $lineupAbility = $this->_getLineupAbility($lineupCards, $fightExtra, $coachLineupInfo);

        return [
            'setting' => [
                'offense_tactic' => $lineupInfo['offense_tactic'],
                'offense_tactic_level' => $lineupInfo['offense_tactic_level'],
                'defense_tactic' => $lineupInfo['defense_tactic'],
                'defense_tactic_level' => $lineupInfo['defense_tactic_level'],
                'tactic_style' => $lineupInfo['tactic_style'],
            ],
            'list' => $lineupCards,
            'ability' => $lineupAbility,
            'original_ability' => $lineupInfo['ability'],
            'owner' => $lineupInfo['player_id'],
            'floor_id' => $hostFloorId,
            'coach' => M('User_CoachLineup')->getFightCoach($lineupId),
        ];
    }

    /**
     * 获取NPC战斗阵容
     * @param $npcId
     * @param $staticNPCInfo
     * @param $lineupBuffIds
     * @param $npcFloatAttrNum
     * @return array
     * @throws Exception
     */
    public function getFightNPCLineup($npcId, $staticNPCInfo, $lineupBuffIds = [], $npcFloatAttrNum = 0, $isFight = false) {
        $npcDetailList = Static_Data::getNpcDetailList($npcId);
        //教练
        $npcCoachDetailList = Static_Data::getNpcCoachDetailList($npcId);
        $coachAttrsArr = array('ability'=>0);
        if(!empty($npcCoachDetailList)){
            $coachAttrsArr = M("User_CoachLineup")->resetLineupInfo($npcCoachDetailList, count($npcCoachDetailList));
        }

        //NPC战力重新计算一遍，冗余部分字段(卡牌身高、巨星时刻)和浮动属性值
        $staticNPCInfo['ability'] = $this->_getLineupAbility($npcDetailList, ['float_attr_num' => $npcFloatAttrNum], $coachAttrsArr);
        $lineupAbility = $staticNPCInfo['ability'];
        if ($lineupBuffIds) {
            foreach ($npcDetailList as &$npcCardInfo) {
                $npcCardInfo['buff_list'] = $lineupBuffIds;
                $npcCardInfo['skill'] = [];
                M('User_Cards')->getLineupCardAbilityAttr($npcCardInfo, $isFight);
            }
            $lineupAbility = $this->_getLineupAbility($npcDetailList, ['float_attr_num' => $npcFloatAttrNum], $coachAttrsArr);
        }

        return [
            'setting' => [
                'offense_tactic' => $staticNPCInfo['offense_tactic'],
                'offense_tactic_level' => $staticNPCInfo['offense_tactic_level'],
                'defense_tactic' => $staticNPCInfo['defense_tactic'],
                'defense_tactic_level' => $staticNPCInfo['defense_tactic_level'],
                'tactic_style' => $staticNPCInfo['tactic_style'],
            ],
            'list' => $npcDetailList,
            'ability' => $lineupAbility,
            'original_ability' => $staticNPCInfo['ability'],
            'owner' => $npcId,
            'team_id' => $staticNPCInfo['team_id'],
            'floor_id' => $staticNPCInfo['floor_id'],
            'coach' => M('User_CoachLineup')->getFightNpcCoach($npcId, $npcCoachDetailList, $coachAttrsArr),
        ];
    }

    /**
     * 自定义组装阵容(动态卡牌)
     * @param $cardAttrs
     * @param $params
     * @param $buffIds
     * @return array
     * @throws Exception
     */
    public function getCustomLineupByAttrList($cardAttrs, $params, $buffIds)
    {
        //最高巨星时刻数值
        $maxGiantMomentNum = 0;
        //最高巨星时刻卡牌id
        $maxGiantMomentCardId = 0;
        $pos = 0;
        $attrs = [];
        foreach ($cardAttrs as $attr) {
            $pos++;
            if ($pos <= 5) {
                $attr['match_time'] = 36;
                $staticCardInfo = Static_Data::getCardInfo($attr['card_id']);
                if ($staticCardInfo['giant_moment'] >= $maxGiantMomentNum) {
                    $maxGiantMomentNum = $staticCardInfo['giant_moment'];
                    $maxGiantMomentCardId = $staticCardInfo['id'];
                }
            } else {
                $attr['match_time'] = 12;
            }

            $attrs[] = $attr;
        }

        //NPC战力重新计算一遍，冗余部分字段(卡牌身高、巨星时刻)和浮动属性值
        $params['giant_moment_card_id'] = $maxGiantMomentCardId;
        return $this->formatLineup($attrs, $params, $buffIds, true, true);
    }

    /**
     * 自定义组装阵容(静态卡牌)
     * @param $cardIdList [卡牌id => 出场时间]
     * @param $params
     * @param $lineupBuffIds
     * @param $isFight
     * @return array
     * @throws Exception
     */
    public function getCustomLineup($cardIdList, $params, $lineupBuffIds = [], $isFight = false) {
        $fields = array_merge(Constant_HashMap::$cardFightAttrs, ['aggress', 'ability', 'giant_moment']);
        $npcDetailList = [];
        //最高巨星时刻数值
        $maxGiantMomentNum = 0;
        //最高巨星时刻卡牌id
        $maxGiantMomentCardId = 0;
        $pos = 0;
        foreach ($cardIdList as $cardId => $minute) {
            $staticCardInfo = Static_Data::getCardInfo($cardId);
            $npcCardInfo = [
                'card_id' => $cardId,
                'match_time' => $minute,
                'skill' => [],
                //用于区分NPC
                'is_npc' => 1,
                'yoke_level_id' => 0,
                'skin_id' => 0,
                'skin_time' => 0,
                'star' => 0,
                'level' => 0,
                'power' => 100, //固定不衰减
            ];
            foreach ($fields as $attr) {
                $npcCardInfo[$attr] = $staticCardInfo[$attr];
            }
            $npcDetailList[] = $npcCardInfo;
            //最高巨星时刻
            if ($pos < 5 && $staticCardInfo['giant_moment'] >= $maxGiantMomentNum) {
                $maxGiantMomentNum = $staticCardInfo['giant_moment'];
                $maxGiantMomentCardId = $staticCardInfo['id'];
            }
            $pos++;
        }
        //NPC战力重新计算一遍，冗余部分字段(卡牌身高、巨星时刻)和浮动属性值
        $params['giant_moment_card_id'] = $maxGiantMomentCardId;
        return $this->formatLineup($npcDetailList, $params, $lineupBuffIds, $isFight);
    }

    /**
     * @param $lineupCards
     * @param $params
     * @param $lineupBuffIds
     * @param $isFight
     * @param $isOnlyBuff
     * @return array
     * @throws Exception
     */
    private function formatLineup($lineupCards, $params, $lineupBuffIds = [], $isFight = false, $isOnlyBuff = false)
    {
        $originalAbility = $this->_getLineupAbility($lineupCards);
        $lineupAbility = $originalAbility;
        if ($lineupBuffIds) {
            foreach ($lineupCards as &$npcCardInfo) {
                if ($isOnlyBuff) {
                    M('User_Cards')->getCardBuffAbilityAttr($npcCardInfo, $lineupBuffIds, $isFight);
                } else {
                    $npcCardInfo['buff_list'] = $lineupBuffIds;
                    $npcCardInfo['skill'] = [];
                    M('User_Cards')->getLineupCardAbilityAttr($npcCardInfo, $isFight);
                }
            }
            $lineupAbility = $this->_getLineupAbility($lineupCards);
        }

        $showCustomInfo = M('User_Fight')->showCustomInfo($params['team_id'], ['ability' => $originalAbility, 'giant_moment_card_id' => $params['giant_moment_card_id']]);
        $showLineupInfo = [
            'team_id' => $showCustomInfo['team_id'],
            'level' => $showCustomInfo['level'],
            'name' => $showCustomInfo['name'],
            'offense_tactic' => $params['offense_tactic'] ?? 1,
            'offense_tactic_level' => $params['offense_tactic_level'] ?? 1,
            'defense_tactic' => $params['defense_tactic'] ?? 101,
            'defense_tactic_level' => $params['defense_tactic_level'] ?? 1,
            'tactic_style' => $params['tactic_style'] ?? '{"1":1,"2":3,"3":5,"4":7}',
            'giant_moment_card_id' => $params['giant_moment_card_id'],
            'ability' => $originalAbility,
        ];

        $fightLineup = [
            'setting' => [
                'offense_tactic' => $showLineupInfo['offense_tactic'],
                'offense_tactic_level' => $showLineupInfo['offense_tactic_level'],
                'defense_tactic' => $showLineupInfo['defense_tactic'],
                'defense_tactic_level' => $showLineupInfo['defense_tactic_level'],
                'tactic_style' => $showLineupInfo['tactic_style'],
            ],
            'list' => $lineupCards,
            'ability' => $lineupAbility,
            'original_ability' => $originalAbility,
            'owner' => 0,
            'team_id' => $showCustomInfo['team_id'],
            'floor_id' => $params['floor_id'] ?? 0,    //地板id
            'coach' => [],
        ];
        return [$showLineupInfo, $showCustomInfo, $fightLineup];
    }

    /**
     * @param int $npcId
     * @param array $lineupBuffIds
     * @param int $npcFloatAttrNum 浮动属性可正可负
     * @return array
     * @throws Exception
     */
    public function getNPCLineup(int $npcId, $lineupBuffIds = [], $npcFloatAttrNum = 0) {
        $staticNPCInfo = Static_Data::getNpcInfo($npcId);
        return $this->getFightNPCLineup($npcId, $staticNPCInfo, $lineupBuffIds, $npcFloatAttrNum);
    }

    /**
     * @desc 检测阵容是否完整
     * @param $lineupType
     * @param $subtype
     * @return array
     * @throws Exception
     */
    public function checkLineup($lineupType, $subtype = self::LINEUP_SUBTYPE_COMMON){
        //阵容类型
        if (empty($lineupType)){
            E(Constant_Status::LINEUP_TYPE_ERROR);
        }

        //获取阵容id
        $lineupId = $this->getLineupIdByType($this->uid, $lineupType, $subtype);

        if (empty($lineupId)){
            E(Constant_Status::LINEUP_NOT_EXIST);
        }

        return $this->checkLineupForId($lineupId);
    }

    /**
     * 检查阵容完整
     * @param $lineupId
     * @return array
     * @throws Exception
     */
    public function checkLineupForId($lineupId)
    {
        $lineupInfo = $this->redis->getLineupInfo($lineupId);
        if(empty($lineupInfo)){
            E(Constant_Status::LINEUP_NOT_EXIST);
        }
        if($lineupInfo['player_id'] != $this->uid){
            E(Constant_Status::LINEUP_NOT_EXIST);
        }

        $lineupInfo['lineup_no'] = !empty($lineupInfo['lineup_no']) ? $lineupInfo['lineup_no'] : 1;

        $maxPos = $this->getMaxPos();

        for ($_pos = 1; $_pos <= $maxPos; $_pos++) {
            $lineupCardsInfoOther = $this->redis->getLineupCardsInfo($lineupId, $_pos);
            //每个位置都必须有人
            if (empty($lineupCardsInfoOther['cards_id'])){
                E(Constant_Status::LINEUP_NOT_FULL);
            }
        }

        return array('lineup_id' => $lineupId, 'lineup_no' => $lineupInfo['lineup_no']);
    }

    /**
     * @desc 根据类型获取玩家阵容(没有则创建，有则返回阵容)
     * @param $lineupId     int 阵容id
     * @param $lineupType   int 阵容类型
     * @param $subtype      int 阵容子类型
     * @return array
     * @throws Exception
     */
    public function getLineupByType($lineupId, $lineupType = 0, $subtype = 0, $activityId = 0){
        $batchNo = $activityType = 0;
        $now = tt_time();
        if($lineupType == self::LINEUP_TYPE_ARENA_PVE) {
            $period = tt_month_third_monday();
            M('User_Arena')->checkOpen($period);
        }
        if($lineupType == self::LINEUP_TYPE_ARENA_TOP) {
            if(empty($subtype)) {
                E(Constant_Status::PARAM_ERROR);
            }
            $score = M('User_Arena')->checkInArenaTop(C('APP_INFO.server_id'), $this->uid, self::LINEUP_SUBTYPE_ARENA_ONE);
            if(empty($score)) {
                E(Constant_Status::PARAM_ERROR);
            }
        }
        if(!empty($activityId)) {
            $activity = Static_Data::getServerActivityInfo($this->serverId, $activityId);
            if($activity && !empty($activity['start_time'])) {
                $activity['batch_no'] = date('Ymd', $activity['start_time']);
            }
            if (empty($activity['state']) || $now >= $activity['reward_end_time']) {
                E(Constant_Status::ACTIVITY_NOT_EXIST);
            } else if ($now < $activity['start_time']) {
                E(Constant_Status::ACTIVITY_NOT_BEGIN);
            }
            $batchNo = $activity['batch_no'];
            $activityType = $activity['type'];
            $lineupId = $this->getActivityLineupIdByType($this->uid, $activityId, $batchNo, $lineupType, $subtype);

            if(!empty($lineupId)) {
                $activityLineupInfo = array(
                    'activity_id' => $activityId,
                    'batch_no' => $batchNo,
                    'lineup_type' => $lineupType,
                    'lineup_sub_type' => $subtype,
                    'lineup_id' => $lineupId,
                );
                $hasActivityLineupList = $this->redis->hasPlayerActivityLineupList($this->uid, json_encode($activityLineupInfo));
                if(empty($hasActivityLineupList)) {
                    $this->redis->setPlayerActivityLineupList($this->uid, json_encode($activityLineupInfo), $this->playerExpireTime);
                }
            }
        }
        $lineupInfo = array();
        if (empty($lineupId) && !empty($lineupType)){
            if(empty($activityId)) {
                $lineupId = $this->getLineupIdByType($this->uid, $lineupType, $subtype);
            }
            if (empty($lineupId)){
                //限时联赛 阵容id不能为空
                if($lineupType == self::LINEUP_TYPE_DEADLINE_SEASON){
                    E(Constant_Status::DEADLINE_LEAGUE_LINEUP_NOT_CREATE);
                }

                //跨服竞技场巅峰赛布阵第二套阵容时间限制
                if($lineupType == self::LINEUP_TYPE_ARENA_TOP) {
                    list($lineupStartTime, $lineupEndTime) = M('User_Arena')->getArenaLineupTime();
                    if($now < $lineupStartTime || $now > $lineupEndTime) {
                        E(Constant_Status::ARENA_OUT_OF_TIME);
                    }
                    if(empty($subtype)) {
                        E(Constant_Status::PARAM_ERROR);
                    }
                }

                //验证阵容数量
                $maxNum = $this->getLineupMaxNum($lineupType);
                if (($subtype+1) > $maxNum && $maxNum != -1){
                    E(Constant_Status::LINEUP_NUM_ERROR);
                }

                if($lineupType != self::LINEUP_TYPE_SIMULATE) {
                    $this->addLock();
                }

                //初始是否需要复制常规赛阵容(复制且创建阵容) 跨服竞技场巅峰赛第二子类型不允许复制
                if ((!empty($this->lineupTypeArr[$lineupType]['is_copy_season']) || !empty($this->lineupTypeArr[$lineupType]['spec_copy_type'])) && ((empty($this->lineupTypeArr[$lineupType]['is_copy_sub_lineup_type']) || ($this->lineupTypeArr[$lineupType]['is_copy_sub_lineup_type'] == $subtype)))){
                    $copyLineUpType = self::LINEUP_TYPE_SEASON;
                    //指定复制阵容类型
                    if(!empty($this->lineupTypeArr[$lineupType]['spec_copy_type'])){
                        $copyLineUpType = $this->lineupTypeArr[$lineupType]['spec_copy_type'];
                    }
                    $lineupInfo = $this->copyLineup($copyLineUpType , $lineupType, self::LINEUP_SUBTYPE_COMMON, $subtype);
                    $targetLineupTypeInfo = $this->redis->getPlayerLineupTypeInfo($this->uid, $copyLineUpType, self::LINEUP_SUBTYPE_COMMON, ['lineup_id']);
                    if(!empty($targetLineupTypeInfo['lineup_id'])) {
                        //获取每日buff战力
                        $dayBuffLineup = $this->getDayBuffLineup($targetLineupTypeInfo['lineup_id']);
                        $abilityDayBuff = $dayBuffLineup['ability'];

                        $lineupInfo['attr'] = $this->getLineupTotalAttr($targetLineupTypeInfo['lineup_id']);
                    }

                }else{//创建阵容
                    $lineupData = $this->createPlayerLineup($lineupType, $subtype, $activityId, $batchNo);
                    if (!empty($lineupData)){
                        $lineupInfo['lineup_info'] = $lineupData;
                        $lineupInfo['lineup_cards'] = [];
                        $lineupInfo['coach_lineup_info'] = [];
                        $lineupInfo['coach_lineup_cards'] = [];
                    }
                    $abilityDayBuff = !empty($lineupInfo['lineup_info']['ability']) ? $lineupInfo['lineup_info']['ability'] : 0;
                    $lineupInfo['attr'] = array();
                }
            }
        }

        if (empty($lineupInfo) && !empty($lineupId)){
            $lineupInfo = $this->getLineupInfo($lineupId);
            //获取每日buff战力
            $dayBuffLineup = $this->getDayBuffLineup($lineupId);
            $abilityDayBuff = $dayBuffLineup['ability'];

            $lineupInfo['attr'] = $this->getLineupTotalAttr($lineupId);
        }

        if(empty($lineupInfo)){
            E(Constant_Status::LINEUP_NOT_EXIST);
        }

        //临时战力
        if(!empty($lineupId)) {
            $tmpLineupInfo = $this->redis->getTmpLineupInfo($lineupId);
            if (!empty($tmpLineupInfo['ability'])){
                $lineupInfo['lineup_info']['ability'] = $tmpLineupInfo['ability'];
            }
        }

        //每日buff战力
        $lineupInfo['lineup_info']['ability_day_buff'] = !empty($abilityDayBuff) ? $abilityDayBuff : $lineupInfo['lineup_info']['ability'];

        //赛季阵容关联赛季判断合同
        if ($lineupInfo['lineup_info']['type'] == self::LINEUP_TYPE_SEASON) {
            $lineupInfo['agreement'] = M('User_Season')->agreement($this->uid);
        }

        //卡牌每日buff
        $date = M('User_Buff')->getDate();

        //获取卡牌buff
        $playerMemberDayBuffList = Redis('Buff')->getPlayerMemberDayBuffList($this->uid, $date);

        if (!empty($lineupInfo['lineup_cards'])){
            foreach ($lineupInfo['lineup_cards'] as $pos => &$lineupCardsInfo){
                if (!empty($lineupCardsInfo['cards_id'])){
                    $lineupCardsInfo['day_buff'] = !empty($playerMemberDayBuffList[$lineupCardsInfo['cards_id']]) ? $playerMemberDayBuffList[$lineupCardsInfo['cards_id']] : 0;

                    //活动额外战力
                    if ($activityType == Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE) {
                        $playerCardLevelInfo = Redis('ActivityTeamDefense')->getPlayerUpdateCards($activityId, $batchNo, $this->uid, $pos, array('level_id'));
                        $lineupCardsInfo['team_defense_ability'] = 0;
                        if(empty($playerCardLevelInfo['level_id'])) {
                            continue;
                        }
                        $currentLevelInfo = Static_Data::getTeamDefenseLevelInfo($playerCardLevelInfo['level_id']);
                        $lineupCardsInfo['team_defense_ability'] = $currentLevelInfo['ability'];
                    }
                }
            }
        }

        //获取玩家每日buff信息(玩家刷新次数)
        $playerDayBuffInfo = Redis('Buff')->getPlayerDayBuffInfo($this->uid, $date);

        $lineupInfo['lineup_info']['has_day_buff'] = !empty($playerDayBuffInfo['refresh_num']) ? 1 : 0;


        unset($lineupInfo['lineup_info']['create_time'], $lineupInfo['lineup_info']['player_id']);

        //获取刷新权重配置
        $weightConfig = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DAY_BUFF_WEIGHT, true);
        if (empty($weightConfig)){
            E(Constant_Status::CONFIG_ERROR);
        }


        $buffIdList = array();
        //每日buff对应的buff_id
        foreach ($weightConfig as $key => $value){
            $buffIdList[$key] = $value['buff_id'];
        }

        $lineupInfo['buff_id_list'] = $buffIdList;

        $lineupInfo['coach_switch_condition'] = M('User_CoachLineup')->getSwitchCondition($this->uid);
        $lineupInfo['is_first_coach'] = M('User_CoachLineup')->isFistCoach();
        return $lineupInfo;
    }

    /**
     * @desc 根据类型获取玩家阵容列表
     * @param $lineupType
     * @return array
     * @throws Exception
     */
    public function getLineupListByType($lineupType){
        $list = array();
        $conf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SEASON_LINEUP, true);
        //获取不同玩法阵容最大阵容上限
        $num = $this->getLineupMaxNum($lineupType);
        //获取购买的赛季阵容数量
        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, ['season_lineup_num']);
        $playerSeasonLineupNum = (int)$playerExtraInfo['season_lineup_num'] + 1;//默认开1个
        for ($i = 1; $i <= $num; $i++) {
            $subtype = $i - 1;
            $isBuy = $playerSeasonLineupNum>=$i ? 1 : 0;
            $cost = tt_get_view_rewards([[Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $conf['season_lineup'][$playerSeasonLineupNum]??0]]);
            $lineupId = $this->getLineupIdByType($this->uid, $lineupType, $subtype);
            if (!empty($lineupId)){
                $lineupInfo = $this->getLineupInfo($lineupId);
                $lineupInfo['subtype'] = $subtype;
                $lineupInfo['lineup_no'] = $lineupInfo['lineup_info']['lineup_no'];
                $lineupInfo['is_buy'] = $isBuy;
                $lineupInfo['cost'] = $cost;
                $list[] = $lineupInfo;
            }else{
                $list[] = array('subtype' => $subtype, 'lineup_no' => $i, 'is_buy'=>$isBuy, 'cost' => $cost);
            }
        }

        //排序
        if(!empty($list)){
            array_multisort(array_column($list, 'lineup_no'), SORT_ASC , $list);
        }

        return $list;
    }

    /*
     * 购买赛季阵容扩展
     */
    public function buyLineupPos($lineupType){
        //获取不同玩法阵容最大阵容上限
        $num = $this->getLineupMaxNum($lineupType);
        //获取购买的赛季阵容数量
        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, ['season_lineup_num']);
        $playerSeasonLineupNum = (int)$playerExtraInfo['season_lineup_num'] + 1;//默认开1个
        if($playerSeasonLineupNum+1 > $num){
            E(Constant_Status::PARAM_ERROR);//已满
        }
        $conf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SEASON_LINEUP, true);
        if(empty($conf['season_lineup'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $costNum = $conf['season_lineup'][$playerSeasonLineupNum]??0;
        if(empty($costNum)){
            E(Constant_Status::CONFIG_ERROR);
        }
        Redis('PlayerExtra')->hIncrPlayerExtra($this->uid, ['season_lineup_num'=>1], $this->playerExpireTime);
        $exchange = [];
        tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $costNum]], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        return [
            'exchange' => $exchangeResult
        ];
    }

    /**
     * @desc 获取不同玩法阵容最大阵容上限
     * @param $lineupType
     * @return int
     */
    public function getLineupMaxNum($lineupType){
        //联赛支持解锁多阵容
        if($lineupType == self::LINEUP_TYPE_SEASON){
            $num = 1;
            $conf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SEASON_LINEUP, true);
            if(!empty($conf['season_lineup'])){
                $num = count($conf['season_lineup']);
            }
        }else{
            $num = !empty($this->lineupTypeArr[$lineupType]['lineup_num']) ? $this->lineupTypeArr[$lineupType]['lineup_num'] : 1;
        }
        return $num;
    }

    /**
     * @desc 复制阵容(不存在才复制)
     * @param $sourceLineupType     int 原阵容类型
     * @param $targetLineupType     int 新阵容类型
     * @param $sourceLineupSubtype  int 原阵容子类型
     * @param $targetLineupSubtype  int 新阵容子类型
     * @return mixed
     * @throws Exception
     */
    public function copyLineup($sourceLineupType, $targetLineupType, $sourceLineupSubtype = self::LINEUP_SUBTYPE_COMMON, $targetLineupSubtype = self::LINEUP_SUBTYPE_COMMON){
        //判定从阵容是否存在
        $targetLineupTypeInfo = $this->redis->getPlayerLineupTypeInfo($this->uid, $targetLineupType, $targetLineupSubtype, ['lineup_id']);
        if(empty($targetLineupTypeInfo['lineup_id'])) {//不存在才复制
            $sourceLineupTypeInfo = $this->redis->getPlayerLineupTypeInfo($this->uid, $sourceLineupType, $sourceLineupSubtype, ['lineup_id']);
            if (empty($sourceLineupTypeInfo['lineup_id'])) {//主阵容不存在不能复制
                E(Constant_Status::LINEUP_NOT_EXIST);
            }

            $sourceLineup = $this->getLineupInfoAll($sourceLineupTypeInfo['lineup_id'], true);
            $targetLineup = $this->_copyLineup($targetLineupType, $targetLineupSubtype, $sourceLineup);
        } else {
            $targetLineup = $this->getLineupInfoAll($targetLineupTypeInfo['lineup_id'], true);
        }
        return $targetLineup;
    }

    /**
     * @desc 复制新类型阵容
     * @param $type
     * @param $subtype
     * @param $sourceLineup
     * @return array
     * @throws Exception
     */
    public function _copyLineup($type, $subtype, $sourceLineup){
        $nowTime = tt_time();
        $data = array(
            'id'          => $this->redis->getPlayerLineupCreateId(),
            'type'        => $type,
            'sub_type'        => $subtype,
            'player_id'   => $this->uid,
            'create_time' => $nowTime,
        );
        $data = array_merge($sourceLineup['lineup_info'], $data);
        $coachData = [];
        if (!empty($sourceLineup['coach_lineup_info'])) {
            $coachData = array_merge($sourceLineup['coach_lineup_info'], [
                'player_id' => $this->uid,
                'update_time' => $nowTime,
            ]);
        }

        foreach ($sourceLineup['lineup_cards'] as $pos => $lineupCardsInfo){
            if (!empty($lineupCardsInfo['cards_id'])){
                $lineupCardsInfo['lineup_id'] = $data['id'];
                $lineupCardsInfo['player_id'] = $data['player_id'];
                //设置阵容指定位置卡牌信息
                $this->redis->setLineupCardsInfo($data['id'], $pos, $lineupCardsInfo, $this->playerExpireTime);

                //保存新卡牌所在阵容列表
                if (!isset($this->cachePlayerCardsLineupList[$lineupCardsInfo['cards_id']])){
                    $newLineupIds = $this->redis->getPlayerCardsLineupList($this->uid, $lineupCardsInfo['cards_id']);
                }else{
                    $newLineupIds = $this->cachePlayerCardsLineupList[$lineupCardsInfo['cards_id']];
                }

                if(!isset($newLineupIds[$lineupCardsInfo['lineup_id']])){
                    $newLineupIds[$lineupCardsInfo['lineup_id']] = intval($lineupCardsInfo['lineup_id']);
                    $this->redis->setPlayerCardsLineupList($this->uid, $lineupCardsInfo['cards_id'], $newLineupIds, $this->playerExpireTime);
                    $this->cachePlayerCardsLineupList[$lineupCardsInfo['cards_id']] = $newLineupIds;
                }
            }
        }

        //赛季备选阵容
        if ($type == self::LINEUP_TYPE_SEASON && !empty($subtype)){
            $data['is_spare'] = 1;
        }

        $data['lineup_no'] = $subtype + 1;
        //保存玩家阵容信息
        $this->redis->setLineupInfo($data['id'], $data, $this->playerExpireTime);

        //教练阵容信息
        if ($coachData) {
            Redis('CoachLineup')->setLineupInfo($data['id'], $coachData, $this->playerExpireTime);
        }

        //教练阵容卡牌信息
        foreach ($sourceLineup['coach_lineup_cards'] as $pos => $coachLineupCardsInfo){
            if (!empty($coachLineupCardsInfo['cards_id'])){
                $coachLineupCardsInfo['lineup_id'] = $data['id'];
                //设置阵容指定位置卡牌信息
                Redis('CoachLineup')->setLineupCardsInfo($data['id'], $pos, $coachLineupCardsInfo, $this->playerExpireTime);

                //保存新卡牌所在阵容列表
                if (!isset($this->cachePlayerCoachCardsLineupList[$coachLineupCardsInfo['cards_id']])){
                    $newCoachLineupIds = Redis('CoachLineup')->getPlayerCardsLineupList($this->uid, $coachLineupCardsInfo['cards_id']);
                }else{
                    $newCoachLineupIds = $this->cachePlayerCoachCardsLineupList[$coachLineupCardsInfo['cards_id']];
                }

                if(!isset($newCoachLineupIds[$coachLineupCardsInfo['lineup_id']])){
                    $newCoachLineupIds[$coachLineupCardsInfo['lineup_id']] = intval($coachLineupCardsInfo['lineup_id']);
                    Redis('CoachLineup')->setPlayerCardsLineupList($this->uid, $coachLineupCardsInfo['cards_id'], $newCoachLineupIds, $this->playerExpireTime);
                    $this->cachePlayerCoachCardsLineupList[$coachLineupCardsInfo['cards_id']] = $newCoachLineupIds;
                }
            }
        }

        if($type != self::LINEUP_TYPE_DEADLINE_SEASON){
            //设置阵容类型的阵容id
            $this->redis->setPlayerLineupTypeInfo($this->uid, $type, $subtype, array('lineup_id' => $data['id']), $this->playerExpireTime);
            //获取玩家类型阵容列表
            $this->redis->setPlayerTypeLineupList($this->uid, $type, $data['create_time'], $data['id'], $this->playerExpireTime);
        }
        //更新阵容战力
        $this->triggerUpPlayerLineupAbility($this->uid, $data['id']);

        return array(
            'lineup_info' => $data,
            'lineup_cards' => $sourceLineup['lineup_cards'],
            'coach_lineup_info' => $coachData,
            'coach_lineup_cards' => $sourceLineup['coach_lineup_cards'],
        );
    }


    /**
     * 更新玩家战力所在分组
     * 全服最大战力 && 最小战力
     * @param $playerId
     * @param $oldAbility
     * @param $newAbility
     * @param $type
     * @return bool
     */
    public function updatePlayerAbilityRange($serverId, $playerId, $oldAbility, $newAbility, $type){
        //新旧战力值不等
        if($oldAbility != $newAbility){
            $oldNumList = str_split($oldAbility);
            $lastOldNumber = $oldNumList[count($oldNumList) - 1];
            $oldMin = $oldAbility - $lastOldNumber;
            $newNumList = str_split($newAbility);
            $lastNewNumber = $newNumList[count($newNumList) - 1];

            $newMin = $newAbility - $lastNewNumber;
            //所在分组不一致, 移出旧分组 加入新分组
            if($oldMin != $newMin){
                $this->redis->remPlayerAbilityRange($serverId, $type, $oldMin , $oldMin + 9, $playerId);
            }
            $this->redis->addPlayerAbilityRange($serverId, $type, $newMin , $newMin + 9, $playerId, $newAbility);
            //战力临界值
            $boundary = $this->redis->getPlayerAbilityBoundary($serverId , $type);
            $updateBoundary = array();
            if(empty($boundary['min']) || $newAbility < $boundary['min']){
                $updateBoundary['min'] = $newAbility;
            }
            if($newAbility > $boundary['max']){
                $updateBoundary['max'] = $newAbility;
            }
            //更新战力临界值
            if(!empty($updateBoundary)){
                $this->redis->setPlayerAbilityBoundary($serverId, $type, $updateBoundary);
            }
        }
        return true;
    }

    /**
     * @desc 阵容切换
     * @param $seasonLineupSubtype    int 赛季阵容子类型
     * @param $targetLineupType int 目标阵容类型
     * @return bool
     * @throws Exception
     */
    public function lineupSwitch($seasonLineupSubtype, $targetLineupType){
        $this->addLock();
        //检测要切换阵容源
        $lineupInfo = $this->checkLineup(self::LINEUP_TYPE_SEASON, $seasonLineupSubtype);
        if (empty($lineupInfo['lineup_id'])){
            E(Constant_Status::LINEUP_NOT_EXIST);
        }

        $sourceLineupId = $lineupInfo['lineup_id'];

        if ($targetLineupType == self::LINEUP_TYPE_SEASON){
            //赛季出战阵容
            $currLineupId = $this->getLineupIdByType($this->uid, $targetLineupType);
            if (empty($currLineupId)){
                E(Constant_Status::LINEUP_NOT_EXIST);
            }
            $currLineupInfo = $this->redis->getLineupInfo($currLineupId);
            $currLineupInfo['lineup_no'] = !empty($currLineupInfo['lineup_no']) ? $currLineupInfo['lineup_no'] : 1;

            //阵容id互换
            $this->redis->setPlayerLineupTypeInfo($this->uid, $targetLineupType, $seasonLineupSubtype, array('lineup_id' => $currLineupId), $this->playerExpireTime);
            //赛季出战阵容
            $this->redis->setPlayerLineupTypeInfo($this->uid, $targetLineupType, self::LINEUP_SUBTYPE_COMMON, array('lineup_id' => $lineupInfo['lineup_id']), $this->playerExpireTime);
            //阵容备选更新
            $this->redis->setLineupInfo($currLineupId, array('is_spare' => 1), $this->playerExpireTime);
            //阵容备选更新
            $this->redis->setLineupInfo($lineupInfo['lineup_id'], array('is_spare' => 0), $this->playerExpireTime);

            //更新阵容战力
            $this->triggerUpPlayerLineupAbility($this->uid, $lineupInfo['lineup_id']);
        }else{
            $targetLineupId = $this->getLineupIdByType($this->uid, $targetLineupType);
            //阵容不存在，直接复制阵容
            if (empty($targetLineupId)){
                $targetLineupInfo = $this->copyLineup(self::LINEUP_TYPE_SEASON, $targetLineupType, $seasonLineupSubtype);
                $list[$targetLineupInfo['lineup_info']['id']] = $targetLineupInfo;
            }else{//阵容存在则同步

                $cardsList = array();
                $sourceLineupInfo = $this->redis->getLineupInfo($sourceLineupId);
                $sourceLineupInfo['ability'] = !empty($sourceLineupInfo['ability']) ? $sourceLineupInfo['ability'] : 0;
                if(empty($sourceLineupInfo['player_id'])){
                    E(Constant_Status::LINEUP_NOT_EXIST);
                }

                $playerCardsIdValueArr = array();
                $maxPos = $this->getMaxPos();
                for ($pos = 1; $pos <= $maxPos; $pos ++){
                    $lineupCardsInfo = $this->redis->getLineupCardsInfo($sourceLineupId, $pos);
                    if (!empty($lineupCardsInfo['cards_id'])){
                        $cardsList[$pos] = $lineupCardsInfo;
                        $playerCardsIdValueArr[] = $cardsList[$pos]['cards_id'];
                    }
                }

                $this->_syncLineup($sourceLineupInfo, $targetLineupId, $targetLineupType, $maxPos, $cardsList, $playerCardsIdValueArr);
            }
        }

        return true;
    }

    /**
     * @desc 获取同步阵容列表
     * @param $sourceLineupType    int 源阵容类型
     * @return array
     */
    public function getSyncLineupList($sourceLineupType){
        $list = array();
        foreach ($this->lineupTypeArr as $lineupType => $lineupConfig){
            //赛季主阵容不显示
            if ($lineupType == $sourceLineupType){
                continue;
            }
            if (empty($lineupConfig['is_sync_season'])){
                continue;
            }
            $list[] = array('type' => $lineupType, 'is_sync_season' => $lineupConfig['is_sync_season']);
        }

        return $list;
    }

    /**
     * @desc 同步阵容
     * @param $sourceLineupType int 同步源阵容类型
     * @param $types
     * @return array
     * @throws Exception
     */
    public function syncLineup($sourceLineupType, $types){
        $this->addLock();

        $sourceLineupId = $this->getLineupIdByType($this->uid, $sourceLineupType);
        if (empty($sourceLineupId)){
            E(Constant_Status::LINEUP_NOT_EXIST);
        }

        //检测阵容是否完整
        $this->checkLineup($sourceLineupType);

        $cardsList = array();
        $sourceLineupInfo = $this->redis->getLineupInfo($sourceLineupId);
        $sourceLineupInfo['ability'] = !empty($sourceLineupInfo['ability']) ? $sourceLineupInfo['ability'] : 0;
        if(empty($sourceLineupInfo['player_id'])){
            E(Constant_Status::LINEUP_NOT_EXIST);
        }

        $playerCardsIdValueArr = array();
        $maxPos = $this->getMaxPos();
        for ($pos = 1; $pos <= $maxPos; $pos ++){
            $cardsList[$pos] = $this->redis->getLineupCardsInfo($sourceLineupId, $pos);
            if (!empty($cardsList[$pos]['cards_id'])){
                $playerCardsInfo = Redis('Cards')->getPlayerCardsInfo($cardsList[$pos]['cards_id']);
                //无论是否是本人卡牌，租借中的卡牌 不能进行阵容同步动作
                if(!empty($playerCardsInfo['lease_state']) || !empty($playerCardsInfo['lease_player_id'])){
                    E(Constant_Status::PLAYER_CARDS_LEASEING_LINEUP);
                }
                $playerCardsIdValueArr[] = $cardsList[$pos]['cards_id'];
            }
        }

        //获取玩家临时阵容信息
        $tmpLineupInfo = $this->redis->getTmpLineupInfo($sourceLineupId);

        $list = array();

        foreach ($types as $targetLineupType){
            //源阵容类型不同步
            if ($targetLineupType == $sourceLineupType){
                continue;
            }
            //是否可同步
            if (empty($this->lineupTypeArr[$targetLineupType]['is_sync_season'])){
                continue;
            }

            $targetLineupId = $this->getLineupIdByType($this->uid, $targetLineupType);
            //阵容不存在，直接复制阵容
            if (empty($targetLineupId)){
                $targetLineupInfo = $this->copyLineup($sourceLineupType, $targetLineupType);
                $list[$targetLineupInfo['lineup_info']['id']] = $targetLineupInfo;
                $targetLineupId = $targetLineupInfo['lineup_info']['id'];
                //复制羁绊
                M('User_PlayerYoke')->copyLineupYokeList($targetLineupId, $sourceLineupId);
                //为了覆盖临时战力
                if (!empty($tmpLineupInfo['ability'])){
                    $this->triggerUpPlayerLineupAbility($this->uid, $targetLineupId);
                }
            }else{//阵容存在则同步
                $list[$targetLineupId] = $this->_syncLineup($sourceLineupInfo, $targetLineupId, $targetLineupType, $maxPos, $cardsList, $playerCardsIdValueArr);
            }

            if (!empty($tmpLineupInfo['ability'])){
                $this->redis->setTmpLineupInfo($targetLineupId, array('ability' => $tmpLineupInfo['ability']), self::TMP_LINEUP_EXPIRE);
            }
        }

        return $list;
    }

    /**
     * @desc 同步阵容
     * @param $sourceLineupInfo
     * @param $targetLineupId
     * @param $targetLineupType
     * @param $maxPos
     * @param $cardsList
     * @param $playerCardsIdValueArr
     * @return array
     */
    private function _syncLineup($sourceLineupInfo, $targetLineupId, $targetLineupType, $maxPos, $cardsList, $playerCardsIdValueArr){
        $lineupData = $sourceLineupInfo;
        //目标阵容id
        $lineupData['id'] = $targetLineupId;
        //目标阵容类型
        $lineupData['type'] = $targetLineupType;
        //创建时间不变
        unset($lineupData['create_time'], $lineupData['lineup_no'], $lineupData['is_spare']);
        //保存玩家阵容信息
        $this->redis->setLineupInfo($targetLineupId, $lineupData, $this->playerExpireTime);

        //返回的阵容信息
        $list = array('lineup_info' => $lineupData);

        //阵容卡牌
        for ($_pos = 1; $_pos <= $maxPos; $_pos++) {
            $targetLineupCardsInfo = $this->redis->getLineupCardsInfo($targetLineupId, $_pos);

            //本次布阵有位置
            if (!empty($cardsList[$_pos])){
                $newLineupCardsData = $cardsList[$_pos];
                if(!empty($newLineupCardsData['cards_id'])){
                    $playerLineupCardsInfo = Redis('Cards')->getPlayerCardsInfo($newLineupCardsData['cards_id']);
                    //无论是否是本人卡牌，租借中的卡牌 不能进行阵容同步动作
                    if(!empty($playerLineupCardsInfo['lease_state']) || !empty($playerLineupCardsInfo['lease_player_id'])){
                        E(Constant_Status::PLAYER_CARDS_LEASEING_LINEUP);
                    }
                }
                $newLineupCardsData['lineup_id'] = $targetLineupId;
                unset($newLineupCardsData['id']);
                $this->redis->setLineupCardsInfo($targetLineupId, $_pos, $newLineupCardsData, $this->playerExpireTime);

                //返回的阵容卡牌信息
                $list['lineup_cards'][$_pos] = $newLineupCardsData;

                //保存新卡牌所在阵容列表
                if (!isset($this->cachePlayerCardsLineupList[$newLineupCardsData['cards_id']])){
                    $newLineupIds = $this->redis->getPlayerCardsLineupList($this->uid, $newLineupCardsData['cards_id']);
                }else{
                    $newLineupIds = $this->cachePlayerCardsLineupList[$newLineupCardsData['cards_id']];
                }
                if(!isset($newLineupIds[$targetLineupId])){
                    $newLineupIds[$targetLineupId] = intval($targetLineupId);
                    $this->redis->setPlayerCardsLineupList($this->uid, $newLineupCardsData['cards_id'], $newLineupIds, $this->playerExpireTime);
                    $this->cachePlayerCardsLineupList[$newLineupCardsData['cards_id']] = $newLineupIds;
                }
            }else{
                //移除阵容卡牌数据
                if (!empty($targetLineupCardsInfo['cards_id'])){
                    //设置为空
                    $this->redis->setLineupCardsInfo($targetLineupId, $_pos, array('cards_id' => 0,'match_time' => 0, 'yoke_level_id' => 0, 'add_free_throw_accuracy' => 0, 'add_power' => 0), $this->playerExpireTime);
                    //删除阵容指定位置卡牌信息
                    $this->redis->delLineupCardsInfo($targetLineupId, $_pos);
                }
            }

            //删除旧卡牌所在阵容列表
            if (!empty($targetLineupCardsInfo['cards_id']) && !in_array($targetLineupCardsInfo['cards_id'], $playerCardsIdValueArr)){
                $oldPlayerCardsId = $targetLineupCardsInfo['cards_id'];
                if (!isset($this->cachePlayerCardsLineupList[$oldPlayerCardsId])){
                    $oldLineupIds = $this->redis->getPlayerCardsLineupList($this->uid, $oldPlayerCardsId);
                }else{
                    $oldLineupIds = $this->cachePlayerCardsLineupList[$oldPlayerCardsId];
                }
                if(isset($oldLineupIds[$targetLineupId])){
                    unset($oldLineupIds[$targetLineupId]);
                    $this->redis->setPlayerCardsLineupList($this->uid, $oldPlayerCardsId, $oldLineupIds, $this->playerExpireTime);
                    $this->cachePlayerCardsLineupList[$oldPlayerCardsId] = $oldLineupIds;
                }
            }
        }

        $list['coach_lineup_info'] = $list['coach_lineup_cards'] = array();
        //教练组
        $sourceCoachLineupInfo = Redis('CoachLineup')->getLineupInfo($sourceLineupInfo['id']);
        $triggerAbility = true;
        if (!empty($sourceCoachLineupInfo)){
            $coachLineupData = $sourceCoachLineupInfo;
            //目标阵容id
            $coachLineupData['id'] = $targetLineupId;
            $coachLineupData['update_time'] = tt_time();

            $list['coach_lineup_info'] = $coachLineupData;
            //保存玩家教练阵容信息
            Redis('CoachLineup')->setLineupInfo($targetLineupId, $coachLineupData, $this->playerExpireTime);

            //教练卡牌
            $coachCardsList = $this->getCoachCardList($sourceLineupInfo['id'], $sourceCoachLineupInfo);

            $playerCoachCardsIdValueArr = array();
            if (!empty($coachCardsList)){
                foreach ($coachCardsList as $coachCardsRow){
                    $playerCoachCardsIdValueArr[] = $coachCardsRow['cards_id'];
                }
            }

            $coachPos = M('User_CoachLineup')->getMaxPos($this->uid);

            //阵容卡牌
            for ($_pos = 1; $_pos <= $coachPos; $_pos++) {
                $targetCoachLineupCardsInfo = Redis('CoachLineup')->getLineupCardsInfo($targetLineupId, $_pos);

                //本次布阵位置上有教练
                if (!empty($coachCardsList[$_pos])){
                    $newCoachLineupCardsData = $coachCardsList[$_pos];
                    $newCoachLineupCardsData['lineup_id'] = $targetLineupId;
                    unset($newCoachLineupCardsData['id']);
                    Redis('CoachLineup')->setLineupCardsInfo($targetLineupId, $_pos, $newCoachLineupCardsData, $this->playerExpireTime);

                    //返回的阵容教练卡牌信息
                    $list['coach_lineup_cards'][$_pos] = $newCoachLineupCardsData;

                    //保存新卡牌所在阵容列表
                    if (!isset($this->cachePlayerCoachCardsLineupList[$newCoachLineupCardsData['cards_id']])){
                        $newCoachLineupIds = Redis('CoachLineup')->getPlayerCardsLineupList($this->uid, $newCoachLineupCardsData['cards_id']);
                    }else{
                        $newCoachLineupIds = $this->cachePlayerCoachCardsLineupList[$newCoachLineupCardsData['cards_id']];
                    }
                    if(!isset($newCoachLineupIds[$targetLineupId])){
                        $newCoachLineupIds[$targetLineupId] = intval($targetLineupId);
                        Redis('CoachLineup')->setPlayerCardsLineupList($this->uid, $newCoachLineupCardsData['cards_id'], $newCoachLineupIds, $this->playerExpireTime);
                        $this->cachePlayerCoachCardsLineupList[$newCoachLineupCardsData['cards_id']] = $newCoachLineupIds;
                    }
                }else{
                    //移除原阵容教练卡牌数据
                    if (!empty($targetCoachLineupCardsInfo['cards_id'])){
                        //设置为空
                        Redis('CoachLineup')->setLineupCardsInfo($targetLineupId, $_pos, array('cards_id' => 0,'offense_addition' => 0, 'defense_addition' => 0), $this->playerExpireTime);
                        //删除阵容指定位置卡牌信息
                        Redis('CoachLineup')->delLineupCardsInfo($targetLineupId, $_pos);
                    }
                }

                //删除旧卡牌所在阵容列表
                if (!empty($targetCoachLineupCardsInfo['cards_id']) && !in_array($targetCoachLineupCardsInfo['cards_id'], $playerCoachCardsIdValueArr)){
                    $oldPlayerCardsId = $targetCoachLineupCardsInfo['cards_id'];
                    if (!isset($this->cachePlayerCoachCardsLineupList[$oldPlayerCardsId])){
                        $oldLineupIds = Redis('CoachLineup')->getPlayerCardsLineupList($this->uid, $oldPlayerCardsId);
                    }else{
                        $oldLineupIds = $this->cachePlayerCoachCardsLineupList[$oldPlayerCardsId];
                    }
                    if(isset($oldLineupIds[$targetLineupId])){
                        unset($oldLineupIds[$targetLineupId]);
                        Redis('CoachLineup')->setPlayerCardsLineupList($this->uid, $oldPlayerCardsId, $oldLineupIds, $this->playerExpireTime);
                        $this->cachePlayerCoachCardsLineupList[$oldPlayerCardsId] = $oldLineupIds;
                    }
                }
            }
            M('User_CoachLineup')->triggerUpPlayerLineupAbility($this->uid, $targetLineupId);
            $triggerAbility = false;
        }

        //更新阵容战力(教练组更新过战力,会同步更新阵容战力)
        if ($triggerAbility) {
            $this->triggerUpPlayerLineupAbility($this->uid, $targetLineupId);
        }

        //更新羁绊
        M('User_PlayerYoke')->triggerSetPlayerYoke($this->uid, $targetLineupId);

        if ($targetLineupType == self::LINEUP_TYPE_SOCIETY_BOSS) {
            $oldLineupInfo = $this->redis->getLineupInfo($targetLineupId, ['ability', 'max_ability']);
            $this->updateSocietyGvgAbility($oldLineupInfo, $sourceLineupInfo['ability']);
        }

        return $list;
    }

    /**
     * @desc 获取赛季备选阵容ID列表
     * @return array
     * @throws Exception
     */
    public function getSeasonSpareLineupListByType(){
        $list = array();

        $lineupType = self::LINEUP_TYPE_SEASON;
        //获取不同玩法阵容最大阵容上限
        $num = $this->getLineupMaxNum($lineupType);

        for ($i = 1; $i <= $num; $i++) {
            $subtype = $i - 1;

            $lineupId = $this->getLineupIdByType($this->uid, $lineupType, $subtype);
            if (!empty($lineupId)){
                $lineupInfo = $this->redis->getLineupInfo($lineupId);
                if (!empty($lineupInfo['is_spare'])){
                    $list[] = $lineupId;
                }
            }
        }

        return $list;
    }

    /**
     * @desc 删除赛季备选阵容卡牌
     * @param $playerCardsId
     * @return bool
     * @throws Exception
     */
    public function delSeasonSpareLineupCards($playerCardsId){
        $maxPos = $this->getMaxPos();
        //获取赛季备选阵容ID列表
        $seasonSpareLineupList = $this->getSeasonSpareLineupListByType();

        if (!empty($seasonSpareLineupList)){
            //获取玩家卡牌所在阵容列表
            $lineupIds = $this->redis->getPlayerCardsLineupList($this->uid, $playerCardsId);

            if(!empty($lineupIds)) {
                $intersectLineupIds = array_intersect($seasonSpareLineupList, $lineupIds);
                if (!empty($intersectLineupIds)){
                    foreach ($intersectLineupIds as $lineupId){
                        for ($pos = 1; $pos <= $maxPos; $pos ++){
                            $lineupCardsInfo = $this->redis->getLineupCardsInfo($lineupId, $pos);

                            if (!empty($lineupCardsInfo['cards_id']) && $lineupCardsInfo['cards_id'] == $playerCardsId){
                                //设置为空
                                $this->redis->setLineupCardsInfo($lineupId, $pos, array('cards_id' => 0,'match_time' => 0, 'yoke_level_id' => 0, 'add_free_throw_accuracy' => 0, 'add_power' => 0), $this->playerExpireTime);
                                //删除阵容指定位置卡牌信息
                                $this->redis->delLineupCardsInfo($lineupId, $pos);
                                //更新阵容战力
                                $this->triggerUpPlayerLineupAbility($this->uid, $lineupId);
                                break;
                            }
                        }
                    }
                }
            }
        }

        return true;
    }

    /**
     * 获取玩家所有玩法最大战力
     * @return array
     */
    public function getPlayerMaxAbility(){
        $maxAbility = 0;
        foreach ($this->lineupTypeArr as $lineupType => $lineupConfig){
            $lineupIdArr = $this->redis->getPlayerTypeLineupList($this->uid, $lineupType);
            foreach ($lineupIdArr as $lineupId){
                $lineupInfo = $this->redis->getLineupInfo($lineupId, array('max_ability'));
                if(!empty($lineupInfo['max_ability']) && $lineupInfo['max_ability'] > $maxAbility){
                    $maxAbility = $lineupInfo['max_ability'];
                    $type = $lineupType;
                }
            }
        }
        return $maxAbility;
    }

    /**
     * 删除过期玩家战力所在分组
     * @param $playerId
     * @param $ability
     * @param $type
     * @return bool
     */
    public function removePlayerAbilityRange($serverId, $playerId, $ability, $type){
        $numList = str_split($ability);
        $lastNumber = $numList[count($numList) - 1];
        $currMin = $ability - $lastNumber;
        $this->redis->remPlayerAbilityRange($serverId, $type, $currMin, $currMin + 9, $playerId);
        return true;
    }

    /**
     * @desc 获取阵容上的卡牌（球员PID对应的卡牌）
     * @param $lineupId
     * @param $lineupCards
     * @return array
     * @throws Exception
     */
    public function getLineupCardList($lineupId, &$lineupCards) {
        $maxPos = $this->getMaxPos();
        $poss = array();
        for ($pos = 1; $pos <= $maxPos; $pos++){
            $poss[] = $pos;
        }

        $cardsList = $yokeIds = $templatePos = array();
        $lineupCardsInfos = $this->redis->getLineupCardsInfos($lineupId, $poss, ['cards_id', 'yoke_level_id']);
        foreach ($lineupCardsInfos as $k => $lineupCardsInfo) {
            $templatePos[$poss[$k]] = 0;
            if (!empty($lineupCardsInfo['cards_id'])) {
                $cardsList[$lineupCardsInfo['cards_id']] = $poss[$k];
                $templatePos[$poss[$k]] = $lineupCardsInfo['cards_id'];
            }
            if(!empty($lineupCardsInfo['yoke_level_id'])) {
                $staticYokeLevelInfo = Static_Data::getCardYokeLevelInfo($lineupCardsInfo['yoke_level_id']);
                $yokeIds[$staticYokeLevelInfo['yoke_id']] = $lineupCardsInfo['yoke_level_id'];
            }
        }

        if ($cardsList) {
            $lineupInfo = $this->getLineupByType($lineupId);
            if($lineupInfo['lineup_info']['type'] == self::LINEUP_TYPE_SIMULATE) {
                $playerStr = Redis('Simulate')->playerStrKey(C('APP_INFO.server_id'), $this->uid);
                $simulateCards = Redis('Simulate')->getCrossPlayerSimulateCards($playerStr);
                $playerCardsList = Redis('Lineup')->getLineupCardsInfos($lineupId, [1,2,3,4,5], ['cards_id','yoke_level_id']);
                $playerCardsInfos = [];
                for($i=1; $i<=5; $i++){
                    $playerCardsId = $playerCardsList[$i-1]['cards_id'];
                    $playerCardsInfo = $playerCardsList[$i-1];
                    $simulateCardRow = Static_CrossData::getSimulateCardsRow($playerCardsId);
                    $playerCardsInfo['star'] = 5;
                    $playerCardsInfo['duty_ids'] = empty($simulateCardRow) ? [] : json_decode($simulateCardRow['duty_ids'], true);
                    $playerCardsInfos[] = ['id'=>$playerCardsId, 'card_id'=>$simulateCardRow['card_id']??0, 'star'=>$playerCardsInfo['star'], 'duty_ids'=>$playerCardsInfo['duty_ids']];
                }
            }else{
                $cardsIds = array_keys($cardsList);
                $playerCardsInfos = Redis('Cards')->getPlayerCardsInfos($cardsIds, array('id', 'card_id', 'star', 'duty_ids'));
            }
            foreach ($playerCardsInfos as $idx => $playerCardsInfo) {
                if(empty($playerCardsInfo)) {
                    continue;
                }
                $staticCard = Static_Data::getCardInfo($playerCardsInfo['card_id']);
                $staticCardMemberInfo = Static_Data::getCardMemberInfo($staticCard['card_member_id']??0);
                //位置对应临时球员ID
                if(!empty($staticCardMemberInfo)){
                    $pos = $cardsList[$playerCardsInfo['id']];
                    $templatePos[$pos] = $staticCardMemberInfo['template_member_id'];
                    $lineupCards[$staticCardMemberInfo['template_member_id']]['player_card_id'] = $playerCardsInfo['id'];
                    $lineupCards[$staticCardMemberInfo['template_member_id']]['star'] = $playerCardsInfo['star'];
                    $lineupCards[$staticCardMemberInfo['template_member_id']]['duty_ids'] = $playerCardsInfo['duty_ids'];
                }
            }
        }

        return array($yokeIds, $templatePos);
    }

    /**
     * 获取阵容羁绊列表
     * @param $lineupId
     * @return array
     * @throws Exception
     */
    public function getLineupYokeList($lineupId) {
        $maxPos = $this->getMaxPos();
        $poss = array();
        for ($pos = 1; $pos <= $maxPos; $pos++){
            $poss[] = $pos;
        }

        $yokeIds = array();
        $lineupCardsInfos = $this->redis->getLineupCardsInfos($lineupId, $poss, ['cards_id', 'yoke_level_id']);
        foreach ($lineupCardsInfos as $k => $lineupCardsInfo) {
            if(!empty($lineupCardsInfo['yoke_level_id'])) {
                $staticYokeLevelInfo = Static_Data::getCardYokeLevelInfo($lineupCardsInfo['yoke_level_id']);
                $yokeIds[$staticYokeLevelInfo['yoke_id']] = $lineupCardsInfo['yoke_level_id'];
            }
        }

        return $yokeIds;
    }

    /**
     * @desc 获取复制阵容格式化数据(返回给前端用)
     * @param $newLineupInfo
     * @return array
     */
    public function getFormatCopyLineData($newLineupInfo){
        $data = array('id' => $newLineupInfo['lineup_info']['id'], 'is_spare' => 0, 'type' => $newLineupInfo['lineup_info']['type'], 'list' => array());

        if (!empty($newLineupInfo['lineup_cards'])){
            foreach ($newLineupInfo['lineup_cards'] as $pos => $lineupCardsRow){
                $data['list'][$pos] = $lineupCardsRow['cards_id'];
            }
        }

        if (!empty($newLineupInfo['coach_lineup_cards'])){
            foreach ($newLineupInfo['coach_lineup_cards'] as $pos => $coachLineupCardsRow){
                $data['coach_list'][$pos] = $coachLineupCardsRow['cards_id'];
            }
        }

        return $data;
    }

    /**
     * 复制玩家联赛阵容
     * @param int $playerId
     */
    public function triggerCopyPlayerLineup($playerId, $lineupType){
        $data = array(
            'player_id'  => $playerId,
            'lineup_type'  => $lineupType,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'copyPlayerLineup', $data);
    }

    /**
     * 复制联赛阵容给其他玩法
     * @param $targetType
     * @return bool
     */
    public function queueCopyPlayerLineup($targetType){
        $lineupId = 0;
        try{
            $lineupId =  M('User_Lineup')->getLineupIdByType($this->uid, $targetType);
            if(empty($lineupId)){
                $lineupInfo = M("User_Lineup")->copyLineup(Model_User_Lineup::LINEUP_TYPE_SEASON, $targetType);
                if(empty($lineupInfo['lineup_info']['id'])){
                    return false;
                }
                $lineupId = $lineupInfo['lineup_info']['id'];
                //积分赛阵容
                if($targetType == Model_User_Lineup::LINEUP_TYPE_PVE){
                    $isFull = 1;
                    for ($_pos = 1; $_pos <= Model_User_Lineup::STARTERS_MAX_POS; $_pos++) {
                        if (empty($lineupInfo['lineup_cards'][$_pos]['cards_id'])){
                            $isFull = 0;
                            break;
                        }
                    }
                    //主力必须都布阵后才能加入战力分组
                    if($isFull && !empty($lineupInfo['lineup_info']['ability'])){
                        M("User_Lineup")->updatePlayerAbilityRange($this->serverId, $this->uid, 0, $lineupInfo['lineup_info']['ability'], Model_User_Lineup::LINEUP_TYPE_PVE);
                    }
                }
                Redis()->commitMulti();
            }
        } catch (Exception $e) {
        }
        return $lineupId;
    }

    /**
     * @desc 根据类型获取玩家阵容ID
     * @param $playerId
     * @param $type
     * @param int $subtype
     * @return int
     */
    public function getActivityLineupIdByType($playerId, $activityId, $batchNo, $type, $subtype = self::LINEUP_SUBTYPE_COMMON) {
        $lineupTypeInfo = $this->redis->getPlayerActivityLineupTypeInfo($playerId, $activityId, $batchNo, $type, $subtype, ['lineup_id']);
        return (int)$lineupTypeInfo['lineup_id'];
    }

    /**
     * 触发阵容巨星时刻更新
     * @param $playerId
     * @param int $lineupId
     */
    public function triggerUpdateGiantMoment($playerId, int $lineupId = 0) {
        $data = array(
            'player_id'  => $playerId,
            'lineup_id'    => $lineupId,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'updateGiantMoment', $data);
    }

    /**
     * 更新巨星时刻皮肤
     * @param int $lineupId
     * @throws Exception
     */
    public function queueUpdateGiantMoment(int $lineupId = 0) {
        if (!empty($lineupId)) {
            $lineupIds = [$lineupId];
        } else {
            $lineupIds = $this->getLineupList();
        }

        foreach ($lineupIds as $lineupId) {
            //最高巨星时刻数值
            $maxGiantMomentNum = 0;
            //最高巨星时刻卡牌id
            $maxGiantMomentCardId = 0;
            //最高巨星时刻皮肤id
            $maxGiantMomentCardSkinId = 0;
            //最高巨星时刻皮肤过期时间
            $maxGiantMomentCardSkinTime = 0;

            $lineupDetail = Redis("Lineup")->getLineupInfo($lineupId, ['type']);
            $maxPos = $this->getMaxPos($lineupDetail['type']);
            $poss = [];
            for ($_pos = 1; $_pos <= $maxPos; $_pos++) {
                $poss[] = $_pos;
            }
            $lineupInfos = $this->redis->getLineupCardsInfos($lineupId, $poss, ['cards_id']);
            $cardsIds = [];
            foreach ($lineupInfos as $lineupInfo) {
                $cardsIds[] = $lineupInfo['cards_id'];
            }

            $playerCardsInfos = Redis('Cards')->getPlayerCardsInfos($cardsIds, ['card_id', 'skin_id', 'skin_time']);
            foreach ($playerCardsInfos as $playerCardsInfo) {
                $staticCardInfo = Static_Data::getCardInfo($playerCardsInfo['card_id']);
                //最高巨星时刻
                if (!empty($staticCardInfo['giant_moment']) && $staticCardInfo['giant_moment'] >= $maxGiantMomentNum) {
                    $maxGiantMomentNum = $staticCardInfo['giant_moment'];
                    $maxGiantMomentCardId = $playerCardsInfo['card_id'];
                    $maxGiantMomentCardSkinId = !empty($playerCardsInfo['skin_id']) ? (int)$playerCardsInfo['skin_id'] : 0;
                    $maxGiantMomentCardSkinTime = !empty($playerCardsInfo['skin_time']) ? (int)$playerCardsInfo['skin_time'] : 0;
                }
            }
            //保存玩家阵容信息
            $this->redis->setLineupInfo($lineupId, array(
                'giant_moment_card_id' => $maxGiantMomentCardId,
                'giant_moment_card_skin_id' => $maxGiantMomentCardSkinId,
                'giant_moment_card_skin_time' => $maxGiantMomentCardSkinTime
            ), $this->playerExpireTime);
        }
        Redis()->commitMulti();
    }

    /**
     * @desc 获取阵容卡牌等级总和
     * @param $lineupId
     * @return int
     * @throws Exception
     */
    public function getLineupCardsLevelTotal($lineupId) {
        $maxPos = $this->getMaxPos();
        $poss = [];
        for ($pos = 1; $pos <= $maxPos; $pos++){
            $poss[] = $pos;
        }

        $cardsList = [];
        $lineupCardsInfos = $this->redis->getLineupCardsInfos($lineupId, $poss, ['cards_id']);
        foreach ($lineupCardsInfos as $lineupCardsInfo) {
            if (!empty($lineupCardsInfo['cards_id'])) {
                $cardsList[$lineupCardsInfo['cards_id']] = $lineupCardsInfo;
            }
        }

        $total = 0;
        if ($cardsList) {
            $cardsIds = array_keys($cardsList);
            $playerCardsInfos = Redis('Cards')->getPlayerCardsInfos($cardsIds, array('level'));

            foreach ($playerCardsInfos as $idx => $playerCardsInfo) {
                if (!empty($playerCardsInfo['level'])){
                    $total += $playerCardsInfo['level'];
                }
            }
        }
        return $total;
    }

    /**
     * @desc 获取赛季阵容卡牌天赋总和
     * @return array
     * @throws Exception
     */
    public function getLineupCardsFactorAttr() {
        $res = array();

        $lineupId = $this->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);
        if (empty($lineupId)){
            return $res;
        }

        $maxPos = $this->getMaxPos();
        $poss = [];
        for ($pos = 1; $pos <= $maxPos; $pos++){
            $poss[] = $pos;
        }

        $cardsList = [];
        $lineupCardsInfos = $this->redis->getLineupCardsInfos($lineupId, $poss, ['cards_id']);
        foreach ($lineupCardsInfos as $lineupCardsInfo) {
            if (!empty($lineupCardsInfo['cards_id'])) {
                $cardsList[$lineupCardsInfo['cards_id']] = $lineupCardsInfo;
            }
        }

        if ($cardsList) {
            $cardsIds = array_keys($cardsList);
            $playerCardsInfos = Redis('Cards')->getPlayerCardsInfos($cardsIds, array('factor_list'));

            foreach ($playerCardsInfos as $idx => $playerCardsInfo) {
                if (!empty($playerCardsInfo['factor_list'])){
                    $buffList = array();
                    $total = 0;
                    foreach ($playerCardsInfo['factor_list'] as $cardFactorId => $factorBuffList){
                        if(!empty($factorBuffList)){
                            foreach ($factorBuffList as $factorBuffId) {
                                $staticFactorBuffInfo = Static_Data::getCardFactorBuffInfo($factorBuffId);
                                if(!empty($staticFactorBuffInfo['buff_id'])){
                                    $buffList[] = $staticFactorBuffInfo['buff_id'];
                                }
                            }
                        }
                    }

                    if (!empty($buffList)){
                        $buffAttrList = M('User_Cards')->getBuffAttrList($buffList);
                        if (!empty($buffAttrList)){
                            foreach ($buffAttrList as $num){
                                $total += $num;
                            }
                        }
                    }

                    if (empty($res[$total])){
                        $res[$total] = 1;
                    }else{
                        $res[$total]++;
                    }

                }
            }
        }

        $resAll = array();
        if (!empty($res)){
            foreach ($res as $factorNum => $cardNum){
                for ($i = 1; $i <= $factorNum; $i++) {
                    if (empty($resAll[$i])){
                        $resAll[$i] = $cardNum;
                    }else{
                        $resAll[$i] += $cardNum;
                    }
                }
            }
        }
        return $resAll;
    }

    /**
     * @desc 获取阵容卡牌加点总和
     * @return array
     * @throws Exception
     */
    public function getLineupCardsPointsList() {
        $res = array();

        $lineupId = $this->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);
        if (empty($lineupId)){
            return $res;
        }

        $maxPos = $this->getMaxPos();
        $poss = [];
        for ($pos = 1; $pos <= $maxPos; $pos++){
            $poss[] = $pos;
        }

        $cardsList = [];
        $lineupCardsInfos = $this->redis->getLineupCardsInfos($lineupId, $poss, ['cards_id']);
        foreach ($lineupCardsInfos as $lineupCardsInfo) {
            if (!empty($lineupCardsInfo['cards_id'])) {
                $cardsList[$lineupCardsInfo['cards_id']] = $lineupCardsInfo;
            }
        }

        if ($cardsList) {
            $cardsIds = array_keys($cardsList);
            $playerCardsInfos = Redis('Cards')->getPlayerCardsInfos($cardsIds, array('points_dist'));

            foreach ($playerCardsInfos as $idx => $playerCardsInfo) {
                $total = 0;
                if (!empty($playerCardsInfo['points_dist'])){
                    foreach ($playerCardsInfo['points_dist'] as $num){
                        $total += $num;
                    }
                }

                if (empty($res[$total])){
                    $res[$total] = 1;
                }else{
                    $res[$total]++;
                }
            }
        }

        $resAll = array();
        if (!empty($res)){
            foreach ($res as $pointsNum => $cardNum){
                for ($i = 1; $i <= $pointsNum; $i++) {
                    if (empty($resAll[$i])){
                        $resAll[$i] = $cardNum;
                    }else{
                        $resAll[$i] += $cardNum;
                    }
                }
            }
        }
        return $resAll;
    }

    /**
     * @desc 获取阵容十维属性之和
     * @param $lineupId
     * @return array
     * @throws Exception
     */
    public function getLineupTotalAttr($lineupId) {
        $totalAttrNum = 0;

        $attrArr = array();

        $lineupCards = $this->getLineupCards($lineupId, Model_User_Cards::CARD_ATTR);

        foreach ($lineupCards as &$lineupCard) {
            M('User_Cards')->getLineupCardAbilityAttr($lineupCard);
            foreach (Constant_HashMap::$cardFightAttrs as $field) {
                $totalAttrNum += $lineupCard[$field];
                if (empty($attrArr[$field])){
                    $attrArr[$field] = $lineupCard[$field];
                }else{
                    $attrArr[$field] += $lineupCard[$field];
                }
            }
        }

        return array('total_num' => $totalAttrNum, 'attr_list' => $attrArr);
    }

    /**
     * 释放玩家使用完毕的阵容
     * @param $lineupId
     * @return bool
     */
    public function queueReleaseLineup($lineupId){
        $lineupInfo = Redis('Lineup')->getLineupInfo($lineupId);
        if(empty($lineupInfo['player_id']) || $lineupInfo['player_id'] != $this->uid){
            return false;
        }
        $nowTime = tt_time();
        $maxPos = $this->getMaxPos();
        //球员
        for ($pos = 1; $pos <= $maxPos; $pos++) {
            $lineupPosCardsInfo = $this->redis->getLineupCardsInfo($lineupId, $pos, array('cards_id'));
            if(empty($lineupPosCardsInfo['cards_id'])){
                continue;
            }
            $cardsId = $lineupPosCardsInfo['cards_id'];
            //删除卡牌所在阵容列表
            $oldLineupList = $this->redis->getPlayerCardsLineupList($this->uid, $cardsId);
            if(isset($oldLineupList[$lineupId])){
                unset($oldLineupList[$lineupId]);
                $this->redis->setPlayerCardsLineupList($this->uid, $cardsId, $oldLineupList, $this->playerExpireTime);
            }
            //阵容卡牌id置空
            $this->redis->setLineupCardsInfo($lineupId, $pos, array('cards_id'=>0), $this->playerExpireTime);
        }

        //教练
        $coachPos = M('User_CoachLineup')->getMaxPos($this->uid);
        for ($cpos = 1; $cpos <= $coachPos; $cpos ++){
            $lineupCardsInfos = Redis('CoachLineup')->getLineupCardsInfo($lineupId, $cpos, array('cards_id'));
            if(empty($lineupCardsInfos['cards_id'])){
                continue;
            }
            $coachCardsId = $lineupCardsInfos['cards_id'];

            //删除教练卡牌所在阵容列表
            $oldCoachLineupIds = Redis('CoachLineup')->getPlayerCardsLineupList($this->uid, $coachCardsId);
            if(isset($oldCoachLineupIds[$lineupId])){
                unset($oldCoachLineupIds[$lineupId]);
                Redis('CoachLineup')->setPlayerCardsLineupList($this->uid, $coachCardsId, $oldCoachLineupIds, $this->playerExpireTime);
            }
            Redis('CoachLineup')->setLineupCardsInfo($lineupId, $cpos, array('cards_id'=>0), $this->playerExpireTime);
        }
        //限时联赛阵容,保存阵容被释放的时间
        if($lineupInfo['type'] == self::LINEUP_TYPE_DEADLINE_SEASON){
            $lineupTeamList = json_decode($lineupInfo['team_list'], true);
            if(!empty($lineupTeamList['period']) && !empty($lineupTeamList['deadline_id'])){
                Redis('DeadlineSeason')->setPlayerDeadlinePeriodInfo($this->uid, $lineupTeamList['period'], $lineupTeamList['deadline_id'], array('lineup_release_time'=>$nowTime), $this->playerExpireTime);
            }
        }

        //跨服竞技场 阵容ID清除
        if(in_array($lineupInfo['type'], array(self::LINEUP_TYPE_ARENA_TOP, self::LINEUP_TYPE_ARENA_PVE))) {
            Redis('Lineup')->setPlayerLineupTypeInfo($this->uid, $lineupInfo['type'], $lineupInfo['sub_type'], ['lineup_id' => 0], $this->playerExpireTime);
            Redis('Lineup')->remPlayerTypeLineupList($this->uid, $lineupInfo['type'], $lineupId);
        }

        //标记该阵容为无效阵容
        Redis('Lineup')->setLineupInfo($lineupId, array('is_invalid'=>1), $this->playerExpireTime);

        //通知前端阵容失效
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['delete_lineup_ids' => [$lineupId]], [$this->uid]);
        Redis()->commitMulti();
        return true;
    }

    /**
     * 临时计算阵容战力
     * 限时联赛布阵有最低战力要求
     */
    private function getTemporaryLineupAbility($lineupId, $tmpLineupCardsInfos, $coachLineupInfo){
        $temCardsList = array();
        foreach ($tmpLineupCardsInfos as $savePos=>$tmpLineupCardsInfo) {
            if (!empty($tmpLineupCardsInfo['cards_id'])) {
                $temCardsList[$tmpLineupCardsInfo['cards_id']] = $tmpLineupCardsInfo;
            }
        }
        $cardsIds = array_keys($temCardsList);
        $playerCardsInfos = Redis('Cards')->getPlayerCardsInfos($cardsIds, Model_User_Cards::CARD_ATTR);
        $cardsSkillList = M('User_Skill')->getCardsList($cardsIds);
        $saveLineupCards = array();
        foreach ($playerCardsInfos as $idx => $playerCardsInfo) {
            $temCardsList[$cardsIds[$idx]]['id'] = $cardsIds[$idx];
            $temCardsList[$cardsIds[$idx]]['lineup_id'] = $lineupId;
            $temCardsList[$cardsIds[$idx]]['skill'] = [];
            if (!empty($cardsSkillList[$cardsIds[$idx]])) {
                $temCardsList[$cardsIds[$idx]]['skill'] = $cardsSkillList[$cardsIds[$idx]];
            }
            $saveLineupCards[] = array_merge($playerCardsInfo, $temCardsList[$cardsIds[$idx]]);
        }
        $this->getLineupCardsAbilityAttr($saveLineupCards, [], false, 0, [], $lineupId);
        //获取阵容战力
        $temporaryLineupAbility = $this->_getLineupAbility($saveLineupCards, [], $coachLineupInfo);
        return $temporaryLineupAbility;
    }

    /**
     * 批量复制
     * @param $sourceLineupType
     * @param $targetLineupType
     * @param $sourceLineupSubtype
     * @param $targetLineupSubtype
     * @return array
     * @throws Exception
     */
    public function copyLineupLoop($sourceLineupType, $targetLineupType, $sourceLineupSubtype = self::LINEUP_SUBTYPE_COMMON, $targetLineupSubtype = self::LINEUP_SUBTYPE_COMMON){
        //判定从阵容是否存在
        $targetLineupTypeInfo = $this->redis->getPlayerLineupTypeInfo($this->uid, $targetLineupType, $targetLineupSubtype, ['lineup_id']);
        $targetLineup = array();
        if(empty($targetLineupTypeInfo['lineup_id'])) {//不存在才复制
            $sourceLineupTypeInfo = $this->redis->getPlayerLineupTypeInfo($this->uid, $sourceLineupType, $sourceLineupSubtype, ['lineup_id']);
            if (!empty($sourceLineupTypeInfo['lineup_id'])) {//主阵容不存在不能复制
                $lineupInfo = M('User_Lineup')->getLineupInfo($sourceLineupTypeInfo['lineup_id']);
                if(!empty($lineupInfo['lineup_cards'])) {
                    $filterLineup = array_filter($lineupInfo['lineup_cards']);
                    if(count($filterLineup) >= Model_User_Lineup::MAX_POS) {
                        $sourceLineup = $this->getLineupInfoAll($sourceLineupTypeInfo['lineup_id'], true);
                        $targetLineup = $this->_copyLineup($targetLineupType, $targetLineupSubtype, $sourceLineup);
                    }
                }
            }

        } else {
            $targetLineup = $this->getLineupInfoAll($targetLineupTypeInfo['lineup_id'], true);
        }

        return $targetLineup;
    }

}
