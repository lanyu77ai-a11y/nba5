<?php
//玩家卡牌专精训练
class Model_User_CardTrain extends Model_User_Base{
    private $cardRedis;
    private $redis;

    public function __construct(){
        parent::__construct();
        $this->cardRedis = Redis('Cards');
        $this->redis = Redis('CardTrain');
    }

    /**
     * 等级列表
     * @var array
     */
    public $staticLevelList = array();

    /**
     * 10维(类型 => 属性)
     * @var string[]
     */
    private $attrList = array(
        1 => 'two_points',
        2 => 'three_points',
        3 => 'assists',
        4 => 'rebounds',
        5 => 'steals',
        6 => 'blocks',
        7 => 'two_points_accuracy',
        8 => 'three_points_accuracy',
        9 => 'cp_defense',
        10 => 'pass',
    );

    /**
     * 开启专精训练
     * @param $cardId
     * @param $cardType
     * @return array|int
     * @throws Exception
     */
    public function startTrain($mainCardsId, $cardType = Constant_Param::COMMON_CARD_TYPE) {
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_CARD_TRAIN)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $nowTime = tt_time();
        $this->addLock();

        $mainCardInfo = M("User_Cards")->checkGetPlayerCard($mainCardsId);

        $mainStaticCard = M("User_Cards")->getStaticCardInfo($mainCardInfo['card_id']);
        if (empty($mainStaticCard)) {
            E(Constant_Status::CARD_NOT_EXISTS);
        }

        $playerCardTrainInfo = $this->redis->getCardsTrainInfo($mainCardsId, $cardType, array('train_level', 'train_attr_type', 'train_pos'));
        //没有放入槽位
        if(empty($playerCardTrainInfo['train_pos'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $cardLevel = (int)$playerCardTrainInfo['train_level'];
        $cardAttrType = (int)$playerCardTrainInfo['train_attr_type'];
        $staticCardLevelList = Static_Data::getCardProficientTrainLevelList($cardType);
        //满级判断
        if(!empty($cardLevel) && empty($staticCardLevelList[$cardLevel + 1])) {
            E(Constant_Status::CARD_TRAIN_MAX_LEVEL);
        }

        //提升上限判断
        $attrMaxNum = count($this->attrList);
        $playerCardTrainLevelInfo = $this->redis->getCardsTrainLevelInfo($mainCardsId, $cardLevel, $cardType, array('train_attr_type',  'finish_time', 'end_time'));
        if($cardAttrType >= $attrMaxNum) {
            E(Constant_Status::CARD_TRAIN_MUST_UPGRADE);
        }

        //判断上次是否完成
        if((int)$playerCardTrainLevelInfo['train_attr_type'] != $cardAttrType) {
            E(Constant_Status::PARAM_ERROR);
        }

        if(!empty($playerCardTrainLevelInfo['end_time'])){
           if($nowTime < $playerCardTrainLevelInfo['end_time'] || empty($playerCardTrainLevelInfo['finish_time'])) {
               E(Constant_Status::CARD_TRAIN_NOT_FINISH);
           }
        }

        //上一次训练未结束
        $endTime = $this->redis->getTrainTimeListById($this->uid, $cardType, $mainCardsId);
        if(!empty($endTime)) {
            E(Constant_Status::CARD_TRAIN_NOT_FINISH);
        }

        //槽位数量判断
        list(, $openSlot) = $this->getSlotInfo($cardType);
        //正在训练中的数量
        $trainingNum = $this->redis->getTrainingNum($this->uid, $cardType);
        if($openSlot <= $trainingNum) {
            E(Constant_Status::CARD_TRAIN_NO_SLOT);
        }

        $staticTrainInfo = Static_Data::getCardProficientTrainInfo($cardType, $cardLevel + 1, $cardAttrType + 1);
        if(empty($staticTrainInfo) || empty($staticTrainInfo['costs'])) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $staticTrainLevelInfo = Static_Data::getCardProficientTrainLevelInfo($cardType, $cardLevel + 1);
        if(empty($staticTrainLevelInfo['duration']) ) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $exchange = array();
        tt_cost_to_exchange($staticTrainInfo['costs'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);


        $nowTime = tt_time();
        $endTime = $nowTime + $staticTrainLevelInfo['duration'];
        $this->redis->setCardsTrainLevelInfo($mainCardsId, $cardLevel, $cardType, array(
            'train_attr_type' => $cardAttrType + 1,
            'end_time' => $endTime,
            'finish_time'=>0,
        ), $this->playerExpireTime);
        $this->redis->addTrainTimeList($this->uid, $cardType, $mainCardsId, $endTime, $this->playerExpireTime);
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'cardTrain');
        $result = array(
            'exchange' => $exchangeResult,
        );
        return $result;
    }

    /**
     * 获取槽位信息(最大可开启槽位数量、当前已开启的槽位数量、购买的槽位数量)
     * @param $cardType
     * @return array
     */
    private function getSlotInfo($cardType) {
        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('vip'));
        $playerVip = (int)$playerInfo['vip'];
        $maxSlot = M('User_VipPrivilege')->vvip(Model_User_VipPrivilege::VIP_TYPE_PROFICIENT_TRAIN_NUM, $playerVip);
        $freeSlot = M('User_VipPrivilege')->vvip(Model_User_VipPrivilege::VIP_TYPE_PROFICIENT_TRAIN_NUM, 0);
        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, array('train_pos_buy_num_'.$cardType));
        $buyNum = (int)$playerExtraInfo['train_pos_buy_num_'.$cardType];
        return array($maxSlot, $freeSlot + $buyNum, $buyNum, $playerVip);
    }

    /**
     * 取消专精训练
     * @param $mainCardsId
     * @param int $cardType
     * @return array
     * @throws Exception
     */
    public function cancelTrain($mainCardsId, $cardType = Constant_Param::COMMON_CARD_TYPE) {
        $this->addLock();
        $mainCardInfo = M("User_Cards")->checkGetPlayerCard($mainCardsId);
        $mainStaticCard = M("User_Cards")->getStaticCardInfo($mainCardInfo['card_id']);
        if (empty($mainStaticCard)) {
            E(Constant_Status::CARD_NOT_EXISTS);
        }
        $exchangeResult = array();
        //退出训练 && 退出槽位
        $pos = $this->redis->getTrainPosById($this->uid, $cardType, $mainCardsId);
        if(empty($pos)){
            E(Constant_Status::PARAM_ERROR);
        }
        $playerCardInfo = Redis('Cards')->getPlayerCardsInfo($mainCardsId, array('train_pos'));
        if(empty($playerCardInfo['train_pos']) || $playerCardInfo['train_pos'] != $pos){
            E(Constant_Status::PARAM_ERROR);
        }
        //训练中
        $nowTime = tt_time();
        $endTime = $this->redis->getTrainTimeListById($this->uid, $cardType, $mainCardsId);
        if(!empty($endTime)) {
            //防止恶意点击返还资源
            $lockKey = tt_create_rkey(array('LOCK:CANCEL_PROFICIENT_TRAIN', $this->uid, $mainCardsId, $cardType));
            $lockRes = $this->addLock($lockKey, 5, false);
            if(empty($lockRes)){
                E(Constant_Status::PLAYER_LOCKED);
            }
            //退出训练,返还资源
            $playerCardTrainInfo = $this->redis->getCardsTrainInfo($mainCardsId, $cardType, array('train_level', 'train_attr_type'));
            $cardLevel = (int)$playerCardTrainInfo['train_level'];

            //提升上限判断
            $playerCardTrainLevelInfo = $this->redis->getCardsTrainLevelInfo($mainCardsId, $cardLevel, $cardType, array('train_attr_type', 'end_time', 'finish_time'));
            if($playerCardTrainLevelInfo['train_attr_type'] != $playerCardTrainInfo['train_attr_type'] + 1) {
                E(Constant_Status::PARAM_ERROR);
            }

            if(empty($playerCardTrainLevelInfo['end_time']) || !empty($playerCardTrainLevelInfo['finish_time'])){
                E(Constant_Status::PARAM_ERROR);
            }
            $staticTrainInfo = Static_Data::getCardProficientTrainInfo($cardType, $cardLevel + 1, $playerCardTrainLevelInfo['train_attr_type']);
            if(empty($staticTrainInfo) || empty($staticTrainInfo['costs'])) {
                E(Constant_Status::CONFIG_ERROR);
            }
            $exchange = array();
            tt_reward_to_exchange($staticTrainInfo['costs'], $exchange);
            $exchangeResult = M('User_Player')->exchange($exchange);
            //退回上一个训练位
            $this->redis->setCardsTrainLevelInfo($mainCardsId, $cardLevel, $cardType, array(
                'train_attr_type' => $playerCardTrainLevelInfo['train_attr_type'] - 1,
                'end_time' => $playerCardTrainLevelInfo['train_attr_type'] - 1 > 0?$nowTime:0,
                'finish_time'=> $playerCardTrainLevelInfo['train_attr_type'] - 1 > 0?$nowTime:0,
            ), $this->playerExpireTime);
        }
        //训练位置--
        $this->redis->remTrainPosById($this->uid, $cardType, $mainCardsId, $this->playerExpireTime);
        $this->redis->setCardsTrainInfo($mainCardsId, $cardType, array("train_pos"=>0), $this->playerExpireTime);
        //训练时间位--
        $this->redis->remTrainTimeList($this->uid, $cardType, $mainCardsId, $this->playerExpireTime);
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'cardTrain');
        $result = array(
            'exchange' => $exchangeResult,
        );
        return $result;
    }

    /**
     * 完成专精训练
     * @param $mainCardsId
     * @param int $cardType
     * @return array|int
     * @throws Exception
     */
    public function finishTrain($mainCardsId, $cardType = Constant_Param::COMMON_CARD_TYPE) {
        $this->addLock();
        $mainCardInfo = M("User_Cards")->checkGetPlayerCard($mainCardsId);
        $mainStaticCard = M("User_Cards")->getStaticCardInfo($mainCardInfo['card_id']);
        if (empty($mainStaticCard)) {
            E(Constant_Status::CARD_NOT_EXISTS);
        }
        $endTime = $this->redis->getTrainTimeListById($this->uid, $cardType, $mainCardsId);
        if(empty($endTime)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        if($endTime > $nowTime) {
            E(Constant_Status::CARD_TRAIN_NOT_FINISH);
        }
        $playerCardTrainInfo = $this->redis->getCardsTrainInfo($mainCardsId, $cardType, array('train_level', 'train_attr_type', 'train_pos'));
        $cardLevel = (int)$playerCardTrainInfo['train_level'];
        if(empty($playerCardTrainInfo['train_attr_type'])){
            $playerCardTrainInfo['train_attr_type'] = 0;
        }

        $playerCardTrainLevelInfo = $this->redis->getCardsTrainLevelInfo($mainCardsId, $cardLevel, $cardType, array('train_attr_type'));
        if(empty($playerCardTrainLevelInfo['train_attr_type'])){
            $playerCardTrainLevelInfo['train_attr_type'] = 0;
        }
        if($playerCardTrainInfo['train_attr_type'] != $playerCardTrainLevelInfo['train_attr_type'] - 1) {
            E(Constant_Status::PARAM_ERROR) ;
        }

        $staticTrainInfo = Static_Data::getCardProficientTrainInfo($cardType, $cardLevel + 1, $playerCardTrainLevelInfo['train_attr_type']);
        if(!empty($staticTrainInfo['costs'])){
            foreach ($staticTrainInfo['costs'] as $row){
                //记录资源消耗活动进度
                if($row['0'] != Constant_Param::AWARD_TYPE_ITEM){
                    //资源消耗活动
                    M('Common_Tracer')->resourceActivity(1, $row['0'], $this->uid, $row[2], $nowTime);
                }
            }
        }
        $this->redis->setCardsTrainInfo($mainCardsId, $cardType, array('train_attr_type' => $playerCardTrainLevelInfo['train_attr_type']), $this->playerExpireTime);
        $this->redis->setCardsTrainLevelInfo($mainCardsId, $cardLevel, $cardType, array(
            'finish_time' => $nowTime,
        ), $this->playerExpireTime);
        //训练时间位--
        $this->redis->remTrainTimeList($this->uid, $cardType, $mainCardsId, $this->playerExpireTime);
        //更新战力
        Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($mainCardsId));
        //Trace Log++
        M('Common_Tracer')->trace(Model_Common_Tracer::FINISH_CARD_TRAIN, $this->uid, 1, $mainCardsId, array($cardLevel, $playerCardTrainLevelInfo['train_attr_type'], $playerCardTrainInfo['train_pos'], $mainCardInfo['card_id'], $mainStaticCard['card_member_id']));
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'cardTrain');

        $result = array(
            'id'=>$mainCardsId
        );
        return $result;
    }

    /**
     * 购买专精训练槽位
     * @param int $cardType
     * @return array|int
     * @throws Exception
     * 785
     * {"buy_slot":[500,1000,1500,2000],"buy_slot_type":2,"cd_cost":[10,100]}
     * 专精训练位解锁消耗
     */
    public function buyTrainPos($cardType = Constant_Param::COMMON_CARD_TYPE) {
        $this->addLock();
        list($maxSlot, $openSlot, $buySlot) = $this->getSlotInfo($cardType);
        if($openSlot >= $maxSlot) {
            E(Constant_Status::CARD_TRAIN_MAX_SLOT);
        }
        $paraConfig = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_PROFICIENT_TRAIN, true);
        if(empty($paraConfig['buy_slot'])) {
            E(Constant_Status::CONFIG_ERROR);
        }
        if(!empty($paraConfig['buy_slot'][$buySlot])) {
            $costNum = $paraConfig['buy_slot'][$buySlot];
        } else {
            $costNum = end($paraConfig['buy_slot']);
        }
        if($costNum <= 0){
            E(Constant_Status::CONFIG_ERROR);
        }
        $exchange = array();
        tt_reward_to_exchange(array(array($paraConfig['buy_slot_type'], 0, -$costNum)), $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        Redis('PlayerExtra')->savePlayerExtra($this->uid, array('train_pos_buy_num_'.$cardType => $buySlot + 1), $this->playerExpireTime);
        $result = array(
            'exchange' => $exchangeResult,
        );
        return $result;
    }

    /**
     * 专精培养升级
     * @param $mainCardsId
     * @param int $cardType
     * @return array
     * @throws Exception
     */
    public function upgrade($mainCardsId, $cardType = Constant_Param::COMMON_CARD_TYPE) {
        $this->addLock();
        $mainCardInfo = M("User_Cards")->checkGetPlayerCard($mainCardsId);
        $mainStaticCard = M("User_Cards")->getStaticCardInfo($mainCardInfo['card_id']);
        if (empty($mainStaticCard)) {
            E(Constant_Status::CARD_NOT_EXISTS);
        }

        $playerCardTrainInfo = $this->redis->getCardsTrainInfo($mainCardsId, $cardType, array('train_level', 'train_attr_type'));
        $cardLevel = (int)$playerCardTrainInfo['train_level'];
        if(empty($playerCardTrainInfo['train_attr_type'])){
            $playerCardTrainInfo['train_attr_type'] = 0;
        }
        $staticCardLevelList = Static_Data::getCardProficientTrainLevelList($cardType);
        //满级判断
        if(!empty($cardLevel) && empty($staticCardLevelList[$cardLevel + 1])) {
            E(Constant_Status::CARD_TRAIN_MAX_LEVEL);
        }

        //是否可升级判断
        $attrMaxNum = count($this->attrList);
        if($playerCardTrainInfo['train_attr_type'] < $attrMaxNum) {
            E(Constant_Status::PARAM_ERROR);
        }
        $staticTrainLevelInfo = Static_Data::getCardProficientTrainLevelInfo($cardType, $cardLevel + 1);
        if(empty($staticTrainLevelInfo) || empty($staticTrainLevelInfo['costs'])) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $exchange = array();
        tt_cost_to_exchange($staticTrainLevelInfo['costs'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        $this->redis->setCardsTrainInfo($mainCardsId, $cardType, array(
            'train_level' => $cardLevel + 1,
            'train_attr_type' => 0,
        ), $this->playerExpireTime);

        //删除上级培养数据
        $this->redis->deleteCardsTrainLevelKey($mainCardsId, $cardLevel, $cardType);

        //升级额外加专精点数
        if($staticTrainLevelInfo['add_point'] > 0){
            Redis('Cards')->incrPlayerCards($mainCardsId, $staticTrainLevelInfo['add_point'], 'points',$this->playerExpireTime);
        }
        //更新战力
        Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($mainCardsId));
        //Trace Log++
        M('Common_Tracer')->trace(Model_Common_Tracer::UPGRADE_CARD_TRAIN, $this->uid, 1, $mainCardsId, array($cardLevel + 1, $mainCardInfo['card_id'], $mainStaticCard['card_member_id']));
        $result = array(
            'exchange' => $exchangeResult,
            'add_point' => $staticTrainLevelInfo['add_point'],
            'level' => array(
                'from' => $cardLevel,
                'to' => $cardLevel + 1,
            ),
        );
        return $result;
    }


    /**
     * 专精训练槽位列表
     * @param int $cardType
     * @return array
     * @throws Exception
     */
    public function getTrainPosList($cardType = Constant_Param::COMMON_CARD_TYPE) {
        list($maxSlot, $openSlot, $buySlot, $playerVip) = $this->getSlotInfo($cardType);
        $paraConfig = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_PROFICIENT_TRAIN, true);
        $nowTime = tt_time();
        $cardsList = $this->redis->getTrainPosList($this->uid, $cardType);
        $list = array();
        $staticCardLevelList = Static_Data::getCardProficientTrainLevelList($cardType);
        krsort($staticCardLevelList);
        foreach ($cardsList as $cardsId => $posNum) {
            $mainCardInfo = M("User_Cards")->checkGetPlayerCard($cardsId);
            if(!empty($mainCardInfo)) {
                $playerCardTrainInfo = $this->redis->getCardsTrainInfo($cardsId, $cardType, array('train_level'));
                $playerCardTrainLevelInfo = $this->redis->getCardsTrainLevelInfo($cardsId, (int)$playerCardTrainInfo['train_level'], $cardType, array('train_attr_type', 'end_time', 'finish_time'));
                $staticLevelInfo = Static_Data::getCardProficientTrainLevelInfo($cardType, (int)$playerCardTrainInfo['train_level'] + 1);
                $endTime = $this->redis->getTrainTimeListById($this->uid, $cardType, $cardsId);
                //默认第一个
                if(empty($playerCardTrainLevelInfo['train_attr_type'])){
                    $playerCardTrainLevelInfo['train_attr_type'] = 1;
                }
                $info = array(
                    'cards_id' => $cardsId,
                    'train_level'=>  (int)$playerCardTrainInfo['train_level'],
                    'train_attr_type'=>  (int)$playerCardTrainLevelInfo['train_attr_type'],
                    'attr_info' => array(
                        'key' => $this->attrList[$playerCardTrainLevelInfo['train_attr_type']],
                        'value' => !empty($staticLevelInfo['add_attr'])?$staticLevelInfo['add_attr']:0,
                    ),
                    'duration' => !empty($staticLevelInfo['duration'])?$staticLevelInfo['duration']:0,
                    'end_time' => !empty($playerCardTrainLevelInfo['end_time'])?$playerCardTrainLevelInfo['end_time']:0,
                    'finish_time' => !empty($playerCardTrainLevelInfo['finish_time'])?$playerCardTrainLevelInfo['finish_time']:0,
                    'pos'      => $posNum,
                    'remain' => $endTime > $nowTime ? $endTime - $nowTime : 0,
                );
                $list[] = $info;
            }
        }
        $vipList = array();
        $vipPrivilege = Static_Data::getVipPrivilegeInfo(Model_User_VipPrivilege::VIP_TYPE_PROFICIENT_TRAIN_NUM);
        $maxVip = Static_Data::getMaxVipLevel();
        for ($i = 0; $i <= $maxVip ;$i++){
            $times = (int)$vipPrivilege['vip'.$i];
            if(!isset($vipList[$times])){
                $vipList[$times] = $i;
            }
        }
        //删除次数和vip0一样的数据，其他都是对应vip等级才开放
        unset($vipList[(int)$vipPrivilege['vip0']]);
        //NEW：先读后写，进入训练室时刷新 card_train flag
        $lastCheckTime = Redis("Player")->getPlayerCheckTime($this->uid, 'card_train');
        Redis("Player")->setPlayerCheckTime($this->uid, 'card_train', $nowTime, $this->playerExpireTime);
        M('User_Flag')->triggerFlag($this->uid, 'cardTrain');
        $speedItemIds = Static_Data::getItemListByType(Constant_Param::ITEM_TYPE_CARD_TRAIN_SPEED);
        $speenItem = array();
        if($speedItemIds){
            $speedItemId = current($speedItemIds);
            $speenItem = Static_Data::getItemInfo($speedItemId);
            $bagInfo = Redis('PlayerBag')->getBagInfo($this->uid, $speedItemId, ['num', 'add_time']);
            $speenItem['player_num'] = !empty($bagInfo['num'])?$bagInfo['num']:0;
        }

        $result = array(
            'slot' => array(
                'max' => (int)$vipPrivilege['vip'.$maxVip],
                'open' => $openSlot,
                'buy' => $buySlot,
                'buy_cost' => $paraConfig['buy_slot'],
                'vip_list' => $vipList,
                'vip_level' => $playerVip,
            ),
            'list' => $list,
            'speed_item'=>$speenItem,
            'max_level'=>current($staticCardLevelList),
        );
        // 专精币不足时触发礼包（进入训练室列表界面）
        $trainTicketStaticList = Static_Data::getCardProficientTrainLevelList($cardType);
        if (!empty($trainTicketStaticList)) {
            $nextLevelInfo = current($trainTicketStaticList); // 取最低一级消耗
            foreach ($trainTicketStaticList as $levelInfo) {
                if (!empty($levelInfo['costs'])) {
                    foreach ($levelInfo['costs'] as $costItem) {
                        if ($costItem[0] == Constant_Param::RESOURCE_TRAINING_TICKET) {
                            $nextLevelInfo = $levelInfo;
                            break 2;
                        }
                    }
                }
            }
            $trainTicketCostNum = 0;
            if (!empty($nextLevelInfo['costs'])) {
                foreach ($nextLevelInfo['costs'] as $costItem) {
                    if ($costItem[0] == Constant_Param::RESOURCE_TRAINING_TICKET) {
                        $trainTicketCostNum = (int)$costItem[2];
                        break;
                    }
                }
            }
            if ($trainTicketCostNum > 0) {
                $playerInfo = Redis('Player')->getPlayerById($this->uid, array('training_ticket'));
                $playerTrainTicket = (int)($playerInfo['training_ticket'] ?? 0);
                if ($playerTrainTicket < $trainTicketCostNum) {
                    M('User_ActivityTriggerGift')->checkAddTypeTriggerGift(Model_User_ActivityTriggerGift::TRIGGER_TYPE_CARD_PROFICIENT_TICKET, 0, 0);
                }
            }
        }
        return $result;
    }

    /**
     * 卡牌加入槽位
     * @param $mainCardsId
     * @param $pos
     * @param int $cardType
     * @return array
     * @throws Exception
     */
    public function addTrainPos($mainCardsId, $pos, $cardType = Constant_Param::COMMON_CARD_TYPE){
        $this->addLock();
        list($maxSlot, $openSlot, $buySlot, $playerVip) = $this->getSlotInfo($cardType);
        if(!tt_is_int($pos)){
            E(Constant_Status::PARAM_ERROR);
        }
        if($pos < 1 || $pos > $openSlot){
            E(Constant_Status::PARAM_ERROR);
        }
        $mainCardInfo = M("User_Cards")->checkGetPlayerCard($mainCardsId);
        $mainStaticCard = M("User_Cards")->getStaticCardInfo($mainCardInfo['card_id']);
        if (empty($mainStaticCard)) {
            E(Constant_Status::CARD_NOT_EXISTS);
        }
        $cardsList = $this->redis->getTrainPosList($this->uid, $cardType);
        //卡牌已经在槽位上
        if(isset($cardsList[$mainCardsId])){
            E(Constant_Status::PARAM_ERROR);
        }
        $posList = array();
        if($cardsList){
            foreach ($cardsList as $cardsId =>$cardPos){
                $posList[$cardPos] = $cardsId;
            }
        }
        //该位置已经有卡牌了
        if(!empty($posList[$pos])){
            E(Constant_Status::PARAM_ERROR);
        }
        //加入槽位
        $this->redis->setCardsTrainInfo($mainCardsId, $cardType, array("train_pos"=>$pos), $this->playerExpireTime);
        $this->redis->addTrainPosList($this->uid, $cardType, $mainCardsId, $pos, $this->playerExpireTime);
        $result = array(
            'pos'=>$pos
        );
        return $result;
    }


    /**
     * 专精培养首页
     * @param $mainCardsId
     * @param int $cardType
     * @return array
     * @throws Exception
     */
    public function index($mainCardsId, $cardType = Constant_Param::COMMON_CARD_TYPE) {
        $mainCardInfo = M("User_Cards")->checkGetPlayerCard($mainCardsId);
        $mainStaticCard = M("User_Cards")->getStaticCardInfo($mainCardInfo['card_id']);
        if (empty($mainStaticCard)) {
            E(Constant_Status::CARD_NOT_EXISTS);
        }
        $playerCardTrainInfo = $this->redis->getCardsTrainInfo($mainCardsId, $cardType, array('train_level', 'train_attr_type'));
        $cardLevel = (int)$playerCardTrainInfo['train_level'];
        $playerCardTrainLevelInfo = $this->redis->getCardsTrainLevelInfo($mainCardsId, $cardLevel, $cardType, array('train_attr_type', 'end_time'));

        $isMax = 0;
        $isUpgrade = 0;
        $isFinish = 0;
        $isNext = 0;
        $costs = array();
        $staticCardLevelList = Static_Data::getCardProficientTrainLevelList($cardType);
        if(!empty($cardLevel) && empty($staticCardLevelList[$cardLevel + 1])) {
            $isMax = 1;
        }

        $nowTime = tt_time();
        $attrMaxNum = count($this->attrList);
        $effectiveAttrType = (int)$playerCardTrainInfo['train_attr_type'];
        if(empty($isMax)) {
            if($effectiveAttrType >= $attrMaxNum) {
                $isUpgrade = 1;
                $staticTrainLevelInfo = Static_Data::getCardProficientTrainLevelInfo($cardType, $cardLevel + 1);
                $costs = tt_get_view_rewards($staticTrainLevelInfo['costs']);
            } else {
                if($effectiveAttrType >= (int)$playerCardTrainLevelInfo['train_attr_type']) {
                    $isNext = 1;
                }
                if(!empty($playerCardTrainLevelInfo['end_time']) && $playerCardTrainLevelInfo['end_time'] <= $nowTime) {
                    $isFinish = 1;
                    $staticTrainInfo = Static_Data::getCardProficientTrainInfo($cardType, $cardLevel + 1, $effectiveAttrType + 1);
                } else {
                    $staticTrainInfo = Static_Data::getCardProficientTrainInfo($cardType, $cardLevel + 1, $effectiveAttrType ?: 1);
                }
                $costs = tt_get_view_rewards($staticTrainInfo['costs']);
            }
        }

        $staticTrainLevelInfo = Static_Data::getCardProficientTrainLevelInfo($cardType, $isMax ? $cardLevel : $cardLevel + 1);
        $addAttrs = array();
        if(!empty($effectiveAttrType)) {
            foreach ($this->attrList as $attrType => $attrFiled) {
                if($attrType <= $effectiveAttrType) {
                    $addAttrs[$attrFiled] = $staticTrainLevelInfo['add_attr'];
                }
            }
        }
        list(, $openSlot) = $this->getSlotInfo($cardType);
        $useSlot = $this->redis->getTrainPosNum($this->uid, $cardType);
        if(!empty($costs)) {
           // $player = M('User_Player')->getPlayer()->playerInfo;
            foreach ($costs as &$cost) {
                if($cost['award_type'] == 100) {
                    $cost['has_num'] = M('User_PlayerBag')->getItemNum($cost['award_info']['id']);
                } else {
                    //$resource = Constant_HashMap::$resource[$cost['award_type']];
                    //$cost['has_num'] = !empty($player[$resource]) ? (int)$player[$resource] : 0;
                }
            }
        }
        $remainTime = 0;
        if($playerCardTrainLevelInfo['train_attr_type'] > $effectiveAttrType) {
            $remainTime = (int)$playerCardTrainLevelInfo['end_time'] - $nowTime;
            if($remainTime < 0) {
                $remainTime = 0;
            }
        }
        $result = array(
            'costs' => $costs,
            'card_info' => $mainCardInfo,
            'is_max' => $isMax,
            'is_upgrade' => $isUpgrade,
            'is_finish' => $isFinish,
            'is_next' => $isNext,
            'add_attrs' => $addAttrs,
            'effective_attr_type' => $effectiveAttrType,
            'remain_time' => $remainTime,
            'duration' => $staticTrainLevelInfo['duration'],
            'level' => $cardLevel,
            'slot' => array(
                'open' => $openSlot,
                'use' => $useSlot,
            ),
        );
        // 专精币不足时触发礼包（本次或下次训练）
        if (empty($isMax)) {
            $trainTicketCostNum = 0;
            foreach ($costs as $costItem) {
                if (!empty($costItem['award_type']) && $costItem['award_type'] == Constant_Param::RESOURCE_TRAINING_TICKET) {
                    $trainTicketCostNum = (int)$costItem['award_num'];
                    break;
                }
            }
            if ($trainTicketCostNum > 0) {
                $playerInfo = Redis('Player')->getPlayerById($this->uid, array('training_ticket'));
                $playerTrainTicket = (int)($playerInfo['training_ticket'] ?? 0);
                if ($playerTrainTicket < $trainTicketCostNum) {
                    M('User_ActivityTriggerGift')->checkAddTypeTriggerGift(Model_User_ActivityTriggerGift::TRIGGER_TYPE_CARD_TRAIN_TICKET, 0, 0);
                }
            }
        }
        return $result;
    }

    /**
     * 使用道具：加速专精训练
     * @param $mainCardsId
     * @param $cardType
     * @param $itemId
     * @param $itemNum
     * @return array
     * @throws Exception
     */
    public function expediteProficientTrain($mainCardsId, $cardType, $itemId, $itemNum) {
        $mainCardInfo = M("User_Cards")->checkGetPlayerCard($mainCardsId);
        $endTime = $this->redis->getTrainTimeListById($this->uid, $cardType, $mainCardsId);
        //查无训练数据
        if(empty($endTime) || $endTime <= 0) {
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        //训练已完成
        if($endTime <= $nowTime) {
            E(Constant_Status::CARD_TRAIN_HAS_FINISH);
        }

        if(empty($itemId) || !tt_is_int($itemNum) || $itemNum <= 0) {
            E(Constant_Status::PARAM_ERROR);
        }
        $staticItemInfo = Static_Data::getItemInfo($itemId);
        if(!$staticItemInfo || empty($staticItemInfo['args']) || $staticItemInfo['args'] <= 0){
            E(Constant_Status::PARAM_ERROR);
        }
        if($staticItemInfo['type'] != Constant_Param::ITEM_TYPE_CARD_TRAIN_SPEED ){
            E(Constant_Status::PARAM_ERROR);
        }

        $bagInfo = Redis('PlayerBag')->getBagInfo($this->uid, $itemId, ['num']);
        //道具数量不足
        if(empty($bagInfo['num']) || $bagInfo['num'] < $itemNum){
            E(Constant_Status::ITEM_NOT_ENOUGH);
        }
        $newEndTime = $endTime - ($staticItemInfo['args'] * $itemNum);
        $playerCardTrainInfo = $this->redis->getCardsTrainInfo($mainCardsId, $cardType, array('train_level'));
        $cardLevel = (int)$playerCardTrainInfo['train_level'];

        $playerCardTrainLevelInfo = $this->redis->getCardsTrainLevelInfo($mainCardsId, $cardLevel, $cardType, array('train_attr_type'));
        $this->redis->setCardsTrainLevelInfo($mainCardsId, $cardLevel, $cardType, array(
            'end_time' => $newEndTime,
        ), $this->playerExpireTime);
        // 道具消耗活动进度由 PlayerBag::useItem -> Resource::exchange -> PlayerBag::useItems
        // 已对 cost_items 上报 ACTIVITY_ITEM_COST_TIMES，此处再上报会导致翻倍（如用 5 个记成 10）
        $this->redis->addTrainTimeList($this->uid, $cardType, $mainCardsId, $newEndTime, $this->playerExpireTime);
        $result = array(
            'use_item_num'=>$itemNum,
            'speed'=>$staticItemInfo['args'] * $itemNum,
            'old_end_time'=>$endTime,
            'new_end_time'=>$newEndTime,
        );
        return $result;
    }

    /**
     * 判断卡牌是否可以删除
     * @param $playerId
     * @param $cardsId
     * @param $cardType
     * @return bool
     * @throws Exception
     */
    public function checkDelCard($playerId, $cardsId, $cardType) {
        $endTime = $this->redis->getTrainTimeListById($playerId, $cardType, $cardsId);
        //卡牌专精培养中
        if(!empty($endTime)) {
            E(Constant_Status::CARD_TRAIN_NOT_FINISH);
        }
        return true;
    }


    /**
     * 删除卡牌专精训练信息
     * @param $cardId
     * @param $cardType
     * @return bool|int
     */
    public function delPlayerCardsTrain($playerId, $cardsId, $cardType = Constant_Param::COMMON_CARD_TYPE) {
        $playerCardTrainInfo = $this->redis->getCardsTrainInfo($cardsId, $cardType, array('train_level'));
        $level = (int)$playerCardTrainInfo['train_level'];

        $this->redis->deleteCardsTrainLevelKey($cardsId, $level, $cardType);
        $this->redis->remTrainPosById($playerId, $cardType, $cardsId, 0);
        $this->redis->remTrainTimeList($playerId, $cardType, $cardsId, 0);
        //$this->redis->setCardsTrainInfo($cardsId, $cardType, array("train_pos"=>0), $this->playerExpireTime);
        return true;
    }

    /**
     * 继承卡牌专精训练等级数据
     * @param $mainCardsId
     * @param $inheritCardId
     * @param int $cardType
     * @return bool
     */
    public function inherit($mainCardsId, $inheritCardId, $cardType = Constant_Param::COMMON_CARD_TYPE) {
        $inheritTrain = $this->redis->getCardsTrainInfo($inheritCardId, $cardType, array('train_level', 'train_attr_type', 'train_pos'));
        $mainTrain =    $this->redis->getCardsTrainInfo($mainCardsId, $cardType,   array('train_level', 'train_attr_type', 'train_pos'));
        foreach (array('train_level', 'train_attr_type', 'train_pos') as $field){
            if(empty($inheritTrain[$field])){
                $inheritTrain[$field] = 0;
            }
            if(empty($mainTrain[$field])){
                $mainTrain[$field] = 0;
            }
        }

        $nowTime = tt_time();
        //当前等级数据
        $currLevel = $this->redis->getCardsTrainLevelInfo($inheritCardId, $inheritTrain['train_level'], $cardType, array('train_attr_type', 'end_time', 'finish_time'));
        $this->redis->setCardsTrainLevelInfo($mainCardsId, $inheritTrain["train_level"], $cardType, $currLevel, $this->playerExpireTime);

        $attrMaxNum = count($this->attrList);
        //训练等级数据
        if($mainTrain["train_level"] >= $inheritTrain['train_level']){
            //删除多出的等级
            for ($delLevel = $inheritTrain['train_level'] + 1; $delLevel <= $mainTrain["train_level"]; $delLevel ++){
                $this->redis->setCardsTrainLevelInfo($mainCardsId, $delLevel, $cardType, array(
                    'train_attr_type'=>0,
                    'end_time'=>0,
                    'finish_time'=>0,
                ), $this->playerExpireTime);
            }
        }else{
            //补充低等级训练数据
            for ($addLevel = 0 ; $addLevel < $inheritTrain['train_level']; $addLevel ++){
                $this->redis->setCardsTrainLevelInfo($mainCardsId, $addLevel, $cardType, array(
                    'train_attr_type'=>$attrMaxNum,
                    'end_time'=>$nowTime,
                    'finish_time'=>$nowTime,
                ), $this->playerExpireTime);
            }
        }

        //被继承卡牌专精等级数值清空
        for ($checkLevel =0; $checkLevel<=$inheritTrain['train_level']; $checkLevel++){
            $this->redis->setCardsTrainLevelInfo($inheritCardId, $checkLevel, $cardType, array('train_attr_type'=>0,'end_time'=>0,'finish_time'=>0), $this->playerExpireTime);
        }

        //训练位置
        $this->redis->remTrainPosById($this->uid, $cardType, $inheritCardId, $this->playerExpireTime);
        $this->redis->remTrainPosById($this->uid, $cardType, $mainCardsId, $this->playerExpireTime);
        $trainPos = $this->redis->getTrainPosById($this->uid, $cardType, $inheritCardId);
        if($trainPos){
            $this->redis->addTrainPosList($this->uid, $cardType, $mainCardsId, $trainPos, $this->playerExpireTime);
        }

        //训练时间
        $this->redis->remTrainTimeList($this->uid, $cardType, $inheritCardId, $this->playerExpireTime);
        $this->redis->remTrainTimeList($this->uid, $cardType, $mainCardsId, $this->playerExpireTime);
        $trainEndTime = $this->redis->getTrainTimeListById($this->uid, $cardType, $inheritCardId);
        if($trainEndTime){
            $this->redis->addTrainTimeList($this->uid, $cardType, $mainCardsId, $trainEndTime, $this->playerExpireTime);
        }
        return true;

    }

    /**
     * @param $level
     * @param $cardType
     * @return mixed
     */
    private function getStaticTrainLevelInfo($level, $cardType) {
        if(empty($this->staticLevelList[$cardType][$level])) {
            $this->staticTrainLevelList[$cardType][$level] = Static_Data::getCardProficientTrainLevelInfo($cardType, $level);
        }
        return $this->staticTrainLevelList[$cardType][$level];
    }


    /**
     * 获取专精训练培养属性
     * @param $cardId
     * @param $cardType
     * @param $cardInfo
     * @return bool
     */
    public function getTrainAttr($cardsId, $cardType, &$cardInfo) {
        if(empty($cardInfo['train_level']) && empty($cardInfo['train_attr_type'])) {
            return false;
        }
        $cardLevel = (int)$cardInfo['train_level'];
        $attrType = (int)$cardInfo['train_attr_type'];
        if(!empty($cardLevel)) {
            $staticLevelInfo = $this->getStaticTrainLevelInfo($cardLevel, $cardType);
            foreach ($this->attrList as $field) {
//                if(!isset($cardInfo['pt_extra_attrs'][$field])) {
//                    $cardInfo['pt_extra_attrs'][$field] = 0;
//                }
//                $cardInfo['pt_extra_attrs'][$field] += $staticLevelInfo['total_attr'];
//                if (!isset($cardInfo['inherits_attrs'][$field])) {
//                    $cardInfo['inherits_attrs'][$field] = 0;
//                }
//                $cardInfo['inherits_attrs'][$field] += $staticLevelInfo['total_attr'];


                $cardInfo[$field] += $staticLevelInfo['total_attr'];
            }
        }

        if(!empty($attrType)) {
            $staticCurrentLevelInfo = $this->getStaticTrainLevelInfo($cardLevel + 1, $cardType);
            foreach ($this->attrList as $tmpType => $field) {
                if($tmpType > $attrType) {
                    break;
                }
//                if(!isset($cardInfo['pt_extra_attrs'][$field])) {
//                    $cardInfo['pt_extra_attrs'][$field] = 0;
//                }
//                $cardInfo['pt_extra_attrs'][$field] += $staticCurrentLevelInfo['add_attr'];
//                if (!isset($cardInfo['inherits_attrs'][$field])) {
//                    $cardInfo['inherits_attrs'][$field] = 0;
//                }
//                $cardInfo['inherits_attrs'][$field] += $staticCurrentLevelInfo['add_attr'];

                $cardInfo[$field] += $staticCurrentLevelInfo['add_attr'];
            }
        }
        return true;
    }

    /**
     * 更新卡牌专精红点
     * @return array|bool
     */
    public function queueUpdateFlag(){
        //功能未开启 没有红点
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_CARD_TRAIN)) {
            return false;
        }
        $cardType = Constant_Param::COMMON_CARD_TYPE;
        $flag = 0;
        //NEW
        $lastCheckTime = Redis("Player")->getPlayerCheckTime($this->uid, 'card_train');
        if(empty($lastCheckTime)){
            $flag = 1;
        }

        $nowTime = tt_time();
        //球员专精训练完成红点
        if(empty($flag)){
            $trainList = $this->redis->getTrainingList($this->uid, $cardType);
            if($trainList){
                foreach ($trainList as $mainCardsId =>$endTime){
                    $playerCardTrainInfo = $this->redis->getCardsTrainInfo($mainCardsId, $cardType, array('train_level', 'train_attr_type'));
                    $cardLevel = (int)$playerCardTrainInfo['train_level'];
                    $playerCardTrainLevel = $this->redis->getCardsTrainLevelInfo($mainCardsId, $cardLevel, $cardType, array('end_time', 'finish_time'));

                    if(!empty($playerCardTrainLevel['end_time']) && $nowTime >= $endTime && empty($playerCardTrainLevel['finish_time'])){
                        $flag = $mainCardsId;
                        break;
                    }
                }
            }
        }
        //更新红点
        M('User_Flag')->setPlayerFlag(['card_train' => $flag]);
        Redis()->commitMulti();
        return array(
            'card_train' => $flag,
        );
    }
}