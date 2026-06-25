<?php

/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Fantasy.php
 * 摘    要: 范特西控制器
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/11/13
 */
class FantasyController extends Parent_Controller_UserCommon {
    /** @var Model_User_FantasyRoom $model */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_FantasyRoom");
    }

    /**
     * @desc 获取房间列表
     * @throws Exception
     */
    public function getRoomListAction(){
        $type          = $this->get('type');
        $pageCount     = $this->get('page_count');
        $lastRoomId    = $this->get('last_room_id');
        $ticketMin     = $this->get('min_ticket');
        $ticketMax     = $this->get('max_ticket');

        if(!empty($type)){
            if(!isset(Model_User_FantasyRoom::$indexRoomType[$type])){
                E(Constant_Status::PARAM_ERROR);
            }
        }

        if(empty($pageCount) || !tt_is_int($pageCount)) {
            E(Constant_Status::PARAM_ERROR);
        }

        if(empty($lastRoomId) || !tt_is_int($lastRoomId)) {
            $lastRoomId = 0;
        }

        if(empty($ticketMin)) {
            $ticketMin = 0;
        }

        if(empty($ticketMax)) {
            $ticketMax = 0;
        }

        $roomList = $this->_model->getPublicRoomList($type, $pageCount, $lastRoomId, $ticketMin, $ticketMax);
        $this->response($roomList);
    }

    /**
     * @desc 获取房间信息(原 getStaticRoomAction)
     * @throws Exception
     */
    public function getRoomInfoAction(){
        $roomId = $this->get('room_id');
        $teamId = $this->get('team_id');

        if(empty($roomId) && empty($teamId)){
            E(Constant_Status::PARAM_ERROR);
        }
        //整型
        if(!tt_is_int($roomId) && !tt_is_int($teamId)){
            E(Constant_Status::PARAM_ERROR);
        }
        if($roomId) {
            $result = M('User_FantasyPlayerTeam')->getIndexInfo($roomId);
        } else {
            $result = M('User_FantasyPlayerTeam')->getIndexInfoByTeamId($teamId);
        }

        $this->response($result);
    }

    /**
     * @desc 获取房间球员列表
     *  @throws Exception
     */
    public function memberListAction() {
        $roomId = $this->get('room_id');
        $teamId = $this->get('team_id');

        if(empty($roomId) && empty($teamId)){
            E(Constant_Status::PARAM_ERROR);
        }
        //整型
        if(!tt_is_int($roomId) && !tt_is_int($teamId)){
            E(Constant_Status::PARAM_ERROR);
        }

        if($roomId) {
            $result = M('User_FantasyPlayerTeam')->getMemberListByRoomId($roomId);
        }
        else {
            $result = M('User_FantasyPlayerTeam')->getTeamMemberList($teamId);
        }

        $this->response($result);
    }

    /**
     * 房间下注
     * 房间ID
     * 下注(单注|多注)
     * 布阵信息
     *  @throws Exception
     */
    public function createPlayerMatchAction(){
        $data = $this->post();
        //房间ID
        $roomId = (int)$data['room_id'];
        //注数
        $matchNum = (int)$data['match_num'];
        //布阵详情(playerId1,playerId2...)
        $teamInfo = $data['team_info'];
        //是否快速购买
        $isQuick = $data['is_quick'] ?? 0;
        $isQuickRoom = $data['is_quick_room'] ?? false;

        //缺少必要参数
        if(!$roomId || !$matchNum || !$teamInfo || !tt_is_int($matchNum)){
            E(Constant_Status::PARAM_ERROR);
        }
        //整型
        if(!tt_is_int($roomId) || !tt_is_int($matchNum)){
            E(Constant_Status::PARAM_ERROR);

        }
        //下注数量不能小于1
        if($matchNum < 1){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_FantasyPlayerMatch')->createNewMatch($roomId,$matchNum,$teamInfo,$isQuick,$isQuickRoom);

        $this->response($result);
    }

    /**
     * @desc 获取快速下注房间id
     * @throws Exception
     */
    public function getQuickRoomIdAction() {
        $result = $this->_model->getQuickRoomId();

        $this->response($result);
    }

    /**
     * @desc 进入房间
     * @throws Exception
     */
    public function enterAction() {
        $roomId = (int)$this->get('room_id');
        if(empty($roomId) || !tt_is_int($roomId)){
            E(Constant_Status::FANTASY_ROOM_EMPTY);
        }

        $result = $this->_model->enterCheck($roomId);

        $this->response($result);
    }

    /**
     * 修改比赛阵容
     *  @throws Exception
     */
    public function editRoomMatchTeamAction() {
        $roomId = (int)$this->post('room_id');
        $teamId = (int)$this->post('team_id');
        $members = $this->post('team_info');
        //非空判断
        if(empty($teamId) || empty($members) || ($roomId && !tt_is_int($roomId)) || !tt_is_int($teamId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_FantasyPlayerMatch')->editRoomTeam($teamId, $members, $roomId);

        $this->response($result);
    }

    /**
     * 退出房间(相同阵容，相同房间 全部退出)
     * 房间参与人数- 总奖池-
     * 玩家参与房间次数-
     * 阵容下注数量-
     * 玩家门票+
     * Match置为已退款
     *  @throws Exception
     */
    public function quitRoomMatchAction(){
        $roomId = (int)$this->post('room_id');
        $teamId = (int)$this->post('team_id');
        //缺少必要参数
        if(!$roomId || !$teamId){
            E(Constant_Status::PARAM_ERROR);
        }
        //整型
        if(!tt_is_int($roomId) || !tt_is_int($teamId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_FantasyPlayerMatch')->quitMatch($roomId,$teamId);

        $this->response($result);
    }

    /**
     * @desc 已存阵容列表
     * @throws Exception
     */
    public function teamListAction() {
        $roomId      = $this->get('room_id', 0);
        $teamId      = $this->get('team_id', 0);
        $teamIndexId = $this->get('team_index_id', 0);
        $templateId  = $this->get('template_id', 0);

        if(empty($roomId) && empty($teamId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if(!empty($roomId) && !tt_is_int($roomId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        if(!empty($teamId) &&  !tt_is_int($teamId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = array();
        if ($teamIndexId){
            if($templateId) {
                $result = M('User_FantasyPlayerTeam')->getPkTeamIndexList($templateId, $teamIndexId);
            } else {
                $result = M('User_FantasyPlayerTeam')->getTeamListByTeamIndexId($teamIndexId);
            }
        }
        else if($roomId) {
            $result = M('User_FantasyPlayerTeam')->getIndexList($roomId);
        }
        else if ($teamId) {
            $result = M('User_FantasyPlayerTeam')->getTeamIndexList($teamId);
        }

        $this->response($result);
    }

    /**
     * 未开赛页
     *  @throws Exception
     */
    public function notBeginAction(){
        $pageCount = (int)$this->get('page_count', 30);
        $pageIndex = (int)$this->get('page_index', 1);

        $result = M('User_FantasyPlayerMatch')->getNotBeginMatch($pageCount, $pageIndex);

        $this->response($result);
    }

    /**
     * @desc 获取阵容数据
     * 根据阵容ID，房间ID获取球员数据详情
     * @throws Exception
     */
    public function getPlayerTeamDataAction(){
        //房间ID
        $roomId = $this->get('room_id');
        //阵容ID
        $teamId = $this->get('team_id');
        if(!$roomId || !$teamId){
            E(Constant_Status::PARAM_ERROR);
        }
        //整型
        if(!tt_is_int($roomId) || !tt_is_int($teamId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_FantasyPlayerTeam')->getPlayerTeamData($teamId ,$roomId);

        $this->response($result);
    }

    /**
     * 未开赛 参与玩家
     * 显示所有玩家在当前房间下注排名
     * @throws Exception
     */
    public function notBeginRankAction(){
        //房间ID
        $roomId = $this->get('room_id');
        if(!$roomId){
            E(Constant_Status::PARAM_ERROR);
        }
        //整型
        if(!tt_is_int($roomId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->getNotBeginRank($roomId);

        $this->response($result);
    }

    /**
     * 获取赛事详情
     * 携带房间ID
     * 显示当前房间关联的所有比赛
     * @throws Exception
     */
    public function getGameDetailAction(){
        //房间ID
        $roomId = $this->get('room_id');
        if(!$roomId){
            E(Constant_Status::PARAM_ERROR);
        }
        //整型
        if(!tt_is_int($roomId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_FantasyRoom')->getGameDetail($roomId);

        $this->response($result);
    }

    /**
     * 赛况
     * 直播中列表
     *  @throws Exception
     */
    public function matchingAction(){
        $pageCount = (int)$this->get('page_count', 30);
        $pageIndex = (int)$this->get('page_index', 1);

        $result = M('User_FantasyPlayerMatch')->getMatchingMatch($pageCount, $pageIndex);
        $this->response($result);
    }

    /**
     * 直播中|已完赛 投注排名
     * 显示所有玩家在当前房间下注排名
     */
    public function roomRankAction(){
        //房间ID
        $roomId = $this->get('room_id');
        $teamId = $this->get('team_id');
        //整型
        if(!tt_is_int($roomId) || !tt_is_int($teamId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_FantasyRoom')->getRoomRankList($roomId, $teamId);
        $this->response($result);
    }

    /**
     * 赛况-已结束
     *  @throws Exception
     */
    public function finishedAction(){
        $pageCount     = $this->get('page_count');
        $beginRoomId   = $this->get('begin_room_id');
        $lastIndex     = $this->get('last_index');
        if(empty($pageCount) || !tt_is_int($pageCount)) {
            E(Constant_Status::PARAM_ERROR);
        }

        if(empty($pageCount) || !tt_is_int($beginRoomId)) {
            $beginRoomId = 0;
        }
        if(empty($lastIndex) || !tt_is_int($lastIndex)) {
            $lastIndex = 0;
        }
        $result = M('User_FantasyPlayerMatch')->getFinishedMatch($pageCount, $beginRoomId, $lastIndex);

        $this->response($result);
    }

    /**
     * 房间详情
     * 奖金分配
     * @throws Exception
     */
    public function roomDetailAction(){
        $roomId = (int)$this->get('room_id');
        if(empty($roomId) || !tt_is_int($roomId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getRoomDetail($roomId);
        $this->response($result);
    }

    /**
     * 比赛球员信息
     * @throws Exception
     */
    public function matchMemberInfoAction(){
        //房间ID
        $roomId = (int)$this->get('room_id');
        //阵容ID
        $lineupId = (int)$this->get('lineup_id');
        // 球员位置
        $position = (int)$this->get('position', 1);
        // 最后的排行
        $lastRank = (int)$this->get('last_rank', 10);

        if(!$roomId || !$lineupId){
            E(Constant_Status::PARAM_ERROR);
        }

        if (!$position) {
            E(Constant_Status::PARAM_ERROR);
        }

        //整型
        if(!tt_is_int($roomId) || !tt_is_int($lineupId)){
            E(Constant_Status::PARAM_ERROR);
        }

        //房间不存在
        $result =$this->_model->getRoomMemberInfo($roomId, $position, $lineupId, $lastRank);

        $this->response($result);
    }

    /**
     * @desc 领奖中心
     * @throws Exception
     */
    public function getRoomRewardListAction() {
        $pageCount           = $this->get("page_count", 5);
        $lastIndex           = $this->get("last_index", 0);
        $lastRewardMatchType = $this->get("last_reward_match_type", 0);
        $lastId              = $this->get("last_id", 0);

        if(empty($pageCount) || !tt_is_int($pageCount)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_FantasyPlayerTeam')->getRewardList($pageCount, $lastIndex, $lastRewardMatchType, $lastId);

        $this->response($result);
    }

    /**
     * 榜单列表(支持混服)
     * @throws Exception
     */
    public function getPeriodRankListAction(){
        $cycle        = $this->get('cycle');
        $lastId       = $this->get('last_id', 0);
        $gameType     = $this->get('game_type');
        $selectPeriod = $this->get('select_period', 0);
        $pageCount    = $this->get('page_count', 10);

        if (empty($cycle) || !$gameType) {
            E(Constant_Status::PARAM_ERROR);
        }

        if (!tt_is_int($gameType)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $data = M('User_FantasyRank')->getPeriodRankList($cycle, $gameType, $lastId, $pageCount,$selectPeriod);

        $this->response($data);
    }

    /**
     * @desc 球员详情页
     * @throws Exception
     */
    public function memberDetailAction(){
        $memberId = $this->get('member_id');
        if( empty($memberId)){
            E(Constant_Status::PARAM_ERROR);
        }
        if( !tt_is_int($memberId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getMemberDetail($memberId);
        $this->response($result);
    }

    /**
     * @desc 获取相同阵容索引的房间列表
     * @throws Exception
     */
    public function sameTeamIndexRoomAction(){
        $teamId = $this->get('team_id');
        if(empty($teamId) || !tt_is_int($teamId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $roomList = $this->_model->sameTeamIndexRoom($teamId);
        $this->response($roomList);
    }

    /**
     * 观察他人队伍
     */
    public function viewTeamAction() {
        $matchId = $this->get('match_id');
        //不做整型强校验， 可能是字符串
        if(empty($matchId)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_FantasyPlayerMatch')->viewTeam($matchId);
        $this->response($result);
    }

    /**
     * @desc 获取范特西之王排行榜
     * @throws Exception
     */
    public function getKingRankListAction(){
        $stageId      = $this->get('stage_id', 0);
        $pageCount    = $this->get('page_count', 10);

        if (!tt_is_int($stageId) || !tt_is_int($pageCount)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $data = M('User_FantasyRank')->getKingRankList($stageId, $pageCount);

        $this->response($data);
    }

    /**
     * 创建已存阵容(只布阵,不下注房间)
     */
    public function onlyTeamAction() {
        $data = $this->post();
        //房间ID
        $roomId = (int)$data['room_id'];
        //布阵详情(playerId1,playerId2...)
        $teamInfo = $data['team_info'];

        //缺少必要参数
        if(!$roomId || !$teamInfo){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_FantasyPlayerTeam')->onlyTeam($roomId, $teamInfo);

        $this->response($result);
    }
}