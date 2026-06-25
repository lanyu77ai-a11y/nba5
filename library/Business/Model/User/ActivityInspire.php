<?php
//球队激励活动
class Model_User_ActivityInspire extends Model_User_Base{
    private $redis;

    public function __construct(){
        parent::__construct();
        $this->period = tt_monday_date_format();
        $this->redis = Redis('ActivityInspire');
    }

    /**
     * 获取活动当前进度计划
     * @param $activityInfo
     * @return array
     * @throws Exception
     */
    public function getProgressList($activityInfo){
        $activityId = $activityInfo['id'];
        $playerInspire = $this->redis->getPlayerActivityInspire($this->uid, $activityId);
        $showProgress = !empty($playerInspire['show_list'])?$playerInspire['show_list']:array();
        if(empty($showProgress)){
            $showProgress = $this->getShowList($activityId, 0);
            M('User_Activity')->triggerFlag($activityInfo['type'], $activityId, $activityInfo['pid'], $activityInfo['group']);
        }
        $result = array(
            'list'=>$showProgress,
        );
        return $result;
    }

    /**
     * 获取显示进度
     * @param $activityId
     * @param $receiveCondition
     * @return array
     * @throws Exception
     */
    public function getShowList($activityId, $receiveCondition){
        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('level'));
        $playerLevel = (int)$playerInfo['level'];
        if($receiveCondition > $playerLevel) {
            $playerLevel ++;
        }
        $activityInfo = Static_Data::getActivityInfo($activityId);
        $showList = array(1=>0);
        if(!empty($activityInfo)){
            $playerInspire = $this->redis->getPlayerActivityInspire($this->uid, $activityId);
            $argList = json_decode($activityInfo['arg'], true);
            $progressNum = count($argList);
            $allFinishNum = 0;
            foreach ($argList as $progress=>$args){
                $showList[$progress] = 0;
                //未解锁
                if($progress > 1 && !empty($args['limit_level']) && $playerLevel < $args['limit_level']){
                    unset($showList[$progress]);
                    continue;
                }

                //上一级是否已解锁
                if($progress > 1){
                    $lastProgress = $progress -1;
                    $lastUnlockTimeField = $this->getUnlockTimeField($lastProgress);
                    //上一阶段未解锁
                    if(empty($playerInspire[$lastUnlockTimeField])){
                        unset($showList[$progress]);
                        continue;
                    }
                }

                $isNew = $progress > 1?1:0;
                $unlockTimeField = $this->getUnlockTimeField($progress);
                if(!empty($playerInspire[$unlockTimeField]) || !empty($playerInspire['view_list'][$progress])){
                    $isNew = 0;
                }
                $hasReward = $receiveRewardNum = 0;
                $inspireList = Static_Data::getActivityInspireList($activityId, $progress);
                foreach ($inspireList as $condition){
                    if($playerLevel < $condition){
                        continue;
                    }
                    $item = Static_Data::getActivityInspire($activityId, $condition);
                    if(empty($item)){
                        continue;
                    }
                    $playerInspireDetail = $this->redis->getPlayerActivityInspireDetail($this->uid, $activityId, $item['conditions'], array('common_reward_time','super_reward_time'));
                    if(!empty($playerInspireDetail['common_reward_time'])){
                        $isNew = 0;
                    }

                    if(!empty($playerInspire[$unlockTimeField]) && !empty($playerInspireDetail['super_reward_time'])){
                        $receiveRewardNum ++;
                    }
                    if(empty($playerInspireDetail['common_reward_time']) || (!empty($playerInspire[$unlockTimeField]) && empty($playerInspireDetail['super_reward_time']))){
                        $hasReward = 1;
                        break ;
                    }
                }
                if($isNew){
                    $showList[$progress] = 2;
                }else if($hasReward){
                    $showList[$progress] = 1;
                }else if($receiveRewardNum >= count($inspireList)){
                    //全部完成, 都消失
                    $allFinishNum ++;
                    if($allFinishNum < $progressNum){
                        $showList[$progress] = -1;
                    }
                }
            }
        }
        $this->redis->setPlayerActivityInspire($this->uid, $activityId, array('show_list'=>json_encode($showList)), $this->playerExpireTime);
        return $showList;
    }

    /**
     * 球队激励活动详情
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function getInfo($activityId, $progress){
        $nowTime = tt_time();
        $activityInfo = Static_Data::getActivityInfo($activityId);
        if(empty($activityInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_TEAM_INSPIRE){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $argList = json_decode($activityInfo['arg'], true);
        if(!tt_is_int($progress) || empty($argList[$progress])){
            E(Constant_Status::PARAM_ERROR);
        }
        $args = $argList[$progress];
        if(empty($args['unlock_price'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $unlockReward = array();
        if(!empty($args['unlock_reward'])){
            $unlockReward = Static_Data::getRewardDetailInfo($args['unlock_reward']);
        }
        $inspireList = Static_Data::getActivityInspireList($activityId, $progress);
        if(empty($inspireList)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('level'));
        //等级不足
        if(!empty($args['limit_level']) && $playerInfo['level'] < $args['limit_level']){
            E(Constant_Status::ACTIVITY_REWARD_NOT_FINISH);
        }
        $unlockTimeField = $this->getUnlockTimeField($progress);
        $playerInspire = $this->redis->getPlayerActivityInspire($this->uid, $activityId);
        //上一级是否已解锁
        if($progress > 1){
            $lastProgress = $progress -1;
            if(empty($argList[$lastProgress])){
                E(Constant_Status::CONFIG_ERROR);
            }

            $lastUnlockTimeField = $this->getUnlockTimeField($lastProgress);
            //上一阶段未解锁
            if(empty($playerInspire[$lastUnlockTimeField])){
                E(Constant_Status::ACTIVITY_REWARD_NOT_FINISH);
            }
        }

        //玩家解锁时间
        $playerInfo['inspire_unlock_time'] = !empty($playerInspire[$unlockTimeField])?(int)$playerInspire[$unlockTimeField]:0;
        $unRewardcurr = 0;
        $maxRewardcurr = 0;

        $first = $hasReward = 0;
        $list = array();
        foreach ($inspireList as $condition){
            $item = Static_Data::getActivityInspire($activityId, $condition);
            if(empty($item)){
                continue;
            }
            if(empty($first)){
                $first = $condition;
            }
            $playerInspireDetail = $this->redis->getPlayerActivityInspireDetail($this->uid, $activityId, $item['conditions'], array('common_reward_time','super_reward_time'));
            $item['common_reward_time'] = (int)$playerInspireDetail['common_reward_time'];
            $item['super_reward_time'] = (int)$playerInspireDetail['super_reward_time'];
            $commonReward = Static_Data::getRewardDetailInfo($item['common_reward']);
            $superReward = Static_Data::getRewardDetailInfo($item['super_reward']);
            $item['common_reward'] = tt_get_view_rewards($commonReward['awards']);
            $item['super_reward'] = tt_get_view_rewards($superReward['awards']);
            if($playerInfo['level'] >= $condition){
                if(empty($playerInspireDetail['common_reward_time']) || ($playerInfo['inspire_unlock_time'] && empty($playerInspireDetail['super_reward_time']))){
                    $hasReward ++;
                    if(empty($unRewardcurr)){
                        $unRewardcurr = $condition;
                    }
                }

                if(!empty($playerInspireDetail['common_reward_time']) || !empty($playerInspireDetail['super_reward_time'])){
                    $maxRewardcurr = $condition;
                }
            }
            $list[] = $item;
        }
        $playerInfo['current'] = 0;
        if($unRewardcurr){
            $playerInfo['current'] = $unRewardcurr;
        }else if($maxRewardcurr){
            $playerInfo['current'] = $maxRewardcurr;
        }else{
            $playerInfo['current'] = $first;
        }

        if(empty($playerInspire['view_list'][$progress])){
            $playerInspire['view_list'][$progress] = $progress;
            M('User_Activity')->triggerFlag($activityInfo['type'], $activityId, $activityInfo['pid'], $activityInfo['group']);
            $this->redis->setPlayerActivityInspire($this->uid, $activityId, array('view_list'=>json_encode($playerInspire['view_list'])), $this->playerExpireTime);
        }
        $result = array(
            'list'=>$list,
            'player'=>$playerInfo,
            'unlock_cost_type'=>0,
            'has_reward'=>$hasReward,
            'unlock_cost'=> M("User_Payment")->getInitPrice($args['unlock_price']),
            'unlock_reward'=>!empty($unlockReward)?tt_get_view_rewards($unlockReward['awards']):array(),
        );
        return $result;
    }

    /**
     * 解锁球队激励活动
     * @param $activityId
     * @param $extraParam
     * @return array
     * @throws Exception
     */
    public function unlock($activityId, $progress, $extraParam = array()){
        $this->addLock();
        $nowTime = tt_time();
        //月签到活动
        $activityRow = Static_Data::getActivityInfo($activityId);
        if(empty($activityRow['state']) || $nowTime < $activityRow['start_time'] || $nowTime > $activityRow['reward_end_time'] || $activityRow['type'] != Constant_Param::ACTIVITY_TYPE_TEAM_INSPIRE){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $extraConfList = json_decode($activityRow['arg'], true);
        if(!tt_is_int($progress) || empty($extraConfList[$progress])){
            E(Constant_Status::PARAM_ERROR);
        }
        $extraConf = $extraConfList[$progress];
        if(empty($extraConf['unlock_price'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $unlockTimeField = $this->getUnlockTimeField($progress);
        //已解锁
        $playerInspire = $this->redis->getPlayerActivityInspire($this->uid, $activityId, array($unlockTimeField));
        if(!empty($playerInspire[$unlockTimeField])){
            E(Constant_Status::ACTIVITY_IS_UNLOCK);
        }
        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('level'));
        //等级不足，无法解锁
        if(!empty($extraConf['limit_level']) && $playerInfo['level'] < $extraConf['limit_level']){
            E(Constant_Status::ACTIVITY_REWARD_NOT_FINISH);
        }
        $exchange = array();
        $args = array_merge($extraParam, array(
            'type' => Constant_Param::UNLOCK_ACTIVITY_INSPIRE,
            'type_id' => $activityId,
            'payment_id' => $activityId,
            'num' => $extraConf['unlock_price'],
            'name' => $activityRow['title'],
            'extra' => $progress,
        ));
        M("User_Payment")->setArgs($args);
        list($payOk, $result) = M('User_Player')->pay($exchange);
        return $result;
    }

    /**
     * 球队激励解锁成功
     * @param $activityId
     * @param array $exchange
     * @return array
     * @throws Exception
     */
    public function addUnlockInspire($activityId, $progress, $exchange = array()) {
        $nowTime = tt_time();
        $activityRow = Static_Data::getActivityInfo($activityId);
        if(empty($activityRow['state']) || $nowTime < $activityRow['start_time'] || $nowTime > $activityRow['reward_end_time'] || $activityRow['type'] != Constant_Param::ACTIVITY_TYPE_TEAM_INSPIRE){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $extraConfList = json_decode($activityRow['arg'], true);
        if(empty($extraConfList[$progress])){
            E(Constant_Status::PARAM_ERROR);
        }
        $extraConf = $extraConfList[$progress];
        if(empty($extraConf['unlock_price'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $unlockTimeField = $this->getUnlockTimeField($progress);
        $playerInspire = $this->redis->getPlayerActivityInspire($this->uid, $activityId, array($unlockTimeField));
        if(!empty($playerInspire[$unlockTimeField])){
            E(Constant_Status::ACTIVITY_IS_UNLOCK);
        }

        $exchangeResult = array();
        if(!empty($extraConf['unlock_reward'])){
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($extraConf['unlock_reward']);
            tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        $this->redis->setPlayerActivityInspire($this->uid, $activityId, array($unlockTimeField => $nowTime), $this->playerExpireTime);
        M('Common_Tracer')->setArgs(array(4 => Constant_Param::UNLOCK_ACTIVITY_INSPIRE));
        //更新球队激励红点
        M('User_Activity')->triggerFlag($activityRow['type'], $activityId, $activityRow['pid'], $activityRow['group']);
        $unlockNewProgress = 0;
        $unlockReward = array();
        //解锁新计划
        if(!empty($extraConfList[$progress + 1])){
            $playerInfo = Redis('Player')->getPlayerById($this->uid, array('level'));
            if($playerInfo['level'] >= $extraConfList[$progress + 1]['limit_level']){
                $unlockNewProgress = $progress + 1;
                $newInspireList = Static_Data::getActivityInspireList($activityId, $unlockNewProgress);
                if(!empty($newInspireList)){
                    $newUnLock = end($newInspireList);
                    $newInspire = Static_Data::getActivityInspire($activityId, $newUnLock);
                    $newInspireReward = Static_Data::getRewardDetailInfo($newInspire['super_reward']);
                    $unlockReward = tt_get_view_rewards($newInspireReward['awards']);
                }
            }
        }
        $result = array(
            'exchange'=>$exchangeResult,
            'unlock_time'=>$nowTime,
            'unlock_progress'=>$unlockNewProgress,
            'unlock_progress_reward'=>$unlockReward,
        );
        return $result;
    }

    /**
     * 领奖(能领取的奖励都领取)
     * @param $activityId
     * @param $condition
     * @return array
     * @throws Exception
     */
    public function reward($activityId, $condition){
        $this->addLock();
        $nowTime = tt_time();
        $activityRow = Static_Data::getActivityInfo($activityId);
        if(empty($activityRow['state']) || $nowTime < $activityRow['start_time'] || $nowTime > $activityRow['reward_end_time'] || $activityRow['type'] != Constant_Param::ACTIVITY_TYPE_TEAM_INSPIRE){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $staticInspire = Static_Data::getActivityInspire($activityId, $condition);
        if($condition < 0 || empty($staticInspire['progress']) || empty($staticInspire['common_reward'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('level'));
        if($playerInfo['level'] < $condition){
            E(Constant_Status::ACTIVITY_REWARD_NOT_FINISH);
        }

        $playerInspireDetail = $this->redis->getPlayerActivityInspireDetail($this->uid, $activityId, $condition, array('common_reward_time','super_reward_time'));
        if(!empty($playerInspireDetail['common_reward_time']) && !empty($playerInspireDetail['super_reward_time'])){
            E(Constant_Status::ACTIVITY_REWARD_RECEIVED);
        }
        $unlockTimeField = $this->getUnlockTimeField($staticInspire['progress']);

        $exchange = $updateArr = array();
        $playerInspire = $this->redis->getPlayerActivityInspire($this->uid, $activityId, array($unlockTimeField));
        if(empty($playerInspireDetail['common_reward_time'])){
            $commonRewardInfo = Static_Data::getRewardDetailInfo($staticInspire['common_reward']);
            tt_reward_to_exchange($commonRewardInfo['awards'], $exchange);
            $updateArr['common_reward_time'] = $nowTime;
        }

        if(!empty($staticInspire['super_reward']) && !empty($playerInspire[$unlockTimeField]) && empty($playerInspireDetail['super_reward_time'])){
            $superRewardInfo = Static_Data::getRewardDetailInfo($staticInspire['super_reward']);
            tt_reward_to_exchange($superRewardInfo['awards'], $exchange);
            $updateArr['super_reward_time'] = $nowTime;
        }
        if(empty($exchange) || empty($updateArr)){
            E(Constant_Status::ACTIVITY_REWARD_RECEIVED);
        }
        $exchangeResult = M('User_Player')->exchange($exchange);
        $this->redis->setPlayerActivityInspireDetail($this->uid, $activityId, $condition, $updateArr, $this->playerExpireTime);
        //更新球队激励红点
        M('User_Activity')->triggerFlag($activityRow['type'], $activityId, $activityRow['pid'], $activityRow['group']);
        $result = array(
            'exchange'=>$exchangeResult,
            'update'=>$updateArr,
        );
        return $result;
    }

    /**
     * 更新红点
     * @throws Exception
     */
    public function updateInspireFlag($newLevel) {
        $activityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_TYPE_TEAM_INSPIRE);
        if(!empty($activityList)){
            foreach ($activityList as $activityInfo){
                M('User_Activity')->resetActivityFlag($activityInfo['id'], $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], $newLevel);
            }
        }
        return true;
    }

    /**
     * 更新球队激励红点
     * 已废弃
     * @return array
     * @throws Exception
     */
    public function queueUpdateFlag(){
        $nowTime = tt_time();
        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('level'));
        $activityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_TYPE_TEAM_INSPIRE);
        if(!empty($activityList)){
            foreach ($activityList as $activityInfo){
                if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time']){
                    continue;
                }
                $activityId = $activityInfo['id'];
                $playerInspire = $this->redis->getPlayerActivityInspire($this->uid, $activityId, array('unlock_time'));
                //玩家解锁时间
                $playerInfo['inspire_unlock_time'] =  (int)$playerInspire['unlock_time'];
                $inspireList = Static_Data::getActivityInspireList($activityId);
                $activityReward = 0;
                foreach ($inspireList as $condition){
                    if($playerInfo['level'] < $condition){
                        continue;
                    }
                    $item = Static_Data::getActivityInspire($activityId, $condition);
                    if(empty($item)){
                        continue;
                    }
                    $playerInspireDetail = $this->redis->getPlayerActivityInspireDetail($this->uid, $activityId, $item['conditions'], array('common_reward_time','super_reward_time'));
                    if(empty($playerInspireDetail['common_reward_time']) || ($playerInfo['inspire_unlock_time'] && empty($playerInspireDetail['super_reward_time']))){
                        $activityReward = 1;
                        break;
                    }
                }
                $flagInfo = Redis('Flag')->getPlayerActivity($this->uid, $activityId, array('num'));
                if(empty($flagInfo['num'])){
                    $flagInfo['num'] = 0;
                }
                if($flagInfo['num'] != $activityReward){
                    //更新玩家活动红点
                    M('User_Flag')->updatePlayerFlagActivity($this->uid, $activityId, ['num' => $activityReward], $this->playerExpireTime);
                }
            }
        }
        Redis()->commitMulti();
        return [];
    }

    /**
     * 获取解锁时间key
     * @param $progress
     * @return string
     */
    public function getUnlockTimeField($progress){
        $unlockTimeKey = 'unlock_time';
        if($progress > 1){
            $unlockTimeKey = 'unlock_time_'.$progress;
        }
        return $unlockTimeKey;
    }
}