<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Societygvg.php
 * 摘    要: 联盟对抗控制器
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/8/1
 */

class SocietygvgController extends Parent_Controller_UserCommon {
    /** @var Model_User_SocietyGvg $model */
    private $_model;
    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_SocietyGvg");
    }

    /**
     * 创建小队
     */
    public function createTeamAction() {
        $verifyType = $this->post('verify_type', 1);
        if (!tt_is_int($verifyType) || !in_array($verifyType, [1, 2])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->createTeam($verifyType);
        $this->response($result);
    }

    /**
     * 分享小队
     */
    public function shareTeamAction() {
        $result = $this->_model->shareTeam();
        $this->response($result);
    }

    /**
     * 小队详情
     */
    public function getTeamInfoAction() {
        $result = $this->_model->getTeamInfo();
        $this->response($result);
    }

    /**
     * 小队列表(同联盟下)
     */
    public function getTeamListAction() {
        $result = $this->_model->getTeamList();
        $this->response($result);
    }

    /**
     * 加入小队
     */
    public function joinTeamAction() {
        $teamId = $this->post('team_id', 0);
        if (!tt_is_int($teamId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->joinTeam($teamId);
        $this->response($result);
    }

    /**
     * 小队审核列表
     */
    public function getTeamAuditListAction() {
        $result = $this->_model->getTeamAuditList();
        $this->response($result);
    }

    /**
     * 队长审核通过|拒绝
     */
    public function auditTeamAction() {
        $userCode = $this->post('user_code', '');
        $pass = (int)$this->post('pass', 0);
        if (empty($userCode)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->auditTeam($userCode, $pass == 1);
        $this->response($result);
    }

    /**
     * 队长保存设置
     */
    public function saveTeamSettingAction() {
        $verifyType = $this->post('verify_type', 1);
        if (!tt_is_int($verifyType)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->saveTeamSetting($verifyType);
        $this->response($result);
    }

    /**
     * 退出小队(队长解散小队)
     */
    public function quitTeamAction() {
        $result = $this->_model->quitTeam();
        $this->response($result);
    }

    /**
     * 队长踢出玩家
     */
    public function kickOutTeamAction() {
        $userCode = $this->post('user_code', '');
        if (empty($userCode)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->kickOutTeam($userCode);
        $this->response($result);
    }

    /**
     * 小队士气提升
     */
    public function moraleTeamAction() {
        $result = $this->_model->moraleTeam();
        $this->response($result);
    }

    /**
     * 小队布阵列表
     */
    public function teamLineupListAction() {
        $result = $this->_model->teamLineupList();
        $this->response($result);
    }

    /**
     * 小队队长布阵
     */
    public function teamLineupAction() {
        $userCodeRankList = $this->post('rank_list', []);
        $isRandPos        = (int)$this->post('is_rand_pos', 0);

        if (!is_array($userCodeRankList)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->teamLineup($userCodeRankList, $isRandPos);
        $this->response($result);
    }

    /**
     * @desc 获取小组赛赛程
     * @return void
     */
    public function getScheduleAction(){
        $teamId = $this->get('team_id', 0);
        $leagueId = $this->get('league_id', 0);

        $result = $this->_model->getSchedule($teamId, $leagueId);
        $this->response($result);
    }

    /**
     * @desc 获取父比赛信息
     * @return void
     */
    public function getParentMatchInfoAction(){
        $parentMatchId = $this->get('parent_match_id', 0);
        if (!tt_is_int($parentMatchId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getParentMatchInfo($parentMatchId);
        $this->response($result);
    }

    /**
     * @desc 获取小组榜
     * @return void
     */
    public function getLeagueRankAction(){
        $leagueId = $this->get('league_id', 0);

        $result = $this->_model->getLeagueRank($leagueId);
        $this->response($result);
    }

    /**
     * @desc 获取赛区列表
     * @return void
     */
    public function getLeagueListAction(){
        $type = $this->get('type', 1);
        if (!tt_is_int($type)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getLeagueList($type);
        $this->response($result);
    }

    /**
     * 获取公会战联盟榜排名
     * @return void
     * @throws Exception
     */
    public function getSocietyGvgRankListAction(){
        $result = $this->_model->getSocietyGvgRankList();
        $this->response($result);
    }

    /**
     * 获取公会战小队榜排名
     * @return void
     * @throws Exception
     */
    public function getSocietyGvgTeamRankListAction(){
        $result = $this->_model->getSocietyGvgTeamRankList();
        $this->response($result);
    }

    /**
     * 获取公会战比赛阶段胜场次数奖励
     * @return void
     * @throws Exception
     */
    public function getPointsRewardListAction(){
        $type = $this->get('type');
        $matchType = $this->get('match_type');
        if (!tt_is_int($type) || !tt_is_int($matchType)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getPointsRewardList($type, $matchType);
        $this->response($result);
    }

    /**
     * 领取公会战比赛阶段胜场次数奖励
     * @return void
     * @throws Exception
     */
    public function receivePointsRewardAction(){
        $pointsId = $this->post('points_id');
        if (!tt_is_int($pointsId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->receivePointsReward($pointsId);
        $this->response($result);
    }

    /**
     * 联盟荣誉
     * @return void
     * @throws Exception
     */
    public function getSocietyHonorTypeListAction() {
        $type    = $this->get("type");
        $offset  = (int)$this->get('offset', 0);

        if (empty($type) || !tt_is_int($type)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getSocietyHonorTypeList($type, $offset);

        $this->response($result);
    }

    /**
     * @desc 获取淘汰赛赛赛程
     * @return void
     */
    public function getOutScheduleAction(){
        $teamId = $this->get('team_id', 0);
        $leagueId = $this->get('league_id', 0);
        $round = $this->get('round', 0);

        $result = $this->_model->getOutSchedule($teamId, $leagueId, $round);
        $this->response($result);
    }

    /**
     * 联盟公会宝藏列表
     * @return void
     * @throws Exception
     */
    public function getSocietyGvgWightRewardAction() {
        $result = $this->_model->getSocietyGvgWightReward();
        $this->response($result);
    }

    /**
     * 领取联盟公会宝藏列表
     * @return void
     * @throws Exception
     */
    public function receiveSocietyGvgWightRewardAction() {
        $type = $this->post('type');
        $num = (int)$this->post('num', 1);
        if(!tt_is_int($type)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->receiveSocietyGvgWightReward($type, $num);
        $this->response($result);
    }

    /**
     * @desc 获取公会战状态
     * @return void
     * @throws Exception
     */
    public function getSocietyGvgStatusAction(){
        $result = $this->_model->getSocietyGvgStatus();
        $this->response($result);
    }

    /**
     * @desc 获取公会战信息
     * @return void
     * @throws Exception
     */
    public function getSocietyGvgInfoAction(){
        $result = $this->_model->getSocietyGvgInfo();
        $this->response($result);
    }

    /**
     * @desc 获取淘汰赛奖励
     * @return void
     * @throws Exception
     */
    public function getOutRewardListAction(){
        $type = $this->get('type', 2);
        if(empty($type) || !tt_is_int($type)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getOutRewardList($type);
        $this->response($result);
    }

    /**
     * 获取公会战玩家名人堂
     * @return void
     * @throws Exception
     */
    public function getSocietyGvgPlayerHonorListAction() {
        $result = $this->_model->getSocietyGvgPlayerHonorList();
        $this->response($result);
    }

    /**
     * 我的联盟战绩
     */
    public function getPlayerHistoryAction() {
        $result = $this->_model->getPlayerHistory();
        $this->response($result);
    }

    /**
     * @desc 获取士气配置
     */
    public function getMoraleConfigAction() {
        $result = $this->_model->getMoraleConfig();
        $this->response($result);
    }
}