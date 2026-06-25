<?php
/**
 * 赛季玩法
 */
class SeasonController extends Parent_Controller_UserCommon {

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $player = Redis("Player")->getPlayerById($this->playerId, array("server_id"));
        $staticServer = Static_Data::getServerInfo($player['server_id']);
    }


    /**
     * 是否加入本赛季
     */
    public function isJoinAction() {
        $result = M('User_Season')->isJoin();
        $this->response($result);
    }

    /**
     * 加入赛季
     * @return void
     */
    public function joinAction() {
        $level = (int)$this->post('level', 0);
        $result = M('User_Season')->join($level);
        $this->response($result);
    }

    /**
     * 玩家赛季信息
     */
    public function getTeamAction() {
        $week = $this->get('week', 0);
        $seasonType = $this->get('season_type',1);
        $seasonTeamId = $this->get('season_team_id', 0);
        //限时联赛
        if($seasonType == Model_User_Season::SEASON_TYPE_DEADLINE){
            if(!tt_is_int($seasonTeamId)){
                E(Constant_Status::PARAM_ERROR);
            }
            $result = M("User_DeadlineSeason")->getSeasonTeamInfo($seasonTeamId);
        }else{
            $result = M('User_Season')->getTeam($week);
        }

        $this->response($result);
    }

    /**
     * 玩家当前阶段
     */
    public function stageAction() {
        $seasonType = $this->get('season_type',1);
        $seasonTeamId = $this->get('season_team_id', 0);
        //限时联赛
        if($seasonType == Model_User_Season::SEASON_TYPE_DEADLINE){
            if(!tt_is_int($seasonTeamId)){
                E(Constant_Status::PARAM_ERROR);
            }
            $result = M("User_DeadlineSeason")->getSeasonStage($seasonTeamId);
        }else{
            $result = M('User_Season')->getStage();
        }
        $this->response($result);
    }

    /**
     * 常规赛赛程
     */
    public function scheduleAction() {
        $week = $this->get('week', 0);
        $selectDay = $this->get('day', 0);

        $seasonType = $this->get('season_type',1);
        $seasonTeamId = $this->get('season_team_id', 0);
        //限时联赛
        if($seasonType == Model_User_Season::SEASON_TYPE_DEADLINE){
            if (!tt_is_int($seasonTeamId)) {
                E(Constant_Status::PARAM_ERROR);
            }
            $result = M("User_DeadlineSeason")->getSeasonSchedule($seasonTeamId, $selectDay);
        }else{
            $result = M('User_Season')->schedule($week, $selectDay);
        }
        $this->response($result);
    }

    /**
     * 查看其他人赛程
     */
    public function teamScheduleAction() {
        $seasonTeamId = $this->get('team_id', 0);
        if (!tt_is_int($seasonTeamId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Season')->teamSchedule($seasonTeamId);
        $this->response($result);
    }

    /**
     * 比赛阵容对比
     */
    public function matchDiffAction() {
        $matchId = $this->get('match_id', 0);
        $result = M('User_Season')->matchDiff($matchId);
        $this->response($result);
    }

    /**
     * 常规赛每日赛程
     */
    public function dayScheduleAction() {
        $day = $this->get('day', 0);
        $seasonType = $this->get('season_type',1);
        $seasonTeamId = $this->get('season_team_id', 0);
        //限时联赛
        if($seasonType == Model_User_Season::SEASON_TYPE_DEADLINE){
            if (!tt_is_int($seasonTeamId)) {
                E(Constant_Status::PARAM_ERROR);
            }
            $result = M("User_Season")->daySchedule($day, $seasonTeamId);
        }else{
            $result = M('User_Season')->daySchedule($day);
        }
        $this->response($result);
    }

    /**
     * 附加赛赛程
     */
    public function playInScheduleAction() {
        $week = $this->get('week', 0);
        $onlyMe = $this->get('only_me', 0);

        $seasonType = $this->get('season_type',1);
        $seasonTeamId = $this->get('season_team_id', 0);
        //限时联赛
        if($seasonType == Model_User_Season::SEASON_TYPE_DEADLINE){
            if (!tt_is_int($seasonTeamId)) {
                E(Constant_Status::PARAM_ERROR);
            }
            $result = M("User_DeadlineSeason")->getSeasonPlayInSchedule($seasonTeamId, $onlyMe);
        }else{
            $result = M('User_Season')->playInSchedule($week, $onlyMe);
        }
        $this->response($result);
    }

    /**
     * 季后赛赛程
     */
    public function playoffScheduleAction() {
        $week = $this->get('week', 0);
        $round = $this->get('round', 0);
        $seasonType = $this->get('season_type',1);
        $seasonTeamId = $this->get('season_team_id', 0);
        //限时联赛
        if($seasonType == Model_User_Season::SEASON_TYPE_DEADLINE){
            if (!tt_is_int($seasonTeamId)) {
                E(Constant_Status::PARAM_ERROR);
            }
            $result = M("User_DeadlineSeason")->getSeasonPlayoffSchedule($seasonTeamId, $round);
        }else{
            $result = M('User_Season')->playoffSchedule($week, $round);
        }
        $this->response($result);
    }

    /**
     * 玩家附加赛详情
     */
    public function playInMatchDetailAction() {
        $seasonType = $this->get('season_type',1);
        $seasonTeamId = $this->get('season_team_id', 0);
        //限时联赛
        if($seasonType == Model_User_Season::SEASON_TYPE_DEADLINE){
            if (!tt_is_int($seasonTeamId)) {
                E(Constant_Status::PARAM_ERROR);
            }
            $result = M("User_DeadlineSeason")->getSeasonPlayInMatchDetail($seasonTeamId);
        }else{
            $result = M('User_Season')->playInMatchDetail();
        }
        $this->response($result);
    }

    /**
     * 玩家季后赛详情
     */
    public function playoffMatchDetailAction() {
        $seasonType = $this->get('season_type',1);
        $seasonTeamId = $this->get('season_team_id', 0);
        //限时联赛
        if($seasonType == Model_User_Season::SEASON_TYPE_DEADLINE){
            if (!tt_is_int($seasonTeamId)) {
                E(Constant_Status::PARAM_ERROR);
            }
            $result = M("User_DeadlineSeason")->getSeasonPlayoffMatchDetail($seasonTeamId);
        }else{
            $result = M('User_Season')->playoffMatchDetail();
        }
        $this->response($result);
    }

    /**
     * 季后赛小比分列表
     */
    public function playoffScoreListAction() {
        $bigMatchId = $this->get('match_id', 0);
        if(!tt_is_int($bigMatchId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Season')->playoffScoreList($bigMatchId);
        $this->response($result);
    }

    /**
     * 排名
     */
    public function rankAction() {
        $week = $this->get('week', 0);
        $division = $this->get('division', 0);
        if (!tt_is_int($division) || !in_array($division, [1, 2])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $seasonType = $this->get('season_type',1);
        $seasonTeamId = $this->get('season_team_id', 0);
        //限时联赛
        if($seasonType == Model_User_Season::SEASON_TYPE_DEADLINE){
            if (!tt_is_int($seasonTeamId)) {
                E(Constant_Status::PARAM_ERROR);
            }
            $result = M("User_DeadlineSeason")->getSeasonRank($seasonTeamId, $division);
        }else{
            $result = M('User_Season')->rank($division, $week);
        }
        $this->response($result);
    }

    /**
     * 数据
     */
    public function dataAction() {
        $week = $this->get('week', 0);
        $type = $this->get('type', 0);
        $seasonType = $this->get('season_type',1);
        $seasonTeamId = $this->get('season_team_id', 0);
        //限时联赛
        if($seasonType == Model_User_Season::SEASON_TYPE_DEADLINE){
            if (!tt_is_int($seasonTeamId)) {
                E(Constant_Status::PARAM_ERROR);
            }
            $result = M("User_DeadlineSeason")->getSeasonData($seasonTeamId, $type);
        }else{
            $result = M('User_Season')->data($week, $type);
        }
        $this->response($result);
    }

    /**
     * 任务奖励
     */
    public function taskRewardAction() {
        $week = $this->get('week', 0);
        if ($week < -1) {
            E(Constant_Status::PARAM_ERROR);
        }
        $seasonType = $this->get('season_type',1);
        $seasonTeamId = $this->get('season_team_id', 0);
        $deadlineSeasonId = $this->get('deadline_season_id', 0);
        //限时联赛
        if($seasonType == Model_User_Season::SEASON_TYPE_DEADLINE){
            if (!tt_is_int($seasonTeamId) && !tt_is_int($deadlineSeasonId)) {
                E(Constant_Status::PARAM_ERROR);
            }
            $result = M("User_DeadlineSeason")->getSeasonTaskReward($seasonTeamId, $deadlineSeasonId);
        }else{
            $result = M('User_Season')->taskReward($week);
        }
        $this->response($result);
    }

    /**
     * 领取任务奖励
     */
    public function receiveTaskRewardAction() {
        $id = $this->post('id', 0);
        $week = $this->post('week', 0);
        if (!tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if ($week < -1) {
            E(Constant_Status::PARAM_ERROR);
        }
        $seasonType = $this->post('season_type',1);
        $seasonTeamId = $this->post('season_team_id', 0);
        //限时联赛
        if($seasonType == Model_User_Season::SEASON_TYPE_DEADLINE){
            if (!tt_is_int($seasonTeamId)) {
                E(Constant_Status::PARAM_ERROR);
            }
            $result = M("User_DeadlineSeason")->receiveSeasonTaskReward($id, $seasonTeamId);
        }else{
            $result = M('User_Season')->receiveTaskReward($id, $week);

        }
        $this->response($result);
    }

    /**
     * 一键领取所有可领取的任务奖励
     */
    public function receiveAllTaskRewardAction() {
        $week = $this->post('week', 0);
        if ($week < -1) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Season')->receiveAllTaskReward($week);
        $this->response($result);
    }

    /**
     * 荣誉奖励
     */
    public function honorRewardAction() {
        $week = $this->get('week', 0);
        if ($week < -1) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Season')->honorReward($week);
        $this->response($result);
    }

    /**
     * 领取荣誉奖励
     */
    public function receiveHonorRewardAction() {
        $id = $this->post('id', 0);
        $week = $this->post('week', 0);
        if (!tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if ($week < -1) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Season')->receiveHonorReward($id, $week);
        $this->response($result);
    }

    /**
     * 一键领取所有可领取的球员荣誉奖励
     */
    public function receiveAllHonorRewardAction() {
        $week = $this->post('week', 0);
        if ($week < -1) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Season')->receiveAllHonorReward($week);
        $this->response($result);
    }

    /**
     * 段位奖励
     */
    public function levelRewardAction() {
        $level = $this->get('level', 0);
        $seasonType = $this->get('season_type',1);
        $result = M('User_Season')->levelReward($level, $seasonType);
        $this->response($result);
    }

    /**
     * 联赛冠军
     */
    public function championAction() {
        $seasonId = $this->get('season_id', 0);
        if(!tt_is_int($seasonId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Season')->champion($seasonId);
        $this->response($result);
    }

    /**
     * 荣誉列表
     */
    public function getHonorListAction() {
        $typeStr = $this->get('types', '');
        $types = explode(',', $typeStr);
        $seasonId = $this->get('season_id', 0);
        if(!tt_is_int($seasonId) || !$types || !is_array($types)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Season')->getHonorList($seasonId, $types);
        $this->response($result);
    }

    /**
     * 历史记录
     */
    public function historyAction() {
        $type = $this->get('type', 0);
        $seasonType = $this->get('season_type',1);
        $result = M('User_Season')->history($type, $seasonType);
        $this->response($result);
    }

    /**
     * 季中赛小组赛分组列表
     */
    public function getMidGroupListAction() {
        $week = $this->post('week', 0);
        $result = M('User_Season')->getMidGroupList($week);
        $this->response($result);
    }

    /**
     * 季中赛赛程
     * type =0 小组赛 1=淘汰赛
     */
    public function midScheduleAction() {
        $week = $this->post('week', 0);
        $type = $this->post('type', 0);
        $selectDay = $this->post('day', 0);

        $result = M('User_Season')->midSchedule($week, $type, $selectDay);
        $this->response($result);
    }

    /**
     * 季中赛晋级名单
     */
    public function midPromoteListAction() {
        $week = $this->post('week', 0);
        $result = M('User_Season')->midPromoteList($week);
        $this->response($result);
    }

    /**
     * 季中赛季后赛晋级玩家图
     * type =0 小组赛 1=淘汰赛
     */
    public function midDrawAction() {
        $week = $this->post('week', 0);
        $result = M('User_Season')->midDraw($week);
        $this->response($result);
    }

    /**
     * 季中赛玩家赛季信息
     */
    public function midGetTeamAction() {
        $week = $this->post('week', 0);
        $result = M('User_Season')->midGetTeam($week);
        $this->response($result);
    }

    /**
     * 球队数据
     */
    public function teamDataAction() {
        $week = $this->get('week', 0);
        $userCode = $this->get('user_code', '');
        $seasonType = $this->get('season_type',1);
        $seasonTeamId = $this->get('season_team_id', 0);
        //限时联赛
        if($seasonType == Model_User_Season::SEASON_TYPE_DEADLINE){
            if (!tt_is_int($seasonTeamId)) {
                E(Constant_Status::PARAM_ERROR);
            }
            $result = M("User_DeadlineSeason")->getSeasonteamData($userCode, $seasonTeamId);
        }else{
            $result = M('User_Season')->teamData($userCode, $week);

        }
        $this->response($result);
    }

    /**
     * 获取赛季赛报
     */
    public function getSeasonReportListAction() {
        $result = M('User_Season')->getSeasonReportList();
        $this->response($result);
    }

    /**
     * 所有段位列表
     */
    public function levelListAction() {
        $result = M('User_Season')->getLevelList();
        $this->response($result);
    }

    /**
     * 各段位赛季奖励列表
     */
    public function levelTaskRewardAction() {
        $level = $this->get('level', 0);
        $result = M('User_Season')->getLevelTaskReward($level);
        $this->response($result);
    }

    /**
     * 进入比赛直播
     */
    public function chatAction() {
        $matchType = $this->get('match_type', Model_User_Fight::FIGHT_TYPE_SEASON);
        $matchId = $this->get('match_id', 0);
        if(!tt_is_int($matchType) || !tt_is_int($matchId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_SeasonLink')->chat($matchType, $matchId);
        $this->response($result);
    }

    /**
     * 比赛直播聊天
     */
    public function speakAction() {
        $matchType = $this->post('match_type', Model_User_Fight::FIGHT_TYPE_SEASON);
        $matchId = $this->post('match_id', 0);
        $messageType = $this->post('message_type', Constant_Param::CHAT_MESSAGE_TYPE_TEXT);
        $message = $this->post('message', '');
        $isBag = $this->post('is_bag', 0);
        if(!tt_is_int($matchType) || !tt_is_int($matchId) || !$message) {
            E(Constant_Status::PARAM_ERROR);
        }

        if ($messageType == Constant_Param::CHAT_MESSAGE_TYPE_TEXT) {
            //长度不符
            if(mb_strlen($message) > 100){
                E(Constant_Status::SOCIETY_SPEAK_MESSAGE_LENGTH_LIMIT);
            }
        }

        $result = M('User_SeasonLink')->speak($matchType, $matchId, $messageType, $message, $isBag);
        $this->response($result);
    }

    /**
     * 每场比赛送礼列表(观看记录)
     */
    public function giftListAction() {
        $matchType = $this->get('match_type', Model_User_Fight::FIGHT_TYPE_SEASON);
        $matchId = $this->get('match_id', 0);
        if (!tt_is_int($matchType) || !tt_is_int($matchId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_SeasonLink')->giftList($matchType, $matchId);
        $this->response($result);
    }

    /**
     * 冠名坑位列表
     */
    public function nextNameMatchListAction(){
        $isNext = $this->post('is_next', 0);
        $result = M('User_NameMatch')->nameMatchList($isNext);
        $this->response($result);
    }

    /**
     * 冠名竞价
     */
    public function nameBidAction(){
        $num = $this->post('num', 0);
        $bidType = $this->post('type', 0);
        if (!tt_is_int($num) || !tt_is_int($bidType)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_NameMatch')->nameBid($num, $bidType);
        $this->response($result);
    }

    /**
     * 冠名竞价记录
     */
    public function nameHistoryListAction(){
        $num = $this->post('num', 0);
        $isNext = $this->post('is_next', 0);
        if (!tt_is_int($num)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_NameMatch')->nameHistoryList($num, $isNext);
        $this->response($result);
    }

    /**
     * 订阅赛事大厅的比赛
     */
    public function subscribeMatchAction(){
        $matchId = $this->post('match_id', 0);
        if (!tt_is_int($matchId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_NameMatch')->subscribeMatch($matchId);
        $this->response($result);
    }

    /**
     * 取消订阅赛事大厅的比赛
     */
    public function unSubscribeMatchAction(){
        $matchId = $this->post('match_id', 0);
        if (!tt_is_int($matchId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_NameMatch')->unSubscribeMatch($matchId);
        $this->response($result);
    }

    /**
     * 一键取消全部订阅赛事大厅的比赛
     */
    public function oneKeyUnSubscribeMatchAction(){
        $result = M('User_NameMatch')->oneKeyUnSubscribeMatch();
        $this->response($result);
    }

    /**
     * 我的订阅赛事列表
     */
    public function subscribeMatchListAction(){
        $result = M('User_NameMatch')->subscribeMatchList();
        $this->response($result);
    }

    /**
     * 赛事大厅比赛小时榜/今日榜
     */
    public function linkRankMatchListAction(){
        $selectDay = $this->post('day', 0);
        if(!tt_is_int($selectDay)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_SeasonLink')->linkRankMatchList($selectDay);
        $this->response($result);
    }

    /**
     * 赛事大厅推荐赛事列表
     */
    public function linkRecommendMatchListAction(){
        $selectDay = $this->post('day', 0);
        $result = M('User_SeasonLink')->linkRecommendMatchList($selectDay);
        $this->response($result);
    }

    /**
     * 冠名比赛
     */
    public function setNameMatchAction(){
        $num = $this->post('num', 0);
        $matchId = $this->post('match_id', 0);
        if (!tt_is_int($num) || !tt_is_int($matchId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_NameMatch')->setMatch($matchId, $num);
        $this->response($result);
    }

    /**
     * 分享比赛
     */
    public function shareMatchAction(){
        $matchId = $this->post('match_id', 0);
        $type = $this->post('type', 0);
        if (!tt_is_int($matchId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_NameMatch')->shareMatch($matchId, $type);
        $this->response($result);
    }

    /**
     * 获取赛事大厅分享比赛列表
     */
    public function getShareMatchListAction(){
        $pageCount = $this->post('page_count', 0);
        $lastIndexId = $this->post('last_index_id', 0);
        if (!tt_is_int($pageCount)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_NameMatch')->getShareMatchList($pageCount, $lastIndexId);
        $this->response($result);
    }

    /**
     * 联盟赛事(联盟直播中的比赛)
     */
    public function seasonLiveMatchListAction(){
        $result = M('User_NameMatch')->seasonLiveMatchList();
        $this->response($result);
    }

    /**
     * 获取比赛状态
     */
    public function getMatchStatusAction() {
        $matchId = $this->get('match_id', 0);
        if (!tt_is_int($matchId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Season')->getMatchStatus($matchId);
        $this->response($result);
    }

    /**
     * 获取比赛分享信息
     */
    public function getShareMatchCodeAction() {
        $matchId = $this->post('match_id', 0);
        if (!tt_is_int($matchId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_NameMatch')->getShareMatchCode($matchId);
        $this->response($result);
    }

    /**
     * 根据分享码获取比赛信息
     */
    public function getMatchByShareCodeAction(){
        $code = $this->post('code', 0);
        if (empty($code)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_NameMatch')->getMatchByShareCode($code);
        $this->response($result);
    }

    /**
     * 我的季后赛赛程
     */
    public function getMyplayoffScheduleAction() {
        $result = M('User_Season')->getMyplayoffSchedule();
        $this->response($result);
    }

    /**
     * 赛季全明星首页
     */
    public function allStarIndexAction() {
        $week = (int)$this->get('week', 0);
        $result = M('User_SeasonAllStar')->index($week);
        $this->response($result);
    }

    /**
     * 赛季全明星举办权首页
     */
    public function allStarAuctionIndexAction() {
        $week = (int)$this->get('week', 0);
        $result = M('User_SeasonAllStar')->auctionIndex($week);
        $this->response($result);
    }

    /**
     * 赛季全明星举办权竞拍
     */
    public function allStarAuctionAction() {
        $isFixed = (int)$this->post('is_fixed', 0);
        $price = (int)$this->post('price', 0);
        $result = M('User_SeasonAllStar')->auction($isFixed, $price);
        $this->response($result);
    }

    /**
     * 赛季全明星大名单列表
     */
    public function allStarSquadAction() {
        $week = (int)$this->get('week', 0);
        $result = M('User_SeasonAllStar')->getSquadRankList($week);
        $this->response($result);
    }

    /**
     * 赛季全明星玩家投票阵容
     */
    public function allStarVoteLineupAction() {
        $week = (int)$this->get('week', 0);
        $result = M('User_SeasonAllStar')->getVoteLineup($week);
        $this->response($result);
    }

    /**
     * 赛季全明星获取战术列表
     */
    public function getTacticsListAction()
    {
        $type = (int)$this->get('type', 1);
        $division = (int)$this->get('division', 1);
        $result = M('User_SeasonAllStar')->getTacticsList($type, $division);
        $this->response($result);
    }

    /**
     * 赛季全明星设置投票阵容
     */
    public function allStarSetLineupAction() {
        $cards = $this->post('cards', []);
        $offenseId = $this->post('offense_id', 0);
        $defenseId = $this->post('defense_id', 0);
        if (!tt_is_int($offenseId) || !tt_is_int($defenseId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if (!is_array($cards)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $cards = array_unique($cards);
        if (count($cards) != 10) {
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_SeasonAllStar')->setLineup($cards, $offenseId, $defenseId);
        $this->response($result);
    }

    /**
     * 赛季全明星投票
     */
    public function allStarVoteAction()
    {
        $num = $this->post('num', 0);
        if (!tt_is_int($num)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_SeasonAllStar')->vote($num);
        $this->response($result);
    }

    /**
     * 赛季全明星购买投票数
     */
    public function allStarBuyVoteAction()
    {
        $num = $this->post('num', 0);
        if (!tt_is_int($num)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_SeasonAllStar')->buyVoteTimes($num);
        $this->response($result);
    }

    /**
     * 赛季全明星东/西部阵容
     */
    public function allStarLineupAction()
    {
        $division = $this->get('division', 1);
        $week = (int)$this->get('week', 0);
        if (!tt_is_int($division)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_SeasonAllStar')->lineup($division, $week);
        $this->response($result);
    }

    /**
     * 赛季全明星选票排行榜公布
     */
    public function allStarSquadVoteListAction()
    {
        $division = $this->get('division', 1);
        $position = $this->get('position', 10);
        $week = (int)$this->get('week', 0);
        if (!tt_is_int($division) || !tt_is_int($position)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_SeasonAllStar')->getSquadVoteRankList($division, $position, $week);
        $this->response($result);
    }
}