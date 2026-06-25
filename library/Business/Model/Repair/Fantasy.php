<?php
class Model_Repair_Fantasy extends Model_User_Base {
    /**
     * 比赛关闭退款
     * @param $matchId
     * @param $memberId
     * @return void
     * @throws Exception
     */
    public function closeMatch($matchId, $memberId = 0) {
        if (!$matchId) {
            echo "match_id 必须有值", PHP_EOL;
            exit;
        }

        $roomIds = [];
        $list = Dao('Static_Cross_FantasyRoom')->query('match_id_1 = ? OR match_id_2 = ? OR 
        match_id_3 = ? OR match_id_4 = ? OR match_id_5 = ? OR match_id_6 = ? OR match_id_7 = ? OR match_id_8 = ? OR 
        match_id_9 = ? OR match_id_10 = ? OR match_id_11 = ? OR match_id_12 = ? OR match_id_13 = ? OR 
        match_id_14 = ? OR match_id_15 = ? OR match_id_16 = ? OR match_id_17 = ? OR match_id_18 = ? OR 
        match_id_19 = ? OR match_id_20 = ?', [$matchId, $matchId, $matchId, $matchId, $matchId,
            $matchId, $matchId, $matchId, $matchId, $matchId, $matchId, $matchId, $matchId, $matchId,
            $matchId, $matchId, $matchId, $matchId, $matchId, $matchId], 'id');
        foreach ($list as $item) {
            $roomIds[$item['id']] = $item['id'];
        }

        $roomIndexes = [];
        $list = Dao('Static_Cross_FantasyRoomTeamIndex')->query('value like "%'.$matchId.'%"', [], 'id');
        foreach ($list as $item) {
            $roomIndexes[$item['id']] = $item['id'];
        }

        if (empty($roomIds) || empty($roomIndexes)) {
            echo "没有该比赛的房间", PHP_EOL;
            exit;
        }

        $memberList = [];
        if ($memberId) {
            $memberList[$memberId] = $memberId;
        } else {
            $tmpMemberList = Dao('Static_Cross_FantasyMemberMatch')->query('match_id = ?', [$matchId]);
            foreach ($tmpMemberList as $item) {
                $memberList[$item['member_id']] = $item['member_id'];
            }
        }

        if (empty($memberList)) {
            echo "找不到该比赛的球员列表", PHP_EOL;
            exit;
        }

        $teamList = array();
        foreach($memberList as $memberId) {
            $list = Dao('Game_Cross_FantasyPlayerTeam')->querySql("SELECT id FROM fantasy_player_team WHERE 
                               team_index_id IN (".implode(',', $roomIndexes).") AND concat(',', formation, ',') LIKE '%,".$memberId.",%'");
            foreach($list as $row) {
                $teamList[$row['id']] = $row['id'];
            }
        }
        $serverIdList = [];
        $serverList = Static_Data::getServerList();
        foreach ($serverList as $item) {
            $serverIdList[$item['id']] = $item['id'];
        }

        $rooms = array();
        if($teamList) {
            foreach($teamList as $teamId) {
                $list = Dao('Game_Cross_FantasyPlayerMatch')->querySql('SELECT room_id, team_id, server_id, player_id FROM 
                                       fantasy_player_match WHERE team_id = ? AND refund_time <= ? AND reward = "" AND 
                                                          room_id IN ('.implode(',', $roomIds).')', array($teamId, 0));
                foreach ($list as $row) {
                    //只处理本服的玩家
                    if (!isset($serverIdList[$row['server_id']])) {
                        continue;
                    }

                    if(!isset($rooms[$row['room_id']][$row['player_id']][$row['team_id']])) {
                        $rooms[$row['room_id']][$row['player_id']][$row['team_id']] = 0;
                    }
                    $rooms[$row['room_id']][$row['player_id']][$row['team_id']]++;
                }
            }
        }

        $itemId = 0;
        $playerTickets = array();
        foreach($rooms as $roomId => $players) {
            $staticRoom = Static_CrossDbData::getFantasyRoomInfo($roomId);
            $itemId = $staticRoom['ticket_item_id'];
            foreach($players as $playerId => $teams) {
                if(!isset($playerTickets[$playerId])) {
                    $playerTickets[$playerId] = 0;
                }
                foreach($teams as $teamId => $num) {
                    $playerTickets[$playerId] += ($staticRoom['ticket_num'] * $num);
                }
            }
        }

        foreach($playerTickets as $playerId => $num) {
            $exchange = [];
            tt_reward_to_exchange([[Constant_Param::AWARD_TYPE_ITEM, $itemId, $num]], $exchange);
            M('User_Player')->setPlayerId($playerId)->exchange($exchange);
            Redis()->commitMulti();
            echo $playerId, ',', $num, PHP_EOL;
        }

        echo "OK", PHP_EOL;
    }

    /**
     * @desc 范特西之王排名
     * @return bool
     * @throws Exception
     */
    public function fantasyKingItemRank(){
        $lockKey = tt_create_rkey(array('LOCK:FANTASY_KING_ITEM_RANK'));
        if (!$this->addLock($lockKey)) {
            return false;
        }

        //范特西之王第1轮票根
        $itemId = 1000299;
        $stageId = 1;
        $kingStageInfo = Static_CrossData::getFantasyKingStageInfo($stageId);

        $limit = 1000;
        $lastId = 0;

        while(true) {
            $list = Dao('Game_PlayerBag')->querySql('SELECT id,player_id, `num` FROM player_bag WHERE item_id = '.$itemId.' AND id >'.$lastId.' order by id asc limit '.$limit);

            if (empty($list)) {
                echo 'finish';
                break;
            }

            foreach ($list as $row) {
                if (empty($row['num'])){
                    continue;
                }

                //获取玩家serverId
                $playerInfo = Redis('Player')->getPlayerById($row['player_id'], array('server_id'));

                //获取最大战力
                $playerSeasonInfo = Redis('Season')->getPlayerSeasonInfo($row['player_id'], Model_User_Lineup::LINEUP_TYPE_SEASON, array('max_ability'));
                $playerSeasonInfo['max_ability'] = !empty($playerSeasonInfo['max_ability']) ? $playerSeasonInfo['max_ability'] : 0;
                M('User_FantasyRank')->writeKingRankList($playerInfo['server_id'], $row['player_id'], $kingStageInfo['id'], $row['num'], $playerSeasonInfo['max_ability'], $kingStageInfo['show_end_time'], 1);

                Redis()->commitMulti();

                $lastId = $row['id'];
                echo ".";
            }
        }

        echo "OK", PHP_EOL;
    }

    /**
     * @desc 返还包含指定球员的门票
     * @param $matchId
     * @param $memberIds
     * @return void
     * @throws Exception
     */
    public function returnHasMember($matchId, $memberIds = 0) {
        if (!$matchId || !$memberIds) {
            echo "matchId,memberIds 必须有值", PHP_EOL;
            exit;
        }

        $roomIds = [];
        $list = Dao('Static_Cross_FantasyRoom')->query('match_id_1 = ? OR match_id_2 = ? OR 
        match_id_3 = ? OR match_id_4 = ? OR match_id_5 = ? OR match_id_6 = ? OR match_id_7 = ? OR match_id_8 = ? OR 
        match_id_9 = ? OR match_id_10 = ? OR match_id_11 = ? OR match_id_12 = ? OR match_id_13 = ? OR 
        match_id_14 = ? OR match_id_15 = ? OR match_id_16 = ? OR match_id_17 = ? OR match_id_18 = ? OR 
        match_id_19 = ? OR match_id_20 = ?', [$matchId, $matchId, $matchId, $matchId, $matchId,
                                              $matchId, $matchId, $matchId, $matchId, $matchId, $matchId, $matchId, $matchId, $matchId,
                                              $matchId, $matchId, $matchId, $matchId, $matchId, $matchId], 'id');
        foreach ($list as $item) {
            $roomIds[$item['id']] = $item['id'];
        }

        $roomIndexes = [];
        $list = Dao('Static_Cross_FantasyRoomTeamIndex')->query('value like "%'.$matchId.'%"', [], 'id');
        foreach ($list as $item) {
            $roomIndexes[$item['id']] = $item['id'];
        }

        if (empty($roomIds) || empty($roomIndexes)) {
            echo "没有该比赛的房间", PHP_EOL;
            exit;
        }

        $memberList = [];
        $memberRes = explode(',',$memberIds);
        if (!empty($memberRes)){
            foreach ($memberRes as $memberId){
                $memberList[$memberId] = $memberId;
            }
        }
        if (empty($memberList)) {
            echo "找不到该比赛的球员列表", PHP_EOL;
            exit;
        }

        $teamList = array();
        foreach($memberList as $memberId) {
            $list = Dao('Game_Cross_FantasyPlayerTeam')->querySql("SELECT id FROM fantasy_player_team WHERE 
                               team_index_id IN (".implode(',', $roomIndexes).") AND concat(',', formation, ',') LIKE '%,".$memberId.",%'");
            foreach($list as $row) {
                $teamList[$row['id']] = $row['id'];
            }
        }
        $bigServerId = C('APP_INFO.server_id');

        $rooms = array();
        if($teamList) {
            foreach($teamList as $teamId) {
                $list = Dao('Game_Cross_FantasyPlayerMatch')->querySql('SELECT room_id, team_id, server_id, player_id FROM 
                                       fantasy_player_match WHERE team_id = ? AND refund_time <= ? AND reward = "" AND 
                                                          room_id IN ('.implode(',', $roomIds).')', array($teamId, 0));
                foreach ($list as $row) {
                    //只处理本服的玩家
                    if ($row['server_id'] != $bigServerId) {
                        continue;
                    }

                    if(!isset($rooms[$row['room_id']][$row['player_id']][$row['team_id']])) {
                        $rooms[$row['room_id']][$row['player_id']][$row['team_id']] = 0;
                    }
                    $rooms[$row['room_id']][$row['player_id']][$row['team_id']]++;
                }
            }
        }

        $itemId = 0;
        $playerTickets = array();
        foreach($rooms as $roomId => $players) {
            $staticRoom = Static_CrossDbData::getFantasyRoomInfo($roomId);
            $itemId = $staticRoom['ticket_item_id'];
            foreach($players as $playerId => $teams) {
                if(!isset($playerTickets[$playerId])) {
                    $playerTickets[$playerId] = 0;
                }
                foreach($teams as $teamId => $num) {
                    $playerTickets[$playerId] += ($staticRoom['ticket_num'] * $num);
                }
            }
        }

        foreach($playerTickets as $playerId => $num) {
            $exchange = [];
            tt_reward_to_exchange([[Constant_Param::AWARD_TYPE_ITEM, $itemId, $num]], $exchange);
            M('User_Player')->setPlayerId($playerId)->exchange($exchange);
            Redis()->commitMulti();
            echo $playerId, ',', $num, PHP_EOL;
        }

        echo "OK", PHP_EOL;
    }
}
