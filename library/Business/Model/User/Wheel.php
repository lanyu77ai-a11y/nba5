<?php
//转盘
class Model_User_Wheel extends Model_User_Base{
    private $redis;
    private $_limitMap;
    private $_limitAddMap = [];

    const PLAYER_HISTORY_NUM = 3;

    public function __construct(){
        parent::__construct();
        $this->redis = Redis('Wheel');
    }

    /**
     * 转盘信息
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function getInfo($activityId){
        $wheelRow = Static_Data::getWheelByActivityId($activityId);
        if(empty($wheelRow)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($wheelRow['state'])){
            E(Constant_Status::WHEEL_CLOSE);
        }
        if ($wheelRow["type"] != 0) {
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        $wheelId = $wheelRow['id'];
        //获取活动信息
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state']) || $nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time']) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_WHEEL && $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_TRAIN){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $response = [];
        $response["id"] = $wheelRow["id"];
        $response["title"] = $wheelRow["title"];
        $response["cost"] = $wheelRow["cost"];
        $response["ten_cost"] = $wheelRow["ten_cost"];
        $response["cost_type"] = $wheelRow["cost_type"];
        $response["cost_item_id"] = $wheelRow["cost_item_id"];
        $response["lucky"] = $wheelRow["lucky"];
        $playerWheel = $this->redis->getPlayerWheel($this->uid, $wheelId, ['num','points_reward','lucky']);//用户当前奖池
        $response['player_lucky'] = !empty($playerWheel['lucky'])?$playerWheel['lucky']:0;
        $response['receive_num'] = (int)$playerWheel['num'];//抽奖次数
        $resources = ['diamond'];
        if(isset(Constant_HashMap::$resourceDes[$wheelRow['cost_type']])) {
            $resources[] = Constant_HashMap::$resourceDes[$wheelRow['cost_type']];
        }
        //玩家资源
        $playerResource = Redis('Resource')->getById($this->uid, $resources);
        $response["resource"]['diamond']= (int)$playerResource["diamond"];
        if(isset(Constant_HashMap::$resourceDes[$wheelRow['cost_type']])) {
            $response['resource'][Constant_HashMap::$resourceDes[$wheelRow['cost_type']]] = (int)$playerResource[Constant_HashMap::$resourceDes[$wheelRow['cost_type']]];
        }

        //获取领取进度奖励集合
        $pointsList = array();
        $hasReward = !empty($playerWheel['points_reward'])?json_decode($playerWheel['points_reward'],true):array();
        $pointsReward = !empty($wheelRow['points_reward'])?json_decode($wheelRow['points_reward'], true):array();//进度奖励
        $pointsFlag = 0;
        if(!empty($pointsReward)){
            ksort($pointsReward);
            foreach ($pointsReward as $points=>$rewardDetailId) {
                //未领奖
                if(!$pointsFlag && !empty($playerWheel['num']) && $playerWheel['num'] >= $points && empty($hasReward[$points])){
                    $pointsFlag = $points;
                }
                $rewardInfo = Static_Data::getRewardDetailInfo($rewardDetailId);
                $pointsList[] = array(
                    "points" => $points,
                    "reward_detail" => tt_get_view_rewards($rewardInfo['awards']),
                    "is_receive" => !empty($hasReward[$points])? 1 : 0 // 是否已领取奖励
                );
            }
        }
        $response["points_reward"] = $pointsList;
        $response['activity_id'] = $activityId;

        // 获得抽奖详情
        $wheelDetail = Static_Data::getWheelDetailList($wheelId);
        $totalWeight = array_sum(array_column($wheelDetail, 'weight'));
        $response["wheel_detail"] = array();
        foreach($wheelDetail as $v) {
            $currRate = bcmul(bcdiv($v['weight'], $totalWeight, 4), 100, 2);
            $tmp = array(
                "id" => $v["id"],
                "image" => $v["image"],
                "type" => $v["type"],
                "reward_detail_id" => $v["reward_detail_id"],
                "reward_detail" => tt_get_view_rewards(Static_Data::getRewardDetailInfo($v["reward_detail_id"])['awards']),
                "is_none" => $v["is_none"],
                "title" => $v["title"],
                "description" => $v["description"],
                'rate' => $currRate
            );
            $response["wheel_detail"][] = $tmp;
        }
        //广播
        $response['rank'] = $this->rankList($wheelId);
        //抽奖记录
        $response['luck_draw_log'] = $this->luckDrawLog($wheelId);
        //开始-结束时间
        $response['start_time'] = $activityInfo['start_time'];
        $response['end_time'] = $activityInfo['end_time'];
        $response['content'] = $activityInfo['content'];

        $argList = !empty($activityInfo['arg'])?json_decode($activityInfo['arg'], true):array();

        M('User_Activity')->getGiftTimeLimitArg($activityInfo, $response);
        //转盘次数奖励红点
        $response['points_flag'] = $pointsFlag;
        if(!empty($argList['gift_activity_id'])){
            $activityGroup = 0;
            $response['detail_flag'] = M("User_Activity")->getActivityFlag($activityId, $activityGroup, 0);
            $response['progress_flag'] = $this->wheelProgress($activityId, 1);
        }

        //消耗道具
        $response['cost_item'] = array();
        $response['has_item_num'] = 0;
        if($wheelRow["cost_type"] == Constant_Param::AWARD_TYPE_ITEM){
            $staticItem = Static_Data::getItemInfo($wheelRow['cost_item_id']);
            $response['has_item_num'] = M('User_PlayerBag')->getItemNum($wheelRow['cost_item_id']);
            $response['cost_item'] =  tt_get_item_info($staticItem);
        }

        //广告
        $response['ad_info'] = M('User_Ad')->getAdRow($wheelRow['ad_id']);
        //限时礼包
        M('User_Activity')->getGiftTimeLimitArg($activityInfo, $response);
        return $response;
    }

    /**
     * 当前用户抽奖记录
     * @param $wheelId
     * @return array
     * @throws Exception
     */
    private function luckDrawLog($wheelId){
        $list = array();
        $playerWheelLog = $this->redis->getThisPlayerWheelLog($this->uid, $wheelId);
        if(!empty($playerWheelLog)){
            $playerName = Redis('Player')->getPlayerById($this->uid, ['player_name'])['player_name'];
            foreach ($playerWheelLog as $saveMember){
                list($logId, $wheelDetailId) = explode(':', $saveMember);
                $wheelDetailInfo = Static_Data::getWheelDetailById($wheelDetailId);
                $list[] = array(
                    'title'=>$wheelDetailInfo['title'],
                    'player_name'=>$playerName,
                );
            }
        }

        //只保留最近的N条记录
        if(count($playerWheelLog) > self::PLAYER_HISTORY_NUM){
            $this->redis->remThisPlayerWheelLog($this->uid, $wheelId, count($playerWheelLog) - self::PLAYER_HISTORY_NUM - 1);
        }
        $result = array(
            'list'=>$list,
        );
        return $result;
    }

    /**
     * 榜单广播列表
     * @param $wheelId
     * @return array
     */
    private function rankList($wheelId){
        $list = $this->redis->getShowPlayerWheel($wheelId);
        $playerIds = [];
        $tmp = [];
        foreach ($list as $json) {
            $wheel = json_decode($json, true);
            if (!empty($wheel["player_id"])) {
                $playerIds[] = $wheel['player_id'];
                $tmp[] = ['title'=>$wheel["title"]];
            }
        }
        if(!empty($playerIds)){
            $playerList = Redis('Player')->getPlayers($playerIds, ['player_name']);
            foreach ($tmp as $k => $v){
                $tmp[$k]['player_name'] = $playerList[$k]['player_name'];
            }
        }
        return $tmp;
    }

    /**
     * 构建周期限量已抽数量map
     * @param $wheelId
     * @return array
     * @throws Exception
     */
    private function _buildLimitMap($wheelId) {
        $result = array();
        $list = Static_Data::getWheelDetailList($wheelId);
        foreach($list as $v) {
            if ($v["circle_limit"] > 0) {
                // 周期限量加全局并发锁  如果已经加锁则不能抽，默认最大数量
                $isLock = $this->addLock(tt_create_rkey(array('WHEEL_ROLL_LOCK', $v["id"])));
                if (!$isLock) {
                    $result[$v["id"]] = $v["circle_limit"];
                }
                else {
                    $result[$v["id"]] = $this->redis->getWheelDetailCircleLimitNum($v["id"]);
                }
            }
        }
        return $result;
    }

    /**
     * 转盘抽奖
     * @param $wheelId
     * @param $count
     * @return array
     * @throws Exception
     */
    public function luckDraw($wheelId, $count){
        $this->addLock();
        $nowTime = tt_time();
        //转盘
        $wheelRow = Static_Data::getWheelById($wheelId);
        if(empty($wheelRow)){
            E(Constant_Status::PARAM_ERROR);
        }
        //活动
        $activityRow = Static_Data::getServerActivityInfo($this->serverId, $wheelRow['activity_id']);
        if(empty($activityRow) || empty($activityRow['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($activityRow['show_time'] > $nowTime){
            E(Constant_Status::ACTIVITY_NOT_BEGIN);
        }
        if($activityRow['reward_end_time'] < $nowTime){
            E(Constant_Status::ACTIVITY_HAS_END);
        }
        $playerWheel = $this->redis->getPlayerWheel($this->uid, $wheelId, ['lucky','num']);
        $playerNum = (int)$playerWheel['num'];


        if(!empty($wheelRow['max_num'])){
            if($playerNum + $count > $wheelRow['max_num']){
                E(Constant_Status::WHEEL_OUT_OF_LIMIT);
            }
        }

        $cost = $wheelRow['cost'];
        if ($count > 1) {
            $cost = $wheelRow["ten_cost"];
        }
        // 创建转盘周期限量计数
        $this->_limitMap = $this->_buildLimitMap($wheelId); // 限量物品数组
        $exchange = [];
        $expireTime = $activityRow['reward_end_time'] - $nowTime + 86400 * 7;
        $expireAtTime = $activityRow['reward_end_time'] + 86400 * 7;

        //支持消耗道具
        if($wheelRow['cost_type'] == Constant_Param::AWARD_TYPE_ITEM){
            tt_cost_to_exchange(array(array($wheelRow['cost_type'], $wheelRow['cost_item_id'], $cost)), $exchange);
        }else{
            $costTypeField = Constant_HashMap::$resourceDes[$wheelRow['cost_type']];
            $playerResource = Redis('Resource')->getById($this->uid, array($costTypeField,'diamond'));
            $wheelTicket = (int)$playerResource[$costTypeField];
            $diamondRatio = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DIAMOND_RATIO, true);
            if($wheelTicket < $cost && !empty($diamondRatio[$wheelRow['cost_type']])){
                //转盘券不足，使用钻石抵扣
                M("User_Resource")->diamondDeduction($wheelRow['cost_type'] , $cost, $exchange);
            }else{
                tt_cost_to_exchange(array(array($wheelRow['cost_type'], 0, $cost)), $exchange);
            }
        }


        $i = $count;
        $playerLuck = (int)$playerWheel['lucky'];
        $rewardList = array();
        while ($i > 0){
            $wheelReward = $this->guessOnce($wheelRow, $count, $playerLuck, $exchange, $expireAtTime);
            $rewardList[] = $wheelReward;
            --$i;
        }
        $exchangeResult = M('User_Player')->exchange($exchange);
        //加抽奖次数
        $wheelData = array(
            "player_id" => $this->uid,
            "wheel_id" => $wheelId,
            "lucky" => $playerLuck,
            "num" => (int)$playerWheel['num']+$count,
            "create_time" => $nowTime,
        );

        foreach ($this->_limitAddMap as $detailId => $addNum) {
            // 限购商品加入计数
            $this->redis->incrWheelDetailCircleLimitNum($wheelId, $detailId, $addNum, $expireTime);
        }

        $this->redis->setPlayerWheel($this->uid, $wheelId, $wheelData, $this->playerExpireTime);
        //玩家转盘记录
        M('Common_Tracer')->trace(Model_Common_Tracer::WHEEL_LUCKDRAW_TYPE, $this->uid, $count, $wheelId, [$wheelRow['activity_id'], $cost, $wheelRow['cost_type'], $wheelRow['cost_item_id']]);
        //活动红点重置
        M('User_Activity')->triggerFlag($activityRow['type'], $activityRow['id'], $activityRow['pid'], $activityRow['group']);
        $result = array(
            'list'=>$rewardList,
            'exchange'=>$exchangeResult,
        );
        return $result;
    }

    /**
     * 获得转盘抽奖条目
     * @param $wheel
     * @param $luck
     * @return array
     * @throws Exception
     */
    private function _buildRollWheelDetailList($wheel, $luck) {
        $result = array("map" => array(), "weight" => array(), "hasInfinite" => false);
        $list = Static_Data::getWheelDetailList($wheel["id"]);
        foreach($list as $v) {
            $flag = false;
            if ($luck >= $wheel["lucky"]) {
                if ($v["type"] == 2) { // 满手气仅中type为2的东西
                    $flag = true;
                }
            }
            else {
                $flag = true;
            }
            // 过滤有数量限制且抽完的条目
            if ($flag && $v["circle_limit"] > 0) {
                $num = $this->_limitMap[$v["id"]];
                if ($num >= $v["circle_limit"]) {
                    $flag = false;
                }
            }

            if ($flag && $v["weight"] > 0) {
                // 构建标志_稀有是否有无限领物品
                if ($v["circle_limit"] <= 0) {
                    $result["hasInfinite"] = true;
                }
                // 构建roll权重
                $result["weight"][$v["id"]] = $v["type"] == 2 ? ($v["weight"] + ($luck * $v["add_weight"])) : $v["weight"] ;
                // 构建抽奖条目
                $result["map"][$v["id"]] = array(
                    "id" => $v["id"],
                    "wheel_id" => $v["wheel_id"],
                    "is_none" => $v["is_none"],
                    "title" => $v["title"],
                    "reward_detail_id" => $v["reward_detail_id"],
                    "type" => $v["type"],
                    "is_reward_show" => $v["is_reward_show"],
                    "circle_limit" => $v["circle_limit"],
                    "image" => $v["image"],
                    "description" => $v["description"],
                );
            }
        }
        return $result;
    }

    /**
     * 抽一次
     * @param $wheel 转盘信息
     * @param $count 抽卡次数
     * @param $pond 总奖池
     * @param $playerLucky
     * @param $exchange 放入奖励信息
     * @return array
     * @throws Exception
     */
    private function guessOnce($wheel, $count, &$playerLucky, &$exchange, $activityExpireAtTime) {
        $wheelId = $wheel["id"];
        // 获得转盘抽奖条目
        $wheelDetailInfo = $this->_buildRollWheelDetailList($wheel, $playerLucky);
        if (empty($wheelDetailInfo["weight"])) {
            E(Constant_Status::WHEEL_NOT_EXIST) ;
        }
        // 抽奖
        $detailId = tt_random_by_weight($wheelDetailInfo["weight"], 1);
        if($detailId <= 0){
            E(Constant_Status::WHEEL_FAIL) ;
        }
        // 获得抽奖信息
        $wheelDetailInfo = $wheelDetailInfo["map"][$detailId];
        $wheelDetailInfo["wheel_title"] = $wheel["title"];
        // 周期限购则增加抽奖计数
        if ($wheelDetailInfo["circle_limit"] > 0) {
            ++$this->_limitMap[$detailId];
            if(!isset($this->_limitAddMap[$detailId])) {
                $this->_limitAddMap[$detailId] = 0;
            }
            ++$this->_limitAddMap[$detailId];
        }
        // 处理奖励信息
        $rewardDetail = Static_Data::getRewardDetailInfo($wheelDetailInfo["reward_detail_id"]);
        if ($wheelDetailInfo["is_none"] != 1) { // 无奖励
            tt_reward_to_exchange($rewardDetail['awards'], $exchange);
        }
        // 处理运气值
        if ($wheelDetailInfo["type"] == 1) { // 当产出奖励的type=1时，手气值点数+1 否则清空
            ++$playerLucky;
        }else {
            $playerLucky = 0;
        }
        // 添加转盘奖励记录
        $this->createPlayerWheel($wheelId, $wheelDetailInfo, $count, $activityExpireAtTime);
        // 构建返回信息
        $result = array(
            "id" => $wheelDetailInfo["id"], // 获得奖励id
            "title" => $wheelDetailInfo["title"], // 标题
            "description" => $wheelDetailInfo['description'],
            "is_reward_show" => $wheelDetailInfo["is_reward_show"], // 0否1是
            "reward_detail_id" => $wheelDetailInfo["reward_detail_id"], // 获得奖励id
            "player_lucky" => $playerLucky,
            "is_none" => $wheelDetailInfo["is_none"], // 是否无奖励 1没有奖励(即谢谢你) 0有奖励
            "image" => $wheelDetailInfo["image"], // 转盘配置奖励条目图片
            "reward_info" => tt_get_view_rewards($rewardDetail['awards']),
            'type'=>$wheelDetailInfo['type'],
        );
        return $result;
    }

    /**
     * 创建一条新的玩家抽奖记录
     * @param $wheelId
     * @param $data
     * @param $count
     * @param $costPond
     */
    private function createPlayerWheel($wheelId, $data, $count, $activityExpireAtTime){
        // 构建当前时间戳
        $nowTime = tt_time();
        $wheelLogData = array(
            "player_id" => $this->uid,
            "wheel_id" => $data['wheel_id'],
            "wheel_detail_id" => $data["id"],
            "create_time" => $nowTime,
        );
        $newLogId = $this->redis->setPlayerWheelLog($wheelLogData);
        //设置播报
        if (!empty($data["is_reward_show"])) {
            $show = [
                'player_id' => $this->uid,
                'title' =>  $data['title'],
            ];
            $this->redis->showPlayerWheel($wheelId, $show, $activityExpireAtTime);
        }
        //保存当前用户抽奖记录列表
        $saveMember = tt_create_rkey(array($newLogId, $data["id"]));
        $this->redis->addThisPlayerWheelLog($this->uid, $wheelId, $saveMember, $nowTime, $this->playerExpireTime);
    }


    /**
     * 领取转盘次数奖励
     * @param $wheelId
     * @param $id
     * @return mixed
     * @throws Exception
     */
    public function receivePointsReward($wheelId, $points) {
        $this->addLock();
        $wheelInfo = Static_Data::getWheelById($wheelId);
        if(empty($wheelInfo['activity_id'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $wheelInfo['activity_id']);
        if(empty($activityInfo['state']) || $nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time']) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }

        if($activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_WHEEL && $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_TRAIN){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }

        $list = json_decode($wheelInfo['points_reward'], true);//进度奖励
        if(empty($list)){
            E(Constant_Status::CONFIG_ERROR);
        }
        ksort($list);
        if (empty($list[$points])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $rewardDetailId = $list[$points];
        $playerWheel = $this->redis->getPlayerWheel($this->uid, $wheelId, ['num','points_reward']);//玩家领取次数
        $receiveNum = (int)$playerWheel['num'];
        if($receiveNum < $points){
            E(Constant_Status::WHEEL_RECEIVE_NUM_NO);
        }
        //领取奖励列表
        $playerWheelPointsReward = !empty($playerWheel['points_reward'])?json_decode($playerWheel['points_reward'], true):array();
        if (isset($playerWheelPointsReward[$points])) {
            E(Constant_Status::REWARD_HAS_DRAW);
        }

        $exchange = array();
        $rewardInfo = Static_Data::getRewardDetailInfo($rewardDetailId);
        tt_reward_to_exchange($rewardInfo["awards"], $exchange);

        $exchangeResult = M("User_Player")->exchange($exchange);

        //领取进度奖励记录
        $playerWheelPointsReward[$points] = $nowTime;
        $this->redis->setPlayerWheel($this->uid, $wheelId, ['points_reward'=>json_encode($playerWheelPointsReward)], $this->playerExpireTime);

       // Redis('PlayerWheel')->setPlayerWheelPointsReward($this->uid, $id, $saveData, $this->playerExpireTime);
        //领取进度奖励ID集合
       // Redis('PlayerWheel')->setPlayerWheelPointsRewardIds($this->uid, $wheelId, $id, $this->playerExpireTime);

        //活动红点重置
        M('User_Activity')->triggerFlag($activityInfo['type'], $activityInfo['id'], $activityInfo['pid'], $activityInfo['group']);
        $result = array(
            'exchange'=>$exchangeResult,
            'list'=>$playerWheelPointsReward,
            'points'=>$points,
        );
        return $result;
    }

    /**
     * 购买转盘券
     * @param $wheelId
     * @param $num
     * @return array
     * @throws Exception
     */
    public function buyTicket($wheelId, $num){
        return false;
        if(!tt_is_int($num) || $num <= 0){
            E(Constant_Status::PARAM_ERROR);
        }
        $wheelRow = Static_Data::getWheelById($wheelId);
        if(empty($wheelRow['activity_id'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        $activityInfo = Static_Data::getActivityInfo($wheelRow['activity_id']);
        if(empty($activityInfo['state']) || $nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_WHEEL) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $diamonRatio = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DIAMOND_RATIO, true);
        if(empty($diamonRatio[$wheelRow['cost_type']])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $costDiamond = $num * $diamonRatio[$wheelRow['cost_type']];//花费钻石数
        $exchange = [];
        //加资源
        tt_reward_to_exchange([[$wheelRow['cost_type'], 0, $num]], $exchange);
        //扣钻石
        tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $costDiamond]], $exchange);
        //$activityRow = Static_Data::getActivityInfo($wheelRow['activity_id']);
       // $subType = Model_User_PlayerFlag::ACTIVITY_TYPE2_SUBTYPE[$activityRow['type']];
       // Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_FLAG, $this->uid, 'resetFlag',
       //     ['player_id' => $this->uid, 'type' => Model_User_PlayerFlag::TYPE_REWARD, 'subtype' => $subType, 'time' => $nowTime]);
        $exchangeResult = M('User_Player')->exchange($exchange);
        $result = array(
            'exchange'=>$exchangeResult,
            'num'=>$num,
        );
        return $result;
    }

    /**
     * 挑战任务列表
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function wheelProgress($activityId, $flag = 0){
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            if($flag){
                return 0;
            }
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_TRAIN){
            if($flag){
                return 0;
            }
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $wheelRow = Static_Data::getWheelByActivityId($activityId);
        if(empty($wheelRow)){
            if($flag){
                return 0;
            }
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $wheelId = $wheelRow['id'];
        $playerWheel = $this->redis->getPlayerWheel($this->uid, $wheelId, ['num','progress_list']);//玩家领取次数
        //玩家次数
        $playerNum = !empty($playerWheel['num'])?$playerWheel['num']:0;
        $detailList = Static_Data::activityAchievementProgressList($activityId);
        $progressList = array();
        $unFinishProgress = 0;
        if(!empty($detailList)){
            foreach ($detailList as $progress=>$ids){
                foreach ($ids as $id){
                    $detailInfo = Static_Data::activityAchievementProgressById($id);
                    if(empty($detailInfo['state'])){
                        continue;
                    }
                    $detailInfo['reward_time'] = !empty($playerWheel['progress_list'][$id])?$playerWheel['progress_list'][$id]:0;
                    if($playerNum >= $detailInfo['need_num'] && empty($detailInfo['reward_time']) && $flag){
                        return 1;
                    }
                    if(!isset($progressList[$progress])){
                        $progressList[$progress] = array();
                    }
                    $rewardDetail = Static_Data::getRewardDetailInfo($detailInfo['reward_detail_id']);
                    $detailInfo['reward_list'] = tt_get_view_rewards($rewardDetail['awards']);
                    unset($detailInfo['reward_detail_id'],$detailInfo['sort'],$detailInfo['state']);
                    $progressList[$progress][] = $detailInfo;
                    if(empty($detailInfo['reward_time']) && !$unFinishProgress){
                        $unFinishProgress = $progress;
                    }
                }
            }
        }
        if($flag){
            return 0;
        }
        ksort($progressList);
        $playerProgress = !empty($unFinishProgress)?$unFinishProgress-1:count($progressList)-1;
        $result = array(
            'list'=>array_values($progressList),
            'player_num'=>$playerNum,
            'player_progress'=>$playerProgress
        );
        return $result;
    }

    /**
     * 进度领奖
     * @param $id
     * @return array
     * @throws Exception
     */
    public function wheelRewardProgress($id){
        $this->addLock();
        $detailInfo = Static_Data::activityAchievementProgressById($id);
        if(empty($detailInfo['state']) || empty($detailInfo['activity_id'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        $activityId = $detailInfo['activity_id'];
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_TRAIN){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $wheelRow = Static_Data::getWheelByActivityId($activityId);
        if(empty($wheelRow)){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $wheelId = $wheelRow['id'];
        $playerWheel = $this->redis->getPlayerWheel($this->uid, $wheelId, ['num','progress_list']);//玩家领取次数
        //玩家次数
        $playerNum = !empty($playerWheel['num'])?$playerWheel['num']:0;
        //次数不足
        if(empty($playerNum) || $playerNum < $detailInfo['need_num']){
            E(Constant_Status::ACTIVITY_NOT_ENOUGH);
        }
        //已领奖
        if(!empty($playerWheel['progress_list'][$id])){
            E(Constant_Status::ACTIVITY_REWARD_RECEIVED);
        }
        //获取奖励奖品
        $rewardDetailRow = Static_Data::getRewardDetailInfo($detailInfo['reward_detail_id']);
        if(empty($rewardDetailRow['awards'])) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $exchange = array();
        tt_reward_to_exchange($rewardDetailRow['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        $playerWheel['progress_list'][$id] = $playerNum;
        $this->redis->setPlayerWheel($this->uid, $wheelId, ['progress_list'=>json_encode($playerWheel['progress_list'])], $this->playerExpireTime);
        //活动红点重置
        M('User_Activity')->triggerFlag($activityInfo['type'], $activityInfo['id'], $activityInfo['pid'], $activityInfo['group']);
        $result = array(
            'player_num'=>$playerNum,
            'exchange' => $exchangeResult,
        );
        return $result;
    }

    /**
     * 获取开服活动周期计划
     * @return array
     * @throws Exception
     */
    public function getOpenWheelActivity($activityId, $activityType = Constant_Param::ACTIVITY_TYPE_TRAIN){
        $activIng = 0;
        $list = array();
        $nowTime = tt_time();
        $serverActivity = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($serverActivity['state']) || $nowTime < $serverActivity['start_time'] && $nowTime > $serverActivity['end_time'] || empty($serverActivity['arg'])){
            return $list;
        }
        $argList = json_decode($serverActivity['arg'], true);
        if(empty($argList['gift_activity_id']) || empty($argList['gift_type'])){
            return $list;
        }
        $giftActivity = Static_Data::getServerActivityInfo($this->serverId, $argList['gift_activity_id']);
        $giftArgList = json_decode($giftActivity['arg'], true);
        if(empty($giftArgList['type_list'][$argList['gift_type']])){
            return $list;
        }
        foreach ($giftArgList['type_list'][$argList['gift_type']] as $checkWheelActivityId){
            $selectWheelRow = Static_Data::getWheelByActivityId($checkWheelActivityId);
            if(empty($selectWheelRow['id']) || empty($selectWheelRow['cost_type'])){
                continue;
            }
            $selectActivity = Static_Data::getServerActivityInfo($this->serverId, $checkWheelActivityId);
            //未开始
            $showState = 0;
            if($nowTime >= $selectActivity['start_time'] && $nowTime < $selectActivity['end_time']){
                //进行中
                $showState = 1;
                $activIng ++;
            }else if($nowTime > $selectActivity['end_time']){
                //已结束
                $showState = 2;
            }
            $showActivity = array();
            foreach (array('id','start_time','end_time','title','type') as $field){
                $showActivity[$field] = $selectActivity[$field];
            }
            $staticActivity = Static_Data::getActivityInfo($checkWheelActivityId);
            $showActivity['start_day'] = $staticActivity['start_time'];
            $showActivity['end_day'] = $staticActivity['end_time'];
            $showActivity['show_state'] = $showState;
            $showActivity['cost_type'] = $selectWheelRow['cost_type'];
            $showActivity['cost_item_id'] = $selectWheelRow['cost_item_id'];
            $showActivity['cost_num'] = $selectWheelRow['cost'];
            //消耗道具
            $showActivity['cost_item'] = array();
            $showActivity['has_item_num'] = 0;
            if($selectWheelRow["cost_type"] == Constant_Param::AWARD_TYPE_ITEM){
                $staticItem = Static_Data::getItemInfo($selectWheelRow['cost_item_id']);
                $showActivity['has_item_num'] = M('User_PlayerBag')->getItemNum($selectWheelRow['cost_item_id']);
                $showActivity['cost_item'] =  tt_get_item_info($staticItem);
            }
            $list[$selectActivity['start_time']] = $showActivity;
        }
        if($list){
            ksort($list);
            $list = array_values($list);
        }
        //没有正在进行中的活动
        if(empty($activIng)){
            $list = array();
        }
        $result = array(
            'list'=>$list,
        );
        return $result;
    }

    public function getPointsRewardListFlag($activityId){
        $wheelRow = Static_Data::getWheelByActivityId($activityId);
        if(empty($wheelRow['state'])){
            return 0;
        }
        $nowTime = tt_time();
        $wheelId = $wheelRow['id'];
        //获取活动信息
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state']) || $nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time']) {
            return 0;
        }
        if($activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_WHEEL && $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_TRAIN ){
            return 0;
        }
        $playerWheel = $this->redis->getPlayerWheel($this->uid, $wheelId, ['num','points_reward','lucky']);//用户当前奖池
        $hasReward = !empty($playerWheel['points_reward'])?json_decode($playerWheel['points_reward'],true):array();
        $pointsReward = !empty($wheelRow['points_reward'])?json_decode($wheelRow['points_reward'], true):array();//进度奖励
        if(!empty($pointsReward)){
            ksort($pointsReward);
            foreach ($pointsReward as $points=>$rewardDetailId) {
                //未领奖
                if(!empty($playerWheel['num']) && $playerWheel['num'] >= $points && empty($hasReward[$points])){
                    return 1;
                }
            }
        }
        //红点
        $adRow = Static_Data::getAdRow($wheelRow['ad_id']);
        if(!empty($adRow['state'])){
            return M('User_Ad')->unWatchNum($adRow['type'], $adRow['sub_type']);
        }
        return 0;
    }

    /**
     * 获取转盘 || 闯关 活动合辑列表
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function getWheelCollectionList($activityId){
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || ($activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_WHEEL_COLLECTION && $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_STAGE_COLLECTION)){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        M("User_Activity")->checkValidServerActivity($activityInfo);
        $subList = Static_Data::getActivitySubList($activityId);
        $list = array();
        if($subList){
            foreach ($subList as $subRow){
                $subActivity =  Static_Data::getServerActivityInfo($this->serverId, $subRow['id']);
                if(empty($subActivity['state']) || empty($subActivity['pid']) || $subActivity['pid'] != $activityId){
                    continue;
                }
                if($nowTime < $subActivity['start_time'] || $nowTime > $subActivity['reward_end_time']){
                    continue;
                }

                //转盘合辑
                if($activityInfo['type'] == Constant_Param::ACTIVITY_TYPE_WHEEL_COLLECTION){
                    if($subActivity['type'] != Constant_Param::ACTIVITY_TYPE_WHEEL){
                        continue;
                    }
                }else if($activityInfo['type'] == Constant_Param::ACTIVITY_TYPE_STAGE_COLLECTION){
                    //闯关合辑
                    if($subActivity['type'] != Constant_Param::ACTIVITY_STAGE){
                        continue;
                    }
                }else{
                    continue;
                }
                $showSubActivity = array();
                foreach (array('id','start_time','end_time','reward_end_time','title','type', 'image_bg', 'image', 'link_url', 'arg') as $field){
                    $showSubActivity[$field] = $subActivity[$field];
                }
                $flagInfo = Redis('Flag')->getPlayerActivity($this->uid, $subRow['id'], array('view_time', 'num'));
                $showSubActivity['num'] = !empty($flagInfo['num'])?intval($flagInfo['num']):0;
                $showSubActivity['is_new'] = 0;
                if (empty($flagInfo['view_time'])) {
                    $showSubActivity['is_new'] = 1;
                    //更新玩家活动红点
                    M('User_Flag')->updatePlayerFlagActivity($this->uid, $subRow['id'], ['view_time' => $nowTime], $this->playerExpireTime);
                }
                $list[] = $showSubActivity;
            }
        }
        $result = array(
            'list'=>$list,
        );
        return $result;

    }

    /*
    * 领取观影奖励
    */
    public function receiveAdReward($wheelId, $adId, $multiple, &$exchange){
        if(empty($multiple)){
            $multiple = 1;
        }
        $wheelRow = Static_Data::getWheelById($wheelId);
        if(empty($wheelRow) || $wheelRow['ad_id'] != $adId){
            E(Constant_Status::CONFIG_ERROR);
        }

        $activityRow = Static_Data::getActivityInfo($wheelRow['activity_id']);
        M('User_Activity')->checkValidActivity($wheelRow['activity_id'], $activityRow['type']);

        tt_reward_to_exchange([[$wheelRow['cost_type'], $wheelRow['cost_item_id'], $multiple]], $exchange);
    }
}
