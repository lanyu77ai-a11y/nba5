<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:CardBook.php
 * 摘    要: 卡册逻辑层
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/07/18
 */

class Model_User_CoachCardBook extends Model_User_Base {

    /** @var Model_Redis_CoachCardBook $redis */
    private $redis;

    const REWARD_STATUS_NOT_LIMIT  = 0; //不可领取
    const REWARD_STATUS_ALLOW_GAIN = 1; //可领取
    const REWARD_STATUS_HAS_GAIN   = 2; //已领取

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('CoachCardBook');
    }

    /**
     * @desc 教练卡册开关守卫 — 读配置表 functions.coach_card_book
     *       state=1 正常开放, state=0 或记录不存在则关闭
     */
    private function _checkOpen() {
        $funcInfo = Static_Data::getFunctionInfo('coach_card_book');
        if (empty($funcInfo['state'])) {
            E(Constant_Status::ACTIVITY_REWARD_NOT_BEGIN);
        }
    }

    /**
     * @desc 获取卡册列表
     * @param $type
     * @return array
     * @throws Exception
     */
    public function getCardBookList($type=0){
        $this->_checkOpen();

        $list = array();

        //获取等级信息
        $levelInfo = $this->_getLevelInfo();
        if (empty($type)){
            $staticCardBookList = Static_Data::getCoachCardBookList();
        }else{
            $staticCardBookList = Static_Data::getCoachCardBookListByType($type);
        }

        if (!empty($staticCardBookList)){
            foreach ($staticCardBookList as $row){
                $staticCardBookInfo = Static_Data::getCoachCardBookInfo($row['id']);

                $playerCardBookMemberDetailInfo = $this->redis->getPlayerCoachCardBookMemberDetailInfo($this->uid, $row['id']);
                $playerCardBookMemberDetailInfo['num'] = !empty($playerCardBookMemberDetailInfo['num']) ? $playerCardBookMemberDetailInfo['num'] : 0;

                $staticCardBookMemberList = Static_Data::getCoachCardBookMemberList($row['id']);

                $list[] = array(
                    'card_book_id' => $staticCardBookInfo['id'],
                    'title'        => $staticCardBookInfo['title'],
                    'image'        => $staticCardBookInfo['image'],
                    'has_num'      => $playerCardBookMemberDetailInfo['num'],
                    'total_num'    => count($staticCardBookMemberList),
                    'image_arg'    => !empty($staticCardBookInfo['image_arg']) ? json_decode($staticCardBookInfo['image_arg'], true) : [],
                    'quality_list' => !empty($staticCardBookInfo['qualitys']) ? json_decode($staticCardBookInfo['qualitys'], true) : [],
                );
            }
        }

        return array('list' => $list, 'level_info' => $levelInfo);
    }

    /**
     * @desc 获取卡册球员列表
     * @param $cardBookId
     * @param $isReturnFlag int 是否返回红点
     * @return array|int
     * @throws Exception
     */
    public function getCardBookMemberList($cardBookId, $isReturnFlag = 0){
        $this->_checkOpen();

        $list = array();

        $playerCardBookMemberDetailInfo = $this->redis->getPlayerCoachCardBookMemberDetailInfo($this->uid, $cardBookId);
        $playerCardBookMemberDetailInfo['num'] = !empty($playerCardBookMemberDetailInfo['num']) ? $playerCardBookMemberDetailInfo['num'] : 0;

        $staticCardBookMemberList = Static_Data::getCoachCardBookMemberList($cardBookId);
        if (!empty($staticCardBookMemberList)){
            foreach ($staticCardBookMemberList as $row){
                $staticCardBookMemberInfo = Static_Data::getCoachCardBookMemberInfo($cardBookId, $row['card_id']);

                $info = array('card_book_id' => $cardBookId, 'card_id' => $staticCardBookMemberInfo['card_id'], 'reward_list' => array(), 'status' =>  self::REWARD_STATUS_NOT_LIMIT, 'first_get_time' => 0);

                $playerCardBookMemberInfo = $this->redis->getPlayerCoachCardBookMemberInfo($this->uid, $cardBookId, $staticCardBookMemberInfo['card_id']);
                if (!empty($playerCardBookMemberInfo)){
                    //可领取
                    $info['status'] = self::REWARD_STATUS_ALLOW_GAIN;
                    if (!empty($playerCardBookMemberInfo['gain_reward_time'])){
                        //已领取
                        $info['status'] = self::REWARD_STATUS_HAS_GAIN;
                    }

                    //第一次获得时间(图鉴的)
                    $playerCardGroupInfo = Redis('CoachCardGroup')->getPlayerCoachCardGroupInfo($this->uid, $staticCardBookMemberInfo['card_id']);
                    if (!empty($playerCardGroupInfo['create_time'])){
                        $info['first_get_time'] = $playerCardGroupInfo['create_time'];
                    }else{
                        if (!empty($playerCardBookMemberInfo['create_time'])){
                            $info['first_get_time'] = $playerCardBookMemberInfo['create_time'];
                        }
                    }
                }

                if (!empty($staticCardBookMemberInfo['reward_detail_id'])){
                    //获取奖励奖品
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticCardBookMemberInfo['reward_detail_id']);
                    if (!empty($rewardDetailInfo)){
                        $info['reward_list'] = tt_get_view_rewards($rewardDetailInfo['awards']);
                    }
                }

                //红点(可领奖)
                if (!empty($isReturnFlag)){
                    if ($info['status'] == self::REWARD_STATUS_ALLOW_GAIN){
                        return 1;
                    }
                }

                $list[] = $info;
            }
        }

        if (!empty($isReturnFlag)){
            return 0;
        }

        $targetInfo = $this->getCardBookTaskList($cardBookId, 1);
        if (!empty($targetInfo)){
            $targetInfo['has_num'] = $playerCardBookMemberDetailInfo['num'];
            unset($targetInfo['id'], $targetInfo['reward_list']);
        }

        return array('list' => $list, 'target_info' => $targetInfo);
    }

    /**
     * @desc 获取等级信息
     * @return array|bool|int|string
     * @throws Exception
     */
    private function _getLevelInfo(){
        //获取玩家卡册信息
        $playerCardBookInfo = $this->redis->getPlayerCoachCardBookInfo($this->uid);
        $levelInfo['level'] = !empty($playerCardBookInfo['level']) ? $playerCardBookInfo['level'] : 0;
        $levelInfo['point'] = !empty($playerCardBookInfo['point']) ? $playerCardBookInfo['point'] : 0;

        $levelInfo['next_level_point'] = 0;//下一等级需要的点数
        $levelInfo['curr_level_point'] = 0;//当前等级需要的点数

        //获取当前等级的信息
        if (!empty($levelInfo['level'])){
            //获取等级信息
            $staticLevelInfo = Static_Data::getCoachCardBookLevelInfo($levelInfo['level']);
            $levelInfo['curr_level_point'] = $staticLevelInfo['num'];
        }

        $nextLevel = $levelInfo['level'] + 1;
        $staticLevelInfo = Static_Data::getCoachCardBookLevelInfo($nextLevel);
        $levelInfo['is_last_level'] = 0;
        if (!empty($staticLevelInfo)){
            $levelInfo['next_level_point'] = $staticLevelInfo['num'];
        }else{
            $levelInfo['is_last_level'] = 1;
        }

        return $levelInfo;
    }

    /**
     * @desc 根据收集点获取等级
     * @param $point
     * @return int
     * @throws Exception
     */
    public function getLevel($point){
        $level = 0;
        $levelList = Static_Data::getCoachCardBookLevelList();
        if (!empty($levelList)){
            foreach ($levelList as $levelRow){
                $staticCardBookLevelInfo = Static_Data::getCoachCardBookLevelInfo($levelRow['id']);
                if ($point >= $staticCardBookLevelInfo['num'] && $level < $levelRow['id']){
                    $level = $levelRow['id'];
                }
            }
        }

        return $level;
    }

    /**
     * @desc 领取卡册球员奖励
     * @param $cardBookId
     * @param $cardId
     * @return array
     * @throws Exception
     */
    public function gainCardBookMemberReward($cardBookId, $cardId){
        $this->_checkOpen();

        $this->addLock();

        //获取卡册球员信息
        $staticCardBookMemberInfo = Static_Data::getCoachCardBookMemberInfo($cardBookId, $cardId);
        if (empty($staticCardBookMemberInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        if (empty($staticCardBookMemberInfo['reward_detail_id'])){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取奖励奖品
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticCardBookMemberInfo['reward_detail_id']);
        if (empty($rewardDetailInfo)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取玩家卡册球员信息
        $playerCardBookMemberInfo = $this->redis->getPlayerCoachCardBookMemberInfo($this->uid, $staticCardBookMemberInfo['card_book_id'], $staticCardBookMemberInfo['card_id']);

        //是否获得该卡牌
        if (empty($playerCardBookMemberInfo)){
            E(Constant_Status::CARD_BOOK_MEMBER_NOT_ENOUGH);
        }

        //是否已领奖
        if (!empty($playerCardBookMemberInfo['gain_reward_time'])){
            E(Constant_Status::CARD_BOOK_MEMBER_REWARD_HAS_GIAN);
        }

        //--1.设置玩家卡册球员信息
        $this->redis->setPlayerCoachCardBookMemberInfo($this->uid, $staticCardBookMemberInfo['card_book_id'], $staticCardBookMemberInfo['card_id'], array('gain_reward_time' => tt_time()), $this->playerExpireTime);

        //--2.领取奖励
        $exchange = array();
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeRes = M('User_Player')->exchange($exchange);

        $result = array(
            'exchange'   => $exchangeRes,
        );

        //更新卡册红点
        M('User_Flag')->triggerFlag($this->uid, 'coachCardBook');

        return $result;
    }

    /**
     * @desc 一键领取卡册球员奖励
     * @param $cardBookId
     * @return array
     * @throws Exception
     */
    public function oneKeyMemberReward($cardBookId){
        $this->_checkOpen();

        $this->addLock();

        $exchange = array();

        $staticCardBookMemberList = Static_Data::getCoachCardBookMemberList($cardBookId);
        if (!empty($staticCardBookMemberList)){
            foreach ($staticCardBookMemberList as $row){
                $staticCardBookMemberInfo = Static_Data::getCoachCardBookMemberInfo($cardBookId, $row['card_id']);

                if (!empty($staticCardBookMemberInfo['reward_detail_id'])){
                    $playerCardBookMemberInfo = $this->redis->getPlayerCoachCardBookMemberInfo($this->uid, $cardBookId, $staticCardBookMemberInfo['card_id']);
                    if (empty($playerCardBookMemberInfo) || !empty($playerCardBookMemberInfo['gain_reward_time'])){
                        continue;
                    }

                    //获取奖励奖品
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticCardBookMemberInfo['reward_detail_id']);
                    if (!empty($rewardDetailInfo)){
                        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
                    }

                    //--1.设置玩家卡册球员信息
                    $this->redis->setPlayerCoachCardBookMemberInfo($this->uid, $staticCardBookMemberInfo['card_book_id'], $staticCardBookMemberInfo['card_id'], array('gain_reward_time' => tt_time()), $this->playerExpireTime);
                }
            }
        }

        //修改玩家资源奖励
        $exchangeRes = M('User_Player')->exchange($exchange);

        //更新卡册红点
        M('User_Flag')->triggerFlag($this->uid, 'coachCardBook');

        $result = array(
            'exchange'   => $exchangeRes,
        );

        return $result;
    }

    /**
     * @desc 获取等级奖励列表
     * @param $isReturnFlag int 是否返回红点
     * @return array|int
     * @throws Exception
     */
    public function getLevelRewardList($isReturnFlag = 0){
        $this->_checkOpen();

        //获取玩家卡册信息
        $playerCardBookInfo = $this->redis->getPlayerCoachCardBookInfo($this->uid);
        $playerCardBookInfo['level'] = !empty($playerCardBookInfo['level']) ? $playerCardBookInfo['level'] : 0;

        $list = array();

        $staticCardBookLevelList = Static_Data::getCoachCardBookLevelList();
        if (!empty($staticCardBookLevelList)){
            foreach ($staticCardBookLevelList as $staticCardBookLevelRow){
                $staticLevelInfo = Static_Data::getCoachCardBookLevelInfo($staticCardBookLevelRow['id']);
                if (!empty($staticLevelInfo['reward_detail_id'])){
                    $info = array('level' => $staticCardBookLevelRow['id'], 'reward_list' => array(), 'status' =>  self::REWARD_STATUS_NOT_LIMIT);

                    //获取奖励奖品
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticLevelInfo['reward_detail_id']);
                    if (!empty($rewardDetailInfo)){
                        $info['reward_list'] = tt_get_view_rewards($rewardDetailInfo['awards']);
                    }

                    if ($playerCardBookInfo['level'] >= $staticCardBookLevelRow['id']){
                        //可领取
                        $info['status'] = self::REWARD_STATUS_ALLOW_GAIN;

                        //获取玩家卡册等级信息
                        $playerCardBookLevelInfo = $this->redis->getPlayerCoachCardBookLevelInfo($this->uid, $staticCardBookLevelRow['id']);
                        if (!empty($playerCardBookLevelInfo['gain_reward_time'])){
                            //已领取
                            $info['status'] = self::REWARD_STATUS_HAS_GAIN;
                        }
                    }

                    //红点(可领取)
                    if (!empty($isReturnFlag) && $info['status'] == self::REWARD_STATUS_ALLOW_GAIN){
                        return 1;
                    }

                    $list[] = $info;
                }
            }
        }

        if (!empty($isReturnFlag)){
            return 0;
        }

        return array('list' => $list);
    }

    /**
     * @desc 领取等级奖励
     * @param $level
     * @return mixed
     * @throws Exception
     */
    public function gainLevelReward($level){
        $this->_checkOpen();

        $this->addLock();

        //获取卡册等级信息
        $staticLevelInfo = Static_Data::getCoachCardBookLevelInfo($level);
        if (empty($staticLevelInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        if (empty($staticLevelInfo['reward_detail_id'])){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取奖励奖品
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticLevelInfo['reward_detail_id']);
        if (empty($rewardDetailInfo)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取玩家卡册信息
        $playerCardBookInfo = $this->redis->getPlayerCoachCardBookInfo($this->uid);
        $playerCardBookInfo['level'] = !empty($playerCardBookInfo['level']) ? $playerCardBookInfo['level'] : 0;

        //是否等级未达标
        if ($playerCardBookInfo['level'] < $level){
            E(Constant_Status::CARD_BOOK_LEVEL_NOT_ENOUGH);
        }

        //获取玩家卡册等级信息
        $playerCardBookLevelInfo = $this->redis->getPlayerCoachCardBookLevelInfo($this->uid, $level);
        //是否已领奖
        if (!empty($playerCardBookLevelInfo['gain_reward_time'])){
            E(Constant_Status::CARD_BOOK_LEVEL_REWARD_HAS_GIAN);
        }

        //--1.设置玩家卡册球员信息
        $this->redis->setPlayerCoachCardBookLevelInfo($this->uid, $level, array('gain_reward_time' => tt_time()), $this->playerExpireTime);

        //--2.领取奖励
        $exchange = array();
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeRes = M('User_Player')->exchange($exchange);

        $result = array(
            'exchange'   => $exchangeRes,
        );

        //更新卡册红点
        M('User_Flag')->triggerFlag($this->uid, 'coachCardBook');

        return $result;
    }

    /**
     * @desc 一键领取等级奖励
     * @return array
     * @throws Exception
     */
    public function oneKeyLevelReward(){
        $this->_checkOpen();

        $this->addLock();

        $exchange = array();

        //获取玩家卡册信息
        $playerCardBookInfo = $this->redis->getPlayerCoachCardBookInfo($this->uid);
        $playerCardBookInfo['level'] = !empty($playerCardBookInfo['level']) ? $playerCardBookInfo['level'] : 0;

        $staticCardBookLevelList = Static_Data::getCoachCardBookLevelList();
        if (!empty($staticCardBookLevelList)){
            foreach ($staticCardBookLevelList as $staticCardBookLevelRow){
                $staticLevelInfo = Static_Data::getCoachCardBookLevelInfo($staticCardBookLevelRow['id']);
                if (!empty($staticLevelInfo['reward_detail_id'])){
                    //等级足够
                    if ($playerCardBookInfo['level'] >= $staticCardBookLevelRow['id']){
                        //获取玩家卡册等级信息
                        $playerCardBookLevelInfo = $this->redis->getPlayerCoachCardBookLevelInfo($this->uid, $staticCardBookLevelRow['id']);
                        //未领奖
                        if (empty($playerCardBookLevelInfo['gain_reward_time'])){
                            //获取奖励奖品
                            $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticLevelInfo['reward_detail_id']);
                            if (!empty($rewardDetailInfo)){
                                tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
                            }

                            //--1.设置玩家卡册球员信息
                            $this->redis->setPlayerCoachCardBookLevelInfo($this->uid, $staticCardBookLevelRow['id'], array('gain_reward_time' => tt_time()), $this->playerExpireTime);
                        }
                    }
                }
            }
        }

        $exchangeRes = M('User_Player')->exchange($exchange);

        $result = array(
            'exchange'   => $exchangeRes,
        );

        //更新卡册红点
        M('User_Flag')->triggerFlag($this->uid, 'coachCardBook');

        return $result;
    }

    /**
     * @desc 获取任务列表
     * @param $cardBookId       int 卡册id
     * @param $isReturnFlag     int 是否只返回领奖状态 1:返回信息包含未领奖 2:只返回可领奖状态
     * @throws Exception
     * @return array|int
     */
    public function getCardBookTaskList($cardBookId, $isReturnFlag=0){
        $this->_checkOpen();

        //获取玩家卡册详细信息
        $playerCardBookMemberDetailInfo = $this->redis->getPlayerCoachCardBookMemberDetailInfo($this->uid, $cardBookId);
        $playerCardBookMemberDetailInfo['num'] = !empty($playerCardBookMemberDetailInfo['num']) ? $playerCardBookMemberDetailInfo['num'] : 0;

        //获取卡册任务列表
        $staticTaskList = Static_Data::getCoachCardBookTaskList($cardBookId);

        $returnTaskInfo = array();

        $list = array();
        if (!empty($staticTaskList)){
            foreach ($staticTaskList as $staticTaskRow){

                //获取卡册任务信息
                $staticTaskInfo = Static_Data::getCoachCardBookTaskInfo($staticTaskRow['id']);

                $info = array('id' => $staticTaskRow['id'], 'condition_num' => $staticTaskInfo['num'],'reward_list' => array(), 'status' =>  self::REWARD_STATUS_NOT_LIMIT);

                if (!empty($staticTaskInfo['reward_detail_id'])){
                    //获取奖励奖品
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticTaskInfo['reward_detail_id']);
                    if (!empty($rewardDetailInfo)){
                        $info['reward_list'] = tt_get_view_rewards($rewardDetailInfo['awards']);
                    }
                }

                if ($playerCardBookMemberDetailInfo['num'] >= $staticTaskInfo['num']){
                    //可领取
                    $info['status'] = self::REWARD_STATUS_ALLOW_GAIN;

                    //获取玩家卡册任务信息
                    $playerCardBookTaskInfo = $this->redis->getPlayerCoachCardBookTaskInfo($this->uid, $staticTaskRow['id']);
                    if (!empty($playerCardBookTaskInfo['gain_reward_time'])){
                        //已领取
                        $info['status'] = self::REWARD_STATUS_HAS_GAIN;
                    }
                }

                //返回领奖状态
                if (!empty($isReturnFlag)){
                    if ($isReturnFlag == 1){
                        if (in_array($info['status'], [self::REWARD_STATUS_NOT_LIMIT, self::REWARD_STATUS_ALLOW_GAIN])){
                            return $info;
                        }
                        $returnTaskInfo = $info;
                    }else{
                        //红点(可领取)
                        if ($info['status'] == self::REWARD_STATUS_ALLOW_GAIN){
                            return 1;
                        }
                    }
                }

                $list[] = $info;
            }
        }

        //返回领奖状态
        if (!empty($isReturnFlag)){
            if ($isReturnFlag == 1){
                return $returnTaskInfo;
            }else{
                return 0;
            }
        }

        return array('list' => $list);
    }

    /**
     * @desc 领取卡册任务奖励
     * @param $taskId int 任务id
     * @return mixed
     * @throws Exception
     */
    public function gainCardBookTaskReward($taskId){
        $this->_checkOpen();

        $this->addLock();

        //获取卡册任务信息
        $staticTaskInfo = Static_Data::getCoachCardBookTaskInfo($taskId);
        if (empty($staticTaskInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        if (empty($staticTaskInfo['reward_detail_id'])){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取奖励奖品
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticTaskInfo['reward_detail_id']);
        if (empty($rewardDetailInfo)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取玩家卡册任务信息
        $playerCardBookTaskInfo = $this->redis->getPlayerCoachCardBookTaskInfo($this->uid, $taskId);
        //是否已领奖
        if (!empty($playerCardBookTaskInfo['gain_reward_time'])){
            E(Constant_Status::CARD_BOOK_TASK_REWARD_HAS_GIAN);
        }

        //获取玩家卡册详细信息
        $playerCardBookMemberDetailInfo = $this->redis->getPlayerCoachCardBookMemberDetailInfo($this->uid, $staticTaskInfo['card_book_id']);
        $playerCardBookMemberDetailInfo['num'] = !empty($playerCardBookMemberDetailInfo['num']) ? $playerCardBookMemberDetailInfo['num'] : 0;

        //是否满足条件
        if ($playerCardBookMemberDetailInfo['num'] < $staticTaskInfo['num']){
            E(Constant_Status::CARD_BOOK_TASK_REWARD_NOT_ENOUGH);
        }

        //--1.设置玩家领奖信息
        $this->redis->setPlayerCoachCardBookTaskInfo($this->uid, $taskId, array('gain_reward_time' => tt_time()), $this->playerExpireTime);

        //--2.领取奖励
        $exchange = array();
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeRes = M('User_Player')->exchange($exchange);

        $result = array(
            'exchange'   => $exchangeRes,
        );

        //更新卡册红点
        M('User_Flag')->triggerFlag($this->uid, 'coachCardBook');

        return $result;
    }

    /**
     * @desc 一键领取卡册任务奖励
     * @param $cardBookId
     * @return array
     * @throws Exception
     */
    public function oneKeyTaskReward($cardBookId){
        $this->_checkOpen();

        $this->addLock();

        $exchange = array();

        //获取玩家卡册详细信息
        $playerCardBookMemberDetailInfo = $this->redis->getPlayerCoachCardBookMemberDetailInfo($this->uid, $cardBookId);
        $playerCardBookMemberDetailInfo['num'] = !empty($playerCardBookMemberDetailInfo['num']) ? $playerCardBookMemberDetailInfo['num'] : 0;

        //获取卡册任务列表
        $staticTaskList = Static_Data::getCoachCardBookTaskList($cardBookId);
        if (!empty($staticTaskList)){
            foreach ($staticTaskList as $staticTaskRow){

                //获取卡册任务信息
                $staticTaskInfo = Static_Data::getCoachCardBookTaskInfo($staticTaskRow['id']);

                if ($playerCardBookMemberDetailInfo['num'] >= $staticTaskInfo['num']){
                    //获取玩家卡册任务信息
                    $playerCardBookTaskInfo = $this->redis->getPlayerCoachCardBookTaskInfo($this->uid, $staticTaskRow['id']);
                    if (empty($playerCardBookTaskInfo['gain_reward_time'])){
                        if (!empty($staticTaskInfo['reward_detail_id'])){
                            //获取奖励奖品
                            $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticTaskInfo['reward_detail_id']);

                            if (!empty($rewardDetailInfo)){
                                tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
                            }

                            //--1.设置玩家领奖信息
                            $this->redis->setPlayerCoachCardBookTaskInfo($this->uid, $staticTaskRow['id'], array('gain_reward_time' => tt_time()), $this->playerExpireTime);
                        }
                    }
                }
            }
        }

        //修改玩家资源奖励
        $exchangeRes = M('User_Player')->exchange($exchange);

        $result = array(
            'exchange'   => $exchangeRes,
        );

        //更新卡册红点
        M('User_Flag')->triggerFlag($this->uid, 'coachCardBook');

        return $result;
    }

    /**
     * @desc 添加卡牌进入卡册触发
     * @param $playerId
     * @param $staticCardId
     * @param $isLogin
     */
    public function triggerAddCoachCardBook($playerId, $staticCardId, $isLogin = 0){
        $data = array(
            'player_id' => $playerId,
            'card_id'   => $staticCardId,
            'is_login'  => $isLogin,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'addCoachCardBook', $data);
    }

    /**
     * @desc 添加卡牌进入卡册
     * @param $playerId
     * @param $cardId
     * @param $isLogin
     * @return bool
     * @throws Exception
     */
    public function queueAddCoachCardBook($playerId, $cardId, $isLogin=0){

        if (empty($playerId) || empty($cardId)){
            return false;
        }

        $staticCardInfo = Static_Data::getCoachCardInfo($cardId);
        if (empty($staticCardInfo)){
            return false;
        }

        //获取卡册收集点列表
        $staticCardBookPointList = Static_Data::getCoachCardBookPointList();

        //根据卡牌id获取卡册列表
        $staticCardBookListByCardId = Static_Data::getCoachCardBookListByCardId($cardId);
        if (!empty($staticCardBookListByCardId)){
            //获取玩家卡册信息
            $playerCardBookInfo = $this->redis->getPlayerCoachCardBookInfo($playerId);
            $playerCardBookInfo['level'] = !empty($playerCardBookInfo['level']) ? $playerCardBookInfo['level'] : 0;
            $playerCardBookInfo['point'] = !empty($playerCardBookInfo['point']) ? $playerCardBookInfo['point'] : 0;

            //设置玩家卡册信息
            $updatePlayerCardBookData = array('total_num' => 0, 'point' => 0);

            foreach ($staticCardBookListByCardId as $cardBookId){
                //获取玩家卡册球员信息
                $playerCardBookMemberInfo = $this->redis->getPlayerCoachCardBookMemberInfo($playerId, $cardBookId, $staticCardInfo['id']);
                if (empty($playerCardBookMemberInfo)){
                    //设置玩家卡册球员信息
                    $this->redis->setPlayerCoachCardBookMemberInfo($playerId, $cardBookId, $staticCardInfo['id'], array('create_time' => tt_time()), $this->playerExpireTime);
                    //设置玩家卡册详细信息
                    $this->redis->setPlayerCoachCardBookMemberDetailInfo($playerId, $cardBookId, array('num' => 1), $this->playerExpireTime);
                    //添加玩家卡册卡牌列表
                    $this->redis->addPlayerCoachCardBookCardList($playerId, $cardBookId, $cardId, $this->playerExpireTime);
                    //设置玩家卡册信息
                    $updatePlayerCardBookData['total_num'] ++;

                    //新增收集点
                    $point = 0;
                    foreach ($staticCardBookPointList as $staticCardBookPointRow){
                        if ($staticCardInfo['ability'] >= $staticCardBookPointRow['ability_min'] && $staticCardInfo['ability'] <= $staticCardBookPointRow['ability_max']){
                            $point = $staticCardBookPointRow['num'];
                            break;
                        }
                    }

                    if (!empty($point)){
                        $updatePlayerCardBookData['point'] += $point;
                    }
                }
            }

            //获取新等级
            $newLevel = $this->getLevel($playerCardBookInfo['point'] + $updatePlayerCardBookData['point']);
            if ($playerCardBookInfo['level'] != $newLevel){
                $updatePlayerCardBookData['level'] = $newLevel;
            }

            //设置玩家卡册信息
            $this->redis->setPlayerCoachCardBookInfo($playerId, $updatePlayerCardBookData, $this->playerExpireTime);
        }

        //更新卡册红点(这里不触发红点，改成心跳触发)
        /*if (empty($isLogin)){
            M('User_Flag')->triggerFlag($playerId, 'coachCardBook');
        }*/

        Redis()->commitMulti();
    }

    /**
     * @desc 添加卡牌进入卡册触发(登陆)
     * @param $playerId
     */
    public function triggerLoginCoachCardBook($playerId){
        $data = array(
            'player_id'  => $playerId,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'loginCoachCardBook', $data);
    }

    /**
     * @desc 登陆触发
     * @param $playerId
     * @return bool
     * @throws Exception
     */
    public function queueLoginCoachCardBook($playerId){
        if (empty($playerId)){
            return false;
        }

        //玩家图鉴
        $playerCardGroupList = Redis('CoachCardGroup')->getPlayerCoachCardGroupList($playerId);

        $cardIdArr = array();

        if (!empty($playerCardGroupList)){
            $nowTime = tt_time();
            $staticCardBookList = Static_Data::getCoachCardBookList();

            if (!empty($staticCardBookList)){
                foreach ($staticCardBookList as $staticCardBookRow){
                    $staticCardBookInfo = Static_Data::getCoachCardBookInfo($staticCardBookRow['id']);

                    //活动
                    if(!empty($staticCardBookInfo['activity_id'])) {
                        $isActive = 0;
                        $activityInfo = Static_Data::getActivityInfo($staticCardBookInfo['activity_id']);
                        if(!empty($activityInfo['state']) && $nowTime >= $activityInfo['start_time'] && $nowTime <= $activityInfo['reward_end_time']) {
                            $isActive = 1;
                        }
                    }else{
                        $isActive = 1;
                    }

                    if ($isActive){
                        $playerCardBookCardList = $this->redis->getPlayerCoachCardBookCardList($playerId, $staticCardBookRow['id']);
                        if (!empty($playerCardBookCardList)){
                            $res = array_diff($playerCardGroupList, $playerCardBookCardList);
                        }else{
                            $res = $playerCardGroupList;
                        }

                        if (!empty($res)){
                            foreach ($res as $cardId){
                                $cardIdArr[$cardId] = $cardId;
                            }
                        }
                    }
                }
            }
        }

        if (!empty($cardIdArr)){
            foreach ($cardIdArr as $cardId){
                $this->queueAddCoachCardBook($playerId, $cardId, 1);
            }

            M('User_Flag')->triggerFlag($playerId, 'coachCardBook');
            Redis()->commitMulti();
        }
    }

    /**
     * @desc 更新红点
     * @return array
     * @throws Exception
     */
    public function queueUpdateFlag(){
        $data = array('level' => 0,'type_list' => array(), 'book_list' => array());
        //可领取等级奖励
        $data['level'] = $this->getLevelRewardList(1);

        //获取卡册类型列表
        $typeList = Static_Data::getCoachCardBookTypeList();
        foreach ($typeList as $typeRow) {
            //根据类型获取卡册列表
            $list = Static_Data::getCoachCardBookListByType($typeRow['type']);
            if (!empty($list)){
                foreach ($list as $row){
                    //卡牌任务红点
                    if (empty($data['type_list'][$typeRow['type']]['task'])){
                        $data['type_list'][$typeRow['type']]['task'] = $this->getCardBookTaskList($row['id'], 2);
                    }

                    //卡牌球员红点
                    if (empty($data['type_list'][$typeRow['type']]['member'])){
                        $data['type_list'][$typeRow['type']]['member'] = $this->getCardBookMemberList($row['id'], 1);
                    }

                    //本类型有红点后，则跳出本类型循环
                    if (!empty($data['type_list'][$typeRow['type']]['task']) && !empty($data['type_list'][$typeRow['type']]['member'])){
                        break;
                    }
                }
            }
        }

        $cardBookList = Static_Data::getCoachCardBookList();
        foreach ($cardBookList as $cardBookRow) {
            //卡牌任务红点
            $data['book_list'][$cardBookRow['id']]['task'] = $this->getCardBookTaskList($cardBookRow['id'], 2);
            //卡牌球员红点
            $data['book_list'][$cardBookRow['id']]['member'] = $this->getCardBookMemberList($cardBookRow['id'], 1);
        }

        M('User_Flag')->setPlayerFlag(['coach_card_book' => $data]);

        Redis()->commitMulti();

        return array('coach_card_book' => $data);
    }
}

