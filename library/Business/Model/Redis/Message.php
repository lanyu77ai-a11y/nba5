<?php

/**
 * @Notes:消息
 * @Interface Model_Redis_Message
 * @author: Lvzhaoxing
 * @Time: 2023/6/7   13:28
 */
class Model_Redis_Message extends Model_Redis_Base {
    //玩家父邮件ID列表
    const PLAYER_PARENT_MESSAGE_LIST_KEY        = 'player_parent_message_list';
    //玩家静态邮件ID列表
    const PLAYER_MESSAGE_ID_LIST_KEY            = 'player_message_id_list';

    //玩家邮件ID列表
    const PLAYER_MESSAGE_LIST_KEY               = 'player_message_list';
    //玩家邮件
    const PLAYER_MESSAGE_KEY                    = 'player_message';


    /**
     * @desc 玩家邮件id
     * @return array|bool|int|string
     */
    public function getMessageCreateId() {
        return $this->getCreateId(self::PLAYER_MESSAGE_KEY);
    }

    /**
     * @desc 获取玩家父静态邮件ID列表
     * @param $playerId int 玩家id
     * @return array|bool|string
     */
    public function getPlayerParentMessageList($playerId){
        $key = tt_create_rkey(array(self::PLAYER_PARENT_MESSAGE_LIST_KEY, $playerId));
        return $this->redis->zRevRange($key,0,-1 , true);
    }

    /**
     * @desc 添加玩家父邮件ID列表
     * @param $playerId                 int         玩家id
     * @param $staticMessageId          int         静态邮件ID
     * @param $staticMessageParentId    int         父静态邮件ID
     * @param $ttl                      int         有效期
     */
    public function addPlayerParentMessageList($playerId, $staticMessageId, $staticMessageParentId, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_PARENT_MESSAGE_LIST_KEY, $playerId));
        $this->redis->zAdd($key , $staticMessageId , $staticMessageParentId);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 获取玩家静态邮件ID列表
     * @param $playerId             int 玩家id
     * @param $staticMessageId      int 静态邮件ID
     * @return array|bool|string
     */
    public function hasPlayerStaticMessageList($playerId, $staticMessageId){
        $key = tt_create_rkey(array(self::PLAYER_MESSAGE_ID_LIST_KEY, $playerId));
        return $this->redis->zScore($key ,$staticMessageId);
    }

    /**
     * @desc 添加玩家静态邮件ID列表
     * @param $playerId             int     玩家id
     * @param $staticMessageId      int     静态邮件ID
     * @param $createTime           int     创建时间
     * @param $ttl                  int     有效期
     * @return array|bool|string
     */
    public function addPlayerStaticMessageList($playerId, $staticMessageId, $createTime, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_MESSAGE_ID_LIST_KEY, $playerId));
        $this->redis->zAdd($key, $createTime, $staticMessageId);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 获取玩家所有邮件ID列表
     * @param $playerId int 玩家id
     * @return array|bool|string
     */
    public function getPlayerMessageAllList($playerId){
        $key = tt_create_rkey(array(self::PLAYER_MESSAGE_LIST_KEY, $playerId));
        return $this->redis->zRange($key , 0, -1 , true);
    }

    /**
     * @desc 获取玩家邮件ID列表(按接收时间倒序)
     * @param $playerId int 玩家id
     * @param $endTime  int
     * @return array|bool|string
     */
    public function getPlayerMessageList($playerId, $endTime){
        $key = tt_create_rkey(array(self::PLAYER_MESSAGE_LIST_KEY, $playerId));
        return $this->redis->zRevRangeByScore($key, $endTime, 0);
    }

    /**
     * @desc 添加玩家邮件ID列表
     * @param $playerId         int     玩家id
     * @param $playerMessageId  int     玩家邮件ID
     * @param $createTime       int     创建时间
     * @param $ttl              int     有效期
     * @return array|bool|string
     */
    public function addPlayerMessageList($playerId, $playerMessageId, $createTime, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_MESSAGE_LIST_KEY, $playerId));
        $this->redis->zAdd($key, $createTime, $playerMessageId);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 获取玩家邮件ID列表创建时间
     * @param $playerId         int     玩家id
     * @param $playerMessageId  int     玩家邮件ID
     * @return array|bool|string
     */
    public function getPlayerMessageScore($playerId, $playerMessageId){
        $key = tt_create_rkey(array(self::PLAYER_MESSAGE_LIST_KEY, $playerId));
        return $this->redis->zScore($key, $playerMessageId);
    }

    /**
     * @desc    设置玩家邮件信息
     * @param   $playerMessageId    int      玩家邮件ID
     * @param   $data               array    要设置的信息
     * @param   $ttl                int      有效期
     */
    public function setPlayerMessageInfo($playerMessageId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_MESSAGE_KEY, $playerMessageId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    获取玩家邮件信息
     * @param   $playerMessageId     int      玩家邮件ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerMessageInfo($playerMessageId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_MESSAGE_KEY, $playerMessageId));
        return $this->getInfoByKey($key, $fields);
    }
}
