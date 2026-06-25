<?php

/**
 * Class Static_ResetData
 */
class Static_ResetData {

    /**
     * 参数
     */
    public static function param($id) {
        Static_Data::$reset = true;
        Static_Data::getParam($id);
        M('User_Socket')->addNotify(1, Constant_Param::SOCKET_STATIC_DATA, ['parameter' => [$id => Dao('Static_Parameter')->findById($id)]]);
        Static_Data::getDiffStaticData();
        Static_Data::getDiffStaticData();
        Static_Data::$reset = false;
    }

    /**
     * 静态数据版本
     */
    public static function version() {
        Static_Data::$reset = true;
        $info = Static_Data::version();
        M('User_Socket')->addNotify(1, Constant_Param::SOCKET_STATIC_DATA, ['version' => [$info['id'] => $info]]);
        Static_Data::getDiffStaticData();
        Static_Data::getDiffStaticData();
        Static_Data::$reset = false;
    }

    /**
     * 静态数据差异
     */
    public static function getDiffStaticData() {
        Static_Data::$reset = true;
        Static_Data::getDiffStaticData();
        Static_Data::getDiffStaticData();
        Static_Data::$reset = false;
    }

    /**
     * [message 消息]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @return   [type]       [description]
     */
    public static function message($id=0){
        Static_Data::$reset = true;
        $time = tt_time();
        $initMessageList = [];
        $newRow = Static_Data::getMessageById($id);
        if(empty($newRow['state'])){//更改成无效邮件，需要更改原数据缓存状态
            Static_Data::getMessageById($id);
        }
        $serverList = Static_Data::getOpenServerList();//只有小区
        foreach ($serverList as $serverRow){
            Static_Data::getReturnMessageList($serverRow['id']);
            $messageList = Static_Data::getMessageList($serverRow['id']);
            $sendTimeArr = [];
            foreach ($messageList as $messageRow){
                if (isset($initMessageList[$messageRow['id']])) {
                    continue;
                }
                $initMessageList[$messageRow['id']] = 1;
                Static_Data::getMessageById($messageRow['id']);
            }

            foreach ($messageList as $messageRow) {
                if (empty($messageRow['receiver_type'])  && $time > $messageRow['send_time']) {//特殊类型的通过时间对比，如全员邮件
                    $sendTimeArr[] = $messageRow['send_time'];
                }
            }

            if(!empty($sendTimeArr)){
                $maxSendTime = max($sendTimeArr);
                //红点判定用此时间和查看时间对比
                Redis('Flag')->setServerSystemFlagInfo($serverRow['id'], 'message', $maxSendTime);
                Redis()->commitMulti();
            }
        }
        Static_Data::$reset = false;
    }

    /**
     * [activity 活动缓存]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $id [description]
     * @return   [type]           [description]
     */
    public static function activity($id){
        Static_Data::$reset = true;
        $activityRow = Static_Data::getActivityInfo($id);
        $serverList = Static_Data::getOpenServerList();
        $activityIdList = $serverTypeList = $pidList = [];
        foreach ($serverList as $serverRow) {
            foreach (Model_User_Activity::ACTIVITY_GROUP as $group){
                Static_Data::getActivityList($serverRow['id'], $group);
            }
            self::initActivity([$activityRow], $serverRow['id'], $activityIdList, $serverTypeList, $pidList);
        }
        foreach ($activityIdList as $activityId) {
            Static_Data::getActivityInfo($activityId);
            $detailList = Static_Data::getActivityDetailList($activityId);
            foreach ($detailList as $detailItem) {
                Static_Data::getActivityDetailInfo($detailItem['id']);
            }
        }
        Static_Data::getActivitySubList($id);
        self::activityTypes($serverTypeList);
        self::activityPids($pidList);
        Static_Data::$reset = false;
    }

    /**
     * 经历2个周四的服务器活动
     * @throws Exception
     */
    public static function everyZeroActivity() {
        $nowTime = tt_time();
        Static_Data::$reset = true;
        $serverList = Static_Data::getOpenServerList();
        $activityIdList = $serverTypeList = $pidList = [];
        foreach ($serverList as $serverRow) {
            $openZeroTime = strtotime(date('Ymd', $serverRow['start_time']));
            if (tt_is_new_server($nowTime, $openZeroTime)) {
                if (!tt_is_not_pass24($nowTime, $serverRow['start_time'])) {
                    foreach (Model_User_Activity::ACTIVITY_GROUP as $group){
                        $activityList = Static_Data::getActivityList($serverRow['id'], $group);
                        self::initActivity($activityList, $serverRow['id'], $activityIdList, $serverTypeList, $pidList);
                    }
                }
            }
        }
        self::activityTypes($serverTypeList);
        self::activityPids($pidList);
        Static_Data::$reset = false;
    }

    /**
     * [reward 奖励缓存]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $id [description]
     * @return   [type]           [description]
     */
    public static function reward($id){
        Static_Data::$reset = true;
        Static_Data::getRewardDetailInfo($id);
        Static_Data::$reset = false;
    }

    /**
     * [item 道具缓存]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $id [description]
     * @return   [type]           [description]
     */
    public static function item($id){
        Static_Data::$reset = true;
        $itemInfo = Static_Data::getItemInfo($id);
        if(!empty($itemInfo) && $itemInfo['type'] == Constant_Param::ITEM_TYPE_TACTICS_EXP){
            Static_Data::getTacticsExpItemList();
        }
        if($itemInfo['type'] == 90){//自选包
            $list = Static_Data::getItemPackageList($id);
            foreach ($list as $row){
                Static_Data::getItemPackage($row['id']);
            }
        }
        M('User_Socket')->addNotify(1, Constant_Param::SOCKET_STATIC_DATA, ['item' => [$id => Dao('Static_Item')->findById($id)]]);
        Static_Data::getDiffStaticData();
        Static_Data::getDiffStaticData();
        Static_Data::$reset = false;
    }

    /**
     * [activityGift 活动礼包缓存]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $id [description]
     * @return   [type]           [description]
     */
    public static function activityGift($id){
        Static_Data::$reset = true;
        $serverList = Static_Data::getOpenServerList();
        foreach ($serverList as $serverRow) {
            $row = Static_Data::getActivityGift($serverRow['id'], $id);
            if(empty($row)){
                $row = Dao('Static_ActivityGift')->findById($id);
            }
            if(!empty($row['activity_id'])){
                Static_Data::getActivityGiftList($row['activity_id'], $row['type']);
                Static_Data::getActivityGiftList($row['activity_id'], 0);
            }
        }
        Static_Data::$reset = false;
    }

    /**
     * [activityTriggerGift 触发礼包缓存]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $id [description]
     * @return   [type]           [description]
     */
    public static function activityTriggerGift($id){
        Static_Data::$reset = true;
        $row = Static_Data::getTriggerGift($id);
        Static_Data::getTypeTriggerGiftList($row['type'], $row['sub_type']);
        if($row['server_type'] == 2){
            $serverRelationList = Dao('Static_ServerRelation')->query('type=? and relation_id=?', [1, $id]);
            foreach ($serverRelationList as $info){
                Static_Data::getServerRelationInfo($info['server_id'], 1, $id);
            }
        }
        $typeList = Static_Data::getTriggerGifTypeList();
        foreach ($typeList as $type=>$subList){
            Static_Data::getTriggerGifTypeInfo($type);
            foreach ($subList as $subType){
                Static_Data::getTypeTriggerGiftList($type, $subType);
            }
            Static_Data::getTypeTriggerGiftList($type, 0);
        }
        Static_Data::$reset = false;
    }

    /**
     * [cardshop 卡包商城缓存]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/3/17   18:05
     */
    public static function cardshop($id){
        Static_Data::$reset = true;
        $cardShopInfo = Static_Data::getCardShop($id);
        Static_Data::getCardShopDetailList($id);
        $serverList = Static_Data::getOpenServerList();
        foreach ($serverList as $serverRow){
            Static_Data::getCardShopList($serverRow['id'], $cardShopInfo['shop_type']);
            Static_Data::getActivityCardShopList($serverRow['id'], $cardShopInfo['activity_id']);
        }
        Static_Data::$reset = false;
    }


    /**
     * [cardMember 卡牌球员/教练缓存]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/7/6   11:34
     */
    public static function cardMember($id){
        Static_Data::$reset = true;
        $info = Static_Data::getCardMemberInfo($id);
        M('User_Socket')->addNotify(1, Constant_Param::SOCKET_STATIC_DATA, ['card_member' => [$id => Dao('Static_CardMember')->findById($id)]]);
        Static_Data::getDiffStaticData();
        Static_Data::getDiffStaticData();
        if (!$info['type']) {
            Static_Data::getMemberPieceCardId($id);
        } else {
            Static_Data::getCoachMemberPieceCardId($id);
        }
        Static_Data::getCardByCardMemberId($id, $info['type']);
        Static_Data::$reset = false;
    }

    /**
     * [card 卡牌缓存]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/7/6   11:34
     */
    public static function card($id){
        Static_Data::$reset = true;
        $cardInfo = Static_Data::getCardInfo($id);
        if(empty($cardInfo)){
            $cardInfo = Dao('Static_Card')->findById($id);
        }
        if(!empty($cardInfo)){
            $notifyInfo = ['card' => [$id => Dao('Static_Card')->findById($id)]];
            //扑克卡牌信息
            if (!empty($cardInfo['show_quality']) && ($cardInfo['show_quality'] == Constant_Param::CARD_SHOW_QUALITY_GOLD_POKER || $cardInfo['show_quality'] == Constant_Param::CARD_SHOW_QUALITY_PLATINUM_POKER)) {
                $notifyInfo['card_poker'] = [$id => Dao('Static_CardPoker')->findById($id)];
            }
            M('User_Socket')->addNotify(1, Constant_Param::SOCKET_STATIC_DATA, $notifyInfo);

            //蓝卡
            if($cardInfo['quality'] == Constant_Param::CARD_QUALITY_SHINE){
                $shineRow = Static_Data::getCardShineInfo($id);
                M('User_Socket')->addNotify(1, Constant_Param::SOCKET_STATIC_DATA, ['card_shine' => [$id => $shineRow]]);
            }else if($cardInfo['quality'] == Constant_Param::CARD_QUALITY_IRON){
                //铁卡
                $ironRow = Static_Data::getCardIronInfo($id);
                M('User_Socket')->addNotify(1, Constant_Param::SOCKET_STATIC_DATA, ['card_iron' => [$id => $ironRow]]);
            }

            //卡册缓存
            $cardBookMemberList = Dao('Static_CardBookMember')->query('card_id = ?',array($id));
            $cardBookIds = array_column($cardBookMemberList, 'card_book_id');
            foreach ($cardBookIds as $cardBookId){
                self::cardbook($cardBookId);
            }

            Static_Data::$reset = true;
            Static_Data::getCardByCardMemberId($cardInfo['card_member_id']);
            Static_Data::getDiffStaticData();
            Static_Data::getDiffStaticData();
            Static_Data::getMemberPieceCardId($cardInfo['card_member_id']);
        }else{
            echo 'resetData card empty. card_id :'.$id;
        }

        Static_Data::$reset = false;
    }

    /**
     * [cardskin 卡牌皮肤]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/8/1   16:46
     */
    public static function cardskin($id){
        Static_Data::$reset = true;
        $cardSkinInfo = Static_Data::getCardSkin($id);
        M('User_Socket')->addNotify(1, Constant_Param::SOCKET_STATIC_DATA, ['card_skin' => [$id => Dao('Static_CardSkin')->findById($id)]]);
        Static_Data::getCardSkinList($cardSkinInfo['template_member_id']);
        Static_Data::getDiffStaticData();
        Static_Data::$reset = false;
    }

    /**
     * [dropbase 宝箱配置缓存]
     * @param $dropId
     * @Author: Lvzhaoxing
     * @Time: 2023/4/17   18:17
     * @throws Exception
     */
    public static function dropbase($dropId){
        Static_Data::$reset = true;
        $cardshopInfo = Static_Data::getDropBases($dropId);
        Static_Data::getDropInfo($dropId);
        Static_Data::$reset = false;
    }

    /**
     * [noticeLogin 登录公告缓存]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/7/4   13:25
     */
    public static function noticeLogin($id){
        Static_Data::$reset = true;
        $noticeLoginRow = Static_Data::getNoticeLoginRow($id);
        $serverList = Static_Data::getOpenServerList();
        foreach ($serverList as $serverRow){
            Static_Data::getNoticeLoginList($serverRow['id']);
        }
        Static_Data::$reset = false;
    }

    /**
     * [redeemcode 兑换码缓存]
     * @param $ids
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/7/7   11:48
     */
    public static function redeemcode($ids){
        Static_Data::$reset = true;
        foreach ($ids as $id){
            $codeRow = Static_Data::getRedeemCodeById($id);
            if (!empty($codeRow['redeem_content'])){
                Static_Data::getRedeemCodeInfo($codeRow['redeem_content']);
            }
        }
        Static_Data::$reset = false;
    }

    /**
     * [shop 商店]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/7/12   14:30
     */
    public static function shop($id){
        Static_Data::$reset = true;
        Static_Data::getShopById($id);
        $shopInfo = Dao('Static_Shop')->findById($id);
        Static_Data::getShopListByType($shopInfo['type']);
        if(!empty($shopInfo['activity_id'])){
            Static_Data::getActivityShopList($shopInfo['type'], $shopInfo['activity_id']);
        }
        Static_Data::$reset = false;
    }

    /**
     * [functions 功能开关]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/7/19   16:38
     */
    public static function functions($id){
        Static_Data::$reset = true;
        $functions = Dao('Static_Functions')->findById($id);
        M('User_Socket')->addNotify(1, Constant_Param::SOCKET_STATIC_DATA, ['functions' => [$id => $functions]]);
        Static_Data::getFunctionInfo($functions['identify']);
        Static_Data::getTypeFunctionList($functions['type']);
        Static_Data::getDiffStaticData();
        Static_Data::$reset = false;
    }

    /**
     * [cardbook 卡册]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/7/26   19:33
     */
    public static function cardbook($id){
        Static_Data::$reset = true;
        $row = Dao('Static_CardBook')->findById($id);
        Static_Data::getCardBookInfo($id);
        Static_Data::getCardBookList();
        Static_Data::getCardBookListByType($row['type']);
        Static_Data::getCardBookMemberList($row['id']);
        $cardBookMemberList = Dao('Static_CardBookMember')->query('card_book_id = ? and state = ?',array($id, 1));
        foreach ($cardBookMemberList as $info){
            Static_Data::getCardBookListByCardId($info['card_id']);
            Static_Data::getCardBookMemberInfo($info['card_book_id'], $info['card_id']);
        }
        Static_Data::$reset = false;
    }

    /**
     * [cardbooktask 卡册积分]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/7/27   19:51
     */
    public static function cardbooktask($id){
        Static_Data::$reset = true;
        $taskInfo = Dao('Static_CardBookTask')->find('id = ?' , [$id]);
        Static_Data::getCardBookTaskInfo($id);
        Static_Data::getCardBookTaskList($taskInfo['card_book_id']);
        Static_Data::$reset = false;
    }

    /**
     * [cardseason 卡牌赛季]
     * @param $id
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/7/28   14:08
     */
    public static function cardseason($id){
        Static_Data::$reset = true;
        $info = Static_Data::getCardSeasonDetail($id);
        M('User_Socket')->addNotify(1, Constant_Param::SOCKET_STATIC_DATA, ['card_season' => [$id => Dao('Static_CardSeason')->findById($id)]]);
        Static_Data::getDiffStaticData();
        Static_Data::getDiffStaticData();
        Static_Data::$reset = false;
    }

    /**
     * [firstcharge 限时首充]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/7/31   10:36
     */
    public static function firstcharge($id){
        $now = tt_time();
        Static_Data::$reset = true;
        Static_Data::getTimeLimitById($id);
        $list = Static_Data::getTimeLimitList($now);
        foreach ($list as $info){
            Static_Data::getServerRelationInfo($info['server_id'], 1, $id);
        }
        Static_Data::$reset = false;
    }

    /**
     * [teamskin 球队皮肤]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/8/1   16:46
     */
    public static function teamskin($id){
        Static_Data::$reset = true;
        Static_Data::getTeamSkinList();
        $teamSkinInfo = Static_Data::getTeamSkinInfo($id);
        M('User_Socket')->addNotify(1, Constant_Param::SOCKET_STATIC_DATA, ['team_skin' => [$id => Dao('Static_TeamSkin')->findById($id)]]);
        Static_Data::getTeamSkinDefaultListByTeamId($teamSkinInfo['team_id']);
        Static_Data::getDiffStaticData();
        Static_Data::$reset = false;
    }

    /**
     * [channel 渠道]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/8/8   11:58
     */
    public static function channel($id){
        return false;
    }

    /**
     * [rollMessage 概率公示]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/9/19   16:09
     */
    public static function rollMessage($id){
        Static_Data::$reset = true;
        Static_Data::getRollMessageList();
        Static_Data::$reset = false;
    }

    /**
     * [wheel 转盘]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/9/26   14:05
     */
    public static function wheel($id){
        Static_Data::$reset = true;
        $row = Static_Data::getWheelById($id);
        Static_Data::getWheelByActivityId($row['activity_id']);
        $list = Static_Data::getWheelDetailList($id);
        foreach ($list as $info){
            Static_Data::getWheelDetailById($info['id']);
        }
        Static_Data::$reset = false;
    }

    /**
     * [paygear 每日特惠]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/10/8   17:50
     */
    public static function paygear($id){
        Static_Data::$reset = true;
        $row = Static_Data::getActivityPayGearDetailInfo($id);
        Static_Data::getActivityPayGearDetailList($row['activity_id']);
        Static_Data::$reset = false;
    }

    /**
     * [monthsign 月签到]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/10/9   10:52
     */
    public static function monthsign($id){
        Static_Data::$reset = true;
        Static_Data::getMonthSignDetail($id);
        $row = Dao('Static_ActivityMonthSign')->find('id=?', [$id]);
        Static_Data::getMonthSignList($row['activity_id'], $row['type']);
        Static_Data::$reset = false;
    }

    /**
     * [server 滚服]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/10/13   14:58
     */
    public static function server($id){
        Static_Data::$reset = true;
        $server = Static_Data::getServerInfo($id);
        if ($server['state'] == 2) {
            Static_Data::getLatestServerByOldId($id);
        }
        //服务器分组
        $list = Dao('Static_Cross_ServerGroup')->query('', array(), 'id');
        foreach ($list as $row) {
            Static_Data::getServerGroupInfo($row['id']);
        }
        Static_Data::$reset = false;
    }

    /**
     * 被合服区也受到影响
     * @param $id
     * @return void
     * @throws Exception
     */
    public static function oldServer($id) {
        Static_Data::$reset = true;
        $toIds = [$id];
        while ($toIds) {
            $oldList = Dao('Static_Cross_Server')->query('toid in ('.implode(',', $toIds).')', [], 'id');
            $toIds = [];
            if ($oldList) {
                $toIds = array_column($oldList, 'id');
                foreach ($toIds as $oldId) {
                    $server = Static_Data::getServerInfo($oldId);
                    if ($server['state'] == 2) {
                        Static_Data::getLatestServerByOldId($id);
                    }
                }
            }
        }
        Static_Data::$reset = false;
    }

    /**
     * 服务器列表
     */
    public static function serverList() {
        Static_Data::$reset = true;
        Static_Data::getAllServerList(0);
        Static_Data::getAllServerList(1);
        Static_Data::getServerList();
        Static_Data::getServerSelectList();
        Static_Data::$reset = false;
    }

    /**
     * [servermerge 合服]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/10/24   14:04
     */
    public static function servermerge($id){
        $list = Dao('Static_Cross_Server')->query('toid = ? and state = ?', [$id, 1], 'id');
        if ($list) {
            $fromServerIds = array_column($list, 'id');
            M('Merge_Player')->mergeExec($fromServerIds, $id);
            Redis()->commitMulti();
        }
    }

    /**
     * 经典时刻活动
     * @param $momentId
     */
    public static function activityMoment($momentId) {
        Static_Data::$reset = true;
        Static_Data::getActivityMomentInfo($momentId);
        $stageList = Static_Data::getActivityMomentStageList($momentId);
        foreach ($stageList as $stageId => $stageInfo) {
            $stageActionList = Static_Data::getActivityMomentStageActionList($momentId, $stageId);
            foreach ($stageActionList as $stageActionInfo) {
                Static_Data::getActivityMomentStageActionInfo($stageActionInfo['id']);
            }
        }

        foreach (array(1, 2, 3) as $type) {
            $list = Static_Data::getActivityMomentRewardList($momentId, $type);
            foreach ($list as $row) {
                Static_Data::getActivityMomentRewardInfo($row['id']);
            }
        }
        Static_Data::$reset = false;
    }

    /**
     * [chains 连锁礼包]
     * @Author: Lvzhaoxing
     * @Time: 2023/11/7   17:13
     */
    public static function chains($id){
        Static_Data::$reset = true;
        $row = Static_Data::getActivityGiftChain($id);
        Static_Data::getActivityGiftChainList($row['activity_id']);
        Static_Data::$reset = false;
    }

    /**
     * [jiugongge 九宫格]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/11/8   14:27
     */
    public static function jiugongge($id){
        Static_Data::$reset = true;
        $row = Dao('Static_ActivityJiugongge')->findById($id);
        Static_Data::getJiuGongGeDetail($row['activity_id']);
        Static_Data::$reset = false;
    }

    /**
     * [giftlimit 限时礼包]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/11/8   16:33
     */
    public static function giftlimit($id){
        Static_Data::$reset = true;
        $serverList = Static_Data::getServerList();
        $activityTypeList = [];
        foreach ($serverList as $serverRow) {
            $row = Static_Data::getActivityGiftTimeLimitInfo($serverRow['id'], $id);
            $activityTypeList[$row['activity_id']][$row['type']] = $row['type'];
        }
        foreach ($activityTypeList as $activityId => $typeList) {
            Static_Data::getActivityGiftTimeTypeList($activityId);
            foreach ($typeList as $type) {
                Static_Data::getActivityGiftTimeLimitList($activityId, $type);
            }
        }
        Static_Data::$reset = false;
    }

    /**
     * [monopoly 强手棋]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/11/17   14:26
     */
    public static function monopoly($id){
        Static_Data::$reset = true;
        $row = Dao('Static_ActivityMonopoly')->findById($id);
        Static_Data::getMonopolyInfo($row['activity_id']);
        $list = Static_Data::getMonopolyDetailList($id);
        foreach ($list as $detailId=>$v){
            Static_Data::getMonopolyDetailInfo($detailId);
            Static_Data::getMonopolyDetailLevelList($detailId);
            //强手棋实事件列表
            $monopolyEventList = Static_Data::getMonopolyEventWeightList();
            foreach ($monopolyEventList as $eventId => $weight) {
                Static_Data::getMonopolyEventInfo($eventId);
            }
        }
        Static_Data::$reset = false;
    }

    /**
     * [moment 巨星时刻缓存]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/11/17   18:25
     */
    public static function moment($id){
        Static_Data::$reset = true;
        Static_Data::getActivityMomentInfo($id);
        for($i=1; $i<=2; $i++){
            $list = Static_Data::getActivityMomentRewardList($id, $i);
            foreach ($list as $row){
                Static_Data::getActivityMomentRewardInfo($row['id']);
            }
        }
        Static_Data::$reset = false;
    }

    /**
     * [moment 巨星时刻阶段缓存]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/11/17   18:25
     */
    public static function momentStage($id){
        Static_Data::$reset = true;
        $row = Dao('Static_ActivityMomentStage')->findById($id);
        $list = Static_Data::getActivityMomentStageList($row['moment_id']);
        foreach ($list as $info){
            $listA = Static_Data::getActivityMomentStageActionList($info['moment_id'], $info['stage']);
            foreach($listA as $infoA){
                Static_Data::getActivityMomentStageActionInfo($infoA['id']);
            }
        }
        Static_Data::$reset = false;
    }

    /**
     * [teamdefensedrop 球队保卫掉落缓存]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/12/8   17:27
     */
    public static function teamdefensedrop($id){
        Static_Data::$reset = true;
        $row = Static_Data::getTeamDefenseDropInfo($id);
        Static_Data::getTeamDefenseDropList($row['activity_id']);
        Static_Data::$reset = false;
    }

    /**
     * [teamdefenseitem 球队保卫宝箱缓存]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/12/11   11:04
     */
    public static function teamdefenseitem($id){
        Static_Data::$reset = true;
        $row = Dao('Static_ActivityTeamdefenseItem')->findById($id);
        Static_Data::getTeamDefenseItemList($row['activity_id']);
        Static_Data::$reset = false;
    }

    /**
     * [teamdefenselevel 球队保卫等级缓存]
     * @param $id
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/12/11   13:25
     */
    public static function teamdefenselevel($id){
        Static_Data::$reset = true;
        $row = Static_Data::getTeamDefenseLevelInfo($id);
        Static_Data::getTeamDefenseMaxLevel($row['pos']);
        Static_Data::getTeamDefenseMinLevel($row['pos']);
        Static_Data::getTeamDefenseLevelList();
        Static_Data::$reset = false;
    }

    /**
     * [teamdefensestage 球队保卫关卡缓存]
     * @param $id
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/12/11   13:25
     */
    public static function teamdefensestage($id){
        Static_Data::$reset = true;
        $row = Static_Data::getTeamDefenseStageInfo($id);
        Static_Data::getTeamDefenseStageAbilityList();
        Static_Data::getTeamDefenseStageList();
        Static_Data::getTeamDefenseStageLevelList();
        Static_Data::$reset = false;
    }

    /**
     * [teamdefensestagereward 球队保卫关卡奖励缓存]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/12/8   17:27
     */
    public static function teamdefensestagereward($id){
        Static_Data::$reset = true;
        $row = Dao("Static_ActivityTeamDefenseStageReward")->findById($id);
        Static_Data::getTeamDefenseStageRewardList($row['activity_id']);
        Static_Data::$reset = false;
    }

    /**
     * [fantasyroom 范特西房间]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/12/14   10:55
     */
    public static function fantasyroom($id, $state){
        Static_Data::$reset = true;
        Static_CrossData::getFantasyRoomInfo($id);
        $row = Dao('Static_Cross_FantasyRoom')->findById($id);
        Static_CrossData::getFantasyRoomTeamIndexInfo($row['team_index_id']);
        if($state == 0){
            Static_CrossResetData::fantasyCloseRoom($id);
        }
        Static_Data::$reset = false;
    }

    /**
     * [fantasyreward 范特西奖励]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2023/12/15   18:22
     */
    public static function fantasyreward($id){
        Static_Data::$reset = true;
        Static_CrossData::getFantasyRewardInfo($id);
        Static_Data::$reset = false;
    }

    /**
     * [christmas 圣诞大战]
     * @param $id
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/1/3   11:07
     */
    public static function christmas($id){
        Static_Data::$reset = true;
        $serverList = Static_Data::getServerList();
        $activityIds = array();
        foreach ($serverList as $serverRow) {
            $row = Static_Data::getActivityChristmasInfo($serverRow['id'], $id);
            if(!empty($row['activity_id'])){
                $activityIds[$row['activity_id']] = $row['activity_id'];
            }
        }
        foreach ($activityIds as $activityId){
            Static_Data::getActivityChristmasList($activityId);
            Static_Data::getActivityChristmasNpcList($activityId);
        }
        Static_Data::$reset = false;
    }

    /**
     * [christmaspointsreward 圣诞大战奖励积分]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2024/1/4   14:36
     */
    public static function christmaspointsreward($id){
        Static_Data::$reset = true;
        $row = Static_Data::getActivityChristmasPointsRewardInfo($id);
        Static_Data::getActivityChristmasPointsRewardList($row['npc_id'], $row['type'], $row['period']);
        Static_Data::$reset = false;
    }

    /**
     * [gather 指定卡牌收集活动]
     * @param $id
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/1/4   15:45
     */
    public static function gather($id){
        Static_Data::$reset = true;
        $row = Dao('Static_ActivityGather')->findById($id);
        Static_Data::getActivityGather($row['activity_id']);
        Static_Data::$reset = false;
    }

    /**
     * [gather 指定卡牌收集活动奖励]
     * @param $id
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/1/4   15:45
     */
    public static function gatherreward($id){
        Static_Data::$reset = true;
        $row = Dao('Static_ActivityGatherReward')->findById($id);
        Static_Data::getActivityGatherReward($row['activity_id']);
        Static_Data::getActivityGatherRewardInfo($row['id']);
        Static_Data::$reset = false;
    }

    /**
     * [stage 活动关卡]
     * @param $id
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/1/12   18:01
     */
    public static function stage($id){
        Static_Data::$reset = true;
        $row = Static_Data::getActivityStageInfo($id);
        $list = Static_Data::getActivityStageRewardExtraList($id);
        foreach ($list as $extraRow){
            Static_Data::getActivityStageRewardExtraInfo($extraRow['id']);
        }
        Static_Data::getActivityStageList($row['activity_id']);
        Static_Data::getActivityStageListForType($row['activity_id'], $row['type']);
        Static_Data::$reset = false;
    }

    /**
     * [stagetask 活动关卡任务]
     * @param $id
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/1/12   18:01
     */
    public static function stagetask($id){
        Static_Data::$reset = true;
        $row = Static_Data::getActivityStageTaskInfo($id);
        Static_Data::getActivityStageTaskList($row['activity_id']);
        Static_Data::$reset = false;
    }


    /**
     * [stagelevelreward 活动关卡活跃等级]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2024/1/26   11:40
     */
    public static function stagelevelreward($id){
        Static_Data::$reset = true;
        $row = Static_Data::getActivityStageLevelRewardInfo($id);
        Static_Data::getActivityStageLevelRewardList($row['activity_id']);
        Static_Data::$reset = false;
    }

    /**
     * [gachapon 扭蛋机]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2024/1/24   14:42
     */
    public static function gachapon($id){
        Static_Data::$reset = true;
        $row = Static_Data::getGachapon($id);
        Static_Data::getGachaponDefault($row['activity_id']);
        Static_Data::getGachaponList($row['activity_id']);
        $list = Static_Data::getGachaponRewardList($id);
        foreach ($list as $info){
            Static_Data::getGachaponReward($info['gachapon_id'], $info['num']);
        }
        $list = Dao('Static_GachaponWeight')->query('gachapon_id=? and state=?', [$id, 1]);
        foreach ($list as $info){
            Static_Data::getGachaponWeight($info['gachapon_id'], $info['num']);
        }
        Static_Data::$reset = false;
    }

    /**
     * [amassfortunes 招财进宝]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2024/1/25   18:03
     */
    public static function amassfortunes($id){
        Static_Data::$reset = true;
        $row = Dao('Static_ActivityAmassFortunes')->findById($id);
        Static_Data::getActivityAmassFortunesList($row['activity_id']);
        Static_Data::getActivityAmassFortunes($row['activity_id'], $row['buy_type'], $row['buy_num']);
        Static_Data::$reset = false;
    }

    /**
     * [collectfont 集字活动]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2024/1/31   13:55
     */
    public static function collectfont($id){
        Static_Data::$reset = true;
        $row = Static_Data::getActivityCollectFontInfo($id);
        Static_Data::getActivityCollectFontList($row['activity_id']);
        Static_Data::$reset = false;
    }

    /**
     * [blindbox 盲盒活动]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2024/2/6   11:59
     */
    public static function blindbox($id){
        Static_Data::$reset = true;
        $row = Dao('Static_ActivityBlindBox')->findById($id);
        Static_Data::getActivityBlindBox($id);
        Static_Data::getActivityBlindBoxList($row['activity_id']);
        $detailList = Static_Data::getActivityBlindBoxDetailList($id);
        foreach ($detailList as $detailRow){
            Static_Data::getActivityBlindBoxDetail($detailRow['id']);
        }
        Static_Data::getBlindBoxDetailMaxLevel($id);
        foreach ([1,2] as $type){
            $rewardList = Static_Data::getActivityBlindBoxRewardList($id, $type);
            foreach ($rewardList as $rewardRow){
                Static_Data::getActivityBlindBoxReward($rewardRow['id']);
            }
        }
        Static_Data::$reset = false;
    }

    /**
     * [shooting 投篮训练营]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2024/4/1   13:32
     */
    public static function shooting($id){
        Static_Data::$reset = true;
        $row = Dao('Static_ActivityShootingTraining')->findById($id);
        Static_Data::getShootingTrainingLevelList($row['activity_id']);
        Static_Data::getShootingTrainingMaxLevel($row['activity_id']);
        $list = Dao('Static_ActivityShootingTraining')->query('activity_id=?', [$row['activity_id']]);
        foreach ($list as $shootingRow){
            Static_Data::getShootingTrainingLevelInfo($row['activity_id'], $shootingRow['level']);
        }
        Static_Data::$reset = false;
    }

    /**
     * [title 称号]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2024/4/8   12:04
     */
    public static function title($id){
        Static_Data::$reset = true;
        Static_Data::getTitleList();
        $titleRow = Static_Data::getTitleInfo($id);
        Static_Data::getTitleByTypeList($titleRow['type']);
        M('User_Socket')->addNotify(1, Constant_Param::SOCKET_STATIC_DATA, ['title' => [$id => Dao('Static_Title')->findById($id)]]);
        Static_Data::getDiffStaticData();
        Static_Data::$reset = false;
    }

    /**
     * [rankReward 排名奖励]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2024/4/16   17:52
     */
    public static function rankReward($id){
        Static_Data::$reset = true;
        $rankRewardRow = Dao('Static_RankReward')->findById($id);
        Static_Data::getRankRewardList($rankRewardRow['type'], $rankRewardRow['sub_type']);
        Static_Data::$reset = false;
    }

    /**
     * [bossachievement 活动BOSS成就]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2024/4/25   16:33
     */
    public static function bossachievement($id){
        Static_Data::$reset = true;
        $row = Static_Data::getActivityBossAchievement($id);
        Static_Data::activityBossAchievementList($row['activity_id'], $row['type']);
        Static_Data::$reset = false;
    }

    /**
     * [stadiumFloor 球馆地板]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2024/5/9   16:10
     */
    public static function stadiumFloor($id){
        Static_Data::$reset = true;
        $row = Static_Data::getStadiumFloor($id);
        Static_Data::getStadiumFloorList($row['type']);
        Static_Data::getStadiumFloorByTeamId($row['type'], $row['team_id']);
        Static_Data::$reset = false;
    }


    /**
     * [stadiumFloorAchievement 球馆地板成就]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2024/5/9   17:55
     */
    public static function stadiumFloorAchievement($id){
        Static_Data::$reset = true;
        $row = Static_Data::getStadiumFloorAchievement($id);
        Static_Data::getStadiumFloorAchievementList();
        Static_Data::$reset = false;
    }

    /**
     * [activityDollReward 抓抓乐缓存]
     * @param $id
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/6/26   15:17
     */
    public static function activityDollReward($id){
        Static_Data::$reset = true;
        $row = Static_Data::getActivityDollRewardInfo($id);
        Static_Data::getActivityDollRewardList($row['activity_id']);
        Static_Data::$reset = false;
    }

    /**
     * [activityEggReward 砸金蛋缓存]
     * @param $id
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/6/26   15:17
     */
    public static function activityEggReward($id){
        Static_Data::$reset = true;
        $row = Static_Data::getActivityEggRewardInfo($id);
        Static_Data::getActivityEggRewardList($row['activity_id']);
        Static_Data::$reset = false;
    }

    /**
     * [cardNickname 卡牌昵称]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2024/6/26   19:40
     */
    public static function cardNickname($id){
        Static_Data::$reset = true;
        Static_Data::getCardNickname($id);
        M('User_Socket')->addNotify(1, Constant_Param::SOCKET_STATIC_DATA, ['card_nickname' => [$id => Dao('Static_CardNickname')->findById($id)]]);
        Static_Data::getDiffStaticData();
        Static_Data::$reset = false;
    }


    /**
     * 跨服重置缓存
     * @return void
     */
    public static function resetCache() {
        $keys = Static_Data::getResetKey();
        $crossKeys = Static_CrossData::getResetKey();
        Redis('Queue')->updateStaticCacheKey($keys, $crossKeys);
        Redis()->commitMulti();
        Static_Data::emptyKey();
        Static_CrossData::emptyKey();
    }

    /**
     * 扑克牌活动重置缓存
     * @param $activityId
     * @param $round
     * @throws Exception
     */
    public static function activityPoker($activityId, $round){
        Static_Data::$reset = true;
        $pokerRounds = Static_Data::getActivityPokerRoundList($activityId);
        if($pokerRounds){
            foreach ($pokerRounds as $pokerRound){
                Static_Data::getActivityPokerRound($activityId, $pokerRound);
                Static_Data::getActivityPokerRoundCards($activityId, $pokerRound);
            }
        }
        $pokerCards = Static_Data::getActivityPokerCards($activityId);
        if(!empty($pokerCards["cards"])){
            $pokerCardList = array_keys($pokerCards["cards"]);
            foreach ($pokerCardList as $pokerCardId){
                self::card($pokerCardId);
            }
        }
        if(!empty($pokerCards["audition_cards"])){
            $auditionCardList = array_keys($pokerCards["audition_cards"]);
            foreach ($auditionCardList as $auditionCardId){
                self::card($auditionCardId);
            }
        }
        $pokerCollects = Static_Data::getActivityPokerCollectList($activityId);
        if($pokerCollects){
            foreach ($pokerCollects as $pokerCollectId){
                Static_Data::getActivityPokerCollectById($pokerCollectId);
            }
        }
        Static_Data::$reset = false;
    }

    /**
     * [resourceScoreAchievement 活动成就]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2024/7/9   14:53
     */
    public static function resourceScoreAchievement($id){
        Static_Data::$reset = true;
        $row = Static_Data::getResourceScoreAchievement($id);
        Static_Data::getResourceScoreAchievementList($row['activity_id']);
        Static_Data::$reset = false;
    }

    /**
     * [coachcard 教练卡牌]
     * @param $id
     * @throws Exception
     * @Time: 2024/7/11   13:46
     */
    public static function coachcard($id){
        Static_Data::$reset = true;
        $cardInfo = Static_Data::getCoachCardInfo($id);
        if(empty($cardInfo)){
            $cardInfo = Dao('Static_CoachCard')->findById($id);
        }
        if(!empty($cardInfo)){
            $notifyInfo = ['coach_card' => [$id => Dao('Static_CoachCard')->findById($id)]];
            M('User_Socket')->addNotify(1, Constant_Param::SOCKET_STATIC_DATA, $notifyInfo);
        }

        //卡册缓存
        $cardBookMemberList = Dao('Static_CoachCardBookMember')->query('card_id = ?',array($id));
        $cardBookIds = array_column($cardBookMemberList, 'card_book_id');
        foreach ($cardBookIds as $cardBookId){
            self::coachcardbook($cardBookId);
        }
        Static_Data::$reset = true;
        Static_Data::getCoachCardByCardMemberId($cardInfo['card_member_id']);
        Static_Data::getDiffStaticData();
        Static_Data::getCoachMemberPieceCardId($cardInfo['card_member_id']);
        Static_Data::getCardByCardMemberId($cardInfo['card_member_id'], Constant_Param::COACH_CARD_TYPE);
        Static_Data::$reset = false;
    }

    /**
     * [coachcardbook 教练卡册]
     * @param $id
     * @throws Exception
     * @Time: 2024/7/11   13:50
     */
    public static function coachcardbook($id){
        Static_Data::$reset = true;
        $row = Dao('Static_CoachCardBook')->findById($id);
        Static_Data::getCoachCardBookInfo($id);
        Static_Data::getCoachCardBookList();
        Static_Data::getCoachCardBookListByType($row['type']);
        Static_Data::getCoachCardBookMemberList($row['id']);
        $cardBookMemberList = Dao('Static_CoachCardBookMember')->query('card_book_id = ? and state = ?',array($id, 1));
        foreach ($cardBookMemberList as $info){
            Static_Data::getCoachCardBookListByCardId($info['card_id']);
            Static_Data::getCoachCardBookMemberInfo($info['card_book_id'], $info['card_id']);
        }
        Static_Data::$reset = false;
    }

    /**
     * [coachcardbooktask 教练卡册积分]
     * @param $id
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/7/11   13:52
     */
    public static function coachcardbooktask($id){
        Static_Data::$reset = true;
        $taskInfo = Dao('Static_CoachCardBookTask')->find('id = ?' , [$id]);
        Static_Data::getCoachCardBookTaskInfo($id);
        Static_Data::getCoachCardBookTaskList($taskInfo['card_book_id']);
        Static_Data::$reset = false;
    }

    /**
     * [gathercardreward 收集指定卡牌奖励]
     * @param $id
     * @throws Exception
     * @Time: 2024/7/17   17:47
     */
    public static function gathercardreward($id){
        Static_Data::$reset = true;
        $row = Dao('Static_ActivityGatherCardReward')->findById($id);
        Static_Data::getActivityGatherCardReward($id);
        foreach(array(Constant_Param::COMMON_CARD_TYPE, Constant_Param::COACH_CARD_TYPE) as $cardType) {
            Static_Data::getActivityGatherCardRewardList($row['activity_id'], $cardType);
        }
        Static_Data::$reset = false;
    }


    /**
     * [gathercardunionreward 收集指定多卡奖励]
     * @param $id
     * @throws Exception
     * @Time: 2024/7/17   17:47
     */
    public static function gathercardunionreward($id){
        Static_Data::$reset = true;
        $row = Dao('Static_ActivityGatherCardUnionReward')->findById($id);
        Static_Data::getActivityGatherCardUnionRewardInfo($id);
        Static_Data::getActivityGatherCardUnionRewardList($row['activity_id']);
        Static_Data::$reset = false;
    }

    /**
     * [coachcardshop 教练卡包商城缓存]
     * @param $id
     * @Time: 2023/3/17   18:05
     */
    public static function coachcardshop($id){
        Static_Data::$reset = true;
        $cardShopInfo = Static_Data::getCoachCardShop($id);
        Static_Data::getCoachCardShopDetailList($id);
        $serverList = Static_Data::getOpenServerList();
        foreach ($serverList as $serverRow){
            Static_Data::getCoachCardShopList($serverRow['id'], $cardShopInfo['shop_type']);
            Static_Data::getCoachActivityCardShopList($serverRow['id'], $cardShopInfo['activity_id']);
        }
        Static_Data::$reset = false;
    }

    /**
     * [activityablityscore 传奇3V3]
     * @param $id
     * @Time: 2024/9/3   15:55
     */
    public static function activityablityscore($id){
        Static_Data::$reset = true;
        Static_Data::getActivityAbilityScoreList();
        Static_Data::$reset = false;
    }

    /**
     * [deadlineSeason 限时联赛]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2024/9/10   11:03
     */
    public static function deadlineSeason($id){
        Static_Data::$reset = true;
        $row = Static_Data::getDeadLineSeasonInfo($id);
        Static_Data::getPeriodDeadLineSeasonList($row['period']);
        Static_Data::getDeadLineSeasonTypeList();
        Static_Data::$reset = false;
    }

    /**
     * [seasonReward 赛季奖励模板]
     * @param $id
     * @Author: Lvzhaoxing
     * @Time: 2024/9/10   11:03
     */
    public static function seasonReward($id){
        Static_Data::$reset = true;
        $row = Static_Data::getSeasonRewardInfo($id);
        Static_Data::getSeasonRewardList($row['season_level'], $row['reward_type'], $row['season_type']);
        Static_Data::getDeadLineSeasonNpcTmps();
        Static_Data::$reset = false;
    }

    /**
     * [seasonNpc 赛季NPC模板]
     * @param $id
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/9/11   16:19
     */
    public static function seasonNpc($id){
        Static_Data::$reset = true;
        $row = Dao('Static_SeasonNpc')->findById($id);
        Static_Data::getSeasonNpcInfo($row['season_level'], $row['team_id'], $row['season_type']);
        Static_Data::getSeasonNpcList($row['season_level'], $row['season_type']);
        Static_Data::$reset = false;
    }

    /**
     * [pumping 欧气抽]
     * @param $id
     * @Time: 2024/10/28   10:49
     */
    public static function pumping($id){
        Static_Data::$reset = true;
        $row = Dao('Static_ActivityPumping')->findById($id);
        Static_Data::getActivityPumpingList($row['activity_id']);
        Static_Data::$reset = false;
    }

    /**
     * [activityGiftOptional 自选礼包活动]
     * @param $id
     * @Time: 2025/2/13   15:30
     */
    public static function activityGiftOptional($id){
        Static_Data::$reset = true;
        if(!is_array($id)){
            $id = [$id];
        }
        foreach ($id as $value){
            $row = Static_Data::getActivityGiftOptionalInfo($value);
            //自选礼包活动
            Static_Data::getActivityGiftOptionalList($row['activity_id']);
        }
        Static_Data::$reset = false;
    }






















    /**
     * [initActivity 初始化活动]
     * @param $activityList
     * @param $serverId
     * @param $activityIdList
     * @param $serverTypeList
     * @param $pidList
     * @Time: 2024/7/2   16:30
     */
    public static function initActivity($activityList, $serverId, &$activityIdList, &$serverTypeList, &$pidList){
        foreach ($activityList as $item) {
            $activityIdList[$item['id']] = $item['id'];
            //月签到活动
            if($item['type'] == Constant_Param::ACTIVITY_TYPE_MONTH_SIGN){
                Static_Data::getMonthSignList($item['id'], Model_User_MonthSign::MONTH_SING_DAY_TYPE);
                Static_Data::getMonthSignList($item['id'], Model_User_MonthSign::MONTH_SING_ACCRUE_TYPE);
                $monthSignList = Dao('Static_ActivityMonthSign')->query('activity_id=?', [$item['id']], 'id');
                if($monthSignList){
                    foreach ($monthSignList as $monthSign){
                        Static_Data::getMonthSignDetail($monthSign['id']);
                    }
                }
            }else if($item['type'] == Constant_Param::ACTIVITY_TYPE_WHEEL || $item['type'] == Constant_Param::ACTIVITY_TYPE_TRAIN ){
                $openTrainList = Static_Data::getOpenServerTypeActivityList(Constant_Param::ACTIVITY_TYPE_TRAIN);
                if($openTrainList){
                    foreach ($openTrainList as $openRow){
                        $activityIdList[$openRow['id']] = $openRow['id'];
                        Static_Data::getWheelByActivityId($openRow['id']);
                    }
                }
                //特训转盘活动
                $wheelInfo = Static_Data::getWheelByActivityId($item['id']);
                if(!empty($wheelInfo['id'])){
                    Static_Data::getWheelById($wheelInfo['id']);
                    $wheelDetailList = Static_Data::getWheelDetailList($wheelInfo['id']);
                    if(!empty($wheelDetailList)){
                        foreach ($wheelDetailList as $wheelDetail){
                            Static_Data::getWheelDetailById($wheelDetail['id']);
                        }
                    }
                }
                $detailList = Static_Data::activityAchievementProgressList($item['id']);
                if($detailList){
                    foreach ($detailList as $progress=>$ids) {
                        foreach ($ids as $id) {
                            Static_Data::activityAchievementProgressById($id);
                        }
                    }
                }
            }else if($item['type'] == Constant_Param::ACTIVITY_TYPE_TEAM_INSPIRE){
                //球队激励活动
                $itemArgs = json_decode($item['arg'], true);
                foreach ($itemArgs as $progress=>$pInfo) {
                    $conditions = Static_Data::getActivityInspireList($item['id'], $progress);
                    if (!empty($conditions)) {
                        foreach ($conditions as $condition) {
                            Static_Data::getActivityInspire($item['id'], $condition);
                        }
                    }
                }
                Static_Data::getActivityInspireList($item['id'], 0);
            }else if($item['type'] == Constant_Param::ACTIVITY_TYPE_GIFT_CHAIN){
                //连锁礼包
                $giftChainsList = Static_Data::getActivityGiftChainList($item['id']);
                if(!empty($giftChainsList)){
                    foreach ($giftChainsList as $giftChainId){
                        Static_Data::getActivityGiftChain($giftChainId);
                    }
                }
            } else if($item['type'] == Constant_Param::ACTIVITY_TYPE_MONOPOLY) {
                //强手棋详情
                $monopolyInfo = Static_Data::getMonopolyInfo($item['id']);
                if(empty($monopolyInfo['id'])){
                    continue;
                }
                //强手棋详情列表
                $monopolyDetailList = Static_Data::getMonopolyDetailList($monopolyInfo['id']);
                foreach ($monopolyDetailList as $detailId => $weight) {
                    //强手棋列表详情
                    Static_Data::getMonopolyDetailInfo($detailId);
                    //强手棋等级列表
                    Static_Data::getMonopolyDetailLevelList($detailId);
                }

                //强手棋实事件列表
                $monopolyEventList = Static_Data::getMonopolyEventWeightList();
                foreach ($monopolyEventList as $eventId => $weight) {
                    Static_Data::getMonopolyEventInfo($eventId);
                }

                //目标奖励
                $list = Static_Data::getPointsRewardList(Constant_Param::ACTIVITY_MONOPOLY_POINTS_TYPE, $monopolyInfo['activity_id']);
                if(!empty($list)) {
                    foreach ($list as $pointsRewardId) {
                        Static_Data::getPointsRewardInfo($pointsRewardId);
                    }
                }
            }else if($item['type'] == Constant_Param::ACTIVITY_TYPE_GIFT_TIME_LIMIT){
                //获取限时礼包类别列表
                $giftTimeLimitTypeList = Static_Data::getActivityGiftTimeTypeList($item['id']);
                if (!empty($giftTimeLimitTypeList)){
                    foreach ($giftTimeLimitTypeList as $row){
                        //限时礼包
                        $giftTimeLimitList = Static_Data::getActivityGiftTimeLimitList($item['id'], $row['type']);
                        if(!empty($giftTimeLimitList)){
                            foreach ($giftTimeLimitList as $giftTimeLimitRow){
                                Static_Data::getActivityGiftTimeLimitInfo($serverId, $giftTimeLimitRow['id']);
                            }
                        }
                    }
                }
                //礼包活动关联的活动
                if(!empty($item['arg'])){
                    $activityGiftArg = json_decode($item['arg'], true);
                    if(!empty($activityGiftArg['type_list'])){
                        foreach ($activityGiftArg['type_list'] as $type=>$giftTypeActivityIds){
                            foreach ($giftTypeActivityIds as $giftTypeActivityId){
                                $giftTypeActivity = Static_Data::getServerActivityInfo($serverId, $giftTypeActivityId);
                                if(!empty($giftTypeActivity['type']) && $giftTypeActivity['type'] == Constant_Param::ACTIVITY_TYPE_TRAIN){
                                    Static_Data::getWheelByActivityId($giftTypeActivityId);
                                }
                            }
                        }
                    }
                }

            }else if($item['type'] == Constant_Param::ACTIVITY_TYPE_JIU_GONG_GE){
                //九宫格活动
                Static_Data::getJiuGongGeDetail($item['id']);
            }else if($item['type'] == Constant_Param::ACTIVITY_TYPE_BOSS){
                //活动boss
                $itemArgs = json_decode($item['arg'], true);
                if(!empty($itemArgs['template'])){
                    Static_Data::getActivityBossList($itemArgs['template']);
                }
                Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_ACTIVITY_BOSS_SCORE, $item['id']);
                Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_ACTIVITY_BOSS_SCORE_EXTRA, $item['id']);
                $bossAchTypeList = array();
                $bossAchList = Dao('Static_ActivityBossAchievement')->query('activity_id =? and state =? ', array($item['id'], 1) , 'id, type');
                if(!empty($bossAchList)){
                    foreach ($bossAchList as $bossAch){
                        Static_Data::getActivityBossAchievement($bossAch['id']);
                        if(!isset($bossAchTypeList[$bossAch['type']])){
                            $bossAchTypeList[$bossAch['type']] = $bossAch['type'];
                            Static_Data::activityBossAchievementList($item['id'], $bossAch['type']);
                        }
                    }
                }
            } else if($item['type'] == Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE) {
                //球队保卫
                Static_Data::getTeamDefenseItemList($item['id']);
                //挂机奖励掉落
                $hookDropList = Static_Data::getTeamDefenseDropList($item['id']);
                if(!empty($hookDropList)) {
                    foreach ($hookDropList as $hookDropId => $weight) {
                        Static_Data::getTeamDefenseDropInfo($hookDropId);
                    }
                }
                //关卡胜利奖励
                Static_Data::getTeamDefenseStageRewardList($item['id']);
            }else if($item['type'] == Constant_Param::ACTIVITY_STAGE) {
                //活动闯关
                $activityStageList = Static_Data::getActivityStageList($item['id']);
                if (!empty($activityStageList)){
                    $types = array();
                    foreach ($activityStageList as $activityStageRow) {
                        $stageInfo = Static_Data::getActivityStageInfo($activityStageRow['id']);
                        $types[$stageInfo['type']] = $stageInfo['type'];
                        $activityStageRewardExtraList = Static_Data::getActivityStageRewardExtraList($activityStageRow['id']);
                        if (!empty($activityStageRewardExtraList)){
                            foreach ($activityStageRewardExtraList as $activityStageRewardExtraRow){
                                Static_Data::getActivityStageRewardExtraInfo($activityStageRewardExtraRow['id']);
                            }
                        }
                    }
                    if(!empty($types)) {
                        foreach ($types as $type){
                            Static_Data::getActivityStageListForType($item['id'], $type);
                        }
                    }
                }



                //获取活动关卡任务列表
                $activityStageTaskList = Static_Data::getActivityStageTaskList($item['id']);
                if (!empty($activityStageTaskList)){
                    foreach ($activityStageTaskList as $activityStageTaskRow){
                        //获取活动关卡任务信息
                        Static_Data::getActivityStageTaskInfo($activityStageTaskRow['id']);
                    }
                }

                //等级奖励
                $activityStageLevelRewardList = Static_Data::getActivityStageLevelRewardList($item['id']);
                foreach ($activityStageLevelRewardList as $levelRewardId) {
                    Static_Data::getActivityStageLevelRewardInfo($levelRewardId);
                }
            } else if($item['type'] == Constant_Param::ACTIVITY_GATHER) {
                //收集条件
                Static_Data::getActivityGather($item['id']);

                //收集活动奖励列表
                $activityGatherRewardList = Static_Data::getActivityGatherReward($item['id']);
                if (!empty($activityGatherRewardList)){
                    foreach ($activityGatherRewardList as $gatherRewardId => $gatherRewardRow){
                        Static_Data::getActivityGatherRewardInfo($gatherRewardId);
                    }
                }

                //获取单张卡牌收集数量列表
                foreach (array(Constant_Param::COMMON_CARD_TYPE, Constant_Param::COACH_CARD_TYPE) as $cardType) {
                    $cardRewardList = Static_Data::getActivityGatherCardRewardList($item['id'], $cardType);
                    if(!empty($cardRewardList)) {
                        foreach ($cardRewardList as $cardId => $cardRewardIds) {
                            foreach ($cardRewardIds as $cardRewardId) {
                                Static_Data::getActivityGatherCardReward($cardRewardId);
                            }
                        }
                    }
                }

                //组合收集奖励
                $cardUnionRewardList = Static_Data::getActivityGatherCardUnionRewardList($item['id']);
                if(!empty($cardUnionRewardList)) {
                    foreach ($cardUnionRewardList as $cardUnionRewardRow) {
                        Static_Data::getActivityGatherCardUnionRewardInfo($cardUnionRewardRow['id']);
                    }
                }

            } else if($item['type'] == Constant_Param::ACTIVITY_CHRISTMAS) {
                //圣诞大战
                $christmasList = Static_Data::getActivityChristmasList($item['id']);
                foreach ($christmasList as $christmasId) {
                    Static_Data::getActivityChristmasInfo($serverId, $christmasId);
                }

                //圣诞大战活动NPC列表
                $christmasNpcList = Static_Data::getActivityChristmasNpcList($item['id']);
                //总榜
                $christmasNpcList[0] = 'isALL';
                //榜单奖励
                foreach ($christmasNpcList as $npcId => $scoreImage) {
                    Static_Data::getRankRewardListByExtra(Constant_Param::RANK_REWARD_TYPE_ACTIVITY_CHRISTMAS, $npcId, $item['id']);
                }

            }else if(in_array($item['type'], array(Constant_Param::ACTIVITY_NEW_HAND_SEVEN, Constant_Param::ACTIVITY_NEW_HAND_FOURTEEN))){
                //获取活动新手活跃度任务列表
                $activityNewHandTaskList = Static_Data::getActivityNewHandTaskList($item['id']);
                if (!empty($activityNewHandTaskList)){
                    foreach ($activityNewHandTaskList as $activityNewHandTaskRow){
                        //获取新手活跃度任务信息
                        Static_Data::getActivityNewHandTaskInfo($activityNewHandTaskRow['id']);
                    }
                }

                //获取新手活动每日签到奖励列表
                $activityNewHandDaySignList = Static_Data::getActivityNewHandDaySignList($item['id']);
                if (!empty($activityNewHandDaySignList)){
                    foreach ($activityNewHandDaySignList as $activityNewHandDaySignRow){
                        //获取新手活动每日签到奖励信息
                        Static_Data::getActivityNewHandDaySignInfo($activityNewHandDaySignRow['id']);
                    }
                }
            }  else if($item['type'] == Constant_Param::ACTIVITY_COLLECT_FONT) {
                //集字活动
                $collectFontList = Static_Data::getActivityCollectFontList($item['id']);
                foreach ($collectFontList as $collectFontId) {
                    Static_Data::getActivityCollectFontInfo($collectFontId);
                }
            } else if($item['type'] == Constant_Param::ACTIVITY_STAGE_PASSPORT) {
                //阵容通行证活动
                $categoryList = json_decode($item['arg'], true);
                foreach ($categoryList as $categoryId => $passportCategoryInfo) {
                    $passportList = Static_Data::getActivityStagePassportList($categoryId);
                    foreach ($passportList as $passportId) {
                        Static_Data::getStagePassportInfo($passportId);
                    }
                }
            }else if($item['type'] == Constant_Param::ACTIVITY_GACHAPON){
                Static_Data::getActivityShopList(Constant_Param::SHOP_TYPE_ACTIVITY, $item['id']);
            }else if($item['type'] == Constant_Param::ACTIVITY_SHOOTING_TRAINING) {
                //投篮训练营
                $treeLevelList = Static_Data::getShootingTrainingLevelList($item['id']);
                if($treeLevelList){
                    foreach ($treeLevelList as $row){
                        Static_Data::getShootingTrainingLevelInfo($item['id'], $row['level']);
                    }
                }
                Static_Data::getShootingTrainingMaxLevel($item['id']);
            }else if($item['type'] == Constant_Param::ACTIVITY_INVEST){
                //商业&&风险投资活动
                foreach (array(Model_User_ActivityInvest::INVEST_TYPE_BUSINESS, Model_User_ActivityInvest::INVEST_TYPE_RISK) as $investType){
                    Static_Data::getActivityInvestMaxDay($item['id'], $investType);
                    Static_Data::getActivityInvestList($item['id'], $investType);
                }
                $investList = Dao('Static_ActivityInvest')->query('activity_id=?', array($item['id']), 'type, num');
                foreach ($investList as $investRow) {
                    Static_Data::getActivityInvest($item['id'], $investRow['type'], $investRow['num']);
                }
            }else if($item['type'] == Constant_Param::ACTIVITY_CHEQUER){
                //球员集结活动
                $roundList = Static_Data::getActivityChequerRoundList($item['id']);
                if($roundList){
                    foreach ($roundList as $round=>$roundRewad){
                        Static_Data::getActivityChequerRoundDetail($item['id'], $round);
                    }
                }
                Static_Data::activityAchievementProgressList($item['id']);
                $progressList = Dao('Static_ActivityAchievementProgress')->query('activity_id =?', array($item['id']), 'id');
                if($progressList){
                    foreach ($progressList as $row){
                        Static_Data::activityAchievementProgressById($row['id']);
                    }
                }
            }else if($item['type'] == Constant_Param::ACTIVITY_CONSUME_RESOURCE_SCORE){
                //消耗资源道具累积积分活动
                $achieveList = Static_Data::getResourceScoreAchievementList($item['id']);
                if($achieveList){
                    foreach ($achieveList as $achieveId){
                        Static_Data::getResourceScoreAchievement($achieveId);
                    }
                }

                //任务
                Static_Data::activityAchievementProgressList($item['id']);
                $progressList = Dao('Static_ActivityAchievementProgress')->query('activity_id =?', array($item['id']), 'id');
                if($progressList){
                    foreach ($progressList as $row){
                        Static_Data::activityAchievementProgressById($row['id']);
                    }
                }
            }else if($item['type'] == Constant_Param::ACTIVITY_TYPE_TRAIN){
                //训练营(转盘)
                Static_Data::activityAchievementProgressList($item['id']);
                $progressList = Dao('Static_ActivityAchievementProgress')->query('activity_id =?', array($item['id']), 'id');
                if($progressList){
                    foreach ($progressList as $row){
                        Static_Data::activityAchievementProgressById($row['id']);
                    }
                }
            }else if($item['type'] == Constant_Param::ACTIVITY_ANNUAL_AWARDS){
                $staticAnnualAwardsTypeList = Static_Data::getAnnualAwardsTypeList($item['id']);
                if (!empty($staticAnnualAwardsTypeList)){
                    foreach ($staticAnnualAwardsTypeList as $staticAnnualAwardsTypeRow){
                        Static_Data::getAnnualAwardsTypeInfo($staticAnnualAwardsTypeRow['id']);

                        $staticAnnualAwardsCardList = Static_Data::getAnnualAwardsCardList($item['id'], $staticAnnualAwardsTypeRow['id']);
                        if (!empty($staticAnnualAwardsCardList)){
                            foreach ($staticAnnualAwardsCardList as $staticAnnualAwardsCardRow){
                                Static_Data::getAnnualAwardsCardInfo($item['id'], $staticAnnualAwardsTypeRow['id'], $staticAnnualAwardsCardRow['card_id']);
                            }
                        }

                        Static_Data::getAnnualAwardsTaskTypeList($item['id'], $staticAnnualAwardsTypeRow['id']);
                    }
                }

                //年度颁奖典礼人气奖励配置表
                $taskList = Dao('Static_AnnualAwardsTask')->querySql('SELECT type_id,`type` FROM `annual_awards_task` WHERE activity_id=? AND state = ? GROUP BY type_id,`type`', array($item['id'], 1));
                if (!empty($taskList)){
                    foreach ($taskList as $taskRow){
                        $annualAwardsTaskList = Static_Data::getAnnualAwardsTaskList($item['id'], $taskRow['type_id'], $taskRow['type']);
                        if (!empty($annualAwardsTaskList)){
                            foreach ($annualAwardsTaskList as $annualAwardsTaskRow){
                                Static_Data::getAnnualAwardsTaskInfo($annualAwardsTaskRow['id']);
                            }
                        }
                    }
                }
            }else if($item['type'] == Constant_Param::ACTIVITY_AMASS_FORTUNES){
                //招财进宝(大浪淘钻)
                $amassFortunesList = Static_Data::getActivityAmassFortunesList($item['id']);
                foreach ($amassFortunesList as $amassFortunesRow){
                    Static_Data::getActivityAmassFortunes($amassFortunesRow['activity_id'], $amassFortunesRow['buy_type'], $amassFortunesRow['buy_num']);
                }
            }else if($item['type'] == Constant_Param::ACTIVITY_POKER){
                //扑克牌
                $pokerActivity = Static_Data::getServerActivityInfo($serverId, $item['id']);
                $pokerActivity['batch_no'] = date('Ymd', $pokerActivity['start_time']);
                $pokerRounds = Static_Data::getActivityPokerRoundList($item['id']);
                if($pokerRounds){
                    foreach ($pokerRounds as $pokerRound){
                        Static_Data::getActivityPokerRound($item['id'], $pokerRound);
                        Static_Data::getActivityPokerRoundCards($item['id'], $pokerRound);
                        Static_Data::getRankRewardListByExtra(Constant_Param::RANK_REWARD_TYPE_ACTIVITY_POKER, $item['id'], $pokerRound);
                        foreach (array(1, 2) as $roundType){
                            $roundRewardIds = Static_Data::getActivityPokerRoundReward($item['id'], $pokerRound, $roundType);
                            if($roundRewardIds){
                                foreach ($roundRewardIds as $roundRewardId){
                                    Static_Data::getActivityPokerRoundRewardById($roundRewardId);
                                }
                            }
                        }
                    }
                }
                $pokerCollects = Static_Data::getActivityPokerCollectList($item['id']);
                if($pokerCollects){
                    foreach ($pokerCollects as $pokerCollectId){
                        Static_Data::getActivityPokerCollectById($pokerCollectId);
                    }
                }
                Static_Data::getActivityPokerCards($item['id']);
                Static_Data::getActivitySubList($item['id']);
            }else if($item['type'] == Constant_Param::ACTIVITY_UNION_TRAIN){
                //联合训练
                $staticActivityUnionTrainRewardTypeList = Static_Data::getActivityUnionTrainRewardTypeList($item['id']);
                if (!empty($staticActivityUnionTrainRewardTypeList)){
                    foreach ($staticActivityUnionTrainRewardTypeList as $row){
                        $activityUnionTrainRewardByType = Static_Data::getActivityUnionTrainRewardByType($item['id'], $row['type']);
                        if (!empty($activityUnionTrainRewardByType)){
                            foreach ($activityUnionTrainRewardByType as $activityUnionTrainRewardByTypeRow){
                                Static_Data::getActivityUnionTrainRewardInfo($activityUnionTrainRewardByTypeRow['id']);
                            }
                        }

                        //倍率
                        $activityUnionTrainMultipleList = Static_Data::getActivityUnionTrainMultipleListByType($item['id'], $row['type']);
                        if (!empty($activityUnionTrainMultipleList)){
                            foreach ($activityUnionTrainMultipleList as $activityUnionTrainMultipleRow){
                                Static_Data::getActivityUnionTrainMultipleInfo($activityUnionTrainMultipleRow['id']);
                            }
                        }
                    }
                }

                Static_Data::activityAchievementProgressList($item['id']);
                $progressList = Dao('Static_ActivityAchievementProgress')->query('activity_id =?', array($item['id']), 'id');
                if($progressList){
                    foreach ($progressList as $row){
                        Static_Data::activityAchievementProgressById($row['id']);
                    }
                }
            }else if($item['type'] == Constant_Param::ACTIVITY_PASSPORT){
                //活动通行证
                $passportList = Static_Data::getActivityPassportLevelList($item['id']);
                foreach ($passportList as $passportId){
                    $levelInfo = Static_Data::getActivityPassportLevelInfo($passportId);
                    Static_Data::getActivityPassportLevelInfoForLevel($item['id'], $levelInfo['level']);
                }
            }else if($item['type'] == Constant_Param::ACTIVITY_DOLL_EGG){
                //娃娃机
                $dollRewardList = Dao('Static_ActivityDollReward')->query();
                $activityIds = [];
                foreach ($dollRewardList as $dollRewardRow){
                    Static_Data::getActivityDollRewardInfo($dollRewardRow['id']);
                    $activityIds[] = $dollRewardRow['activity_id'];
                }
                foreach ($activityIds as $activityId){
                    Static_Data::getActivityDollRewardList($activityId);
                }
                $eggRewardList = Dao('Static_ActivityEggReward')->query();
                $activityIds = [];
                foreach ($eggRewardList as $eggRewardRow){
                    Static_Data::getActivityEggRewardInfo($eggRewardRow['id']);
                    $activityIds[] = $eggRewardRow['activity_id'];
                }
                foreach ($activityIds as $activityId){
                    Static_Data::getActivityEggRewardList($activityId);
                }
            }else if($item['type'] == Constant_Param::ACTIVITY_DOLL){
                //抓抓乐
                $dollRewardList = Dao('Static_ActivityDollReward')->query();
                $activityIds = [];
                foreach ($dollRewardList as $dollRewardRow){
                    Static_Data::getActivityDollRewardInfo($dollRewardRow['id']);
                    $activityIds[] = $dollRewardRow['activity_id'];
                }
                foreach ($activityIds as $activityId){
                    Static_Data::getActivityDollRewardList($activityId);
                }
            }else if($item['type'] == Constant_Param::ACTIVITY_EGG){
                //砸金蛋
                $eggRewardList = Dao('Static_ActivityEggReward')->query();
                $activityIds = [];
                foreach ($eggRewardList as $eggRewardRow){
                    Static_Data::getActivityEggRewardInfo($eggRewardRow['id']);
                    $activityIds[] = $eggRewardRow['activity_id'];
                }
                foreach ($activityIds as $activityId){
                    Static_Data::getActivityEggRewardList($activityId);
                }
            }else if($item['type'] == Constant_Param::ACTIVITY_TYPE_TREASURE || $item['type'] == Constant_Param::ACTIVITY_TYPE_COURT_TREASURE){
                //宝藏活动（含球场宝藏换皮互动）
                $staticTreasureList = Static_Data::getActivityTreasureList($item['id']);
                foreach ($staticTreasureList as $treasureId => $weight) {
                    Static_Data::getActivityTreasureInfo($treasureId);
                    $treasureRewardList = Static_Data::getActivityTreasureRewardList($treasureId);
                    foreach ($treasureRewardList as $treasureRewardId => $rewardWeight) {
                        Static_Data::getActivityTreasureRewardInfo($treasureRewardId);
                    }
                }
                $staticTreasureShopList = Static_Data::getActivityTreasureShopList($item['id']);
                foreach ($staticTreasureShopList as $treasureShopId => $weight) {
                    Static_Data::getActivityTreasureShopInfo($treasureShopId);
                }

                $staticTreasureGiftList = Static_Data::getActivityTreasureGiftList($item['id']);
                foreach ($staticTreasureGiftList as $treasureGiftId => $weight) {
                    Static_Data::getActivityTreasureGiftInfo($treasureGiftId);
                }

            }else if($item['type'] == Constant_Param::ACTIVITY_TYPE_REGULAR_GIFT){
                //特惠礼包
                $giftActivityList = array();
                $list = Dao('Static_ActivityGift')->query("state = ? and activity_id =?", array(1, $item['id']),'id, activity_id, type');
                if($list){
                    foreach ($list as $row){
                        Static_Data::getActivityGift($serverId, $row['id']);
                        $giftActivityList[$row['activity_id']][$row['type']] = $row['type'];
                    }
                }
                foreach ($giftActivityList as $activityId => $types) {
                    foreach ($types as $type) {
                        Static_Data::getActivityGiftList($activityId, $type);
                    }
                    Static_Data::getActivityGiftList($activityId, 0);
                }
            }else if($item['type'] == Constant_Param::ACTIVITY_TYPE_PUMPING){
                //欧气抽
                Static_Data::getActivityPumpingList($item['id']);
            } else if($item['type'] == Constant_Param::ACTIVITY_TYPE_FIRST_PAY_GIFT) {
                //首充礼包活动
                Static_Data::getActivityFirstPayGiftList($item['id']);
            } else if($item['type'] == Constant_Param::ACTIVITY_TYPE_OPTIONAL_GIFT) {
                //自选礼包活动
                Static_Data::getActivityGiftOptionalList($item['id']);
                $optionalList = Dao("Static_ActivityGiftOptional")->query("activity_id = ?  ", array($item['id']), 'id');
                if($optionalList){
                    foreach ($optionalList as $optional){
                        Static_Data::getActivityGiftOptionalInfo($optional['id']);
                    }
                }
            } else if($item['type'] == Constant_Param::ACTIVITY_AUSPICIOUS_STAR) {
                //吉星高照
                $activityDetails = Static_Data::getActivityDetailList($item['id']);
                if($activityDetails){
                    foreach ($activityDetails as $activityDetail){
                        Static_Data::getActivityDetailInfo($activityDetail['id']);
                    }
                }
                $activityRatioList = Static_Data::getAuspiciousStarRatioList($item['id']);
                if (!empty($activityRatioList)){
                    foreach ($activityRatioList as $activityRatioId){
                        Static_Data::getAuspiciousStarRatioInfo($activityRatioId);
                    }
                }
            }else if($item['type'] == Constant_Param::ACTIVITY_FLOP) {
                //翻牌子
                Static_Data::getActivityDetailList($item['id']);
                $rewardFlopList = Static_Data::getFlopRewardList($item['id']);
                if (!empty($rewardFlopList)){
                    foreach ($rewardFlopList as $rewardFlopId){
                        Static_Data::getFlopRewardInfo($rewardFlopId);
                    }
                }
            }else if($item['type'] == Constant_Param::ACTIVITY_MASCOT_GIFT) {
                //吉祥好物活动
                Static_Data::getActivityMascotMascotGifts($item['id']);
            }else if($item['type'] == Constant_Param::ACTIVITY_PASSPORT_COMMON){
                //活动通行证(通用)
                $passportIds = Static_Data::getActivityPassportCommonList($item['id']);
                foreach ($passportIds as $passportId){
                    $passportRow = Static_Data::getActivityPassportCommon($passportId);
                    Static_Data::getActivityPassportCommonLevel($item['id'], $passportRow['level']);
                }
            }else if($item['type'] == Constant_Param::ACTIVITY_THREE_POINT){
                //三分大赛
                Static_Data::getThreePointDetail($item['id']);
            }else if($item['type'] == Constant_Param::ACTIVITY_DUNK){
                //扣篮大赛
                $args = json_decode($item['arg'], true);
                foreach ($args['rank_lucky'] as $rank => $luckInfo) {
                    Static_Data::getActivityDunkExtraRewardList($luckInfo['lucky_id']);
                }

            }else if($item['type'] == Constant_Param::ACTIVITY_TYPE_FUND_UNION){//基金合集
                $passportTypeArr = [];

                $passportTypeList = Static_Data::getActivityFundUnionTypeByActivityId($item['id']);
                foreach ($passportTypeList as $passportTypeRow) {
                    Static_Data::getActivityFundUnionActivityIdByType($passportTypeRow['type']);

                    $passportList = Static_Data::getActivityFundUnionList($item['id'], $passportTypeRow['type']);
                    if (!empty($passportList)){
                        foreach ($passportList as $passportRow){
                            $staticPassportInfo = Static_Data::getActivityFundUnionInfo($passportRow['id']);
                            if (!empty($staticPassportInfo['type'])){
                                $passportTypeArr[$staticPassportInfo['type']] = $staticPassportInfo['type'];
                            }
                            $detailList = Static_Data::getActivityFundUnionDetailList($passportRow['id']);
                            if (!empty($detailList)){
                                foreach ($detailList as $detailRow){
                                    Static_Data::getActivityFundUnionDetailInfo($detailRow['id']);
                                }
                            }
                        }
                    }
                }
            }else if($item['type'] == Constant_Param::ACTIVITY_WISH_CHEST){
                //许愿宝箱活动
                //获取许愿宝箱奖励顶级分类列表
                $rewardCategoryTypeList = Dao('Static_ActivityWishChestRewardCategory')->querySql('SELECT DISTINCT `type` FROM activity_wish_chest_reward_category WHERE state=1 and activity_id = '.$item['id']);
                if (!empty($rewardCategoryTypeList)){
                    foreach ($rewardCategoryTypeList as $rewardCategoryTypeRow) {
                        Static_Data::getWishChestRewardCategoryParentList($item['id'], $rewardCategoryTypeRow['type']);
                    }
                }

                //获取许愿宝箱奖励分类子列表
                $rewardCategoryList = Dao('Static_ActivityWishChestRewardCategory')->querySql("SELECT `id` FROM `activity_wish_chest_reward_category` WHERE state=1 and activity_id = ".$item['id'] ." ORDER BY sort ASC");
                if (!empty($rewardCategoryList)){
                    foreach ($rewardCategoryList as $rewardCategoryRow) {
                        //获取许愿宝箱奖励分类子列表
                        Static_Data::getWishChestRewardCategoryChildList($item['id'], $rewardCategoryRow['id']);
                        //获取许愿宝箱奖励列表
                        Static_Data::getWishChestRewardListByCategoryId($item['id'], $rewardCategoryRow['id']);
                    }
                }
                //获取许愿宝箱奖励列表
                $wishRewardList = Dao('Static_ActivityWishChestReward')->querySql("SELECT `id` FROM `activity_wish_chest_reward` WHERE state=1 and activity_id = ".$item['id']." ORDER BY sort ASC");
                if (!empty($wishRewardList)){
                    foreach ($wishRewardList as $wishRewardRow) {
                        Static_Data::getWishChestRewardInfo($wishRewardRow['id']);
                    }
                }
            }else if($item['type'] == Constant_Param::ACTIVITY_TYPE_ARM_BANDIT){
                //心想事成活动
                $ids = Static_Data::getArmBanditRewardList($item['id']);
                foreach ($ids as $id){
                    Static_Data::getArmBanditReward($id);
                }

                $list = Dao('Static_ActivityArmBanditWeight')->query();
                foreach ($list as $row){
                    Static_Data::getArmBanditWeightList($row['times'], $row['same_type']);
                    Static_Data::getArmBanditWeight($row['id']);
                }
            }else if($item['type'] == Constant_Param::ACTIVITY_TYPE_STAR_MATCH){
                //球星对对碰
                $typeRewardList = Static_Data::getStarMatchTypeRewardList($item['id']);
                foreach ($typeRewardList as $type=>$type2){
                    Static_Data::getStarMatchTypeRewardRow($item['id'], $type);
                }

                $pondList = Static_Data::getStarMatchPondList($item['id']);
                foreach ($pondList as $pondId=>$weight){
                    Static_Data::getStarMatchPondRow($pondId);
                }
            }else if($item['type'] == Constant_Param::ACTIVITY_TYPE_NEW_GACHAPON){
                //新扭蛋机
                $gachaponIds = Static_Data::getActivityNewGachaponList($item['id']);
                foreach ($gachaponIds as $gachaponId){
                    Static_Data::getActivityNewGachaponRow($gachaponId);
                    $gachaponRewardIds = Static_Data::getActivityNewGachaponRewardList($gachaponId);
                    foreach ($gachaponRewardIds as $gachaponRewardId){
                        Static_Data::getActivityNewGachaponRewardRow($gachaponRewardId);
                    }
                }
            }

            if ($item['type']) {
                $serverTypeList[$serverId][$item['type']] = $item['type'];
            }

            if ($item['pid']) {
                $pidList[$item['pid']] = $item['pid'];
            }
        }
    }

    public static function activityTypes($serverTypeList)
    {
        foreach ($serverTypeList as $serverId => $types) {
            foreach ($types as $type) {
                Static_Data::getTypeActivityListRewardEndTime($serverId, $type);
                Static_Data::getTypeActivityList($serverId, $type);
                Static_Data::getTypeActivityValidTime($serverId, $type);
            }
        }
    }

    public static function activityPids($pids)
    {
        foreach ($pids as $pid) {
            Static_Data::getActivitySubList($pid);
        }
    }


    /**
     * [activityAuspiciousStarRatio 吉星高照]
     * @Time: 2025/4/7   13:43
     */
    public static function activityAuspiciousStarRatio($id){
        Static_Data::$reset = true;
        $ratioRow = Static_Data::getAuspiciousStarRatioInfo($id);
        Static_Data::getAuspiciousStarRatioList($ratioRow['activity_id']);
        Static_Data::$reset = false;
    }

    /*
     * 幸运翻牌
     */
    public static function activityFlop($id){
        Static_Data::$reset = true;
        $flopRow = Static_Data::getFlopRewardInfo($id);
        Static_Data::getFlopRewardList($flopRow['activity_id']);
        Static_Data::$reset = false;
    }

    /*
     * 通行证
     */
    public static function activityPassportCommon($id){
        Static_Data::$reset = true;
        $passportRow = Static_Data::getActivityPassportCommon($id);
        Static_Data::getActivityPassportCommonList($passportRow['activity_id']);
        Static_Data::getActivityPassportCommonLevel($passportRow['activity_id'], $passportRow['level']);
        Static_Data::$reset = false;
    }

    /*
     * 吉祥好物
     */
    public static function activityMascotGift($id){
        Static_Data::$reset = true;
        $row = Dao('Static_ActivityMascotGift')->findById($id);
        Static_Data::getActivityMascotMascotGifts($row['activity_id']);
        Static_Data::$reset = false;
    }

    /*
     * sanfen大赛活动
     */
    public static function activityThreePoint($id){
        Static_Data::$reset = true;
        $row = Dao('Static_ActivityThreePoint')->findById($id);
        Static_Data::getThreePointDetail($row['activity_id']);
        Static_Data::$reset = false;
    }

    /*
     * 扣篮大赛
     */
    public static function activityDunkLuckyReward($id){
        Static_Data::$reset = true;
        $row = Dao('Static_DunkLuckyReward')->findById($id);
        Static_Data::getActivityDunkExtraRewardList($row['lucky_id']);
        Static_Data::$reset = false;
    }

    /*
     * 发红包
     */
    public static function redPacket($id){
        $row = Dao('Static_RedPacket')->findById($id);
        $robType = (int)$row['rob_type'];
        $amount = (int)$row['amount'];
        $num = (int)$row['num'];
        $robStartTime = $row['rob_start_time'];
        $messageId = $row['message_id'] ?? 0;
        if ($robType == 2) {
            $num = 0;
        }

        /** @var Model_User_RedPacket $model */
        $model = M("User_RedPacket");
        list($redPacketId, $activityId) = $model->gmSend($robType, $amount, $num, $robStartTime, $messageId, true, $id);
        Dao("Static_RedPacket")->updateById($id, ['activity_id'=>$activityId, 'create_time'=>tt_time()]);
    }

    /*
     * 心想事成奖励
     */
    public static function activityArmBanditReward($id){
        Static_Data::$reset = true;
        $row = Static_Data::getArmBanditReward($id);
        Static_Data::getArmBanditRewardList($row['activity_id']);
        Static_Data::$reset = false;
    }

    /*
     * 许愿宝匣
     */
    public static function activityWishChestRewardCategory($id){
        Static_Data::$reset = true;
        $categoryRow = Dao('Static_ActivityWishChestRewardCategory')->findById($id);
        Static_Data::getWishChestRewardCategoryChildList($categoryRow['activity_id'], $categoryRow['parent_category_id']);
        Static_Data::getWishChestRewardCategoryParentList($categoryRow['activity_id'], $categoryRow['type']);
        $list = Static_Data::getWishChestRewardListByCategoryId($categoryRow['activity_id'], $id);
        foreach ($list as $row){
            Static_Data::getWishChestRewardInfo($row['id']);
        }
        Static_Data::$reset = false;
    }

    /*
     * 巅峰竞技场
     */
    public static function pinnacleSports($typeId){
        Static_Data::$reset = true;
        Static_Data::getPinnacleSportsTypeInfo($typeId);
        foreach (Model_User_PinnacleSports::PINNACLE_TASK_TYPE as $k => $type){
            $ids = Static_Data::getPinnacleTaskRewardList($typeId, $type);
            foreach ($ids as $id){
                Static_Data::getPinnacleTaskRewardRow($id);
            }
        }
        Static_Data::$reset = false;
    }

    /**
     * [coachbadgeshop 教练商城缓存]
     * @param $id
     * @Time: 2023/3/17   18:05
     */
    public static function coachbadgeshop($id){
        Static_Data::$reset = true;

        $badgeShopRow = Static_Data::getCoachBadgeShop($id);
        Static_Data::getCoachBadgeShopDetailList($id);

        $serverList = Static_Data::getOpenServerList();
        foreach ($serverList as $serverRow){
            Static_Data::getCoachBadgeShopList($serverRow['id'], $badgeShopRow['type']);
            if(!empty($badgeShopRow['activity_id'])){
                Static_Data::getCoachActivityBadgeShopList($serverRow['id'], $badgeShopRow['activity_id']);
            }
        }

        Static_Data::$reset = false;
    }
}