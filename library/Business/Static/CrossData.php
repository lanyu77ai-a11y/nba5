<?php

/**
 * Class Static_CrossData
 */
class Static_CrossData {
    /**
     * HASH结构
     */
    const HASH_TYPE = 1;

    /**
     * 字符串结构
     */
    const STRING_TYPE = 2;

    /**
     * @var Static_Redis $cache
     */
    private static $cache = null;

    /**
     * 缓存数据
     * @var array
     */
    private static $dataList = array();

    private static $resetKeyList = array();

    private static $unixTime = 0;

    public static function clear() {
        self::$dataList = [];
    }

    public static function resetUnixTime($time) {
        self::$unixTime = $time;
    }

    public static function resetKey($keys) {
        foreach ($keys as $key => $tmp) {
            if (!empty(self::$dataList[$key]['_unix_time'])) {
                self::$dataList[$key]['_unix_time'] = 0;
            }
        }
    }

    public static function getResetKey()
    {
        return self::$resetKeyList;
    }

    public static function emptyKey()
    {
        self::$resetKeyList = [];
    }

    /**
     * 静态数据初始化
     */
    private static function initConnect() {
        if(self::$cache !== null && is_object(self::$cache)) {
            return true;
        }
        self::$cache = SingletonCore::getSingleton('Static_Redis', C('REDIS.CROSS'));
    }

    /**
     * 获取函数返回值
     * @param $key
     * @param $func
     * @param $type
     * @param bool $json
     * @param array $params
     * @return array|mixed
     * @throws Exception
     */
    private static function getResult($key, $func, $type, $json = false, $params = array()) {
        self::initConnect();

        if(Static_Data::$reset) {
            $result = self::setResult($key, $func, $type, $params, $json);
            if (!Static_Data::$isInit) {
                self::$resetKeyList[$key] = 1;
            }
        } else {
            if (!empty(self::$dataList[$key]) && self::$dataList[$key]['_unix_time'] == self::$unixTime) {
                $result = self::$dataList[$key]['result'];
            } else {
                if ($type == self::HASH_TYPE) {
                    $result = self::$cache->hGetAll($key);
                } else {
                    $result = self::$cache->get($key);
                }

                self::$dataList[$key] = [
                    'result' => $result,
                    '_unix_time' => self::$unixTime,
                ];
            }
        }

        if(empty($result) && $json) {
            $result = array();
            $json = false;
        }
        return $json ? json_decode($result, true) : $result;
    }

    /**
     * 初始化存储数据
     * @param $key
     * @param $func
     * @param $type
     * @param $params
     * @param $json
     * @return mixed
     * @throws Exception
     */
    private static function setResult($key, $func, $type, $params, $json = false) {
        $result = call_user_func_array('Static_CrossDbData::' . $func, is_array($params) ? $params : array($params));
        if($type == self::HASH_TYPE) {
            self::$cache->hMSet($key, $result);
        } else {
            if($json) {
                $result = json_encode($result);
            }
            self::$cache->set($key, $result);
        }
        self::$cache->expire($key, C('STATIC_REDIS.expire'));
        return $result;
    }

    /**
     * @desc 获取范特西房间详情(o)
     * @param $roomId
     * @return array|mixed
     * @throws Exception
     */
    public static function getFantasyRoomInfo($roomId) {
        $key = tt_create_rkey(array('static_fantasy_room', $roomId));
        $result =  self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$roomId]);

        if(!empty($result)){
            //门票显示信息
            if ($result['ticket_type'] == Constant_Param::AWARD_TYPE_ITEM) {
                $result['ticket_item_info'] = tt_get_item_info(Static_Data::getItemInfo($result['ticket_item_id']));
                $result["ticket_name"] = $result["ticket_item_info"]["name"];
            }
            else {
                $result['ticket_item_info'] = array();
                $resourceDes = Static_Data::getResourceDes($result['ticket_type']);
                $result["ticket_name"] = $resourceDes['name'];
            }
        }

        return $result;
    }

    /**
     * @desc 获取范特西房间列表(o)
     * @param $time
     * @return array|mixed
     * @throws Exception
     */
    public static function getFantasyRoomList($time){
        $result = Static_CrossDbData::getFantasyRoomList($time);
        return $result;
    }

    /**
     * @desc 获取范特西比赛信息(o)
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getFantasyMatchInfo($id) {
        $key = tt_create_rkey(array('static_fantasy_match', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * [getFantasyDayMatch 每2日比赛的列表]
     * @param $ymd
     * @Time: 2024/11/19   17:38
     */
    public static function getFantasyDayMatch($ymd){
        $key = tt_create_rkey(array('static_fantasy_day_match_list', $ymd));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$ymd]);
    }


    /**
     * @desc 获取范特西房间奖励详情(o)
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getFantasyRewardInfo($id) {
        $key = tt_create_rkey(array('static_fantasy_reward', $id));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$id]);
    }

    /**
     * @desc 获取区间段奖励列表
     * @param $rewardId
     * @param $maxNum
     * @return array|int|string
     * @throws Exception
     */
    public static function getFantasyRewardListByRewardId($rewardId, $maxNum) {
        if(empty($maxNum)) {
            $maxNum = 1;
        }

        $rewardInfo = self::getFantasyRewardInfo($rewardId);
        $rangeInfo = self::getFantasyRewardRangeInfo($rewardInfo['reward_range_id']);
        //奖励档位分区间
        $lastRange = 0;
        $start = 0;
        $result = array();
        foreach ($rangeInfo['ranges'] as $rangeKey => $range) {
            $rewardTemp = array();
            $ranks = explode(':', $range);
            if (count($ranks) > 1) {
                list($start, $end) = $ranks;
            } else {
                $start += 1;
                $end = ceil($maxNum * ($range + $lastRange));
                $lastRange += $range;
            }

            $detailId = $rewardInfo['reward_detail_ids'][$rangeKey];

            $rewardDetailInfo = Static_Data::getRewardDetailInfo($detailId);

            $rewardTemp['start'] = $start;
            $rewardTemp['end'] = $end;
            $rewardTemp['reward_info'] = tt_get_view_rewards($rewardDetailInfo['awards']);
            $result[] = $rewardTemp;
            $start = $end;
        }

        return $result;
    }

    /**
     * @desc 获取房间门槛排名(O)
     * @param $rewardId
     * @param $maxNum
     * @return int
     * @throws Exception
     */
    public static function getFantasyRoomDoorRank($rewardId, $maxNum) {
        $rewardInfo = self::getFantasyRewardInfo($rewardId);
        $rangeInfo = self::getFantasyRewardRangeInfo($rewardInfo['reward_range_id']);
        $result = $lastRange = 0;
        foreach($rangeInfo['ranges'] as $range) {
            $ranks = explode(':', $range);
            if (count($ranks) > 1) {
                list(, $result) = $ranks;
            } else {
                $result = ceil($maxNum * ($range + $lastRange));
                $lastRange += $range;
            }
        }

        return (int)$result;
    }

    /**
     * @param $rewardRangeId
     * @return int
     * @throws Exception
     */
    public static function getFantasyRewardRangeInfo($rewardRangeId) {
        $key = tt_create_rkey(array('static_fantasy_reward_range', $rewardRangeId));
        $result = self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$rewardRangeId]);
        return $result;
    }


    /**
     * 通过动态奖励池获得奖励(o)
     * @param $id
     * @param $poolNum
     * @return array
     * @throws Exception
     */
    public static function getRewardDetailInfoByPool($id, $poolNum) {
        $result = Static_Data::getRewardDetailInfo($id);
        if(isset($result['awards']) && $result['awards'] && $poolNum) {
            foreach ($result['awards'] as &$award) {
                $award[2] = (int)($award[2] / 100 * $poolNum);
            }
        }
        return $result;
    }

    /**
     * @desc 获取球员信息(o)
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getFantasyMemberExtraInfo($id) {
        $key = tt_create_rkey(array('static_fantasy_member_extra', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc  获取球员比赛数据
     * @param $memberId
     * @param $matchId
     * @return array|mixed
     * @throws Exception
     */
    public static function getFantasyMemberMatchInfo($memberId, $matchId) {
        $key = tt_create_rkey(array('static_fantasy_member_match', $matchId, $memberId));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$matchId, $memberId]);
    }

    /**
     * @desc 获取球员本赛季所有比赛信息
     * @param $memberId
     * @param $season
     * @return array|mixed
     * @throws Exception
     */
    public static function getFantasyMemberMatch($memberId, $season) {
        $key = tt_create_rkey(array('static_fantasy_member_match_season_list', $memberId, $season));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$memberId, 3, array(), $season]);
    }

    /**
     * @desc 获取单挑房模板信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getFantasyRoomPkTemplate($id) {
        $key = tt_create_rkey(array('static_fantasy_room_pk_template', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * @desc 通过索引id获取比赛和房间类型
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getFantasyRoomTeamIndexInfo($id) {
        $key = tt_create_rkey(array('static_fantasy_room_team_index', $id));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$id]);
    }

    /**
     * @desc  获取球员数据(o)
     * @param $memberId
     * @return array|mixed
     * @throws Exception
     */
    public static function getFantasyMemberInfo($memberId) {
        $key = tt_create_rkey(array('static_fantasy_member', $memberId));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$memberId]);
    }

    /**
     * @desc  通过pid获取球员id(o)
     * @param $pid
     * @param $memberType
     * @return array|mixed
     * @throws Exception
     */
    public static function getFantasyMemberIdByPid($pid, $memberType = 0) {
        $key = tt_create_rkey(array('static_fantasy_member_pid_id', $pid, $memberType));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$pid, $memberType]);
    }

    /**
     * @desc  获取球员赛季数据
     * @param $memberId
     * @param $season
     * @return array|mixed
     * @throws Exception
     */
    public static function getFantasyMemberSeasonInfo($memberId, $season) {
        $key = tt_create_rkey(array('static_fantasy_member_season', $memberId, $season));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$memberId, $season]);
    }

    /**
     * 根据球员ID获取球员最近的10场比赛积分(o)
     * @param $memberId
     * @param $season
     * @return array|string
     * @throws Exception
     */
    public static function getFantasyMemberLastTenMatchs($memberId , $season){
        $key = tt_create_rkey(array('static_fantasy_member_last_ten_scores', $memberId, $season));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$memberId, $season]);
    }

    /**
     * @desc 获取某个球员下一场比赛信息
     * @param $memberId
     * @param $season
     * @return array|string
     * @throws Exception
     */
    public static function getFantasyMemberNextMatch($memberId , $season){
        $key = tt_create_rkey(array('static_fantasy_member_next_match', $memberId, $season));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$memberId, $season]);
    }

    /**
     * @desc 获取球员的下场比赛对手历史战绩
     * @param $memberId
     * @param $season
     * @return array|mixed
     * @throws Exception
     */
    public static function getFantasyMemberNextMatchList($memberId, $season) {
        $key = tt_create_rkey(array('static_fantasy_member_next_match_list', $memberId, $season));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$memberId, $season]);
    }

    /**
     * 根据球员ID获取球员最近1场比赛(o)
     * @param $season
     * @param $memberId
     * @param $teamId
     * @return array|string
     * @throws Exception
     */
    public static function getFantasyMemberLastMatchInfo($season, $memberId, $teamId){
        $key = tt_create_rkey(array('static_fantasy_member_last_match_info', $season, $memberId, $teamId));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$season, $memberId, $teamId]);
    }

    /**
     * @desc 获取范特西之王阶段列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getFantasyKingStageList() {
        $key = tt_create_rkey(array('static_fantasy_king_stage_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * @desc  获取范特西之王阶段信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getFantasyKingStageInfo($id) {
        $key = tt_create_rkey(array('static_fantasy_king_stage', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 获取全国大赛轮数奖励
     * @param $round
     * @param $type
     * @return array|mixed
     * @throws Exception
     */
    public static function getNationRoundReward($type, $round){
        $key = tt_create_rkey(array('static_cache','nation_round_reward', $type, $round));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($type, $round));
    }

    /**
     * 全国大赛连带奖励
     * @return array|mixed
     * @throws Exception
     */
    public static function getNationRelatedRewardList() {
        $key = tt_create_rkey(array('static_cache','nation_related_reward_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 单个全国大赛生涯
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getNationCareer($id){
        $key = tt_create_rkey(array('static_cache','nation_career_info', $id));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($id));
    }

    /**
     * 全国大赛生涯类型
     * @return array|mixed
     * @throws Exception
     */
    public static function getNationCareerTypeList() {
        $key = tt_create_rkey(array('static_cache','nation_career_type_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 按类型获取全国大赛生涯列表
     * @param $type
     * @param $subType
     * @return array|mixed
     * @throws Exception
     */
    public static function getNationCareerList($type, $subType) {
        $key = tt_create_rkey(array('static_cache','nation_career_type_list', $type, $subType));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type, $subType));
    }

    /**
     * 参数信息
     * @param $paramId
     * @param bool $jsonDecode
     * @return string|array
     * @throws Exception
     */
    public static function getParam($paramId, $jsonDecode = false) {
        $key = tt_create_rkey(array('cross_static_parameter', $paramId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, $jsonDecode, $paramId);
    }

    /**
     * 全国大赛模板
     * @return array|mixed
     * @throws Exception
     */
    public static function getNationTemplate(){
        $key = tt_create_rkey(array('static_cache','nation_template_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array());
    }

    public static function getAllServerList($type) {
        $key = tt_create_rkey(array('static_all_server_list', $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$type]);
    }

    public static function getServerList($serverId) {
        $key = tt_create_rkey(array('static_server_list', $serverId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$serverId]);
    }

    public static function getServerInfo($serverId) {
        $key = tt_create_rkey(array('static_server', $serverId));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, array($serverId));
    }

    public static function getServerSelectList($serverId) {
        $key = tt_create_rkey(array('static_server_select_list', $serverId));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$serverId]);
    }

    public static function getLatestServerByOldId($oldServerId) {
        $key = tt_create_rkey(array('static_last_server', $oldServerId));
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$oldServerId]);
    }

    public static function getServerGroupInfo($id) {
        $key = tt_create_rkey(['static_server_group_info', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    public static function getSocietyGvgTemplateList(){
        $key = tt_create_rkey(array('static_society_gvg_template_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array());
    }

    /**
     * @desc 获取公会战比赛列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getSocietyGvgMatchList($type = 0) {
        $key = tt_create_rkey(array('static_society_gvg_match_list', $type));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($type));
    }

    /**
     * 开服15天以内的服务器id列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getNewOpenServerList() {
        $key = tt_create_rkey(array('new_open_server_ids'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * [static 选票房间列表]
     * @Time: 2024/11/13   16:03
     */
    public static function ballotRoomList() {
        $key = tt_create_rkey(['ballot_room_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * [ballotRoomInfo 选票房间]
     * @Time: 2024/11/13   16:09
     */
    public static function ballotRoomInfo($matchDate){
        $key = tt_create_rkey(['ballot_room', $matchDate]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$matchDate]);
    }

    /**
     * [ballotRoomInfo 选票房间]
     * @Time: 2024/11/13   16:09
     */
    public static function ballotRoomRow($roomId){
        $key = tt_create_rkey(['ballot_room_row', $roomId]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$roomId]);
    }

    /**
     * 竞技场
     * @return array
     */
    public static function getArenaList() {
        $key = tt_create_rkey(['arena_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 竞技场
     * @param $id
     * @return mixed
     */
    public static function getArenaInfo($id) {
        $key = tt_create_rkey(['arena_info', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$id]);
    }

    /**
     * 事件列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getArenaEventList() {
        $key = tt_create_rkey(['arena_event_list']);
        return self::getResult($key,__FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * @desc 获取竞技场事件信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getArenaEventInfo($id) {
        $key = tt_create_rkey(['arena_event', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false,[$id]);
    }

    /**
     * 赛程列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getArenaMatchList() {
        $key = tt_create_rkey(['arena_match_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * @desc 混服竞技场模版
     * @return array|mixed
     * @throws Exception
     */
    public static function getArenaTemplateList(){
        $key = tt_create_rkey(array('static_arena_template_list'));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array());
    }

    /**
     * @desc 获取竞技场比赛任务信息
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public static function getArenaFightTaskInfo($id) {
        $key = tt_create_rkey(['arena_fight_task', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false,[$id]);
    }

    /**
     * 竞技场段位晋升规则
     * @param $day
     * @return array|mixed
     * @throws Exception
     */
    public static function getArenaRulesList($week){
        $key = tt_create_rkey(array('arena_rules_list', $week));
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, array($week));
    }

    /*
     * 获取模拟对战类型配置
     */
    public static function getSimulateFightType($type){
        $key = tt_create_rkey(['simulate_fight_type', $type]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$type]);
    }

    /*
     * 获取模拟对战类型配置
     */
    public static function getSimulateFightRow($id){
        $key = tt_create_rkey(['simulate_fight', $id]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$id]);
    }

    /*
     * 获取模拟对战卡池列表
     */
    public static function getSimulateCardsList($type){
        $key = tt_create_rkey(['simulate_cards_list', $type]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$type]);
    }

    /*
     * 获取模拟对战卡池行数据
     */
    public static function getSimulateCardsRow($id){
        $key = tt_create_rkey(['simulate_cards_row', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, $id);
    }

    /*
     * 获取模拟对战npc列表
     */
    public static function getSimulateNpcList(){
        $key = tt_create_rkey(['simulate_npc_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /*
     * 获取模拟对战npc行数据
     */
    public static function getSimulateNpcRow($id){
        $key = tt_create_rkey(['simulate_npc_row', $id]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, $id);
    }

    public static function getSimulateTmpCardsList($group){
        $key = tt_create_rkey(['simulate_tmp_cards_list', $group]);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, [$group]);
    }

    /*
     * 模拟赛聊天模板
     */
    public static function getSimulateSpeakList(){
        $key = tt_create_rkey(['simulate_speak_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true);
    }

    /**
     * 天梯NPC列表
     * @return array|mixed
     * @throws Exception
     */
    public static function getLadderNpcList() {
        $key = tt_create_rkey(['ladder_npc_list']);
        return self::getResult($key, __FUNCTION__, self::STRING_TYPE, true, []);
    }

    /**
     * 天梯NPC信息
     * @param int $npcId NPCID
     * @return array|mixed
     * @throws Exception
     */
    public static function getLadderNpcInfo($npcId) {
        $key = tt_create_rkey(['ladder_npc', $npcId]);
        return self::getResult($key, __FUNCTION__, self::HASH_TYPE, false, [$npcId]);
    }
}