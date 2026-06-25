<?php
class Model_Reload_ActivityGiftChains extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $nowTime = tt_time();
        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_TYPE_GIFT_CHAIN);
        if(!empty($activityList)) {
            foreach ($activityList as $staticActivityInfo) {
                if ($nowTime < $staticActivityInfo['start_time'] || $nowTime > $staticActivityInfo['reward_end_time']) {
                    continue;
                }
                $giftList = Static_Data::getActivityGiftChainList($staticActivityInfo['id']);
                $batchNo = date('Ymd', $staticActivityInfo['start_time']);
                foreach ($giftList as $index => $giftChainId) {
                    $key = tt_create_rkey(array(Model_Redis_Activity::PLAYER_ACTIVITY_GIFT_CHAIN, $staticActivityInfo['id'], $batchNo, $playerId, $giftChainId));
                    $this->redis->expireAt($key, $expireTime);
                }
                $key = tt_create_rkey(array(Model_Redis_Activity::PLAYER_ACTIVITY_GIFT_CHAIN_PROGRESS, $staticActivityInfo['id'], $batchNo, $playerId));
                $this->redis->expireAt($key, $expireTime);
            }
        }
        $this->commitMulti();
    }

    /**
     * 从数据库重新加载玩家数据至redis
     * @param $playerId
     * @param $expireTime
     * @return bool
     * @throws Exception
     */
    public function reload($playerId, $expireTime){
        $activityList = Static_Data::getTypeActivityList($this->serverId, Constant_Param::ACTIVITY_TYPE_GIFT_CHAIN);
        $nowTime = tt_time();
        if(!empty($activityList)) {
            foreach ($activityList as $staticActivityInfo) {
                if ($nowTime < $staticActivityInfo['start_time'] || $nowTime > $staticActivityInfo['reward_end_time']) {
                    continue;
                }
                $giftList = Static_Data::getActivityGiftChainList($staticActivityInfo['id']);
                $batchNo = date('Ymd', $staticActivityInfo['start_time']);
                foreach ($giftList as $index => $giftChainId) {
                    $playerActivityGiftChain = Dao("Game_PlayerActivityGiftChain")->find('activity_id = ? and batch_no = ? and player_id = ? and gift_chain_id = ?', array($staticActivityInfo['id'], $batchNo, $playerId, $giftChainId));
                    if(!empty($playerActivityGiftChain)) {
                        unset($playerActivityGiftChain['id']);
                        Redis('Activity')->setPlayerGiftChain($staticActivityInfo['id'], $batchNo, $playerId, $giftChainId, $playerActivityGiftChain, $expireTime);
                    }

                }

                $playerActivityGiftChainsProgress = Dao("Game_PlayerActivityGiftChainProgress")->find('activity_id = ? and batch_no = ? and player_id = ?', array($staticActivityInfo['id'], $batchNo, $playerId));
                if(!empty($playerActivityGiftChainsProgress)) {
                    unset($playerActivityGiftChainsProgress['id']);
                    Redis('Activity')->setGiftChainPlayerProgress($staticActivityInfo['id'], $batchNo, $playerId, $playerActivityGiftChainsProgress, $expireTime);
                }
            }
            $this->commitMulti();
        }

        return true;
    }

}
