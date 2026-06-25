<?php
class Model_Center_Ladder extends Model_Center_Base {
   public function getCenterPlayerFightDebuffIds($playerId, $serverId,$isCross,$lineupType)
    {
        if (!$isCross) {
            return M('User_Ladder')->getPlayerFightDebuffIds($playerId, $lineupType);
        }
        $url = C('CENTER_CONFIG.url') . "/Ladderapi/getCenterPlayerFightDebuffIds";
        $data = array(
            'server_id' => $serverId,
            'player_id' => $playerId,
            'lineup_type' => $lineupType,
        );
        $data['sign'] = M('Common_Sign', C('CENTER_CONFIG.private_key'))->getSign($data);

        $result = tt_send_post($url, $data);
        $result = json_decode($result, true);

        if (!isset($result['status'])) {
            E(Constant_Status::LINEUP_NOT_EXIST, $result['message'] ?? '');
        }
        return $result['result'];
    }

     public function getBatchCenterPlayerInfo($playerIds, $serverId, $isCross, $lineupType)
    {
        if (!$isCross) {
            $result = [];
            foreach ($playerIds as $playerId) {
                $result[$playerId] = M('User_Ladder')->getPlayerInfo($playerId, $lineupType);
            }
            return $result;
        }
        
        $url = C('CENTER_CONFIG.url') . "/Ladderapi/getCenterBatchPlayerInfo";
        $data = [
            'server_id' => $serverId,
            'player_ids' => $playerIds,
            'lineup_type' => $lineupType,
        ];
        $data['sign'] = M('Common_Sign', C('CENTER_CONFIG.private_key'))->getSign($data);
        
        $result = tt_send_post($url, $data);
        $result = json_decode($result, true);
        
        if (!isset($result['status'])) {
            E(Constant_Status::LINEUP_NOT_EXIST, $result['message'] ?? '');
        }
        return $result['result'] ?? [];
    }

    public function getCenterPlayerInfo($playerId, $serverId,$isCross, $lineupType)
    {
        if (!$isCross) {
            return M('User_Ladder')->getPlayerInfo($playerId, $lineupType);
        }
        $url = C('CENTER_CONFIG.url') . "/Ladderapi/getCenterPlayerInfo";
        $data = array(
            'server_id' => $serverId,
            'player_id' => $playerId,
            'lineup_type' => $lineupType,
        );
        $data['sign'] = M('Common_Sign', C('CENTER_CONFIG.private_key'))->getSign($data);

        $result = tt_send_post($url, $data);
        $result = json_decode($result, true);

        if (!isset($result['status'])) {
            E(Constant_Status::LINEUP_NOT_EXIST, $result['message'] ?? '');
        }
        return $result['result'];
    }

    public function getCenterPlayerFightInfo($playerId, $serverId, $isCross, $lineupType, $fightType, $isHost = false, $debuffIds = [],$others=[])
    {
        if (!$isCross) {
            return M('User_Ladder')->getPlayerFightInfo($playerId, $lineupType, $fightType, $isHost, $debuffIds,$others);
        }
        $url = C('CENTER_CONFIG.url') . "/Ladderapi/getCenterPlayerFightInfo";
        $data = array(
            'server_id' => $serverId,
            'player_id' => $playerId,
            'lineup_type' => $lineupType,
            'fight_type' => $fightType,
            'is_host' => $isHost,
            'debuff_ids' => $debuffIds,
        );
        $data['sign'] = M('Common_Sign', C('CENTER_CONFIG.private_key'))->getSign($data);

        $result = tt_send_post($url, $data);
        $result = json_decode($result, true);

        if (!isset($result['status'])) {
            E(Constant_Status::LINEUP_NOT_EXIST, $result['message'] ?? '');
        }
        return $result['result'];
    }


     public function getCenterFightReport($report)
    {
        $url = C('CENTER_CONFIG.url') . "/Ladderapi/getCenterFightReport";
        $data = array(
            'report_id' => $report[0],
        );
        $data['sign'] = M('Common_Sign', C('CENTER_CONFIG.private_key'))->getSign($data);

        $result = tt_send_post($url, $data);
        $result = json_decode($result, true);
        $fightReport = $result['result'] ?? [];
        $host = $guest = [];
        if (!empty($fightReport['host'])){
            $host = json_decode($fightReport['host'], true);
        }
        if (!empty($fightReport['guest'])){
            $guest = json_decode($fightReport['guest'], true);
        }        
        if (!empty($fightReport['match_live'])){
            $match_live = json_decode($fightReport['match_live'], true);
        }
        $isWin =  $match_live['guest_score'] > $match_live['host_score'];
        $match_info = array(
            'report_id'     => $report[0],
            'host_score'    => $match_live['host_score'],
            'guest_score'   => $match_live['guest_score'],
            'host_ability'  => $host['show_team']['team_ability'],
            'guest_ability' => $guest['show_team']['team_ability'],
            'host_player'   => $host['show_team'],
            'guest_player'  => $guest['show_team'],
            'season_rank' => $report[2],
            'previous_rank' =>  $report[1],
            'iswin' => $isWin ? 1 : 0,
            'is_cross' => 1,
            // 'reward' => !empty($exchangeRes) ? $exchangeRes : []
        );
        return $match_info;
    }

    public function centerCreateLadderSeason($serverId = 0,$startTime = 0 ){
        $url = C('CENTER_CONFIG.url') . "/Ladderapi/createLadderSeason";
        $data = array(
            'server_id' => $serverId,
            'start_time' => $startTime,
        );
        $data['sign'] = M('Common_Sign', C('CENTER_CONFIG.private_key'))->getSign($data);

        $result = tt_send_post($url, $data);
        $result = json_decode($result, true);
        return $result['status'] ?? false;
    }

   
}