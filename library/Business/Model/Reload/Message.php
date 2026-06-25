<?php
class Model_Reload_Message extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        //玩家父邮件ID列表
        $playerParentMessageListKey = tt_create_rkey(array(Model_Redis_Message::PLAYER_PARENT_MESSAGE_LIST_KEY, $playerId));
        $this->redis->expireAt($playerParentMessageListKey, $expireTime);

        //玩家静态邮件ID列表
        $playerStaticMessageListKey = tt_create_rkey(array(Model_Redis_Message::PLAYER_MESSAGE_ID_LIST_KEY, $playerId));
        $this->redis->expireAt($playerStaticMessageListKey, $expireTime);

        //玩家邮件ID列表
        $playerMessageListKey = tt_create_rkey(array(Model_Redis_Message::PLAYER_MESSAGE_LIST_KEY, $playerId));
        $this->redis->expireAt($playerMessageListKey, $expireTime);


        $list = Redis('Message')->getPlayerMessageAllList($playerId);
        if($list){
            foreach ($list as $playerMessageId => $score){
                //玩家邮件
                $playerMessageKey = tt_create_rkey(array(Model_Redis_Message::PLAYER_MESSAGE_KEY, $playerMessageId));
                $this->redis->expireAt($playerMessageKey, $expireTime);
            }
        }

        $this->commitMulti();
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     */
    public function reload($playerId, $expireTime) {
        $nowTime = tt_time();
        $start = 0;
        $exists = [];
        while(true) {
            $playerMessageList = Dao("Game_PlayerMessage")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerMessageList)){
                break;
            }
            foreach ($playerMessageList as $row) {
                if (empty($row['player_id'])) {
                    continue;
                }
                //获取静态邮件信息
                $staticMessage = Static_Data::getMessageById($row['message_id']);
                if (empty($staticMessage)) {
                    continue;
                }

                //已经过期的常规邮件,则不用添加到玩家身上
                if (!$staticMessage['is_events'] && $staticMessage['send_end_time'] <= $nowTime) {
                    continue;
                }

                if (!$staticMessage['is_events']) {
                    if (isset($exists[$row['message_id']])) {
                        continue;
                    }
                    //bug导致玩家多次触发同样的message_id存在,则取最后一条
                    $exists[$row['message_id']] = 1;
                }

                if ($row['delete_time'] > 0) {
                    if (!$staticMessage['is_events']) {
                        //未过期的常规邮件,若被删除,记录到删除列表,防止再次领取
                        Redis('Message')->addPlayerMessageList($playerId, $row['id'], -$row['create_time'], $expireTime);
                        Redis('Message')->addPlayerStaticMessageList($playerId, $row['message_id'], -$row['create_time'], $expireTime);
                    }
                } else {
                    //设置玩家邮件信息
                    Redis('Message')->setPlayerMessageInfo($row['id'], $row, $expireTime);

                    //添加玩家邮件ID列表
                    Redis('Message')->addPlayerMessageList($playerId, $row['id'], $row['create_time'], $expireTime);

                    //添加玩家静态邮件ID列表
                    Redis('Message')->addPlayerStaticMessageList($playerId, $row['message_id'], $row['create_time'], $expireTime);

                    //添加玩家父邮件ID列表
                    if (!empty($staticMessage['parent_id'])) {
                        Redis('Message')->addPlayerParentMessageList($playerId, $row['message_id'], $staticMessage['parent_id'], $expireTime);
                    }
                }
            }
            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }
    }
}