<?php
class Model_User_ActivityCollectFont extends Model_User_Activity {
    private $redis;
    public function __construct(){
        parent::__construct();
        $this->redis = Redis('ActivityCollectFont');
    }

    /**
     * 获取收集进度
     * @param $activityId
     * @return array|int
     * @throws Exception
     */
    public function activityCollectIndex($activityId) {
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_COLLECT_FONT, 'reward_end_time');
        $staticFontList = Static_Data::getActivityCollectFontList($activityId);
        $itemList = $list = array();
        foreach ($staticFontList as $collectFontId) {
            //获取玩家已兑换次数
            $collectFontInfo = Static_Data::getActivityCollectFontInfo($collectFontId);
            $rewardDetail = Static_Data::getRewardDetailInfo($collectFontInfo['reward_detail_id']);
            $collectFontInfo['advance_reward_info'] = tt_get_view_rewards($rewardDetail['awards']);
            $collectFontInfo['use_num'] = $this->redis->getPlayerCollectExchange($activityId, $activityInfo['batch_no'], $this->uid, $collectFontId);
//            M('User_Player')->getItemsNum(array_keys($collectFontInfo['collect_item_ids']));
            $itemInfoList = $rateList = array();
            foreach($collectFontInfo['collect_item_ids'] as $itemId => $needNum) {
                if(!empty($itemList[$itemId])) {
                    $info = $itemList[$itemId];
                } else {
                    $info['has_num'] = M('User_PlayerBag')->getItemNum($itemId);
                    //道具信息
                    $info['team_info'] =  tt_get_item_info(Static_Data::getItemInfo($itemId));
                    $itemList[$itemId] = $info;
                }
                $rateList[] = bcdiv($info['has_num'], $needNum);
                //兑换所需道具数量
                $info['need_num'] = $needNum;
                $itemInfoList[] = $info;
            }
            $collectFontInfo['exchange_num'] = min($rateList);
            if(!empty($collectFontInfo['limit_times'])) {
                $limitTimes = $collectFontInfo['limit_times'] - $collectFontInfo['use_num'];
                $collectFontInfo['exchange_num'] = min($collectFontInfo['exchange_num'], $limitTimes);
            }
            unset($collectFontInfo['collect_item_ids']);
            $collectFontInfo['item_list'] = $itemInfoList;
            $list[] = $collectFontInfo;
        }
        $args = array();
        if(!empty($activityInfo['arg'])) {
            $args = json_decode($activityInfo['arg'], true);
            if(!empty($args['gift_activity_id'])) {
                $staticActivityInfo = Static_Data::getActivityInfo($args['gift_activity_id']);
                $args['image_bg'] = $staticActivityInfo['image_bg'];
            }
        }
        return array(
            'list' => $list,
            'end_time' => $activityInfo['end_time'],
            'reward_end_time' => $activityInfo['reward_end_time'],
            'content' => $activityInfo['content'],
            'image' => $activityInfo['image'],
            'image_bg' => $activityInfo['image_bg'],
            'title' => $activityInfo['title'],
            'args' => $args,
        );
    }

    /**
     * 兑换奖励
     * @param $activityId
     * @param $collectFontId
     * @param $num
     * @return array[]
     * @throws Exception
     */
    public function exchangeCollectReward($activityId, $collectFontId, $num) {
        $this->addLock();
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_COLLECT_FONT, 'reward_end_time');
        //获取玩家已兑换次数
        $collectFontInfo = Static_Data::getActivityCollectFontInfo($collectFontId);
        $useNum = $this->redis->getPlayerCollectExchange($activityId, $activityInfo['batch_no'], $this->uid, $collectFontId);
        if(!empty($collectFontInfo['limit_times'])) {
            if($useNum >= $collectFontInfo['limit_times']) {
                E(Constant_Status::PARAM_ERROR);
            }

            if($useNum + $num > $collectFontInfo['limit_times']) {
                E(Constant_Status::PARAM_ERROR);
            }
        }

        $itemList = $rateList = $exchange = $exchangeResult = array();
        foreach($collectFontInfo['collect_item_ids'] as $itemId => $needNum) {
            if(!empty($itemList[$itemId])) {
                $hasNum = $itemList[$itemId];
            } else {
                $hasNum = M('User_PlayerBag')->getItemNum($itemId);
                $itemList[$itemId] = $hasNum;
            }
            $rateList[] = bcdiv($hasNum, $needNum);
            //兑换消耗的道具
            tt_cost_to_exchange(array(array(Constant_Param::AWARD_TYPE_ITEM, $itemId, $needNum)), $exchange, $num);
        }
        $exchangeNum = min($rateList);
        if($exchangeNum < $num) {
            E(Constant_Status::PARAM_ERROR);
        }

        $rewardDetailInfo = Static_Data::getRewardDetailInfo($collectFontInfo['reward_detail_id']);
        if (!empty($rewardDetailInfo['awards'])) {
            tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange, $num);
        }

        if(!empty($exchange)) {
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        $data = array(
            'num' => $num,
            'create_time' => tt_time(),
        );
        $this->redis->setPlayerCollectExchange($activityId, $activityInfo['batch_no'], $this->uid, $collectFontId, $data, $this->playerExpireTime);

        //活动红点重置
        $flag = M('User_Activity')->resetActivityFlag($activityId, $activityInfo['type'], $activityInfo['pid'], $activityInfo['group'], array('collect_font_id' => $collectFontId, 'num' => $num));
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);

        return array(
            'exchange' => $exchangeResult,
        );

    }

    /**
     * 集字红点
     * @param $activityInfo
     * @param $info
     */
    public function getCollectFontRed($activityInfo, $info) {
        $staticFontList = Static_Data::getActivityCollectFontList($activityInfo['id']);
        $itemList = $list = array();
        $flag = 0;
        foreach ($staticFontList as $collectFontId) {
            $collectFontInfo = Static_Data::getActivityCollectFontInfo($collectFontId);
            //获取玩家已兑换次数
            $uesNum = $this->redis->getPlayerCollectExchange($activityInfo['id'], $activityInfo['batch_no'], $this->uid, $collectFontId);
            if(!empty($collectFontInfo['limit_times']) && $uesNum >= $collectFontInfo['limit_times']) {
                continue;
            }
            $rateList = array();
            foreach($collectFontInfo['collect_item_ids'] as $itemId => $needNum) {
                if(!empty($itemList[$itemId])) {
                    $hasItemNum = $itemList[$itemId];
                } else {
                    $hasItemNum = M('User_PlayerBag')->getItemNum($itemId);
                    $itemList[$itemId] = $hasItemNum;
                }
                if(!empty($info['items'][$itemId])) {
                    $hasItemNum += $info['items'][$itemId];
                }
                $rateList[] = bcdiv($hasItemNum, $needNum);
            }
            //拥有道具可兑换的次数
            $canUseNum = min($rateList);
            if(!empty($info['collect_font_id']) && $collectFontId == $info['collect_font_id']) {
                $canUseNum -= $info['num'];
            }
            if($canUseNum >= 1) {
                $flag = 1;
                break;
            }
        }

        return $flag;
    }

    /**
     * 获得道具除发红点
     * @param $items
     * @return bool
     * @throws Exception
     */
    public function triggerActivityCollectRed($items) {
        $nowTime = tt_time();
        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_COLLECT_FONT);
        if(!empty($activityList)) {
            foreach ($activityList as $staticActivityInfo) {
                if ($nowTime < $staticActivityInfo['start_time'] || $nowTime > $staticActivityInfo['reward_end_time']) {
                    continue;
                }
                $activityId = $staticActivityInfo['id'];
                //活动红点重置
                $flag = M('User_Activity')->resetActivityFlag($activityId, $staticActivityInfo['type'], $staticActivityInfo['pid'], $staticActivityInfo['group'], array('items' => $items));
                M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['activity_list' => [$activityId => $flag]]], [$this->uid]);
            }
        }
        return true;
    }
}
