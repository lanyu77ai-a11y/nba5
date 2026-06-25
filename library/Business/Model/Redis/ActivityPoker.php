<?php
//扑克牌活动
class Model_Redis_ActivityPoker extends Model_Redis_Base{

    //玩家扑克牌活动
    const PLAYER_ACTIVITY_POKER = "player_activity_poker";

    //玩家单轮单球员投票数量
    const PLAYER_ACTIVITY_POKER_ROUND_VOTE = "player_activity_poker_round_vote";
    //玩家单轮信息
    const PLAYER_ACTIVITY_POKER_ROUND = "player_activity_poker_round";

    //玩家扑克牌收集卡牌列表
    const PLAYER_ACTIVITY_POKER_COLLECT_CARD = "player_activity_poker_collect_card";

    //单轮已结算服务器列表
    const ACTIVITY_POKER_ROUND_FINISH_SERVER = "activity_poker_round_finish_server";

    //单服单轮玩家投票排行榜
    //const SERVER_ACTIVITY_POKER_ROUND_RANK  = 'activity_poker_round_rank';

    //玩家海选刷出的球员
    const PLAYER_ACTIVITY_POKER_FRESH_CARD  = 'player_activity_poker_fresh_card';

    //中心服，单轮卡牌票数
    const CENETR_ACTIVITY_POKER_CARD_VOTE_LIST = 'center:activity_poker_card_vote_list';
    //中心服：单轮玩家投票排行榜
    const CENETR_ACTIVITY_POKER_PLAYER_VOTE_LIST = 'center:activity_poker_player_vote_list';
    //中心服：单轮各服务器投票排行榜（计算全服总消耗使用）
    const CENETR_ACTIVITY_POKER_SERVER_VOTE_LIST = 'center:activity_poker_server_vote_list';
    //中心服：扑克牌剩余卡牌
    const CENETR_ACTIVITY_POKER_REMAIN_CARDS = 'center:activity_poker_remain_cards';
    //中心服：扑克牌单轮广播
    const CENTER_ACTIVITY_POKER_ROUND_NOTICE = 'center:activity_poker_round_notice';
    //中心服：扑克牌海选球员被刷新次数
    const CENTER_ACTIVITY_POKER_ROUND_FRESH = 'center:activity_poker_round_fresh';
    //中心服：扑克牌最终当选卡牌信息
    const CENTER_ACTIVITY_POKER_SUIT_INFO = 'center:activity_poker_suit_info';
    //中心服，单轮单卡牌玩家票数
    const CENETR_ACTIVITY_POKER_CARD_VOTE_PLAYER_LIST = 'center:activity_poker_card_vote_player_list';

    //玩家免费投票时间
    const ACTIVITY_POKER_FREE_TIME = 'activity_poker_free_time';

    const CENTER_PLAYER_TABLE = "poker:center_player";

    //获取玩家扑克牌信息
    public function getPlayerActivityPoker($playerId, $activityId){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_POKER, $playerId, $activityId));
        $result = $this->redis->hGetAll($key);
        $result['collect_reward'] = !empty($result['collect_reward'])?json_decode($result['collect_reward'], true):array();
        return $result;
    }

    //保存玩家扑克牌信息
    public function setPlayerActivityPoker($playerId, $activityId, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_POKER, $playerId, $activityId));
        $this->redis->hMSet($key, $data);
        if($expireTime > 0){
            $this->redis->expireAt($key, $expireTime);
        }
    }

    //获取玩家单轮信息
    public function getPlayerActivityPokerRound($playerId, $activityId, $round){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_POKER_ROUND, $playerId, $activityId, $round));
        $result = $this->redis->hGetAll($key);
        $result['reward_round_list'] = !empty($result['reward_round_list'])?json_decode($result['reward_round_list'], true):array();
        $result['reward_personal_list'] = !empty($result['reward_personal_list'])?json_decode($result['reward_personal_list'], true):array();
        return $result;
    }

    //获取玩家单轮消耗数量
    public function getPlayerActivityPokerRoundNum($playerId, $activityId, $round){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_POKER_ROUND, $playerId, $activityId, $round));
        $result = (int)$this->redis->hGet($key, 'num');
        return $result;
    }

    //保存玩家单轮信息
    public function setPlayerActivityPokerRound($playerId, $activityId, $round, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_POKER_ROUND, $playerId, $activityId, $round));
        $this->redis->hMSet($key, $data);
        if($expireTime > 0){
            $this->redis->expireAt($key, $expireTime);
        }
    }

    //获取玩家海选卡牌
    public function getPlayerActivityPokerFreshCard($playerId, $activityId, $round){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_POKER_FRESH_CARD, $playerId, $activityId, $round));
        $result = $this->redis->hGetAll($key);
        $result['list'] = !empty($result['list'])?json_decode($result['list'], true):array();
        return $result;
    }

    //保存玩家海选卡牌
    public function setPlayerActivityPokerFreshCard($playerId, $activityId, $round,$data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_POKER_FRESH_CARD, $playerId, $activityId, $round));
        $this->redis->hMSet($key, $data);
        if($expireTime > 0){
            $this->redis->expireAt($key, $expireTime);
        }
    }

    //获得玩家单轮单卡牌投票数
    public function getPlayerActivityPokerRoundCard($playerId, $activityId, $round, $cardId, $field = "num") {
        $playerRoundCardKey = tt_create_rkey(array(self::PLAYER_ACTIVITY_POKER_ROUND_VOTE, $playerId, $activityId, $round, $cardId));
        return (int)$this->redis->hGet($playerRoundCardKey, $field);
    }

    //保存玩家单轮单卡牌投票数
    public function setPlayerActivityPokerRoundCard($playerId, $activityId, $round, $cardId, $fields, $expireTime) {
        $playerRoundCardKey = tt_create_rkey(array(self::PLAYER_ACTIVITY_POKER_ROUND_VOTE, $playerId, $activityId, $round, $cardId));
        $this->redis->hMSet($playerRoundCardKey, $fields);
        if($expireTime > 0){
            $this->redis->expireAt($playerRoundCardKey, $expireTime);
        }
    }

    /**
     * 设置玩家卡牌投票计数
     * @param $batchNo
     * @param $round
     * @param $cardId
     * @param $num
     * @param $totalNum
     * @param $expireTime
     */
    public function incrPokerRoundPlayerCardVoteNum($serverId, $activityId, $batchNo ,$round, $playerId, $cardId, $num, $totalNum, $lastTime, $expireTime) {
        //玩家单轮单卡牌投注++
        $playerRoundCardKey = tt_create_rkey(array(self::PLAYER_ACTIVITY_POKER_ROUND_VOTE, $playerId, $activityId, $round, $cardId));
        $this->redis->hIncrBy($playerRoundCardKey, 'num', $num);
        $this->redis->hSet($playerRoundCardKey , 'last_time', $lastTime);

        //玩家单轮投注++
        $playerRoundkKey = tt_create_rkey(array(self::PLAYER_ACTIVITY_POKER_ROUND, $playerId, $activityId, $round));
        $this->redis->hIncrBy($playerRoundkKey, 'num', $num);

        if($expireTime > 0){
            $this->redis->expireAt($playerRoundCardKey, $expireTime);
            $this->redis->expireAt($playerRoundkKey, $expireTime);
        }
    }


    /**
     * 中心服数据++
     * @param $activityId
     * @param $round
     * @param $cardId
     * @param $addNum
     * @param $playerStr
     * @param $playerTotalNum
     * @param $expireSeconds
     */
    public function centerPokerRoundVote($serverId, $activityId, $serverGroupStr, $batchNo, $round, $cardId, $addNum, $playerStr, $playerTotalNum, $expireSeconds){
        //单轮卡牌票数++
        $cardKey = tt_create_rkey(array(self::CENETR_ACTIVITY_POKER_CARD_VOTE_LIST, $activityId, $serverGroupStr, $batchNo, $round));
        $this->crossRedis->zIncrBy($cardKey, $addNum, $cardId);

        //单轮玩家投票数量++
        $plaerVoteKey = tt_create_rkey(array(self::CENETR_ACTIVITY_POKER_PLAYER_VOTE_LIST, $activityId, $serverGroupStr, $batchNo, $round));
        $this->crossRedis->zAdd($plaerVoteKey, $playerTotalNum, $playerStr);

        //各个服务器投票数量
        $serverVoteKey =  tt_create_rkey(array(self::CENETR_ACTIVITY_POKER_SERVER_VOTE_LIST, $activityId, $serverGroupStr, $batchNo, $round));
        $this->crossRedis->zIncrBy($serverVoteKey, $addNum, $serverId);

        //单卡牌玩家投注明细
        $cardPlayerKey = tt_create_rkey(array(self::CENETR_ACTIVITY_POKER_CARD_VOTE_PLAYER_LIST, $activityId, $serverGroupStr, $batchNo, $round, $cardId));
        $this->crossRedis->zIncrBy($cardPlayerKey, $addNum, $playerStr);


        if($expireSeconds > 0){
            $this->crossRedis->expire($cardKey, $expireSeconds);
            $this->crossRedis->expire($plaerVoteKey, $expireSeconds);
            $this->crossRedis->expire($serverVoteKey, $expireSeconds);
            $this->crossRedis->expire($cardPlayerKey, $expireSeconds);
        }
    }

    //获取各个服务器每一轮消耗
    public function getCenterServerConsumeList($activityId, $serverGroupStr, $batchNo, $round){
        $serverVoteKey =  tt_create_rkey(array(self::CENETR_ACTIVITY_POKER_SERVER_VOTE_LIST, $activityId, $serverGroupStr, $batchNo, $round));
        $list = $this->crossRedis->zRevRange($serverVoteKey, 0, -1, true);
        return $list;
    }

    //跨服单轮玩家消耗排行榜
    public function getCenterPokerRoundPlayerVoteList($activityId, $serverGroupStr, $batchNo, $round, $maxRank = -1, $withscores = true){
        $centerPlaerVoteKey = tt_create_rkey(array(self::CENETR_ACTIVITY_POKER_PLAYER_VOTE_LIST, $activityId, $serverGroupStr, $batchNo, $round));
        $voteList = $this->crossRedis->zRevRange($centerPlaerVoteKey, 0, $maxRank, $withscores);
        return $voteList;
    }

    //跨服单轮卡牌票数
    //center:activity_poker_card_vote_list:670:1|2|3|4|5|6|0:20250220:7
    public function getCenterPokerRoundCardList($activityId, $serverGroupStr, $batchNo ,$round, $maxRank = -1, $withscores = true){
        $centerCardNumKey = tt_create_rkey(array(self::CENETR_ACTIVITY_POKER_CARD_VOTE_LIST, $activityId, $serverGroupStr, $batchNo, $round));
        $cardNumList = $this->crossRedis->zRevRange($centerCardNumKey, 0, $maxRank, $withscores);
        return $cardNumList;
    }

    //设置跨服单轮广播
    public function addCenterActivityPokerNotice($activityId, $batchNo , $serverGroupStr, $round, $userName, $cardName, $num) {
        $key = tt_create_rkey(array(self::CENTER_ACTIVITY_POKER_ROUND_NOTICE, $activityId, $batchNo , $round, $serverGroupStr));
        $value = implode(",", array($userName, $cardName, $num));
        $this->crossRedis->lPush($key, $value);
        $this->crossRedis->lTrim($key, 0, 9); // 保留10条
        $this->crossRedis->expire($key, 86400 * 5);
    }

    //获得跨服单轮广播
    public function getCenterActivityPokerNotice($activityId, $batchNo, $serverGroupStr, $round) {
        $key = tt_create_rkey(array(self::CENTER_ACTIVITY_POKER_ROUND_NOTICE, $activityId, $batchNo, $round, $serverGroupStr));
        return $this->crossRedis->lRange($key, 0, -1);
    }

    //海选球员被刷新次数++
    //权重 = 全服最大刷新次数 - 当前卡牌刷新次数
    public function addAuditionMemberFresh($activityId, $batchNo , $round,  $serverGroupStr, $cardId, $addNum, $expireSeconds){
        $key = tt_create_rkey(array(self::CENTER_ACTIVITY_POKER_ROUND_FRESH, $activityId, $batchNo, $round, $serverGroupStr));
        $this->crossRedis->zIncrBy($key, $addNum, $cardId);
        if($expireSeconds > 0){
            $this->crossRedis->expire($key, $expireSeconds);
        }
    }

    //获取海选球员被刷新次数
    public function getAuditionMemberFresh($activityId, $batchNo, $round, $serverGroupStr){
        $key = tt_create_rkey(array(self::CENTER_ACTIVITY_POKER_ROUND_FRESH, $activityId, $batchNo,  $round, $serverGroupStr));
        return $this->crossRedis->zRevRange($key, 0 , -1, true);
    }

    /**
     * 获得玩家上一次免费投票时间
     * @return int
     */
    public function getCachePokerLastVote($activityId, $round, $playerId) {
        $key = tt_create_rkey(array(self::ACTIVITY_POKER_FREE_TIME, $activityId, $round));
        return (int)$this->redis->hGet($key, $playerId);
    }

    /**
     * 设置玩家免费投票时间
     * @param int $expireSeconds 秒
     * @param int $time
     */
    public function setCachePokerLastVote($activityId, $round, $playerId, $freeTime, $expireSeconds) {
        $key = tt_create_rkey(array(self::ACTIVITY_POKER_FREE_TIME, $activityId, $round));
        $this->redis->hSet($key, $playerId, $freeTime);
        if($expireSeconds > 0){
            $this->redis->expire($key, $expireSeconds);
        }
    }

    //结算单个服的扑克牌单轮排行
    public function triggerFinishActivityPokerRound($activityId, $pokerRound, $serverId){
        $data = array(
            'activity_id' => $activityId,
            'poker_round' =>$pokerRound,
            'server_id' => $serverId,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $activityId, 'finishActivityPokerRound', $data);
    }

    //玩家扑克牌活动收集卡牌列表++
    public function addCollectCard($playerId, $activityId, $batchNo, $cardId, $num, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_POKER_COLLECT_CARD, $playerId, $activityId, $batchNo));
        $this->solidRedis->zIncrBy($key, $num, $cardId);
        if($expireTime > 0){
            $this->solidRedis->expireAt($key, $expireTime);
        }
    }

    //获取玩家扑克牌活动收集卡牌
    public function getCollectCardList($playerId, $activityId, $batchNo){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_POKER_COLLECT_CARD, $playerId, $activityId, $batchNo));
        $result = $this->solidRedis->zRange($key, 0, -1, true);
        return $result;
    }

    //保存扑克牌最终当选卡牌信息
    //center:activity_poker_suit_info:670:20250220:1|2|3|4|5|6|0
    public function setPokerSutiInfo($activityId, $batchNo, $serverGroupStr, $suitStr, $cardId , $expireSeconds){
        $key = tt_create_rkey(array(self::CENTER_ACTIVITY_POKER_SUIT_INFO, $activityId, $batchNo, $serverGroupStr));
        $this->crossRedis->hSet($key, $suitStr, $cardId);
        if($expireSeconds > 0){
            $this->crossRedis->expire($key, $expireSeconds);
        }
    }

    //获取扑克牌最终当选卡牌信息
    public function getPokerSutiInfo($activityId, $batchNo, $serverGroupStr){
        $key = tt_create_rkey(array(self::CENTER_ACTIVITY_POKER_SUIT_INFO, $activityId, $batchNo, $serverGroupStr));
        $result = $this->crossRedis->hGetAll($key);
        return $result;
    }

    //单轮单服结算时间
    public function getPokerRoundFinishServer($activityId, $round, $serverId){
        $key = tt_create_rkey(array(self::ACTIVITY_POKER_ROUND_FINISH_SERVER, $activityId, $round));
        $finishTime = (int)$this->solidRedis->hGet($key, $serverId);
        return $finishTime;
    }

    //保存单轮单服结算时间
    public function setPokerRoundFinishServer($activityId, $round, $serverId, $finishTime, $expireSeconds){
        $key = tt_create_rkey(array(self::ACTIVITY_POKER_ROUND_FINISH_SERVER, $activityId, $round));
        $this->solidRedis->hSet($key, $serverId, $finishTime);
        if($expireSeconds > 0){
            $this->solidRedis->expire($key, $expireSeconds);
        }
    }

    /**
     * 保存玩家跨服信息
     * @param $centerPlayerIdStr
     * @param $data
     */
    public function setCenterPlayerInfo($centerPlayerIdStr, $data, $expireTime) {
        $key = tt_create_rkey([self::CENTER_PLAYER_TABLE, $centerPlayerIdStr]);
        $this->crossRedis->hMSet($key, $data);
        $this->crossRedis->expire($key, $expireTime);
    }

    /**
     * 获取跨服玩家信息
     * @param $centerPlayerIdStr
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getCenterPlayerInfo($centerPlayerIdStr, array $fields = []) {
        $key = tt_create_rkey([self::CENTER_PLAYER_TABLE, $centerPlayerIdStr]);
        if(!empty($fields)) {
            $result =  $this->crossRedis->hMGet($key, $fields);
        }else{
            $result = $this->crossRedis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc 修复教练扑克牌趣味收集
     * @param $playerId
     * @param $activityId
     */
    public function triggerRepairPlayerCoachPokerCollect($playerId, $activityId){
        $data = array(
            'player_id'   => $playerId,
            'activity_id' => $activityId,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'repairPlayerCoachPokerCollect', $data);
    }
}
