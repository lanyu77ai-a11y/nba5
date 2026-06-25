<?php
class NationapiController extends Parent_Controller_Web_Api {
    public function init()
    {
        $this->privateKey = C('CENTER_CONFIG.app_key');
        parent::init();
    }
    /**
     * 筛选全国大赛参赛玩家列表
     * @throws Exception
     */
    public function selectNationPlayerAction(){
        $period =   $this->post('period', 0);
        $bigServerId =   $this->post('big_server_id', 0);
        $isAllServer =   $this->post('is_all', 0);
        $startServerId =   $this->post('start_server_id');
        $endServerId =   $this->post('end_server_id');
        $count =   $this->post('all_count', 0);
        $seasonLevel =   $this->post('season_level', 0);
        if(empty($period) || !tt_is_int($period)){
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($bigServerId) || !tt_is_int($bigServerId)){
            E(Constant_Status::PARAM_ERROR);
        }
        if(!tt_is_int($count) ){
            E(Constant_Status::PARAM_ERROR);
        }
        $result =  M('User_Nation')->selectAblePlayer($period, $bigServerId, $isAllServer, $startServerId, $endServerId, $count, $seasonLevel);
        $this->response($result);
    }

    /**
     * 获取玩家战斗信息
     * @throws Exception
     */
    public function getPlayerFightInfoAction(){
        $playerServerId =   $this->post('sub_server_id');
        $playerId = $this->post('player_id');
        $isHost = $this->post('is_host');
        $costAgreement = $this->post('cost_agreement', 0);
        $debuffIds = $this->post('debuff_ids');
        $fightType = $this->post('fight_type');
        $lineupType = $this->post('lineup_type', 0);
        $lineupSubType = $this->post('lineup_subtype', 0);
        $fightSubtype = $this->post('fight_subtype', 0);
        $others = $this->post('others', []);

        if(!tt_is_int($lineupType) || !tt_is_int($playerId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_Nation')->getPlayerFightInfo($playerServerId, $playerId, $isHost, (int)$costAgreement, $debuffIds, $fightType, $lineupType, $fightSubtype, $lineupSubType, $others);
        $this->response($result);
    }

    /**
     * 全国大赛发奖
     * @throws Exception
     */
    public function sendNationRewardAction(){
        $bigServerId =   $this->post('server_id');
        $subServerId =   $this->post('sub_server_id');
        $period =   $this->post('period');
        $periodIndex =   $this->post('period_index');
        $playerId =   $this->post('player_id');
        $outType =   $this->post('out_type');
        if(empty($bigServerId) || !tt_is_int($bigServerId)){
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($subServerId) || !tt_is_int($subServerId)){
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($period) || !tt_is_int($period) || !tt_is_int($periodIndex)){
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($playerId) || !tt_is_int($playerId)){
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($outType) || !tt_is_int($outType)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result =  M('User_Nation')->sendNationReward($bigServerId, $subServerId, $period, $periodIndex, $playerId, $outType);
        $this->response($result);
    }

    /**
     * 获取玩家名片
     * @throws Exception
     */
    public function getCenterPlayerNameCardAction(){
        $bigServerId =   $this->post('big_server_id');
        $userCode = $this->post('user_code');
        $lineupType = $this->post('lineup_type', Model_User_Lineup::LINEUP_TYPE_NATION);
        if(!tt_is_int($bigServerId) || empty($userCode) || $bigServerId != C('CENTER_CONFIG.server_id')){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Friends')->getPlayerNameCard($userCode, $lineupType , 1);
        $this->response($result);
    }

    /**
     * 获取玩家阵容信息
     * @throws Exception
     */
    public function getCenterLineupInfoAction(){
        $bigServerId =   $this->post('big_server_id');
        $lineupId = $this->post('lineup_id');
        if(!tt_is_int($bigServerId) || empty($lineupId) || $bigServerId != C('CENTER_CONFIG.server_id')){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Lineup')->getOtherLineupInfo($lineupId);
        $this->response($result);
    }

    /**
     * @desc 根据类型获取玩家阵容信息
     * @throws Exception
     */
    public function getCenterLineupInfoByTypeAction(){
        $bigServerId = $this->post('big_server_id');
        $playerId = $this->post('player_id');
        $lineupType = $this->post('lineup_type');
        $subtype = $this->post('subtype');

        if(!tt_is_int($bigServerId) || empty($playerId) || !tt_is_int($playerId)  || empty($lineupType) || !tt_is_int($lineupType) || $bigServerId != C('CENTER_CONFIG.server_id')){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Lineup')->getOtherLineupInfoByType($playerId, $lineupType, $subtype);
        $this->response($result);
    }

    /**
     * 玩家生涯数据++
     * @throws Exception
     */
    public function addNationCareerNumAction(){
        $period =   $this->post('period');
        $periodIndex =   $this->post('period_index');
        $playerIds =   $this->post('player_ids');
        $type =   $this->post('type');
        $subType =   $this->post('sub_type');
        $isDraw =   $this->post('is_draw', 0);

        if(!tt_is_int($type)  || !tt_is_int($period) || !tt_is_int($periodIndex)){
            E(Constant_Status::PARAM_ERROR);
        }
        if($isDraw){
            $result = M('User_Nation')->addDraw($period, $periodIndex);
        }else{
            $result = M('User_Nation')->addNationCareerNum($period, $periodIndex, $playerIds, $type, $subType);
        }
        $this->response($result);
    }

    /**
     * 获取玩家全国大赛比赛信息
     * @throws Exception
     */
    public function getNationMatchPlayerAction(){
        $bigServerId =   $this->post('big_server_id');
        $userCode = $this->post('user_code');
        $lineupType = (int)$this->post('lineup_type', Model_User_Lineup::LINEUP_TYPE_NATION);
        $lineupSubType = (int)$this->post('lineup_subtype', 0);
        if(!tt_is_int($bigServerId) || empty($userCode) || $bigServerId != C('CENTER_CONFIG.server_id')){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Nation')->getNationMatchPlayer($userCode, $lineupType, $lineupSubType);
        $this->response($result);
    }

    /**
     * 战斗前的debuff组装
     * @throws Exception
     */
    public function getFightPlayerDebuffIdsAction(){
        $playerServerId = $this->post('sub_server_id');
        $playerId = $this->post('player_id');
        $lineupType = $this->post('lineup_type');
        $lineupSubType = $this->post('lineup_subtype');

        if(!tt_is_int($lineupType) || !tt_is_int($playerId) ){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Nation')->getFightPlayerDebuffIds($playerServerId, $playerId, $lineupType, $lineupSubType);
        $this->response($result);
    }

}
