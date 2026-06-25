<?php
//吉祥好物活动
class Model_Redis_ActivityMascotGift extends Model_Redis_Base {
    const PLAYER_ACTIVITY_MASCOT_GIFT = "player_activity_mascot_gift";

    public function getPlayerActivityMascotGift($playerId, $activityId, $batchNo, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_MASCOT_GIFT , $playerId, $activityId, $batchNo));
        $result =  $this->getInfoByKey($key, $fields);
        if(isset($result['reward_list'])){
            $result['reward_list'] = !empty($result['reward_list'])?json_decode($result['reward_list'], true):array();
        }
        return $result;
    }

    //开奖次数++
    public function hincrPlayerActivityMascotGiftNum($playerId, $activityId, $batchNo){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_MASCOT_GIFT , $playerId, $activityId, $batchNo));
        $this->redis->hIncrBy($key, 'open_num', 1);
    }

    /**
     * 玩家活动信息
     * @param $playerId
     * @param $activityId
     * @param array $fields
     * @param $playerExpireTime
     */
    public function setPlayerActivityMascotGift($playerId, $activityId, $batchNo, $data, $playerExpireTime ){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_MASCOT_GIFT , $playerId, $activityId, $batchNo));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }


}