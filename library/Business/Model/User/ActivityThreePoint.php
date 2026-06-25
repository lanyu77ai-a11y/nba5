<?php
class Model_User_ActivityThreePoint extends Model_User_Activity {
    private $redis;

    public function __construct(){
        parent::__construct();
        $this->redis = Redis('ActivityThreePoint');
    }

    /**
     * 三分大赛首页
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function getActivityThreePoint($activityId){
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_THREE_POINT, 'reward_end_time');

        $extraConf = json_decode($activityInfo['arg'], true);
        if(empty($extraConf['price']) || !isset($extraConf['is_reset'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        $isReset = $extraConf['is_reset'];


        if($isReset == 1){
            $batchNo = date('Ymd');
        } else{
            $batchNo = date('Ymd',$activityInfo["start_time"]) . '0';
        }

        $haveRewardList = array();
        $jiuDetailList = Static_Data::getThreePointDetail($activityId);
        if(empty($jiuDetailList)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $playerThreePointInfo = $this->redis->getPlayerThreePointReward($activityId, $batchNo, $this->uid, array('rand_reward', 'unlock_reward', 'receive_reward', 'receive_score_reward', 'pos_list'));
        $playerRewardList = $playerThreePointInfo['rand_reward'] ?: array();
        $allHavePosRewardList = $playerThreePointInfo['unlock_reward'] ?: array();

        //可领取+已领取
        $receiveRewardList = $playerThreePointInfo['receive_reward'] ?: array();
        $receiveScoreRewardList = $playerThreePointInfo['receive_score_reward'] ?: array();
        $posList = $playerThreePointInfo['pos_list'] ?: array();

        //累积参与次数奖励
        $playerNum = count($allHavePosRewardList);
        if(!$playerRewardList){
            foreach($jiuDetailList as $detail){
                $rewardList = explode('|',$detail['reward_detail_id']);
                $randReward = mt_rand(0, count($rewardList)-1);
                $playerRewardList[$rewardList[$randReward]] = $detail['sort'];
            }
            $update['rand_reward'] = json_encode($playerRewardList);
            $update['create_time'] = tt_time();
        }
        foreach($playerRewardList as $rewardDetailId => $pos){
            $rewardInfo = Static_Data::getRewardDetailInfo($rewardDetailId);// 排名奖励
            $awardInfo = tt_get_view_rewards($rewardInfo['awards']);
            $awardInfo['is_receive'] = 0;
            if(isset($allHavePosRewardList[$rewardDetailId])){
                $awardInfo['is_receive'] = 1;
                //获取所选球员
                $playerPos = $posList[$allHavePosRewardList[$rewardDetailId]];

                $haveRewardList[] = array(
                    'pos' => $allHavePosRewardList[$rewardDetailId],
                    'player_pos' => !empty($playerPos) ? $playerPos : '',
                    'rew_info' => $awardInfo,
                    'reward_id' => $rewardDetailId
                );
            }
        }

        //发放未领取的奖励
        $exchangeResult = array();
        if($receiveRewardList){
            $hasChange = 0;
            foreach($receiveRewardList as $rewardId => $time){
                if($time == 1){
                    //修改奖励为已领取
                    $exchange = array();
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($rewardId);
                    tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
                    $exchangeResult = M('User_Player')->exchange($exchange);
                    $receiveRewardList[$rewardId] = tt_time();
                    $hasChange = 1;
                }
            }
            if(!empty($hasChange)) {
                $update['receive_reward'] = json_encode($receiveRewardList);
            }
        }

        if(!empty($update)) {
            $this->redis->setPlayerThreePointReward($activityId, $batchNo, $update, $this->uid, $this->playerExpireTime);
        }
        $scoreRewardList = Static_Data::getPointsRewardList(Constant_Param::POINT_REWARD_THREE_POINT);
        $pointsRewardList = array();
        foreach ($scoreRewardList as $id) {
            $scoreRewardInfo = Static_Data::getPointsRewardInfo($id);
            $rewardInfo = Static_Data::getRewardDetailInfo($scoreRewardInfo["reward_detail_id"]);// 排名奖励
            $scoreRewardInfo['reward_info'] = tt_get_view_rewards($rewardInfo['awards']);
            //is_receive 0未达成  1可领取 2已领取
            //获取玩家领取状态
            $scoreRewardInfo['is_receive'] = 0;
            if($playerNum >= $scoreRewardInfo['num']) {
                $scoreRewardInfo['is_receive'] = 1;
            }

            if(!empty($receiveScoreRewardList[$scoreRewardInfo['id']])) {
                $scoreRewardInfo['is_receive'] = 2;
            }
            $pointsRewardList[] = $scoreRewardInfo;
        }

        $data['have_awards'] = $haveRewardList;
        $data['image'] = C('HYPER.IMG_URL').$activityInfo['image'];
        $data['content'] = $activityInfo['content'];
        $data['is_reset'] = $isReset;
        $data['press_reward_list'] = $pointsRewardList;
        $data['open_num'] = $playerNum;
        $data['exchange'] = $exchangeResult;
        return $data;
    }

    /**
     * 获取奖励信息
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function getPlayerThreePointDetail($activityId){
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_THREE_POINT, 'reward_end_time');

        $extraConf = json_decode($activityInfo['arg'], true);
        if(empty($extraConf['price']) || !isset($extraConf['is_reset'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        //是否每日重置
        $isReset = $extraConf['is_reset'];
        if($isReset == 1){
            $batchNo = date('Ymd');
        } else{
            $batchNo = date('Ymd',$activityInfo["start_time"]) . '0';
        }

        $jiuDetailList = Static_Data::getThreePointDetail($activityId);
        if(empty($jiuDetailList)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $playerThreePointInfo = $this->redis->getPlayerThreePointReward($activityId, $batchNo, $this->uid, array('rand_reward', 'unlock_reward', 'receive_reward', 'receive_score_reward'));
        //玩家选择的奖励
        $playerRewardList = $playerThreePointInfo['rand_reward'] ?: array();
        //可领取+已领取
        $receiveRewardList = $playerThreePointInfo['receive_reward'] ?: array();

        $list = array();
        foreach($jiuDetailList as $sort => $detail){
            $rewardList = explode('|',$detail['reward_detail_id']);
            foreach($rewardList as $reward){
                $isReceive = $isSelect = 0;
                $rewardInfo = Static_Data::getRewardDetailInfo($reward);// 排名奖励
                $awardInfo = tt_get_view_rewards($rewardInfo['awards']);
                if(!empty($playerRewardList[$reward])){
                    $isSelect = 1;
                }
                if(!empty($receiveRewardList[$reward])){
                    $isReceive = 1;
                }

                $list[$sort][] = array(
                    'reward_id' => $reward,
                    'rew_info' => $awardInfo,
                    'is_receive' => $isReceive,
                    'is_select' => $isSelect
                );
            }
        }
        return $list;
    }

    /**
     * 九宫格玩家修改奖励内容
     * @param $info
     * @param $type 1 更换 2抽奖后更换
     * @return array[]
     */
    public function changePlayerThreePointReward($activityId, $info, $type){
        $this->addLock();
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_THREE_POINT, 'reward_end_time');

        $extraConf = json_decode($activityInfo['arg'], true);
        if(empty($extraConf['price']) || !isset($extraConf['is_reset'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        if($type == 2){
            if(count($info) > 1){
                E(Constant_Status::PARAM_ERROR);
            }
        }
        $isReset = $extraConf['is_reset'];
        if($isReset == 1){
            $batchNo = date('Ymd');
        } else{
            $batchNo = date('Ymd',$activityInfo["start_time"]) . '0';
        }
        $playerThreePointInfo = $this->redis->getPlayerThreePointReward($activityId, $batchNo, $this->uid, array('rand_reward', 'unlock_reward', 'receive_reward', 'receive_score_reward'));
        $playerRewardList = $playerThreePointInfo['rand_reward'];
        //所有获得的奖励ID
        $allHavePosRewardList = $playerThreePointInfo['unlock_reward'] ?: array();
        $allHaveRewardList = array_flip($allHavePosRewardList);
        //可领取+已领取
        $receiveRewardList = $playerThreePointInfo['receive_reward'] ?: array();

        $jiuDetailList = Static_Data::getThreePointDetail($activityId);
        //已抽过不能重新洗奖励
        $isChangeReward = $isReceiveReward = 0;
        $exchange = $exchangeResult = array();

        foreach($info as $allRewardList => $detail){
            $pos = $detail['pos'];
            $rewardId = $detail['reward_id'];
            $oldRewardId = $detail['old_reward_id'];
            $sort = $playerRewardList[$oldRewardId];
            $posRewardDetail = explode('|',$jiuDetailList[$sort-1]['reward_detail_id']);
            //验证奖励ID的有效性
            if(!in_array($rewardId,$posRewardDetail) || !in_array($oldRewardId,$posRewardDetail)){
                E(Constant_Status::PARAM_ERROR);
            }
            //是否已抽取过此奖励(列表更换奖励、并且此sort未获得过奖励)
            if($type == 1 && !empty($allHaveRewardList) && !empty($posRewardDetail)){
                $intersectArr = array_intersect($allHaveRewardList, $posRewardDetail);
                //已获得过奖励
                if (!empty($intersectArr)){
                    continue;
                }
            }

            if($oldRewardId != $rewardId){
                $isChangeReward = 1;
                //保存的获得时间-奖励idkey更换数据
                unset($playerRewardList[$oldRewardId]);
                $playerRewardList[$rewardId] = $sort;
            }
            if($type == 2){
                $rewardTime = $receiveRewardList[$oldRewardId];
                if($rewardTime == 1){
                    $isReceiveReward = 1;
                    unset($receiveRewardList[$oldRewardId]);
                    $receiveRewardList[$rewardId] = tt_time();
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($rewardId);
                    tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);

                    //保存的序号-奖励idkey更换数据
                    unset($allHavePosRewardList[$oldRewardId]);
                    $allHavePosRewardList[$rewardId] = $pos;
                }
            }
        }

        $data = array();
        if(!empty($isChangeReward)) {
            $data['rand_reward'] = json_encode($playerRewardList);
        }
        if(!empty($isReceiveReward)) {
            $data['unlock_reward'] = json_encode($allHavePosRewardList);
            $data['receive_reward'] = json_encode($receiveRewardList);
        }
        if(!empty($data)) {
            $data['update_time'] = tt_time();
            $this->redis->setPlayerThreePointReward($activityId, $batchNo, $data, $this->uid, $this->playerExpireTime);
        }
        if(!empty($exchange)) {
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

       
        return array(
            'exchange' => $exchangeResult,
        );
    }


    /**
     * 三分大赛
     * @param $pos
     * @param $playerPos //球员
     * @return array
     */
    public function setThreePointLottery($activityId, $pos, $playerPos){
        $this->addLock();
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_THREE_POINT, 'reward_end_time');

        $extraConf = json_decode($activityInfo['arg'], true);
        if(empty($extraConf['price']) || !isset($extraConf['is_reset']) || empty($extraConf["cost_type"])){
            E(Constant_Status::CONFIG_ERROR);
        }

        $isReset = $extraConf['is_reset'];
        if($isReset == 1){
            $batchNo = date('Ymd');
        } else{
            $batchNo = date('Ymd',$activityInfo["start_time"]) . '0';
        }

        $priceNum = explode('|', $extraConf['price']);
        $allNum = count($priceNum);
        if($pos > $allNum || $playerPos > $allNum){
            E(Constant_Status::PARAM_ERROR);
        }

        $playerThreePointInfo = $this->redis->getPlayerThreePointReward($activityId, $batchNo, $this->uid, array('rand_reward', 'unlock_reward', 'receive_reward', 'receive_score_reward', 'protect_list', 'pos_list'));
        $playerRewardList = $playerThreePointInfo['rand_reward'] ?: array();
        //所有获得的奖励ID
        $allHavePosRewardList = $playerThreePointInfo['unlock_reward'] ?: array();
        $allHaveRewardList = array_flip($allHavePosRewardList) ?: array();
        //可领取+已领取
        $receiveRewardList = $playerThreePointInfo['receive_reward'] ?: array();
        $protectList = $playerThreePointInfo['protect_list'] ?: array();
        $posList = $playerThreePointInfo['pos_list'] ?: array();

        //位置是否已经使用
        if(!empty($posList[$pos]) && $posList[$pos] == $playerPos){
            E(Constant_Status::ACTIVITY_THREE_POINT_POS_EXIST); //位置已抽取奖品
        }

        //位置是否存在
        if(!empty($allHaveRewardList[$pos])){
            E(Constant_Status::ACTIVITY_THREE_POINT_POS_EXIST); //位置已抽取奖品
        }

        //累积参与次数奖励
        $playerNum = count($allHavePosRewardList);
        if($playerNum >= $allNum){
            E(Constant_Status::ACTIVITY_THREE_POINT_GUESS_MAX); //奖品已抽完
        }

        $exchange = array();
        //扣资源
        $costType = $extraConf["cost_type"];
        $costNum = $priceNum[$playerNum];
        $costTypeField = Constant_HashMap::$resourceDes[$costType];

        $playerResource = Redis('Resource')->getById($this->uid, array($costTypeField));
        $hasTicket = (int)$playerResource[$costTypeField];

        $diamondRatio = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DIAMOND_RATIO, true);

        if($hasTicket < $costNum && !empty($diamondRatio[$costType])){
            //券不足，使用钻石抵扣
            M("User_Resource")->diamondDeduction($costType, $costNum, $exchange);
        }else{
            tt_cost_to_exchange(array(array($costType, 0, $costNum)), $exchange);
        }

        //活动统计
        M('Common_Tracer')->setArgs(array(4 => $activityId));
        $exchangeResult = M('User_Player')->exchange($exchange);
        //已获得的奖励的权重
        $jiuDetailList = Static_Data::getThreePointDetail($activityId);
        $newWeightsInfo = array();

        $playerRewardPosList = array_flip($playerRewardList);

        //已经随机过的位置
        $isRandPos = array();
        foreach ($allHaveRewardList as $sort => $rewardId) {
            $isRandPos[$playerRewardList[$rewardId]] = 1;
        }

        foreach($jiuDetailList as $sort => $detail){
            if(!empty($isRandPos[$sort+1])){
                continue;
            }
            $detail['reward_detail_id'] = $playerRewardPosList[$sort+1];

            if ($playerNum == $allNum - 1) {
                $newWeightsInfo[$detail['reward_detail_id']] = 1;
                break;
            } else {
                $weightsList = explode("|", $detail['weights']);
                $weights = $weightsList[$playerNum];
                $newWeightsInfo[$detail['reward_detail_id']] = $weights;
            }
        }
        //稀有保护信息
        $rareInfo = array();
        if($jiuDetailList[$playerNum]['rare_info'] && !empty($jiuDetailList[$playerNum]['rare_info'])){
            $rareInfo = $jiuDetailList[$playerNum]['rare_info'];
            $rareInfo = explode("|",$rareInfo);
        }
        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('vip'));
        //先看有没有保护
        $rareRewardList = array();
        if($rareInfo && $allNum - $playerNum > count($rareInfo)){
            foreach($rareInfo as $rare){
                $rareDetail = explode(":",$rare);
                $gear = current($rareDetail);
                $rareRewardList[$playerRewardPosList[$gear-1]] = array(
                    'num' => end($rareDetail),
                    'gear' => $gear,
                );
                $playerProtectionNum = $protectList[$gear] ?? 0;
                if($playerProtectionNum > 0){
                    $newWeightsInfo[$playerRewardPosList[$gear-1]] = 0;
                    continue;
                }
                $vip = $rareDetail[1];
                if($playerInfo['vip'] < $vip){
                    $newWeightsInfo[$playerRewardPosList[$gear-1]] = 0;
                }
            }
        }

        //抽奖
        $rewardId = tt_random_by_weight($newWeightsInfo);
        if($rewardId < 0){
            E(Constant_Status::CONFIG_ERROR);
        }

        //奖励颜色
        $sort = $playerRewardList[$rewardId];
        $rewardColor = $jiuDetailList[$sort-1]['color_type'];
        //如果是稀有奖励添加保护
        if($rareRewardList && isset($rareRewardList[$rewardId])){
            $protectList[$rareRewardList[$rewardId]['gear']] = $rareRewardList[$rewardId]['num'];
        } else{
            if($protectList) {
                foreach($protectList as $gear => $num){
                    if($num > 0){
                        $protectList[$gear] = $protectList[$gear] - 1;
                    }
                }
            }
        }

        $posList[$pos] = $playerPos;
        $data['pos_list'] = json_encode($posList);
        $allHavePosRewardList[$rewardId] = $pos;
        $data['unlock_reward'] = json_encode($allHavePosRewardList);
        $receiveRewardList[$rewardId] = 1;
        $data['receive_reward'] = json_encode($receiveRewardList);
        if(!empty($protectList)) {
            $data['protect_list'] = json_encode($protectList);
        }

        if(!empty($data)) {
            $data['update_time'] = tt_time();
            $this->redis->setPlayerThreePointReward($activityId, $batchNo, $data, $this->uid, $this->playerExpireTime);
        }

        //位置下的所有奖励信息
        $jiuDetail = explode('|',$jiuDetailList[$sort-1]['reward_detail_id']);
        $list = array(
            'reward_color' => $rewardColor,
        );
        foreach($jiuDetail as $rewardDetailId) {
            $rewardInfo = Static_Data::getRewardDetailInfo($rewardDetailId);// 排名奖励
            $awardInfo = tt_get_view_rewards($rewardInfo['awards']);
            $isReceive = $rewardId == $rewardDetailId ? 1 : 0;
            $list['reward_info'][] = array(
                'reward_id' => $rewardDetailId,
                'rew_info' => $awardInfo,
                'is_receive' => $isReceive
            );
        }

        
        return array(
            'list' => $list,
            'exchange' => $exchangeResult,
        );
    }

    /**
     * 领取进度奖励
     * @param $activityId
     * @param $scoreRewardId
     * @return int
     */
    public function receivePressReward($activityId, $pointsRewardId) {
        $this->addLock();
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_THREE_POINT, 'reward_end_time');

        $extraConf = json_decode($activityInfo['arg'], true);
        $pointsRewardInfo = Static_Data::getPointsRewardInfo($pointsRewardId);
        if(empty($pointsRewardInfo)) {
            E(Constant_Status::CONFIG_ERROR);
        }
        if($pointsRewardInfo['type'] != Constant_Param::POINT_REWARD_THREE_POINT) {
            E(Constant_Status::PARAM_ERROR);
        }

        $isReset = $extraConf['is_reset'];
        if($isReset == 1){
            $batchNo = date('Ymd');
        } else{
            $batchNo = date('Ymd',$activityInfo["start_time"]) . '0';
        }

        //获取领奖记录
        $hasReceived = $this->redis->getPlayerThreePointScoreReward($activityId, $activityInfo['batch_no'], $this->uid, $pointsRewardId);
        if(!empty($hasReceived)) {
            E(Constant_Status::REWARD_HAS_DRAW);
        }

        $playerThreePointInfo = $this->redis->getPlayerThreePointReward($activityId, $batchNo, $this->uid, array('rand_reward', 'unlock_reward', 'receive_reward', 'receive_score_reward', 'protect_list', 'pos_list'));
        //所有获得的奖励ID
        $allHavePosRewardList = $playerThreePointInfo['unlock_reward'] ?: array();
        //累积参与次数奖励
        $playerNum = count($allHavePosRewardList);

        if(empty($playerNum) || $playerNum < $pointsRewardInfo['num']) {
            E(Constant_Status::ACTIVITY_NOT_ENOUGH);
        }

        // 发奖励
        $exchange = array();
        $reward = Static_Data::getRewardDetailInfo($pointsRewardInfo["reward_detail_id"]);
        tt_reward_to_exchange($reward["awards"], $exchange);
        $exchangeResult = M("User_Player")->exchange($exchange);

        //添加领取奖励记录
        $this->redis->setPlayerThreePointScoreReward($activityId, $activityInfo['batch_no'], $this->uid, $pointsRewardId, array('create_time' => tt_time()), $this->playerExpireTime);

        //活动红点重置
//        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('points_id' => $pointsRewardId));
//        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);

        return array(
            'exchange' => $exchangeResult,
        );
    }

    /**
     * 九宫格或三分大赛活动进度奖励红点
     * @param $type
     * @return int
     */
    public function getJiuGongGeActivityRed($activityInfo, $type = 0) {
        if(empty($activityInfo)) {
            $activityInfo = Static_Data::getTypeActivityList($type);
        }
        $now = tt_time();
        $flag = 0;
        if (empty($activityInfo["state"])) {
            return $flag;
        } else if ($now < $activityInfo["reward_start_time"]) {
            return $flag;
        } else if ($now >= $activityInfo["reward_end_time"]) {
            return $flag;
        }
        $jiuInfo = Static_Data::getJiuGongGeInfo($activityInfo['id']);
        if(empty($jiuInfo)){
            return $flag;
        }

        $isReset = $jiuInfo['is_reset'];
        if($activityInfo['type'] != Constant_Param::ACTIVITY_NEW_JIU_GONG_GE) {
            $flag = 0;
        }
        $playerJiuGongGeKey = $this->playerNewJiuGongGeKey;
        $pressRewardKey = $this->playerNewJiuGongGePressRewardKey;

        if($isReset == 1){
            $startTime = date('Ymd');

        } else{
            $startTime = date('Ymd',$activityInfo["start_time"]) . '0';
        }

        $playerJiuKey = tt_create_rkey(array($playerJiuGongGeKey, $this->uid,$startTime));
        $num = $this->redis->zCard($playerJiuKey);
        //累积参与次数奖励
        $scoreRewardList = Static_Data::getScoreRankRewardList(Constant_Param::SCORE_RANK_REWARD_JIUGONGGE_TYPE);
        $receivedList = $this->getPlayerReceivedScoreReward($pressRewardKey, $this->uid, $startTime);
        foreach ($scoreRewardList as &$scoreRewardInfo) {
            //获取玩家领取状态
            if($num >= $scoreRewardInfo['score'] && empty($receivedList[$scoreRewardInfo['id']])) {
                $flag ++;
            }
        }

        return $flag;
    }
}
