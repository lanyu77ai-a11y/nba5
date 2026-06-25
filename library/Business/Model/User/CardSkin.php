<?php
//卡牌皮肤
class Model_User_CardSkin extends Model_User_Base {
    private $cardRedis;
    private $redis;
    public function __construct() {
        parent::__construct();
        $this->cardRedis = Redis('Cards');
        $this->redis = Redis('CardSkin');
    }

    /**
     * 拥有皮肤列表
     * @var array
     */
    private $haveList = array();


    /**
     * 卡牌皮肤列表
     * @param $cardsId
     * @return array|int
     * @throws Exception
     */
    public function getCardSkinList($cardsId){
        $list = array();
        M("User_cards")->checkGetPlayerCard($cardsId);
        $playerCardsInfo = $this->cardRedis->getPlayerCardsInfo($cardsId);
        if(empty($playerCardsInfo) || empty($playerCardsInfo['state'])) {
            E(Constant_Status::PLAYER_CARD_NOT_EXISTS);
        }
        if(empty($playerCardsInfo['player_id']) || $playerCardsInfo['player_id'] != $this->uid) {
            E(Constant_Status::PLAYER_CARD_NOT_EXISTS);
        }
        $staticCardInfo = Static_Data::getCardInfo($playerCardsInfo['card_id']);
        if(empty($staticCardInfo['template_member_id'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $skinList = Static_Data::getCardSkinList($staticCardInfo['template_member_id']);
        $nowTime = tt_time();
        $skinNewList = array();
        //排序 已获得的在前面
        foreach($skinList as $skinId){
            $playerCardSkin = $this->redis->getPlayerCardSkin($this->uid, $skinId);
            if(!empty($playerCardSkin['out_time'])){
                array_unshift($skinNewList,$skinId);
            } else{
                array_push($skinNewList,$skinId);
            }
        }
        foreach($skinNewList as $skinId){
            $playerCardSkin = $this->redis->getPlayerCardSkin($this->uid, $skinId);
            $skinApplyPCid = !empty($playerCardSkin['cards_id'])?$playerCardSkin['cards_id']:0;
            $skinDetail = Static_Data::getCardSkin($skinId);
            if(empty($skinDetail['item_id'])){
                continue;
            }
            $playerSkinScore = !empty($playerCardSkin['out_time'])?$playerCardSkin['out_time']:0;
            if($skinApplyPCid == $cardsId){
                if($playerSkinScore > 1){
                    if($nowTime > $playerSkinScore){
                        //已过期
                        //$this->redis->zRem($playerSkinApplyListKey, $skinId);
                        $list = array(
                            'is_expired_type' => 1,
                            'name' => $skinDetail['name'],
                        );
                        return $list;
                    }
                }
            }
            $skinDetail['desc'] = trim($skinDetail['desc']);
            $skinDetail['desc'] = !empty($skinDetail['desc']) ? explode(',', $skinDetail['desc']) : array();
            //是否拥有
            $skinDetail['is_have'] = !empty($playerSkinScore) ? 1 : 0;
            $skinDetail['gain_time'] = !empty($playerCardSkin['gain_time'])?$playerCardSkin['gain_time']:0;
            //皮肤类型 1永久  0限时
            $skinDetail['is_skin_get_type'] = !empty($playerSkinScore) && $playerSkinScore == 1 ? 1 : 0;
            $skinDetail['is_expired'] = 0;
            $skinDetail['expired_time'] = $playerSkinScore;
            if($skinDetail['is_skin_get_type'] == 0 && $playerSkinScore > 1){
                $skinDetail['is_expired'] = $nowTime > $playerSkinScore ? 1 : 0;
            }
            //1 本卡装备 2其他卡已装备 0 都没有装备
            $skinDetail['is_playing'] = 0;
            if(!$skinDetail['is_expired']){
                if($skinApplyPCid == $cardsId){
                    $skinDetail['is_playing'] = 1;
                }
                if(!empty($skinApplyPCid) && $skinApplyPCid != $cardsId){
                    $skinDetail['is_playing'] = 2;
//                    $playingCardId =  $this->cardRedis->getPlayerCardsInfo($skinApplyPCid,array('card_id') );
//                    $playingCpCardDetail = Static_Data::getCardInfo($playingCardId['card_id']);
//                    $cpCardQuality = Static_Data::getCardQualityMap();
//                    $skinDetail['playing_quality_name'] = $cpCardQuality[$playingCpCardDetail['quality']]['name'];
//                    $skinDetail['playing_name'] = $playingCpCardDetail['name'];
//                    $skinDetail['playing_type'] = $playingCpCardDetail['id'];
                }
            }
            $list[] = $skinDetail;
        }
        //检查更新红点
        $playerFlagInfo = Redis('Flag')->getPlayerFlag($this->uid, array('card_skin'));
        $skinFlag = !empty($playerFlagInfo['card_skin'])?json_decode($playerFlagInfo['card_skin'], true):array();
        if(!isset($skinFlag[$staticCardInfo['template_member_id']]) || !empty($skinFlag[$staticCardInfo['template_member_id']])){
            $skinFlag[$staticCardInfo['template_member_id']] = 0;
            Redis('Flag')->setPlayerFlag($this->uid, array('card_skin'=>json_encode($skinFlag)), $this->playerExpireTime);
            //推送
            M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['card_skin' => $skinFlag]], [$this->uid]);
        }
        $result = array(
            'list' => $list,
            'cards_id' => $cardsId ,
            'template_member_id' => $staticCardInfo['template_member_id'],
        );
        return $result;
    }

    /**
     * 卡牌装备皮肤
     * 卡牌只能装一个皮肤
     * 皮肤也只能被一张玩家卡牌装载
     * @param $cardsId
     * @param $skinId
     * @return bool|int
     * @throws Exception
     */
    public function setCardSkinUp($cardsId, $skinId){
        $this->addLock();
        M("User_cards")->checkGetPlayerCard($cardsId);
        $playerCardsInfo = $this->cardRedis->getPlayerCardsInfo($cardsId);
        if(empty($playerCardsInfo) || empty($playerCardsInfo['state'])) {
            E(Constant_Status::PLAYER_CARD_NOT_EXISTS);
        }
        if(empty($playerCardsInfo['player_id']) || $playerCardsInfo['player_id'] != $this->uid) {
            E(Constant_Status::PLAYER_CARD_NOT_EXISTS);
        }
        $staticCardInfo = Static_Data::getCardInfo($playerCardsInfo['card_id']);
        if(empty($staticCardInfo['template_member_id'])) {
            E(Constant_Status::PARAM_ERROR);
        }
        $oldCardsId = $updateSkinTime = 0;
        $oldSkinId = !empty($playerCardsInfo['skin_id'])?$playerCardsInfo['skin_id']:0;
        if($skinId){
            $skinList = Static_Data::getCardSkinList($staticCardInfo['template_member_id']);
            if(!in_array($skinId, $skinList)){
                E(Constant_Status::PARAM_ERROR);
            }
            $skinInfo = Static_Data::getCardSkin($skinId);
            if(empty($skinInfo['template_member_id']) || $skinInfo['template_member_id'] != $staticCardInfo['template_member_id']){
                E(Constant_Status::PARAM_ERROR);
            }
            $playerSkin = $this->redis->getPlayerCardSkin($this->uid, $skinId);
            $skinScore = !empty($playerSkin['out_time'])?$playerSkin['out_time']:0;
            if(empty($skinScore)){
                //玩家没有拥有该皮肤
                E(Constant_Status::SKIN_NO_HAVE);
            }
            $nowTime = tt_time();
            if($skinScore > 1 && $nowTime > $skinScore){
                //玩家限时皮肤已失效
                E(Constant_Status::SKIN_INVALID);
            }
            //该皮肤装载中
            if(!empty($playerSkin['cards_id'])){
                if($playerSkin['cards_id'] == $cardsId){
                    E(Constant_Status::SKIN_IS_SET);
                }
                $oldCardsId = $playerSkin['cards_id'];
                //卸下已装载卡牌
                $this->cardRedis->setPlayerCardsInfo($playerSkin['cards_id'], array('skin_id'=>0, 'skin_time'=>0,), $this->playerExpireTime);
            }
            //皮肤上的卡牌 卸下
            if(!empty($playerCardsInfo['skin_id'])){
                $this->redis->setPlayerCardSkin($this->uid, $playerCardsInfo['skin_id'], array('cards_id'=>0), $this->playerExpireTime);
            }
            //更新皮肤上的卡牌
            $updateArr = array(
                'cards_id'=>$cardsId,
            );
            $this->redis->setPlayerCardSkin($this->uid, $skinId, $updateArr, $this->playerExpireTime);
            $this->cardRedis->setPlayerCardsInfo($cardsId, array('skin_id'=>$skinId, 'skin_time'=>$skinScore), $this->playerExpireTime);
            $updateSkinTime = $skinScore;
        }else{
            //卸下皮肤
            if(empty($playerCardsInfo['skin_id'])){
                E(Constant_Status::SKIN_IS_SET);
            }
            $this->cardRedis->setPlayerCardsInfo($cardsId, array('skin_id'=>0, 'skin_time'=>0), $this->playerExpireTime);
            $this->redis->setPlayerCardSkin($this->uid, $playerCardsInfo['skin_id'], array('cards_id'=>0), $this->playerExpireTime);
        }

        //更新阵容巨星时刻皮肤
        M('User_Lineup')->triggerUpdateGiantMoment($this->uid);

        //玩家卡牌装载皮肤
        M('Common_Tracer')->trace(Model_Common_Tracer::PLAYER_CARD_SKIN_UP , $this->uid, $cardsId, $skinId,array($oldCardsId, $oldSkinId, $staticCardInfo['template_member_id']));
        $result = array(
            'cards_id'=>$cardsId,
            'remove_cards_id'=>!empty($playerSkin['cards_id'])?$playerSkin['cards_id']:0,
            'skin_id'=>$skinId,
            'skin_time'=>$updateSkinTime,
        );
        return $result;
    }

    /**
     * 重置拥有皮肤列表
     */
    public function resetHaveList() {
        $this->haveList = array();
    }

    /**
     * 添加皮肤
     * @param $staticItem
     * @param $exchange
     * @param bool $check 检查皮肤是否存在
     * @param $num 数量
     * @return bool
     */
    public function addCardSkin($staticItem, &$exchange, $check ,$num = 1){
        list($skinId, $day) = explode('|', $staticItem['args']);
        //是否永久
        $skinIsPermanent = $day > 0 ? 0 : 1;//0 非永久 1永久
        $limitedTime = $day;
        $playerCardSkin = $this->redis->getPlayerCardSkin($this->uid, $skinId);
        if(isset($this->haveList[$skinId])) {
            $skinScore = $this->haveList[$skinId];
        } else {
            $skinScore = (int)!empty($playerCardSkin['out_time'])?$playerCardSkin['out_time']:0;
        }
        $oldSkinScore = $skinScore;
        $nowTime = tt_time();

        //如果已经获得过,且非背包使用,则放入背包
        if($skinScore && $check ) {
            //获得永久皮肤立即覆盖限时 不进入背包
            if(!$skinIsPermanent ){
                return false;
            }
            //获得是永久，身上也是永久 不做处理，废弃该皮肤
            if($skinIsPermanent == 1 && $skinScore == 1){
                return true;
            }
        }

        if($skinScore == 1) {
            //已获得且是永久的
            return true;
        }

        $skinDetail = Static_Data::getCardSkin($skinId);
        if($skinIsPermanent) {
            $skinScore = 1;
            $updatePlayerSkin = array('is_permanent' => 1, 'out_time' => $skinScore);
        } else {
            $skinScore = ($skinScore < $nowTime ? $nowTime : $skinScore) + 86400 * $limitedTime * $num;
            $updatePlayerSkin = array('is_permanent' => 0, 'out_time' => $skinScore);
        }
        //首次获得时间
        if(empty($oldSkinScore)){
            $updatePlayerSkin['gain_time'] = $nowTime;
        }

        if(!isset($this->haveList[$skinId])) {
            //穿戴的已过期 再次获得直接脱掉
            if(!empty($playerCardSkin['cards_id'])){
                if($oldSkinScore > 1 && $oldSkinScore < $nowTime){
                    $updatePlayerSkin['cards_id'] = 0;
                    $this->cardRedis->setPlayerCardsInfo($playerCardSkin['cards_id'], array('skin_id'=>0, 'skin_time'=>0), $this->playerExpireTime);
                }
            }
        }
        $this->haveList[$skinId] = $skinScore;
        $this->redis->setPlayerCardSkin($this->uid, $skinId, $updatePlayerSkin, $this->playerExpireTime);
        //检查更新红点
        $playerFlagInfo = Redis('Flag')->getPlayerFlag($this->uid, array('card_skin'));
        //获得新皮肤，增加红点
        $skinFlag = !empty($playerFlagInfo['card_skin'])?json_decode($playerFlagInfo['card_skin'], true):array();
        if(!empty($skinDetail['template_member_id'])){
            $skinFlag[$skinDetail['template_member_id']] = 1;
            Redis('Flag')->setPlayerFlag($this->uid, array('card_skin'=>json_encode($skinFlag)), $this->playerExpireTime);
            //推送
            M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => ['card_skin' => $skinFlag]], [$this->uid]);
        }
        return true;
    }


    /**
     * 直接购买皮肤
     * @param $skinId
     * @return array
     * @throws Exception
     */
    public function buyCardSkin($skinId){
        $this->addLock();
        $skinDetail = Static_Data::getCardSkin($skinId);
        if(empty($skinDetail['item_id']) || empty($skinDetail['cost'])){
            E(Constant_Status::PARAM_ERROR);
        }
        //不能直接购买
        if(empty($skinDetail['sell_type']) || $skinDetail['sell_type'] != 1){
            E(Constant_Status::PARAM_ERROR);
        }
        $playerCardSkin = $this->redis->getPlayerCardSkin($this->uid, $skinId);
        //已拥有
        if(!empty($playerCardSkin['out_time']) && $playerCardSkin['out_time'] == 1){
            E(Constant_Status::SKIN_IS_HAVE);
        }
        $exchange = array();
        tt_cost_to_exchange($skinDetail['cost'], $exchange);
        tt_reward_to_exchange(array(array(Constant_Param::AWARD_TYPE_ITEM , $skinDetail['item_id'] , 1)), $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        $result = array(
            'exchange'=>$exchangeResult,
        );
        return $result;
    }

    /**
     * @desc 更新卡牌皮肤红点
     * @return array
     * @throws Exception
     */
    public function queueUpdateFlag(){
        //检查更新红点
        $playerFlagInfo = Redis('Flag')->getPlayerFlag($this->uid, array('card_skin'));
        $skinFlag = !empty($playerFlagInfo['card_skin'])?json_decode($playerFlagInfo['card_skin'], true):array();
        $memberList = Static_Data::getCardSkinMemberList();
        if(count($skinFlag) >= count($memberList)){
            return false;
        }
        $update = false;
        foreach ($memberList as $row){
            if(!isset($skinFlag[$row['id']])){
                $update = true;
                $skinFlag[$row['id']] = 1;
            }
        }
        if(!$update){
            return false;
        }
        //更新红点
        Redis('Flag')->setPlayerFlag($this->uid, array('card_skin'=>json_encode($skinFlag)), $this->playerExpireTime);
        Redis()->commitMulti();
        return array(
            'card_skin' => $skinFlag,
        );
    }

}
