<?php
class Model_Reload_ActivityPoker extends Model_Reload_Base {

    /**
     * 登录加载(缓存延期)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $pokerActivitys = $this->getPokerActivity();
        if(!empty($pokerActivitys)){
            foreach ($pokerActivitys as $activityId =>$roundList){
                $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $activityId);
                $activityInfo['batch_no'] = date('Ymd', $activityInfo['start_time']);
                $serverGroupStr = M('User_Activity')->getActivityServerGroupId($activityInfo['server_group_ids'], $this->serverId);

                //玩家活动key
                $playerActivityKey = tt_create_rkey(array(Model_Redis_ActivityPoker::PLAYER_ACTIVITY_POKER, $playerId, $activityId));
                $playerActivity = $this->redis->hGetAll($playerActivityKey);
                if(!empty($playerActivity)){
                    $this->redis->expireAt($playerActivityKey, $expireTime);
                }

                //玩家活动收集卡牌key
                $playerActivityCollectKey = tt_create_rkey(array(Model_Redis_ActivityPoker::PLAYER_ACTIVITY_POKER_COLLECT_CARD, $playerId, $activityId, $activityInfo['batch_no']));
                $playerActivityCollect = $this->solidRedis->zCard($playerActivityCollectKey);
                if($playerActivityCollect > 0){
                    $this->solidRedis->expireAt($playerActivityCollectKey, $activityInfo['reward_end_time'] + 86400 * 7);
                }
                $this->commitMulti();

                foreach ($roundList as $pokerRound){
                    $playerPokerRoundKey = tt_create_rkey(array(Model_Redis_ActivityPoker::PLAYER_ACTIVITY_POKER_ROUND, $playerId, $activityId, $pokerRound));
                    $num = (int)$this->redis->hGet($playerPokerRoundKey, 'num');
                    //玩家投票数量 > 0
                    if($num > 0){
                        $this->redis->expireAt($playerPokerRoundKey, $expireTime);
                    }
                    $roundCards = Redis('ActivityPoker')->getCenterPokerRoundCardList($activityId, $serverGroupStr, $activityInfo['batch_no'] ,$pokerRound);
                    if(!empty($roundCards)){
                        foreach ($roundCards as $cardId =>$cardScore){
                            $playerPokerRoundCardKey = tt_create_rkey(array(Model_Redis_ActivityPoker::PLAYER_ACTIVITY_POKER_ROUND_VOTE, $playerId, $activityId, $pokerRound, $cardId));
                            $num = (int)$this->redis->hGet($playerPokerRoundCardKey, 'num');
                            //玩家投票数量 > 0
                            if($num > 0){
                                $this->redis->expireAt($playerPokerRoundCardKey, $expireTime);
                            }
                        }
                    }
                    $this->commitMulti();
                }
            }
            $this->commitMulti();
        }
    }

    /**
     * 获取活动信息
     * @return mixed|null
     * @throws Exception
     */
    private function getPokerActivity(){
        $pokerActivitys = $this->getData('poker_activity_ids');
        if(empty($pokerActivitys)){
            $pokerActivitys = array();
            $pokerActivityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_POKER);
            if(!empty($pokerActivityList)){
                foreach ($pokerActivityList as $info){
                    $pokerActivitys[$info['id']] = Static_Data::getActivityPokerRoundList($info['id']);
                }
            }
            $this->setData('poker_activity_ids', $pokerActivitys);
        }
        return $pokerActivitys;
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime){
        $pokerActivitys = $this->getPokerActivity();
        if($pokerActivitys){
            $activityIds = array_keys($pokerActivitys);
            $activityIdStr = implode(',', $activityIds);
            $playerActivityList = Dao("Game_Player")->querySql("SELECT *  FROM `player_activity_poker` WHERE player_id = $playerId  AND activity_id IN ( $activityIdStr )");
            if (!empty($playerActivityList)) {
                foreach ($playerActivityList as $playerActivity) {
                    $savePlayerActivity = $playerActivity;
                    unset($savePlayerActivity['id']);
                    Redis('ActivityPoker')->setPlayerActivityPoker($playerId, $playerActivity['activity_id'], $savePlayerActivity, $expireTime);
                }
            }
            $this->commitMulti();
            
            $playerActivityRoundList = Dao("Game_Player")->querySql("SELECT *  FROM `player_activity_poker_round` WHERE player_id = $playerId  AND activity_id IN ( $activityIdStr )");
            if (!empty($playerActivityRoundList)) {
                foreach ($playerActivityRoundList as $info) {
                    $saveInfo = $info;
                    unset($saveInfo['id']);
                    Redis('ActivityPoker')->setPlayerActivityPokerRound($playerId, $info['activity_id'], $info['round'], $saveInfo, $expireTime);
                }
            }
            $this->commitMulti();

            $playerActivityRoundCardList = Dao("Game_Player")->querySql("SELECT *  FROM `player_activity_poker_round_vote` WHERE player_id = $playerId  AND activity_id IN ( $activityIdStr )");
            if (!empty($playerActivityRoundCardList)) {
                foreach ($playerActivityRoundCardList as $roundCard) {
                    $saveRoundCard = $roundCard;
                    unset($saveRoundCard['id']);
                    Redis('ActivityPoker')->setPlayerActivityPokerRoundCard($playerId, $roundCard['activity_id'], $roundCard['round'], $roundCard['card_id'], $saveRoundCard, $expireTime);
                }
            }
            $this->commitMulti();
        }
    }
}
