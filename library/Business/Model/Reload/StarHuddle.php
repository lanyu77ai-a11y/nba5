<?php
class Model_Reload_StarHuddle extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        /** @var Model_Redis_StarHuddle $redisStarHuddle */
        $redisStarHuddle = Redis('StarHuddle');

        $batchNo = tt_monday_date_format();

        //玩家球星抱团表
        $key = tt_create_rkey(array(Model_Redis_StarHuddle::PLAYER_STAR_HUDDLE_KEY, $playerId, $batchNo));
        $this->redis->expireAt($key, $expireTime);

        //获取玩家球星抱团信息
        $playerStarHuddleInfo = $redisStarHuddle->getPlayerStarHuddleInfo($playerId, $batchNo);


        //获取球星抱团成就列表
        $taskList = Static_Data::getStarHuddleTaskList();
        if (!empty($taskList)){
            foreach ($taskList as $taskRow){
                $key = tt_create_rkey(array(Model_Redis_StarHuddle::PLAYER_STAR_HUDDLE_TASK_KEY, $playerId, $batchNo, $taskRow['id']));
                $this->redis->expireAt($key, $expireTime);
            }
        }

        if (!empty($playerStarHuddleInfo['open_no'])){
            //获取球星抱团积分奖励列表
            $scoreRewardList = Static_Data::getStarHuddleScoreRewardList();
            if (!empty($scoreRewardList)){
                foreach ($scoreRewardList as $scoreRewardRow){
                    //玩家球星抱团积分奖励表
                    $key = tt_create_rkey(array(Model_Redis_StarHuddle::PLAYER_STAR_HUDDLE_SCORE_REWARD_KEY, $playerId, $batchNo, $playerStarHuddleInfo['open_no'], $scoreRewardRow['id']));
                    $this->redis->expireAt($key, $expireTime);
                }
            }
        }

        $this->commitMulti();
    }

    /**
     * 从数据库重新加载玩家武将数据至redis
     * @param $playerId
     * @param $expireTime
     * @return bool
     * @throws Exception
     */
    public function reload($playerId, $expireTime){
        /** @var Model_Redis_StarHuddle $redisStarHuddle */
        $redisStarHuddle = Redis('StarHuddle');

        $batchNo = tt_monday_date_format();

        //玩家球星抱团表
        $playerStarHuddleList = Dao("Game_PlayerStarHuddle")->query('player_id = ? AND batch_no = ?', array($playerId, $batchNo));
        if (!empty($playerStarHuddleList)) {
            foreach ($playerStarHuddleList as $info) {
                $saveInfo = $info;
                unset($saveInfo['id']);
                $redisStarHuddle->reloadPlayerStarHuddleInfo($playerId, $info['batch_no'], $saveInfo, $expireTime);

                if (!empty($info['open_no'])){
                    //玩家球星抱团积分奖励表
                    $playerStarHuddleScoreRewardList = Dao("Game_PlayerStarHuddleScoreReward")->query('player_id = ? AND batch_no = ? AND open_no = ? ', array($playerId, $batchNo, $info['open_no']));
                    if (!empty($playerStarHuddleScoreRewardList)) {
                        foreach ($playerStarHuddleScoreRewardList as $info) {
                            $saveInfo = $info;
                            unset($saveInfo['id']);
                            $redisStarHuddle->reloadPlayerStarHuddleScoreRewardInfo($playerId, $info['batch_no'], $info['open_no'], $info['score_reward_id'], $saveInfo, $expireTime);
                        }
                        $this->commitMulti();
                    }
                }
            }
            $this->commitMulti();
        }

        //玩家球星抱团任务表
        $playerStarHuddleTaskList = Dao("Game_PlayerStarHuddleTask")->query('player_id = ? AND batch_no = ? ', array($playerId, $batchNo));
        if (!empty($playerStarHuddleTaskList)) {
            foreach ($playerStarHuddleTaskList as $info) {
                $saveInfo = $info;
                unset($saveInfo['id']);
                $redisStarHuddle->reloadPlayerStarHuddleTaskInfo($playerId, $info['batch_no'], $info['task_id'], $saveInfo, $expireTime);
            }
            $this->commitMulti();
        }

        return true;
    }

}
