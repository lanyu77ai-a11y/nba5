<?php

/**
 * @Notes:娃娃机
 * @Interface Model_User_ActivityDoll
 * @author: Lvzhaoxing
 * @Time: 2024/6/20   17:04
 */
class Model_User_ActivityDoll extends Model_User_Base {
    private $redis;
    public function __construct() {
        parent::__construct();
        $this->redis = Redis('ActivityDoll');
    }

    /**
     * [index 主页]
     * @param $pActivityId
     * @Author: Lvzhaoxing
     * @Time: 2024/6/24   15:40
     */
    public function index($pActivityId){
        //获取父级活动
        $activityPidRow = Static_DbData::getActivityInfo($pActivityId);
        $arg = json_decode($activityPidRow['arg'], true);
        return $arg;
    }

    /**
     * [dollIndex 娃娃机主页]
     * @param $activityId
     * @Author: Lvzhaoxing
     * @Time: 2024/6/20   17:06
     */
    public function dollIndex($activityId){
        $now = tt_time();
        $batch = date('Ymd', $now);
        $flag = 0;
        //活动
        $activityRow = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_DOLL);
        $arg = json_decode($activityRow['arg'], true);
        //进度
        $detailList = M('User_Activity')->detail($activityId, 100)['list'];
        //奖励列表
        $dollRewardList = Static_Data::getActivityDollRewardList($activityId);
        foreach ($dollRewardList as &$dollRewardRow){
            $rewardRow = Static_Data::getRewardDetailInfo($dollRewardRow['reward_detail_id']);
            $dollRewardRow['reward_row'] = tt_get_view_rewards($rewardRow['awards']);
        }
        if(!empty($detailList[0])){
            if(empty($detailList[0]['daily'])){//不重（重置时只支持每日重置）
                $batch = 0;
            }
        }
        //获取当前抓的次数
        $playerDollInfo = $this->redis->getPlayerDollInfo($this->uid, $activityId, $batch, ['num', 'free_num']);
        $freeNum = $arg['day_free_num'];//免费次数
        if(!empty($playerDollInfo['free_num'])){
            $freeNum -= (int)$playerDollInfo['free_num'];
        }
        if($freeNum <= 0){
            $freeNum = 0;
            foreach ($detailList as $playerDetailInfo){
                if($playerDetailInfo['player_info']['reward_state'] == 1){//可领取有红点
                    $flag ++;
                }
            }
        }else{
            $flag = $freeNum;
        }
        //拥有的道具数量
        $playerItemNum = 0;
        if($arg['cost_type'] == Constant_Param::AWARD_TYPE_ITEM){
            $playerItemNum = M('User_PlayerBag')->getItemNum($arg['cost_item_id']);
        }
        if($flag <= 0){
            if($playerItemNum >= $arg['cost_num']){
                $flag = 1;
            }
        }
        $itemInfo =  tt_get_item_info(Static_Data::getItemInfo($arg['cost_item_id']));
        $arg['cost_item_info'] = $itemInfo;
        return ['activity' => $activityRow, 'detailList' => $detailList, 'reward_list'=>$dollRewardList, 'draw_num'=>(int)$playerDollInfo['num'], 'free_num'=>$freeNum, 'player_item_num'=>$playerItemNum,'cost'=>$arg, 'flag'=>$flag];
    }

    /**
     * [draw 抓娃娃机]
     * @param $activityId
     * @param int $drawNum
     * @Author: Lvzhaoxing
     * @Time: 2024/6/20   17:49
     */
    public function draw($activityId, $drawNum=1){
        $this->addLock();
        $now = tt_time();
        $batch = date('Ymd', $now);
        //活动
        $activityRow = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_DOLL);
        $arg = json_decode($activityRow['arg'], true);
        if(empty($arg)){
            E(Constant_Status::PARAM_ERROR);
        }
        //{"cost_type":100,“cost_item_id”:101,"cost_num":1,"cost_ten_num":10,"ratio":10,"bingo":100,"de_bingo":10}
        //获取奖励权重
        $dollRewardList = Static_Data::getActivityDollRewardList($activityId);
        if(empty($dollRewardList)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }
        $rewardWeightList = [];//普通权重
        $rareRewardWeightList = [];//稀有权重
        foreach ($dollRewardList as $dollRewardRow){
            if(empty($dollRewardRow['is_rare'])){
                $rewardWeightList[$dollRewardRow['id']] = $dollRewardRow['weight'];
            }else{
                $rareRewardWeightList[$dollRewardRow['id']] = $dollRewardRow['rare_weight'];
            }
        }
        $detailList = M('User_Activity')->detail($activityId, 1)['list'];
        if(!empty($detailList[0])){
            if(empty($detailList[0]['daily'])){//不重（重置时只支持每日重置）
                $batch = 0;
            }
        }
        //获取抓取手气值
        $playerDollInfo = $this->redis->getPlayerDollInfo($this->uid, $activityId, $batch, ['num', 'bingo','free_num']);
        $playerBingo = (int)$playerDollInfo['bingo'];
        $drawIds = [];//抓取的娃娃机奖励集合
        $isResetBingo = false;//是否重置手气值
        $exchange = [];
        for($i=1; $i<=$drawNum; $i++){
            $dollRewardId = 0;
            //手气值
            $playerBingo += 1;
            if($playerBingo > $arg['bingo']){//触发保底，需要从稀有中抽取
                $dollRewardId = tt_random_by_weight($rareRewardWeightList, 1);
            }else if($playerBingo < $arg['de_bingo']) {//触发必不中稀有
                $dollRewardId = tt_random_by_weight($rewardWeightList, 1);
            }
            if($dollRewardId <= 0){//没有稀有或普通奖励时，拿其他奖励
                $dollRewardId = tt_random_by_weight($rewardWeightList+$rareRewardWeightList, 1);
            }

            if(isset($rareRewardWeightList[$dollRewardId])){//抽中稀有
                $playerBingo = 0;//重置手气值
                $isResetBingo = true;
            }
            $drawIds[] = $dollRewardId;
            //发放奖励
            $dollRewardRow = Static_Data::getActivityDollRewardInfo($dollRewardId);
            $rewardRow = Static_Data::getRewardDetailInfo($dollRewardRow['reward_detail_id']);
            tt_reward_to_exchange($rewardRow['awards'], $exchange);
        }
        if($isResetBingo){//重置手气值
            $this->redis->setPlayerDollInfo($this->uid, $activityId, $batch, ['bingo'=>$playerBingo], $this->playerExpireTime);
        }else{//累计手气值
            $this->redis->incrPlayerDollInfo($this->uid, $activityId, $batch, 'bingo', $drawNum, $this->playerExpireTime);
        }
        //累计次数
        $this->redis->incrPlayerDollInfo($this->uid, $activityId, $batch, 'num', $drawNum, $this->playerExpireTime);
        //是否免费
        $isFree = false;
        if($drawNum == 1){//只有单抽才可以
            if(empty($playerDollInfo['free_num'])){//每日首次
                $this->redis->setPlayerDollInfo($this->uid, $activityId, $batch, ['free_num'=>$drawNum], $this->playerExpireTime);
                $isFree = true;
            }else{
                if((int)$playerDollInfo['free_num'] < (int)$arg['day_free_num']){//只记录免费次数
                    $isFree = true;
                    $this->redis->incrPlayerDollInfo($this->uid, $activityId, $batch, 'free_num', $drawNum, $this->playerExpireTime);
                }
            }
        }
        //给积分
        if(!empty($arg['score_rate']) && !empty($arg['score_item_id'])){
            tt_reward_to_exchange([[Constant_Param::AWARD_TYPE_ITEM, $arg['score_item_id'], $drawNum*$arg['score_rate']]], $exchange);
        }
        //组合支付
        //获取玩家当前道具数量
        if(!$isFree){
            $playerItemNum = M('User_PlayerBag')->getItemNum($arg['cost_item_id']);
            if($drawNum == 10){//10次有优惠
                $playerCostNum = $arg['cost_ten_num'];//消耗券数量
            }else{
                $playerCostNum = $arg['cost_num']*$drawNum;//消耗券数量
            }

            if($playerCostNum > $playerItemNum && $arg['ratio']>0){//$arg['ratio']>0可钻石抵扣
                $lackNum = abs($playerItemNum-$playerCostNum);//缺少的券量
                $useNum = $lackNum * $arg['ratio'];//钻石抵扣量
                tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $useNum]], $exchange);
                $playerCostNum = $playerItemNum;//扣券的量
            }
        }else{
            $playerCostNum = 0;
        }
        M('Common_Tracer')->setArgs([2 => intval($isFree)]);
        //次数进度
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_DOLL_NUM => $drawNum,
        ], $this->uid, $now, [
            Constant_Param::ACTIVITY_DOLL_NUM => $activityRow['pid'],
        ]);
        tt_cost_to_exchange([[$arg['cost_type'], $arg['cost_item_id'], $playerCostNum]], $exchange);
        $result = M('User_Player')->exchange($exchange);
        if($drawNum > 1 && !empty($result['reward_list'])){//多个奖励时平铺
            $viewRewardList = [];
            foreach ($drawIds as $drawId){
                $dollRewardRow = Static_Data::getActivityDollRewardInfo($drawId);
                $rewardRow = Static_Data::getRewardDetailInfo($dollRewardRow['reward_detail_id']);
                $viewRewardList[] = tt_get_view_rewards($rewardRow['awards'])[0];
            }
            if(!empty($arg['score_rate']) && !empty($arg['score_item_id'])){
                $viewRewardList[] = tt_get_view_rewards([[Constant_Param::AWARD_TYPE_ITEM, $arg['score_item_id'], $drawNum*$arg['score_rate']]])[0];
            }
            $result['reward_list'] = $viewRewardList;
        }
        M('User_Flag')->triggerFlag($this->uid, 'activityDoll');
        return ['exchange'=>$result, 'draw_ids'=>$drawIds];
    }

    /**
     * [goldenEggs 砸金蛋主页]
     * @param $activityId
     * @Author: Lvzhaoxing
     * @Time: 2024/6/21   13:11
     */
    public function goldenEggsIndex($activityId){
        //活动
        $activityRow = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_EGG);
        $arg = json_decode($activityRow['arg'], true);
        //奖励列表
        $eggRewardList = Static_Data::getActivityEggRewardList($activityId);
        $eggIds = array_column($eggRewardList, 'id');
        //获取砸金蛋记录
        $playerEggList = $this->redis->pipePlayerEgg($this->uid, $activityId, $eggIds, ['num']);
        foreach ($eggRewardList as $idx => $eggRewardRow){
            $eggRewardList[$idx]['use_num'] = (int)$playerEggList[$idx]['num']; //已砸个数
            $rewardRow = Static_Data::getRewardDetailInfo($eggRewardRow['reward_detail_id']);
            $eggRewardList[$idx]['reward_row'] = tt_get_view_rewards($rewardRow['awards']);
        }
        $playerItemNum = 0;
        if($arg['cost_type'] == Constant_Param::AWARD_TYPE_ITEM){
            $playerItemNum = M('User_PlayerBag')->getItemNum($arg['cost_item_id']);
        }
        $flag = 0;
        if($playerItemNum >= $arg['cost_num']){
            $flag = 1;
        }
        $itemInfo =  tt_get_item_info(Static_Data::getItemInfo($arg['cost_item_id']));
        $arg['cost_item_info'] = $itemInfo;
        return ['activity' => $activityRow, 'reward_list'=>$eggRewardList, 'player_item_num'=>$playerItemNum, 'cost'=>$arg, 'flag'=>$flag];
    }

    /**
     * [crushGoldenEggs 砸金蛋事件]
     * @param $activityId
     * @Author: Lvzhaoxing
     * @Time: 2024/6/21   13:19
     */
    public function crushGoldenEggs($activityId, $drawNum=1){
        $this->addLock();
        //活动
        $activityRow = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_EGG);
        $arg = json_decode($activityRow['arg'], true);
        if(empty($arg)){
            E(Constant_Status::PARAM_ERROR);
        }
        //{"cost_type":100,“cost_item_id”:101,"cost_num":1,"cost_ten_num":10,"ratio":0,"bingo":100,"de_bingo":10}
        //获取奖励权重
        $eggRewardList = Static_Data::getActivityEggRewardList($activityId);
        if(empty($eggRewardList)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }
        //获取剩余金蛋列表
        $eggIds = array_column($eggRewardList, 'id');
        $playerEggList = $this->redis->pipePlayerEgg($this->uid, $activityId, $eggIds, ['num']);
        $rewardWeightList = [];//普通权重
        $rareRewardWeightList = [];//稀有权重
        $rewardLeaveNums = [];//普通奖励剩余次数
        $rareRewardLeaveNums = [];//稀有奖励剩余次数
        foreach ($eggRewardList as $idx => $eggRewardRow){
            $leaveNum = $eggRewardRow['num'] - (int)$playerEggList[$idx]['num'];
            if($leaveNum <= 0){
                continue;
            }
            if(empty($eggRewardRow['is_rare'])){
                $rewardWeightList[$eggRewardRow['id']] = $eggRewardRow['weight'];
                $rewardLeaveNums[$eggRewardRow['id']] = $leaveNum;
            }else{
                $rareRewardWeightList[$eggRewardRow['id']] = $eggRewardRow['rare_weight'];
                $rareRewardLeaveNums[$eggRewardRow['id']] = $leaveNum;
            }
        }
        //所有奖励已结束，需要重置奖励
        if((array_sum($rewardLeaveNums) + array_sum($rareRewardLeaveNums) <= 0)){
            E(Constant_Status::ACTIVITY_EGG_REWARD_NOT_EXIST);
        }
        //剩余奖励不足以抽十抽，只能单抽
        if((array_sum($rewardLeaveNums) + array_sum($rareRewardLeaveNums)) < $drawNum){
            E(Constant_Status::ACTIVITY_EGG_REWARD_TEN_LESS);
        }
        //获取手气值
        $playerEggInfo = $this->redis->getPlayerEggBingoInfo($this->uid, $activityId, ['bingo']);
        $playerBingo = (int)$playerEggInfo['bingo'];
        $drawIds = [];//奖励集合
        $isResetBingo = false;//是否重置手气值
        for($i=1; $i<=$drawNum; $i++){
            $eggRewardId = 0;
            //手气值
            $playerBingo += 1;
            if($playerBingo > $arg['bingo']){//触发保底，需要从稀有中抽取
                $eggRewardId = tt_random_by_weight($rareRewardWeightList, 1);
            }else if($playerBingo < $arg['de_bingo']) {//触发必不中稀有
                $eggRewardId = tt_random_by_weight($rewardWeightList, 1);
            }
            if($eggRewardId <= 0){//没有稀有或普通奖励时，拿其他奖励
                $eggRewardId = tt_random_by_weight($rewardWeightList+$rareRewardWeightList, 1);
            }
            if(isset($rareRewardWeightList[$eggRewardId])){//抽中稀有
                $playerBingo = 0;//重置手气值
                $isResetBingo = true;
                if($rareRewardLeaveNums[$eggRewardId] - 1 <= 0){//没有剩余次数移除奖励
                    unset($rareRewardWeightList[$eggRewardId]);
                }else{
                    $rareRewardLeaveNums[$eggRewardId] -= 1;//减去当前抽次
                }
            }else if(isset($rewardWeightList[$eggRewardId])){//抽中普通
                if($rewardLeaveNums[$eggRewardId] - 1 <= 0){//没有剩余次数移除奖励
                    unset($rewardWeightList[$eggRewardId]);
                }else{
                    $rewardLeaveNums[$eggRewardId] -= 1;//减去当前抽次
                }
            }
            $drawIds[] = $eggRewardId;
            $eggRewardRow = Static_Data::getActivityEggRewardInfo($eggRewardId);
            $rewardRow = Static_Data::getRewardDetailInfo($eggRewardRow['reward_detail_id']);
            tt_reward_to_exchange($rewardRow['awards'], $exchange);
            //累加抽取次数
            $this->redis->incrPlayerEggInfo($this->uid, $activityId, $eggRewardId, 'num', 1, $this->playerExpireTime);
        }
        if($isResetBingo){//重置手气值
            $this->redis->setPlayerEggBingoInfo($this->uid, $activityId, ['bingo'=>$playerBingo], $this->playerExpireTime);
        }else{//累计手气值
            $this->redis->incrPlayerEggBingoInfo($this->uid, $activityId, 'bingo', $drawNum, $this->playerExpireTime);
        }
        //组合支付
        //获取玩家当前道具数量
        $playerItemNum = M('User_PlayerBag')->getItemNum($arg['cost_item_id']);
        if($drawNum == 10){//10次有优惠
            $playerCostNum = $arg['cost_ten_num'];//消耗券数量
        }else{
            $playerCostNum = $arg['cost_num']*$drawNum;//消耗券数量
        }
        if($playerCostNum > $playerItemNum && $arg['ratio']>0){//$arg['ratio']>0可钻石抵扣
            $lackNum = abs($playerItemNum-$playerCostNum);//缺少的券量
            $useNum = $lackNum * $arg['ratio'];//钻石抵扣量
            tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $useNum]], $exchange);
            $playerCostNum = $playerItemNum;//扣券的量
        }
        if($playerCostNum > 0) {
            tt_cost_to_exchange([[$arg['cost_type'], $arg['cost_item_id'], $playerCostNum]], $exchange);
        }
        $result = M('User_Player')->exchange($exchange);
        if($drawNum > 1 && !empty($result['reward_list'])){//多个奖励时平铺
            $viewRewardList = [];
            foreach ($drawIds as $drawId){
                $eggRewardRow = Static_Data::getActivityEggRewardInfo($drawId);
                $rewardRow = Static_Data::getRewardDetailInfo($eggRewardRow['reward_detail_id']);
                $viewRewardList[] = tt_get_view_rewards($rewardRow['awards'])[0];
            }
            $result['reward_list'] = $viewRewardList;
        }
        M('User_Flag')->triggerFlag($this->uid, 'activityDoll');
        return ['exchange'=>$result, 'draw_ids'=>$drawIds];
    }

    /**
     * [resetEggs 重置砸金蛋奖励]
     * @param $activityId
     * @Author: Lvzhaoxing
     * @Time: 2024/6/21   17:50
     */
    public function resetEggs($activityId){
        $this->addLock();
        $eggRewardList = Static_Data::getActivityEggRewardList($activityId);
        if(empty($eggRewardList)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }
        //获取剩余金蛋列表
        $eggIds = array_column($eggRewardList, 'id');
        $playerEggList = $this->redis->pipePlayerEgg($this->uid, $activityId, $eggIds, ['num']);
        $playerDrawNum = 0;
        foreach ($playerEggList as $playerEggInfo){
            $playerDrawNum += (int)$playerEggInfo['num'];
        }
        if(empty($playerDrawNum)){//没有抽不能重置
            E(Constant_Status::ACTIVITY_EGG_NOT_RESET);
        }
        //重置次数
        foreach ($eggIds as $eggId){
            $this->redis->setPlayerEggInfo($this->uid, $activityId, $eggId, ['num'=>0], $this->playerExpireTime);
        }
        //重置手气值（王云飞需求）
        $this->redis->setPlayerEggBingoInfo($this->uid, $activityId, ['bingo'=>0], $this->playerExpireTime);
        return [$activityId];
    }

    /**
     * [queueUpdateFlag 红点]
     * @Author: Lvzhaoxing
     * @Time: 2024/7/1   17:25
     */
    public function queueUpdateFlag(){
        foreach ([Constant_Param::ACTIVITY_DOLL, Constant_Param::ACTIVITY_EGG] as $type){
            $activityList = Static_Data::getTypeActivityList($this->serverId, $type);
            foreach ($activityList as $activityRow){
                M('User_Activity')->triggerFlag($activityRow['type'], $activityRow['id'], $activityRow['pid'], $activityRow['group']);
            }
        }
    }
}

