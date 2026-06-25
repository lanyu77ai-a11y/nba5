<?php
class Model_Redis_Buff extends Model_Redis_Base {

    const PLAYER_LINEUP_MEMBER_DAY_BUFF = 'player_lineup_member_day_buff';
    const PLAYER_MEMBER_DAY_BUFF_LIST   = 'player_member_day_buff_list'; //玩家球员状态
    const PLAYER_DAY_BUFF               = 'player_day_buff';//玩家每日buff信息

    /**
     * @desc 获取阵容buff临时信息(未操作放弃保存的buff)
     * @param $lineupId
     * @param $date
     * @param array $fields
     * @return int|mixed
     */
    public function getPlayerLineupMemberDayBuffInfo($lineupId, $date, array $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_LINEUP_MEMBER_DAY_BUFF, $lineupId, $date));
        return $this->getInfoByKey($key, $fields);
    }

    /**
     * @desc 保存阵容buff临时信息(未操作放弃保存的buff)
     * @param $lineupId
     * @param $date
     * @param $fields
     * @param $ttl
     * @return int|mixed
     */
    public function setPlayerLineupMemberDayBuffInfo($lineupId, $date, $fields, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_LINEUP_MEMBER_DAY_BUFF, $lineupId, $date));
        $this->redis->hMSet($key, $fields);
        $this->redis->expire($key, $ttl);
    }


    /**
     * @desc 获取玩家球员状态
     * @param $playerId
     * @param $date
     * @return array|bool|int|string
     */
    public function getPlayerMemberDayBuffList($playerId, $date){
        $key = tt_create_rkey(array(self::PLAYER_MEMBER_DAY_BUFF_LIST, $playerId, $date));
        return $this->redis->get($key, true);
    }

    /**
     * @desc 设置玩家球员状态
     * @param $playerId
     * @param $date
     * @param $data
     * @param $ttl
     */
    public function setPlayerMemberDayBuffList($playerId, $date, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_MEMBER_DAY_BUFF_LIST, $playerId, $date));
        $this->redis->set($key, $data, true);
        $this->redis->expire($key, $ttl);
    }

    /**
     * @desc    获取玩家每日buff信息
     * @param   $playerId      int  玩家ID
     * @param   $date          int  日期
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerDayBuffInfo($playerId, $date, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_DAY_BUFF, $playerId, $date));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家每日buff信息
     * @param   $playerId      int      玩家ID
     * @param   $date          int      日期
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerDayBuffInfo($playerId, $date, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_DAY_BUFF, $playerId, $date));

        if(isset($data['refresh_num'])) {
            if (!empty($data['refresh_num'])){
                $this->redis->hIncrBy($key, 'refresh_num', $data['refresh_num']);
            }
            unset($data['refresh_num']);
        }

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expire($key, $ttl);
    }
}
