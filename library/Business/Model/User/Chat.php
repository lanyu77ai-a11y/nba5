<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Chat.php
 * 摘    要: 聊天逻辑层
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/08/10
 */

class Model_User_Chat extends Model_User_Base {

    const TYPE_SOCIETY = 1;//联盟聊天

    const CHAT_EXPIRE_TIME = 172800;//聊天单条有效期

    /** @var Model_Redis_Chat $redis */
    private $redis;

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('Chat');
    }

    /**
     * 保存玩家的聊天信息(带禁言、屏蔽词检查)
     * @param $message
     * @param $messageType
     * @param $nowTime
     * @return void
     * @throws Exception
     */
    public function checkSaveSpeak($message, $messageType, $nowTime) {
        $extraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('banned_start_time', 'banned_end_time', 'last_speak_time'));

        //是否发言频率过快(5秒间隔时间)
        $this->isFastSpeak($extraInfo, $nowTime);

        $updatePlayerExtra = array(
            'last_speak_time' => $nowTime,
        );

        if ($messageType == Constant_Param::CHAT_MESSAGE_TYPE_TEXT) {
            //禁言结束时间
            $this->isBannedSpeak($extraInfo, $nowTime);
            //违禁词
            M('User_Home')->checkMaskWord($message);

            //获取玩家最后一次聊天内容
            $lastMessage = Redis('Chat')->getPlayerLastMessageInfo($this->uid);
            //设置玩家最后一次聊天内容
            Redis('Chat')->setPlayerLastMessageInfo($this->uid, $message, 86400);

            if($lastMessage && md5($lastMessage) == md5($message)) {
                $para = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CHAT, true);
                Redis('PlayerExtra')->hIncrPlayerExtra($this->uid, ['same_speak_times' => 1], $this->playerExpireTime);
                $playerExtra = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('same_speak_times'));
                $playerExtra['same_speak_times'] = !empty($playerExtra['same_speak_times']) ? $playerExtra['same_speak_times'] : 0;

                $playerExtraData = array(
                    'banned_start_time' => $nowTime,
                    'banned_end_time' => $nowTime + $para['banned_speak_time'],
                );
                //达到指定次数,自动禁言
                if($playerExtra['same_speak_times'] >= $para['same_speak_times'] - 1) {
                    Redis('PlayerExtra')->savePlayerExtra($this->uid, $playerExtraData, $this->playerExpireTime);
                }
            } else {
                $updatePlayerExtra['same_speak_times'] = 1;
            }
        }

        Redis('PlayerExtra')->savePlayerExtra($this->uid, $updatePlayerExtra, $this->playerExpireTime);
    }

    /**
     * @desc 获取聊天列表
     * @param $type
     * @param $typeId
     * @param $offset
     * @param int $limit
     * @return mixed
     * @throws Exception
     */
    public function getChatList($type, $typeId, $offset, $limit = 20){
        $chatIdList = $this->redis->getChatList($type, $typeId, $offset, $offset + $limit - 1);
        //获取荣誉详细数据(包含从mysql读取缓存到redis)
        $list = $this->_getChatDetail($chatIdList);

        return $list;
    }

    /**
     * @desc 添加聊天信息
     * @param $type             int     类型 1:联盟
     * @param $typeId           int     类型id type=1则为联盟ID
     * @param $playerId         int     玩家ID
     * @param $messageType      int     消息类型
     * @param $message          string  内容
     * @param $speakPlayerInfo  array   发言人信息
     * @param $time
     */
    public function addChat($type, $typeId, $playerId, $messageType, $message, $time, $speakPlayerInfo){
        $chatId = $this->redis->getChatCreateId();

        $data = array(
            'player_id'         => $playerId,
            'type'              => $type,
            'type_id'           => $typeId,
            'message_type'      => $messageType,
            'message'           => $message,
            'create_time'       => $time,
            'speak_player_info' => json_encode($speakPlayerInfo)
        );

        //设置聊天信息
        $this->redis->setChatInfo($chatId, $data, self::CHAT_EXPIRE_TIME);
        //添加聊天列表
        $this->redis->addChatList($type, $typeId, $chatId, $time);
    }

    /**
     * @desc 禁言结束时间
     * @param $extraInfo
     * @param $nowTime
     * @return bool
     * @throws Exception
     */
    private function isBannedSpeak($extraInfo, $nowTime) {
        $extraInfo['banned_start_time'] = !empty($extraInfo['banned_start_time']) ? $extraInfo['banned_start_time'] : 0;
        $extraInfo['banned_end_time'] = !empty($extraInfo['banned_end_time']) ? $extraInfo['banned_end_time'] : 0;

        $isBanned = $nowTime >= $extraInfo['banned_start_time'] && $nowTime < $extraInfo['banned_end_time'];
        if($isBanned) {
            E(Constant_Status::PLAYER_SPEAK_BANNED);
        }

        return $isBanned;
    }

    /**
     * @desc 是否发言频率过快(5秒间隔时间)
     * @param $extraInfo
     * @param $nowTime
     * @return bool
     * @throws Exception
     */
    private function isFastSpeak($extraInfo, $nowTime) {
        $lastSpeakTime = !empty($extraInfo['last_speak_time']) ? $extraInfo['last_speak_time'] : 0;

        //间隔时间(秒)
        $space = 5;

        if($nowTime <= $lastSpeakTime + $space) {
            E(Constant_Status::PLAYER_SPEAK_FAST);
        }

        return true;
    }

    /**
     * @desc 获取荣誉详细数据(包含从mysql读取缓存到redis)
     * @param $chatIdList
     * @return array
     * @throws Exception
     */
    private function _getChatDetail($chatIdList){
        $list = array();

        if (!empty($chatIdList)){
            $detailList = $this->redis->getChatInfoMore($chatIdList, array('player_id', 'type','type_id','message_type','message','speak_player_info','create_time'));

            $selectIds = array();
            foreach ($detailList as $key => $row){
                if (empty($row['player_id'])){
                    $selectIds[] = $chatIdList[$key];
                }else{
                    /*if (!empty($row['speak_player_info'])){
                        $row['speak_player_info'] = json_decode($row['speak_player_info'], true);
                    }*/
                    $row['id'] = $chatIdList[$key];
                    $list[] = $row;
                }
            }

            //查询mysql
            if (!empty($selectIds)){
                $ids = implode(",", $selectIds);
                $selectList = Dao("Game_Chat")->query("id in ({$ids})", array(), 'id,player_id,type,type_id,message_type,message,speak_player_info,create_time', 'id desc');
                if (!empty($selectList)){
                    Redis()->ignoreSync(true);
                    foreach ($selectList as $row){
                        $this->redis->setChatInfo($row['id'], $row, self::CHAT_EXPIRE_TIME);

                        /*if (!empty($row['speak_player_info'])){
                            $row['speak_player_info'] = json_decode($row['speak_player_info'], true);
                        }*/
                        $list[] = $row;
                    }
                }
            }
        }

        //排序
        if(!empty($list)){
            array_multisort(array_column($list, 'id'), SORT_DESC , $list);
        }

        return $list;
    }
}

