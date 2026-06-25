<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:FantasyRank.php
 * 摘    要: 范特西逻辑层
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/11/10
 */

class Model_User_FantasyRank extends Model_User_Base {

    /** @var Model_Redis_FantasyRank $redis */
    private $redis;

    /**
     * 过期时间
     * @var int
     */
    private $expireTime;

    private $bigServerId = 0;

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('FantasyRank');
        $this->expireTime = 86400 * (30 + 7);
        $this->bigServerId = C('APP_INFO.server_id');
    }

    /**
     * 读取排行榜列表(包含混服范特西排行榜)
     * @param $cycle
     * @param $gameType
     * @param $lastId
     * @param $pageCount
     * @param $selectPeriod
     * @return array
     * @throws Exception
     */
    public function getPeriodRankList($cycle, $gameType, $lastId, $pageCount , $selectPeriod = 0){
        /** @var Model_Redis_FantasyRoom $redisRoom */
        $redisRoom = Redis('FantasyRoom');

        /** @var Model_User_FantasyRoom $roomMdl */
        $roomMdl = M("User_FantasyRoom");

        // 获取通过周期类型本期期数
        $nowTime = tt_time();
        $period = $this->getPeriodByCycle($cycle, $nowTime);
        //默认展示当前期数
        if(empty($selectPeriod)){
            $selectPeriod = $period;
        }
        // 记录上一期的期数（获取最近有数据的期数）
        $lastPeriod = $this->redis->getLastPeriodRankList($cycle, $gameType);

        $dat = $playerList = array();
        // 判断是否显示本期的数据（如果本期有数据则显示本期数据，否则显示历史数据）
        $thisPeriodDat  = $this->getRankList($cycle, $gameType, $selectPeriod, $pageCount);

        //lingking image = ''
        $currPlayer = Redis('Player')->getPlayerById($this->uid, ['channel']);

        if (empty($thisPeriodDat['list'])) {
            if ($selectPeriod == $period && $lastPeriod) {
                $lastPeriodDat  = $this->getRankList($cycle, $gameType, $lastPeriod, $pageCount);
                if(!empty($lastPeriodDat['list'])){
                    $selectPeriod = $lastPeriod;
                    $dat          = $lastPeriodDat['list'];
                    $playerList   = $lastPeriodDat['player_list'];
                    $time         = $this->redis->getRankInfo($cycle, $gameType, $lastPeriod);
                }
            }
        } else {
            // 获取本周的排行数据
            $dat = $thisPeriodDat['list'];
            $playerList =  $thisPeriodDat['player_list'];
        }
        if (!isset($time) || empty($time)) {
            $time = $this->getTimeByCycle($cycle, $selectPeriod, date('Y', $nowTime));
        }
        // 获取每一个周期的时间段
        $result = array('time' => $time);
        $list = array();
        $myRank = $myScore = 0;
        // 组装玩家数据
        if (!empty($dat)) {
            $start = $rank = 0;
            foreach ($dat as $uId => $score) {
                ++$rank;
                list($bigServerId , $playerId) = explode(':' , $uId);
                if(isset($playerList[$uId])){
                    $playerInfo = json_decode($playerList[$uId] , true);
                }else{
                    $playerInfo = $redisRoom->getPlayerInfo($bigServerId , $playerId);
                }

                if(!empty($playerInfo['image']) && $currPlayer['channel'] == 'linking'){
                    $playerInfo['image'] = '';
                }
                if($this->bigServerId == $bigServerId && $playerId == $this->uid){
                    $myRank = $start + $rank;
                    $myScore = tt_format_number($score, 1);
                }

                $tmp['uid']         = $uId;
                $tmp['rank']        = $start + $rank;
                $tmp['match_id']    = 0;
                $tmp['player_info'] = $playerInfo;
                $tmp['server_id']   = $playerInfo['server_id'];
                $tmp['score']       = tt_format_number($score, 1);
                $tmp['light']       = $this->bigServerId == $bigServerId && $playerId == $this->uid ? 1 : 0;
                $tmp['reward_list'] = array();

                $list[] = $tmp;
            }
        }

        $result['list'] = $list;
        $result['last_id'] = $lastId;
        $result['period'] = $period;
        $result['last_period'] = $lastPeriod ?$lastPeriod:0;
        $result['select_period'] = $selectPeriod;

        $serverPlayerId = tt_server_player($this->bigServerId, $this->uid);

        $matchId = $this->redis->getRankMatchInfo($cycle, $gameType, $serverPlayerId);

        // 组装我的数据
        $myPlayerInfo = $redisRoom->getPlayerInfo($this->bigServerId , $this->uid);
        if (empty($myPlayerInfo)){
            $myPlayerInfo = $roomMdl->getPlayerInfo($this->uid);
        }

        if (empty($myScore)){
            $serverPlayer = $this->bigServerId.':'.$this->uid;
            $myScore = $this->redis->getRankScore($cycle, $gameType, $selectPeriod, $serverPlayer);
            $myScore = tt_format_number($myScore, 1);
        }

        $result['my_rank'] = array(
            'uid'         => $this->uid,
            'rank'        => $myRank,
            'match_id'    => $myRank ? ($matchId ? $matchId : 0) : 0,
            'score'       => tt_format_number($myScore, 1),
            'player_info' => $myPlayerInfo,
        );

        //范特西之王
        $currStageId = 0;
        $staticFantasyKingStageList = Static_CrossData::getFantasyKingStageList();
        if (!empty($staticFantasyKingStageList)){
            foreach ($staticFantasyKingStageList as $staticFantasyKingStageRow){
                $staticFantasyKingStageInfo = Static_CrossData::getFantasyKingStageInfo($staticFantasyKingStageRow['id']);
                if ($nowTime >= $staticFantasyKingStageInfo['show_start_time'] && $nowTime <= $staticFantasyKingStageInfo['show_end_time']){
                    if (empty($currStageId)){
                        $currStageId = $staticFantasyKingStageInfo['id'];
                    }

                    //进行中
                    if ($nowTime >= $staticFantasyKingStageInfo['start_time'] && $nowTime <= $staticFantasyKingStageInfo['end_time']){
                        $currStageId = $staticFantasyKingStageInfo['id'];
                    }
                }
            }
        }

        $result['king_info'] = array('curr_stage_id' => $currStageId);
        return $result;
    }

    /**
     * 获取周期的期数
     * @param $cycle
     * @param $time
     * @return false|int|string
     */
    private function getPeriodByCycle($cycle, $time){
        $period = 0;
        switch ($cycle) {
            case 'd': // 日 day
                $period = date('md', $time);
                break;
            case 'm': // 月 month
                $period = date('m', $time);
                break;
            case 'w': // 周 week
                $period = date('W', $time);
                break;
        }

        return $period;
    }

    /**
     * 获取时间周期
     * @param $cycle
     * @return array
     */
    private function getTimeByCycle($cycle, $period, $year)
    {
        $time = array();
        switch ($cycle) {
            case 'd': // 日 day
                $time = $this->getDailyStartEnd($period, $year);
                break;
            case 'm': // 月 month
                $time = $this->getMonthStartEnd($period, $year);
                break;
            case 'w': // 周 week
                $time = $this->getWeekStartEnd();
                break;
        }

        return $time;
    }

    /**
     * 获取每周的开始，结束时间
     * @return array
     */
    public function getWeekStartEnd()
    {
        $zeroUinx = strtotime(date('Ymd'));

        if(date('N') == 1) {
            $start = $zeroUinx;
        } else {
            $start = strtotime('last monday', $zeroUinx);
        }

        $end = strtotime('+1 week', $start) - 1;

        return array($start, $end);
    }

    /**
     * 获取每月的开始，结束时间
     * @param int $period
     * @param int $year
     * @return array
     */
    public function getMonthStartEnd($period, $year)
    {
        $firstDay = $year . '-' . $period . '-01';
        $lastDay = date('Y-m-d 23:59:59', strtotime("$firstDay +1 month -1 day"));

        return array(strtotime($firstDay), strtotime($lastDay));
    }

    /**
     * 获取每天的开始，结束时间
     * @param $period
     * @param $year
     * @return array
     */
    public function getDailyStartEnd($period, $year)
    {
        $day = $year . $period;
        $start = strtotime($day);
        $end = $start + 24 * 3600 - 1;

        return array($start, $end);
    }

    /**
     * @desc 获取排行榜数据
     * @param $cycle
     * @param $gameType
     * @param $period
     * @param $num
     * @return array
     */
    public function getRankList($cycle, $gameType, $period, $num){
        $playerList = $allList = array();
        $rankList = $this->redis->getRankList($cycle, $gameType, $period, 0,  -1 , true);

        foreach ($rankList as $member =>$score){
            if(strpos($member, ":") === false || empty($score)){
                continue;
            }
            list($serverId , $playerId) = explode(":" ,$member);
            if(empty($serverId) || empty($playerId)){
                continue;
            }
            if(!isset($playerList[$member])){
                /*$player = M('Player')->getPlayer($serverId , $playerId);
                if(empty($player)){
                    continue;
                }
                $playerInfo = $this->getPlayerInfo($player);
                unset($playerInfo['server_id'] , $playerInfo['server_name']);
                $playerList[$member] = json_encode($playerInfo);*/
            }
            $allList[$member] = $score;
            if(count($allList) >= $num){
                break;
            }
        }
        $result = array(
            'list'        => $allList,
            'player_list' => $playerList,
        );
        return $result;
    }


    /**
     * 写入排行榜的数据
     * @param $serverId
     * @param $playerId
     * @param $gameType
     * @param $currentScore
     * @param $currentTime
     * @return void
     */
    public function writeRankList($serverId, $playerId, $gameType, $currentScore, $currentTime) {
        foreach (['d', 'm', 'w'] as $cycle) {
            $period = $this->getPeriodByCycle($cycle, $currentTime);
            //game_type(5人 8人)
            // 查看旧的积分
            $serverPlayer = $serverId.':'.$playerId;
            $oldScore = $this->redis->getRankScore($cycle, $gameType, $period, $serverPlayer);
            // 对旧的积分统一取小数点后一位
            $oldScore = tt_format_number($oldScore, 1);
            // 对时间排序值取小数点后第二位开始七位
            $suffix = tt_rank_decimal($currentTime, 10, 0.1);
            // 新的积分大于旧的积分（更新）
            if ($currentScore > $oldScore) {
                // 写入数据 （新值小数点后一位+时间排序值小数点后第二位开始七位）
                $score = (float)$currentScore + $suffix;
                $this->redis->setRankScore($cycle, $gameType, $period, $serverPlayer, $score, $this->expireTime);
            }
        }
    }

    /**
     * @desc 添加范特西之王排行榜
     * @param $stageId
     * @param $serverId
     * @param $playerId
     * @param $itemId
     * @param $showEndTime
     * @return bool
     */
    public function addKingRank($stageId, $serverId, $playerId, $itemId, $showEndTime){
        //获取最大战力
        $playerSeasonInfo = Redis('Season')->getPlayerSeasonInfo($playerId, Model_User_Lineup::LINEUP_TYPE_SEASON, array('max_ability'));
        $playerSeasonInfo['max_ability'] = !empty($playerSeasonInfo['max_ability']) ? $playerSeasonInfo['max_ability'] : 0;

        //获取道具数量
        $hasItemNum = M('User_PlayerBag')->getItemNum($itemId, $playerId);
        $hasItemNum = !empty($hasItemNum) ? $hasItemNum : 0;

        $this->writeKingRankList($serverId, $playerId, $stageId, $hasItemNum, $playerSeasonInfo['max_ability'], $showEndTime, 1);

        Redis()->commitMulti();
        return true;
    }

    /**
     * @desc 写入范特西之王排行榜
     * @param $serverId
     * @param $playerId
     * @param $stageId
     * @param $addScore
     * @param $maxAbility
     * @param $showEndTime
     * @param $isRepair int 如果是修复，则是获取最终数据写入排行榜，否则就是累加
     */
    public function writeKingRankList($serverId, $playerId, $stageId, $addScore, $maxAbility, $showEndTime, $isRepair=0) {
        // 查看旧的积分
        $serverPlayer = $serverId.':'.$playerId;
        $oldScore = 0;
        if (empty($isRepair)){
            $oldScore = $this->redis->getKingRankScore($stageId, $serverPlayer);
            $oldScore = intval($oldScore);
        }

        $newScore = ($oldScore+$addScore).".".sprintf("%05d", $maxAbility);

        $ttl = $showEndTime + 86400 * 30;

        $this->redis->setKingRankScore($stageId, $serverPlayer, $newScore, $ttl);
    }

    /**
     * @desc 获取范特西之王排行榜
     * @param $stageId
     * @param $num
     * @return array
     * @throws Exception
     */
    public function getKingRankList($stageId, $num){

        $nowTime = tt_time();

        $stageList = array();
        $currStageId = 0;

        $staticFantasyKingStageList = Static_CrossData::getFantasyKingStageList();
        if (!empty($staticFantasyKingStageList)){
            foreach ($staticFantasyKingStageList as $staticFantasyKingStageRow){
                $staticFantasyKingStageInfo = Static_CrossData::getFantasyKingStageInfo($staticFantasyKingStageRow['id']);

                if ($nowTime >= $staticFantasyKingStageInfo['show_start_time'] && $nowTime <= $staticFantasyKingStageInfo['show_end_time']){
                    if (empty($currStageId)){
                        $currStageId = $staticFantasyKingStageInfo['id'];
                    }

                    //进行中
                    if ($nowTime >= $staticFantasyKingStageInfo['start_time'] && $nowTime <= $staticFantasyKingStageInfo['end_time']){
                        $currStageId = $staticFantasyKingStageInfo['id'];
                    }

                    $stageList[] = array('stage_id' => $staticFantasyKingStageInfo['id'], 'title' => $staticFantasyKingStageInfo['title']);
                }
            }
        }

        if (empty($currStageId)){
            E(Constant_Status::ACTIVITY_HAS_END);
        }

        if (empty($stageId)){
            $stageId = $currStageId;
        }

        $staticFantasyKingStageInfo = Static_CrossData::getFantasyKingStageInfo($stageId);

        /** @var Model_Redis_FantasyRoom $redisRoom */
        $redisRoom = Redis('FantasyRoom');

        /** @var Model_User_FantasyRoom $roomMdl */
        $roomMdl = M("User_FantasyRoom");

        $list = $allList = array();
        $rankList = $this->redis->getKingRankList($stageId, 0,  $num-1, true);

        $start = $rank = 0;
        $myRank = $myScore = 0;

        foreach ($rankList as $member => $score){
            ++$rank;
            if(strpos($member, ":") === false || empty($score)){
                continue;
            }
            list($bigServerId , $playerId) = explode(":" ,$member);

            if(empty($bigServerId) || empty($playerId)){
                continue;
            }

            $playerInfo = $redisRoom->getPlayerInfo($bigServerId , $playerId);
            if(empty($playerInfo)){
                continue;
            }

            if($this->bigServerId == $bigServerId && $playerId == $this->uid){
                $myRank = $start + $rank;
                $myScore = intval($score);
            }

            $tmp['uid']         = $member;
            $tmp['rank']        = $start + $rank;
            $tmp['player_info'] = $playerInfo;
            $tmp['server_id']   = $playerInfo['server_id'];
            $tmp['score']       = intval($score);
            $tmp['light']       = $this->bigServerId == $bigServerId && $playerId == $this->uid ? 1 : 0;

            $list[] = $tmp;

            $allList[$member] = $score;
            if(count($allList) >= $num){
                break;
            }
        }

        $result['list'] = $list;

        $serverPlayerId = tt_server_player($this->bigServerId, $this->uid);

        if (empty($myScore)){
            $myScore = $this->redis->getKingRankScore($stageId, $serverPlayerId);
            $myScore = intval($myScore);
        }

        // 组装我的数据
        $myPlayerInfo = $redisRoom->getPlayerInfo($this->bigServerId , $this->uid);
        if (empty($myPlayerInfo)){
            $myPlayerInfo = $roomMdl->getPlayerInfo($this->uid);
        }

        if (empty($myRank)){
            $myRank = $this->redis->getKingRankByServerPlayer($stageId, $serverPlayerId);
            if (!empty($myRank)){
                $myRank+=1;
            }
        }

        $result['my_rank'] = array(
            'uid'         => $this->bigServerId.':'.$this->uid,
            'rank'        => $myRank,
            'score'       => $myScore,
            'player_info' => $myPlayerInfo,
        );

        $result['stage_info'] = $staticFantasyKingStageInfo;
        $result['stage_list'] = $stageList;

        return $result;
    }
}

