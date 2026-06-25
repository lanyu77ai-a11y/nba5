<?php
/**
 * Copyright (c) 2024,大事科技
 * 文件名称:Arena.php
 * 摘    要: 联盟对抗控制器
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2024/11/20
 */

class ArenaController extends Parent_Controller_UserCommon {
    /** @var Model_User_Arena $model */
    private $_model;
    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_Arena");
    }

    /**
     * 竞技场首页
     * @return void
     * @throws Exception
     */
    public function getArenaIndexAction() {
        $result = $this->_model->getArenaIndex();
        $this->response($result);
    }

    /**
     * 竞技场积分赛匹配
     * @return void
     */
    public function matchPlayersAction() {
        $result = $this->_model->matchPlayers();
        $this->response($result);
    }

    /**
     * 购买积分赛匹配道具
     * @return void
     * @throws Exception
     */
    public function buyArenaPveItemAction() {
        $num = $this->post('num', 1);
        if (empty($num) || !tt_is_int($num)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->buyArenaPveItem($num);
        $this->response($result);
    }

    /**
     * 竞技场积分赛挑战
     * @return void
     * @throws Exception
     */
    public function arenaFightAction() {
        $arenaId = $this->post('arena_id', 0);
        if (empty($arenaId) || !tt_is_int($arenaId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->arenaFight($arenaId);
        $this->response($result);
    }

    /**
     * @desc 获取热门球队
     */
    public function getPopularListAction() {
        $offset  = (int)$this->get('offset', 0);
        $limit = (int)$this->get('limit', 50);

        $result = $this->_model->getPopularList($offset, $limit);
        $this->response($result);
    }

    /**
     * @desc 获取热门球队信息
     * @return void
     * @throws Exception
     */
    public function getPopularInfoAction(){
        $bigServerId = (int)$this->get('big_server_id', 0);
        $playerId = (int)$this->get('player_id', 0);

        if (empty($bigServerId) || !tt_is_int($bigServerId) || empty($playerId) || !tt_is_int($playerId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getPopularInfo($bigServerId, $playerId);
        $this->response($result);
    }

    /**
     * @desc 热门战斗
     * @return void
     * @throws Exception
     */
    public function popularFightAction(){
        $bigServerId = (int)$this->post('big_server_id', 0);
        $playerId = (int)$this->post('player_id', 0);
        $type  = $this->post('type', 1);

        if (empty($bigServerId) || !tt_is_int($bigServerId) || empty($playerId) || !tt_is_int($playerId) || empty($type) || !tt_is_int($type)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->popularFight($bigServerId, $playerId, $type);
        $this->response($result);
    }

    /**
     * @desc 获取玩家热门挑战战斗列表
     * @return void
     * @throws Exception
     */
    public function getPopularFightListAction(){
        $offset  = (int)$this->get('offset', 0);
        $limit = (int)$this->get('limit', 10);

        $result = $this->_model->getPopularFightList($offset, $limit);
        $this->response($result);
    }

    /**
     * @desc 获取热门挑战奖励
     * @return void
     * @throws Exception
     */
    public function getPopularRewardAction(){
        $result = $this->_model->getPopularReward();
        $this->response($result);
    }

    /**
     * 等级奖励列表
     * @return void
     */
    public function getArenaLevelRewardListAction() {
        $result = $this->_model->getArenaLevelRewardList();
        $this->response($result);
    }

    /**
     * @desc 获取宣言列表
     * @return void
     * @throws Exception
     */
    public function getTauntListAction(){
        $result = $this->_model->getTauntList();
        $this->response($result);
    }

    /**
     * @desc 选择胜利宣言
     * @throws Exception
     */
    public function selectTauntAction() {
        $id = $this->post('taunt_id', 0);
        if (empty($id) || !tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->selectTaunt($id);
        $this->response($result);
    }

    /**
     * 获取排行榜列表
     * @return void
     * @throws Exception
     */
    public function getArenaRankListAction() {
        $level = (int)$this->get('level', 0);//0总榜 1-5对应竞技场段位
        $result = $this->_model->getArenaRankList($level);
        $this->response($result);
    }

    /**
     * 公会积分榜单
     * @return void
     * @throws Exception
     */
    public function getArenaSocietyRankListAction() {
        $result = $this->_model->getArenaSocietyRankList();
        $this->response($result);
    }

    /**
     * @desc 获取战报积分详情
     * @return void
     */
    public function getReportScoreInfoAction() {
        $reportId = (int)$this->get('report_id', 0);
        if (empty($reportId) || !tt_is_int($reportId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getReportScoreInfo($reportId);
        $this->response($result);
    }

    /**
     * @desc 获取事件任务积分信息
     * @return void
     * @throws Exception
     */
    public function getEventFightTaskInfoAction() {
        $eventId = (int)$this->get('event_id', 0);

        if (empty($eventId) || !tt_is_int($eventId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getEventFightTaskInfo($eventId);
        $this->response($result);
    }

    /**
     * 获取赛程列表
     * @return void
     * @throws Exception
     */
    public function getScheduleListAction() {
        $period = (int)$this->get('period', 0);
        $round = (int)$this->get('round', 0);
        $leagueIndex = (int)$this->get('league_index');
        $result = $this->_model->getScheduleList($period, $round, $leagueIndex);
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
        $result = $this->_model->matchDiff($matchId);
        $this->response($result);
    }

    /**
     * 根据主赛程，获取子赛程列表
     * @return void
     * @throws Exception
     */
    public function getParentMatchInfoAction() {
        $matchId = $this->get('match_id', 0);
        if(!tt_is_int($matchId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getParentMatchInfo($matchId);
        $this->response($result);
    }

    /**
     * 积分是战报列表
     * @return void
     */
    public function getPevMatchListAction() {
        $result = $this->_model->getPevMatchList();
        $this->response($result);
    }

    /**
     * 获取每日奖励
     * @return void
     * @throws Exception
     */
    public function getArenaDayRewardListAction() {
        $result = $this->_model->getArenaDayRewardList();
        $this->response($result);
    }

    /**
     * 领取每日奖励
     * @return void
     * @throws Exception
     */
    public function receiveArenaDayRewardAction() {
        $id = $this->post('id', 0);
        if(!tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->receiveArenaDayReward($id);
        $this->response($result);
    }

    /**
     * 生涯奖励
     * @return void
     * @throws Exception
     */
    public function getArenaSeasonRewardListAction() {
        $result = $this->_model->getArenaSeasonRewardList();
        $this->response($result);
    }

    /**
     * 领取生涯奖励
     * @return void
     * @throws Exception
     */
    public function receiveArenaSeasonRewardAction() {
        $id = $this->post('id', 0);
        if(!tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->receiveArenaSeasonReward($id);
        $this->response($result);
    }

    /**
     * 名人堂
     * @return void
     * @throws Exception
     */
    public function getArenaHistoryDataAction() {
        $type = $this->get('type', 1);
        $period = (int)$this->get('period', 0);
        if(!tt_is_int($type) || empty($type)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getArenaHistoryData($type, $period);
        $this->response($result);
    }

    /**
     * 巅峰赛首页
     * @return void
     * @throws Exception
     */
    public function getArenaTopIndexAction() {
        $result = $this->_model->getArenaTopIndex();
        $this->response($result);
    }
}