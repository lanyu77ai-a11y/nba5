<?php
class Model_Redis_ActivityFund extends Model_Redis_Base {
    /**
     * 基金购买列表（根据订单表查询回写redis，不用入库）
     */
    const PLAYER_ACTIVITY_FUND = 'player_activity_fund';

    /**
     * 基金奖励领取列表(入库)
     */
    const PLAYER_ACTIVITY_FUND_REWARD_LIST = 'player_fund_reward_list';

    /**
     * 基金未购买的等级红点（基金首页写入 ，不用入库）
     */
    //const PLAYE_ACTIVITYR_FUND_ONCE_RED = 'player_fund_once_red';

    /**
     * 获取基金奖励记录
     * @param $activityId
     * @param $type
     * @param $conditionType
     * @param $playerId
     * @param $num
     * @return float
     */
    public function getPlayerFundReceived($activityId , $type , $conditionType, $num, $playerId) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_FUND_REWARD_LIST, $playerId, $activityId, $type));
        $info = $this->redis->hGet($key, 'condition_type_'.$conditionType , true);
        $result = 0;
        if(!empty($info[$num])){
            $result = $info[$num];
        }
        return $result;
    }

    /**
     * 添加领取基金奖励记录
     * @param $activityId
     * @param $type
     * @param $conditionType
     * @param $num
     * @param int $playerId
     * @param $expireTime
     * @return int|void
     */
    public function addPlayerFundReviced($activityId, $type, $conditionType, $num, $playerId, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_FUND_REWARD_LIST, $playerId, $activityId, $type));
        $info = $this->redis->hGet($key, 'condition_type_'.$conditionType , true);
        $info[$num] = tt_time();
        $this->redis->hSet($key, 'condition_type_'.$conditionType, $info, true);
        if($expireTime > 0){
            $this->redis->expireAt($key, $expireTime);
        }
    }

    /**
     * 设置玩家未购买基金战力段位，（显示红点）
     * @param $activityId
     * @param $type
     * @param $data
     * @param $playerId
     * @param $conditionType
     * @param $expireTime

    public function setClickFundNum($activityId, $type, $data, $playerId, $conditionType, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYE_ACTIVITYR_FUND_ONCE_RED, $playerId, $activityId, $type));
        $this->redis->hSet($key, 'condition_type_'.$conditionType , $data, true);
        $this->redis->expireAt($key , $expireTime);
    }
     */
    /**
     * 获取基金红点数
     * @param $playerId
     * @param $activityId
     * @param $type
     * @param $conditionType
     * @return array|bool|string

    public function getClickFundNum($playerId, $activityId, $type, $conditionType){
        $key = tt_create_rkey(array(self::PLAYE_ACTIVITYR_FUND_ONCE_RED, $playerId, $activityId, $type));
        return $this->redis->hGet($key, 'condition_type_'.$conditionType , true);
    }
     */
    /**
     * 获取用户基金
     * @param $playerId
     * @param $activityId
     * @param $type
     * @return array|bool|int|string
     */
    public function getPlayerFund($playerId, $activityId, $type){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_FUND, $playerId, $activityId));
        return $this->redis->hGet($key, $type);
    }

    /**
     * 增加购买基金到redis
     * @param $activityId
     * @param $type
     * @param $playerId
     * @param $expireTime
     */
    public function setPlayerFund($activityId, $type, $playerId, $expireTime, $buyTime = 0) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_FUND, $playerId, $activityId));
        if(empty($buyTime)){
            $buyTime = tt_time();
        }
        $this->redis->hSet($key, $type, $buyTime);
        if($expireTime > 0 ){
            $this->redis->expireAt($key , $expireTime);
        }
    }
}
