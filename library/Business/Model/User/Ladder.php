<?php

/**
 * 天梯赛业务层
 * 
 * @desc 处理天梯赛核心业务逻辑
 */
class Model_User_Ladder extends Model_User_Base
{
    
    // ========== 常量定义 ==========

    /** 赛季时长(14天) */
    const SEASON_DURATION = 86400 * 14;

    /**
     * 历史赛季保留有效期(5个赛季)
     */
    const HISTORY_EXPIRE_TIME = self::SEASON_DURATION * 5;
    const MAX_RANK = 10000;
    const MIN_RANK = 1;
    const OPPONENT_SIZE = 6;

    // 赛季类型
    const SEASON_TYPE_LOCAL = 0;  // 本服
    const SEASON_TYPE_CROSS = 1;  // 跨服

    // 挑战结果
    const CHALLENGE_RESULT_WIN = 1;   // 胜利
    const CHALLENGE_RESULT_LOSE = 0;  // 失败

    const LADDER_SHOP_TYPE = 71;
    const NPC_ROLE = 1;
    const NPC_TEAM = 0;
    const HOST_TEAM = 1;
    const RDS_FIELD_CHALLENGE_TIMES = 'challenge_times';
    const RDS_FIELD_REFRESH_TIMES = 'fresh_times';
    const RDS_FIELD_CHALLENGE_TICKET_BUY_NUM = 'challenge_buy_num';
    const RDS_KEY_RANK_HISTORY = 'ladder_history_rank';
    const LADDER_CHALLENGE_LOCK_PREFIX = 'ladder_challenge_lock';
    const CHALLENGE_LOCK_TTL = 3; // 锁的过期时间（秒）

    /** @var Model_Redis_Ladder $redis */
    private $redis;
    private $seasonServerId;
    private $currentSeason;
    private $currentMetalServerId;
    private $today;
    private $yesterday;

    public function __construct()
    {
        parent::__construct();
        $this->redis = Redis('Ladder');
        $this->initSeason();
        $this->currentMetalServerId = C('APP_INFO.server_id');
        $this->today = tt_today();
        $this->yesterday = tt_yesterday();
    }

   public function initSeason()
    {
        if (!empty($this->currentSeason)) {
            return;
        }
        $currentTime = tt_time();
        $this->currentSeason = $this->findCurrentSeason($this->serverId, $currentTime);
        if (!empty($this->currentSeason)) {
            $this->seasonServerId = $this->serverId;
            return;
        }
        $this->currentSeason = $this->findCurrentSeason(0, $currentTime);
        $this->seasonServerId = 0;
    }

    private function findCurrentSeason($serverId, $currentTime)
    {
        for ($i = 0; $i <= 14; $i++) {
            $checkPeriod = date('Ymd', strtotime("-{$i} days", $currentTime));
            $season = $this->redis->getLadderSeasonInfoByPeriod($checkPeriod, $serverId);
            
            if (!empty($season) && $season['start_time'] <= $currentTime && $season['end_time'] >= $currentTime) {
                return $season;
            }
        }
        return [];
    }


    // 获取当前赛季（使用缓存）
    public function getLadderSeason()
    {
        if (empty($this->currentSeason)) {
            E(Constant_Status::UNIFORM_SEASON_NOT_EXISTS);
        }
        
        return $this->currentSeason;
    }

    // 获取当前赛季对应的 serverId（使用缓存）
    public function getLadderSeasonServerId()
    {
        return $this->seasonServerId;
    }

    // 获取赛季 period 快捷方法
    public function getCurrentSeasonPeriod()
    {
        $season = $this->getLadderSeason();
        return $season['period'] ?? 0;
    }

    public function getPlayerLadderRankInfo($serverId,$type, $period)
    {
        $playerLadderRankInfo = $this->redis->getPlayerRankRewards($serverId,$type, $this->uid, $period);
        return $playerLadderRankInfo['rank'] ?? 0;
    }

    public function getPlayerLadderSeasonInfo()
    {
        // 1. 获取当前服务器正在进行的赛季信息
        $currentLadderSeason = $this->getLadderSeason();
        $currentSeasonPeriod = $currentLadderSeason ? $currentLadderSeason['period'] : 0;

        // 2. 获取玩家在 Redis 中的天梯数据
        $playerLadderSeasonInfo = $this->redis->getPlayerLadderInfo($this->uid);
       
        $playerInfo = $this->getPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_LADDER);

        // ==========================================
        // 情况 1：完全没有数据（新玩家，从未参加过任何赛季）
        // ==========================================
        if (!$playerLadderSeasonInfo) {
            $playerLadderSeasonInfo = array(
                'player_id' => $this->uid,
                'match_times' => 0,
                'win_times' => 0,
                'lose_times' => 0,
                'win_rate' =>  0,
                'season_rank' => 0,
                'history_max_rank' => 0,
                'is_new_season' => 1, // 标记为当前赛季首次访问
                'last_season_rank' => 0,
                'last_season_win_rate' => 0,
                'ladder_season' => $currentSeasonPeriod,
                'server_id' => $this->serverId
            );
            // 初始化并设置过期时间
            $this->redis->setPlayerLadderInfo($this->uid, $playerLadderSeasonInfo, $this->playerExpireTime);
            $playerLadderSeasonInfo['is_cross'] = self::SEASON_TYPE_CROSS;
            return $playerLadderSeasonInfo;
        }

        // ==========================================
        // 情况 2：有数据，但属于【历史赛季】（老玩家进入新赛季）
        // ==========================================
        if ($playerLadderSeasonInfo['ladder_season'] != $currentSeasonPeriod) {
            $lastRank = $playerLadderSeasonInfo['season_rank'] ?? 0;
            $lastWinRate = $playerLadderSeasonInfo['win_rate'] ?? 0;
            // 初始化当前新赛季的数据
            $playerLadderSeasonInfo = array(
                'player_id' => $this->uid,
                'match_times' => 0,
                'win_times' => 0,
                'lose_times' => 0,
                'win_rate' =>  0,
                'season_rank' => 0,
                'history_max_rank' => $this->getPlayerLadderRankInfo($this->currentMetalServerId,Constant_Param::RANK_REWARD_TYPE_LADDER_HISTORY, self::RDS_KEY_RANK_HISTORY),
                'is_new_season' => 1, // 对于当前新赛季，这也是首次访问
                'last_season_rank' => $lastRank,
                'last_season_win_rate' => $lastWinRate,
                'ladder_season' => $currentSeasonPeriod,
                'server_id' => $this->serverId
            );
            // 覆盖 Redis 中的旧数据，并重新刷新当前赛季的过期时间
            $this->redis->setPlayerLadderInfo($this->uid, $playerLadderSeasonInfo, $this->playerExpireTime);
            $playerLadderSeasonInfo['is_cross'] = self::SEASON_TYPE_CROSS;
            return $playerLadderSeasonInfo;
        }


        // ==========================================
        // 情况 3：有数据，且就是【当前赛季】的数据（日常拉取）
        // ==========================================
  
        // 更新玩家排名信息
        if ($playerLadderSeasonInfo) {          
            if ($playerLadderSeasonInfo['is_new_season'] == 1) {
                // 取消新赛季红点/首次提示标记
                $playerLadderSeasonInfo['is_new_season'] = 0;
            }
            $playerLadderSeasonInfo['season_rank'] = $this->getPlayerLadderRankInfo($this->currentMetalServerId,Constant_Param::RANK_REWARD_TYPE_LADDER_SEASON, $currentSeasonPeriod);
            $playerLadderSeasonInfo['history_max_rank'] = $this->getPlayerLadderRankInfo($this->currentMetalServerId,Constant_Param::RANK_REWARD_TYPE_LADDER_HISTORY, self::RDS_KEY_RANK_HISTORY);
            $this->redis->setPlayerLadderInfo($this->uid, $playerLadderSeasonInfo);
        }

        $playerLadderSeasonInfo['season_level'] = $playerInfo['season_level']??0;
        $playerLadderSeasonInfo['ability'] = $playerInfo['ability']??0;
        $playerLadderSeasonInfo['name'] = $playerInfo['name'];
        $playerLadderSeasonInfo['image'] = $playerInfo['image'];
        $playerLadderSeasonInfo['user_code'] = $playerInfo['user_code'];
        $playerLadderSeasonInfo['team_id'] = $playerInfo['team_id'];
        $playerLadderSeasonInfo['is_cross'] = self::SEASON_TYPE_CROSS;
        return $playerLadderSeasonInfo;
    }

    /**
     * 获取赛季类型
     * 
     * @return int
     */
    public function getSeasonType($targetServerId)
    {
        return $targetServerId!=$this->currentMetalServerId;
    }

    /**
     * 生成对手列表
     */
    public function generateOpponents($refresh = 0, $isSystemFresh = 0, $target_rank = 0)
    {

        $opponents = $this->redis->getPlayerLadderOpponents($this->uid);
        if ($opponents && !$refresh) {
            $result = [
                'opponents' => $opponents,
                'exchange' => [],
                'refresh_times' => $this->getFreeRefreshNum(),
                'challenge_times' => $this->getFreeChallengeNum(),
            ];
            return $result;
        }

        $freeFreshTimes = $this->getFreeRefreshNum();
        $availiableRefreshTimes = $this->getAvailiableRefreshTimes();
        if (!$isSystemFresh && $freeFreshTimes < 1 && $availiableRefreshTimes < 1) {
            E(Constant_Status::LADDER_RESOURCE_LESS);
        }

        // 刷新规则
        $rankRanges = array(
            array('min' => 1, 'max' => 20, 'high_min' => 2, 'high_max' => 5, 'low_min' => 20, 'low_max' => 50),
            array('min' => 21, 'max' => 100, 'high_min' => 5, 'high_max' => 10, 'low_min' => 20, 'low_max' => 50),
            array('min' => 101, 'max' => 1000, 'high_min' => 10, 'high_max' => 25, 'low_min' => 50, 'low_max' => 100),
            array('min' => 1001, 'max' => 3000, 'high_min' => 25, 'high_max' => 50, 'low_min' => 50, 'low_max' => 100),
            array('min' => 3001, 'max' => PHP_INT_MAX, 'high_min' => 50, 'high_max' => 75, 'low_min' => 50, 'low_max' => 100),
        );

        // 解决战斗后还未提交 redis 无法按照正确排名刷新的问题
        if (!empty($target_rank)) {
            $playerRank = $target_rank;
        } else {
            // 获取玩家当前排名
            $playerLadderSeasonInfo = $this->getPlayerLadderSeasonInfo();

            if (!$playerLadderSeasonInfo || $playerLadderSeasonInfo['season_rank'] <= 0) {
                $playerRank = self::MAX_RANK + 1;
            } else {
                $playerRank = $playerLadderSeasonInfo['season_rank'];
            }
        }


        $rangeConfig = end($rankRanges);
        foreach ($rankRanges as $range) {
            if ($playerRank >= $range['min'] && $playerRank <= $range['max']) {
                $rangeConfig = $range;
                break;
            }
        }

        $opponents = array();

        // 在任何随机开始前，先将玩家自己的名次作为扔进禁用名单
        $usedRanks = array($playerRank);

        // ==========================================
        // 1个高排名对手
        // ==========================================
        $highTargetRank = 1;
        if ($playerRank > 1) {
            $highMin = max(1, $playerRank - $rangeConfig['high_max']);
            $highMax = max(1, $playerRank - $rangeConfig['high_min']);

            $highOpp = $this->getValidOpponentFromPool($highMin, $highMax, $usedRanks);
            if ($highOpp) {
                $opponents[] = $highOpp;
                $highTargetRank = $highOpp['rank'];
            }
        }

        // ==========================================
        // 1个低排名对手
        // ==========================================
        if ($playerRank > self::MAX_RANK) {
            // 大于最大排名时，严格从 [最大位-10, 最大位] 随机
            $lowMin = max(1, self::MAX_RANK - 10);
            $lowMax = self::MAX_RANK;
        } else {
            $lowMin = $playerRank + $rangeConfig['low_min'];
            $lowMax = $playerRank + $rangeConfig['low_max'];
            if ($lowMin > self::MAX_RANK) {
                // 触底逻辑
                $lowMin = max(1, $playerRank - 10);
                $lowMax = max(1, $playerRank - 1);
            } else {
                $lowMax = min(self::MAX_RANK, $lowMax);
            }
        }

        $lowOpp = $this->getValidOpponentFromPool($lowMin, $lowMax, $usedRanks);
        if ($lowOpp) {
            $opponents[] = $lowOpp;
        }

        // ==========================================
        // 4个随机对手
        // ==========================================
        $randomMin = $highTargetRank + 1;
        $randomMax = max(1, $playerRank - 1);
        if ($randomMin > $randomMax) {
            $randomMin = max(1, $randomMax - 3); // 极小概率空间挤压容错
        }

        for ($i = 0; $i < 4; $i++) {
            $randOpp = $this->getValidOpponentFromPool($randomMin, $randomMax, $usedRanks);
            if ($randOpp) {
                $opponents[] = $randOpp;
            }
        }


        // ==========================================
        // 清洗空数据并按名次从低到高排序
        // ==========================================
        $missingCount = self::OPPONENT_SIZE - count($opponents);

        if ($missingCount > 0) {
            $makeupMin = $playerRank + 1;
            $makeupMax = min(self::MAX_RANK, $playerRank + 50); // 在后方 50 名之内抓壮丁

            for ($i = 0; $i < $missingCount; $i++) {
                $makeupOpp = $this->getValidOpponentFromPool($makeupMin, $makeupMax, $usedRanks);
                if ($makeupOpp) {
                    $opponents[] = $makeupOpp;
                }
            }
        }
        $opponents = array_filter($opponents);

        usort($opponents, function ($b, $a) {
            return $a['rank'] <=> $b['rank'];
        });
        $opponents = array_values($opponents);
        $freeNum = $this->getFreeRefreshNum();
        $this->redis->setPlayerLadderCopponents($this->uid, $opponents, strtotime('tomorrow'));
        if (!$isSystemFresh) {
            $this->redis->incrPlayerLadderBatch(Constant_Param::RANK_REWARD_TYPE_LADDER_DAY,$this->uid, $this->today, self::RDS_FIELD_REFRESH_TIMES, 1, strtotime('tomorrow'));
        }

        $exchangeResult = [];
        if (!$isSystemFresh && empty($freeNum)) {
            $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_LADDER, true);
            $exchange = [];
            tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $config['fresh_cost_num']]], $exchange);
            $exchangeResult = M('User_Player')->exchange($exchange);
        }


        $result = [
            'opponents' => $opponents,
            'exchange' => $exchangeResult,
            'free_refresh_times' => empty($freeNum) ? 0 : (int)$freeNum - 1,
            'free_challenge_times' => $this->getFreeChallengeNum(),
            'fresh_times' => $this->getRefreshTimes(),
            'challenge_times' => $this->getChallengeTimes(),
        ];

        if($isSystemFresh){
            $this->redis->commitMulti();
        }

        return $result;
    }

    /**
     * 从安全奖池中抽取对手（物理剔除不可用名次，告别盲目重试）
     */
    private function getValidOpponentFromPool($minRank, $maxRank, &$usedRanks)
    {
        $minRank = max(1, (int)$minRank);
        $maxRank = max($minRank, (int)$maxRank);

        // 1. 构建所有可能名次的池子
        $pool = [];
        for ($i = $minRank; $i <= $maxRank; $i++) {
            // 只要在已用列表（包含玩家自己），绝不放进抽奖池！
            if (!in_array($i, $usedRanks)) {
                $pool[] = $i;
            }
        }

        if (empty($pool)) {
            return null; // 池子空了，无剩余名次可用
        }

        // 2. 打乱奖池
        shuffle($pool);

        // 3. 从池子里拿人，拿到有数据的就返回
        foreach ($pool as $tryRank) {
            $opp = $this->getOpponentByRank($tryRank);
            if (!empty($opp)) {
                $usedRanks[] = $tryRank; // 记录为已使用
                $opp['rank'] = $tryRank; // 确保附带真实名次，供后续排序使用
                return $opp;
            }
        }
        $this->redis->commitMulti();

        return null;
    }

    public function getOpponentByRank($targetRank)
    {
        $currentLadderSeason = $this->getLadderSeason();
        $targetRankInfo = $this->redis->getRankByScore($currentLadderSeason['period'], $targetRank, $this->seasonServerId);
        if (empty($targetRankInfo) || empty($targetRankInfo[0])) {
            return [];
        }

        [$id, $isNpc, $targetServerId] = array_pad(explode(':', $targetRankInfo[0]), 3, '');
        return $this->buildOpponentInfo($id, (int)$isNpc, (int)$targetRank, $targetServerId);
    }



    /**
     * 排行榜分页
     * @param int $page 0-based page index
     * @param int $limit page size
     * @return array opponent list
     */
    public function getOpponentByPage($page = 0, $limit = 20)
    {
        $currentLadderSeason = $this->getLadderSeason();
        if (empty($currentLadderSeason) || empty($currentLadderSeason['period'])) {
            return [];
        }

        $page = max(0, (int)$page);
        $limit = max(1, (int)$limit);
        $offset = $page * $limit;

        $rankMap = $this->redis->getRankByScorePage(
            $currentLadderSeason['period'],
            self::MIN_RANK,
            self::MAX_RANK,
            $offset,
            $limit,
            true,
            $this->seasonServerId
        );
        if (empty($rankMap)) {
            return [];
        }
        $playerByServer = [];
        $npcList = [];
        
        foreach ($rankMap as $member => $rankScore) {
            $parts = explode(':', $member);
            $id = $parts[0] ?? 0;
            $isNpc = (int)($parts[1] ?? 0);
            $serverId = (int)($parts[2] ?? 0);
            $rank = (int)$rankScore;
            
            if ($isNpc === 1) {
                $npcList[] = ['id' => $id, 'rank' => $rank];
            } else {
                $playerByServer[$serverId][] = ['id' => $id, 'rank' => $rank, 'serverId' => $serverId];
            }
        }
        
        // 批量获取跨服玩家信息
        $playerInfos = [];
        foreach ($playerByServer as $serverId => $players) {
            $playerIds = array_column($players, 'id');
            $isCross = $this->getSeasonType($serverId);
            $infos = M('Center_Ladder')->getBatchCenterPlayerInfo($playerIds, $serverId, $isCross, Model_User_Lineup::LINEUP_TYPE_LADDER);
            $playerInfos = $playerInfos + $infos;;
        }
        
        // 组装结果
        $list = [];
        
        // 处理 NPC
        foreach ($npcList as $npc) {
            $list[] = $this->buildNpcInfo($npc['id'], $npc['rank']);
        }
        
        // 处理玩家
        foreach ($playerByServer as $serverId => $players) {
            foreach ($players as $player) {
                $info = $playerInfos[$player['id']] ?? null;
                if (!empty($info)) {
                    $list[] = [
                        'id' => $player['id'],
                        'name' => $info['name'],
                        'season_level' => $info['season_level'],
                        'image' => $info['image'],
                        'user_code' => $info['user_code'],
                        'server_id' => $info['server_id'],
                        'team_id' => $info['team_id'],
                        'is_robot' => $info['is_robot'],
                        'rank' => $player['rank'],
                        'ability' => $info['ability'],
                    ];
                }
            }
        }
        usort($list, function($a, $b) {
            return $a['rank'] <=> $b['rank'];
        });
        
        return $list;
    }

    private function buildNpcInfo($id, $rank)
    {
        $ladderNpcInfo = Static_CrossData::getLadderNpcInfo($id);
        $npcInfo = Static_Data::getNpcInfo($ladderNpcInfo['npc_id']);
        return [
            'id' => $id,
            'name' => $npcInfo['name'],
            'season_level' => '',
            'image' => '',
            'user_code' => '',
            'server_id' => 0,
            'is_robot' => 1,
            'rank' => $rank,
            'team_id' => $npcInfo['team_id'],
            'ability' => $npcInfo['ability'] + $ladderNpcInfo['npc_float_attr_num'],
        ];
    }

    private function buildOpponentInfo($id, $isNpc, $rank, $targetServerId)
    {
        if ($isNpc === 1) {
            $ladderNpcInfo = Static_CrossData::getLadderNpcInfo($id);
            $npcInfo = Static_Data::getNpcInfo($ladderNpcInfo['npc_id']);
            return array(
                'id' => $id,
                'name' => $npcInfo['name'],
                'season_level' => '',
                'image' => '',
                'user_code' => '',
                'server_id' => 0,
                'is_robot' => 1,
                'rank' => $rank,
                'team_id' => $npcInfo['team_id'],
                'ability' => $npcInfo['ability'] + $ladderNpcInfo['npc_float_attr_num'],
            );
        }
        $isCross = $this->getSeasonType($targetServerId);
        $fight_info = M('Center_Ladder')->getCenterPlayerInfo($id, $targetServerId,$isCross, Model_User_Lineup::LINEUP_TYPE_LADDER);

        return array(
            'id' => $id,
            'name' => $fight_info['name'],
            'season_level' => $fight_info['season_level'],
            'image' => $fight_info['image'],
            'user_code' => $fight_info['user_code'],
            'server_id' => $fight_info['server_id'],
            'team_id' => $fight_info['team_id'],
            'is_robot' => $fight_info['is_robot'],
            'rank' => $rank,
            'ability' => $fight_info['ability'],
        );
    }


    public function generateLadderNpc()
    {
        $dao = Dao('Static_Cross_LadderNpc');
        $npcList = Static_Data::getNpcListByType(3);
        $dao->executeSql("TRUNCATE TABLE `ladder_npc`");
        if (empty($npcList)) {
            die("错误：npc 表中没有数据！\n");
        }
        // 4. 开始批量生成
        echo "开始生成 5000 条数据...\n";
        $totalCount = 5000;
        for ($j = 0; $j < $totalCount; $j++) {
            $currentId =  $j;
            if ($currentId > $totalCount) break;
            if ($currentId <= 10) {
                $attr = 44000;
            } elseif ($currentId <= 50) {
                $attr = 24000;
            } elseif ($currentId <= 500) {
                $attr = 9000;
            } elseif ($currentId <= 1500) {
                $attr = 4000;
            } else {
                $attr = 1000;
            }
            $randomNpcId = $npcList[array_rand($npcList)];
            $params['npc_id'] = $randomNpcId;
            $params['npc_float_attr_num'] = $attr;
            $params['create_time'] = tt_time();
            $params['update_time'] = tt_time();
            $dao->insert($params);
            echo "已写入 $currentId 条数据...\n";
        }
        echo "完成！成功生成 5000 条 NPC 数据。\n";
    }

    public function getAvailiableChallengeTimes()
    {
        $playerChallengeTicketNum = M('User_PlayerBag')->getItemNum(Constant_Param::ITEM_SUB_TYPE_LADDER_CHALLENGE_TICKET, $this->uid);
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_LADDER, true);
        $needTicketPerTime =  $config['challenge_cost_num'];
        return (int)($playerChallengeTicketNum / $needTicketPerTime);
    }
    public function getAvailiableRefreshTimes()
    {
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_LADDER, true);
        $player_resource = M("User_Resource")->getAllResource(array('diamond'));
        $needTicketPerTime =  $config['fresh_cost_num'];
        return (int)($player_resource['diamond'] / $needTicketPerTime);
    }

    public function getShopFreshTimes()
    {
        $times = Redis('Shop')->getTypeShopPlayerFreshCount($this->uid, self::LADDER_SHOP_TYPE);
        return $times ?? 0;
    }

    public  function deliverConfigChallengeRewards($key)
    {
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_LADDER, true);
        $reward =  Static_Data::getRewardDetailInfo($config[$key]);
        $exchange = array();
        if (isset($reward['awards']) && $reward['awards']) {
            tt_reward_to_exchange($reward['awards'], $exchange);
        }
        return M('User_Player')->exchange($exchange);
    }

    /**
     * 获取挑战锁 Key
     */
    private function getChallengeLockKey($period, $targetServerId, $opponent_id)
    {
        return tt_create_rkey([self::LADDER_CHALLENGE_LOCK_PREFIX, $period, $targetServerId, $opponent_id]);
    }

    private function checkRank($rank)
    {
        $opponents = $this->redis->getPlayerLadderOpponents($this->uid);
        foreach ($opponents as $opp) {
            if ((int)$opp['rank'] === (int)$rank) {
                return $opp;
            }
        }
        return 0;
    }

    public function getNpcDebuffIds($npcId)
    {
        // 获取 NPC 信息
        $npcInfo = Static_Data::getNpcInfo($npcId);
        if (empty($npcInfo)) {
            return [];
        }
        // 组装战术信息
        $lineupInfo = [
            'type' => 0,
            'player_id' => 0,
            'object_id' => 0,
            'offense_tactic' => $npcInfo['offense_tactic'] ?? 1,
            'defense_tactic' => $npcInfo['defense_tactic'] ?? 101,
            'offense_tactic_level' => $npcInfo['offense_tactic_level'] ?? 1,
            'defense_tactic_level' => $npcInfo['defense_tactic_level'] ?? 1,
            'tactic_style' => $npcInfo['tactic_style'] ?? 0,
        ];
        
        // 获取战术 debuff_ids
        M('User_Lineup')->getFightLineupTactic($lineupInfo);
        return $lineupInfo['debuff_ids'] ?? [];
    }

    public function challenge($rank)
    {
        $challengeOpponent = $this->checkRank($rank);
        // if (empty($challengeOpponent)) {
        //     $this->generateOpponents(true, true, $playerLadderSeasonInfo['season_rank'] ?? 0);
        //     E(Constant_Status::PINNACLE_SPORTS_FIGHT_NOT_EXIST);
        // }
        $isFree = $this->getFreeChallengeNum();
        $availiableChallengeTimes = $this->getAvailiableChallengeTimes();
        if (!$isFree && $availiableChallengeTimes < 1) {
            E(Constant_Status::LADDER_RESOURCE_LESS);
        }
        $currentLadderSeason = $this->getLadderSeason();
        $period = $currentLadderSeason['period'];
        $playerLadderSeasonInfo = $this->redis->getPlayerLadderInfo($this->uid);

        $target_rankInfo = $this->redis->getRankByScore($period, $rank, $this->seasonServerId);
        //排行榜没有数据或者数据异常（理论上不应该出现，除非跨服排行榜数据异常），都强制刷新一次对手列表，给玩家一个新的对手，如果还没有就报错
        if (empty($target_rankInfo)) {
            $this->generateOpponents(true, true, $playerLadderSeasonInfo['season_rank'] ?? 0);
            E(Constant_Status::PINNACLE_SPORTS_FIGHT_NOT_EXIST);
        }
        [$opponent_id, $isNpc, $targetServerId] = array_pad(explode(':', $target_rankInfo[0]), 3, '');

        // if ($challengeOpponent['id'] != $opponent_id) {
        //     $this->generateOpponents(true, true, $playerLadderSeasonInfo['season_rank'] ?? 0);
        //     E(Constant_Status::PINNACLE_SPORTS_FIGHT_NOT_EXIST);
        // }
        //1秒钟锁
        $lockKey = $this->getChallengeLockKey($period, $targetServerId, $opponent_id);
        $lockRes = $this->addLock($lockKey, self::CHALLENGE_LOCK_TTL, false);
        if (empty($lockRes)) {
            //发现对手被锁定自动刷新
            $this->generateOpponents(true, true, $playerLadderSeasonInfo['season_rank'] ?? 0);
            E(Constant_Status::PLAYER_LOCKED);
        }
        $isCross = $this->getSeasonType($targetServerId);
        //组装战斗对象
        $guestBuffs = M('Center_Ladder')->getCenterPlayerFightDebuffIds($this->uid, $this->currentMetalServerId, self::SEASON_TYPE_LOCAL ,Model_User_Lineup::LINEUP_TYPE_LADDER);
        if ($isNpc) { //NPC
            $opponentInfo = Static_CrossData::getLadderNpcInfo($opponent_id);
            $npcInfo = Static_Data::getNpcInfo($opponentInfo['npc_id']);
            $hostBuffs['debuff_ids'] = $this->getNpcDebuffIds($opponentInfo['npc_id']);
            $buffList = [];
            if(!empty($guestBuffs['debuff_ids'])){
                foreach ($guestBuffs['debuff_ids'] as $buffId){
                    $buffList[] = ['id'=>$buffId, 'multiple'=>1];
                }
            }
            $host_fight_info = M('User_Lineup')->getFightNPCLineup($opponentInfo['npc_id'], $npcInfo, $buffList, $opponentInfo['npc_float_attr_num']);
            $host_show_info = M('User_Fight')->showNpcInfo($opponentInfo['npc_id'], self::NPC_TEAM, ['float_attr_num' => $opponentInfo['npc_float_attr_num']]);
        } else {
            //host 是对手
            $hostBuffs = M('Center_Ladder')->getCenterPlayerFightDebuffIds($opponent_id, $targetServerId, $isCross,Model_User_Lineup::LINEUP_TYPE_LADDER);
            $host_fight_info = M('Center_Ladder')->getCenterPlayerFightInfo($opponent_id, $targetServerId, $isCross, Model_User_Lineup::LINEUP_TYPE_LADDER, Model_User_Fight::FIGHT_TYPE_LADDER, true, $guestBuffs['debuff_ids'] ?? [] ,$hostBuffs['others']??[]);
            $host_show_info = $host_fight_info['show_info'];
        }
        // guest 是自己
        $guest_fight_info = M('Center_Ladder')->getCenterPlayerFightInfo($this->uid, $this->currentMetalServerId, self::SEASON_TYPE_LOCAL, Model_User_Lineup::LINEUP_TYPE_LADDER, Model_User_Fight::FIGHT_TYPE_LADDER, false, $hostBuffs['debuff_ids'] ?? [] , $guestBuffs['others'] ?? []);
        $guest_show_info = $guest_fight_info['show_info'];
        if (empty($guest_fight_info)) {
            E(Constant_Status::BATTLE_BARRIER_LINEUP_ID_NOT_EXISTS);
        }

        $fightResult = M('Center_Fight')->fight(Model_User_Fight::FIGHT_TYPE_LADDER, 0, [$host_fight_info, $guest_fight_info, $host_show_info, $guest_show_info]);
    
        $isWin = $fightResult['match_live']['guest_score'] > $fightResult['match_live']['host_score'];
        // $isWin = true;
        $previousRankInfo = $playerLadderSeasonInfo;
        if ($isWin) {
            $seasonRank = $this->getPlayerLadderRankInfo($this->currentMetalServerId,Constant_Param::RANK_REWARD_TYPE_LADDER_SEASON, $period);
            if (!$seasonRank || $rank < $seasonRank) {
                $playerLadderSeasonInfo['season_rank'] = $rank;
                $attackServerId = C('APP_INFO.server_id');
                $defenseServerId = $targetServerId;
                $this->redis->exchangeRankList($period,  $this->uid, $opponent_id, $isNpc, $this->seasonServerId, $attackServerId, $defenseServerId, self::HISTORY_EXPIRE_TIME);
            }
            $playerLadderSeasonInfo['win_times'] = $playerLadderSeasonInfo['win_times'] + 1;
            $historyRank = $this->getPlayerLadderRankInfo($this->currentMetalServerId,Constant_Param::RANK_REWARD_TYPE_LADDER_HISTORY, self::RDS_KEY_RANK_HISTORY);
            if (!$historyRank || $rank < $historyRank) {
                $playerLadderSeasonInfo['history_max_rank'] = $rank;
                $this->redis->setPlayerRankRewards($this->currentMetalServerId,Constant_Param::RANK_REWARD_TYPE_LADDER_HISTORY, $this->uid, self::RDS_KEY_RANK_HISTORY, ['rank' => $rank]);
            };
            $exchangeRes = $this->deliverConfigChallengeRewards('win_reward');
        } else {
            $exchangeRes = $this->deliverConfigChallengeRewards('lose_reward');
            $playerLadderSeasonInfo['lose_times'] = $playerLadderSeasonInfo['lose_times'] + 1;
        }
        $playerLadderSeasonInfo['match_times'] = $playerLadderSeasonInfo['match_times'] + 1;
        $matches = $playerLadderSeasonInfo['match_times'];
        $wins = $playerLadderSeasonInfo['win_times'];
        $playerLadderSeasonInfo['win_rate'] = $matches > 0 ? (int) round(($wins / $matches) * 100) : 0;
        $this->redis->setPlayerLadderInfo($this->uid, $playerLadderSeasonInfo);

        $report_id = $fightResult['match_live']['report_id'];
        $match_info = array(
            'report_id'     => $report_id,
            'host_score'    => $fightResult['match_live']['host_score'],
            'guest_score'   => $fightResult['match_live']['guest_score'],
            'host_ability'  => $fightResult['host_team']['show_team']['team_ability'],
            'guest_ability' => $fightResult['guest_team']['show_team']['team_ability'],
            'host_player'   => $host_show_info,
            'guest_player'  => $guest_show_info,
            'season_rank' => $playerLadderSeasonInfo['season_rank'],
            'previous_rank' =>  $previousRankInfo['season_rank'],
            'iswin' => $isWin ? self::CHALLENGE_RESULT_WIN : self::CHALLENGE_RESULT_LOSE,
            'is_cross' => self::SEASON_TYPE_CROSS,
            'reward' => !empty($exchangeRes) ? $exchangeRes : []
        );

        // 保存每场比赛记录到 Redis
        $exchangeResult = [];

        // 只有赢了才记录排名变动，输了则 previous_rank 和 season_rank 相同表示无变动
        $currentSeasonRank = $playerLadderSeasonInfo['season_rank'];
        $previousRank = $previousRankInfo['season_rank'];
        $this->redis->addPlayerLadderReportList($this->currentMetalServerId,$this->today,$this->uid, [$report_id,$previousRank,$currentSeasonRank], self::SEASON_DURATION);
        $this->redis->incrPlayerLadderBatch(Constant_Param::RANK_REWARD_TYPE_LADDER_DAY,$this->uid, $this->today, self::RDS_FIELD_CHALLENGE_TIMES, 1, strtotime('tomorrow'));
        $this->redis->incrPlayerLadderBatch(Constant_Param::RANK_REWARD_TYPE_LADDER_SEASON,$this->uid, $period, self::RDS_FIELD_CHALLENGE_TIMES, 1, $currentLadderSeason['end_time']);

        // 跨服场景：同时记录防守方的战报（直接在跨服 Redis 操作）
        if (!$isNpc && !empty($targetServerId)) {
             // 获取被挑战者的原始排名
            $opponentPreviousRank = $rank;
            // 被挑战者输了则排名被替换为挑战者的原排名，赢了则保持不变
            $opponentNewRank = $isWin ? $previousRankInfo['season_rank'] : $opponentPreviousRank;
            $this->redis->addPlayerLadderReportList($targetServerId, $this->today, $opponent_id, [$report_id,$opponentPreviousRank,$opponentNewRank], self::SEASON_DURATION);
        }
        if (!$isFree && empty($freeNum)) {
            $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_LADDER, true);
            $exchange = [];
            tt_cost_to_exchange([[$config['challenge_cost_type'], $config['challenge_cost_item'], $config['challenge_cost_num']]], $exchange);
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        M('User_Flag')->triggerFlag($this->uid, 'ladders');
        $result = [
            'match_info' => $match_info,
            'exchange' => $exchangeResult,
        ];
        $this->generateOpponents(true, true, $match_info['season_rank']);

        return $result;
    }

    public function getTopRankList()
    {
        $targetRankList = [];
        $targetRankList[] = $this->getOpponentByRank(1);
        $targetRankList[] = $this->getOpponentByRank(2);
        $targetRankList[] = $this->getOpponentByRank(3);
        return $targetRankList;
    }
    /**
     * 获取当前赛季的每天的 period 列表（只返回到当天为止）
     * @return array period 列表
     */
    public function getBatchPeriods()
    {
        $currentSeason = $this->getLadderSeason();
        if (empty($currentSeason)) {
            return [];
        }

        $periods = [];

        $startDateStr = date('Ymd', $currentSeason['start_time']);
        $endDateStr = date('Ymd', min($currentSeason['end_time'], tt_time()));

        $currentDateStr = $startDateStr;

        while ($currentDateStr <= $endDateStr) {
            $periods[] = $currentDateStr;
            $currentDateStr = date('Ymd', strtotime($currentDateStr . ' +1 day'));
        }

        return $periods;
    }

    /**
     * 获取指定日期的比赛记录列表
     * @param int $period 日期（Ymd格式）
     * @param int $start 开始索引
     * @param int $end 结束索引（-1表示全部）
     * @return array 比赛记录列表
     */
    public function getPlayerBatchReportList($period = [], $start = 0, $end = -1)
    {
        if (!$period) {
            $period = $this->today;
        }
        $list = $this->redis->getPlayerLadderReportList($this->currentMetalServerId, $period, $this->uid, $start, $end);

        $result = [];
        foreach ($list as $item) {
            $item = json_decode($item);
            $result[] = $this->getPlayerReport($item);
        }
        return $result;
    }

    /**
     * 获取指定日期的最新比赛记录
     * @param int $period 日期（Ymd格式）
     * @return array|null 比赛记录
     */
    public function getPlayerReport($report)
    {
        $fightReport = M('Center_Ladder')->getCenterFightReport($report);
        return $fightReport;
    }


    public function getFreeRefreshNum()
    {
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_LADDER, true);

        return $this->calcRemainQuota(
            $config['free_refresh_times'] ?? 0,
            $this->getRefreshTimes()
        );
    }

    public function getRefreshTimes()
    {
        $playerLadderBatch = $this->redis->getPlayerLadderBatch(Constant_Param::RANK_REWARD_TYPE_LADDER_DAY, $this->uid, $this->today, [self::RDS_FIELD_REFRESH_TIMES]);
        return $playerLadderBatch ? (int)$playerLadderBatch[self::RDS_FIELD_REFRESH_TIMES] : 0;
    }

    public function getChallengeTimes()
    {
        $playerLadderBatch = $this->redis->getPlayerLadderBatch(Constant_Param::RANK_REWARD_TYPE_LADDER_DAY, $this->uid, $this->today, [self::RDS_FIELD_CHALLENGE_TIMES]);
        return $playerLadderBatch ? (int)$playerLadderBatch[self::RDS_FIELD_CHALLENGE_TIMES] : 0;
    }
    public function getFreeChallengeNum()
    {
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_LADDER, true);

        return $this->calcRemainQuota(
            $config['free_challenge_times'] ?? 0,
            $this->getChallengeTimes()
        );
    }

    public function getPeriodBuyChallengeNum($period = 0)
    {
        if (!$period) {
            $period = $this->today;
        }
        $playerLadderBatch = $this->redis->getPlayerLadderBatch(Constant_Param::RANK_REWARD_TYPE_LADDER_DAY, $this->uid, $period, [self::RDS_FIELD_CHALLENGE_TICKET_BUY_NUM]);
        return $playerLadderBatch ? (int)$playerLadderBatch[self::RDS_FIELD_CHALLENGE_TICKET_BUY_NUM] : 0;
    }

    public function getBuyChallengeTicketMaxNum()
    {
        $playerInfo = Redis('Player')->getPlayerById($this->uid, ['vip']);
        $buyChallengeMaxNum = M('User_VipPrivilege')->vvip(Model_User_VipPrivilege::VIP_TYPE_BUY_MORE_LADDER_MATCH_TIMES, (int)$playerInfo['vip']);
        return $buyChallengeMaxNum ?? 0;
    }

    protected function calcRemainQuota(int $totalQuota, int $batchData)
    {
        $usedTimes = $batchData ?? 0;
        return max(0, $totalQuota - $usedTimes);
    }
    public function buyChallengeTicket($num = 0)
    {
        $this->addLock();
        $maxNum = $this->getBuyChallengeTicketMaxNum();
        $currentBuyNum = $this->getPeriodBuyChallengeNum();
        //单日购买天梯券数量已达上限
        if ($currentBuyNum + $num > $maxNum) {
            E(Constant_Status::MONTH_CARD_BUY_LIMIT);
        }
        $result = M('User_PlayerBag')->buyItem(3, $num);
        //增加购买数量
        $this->redis->incrPlayerLadderBatch(Constant_Param::RANK_REWARD_TYPE_LADDER_DAY,$this->uid, $this->today, self::RDS_FIELD_CHALLENGE_TICKET_BUY_NUM, $num, strtotime('tomorrow'));
        return $result;
    }

    public function getHome()
    {
        $this->queueUpdateFlag();
        $playerSeasonInfo = $this->getPlayerLadderSeasonInfo();
        $topRankList = $this->getTopRankList();
        $opponents = $this->generateOpponents();
        $resource = $this->getResource();

        return [
            'player_season_info' => $playerSeasonInfo,
            'topRankList' => $topRankList,
            'opponents' => $opponents,
            'resource' => $resource,
        ];
    }

    public function getResource()
    {
        return [
            'free_refresh_times' => $this->getFreeRefreshNum(),
            'free_challenge_times' => $this->getFreeChallengeNum(),
            'fresh_times' => $this->getRefreshTimes(),
            'challenge_times' => $this->getChallengeTimes(),
            'max_buy_challenge_ticket' => $this->getBuyChallengeTicketMaxNum(),
            'current_buy_challenge_ticket' => $this->getPeriodBuyChallengeNum(),
            'is_day_rank_rewards_compeleted' => $this->isDayRewardsCompeleted(),
        ];
    }

    /**
     * 排名奖励信息 
     * @return array
     * @throws Exception
     */
    public function getRankRewardList($type)
    {
        $rewardList = array();
        $staticRankRewardList = Static_Data::getRankRewardList($type, 0);
        $period = $this->yesterday;
        $rank = 0;
        switch ($type) {
            case Constant_Param::RANK_REWARD_TYPE_LADDER_DAY:
                $period = $this->yesterday;
                break;
            case Constant_Param::RANK_REWARD_TYPE_LADDER_SEASON:
                $currentLadderSeason = $this->getLadderSeason();
                $period = strtotime($currentLadderSeason['period'] . ' -14 days');
                break;
            case Constant_Param::RANK_REWARD_TYPE_LADDER_HISTORY:
                $period = self::RDS_KEY_RANK_HISTORY;
                break;
        }
        $playerRankRewards = $this->redis->getPlayerRankRewards($this->currentMetalServerId,$type, $this->uid, $period);
        $rank = $this->getPlayerLadderRankInfo($this->currentMetalServerId,$type,$period);
        //排名奖励
        foreach ($staticRankRewardList as $info) {
            $receivedTime = $playerRankRewards[$info['reward_detail_id']] ?? 0;
            $rewardId = $info['reward_detail_id'] ?? 0;
            if (empty($rewardId)) {
                continue;
            }
            $rewardDetail = Static_Data::getRewardDetailInfo($rewardId);
            if ($type == Constant_Param::RANK_REWARD_TYPE_LADDER_HISTORY) {
                $isCompleted = (int)($rank > 0 && $rank <= $info['max_rank']);
            } else {
                $isCompleted = (int)($rank >= $info['min_rank'] && $rank <= $info['max_rank']);
            }
            $rewardList[] = array(
                'min_rank' => $info['min_rank'],
                'max_rank' => $info['max_rank'],
                'limit_num' => $info['limit_num'],
                'is_completed' => $isCompleted,
                'is_received' => (int)!empty($receivedTime),
                'reward_detail_id' => $rewardId,
                'rewards' => tt_get_view_rewards($rewardDetail['awards']),
            );
        }
        $result = [
            'rank' => $rank,
            'total_rewards' => $rewardList,
        ];
        return $result;
    }

    public function receiveRankRewards($type, $reward_detail_id = 0)
    {
        $period = $this->yesterday;
        switch ($type) {
            case Constant_Param::RANK_REWARD_TYPE_LADDER_DAY:
                $period = $this->yesterday;
                break;
            case Constant_Param::RANK_REWARD_TYPE_LADDER_SEASON:
                $currentLadderSeason = $this->getLadderSeason();
                $period = strtotime($currentLadderSeason['period'] . ' -14 days');
                break;
            case Constant_Param::RANK_REWARD_TYPE_LADDER_HISTORY:
                $period = self::RDS_KEY_RANK_HISTORY;
                break;
        }
        $playerRankRewards = $this->redis->getPlayerRankRewards($this->currentMetalServerId,$type, $this->uid, $period);
        if (empty($playerRankRewards)) {
            E(Constant_Status::REWARD_NOT_EXISTS);
        }
        $rankRewards = $this->getRankRewardList($type)['total_rewards'];

        $exchangeResult = [];


        foreach ($rankRewards as $reward) {
            $currentId = $reward['reward_detail_id'];
            // 【情况 1】：传了 reward_detail_id，只找指定的那个
            if ($reward_detail_id != 0) {
                if ($currentId != $reward_detail_id) {
                    continue;
                }
                // 找到了指定 ID，必须严格校验
                if ($reward['is_completed'] == 0) {
                    E(Constant_Status::REWARD_CONDITION_NUM_NOT_ENOUGH);
                }
                if ($reward['is_received'] == 1) {
                    E(Constant_Status::REWARD_HAS_DRAW);
                }
            } else {
                // 【情况 2】：没传 reward_detail_id (即为0)， // 不满足“已完成且未领取”的，全部跳过
                if ($reward['is_completed'] == 0 || $reward['is_received'] == 1) {
                    continue;
                }
            }
            $exchange = array();
            $staticRewardDetail = Static_Data::getRewardDetailInfo($currentId);
            tt_reward_to_exchange($staticRewardDetail['awards'], $exchange);
            $exchangeResult = M('User_Player')->exchange($exchange);
            if (!empty($currentId)) {
                $this->redis->setPlayerRankRewards($this->currentMetalServerId,$type, $this->uid, $period, [$currentId => tt_time()]);
            }
        }
        M('User_Flag')->triggerFlag($this->uid, 'ladders');
        return [
            'exchange' => $exchangeResult
        ];
    }
    public function isDayRewardsCompeleted()
    {
        $rank = $this->getPlayerLadderRankInfo($this->currentMetalServerId,Constant_Param::RANK_REWARD_TYPE_LADDER_DAY, $this->yesterday);
        $isReceived = $this->redis->hasAnyReward($this->currentMetalServerId,Constant_Param::RANK_REWARD_TYPE_LADDER_DAY, $this->uid, $this->yesterday);
        if ($rank > 0 && !$isReceived) {
            return 1;
        }
        return 0;
    }
    

    public function getPlayerInfo($playerId, $lineupType)
    {
        $lineupId = M('User_Lineup')->getLineupIdByType($playerId, $lineupType);
        if (empty($lineupId)) {
            $lineupInfo = M('User_Lineup')->copyLineup(M('User_Lineup')::LINEUP_TYPE_SEASON, M('User_Lineup')::LINEUP_TYPE_LADDER);
        }
        $seasonLevel = M('User_Season')->getLevel($playerId);
        $show_info = M('User_Fight')->getShowPlayerInfo($playerId, empty($lineupId) ? $lineupInfo['lineup_info']['id'] : $lineupId);
        $show_info['season_level'] = $seasonLevel;
        $show_info['id'] = $playerId;
        return $show_info;
    }

    public function getPlayerFightDebuffIds($playerId, $lineupType = Model_User_Lineup::LINEUP_TYPE_LADDER, $subType = Model_User_Lineup::LINEUP_SUBTYPE_COMMON)
    {
        $lineupId = M('User_Lineup')->getLineupIdByType($playerId, $lineupType, $subType);
        if (empty($lineupId)) {
            E(Constant_Status::LINEUP_CARD_POS_EMPTY);
        }
        $lineupInfo = Redis('Lineup')->getLineupInfo($lineupId, [
            'type',
            'player_id',
            'max_ability',
            'ability',
            'offense_tactic',
            'defense_tactic',
            'tactic_style'
        ]);
        $lineupInfo['object_id'] = $lineupId;
        $playerTacticsInfos = Redis('Tactics')->getPlayerTacticsInfos($playerId, [$lineupInfo['offense_tactic'], $lineupInfo['defense_tactic']], ['level']);
        foreach (['offense', 'defense'] as $idx2 => $field) {
            $lineupInfo[$field . '_tactic_level'] = $playerTacticsInfos[$idx2]['level'];
        }
        M('User_Lineup')->getFightLineupTactic($lineupInfo);
        $lineups = [$lineupInfo];
        $featureMatchBuffList = M('User_Feature')->getLineupFeatureCardMatchBuff($lineups, $lineupInfo['type']);
        $featureMatchBuff = [];
        if(!empty($featureMatchBuffList)){
            foreach ($featureMatchBuffList[0] as $playerCardId => $featureMatchBuffInfo){//[cards_id=>[pos=>[123,456]]]
                foreach ($featureMatchBuffInfo as $pos => $buffIds){
                    foreach ($buffIds as $buffId){
                        $buffRow = Static_Data::getBuffInfo($buffId);
                        if($buffRow['is_debuff']){
                            if(!isset($lineupInfo['debuff_ids'])){
                                $lineupInfo['debuff_ids'] = [];
                            }
                            $lineupInfo['debuff_ids'][] = $buffId;
                        }else{//剔除debuff
                            $featureMatchBuff[$playerCardId][$pos][] = $buffId;
                        }
                    }
                }
            }
        }
        $result = array(
            'debuff_ids'=>$lineupInfo['debuff_ids'],
            'others' => $featureMatchBuff,//动态buff，需要提前取出，提供比赛前的组装
        );
        return $result;
    }

    public function getPlayerFightInfo($playerId, $lineupType, $fightType, $isHost = false, $debuffIds = [], $others = [])
    {
        $showInfo = $this->getPlayerInfo($playerId, $lineupType);
        $lineupId = $showInfo['lineup_id'];
        $lineupModel = M('User_Lineup');
        $lineupInfo = Redis('Lineup')->getLineupInfo($lineupId, [
            'type',
            'player_id',
            'max_ability',
            'ability',
            'offense_tactic',
            'defense_tactic',
            'tactic_style',
            'object_id'
        ]);
        $playerTacticsInfos = Redis('Tactics')->getPlayerTacticsInfos($lineupInfo['player_id'], [$lineupInfo['offense_tactic'], $lineupInfo['defense_tactic']], ['level']);
        foreach (['offense', 'defense'] as $idx2 => $field) {
            $lineupInfo[$field.'_tactic_level'] = $playerTacticsInfos[$idx2]['level'];
        }
        $lineupInfo['object_id'] = $lineupId;
        $lineupModel->getFightLineupTactic($lineupInfo);
        $lineupInfo['object_show'] = $showInfo;
        if($lineupInfo['player_id']) {
              M('User_Lineup')->getBeforeFightBuffs($lineupInfo);
        }
        //加上对手的debuff
        if (!empty($debuffIds)) {
            foreach ($debuffIds as $buffId) {
                $lineupInfo['buff_ids'][] = array('id' => $buffId, 'multiple' => 1);
            }
        }

        //没有主场加成
        $lineupInfo['is_host'] = (int)$isHost;
        $lineupInfo['fight_type'] = $fightType;
        $lineupInfo['floor_id'] = 0;

        //获取阵容卡牌特性卡生效的特性buff
        if(!empty($others)){
            if($lineupInfo['player_id']){
                foreach ($others as $playerCardId => $playerFeatureMatchBuffInfo){
                    $buffIds = array_merge(...$playerFeatureMatchBuffInfo);
                    $buffIds = array_count_values($buffIds);
                    $cardFeatureMatchBuffIds = [];
                    foreach ($buffIds as $buffId=>$count){
                        $buffRow = Static_Data::getBuffInfo($buffId);
                        if($buffRow['is_debuff']){
                            for($i=1; $i<=$count;$i++){
                                $lineupInfo['debuff_ids'] = array_merge($lineupInfo['debuff_ids'], [$buffId]);
                            }
                        }else{
                            $lineupInfo['buff_ids'][] = ['id'=>$buffId, 'multiple'=>$count];
                            for($i=1; $i<=$count;$i++){
                                 $cardFeatureMatchBuffIds[] = [$buffId];
                            }
                            
                        }
                    }
                    $lineupInfo['lineup_feature_match_buff_ids'][$playerCardId] = $cardFeatureMatchBuffIds;
                }
            }
        }

        $fightLineup = $lineupModel->getFightLineup($lineupId, $lineupInfo, $lineupInfo['buff_ids']);
        if (empty($fightLineup['list'])) {
            E(Constant_Status::DATA_EXCEPTION, json_encode($fightLineup));
        }
        //标识生效的特性比赛效果
        foreach ($fightLineup['list'] as &$lineupPlayerCardsInfo) {
            if(!empty($lineupPlayerCardsInfo['feature_info'])){
                foreach ($lineupPlayerCardsInfo['feature_info'] as $idxx => $featureInfo){
                    $pos = $featureInfo['pos'];
                    if(isset($others[$lineupPlayerCardsInfo['id']][$pos])){//存在生效的特性
                        $lineupPlayerCardsInfo['feature_info'][$idxx]['card_enabled'] = 1;
                    }else{
                        $lineupPlayerCardsInfo['feature_info'][$idxx]['card_enabled'] = 0;
                    }
                }
            }
        }
        $fightLineup['lineup_id'] = $lineupId;
        $fightLineup['show_info'] = $showInfo;
        return $fightLineup;
    }

    public function deliverLastSeasonRewards($period=0, $serverId = 0, $isCross = false)
    {
        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_LADDER_SEASON, 0);
        if (empty($staticRankRewardList)) {
            return false; // 配置缺失，终止发奖
        }
        

        $limit = 100; // 每次处理 100 名玩家
        $page = 0;

        while (true) {
            $offset = $page * $limit;
            $rankMap = $this->redis->getRankByScorePage(
                $period,
                self::MIN_RANK,
                self::MAX_RANK,
                $offset,
                $limit,
                true,
                $isCross? 0 : $serverId,
            );

            if (empty($rankMap)) {
                return false;
            }

            foreach ($rankMap as $member => $rankScore) {
                $parts = array_pad(explode(':', $member), 3, '');
                $playerId = $parts[0] ?? 0;
                $isNpc = (int)($parts[1] ?? 0);
                $itemServerId = (int)($parts[2] ?? 0);
                $rank = (int)$rankScore;

                // NPC 占了名次，但是不需要发邮件奖励
                if ($isNpc || empty($playerId)) {
                    continue;
                }

                if (!str_starts_with((string)$serverId, (string)$itemServerId)) {
                    continue;
                }

                // 匹配该玩家名次对应的奖励配置
                $targetRewardInfo = null;
                foreach ($staticRankRewardList as $info) {
                    if ($rank >= $info['min_rank'] && $rank <= $info['max_rank']) {
                        $targetRewardInfo = $info;
                        break;
                    }
                }

                if ($targetRewardInfo && !empty($targetRewardInfo['message_id'])) {
                    $message = $targetRewardInfo;
                    $message['is_trends_reward'] = 1;
                    $message['id'] = $message['message_id'];
                    M('User_Message')->setPlayerId($playerId)->createPlayerMessage($message, null, $message['reward_detail_id']);
                }
            }
            $page++;
        }
        return true;
    }

    /**
     * 更新天梯赛排名奖励红点
     * @return array|bool
     * @throws Exception
     */
    public function queueUpdateFlag()
    {
        $flag = ['rank' => 0, 'passport' => 0, 'challenge' => 0];
        $isOpen = M('User_Function')->isOpen(Model_User_Function::SWITCH_LADDER);
        //天梯功能未开启则不显示红点
        if (!$isOpen) {
            return ['ladders' => $flag];
        }

        //检查是否有可领取的每日排名奖励
        if ($this->isDayRewardsCompeleted()) {
            $flag['rank'] = 1;
        }

        //检查是否有可领取的历史最高排名奖励
        if ($flag['rank'] == 0) {
            $historyRankRewards = $this->getRankRewardList(Constant_Param::RANK_REWARD_TYPE_LADDER_HISTORY);
            foreach ($historyRankRewards['total_rewards'] as $reward) {
                if ($reward['is_completed'] && !$reward['is_received']) {
                    $flag['rank'] = 1;
                    break;
                }
            }
        }
        //检查天梯通行证是否有未领取的奖励
        $flag['passport'] = M('User_PassportCommon')->getRed(Model_User_PassportCommon::TYPE_LADDER);

        //检查是否还有挑战次数(包括免费次数和天梯挑战券)
        $freeChallengeTimes = $this->getFreeChallengeNum();
        if ($freeChallengeTimes > 0) {
            $flag['challenge'] = 1;
        }
        $availiableChallengeTimes = $this->getAvailiableChallengeTimes();
        if ($availiableChallengeTimes > 0) {
            $flag['challenge'] = 1;
        }
        //更新红点
        M('User_Flag')->setPlayerFlag(['ladders' => $flag]);
        return [
            'ladders' => $flag,
        ];
    }
}
