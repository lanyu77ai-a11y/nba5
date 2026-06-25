<?php
class Model_Redis_ActivityTimeLimit extends Model_Redis_Base {

    //玩家限时首充
    const PLAYER_ACTIVITY_TIME_LIMIT = 'player_activity_time_limit';

    /**
     * [getTimeLimitActivityTime 获取]
     * @param $playerId
     * @param $id
     * @param $type
     * @return int
     * @Author: Lvzhaoxing
     * @Time: 2023/6/13   14:10
     */
    public function getTimeLimitActivityTime($playerId, $id, $type){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TIME_LIMIT, $id , $type));
        return (int)$this->redis->hGet($key , $playerId);
    }

    /**
     * 设置首充限时任务过期时间
     * @param int $period
     * @param int $userCode
     * @param int $time
     * @return void
     */
    public function setTimeLimitActivityTime($playerId, $id,  $time , $endTime , $type)
    {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TIME_LIMIT , $id , $type));
        $this->redis->hSet($key, $playerId , $time);
        if($this->redis->ttl($key) < 0){
            $expireTime = $endTime - tt_time() + 86400 * 7;
            $this->redis->expire($key , $expireTime);
        }
    }
}
