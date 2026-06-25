<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Activity.php
 * 摘    要: 活动逻辑层
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/05/11
 */

class Model_User_ActivityTriggerGift extends Model_User_Base {
    //段位
    const TRIGGER_TYPE_LEVEL = 1021;
    //战力
    const TRIGGER_TYPE_ABILITY = 1024;
    //征程通关
    const TRIGGER_TYPE_STAGE = 1026;
    //爬塔通关
    const TRIGGER_TYPE_TOWER = 2;
    //世界boss券不足
    const TRIGGER_TYPE_BOSS_TICKET = 3;
    //个人BOSS精力不足
    const TRIGGER_TYPE_BOSS_ENERGY = 4;
    //点击抽金卡券包，金卡招募券不足
    const TRIGGER_TYPE_ELITE_TICKET = 5;
    //点击抽王牌券包，王牌招募券不足
    const TRIGGER_TYPE_ACE_TICKET = 6;
    //点击抽铂金券包，铂金招募券不足
    const TRIGGER_TYPE_SUPER_STAR_TICKET = 7;
    //球员升级时，金币不足
    const TRIGGER_TYPE_GOLD = 8;
    //球员升级时，升级币不足
    const TRIGGER_TYPE_UPGRADE = 9;
    //球员升星时，升星币不足
    const TRIGGER_TYPE_STAR = 10;
    //球员提升天赋时，天赋币不足
    const TRIGGER_TYPE_FACTOR = 11;
    //球员加点时，点券不足
    const TRIGGER_TYPE_POINT = 12;
    //球员升级时，突破币不足
    const TRIGGER_TYPE_BREAK = 13;
    //限时联赛 上阵教练要求(已废弃)
    const TRIGGER_TYPE_DEADLINE_SEASON_CAOCH = 14;

    //点击抽教练金卡券包，教练金卡招募券不足
    const TRIGGER_TYPE_COACH_ELITE_TICKET = 15;
    //点击抽教练王牌券包，教练王牌招募券不足
    const TRIGGER_TYPE_COACH_ACE_TICKET = 16;
    //点击抽教练铂金券包，教练铂金招募券不足
    const TRIGGER_TYPE_COACH_SUPER_STAR_TICKET = 17;
    //限时联赛
    const TRIGGER_TYPE_DEADLINE_SEASON = 18;
    //教练个人BOSS精力不足
    const TRIGGER_TYPE_COACH_BOSS_ENERGY = 19;
    //活动关卡挑战
    const TRIGGER_TYPE_ACTIVITY_STAGE_FIGHT = 20;
    //活动招募券不足
    const TRIGGER_TYPE_ACTIVITY_GUESS_TICKET = 21;
    //每日登录触发礼包
    const TRIGGER_TYPE_LOGIN_DAY = 22;
    //每周登录触发礼包
    const TRIGGER_TYPE_LOGIN_WEEK = 23;
    //联盟短工交易挂牌 交易券不足
    const TRIGGER_TYPE_CARD_LEASE_TICKET = 24;
    //专精训练，加速道具不足
    const TRIGGER_TYPE_CARD_TRAIN_SPEED_ITEM = 25;
    //专精训练，训练币不足
    const TRIGGER_TYPE_CARD_TRAIN_TICKET = 26;
    //教练进修，进修币不足
    const TRIGGER_TYPE_COACH_FURTHER_TICKET = 27;
    //教练徽章升级，徽章结晶不足
    const TRIGGER_TYPE_COACH_BADGE_TICKET = 28;
    //球员专精 专精币不足
    const TRIGGER_TYPE_CARD_PROFICIENT_TICKET = 29;

    //触发礼包周期
    const TRIGGER_LOOP_DAILY = 1;
    const TRIGGER_LOOP_WEEKLY = 2;
    const TRIGGER_LOOP_MONTHLY = 3;


    private $redis;

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('ActivityTriggerGift');
    }

    /**
     * [addPlayerTriggerGift 根据触发条件添加玩家的触发礼包]
     * @param $triggerList
     * @return array|mixed
     * @Author: Lvzhaoxing
     * @Time: 2023/6/14   16:18
     */
    public function addPlayerTriggerGift($triggerList){
        return false;
        //同类型的一次触发多个(只能从低的开始触发)
        $sortDetailIds = [];
        foreach ($triggerList as $activityDetailId){
            $activityDetailRow = Static_Data::getActivityDetailInfo($activityDetailId);
            $sortDetailIds[$activityDetailId] = $activityDetailRow['cond_num'];
        }
        asort($sortDetailIds);

        foreach ($sortDetailIds as $activityDetailId=>$condNum){
            $triggerGiftInfo = Static_Data::getTriggerGiftByActivityDetailId($activityDetailId);
            if(empty($triggerGiftInfo) || empty($triggerGiftInfo['state'])){
                continue;
            }
            $triggerId = $triggerGiftInfo['id'];
            //渠道区服限制
            if(!M('User_Player')->getLimitServerChannel($triggerGiftInfo, Constant_Param::SERVER_RELATION_ACTIVITY_TRIGGER_GIFT)){
                continue;
            }
            $playerTriggerGiftInfo = Redis('ActivityTriggerGift')->getPlayerTriggerGift($this->uid, $triggerId, ['create_time']);
            if(!empty($playerTriggerGiftInfo['create_time'])){//已触发过当前礼包
                continue;
            }
            Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $this->uid, 'triggerGiftFaceAdd', [
                'player_id'=>$this->uid,
                'trigger_id' => $triggerId
            ]);
        }
        return true;
    }

    /**
     * [queueTriggerGiftAdd 将触发礼包加入到触发列表中]
     * @param $data
     * @return bool
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/9/20   15:40
     */
    public function queueTriggerGiftAdd($data){
        return false;
        if (empty($data['trigger_id'])){
            return false;
        }
        $triggerId = (int)$data['trigger_id'];
        $triggerGiftInfo = Static_Data::getTriggerGift($triggerId);
        if (empty($triggerGiftInfo['state'])){
            return false;
        }
        $nowTime = tt_time();
        $activityDetailInfo = Static_Data::getActivityDetailInfo($triggerGiftInfo['activity_detail_id']);//外层已判定状态
        if (empty($activityDetailInfo['state'])){
            return false;
        }
        //设置玩家指定类型触发礼包id列表
        Redis('ActivityTriggerGift')->setPlayerTriggerGiftTypeList($this->uid, $activityDetailInfo['cond_type'], $triggerGiftInfo['sort'], $triggerId, $this->playerExpireTime);
        //设置玩家触发礼包已触发过的类型
        Redis('ActivityTriggerGift')->setPlayerTriggerGiftCondTypeList($this->uid, $activityDetailInfo['cond_type'], $this->playerExpireTime);

        //获取玩家指定触发类型的当前触发礼包id
        $playerTriggerTypeInfo = Redis('ActivityTriggerGift')->getPlayerTriggerTypeInfo($this->uid, $activityDetailInfo['cond_type'], ['trigger_gift_id']);
        if(empty($playerTriggerTypeInfo['trigger_gift_id'])){//第一次触发该类型
            //设置玩家指定触发类型的当前触发礼包id
            Redis('ActivityTriggerGift')->setPlayerTriggerType($this->uid, $activityDetailInfo['cond_type'], ['trigger_gift_id'=>$triggerId], $this->playerExpireTime);
            //要显示的触发礼包（只需计算时间，同一类型的，在心跳中计算附加到redis中）
            Redis('ActivityTriggerGift')->setPlayerTriggerGift($this->uid, $triggerId, ['create_time'=>$nowTime], $this->playerExpireTime);
            //通知
            $expireTime = $triggerGiftInfo['expire_seconds']>=0 ?$triggerGiftInfo['expire_seconds']:9999999999;
            M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['trigger_gift_time'=>$expireTime>0?$expireTime:0], [$this->uid]);
        }else{
            //获取玩家已触发礼包信息（上一个的）
            $playerTriggerGiftInfo = Redis('ActivityTriggerGift')->getPlayerTriggerGift($this->uid, $playerTriggerTypeInfo['trigger_gift_id']);
            $triggerGiftInfo = Static_Data::getTriggerGift($playerTriggerTypeInfo['trigger_gift_id']);
            //是否已过期
            $isTimeOut  = ($nowTime > $playerTriggerGiftInfo['create_time'] + $triggerGiftInfo['expire_seconds']) ? 1 : 0;
            //已购买或者已过期,则弹当前礼包
            if (!empty($playerTriggerGiftInfo['buy_time']) || $isTimeOut){

                $validTime = [];//有效礼包弹出的倒计时集合，推送最小的一个
                //获取玩家触发礼包已触发过的类型
                $playerTriggerGiftCondTypeList = Redis('ActivityTriggerGift')->getPlayerTriggerGiftCondTypeList($this->uid);
                if (!empty($playerTriggerGiftCondTypeList)){
                    foreach ($playerTriggerGiftCondTypeList as $condType){
                        //获取当前类型触发礼包
                        $playerTriggerTypeInfo = Redis('ActivityTriggerGift')->getPlayerTriggerTypeInfo($this->uid, $condType);
                        if (!empty($playerTriggerTypeInfo['trigger_gift_id'])){
                            //获取玩家触发礼包信息
                            $playerTriggerGiftInfo = Redis('ActivityTriggerGift')->getPlayerTriggerGift($this->uid, $playerTriggerTypeInfo['trigger_gift_id']);
                            $staticTriggerGiftInfo = Static_Data::getTriggerGift($playerTriggerTypeInfo['trigger_gift_id']);
                            //是否已过期
                            $isTimeOut  = ($nowTime > $playerTriggerGiftInfo['create_time'] + $staticTriggerGiftInfo['expire_seconds']) ? 1 : 0;
                            //所有未过期
                            if (empty($playerTriggerGiftInfo['buy_time']) && !$isTimeOut){
                                $tmpTime = $playerTriggerGiftInfo['create_time'] + $staticTriggerGiftInfo['expire_seconds']-$nowTime;
                                if($tmpTime > 0){
                                    $validTime[] = $tmpTime;
                                }
                            }
                        }
                    }
                }
                //设置玩家指定触发类型的当前触发礼包id
                Redis('ActivityTriggerGift')->setPlayerTriggerType($this->uid, $activityDetailInfo['cond_type'], ['trigger_gift_id'=>$triggerId], $this->playerExpireTime);
                //要显示的触发礼包（只需计算时间，同一类型的，在心跳中计算附加到redis中）
                Redis('ActivityTriggerGift')->setPlayerTriggerGift($this->uid, $triggerId, ['create_time'=>$nowTime], $this->playerExpireTime);
                //通知
                $triggerGiftInfo = Static_Data::getTriggerGift($triggerId);//当前要推送的礼包
                $validTime[] = $triggerGiftInfo['expire_seconds']>=0 ?$triggerGiftInfo['expire_seconds']:9999999999;
                M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['trigger_gift_time'=>min($validTime)], [$this->uid]);
            }
        }
        //推送礼包弹出
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['trigger_gift_type' => $activityDetailInfo['cond_type']], [$this->uid]);

        Redis()->commitMulti();
        return true;
    }


    /**
     * [triggerGift 心跳跟新要显示的触发礼包]
     * @Author: Lvzhaoxing
     * @Time: 2023/9/7   19:56
     */
    public function triggerGift(){
        return false;
        $data = array(
            'player_id'  => $this->uid,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $this->uid, 'triggerGiftFace', $data);
    }

    /**
     * @desc 心跳处理触发礼包
     * @param array $data
     * @return bool
     * @throws Exception
     */
    public function queueTriggerGift($data=[]){
        return false;
        $now = tt_time();

        //获取玩家触发礼包已触发过的类型
        $playerTriggerGiftCondTypeList = Redis('ActivityTriggerGift')->getPlayerTriggerGiftCondTypeList($this->uid);

        if (!empty($playerTriggerGiftCondTypeList)){
            $validTime = [];//有效礼包弹出的倒计时集合，推送最小的一个
            foreach ($playerTriggerGiftCondTypeList as $idx=> $condType){
                //获取当前类型触发礼包
                $playerTriggerTypeInfo = Redis('ActivityTriggerGift')->getPlayerTriggerTypeInfo($this->uid, $condType);

                if (!empty($playerTriggerTypeInfo['trigger_gift_id'])){
                    //获取玩家触发礼包信息
                    $playerTriggerGiftInfo = Redis('ActivityTriggerGift')->getPlayerTriggerGift($this->uid, $playerTriggerTypeInfo['trigger_gift_id']);

                    $staticTriggerGiftInfo = Static_Data::getTriggerGift($playerTriggerTypeInfo['trigger_gift_id']);

                    //是否已过期
                    $isTimeOut  = ($now > $playerTriggerGiftInfo['create_time'] + $staticTriggerGiftInfo['expire_seconds']) ? 1 : 0;
                    //已购买或者已过期，则需要找该类型的下一个触发礼包id
                    if (!empty($playerTriggerGiftInfo['buy_time']) || $isTimeOut){
                        //下一个礼包id
                        $nextTriggerId = 0;
                        //需要获取下一个
                        $playerTriggerGiftTypeList = Redis('ActivityTriggerGift')->getPlayerTriggerGiftTypeList($this->uid, $condType, 0, -1);
                        if (!empty($playerTriggerGiftTypeList)){
                            foreach ($playerTriggerGiftTypeList as $triggerGiftRowId => $triggerGiftRowSort){
                                if ($triggerGiftRowSort <= $staticTriggerGiftInfo['sort']){
                                    continue;
                                }

                                //下一个礼包id
                                $nextTriggerId = $triggerGiftRowId;
                                break;
                            }
                        }
                        if (!empty($nextTriggerId)){
                            //设置玩家指定触发类型的当前触发礼包id
                            Redis('ActivityTriggerGift')->setPlayerTriggerType($this->uid, $condType, ['trigger_gift_id'=>$nextTriggerId], $this->playerExpireTime);
                            //要显示的触发礼包（只需计算时间，同一类型的，在心跳中计算附加到redis中）
                            Redis('ActivityTriggerGift')->setPlayerTriggerGift($this->uid, $nextTriggerId, ['create_time'=>$now], $this->playerExpireTime);
                            //通知
                            $expireTime = $staticTriggerGiftInfo['expire_seconds']?$staticTriggerGiftInfo['expire_seconds']:9999999999;
                            $validTime[] = $expireTime;
                            M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['trigger_gift_time'=>min($validTime)], [$this->uid]);
                        }
                    }else{
                        $tmpTime = $playerTriggerGiftInfo['create_time'] + $staticTriggerGiftInfo['expire_seconds']-$now;
                        if($tmpTime > 0){
                            $validTime[] = $tmpTime;
                        }
                    }
                }
            }
        }

        Redis()->commitMulti();
        return true;
    }


    /**
     * 检查礼包是否可以展示
     * @param $id
     * @return array|mixed
     * @throws Exception
     */
    public function showTriggerGift($id){
        $isShow = array();
        $now = tt_time();
        //获取玩家触发礼包信息
        $playerTriggerGiftInfo = Redis('ActivityTriggerGift')->getPlayerTriggerGift($this->uid, $id);
        if(empty($playerTriggerGiftInfo['create_time'])){
            return $isShow;
        }
        //已购买不需要显示
        if (!empty($playerTriggerGiftInfo['buy_time'])){
            return $isShow;
        }
        //获取单个触发礼包详情
        $staticTriggerGiftInfo = Static_Data::getTriggerGift($id);
        if(empty($staticTriggerGiftInfo['state'])){
            return $isShow;
        }
        //获取活动详情行
        $rewardDetailId = $staticTriggerGiftInfo['reward_detail_id'];
        if(!empty($staticTriggerGiftInfo['activity_detail_id'])){
            $activityDetailRow = Static_Data::getActivityDetailInfo($staticTriggerGiftInfo['activity_detail_id']);
            if(empty($activityDetailRow['state'])){
                return $isShow;
            }
            $staticTriggerGiftInfo['cond_type'] = $activityDetailRow['cond_type'];
            $rewardDetailId = $activityDetailRow['reward_detail_id'];
        }
        if(empty($rewardDetailId)){
            return $isShow;
        }
        //是否已过期
        $isTimeOut  = ($now > $playerTriggerGiftInfo['create_time'] + $staticTriggerGiftInfo['expire_seconds']) ? 1 : 0;
        //已过期不需要显示
        if ($isTimeOut){
            return $isShow;
        }
        //价格显示处理
        foreach (['init_price', 'price'] as $priceField) {
            if(!empty($staticTriggerGiftInfo[$priceField])) {
                $staticTriggerGiftInfo[$priceField] = M("User_Payment")->getInitPrice($staticTriggerGiftInfo[$priceField]);
            }
        }
        $staticTriggerGiftInfo['reward_info'] = tt_get_view_rewards(Static_Data::getRewardDetailInfo($rewardDetailId)['awards']);
        $staticTriggerGiftInfo['expire_time'] = $staticTriggerGiftInfo['expire_seconds']?(int)$playerTriggerGiftInfo['create_time'] + $staticTriggerGiftInfo['expire_seconds']:9999999999;
        return $staticTriggerGiftInfo;
    }



    /**
     * 获取触发礼包列表
     * @return array
     */
    public function triggerGiftList(){
        $list = array();
        $now = tt_time();
        //获取玩家触发礼包已触发过的类型
//        $playerTriggerGiftCondTypeList = Redis('ActivityTriggerGift')->getPlayerTriggerGiftCondTypeList($this->uid);
//        if (!empty($playerTriggerGiftCondTypeList)){
//            foreach ($playerTriggerGiftCondTypeList as $condType){
//                //获取当前类型触发礼包
//                $playerTriggerTypeInfo = Redis('ActivityTriggerGift')->getPlayerTriggerTypeInfo($this->uid, $condType);
//                if (!empty($playerTriggerTypeInfo['trigger_gift_id'])){
//                    $showGiftInfo = $this->showTriggerGift($playerTriggerTypeInfo['trigger_gift_id']);
//                    if(empty($showGiftInfo)){
//                        continue;
//                    }
//                   $list[] = $showGiftInfo;
//                }
//            }
//        }



        //2.0触发礼包
        $typeAddList = $this->redis->getPlayerTypeTriggerGiftList($this->uid, $now);
        if($typeAddList){
            foreach ($typeAddList as $id){
                $showGiftInfo = $this->showTriggerGift($id);
                if(empty($showGiftInfo)){
                    continue;
                }
                $list[] = $showGiftInfo;
            }
        }
        if($list){
            //按过期时间正序
            $list = tt_array_sort($list , 'expire_time' , 'SORT_ASC');
        }
        $result = array(
            'list' => $list,
        );
        return $result;
    }



    /**
     * 购买触发礼包
     * @param $triggerId
     * @return bool|int
     * @throws Exception
     */
    public function buyTriggerGift($triggerId){
        $this->addLock();
        $nowTime = tt_time();
        $playerTriggerGiftInfo = Redis('ActivityTriggerGift')->getPlayerTriggerGift($this->uid, $triggerId, ['create_time', 'buy_time']);
        //活动未触发
        if(empty((int)$playerTriggerGiftInfo['create_time'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST) ;
        }

        //礼包不存在
        $giftInfo = Static_Data::getTriggerGift($triggerId);
        if(empty($giftInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST) ;
        }

        //渠道区服限制
        if(!M('User_Player')->getLimitServerChannel($giftInfo, Constant_Param::SERVER_RELATION_ACTIVITY_TRIGGER_GIFT)){
            E(Constant_Status::ACTIVITY_NOT_EXIST) ;
        }

        //活动已过期
        if($giftInfo['expire_seconds']){
            if($nowTime > (int)$playerTriggerGiftInfo['create_time'] + $giftInfo['expire_seconds']){
                E(Constant_Status::ACTIVITY_HAS_END) ;
            }
        }
        //已经购买的
        $isBuy = (int)$playerTriggerGiftInfo['buy_time'];
        if($isBuy){
            E(Constant_Status::ACTIVITY_HAS_JOIN) ;
        }
        $exchange = array();
        if (!empty($giftInfo["buy_type"])) { // 资源购买
            tt_cost_to_exchange(array(array($giftInfo["buy_type"], 0, $giftInfo["price"])), $exchange);
            $result = $this->addTriggerGift($triggerId, $this->uid, $nowTime, $exchange);
        } else {
            if(!empty($giftInfo["price"])){
                $args = array(
                    'type' => Constant_Param::ACTIVITY_TRIGGER_GIFT,
                    'type_id' => $triggerId,
                    'payment_id' => $triggerId,
                    'num' => $giftInfo["price"],
                    'name' => $giftInfo['title'],
                    'extra'=> $giftInfo['type'],
                );
                M("User_Payment")->setArgs($args);
                list($payOk, $result) = M('User_Player')->pay($exchange);
            }else{
                $result = $this->addTriggerGift($triggerId, $this->uid, $nowTime, $exchange);
            }
        }
        return $result;
    }

    /**
     * @desc 触发礼包购买成功
     * @param $triggerId
     * @param $playerId
     * @param array $exchange
     * @param int $orderCreateTime 订单创建时间
     * @return array
     * @throws Exception
     */
    public function addTriggerGift($triggerId, $playerId, $orderCreateTime, $exchange = array()) {
        $nowTime = tt_time();
        $playerTriggerGiftInfo = Redis('ActivityTriggerGift')->getPlayerTriggerGift($playerId, $triggerId, ['create_time', 'buy_time']);
        //活动未触发
        if(empty((int)$playerTriggerGiftInfo['create_time'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST) ;
        }
        $giftInfo = Static_Data::getTriggerGift($triggerId);
        if(empty($giftInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST) ;
        }
        //触发礼包已过期
        if($giftInfo['expire_seconds']){
            $exTime = (int)$playerTriggerGiftInfo['create_time'] + $giftInfo['expire_seconds'];
            if($nowTime > $exTime && $orderCreateTime > $exTime){
                E(Constant_Status::ACTIVITY_HAS_END) ;
            }
        }
        //已经购买
        if(!empty($playerTriggerGiftInfo['buy_time'])){
            E(Constant_Status::ACTIVITY_HAS_JOIN) ;
        }
        $rewardDetailId = $giftInfo['reward_detail_id'];
        if(empty($rewardDetailId)){
            E(Constant_Status::REWARD_NOT_EXISTS) ;
        }
        //已购买
        if(!empty($giftInfo['type'])){
            // 购买成功，score变购买时间负数
            $this->redis->addPlayerTypeTriggerGiftList($playerId, $triggerId, -$nowTime, $this->playerExpireTime);
            //玩家经验值++
            if(!empty($giftInfo['add_exp'])){
                $playerTriggerType = $this->redis->getPlayerTypeTriggerGiftInfo($this->uid, $giftInfo['type'], $giftInfo['sub_type']);
                //活动未触发
                if(empty($playerTriggerType['num'])){
                    E(Constant_Status::ACTIVITY_NOT_EXIST) ;
                }
                $this->redis->addPlayerTypeTriggerGiftNum($this->uid, $giftInfo['type'], $giftInfo['sub_type'], 'exp', $giftInfo['add_exp'], $this->playerExpireTime);
            }
            //购买数量++
            $this->redis->addPlayerTypeTriggerGiftNum($this->uid, $giftInfo['type'], $giftInfo['sub_type'], 'buy_num', 1, $this->playerExpireTime);
        }

        //加奖励
        $basicReward = Static_Data::getRewardDetailInfo($rewardDetailId);
        tt_reward_to_exchange($basicReward['awards'], $exchange);
        $exchangeResult = M("User_Player")->exchange($exchange);
        Redis('ActivityTriggerGift')->setPlayerTriggerGift($playerId, $triggerId, ['buy_time'=>$nowTime], $this->playerExpireTime);
        $result = array(
            'exchange'=>$exchangeResult,
        );
//        if(!empty($giftInfo['type'])){
//            M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['trigger_gift_type' => $giftInfo['type']], [$this->uid]);
//        }
        return $result;
    }

    /**---------------------------------------------------------------2.0-----------------------------------------------------------------------**/

    /**
     * 检查玩家触发礼包++
     * @param $type
     * @return array
     * @throws Exception
     */
    public function checkAddTypeTriggerGift($type, $playerSubType = 0, $addLock = 1){
        if($addLock){
            $this->addLock();
        }
        $typeInfo = Static_Data::getTriggerGifTypeInfo($type);
        if(empty($typeInfo)){
            return false;
        }
        $today = date("Ymd");
        //单日数量限制
        if(!empty($typeInfo['day_limit_num'])){
            $dayNum = $this->redis->triggerGiftPlayerTypeDay($this->uid, $today, $type);
            if($dayNum >= $typeInfo['day_limit_num']){
                return false;
            }
        }

        if($type == self::TRIGGER_TYPE_LOGIN_DAY){
            $playerSubType = $today;
        }else if ($type == self::TRIGGER_TYPE_LOGIN_DAY){
            $playerSubType = tt_monday_date_format();
        }

        $rowList = array();
        $subType = $playerSubType;
        //战力达到
        if($type == self::TRIGGER_TYPE_ABILITY){
            $typeRowList = Static_Data::getTypeTriggerGiftList($type, 0);
            foreach ($typeRowList as $typeRow){
                if($playerSubType >= $typeRow['sub_type']){
                    $subType = $typeRow['sub_type'];
                    $rowList[] = $typeRow;
                    break;
                }
            }
        }else{
            $rowList = Static_Data::getTypeTriggerGiftList($type, $subType);
        }
        if(empty($rowList)){
            return false;
        }
        $playerTriggerType = $this->redis->getPlayerTypeTriggerGiftInfo($this->uid, $type, $subType);
        $batchNo = 0;
        //每天
        if($typeInfo['loop_type'] == self::TRIGGER_LOOP_DAILY){
            $batchNo = date("Ymd");
        }else if($typeInfo['loop_type'] == self::TRIGGER_LOOP_WEEKLY){
            //每周
            $batchNo = tt_monday_date_format().'0';
        }else if($typeInfo['loop_type'] == self::TRIGGER_LOOP_MONTHLY){
            //每月
            $batchNo = date("Ym");
        }
        if(empty($playerTriggerType)){
            $playerTriggerType = array(
                'type'=>$type,
                'sub_type'=>$subType,
                'batch_no'=>$batchNo,
                'num'=>0,
                'exp'=>0,
                'buy_num'=>0,
            );
        }
        if($playerTriggerType['batch_no'] != $batchNo){
            $playerTriggerType['batch_no'] = $batchNo;
            $playerTriggerType['num'] = $playerTriggerType['buy_num'] = 0;
        }
        //不重置的类型 只能触发一次
        if(empty($typeInfo['loop_type']) && $playerTriggerType['num']){
            return false;
        }
        //单期触发数量限制
        if($typeInfo['loop_num'] && $playerTriggerType['num'] >= $typeInfo['loop_num']){
            return false;
        }

        $nowTime = tt_time();
        if($rowList){
            //资源不足类型礼包，有礼包没过期 则不能触发同类型其他礼包
            if(!empty($typeInfo['loop_type'])){
                foreach ($rowList as $row){
                    $playerGiftInfo = Redis('ActivityTriggerGift')->getPlayerTriggerGift($this->uid, $row['id'], ['create_time', 'buy_time']);
                    if(!empty($playerGiftInfo['create_time']) && empty($playerGiftInfo['buy_time']) && $playerGiftInfo['create_time'] >= $nowTime - $row['expire_seconds']){
                        return false;
                    }
                }
            }

            foreach ($rowList as $row){
                $staticInfo = Static_Data::getTriggerGift($row['id']);
                if(empty($staticInfo['state'])){
                    continue;
                }
                //经验值不足
                if(!empty($row['need_exp']) && $playerTriggerType['exp'] < $row['need_exp']){
                    continue;
                }
                $playerTriggerGift = Redis('ActivityTriggerGift')->getPlayerTriggerGift($this->uid, $row['id'], ['create_time', 'buy_time']);
                //只能触发一次的礼包
                if(($typeInfo['loop_type'] == 0 || $typeInfo['loop_num'] == 1) && !empty($playerTriggerGift['create_time'])){
                    continue;
                }
                //未触发 || 触发&&购买 || 触发&&过期
                if(empty($playerTriggerGift['create_time']) || !empty($playerTriggerGift['buy_time']) ||
                    (!empty($playerTriggerGift['create_time']) && $playerTriggerGift['create_time'] < $nowTime - $row['expire_seconds'])){
                    //玩家新增触发礼包
                    Redis('ActivityTriggerGift')->setPlayerTriggerGift($this->uid, $row['id'], ['create_time'=>$nowTime, 'buy_time'=>0], $this->playerExpireTime);
                    //玩家经验值--
                    if($row['reduce_exp']){
                        $playerTriggerType['exp'] -= $row['reduce_exp'];
                        if($playerTriggerType['exp'] < 0){
                            $playerTriggerType['exp'] = 0;
                        }
                    }
                    $playerTriggerType['num'] ++;
                    $this->redis->setPlayerTypeTriggerGiftInfo($this->uid, $type, $subType, $playerTriggerType, $this->playerExpireTime);
                    $this->redis->addPlayerTypeTriggerGiftList($this->uid, $row['id'], $nowTime + $row['expire_seconds'], $this->playerExpireTime);
                    //价格显示处理
                    foreach (['init_price', 'price'] as $priceField) {
                        if(!empty($row[$priceField])) {
                            $row[$priceField] = M("User_Payment")->getInitPrice($row[$priceField]);
                        }
                    }
                    //单日数量限制++
                    if(!empty($typeInfo['day_limit_num'])){
                        $this->redis->addTriggerGiftPlayerTypeDay($this->uid, $today, $type);
                    }
                    //推送礼包弹出
                    M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['trigger_gift_type' => $type], [$this->uid]);
                    return true;
                }
            }
        }
        return false;
    }

}