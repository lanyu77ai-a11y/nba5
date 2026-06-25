<?php
class Model_Repair_Player extends Model_User_Base {
    public function mainTask() {
        return false;
        $repairTaskId = 114851;
        $repairPlayerList = [];
        $defaultTaskId = Static_Data::getDefaultTaskId();
        $taskNums = [];
        $start = 0;
        $count = 1000;
        /** @var Model_User_Player $playerModel */
        $playerModel = M('User_Player');
        while(true) {
            $list = Dao('Game_Player')->query('', [], 'id', 'id asc', $start, $count);
            if (!$list) {
                break;
            }

            foreach ($list as $row) {
                $playerId = $row['id'];
                $playerTask = Redis('Task')->getTask($playerId, ['task_id']);
                if (!$playerTask['task_id']) {
                    $playerTask['task_id'] = $defaultTaskId;
                }
                $playerModel->setPlayerId($playerId);
                Redis('Task')->setTask($playerId, ['task_id' => $playerTask['task_id']], $this->playerExpireTime);

                if (!isset($taskNums[$playerTask['task_id']])) {
                    $taskNums[$playerTask['task_id']] = 0;
                }
                $taskNums[$playerTask['task_id']]++;

                if ($playerTask['task_id'] == $repairTaskId) {
                    $repairPlayerList[$playerId] = $playerId;
                }

                Redis()->commitMulti();
            }
            $start += $count;
        }

        foreach ($taskNums as $taskId => $num) {
            echo $taskId, ",", $num, PHP_EOL;
        }

        $this->repairTask($repairPlayerList);

        echo "OK";
    }

    private function repairTask($repairPlayerList) {
        $nowTime = tt_time();
        foreach ($repairPlayerList as $playerId) {
            $lineupTypeInfo = Redis('Lineup')->getPlayerLineupTypeInfo($playerId, Model_User_Lineup::LINEUP_TYPE_SEASON, Model_User_Lineup::LINEUP_SUBTYPE_COMMON, ['lineup_id']);
            if ($lineupTypeInfo['lineup_id']) {
                $playerLineupInfo = Redis('Lineup')->getLineupInfo($lineupTypeInfo['lineup_id'], ['max_ability']);
                M('Common_Tracer')->activity([
                    Constant_Param::ACTIVITY_PLAYER_ABILITY => $playerLineupInfo['max_ability'],
                ], $playerId, $nowTime, [
                    Constant_Param::ACTIVITY_PLAYER_ABILITY => Model_User_Lineup::LINEUP_TYPE_SEASON,
                ]);
                Redis()->commitMulti();
            }
        }
    }

    /**
     * @return void
     */
    public function mainTaskActivity() {
        $nowTime = tt_time();
        $minTime = strtotime('2023-10-02');
        $maxTime = strtotime('2023-10-02 11:46:00');
        $start = 0;
        $count = 1000;

        while(true) {
            $list = Dao('Game_SeasonTeam')->query('join_time between ? and ?', [$minTime, $maxTime], 'player_id, level', 'id asc', $start, $count);
            if (!$list) {
                break;
            }
            foreach ($list as $row) {
                M('Common_Tracer')->activity([
                    Constant_Param::ACTIVITY_SEASON_JOIN_TIMES => 1,
                    Constant_Param::ACTIVITY_TRIGGER_PLAYER_SEASON_LEVEL => 1,
                ], $row['player_id'], $nowTime, [
                    Constant_Param::ACTIVITY_SEASON_JOIN_TIMES => Model_User_Season::COMMON_TYPE,
                    Constant_Param::ACTIVITY_TRIGGER_PLAYER_SEASON_LEVEL => $row['level'],
                ]);
                Redis()->commitMulti();
            }
            $start += $count;
            echo '.';
        }

        $start = 0;
        while(true) {
            $list = Dao('Log_Trace')->query('`type` = ? and create_time between ? and ?', [Model_Common_Tracer::STAGE_FIGHT, $minTime, $maxTime], 'player_id, refer, arg_1', 'id asc', $start, $count);
            if (!$list) {
                break;
            }
            foreach ($list as $row) {
                M('Common_Tracer')->activity([
                    Constant_Param::ACTIVITY_STAGE_FIGHT_TIMES => 1,
                ], $row['player_id'], $nowTime);

                if ($row['arg_1']) {
                    M('Common_Tracer')->activity([
                        Constant_Param::ACTIVITY_STAGE_REFER => 1,
                    ], $row['player_id'], $nowTime, [
                        Constant_Param::ACTIVITY_STAGE_REFER => $row['refer'],
                    ]);
                }
                Redis()->commitMulti();
            }
            $start += $count;
            echo '.';
        }

        $this->payActivity();
        echo PHP_EOL, "OK", PHP_EOL;
    }

    public function payActivity() {
        $nowTime = tt_time();
        $minTime = strtotime('2023-10-02 00:52:36');
        $maxTime = strtotime('2023-10-02 11:46:00');
        $start = 0;
        $count = 1000;

        while(true) {
            $list = Dao('Game_Payment')->query('status = ? and delivery_time between ? and ?', [1, $minTime, $maxTime], 'player_id, total_fee', 'id asc', $start, $count);
            if (!$list) {
                break;
            }
            foreach ($list as $row) {
                $glamourAmount = (int)($row['total_fee'] * 10);
                M('Common_Tracer')->activity(array(
                    Constant_Param::ACTIVITY_TOTAL_PAY => $glamourAmount,
                    Constant_Param::ACTIVITY_ONE_PAY => $glamourAmount,
                    Constant_Param::ACTIVITY_DAY_RECHARGE_TIMES => $glamourAmount,
                    Constant_Param::ACTIVITY_FIRST_PAY => $glamourAmount,
                ), $row['player_id'], $nowTime);
                Redis()->commitMulti();
            }
            $start += $count;
            echo '.';
        }
    }

    /**
     * 戒指修复
     * @return void
     */
    public function honorRing() {
        $start = 0;
        $count = 1000;
        while(true) {
            $list = Dao('Game_PlayerHonorCards')->query('type = ?', [20], 'player_cards_id, type, player_id', 'id asc', $start, $count);
            if (!$list) {
                break;
            }

            foreach ($list as $row) {
                $player = Redis('Player')->getPlayerById($row['player_id'], ['team_id', 'expire_time']);
                Redis('Honor')->setPlayerHonorCardsInfo($row['player_cards_id'], $row['type'], ['team_id' => $player['team_id']], $player['expire_time']);
                Redis()->commitMulti();
            }
            $start += $count;
            echo '.';
        }
        echo PHP_EOL, "OK", PHP_EOL;
    }
    
    /**
     * 第一次大服拆成滚服
     * @return void
     */
    public function firstServer() {
        $serverList = Static_Data::getOpenServerList();
        if (empty($serverList)) {
            echo "服务器列表不存在", PHP_EOL;
            return;
        }
        $serverInfo = end($serverList);
        $serverId = $serverInfo['id'];

        $renameKeys = [
            'player_name_list'     => 'player_name_list:' . $serverId,
            'society_ability_list' => 'society_ability_list:' . $serverId,
            'society_level_list'   => 'society_level_list:' . $serverId,
            'society_name_list'    => 'society_name_list:' . $serverId,
        ];

        //段位战力
        $levelList = Static_Data::getSeasonLevelList();
        $levelList[0] = 0;//总榜
        foreach ($levelList as $levelId) {
            $oldRankKey = tt_create_rkey(['rank_show_data_collection', Model_User_Rank::TYPE_LEVEL_ABILITY, $levelId]);
            $newRankKey = tt_create_rkey(['rank_show_data_collection', $serverId, Model_User_Rank::TYPE_LEVEL_ABILITY, $levelId]);
            $renameKeys[$oldRankKey] = $newRankKey;
            $oldRankKey = tt_create_rkey(['player_ability_list_by_level', $levelId]);
            $newRankKey = tt_create_rkey(['player_ability_list_by_level', $serverId, $levelId]);
            $renameKeys[$oldRankKey] = $newRankKey;

        }

        //球队战力
        $teamList = Static_Data::getTeamList();
        $teamList[] = 0;//总榜
        foreach ($teamList as $teamId) {
            $oldRankKey = tt_create_rkey(['rank_show_data_collection', Model_User_Rank::TYPE_TEAM_ABILITY, $teamId]);
            $newRankKey = tt_create_rkey(['rank_show_data_collection', $serverId, Model_User_Rank::TYPE_TEAM_ABILITY, $teamId]);
            $renameKeys[$oldRankKey] = $newRankKey;
            $oldRankKey = tt_create_rkey(['player_ability_list_by_team', $teamId]);
            $newRankKey = tt_create_rkey(['player_ability_list_by_team', $serverId, $teamId]);
            $renameKeys[$oldRankKey] = $newRankKey;

        }
        //成就榜
        $achievementTypeList = Model_User_Achievement::TYPE_CAREER_ACHIEVEMENT_LIST;
        $achievementTypeList[] = 0;//总榜
        foreach ($achievementTypeList as $type) {
            $oldRankKey = tt_create_rkey(['rank_show_data_collection', Model_User_Rank::TYPE_ACHIEVEMENT_RANKING, $type]);
            $newRankKey = tt_create_rkey(['rank_show_data_collection', $serverId, Model_User_Rank::TYPE_ACHIEVEMENT_RANKING, $type]);
            $renameKeys[$oldRankKey] = $newRankKey;
            $oldRankKey = tt_create_rkey(['player_achievement_list', $type]);
            $newRankKey = tt_create_rkey(['player_achievement_list', $serverId, $type]);
            $renameKeys[$oldRankKey] = $newRankKey;
        }

        //荣耀榜
        $honorTypeList = Model_User_Honor::HONOR_RANK_LIST;
        $honorTypeList[] = 0;
        foreach ($honorTypeList as $type) {
            $oldRankKey = tt_create_rkey(['rank_show_data_collection', Model_User_Rank::TYPE_PLAYER_HONOR_RANKING, $type]);
            $newRankKey = tt_create_rkey(['rank_show_data_collection', $serverId, Model_User_Rank::TYPE_PLAYER_HONOR_RANKING, $type]);
            $renameKeys[$oldRankKey] = $newRankKey;
            $oldRankKey = tt_create_rkey(['player_honor_list', $type]);
            $newRankKey = tt_create_rkey(['player_honor_list', $serverId, $type]);
            $renameKeys[$oldRankKey] = $newRankKey;
            //卡牌荣誉
            $oldRankKey = tt_create_rkey(['rank_show_data_collection', Model_User_Rank::TYPE_PLAYER_CARD_HONOR_RANKING, $type]);
            $newRankKey = tt_create_rkey(['rank_show_data_collection', $serverId, Model_User_Rank::TYPE_PLAYER_CARD_HONOR_RANKING, $type]);
            $renameKeys[$oldRankKey] = $newRankKey;
            $oldRankKey = tt_create_rkey(['player_card_honor_list', $type]);
            $newRankKey = tt_create_rkey(['player_card_honor_list', $serverId, $type]);
            $renameKeys[$oldRankKey] = $newRankKey;
        }

        //竞技-世界boss伤害
        $batchNo = tt_monday_date_format();
        $oldRankKey = tt_create_rkey(['rank_show_data_collection', Model_User_Rank::TYPE_BOSS_FIGHT_SCORE_TANKING, 0]);
        $newRankKey = tt_create_rkey(['rank_show_data_collection', $serverId, Model_User_Rank::TYPE_BOSS_FIGHT_SCORE_TANKING, 0]);
        $renameKeys[$oldRankKey] = $newRankKey;
        $oldRankKey = tt_create_rkey(['boss_fight_score_list', $batchNo]);
        $newRankKey = tt_create_rkey(['boss_fight_score_list', $serverId, $batchNo]);
        $renameKeys[$oldRankKey] = $newRankKey;

        //竞技-个人boss伤害
        $oldRankKey = tt_create_rkey(['rank_show_data_collection', Model_User_Rank::TYPE_BOSS_PERSONAL_FIGHT_SCORE_TANKING, 0]);
        $newRankKey = tt_create_rkey(['rank_show_data_collection', $serverId, Model_User_Rank::TYPE_BOSS_PERSONAL_FIGHT_SCORE_TANKING, 0]);
        $renameKeys[$oldRankKey] = $newRankKey;
        $oldRankKey = tt_create_rkey(['boss_personal_fight_score_list', $batchNo]);
        $newRankKey = tt_create_rkey(['boss_personal_fight_score_list', $serverId, $batchNo]);
        $renameKeys[$oldRankKey] = $newRankKey;

        $solidRedis = RDB(C('SOLID_REDIS'));

        //积分赛阵容战力区间
        $oldBoundaryKey = tt_create_rkey(['player_type_ability_boundary', Model_User_Lineup::LINEUP_TYPE_PVE]);
        $serverMin = (int)$solidRedis->hGet($oldBoundaryKey, "min");
        $serverMax = (int)$solidRedis->hGet($oldBoundaryKey, "max");
        $newBoundaryKey = tt_create_rkey(['player_type_ability_boundary', $serverId, Model_User_Lineup::LINEUP_TYPE_PVE]);
        $renameKeys[$oldBoundaryKey] = $newBoundaryKey;

        $serverMinAbility = tt_round_ability($serverMin);
        for ($checkMin = $serverMinAbility; $checkMin <= $serverMax; $checkMin = $checkMin+ 10){
            $oldRangeKey = tt_create_rkey(['player_type_ability_range', Model_User_Lineup::LINEUP_TYPE_PVE, $checkMin, $checkMin + 9]);
            $newRangeKey = tt_create_rkey(['player_type_ability_range', $serverId, Model_User_Lineup::LINEUP_TYPE_PVE, $checkMin, $checkMin + 9]);
            $renameKeys[$oldRangeKey] = $newRangeKey;
        }
        $period = tt_monday_date_format();
        $seasonPeriods = [$period];
        if (date('N') >= 6) {
            $seasonPeriods[] = tt_monday_date_format(1);
        }

        //赛季段位
        foreach ($seasonPeriods as $seasonPeriod) {
            $oldKey = tt_create_rkey(['level_season_list', $seasonPeriod, Model_User_Season::COMMON_TYPE]);
            $newKey = tt_create_rkey(['level_season_list', $seasonPeriod, Model_User_Season::COMMON_TYPE, $serverId]);
            $renameKeys[$oldKey] = $newKey;
        }

        foreach ($renameKeys as $oldKey => $newKey) {
            $solidRedis->rename($oldKey, $newKey);
            $solidRedis->commitMulti();
        }

        //爬塔
        $oldRankKey = tt_create_rkey(['player_tower_star_list', $batchNo]);
        $newRankKey = tt_create_rkey(['player_tower_star_list', $serverId, $batchNo]);
        $renamePlayerKeys[$oldRankKey] = $newRankKey;

        //商城全服限购
        $shopTypeList = Static_Data::getShopTypeList();
        if($shopTypeList){
            foreach ($shopTypeList as $shopType){
                $oldShopTypeKey = tt_create_rkey(['type_shop_buy', $shopType]);
                $newShopTypeKey = tt_create_rkey(['type_shop_buy', $serverId, $shopType]);
                $renamePlayerKeys[$oldShopTypeKey] = $newShopTypeKey;
            }
        }

        //世界boss列表
        $today = date("Ymd");
        $oldDayBossListKey = tt_create_rkey(['day_boss_list', $today]);
        $newDayBossListKey = tt_create_rkey(['day_boss_list', $serverId , $today]);
        $renamePlayerKeys[$oldDayBossListKey] = $newDayBossListKey;
        //世界boss  本周积分列表
        $oldBossScoreKey = tt_create_rkey(['period_boss_kill_player_list', $period]);
        $newBossScoreKey = tt_create_rkey(['period_boss_kill_player_list', $serverId , $period]);
        $renamePlayerKeys[$oldBossScoreKey] = $newBossScoreKey;
        
        //积分赛今日
        $today = date("Ymd");
        $oldDayPveKey = tt_create_rkey(['pve_match_period_day_rank', $today]);
        $newDayPveKey = tt_create_rkey(['pve_match_period_day_rank', $serverId , $today]);
        $renamePlayerKeys[$oldDayPveKey] = $newDayPveKey;

        //积分赛本周
        $oldWeekPveKey = tt_create_rkey(['pve_match_period_week_rank', $batchNo]);
        $newWeekPveKey = tt_create_rkey(['pve_match_period_week_rank', $serverId , $batchNo]);
        $renamePlayerKeys[$oldWeekPveKey] = $newWeekPveKey;

        $redis = RDB(C('REDIS'));
        foreach ($renamePlayerKeys as $oldKey => $newKey) {
            $redis->rename($oldKey, $newKey);
            $redis->commitMulti();
        }
        $start = 0;
        $count = 1000;
        $id = 0;
        while (true) {
            $list = Dao('Game_Player')->query('id > ? and server_id = ?', [$id, 0], 'id, user_code', 'id asc', $start, $count);
            if (!$list) {
                break;
            }

            foreach ($list as $row) {
                $playerId = $row['id'];
                $userCode = HASHIDS()->encodeNum($playerId);
                Redis('Player')->save($playerId, ['server_id' => $serverId, 'user_code' => $userCode]);
                Redis('Player')->setServerUserCode($serverId, $row['user_code'], ['players' => $row['id']]);
                $solidRedis->rename('user_code:'.$row['user_code'], 'user_code:'.$userCode);
                Redis()->commitMulti();
                $id = $playerId;
            }
            echo '.';
        }
        Dao('Game_Player')->executeSql("UPDATE `player_payment_order` SET `server_id` = ? WHERE server_id = ?", [$serverId, 0]);

        echo PHP_EOL, "OK", PHP_EOL;
    }

    /**
     * [delStadium 球馆广告位签约数据删除]
     * @Author: Lvzhaoxing
     * @Time: 2023/10/23   13:35
     */
    public function delStadium()
    {
        $redis = RDB(C('REDIS'));
        //原签约广告数据
        $list = Dao('Game_PlayerStadiumAdvertiser')->query();
        foreach ($list as $info) {
            $key = tt_create_rkey(['player_stadium_advertiser', $info['player_id'], $info['stadium_area_id'], $info['advertiser_id']]);
            $redis->delete($key);

            //原签约广告位广告集合
            $key = tt_create_rkey(['player_siging_stadium_advertiser_ad_list', $info['player_id'], $info['stadium_area_id']]);
            $redis->delete($key);
        }

        //原广告位的广告商
        $sql = 'select * from player_stadium_tmp_advertiser';
        $list = Dao('Game_Player')->querySql($sql);
        foreach ($list as $adInfo){
            $key = tt_create_rkey(['player_stadium_tmp_advertiser', $adInfo['player_id'], $adInfo['stadium_area_id'], $adInfo['period'], $adInfo['advertiser_id']]);
            $redis->delete($key);

            //原广告位广告有效期集合
            $key = tt_create_rkey(['player_area_adid_valid_time_list', $adInfo['player_id'], $adInfo['stadium_area_id'], $adInfo['period']]);
            $redis->delete($key);
        }
        Redis()->commitMulti();
        echo "OK";
    }

    /**
     * 新手奖励补发
     * @return bool
     */
    public function newComerReward() {
        $lockKey = tt_create_rkey(array('LOCK:NEW_COMER_REWARD', date("Ymd")));
        if (!$this->addLock($lockKey, 86400, false)) {
            return false;
        }

        $detailIdRewardList = [
            23866 => 211,
            23867 => 212,
            23868 => 211,
            23869 => 212,
            23870 => 211,
            23871 => 212,
            23872 => 211,
            23873 => 212,
            23874 => 213,
        ];
        $minRewardTime = strtotime('2023-10-24 12:00:01');
        $pageSize = 1000;

        foreach ($detailIdRewardList as $detailId => $messageId) {
            echo $detailId, PHP_EOL;
            $staticMessage = Static_Data::getMessageById($messageId);
            $start = 0;
            while (true) {
                $list = Dao('Game_PlayerActivity')->query('activity_detail_id = ? and reward_time > ? and reward_time < ?', [$detailId, 0, $minRewardTime], 'player_id', 'id asc', $start, $pageSize);
                if (!$list) {
                    break;
                }

                foreach ($list as $row) {
                    M('User_Message')->setPlayerId($row['player_id'])->createPlayerMessage($staticMessage);
                    Redis()->commitMulti();
                }
                $start += $pageSize;
                echo '.';
            }
            echo PHP_EOL;
        }

        $messageIdList = [
            728 => 211,
            729 => 212,
            730 => 211,
            731 => 212,
            732 => 211,
            733 => 212,
            734 => 211,
            735 => 212,
            736 => 213,
        ];
        foreach ($messageIdList as $oldMessageId => $messageId) {
            echo $detailId, PHP_EOL;
            $staticMessage = Static_Data::getMessageById($messageId);
            $start = 0;
            while (true) {
                $list = Dao('Game_PlayerMessage')->query('message_id = ? and reward_time > ? and reward_time < ?', [$oldMessageId, 0, $minRewardTime], 'player_id', 'id asc', $start, $pageSize);
                if (!$list) {
                    break;
                }

                foreach ($list as $row) {
                    M('User_Message')->setPlayerId($row['player_id'])->createPlayerMessage($staticMessage);
                    Redis()->commitMulti();
                }
                $start += $pageSize;
                echo '.';
            }
            echo PHP_EOL;
        }

        echo "OK", PHP_EOL;
        return true;
    }

    /**
     * [messageFlag 邮件系统红点修复脚本]
     * @Author: Lvzhaoxing
     * @Time: 2023/11/3   11:13
     */
    public function messageFlag(){
        $serverTime = Redis('Flag')->getServerFlagInfo('message');
        if(!empty($serverTime)){
            $serverList = Static_Data::getOpenServerList();
            foreach ($serverList as $serverRow){
                Redis('Flag')->setServerSystemFlagInfo($serverRow['id'], 'message', $serverTime);
            }
            Redis()->commitMulti();
        }
        echo "OK", PHP_EOL;
        return true;
    }

    public function saveMatchCard(){
        exit;
    }

    /**
     * [stadiumRoomBuild 修复历史玩家默认建造更衣室]
     * @Author: Lvzhaoxing
     * @Time: 2023/11/17   14:47
     */
    public function stadiumRoomBuild(){
        $areaInfo = M('User_Stadium')->getStadiumArea(Model_User_Stadium::FACILITIES, 3);
        if(empty($areaInfo)){
            echo "FAIL", PHP_EOL;
            return true;
        }
        $now = tt_time();
        $areaInfo = $areaInfo[0];
        $start = 0;
        $count = 1000;
        while (true) {
            $list = Dao('Game_PlayerStadium')->query('',[],'id', '', $start, $count);
            if (empty($list)) {
                break;
            }
            foreach ($list as $row) {
                $playerId = $row['id'];
                M('User_Player')->setPlayerId($playerId);
                $filed = [
                    'start_time' => $now,
                    'end_time' => $now,//初始构建直接完成
                    'level' => $areaInfo['build_level'],//建造等级
                    'status' => 0,//正常建造
                ];
                Redis('PlayerStadium')->setPlayerStadiumBuildIDLevelList($this->uid, $areaInfo['id'], $areaInfo['build_level'], $this->playerExpireTime);
            }
            Redis()->commitMulti();
            $start += $count;
            echo '.';
        }
        echo PHP_EOL;
        return true;
    }

    /**
     * [stadiumRoomBuildRev 修复历史玩家默认建造更衣室]
     * @Author: Lvzhaoxing
     * @Time: 2023/11/17   14:47
     */
    public function stadiumRoomBuildRev(){
        $areaInfo = M('User_Stadium')->getStadiumArea(Model_User_Stadium::FACILITIES, 3);
        if(empty($areaInfo)){
            echo "FAIL", PHP_EOL;
            return true;
        }
        $now = tt_time();
        $areaInfo = $areaInfo[0];
        $start = 0;
        $count = 1000;
        while (true) {
            $list = Dao('Game_PlayerStadium')->query('',[],'id', '', $start, $count);
            if (empty($list)) {
                break;
            }
            foreach ($list as $row) {
                $playerId = $row['id'];
                M('User_Player')->setPlayerId($playerId);
                $filed = [
                    'start_time' => $now,
                    'end_time' => $now,//初始构建直接完成
                    'level' => $areaInfo['build_level'],//建造等级
                    'status' => 0,//正常建造
                ];
                Redis('PlayerStadium')->setPlayerStadiumBuild($this->uid, $areaInfo['id'], $filed, $this->playerExpireTime);
                Redis('PlayerStadium')->setPlayerStadiumBuildIDList($this->uid, 3, $areaInfo['id'], $filed['end_time'], $this->playerExpireTime);
            }
            Redis()->commitMulti();
            $start += $count;
            echo '.';
        }
        echo PHP_EOL;
        return true;
    }

    /**
     * @desc 卡册任务红点触发
     */
    public function cardBookTask(){
        $start = 0;
        $count = 1000;

        while (true) {
            $list = Dao('Game_PlayerCards')->querySql("SELECT DISTINCT(player_id) AS player_id FROM player_cards WHERE card_id >=1000000 AND card_id<=1000029 LIMIT {$start}, {$count}");
            if (empty($list)) {
                break;
            }
            foreach ($list as $row) {
                $playerId = $row['player_id'];
                M('User_Player')->setPlayerId($playerId);
                M('User_Flag')->triggerFlag($playerId, 'cardBook');
                Redis()->commitMulti();
            }
            $start += $count;
            echo '.';
        }
    }

    /**
     * 每日重置改为跟着活动
     */
    public function repairActivityTeamDefense() {
        $start = 0;
        $count = 1000;
        $date = date('Ymd');
        $expireTime = 86400 * 7;
        while (true) {
            $list = Dao('Game_PlayerActivityTeamDefenseChallengeInfo')->query('',[],'*', 'id asc', $start, $count);
            if (empty($list)) {
                break;
            }
            foreach ($list as $row) {
                $playerId = $row['player_id'];
                M('User_Player')->setPlayerId($playerId);
                unset($row['date']);
                Redis('ActivityTeamDefense')->reloadPlayerChallengeDateInfo($row['activity_id'], $row['batch_no'], $row, $row['player_id'], $this->playerExpireTime);
                Redis('ActivityTeamDefense')->addPlayerDateBuyNum($row['activity_id'], $row['batch_no'], $date, $row['buy_num'], $row['player_id'], $expireTime);
                Redis()->commitMulti();
            }
            $start += $count;
            echo '.';
        }
    }

    /**
     * [stadiumRemTv 删除球馆转播创建]
     * @Author: Lvzhaoxing
     * @Time: 2023/11/17   14:47
     */
    public function stadiumRemTv(){
        $areaInfo = M('User_Stadium')->getStadiumArea(Model_User_Stadium::COURTSHIP, 2);
        if(empty($areaInfo)){
            echo "FAIL", PHP_EOL;
            return true;
        }
        $now = tt_time();
        $areaInfo = $areaInfo[0];
        $start = 0;
        $count = 1000;
        $redis = RDB(C('REDIS'));
        while (true) {
            $list = Dao('Game_PlayerStadium')->query('',[],'id', '', $start, $count);
            if (empty($list)) {
                break;
            }
            foreach ($list as $row) {
                $playerId = $row['id'];
                //转播创建key
                $buildKkey = tt_create_rkey(['player_stadium_build', $playerId, 44]);
                $redis->delete($buildKkey);
                $buildKkey = tt_create_rkey(['player_stadium_build', $playerId, 45]);
                $redis->delete($buildKkey);
                $buildKkey = tt_create_rkey(['player_stadium_build', $playerId, 46]);
                $redis->delete($buildKkey);
                //建造区域key
                $areaIdKey = tt_create_rkey(['player_stadium_area_id_list', $playerId, 5]);
                $redis->zRem($areaIdKey, '44');
                $redis->zRem($areaIdKey, '45');
                $redis->zRem($areaIdKey, '46');
                //建造区域时间key
                $areaTimeKey = tt_create_rkey(['player_stadium_area_id_level_list', $playerId]);
                $redis->zRem($areaTimeKey, '44');
                $redis->zRem($areaTimeKey, '45');
                $redis->zRem($areaTimeKey, '46');
            }
            Redis()->commitMulti();
            $start += $count;
            echo '.';
        }
	Dao('Game_PlayerStadium')->executeSql("delete from player_stadium_build where stadium_area_id in (44,45,46)");
        echo PHP_EOL;
        return true;
    }

    /**
     * @return void
     * @throws Exception
     */
    public function seasonLinkMatchType() {
        $nowTime = tt_time();
        $hour = date('YmdH', $nowTime);
        $lastHour = date('YmdH', $nowTime - 3600);
        $yesterday = $nowTime - 86400;
        $serverList = Static_Data::getOpenServerList();
        $redis = RDB(C('SOLID_REDIS'));
        $matchType = Model_User_Fight::FIGHT_TYPE_SEASON;
        $matchList = [];
        $dates = [date('Ymd', $nowTime), $hour, $lastHour, date('Ymd', $yesterday)];
        foreach ($dates as $date) {
            foreach ($serverList as $serverInfo) {
                $key = tt_create_rkey(['season_link:date_heat_match_rank_list', $serverInfo['id'], $date]);
                $matchIds = $redis->zRevRange($key, 0, -1);
                foreach ($matchIds as $matchId) {
                    $matchList[$matchId][$date] = $date;
                }
                if ($matchIds) {
                    $newKey = tt_create_rkey(['season_link:date_heat_match_rank_list', $serverInfo['id'], $date, $matchType]);
                    $redis->rename($key, $newKey);
                }
            }
            $redis->commitMulti();
        }

        foreach ($matchList as $matchId => $dates) {
            $oldKeys = $newKeys = [];
            $oldKeys[] = tt_create_rkey(['season_link:match', $matchId]);
            $newKeys[] = tt_create_rkey(['season_link:match', $matchType, $matchId]);
            foreach ($dates as $date) {
                $oldKeys[] = tt_create_rkey(['season_link:match', $matchId, $date]);
                $newKeys[] = tt_create_rkey(['season_link:match', $matchType, $matchId, $date]);
            }

            foreach ($oldKeys as $k => $oldKey) {
                $redis->rename($oldKey, $newKeys[$k]);
            }

            $key = tt_create_rkey(['season_link:match_player_heat_rank_list', $matchId]);
            $newKey = tt_create_rkey(['season_link:match_player_heat_rank_list', $matchType, $matchId]);
            $redis->rename($key, $newKey);
            $redis->commitMulti();
        }

        echo "OK", PHP_EOL;
    }


    /**
     * [stadiumFloorBuild 修复历史玩家默认建造地板]
     * @Author: Lvzhaoxing
     * @Time: 2023/11/17   14:47
     */
    public function stadiumFloorBuild(){
        $areaInfo = M('User_Stadium')->getStadiumArea(Model_User_Stadium::FACILITIES, 2);
        if(empty($areaInfo)){
            echo "FAIL", PHP_EOL;
            return true;
        }
        $now = tt_time();
        $areaInfo = $areaInfo[0];
        $start = 0;
        $count = 1000;
        while (true) {
            $list = Dao('Game_PlayerStadium')->query('',[],'id', '', $start, $count);
            if (empty($list)) {
                break;
            }
            foreach ($list as $row) {
                $playerId = $row['id'];
                M('User_Player')->setPlayerId($playerId);
                $filed = [
                    'start_time' => $now,
                    'end_time' => $now,//初始构建直接完成
                    'level' => $areaInfo['build_level'],//建造等级
                    'status' => 0,//正常建造
                ];
                Redis('PlayerStadium')->setPlayerStadiumBuildIDLevelList($this->uid, $areaInfo['id'], $areaInfo['build_level'], $this->playerExpireTime);
                Redis('PlayerStadium')->setPlayerStadiumBuild($this->uid, $areaInfo['id'], $filed, $this->playerExpireTime);
                Redis('PlayerStadium')->setPlayerStadiumBuildIDList($this->uid, 2, $areaInfo['id'], $filed['end_time'], $this->playerExpireTime);
            }
            Redis()->commitMulti();
            $start += $count;
            echo '.';
        }
        //删除静态redis
        $cache = SingletonCore::getSingleton('Static_Redis', C('STATIC_REDIS'));
        $cache->del('stadium_area_level_list');
        $cache->del('stadium_area_level_list:31');
        $level = 1;
        for($i=247;$i<=256; $i++){
            $cache->del("stadium_area_level:$i");
            $cache->del("stadium_area_level:31:$level");
            $level++;
        }
        echo PHP_EOL;
        return true;
    }

    /**
     * @desc 成就等级(新增等级后需要修复)
     * @throws Exception
     */
    public function achievementLevel(){

        /** @var Model_Redis_Achievement $redisAchievement */
        $redisAchievement = Redis('Achievement');

        /** @var Model_User_Achievement $achievementMdl */
        $achievementMdl = M("User_Achievement");

        $limit = 500;

        $lastId = 0;

        while(true) {
            $list = Dao('Game_PlayerAchievementLevel')->querySql('SELECT id,player_id,`type` FROM player_achievement_level WHERE id >'.$lastId.' AND `level` = 40 ORDER BY id ASC limit '.$limit);

            if (empty($list)) {
                echo 'finish';
                break;
            }

            foreach ($list as $row) {
                if (empty($row['player_id'])){
                    continue;
                }

                $playerId   = $row['player_id'];
                $type       = $row['type'];

                M('User_Player')->setPlayerId($playerId);

                //获取玩家成就等级信息
                $levelInfo = $redisAchievement->getPlayerAchievementLevelInfo($playerId, $type);

                $levelInfo['level']                = !empty($levelInfo['level']) ? $levelInfo['level'] : 0;
                $levelInfo['achievement_num']      = !empty($levelInfo['achievement_num']) ? $levelInfo['achievement_num'] : 0;

                if (!empty($levelInfo['achievement_num'])){
                    $newLevel = $achievementMdl->getAchievementLevel($type, $levelInfo['achievement_num']);
                    if ($newLevel != $levelInfo['level']){
                        //设置玩家成就等级信息
                        $redisAchievement->setPlayerAchievementLevelInfo($playerId, $type, array('level' => $newLevel), $this->playerExpireTime);

                        //更新成就等级红点
                        M('User_Flag')->triggerFlag($playerId, 'achievementLevel', [
                            'type' => $type
                        ]);

                        Redis()->commitMulti();
                    }
                }

                $lastId = $row['id'];
                echo $lastId."--";
            }

            echo ".";
        }
    }

    public function activityLineup() {
        $start = 0;
        $pageSize = 1000;
        $poss = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10];
        while (true) {
            $list = Dao('Game_PlayerLineup')->query('type = ?', [6], 'id, player_id', 'id asc', $start, $pageSize);
            if (!$list) {
                break;
            }

            foreach ($list as $row) {
                $lineupId = $row['id'];
                $lineupCardsInfos = Redis('Lineup')->getLineupCardsInfos($lineupId, $poss, ['cards_id']);
                foreach ($lineupCardsInfos as $lineupCardsInfo) {
                    $this->setPlayerId($row['player_id']);
                    $lineupIdList = Redis('Lineup')->getPlayerCardsLineupList($row['player_id'], $lineupCardsInfo['cards_id']);
                    if(isset($lineupIdList[$lineupId])){
                        unset($lineupIdList[$lineupId]);
                        if (empty($lineupIdList)) {
                            Redis('Lineup')->delPlayerCardsLineupList($row['player_id'], $lineupCardsInfo['cards_id']);
                        } else {
                            Redis('Lineup')->setPlayerCardsLineupList($row['player_id'], $lineupCardsInfo['cards_id'], $lineupIdList, $this->playerExpireTime);
                        }
                        Redis()->commitMulti();
                    }
                }
            }
            $start += $pageSize;
            echo '.';
        }
        echo PHP_EOL;
    }

    /**
     * 教练活动阵容卡牌占用
     * @param $types
     * @return void
     */
    public function activityCoachLineup($types) {
        $start = 0;
        $pageSize = 1000;
        $poss = [1, 2, 3, 4, 5];
        while (true) {
            $list = Dao('Game_PlayerLineup')->query('type in( '. $types .')', [], 'id, player_id', 'id asc', $start, $pageSize);
            if (!$list) {
                break;
            }

            foreach ($list as $row) {
                $lineupId = $row['id'];
                $lineupCardsInfos = Redis('CoachLineup')->getLineupCardsInfos($lineupId, $poss, ['cards_id']);
                $this->setPlayerId($row['player_id']);
                foreach ($lineupCardsInfos as $lineupCardsInfo) {
                    $lineupIdList = Redis('CoachLineup')->getPlayerCardsLineupList($row['player_id'], $lineupCardsInfo['cards_id']);
                    if(isset($lineupIdList[$lineupId])){
                        unset($lineupIdList[$lineupId]);
                        if (empty($lineupIdList)) {
                            Redis('CoachLineup')->delPlayerCardsLineupList($row['player_id'], $lineupCardsInfo['cards_id']);
                        } else {
                            Redis('CoachLineup')->setPlayerCardsLineupList($row['player_id'], $lineupCardsInfo['cards_id'], $lineupIdList, $this->playerExpireTime);
                        }
                        Redis()->commitMulti();
                    }
                }
            }
            $start += $pageSize;
            echo '.';
        }
        echo PHP_EOL;
    }

    /**
     * [stadiumFloor 获得的球队图标转成获得地板(只有赛季的)]
     * @Author: Lvzhaoxing
     * @Time: 2023/12/26   17:26
     */
    public function stadiumFloor(){
        $start = 0;
        $pageSize = 1000;
        while (true) {
            $list = Dao('Game_PlayerTeamIconDetail')->query('', [], 'player_id,team_id,create_time', 'id asc', $start, $pageSize);
            if (!$list) {
                break;
            }
            foreach ($list as $row) {
                $this->setPlayerId($row['player_id']);
                $floorRow = Dao('Static_StadiumFloor')->find('type=? and team_id=?', [1, $row['team_id']]);
                if(!empty($floorRow)){
                    $playerInfo = M('User_Player')->getPlayerInfo(['team_id']);
                    if(!empty($playerInfo['team_id'])){
                        Redis('PlayerStadium')->setPlayerStadium($this->uid, ['use_floor_id'=>$floorRow['id']], $this->playerExpireTime);
                    }
                    Redis('PlayerStadium')->setPlayerStadiumFloorInfo($this->uid, $floorRow['id'], ['create_time'=>$row['create_time']], $this->playerExpireTime);
                }
            }
            Redis()->commitMulti();
            $start += $pageSize;
            echo '.';
        }
        echo PHP_EOL;
    }


    /**
     * 赛季matchId改为有序集合，根据比赛开始时间
     * @throws Exception
     */
    public function repairSeasonMatch() {
        $expireTime = 86400 * (7 * 2 + 2);
        $staticMatchList = Static_Data::getMatchList();

        $staticMatchIds = array_keys($staticMatchList);

        $period = tt_monday_date_format();
        //取当前期次所有盟
        $seasonIds = Redis('Season')->getSeasonList($period);
        foreach ($seasonIds as $seasonId) {
            //当前盟所有比赛ID
            $matchList = Redis('Season')->getMatchList($seasonId, $staticMatchIds);
            $matchIds = array_values($matchList);
            $matches = Redis('Match')->getMatchList($matchIds, ['status', 'start_time', 'report_id']);
            $matchStatusList = array();
            foreach ($matches as $mIdx => $matchInfo) {
                $matchStatusList[$matchInfo['status']][$matchIds[$mIdx]] = $matchInfo['start_time'];
                if($matchInfo['status'] == 1 && $matchInfo['report_id']) {
                    Redis('Match')->setMatchInfo($matchIds[$mIdx], ['report_id' => 0]);
                    Redis()->commitMulti();
                }
            }

            if(!empty($matchStatusList)) {
                foreach ($matchStatusList as $status => $matchTimeList) {
                    //添加赛季比赛状态时间列表
                    Redis('Season')->setMatchStatusList($seasonId, $status, $matchTimeList, $expireTime);
                    Redis()->commitMulti();
                }
            }
            echo '.';
        }
        echo "OK", PHP_EOL;
    }

    /**
     * 下场比赛
     */
    public function seasonNextMatch() {
        $expireTime = 86400 * (7 * 2 + 2);
        $period = tt_monday_date_format();
        //取当前期次所有盟
        $seasonIds = Redis('Season')->getSeasonList($period);
        foreach ($seasonIds as $seasonId) {
            //当前盟所有未打的比赛ID
            $matchIds = Redis('Season')->getMatchStatusList($seasonId, 1, 0, -1);
            $matches = Redis('Match')->getMatchList($matchIds, ['host_id', 'guest_id', 'start_time']);
            $teamNextMatches = $teamMatches = [];
            foreach ($matches as $idx => $matchInfo) {
                foreach ([$matchInfo['host_id'], $matchInfo['guest_id']] as $seasonTeamId) {
                    if (!isset($teamNextMatches[$seasonTeamId])) {
                        $teamNextMatches[$seasonTeamId] = $matchInfo['start_time'];
                    }
                    $teamMatches[$seasonTeamId][$matchIds[$idx]] = $matchInfo['start_time'];
                }
            }

            foreach ($teamMatches as $seasonTeamId => $matchTimes) {
                Redis('Season')->setTeamMatchList($seasonTeamId, $matchTimes, $expireTime);
                Redis()->commitMulti();
            }

            foreach ($teamNextMatches as $seasonTeamId => $nextMatchTime){
                Redis('Season')->setSeasonTeamInfo($seasonTeamId, ['match_time' => $nextMatchTime]);
                Redis()->commitMulti();
            }

            echo '.';
        }
        echo "OK", PHP_EOL;
    }

    /**
     * 修复充值天数活动
     * 今天充值+1
     */
    public function paymentDays(){
        $start = 0;
        $pageSize = 1000;
        $today = date("Ymd");
        $startTime = strtotime($today);
        $nowTime = tt_time();
        while (true) {
            $list = Dao('Game_PlayerPaymentOrder')->query('create_time >= ? and status > ?', [$startTime, 0], 'DISTINCT(player_id) AS player_id', 'id asc', $start, $pageSize);
            if (!$list) {
                break;
            }
            foreach ($list as $row) {
                Redis()->clear();
                $this->setPlayerId($row['player_id']);
                //充值活动
                M('Common_Tracer')->activity(array(
                    Constant_Param::ACTIVITY_RECHARGE_DAY_TIMES => 1,
                ), $row['player_id'], $nowTime);
                Redis()->commitMulti();
            }
            echo '.';
            $start += $pageSize;
        }
        echo "OK", PHP_EOL;
    }

    /**
     * [stadiumRevenue 修复球馆收益]
     */
    public function stadiumRevenue(){
        $startTime = strtotime('2024-01-15');
        $endTime = strtotime('2024-01-15 23:59:59');
        $expireTime = 86400 * (7 * 2 + 2);
        $staticMatchList = Static_Data::getMatchList();
        $staticMatchIds = array_keys($staticMatchList);
        $period = tt_monday_date_format();
        //取当前期次所有盟
        $seasonIds = Redis('Season')->getSeasonList($period);
        foreach ($seasonIds as $seasonId) {
            //当前盟所有比赛ID
            $matchList = Redis('Season')->getMatchList($seasonId, $staticMatchIds);
            $matchIds = array_values($matchList);
            $matches = Redis('Match')->getMatchList($matchIds, ['host_player_id', 'stadium_price', 'stadium_seat_num', 'status', 'start_time']);
            foreach ($matches as $mIdx => $matchInfo) {
                if(!empty($matchInfo['host_player_id']) && $matchInfo['start_time'] > $startTime && $matchInfo['start_time'] < $endTime && $matchInfo['status'] == 3){//0-18点
                    $stadiumRevenueResult = M('User_Stadium')->setPlayerId($matchInfo['host_player_id'])->stadiumRevenue($period, [
                        'price' => $matchInfo['stadium_price'],
                        'real_seat_num' => $matchInfo['stadium_seat_num'],
                        ]);
                    $data = [
                        'revenue' => (int)$stadiumRevenueResult['revenue'],//本次收益
                        'stadium_host_tv_price' => (int)($stadiumRevenueResult['tv_revenue']),
                    ];
                    Redis('Match')->setMatchInfo($matchIds[$mIdx], $data, $expireTime);
                    Redis()->commitMulti();
                    echo '.';
                }
            }
        }
        echo "OK", PHP_EOL;
    }

    /**
     * @desc 赛季奖励
     */
    public function seasonReward() {
        $start = 0;
        $pageSize = 1000;
        $period = tt_monday_date_format();
        while (true) {
            $list = Dao('Game_SeasonTeam')->query('period = ? and player_id != 0', [$period], 'id, player_id', 'id asc', $start, $pageSize);
            if (!$list) {
                break;
            }
            foreach ($list as $row) {
                Redis()->clear();
                $this->setPlayerId($row['player_id']);
                $seasonTeamInfo = Redis('Season')->getSeasonTeamInfo($row['id'], ['player_win']);
                Redis('Season')->setSeasonReward($period, $row['player_id'], 4, ['num' => $seasonTeamInfo['player_win']], Model_User_Season::EXPIRE_TIME);
                Redis()->commitMulti();
            }
            echo '.';
            $start += $pageSize;
        }
        echo "OK", PHP_EOL;
    }

    /**
     * @desc 修复玩家最近参与赛季数据
     */
    public function seasonPeriod() {
        $start = 0;
        $pageSize = 1000;
        while (true) {
            $querySql = "SELECT  player_id, MAX(period) AS last_fight_period FROM season_team  WHERE  player_id > 0 AND period > 0   AND  (player_win + player_lose) > 0  GROUP BY player_id  ORDER BY id DESC   limit {$start}, {$pageSize}";
            $list = Dao('Game_SeasonTeam')->querySql($querySql);
            if (!$list) {
                break;
            }
            foreach ($list as $row) {
                Redis()->clear();
                $playerInfo = Redis('Player')->getPlayerById($row['player_id'], ['expire_time']);
                Redis('Season')->setPlayerSeasonInfo($row['player_id'], Model_User_Season::COMMON_TYPE,
                    array('last_fight_period' => $row['last_fight_period']), $playerInfo['expire_time']);
                Redis()->commitMulti();
            }
            echo '.';
            $start += $pageSize;
        }
        echo "OK", PHP_EOL;
    }

    /**
     * 改比赛时间
     */
    public function seasonMatch() {
        $teamMatchList = [];
        for($tid = 1; $tid <= 30; $tid++) {
            $matchList = Static_DbData::getTeamMatchList($tid);
            $teamMatchList[$tid] = $matchList;
        }

        $periods = [tt_monday_date_format()];
        if (date('N') >= 6) {
            $periods[] = tt_monday_date_format(1);
        }

        foreach ($periods as $period) {
            $seasonIds = Redis('Season')->getSeasonList($period);
            foreach ($seasonIds as $seasonId) {
                for ($tid = 1; $tid <= 30; $tid++) {
                    Redis('Season')->setStaticTeamMatchList($seasonId, $tid, $teamMatchList[$tid], 86400 * (7 * 2 + 2));
                    Redis()->commitMulti();
                }
                echo ".";
            }
        }

        echo "OK", PHP_EOL;
    }

    /**
     * @desc 修复计数活动返还范特西门票
     */
    public function fantasyReturnItem(){
        $roomIdArr = array(
            606,
            607,
            608,
            609,
            610,
            611,
            612,
            613,
            614,
            615,
            616,
            617,
            640,
            641,
            642,
            643,
            644,
            645,
            646,
            647,
            648,
            649,
            650,
            651,
            652,
            653,
            666,
            667,
            668,
            669,
            670,
            671,
            672,
            673,
            674,
            675,
            676,
            677,
            678,
            679,
            680,
            681,
            682,
            683
        );

        foreach ($roomIdArr as $roomId){
            M('User_FantasyRoom')->fantasyReturnItem($roomId);
        }

        echo 'finish';
    }

    /**
     * @desc 修复线上老的新手7日活动有效期内的类型
     */
    public function newHandNewSevenType() {
        $nowTime = tt_time();

        //范围扩大10天内
        $condTime = $nowTime - 10 * 86400;

        $start = 0;
        $pageSize = 1000;
        while (true) {
            $querySql = "SELECT id,create_time FROM player  WHERE create_time >={$condTime} ORDER BY id DESC limit {$start}, {$pageSize}";
            $list = Dao('Game_Player')->querySql($querySql);
            if (!$list) {
                break;
            }
            foreach ($list as $player) {
                $regTime = (int)$player["create_time"];
                $endTime = strtotime(date("Ymd", $regTime)) + 7 * 86400 - 1;

                if ($endTime >= $nowTime){
                    $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($player['id'], array('new_seven_type'));
                    if (empty($playerExtra['new_seven_type'])){
                        Redis()->clear();
                        $this->setPlayerId($player['id']);
                        //设置新手7日类型
                        Redis('PlayerExtra')->savePlayerExtra($player['id'], ['new_seven_type' => 1], $this->playerExpireTime);
                        Redis()->commitMulti();
                    }
                }
            }
            echo '.';
            $start += $pageSize;
        }
        echo "OK", PHP_EOL;
    }

    /**
     * @param $guideId
     * @return void
     */
    public function resetGuide($guideId) {
        $start = 0;
        $pageSize = 1000;
        while (true) {
            $querySql = "SELECT player_id FROM player_guide WHERE guide_id = ? ORDER BY id DESC limit {$start}, {$pageSize}";
            $list = Dao('Game_Player')->querySql($querySql, $guideId);
            if (!$list) {
                break;
            }
            foreach ($list as $row) {
                M('User_Player')->setPlayerId($row['player_id']);
                Redis('Guide')->setGuide($row['player_id'], $guideId, ['finish_time' => 0], $this->playerExpireTime);
                Redis()->commitMulti();
            }
            echo '.';
            $start += $pageSize;
        }
        echo "OK", PHP_EOL;
    }

    /**
     * 全明星生成模拟比赛
     * @throws Exception
     */
    public function allStarFight() {
        $redis = RDB(C('REDIS'));
        $lineupInfo = $redis->hMGet('all_star_info', ['1', '2']);

        if (empty($lineupInfo[1]) || empty($lineupInfo[2])) {
            echo "阵容还没有写入", PHP_EOL;
            exit;
        }

        $params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ALL_STAR, true);
        list($showInfos, $lineups) = M('User_ActivityAllStar')->getMatchTeamInfos([
            1 => json_decode($lineupInfo['1'], true),
            2 => json_decode($lineupInfo['2'], true),
        ], $params);

        //触发比赛
        $fightResult = M('User_Fight')->fight(Model_User_Fight::FIGHT_TYPE_ACTIVITY_ALL_STAR, 0, $lineups[0], $lineups[1], $showInfos[0], $showInfos[1]);
        echo $fightResult['report_id'], PHP_EOL;
    }

    /**
     * 首充换KEY
     * @return bool
     */
    public function firstPay() {
        $creditType = Constant_Param::RESOURCE_TYPE_DIAMOND;
        list($isOpen, $period, $startTime, $endTime) = M('User_Player')->getFirstPurchaseStatus($creditType);
        if (!$isOpen) {
            return false;
        }

        $redis = RDB();
        $staticCurrencyExchangeList = Static_Data::getCurrencyExchangeTypeList($creditType);
        foreach($staticCurrencyExchangeList as $row){
            $key = tt_create_rkey(['period_first_purchase_player_list', $creditType, $period, $row['id']]);
            $playerIds = $redis->sMembers($key);
            foreach ($playerIds as $playerId) {
                Redis('Payment')->setFirstPurchaseByPeriod($period, $row['id'], $playerId, $creditType, $endTime + 86400 * 15);
                $redis->commitMulti();
            }
        }
        echo "OK", PHP_EOL;
        return true;
    }

    /**
     * 玩家数据过期
     */
    public function expire() {
        $nowTime = tt_time();
        $start = 0;
        $pageSize = 1000;
        while (true) {
            $querySql = "SELECT id FROM player ORDER BY id ASC limit {$start}, {$pageSize}";
            $list = Dao('Game_Player')->querySql($querySql);
            if (!$list) {
                break;
            }
            foreach ($list as $row) {
                Redis('Player')->save($row['id'], ['expire_time' => $nowTime]);
                Redis()->commitMulti();
            }
            echo '.';
            $start += $pageSize;
        }
        echo "OK", PHP_EOL;
    }

    /**
     * 玩家vip数据落地
     */
    public function vip() {
        $start = 0;
        $pageSize = 1000;
        while (true) {
            $querySql = "SELECT id, vip, expire_time FROM player WHERE vip > 0 ORDER BY id ASC limit {$start}, {$pageSize}";
            $list = Dao('Game_Player')->querySql($querySql);
            if (!$list) {
                break;
            }
            foreach ($list as $row) {
                for ($level = 1; $level <= $row['vip']; $level ++){
                    $vipInfo = Redis('Vip')->getPlayerVip($row['id'], $level);
                    Redis('Vip')->setPlayerVip($row['id'], $level, $vipInfo, $row['expire_time']);
                }
                Redis()->commitMulti();
            }
            echo '.';
            $start += $pageSize;
        }
        echo "OK", PHP_EOL;
    }

    /**
     * 玩家商城限购
     * 只统计玩家限购(不含每日 每周限购)
     * 支持重复跑
     */
    public function playerShop() {
        $nowTime = tt_time();
        $shopList = Dao('Static_Shop')->querySql("select  id, end_time from  shop  where player_limit_times > 0");
        foreach ($shopList as $row){
            $shopId = $row['id'];
            $shopExpireSeconds = 0;
            if($row['end_time'] > 0){
                $shopExpireSeconds = $row['end_time'] - $nowTime + 86400 * 7;
            }
            $playerList = Redis('Shop')->getShopPlayerBuy($shopId);
            if($playerList){
                foreach ($playerList as $playerId=>$buyNum){
                    $player = Redis("Player")->getPlayerById($playerId, array('expire_time'));
                    $data = array('buy_num'=>$buyNum);
                    //原样保存数据
                    Redis('Shop')->savePlayerShop($playerId, $shopId, 1 , 0, $data, $player['expire_time']);
                }
                Redis()->commitMulti();
            }
            echo '.';
        }
        echo "OK", PHP_EOL;
    }

    /**
     * 长久不登陆数据未过期的玩家过期
     * @throws Exception
     */
    public function expirePlayer(){
        $nowTime = tt_time();
        //已经过期
        $lastLoginTime = $nowTime - Model_User_Player::EXPIRE_TIME;
        $lasPlayerId = 0;
        while (true) {
            $querySql = "SELECT id, state FROM player WHERE id > {$lasPlayerId}  and online_time <= {$lastLoginTime} and expire_time >= {$nowTime}  ORDER BY id ASC limit 0, 1000";
            $list = Dao('Game_Player')->querySql($querySql);
            if (!$list) {
                break;
            }
            foreach ($list as $row) {
                //防止玩家回归,先让玩家无法登陆
                if ($row['state']) {
                    Redis('Player')->save($row['id'], ['state' => 0]);
                    Redis()->commitMulti();
                }

                //立即过期
                M('User_Player')->setPlayerId($row['id'])->expirePlayer($nowTime);

                //玩家状态恢复正常
                if ($row['state']) {
                    Redis('Player')->save($row['id'], ['state' => 1]);
                }
                Redis()->commitMulti();
                $lasPlayerId = $row['id'];
                echo $lasPlayerId, PHP_EOL;
            }
            Redis()->commitMulti();
            echo '.';
        }
        echo "OK", PHP_EOL;
    }

    /**
     * 修复过期时间设置太长的活跃玩家
     */
    public function longExpirePlayer()
    {
        $nowTime = tt_time();
        $maxExpireTime = $nowTime + Model_User_Player::EXPIRE_TIME;
        //已经过期
        $lastLoginTime = $nowTime - Model_User_Player::EXPIRE_TIME;
        $lasPlayerId = 0;
        while (true) {
            $querySql = "SELECT id, login_time, state FROM player WHERE id > {$lasPlayerId}  and login_time > {$lastLoginTime} and expire_time > {$maxExpireTime}  ORDER BY id ASC limit 0, 1000";
            $list = Dao('Game_Player')->querySql($querySql);
            if (!$list) {
                break;
            }
            foreach ($list as $row) {
                //防止玩家回归,先让玩家无法登陆
                if ($row['state']) {
                    Redis('Player')->save($row['id'], ['state' => 0]);
                    Redis()->commitMulti();
                }

                //缩短过期时间
                M('User_Player')->setPlayerId($row['id'])->expirePlayer($row['login_time'] + Model_User_Player::EXPIRE_TIME);

                //玩家状态恢复正常
                if ($row['state']) {
                    Redis('Player')->save($row['id'], ['state' => 1]);
                }
                Redis()->commitMulti();
                $lasPlayerId = $row['id'];
                echo $lasPlayerId, PHP_EOL;
            }
            Redis()->commitMulti();
            echo '.';
        }
        echo "OK", PHP_EOL;
    }

    /**
     * 指定区服玩家数据立即过期并从数据库重新加载
     */
    public function serverReloadPlayer($serverId){
        $pageSize = 200;
        $id = 0;
        $nowTime = tt_time();
        $lastLoginTime = $nowTime - 86400 * 14;
        while (true) {
            $querySql = "SELECT id, login_time FROM player WHERE id > ? AND server_id = ? AND expire_time > ? ORDER BY id ASC limit 0, {$pageSize}";
            $list = Dao('Game_Player')->querySql($querySql, [$id, $serverId, $nowTime]);
            if (!$list) {
                break;
            }
            foreach ($list as $row) {
                //立即过期
                M('User_Player')->setPlayerId($row['id'])->expirePlayer($nowTime);
                Redis()->commitMulti();

                //数据库reload
                if ($row['login_time'] >= $lastLoginTime) {
                    M('User_Player')->setPlayerId($row['id'])->queueReloadPlayer(2);
                    Redis()->commitMulti();
                }
                $id = $row['id'];
            }
            echo '.';
        }

        echo "OK", PHP_EOL;
    }

    /**
     * 部分玩家数据立即过期并从数据库重新加载
     */
    public function seerReloadPlayer(){
        $nowTime = tt_time();
        $playerList = Redis('Player')->getSeerReloadPlayerList();
        //设置数据过期
        foreach ($playerList as $playerId){
            //立即过期
            M('User_Player')->setPlayerId($playerId)->expirePlayer($nowTime);
            Redis()->commitMulti();
            echo '.';
        }
        //数据库reload
        foreach ($playerList as $playerId){
            M('User_Player')->setPlayerId($playerId)->queueReloadPlayer(2);
            Redis()->commitMulti();
            echo '.';
        }
        echo "OK", PHP_EOL;
    }

    /**
     * 活动阵容数据入库
     * @throws Exception
     */
    public function activityLineupInsetDb() {
        /** @var Model_Redis_Lineup $redisLLineupineup */
        $redis = Redis('Lineup');
        $nowTime = tt_time();
        $serverList = Static_Data::getOpenServerList();
        $playerList = [];
        foreach ($serverList as $serverInfo) {
            //获取活动详情
            $activityList = Static_Data::getTypeActivityList($serverInfo['id'], Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE);
            if (!$activityList) {
                continue;
            }
            if(!empty($activityList)) {
                foreach ($activityList as $staticActivityInfo) {
                    if ($nowTime < $staticActivityInfo['start_time'] || $nowTime > $staticActivityInfo['reward_end_time']) {
                        continue;
                    }
                    $activityId = $staticActivityInfo['id'];
                    $batchNo = date('Ymd', $staticActivityInfo['start_time']);
                    $rankKey = Redis('ActivityTeamDefense')->getRankKey($serverInfo['id'], $activityId, $batchNo, 25);
                    $rankList = Redis('Activity')->zRevRange($rankKey, 0, -1, false);
                    if(empty($rankList)) {
                        continue;
                    }
                    foreach ($rankList as $playerId) {
                        $playerList[$playerId] = $playerId;
                    }
                }
            }
        }

        $staticActivityList = [];
        foreach ($playerList as $playerId) {
            //玩家活动类阵容
            $activityLineupList = $redis->getPlayerActivityLineupList($playerId);
            if(!empty($activityLineupList)) {
                foreach ($activityLineupList as $activityLineupInfo) {
                    if(empty($activityLineupInfo)) {
                        continue;
                    }
                    $info = json_decode($activityLineupInfo, true);
                    if(!isset($staticActivityList[$info['activity_id']])) {
                        $staticActivityList[$info['activity_id']] = Static_Data::getActivityInfo($info['activity_id']);
                    }
                    $activity = $staticActivityList[$info['activity_id']];
                    $isValid = 1;
                    if (empty($activity['state']) || $nowTime >= $activity['reward_end_time']) {
                        $isValid = 0;
                    } else if ($nowTime < $activity['start_time']) {
                        $isValid = 0;
                    }
                    if(empty($isValid)) {
                        continue;
                    }
                    $lineupInfo['lineup_id'] = $info['lineup_id'];
                    M('User_Player')->setPlayerId($playerId);
                    Redis('Lineup')->setPlayerActivityLineupTypeInfo($playerId, $info['activity_id'], $info['batch_no'], $info['lineup_type'], $info['lineup_sub_type'], $lineupInfo, $this->playerExpireTime);
                    Redis()->commitMulti();
                    echo '.';
                }
            }
        }

        echo "OK", PHP_EOL;
    }


    /**
     * 巅峰之路榜单
     */
    public function insertTowerRank() {
        $batchNo = tt_monday_date_format();
        $start = 0;
        $pageSize = 1000;
        while (true) {
            $list = Dao("Game_PlayerTower")->query('batch_no = ?', array($batchNo), 'player_id, star', 'id asc',  $start, $pageSize);;
            if (!$list) {
                break;
            }
            foreach ($list as $row) {
                $playerId = $row['player_id'];
                M('User_Player')->setPlayerId($playerId);
                Redis('Tower')->addPlayerTowerStar($this->serverId, $batchNo, $playerId, (float)$row['star']);
                Redis()->commitMulti();
            }
            echo '.';
            $start += $pageSize;
        }
        echo "OK", PHP_EOL;
    }

    /**
     * [resetPlayerStadium 重置玩家球馆]
     * @Author: Lvzhaoxing
     * @Time: 2024/3/12   14:59
     */
    public function resetPlayerStadium($playerId){
        $redis = RDB(C('REDIS'));
        $lockKey = tt_create_rkey(array('LOCK:RESETPLAYERSTADIUM', $playerId, date("Ymd")));
        if (!$this->addLock($lockKey, 86400, false)) {
            return false;
        }
        $resources = [33,34,35];
        $playerModel = M('User_Player');
        $areaList = Static_Data::getStadiumAreaList(Model_User_Stadium::FACILITIES);
        $exchange = [];//要返还的资源
        $playerInfo = Dao("Game_Player")->findById($playerId);
        if(empty($playerInfo)){
            echo 'not find player:'.$playerId.PHP_EOL;
            exit;
        }
        $playerModel->setPlayerId($playerId);
        foreach ($areaList as $areaRow){
            if($areaRow['type'] == 1){//大屏，需要建造
                //删除建造
                $key = tt_create_rkey([Model_Redis_PlayerStadium::TABLE_PLAYER_STADIUM_BUILD, $playerId, $areaRow['id']]);
                $redis->delete($key);
                //剔除建造等级集合
                $key = tt_create_rkey([Model_Redis_PlayerStadium::PLAYER_STADIUM_AREA_ID_LEVEL_LIST, $playerId]);
                $playerBuildLevel = Redis('PlayerStadium')->getPlayerStadiumBuildIdLevelScore($playerId, $areaRow['id']);
                if(!empty($playerBuildLevel)){
                    for($level=(int)$playerBuildLevel; $level>0; $level--){
                        //计算建造时的消耗
                        $areaLevelRow = Static_Data::getStadiumAreaLevelInfo($areaRow['id'], $level);
                        if(!empty($areaLevelRow['gem_cost'])){//宝石
                            tt_reward_to_exchange([[Constant_Param::RESOURCE_TYPE_DIAMOND, 0, (int)$areaLevelRow['gem_cost']]], $exchange);
                        }
                        if(!empty($areaLevelRow['gold_cost'])){//金币
                            tt_reward_to_exchange([[Constant_Param::RESOURCE_TYPE_GOLD, 0, (int)$areaLevelRow['gold_cost']]], $exchange);
                        }
                    }
                    $redis->zRem($key, $areaRow['id']);
                }
                //资源进度
                foreach ($resources as $resource){
                    $progressList = Dao('Game_PlayerStadiumProgress')->query('player_id=? and stadium_area_id=? and resource=?', [$playerId, $areaRow['id'], $resource]);
                    foreach ($progressList as $progressInfo){
                        //返还进度资源
                        tt_reward_to_exchange([[$progressInfo['resource'], 0, (int)$progressInfo['progress']]], $exchange);
                        //删除进度
                        $key = tt_create_rkey([Model_Redis_PlayerStadium::TABLE_PLAYER_STADIUM_PROGRESS, $playerId, $areaRow['id'], $progressInfo['level'], $resource]);
                        $redis->delete($key);
                        //删除db进度
                        Dao('Game_PlayerStadiumProgress')->executeSql("delete from player_stadium_progress where id=?", [$progressInfo['id']]);
                    }
                }
                //删除建造db
                Dao('Game_PlayerStadiumBuild')->executeSql("delete from player_stadium_build where player_id=? and stadium_area_id=?", [$playerId, $areaRow['id']]);
            }else if($areaRow['type'] == 3){//更衣室，不需要建造
                //删除建造
                $key = tt_create_rkey([Model_Redis_PlayerStadium::TABLE_PLAYER_STADIUM_BUILD, $playerId, $areaRow['id']]);
                $redis->delete($key);
                //剔除建造等级集合
                $key = tt_create_rkey([Model_Redis_PlayerStadium::PLAYER_STADIUM_AREA_ID_LEVEL_LIST, $playerId]);
                $redis->zRem($key, $areaRow['id']);
                $playerBuildLevel = Redis('PlayerStadium')->getPlayerStadiumBuildIdLevelScore($playerId, $areaRow['id']);
                for($level=(int)$playerBuildLevel; $level>=0; $level--){//默认已建造是0级
                    if($level > 0){//自己建造的，需要花费资源
                        //计算建造时的消耗
                        $areaLevelRow = Static_Data::getStadiumAreaLevelInfo($areaRow['id'], $level);
                        if(!empty($areaLevelRow['gem_cost'])){//宝石
                            tt_reward_to_exchange([[Constant_Param::RESOURCE_TYPE_DIAMOND, 0, (int)$areaLevelRow['gem_cost']]], $exchange);
                        }
                        if(!empty($areaLevelRow['gold_cost'])){//金币
                            tt_reward_to_exchange([[Constant_Param::RESOURCE_TYPE_GOLD, 0, (int)$areaLevelRow['gold_cost']]], $exchange);
                        }
                    }
                }
                //需要重置建造等级
                $playerBuildInfo = Dao('Game_PlayerStadiumBuild')->find('player_id=? and stadium_area_id=?', [$playerId, $areaRow['id']]);
                if(!empty($playerBuildInfo)){
                    $playerBuildInfo['level'] = 0;
                    Redis('PlayerStadium')->setPlayerStadiumBuild($playerId, $areaRow['id'], $playerBuildInfo, $this->playerExpireTime);
                    foreach ($resources as $resource){
                        $progressList = Dao('Game_PlayerStadiumProgress')->query('player_id=? and stadium_area_id=? and resource=?', [$playerId, $areaRow['id'], $resource]);
                        foreach ($progressList as $progressInfo){
                            //返还进度资源
                            tt_reward_to_exchange([[$progressInfo['resource'], 0, (int)$progressInfo['progress']]], $exchange);
                            //删除进度
                            $key = tt_create_rkey([Model_Redis_PlayerStadium::TABLE_PLAYER_STADIUM_PROGRESS, $playerId, $areaRow['id'], $progressInfo['level'], $resource]);
                            $redis->delete($key);
                            //删除db进度
                            Dao('Game_PlayerStadiumProgress')->executeSql("delete from player_stadium_progress where id=?", [$progressInfo['id']]);
                        }
                    }
                }
            }
        }
        if(!empty($exchange)){
            $result = $playerModel->exchange($exchange, 1);
        }
        Redis()->commitMulti();
        echo "OK", PHP_EOL;
    }

    /**
     * @desc 设置玩家联盟主表(切到主redis)
     */
    public function playerSocietyMaster(){
        /** @var Model_Redis_Society $redisSociety */
        $redisSociety = Redis('Society');

        $limit = 1000;

        $lastId = 0;

        Redis()->ignoreSync(true);

        while(true) {
            $list = Dao('Game_PlayerSocietyMaster')->querySql('SELECT id,player_society_id,last_player_society_id,last_quit_time FROM player_society_master where id >'.$lastId.' order by id asc limit '.$limit);

            if (empty($list)) {
                echo 'finish';
                break;
            }

            foreach ($list as $row) {
                if (empty($row['id'])){
                    continue;
                }

                $redisSociety->setPlayerSocietyMasterInfo($row['id'], $row);
                Redis()->commitMulti();

                $lastId = $row['id'];
                echo ".";
            }
        }
    }

    /**
     * [stadiumShopBuildRev 修复历史玩家默认建造商店]
     * @Author: Lvzhaoxing
     * @Time: 2023/11/17   14:47
     */
    public function stadiumShopBuildRev(){
        $lockKey = tt_create_rkey(array('LOCK:STADIUMSHOPBUILDREV', date("Ymd")));
        if (!$this->addLock($lockKey, 86400, false)) {
            return false;
        }
        $type = 1;
        $areaInfo = M('User_Stadium')->getStadiumArea(Model_User_Stadium::SHOP, $type);
        if(empty($areaInfo)){
            echo "FAIL", PHP_EOL;
            return true;
        }
        $now = tt_time();
        $areaInfo = $areaInfo[0];
        $start = 0;
        $count = 1000;
        while (true) {
            //create_time>0说明已球馆开启
            $list = Dao('Game_PlayerStadium')->query('create_time > ?',[0],'id', '', $start, $count);
            if (empty($list)) {
                break;
            }
            foreach ($list as $row) {
                $playerId = $row['id'];
                M('User_Player')->setPlayerId($playerId);
                $filed = [
                    'start_time' => $now,
                    'end_time' => $now,//初始构建直接完成
                    'level' => $areaInfo['build_level'],//建造等级
                    'status' => 0,//正常建造
                ];
                Redis('PlayerStadium')->setPlayerStadiumBuild($this->uid, $areaInfo['id'], $filed, $this->playerExpireTime);
                Redis('PlayerStadium')->setPlayerStadiumBuildIDList($this->uid, $type, $areaInfo['id'], $filed['end_time'], $this->playerExpireTime);
                Redis('PlayerStadium')->setPlayerStadiumBuildIDLevelList($this->uid, $areaInfo['id'], $areaInfo['build_level'], $this->playerExpireTime);
                Redis()->commitMulti();
            }
            $start += $count;
            echo $start.PHP_EOL;
        }
        echo PHP_EOL;
    }


    /**
     * 球队激励重载
     */
    public function reloadActivityInspire() {
        $activityId = 41;
        $nowTime = tt_time();
        $playerList = Dao("Game_PlayerActivityInspireDetail")->querySql
        ("SELECT DISTINCT(player_id) as player_id FROM `player_activity_inspire_detail` WHERE activity_id = $activityId and conditions >= 51");
        if (empty($playerList)) {
            return false;
        }
        foreach ($playerList as $row) {
            Redis()->clear();
            $playerId = $row['player_id'];
            $player = Redis('Player')->getPlayerById($playerId, ['expire_time']);
            //过期不处理
            if($player['expire_time'] < $nowTime){
                continue;
            }
            $playerInspireDetailList = Dao("Game_PlayerActivityInspireDetail")->querySql("SELECT *  FROM `player_activity_inspire_detail` WHERE player_id = $playerId AND activity_id = $activityId");
            if (!empty($playerInspireDetailList)) {
                foreach ($playerInspireDetailList as $detail) {
                    $saveDetail = $detail;
                    unset($saveDetail['id']);
                    Redis('ActivityInspire')->setPlayerActivityInspireDetail($playerId, $detail['activity_id'], $detail['conditions'], $saveDetail, $player['expire_time']);
                }
            }
            Redis()->commitMulti();
            echo '.';
        }
        echo "OK", PHP_EOL;
    }

    /**
     * 活动数据延期
     */
    public function activityExpire() {
        $redis = RDB(C('REDIS'));
        Redis()->ignoreSync(true);
        $pageSize = 200;
        $nowTime = tt_time();
        $sql = 'SELECT id, expire_time FROM player WHERE expire_time > '.$nowTime.' AND expire_time - login_time < 31 * 86400 AND expire_time != create_time + 31 * 86400 AND expire_time != create_time + 180 * 86400 ORDER BY id ASC';
        $players = Dao("Game_Player")->querySql($sql);
        foreach ($players as $player) {
            $playerId = $player['id'];
            $expireTime = $player['expire_time'];
            $start = 0;
            while (true) {
                $list = Dao("Game_PlayerActivityType")->query('player_id = ?', array($playerId), '*', 'id desc', $start, $pageSize);
                if (empty($list)) {
                    break;
                }
                foreach ($list as $row) {
                    $key = tt_create_rkey([Model_Redis_PlayerActivity::TABLE_PLAYER_ACTIVITY_TYPE, $playerId, $row['batch_no'], $row['type'], $row['refer'], $row['is_contain']]);
                    $info = $redis->hMGet($key, ['value']);
                    if ($info['value'] && $info['value'] > $row['value']) {
                        $redis->hMSet($key, ['value' => $info['value']]);
                    }
                    $redis->expireAt($key, $expireTime);
                }
                $redis->commitMulti();
                $start += $pageSize;
            }

            $start = 0;
            while(true) {
                $playerActivityList = Dao('Game_PlayerActivity')->query('player_id = ?', [$playerId], '*', 'id desc', $start, $pageSize);
                if(empty($playerActivityList)){
                    break;
                }
                foreach ($playerActivityList as $key => $value) {
                    $detailRow = Static_Data::getActivityDetailInfo($value['activity_detail_id']);
                    if(empty($detailRow) || empty($detailRow['state'])) {
                        continue;
                    }
                    $activityRow = Static_Data::getActivityInfo($detailRow['activity_id']);
                    if(empty($activityRow) || empty($activityRow['state'])){
                        continue;
                    }

                    M('User_Activity')->getActivityTimeByPlayer($activityRow);
                    if($activityRow['reward_end_time'] < $nowTime) {
                        continue;
                    }

                    if ($value['state']) {
                        $info = Redis('PlayerActivity')->getPlayerActivity($playerId, $value['activity_detail_id'], $value['batch_no'], ['state']);
                        if (!$info['state']) {
                            Redis('PlayerActivity')->setPlayerActivity($playerId, $value['activity_detail_id'], $value['batch_no'],
                                [
                                    'state' => $value['state'],
                                ],
                                $expireTime);
                        }
                    }
                }
                $redis->commitMulti();
                $start += $pageSize;
            }
            echo $playerId, PHP_EOL;
        }
        echo "OK", PHP_EOL;
    }

    /**
     * 过期玩家数据删除
     */
    public function delExpireData() {
        echo date('Y-m-d H:i:s'), PHP_EOL;
        $redis = RDB(C('REDIS'));
        $pageSize = 100;
        $start = 0;
        $nowTime = tt_time();
        while(true) {
            $list = Dao("Game_Player")->query('expire_time <= ?', [$nowTime], 'id, state', 'id ASC', $start, $pageSize);
            if (!$list) {
                break;
            }
            foreach ($list as $row) {
                $playerId = $row['id'];
                //防止玩家回归,先让玩家无法登陆
                if ($row['state']) {
                    Redis('Player')->save($row['id'], ['state' => 0]);
                    Redis()->commitMulti();
                }

                $start1 = 0;
                while(true) {
                    $playerActivityList = Dao('Game_PlayerActivity')->query('player_id = ?', [$playerId], '*', 'id ASC', $start1, $pageSize);
                    if(empty($playerActivityList)){
                        break;
                    }
                    foreach ($playerActivityList as $value) {
                        $key = tt_create_rkey([Model_Redis_PlayerActivity::TABLE_PLAYER_ACTIVITY, $playerId, $value['activity_detail_id'], $value['batch_no']]);
                        $redis->delete($key);
                    }
                    $redis->commitMulti();
                    $start1 += $pageSize;
                }

                $start1 = 0;
                while (true) {
                    $playerActivityTypeList = Dao("Game_PlayerActivityType")->query('player_id = ?', array($playerId), '*', 'id ASC', $start1, $pageSize);
                    if (empty($playerActivityTypeList)) {
                        break;
                    }
                    foreach ($playerActivityTypeList as $value) {
                        $key = tt_create_rkey([Model_Redis_PlayerActivity::TABLE_PLAYER_ACTIVITY_TYPE, $playerId, $value['batch_no'], $value['type'], $value['refer'], $value['is_contain']]);
                        $redis->delete($key);
                    }
                    $redis->commitMulti();
                    $start1 += $pageSize;
                }

                $start1 = 0;
                while (true) {
                    $playerList = Dao("Game_PlayerTowerFightDetail")->query('player_id = ?', array($playerId), '*', 'id ASC', $start1, $pageSize);
                    if (empty($playerList)) {
                        break;
                    }
                    foreach ($playerList as $value) {
                        $key = tt_create_rkey([Model_Redis_Tower::PLAYER_TOWER_FIGHT_DETAIL, $value['batch_no'], $value['reset_times'], $playerId, $value['tower_id']]);
                        $redis->delete($key);
                    }
                    $redis->commitMulti();
                    $start1 += $pageSize;
                }

                $start1 = 0;
                while (true) {
                    $playerList = Dao("Game_PlayerLineup")->query('player_id = ? and type = ?', array($playerId, 6), 'id', 'id desc', $start1, $pageSize);
                    if (empty($playerList)) {
                        break;
                    }
                    foreach ($playerList as $value) {
                        $key = tt_create_rkey([Model_Redis_Lineup::TABLE_PLAYER_LINEUP, $value['id']]);
                        $redis->delete($key);
                    }
                    $redis->commitMulti();
                    $start1 += $pageSize;
                }

                $start1 = 0;
                while (true) {
                    $playerList = Dao("Game_PlayerActivityTeamDefense")->query('player_id = ?', array($playerId), '*', 'id ASC', $start1, $pageSize);
                    if (empty($playerList)) {
                        break;
                    }
                    foreach ($playerList as $value) {
                        $key = tt_create_rkey([Model_Redis_ActivityTeamDefense::PLAYER_ACTIVITY_TEAM_DEFENSE_STAGE, $value['activity_id'], $value['batch_no'], $playerId]);
                        $redis->delete($key);
                        $key = tt_create_rkey([Model_Redis_ActivityTeamDefense::PLAYER_ACTIVITY_TEAM_DEFENSE_HOOK_LIST_KEY, $value['activity_id'], $value['batch_no'], $playerId, $value['on_hook_period']]);
                        $redis->delete($key);
                    }
                    $redis->commitMulti();
                    $start1 += $pageSize;
                }

                $start1 = 0;
                while (true) {
                    $playerList = Dao("Game_PlayerActivityTeamDefenseChallengeDetail")->query('player_id = ?', array($playerId), '*', 'id ASC', $start1, $pageSize);
                    if (empty($playerList)) {
                        break;
                    }
                    foreach ($playerList as $value) {
                        $key = tt_create_rkey([Model_Redis_ActivityTeamDefense::PLAYER_ACTIVITY_TEAM_DEFENSE_CHALLENGE_INFO, $value['activity_id'], $value['batch_no'], $playerId]);
                        $redis->delete($key);
                    }
                    $redis->commitMulti();
                    $start1 += $pageSize;
                }

                $start1 = 0;
                while (true) {
                    $playerList = Dao("Game_PlayerActivityTeamDefenseHook")->query('player_id = ?', array($playerId), '*', 'id ASC', $start1, $pageSize);
                    if (empty($playerList)) {
                        break;
                    }
                    foreach ($playerList as $value) {
                        $key = tt_create_rkey([Model_Redis_ActivityTeamDefense::PLAYER_ACTIVITY_TEAM_DEFENSE_HOOK_KEY, $value['activity_id'], $value['batch_no'], $playerId, $value['hook_start_time']]);
                        $redis->delete($key);
                        $key = tt_create_rkey([Model_Redis_ActivityTeamDefense::PLAYER_ACTIVITY_TEAM_DEFENSE_HOOK_LIST_KEY, $value['activity_id'], $value['batch_no'], $playerId, $value['hook_start_time']]);
                        $redis->delete($key);
                    }
                    $redis->commitMulti();
                    $start1 += $pageSize;
                }

                $start1 = 0;
                while (true) {
                    $playerList = Dao("Game_PlayerActivityTeamDefenseLevel")->query('player_id = ?', array($playerId), '*', 'id ASC', $start1, $pageSize);
                    if (empty($playerList)) {
                        break;
                    }
                    foreach ($playerList as $value) {
                        $key = tt_create_rkey([Model_Redis_ActivityTeamDefense::PLAYER_TEAM_DEFENSE_POS_LEVEL, $value['activity_id'], $value['batch_no'], $playerId, $value['pos']]);
                        $redis->delete($key);
                    }
                    $redis->commitMulti();
                    $start1 += $pageSize;
                }

                $start1 = 0;
                while (true) {
                    $playerList = Dao("Game_PlayerActivityTeamDefensePointsReward")->query('player_id = ?', array($playerId), '*', 'id ASC', $start1, $pageSize);
                    if (empty($playerList)) {
                        break;
                    }
                    foreach ($playerList as $value) {
                        $key = tt_create_rkey([Model_Redis_ActivityTeamDefense::PLAYER_ACTIVITY_TEAM_DEFENSE_POINTS_REWARD, $value['activity_id'], $value['batch_no'], $playerId, $value['points_id']]);
                        $redis->delete($key);
                    }
                    $redis->commitMulti();
                    $start1 += $pageSize;
                }

                $start1 = 0;
                while (true) {
                    $playerList = Dao("Game_PlayerStageOnHook")->query('player_id = ?', array($playerId), '*', 'id ASC', $start1, $pageSize);
                    if (empty($playerList)) {
                        break;
                    }
                    foreach ($playerList as $value) {
                        $key = tt_create_rkey([Model_Redis_Stage::PLAYER_STAGE_ON_HOOK_KEY, $playerId, $value['on_hook_start_time']]);
                        $redis->delete($key);
                        $key = tt_create_rkey([Model_Redis_Stage::PLAYER_STAGE_ON_HOOK_LIST_KEY, $playerId, $value['on_hook_start_time']]);
                        $redis->delete($key);
                    }
                    $redis->commitMulti();
                    $start1 += $pageSize;
                }

                $start1 = 0;
                while (true) {
                    $playerList = Dao("Game_PlayerActivityGather")->query('player_id = ?', array($playerId), '*', 'id ASC', $start1, $pageSize);
                    if (empty($playerList)) {
                        break;
                    }
                    foreach ($playerList as $value) {
                        $key = tt_create_rkey([Model_Redis_ActivityGather::PLAYER_ACTIVITY_GATHER, $value['activity_id'], $value['batch_no'], $playerId, $value['type'], $value['card_id']]);
                        $redis->delete($key);
                        $key = tt_create_rkey([Model_Redis_ActivityGather::PLAYER_ACTIVITY_GATHER_LIST, $value['activity_id'], $value['batch_no'], $playerId, $value['type']]);
                        $redis->delete($key);
                    }
                    $redis->commitMulti();
                    $start1 += $pageSize;
                }

                $start1 = 0;
                while (true) {
                    $playerList = Dao("Game_PlayerTower")->query('player_id = ?', array($playerId), 'batch_no', 'id ASC', $start1, $pageSize);
                    if (empty($playerList)) {
                        break;
                    }
                    foreach ($playerList as $value) {
                        $key = tt_create_rkey([Model_Redis_Tower::PLAYER_TOWER, $value['batch_no'], $playerId]);
                        $redis->delete($key);
                    }
                    $redis->commitMulti();
                    $start1 += $pageSize;
                }

                $start1 = 0;
                while (true) {
                    $playerList = Dao("Game_PlayerTowerCurrent")->query('player_id = ?', array($playerId), 'batch_no, reset_times', 'id ASC', $start1, $pageSize);
                    if (empty($playerList)) {
                        break;
                    }
                    foreach ($playerList as $value) {
                        $key = tt_create_rkey([Model_Redis_Tower::PLAYER_CURRENT_TOWER, $value['batch_no'], $value['reset_times'], $playerId]);
                        $redis->delete($key);
                    }
                    $redis->commitMulti();
                    $start1 += $pageSize;
                }

                $start1 = 0;
                while (true) {
                    $playerList = Dao("Game_PlayerTowerCurrentFloor")->query('player_id = ?', array($playerId), 'batch_no, reset_times, floor', 'id ASC', $start1, $pageSize);
                    if (empty($playerList)) {
                        break;
                    }
                    foreach ($playerList as $value) {
                        $key = tt_create_rkey([Model_Redis_Tower::PLAYER_TOWER_FLOOR_INFO, $value['batch_no'], $playerId, $value['reset_times'], $value['floor']]);
                        $redis->delete($key);
                    }
                    $redis->commitMulti();
                    $start1 += $pageSize;
                }

                $start1 = 0;
                while (true) {
                    $playerList = Dao("Game_PlayerTowerFloorReward")->query('player_id = ?', array($playerId), 'batch_no, floor', 'id ASC', $start1, $pageSize);
                    if (empty($playerList)) {
                        break;
                    }
                    foreach ($playerList as $value) {
                        $key = tt_create_rkey([Model_Redis_Tower::PLAYER_TOWER_FLOOR_REWARD, $value['batch_no'], $playerId, $value['floor']]);
                        $redis->delete($key);
                    }
                    $redis->commitMulti();
                    $start1 += $pageSize;
                }

                $start1 = 0;
                while (true) {
                    $playerList = Dao("Game_PlayerTowerMaxType")->query('player_id = ?', array($playerId), 'tower_id', 'id ASC', $start1, $pageSize);
                    if (empty($playerList)) {
                        break;
                    }
                    foreach ($playerList as $value) {
                        $key = tt_create_rkey([Model_Redis_Tower::PLAYER_TOWER_FIGHT_INFO, $playerId, $value['tower_id']]);
                        $redis->delete($key);
                    }
                    $redis->commitMulti();
                    $start1 += $pageSize;
                }

                $start1 = 0;
                while (true) {
                    $playerList = Dao("Game_PlayerTowerPassportReward")->query('player_id = ?', array($playerId), 'batch_no, level_id', 'id ASC', $start1, $pageSize);
                    if (empty($playerList)) {
                        break;
                    }
                    foreach ($playerList as $value) {
                        $key = tt_create_rkey([Model_Redis_Tower::PLAYER_TOWER_PASSPORT_REWARD, $value['batch_no'], $value['level_id'], $playerId]);
                        $redis->delete($key);
                    }
                    $redis->commitMulti();
                    $start1 += $pageSize;
                }

                $start1 = 0;
                while (true) {
                    $playerList = Dao("Game_PlayerActiveTaskProgress")->query('player_id = ?', array($playerId), 'batch_no, type, task_type, refer', 'id ASC', $start1, $pageSize);
                    if (empty($playerList)) {
                        break;
                    }
                    foreach ($playerList as $value) {
                        $key = tt_create_rkey([Model_Redis_ActiveSystem::PLAYER_TASK_PROGRESS_LIST, $value['batch_no'], $value['type'], $value['task_type'], $value['refer'], $playerId]);
                        $redis->delete($key);
                    }
                    $redis->commitMulti();
                    $start1 += $pageSize;
                }

                $start1 = 0;
                while (true) {
                    $playerList = Dao("Game_PlayerActiveFinishTask")->query('player_id = ?', array($playerId), 'batch_no, task_id', 'id ASC', $start1, $pageSize);
                    if (empty($playerList)) {
                        break;
                    }
                    foreach ($playerList as $value) {
                        $key = tt_create_rkey([Model_Redis_ActiveSystem::PLAYER_FINISH_TASK_LIST, $value['batch_no'], $value['task_id'], $playerId]);
                        $redis->delete($key);
                    }
                    $redis->commitMulti();
                    $start1 += $pageSize;
                }

                $start1 = 0;
                while (true) {
                    $playerList = Dao("Game_PlayerActiveFreshTaskList")->query('player_id = ?', array($playerId), 'batch_no, init_task_id', 'id ASC', $start1, $pageSize);
                    if (empty($playerList)) {
                        break;
                    }
                    foreach ($playerList as $value) {
                        $key = tt_create_rkey([Model_Redis_ActiveSystem::PLAYER_FRESH_TASK_LIST, $value['batch_no'], $value['init_task_id'], $playerId]);
                        $redis->delete($key);
                    }
                    $redis->commitMulti();
                    $start1 += $pageSize;
                }

                $start1 = 0;
                while (true) {
                    $playerList = Dao("Game_PlayerActiveFreshTaskTimes")->query('player_id = ?', array($playerId), 'batch_no', 'id ASC', $start1, $pageSize);
                    if (empty($playerList)) {
                        break;
                    }
                    foreach ($playerList as $value) {
                        $key = tt_create_rkey([Model_Redis_ActiveSystem::PLAYER_FRESH_TASK_TIMES, $value['batch_no'], $playerId]);
                        $redis->delete($key);
                    }
                    $redis->commitMulti();
                    $start1 += $pageSize;
                }

                $start1 = 0;
                while (true) {
                    $playerList = Dao("Game_PlayerActiveInfo")->query('player_id = ?', array($playerId), 'batch_no', 'id ASC', $start1, $pageSize);
                    if (empty($playerList)) {
                        break;
                    }
                    foreach ($playerList as $value) {
                        $key = tt_create_rkey([Model_Redis_ActiveSystem::PLAYER_ACTIVE_INFO, $value['batch_no'], $playerId]);
                        $redis->delete($key);
                    }
                    $redis->commitMulti();
                    $start1 += $pageSize;
                }

                $start1 = 0;
                while (true) {
                    $playerList = Dao("Game_PlayerActiveReceivedReward")->query('player_id = ?', array($playerId), 'batch_no, level_id', 'id ASC', $start1, $pageSize);
                    if (empty($playerList)) {
                        break;
                    }
                    foreach ($playerList as $value) {
                        $key = tt_create_rkey([Model_Redis_ActiveSystem::PLAYER_RECEIVED_LEVEL_REWARD_LIST, $value['batch_no'], $value['level_id'], $playerId]);
                        $redis->delete($key);
                    }
                    $redis->commitMulti();
                    $start1 += $pageSize;
                }

                $start1 = 0;
                while (true) {
                    $playerList = Dao("Game_Player")->querySql('SELECT period, season_reward_type FROM player_season_reward WHERE player_id = ? ORDER BY id ASC LIMIT '.$start1.', '.$pageSize, array($playerId));
                    if (empty($playerList)) {
                        break;
                    }
                    foreach ($playerList as $value) {
                        $key = tt_create_rkey([Model_Redis_Season::TABLE_PLAYER_SEASON_REWARD, $value['period'], $playerId, $value['season_reward_type']]);
                        $redis->delete($key);
                    }
                    $redis->commitMulti();
                    $start1 += $pageSize;
                }

                $start1 = 0;
                while (true) {
                    $playerList = Dao("Game_PlayerMonthSignDay")->query('player_id = ?', array($playerId), 'activity_id, month_sign_id', 'id ASC', $start1, $pageSize);
                    if (empty($playerList)) {
                        break;
                    }
                    foreach ($playerList as $value) {
                        $key = tt_create_rkey([Model_Redis_MonthSign::TABLE_PLAYER_MONTH_SIGN_DAY, $playerId, $value['activity_id'], $value['month_sign_id']]);
                        $redis->delete($key);
                    }
                    $redis->commitMulti();
                    $start1 += $pageSize;
                }

                $start1 = 0;
                while (true) {
                    $playerList = Dao("Game_PlayerMonthSign")->query('player_id = ?', array($playerId), 'activity_id', 'id ASC', $start1, $pageSize);
                    if (empty($playerList)) {
                        break;
                    }
                    foreach ($playerList as $value) {
                        $key = tt_create_rkey([Model_Redis_MonthSign::TABLE_PLAYER_MONTH_SIGN, $playerId, $value['activity_id']]);
                        $redis->delete($key);
                    }
                    $redis->commitMulti();
                    $start1 += $pageSize;
                }

                //玩家状态恢复正常
                if ($row['state']) {
                    Redis('Player')->save($row['id'], ['state' => 1]);
                    Redis()->commitMulti();
                }
            }

            $start += $pageSize;
            echo ".";
        }

        echo "OK", PHP_EOL;
        echo date('Y-m-d H:i:s'), PHP_EOL;
    }

    /**
     * [stadiumSigin 修复玩家签约集合redis过期时间]
     * @Author: Lvzhaoxing
     * @Time: 2024/3/25   10:25
     */
    public function stadiumSigin(){
        $now = tt_time();
        $redis = RDB(C('REDIS'));
        $playerSignList = Dao("Game_PlayerStadiumSigning")->query("signing_end_time >= ?", [$now]);
        foreach ($playerSignList as $playerSignInfo){
            M('User_Player')->setPlayerId($playerSignInfo['player_id']);
            $key = tt_create_rkey(['player_stadium_siging_ad_id_list', $playerSignInfo['player_id'], $playerSignInfo['area_id']]);
            $redis->expireAt($key, $this->playerExpireTime);
            Redis()->commitMulti();
            echo '.';
        }
        echo "OK", PHP_EOL;
    }

    /**
     * 好友延期
     */
    public function friendExpire() {
        $redis = RDB(C('REDIS'));
        Redis()->ignoreSync(true);
        $nowTime = tt_time();
        $sql = 'SELECT id, expire_time FROM player WHERE expire_time > '.$nowTime.' AND expire_time - login_time < 31 * 86400 AND expire_time != create_time + 31 * 86400 AND expire_time != create_time + 180 * 86400 ORDER BY id ASC';
        $players = Dao("Game_Player")->querySql($sql);
        foreach ($players as $player) {
            $playerId = $player['id'];
            $expireTime = $player['expire_time'];
            $list = Redis('Friends')->getFriendsList($playerId);
            foreach ($list as $otherPlayerId => $time) {
                $minPlayerId = min($playerId, $otherPlayerId);
                $maxPlayerId = max($playerId, $otherPlayerId);
                $info = Dao("Game_PlayerFriendFight")->find('player_id = ? and other_id = ?', array($minPlayerId, $maxPlayerId));
                if ($info) {
                    unset($info['id']);
                    $otherPlayerInfo = Redis('Player')->getPlayerById($otherPlayerId, ['expire_time']);
                    $expireTime2 = (int)$otherPlayerInfo['expire_time'];
                    Redis('Friends')->setPlayerFightInfo($info['player_id'], $info['other_id'], $info, max($expireTime, $expireTime2));
                }

                $infos = Dao("Game_PlayerFriend")->query('player_id = ?', array($playerId));
                foreach ($infos as $info) {
                    if(empty($info['state'])) {
                        continue;
                    }
                    unset($info['id']);
                    Redis('Friends')->setPlayerFriendInfo($playerId, $info['other_id'], $info, $expireTime);
                }
                $redis->commitMulti();
            }
            echo $playerId, PHP_EOL;
        }
        echo "OK", PHP_EOL;
    }

    /**
     * 改变玩家卡牌(配错卡牌时,用正确的卡牌替换错误的卡牌id)
     * @param $errorCardId
     * @param $rightCardId
     */
    public function changePlayerCard($errorCardId, $rightCardId)
    {
        $now = tt_time();
        $sql = 'SELECT id, player_id FROM player_cards WHERE card_id = '.$errorCardId.' AND `state` = 1 ORDER BY id ASC';
        $playerCards = Dao("Game_Player")->querySql($sql);
        foreach ($playerCards as $playerCard) {
            $playerId = $playerCard['player_id'];
            Redis('Cards')->setPlayerCardsInfo($playerCard['id'], ['card_id' => $rightCardId]);
            Redis('Cards')->addPlayerCardList($playerCard['id'], $playerId, $rightCardId, 0);
            Redis('Cards')->triggerUpPlayerCardAbility($playerId, [$playerCard['id']]);

            $player = Redis('Player')->getPlayerById($playerId, ['user_code']);
            Redis('Player')->setUserCodeInfo($player['user_code'], ['expire_time' => $now]);

            Redis()->commitMulti();

            echo $playerId, ":", $playerCard['id'], PHP_EOL;
        }
        echo "OK", PHP_EOL;
    }


    /**
     * 批次号道具重载玩家修复
     * @return void
     */
    public function playerBagBatchItemExpire() {
        $redis = RDB(C('REDIS'));
        Redis()->ignoreSync(true);
        $nowTime = tt_time();
        $sql = 'SELECT id, expire_time FROM player WHERE expire_time > '.$nowTime.' AND expire_time - login_time < 31 * 86400 AND expire_time != create_time + 31 * 86400 AND expire_time != create_time + 180 * 86400 ORDER BY id ASC';
        $players = Dao("Game_Player")->querySql($sql);
        foreach ($players as $player) {
            $playerId = $player['id'];
            $expireTime = $player['expire_time'];
            $list = Redis('PlayerBag')->getItemSortList($playerId);
            foreach ($list as $itemId) {
                $staticItem = Static_Data::getItemInfo($itemId);
                if(!empty($staticItem['batch_no'])) {
                    //删除脏数据
                    Redis('PlayerBag')->delBagInfo($playerId, $itemId);
                    //写入批次号道具信息
                    $playerBatchBagInfo = Dao("Game_PlayerBagBatch")->find('player_id = ? and item_id = ? and batch_no = ? and num > ?', array($playerId, $itemId, $staticItem['batch_no'], 0), '*');
                    Redis('PlayerBag')->setBatchItemInfo($playerId, $itemId, $staticItem['batch_no'], $playerBatchBagInfo, $expireTime);
                    $redis->commitMulti();
                }
            }
            echo $playerId, PHP_EOL;
        }
        echo "OK", PHP_EOL;
    }

    /**
     * [playerStadiumAdExpire 球馆广告商报价重载]
     * @Author: Lvzhaoxing
     * @Time: 2024/4/16   13:53
     */
    public function playerStadiumAdExpire(){
        $period = tt_monday_date_format(-5);
        $periodTime = strtotime($period);
        $start = 0;
        $count = 1000;
        //广告商
        while(true) {
            $playerAdList = Dao("Game_PlayerStadiumAdvertiser")->query("period >= ?", [$period], '*', 'id asc', $start, $count);
            if (!$playerAdList) {
                break;
            }
            foreach ($playerAdList as $playerAdvertiserInfo){
                unset($playerAdvertiserInfo['id']);
                M('User_Player')->setPlayerId($playerAdvertiserInfo['player_id']);
                //广告商
                Redis('PlayerStadium')->setPlayerAdvertiserInfo($this->uid, $playerAdvertiserInfo['area_id'], $playerAdvertiserInfo['period'], $playerAdvertiserInfo['ad_id'], $playerAdvertiserInfo, $this->playerExpireTime);
                //广告位下的广告商
                Redis('PlayerStadium')->addPlayerAdvertiserList($this->uid, $playerAdvertiserInfo['area_id'], $playerAdvertiserInfo['period'], $playerAdvertiserInfo['ad_id'], $this->playerExpireTime);
                Redis()->commitMulti();
            }
            echo '.';
            $start += $count;
        }
        $start = 0;
        $count = 1000;
        //签约数据
        while(true) {
            $playerSigningList = Dao('Game_PlayerStadiumSigning')->query('signing_time>=?', [$periodTime], '*', 'id asc', $start, $count);
            if (!$playerSigningList) {
                break;
            }
            foreach ($playerSigningList as $playerSigningInfo){
                unset($playerSigningInfo['id']);
                M('User_Player')->setPlayerId($playerSigningInfo['player_id']);
                //签约信息
                Redis('PlayerStadium')->setPlayerSigningInfo($this->uid, $playerSigningInfo['area_id'], $playerSigningInfo['ad_id'],$playerSigningInfo, $this->playerExpireTime);
                Redis()->commitMulti();
            }
            echo '.';
            $start += $count;
        }
        echo "OK", PHP_EOL;
    }

    /**
     * VIP等级修复
     */
    public function vipLevel($selectVipExp = 0){
        $start = 0;
        $count = 1000;
        $nowTime = tt_time();
        $vipList = Static_Data::getVipList();
        while(true) {
            $list = Dao('Game_Player')->querySql('select id ,vip_exp,vip from player where vip_exp > '.$selectVipExp.'  ORDER BY id ASC limit '.$start.', '.$count);
            if (empty($list)) {
                break;
            }
            foreach ($list as $row) {
                Redis()->clear();
                $playerId = $row['id'];
                $vipExp = $row['vip_exp'] ? $row['vip_exp'] : 0;
                $newVip = 0;
                if ($vipExp) {
                    foreach ($vipList as $level => $exp) {
                        if ($vipExp < $exp) {
                            break;
                        }
                        $newVip = $level;
                    }
                }

                if($newVip == $row['vip']){
                    continue;
                }
                M('User_Player')->setPlayerId($playerId);

                for ($addLevel = $row['vip'] + 1; $addLevel <= $newVip; $addLevel ++){
                    //新等级
                    $saveData = array(
                        'player_id' => $playerId,
                        'vip_level' => $addLevel,
                        'reward_time' => 0,
                        'buy_gift_time'=>0,
                        'create_time'=>$nowTime,
                    );
                    Redis('Vip')->setPlayerVip($playerId, $addLevel, $saveData, $this->playerExpireTime);
                    //触发称号
                    M('User_Title')->triggerTitleLevelUp($addLevel, 'vip');
                }
                //vip升级触发
                M('Common_Tracer')->activity([
                    Constant_Param::ACTIVITY_VIP_LEVEL=>1,
                ], $playerId, $nowTime, [
                    Constant_Param::ACTIVITY_VIP_LEVEL=>$newVip
                ]);
                //更新vip奖励红点
                M('User_Flag')->triggerFlag($playerId, 'vipPrivilege');
                //更新VIP客服奖励
                M('User_Flag')->triggerFlag($playerId, 'vipCustomService');
                Redis('Player')->save($playerId, ['vip' => $newVip]);
                Redis()->commitMulti();
            }
            $start += $count;
            echo '.';
        }

        echo "\nok\n";
    }

    //征程基金
    public function playerStagePassportExpire() {
        Redis()->ignoreSync(true);
        $nowTime = tt_time();
        $sql = 'SELECT id, expire_time FROM player WHERE expire_time > '.$nowTime.' AND expire_time - login_time < 31 * 86400 AND expire_time != create_time + 31 * 86400 AND expire_time != create_time + 180 * 86400 ORDER BY id ASC';
        $players = Dao("Game_Player")->querySql($sql);
        foreach ($players as $player) {
            $playerId = $player['id'];
            $expireTime = $player['expire_time'];
            M('User_Player')->setPlayerId($playerId);
            $staticActivityInfo = M("User_Activity")->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_STAGE_PASSPORT);
            $playerStagePassportRewardList = Dao("Game_PlayerActivityStagePassportReward")->query('activity_id = ? and batch_no = ? and player_id = ?', array($staticActivityInfo['id'], $staticActivityInfo['batch_no'], $playerId));
            if(!empty($playerStagePassportRewardList)) {
                foreach ($playerStagePassportRewardList as $playerStagePassportRewardInfo){
                    unset($playerStagePassportRewardInfo['id']);
                    Redis('ActivityStagePassport')->addPlayerStagePassport($staticActivityInfo['id'], $staticActivityInfo['batch_no'], $playerId, $playerStagePassportRewardInfo['category_id'], $playerStagePassportRewardInfo['level_id'], $playerStagePassportRewardInfo, $expireTime);
                    Redis()->commitMulti();
                }
                echo $playerId, PHP_EOL;
            }
        }
        echo "OK", PHP_EOL;
    }

    /**
     * 个人BOSS重载
     */
    public function reloadBossPersonal() {
        $nowTime = tt_time();
        $tomorrow = strtotime(date("Ymd")) + 86400;
        $start = 0;
        $count = 1000;
        while(true) {
            $list = Dao("Game_Player")->querySql
            ("SELECT pb.id AS id  FROM  `player_boss_personal`  pb JOIN  player p  ON pb.id = p.id AND  p.expire_time > $tomorrow  ORDER BY pb.id ASC limit $start, $count");
            if (empty($list)) {
                break;
            }
            foreach ($list as $row) {
                Redis()->clear();
                $playerId = $row['id'];
                $player = Redis('Player')->getPlayerById($playerId, ['expire_time']);
                //过期不处理
                if($player['expire_time'] < $nowTime){
                    continue;
                }
                $playerBossPersonal = Dao("Game_PlayerBossPersonal")->find('id = ? ', array($playerId));
                if (!empty($playerBossPersonal)) {
                    Redis('BossPersonal')->setPlayerBossPersonal($playerId, Constant_Param::COMMON_CARD_TYPE, $playerBossPersonal, $player['expire_time']);
                    $detailList = Dao("Game_PlayerBossPersonalDetail")->query('player_id = ? ', array($playerId));
                    if($detailList){
                        foreach ($detailList as $row) {
                            $saveRow = $row;
                            unset($saveRow['id']);
                            Redis('BossPersonal')->setPlayerBossPersonalDetail($playerId, $row['boss_id'], $saveRow, $player['expire_time']);
                        }
                    }
                    Redis()->commitMulti();
                }
            }
            $start += $count;
            echo '.';
        }
        echo "OK", PHP_EOL;
    }

    /**
     * 单日充值玩家补发邮件
     * 可以重复执行
     */
    public function dayRechargeMessage($selectDay, $messageId, $activityId) {
        if(empty($selectDay) || empty($messageId) || empty($activityId)){
            echo "empty param"."\n";
            return false;
        }
        $staticMessage = Static_Data::getMessageById($messageId);
        if(empty($staticMessage)){
            echo "empty message"."\n";
            return false;
        }
        $activityDetail = Static_Data::getActivityDetailList($activityId);
        if(empty($activityDetail)){
            echo "empty activity detail"."\n";
            return false;
        }
        //活动奖励
        $detailList = array();
        foreach ($activityDetail as $detailRow) {
            $detail = Static_Data::getActivityDetailInfo($detailRow['id']);
            if(empty($detail)){
                echo "empty activity detail"."\n";
                return false;
            }
            $rewardDetail = Static_Data::getRewardDetailInfo($detail['reward_detail_id']);
            if(empty($rewardDetail) ){
                echo "empty reward detail"."\n";
                return false;
            }
            $needRmb= (int)($detail['cond_num'] / 10);
            $detailList[$needRmb] = $rewardDetail;
        }
        //正序
        ksort($detailList);
        $nowTime = tt_time();
        $selectStartTime = strtotime($selectDay);
        $selectEndTime = strtotime($selectDay) + 86400 - 1;
        $list = Dao("Game_Player")->querySql
        ("SELECT  player_id, SUM(rmb_fee) AS sum_fee   FROM `player_payment_order`  WHERE `status` > 0 AND delivery_time >= $selectStartTime AND delivery_time <= $selectEndTime GROUP BY player_id;");
        if (empty($list)) {
            echo "empty player"."\n";
            return false;
        }
        //只能执行一次
        $lockKey = tt_create_rkey(array('LOCK:DAY_RECHARGE_MESSAGE_SEND', $selectDay, $activityId));
        if (!$this->addLock($lockKey, 86400, false)) {
            echo "day lock"."\n";
            return false;
        }
        $totalNum = 0;
        foreach ($list as $row) {
            $totalNum ++;
            Redis()->clear();
            $playerId = $row['player_id'];
            $sumFee = $row['sum_fee'];
            $player = Redis('Player')->getPlayerById($playerId, ['expire_time']);
            //过期不处理
            if($player['expire_time'] < $nowTime){
                continue;
            }
            $rewardList = array();
            foreach ($detailList as $condNum => $rewardDetailRow){
                if($sumFee < $condNum){
                    break;
                }
                tt_reward_to_gather_merge($rewardDetailRow['awards'], $rewardList);
            }
            if(empty($rewardList)){
                continue;
            }
            $rewardList = array_values($rewardList);
            //玩家只能执行一次
            $playerLockKey = tt_create_rkey(array('LOCK:DAY_RECHARGE_MESSAGE_SEND_PLAYER', $selectDay, $activityId, $playerId));
            if (!$this->addLock($playerLockKey, 86400, false)) {
                continue;
            }
            M('User_Message')->setPlayerId($playerId)->createPlayerMessage($staticMessage, array(), 0, 0, $rewardList);
            Redis()->commitMulti();
            if($totalNum % 100 == 0){
                echo ".";
            }
        }
        echo "OK", PHP_EOL;
    }

    /**
     * 赛季加入全明星玩法
     */
    public function joinSeasonAllStar()
    {
        $dateN = date('N');
        if ($dateN >= 6) {
            $period = tt_monday_date_format(1);
        } else {
            $period = tt_monday_date_format();
        }
        $currentPeriod = tt_monday_date_format();
        $params = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SEASON_ALLSTAR, true);
        if (!($period > $currentPeriod || date('N') <= $params['auction']['deadline'])) {
            echo "已过该脚本执行时间", PHP_EOL;
            exit;
        }
        $allStarStage = Model_User_SeasonAllStar::STAGE_AUCTION;

        $seasonIds = Redis('Season')->getSeasonList($period);
        $seasonInfos = Redis('Season')->getSeasonInfoList($seasonIds, ['allstar_stage']);
        foreach ($seasonInfos as $k => $seasonInfo) {
            if ($seasonInfo['allstar_stage'] != $allStarStage) {
                $seasonId = $seasonIds[$k];
                Redis('Season')->setSeasonInfo($seasonId, ['allstar_stage' => $allStarStage]);
                Redis()->commitMulti();
                echo $seasonId, PHP_EOL;
            }
        }
        echo "OK", PHP_EOL;
    }

    /**
     * 所有玩家过期
     */
    public function clearAllPlayer(){
        $pageSize = 200;
        $id = 0;
        $nowTime = tt_time();
        while (true) {
            $querySql = "SELECT id FROM player WHERE id > ? AND expire_time > ? ORDER BY id ASC limit 0, {$pageSize}";
            $list = Dao('Game_Player')->querySql($querySql, [$id, $nowTime]);
            if (!$list) {
                break;
            }
            foreach ($list as $row) {
                //立即过期
                Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $row['id'], 'expirePlayer',[
                    'player_id' => $row['id'],
                    'time' => $nowTime,
                ]);
                Redis()->commitMulti();
                $id = $row['id'];
                echo $id, PHP_EOL;
            }
            echo '.';
        }

        echo "OK", PHP_EOL;
    }

    /**
     * 清理未过期也长久未登陆的玩家
     */
    public function clearNoLoginPlayer()
    {
        $pageSize = 200;
        $id = 0;
        $nowTime = tt_today_zero();
        $minOnlineTime = $nowTime - Model_User_Player::EXPIRE_TIME;
        while (true) {
            $querySql = "SELECT id FROM player WHERE id > ? AND online_time < ? AND expire_time > ? ORDER BY id ASC limit 0, {$pageSize}";
            $list = Dao('Game_Player')->querySql($querySql, [$id, $minOnlineTime, $nowTime]);
            if (!$list) {
                break;
            }
            foreach ($list as $row) {
                //立即过期
                Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $row['id'], 'expirePlayer',[
                    'player_id' => $row['id'],
                    'time' => $nowTime,
                ]);
                Redis()->commitMulti();
                $id = $row['id'];
                echo $id, PHP_EOL;
            }
            echo '.';
        }

        echo "OK", PHP_EOL;
    }

    /**
     * 缩短玩家过期时间
     */
    public function shortExpirePlayer()
    {
        Redis()->ignoreSync(true);
        $nowTime = tt_today_zero();
        $sql = 'SELECT id, expire_time FROM player WHERE expire_time > '.$nowTime.' AND expire_time - login_time < 31 * 86400 AND expire_time != create_time + 31 * 86400 AND expire_time != create_time + 180 * 86400 ORDER BY id ASC';
        $players = Dao("Game_Player")->querySql($sql);
        if (!empty($players)) {
            foreach ($players as $row) {
                Redis('Player')->save($row['id'], ['expire_time' => $nowTime + 86400 * 2]);
                Redis()->commitMulti();
                $id = $row['id'];
                echo $id, PHP_EOL;
            }
        }

        echo "OK", PHP_EOL;
    }


    /**
     * [stadiumShop 球馆商店，删除7天key]
     * where条件增加maxId（防止异步未修改完），shop_reset_batch会被修改
     * @Author: Lvzhaoxing
     * @Time: 2024/5/20   11:34
     */
    public function stadiumShop($resetBatch, $dbResetBatch, $lockBatch){
        $count = 1000;
        $solidRedis = RDB(C('SOLID_REDIS'));
        $maxId = 0;
        while(true) {
            $playerStadiumList = Dao('Game_PlayerStadiumBuild')->querySql("select * from player_stadium where shop_reset_batch=$dbResetBatch and id>$maxId order by id asc limit $count");
            if (empty($playerStadiumList)) {
                break;
            }
            foreach ($playerStadiumList as $playerStadiumInfo){
                $maxId = $playerStadiumInfo['id'];
                $leaveShopArr = [];
                M('User_Player')->setPlayerId($playerStadiumInfo['id']);
                $key = tt_create_rkey(array('LOCK:RESETPLAYERSHOP', $this->uid, $lockBatch));
                $solidRedis->delete($key);
                Redis()->commitMulti();
                //获取柜台列表
                $shopCounterList = Static_Data::getStadiumShopCounterList(Model_User_Stadium::ISCOUNTER);
                $counterIds = array_column($shopCounterList, 'id');
                //获取柜台商品
                $playerShopCounterList = Redis('PlayerStadium')->pipePlayerStadiumShopCounterList($this->uid, $resetBatch, $counterIds, ['shop_id']);
                $playerShopIds = array_column($playerShopCounterList, 'shop_id');
                //获取玩家商品库存
                $playerShopList = Redis('PlayerStadium')->pipePlayerStadiumShopList($this->uid, $resetBatch, $playerShopIds, ['num','stock_level', 'create_time']);
                foreach ($playerShopList as $idx => $playerShopInfo) {
                    $shopId = $playerShopIds[$idx];
                    //库存
                    $leaveNum = (int)$playerShopInfo['num'];
                    if (empty($leaveNum)) {//没有库存
                        continue;
                    }
                    $leaveShopArr[$shopId] = $leaveNum;
                }
                if(!empty($leaveShopArr)){
                    M('User_Stadium')->resetPlayerShop($resetBatch, $leaveShopArr);
                }
                Redis()->commitMulti();
            }
            echo '.';
        }
        echo "OK", PHP_EOL;
    }


    /**
     * 修复玩家订阅列表
     * @return void
     */
    public function repairSubscription() {
        $start = 0;
        $count = 1000;
        while(true) {
            $list = Dao('Game_PlayerSubscription')->querySql('select player_id ,subscription_id from player_subscription where state = 1 ORDER BY id ASC limit '.$start.', '.$count);

            if (empty($list)) {
                break;
            }

            foreach ($list as $row) {
                Redis()->clear();
                $playerId = $row['player_id'];
                M('User_Player')->setPlayerId($playerId);
                Redis('Player')->addPlayerSubscriptionList($row['subscription_id'], $playerId, $this->playerExpireTime);
                Redis()->commitMulti();
            }
            $start += $count;
            echo '.';
        }

        echo "\nok\n";
    }

    /**
     * 归还玩家集结币回收数量
     * @param $activityId
     * @param $itemId
     * @param $serverId
     * @return bool
     * @throws Exception
     */
    public function activityChequerItem($activityId, $itemId, $serverId) {
        $staticItem = Static_Data::getItemInfo($itemId);
        if(empty($staticItem)){
            return false;
        }
        $list = Dao('Game_Player')->querySql("select * from player_activity_chequer where activity_id = ".$activityId."  AND recycle_item > 0  AND score = 0  AND free_reward_time = 0");
        if (empty($list)) {
            return false;
        }
        $addNum = 0;
        foreach ($list as $row) {
            Redis()->clear();
            if(empty($row['recycle_item'])){
                continue;
            }
            if(!empty($row['score']) || !empty($row['free_reward_time'])){
                continue;
            }
            $playerId = $row['player_id'];
            $player = Redis('Player')->getPlayerById($playerId, ['server_id']);
            if(empty($player['server_id']) || $player['server_id'] != $serverId){
                continue;
            }
            $lockKey = tt_create_rkey(array('REPAIR_RETURN_ACTIVITY_CHEQUER_ITEM_LOCK', $activityId, $playerId));
            $lockRes = $this->addLock($lockKey,  86400 * 2, false);
            if(!$lockRes){
                continue;
            }
            $exchange = array();
            tt_reward_to_exchange(array(array(Constant_Param::AWARD_TYPE_ITEM, $itemId, $row['recycle_item'], 0, $staticItem['batch_no'])), $exchange);
            try {
                $exchangeResult = M('User_Player')->setPlayerId($playerId)->exchange($exchange);
            } catch (Exception $e) {
                continue;
            }
            $addNum ++;
            if($addNum % 100 == 0){
                echo '.';
            }
            Redis()->commitMulti();
        }
        echo "\nok\n";
    }

    /**
     * [stadiumShopRev 修复玩家建造商店的redis]
     * @Author: Lvzhaoxing
     * @Time: 2023/11/17   14:47
     */
    public function stadiumShopRev(){
        $lockKey = tt_create_rkey(array('LOCK:STADIUMSHOPREV', date("Ymd")));
        if (!$this->addLock($lockKey, 86400, false)) {
            return false;
        }
        $type = 1;
        $areaId = 33;//只修复商店
        $start = 0;
        $count = 1000;
        while (true) {
            $list = Dao('Game_PlayerStadiumBuild')->query('stadium_area_id = ?',[$areaId],'*', '', $start, $count);
            if (empty($list)) {
                break;
            }
            foreach ($list as $row) {
                unset($row['id']);
                $playerId = $row['player_id'];
                M('User_Player')->setPlayerId($playerId);
                Redis('PlayerStadium')->setPlayerStadiumBuild($this->uid, $row['stadium_area_id'], $row, $this->playerExpireTime);
                Redis('PlayerStadium')->setPlayerStadiumBuildIDList($this->uid, $type, $row['stadium_area_id'], $row['end_time'], $this->playerExpireTime);
                Redis('PlayerStadium')->setPlayerStadiumBuildIDLevelList($this->uid, $row['stadium_area_id'], $row['level'], $this->playerExpireTime);
                Redis()->commitMulti();
            }
            $start += $count;
            echo $start.PHP_EOL;
        }
        echo PHP_EOL;
    }


    /**
     * 回收集结币
     * @param $activityId
     * @param $serverId
     * @return bool
     * @throws Exception
     */
    public function recycleChequerItem($activityId){
        $nowTime = tt_time();
        $activityInfo = Static_Data::getActivityInfo($activityId);
        if(empty($activityInfo['state']) || $activityInfo['type'] != Constant_Param::ACTIVITY_CHEQUER){
            return false;
        }
        if($nowTime < $activityInfo['end_time']){
            return false;
        }
        //转换玩家剩余道具为钻石
        $argList = json_decode($activityInfo['arg'], true);
        if(empty($argList['recycle_item_id']) || empty($argList['recycle_message'])){
            return false;
        }
        $lockKey = tt_create_rkey(array('CRON_RECYCLE_ACTIVITY_CHEQUER_ITEM_LOCK', $activityId));
        $lockRes = $this->addLock($lockKey,  86400 , false);
        if(!$lockRes){
            return false;
        }
        $recycleUids = array();
        $staticItem = Static_Data::getItemInfo($argList['recycle_item_id']);
        $staticMessage = Static_Data::getMessageById($argList['recycle_message']);
        if(!empty($staticItem['batch_no']) && !empty($staticMessage)){
            $playerBagList = Dao("Game_PlayerBagBatch")->querySql("SELECT  * FROM  player_bag_batch  WHERE item_id = ? AND  num > 0 AND batch_no = ?", array($argList['recycle_item_id'], $staticItem['batch_no']));
            if(empty($playerBagList)) {
                return false;
            }

            foreach ($playerBagList as $row){
                Redis()->clear();
                if(!empty($row['num']) && !empty($row['player_id']) && !isset($recycleUids[$row['player_id']])){
                    $bagInfo = Redis('PlayerBag')->getBatchItemInfo($row['player_id'], $argList['recycle_item_id'], $staticItem['batch_no'], array('num'));
                    if(empty($bagInfo['num']) || $bagInfo['num'] <= 0){
                        continue;
                    }
                    $costItemNum = $row['num'];
                    //以redis数量为准
                    if($row['num'] != $bagInfo['num']){
                        $costItemNum = $bagInfo['num'];
                    }
                    $playerId = $row['player_id'];
                    $recycleUids[$playerId] = $costItemNum;
                    $player = Redis('Player')->getPlayerById($playerId, ['expire_time', 'server_id']);
                    //过期不处理
                    if($player['expire_time'] < $nowTime){
                        continue;
                    }
                    $playerActivity = Redis('ActivityChequer')->getPlayerActivityChequer($playerId, $activityId);
                    //玩家没有参与此活动
                    if(empty($playerActivity['score'])){
                        continue;
                    }
                    if(!empty($playerActivity['recycle_item'])){
                        continue;
                    }
                    M('User_Player')->setPlayerId($playerId);
                    $exchange = array();
                    tt_cost_to_exchange(array(array(Constant_Param::AWARD_TYPE_ITEM, $argList['recycle_item_id'], $costItemNum, 0, $staticItem['batch_no'])), $exchange);
                    try {
                        $exchangeResult = M('User_Player')->setPlayerId($playerId)->exchange($exchange);
                    } catch (Exception $e) {
                        continue;
                    }
                    //发送奖励邮件
                    M('User_Message')->setPlayerId($playerId)->createPlayerMessage($staticMessage, array($costItemNum), $staticMessage['reward_detail_id'], $costItemNum);
                    //记录回收道具数量
                    Redis('ActivityChequer')->setPlayerActivityChequer($playerId, $activityId, array('recycle_item'=>$costItemNum), $player['expire_time']);
                    //add TraceLog
                    M('Common_Tracer')->trace(Model_Common_Tracer::TRADE_ITEM_TYPE, $playerId, $costItemNum, $argList['recycle_item_id'], array($activityId, $staticItem['batch_no'],$argList['recycle_message'],$staticMessage['reward_detail_id']));
                    Redis()->commitMulti();
                    echo ".";
                }
            }
        }
        echo "OK", PHP_EOL;
        return true;
    }
    /**
     * 活动进度补+1
     * @param $activityId
     * @param $batchNo
     * @param $startTime
     * @param $endTime
     * @return bool
     * @throws Exception
     */
    public function pushActivity($activityId, $batchNo, $startTime, $endTime){
        $detailList = Static_Data::getActivityDetailList($activityId);
        if(empty($detailList)){
            echo "empty detail!", PHP_EOL;
            return false;
        }
        $sql = 'select  * from  `player_activity_type` where player_id > 0 AND batch_no ='.$batchNo .' AND update_time >= '.$startTime
            . ' AND update_time <= '.$endTime;
        $condSql = '';
        foreach ($detailList as $value){
            $activityDetailRow = Static_Data::getActivityDetailInfo($value['id']);
            if(empty($condSql)){
                $condSql = '(`type` =  '.$activityDetailRow['cond_type'].'  and `refer` = '.$activityDetailRow['cond_refer'].')';
            }else{
                $condSql .= ' OR (`type` =  '.$activityDetailRow['cond_type'].'  and `refer` = '.$activityDetailRow['cond_refer'].')';
            }
        }

        if(empty($condSql)){
            echo "empty detail type!", PHP_EOL;
            return false;
        }

        $lockKey = tt_create_rkey(array('REAPIR_PUSH_ACTIVITY_PROGRESS_LOCK', $activityId));
        $lockRes = $this->addLock($lockKey,  86400 , false);
        if(!$lockRes){
            echo "LOCK!", PHP_EOL;
            return false;
        }

        $sql .= ' AND ('.$condSql.') order by id asc ';

        $start = 0;
        $count = 1000;
        $allCount = 0;

        while (true) {
            $querySql = $sql . " limit {$start}, {$count}";
            $list = Dao('Game_Player')->querySql($querySql);
            if (empty($list)) {
                break;
            }
            foreach ($list as $row){
                //活动进度补+1
                $typeRefers =array(
                    $row['type'] => $row['refer'],
                );
                //天赋
                if($row['type'] == Constant_Param::ACTIVITY_FACTOR_TYPE_TIMES){
                    $typeRefers =array(
                        $row['type'] => array($row['refer'], 1),
                    );
                }
                M('Common_Tracer')->activity(array(
                    $row['type'] => 1,
                ), $row['player_id'], $row['update_time'], $typeRefers);
                $allCount ++;
                if($allCount % 100 == 0){
                    Redis()->commitMulti();
                }
            }
            $start += $count;
            echo '.';
        }
        Redis()->commitMulti();
        echo "OK", PHP_EOL;
        return true;
    }




    /**
     * 修复技能达人积分
     * @param $activityId
     * @param $endTime
     * @return bool
     * @throws Exception
     */
    public function resScore($activityId, $endTime)
    {
        $detailList = Static_Data::getActivityDetailList($activityId);
        if (empty($detailList)) {
            return false;
        }

        $itemIds = [];
        foreach ($detailList as $detailItem) {
            $detailInfo = Static_Data::getActivityDetailInfo($detailItem['id']);
            if ($detailInfo['cond_type'] == Constant_Param::ACTIVITY_ITEM_COST_TIMES) {
                $itemIds[$detailInfo['cond_refer']] = $detailInfo['cond_refer'];
            }
        }
        if (!$itemIds) {
            return false;
        }

        $lockKey = tt_create_rkey(array('LOCK:REPAIR_RES_SCORE', $activityId));
        $lockRes = $this->addLock($lockKey,  86400 , false);
        if(!$lockRes){
            return false;
        }

        $itemStr = implode(',', $itemIds);

        $startTime = strtotime(date('Ymd'));
        $start = 0;
        $pageSize = 1000;
        while(true) {
            $list = Dao('Log_Trace')->query('type = 2100 and refer in ('.$itemStr.') and create_time between ? and ?', [$startTime, $endTime], 'player_id, refer, amount, create_time', 'id asc', $start, $pageSize);
            if (!$list) {
                break;
            }

            foreach ($list as $row) {
                Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $row['player_id'],
                    'updatePlayerActivity', [
                        'player_id' => $row['player_id'],
                        'types' => [Constant_Param::ACTIVITY_ITEM_COST_TIMES => $row['amount']],
                        'time' => $row['create_time'],
                        'type_refers' => [Constant_Param::ACTIVITY_ITEM_COST_TIMES => $row['refer']],
                        'batch_no' => 0
                    ]);
                Redis()->commitMulti();
            }
            $start += $pageSize;
            echo ".";
        }
        echo "OK", PHP_EOL;
        return true;
    }

    /**
     * 修复玩家专职数据
     */
    public function repairValidityPlayerDuty() {
        $nowTime = tt_time();
        $list = Dao('Game_PlayerCards')->query('duty_master_id > ? and state = ?', [0, 1], 'id, player_id, duty_master_id, duty_spur_id', 'id asc');
        if (empty($list)) {
            return false;
        }
        foreach ($list as $row) {
            M('User_Player')->setPlayerId($row['player_id']);
            $update['duty_ids'] = array();
            if($this->playerExpireTime > $nowTime) {
                $cardInfo = Redis('Cards')->getPlayerCardsInfo($row['id'], array('duty_master_id', 'duty_spur_id'));
                if(!empty($cardInfo['duty_master_id'])) {
                    $staticDutyInfo = Static_Data::getCardDutyInfo($cardInfo['duty_master_id']);
                    $update['duty_ids'][$staticDutyInfo['floor']]['duty_master_id'] = $cardInfo['duty_master_id'];
                    Redis('Cards')->hDelPlayerCardsField($row['id'], 'duty_master_id');
                }

                if(!empty($cardInfo['duty_spur_id'])) {
                    $staticDutyInfo = Static_Data::getCardDutyInfo($cardInfo['duty_spur_id']);
                    $update['duty_ids'][$staticDutyInfo['floor']]['duty_spur_id'] = $cardInfo['duty_spur_id'];
                    Redis('Cards')->hDelPlayerCardsField($row['id'], 'duty_spur_id');
                }
            }


            if(empty($update['duty_ids'])) {
                continue;
            }
            Redis()->ignoreSync(true);
            Redis('Cards')->setPlayerCardsInfo($row['id'], $update, $this->playerExpireTime);
            echo 'playerId: '. $row['player_id'] . ' player_card_id: ' . $row['id'] . PHP_EOL;
            Redis()->commitMulti();
        }
        echo "OK", PHP_EOL;
    }

    /**
     * 触发卡牌战力
     * @return false|void
     */
    public function repairCardAbility() {
        $nowTime = tt_time();
        $list = Dao('Game_PlayerCards')->querySql('SELECT id, player_id, duty_ids from player_cards where state = 1 and FLOOR(JSON_EXTRACT(duty_ids, \'$."1".duty_master_id\')) > 0');
        if (empty($list)) {
            return false;
        }
        foreach ($list as $row) {
            M('User_Player')->setPlayerId($row['player_id']);
            if($this->playerExpireTime > $nowTime) {
                //更新玩家卡牌战力
                Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($row['id']));
                echo 'playerId: '. $row['player_id'] . ' player_card_id: ' . $row['id'] . PHP_EOL;
                Redis()->commitMulti();
            }
        }
        echo "OK", PHP_EOL;
    }
    /**
     * [stadiumRecruitBuild 修复历史玩家默认建造啦啦队和经理室]
     * @Author: Lvzhaoxing
     * @Time: 2023/11/17   14:47
     */
    public function stadiumRecruitBuild(){
        $lockKey = tt_create_rkey(array('STADIUM_RECRUIT_BUILD_LOCK'));
        $lockRes = $this->addLock($lockKey,  86400 , false);
        if(!$lockRes){
            return false;
        }
        foreach (Model_User_Stadium::RECRUIT_PEOPLE_TYPE as $type){
            $areaInfo = M('User_Stadium')->getStadiumArea(Model_User_Stadium::WORKING, $type);
            if(empty($areaInfo)){
                echo "FAIL", PHP_EOL;
                return true;
            }
            $now = tt_time();
            $areaInfo = $areaInfo[0];
            $start = 0;
            $count = 1000;
            while (true) {
                $list = Dao('Game_PlayerStadium')->query('',[],'id', '', $start, $count);
                if (empty($list)) {
                    break;
                }
                foreach ($list as $row) {
                    $playerId = $row['id'];
                    M('User_Player')->setPlayerId($playerId);
                    $filed = [
                        'start_time' => $now,
                        'end_time' => $now,//初始构建直接完成
                        'level' => $areaInfo['build_level'],//建造等级
                        'status' => 0,//正常建造
                    ];
                    Redis('PlayerStadium')->setPlayerStadiumBuild($this->uid, $areaInfo['id'], $filed, $this->playerExpireTime);
                    Redis('PlayerStadium')->setPlayerStadiumBuildIDList($this->uid, $type, $areaInfo['id'], $filed['end_time'], $this->playerExpireTime);
                    Redis('PlayerStadium')->setPlayerStadiumBuildIDLevelList($this->uid, $areaInfo['id'], $areaInfo['build_level'], $this->playerExpireTime);
                    M('User_Stadium')->unlockLevelNum($areaInfo['id'], $areaInfo['build_level']);
                    Redis()->commitMulti();
                }
                $start += $count;
                echo '.';
            }
        }
        echo PHP_EOL;
        return true;
    }

    /**
     * 首充奖励发送（更换奖励，配置新活动，将上一个活动的奖励发给玩家）
     * @param $startTime
     * @return bool
     * @throws Exception
     */
    public function repairSendFirstPayReward($startTime){
//        $lockKey = tt_create_rkey(array('LOCK:REPAIR_FIRST_PAY'));
//        if (!$this->addLock($lockKey, 86400*7, false)) {
//            return false;
//        }
        $start = 0;
        $count = 1000;
        $nowTime = tt_time();
        while (true) {
            $list = Dao('Game_PlayerExtra')->query('first_pay_time >= ?', [$startTime], 'id', 'id asc', $start, $count);
            if (empty($list)) {
                break;
            }

            foreach ($list as $info){
                $receiveList = array();
                M('User_Player')->setPlayerId($info['id']);
                $staticActivityInfo = M('User_Activity')->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_TYPE_FIRST_PAY);
                if(empty($staticActivityInfo)) {
                    return false;
                }

                M('User_Activity')->getActivityTimeByPlayer($staticActivityInfo);

                $activityDetailList = Static_Data::getActivityDetailList($staticActivityInfo['id']);
                foreach ($activityDetailList as $detailInfo) {
                    //已经领取
                    if(!empty($playerExtra['first_pay_reward_list'])) {
                        $receiveRewardList = json_decode($playerExtra['first_pay_reward_list'], true);
                        if(!empty($receiveRewardList[$detailInfo['id']])) {
                            continue;
                        }
                    }
                    //活动详情
                    $activityDetailRow = Static_Data::getActivityDetailInfo($detailInfo['id']);
                    if(empty($activityDetailRow) || empty($activityDetailRow['state'])){
                        continue;
                    }
                    if(empty($activityDetailRow['condition']['num'])){
                        continue;
                    }
                    if(empty($activityDetailRow['reward_detail_id'])){
                        continue;
                    }
                    $activityDetailRow['batch_no'] = date('Ymd', $staticActivityInfo['start_time']);

                    $batchNo = M('User_Activity')->getBatchNo($activityDetailRow);
                    $playerActivityInfo = M('User_Activity')->getPlayerActivity($staticActivityInfo, $activityDetailRow, $batchNo);

                    if(empty($playerActivityInfo['state'])){
                        continue;
                    }

                    if($playerActivityInfo['reward_time']) {
                        continue;
                    }
                    if(empty($playerActivityInfo['reward_state'])) {
                        continue;
                    }

                    if(empty($activityDetailRow['reward_detail_id'])) {
                        continue;
                    }

                    //获取奖励奖品
                    $rewardDetailRow = Static_Data::getRewardDetailInfo($activityDetailRow['reward_detail_id']);
                    if(empty($rewardDetailRow['awards'])) {
                        continue;
                    }

                    $staticMessage = Static_Data::getMessageById($activityDetailRow['message_id']);
                    if (empty($staticMessage)) {
                        continue;
                    }
                    M('User_Message')->createPlayerMessage($staticMessage, [], $activityDetailRow['reward_detail_id']);

                    $updatePlayerActivityInfo = [
                        'activity_detail_id' => $detailInfo['id'],
                    ];

                    $updatePlayerActivityInfo['reward_time'] = $nowTime;

                    Redis('PlayerActivity')->setPlayerActivityHIncr($this->uid, $detailInfo['id'], $batchNo, 'reward_times', 1);
                    Redis('PlayerActivity')->setPlayerActivity($this->uid, $detailInfo['id'], $batchNo, $updatePlayerActivityInfo, $this->playerExpireTime);
                    $receiveList[$detailInfo['id']] = tt_time();
                }
                if(!empty($receiveList)) {
                    Redis('PlayerExtra')->savePlayerExtra($this->uid, array('first_pay_reward_list' => json_encode($receiveList)), $this->playerExpireTime);
                }
                Redis()->commitMulti();
            }
            $start += $count;
            echo '.';
        }
        echo "OK", PHP_EOL;
        return true;

    }

    /**
     * 已过期道具延期后  重写玩家背包数据
     * @param $itemIds
     * @param $startTime
     * @return true
     */
    public function repairPlayerExpireItem($itemIds, $startTime){
        Redis()->ignoreSync(true);
        $start = 0;
        $count = 1000;
        $nowTime = tt_time();
        while (true) {
            $list = Dao('Game_PlayerBag')->query('item_id in( '. $itemIds .') AND num > ? AND create_time >= ?',[0, $startTime],'*', 'id asc', $start, $count);
            if(empty($list)) {
                break;
            }
            foreach ($list as $row){
                if(empty($row['item_id'])) {
                    continue;
                }
                $staticItem = Static_Data::getItemInfo($row['item_id']);
                if(empty($staticItem)) {
                    continue;
                }
                //过期道具
                if(!empty($staticItem['validity_time']) && $nowTime > $staticItem['validity_time']) {
                    continue;
                }

                M('User_Player')->setPlayerId($row['player_id']);
                unset($row['id']);
                Redis('PlayerBag')->setBagInfo($row['player_id'], $row['item_id'], $row, $this->playerExpireTime);
                Redis('PlayerBag')->addSort($row['player_id'], $row['item_id'], $staticItem['sort'], $this->playerExpireTime);
            }
            Redis()->commitMulti();
            $start += $count;
            echo '.';
        }
        echo "OK", PHP_EOL;
        return true;
    }

    /**
     * 达人活动新增活动批次号
     * @throws Exception
     */
    public function addResActivityBatchNo(){
        $redis = RDB();
        $nowTime = tt_time();
        $serverList = Static_Data::getServerList();
        foreach ($serverList as $serverRow){
            $serverId = $serverRow['id'];
            //直接读DB
            $resScoreActivityList = Static_DbData::getTypeActivityListRewardEndTime($serverRow['id'],Constant_Param::ACTIVITY_CONSUME_RESOURCE_SCORE);
            $lastFinishActivityList = Static_DbData::getTypeLastFinishActivity($serverRow['id'],Constant_Param::ACTIVITY_CONSUME_RESOURCE_SCORE);
            foreach (array($resScoreActivityList, $lastFinishActivityList) as $activityList){
                if(empty($activityList)){
                    continue;
                }
                foreach ($activityList as $activity){
                    $activityId = $activity['id'];
                    $batchNo = date("Ymd", $activity['start_time']);
                    $activityExpireTime = $activity['reward_end_time'] + 86400 * 10;
                    $oldRankKey = tt_create_rkey(array(Model_Redis_ActivityResourceScore::ACTIVITY_RESOURCE_SCORE_RANK, $activityId, $serverId));
                    $rankList = $redis->zRevRange($oldRankKey, 0,-1, true);
                    if(empty($rankList)){
                        continue;
                    }
                    $uidList = array_keys($rankList);
                    $uidListStr =implode(',', $uidList);
                    //更新本服玩家数据库（不同服活动开始时间可能不一致）
                    $execResult = Dao("Game_Player")->executeSql("UPDATE `player_activity_resource_score` SET batch_no = $batchNo  WHERE activity_id = $activityId AND player_id IN ( $uidListStr )");
                    if ($execResult === false) {
                      //  echo  "更新数据库失败. activity_id=".$activityId.' and server_id='.$serverId."\n";
                      //  continue;
                    }
                    foreach ($rankList as $playerId =>$playerScore){
                        $player = Redis('Player')->getPlayerById($playerId, ['expire_time', 'server_id']);
                        $oldPlayerKey = tt_create_rkey(array(Model_Redis_ActivityResourceScore::TABLE_PLAYER_ACTIVITY_RESOURCE_SCORE, $playerId, $activityId));
                        $playerData = $redis->hGetAll($oldPlayerKey);
                        if(!empty($playerData) && $player['expire_time'] >= $nowTime){
                            Redis('ActivityResourceScore')->setPlayerActivityResScore($playerId, $activityId, $batchNo, $playerData, $player['expire_time']);
                        }
                        Redis('ActivityResourceScore')->addActivityResourceScore($playerId, $playerScore, $activityId, $serverId,$batchNo,$activityExpireTime);
                        Redis()->commitMulti();
                    }
                    echo '.';
                }
            }
        }
        echo "OK", PHP_EOL;
        return true;
    }


    /**
     * [eventWeight 历史球馆建造累计的模块权重]
     * @return false|void
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/8/28   20:06
     */
    public function stadiumEventWeight()
    {
        $lockKey = tt_create_rkey(array('STADIUM_EVENT_LOCK'));
        $lockRes = $this->addLock($lockKey, 86400, false);
        if (!$lockRes) {
            return false;
        }
        $createTime = strtotime('-1 month');
        $tmpEventList = [];
        $eventList = Static_Data::getStadiumEventList();
        foreach ($eventList as $eventRow){
            $tmpEventList[$eventRow['event_type']][] = ['id'=>$eventRow['id'], 'add_weight'=>$eventRow['add_weight']];
        }
        //看台建造总等级/更衣室等级
        $areaIds = implode(',', [1,2,3,4,5,6,7,8,9,10,11,12,32]);
        $start = 0;
        $count = 1000;
        while (true) {
            $list = Dao('Game_PlayerStadiumBuild')->query("stadium_area_id in ($areaIds) and start_time>=?",[$createTime],'*', '', $start, $count);
            if (empty($list)) {
                break;
            }
            foreach ($list as $row) {
                $playerId = $row['player_id'];
                M('User_Player')->setPlayerId($playerId);
                $eventIds = [];
                //看台总等级
                if($row['stadium_area_id'] >=1 && $row['stadium_area_id'] <= 12){
                    $this->addStadiumEventWeight(1, $row['level']);
                    Redis()->commitMulti();
                }else if($row['stadium_area_id'] == 32){//更衣室等级
                    $this->addStadiumEventWeight(3, $row['level']);
                    Redis()->commitMulti();
                }
                Redis()->commitMulti();
            }
            Redis()->commitMulti();
            $start += $count;
            echo '.';
        }
        /**
         * 签约啦啦队
         */
        //候补啦啦队
        $startA = 0;
        $countA = 1000;
        while (true) {
            $playerCandidateSignList = Dao('Game_PlayerStadiumRecruitCandidateSign')->query('dismissed_time=?', [0],'*', '', $startA, $countA);
            if (empty($playerCandidateSignList)) {
                break;
            }
            foreach ($playerCandidateSignList as $playerCandidateSignInfo) {
                $playerId = $playerCandidateSignInfo['player_id'];
                M('User_Player')->setPlayerId($playerId);
                $this->addStadiumEventWeight(7);
                Redis()->commitMulti();
            }
            Redis()->commitMulti();
            $startA += $countA;
            echo '.';
        }
        //签约啦啦队
        $startB = 0;
        $countB = 1000;
        while (true) {
        $playerSignList = Dao('Game_PlayerStadiumRecruitSign')->query('dismissed_time=?', [0],'*', '', $startB, $countB);
            if (empty($playerSignList)) {
                break;
            }
            foreach ($playerSignList as $playerSignInfo){
                $playerId = $playerSignInfo['player_id'];
                M('User_Player')->setPlayerId($playerId);
                $this->addStadiumEventWeight(7);
                Redis()->commitMulti();
            }
            Redis()->commitMulti();
            $startB += $countB;
            echo '.';
        }
    }

    /**
     * [stadiumEventWeightRev 历史球馆建造累计的模块权重]
     * @return false|void
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/8/28   20:06
     */
    public function stadiumEventWeightRev()
    {
        $lockKey = tt_create_rkey(array('STADIUM_EVENT_LOCK_REV'));
        $lockRes = $this->addLock($lockKey, 86400, false);
        if (!$lockRes) {
            echo 'key is exits:'.$lockKey;
            return false;
        }
        $createTime = strtotime('-1 month');
        $tmpEventList = [];
        $eventList = Static_Data::getStadiumEventList();
        foreach ($eventList as $eventRow){
            $tmpEventList[$eventRow['event_type']][] = ['id'=>$eventRow['id'], 'add_weight'=>$eventRow['add_weight']];
        }
        //看台建造总等级/更衣室等级
        $areaIds = implode(',', [1,2,3,4,5,6,7,8,9,10,11,12,32]);
        $start = 0;
        $count = 1000;
        $playerIds = [];
        while (true) {
            $list = Dao('Game_PlayerStadiumBuild')->query("stadium_area_id in ($areaIds)",[],'*', '', $start, $count);
            if (empty($list)) {
                break;
            }
            foreach ($list as $row) {
                $playerId = $row['player_id'];
                if(isset($playerIds[$playerId])){
                    continue;
                }
                M('User_Player')->setPlayerId($playerId);
                $playerInfo = M('User_Player')->getPlayerInfo(['login_time']);
                if((int)$playerInfo['login_time'] < $createTime){
                    $playerIds[$playerId] = $playerId;
                    continue;
                }
                $eventIds = [];
                //看台总等级
                if($row['stadium_area_id'] >=1 && $row['stadium_area_id'] <= 12){
                    $this->addStadiumEventWeight(1, $row['level']);
                    Redis()->commitMulti();
                }else if($row['stadium_area_id'] == 32){//更衣室等级
                    $this->addStadiumEventWeight(3, $row['level']);
                    Redis()->commitMulti();
                }
                Redis()->commitMulti();
            }
            Redis()->commitMulti();
            $start += $count;
            echo '.';
        }
        echo 'ok';
    }

    private function addStadiumEventWeight($eventType, $num = 1){
        $eventList = Static_Data::getStadiumEventTypeList($eventType);
        $eventIds = array_column($eventList, 'id');
        $playerEventWeightList = Redis('PlayerStadium')->pipeGetPlayerStadiumEventWeight($this->uid, $eventIds, ['weight']);
        foreach ($eventList as $idx => $eventRow){
            $addWeight = $eventRow['add_weight'] * $num;
            if((int)$playerEventWeightList[$idx]['weight'] >= $eventRow['add_all_max_weight']){
                continue;//已达到上限
            }else if(((int)$playerEventWeightList[$idx]['weight'] + $addWeight) >= $eventRow['add_all_max_weight']){//差一次达到上限则设置到上限
                $addWeight = (int)$playerEventWeightList[$idx]['weight'] + $addWeight - $eventRow['add_all_max_weight'];
                if(empty($addWeight)){
                    continue;
                }
            }
            //添加权重
            Redis('PlayerStadium')->hincrPlayerStadiumEventWeight($this->uid, $eventRow['id'], $addWeight, $this->playerExpireTime);
            Redis()->commitMulti();
        }
    }

    /**
     * @desc 教练组卡牌占用
     * @return void
     */
    public function lineupCoachCard(){
        $start = 0;
        $count = 1000;
        $id = 0;
        while (true) {
            $list = Dao('Game_Player')->querySql("select lcards.id,lcards.lineup_id,lcards.player_id,lcards.cards_id from player_coach_lineup_cards as lcards left join player_lineup as pl on lcards.lineup_id = pl.id where pl.`type` in(1,2,3,4,5,7,8) and lcards.id > ? order by lcards.id asc LIMIT {$start}, {$count}", array($id));
            if (!$list) {
                break;
            }

            foreach ($list as $row) {
                $id = $row['id'];
                if (empty($row['cards_id']) || empty($row['player_id']) || empty($row['lineup_id'])){
                    continue;
                }

                $cardsId = $row['cards_id'];
                $playerId = $row['player_id'];
                $lineupId = $row['lineup_id'];

                M('User_Player')->setPlayerId($playerId);

                $newCoachLineupIds = Redis('CoachLineup')->getPlayerCardsLineupList($playerId, $cardsId);
                if(!isset($newCoachLineupIds[$lineupId])){
                    $newCoachLineupIds[$lineupId] = intval($lineupId);
                    Redis('CoachLineup')->setPlayerCardsLineupList($playerId,$cardsId, $newCoachLineupIds, $this->playerExpireTime);
                    Redis()->commitMulti();
                }
            }
            echo '.';
        }
        echo 'over';
    }

    /**
     * @desc 教练组卡牌不存在处理
     * @return void
     */
    public function lineupCoachCardEmpty(){
        $list = Dao('Game_Player')->querySql("select b.player_id,a.lineup_id,a.cards_id,a.pos from player_coach_lineup_cards a left join player_coach_cards b on a.cards_id = b.id where b.state = 0");
        if (!empty($list)){
            foreach ($list as $row) {
                if (empty($row['cards_id']) || empty($row['player_id']) || empty($row['lineup_id']) || empty($row['pos'])){
                    continue;
                }

                $cardsId = $row['cards_id'];
                $playerId = $row['player_id'];
                $lineupId = $row['lineup_id'];
                $pos = $row['pos'];

                M('User_Player')->setPlayerId($playerId);

                //删除玩家卡牌所在阵容列表
                Redis('CoachLineup')->delPlayerCardsLineupList($playerId, $cardsId);
                //删除教练组卡牌
                Redis('CoachLineup')->setLineupCardsInfo($lineupId, $pos, array('cards_id' => 0,'offense_addition' => 0, 'defense_addition' => 0), $this->playerExpireTime);
                //教练数据设置为0
                $updateData = array(
                    'three_points'            => 0,
                    'two_points'              => 0,
                    'assists'                 => 0,
                    'rebounds'                => 0,
                    'steals'                  => 0,
                    'blocks'                  => 0,
                    'two_points_accuracy'     => 0,
                    'three_points_accuracy'   => 0,
                    'cp_defense'              => 0,
                    'pass'                    => 0,
                    'ability'                 => 0,
                    'add_free_throw_accuracy' => 0,
                    'add_power'               => 0,
                    'attack_type'             => 0,
                    'restraint'               => 0,
                    'offense_addition'        => 0,
                    'defense_addition'        => 0
                );
                Redis('CoachLineup')->setLineupInfo($lineupId, $updateData, $this->playerExpireTime);
                //更新阵容战力
                M('User_CoachLineup')->triggerUpPlayerLineupAbility($playerId, $lineupId);

                Redis()->commitMulti();
                echo '.';
            }
        }
        echo 'over';
    }

    /**
     * @desc 成就个人boss改为等级
     * @return void
     */
    public function achievementBossPersonal(){
        $redis = RDB(C('REDIS'));
        $condArr = array(
            1 => 1,
            101 => 10,
            201 => 15,
            301 => 25,
            401 => 30,
            501 => 40,
            601 => 45,
            701 => 50,
            801 => 55,
            901 => 60,
            902 => 65,
            903 => 70,
            904 => 75,
            905 => 80,
            906 => 85,
            907 => 90,
        );

        $subtype = 1019;
        $start = 0;
        $count = 1000;
        $id = 0;
        while (true) {
            $list = Dao('Game_Player')->querySql("SELECT `id`,`condition1`,`condition2`,`player_id` FROM player_achievement_subtype WHERE `subtype` = ? AND id > ? ORDER BY id ASC LIMIT {$start}, {$count}", array($subtype, $id));
            if (!$list) {
                break;
            }

            foreach ($list as $row) {
                $id = $row['id'];
                if (empty($row['condition1']) || empty($row['player_id']) || empty($condArr[$row['condition1']])){
                    continue;
                }

                $playerId = $row['player_id'];
                M('User_Player')->setPlayerId($playerId);

                Dao('Game_Player')->executeSql("UPDATE `player_achievement_subtype` SET `condition1` = ? WHERE id = ?", [$condArr[$row['condition1']], $id]);

                $playerAchievementInfo = Redis('Achievement')->getPlayerAchievementSubTypeInfo($playerId, $subtype, $row['condition1'], $row['condition2']);
                if (!empty($playerAchievementInfo)){
                    $oldKey = tt_create_rkey(['player_achievement_subtype', $playerId, $subtype, $row['condition1'], $row['condition2']]);

                    $redis->delete($oldKey);

                    $newKey = tt_create_rkey(['player_achievement_subtype', $playerId, $subtype, $condArr[$row['condition1']], $row['condition2']]);

                    $redis->hMSet($newKey, $playerAchievementInfo);

                    $redis->expireAt($newKey , $this->playerExpireTime);

                    $redis->commitMulti();
                }
            }
            echo '.';
        }
        echo 'over';
    }

    /**
     * [stadiumFloorExp 地板经验]
     * @return false|void
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/10/15   11:23
     */
    public function stadiumFloorExp()
    {
        $lockKey = tt_create_rkey(array('STADIUM_FLOOR_EXP_LOCK'));
        $lockRes = $this->addLock($lockKey, 86400, false);
        if (!$lockRes) {
            echo 'key is exits:'.$lockKey;
            return false;
        }
        $start = 0;
        $count = 1000;
        while (true) {
            $list = Dao('Game_PlayerStadiumFloor')->query("",[],'*', 'id asc', $start, $count);
            if (empty($list)) {
                break;
            }
            foreach ($list as $row) {
                $playerId = $row['player_id'];
                M('User_Player')->setPlayerId($playerId);
                $floorRow = Static_Data::getStadiumFloor($row['floor_id']);
                if(empty($floorRow['exp'])){
                    continue;
                }
                M('User_Stadium')->floorExp($floorRow);
                Redis()->commitMulti();
            }
            Redis()->commitMulti();
            $start += $count;
            echo '.';
        }
        echo 'ok';
    }

    /**
     * 合服邮件奖励补发
     * @return bool
     */
    public function sendHefuGoldMessage($oldMessageId, $newMessageId, $startTime, $endTime) {
        $staticMessage = Static_Data::getMessageById($newMessageId);
        if(empty($staticMessage)) {
            return false;
        }
        $list = Dao('Game_PlayerMessage')->query('message_id = ? and create_time >= ? and create_time < ?', [$oldMessageId, $startTime, $endTime], 'player_id, multiple', 'player_id asc');
        if(empty($list)) {
            return false;
        }

        $lockKey = tt_create_rkey(array('LOCK:SEND_HEFU_GOLD_MESSAGE', date("Ymd")));
        if (!$this->addLock($lockKey, 86400, false)) {
            return false;
        }

        foreach ($list as $row) {
            M('User_Message')->setPlayerId($row['player_id'])->createPlayerMessage($staticMessage, array($row['multiple']), $staticMessage['reward_detail_id'], $row['multiple']);
            Redis()->commitMulti();
            echo '.' . PHP_EOL;
        }
        echo "OK", PHP_EOL;

        return true;
    }


    /**
     * 20241024 策划合服活动邮件64奖励配错， 需要扣玩家钻石
     * vip >= 5 扣到 0，并记录玩家还欠多少钻石
     * vip < 5  扣全部扣到负数， 并把数据库改成 0，防止reload后又变成正数
     */
    public function costHefuDiamond($messageId, $startTime, $endTime){
        //筛选已领取该邮件奖励的玩家
        $list = Dao('Game_PlayerMessage')->query('message_id = ? and create_time >= ? and create_time < ? and reward_time > ?', [$messageId, $startTime, $endTime, 0]);
        if(empty($list)){
            return false;
        }
        //不能重复跑
        $lockKey = tt_create_rkey(array('LOCK:REDUCE_DIAMOND_20241024'));
        if (!$this->addLock($lockKey, 86400, false)) {
            return false;
        }

        foreach ($list as $row){
            Redis()->clear();
            $playerId = $row['player_id'];
            $multiple = $row['multiple'];
            $this->setPlayerId($playerId);
            //需要扣的钻石数量
            $neddCostNum = (int)($multiple * 10);
            $playerInfo = Redis('Player')->getPlayerById($playerId, array('level', 'vip'));
            $playerResource = Redis('Resource')->getById($playerId, array('treasure_ticket','diamond'));
            //本次实际扣钻石数量
            $realCostNum = 0;
            if($playerInfo['vip'] >= 5){
                if($playerResource['diamond'] >= $neddCostNum){
                    $realCostNum = $neddCostNum;
                }else{
                    //钻石不足 有多少 扣多少
                    if($playerResource['diamond'] > 0){
                        $realCostNum = $playerResource['diamond'];
                    }else{
                        //没有钻石，扣不了
                        $realCostNum = 0;
                    }
                }
            }else{
                //无论身上有多少 都扣需要数量的钻石，扣到负数
                $realCostNum = $neddCostNum;
            }
            //redis 直接扣钻石，不走exchange,有些不够扣 也不能算钻石消耗活动
            if($realCostNum){
                Redis('Resource')->hIncrResources($playerId, array('diamond'=> -$realCostNum));
                //资源消耗日志
                M('Common_Tracer')->trace(Model_Common_Tracer::COST_RESOURCE + Constant_Param::RESOURCE_TYPE_DIAMOND, $playerId, $realCostNum, $playerResource['diamond'], array($realCostNum));
            }
            //还欠多少钻石没有扣
            $leftCostNum = $neddCostNum - $realCostNum;
            //add Trace Log
            M('Common_Tracer')->trace(Model_Common_Tracer::REPAIR_SYS_COST_DIAMOND_TYPE, $playerId, $realCostNum, $neddCostNum, array($playerResource['diamond'], $playerInfo['vip'], $leftCostNum));
            Redis()->commitMulti();
            echo $playerId, "=", $realCostNum, PHP_EOL;
        }
        echo 'ok';
    }

    /**
     * @desc 教练卡牌战力更新
     * @return void
     */
    public function coachCardAbility(){
        $start = 0;
        $count = 1000;
        while (true) {
            $list = Dao('Game_PlayerCoachCards')->query("state = ?",[1],'id', 'id asc', $start, $count);
            if (empty($list)) {
                break;
            }
            foreach ($list as $row) {
                if (empty($row['id'])){
                    continue;
                }
                //是否有效
                $playerCardsInfo = Redis('CoachCards')->getPlayerCardsInfo($row['id']);
                if(empty($playerCardsInfo) || empty($playerCardsInfo['state']) || empty($playerCardsInfo['player_id'])) {
                    continue;
                }

                M('User_Player')->setPlayerId($playerCardsInfo['player_id']);
                //更新玩家教练卡牌战力
                M('User_CoachCards')->triggerUpPlayerCardAbility($playerCardsInfo['player_id'], array($row['id']));
                Redis()->commitMulti();
            }
            $start += $count;
            echo '.';
        }
        echo 'ok';
    }


    /**
     * 首充礼包重载
     */
    public function reloadActivityFirstPayGift() {
        $activityId = 8;
        $nowTime = tt_time();
        $playerList = Dao("Game_PlayerActivityFirstPayGift")->querySql
        ("SELECT player_id FROM `player_activity_first_pay_gift` WHERE activity_id = $activityId and first_buy_time > 0");
        if (empty($playerList)) {
            return false;
        }
        foreach ($playerList as $row) {
            Redis()->clear();
            $playerId = $row['player_id'];
            $player = Redis('Player')->getPlayerById($playerId, ['expire_time']);
            //过期不处理
            if($player['expire_time'] < $nowTime){
                continue;
            }
            $playerFirstPayGiftRewardList = Dao("Game_PlayerActivityFirstPayGiftReward")->querySql("SELECT *  FROM `player_activity_first_pay_gift_reward` WHERE player_id = $playerId");
            if (!empty($playerFirstPayGiftRewardList)) {
                foreach ($playerFirstPayGiftRewardList as $playerFirstPayGiftRewardInfo){
                    unset($playerFirstPayGiftRewardInfo['id']);
                    Redis('Activity')->setPlayerFirstPayGiftRewardInfo($playerFirstPayGiftRewardInfo['activity_id'], $playerFirstPayGiftRewardInfo['batch_no'], $playerFirstPayGiftRewardInfo['gift_id'], $playerFirstPayGiftRewardInfo['day'], $playerId, $playerFirstPayGiftRewardInfo, $player['expire_time']);
                }
            }
            Redis()->commitMulti();
            echo '.';
        }
        echo "OK", PHP_EOL;
    }

    /**
     * 提前发送玩家首充礼包奖励，为了开新一期
     * @param $activityId
     * @param $startTime
     * @return bool
     * @throws Exception
     */
    public function sendFirstPayGiftReward($activityId, $startTime){
        $nowTime = tt_time();
        $playerList = Dao("Game_PlayerActivityFirstPayGift")->querySql
        ("SELECT player_id, buy_time_list FROM `player_activity_first_pay_gift` WHERE activity_id = $activityId and first_buy_time > $startTime");
        if (empty($playerList)) {
            return false;
        }

        $giftList = Static_Data::getActivityFirstPayGiftList($activityId);
        if(empty($giftList)) {
            return false;
        }

        $activityInfo = Static_DbData::getActivityInfo($activityId);
        $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);

        foreach ($playerList as $row) {
            Redis()->clear();
            $playerId = $row['player_id'];
            $player = Redis('Player')->getPlayerById($playerId, ['expire_time']);
            //过期不处理
            if($player['expire_time'] < $nowTime){
                continue;
            }

            M('User_Player')->setPlayerId($playerId);

            //是否购买首充礼包
            $buyTimesList = array();
            if(!empty($row['buy_time_list'])) {
                $buyTimesList = json_decode($row['buy_time_list'], true);
            }

            $list = array();
            foreach ($giftList as $giftInfo) {
                $isBuy = !empty($buyTimesList[$giftInfo['id']]) ? 1 : 0;
                if(empty($isBuy)) {
                    continue;
                }
                $detailList = array();
                foreach ($giftInfo['reward_details'] as $dayIndex => $rewardDetailId) {
                    $playerFistPayGiftRewardInfo = Redis('Activity')->getPlayerFirstPayGiftRewardInfo($activityInfo['id'], $activityInfo['batch_no'], $giftInfo['id'], $dayIndex + 1, $playerId, array('create_time'));
                    if(!empty($playerFistPayGiftRewardInfo['create_time'])) {
                        continue;
                    }
                    $detailList[] = $dayIndex;
                }
                $list[$giftInfo['id']] = $detailList;
            }

            foreach ($list as $giftId => $days) {
                $giftInfo = $giftList[$giftId];
                $staticMessage = Static_Data::getMessageById($giftInfo['message_id']);
                if(empty($staticMessage)) {
                    continue;
                }
                foreach ($days as $dayIndex) {
                    if(empty($giftInfo['reward_details'][$dayIndex])) {
                        continue;
                    }
                    M('User_Message')->createPlayerMessage($staticMessage, [], $giftInfo['reward_details'][$dayIndex], 1);
                    //保存领奖记录
                    Redis('Activity')->setPlayerFirstPayGiftRewardInfo($activityInfo['id'], $activityInfo['batch_no'], $giftId, $dayIndex + 1, $this->uid, array('create_time' => time()), $this->playerExpireTime);
                    Redis()->commitMulti();
                }
            }
            Redis()->commitMulti();
            echo '.';
        }
        echo "OK", PHP_EOL;
        return true;
    }

    /**
     * @desc 征程试炼当前关卡id更新(功能未改之前当前和通关id是一致的)
     * @return void
     */
    public function stageTrain(){
        $start = 0;
        $count = 1000;
        while (true) {
            $list = Dao('Game_PlayerStageTrain')->query("",[],'id,last_stage_train_id', 'id asc', $start, $count);
            if (empty($list)) {
                break;
            }
            foreach ($list as $row) {
                if (empty($row['id']) || empty($row['last_stage_train_id'])){
                    continue;
                }

                M('User_Player')->setPlayerId($row['id']);

                //获取玩家征程训练信息
                $playerStageTrainInfo = Redis('Stage')->getPlayerStageTrainInfo($row['id']);
                //redis有数据
                if (!empty($playerStageTrainInfo['last_stage_train_id'])){
                    $lastStaticStageTrainInfo = Static_Data::getStageTrainInfo($playerStageTrainInfo['last_stage_train_id']);
                    if (!empty($lastStaticStageTrainInfo['next_id'])){
                        //--更新当前关卡id
                        Redis('Stage')->setPlayerStageTrainInfo($row['id'], array('curr_stage_train_id' => $lastStaticStageTrainInfo['next_id']), $this->playerExpireTime);
                        Redis()->commitMulti();
                    }
                }else{//redis没有数据，则处理mysql
                    $lastStaticStageTrainInfo = Static_Data::getStageTrainInfo($row['last_stage_train_id']);
                    if (!empty($lastStaticStageTrainInfo['next_id'])){
                        //--更新当前关卡id
                        Dao('Game_PlayerStageTrain')->executeSql("UPDATE `player_stage_train` SET `curr_stage_train_id` = ? WHERE id = ?", [$lastStaticStageTrainInfo['next_id'], $row['id']]);
                    }
                }


                //是否有效
                $playerCardsInfo = Redis('CoachCards')->getPlayerCardsInfo($row['id']);
                if(empty($playerCardsInfo) || empty($playerCardsInfo['state']) || empty($playerCardsInfo['player_id'])) {
                    continue;
                }

                M('User_Player')->setPlayerId($playerCardsInfo['player_id']);
                //更新玩家教练卡牌战力
                M('User_CoachCards')->triggerUpPlayerCardAbility($playerCardsInfo['player_id'], array($row['id']));
                Redis()->commitMulti();
            }
            $start += $count;
            echo '.';
        }
        echo 'ok';
    }

    /**
     * @desc 征程任务触发
     * @param $startStageId
     * @return void
     */
    public function stageTask($startStageId){
        $start = 0;
        $count = 1000;
        $currTime = tt_time();
        while (true) {
            $list = Dao('Game_PlayerStage')->query("",[],'id,last_stage_id', 'id asc', $start, $count);
            if (empty($list)) {
                break;
            }
            foreach ($list as $row) {
                if (empty($row['id']) || empty($row['last_stage_id'])){
                    continue;
                }

                if ($row['last_stage_id'] < $startStageId){
                    continue;
                }

                M('User_Player')->setPlayerId($row['id']);
                //活动
                M('Common_Tracer')->activity([
                    Constant_Param::ACTIVITY_STAGE_REFER => 1,
                ], $this->uid, $currTime, [
                    Constant_Param::ACTIVITY_STAGE_REFER => $row['last_stage_id'],
                ]);

                Redis()->commitMulti();
            }
            $start += $count;
            echo '.';
        }
        echo 'ok';
    }

    /**
     * 球员墙卡牌修复
     * @return bool
     * @throws Exception
     */
    public function storeCard(){
        $lockKey = tt_create_rkey(array('LOCK:REPAIR_STORE_CARD', date("Ymd")));
        if (!$this->addLock($lockKey, 86400, false)) {
            echo "REPEAT LOCKED !"."\n";
            return false;
        }
        $start = 0;
        $count = 1000;
        $id = 0;
        $dealCount = 0;
        $nowTime = tt_time();
        $lastOnLineTime = strtotime('2025-1-1');
        while (true) {
            $list = Dao('Game_Player')->query('id > ? and (vip > ? or online_time >= ? ) and expire_time > ? and store_repair_time = ? ', [$id, 0, $lastOnLineTime,  $nowTime, 0], 'id', 'id asc', $start, $count);
            if (!$list) {
                break;
            }
            foreach ($list as $row) {
                $playerId = $row['id'];
                Redis('CardStore')->triggerRepairPlayerStoreCard($playerId);
                $id = $playerId;
                $dealCount ++;
                if($dealCount % 100 == 0){
                    Redis()->commitMulti();
                }
            }
            echo '.';
        }
        Redis()->commitMulti();
        echo "DONE~", PHP_EOL;
        return true;
    }

    /*
     * 分享，玩家邀请关系重走延期
     */
    public function shareReload(){
        $lockKey = tt_create_rkey(array('LOCK:REPAIR_SHARERELOAD'));
        if (!$this->addLock($lockKey, 86400*10, false)) {
            echo 'locked:'.$lockKey;
            return false;
        }

        $now = tt_today_zero();
        $start = 0;
        $pageSize = 1000;
        while (true) {
            $list = Dao('Game_PlayerShareRelation')->query('',[], '*', 'id asc', $start, $pageSize);
            if(empty($list)){
                break;
            }
            foreach ($list as $info){
                $playerId = $info['player_id'];
                M('User_Player')->setPlayerId($playerId);
                $playerInfo = Redis('Player')->getPlayerById($playerId, ['expire_time']);
                if(!empty($playerInfo['expire_time']) && $playerInfo['expire_time'] > $now-15*86400){//已延期的
                    Redis('Player')->save($playerId, ['expire_time'=>$now+10*86400]);//设为过期
                    Redis()->commitMulti();
                }
            }
            $start += $pageSize;
            echo '.';
        }
        echo "OK", PHP_EOL;
    }


    /*
     * 修复人气挑战部分区服榜单没结算
     */
    public function bossMoodRank($serverId){
        //lj3:[1500065016,1500065015,1500065014,1500065013,1500065012]
        //lj2:[1500055015,1500055014,1500055010,1500055009]
        //零境1:[1500045018,1500045017,1500045016,1500045015,1500045014]
        //xiaochengxu：[1500035005,1500030009,1500035006]
        //hupu:[1500025004,1500025003,1500020002,1500020001]
        $validServerId = [];
        if($serverId == 150001){
            $validServerId = [1500015014,1500015015,1500015003,1500015004,1500015016];
        }else if($serverId == 150002){
            $validServerId = [1500025004,1500025003,1500020002,1500020001];
        }else if($serverId == 150003){
            //$validServerId = [1500035005,1500030009,1500035006];
        }else if($serverId == 150004){
            $validServerId = [1500045018,1500045017,1500045016,1500045015,1500045014];
        }else if($serverId == 150005){
            $validServerId = [1500055015,1500055014,1500055010,1500055009];
        }else if($serverId == 150006){
            $validServerId = [1500065016,1500065015,1500065014,1500065013,1500065012];
        }
        if(empty($validServerId)){
            echo "参数错误"."\n";
            exit;
        }
        foreach ([20250704, 20250705, 20250706] as $data){
            $time = strtotime($data);
            $batchNo = date('Ymd', $time);
            $week = date('N', $time);
            $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_BOSS_MOOD[$week]);

            if(empty($staticRankRewardList)) {
                continue;
            }

            list($rankRewardList, $messageList, $scoreLimits, $baseMessageId) = M('User_Rank')->getRankRewardList($staticRankRewardList);

            $serverList = Static_Data::getOpenServerList(0);
            foreach ($serverList as $serverInfo) {
                if(!in_array($serverInfo['id'], $validServerId)){
                    continue;
                }
                //当天只能执行一次,加锁处理
                $lockKey = tt_create_rkey(['LOCK_BOSS_MOOD_RANK_REWARD', $serverInfo['id'], $batchNo]);
                $lockResult = $this->addLock($lockKey, 86400 * 2, false);
                if(!$lockResult) {
                    continue;
                }
                $rank = 0;
                $rankList = Redis('BossMood')->getPlayerBossMoodRankList($serverInfo['id'], $batchNo);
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
            echo '.';
            Redis()->commitMulti();
        }
        echo 'ok';
    }
    
    /**
     * @desc 玩家延期一年
     */
    public function delayYearPlayer(){
        $nowTime = tt_time();
        $newEndTime = $nowTime + 365*86400;
        $needNum = 8192;
        $finishNum = 0;

        $querySql = "SELECT p.id FROM `player_season` ps  JOIN `player` p  ON  ps.`player_id` = p.id  AND ps.`last_fight_period` > 0  AND ps.`type` = 1 AND (p.login_time <1747324800 or p.login_time > 1747497600) ORDER BY ps.`max_ability` DESC, p.`vip_exp` DESC, p.`expire_time` DESC limit 0, {$needNum}";
        $list = Dao('Game_Player')->querySql($querySql);
        if (!$list) {
            echo 'list empty';
            return false;
        }
        foreach ($list as $row) {
            if (empty($row['id'])){
                continue;
            }

            $player = Redis('Player')->getPlayerById($row['id'], ['expire_time']);
            if (empty($player['expire_time'])){
                continue;
            }

            $loadType = ($player['expire_time'] > $nowTime) ? 1 : 2;
            //立即过期
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $row['id'], 'expirePlayer',[
                'player_id' => $row['id'],
                'time'      => $newEndTime,
                'load_type' => $loadType
            ]);
            Redis()->commitMulti();
            echo '.';
            $finishNum++;
        }
        echo "need:{$needNum}, finish:{$finishNum}", PHP_EOL;
    }

    /**
     * @desc 延期一年(31天未登陆)
     * @param $needNum
     */
    public function delayYearPlayer2($needNum){
        $nowTime = tt_time();
        $newEndTime = $nowTime + 365*86400;
        $finishNum = 0;

        $lastLoginTime = $nowTime - 31 * 86400;
        //玩家玩了多少天(最后一次登陆离注册的时间)
        $loginDayTime = 7 * 86400;

        $querySql = "SELECT p.id FROM `player_season` ps  JOIN `player` p  ON  ps.`player_id` = p.id  AND ps.`last_fight_period` > 0  AND ps.`type` = 1 AND ps.`level` > 1 AND p.login_time >1718035200 AND p.login_time <{$lastLoginTime} AND (p.login_time - p.create_time) <= {$loginDayTime} AND p.`expire_time`< {$nowTime}  ORDER BY ps.`max_ability` DESC, p.`vip_exp` DESC, p.`expire_time` DESC limit 0, {$needNum}";
        $list = Dao('Game_Player')->querySql($querySql);
        if (!$list) {
            echo 'list empty';
            return false;
        }
        foreach ($list as $row) {
            if (empty($row['id'])){
                continue;
            }

            $player = Redis('Player')->getPlayerById($row['id'], ['expire_time']);
            if (empty($player['expire_time'])){
                continue;
            }

            $loadType = ($player['expire_time'] > $nowTime) ? 1 : 2;
            //立即过期
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $row['id'], 'expirePlayer',[
                'player_id' => $row['id'],
                'time'      => $newEndTime,
                'load_type' => $loadType
            ]);
            Redis()->commitMulti();
            echo '.';
            $finishNum++;
        }
        echo "need:{$needNum}, finish:{$finishNum}", PHP_EOL;
    }

    /**
     * @desc 删除延期一年未参加全国大赛的玩家
     * @param $period
     * @return false|void
     */
    public function delYearPlayer($period){
        $nowTime = tt_time();
        $endTime = $nowTime + 100*86400;
        $needNum = 8192;
        $joinPeriod = $period;
        $periodIndex = 1;
        $expireTime = $nowTime + 3600;
        $lastLoginTime = $nowTime - 31 * 86400;

        $bigServerId = C('APP_INFO.server_id');
        /** @var Model_User_Player $playerModel */
        $playerModel = M('User_Player');

        //登陆时间
        $finishNum = 0;
        $querySql = "SELECT `id` FROM `player` WHERE expire_time >= {$endTime} AND login_time <{$lastLoginTime} ORDER BY `id` ASC limit 0, {$needNum}";
        $list = Dao('Game_Player')->querySql($querySql);
        if (!$list) {
            echo 'list empty';
            return false;
        }
        foreach ($list as $row) {
            if (empty($row['id'])){
                continue;
            }

            $player = Redis('Player')->getPlayerById($row['id'], ['expire_time']);
            if (empty($player['expire_time'])){
                continue;
            }
            $playerModel->setPlayerId($row['id']);

            //是否加入了本届全国大赛
            $playerIdStr = tt_create_rkey(array($bigServerId, $this->serverId, $row['id']));
            //player_period_nation:20250818:1:150001:1500015014:21
            $playerPeriodNation = Redis('Nation')->getPlayerNationByPeriod($playerIdStr, $joinPeriod, $periodIndex);
            if(empty($playerPeriodNation['country_id'])){
                $loadType = 1;
                //立即过期
                Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $row['id'], 'expirePlayer',[
                    'player_id' => $row['id'],
                    'time'      => $expireTime,
                    'load_type' => $loadType
                ]);
                Redis()->commitMulti();
                echo '.';
                $finishNum++;
            }
        }
        echo "finish:{$finishNum}", PHP_EOL;
    }

    /*
     * 零境推广抖音，写入openid
     */
    public function setLinkingDouyingOpenId()
    {
        $start = 0;
        $pageSize = 1000;

        while (true) {
            $list = Dao('Game_Player')->query("channel=? and (sub_from=? or sub_from=?) and openid!=?", ['linking', 'linking_douyin|default','linking_douyin',""], '*', 'id desc', $start, $pageSize);
            if (empty($list)) {
                break;
            }
            foreach($list as $playerInfo){//同一个openid对应多个玩家id时遵循后面覆盖前面的规则，注册一样，后面覆盖前面(零境-金涛)
                Redis('Player')->addLinkingDouyinOpenid($playerInfo['openid'], $playerInfo['id']);
                Redis()->commitMulti();
            }
            $start += $pageSize;
            echo '.';
        }
        echo "OK", PHP_EOL;
    }

    /**
     * @desc 修复教练扑克牌趣味收集
     * @param $activityId
     * @return bool
     * @throws Exception
     */
    public function coachPokerCollect($activityId){
        $lockKey = tt_create_rkey(array('LOCK:REPAIR_COACH_POKER_COLLECT', $activityId, date("Ymd")));
        if (!$this->addLock($lockKey, 86400, false)) {
            echo "REPEAT LOCKED !"."\n";
            return false;
        }
        $start = 0;
        $count = 1000;
        $id = 0;
        $dealCount = 0;
        $nowTime = tt_time();
        $lastOnLineTime = strtotime('2025-09-20');
        while (true) {
            $list = Dao('Game_Player')->query('id > ? and (vip > ? or online_time >= ? ) and expire_time > ? ', [$id, 0, $lastOnLineTime,  $nowTime], 'id', 'id asc', $start, $count);
            if (!$list) {
                break;
            }
            foreach ($list as $row) {
                $playerId = $row['id'];
                Redis('ActivityPoker')->triggerRepairPlayerCoachPokerCollect($playerId, $activityId);
                $id = $playerId;
                $dealCount ++;
                if($dealCount % 100 == 0){
                    Redis()->commitMulti();
                }
            }
            echo '.';
        }
        Redis()->commitMulti();
        echo "DONE~", PHP_EOL;
        return true;
    }

    /*
     * 巅峰竞技场结算
     */
    public function repairPinnacleSports(){
        $lockKey = tt_create_rkey(array('LOCK:LOCK_PINNACLES_RANK_REWARD', date("Ymd")));
        if (!$this->addLock($lockKey, 86400, false)) {
            echo "REPEAT LOCKED !"."\n";
            return false;
        }
        $week = tt_monday_date_format(-1);
        $serverList = Static_Data::getOpenServerList(0);//全服排行榜不发奖励

        $typeIds = Static_Data::getPinnacleSportsTypeList();
        foreach ($typeIds as $typeId){

            $typeRow = Static_Data::getPinnacleSportsTypeInfo($typeId);
            if($typeRow['is_cross']){
                array_push($serverList, ['id'=>0]);//追加跨服
            }
            $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_PINNACLE_SPORTS, $typeId);

            if(empty($staticRankRewardList)) {
                return true;
            }
            foreach ($serverList as $serverInfo) {
                list($rankRewardList, $messageList, $scoreLimits, $baseMessageId) = M('User_Rank')->getRankRewardList($staticRankRewardList);
                if(in_array($serverInfo['id'], [1500010079,1500020028,1500040072,1500055020,1500065025,1500030011])){//已结算过
                    continue;
                }
                //当天只能执行一次,加锁处理
                $lockKey = tt_create_rkey(['LOCK_PINNACLES_RANK_REWARDS', $serverInfo['id'],$typeId, date("YmdH")]);
                $lockResult = $this->addLock($lockKey, 86400, false);
                if(!$lockResult) {
                    continue;
                }
                $rankList = Redis('PinnacleSports')->getPlayerPinnacleSportsRankList($serverInfo['id'], $typeId, $week, -1, true);
                if(empty($rankList)){
                    continue;
                }
                foreach ($rankList as $playerId => $score) {
                    //玩家已有的值
                    $intScore = (int)$score;
                    foreach ($rankRewardList as $rank => $rankMessageId){
                        unset($rankRewardList[$rank]);
                        //对应名次的限制条件
                        $rankLimitNum = !empty($scoreLimits[$rank]) ? $scoreLimits[$rank] : 0;
                        //上榜的玩家才有额外奖励(并且积分要大于系统配置的限制次数)
                        if ($intScore >= $rankLimitNum){
                            M('User_Message')->setPlayerId($playerId);
                            if($this->serverId == $serverInfo['id'] || $serverInfo['id']==0){
                                $messageIds = [$rankMessageId];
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
                            break;
                        }

                    }
                }
                echo '.';
            }
            Redis()->commitMulti();
        }
        echo "OK", PHP_EOL;
        return true;
    }

    /**
     * 修复活动关卡等级
     * @param $activityIds
     * @param $lastLoginTime
     * @return false|void
     * @throws Exception
     */
    public function repairActivityStageLevel($activityIds) {
        $staticActivityInfos = array();
        $arrActivityIds = explode(',',$activityIds);
        foreach ($arrActivityIds as $activityId) {
            $staticActivityInfo = Static_Data::getActivityInfo($activityId);
            if(empty($staticActivityInfo)) {
                echo "ACTIVITY NOT FUND !"."\n";
                return false;
            }

            $staticActivityInfos[$activityId] = $staticActivityInfo;
        }
        $start = 0;
        $count = 1000;
        while (true) {
            $list = Dao('Game_PlayerActivityStage')->query('activity_id in (?) ', [$activityIds], 'id, player_id', 'id asc', $start, $count);
            if (!$list) {
                break;
            }
            foreach ($list as $row) {
                $playerId = $row['player_id'];
                M('User_Player')->setPlayerId($playerId);

                foreach ($arrActivityIds as $activityId) {
                    $activityInfo = $staticActivityInfos[$activityId];
                    $activityConfig = json_decode($activityInfo['arg'], true);

                    //获取玩家关卡信息
                    $playerStageInfo = Redis('ActivityStage')->getPlayerActivityStageInfo($this->uid, $activityId, array('all_exp', 'exp', 'level_id', 'level_up_exp', 'extra_exp'));
                    $levelList = Static_Data::getActivityStageLevelRewardList($activityId);
                    $minLevelId = current($levelList);
                    $updateStageInfo['level_id'] = $playerStageInfo['level_id'] ?? 0;
                    $currentLevelRewardInfo = Static_Data::getActivityStageLevelRewardInfo($updateStageInfo['level_id']);
                    if(!empty($currentLevelRewardInfo) && $currentLevelRewardInfo['activity_id'] == $activityId) {
                        continue;
                    }
                    if($playerStageInfo['all_exp'] < $activityConfig['upgrade_exp']) {
                        continue;
                    }
                    $updateStageInfo['level_up_exp'] = $playerStageInfo['level_up_exp'] ?? 0;
                    $updateStageInfo['extra_exp'] = $playerStageInfo['extra_exp'] ?? 0;
                    $updateStageInfo['exp'] = 0;
                    $updateStageInfo['level_id'] = 0;
                    M('User_ActivityStage')->expToLevel($minLevelId, $activityConfig['upgrade_exp'], $playerStageInfo['all_exp'], $updateStageInfo);

                    //设置玩家活动关卡信息
                    Redis('ActivityStage')->setPlayerActivityStageInfo($this->uid, $activityId, $updateStageInfo, $this->playerExpireTime);
                    Redis()->commitMulti();
                    echo 'playerId: '. $row['player_id'] . ' all_exp:' . $playerStageInfo['all_exp'] . ' error_level_id: ' . $playerStageInfo['level_id']. ' level_id: ' . $updateStageInfo['level_id'] . PHP_EOL;
                }
            }
            $start += $count;
            echo '.';
        }

        echo "OK", PHP_EOL;
    }

    /**
     * @desc 修复player_coach_cards中player_badge_ids为null的数据
     * @return void
     */
    public function repairPlayerCoachCardsBadgeIds() {
        echo "开始修复 player_coach_cards 中的 player_badge_ids null 值...", PHP_EOL;

        $result = Redis('CoachCards')->repairPlayerCardsBadgeIds();

        echo PHP_EOL, "修复完成!", PHP_EOL;
        echo "总扫描记录数: {$result['total']}", PHP_EOL;
        echo "修复记录数: {$result['fixed']}", PHP_EOL;
        echo "OK", PHP_EOL;
    }

    /*
     * 跨服排行榜玩家写入缓存
     */
    public function repairActivityCrossResourceScore($activityId){
        $nowTime = tt_time();
        $activityInfo = Static_Data::getActivityInfo($activityId);
        if(empty($activityInfo['state'])){
            echo '活动不存在';return ;
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_CONSUME_RESOURCE_SCORE){
            echo '活动已过期';return ;
        }
        if(empty($activityInfo['server_group_ids'])){
            echo '参数错误';return ;
        }
        //$batchNo = 20260507;
        $batchNo = date("Ymd", $activityInfo['start_time']);
        //$activityInfo['server_group_ids'] = '{"1|2|3":[1,2,3],"4|5|6":[4,5,6]}';
        $serverGroupIds = json_decode($activityInfo['server_group_ids'], true);

        $serverGroupIds = array_keys($serverGroupIds);
        foreach ($serverGroupIds as $serverGroupId){
            $tmp = $serverGroupId.'|0';
            //$serverGroupIds = '1|2|3|0';
            $playerRankList = Redis('ActivityCrossResourceScore')->getActivityResourceScoreList($activityId, $tmp, $batchNo, 0, 300, true);
            foreach ($playerRankList as $serverPlayerStr => $score){
                list($bigServerId, $playerId) = explode(':', $serverPlayerStr);
                if($bigServerId == C('APP_INFO.server_id')){//只跑当前大区的
                    $playerInfo = M('User_Player')->showBasePlayerInfo($playerId);
                    $playerIdStr = implode(':', [$bigServerId, $playerInfo['server_id'], $playerId]);
                    Redis('Nation')->setCenterPlayerInfo($playerIdStr, $playerInfo);
                    Redis()->commitMulti();
                    echo '.';
                }
            }
        }

        echo "OK", PHP_EOL;
    }
}
