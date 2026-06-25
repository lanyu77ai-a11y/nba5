<?php

/**
 * @Notes:盲盒活动
 * @Interface Model_User_ActivityBlindBox
 * @author: Lvzhaoxing
 * @Time: 2024/1/26   14:44
 */
class Model_User_ActivityBlindBox extends Model_User_Base {
    //类型
    const TYPES = [1, 2];//1:个人 2：全服
    public function __construct() {
        parent::__construct();
        $this->redis = Redis('ActivityBlindBox');
    }
    /**
     * [blindBox 盲盒盒子]
     * @param $activityId
     * @Author: Lvzhaoxing
     * @Time: 2024/1/26   14:46
     */
    public function blindBox($activityId){
        $activityRow = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_BLIND_BOX);
        $blindBoxList = Static_Data::getActivityBlindBoxList($activityId);
        $boxIdsDetailIds = [];//[[盒子ID,盒子明细ID]]
        $boxIds = array_column($blindBoxList, 'id');
        foreach ($boxIds as $boxId){
            $boxDetailList = Static_Data::getActivityBlindBoxDetailList($boxId);
            foreach ($boxDetailList as $boxDetail){
                $boxIdsDetailIds[] = [$boxId, $boxDetail['id']];
            }
        }
        if(empty($boxIdsDetailIds)){
            E(Constant_Status::ACTIVITY_BLIND_BOX_NOT_EXIST);
        }
        //获取当前服抽取次数
        $blindBoxNums = $this->redis->pipeBlindBoxDraw($this->serverId, $activityId, $boxIdsDetailIds);

        $boxDrawNums = [];
        foreach ($boxIdsDetailIds as $idx => $info){
            $boxId = $info[0];
            $boxDrawNums[$boxId][] = (int)$blindBoxNums[$idx]['num'];
        }
        foreach ($blindBoxList as &$boxRow){
            $boxRow['draw_num'] = 0;
            if(isset($boxDrawNums[$boxRow['id']])){
                $boxRow['draw_num'] = array_sum($boxDrawNums[$boxRow['id']]);
            }
        }
        $playerItemNum = M('User_PlayerBag')->getItemNum($boxRow['cost_item_id']);

        $detailList = [];
        if(count($blindBoxList) == 1){//内容只有一个，则直接跳转到内容详情
            $detailList = $this->blindBoxDetail($blindBoxList[0]['id']);
        }
        return ['box_list'=>$blindBoxList, 'activity_row'=>$activityRow, 'player_item_num'=>$playerItemNum, 'flag'=>$this->blindBoxRewardDetailFlag($activityId), 'detail_list'=>$detailList];
    }

    /**
     * [blindBoxRewardDetailFlag 红点：盲盒列表]
     * @param $activityId
     * @Author: Lvzhaoxing
     * @Time: 2024/3/5   17:52
     */
    public function blindBoxRewardDetailFlag($activityId){
        $boxList = Static_Data::getActivityBlindBoxList($activityId);
        $flag = [];
        foreach ($boxList as $boxRow){
            $boxId = $boxRow['id'];
            $types = self::TYPES;
            foreach($types as $type){
                $flag[$boxId][$type] = 0;
                $list = Static_Data::getActivityBlindBoxRewardList($boxId, $type);
                $nums = array_column($list, 'num');
                //领取记录/达成记录
                $playerRewardNums = $this->redis->pipePlayerBlindBoxRefer($this->uid, $activityId, $boxId, $type, $nums, ['create_time','link_time']);
                if($type == 2){//全服
                    //次数奖励获得者
                    foreach ($list as $idx => &$row){
                        if(!empty($playerRewardNums[$idx]['create_time']) && empty($playerRewardNums[$idx]['link_time'])){
                            $flag[$boxId][$type] ++;
                        }
                    }
                }else{//个人次数
                    $playerBoxInfo = $this->redis->getPlayerBlindBoxInfo($this->uid, $activityId, $boxId, ['num']);
                    $drawNum = (int)$playerBoxInfo['num'];
                    foreach ($list as $idx => &$row){
                        if($drawNum >= $row['num'] && empty($playerRewardNums[$idx]['link_time'])){
                            $flag[$boxId][$type] ++;
                        }
                    }
                }
            }
            //显示礼包红点
            $gift = [];
            $activityRow = Static_Data::getActivityInfo($activityId);
            M('User_Activity')->getGiftTimeLimitArg($activityRow, $gift);
            $flag[$boxId][3] = $gift['gift_flag']??0;
        }
        return $flag;
    }

    /**
     * [blindBoxDetail 盲盒箱子内容]
     * @param $boxId
     * @Author: Lvzhaoxing
     * @Time: 2024/1/26   15:34
     */
    public function blindBoxDetail($boxId){
        $boxRow = Static_Data::getActivityBlindBox($boxId);
        if(empty($boxRow) || empty($boxRow['state'])){
            E(Constant_Status::ACTIVITY_BLIND_BOX_NOT_EXIST);
        }
        $activityId = $boxRow['activity_id'];
        $boxId = $boxRow['id'];
        $activityRow = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_BLIND_BOX);
        if(empty($activityRow['arg'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $params = json_decode($activityRow['arg'], true);
        if(!isset($params['rate'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $rate = (int)$params['rate']??0;
        $list = Static_Data::getActivityBlindBoxDetailList($boxId);
        $boxDetailIds = array_column($list, 'id');
        $boxIdsDetailIds = [];
        foreach ($boxDetailIds as $boxDetailId){
            $boxIdsDetailIds[] = [$boxId, $boxDetailId];
        }
        if(empty($boxIdsDetailIds)){
            E(Constant_Status::ACTIVITY_BLIND_BOX_NOT_EXIST);
        }
        //获取当前服抽取次数
        $blindBoxNums = $this->redis->pipeBlindBoxDraw($this->serverId, $activityId, $boxIdsDetailIds);
        //盒子总已抽次数
        $drawNum = array_sum(array_column($blindBoxNums, 'num'));
        foreach ($list as $idx => &$row){
            $row['draw_num'] = (int)$blindBoxNums[$idx]['num'];
            $rewardRow = Static_Data::getRewardDetailInfo($row['reward_detail_id']);
            $row['reward_row'] = tt_get_view_rewards($rewardRow['awards']);
        }
        //道具数量
        $playerItemNum = M('User_PlayerBag')->getItemNum($boxRow['cost_item_id']);
        //全服进度
        $referNum = 0;
        $reward = [];
        //盒子总已抽次数
        $boxRewardList = Static_Data::getActivityBlindBoxRewardList($boxId, self::TYPES[1]);
        foreach ($boxRewardList as $boxRewardRow){
            if($boxRewardRow['num'] > $drawNum){
                $referNum = $boxRewardRow['num'];
                $rewardRow = Static_Data::getRewardDetailInfo($boxRewardRow['reward_detail_id']);
                $reward = tt_get_view_rewards($rewardRow['awards']);
                break;
            }
        }
        if(empty($referNum)){//所有的奖励都已达成则显示最后一个
            $boxRewardRow = end($boxRewardList);
            $rewardRow = Static_Data::getRewardDetailInfo($boxRewardRow['reward_detail_id']);
            $reward = tt_get_view_rewards($rewardRow['awards']);
            $referNum = $boxRewardRow['num'];
        }

        //限时礼包
        $gift = [];
        M('User_Activity')->getGiftTimeLimitArg($activityRow, $gift);
        return ['box_info' => $boxRow, 'draw_num'=>(int)$drawNum, 'detail'=>$list,'rate'=>$rate, 'player_item_num'=>$playerItemNum, 'refer_num'=>$referNum, 'reward_row'=>$reward, 'gift'=>$gift];
    }

    /**
     * [drawBlindBox 抽盲盒]
     * @param $drawNum
     * @Author: Lvzhaoxing
     * @Time: 2024/1/26   18:04
     */
    public function drawBlindBox($boxId, $drawNum){
        $isLock = $this->addLock(tt_create_rkey(array('DRAW_BLIND_BOX_LOCK', $this->serverId, $boxId)));
        if (!$isLock) {
            E(Constant_Status::PLAYER_LOCKED);
        }
        $boxRow = Static_Data::getActivityBlindBox($boxId);
        if(empty($boxRow) || empty($boxRow['state'])){
            E(Constant_Status::ACTIVITY_BLIND_BOX_NOT_EXIST);
        }
        $activityId = $boxRow['activity_id'];
        $boxId = $boxRow['id'];
        M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_BLIND_BOX);
        $list = Static_Data::getActivityBlindBoxDetailList($boxId);
        if(empty($list)){
            E(Constant_Status::ACTIVITY_BLIND_BOX_NOT_EXIST);
        }
        $result = $this->pushDrawBlindBox($this->serverId, $activityId, $boxRow, $drawNum);
        return $result;
    }

    /**
     * [drawBlindBoxMax 打包全抽盲盒]
     * @param $boxId
     * @Author: Lvzhaoxing
     * @Time: 2024/1/26   18:08
     */
    public function drawBlindBoxMax($boxId){
        $isLock = $this->addLock(tt_create_rkey(array('DRAW_BLIND_BOX_LOCK', $this->serverId, $boxId)));
        if (!$isLock) {
            E(Constant_Status::PLAYER_LOCKED);
        }
        $now = tt_time();
        $boxRow = Static_Data::getActivityBlindBox($boxId);
        if(empty($boxRow) || empty($boxRow['state']) || empty($boxRow['cost_num'])){
            E(Constant_Status::ACTIVITY_BLIND_BOX_NOT_EXIST);
        }
        $costNum =  (int)$boxRow['cost_num'];
        $activityId = $boxRow['activity_id'];
        $boxId = $boxRow['id'];
        $activityRow = M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_BLIND_BOX);
        if(empty($activityRow['arg'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $params = json_decode($activityRow['arg'], true);
        if(empty($params['rate'])){//=0的不能打包抽
            E(Constant_Status::PARAM_ERROR);
        }
        $rate = (int)$params['rate'];
        $list = Static_Data::getActivityBlindBoxDetailList($boxId);
        if(empty($list)){
            E(Constant_Status::ACTIVITY_BLIND_BOX_NOT_EXIST);
        }
        $boxId = $boxRow['id'];
        $validDetailIds = [];//有效的
        $list = Static_Data::getActivityBlindBoxDetailList($boxId);
        foreach ($list as $row){
            $validDetailIds[] = [$boxId, $row['id'], $row['num'], $row['weight']];
        }
        //没有静态盲盒
        if(empty($validDetailIds)){
            E(Constant_Status::ACTIVITY_BLIND_BOX_NOT_EXIST);
        }
        $tmpValidDetailIds = [];
        $boxDrawNum = 0;//盒子已抽取次数
        //获取奖励抽取个数
        $blindBoxDraws = $this->redis->pipeBlindBoxDraw($this->serverId, $activityId, $validDetailIds);
        foreach ($blindBoxDraws as $idx => $blindBoxDraw){
            $boxDrawNum += (int)$blindBoxDraw['num'];
            $leaveNum = $validDetailIds[$idx][2] - (int)$blindBoxDraw['num'];
            if($leaveNum > 0){//存在未抽完的次数
                $tmpValidDetailIds[$validDetailIds[$idx][1]] = [$boxId, $validDetailIds[$idx][1], $leaveNum, $validDetailIds[$idx][3]];
            }
        }
        //没有剩余次数盲盒
        if(empty($tmpValidDetailIds)){
            E(Constant_Status::ACTIVITY_BLIND_BOX_DETAIL_NOT_LEAVE);
        }
        //获取全服完成进度
        $boxRewardList = Static_Data::getActivityBlindBoxRewardList($boxId, self::TYPES[1]);
        $boxRewardNums = array_column($boxRewardList, 'num');
        $validDetailIds = $tmpValidDetailIds;
        $playerInfo = M('User_Player')->getPlayerInfo();
        $exchange = [];
        $drawNum = 0;
        $drawDetailIds = [];
        foreach ($validDetailIds as $info){
            $drawNum += $info[2];
            $boxDetailRow = Static_Data::getActivityBlindBoxDetail($info[1]);
            //是否上电视
            if($boxDetailRow['is_reward_show']){
                $value = json_encode(["player_info"=>$playerInfo,"reward"=>$boxDetailRow['title']]);
                for ($m=1; $m<=$info[2]; $m++){
                    $this->redis->pushPlayerRewardShowList($this->serverId, $activityId, $boxId, $value, $activityRow['end_time']);
                }
            }
            //盲盒奖励抽取次数
            $this->redis->incrBlindBoxDraw($this->serverId, $activityId, $boxId, $info[1], $info[2], $activityRow['end_time']);
            //要发放的奖励
            $rewardRow = Static_Data::getRewardDetailInfo($boxDetailRow['reward_detail_id']);
            if(empty($rewardRow)){
                E(Constant_Status::REWARD_NOT_EXISTS);
            }
            $drawDetailIds[] = $info[1];
            tt_reward_to_exchange($rewardRow['awards'], $exchange, $info[2]);
        }
        //本次抽取次数
        $playerDrawNum = $drawNum;
        for($i=1; $i<=$playerDrawNum; $i++){
            //记录是否达到全服奖励完成标准
            if(in_array($boxDrawNum+$i, $boxRewardNums)){
                $this->redis->setPlayerBlindBoxRefer($this->uid, $activityId, $boxId, self::TYPES[1], $boxDrawNum+$i, ['create_time'=>$now], $this->playerExpireTime);
                $playerInfo['create_time '] = $now;
                $this->redis->setBlindBoxReferServer($this->serverId, $activityId, $boxId, $boxDrawNum+$i, $playerInfo, $activityRow['end_time']);
            }
        }
        //玩家抽取的次数+1
        $this->redis->incrPlayerBlindBox($this->uid, $activityId, $boxId, 'num', $playerDrawNum);
        //当前玩家手气值
        $playerBlindBoxInfo = $this->redis->getPlayerBlindBoxInfo($this->uid, $activityId, $boxId, ['bingo']);
        $playerBingo = (int)$playerBlindBoxInfo['bingo'];
        $pBingo = ($playerBingo+$playerDrawNum) % $boxRow['normal_bingo'];
        //玩家手气值+1
        $this->redis->incrPlayerBlindBox($this->uid, $activityId, $boxId, 'bingo', $pBingo);
        //计算扣除
        $playerItemNum = M('User_PlayerBag')->getItemNum($boxRow['cost_item_id']);
        $playerCostNum = $playerDrawNum*$costNum;//要扣除的券的数量
        if($playerCostNum > $playerItemNum){
            $lackNum = abs($playerItemNum-$playerCostNum);//缺少的券量
            $useNum = $lackNum * $rate;//钻石抵扣量
            tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $useNum]], $exchange);
            $playerCostNum = $playerItemNum;//扣券的量
        }
        if($playerCostNum > 0) {
            tt_cost_to_exchange([[$boxRow['cost_type'], $boxRow['cost_item_id'], $playerCostNum]], $exchange);
        }
        M('Common_Tracer')->setArgs(array(2 => $boxId));
        $result = M('User_Player')->exchange($exchange);
        return ['exchange' => $result, 'draw_detail_ids'=>array_unique($drawDetailIds)];
    }

    /**
     * [pushDrawBlindBox 抽盲盒]
     * @param $serverId
     * @param $boxId
     * @param $drawNum
     * 所有奖励可抽，根据权重抽，当抽到稀有时重置玩家手气值，如果在达到小保底时必出稀有，且重置手气值
     * 小保底奖励中不能配置S级奖励（若配置S级则触发小保底后会有可能发S级奖励）
     * @Author: Lvzhaoxing
     * @Time: 2024/1/27   10:32
     */
    private function pushDrawBlindBox($serverId, $activityId, $boxRow, $drawNum){
        $now = tt_time();
        $boxId = $boxRow['id'];
        $boxBingo = $boxRow['normal_bingo'];//保底
        if(empty($boxRow['cost_num'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $costNum = (int)$boxRow['cost_num'];
        list($boxDrawNum,$leaveAllNum,$allValidDetailIds) = $this->getBoxDrawNum($boxRow['activity_id'], $boxRow['id']);
        //已抽次数+当次抽次数
        if(($boxDrawNum+$drawNum) > (int)$boxRow['max_num']){
            E(Constant_Status::ACTIVITY_BLIND_BOX_DETAIL_NOT_LEAVE);
        }
        //盒子剩余奖励不足以当前抽取次数
        if($drawNum > $leaveAllNum){
            E(Constant_Status::ACTIVITY_BLIND_BOX_NUM_LESS);
        }
        //没有剩余次数盲盒
        if(empty($allValidDetailIds)){
            E(Constant_Status::ACTIVITY_BLIND_BOX_DETAIL_NOT_LEAVE);
        }
        $activityRow = Static_Data::getActivityInfo($activityId);
        if(empty($activityRow['arg'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $params = json_decode($activityRow['arg'], true);
        if(!isset($params['rate'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $rate = (int)$params['rate']??0;
        //获取全服完成进度
        $boxRewardList = Static_Data::getActivityBlindBoxRewardList($boxId, self::TYPES[1]);
        $boxRewardNums = array_column($boxRewardList, 'num');
        $validDetailIds = $allValidDetailIds;
        //获取最大级别，全服保护
        $boxDetailMaxLevelRow = Static_Data::getBlindBoxDetailMaxLevel($boxId);
        //第几次出现了大奖
        $maxPriceDrawNum = (int)$this->redis->getBigPriceMaxNum($serverId, $activityId, $boxId);
        $exchange = [];
        $playerInfo = M('User_Player')->getPlayerInfo();
        //当前玩家手气值
        $playerBlindBoxInfo = $this->redis->getPlayerBlindBoxInfo($this->uid, $activityId, $boxId, ['bingo']);
        $playerBingo = (int)$playerBlindBoxInfo['bingo'];
        $resetBingo = false;
        $drawDetailIds = [];//抽中的iD
        $tmpValidDetailIds = $validDetailIds;
        for($m=1; $m<=$drawNum; $m++){
            $playerBingo ++;
            $boxDrawNum ++;
            $delDetailId = 0;
            //达到剔除大奖条件，全服保护（总抽次数<中大奖时的次数+debingo）
            if($boxDrawNum < ($maxPriceDrawNum + (int)$boxRow['debingo']) && ((int)$boxRow['max_num']-$boxDrawNum)>$boxDetailMaxLevelRow['num']){
                $delDetailId = $boxDetailMaxLevelRow['id'];
            }
            //个人保护
            $playerBingoDetailId = [];
            if($playerBingo >= $boxBingo && !empty($boxRow['blind_detail_ids'])) {//触发保底
                $blindDetailIds = explode( '|', $boxRow['blind_detail_ids']);
                //获取有效的保底奖励
                foreach ($blindDetailIds as $blindDetailId) {
                    $boxDetailRow = Static_Data::getActivityBlindBoxDetail($blindDetailId);
                    if (empty($boxDetailRow) || empty($boxDetailRow['state'])) {
                        continue;
                    }
                    if(isset($allValidDetailIds[$blindDetailId])) {//保底奖励被抽完了
                        $playerBingoDetailId[$blindDetailId] = $allValidDetailIds[$blindDetailId];
                    }
                }
                //中小保底
                if(!empty($playerBingoDetailId)){
                    $tmpValidDetailIds = $playerBingoDetailId;
                    //重置手气值
                    $playerBingo = 0;
                    $resetBingo = true;
                }else{
                    $tmpValidDetailIds = $validDetailIds;
                }
            }else{
                $tmpValidDetailIds = $validDetailIds;
            }
            if(!empty($delDetailId) && isset($tmpValidDetailIds[$delDetailId])){
                unset($tmpValidDetailIds[$delDetailId]);
            }
            $weights = [];
            foreach ($tmpValidDetailIds as $info){
                $weights[$info[1]] = $info[3];
            }
            $idx = tt_random_by_weight($weights, 1);
            //抽的盲盒ID
            $detailId = $validDetailIds[$idx][1];
            $drawDetailIds[] = $detailId;
            //盲盒内容次数-1
            $validDetailIds[$detailId][2] -= 1;
            $allValidDetailIds[$detailId][2] -= 1;
            //没有次数时剔除
            if($validDetailIds[$detailId][2] <= 0){
                unset($validDetailIds[$detailId], $allValidDetailIds[$detailId]);
            }
            $boxDetailRow = Static_Data::getActivityBlindBoxDetail($detailId);
            if($boxDetailRow['level'] == $boxDetailMaxLevelRow['level']){//中大奖
                //设置大奖抽中时的次数
                $maxPriceDrawNum = $boxDrawNum;
                $this->redis->setBigPriceMaxNum($serverId, $activityId, $boxId, $boxDrawNum, $activityRow['end_time']);
            }
            //是否上电视
            if($boxDetailRow['is_reward_show']){
                $value = json_encode(["player_info"=>$playerInfo,"reward"=>$boxDetailRow['title']]);
                $this->redis->pushPlayerRewardShowList($serverId, $activityId, $boxId, $value, $activityRow['end_time']);
                //推送，不支持当前区推送，只能前端拉接口
            }
            //记录是否达到全服奖励完成标准
            if(in_array($boxDrawNum, $boxRewardNums)){
                $this->redis->setPlayerBlindBoxRefer($this->uid, $activityId, $boxId, self::TYPES[1], $boxDrawNum, ['create_time'=>$now], $this->playerExpireTime);
                $playerInfo['create_time'] = $now;
                $this->redis->setBlindBoxReferServer($serverId, $activityId, $boxId, $boxDrawNum, $playerInfo, $activityRow['end_time']);
            }
            //盲盒奖励抽取次数
            $this->redis->incrBlindBoxDraw($serverId, $activityId, $boxId, $detailId, 1, $activityRow['end_time']);
            //要发放的奖励
            $rewardRow = Static_Data::getRewardDetailInfo($boxDetailRow['reward_detail_id']);
            if(empty($rewardRow)){
                E(Constant_Status::REWARD_NOT_EXISTS);
            }
            tt_reward_to_exchange($rewardRow['awards'], $exchange);
        }
        $playerDrawNum = $drawNum;
        //玩家抽取的次数+1
        $this->redis->incrPlayerBlindBox($this->uid, $activityId, $boxId, 'num', $playerDrawNum);
        //玩家手气值
        if($resetBingo){//抽到隐藏奖励
            $this->redis->setPlayerBlindBox($this->uid, $activityId, $boxId, ['bingo'=>$playerBingo], $this->playerExpireTime);
        }else{//+1
            $this->redis->incrPlayerBlindBox($this->uid, $activityId, $boxId, 'bingo', $playerDrawNum);
        }
        //组合支付
        $playerItemNum = M('User_PlayerBag')->getItemNum($boxRow['cost_item_id']);
        $playerCostNum = $playerDrawNum*$costNum;//消耗券数量
        if(empty($rate)){//不能抵扣
            tt_cost_to_exchange([[$boxRow['cost_type'], $boxRow['cost_item_id'], $playerCostNum]], $exchange);
        }else{
            if($playerCostNum > $playerItemNum){
                $lackNum = abs($playerItemNum-$playerCostNum);//缺少的券量
                $useNum = $lackNum * $rate;//钻石抵扣量
                tt_cost_to_exchange([[Constant_Param::RESOURCE_TYPE_DIAMOND, 0, $useNum]], $exchange);
                $playerCostNum = $playerItemNum;//扣券的量
            }
            if($playerCostNum > 0) {
                tt_cost_to_exchange([[$boxRow['cost_type'], $boxRow['cost_item_id'], $playerCostNum]], $exchange);
            }
        }

        M('Common_Tracer')->setArgs(array(2 => $boxId));
        $result = M('User_Player')->exchange($exchange);

        return ['exchange'=>$result, 'draw_detail_ids'=>array_unique($drawDetailIds)];
    }

    /**
     * [drawBlindboxAfter 抽完后调用触发红点]
     * @param $boxId
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/3/5   21:03
     */
    public function drawBlindboxAfter($boxId){
        $boxRow = Static_Data::getActivityBlindBox($boxId);
        $flag = $this->flagDetail($boxRow['activity_id'], $boxId);
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['blind_box'=>$flag]], [$this->uid]);
        //红点推送
        $activityRow = Static_Data::getActivityInfo($boxRow['activity_id']);
        M('User_Activity')->triggerFlag($activityRow['type'], $activityRow['id'], $activityRow['pid'], $activityRow['group']);
        return $flag;
    }

    /**
     * [drawBlindBoxRewardList 盲盒抽取次数奖励列表]
     * @param $boxId
     * @param $type
     * @Author: Lvzhaoxing
     * @Time: 2024/1/30   14:22
     */
    public function drawBlindBoxRewardList($boxId, $type){
        $boxRow = Static_Data::getActivityBlindBox($boxId);
        if(empty($boxRow) || empty($boxRow['state'])){
            E(Constant_Status::ACTIVITY_BLIND_BOX_NOT_EXIST);
        }
        $activityId = $boxRow['activity_id'];
        M('User_Activity')->checkValidActivity($activityId, Constant_Param::ACTIVITY_BLIND_BOX);
        $list = Static_Data::getActivityBlindBoxRewardList($boxId, $type);
        $nums = array_column($list, 'num');
        //领取记录/达成记录
        $playerRewardNums = $this->redis->pipePlayerBlindBoxRefer($this->uid, $activityId, $boxId, $type, $nums, ['create_time','link_time']);
        if($type == 2){//全服
            //次数奖励获得者
            foreach ($list as $idx => &$row){
                $row['refer'] = 0;//未完成
                if(!empty($playerRewardNums[$idx]['create_time'])){
                    $row['refer'] = 1;//可领取
                }
                if(!empty($playerRewardNums[$idx]['link_time'])){
                    $row['refer'] = 2;//已领取
                }
                $rewardRow = Static_Data::getRewardDetailInfo($row['reward_detail_id']);
                $row['reward'] = tt_get_view_rewards($rewardRow['awards']);
                $row['winner'] = [];
                $winner = $this->redis->getBlindBoxReferServer($this->serverId, $activityId, $boxId, $row['num']);
                if(!empty($winner['player_name'])){
                    $row['winner'] = $winner;
                }
            }
            //获取箱子全服抽取次数
            list($drawNum,,) = $this->getBoxDrawNum($activityId, $boxId);
        }else{//个人次数
            $playerBoxInfo = $this->redis->getPlayerBlindBoxInfo($this->uid, $activityId, $boxId, ['num']);
            $drawNum = (int)$playerBoxInfo['num'];
            foreach ($list as $idx => &$row){
                $row['refer'] = 0;
                if($drawNum >= $row['num']){
                    $row['refer'] = 1;//可以领
                }
                if(!empty($playerRewardNums[$idx]['link_time'])){
                    $row['refer'] = 2;//已领取
                }
                $rewardRow = Static_Data::getRewardDetailInfo($row['reward_detail_id']);
                $row['reward'] = tt_get_view_rewards($rewardRow['awards']);
            }
        }
        return ['list'=>$list, 'num' => $drawNum];
    }

    /**
     * [drawBlindBoxReward 领取任务奖励]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2024/1/30   15:07
     */
    public function drawBlindBoxReward($id){
        $this->addLock();
        $now = tt_time();
        $boxRewardRow = Static_Data::getActivityBlindBoxReward($id);
        if(empty($boxRewardRow) || empty($boxRewardRow['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $rewardRow = Static_Data::getRewardDetailInfo($boxRewardRow['reward_detail_id']);
        if(empty($rewardRow)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }
        $boxRow = Static_Data::getActivityBlindBox($boxRewardRow['box_id']);
        if(empty($boxRow) || empty($boxRow['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $activityRow = M('User_Activity')->checkValidActivity($boxRow['activity_id'], Constant_Param::ACTIVITY_BLIND_BOX);
        //当前奖励是否已领
        $playerRewardInfo = $this->redis->getPlayerBlindBoxRefer($this->uid, $boxRow['activity_id'], $boxRow['id'], $boxRewardRow['type'], $boxRewardRow['num'], ['create_time','link_time']);
        if(!empty($playerRewardInfo['link_time'])){
            E(Constant_Status::ACTIVITY_BLIND_BOX_REWARDED);
        }
        //当前奖励是否可已领
        if($boxRewardRow['type'] == 2){//全服
            if(empty($playerRewardInfo['create_time'])){
                E(Constant_Status::ACTIVITY_BLIND_BOX_REWARD_NOT_ENOUGH);
            }
        }else if($boxRewardRow['type'] == 1){//个人
            $playerBlindBoxInfo = $this->redis->getPlayerBlindBoxInfo($this->uid, $boxRow['activity_id'], $boxRow['id'], ['num']);
            if($boxRewardRow['num'] > (int)$playerBlindBoxInfo['num']){
                E(Constant_Status::ACTIVITY_BLIND_BOX_REWARD_NOT_ENOUGH);
            }
        }else{
            E(Constant_Status::CONFIG_ERROR);
        }
        //领取记录
        $this->redis->setPlayerBlindBoxRefer($this->uid, $boxRow['activity_id'], $boxRow['id'], $boxRewardRow['type'], $boxRewardRow['num'], ['link_time'=>$now], $this->playerExpireTime);
        //发奖
        $exchange = [];
        tt_reward_to_exchange($rewardRow['awards'], $exchange);
        $result = M('User_Player')->exchange($exchange);
        //推送
        list($boxDrawNum,,) = $this->getBoxDrawNum($activityRow['id'], $boxRow['id']);
        $flag = $this->flagDetail($activityRow['id'], $boxRow['id'], $boxDrawNum);
        $flag[$boxRow['id']][$boxRewardRow['type']]--;
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['blind_box'=>$flag]], [$this->uid]);
        M('User_Activity')->resetActivityFlag($activityRow['id'], $activityRow['type'], $activityRow['pid'], $activityRow['group']);//外面红点
        return ['exchange'=>$result];
    }


    /**
     * [queueUpdateFlag 计算红点]
     * @Author: Lvzhaoxing
     * @Time: 2024/1/30   17:30
     */
    public function queueUpdateFlag($activityId){
        $flag = 0;
        $activityRow = Static_Data::getActivityInfo($activityId);
        //活动 有效期
        $now = tt_time();
        //活动状态
        if (empty($activityRow["state"])) {
            return $flag;
        }
        //活动是否开始
        if ($now < $activityRow["start_time"]) {
            return $flag;
        }
        //活动是否结束
        if ($now > $activityRow["end_time"]) {
            return $flag;
        }
        $types = Model_User_ActivityBlindBox::TYPES;
        $boxList = Static_Data::getActivityBlindBoxList($activityId);
        foreach ($boxList as $boxRow){
            foreach ($types as $type){
                $boxRewardList = Static_Data::getActivityBlindBoxRewardList($boxRow['id'], $type);
                foreach ($boxRewardList as $boxRewardRow){
                    $playerBoxReferInfo = $this->redis->getPlayerBlindBoxRefer($this->uid, $boxRow['activity_id'], $boxRow['id'], $type, $boxRewardRow['num'], ['create_time','link_time']);
                    if($type == 1){//个人
                        $playerBlindBoxInfo = $this->redis->getPlayerBlindBoxInfo($this->uid, $boxRow['activity_id'], $boxRow['id'], ['num']);
                        if((int)$playerBlindBoxInfo['num'] >= $boxRewardRow['num'] && empty($playerBoxReferInfo['link_time'])){//存在未领取的
                            $flag = 1;
                            break;
                        }
                    }else if($type == 2){//全服
                        if(!empty($playerBoxReferInfo['create_time']) && empty($playerBoxReferInfo['link_time'])){
                            $flag = 1;
                            break;
                        }
                    }
                }
                if($flag){
                    break;
                }
            }
            if($flag){
                break;
            }
        }
        if(!$flag){
            //限时礼包
            $gift = [];

            M('User_Activity')->getGiftTimeLimitArg($activityRow, $gift);
            $flag = $gift['gift_flag']??0;
        }
        return $flag;
    }

    /**
     * [flagDetail 红点明细]
     * @param $activityId
     * @param int $boxId
     * @param $boxDrawNum 盒子抽的总次数(只能仅限单个盒子调用此方法)
     * @param $drawNum 本次抽次数
     * @return array
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/2/1   20:26
     */
    public function flagDetail($activityId, $boxId=0, $boxDrawNum=0, $drawNum=0){
        $flag = [];//[盒子ID=>[个人,全服,礼包]]
        $activityRow = Static_Data::getActivityInfo($activityId);
        $types = Model_User_ActivityBlindBox::TYPES;
        $boxRow = Static_Data::getActivityBlindBox($boxId);
        foreach ($types as $type){
            $boxRewardList = Static_Data::getActivityBlindBoxRewardList($boxRow['id'], $type);
            $playerBlindBoxInfo = $this->redis->getPlayerBlindBoxInfo($this->uid, $boxRow['activity_id'], $boxRow['id'], ['num']);
            foreach ($boxRewardList as $idx=> $boxRewardRow){
                if(!isset($flag[$boxRow['id']][$type])){
                    $flag[$boxRow['id']][$type] = 0;
                }
                $playerBoxReferInfo = $this->redis->getPlayerBlindBoxRefer($this->uid, $boxRow['activity_id'], $boxRow['id'], $type, $boxRewardRow['num'], ['create_time','link_time']);
                if($type == 1){//个人,只有link_time
                    if(((int)$playerBlindBoxInfo['num']+$drawNum) >= $boxRewardRow['num'] && empty($playerBoxReferInfo['link_time'])){//存在未领取的
                        $flag[$boxRow['id']][$type] ++;
                    }
                }else if($type == 2){//全服,create_time+link_time
                    if(empty($boxDrawNum)){
                        list($boxDrawNum,,) = $this->getBoxDrawNum($boxRow['activity_id'], $boxRow['id']);
                    }
                    if((!empty($playerBoxReferInfo['create_time']) || ($boxDrawNum+$drawNum)>=$boxRewardRow['num']) && empty($playerBoxReferInfo['link_time'])){
                        //全服玩家抽中的
                        $boxReferServerInfo = $this->redis->getBlindBoxReferServer($this->serverId, $activityId, $boxId, $boxRewardRow['num'], ['id']);
                        if((!empty($boxReferServerInfo['id']) && $boxReferServerInfo['id'] == $this->uid)){//当前玩家
                            $flag[$boxRow['id']][$type] ++;
                        }
                    }
                }
            }
            //限时礼包
            $gift = [];
            M('User_Activity')->getGiftTimeLimitArg($activityRow, $gift);
            $flag[$boxRow['id']][3] = $gift['gift_flag']??0;
        }

        return $flag;
    }

    /**
     * [getBoxDrawNum 获取箱子被抽的次数]
     * @param $boxId
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/2/2   14:11
     */
    private function getBoxDrawNum($activityId, $boxId){
        $list = Static_Data::getActivityBlindBoxDetailList($boxId);
        foreach ($list as $row){
            $validDetailIds[$row['id']] = [$boxId, $row['id'], $row['num'], $row['weight']];
        }
        //没有静态盲盒
        if(empty($validDetailIds)){
            E(Constant_Status::ACTIVITY_BLIND_BOX_NOT_EXIST);
        }
        $boxDrawNum = 0;//盒子抽取次数
        $leaveAllNum = 0;//盒子奖励剩余总次数
        //获取奖励抽取个数
        $tmpValidDetailIds = array_values($validDetailIds);
        $allValidDetailIds = [];//所有的抽奖列表
        $blindBoxDraws = $this->redis->pipeBlindBoxDraw($this->serverId, $activityId, $tmpValidDetailIds);
        foreach ($blindBoxDraws as $idx => $blindBoxDraw){
            $boxDrawNum += (int)$blindBoxDraw['num'];
            $leaveNum = $tmpValidDetailIds[$idx][2] - (int)$blindBoxDraw['num'];
            if($leaveNum > 0){//存在未抽完的次数
                $leaveAllNum += $leaveNum;
                $allValidDetailIds[$tmpValidDetailIds[$idx][1]] = [$boxId, $tmpValidDetailIds[$idx][1], $leaveNum, $tmpValidDetailIds[$idx][3]];
            }
        }
        //箱子抽的总次数，箱子剩余总奖励个数，有效的箱子奖励明细
        return [$boxDrawNum, $leaveAllNum, $allValidDetailIds];
    }
}

