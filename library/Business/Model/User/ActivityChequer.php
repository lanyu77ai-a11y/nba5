<?php
//球员集结活动
class Model_User_ActivityChequer extends Model_User_Base{
    private $redis;

    //榜单最大展示数量
    const MAX_RANK_NUM = 100;

    public function __construct(){
        parent::__construct();
        $this->redis = Redis('ActivityChequer');
    }

    /**
     * 首页
     * @param $activityId
     * @param int $round
     * @return array
     * @throws Exception
     */
    public function chequerIndex($activityId, $round = 0){
        $this->addLock();
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_CHEQUER){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        M("User_Activity")->checkValidServerActivity($activityInfo);
        $argList = json_decode($activityInfo['arg'], true);
        if(!isset($argList["add_score"])){
            E(Constant_Status::CONFIG_ERROR);
        }
        //0=老版本 1=新版本
        $chequerType = isset($argList["sub_type"])?$argList["sub_type"]:0;
        $roundAll = Static_Data::getActivityChequerRoundList($activityId);
        if(empty($roundAll)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $maxRound = count($roundAll);
        $playerActivityChequer = $this->redis->getPlayerActivityChequer($this->uid, $activityId);
        if(empty($playerActivityChequer)){
            $playerActivityChequer = array(
                'round'=>1,
            );
        }
        $playerCurrRound = !empty($playerActivityChequer['round'])?$playerActivityChequer['round']:1;
        if(empty($round)){
            $round = $playerCurrRound;
        }
        if(!tt_is_int($round) || $round <= 0 || $round > $maxRound){
            E(Constant_Status::PARAM_ERROR);
        }
        $detailList = Static_Data::getActivityChequerRoundDetail($activityId, $round);
        $roundDetailNum = count($detailList);
        if(empty($detailList)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $playerActivityChequerRound = $this->redis->getPlayerActivityChequerRound($this->uid, $activityId, $round, array('show_list', 'pass_time', 'select_reward_id'));
        if(empty($playerActivityChequerRound['select_reward_id'])){
            $playerActivityChequerRound['select_reward_id'] = 0;
        }
        $showList = $selectJackpotRewardList = array();
        //本轮剩余未解锁数量 || 通关大奖所在位置
        $leftNum = $jackPotNum = 0;
        $costType = $costNum = $isSuperJackpot = 0;
        for ($num = 1; $num <= $roundDetailNum; $num++){
            $tmp = array(
                'num'=>$num,
                'reward'=>array(),
            );
            if(!empty($detailList[$num]['is_jackpot'])){
                $costType = $detailList[$num]['cost_type'];
                $costNum = $detailList[$num]['cost_num'];
                //超级大奖
                if($detailList[$num]['is_jackpot'] == 2){
                    $isSuperJackpot = 1;
                }
                $jackRewardIds = explode('|', $detailList[$num]['reward_detail_id']);
                //默认第一个奖励： 直接保存
                if(empty($playerActivityChequerRound['select_reward_id'])){
                    $playerActivityChequerRound['select_reward_id'] = $jackRewardIds[0];
                    $this->redis->setPlayerActivityChequerRound($this->uid, $activityId, $round,  array('select_reward_id'=>$jackRewardIds[0]), $this->playerExpireTime);
                }
                foreach ($jackRewardIds as $jackRewardId){
                    $jackReward = Static_Data::getRewardDetailInfo($jackRewardId);
                    $selectJackpotRewardList[] = array(
                        'id'=>$jackRewardId,
                        'reward'=>tt_get_view_rewards($jackReward['awards']),
                        'is_select'=>$playerActivityChequerRound['select_reward_id']==$jackRewardId?1:0,
                    );
                }
            }
            //已解锁
            if(!empty($playerActivityChequerRound['show_list'][$num]) && !empty($detailList[$playerActivityChequerRound['show_list'][$num]])){
                $index = $playerActivityChequerRound['show_list'][$num];
                $rewardDetailId = $detailList[$index]['reward_detail_id'];
                //通关大奖
                if(!empty($detailList[$index]['is_jackpot'])){
                    if(empty($playerActivityChequerRound['select_reward_id'])){
                        E(Constant_Status::CONFIG_ERROR);
                    }
                    $rewardDetailId = $playerActivityChequerRound['select_reward_id'];
                }
                $reward = Static_Data::getRewardDetailInfo($rewardDetailId);
                $tmp['reward'] = tt_get_view_rewards($reward['awards']);
                if(!empty($detailList[$index]['is_jackpot']) && !empty($playerActivityChequerRound['pass_time'])){
                    $jackPotNum = $num;
                }
            }else{
                $leftNum ++;
            }
            $showList[] = $tmp;
        }
        if(empty($costType) || empty($costNum)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $nextFlag = 0;
        //本轮已全部解锁，前往下一轮红点
        if(empty($leftNum) && !empty($roundAll[$playerCurrRound + 1])){
            $nextFlag = 1;
        }
        $showActivity = array();
        foreach (array('id','start_time','end_time','title','type', 'image_bg', 'image','content') as $field){
            $showActivity[$field] = $activityInfo[$field];
        }
        $showActivity['sub_type'] = $chequerType;
        $exchangeResult = array();
        //首次免费赠送资源
        if(isset($argList["free_reward_type"]) && !empty($argList['free_reward_num']) && empty($playerActivityChequer['free_reward_time'])){
            $exchange = array();
            tt_reward_to_exchange(array(array($argList["free_reward_type"] , $argList["free_reward_item_id"] , $argList['free_reward_num'])), $exchange);
            $exchangeResult = M('User_Player')->exchange($exchange);
            $this->redis->setPlayerActivityChequer($this->uid, $activityId, array('free_reward_time'=>$nowTime), $this->playerExpireTime);
        }

        $result = array(
            'activity_info'=>$showActivity,
            'list'=>$showList,
            //玩家当前层数
            'player_curr_round'=>$playerCurrRound,
            'left_num'=>$leftNum,
            //通关&&大奖所在位置
            'round_pass'=>$jackPotNum,
            'cost_type'=>$costType,
            'cost_num'=>$costNum,
            'gift_activity_id'=>!empty($argList['gift_activity_id'])?$argList['gift_activity_id']:0,
            'gift_type'=>!empty($argList['gift_type'])?$argList['gift_type']:0,
            //是否可以前往下一轮红点
            'next_flag'=>$nextFlag,
            'exchange' => $exchangeResult,
            'is_select_reward'=>!empty($playerActivityChequerRound['select_reward_id'])?1:0,
            //本轮可选大奖
            'jackpot_list'=>$selectJackpotRewardList,
            //'is_super_jackpot'=>$isSuperJackpot,
        );
        $activityGroup = 0;
        $result['detail_flag'] = M("User_Activity")->getActivityFlag($activityId, $activityGroup, 0);
        $result['progress_flag'] = $this->chequerProgress($activityId, 1);
        M('User_Activity')->getGiftTimeLimitArg($activityInfo, $result);
        return $result;
    }

    /**
     * 选择本轮大奖
     * @param $activityId
     * @param $selectId
     * @return array
     * @throws Exception
     */
    public function selectJackpot($activityId, $selectId){
        $this->addLock();
        if(!tt_is_int($selectId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $selectReward = Static_Data::getRewardDetailInfo($selectId);
        if(empty($selectReward)){
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_CHEQUER){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        M("User_Activity")->checkValidServerActivity($activityInfo);
        $roundAll = Static_Data::getActivityChequerRoundList($activityId);
        if(empty($roundAll)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $maxRound = count($roundAll);
        $playerActivityChequer = $this->redis->getPlayerActivityChequer($this->uid, $activityId);
        if(empty($playerActivityChequer)){
            $playerActivityChequer = array(
                'round'=>1,
            );
        }
        //只能选择当前轮次
        $playerCurrRound = !empty($playerActivityChequer['round'])?$playerActivityChequer['round']:1;
        if(!tt_is_int($playerCurrRound) || $playerCurrRound <= 0 || $playerCurrRound > $maxRound){
            E(Constant_Status::PARAM_ERROR);
        }
        $detailList = Static_Data::getActivityChequerRoundDetail($activityId, $playerCurrRound);
        if(empty($detailList)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $playerActivityChequerRound = $this->redis->getPlayerActivityChequerRound($this->uid, $activityId, $playerCurrRound, array('show_list', 'pass_time', 'select_reward_id'));
        //本轮已集结完毕
        if(!empty($playerActivityChequerRound['pass_time'])){
            E(Constant_Status::ACTIVITY_CHEQUER_MAX);
        }
        foreach($detailList as $index =>$indexRow){
            if(!empty($indexRow['is_jackpot'])){
                $jackRewardIds = explode('|', $indexRow['reward_detail_id']);
                //只有一个大奖 不用选(此处为了兼容前端bug)
                if(count($jackRewardIds) == 1){
                    return array();
                }
                //只有一个大奖就不用选
                if(empty($jackRewardIds) || count($jackRewardIds) < 2 ||  !in_array($selectId, $jackRewardIds)){
                    E(Constant_Status::PARAM_ERROR);
                }
                //保存大奖id
                $this->redis->setPlayerActivityChequerRound($this->uid, $activityId, $playerCurrRound,  array('select_reward_id'=>$selectId), $this->playerExpireTime);
                break;
            }
        }
        $result = array(
            'id'=>$selectId,
        );
        return $result;
    }

    /**
     * 球员集结活动-每一轮奖励
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function chequerRoundList($activityId){
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_CHEQUER){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        M("User_Activity")->checkValidServerActivity($activityInfo);
        $argList = json_decode($activityInfo['arg'], true);
        if(!isset($argList["add_score"])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $roundAll = Static_Data::getActivityChequerRoundList($activityId);
        if(empty($roundAll)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $allRoundList = array();
        foreach ($roundAll as $rowRound => $roundJackpot){
            $jackpotRewards = explode('|', $roundJackpot['reward_detail_id']);
            if(count($jackpotRewards) == 1){
                $rewardDetailId = $jackpotRewards[0];
            }else{
                $playerActivityChequerRound = $this->redis->getPlayerActivityChequerRound($this->uid, $activityId, $rowRound, array('select_reward_id'));
                if(!empty($playerActivityChequerRound['select_reward_id'])){
                    $rewardDetailId = $playerActivityChequerRound['select_reward_id'];
                }else{
                    $rewardDetailId = $jackpotRewards[0];
                }
            }
            if(empty($rewardDetailId)){
                E(Constant_Status::CONFIG_ERROR);
            }
            $jackReward = Static_Data::getRewardDetailInfo($rewardDetailId);
            $rewardInfo = tt_get_view_rewards($jackReward['awards']);
            $allRoundList[$rowRound] = array(
                'reward'=>$rewardInfo,
                'jackpot'=>$roundJackpot['is_jackpot'],
                'cost_type'=>$roundJackpot['cost_type'],
                'cost_num'=>$roundJackpot['cost_num'],
            );
        }
        $result = array(
            'round_list'=>$allRoundList,
        );
        return $result;
    }

    /**
     * 解锁单个格子
     * @param $activityId
     * @param $round
     * @param $num
     * @return array
     * @throws Exception
     */
    public function chequerUnlock($activityId, $round, $num){
        if(!tt_is_int($round) || !tt_is_int($num)){
            E(Constant_Status::PARAM_ERROR);
        }
        $this->addLock();
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_CHEQUER){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        M("User_Activity")->checkValidServerActivity($activityInfo);
        $roundAll = Static_Data::getActivityChequerRoundList($activityId);
        if(empty($roundAll[$round])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $argList = json_decode($activityInfo['arg'], true);
        if(!isset($argList["add_score"])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $playerActivityChequer = $this->redis->getPlayerActivityChequer($this->uid, $activityId);
        if(empty($playerActivityChequer)){
            $playerActivityChequer = array(
                'round'=>1,
                'score'=>0,
            );
        }
        $playerCurrRound = !empty($playerActivityChequer['round'])?$playerActivityChequer['round']:1;
        //检查上一轮是否通关
        if($round > $playerCurrRound){
            E(Constant_Status::ACTIVITY_CHEQUER_NOT_PASS);
        }
        $detailList = Static_Data::getActivityChequerRoundDetail($activityId, $round);
        if(empty($detailList)){
            E(Constant_Status::PARAM_ERROR);
        }
        $detailcount = count($detailList);
        //本轮最大格子数量
        if(!tt_is_int($num) || $num <= 0 || $num > $detailcount){
            E(Constant_Status::PARAM_ERROR);
        }
        $playerActivityChequerRound = $this->redis->getPlayerActivityChequerRound($this->uid, $activityId, $round, array('show_list', 'pass_time', 'select_reward_id'));

        //本轮剩余未解锁
        $unlockIndexList = $jackRewardIds = array();
        //num=>index
        $showList = $playerActivityChequerRound['show_list'];
        //index=>num
        $indexShowList = array_flip($showList);
        $costType = $costNum = 0;
        foreach($detailList as $index =>$indexRow){
            if(!empty($indexRow['is_jackpot'])){
                $costType = $indexRow['cost_type'];
                $costNum = $indexRow['cost_num'];

                $jackRewardIds = explode('|', $indexRow['reward_detail_id']);
                //默认选择第一个奖励，直接保存
                if(empty($playerActivityChequerRound['select_reward_id'])){
                    $playerActivityChequerRound['select_reward_id'] = $jackRewardIds[0];
                    $this->redis->setPlayerActivityChequerRound($this->uid, $activityId, $round,  array('select_reward_id'=>$jackRewardIds[0]), $this->playerExpireTime);
                }
            }
            //未解锁
            if(empty($indexShowList[$index])){
                $unlockIndexList[$index] = $indexRow['weight'];
            }
        }
        //请先选择本轮奖励
        if(empty($playerActivityChequerRound['select_reward_id'])){
            E(Constant_Status::ACTIVITY_CHEQUER_EMPTY_REWARD);
        }
        if(empty($costType) || empty($costNum)){
            E(Constant_Status::CONFIG_ERROR);
        }
        //全部解锁
        if(empty($unlockIndexList)){
            E(Constant_Status::ACTIVITY_CHEQUER_MAX);
        }
        $indexIdx = tt_random_by_weight($unlockIndexList);
        if(empty($indexIdx) || $indexIdx <= 0 || empty($detailList[$indexIdx]['reward_detail_id'])){
            E(Constant_Status::ACTIVITY_CHEQUER_FAIL);
        }
        $exchange = array();
        $rewardDetailId = $detailList[$indexIdx]['reward_detail_id'];
        //大奖
        if(!empty($detailList[$indexIdx]['is_jackpot'])){
            $rewardDetailId = $playerActivityChequerRound['select_reward_id'];
            //不在大奖奖励id范围内
            if(empty($rewardDetailId) || !in_array($rewardDetailId, $jackRewardIds)){
                E(Constant_Status::ACTIVITY_CHEQUER_FAIL);
            }
        }
        $rewardInfo = Static_Data::getRewardDetailInfo($rewardDetailId);
        if(empty($rewardInfo)){
            E(Constant_Status::ACTIVITY_CHEQUER_FAIL);
        }
        tt_reward_to_exchange($rewardInfo['awards'], $exchange);
        //扣资源
        tt_cost_to_exchange(array(array($costType , 0 , $costNum)), $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        $showList[$num] = $indexIdx;
        $updatRoundArr = array(
            'show_list'=>json_encode($showList),
        );
        //大奖，本轮通关
        if(!empty($detailList[$indexIdx]['is_jackpot'])){
            $updatRoundArr['pass_time'] = $nowTime;
        }
        $this->redis->setPlayerActivityChequerRound($this->uid, $activityId, $round,  $updatRoundArr, $this->playerExpireTime);
        $activityExpireTime = $activityInfo['reward_end_time'] + 86400 * 7;
        $this->addPlayerUnlockTimes($playerActivityChequer, $activityId, $argList["add_score"], $nowTime, $activityExpireTime, 1, $costNum);
        //活动红点重置
        M('User_Activity')->triggerFlag($activityInfo['type'], $activityInfo['id'], $activityInfo['pid'], $activityInfo['group']);
        $result = array(
            'exchange' => $exchangeResult,
            'is_pass'  => !empty($detailList[$indexIdx]['is_jackpot'])?$detailList[$indexIdx]['is_jackpot']:0,
        );
        return $result;
    }

    /**
     * 一键解锁本轮剩余格子
     * @param $activityId
     * @param $round
     * @return array
     * @throws Exception
     */
    public function chequerOnekeyUnlock($activityId, $round){
        if(!tt_is_int($round) || !tt_is_int($activityId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $this->addLock();
        $nowTime = tt_time();
        $activityInfo =  Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_CHEQUER){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        M("User_Activity")->checkValidServerActivity($activityInfo);
        $roundAll = Static_Data::getActivityChequerRoundList($activityId);
        if(empty($roundAll[$round])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $argList = json_decode($activityInfo['arg'], true);
        if(!isset($argList["add_score"])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $playerActivityChequer = $this->redis->getPlayerActivityChequer($this->uid, $activityId);
        if(empty($playerActivityChequer)){
            $playerActivityChequer = array(
                'round'=>1,
                'score'=>0,
            );
        }
        $playerCurrRound = !empty($playerActivityChequer['round'])?$playerActivityChequer['round']:1;
        $detailList = Static_Data::getActivityChequerRoundDetail($activityId, $round);
        if(empty($detailList)){
            E(Constant_Status::PARAM_ERROR);
        }
        //检查上一轮是否通关
        if($round > $playerCurrRound){
            E(Constant_Status::ACTIVITY_CHEQUER_NOT_PASS);
        }
        $detailCount = count($detailList);
        $playerActivityChequerRound = $this->redis->getPlayerActivityChequerRound($this->uid, $activityId, $round, array('show_list', 'pass_time', 'select_reward_id'));
        //本轮剩余未解锁
        $unlockIndexList = array();
        //num=>index
        $showList = $playerActivityChequerRound['show_list'];
        $leftNum = $detailCount - count($showList);
        if($leftNum <= 0){
            E(Constant_Status::ACTIVITY_CHEQUER_MAX);
        }
        //index=>num
        $indexShowList = array_flip($showList);
        $exchange = $updatRoundArr = array();
        $ableNum = 0;
        $costType = $costNum = $isPass = 0;
        $jackReward = $jackRewardIds = array();
        foreach ($detailList as $index =>$indexRow){
            $indexRewardId = $indexRow['reward_detail_id'];
            if(!empty($indexRow['is_jackpot'])){
                $costType = $indexRow['cost_type'];
                $costNum = $indexRow['cost_num'];
                $jackRewardIds = explode('|', $indexRow['reward_detail_id']);
                //默认选择第一个奖励，直接保存
                if(empty($playerActivityChequerRound['select_reward_id'])){
                    $playerActivityChequerRound['select_reward_id'] = $jackRewardIds[0];
                    $this->redis->setPlayerActivityChequerRound($this->uid, $activityId, $round,  array('select_reward_id'=>$jackRewardIds[0]), $this->playerExpireTime);
                }
                if(empty($playerActivityChequerRound['select_reward_id'])){
                    E(Constant_Status::ACTIVITY_CHEQUER_EMPTY_REWARD);
                }
                $indexRewardId = $playerActivityChequerRound['select_reward_id'];
            }
            //未解锁
            if(empty($indexShowList[$index])){
                $isAble = 0;
                for ($checkNum =1;$checkNum<= $detailCount;$checkNum++){
                    if(empty($showList[$checkNum])){
                        $showList[$checkNum] = $index;
                        $unlockIndexList[$index] = $checkNum;
                        $isAble = 1;
                        //大奖，本轮通关
                        if(!empty($indexRow['is_jackpot'])){
                            $updatRoundArr['pass_time'] = $nowTime;
                            $isPass = $indexRow['is_jackpot'];
                        }
                        break;
                    }
                }
                if($isAble){
                    $ableNum ++;
                    $rewardInfo = Static_Data::getRewardDetailInfo($indexRewardId);
                    tt_reward_to_exchange($rewardInfo['awards'], $exchange);
                    if(!empty($indexRow['is_jackpot'])){
                        $jackReward = $rewardInfo['awards'][0];
                    }
                }
            }
        }
        if(empty($costType) || empty($costNum)){
            E(Constant_Status::CONFIG_ERROR);
        }
        //全部解锁
        $unlockTimes = count($unlockIndexList);
        if(empty($unlockIndexList) || empty($unlockTimes) || $unlockTimes != $leftNum || $ableNum != $leftNum){
            E(Constant_Status::ACTIVITY_CHEQUER_PASS);
        }
        //全部集结消耗
	    //正常消耗数量=剩余未抽取数量*单次抽取消耗
	   //折扣消耗数量=正常消耗数量-1*单次抽取消耗
	   //如折扣消耗数量＜单次抽取消耗，则=单次抽取消耗
        $oneKeyAllCost = $costNum * $unlockTimes;
        $oneKeyCost = $oneKeyAllCost - 1* $costNum;
        if($oneKeyCost < $costNum){
            $oneKeyCost = $costNum;
        }
        tt_cost_to_exchange(array(array($costType , 0 , $oneKeyCost)), $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        $updatRoundArr['show_list'] = json_encode($showList);
        $this->redis->setPlayerActivityChequerRound($this->uid, $activityId, $round,  $updatRoundArr, $this->playerExpireTime);
        $activityExpireTime = $activityInfo['reward_end_time'] + 86400 * 7;
        $this->addPlayerUnlockTimes($playerActivityChequer, $activityId, $argList["add_score"], $nowTime, $activityExpireTime, $unlockTimes,$oneKeyCost);
        $passNum = -1;
        foreach ($exchangeResult['reward_list'] as $rewardIndex =>$rewardRow){
            if(!empty($jackReward) &&  $rewardRow['award_type'] == $jackReward[0] && $rewardRow['award_type_id'] == $jackReward[1]){
                $passNum = $rewardIndex;
                break;
            }
        }
        //活动红点重置
        M('User_Activity')->triggerFlag($activityInfo['type'], $activityInfo['id'], $activityInfo['pid'], $activityInfo['group']);
        $result = array(
            'exchange' => $exchangeResult,
            'is_pass'  => $isPass,
        );
        if($passNum >= 0){
            $result['pass_num']  = $passNum;
        }
        return $result;
    }

    //玩家解锁次数++
    private function addPlayerUnlockTimes($playerChequer, $activityId, $singleScore, $nowTime, $activityExpireTime, $unlockTimes , $costNum){
        //集结次数++
        $this->redis->hincrPlayerActivityChequerScore($this->uid, $activityId, $unlockTimes, 'num');
        //1消耗=X积分
        $addScore =  !empty($singleScore)?$costNum*$singleScore: $singleScore;
        //集结积分排行榜++
        if($addScore){
            $this->redis->hincrPlayerActivityChequerScore($this->uid, $activityId, $addScore, 'score');
            $playerScore = !empty($playerChequer['score'])?$playerChequer['score']:0;
            $newScore = $playerScore + $addScore;
            //积分一样 按最后一次集结时间正序
            $sortTime = tt_rank_decimal($nowTime);
            $newScore = $newScore + $sortTime;
            $this->redis->addActivityChequerScore($this->uid, $newScore, $activityId, $this->serverId, $activityExpireTime);
        }
        //最后一次集结时间
        $updatArr = array(
            'last_time'=>$nowTime,
        );
        $this->redis->setPlayerActivityChequer($this->uid, $activityId, $updatArr, $this->playerExpireTime);
    }

    /**
     * 前往下一轮
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public  function chequerNextRound($activityId){
        $this->addLock();
        $nowTime = tt_time();
        $activityInfo =  Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_CHEQUER){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $roundAll = Static_Data::getActivityChequerRoundList($activityId);
        if(empty($roundAll)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $playerActivityChequer = $this->redis->getPlayerActivityChequer($this->uid, $activityId);
        $playerCurrRound = !empty($playerActivityChequer['round'])?$playerActivityChequer['round']:1;
        $currDetailList = Static_Data::getActivityChequerRoundDetail($activityId, $playerCurrRound);
        if(empty($currDetailList)){
            E(Constant_Status::PARAM_ERROR);
        }
        $playerActivityChequerRound = $this->redis->getPlayerActivityChequerRound($this->uid, $activityId, $playerCurrRound, array('show_list', 'pass_time'));
        //当前轮数未通关
        if(empty($playerActivityChequerRound['pass_time'])){
            E(Constant_Status::ACTIVITY_CHEQUER_NOT_PASS);
        }
        //num=>index
        $showList = $playerActivityChequerRound['show_list'];
        //index=>num
        $indexShowList = array_flip($showList);
        foreach ($currDetailList as $index => $indexRow){
            if(!empty($indexRow['is_jackpot']) && empty($indexShowList[$index])){
                E(Constant_Status::ACTIVITY_CHEQUER_NOT_PASS);
            }
        }
        $nextRound = $playerCurrRound +1;
        $detailList = Static_Data::getActivityChequerRoundDetail($activityId, $nextRound);
        if(empty($detailList) || empty($roundAll[$nextRound])){
            E(Constant_Status::ACTIVITY_CHEQUER_MAX);
        }

        foreach($detailList as $index =>$indexRow){
            if(!empty($indexRow['is_jackpot'])){
                $jackRewardIds = explode('|', $indexRow['reward_detail_id']);
                //默认选择第一个奖励，直接保存
                $this->redis->setPlayerActivityChequerRound($this->uid, $activityId, $nextRound,  array('select_reward_id'=>$jackRewardIds[0]), $this->playerExpireTime);
                break;
            }
        }
        $this->redis->setPlayerActivityChequer($this->uid, $activityId, array('round'=>$nextRound), $this->playerExpireTime);
        //活动红点重置
        M('User_Activity')->triggerFlag($activityInfo['type'], $activityInfo['id'], $activityInfo['pid'], $activityInfo['group']);
        $result = array(
            'round'=>$nextRound,
        );
        return $result;
    }

    /**
     * 本轮奖励预览
     * @param $activityId
     * @param $round
     * @return array
     * @throws Exception
     */
    public function chequerRoundRewardList($activityId, $round){
        $nowTime = tt_time();
        $activityInfo =  Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_CHEQUER){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $roundAll = Static_Data::getActivityChequerRoundList($activityId);
        if(empty($roundAll[$round])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $roundList = Static_Data::getActivityChequerRoundDetail($activityId, $round);
        if(empty($roundList)){
            E(Constant_Status::PARAM_ERROR);
        }
        $playerActivityChequerRound = $this->redis->getPlayerActivityChequerRound($this->uid, $activityId, $round, array('show_list', 'pass_time', 'select_reward_id'));

        $allWeight = $jackPotWeight = 0;
        $rewardList = $jackPotReward = array();
        foreach ($roundList as $index =>$indexRow){
            $allWeight += $indexRow['weight'];
            if(!empty($indexRow['is_jackpot'])){
                $jackRewardIds = explode('|', $indexRow['reward_detail_id']);
                //默认选择第一个奖励
                if(empty($playerActivityChequerRound['select_reward_id'])){
                    $playerActivityChequerRound['select_reward_id'] = $jackRewardIds[0];
                    $this->redis->setPlayerActivityChequerRound($this->uid, $activityId, $round,  array('select_reward_id'=>$jackRewardIds[0]), $this->playerExpireTime);
                }
                $indexRewardId = $playerActivityChequerRound['select_reward_id'];
            }else{
                $indexRewardId = $indexRow['reward_detail_id'];
            }
            $rewardInfo = array();
            if($indexRewardId){
                $reward = Static_Data::getRewardDetailInfo($indexRewardId);
                $rewardInfo = tt_get_view_rewards($reward['awards']);
            }
            if(!empty($indexRow['is_jackpot'])){
                $jackPotReward = $rewardInfo;
                $jackPotWeight = $indexRow['weight'];
            }else{
                $rewardList[] = $rewardInfo;
            }
        }
        $result = array(
            'all_weight'=>$allWeight,
            'jackpot_weight'=>$jackPotWeight,
            'jackpot_reward'=>$jackPotReward,
            'other_reward'=>$rewardList,
        );
        return $result;
    }

    /**
     * 集结积分排名，积分一样按时间排序
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function chequerRankList($activityId, $pageCount, $lastIndexRank = 0){
        $nowTime = tt_time();
        $activityInfo =  Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_CHEQUER){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_ACTIVITY_CHEQUER_SCORE, $activityId);
        if(empty($staticRankRewardList) ) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $scoreLimits = array();
        $maxRank = $rankMinScore = 0;
        foreach ($staticRankRewardList as $rankReward) {
            $message = Static_Data::getMessageById($rankReward['message_id']);
            $rewardDetail = Static_Data::getRewardDetailInfo($message['reward_detail_id']);
            if($rankReward['max_rank'] > $maxRank) {
                $maxRank = $rankReward['max_rank'];
            }
            if(!$rankMinScore || $rankReward['limit_num'] < $rankMinScore){
                $rankMinScore = $rankReward['limit_num'];
            }
            for($i = $rankReward['min_rank']; $i <= $rankReward['max_rank']; $i++) {
                $rankRewardList[$i] = ['rewards' => $rewardDetail, 'message_id'=>$rankReward['message_id']];
                if(empty($scoreLimits[$i]) && !empty($rankReward['limit_num'])) {
                    $scoreLimits[$i] = $rankReward['limit_num'];
                }
            }
        }
        if(empty($maxRank)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $backupList = $rankList = $this->redis->getActivityChequerScoreList($activityId,  $this->serverId,0, $maxRank -1, true);
        $list = $rankPlayerList = $playerRankList = [];
        $playerRank = 0;
        $isLastPage = 1;
        $lastRank = 0;
        foreach ($rankRewardList as $rank => $rankReward) {
            $intScore = $scoreLimits[$rank] ;
            $minScore = $scoreLimits[$rank];
            $currentScore = $rankList ? (int)current($rankList) : 0;
            if($currentScore >= $minScore) {
                foreach ($rankList as $playerStr => $score) {
                    $playerRankList[$playerStr] = $rank;
                    $rankPlayerList[$rank] = $playerStr;
                    unset($rankList[$playerStr]);
                    if($playerStr == $this->uid){
                        $playerRank = $rank;
                    }
                    break;
                }
            }
            if($rank <= $lastIndexRank){
                continue;
            }
            if(count($list) < $pageCount){
                $list[] = [
                    'score' => $intScore,
                    'rank' => $rank,
                ];
                $lastRank = $rank;
            }else{
                $isLastPage = 0;
            }
        }
        foreach ($list as &$item) {
            $itemPlayerInfo = [];
            if (!empty($rankPlayerList[$item['rank']])) {
                $playerId = $rankPlayerList[$item['rank']];
                //玩家信息列表
                $playerChequer = $this->redis->getPlayerActivityChequer($playerId, $activityId);
                $itemPlayerInfo = M('User_Fight')->showPlayerInfo($playerId, Model_User_Lineup::LINEUP_TYPE_SEASON);
                $itemPlayerInfo['rank'] = $item['rank'];
                $itemPlayerInfo['is_self'] = 0;
                $itemPlayerScore = !empty($playerChequer['score'])?$playerChequer['score']:0;
                //玩家数据过期，取排行榜数据
                if(empty($itemPlayerScore)){
                    $itemPlayerScore = !empty($backupList[$playerId])?(int)$backupList[$playerId]:0;
                }
                $itemPlayerInfo['activity_score'] = $itemPlayerScore;
                if($playerId == $this->uid){
                    $playerRank = $item['rank'];
                    $itemPlayerInfo['is_self'] = 1;
                }
            }
            $item['player_info'] = $itemPlayerInfo;
        }
        $myChequer = $this->redis->getPlayerActivityChequer($this->uid, $activityId);
        $showActivity = array();
        foreach (array('id','start_time','end_time','title','type') as $field){
            $showActivity[$field] = $activityInfo[$field];
        }
        $result = array(
            'min_score'=>$rankMinScore,
            'rank_list'=>$list,
            'rank_num'=>$maxRank,
            'activity_info'=>$showActivity,
            'last_index_id'=>$lastRank,
            'is_last_page'=>$isLastPage,
            'my'=>array(
                'activity_score'=>!empty($myChequer['score'])?$myChequer['score']:0,
                'rank'=>$playerRank,
                'player_info'=> M('User_Fight')->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON),
            ),
        );
        return $result;
    }

    /**
     * 排名奖励列表
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function chequerRankReward($activityId){
        $nowTime = tt_time();
        $activityInfo =  Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_CHEQUER){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_ACTIVITY_CHEQUER_SCORE, $activityId);
        if(empty($staticRankRewardList) ) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $list = array();
        foreach ($staticRankRewardList as $minRank =>$info){
            $message = Static_Data::getMessageById($info['message_id']);
            $rewardDetail = Static_Data::getRewardDetailInfo($message['reward_detail_id']);
            $list[] = array(
                'min_rank'=>$info['min_rank'],
                'max_rank'=>$info['max_rank'],
                'limit_num'=>$info['limit_num'],
                'reward_list' => tt_get_view_rewards($rewardDetail['awards']),
            );
        }
        $result = array(
            'list'=>$list,
        );
        return $result;
    }

    /**
     * 挑战任务列表
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function chequerProgress($activityId, $flag = 0){
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            if($flag){
                return 0;
            }
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_CHEQUER){
            if($flag){
                return 0;
            }
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $playerActivityChequer = $this->redis->getPlayerActivityChequer($this->uid, $activityId);
        //玩家集结次数
        $playerNum = !empty($playerActivityChequer['num'])?$playerActivityChequer['num']:0;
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
                    $detailInfo['reward_time'] = !empty($playerActivityChequer['progress_list'][$id])?$playerActivityChequer['progress_list'][$id]:0;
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
    public function chequerRewardProgress($id){
        $this->addLock();
        $detailInfo = Static_Data::activityAchievementProgressById($id);
        if(empty($detailInfo['state']) || empty($detailInfo['activity_id'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        $activityId = $detailInfo['activity_id'];
        $activityInfo =  Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_CHEQUER){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $argList = json_decode($activityInfo['arg'], true);
        if(empty($argList["add_score"])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $playerActivityChequer = $this->redis->getPlayerActivityChequer($this->uid, $activityId);
        //玩家集结次数
        $playerNum = !empty($playerActivityChequer['num'])?$playerActivityChequer['num']:0;
        //次数不足
        if(empty($playerNum) || $playerNum < $detailInfo['need_num']){
            E(Constant_Status::ACTIVITY_NOT_ENOUGH);
        }
        //已领奖
        if(!empty($playerActivityChequer['progress_list'][$id])){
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
        $playerActivityChequer['progress_list'][$id] = $playerNum;
        $this->redis->setPlayerActivityChequer($this->uid, $activityId, array('progress_list'=>json_encode($playerActivityChequer['progress_list'])), $this->playerExpireTime);
        //活动红点重置
        M('User_Activity')->triggerFlag($activityInfo['type'], $activityInfo['id'], $activityInfo['pid'], $activityInfo['group']);
        $result = array(
            'player_num'=>$playerNum,
            'exchange' => $exchangeResult,
        );
        return $result;
    }

    /**
     * 结算球员集结活动并发奖
     */
    public function cronFinishActivityChequer(){
        $openServerList = Static_Data::getOpenServerList();
        if(empty($openServerList)){
            return false;
        }
        $result = array();
        $nowTime = tt_time();
        foreach ($openServerList as $openServer){
            $serverId = $openServer['id'];
            $chequerActivityList = Static_Data::getTypeLastFinishActivity($serverId, Constant_Param::ACTIVITY_CHEQUER);
            if(empty($chequerActivityList)){
                continue;
            }
            foreach ($chequerActivityList as $activityRow){
                $activityInfo =  Static_Data::getServerActivityInfo($serverId, $activityRow['id']);
                if(empty($activityInfo['state']) || $activityInfo['type'] != Constant_Param::ACTIVITY_CHEQUER){
                    continue;
                }
                //活动未结束
                if($nowTime < $activityInfo['end_time']){
                    continue;
                }
                //结束超3天不再结算
                if($nowTime > $activityInfo['end_time'] + 86400 * 3){
                    continue;
                }
                $this->redis->triggerFinishActivityChequer($activityInfo['id'], $serverId);
                $result[$activityRow['id']][$serverId] = $serverId;
                Redis()->commitMulti();
            }
        }
        return $result;
    }

    /**
     * 结算球员集结活动
     * @param $activityId
     * @param $serverId
     * @return bool
     * @throws Exception
     */
    public function queueFinishActivityChequer($activityId, $serverId){
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($serverId, $activityId);
        if(empty($activityInfo['state']) || $activityInfo['type'] != Constant_Param::ACTIVITY_CHEQUER){
            return false;
        }
        if($nowTime < $activityInfo['end_time']){
            return false;
        }
        if($nowTime > $activityInfo['end_time'] + 86400 * 7){
            return false;
        }
        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_ACTIVITY_CHEQUER_SCORE, $activityId);
        if(empty($staticRankRewardList) ) {
            return false;
        }
        $scoreLimits = array();
        $maxRank = 0;
        foreach ($staticRankRewardList as $rankReward) {
            $message = Static_Data::getMessageById($rankReward['message_id']);
            $rewardDetail = Static_Data::getRewardDetailInfo($message['reward_detail_id']);
            if($rankReward['max_rank'] > $maxRank) {
                $maxRank = $rankReward['max_rank'];
            }
            for($i = $rankReward['min_rank']; $i <= $rankReward['max_rank']; $i++) {
                $rankRewardList[$i] = ['rewards' => $rewardDetail, 'message_id'=>$rankReward['message_id']];
                if(empty($scoreLimits[$i]) && !empty($rankReward['limit_num'])) {
                    $scoreLimits[$i] = $rankReward['limit_num'];
                }
            }
        }
        if(empty($maxRank) || empty($rankRewardList)){
            return false;
        }
        $rankList = $this->redis->getActivityChequerScoreList($activityId,  $serverId, 0, $maxRank -1, true);
        if(empty($rankList)){
            return false;
        }

        $list = $rankPlayerList = $playerRankList = [];
        foreach ($rankRewardList as $rank => $rankReward) {
            $intScore = $scoreLimits[$rank] ;
            $minScore = $scoreLimits[$rank];
            $currentScore = $rankList ? (int)current($rankList) : 0;
            if($currentScore >= $minScore) {
                $intScore = $currentScore;
                foreach ($rankList as $playerStr => $score) {
                    $playerRankList[$playerStr] = $rank;
                    $rankPlayerList[$rank] = $playerStr;
                    unset($rankList[$playerStr]);
                    break;
                }
            }
        }
        if(empty($playerRankList) || empty($rankPlayerList)){
            return false;
        }
        $lockKey = tt_create_rkey(array('CRON_FINISH_ACTIVITY_CHEQUER_LOCK', $activityId, $serverId));
        $lockRes = $this->addLock($lockKey,  86400 * 8, false);
        if(!$lockRes){
            return false;
        }
        foreach ($rankPlayerList as $finalRank=>$rankUid){
            Redis()->clear();
            //玩家信息列表
            $playerActivity = $this->redis->getPlayerActivityChequer($rankUid, $activityId);
            if(!empty($playerActivity['finish_time']) || !empty($playerActivity['finish_rank'])){
                continue;
            }
            $playerScore = !empty($playerActivity['score'])?$playerActivity['score']:0;
            if(empty($playerScore) || empty($scoreLimits[$finalRank]) || $playerScore < $scoreLimits[$finalRank]){
                continue;
            }
            if(empty($playerRankList[$rankUid]) || $playerRankList[$rankUid] != $finalRank){
                continue;
            }
            if(!empty($rankRewardList[$finalRank]['message_id'])){
                $this->setPlayerId($rankUid);
                $message = Static_Data::getMessageById($rankRewardList[$finalRank]['message_id']);
                M('User_Message')->createPlayerMessage($message, array($finalRank));
                //结算时间
                $this->redis->setPlayerActivityChequer($rankUid, $activityId, array('finish_time'=>$nowTime, 'finish_rank'=>$finalRank), $this->playerExpireTime);
                Redis()->commitMulti();
            }
        }

        //转换玩家剩余道具为钻石
        $argList = json_decode($activityInfo['arg'], true);
        $recycleUids = array();
        if(!empty($argList['recycle_item_id'])  && !empty($argList['recycle_message'])){
            $staticItem = Static_Data::getItemInfo($argList['recycle_item_id']);
            $staticMessage = Static_Data::getMessageById($argList['recycle_message']);
            if(!empty($staticItem['batch_no']) && !empty($staticMessage)){
                $playerBagList = Dao("Game_PlayerBagBatch")->querySql("SELECT  pb.* FROM  player_bag_batch pb JOIN player p ON pb.player_id = p.id AND p.server_id = ? AND pb.item_id = ? AND  pb.num > 0 AND pb.batch_no = ?", array($serverId, $argList['recycle_item_id'], $staticItem['batch_no']));
                if(empty($playerBagList)) {
                    return false;
                }
                foreach ($playerBagList as $row){
                    Redis()->clear();
                    if(!empty($row['num']) && !empty($row['player_id']) && !isset($recycleUids[$row['player_id']])){
                        $playerBagInfo = Redis('PlayerBag')->getBatchItemInfo($row['player_id'], $argList['recycle_item_id'], $staticItem['batch_no'], array('num'));
                        if(empty($playerBagInfo['num']) || $playerBagInfo['num'] <= 0){
                            continue;
                        }
                        $costItemNum = $row['num'];
                        //以redis数量为准
                        if($row['num'] != $playerBagInfo['num']){
                            $costItemNum = $playerBagInfo['num'];
                        }

                        $playerId = $row['player_id'];
                        $recycleUids[$playerId] = $costItemNum;
                        $player = Redis('Player')->getPlayerById($playerId, ['expire_time', 'server_id']);
                        //过期不处理
                        if($player['expire_time'] < $nowTime){
                            continue;
                        }
                        if(empty($player['server_id']) || $player['server_id'] != $serverId){
                            continue;
                        }
                        $playerActivity = $this->redis->getPlayerActivityChequer($playerId, $activityId);
                        //玩家没有参与此活动
                        if(empty($playerActivity['score'])){
                            continue;
                        }
                        if(!empty($playerActivity['recycle_item'])){
                            continue;
                        }
                        M('User_Player')->setPlayerId($playerId);
                        $exchange = array();
                        //TODO 参数0，1，2， 3，4
                        tt_cost_to_exchange(array(array(Constant_Param::AWARD_TYPE_ITEM, $argList['recycle_item_id'], $costItemNum, 0, $staticItem['batch_no'])), $exchange);
                        try {
                            $exchangeResult = M('User_Player')->setPlayerId($playerId)->exchange($exchange);
                        } catch (Exception $e) {
                            continue;
                        }
                        //发送奖励邮件
                        M('User_Message')->setPlayerId($playerId)->createPlayerMessage($staticMessage, array($costItemNum), $staticMessage['reward_detail_id'], $costItemNum);
                        //记录回收道具数量
                        $this->redis->setPlayerActivityChequer($playerId, $activityId, array('recycle_item'=>$costItemNum), $player['expire_time']);
                        //add TraceLog
                        M('Common_Tracer')->trace(Model_Common_Tracer::TRADE_ITEM_TYPE, $playerId, $costItemNum, $argList['recycle_item_id'], array($activityId, $staticItem['batch_no'],$argList['recycle_message'],$staticMessage['reward_detail_id']));
                        Redis()->commitMulti();
                    }
                }
            }
        }
        return true;
    }



    /**
     * 是否可以前往下一轮
     * @param $activityId
     * @return int
     * @throws Exception
     */
    public function chequerNextRoundFlag($activityId){
        $playerActivityChequer = $this->redis->getPlayerActivityChequer($this->uid, $activityId);
        $playerCurrRound = !empty($playerActivityChequer['round'])?$playerActivityChequer['round']:1;
        $playerActivityChequerRound = $this->redis->getPlayerActivityChequerRound($this->uid, $activityId, $playerCurrRound, array('show_list', 'pass_time'));
        //当前轮数未通关
        if(empty($playerActivityChequerRound['pass_time'])){
            return 0;
        }
        $nextRound = $playerCurrRound +1;
        $detailList = Static_Data::getActivityChequerRoundDetail($activityId, $nextRound);
        if(empty($detailList)){
            return 0;
        }
        return 1;
    }


    /**
     * 球员集结活动-每一轮可选择大奖列表
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function chequerRoundJackpotList($activityId, $round){
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_CHEQUER){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        M("User_Activity")->checkValidServerActivity($activityInfo);
        $argList = json_decode($activityInfo['arg'], true);
        if(!isset($argList["add_score"])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $roundList = Static_Data::getActivityChequerRoundDetail($activityId, $round);
        if(empty($roundList)){
            E(Constant_Status::PARAM_ERROR);
        }
        $playerActivityChequerRound = $this->redis->getPlayerActivityChequerRound($this->uid, $activityId, $round, array('show_list', 'pass_time', 'select_reward_id'));
        $rewardList = array();
        foreach ($roundList as $index =>$indexRow){
            if(empty($indexRow['is_jackpot'])){
                continue;
            }
            $jackRewardIds = explode('|', $indexRow['reward_detail_id']);
            //默认第一个奖励
            if(empty($playerActivityChequerRound['select_reward_id'])){
                $playerActivityChequerRound['select_reward_id'] = $jackRewardIds[0];
            }
            foreach ($jackRewardIds as $jackRewardId){
                $jackReward = Static_Data::getRewardDetailInfo($jackRewardId);
                $rewardList[] = array(
                    'id'=>$jackRewardId,
                    'reward'=>tt_get_view_rewards($jackReward['awards']),
                    'is_select'=>$playerActivityChequerRound['select_reward_id']==$jackRewardId?1:0,
                );
            }
        }
        $result = array(
            'round'=>$round,
            'list'=>$rewardList,
        );
        return $result;
    }

}