<?php
class Model_Reload_ActivityTreasure extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $nowTime = tt_time();
        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_TYPE_TREASURE);
        if(!empty($activityList)) {
            foreach ($activityList as $staticActivityInfo) {
                if ($nowTime < $staticActivityInfo['start_time'] || $nowTime > $staticActivityInfo['reward_end_time']) {
                    continue;
                }

                $batchNo = date('Ymd', $staticActivityInfo['start_time']);
                $key = tt_create_rkey(array(Model_Redis_ActivityTreasure::PLAYER_ACTIVITY_TREASURE, $staticActivityInfo['id'], $batchNo, $playerId));
                $this->redis->expireAt($key, $expireTime);

                //玩家重置次数
                $playerMonopolyInfo = Redis('ActivityTreasure')->getPlayerTreasure($staticActivityInfo['id'], $batchNo, $playerId, array('gift_times', 'shop_times', 'move_num'));
                $giftTimes = (int)$playerMonopolyInfo['gift_times'];
                if(!empty($giftTimes)) {
                    for ($i = 1; $i <= $giftTimes; $i++) {
                        $giftInfo = Redis('ActivityTreasure')->getPlayerTreasureGift($staticActivityInfo['id'], $batchNo, $playerId, $i);
                        if(empty($giftInfo)) {
                            continue;
                        }

                        $staticGiftInfo = Static_Data::getActivityTreasureGiftInfo($giftInfo['gift_id']);
                        $giftInfo['end_time'] = $giftInfo['create_time'] + $staticGiftInfo['valid_times'];
                        if($giftInfo['end_time'] < time()) {
                            continue;
                        }
                        $key = tt_create_rkey(array(Model_Redis_ActivityTreasure::PLAYER_ACTIVITY_TREASURE_GIFT, $staticActivityInfo['id'], $batchNo, $playerId, $i));
                        $this->redis->expireAt($key, $expireTime);
                    }
                }
                $shopTimes = (int)$playerMonopolyInfo['shop_times'];
                if(!empty($shopTimes)) {
                    $args = json_decode($staticActivityInfo['arg'], true);
                    for ($j = 1; $j <= $shopTimes; $j++) {
                        $shopInfo = Redis('ActivityTreasure')->getPlayerTreasureShop($staticActivityInfo['id'], $batchNo, $playerId, $j);
                        if(empty($shopInfo)) {
                            continue;
                        }

                        if($shopInfo['create_time'] + $args['valid_times'] < time()) {
                            continue;
                        }
                        $key = tt_create_rkey(array(Model_Redis_ActivityTreasure::PLAYER_ACTIVITY_TREASURE_SHOP, $staticActivityInfo['id'], $batchNo, $playerId, $j));
                        $this->redis->expireAt($key, $expireTime);
                    }
                }
                $pointsRewardList = Static_Data::getPointsRewardList(Constant_Param::ACTIVITY_TREASURE_POINTS_TYPE, $staticActivityInfo['id']);
                foreach ($pointsRewardList as $pointsRewardId) {
                    $key = tt_create_rkey(array(Model_Redis_ActivityTreasure::PLAYER_ACTIVITY_TREASURE_POINTS_REWARD, $staticActivityInfo['id'], $batchNo, $playerId, $pointsRewardId));
                    $this->redis->expireAt($key, $expireTime);
                }

            }
        }
        $this->commitMulti();
    }

    /**
     * 从数据库重新加载玩家武将数据至redis
     * @param $playerId
     * @param $expireTime
     * @return bool
     * @throws Exception
     */
    public function reload($playerId, $expireTime){
        $nowTime = tt_time();
        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_TYPE_TREASURE);
        if(!empty($activityList)) {
            foreach ($activityList as $staticActivityInfo) {
                if ($nowTime < $staticActivityInfo['start_time'] || $nowTime > $staticActivityInfo['reward_end_time']) {
                    continue;
                }
                $batchNo = date('Ymd', $staticActivityInfo['start_time']);
                $info = Dao("Game_PlayerActivityTreasure")->find('activity_id = ? and batch_no = ? and player_id = ? ', array($staticActivityInfo['id'], $batchNo, $playerId));
                if(!empty($info)) {
                    unset($info['id']);
                    Redis('ActivityTreasure')->reloadPlayerTreasure($staticActivityInfo['id'], $batchNo, $playerId, $info, $expireTime);

                    //礼包
                    $giftList = Dao("Game_PlayerActivityTreasureGift")->query('activity_id = ? and batch_no = ? and player_id = ? ', array($staticActivityInfo['id'], $batchNo, $playerId));
                    if(!empty($giftList)) {
                        foreach ($giftList as $giftInfo) {
                            unset($giftInfo['id']);
                            Redis('ActivityTreasure')->setPlayerTreasureGift($staticActivityInfo['id'], $batchNo, $playerId, $giftInfo['times'], $giftInfo, $expireTime);
                        }
                    }

                    //商店
                    $shopList = Dao("Game_PlayerActivityTreasureShop")->query('activity_id = ? and batch_no = ? and player_id = ? ', array($staticActivityInfo['id'], $batchNo, $playerId));
                    if (!empty($shopList)) {
                        foreach ($shopList as $shopInfo) {
                            unset($shopInfo['id']);
                            Redis('ActivityTreasure')->setPlayerTreasureShop($staticActivityInfo['id'], $batchNo, $playerId, $shopInfo['times'], $shopInfo, $expireTime);
                        }
                    }
                }

                $receiveList = Dao("Game_PlayerActivityTreasurePointsReward")->query('activity_id = ? and batch_no = ? and player_id = ? ', array($staticActivityInfo['id'], $batchNo, $playerId));
                if(!empty($receiveList)) {
                    foreach ($receiveList as $receiveInfo) {
                        unset($receiveInfo['id']);
                        Redis('ActivityTreasure')->setPlayerTreasurePointsReward($staticActivityInfo['id'], $batchNo, $playerId, $receiveInfo['points_id'], $receiveInfo, $expireTime);
                    }
                }
            }
        }
        $this->commitMulti();
        return true;
    }

}
