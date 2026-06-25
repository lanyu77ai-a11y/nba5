<?php
class Model_User_ActivityPassport extends Model_User_Activity{
    private $redis;
    /**
     * @var false|string
     */

    public function __construct(){
        parent::__construct();
        $this->redis = Redis('ActivityPassport');
    }

    /**
     * 普通解锁奖励类型
     */
    const NORMAL_REWARD_TYPE = 1;
    /**
     * 高级解锁奖励类型
     */
    const ADVANCE_REWARD_TYPE = 2;

    /**
     * 任务等级奖励列表
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function getActivityPassportList($activityId) {
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_PASSPORT, 'reward_end_time');

        //获取玩家信息
        $playerPassportInfo = $this->redis->getPlayerPassportInfo($activityId, $activityInfo['batch_no'], $this->uid, array('exp', 'level_id', 'buy_time_list'));

        $levelList = Static_Data::getActivityPassportLevelList($activityId);
        $currentLevelId = $playerPassportInfo['level_id'] ?: current($levelList);
        $list = $buyTimeList = array();
        if(!empty($playerPassportInfo['buy_time_list'])) {
            $buyTimeList = json_decode($playerPassportInfo['buy_time_list'], true);
        }
        $staticInfo = Static_Data::getActivityPassportlevelInfo($currentLevelId);
        $passportArgs = json_decode($activityInfo['arg'], true);

        //处理价格前端显示
        foreach ($passportArgs['buy_passport'] as $buyType => $priceInfo) {
            $rewardDetail = Static_Data::getRewardDetailInfo($priceInfo['show_reward_detail_id']);
            $passportArgs['buy_passport'][$buyType]['reward_info'] = tt_get_view_rewards($rewardDetail['awards']);
            $passportArgs['buy_passport'][$buyType]['price'] = M("User_Payment")->getInitPrice($priceInfo['price']);
        }

        //是否购买通行证
        $playerPassportLevelList = $this->redis->getPlayerPassportRewardInfos($activityId, $activityInfo['batch_no'], $this->uid, $levelList);
        foreach ($levelList as $index => $id) {
            //获取玩家领取等级奖励列表
//            $playerReceivedInfo = $this->redis->getPlayerPassportLevelInfo($activityId, $activityInfo['batch_no'], $this->uid, $id);
            $playerReceivedInfo = $playerPassportLevelList[$index] ?? [];
            $info = Static_Data::getActivityPassportLevelInfo($id);
            //0未完成,1可领取 2已领取
            $info['is_has'] = $staticInfo['level'] >= $info['level'] ? 1 : 0;
            $info['is_has_advance'] = $info['is_has_normal'] = 0;
            if(!empty($playerReceivedInfo['is_receive'])) {
                $info['is_has'] = 2;
            }
            $rewardDetail = Static_Data::getRewardDetailInfo($info['reward_detail_id']);
            $info['reward_info'] = tt_get_view_rewards($rewardDetail['awards']);

            //普通解锁奖励
            if(!empty($buyTimeList[self::NORMAL_REWARD_TYPE])) {
                $info['is_has_normal'] = $info['is_has'] ? 1 : 0;
                if(!empty($playerReceivedInfo) && !empty($playerReceivedInfo['is_receive_normal'])) {
                    $info['is_has_normal'] = 2;
                }
            }

            $advanceRewardDetail = Static_Data::getRewardDetailInfo($info['normal_reward_detail_id']);
            $info['normal_reward_info'] = tt_get_view_rewards($advanceRewardDetail['awards']);
            //高级解锁奖励
            if(!empty($buyTimeList[self::ADVANCE_REWARD_TYPE])) {
                $info['is_has_advance'] = $info['is_has'] ? 1 : 0;
                if(!empty($playerReceivedInfo) && !empty($playerReceivedInfo['is_receive_advance'])) {
                    $info['is_has_advance'] = 2;
                }
            }
            $info['advance_reward_info'] = array();
            if(!empty($info['advance_reward_detail_id'])) {
                $advanceRewardDetail = Static_Data::getRewardDetailInfo($info['advance_reward_detail_id']);
                $info['advance_reward_info'] = tt_get_view_rewards($advanceRewardDetail['awards']);
            }

            $list[] = $info;
        }

        //玩家等级详情
        $levelInfo = M('User_ActivityPassport')->getPlayerActivityPassportInfo($activityId, $activityInfo['batch_no'], $passportArgs['need_exp']);

        return array(
            'list' => $list,
            'arg' => $passportArgs,
            'buy_list' => $buyTimeList,
            'level_info' => $levelInfo,
        );
    }

    /**
     * 领取任务奖励
     * @param $activityId
     * @return array[]
     * @throws Exception
     */
    public function receiveActivityPassportReward($activityId) {
        $this->addLock();
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_PASSPORT, 'reward_end_time');

        //获取玩家信息
        $playerPassportInfo = $this->redis->getPlayerPassportInfo($activityId, $activityInfo['batch_no'], $this->uid, array('exp', 'level_id', 'buy_time_list'));
        $levelList = Static_Data::getActivityPassportLevelList($activityId);
        $currentLevelId = $playerPassportInfo['level_id'] ?: current($levelList);
        $buyTimeList = array();
        if(!empty($playerPassportInfo['buy_time_list'])) {
            $buyTimeList = json_decode($playerPassportInfo['buy_time_list'], true);
        }
        $staticInfo = Static_Data::getActivityPassportlevelInfo($currentLevelId);
        //是否购买通行证
        $nowTime = tt_time();
        foreach ($levelList as $id) {
            $info = Static_Data::getActivityPassportLevelInfo($id);
            if($staticInfo['level'] < $info['level']) {
                continue;
            }

            //获取玩家领取等级奖励列表
            $playerReceivedInfo = $this->redis->getPlayerPassportLevelInfo($activityId, $activityInfo['batch_no'], $this->uid, $id);
            if(empty($playerReceivedInfo['is_receive'])) {
                $data['is_receive'] = $nowTime;
                $rewardDetail = Static_Data::getRewardDetailInfo($info['reward_detail_id']);
                tt_reward_to_exchange($rewardDetail['awards'], $exchange);
            }

            //普通解锁奖励
            if(!empty($buyTimeList[self::NORMAL_REWARD_TYPE]) && empty($playerReceivedInfo['is_receive_normal'])) {
                $data['is_receive_normal'] = $nowTime;
                $advanceRewardDetail = Static_Data::getRewardDetailInfo($info['normal_reward_detail_id']);
                tt_reward_to_exchange($advanceRewardDetail['awards'], $exchange);
            }

            //高级解锁奖励
            if(!empty($buyTimeList[self::ADVANCE_REWARD_TYPE]) && empty($playerReceivedInfo['is_receive_advance'])) {
                $data['is_receive_advance'] = $nowTime;
                $advanceRewardDetail = Static_Data::getRewardDetailInfo($info['advance_reward_detail_id']);
                tt_reward_to_exchange($advanceRewardDetail['awards'], $exchange);
            }

            //添加玩家领取记录
            if(!empty($data)) {
                $this->redis->setPlayerPassportLevelInfo($activityId, $activityInfo['batch_no'], $this->uid, $id, $data, $this->playerExpireTime);
            }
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
    public function buyActivityPassport($activityId, $type, $extra){
        //添加防并发锁
        $this->addLock();
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_PASSPORT, 'reward_end_time');

        $passportList = json_decode($activityInfo['arg'], true);

        //没有配置价格
        if(empty($passportList['buy_passport'][$type]['price'])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取玩家关卡信息
        $playerPassportInfo = $this->redis->getPlayerPassportInfo($activityId, $activityInfo['batch_no'], $this->uid, array('buy_time_list'));
        //是否购买通行证
        $buyTimesList = array();
        if(!empty($playerPassportInfo['buy_time_list'])) {
            $buyTimesList = json_decode($playerPassportInfo['buy_time_list'], true);
        }

        //当期只能购买一次
        if(!empty($buyTimesList[$type])){
            E(Constant_Status::ACTIVE_ONLY_BUY_ONE);
        }

        $args = array_merge($extra, array(
            'type' => Constant_Param::EXCHANGE_TO_ACTIVITY_PASSPORT,
            'type_id' => $activityId,
            'payment_id' => $type,
            'num' => $passportList['buy_passport'][$type]['price'],
            'name' => $passportList['title'],
        ));


        $exchange = array();
        M("User_Payment")->setArgs($args);
        list($payOk, $result) = M('User_Player')->pay($exchange);
        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('is_buy_passport' => 1));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);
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
    public function finishActivityPassport($activityId, $type, $exchange = array()) {
        $activityInfo = $this->getActivityInfo($activityId);
        //玩家通行证购买时间
        $playerPassportInfo = $this->redis->getPlayerPassportInfo($activityId, $activityInfo['batch_no'], $this->uid, array('buy_time_list'));
        //是否购买通行证
        $buyTimesList = array();
        if(!empty($playerPassportInfo['buy_time_list'])) {
            $buyTimesList = json_decode($playerPassportInfo['buy_time_list'], true);

        }
        //当期只能购买一次
        $buyTimesList[$type] = tt_time();

        $this->redis->setPlayerActivityPassportInfo($activityId, $activityInfo['batch_no'], $this->uid, array('buy_time_list' => json_encode($buyTimesList)), $this->playerExpireTime);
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
     * 获取通行证信息
     * @param $activityId
     * @param $batchNo
     * @return mixed
     * @throws Exception
     */
    public function getPlayerActivityPassportInfo($activityId, $batchNo, $nedExp) {
        $playerPassportInfo = $this->redis->getPlayerPassportInfo($activityId, $batchNo, $this->uid, array('exp', 'level_id', 'level_up_exp'));
        $levelList = Static_Data::getActivityPassportLevelList($activityId);
        $playerPassportInfo['level_id'] = $playerPassportInfo['level_id'] ?: current($levelList);
        $playerPassportInfo['level_up_exp'] = $playerPassportInfo['level_up_exp'] ?: 0;
        $playerPassportInfo['exp'] = $playerPassportInfo['exp'] ?: 0;
        $staticActivityPassportInfo = Static_Data::getActivityPassportlevelInfo($playerPassportInfo['level_id']);
        $playerPassportInfo['max_level'] = count($levelList);
        $playerPassportInfo['is_max_level'] = 0;
        $playerPassportInfo['need_exp'] = $nedExp;
        $playerPassportInfo['level'] = $staticActivityPassportInfo['level'] ?? 0;
        $nexInfo = array();
        if (!empty($staticActivityPassportInfo['level'])) {
            $nexInfo = Static_Data::getActivityPassportLevelInfoForLevel($activityId,$staticActivityPassportInfo['level'] + 1);
        }
        if(empty($nexInfo)) {
            $playerPassportInfo['is_max_level'] = 1;
        }
        return $playerPassportInfo;
    }

    /**
     * 购买等级
     * @param $activityId
     * @param $level
     * @return array
     * @throws Exception
     */
    public function buyLevel($activityId, $level) {
        $this->addLock();
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_PASSPORT, 'reward_end_time');

        if(empty($activityInfo['arg'])) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $args = json_decode($activityInfo['arg'], true);
        if(empty($args['need_exp'])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        //快速购买等级列表
        if(empty($args['buy_level']) || empty($args['buy_level_cost_num'])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        if(empty($args['buy_level'][$level])) {
            E(Constant_Status::PARAM_ERROR);
        }

        //获取玩家当前任务等级信息
        $playerPassportInfo = $this->redis->getPlayerPassportInfo($activityId, $activityInfo['batch_no'], $this->uid, array('exp', 'level_id', 'level_up_exp', 'extra_exp'));

        $levelList = Static_Data::getActivityPassportLevelList($activityId);
        $currentLevelId = $playerPassportInfo['level_id'] ?: current($levelList);
        $currentLevelInfo = Static_Data::getActivityPassportLevelInfo($currentLevelId);
        //是否购买特训课程
        //最大等级levelID
        $maxLevelId = end($levelList);
        $maxLevelInfo = Static_Data::getActivityPassportLevelInfo($maxLevelId);

        if($currentLevelInfo['level'] + $level > $maxLevelInfo['level']) {
            E(Constant_Status::PARAM_ERROR);
        }
        $exchange = array();
        $costNum = bcmul($args['buy_level'][$level], $args['buy_level_cost_num'] * $level);
        tt_cost_to_exchange(array(array($args['buy_level_cost_type'], 0, $costNum)), $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        //升级
        $exp = bcmul($level, $args['need_exp']);
        $data = $this->expToPassportLevel($activityId, $exp, $args['need_exp'], $playerPassportInfo);
        $updateData['exp'] = $data['exp'];
        $updateData['level_id'] = $data['level_id'];
        $updateData['level_up_exp'] = $data['level_up_exp'];
        $updateData['extra_exp'] = $data['extra_exp'];


        $data['all_exp'] = $exp;
        $this->redis->setPlayerActivityPassportInfo($activityId, $activityInfo['batch_no'], $this->uid, $updateData, $this->playerExpireTime);

        //活动红点重置
        if($data['level_id'] > $currentLevelId) {
            $flag = $this->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('current_level_id' => $data['level_id']));
            M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);
        }

        return array(
            'exchange' => $exchangeResult,
        );
    }

    /**
     * 处理经验提升等级
     * @param $exp
     * @param $playerTaskInfo
     * @return mixed
     * @throws Exception
     */
    public function expToPassportLevel($activityId, $exp, $needExp, $playerTaskInfo = array()) {
        $levelList = Static_Data::getActivityPassportLevelList($activityId);
        $playerTaskInfo['exp'] = $playerTaskInfo['exp'] ?: 0;
        $playerTaskInfo['level_id'] = $playerTaskInfo['level_id'] ?: current($levelList);
        $playerTaskInfo['level_up_exp'] = $playerTaskInfo['level_up_exp'] ?: 0;
        $playerTaskInfo['extra_exp'] = $playerTaskInfo['extra_exp'] ?: 0;
        $addExp = $playerTaskInfo['exp'] + $exp;
        //任务等级信息
        $levelInfo = Static_Data::getActivityPassportLevelInfo($playerTaskInfo['level_id']);

        if (!empty($levelInfo)) {
            //为0表示已升级到满级
            $nexLevelInfo = Static_Data::getActivityPassportLevelInfoForLevel($activityId, $levelInfo['level'] + 1);
            if (empty($nexLevelInfo)) {
                //记录玩家满级后多余的活跃度
                $playerTaskInfo['exp'] = $playerTaskInfo['level_up_exp'];
                $playerTaskInfo['extra_exp'] += $exp;
            } else {
                //减去当前升级所需经验得到剩余经验
                $surplusExp = $addExp - $needExp;
                if ( $surplusExp < 0 ) {
                    $playerTaskInfo['level_up_exp'] = $needExp;
                    $playerTaskInfo['exp'] = $addExp;
                } else {
                    //递归调用
                    $playerTaskInfo['exp'] = 0;
                    $playerTaskInfo['level_id'] = $nexLevelInfo['id'];
                    $playerTaskInfo['level_up_exp'] = $needExp;
                    $playerTaskInfo = $this->expToPassportLevel($activityId, $surplusExp, $needExp, $playerTaskInfo);
                }
            }
        }

        return $playerTaskInfo;
    }

    /**
     * 红点
     * @param $activityInfo
     * @param array $data
     * @return int
     * @throws Exception
     */
    public function getActivityPassportRed($activityInfo, $isAll = 0, $redInfo = array()) {
        //获取玩家信息
        $flag = 0;
        if(empty($redInfo['is_receive_reward'])) {
            $playerPassportInfo = $this->redis->getPlayerPassportInfo($activityInfo['id'], $activityInfo['batch_no'], $this->uid, array('exp', 'level_id', 'buy_time_list'));
            $levelList = Static_Data::getActivityPassportLevelList($activityInfo['id']);
            if(!empty($redInfo['current_level_id'])) {
                $currentLevelId = $redInfo['current_level_id'];
            } else {
                $currentLevelId = $playerPassportInfo['level_id'] ?: current($levelList);
            }
            $buyTimeList = array();
            if(!empty($playerPassportInfo['buy_time_list'])) {
                $buyTimeList = json_decode($playerPassportInfo['buy_time_list'], true);
            }
            $staticInfo = Static_Data::getActivityPassportlevelInfo($currentLevelId);
            //是否购买通行证
            $playerPassportLevelList = $this->redis->getPlayerPassportRewardInfos($activityInfo['id'], $activityInfo['batch_no'], $this->uid, $levelList);
            foreach ($levelList as $index => $id) {
                $playerReceivedInfo = $playerPassportLevelList[$index] ?? [];
                $info = Static_Data::getActivityPassportLevelInfo($id);
                //基础
                if($staticInfo['level'] < $info['level']) {
                    continue;
                }
                if(empty($playerReceivedInfo['is_receive'])) {
                    $flag = 1;
                    break;
                }
                //普通解锁奖励
                if(!empty($buyTimeList[self::NORMAL_REWARD_TYPE])) {
                    if(empty($playerReceivedInfo['is_receive_normal'])) {
                        $flag = 1;
                        break;
                    }
                }
                //高级解锁奖励
                if(!empty($buyTimeList[self::ADVANCE_REWARD_TYPE])) {
                    if(empty($playerReceivedInfo['is_receive_advance'])) {
                        $flag = 1;
                        break;
                    }
                }
            }
        }

        //活动detail 进度任务红点
        if(empty($flag) && !empty($isAll)) {
            $activityDetailId = $redInfo['activity_detail_id'] ?? 0;
            $flag = M('User_Activity')->getActivityFlag($activityInfo['id'], $activityInfo['group'], $activityDetailId);
        }

        return $flag;
    }
}