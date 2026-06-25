<?php
class ArenaapiController extends Parent_Controller_Web_Api {
    public function init()
    {
        $this->privateKey = C('CENTER_CONFIG.app_key');
        parent::init();
    }
    /**
     * 获取玩家战力信息
     * @throws Exception
     */
    public function getPlayerAbilityListAction(){
        $result =  M('User_Arena')->getPlayerAbilityList();
        $this->response($result);
    }

    /**
     * @desc 被挑战者发放奖励
     * @return void
     * @throws Exception
     */
    public function popularChallengedRewardAction(){
        $playerId = (int)$this->post('player_id', 0);
        $messageId = (int)$this->post('message_id', 0);

        if (empty($playerId) || empty($messageId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result =  M('User_Arena')->popularChallengedReward($playerId, $messageId);
        $this->response($result);
    }

    /**
     * @desc 公会战发奖(淘汰赛)
     * @throws Exception
     */
    public function sendArenaOutRewardAction(){
        $period =   $this->post('period');
        $periodIndex =   $this->post('period_index');
        $round =   $this->post('round');
        $playerId =   $this->post('player_id');
        $lineupSubType =  $this->post('lineup_sub_type');

        if(empty($period) || empty($playerId) || empty($periodIndex) || empty($round) || empty($lineupSubType)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result =  M('User_Arena')->sendArenaOutReward($period, $periodIndex, $round, $playerId, $lineupSubType);
        $this->response($result);
    }

    /**
     * 拷贝阵容
     * @return void
     * @throws Exception
     */
    public function copyLineupAction(){
        $period = $this->post('period');
        $periodIndex = $this->post('period_index');
        $playerId = $this->post('player_id');
        $sourceLineupType = $this->post('source_lineup_type');
        $targetLineupType = $this->post('target_lineup_type');
        $targetLineupSubType = $this->post('target_lineup_sub_type');

        if(!tt_is_int($period) || !tt_is_int($periodIndex) || !tt_is_int($sourceLineupType) || !tt_is_int($playerId) || !tt_is_int($targetLineupType) || !tt_is_int($targetLineupSubType)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Arena')->copyLineup($period, $periodIndex, $playerId, $sourceLineupType, $targetLineupType, $targetLineupSubType);
        $this->response($result);
    }

}
