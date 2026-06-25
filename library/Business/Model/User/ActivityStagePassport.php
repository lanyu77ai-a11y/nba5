<?php
//球队激励活动
class Model_User_ActivityStagePassport extends Model_User_Activity{
    private $redis;
    /**
     * @var false|string
     */
    private $period;

    public function __construct(){
        parent::__construct();
        $this->period = tt_monday_date_format();
        $this->redis = Redis('ActivityStagePassport');
    }

    /**
     * 任务等级奖励列表
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function getStagePassportList($activityId) {
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_STAGE_PASSPORT, 'reward_end_time');

        //获取玩家关卡信息
        $playerStageInfo = Redis('Stage')->getPlayerStageInfo($this->uid, array('last_stage_id', 'buy_time_list'));
        $lastStageId = $playerStageInfo['last_stage_id'] ?? 0;
        //是否购买通行证
        $buyTimesList = array();
        $passportCategoryList = json_decode($activityInfo['arg'], true);
        if(!empty($playerStageInfo['buy_time_list'])) {
            $buyTimesList = json_decode($playerStageInfo['buy_time_list'], true);
            $currentCategoryList = array_keys($buyTimesList);
            rsort($currentCategoryList);
            $buyLastCategoryId = current($currentCategoryList);
            $staticPassportList = Static_Data::getActivityStagePassportList($buyLastCategoryId);
            $buyPassportList = $staticPassportList;
            $playerStagePassportInfo = $this->redis->getPlayerStagePassportInfo($activityId, $activityInfo['batch_no'], $this->uid, $buyLastCategoryId, end($buyPassportList), array('is_receive'));
            $currentCategoryId = $buyLastCategoryId;
            if(!empty($playerStagePassportInfo['is_receive'])) {
                $nextCategoryId = $buyLastCategoryId + 1;
                if(!empty($passportCategoryList[$nextCategoryId])) {
                    $currentCategoryId = $nextCategoryId;
                }
            }
        } else {
            $currentCategoryId = current(array_keys($passportCategoryList));
        }

        $passportCategoryInfo = $passportCategoryList[$currentCategoryId];

        if (empty($passportCategoryInfo['preview_reward_detail_id'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }

        $passportList = Static_Data::getActivityStagePassportList($currentCategoryId);


        $isBuy = !empty($buyTimesList[$currentCategoryId]) ? 1 : 0;

        $playerReceivedInfos = $this->redis->getPlayerStagePassportInfos($activityId, $activityInfo['batch_no'], $this->uid, $currentCategoryId, array_values($passportList));
        $list = array();
        foreach ($passportList as $index => $id) {
            //获取玩家领取等级奖励列表
            $playerReceivedInfo = $playerReceivedInfos[$index];
            $info = Static_Data::getStagePassportInfo($id);
            //0未完成,1可领取 2已领取
            $info['is_has'] = $lastStageId >= $info['stage_id'] ? 1 : 0;
            $info['is_has_advance'] = 0;
            if(isset($playerReceivedInfo['is_receive'])) {
                $info['is_has'] = 2;
            }

            if(!empty($isBuy)) {
                $info['is_has_advance'] = $info['is_has'] ? 1 : 0;
                if(!empty($playerReceivedInfo) && !empty($playerReceivedInfo['is_receive'])) {
                    $info['is_has_advance'] = 2;
                }
            }
            $rewardDetail = Static_Data::getRewardDetailInfo($info['reward_detail_id']);
            $info['reward_info'] = tt_get_view_rewards($rewardDetail['awards']);
            $advanceRewardDetail = Static_Data::getRewardDetailInfo($info['advance_reward_detail_id']);
            $info['advance_reward_info'] = tt_get_view_rewards($advanceRewardDetail['awards']);
            $info['stage_info'] = Static_Data::getStageInfo($info['stage_id']);
            $list[] = $info;
        }

        //购买通行证奖励预览
        $previewRewardInfo = Static_Data::getRewardDetailInfo($passportCategoryInfo['preview_reward_detail_id']);
        $previewRewardList = tt_get_view_rewards($previewRewardInfo['awards']);

        //获取红点
        return array(
            'list' => $list,
            'is_advance' => $isBuy,
            'preview_reward_list' => $previewRewardList,
            'level' => $lastStageId,
            'advance_price' => M("User_Payment")->getInitPrice($passportCategoryInfo['advance_price']),
            'category_id' => $currentCategoryId,
            'arg' => $passportCategoryList,
            'content' => $activityInfo['content'],
        );
    }

    /**
     * 领取任务奖励
     * @param $activityId
     * @return array[]
     * @throws Exception
     */
    public function receiveStagePassportReward($activityId) {
        $this->addLock();
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_STAGE_PASSPORT, 'reward_end_time');
        //是否购买通行证
        $playerStageInfo = Redis('Stage')->getPlayerStageInfo($this->uid, array('last_stage_id', 'buy_time_list'));
        $buyTimesList = array();
        $passportCategoryList = json_decode($activityInfo['arg'], true);
        if(!empty($playerStageInfo['buy_time_list'])) {
            $buyTimesList = json_decode($playerStageInfo['buy_time_list'], true);
            $currentCategoryList = array_keys($buyTimesList);
            rsort($currentCategoryList);
            $buyLastCategoryId = current($currentCategoryList);
            $staticPassportList = Static_Data::getActivityStagePassportList($buyLastCategoryId);
            $buyPassportList = $staticPassportList;
            $playerStagePassportInfo = $this->redis->getPlayerStagePassportInfo($activityId, $activityInfo['batch_no'], $this->uid, $buyLastCategoryId, end($buyPassportList), array('is_receive'));
            $currentCategoryId = $buyLastCategoryId;
            if(!empty($playerStagePassportInfo['is_receive'])) {
                $nextCategoryId = $buyLastCategoryId + 1;
                if(!empty($passportCategoryList[$nextCategoryId])) {
                    $currentCategoryId = $nextCategoryId;
                }
            }
        } else {
            $currentCategoryId = current(array_keys($passportCategoryList));
        }

        $passportList = Static_Data::getActivityStagePassportList($currentCategoryId);
        //获取玩家关卡信息
        $lastStageId = $playerStageInfo['last_stage_id'] ?? 0;

        //是否购买高级
        $isBuy = !empty($buyTimesList[$currentCategoryId]) ? 1 : 0;

        $playerReceivedInfos = $this->redis->getPlayerStagePassportInfos($activityId, $activityInfo['batch_no'], $this->uid, $currentCategoryId, array_values($passportList));

        $exchange = $data = array();
        $nowTime = tt_time();
        foreach ($passportList as $index => $id) {
            $info = Static_Data::getStagePassportInfo($id);
            if($lastStageId < $info['stage_id']) {
                continue;
            }
            //获取玩家领取等级奖励列表
            $playerReceivedInfo = $playerReceivedInfos[$index];
            if(empty($playerReceivedInfo)) {
                $rewardDetail = Static_Data::getRewardDetailInfo($info['reward_detail_id']);
                tt_reward_to_exchange($rewardDetail['awards'], $exchange);
            }

            if(!empty($isBuy) && empty($playerReceivedInfo['is_receive'])) {
                $advanceRewardDetail = Static_Data::getRewardDetailInfo($info['advance_reward_detail_id']);
                tt_reward_to_exchange($advanceRewardDetail['awards'], $exchange);
            }

            //添加玩家领取记录
            $data = array(
                'is_receive' => $isBuy,
                'create_time' => $nowTime,
            );
            $this->redis->addPlayerStagePassport($activityId, $activityInfo['batch_no'], $this->uid, $currentCategoryId, $id, $data, $this->playerExpireTime);
        }

        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('is_receive_reward' => 1));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);
        $exchangeResult = array();
        if(!empty($exchange)) {
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        return array(
            'exchange' => $exchangeResult
        );
    }

    /**
     * 购买活跃系统通行证
     * @param $activityId
     * @param $categoryId
     * @param $extra
     * @return mixed
     * @throws Exception
     */
    public function buyStagePassport($activityId, $categoryId, $extra){
        //添加防并发锁
        $this->addLock();
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_STAGE_PASSPORT, 'reward_end_time');

        //获取玩家关卡信息
        $playerStageInfo = Redis('Stage')->getPlayerStageInfo($this->uid, array('buy_time_list'));
        //是否购买通行证
        $buyTimesList = array();
        if(!empty($playerStageInfo['buy_time_list'])) {
            $buyTimesList = json_decode($playerStageInfo['buy_time_list'], true);
        }

        //当期只能购买一次
        if(!empty($buyTimesList[$categoryId])){
            E(Constant_Status::ACTIVE_ONLY_BUY_ONE);
        }

        $passportCategoryList = json_decode($activityInfo['arg'], true);
        foreach ($passportCategoryList as $passportCategoryId => $info) {
            if($passportCategoryId < $categoryId) {
                //必须是A计划买了 才能买B计划
                if(empty($buyTimesList[$passportCategoryId])){
                    E(Constant_Status::PARAM_ERROR);
                }
                //奖励领完并且购买才能购买下一个
                $isHasReward = $this->isHasReward($activityInfo, $passportCategoryId);
                if(!empty($isHasReward)) {
                    E(Constant_Status::PARAM_ERROR);
                }
            }
        }

        $passportCategoryInfo = $passportCategoryList[$categoryId];
        $args = array_merge($extra, array(
            'type' => Constant_Param::EXCHANGE_TO_STAGE_PASSPORT,
            'type_id' => $activityId,
            'payment_id' => $categoryId,
            'num' => $passportCategoryInfo['advance_price'],
            'name' => $passportCategoryInfo['title'],
        ));

        $exchange = array();
        M("User_Payment")->setArgs($args);
        list($payOk, $result) = M('User_Player')->pay($exchange);
        return $result;
    }

    /**
     * 购买发货
     * @param $activityId
     * @param $categoryId
     * @param $playerId
     * @param array $exchange
     * @return array
     */
    public function finishBuyStagePassport($activityId, $categoryId, $exchange = array()) {
        $activityInfo = $this->getActivityInfo($activityId);
        //玩家闯关通行证购买时间
        $playerStageInfo = Redis('Stage')->getPlayerStageInfo($this->uid, ['buy_time_list']);
        //是否购买通行证
        $buyTimesList = array();
        if(!empty($playerStageInfo['buy_time_list'])) {
            $buyTimesList = json_decode($playerStageInfo['buy_time_list'], true);

        }
        //当期只能购买一次
        $buyTimesList[$categoryId] = tt_time();

        Redis('Stage')->setPlayerStageInfo($this->uid, array('buy_time_list' => json_encode($buyTimesList)), $this->playerExpireTime);
        $exchangeResult = [];
        //发放奖励
        if($exchange){
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('is_buy_passport' => 1));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);
        return [
            'exchange' => $exchangeResult,
        ];
    }


    /**
     * 是否未买或者有奖励
     * @param $activityInfo
     * @param $currentCategoryId
     * @return int
     * @throws Exception
     */
    public function isHasReward($activityInfo, $currentCategoryId) {
        //获取玩家关卡信息
        $playerStageInfo = Redis('Stage')->getPlayerStageInfo($this->uid, array('last_stage_id', 'buy_time_list'));
        $lastStageId = $playerStageInfo['last_stage_id'] ?? 0;

        $flag = 0;
        //是否购买通行证
        $buyTimesList = array();
        if(!empty($playerStageInfo['buy_time_list'])) {
            $buyTimesList = json_decode($playerStageInfo['buy_time_list'], true);
        }

        if(empty($buyTimesList[$currentCategoryId])) {
            return 1;
        }
        $passportList = Static_Data::getActivityStagePassportList($currentCategoryId);

        //是否购买高级通行证
        $playerReceivedInfos = $this->redis->getPlayerStagePassportInfos($activityInfo['id'], $activityInfo['batch_no'], $this->uid, $currentCategoryId, array_values($passportList));
        foreach ($passportList as $index => $id) {
            //获取玩家领取等级奖励列表
            $info = Static_Data::getStagePassportInfo($id);
            if($lastStageId < $info['stage_id']) {
                continue;
            }
            $playerReceivedInfo = $playerReceivedInfos[$index];
            if(empty($playerReceivedInfo) && !empty($info['reward_detail_id'])) {
                $flag = 1;
                break;
            }

            if(empty($playerReceivedInfo['is_receive']) && !empty($info['advance_reward_detail_id'])) {
                $flag = 1;
                break;
            }

        }

        return $flag;
    }

    /**
     * 红点
     * @param $activityInfo
     * @param array $data
     * @return int
     * @throws Exception
     */
    public function getActivityStagePassportRed($activityInfo, $data = array()) {
        //获取玩家关卡信息
        $playerStageInfo = Redis('Stage')->getPlayerStageInfo($this->uid, array('last_stage_id', 'buy_time_list'));
        if(!empty($data['fight_stage_id'])) {
            $lastStageId = $data['fight_stage_id'];
        } else {
            $lastStageId = $playerStageInfo['last_stage_id'] ?? 0;
        }
        $buyTimesList = array();
        //是否购买通行证
        $passportCategoryList = json_decode($activityInfo['arg'], true);
        if(!empty($playerStageInfo['buy_time_list'])) {
            $buyTimesList = json_decode($playerStageInfo['buy_time_list'], true);
            $currentCategoryList = array_keys($buyTimesList);
            rsort($currentCategoryList);
            $buyLastCategoryId = current($currentCategoryList);
            $staticPassportList = Static_Data::getActivityStagePassportList($buyLastCategoryId);
            $buyPassportList = $staticPassportList;
            $playerStagePassportInfo = $this->redis->getPlayerStagePassportInfo($activityInfo['id'], $activityInfo['batch_no'], $this->uid, $buyLastCategoryId, end($buyPassportList), array('is_receive'));
            $currentCategoryId = $buyLastCategoryId;
            if(!empty($playerStagePassportInfo['is_receive'])) {
                $nextCategoryId = $buyLastCategoryId + 1;
                if(!empty($passportCategoryList[$nextCategoryId])) {
                    $currentCategoryId = $nextCategoryId;
                }
            }
        } else {
            $currentCategoryId = current(array_keys($passportCategoryList));
        }

        if(!empty($data['is_buy_passport'])) {
            $buyTimesList[$data['is_buy_passport']] = 1;
        }

        $passportList = Static_Data::getActivityStagePassportList($currentCategoryId);
        $isBuy = !empty($buyTimesList[$currentCategoryId]) ? 1 : 0;
        //是否购买高级通行证
        $playerReceivedInfos = $this->redis->getPlayerStagePassportInfos($activityInfo['id'], $activityInfo['batch_no'], $this->uid, $currentCategoryId, array_values($passportList));
        $flag = 0;
        foreach ($passportList as $index => $id) {
            //获取玩家领取等级奖励列表
            $info = Static_Data::getStagePassportInfo($id);
            if($lastStageId < $info['stage_id']) {
                continue;
            }
            $playerReceivedInfo = $playerReceivedInfos[$index];
            if(empty($playerReceivedInfo) && !empty($info['reward_detail_id'])) {
                $flag = 1;
                break;
            }

            if(!empty($isBuy) && empty($playerReceivedInfo['is_receive']) && !empty($info['advance_reward_detail_id'])) {
                $flag = 1;
                break;
            }

        }

        return $flag;
    }

    /**
     * 触发红点
     * @param $stageId
     * @throws Exception
     */
    public function triggerActivityStagePassport($stageId) {
        $staticActivityInfo = M("User_Activity")->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_STAGE_PASSPORT);
        if(!empty($staticActivityInfo)) {
            //活动红点重置
            $flag = M('User_Activity')->resetActivityFlag($staticActivityInfo['id'], $staticActivityInfo['type'], $staticActivityInfo['pid'], $staticActivityInfo['group'], array('fight_stage_id' => $stageId));
            M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$staticActivityInfo['id'] => $flag]]], [$this->uid]);
        }

    }
}