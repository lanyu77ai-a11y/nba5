<?php

class Model_Redis_ActivityDunk extends Model_Redis_Base{
    //扣篮大赛玩家信息
    const PLAYER_ACTIVITY_DUNK = 'player_activity_dunk';

    //玩家参与翻牌子次数排行榜(solid redis 不用reload 不用合服)
    /**
     * 玩家扣篮大赛信息(单次)
     * @var string
     */
    const PLAYER_ACTIVITY_DUNK_DETAIL = 'player_activity_dunk_detail';

    //等待id++
    public function getNewActivityDunkDetailId() {
        return $this->getCreateId(self::PLAYER_ACTIVITY_DUNK_DETAIL);
    }

    public function setPlayerDunkPeriod($activityId, $batchNo, $playerId, $data, $expireTime){
        foreach (array('achieve_list', 'reward_lucky' , 'score_list', 'difficulty_types') as $field){
            if(isset($data[$field]) && is_array($data[$field])){
                $data[$field] = json_encode($data[$field]);
            }
        }
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_DUNK, $playerId, $activityId, $batchNo));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    public function reloadPlayerDunkPeriod($activityId, $batchNo, $playerId, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_DUNK, $playerId, $activityId, $batchNo));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    public function getPlayerDunkPeriod($activityId, $batchNo, $playerId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_DUNK, $playerId, $activityId, $batchNo));
        if(empty($fields)) {
            $result = $this->redis->hGetAll($key);
        } else {
            $result = $this->redis->hMGet($key, $fields);
        }

        foreach (array('achieve_list' , 'reward_lucky' , 'score_list') as $field){
            if(isset($result[$field])){
                $result[$field] = !empty($result[$field])?json_decode($result[$field] , true):array();
            }
        }
        return $result;
    }

    /**
     * 玩家单次扣篮大赛信息
     * @param $period
     * @param int $playerId
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerDunkDetail($id , $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_DUNK_DETAIL, $id));
        if(empty($fields)) {
            $result = $this->redis->hGetAll($key);
        } else {
            $result = $this->redis->hMGet($key, $fields);
        }
        return $result;
    }

    /**
     * 保存玩家单次扣篮大赛信息
     * @param $id
     * @param $data
     * @param $expireTime
     * @return array|bool|int|string
     */
    public function setPlayerDunkDetail($id, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_DUNK_DETAIL, $id));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }
}
