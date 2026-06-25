<?php
//消耗资源获得积分排名活动
class Model_User_ActivityCrossResourceScore extends Model_User_Base{

    private $redis;

    private $bigServerId;

    private $crossRedis = null;


    public function __construct(){
        parent::__construct();
        $this->redis = Redis('ActivityResourceScore');
        $this->bigServerId = C('CENTER_CONFIG.server_id');
    }

    /**
     * 是否为真正跨服（与 Model_User_ActivityResourceScore 一致）
     * 单服为 "0|serverId"，含 | 但不是跨服；旧逻辑用 strpos('|') 会把单服误判进 center。
     *
     * @param string $groupServerId
     * @return bool
     */
    private function _isCrossServer($groupServerId) {
        $parts = explode('|', (string) $groupServerId);
        return isset($parts[0]) && (int) $parts[0] !== 0;
    }

    /**
     * 根据 groupServerId 获取排行榜 Redis（仅 group 首段≠0 走 center）
     * @param string $groupServerId
     * @return Model_Redis_ActivityResourceScore|Model_Redis_ActivityCrossResourceScore
     */
    private function _getRankRedis($groupServerId) {
        if ($this->_isCrossServer($groupServerId)) {
            if (!$this->crossRedis) {
                $this->crossRedis = Redis('ActivityCrossResourceScore');
            }
            return $this->crossRedis;
        }
        return $this->redis;
    }

    /**
     * 获取跨服玩家信息
     * @param $playerIdStr
     * @return mixed
     */
    public function getPlayerInfo($playerIdStr,  $fillEmpty = 0){
        $playerInfo = Redis('Nation')->getCenterPlayerInfo($playerIdStr);
        //补充已过期的跨服玩家信息
        if(empty($playerInfo) && !empty($fillEmpty)){
            list($emptyBigSId, $emptySId, $emptyUId) = explode(":", $playerIdStr);
            //是本服玩家
            if(!empty($emptyBigSId) && $emptyBigSId == $this->bigServerId){
                $playerInfo = M('User_Player')->showBasePlayerInfo($emptyUId);
                Redis('Nation')->setCenterPlayerInfo($playerIdStr, $playerInfo);
            }
        }
        return $playerInfo;
    }


    /**
     * 首页
     * @param $activityId
     * @param int $round
     * @return array
     * @throws Exception
     */
    public function resScoreIndex($activityId, $pageCount, $lastIndexRank = 0){
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_CONSUME_RESOURCE_SCORE){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $activityInfo['batch_no'] = date("Ymd", $activityInfo['start_time']);
        M("User_Activity")->checkValidServerActivity($activityInfo);
        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_ACTIVITY_RESOURCE_SCORE, $activityId);
        if(empty($staticRankRewardList) ) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $scoreLimits = array();
        $maxRank = $rankMinScore = 0;
        foreach ($staticRankRewardList as $rankReward) {
            $message = Static_Data::getMessageById($rankReward['message_id']);
            $rewardDetail = Static_Data::getRewardDetailInfo($message['reward_detail_id']);
            if($rankReward['max_rank'] > $maxRank) {
                $maxRank = $rankReward['max_rank'];
            }
            if(!$rankMinScore || $rankReward['limit_num'] < $rankMinScore){
                $rankMinScore = $rankReward['limit_num'];
            }
            for($i = $rankReward['min_rank']; $i <= $rankReward['max_rank']; $i++) {
                $rankRewardList[$i] = ['rewards' => $rewardDetail, 'message_id'=>$rankReward['message_id']];
                if(empty($scoreLimits[$i]) && !empty($rankReward['limit_num'])) {
                    $scoreLimits[$i] = $rankReward['limit_num'];
                }
            }
        }
        if(empty($maxRank)){
            E(Constant_Status::CONFIG_ERROR);
        }
        //跨服数据++
        $groupServerId = M('User_Activity')->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);
        $backupList = $rankList = $this->_getRankRedis($groupServerId)->getActivityResourceScoreList($activityId, $groupServerId, $activityInfo['batch_no'],0, $maxRank -1, true);
        $list = $rankPlayerList = $playerRankList = [];
        $playerRank = 0;
        $isLastPage = 1;
        $lastRank = 0;
        $mycenterStr = tt_create_rkey(array($this->bigServerId, $this->serverId, $this->uid));
        foreach ($rankRewardList as $rank => $rankReward) {
            $intScore = $scoreLimits[$rank] ;
            $minScore = $scoreLimits[$rank];
            $currentScore = $rankList ? (int)current($rankList) : 0;
            if($currentScore >= $minScore) {
                foreach ($rankList as $playerStr => $score) {
                    $playerRankList[$playerStr] = $rank;
                    $rankPlayerList[$rank] = $playerStr;
                    if($playerStr == $mycenterStr){
                        $playerRank = $rank;
                    }
                    unset($rankList[$playerStr]);
                    break;
                }
            }

            if($rank <= $lastIndexRank){
                continue;
            }

            if(count($list) < $pageCount){
                $listTmp = [
                    'score' => $intScore,
                    'rank' => $rank,
                ];
                //第一页 展示奖励数量
                if(!$lastIndexRank){
                    $listTmp['reward_info'] = tt_get_view_rewards($rankReward['rewards']['awards']);
                }
                $lastRank = $rank;
                $list[] = $listTmp;
            }else{
                $isLastPage = 0;
            }
        }
        foreach ($list as &$item) {
            $itemPlayerInfo = [];
            if (!empty($rankPlayerList[$item['rank']])) {
                $playerIdStr = $rankPlayerList[$item['rank']];
                list($playerBigServerId, $playerServerId, $playerId) = explode(":", $playerIdStr);
                //玩家信息列表
                //$playerActivity = $this->redis->getPlayerActivityResScore($playerId, $activityId, $activityInfo['batch_no']);
                $itemPlayerInfo =M('User_Fight')->showPlayerInfo($playerId, Model_User_Lineup::LINEUP_TYPE_SEASON); //$this->getPlayerInfo($playerIdStr, 1);//
                $itemPlayerInfo['rank'] = $item['rank'];
                $itemPlayerInfo['is_self'] = 0;
               // $itemPlayerScore = !empty($backupList[$playerId])?(int)$backupList[$playerId]:0;
//                //玩家数据过期，取排行榜数据
//                if(empty($itemPlayerScore)){
//                    $itemPlayerScore = !empty($backupList[$playerId])?(int)$backupList[$playerId]:0;
//                }
                $itemPlayerInfo['activity_score'] = !empty($backupList[$playerIdStr])?(int)$backupList[$playerIdStr]:0;
                //$itemPlayerInfo['activity_score_time'] = 0;
                if($playerIdStr == $mycenterStr){
                    $playerRank = $item['rank'];
                    $itemPlayerInfo['is_self'] = 1;
                }
            }
            $item['player_info'] = $itemPlayerInfo;
        }
        $myActivity = $this->redis->getPlayerActivityResScore($this->uid, $activityId, $activityInfo['batch_no']);
        $showActivity = array();
        foreach (array('id','start_time','end_time','title','type', 'content') as $field){
            $showActivity[$field] = $activityInfo[$field];
        }
        $argList = !empty($activityInfo['arg'])?json_decode($activityInfo['arg'], true):array();
        $scoreList = array();
        $detailList = Static_Data::getActivityDetailList($activityId);
        foreach ($detailList as $value){
            $activityDetailRow = Static_Data::getServerActivityDetailInfo($this->serverId, $value['id']);
            if($activityDetailRow['cond_type'] == Constant_Param::ACTIVITY_ITEM_COST_TIMES || $activityDetailRow['cond_type'] == Constant_Param::ACTIVITY_ITEM_ADD_TIMES){
                //消耗 || 获得 道具
                $itemInfo = Static_Data::getItemInfo($activityDetailRow['cond_refer']);
                $scoreList[] = array(
                    'cond_type'=>$activityDetailRow['cond_type'],
                    'type'=>Constant_Param::AWARD_TYPE_ITEM,
                    'info'=>array('name'=>$itemInfo['name']),
                    'num'=>$activityDetailRow['cond_num'],
                    'score'=>$activityDetailRow['score'],
                    //通用达人统一描述
                    'desc'=>$activityDetailRow['description'],
                );
            }else if($activityDetailRow['cond_type'] == Constant_Param::ACTIVITY_RESOURCE_COST || $activityDetailRow['cond_type'] == Constant_Param::ACTIVITY_RESOURCE_OBTAIN ){
                //消耗 || 获得 资源
                $resInfo = Static_Data::getResourceDes($activityDetailRow['cond_refer']);
                $scoreList[] = array(
                    'cond_type'=>$activityDetailRow['cond_type'],
                    'type'=>$activityDetailRow['cond_refer'],
                    'info'=>array('name'=>$resInfo['name']),
                    'num'=>$activityDetailRow['cond_num'],
                    'score'=>$activityDetailRow['score'],
                    //通用达人统一描述
                    'desc'=>$activityDetailRow['description'],
                );
            }else{
                //其他
                $scoreList[] = array(
                    'cond_type'=>$activityDetailRow['cond_type'],
                    'type'=>$activityDetailRow['cond_refer'],
                    'info'=>array('name'=>$activityDetailRow['description']),
                    'num'=>$activityDetailRow['cond_num'],
                    'score'=>$activityDetailRow['score'],
                    //通用达人统一描述
                    'desc'=>$activityDetailRow['description'],
                );
            }
        }
        $result = array(
            'activity_info'=>$showActivity,
            'min_score'=>$rankMinScore,
            'rank_list'=>$list,
            'last_index_id'=>$lastRank,
            'is_last_page'=>$isLastPage,
            'rank_num'=>$maxRank,
            'score_list'=>$scoreList,
            'my'=>array(
                'activity_score'=>!empty($myActivity['score'])?$myActivity['score']:0,
                'rank'=>$playerRank,
                'player_info'=> M('User_Fight')->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON),
            ),
            'gift_activity_id'=>!empty($argList['gift_activity_id'])?$argList['gift_activity_id']:0,
            'gift_type'=>!empty($argList['gift_type'])?$argList['gift_type']:0,
            'passport'=>!empty($argList['passport'])?$argList['passport']:0,
            //通用活动
            'is_common'=>!empty($argList['is_common'])?$argList['is_common']:0,
        );
        //第一页
        if(!$lastIndexRank){
            $result['achieve_flag'] = $this->resScoreAchievement($activityId, 1);
            M('User_Activity')->getGiftTimeLimitArg($activityInfo, $result);
            //获取通行证活动
            if(!empty($result['passport'])) {
                $list = Static_Data::getActivitySubList($activityId);
                $result['sub_activity_list'] = $list;
            }
        }
        return $result;
    }

    /**
     * 奖励预览
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function resScoreRewardList($activityId){
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_CONSUME_RESOURCE_SCORE){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_ACTIVITY_RESOURCE_SCORE, $activityId);
        if(empty($staticRankRewardList) ) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $list = array();
        foreach ($staticRankRewardList as $rankReward) {
            $message = Static_Data::getMessageById($rankReward['message_id']);
            $rewardDetail = Static_Data::getRewardDetailInfo($message['reward_detail_id']);
            $list[] = array(
                'min_rank'=>$rankReward['min_rank'],
                'max_rank'=>$rankReward['max_rank'],
                'limit_num'=>$rankReward['limit_num'],
                'reward_info'=>tt_get_view_rewards($rewardDetail['awards'])
            );
        }
        $result = array(
            'list'=>$list
        );
        return $result;
    }

    /**
     * 玩家资源消耗进度 && 积分++
     * @param $activityDetailId
     * @param $amount
     * @param $time
     * @return bool
     * @throws Exception
     */
    public function queueAddActivityResourceScore($activityDetailId, $amount, $time){
        $activityDetailRow = Static_Data::getServerActivityDetailInfo($this->serverId, $activityDetailId);
        if(empty($activityDetailRow) || empty($activityDetailRow['state'])){
            return false;
        }
        $activityDetailRow['batch_no'] = date("Ymd", $activityDetailRow['start_time']);
        $addScore = $activityDetailRow['score'] * $amount;
        $this->redis->hincrPlayerActivityResScore($this->uid, $activityDetailRow['activity_id'], $activityDetailRow['batch_no'], $addScore);
        $playerActivity = $this->redis->getPlayerActivityResScore($this->uid, $activityDetailRow['activity_id'], $activityDetailRow['batch_no'], array('amount_list', 'score'));
        if(!isset($playerActivity['amount_list'][$activityDetailRow['id']])){
            $playerActivity['amount_list'][$activityDetailRow['id']] = 0;
        }
        //单个类型数量++
        $playerActivity['amount_list'][$activityDetailRow['id']] += $amount;
        $this->redis->setPlayerActivityResScore($this->uid, $activityDetailRow['activity_id'], $activityDetailRow['batch_no'], array('amount_list'=> json_encode($playerActivity['amount_list']), 'score_time'=>$time), $this->playerExpireTime);
        $activityExpireTime = $activityDetailRow['reward_end_time'] + 86400 * 7;
        $oldScore = !empty($playerActivity['score'])?$playerActivity['score']:0;
        $sortTime = tt_rank_decimal($time);
        $newScore = $oldScore + $addScore + $sortTime;
        //跨服数据++
        $groupServerId = M('User_Activity')->getActivityServerGroupId($activityDetailRow['server_group_ids'], $this->serverId);
        $playerIdStr = tt_create_rkey(array($this->bigServerId, $this->serverId, $this->uid));
        $this->_getRankRedis($groupServerId)->addActivityResourceScore($playerIdStr, $newScore, $activityDetailRow['activity_id'], $groupServerId, $activityDetailRow['batch_no'], $activityExpireTime);
        //活动红点重置
        M('User_Activity')->triggerFlag($activityDetailRow['activity_type'], $activityDetailRow['activity_id'], $activityDetailRow['activity_pid'], $activityDetailRow['activity_group']);
        Redis()->commitMulti();
    }

    /**
     * 积分成就列表
     * @param $activityId
     * @param int $flag
     * @return array|int
     * @throws Exception
     */
    public function resScoreAchievement($activityId, $flag = 0){
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            if($flag){
                return 0;
            }
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_CONSUME_RESOURCE_SCORE){
            if($flag){
                return 0;
            }
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $activityInfo['batch_no'] = date("Ymd", $activityInfo['start_time']);
        $list = array();
        $achieveIdList = Static_Data::getResourceScoreAchievementList($activityId);
        $playerActivity = $this->redis->getPlayerActivityResScore($this->uid, $activityId, $activityInfo['batch_no'], array('achievement_reward', 'score'));
        $currScore = !empty($playerActivity['score'])?$playerActivity['score']:0;
        if($achieveIdList){
            foreach ($achieveIdList as $id){
                $info = Static_Data::getResourceScoreAchievement($id);
                if(empty($info['state']) || $info['activity_id'] != $activityId){
                    continue;
                }

                $rankReward = Static_Data::getRewardDetailInfo($info['reward_id']);
                $info['reward'] =  tt_get_view_rewards($rankReward['awards']);
                $info['reward_time'] = 0;
                if($currScore >= $info['score']){
                    $info['reward_time'] = !empty($playerActivity['achievement_reward'][$id])?$playerActivity['achievement_reward'][$id]:0;
                    if(empty($info['reward_time'])){
                        if($flag){
                            return 1;
                        }
                    }
                }
                unset($info['activity_id'], $info['state'], $info['reward_id']);
                $isReceive = !empty($info['reward_time'])?1:0;
                $sort = $isReceive. sprintf("%08d", $info['score']);
                $info['sort'] = intval($sort);
                $list[] = $info;
            }
        }
        if($flag){
            return 0;
        }
        //正序
        if($list){
            $list = tt_array_sort($list , 'sort' , "SORT_ASC");
        }
        $result = array(
            'list'=>$list,
            'activity_score'=>$currScore,
        );
        return $result;
    }

    /**
     * 成就领奖
     * @param $id
     * @return array
     * @throws Exception
     */
    public function rewardResScoreAchievement($id){
        $this->addLock();
        $info = Static_Data::getResourceScoreAchievement($id);
        if(empty($info['state']) || empty($info['score']) || empty($info['activity_id'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $info['activity_id']);
        if (empty($activityInfo['state'])) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if ($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_CONSUME_RESOURCE_SCORE) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $activityInfo['batch_no'] = date("Ymd", $activityInfo['start_time']);
        $playerActivity = $this->redis->getPlayerActivityResScore($this->uid, $info['activity_id'], $activityInfo['batch_no'], array('achievement_reward', 'score'));
        //已领取该奖励
        if(!empty($playerActivity['achievement_reward'][$id])){
            E(Constant_Status::ACTIVITY_REWARD_RECEIVED);
        }
        $currScore = !empty($playerActivity['score'])?$playerActivity['score']:0;
        if($currScore < $info['score']){
            E(Constant_Status::ACTIVITY_NOT_ENOUGH);
        }
        $exchange = array();
        $staticRewardDetail = Static_Data::getRewardDetailInfo($info['reward_id']);
        tt_reward_to_exchange($staticRewardDetail['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        $playerActivity['achievement_reward'][$id] = $currScore;
        $this->redis->setPlayerActivityResScore($this->uid, $info['activity_id'],$activityInfo['batch_no'],array('achievement_reward'=>json_encode($playerActivity['achievement_reward'])), $this->playerExpireTime);
        //活动红点重置
        M('User_Activity')->triggerFlag($activityInfo['type'], $activityInfo['id'], $activityInfo['pid'], $activityInfo['group']);
        $result = array(
            'exchange' => $exchangeResult,
        );
        return $result;
    }

    /**
     * 结算活动并发奖
     */
    public function cronFinishActivityResScore(){
        $openServerList = Static_Data::getOpenServerList();
        if(empty($openServerList)){
            return false;
        }
        $result = array();
        $nowTime = tt_time();
        foreach ($openServerList as $openServer){
            $serverId = $openServer['id'];
            $resSccoreActivityList = Static_Data::getTypeLastFinishActivity($serverId, Constant_Param::ACTIVITY_CONSUME_RESOURCE_SCORE);
            if(empty($resSccoreActivityList)){
                continue;
            }
            foreach ($resSccoreActivityList as $activityRow){
                $activityInfo = Static_Data::getServerActivityInfo($serverId, $activityRow['id']);
                if(empty($activityInfo['state']) || $activityInfo['type'] != Constant_Param::ACTIVITY_CONSUME_RESOURCE_SCORE){
                    continue;
                }
                //活动未结束
                if($nowTime < $activityInfo['end_time']){
                    continue;
                }
                //结束超3天不再结算
                if($nowTime > $activityInfo['end_time'] + 86400 * 3){
                    continue;
                }
                $this->redis->triggerFinishActivityResScore($activityInfo['id'], $serverId);
                $result[$activityRow['id']][$serverId] = $serverId;
                Redis()->commitMulti();
            }
        }
        return $result;
    }

    /**
     * 结算资源消耗积分排行榜活动
     * @param $activityId
     * @param $serverId
     * @return bool
     * @throws Exception
     */
    public function queueFinishActivityResScore($activityId, $serverId){
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($serverId, $activityId);
        if(empty($activityInfo['state']) || $activityInfo['type'] != Constant_Param::ACTIVITY_CONSUME_RESOURCE_SCORE){
            return false;
        }

        //根据活动server_group_ids区分是否跨服
        if($nowTime < $activityInfo['end_time']){
            return false;
        }
        if($nowTime > $activityInfo['end_time'] + 86400 * 7){
            return false;
        }
        $activityInfo['batch_no'] = date("Ymd", $activityInfo['start_time']);
        $staticRankRewardList = Static_Data::getRankRewardList(Constant_Param::RANK_REWARD_TYPE_ACTIVITY_RESOURCE_SCORE, $activityId);
        if(empty($staticRankRewardList) ) {
            return false;
        }
        $scoreLimits = array();
        $maxRank = 0;
        foreach ($staticRankRewardList as $rankReward) {
            $message = Static_Data::getMessageById($rankReward['message_id']);
            $rewardDetail = Static_Data::getRewardDetailInfo($message['reward_detail_id']);
            if($rankReward['max_rank'] > $maxRank) {
                $maxRank = $rankReward['max_rank'];
            }
            for($i = $rankReward['min_rank']; $i <= $rankReward['max_rank']; $i++) {
                $rankRewardList[$i] = ['rewards' => $rewardDetail, 'message_id'=>$rankReward['message_id']];
                if(empty($scoreLimits[$i]) && !empty($rankReward['limit_num'])) {
                    $scoreLimits[$i] = $rankReward['limit_num'];
                }
            }
        }
        if(empty($maxRank) || empty($rankRewardList)){
            return false;
        }
        //跨服数据++
        $groupServerId = M('User_Activity')->getActivityServerGroupId($activityInfo['server_group_ids'], $serverId);
        $rankList = $this->_getRankRedis($groupServerId)->getActivityResourceScoreList($activityId, $groupServerId, $activityInfo['batch_no'],  0, $maxRank -1, true);
        if(empty($rankList)){
            return false;
        }
        $list = $rankPlayerList = $playerRankList = [];
        foreach ($rankRewardList as $rank => $rankReward) {
            $intScore = $scoreLimits[$rank] ;
            $minScore = $scoreLimits[$rank];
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
        }
        if(empty($playerRankList) || empty($rankPlayerList)){
            return false;
        }
        $lockKey = tt_create_rkey(array('CRON_FINISH_ACTIVITY_CONSUME_RES_SCORE_LOCK', $activityId, $serverId));
        $lockRes = $this->addLock($lockKey,  86400 * 8, false);
        if(!$lockRes){
            return false;
        }
        $bigServerId = C('CENTER_CONFIG.server_id');
        foreach ($rankPlayerList as $finalRank=>$rankUidStr){
            Redis()->clear();
            list($userBigServerId, $userServerId, $rankUid) = explode(":", $rankUidStr);
            if($userBigServerId != $bigServerId){
                continue;
            }
            //只结算本小区玩家
            if($userServerId != $serverId){
                continue;
            }
            //玩家信息列表
            $playerActivity = $this->redis->getPlayerActivityResScore($rankUid, $activityId, $activityInfo['batch_no']);
            if(!empty($playerActivity['finish_time']) || !empty($playerActivity['finish_rank'])){
                continue;
            }
            if(empty($playerActivity['score']) || empty($scoreLimits[$finalRank]) || $playerActivity['score'] < $scoreLimits[$finalRank]){
                continue;
            }
            if(empty($playerRankList[$rankUid]) || $playerRankList[$rankUid] != $finalRank){
                continue;
            }
            if(!empty($rankRewardList[$finalRank]['message_id'])){
                $this->setPlayerId($rankUid);
                $message = Static_Data::getMessageById($rankRewardList[$finalRank]['message_id']);
                M('User_Message')->createPlayerMessage($message, array($finalRank));
                //结算时间
                $this->redis->setPlayerActivityResScore($rankUid, $activityId, $activityInfo['batch_no'], array('finish_time'=>$nowTime, 'finish_rank'=>$finalRank), $this->playerExpireTime);
                Redis()->commitMulti();
            }
        }
        return true;
    }

    /**
     * @desc 本服进度
     * @param $activityId
     * @return array
     * @throws Exception
     */
    public function serverProgress($activityId, $flag = 0){
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
        if(empty($activityInfo['state'])){
            if($flag){
                return 0;
            }
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_CONSUME_RESOURCE_SCORE){
            if($flag){
                return 0;
            }
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);

        //跨服数据++
        $groupServerId = M('User_Activity')->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);
        $allList = $this->_getRankRedis($groupServerId)->getActivityResourceScoreList($activityId, $groupServerId, $activityInfo['batch_no'],0, -1, true);
        //全服积分
        $serverScore = 0;
        if (!empty($allList)){
            foreach ($allList as $value){
                $serverScore += intval($value);
            }
        }
        $detailList = Static_Data::activityAchievementProgressList($activityId);
        if(empty($detailList)){
            if($flag){
                return 0;
            }
            E(Constant_Status::CONFIG_ERROR);
        }
        $detailList = current($detailList);
        $allCount = count($detailList);
        $nextScore = $index = 0;
        $playerActivity = $this->redis->getPlayerActivityResScore($this->uid, $activityId, $activityInfo['batch_no'], array('server_reward', 'score'));

        $progressList = array();
        foreach ($detailList as $id){
            $index ++;
            $detailInfo = Static_Data::activityAchievementProgressById($id);
            if(empty($detailInfo['state'])){
                continue;
            }
            $detailInfo['reward_time'] = !empty($playerActivity['server_reward'][$id])?$playerActivity['server_reward'][$id]:0;
            if($serverScore >= $detailInfo['need_num'] && empty($detailInfo['reward_time']) && $flag){
                return 1;
            }
            if(empty($nextScore) && ($serverScore < $detailInfo['need_num'] || $index >= $allCount)){
                $nextScore = $detailInfo['need_num'];
            }
            $rewardDetail = Static_Data::getRewardDetailInfo($detailInfo['reward_detail_id']);
            $detailInfo['reward_list'] = tt_get_view_rewards($rewardDetail['awards']);
            unset($detailInfo['reward_detail_id'],$detailInfo['sort'],$detailInfo['state']);
            $progressList[] = $detailInfo;
        }

        if($flag){
            return 0;
        }
        $result = array(
            'list'=>$progressList,
            'server_num'=>$serverScore,
            'next_num'=>$nextScore,
            //个人积分奖励红点
            'score_flag'=>$this->resScoreAchievement($activityId, 1),
            'my'=>array(
                'num'=>!empty($playerActivity['score'])?$playerActivity['score']:0,
            ),
        );
        return $result;
    }

    /**
     * 本服进度领奖
     * @param $id
     * @return array
     * @throws Exception
     */
    public function rewardserverProgress($id){
        $this->addLock();
        $info = Static_Data::activityAchievementProgressById($id);
        if(empty($info['state']) || empty($info['need_num']) || empty($info['activity_id'])){
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $info['activity_id']);
        if (empty($activityInfo['state'])) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $activityId = $info['activity_id'];
        if ($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_CONSUME_RESOURCE_SCORE) {
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $activityInfo['batch_no'] = date("Ymd", $activityInfo['start_time']);
        $playerActivity = $this->redis->getPlayerActivityResScore($this->uid, $info['activity_id'], $activityInfo['batch_no'], array('server_reward', 'score'));
        //已领取该奖励
        if(!empty($playerActivity['server_reward'][$id])){
            E(Constant_Status::ACTIVITY_REWARD_RECEIVED);
        }
        //跨服数据++
        $groupServerId = M('User_Activity')->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);
        $allList = $this->_getRankRedis($groupServerId)->getActivityResourceScoreList($activityId, $groupServerId, $activityInfo['batch_no'],0, -1, true);
        //全服积分
        $serverScore = 0;
        if (!empty($allList)){
            foreach ($allList as $value){
                $serverScore += intval($value);
            }
        }

        if(empty($serverScore) || $serverScore < $info['need_num']){
            E(Constant_Status::ACTIVITY_NOT_ENOUGH);
        }
        $exchange = array();
        $staticRewardDetail = Static_Data::getRewardDetailInfo($info['reward_detail_id']);
        tt_reward_to_exchange($staticRewardDetail['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        $playerActivity['server_reward'][$id] = $id;
        $this->redis->setPlayerActivityResScore($this->uid, $info['activity_id'], $activityInfo['batch_no'], array('server_reward'=>json_encode($playerActivity['server_reward'])), $this->playerExpireTime);
        //活动红点重置
        M('User_Activity')->triggerFlag($activityInfo['type'], $activityInfo['id'], $activityInfo['pid'], $activityInfo['group']);
        $result = array(
            'exchange' => $exchangeResult,
        );
        return $result;
    }
}
