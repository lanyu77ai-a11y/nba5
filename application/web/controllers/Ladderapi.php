<?php
class LadderapiController extends Parent_Controller_Web_Api {
    public function init()
    {
        parent::init();
    }

    #[Override]
    protected function inWhiteList()
    {
        return true;
    }

    public function deliverLadderRankRewardsAction(){
        $server_id = $this->post('server_id', 0);
        $is_cross = $this->post('is_cross', 0);
        $period = $this->post('period', 0);
        $result = M('User_Ladder')->deliverLastSeasonRewards($period, $server_id, $is_cross);
        $this->response($result);
    }

    public function getPlayerInfoAction(){
        $playerId = $this->post('player_id', 0);
        $lineupType = $this->post('lineup_type', 0);
        $result = M('User_Ladder')->getPlayerInfo($playerId, $lineupType);
        $this->response($result);
    }    

    public function getBatchPlayerInfoAction(){
        $playerIds = $this->post('player_ids', []);  // 玩家ID数组
        $lineupType = $this->post('lineup_type', 0);
        
        if (empty($playerIds)) {
            E(Constant_Status::PARAM_ERROR);
        }
        
        $result = [];
        foreach ($playerIds as $playerId) {
            $result[$playerId] = M('User_Ladder')->getPlayerInfo($playerId, $lineupType);
        }
        $this->response($result);
    }
    
    public function getPlayerFightInfoAction(){
        $playerId = $this->post('player_id', 0);
        $lineupType = $this->post('lineup_type', 0);
        $fightType = $this->post('fight_type', 0);
        $isHost = $this->post('is_host', 0);
        $debuffIds = $this->post('debuff_ids', []);
        $others = $this->post('others', []);
        $result = M('User_Ladder')->getPlayerFightInfo($playerId, $lineupType, $fightType, $isHost, $debuffIds,$others);
        $this->response($result);
    }

    public function getPlayerFightDebuffIdsAction(){
        $playerId = $this->post('player_id', 0);
        $lineupType = $this->post('lineup_type', 0);
        $result = M('User_Ladder')->getPlayerFightDebuffIds($playerId, $lineupType);
        $this->response($result);
    }
}

