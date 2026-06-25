<?php

class Model_External extends Model_Base {
    public $externalPlayerInfo = [];
    private $days = 15;//15天票选历史记录
    private $serverId = 0;
    private $externalBatchId = 1;
    const TEAM_USER_TOKEN = 'TEAM_USER_TOKEN';
    const RANK_TYPE = [
        1,//战力榜
        2,//次数榜
        3,//前场榜
        4,//后场榜
        5,//7日战力榜
    ];
    /**
     * 唯一token key
     */
    const UNIQUIDKEY = '37c2n2991qd3v81v9te23fbds8715c06';

    public function init($userToken) {
        //玩家token检测
        $localUserToken = M('External')->getUserByToken($userToken);
        $externalPlayerInfo = Redis('ExternalPlayer')->getExternalPlayerInfo($localUserToken['tzpt_user_id'], ['user_code', 'player_name', 'image', 'channel', 'third_uid', 'from', 'sub_from']);
        if (empty($externalPlayerInfo['user_code'])) {
            $externalPlayerInfo = array();
        }
        if(empty($externalPlayerInfo)){
            E(Constant_Status::ILLEGAL_REQUEST);
        }
        $externalPlayerInfo['tzpt_user_id'] = $localUserToken['tzpt_user_id'];
        $this->externalPlayerInfo = $externalPlayerInfo;
    }


    /**
     * 获取三方玩家列表
     * @param $thirdUser
     * @return array
     */
    public function getBaseThirdUser($thirdUser) {
        $result = Redis()->addLock('LOCK:GET_BASE_USER_INFO:'.$thirdUser['user_code'], 5, true);
        if(!$result) {
            E(Constant_Status::PLAYER_LOCKED);
        }
        $playerInfo = Redis('ExternalPlayer')->getExternalPlayerInfo($thirdUser['uid'], ['user_code', 'player_name', 'image', 'channel', 'third_uid', 'from', 'sub_from']);
        if(empty($playerInfo['user_code'])) {
            $userCode = HASHIDS()->encodeNum($thirdUser['uid']);
            $playerInfo = [
                'player_name' => $thirdUser['player_name'],
                'image' => $thirdUser['head_img'] ?? '',
                'user_code' => $userCode,
                'channel' => $thirdUser['tz_channel'],
                'third_uid' => $thirdUser['tz_third_uid'],
                'from' => $thirdUser['platform_params']['channel_cn'] ?? '',
                'sub_from' => $thirdUser['platform_params']['sub_channel_cn'] ?? '',
                'create_time' => tt_time(),
            ];
            Redis('ExternalPlayer')->setExternaPlayerInfo($thirdUser['uid'], $playerInfo);
        }

        $expireTime = tt_time() + C('TOKEN_EXPIRE');
        $token = $this->genUserToken($playerInfo['user_code']);
        $playerInfo[self::TEAM_USER_TOKEN] = $playerInfo['user_code'].'-'.$token;
        $saveTokenInfo = [
            'token' => $token,
            'user_code' => $playerInfo['user_code'],
            'expire_time' => $expireTime,
            'tzpt_user_id' => $thirdUser['uid'],
            'ip' => tt_get_ip(),
        ];
        Redis('ExternalPlayer')->setUserCodeInfo($playerInfo['user_code'], $saveTokenInfo);
        return $playerInfo;
    }

    /**
     * 生成唯一的随机 userToken
     * @return string
     */
    private function genUserToken($userCode) {
        return sha1(uniqid($userCode) . mt_rand(1, 10000). self::UNIQUIDKEY);
    }

    /**
     * 获取当前已登录用户信息
     *
     * @param string $userTokens
     * @return int|array
     */
    public function getUserByToken(string $userTokens){
        $userTokens = explode('-', $userTokens);
        $userCode = $userTokens[0] ?? '';
        $userToken = $userTokens[1] ?? '';

        // 根据token获取用户信息
        $localUserToken = Redis('ExternalPlayer')->getUserCodeInfo($userCode, array('token', 'expire_time', 'player_id', 'tzpt_user_id'));
        //redis不存在或者已过期
        if(empty($localUserToken['token']) || $localUserToken['expire_time'] < tt_time()){
            E(Constant_Status::PLATFORM_CHECK_TOKEN_FAIL);
        }

        if (!$userToken) {
            E(Constant_Status::PLATFORM_TOKEN_EMPTY);
        }

        //参数非法
        if($localUserToken['token'] != $userToken){
            E(Constant_Status::PLATFORM_TOKEN_REPLACEMENT);
        }

        return $localUserToken;
    }

    /**
     * [ballotRoom 选票房间]
     * @Time: 2024/11/13   16:29
     */
    public function ballotRoom(){
        list($period, $teamIds, , , $mingDayTime) = $this->getCountMatchInfo();
        $roomRow = Static_CrossData::ballotRoomInfo($period);
        if(!empty($roomRow['state'])){
            $roomRow['item_ids'] = $teamIds;
        }
        $ballotInfo = Redis('ExternalPlayer')->getPlayerBallotInfo($this->externalPlayerInfo['tzpt_user_id'], $roomRow['id']??0, ['pos1','pos2','pos3','pos4','pos5']);
        return ['room_info' => $roomRow, 'ballot_info' => $ballotInfo, 'end_time'=>$mingDayTime];
    }

    /**
     * [saveBallot 保存选票]
     * @param $pos
     * @param $roomId
     * @Time: 2024/11/14   13:28
     */
    public function saveBallot($pos, $roomId){
        $now = tt_time();
        $roomRow = Static_CrossData::ballotRoomRow($roomId);
        if(empty($roomRow['state'])){
            E(Constant_Status::BALLOT_NOT_EXIST);
        }
        //是否票选过
        $playerBallotInfo = Redis('ExternalPlayer')->getPlayerBallotInfo($this->externalPlayerInfo['tzpt_user_id'], $roomId, ['create_time']);
        if(!empty($playerBallotInfo['create_time'])){
            E(Constant_Status::BALLOT_CARD_OLNY);
        }
        list($period, $teamIds, $minTodayStartTime, $minYestodayStartTime, $mingDayTime) = $this->getCountMatchInfo();
        if($roomRow['match_date'] != $period){
            E(Constant_Status::BALLOT_END);
        }
        $teamIds = array_unique($teamIds);
        if(empty($teamIds)){
            E(Constant_Status::BALLOT_NOT_EXIST);
        }
        $score = 0;
        $ballotData = [];
        $position = [];
        $exitCards = [];
        //判定卡牌是否属于当前房间的队伍以及位置
        foreach ($pos as $idx => $value){
            if(empty($value)){
                continue;
            }
            if(in_array($value, $exitCards)){//不能重复
                E(Constant_Status::PARAM_ERROR);
            }
            $exitCards[] = $value;
            $cardRow = Static_Data::getCardInfo($value);
            if(empty($cardRow['state']) || empty($cardRow['is_ballot'])){
                E(Constant_Status::BALLOT_CARD_NOT_EXIST);
            }
            if($cardRow['position'] != $idx && $cardRow['pos_options'] != $idx){
                E(Constant_Status::BALLOT_CARD_NOT_EXIST);
            }
            $ballotData['pos'.$idx] = $value;
            $position[$idx] = $value;
            $score += $cardRow['ability'];
        }
        if(!empty($ballotData)){
            $ballotData['create_time'] = $now;
            $ballotData['period'] = $period;//可能是昨天或今天的日期
            $externalBatchInfo = Redis('ExternalPlayer')->getBallotBatch($this->externalBatchId, ['period']);
            if(empty($externalBatchInfo['period'])) {//存在
                $newPeriod = $period;
            }else{
                $newPeriod = $externalBatchInfo['period'];
            }
            // 将日期转换为时间戳
            $startTimestamp = strtotime($newPeriod);
            $currentTimestamp = strtotime($period);
            // 计算相差的天数
            $diffDays = ($currentTimestamp - $startTimestamp) / 86400;
            // 以 7 天为单位，计算当前周期的开始日期
            $unitDays = 7; // 单位天数
            $cycleStartDays = intval($diffDays / $unitDays);
            $externalBatch = date('Ymd', strtotime($newPeriod) + $cycleStartDays*$unitDays*86400);
            //第一天（第8天,7日榜单保护期）
            if($externalBatch == date('Ymd')){//第一天
                $leaveSeconds = $minTodayStartTime-tt_time();
                if($leaveSeconds >=0 && $leaveSeconds <= 60){
                    E(Constant_Status::BALLOT_RANK_LIST_SETTLEING);
                }
            }

            Redis('ExternalPlayer')->saveBallotBatch($this->externalBatchId, ['period'=>$externalBatch]);
            Redis('ExternalPlayer')->setBallotRelation($this->externalPlayerInfo['tzpt_user_id'], $externalBatch, ['player_name'=>$this->externalPlayerInfo['player_name'], 'image'=>$this->externalPlayerInfo['image'], 'create_time'=>$now, 'puid'=>$this->externalPlayerInfo['third_uid']]);
            //玩家战力榜单，7日榜
            $playerBallotScore = (int)Redis('ExternalPlayer')->getMyBallotRank(self::RANK_TYPE[4], $externalBatch, $this->externalPlayerInfo['tzpt_user_id']);
            Redis('ExternalPlayer')->setBallotRank(self::RANK_TYPE[4], $this->externalPlayerInfo['tzpt_user_id'], $externalBatch, $score+$playerBallotScore+tt_rank_decimal($now));//策划需求，最终排名以最后一次为准

            //保存票选
            Redis('ExternalPlayer')->setPlayerBallotInfo($this->externalPlayerInfo['tzpt_user_id'], $roomId, $ballotData);
            //玩家战力榜单,（房间榜/日榜）
            $score = $score+tt_rank_decimal($now);
            Redis('ExternalPlayer')->setBallotRank(self::RANK_TYPE[0], $this->externalPlayerInfo['tzpt_user_id'], $roomId, $score);
            //冗余投票关联
            Redis('ExternalPlayer')->setBallotRelation($this->externalPlayerInfo['tzpt_user_id'], $roomId, ['player_name'=>$this->externalPlayerInfo['player_name'], 'image'=>$this->externalPlayerInfo['image'], 'create_time'=>$now, 'puid'=>$this->externalPlayerInfo['third_uid']]);
            //获取投票次数
            $ballotNumList = Redis('ExternalPlayer')->getBallotNum(self::RANK_TYPE[1], $roomId, array_values($position));
            foreach ($position as $idx => $cardId){
                //卡牌次数
                Redis('ExternalPlayer')->incrBallotNum(self::RANK_TYPE[1], $roomId, 1, $cardId);
                //次数榜单
                $num = (int)$ballotNumList[$cardId] + 1;
                Redis('ExternalPlayer')->setBallotRank(self::RANK_TYPE[1], $cardId, $roomId, $num);
                //前场
                if($idx>=3){//前场345
                    Redis('ExternalPlayer')->incrBallotNum(self::RANK_TYPE[2], $roomId, 1, $cardId);
                    Redis('ExternalPlayer')->setBallotRank(self::RANK_TYPE[2], $cardId, $roomId, $num);
                }else{//后场榜12
                    Redis('ExternalPlayer')->incrBallotNum(self::RANK_TYPE[3], $roomId, 1, $cardId);
                    Redis('ExternalPlayer')->setBallotRank(self::RANK_TYPE[3], $cardId, $roomId, $num);
                }
            }
        }
        return $ballotData;
    }

    /**
     * [getPlayerBallotList 我的票选历史]
     * @Time: 2024/11/14   15:05
     */
    public function getPlayerBallotList(){
        $roomIds = [];
        for($i=$this->days; $i>=0; $i--){
            $day = date('Ymd',strtotime("-$i days"));//15天
            $roomRow = Static_CrossData::ballotRoomInfo($day);
            if(!empty($roomRow) && !empty($roomRow['state'])){
                $roomIds[] = $roomRow['id'];
            }
        }
        $result = Redis('ExternalPlayer')->pipePlayerBallot($this->externalPlayerInfo['tzpt_user_id'], $roomIds, ['pos1','pos2','pos3','pos4','pos5', 'create_time']);
        return $result;
    }

    /**
     * [getRankList 排行榜]
     * @Time: 2024/11/14   15:29
     */
    public function getRankList($type){
        list($period) = $this->getCountMatchInfo();
        $list = [];
        $myRank = [];
        $roomRow = Static_CrossData::ballotRoomInfo($period);
        if(!empty($roomRow) && !empty($roomRow['state'])){
            $rankList = Redis('ExternalPlayer')->getBallotRank($type, $roomRow['id'], 0, 99);
            $myScore = (int)($rankList[$this->externalPlayerInfo['tzpt_user_id']] ?? 0);
            $rank = 1;
            $playerIds = [];
            $data = [];
            foreach ($rankList as $itemId => $score){
                if(!in_array($type, [self::RANK_TYPE[1],self::RANK_TYPE[2],self::RANK_TYPE[3]])){
                    list(, $time) = explode('.', $score);
                    $createTime = bcsub(1, '0.'.$time, 10);
                    list(, $createTime) = explode('.', $createTime);
                }else{
                    $createTime = 0;
                }
                $score = intval($score);
                if($type == self::RANK_TYPE[0]){//战力榜，拿自己的数据
                    if($itemId == $this->externalPlayerInfo['tzpt_user_id']){
                        $myRank = ['rank'=>$rank, 'score'=>$score];
                    }
                    $playerIds[$rank] = $itemId;
                }
                $data[] = ['rank'=>$rank, 'score'=>$score, 'item' => $itemId, 'create_time'=>$createTime];
                $rank++;
            }
            if(!empty($playerIds)){
                $playerRelation = Redis('ExternalPlayer')->pipeGetBallotRelation($playerIds, $roomRow['id'], ['player_name','image', 'create_time']);
                foreach($data as $idx => &$row){
                    if(!empty($playerRelation[$idx]['create_time'])){
                        $data[$idx]['player_info'] = $playerRelation[$idx];
                        if($row['item'] == $this->externalPlayerInfo['tzpt_user_id']){
                            $myRank['player_info'] = $playerRelation[$idx];
                        }
                    }
                }
            }
            if(!isset($myRank['rank'])){
                $myRank['rank'] = 0;
                $myRank['score'] = $myScore ?: (int)Redis('ExternalPlayer')->getMyBallotRank($type, $roomRow['id'], $this->externalPlayerInfo['tzpt_user_id']);
            }
            if($type != self::RANK_TYPE[0]){//非战力榜

                $myRank = [];
            }
            $list = $data;
        }
        return ['rank_list'=>$list, 'my_rank' => $myRank];
    }

    /**
     * [get7RankList 7日排行榜]
     * @Time: 2024/11/14   15:29
     */
    public function get7RankList(){
        $period=$dbPeriod = date('Ymd');
        $isReset = false;
        $now = tt_time();
        $ballotBatchInfo = Redis('ExternalPlayer')->getBallotBatch($this->externalBatchId, ['period']);
        if(!empty($ballotBatchInfo['period'])){
            $period =$dbPeriod = $ballotBatchInfo['period'];
        }
        list($matchPeriod,,$minTodayStartTime) = $this->getCountMatchInfo();
        $days = (strtotime($matchPeriod) - strtotime($period))/86400 + 1;
        if($days ==7) {//第8天
            //今天有比赛时，如果没有到比赛时间则显示上一个批次的，如果没有比赛则显示到12点
            if(empty($minTodayStartTime)){//今日没有比赛
                if($now >= strtotime(date('Ymd').' 12:00:00')) {//12点之后,不显示榜单
                    $period = 0;
                }
            }
        }else if($days > 7){//不显示榜单
            $period = 0;
        }
        $rankList = Redis('ExternalPlayer')->getBallotRank(self::RANK_TYPE[4], $period, 0, 99);
        $myScore = (int)($rankList[$this->externalPlayerInfo['tzpt_user_id']] ?? 0);
        $rank = 1;
        $playerIds = [];
        $data = [];
        $myRank = [];
        foreach ($rankList as $itemId => $score){
            list(,$time) = explode('.', $score);
            $createTime = bcsub(1, ('0.'.$time), 10);
            list(,$createTime) = explode('.', $createTime);
            $score = intval($score);
            if($itemId == $this->externalPlayerInfo['tzpt_user_id']){
                $myRank = ['rank'=>$rank, 'score'=>$score];
            }
            $playerIds[$rank] = $itemId;
            $data[] = ['rank'=>$rank, 'score'=>$score, 'item' => $itemId, 'create_time' => $createTime];
            $rank++;
        }
        if(!empty($playerIds)){
            $playerRelation = Redis('ExternalPlayer')->pipeGetBallotRelation($playerIds, $period, ['player_name','image', 'create_time']);
            foreach($data as $idx => &$row){
                if(!empty($playerRelation[$idx]['create_time'])){
                    $data[$idx]['player_info'] = $playerRelation[$idx];
                }
                if($row['item'] == $this->externalPlayerInfo['tzpt_user_id']){
                    $myRank['player_info'] = $playerRelation[$idx];
                }
            }
        }
        $list = $data;
        //计算7日的第几天
        // 将日期转换为时间戳
        if(empty($period)){//7天后且没有人投，period=0
            $period = $dbPeriod;
            $isReset = true;
        }
        $startTimestamp = strtotime($period);
        $currentTimestamp = strtotime($matchPeriod);
        // 计算相差的天数
        $diffDays = intval(($currentTimestamp - $startTimestamp) / 86400)+1;
        // 以 7 天为单位，计算当前周期的开始日期
        $unitDays = 7; // 单位天数
        $cycleStartDays = ($diffDays % $unitDays);//=0是第8天
        if($cycleStartDays == 0){//第7天，模是0
            $cycleStartDays = $diffDays;
        }
        if(!isset($myRank['rank'])){
            $myRank['rank'] = 0;
            $myRank['score'] = $myScore ?: (int)Redis('ExternalPlayer')->getMyBallotRank(self::RANK_TYPE[4], $isReset?0:$period, $this->externalPlayerInfo['tzpt_user_id']);
        }
        return ['rank_list'=>$list, 'my_rank' => $myRank, 'cycle_day' => $cycleStartDays];
    }

    /**
     * [get7RankList 7日排行榜]
     * @Time: 2024/11/14   15:29
     */
    public function get7RankApiList($period){
        if(empty($period)){
            $period = date('Ymd');
            $ballotBatchInfo = Redis('ExternalPlayer')->getBallotBatch($this->externalBatchId, ['period']);
            if(!empty($ballotBatchInfo['period'])){
                $period = $ballotBatchInfo['period'];
            }
        }
        $rankList = Redis('ExternalPlayer')->getBallotRank(self::RANK_TYPE[4], $period, 0, 99);
        $rank = 1;
        $playerIds = [];
        $data = [];
        foreach ($rankList as $itemId => $score){
            list(,$time) = explode('.', $score);
            $createTime = bcsub(1, ('0.'.$time), 10);
            list(,$createTime) = explode('.', $createTime);
            $score = intval($score);
            $playerIds[$rank] = $itemId;
            $data[] = ['rank'=>$rank, 'score'=>$score, 'item' => $itemId, 'create_time'=>$createTime];
            $rank++;
        }
        if(!empty($playerIds)){
            $playerRelation = Redis('ExternalPlayer')->pipeGetBallotRelation($playerIds, $period, ['player_name','image', 'create_time','puid']);
            foreach($data as $idx => &$row){
                if(!empty($playerRelation[$idx]['create_time'])){
                    $data[$idx]['player_info'] = $playerRelation[$idx];
                }
            }
        }
        $list = $data;
        return ['rank_list'=>$list, 'period'=>$period];
    }

    /**
     * [getCountMatchInfo 获取当前所属比赛]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/11/25   10:22
     */
    private function getCountMatchInfo(){
        $now = tt_time();
        $period = date('Ymd');
        //获取比赛列表,可能没有比赛
        $matchList = Static_CrossData::getFantasyDayMatch($period);//今天没有比赛则这里拿不到昨日的数据
        //找昨日和今日最小开始时间
        $minYestodayStartTime = $minTodayStartTime=0;
        foreach($matchList as $matchInfo){
            $matchRow = Static_CrossData::getFantasyMatchInfo($matchInfo['id']);
            if($matchRow['start_time'] < strtotime($period)){//昨天的
                if(empty($minYestodayStartTime)){
                    $minYestodayStartTime = $matchRow['start_time'];
                }
                if($minYestodayStartTime > $matchRow['start_time']){
                    $minYestodayStartTime = $matchRow['start_time'];
                }
            }
            if($matchRow['start_time'] >= strtotime($period)){
                if(empty($minTodayStartTime)){
                    $minTodayStartTime = $matchRow['start_time'];
                }
                if($minTodayStartTime > $matchRow['start_time']){
                    $minTodayStartTime = $matchRow['start_time'];
                }
            }
        }
        //今日或昨日可能没有比赛
        $todayItemIds = [];
        $yestodayItemIds = [];
        foreach ($matchList as $matchInfo){
            $matchRow = Static_CrossData::getFantasyMatchInfo($matchInfo['id']);
            if($matchRow['start_time']>=$minTodayStartTime && !empty($minTodayStartTime)){//今天的
                array_push($todayItemIds, $matchRow['guest_id'], $matchRow['host_id']);
            }else{//昨天的
                array_push($yestodayItemIds, $matchRow['guest_id'], $matchRow['host_id']);
            }
        }
        if($now >= $minTodayStartTime && !empty($minTodayStartTime)){//今天的
            $teamIds =  $todayItemIds;
            if(date('Ymd', $minTodayStartTime) != $period){
                E(Constant_Status::BALLOT_END);
            }
        }else{//昨天的
            $teamIds = $yestodayItemIds;
            $period = date('Ymd', strtotime($period)-86400);
        }
        if(empty($minTodayStartTime) && $now >= $minTodayStartTime){//今天没有比赛且已经到开始比赛时间则批次是今天
            $teamIds = [];
            $period = date('Ymd');
        }

        //获取明天时间
        if($now > $minTodayStartTime){//今天比赛已开始，则拿明天比赛
            $mingPeriod = date('Ymd', $minTodayStartTime+86400);
            $matchList = Static_CrossData::getFantasyDayMatch($mingPeriod);//拿到明天和今天的
            $tt2 = 0;
            foreach($matchList as $matchInfo){
                $matchRow = Static_CrossData::getFantasyMatchInfo($matchInfo['id']);
                if($matchRow['start_time'] >= strtotime($mingPeriod)){
                    if(empty($tt2)){
                        $tt2 = $matchRow['start_time'];
                    }
                    if($matchRow['start_time'] < $tt2){
                        $tt2 = $matchRow['start_time'];
                    }
                }
            }
            if(empty($tt2)){//明天没有比赛则取明天12点
                $tt2 = strtotime($mingPeriod)+86400/2;
            }
            $mingDayTime = $tt2;
        }else{
            $mingDayTime = $minTodayStartTime;
        }
        //当前比赛所属在天，比赛球队，今日开始时间，昨日开始时间
        return [$period, $teamIds, $minTodayStartTime, $minYestodayStartTime, $mingDayTime];
    }
}

