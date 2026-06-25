<?php
class NationController extends Parent_Controller_UserCommon {

    /**
     * 玩家全国大赛状态
     */
    public function playerStatusAction(){
        $result = M('User_Nation')->status(0);
        $this->response($result);
    }


    /**
     * 全国大赛状态
     */
    public function statusAction(){
        $result = M('User_Nation')->status(1);
        $this->response($result);
    }

    /**
     * 我的县大赛比赛列表
     */
    public function myMatchListAction(){
        $result = M('User_Nation')->myMatchList(1);
        $this->response($result);
    }

    /**
     * 我的全国大赛比赛列表
     */
    public function myNationMatchListAction(){
        $result = M('User_Nation')->myMatchList(2);
        $this->response($result);
    }

    /**
     * 县种子队当前状态(只关注县大赛的状态)
     */
    public function countrySeedListAction(){
        $countryId = $this->post('country_id', 0);
        if(!tt_is_int($countryId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Nation')->countrySeedList($countryId);
        $this->response($result);
    }

    /**
     * 历史参与记录
     * @throws Exception
     */
    public function historyListAction(){
        $result = M('User_Nation')->historyList();
        $this->response($result);
    }

    /**
     * 历届冠军
     */
    public function championListAction(){
        $result = M('User_Nation')->championList();
        $this->response($result);
    }

    /**
     * 查看战报
     */
    public function scanOutReportAction(){
        $result = M('User_Nation')->scanOutReport();
        $this->response($result);
    }

    /**
     * 抽签首页
     */
    public function drawIndexAction(){
        $result = M('User_Nation')->drawIndex();
        $this->response($result);
    }

    /**
     * 抽签详情
     */
    public function drawDetailAction(){
        $countryId = $this->post('country_id', 0);
        $result = M('User_Nation')->drawDetail($countryId, 0);
        $this->response($result);
    }

    /**
     * 猜冠军
     */
    public function oddsChampionAction(){
        $result = M('User_Nation')->drawDetail(0, 1);
        $this->response($result);
    }

    /**
     * 玩家抽签
     */
    public function drawNationAreaAction(){
        $result = M('User_Nation')->drawNationArea();
        $this->response($result);
    }

    /**
     * 按区筛选 抽签结果对阵
     * @throws Exception
     */
    public function getDrawMatchListAction(){
        $area = $this->post('area', 0);
        if(!tt_is_int($area)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Nation')->getDrawMatchList($area);
        $this->response($result);
    }

    /**
     * 大赛奖励
     */
    public function roundRewardListAction(){
        $result = M('User_Nation')->roundRewardList();
        $this->response($result);
    }

    /**
     * 按区按轮数按分区筛选县大赛比赛
     * @throws Exception
     */
    public function countryMatchListAction(){
        $countryId = $this->post('country_id', 1);
        $round = $this->post('round', 0);
        $area = $this->post('area', 0);

        if(!tt_is_int($countryId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Nation')->countryMatchList($countryId, $round, $area);
        $this->response($result);
    }

    /**
     * 按轮数筛选全国大赛比赛
     * @throws Exception
     */
    public function nationRoundMatchListAction(){
        $round = $this->post('round', 0);
        $result = M('User_Nation')->nationRoundMatchList($round);
        $this->response($result);
    }

    /**
     * 获取全国大赛荣誉
     */
    public function getNationHonorAction(){
        $result = M('User_Nation')->getNationHonor();
        $this->response($result);
    }

    /**
     * 竞猜冠军
     * @throws Exception
     */
    public function supportChampionAction(){
        $supportStr = $this->post('str', '');
        $supportNum = $this->post('num', 0);
        if(!tt_is_int($supportNum) || empty($supportStr)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Nation')->supportChampion($supportStr, $supportNum);
        $this->response($result);
    }

    /**
     * 竞猜全国大赛比赛胜者
     * @throws Exception
     */
    public function supportNationMatchAction(){
        $matchId = $this->post('match_id', 0);
        $supportStr = $this->post('str', '');
        $supportNum = $this->post('num', 0);
        if(!tt_is_int($matchId) || empty($supportStr) || !tt_is_int($supportNum)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Nation')->supportNationMatch($matchId, $supportStr,$supportNum);
        $this->response($result);
    }

    /**
     * 获取竞猜奖励
     */
    public function getOddsRewardAction(){
        $result = M('User_Nation')->getOddsReward();
        $this->response($result);
    }

    /**
     * 参与列表
     * 1=本服 2=本区 3=公会 4=全服
     * @throws Exception
     */
    public function joinListAction(){
        $type = $this->post('type', 0);
        $isLive = $this->post('is_live', 0);
        if(!tt_is_int($type) ){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Nation')->joinList($type, $isLive);
        $this->response($result);
    }

    /**
     * 服务器积分榜单
     */
    public function serverScoreRankAction(){
        $result = M('User_Nation')->serverScoreRank();
        $this->response($result);
    }

    /**
     * 获取玩家最近一场未结束的比赛
     * @throws Exception
     */
    public function getPlayerNextMatchAction(){
        $playerStr = $this->post('player_str', "");
        if(empty($playerStr)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Nation')->getPlayerNextMatch($playerStr);
        $this->response($result);
    }

    /**
     * 获取服务器最近未结束的3场推荐比赛（战力倒序）
     * @throws Exception
     */
    public function getServerNextMatchAction(){
        $bigServerId = $this->post('big_server_id', 0);
        $subServerId = $this->post('server_id', 0);
        if(!tt_is_int($bigServerId) || !tt_is_int($subServerId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Nation')->getServerNextMatch($bigServerId, $subServerId);
        $this->response($result);
    }

    /**
     * 获取连带奖励
     */
    public function relatedRewardListAction(){
        $result = M('User_Nation')->relatedRewardList();
        $this->response($result);
    }

    /**
     * 跨服获取玩家名片信息
     * @throws Exception
     */
    public function getCenterPlayerNameCardAction(){
        $bigServerId = $this->post('big_server_id', 0);
        $userCode = $this->post('user_code', "");
        $lineupType = $this->post('lineup_type', Model_User_Lineup::LINEUP_TYPE_NATION);

        if(!tt_is_int($bigServerId)  || empty($userCode)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Nation')->getCenterPlayerNameCard($bigServerId, $userCode, $lineupType);
        $this->response($result);
    }

    /**
     * 跨服获取玩家阵容信息
     * @throws Exception
     */
    public function getCenterLineupInfoAction(){
        $bigServerId = $this->post('big_server_id', 0);
        $lineupId = $this->post('lineup_id', 0);
        if(!tt_is_int($bigServerId) || empty($lineupId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Nation')->getCenterLineupInfo($bigServerId, $lineupId);
        $this->response($result);
    }

    /**
     * 生涯奖励列表
     */
    public function careerListAction(){
        $result = M('User_Nation')->careerList();
        $this->response($result);
    }

    /**
     * 生涯领奖
     * @throws Exception
     */
    public function rewardCareerAction(){
        $id = $this->post('id', 0);
        if(!tt_is_int($id)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Nation')->rewardCareer($id);
        $this->response($result);
    }

    /**
     * 一键领取生涯奖励
     */
    public function oneKeyReceiveCareerRewardAction(){
        $result = M('User_Nation')->oneKeyReceiveCareerReward();
        $this->response($result);
    }

    /**
     * 比赛阵容对比
     */
    public function matchDiffAction() {
        $matchId = $this->get('match_id', 0);
        if(!tt_is_int($matchId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Nation')->matchDiff($matchId);
        $this->response($result);
    }


    
}
