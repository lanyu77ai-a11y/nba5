<?php
//卡牌租借
//借出卡牌 不能上阵 不能培养 不能回收
//借进卡牌 只能上阵公会阵容  不能培养 不能回收  到期归还后 需要用征程阵容同步公会阵容
class Model_User_Lease extends Model_User_Base{
    //公会联盟市场
    const MARKET_TYPE_SOCIETY = 1;
    //本小服市场
    const MARKET_TYPE_SERVER = 2;
    //租借系统 redis key 过期秒数
    const EXPIRE_SECONDS =  86400 * 20;


    //租借状态：下架
    const LEASE_STATE_OFFLINE = 0;
    //租借状态：上架 竞价中
    const LEASE_STATE_ONLINE = 1;
    //租借状态：租借成交 卡牌离队中
    const LEASE_STATE_TRANSFER = 2;
    //租借状态：交易完成 卡牌归队
    const LEASE_STATE_FINISH = 3;

    private $redis;

    public function __construct(){
        parent::__construct();
        $this->redis = Redis('Lease');
    }

    /**
     * 选择单张卡牌挂牌
     * 勾选就是2选1，【联盟市场】【本服市场】，默认勾选【联盟市场】，
    【联盟市场】，勾选后，48小时都待在联盟市场，不会去到本服市场
    【本服市场】，勾选后，24小时待在联盟市场，
    如无人竞价，则24小时后开始进入本服市场
    如有人竞价，则后24小时待在联盟市场
     * @param $playerCardsId
     * @param $marketType
     * @return array
     * @throws Exception
     */
    public function publish($playerCardsId, $autoServer = 0){
        //功能开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_CARD_LEASE)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        /** @var Model_Static_Parameter $paramModel */
        $paramModel = M("Static_Parameter");
        $noticeStop = $paramModel->getFrontNoticeStop();
        // 维护中 && 不在白名单内
        if ($noticeStop["state"] == 1) { // 停服状态
            E(Constant_Status::PARAM_ERROR);
        }
        //加锁
        $this->addLock();
        //还没有加入公会
        $societyId = M("User_Society")->getPlayerSocietyId($this->uid);
        if(empty($societyId)){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }
        //初始挂牌 只能挂在公会市场，24h无人出价后 自动转入本服市场
        $marketType = self::MARKET_TYPE_SOCIETY;
        $marketTypeId = $societyId;
        //卡牌租借配置
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_LEASE, true);
        if(!isset($paramData['publish_max_num']) || !isset($paramData['min_ability']) || !isset($paramData['min_quality']) ){
            E(Constant_Status::CONFIG_ERROR);
        }
        //加入市场消耗资源
        if(!isset($paramData['add_market_cost_type']) || !isset($paramData['add_market_cost_item_id']) || !isset($paramData['add_market_cost_num']) ){
            E(Constant_Status::CONFIG_ERROR);
        }
        if(!isset($paramData['bid_cost_type']) || !isset($paramData['bid_cost_rate']) || !isset($paramData['bid_onekey_cost_rate']) || !isset($paramData['bid_add_cost'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        //玩家当前挂牌中的卡牌数量 该规则为：挂牌中+交易中球员=3
        //$playerCardsId=>$leaseId
        $playerLeaseOutList = $this->redis->getPlayerLeaseOutList($this->uid);
        //卡牌租借数量已满
        if(count($playerLeaseOutList) >= $paramData['publish_max_num']){
            E(Constant_Status::PLAYER_CARDS_LEASE_MAX);
        }

        //是否可以挂牌租借
        $playerCardsInfo = $this->checkPublishCard($playerCardsId, $paramData);

        //扣资源
        $exchange = array();
        tt_cost_to_exchange(array(array($paramData['add_market_cost_type'], $paramData['add_market_cost_item_id'], $paramData['add_market_cost_num'])), $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        //初始价格
        $initCost = ceil($paramData['bid_cost_rate'] * $playerCardsInfo['ability']);
        //一口价
        $onekeyCost = ceil($paramData['bid_onekey_cost_rate'] * $playerCardsInfo['ability']);

        $nowTime = tt_time();
        $newLeaseId = $this->redis->getNewCardsLeaseId();
        $newLeaseData = array(
            'id'      =>$newLeaseId,
            'player_id' => $this->uid,
            'cards_id' => $playerCardsId,
            'ability' => $playerCardsInfo['ability'],
            'quality' => $playerCardsInfo['quality'],
            'bid_cost_type' => $paramData['bid_cost_type'],
            'bid_init_cost' => $initCost,
            'bid_onekey_cost' => $onekeyCost,
            'bid_deal_cost' => 0,
            'market_type' => $marketType,
            'market_type_id' => $marketTypeId,
            'add_market_time' => $nowTime,
            'rem_market_time' => 0,
            'last_offer' => '',
            'deal_player_id' => 0,
            'deal_time' => 0,
            'finish_time' => 0,
            'auto_server'=>!empty($autoServer)?1:0,
            'state' => self::LEASE_STATE_ONLINE,
        );
        $this->redis->setCardsLeaseInfo($newLeaseId, $newLeaseData, self::EXPIRE_SECONDS);
        //卖家租出列表++
        $this->redis->addPlayerLeaseOutList($this->uid, $playerCardsId, $newLeaseId, $this->playerExpireTime);
        //更新玩家卡牌租借状态（不用长链接通知，前端自己处理）
        Redis('Cards')->setPlayerCardsInfo($playerCardsId, array('lease_state'=>self::LEASE_STATE_ONLINE, 'last_lease_id'=>$newLeaseId), $this->playerExpireTime);
        //挂牌市场截止时间++
        $endTime = $nowTime + $paramData['market_max_seconds'];
        $this->redis->addCardsMarketList($marketType, $marketTypeId, $newLeaseId, $endTime);
        $result = array(
            'exchange'=>$exchangeResult,
            'lease_id'=>$newLeaseId,
        );
        return $result;
    }

    /**
     * 检查卡牌是否可以挂牌租借
     * @param $playerCardsId
     * @return bool
     * @throws Exception
     */
    private function checkPublishCard($playerCardsId, $paramData){
        //卡牌在任意阵容使用中
        $lineupIds = Redis('Lineup')->getPlayerCardsLineupList($this->uid, $playerCardsId);
        if(!empty($lineupIds)) {
            E(Constant_Status::PLAYER_CARD_IS_PLAYING);
        }
        $playerCardsInfo = Redis('Cards')->getPlayerCardsInfo($playerCardsId);
        if(empty($playerCardsInfo) || empty($playerCardsInfo['state']) || empty($playerCardsInfo['card_id'])) {
            E(Constant_Status::PLAYER_CARD_NOT_EXISTS);
        }
        //锁定的卡牌不能转化
        if(!empty($playerCardsInfo['is_lock'])){
            E(Constant_Status::PLAYER_CARD_IS_LOCK);
        }

        if(empty($playerCardsInfo['player_id']) || $playerCardsInfo['player_id'] != $this->uid) {
            E(Constant_Status::PLAYER_CARD_NOT_EXISTS);
        }

        //不满足最低战力
        if(empty($playerCardsInfo['ability']) || empty($paramData['min_ability']) || $playerCardsInfo['ability'] < $paramData['min_ability']){
            E(Constant_Status::PLAYER_CARDS_ABILITY_LIMIT);
        }

        //不满足最低品质
        $staticCard = Static_Data::getCardInfo($playerCardsInfo['card_id']);
        if(empty($staticCard['quality']) || empty($paramData['min_quality']) || $staticCard['quality'] < $paramData['min_quality']){
            E(Constant_Status::PLAYER_CARDS_QUALITY_LIMIT);
        }

        //该卡牌已挂牌 || 已租借
        if(!empty($playerCardsInfo['lease_state']) || !empty($playerCardsInfo['lease_player_id'])){
            E(Constant_Status::PLAYER_CARDS_IS_LEASEING);
        }

        //专精训练中的卡牌不能转化
        $trainEndTime = Redis("CardTrain")->getTrainTimeListById($this->uid, Constant_Param::COMMON_CARD_TYPE, $playerCardsId);
        if(!empty($trainEndTime)){
            E(Constant_Status::CARD_TRAIN_NOT_FINISH);
        }

        $trainPos = Redis("CardTrain")->getTrainPosById($this->uid, Constant_Param::COMMON_CARD_TYPE, $playerCardsId);
        if(!empty($trainPos)){
            E(Constant_Status::CARD_TRAIN_NOT_FINISH);
        }

        //该卡牌已挂牌 || 已租借
        $playerLeaseOutList = $this->redis->getPlayerLeaseOutList($this->uid);
        if(isset($playerLeaseOutList[$playerCardsId])){
            E(Constant_Status::PLAYER_CARDS_IS_LEASEING);
        }
        $playerCardsInfo['quality'] = $staticCard['quality'];
        return $playerCardsInfo;
    }

    /**
     * 交易市场卡牌下架
     * @param $leaseId
     * @param $leaseInfo
     * @param $nowTime
     * @param $paramData
     * @param $msgParamData
     * @param int $remType:  1=玩家主动下架 2=48小时无人出价流拍 3=公会解散后被动下架
     * @return bool
     * @throws Exception
     */
    public function remMarketCard($leaseId, $leaseInfo, $nowTime, $paramData, $msgParamData, $remType = 1){
        //更新租借下架信息
        $updateArr = array(
            'rem_market_time'=>$nowTime,
            'state'=>self::LEASE_STATE_OFFLINE,
        );
        $this->redis->setCardsLeaseInfo($leaseId, $updateArr, self::EXPIRE_SECONDS);
        //卖家租出列表--
        $this->redis->remPlayerLeaseOutList($leaseInfo['player_id'], $leaseInfo['cards_id']);
        //更新玩家卡牌租借状态
        Redis('Cards')->setPlayerCardsInfo($leaseInfo['cards_id'], array('lease_state'=>self::LEASE_STATE_OFFLINE, 'lease_player_id'=>0));
        //挂牌市场--
        $this->redis->remCardsMarketList($leaseInfo['market_type'], $leaseInfo['market_type_id'], $leaseId);

        $leasePlayerInfo = Redis('Player')->getPlayerById($leaseInfo['player_id'], array('server_id', 'player_name'));
        $playerCardsInfo = Redis('Cards')->getPlayerCardsInfo($leaseInfo['cards_id']);
        $staticCard = Static_Data::getCardInfo($playerCardsInfo['card_id']);

        //反还此玩家出价消耗的资源
        $lastUid = $returnPrice = 0;
        if(!empty($leaseInfo['last_offer'])){
            list($lastPlayerId, $lastBidType, $lastBidPrice, $lastBidTime) = explode(":" , $leaseInfo['last_offer']);
            //玩家租进列表--
            $this->redis->remPlayerLeaseInList($lastPlayerId, $leaseInfo['cards_id']);

            //竞拍失败邮件
            $bidFailMessage = Static_Data::getMessageById($msgParamData['bid_fail_message']);
            //占位卖家名称 + 球员名称
            M('User_Message')->setPlayerId($lastPlayerId)->createPlayerMessage($bidFailMessage, array($leasePlayerInfo['player_name'], $staticCard['name']));
            $returnExchange = array();
            tt_reward_to_exchange(array(array($paramData['bid_cost_type'] , 0 , $lastBidPrice)), $returnExchange);
            $returnExchangeResult = M('User_Player')->setPlayerId($lastPlayerId)->exchange($returnExchange, 1);
            $returnPrice = $lastBidPrice;
            $lastUid = $lastPlayerId;
            //竞拍失败，通知上一个出价的玩家
            M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['lease_in_card_list' => [$leaseInfo['cards_id'] => array('lease_state'=>self::LEASE_STATE_OFFLINE)]], [$lastPlayerId]);
        }else {
            //排除玩家主动下架
            if($remType != 1){
                //无人出价，流拍邮件
                $flowMessage = Static_Data::getMessageById($msgParamData['flow_message']);
                //占位：球员名称
                M('User_Message')->setPlayerId($leaseInfo['player_id'])->createPlayerMessage($flowMessage, array($staticCard['name']));
            }
        }
        //通知卖家 卡牌下架
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['update_card_list' => [$leaseInfo['cards_id'] => array('lease_state'=>self::LEASE_STATE_OFFLINE)]], [$leaseInfo['player_id']]);
        //add Trace Log:下架日志
        M('Common_Tracer')->trace(Model_Common_Tracer::LEASE_MARKET_CARD_OFFSHELF , $leaseInfo['player_id'] , $returnPrice , $leaseId, array($leaseInfo['cards_id'], $lastUid, $remType));
        return true;
    }

    /**
     * 取消挂牌/下架
     * @param $leaseId
     * @return array
     * @throws Exception
     */
    public function OffShelf($leaseId){
        //功能开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_CARD_LEASE)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        /** @var Model_Static_Parameter $paramModel */
        $paramModel = M("Static_Parameter");
        $noticeStop = $paramModel->getFrontNoticeStop();
        // 维护中 && 不在白名单内
        if ($noticeStop["state"] == 1) { // 停服状态
            E(Constant_Status::PARAM_ERROR);
        }
        //加锁
        $this->addLock();
        //还没有加入公会
        $societyId = M("User_Society")->getPlayerSocietyId($this->uid);
        if(empty($societyId)){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }
        $leaseInfo = $this->redis->getCardsLeaseInfo($leaseId);
        if(empty($leaseInfo['state']) || $leaseInfo['state'] != self::LEASE_STATE_ONLINE || empty($leaseInfo['player_id']) || $leaseInfo['player_id'] != $this->uid){
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($leaseInfo['cards_id']) || empty($leaseInfo['market_type']) || empty($leaseInfo['market_type_id'])){
            E(Constant_Status::PARAM_ERROR);
        }
        //已下架 || 挂牌已成交
        if(!empty($leaseInfo['rem_market_time']) || !empty($leaseInfo['deal_player_id']) || !empty($leaseInfo['deal_time'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $playerCardsId = $leaseInfo['cards_id'];
        //玩家挂牌列表
        $playerLeaseOutList = $this->redis->getPlayerLeaseOutList($this->uid);
        //交易id必须一致
        if(!isset($playerLeaseOutList[$playerCardsId]) || $playerLeaseOutList[$playerCardsId] != $leaseId ){
            E(Constant_Status::PARAM_ERROR);
        }
        $playerLeaseOutIdList = array();
        foreach ($playerLeaseOutList as $cardsId =>$addLeaseId){
            $playerLeaseOutIdList[$addLeaseId] = $cardsId;
        }
        if(!isset($playerLeaseOutList[$playerCardsId]) || !isset($playerLeaseOutIdList[$leaseId])){
            E(Constant_Status::PARAM_ERROR);
        }
        $playerCardsInfo = Redis('Cards')->getPlayerCardsInfo($playerCardsId);
        if(empty($playerCardsInfo['state']) || empty($playerCardsInfo['card_id'])) {
            E(Constant_Status::PLAYER_CARD_NOT_EXISTS);
        }
        //锁定的卡牌不能转化
        if(!empty($playerCardsInfo['is_lock'])){
            E(Constant_Status::PLAYER_CARD_IS_LOCK);
        }

        if(empty($playerCardsInfo['player_id']) || $playerCardsInfo['player_id'] != $this->uid) {
            E(Constant_Status::PLAYER_CARD_NOT_EXISTS);
        }
        //卡牌不在挂牌中
        if(empty($playerCardsInfo['lease_state']) || $playerCardsInfo['lease_state'] != self::LEASE_STATE_ONLINE){
            E(Constant_Status::PLAYER_CARD_IS_LOCK);
        }
        $nowTime = tt_time();
        //下架
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_LEASE, true);
        $msgParamData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_LEASE_MESSAGE, true);
        $this->remMarketCard($leaseId, $leaseInfo, $nowTime, $paramData, $msgParamData, 1);

        //不退还上架时消耗的资源
        $result = array(
            'lease_id'=>$leaseId,
        );
        return $result;
    }

    /**
     * 租借竞价
     * @param $leaseId
     * @param int $bidType:0=普通竞价 1=一口价
     * @return array
     * @throws Exception
     */
    public function bid($leaseId, $bidType = 0){
        //功能开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_CARD_LEASE)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        /** @var Model_Static_Parameter $paramModel */
        $paramModel = M("Static_Parameter");
        $noticeStop = $paramModel->getFrontNoticeStop();
        // 维护中 && 不在白名单内
        if ($noticeStop["state"] == 1) { // 停服状态
            E(Constant_Status::PARAM_ERROR);
        }
        //加锁
        $this->addLock();
        //还没有加入公会
        $societyId = M("User_Society")->getPlayerSocietyId($this->uid);
        if(empty($societyId)){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }
        $leaseInfo = $this->redis->getCardsLeaseInfo($leaseId);
        //不能自己出价
        if(empty($leaseInfo['state']) || $leaseInfo['state'] != self::LEASE_STATE_ONLINE || empty($leaseInfo['player_id']) || $leaseInfo['player_id'] == $this->uid){
            E(Constant_Status::PARAM_ERROR);
        }

        if(empty($leaseInfo['cards_id']) || empty($leaseInfo['bid_onekey_cost']) || empty($leaseInfo['market_type']) || empty($leaseInfo['market_type_id'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $leasePlayerInfo = Redis('Player')->getPlayerById($leaseInfo['player_id'], array('server_id', 'player_name'));
        $myPlayerInfo = Redis('Player')->getPlayerById($this->uid, array('vip'));

        //必须同一个服
        if(empty($leasePlayerInfo['server_id']) || empty($this->serverId) || $leasePlayerInfo['server_id'] != $this->serverId){
            E(Constant_Status::PARAM_ERROR);
        }

        //挂牌已成交 || 已取消
        if(!empty($leaseInfo['rem_market_time']) || !empty($leaseInfo['deal_player_id']) || !empty($leaseInfo['deal_time'])){
            E(Constant_Status::PARAM_ERROR);
        }

        if(empty($leaseInfo['add_market_time']) ){
            E(Constant_Status::PARAM_ERROR);
        }

        //公会联盟市场(联盟不一致 无法交易)
        //TODO::玩家退出公会 公会挂牌咋办
        //TODO::公会解散 所有挂牌下架，反还最后出价玩家竞价资源，发送邮件
        if($leaseInfo['market_type'] == self::MARKET_TYPE_SOCIETY){
            //竞价的买家必须是这个公会的， 卖家可能已经不在此公会了
            if($leaseInfo['market_type_id'] != $societyId ){
                E(Constant_Status::PLAYER_CARDS_LEASE_DIFF_SOCIETY);
            }
        }
        $playerCardsId = $leaseInfo['cards_id'];
        $playerLeaseOutList = $this->redis->getPlayerLeaseOutList($leaseInfo['player_id']);
        //交易id必须一致
        if(!isset($playerLeaseOutList[$playerCardsId]) || $playerLeaseOutList[$playerCardsId] != $leaseId){
            E(Constant_Status::PARAM_ERROR);
        }
        $playerLeaseOutIdList = array();
        foreach ($playerLeaseOutList as $cardsId =>$addLeaseId){
            $playerLeaseOutIdList[$addLeaseId] = $cardsId;
        }
        if(!isset($playerLeaseOutIdList[$leaseId])){
            E(Constant_Status::PARAM_ERROR);
        }

        $playerCardsInfo = Redis('Cards')->getPlayerCardsInfo($playerCardsId);
        if(empty($playerCardsInfo['state']) || empty($playerCardsInfo['card_id']) || empty($playerCardsInfo['player_id'])) {
            E(Constant_Status::PLAYER_CARD_NOT_EXISTS);
        }
        //锁定的卡牌不能转化
        if(!empty($playerCardsInfo['is_lock'])){
            E(Constant_Status::PLAYER_CARD_IS_LOCK);
        }
        if($playerCardsInfo['player_id'] != $leaseInfo['player_id']){
            E(Constant_Status::PLAYER_CARD_NOT_EXISTS);
        }
        //卡牌不在挂牌中
        if(empty($playerCardsInfo['lease_state']) || $playerCardsInfo['lease_state'] != self::LEASE_STATE_ONLINE){
            E(Constant_Status::PLAYER_CARD_IS_LOCK);
        }
        $staticCard = Static_Data::getCardInfo($playerCardsInfo['card_id']);
        //竞价历史
        $lastUid = $lastPrice = 0;
        if(!empty($leaseInfo['last_offer'])){
            list($lastPlayerId, $lastBidType, $lastBidPrice, $lastBidTime) = explode(":" , $leaseInfo['last_offer']);
            $lastPrice = $lastBidPrice;
            $lastUid = $lastPlayerId;
            //当前已经是最高价
            if($lastPrice >= $leaseInfo['bid_onekey_cost']){
                E(Constant_Status::PLAYER_CARDS_LEASE_MAX_PRICE);
            }
        }


        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_LEASE, true);
        $msgParamData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_LEASE_MESSAGE, true);
        if(!isset($paramData['bid_cost_type']) || !isset($paramData['bid_add_cost']) || !isset($paramData['min_quality']) || !isset($paramData['buy_min_vip'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        //vip等级不足，无法竞价
        if($myPlayerInfo['vip'] < $paramData['buy_min_vip']){
            E(Constant_Status::PLAYER_CARDS_VIP_LIMIT);
        }

        if(!isset($msgParamData['bid_fail_message']) || !isset($paramData['market_max_seconds'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $nowTime = tt_time();
        //竞价已结束
        $endBidTime = $leaseInfo['add_market_time'] + $paramData['market_max_seconds'];
        if($nowTime > $endBidTime){
            E(Constant_Status::PLAYER_CARDS_LEASEING_END);
        }

        //租借卡牌数量达上限(排除当前卡牌已出价，自己竞价自己)
        $leaseInList = $this->redis->getPlayerLeaseInList($this->uid);
        if(count($leaseInList) >= $paramData['lease_max_num']){
            if(!isset($leaseInList[$playerCardsId])){
                E(Constant_Status::PLAYER_CARDS_LEASE_MAX_NUM);
            }
        }
        //单个 leaseId 竞价加锁
        $lockKey = tt_create_rkey(array('card_lease_bid_lock', $leaseId));
        $lockRes = $this->addLock($lockKey);
        if(!$lockRes){
            E(Constant_Status::PLAYER_LOCKED);
        }
        if(!$bidType){
            $newPrice = $lastPrice?$lastPrice + $paramData['bid_add_cost']:$leaseInfo['bid_init_cost'];
        }else{
            //一口价
            $newPrice = $leaseInfo['bid_onekey_cost'];
        }
        //超过一口价，按一口价计算
        if($newPrice >= $leaseInfo['bid_onekey_cost']){
          //  Yaf_Dispatcher::getInstance()->getRequest()->setActionName("finalLeaseBid");
            if(!$bidType){
                $bidType = 1;
                if($newPrice > $leaseInfo['bid_onekey_cost']){
                    $newPrice = $leaseInfo['bid_onekey_cost'];
                }
            }
        }
        if($newPrice <= 0){
            E(Constant_Status::PARAM_ERROR);
        }
        //扣资源
        $exchange = array();
        tt_cost_to_exchange(array(array($paramData['bid_cost_type'] , 0 , $newPrice)), $exchange);
        //自己竞价自己
        if(!empty($leaseInfo['last_offer']) && !empty($lastUid) && $lastUid == $this->uid && !empty($lastPrice)){
            tt_reward_to_exchange(array(array($paramData['bid_cost_type'] , 0 , $lastPrice)), $exchange);
        }
        $exchangeResult = M('User_Player')->exchange($exchange);

        //竞价历史++
        $logType = 1;
        $this->redis->addLeaseBidHistory($leaseId, $logType, $this->uid, $bidType, $newPrice, $nowTime, self::EXPIRE_SECONDS);
        //更新最近出价信息
        $lastestOffer = tt_create_rkey(array($this->uid, $bidType, $newPrice, $nowTime));
        $this->redis->setCardsLeaseInfo($leaseId, array('last_offer'=>$lastestOffer, 'last_offer_player_id'=> $this->uid), self::EXPIRE_SECONDS);

        //卖家租进列表++
        $this->redis->addPlayerLeaseInList($this->uid, $leaseInfo['cards_id'], $leaseId, $this->playerExpireTime);

        //达到最高价，完成本次交易
        if($newPrice >= $leaseInfo['bid_onekey_cost']){
            $this->redis->triggerFinishCardLeaseBid($leaseId);
        }
        //退钱给 上一个出价的玩家
        $returnExchangeResult = array();
        if(!empty($leaseInfo['last_offer']) && !empty($lastUid)){
            //玩家租进列表--
            if($lastUid != $this->uid){
                $this->redis->remPlayerLeaseInList($lastUid, $leaseInfo['cards_id']);
                //竞拍失败邮件
                $bidFailMessage = Static_Data::getMessageById($msgParamData['bid_fail_message']);
                //占位卖家名称 + 球员名称
                M('User_Message')->setPlayerId($lastUid)->createPlayerMessage($bidFailMessage, array($leasePlayerInfo['player_name'], $staticCard['name']));
                $returnExchange = array();
                tt_reward_to_exchange(array(array($paramData['bid_cost_type'] , 0 , $lastPrice)), $returnExchange);
                $returnExchangeResult = M('User_Player')->setPlayerId($lastUid)->exchange($returnExchange, 1);
                //竞拍失败，通知上一个出价的玩家
                M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['lease_in_card_list' => [$leaseInfo['cards_id'] => array('lease_state'=>self::LEASE_STATE_OFFLINE)]], [$lastUid]);
            }
        }
        $result = array(
            'exchange'=>$exchangeResult,
            'return_exchange'=>$returnExchangeResult,
            'lease_id'=>$leaseId,
        );
        return $result;
    }

    /**
     * 卖家视角
     * 我的发布。我挂牌的球员（挂牌中+租借中）
     * 排序
     * 1. 交易中的置顶，完成交易的置底
     * 2. 相同状态下，根据剩余时间倒序，少的靠前（包括挂牌剩余时间、租借剩余时间）
     */
    public function myPublishList(){
        //功能开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_CARD_LEASE)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $list = array();
        $nowTime = tt_time();
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_LEASE, true);
        if(!isset($paramData['market_max_seconds'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $playerLeaseOutList = $this->redis->getPlayerLeaseOutList($this->uid);
        if(!empty($playerLeaseOutList)){
            foreach ($playerLeaseOutList as $playerCardsId=>$leaseId){
                $leaseInfo = $this->redis->getCardsLeaseInfo($leaseId);
                if(empty($leaseInfo['state']) || !empty($leaseInfo['rem_market_time']) || $leaseInfo['player_id'] != $this->uid){
                    continue;
                }
                //交易已完成
                if(!empty($leaseInfo['finish_time'])){
                    continue;
                }
                //挂牌市场结束时间
                $leaseInfo['market_end_time'] = $leaseInfo['add_market_time'] + $paramData['market_max_seconds'];
                //还未成交
                if(empty($leaseInfo['deal_time'])){
                    //最后出价玩家
                    $leaseInfo['last_bid_price'] = 0;
                    $leaseInfo['last_bid_time'] = 0;
                    $leaseInfo['last_bid_player'] = array();
                    if(!empty($leaseInfo['last_offer'])){
                        list($lastPlayerId, $lastBidType, $lastBidPrice, $lastBidTime) = explode(":" , $leaseInfo['last_offer']);
                        $leaseInfo['last_bid_price'] = $lastBidPrice;
                        $leaseInfo['last_bid_time'] = $lastBidTime;
                        $leaseInfo['last_bid_player'] = M('User_Fight')->showPlayerInfo($lastPlayerId, Model_User_Lineup::LINEUP_TYPE_SEASON);
                    }
                    //挂牌剩余时间
                    $leftSeconds = $leaseInfo['market_end_time'] - $nowTime;
                }else{
                    //已成交
                    //成交玩家
                    $leaseInfo['deal_player'] = M('User_Fight')->showPlayerInfo($leaseInfo['deal_player_id'], Model_User_Lineup::LINEUP_TYPE_SEASON);
                    $leaveZeroTime = strtotime(date("Ymd", $leaseInfo['deal_time']));
                    $cardReturnTime = $leaveZeroTime + $paramData['transfer_days'] * 86400  -1;
                    $realReturnTime = $this->redis->getCardsLeaseReturnTime($leaseInfo['market_type'], $leaseInfo['market_type_id'],  $leaseId);
                    if($realReturnTime && $cardReturnTime != $realReturnTime){
                        $cardReturnTime = $realReturnTime;
                    }
                    $leaseInfo['card_return_time'] = $cardReturnTime;
                    //归队剩余时间
                    $leftSeconds = $cardReturnTime - $nowTime;
                    $leaseInfo['return_reward'] = $this->getCardReturnReward($leaseInfo['bid_deal_cost']);
                }
                $isDealDone = !empty($leaseInfo['deal_time'])?1:0;
                if($leftSeconds < 0){
                    $leftSeconds = 0;
                }
                //正序
                //1. 交易中的置顶，完成交易的置底
                //2. 相同状态下，根据剩余时间倒序，少的靠前（包括挂牌剩余时间、租借剩余时间）
                $leaseInfo['sort'] = (int)(sprintf("%01d", $isDealDone).sprintf("%06d", $leftSeconds));
                unset($leaseInfo['last_offer'], $leaseInfo['deal_player_id']);
                $list[] = $leaseInfo;
            }
        }
        //正序
        if(!empty($list)){
            $list = tt_array_sort($list, "sort", 'SORT_ASC');
        }
        $list = array(
            'list'=>$list,
        );
        return $list;
    }

    //获取卡牌归队奖励
    public function getCardReturnReward($dealCost){
        $msgParamData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_LEASE_MESSAGE, true);
        if(empty($msgParamData['card_return_seller_message']) || empty($msgParamData['return_reward_rate']) || empty($msgParamData['return_reward_max'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        //卡牌归队 给卖家邮件(带奖励)，按成交价格倍率发奖
        $returnSellerMessage = Static_Data::getMessageById($msgParamData['card_return_seller_message']);
        //向下取整，不能超过上限数量
        $multiple = intval($msgParamData['return_reward_rate'] * $dealCost);
        if($multiple > $msgParamData['return_reward_max']){
            $multiple = $msgParamData['return_reward_max'];
        }
        $returnReward = Static_Data::getRewardDetailInfo($returnSellerMessage['reward_detail_id']);
        $rewardList =  tt_get_view_rewards($returnReward['awards'], $multiple);
        return $rewardList;
    }

    /**
     * 买家视角
     * 我的交易，我拍到的球员（竞拍中+租借中）
     * 排序
     * 1. 交易中的置顶，完成交易的置底
     * 2. 相同状态下，根据剩余时间倒序，少的靠前（包括挂牌剩余时间、租借剩余时间）
     */
    public function myOrderList(){
        //功能开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_CARD_LEASE)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $list = array();
        $nowTime = tt_time();
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_LEASE, true);
        if(!isset($paramData['market_max_seconds'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $playerLeaseOutList = $this->redis->getPlayerLeaseInList($this->uid);
        if(!empty($playerLeaseOutList)){
            foreach ($playerLeaseOutList as $playerCardsId=>$leaseId){
                $leaseInfo = $this->redis->getCardsLeaseInfo($leaseId);
                if(empty($leaseInfo['state']) || !empty($leaseInfo['rem_market_time'])){
                    continue;
                }
                //已完成归队，过滤
                if(!empty($leaseInfo['finish_time'])){
                    continue;
                }

                if(empty($leaseInfo['last_offer'])){
                    continue;
                }
                //最后出价玩家(应该是我)
                list($lastPlayerId, $lastBidType, $lastBidPrice, $lastBidTime) = explode(":" , $leaseInfo['last_offer']);
                if($lastPlayerId != $this->uid){
                    continue;
                }
                //挂牌市场结束时间
                $leaseInfo['market_end_time'] = $leaseInfo['add_market_time'] + $paramData['market_max_seconds'];
                //发布玩家信息
                $leaseInfo['publish_player'] = M('User_Fight')->showPlayerInfo($leaseInfo['player_id'], Model_User_Lineup::LINEUP_TYPE_SEASON);
                //发布卡牌信息
                $publicCard =  Redis('Cards')->getPlayerCardsInfo($leaseInfo['cards_id']);
                $leaseInfo['publish_card_info'] = $publicCard;
                $leaseInfo['last_bid_price'] = $lastBidPrice;
                $leaseInfo['last_bid_time'] = $lastBidTime;
                //还未成交
                if(empty($leaseInfo['deal_time'])){
                    //挂牌剩余时间
                    $leftSeconds = $leaseInfo['market_end_time'] - $nowTime ;

                    //预计到队时间，离队时间
                    $leaveZeroTime = strtotime(date("Ymd", $leaseInfo['market_end_time']));
                    $cardReturnTime = $leaveZeroTime + $paramData['transfer_days'] * 86400  -1;
                    $leaseInfo['card_join_time'] = $leaseInfo['market_end_time'];
                    $leaseInfo['card_return_time'] = $cardReturnTime;
                }else{
                    //已成交
                    //只能是我
                    if(empty($leaseInfo['deal_player_id']) || $leaseInfo['deal_player_id'] != $this->uid){
                        continue;
                    }
                    $leaveZeroTime = strtotime(date("Ymd", $leaseInfo['deal_time']));
                    $cardReturnTime = $leaveZeroTime + $paramData['transfer_days'] * 86400  -1;
                    $realReturnTime = $this->redis->getCardsLeaseReturnTime($leaseInfo['market_type'], $leaseInfo['market_type_id'],  $leaseId);
                    if($realReturnTime && $cardReturnTime != $realReturnTime){
                        $cardReturnTime = $realReturnTime;
                    }
                    $leaseInfo['card_join_time'] = $leaseInfo['deal_time'];
                    $leaseInfo['card_return_time'] = $cardReturnTime;
                    //归队剩余时间
                    $leftSeconds = $cardReturnTime - $nowTime;
                    $leaseInfo['return_reward'] = $this->getCardReturnReward($leaseInfo['bid_deal_cost']);
                }
                $isDealDone = !empty($leaseInfo['deal_time'])?1:0;
                if($leftSeconds < 0){
                    $leftSeconds = 0;
                }
                //正序
                //1. 交易中的置顶，完成交易的置底
                //2. 相同状态下，根据剩余时间倒序，少的靠前（包括挂牌剩余时间、租借剩余时间）
                $leaseInfo['sort'] = (int)(sprintf("%01d", $isDealDone).sprintf("%06d", $leftSeconds));
                unset($leaseInfo['last_offer'], $leaseInfo['deal_player_id']);
                $list[] = $leaseInfo;
            }
        }
        //正序
        if(!empty($list)){
            $list = tt_array_sort($list, "sort", 'SORT_ASC');
        }
        $list = array(
            'list'=>$list,
        );
        Redis("Player")->setPlayerCheckTime($this->uid, 'card_lease_deal', tt_time(), $this->playerExpireTime);
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'society');
        return $list;
    }

    /**
     *  卡牌租借市场列表
     * 分页
     * @param $marketType
     * @param $selectState:状态筛选：1=竞价中 2=交易中
     * @param $selectPos:位置筛选
     * @param $selectQuality：品质筛选
     * @param $selectTeamId：球队筛选
     * @param $pageCount
     * @param int $lastIndexId
     * $sortType =0按倒计时正序 1=按战力倒序
     * @return array|mixed
     * @throws Exception
     */
    public function marketList($marketType, $selectState, $selectPos, $selectQuality, $selectTeamId , $pageCount, $lastIndexId = 0, $sortType = 0){
        //功能开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_CARD_LEASE)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        if(!tt_is_int($marketType)){
            E(Constant_Status::PARAM_ERROR);
        }
        if(!in_array($marketType, array(self::MARKET_TYPE_SOCIETY, self::MARKET_TYPE_SERVER))){
            E(Constant_Status::PARAM_ERROR);
        }
        //还没有加入公会
        $societyId = M("User_Society")->getPlayerSocietyId($this->uid);
        if(empty($societyId)){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }
        if($marketType == self::MARKET_TYPE_SOCIETY){
            $marketTypeId = $societyId;
        }else if($marketType == self::MARKET_TYPE_SERVER){
            $marketTypeId = $this->serverId;
        }else{
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_LEASE, true);

        if($selectState == self::LEASE_STATE_ONLINE){
            $key = tt_create_rkey(array(Model_Redis_Lease::CARDS_LEASE_MARKEY_LIST, $marketType, $marketTypeId));
        }else if($selectState == self::LEASE_STATE_TRANSFER){
            $key = tt_create_rkey(array(Model_Redis_Lease::CARDS_LEASE_TRANSFER_LIST, $marketType, $marketTypeId));
        }else{
            E(Constant_Status::PARAM_ERROR);
        }
        $lastId = 0;
        $isLastPage = 1;
        $list = array();
        //按结束时间倒序（新加入该列表的时间 正序）
        $leaseList = $this->redis->getLeaseSortLlistByRank($key, 0);
        if(!empty($leaseList)){
            foreach ($leaseList as $leaseId){
                $leaseInfo = $this->redis->getCardsLeaseInfo($leaseId);
                if(empty($leaseInfo['state']) || $leaseInfo['state'] != $selectState || !empty($leaseInfo['rem_market_time'])){
                    continue;
                }
                //交易已完成
                if(!empty($leaseInfo['finish_time'])){
                    continue;
                }
                //挂牌市场结束时间
                $leaseInfo['market_end_time'] = $leaseInfo['add_market_time'] + $paramData['market_max_seconds'];
                //发布玩家信息
                $leaseInfo['publish_player'] = M('User_Fight')->showPlayerInfo($leaseInfo['player_id'], Model_User_Lineup::LINEUP_TYPE_SEASON);
                //发布卡牌信息
                $publicCard =  Redis('Cards')->getPlayerCardsInfo($leaseInfo['cards_id']);
                $staticCard = Static_Data::getCardInfo($publicCard['card_id']);
                //按位置筛选
                if($selectPos){
                    if($staticCard['position'] != $selectPos && $staticCard['pos_options'] != $selectPos){
                        continue;
                    }
                }
                //按品质筛选
                if($selectQuality){
                    if($staticCard['quality'] != $selectQuality){
                        continue;
                    }
                }
                //按球队筛选
                if($selectTeamId){
                    if($staticCard['team_id'] != $selectTeamId ){
                        continue;
                    }
                }
                $leaseInfo['publish_card_info'] = $publicCard;
                //最后出价玩家
                $leaseInfo['last_bid_price'] = 0;
                $leaseInfo['last_bid_time'] = 0;
                $leaseInfo['last_bid_player'] = array();
                if(!empty($leaseInfo['last_offer'])){
                    list($lastPlayerId, $lastBidType, $lastBidPrice, $lastBidTime) = explode(":" , $leaseInfo['last_offer']);
                    $leaseInfo['last_bid_price'] = $lastBidPrice;
                    $leaseInfo['last_bid_time'] = $lastBidTime;
                    $leaseInfo['last_bid_player'] = M('User_Fight')->showPlayerInfo($lastPlayerId, Model_User_Lineup::LINEUP_TYPE_SEASON);
                }
                if(!empty($leaseInfo['bid_deal_cost'])){
                    $leaseInfo['return_reward'] = $this->getCardReturnReward($leaseInfo['bid_deal_cost']);
                }

                //挂牌剩余时间
                if($selectState == self::LEASE_STATE_ONLINE){
                    $leftSeconds = $leaseInfo['market_end_time'] - $nowTime;
                }else{
                    $leaveZeroTime = strtotime(date("Ymd", $leaseInfo['deal_time']));
                    $cardReturnTime = $leaveZeroTime + $paramData['transfer_days'] * 86400  -1;
                    $realReturnTime = $this->redis->getCardsLeaseReturnTime($leaseInfo['market_type'], $leaseInfo['market_type_id'],  $leaseId);
                    if($realReturnTime && $cardReturnTime != $realReturnTime){
                        $cardReturnTime = $realReturnTime;
                    }
                    $leaseInfo['card_return_time'] = $cardReturnTime;
                    $leftSeconds = $leaseInfo['card_return_time'] - $nowTime;
                }

                if($leftSeconds < 0){
                    $leftSeconds = 0;
                }
                //按剩余时间倒序
                if(!$sortType){
                    $leaseInfo['sort'] = (int)(sprintf("%06d", $leftSeconds));
                }else{
                    //按战力倒序
                    $leaseInfo['sort'] = (int)(sprintf("%04d", $publicCard['ability']));
                }
                unset($leaseInfo['last_offer'], $leaseInfo['deal_player_id']);
                $list[] = $leaseInfo;
            }
        }
        //正序
        if(!empty($list)){
            if(!$sortType){
                $list = tt_array_sort($list, "sort", 'SORT_ASC');
            }else{
                //战力倒序
                $list = tt_array_sort($list, "sort", 'SORT_DESC');
            }
            //总数
            $allCount = count($list);
            $start = $lastIndexId ?$lastIndexId:0;
            $list = array_slice($list, $start, $pageCount);

            $lastId = $lastIndexId + count($list);
            if($allCount > $lastId){
                $isLastPage = 0;
            }
        }
        //新上架
        if($selectState == self::LEASE_STATE_ONLINE){
            //更新红点
            Redis("Player")->setPlayerCheckTime($this->uid, 'card_lease_market_'.$marketType, tt_time(), $this->playerExpireTime);
            M('User_Flag')->triggerFlag($this->uid, 'society');
        }
        $result = array(
            'list'=>$list,
            'last_index_id'=>$lastId,
            'is_last_page'=>$isLastPage,
            'select_state'=>$selectState,
        );
        return $result;
    }

    /**
     * 竞价历史
     * @param $leaseId
     * @return array
     * @throws Exception
     */
    public function bidHistory($leaseId){
        //功能开关
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_CARD_LEASE)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        //还没有加入公会
        $societyId = M("User_Society")->getPlayerSocietyId($this->uid);
        if(empty($societyId)){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }
        $leaseInfo = $this->redis->getCardsLeaseInfo($leaseId);
        if(empty($leaseInfo['state']) || !empty($leaseInfo['rem_market_time']) || !empty($leaseInfo['finish_time'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $list = array();
        $hisList = $this->redis->getLeaseBidHistory($leaseId);
        if($hisList){
            foreach ($hisList as $bisStr =>$bidTime){
                list($bidPlayerId, $bidType, $price, $logType) = explode(":", $bisStr);
                $player = Redis("Player")->getPlayerById($bidPlayerId, array('player_name'));
                $list[] = array(
                    'log_type'=>$logType,
                    'bid_type'=>$bidType,
                    'price'=>$price,
                    'player_name'=>$player['player_name'],
                    'is_my'=>$bidPlayerId == $this->uid?1:0,
                    'bid_time'=>$bidTime,
                );
            }
        }
        $result = array(
            'list'=>$list,
        );
        return $result;
    }

    /**
     * 完成卡牌租借竞价 &&卡牌离队
     * @param $leaseId
     * @return bool
     * @throws Exception
     */
    public function queueFinishCardLeaseBid($leaseId){
        $nowTime = tt_time();
        $todayTime = strtotime(date("Ymd"));
        $leaseInfo = $this->redis->getCardsLeaseInfo($leaseId);
        if(empty($leaseInfo['state'])  ||  $leaseInfo['state'] != self::LEASE_STATE_ONLINE || empty($leaseInfo['player_id']) || !empty($leaseInfo['rem_market_time'])){
            return false;
        }
        if(!empty($leaseInfo['finish_time']) || empty($leaseInfo['market_type']) || empty($leaseInfo['market_type_id']) ){
            return false;
        }
        if(!empty($leaseInfo['deal_player_id']) || !empty($leaseInfo['deal_time'])  || empty($leaseInfo['bid_onekey_cost'])){
            return false;
        }

        $playerCardsInfo = Redis('Cards')->getPlayerCardsInfo($leaseInfo['cards_id']);
        if(empty($playerCardsInfo['state']) || empty($playerCardsInfo['card_id']) || !empty($playerCardsInfo['is_lock'])) {
            return false;
        }

        if(empty($playerCardsInfo['player_id']) || $playerCardsInfo['player_id'] != $leaseInfo['player_id']) {
            return false;
        }
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_LEASE, true);
        //不满足最低战力
        if(empty($paramData['min_ability']) || empty($playerCardsInfo['ability']) || $playerCardsInfo['ability'] < $paramData['min_ability']){
            return false;
        }
        $msgParamData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_LEASE_MESSAGE, true);
        if(empty($msgParamData['bid_success_message']) || empty($msgParamData['flow_message']) || empty($msgParamData['card_left_seller_message'])){
            return false;
        }

        $leasePlayerInfo = Redis('Player')->getPlayerById($leaseInfo['player_id'], array('server_id', 'player_name'));

        //不满足最低品质
        $staticCard = Static_Data::getCardInfo($playerCardsInfo['card_id']);
        if(empty($paramData['min_quality']) ||  empty($staticCard['quality']) || $staticCard['quality'] < $paramData['min_quality']){
            return false;
        }
        if($playerCardsInfo['lease_state'] != self::LEASE_STATE_ONLINE){
            return false;
        }

        $dalPlayerId = $dealBidPrice = 0;
        if(!empty($leaseInfo['last_offer'])){
            list($dalPlayerId, $lastBidType, $dealBidPrice, $lastBidTime) = explode(":" , $leaseInfo['last_offer']);
        }
        //没有达到最高价，判断竞价时间是否到期
        if($dealBidPrice < $leaseInfo['bid_onekey_cost']){
            $bidEndTime = $leaseInfo['add_market_time'] + $paramData['market_max_seconds'];
            if($nowTime < $bidEndTime){
                return false;
            }
        }
        //加锁
        $lockKey = tt_create_rkey(array('QUEUE_FINISH_CARD_LEASE_TRANSFER_LOCK', $leaseId));
        $lockRes = $this->addLock($lockKey,  3600, false);
        if(!$lockRes){
            return false;
        }

        //没有人出价。流拍下架
        if(empty($dalPlayerId) || empty($dealBidPrice) || $dealBidPrice <= 0){
            $this->remMarketCard($leaseId, $leaseInfo, $nowTime, $paramData, $msgParamData, 2);
            Redis()->commitMulti();
            return true;
        }

        //TODO::公会联盟市场：检查公会一致
//        if($leaseInfo['market_type'] == self::MARKET_TYPE_SOCIETY){
//            $sellSocietyId = M("User_Society")->getPlayerSocietyId($leaseInfo['player_id']);
//            $buyerSocietyId = M("User_Society")->getPlayerSocietyId($lastPlayerId);
//            if(empty($sellSocietyId) || empty($buyerSocietyId) || $sellSocietyId != $buyerSocietyId){
//                //下架
//                $this->remMarketCard($leaseId, $leaseInfo, $nowTime);
//                Redis()->commitMulti();
//                return true;
//            }
//        }


        $updateArr = array(
            'deal_player_id'=>$dalPlayerId,
            'bid_deal_cost'=>$dealBidPrice,
            'state'=>self::LEASE_STATE_TRANSFER,
            //成交时间 && 卡牌离队时间
            'deal_time'=>$nowTime,
        );
        //成交后消耗的钻石 计入资源消耗活动
        if($paramData['bid_cost_type'] && $paramData['bid_cost_type'] != Constant_Param::AWARD_TYPE_ITEM && $dealBidPrice){
            M('Common_Tracer')->resourceActivity(1, $paramData['bid_cost_type'], $dalPlayerId, $dealBidPrice, $nowTime);
        }

        //保存租借信息
        $this->redis->setCardsLeaseInfo($leaseId, $updateArr, self::EXPIRE_SECONDS);
        //更新玩家卡牌租借状态:离队中
        Redis('Cards')->setPlayerCardsInfo($leaseInfo['cards_id'], array('lease_state'=>self::LEASE_STATE_TRANSFER, 'lease_player_id'=>$dalPlayerId));
        //买家租进列表++
        $this->redis->addPlayerLeaseInList($dalPlayerId, $leaseInfo['cards_id'], $leaseId);
        //挂牌市场--
        $this->redis->remCardsMarketList($leaseInfo['market_type'], $leaseInfo['market_type_id'], $leaseId);
        //待归队卡牌列表++
        $returnTime = $todayTime + $paramData['transfer_days'] * 86400  -1;
        $this->redis->addCardsLeaseTransferList($leaseInfo['market_type'], $leaseInfo['market_type_id'], $leaseId, $returnTime);
        //竞价历史++
        $logType = 2;
        $this->redis->addLeaseBidHistory($leaseId, $logType, $dalPlayerId, 1, $dealBidPrice, $nowTime, self::EXPIRE_SECONDS);
        //成交给买家邮件
        //占位：卖家名称 + 球员名称
        $bidSuccessMessage = Static_Data::getMessageById($msgParamData['bid_success_message']);
        M('User_Message')->setPlayerId($dalPlayerId)->createPlayerMessage($bidSuccessMessage, array($leasePlayerInfo['player_name'], $staticCard['name']));

        //成交卡牌离队 给卖家邮件
        $leftSellerMessage = Static_Data::getMessageById($msgParamData['card_left_seller_message']);
        //占位：球员名称
        M('User_Message')->setPlayerId($leaseInfo['player_id'])->createPlayerMessage($leftSellerMessage, array($staticCard['name']));

        //长链接通知买卖双方玩家:更新交易成功的卡牌信息
        $playerCardsInfo['lease_state'] = self::LEASE_STATE_TRANSFER;
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['update_card_list' => [$leaseInfo['cards_id'] => array('lease_state'=>self::LEASE_STATE_TRANSFER)]], [$leaseInfo['player_id']]);
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['lease_in_card_list' => [$leaseInfo['cards_id'] => $playerCardsInfo]], [$dalPlayerId]);
        //add Trace Log:成交日志
        M('Common_Tracer')->trace(Model_Common_Tracer::LEASE_MARKET_CARD_TRANSFER , $leaseInfo['player_id'] , $dealBidPrice , $dalPlayerId, array($leaseId, $leaseInfo['cards_id'], $playerCardsInfo['card_id'], $playerCardsInfo['ability'], $staticCard['quality']));
        //成交市场日志++
        M('Common_Tracer')->trace(Model_Common_Tracer::LEASE_MARKET_CARD_MARKET , $leaseInfo['player_id'] , $dealBidPrice , $dalPlayerId, array($leaseId, $leaseInfo['market_type'], $leaseInfo['market_type_id']));

        Redis()->commitMulti();
        return true;
    }

    /**
     * 系统检查卡牌租借成交 ，联盟市场超24小时没有人出价 转至本服市场
     * 48小时后 自动完成交易 || 无人出价流拍
     */
    public function cronFinishLeaseCardBid(){
        $staticServerList = Static_Data::getOpenServerList();
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_LEASE, true);
        if (!empty($staticServerList)) {
            foreach ($staticServerList as $staticServerRow) {
                $serverId = $staticServerRow['id'];
                foreach (array(self::MARKET_TYPE_SOCIETY, self::MARKET_TYPE_SERVER) as $marketType){
                    if($marketType == self::MARKET_TYPE_SOCIETY){
                        $societyList = Redis('Society')->getSocietyLevelList($serverId);
                        if($societyList){
                            foreach ($societyList as $societyId){
                                $this->queueCheckLeaseTransfer($serverId, $marketType, $societyId, $paramData);
                            }
                        }
                    }else{
                        $this->queueCheckLeaseTransfer($serverId, $marketType, $serverId, $paramData);
                    }
                }
            }
        }
        return true;
    }

    //检查市场上架卡牌
    private function queueCheckLeaseTransfer($serverId, $marketType, $marketTypeId, $paramData){
        $nowTime = tt_time();
        //公会市场挂牌24小时就需要检查是否有人出价
        $societyMarketEndTime = $nowTime + ($paramData['market_max_seconds'] / 2);
        $leaseList = $this->redis->getCardsMarketListByScore($marketType, $marketTypeId, 0, $societyMarketEndTime);
        if(empty($leaseList)){
            return false;
        }
        foreach ($leaseList as $leaseId){
            Redis()->clear();
            $leaseInfo = $this->redis->getCardsLeaseInfo($leaseId);
            if(empty($leaseInfo) || $leaseInfo['state'] != self::LEASE_STATE_ONLINE || !empty($leaseInfo['deal_time'])){
                continue;
            }
            $endTime = $leaseInfo['add_market_time'] + $paramData['market_max_seconds'];
            $societyEndTime = $leaseInfo['add_market_time'] + ($paramData['market_max_seconds'] / 2);

            //公会市场，24小时无人出价，自动转入本服市场
            if($marketType == self::MARKET_TYPE_SOCIETY && empty($leaseInfo['last_offer']) && !empty($leaseInfo['auto_server']) && $nowTime >= $societyEndTime){
                $this->redis->setCardsLeaseInfo($leaseId, array('market_type'=>self::MARKET_TYPE_SERVER, 'market_type_id'=>$serverId), self::EXPIRE_SECONDS);
                //公会市场下架
                $this->redis->remCardsMarketList($marketType, $marketTypeId, $leaseId);
                //本服市场上架
                $this->redis->addCardsMarketList(self::MARKET_TYPE_SERVER, $serverId, $leaseId, $endTime);
                Redis()->commitMulti();
                continue;
            }

            //截止时间，完成交易
            if($nowTime >= $endTime){
                $this->redis->triggerFinishCardLeaseBid($leaseId);
                Redis()->commitMulti();
            }
        }
        return true;
    }

    /**
     * 系统检查租借卡牌归队
     */
    public function cronReturnLeaseCards(){
        $nowTime = tt_time();
        $staticServerList = Static_Data::getOpenServerList();
        if (!empty($staticServerList)) {
            foreach ($staticServerList as $staticServerRow) {
                $serverId = $staticServerRow['id'];
                foreach (array(self::MARKET_TYPE_SOCIETY, self::MARKET_TYPE_SERVER) as $marketType){
                    if($marketType == self::MARKET_TYPE_SOCIETY){
                        $societyList = Redis('Society')->getSocietyLevelList($serverId);
                        foreach ($societyList as $societyId){
                            $societyWaitList = $this->redis->getCardsLeaseTransferList($marketType, $societyId, 0, $nowTime);
                            if($societyWaitList){
                                foreach ($societyWaitList as $socLeaseId){
                                    $socLeaseInfo = $this->redis->getCardsLeaseInfo($socLeaseId);
                                    if(empty($socLeaseInfo['deal_player_id'])){
                                        continue;
                                    }
                                    //一个买家一条队列
                                    $this->redis->triggerReturnCardLease($socLeaseInfo['deal_player_id'], $socLeaseId);
                                    Redis()->commitMulti();
                                }
                            }
                        }
                    }else{
                        $serverWaitList = $this->redis->getCardsLeaseTransferList($marketType, $serverId, 0, $nowTime);
                        if($serverWaitList){
                            foreach ($serverWaitList as $serLeaseId){
                                $serLeaseInfo = $this->redis->getCardsLeaseInfo($serLeaseId);
                                if(empty($serLeaseInfo['deal_player_id'])){
                                    continue;
                                }
                                //一个买家一条队列
                                $this->redis->triggerReturnCardLease($serLeaseInfo['deal_player_id'], $serLeaseId);
                                Redis()->commitMulti();
                            }
                        }
                    }
                }
            }
        }
        return true;
    }

    /**
     * 租借完成，卡牌归队
     * @param $leaseId
     * @return bool
     * @throws Exception
     */
    public function queueReturnCardLease($leaseId){
        $leaseInfo = $this->redis->getCardsLeaseInfo($leaseId);
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_LEASE, true);
        if(empty($leaseInfo['deal_time']) || empty($leaseInfo['deal_player_id']) || $leaseInfo['state'] != self::LEASE_STATE_TRANSFER){
            return false;
        }
        if(empty($leaseInfo['cards_id']) ){
            return false;
        }

        if(!empty($leaseInfo['finish_time'])){
            return false;
        }
        $nowTime = tt_time();
        //待归队卡牌列表++
        $leaveZeroTime = strtotime(date("Ymd", $leaseInfo['deal_time']));
        $returnTime = $leaveZeroTime + $paramData['transfer_days'] * 86400  -1;
        if($nowTime <  $returnTime){
            return false;
        }

        $msgParamData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_LEASE_MESSAGE, true);
        if(empty($msgParamData['card_return_seller_message']) || empty($msgParamData['card_left_buyer_message']) || empty($msgParamData['return_reward_rate']) || empty($msgParamData['return_reward_max'])){
            return false;
        }

        //加锁
        $lockKey = tt_create_rkey(array('QUEUE_FINISH_CARD_LEASE_RETURN_LOCK', $leaseId));
        $lockRes = $this->addLock($lockKey,  3500, false);
        if(!$lockRes){
            return false;
        }
        $dealPlayerInfo = Redis('Player')->getPlayerById($leaseInfo['deal_player_id'], array('server_id', 'player_name', 'expire_time'));
        //TODO::验证 到期归还后 需要用征程阵容同位置卡牌覆盖此位置卡牌
        //1. 现在的规则，从征程找匹配的人。换单张卡。就是你现在的规则
        //2。如果真的偶现的，位置，同卡，都筛不出1个人，那就直接复制征程的整套阵容
        $this->setPlayerId($leaseInfo['deal_player_id']);
        try {
            $societyLineupId = M("User_Lineup")->getLineupIdByType($leaseInfo['deal_player_id'], Model_User_Lineup::LINEUP_TYPE_SOCIETY_BOSS);
            if($societyLineupId){
                $replacePos = 0;
                $replacePosData = array();
                $maxPos = M("User_Lineup")->getMaxPos();
                $templateMemberList = array();
                //查找公会阵容上是否有此待归还卡牌
                for ($pos = 1; $pos <= $maxPos; $pos ++){
                    $socPosInfo = Redis('Lineup')->getLineupCardsInfo($societyLineupId, $pos);
                    if (!empty($socPosInfo['cards_id'])){
                        if($socPosInfo['cards_id'] == $leaseInfo['cards_id']){
                            $replacePos = $pos;
                            $replacePosData = $socPosInfo;
                        }else{
                            //阵容上球员id，不能重复
                            $playerCardsInfoOther = Redis('Cards')->getPlayerCardsInfo($socPosInfo['cards_id']);
                            $otherStaticCardInfo = Static_Data::getCardInfo($playerCardsInfoOther['card_id']);
                            $otherStaticCardMemberInfo = Static_Data::getCardMemberInfo($otherStaticCardInfo['card_member_id']);
                            $templateMemberList[$otherStaticCardMemberInfo['template_member_id']] = $otherStaticCardMemberInfo['template_member_id'];
                        }
                    }
                }
                //找征程阵容替换
                if($replacePos){
                    $stageLineupId = M("User_Lineup")->getLineupIdByType($leaseInfo['deal_player_id'], Model_User_Lineup::LINEUP_TYPE_STAGE);
                    if(empty($stageLineupId)){
                        return false;
                    }

                    $replaceSuccess = false;
                    for ($rpos = 1; $rpos <= $maxPos; $rpos ++){
                        $staPosInfo = Redis('Lineup')->getLineupCardsInfo($stageLineupId, $rpos);
                        if (!empty($staPosInfo['cards_id'])){
                            $rplayerCardsInfo = Redis('Cards')->getPlayerCardsInfo($staPosInfo['cards_id']);
                            $rotherStaticCardInfo = Static_Data::getCardInfo($rplayerCardsInfo['card_id']);
                            $rotherStaticCardMemberInfo = Static_Data::getCardMemberInfo($rotherStaticCardInfo['card_member_id']);

                            //同球员
                            if(!empty($templateMemberList[$rotherStaticCardMemberInfo['template_member_id']])){
                                continue;
                            }

                            //位置不满足(首发需要校验位置)
                            if($replacePos <= 5 && $rotherStaticCardInfo['position'] != $replacePos && $rotherStaticCardInfo['pos_options'] != $replacePos){
                                continue;
                            }
                            //Log ++
                            M('Common_Tracer')->trace(Model_Common_Tracer::LEASE_MARKET_CARD_RETURN , $leaseInfo['deal_player_id'] , $replacePos, $societyLineupId , array($leaseId, $replacePosData['cards_id'], $staPosInfo['cards_id']));

                            $replacePosData['cards_id'] = $staPosInfo['cards_id'];
                            Redis('Lineup')->setLineupCardsInfo($societyLineupId, $replacePos, $replacePosData, $dealPlayerInfo['expire_time']);

                            //保存新卡牌所在阵容列表++
                            $reLineupIds = Redis('Lineup')->getPlayerCardsLineupList($leaseInfo['deal_player_id'], $staPosInfo['cards_id']);
                            if(!isset($reLineupIds[$societyLineupId])){
                                $reLineupIds[$societyLineupId] = intval($societyLineupId);
                                Redis('Lineup')->setPlayerCardsLineupList($leaseInfo['deal_player_id'], $staPosInfo['cards_id'], $reLineupIds, $dealPlayerInfo['expire_time']);
                            }
                            $replaceSuccess = true;
                            //更新阵容战力
                            M("User_Lineup")->triggerUpPlayerLineupAbility($leaseInfo['deal_player_id'], $societyLineupId);
                            //通知玩家更新阵容
                            M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['update_lineup_cards' => [$societyLineupId => array('pos'=>$replacePos , 'cards_id'=>$staPosInfo['cards_id'])]], [$leaseInfo['deal_player_id']]);
                            break;
                        }
                    }

                    //找不到可以替换的卡牌，整个征程阵容同步过来
                    if(empty($replaceSuccess)){
                        $syncRes = M("User_Lineup")->syncLineup(Model_User_Lineup::LINEUP_TYPE_STAGE, $paramData['lineup_types']);
                        //同步失败
                        if(empty($syncRes[$societyLineupId])){
                            return false;
                        }else{
                            $upList = $upCoachList = array();
                            foreach ($syncRes[$societyLineupId]['lineup_cards'] as $sPos =>$sPosInfo){
                                $upList[$sPos] = $sPosInfo['cards_id'];
                            }
                            if(!empty($syncRes[$societyLineupId]['coach_lineup_cards'])){
                                foreach ($syncRes[$societyLineupId]['coach_lineup_cards'] as $sCPos =>$sCPosInfo){
                                    $upCoachList[$sCPos] = $sCPosInfo['cards_id'];
                                }
                            }
                            //同步玩家同步闯关阵容
                            M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['update_lineup_list' => [$societyLineupId => array('list'=>$upList , 'coach_list'=>$upCoachList)]], [$leaseInfo['deal_player_id']]);
                            //同步日志++
                            M('Common_Tracer')->trace(Model_Common_Tracer::LEASE_MARKET_CARD_RETURN_SYNC , $leaseInfo['deal_player_id'], 0 );
                        }
                    }
                }
            }
        } catch (Exception $e) {
            echo "Lease return syc lineup exception", ' uid:'.$leaseInfo['deal_player_id'], ' id:'.$leaseId,  ", code:", $e->getCode(),PHP_EOL;
            return false;
        }
        //租借卡牌在买家阵容上阵列表--
        Redis('Lineup')->delPlayerCardsLineupList($leaseInfo['deal_player_id'], $leaseInfo['cards_id']);
        $updateArr = array(
            'state'=>self::LEASE_STATE_FINISH,
            'finish_time'=>$nowTime,
        );
        $leasePlayerInfo = Redis('Player')->getPlayerById($leaseInfo['player_id'], array('server_id', 'player_name'));
        $playerCardsInfo = Redis('Cards')->getPlayerCardsInfo($leaseInfo['cards_id']);
        $staticCard = Static_Data::getCardInfo($playerCardsInfo['card_id']);

        //保存租借信息
        $this->redis->setCardsLeaseInfo($leaseId, $updateArr, self::EXPIRE_SECONDS);
        //卖家租出列表--
        $this->redis->remPlayerLeaseOutList($leaseInfo['player_id'], $leaseInfo['cards_id']);
        //买家租进列表--
        $this->redis->remPlayerLeaseInList($leaseInfo['deal_player_id'], $leaseInfo['cards_id']);
        //系统待归队卡牌列表--
        $this->redis->remCardsLeaseTransferList($leaseInfo['market_type'], $leaseInfo['market_type_id'], $leaseId);
        //更新卖家卡牌租借状态
        Redis('Cards')->setPlayerCardsInfo($leaseInfo['cards_id'], array('lease_state'=>self::LEASE_STATE_OFFLINE, 'lease_player_id'=>0));

        //卡牌归队 给卖家邮件(带奖励)，按成交价格倍率发奖
        $returnSellerMessage = Static_Data::getMessageById($msgParamData['card_return_seller_message']);
        //向下取整，不能超过上限数量
        $multiple = intval($msgParamData['return_reward_rate'] * $leaseInfo['bid_deal_cost']);
        if($multiple > $msgParamData['return_reward_max']){
            $multiple = $msgParamData['return_reward_max'];
        }
        //占位：球员名称
        M('User_Message')->setPlayerId($leaseInfo['player_id'])->createPlayerMessage($returnSellerMessage, array($staticCard['name']), $returnSellerMessage['reward_detail_id'], $multiple);

        //卡牌离队 给买家邮件
        $leftBuyerMessage = Static_Data::getMessageById($msgParamData['card_left_buyer_message']);
        //占位：卖家名称 + 球员名称
        M('User_Message')->setPlayerId($leaseInfo['deal_player_id'])->createPlayerMessage($leftBuyerMessage, array($leasePlayerInfo['player_name'], $staticCard['name']));

        //卡牌归队，通知玩家
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['update_card_list' => [$leaseInfo['cards_id'] => array('lease_state'=>self::LEASE_STATE_OFFLINE)]], [$leaseInfo['player_id']]);
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['lease_in_card_list' => [$leaseInfo['cards_id'] => array('lease_state'=>self::LEASE_STATE_OFFLINE)]], [$leaseInfo['deal_player_id']]);

        //add Trace Log:归队日志
        M('Common_Tracer')->trace(Model_Common_Tracer::LEASE_MARKET_CARD_FINISH , $leaseInfo['player_id'] , $leaseInfo['bid_deal_cost'] , $leaseInfo['deal_player_id'], array($leaseId, $leaseInfo['cards_id'], $playerCardsInfo['card_id'], $playerCardsInfo['ability'], $staticCard['quality']));
        Redis()->commitMulti();
        return true;
    }

    /**
     * 联盟短工红点
     * 1. 买家拍成功了，联盟阵容有个红点。一次性
     * @param $societyId
     * @return int|string
     */
    public function getCardLeaseDealFlag($societyId){
        $flag = 0;
        if($societyId){
            $lastCheckDealTime= Redis("Player")->getPlayerCheckTime($this->uid, 'card_lease_deal');
            $leaseInList = $this->redis->getPlayerLeaseInList($this->uid, true);
            if ($leaseInList) {
                foreach ($leaseInList as $playerCardsId => $leaseId) {
                    $leaseInfo = $this->redis->getCardsLeaseInfo($leaseId);
                    if (!empty($leaseInfo['deal_time']) || empty($leaseInfo['finish_time']) || $leaseInfo['deal_player_id'] == $this->uid && $leaseInfo['state'] == self::LEASE_STATE_TRANSFER) {
                        if ($leaseInfo['deal_time'] > $lastCheckDealTime) {
                            //有新的卡牌到队
                            $flag = $leaseId;
                            break;
                        }
                    }
                }
            }
        }
        return $flag;
    }

    //2. 挂牌新人了，联盟挂牌列表给个红点。一次性，排除自己挂牌
    public function getCardLeaseMarketFlag($societyId){
        $flag = 0;
        if($societyId){
            foreach (array(self::MARKET_TYPE_SOCIETY, self::MARKET_TYPE_SERVER) as $type) {
                if ($type == self::MARKET_TYPE_SOCIETY) {
                    $marketTypeId = $societyId;
                } else {
                    $marketTypeId = $this->serverId;
                }
                $lastCheckMarketTime = Redis("Player")->getPlayerCheckTime($this->uid, 'card_lease_market_'.$type);
                //按结束时间倒序（新加入该列表的时间 正序）
                $leaseList = $this->redis->getCardsMarketList($type, $marketTypeId, 0, -1, true);
                if($leaseList){
                    foreach ($leaseList as $leaseId => $endTime) {
                        $checkLeaseInfo = $this->redis->getCardsLeaseInfo($leaseId);
                        if($checkLeaseInfo && $checkLeaseInfo['player_id'] != $this->uid && $checkLeaseInfo['add_market_time'] > $lastCheckMarketTime){
                            //有新的卡牌到队
                            $flag += $type;
                            break;
                        }
                    }
                }
            }
        }
        return $flag;
    }

    /**
     * 联盟解散 下架市场卡牌
     * @param $societyId
     * @return bool
     * @throws Exception
     */
    public function queueDismissSocietyMarket($societyId, $serverId){
        $marketType = self::MARKET_TYPE_SOCIETY;
        $marketTypeId = $societyId;
        //挂牌中的卡牌全部下架
        $leaseList = $this->redis->getCardsMarketList($marketType, $marketTypeId, 0, -1);
        $nowTime = tt_time();
        $paramData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_LEASE, true);
        $msgParamData = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_LEASE_MESSAGE, true);
        if(!empty($leaseList)){
            foreach ($leaseList as $leaseId){
                Redis()->clear();
                $leaseInfo = $this->redis->getCardsLeaseInfo($leaseId);
                if($leaseInfo['state'] != self::LEASE_STATE_ONLINE || !empty($leaseInfo['deal_time']) || !empty($leaseInfo['finish_time'])){
                    continue;
                }
                $this->remMarketCard($leaseId, $leaseInfo, $nowTime, $paramData, $msgParamData, 3);
                Redis()->commitMulti();
            }
        }
        $this->redis->expireCardsMarketKey($marketType, $marketTypeId);
        Redis()->commitMulti();

        //已成交的卡牌，待回归列表改成全服
        $societyWaitList = Redis('Lease')->getAllCardsLeaseTransfer($marketType, $marketTypeId, 0, -1, true);
        if($societyWaitList){
            foreach ($societyWaitList as $leaseId => $returnTime){
                $this->redis->setCardsLeaseInfo($leaseId, array('market_type'=>self::MARKET_TYPE_SERVER, 'market_type_id'=>$serverId), self::EXPIRE_SECONDS);
                $this->redis->addCardsLeaseTransferList(self::MARKET_TYPE_SERVER, $serverId, $leaseId, $returnTime);
                Redis()->commitMulti();
            }
        }
        $this->redis->expireCardsTransferKey($marketType, $marketTypeId);
        Redis()->commitMulti();
        return true;
    }


}
