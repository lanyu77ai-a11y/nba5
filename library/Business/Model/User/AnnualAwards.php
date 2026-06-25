<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:AnnualAwards.php
 * 摘    要: 年度颁奖典礼model
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/4/19
 */
class Model_User_AnnualAwards extends Model_User_Activity {

    const TYPE_BEST_DEFENSIVE_TEAM   = 1;//最佳防守阵容
    const TYPE_BEST_ROOKIE_TEAM      = 2;//最佳新秀阵容
    const TYPE_BEST_TEAM             = 3;//最佳阵容
    const TYPE_BEST_COACH            = 4;//最佳教练
    const TYPE_BEST_DEFENSIVE_MEMBER = 5;//最佳防守球员
    const TYPE_BEST_ROOKIE_MEMBER    = 6;//最佳新秀球员
    const TYPE_BEST_BEST_MEMBER      = 7;//最佳球员

    const TYPE_POSITION_GUARD   = 10;//后卫
    const TYPE_POSITION_FORWARD = 20;//前锋
    const TYPE_POSITION_CENTRE  = 30;//中锋

    const LINEUP_MEMBER_NUM     = 5;

    const REWARD_STATUS_NOT_LIMIT  = 0; //不可领取
    const REWARD_STATUS_ALLOW_GAIN = 1; //可领取
    const REWARD_STATUS_HAS_GAIN   = 2; //已领取

    //各奖项类型
    const REWARD_TYPES = array(
        self::TYPE_BEST_DEFENSIVE_TEAM,
        self::TYPE_BEST_ROOKIE_TEAM,
        self::TYPE_BEST_TEAM,
        self::TYPE_BEST_COACH,
        self::TYPE_BEST_DEFENSIVE_MEMBER,
        self::TYPE_BEST_ROOKIE_MEMBER,
        self::TYPE_BEST_BEST_MEMBER,
    );

    /** @var Model_Redis_AnnualAwards $redis */
    private $redis;

    private int $bigServerId = 0;

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('AnnualAwards');
        $this->bigServerId = C('APP_INFO.server_id');
    }

    /**
     * @desc 获取当前期次信息
     * @param $activityId int 活动ID
     * @return int|array 期次信息
     * @throws Exception
     */
    private function _getActivityInfo($activityId){
        $time = tt_time();
        $activityInfo = $this->getActivityInfo($activityId);
        if(empty($activityInfo)) {
            E(Constant_Status::PARAM_ERROR);
        }
        //验证活动类型
        if ($activityInfo['type'] != Constant_Param::ACTIVITY_ANNUAL_AWARDS){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $res = array(
            'id'                => $activityInfo['id'],
            'pid'               => $activityInfo['pid'],
            'type'              => $activityInfo['type'],
            'group'             => $activityInfo['group'],
            'batch_no'          => $activityInfo['batch_no'],
            'start_time'        => $activityInfo['start_time'],
            'end_time'          => $activityInfo['end_time'],
            'reward_start_time' => $activityInfo['reward_start_time'],
            'reward_end_time'   => $activityInfo['reward_end_time'],
            'is_ongoing'        => ($time <= $activityInfo['end_time']) ? 1 : 0,//活动是否进行中，
            'server_group_ids'  => $activityInfo['server_group_ids'],
        );

        return $res;
    }
    /**
     * @desc 首页信息
     * @param $activityId int 活动ID
     * @param $typeId
     * @return bool|int|array
     * @throws Exception
     */
    public function index($activityId, $typeId=0){
        if(empty($activityId) || !tt_is_int($activityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        //获取期次信息
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_ANNUAL_AWARDS, 'reward_end_time');

        //获取跨服组ID
        $serverGroupStr = $this->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);

        //获取配置信息
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ANNUAL_AWARDS, true);

        $annualAwardsTypeInfo = $accountInfo = array();
        if (!empty($typeId)){
            $currentAnnualAwardsType = Static_Data::getAnnualAwardsTypeInfo($typeId);
            if (empty($currentAnnualAwardsType['type']) || !in_array($currentAnnualAwardsType['type'], self::REWARD_TYPES)){
                E(Constant_Status::PARAM_ERROR);
            }

            if ($currentAnnualAwardsType['activity_id'] != $activityId){
                E(Constant_Status::PARAM_ERROR);
            }
        }else{
            //获取当前颁奖典礼类型
            $annualAwardsTypeInfo = $this->getAnnualAwardsType($activityId);
            $currentAnnualAwardsType = $annualAwardsTypeInfo['current'];
        }

        //获取玩家道具
        if (!empty($currentAnnualAwardsType['cost_item_id'])){
            //获取道具静态数据
            $accountInfo['item'][$currentAnnualAwardsType['cost_item_id']] = M('User_PlayerBag')->getItemNum($currentAnnualAwardsType['cost_item_id']);
        }

        $lastSelectCards = array();
        $cardResult = array();
        //获取所选择的卡牌
        $playerSelectCardRes = $this->getSelectCard($this->bigServerId, $this->uid, $activityId, $activityInfo['batch_no'], $currentAnnualAwardsType['id']);

        $playerVoteNum = !empty($playerSelectCardRes['vote_num']) ? $playerSelectCardRes['vote_num'] : 0;

        $currTime = tt_time();
        //是否有结果
        $voteCardResultCount = $this->getVoteCardResultCount($activityId, $activityInfo['batch_no'], $serverGroupStr, $currentAnnualAwardsType['id']);

        //未结束则显示玩家的卡牌
        if ($currTime < $currentAnnualAwardsType['end_time']  || empty($voteCardResultCount)){

            if (!empty($playerSelectCardRes['vote_cards'])){
                $voteCardsRes = $playerSelectCardRes['vote_cards'];
            }

            //未选择的情况，默认保存一套
            if (empty($voteCardsRes)){
                $voteCardsRes = $this->getDefaultLineupCard($activityId, $currentAnnualAwardsType['id'], $currentAnnualAwardsType['type']);
                if (!empty($voteCardsRes)){
                    //--1.设置玩家年度颁奖典礼投票信息
                    $this->addLock();
                    $this->redis->setPlayerAnnualAwardsVoteInfo($this->bigServerId, $this->uid, $activityId, $activityInfo['batch_no'], $currentAnnualAwardsType['id'], array('vote_cards' => json_encode($voteCardsRes)), $this->playerExpireTime);
                }
            }

            if (in_array($currentAnnualAwardsType['type'], array(self::TYPE_BEST_DEFENSIVE_TEAM, self::TYPE_BEST_ROOKIE_TEAM, self::TYPE_BEST_TEAM))){
                foreach ($voteCardsRes as $no => $cardIdArr){
                    foreach ($cardIdArr as $cardId){
                        $row = array('card_id' => $cardId);
                        $lastSelectCards[$no][] = $row;
                    }
                }
            }else{
                foreach ($voteCardsRes as $cardId){
                    $row = array('card_id' => $cardId);
                    $lastSelectCards[] = $row;
                }
            }
        }else{//已结束
            $cardResult = $this->getVoteCardResultFormat($activityId, $activityInfo['batch_no'], $serverGroupStr, $currentAnnualAwardsType['id'], $currentAnnualAwardsType['type']);
        }

        if (empty($config['integral_config'][$currentAnnualAwardsType['type']])){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取可投票红点
        $redInfo['vote'] = $this->getVoteRed($activityId);
        //获取任务红点
        $redInfo['task'] = $this->getTaskRed($activityId);

        return array(
            'current_id'        => $currentAnnualAwardsType['id'],
            'list'              => !empty($annualAwardsTypeInfo['list']) ? $annualAwardsTypeInfo['list'] : array(),
            'account_info'      => $accountInfo,
            'integral_type_arr' => $config['integral_config'],
            'last_select_cards' => $lastSelectCards,
            'player_vote_num'   => $playerVoteNum,
            'card_result'       => $cardResult,
            'activity_info'     => array('content' => $activityInfo['content']),
            'red_info'          => $redInfo,
        );
    }

    /**
     * @desc 获取玩家选择的卡牌
     * @param $activityId
     * @param $typeId
     * @return array
     * @throws Exception
     */
    public function getPlayerSelect($activityId, $typeId){
        //获取期次信息
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_ANNUAL_AWARDS, 'reward_end_time');

        $lastSelectCards = array();

        //获取所选择的卡牌
        $playerSelectCardRes = $this->getSelectCard($this->bigServerId, $this->uid, $activityId, $activityInfo['batch_no'], $typeId);

        $voteNum = !empty($playerSelectCardRes['vote_num']) ? $playerSelectCardRes['vote_num'] : 0;

        //获取年度颁奖典礼类型信息
        $staticAnnualAwardsTypeInfo = Static_Data::getAnnualAwardsTypeInfo($typeId);

        if (!empty($playerSelectCardRes['vote_cards'])){
            $voteCardsRes = $playerSelectCardRes['vote_cards'];

            if (in_array($staticAnnualAwardsTypeInfo['type'], array(self::TYPE_BEST_DEFENSIVE_TEAM, self::TYPE_BEST_ROOKIE_TEAM, self::TYPE_BEST_TEAM))){
                foreach ($voteCardsRes as $no => $cardIdArr){
                    foreach ($cardIdArr as $cardId){
                        $row = array('card_id' => $cardId);
                        $lastSelectCards[$no][] = $row;
                    }
                }
            }else{
                foreach ($voteCardsRes as $cardId){
                    $row = array('card_id' => $cardId);
                    $lastSelectCards[] = $row;
                }
            }
        }

        return array(
            'last_select_cards' => $lastSelectCards,
            'allow_vote_num'    => $voteNum
        );
    }

    /**
     * @desc 获取球员列表
     * @param $activityId
     * @param $typeId
     * @return array|int
     * @throws Exception
     */
    public function getCardList($activityId, $typeId) {
        $staticAnnualAwardsTypeInfo = Static_Data::getAnnualAwardsTypeInfo($typeId);
        if (empty($staticAnnualAwardsTypeInfo['type']) || !in_array($staticAnnualAwardsTypeInfo['type'], self::REWARD_TYPES)){
            E(Constant_Status::PARAM_ERROR);
        }

        if ($staticAnnualAwardsTypeInfo['activity_id'] != $activityId){
            E(Constant_Status::PARAM_ERROR);
        }

        $staticAnnualAwardsCardList = Static_Data::getAnnualAwardsCardList($activityId, $typeId);

        $list = array();
        foreach ($staticAnnualAwardsCardList as $row) {
            $list[] = array('card_id' => $row['card_id']);
        }

        return $list;
    }

    /**
     * @desc 保存所选卡牌
     * @param $activityId
     * @param $cards array [1 => [1,2,3,0,0], 2 => [1,2,0,0,0], 3 => [1,2,0,0,0]] 1=阵容1 2=阵容2 3=阵容3,最佳球员 [1,2,0,0,0]、教练、新秀 [1,2,0]
     * @return array|int
     * @throws Exception
     */
    public function saveSelectCard($activityId, $cards){
        $this->addLock();

        //获取期次信息
        $activityInfo = $this->_getActivityInfo($activityId);

        //是否活动已结束
        if ($activityInfo['is_ongoing'] != 1){
            E(Constant_Status::ACTIVITY_HAS_END);
        }

        $annualAwardsTypeInfo = $this->getAnnualAwardsType($activityId);

        $currentAnnualAwardsType = $annualAwardsTypeInfo['current'];

        $currTime = time();
        //是否在投票时间范围内
        if ($currTime < $currentAnnualAwardsType['start_time']){
            E(Constant_Status::ANNUAL_AWARDS_VOTE_NOT_START);
        }
        if ($currTime > $currentAnnualAwardsType['end_time']){
            E(Constant_Status::ANNUAL_AWARDS_VOTE_END);
        }

        //获取配置信息
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ANNUAL_AWARDS, true);
        if (empty($config['integral_config'][$currentAnnualAwardsType['type']])){
            E(Constant_Status::CONFIG_ERROR);
        }

        //验证投票卡牌
        $this->_checkCard($activityId, $currentAnnualAwardsType, $cards);

        //--1.设置玩家年度颁奖典礼投票信息
        $this->redis->setPlayerAnnualAwardsVoteInfo($this->bigServerId, $this->uid, $activityId, $activityInfo['batch_no'], $currentAnnualAwardsType['id'], array('vote_cards' => json_encode($cards)), $this->playerExpireTime);

        return true;
    }

    /**
     * @desc 投票
     * @param $activityId
     * @param $num
     * @return array|int
     * @throws Exception
     */
    public function vote($activityId, $num){
        $this->addLock();
        //获取期次信息
        $activityInfo = $this->_getActivityInfo($activityId);

        //是否活动已结束
        if ($activityInfo['is_ongoing'] != 1){
            E(Constant_Status::ACTIVITY_HAS_END);
        }

        $annualAwardsTypeInfo = $this->getAnnualAwardsType($activityId);

        $currentAnnualAwardsType = $annualAwardsTypeInfo['current'];

        $currTime = time();
        //是否在投票时间范围内
        if ($currTime < $currentAnnualAwardsType['start_time']){
            E(Constant_Status::ANNUAL_AWARDS_VOTE_NOT_START);
        }
        if ($currTime > $currentAnnualAwardsType['end_time']){
            E(Constant_Status::ANNUAL_AWARDS_VOTE_END);
        }

        //获取配置信息
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ANNUAL_AWARDS, true);
        if (empty($config['integral_config'][$currentAnnualAwardsType['type']])){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取所选择的卡牌
        $playerSelectCardRes = $this->getSelectCard($this->bigServerId, $this->uid, $activityId, $activityInfo['batch_no'], $currentAnnualAwardsType['id']);
        if (empty($playerSelectCardRes['vote_cards'])){
            E(Constant_Status::ANNUAL_AWARDS_VOTE_CARD_IS_NOT_FULL);
        }

        //验证投票卡牌
        $this->_checkLineupCard($activityId, $currentAnnualAwardsType, $playerSelectCardRes['vote_cards']);

        //--1.消耗资源和获得奖励
        $exchange = array();
        tt_cost_to_exchange(array(array($currentAnnualAwardsType['cost_type'], $currentAnnualAwardsType['cost_item_id'], $currentAnnualAwardsType['cost_num']*$num)), $exchange);
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($currentAnnualAwardsType['reward_detail_id']);
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange, $num);
        $exchangeResult = M("User_Player")->exchange($exchange);

        $expireTime = $this->getExpireTime($currTime, $activityInfo);

        //--投票
        $currTime = tt_time();
        $playerAnnualAwardsVoteInfo = $this->redis->getPlayerAnnualAwardsVoteInfo($this->bigServerId, $this->uid, $activityId, $activityInfo['batch_no'], $currentAnnualAwardsType['id']);
        $playerAnnualAwardsVoteInfo['vote_num'] = !empty($playerAnnualAwardsVoteInfo['vote_num']) ? $playerAnnualAwardsVoteInfo['vote_num'] : 0;

        //玩家投票排名分值
        $playerRankScore = (int)$playerAnnualAwardsVoteInfo['vote_num'] + $num + tt_rank_decimal($currTime);

        //获取跨服组ID
        $serverGroupStr = $this->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);

        //--1.设置年度颁奖典礼玩家投票排名
        $this->redis->setAnnualAwardsPlayerRank($this->bigServerId, $this->uid, $activityId, $activityInfo['batch_no'], $serverGroupStr, $currentAnnualAwardsType['id'], $playerRankScore, $expireTime);

        //--2.设置玩家累计投票数量
        $this->redis->hIncrByPlayerAnnualAwardsVoteInfo($this->bigServerId, $this->uid, $activityId, $activityInfo['batch_no'], $currentAnnualAwardsType['id'], array('vote_num' => $num), $this->playerExpireTime);

        //--3.计数年度颁奖典礼投票信息
        $this->redis->hIncrByAnnualAwardsVoteInfo($activityId, $activityInfo['batch_no'], $serverGroupStr, $currentAnnualAwardsType['id'], array('total_num' => $num), $expireTime);

        $playerInfo = $this->getPlayerInfo($this->uid);
        if(!empty($playerInfo)) {
            $this->redis->setPlayerInfo($this->bigServerId, $this->uid, $playerInfo, $expireTime);
        }

        //触发红点
        M('User_Activity')->triggerFlag($activityInfo['type'], $activityInfo['id'], $activityInfo['pid'], $activityInfo['group']);

        return array(
            'exchange' => $exchangeResult
        );
    }

    /**
     * @desc 验证投票卡牌
     * @param $activityId
     * @param $annualAwardsTypeInfo
     * @param $cards
     * @return int|array
     * @throws Exception
     */
    private function _checkCard($activityId, $annualAwardsTypeInfo, $cards){
        $hasCardIdArr = array();
        //验证阵容
        switch ($annualAwardsTypeInfo['type']){
            case self::TYPE_BEST_DEFENSIVE_TEAM://最佳防守阵容
            case self::TYPE_BEST_ROOKIE_TEAM://最佳新秀阵容
            case self::TYPE_BEST_TEAM://最佳阵容
                //阵容数量
                $lineupNum = ($annualAwardsTypeInfo['type'] == self::TYPE_BEST_TEAM) ? 3 : 2;
                //验证阵容数量
                if (count($cards) != $lineupNum){
                    E(Constant_Status::ANNUAL_AWARDS_VOTE_CARD_IS_NOT_FULL);
                }
                foreach ($cards as $lineupNo => $cardIds){
                    //验证阵容号
                    if (empty($lineupNo)){
                        E(Constant_Status::ANNUAL_AWARDS_VOTE_CARD_IS_NOT_FULL);
                    }
                    //验证阵容的卡牌数量(不可大于上限)
                    if (count($cardIds) > self::LINEUP_MEMBER_NUM || !is_array($cardIds)){
                        E(Constant_Status::ANNUAL_AWARDS_VOTE_CARD_IS_NOT_FULL);
                    }

                    foreach ($cardIds as $pos => $cardId){
                        if (empty($cardId)){
                            continue;
                        }
                        //验证卡牌不可重复
                        if (!is_numeric($cardId) || in_array($cardId, $hasCardIdArr)){
                            E(Constant_Status::ANNUAL_AWARDS_VOTE_CARD_ALREADY_EXIST);
                        }

                        $staticAnnualAwardsCardInfo = Static_Data::getAnnualAwardsCardInfo($activityId, $annualAwardsTypeInfo['id'], $cardId);
                        if (empty($staticAnnualAwardsCardInfo)){
                            E(Constant_Status::PARAM_ERROR);
                        }

                        //球员
                        $cardInfo = Static_Data::getCardInfo($staticAnnualAwardsCardInfo['card_id']);
                        if (empty($cardInfo)){
                            E(Constant_Status::PARAM_ERROR);
                        }
                        $hasCardIdArr[] = $cardId;
                    }
                }
                break;
            case self::TYPE_BEST_COACH://最佳教练
                if (count($cards) > 3){
                    E(Constant_Status::ANNUAL_AWARDS_VOTE_CARD_IS_NOT_FULL);
                }
                foreach ($cards as $pos => $cardId){
                    //验证卡牌不可重复
                    if (!is_numeric($cardId) || in_array($cardId, $hasCardIdArr)){
                        E(Constant_Status::ANNUAL_AWARDS_VOTE_CARD_ALREADY_EXIST);
                    }
                    if (empty($cardId)){
                        continue;
                    }

                    $staticAnnualAwardsCardInfo = Static_Data::getAnnualAwardsCardInfo($activityId, $annualAwardsTypeInfo['id'], $cardId);
                    if (empty($staticAnnualAwardsCardInfo)){
                        E(Constant_Status::PARAM_ERROR);
                    }

                    $hasCardIdArr[] = $cardId;
                }
                break;
            case self::TYPE_BEST_DEFENSIVE_MEMBER://最佳防守球员
            case self::TYPE_BEST_ROOKIE_MEMBER://最佳新秀球员
            case self::TYPE_BEST_BEST_MEMBER://最佳球员
                $cardNum = ($annualAwardsTypeInfo['type'] == self::TYPE_BEST_BEST_MEMBER) ? 5 : 3;

                if (count($cards) > $cardNum){
                    E(Constant_Status::ANNUAL_AWARDS_VOTE_CARD_IS_NOT_FULL);
                }
                foreach ($cards as $pos => $cardId){
                    if (empty($cardId)){
                        continue;
                    }
                    //验证卡牌不可重复
                    if (!is_numeric($cardId) || in_array($cardId, $hasCardIdArr)){
                        E(Constant_Status::ANNUAL_AWARDS_VOTE_CARD_ALREADY_EXIST);
                    }

                    $staticAnnualAwardsCardInfo = Static_Data::getAnnualAwardsCardInfo($activityId, $annualAwardsTypeInfo['id'], $cardId);
                    if (empty($staticAnnualAwardsCardInfo)){
                        E(Constant_Status::PARAM_ERROR);
                    }

                    //球员
                    $cardInfo = Static_Data::getCardInfo($staticAnnualAwardsCardInfo['card_id']);
                    if (empty($cardInfo)){
                        E(Constant_Status::PARAM_ERROR);
                    }

                    $hasCardIdArr[] = $cardId;
                }
                break;
        }
        return true;
    }

    /**
     * @desc 验证投票卡牌
     * @param $activityId
     * @param $annualAwardsTypeInfo
     * @param $cards
     * @return int|array
     * @throws Exception
     */
    private function _checkLineupCard($activityId, $annualAwardsTypeInfo, $cards){
        $res = array();
        $hasCardIdArr = array();
        //验证阵容
        switch ($annualAwardsTypeInfo['type']){
            case self::TYPE_BEST_DEFENSIVE_TEAM://最佳防守阵容
            case self::TYPE_BEST_ROOKIE_TEAM://最佳新秀阵容
            case self::TYPE_BEST_TEAM://最佳阵容
                //阵容数量
                $lineupNum = ($annualAwardsTypeInfo['type'] == self::TYPE_BEST_TEAM) ? 3 : 2;
                //验证阵容数量
                if (count($cards) != $lineupNum){
                    E(Constant_Status::ANNUAL_AWARDS_VOTE_CARD_IS_NOT_FULL);
                }

                foreach ($cards as $lineupNo => $cardIds){
                    //验证阵容号
                    if (empty($lineupNo) || $lineupNo > $lineupNum){
                        E(Constant_Status::ANNUAL_AWARDS_VOTE_CARD_IS_NOT_FULL);
                    }
                    //验证阵容的卡牌数量
                    if (count($cardIds) != self::LINEUP_MEMBER_NUM || !is_array($cardIds)){
                        E(Constant_Status::ANNUAL_AWARDS_VOTE_CARD_IS_NOT_FULL);
                    }

                    foreach ($cardIds as $pos => $cardId){
                        //验证卡牌不可重复
                        if (!is_numeric($cardId) || in_array($cardId, $hasCardIdArr)){
                            E(Constant_Status::ANNUAL_AWARDS_VOTE_CARD_ALREADY_EXIST);
                        }

                        if (empty($cardId)){
                            E(Constant_Status::ANNUAL_AWARDS_VOTE_CARD_IS_NOT_FULL);
                        }

                        $staticAnnualAwardsCardInfo = Static_Data::getAnnualAwardsCardInfo($activityId, $annualAwardsTypeInfo['id'], $cardId);
                        if (empty($staticAnnualAwardsCardInfo)){
                            E(Constant_Status::PARAM_ERROR);
                        }

                        //球员
                        $cardInfo = Static_Data::getCardInfo($staticAnnualAwardsCardInfo['card_id']);
                        if (empty($cardInfo)){
                            E(Constant_Status::PARAM_ERROR);
                        }
                        $hasCardIdArr[] = $cardId;

                        $res[$cardId] = array('no' => $lineupNo);
                    }
                }
                break;
            case self::TYPE_BEST_COACH://最佳教练
                if (count($cards) != 3){
                    E(Constant_Status::ANNUAL_AWARDS_VOTE_CARD_IS_NOT_FULL);
                }
                foreach ($cards as $pos => $cardId){
                    //验证卡牌不可重复
                    if (!is_numeric($cardId) || in_array($cardId, $hasCardIdArr)){
                        E(Constant_Status::ANNUAL_AWARDS_VOTE_CARD_ALREADY_EXIST);
                    }

                    if (empty($cardId)){
                        E(Constant_Status::ANNUAL_AWARDS_VOTE_CARD_IS_NOT_FULL);
                    }

                    $staticAnnualAwardsCardInfo = Static_Data::getAnnualAwardsCardInfo($activityId, $annualAwardsTypeInfo['id'], $cardId);
                    if (empty($staticAnnualAwardsCardInfo)){
                        E(Constant_Status::PARAM_ERROR);
                    }

                    $hasCardIdArr[] = $cardId;
                    $res[$cardId] = array('no' => $pos+1);
                }
                break;
            case self::TYPE_BEST_DEFENSIVE_MEMBER://最佳防守球员
            case self::TYPE_BEST_ROOKIE_MEMBER://最佳新秀球员
            case self::TYPE_BEST_BEST_MEMBER://最佳球员
                $cardNum = ($annualAwardsTypeInfo['type'] == self::TYPE_BEST_BEST_MEMBER) ? 5 : 3;

                if (count($cards) != $cardNum){
                    E(Constant_Status::ANNUAL_AWARDS_VOTE_CARD_IS_NOT_FULL);
                }
                foreach ($cards as $pos => $cardId){
                    //验证卡牌不可重复
                    if (!is_numeric($cardId) || in_array($cardId, $hasCardIdArr)){
                        E(Constant_Status::ANNUAL_AWARDS_VOTE_CARD_ALREADY_EXIST);
                    }

                    if (empty($cardId)){
                        E(Constant_Status::ANNUAL_AWARDS_VOTE_CARD_IS_NOT_FULL);
                    }

                    $staticAnnualAwardsCardInfo = Static_Data::getAnnualAwardsCardInfo($activityId, $annualAwardsTypeInfo['id'], $cardId);
                    if (empty($staticAnnualAwardsCardInfo)){
                        E(Constant_Status::PARAM_ERROR);
                    }

                    //球员
                    $cardInfo = Static_Data::getCardInfo($staticAnnualAwardsCardInfo['card_id']);
                    if (empty($cardInfo)){
                        E(Constant_Status::PARAM_ERROR);
                    }

                    $hasCardIdArr[] = $cardId;
                    $res[$cardId] = array('no' => $pos+1);
                }
                break;
        }
        return $res;
    }

    /**
     * @desc 获取颁奖典礼类型数据
     * @param $activityId
     * @return array|mixed
     * @throws Exception
     */
    public function getAnnualAwardsType($activityId){
        $currTime = time();
        $res = array();
        $list = array();
        //获取目前的阶段
        $staticAnnualAwardsTypeList = Static_Data::getAnnualAwardsTypeList($activityId);

        foreach ($staticAnnualAwardsTypeList as $staticAnnualAwardsTypeRow){
            $staticAnnualAwardsTypeInfo = Static_Data::getAnnualAwardsTypeInfo($staticAnnualAwardsTypeRow['id']);
            if (empty($res) || $currTime >= $staticAnnualAwardsTypeInfo['start_time']){
                $res = $staticAnnualAwardsTypeInfo;
            }
            $list[] = $staticAnnualAwardsTypeInfo;
        }

        return array('list' => $list, 'current' => $res);
    }

    /**
     * @desc 获取玩家投票排行
     * @param $activityId
     * @param $typeId
     * @return array|int
     * @throws Exception
     */
    public function getPlayerVoteList($activityId, $typeId) {
        $staticAnnualAwardsTypeInfo = Static_Data::getAnnualAwardsTypeInfo($typeId);
        if (empty($staticAnnualAwardsTypeInfo['type']) || !in_array($staticAnnualAwardsTypeInfo['type'], self::REWARD_TYPES)){
            E(Constant_Status::PARAM_ERROR);
        }

        if ($staticAnnualAwardsTypeInfo['activity_id'] != $activityId){
            E(Constant_Status::PARAM_ERROR);
        }

        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_ANNUAL_AWARDS, 'reward_end_time');

        //获取跨服组ID
        $serverGroupStr = $this->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);

        //获取排名奖励最低上榜信息
        $staticRankRewardMinLimitNumInfo = Static_Data::getRankRewardMinLimitNumInfo(Constant_Param::RANK_REWARD_TYPE_ANNUAL_AWARDS , $typeId);

        $minRankScore = !empty($staticRankRewardMinLimitNumInfo['limit_num']) ? $staticRankRewardMinLimitNumInfo['limit_num'] : 1;

        $rankKey = $this->redis->getAnnualAwardsPlayerRankKey($activityId, $activityInfo['batch_no'], $serverGroupStr, $typeId);

        $res = $this->getRankRewardList($activityId, $activityInfo['batch_no'], $serverGroupStr, Constant_Param::RANK_REWARD_TYPE_ANNUAL_AWARDS, $typeId, $rankKey, $minRankScore);

        //获取可投票红点
        $redInfo['vote'] = $this->getVoteRed($activityId);
        //获取任务红点
        $redInfo['task'] = $this->getTaskRed($activityId);
        $res['red_info'] = $redInfo;

        return $res;

    }

    /**
     * 排行奖励列表（基础奖励+排行奖励）
     * @param $activityId
     * @param $batchNo
     * @param $serverGroupStr
     * @param $rankRewardType
     * @param $rankRewardSubType
     * @param $rankKey
     * @param int $minRankScore 最低上榜积分
     * @param array $timeLimits 上榜名次最小次数限制
     * @return array
     * @throws Exception
     */
    protected function getRankRewardList($activityId, $batchNo, $serverGroupStr, $rankRewardType, $rankRewardSubType, $rankKey, $minRankScore, $timeLimits = []) {
        //玩家ID:玩家serverId
        $currentPlayerStr = implode(':', array($this->bigServerId, $this->uid));
        $scoreLimits = [];
        foreach ($timeLimits as $limit) {
            for($i = $limit['min_rank']; $i <= $limit['max_rank']; $i++) {
                $scoreLimits[$i] = $limit['num'];
            }
        }
        $staticRankRewardList = Static_Data::getRankRewardList($rankRewardType, $rankRewardSubType);
        $baseRewardDetail = $rankRewardList = [];
        $isBaseReward = false;
        $maxRank = 0;
        if(!empty($staticRankRewardList)) {
            foreach ($staticRankRewardList as $rankReward) {
                //$rewardDetail = Static_Data::getRewardDetailInfo($rankReward['reward_detail_id']);
                if($rankReward['min_rank'] == 0) {
                    //$baseRewardDetail = $rewardDetail;
                    $isBaseReward = true;
                } else {
                    if($rankReward['max_rank'] > $maxRank) {
                        $maxRank = $rankReward['max_rank'];
                    }
                    for($i = $rankReward['min_rank']; $i <= $rankReward['max_rank']; $i++) {
                        $rankRewardList[$i] = ['id' => $rankReward['reward_detail_id']];
                        if(empty($scoreLimits[$i]) && !empty($rankReward['limit_num'])) {
                            $scoreLimits[$i] = $rankReward['limit_num'];
                        }
                    }
                }
            }
        } else {
            //如果没有配置奖励,则展示前100
            $maxRank = 100;
            $rankReward = array('id' => 0);
            for($i = 1; $i <= $maxRank; $i++) {
                $rankRewardList[$i] = $rankReward;
                $scoreLimits[$i] = $minRankScore;
            }
        }
        $rankList = $this->redis->zRevRange($rankKey, 0, count($rankRewardList) - 1);
        $myScore = (int)($rankList[$currentPlayerStr] ?? 0);
        $list = $rankPlayerList = $playerRankList = [];
        foreach ($rankRewardList as $rank => $rankReward) {
            $intScore = $scoreLimits[$rank] ?? $minRankScore;
            $minScore = $scoreLimits[$rank] ?? 0;
            $currentScore = $rankList ? (int)current($rankList) : 0;
            if($currentScore >= $minScore) {
                $intScore = $currentScore;
                foreach ($rankList as $playerStr => $score) {
                    $playerRankList[$playerStr] = $rank;
                    $rankPlayerList[$rank] = $playerStr;
                    unset($rankList[$playerStr]);
                    break;
                }
            }

            $list[] = [
                'score' => $intScore,
                'rank' => $rank,
                //'reward_detail_id' => $rankReward['id'],
                //'reward_detail' => $rankReward['rewards'],
            ];
        }

        $playerInfo = [];
        if (!isset($playerRankList[$currentPlayerStr])) {
            $playerRankList[$currentPlayerStr] = 0;
            $rankPlayerList[0] = $currentPlayerStr;
        }

        foreach ($list as &$item) {
            $itemPlayerInfo = [];
            if (!empty($rankPlayerList[$item['rank']])) {

                list($bigServerId, $playerId) = explode(':', $rankPlayerList[$item['rank']]);

                //玩家信息列表
                $itemPlayerInfo = $this->redis->getPlayerInfo($bigServerId, $playerId);
                if ($rankPlayerList[$item['rank']] == $currentPlayerStr) {
                    $playerInfo = $itemPlayerInfo;
                }
            }
            $item['player_info'] = $itemPlayerInfo;
        }


        if (!$playerInfo) {
            $playerInfo = M('User_Fight')->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);
        }

        //获取当前玩家的排名
        $playerRank = $playerRankList[$currentPlayerStr];
        $myRank = [
            'player_info' => $playerInfo,
            'rank' => $playerRank,
            'score' => $myScore ?: (int)$this->redis->zScore($rankKey, $currentPlayerStr),
        ];

        return [
            'base_reward_detail' => $baseRewardDetail,
            'rank_list' => $list,
            'my_rank' => $myRank,
            'min_score' => $minRankScore,
            'base_rank' => $isBaseReward && $maxRank ? $maxRank : 0,
        ];
    }

    /**
     * @desc 获取投票的卡牌结果
     * @param $activityId
     * @param $typeId
     * @return array|int
     * @throws Exception
     */
    public function getVoteCardResult($activityId, $typeId) {
        $staticAnnualAwardsTypeInfo = Static_Data::getAnnualAwardsTypeInfo($typeId);
        if (empty($staticAnnualAwardsTypeInfo['type']) || !in_array($staticAnnualAwardsTypeInfo['type'], self::REWARD_TYPES)){
            E(Constant_Status::PARAM_ERROR);
        }

        if ($staticAnnualAwardsTypeInfo['activity_id'] != $activityId){
            E(Constant_Status::PARAM_ERROR);
        }

        //根据类型获取投票结果数量
        //list($offset, $limit) = $this->getVoteCardResultLimit($staticAnnualAwardsTypeInfo['type']);
        $offset = 0;
        $limit = 1000;

        //获取期次信息
        $activityInfo = $this->_getActivityInfo($activityId);

        //获取跨服组ID
        $serverGroupStr = $this->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);

        //是否有结果
        $voteCardResultCount = $this->getVoteCardResultCount($activityId, $activityInfo['batch_no'], $serverGroupStr, $typeId);

        //未结束，则查看静态库数据，结束后才可以查看具体投票
        $currTime = tt_time();
        if ($currTime < $staticAnnualAwardsTypeInfo['end_time'] || empty($voteCardResultCount)){
            $list = array();
            $staticAnnualAwardsCardList = Static_Data::getAnnualAwardsCardList($activityId, $typeId);

            $listPage = array_slice($staticAnnualAwardsCardList, $offset, $limit);
            $isLastPage = 0;
            if (count($listPage) < $limit) {
                $isLastPage = 1;
            }

            foreach ($listPage as $row) {
                $info['card_id'] = $row['card_id'];
                $info['rank'] = 0;
                $info['vote_info'] = array();
                $list[] = $info;
            }

            return array(
                'list'         => $list,
                'offset'       => $offset + $limit,
                'is_last_page' => $isLastPage,
                'is_vote_end'  => 0
            );
        }else{
            $centerAnnualAwardsResult = $this->getCenterVoteCardResult($activityId, $activityInfo['batch_no'], $serverGroupStr, $typeId, $offset, $limit);


            $centerAnnualAwardsResult['is_vote_end'] = 1;
            return $centerAnnualAwardsResult;
        }
    }

    /**
     * @desc 发放排名奖励
     * @return bool
     * @throws Exception
     */
    public function cronSendRankReward() {
        $nowTime = tt_time();
        $today = date('Ymd');

        //判断当前区是否
        $serverList = Static_Data::getOpenServerList();
        foreach ($serverList as $serverInfo) {
            //获取活动详情
            $activityList = Static_Data::getTypeActivityListRewardEndTime($serverInfo['id'], Constant_Param::ACTIVITY_ANNUAL_AWARDS);
            if(empty($activityList)){
                return false;
            }

            foreach ($activityList as $activityInfo) {
                $serverGroupStr = $this->getActivityServerGroupId($activityInfo['server_group_ids'], $serverInfo['id']);

                $finishDay = date('Ymd', $activityInfo['reward_end_time']);

                //获取目前的阶段
                $staticAnnualAwardsTypeList = Static_Data::getAnnualAwardsTypeList($activityInfo['id']);

                $staticCurrentAnnualAwardsTypeInfo = array();

                foreach ($staticAnnualAwardsTypeList as $staticAnnualAwardsTypeRow){
                    $staticAnnualAwardsTypeInfo = Static_Data::getAnnualAwardsTypeInfo($staticAnnualAwardsTypeRow['id']);

                    //阶段轮次的后1天发奖(1-3阶段)
                    if($nowTime >= $staticAnnualAwardsTypeInfo['end_time'] && $nowTime < $staticAnnualAwardsTypeInfo['end_time'] + 86400) {
                        $staticCurrentAnnualAwardsTypeInfo = $staticAnnualAwardsTypeInfo;
                    }
                    //最后一轮结束当天发奖
                    if($today == $finishDay && $today == date('Ymd', $staticAnnualAwardsTypeInfo['end_time'])) {
                        $staticCurrentAnnualAwardsTypeInfo = $staticAnnualAwardsTypeInfo;
                        $staticCurrentAnnualAwardsTypeInfo['end_time'] -= 86400;
                    }
                }

                if(empty($staticCurrentAnnualAwardsTypeInfo)) {
                    continue;
                }

                //活动已结束1小时后发放奖励
                if($nowTime - 3600 < $staticCurrentAnnualAwardsTypeInfo['end_time']) {
                    continue;
                }

                $type = $staticCurrentAnnualAwardsTypeInfo['type'];
                $typeId = $staticCurrentAnnualAwardsTypeInfo['id'];
                if(!in_array($type, self::REWARD_TYPES)) {
                    continue;
                }

                $batchNo = date('Ymd', $activityInfo['start_time']);

                $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_ANNUAL_AWARDS, $typeId);
                if(empty($staticRankRewardList)) {
                    continue;
                }
                list($rankRewardList, $messageList, $scoreLimits, $baseMessageId) = M('User_Rank')->getRankRewardList($staticRankRewardList);
                $lastRankReward = end($staticRankRewardList);

                //当天只能执行一次,加锁处理
                $lockKey = tt_create_rkey(['LOCK_ACTIVITY_ANNUAL_AWARDS_RANK_REWARD_TIME', $serverInfo['id'], $activityInfo['id'], $batchNo, $typeId]);
                $lockResult = $this->addLock($lockKey, 86400 * 30, false);
                if(!$lockResult) {
                    continue;
                }

                //参数配置 投票数转化战力比例
                $rankKey = $this->redis->getAnnualAwardsPlayerRankKey($activityInfo['id'], $batchNo, $serverGroupStr, $typeId);

                $rankList = $this->redis->zRevRange($rankKey, 0, $lastRankReward['max_rank'] - 1, true);
                foreach ($rankList as $playerStr => $score) {

                    list($bigServerId, $playerId) = explode(':', $playerStr);
                    //玩家已有的值
                    $intScore = (int)$score;
                    foreach ($rankRewardList as $rank => $rankMessageId){
                        unset($rankRewardList[$rank]);
                        //对应名次的限制条件
                        $rankLimitNum = !empty($scoreLimits[$rank]) ? $scoreLimits[$rank] : 0;
                        //上榜的玩家才有额外奖励(并且积分要大于系统配置的限制次数)
                        if ($intScore >= $rankLimitNum){
                            //判断是否是当前服务器玩家
                            if($bigServerId == $serverInfo['pid']) {
                                $this->setPlayerId($playerId);
                                if ($this->serverId == $serverInfo['id']) {
                                    $messageIds = [$rankMessageId];
                                    if ($baseMessageId) {
                                        $messageIds[] = $baseMessageId;
                                    }
                                    foreach ($messageIds as $messageId) {
                                        $message = $messageList[$messageId];
                                        //发送邮件
                                        M('User_Message')->createPlayerMessage($message);
                                        Redis()->commitMulti();
                                    }
                                }
                            }
                            break;
                        }
                    }
                }

                Redis()->commitMulti();
            }
        }
        return true;
    }

    /**
     * @param $nowTime
     * @param $activity
     * @return float|int
     */
    private function getExpireTime($nowTime, $activity) {
        return $activity['reward_end_time'] - $nowTime + 86400 * 30;
    }

    /**
     * @param $playerId
     * @return mixed
     */
    public function getPlayerInfo($playerId) {
        if(!$playerId){
            $playerId = $this->uid;
        }
        $playerInfo = M('User_Season')->showPlayerInfo($playerId);
        return $playerInfo;
    }


    /**
     * @desc 评选结果
     * @return bool
     * @throws Exception
     */
    public function cronSelectResults() {
        if (!C('IS_CROSS_SERVER')) {
            return false;
        }

        $nowTime = tt_time();

        //判断当前区是否
        $serverList = Static_Data::getOpenServerList();
        foreach ($serverList as $serverInfo) {
            //获取活动详情
            $activityList = Static_Data::getTypeActivityListRewardEndTime($serverInfo['id'], Constant_Param::ACTIVITY_ANNUAL_AWARDS);
            if(empty($activityList)){
                return false;
            }

            foreach ($activityList as $activityInfo) {
                $serverGroupStr = $this->getActivityServerGroupId($activityInfo['server_group_ids'], $serverInfo['id']);

                $currAnnualAwardsTypeInfo = array();
                $staticAnnualAwardsTypeList = Static_Data::getAnnualAwardsTypeList($activityInfo['id']);
                foreach ($staticAnnualAwardsTypeList as $staticAnnualAwardsTypeRow){
                    $staticAnnualAwardsTypeInfo = Static_Data::getAnnualAwardsTypeInfo($staticAnnualAwardsTypeRow['id']);
                    //阶段轮次的1天内发奖
                    if($nowTime >= $staticAnnualAwardsTypeInfo['end_time'] && $nowTime < $staticAnnualAwardsTypeInfo['end_time'] + 86400) {
                        $currAnnualAwardsTypeInfo = $staticAnnualAwardsTypeInfo;
                    }
                }

                if(empty($currAnnualAwardsTypeInfo)) {
                    continue;
                }

                //获取配置信息
                $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ANNUAL_AWARDS, true);
                if (empty($config['integral_config'][$currAnnualAwardsTypeInfo['type']])){
                    continue;
                }

                $integralTypeArr = $config['integral_config'][$currAnnualAwardsTypeInfo['type']];

                $batchNo = date('Ymd', $activityInfo['start_time']);

                $lockKey = tt_create_rkey(['ACTIVITY_ANNUAL_AWARDS_UPDATE_SELECT_RESULTS', $activityInfo['id'], $batchNo, $serverGroupStr, $currAnnualAwardsTypeInfo['id']]);
                $lockResult = $this->addLock($lockKey, 86400 * 30, false);
                if(!$lockResult) {
                    continue;
                }

                $expireTime = $this->getExpireTime($nowTime, $activityInfo);

                $list = $this->redis->getAnnualAwardsPlayerRank($activityInfo['id'], $batchNo, $serverGroupStr, $currAnnualAwardsTypeInfo['id']);

                $cardVotePosNumArr = array();

                if (!empty($list)){
                    foreach ($list as $playerIdStr) {
                        list($bigServerId, $playerId) = explode(':', $playerIdStr);
                        if (empty($bigServerId) || empty($playerId)){
                            continue;
                        }

                        $playerAnnualAwardsVoteInfo = $this->redis->getPlayerAnnualAwardsVoteInfo($bigServerId, $playerId, $activityInfo['id'], $batchNo, $currAnnualAwardsTypeInfo['id']);
                        if (empty($playerAnnualAwardsVoteInfo['vote_cards'])){
                            continue;
                        }

                        $playerAnnualAwardsVoteInfo['vote_cards'] = json_decode($playerAnnualAwardsVoteInfo['vote_cards'], true);

                        $cards = $this->_checkLineupCard($activityInfo['id'], $currAnnualAwardsTypeInfo, $playerAnnualAwardsVoteInfo['vote_cards']);

                        //保存选票
                        if (!empty($cards) && !empty($playerAnnualAwardsVoteInfo['vote_num'])){
                            foreach ($cards as $cardId => $cardValue){
                                $no = $cardValue['no'];

                                if (!empty($cardVotePosNumArr[$cardId][$no])){
                                    $cardVotePosNumArr[$cardId][$no] += $playerAnnualAwardsVoteInfo['vote_num'];
                                }else{
                                    $cardVotePosNumArr[$cardId][$no] = $playerAnnualAwardsVoteInfo['vote_num'];
                                }
                            }
                        }
                    }

                    if (!empty($cardVotePosNumArr)){
                        foreach ($cardVotePosNumArr as $cardId => $cardVoteArr){
                            foreach ($cardVoteArr as $no => $voteNum){
                                $this->redis->hIncrByAnnualAwardsCardVoteInfo($activityInfo['id'], $batchNo, $serverGroupStr, $currAnnualAwardsTypeInfo['id'], $cardId, array('vote_num_pos_'.$no => $voteNum, 'total_score' => $voteNum*$integralTypeArr[$no]), $expireTime);
                                Redis()->commitMulti();
                            }
                        }
                    }

                    //更新投票
                    $this->updateCardRank($activityInfo['id'], $batchNo, $serverGroupStr, $currAnnualAwardsTypeInfo['id'], $expireTime);
                    Redis()->commitMulti();
                }
            }
        }
        return true;
    }

    /**
     * @desc 获取所选择的卡牌
     * @param $bigServerId
     * @param $playerId
     * @param $activityId
     * @param $period
     * @param $typeId
     * @return array
     */
    public function getSelectCard($bigServerId, $playerId, $activityId, $period, $typeId){

        $res = $this->redis->getPlayerAnnualAwardsVoteInfo($bigServerId, $playerId, $activityId, $period, $typeId);

        if (!empty($res['vote_cards'])){
            $res['vote_cards'] = json_decode($res['vote_cards'], true);
        }

        return $res;
    }

    /**
     * @desc 获取投票结果
     * @param $activityId
     * @param $period
     * @param $serverGroupStr
     * @param $typeId
     * @return int
     */
    public function getVoteCardResultCount($activityId, $period, $serverGroupStr, $typeId){
        $totalNum = $this->redis->getAnnualAwardsCardRankCount($activityId, $period, $serverGroupStr, $typeId);
        return (int)$totalNum;
    }

    /**
     * @desc 获取投票结果
     * @param $activityId
     * @param $period
     * @param $serverGroupStr
     * @param $typeId
     * @param $type
     * @return array
     */
    public function getVoteCardResultFormat($activityId, $period, $serverGroupStr, $typeId, $type){
        list($offset, $limit) = $this->getVoteCardResultLimit($type);
        return $this->getCenterVoteCardResult($activityId, $period, $serverGroupStr, $typeId, $offset, $limit);
    }

    /**
     * @desc 根据类型获取投票结果数量
     * @param $type
     * @return array
     */
    public function getVoteCardResultLimit($type){
        $offset = 0;
        $limit = 0;
        switch ($type) {
            case self::TYPE_BEST_DEFENSIVE_TEAM://最佳防守阵容
                $limit = 10;
                break;
            case self::TYPE_BEST_ROOKIE_TEAM://最佳新秀阵容
                $limit = 10;
                break;
            case self::TYPE_BEST_TEAM://最佳阵容
                $limit = 15;
                break;
            case self::TYPE_BEST_DEFENSIVE_MEMBER://最佳防守球员
                $limit = 1;
                break;
            case self::TYPE_BEST_ROOKIE_MEMBER://最佳新秀球员
                $limit = 1;
                break;
            case self::TYPE_BEST_BEST_MEMBER://最佳球员
                $limit = 1;
                break;
        }

        return array($offset, $limit);
    }

    /**
     * @desc 获取投票结果
     * @param $activityId
     * @param $period
     * @param $serverGroupStr
     * @param $typeId
     * @param $offset
     * @param $limit
     * @return array
     */
    public function getCenterVoteCardResult($activityId, $period, $serverGroupStr, $typeId, $offset, $limit){
        $end = $offset + $limit - 1;
        $isLastPage = 0;
        $res = array();

        $rankList = $this->redis->getAnnualAwardsCardRank($activityId, $period, $serverGroupStr, $typeId, $offset, $end);
        if (count($rankList) < $limit){
            $isLastPage = 1;
        }

        if (!empty($rankList)){
            foreach ($rankList as $cardId => $rank){
                $info['card_id']   = $cardId;
                $info['rank']      = $rank;
                $info['vote_info'] = $this->redis->getAnnualAwardsCardVoteInfo($activityId, $period, $serverGroupStr, $typeId, $cardId);

                $res[] = $info;
            }
        }

        return array(
            'list'         => $res,
            'offset'       => $offset + $limit,
            'is_last_page' => $isLastPage,
        );
    }


    /**
     * @desc 年度颁奖典礼更新投票
     * @param $activityId
     * @param $period
     * @param $serverGroupStr
     * @param $typeId
     * @param $expireTime
     * @return bool
     * @throws Exception
     */
    public function updateCardRank($activityId, $period, $serverGroupStr, $typeId, $expireTime){
        $staticAnnualAwardsCardList = Static_Data::getAnnualAwardsCardList($activityId, $typeId);
        $this->_updateRank($activityId, $period, $serverGroupStr, $typeId, $expireTime, $staticAnnualAwardsCardList);
        return true;
    }

    /**
     * @desc 更新排名
     * @param $activityId
     * @param $period
     * @param $serverGroupStr
     * @param $typeId
     * @param $expireTime
     * @param $staticAnnualAwardsCardList
     * @throws Exception
     */
    private function _updateRank($activityId, $period, $serverGroupStr, $typeId, $expireTime, $staticAnnualAwardsCardList){
        $staticAnnualAwardsTypeInfo = Static_Data::getAnnualAwardsTypeInfo($typeId);

        $list = array();
        if (!empty($staticAnnualAwardsCardList)){
            foreach ($staticAnnualAwardsCardList as $row){
                $cardId = $row['card_id'];
                $staticAnnualAwardsCardInfo = Static_Data::getAnnualAwardsCardInfo($activityId, $typeId, $cardId);

                $cardInfo = Static_Data::getCardInfo($cardId);

                $cardVoteInfo = $this->redis->getAnnualAwardsCardVoteInfo($activityId, $period, $serverGroupStr, $typeId, $cardId);
                $cardVoteInfo['total_score'] = !empty($cardVoteInfo['total_score']) ? $cardVoteInfo['total_score'] : 0;
                for($i=1; $i<=5;$i++){
                    if (empty($cardVoteInfo['vote_num_pos_'.$i])){
                        $cardVoteInfo['vote_num_pos_'.$i] = 0;
                    }
                }
                $cardVoteInfo['sort']       = $staticAnnualAwardsCardInfo['sort'];
                $cardVoteInfo['ability']    = $cardInfo['ability'];
                $cardVoteInfo['card_id']    = $cardId;

                $list[] = $cardVoteInfo;
            }
        }


        if (!empty($list)){
            if (in_array($staticAnnualAwardsTypeInfo['type'], array(self::TYPE_BEST_DEFENSIVE_TEAM, self::TYPE_BEST_ROOKIE_TEAM))){
                array_multisort(array_column($list, 'total_score'), SORT_DESC, array_column($list, 'vote_num_pos_1'), SORT_DESC, array_column($list, 'vote_num_pos_2'), SORT_DESC, array_column($list, 'ability'), SORT_DESC, array_column($list, 'sort'), SORT_ASC, $list);
            }elseif (in_array($staticAnnualAwardsTypeInfo['type'], array(self::TYPE_BEST_TEAM, self::TYPE_BEST_COACH, self::TYPE_BEST_DEFENSIVE_MEMBER, self::TYPE_BEST_ROOKIE_MEMBER))){
                array_multisort(array_column($list, 'total_score'), SORT_DESC, array_column($list, 'vote_num_pos_1'), SORT_DESC, array_column($list, 'vote_num_pos_2'), SORT_DESC, array_column($list, 'vote_num_pos_3'), SORT_DESC, array_column($list, 'ability'), SORT_DESC, array_column($list, 'sort'), SORT_ASC, $list);
            }elseif (in_array($staticAnnualAwardsTypeInfo['type'], array(self::TYPE_BEST_COACH, self::TYPE_BEST_BEST_MEMBER))){
                array_multisort(array_column($list, 'total_score'), SORT_DESC, array_column($list, 'vote_num_pos_1'), SORT_DESC, array_column($list, 'vote_num_pos_2'), SORT_DESC, array_column($list, 'vote_num_pos_3'), SORT_DESC, array_column($list, 'vote_num_pos_4'), SORT_DESC, array_column($list, 'vote_num_pos_5'), SORT_DESC, array_column($list, 'ability'), SORT_DESC, array_column($list, 'sort'), SORT_ASC, $list);
            }

            //设置排名
            foreach ($list as $key => $value){
                $this->redis->setAnnualAwardsCardRank($activityId, $period, $serverGroupStr, $typeId, $value['card_id'], $key+1, $expireTime);
            }
        }
    }

    /**
     * @desc 获取人气奖励任务列表
     * @param $activityId int 活动ID
     * @param $typeId int 类型ID
     * @param $type int 贡献奖励1:本轮;2:个人
     * @return array
     * @throws Exception
     */
    public function getTaskList($activityId, $typeId, $type){
        $activityInfo = $this->getActivityInfo($activityId);
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_ANNUAL_AWARDS, 'reward_end_time');

        //获取跨服组ID
        $serverGroupStr = $this->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);

        $staticAnnualAwardsTaskList = Static_Data::getAnnualAwardsTaskList($activityId, $typeId, $type);
        if(empty($staticAnnualAwardsTaskList)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $annualAwardsVoteInfo = $this->redis->getAnnualAwardsVoteInfo($activityId, $activityInfo['batch_no'], $serverGroupStr, $typeId);
        $annualAwardsVoteInfo['total_num'] = !empty($annualAwardsVoteInfo['total_num']) ? $annualAwardsVoteInfo['total_num'] : 0;

        //获取玩家年度颁奖典礼投票信息
        $playerAnnualAwardsVoteInfo = $this->redis->getPlayerAnnualAwardsVoteInfo($this->bigServerId, $this->uid, $activityId, $activityInfo['batch_no'], $typeId);
        $playerAnnualAwardsVoteInfo['vote_num'] = !empty($playerAnnualAwardsVoteInfo['vote_num']) ? $playerAnnualAwardsVoteInfo['vote_num'] : 0;

        $hasRed = 0;
        $list = array();
        foreach ($staticAnnualAwardsTaskList as $staticAnnualAwardsTaskRow){
            $staticTaskInfo = Static_Data::getAnnualAwardsTaskInfo($staticAnnualAwardsTaskRow['id']);

            $info = array('id' => $staticTaskInfo['id'], 'condition_num' => $staticTaskInfo['num'], 'extra_num' =>  $staticTaskInfo['extra_num'], 'reward_list' => array(), 'status' =>  self::REWARD_STATUS_NOT_LIMIT);

            if (!empty($staticTaskInfo['reward_detail_id'])){
                //获取奖励奖品
                $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticTaskInfo['reward_detail_id']);
                if (!empty($rewardDetailInfo)){
                    $info['reward_list'] = tt_get_view_rewards($rewardDetailInfo['awards']);
                }
            }

            //获取玩家年度颁奖典礼人气奖励信息
            $playerTaskInfo = $this->redis->getPlayerAnnualAwardsTaskInfo($this->bigServerId, $this->uid, $activityId, $activityInfo['batch_no'], $staticTaskInfo['id']);
            if (!empty($playerTaskInfo['gain_reward_time'])){
                //已领取
                $info['status'] = self::REWARD_STATUS_HAS_GAIN;
            }else{

                //个人
                if ($staticTaskInfo['type'] == 2){
                    if ($playerAnnualAwardsVoteInfo['vote_num'] >= $staticTaskInfo['num']){
                        //可领取
                        $info['status'] = self::REWARD_STATUS_ALLOW_GAIN;
                        $hasRed = 1;
                    }
                }else{
                    //轮次
                    if ($annualAwardsVoteInfo['total_num'] >= $staticTaskInfo['num'] && $playerAnnualAwardsVoteInfo['vote_num'] >= $staticTaskInfo['extra_num']){
                        //可领取
                        $info['status'] = self::REWARD_STATUS_ALLOW_GAIN;
                        $hasRed = 1;
                    }
                }
            }

            $list[] = $info;
        }

        $redList = array($typeId => $hasRed);
        $now = tt_time();
        $staticAnnualAwardsTypeList = Static_Data::getAnnualAwardsTypeList($activityId);

        foreach ($staticAnnualAwardsTypeList as $staticAnnualAwardsTypeRow){
            $staticAnnualAwardsTypeInfo = Static_Data::getAnnualAwardsTypeInfo($staticAnnualAwardsTypeRow['id']);
            if ($staticAnnualAwardsTypeInfo['start_time'] <= $now && $staticAnnualAwardsTypeInfo['id'] != $typeId){
                $redList[$staticAnnualAwardsTypeInfo['id']] = $this->getTaskListRed($activityId, $staticAnnualAwardsTypeInfo['id']);
            }
        }

        $currRedList = array($type => $hasRed);
        $staticTaskTypeList = Static_Data::getAnnualAwardsTaskTypeList($activityId, $typeId);
        if (!empty($staticTaskTypeList)){
            foreach ($staticTaskTypeList as $row){
                if ($row['type'] == $type){
                    continue;
                }
                $currRedList[$row['type']] = $this->getTaskListRed($activityId, $typeId, $row['type']);
                if (empty($redList[$typeId]) && !empty($currRedList[$row['type']])){
                    $redList[$typeId] = $currRedList[$row['type']];
                }
            }
        }

        //获取可投票红点
        $redInfo['vote'] = $this->getVoteRed($activityId);
        //获取任务红点
        $redInfo['task'] = $this->getTaskRed($activityId);

        return array('list' => $list, 'vote_total_num' => $annualAwardsVoteInfo['total_num'], 'player_vote_num'   => $playerAnnualAwardsVoteInfo['vote_num'], 'red_list' => $redList, 'curr_red_list' => $currRedList, 'red_info' => $redInfo);
    }


    /**
     * @desc 获取人气奖励任务列表
     * @param $activityId int 活动ID
     * @param $typeId int 类型ID
     * @param $type int 贡献奖励1:本轮;2:个人
     * @return int
     * @throws Exception
     */
    public function getTaskListRed($activityId, $typeId, $type=0){
        $flag = 0;

        $activityInfo = $this->getActivityInfo($activityId);

        //获取跨服组ID
        $serverGroupStr = $this->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);

        $annualAwardsVoteInfo = $this->redis->getAnnualAwardsVoteInfo($activityId, $activityInfo['batch_no'], $serverGroupStr, $typeId);
        $annualAwardsVoteInfo['total_num'] = !empty($annualAwardsVoteInfo['total_num']) ? $annualAwardsVoteInfo['total_num'] : 0;

        //获取玩家年度颁奖典礼投票信息
        $playerAnnualAwardsVoteInfo = $this->redis->getPlayerAnnualAwardsVoteInfo($this->bigServerId, $this->uid, $activityId, $activityInfo['batch_no'], $typeId);
        $playerAnnualAwardsVoteInfo['vote_num'] = !empty($playerAnnualAwardsVoteInfo['vote_num']) ? $playerAnnualAwardsVoteInfo['vote_num'] : 0;

        $typeArr = array();

        if (empty($type)){
            $staticTaskTypeList = Static_Data::getAnnualAwardsTaskTypeList($activityId, $typeId);
            if (!empty($staticTaskTypeList)){
                foreach ($staticTaskTypeList as $row){
                    $typeArr[] = $row['type'];
                }
            }
        }else{
            $typeArr[] = $type;
        }

        if (!empty($typeArr)){
            foreach ($typeArr as $typeValue){
                $staticAnnualAwardsTaskList = Static_Data::getAnnualAwardsTaskList($activityId, $typeId, $typeValue);
                if(!empty($staticAnnualAwardsTaskList)){
                    foreach ($staticAnnualAwardsTaskList as $staticAnnualAwardsTaskRow){
                        $staticTaskInfo = Static_Data::getAnnualAwardsTaskInfo($staticAnnualAwardsTaskRow['id']);
                        //获取玩家年度颁奖典礼人气奖励信息
                        $playerTaskInfo = $this->redis->getPlayerAnnualAwardsTaskInfo($this->bigServerId, $this->uid, $activityId, $activityInfo['batch_no'], $staticTaskInfo['id']);

                        if (!empty($playerTaskInfo['gain_reward_time'])){
                            //已领取
                            continue;
                        }

                        //个人
                        if ($staticTaskInfo['type'] == 2){
                            if ($playerAnnualAwardsVoteInfo['vote_num'] >= $staticTaskInfo['num']){
                                //可领取
                                $flag = 1;
                                break;
                            }
                        }else{
                            //轮次
                            if ($annualAwardsVoteInfo['total_num'] >= $staticTaskInfo['num'] && $playerAnnualAwardsVoteInfo['vote_num'] >= $staticTaskInfo['extra_num']){
                                //可领取
                                $flag = 1;
                                break;
                            }
                        }
                    }
                }
            }
        }


        return $flag;
    }

    /**
     * @desc 领取任务奖励
     * @param $taskId int 任务id
     * @return mixed
     * @throws Exception
     */
    public function gainTaskReward($taskId){
        $this->addLock();

        //获取任务信息
        $staticTaskInfo = Static_Data::getAnnualAwardsTaskInfo($taskId);
        if (empty($staticTaskInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取活动信息
        $activityInfo = $this->getActivityInfo($staticTaskInfo['activity_id']);

        //验证活动
        $this->checkActivity($activityInfo, Constant_Param::ACTIVITY_ANNUAL_AWARDS, 'reward_end_time');

        //获取跨服组ID
        $serverGroupStr = $this->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);
        $activityId = $staticTaskInfo['activity_id'];

        //是否配置了奖励
        if (empty($staticTaskInfo['reward_detail_id'])){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取奖励奖品
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticTaskInfo['reward_detail_id']);
        if (empty($rewardDetailInfo)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取玩家年度颁奖典礼人气奖励信息
        $playerTaskInfo = $this->redis->getPlayerAnnualAwardsTaskInfo($this->bigServerId, $this->uid, $activityId, $activityInfo['batch_no'], $staticTaskInfo['id']);
        //是否已领奖
        if (!empty($playerTaskInfo['gain_reward_time'])){
            E(Constant_Status::REWARD_HAS_DRAW);
        }

        //获取玩家年度颁奖典礼投票信息
        $playerAnnualAwardsVoteInfo = $this->redis->getPlayerAnnualAwardsVoteInfo($this->bigServerId, $this->uid, $activityId, $activityInfo['batch_no'], $staticTaskInfo['type_id']);
        $playerAnnualAwardsVoteInfo['vote_num'] = !empty($playerAnnualAwardsVoteInfo['vote_num']) ? $playerAnnualAwardsVoteInfo['vote_num'] : 0;

        //是否满足条件
        if ($staticTaskInfo['type'] == 2){//个人
            if ($playerAnnualAwardsVoteInfo['vote_num'] < $staticTaskInfo['num']){
                E(Constant_Status::REWARD_CONDITION_NUM_NOT_ENOUGH);
            }
        }else{//轮次
            $annualAwardsVoteInfo = $this->redis->getAnnualAwardsVoteInfo($activityId, $activityInfo['batch_no'], $serverGroupStr, $staticTaskInfo['type_id']);
            $annualAwardsVoteInfo['total_num'] = !empty($annualAwardsVoteInfo['total_num']) ? $annualAwardsVoteInfo['total_num'] : 0;

            if ($annualAwardsVoteInfo['total_num'] < $staticTaskInfo['num'] || $playerAnnualAwardsVoteInfo['vote_num'] < $staticTaskInfo['extra_num']){
                E(Constant_Status::REWARD_CONDITION_NUM_NOT_ENOUGH);
            }
        }

        //--1.设置玩家领奖信息
        $this->redis->setPlayerAnnualAwardsTaskInfo($this->bigServerId, $this->uid, $activityId, $activityInfo['batch_no'], $staticTaskInfo['id'], array('gain_reward_time' => tt_time()), $this->playerExpireTime);

        //--2.领取奖励
        $exchange = array();
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeRes = M('User_Player')->exchange($exchange);

        $result = array(
            'exchange'   => $exchangeRes,
        );

        //触发红点
        M('User_Activity')->triggerFlag($activityInfo['type'], $activityInfo['id'], $activityInfo['pid'], $activityInfo['group']);

        return $result;
    }

    /**
     * @desc 获取任务红点
     * @param $activityId
     * @return int
     * @throws Exception
     */
    public function getTaskRed($activityId){
        $flag = 0;
        $now = tt_time();
        //获取目前的阶段
        $staticAnnualAwardsTypeList = Static_Data::getAnnualAwardsTypeList($activityId);

        foreach ($staticAnnualAwardsTypeList as $staticAnnualAwardsTypeRow){
            $staticAnnualAwardsTypeInfo = Static_Data::getAnnualAwardsTypeInfo($staticAnnualAwardsTypeRow['id']);
            if ($staticAnnualAwardsTypeInfo['start_time'] <= $now){
                $flag = $this->getTaskListRed($activityId, $staticAnnualAwardsTypeInfo['id']);
                if (!empty($flag)){
                    break;
                }
            }
        }

        return $flag;
    }

    /**
     * @desc 获取可投票红点
     * @param $activityId
     * @return int
     * @throws Exception
     */
    public function getVoteRed($activityId){
        $flag = 0;
        $now = tt_time();

        //是否有当前阶段的票
        $annualAwardsTypeInfo = $this->getAnnualAwardsType($activityId);

        if (!empty($annualAwardsTypeInfo['current'])){
            $currentAnnualAwardsType = $annualAwardsTypeInfo['current'];

            //是否在投票时间范围内
            if ($now >= $currentAnnualAwardsType['start_time'] && $now <= $currentAnnualAwardsType['end_time']){
                //获取玩家道具
                if (!empty($currentAnnualAwardsType['cost_item_id'])){
                    //获取道具静态数据
                    $itemNum = M('User_PlayerBag')->getItemNum($currentAnnualAwardsType['cost_item_id']);

                    if (!empty($itemNum)){
                        $flag = 1;
                    }
                }
            }
        }

        return $flag;
    }

    /**
     * @desc 获取默认阵容
     * @param $activityId
     * @param $typeId
     * @param $type
     * @return array
     * @throws Exception
     */
    public function getDefaultLineupCard($activityId, $typeId, $type){

        $list = array();

        $staticAnnualAwardsCardList = Static_Data::getAnnualAwardsCardList($activityId, $typeId);

        $maxLimit = 0;
        switch ($type) {
            case self::TYPE_BEST_DEFENSIVE_TEAM://最佳防守阵容
                $maxLimit = 10;
                $lineupNo = 1;
                break;
            case self::TYPE_BEST_ROOKIE_TEAM://最佳新秀阵容
                $maxLimit = 10;
                $lineupNo = 1;
                break;
            case self::TYPE_BEST_TEAM://最佳阵容
                $maxLimit = 15;
                $lineupNo = 1;
                break;
            case self::TYPE_BEST_DEFENSIVE_MEMBER://最佳防守球员
                $maxLimit = 3;
                $lineupNo = 0;
                break;
            case self::TYPE_BEST_ROOKIE_MEMBER://最佳新秀球员
                $maxLimit = 3;
                $lineupNo = 0;
                break;
            case self::TYPE_BEST_BEST_MEMBER://最佳球员
                $maxLimit = 5;
                $lineupNo = 0;
                break;
        }

        if (!empty($lineupNo)){
            $num = 0;
            foreach ($staticAnnualAwardsCardList as $row) {
                $list[$lineupNo][] = $row['card_id'];
                if (count($list[$lineupNo]) >= 5){
                    $lineupNo++;
                }
                $num++;
                if ($num >= $maxLimit){
                    break;
                }
            }
        }else{
            foreach ($staticAnnualAwardsCardList as $row) {
                $list[] = $row['card_id'];
                if (count($list) >= $maxLimit){
                    break;

                }
            }
        }

        return $list;
    }

    /**
     * @desc 评选结果
     * @return bool
     * @throws Exception
     */
    public function repairSelectResults() {
        if (!C('IS_CROSS_SERVER')) {
            return false;
        }

        $nowTime = tt_time();

        //判断当前区是否
        $serverList = Static_Data::getOpenServerList();
        foreach ($serverList as $serverInfo) {
            //获取活动详情
            $activityList = Static_Data::getTypeActivityListRewardEndTime($serverInfo['id'], Constant_Param::ACTIVITY_ANNUAL_AWARDS);
            if(empty($activityList)){
                continue;
            }

            foreach ($activityList as $activityInfo) {
                $serverGroupStr = $this->getActivityServerGroupId($activityInfo['server_group_ids'], $serverInfo['id']);

                $currAnnualAwardsTypeInfo = Static_Data::getAnnualAwardsTypeInfo(3);
                if(empty($currAnnualAwardsTypeInfo)) {
                    continue;
                }

                //获取配置信息
                $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_ANNUAL_AWARDS, true);
                if (empty($config['integral_config'][$currAnnualAwardsTypeInfo['type']])){
                    continue;
                }

                $integralTypeArr = $config['integral_config'][$currAnnualAwardsTypeInfo['type']];

                $batchNo = date('Ymd', $activityInfo['start_time']);

                $lockKey = tt_create_rkey(['REPAIR_ACTIVITY_ANNUAL_AWARDS_UPDATE_SELECT_RESULTS', $activityInfo['id'], $batchNo, $serverGroupStr, $currAnnualAwardsTypeInfo['id']]);
                $lockResult = $this->addLock($lockKey, 86400 * 30, false);
                if(!$lockResult) {
                    continue;
                }

                $expireTime = $this->getExpireTime($nowTime, $activityInfo);

                $list = $this->redis->getAnnualAwardsPlayerRank($activityInfo['id'], $batchNo, $serverGroupStr, $currAnnualAwardsTypeInfo['id']);

                $cardVotePosNumArr = array();

                if (!empty($list)){
                    foreach ($list as $playerIdStr) {
                        list($bigServerId, $playerId) = explode(':', $playerIdStr);
                        if (empty($bigServerId) || empty($playerId)){
                            continue;
                        }

                        $playerAnnualAwardsVoteInfo = $this->redis->getPlayerAnnualAwardsVoteInfo($bigServerId, $playerId, $activityInfo['id'], $batchNo, $currAnnualAwardsTypeInfo['id']);
                        if (empty($playerAnnualAwardsVoteInfo['vote_cards'])){
                            continue;
                        }

                        $playerAnnualAwardsVoteInfo['vote_cards'] = json_decode($playerAnnualAwardsVoteInfo['vote_cards'], true);

                        try{
                            $cards = $this->_checkLineupCard($activityInfo['id'], $currAnnualAwardsTypeInfo, $playerAnnualAwardsVoteInfo['vote_cards']);
                            //保存选票
                            if (!empty($cards) && !empty($playerAnnualAwardsVoteInfo['vote_num'])){
                                foreach ($cards as $cardId => $cardValue){
                                    $no = $cardValue['no'];

                                    if (!empty($cardVotePosNumArr[$cardId][$no])){
                                        $cardVotePosNumArr[$cardId][$no] += $playerAnnualAwardsVoteInfo['vote_num'];
                                    }else{
                                        $cardVotePosNumArr[$cardId][$no] = $playerAnnualAwardsVoteInfo['vote_num'];
                                    }
                                }
                            }
                        } catch (Exception $e) {

                        }
                    }

                    if (!empty($cardVotePosNumArr)){
                        foreach ($cardVotePosNumArr as $cardId => $cardVoteArr){
                            foreach ($cardVoteArr as $no => $voteNum){
                                $this->redis->hIncrByAnnualAwardsCardVoteInfo($activityInfo['id'], $batchNo, $serverGroupStr, $currAnnualAwardsTypeInfo['id'], $cardId, array('vote_num_pos_'.$no => $voteNum, 'total_score' => $voteNum*$integralTypeArr[$no]), $expireTime);
                                Redis()->commitMulti();
                            }
                        }
                    }

                    //更新投票
                    $this->updateCardRank($activityInfo['id'], $batchNo, $serverGroupStr, $currAnnualAwardsTypeInfo['id'], $expireTime);
                    Redis()->commitMulti();
                }
            }
        }
        echo 'finish';
        return true;
    }
}