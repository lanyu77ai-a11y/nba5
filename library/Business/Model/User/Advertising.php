<?php

class Model_User_Advertising extends Model_User_Base {
    /**
     * @desc 获取广告列表页
     */
    public function getList(){
        $nowTime = tt_time();
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ADVERTISING, true);
        $date = date('Ymd', $nowTime);

        $isBuyMonthCard = M('User_MonthCard')->isBuyTypeMonthCard(Model_User_MonthCard::TYPE_ADVERTISING, Model_User_MonthCard::SUBTYPE_ADVERTISING_MONTH);

        //获取广告列表信息
        $list = Static_Data::getAdvertisingList();
        $adList = array();
        if (!empty($list)){
            foreach ($list as $row){
                $adId = $row['id'];
                $staticAdvertisingInfo = Static_Data::getAdvertisingInfo($adId);

                //看到指定次数领取
                $playerAdInfo = Redis('Advertising')->getAdDateInfo($this->uid, $adId, $date, array('times', 'create_time'));
                $rewardDetailIds = explode('|', $staticAdvertisingInfo['reward_detail_ids']);
                $times = (int)$playerAdInfo['times'];
                if (isset($rewardDetailIds[$times])) {
                    $rewardDetailId = $rewardDetailIds[$times];
                } else {
                    $rewardDetailId = end($rewardDetailIds);
                }

                $rewardInfo = array();
                $rewardDetailInfo = Static_Data::getRewardDetailInfo($rewardDetailId);
                if (!empty($rewardDetailInfo)){
                    $rewardInfo = tt_get_view_rewards($rewardDetailInfo['awards']);
                }

                $adList[] = array(
                    'ad_id' => $adId,
                    'watch_num_curr' => (int)$playerAdInfo['times'],
                    'watch_num_limit' => count($rewardDetailIds),
                    'reward_info' => $rewardInfo,
                    'create_time' => (int)$playerAdInfo['create_time'],
                );
            }
        }
        //观影券道具数量
        $hasItemNum = M('User_PlayerBag')->getItemNum($config['watch_cost_item_id']);

        Redis('PlayerExtra')->savePlayerExtra($this->uid, ['advertising_time' => $nowTime], $this->playerExpireTime);
        M('User_Flag')->triggerFlag($this->uid, 'advertising');

        $times = 0;
        $achievementList = [];
        if (!empty($config['achievement_start_time']) && $nowTime >= $config['achievement_start_time']) {
            $playerDateInfo = Redis('PlayerExtra')->getPlayerDate($this->uid, $date, ['advertising_times']);
            $times = (int)$playerDateInfo['advertising_times'];

            //后加的成就奖励,可能上线当天要隐藏
            $staticAchievementList = Static_Data::getAdvertisingAchievementList();
            $ids = array_column($staticAchievementList, 'id');
            $playerAchievements = Redis('Advertising')->getAchievementInfos($this->uid, $date, $ids, ['reward_time']);
            foreach ($staticAchievementList as $k => $staticAchievement) {
                $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticAchievement['reward_detail_id']);
                $rewardList = tt_get_view_rewards($rewardDetailInfo['awards']);
                $achievementList[] = [
                    'id' => $staticAchievement['id'],
                    'times' => $staticAchievement['times'],
                    'reward_list' => $rewardList,
                    'is_finish' => $times >= $staticAchievement['times'] ? 1 :0,
                    'is_received' => $playerAchievements[$k]['reward_time'] ? 1 : 0,
                ];
            }
        }

        return array(
            'ad_list' => $adList,
            'cooling_time' => $config['cooling_time'],
            'has_item_num' => $hasItemNum,
            'has_month_card' => $isBuyMonthCard ? 1 : 0,
            'watch_cost_type' => $config['watch_cost_type'],
            'item_info' => tt_get_item_info(Static_Data::getItemInfo($config['watch_cost_item_id'])),
            'cost_ticket_num' => $config['watch_cost_ticket_num'],
            'achievement_list' => $achievementList,
            'achievement_times' => $times,
        );
    }

    /**
     * 开始观看
     * @param $adId
     * @return array
     * @throws Exception
     */
    public function watchStart($adId)
    {
        $this->addLock();
        //开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_ADVERTISING)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $date = date('Ymd');
        $nowTime = tt_time();

        $isBuyMonthCard = M('User_MonthCard')->isBuyTypeMonthCard(Model_User_MonthCard::TYPE_ADVERTISING, Model_User_MonthCard::SUBTYPE_ADVERTISING_MONTH);

        $exchange = [];
        if ($isBuyMonthCard) {
            $this->_watchFinish($adId, $exchange, true);
            $type = 3;
        } else {
            //观影券道具数量
            $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ADVERTISING, true);
            $hasItemNum = M('User_PlayerBag')->getItemNum($config['watch_cost_item_id']);
            if ($hasItemNum >= $config['watch_cost_ticket_num']) {
                //--1.扣除观影券
                tt_cost_to_exchange(array(array($config['watch_cost_type'], $config['watch_cost_item_id'], $config['watch_cost_ticket_num'])), $exchange);
                $this->_watchFinish($adId, $exchange, true);
                $type = 2;
            } else {
                Redis('Advertising')->setAdDateInfo($this->uid, $adId, $date, array('create_time' => $nowTime));
                $type = 1;
            }
        }

        //增加资源
        $exchangeResult = [];
        if ($exchange) {
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        return array(
            'type' => $type,    //1=观看广告 2=观影券抵扣 3=月卡
            'exchange' => $exchangeResult,
        );
    }

    /**
     * @desc 看完广告(免费)
     * @param $adId
     * @return int|array
     * @throws Exception
     */
    public function watchFinish($adId){
        $this->addLock();
        //开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_ADVERTISING)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        //观看完成
        $exchange = array();
        $this->_watchFinish($adId, $exchange, false);

        //增加资源
        $exchangeResult = [];
        if ($exchange) {
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        return array(
            'exchange' => $exchangeResult,
        );
    }

    /**
     * 领取每日成就奖励
     * @param $achievementId
     * @return array
     * @throws Exception
     */
    public function receiveAchievement($achievementId) {
        $staticAchievement = Static_Data::getAdvertisingAchievementInfo($achievementId);
        if (!$staticAchievement || !$staticAchievement['state']) {
            E(Constant_Status::PARAM_ERROR);
        }

        $date = date('Ymd');
        $playerAchievements = Redis('Advertising')->getAchievementInfos($this->uid, $date, [$achievementId], ['reward_time']);
        if (!empty($playerAchievements[0]['reward_time'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $playerDateInfo = Redis('PlayerExtra')->getPlayerDate($this->uid, $date, ['advertising_times']);
        if ((int)$playerDateInfo['advertising_times'] < $staticAchievement['times']) {
            E(Constant_Status::PARAM_ERROR);
        }

        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticAchievement['reward_detail_id']);
        if (empty($rewardDetailInfo)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        $nowTime = tt_time();
        Redis('Advertising')->setAchievementInfo($this->uid, $date, $achievementId, ['reward_time' => $nowTime]);

        return [
            'exchange' => $exchangeResult,
        ];
    }

    /**
     * @desc 观看完成
     * @param $adId
     * @param $exchange
     * @param $noCd
     * @return bool|int
     */
    private function _watchFinish($adId, &$exchange, $noCd = false){
        //获取静态数据
        $staticAdvertisingInfo = Static_Data::getAdvertisingInfo($adId);
        if (empty($staticAdvertisingInfo)){
            E(Constant_Status::PARAM_ERROR);
        }

        $nowTime = tt_time();
        $date = date('Ymd');
        //获取玩家广告数据
        $playerAdDateInfo = Redis('Advertising')->getAdDateInfo($this->uid, $adId, $date, array('times', 'create_time'));
        if (!$noCd) {
            //获取配置信息
            $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ADVERTISING, true);
            if(empty($config['cooling_time'])) {
                E(Constant_Status::CONFIG_ERROR);
            }

            //这里不能做验证,广告时间不一致,前端调用即可相信
            /*if(!empty($playerAdDateInfo['create_time']) && $nowTime < $playerAdDateInfo['create_time'] + $config['cooling_time']) {
                E(Constant_Status::WATCH_AD_COOLING);
            }*/
        }

        $times = (int)$playerAdDateInfo['times'];
        $rewardDetailIds = explode('|', $staticAdvertisingInfo['reward_detail_ids']);
        if (!isset($rewardDetailIds[$times])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $rewardDetailId = $rewardDetailIds[$times];

        //领取对应的奖励
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($rewardDetailId);
        if (empty($rewardDetailInfo)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        Redis('Advertising')->setAdDateInfo($this->uid, $adId, $date, array('times' => $times + 1, 'create_time' => $nowTime));

        $playerDateInfo = Redis('PlayerExtra')->getPlayerDate($this->uid, $date, ['advertising_times']);
        Redis('PlayerExtra')->setPlayerDate($this->uid, $date, ['advertising_times' => (int)$playerDateInfo['advertising_times'] + 1]);

        //返回结果
        return true;
    }

    /**
     * 广告红点
     * @return int[]
     */
    public function queueUpdateFlag() {
        $flag = 0;
        if (M('User_Function')->isOpen(Model_User_Function::SWITCH_ADVERTISING)) {
            $zeroTime = tt_today_zero();
            $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, ['advertising_time']);
            if ((int)$playerExtraInfo['advertising_time'] < $zeroTime) {
                $flag = 1;
            }

            if (!$flag) {
                $nowTime = tt_time();
                $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ADVERTISING, true);
                if (!empty($config['achievement_start_time']) && $nowTime >= $config['achievement_start_time']) {
                    $date = date('Ymd');
                    $playerDateInfo = Redis('PlayerExtra')->getPlayerDate($this->uid, $date, ['advertising_times']);
                    if ($playerDateInfo['advertising_times']) {
                        $staticAchievementList = Static_Data::getAdvertisingAchievementList();
                        $ids = array_column($staticAchievementList, 'id');
                        $playerAchievements = Redis('Advertising')->getAchievementInfos($this->uid, $date, $ids, ['reward_time']);
                        foreach ($staticAchievementList as $k => $staticAchievement) {
                            if ((int)$playerDateInfo['advertising_times'] >= $staticAchievement['times'] && !$playerAchievements[$k]['reward_time']) {
                                $flag = 1;
                                break;
                            }
                        }
                    }
                }
            }
        }

        M('User_Flag')->setPlayerFlag(['advertising' => $flag]);
        Redis()->commitMulti();
        return array('advertising' => $flag);
    }
}