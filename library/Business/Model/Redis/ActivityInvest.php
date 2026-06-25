<?php
//商业风险投资
class Model_Redis_ActivityInvest extends Model_Redis_Base{

    const TABLE_PLAYER_ACTIVITY_INVEST = "player_activity_invest";

    /**
     * 获取玩家投资详情
     */
    public function getPlayerActivityTypeInvest($playerId, $activityId, $type, $subType, $fields=[]) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_ACTIVITY_INVEST, $playerId, $activityId, $type, $subType));
        $result =  $this->getInfoByKey($key, $fields);
        return $result;
    }

    //保存玩家投资信息
    public function setPlayerActivityTypeInvest($playerId, $activityId, $type, $subType, $data, $expireTime) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_ACTIVITY_INVEST, $playerId, $activityId, $type, $subType));
        $this->redis->hMSet($key, $data);
        if($expireTime > 0){
            $this->redis->expireAt($key, $expireTime);
        }
    }

    //保存玩家投资信息次数
    public function hinPlayerActivityTypeInvest($playerId, $activityId, $type, $subType, $addNum, $expireTime) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_ACTIVITY_INVEST, $playerId, $activityId, $type, $subType));
        $this->redis->hIncrBy($key, 'buy_num', $addNum);
        if($expireTime > 0){
            $this->redis->expireAt($key, $expireTime);
        }
    }




}
