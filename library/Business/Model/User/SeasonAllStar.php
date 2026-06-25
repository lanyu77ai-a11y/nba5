<?php
/**
 * 赛季全明星
 * {
 * "auction": {
 * "min": 100, //竞拍起步价
 * "add": 10,  //竞拍加价
 * "max": 1000 //竞拍一口价
 * },
 * "fight": {
 * "day": 5,    //比赛日
 * "hour": 22   //比赛日小时
 * },
 * "selection": {
 * "out": 3,    //大名单公布日
 * "num": 40    //大名单数量
 * }
 * }
 */

class Model_User_SeasonAllStar extends Model_User_Base {
    private $period;
    private $periodUnixTime;
    /** @var Model_Redis_SeasonAllStar $redis */
    private $redis;
    private $params;

    const STAGE_AUCTION = 1;
    const STAGE_FAIL = 2;
    const STAGE_VOTE = 3;
    const STAGE_MATCH_WAIT = 4;
    const STAGE_MATCH = 5;

    public function __construct() {
        parent::__construct();
        $this->period = tt_monday_date_format();
        $this->periodUnixTime = strtotime($this->period);
        /** @var Model_Redis_Season $redis */
        $this->redis = Redis('SeasonAllStar');
        $this->params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SEASON_ALLSTAR, true);
    }

    /**
     * 赛季全明星首页
     * @return array
     * @throws Exception
     */
    public function index($week = 0)
    {
        list(, $seasonTeamInfo) = $this->getSeasonTeam($week);
        $seasonInfo = Redis('Season')->getSeasonInfo($seasonTeamInfo['season_id'], ['allstar_stage', 'allstar_match_id', 'name_player_id', 'name_time']);
        $allStarMatchInfo = [];
        if ($seasonInfo['allstar_match_id']) {
            $matchInfo = Redis('Match')->getMatchInfo($seasonInfo['allstar_match_id'],
                ['host_id', 'guest_id', 'host_score', 'guest_score', 'host_ability', 'guest_ability', 'status',
                    'report_id', 'is_fight', 'start_time', 'host_player', 'guest_player']);
            $allStarMatchInfo = [
                'match_id' => $seasonInfo['allstar_match_id'],
                'host_id' => $matchInfo['host_id'],
                'guest_id' => $matchInfo['guest_id'],
                'match_time' => $matchInfo['start_time'],
                'status' => $matchInfo['status'],
                'report_id' => $matchInfo['report_id'],
                'is_fight' => $matchInfo['is_fight'],
                'host_score' => (int)$matchInfo['host_score'],
                'guest_score' => (int)$matchInfo['guest_score'],
                'host_ability' => (int)$matchInfo['host_ability'],
                'guest_ability' => (int)$matchInfo['guest_ability'],
                'host_player' => $matchInfo['host_player'] ? json_decode($matchInfo['host_player'], true) : [],
                'guest_player' => $matchInfo['guest_player'] ? json_decode($matchInfo['guest_player'], true) : [],
            ];
        }

        $namePlayerInfo = [];
        if ($seasonInfo['name_player_id'] && $seasonInfo['name_time']) {
            $namePlayerInfo = M('User_Season')->showPlayerInfo($seasonInfo['name_player_id']);
        }

        return [
            'stage' => (int)$seasonInfo['allstar_stage'],
            'match_info' => $allStarMatchInfo,
            'name_player_info' => $namePlayerInfo,
        ];
    }

    /**
     * 举办权竞选首页
     * @return array
     * @throws Exception
     */
    public function auctionIndex($week)
    {
        list(, $seasonTeamInfo, $period) = $this->getSeasonTeam($week);
        $seasonId = $seasonTeamInfo['season_id'];

        $seasonInfo = Redis('Season')->getSeasonInfo($seasonId, ['name_player_id', 'name_time']);

        $nowTime = tt_time();
        if ($period < $this->period) {
            $surplusSeconds = 0;
        } else {
            if ($period > $this->period) {
                $surplusSeconds = $this->periodUnixTime + 86400 * 7 - $nowTime + $this->params['auction']['deadline'] * 86400;
            } else {
                $surplusSeconds = $this->periodUnixTime + $this->params['auction']['deadline'] * 86400 - $nowTime;
            }
        }

        $lastPlayerInfo = $auctionInfo = [];
        if ($seasonInfo['name_player_id']) {
            $lastPlayerInfo = M('User_Season')->showPlayerInfo($seasonInfo['name_player_id']);
            $lastPlayerId = $this->redis->getAuctionLastPlayer($seasonId);
            $auctionInfo = $this->redis->getAuction($seasonId, $lastPlayerId, ['price', 'time', 'is_fixed']);
        }

        $logs = $this->redis->getAuctionLog($seasonId);

        return [
            'surplus_seconds' => $surplusSeconds,
            'player_info' => $lastPlayerInfo,
            'auction_info' => $auctionInfo,
            'finish_time' => (int)$seasonInfo['name_time'],
            'params' => [
                'min' => $this->params['auction']['min'],
                'max' => $this->params['auction']['max'],
                'add' => $this->params['auction']['add'],
            ],
            'logs' => $logs,
        ];
    }

    /**
     * 竞拍举办权
     * @param $isFixed
     * @param $price
     * @throws Exception
     */
    public function auction($isFixed, $price)
    {
        $this->addLock();
        list($seasonTeamId, $seasonTeamInfo, $period) = $this->getSeasonTeam();
        $seasonInfo = Redis('Season')->getSeasonInfo($seasonTeamInfo['season_id'], ['name_player_id', 'name_time', 'auction_num', 'allstar_stage']);
        if ((int)$seasonInfo['allstar_stage'] != self::STAGE_AUCTION) {
            E(Constant_Status::PARAM_ERROR);
        }

        if ($seasonInfo['name_time']) {
            //已经竞拍成功
            E(Constant_Status::SEASON_AUCTION_SUCCESS);
        }

        if ($seasonInfo['name_player_id'] == $this->uid) {
            //上次竞拍也是自己
            E(Constant_Status::SEASON_AUCTION_SELF);
        }
        $nowTime = tt_time();

        if (empty($this->params['fight']) || empty($this->params['auction'])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        if ($period == $this->period) {
            if ($nowTime >= $this->periodUnixTime + $this->params['auction']['deadline'] * 86400) {
                E(Constant_Status::SEASON_AUCTION_TIMEOUT);
            }
        }

        $lockKey = tt_create_rkey(['LOCK', 'SEASON_ALLSTAR', $seasonTeamInfo['season_id']]);
        if (!$this->addLock($lockKey)) {
            E(Constant_Status::PLAYER_LOCKED);
        }

        $success = false;
        $num = (int)$seasonInfo['auction_num'];
        if ($isFixed) {
            $cost = $this->params['auction']['max'];
            $success = true;
        } else {
            $cost = $this->params['auction']['min'] + $num * $this->params['auction']['add'];
            if ($price && $price != $cost) {
                E(Constant_Status::SEASON_AUCTION_PRICE_FRESH);
            }
            //超过一口价则使用一口价
            if ($cost >= $this->params['auction']['max']) {
                $cost = $this->params['auction']['max'];
                $success = true;
            }
        }
        if (!$cost) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $exchange = [];
        tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $cost]], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        $this->redis->setAuction($seasonTeamInfo['season_id'], $this->uid, [
            'season_team_id' => $seasonTeamId,
            'price' => $cost,
            'time' => $nowTime,
            'is_fixed' => (int)$isFixed,
        ], Model_User_Season::EXPIRE_TIME);
        $this->redis->hIncrByAuction($seasonTeamInfo['season_id'], $this->uid, ['num' => 1]);

        $this->redis->addAuctionPlayer($seasonTeamInfo['season_id'], $this->uid, $nowTime, Model_User_Season::EXPIRE_TIME);

        $updateSeasonInfo = [
            'name_player_id' => $this->uid,
        ];
        Redis('Season')->setSeasonInfo($seasonTeamInfo['season_id'], $updateSeasonInfo);
        Redis('Season')->hIncrBySeasonInfo($seasonTeamInfo['season_id'], ['auction_num' => 1]);

        if ($success) {
            $this->auctionSuccess($seasonTeamInfo['season_id'], $cost, $nowTime);
        }

        $this->redis->addAuctionLog($seasonTeamInfo['season_id'], [
            'player_info' => M('User_Fight')->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON),
            'cost' => $cost,
            'is_fixed' => (int)$isFixed,
            'time' => $nowTime,
        ], Model_User_Season::EXPIRE_TIME);

        if ($num > 0) {
            //退款
            $lastPlayerId = $this->redis->getAuctionLastPlayer($seasonTeamInfo['season_id']);
            $lastAuction = $this->redis->getAuction($seasonTeamInfo['season_id'], $lastPlayerId, ['price']);
            $this->setPlayerId($lastPlayerId);
            $exchange = [];
            tt_reward_to_exchange([[Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $lastAuction['price']]], $exchange);
            M('User_Player')->exchange($exchange, 1);
            if(!empty($this->params['auction']['message']['fail'])){
                $successMessage = Static_Data::getMessageById($this->params['auction']['message']['fail']);
                M('User_Message')->createPlayerMessage($successMessage, [$lastAuction['price']]);
            }
        }

        return [
            'exchange' => $exchangeResult,
        ];
    }

    /**
     * 赛季全明星获取战术列表
     * @param $type
     * @param $division
     * @return array
     * @throws Exception
     */
    public function getTacticsList($type, $division)
    {
        list(, $seasonTeamInfo, $period) = $this->getSeasonTeam();
        $seasonLevelInfo = Static_Data::getSeasonLevelInfo($seasonTeamInfo['level']);
        $tacticsList = Static_Data::getCardTacticsList($type);
        $seasonLineup = $this->redis->getLineup($seasonTeamInfo['season_id'], ['time', 'tactic_'.$division]);

        $tacticList = [];
        if ($seasonLineup['time'] && $seasonLineup['tactic_'.$division]) {
            $tacticList = json_decode($seasonLineup['tactic_'.$division], true);
        }

        $list = [];
        foreach($tacticsList as $row) {
            $staticTacticsId = $row['id'];
            $staticTactics = Static_Data::getTacticsInfo($staticTacticsId);
            $staticTacticsLevel = Static_Data::getTacticsLevelInfo($staticTacticsId, $seasonLevelInfo['allstar_tactic']);
            $list[] = [
                'id' => $staticTacticsId,
                'name' => $staticTactics['name'],
                'buff_title' => $staticTacticsLevel['buff_title'],
                'debuff_title' => $staticTacticsLevel['debuff_title'],
                'vote' => $tacticList[$staticTacticsId] ?? 0,
            ];
        }
        return [
            'list' => $list,
            'level' => $seasonLevelInfo['allstar_tactic'],
            'is_publish' => $seasonLineup['time'] ? 1 : 0,
        ];
    }

    /**
     * 获取投票阵容
     * @return array
     */
    public function getVoteLineup($week) {
        list(, $seasonTeamInfo, $period) = $this->getSeasonTeam($week);

        $lineup = $this->redis->getPlayerLineup($this->uid, $seasonTeamInfo['season_id'], ['cards', 'offense_tactic', 'defense_tactic', 'num', 'update_time']);
        $cards = [];
        if (!empty($lineup['cards'])) {
            $lineup['cards'] = json_decode($lineup['cards'], true);
            $cards = $this->showCardsList($seasonTeamInfo['season_id'], $seasonTeamInfo['division'], $lineup['cards']);
        }

        $seasonLevelInfo = Static_Data::getSeasonLevelInfo($seasonTeamInfo['level']);
        list($startTime, $endTime) = $this->getVoteTime($period);

        $player = Redis('Player')->getPlayerById($this->uid, ['id', 'vip']);
        $voteBuyLimit = M('User_VipPrivilege')->vvip(Model_User_VipPrivilege::VIP_TYPE_SEASON_ALLSTAR_VOTE_BUY_NUM, $player['vip']);

        $date = date('Ymd');
        $dateInfo = $this->redis->getDate($this->uid, $date, ['buy_times', 'use_times']);

        return array(
            'cards' => $cards,
            'num' => (int)$lineup['num'],
            'start_time' => $startTime,
            'end_time' => $endTime,
            'offense_tactic' => (int)$lineup['offense_tactic'],
            'defense_tactic' => (int)$lineup['defense_tactic'],
            'tactic_level' => $seasonLevelInfo['allstar_tactic'],
            'vote' => [
                'config' => $this->params['vote'],
                'buy_limit' => (int)$voteBuyLimit,
                'use_times' => (int)$dateInfo['use_times'],
                'buy_times' => (int)$dateInfo['buy_times'],
            ],
        );
    }

    /**
     * 设置赛季全明星投票阵容
     * @param $cards
     * @param $offenseId
     * @param $defenseId
     * @return int[]
     * @throws Exception
     */
    public function setLineup($cards, $offenseId, $defenseId) {
        $this->addLock();
        list(, $seasonTeamInfo, $period) = $this->getSeasonTeam();
        $nowTime = tt_time();
        list($startTime, $endTime) = $this->getVoteTime($period);
        if ($nowTime < $startTime || $nowTime >= $endTime) {
            E(Constant_Status::PARAM_ERROR);
        }
        $playerCardsList = $this->redis->getSquadList($seasonTeamInfo['season_id'], $seasonTeamInfo['division'], $cards);
        $sameCardList = [];
        foreach ($cards as $idx => $cardId) {
            if (empty($playerCardsList[$cardId])) {
                E(Constant_Status::PARAM_ERROR);
            }

            $playerCardsInfo = json_decode($playerCardsList[$cardId], true);
            $index = ++$idx;
            if ($index <= 3) {
                if ($playerCardsInfo['star_position'] != 10) {
                    E(Constant_Status::PARAM_ERROR);
                }
            } else {
                if ($index <= 5) {
                    if ($playerCardsInfo['star_position'] != 20) {
                        E(Constant_Status::PARAM_ERROR);
                    }
                }
            }
            $staticCardInfo = Static_Data::getCardInfo($playerCardsInfo['card_id']);
            if (isset($sameCardList[$staticCardInfo['template_member_id']])) {
                E(Constant_Status::LINEUP_CARD_SAME_TEMPLATE_MEMBER_ID);
            }
            $sameCardList[$staticCardInfo['template_member_id']] = $staticCardInfo['template_member_id'];
        }

        $staticOffenseInfo = Static_Data::getTacticsInfo($offenseId);
        if ($staticOffenseInfo['type'] != 1) {
            E(Constant_Status::PARAM_ERROR);
        }

        $staticDefenseInfo = Static_Data::getTacticsInfo($defenseId);
        if ($staticDefenseInfo['type'] != 2) {
            E(Constant_Status::PARAM_ERROR);
        }

        $this->redis->setPlayerLineup($this->uid, $seasonTeamInfo['season_id'], [
            'cards' => json_encode($cards),
            'offense_tactic' => $offenseId,
            'defense_tactic' => $defenseId,
        ], Model_User_Season::EXPIRE_TIME);

        return [];
    }

    /**
     * 购买投票数量
     * @param $times
     * @return array
     * @throws Exception
     */
    public function buyVoteTimes($times)
    {
        $this->addLock();

        list(, $seasonTeamInfo, $period) = $this->getSeasonTeam();
        if (empty($this->params['vote']['buy_costs'])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $player = Redis('Player')->getPlayerById($this->uid, ['id', 'vip']);
        $voteBuyLimit = M('User_VipPrivilege')->vvip(Model_User_VipPrivilege::VIP_TYPE_SEASON_ALLSTAR_VOTE_BUY_NUM, $player['vip']);

        $date = date('Ymd');
        $dateInfo = $this->redis->getDate($this->uid, $date, ['buy_times']);
        $buyTimes = (int)$dateInfo['buy_times'];
        if ($buyTimes >= $voteBuyLimit || $buyTimes + $times > $voteBuyLimit) {
            E(Constant_Status::PARAM_ERROR);
        }

        $maxCost = end($this->params['vote']['buy_costs']);
        $cost = 0;
        for ($i = 0; $i < $times; $i++) {
            if (isset($this->params['vote']['buy_costs'][$buyTimes + $i])) {
                $cost += $this->params['vote']['buy_costs'][$buyTimes + $i];
            } else {
                $cost += (($maxCost) * ($times - $i));
                break;
            }
        }

        $exchange = [];
        tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $cost]], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        $this->redis->setDate($this->uid, $date, ['buy_times' => $buyTimes + $times], 86400 * 2);

        $seasonInfo = Redis('Season')->getSeasonInfo($seasonTeamInfo['season_id'], ['level', 'allstar_stage']);

        //更新赛季红点
        M('User_Flag')->triggerFlag($this->uid, 'season', [
            'period' => $period,
            'season_info' => $seasonInfo
        ]);

        return [
            'buy_times' => $buyTimes + $times,
            'exchange' => $exchangeResult,
        ];
    }

    /**
     * 赛季全明星投票
     * @param $num
     * @return int[]
     * @throws Exception
     */
    public function vote($num)
    {
        $this->addLock();
        list(, $seasonTeamInfo, $period) = $this->getSeasonTeam();
        $nowTime = tt_time();
        list($startTime, $endTime) = $this->getVoteTime($period);
        if ($nowTime < $startTime || $nowTime >= $endTime) {
            E(Constant_Status::PARAM_ERROR);
        }
        $lineupInfo = $this->redis->getPlayerLineup($this->uid, $seasonTeamInfo['season_id'], ['cards', 'num']);
        if (!$lineupInfo['cards']) {
            E(Constant_Status::PARAM_ERROR);
        }

        $date = date('Ymd');
        $dateInfo = $this->redis->getDate($this->uid, $date, ['buy_times', 'use_times']);
        $useTimes = (int)$dateInfo['use_times'];
        $maxTimes = (int)$dateInfo['buy_times'] + $this->params['vote']['free_times'] - $useTimes;
        if ($num > $maxTimes) {
            E(Constant_Status::PARAM_ERROR);
        }
        $this->redis->setDate($this->uid, $date, ['use_times' => $useTimes + $num], 86400 * 2);
        $this->redis->addVote($seasonTeamInfo['season_id'], $seasonTeamInfo['division'], $this->uid, $num, Model_User_Season::EXPIRE_TIME);

        $totalNum = (int)$lineupInfo['num'] + $num;
        $this->redis->setPlayerLineup($this->uid, $seasonTeamInfo['season_id'], [
            'num' => $totalNum,
            'update_time' => $nowTime,
        ], Model_User_Season::EXPIRE_TIME);

        $seasonInfo = Redis('Season')->getSeasonInfo($seasonTeamInfo['season_id'], ['level', 'allstar_stage', 'type', 'type_id', 'sub_type_id']);

        Redis('Season')->hIncrBySeasonReward($seasonInfo['type'], (int)$seasonInfo['type_id'], (int)$seasonInfo['sub_type_id'], $period, $this->uid, Constant_Param::SEASON_REWARD_TYPE_ALLSTAR_VOTE, ['num' => $num], Model_User_Season::EXPIRE_TIME);

        //更新赛季红点
        M('User_Flag')->triggerFlag($this->uid, 'season', [
            'period' => $period,
            'season_info' => $seasonInfo
        ]);

        return [
            'num' => $totalNum,
        ];
    }

    private function getVoteTime($period)
    {
        $maxPeriod = max($period, $this->period);
        $periodUnixTime = strtotime($maxPeriod);
        $startTime = $periodUnixTime + $this->params['auction']['deadline'] * 86400;
        $endTime = $periodUnixTime + ($this->params['fight']['day'] - 1) * 86400 + ($this->params['fight']['hour'] - 1) * 3600;
        return [$startTime, $endTime];
    }

    /**
     * 阵容大名单
     * @return array[]
     * @throws Exception
     */
    public function getSquadRankList($week)
    {
        $list = [];
        list($seasonTeamId, $seasonTeamInfo) = $this->getSeasonTeam($week);
        $rankList = $this->redis->getSquadRankList($seasonTeamInfo['season_id'], $seasonTeamInfo['division']);
        $pCids = array_keys($rankList);
        if ($pCids) {
            $list = $this->showCardsList($seasonTeamInfo['season_id'], $seasonTeamInfo['division'], $pCids);
        }

        return [
            'list' => $list,
        ];
    }

    /**
     * @param $division
     * @param $week
     * @return array
     * @throws Exception
     */
    public function lineup($division, $week)
    {
        list($seasonTeamId, $seasonTeamInfo) = $this->getSeasonTeam($week);
        $seasonLineup = $this->redis->getLineup($seasonTeamInfo['season_id'], ['time', 'lineup_'.$division]);
        if (!$seasonLineup['time']) {
            E(Constant_Status::SEASON_ALLSTAR_LINEUP_NOT_EXISTS);
        }
        $seasonLevelInfo = Static_Data::getSeasonLevelInfo($seasonTeamInfo['level']);
        $lineup = json_decode($seasonLineup['lineup_'.$division], true);

        list(, , $fightLineup) =  $this->getLineup($seasonTeamInfo['season_id'], $division, $lineup, $seasonLevelInfo['allstar_tactic']);
        return [
            'lineup' => $fightLineup,
        ];
    }

    /**
     * 公布选票排行榜
     * @param $division
     * @param $position
     * @param $week
     * @return array[]
     * @throws Exception
     */
    public function getSquadVoteRankList($division, $position, $week)
    {
        list($seasonTeamId, $seasonTeamInfo) = $this->getSeasonTeam($week);
        $seasonLineup = $this->redis->getLineup($seasonTeamInfo['season_id'], ['time', 'squad_'.$division]);
        if (!$seasonLineup['time']) {
            E(Constant_Status::SEASON_ALLSTAR_LINEUP_NOT_EXISTS);
        }
        $squadList = json_decode($seasonLineup['squad_'.$division], true);
        if (!isset($squadList[$position])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $voteList = [];
        foreach ($squadList[$position] as $voteInfo) {
            $voteList[$voteInfo['pcid']] = $voteInfo;
        }

        $list = $this->showCardsList($seasonTeamInfo['season_id'], $division, array_keys($voteList));
        foreach ($list as &$item) {
            $item += $voteList[$item['id']];
        }

        return [
            'list' => $list,
        ];
    }

    /**
     * @param $seasonId
     * @param $division
     * @param $lineup
     * @param $tacticLevel
     * @return mixed
     */
    private function getLineup($seasonId, $division, $lineup, $tacticLevel, $buffIds = [])
    {
        $pCIds = array_keys($lineup['cards']);
        $attrs = [];
        $playerCardsList = $this->redis->getSquadList($seasonId, $division, $pCIds);
        $playerInfoList = [];
        foreach ($pCIds as $pCid) {
            $tmpPlayerCardInfo = json_decode($playerCardsList[$pCid], true);

            $playerCardsInfo = [];
            //已失效的卡牌,使用快照
            M('User_Cards')->getPlayerCardsInfo($pCid, $playerCardsInfo);
            if (empty($playerCardsInfo['state'])) {
                $playerCardsInfo = $tmpPlayerCardInfo;
            }
            if (!isset($playerInfoList[$tmpPlayerCardInfo['player_id']])) {
                $playerInfoList[$tmpPlayerCardInfo['player_id']] = M('User_Fight')->showPlayerInfo($tmpPlayerCardInfo['player_id'], Model_User_Lineup::LINEUP_TYPE_SEASON);
            }
            $playerCardsInfo['yoke_level_id'] = 0;
            $playerCardsInfo['player_info'] = $playerInfoList[$tmpPlayerCardInfo['player_id']];
            unset($playerCardsInfo['player_id']);
            $attrs[] = $playerCardsInfo;
        }

        return M('User_Lineup')->getCustomLineupByAttrList($attrs, [
            'team_id' => $this->params['teams'][$division],
            'floor_id' => $this->params['floor_id'],
            'offense_tactic' => $lineup['offense'],
            'offense_tactic_level' => $tacticLevel,
            'defense_tactic' => $lineup['defense'],
            'defense_tactic_level' => $tacticLevel,
        ], $buffIds);
    }

    /**
     * @param $seasonId
     * @param $division
     * @param $pCids
     * @return array
     */
    private function showCardsList($seasonId, $division, $pCids)
    {
        $fields = ['games', 'score', 'rebounds', 'assists'];
        $seasonTeamPCidList = $playerIdList = $seasonTeamIdList = [];
        $playerCardsList = $this->redis->getSquadList($seasonId, $division, $pCids);
        foreach ($pCids as $pCid) {
            $tmpPlayerCardsInfo = json_decode($playerCardsList[$pCid], true);
            $seasonTeamPCidList[$tmpPlayerCardsInfo['season_team_id']][] = $pCid;
            $seasonTeamIdList[$tmpPlayerCardsInfo['season_team_id']] = $tmpPlayerCardsInfo['season_team_id'];

            $playerCardsInfo = [];
            //过滤不存在的卡牌
            M('User_Cards')->getPlayerCardsInfo($pCid, $playerCardsInfo);
            if (empty($playerCardsInfo['state'])) {
                $playerCardsInfo = $tmpPlayerCardsInfo;
            }

            $playerIdList[$playerCardsInfo['player_id']] = $playerCardsInfo['player_id'];
            $playerCardsInfo['star_position'] = $tmpPlayerCardsInfo['star_position'];
            $playerCardsInfo['season_team_id'] = $tmpPlayerCardsInfo['season_team_id'];
            $playerCardsList[$pCid] = $playerCardsInfo;
        }

        $playerIds = array_keys($playerIdList);
        $showPlayers = M('User_Season')->showPlayerInfoList($playerIds);
        $showPlayerList = [];
        foreach ($showPlayers as $k => $showPlayer) {
            $showPlayerList[$playerIds[$k]] = $showPlayer;
        }

        $seasonTeamIds = array_keys($seasonTeamIdList);
        $seasonTeams = Redis('Season')->getSeasonTeamInfoList($seasonTeamIds, ['rank']);
        $seasonTeamList = [];
        foreach ($seasonTeams as $k => $seasonTeam) {
            $seasonTeamList[$seasonTeamIds[$k]] = $seasonTeam;
        }

        foreach ($seasonTeamPCidList as $stid => $pids) {
            $dataInfos = Redis('Season')->getSeasonDataInfoList($seasonId, $stid, 0, $pids, $fields);
            $scoreList = Redis('Season')->getSeasonTeamFantasyScoreList($seasonId, $stid, 0);
            foreach ($dataInfos as $k => $dataInfo) {
                $dataInfo['fantasy_score'] = !empty($scoreList[$pids[$k]]) ? (int)($scoreList[$pids[$k]] * 10) / 10 : 0;
                $playerCardsList[$pids[$k]]['fantasy'] = $dataInfo;
                $playerCardsList[$pids[$k]]['player_info'] = $showPlayerList[$playerCardsList[$pids[$k]]['player_id']];
                $playerCardsList[$pids[$k]]['rank'] = $seasonTeamList[$playerCardsList[$pids[$k]]['season_team_id']]['rank'];
                unset($playerCardsList[$pids[$k]]['player_id']);
            }
        }

        return array_values($playerCardsList);
    }

    /**
     * 统一获取参与赛季
     * @return array
     * @throws Exception
     */
    private function getSeasonTeam($week = 0)
    {
        if ($week) {
            $period = tt_monday_date_format($week);
            $seasonTeamId = Redis('Season')->getPlayerSeasonTeam($this->uid, Model_User_Season::COMMON_TYPE, $period);
        } else {
            list($seasonTeamId, $period) = M('User_Season')->getCurrentPeriod();
        }

        if (!$seasonTeamId) {
            E(Constant_Status::SEASON_NOT_JOIN);
        }

        $seasonTeamInfo = Redis('Season')->getSeasonTeamInfo($seasonTeamId, ['season_id', 'division', 'level']);
        if (!$seasonTeamInfo['season_id']) {
            E(Constant_Status::DATA_EXCEPTION);
        }
        return [$seasonTeamId, $seasonTeamInfo, $period];
    }

    /**
     * 竞拍成功
     * @param $seasonId
     * @param $cost
     * @param $nowTime
     * @throws Exception
     */
    private function auctionSuccess($seasonId, $cost, $nowTime)
    {
        if(!empty($this->params['auction']['message']['success'])){
            $successMessage = Static_Data::getMessageById($this->params['auction']['message']['success']);
            M('User_Message')->createPlayerMessage($successMessage, [$cost]);
        }
        Redis('Season')->setSeasonInfo($seasonId, ['name_time' => $nowTime]);
    }

    /**
     * 全明星比赛
     * @param $seasonId
     * @param $seasonLevel
     * @param $fightStage
     * @param $matchId
     * @return mixed
     */
    public function fight($seasonId, $seasonLevel, $fightStage, $matchId)
    {
        $seasonLineup = $this->redis->getLineup($seasonId, ['time', 'lineup_1', 'lineup_2']);
        $seasonLevelInfo = Static_Data::getSeasonLevelInfo($seasonLevel);

        $tmpLineups = $lineupInfos = [];
        foreach ([1, 2] as $division) {
            $lineup = json_decode($seasonLineup['lineup_'.$division], true);
            $lineupInfo = [
                'offense_tactic' => $lineup['offense'],
                'offense_tactic_level' => $seasonLevelInfo['allstar_tactic'],
                'defense_tactic' => $lineup['defense'],
                'defense_tactic_level' => $seasonLevelInfo['allstar_tactic'],
            ];
            M('User_Lineup')->getFightLineupTactic($lineupInfo);
            $tmpLineups[] = $lineup;
            $lineupInfos[] = $lineupInfo;
        }

        //debuff加给对手
        foreach ($lineupInfos as $idx => $lineupInfo) {
            $otherIdx = 1 - $idx;
            if ($lineupInfo['debuff_ids']) {
                //$lineupInfos[$otherIdx]['buff_ids'] = array_merge($lineupInfos[$otherIdx]['buff_ids'], $lineupInfo['debuff_ids']);
                foreach ($lineupInfo['debuff_ids'] as $buffId) {
                    $lineupInfos[$otherIdx]['buff_ids'][] = array('id' => $buffId, 'multiple' => 1);
                }
            }
        }

        foreach ($lineupInfos as $idx => $lineup) {
            unset($lineupInfos[$idx]['debuff_ids']);
        }

        $lineups = $showInfos = [];
        foreach ([1, 2] as $idx => $division) {
            $showInfos[] = $this->getLineup($seasonId, $division, $tmpLineups[$idx], $seasonLevelInfo['allstar_tactic'], $lineupInfos[$idx]['buff_ids']);
            $lineups[] = [0, $division];
        }

        Redis('Season')->setSeasonInfo($seasonId, ['allstar_stage' => self::STAGE_MATCH]);
        return M('User_Fight')->fight(Model_User_Fight::FIGHT_TYPE_SEASON, $fightStage, $lineups[0], $lineups[1], $showInfos[0], $showInfos[1], true, $matchId);
    }

    /**
     * 双方阵容
     * @return bool
     */
    public function cronFightLineup()
    {
        $perFightTime = $this->periodUnixTime + ($this->params['fight']['day'] - 1) * 86400 + ($this->params['fight']['hour'] - 1) * 3600;
        $nowTime = tt_time();
        if ($nowTime <= $perFightTime) {
            return false;
        }

        $lockKey = tt_create_rkey(['LOCK', 'SEASON_ALLSTAR_LINEUP', $this->period]);
        if (!$this->addLock($lockKey, 86400 * 7, false)) {
            return false;
        }

        $fightStartTime = $this->periodUnixTime + ($this->params['fight']['day'] - 1) * 86400 + $this->params['fight']['hour'] * 3600;
        $seasonIds = Redis('Season')->getSeasonList($this->period);
        $periodSeasonInfos = Redis('Season')->getSeasonInfoList($seasonIds, ['period', 'allstar_stage', 'name_player_id', 'name_time', 'type', 'type_id', 'sub_type_id']);
        $matchSeasonIds = $seasonInfoList = $giantMomentList = [];
        foreach ($periodSeasonInfos as $k => $periodSeasonInfo) {
            if ($periodSeasonInfo['allstar_stage'] != self::STAGE_VOTE) {
                continue;
            }

            $updateInfo = [
                'time' => $nowTime,
            ];
            foreach ([1, 2] as $division) {
                list($lineup, $offenseId, $defenseId, $rankList, $playerCardsNumList, $tacticNumList, $giantMoment) = $this->previewLineup($seasonIds[$k], $division);
                $updateInfo['lineup_'.$division] = json_encode([
                    'cards' => $lineup,
                    'offense' => $offenseId,
                    'defense' => $defenseId,
                ]);
                $updateInfo['squad_'.$division] = json_encode($rankList);
                $updateInfo['tactic_'.$division] = json_encode($tacticNumList);
                foreach ($playerCardsNumList as $playerId => $pCIdList) {
                    Redis('Season')->hIncrBySeasonReward($periodSeasonInfo['type'],$periodSeasonInfo['type_id'],$periodSeasonInfo['sub_type_id'],$periodSeasonInfo['period'], $playerId, Constant_Param::SEASON_REWARD_TYPE_ALLSTAR_LINEUP, ['num' => count($pCIdList)], Model_User_Season::EXPIRE_TIME);
                    //X名球员进入全明星
                    M('User_Footprint')->triggerAddFootprint($playerId, Model_User_Footprint::SUBTYPE_SEASON_ALLSTAR_MEMBER, 0, 0, ['num' => count($pCIdList)]);
                }
                $giantMomentList[$seasonIds[$k]][$division] = $giantMoment;
            }

            $this->redis->setLineup($seasonIds[$k], $updateInfo, Model_User_Season::EXPIRE_TIME);
            $matchSeasonIds[] = $seasonIds[$k];
            $seasonInfoList[$seasonIds[$k]] = $periodSeasonInfo;
            Redis()->commitMulti();
        }

        $newMatchId = Redis('Match')->getNewMatchId(count($matchSeasonIds));
        $matchId = $newMatchId - count($matchSeasonIds);
        foreach ($matchSeasonIds as $seasonId) {
            $matchId++;

            $namePlayerId = 0;
            if ($seasonInfoList[$seasonId]['name_player_id'] && $seasonInfoList[$seasonId]['name_time']) {
                $namePlayerId = $seasonInfoList[$seasonId]['name_player_id'];
            }
            Redis('Match')->setMatchInfo($matchId, [
                'season_id' => $seasonId,
                'host_id' => $this->params['teams'][1],
                'guest_id' => $this->params['teams'][2],
                'name_player_id' => $namePlayerId,  //冠名玩家id
                'host_ability' => 0,    //战力可能随时更新
                'guest_ability' => 0,
                'status' => Model_User_Season::MATCH_STATUS_1,
                'type' => Model_User_Fight::FIGHT_TYPE_SEASON,
                'subtype' => Model_User_Season::SUB_STAGE_TYPE_4,
                'start_time' => $fightStartTime,
                'host_player' => json_encode($giantMomentList[$seasonId][1]),
                'guest_player' => json_encode($giantMomentList[$seasonId][2]),
                'report_id' => 0,
            ], Model_User_Season::EXPIRE_TIME);
            Redis('Season')->setMatchStatusList($seasonId, Model_User_Season::MATCH_STATUS_1, [$matchId => $fightStartTime], Model_User_Season::EXPIRE_TIME);
            Redis('Season')->setSeasonInfo($seasonId, ['allstar_stage' => self::STAGE_MATCH_WAIT, 'allstar_match_id' => $matchId]);
            Redis()->commitMulti();
        }

        return true;
    }

    /**
     * 阵容预览
     * @param $seasonId
     * @param $division
     * @return array
     */
    private function previewLineup($seasonId, $division)
    {
        $rankList = $rankPlayerCardsList = $pCIdList = [];
        $playerCardsRankList = $this->redis->getSquadRankList($seasonId, $division);
        $pCIds = array_keys($playerCardsRankList);

        $playerIds = $this->redis->getVotePlayerList($seasonId, $division);
        $playerLineups = $this->redis->getPlayerLineups($seasonId, $playerIds, ['cards', 'num', 'offense_tactic', 'defense_tactic']);

        $offenseList = $defenseList = [];
        $cardList = [];
        foreach ($playerLineups as $playerLineup) {
            $playerLineupCards = json_decode($playerLineup['cards'], true);
            foreach ($playerLineupCards as $cardId) {
                if (!isset($cardList[$cardId])) {
                    $cardList[$cardId] = 0;
                }
                $cardList[$cardId] += $playerLineup['num'];
            }

            if (!isset($offenseList[$playerLineup['offense_tactic']])) {
                $offenseList[$playerLineup['offense_tactic']] = 0;
            }

            if (!isset($defenseList[$playerLineup['defense_tactic']])) {
                $defenseList[$playerLineup['defense_tactic']] = 0;
            }
            $offenseList[$playerLineup['offense_tactic']] += $playerLineup['num'];
            $defenseList[$playerLineup['defense_tactic']] += $playerLineup['num'];
        }

        $offenseId = 1;
        $defenseId = 101;
        if ($offenseList) {
            arsort($offenseList);
            $offenseId = current(array_keys($offenseList));
        }

        if ($defenseList) {
            arsort($defenseList);
            $defenseId = current(array_keys($defenseList));
        }

        $playerCardsList = $this->redis->getSquadList($seasonId, $division, $pCIds);
        foreach ($playerCardsRankList as $pCid => $score) {
            $tmpPlayerCardInfo = json_decode($playerCardsList[$pCid], true);

            $playerCardsInfo = [];
            //过滤不存在的卡牌
            M('User_Cards')->getPlayerCardsInfo($pCid, $playerCardsInfo);
            if (empty($playerCardsInfo['state'])) {
                $playerCardsInfo = $tmpPlayerCardInfo;
            }

            $pCIdList[$pCid] = $pCid;
            $rankList[] = [
                'pcid' => $pCid,
                'score' => $score + ($cardList[$pCid] ?? 0),
                'ability' => $playerCardsInfo['ability'],
            ];

            $tmpPlayerCardInfo['ticket_media'] = (int)$score;
            $tmpPlayerCardInfo['ticket_vote'] = $cardList[$pCid] ?? 0;
            $tmpPlayerCardInfo['order'] = 0; //首发2 替补1 淘汰0
            $rankPlayerCardsList[$pCid] = $tmpPlayerCardInfo;
        }

        array_multisort(
            array_column($rankList, 'score'), SORT_DESC,
            array_column($rankList, 'ability'), SORT_DESC,
            $rankList);

        $positionNums = [
            10 => [3, 0],
            20 => [2, 0],
        ];
        $positions1 = $positions2 = $playerCardsNumList = $sameCardList = $staticCardList = [];

        foreach ($rankList as $k2 => $rankInfo) {
            $cardId = $rankPlayerCardsList[$rankInfo['pcid']]['card_id'];
            if (!isset($staticCardList[$cardId])) {
                $staticCardList[$cardId] = Static_Data::getCardInfo($cardId);
            }
            $templateMemberId = $staticCardList[$cardId]['template_member_id'];
            if (isset($sameCardList[$templateMemberId])) {
                continue;
            }

            $rankInfo['ability'] = (int)$rankInfo['ability'];
            $starPosition = $rankPlayerCardsList[$rankInfo['pcid']]['star_position'];
            if ($positionNums[$starPosition][0] > $positionNums[$starPosition][1]) {
                $positionNums[$starPosition][1]++;
                $sameCardList[$templateMemberId] = $templateMemberId;
                if ($starPosition == 10) {
                    $positions1[$rankInfo['pcid']] = [$rankInfo['score'], $rankInfo['ability']];
                } else {
                    $positions2[$rankInfo['pcid']] = [$rankInfo['score'], $rankInfo['ability']];
                }
                unset($rankList[$k2]);
                $rankPlayerCardsList[$rankInfo['pcid']]['order'] = 2;
                $playerCardsNumList[$rankPlayerCardsList[$rankInfo['pcid']]['player_id']][$rankInfo['pcid']] = $rankInfo['pcid'];
            }
            if (count($positions1) + count($positions2) >= 5) {
                break;
            }
        }

        $lineup = $positions1 + $positions2;

        //算巨星时刻能力
        $maxGiantMomentNum = $maxGiantMomentCardId = $maxGiantMomentCardSkinId = $maxGiantMomentCardSkinTime = 0;
        foreach ($lineup as $pCid => $info) {
            $playerCardsInfo = $rankPlayerCardsList[$pCid];
            $staticCardInfo = Static_Data::getCardInfo($playerCardsInfo['card_id']);
            //最高巨星时刻
            if ($staticCardInfo['giant_moment'] >= $maxGiantMomentNum) {
                $maxGiantMomentNum = $staticCardInfo['giant_moment'];
                $maxGiantMomentCardId = $playerCardsInfo['card_id'];
                $maxGiantMomentCardSkinId = !empty($playerCardsInfo['skin_id']) ? (int)$playerCardsInfo['skin_id'] : 0;
                $maxGiantMomentCardSkinTime = !empty($playerCardsInfo['skin_time']) ? (int)$playerCardsInfo['skin_time'] : 0;
            }
        }
        $giantMoment = [
            'giant_moment_card_id' => $maxGiantMomentCardId,
            'giant_moment_card_skin_id' => $maxGiantMomentCardSkinId,
            'giant_moment_card_skin_time' => $maxGiantMomentCardSkinTime
        ];

        foreach ($rankList as $k => $rankInfo) {
            $cardId = $rankPlayerCardsList[$rankInfo['pcid']]['card_id'];
            if (!isset($staticCardList[$cardId])) {
                $staticCardList[$cardId] = Static_Data::getCardInfo($cardId);
            }
            $templateMemberId = $staticCardList[$cardId]['template_member_id'];
            if (isset($sameCardList[$templateMemberId])) {
                continue;
            }

            $sameCardList[$templateMemberId] = $templateMemberId;
            $lineup[$rankInfo['pcid']] = [$rankInfo['score'], (int)$rankInfo['ability']];
            unset($rankList[$k]);
            $rankPlayerCardsList[$rankInfo['pcid']]['order'] = 1;
            $playerCardsNumList[$rankPlayerCardsList[$rankInfo['pcid']]['player_id']][$rankInfo['pcid']] = $rankInfo['pcid'];
            if (count($lineup) >= 10) {
                break;
            }
        }

        $positionRankList = [];
        foreach ($lineup as $pCId => $info) {
            $positionRankList[$rankPlayerCardsList[$pCId]['star_position']][$pCId] = [
                'pcid' => $pCId,
                'media' => $rankPlayerCardsList[$pCId]['ticket_media'],
                'vote' => $rankPlayerCardsList[$pCId]['ticket_vote'],
                'order' => $rankPlayerCardsList[$pCId]['order'],
            ];
        }

        foreach ($rankList as $rankInfo) {
            $pCId = $rankInfo['pcid'];
            $positionRankList[$rankPlayerCardsList[$pCId]['star_position']][$pCId] = [
                'pcid' => $pCId,
                'media' => $rankPlayerCardsList[$pCId]['ticket_media'],
                'vote' => $rankPlayerCardsList[$pCId]['ticket_vote'],
                'order' => $rankPlayerCardsList[$pCId]['order'],
            ];
        }

        foreach ($positionRankList as $pos => $cardsRankList) {
            $positionRankList[$pos] = array_values($cardsRankList);
        }

        return [$lineup, $offenseId, $defenseId, $positionRankList, $playerCardsNumList, $offenseList + $defenseList, $giantMoment];
    }

    /**
     * 生成阵容大名单(计划任务)
     * @return bool
     */
    public function cronCreateMemberPool()
    {
        if (date('N') != $this->params['auction']['deadline'] + 1) {
            return false;
        }

        $lockKey = tt_create_rkey(['LOCK', 'SEASON_ALLSTAR_MEMBER_POOL', $this->period]);
        if (!$this->addLock($lockKey, 86400 * 7, false)) {
            return false;
        }

        $seasonIds = Redis('Season')->getSeasonList($this->period);
        foreach ($seasonIds as $seasonId) {
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_BOSS, $seasonId, 'seasonAllStarMemberPool', [
                'season_id' => $seasonId,
            ]);
            Redis()->commitMulti();
        }

        return true;
    }

    /**
     * 生成阵容大名单(队列)
     * @param $seasonId
     * @return bool
     * @throws Exception
     */
    public function queueCreateMemberPool($seasonId)
    {
        $periodSeasonInfo = Redis('Season')->getSeasonInfo($seasonId, ['period', 'name_player_id', 'name_time', 'allstar_stage','type', 'type_id', 'sub_type_id']);
        if ((int)$periodSeasonInfo['allstar_stage'] != self::STAGE_AUCTION) {
            return false;
        }

        $nowTime = tt_time();

        //生成阵容大名单
        $seasonTeamIdList2 = Redis('Season')->getSeasonTeamList($seasonId);
        $seasonTeamIds = array_values($seasonTeamIdList2);
        $seasonTeamInfos = Redis('Season')->getSeasonTeamInfoList($seasonTeamIds, ['division', 'rank']);
        $divisionRankList = $staticCardList = $playerCardsList = $playerCardsNumList = [];
        foreach ($seasonTeamIds as $k => $seasonTeamId) {
            $sumScoreList = Redis('Season')->getSeasonTeamFantasyScoreList($seasonId, $seasonTeamId, 0);
            foreach ($sumScoreList as $pCid => $score) {
                $playerCardsInfo = [];
                //过滤不存在的卡牌
                M('User_Cards')->getPlayerCardsInfo($pCid, $playerCardsInfo);
                if (empty($playerCardsInfo['state'])) {
                    continue;
                }

                if (!isset($staticCardList[$playerCardsInfo['card_id']])) {
                    $staticCardList[$playerCardsInfo['card_id']] = Static_Data::getCardInfo($playerCardsInfo['card_id']);
                }

                $divisionRankList[$seasonTeamInfos[$k]['division']][] = [
                    'score' => $score,
                    'rank' => $seasonTeamInfos[$k]['division'],
                    'ability' => $playerCardsInfo['ability'],
                    'pcid' => $pCid,
                    'card_id' => $playerCardsInfo['card_id'],
                    'season_id' => $seasonTeamId,
                    'player_id' => $playerCardsInfo['player_id'],
                ];
                $playerCardsInfo['season_team_id'] = $seasonTeamId;
                $playerCardsList[$pCid] = $playerCardsInfo;
            }
        }

        $playerCardsPoolList = $playerCardsRankList = [];

        //10=前场 20=后场
        $success = true;
        if (!$playerCardsList) {
            $success = false;
        }
        $need = 30;
        //比赛范特西排名、战力排名、赛季排名
        //同球队最多3个球员,同名球员最多出现3次
        //至少3个前场,2个后场
        foreach ($divisionRankList as $division => &$list) {
            array_multisort(
                array_column($list, 'score'), SORT_DESC,
                array_column($list, 'ability'), SORT_DESC,
                array_column($list, 'rank'), SORT_ASC,
                $list);

            $seasonTeamMemberList = $memberList = [];
            $positionNumList = [
                10 => 0,
                20 => 0,
            ];
            $count = 0;
            foreach ($list as $info) {
                if (!isset($seasonTeamMemberList[$info['season_id']])) {
                    $seasonTeamMemberList[$info['season_id']] = 0;
                }
                if ($seasonTeamMemberList[$info['season_id']] >= 3) {
                    continue;
                }

                if (!isset($memberList[$staticCardList[$info['card_id']]['template_member_id']])) {
                    $memberList[$staticCardList[$info['card_id']]['template_member_id']] = 0;
                }
                if ($memberList[$staticCardList[$info['card_id']]['template_member_id']] >= 3) {
                    continue;
                }

                $seasonTeamMemberList[$info['season_id']]++;
                $memberList[$staticCardList[$info['card_id']]['template_member_id']]++;
                if ($staticCardList[$info['card_id']]['position'] > 2) {
                    $position = 10;
                } else {
                    $position = 20;
                }

                $positionNumList[$position]++;
                $count++;
                $playerCardsNumList[$info['player_id']][$info['pcid']] = $info['pcid'];

                $playerCardsList[$info['pcid']]['star_position'] = $position;
                $playerCardsPoolList[$division][$info['pcid']] = json_encode($playerCardsList[$info['pcid']]);
                $playerCardsRankList[$division][$info['pcid']] = '0.'.str_pad(($need + 1 - $count).'1', 3, '0', STR_PAD_LEFT);
                if ($count >= $need) {
                    break;
                }
            }

            if (!($count >= $need && $positionNumList[10] >= 3 && $positionNumList[20] >= 2)) {
                $success = false;
                break;
            }
        }

        if (!$success) {
            //退款
            if ($periodSeasonInfo['name_player_id']) {
                $lastPlayerId = $this->redis->getAuctionLastPlayer($seasonId);
                $lastAuction = $this->redis->getAuction($seasonId, $lastPlayerId, ['price']);
                $this->setPlayerId($lastPlayerId);

                $exchange = [];
                tt_reward_to_exchange([[Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $lastAuction['price']]], $exchange);
                M('User_Player')->exchange($exchange, 1);
                if(!empty($this->params['auction']['message']['refund'])){
                    $successMessage = Static_Data::getMessageById($this->params['auction']['message']['refund']);
                    M('User_Message')->createPlayerMessage($successMessage, [$lastAuction['price']]);
                }
            }
            Redis('Season')->setSeasonInfo($seasonId, ['allstar_stage' => self::STAGE_FAIL]);
        } else {
            foreach ($playerCardsPoolList as $division => $divisionPlayerCardsList) {
                $this->redis->addSquadRankList($seasonId, $division, $playerCardsRankList[$division], Model_User_Season::EXPIRE_TIME);
                $this->redis->setSquadList($seasonId, $division, $divisionPlayerCardsList, Model_User_Season::EXPIRE_TIME);
            }

            foreach ($playerCardsNumList as $playerId => $pCIdList) {
                Redis('Season')->hIncrBySeasonReward($periodSeasonInfo['type'], $periodSeasonInfo['type_id'], $periodSeasonInfo['sub_type_id'], $periodSeasonInfo['period'], $playerId, Constant_Param::SEASON_REWARD_TYPE_ALLSTAR_SQUAD, ['num' => count($pCIdList)], Model_User_Season::EXPIRE_TIME);
                M('User_Achievement')->triggerAddAchievement($playerId, Model_User_Achievement::SUBTYPE_SEASON_ALLSTAR_SQUAD, 0, 0, ['num' => count($pCIdList)]);
            }

            if ($periodSeasonInfo['name_player_id']) {
                //确定冠名权
                $lastPlayerId = $this->redis->getAuctionLastPlayer($seasonId);
                $lastAuction = $this->redis->getAuction($seasonId, $lastPlayerId, ['price']);

                if (!$periodSeasonInfo['name_time']) {
                    $this->setPlayerId($lastPlayerId);
                    $this->auctionSuccess($seasonId, $lastAuction['price'], $nowTime);
                }

                Redis('Season')->hIncrBySeasonReward($periodSeasonInfo['type'], $periodSeasonInfo['type_id'], $periodSeasonInfo['sub_type_id'],$periodSeasonInfo['period'], $lastPlayerId, Constant_Param::SEASON_REWARD_TYPE_ALLSTAR_NAME, ['num' => 1], Model_User_Season::EXPIRE_TIME);

                //钻石消耗活动
                M('Common_Tracer')->resourceActivity(1, Constant_Param::RESOURCE_TYPE_DIAMOND, $lastPlayerId, $lastAuction['price'], $nowTime);

                M('User_Achievement')->triggerAddAchievement($lastPlayerId, Model_User_Achievement::SUBTYPE_SEASON_ALLSTAR_NAME);
            }
            Redis('Season')->setSeasonInfo($seasonId, ['allstar_stage' => self::STAGE_VOTE]);
        }
        Redis()->commitMulti();

        return true;
    }

    /**
     * 红点
     * @return int
     */
    public function getFlag($seasonId, $seasonInfo)
    {
        if (!isset($seasonInfo['allstar_stage'])) {
            $seasonInfo += Redis('Season')->getSeasonInfo($seasonId, ['allstar_stage']);
        }

        //全明星投票红点
        if ($seasonInfo['allstar_stage'] && $seasonInfo['allstar_stage'] == Model_User_SeasonAllStar::STAGE_VOTE) {
            $date = date('Ymd');
            $dateInfo = $this->redis->getDate($this->uid, $date, ['buy_times', 'use_times']);
            if ((int)$dateInfo['buy_times'] + $this->params['vote']['free_times'] > (int)$dateInfo['use_times']) {
                return 1;
            }
        }

        return 0;
    }
}