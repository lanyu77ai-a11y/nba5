<?php
class Model_Redis_ActivityInspire extends Model_Redis_Base{

    const TABLE_PLAYER_ACTIVITY_INSPIRE = "player_activity_inspire";
    const TABLE_PLAYER_ACTIVITY_INSPIRE_DETAIL = "player_activity_inspire_detail";

    /**
     * 获得玩家球队激励信息
     * @param $id
     * @return int
     */
    public function getPlayerActivityInspire($playerId, $activityId, $fields=[]) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_ACTIVITY_INSPIRE , $playerId, $activityId));
        $result =  $this->getInfoByKey($key, $fields);
        if(isset($result['show_list'])){
            $result['show_list'] = !empty($result['show_list'])?json_decode($result['show_list'], true):array();
        }
        if(isset($result['view_list'])){
            $result['view_list'] = !empty($result['view_list'])?json_decode($result['view_list'], true):array();
        }
        return $result;
    }

    /**
     * 设置玩家球队激励信息
     * @param $playerId
     * @param $activityId
     * @param array $fields
     * @param $playerExpireTime
     */
    public function setPlayerActivityInspire($playerId, $activityId, $fields, $playerExpireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_ACTIVITY_INSPIRE , $playerId, $activityId));
        $this->redis->hMset($key, $fields);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /**
     * 获得玩家球队激励详情
     * @param $id
     * @return int
     */
    public function getPlayerActivityInspireDetail($playerId, $activityId, $condition, $fields=[]) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_ACTIVITY_INSPIRE_DETAIL , $playerId, $activityId, $condition));
        return $this->getInfoByKey($key, $fields);
    }

    /**
     * 设置玩家球队激励详情
     * @param $playerId
     * @param $activityId
     * @param $condition
     * @param array $fields
     * @param $playerExpireTime
     */
    public function setPlayerActivityInspireDetail($playerId, $activityId, $condition,  $fields, $playerExpireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_ACTIVITY_INSPIRE_DETAIL , $playerId, $activityId, $condition));
        $this->redis->hMset($key, $fields);
        $this->redis->expireAt($key, $playerExpireTime);
    }
}