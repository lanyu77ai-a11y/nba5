<?php
class Model_Merge_Player extends Model_Merge_Base {
    const LOGIN_DAY = 30;

    const VIP_LEVEL = 0;

    const STAGE_ID = 101;

    private int $nowTime = 0;

    private array $serverLevelList = [];

    private array $serverTeamList = [];

    private array $serverActivityList = [];

    private array $playerNameList = [];

    private int $pveMinAbility = 0;
    private int $pveMaxAbility = 0;

    private int $bigServerId = 0;

    /**
     * 周四1-4点 检查是否有合服任务
     */
    public function cronCheckMergeServer(){
        $nowTime = tt_time();
        $pServerId = C('APP_INFO.server_id');
      //  $querySql = "select * from cross_static.server where state = 0 and plan_merge_time <= unix_timestamp() and merge_time = 0 and pid = C('APP_INFO.server_id'))";
        $list = Dao('Static_Cross_Server')->query('state = ? and plan_merge_time > ? and plan_merge_time <= ? and merge_time =? and pid = ?', array(0, 0, $nowTime, 0, $pServerId), '*', 'plan_merge_time asc');
        if(empty($list)){
           return false;
        }
        //可能有多个合服任务
        foreach ($list as $row){
            Static_ResetData::servermerge($row['id']);
        }
        return true;
    }

    public function mergeExec($fromServerIds, $serverId) {
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_MERGE, $serverId, 'merge', ['from' => $fromServerIds, 'to' => $serverId]);
    }

    /**
     * 合服逻辑(每个大区会调用1次,只有对应的大区才能真正执行合服,其他只是更新数据库,保持每个大区server表保持一致)
     * 当天过了合服时间后才能执行
     * @param $fromServerIds
     * @param $serverId
     * @return bool
     * @throws Exception
     */
    public function queueMergeExec($fromServerIds, $serverId) {
        $staticServerInfo = Static_CrossDbData::getServerInfo($serverId);
        //不能是服务器
        if (!$staticServerInfo) {
            return false;
        }

        //同大区才能执行合服
        $this->bigServerId = C('APP_INFO.server_id');
        if ($this->bigServerId != $staticServerInfo['pid']) {
            return false;
        }

        //加锁
        $lockKey = tt_create_rkey(array('QUEUE_SYS_MERGE_SERVER_LOCK', $serverId));
        $lockRes = $this->addLock($lockKey,  86400 * 2, false);
        if(!$lockRes){
            return false;
        }

        $this->nowTime = tt_time();

        //被合服区状态检测
        $fromServerIdStr = implode(',', $fromServerIds);
        $list = Dao('Static_Cross_Server')->query('id in ('.$fromServerIdStr.') and state = ?', [1]);
        if (count($list) != count($fromServerIds)) {
            return false;
        }

        $zeroTime = strtotime(date('Ymd'));
        $result = Dao('Static_Cross_Server')->update(['state' => 3], 'id = ? and state = ? and plan_merge_time between ? and ?', [$serverId, 0, $zeroTime, $this->nowTime]);
        if (!$result) {
            return false;
        }

        foreach ($fromServerIds as $oldServerId) {
            $christmasList = Static_Data::getTypeActivityListRewardEndTime($oldServerId, Constant_Param::ACTIVITY_CHRISTMAS);
            if ($christmasList) {
                if (!isset($this->serverActivityList[$oldServerId][Constant_Param::ACTIVITY_CHRISTMAS])) {
                    $this->serverActivityList[$oldServerId][Constant_Param::ACTIVITY_CHRISTMAS] = [];
                }

                foreach ($christmasList as &$activityInfo) {
                    $serverGroupStr = M('User_Activity')->getActivityServerGroupId($activityInfo['server_group_ids'], $oldServerId);
                    $newServerGroupStr = M('User_Activity')->getActivityServerGroupId($activityInfo['server_group_ids'], $serverId);
                    $activityInfo['groups'] = $serverGroupStr;
                    $activityInfo['new_groups'] = $newServerGroupStr;
                    $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);
                    $activityInfo['npc_list'] = Static_DbData::getActivityChristmasNpcList($activityInfo['id']);
                    $activityInfo['expire_time'] = $activityInfo['reward_end_time'] - $this->nowTime + 86400 * 7;
                }

                $this->serverActivityList[$oldServerId][Constant_Param::ACTIVITY_CHRISTMAS] = array_merge($this->serverActivityList[$oldServerId][Constant_Param::ACTIVITY_CHRISTMAS], $christmasList);
            }

            $gatherList = Static_Data::getTypeActivityListRewardEndTime($oldServerId, Constant_Param::ACTIVITY_GATHER);
            if ($gatherList) {
                if (!isset($this->serverActivityList[$oldServerId][Constant_Param::ACTIVITY_GATHER])) {
                    $this->serverActivityList[$oldServerId][Constant_Param::ACTIVITY_GATHER] = [];
                }

                foreach ($gatherList as &$activityInfo) {
                    $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);
                    $activityInfo['type_list'] = Static_Data::getActivityGather($activityInfo['id']);
                    $activityInfo['expire_at_time'] = $activityInfo['reward_end_time'] + 86400 * 15;
                }
                $this->serverActivityList[$oldServerId][Constant_Param::ACTIVITY_GATHER] = array_merge($this->serverActivityList[$oldServerId][Constant_Param::ACTIVITY_GATHER], $gatherList);
            }
        }

        $count = 0;
        $lastSelectId = 0;
        $lastLoginTime = $this->nowTime - self::LOGIN_DAY * 86400;
        $notMergePlayerList = [];
        $mergePlayerList = [];
        while (true) {
            $sql = 'SELECT 
a.id, a.user_id, a.vip, a.login_time, a.expire_time, a.server_id, a.original_server_id, a.player_name, a.level, 
a.mobile, a.team_id, b.curr_stage_id, d.max_ability pve_max_ability, s.level season_level
FROM 
player a 
    LEFT JOIN player_season s ON (a.id = s.player_id AND s.type = 1) 
    LEFT JOIN player_stage b ON a.id = b.id 
    LEFT JOIN player_lineup_type c ON (a.id = c.player_id AND c.type = 5 AND c.subtype = 0) 
    LEFT JOIN player_lineup d ON c.lineup_id = d.id WHERE a.server_id IN (' . implode(',', $fromServerIds) . ')  AND a.id > '.$lastSelectId.' ORDER BY a.id ASC LIMIT ' . $this->pageSize;
            $list = Dao('Game_Player')->querySql($sql);
            if (!$list) {
                break;
            }

            foreach ($list as $item) {
                $lastSelectId = $item['id'];
//                echo $item['id'], PHP_EOL;
                if ($item['vip'] == self::VIP_LEVEL && $item['login_time'] < $lastLoginTime && (int)$item['curr_stage_id'] <= self::STAGE_ID) {
                    $this->cancelPlayer($item);
                    $notMergePlayerList[$item['id']] = 0;
                } else {
                    $this->mergePlayer($item, $serverId);
                    $mergePlayerList[$item['id']] = $item['server_id'];
                }
                ++$count;

                if ($count % $this->pipeMod == 0) {
                    Redis()->commitMulti();
                }
            }
            Redis()->commitMulti();
            unset($list);
        }

        foreach ($mergePlayerList as $playerId => $oldServerId) {
            $this->playerNation($playerId, $oldServerId, $serverId);
        }

        foreach ($fromServerIds as $oldServerId) {
            ++$count;
            Redis('Player')->delPlayerNameList($oldServerId);
            if ($count % $this->pipeMod == 0) {
                Redis()->commitMulti();
            }
        }
        Redis()->commitMulti();

        foreach ($this->serverLevelList as $sid => $levelList) {
            foreach ($levelList as $level) {
                Redis('Player')->delPlayerAbilityByLevel($sid, $level);
            }
        }
        Redis()->commitMulti();

        foreach ($this->serverTeamList as $sid => $teamList) {
            foreach ($teamList as $teamId) {
                Redis('Player')->delPlayerAbilityByTeam($sid, $teamId);
            }
        }
        Redis()->commitMulti();

        //积分赛战力区间
        Redis('Lineup')->setPlayerAbilityBoundary($serverId, Model_User_Lineup::LINEUP_TYPE_PVE, ['min' => $this->pveMinAbility, 'max' => $this->pveMaxAbility]);
        M('Merge_Rank')->exec($fromServerIds, $serverId, $notMergePlayerList);
        M('Merge_Activity')->exec($fromServerIds, $serverId);
        M('Merge_Society')->exec($fromServerIds, $serverId);
        M('Merge_Nation')->exec($fromServerIds, $serverId);
        M('Merge_DeadlineSeason')->exec($fromServerIds, $serverId);
        M('Merge_Lease')->exec($fromServerIds, $serverId);

        //生成新的排行榜
        M('User_Rank')->cronUpdateRank([['id' => $serverId]]);
        //生成boss
        M('User_Boss')->cronFreshWorldBoss([['id' => $serverId]]);

        //更新完成合服时间
        $nowTime = tt_time();
        Dao('Static_Cross_Server')->update([
            'state' => 1,
            'merge_time' => $nowTime,
            'is_maintain' => 1,
            'maintain_start_time' => $zeroTime,
            'maintain_end_time' => $staticServerInfo['plan_merge_time'] + 24 * 3600,
        ], 'id = ?', [$serverId]);
        Dao('Static_Cross_Server')->update(['state' => 2], 'id in ('.$fromServerIdStr.')', []);

        Static_CrossDbData::clear();
        foreach (array_merge($fromServerIds, [$serverId]) as $sid) {
            Static_ResetData::server($sid);
        }
        Static_ResetData::serverList();

        //计算本服除新手段位的玩家数
        M("User_Footprint")->cronStatServerPlayerNum();

        //合服完成后执行开服初始化
        Dao('Game_Crontab')->update(['exec_time' => 0], 'exec = ?', ['/Init/openServer']);

        $this->clear();

        return true;
    }

    /**
     * 注销账号(未达到合服条件)
     * @param $player
     */
    private function cancelPlayer($player) {
        Redis('Player')->remPlayerList($player['user_id'], $player['id']);
        Redis('Player')->save($player['id'], [
            'cancel_time' => $this->nowTime,
            'is_merge_out' => 1,
        ]);
    }

    /**
     * 单个玩家合服
     * @param $player
     * @param $serverId
     */
    private function mergePlayer($player, $serverId) {
        $updateName = false;
        if (!isset($this->playerNameList[$player['player_name']])) {
            $this->playerNameList[$player['player_name']] = 0;
        } else {
            $this->playerNameList[$player['player_name']]++;
            $player['player_name'] .= $this->playerNameList[$player['player_name']];
            $updateName = true;
        }
        Redis('Player')->addPlayerName($serverId, $player['player_name'], $player['id']);

        if ($player['mobile']) {
            Redis('Player')->setBindMobile($serverId, $player['id'], $player['mobile']);
        }

        if ($player['team_id']) {
            if (!$player['season_level']) {
                $player['season_level'] = 1;
            }
            foreach ([0, $player['season_level']] as $level) {
                $ability = Redis('Player')->getPlayerAbilityByLevelScore($player['server_id'], $player['id'], $level);
                Redis('Player')->addPlayerAbilityByLevel($serverId, $player['id'], $level, $ability);
                $this->serverLevelList[$player['server_id']][$level] = $level;
            }

            foreach ([0, $player['team_id']] as $teamId) {
                $ability = Redis('Player')->getPlayerAbilityByTeamScore($player['server_id'], $player['id'], $teamId);
                Redis('Player')->addPlayerAbilityByTeam($serverId, $player['id'], $teamId, $ability);
                $this->serverTeamList[$player['server_id']][$teamId] = $teamId;
            }
        }

        $update = [
            'server_id' => $serverId
        ];

        if ($updateName) {
            $update['player_name'] = $player['player_name'];
        }
        if (empty($player['original_server_id'])) {
            $update['original_server_id'] = $player['server_id'];
        }

        if (!empty($player['pve_max_ability'])) {
            $min = (int)($player['pve_max_ability'] / 10) * 10;
            Redis('Lineup')->addPlayerAbilityRange($serverId, Model_User_Lineup::LINEUP_TYPE_PVE, $min , $min + 9, $player['id'], $player['pve_max_ability']);

            if (!$this->pveMinAbility || $player['pve_max_ability'] < $this->pveMinAbility) {
                $this->pveMinAbility = $player['pve_max_ability'];
            }

            if ($player['pve_max_ability'] > $this->pveMaxAbility) {
                $this->pveMaxAbility = $player['pve_max_ability'];
            }
        }
        Redis('Player')->save($player['id'], $update);

        //圣诞大战
        if (!empty($this->serverActivityList[$player['server_id']][Constant_Param::ACTIVITY_CHRISTMAS])) {
            $playerStr = implode(':', array($player['id'], $player['server_id']));
            $newPlayerStr = implode(':', array($player['id'], $serverId));
            $christmasList = $this->serverActivityList[$player['server_id']][Constant_Param::ACTIVITY_CHRISTMAS];
            foreach ($christmasList as $activityInfo) {
                $totalScore = Redis('ActivityChristmas')->getPlayerActivityChristmasCampScore($activityInfo['id'], $activityInfo['batch_no'], $activityInfo['groups'], $playerStr, 0);
                if ($totalScore) {
                    Redis('ActivityChristmas')->addPlayerActivityChristmasCampScore($activityInfo['id'], $activityInfo['batch_no'], $activityInfo['new_groups'], $newPlayerStr, 0, $totalScore, $activityInfo['expire_time']);
                    Redis('ActivityChristmas')->remPlayerActivityChristmasCampScore($activityInfo['id'], $activityInfo['batch_no'], $activityInfo['groups'], $playerStr, 0);

                    foreach ($activityInfo['npc_list'] as $npcId => $tmp) {
                        $score = Redis('ActivityChristmas')->getPlayerActivityChristmasCampScore($activityInfo['id'], $activityInfo['batch_no'], $activityInfo['groups'], $playerStr, $npcId);
                        if ($score) {
                            Redis('ActivityChristmas')->addPlayerActivityChristmasCampScore($activityInfo['id'], $activityInfo['batch_no'], $activityInfo['new_groups'], $newPlayerStr, $npcId, $score, $activityInfo['expire_time']);
                            Redis('ActivityChristmas')->remPlayerActivityChristmasCampScore($activityInfo['id'], $activityInfo['batch_no'], $activityInfo['groups'], $playerStr, $npcId);
                        }
                    }
                }

                $itemPlayerInfo = Redis('ActivityChristmas')->getPlayerInfoList($activityInfo['id'], $activityInfo['batch_no'], $activityInfo['groups'], $playerStr);
                if ($itemPlayerInfo) {
                    $itemPlayerInfo['name'] = $player['player_name'];
                    Redis('ActivityChristmas')->addPlayerInfo($activityInfo['id'], $activityInfo['batch_no'], $activityInfo['new_groups'], $newPlayerStr, json_encode($itemPlayerInfo), $activityInfo['expire_time']);
                }
            }
        }

        //收集活动
        if (!empty($this->serverActivityList[$player['server_id']][Constant_Param::ACTIVITY_GATHER])) {
            $gatherList = $this->serverActivityList[$player['server_id']][Constant_Param::ACTIVITY_GATHER];
            foreach ($gatherList as $activityInfo) {
                foreach ($activityInfo['type_list'] as $type => $gatherInfo) {
                    $score = Redis('ActivityGather')->getActivityGatherPlayerScore($player['server_id'], $activityInfo['id'], $activityInfo['batch_no'], $type, $player['id']);
                    if ($score) {
                        Redis('ActivityGather')->addActivityGatherRank($serverId, $activityInfo['id'], $activityInfo['batch_no'], $type, $player['id'], $score, $activityInfo['expire_at_time']);
                    }
                }
            }
        }
    }

    /**
     * 玩家全国大赛
     * @param $playerId
     * @param $oldServerId
     * @param $serverId
     */
    private function playerNation($playerId, $oldServerId, $serverId) {
        //全国大赛
        $oldStr = tt_create_rkey(array($this->bigServerId, $oldServerId, $playerId));
        $newStr = tt_create_rkey(array($this->bigServerId, $serverId, $playerId));

        //跨服玩家信息
        $oldCenterPlayerKey = tt_create_rkey([Model_Redis_Nation::CENTER_PLAYER_TABLE, $oldStr]);
        $newCenterPlayerKey = tt_create_rkey([Model_Redis_Nation::CENTER_PLAYER_TABLE, $newStr]);
        Redis("Nation")->crossRename($oldCenterPlayerKey, $newCenterPlayerKey);
        Redis()->commitMulti();

        //玩家历史参与全国大赛记录
        $joinNationList = Dao('Game_Cross_PlayerPeriodNation')->query(
            "big_server_id = ? and server_id = ? and player_id = ?" ,
            array($this->bigServerId, $oldServerId, $playerId), 'period, period_index');


        if(!empty($joinNationList)){
            Redis()->ignoreSync(true);
            foreach ($joinNationList as $joinNationInfo){
                $joinPeriod = $joinNationInfo['period'];
                $joinPeriodIndex = $joinNationInfo['period_index'];

                $oldPlayerJoinkey = tt_create_rkey(array(Model_Redis_Nation::PLAYER_PERIOD_NATION_TABLE, $joinPeriod, $joinPeriodIndex, $oldStr));
                $newPlayerJoinkey = tt_create_rkey(array(Model_Redis_Nation::PLAYER_PERIOD_NATION_TABLE, $joinPeriod, $joinPeriodIndex, $newStr));
                Redis("Nation")->crossRename($oldPlayerJoinkey, $newPlayerJoinkey);
                //更新serverId
                Redis("Nation")->setPlayerNationByPeriod($newStr, $joinPeriod, $joinPeriodIndex, array('server_id'=>$serverId));
                Redis()->commitMulti();
            }
            Redis()->ignoreSync(false);
            $oldHistoryKey = tt_create_rkey(array(Model_Redis_Nation::PREFIX, Model_Redis_Nation::PLAYER_HISTORY_NATION_LIST, $oldStr));
            $newHistoryKey = tt_create_rkey(array(Model_Redis_Nation::PREFIX, Model_Redis_Nation::PLAYER_HISTORY_NATION_LIST, $newStr));
            Redis("Nation")->crossRename($oldHistoryKey, $newHistoryKey);
            Redis()->commitMulti();
        }
    }

    protected function clear() {
        $this->nowTime = 0;
        $this->pveMinAbility = 0;
        $this->pveMaxAbility = 0;
        $this->bigServerId = 0;
        $this->serverLevelList = [];
        $this->serverTeamList = [];
        $this->serverActivityList = [];
        $this->playerNameList = [];
    }
}