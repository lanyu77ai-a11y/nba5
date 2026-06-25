<?php
/*
 * 模拟对战
 */
class Model_User_Simulate extends Model_User_Base {
    /** @var Model_Redis_Simulate $redis */
    private $redis;

    //对战类型1双人 2四人
    const SIMULATE_TYPE = [1,2];
    //距离倒计时结束触发机器人
    const REFRESH_TIME = 10;
    //卡池类型
    const SIMULATE_CARDS_TYPE = [1];
    //NPC类型
    const NPC_TYPE = 11;
    //上阵卡牌数量
    const MAX_CARDS_NUM = 5;
    //推送类型
    const NOTICE_TYPE = [
        'join_room',//加入房间
        'confirm_room',//确认房间
        'mate_match',//匹配
        'start_fight',//开始战斗
    ];
    //房间状态
    const ROOM_STATUS = [
        0,//未匹配或匹配中
        1,//已匹配
        2,//战斗中
    ];
    //战报过期
    const EXPIRE_TIME = 3600;
    // 排行榜上榜人数
    const RANK_LIST_COUNT = 100;
    //擂台赛分享有效期
    const shareValidTime = 21600;

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('Simulate');
    }

    /**
     * @desc 首页
     * @param $barrierNo
     * @return array
     * @throws Exception
     */
    public function index($type){
        $response = [
            'room_status' => 0,
            'room_id' =>0,
            'match_id' =>0,
            'record_info' => [],
            'record_date_info' => [],
            'best_info' => [],
            'player_info' => [],
            'left_time' => 0,//倒计时
            'streak_win_num' => 0,
            'simulate_share_time' => 0,
            'simulate_share_valid_time' => self::shareValidTime
        ];
        $playerSimulateRoomInfo = $this->redis->getPlayerSimulateRoomInfo($this->uid, ['room_id', 'create_time']);
        if(!empty($playerSimulateRoomInfo['room_id'])){//未结束,获取房间进度
            $playerCrossSimulateRoomInfo = $this->redis->getCrossPlayerSimulateFightRoomInfo($playerSimulateRoomInfo['room_id'], ['room_status', 'match_id']);
            $response['room_status'] = (int)$playerCrossSimulateRoomInfo['room_status'];
            $response['match_id'] = (int)$playerCrossSimulateRoomInfo['match_id'];
            $response['room_id'] = (int)$playerSimulateRoomInfo['room_id'];
        }else{//没有开始获取自己的信息
            $playerRecordInfo = $this->getRecordInfo(C('APP_INFO.server_id'), $this->uid);

            $response = array_merge($response, $playerRecordInfo);

            //获取我的名片
            $playerInfo = M('User_Fight')->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SIMULATE);
            $response['player_info'] = $playerInfo;
        }

        //获取消耗
        $simulateFightTypeRow = Static_CrossData::getSimulateFightType($type);
        $response['cost_info'] = tt_get_view_rewards([[100, $simulateFightTypeRow['cost_item_id'], $simulateFightTypeRow['cost_num']]]);
        $response['my_item_num'] = M('User_PlayerBag')->getItemNum($simulateFightTypeRow['cost_item_id']);
        $response['duct_diamond_num'] = $simulateFightTypeRow['duct_diamond_num'];

        //获取匹配时间
        $playerMateTime = $this->redis->getPlayerSimulateMateTime($this->uid, $type);
        if(!empty($playerMateTime)){
            $leftTime = $simulateFightTypeRow['max_wait_mate_time'] - (tt_time() - $playerMateTime);
            if($leftTime <= 0){
                $leftTime = 0;
            }
            $response['left_time'] = $leftTime;
        }

        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, ['simulate_share_time']);
        //我的连胜
        $crossPlayerSimulateInfo = $this->redis->getCrossPlayerSimulateInfo(C('APP_INFO.server_id'), $this->uid, ['streak_win_num']);
        $response['streak_win_num'] = (int)$crossPlayerSimulateInfo['streak_win_num'];
        $response['simulate_share_time'] = (int)$playerExtraInfo['simulate_share_time'];
        //是否已分享(6H有效期)
        return $response;
    }

    /*
     * 分享：擂台赛记录分享时间
     * 6H内不能再次分享
     */
    public function share($type){
        $this->addLock();
        $crossPlayerSimulateInfo = $this->redis->getCrossPlayerSimulateInfo(C('APP_INFO.server_id'), $this->uid, ['streak_win_num']);
        if((int)$crossPlayerSimulateInfo['streak_win_num'] < 2){
            E(Constant_Status::SIMULATE_SHARED);
        }

        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, ['simulate_share_time']);
        //是否已分享(6H有效期)
        if(!empty($playerExtraInfo['simulate_share_time']) && (tt_time() - $playerExtraInfo['simulate_share_time']) <= self::shareValidTime){
            E(Constant_Status::SIMULATE_SHARE_STREAK_NUM_LESS);
        }
        Redis('PlayerExtra')->savePlayerExtra($this->uid, ['simulate_share_time'=>tt_time()], $this->playerExpireTime);
        return ['share_time'=>tt_time()];
    }

    /*
     * 获取对手信息，可能是NPC
     */
    public function getOpponentInfo($roomId){
        $response = [
            'is_robot' => 0,
            'room_status' => 0,
            'room_id' =>0,
            'match_id' =>0,
            'record_info' => [],
            'record_date_info' => [],
            'best_info' => [],
            'player_info' => []
        ];
        $playerCrossSimulateRoomInfo = $this->redis->getCrossPlayerSimulateFightRoomInfo($roomId, ['create_player_server_id', 'create_player_id', 'join_player_server_id', 'join_player_id']);
        foreach ([['create_player_server_id', 'create_player_id'], ['join_player_server_id', 'join_player_id']] as $info){
            list($field1, $field2) = $info;
            if($playerCrossSimulateRoomInfo[$field1] == C('APP_INFO.server_id') && $playerCrossSimulateRoomInfo[$field2] == $this->uid){//不能是自己
                continue;
            }
            if(empty($playerCrossSimulateRoomInfo[$field1]) && !empty($playerCrossSimulateRoomInfo[$field2])){//NPC
                $simulateNpcRow = Static_CrossData::getSimulateNpcRow($playerCrossSimulateRoomInfo[$field2]);
                $npcLineupInfo = M('User_Lineup')->getNPCLineup($simulateNpcRow['npc_id'], [], $simulateNpcRow['npc_float_attr_num']);
                $response['player_info'] = $npcLineupInfo;
                $response['is_robot'] = 1;
            }else{
                $response['is_robot'] = 0;
                $playerCardsList = [];
                //对手名片
                $playerStr = $this->redis->playerStrKey($playerCrossSimulateRoomInfo[$field1], $playerCrossSimulateRoomInfo[$field2]);
                $crossPlayerInfo = $this->redis->getPlayerSimpleInfo($playerStr);
                foreach ($crossPlayerInfo['lineup_info']['lineup_cards'] as $pos => $playerCardInfo){
                    if(empty($playerCardInfo) || empty($playerCardInfo['cards_id'])){
                        continue;
                    }
                    $simulateCardRow = Static_CrossData::getSimulateCardsRow($playerCardInfo['cards_id']);
                    $cardRow = Static_Data::getCardInfo($simulateCardRow['card_id']);
                    $fantasyMemberRow = Static_CrossData::getFantasyMemberExtraInfo($simulateCardRow['fantasy_id']);
                    $playerCardsList[$pos] = $this->countAb($simulateCardRow);
                    $playerCardsList[$pos]['simulate_id'] = $simulateCardRow['id'];
                    $playerCardsList[$pos]['contract'] = $fantasyMemberRow['salary']??$simulateCardRow['contract'];
                    $playerCardsList[$pos]['card_info'] = $cardRow;
                }
                $response['player_info'] = $crossPlayerInfo;
                $response['card_list'] = $playerCardsList;
            }
        }

        return $response;

    }

    /**
     * [mateMatch 匹配比赛，不创建房间]
     * 从列表中找匹配符合匹配的人
     * @Time: 2026/1/23   15:44
     */
    public function startMateMatch($type){
        $this->addLock();
        $simulateTypeRow = Static_CrossData::getSimulateFightType($type);

        $playerRoomInfo = $this->redis->getPlayerSimulateRoomInfo($this->uid, ['room_id', 'create_time']);
        if(!empty($playerRoomInfo['room_id'])){
            E(Constant_Status::SIMULATE_REPEAT_JOIN_ROOM);
        }

        //正在进行的房间
        $playerJoinRoomId = $this->redis->getCrossPlayerJoinRoomId(C('APP_INFO.server_id').':'.$this->uid);
        if(!empty($playerJoinRoomId)){
            E(Constant_Status::SIMULATE_REPEAT_JOIN_ROOM);
        }

        //匹配中
        $playerStr = $this->redis->playerStrKey(C('APP_INFO.server_id'), $this->uid);
        $isExist = $this->redis->isExistPlayerSimulateMateMatch($playerStr);
        if($isExist){
            E(Constant_Status::SIMULATE_ROOM_MATEING);
        }

        //验证券够不够
        $playerItemNum = M('User_PlayerBag')->getItemNum($simulateTypeRow['cost_item_id']);
        if($playerItemNum < (int)$simulateTypeRow['cost_num']){//不够
            E(Constant_Status::THIRD_RESOURCE_NOT_ENOUGH);
        }

        $playerStr = $this->redis->playerStrKey(C('APP_INFO.server_id'), $this->uid);
        //加入匹配列表
        $this->redis->addPlayerSimulateMateMatchList($playerStr);
        //保存玩家简介
        $showSimplePlayerInfo = $this->showSimplePlayerInfo();
        $this->redis->addPlayerSimpleInfo($playerStr, $showSimplePlayerInfo);
        //保存匹配时间
        $this->redis->savePlayerSimulateMateTime($this->uid, $type, tt_time());

        return ['max_wait_mate_time' => $simulateTypeRow['max_wait_mate_time']];
    }

    /*
     * 取消匹配
     */
    public function cancelMateMatch($type){
        $this->addLock();

        $playerRoomInfo = $this->redis->getPlayerSimulateRoomInfo($this->uid, ['room_id', 'create_time']);
        if(!empty($playerRoomInfo['room_id'])){
            $playerCrossSimulateRoomInfo = $this->redis->getCrossPlayerSimulateFightRoomInfo($playerRoomInfo['room_id'], ['create_player_server_id', 'create_player_id', 'join_player_server_id', 'join_player_id', 'create_player_confirm_time', 'join_player_confirm_time']);
            if(!empty($playerCrossSimulateRoomInfo['join_player_id'])){//已有对手
                E(Constant_Status::SIMULATE_ROOM_MATEEND);
            }

            if(!empty($playerCrossSimulateRoomInfo['create_player_confirm_time'])){//已确认不能取消
                E(Constant_Status::SIMULATE_ROOM_MATEEND);
            }

            //删除我的房间(没有匹配到对手的情况)
            $this->redis->savePlayerSimulateRoomInfo($this->uid, ['room_id'=>0], $this->playerExpireTime);
            //删除正在进行的房间
            $crossRoomId = $this->redis->getCrossRoomId();
            if($crossRoomId == $playerRoomInfo['room_id']){//删除当前进行的房间是自己的
                $this->redis->delCrossRoomId();
            }
        }
        //清理正在进行的房间
        $this->redis->delCrossPlayerJoinRoomId(C('APP_INFO.server_id').':'.$this->uid);
        //取消匹配列表
        $this->redis->delPlayerSimulateMateMatchList(C('APP_INFO.server_id').':'.$this->uid);
        //重置点击时间
        $this->redis->savePlayerSimulateMateTime($this->uid, $type, 0);
        return [];
    }


    /**
     * [roomInfo 房间信息]
     * @param $roomId
     * @Time: 2026/1/21   10:51
     */
    public function roomInfo($roomId){
        $crossRoomInfo = $this->redis->getCrossPlayerSimulateFightRoomInfo($roomId, ['start_room_time', 'type', 'create_player_id', 'create_player_server_id', 'create_time', 'join_player_id', 'join_player_server_id', 'create_player_confirm_time', 'join_player_confirm_time']);
        if(empty($crossRoomInfo['create_time'])){
            E(Constant_Status::SIMULATE_ROOM_NOT_EXIST);
        }
        //获取对战类型
        $simulateFightRow = Static_CrossData::getSimulateFightRow((int)$crossRoomInfo['type']);
        if(empty($simulateFightRow['state'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $isInRoom = $this->isInRoom($crossRoomInfo);
        if(!$isInRoom){
            E(Constant_Status::SIMULATE_ROOM_NOT_EXIST);
        }

        //获取对战双方信息
        $now = tt_time();
        $updateData = ['start_room_time'=>$crossRoomInfo['start_room_time']];
        if(empty($crossRoomInfo['start_room_time'])){
            $updateData['start_room_time'] = $now;
        }

        //获取对战双方信息
        $playerServerArr = [[$crossRoomInfo['create_player_server_id'], $crossRoomInfo['create_player_id']]];
        if(!empty($crossRoomInfo['join_player_id'])){
            array_push($playerServerArr, [$crossRoomInfo['join_player_server_id'], $crossRoomInfo['join_player_id']]);
        }

        //计算倒计时
        $leftTime = $simulateFightRow['max_wait_cards_time'] + $updateData['start_room_time'] - $now;
        if($leftTime <= 0){
            $leftTime = 0;
        }

        //组装玩家上阵信息
        $playerSimpleList = [];
        foreach ($playerServerArr as $playerServer){
            if(!empty($playerServer)){
                list($serverId, $playerId) = $playerServer;
                if(empty($serverId)){//NPC
                    $simulateNpcRow = Static_CrossData::getSimulateNpcRow($playerId);
                    $playerSimpleInfo = [
                        'is_robot' => 1,
                        'npc_id' => $simulateNpcRow['npc_id'],
                        'lineup_info' => M('User_Lineup')->getNPCLineup($simulateNpcRow['npc_id'], [], $simulateNpcRow['npc_float_attr_num']),
                    ];
                }else{
                    $playerStr = $this->redis->playerStrKey($serverId, $playerId);
                    $playerSimpleInfo = $this->redis->getPlayerSimpleInfo($playerStr);
                    $playerSimpleInfo['player_str'] = $playerServer;
                }
                $playerSimpleList[] = $playerSimpleInfo??[];
            }
        }
        $playerCardsList = [];
        foreach ($playerSimpleList as &$playerSimpleInfo){
            $playerSimpleInfo['is_self'] = 0;
            if($playerSimpleInfo['is_robot']){
                continue;
            }
            $playerSimpleInfo['is_self'] = 0;
            list($bigServerId, $playerId) = $playerSimpleInfo['player_str'];
            if($bigServerId == C('APP_INFO.server_id') && $playerId == $this->uid){//是自己
                $playerSimpleInfo['is_self'] = 1;
                foreach ($playerSimpleInfo['lineup_info']['lineup_cards'] as $pos => $playerCardsInfo){
                    $pos = (int)$pos;
                    $playerCardsList[$pos] = $playerCardsInfo;
                    if(empty($playerCardsInfo['cards_id'])){
                        $playerCardsList[$pos] = [];
                        continue;
                    }
                    $simulateCardRow = Static_CrossData::getSimulateCardsRow($playerCardsInfo['cards_id']);
                    $cardRow = Static_Data::getCardInfo($simulateCardRow['card_id']);
                    $fantasyMemberRow = Static_CrossData::getFantasyMemberExtraInfo($simulateCardRow['fantasy_id']);

                    $simulateCardRow['player_cards_id'] = $playerCardsInfo['cards_id'];
                    $playerCardsList[$pos] = $this->countAb($simulateCardRow);
                    $playerCardsList[$pos]['simulate_id'] = $simulateCardRow['id'];
                    $playerCardsList[$pos]['contract'] = $fantasyMemberRow['salary']??$simulateCardRow['contract'];
                    $playerCardsList[$pos]['card_info'] = $cardRow;
                }
            }

            //获取战绩
            if(isset($playerSimpleInfo['player_str']) && !empty($playerSimpleInfo['player_str'])){
                list($bigServerId, $playerId) = $playerSimpleInfo['player_str'];
                $recordInfo = $this->getRecordInfo($bigServerId, $playerId);
                $playerSimpleInfo = array_merge($playerSimpleInfo, $recordInfo);
            }
        }

        //我的刷新次数
        $playerRefreshInfo = $this->redis->getPlayerSimulateCards($this->uid, $roomId, ['refresh_num', 'rare_refresh_num']);
        foreach ($playerRefreshInfo as $field => $value){
            $playerRefreshInfo[$field] = (int)$value;
        }
        //{"max_refresh_num":15,"max_rare_refresh_num":10,"rare_refresh_cost_type":2,"rare_refresh_cost_item_id":0,"rare_refresh_cost_num":100}
        $refreshConfig = json_decode($simulateFightRow['refresh'], true);

        $confirmTime = 0;
        if($crossRoomInfo['create_player_id'] == $this->uid && $crossRoomInfo['create_player_server_id'] == C('APP_INFO.server_id')){
            $confirmTime = (int)$crossRoomInfo['create_player_confirm_time'];
        }else if($crossRoomInfo['join_player_id'] == $this->uid && $crossRoomInfo['join_player_server_id'] == C('APP_INFO.server_id')){
            $confirmTime = (int)$crossRoomInfo['join_player_confirm_time'];
        }

        //礼物
        $now = tt_time();
        $myHeat = Redis('SeasonLink')->getMatchPlayerHeat(Model_User_Fight::FIGHT_TYPE_SIMULATE, $roomId, $this->uid);
        $linkMatchInfo = Redis('SeasonLink')->getMatchInfo(Model_User_Fight::FIGHT_TYPE_SIMULATE, $roomId, ['heat']);
        $signData = M('User_Player')->getSocketSign([$this->uid, $roomId, $crossRoomInfo['create_time'], $linkMatchInfo['heat'], $now]);

        return [
            'player_simple_list' => $playerSimpleList,
            'left_time' => $leftTime,
            'card_list' => $playerCardsList,
            'contract_max_num' => $simulateFightRow['contract_max_num'],
            'create_room_time' => $crossRoomInfo['create_time'],
            'max_refresh_num' => $refreshConfig['max_refresh_num'],
            'max_rare_refresh_num' => $refreshConfig['max_rare_refresh_num'],
            'rare_refresh_cost_type' => $refreshConfig['rare_refresh_cost_type'],
            'rare_refresh_cost_num' => $refreshConfig['rare_refresh_cost_num'],
            'player_refresh_info' => $playerRefreshInfo,
            'confirm_time' => $confirmTime,
            'heat' => (int)$linkMatchInfo['heat'],
            'my_heat' => (int)$myHeat,
            'speak_list' => Static_CrossData::getSimulateSpeakList(),
        ]+$signData;
    }

    /*
     * 获取我的卡池
     */
    public function getMyCardsPool($roomId){
        $playerCardPoolList = $this->redis->getPlayerSimulateCards($this->uid, $roomId, ['pos_1','pos_2','pos_3','pos_4']);
        if(empty($playerCardPoolList['pos_1'])){//首次需要刷新
            $this->addLock();
            $playerCardPoolList = $this->refreshCards($roomId, 0, 0);
            $playerCardPoolList = array_values($playerCardPoolList['refresh_card_list']);
        }else{
            $tmp = [];
            $filCardsIds = [];
            $playerLineupInfo = M('User_Lineup')->getLineupByType(0, Model_User_Lineup::LINEUP_TYPE_SIMULATE);
            if(!empty($playerLineupInfo['lineup_cards'])){
                for($pos=1; $pos<=Model_User_Lineup::LINEUP_FIVE_POS; $pos++){
                    if(!empty($playerLineupInfo['lineup_cards'][$pos]) && !empty($playerLineupInfo['lineup_cards'][$pos]['cards_id'])){
                        $filCardsIds[] = $playerLineupInfo['lineup_cards'][$pos]['cards_id'];
                    }
                }
            }
            foreach ($playerCardPoolList as $field=>$value){
                if(strpos($field, 'pos_') !== false){
                    if(in_array($value, $filCardsIds)){
                        continue;
                    }
                    $simulateCardRow = Static_CrossData::getSimulateCardsRow($value);
                    $cardRow = Static_Data::getCardInfo($simulateCardRow['card_id']);
                    $fantasyMemberRow = Static_CrossData::getFantasyMemberExtraInfo($simulateCardRow['fantasy_id']);
                    $tmp[] = [
                        'simulate_id' => $value,
                        'contract' => $fantasyMemberRow['salary']??$simulateCardRow['contract'],//工资
                        'card_info' => $cardRow,
                    ];
                }
            }
            $playerCardPoolList = $tmp;

            if(!empty($playerCardPoolList)){
                foreach ($playerCardPoolList as &$playerCardPoolInfo){
                    $simulateCardRow = Static_CrossData::getSimulateCardsRow($playerCardPoolInfo['simulate_id']);
                    $cardRow = Static_Data::getCardInfo($simulateCardRow['card_id']);
                    $playerCardsInfo = [
                        'id' => $playerCardPoolInfo['simulate_id'],
                        'star' => 5,
                        'level' => $simulateCardRow['level'],
                        'duty_ids' => json_decode($simulateCardRow['duty_ids'], true)
                    ];
                    M('User_Cards')->getCardAbilityAttr($playerCardsInfo, $cardRow);
                    unset($playerCardsInfo['id']);
                    $playerCardPoolInfo = array_merge($playerCardPoolInfo, $playerCardsInfo);
                }
            }
        }



        return $playerCardPoolList;
    }


    /**
     * [refreshCards 刷新玩家身上的卡池]
     * @param $roomId
     * @param $isRare 是否高级刷新
     * @param $isCostNum 是否扣费用
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2026/1/21   15:41
     */
    public function refreshCards($roomId, $isRare=0, $isCostNum=1){
        $crossRoomInfo = $this->redis->getCrossPlayerSimulateFightRoomInfo($roomId, ['start_room_time', 'type', 'create_player_id', 'create_player_server_id', 'create_time', 'join_player_id', 'join_player_server_id',
            'create_player_confirm_time', 'join_player_confirm_time']);
        if(empty($crossRoomInfo['create_time'])){
            E(Constant_Status::SIMULATE_ROOM_NOT_EXIST);
        }
        //我不在房间内
        $isInRoom = $this->isInRoom($crossRoomInfo);
        if(!$isInRoom){
            E(Constant_Status::SIMULATE_ROOM_NOT_EXIST);
        }

        //获取对战类型
        $simulateFightRow = Static_CrossData::getSimulateFightRow((int)$crossRoomInfo['type']);
        if(empty($simulateFightRow['state']) || empty($simulateFightRow['refresh'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $refreshConfig = json_decode($simulateFightRow['refresh'], true);
        if(empty($refreshConfig)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //是否已确认
        if($this->uid == $crossRoomInfo['create_player_id'] && C('APP_INFO.server_id') == $crossRoomInfo['create_player_server_id']){
            if(!empty($crossRoomInfo['create_player_confirm_time'])){
                E(Constant_Status::SIMULATE_ROOM_CONFIRMED);
            }
        }else if($this->uid == $crossRoomInfo['join_player_id'] && C('APP_INFO.server_id') == $crossRoomInfo['join_player_server_id']){
            if(!empty($crossRoomInfo['join_player_confirm_time'])){
                E(Constant_Status::SIMULATE_ROOM_CONFIRMED);
            }
        }
        $exchange = [];
        //刷新卡牌逻辑
        $playerRefreshCardList = $this->_refreshCards($roomId, $refreshConfig, $isRare, $isCostNum, $exchange);

        $exchangeResult = [];
        if(!empty($exchange) && $isCostNum){
            $exchangeResult = M('User_Player')->exchange($exchange);
        }
        return [
            'refresh_card_list'=> array_values($playerRefreshCardList),
            'exchange'=> $exchangeResult,
        ];
    }


    /**
     * [confirmLineup 确认阵容]
     * @param $roomId
     * @Time: 2026/1/21   16:50
     */
    public function confirmLineup($roomId){
        $crossRoomInfo = $this->redis->getCrossPlayerSimulateFightRoomInfo($roomId, ['start_room_time', 'type', 'create_player_id', 'create_player_server_id', 'create_time', 'join_player_id', 'join_player_server_id','create_player_confirm_time', 'join_player_confirm_time', 'finish_time', 'create_player_confirm_time',
            'join_player_confirm_time']);

        if(empty($crossRoomInfo['create_time'])){
            E(Constant_Status::SIMULATE_ROOM_NOT_EXIST);
        }

        if(!empty($crossRoomInfo['finish_time'])){
            E(Constant_Status::SIMULATE_ROOM_FINISHED);
        }

        //我不在房间内
        $isInRoom = $this->isInRoom($crossRoomInfo);
        if(!$isInRoom){
            E(Constant_Status::SIMULATE_ROOM_NOT_EXIST);
        }
        //阵容是否完整
        $playerLineupInfo = M('User_Lineup')->getLineupByType(0, Model_User_Lineup::LINEUP_TYPE_SIMULATE);
        if(empty($playerLineupInfo['lineup_cards'])){
            E(Constant_Status::LINEUP_CARD_POS_EMPTY);
        }
        if(count($playerLineupInfo['lineup_cards']) != 5){
            E(Constant_Status::LINEUP_CARD_POS_EMPTY);
        }
        for($pos=1; $pos<=Model_User_Lineup::LINEUP_FIVE_POS; $pos++){
            if(!isset($playerLineupInfo['lineup_cards'][$pos]) || empty($playerLineupInfo['lineup_cards'][$pos]) || empty($playerLineupInfo['lineup_cards'][$pos]['cards_id'])){
                E(Constant_Status::LINEUP_CARD_POS_EMPTY);
            }
        }


        $now = tt_time();
        $crossRoomData = [];
        if($crossRoomInfo['create_player_id'] == $this->uid && $crossRoomInfo['create_player_server_id']==C('APP_INFO.server_id')){
            if(!empty($crossRoomInfo['create_player_confirm_time'])){
                //E(Constant_Status::SIMULATE_ROOM_CONFIRMED);
            }
            $crossRoomData['create_player_confirm_time'] = $now;
            $crossRoomData['create_player_id'] = $crossRoomInfo['create_player_id'];
            $crossRoomData['create_player_server_id'] = $crossRoomInfo['create_player_server_id'];
        }else if($crossRoomInfo['join_player_id'] == $this->uid && $crossRoomInfo['join_player_server_id']==C('APP_INFO.server_id')){
            if(!empty($crossRoomInfo['join_player_confirm_time'])){
               //E(Constant_Status::SIMULATE_ROOM_CONFIRMED);
            }
            $crossRoomData['join_player_confirm_time'] = $now;
            $crossRoomData['join_player_id'] = $crossRoomInfo['join_player_id'];
            $crossRoomData['join_player_server_id'] = $crossRoomInfo['join_player_server_id'];

        }
        //保存准备时间
        if(!empty($crossRoomData)){
            $this->redis->saveCrossPlayerSimulateFightRoomInfo($roomId, $crossRoomData);
        }
        //队列发送
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_SIMULATE, $roomId, 'sendSimulateRoomConfirm', array('room_id' => $roomId, 'player_id'=>$this->uid));
		Redis()->commitMulti();

        return [];
    }

    /*
     * 获取比赛信息
     */
    public function getMatchInfo($matchId){
        $matchInfo = Redis('Simulate')->getMatchInfo($matchId);
        $fightInfo = $this->redis->getPlayerMatchLineupInfo($matchId);
        return [
            'match_id' => $matchId,
            'report_id' => $matchInfo['report_id'],
            'host_score' => (int)$matchInfo['host_score'],
            'guest_score' => (int)$matchInfo['guest_score'],
            'host_ability' => (int)$matchInfo['host_ability'],
            'guest_ability' => (int)$matchInfo['guest_ability'],
            'host_player' => $fightInfo[0],
            'guest_player' => $fightInfo[1],
        ];
    }

    /*
     * 我是否在房间
     */
    public function isInRoom($crossRoomInfo){
        //我不在房间内
        $players = [
            ['uid' => $crossRoomInfo['create_player_id'], 'server_id' => $crossRoomInfo['create_player_server_id']],
            ['uid' => $crossRoomInfo['join_player_id'], 'server_id' => $crossRoomInfo['join_player_server_id']],
        ];
        $isValid = false;
        foreach ($players as $player) {
            if(empty($player['server_id'])){//机器人
                continue;
            }
            if ($player['uid'] == $this->uid && $player['server_id'] == C('APP_INFO.server_id')) {
                $isValid = true;
                break;
            }
        }
        return $isValid;
    }

    /*
     * 刷新卡牌
     */
    private function _refreshCards($roomId, $refreshConfig, $isRare=0, $isCostNum=1, &$exchange=[]){

        $eliminate = [];
        $lineupInfo = M('User_Lineup')->getLineupByType(0,Model_User_Lineup::LINEUP_TYPE_SIMULATE);
        foreach ($lineupInfo['lineup_cards'] as $lineupCardsInfo){
            if(empty($lineupCardsInfo) || empty($lineupCardsInfo['cards_id'])){
                continue;
            }
            $simulateCardsRow = Static_CrossData::getSimulateCardsRow($lineupCardsInfo['cards_id']);
            $eliminate[] = $simulateCardsRow['card_id'];
        }

        //玩家刷新数据
        $playerRefreshInfo = $this->redis->getPlayerSimulateCards($this->uid, $roomId, ['refresh_num', 'rare_refresh_num']);
        $eliminate = array_filter($eliminate);
        //计算刷新卡牌
        $cardsIds = Static_CrossData::getSimulateCardsList(self::SIMULATE_TYPE[0]);
        if(empty($cardsIds)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $cardList = [];
        $rareCardList = [];
        foreach($cardsIds as $cardsId){
            $cardRow = Static_CrossData::getSimulateCardsRow($cardsId);
            if(empty($cardRow['state'])){
                continue;
            }
            if(in_array($cardRow['card_id'], $eliminate)){//不能刷出阵容里面的
                continue;
            }
            $cardList[] = $cardRow;
            if(!empty($cardRow['rare_weight'])){
                $rareCardList[] = $cardRow;
            }
        }

        //刷新次数限定
        $field = 'refresh_num';
        $selectCardList = $cardList;
        if($isRare){//高级刷新
            $field = 'rare_refresh_num';
            $selectCardList = $rareCardList;

            if(((int)$playerRefreshInfo['rare_refresh_num']) > $refreshConfig['max_rare_refresh_num']){
                E(Constant_Status::SIMULATE_ROOM_REFRESH_NOT_NUM);
            }
            tt_cost_to_exchange([[$refreshConfig['rare_refresh_cost_type'], $refreshConfig['rare_refresh_cost_item_id'], $refreshConfig['rare_refresh_cost_num']]], $exchange);
        }else{
            if(((int)$playerRefreshInfo['refresh_num']) > $refreshConfig['max_refresh_num']){
                E(Constant_Status::SIMULATE_ROOM_REFRESH_NOT_NUM);
            }
        }

        // 根据刷新类型构建权重列表，确保下标与选用的卡牌列表一致
        $weights = $isRare
            ? array_column($selectCardList, 'rare_weight')
            : array_column($selectCardList, 'weight');

        $validCardList = [];
        for($i=1; $i<=4; $i++){
            $idx = tt_random_by_weight($weights);
            unset($weights[$idx]);
            $simulateCardsRow = $selectCardList[$idx];
            $cardRow = Static_Data::getCardInfo($simulateCardsRow['card_id']);
            $fantasyMemberRow = Static_CrossData::getFantasyMemberExtraInfo($simulateCardsRow['fantasy_id']);
            $validCardList['pos_'.$i] = [
                'simulate_id' => $simulateCardsRow['id'],
                'contract' => $fantasyMemberRow['salary']??$simulateCardsRow['contract'],
                'card_info' => $cardRow,
            ];

            //计算战力
            $this->countAb($simulateCardsRow);
        }
        if(empty($validCardList) || count($validCardList) != 4){
            E(Constant_Status::CONFIG_ERROR);
        }
        //保存刷新次数
        if($isCostNum){
            $this->redis->incrPlayerSimulateCards($this->uid, $roomId, $field, 1);
        }

        $simulateCardsData = ['pos_1'=>$validCardList['pos_1']['simulate_id'], 'pos_2'=>$validCardList['pos_2']['simulate_id'], 'pos_3'=>$validCardList['pos_3']['simulate_id'], 'pos_4'=>$validCardList['pos_4']['simulate_id']];
        //保存刷新的卡牌
        $this->redis->savePlayerSimulateCards($this->uid, $roomId, $simulateCardsData, $this->playerExpireTime);
        //保存刷新的卡牌到跨服
        $playerStr = $this->redis->playerStrKey(C('APP_INFO.server_id'), $this->uid);
        $this->redis->saveCrossPlayerSimulateCards($playerStr, $simulateCardsData);


        foreach ($validCardList as &$playerCardPoolInfo){
            $simulateCardRow = Static_CrossData::getSimulateCardsRow($playerCardPoolInfo['simulate_id']);
            $cardRow = Static_Data::getCardInfo($simulateCardRow['card_id']);
            $playerCardsInfo = [
                'id' => $playerCardPoolInfo['simulate_id'],
                'star' => 5,
                'level' => $simulateCardRow['level'],
                'duty_ids' => json_decode($simulateCardRow['duty_ids'], true)
            ];
            M('User_Cards')->getCardAbilityAttr($playerCardsInfo, $cardRow);
            unset($playerCardsInfo['id']);
            $playerCardPoolInfo = array_merge($playerCardPoolInfo, $playerCardsInfo);
        }

        return $validCardList;
    }

    //计算战力
    private function countAb($simulateCardRow){
        $staticCardInfo = Static_Data::getCardInfo($simulateCardRow['card_id']);
        if(empty($staticCardInfo)){
            return false;
        }
        $playerCardsInfo = [
            'star' => 5,
            'ability' => 0,
            'level' => $simulateCardRow['level'],
            'id'=>$simulateCardRow['player_cards_id']??0,//防报错
            'duty_ids' => json_decode($simulateCardRow['duty_ids'], true),
        ];
        M('User_Cards')->getCardAbilityAttr($playerCardsInfo, $staticCardInfo);

        $update = [
            'ability' => $playerCardsInfo['ability']
        ];
        //Redis('Cards')->setPlayerCardsInfo($simulateCardRow['player_cards_id'], $update, $this->playerExpireTime);

        $playerCardsInfo['ability'] = $update['ability'];
        return $playerCardsInfo;
    }

    /**
     * [getPlayerSimpleInfo 获取玩家简介]
     * @Time: 2026/1/20   15:59
     */
    private function getPlayerSimpleInfo($playerId, $roomId){
        $playerInfo = Redis('Player')->getPlayerById($playerId, ['player_name', 'image', 'team_id', 'level', 'user_code', 'server_id', 'original_server_id', 'online_time','channel']);
        //阵容
        $playerLineupInfo = $this->redis->getPlayerSimulateLineupCards($playerId, $roomId, ['pos_1', 'pos_2', 'pos_3', 'pos_4', 'pos_5', 'ability', 'offense_tactic', 'defense_tactic', 'tactic_style','yokes']);
        //始终展示原始区服id
        if ($playerInfo['original_server_id']) {
            $playerInfo['server_id'] = $playerInfo['original_server_id'];
        }

        return [
            'is_robot' => 0,
            'big_server_id' => C('APP_INFO.server_id'),
            'server_id' => $playerInfo['server_id'],
            'user_code' => $playerInfo['user_code'],
            'name' => $playerInfo['player_name'],
            'image' => $playerInfo['image'],
            'team_id' => $playerInfo['team_id'],
            'level' => $playerInfo['level'],
            'online_time' => $playerInfo['online_time'],
            'ability' => $playerLineupInfo['ability'],
            'titles' => M('User_Title')->getTitleBattleList($playerId)['position'],
        ];
    }

    /**
     * [refreshNpc 刷新NPC对战者]
     * @Time: 2026/1/20   16:34
     */
    private function refreshNpc(){

    }

    /**
     * [refreshCardNpc 刷新NPC对战的卡牌]
     * @Time: 2026/1/21   11:55
     */
    private function refreshCardNpc(){

    }

    /**
     * [queueSendSimulateRoomNotice 推送模拟对战房间信息]
     * @param $serverId
     * @param $playerId
     * @param $roomId
     * @Author: Lvzhaoxing
     * @Time: 2026/1/20   18:31
     */
    public function queueSendSimulateRoomNotice($roomId){
        $simulateRoomInfo = Redis('Simulate')->getCrossPlayerSimulateFightRoomInfo($roomId, ['type', 'create_player_id', 'create_player_server_id', 'create_time', 'join_player_id', 'join_player_server_id']);
        if(empty($simulateRoomInfo['create_time'])){
            return false;
        }

        $playerStr = [];
        if(!empty($simulateRoomInfo['create_player_id'])){
            $playerStr['create_player_id'] = $simulateRoomInfo['create_player_id'];
            $playerStr['create_player_server_id'] = $simulateRoomInfo['create_player_server_id'];
        }
        if(!empty($simulateRoomInfo['join_player_id'])){
            $playerStr['join_player_id'] = $simulateRoomInfo['join_player_id'];
            $playerStr['join_player_server_id'] = $simulateRoomInfo['join_player_server_id'];
        }


        $data = [
            'type' => self::NOTICE_TYPE[0],
            'game_id' => C('APP_INFO.game_id'),
            'room_id'  => $roomId,
            'player_str' => $playerStr,
            'time' => tt_time(),
        ];
        $data['sign'] = M('Common_Sign', C('APP_INFO.api.private_key'))->getSign($data);
        tt_send_post(C('APP_INFO.api.domain').'/Platform/tcpServerNotice', $data);
        return true;
    }

    /**
     * [queueSendSimulateRoomConfirm 推送模拟对战房间确认信息]
     * @param $serverId
     * @param $playerId
     * @param $roomId
     * @Author: Lvzhaoxing
     * @Time: 2026/1/20   18:31
     */
    public function queueSendSimulateRoomConfirm($roomId){
        $crossRoomInfo = $this->redis->getCrossPlayerSimulateFightRoomInfo(
            $roomId, ['start_room_time', 'type', 'create_player_id', 'create_player_server_id', 'create_time', 'join_player_id', 'join_player_server_id','create_player_confirm_time', 'join_player_confirm_time', 'finish_time']);
//echo "queueSendSimulateRoomConfirm";
//print_r($crossRoomInfo);
        $opponentData = [];//对手信息
        if($crossRoomInfo['create_player_id'] == $this->uid && $crossRoomInfo['create_player_server_id']==C('APP_INFO.server_id')){
            //可能是机器人需要通知触发比赛
            $opponentData = [
                'join_player_server_id' => $crossRoomInfo['join_player_server_id'],
                'join_player_id' => $crossRoomInfo['join_player_id']
            ];
        }else if($crossRoomInfo['join_player_id'] == $this->uid && $crossRoomInfo['join_player_server_id']==C('APP_INFO.server_id')){
            //可能是机器人需要通知触发比赛
            $opponentData = [
                'create_player_server_id' => $crossRoomInfo['create_player_server_id'],
                'create_player_id' => $crossRoomInfo['create_player_id']
            ];
        }
        if(!empty($opponentData)){//推送给对手告诉他我已准备好
            $url = C('CENTER_CONFIG.url')."/Api/simulateConfirmRoom";
            $data = array(
                'type' => self::NOTICE_TYPE[1],
                'game_id' => C('APP_INFO.game_id'),
                'room_id'  => $roomId,
                'player_str' => [$opponentData],
                'time' => tt_time(),
            );
            $data['sign'] = M('Common_Sign', C('CENTER_CONFIG.private_key'))->getSign($data);
            $getRes = tt_send_post($url, $data);
        }

        return true;
    }

    /*
     * 保存阵容卡牌到跨服信息
     */
    public function queueSaveSimulatePlayerLineup($lineupId){
        $simulateLineupCardList = Redis('Lineup')->getLineupCardsInfos($lineupId, [1,2,3,4,5], ['cards_id']);
        $showPlayer = M('User_Simulate')->showSimplePlayerInfo();
        if(!empty($showPlayer['lineup_info']['lineup_cards'])){
            foreach ($showPlayer['lineup_info']['lineup_cards'] as $idx => &$lineupCardInfo){
                $lineupCardInfo['cards_id'] = $simulateLineupCardList[$idx-1]['cards_id'] ?? 0;
            }
        }
        $playerStr = Redis('Simulate')->playerStrKey(C('APP_INFO.server_id'), $this->uid);
        Redis('Simulate')->addPlayerSimpleInfo($playerStr, $showPlayer);
        Redis()->commitMulti();
        return true;
    }


    /**
     * 从集合中随机获取一个元素（排除指定元素）
     * @param Redis $redis Redis实例
     * @param string $key 集合键名
     * @param string $excludeElement 要排除的元素
     * @return string|null 返回随机元素或null
     */
    function getRandomMemberExcluding($redis, $key, $excludeElement) {
        // 获取集合中所有元素
        $allMembers = $redis->smembers($key);

        // 如果集合为空，返回null
        if (empty($allMembers)) {
            return null;
        }
    }


    /**
     * [showSimplePlayerInfo 玩家简介]
     * @return array
     * @Time: 2026/1/24   17:39
     */
    public function showSimplePlayerInfo(){
        $playerInfo = M('User_Player')->getPlayerInfo(['user_code','level','player_name','image','team_id','online_time', 'server_id']);
        //获取阵容
        $lineupInfo = M('User_Lineup')->getLineupByType(0,Model_User_Lineup::LINEUP_TYPE_SIMULATE);
        return [
            'is_robot' => 0,
            'server_id' => $playerInfo['server_id'],
            'lineup_info' => $lineupInfo,
            'titles' => M('User_Title')->getTitleBattleList($this->uid)['position'],
        ] + $playerInfo;
    }

    /*
     * 获取对战双方信息
     */
    public function getPlayerFightInfo($playerServerId, $otherPlayerId, $isRobot, $isHost, $debuffIds){
        if($isRobot){//机器人
            $simulateNpcRow = Static_CrossData::getSimulateNpcRow($otherPlayerId);
            $staticNpcInfo = Static_Data::getNpcInfo($simulateNpcRow['npc_id']);
            $fightLineup = M('User_Lineup')->getNPCLineup($simulateNpcRow['npc_id'], [], $simulateNpcRow['npc_float_attr_num']);
            $showInfo = M('User_Fight')->showNpcInfo($simulateNpcRow['npc_id'], $staticNpcInfo['team_id'], ['float_attr_num' => $simulateNpcRow['npc_float_attr_num']]);
        }else{
            M('User_Player')->setPlayerId($otherPlayerId);
            $lineupId = M('User_Lineup')->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_SIMULATE);
            if(empty($lineupId)){
                E(Constant_Status::LINEUP_CARD_POS_EMPTY);
            }
            $showInfo = M('User_Fight')->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SIMULATE);
            $lineupModel = M('User_Lineup');
            $lineupInfo = Redis('Lineup')->getLineupInfo($lineupId, ['type', 'player_id', 'max_ability', 'ability',
                'offense_tactic', 'defense_tactic', 'tactic_style']);
            foreach (['offense', 'defense'] as $idx2 => $field) {
                $maxLevel = Static_Data::getTacticsMaxLevel($lineupInfo[$field.'_tactic']);
                //$staticTacticsLevel = Static_Data::getTacticsLevelInfo($lineupInfo[$field.'_tactic'], $maxLevel);
                $lineupInfo[$field.'_tactic_level'] = $maxLevel;
            }

            $lineupInfo['object_id'] = $lineupId;
            $lineupModel->getFightLineupTactic($lineupInfo);
            $lineupInfo['object_show'] = $showInfo;
            //比赛双方战前buff处理
            if($lineupInfo['player_id']) {
                M('User_Lineup')->getBeforeFightBuffs($lineupInfo);
            }
            //加上对手的debuff
            if(!empty($debuffIds)){
                //$lineupInfo['buff_ids'] = array_merge($lineupInfo['buff_ids'], $debuffIds);
                foreach ($debuffIds as $buffId){
                    $lineupInfo['buff_ids'][] = array('id' => $buffId, 'multiple' => 1);
                }
            }
            //没有主场加成
            $lineupInfo['is_host'] = (int)$isHost;
            $lineupInfo['fight_type'] = Model_User_Lineup::LINEUP_TYPE_SIMULATE;

            $lineupInfo['floor_id'] = 0;
            $fightLineup = $lineupModel->getFightLineup($lineupId, $lineupInfo, $lineupInfo['buff_ids']);
            if (empty($fightLineup['list'])) {
                E(Constant_Status::DATA_EXCEPTION, json_encode($fightLineup));
            }
        }
        $result = array(
            'fight_lineup'=>$fightLineup,
            'show_info'=>$showInfo,
        );

        return $result;
    }

    /*
     * 创建玩家阵容卡
     */
    public function createPlayerLineupCards($playerServerId, $otherPlayerId, $roomId, $type){
        $groups = [1,2,3];
        $idx = array_rand($groups);

        $tmpCardsList = Static_CrossData::getSimulateTmpCardsList($groups[$idx]);
        $lineupData = [];
        foreach ($tmpCardsList as $pos => $simulateCardId){
            $lineupData[$pos] = $simulateCardId;
        }

        if(count($lineupData) != 5){//不是5张
            exit(json_encode(array('status' => 500, 'message' => 'lineup cards less', 'valid_card_list'=>$lineupData), JSON_UNESCAPED_UNICODE));
        }

        M('User_Player')->setPlayerId($otherPlayerId);
        //这里不需要仍到我的刷新列表中(被动上阵)
        //上阵
        $lineupInfo = M('User_Lineup')->getLineupByType(0, Model_User_Lineup::LINEUP_TYPE_SIMULATE);
        M('User_Lineup')->lineupMore($lineupInfo['lineup_info']['id'],  $lineupData, [], 0, [], 1);

        //保存信息
        $updateRoomData = [];
        $crossRoomInfo = $this->redis->getCrossPlayerSimulateFightRoomInfo($roomId, ['create_player_id', 'join_player_id']);
        if($crossRoomInfo['create_player_id'] == $this->uid){
            $updateRoomData['create_player_confirm_time'] = tt_time();
        }else if($crossRoomInfo['join_player_id']){
            $updateRoomData['join_player_confirm_time'] = tt_time();
        }
        if(!empty($updateRoomData)){
            $this->redis->saveCrossPlayerSimulateFightRoomInfo($roomId, $updateRoomData);
            return $updateRoomData;
        }
        return [];
    }

    //找出5条
    private function findThreeItemsSimple($arr, $max) {
        $cards = $arr;
        $n = count($cards);

        // 如果卡牌数量少于5个，直接返回空
        if ($n < 5) {
            return [];
        }

        // 1. 按工资升序排序
        uasort($cards, function($a, $b) {
            return $a[1] - $b[1]; // 按工资排序
        });

        $cardIds = array_keys($cards);

        // 2. 先尝试贪心算法
        $greedyResult = [];
        $greedySum = 0;
        $selectedPlayers = []; // 用于快速检查球员是否重复

        foreach ($cardIds as $cardId) {
            if (count($greedyResult) >= 5) break;

            $playerId = $cards[$cardId][0];

            // 使用isset比in_array更快
            if (isset($selectedPlayers[$playerId])) {
                continue;
            }

            $salary = $cards[$cardId][1];
            $newSum = $greedySum + $salary;

            if ($newSum <= $max) {
                $greedyResult[$cardId] = $cards[$cardId];
                $greedySum = $newSum;
                $selectedPlayers[$playerId] = true;
            }
        }

        // 如果贪心算法成功找到5个不重复球员的卡牌，直接返回
        if (count($greedyResult) === 5) {
            return $greedyResult;
        }

        // 3. 回溯+剪枝算法
        $solution = null;

        $backtrack = function($start, $selectedCards, $selectedPlayersMap, $currentSum, $depth)
        use (&$backtrack, &$solution, $cardIds, $cards, $max, $n) {

            if ($solution !== null) {
                return;
            }

            if ($depth === 5) {
                if ($currentSum <= $max) {
                    $solution = [];
                    foreach ($selectedCards as $cardId) {
                        $solution[$cardId] = $cards[$cardId];
                    }
                }
                return;
            }

            // 剪枝：剩余卡牌不够
            if ($n - $start < 5 - $depth) {
                return;
            }

            for ($i = $start; $i < $n; $i++) {
                $cardId = $cardIds[$i];
                list($playerId, $salary) = $cards[$cardId];

                // 检查球员是否重复（使用哈希表O(1)检查）
                if (isset($selectedPlayersMap[$playerId])) {
                    continue;
                }

                $newSum = $currentSum + $salary;

                // 剪枝：工资超出
                if ($newSum > $max) {
                    break;
                }

                $selectedCards[] = $cardId;
                $selectedPlayersMap[$playerId] = true;

                $backtrack($i + 1, $selectedCards, $selectedPlayersMap, $newSum, $depth + 1);

                if ($solution !== null) {
                    return;
                }

                // 回溯
                array_pop($selectedCards);
                unset($selectedPlayersMap[$playerId]);
            }
        };

        // 从第一个卡牌开始回溯
        $backtrack(0, [], [], 0, 0);

        return $solution ?: [];
    }



    /*
     * 推送消息给前端
     */
    public function noticePlayer($playerStr, $type, $roomId, $matchId =0){
        $bol = false;
        $tmpPlayerStr = [];
        if(!empty($playerStr['create_player_server_id'])){
            $tmpPlayerStr[] = [$playerStr['create_player_server_id'], $playerStr['create_player_id']];
        }
        if(!empty($playerStr['join_player_server_id'])){
            $tmpPlayerStr[] = [$playerStr['join_player_server_id'], $playerStr['join_player_id']];
        }
        if(empty($tmpPlayerStr)){
            return $bol;
        }
        $now = tt_time();
        foreach ($tmpPlayerStr as $playerInfo) {
            if (!empty($playerInfo)) {
                list($serverId, $playerId) = $playerInfo;//都是真人，机器人不推送

                M('User_Player')->setPlayerId($playerId);
                //推送给玩家
                switch ($type){
                    case Model_User_Simulate::NOTICE_TYPE[0]://加入房间推送
                        $playerRoomData = ['room_id'=>$roomId, 'create_time'=>$now];
                        $this->redis->savePlayerSimulateRoomInfo($playerId, $playerRoomData, $this->playerExpireTime);
                        $bol = true;
                        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['simulate_join_room' => $roomId], [$playerId]);
                    break;
                    case Model_User_Simulate::NOTICE_TYPE[1]://房间已准备就绪
                        $bol = true;
                        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['simulate_confirm_room' => $roomId], [$playerId]);
                    break;
                    case Model_User_Simulate::NOTICE_TYPE[2]://匹配房间
                        $bol = true;
                        $playerRoomData = ['room_id'=>$roomId, 'create_time'=>$now];
                        $this->redis->savePlayerSimulateRoomInfo($playerId, $playerRoomData, $this->playerExpireTime);
                        //匹配次数
                        $this->redis->incrPlayerSimulateMateInfo($playerId, tt_monday_date_format(), $this->playerExpireTime);
                        //扣资源
                        $simulateFightTypeRow = Static_CrossData::getSimulateFightType(self::SIMULATE_TYPE[0]);
                        $exchange = array();
                        tt_cost_to_exchange([[100, $simulateFightTypeRow['cost_item_id'], $simulateFightTypeRow['cost_num']]], $exchange);
                        M('User_Player')->exchange($exchange);
                        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['simulate_mate_room' => $roomId], [$playerId]);
                    break;
                    case Model_User_Simulate::NOTICE_TYPE[3]://开始战斗（结束）
                        $bol = true;
                        $playerSimulateRoomInfo = $this->redis->getPlayerSimulateRoomInfo($this->uid, ['room_id']);
                        if((int)$playerSimulateRoomInfo['room_id'] != $roomId){
                            break;
                        }
                        $lineupId =  M('User_Lineup')->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_SIMULATE);
                        //清理阵容卡牌
                        for($_pos=1; $_pos<=self::MAX_CARDS_NUM; $_pos++){
                            Redis('Lineup')->setLineupCardsInfo($lineupId, $_pos, [
                                'match_time' => 0,
                                'player_id' => 0,
                                'cards_id' => 0,
                            ], $this->playerExpireTime);
                        }
                        //阵容战力清零
                        Redis('Lineup')->setLineupInfo($lineupId, ['ability'=>0], $this->playerExpireTime);
                        //清理刷新的卡牌
                        $this->redis->savePlayerSimulateCards($this->uid, $roomId, [
                            'pos_1'=>0, 'pos_2'=>0, 'pos_3'=>0, 'pos_4'=>0,
                            'refresh_num'=>0, 'rare_refresh_num'=>0
                        ], $this->playerExpireTime);

                        //清理我的房间(阵容ID不用清,阵容卡牌已清理)
                        $this->redis->savePlayerSimulateRoomInfo($this->uid, ['room_id'=>0, 'create_time'=>0], $this->playerExpireTime);
                        //清理正在进行的房间
                        $this->redis->delCrossPlayerJoinRoomId(C('APP_INFO.server_id').':'.$this->uid);

                        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['simulate_start_fight' => $roomId, 'match_id'=>$matchId], [$playerId]);
                    break;
                }
            }
        }
        Redis()->commitMulti();


        return $bol;
    }

    /*
     * 获取战绩
     */
    private function getRecordInfo($serverId, $playerId){
        $batchNo = date('Ymd');
        //$batchNo = 20260525;
        $today = date('Ymd');
        $response = [];
        //获取总战绩
        $crossPlayerSimulateInfo = $this->redis->getCrossPlayerSimulateInfo($serverId, $playerId, ['win_num', 'lose_num', 'streak_win_num', 'streak_lose_num']);
        foreach ($crossPlayerSimulateInfo as $field => $value){
            $crossPlayerSimulateInfo[$field] = (int)$value;
        }
        $response['record_info'] = $crossPlayerSimulateInfo;

        //获取我的今日战绩
        $crossPlayerSimulateDateInfo = $this->redis->getCrossPlayerSimulateDateInfo($serverId, $playerId, $batchNo, ['streak_win_num', 'streak_lose_num', 'win_num', 'lose_num']);
        foreach ($crossPlayerSimulateDateInfo as $field => $value){
            $crossPlayerSimulateDateInfo[$field] = (int)$value;
        }
        $response['record_date_info'] = $crossPlayerSimulateDateInfo;
        //最佳得主 0:没有活动，1获得
        $crossPlayerSimulateStreakInfo = $this->redis->getCrossPlayerSimulateStreakInfo(['max_streak_win_num', 'win_big_server_id', 'win_player_id', 'max_today_streak_win_num', 'today_win_big_server_id', 'today_win_player_id', 'batch_no']);
        $response['best_info']['max_streak_win_num'] = 0;
        if((int)$crossPlayerSimulateStreakInfo['win_big_server_id'] == $serverId && (int)$crossPlayerSimulateStreakInfo['win_player_id'] == $playerId){
            $response['best_info']['max_streak_win_num'] = 1;
        }
        $response['best_info']['max_today_streak_win_num'] = 0;
        if((int)$crossPlayerSimulateStreakInfo['batch_no'] == $today && (int)$crossPlayerSimulateStreakInfo['today_win_big_server_id'] == $serverId && (int)$crossPlayerSimulateStreakInfo['today_win_player_id'] == $playerId){
            $response['best_info']['max_today_streak_win_num'] = 1;
        }
        return $response;
    }

    /*
     * 胜负排行榜
     */
    public function getCrossRankList($rankNum=0, $pageCount=100, $lastIndexRank=0){
        $batchNo = date('Ymd');
        $rankType = Constant_Param::RANK_REWARD_TYPE_SIMULATE;
        $staticRankRewardList = Static_Data::getRankRewardList($rankType, 0);
        if(empty($staticRankRewardList)) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $scoreLimits = [];
        $rankRewardList = [];
        $maxRank = 0;
        foreach ($staticRankRewardList as $rankReward) {
            $rewardDetail = Static_Data::getRewardDetailInfo($rankReward['reward_detail_id']);

            if($rankReward['max_rank'] > $maxRank) {
                $maxRank = $rankReward['max_rank'];
            }
            for($i = $rankReward['min_rank']; $i <= $rankReward['max_rank']; $i++) {
                $rankRewardList[$i] = ['id' => $rankReward['reward_detail_id'], 'rewards' => $rewardDetail];
                if(empty($scoreLimits[$i]) && !empty($rankReward['limit_num'])) {
                    $scoreLimits[$i] = $rankReward['limit_num'];
                }
            }
        }
        $rankList = $this->redis->getPlayerRankList(self::RANK_LIST_COUNT - 1);
        arsort($rankList);
        $myPlayerStr = $this->redis->playerStrKey(C('APP_INFO.server_id'), $this->uid);
        $crossPlayerSimulateRecordList = $this->redis->pipeCrossPlayerSimulateList(array_keys($rankList), ['win_num', 'lose_num', 'streak_win_num', 'streak_lose_num']);

        //最佳得主
        $crossPlayerSimulateStreakInfo = $this->redis->getCrossPlayerSimulateStreakInfo(['win_big_server_id', 'win_player_id', 'today_win_big_server_id', 'today_win_player_id', 'batch_no']);

        $list = [];
        $rank = 1;
        $myInfo = [];
        foreach ($rankList as $playerStr =>$rankInfo){
            $bast = 0;//最佳
            if($playerStr == ($crossPlayerSimulateStreakInfo['win_big_server_id'].':'.$crossPlayerSimulateStreakInfo['win_player_id'])){
                $bast = 1;
            }
            $todayBast = 0;//今日最佳
            if($playerStr == ($crossPlayerSimulateStreakInfo['today_win_big_server_id'].':'.$crossPlayerSimulateStreakInfo['today_win_player_id']) && (int)$crossPlayerSimulateStreakInfo['batch_no'] == $batchNo){
                $todayBast = 1;
            }

            //玩家信息列表
            $itemPlayerInfo = $this->redis->getPlayerSimpleInfo($playerStr);
            if(!empty($itemPlayerInfo)){
                unset($itemPlayerInfo['lineup_info']);
            }
            $list[] = [
                'rank'=> $rank,
                'player_info' => $itemPlayerInfo,
                'win_num' => (int)$crossPlayerSimulateRecordList[$rank-1]['win_num'],
                'lose_num' => (int)$crossPlayerSimulateRecordList[$rank-1]['lose_num'],
                'streak_win_num' => (int)$crossPlayerSimulateRecordList[$rank-1]['streak_win_num'],
                'streak_lose_num' => (int)$crossPlayerSimulateRecordList[$rank-1]['streak_lose_num'],
                'is_bast' => $bast,
                'is_today_bast' =>$todayBast,
                'is_my' => 0
            ];
            if($playerStr == $myPlayerStr){
                list($bigServerId, $playerId) = explode(':', $myPlayerStr);
                $crossPlayerSimulateInfo = $this->redis->getCrossPlayerSimulateInfo($bigServerId, $playerId, ['win_num', 'lose_num', 'streak_win_num', 'streak_lose_num']);
                $myInfo['rank'] = $rank;
                $myInfo['win_num'] = (int)$crossPlayerSimulateInfo['win_num'];
                $myInfo['lose_num'] = (int)$crossPlayerSimulateInfo['lose_num'];
                $myInfo['streak_win_num'] = (int)$crossPlayerSimulateInfo['streak_win_num'];
                $myInfo['streak_lose_num'] = (int)$crossPlayerSimulateInfo['streak_lose_num'];
                $bast = 0;//最佳
                if($this->uid == $crossPlayerSimulateStreakInfo['win_player_id']){
                    $bast = 1;
                }
                $todayBast = 0;//今日最佳
                if($this->uid == $crossPlayerSimulateStreakInfo['today_win_player_id'] && (int)$crossPlayerSimulateStreakInfo['batch_no'] == $batchNo){
                    $todayBast = 1;
                }
                $myInfo['is_bast'] = $bast;
                $myInfo['is_today_bast'] = $todayBast;
                $myPlayerInfo = $this->redis->getPlayerSimpleInfo(C('APP_INFO.server_id').':'.$this->uid);
                if(!empty($myPlayerInfo['lineup_info'])){
                    unset($itemPlayerInfo['lineup_info']);
                }

                $myInfo['player_info'] = $myPlayerInfo;
                $myInfo['is_my'] = 1;

            }
            $rank++;
        }

        return ['list'=>$list, 'my_info'=>$myInfo];
    }

    /*
     * 红点
     */
    public function queueUpdateFlag(){
        $flag = ['fight'=>0, 'passport'=>0];
        $isOpen = M('User_Function')->isOpen(Model_User_Function::SWITCH_SIMULATE_FIGHT);
        if(!$isOpen){
            return ['simulate'=>$flag];
        }

        //有道具
        $type = self::SIMULATE_TYPE[0];
        $simulateFightTypeRow = Static_CrossData::getSimulateFightType($type);
        $myItemNum = M('User_PlayerBag')->getItemNum($simulateFightTypeRow['cost_item_id']);
        if($myItemNum > 0){
            $flag['fight'] = 1;
        }

        //通行证
        $flag['passport'] = M('User_PassportCommon')->getRed(Model_User_PassportCommon::TYPE_SIMULATE);

        M('User_Flag')->setPlayerFlag(['simulate' => $flag]);
        return ['simulate' => $flag];
    }


}