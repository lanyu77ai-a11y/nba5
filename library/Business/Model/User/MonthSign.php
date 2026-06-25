<?php
//月签到
class Model_User_MonthSign extends Model_User_Base{
    private $redis;
    public function __construct(){
        parent::__construct();
        $this->redis = Redis('MonthSign');
    }

    /**
     * 普通单日奖励类型
     */
    const MONTH_SING_DAY_TYPE = 0;

    /**
     * 累积奖励类型
     */
    const MONTH_SING_ACCRUE_TYPE = 1;


    /**
     * 月签到列表
     * @param int $type:0=普通签到 1=冠军签到
     * @param int $activityId：活动Id
     * @return array
     * @throws Exception
     */
    public function getList($type, $activityId = 0){
        $nowTime = tt_time();
        if(empty($activityId)){
            $activityId = $this->getMonthSignActivityId($type);
        }
        if(empty($activityId)){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        //月签到活动
        $activityRow = Static_Data::getActivityInfo($activityId);
        if(empty($activityRow['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityRow['start_time'] || $nowTime > $activityRow['reward_end_time'] || $activityRow['type'] != Constant_Param::ACTIVITY_TYPE_MONTH_SIGN){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $activityId = $activityRow['id'];
        //月签到内容
        $ordinary = Static_Data::getMonthSignList($activityId, self::MONTH_SING_DAY_TYPE);//普通奖励
        if(empty($ordinary)){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $cumulative = Static_Data::getMonthSignList($activityId, self::MONTH_SING_ACCRUE_TYPE);//累计奖励
        if(empty($cumulative)){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }

        $extraConf = json_decode($activityRow['arg'], true);
        //解锁花费
        $unlockCost = 0;
        if(!empty($extraConf['unlock_price'])){
            $unlockCost = M("User_Payment")->getInitPrice($extraConf['unlock_price']);
        }

        //用户月签到记录
        $playerSignInfo = $this->redis->getPlayerMonthSign($this->uid, $activityId, ['login_num','received_num', 'replenish_num', 'unlock_time']);
        //签到数=活动登录数
        $loginNum = (int) $playerSignInfo['login_num'];
        //领取数量(每日的)
        $receivedNum = (int) $playerSignInfo['received_num'];
        $unlockTime = (int) $playerSignInfo['unlock_time'];

        $ids = $idX = $idY = [];
        $i = 0;
        foreach (array($ordinary, $cumulative) as $key => $values) {
            foreach ($values as $value) {
                $value['idx'] = $i;
                $ids[] = $value['id'];
                if(empty($key)) {
                    $idX[$value['id']] = $value;
                } else {
                    $idY[$value['id']] = $value;
                }
                $i++;
            }
        }
        //玩家vip等级
        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('vip'));
        $playerMonthSignList = $this->redis->getPlayerMonthSignDayByIds($this->uid, $activityId, $ids, 'reward_num');
        //是否已解锁
        $isUnLock = ($unlockCost && $unlockTime || !$unlockCost)?1:0;

        //累计天数奖励
        foreach ($cumulative as &$value) {
            $cumRewardInfo = Static_Data::getRewardDetailInfo($value['reward_id']);
            $value['reward_info'] = tt_get_view_rewards($cumRewardInfo['awards']);
            $value['is_sign'] = 0;//0 未领取 1 可领取 2已领取
            if(!$isUnLock){
                continue;
            }
            if(!empty($playerMonthSignList[$idY[$value['id']]['idx']])){
                $value['is_sign'] = 2;
                continue;
            }
            if($receivedNum >= $value['day']){
                $value['is_sign'] = 1;
            }
        }
        $maxDay = count($ordinary);
        //当前是第几天
        $day = ceil(($nowTime - $activityRow['start_time'])/86400);
        if($day > $maxDay){
            $day = $maxDay;
        }
        //每日奖励领取状态
        foreach ($ordinary as &$value) {
            $ordRewardInfo = Static_Data::getRewardDetailInfo($value['reward_id']);
            $value['reward_info'] = tt_get_view_rewards($ordRewardInfo['awards']);
            $value['is_sign'] = 0;//0 未领取 1 可领取 2已领取 3 可补签 4可补领(VIP等级足够，双倍)
            if(!$isUnLock){
                continue;
            }
            //已领取数量
            $rewardNum = !empty($playerMonthSignList[$idX[$value['id']]['idx']])?$playerMonthSignList[$idX[$value['id']]['idx']]:0;
            $canRewardNum = 1;
            if(!empty($value['vip_level']) && $playerInfo['vip'] >= $value['vip_level']){
                $canRewardNum = $value['vip_num'];
            }
            if($rewardNum >= $canRewardNum){
                $value['is_sign'] = 2;
                continue;
            }
            if($loginNum >= $value['day']){
                if($rewardNum > 0 && $rewardNum < $canRewardNum){
                    $value['is_sign'] = 4;
                    continue;
                }else{
                    $value['is_sign'] = 1;
                    continue;
                }
            }
            //补签 必须把已签到的领完(签到数=type0的领取数)后才能补签且顺序补
            if($loginNum + 1 == $value['day'] &&  $value['day'] <= $day && $day > 1){
                $value['is_sign'] = 3;
            }
        }
        //补签所需花费
        $replenishPrice = 0;
        $replenishNum = (int) $playerSignInfo['replenish_num'];
        if(!empty($extraConf['replenish_cost_type']) && !empty($extraConf['replenish_cost'])){
            if(isset($extraConf['replenish_cost'][$replenishNum])){
                $replenishPrice = $extraConf['replenish_cost'][$replenishNum];
            } else {
                $replenishPrice = end($extraConf['replenish_cost']);
            }
        }

        $unlockReward = array();
        if(!empty($extraConf['unlock_reward'])){
            $unlockReward = Static_Data::getRewardDetailInfo($extraConf['unlock_reward']);
        }
        //可补签天数
        $lackSignNum =  $day > $loginNum ?(int)($day - $loginNum):0;
        if($receivedNum >= $maxDay){
            $lackSignNum = 0;
        }
        $data = array(
            'sum_day_list' => $cumulative,
            'day_list' => $ordinary,
            'login_num'=> $loginNum,
            'lack_sign_num' => $lackSignNum,
            'sign_num' => $receivedNum,
            'replenish_type'=>isset($extraConf['replenish_cost_type'])?$extraConf['replenish_cost_type']:0,
            'replenish_price' => $replenishPrice,
            'sign_reward_num' => $receivedNum,//领取数（每日的）
            'start_time' => $activityRow["start_time"],
            'end_time' => $activityRow["end_time"],
            'unlock_type'=>0,
            'unlock_cost'=>$unlockCost,
            'unlock_time'=>$unlockTime,
            'unlock_reward'=>!empty($unlockReward)?tt_get_view_rewards($unlockReward['awards']):array(),
            'activity_id'=>$activityId,
        );
        return $data;
    }

    /**
     * 解锁月签到
     * @param $activityId
     * @param $extraParam
     * @return array
     * @throws Exception
     */
    public function unlock($activityId , $extraParam = array()){
        $this->addLock();
        $nowTime = tt_time();
        //月签到活动
        $activityRow = Static_Data::getActivityInfo($activityId);
        if(empty($activityRow['state']) || $nowTime < $activityRow['start_time'] || $nowTime > $activityRow['reward_end_time'] || $activityRow['type'] != Constant_Param::ACTIVITY_TYPE_MONTH_SIGN){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $extraConf = json_decode($activityRow['arg'], true);
        if(empty($extraConf['unlock_price'])){
            E(Constant_Status::PARAM_ERROR);
        }
        //用户月签到记录
        $playerSignInfo = $this->redis->getPlayerMonthSign($this->uid, $activityId, ['login_num','received_num', 'replenish_num', 'unlock_time']);
        if(!empty($playerSignInfo['unlock_time'])){
            E(Constant_Status::ACTIVITY_IS_UNLOCK);
        }
        $exchange = array();
        $args = array_merge($extraParam, array(
            'type' => Constant_Param::UNLOCK_PAYMENT_MONTH_SIGN,
            'type_id' => $activityId,
            'payment_id' => $activityId,
            'num' => $extraConf['unlock_price'],
            'name' => $activityRow['title'],
            //购买礼包数量
            'extra' => 1,
        ));
        M("User_Payment")->setArgs($args);
        list($payOk, $result) = M('User_Player')->pay($exchange);
        return $result;
    }

    /**
     * 月签到解锁成功
     * @param $activityId
     * @param array $exchange
     * @return array
     * @throws Exception
     */
    public function addUnlockMonthSign($activityId, $exchange = array()) {
        $nowTime = tt_time();
        //月签到活动
        $activityRow = Static_Data::getActivityInfo($activityId);
        if(empty($activityRow['state']) || $nowTime < $activityRow['start_time'] || $nowTime > $activityRow['reward_end_time'] || $activityRow['type'] != Constant_Param::ACTIVITY_TYPE_MONTH_SIGN){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $extraConf = json_decode($activityRow['arg'], true);
        if(empty($extraConf['unlock_price'])){
            E(Constant_Status::PARAM_ERROR);
        }

        //用户月签到
        $playerSignInfo = $this->redis->getPlayerMonthSign($this->uid, $activityId, ['login_num','received_num', 'replenish_num', 'unlock_time']);
        if(!empty($playerSignInfo['unlock_time'])){
            E(Constant_Status::ACTIVITY_IS_UNLOCK);
        }
        M('Common_Tracer')->setArgs(array(4 => Constant_Param::UNLOCK_PAYMENT_MONTH_SIGN));
        if(!empty($extraConf['unlock_reward'])){
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($extraConf['unlock_reward']);
            tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        }
        $exchangeResult = M('User_Player')->exchange($exchange);
        $this->redis->setPlayerMonthSign($this->uid, $activityId, array('unlock_time'=>$nowTime), $this->playerExpireTime);
        $expireSeconds = $activityRow['reward_end_time'] - $nowTime + 86400 * 7;
        $this->redis->addUnlockPlayerList($activityId, $this->uid, $nowTime, $expireSeconds);
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'activityMonthSign');
        $result = array(
            'exchange'=>$exchangeResult,
            'unlock_time'=>$nowTime,
        );
        return $result;
    }

    /**
     * 领取月签到奖励||补签
     * @param $monthSignId
     * @return mixed
     * @throws Exception
     */
    public function reward($monthSignId){
        $this->addLock();
        $nowTime = tt_time();
        $monthSignDetailRow = Static_Data::getMonthSignDetail($monthSignId);
        if(empty($monthSignDetailRow['activity_id']) || empty($monthSignDetailRow['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $activityRow = Static_Data::getActivityInfo($monthSignDetailRow['activity_id']);
        if(empty($activityRow['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityRow['start_time'] || $nowTime > $activityRow['reward_end_time'] || $activityRow['type'] != Constant_Param::ACTIVITY_TYPE_MONTH_SIGN){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        //当前是第几天
        $day = ceil(($nowTime - $activityRow['start_time'])/86400);
        if($monthSignDetailRow['day'] > $day){//未到时间不能领
            E(Constant_Status::ACTIVITY_SIGN_DAY_ERROR);
        }
        //获取月签到
        $playerSignInfo = $this->redis->getPlayerMonthSign($this->uid, $activityRow['id']);
        //签到数量
        $loginNum = isset($playerSignInfo['login_num']) ? $playerSignInfo['login_num'] : 0;
        $extraConf = json_decode($activityRow['arg'], true);
        //未解锁
        if(!empty($extraConf['unlock_price']) && empty($playerSignInfo['unlock_time'])){
            E(Constant_Status::ACTIVITY_IS_LOCK);
        }
        //已经领取过
        $signReward = $this->redis->getPlayerMonthSignDay($this->uid, $activityRow['id'], $monthSignId);
        if(!empty($signReward)){
            E(Constant_Status::ACTIVITY_REWARD_RECEIVED);
        }
        //可领取次数
        $canRewardNum = 1;
        //玩家vip等级
        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('vip'));
        if($monthSignDetailRow['type'] == self::MONTH_SING_DAY_TYPE && !empty($monthSignDetailRow['vip_level']) && $playerInfo['vip'] >= $monthSignDetailRow['vip_level']){
            $canRewardNum = $monthSignDetailRow['vip_num'];
        }

        $exchange = [];
        $playerMonthSignDay = [];
        $receivedNum = isset($playerSignInfo['received_num']) ? $playerSignInfo['received_num'] : 0;
        if($monthSignDetailRow['type'] == self::MONTH_SING_DAY_TYPE){//每日奖励（普通奖励）
            //只能按照上一次领取的日期接着领不能跳
            if($receivedNum +1 != $monthSignDetailRow['day']){
                E(Constant_Status::ACTIVITY_SIGN_DAY_ERROR);
            }
            //补签（正常签到： $loginNum == $monthSignDetailRow['day']）
            if($loginNum + 1 == $monthSignDetailRow['day']){
                $replenishPrice = 0;
                $replenishNum = (int)(isset($playerSignInfo['replenish_num'])?$playerSignInfo['replenish_num']:0);
                if(!empty($extraConf['replenish_cost_type']) && !empty($extraConf['replenish_cost'])){
                    if(isset($extraConf['replenish_cost'][$replenishNum])){
                        $replenishPrice = $extraConf['replenish_cost'][$replenishNum];
                    } else {
                        $replenishPrice = end($extraConf['replenish_cost']);
                    }
                    tt_cost_to_exchange([[$extraConf['replenish_cost_type'], 0, $replenishPrice]], $exchange);
                }

                //追加月签到记录
                //签到数+1
                $this->redis->hIncrPlayerMonthSign($this->uid, $activityRow['id'], 'login_num',1, $this->playerExpireTime);
                //补签数
                $this->redis->hIncrPlayerMonthSign($this->uid, $activityRow['id'], 'replenish_num',1, $this->playerExpireTime);
                $playerMonthSignDay['replenish_price'] = $replenishPrice;
            }else if($loginNum < $monthSignDetailRow['day']){//非正常签到
                E(Constant_Status::ACTIVITY_SIGN_DAY_ERROR);
            }
            $playerMonthSignDay['type'] = self::MONTH_SING_DAY_TYPE;
            //领取数
            $this->redis->hIncrPlayerMonthSign($this->uid, $activityRow['id'], 'received_num',1, $this->playerExpireTime);
        }else{
            //天数不足，无法领奖
            if($receivedNum < $monthSignDetailRow['day']){
                E(Constant_Status::ACTIVITY_SIGN_DAY_SHORT);
            }
            $playerMonthSignDay['type'] = self::MONTH_SING_ACCRUE_TYPE;
            //领取数
            $this->redis->hIncrPlayerMonthSign($this->uid, $activityRow['id'], 'all_received_num',1, $this->playerExpireTime);
        }

        $playerMonthSignDay['reward_num'] = $canRewardNum;
        $playerMonthSignDay['reward_type'] = 1;
        $this->redis->setPlayerMonthSignDay($this->uid,$activityRow['id'], $monthSignId,  $playerMonthSignDay, $this->playerExpireTime);
        //资源转换
        $rewardDetailRow = Static_Data::getRewardDetailInfo($monthSignDetailRow['reward_id']);
        tt_reward_to_exchange($rewardDetailRow['awards'], $exchange, $canRewardNum);
        //给用户加资源
        $exchangeResult = M('User_Player')->exchange($exchange);
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'activityMonthSign');
        $result = array(
            'exchange'=>$exchangeResult,
            'info'=>$playerMonthSignDay,
        );
        return $result;
    }

    /**
     * 补领vip双倍的第二次奖励
     * @param $monthSignId
     * @return array
     * @throws Exception
     */
    public function supplement($monthSignId){
        $this->addLock();
        $nowTime = tt_time();
        $monthSignDetailRow = Static_Data::getMonthSignDetail($monthSignId);
        if(empty($monthSignDetailRow['activity_id'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $activityRow = Static_Data::getActivityInfo($monthSignDetailRow['activity_id']);
        if(empty($activityRow['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityRow['start_time'] || $nowTime > $activityRow['reward_end_time'] || $activityRow['type'] != Constant_Param::ACTIVITY_TYPE_MONTH_SIGN){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        //当前是第几天
        $day = ceil(($nowTime - $activityRow['start_time'])/86400);
        if($monthSignDetailRow['day'] > $day){//未到时间不能领
            E(Constant_Status::PARAM_ERROR);
        }
        $extraConf = json_decode($activityRow['arg'], true);
        //获取月签到
        $playerSignInfo = $this->redis->getPlayerMonthSign($this->uid, $activityRow['id']);
        //未解锁
        if(!empty($extraConf['unlock_price']) && empty($playerSignInfo['unlock_time'])){
            E(Constant_Status::ACTIVITY_IS_LOCK);
        }
        //签到数量
        $signNum = isset($playerSignInfo['login_num']) ? $playerSignInfo['login_num'] : 0;
        //只能是每日奖励 || 签到天数不足
        if($monthSignDetailRow['type'] != self::MONTH_SING_DAY_TYPE || $signNum < $monthSignDetailRow['day']){
            E(Constant_Status::PARAM_ERROR);
        }
        //可领取次数
        $canRewardNum = 1;
        //玩家vip等级
        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('vip'));
        if($monthSignDetailRow['type'] == self::MONTH_SING_DAY_TYPE && !empty($monthSignDetailRow['vip_level']) && $playerInfo['vip'] >= $monthSignDetailRow['vip_level']){
            $canRewardNum = $monthSignDetailRow['vip_num'];
        }
        //没有领取过
        $signReward = $this->redis->getPlayerMonthSignDay($this->uid, $activityRow['id'], $monthSignId, array('reward_num'));
        if(empty($signReward['reward_num'])){
            E(Constant_Status::PARAM_ERROR);
        }
        //已经领取完毕
        if($signReward['reward_num'] >= $canRewardNum){
            E(Constant_Status::ACTIVITY_REWARD_RECEIVED);
        }
        //领奖次数+1
        $this->redis->hIncrPlayerMonthSignDayNum($this->uid, $monthSignDetailRow['activity_id'], $monthSignId, $this->playerExpireTime);
        //资源转换
        $rewardDetailRow = Static_Data::getRewardDetailInfo($monthSignDetailRow['reward_id']);
        tt_reward_to_exchange($rewardDetailRow['awards'], $exchange);
        //给用户加资源
        $exchangeResult = M('User_Player')->exchange($exchange);
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'activityMonthSign');
        $result = array(
            'exchange'=>$exchangeResult,
        );
        return $result;
    }

    /**
     * 月签到登录redis初始化
     * @return bool
     * @throws Exception
     */
    public function setPlayerMonthSignLogin(){
        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_TYPE_MONTH_SIGN);
        if(empty($activityList)){
            return false;
        }
        $nowTime = tt_time();
        //每天只进入一次，避免重复写入
        $ymd = date('Ymd');
        $addActivityIds = array();
        foreach ($activityList as $row){
            $activityRow = Static_Data::getActivityInfo($row['id']);
            if(empty($activityRow['state'])){
                continue;
            }
            if($nowTime < $activityRow['start_time'] || $nowTime > $activityRow['reward_end_time'] || $activityRow['type'] != Constant_Param::ACTIVITY_TYPE_MONTH_SIGN){
                continue;
            }
            $isLogin = $this->redis->getPlayerMonthSignOneDay($this->uid, $activityRow['id'], $ymd);
            if($isLogin){
                continue;
            }
            $lockKey = tt_create_rkey(array('MONTH_SIGN_ACTIVITY_LOGIN', $activityRow['id'], $ymd, $this->uid));
            $lockRes = $this->addLock($lockKey, 86400 , false);
            if(!$lockRes){
                continue;
            }
            //设置有登录数
            $this->redis->hIncrPlayerMonthSign($this->uid, $activityRow['id'], 'login_num', 1, $this->playerExpireTime);
            $this->redis->setPlayerMonthSignOneDay($this->uid, $activityRow['id'], $ymd, $nowTime);
            if(count($addActivityIds) < 5){
                $addActivityIds[] = $activityRow['id'];
            }
        }
        //日志库记录玩家月签到数量++
        M('Common_Tracer')->trace(Model_Common_Tracer::PLAYER_LOGIN_MONTH_SIGN, $this->uid, 1, $ymd, $addActivityIds);
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'activityMonthSign');
        return true;
    }

    /**
     * 获取月签到活动id
     * @param $selectType：0=普通月签到 1=冠军月签到
     * @return int
     * @throws Exception
     */
    public function getMonthSignActivityId($selectType){
        $activityId = 0;
        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_TYPE_MONTH_SIGN);
        if(empty($activityList)){
            return $activityId;
        }
        $nowTime = tt_time();
        foreach ($activityList as $row){
            $activityInfo = Static_Data::getActivityInfo($row['id']);
            if(empty($activityInfo['state'])){
                continue;
            }
            if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_MONTH_SIGN){
                continue;
            }
            if(!empty($activityInfo['pid'])){
                continue;
            }
            $extraConf = json_decode($activityInfo['arg'], true);
            $subType = 0;
            if(!empty($extraConf['unlock_price'])){
                $subType = 1;
            }
            if($subType == $selectType){
                $activityId = $row['id'];
                break;
            }
        }
        return $activityId;
    }

    /**
     * 付费月签到补发奖励
     * @return bool
     * @throws Exception
     */
    public function cronSendReward(){
        $nowTime = tt_time();
        $finishActivityIds = array();
        $serverList = Static_Data::getOpenServerList();
        foreach ($serverList as $serverRow){
            $activityList = Static_Data::getTypeLastFinishActivity($serverRow['id'], Constant_Param::ACTIVITY_TYPE_MONTH_SIGN);
            if(empty($activityList)){
                continue;
            }
            foreach ($activityList as $row){
                $activityInfo = Static_Data::getActivityInfo($row['id']);
                if(empty($activityInfo['state']) || $nowTime < $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_MONTH_SIGN){
                    continue;
                }
                //只看付费月签到
                $extraConf = json_decode($activityInfo['arg'], true);
                if(empty($extraConf['unlock_price'])){
                    continue;
                }
                //结束超过1天
                if($nowTime > $activityInfo['reward_end_time'] + 86400){
                    continue;
                }
                //队列处理
                if(isset($finishActivityIds[$activityInfo['id']])){
                    continue;
                }
                $this->redis->triggerSendMonthSignRewrad($activityInfo['id']);
                $finishActivityIds[$activityInfo['id']] = $activityInfo['id'];
                Redis()->commitMulti();
            }
        }
        return true;
    }

    /**
     * 补发月签到活动奖励
     * @param $activityId
     * @return bool
     * @throws Exception
     */
    public function queueSendMonthSignReward($activityId){
        $nowTime = tt_time();
        $activityInfo = Static_Data::getActivityInfo($activityId);
        if(empty($activityInfo['state']) || $nowTime < $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_MONTH_SIGN){
            return false;
        }
        //只看付费月签到
        $extraConf = json_decode($activityInfo['arg'], true);
        if(empty($extraConf['unlock_price'])){
            return false;
        }
        //结束超过1天
        if($nowTime > $activityInfo['reward_end_time'] + 86400){
            return false;
        }

        //月签到内容
        $ordinary = Static_Data::getMonthSignList($activityId, self::MONTH_SING_DAY_TYPE);//普通奖励
        if(empty($ordinary)){
            return false;
        }
        $cumulative = Static_Data::getMonthSignList($activityId, self::MONTH_SING_ACCRUE_TYPE);//累计奖励
        if(empty($cumulative)){
            return false;
        }

        //已解锁玩家列表
        $unlockUidList = $this->redis->getUnlockPlayerList($activityId);
        if(empty($unlockUidList)){
            return false;
        }
        //锁
        $lockKey = tt_create_rkey(array('QUEUE_SEND_MONTH_SIGN_REWARD_LOCK', $activityId));
        $lockResult = $this->addLock($lockKey, 86400 * 3, false);
        if(!$lockResult){
            return false;
        }
        $rewardDetailRowList = array();
        foreach ($unlockUidList as $unlockUid){
            Redis()->clear();
            //判断用户是否已过期，已过期,不处理
            $playerInfo = Redis("Player")->getPlayerById($unlockUid, array('expire_time'));
            if($playerInfo['expire_time'] < $nowTime){
                continue;
            }

            //用户月签到记录
            $playerSignInfo = $this->redis->getPlayerMonthSign($unlockUid, $activityId, ['login_num','received_num', 'replenish_num', 'unlock_time']);
            if(empty($playerSignInfo['unlock_time'])){
                continue;
            }
            $exchange = array();
            $this->setPlayerId($unlockUid);
            foreach (array($ordinary, $cumulative) as $signList){
                foreach ($signList as $monthSignInfo){
                    //已经领取过
                    $signReward = $this->redis->getPlayerMonthSignDay($unlockUid, $activityId, $monthSignInfo['id']);
                    if(!empty($signReward)){
                        continue;
                    }
                    //系统补发奖励
                    $saveDetail = array(
                        'type' => $monthSignInfo['type'],
                        'replenish_price'=>0,
                        'reward_num'=>1,
                        'reward_type'=>2,
                    );

                    $this->redis->setPlayerMonthSignDay($unlockUid, $activityId, $monthSignInfo['id'], $saveDetail, $this->playerExpireTime);
                    //领奖天数++
                    if($monthSignInfo['type'] == self::MONTH_SING_DAY_TYPE){
                        $this->redis->hIncrPlayerMonthSign($unlockUid, $activityId, 'received_num',1, $this->playerExpireTime);
                    }else if($monthSignInfo['type'] == self::MONTH_SING_ACCRUE_TYPE){
                        $this->redis->hIncrPlayerMonthSign($unlockUid, $activityId, 'all_received_num',1, $this->playerExpireTime);
                    }
                    //资源转换
                    if(!isset($rewardDetailRowList[$monthSignInfo['reward_id']])){
                        $rewardDetailRowList[$monthSignInfo['reward_id']] = Static_Data::getRewardDetailInfo($monthSignInfo['reward_id']);
                    }
                    tt_reward_to_exchange($rewardDetailRowList[$monthSignInfo['reward_id']]['awards'], $exchange);
                }
            }
            if(!empty($exchange)){
                $exchangeResult = M('User_Player')->exchange($exchange);
                Redis()->commitMulti();
            }
        }
        return true;
    }

    /**
     * 获取月签到活动列表
     * @return array|int
     * @throws Exception
     */
    public function getActivityIds(){
        $activityId = 0;
        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_TYPE_MONTH_SIGN);
        if(empty($activityList)){
            return $activityId;
        }
        $ids = array();
        $nowTime = tt_time();
        foreach ($activityList as $row){
            $activityInfo = Static_Data::getActivityInfo($row['id']);
            if(empty($activityInfo['state'])){
                continue;
            }
            if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_MONTH_SIGN){
                continue;
            }
            if(!empty($activityInfo['pid'])){
                continue;
            }
            $extraConf = json_decode($activityInfo['arg'], true);
            $subType = 0;
            if(!empty($extraConf['unlock_price'])){
                $subType = 1;
            }
            $ids[$subType] = $row['id'];
        }
        $result = array(
            'common'=>!empty($ids[0])?$ids[0]:0,
            'champion'=>!empty($ids[1])?$ids[1]:0,
        );
        return $result;
    }

    /**
     * 更新月签到活动红点
     * @return array
     * @throws Exception
     */
    public function queueUpdateFlag(){
        $nowTime = tt_time();
        $ymd = date('Ymd');
        $result = array();
        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_TYPE_MONTH_SIGN);
        if(!empty($activityList)){
            //玩家vip等级
            $playerInfo = Redis('Player')->getPlayerById($this->uid, array('vip'));
            foreach ($activityList as $row){
                $activityId = $row['id'];
                $activityRow = Static_Data::getActivityInfo($row['id']);
                if(empty($activityRow['state'])){
                    continue;
                }
                if($nowTime < $activityRow['start_time'] || $nowTime > $activityRow['reward_end_time'] || $activityRow['type'] != Constant_Param::ACTIVITY_TYPE_MONTH_SIGN){
                    continue;
                }
                $extraConf = json_decode($activityRow['arg'], true);
                //解锁花费
                $subType = 0;
                if(!empty($extraConf['unlock_price'])){
                    $subType = 1;
                }

                //用户月签到记录
                $playerSignInfo = $this->redis->getPlayerMonthSign($this->uid, $activityId, ['login_num','received_num', 'replenish_num', 'unlock_time']);
                $loginNum = (int) $playerSignInfo['login_num'];
                $receivedNum = (int) $playerSignInfo['received_num'];
                $unlockTime = (int) $playerSignInfo['unlock_time'];
                //冠军签到未解锁
                if(!empty($extraConf['unlock_price']) && !$unlockTime){
                    continue;
                }

                //月签到内容
                $ordinary = Static_Data::getMonthSignList($activityId, self::MONTH_SING_DAY_TYPE);//普通奖励
                $cumulative = Static_Data::getMonthSignList($activityId, self::MONTH_SING_ACCRUE_TYPE);//累计奖励
                if(empty($ordinary) || empty($cumulative)){
                    continue;
                }

                $ids = $idX = $idY = [];
                $i = 0;
                foreach (array($ordinary, $cumulative) as $key => $values) {
                    foreach ($values as $value) {
                        $value['idx'] = $i;
                        $ids[] = $value['id'];
                        if(empty($key)) {
                            $idX[$value['id']] = $value;
                        } else {
                            $idY[$value['id']] = $value;
                        }
                        $i++;
                    }
                }

                $playerMonthSignList = $this->redis->getPlayerMonthSignDayByIds($this->uid, $activityId, $ids, 'reward_num');
                //是否已解锁
                $isUnLock = (!empty($extraConf['unlock_price']) && $unlockTime || empty($extraConf['unlock_price']))?1:0;

                $hasReward = 0;
                //累计奖励
                foreach ($cumulative as &$value) {
                    //0 未领取 1 可领取 2已领取
                    $value['is_sign'] = 0;
                    if(!$isUnLock){
                        continue;
                    }
                    if(!empty($playerMonthSignList[$idY[$value['id']]['idx']])){
                        $value['is_sign'] = 2;
                        continue;
                    }
                    if($receivedNum >= $value['day']){
                        $value['is_sign'] = 1;
                    }

                    if($value['is_sign'] == 1){
                        $hasReward = 1;
                        break;
                    }
                }
                if(!$hasReward){
                    $maxDay = count($ordinary);
                    //当前是第几天
                    $day = ceil(($nowTime - $activityRow['start_time'])/86400);
                    if($day > $maxDay){
                        $day = $maxDay;
                    }
                    //每日奖励领取状态
                    foreach ($ordinary as &$value) {
                        $value['is_sign'] = 0;//0 未领取 1 可领取 2已领取 3 可补签 4可补领(VIP等级足够，双倍)
                        if(!$isUnLock){
                            continue;
                        }
                        //已领取数量
                        $rewardNum = !empty($playerMonthSignList[$idX[$value['id']]['idx']])?$playerMonthSignList[$idX[$value['id']]['idx']]:0;
                        $canRewardNum = 1;
                        if(!empty($value['vip_level']) && $playerInfo['vip'] >= $value['vip_level']){
                            $canRewardNum = $value['vip_num'];
                        }
                        if($rewardNum >= $canRewardNum){
                            $value['is_sign'] = 2;
                            continue;
                        }

                        if($loginNum >= $value['day']){
                            if($rewardNum > 0 && $rewardNum < $canRewardNum){
                                $value['is_sign'] = 4;
                                $hasReward = 1;
                                break;
                            }else{
                                $value['is_sign'] = 1;
                                $hasReward = 1;
                                break;
                            }
                        }

                        //补签 必须把已签到的领完(签到数=type0的领取数)后才能补签且顺序补
                        if($loginNum + 1 == $value['day'] &&  $value['day'] <= $day && $day > 1){
                            $value['is_sign'] = 3;
                            if(!empty($extraConf['unlock_price'])){
                                $hasReward = 1;
                                break;
                            }
                        }
                    }
                }
                if(!$subType){
                    $result["normal"] = $hasReward;
                }else{
                    $result["champion"] = $hasReward;
                }
            }
        }

        M('User_Flag')->setPlayerFlag(['activity_month_sign' => $result]);
        Redis()->commitMulti();
        return array(
            'activity_month_sign' => $result,
        );
    }
}