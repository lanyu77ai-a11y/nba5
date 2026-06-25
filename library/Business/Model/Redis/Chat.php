<?php
class Model_Redis_Chat extends Model_Redis_Base {

    const CHAT_KEY                = 'chat';//聊天
    const CHAT_LIST_KEY           = 'chat_list';//聊天列表
    const PLAYER_LAST_MESSAGE_KEY = 'player_last_message';//最后一次聊天内容

    /**
     * @desc 聊天id
     * @return int
     */
    public function getChatCreateId() {
        return $this->getCreateId(self::CHAT_KEY);
    }

    /**
     * @desc    获取聊天信息
     * @param   $chatId      int  聊天ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getChatInfo($chatId, $fields = array()){
        $key = tt_create_rkey(array(self::CHAT_KEY, $chatId));
        if ($fields) {
            $result = $this->solidRedis->hMGet($key, $fields);
        } else {
            $result = $this->solidRedis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc 获取聊天信息(一次获取多个)
     * @param $ids
     * @param array $fields
     * @return array|false|null
     * @throws Exception
     */
    public function getChatInfoMore($ids, array $fields) {
        $keys = [];
        foreach ($ids as $id) {
            $keys[] = tt_create_rkey(array(self::CHAT_KEY, $id));
        }
        return $this->solidRedis->pipeline($keys, 'hMGet', $fields);
    }

    /**
     * @desc    设置聊天信息
     * @param   $chatId        int      聊天ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setChatInfo($chatId, $data, $ttl){
        $key = tt_create_rkey(array(self::CHAT_KEY, $chatId));

        if(!empty($data)) {
            $this->solidRedis->hMSet($key, $data);
        }
        $this->solidRedis->expire($key, $ttl);
    }

    /**
     * @desc 添加聊天列表
     * @param $type
     * @param $typeId
     * @param $chatId
     * @param $score
     */
    public function addChatList($type ,$typeId ,$chatId, $score){
        $key = tt_create_rkey(array(self::CHAT_LIST_KEY , $type, $typeId));
        $this->solidRedis->zAdd($key , $score , $chatId);
    }

    /**
     * @desc 获取聊天列表
     * @param $type
     * @param $typeId
     * @param $start
     * @param $end
     * @return array|void
     */
    public function getChatList($type ,$typeId, $start, $end){
        $key = tt_create_rkey(array(self::CHAT_LIST_KEY , $type, $typeId));
        return $this->solidRedis->zRevRange($key , $start, $end);
    }

    /**
     * @desc 删除聊天列表
     * @param $type
     * @param $typeId
     */
    public function delChatList($type ,$typeId){
        $key = tt_create_rkey(array(self::CHAT_LIST_KEY , $type, $typeId));
        $this->solidRedis->delete($key);
    }

    /**
     * @desc    设置玩家最后一次聊天内容
     * @param   $playerId      int      玩家ID
     * @param   $message       string   要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerLastMessageInfo($playerId, $message, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_LAST_MESSAGE_KEY, $playerId));

        $this->redis->set($key, $message);
        $this->redis->expire($key, $ttl);
    }

    /**
     * @desc 获取玩家最后一次聊天内容
     * @param $playerId int      玩家ID
     * @return array|bool|string
     */
    public function getPlayerLastMessageInfo($playerId){
        $key = tt_create_rkey(array(self::PLAYER_LAST_MESSAGE_KEY, $playerId));

        return $this->redis->get($key);
    }
}
