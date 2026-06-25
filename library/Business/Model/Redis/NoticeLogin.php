<?php
class Model_Redis_NoticeLogin extends Model_Redis_Base {

    //玩家公告表
    const PLAYER_NOTICE_LOGIN_KEY                          = 'player_notice_login';


    /**
     * @desc    获取玩家登录公告
     * @param   $playerId                   int  玩家ID
     * @param   $staticNoticeLoginId        int  类型
     * @param   $day                        int  日期
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerNoticeLoginInfo($playerId, $staticNoticeLoginId, $day, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_NOTICE_LOGIN_KEY, $playerId, $staticNoticeLoginId, $day));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家登录公告
     * @param   $playerId                   int     玩家ID
     * @param   $staticNoticeLoginId        int     类型
     * @param   $day                        int     日期
     * @param   $data                       array   要设置的信息
     * @param   $ttl                        int     有效期
     */
    public function setPlayerNoticeLoginInfo($playerId, $staticNoticeLoginId, $day, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_NOTICE_LOGIN_KEY, $playerId, $staticNoticeLoginId, $day));

        $this->redis->hMSet($key, $data);
        $this->redis->expire($key, $ttl);
    }
}
