<?php
//球衣
class Model_User_Uniform extends Model_User_Base{
    const GUESS_TEN = 10;//十连抽

    private $redis;

    public function __construct(){
        parent::__construct();
        $this->period = tt_monday_date_format();
        $this->redis = Redis('Uniform');
    }
    /**
     * 赛季列表
     */
    public function getSeasonList($isImage = 0){
        if($isImage){
            $staticFunction = Static_Data::getFunctionInfo(Model_User_Function::SWITCH_UNIFORM);
            if(empty($staticFunction['state'])) {
                return "";
            }
        }else{
            //功能开关
            if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_UNIFORM)) {
                E(Constant_Status::FUNCTION_CLOSED);
            }
        }

        $list = array();
        $seasonIdList = Static_Data::getUniformSeasonList();
        $player = Redis('Player')->getPlayerById($this->uid, ['team_id']);
        foreach ($seasonIdList as $seasonId) {
            $staticSeason = Static_Data::getUniformSeasonInfo($seasonId);
            if(empty($staticSeason['state'])){
                continue;
            }
            //当前主题
            $staticSeason['theme'] = array();
            $currentTheme = $this->getSeasonCurrentTheme($seasonId, $player['team_id']);
            if(!empty($currentTheme)){
                if($isImage){
                    return $currentTheme['image'];
                }
                $staticSeason['theme'] = array(
                    'theme_id'=>$currentTheme['id'],
                    'title'=>$currentTheme['title'],
                    'end_time'=>$currentTheme['end_time'],
                    'image'=>$currentTheme['image'],
                );
            }
            $uniformList = $this->getSeasonUniformList($seasonId);
            $staticSeason['all_num'] = count($uniformList['list']);
            $staticSeason['player_num'] = $uniformList['player_num'];
            $list[] = $staticSeason;
        }
        if($isImage){
            return "";
        }
        $result = array(
            'list'=>$list,
        );
        return $result;
    }

    /**
     * 获取赛季球衣列表
     */
    public function getSeasonUniformList($seasonId){
        //功能开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_UNIFORM)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $staticSeason = Static_Data::getUniformSeasonInfo($seasonId);
        if(empty($staticSeason['state'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $list = array();
        $qualityMap = Static_Data::getUniformQualityMap();
        $staticUniformIds = Static_Data::getSeasonUniformIds($seasonId);
        $playerUniformGroups = $this->redis->pGetPlayerUniformInfo($this->uid, $staticUniformIds, array('star', 'piece_num', 'star_reward_list'));
        $playerNum =0;
        if(!empty($staticUniformIds)){
            foreach ($staticUniformIds as $idx => $staticUniformId) {
                $staticUniform = Static_Data::getUniformInfo($staticUniformId);
                //赛季必须一致
                if(empty($staticUniform['state']) || empty($staticUniform['uniform_season_id']) || $staticUniform['uniform_season_id'] != $seasonId){
                    E(Constant_Status::CONFIG_ERROR);
                }

                $playerUniformGroup = $playerUniformGroups[$idx];
                $star = !empty($playerUniformGroup['star'])?$playerUniformGroup['star']:0;
                $pieceNum = !empty($playerUniformGroup['piece_num'])?$playerUniformGroup['piece_num']:0;
                $starRewards = !empty($playerUniformGroup['star_reward_list'])?json_decode($playerUniformGroup['star_reward_list'], true):array();
                $oneStar = Static_Data::getUniformQualityStar($staticUniform['quality'], 1);
                //有星级 || 碎片足够升1星
                if($star > 0 || $pieceNum >= $oneStar['cost_piece']){
                    $playerNum ++;
                }
                $redFlag = 0;
                //满足升星碎片数量
                if($star < $qualityMap[$staticUniform['quality']]['star_limit'] ){
                    $nextStar = Static_Data::getUniformQualityStar($staticUniform['quality'], $star + 1);
                    if($pieceNum >= $nextStar['cost_piece']){
                        $redFlag = 1;
                    }
                }
                //升星领奖
                if(!$redFlag && $star > 0){
                    for ($checkStar =1; $checkStar <= $star ; $checkStar++){
                        if(empty($starRewards[$checkStar])){
                            $redFlag = 1;
                            break;
                        }
                    }
                }
                $row = array(
                    'uniform_id' => $staticUniformId,
                    'star'       => $star,
                    'piece_num'  => $pieceNum,
                    'quality'    => $staticUniform['quality'],
                    'name'       => $staticUniform['name'],
                    'short_name' => $staticUniform['short_name'],
                    'type'       => $staticUniform['type'],
                    'image'     =>  $staticUniform['image'],
                    'desc'       => $staticUniform['desc'],
                    'flag'      =>$redFlag,
                );
                $list[] = $row;
            }
        }
        $showQuality = array();
        $qualityList = Static_Data::getUniformQualityMap();
        if($qualityList){
            foreach ($qualityList as $qualityId=>$qualityInfo){
                $showQuality[$qualityId] = array('name'=>$qualityInfo['name']);
            }
        }
        $result = array(
            'list'=>$list,
            'player_num'=>$playerNum,
            'star_list'=>Static_Data::getUniformQualityStarList(),
            'quality_list'=>$showQuality,
            'type_list' =>Static_Data::getUniformTypeList(),
        );
        return $result;
    }

    /**
     * 获取赛季当前主题娃娃机
     * @param $seasonId
     * @return array|mixed
     * @throws Exception
     */
    public function getSeasonCurrentTheme($seasonId, $playerTeamId = 0){
        $nowTime = tt_time();
        $ids = Static_Data::getUniformSeasonThemeList($seasonId);
        $currentTheme = array();
        foreach ($ids as $themeId) {
            $staticTheme = Static_Data::getUniformThemeInfo($themeId);
            if(empty($staticTheme['state'])){
                continue;
            }
            if($nowTime < $staticTheme['start_time']){
                continue;
            }
            if($nowTime > $staticTheme['end_time']){
                continue;
            }
            $currentTheme = $staticTheme;
            //玩家球队信息
            if($playerTeamId && !empty($staticTheme['team_images'][$playerTeamId])){
                $currentTheme["image"] = C("ITEM.IMG_URL") . $staticTheme['team_images'][$playerTeamId];
            }
            break;
        }
        return $currentTheme;
    }

    //获取玩家单个主题娃娃机信息
    public function getPlayerThemeInfo($staticInfo){
        $fields = array('open_num', 'free_day', 'free_day_num', 'bingo_num', 'debingo_num', 'normal_bingo_num', 'limit_open_day', 'limit_open_num');
        $playerThemeInfo = $this->redis->getPlayerUniformTheme($this->uid, $staticInfo['id'], $fields);
        foreach ($fields as $field) {
            $playerThemeInfo[$field] = !empty($playerThemeInfo[$field]) ? $playerThemeInfo[$field] : 0;
        }
        $currDate = date('Ymd');
        //玩家单日限抽次数
        if ($staticInfo['user_max_type'] == 1){
            if ($currDate != $playerThemeInfo['limit_open_day']){
                $playerThemeInfo['limit_open_num'] = 0;
            }
        }
        //单日免费次数
        if($staticInfo['day_free_num']){
            if ($currDate != $playerThemeInfo['free_day']){
                $playerThemeInfo['free_day_num'] = 0;
            }
        }
        return $playerThemeInfo;
    }


    /**
     * 单个主题娃娃机首页
     * @param $id
     * @return array
     * @throws Exception
     */
    public function themeIndex($id) {
        //功能开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_UNIFORM)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $nowTime = tt_time();
        $staticUniform = Static_Data::getUniformThemeInfo($id);
        if(empty($staticUniform['state']) || empty($staticUniform['uniform_season_id'])){
            E(Constant_Status::UNIFORM_THEME_NOT_EXISTS);
        }
        $staticSeason = Static_Data::getUniformSeasonInfo($staticUniform['uniform_season_id']);
        //赛季不存在
        if(empty($staticSeason['state'])){
            E(Constant_Status::UNIFORM_SEASON_NOT_EXISTS);
        }
        if($nowTime < $staticUniform['start_time']){
            E(Constant_Status::UNIFORM_THEME_NOT_START);
        }
        if($nowTime > $staticUniform['end_time']){
            E(Constant_Status::UNIFORM_THEME_END);
        }
        $themeInfo = array();
        $keys = array(
            "id",
            "title",
            "cost_type", // 消费类型
            "cost_num", // 单抽价格
            "cost_item_id", // 消耗道具ID
            "item_diamond_num", // 道具抵扣钻石数量 1道具需要消耗多少钻石
            "user_max_type", //限购类型
            "user_max_num", // 最大购买数量
            "icon", // 图标
            "image", // 背景图片
            "start_time",
            "end_time",
            "protect_quality", // 保底级别
            "day_free_num",//每日免费次数
            "quality_list",
            "sort", // 排序
        );
        //获取玩家单个主题卡包信息
        $playerThemeInfo = $this->getPlayerThemeInfo($staticUniform);

        foreach ($keys as $v) {
            if(isset($staticUniform[$v])){
                $themeInfo[$v] = $staticUniform[$v];
            }
        }

        //优先按玩家主队展示球衣图片
        $player = Redis('Player')->getPlayerById($this->uid, ['team_id']);
        if($player['team_id'] && !empty($staticUniform['team_images'][$player['team_id']])){
            $themeInfo["image"] = C("ITEM.IMG_URL") . $staticUniform['team_images'][$player['team_id']];
        }

        if ($staticUniform["user_max_num"] > 0) {
            $themeInfo["remain_count"] = $staticUniform["user_max_num"] - $playerThemeInfo['limit_open_num']; // 剩余数量
            if ($themeInfo["remain_count"] < 0) {
                $themeInfo["remain_count"] = 0;
            }
        }
        if (2 == $staticUniform["bingo_type"]) { // 不重置手气值展示
            $lucky = $playerThemeInfo['bingo_num'];
            $themeInfo["lucky_count"] = $staticUniform["bingo"]; // 剩余数量
            if (!empty($lucky)) {
                $themeInfo["lucky_count"] = $staticUniform["bingo"] - ($lucky % $staticUniform["bingo"]);
            }
        }
        else if (1 == $staticUniform["bingo_type"]) { // 重置手气值展示
            $lucky = $playerThemeInfo['bingo_num'];
            $themeInfo["lucky_count"] = $staticUniform["bingo"] - $lucky; // 剩余数量
        }

        //小保底手气值
        $themeInfo["normal_lucky_count"] = 0;
        $themeInfo["normal_bingo_des"] = "";
        $userNormalLucky = $staticUniform["normal_bingo"];
        if (!empty($staticUniform["normal_bingo"]) && !empty($staticUniform['normal_bingo_des'])) {
            $normalBingo = $playerThemeInfo['normal_bingo_num'];
            if (!empty($normalBingo)) {
                $userNormalLucky = $staticUniform["normal_bingo"] - $normalBingo;
            }
            if($userNormalLucky > 0){
                $themeInfo["normal_lucky_count"] = $userNormalLucky;
                $themeInfo["normal_bingo_des"] = $staticUniform['normal_bingo_des'];
            }
        }
        //每日还可使用的免费次数
        $themeInfo["remain_free_count"] = 0;
        if (!empty($staticUniform['day_free_num'])) {
            $themeInfo["remain_free_count"] = $staticUniform['day_free_num'] - $playerThemeInfo['free_day_num'];
            if ($themeInfo["remain_free_count"] < 0) {
                $themeInfo["remain_free_count"] = 0;
            }
        }
        //消耗道具
        if($staticUniform['cost_type'] == Constant_Param::AWARD_TYPE_ITEM){
            $itemInfo = tt_get_item_info(Static_Data::getItemInfo($staticUniform['cost_item_id']));
            $itemInfo['has_num'] = M('User_PlayerBag')->getItemNum($staticUniform['cost_item_id']);
            $themeInfo['item_info'] = $itemInfo;
        }
        $result = array(
            'info'=>$themeInfo,
        );
        return $result;
    }


    /**
     * 抽娃娃机球衣碎片
     * @param $id
     * @param $count
     * @return array
     * @throws Exception
     */
    public function openTheme($id, $count) {
        //功能开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_UNIFORM)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        //只支持单抽 或 10抽
        if(!tt_is_int($id) || !tt_is_int($count) || ($count != 1 && $count != self::GUESS_TEN)){
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        $staticTheme = Static_Data::getUniformThemeInfo($id);
        if(empty($staticTheme['state']) || empty($staticTheme['uniform_season_id']) || empty($staticTheme['theme_type'])){
            E(Constant_Status::UNIFORM_THEME_NOT_EXISTS);
        }
        $staticSeason = Static_Data::getUniformSeasonInfo($staticTheme['uniform_season_id']);
        //赛季不存在
        if(empty($staticSeason['state'])){
            E(Constant_Status::UNIFORM_SEASON_NOT_EXISTS);
        }
        if($nowTime < $staticTheme['start_time']){
            E(Constant_Status::UNIFORM_THEME_NOT_START);
        }
        if($nowTime > $staticTheme['end_time']){
            E(Constant_Status::UNIFORM_THEME_END);
        }
        //加锁
        $this->addLock();
        $playerThemeInfo = $this->getPlayerThemeInfo($staticTheme);
        // 有限定次数，判断抽卡是否超过次数限制
        if (!empty($staticTheme["user_max_num"])) { // 有限定次数，判断抽卡是否超过次数限制
            $userMaxNum = $staticTheme["user_max_num"];
            $rollCount = $playerThemeInfo['limit_open_num'];
            if (($rollCount + $count) > $userMaxNum) {
                E(Constant_Status::UNIFORM_THEME_NUM_MAX);
            }
        }
        // 判断卡包是否有效 稀有判断 卡包类型对应抽卡次数判断
        $uniformDetailList = Static_Data::getUniformThemeDetailList($staticTheme['theme_type']);
        if (empty($uniformDetailList)) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $lucky = 0;
        // 不重置手气
        if ($staticTheme["bingo_type"] == 2) {
            $lucky = $playerThemeInfo['bingo_num'];
        }
        $uniformDetailMap = array();
        $countNum = count($uniformDetailList);
        while ($countNum >0) {
            $tmp = array_shift($uniformDetailList);
            if ($tmp["state"] == 1) { // 有效状态加入
                $uniformDetailMap[$tmp["id"]] = $tmp;
            }
            -- $countNum;
        }
        unset($uniformDetailList);
        unset($countNum);
        //剩余免费次数
        $staticTheme["remain_free_count"] = 0;
        if (!empty($staticTheme['day_free_num'])) {
            $staticTheme["remain_free_count"] = $staticTheme['day_free_num'] - $playerThemeInfo['free_day_num'];
            if($staticTheme["remain_free_count"] < 0){
                $staticTheme["remain_free_count"] = 0;
            }
        }

        //剩余钻石数量
        $playerResource = M("User_Resource")->getAllResource(array('diamond'));
        $remainDiamondNum = $playerResource['diamond'];

        $costNum = $isFree = 0;
        $exchange = array();
        //免费只能单抽
        if ($staticTheme["remain_free_count"] > 0 ) {
            $count = 1;
            $isFree = 1;
            //免费锁
            $lockKey = tt_create_rkey(array("UNIFORM_THEME_FREE_OPEN_LOCK", $this->uid, $id));
            if(!$this->addLock($lockKey)) {
                E(Constant_Status::PLAYER_LOCKED);
            }
        }else{
            $costNum = abs($staticTheme["cost_num"]  * $count);
            if($staticTheme['cost_type'] == Constant_Param::AWARD_TYPE_ITEM){
                //道具不足 钻石抵扣
                if (empty($staticTheme["cost_item_id"])){
                    E(Constant_Status::CONFIG_ERROR);
                }
                $costItemId = $staticTheme["cost_item_id"];
                $hasItemNum = M('User_PlayerBag')->getItemNum($staticTheme["cost_item_id"]);
                //道具不足，需要抵扣钻石
                if ($hasItemNum < $costNum){
                    if(empty($staticTheme["item_diamond_num"])) {
                        E(Constant_Status::ITEM_NOT_ENOUGH);
                    }
                    //道具不足时,需要抵扣钻石数量
                    $shortItemNum = $costNum - $hasItemNum;
                    $itemDiamondNum = intval(bcmul($shortItemNum, $staticTheme["item_diamond_num"], 0));
                    tt_cost_to_exchange([[$staticTheme['cost_type'], $costItemId, $hasItemNum]], $exchange);
                    tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $itemDiamondNum]], $exchange);

                    //道具消费活动(抵扣的部分也要计入消费道具)
                    M('Common_Tracer')->activity(array(
                        Constant_Param::ACTIVITY_ITEM_COST_TIMES => $costNum - $hasItemNum,
                    ), $this->uid, tt_time(), array(
                        Constant_Param::ACTIVITY_ITEM_COST_TIMES => $costItemId,
                    ));
                }else{
                    tt_cost_to_exchange([[$staticTheme['cost_type'], $costItemId, $costNum]], $exchange);
                }
            }else{
                //消耗资源
                tt_cost_to_exchange([[$staticTheme['cost_type'], $staticTheme['cost_item_id'], $costNum]], $exchange);
            }
        }
        $rolls = $this->rollUniformTheme($staticTheme, $uniformDetailMap, $lucky, $count, $userNormalBingo, $playerThemeInfo);

        //合并道具数量
        $setItemArr = $recycleList = array();
        $saveRolls = $rolls;
        foreach ($rolls as $rollsValue) {
            $str = tt_create_rkey(array($rollsValue['reward_type'], $rollsValue['reward_item_id']));
            if (!isset($setItemArr[$str])){
                $setItemArr[$str] = $rollsValue;
            }else{
                $setItemArr[$str]['reward_num'] += $rollsValue['reward_num'];
            }
        }
        //卡牌品质
        $uniformQualityMap = Static_Data::getUniformQualityMap();
        $uniformList = array();
        foreach ($setItemArr as $str => $rollItem){
            if($rollItem['reward_type'] == Constant_Param::AWARD_TYPE_UNIFORM_PIECE){
                $staticUniform = Static_Data::getUniformInfo($rollItem['reward_item_id']);
                $staticQuality = $uniformQualityMap[$staticUniform['quality']];
                $playerUniform = $this->redis->getPlayerUniformInfo($this->uid, $staticUniform['id'], array('star', 'piece_num'));
                $uniformList[$staticUniform['id']] = array(
                    'static_uniform'=>$staticUniform,
                    'reward_num'  => $rollItem['reward_num'],
                    'is_recycle'=>0,
                );
                if(!empty($playerUniform['star']) && $playerUniform['star'] >= $staticQuality['star_limit']){
                    //玩家球衣已升满星，直接将球衣碎片转成资源回收
                    $recycleRewardInfo = Static_Data::getRewardDetailInfo($staticQuality['recycle_reward_id']);
                    tt_reward_to_exchange($recycleRewardInfo['awards'], $exchange, $rollItem['reward_num']);
                    $uniformList[$staticUniform['id']]['is_recycle'] = 1;
                    //回收资源
                    $uniformList[$staticUniform['id']]['recycle_reward'] = tt_get_view_rewards($recycleRewardInfo['awards'], $rollItem['reward_num']);
                    $recycleList[] = array(
                        'id'=>$rollItem['id'],
                        'static_uniform' => $staticUniform['id'],
                        'reward_num' => $rollItem['reward_num'],
                    );
                }else{
                    tt_reward_to_exchange([[$rollItem['reward_type'], $rollItem['reward_item_id'], $rollItem['reward_num']]], $exchange);
                }
            }else{
                tt_reward_to_exchange([[$rollItem['reward_type'], $rollItem['reward_item_id'], $rollItem['reward_num']]], $exchange);
            }
        }
        $exchangeResult = M("User_Player")->exchange($exchange);
        // 构建返回信息
        $result = array(
            "id"                 => $id, // 卡包id
            "title"               => $staticTheme["title"],
            "remain_free_count"  => $staticTheme["remain_free_count"] < 0 ? 0 : $staticTheme["remain_free_count"],
            "rolls"              => $uniformList,
            "exchange"           => $exchangeResult,
        );

        // 计算剩余次数
        if ($staticTheme["user_max_num"] > 0) {
            $staticTheme["remain_count"] = $staticTheme["user_max_num"] - $playerThemeInfo['limit_open_num'] - $count;
            if($staticTheme["remain_count"] < 0){
                $staticTheme["remain_count"] = 0;
            }
        }
        else {
            $staticTheme["remain_count"] = 0;
        }

        if ($staticTheme["bingo_type"] == 2) {
            $staticTheme["lucky_count"] = $staticTheme["bingo"]; // 剩余数量
            if (!empty($lucky)) {
                $staticTheme["lucky_count"] = $staticTheme["bingo"] - ($lucky % $staticTheme["bingo"]);
            }
        }
        else if ($staticTheme["bingo_type"] == 1) {
            $staticTheme["lucky_count"] = $staticTheme["bingo"]; // 剩余数量
            if (!empty($lucky)) {
                $staticTheme["lucky_count"] = $staticTheme["bingo"] - $lucky;
            }
        }
        else {
            $staticTheme["lucky_count"] = 0;
        }
        $staticTheme["lucky_count"] = $staticTheme["lucky_count"] < 0 ? 0 : $staticTheme["lucky_count"]; // 抽卡后玩家大保底手气值
        $staticTheme["normal_lucky_count"] = $staticTheme["normal_bingo"]; // 剩余数量
        if (!empty($staticTheme["normal_bingo"])) {
            if (!empty($userNormalBingo)) {
                $staticTheme["normal_lucky_count"] = $staticTheme["normal_bingo"] - $userNormalBingo;
            }
        }
        $staticTheme["normal_lucky_count"] = $staticTheme["normal_lucky_count"] < 0 ? 0 : $staticTheme["normal_lucky_count"];

        $result["remain_count"] = $staticTheme["remain_count"] < 0 ? 0 : $staticTheme["remain_count"];
        $result["lucky_count"] = $staticTheme["lucky_count"];
        $result["user_max_num"] = $staticTheme["user_max_num"];

        //有小保底
        $result["normal_bingo_des"] = '';
        $result["normal_lucky_count"] = 0;
        if(!empty($staticTheme["normal_bingo"]) && !empty($staticTheme["normal_bingo_des"]) && !empty($staticTheme["normal_lucky_count"])){
            $result["normal_bingo_des"] = $staticTheme["normal_bingo_des"];
            $result["normal_lucky_count"] = $staticTheme["normal_lucky_count"];
        }

        // 处理抽卡后续Log++
        $this->_dealOpenUniformData($staticTheme, $playerThemeInfo,  $saveRolls, $recycleList, $isFree, $count, $costNum);
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'uniform', array('id'=>$staticTheme['uniform_season_id']));
        return $result;
    }


    //按权重随机
    private function rollUniformTheme($uniformTheme, $uniformDetailMap, &$userLucky, $count, &$userNormalBingo, $playerThemeInfo) {
        $result = array();
        // 限购加锁
        if (!empty($uniformTheme["user_max_num"])) {
            $lockKey = tt_create_rkey(array('UNIFORM_THEME_ROLL_LIMIT_LOCK', $uniformTheme["id"], $this->uid));
            if(!$this->addLock($lockKey)) {
                E(Constant_Status::PLAYER_LOCKED);
            }
        }
        // 构建不同类型的roll数据
        $rollAry = $rareRollAry = $debingoAry = $normalAry = $remainAry = $userCollectHave = $tenGold = array();
        foreach ($uniformDetailMap as $v) {
            if ($v["weight"] > 0) {
                $rollAry[$v["id"]] = $v["weight"]; // 所有卡牌权重
            }
            if ($v["type"] == 2) { // 稀有卡类型
                if ($v["rare_weight"] > 0) {
                    $rareRollAry[$v["id"]] = $v["rare_weight"]; // 大保底权重
                }
                if ($uniformTheme["normal_bingo"] > 0 && $v["normal_weight"] > 0) {
                    $normalAry[$v["id"]] = $v["normal_weight"]; // 小保底权重
                }
            }
            if ($uniformTheme["bingo_type"] == 1 && $v["type"] != 2 && $v["weight"] > 0) { // 重置手气类型时反保护
                $debingoAry[$v["id"]] = $v["weight"]; // 反保护权重
            }
        }

        if ($uniformTheme["bingo_type"] == 2) { // 不重置手气
            if (empty($rareRollAry)) {
                E(Constant_Status::UNIFORM_THEME_DRAW_FAILURE);
            }
        }
        else if ($uniformTheme["bingo_type"] == 1) { // 重置手气
            if (empty($rareRollAry) || empty($debingoAry)) {
                E(Constant_Status::UNIFORM_THEME_DRAW_FAILURE);
            }
        }

        if (empty($rollAry)) {
            E(Constant_Status::UNIFORM_THEME_DRAW_FAILURE);
        }
        if ($uniformTheme["normal_bingo"] > 0 && empty($normalAry)) {
            E(Constant_Status::UNIFORM_THEME_DRAW_FAILURE);
        }
        $bingo = 0; // 大保底手气值
        $debingo = 0; // 大保底反保护手气值
        $normalBingo = 0; // 小保底手气值
        if($uniformTheme["bingo_type"] == 1) { // 重置手气
            $bingo = $playerThemeInfo['bingo_num'];
            $debingo = $playerThemeInfo['debingo_num'];
        }
        if ($uniformTheme["normal_bingo"] > 0) {
            $normalBingo = $playerThemeInfo['normal_bingo_num'];
        }

        //正常抽卡
        $i = 0; // 手气计数
        while ($i < $count) {
            // 稀有处理 (保底且满5次)
            ++$i;
            if ($uniformTheme["bingo_type"] == 2) { // 不重置手气
                ++$userLucky;
                if ($userLucky % $uniformTheme["bingo"] == 0) { // 大保底权重随机
                    $tmp = $uniformDetailMap[tt_random_by_weight($rareRollAry, 1)];
                } else {
                    $tmp = $uniformDetailMap[tt_random_by_weight($rollAry, 1)]; // 随机
                }
            }
            else if ($uniformTheme["bingo_type"] == 1) { // 重置手气
                ++$bingo;
                ++$normalBingo;

                if ($bingo >= $uniformTheme["bingo"]) { // 满足大保底
                    $tmp = $uniformDetailMap[tt_random_by_weight($rareRollAry, 1)];
                    $bingo = 0; // 大保底手气清0
                    $debingo = $uniformTheme["debingo"]; // 启动反手气保护
                }
                else {
                    if ($uniformTheme["normal_bingo"] > 0 && ($normalBingo >= $uniformTheme["normal_bingo"])) { // 满足小保底
                        $tmp = $uniformDetailMap[tt_random_by_weight($normalAry, 1)];
                        if ($tmp["rare_weight"] > 0) { // 也是大保底卡
                            $bingo = 0; // 大保底手气清0
                            $debingo = $uniformTheme["debingo"]; // 启动反手气保护
                        }
                    } else {
                        if ($uniformTheme["debingo"] && $debingo > 0 && $debingo <= $uniformTheme["debingo"]) {
                            $tmp = $uniformDetailMap[tt_random_by_weight($debingoAry, 1)]; // 剔除稀有卡牌随机
                            --$debingo;
                        } else {
                            $tmp = $uniformDetailMap[tt_random_by_weight($rollAry, 1)]; // 随机
                        }
                        if ($tmp["rare_weight"] > 0) { // 也是大保底卡牌
                            $bingo = 0; // 大保底手气清0
                            $debingo = $uniformTheme["debingo"]; // 启动反手气保护
                        }
                    }
                }
                if ($tmp["type"] == 2 && !empty($tmp["normal_weight"])) {  // 中稀有小保底手气清0
                    $normalBingo = 0;
                }
            }
            else { // 无手气值
                $tmp = $uniformDetailMap[tt_random_by_weight($rollAry, 1)]; // 随机
            }
            if(empty($tmp)) {
                E(Constant_Status::CONFIG_ERROR);
            }
            $result[] = $tmp;
        }

        if ($uniformTheme["bingo_type"] == 1) { // 重置手气
            $this->redis->setPlayerUniformTheme($this->uid, $uniformTheme['id'], array('bingo_num'=>$bingo), $this->playerExpireTime);
            $this->redis->setPlayerUniformTheme($this->uid, $uniformTheme['id'], array('debingo_num'=>$debingo), $this->playerExpireTime);
            $userLucky = $bingo;
        }else if ($uniformTheme["bingo_type"] == 2) {
            // 设置玩家卡包购买数量(不重置手气)
            $this->redis->hincrPlayerUniformTheme($this->uid, $uniformTheme['id'], 'bingo_num', $count, $this->playerExpireTime);
        }

        if ($uniformTheme["normal_bingo"] > 0) {
            $this->redis->setPlayerUniformTheme($this->uid, $uniformTheme['id'], array('normal_bingo_num'=>$normalBingo), $this->playerExpireTime);
        }
        $userNormalBingo = $normalBingo;
        return $result;
    }

    //抽球衣Log++
    private function _dealOpenUniformData($staticTheme, $playerThemeInfo, $rolls, $recycleList, $isFree, $count, $totalCost) {
        // 构建当前时间戳
        $nowTime = tt_time();
        // 保存玩家抽球衣碎片信息
        $saveData = array(
            "player_id"            => $this->uid,
            'is_free'              => $isFree,
            "count"                => $count,
            "cost_type"            => $staticTheme["cost_type"],
            'cost_item_id'         => $staticTheme['cost_item_id'],
            "cost"                 => $totalCost,
            "season_id"            => $staticTheme["uniform_season_id"],
            "theme_id"             => $staticTheme["id"],
            "lucky_count"          => $staticTheme["lucky_count"],
            "normal_lucky_count"   => $staticTheme["normal_lucky_count"],
            "rolls"                => json_encode($rolls),
            'recycle_list'         => json_encode($recycleList),
            "create_time"          => $nowTime,
            "table"                => "player_uniform_theme_log",
        );
        Redis('Tracer')->addLog($saveData);
        $currDate = date('Ymd');
        //玩家限购次数++
        if ($staticTheme["user_max_num"] > 0){
            $playerThemeInfo['limit_open_day'] = !empty($playerThemeInfo['limit_open_day']) ? $playerThemeInfo['limit_open_day'] : 0;
            $playerThemeInfo['limit_open_num'] = !empty($playerThemeInfo['limit_open_num']) ? $playerThemeInfo['limit_open_num'] : 0;
            //日限制
            if ($staticTheme['user_max_type'] == 1){

                $updatePlayerThemeData['limit_open_day'] = $currDate;
                if ($currDate != $playerThemeInfo['limit_open_day']){
                    $playerThemeInfo['limit_open_num'] = 0;
                }
            }
            $updatePlayerThemeData['limit_open_num'] = $playerThemeInfo['limit_open_num'] + $count;
            $this->redis->setPlayerUniformTheme($this->uid, $staticTheme['id'], $updatePlayerThemeData, $this->playerExpireTime);
        }

        //免费次数++
        if ($staticTheme["day_free_num"] > 0){
            $playerThemeInfo['free_day'] = !empty($playerThemeInfo['free_day']) ? $playerThemeInfo['free_day'] : 0;
            $playerThemeInfo['free_day_num'] = !empty($playerThemeInfo['free_day_num']) ? $playerThemeInfo['free_day_num'] : 0;
            if ($currDate != $playerThemeInfo['free_day']){
                $playerThemeInfo['free_day_num'] = 0;
            }
            $updatePlayerThemeFree = array();
            $updatePlayerThemeFree['free_day'] = $currDate;
            $updatePlayerThemeFree['free_day_num'] = $playerThemeInfo['free_day_num'] + $count;
            $this->redis->setPlayerUniformTheme($this->uid, $staticTheme['id'], $updatePlayerThemeFree, $this->playerExpireTime);
        }
        //玩家抽取总次数++
        $this->redis->hincrPlayerUniformTheme($this->uid, $staticTheme['id'], 'open_num', $count, $this->playerExpireTime);
        $this->redis->setPlayerUniformTheme($this->uid, $staticTheme['id'], array('end_time'=>$staticTheme['end_time']), $this->playerExpireTime);
        return true;
    }

    /**
     * 添加球衣碎片
     *  //TODO::红点++
     * @param $staticUniformId : 球衣id
     * @param $pieceNum
     */
    public function addUniformPiece($staticUniformId, $pieceNum) {
        $this->redis->hincrPlayerUniformPieceNum($this->uid, $staticUniformId, $pieceNum, $this->playerExpireTime);
        $this->redis->addPlayerUniformPieceList($this->uid, $staticUniformId, $this->playerExpireTime);
        //获得球衣碎片日志
        M('Common_Tracer')->trace(Model_Common_Tracer::PLAYER_UNIFORM_PIECE_GAIN, $this->uid, $pieceNum, $staticUniformId);
    }

    /**
     * 球衣详情
     * @param $uniformId
     * @return array
     * @throws Exception
     */
    public function uniformDetail($uniformId, $flag = 0){
        //功能开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_UNIFORM)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $staticUniform = Static_Data::getUniformInfo($uniformId);
        if(empty($staticUniform['state']) || empty($staticUniform['uniform_season_id'])){
            if($flag){
                return 0;
            }
            E(Constant_Status::PARAM_ERROR);
        }
        $staticSeason = Static_Data::getUniformSeasonInfo($staticUniform['uniform_season_id']);
        //赛季不存在
        if(empty($staticSeason['state'])){
            if($flag){
                return 0;
            }
            E(Constant_Status::UNIFORM_SEASON_NOT_EXISTS);
        }
        $playerUniform = $this->redis->getPlayerUniformInfo($this->uid, $uniformId);
        if(empty($playerUniform['star'])){
            $playerUniform['star'] = 0;
        }
        if(empty($playerUniform['piece_num'])){
            $playerUniform['piece_num'] = 0;
        }
        $starList = Static_Data::getUniformStarRewardList($uniformId);
        $list = array();
        if(!empty($starList)){
            foreach ($starList as $star){
                $staticStarRewardInfo = Static_Data::getUniformStarRewardInfo($uniformId, $star);
                if(empty($staticStarRewardInfo['state'])){
                    continue;
                }
                $isReceived = !empty($playerUniform['star_reward_list'][$star])?$playerUniform['star_reward_list'][$star]:0;
                if($flag && !$isReceived && $playerUniform['star'] >= $star){
                    return 1;
                }

                $staticQualityStar = Static_Data::getUniformQualityStar($staticUniform['quality'], $star);
                //满足升星碎片数量
                if($flag && $playerUniform['star'] < $star && $playerUniform['piece_num'] >= $staticQualityStar['cost_piece']){
                    return 1;
                }
                $rewardDetail = Static_Data::getRewardDetailInfo($staticStarRewardInfo['reward_detail_id']);
                $tmp = array(
                    'star'    =>$star,
                    'buff_id'     => $staticStarRewardInfo['buff_id'],
                    'add_exp'     => $staticStarRewardInfo['add_exp'],
                    'reward'      => tt_get_view_rewards($rewardDetail['awards']),
                    'is_received' => $isReceived,
                );
                $list[] = $tmp;
            }
        }
        $uniformQualityMap = Static_Data::getUniformQualityMap();
        $staticQuality = $uniformQualityMap[$staticUniform['quality']];
        $nextStarDetail = array();
        $currStar = !empty($playerUniform['star'])?$playerUniform['star']:0;
        if($currStar < $staticQuality['star_limit']){
            $nextStarDetail  = Static_Data::getUniformQualityStar($staticUniform['quality'], $currStar + 1 );
            if(empty($nextStarDetail['cost_piece'])){
                if($flag){
                    return 0;
                }
                E(Constant_Status::CONFIG_ERROR);
            }
        }
        if($flag){
            return 0;
        }
        $result = array(
            'list'=>$list,
            'star'=>$currStar,
            'piece_num'=>!empty($playerUniform['piece_num'])?$playerUniform['piece_num']:0,
            'max_star' => $staticQuality['star_limit'],
            'next_piece_num'=>!empty($nextStarDetail['cost_piece'])?$nextStarDetail['cost_piece']:0,
        );
        return $result;
    }

    /**
     * 球衣升星
     * @param $uniformId
     * @return array
     * @throws Exception
     */
    public function setUniformStar($uniformId){
        //功能开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_UNIFORM)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $this->addLock();
        $staticUniform = Static_Data::getUniformInfo($uniformId);
        if(empty($staticUniform['state']) || empty($staticUniform['uniform_season_id'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $staticSeason = Static_Data::getUniformSeasonInfo($staticUniform['uniform_season_id']);
        //赛季不存在
        if(empty($staticSeason['state'])){
            E(Constant_Status::UNIFORM_SEASON_NOT_EXISTS);
        }
        $playerUniform = $this->redis->getPlayerUniformInfo($this->uid, $uniformId, array('star', 'piece_num'));
        if(empty($playerUniform['star'])){
            $playerUniform['star'] = 0;
        }
        $uniformQualityMap = Static_Data::getUniformQualityMap();
        $staticQuality = $uniformQualityMap[$staticUniform['quality']];
        if($playerUniform['star'] >= $staticQuality['star_limit']){
            E(Constant_Status::UNIFORM_STAR_MAX);
        }
        //只能一星一星升
        $nextStar = $playerUniform['star'] + 1;
        $nextStarDetail = Static_Data::getUniformQualityStar($staticUniform['quality'], $nextStar);
        if(empty($nextStarDetail['cost_piece']) || $nextStarDetail['cost_piece'] <= 0){
            E(Constant_Status::UNIFORM_STAR_MAX);
        }
        //碎片数量不足
        if($playerUniform['piece_num'] < $nextStarDetail['cost_piece']){
            E(Constant_Status::UNIFORM_PIECE_SHORT);
        }
        //本次消耗碎片数量
        $costPieceNum = $nextStarDetail['cost_piece'];
        $recyclePicecNum = 0;
        $leftPiece = $playerUniform['piece_num'] - $nextStarDetail['cost_piece'];
        $exchange = $exchangeResult = array();
        //玩家球衣已升满星，直接将球衣剩余的碎片转成资源回收
        if($nextStar >= $staticQuality['star_limit'] && $leftPiece > 0){
            $recycleRewardInfo = Static_Data::getRewardDetailInfo($staticQuality['recycle_reward_id']);
            tt_reward_to_exchange($recycleRewardInfo['awards'], $exchange, $leftPiece);
            $exchangeResult = M('User_Player')->exchange($exchange);
            $recyclePicecNum = $leftPiece;
            $costPieceNum = $playerUniform['piece_num'];
        }
        $this->redis->hincrPlayerUniformPieceNum($this->uid, $uniformId, -$costPieceNum, $this->playerExpireTime);
        $this->redis->setPlayerUniformInfo($this->uid, $uniformId, array('star'=>$nextStar), $this->playerExpireTime);
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'uniform', array('id'=>$staticUniform['uniform_season_id']));
        // 消耗球衣碎片日志
        M('Common_Tracer')->trace(Model_Common_Tracer::PLAYER_UNIFORM_PIECE_COST, $this->uid, $costPieceNum, $uniformId, array($nextStar));
        $result = array(
            'star'=>$nextStar,
            'exchange'=>$exchangeResult,
            'recycle_piece_num'=>$recyclePicecNum,
        );
        return $result;
    }

    /**
     * 球衣星级领奖
     * @param $uniformId
     * @return array
     * @throws Exception
     */
    public function receiveUniformStar($uniformId){
        //功能开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_UNIFORM)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $this->addLock();
        $staticUniform = Static_Data::getUniformInfo($uniformId);
        if(empty($staticUniform['state']) || empty($staticUniform['uniform_season_id'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $staticSeason = Static_Data::getUniformSeasonInfo($staticUniform['uniform_season_id']);
        //赛季不存在
        if(empty($staticSeason['state'])){
            E(Constant_Status::UNIFORM_SEASON_NOT_EXISTS);
        }

        $playerUniform = $this->redis->getPlayerUniformInfo($this->uid, $uniformId, array('star', 'star_reward_list'));
        $rewardList = $playerUniform['star_reward_list'];
        //星级不足
        if(empty($playerUniform['star'])){
            E(Constant_Status::PARAM_ERROR);
        }

        $exchange = array();
        for($star = 1; $star <= $playerUniform['star']; $star++){
            //已领奖
            if(!empty($rewardList[$star])){
                continue;
            }
            $starInfo = Static_Data::getUniformStarRewardInfo($uniformId, $star);
            if(empty($starInfo['state'])){
                E(Constant_Status::PARAM_ERROR);
            }

            if(!empty($starInfo['reward_detail_id'])){
                $rewardDetailInfo = Static_Data::getRewardDetailInfo($starInfo['reward_detail_id']);
                tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
            }
            //保存领奖记录
            $rewardList[$star] = $star;
            //底蕴经验值
            if(!empty($starInfo['add_exp'])){
                Redis('CardStore')->triggerAddPlayerCardStoreExp($this->uid, $starInfo['add_exp']);
            }
        }

        $exchangeResult = M('User_Player')->exchange($exchange);
        $this->redis->setPlayerUniformInfo($this->uid, $uniformId, array('star_reward_list'=>json_encode($rewardList)), $this->playerExpireTime);

        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'uniform', array('id'=>$staticUniform['uniform_season_id']));
        $result = array(
            'exchange'=>$exchangeResult,
        );
        return $result;
    }

    /**
     * 羁绊列表
     * @param $seasonId
     * @param int $flag
     * @return array|int
     * @throws Exception
     */
    public function yokeList($seasonId, $flag = 0){
        //功能开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_UNIFORM)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $staticSeason = Static_Data::getUniformSeasonInfo($seasonId);
        //赛季不存在
        if(empty($staticSeason['state'])){
            if($flag){
                return 0;
            }
            E(Constant_Status::UNIFORM_SEASON_NOT_EXISTS);
        }

        $hasList = $list = array();
        $typeStarList = Static_Data::getUniformYokeTypeNums($seasonId);
        if($typeStarList){
            foreach ($typeStarList as $type =>$typeInfo){
                $staticUniformIds = $typeInfo['unifrom_ids'];
                foreach ($staticUniformIds as $uniformId){
                    if(!isset($hasList[$uniformId])){
                        $staticUniform = Static_Data::getUniformInfo($uniformId);
                        //赛季必须一致
                        if(empty($staticUniform['state']) || empty($staticUniform['uniform_season_id']) || $staticUniform['uniform_season_id'] != $seasonId){
                            if($flag){
                                return 0;
                            }
                            E(Constant_Status::CONFIG_ERROR);
                        }
                        $playerUniform = $this->redis->getPlayerUniformInfo($this->uid, $uniformId, array('star'));
                        $hasList[$uniformId] = !empty($playerUniform['star'])?$playerUniform['star']:0;
                    }
                }

                $playerUniformYoke = $this->redis->getPlayerUniformYoke($this->uid, $seasonId, $type, array('reward_list'));
                $rewardList = $playerUniformYoke['reward_list'];
                foreach ($typeInfo['star_list'] as $star){
                    //最低1星
                    if(empty($star) || $star <= 0){
                        continue;
                    }
                    $yokeInfo =  Static_Data::getUniformYokeInfo($seasonId, $type, $star);
                    if(empty($yokeInfo['state'])){
                        continue;
                    }
                    if(empty($yokeInfo['unifrom_ids'])){
                        continue;
                    }
                    //已领奖 && 不是本类型最后一个
                    if(!empty($rewardList[$star]) && $star < $typeInfo['max_star']){
                        continue;
                    }
                    $uniformList = array();
                    $ableNum = 0;
                    foreach ($yokeInfo['unifrom_ids'] as $staticUniformId){
                        $uniformList[$staticUniformId] = Static_Data::getUniformInfo($staticUniformId);
                        $uniformList[$staticUniformId]['star'] = !empty($hasList[$staticUniformId])?$hasList[$staticUniformId]:0;
                        //星级满足
                        if($uniformList[$staticUniformId]['star'] >= $star){
                            $ableNum ++;
                        }
                    }
                    //需要集齐卡牌数量
                    $needAbleNum = count($yokeInfo['unifrom_ids']);
                    if($flag && $ableNum > 0 && $ableNum >= $needAbleNum && empty($rewardList[$star])){
                        return 1;
                    }
                    $rewardDetail = Static_Data::getRewardDetailInfo($yokeInfo['reward_detail_id']);
                    $disAble = 1;
                    if($ableNum >= $needAbleNum && empty($rewardList[$star])){
                        $disAble = 0;
                    }
                    $sort = sprintf("%01d", $disAble) . sprintf("%06d", $type);
                    $sort = intval($sort);
                    $tmp = array(
                        'type'        => $type,
                        'star'         => $star,
                        'uniform_list'   => $uniformList,
                        'title'       => $yokeInfo['title'],
                        'buff_id'     => $yokeInfo['buff_id'],
                        'add_exp'     => $yokeInfo['add_exp'],
                        'reward'      => tt_get_view_rewards($rewardDetail['awards']),
                        'is_received' => !empty($rewardList[$star])?1:0,
                        'is_able'     => $disAble ?0:1,
                        'sort'        => $sort,
                    );
                    $list[] = $tmp;
                    break;
                }
            }
        }
        if($flag){
            return 0;
        }
        if($list){
            $list = tt_array_sort($list, 'sort', 'SORT_ASC');
        }
        $result = array(
            'list' => $list,
        );
        return $result;
    }

    /**
     * 同类型羁绊奖励列表
     * @param $seasonId
     * @param $type
     * @return array
     * @throws Exception
     */
    public function typeYokeList($seasonId, $type){
        //功能开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_UNIFORM)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $staticSeason = Static_Data::getUniformSeasonInfo($seasonId);
        if(empty($staticSeason['state'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $hasList = $list = array();
        $typeStarList = Static_Data::getUniformYokeTypeNums($seasonId);
        if(empty($typeStarList[$type])){
            E(Constant_Status::PARAM_ERROR);
        }
        $typeInfo = $typeStarList[$type];
        $staticUniformIds = $typeInfo['unifrom_ids'];
        foreach ($staticUniformIds as $uniformId){
            if(!isset($hasList[$uniformId])){
                $staticUniform = Static_Data::getUniformInfo($uniformId);
                //赛季必须一致
                if(empty($staticUniform['state']) || empty($staticUniform['uniform_season_id']) || $staticUniform['uniform_season_id'] != $seasonId){
                    E(Constant_Status::CONFIG_ERROR);
                }
                $playerUniform = $this->redis->getPlayerUniformInfo($this->uid, $uniformId, array('star'));
                $hasList[$uniformId] = !empty($playerUniform['star'])?$playerUniform['star']:0;
            }
        }
        $playerUniformYoke = $this->redis->getPlayerUniformYoke($this->uid, $seasonId, $type, array('reward_list'));
        $rewardList = $playerUniformYoke['reward_list'];
        foreach ($typeInfo['star_list'] as $star){
            //最低1星
            if(empty($star) || $star <= 0){
                continue;
            }
            $yokeInfo =  Static_Data::getUniformYokeInfo($seasonId, $type, $star);
            if(empty($yokeInfo['state'])){
                continue;
            }
            if(empty($yokeInfo['unifrom_ids'])){
                continue;
            }
            $uniformList = array();
            $ableNum = 0;
            foreach ($yokeInfo['unifrom_ids'] as $staticUniformId){
                $uniformList[$staticUniformId] = Static_Data::getUniformInfo($staticUniformId);
                $uniformList[$staticUniformId]['star'] = !empty($hasList[$staticUniformId])?$hasList[$staticUniformId]:0;
                if($uniformList[$staticUniformId]['star'] >= $star){
                    $ableNum ++;
                }
            }
            //需要集齐卡牌数量
            $needAbleNum = count($yokeInfo['unifrom_ids']);
            $rewardDetail = Static_Data::getRewardDetailInfo($yokeInfo['reward_detail_id']);
            $isAble = 0;
            if($ableNum >= $needAbleNum && empty($rewardList[$star])){
                $isAble = 1;
            }
            $tmp = array(
                'type'        => $type,
                'star'        => $star,
                'uniform_list'=> $uniformList,
                'title'       => $yokeInfo['title'],
                'buff_id'     => $yokeInfo['buff_id'],
                'add_exp'     => $yokeInfo['add_exp'],
                'reward'      => tt_get_view_rewards($rewardDetail['awards']),
                'is_able'     => $isAble,
                'is_received' => !empty($rewardList[$star])?1:0,
            );
            $list[] = $tmp;
        }
        $result = array(
            'list' => $list,
        );
        return $result;
    }

    /**
     * 羁绊领奖
     * @param $seasonId
     * @param $type
     * @param $star
     * @return array
     * @throws Exception
     */
    public function receiveYoke($seasonId, $type, $star){
        //功能开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_UNIFORM)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $this->addLock();
        //最低1星
        if(empty($star) || $star <= 0){
            E(Constant_Status::PARAM_ERROR);
        }
        $staticSeason = Static_Data::getUniformSeasonInfo($seasonId);
        if(empty($staticSeason['state'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $yokeInfo = Static_Data::getUniformYokeInfo($seasonId, $type, $star);
        if(empty($yokeInfo['state']) || empty($yokeInfo['unifrom_ids']) || empty(count($yokeInfo['unifrom_ids']))){
            E(Constant_Status::PARAM_ERROR);
        }
        $playerUniformYoke = $this->redis->getPlayerUniformYoke($this->uid, $seasonId, $type, array('reward_list'));
        $rewardList = $playerUniformYoke['reward_list'];
        if(!empty($rewardList[$star])){
            E(Constant_Status::CARD_STORE_MEMBER_NUM_REWARD);
        }
        $ableNum = 0;
        foreach ($yokeInfo['unifrom_ids'] as $uniformId){
            $staticUniform = Static_Data::getUniformInfo($uniformId);
            //赛季必须一致
            if(empty($staticUniform['state']) || empty($staticUniform['uniform_season_id']) || $staticUniform['uniform_season_id'] != $seasonId){
                E(Constant_Status::CONFIG_ERROR);
            }
            $playerUniform = $this->redis->getPlayerUniformInfo($this->uid, $uniformId, array('star'));
            $hasNum = !empty($playerUniform['star'])?$playerUniform['star']:0;
            //不满足领奖条件
            if($hasNum < $star){
                E(Constant_Status::UNIFORM_SHORT);
            }
            $ableNum ++;
        }
        //不满足领奖条件
        if(empty($ableNum) || $ableNum != count($yokeInfo['unifrom_ids'])){
            E(Constant_Status::UNIFORM_SHORT);
        }

        $exchange = $exchangeResult = array();
        if(!empty($yokeInfo['reward_detail_id'])){
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($yokeInfo['reward_detail_id']);
            tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        //保存领奖记录
        $rewardList[$star] = $ableNum;
        $this->redis->setPlayerUniformYoke($this->uid, $seasonId, $type,  array('reward_list'=>json_encode($rewardList)), $this->playerExpireTime);

        //底蕴经验值
        if(!empty($yokeInfo['add_exp'])){
            Redis('CardStore')->triggerAddPlayerCardStoreExp($this->uid, $yokeInfo['add_exp']);
        }
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'uniform', array('id'=>$seasonId));
        $result = array(
            'exchange'=>$exchangeResult,
        );
        return $result;
    }

    /**
     * 获取玩家球衣Buff列表
     * @param int $playerId
     * @return array
     * @throws Exception
     */
    public function getUniformBuffIds($playerId = 0){
        //功能开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_UNIFORM)) {
            return array(
                'list'=>array(),
            );
        }
        if(empty($playerId)){
            $playerId = $this->uid;
        }
        $addBuffList = array();
        $seasonIds = Static_Data::getUniformSeasonList();
        if(!empty($seasonIds)){
            foreach ($seasonIds as $seasonId){
                $staticUniformIds = Static_Data::getSeasonUniformIds($seasonId);
                $playerUniformGroups = $this->redis->pGetPlayerUniformInfo($playerId, $staticUniformIds, array('star','star_reward_list'));
                foreach ($staticUniformIds as $idx => $staticUniformId) {
                    $playerUniformGroup = $playerUniformGroups[$idx];
                    $playerStarRewardList = json_decode($playerUniformGroup['star_reward_list'], true);
                    if(empty($playerStarRewardList)){
                        continue;
                    }
                    //已领奖列表
                    foreach ($playerStarRewardList as $star =>$rewardHasNum){
                        if(empty($playerUniformGroup['star']) || $playerUniformGroup['star'] < $star){
                            continue;
                        }
                        $starInfo = Static_Data::getUniformStarRewardInfo($staticUniformId, $star);
                        if(!empty($starInfo['buff_id'])){
                            if(!isset($addBuffList[$starInfo['buff_id']])){
                                $addBuffList[$starInfo['buff_id']] = 0;
                            }
                            $addBuffList[$starInfo['buff_id']] ++;
                        }
                    }
                }

                //羁绊已领奖列表
                $typeNumList = $typeStarList = Static_Data::getUniformYokeTypeNums($seasonId);
                $typeList  = array_keys($typeNumList);
                $playerYokes = $this->redis->pGetPlayerUniformYoke($playerId, $seasonId, $typeList, array('reward_list'));
                foreach ($typeList as $tidx =>$type){
                    $playerYoke = $playerYokes[$tidx];
                    $playerYokeRewardList = json_decode($playerYoke['reward_list'], true);
                    if(empty($playerYokeRewardList)){
                        continue;
                    }
                    foreach ($playerYokeRewardList as $yokeStar =>$ableNum){
                        $yokeInfo = Static_Data::getUniformYokeInfo($seasonId, $type, $star);
                        if(!empty($yokeInfo['buff_id'])){
                            if(!isset($addBuffList[$yokeInfo['buff_id']])){
                                $addBuffList[$yokeInfo['buff_id']] = 0;
                            }
                            $addBuffList[$yokeInfo['buff_id']] ++;
                        }
                    }
                }
            }
        }
        $result = array(
            'list'=>$addBuffList,
        );
        return $result;
    }

    /**
     * 球衣buff加成
     * 阵容不同位置BUFF列表
     * @param $lineupType
     * @param $playerId
     * @param array $posBuffList
     * @return array|bool
     * @throws Exception
     */
    public function getUniformPosBuffList($lineupType, $playerId, &$posBuffList = array()){
        //功能开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_UNIFORM)) {
            return false;
        }
        //不能直接同步赛季的阵容不享受此玩法buff加成
        if(empty(M("User_Lineup")->lineupTypeArr[$lineupType]['is_sync_season'])){
            return false;
        }
        $addList = $this->getUniformBuffIds($playerId);
        if(empty($addList['list'])){
            return false;
        }
        foreach ($addList['list'] as $buffId =>$buffNum){
            $staticBuff = Static_Data::getBuffInfo($buffId);
            //指定位置才能生效
            if($staticBuff['target_pos_list']) {
                $targetPosList = explode(',', $staticBuff['target_pos_list']);
                foreach ($targetPosList as $targetPos){
                    if(!isset($posBuffList[$targetPos])){
                        $posBuffList[$targetPos] = array();
                    }
                    $posBuffList[$targetPos][$buffId] = $buffNum;
                }
            }
        }
        return $posBuffList;
    }

    /**
     * 更新红点
     */
    public function queueUpdateFlag($seasonId = 0){
        $flagList = array();
        $isOpen = M('User_Function')->isOpen(Model_User_Function::SWITCH_UNIFORM);
        if(empty($seasonId)){
            $seasonIds = Static_Data::getUniformSeasonList();
        }else{
            $seasonIds = array($seasonId);
            $playerFlag = Redis('Flag')->getPlayerFlag($this->uid, array('uniform'));
            if(!empty($playerFlag['uniform'])){
                $uniformList = json_decode($playerFlag['uniform'], true);
                if(!empty($uniformList)){
                    $flagList = $uniformList;
                }
            }
        }
        if(!empty($seasonIds)){
            foreach ($seasonIds as $seasonId){
                $flagList[$seasonId] = array();
                //娃娃机有免费次数
                $flagList[$seasonId][1] = 0;
                //功能开关
                if ($isOpen) {
                    $currentStaticTheme = $this->getSeasonCurrentTheme($seasonId);
                    if (!empty($currentStaticTheme['day_free_num'])) {
                        $playerThemeInfo = $this->getPlayerThemeInfo($currentStaticTheme);
                        if($playerThemeInfo['free_day_num'] < $currentStaticTheme['day_free_num']){
                            $flagList[$seasonId][1] = 1;
                        }
                    }
                }
                //球衣可升星 || 可领奖
                $flagList[$seasonId][2] = 0;
                //功能开关
                if ($isOpen) {
                    $staticUniformIds = Static_Data::getSeasonUniformIds($seasonId);
                    foreach ($staticUniformIds as $staticUniformId){
                        $hasReward = $this->uniformDetail($staticUniformId, 1);
                        if($hasReward){
                            $flagList[$seasonId][2] = 1;
                            break;
                        }
                    }
                }
                //羁绊收集奖励
                $flagList[$seasonId][3] = 0;
                //功能开关
                if ($isOpen) {
                    $yokeReward = $this->yokeList($seasonId, 1);
                    if($yokeReward){
                        $flagList[$seasonId][3] = 1;
                    }
                }
            }
        }
        //免费礼包
        $flagList[0] = 0;
        //功能开关
        if ($isOpen) {
            $hasFree = M("User_CardStore")->giftList(0, 1,1);
            if($hasFree){
                $flagList[0] = 1;
            }
        }

        $result = $flagList;
        //更新红点
        M('User_Flag')->setPlayerFlag(['uniform' => $result]);
        Redis()->commitMulti();
        return array(
            'uniform' => $result,
        );
    }

}
