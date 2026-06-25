<?php
/**
 * 首充活动
 */
class Model_User_ActivityFirstPayGift extends Model_User_Activity {

    public function __construct(){
        parent::__construct();
    }

    /**
     * 首充礼包首页
     * @param $activityId
     * @return array[]
     * @throws Exception
     */
    public function getFirstPayGiftList($activityId) {
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_FIRST_PAY_GIFT, 'reward_end_time');

        $giftList = Static_Data::getActivityFirstPayGiftList($activityId);
        if(empty($giftList)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        //购买首充礼包信息
        $playerFistPayGiftInfo = Redis('Activity')->getPlayerFirstPayGiftInfo($activityId, $activityInfo['batch_no'], $this->uid, array('first_buy_time', 'buy_time_list'));

        //不管是差几秒 都是间隔1天
        $dayNum = $buyTime = 0;
        if(!empty($playerFistPayGiftInfo['first_buy_time'])) {
            //第一天不管什么时候开始充,第二天都是0点开始 算剩余天数2天
            $dateTime = strtotime(date('Y-m-d 23:59:59', $playerFistPayGiftInfo['first_buy_time']));
            $endTime = $dateTime + 86400 * 2;
            if($endTime < time()) {
                E(Constant_Status::ACTIVITY_HAS_END);
            }
            $activityInfo['end_time'] = $activityInfo['reward_end_time'] = $endTime;

            $buyTime = $playerFistPayGiftInfo['first_buy_time'];
            $dayDiff = date_diff(date_create(date('Ymd', $buyTime)),date_create(date('Ymd')));
            $dayNum = $dayDiff->days + 1;
        }

        //是否购买首充礼包
        $buyTimesList = array();
        if(!empty($playerFistPayGiftInfo['buy_time_list'])) {
            $buyTimesList = json_decode($playerFistPayGiftInfo['buy_time_list'], true);
        }

        $list = array();
        foreach ($giftList as $giftInfo) {
            $info['id'] = $giftInfo['id'];
            $info['is_buy'] = !empty($buyTimesList[$giftInfo['id']]) ? 1 : 0;
            $info['price'] = M("User_Payment")->getInitPrice($giftInfo['price']);
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($giftInfo['reward_detail_id']);
            $info['reward_info'] = array();
            if (!empty($rewardDetailInfo)){
                $info['reward_info'] = tt_get_view_rewards($rewardDetailInfo['awards']);
            }
            $info['reward_list'] = array();
            foreach ($giftInfo['reward_details'] as $dayIndex => $rewardDetailId) {
                $detailInfo['is_receive'] = 0;
                if($dayNum >= $dayIndex + 1 && !empty($info['is_buy'])) {
                    $detailInfo['is_receive'] = 1;
                }
                $playerFistPayGiftRewardInfo = Redis('Activity')->getPlayerFirstPayGiftRewardInfo($activityId, $activityInfo['batch_no'], $giftInfo['id'], $dayIndex + 1, $this->uid, array('create_time'));
                if(!empty($playerFistPayGiftRewardInfo['create_time'])) {
                    $detailInfo['is_receive'] = 2;
                }
                $rewardInfo = Static_Data::getRewardDetailInfo($rewardDetailId);
                $detailInfo['reward_info'] = array();
                if (!empty($rewardInfo)){
                    $detailInfo['reward_info'] = tt_get_view_rewards($rewardInfo['awards']);
                }
                $info['reward_list'][$dayIndex + 1][] = $detailInfo;
            }
            $list[] = $info;
        }

        return array(
            'list' => $list,
            'day_num' => $dayNum,
            'first_buy_time' => $buyTime,
        );
    }

    /**
     * 领取首充礼包奖励
     * @param $activityId
     * @param $id
     * @param $day
     * @return array
     * @throws Exception
     */
    public function receiveFirstPayGiftReward($activityId, $id, $day) {
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_FIRST_PAY_GIFT, 'reward_end_time');

        $giftList = Static_Data::getActivityFirstPayGiftList($activityId);
        if(empty($giftList[$id])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $rewardList = $giftList[$id]['reward_details'];
        if(empty($rewardList[$day - 1])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $playerFistPayGiftRewardInfo = Redis('Activity')->getPlayerFirstPayGiftRewardInfo($activityId, $activityInfo['batch_no'], $id, $day, $this->uid, array('create_time'));
        if(!empty($playerFistPayGiftRewardInfo['create_time'])) {
            E(Constant_Status::REWARD_HAS_DRAW);
        }

        //购买首充礼包信息
        $playerFistPayGiftInfo = Redis('Activity')->getPlayerFirstPayGiftInfo($activityId, $activityInfo['batch_no'], $this->uid, array('first_buy_time', 'buy_time_list'));
        //是否购买首充礼包
        $buyTimesList = array();
        if(!empty($playerFistPayGiftInfo['buy_time_list'])) {
            $buyTimesList = json_decode($playerFistPayGiftInfo['buy_time_list'], true);
        }

        if(empty($buyTimesList[$id])) {
            E(Constant_Status::ACTIVITY_NOT_ENOUGH);
        }
        
        //不管是差几秒 都是间隔1天
        $dayNum = 0;
        if(!empty($playerFistPayGiftInfo['first_buy_time'])) {
            //第一天不管什么时候开始充,第二天都是0点开始 算剩余天数2天
            $dateTime = strtotime(date('Y-m-d 23:59:59', $playerFistPayGiftInfo['first_buy_time']));
            $endTime = $dateTime + 86400 * 2;
            if($endTime < time()) {
                E(Constant_Status::ACTIVITY_HAS_END);
            }

            $dayDiff = date_diff(date_create(date('Ymd', $playerFistPayGiftInfo['first_buy_time'])),date_create(date('Ymd')));
            $dayNum = $dayDiff->days + 1;
        }
        if($dayNum < $day) {
            E(Constant_Status::ACTIVITY_NOT_ENOUGH);
        }

        //获取奖励奖品
        $rewardDetailRow = Static_Data::getRewardDetailInfo($rewardList[$day - 1]);
        if(empty($rewardDetailRow['awards'])) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $exchange = [];
        tt_reward_to_exchange($rewardDetailRow['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        //保存领奖记录
        Redis('Activity')->setPlayerFirstPayGiftRewardInfo($activityId, $activityInfo['batch_no'], $id, $day, $this->uid, array('create_time' => time()), $this->playerExpireTime);

        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('reward_detail_info' => [$id => $day]));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);

        return array(
            'exchange' => $exchangeResult,
        );
    }

    /**
     * 购买首充
     * @param $activityId
     * @param $extra
     * @return mixed
     * @throws Exception
     */
    public function buyFirstPayGift($activityId, $id, $extra){
        //添加防并发锁
        $this->addLock();
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_TYPE_FIRST_PAY_GIFT);
        $giftList = Static_Data::getActivityFirstPayGiftList($activityId);
        if(empty($giftList[$id])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        //购买首充礼包信息
        $playerFistPayGiftInfo = Redis('Activity')->getPlayerFirstPayGiftInfo($activityId, $activityInfo['batch_no'], $this->uid, array('first_buy_time', 'buy_time_list'));
        if(!empty($playerFistPayGiftInfo['first_buy_time'])) {
            //第一天不管什么时候开始充,第二天都是0点开始 算剩余天数2天
            $dateTime = strtotime(date('Y-m-d 23:59:59', $playerFistPayGiftInfo['first_buy_time']));
            $endTime = $dateTime + 86400 * 2;
            if($endTime < time()) {
                E(Constant_Status::ACTIVITY_HAS_END);
            }
        }
        //是否购买首充礼包
        $buyTimesList = array();
        if(!empty($playerFistPayGiftInfo['buy_time_list'])) {
            $buyTimesList = json_decode($playerFistPayGiftInfo['buy_time_list'], true);

        }
        //当期只能购买一次
        if(!empty($buyTimesList[$id])) {
            E(Constant_Status::ACTIVE_ONLY_BUY_ONE);
        }
        $args = array_merge($extra, array(
            'type' => Constant_Param::EXCHANGE_FIRST_PAY_GIFT,
            'type_id' => $activityId,
            'payment_id' => $id,
            'num' => $giftList[$id]['price'],
            'name' => '购买首充礼包',
            'pay_code' => '',
        ));
        $exchange = array();
        M("User_Payment")->setArgs($args);
        list($payOk, $result) = M('User_Player')->pay($exchange);
        return $result;
    }


    /**
     * 首充礼包发货
     * @param $activityId
     * @param $id
     * @param array $exchange
     * @return array[]
     */
    public function firstPayGiftFinish($activityId, $id, $exchange = array()){
        $activityInfo = $this->getActivityInfo($activityId);
        //购买首充礼包信息
        $playerFistPayGiftInfo = Redis('Activity')->getPlayerFirstPayGiftInfo($activityId, $activityInfo['batch_no'], $this->uid, array('first_buy_time', 'buy_time_list'));
        //是否购买首充礼包
        $buyTimesList = array();
        if(!empty($playerFistPayGiftInfo['buy_time_list'])) {
            $buyTimesList = json_decode($playerFistPayGiftInfo['buy_time_list'], true);
        }
        //当期只能购买一次
        $buyTimesList[$id] = tt_time();

        $upDate['buy_time_list'] = json_encode($buyTimesList);
        if(empty($playerFistPayGiftInfo['first_buy_time'])) {
            $upDate['first_buy_time'] = $playerFistPayGiftInfo['first_buy_time'] = tt_time();
        }

        Redis('Activity')->setPlayerFirstPayGiftInfo($activityId, $activityInfo['batch_no'], $this->uid, $upDate, $this->playerExpireTime);
        $exchangeResult = [];
        //发放奖励
        if($exchange){
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('buy_first_gift_id' => $id, 'first_buy_time' => $playerFistPayGiftInfo['first_buy_time']));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);

        return [
            'exchange' => $exchangeResult,
        ];
    }

    /**
     * 有奖励领取红点
     * @param $activityId
     * @return int
     */
    public function getFirstPayGiftRed($activityInfo, $extra = array()) {
        $flag = 0;
        $giftList = Static_Data::getActivityFirstPayGiftList($activityInfo['id']);
        if(empty($giftList)) {
            return $flag;
        }

        //购买首充礼包信息
        $firstBuyTime = $extra['first_buy_time'] ?? 0;
        if(empty($firstBuyTime)) {
            $playerFistPayGiftInfo = Redis('Activity')->getPlayerFirstPayGiftInfo($activityInfo['id'], $activityInfo['batch_no'], $this->uid, array('first_buy_time', 'buy_time_list'));
            $firstBuyTime = (int)$playerFistPayGiftInfo['first_buy_time'];
        }

        //不管是差几秒 都是间隔1天
        $dayNum = 0;
        if(!empty($firstBuyTime)) {
            //第一天不管什么时候开始充,第二天都是0点开始 算剩余天数2天
            $dateTime = strtotime(date('Y-m-d 23:59:59', $firstBuyTime));
            $endTime = $dateTime + 86400 * 2;
            if($endTime < time()) {
                return $flag;
            }
            $dayDiff = date_diff(date_create(date('Ymd', $firstBuyTime)),date_create(date('Ymd')));
            $dayNum = $dayDiff->days + 1;
        }

        //是否购买首充礼包
        $buyTimesList = array();
        if(!empty($playerFistPayGiftInfo['buy_time_list'])) {
            $buyTimesList = json_decode($playerFistPayGiftInfo['buy_time_list'], true);
        }

        if(!empty($extra['buy_first_gift_id'])) {
            $buyTimesList[$extra['buy_first_gift_id']] = 1;
        }

        foreach ($giftList as $giftInfo) {
            if(empty($buyTimesList[$giftInfo['id']])) {
                continue;
            }

            $day = $extra['reward_detail_info'][$giftInfo['id']] ?? 0;
            foreach ($giftInfo['reward_details'] as $dayIndex => $rewardDetailId) {
                if($day == $dayIndex + 1 || $dayNum < $dayIndex + 1) {
                    continue;
                }
                $playerFistPayGiftRewardInfo = Redis('Activity')->getPlayerFirstPayGiftRewardInfo($activityInfo['id'], $activityInfo['batch_no'], $giftInfo['id'], $dayIndex + 1, $this->uid, array('create_time'));
                if(empty($playerFistPayGiftRewardInfo['create_time'])) {
                    $flag = 1;
                    break 2;
                }
            }
        }

        return $flag;
    }

    /**
     * @desc 登录领取玩家首充礼包未领取奖励
     * @param $playerId
     */
    public function triggerLoginSendFirstPayGiftReward($playerId){
        $activityInfo = M('User_Activity')->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_TYPE_FIRST_PAY_GIFT);
        if(empty($activityInfo)) {
            return false;
        }

        $giftList = Static_Data::getActivityFirstPayGiftList($activityInfo['id']);
        if(empty($giftList)) {
            return false;
        }

        //购买首充礼包信息
        $playerFistPayGiftInfo = Redis('Activity')->getPlayerFirstPayGiftInfo($activityInfo['id'], $activityInfo['batch_no'], $playerId, array('first_buy_time', 'buy_time_list'));

        if(empty($playerFistPayGiftInfo['first_buy_time'])) {
            return false;
        }

        //不管是差几秒 都是间隔1天
        //第一天不管什么时候开始充,第二天都是0点开始 算剩余天数2天
        $dateTime = strtotime(date('Y-m-d 23:59:59', $playerFistPayGiftInfo['first_buy_time']));
        $endTime = $dateTime + 86400 * 2;
        if($endTime > time()) {
            return false;
        }

        //是否购买首充礼包
        $buyTimesList = array();
        if(!empty($playerFistPayGiftInfo['buy_time_list'])) {
            $buyTimesList = json_decode($playerFistPayGiftInfo['buy_time_list'], true);
        }

        $list = array();
        foreach ($giftList as $giftInfo) {
            $isBuy = !empty($buyTimesList[$giftInfo['id']]) ? 1 : 0;
            if(empty($isBuy)) {
                continue;
            }
            $detailList = array();
            foreach ($giftInfo['reward_details'] as $dayIndex => $rewardDetailId) {
                $playerFistPayGiftRewardInfo = Redis('Activity')->getPlayerFirstPayGiftRewardInfo($activityInfo['id'], $activityInfo['batch_no'], $giftInfo['id'], $dayIndex + 1, $playerId, array('create_time'));
                if(!empty($playerFistPayGiftRewardInfo['create_time'])) {
                    continue;
                }
                $detailList[] = $dayIndex;
            }
            $list[$giftInfo['id']] = $detailList;
        }

        if(empty($list)) {
            return false;
        }
        $data = array(
            'player_id'  => $playerId,
            'gift_reward_list' => $list,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'loginSendFirstPayGiftReward', $data);

        return true;
    }

    /**
     * 登录领取玩家首充礼包未领取奖励
     * @return array|bool
     * @throws Exception
     */
    public function queueLoginSendFirstPayGiftReward($giftRewardList){
        $activityInfo = M('User_Activity')->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_TYPE_FIRST_PAY_GIFT);
        if(empty($activityInfo)) {
            return false;
        }

        $giftList = Static_Data::getActivityFirstPayGiftList($activityInfo['id']);
        if(empty($giftList)) {
            return false;
        }

        foreach ($giftRewardList as $giftId => $days) {
            $giftInfo = $giftList[$giftId];
            $staticMessage = Static_Data::getMessageById($giftInfo['message_id']);
            if(empty($staticMessage)) {
                continue;
            }
            foreach ($days as $dayIndex) {
                $playerFistPayGiftRewardInfo = Redis('Activity')->getPlayerFirstPayGiftRewardInfo($activityInfo['id'], $activityInfo['batch_no'], $giftInfo['id'], $dayIndex + 1, $this->uid, array('create_time'));
                if(!empty($playerFistPayGiftRewardInfo['create_time'])) {
                    continue;
                }
                if(empty($giftInfo['reward_details'][$dayIndex])) {
                    continue;
                }
                M('User_Message')->createPlayerMessage($staticMessage, [], $giftInfo['reward_details'][$dayIndex], 1);
                //保存领奖记录
                Redis('Activity')->setPlayerFirstPayGiftRewardInfo($activityInfo['id'], $activityInfo['batch_no'], $giftId, $dayIndex + 1, $this->uid, array('create_time' => time()), $this->playerExpireTime);
                Redis()->commitMulti();
            }
        }

        Redis()->commitMulti();

        return true;

    }
}