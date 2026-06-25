<?php

/**
 * @Notes:消息
 * @Interface Model_User_Message
 * @author: Lvzhaoxing
 * @Time: 2023/6/7   13:22
 */
class Model_User_Message extends Model_User_Base{
    /**
     * [getAllMessage 获取我的消息列表]
     * @return array
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/6/7   13:22
     */
    public function getAllMessage(){
        $now = tt_time();
        $list = array();
        $hasReward = 0;
        //获取所有静态邮件列表(系统邮件)
        $messageList = Static_Data::getMessageList($this->serverId);
        //获取玩家父邮件ID列表
        $parentList = Redis('Message')->getPlayerParentMessageList($this->uid);
        foreach($messageList as $staticMessage){
            if(!(!$staticMessage['is_events'] && $now < $staticMessage['send_end_time'])) {
                continue;
            }
            //渠道限制
            if(!M('User_Player')->getLimitChannel($staticMessage, Constant_Param::SERVER_RELATION_MESSAGE_TYPE)){
                continue;
            }
            if(!Redis('Message')->hasPlayerStaticMessageList($this->uid, $staticMessage['id'])){
                $rightForMe = $this->isRightForPlayer($staticMessage['id'], $this->uid,$parentList);


                if($rightForMe){
                    //接收新消息
                    $playerMessage = $this->createPlayerMessage($staticMessage);
                    $playerMessageInfo = $this->getPlayerMessageInfo($playerMessage);
                    if (!$playerMessageInfo) {
                        continue;
                    }
                    $list[] = $playerMessageInfo;
                    //有奖励未领取
                    if(!$hasReward && !empty($playerMessageInfo['reward_detail']) && empty($playerMessageInfo['reward_time'])
                        && $now < $playerMessageInfo['reward_end_time']){
                        $hasReward = 1;
                    }
                    if(!empty($staticMessage['parent_id'])){
                        Redis('Message')->addPlayerParentMessageList($this->uid, $staticMessage['id'], $staticMessage['parent_id'], $this->playerExpireTime);
                    }
                }
            }
        }
        //记录查看消息的时间
        Redis('Flag')->setPlayerFlagTime($this->uid, ['message'=>$now], $this->playerExpireTime);
        //只选取未删除的邮件
        $messageList = Redis('Message')->getPlayerMessageList($this->uid, tt_time());
        foreach($messageList as $playerMessageId){
            //获取玩家邮件信息
            $playerMessageInfo = Redis('Message')->getPlayerMessageInfo($playerMessageId);
            if (!empty($playerMessageInfo)){
                //获取我的消息详情
                $myMessage = $this->getPlayerMessageInfo($playerMessageInfo);
                //消息已删除或到达自动删除时间
                if(!$myMessage || $myMessage['auto_del_time'] <= $now){
                    $this->deleteMessage($playerMessageId);
                    continue;
                }
                //有奖励未领取
                if(!$hasReward && !empty($myMessage['reward_detail']) && empty($myMessage['reward_time'])
                    && $now < $myMessage['reward_end_time']){
                    $hasReward = 1;
                }
                unset($myMessage['player_id']);
                $list[] = $myMessage;
            }
        }

        $result = array(
            'list'       => $list,
            'has_reward' => $hasReward,
        );

        return $result;
    }


    /**
     * @desc 判断当前消息是否会发送给当前玩家
     * @param $messageId
     * @param $playerId
     * @return bool
     */
    private function isRightForPlayer($messageId, $playerId, &$parentList = array()){
        $rightFul = false;
        $message = Static_Data::getMessageById($messageId);
        switch($message['receiver_type']){
            case 0: //所有玩家
                $rightFul = true;
                break;
            case 1://指定玩家
                $uidList = explode('|',$message['receiver_condition']);
                $rightFul = in_array($playerId,$uidList);
                break;
            case 2://模板
                break;
            case 3:
                //指定渠道用户
                $playerInfo = Redis('Player')->getPlayerById($playerId, array('channel'));
                if($message['receiver_condition'] && !empty($playerInfo['channel']) && $playerInfo['login_channel'] == $message['receiver_condition']){
                    $rightFul = true;
                }
                break;
            case 4:
                //邮件发送时间之前的玩家才能接收
                $playerInfo = Redis('Player')->getPlayerById($playerId, array('create_time'));
                $playerInfo['create_time'] = !empty($playerInfo['create_time']) ? $playerInfo['create_time'] : 0;
                if($playerInfo['create_time'] < $message['send_time']){
                    $rightFul = true;
                }
                break;
            case 5://赛季及季中赛奖励
                //指定的赛季批次号 receiver_condition: {"period_list":[20240527,20240603], "level":3}
                if (!empty($message['receiver_condition'])){
                    $receiverCondition = json_decode($message['receiver_condition'], true);
                    if (!empty($receiverCondition['level']) && !empty($receiverCondition['period_list'])){
                        //段位
                        $playerSeason = Redis('Season')->getPlayerSeasonInfo($playerId, Model_User_Season::COMMON_TYPE, ['max_level']);
                        if(empty($playerSeason['max_level'])){
                            $playerSeason['max_level'] = 1;
                        }

                        //段位符合条件
                        if ($playerSeason['max_level'] == $receiverCondition['level']){
                            //加入的赛季列表
                            $seasonTeamList = Redis('Season')->getPlayerSeasonList($playerId, Model_User_Season::COMMON_TYPE);
                            if (!empty($seasonTeamList)){
                                $periods = array_keys($seasonTeamList);
                                if (!empty($periods)){
                                    //有交集
                                    $periodIntersect = array_intersect($receiverCondition['period_list'], $periods);
                                    if (!empty($periodIntersect)){
                                        $rightFul = true;
                                    }
                                }
                            }
                        }
                    }
                }

                break;
            case 6:
                //参加本期全国大赛
                $condList = explode('|', $message['receiver_condition']);
                //全国大赛期数
                $nationPeriod = $condList[0];
                //是否进入全国大赛
                $isEnterNation = $condList[1];
                $bigServerId = C('APP_INFO.server_id');
                $playerInfo = Redis('Player')->getPlayerById($playerId, array('server_id'));
                $joinStr = Redis("Nation")->getServerSelectPeriodIndex($bigServerId, $playerInfo['server_id'], $nationPeriod);
                if(!empty($joinStr)){
                    list($joinPeriod, $periodIndex) = explode(":", $joinStr);
                    $playerIdStr = tt_create_rkey(array($bigServerId, $playerInfo['server_id'], $playerId));
                    $playerPeriodNation = Redis("Nation")->getPlayerNationByPeriod($playerIdStr, $joinPeriod, $periodIndex);
                    if(!empty($playerPeriodNation['pos_list'])){
                        //进入全国大赛
                        if($isEnterNation){
                            if(!empty($playerPeriodNation['nation_state'])){
                                $rightFul = true;
                            }
                        }else{
                            //未进全国大赛
                            if(empty($playerPeriodNation['nation_state'])){
                                $rightFul = true;
                            }
                        }
                    }
                }
                break;
            case 7://指定vip(当前所在vip，升级后达到的不算)
                $playerInfo = Redis('Player')->getPlayerById($playerId, ['vip']);
                list($minVip, $maxVip) = explode('|',$message['receiver_condition']);
                if((int)$playerInfo['vip'] >= $minVip && (int)$playerInfo['vip'] <= $maxVip){
                    $rightFul= true;
                }
                /*if($playerInfo['vip'] < $minVip){//未达到最低vip
                    $rightFul= false;
                }
                $vipIds = [];//倒序
                for($vipLevel=$maxVip; $vipLevel>=$minVip; $vipLevel--){
                    $vipIds[] = $vipLevel;
                }
                $playerMaxVip = 0;
                $playerVipList = Redis('Vip')->pipePlayerVip($playerId, $vipIds, ['create_time','vip_level']);
                foreach ($playerVipList as $idx =>$playerVipInfo){
                    //在发送邮件之前最大vip等级已经达到，王云飞：发送前玩家vip是多少就发对应的邮件
                    if(!empty($playerVipInfo['create_time']) && (int)$playerVipInfo['create_time'] <= $message['send_time']){
                        if($playerMaxVip < (int)$playerVipInfo['vip_level']){
                            $playerMaxVip = (int)$playerVipInfo['vip_level'];
                        }
                    }
                }
		        //只能领取符合条件的vip邮件
                if($playerMaxVip >= $minVip && $playerMaxVip<=$maxVip){
                    $rightFul = true;
                }*/
                break;
            case 8://N天未登录游戏的玩家
                //receiver_condition＝ {"days":7,"vip":1}  dsys =几天未登录   vip = 等于vip几
                $nowTime = tt_time();
                $playerInfo = Redis('Player')->getPlayerById($playerId, ['online_time', 'vip']);
                if(!empty($playerInfo['online_time']) && !empty($message['receiver_condition'])){
                    $conditions = json_decode($message['receiver_condition'], true);
                    if(!empty($conditions['days']) && isset($conditions['vip'])){
                        if($nowTime - $playerInfo['online_time'] >= 86400 * $conditions['days'] && $playerInfo['vip'] == $conditions['vip']){
                            $rightFul = true;
                        }
                    }
                }
                break;
            case 9://剔除指定玩家
                $uidList = explode('|',$message['receiver_condition']);
                $rightFul = in_array($playerId,$uidList)?false:true;
                break;
            default:
                break;
        }
        if($rightFul){
            //邮件父类Id判断
            if(!empty($message['parent_id'])){
                if(isset($parentList[$message['parent_id']])){
                    $rightFul = false;
                }else{
                    $parentList[$message['parent_id']] = $messageId;
                }
            }
        }

        return $rightFul;
    }

    /**
     * @desc  更新邮件静态列表(只更新系统级别的消息)
     * @return mixed
     */
    public function cronUpdateMessageList(){
        //红点依赖心跳，会存在已有邮件但无红点现象
        Static_ResetData::message();
    }

    /**
     * @desc 创建邮件
     * @param $staticMessage
     * @param null $data
     * @return array
     */
    public function createPlayerMessage($staticMessage, $data=null, $rewardDetailId=0, $rewardMultiple = 0,$rewardAwards=[]){
        if(empty($staticMessage['is_trends_reward'])){//只有动态奖励生效
            $rewardDetailId = 0;
            $rewardMultiple = 0;
        }
        $id = Redis('Message')->getMessageCreateId();
        $now = tt_time();
        $info = array(
            'id'          => $id,
            'player_id'   => $this->uid,
            'message_id'  => $staticMessage['id'],
            'has_attach'  => empty($staticMessage['reward_detail_id']) ? 0 : 1,
            'reward_time' => 0,
            'is_read'     => 0,
            'is_locked'     => 0,
            //自定义奖励
            'reward_detail_id' => $rewardDetailId,
            //自定义奖励倍数
            'multiple'=> $rewardMultiple,
            'delete_time' => 0,
            'create_time' => $now,
            'content_val' => $data ? json_encode($data) : '',
            'reward_awards' => !empty($rewardAwards) ? json_encode($rewardAwards) : '',//触发类奖励集合 awards 数组
        );

        if(empty($info['has_attach']) && (!empty($rewardDetailId) || !empty($rewardAwards))){
            $info['has_attach'] = 1;
        }

        //设置玩家邮件信息
        Redis('Message')->setPlayerMessageInfo($id, $info, $this->playerExpireTime);
        //添加玩家邮件ID列表
        Redis('Message')->addPlayerMessageList($this->uid, $id, $now, $this->playerExpireTime);
        //添加玩家静态邮件ID列表
        Redis('Message')->addPlayerStaticMessageList($this->uid, $staticMessage['id'], $now, $this->playerExpireTime);
        //红点
        M('User_Flag')->triggerSetFlag(['message'=>1]);
        return $info;
    }

    /**
     * [getPlayerMessageInfo 获取我的消息详情]
     * @param $playerMessage
     * @param int $brief 默认简约模式无奖励明细
     * @return mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/6/8   11:34
     */
    private function getPlayerMessageInfo($playerMessage, $brief=1){
        if (empty($playerMessage['message_id'])) {
            return [];
        }
        $message = Static_Data::getMessageById($playerMessage['message_id']);
        if (!$message || empty($message['state'])) {
            return [];
        }
        $playerMessage['image'] = $message['image'];
        $playerMessage['title'] = $message['title'];
        if(strstr($message['content'] , '#H#')){
            $message['content'] = str_replace('#H#', C("HYPER.IMG_URL"),$message['content']);
        }
        $playerMessage['content'] = $message['content'];
        $playerMessage['reward_end_time'] = $message['reward_end_time'];
        //格式化字符串 变量替换
        if(!empty($playerMessage['content_val'])){
            $playerMessage['content'] =  vsprintf($message['content'] , json_decode($playerMessage['content_val'],true));
        }
        $this->buildMessageTime($playerMessage, $message);
        //包含奖励信息
        if($playerMessage['has_attach'] && !$brief && (!empty($message['reward_detail_id']) || !empty($message['is_trends_reward'])) || !empty($playerMessage['reward_awards'])){
            //动态奖励读取玩家表的奖励
            $rewardDetailId = !empty($message['is_trends_reward']) ? $playerMessage['reward_detail_id'] : $message['reward_detail_id'];
            //倍率
            $multiple = 1;
            if(!empty($message['is_trends_reward']) && !empty($playerMessage['multiple'])){
                $multiple = $playerMessage['multiple'];
            }
            //优先reward_detail_id
            if(!empty($rewardDetailId)){
                $rewardInfo = Static_Data::getRewardDetailInfo($rewardDetailId);
                if($multiple > 1){
                    foreach($rewardInfo['awards'] as &$award) {
                        $award[2] = $award[2] * $multiple;
                    }
                }
            }else{
                $rewardInfo = [];
                //'[[100,4003,1,212],[100,102,10,212]]';
                if(!empty($playerMessage['reward_awards'])){
                    $rewardAwards = json_decode($playerMessage['reward_awards']);
                    $rewardInfo['awards'] = $rewardAwards;
                    $rewardInfo['id'] = 0;//自定义邮件奖励，无奖励ID
                }
            }
            $playerMessage['reward_info'] = $rewardInfo;
            $playerMessage['reward_detail'] = tt_get_view_rewards($rewardInfo['awards']);
        }
        return $playerMessage;
    }

    /**
     * @param $playerMessage
     * @param $message
     */
    private function buildMessageTime(&$playerMessage, $message) {
        if($message['is_events']){
            $playerMessage['auto_del_time'] = $playerMessage['create_time'] + $message['auto_del_time'] * 86400;
            $playerMessage['send_time'] = $playerMessage['create_time'];
            //收到时， 消息已截至领奖， 修复截至领奖时间
            if($playerMessage['create_time'] >= $message['reward_end_time'] - 3600){
                $playerMessage['reward_end_time'] =  $playerMessage['auto_del_time'];
            }
        } else {
            $playerMessage['auto_del_time'] = $message['auto_del_time'];
            $playerMessage['send_time'] = $message['send_time'];
        }
    }

    /**
     * [playerDeleteMessage 玩家删除邮件]
     * @param $playerMessageId
     * @Author: Lvzhaoxing
     * @Time: 2023/7/14   17:40
     */
    public function playerDeleteMessage($playerMessageId){
        $this->addLock();
        $this->deleteMessage($playerMessageId);
    }

    /**
     * @desc 删除指定邮件
     * @param $playerMessageId
     * @return mixed
     * @throws Exception
     */
    public function deleteMessage($playerMessageId){
        //获取玩家邮件ID列表创建时间
        $score = Redis('Message')->getPlayerMessageScore($this->uid, $playerMessageId);
        if(empty($score) || $score < 0){
            E(Constant_Status::PARAM_ERROR);
        }

        //获取玩家邮件信息
        $playerMessageInfo = Redis('Message')->getPlayerMessageInfo($playerMessageId);
        if(!$playerMessageInfo || $playerMessageInfo['delete_time']){
            E(Constant_Status::PARAM_ERROR);
        }
        $now = tt_time();

        //消息置为已删除
        Redis('Message')->setPlayerMessageInfo($playerMessageId, array('delete_time' => $now), $this->playerExpireTime);

        //玩家消息列表中本条消息接收时间置为负数
        Redis('Message')->addPlayerMessageList($this->uid, $playerMessageId, -$playerMessageInfo['create_time'], $this->playerExpireTime);
        Redis('Message')->addPlayerStaticMessageList($this->uid, $playerMessageInfo['message_id'], -$playerMessageInfo['create_time'], $this->playerExpireTime);

        return ['player_message_id'=>$playerMessageId];
    }

    /**
     * @desc 查看某条邮件详情
     * @param $playerMessageId int 玩家邮件id
     * @return int|mixed
     * @throws Exception
     */
    public function checkOutMessage($playerMessageId){
        //获取玩家邮件ID列表创建时间
        $score = Redis('Message')->getPlayerMessageScore($this->uid, $playerMessageId);
        if(empty($score) || $score < 0){
            E(Constant_Status::PARAM_ERROR);
        }

        //获取玩家邮件信息
        $playerMessageInfo = Redis('Message')->getPlayerMessageInfo($playerMessageId);
        if(empty($playerMessageInfo)){
            E(Constant_Status::PARAM_ERROR);
        }

        //获取我的消息详情
        $myMessage = $this->getPlayerMessageInfo($playerMessageInfo, 0);
        if(!$myMessage || $myMessage['delete_time']){
            E(Constant_Status::PARAM_ERROR);
        }
        //没有附件，置为已读
        if(!$myMessage['has_attach']){
            Redis('Message')->setPlayerMessageInfo($playerMessageId, array('is_read' => 1), $this->playerExpireTime);
        }
        //红点计算
        M('User_Flag')->triggerFlag($this->uid, 'message');
        return $myMessage;
    }

    /**
     * @desc 领取我的消息中的奖励
     * @param $playerMessageId
     * @return array|int
     * @throws Exception
     */
    public function receiveMessageAward($playerMessageId){
        $this->addLock();
        //获取玩家邮件ID列表创建时间
        $score = Redis('Message')->getPlayerMessageScore($this->uid, $playerMessageId);
        //获取玩家邮件信息
        $playerMessageInfo = Redis('Message')->getPlayerMessageInfo($playerMessageId);
        //查无此消息
        if(empty($score) || $score < 0 || empty($playerMessageInfo)){
            E(Constant_Status::PARAM_ERROR);
        }
        $myMessage = $this->getPlayerMessageInfo($playerMessageInfo, 0);

        //消息已删除，不能领奖
        if(!$myMessage || $myMessage['delete_time']){
            E(Constant_Status::PARAM_ERROR);
        }
        //此消息不含附件奖励
        if(!$myMessage['has_attach'] || !isset($myMessage['reward_detail'])){
            E(Constant_Status::PARAM_ERROR);
        }
        //奖励已领取
        if($myMessage['reward_time'] > 0 || $myMessage['is_read']){
            E(Constant_Status::PARAM_ERROR);
        }

        $now = tt_time();
        //截止领奖
        if($now > $myMessage['reward_end_time']){
            E(Constant_Status::MESSAGE_REWARD_EXPIRE);
        }

        $exchange = array();

        //奖励
        if(!empty($myMessage['reward_info']['awards'])) {
            //邮件对应奖励日志
            $this->traceLog($playerMessageInfo['message_id'], $myMessage['reward_info']['awards']);
            tt_reward_to_exchange($myMessage['reward_info']['awards'], $exchange);
        }

        //获得奖励
        $exchangeResult = M('User_Player')->exchange($exchange);
        //更新领奖时间，消息置为已读状态
        $data = array(
            'reward_time' => $now,
            'is_read'     => 1,
        );
        Redis('Message')->setPlayerMessageInfo($playerMessageId, $data, $this->playerExpireTime);
        //红点计算
        M('User_Flag')->triggerFlag($this->uid, 'message');
        $result = array(
            'exchange' => $exchangeResult,
        );

        return $result;
    }

    /**
     * @desc 一键领取我的消息中的所有奖励
     * @return array|int|mixed
     * @throws Exception
     */
    public function receiveAllMessageAward(){
        $this->addLock();
        $now = tt_time();
        $exchange = $allReward = array();
        $list = Redis('Message')->getPlayerMessageAllList($this->uid);
        if($list){
            foreach ($list as $playerMessageId => $score){
                if(empty($score) || $score < 0){
                    continue;
                }
                $myMessageInfo = Redis('Message')->getPlayerMessageInfo($playerMessageId);
                if(empty($myMessageInfo)){
                    continue;
                }
                $myMessageInfo = $this->getPlayerMessageInfo($myMessageInfo, 0);
                //消息已删除，不能领奖
                if(empty($myMessageInfo) || !empty($myMessageInfo['delete_time'])){
                    continue;
                }
                //此消息不含附件奖励
                if(empty($myMessageInfo['has_attach']) || empty($myMessageInfo['reward_detail'])){
                    continue;
                }
                //奖励已领取
                if(!empty($myMessageInfo['reward_time']) || !empty($myMessageInfo['is_read']) || empty($myMessageInfo['reward_end_time'])){
                    continue;
                }
                //截止领奖
                if($now > $myMessageInfo['reward_end_time']){
                    continue;
                }

                //邮件对应奖励日志
                if (!empty($myMessageInfo['reward_info']['awards'])) {
                    $this->traceLog($myMessageInfo['message_id'], $myMessageInfo['reward_info']['awards']);
                    tt_reward_to_exchange($myMessageInfo['reward_info']['awards'], $exchange);
                }

                //更新领奖时间，消息置为已读状态
                $data = array(
                    'reward_time' => $now,
                    'is_read'     => 1,
                );
                Redis('Message')->setPlayerMessageInfo($playerMessageId, $data, $this->playerExpireTime);
                $allReward[] = $myMessageInfo['reward_info']['awards'];
                //一键领取邮件奖励
                M('Common_Tracer')->trace(Model_Common_Tracer::ONE_KEY_RECEIVE_MESSAGE_REWARD , $this->uid, $myMessageInfo['message_id'] , 1 , array($playerMessageId, $myMessageInfo['reward_info']['id']));
            }
        }
        //没有可以领取的奖励
        if(empty($exchange) || empty($allReward)){
            E(Constant_Status::MESSAGE_REWARD_EMPTY) ;
        }
        $exchangeResult = M('User_Player')->exchange($exchange);
        //红点计算
        M('User_Flag')->triggerFlag($this->uid, 'message');
        $result = array(
            'exchange' => $exchangeResult,
        );
        return $result;
    }

    /**
     * 邮件招募券日志
     * @param $messageId
     * @param $awards
     * @return bool
     */
    private function traceLog($messageId, $awards) {
        if (!$awards) {
            return false;
        }
        foreach($awards as $award) {
            if ($award[0] == Constant_Param::AWARD_TYPE_ITEM) {
                $staticItemInfo = Static_Data::getItemInfo($award[1]);
                if ($staticItemInfo['sub_type'] == Constant_Param::ITEM_SUB_TYPE_GUESS_CARD_TICKET) {
                    M('Common_Tracer')->trace(Model_Common_Tracer::MESSAGE_REWARD, $this->uid, $award[2], $award[1], [$messageId]);
                }
            }
        }
        return true;
    }

    /**
     * [deleteAllMessage 一键删除邮件]
     * @Author: Lvzhaoxing
     * @Time: 2023/6/8   14:14
     */
    public function deleteAllMessage(){
        $this->addLock();
        $now = tt_time();
        $list = Redis('Message')->getPlayerMessageAllList($this->uid);
        if(empty($list)){//没有要删除的邮件
            E(Constant_Status::MESSAGE_DELETE_EMPTY) ;
        }
        $playerDelMessageId = [];
        foreach ($list as $playerMessageId => $score){
            if(empty($score) || $score < 0){
                continue;
            }
            $playerMessageInfo = Redis('Message')->getPlayerMessageInfo($playerMessageId);
            if(empty($playerMessageInfo) || $playerMessageInfo['delete_time']){
                continue;
            }

            //玩家锁定的邮件不删除，到期自动删除
            if(!empty($playerMessageInfo['is_locked'])) {
                continue;
            }
            $myMessageInfo = $this->getPlayerMessageInfo($playerMessageInfo);
            if(!empty($myMessageInfo['is_read'])){//已读的（最终状态）
                $playerDelMessageId[] = $playerMessageId;
                //消息置为已删除
                Redis('Message')->setPlayerMessageInfo($playerMessageId, array('delete_time' => $now), $this->playerExpireTime);
                //玩家消息列表中本条消息接收时间置为负数
                Redis('Message')->addPlayerMessageList($this->uid, $playerMessageId, -$playerMessageInfo['create_time'], $this->playerExpireTime);
                Redis('Message')->addPlayerStaticMessageList($this->uid, $playerMessageInfo['message_id'], -$playerMessageInfo['create_time'], $this->playerExpireTime);
            }
        }
        return ['del_player_message'=>$playerDelMessageId];
    }

    /**
     * [queueUpdateFlag 心跳异步更新红点]
     * @Author: Lvzhaoxing
     * @Time: 2023/9/2   14:26
     */
    public function queueUpdateFlag(){
        $now = tt_time();
        $flag = 0;//是否有红点
        //系统红点
        $serverTime = Redis('Flag')->getServerSystemFlagInfo($this->serverId,'message');
        //查看邮件时间
        $playerFlagTimeInfo = Redis('Flag')->getPlayerFlagTime($this->uid, ['message']);
        if((int)$playerFlagTimeInfo['message'] < (int)$serverTime){
            $flag = 1;
        }

        if(!$flag) {
            //获取所有静态邮件列表
            $messageList = Static_Data::getMessageList($this->serverId);
            //获取玩家父邮件ID列表
            $parentList = Redis('Message')->getPlayerParentMessageList($this->uid);
            foreach ($messageList as $staticMessage) {
                //渠道限制
                if (!M('User_Player')->getLimitChannel($staticMessage, Constant_Param::SERVER_RELATION_MESSAGE_TYPE)) {
                    continue;
                }
                if (!$staticMessage['is_events'] && $now < $staticMessage['send_end_time']) {
                    if (!Redis('Message')->hasPlayerStaticMessageList($this->uid, $staticMessage['id'])) {
                        $rightForMe = $this->isRightForPlayer($staticMessage['id'], $this->uid, $parentList);
                        if ($rightForMe) {
                            $flag = 1;
                            break;
                        }
                    }
                }
            }
        }

        if(!$flag) {
            //只选取未删除的邮件
            $messageList = Redis('Message')->getPlayerMessageList($this->uid, $now);
            foreach ($messageList as $playerMessageId) {
                //获取玩家邮件信息
                $playerMessageInfo = Redis('Message')->getPlayerMessageInfo($playerMessageId);
                if (!empty($playerMessageInfo)) {
                    $myMessage = $this->getPlayerMessageInfo($playerMessageInfo);
                    //消息是否到达自动删除时间
                    if (!$myMessage || $myMessage['auto_del_time'] <= $now) {
                        continue;
                    }
                    //有奖励未领取
                    if (!empty($myMessage['reward_detail']) && empty($playerMessageInfo['reward_time'])
                        && $now < $myMessage['reward_end_time']) {
                        $flag = 1;
                        break;
                    }
                    //有未读的邮件
                    if (empty($playerMessageInfo['is_read'])) {
                        $flag = 1;
                        break;
                    }
                }
            }
        }
        Redis('Flag')->setPlayerFlag($this->uid, ['message'=>$flag], $this->playerExpireTime);
        Redis()->commitMulti();
        return ['message'=>$flag];
    }

    /**
     * 邮件加锁
     * @param $playerMessageId
     * @return int[]
     * @throws Exception
     */
    public function lockMessage($playerMessageId) {
        $this->addLock();
        $playerMessageInfo = Redis('Message')->getPlayerMessageInfo($playerMessageId);
        if(empty($playerMessageInfo) || $playerMessageInfo['delete_time']){
            E(Constant_Status::PARAM_ERROR);
        }

        $isLocked = !empty($playerMessageInfo['is_locked']) ? 0 : 1;
        Redis('Message')->setPlayerMessageInfo($playerMessageId, array('is_locked' => $isLocked), $this->playerExpireTime);
        return ['is_locked' => $isLocked];
    }

}
