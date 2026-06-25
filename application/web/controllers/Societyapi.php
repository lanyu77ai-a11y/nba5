<?php
class SocietyapiController extends Parent_Controller_Web_Api {
    public function init()
    {
        $this->privateKey = C('CENTER_CONFIG.app_key');
        parent::init();
    }
    /**
     * 获取工会信息
     * @throws Exception
     */
    public function getSocietyInfoAction(){
        $societyId = $this->post('society_id', 0);
        if(empty($societyId) || !tt_is_int($societyId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result =  M('User_Society')->getSocietyInfo($societyId);
        $this->response($result);
    }

    /**
     * @desc 公会战发奖(淘汰赛)
     * @throws Exception
     */
    public function sendSocietyGvgOutRewardAction(){
        $period =   $this->post('period');
        $periodIndex =   $this->post('period_index');
        $leagueTeamId =   $this->post('league_teamId');

        if(empty($period) || !tt_is_int($period) || !tt_is_int($periodIndex)){
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($leagueTeamId) || !tt_is_int($leagueTeamId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result =  M('User_SocietyGvg')->sendSocietyGvgOutReward($period, $periodIndex, $leagueTeamId);
        $this->response($result);
    }

}
