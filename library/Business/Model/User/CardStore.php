<?php
//卡牌收集墙(荣誉室)
class Model_User_CardStore extends Model_User_Base {
    private $redis;
    private $groupRedis;
    //收集卡牌最低品质(金卡开始)
    const MIN_CARD_QUALITY = 301;


    public function __construct() {
        parent::__construct();
        $this->redis = Redis('CardStore');
        $this->groupRedis = Redis('CardGroup');
    }



    /**
     * 荣誉墙列表
     * @return array
     */
    public function index(){
        $list = array();
        $storeIds = Static_Data::getCardStoreList();
        if(!empty($storeIds)){
            foreach ($storeIds as $storeId){
                $staticStore = Static_Data::getCardStoreInfo($storeId);
                if(empty($staticStore['state'])){
                    continue;
                }
                list($playerHasNum, $allNum) = $this->getStoreMemberNum($storeId, 1);
                $tmp = array(
                    'id'=>$storeId,
                    'title'=>$staticStore['title'],
                    'image'=>$staticStore['image'],
                    'all_num'=>$allNum,
                    'player_num'=>$playerHasNum,
                );
                $list[] = $tmp;
            }
        }
        //底蕴等级
        $playerStore = $this->redis->getPlayerStore($this->uid);
        $updataArr = array();
        if(empty($playerStore['exp'])){
            $updataArr['exp'] = $playerStore['exp'] = 0;
        }
        if(empty($playerStore['level'])){
            $updataArr['level'] = $playerStore['level'] = 1;
        }
        if(empty($playerStore['reward_level'])){
            $playerStore['reward_level'] = 1;
        }
        $maxLevel = Static_Data::getCardStoreMaxLevel();
        $storeLevel = Static_Data::getCardStoreLevelInfo($playerStore['level']);
        if($playerStore['level'] < $maxLevel){
            $storeNextLevel = Static_Data::getCardStoreLevelInfo($playerStore['level'] + 1);
            $showNextExp = $storeNextLevel['need_exp'] - $storeLevel['need_exp'];
            $showExp = $playerStore['exp'] - $storeLevel['need_exp'];
        }else{
            $storeLastLevel = Static_Data::getCardStoreLevelInfo($playerStore['level'] - 1);
            $showNextExp = $storeLevel['need_exp'] - $storeLastLevel['need_exp'];
            $showExp = $playerStore['exp'] - $storeLastLevel['need_exp'];
        }
        //下一级奖励
        $levelReward = array();
        if($playerStore['reward_level'] < $maxLevel){
            $rewardNextLevel = Static_Data::getCardStoreLevelInfo($playerStore['reward_level'] + 1);
        }else{
            $rewardNextLevel = Static_Data::getCardStoreLevelInfo($maxLevel);
        }
        if(!empty($rewardNextLevel['reward_detail_id'])){
            $rewardDetail = Static_Data::getRewardDetailInfo($rewardNextLevel['reward_detail_id']);
            $levelReward = tt_get_view_rewards($rewardDetail['awards']);
        }

        if($updataArr){
            $this->redis->setPlayerStore($this->uid, $updataArr, $this->playerExpireTime);
        }
        $result = array(
            'list'         => $list,
            'level'        => $playerStore['level'],
            'max_level'    => $maxLevel,
            'exp'          => $showExp,
            'next_exp'     => $showNextExp,
            'level_reward' => $levelReward,
            'reward_level' => $playerStore['reward_level'],
            'uniform'      => array(
                'image' => M("User_Uniform")->getSeasonList(1),
            ),
        );
        return $result;
    }

    /**
     * 领取等级奖励
     * @return array
     * @throws Exception
     */
    public function levelReward(){
        $this->addLock();
        //底蕴等级
        $playerStore = $this->redis->getPlayerStore($this->uid, array('level', 'exp', 'reward_level'));
        if(empty($playerStore['level'])){
            $playerStore['level'] = 1;
        }
        if(empty($playerStore['reward_level'])){
            $playerStore['reward_level'] = 1;
        }
        //已领取该奖励
        if($playerStore['reward_level'] >= $playerStore['level']){
            E(Constant_Status::ACTIVITY_REWARD_RECEIVED);
        }
        //最高级奖励
        $maxLevel = Static_Data::getCardStoreMaxLevel();
        if($playerStore['reward_level'] >= $maxLevel){
            E(Constant_Status::ACTIVITY_REWARD_RECEIVED);
        }
        $rewardNextLevel = Static_Data::getCardStoreLevelInfo($playerStore['reward_level'] + 1);
        if(empty($rewardNextLevel['reward_detail_id'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $exchange = array();
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($rewardNextLevel['reward_detail_id']);
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        $this->redis->setPlayerStore($this->uid, array('reward_level'=> $playerStore['reward_level'] + 1), $this->playerExpireTime);
        $result = array(
            'reward_level' => $playerStore['reward_level'] + 1,
            'exchange'     => $exchangeResult,
        );
        return $result;
    }

    /**
     * 单个荣誉墙球员列表详情
     * @param $storeId
     * @return array
     * @throws Exception
     */
    public function detail($storeId){
        $staticStore = Static_Data::getCardStoreInfo($storeId);
        if(empty($staticStore['state'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $list = array();
        $staticCardIds = Static_Data::getCardStoreMemberIds($storeId);
        $playerCardGroups = $this->groupRedis->pGetPlayerCardGroupInfo($this->uid, $staticCardIds, array('num'));
        $playerNum = 0;
        $oneKeyFalg = 0;
        if(!empty($staticCardIds)){
            foreach ($staticCardIds as $idx => $staticCardId) {
                $playerCardGroup = $playerCardGroups[$idx];
                $num = !empty($playerCardGroup['num'])?$playerCardGroup['num']:0;
                if($num > 0){
                    $playerNum ++;
                }
                $row = array(
                    'card_id' => $staticCardId,
                    'num'     => !empty($playerCardGroup['num'])?$playerCardGroup['num']:0,
                    'flag'    => $this->memberNumList($storeId, $staticCardId, 1),
                );
                $oneKeyFalg += $row['flag'];
                $list[] = $row;
            }
        }
        $result = array(
            'list'=>$list,
            'all_num'=>count($staticCardIds),
            'player_num'=>$playerNum,
            'one_key_flag'=>$oneKeyFalg,
        );
        return $result;
    }

    /**
     * 单个球员卡牌收集数量奖励
     * @param $storeId
     * @param $staticCardId
     * @return array
     * @throws Exception
     */
    public function memberNumList($storeId, $staticCardId, $flag = 0){
        $staticStore = Static_Data::getCardStoreInfo($storeId);
        if(empty($staticStore['state'])){
            if($flag){
                return 0;
            }
            E(Constant_Status::PARAM_ERROR);
        }
        $staticStoreMember = Static_Data::getCardStoreMemberInfo($storeId, $staticCardId);
        if(empty($staticStoreMember['state'])){
            if($flag){
                return 0;
            }
            E(Constant_Status::PARAM_ERROR);
        }
        $list = array();
        $numss = Static_Data::getCardStoreMemberNumList($storeId, $staticCardId);
        $playerCardGroup = $this->groupRedis->getPlayerCardGroupInfo($this->uid, $staticCardId, array('num'));
        $hasNum = !empty($playerCardGroup['num'])?$playerCardGroup['num']:0;
        $playerStoreMember = $this->redis->getPlayerStoreMember($this->uid, $storeId, $staticCardId, array('reward_list'));
        if($numss){
            foreach ($numss as $num){
                $numInfo = Static_Data::getCardStoreMemberNumInfo($storeId, $staticCardId, $num);
                if(empty($numInfo['state'])){
                    continue;
                }
                $isReceived = !empty($playerStoreMember['reward_list'][$num])?$playerStoreMember['reward_list'][$num]:0;
                if($flag && !$isReceived && $hasNum >= $num){
                    return 1;
                }
                $rewardDetail = Static_Data::getRewardDetailInfo($numInfo['reward_detail_id']);
                $tmp = array(
                    'need_num'    => $numInfo['num'],
                    'buff_id'     => $numInfo['buff_id'],
                    'add_exp'     => $numInfo['add_exp'],
                    'reward'      => tt_get_view_rewards($rewardDetail['awards']),
                    'is_received' => $isReceived,
                );
                $list[] = $tmp;
            }
        }
        if($flag){
            return 0;
        }
        $result = array(
            'list'=>$list,
            'has_num'=>$hasNum,
        );
        return $result;
    }

    /**
     * 领奖:单张卡牌收集数量
     * @param $storeId
     * @param $staticCardId
     * @param $num
     * @return array
     * @throws Exception
     */
    public function receiveMemberNum($storeId, $staticCardId, $num){
        $this->addLock();
        $staticStore = Static_Data::getCardStoreInfo($storeId);
        if(empty($staticStore['state'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $numInfo = Static_Data::getCardStoreMemberNumInfo($storeId, $staticCardId, $num);
        if(empty($numInfo['state']) || empty($numInfo['num'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $playerCardGroup = $this->groupRedis->getPlayerCardGroupInfo($this->uid, $staticCardId, array('num'));
        $hasNum = !empty($playerCardGroup['num'])?$playerCardGroup['num']:0;
        if($hasNum < $num){
            E(Constant_Status::CARD_STORE_MEMBER_NUM_SHORT);
        }
        $playerStoreMember = $this->redis->getPlayerStoreMember($this->uid, $storeId, $staticCardId, array('reward_list'));
        $rewardList = $playerStoreMember['reward_list'];
        if(!empty($rewardList[$num])){
            E(Constant_Status::CARD_STORE_MEMBER_NUM_REWARD);
        }
        $exchange = $exchangeResult = array();
        if(!empty($numInfo['reward_detail_id'])){
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($numInfo['reward_detail_id']);
            tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        //保存领奖记录
        $rewardList[$num] = $hasNum;
        $this->redis->setPlayerStoreMember($this->uid, $storeId, $staticCardId, array('reward_list'=>json_encode($rewardList)), $this->playerExpireTime);

        //底蕴经验值
        if(!empty($numInfo['add_exp'])){
            $this->redis->triggerAddPlayerCardStoreExp($this->uid, $numInfo['add_exp']);
        }

        //TODO::add buff
        if(!empty($numInfo['buff_id'])){
            $this->addCardStoreBuff($numInfo['buff_id']);
        }
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'cardStore', array('id'=>$storeId));
        $result = array(
            'exchange'=>$exchangeResult,
        );
        return $result;
    }

    public function addCardStoreBuff($buffId){

    }

    /**
     * 获取玩家荣誉墙Buff列表
     * @param int $playerId
     * @return array
     */
    public function getCardStoreBuffIds($playerId = 0){
        if(empty($playerId)){
            $playerId = $this->uid;
        }
        $addBuffList = array();
        $storeIds = Static_Data::getCardStoreList();
        if(!empty($storeIds)){
            foreach ($storeIds as $storeId){
                $staticCardIds = Static_Data::getCardStoreMemberIds($storeId);
                $playerStoreMembers = $this->redis->pGetPlayerStoreMember($playerId, $storeId, $staticCardIds, array('reward_list'));
                foreach ($staticCardIds as $idx => $staticCardId) {
                    $playerStoreMember = $playerStoreMembers[$idx];
                    $playerNumRewardList = json_decode($playerStoreMember['reward_list'], true);
                    if(empty($playerNumRewardList)){
                        continue;
                    }
                    //已领奖列表
                    foreach ($playerNumRewardList as $num =>$rewardHasNum){
                        $numInfo = Static_Data::getCardStoreMemberNumInfo($storeId, $staticCardId, $num);
                        if(!empty($numInfo['buff_id'])){
                            if(!isset($addBuffList[$numInfo['buff_id']])){
                                $addBuffList[$numInfo['buff_id']] = 0;
                            }
                            $addBuffList[$numInfo['buff_id']] ++;
                        }
                    }
                }

                //羁绊已领奖列表
                $typeNumList = Static_Data::getCardStoreYokeTypeNums($storeId);
                $typeList  = array_keys($typeNumList);
                $playerStoreYokes = $this->redis->pGetPlayerStoreYoke($this->uid, $storeId, $typeList, array('reward_list'));
                foreach ($typeList as $tidx =>$type){
                    $playerStoreYoke = $playerStoreYokes[$tidx];
                    $playerYokeRewardList = json_decode($playerStoreYoke['reward_list'], true);
                    if(empty($playerYokeRewardList)){
                        continue;
                    }
                    foreach ($playerYokeRewardList as $yokeNum =>$ableNum){
                        $yokeInfo = Static_Data::getCardStoreYokeInfo($storeId, $type, $yokeNum);
                        if(!empty($yokeInfo['buff_id'])){
                            if(!isset($addBuffList[$yokeInfo['buff_id']])){
                                $addBuffList[$yokeInfo['buff_id']] = 0;
                            }
                            $addBuffList[$yokeInfo['buff_id']] ++;
                        }
                    }
                }
            }
        }
        $result = array(
            'list'=>$addBuffList,
        );
        return $result;
    }

    /**
     * 阵容不同位置BUFF列表
     * @param $addBuffList
     * @return array
     */
    public function getPosBuffList($lineupType, $playerId){
        $posBuffList = array();
        //不能直接同步赛季的阵容不享受此玩法buff加成
        if(empty(M("User_Lineup")->lineupTypeArr[$lineupType]['is_sync_season'])){
            return $posBuffList;
        }
        $addList = $this->getCardStoreBuffIds($playerId);
        if(empty($addList['list'])){
            return $posBuffList;
        }
        foreach ($addList['list'] as $buffId =>$buffNum){
            $staticBuff = Static_Data::getBuffInfo($buffId);
            //指定位置才能生效
            if($staticBuff['target_pos_list']) {
                $targetPosList = explode(',', $staticBuff['target_pos_list']);
                foreach ($targetPosList as $targetPos){
                    if(!isset($posBuffList[$targetPos])){
                        $posBuffList[$targetPos] = array();
                    }
                    $posBuffList[$targetPos][$buffId] = $buffNum;
                }
            }
        }
        return $posBuffList;
    }

    /**
     * 一键领取本荣誉墙下所有卡牌收集数量奖励
     * @param $storeId
     * @return array
     * @throws Exception
     */
    public function onekeyReceiveMemberNum($storeId){
        $this->addLock();
        $staticStore = Static_Data::getCardStoreInfo($storeId);
        if(empty($staticStore['state'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $addTotalExp = 0;
        $exchange = $exchangeResult = $allRewardLis = $addBuffList =array();
        $staticCardIds = Static_Data::getCardStoreMemberIds($storeId);
        $playerCardGroups = $this->groupRedis->pGetPlayerCardGroupInfo($this->uid, $staticCardIds, array('num'));
        foreach ($staticCardIds as $idx => $staticCardId) {
            $playerCardGroup = $playerCardGroups[$idx];
            $hasNum = !empty($playerCardGroup['num'])?$playerCardGroup['num']:0;
            if(empty($hasNum)){
                continue;
            }
            $numss = Static_Data::getCardStoreMemberNumList($storeId, $staticCardId);
            $playerStoreMember = $this->redis->getPlayerStoreMember($this->uid, $storeId, $staticCardId, array('reward_list'));
            //已领奖列表
            $memebrRewardList = $playerStoreMember['reward_list'];
            if($numss){
                $hasReward = 0;
                foreach ($numss as $num){
                    if($hasNum < $num){
                        break;
                    }
                    //已领奖
                    if(!empty($memebrRewardList[$num])){
                        continue;
                    }
                    $numInfo = Static_Data::getCardStoreMemberNumInfo($storeId, $staticCardId, $num);
                    if(empty($numInfo['state'])){
                        continue;
                    }
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($numInfo['reward_detail_id']);
                    tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
                    $addTotalExp += $numInfo['add_exp'];
                    //TODO::BUFF ID
                    if(!empty($numInfo['buff_id'])){
                        if(!isset($addBuffList[$numInfo['buff_id']])){
                            $addBuffList[$numInfo['buff_id']] = 0;
                        }
                        $addBuffList[$numInfo['buff_id']] ++;
                        $this->addCardStoreBuff($numInfo['buff_id']);
                    }
                    $memebrRewardList[$num] = $hasNum;
                    $hasReward = 1;
                    if(!isset($allRewardLis[$staticCardId])){
                        $allRewardLis[$staticCardId] = array();
                    }
                    $allRewardLis[$staticCardId][$num] = $hasNum;
                }
                //保存领奖记录
                if($hasReward){
                    $this->redis->setPlayerStoreMember($this->uid, $storeId, $staticCardId, array('reward_list'=>json_encode($memebrRewardList)), $this->playerExpireTime);
                }
            }
        }
        //奖励都已经领取
        if(empty($exchange)){
            E(Constant_Status::CARD_STORE_MEMBER_NUM_REWARD);
        }
        //底蕴经验值
        if(!empty($addTotalExp)){
            $this->redis->triggerAddPlayerCardStoreExp($this->uid, $addTotalExp);
        }
        $exchangeResult = M('User_Player')->exchange($exchange);
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'cardStore', array('id'=>$storeId));
        $result = array(
            'add_exp'   => $addTotalExp,
            'buff_list' => $addBuffList,
            'list'      => $allRewardLis,
            'exchange'  => $exchangeResult,
        );
        return $result;
    }


    private function getStoreMemberNum($storeId, $type){
        $staticCardIds = Static_Data::getCardStoreMemberIds($storeId);
        $playerCardGroups = $this->groupRedis->pGetPlayerCardGroupInfo($this->uid, $staticCardIds, array('num'));
        $hasNum = 0;
        if(!empty($staticCardIds)){
            if($type == 1){
                foreach ($staticCardIds as $idx => $staticCardId) {
                    $playerCardGroup = $playerCardGroups[$idx];
                    $num = !empty($playerCardGroup['num'])?$playerCardGroup['num']:0;
                    if($num > 0){
                        $hasNum ++;
                    }
                }
            }else if($type == 2){
                $numList = array();
                foreach ($staticCardIds as $idx => $staticCardId) {
                    $playerCardGroup = $playerCardGroups[$idx];
                    $num = !empty($playerCardGroup['num'])?$playerCardGroup['num']:0;
                    if(empty($num)){
                        return 0;
                    }
                    $numList[$staticCardId] = $num;
                }
                //正序
                asort($numList);
                $hasNum = current($numList);
            }

        }
        return array($hasNum, count($staticCardIds));
    }

    /**
     * 球员墙集卡数量奖励列表
     * @param $storeId
     * @param $type:1=不同球员数量 2=整套收集数量
     * @return array
     * @throws Exception
     */
    public function numList($storeId, $type, $flag = 0){
        $staticStore = Static_Data::getCardStoreInfo($storeId);
        if(empty($staticStore['state'])){
            if($flag){
                return 0;
            }
            E(Constant_Status::PARAM_ERROR);
        }
        if(!in_array($type, array(1, 2))){
            if($flag){
                return 0;
            }
            E(Constant_Status::PARAM_ERROR);
        }
        $list = array();
        list($hasNum, $allNum) = $this->getStoreMemberNum($storeId, $type);
        $numss = Static_Data::getCardStoreNumList($storeId, $type);
        $playerStore = $this->redis->getPlayerCardStore($this->uid, $storeId, array('reward_list_'.$type));
        if($numss){
            foreach ($numss as $num){
                $numInfo = Static_Data::getCardStoreNumInfo($storeId, $type, $num);
                if(empty($numInfo['state'])){
                    continue;
                }
                $isReceived = !empty($playerStore['reward_list_'.$type][$num])?$playerStore['reward_list_'.$type][$num]:0;
                if($flag && !$isReceived && $hasNum >= $num){
                    return 1;
                }
                $rewardDetail = Static_Data::getRewardDetailInfo($numInfo['reward_detail_id']);
                $tmp = array(
                    'need_num'    => $numInfo['num'],
                    'reward'      => tt_get_view_rewards($rewardDetail['awards']),
                    'is_received' => $isReceived,
                );
                $list[] = $tmp;
            }
        }
        if($flag){
            return 0;
        }
        $result = array(
            'list'=>$list,
            'has_num'=>$hasNum,
        );
        return $result;
    }

    /**
     * 球员墙集卡数量奖励列表
     * @param $storeId
     * @return array
     * @throws Exception
     */
    public function receiveNum($storeId, $type, $num){
        $this->addLock();
        $staticStore = Static_Data::getCardStoreInfo($storeId);
        if(empty($staticStore['state'])){
            E(Constant_Status::PARAM_ERROR);
        }
        if(!in_array($type, array(1, 2))){
            E(Constant_Status::PARAM_ERROR);
        }
        $numInfo = Static_Data::getCardStoreNumInfo($storeId, $type, $num);
        if(empty($numInfo['state']) || empty($numInfo['num'])){
            E(Constant_Status::PARAM_ERROR);
        }
        list($hasNum, $allNum) = $this->getStoreMemberNum($storeId, $type);
        if($hasNum < $numInfo['num']){
            E(Constant_Status::CARD_STORE_MEMBER_NUM_SHORT);
        }
        $playerStoreMember = $this->redis->getPlayerCardStore($this->uid, $storeId, array('reward_list_'.$type));
        $rewardList = $playerStoreMember['reward_list_'.$type];
        if(!empty($rewardList[$num])){
            E(Constant_Status::CARD_STORE_MEMBER_NUM_REWARD);
        }
        $exchange = $exchangeResult = array();
        if(!empty($numInfo['reward_detail_id'])){
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($numInfo['reward_detail_id']);
            tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        //保存领奖记录
        $rewardList[$num] = $hasNum;
        $this->redis->setPlayerCardStore($this->uid, $storeId, array('reward_list_'.$type=>json_encode($rewardList)), $this->playerExpireTime);
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'cardStore', array('id'=>$storeId));
        $result = array(
            'exchange'=>$exchangeResult,
        );
        return $result;
    }

    /**
     * 羁绊列表
     * @param $storeId
     * @return array
     * @throws Exception
     */
    public function yokeList($storeId, $flag = 0){
        $staticStore = Static_Data::getCardStoreInfo($storeId);
        if(empty($staticStore['state'])){
            if($flag){
                return 0;
            }
            E(Constant_Status::PARAM_ERROR);
        }
        $hasList = $list = array();
        $typeNumList = Static_Data::getCardStoreYokeTypeNums($storeId);
        if($typeNumList){
            foreach ($typeNumList as $type =>$typeInfo){
                $staticCardIds = $typeInfo['card_ids'];
                foreach ($staticCardIds as $staticCardId){
                    if(!isset($hasList[$staticCardId])){
                        $playerCardGroup = $this->groupRedis->getPlayerCardGroupInfo($this->uid, $staticCardId, array('num'));
                        $hasList[$staticCardId] = !empty($playerCardGroup['num'])?$playerCardGroup['num']:0;
                    }
                }

                $playerStoreYoke = $this->redis->getPlayerStoreYoke($this->uid, $storeId, $type, array('reward_list'));
                $rewardList = $playerStoreYoke['reward_list'];
                foreach ($typeInfo['num_list'] as $num){
                    $yokeInfo =  Static_Data::getCardStoreYokeInfo($storeId, $type, $num);
                    if(empty($yokeInfo['state'])){
                        continue;
                    }
                    if(empty($yokeInfo['card_ids'])){
                        continue;
                    }
                    //已领奖 && 不是本类型最后一个
                    if(!empty($rewardList[$num]) && $num < $typeInfo['max_num']){
                        continue;
                    }
                    $cardsList = array();
                    $ableNum = 0;
                    foreach ($yokeInfo['card_ids'] as $cardId){
                        $cardsList[$cardId] = !empty($hasList[$cardId])?$hasList[$cardId]:0;
                        if($cardsList[$cardId] >= $num){
                            $ableNum ++;
                        }
                    }
                    //需要集齐卡牌数量
                    $needAbleNum = count($yokeInfo['card_ids']);
                    if($flag && $ableNum > 0 && $ableNum >= $needAbleNum && empty($rewardList[$num])){
                        return 1;
                    }
                    $rewardDetail = Static_Data::getRewardDetailInfo($yokeInfo['reward_detail_id']);
                    $disAble = 1;
                    if($ableNum >= $needAbleNum && empty($rewardList[$num])){
                        $disAble = 0;
                    }
                    $sort = sprintf("%01d", $disAble) . sprintf("%06d", $type);
                    $sort = intval($sort);
                    $tmp = array(
                        'type'        => $type,
                        'num'         => $num,
                        'card_list'   => $cardsList,
                        'title'       => $yokeInfo['title'],
                        'buff_id'     => $yokeInfo['buff_id'],
                        'add_exp'     => $yokeInfo['add_exp'],
                        'reward'      => tt_get_view_rewards($rewardDetail['awards']),
                        'is_received' => !empty($rewardList[$num])?1:0,
                        'sort'        => $sort,
                    );
                    $list[] = $tmp;
                    break;
                }
            }
        }
        if($flag){
            return 0;
        }
        if($list){
            $list = tt_array_sort($list, 'sort', 'SORT_ASC');
        }
        $result = array(
            'list' => $list,
        );
        return $result;
    }

    /**
     * 同类型羁绊奖励列表
     * @param $storeId
     * @param $type
     * @return array
     * @throws Exception
     */
    public function typeYokeList($storeId, $type){
        $staticStore = Static_Data::getCardStoreInfo($storeId);
        if(empty($staticStore['state'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $hasList = $list = array();
        $typeNumList = Static_Data::getCardStoreYokeTypeNums($storeId);
        if(empty($typeNumList[$type])){
            E(Constant_Status::PARAM_ERROR);
        }
        $typeInfo = $typeNumList[$type];
        $staticCardIds = $typeInfo['card_ids'];
        foreach ($staticCardIds as $staticCardId){
            if(!isset($hasList[$staticCardId])){
                $playerCardGroup = $this->groupRedis->getPlayerCardGroupInfo($this->uid, $staticCardId, array('num'));
                $hasList[$staticCardId] = !empty($playerCardGroup['num'])?$playerCardGroup['num']:0;
            }
        }
        $playerStoreYoke = $this->redis->getPlayerStoreYoke($this->uid, $storeId, $type, array('reward_list'));
        $rewardList = $playerStoreYoke['reward_list'];
        foreach ($typeInfo['num_list'] as $num){
            $yokeInfo =  Static_Data::getCardStoreYokeInfo($storeId, $type, $num);
            if(empty($yokeInfo['state'])){
                continue;
            }
            if(empty($yokeInfo['card_ids'])){
                continue;
            }
            $cardsList = array();
            $ableNum = 0;
            foreach ($yokeInfo['card_ids'] as $cardId){
                $cardsList[$cardId] = !empty($hasList[$cardId])?$hasList[$cardId]:0;
                if($cardsList[$cardId] >= $num){
                    $ableNum ++;
                }
            }
            //需要集齐卡牌数量
            $needAbleNum = count($yokeInfo['card_ids']);
            $rewardDetail = Static_Data::getRewardDetailInfo($yokeInfo['reward_detail_id']);
            $isAble = 0;
            if($ableNum >= $needAbleNum && empty($rewardList[$num])){
                $isAble = 1;
            }
            $tmp = array(
                'type'        => $type,
                'num'         => $num,
                'card_list'   => $cardsList,
                'title'       => $yokeInfo['title'],
                'buff_id'     => $yokeInfo['buff_id'],
                'add_exp'     => $yokeInfo['add_exp'],
                'reward'      => tt_get_view_rewards($rewardDetail['awards']),
                'is_able'     => $isAble,
                'is_received' => !empty($rewardList[$num])?1:0,
            );
            $list[] = $tmp;
        }
        $result = array(
            'list' => $list,
        );
        return $result;
    }

    /**
     * 羁绊领奖
     * @param $storeId
     * @param $type
     * @param $num
     * @return array
     * @throws Exception
     */
    public function receiveYoke($storeId, $type, $num){
        $this->addLock();
        $staticStore = Static_Data::getCardStoreInfo($storeId);
        if(empty($staticStore['state']) || !tt_is_int($num)){
            E(Constant_Status::PARAM_ERROR);
        }
        $yokeInfo = Static_Data::getCardStoreYokeInfo($storeId, $type, $num);
        if(empty($yokeInfo['state']) || empty($yokeInfo['card_ids']) || empty(count($yokeInfo['card_ids']))){
            E(Constant_Status::PARAM_ERROR);
        }
        $playerStoreYoke = $this->redis->getPlayerStoreYoke($this->uid, $storeId, $type, array('reward_list'));
        $rewardList = $playerStoreYoke['reward_list'];
        if(!empty($rewardList[$num])){
            E(Constant_Status::CARD_STORE_MEMBER_NUM_REWARD);
        }
        $ableNum = 0;
        foreach ($yokeInfo['card_ids'] as $cardId){
            $playerCardGroup = $this->groupRedis->getPlayerCardGroupInfo($this->uid, $cardId, array('num'));
            $hasNum = !empty($playerCardGroup['num'])?$playerCardGroup['num']:0;
            if($hasNum < $num){
                E(Constant_Status::CARD_STORE_MEMBER_NUM_REWARD);
            }
            $ableNum ++;
        }
        if(empty($ableNum) || $ableNum != count($yokeInfo['card_ids'])){
            E(Constant_Status::CARD_STORE_MEMBER_NUM_REWARD);
        }

        $exchange = $exchangeResult = array();
        if(!empty($yokeInfo['reward_detail_id'])){
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($yokeInfo['reward_detail_id']);
            tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        //保存领奖记录
        $rewardList[$num] = $ableNum;
        $this->redis->setPlayerStoreYoke($this->uid, $storeId, $type,  array('reward_list'=>json_encode($rewardList)), $this->playerExpireTime);

        //底蕴经验值
        if(!empty($yokeInfo['add_exp'])){
           $this->redis->triggerAddPlayerCardStoreExp($this->uid, $yokeInfo['add_exp']);
        }

        //TODO::add buff
        if(!empty($yokeInfo['buff_id'])){
            $this->addCardStoreBuff($yokeInfo['buff_id']);
        }
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'cardStore', array('id'=>$storeId));
        $result = array(
            'exchange'=>$exchangeResult,
        );
        return $result;
    }

    /**
     * 底蕴等级排行榜
     * @return array
     */
    public function rankList(){
        $rankNum = 100;
        $rank = $playerRank = 0;
        $list = array();
        $rankList = $this->redis->getCardStoreLevelList($this->serverId, Constant_Param::COMMON_CARD_TYPE, 0, $rankNum);
        if($rankList){
            foreach ($rankList as $playerId =>$exp){
                $rank ++;
                $itemPlayerInfo = M('User_Fight')->showPlayerInfo($playerId, Model_User_Lineup::LINEUP_TYPE_SEASON);
                $itemPlayerInfo['rank'] = $rank;
                $itemPlayerInfo['is_self'] = $playerId == $this->uid;
                if($playerId == $this->uid){
                    $playerRank = $rank;
                }
                $rankPlayerStore = $this->redis->getPlayerStore($playerId);
                //补充过期玩家等级为空
                if(empty($rankPlayerStore['level'])){
                    $rankPlayerStore['level'] = $this->getLevelByExp($exp);
                }
                $itemPlayerInfo['level'] = !empty($rankPlayerStore['level'])?$rankPlayerStore['level']:1;
                $itemPlayerInfo['exp'] = (int)$exp;
                $list[] = $itemPlayerInfo;
            }
        }
        $playerStore = $this->redis->getPlayerStore($this->uid);
        $result = array(
            'rank_list'=>$list,
            'my'=>array(
                'exp'=>!empty($playerStore['exp'])?$playerStore['exp']:0,
                'level'=>!empty($playerStore['level'])?$playerStore['level']:1,
                'rank'=>$playerRank,
                'player_info'=> M('User_Fight')->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON),
            ),
        );
        return $result;
    }

    //根据Exp查找对应的Level
    public function getLevelByExp($checkExp){
        $maxLevel = Static_Data::getCardStoreMaxLevel();
        $showLevel = 1;
        for ($level = 1; $level <= $maxLevel; $level ++){
            $staticLevel = Static_Data::getCardStoreLevelInfo($level);
            if($checkExp < $staticLevel['need_exp']) {
                break;
            }
            $showLevel = $level;
        }
        return $showLevel;
    }

    /**
     * 荣誉室：底蕴经验值++
     * @param $addExp
     * @return bool
     */
    public function queueAddPlayerCardStoreExp($addExp){
        if($addExp <= 0){
            return false;
        }
        $maxLevel = Static_Data::getCardStoreMaxLevel();
        if(empty($maxLevel)){
            return false;
        }
        $playerStore = $this->redis->getPlayerStore($this->uid);
        if(empty($playerStore['exp'])){
            $playerStore['exp'] = 0;
        }
        if(empty($playerStore['level'])){
            $playerStore['level'] = 1;
        }
        $newExp = $playerStore['exp'] + $addExp;
        $oldLevel = $newLevel = (int)$playerStore['level'];
        $updateArr = array(
            'exp'=>$newExp,
        );
        for ($level = $playerStore['level'] + 1; $level <= $maxLevel; $level ++){
            $staticLevel = Static_Data::getCardStoreLevelInfo($level);
            if($newExp < $staticLevel['need_exp']) {
                break;
            }
            $newLevel = $level;
            $updateArr['level'] = $level;
        }
        //底蕴等级榜单++
        $this->redis->addCardStoreLevelRank($this->uid , $newExp, $this->serverId);

        $this->redis->setPlayerStore($this->uid, $updateArr, $this->playerExpireTime);
        Redis()->commitMulti();
        return true;
    }

    //获取单个礼包重置批次号
    public function getGiftBatchNo($loopType){
        $giftBatchNo = 0;
        //默认不过期
        $expireSeconds = 0;
        //重置0否(1=日重置 2=周重置 3=月重置)
        if($loopType == 1){
            $giftBatchNo = date("Ymd");
            $expireSeconds = 86400 * 3;
        }else if($loopType == 2){
            $giftBatchNo = tt_monday_date_format() . "0";
            $expireSeconds = 86400 * 15;
        }else if($loopType == 3){
            $giftBatchNo = date("Ym");
            $expireSeconds = 86400 * 60;
        }
        return array($giftBatchNo, $expireSeconds);
    }

    /**
     * 礼包列表
     * @param $storeId
     * @return array
     * @throws Exception
     */
    public function giftList($storeId, $type = 0, $flag = 0){
        if($type == 1){
            //球衣礼包不分赛季
            $storeId = 0;
        }else{
            $staticStore = Static_Data::getCardStoreInfo($storeId);
            if(empty($staticStore['state']) ){
                if($flag){
                    return 0;
                }
                E(Constant_Status::PARAM_ERROR);
            }
        }
        $list = array();
        $nowTime = tt_time();
        $giftIds = Static_Data::getStoreGiftList($storeId, $type);
        if(!empty($giftIds)){
            foreach ($giftIds as $giftId){
                $giftInfo = Static_Data::getStoreGiftInfo($giftId);
                if($giftInfo['type'] != $type){
                    continue;
                }
                if(empty($giftInfo['state']) || $giftInfo['card_store_id'] != $storeId){
                    continue;
                }
                if(!empty($giftInfo['start_time']) && $nowTime < $giftInfo['start_time']){
                    continue;
                }
                if(!empty($giftInfo['end_time']) && $nowTime > $giftInfo['end_time']){
                    continue;
                }
                if(empty($giftInfo['loop_type'])){
                    //总限购
                    if($type == 1){
                        //球衣
                        $playerStore = Redis("Uniform")->getPlayerUniformDetail($this->uid , array('gift_list'));
                    }else{
                        $playerStore = $this->redis->getPlayerCardStore($this->uid, $storeId, array('gift_list'));
                    }
                    $buyedNum = !empty($playerStore['gift_list'][$giftId])?$playerStore['gift_list'][$giftId]:0;
                }else{
                    list($giftBatchNo) = $this->getGiftBatchNo($giftInfo['loop_type']);
                    $buyedNum = $this->redis->getPlayerStoreGift($this->uid, $storeId, $giftId, $giftBatchNo);
                }
                //免费礼包红点
                if($flag && empty($giftInfo['price']) && empty($buyedNum)){
                    return 1;
                }
                $giftInfo['buy_num'] = $buyedNum;

                if($giftInfo['buy_type'] == 0) {
                    $giftInfo['init_price'] = M("User_Payment")->getInitPrice($giftInfo['init_price']);
                    $giftInfo['price'] = M("User_Payment")->getInitPrice($giftInfo['price']);
                }
                $rewardDetail = Static_Data::getRewardDetailInfo($giftInfo['reward']);
                $giftInfo["reward_list"] = tt_get_view_rewards($rewardDetail['awards']);
                $list[] = $giftInfo;

            }
        }
        if($flag){
            return 0;
        }
        $result = array(
            'list' => $list,
        );
        return $result;
    }

    /**
     * 购买礼包
     * @param $giftId
     * @return array
     * @throws Exception
     */
    public function buyGift($giftId){
        $this->addLock();
        $giftInfo = Static_Data::getStoreGiftInfo($giftId);
        if(empty($giftInfo['state'])){
            E(Constant_Status::PARAM_ERROR);
        }
        if($giftInfo['type'] == 1){
            //球衣礼包不分赛季
            $storeId = 0;
        }else{
            if(empty($giftInfo['card_store_id'])){
                E(Constant_Status::PARAM_ERROR);
            }
            $storeId = $giftInfo['card_store_id'];
            $staticStore = Static_Data::getCardStoreInfo($storeId);
            if(empty($staticStore['state']) ){
                E(Constant_Status::PARAM_ERROR);
            }
        }

        $nowTime = tt_time();
        if(!empty($giftInfo['start_time']) && $nowTime < $giftInfo['start_time']){
            E(Constant_Status::PARAM_ERROR);
        }
        if(!empty($giftInfo['end_time']) && $nowTime > $giftInfo['end_time']){
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($giftInfo['loop_type'])){
            if($giftInfo['type'] == 1){
                //球衣礼包不分赛季
                $playerStore = Redis("Uniform")->getPlayerUniformDetail($this->uid , array('gift_list'));
            }else{
                $playerStore = $this->redis->getPlayerCardStore($this->uid, $storeId, array('gift_list'));
            }
            $buyedNum = !empty($playerStore['gift_list'][$giftId])?$playerStore['gift_list'][$giftId]:0;
        }else{
            list($giftBatchNo) = $this->getGiftBatchNo($giftInfo['loop_type']);
            $buyedNum = $this->redis->getPlayerStoreGift($this->uid, $storeId, $giftId, $giftBatchNo);
        }
        //已达购买上限
        if(!empty($giftInfo['limit_num']) && $buyedNum >= $giftInfo['limit_num']){
            E(Constant_Status::STAGE_CHALLENGE_BUY_TIMES);
        }

        $exchange = array();
        $totalCost = $giftInfo["price"] ;
        if (!empty($giftInfo["buy_type"])) { //资源购买
            tt_cost_to_exchange(array(array($giftInfo["buy_type"], 0, $totalCost)), $exchange);
            $result = $this->finishBuyCardStoreGift($storeId, $giftId,  $exchange, 1);
        } else {
            if(!empty($giftInfo["price"])){
                $args = array(
                    'type' => Constant_Param::NON_TYPE_CARD_STORE_GIFT,
                    'type_id' => $storeId,
                    'payment_id' => $giftId,
                    'num' => $totalCost,
                    'name' => $giftInfo['title'],
                    'extra' => $giftInfo['type'],
                );
                M("User_Payment")->setArgs($args);
                list($payOk, $result) = M('User_Player')->pay($exchange);
            }else{
                $result = $this->finishBuyCardStoreGift($storeId, $giftId, $exchange, 1);
            }
        }
        return $result;
    }


    /**
     * 自选礼包购买成功
     * @param $optionalId
     * @param array $exchange
     * @return array
     * @throws Exception
     */
    public function finishBuyCardStoreGift($storeId, $giftId, $exchange = array(), $isNotify = 0) {
        $giftInfo = Static_Data::getStoreGiftInfo($giftId);
        if(empty($giftInfo['state'])){
            E(Constant_Status::PARAM_ERROR);
        }
        if($giftInfo['type'] == 1){
            //球衣礼包不分赛季
            $storeId = 0;
        }else{
            if(empty($giftInfo['card_store_id'])){
                E(Constant_Status::PARAM_ERROR);
            }
            if($giftInfo['card_store_id'] != $storeId){
                E(Constant_Status::PARAM_ERROR);
            }
            $staticStore = Static_Data::getCardStoreInfo($storeId);
            if(empty($staticStore['state']) ){
                E(Constant_Status::PARAM_ERROR);
            }
        }
        $nowTime = tt_time();
        if(!empty($giftInfo['start_time']) && $nowTime < $giftInfo['start_time']){
            E(Constant_Status::PARAM_ERROR);
        }
        if(!empty($giftInfo['end_time']) && $nowTime > $giftInfo['end_time']){
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($giftInfo['loop_type'])){
            if($giftInfo['type'] == 1){
                //球衣礼包不分赛季
                $playerStore = Redis("Uniform")->getPlayerUniformDetail($this->uid , array('gift_list'));
            }else{
                $playerStore = $this->redis->getPlayerCardStore($this->uid, $storeId, array('gift_list'));
            }
            $buyList = !empty($playerStore['gift_list'])?$playerStore['gift_list']:array();
            $buyedNum = !empty($buyList[$giftId])?$buyList[$giftId]:0;
            //已达购买上限
            if(!empty($giftInfo['limit_num']) && $buyedNum >= $giftInfo['limit_num']){
                E(Constant_Status::STAGE_CHALLENGE_BUY_TIMES);
            }
            //总限购 购买数量++
            if(empty($buyList[$giftId])){
                $buyList[$giftId] = 0;
            }
            $buyList[$giftId] ++;
            //球衣
            if($giftInfo['type'] == 1){
                Redis("Uniform")->setPlayerUniformDetail($this->uid, array('gift_list'=>json_encode($buyList)), $this->playerExpireTime);
            }else{
                $this->redis->setPlayerCardStore($this->uid, $storeId, array('gift_list'=>json_encode($buyList)), $this->playerExpireTime);
            }
        }else{
            list($giftBatchNo, $expireSeconds) = $this->getGiftBatchNo($giftInfo['loop_type']);
            $buyedNum = $this->redis->getPlayerStoreGift($this->uid, $storeId, $giftId, $giftBatchNo);
            //已达购买上限
            if(!empty($giftInfo['limit_num']) && $buyedNum >= $giftInfo['limit_num']){
                E(Constant_Status::STAGE_CHALLENGE_BUY_TIMES);
            }
            //已购买数量+1
            $this->redis->hcrPlayerStoreGift($this->uid, $storeId, $giftId, $giftBatchNo, $expireSeconds);
        }
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($giftInfo['reward']);
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange, $isNotify);

        //免费礼包 更新红点
        if(empty($giftInfo["price"])){
            if($giftInfo['type'] == 1){
                M('User_Flag')->triggerFlag($this->uid, 'uniform', array('id'=>$storeId));
            }else{
                M('User_Flag')->triggerFlag($this->uid, 'cardStore', array('id'=>$storeId));
            }
        }
        $result = array(
            'exchange'  => $exchangeResult,
            'buyed_num' => $buyedNum +1,
        );
        return $result;
    }

    /**
     * 更新红点
     */
    public function queueUpdateFlag($storeId = 0){
        $flagList = array();
        if(empty($storeId)){
            $storeIds = Static_Data::getCardStoreList();
        }else{
            $storeIds = array($storeId);
            $playerFlag = Redis('Flag')->getPlayerFlag($this->uid, array('card_store'));
            if(!empty($playerFlag['card_store'])){
                $cardStoreList = json_decode($playerFlag['card_store'], true);
                if(!empty($cardStoreList)){
                    $flagList = $cardStoreList;
                }
            }
        }

        if(!empty($storeIds)){
            foreach ($storeIds as $storeId){
                $flagList[$storeId] = array();
                $staticCardIds = Static_Data::getCardStoreMemberIds($storeId);
                //单张卡收集数量奖励
                foreach ($staticCardIds as $staticCardId){
                    $hasReward = $this->memberNumList($storeId, $staticCardId, 1);
                    if($hasReward){
                        $flagList[$storeId][1] = 1;
                        break;
                    }
                }

                //卡套收集奖励
                foreach (array(1, 2) as $type){
                    $hasReward = $this->numList($storeId, $type, 1);
                    if($hasReward){
                        $flagList[$storeId][$type + 1] = 1;
                        break;
                    }
                }

                //羁绊收集奖励
                $hasReward = $this->yokeList($storeId, 1);
                if($hasReward){
                    $flagList[$storeId][4] = 1;
                }

                //免费礼包
                $hasFree = $this->giftList($storeId, 0,1);
                if($hasFree){
                    $flagList[$storeId][5] = 1;
                }
            }
        }

        $playerStore = $this->redis->getPlayerStore($this->uid);
        if(empty($playerStore['level'])){
            $playerStore['level'] = 1;
        }
        if(empty($playerStore['reward_level'])){
            $playerStore['reward_level'] = 1;
        }
        $flagList[0] = 0;
        //升级奖励红点
        if($playerStore['reward_level'] < $playerStore['level']){
            $flagList[0] = 1;
        }
        $result = $flagList;
        //更新红点
        M('User_Flag')->setPlayerFlag(['card_store' => $result]);
        Redis()->commitMulti();
        return array(
            'card_store' => $result,
        );
    }

    /**
     * 修复玩家荣誉墙卡牌数据
     * 遍历集卡活动玩家卡牌总张数
     * @return array
     * @throws Exception
     */
    public function queueRepairPlayerStoreCard(){
        $player = Redis('Player')->getPlayerById($this->uid, ['store_repair_time']);
        //已修复
        if(!empty($player['store_repair_time'])){
            return false;
        }
        //春夏秋冬季卡收集活动
        $activityIds = array(2061,2001,312,1772);
        $activityIdStr = implode(',', $activityIds);
        $playerGatherList = Dao("Game_Player")->querySql("SELECT  card_id, SUM(num) as total_num  FROM `player_activity_gather` WHERE player_id = $this->uid  AND activity_id IN ( $activityIdStr ) GROUP BY card_id ");
        if(empty($playerGatherList)){
            return false;
        }
        $nowTime = tt_time();
        $result = $staticCardList = array();
        foreach ($playerGatherList as $playerGather){
            $staticCardId = $playerGather['card_id'];
            $totalNum = $playerGather['total_num'];
            $staticCardList[$staticCardId] = $totalNum;
        }
        $count = 0;
        $staticCardIds = array_keys($staticCardList);
        $playerCardGroups = $this->groupRedis->pGetPlayerCardGroupInfo($this->uid, $staticCardIds, array('num'));
        foreach ($staticCardIds as $idx => $repairCardId) {
            $playerCardGroup = $playerCardGroups[$idx];
            $groupNum = !empty($playerCardGroup['num'])?$playerCardGroup['num']:0;
            $repairNum = $staticCardList[$repairCardId];
            if($groupNum != $repairNum){
                $count ++;
                $this->groupRedis->reloadPlayerCardGroupInfo($this->uid, $repairCardId, array("num"=>$repairNum), $this->playerExpireTime);
                if($count % 100 == 0){
                    Redis()->commitMulti();
                }
                $result[$repairCardId] = $repairNum;
            }
        }
        Redis('Player')->save($this->uid, ['store_repair_time'=>$nowTime]);
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'cardStore');
        Redis()->commitMulti();
        return true;
    }

}
