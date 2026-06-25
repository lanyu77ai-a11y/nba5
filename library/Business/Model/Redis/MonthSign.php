<?php
class Model_Redis_MonthSign extends Model_Redis_Base {
    /**
     * 用户月签到登录数
     */
    const TABLE_PLAYER_MONTH_SIGN = 'player_month_sign';

    /**
     * 用户月签到记录
     */
    const TABLE_PLAYER_MONTH_SIGN_DAY = 'player_month_sign_day';

    /**
     * 月签到每日一次key
     */
    const PLAYER_MONTH_SIGN_DATE = 'player_month_sign_date';

    /**
     * 解锁月签到的用户id
     */
    const UNLOCK_MONTH_SIGN_PLAYER_LIST = 'unlock_month_sign_player_list';

    /**
     * 设置用户月签到+1
     * @param $playerId
     * @param $activityId
     * @param $field
     * @param int $incrNum
     * @param $playerExpireTime
     */
    public function hIncrPlayerMonthSign($playerId, $activityId, $field, $incrNum, $playerExpireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_MONTH_SIGN, $playerId, $activityId]);
        $this->redis->hIncrBy($key, $field, $incrNum);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /**
     * 获取用户月签到活动记录
     * @param $playerId
     * @param $activityId
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerMonthSign($playerId, $activityId, $fields=[]){
        $key = tt_create_rkey([self::TABLE_PLAYER_MONTH_SIGN, $playerId, $activityId]);
        return $this->getInfoByKey($key, $fields);
    }

    /**
     * 设置用户月签到活动记录
     * @param $playerId
     * @param $activityId
     * @param array $fields
     * @param $playerExpireTime
     */
    public function setPlayerMonthSign($playerId, $activityId, $fields, $playerExpireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_MONTH_SIGN, $playerId, $activityId]);
        $this->redis->hMset($key, $fields);
        $this->redis->expireAt($key, $playerExpireTime);
    }


    /**
     * 设置用户月签到每日记录
     * @param $playerId
     * @param $detailId
     * @param $field
     * @param $expireTime
     */
    public function setPlayerMonthSignDay($playerId, $activityId, $detailId, $field, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_MONTH_SIGN_DAY, $playerId, $activityId, $detailId]);
        $this->redis->hMset($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 设置用户月签到每日领奖次数+1
     * @param $playerId
     * @param $detailId
     * @param $field
     * @param $expireTime
     */
    public function hIncrPlayerMonthSignDayNum($playerId, $activityId, $detailId, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_MONTH_SIGN_DAY, $playerId, $activityId, $detailId]);
        $this->redis->hIncrBy($key, 'reward_num', 1);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 获取用户月签到领取数据
     * @param $playerId
     * @param $detailId
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerMonthSignDay($playerId, $activityId, $detailId, $fields=[]){
        $key = tt_create_rkey([self::TABLE_PLAYER_MONTH_SIGN_DAY, $playerId, $activityId, $detailId]);
        return $this->getInfoByKey($key, $fields);
    }

    /**
     * 获取玩家本次活动所有的签到记录
     * @param $playerId
     * @param $ids
     * @param $field
     * @return array|false|void
     * @throws Exception
     */
    public function getPlayerMonthSignDayByIds($playerId, $activityId, $ids, $field){
        $keys = [];
        foreach ($ids as $id) {
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_MONTH_SIGN_DAY, $playerId, $activityId, $id]);
        }
        return $this->redis->pipeline($keys, 'hGet', $field);
    }

    /**
     * 获取用户月签到每日一次
     * @param $playerId
     * @param $activityId
     * @param $ymd
     * @return array|bool|string
     */
    public function getPlayerMonthSignOneDay($playerId, $activityId, $ymd){
        $key = tt_create_rkey([self::PLAYER_MONTH_SIGN_DATE, $playerId, $activityId, $ymd]);
        return $this->redis->get($key);
    }

    /**
     * 设置用户月签到每日一次
     * @param $playerId
     * @param $activityId
     * @param $ymd
     * @param $value
     */
    public function setPlayerMonthSignOneDay($playerId, $activityId, $ymd, $value){
        $key = tt_create_rkey([self::PLAYER_MONTH_SIGN_DATE, $playerId, $activityId, $ymd]);
        $this->redis->set($key, $value);
        $this->redis->expireAt($key, strtotime($ymd)+ 172800);
    }

    /**
     * 加入解锁玩家列表
     * @param $activityId
     * @param $playerId
     * @param $unlockTime
     * @param $expireSeconds
     */
    public function addUnlockPlayerList($activityId, $playerId, $unlockTime, $expireSeconds){
        $key = tt_create_rkey(array(self::UNLOCK_MONTH_SIGN_PLAYER_LIST, $activityId));
        $this->solidRedis->zAdd($key, $unlockTime, $playerId);
        if($expireSeconds > 0){
            $this->solidRedis->expire($key, $expireSeconds);
        }
    }

    /**
     * 获取解锁玩家列表
     * @param $activityId
     * @return array|void
     */
    public function getUnlockPlayerList($activityId){
        $key = tt_create_rkey(array(self::UNLOCK_MONTH_SIGN_PLAYER_LIST, $activityId));
        $result = $this->solidRedis->zRange($key, 0, -1);
        return $result;
    }

    /**
     * 补发付费月签到奖励
     * @param int $playerId
     */
    public function triggerSendMonthSignRewrad($activityId){
        $data = array(
            'activity_id' => $activityId,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $activityId, 'sendMonthSignReward', $data);
    }
}
