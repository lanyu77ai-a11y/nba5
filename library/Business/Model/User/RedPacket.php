<?php
/**
 * Copyright (c) 2020,大事科技
 * 文件名称:RedPacket.php
 * 摘    要: 红包model
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2022/1/7
 */
class Model_User_RedPacket extends Model_User_Activity {

    /** @var Model_Redis_RedPacket $redis */
    private $redis;

    const RED_PACKET_TYPE_SERVER     = 1;    //玩家发给全服
    const RED_PACKET_TYPE_SOCIETY    = 2;    //玩家发给公会
    const RED_PACKET_TYPE_SERVER_SYS = 3;    //系统发给全服


    const RED_PACKET_ROB_LIMIT      = 1;    //限制数量抢红包
    const RED_PACKET_ROB_NO_LIMIT   = 2;    //无限制每人获得发红包金额


    public $remainSize = 0; //剩余红包数量
    public $remainMoney = 0;//剩余红包金额
    public $min = 1;        //最低红包金额
    public $scale = 0;      //保留小数位数


    public $playerInfoArr = array();
    public $staticRedPacketMessageInfoArr = array();

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('RedPacket');
    }

    /**
     * @desc 获取红包列表
     * @param $activityId
     * @param $type int $type 1:全服 2:公会
     * @param int $offset
     * @param int $limit
     * @return array|int
     * @throws Exception
     */
    public function getList($activityId, $type, $offset = 0, $limit = 20){
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        //获取期次信息
        $activityInfo = $this->checkValidActivity($activityId, Constant_Param::ACTIVITY_RED_PACKET);
        $activityInfo['batch_no'] = date("Ymd", $activityInfo['start_time']);

        $currTime = tt_time();
        $endTime = $activityInfo['reward_end_time']+86400;

        /** @var Model_User_Society $societyMdl */
        $societyMdl = M("User_Society");

        //获取当前玩家所在公会
        $societyId = $societyMdl->getPlayerSocietyId($this->uid);
        $societyId = !empty($societyId) ? $societyId : 0;
        //公会
        $societyKeyId = 0;
        if ($type == self::RED_PACKET_TYPE_SOCIETY){
            //没有任何公会
            if (empty($societyId)){
                E(Constant_Status::SOCIETY_NOT_JOIN_IN);
            }
            $societyKeyId = $societyId;
        }

        $redPacketList = $this->redis->getRedPacketList($activityInfo['batch_no'], $societyKeyId, $currTime, $endTime);

        $list = $rankList = $redPacketArr = array();

        if (!empty($redPacketList)){
            foreach ($redPacketList as $redPacketId) {
                $redPacketInfo = $this->redis->getRedPacketInfo($redPacketId);
                $redPacketInfo['id'] = $redPacketId;
                if (empty($redPacketInfo)){
                    continue;
                }

                if($redPacketInfo['rob_start_time'] > $currTime || $redPacketInfo['rob_end_time'] < $currTime){
                    continue;
                }

                //商品排序：我的拍卖 → 拍卖剩余时间 →当前拍卖价格（从低到高）→ 球员能力（从高到低）→ 球员ID
                //$rank = sprintf("%03d", 1000 - $cardInfo['card_info']['ability']).$businessInfo['end_time']. str_pad($businessInfo['curr_auction_price'], 10, '0', STR_PAD_LEFT) . $cardInfo['card_info']['card_member_id'];

                unset($redPacketInfo['period'], $redPacketInfo['create_time']);
                $rank = $redPacketInfo['rob_start_time'];
                $redPacketArr[$redPacketId] = $redPacketInfo;
                $rankList[$redPacketId] = $rank;
            }

            arsort ($rankList);
            foreach ($rankList as $id => $rank) {
                $list[] = $redPacketArr[$id];
            }
        }

        $listPage = array_slice($list, $offset, $limit);
        $isLastPage = 0;
        if (count($listPage) < $limit) {
            $isLastPage = 1;
        }

        if (!empty($listPage)){
            foreach ($listPage as &$listValue){
                //是否为自身
                $listValue['is_self'] = (!empty($listValue['player_id']) && $listValue['player_id'] == $this->uid) ? 1 : 0;

                //自身红包，则获取抢红包最后3名
                if (!empty($listValue['is_self'])){
                    $robList = $this->redis->getRedPacketRobListDesc($listValue['id'], 0 ,2);
                    if (!empty($robList)){
                        foreach ($robList as $robPlayerId){
                            $robPlayerInfo = Redis('Player')->getPlayerById($robPlayerId, array("player_name"));
                            $listValue['rob_list'][] = $robPlayerInfo['player_name'];
                        }
                    }
                }

                //获取红包寄语
                if (empty($this->staticRedPacketMessageInfoArr[$listValue['message_id']])){
                    $this->staticRedPacketMessageInfoArr[$listValue['message_id']] = Static_Data::getRedPacketMessageInfo($listValue['message_id']);
                }

                $listValue['message'] = !empty($this->staticRedPacketMessageInfoArr[$listValue['message_id']]['title']) ? $this->staticRedPacketMessageInfoArr[$listValue['message_id']]['title'] : '';

                //玩家是否已抢该红包
                $playerRedPacketRobInfo = $this->redis->getPlayerRedPacketRobInfo($this->uid, $listValue['id']);
                $listValue['is_rob'] = !empty($playerRedPacketRobInfo) ? 1 : 0;

                //红包玩家信息
                if (!empty($listValue['player_id'])){
                    //循环中没有取过数据
                    if (empty($this->playerInfoArr[$listValue['player_id']])){
                        $this->playerInfoArr[$listValue['player_id']] = M('User_Fight')->showPlayerInfo($listValue['player_id'], Model_User_Lineup::LINEUP_TYPE_SEASON);
                    }
                    $listValue['player_info'] = $this->playerInfoArr[$listValue['player_id']];

                    //获取当前玩家所在公会
                    $listValue['player_info']['society']['name'] = '';
                    $societyIdValue = $societyMdl->getPlayerSocietyId($listValue['player_id']);
                    if (!empty($societyIdValue)){
                        $society = Redis('Society')->getSocietyInfo($societyIdValue);
                        $listValue['player_info']['society']['name'] = !empty($society['name']) ? $society['name'] : '';
                    }
                }else{//系统

                }
            }
        }

        //可领取奖励
        $hasReward = $this->getRedDotGainReward($activityInfo);

        $result = array(
            'list'          => $listPage,
            'is_last_page'  => $isLastPage,
            'offset'        => $offset + $limit,
            'society_id'    => $societyId,
            'has_reward'    => $hasReward,
            'activity_info' => ['content' => $activityInfo['content']],
        );

        return $result;
    }

    /**
     * @desc 获取发送红包信息
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function getSendInfo($activityId){
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        //获取期次信息
        $activityInfo = $this->checkValidActivity($activityId, Constant_Param::ACTIVITY_RED_PACKET);
        $activityInfo['batch_no'] = date("Ymd", $activityInfo['start_time']);
        $argArr = json_decode($activityInfo['arg'], true);
        if (empty($argArr['item_id'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $itemId = $argArr['item_id'];

        //获取配置信息
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_RED_PACKET, true);
        if (empty($config)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //----今日还可发送红包次数
        $date = date('Ymd');
        //获取玩家发红包信息
        $playerRedPacketInfo = $this->redis->getPlayerRedPacketInfo($this->uid, $activityInfo['batch_no'], array('send_last_day', 'send_last_day_num'));

        $dayHasSendNum = $surplusSendNum = 0;
        //本次发完，今日发红包次数
        if (!empty($playerRedPacketInfo['send_last_day']) && $playerRedPacketInfo['send_last_day'] == $date && !empty($playerRedPacketInfo['send_last_day_num'])){
            $dayHasSendNum = $playerRedPacketInfo['send_last_day_num'];
        }
        //今日剩余可发送红包次数
        $surplusSendNum = ($config['send_day_max_num'] - $dayHasSendNum) > 0 ? $config['send_day_max_num'] - $dayHasSendNum : 0;

        //获取寄语列表
        $messageList = array();
        $staticMessageList = Static_Data::getRedPacketMessageList();
        if (!empty($staticMessageList)){
            foreach ($staticMessageList as $value){
                $staticMessageInfo = Static_Data::getRedPacketMessageInfo($value['id']);
                $messageList[] = $staticMessageInfo;
            }
        }

        /** @var Model_User_Society $societyMdl */
        $societyMdl = M("User_Society");

        //获取当前玩家所在公会
        $societyId = $societyMdl->getPlayerSocietyId($this->uid);
        $societyId = !empty($societyId) ? $societyId : 0;

        //获取当前玩家所在公会
        $societyName = '';
        if (!empty($societyId)){
            $society = Redis('Society')->getSocietyInfo($societyId);
            $societyName = !empty($society['name']) ? $society['name'] : '';
        }

        $staticItem = Static_Data::getItemInfo($itemId);
        $staticItem['has_num'] = M('User_PlayerBag')->getItemNum($itemId);

        $result = array(
            'surplus_send_num'            => $surplusSendNum,                           //今日还可发红包次数
            'society_id'                  => $societyId,                                //公会ID
            'society_name'                => $societyName,                              //公会名
            'all_send_min_num'            => $config['all_send_min_num'],               //发送全服红包最少红包个数
            'all_send_max_num'            => $config['all_send_max_num'],               //发送全服红包最高红包个数
            'society_send_min_num'        => $config['society_send_min_num'],           //发送公会红包最少红包个数
            'society_send_max_num'        => $config['society_send_max_num'],           //发送公会红包最高红包个数
            'all_send_min_gold_ingot'     => $config['all_send_min_gold_ingot'],        //发送全服红包最少红包金额
            'all_send_max_gold_ingot'     => $config['all_send_max_gold_ingot'],        //发送全服红包最多红包金额
            'society_send_min_gold_ingot' => $config['society_send_min_gold_ingot'],    //发送公会红包最少红包金额
            'society_send_max_gold_ingot' => $config['society_send_max_gold_ingot'],    //发送公会红包最多红包金额
            'gold_ingot_to_diamond'       => $config['gold_ingot_to_diamond'],          //元宝转换为钻石比例
            'item_info'                   => $staticItem
        );

        return array('config' => $result, 'message_list' => $messageList);
    }

    /**
     * @desc 发红包
     * @param $activityId   int 活动ID
     * @param $type         int 类型 1:玩家发给全服,2:玩家发给公会
     * @param $goldIngot    int 红包花费元宝
     * @param $num          int 红包个数
     * @param $messageId    int 寄语
     * @return bool|int|array
     * @throws Exception
     */
    public function send($activityId, $type, $goldIngot, $num, $messageId){
        $this->addLock();

        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        //获取期次信息
        $activityInfo = $this->checkValidActivity($activityId, Constant_Param::ACTIVITY_RED_PACKET);
        $activityInfo['batch_no'] = date("Ymd", $activityInfo['start_time']);
        $argArr = json_decode($activityInfo['arg'], true);
        if (empty($argArr['item_id'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $itemId = $argArr['item_id'];

        //红包寄语验证
        $staticRedPacketMessageInfo = Static_Data::getRedPacketMessageInfo($messageId);
        if (empty($staticRedPacketMessageInfo)){
            E(Constant_Status::PARAM_ERROR);
        }

        //获取配置信息
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_RED_PACKET, true);
        if (empty($config)){
            E(Constant_Status::CONFIG_ERROR);
        }

        /** @var Model_User_Society $societyMdl */
        $societyMdl = M("User_Society");

        $keyType = 0;
        //获取当前玩家所在公会
        $societyId = $societyMdl->getPlayerSocietyId($this->uid);

        if ($type == self::RED_PACKET_TYPE_SERVER){//全服
            $configSendMin          = $config['all_send_min_num'];
            $configSendMax          = $config['all_send_max_num'];
            $configSendGoldIngotMin = $config['all_send_min_gold_ingot'];
            $configSendGoldIngotMax = $config['all_send_max_gold_ingot'];
        }else{//公会
            $configSendMin          = $config['society_send_min_num'];
            $configSendMax          = $config['society_send_max_num'];
            $configSendGoldIngotMin = $config['society_send_min_gold_ingot'];
            $configSendGoldIngotMax = $config['society_send_max_gold_ingot'];

            //没有任何公会
            if (empty($societyId)){
                E(Constant_Status::SOCIETY_NOT_JOIN_IN);
            }
            $keyType = $societyId;
        }

        //红包个数验证
        if ($num < $configSendMin || $num > $configSendMax){
            E(Constant_Status::RED_PACKET_SEND_NUM_ERROR);
        }

        //红包元宝数量验证
        if ($goldIngot < $configSendGoldIngotMin || $goldIngot > $configSendGoldIngotMax){
            E(Constant_Status::RED_PACKET_SEND_AMOUNT_ERROR);
        }

        //今日是否可发红包验证
        $date = date('Ymd');
        //获取玩家发红包信息
        $playerRedPacketInfo = $this->redis->getPlayerRedPacketInfo($this->uid, $activityInfo['batch_no'], array('send_last_day', 'send_last_day_num'));

        $updatePlayerRedPacketArr = array('send_last_day' => $date, 'send_gold_ingot' => $goldIngot);

        //本次发完，今日发红包次数
        if (!empty($playerRedPacketInfo['send_last_day']) && $playerRedPacketInfo['send_last_day'] == $date){
            $updatePlayerRedPacketArr['send_last_day_num'] = !empty($playerRedPacketInfo['send_last_day_num']) ? $playerRedPacketInfo['send_last_day_num']+1 : 1;
        }else{
            $updatePlayerRedPacketArr['send_last_day_num'] = 1;//今日第一次发
        }

        //今日是否达到发红包次数上限
        if (!empty($updatePlayerRedPacketArr['send_last_day_num']) && !empty($config['send_day_max_num']) && $updatePlayerRedPacketArr['send_last_day_num'] > $config['send_day_max_num']){
            E(Constant_Status::RED_PACKET_SEND_DAY_MAX_NUM);
        }

        //redis有效期
        $expireTime = $this->getExpireTime($activityInfo['reward_end_time']);

        //获取当前时间
        $currTime = tt_time();

        //--1.扣除元宝
        $exchange = array();
        tt_cost_to_exchange(array(
            array(Constant_Param::AWARD_TYPE_ITEM, $itemId, $goldIngot)
        ), $exchange);
        //执行扣除
        $exchangeResult = M('User_Player')->exchange($exchange);

        //--2.创建红包
        $updateRedPacketArr = array(
            'activity_id'    => $activityId,
            'period'         => $activityInfo['batch_no'],
            'player_id'      => $this->uid,
            'type'           => $type,
            'rob_type'       => self::RED_PACKET_ROB_LIMIT,
            'society_id'     => $societyId,
            'gold_ingot'     => $goldIngot,
            'amount'         => $goldIngot*$config['gold_ingot_to_diamond'],//金币
            'num'            => $num,
            'message_id'     => $messageId,
            'rob_start_time' => $currTime,
            'rob_end_time'   => $currTime + $config['send_validity_time'],
            'create_time'    => $currTime
        );
        $redPacketId = $this->redis->setRedPacketInfo($updateRedPacketArr, $expireTime);
        if (empty($redPacketId)){
            E(Constant_Status::RED_PACKET_SEND_ERROR);
        }

        //--3.玩家累计发红包金额、次数
        $this->redis->setPlayerRedPacketInfo($this->uid, $activityInfo['batch_no'], $updatePlayerRedPacketArr, $expireTime);

        //--4.放入对应红包列表
        $this->redis->setRedPacketList($activityInfo['batch_no'], $redPacketId, $keyType, $updateRedPacketArr['rob_end_time'], $expireTime);

        //--5.添加最新的红包列表(用于首页红包走马灯)
        $this->redis->addRedPacketNewList($activityInfo['batch_no'], $redPacketId, $expireTime);

        //--6.生成红包金额
        $this->generateRedPacketAmount($redPacketId, $updateRedPacketArr['amount'], $num, $expireTime);

        //红包推送
        $this->sendRedPacketNotify($redPacketId, $staticRedPacketMessageInfo['id'], $staticRedPacketMessageInfo['title'], $type, $this->uid, $societyId, $activityId);
        
        $result = array(
            'red_packet_id' => $redPacketId,
            'exchange'      => $exchangeResult,
        );

        //触发红点
        M('User_Activity')->triggerFlag($activityInfo['type'], $activityInfo['id'], $activityInfo['pid'], $activityInfo['group']);

        return $result;
    }

    /**
     * @desc 红包推送
     * @param $redPacketId  int 红包id
     * @param $messageId    int 寄语ID
     * @param $message      string 寄语
     * @param $type         int 类型
     * @param $playerId     int 发送红包玩家id
     * @param $societyId    int 发送红包玩家联盟
     * @param $activityId   int 活动id
     * @return void
     */
    public function sendRedPacketNotify($redPacketId, $messageId, $message, $type, $playerId, $societyId, $activityId){
        $societyName = '';
        if (!empty($societyId)){
            $society = Redis('Society')->getSocietyInfo($societyId);
            $societyName = !empty($society['name']) ? $society['name'] : '';
        }

        $playerInfo = Redis('Player')->getPlayerById($playerId, ['player_name', 'image']);

        if ($type == self::RED_PACKET_TYPE_SERVER) {//全服
            //推送全服玩家
            M('User_Socket')->addNotify(1, Constant_Param::SOCKET_PLAYER_DATA, [
                'red_packet' => [
                    'red_packet_id' => $redPacketId,
                    'society_name'  => $societyName,
                    'type'          => $type,
                    'player_name'   => !empty($playerInfo['player_name']) ? $playerInfo['player_name'] : '',
                    'player_image'  => !empty($playerInfo['image']) ? $playerInfo['image'] : '',
                    'message'       => $message,
                    'message_id'    => $messageId,
                    'activity_id'   => $activityId,
                ],
            ]);
        }else{
            //获取联盟玩家列表
            $societyPlayerList = Redis('Society')->getSocietyPlayerList($societyId);
            if(!empty($societyPlayerList)) {
                $playerList = array();
                $playerSocietyList = Redis('Society')->getPlayerSocietyInfoMore($societyPlayerList, array('player_id'));
                if (!empty($playerSocietyList)){
                    foreach ($playerSocietyList as $playerSocietyRow){
                        if (empty($playerSocietyRow['player_id'])){
                            continue;
                        }
                        $playerList[] = $playerSocietyRow['player_id'];
                    }

                    //推送给联盟成员
                    if(!empty($playerList)) {
                        //推送玩家
                        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, [
                            'red_packet' => [
                                'red_packet_id' => $redPacketId,
                                'society_name'  => $societyName,
                                'type'          => $type,
                                'player_name'   => !empty($playerInfo['player_name']) ? $playerInfo['player_name'] : '',
                                'player_image'  => !empty($playerInfo['image']) ? $playerInfo['image'] : '',
                                'message'       => $message,
                                'message_id'    => $messageId,
                                'activity_id'   => $activityId,
                            ],
                        ], $playerList);
                    }
                }
            }
        }
    }

    /**
     * @desc 生成红包金额
     * @param $redPacketId int 红包ID
     * @param $totalAmount int 红包金额
     * @param $expireTime  int 有效期
     * @param $num
     * @return int|bool
     */
    public function generateRedPacketAmount($redPacketId, $totalAmount, $num, $expireTime=0){
        $this->remainSize   = $num;
        $this->remainMoney  = $totalAmount;

        for($redPacketNo = 1; $redPacketNo <= $num; $redPacketNo++){
            $amount = $this->_getRandomMoney();
            if ($amount < $this->min){
                E(Constant_Status::RED_PACKET_SEND_AMOUNT_ERROR);
            }
            //保存到抢红包防并发队列
            $this->redis->setRedPacketRobQueue($redPacketId, $redPacketNo, $expireTime);
            //保存到红包金额列表
            $this->redis->setRedPacketAmountList($redPacketId, $redPacketNo, $amount, $expireTime);
        }
        return true;
    }

    /**
     * @desc 获取红包随机金额
     * @return int|string
     */
    private function _getRandomMoney()
    {
        if ($this->remainSize <= 0 || bccomp($this->remainMoney, "0") < 1) {
            return "0.00";
        }
        bcscale($this->scale);
        if ($this->remainSize == 1) {
            return $this->remainMoney;
        }

        // 核心算法 start
        $max = bcmul(bcdiv($this->remainMoney, strval($this->remainSize)), "2");
        $money = bcmul(rand(0, 100) / 100, $max);
        // 核心算法 end

        if (bccomp($money, $this->min) < 1) {
            $money = $this->min;
        }

        $this->remainSize--;
        $this->remainMoney = bcsub($this->remainMoney, $money);
        return $money;
    }

    /**
     * @desc 抢红包
     * @param $activityId   int 活动ID
     * @param $redPacketId  int 红包ID
     * @return bool|int|array
     * @throws Exception
     */
    public function rob($activityId, $redPacketId){
        $this->addLock();

        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        //获取期次信息
        $activityInfo = $this->checkValidActivity($activityId, Constant_Param::ACTIVITY_RED_PACKET);
        $activityInfo['batch_no'] = date("Ymd", $activityInfo['start_time']);

        //获取红包信息
        $redPacketInfo = $this->redis->getRedPacketInfo($redPacketId);
        if (empty($redPacketInfo)){
            E(Constant_Status::RED_PACKET_NOT_EXIST);
        }

        $currTime = tt_time();
        //红包是否在有效期内
        if($redPacketInfo['rob_start_time'] > $currTime || $redPacketInfo['rob_end_time'] < $currTime){
            E(Constant_Status::RED_PACKET_NOT_EXIST);
        }

        //获取配置信息
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_RED_PACKET, true);
        if (empty($config)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //玩家是否已抢该红包
        $playerRedPacketRobInfo = $this->redis->getPlayerRedPacketRobInfo($this->uid, $redPacketId);
        if (!empty($playerRedPacketRobInfo)){
            E(Constant_Status::RED_PACKET_HAS_ROB);
        }

        //今日是否还可抢红包
        $date = date('Ymd');
        //获取玩家发红包信息
        $playerRedPacketInfo = $this->redis->getPlayerRedPacketInfo($this->uid, $activityInfo['batch_no'], array('rob_last_day', 'rob_last_day_num', 'rob_amount'));
        $playerRedPacketInfo['rob_amount'] = !empty($playerRedPacketInfo['rob_amount']) ? $playerRedPacketInfo['rob_amount'] : 0;

        $updatePlayerRedPacketArr = array('rob_last_day' => $date);
        //本次抢完，今日抢红包次数
        if (!empty($playerRedPacketInfo['rob_last_day']) && $playerRedPacketInfo['rob_last_day'] == $date){
            $updatePlayerRedPacketArr['rob_last_day_num'] = !empty($playerRedPacketInfo['rob_last_day_num']) ? $playerRedPacketInfo['rob_last_day_num']+1 : 1;
        }else{
            $updatePlayerRedPacketArr['rob_last_day_num'] = 1;//今日第一次抢
        }

        //今日是否达到抢红包次数上限
        if (!empty($updatePlayerRedPacketArr['rob_last_day_num']) && !empty($config['rob_day_max_num']) && $updatePlayerRedPacketArr['rob_last_day_num'] > $config['rob_day_max_num']){
            E(Constant_Status::RED_PACKET_ROB_DAY_MAX_NUM);
        }

        /** @var Model_User_Society $societyMdl */
        $societyMdl = M("User_Society");

        //公会红包
        if ($redPacketInfo['type'] == self::RED_PACKET_TYPE_SOCIETY){
            //获取当前玩家所在公会
            $societyId = $societyMdl->getPlayerSocietyId($this->uid);
            if (empty($societyId) || empty($redPacketInfo['society_id']) || $societyId != $redPacketInfo['society_id']){
                E(Constant_Status::SOCIETY_NOT_JOIN_IN);
            }
        }

        //--1.队列（如果是需要拼手气抢的）
        if ($redPacketInfo['rob_type'] == self::RED_PACKET_ROB_LIMIT){
            //红包是否已抢完
            if (!empty($redPacketInfo['rob_num']) && $redPacketInfo['rob_num'] >= $redPacketInfo['num']){
                E(Constant_Status::RED_PACKET_ROB_OVER);
            }

            //抢红包队列(阻塞)
            /*$robRes =  $this->redis->blPop(tt_create_rkey(array($this->redPacketRobQueueKey, $redPacketId)), 1);
            if (empty($robRes) || empty($robRes[1])){
                return Constant_Status::RED_PACKET_ROB_OVER;
            }
            //获取金额
            $amount = $this->redis->zScore(tt_create_rkey(array($this->redPacketAmountKey, $redPacketId)), $robRes[1]);*/

            //抢红包队列(非阻塞)
            $robAmountNo =  $this->redis->popRedPacketRobQueue($redPacketId);
            if (empty($robAmountNo)){
                E(Constant_Status::RED_PACKET_ROB_OVER);
            }
            //获取金额
            $amount = $this->redis->getRedPacketAmountByNo($redPacketId, $robAmountNo);
        }else{
            $amount = $redPacketInfo['amount'];
        }

        //redis有效期
        $expireTime = $this->getExpireTime($activityInfo['reward_end_time']);

        //--2.增加钻石
        $exchange = array();
        tt_reward_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_DIAMOND, 0 , $amount)), $exchange);
        $exchangeRes = M('User_Player')->exchange($exchange);

        $time = tt_time();
        //--3.加入已抢红包集合
        if ($redPacketInfo['rob_type'] != self::RED_PACKET_ROB_NO_LIMIT){//无限制每人获得发红包金额,不显示其他玩家抢红包信息，所以不存到列表
            $this->redis->setRedPacketRobList($redPacketId, $this->uid, $time.".".$amount, $expireTime);
        }
        $this->redis->setPlayerRedPacketRobInfo($this->uid, $redPacketId, array('rob_amount' => $amount, 'rob_time' => $time), $expireTime);

        //--4.红包已抢金额、已抢数量、手气最佳处理
        $updateRedPacketArr = array('id' => $redPacketId, 'rob_amount' => $amount, 'rob_num' => 1);
        //手气最佳
        if (empty($redPacketInfo['rob_best_player_id'])){//目前无最佳手气
            $maxAmount = $this->redis->getRedPacketMaxAmount($redPacketId);
            if ($amount == $maxAmount){//最佳手气
                $updateRedPacketArr['rob_best_amount'] = $maxAmount;
                $updateRedPacketArr['rob_best_player_id'] = $this->uid;
            }
        }
        $this->redis->setRedPacketInfo($updateRedPacketArr, $expireTime);

        //--5.玩家累计抢红包金额、数量
        $updatePlayerRedPacketArr['rob_amount'] = $amount;
        $updatePlayerRedPacketArr['rob_red_packet_num'] = 1;
        $this->redis->setPlayerRedPacketInfo($this->uid, $activityInfo['batch_no'], $updatePlayerRedPacketArr, $expireTime);

        //--6.抢红包排行榜
        $this->redis->addRobRankScore($this->uid, $activityInfo['batch_no'], $playerRedPacketInfo['rob_amount']+$amount, $expireTime);

        $result = array(
            'exchange'   => $exchangeRes
        );

        //触发红点
        M('User_Activity')->triggerFlag($activityInfo['type'], $activityInfo['id'], $activityInfo['pid'], $activityInfo['group']);

        return $result;
    }

    /**
     * @desc 获取红包详情
     * @param $activityId   int 活动ID
     * @param $redPacketId  int 红包ID
     * @param $offset       int 开始索引位置
     * @param $limit        int 数量
     * @return bool|int|array
     * @throws Exception
     */
    public function getInfo($activityId, $redPacketId, $offset=0, $limit=20){
        $this->addLock();

        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        //获取期次信息
        $activityInfo = $this->checkValidActivity($activityId, Constant_Param::ACTIVITY_RED_PACKET);
        $activityInfo['batch_no'] = date("Ymd", $activityInfo['start_time']);

        //获取红包信息
        $redPacketInfo = $this->redis->getRedPacketInfo($redPacketId);
        if (empty($redPacketInfo)){
            E(Constant_Status::RED_PACKET_NOT_EXIST);
        }

        //获取红包寄语
        $staticRedPacketMessageInfo = Static_Data::getRedPacketMessageInfo($redPacketInfo['message_id']);
        $redPacketInfo['message'] = !empty($staticRedPacketMessageInfo['title']) ? $staticRedPacketMessageInfo['title'] : '';

        //红包玩家信息
        if (!empty($redPacketInfo['player_id'])){
            $redPacketInfo['player_info'] = M('User_Fight')->showPlayerInfo($redPacketInfo['player_id'], Model_User_Lineup::LINEUP_TYPE_SEASON);
        }else{//系统

        }

        //当前玩家抢到的金额
        $playerRedPacketRobInfo = $this->redis->getPlayerRedPacketRobInfo($this->uid, $redPacketId);
        $redPacketInfo['curr_player_rob_amount'] = !empty($playerRedPacketRobInfo['rob_amount']) ? $playerRedPacketRobInfo['rob_amount'] : 0;

        //获取抢红包玩家信息
        $robList = array();

        //手气最佳
        $redPacketInfo['rob_best_player_id'] = !empty($redPacketInfo['rob_best_player_id']) ? $redPacketInfo['rob_best_player_id'] : 0;
        $redPacketInfo['rob_best_amount'] = !empty($redPacketInfo['rob_best_amount']) ? $redPacketInfo['rob_best_amount'] : 0;

        $isLastPage = 1;

        //无限制每人获得发红包金额，无列表
        if ($redPacketInfo['rob_type'] != self::RED_PACKET_ROB_NO_LIMIT){
            //手气最佳(已抢完才出现)
            if (empty($redPacketInfo['rob_num']) || $redPacketInfo['rob_num'] < $redPacketInfo['num']){
                $redPacketInfo['rob_best_player_id'] = $redPacketInfo['rob_best_amount'] = 0;
            }

            $robListRes = $this->redis->getRedPacketRobList($redPacketId, $offset, $offset+$limit-1);
            if (!empty($robListRes)){
                foreach ($robListRes as $robPlayerId){
                    //抢红包玩家信息
                    $robInfo['player_info'] = M('User_Fight')->showPlayerInfo($robPlayerId, Model_User_Lineup::LINEUP_TYPE_SEASON);
                    //抢红包信息（金额、时间）
                    $robInfo['rob_info'] = $this->redis->getPlayerRedPacketRobInfo($robPlayerId, $redPacketId);
                    $robInfo['rob_info']['player_id'] = $robPlayerId;

                    $robList[] = $robInfo;
                }
                if (count($robListRes) == $limit){
                    $isLastPage = 0;
                }
            }
        }else{
            //无限制每人获得发红包金额，没有手气最佳
            $redPacketInfo['rob_best_player_id'] = $redPacketInfo['rob_best_amount'] = 0;
        }

        //当前用户是否最佳
        $redPacketInfo['is_rob_best'] = 0;
        if (!empty($redPacketInfo['rob_best_player_id']) && $redPacketInfo['rob_best_player_id'] == $this->uid){
            $redPacketInfo['is_rob_best'] = 1;
        }

        return array(
            'red_packet_info' => $redPacketInfo,
            'rob_list'        => $robList,
            'is_last_page'    => $isLastPage,
            'offset'          => $offset + $limit,
        );
    }

    /**
     * @desc 获取奖励列表
     * @param $activityId int 活动ID
     * @return array|int
     */
    public function getRewardList($activityId){
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        //获取期次信息
        $activityInfo = $this->checkValidActivity($activityId, Constant_Param::ACTIVITY_RED_PACKET);
        $period = $activityInfo['batch_no'] = date("Ymd", $activityInfo['start_time']);

        //获取玩家当前期次信息
        $playerRedPacketInfo = $this->redis->getPlayerRedPacketInfo($this->uid, $period);
        $playerRedPacketInfo['send_gold_ingot'] = !empty($playerRedPacketInfo['send_gold_ingot']) ? $playerRedPacketInfo['send_gold_ingot'] : 0;
        //获取玩家已领奖数据
        $playerRewardInfo = $this->redis->getPlayerRewardInfo($this->uid, $period);

        //获取发红包奖励
        $sendRewardList = Static_Data::getRedPacketSendRewardList();

        $rewardRes = array();

        foreach ($sendRewardList as $v){
            $staticSendInfo = Static_Data::getRedPacketSendRewardInfo($v['id']);
            $staticSendInfo['reward_status'] = 0;
            $staticSendInfo['reward_info'] = [];
            //获取奖励奖品
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticSendInfo['reward_detail_id']);
            if (!empty($rewardDetailInfo)){
                $staticSendInfo['reward_info'] = tt_get_view_rewards($rewardDetailInfo['awards']);
            }
            //玩家已领取
            if (!empty($playerRewardInfo[$v['id']])){
                $staticSendInfo['reward_status'] = 2;
            }else{
                //可领取
                if ($playerRedPacketInfo['send_gold_ingot'] >= $staticSendInfo['num']){
                    $staticSendInfo['reward_status'] = 1;
                }
            }

            $rewardRes[] = array(
                'id'                => $staticSendInfo['id'],
                'reward_status'     => $staticSendInfo['reward_status'],
                'reward_info'       => $staticSendInfo['reward_info'],
                'need_num'          => $staticSendInfo['num'],
            );
        }

        return array(
            'reward_list'         => $rewardRes,
            'player_red_packet_info' => array('send_gold_ingot' => $playerRedPacketInfo['send_gold_ingot']),
        );
    }

    /**
     * @desc 领取奖励
     * @param $activityId       int     活动ID
     * @param $sendRewardId    int      奖励id
     * @return bool|array
     * @throws Exception
     */
    public function gainReward($activityId, $sendRewardId){
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($sendRewardId) || !tt_is_int($sendRewardId)) {
            E(Constant_Status::PARAM_ERROR);
        }

        $this->addLock();

        //获取期次信息
        $activityInfo = $this->checkValidActivity($activityId, Constant_Param::ACTIVITY_RED_PACKET);
        $period = $activityInfo['batch_no'] = date("Ymd", $activityInfo['start_time']);

        //获取奖励信息
        $staticSendRewardInfo = Static_Data::getRedPacketSendRewardInfo($sendRewardId);
        if (empty($staticSendRewardInfo['reward_detail_id'])){
            E(Constant_Status::ACTIVITY_NOT_REWARD);
        }

        //获取玩家当前期次信息
        $playerRedPacketInfo = $this->redis->getPlayerRedPacketInfo($this->uid, $period);
        $playerRedPacketInfo['send_gold_ingot'] = !empty($playerRedPacketInfo['send_gold_ingot']) ? $playerRedPacketInfo['send_gold_ingot'] : 0;
        //获取玩家已领奖数据
        $playerRewardInfo = $this->redis->getPlayerRewardInfo($this->uid, $period);

        //当前登陆玩家是否已领取
        if (!empty($playerRewardInfo[$sendRewardId])){
            E(Constant_Status::ACTIVITY_REWARD_RECEIVED);
        }

        //是否可领取
        if ($playerRedPacketInfo['send_gold_ingot'] < $staticSendRewardInfo['num']){
            E(Constant_Status::ACTIVITY_NOT_ENOUGH);
        }

        //获取奖励具体道具信息
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticSendRewardInfo['reward_detail_id']);
        if (empty($rewardDetailInfo)){
            E(Constant_Status::ACTIVITY_NOT_REWARD);
        }

        //redis有效期
        $expireTime = $this->getExpireTime($activityInfo['reward_end_time']);

        //--1.领取对应的奖励
        $exchange = array();
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        //增加资源
        $exchangeResult = M('User_Player')->exchange($exchange);

        //--2.设置为已领取
        $this->redis->setPlayerRewardInfo($this->uid, $period, array($sendRewardId => tt_time()), $expireTime);

        $result = array(
            'exchange'   => $exchangeResult
        );

        //触发红点
        M('User_Activity')->triggerFlag($activityInfo['type'], $activityInfo['id'], $activityInfo['pid'], $activityInfo['group']);

        return $result;
    }

    /**
     * @desc 获取排行榜奖励
     * @param $activityId
     * @return array|int
     * @throws Exception
     */
    public function getRedPacketRankList($activityId){
        if(empty($activityId) || !tt_is_int($activityId)) {
           E(Constant_Status::PARAM_ERROR);
        }

        //获取期次信息
        $activityInfo = $this->checkValidActivity($activityId, Constant_Param::ACTIVITY_RED_PACKET);
        $period = $activityInfo['batch_no'] = date("Ymd", $activityInfo['start_time']);

        //获取排名奖励
        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_RED_PACKET_TYPE);
        if(empty($staticRankRewardList)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取最大排名
        $maxRankNum = 0;

        $baseRewardDetail = $rankRewardList = array();
        foreach ($staticRankRewardList as $rankReward) {
            //获取奖励奖品
            $rewardInfo = [];
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($rankReward['reward_detail_id']);
            if (!empty($rewardDetailInfo)){
                $rewardInfo = tt_get_view_rewards($rewardDetailInfo['awards']);
            }

            if($rankReward['min_rank'] == 0) {
                $baseRewardDetail = $rewardInfo;
            } else {
                for($i = $rankReward['min_rank']; $i <= $rankReward['max_rank']; $i++) {
                    //$rankRewardList[$i] = array('reward_detail_id' => $rankReward['reward_detail_id'], 'reward_info' => $rewardInfo, 'limit_num' => $rankReward['limit_num'], 'rank' => $i, 'player_info' => array(), 'score' => 0);
                    $rankRewardList[$i] = array('limit_num' => $rankReward['limit_num'], 'rank' => $i, 'player_info' => array(), 'score' => 0);
                }
                //获取最大排名
                if ($rankReward['max_rank'] > $maxRankNum){
                    $maxRankNum = $rankReward['max_rank'];
                }
            }
        }

        //获取指定排名区间玩家
        $rankPlayerList = $this->redis->getRobRankList($period, $maxRankNum-1);

        $rankList = $rankRewardList;

        //当前玩家的排名
        $myRankInfo     = array();

        $rankRes = [];
        //找到的数量
        $findTotalNum = 0;

        if (!empty($rankPlayerList)){
            foreach ($rankPlayerList as $rankPlayerId => $rankScore){
                //本次循环玩家是否找到排名
                $findRank = 0;

                $rankScore = !empty($rankScore) ? $rankScore : 0;

                foreach ($rankRewardList as $key => $rankRewardData){
                    if ($rankScore >= $rankRewardData['limit_num']){
                        $rankList[$key]['player_info'] = M('User_Fight')->showPlayerInfo($rankPlayerId, Model_User_Lineup::LINEUP_TYPE_SEASON);

                        $rankList[$key]['score'] = $rankScore;

                        //如果是当前登陆的玩家
                        if ($rankPlayerId == $this->uid){
                            $myRankInfo = $rankList[$key];
                        }

                        $findRank = 1;
                        $findTotalNum++;
                        unset($rankRewardList[$key]);

                        $rankRes[] = $rankList[$key];
                        break;
                    }
                }

                if (empty($findRank)){
                    break;
                }
            }
        }

        //获取当前玩家的排名
        if (empty($myRankInfo)){
            $playerInfo = M('User_Fight')->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);

            //获取玩家当前期次信息
            $playerRedPacketInfo = $this->redis->getPlayerRedPacketInfo($this->uid, $period);
            $playerRedPacketInfo['rob_amount'] = !empty($playerRedPacketInfo['rob_amount']) ? $playerRedPacketInfo['rob_amount'] : 0;

            $myRankInfo = array(
                'player_info' => $playerInfo,
                'rank'        => 0,
                'score'       => $playerRedPacketInfo['rob_amount'],
            );
        }

        $result = array(
            'base_reward_detail' => $baseRewardDetail,
            'rank_list'          => $rankRes,
            'my_rank'            => $myRankInfo,
        );

        return $result;
    }

    /**
     * @desc 获取首页红包信息
     * @return array|bool|int|string
     * @throws Exception
     */
    public function getLoginRedPacketInfo(){
        //结果
        $res = array();

        //获取活动详情
        $activityInfo = M('User_Activity')->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_RED_PACKET);
        if(empty($activityInfo)) {
            return $res;
        }

        $currTime = tt_time();
        //在活动时间范围内，才允许抢红包
        if($currTime < $activityInfo['start_time'] || $currTime > $activityInfo['end_time']) {
            return $res;
        }

        /** @var Model_User_Society $societyMdl */
        $societyMdl = M("User_Society");

        //获取当前玩家所在公会
        $societyId = $societyMdl->getPlayerSocietyId($this->uid);
        $societyId = !empty($societyId) ? $societyId : 0;

        $redPacketList = $this->redis->getRedPacketNewList($activityInfo['batch_no']);

        if (!empty($redPacketList)){
            foreach ($redPacketList as $redPacketId) {
                $redPacketInfo = $this->redis->getRedPacketInfo($redPacketId);
                $redPacketInfo['id'] = $redPacketId;

                //红包是否存在
                if (empty($redPacketInfo)){
                    continue;
                }

                //是否在抢红包时间范围内
                if($currTime < $redPacketInfo['rob_start_time'] || $currTime > $redPacketInfo['rob_end_time']){
                    continue;
                }

                //公会红包需要判断是否为公会成员
                if ($redPacketInfo['type'] == self::RED_PACKET_TYPE_SOCIETY && $societyId != $redPacketInfo['society_id']){
                    continue;
                }

                //是否已抢完
                if ($redPacketInfo['rob_type'] == self::RED_PACKET_ROB_LIMIT && !empty($redPacketInfo['rob_num']) && $redPacketInfo['rob_num'] >= $redPacketInfo['num']){
                    continue;
                }

                //玩家是否已抢该红包
                $playerRedPacketRobInfo = $this->redis->getPlayerRedPacketRobInfo($this->uid, $redPacketId);
                if (!empty($playerRedPacketRobInfo)){
                    continue;
                }

                //获取红包寄语
                $redPacketMessageInfo = Static_Data::getRedPacketMessageInfo($redPacketInfo['message_id']);
                $redPacketInfo['message'] = !empty($redPacketMessageInfo['title']) ? $redPacketMessageInfo['title'] : '';

                $societyName = '';
                if (!empty($redPacketInfo['society_id'])){
                    $sendSociety = Redis('Society')->getSocietyInfo($redPacketInfo['society_id']);
                    $societyName = !empty($sendSociety['name']) ? $sendSociety['name'] : '';
                }

                if (!empty($redPacketInfo['player_id'])){
                    $playerInfo = Redis('Player')->getPlayerById($redPacketInfo['player_id'], ['player_name', 'image']);
                }

                return [
                    'red_packet_id' => $redPacketId,
                    'society_name'  => $societyName,
                    'type'          => $redPacketInfo['type'],
                    'player_name'   => !empty($playerInfo['player_name']) ? $playerInfo['player_name'] : '',
                    'player_image'  => !empty($playerInfo['image']) ? $playerInfo['image'] : '',
                    'message'       => $redPacketInfo['message'],
                    'message_id'    => $redPacketInfo['message_id'],
                    'activity_id'   => $activityInfo['id'],
                ];
            }
        }

        return $res;
    }

    /**
     * @desc 获取红点
     * @param $activityInfo array 活动
     * @return int
     */
    public function getRedDot($activityInfo){
        if (empty($activityInfo['id'])){
            return 0;
        }
        //可领取奖励
        $res = $this->getRedDotGainReward($activityInfo);
        if (!empty($res)){
            return 1;
        }

        //获取可抢红包红点
        $res = $this->getRobRedDot($activityInfo);
        if (!empty($res)){
            return 1;
        }

        //发红包红点
        /*$res = $this->getSendRedDot($activityInfo);
        if (!empty($res)){
            return 1;
        }*/

        return 0;
    }

    /**
     * @desc 获取可抢红包红点
     * @param $activityInfo
     * @return int
     */
    public function getRobRedDot($activityInfo, &$extra = array()){
        /** @var Model_User_Society $societyMdl */
        $societyMdl = M("User_Society");

        //获取当前玩家所在公会
        $societyId = $societyMdl->getPlayerSocietyId($this->uid);
        $societyId = !empty($societyId) ? $societyId : 0;

        //玩家有公会，优先公会
        if (empty($res) && !empty($societyId)){
            $res = $this->getRedDotByList($activityInfo, $societyId);
        }

        //全服
        if (empty($res)){
            $res = $this->getRedDotByList($activityInfo, 0);
        }

        $extra['red_packet_rob_red_dot'] = $res;
        return $res;
    }

    /**
     * 获取发送红包红点
     * @param $activityInfo
     * @param $extra
     * @return int
     */
    public function getSendRedDot($activityInfo, &$extra = array()) {
        $res = 0;
        $argArr = json_decode($activityInfo['arg'], true);
        if (empty($argArr['item_id'])){
            return $res;
        }
        $itemId = $argArr['item_id'];

        //获取配置信息
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_RED_PACKET, true);
        if (empty($config)){
            return $res;
        }

        $hasNum = M('User_PlayerBag')->getItemNum($itemId);

        /** @var Model_User_Society $societyMdl */
        $societyMdl = M("User_Society");
        //获取当前玩家所在公会
        $societyId = $societyMdl->getPlayerSocietyId($this->uid);

        if (empty($societyId)){//全服
            $configSendGoldIngotMin = $config['all_send_min_gold_ingot'];
        }else{//公会
            $configSendGoldIngotMin = $config['society_send_min_gold_ingot'];
        }

        if ($hasNum >= $configSendGoldIngotMin) {
            $playerRedPacketInfo = $this->redis->getPlayerRedPacketInfo($this->uid, $activityInfo['batch_no'], array('send_last_day', 'send_last_day_num'));
            $date = date('Ymd');
            if (empty($playerRedPacketInfo['send_last_day']) || $playerRedPacketInfo['send_last_day'] != $date){
                $playerRedPacketInfo['send_last_day_num'] = 0;
            }

            if($config['send_day_max_num'] > $playerRedPacketInfo['send_last_day_num']) {
                //发红包红点
                $res = 1;
            }
        }
        return $res;
    }

    /**
     * @desc 不同列表红点
     * @param $activityInfo
     * @param $societyId
     * @return int
     */
    public function getRedDotByList($activityInfo, $societyId=0){
        $res = 0;

        $currTime = tt_time();
        $endTime = $activityInfo['reward_end_time'];


        $redPacketList = $this->redis->getRedPacketList($activityInfo['batch_no'], $societyId, $currTime, $endTime);

        if (!empty($redPacketList)){
            foreach ($redPacketList as $redPacketId) {
                $redPacketInfo = $this->redis->getRedPacketInfo($redPacketId);
                $redPacketInfo['id'] = $redPacketId;

                //红包是否存在
                if (empty($redPacketInfo)){
                    continue;
                }

                //是否在抢红包时间范围内
                if($redPacketInfo['rob_start_time'] > $currTime || $redPacketInfo['rob_end_time'] < $currTime){
                    continue;
                }

                //公会红包需要判断是否为公会成员
                if ($redPacketInfo['type'] == self::RED_PACKET_TYPE_SOCIETY && $societyId != $redPacketInfo['society_id']){
                    continue;
                }

                //是否已抢完
                if ($redPacketInfo['rob_type'] == self::RED_PACKET_ROB_LIMIT && !empty($redPacketInfo['rob_num']) &&$redPacketInfo['rob_num'] >= $redPacketInfo['num']){
                    continue;
                }

                //玩家是否已抢该红包
                $playerRedPacketRobInfo = $this->redis->getPlayerRedPacketRobInfo($this->uid, $redPacketId);
                if (!empty($playerRedPacketRobInfo)){
                    continue;
                }

                $res = 1;
                break;
            }
        }

        return $res;
    }

    /**
     * @desc 获取奖励红点
     * @param $activityInfo
     * @return array|int
     */
    public function getRedDotGainReward($activityInfo){
        $res = 0;

        $period = $activityInfo['batch_no'];

        //获取玩家当前期次信息
        $playerRedPacketInfo = $this->redis->getPlayerRedPacketInfo($this->uid, $period);
        $playerRedPacketInfo['send_gold_ingot'] = !empty($playerRedPacketInfo['send_gold_ingot']) ? $playerRedPacketInfo['send_gold_ingot'] : 0;
        //获取玩家已领奖数据
        $playerRewardInfo = $this->redis->getPlayerRewardInfo($this->uid, $period);

        //获取发红包奖励
        $sendRewardList = Static_Data::getRedPacketSendRewardList();

        foreach ($sendRewardList as $v){
            $staticSendInfo = Static_Data::getRedPacketSendRewardInfo($v['id']);
            //可领取
            if (empty($playerRewardInfo[$v['id']]) && $playerRedPacketInfo['send_gold_ingot'] >= $staticSendInfo['num']){
                $res = 1;
                break;
            }
        }

        return $res;
    }

    /**
     * @desc 有效期
     * @param $time
     * @return int
     */
    public function getExpireTime($time){
        $nowTime = tt_time();
        return $time - $nowTime + 86400 * 30;//活动结束后30天
    }

    /**
     * @desc gm后台发红包
     * @param $robType      int 抢红包类型 1:限制数量抢红包,2:无限制每人获得发红包金额
     * @param $amount       int 红包花费金币
     * @param $num          int 红包个数
     * @param $robStartTime int 抢红包开始时间
     * @param $messageId    int 寄语
     * @param $isCommit     bool 是否提交
     * @return bool|int|array
     */
    public function gmSend($robType, $amount, $num, $robStartTime, $messageId=0, $isCommit = false, $staticRedPacketId=0){
        if (!in_array($robType, array(self::RED_PACKET_ROB_LIMIT, self::RED_PACKET_ROB_NO_LIMIT))){
            E(Constant_Status::PARAM_ERROR);
        }
        if (empty($amount) || !tt_is_int($amount) || ($robType!=2 && !tt_is_int($num)) || empty($robStartTime) || !tt_is_int($robStartTime)){
            E(Constant_Status::PARAM_ERROR);
        }
        $now = tt_time();
        //获取活动详情
        $activityInfo = Dao('Static_Activity')->find('type=? and start_time<=? and end_time>=? and state=?', [Constant_Param::ACTIVITY_RED_PACKET, $now, $now, 1]);
        if(empty($activityInfo)) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);
        //在活动时间范围内，才允许发红包
        if($now < $activityInfo['start_time'] || $now > $activityInfo['end_time']) {
            E(Constant_Status::ACTIVITY_HAS_END);
        }

        //红包寄语验证
        /*$staticRedPacketMessageInfo = Static_Data::getRedPacketMessageInfo($messageId);
        if (empty($staticRedPacketMessageInfo)){
            return Constant_Status::PARAM_ERROR;
        }*/

        //获取配置信息
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_RED_PACKET, true);
        if (empty($config)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //redis有效期
        $expireTime = $this->getExpireTime($activityInfo['reward_end_time']);

        $goldIngot = intval($amount/$config['gold_ingot_to_diamond']);
        //--1.创建红包
        $updateRedPacketArr = array(
            'static_red_packet_id' => $staticRedPacketId,
            'period'         => $activityInfo['batch_no'],
            'player_id'      => 0,
            'type'           => self::RED_PACKET_TYPE_SERVER_SYS,
            'rob_type'       => $robType,
            'society_id'     => 0,
            'gold_ingot'     => $goldIngot,
            'amount'         => $amount,//金币
            'num'            => $num,
            'message_id'     => 0,
            'rob_start_time' => $robStartTime,
            'rob_end_time'   => $robStartTime + $config['send_validity_time'],
            'create_time'    => $now
        );
        $redPacketId = $this->redis->setRedPacketInfo($updateRedPacketArr, $expireTime);
        if (empty($redPacketId)){
            E(Constant_Status::RED_PACKET_SEND_ERROR);
        }

        //--2.放入对应红包列表
        $societyId = 0;
        $this->redis->setRedPacketList($activityInfo['batch_no'], $redPacketId, $societyId, $updateRedPacketArr['rob_end_time'], $expireTime);

        //--3.添加最新的红包列表(用于首页红包走马灯)
        $this->redis->addRedPacketNewList($activityInfo['batch_no'], $redPacketId);

        //--4.生成红包金额
        if ($robType == self::RED_PACKET_ROB_LIMIT){
            $this->generateRedPacketAmount($redPacketId, $updateRedPacketArr['amount'], $num, $expireTime);
        }

        //--5.推送全服玩家
        if ($now >= $robStartTime){
            M('User_Socket')->addNotify(1, Constant_Param::SOCKET_PLAYER_DATA, [
                'red_packet' => [
                    'red_packet_id' => $redPacketId,
                    'society_name'  => '',
                    'type'          => $updateRedPacketArr['type'],
                    'player_name'   => '',
                    'player_image'  => '',
                    'message'       => '',
                    'message_id'    => 0,
                    'activity_id'   => $activityInfo['id'],
                ],
            ]);
        }else{
            //设置系统预约红包待通知列表
            $this->redis->setRedPacketSysNotifyList($activityInfo['id'], $activityInfo['batch_no'], $redPacketId, $robStartTime, $expireTime);
        }

        if ($isCommit) {
            Redis()->commitMulti();
        }

        return [$redPacketId,$activityInfo['id']];
    }

    /**
     * @desc 系统预约红包推送
     * @return bool
     */
    public function cronSysNotify(){
        $openServerList = Static_Data::getOpenServerList();
        if(empty($openServerList)){
            return false;
        }

        $currTime = tt_time();
        foreach ($openServerList as $openServer){
            $serverId = $openServer['id'];

            //活动有效性(微信分享和邀请码分享是2个活动)
            $activityInfo = Static_Data::getTypeActivityValidTime($serverId, Constant_Param::ACTIVITY_RED_PACKET);
            if(empty($activityInfo)) {
                continue;
            }

            //在活动时间范围内，才允许抢红包
            if($currTime < $activityInfo['start_time'] || $currTime > $activityInfo['end_time']) {
                continue;
            }

            //活动批次号
            $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);
            $endTime = $activityInfo['reward_end_time']+86400;

            $redPacketList = $this->redis->getRedPacketSysNotifyList($activityInfo['id'], $activityInfo['batch_no'], 0, $endTime);

            if (!empty($redPacketList)){
                foreach ($redPacketList as $redPacketId) {
                    if (empty($redPacketId)){
                        continue;
                    }
                    $redPacketInfo = $this->redis->getRedPacketInfo($redPacketId);
                    //红包是否存在
                    if (empty($redPacketInfo)){
                        continue;
                    }
                    $redPacketInfo['id'] = $redPacketId;

                    //是否在抢红包时间范围内
                    if($currTime < $redPacketInfo['rob_start_time'] || $currTime > $redPacketInfo['rob_end_time']){
                        continue;
                    }

                    M('User_Socket')->addNotify(1, Constant_Param::SOCKET_PLAYER_DATA, [
                        'red_packet' => [
                            'red_packet_id' => $redPacketId,
                            'society_name'  => '',
                            'type'          => $redPacketInfo['type'],
                            'player_name'   => '',
                            'player_image'  => '',
                            'message'       => '',
                            'message_id'    => 0,
                            'activity_id'   => $activityInfo['id'],
                        ],
                    ]);

                    $this->redis->remRedPacketSysNotifyList($activityInfo['id'], $activityInfo['batch_no'], $redPacketId);

                    Redis()->commitMulti();
                }
            }
        }

        return true;
    }
}