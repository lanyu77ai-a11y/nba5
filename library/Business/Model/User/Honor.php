<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Honor.php
 * 摘    要: 荣誉逻辑层
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/06/01
 */

class Model_User_Honor extends Model_User_Base {

    const HONOR_TYPE_SCORE_NO1           = 1;  //得分王(卡牌+玩家)
    const HONOR_TYPE_THREE_POINT_NO1     = 2;  //三分王(卡牌+玩家)
    const HONOR_TYPE_REBOUND_NO1         = 3;  //篮板王(卡牌+玩家)
    const HONOR_TYPE_ASSIST_NO1          = 4;  //助攻王(卡牌+玩家)
    const HONOR_TYPE_STEAL_NO1           = 5;  //抢断王(卡牌+玩家)
    const HONOR_TYPE_BLOCK_NO1           = 6;  //盖帽王(卡牌+玩家)
    const HONOR_TYPE_REGULAR_MVP         = 7;  //常规赛MVP(卡牌+玩家)
    const HONOR_TYPE_EAST_MVP            = 8;  //东部MVP(卡牌+玩家)
    const HONOR_TYPE_WEST_MVP            = 9;  //西部MVP(卡牌+玩家)
    const HONOR_TYPE_FMVP                = 10; //总决赛MVP(卡牌+玩家)
    const HONOR_TYPE_DPOY                = 11; //最佳防守球员(卡牌+玩家)
    const HONOR_TYPE_ALL_TEAM1           = 12; //最佳阵容1(卡牌)
    const HONOR_TYPE_ALL_TEAM2           = 13; //最佳阵容2(卡牌)
    const HONOR_TYPE_ALL_TEAM3           = 14; //最佳阵容3(卡牌)
    const HONOR_TYPE_ALL_DEFENSIVE_TEAM1 = 15; //最佳防守阵容1(卡牌)
    const HONOR_TYPE_ALL_DEFENSIVE_TEAM2 = 16; //最佳防守阵容2(卡牌)
    const HONOR_TYPE_CHAMPION            = 18; //总冠军奖杯(玩家)
    const HONOR_TYPE_CHAMPION_AREA       = 19; //分区冠军奖杯(玩家)
    const HONOR_TYPE_CHAMPION_RING       = 20; //球员冠军戒指(卡牌)

    const HONOR_TYPE_MIDSEASON_CHAMPION  = 21; //季中赛总冠军奖杯(玩家)
    const HONOR_TYPE_MIDSEASON_MVP       = 22; //季中赛MVP(卡牌+玩家)
    const HONOR_TYPE_MIDSEASON_ALL_TEAM  = 23; //季中赛最佳阵容(卡牌)
    const HONOR_TYPE_MIDSEASON_MEDAL     = 24; //季中赛冠军奖牌(卡牌+玩家)
    const HONOR_TYPE_ALLSTAR_MVP         = 25; //全明星MVP(卡牌+玩家)
    const HONOR_TYPE_ALLSTAR_RING        = 26; //全明星戒指(卡牌)

    const HONOR_TYPE_NATION_CHAMPION     = 31;//全国大赛总冠军
    const HONOR_TYPE_NATION_COUNTRY_CHAMPION     = 32;//全国大赛-县大赛总冠军


    const HONOR_TYPE_COACH_RING            = 39;  //冠军教练戒指
    const HONOR_TYPE_COACH_BEST            = 40;  //最佳教练(卡牌+玩家)

    const HONOR_TYPE_SOCIETY_GVG_CHAMPION = 50;//公会战冠军杯
    const HONOR_TYPE_SOCIETY_GVG_LEAGUE = 51;//公会战冠军杯联盟杯
    const HONOR_TYPE_SOCIETY_GVG_DEVELOPMENT = 52;//公会战冠军杯发展杯
    const HONOR_TYPE_SOCIETY_GVG_PLAYER_CHAMPION = 53;//公会战玩家个人冠军杯戒指

    const HONOR_TYPE_DEADLINE_SEASON_CHAMPION = 60;//限时联赛冠军


    const HONOR_DETAIL_EXPIRE_TIME      = 3600;//荣誉详细信息缓存到redis有效期(一小时)

    const RECORD_TYPE_PLAYER       = 1; //记录类型玩家
    const RECORD_TYPE_CARDS        = 2; //记录类型卡牌
    const RECORD_TYPE_PLAYER_CARDS = 3; //记录类型玩家+卡牌

    //球队球员类型
    const TYPE_TEAM   = 1; //1:球队
    const TYPE_MEMBER = 2; //2:球员
    const TYPE_COACH  = 3; //3:教练

    const PAGE_LIMIT = 50;

    const HONOR_RANK_LIST = array(
        self::HONOR_TYPE_CHAMPION,
        self::HONOR_TYPE_CHAMPION_AREA,
        self::HONOR_TYPE_FMVP,
        self::HONOR_TYPE_EAST_MVP,
        self::HONOR_TYPE_WEST_MVP,
        self::HONOR_TYPE_REGULAR_MVP,
        self::HONOR_TYPE_SCORE_NO1,
        self::HONOR_TYPE_MIDSEASON_CHAMPION
    );


    /**
     * 玩家荣耀榜单的荣誉列表
     */
    const HONOR_RANK_TYPE_LIST = array(
        self::HONOR_TYPE_CHAMPION,
        self::HONOR_TYPE_CHAMPION_AREA,
        self::HONOR_TYPE_FMVP,
        self::HONOR_TYPE_EAST_MVP,
        self::HONOR_TYPE_WEST_MVP,
        self::HONOR_TYPE_REGULAR_MVP,
        self::HONOR_TYPE_SCORE_NO1,
    );

    //教练类型
    const TYPE_COACH_LIST = array(
        self::HONOR_TYPE_COACH_RING,
        self::HONOR_TYPE_COACH_BEST
    );

    /**
     * 玩法荣誉集合
     */
    const PLAY_HONOR_TYPE_LIST = array(
        self::HONOR_TYPE_NATION_CHAMPION,
        self::HONOR_TYPE_NATION_COUNTRY_CHAMPION,
        self::HONOR_TYPE_SOCIETY_GVG_PLAYER_CHAMPION,
        self::HONOR_TYPE_DEADLINE_SEASON_CHAMPION
    );

    //荣誉玩法类型
    const HONOR_GAME_TYPE = 1;//联赛

    //荣誉id列表
    public $staticHonorRecordList = array();

    /** @var Model_Redis_Honor $redis */
    private $redis;

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('Honor');
    }

    /**
     * @desc 添加荣誉触发
     * @param $playerId
     * @param $type
     * @param array $param 参考player_honor_detail
     */
    public function triggerAddHonor($playerId, $type, $param = array(), $extra = array()){
        if (!$playerId) {
            return false;
        }
        $param['player_id']   = $playerId;
        $param['type']        = $type;
        $param['create_time'] = tt_time();

        $data = array(
            'player_id' => $playerId,
            'type'      => $type,
            'param'     => $param,
            'extra'     => $extra,
        );

        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'addHonor', $data);
        return true;
    }

    /**
     * @desc 添加荣誉
     * @param $playerId
     * @param $type
     * @param array $param
     * @param array $extra
     * @return bool
     * @throws Exception
     */
    public function queueAddHonor($playerId, $type, $param = array(), $extra = array()){
        if (empty($this->staticHonorRecordList)){
            $this->staticHonorRecordList = Static_Data::getHonorList();
        }

        $nowTime = tt_time();
        //类型是否存在
        if (empty($this->staticHonorRecordList[$type])){
            return false;
        }

        $num = 1;
        if (!empty($param['num'])){
            $num = $param['num'];
            unset($param['num']);
        }

        $param['season_level'] = !empty($param['season_level']) ? $param['season_level'] : 0;

        //获取新的荣誉详细id
        $detailId = $this->redis->getNewHonorDetailId();
        //荣誉详情数据玩家不常看
        $param['state'] = 1;
        //卡牌类型
        $param['card_type'] = in_array($type, self::TYPE_COACH_LIST) ? 1 : 0;
        $this->redis->setPlayerHonorDetailInfo($detailId, $param, self::HONOR_DETAIL_EXPIRE_TIME);

        //属于玩家荣誉
        if (in_array($this->staticHonorRecordList[$type]['record_type'], array(self::RECORD_TYPE_PLAYER, self::RECORD_TYPE_PLAYER_CARDS))){
            //设置玩家荣誉信息
            $this->redis->setPlayerHonorInfo($playerId, $type, array('num' => $num), $this->playerExpireTime);
            //添加玩家荣誉类别详细ID列表
            $this->redis->addPlayerHonorTypeIdList($playerId, $type, $detailId, $this->playerExpireTime);

            //分区冠军需要根据段位统计
            if (in_array($type, [self::HONOR_TYPE_CHAMPION, self::HONOR_TYPE_CHAMPION_AREA, self::HONOR_TYPE_MIDSEASON_CHAMPION]) && !empty($param['season_level'])){
                //设置玩家荣誉子类型信息
                $this->redis->setPlayerHonorSubtypeInfo($playerId, $type, $param['season_level'], array('num' => $num, 'extra' => $param['season']), $this->playerExpireTime);
                //添加玩家荣誉子类型详细ID列表
                $this->redis->addPlayerHonorSubtypeIdList($playerId, $type, $param['season_level'], $detailId, $this->playerExpireTime);
            }
            //记录玩家荣誉排行榜
            if (in_array($type, self::HONOR_RANK_TYPE_LIST)){
                //时间戳排序
                $playerInfo = Redis('Player')->getPlayerById($playerId, array('server_id'));
                $timeScore = tt_rank_decimal($nowTime);
                $honorNum = $this->redis->getPlayerHonor($playerInfo['server_id'], $playerId);
                //玩家总荣誉值(带上时间戳排序)
                $addHonorNum = $honorNum + $num + $timeScore;
                $this->redis->addPlayerHonor($playerInfo['server_id'], $playerId, 0, $addHonorNum);

                $honorByTypeNum = $this->redis->getPlayerHonor($playerInfo['server_id'], $playerId, $type);
                //玩家荣誉(带上时间戳排序)
                $addHonorByTypeNum = $honorByTypeNum + $num + $timeScore;
                $this->redis->addPlayerHonor($playerInfo['server_id'], $playerId, $type, $addHonorByTypeNum);
            }
        }

        //属于卡牌荣誉
        if (!empty($param['player_cards_id']) && in_array($this->staticHonorRecordList[$type]['record_type'], array(self::RECORD_TYPE_CARDS, self::RECORD_TYPE_PLAYER_CARDS))){
            //设置
            $this->redis->setPlayerHonorCardsInfo($param['player_cards_id'], $type, array('num' => $num, 'player_id' => $playerId, 'team_id' => $param['team_id'] ?? 0), $this->playerExpireTime);
            //添加玩家卡牌荣誉类别详细ID列表
            $this->redis->addPlayerHonorCardsTypeIdList($param['player_cards_id'], $type, $detailId, $this->playerExpireTime);

            //获取卡牌信息
            if (in_array($type, self::TYPE_COACH_LIST)){
                $playerCardsInfo = Redis('CoachCards')->getPlayerCardsInfo($param['player_cards_id'], array('card_id'));
            }else{
                $playerCardsInfo = Redis('Cards')->getPlayerCardsInfo($param['player_cards_id'], array('card_id'));
            }

            if (!empty($playerCardsInfo['card_id'])){
                //获取卡牌信息
                if (in_array($type, self::TYPE_COACH_LIST)){
                    $cardInfo = Static_Data::getCoachCardInfo($playerCardsInfo['card_id']);
                }else{
                    $cardInfo = Static_Data::getCardInfo($playerCardsInfo['card_id']);
                }

                if (!empty($cardInfo['card_member_id'])){
                    $this->redis->setPlayerHonorCardMemberInfo($playerId, $type, $cardInfo['card_member_id'], array('num' => $num), $this->playerExpireTime);
                }
            }

            //记录球星荣誉排行榜(教练类型不在其中)
            if (in_array($type, self::HONOR_RANK_TYPE_LIST)){
                if(!empty($param['player_cards_id'])){
                    $playerCardsInfo = Redis('Cards')->getPlayerCardsInfo($param['player_cards_id'], array('player_id', 'card_id', 'name', 'star', 'level', 'ability', 'duty_ids'));
                    //获取玩家serverId
                    $playerInfo = Redis('Player')->getPlayerById($playerCardsInfo['player_id'], array('server_id'));
                        //时间戳排序
                    $timeScore = tt_rank_decimal($nowTime);
                    $honorNum = $this->redis->getPlayerCardHonor($playerInfo['server_id'], $param['player_cards_id']);
                    //玩家总荣誉值(带上时间戳排序)
                    $addHonorNum = $honorNum + $num + $timeScore;
                    $this->redis->addPlayerCardHonor($playerInfo['server_id'], $param['player_cards_id'], 0, $addHonorNum);

                    $honorByTypeNum = $this->redis->getPlayerCardHonor($playerInfo['server_id'], $param['player_cards_id'], $type);
                    //玩家荣誉(带上时间戳排序)
                    $addHonorByTypeNum = $honorByTypeNum + $num + $timeScore;
                    $this->redis->addPlayerCardHonor($playerInfo['server_id'], $param['player_cards_id'], $type, $addHonorByTypeNum);
                    //保存玩家卡牌快照
                    $this->redis->setPlayerCardSnapInfo($param['player_cards_id'], json_encode($playerCardsInfo));
                }

            }
        }

        //--------清除redis-------
        //删除荣誉详细
        $this->redis->delPlayerHonorDetailInfo($detailId);

        //获取荣誉点(有些荣誉没有荣誉点数)
        $honorPointInfo = Static_Data::getHonorPointInfo($type, $param['season_level']);
        if(!empty($honorPointInfo['num'])) {
            $exchange = array();
            tt_reward_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_HONOR, 0, $honorPointInfo['num'])), $exchange);
            M('User_Player')->exchange($exchange, 1);

            if (!empty($extra['refer']) ) {
                //季中赛
                if(in_array($type, [Model_User_Honor::HONOR_TYPE_MIDSEASON_CHAMPION, Model_User_Honor::HONOR_TYPE_MIDSEASON_MVP,
                    Model_User_Honor::HONOR_TYPE_MIDSEASON_ALL_TEAM, Model_User_Honor::HONOR_TYPE_MIDSEASON_MEDAL])){
                    M('User_Season')->addHonorPoint($extra['refer'], $honorPointInfo['num'], 'mid_honor');
                }else{
                    M('User_Season')->addHonorPoint($extra['refer'], $honorPointInfo['num']);
                }
            }
        }

        Redis()->commitMulti();
        return true;
    }

    /**
     * 修复玩家榜单数据
     */
    public function repairHonorRank() {
        /** @var Model_Redis_Honor $redisHonor */
        $redisHonor = Redis('Honor');

        //玩家荣誉表
        $start = 0;
        $count = 10;
        $typeList = implode(',', self::HONOR_RANK_TYPE_LIST);
        $playerList = $playerAllHonorList = $playerAllCardsHonorList = array();
        while (true) {
            $playerHonorList = Dao("Game_PlayerHonor")->query('type NOT IN (?)', array($typeList), '*', 'id desc', $start, $count);
            if(empty($playerHonorList)) {
                break;
            }
            foreach ($playerHonorList as $row) {
                if (empty($row['player_id'])) {
                    continue;
                }
                //玩家信息
                if(empty($playerList[$row['player_id']])) {
                    $playerList[$row['player_id']] = Redis('Player')->getPlayerById($row['player_id'], array('server_id'));
                }
                //属于玩家荣誉
                $redisHonor->addPlayerHonor($playerList[$row['player_id']]['server_id'], $row['player_id'], $row['type'], $row['num']);
                if(empty($playerAllHonorList[$playerList[$row['player_id']]['server_id']][$row['player_id']])) {
                    $playerAllHonorList[$playerList[$row['player_id']]['server_id']][$row['player_id']] = 0;
                }
                $playerAllHonorList[$playerList[$row['player_id']]['server_id']][$row['player_id']] += $row['num'];
            }

            Redis()->commitMulti();
            $start += $count;
            echo '.';
        }
        echo PHP_EOL, "玩家荣誉OK", PHP_EOL;

        while (true) {
            $playerHonorList = Dao("Game_PlayerHonorCards")->query('type NOT IN (?)', array($typeList), '*', 'id desc', $start, $count);
            if(empty($playerHonorList)) {
                break;
            }
            foreach ($playerHonorList as $row) {
                if (empty($row['player_id'])) {
                    continue;
                }
                //玩家信息
                if(empty($playerList[$row['player_id']])) {
                    $playerList[$row['player_id']] = Redis('Player')->getPlayerById($row['player_id'], array('server_id'));
                }
                //属于卡牌荣誉
                $redisHonor->addPlayerCardHonor($playerList[$row['player_id']]['server_id'], $row['player_cards_id'], $row['type'], $row['num']);
                if(empty($playerAllCardsHonorList[$playerList[$row['player_id']]['server_id']][$row['player_cards_id']])) {
                    $playerAllCardsHonorList[$playerList[$row['player_id']]['server_id']][$row['player_cards_id']] = 0;
                }
                $playerAllCardsHonorList[$playerList[$row['player_id']]['server_id']][$row['player_cards_id']] += $row['num'];
            }

            Redis()->commitMulti();
            $start += $count;
            echo '.';
        }
        echo PHP_EOL, "总玩家荣誉OK", PHP_EOL;

        //属于玩家荣誉
        if(!empty($playerAllHonorList)) {
            foreach ($playerAllHonorList as $serverId => $playerNumList) {
                foreach ($playerNumList as $playerId => $num) {
                    $honorNum = $this->redis->getPlayerHonor($serverId, $playerId);
                    $addNum = intval($honorNum + $num);
                    $redisHonor->addPlayerHonor($serverId, $playerId, 0, $addNum);
                    Redis()->commitMulti();
                }
            }
            echo PHP_EOL, "总玩家荣誉OK", PHP_EOL;
        }

        //属于卡牌荣誉
        if(!empty($playerAllCardsHonorList)) {
            foreach ($playerAllCardsHonorList as $serverId => $playerCardsNumList) {
                foreach ($playerCardsNumList as $playerCardsId => $num) {
                    $honorNum = $this->redis->getPlayerCardHonor($serverId, $playerCardsId);
                    $addNum = intval($honorNum + $num);
                    $redisHonor->addPlayerCardHonor($serverId, $playerCardsId, 0, $addNum);
                    Redis()->commitMulti();
                }
            }
            echo PHP_EOL, "总卡牌荣誉OK", PHP_EOL;
        }
        Redis()->commitMulti();
        return true;
    }

    /**
     * @desc 获取玩家球队荣誉列表
     * @return array
     * @throws Exception
     */
    public function getPlayerTeamHonorList(){
        $res = array();

        $staticRecordTypeList = Static_Data::getHonorTypeList(self::RECORD_TYPE_PLAYER);

        if (!empty($staticRecordTypeList)){
            foreach ($staticRecordTypeList as $type => $row){
                //球队球员类型判断
                if (empty($row['team_member_type']) || $row['team_member_type'] != self::TYPE_TEAM){
                    continue;
                }

                $list = array();

                $playerHonorInfo = $this->redis->getPlayerHonorInfo($this->uid, $type);
                $playerHonorInfo['num'] = !empty($playerHonorInfo['num']) ? $playerHonorInfo['num'] : 0;
                if (!empty($playerHonorInfo['num'])){
                    $staticSeasonLevelList = Static_Data::getSeasonLevelList();
                    if (!empty($staticSeasonLevelList)){
                        foreach ($staticSeasonLevelList as $level) {
                            $playerHonorSubtypeInfo = $this->redis->getPlayerHonorSubtypeInfo($this->uid, $type, $level);
                            if (!empty($playerHonorSubtypeInfo)){
                                $playerHonorSubtypeInfo['season_level'] = $level;
                                $playerHonorSubtypeInfo['extra'] = strtotime($playerHonorSubtypeInfo['extra']);
                                $list[] = $playerHonorSubtypeInfo;
                            }
                        }

                        //排序
                        if(!empty($list)){
                            array_multisort(array_column($list, 'season_level'), SORT_DESC , $list);
                        }
                    }
                }
                $res['honor_list'][$type] = array('num' => $playerHonorInfo['num'], 'list' => $list);
            }
        }

        //胜率
        $playerSeasonInfo = Redis('Season')->getPlayerSeasonInfo($this->uid, Model_User_Season::COMMON_TYPE, array('regular_win', 'regular_lose', 'playin_win', 'playin_lose', 'playoff_win', 'playoff_lose'));
        $playerSeasonInfo['regular_win'] = !empty($playerSeasonInfo['regular_win']) ? $playerSeasonInfo['regular_win'] : 0;
        $playerSeasonInfo['regular_lose'] = !empty($playerSeasonInfo['regular_lose']) ? $playerSeasonInfo['regular_lose'] : 0;
        $playerSeasonInfo['playin_win'] = !empty($playerSeasonInfo['playin_win']) ? $playerSeasonInfo['playin_win'] : 0;
        $playerSeasonInfo['playin_lose'] = !empty($playerSeasonInfo['playin_lose']) ? $playerSeasonInfo['playin_lose'] : 0;
        $playerSeasonInfo['playoff_win'] = !empty($playerSeasonInfo['playoff_win']) ? $playerSeasonInfo['playoff_win'] : 0;
        $playerSeasonInfo['playoff_lose'] = !empty($playerSeasonInfo['playoff_lose']) ? $playerSeasonInfo['playoff_lose'] : 0;


        $regularRate = $playoffRate = 0;
        if (!empty($playerSeasonInfo['regular_win'])){
            $regularRate = floatval(bcmul(bcdiv($playerSeasonInfo['regular_win'], $playerSeasonInfo['regular_win'] + $playerSeasonInfo['regular_lose'] , 4), 100, 1));
        }

        if (!empty($playerSeasonInfo['playoff_win'])){
            $playoffRate = floatval(bcmul(bcdiv($playerSeasonInfo['playoff_win'], $playerSeasonInfo['playoff_win'] + $playerSeasonInfo['playoff_lose'] , 4), 100, 1));
        }

        $res['regular_win'] = $playerSeasonInfo['regular_win'];
        $res['regular_lose'] = $playerSeasonInfo['regular_lose'];
        $res['regular_rate'] = $regularRate;
        $res['playoff_rate'] = $playoffRate;
        $res['playoff_win'] = $playerSeasonInfo['playoff_win'];
        $res['playoff_lose'] = $playerSeasonInfo['playoff_lose'];

        return $res;
    }

    /**
     * @desc 获取玩家球员荣誉列表
     * @return array
     * @throws Exception
     */
    public function getPlayerMemberHonorList(){
        $res = array();

        $staticRecordTypeList = Static_Data::getHonorTypeList(self::RECORD_TYPE_CARDS);

        if (!empty($staticRecordTypeList)){
            foreach ($staticRecordTypeList as $type => $row){
                //球队球员类型判断
                if (empty($row['team_member_type']) ||  !in_array($row['team_member_type'], array(self::TYPE_MEMBER,self::TYPE_COACH))){
                    continue;
                }

                $playerHonorInfo = $this->redis->getPlayerHonorInfo($this->uid, $type);
                if (!empty($playerHonorInfo['num'])){
                    $res[$type][] = array('num' => $playerHonorInfo['num'], 'match_type' => $row['type']);
                }
            }
        }

        return $res;
    }

    /**
     * @desc 获取玩家荣誉列表(根据类型)
     * @param $type
     * @param $subtype
     * @param $offset
     * @return array
     * @throws Exception
     */
    public function getPlayerHonorTypeList($type, $subtype, $offset, $limit, $addLock = true){
        if($addLock){
            $this->addLock();
        }
        if (!empty($subtype)){
            $playerHonorTypeIdList = $this->redis->getPlayerHonorSubtypeIdList($this->uid, $type, $subtype, $offset, $offset + $limit - 1);
        }else{
            $playerHonorTypeIdList = $this->redis->getPlayerHonorTypeIdList($this->uid, $type, $offset, $offset + $limit - 1);
        }

        //获取荣誉详细数据(包含从mysql读取缓存到redis)
        $list = $this->_getHonorDetail($playerHonorTypeIdList);

        $isLastPage = (count($list) < $limit) ? 1 : 0;

        return array(
            'list'         => $list,
            'offset'       => $offset + $limit,
            'is_last_page' => $isLastPage,
        );
    }

    /**
     * @desc 获取玩家卡牌荣誉列表
     * @param $cardsId int 玩家卡牌id
     * @param $cardType int 卡牌类型
     * @return array
     * @throws Exception
     */
    public function getPlayerHonorCardsList($cardsId, $cardType=0){
        $res = array();

        $staticRecordTypeList = Static_Data::getHonorTypeList(self::RECORD_TYPE_CARDS);

        if (!empty($staticRecordTypeList)){
            foreach ($staticRecordTypeList as $type => $row){
                //球员
                if ($cardType == Constant_Param::COMMON_CARD_TYPE){
                    if (in_array($type, self::TYPE_COACH_LIST)){
                        continue;
                    }
                }else{//教练
                    if (!in_array($type, self::TYPE_COACH_LIST)){
                        continue;
                    }
                }

                $playerHonorCardsInfo = $this->redis->getPlayerHonorCardsInfo($cardsId, $type);
                if (!empty($playerHonorCardsInfo['num'])){
                    $res[$type][] = array('num' => $playerHonorCardsInfo['num'], 'game_type' => $row['type'], 'team_id' => $playerHonorCardsInfo['team_id'] ?? 0);
                }
            }
        }

        return $res;
    }

    /**
     * @desc 获取玩家荣誉卡牌详细列表(根据类型)
     * @param $type
     * @param $cardsId
     * @param $offset
     * @return array
     * @throws Exception
     */
    public function getPlayerHonorCardsTypeList($type, $cardsId, $offset, $limit){
        $this->addLock();

        $playerHonorTypeIdList = $this->redis->getPlayerHonorCardsTypeIdList($cardsId, $type, $offset, $offset + $limit - 1);

        //获取荣誉详细数据(包含从mysql读取缓存到redis)
        $list = $this->_getHonorDetail($playerHonorTypeIdList);

        $isLastPage = (count($list) < $limit) ? 1 : 0;

        return array(
            'list'         => $list,
            'offset'       => $offset + $limit,
            'is_last_page' => $isLastPage,
        );
    }

    /**
     * @desc 获取个人中心首页荣誉
     * @return array
     */
    public function getHonorHome(){
        $list = array();
        foreach (array(self::HONOR_TYPE_CHAMPION, self::HONOR_TYPE_CHAMPION_AREA, self::HONOR_TYPE_FMVP, self::HONOR_TYPE_EAST_MVP, self::HONOR_TYPE_WEST_MVP,self::HONOR_TYPE_REGULAR_MVP, self::HONOR_TYPE_SCORE_NO1,self::HONOR_TYPE_MIDSEASON_CHAMPION) as $type){
            //获取玩家荣誉信息
            $playerHonorInfo = $this->redis->getPlayerHonorInfo($this->uid, $type);
            $list[$type] = !empty($playerHonorInfo['num']) ? intval($playerHonorInfo['num']) : 0;
        }

        return $list;
    }

    /**
     * @desc 获取荣誉详细数据(包含从mysql读取缓存到redis)
     * @param $playerHonorTypeIdList
     * @return array
     * @throws Exception
     */
    private function _getHonorDetail($playerHonorTypeIdList){
        $list = array();

        if (!empty($playerHonorTypeIdList)){
            $detailList = $this->redis->getPlayerHonorDetailInfoMore($playerHonorTypeIdList, array('id', 'player_id', 'player_cards_id','cards_extra','card_id','season_level','season','ability','win','lose','team_id', 'create_time','type'));

            $selectIds = array();
            foreach ($detailList as $key => $row){
                if (empty($row['player_id'])){
                    $selectIds[] = $playerHonorTypeIdList[$key];
                }else{
                    if (!empty($row['cards_extra'])){
                        $row['cards_extra'] = json_decode($row['cards_extra'], true);
                        if (!empty($row['cards_extra']['image_list']) && $row['type'] == self::HONOR_TYPE_SOCIETY_GVG_PLAYER_CHAMPION){
                            $row['cards_extra']['image_list'] = json_decode($row['cards_extra']['image_list'], true);
                        }
                    }
                    $row['season'] = !empty($row['season']) ? strtotime($row['season']) : 0;
                    $row['create_time'] = (int)$row['create_time'];
                    $list[] = $row;
                }
            }

            //查询mysql
            if (!empty($selectIds)){
                $ids = implode(",", $selectIds);
                $selectList = Dao("Game_PlayerHonorDetail")->query("id in ({$ids}) and state = ? ", array(1), 'id,player_cards_id,cards_extra,card_id,season_level,season,ability,win,lose,team_id, create_time,type', 'id desc', 0, -1);
                if (!empty($selectList)){
                    Redis()->ignoreSync(true);
                    foreach ($selectList as $row){
                        $this->redis->setPlayerHonorDetailInfo($row['id'], $row, self::HONOR_DETAIL_EXPIRE_TIME);

                        if (!empty($row['cards_extra'])){
                            $row['cards_extra'] = json_decode($row['cards_extra'], true);
                            if (!empty($row['cards_extra']['image_list']) && $row['type'] == self::HONOR_TYPE_SOCIETY_GVG_PLAYER_CHAMPION){
                                $row['cards_extra']['image_list'] = json_decode($row['cards_extra']['image_list'], true);
                            }
                        }
                        $row['season'] = !empty($row['season']) ? strtotime($row['season']) : 0;
                        $row['create_time'] = (int)$row['create_time'];
                        $list[] = $row;
                    }
                }
            }
        }

        //排序
        if(!empty($list)){
            array_multisort(array_column($list, 'id'), SORT_DESC , $list);
        }

        return $list;
    }

    /**
     * @desc 继承
     * @param $mainCardsId      int 主卡玩家卡牌ID
     * @param $inheritCardsId  int  要被继承的玩家卡牌ID
     * @param $cardType int 卡牌类型 0:球员 1:教练
     * @throws Exception
     * @return bool
     */
    public function inherit($mainCardsId, $inheritCardsId, $cardType=0){
        if (empty($mainCardsId) || empty($inheritCardsId)){
            return false;
        }

        $staticHonorList = Static_Data::getHonorList();
        if (!empty($staticHonorList)){
            foreach ($staticHonorList as $staticHonorRow){
                //球员
                if ($cardType == Constant_Param::COMMON_CARD_TYPE){
                    if (in_array($staticHonorRow['id'], self::TYPE_COACH_LIST)){
                        continue;
                    }
                }else{//教练
                    if (!in_array($staticHonorRow['id'], self::TYPE_COACH_LIST)){
                        continue;
                    }
                }

                //删除主卡的
                $this->redis->delPlayerHonorCardsInfo($mainCardsId, $staticHonorRow['id']);
                $this->redis->delPlayerHonorCardsTypeIdList($mainCardsId, $staticHonorRow['id']);

                //获取继承的
                $inheritPlayerHonorCardsInfo = $this->redis->getPlayerHonorCardsInfo($inheritCardsId, $staticHonorRow['id']);
                if (!empty($inheritPlayerHonorCardsInfo)){
                    //覆盖主卡的荣誉
                    $mainHonorCardsInfo = array('num' => $inheritPlayerHonorCardsInfo['num'], 'player_id' => $this->uid);
                    if (!empty($inheritPlayerHonorCardsInfo['team_id'])) {
                        $mainHonorCardsInfo['team_id'] = $inheritPlayerHonorCardsInfo['team_id'];
                    }
                    $this->redis->setPlayerHonorCardsInfo($mainCardsId, $staticHonorRow['id'], $mainHonorCardsInfo, $this->playerExpireTime);
                    //删除继承的
                    $this->redis->delPlayerHonorCardsInfo($inheritCardsId, $staticHonorRow['id']);
                }

                //获取继承的卡牌详细列表
                $inheritPlayerHonorCardsTypeIdList = $this->redis->getPlayerHonorCardsTypeIdList($inheritCardsId, $staticHonorRow['id']);
                if (!empty($inheritPlayerHonorCardsTypeIdList)){
                    foreach ($inheritPlayerHonorCardsTypeIdList as $detailId){
                        $this->redis->addPlayerHonorCardsTypeIdList($mainCardsId, $staticHonorRow['id'], $detailId, $this->playerExpireTime);
                    }
                    //删除继承的
                    $this->redis->delPlayerHonorCardsTypeIdList($inheritCardsId, $staticHonorRow['id']);
                }
            }
        }

        Dao("Game_PlayerHonorDetail")->executeSql('delete from player_honor_detail where `player_cards_id` = ? AND card_type = ? ', array($mainCardsId, $cardType));

        Dao('Game_PlayerHonorDetail')->executeSql('update `player_honor_detail` set player_cards_id = ? where player_cards_id = ? AND card_type = ? ', array($mainCardsId, $inheritCardsId, $cardType));
    }

    /**
     * @desc 获取玩法荣誉
     * @return array
     */
    public function getPlayHonor(){
        $list = array();
        foreach (self::PLAY_HONOR_TYPE_LIST as $type){
            //获取玩家荣誉信息
            $playerHonorInfo = $this->redis->getPlayerHonorInfo($this->uid, $type);
            $honorList = $this->getPlayerHonorTypeList($type, 0, 0, 12, false);
            $lastPeriod = $createTime = 0;
            $cardsExtra = array();
            if(!empty($honorList['list'][0]['cards_extra'])) {
                $cardsExtra = $honorList['list'][0]['cards_extra'];
            }

            if(!empty($honorList['list'][0]['create_time'])){
                $createTime = $honorList['list'][0]['create_time'];
            }

            if(!empty($honorList['list'][0]['season'])){
                $lastPeriod = $honorList['list'][0]['season'];
            }
            $list[$type] = array(
                'num'=> !empty($playerHonorInfo['num']) ? intval($playerHonorInfo['num']) : 0,
                'last_period'=>$lastPeriod,
                'cards_extra' => $cardsExtra,
                'create_time'=> $createTime,
            );
        }
        return $list;
    }


    /**
     * @desc 按赛季段位筛选玩家赛季荣誉
     * @param $type
     * @param $subtype
     * @param $offset
     * @return array
     * @throws Exception
     */
    public function getPlayerSeasoLevelHonorList($type, $seasonLevel){
        $list = $this->redis->getSeasonLevelHonorList($this->uid, $type, $seasonLevel);
        if(empty($list)){
            $this->addLock();
            $list = array();
            $selectList = Dao("Game_PlayerHonorDetail")->query("player_id =? and `type`= ? and season_level =?  and state = ? ", array($this->uid, $type, $seasonLevel, 1), 'id,player_cards_id,cards_extra,card_id,season_level,season,ability,win,lose,team_id, create_time,type', 'id desc');
            if (!empty($selectList)){
                foreach ($selectList as $row){
                    $row['season'] = !empty($row['season']) ? strtotime($row['season']) : 0;
                    $list[] = $row['season'];
                    $this->redis->setSeasonLevelHonorList($this->uid, $type, $seasonLevel, $row['season']);
                }
            }
        }
        $result = array(
            'list' => $list,
        );
        return $result;
    }
}

