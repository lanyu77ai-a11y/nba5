<?php
class Model_Redis_MonthCard extends Model_Redis_Base {
    //玩家月卡信息
    const TABLE_PLAY_MONTH_CARD   = 'player_month_card';

    //购买活动月卡玩家id
    const UNLOCK_ACTIVITY_MONTH_CARD_PLAYER_LIST = 'unlock_activity_month_card_list';


    /**
     * 获取玩家月卡信息
     * @param $playerId
     * @param $monthCardId
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerMonthCard($playerId, $monthCardId, $fields = array()) {
        $key = tt_create_rkey(array(self::TABLE_PLAY_MONTH_CARD, $playerId, $monthCardId));
        return $this->getInfoByKey($key, $fields);
    }

    /**
     * 保存玩家月卡信息
     * @param $playerId
     * @param $monthCardId
     * @param array $fields
     * @return array|bool|int|string
     */
    public function setPlayerMonthCard($playerId, $monthCardId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::TABLE_PLAY_MONTH_CARD, $playerId, $monthCardId));
        $this->redis->hMSet($key, $data);
        if($expireTime >0){
            $this->redis->expireAt($key, $expireTime);
        }
    }

    /**
     * 增加玩家月卡领奖次数
     * @param $playerId
     * @param $monthCardId
     * @param int $dataTimes
     */
    public function addPlayerMonthCardTimes($playerId, $monthCardId, $times = 1) {
        $key = tt_create_rkey(array(self::TABLE_PLAY_MONTH_CARD, $playerId, $monthCardId));
        $this->redis->hIncrBy($key , 'reward_times', $times);
    }

    /**
     * @desc 玩家月卡计数
     * @param $playerId
     * @param $monthCardId
     * @param $filed
     * @param $times
     * @return void
     */
    public function hIncrByPlayerMonthCardTimes($playerId, $monthCardId, $filed, $times) {
        $key = tt_create_rkey(array(self::TABLE_PLAY_MONTH_CARD, $playerId, $monthCardId));
        $this->redis->hIncrBy($key, $filed, $times);
    }

    /**
     * 新增解锁活动月卡玩家列表
     * @param $activityId
     * @param $monthCardId
     * @param $playerId
     * @param $expireSeconds
     */
    public function addActivityMonthPlayerList($activityId, $monthCardId ,$playerId, $expireSeconds){
        $key = tt_create_rkey(array(self::UNLOCK_ACTIVITY_MONTH_CARD_PLAYER_LIST, $activityId, $monthCardId));
        $this->solidRedis->sAdd($key, $playerId);
        if($expireSeconds > 0){
            $this->solidRedis->expire($key, $expireSeconds);
        }
    }

    /**
     * 获取解锁活动月卡玩家列表
     * @param $activityId
     * @param $monthCardId
     * @return array
     */
    public function getActivityMonthPlayerList($activityId, $monthCardId){
        $key = tt_create_rkey(array(self::UNLOCK_ACTIVITY_MONTH_CARD_PLAYER_LIST, $activityId, $monthCardId));
        $result = $this->solidRedis->sMembers($key);
        return $result;
    }

    /**
     * 补发活动月卡奖励
     * @param int $playerId
     */
    public function triggerSendActivityMonthCardRewrad($activityId){
        $data = array(
            'activity_id' => $activityId,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $activityId, 'sendActivityMonthCardReward', $data);
    }

}
