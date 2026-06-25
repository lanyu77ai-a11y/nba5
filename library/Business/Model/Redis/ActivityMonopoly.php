<?php
class Model_Redis_ActivityMonopoly extends Model_Redis_Base {

    //当前玩家投掷信息
    const PLAYER_ACTIVITY_MONOPOLY = "player_activity_monopoly";

    //当前玩家所处格子
    const PLAYER_ACTIVITY_MONOPOLY_CURRENT = "player_activity_monopoly_current";

    //当前玩家格子等级
    const PLAYER_ACTIVITY_MONOPOLY_DETAIL_LEVEL = "player_activity_monopoly_detail_level";

    //奖池数量
    const ACTIVITY_MONOPOLY_REWARD_NUM = "activity_monopoly_reward_num";

    //玩家领取投掷次数奖励
    const PLAYER_ACTIVITY_MONOPOLY_REWARD = "player_activity_monopoly_reward";

    //每次骰子的详情
    const PLAYER_ACTIVITY_MONOPOLY_DETAIL = "player_activity_monopoly_detail";

    //广播
    const ACTIVITY_MONOPOLY_NOTICE_LIST_KEY = "activity_monopoly_notice_list";

    /**
     * 获取玩家投掷详情
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param array $filed
     * @return array|bool|int|string
     */
    public function getPlayerMonopoly($activityId, $batchNo, $playerId, $filed = array()) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_MONOPOLY, $activityId, $batchNo, $playerId));
        if(!empty($filed)) {
            return $this->redis->hMGet($key, $filed);
        } else {
            return $this->redis->hGetAll($key);
        }
    }

    /**
     * 玩家投掷详情
     * @param $activityId
     * @param $batchNo
     * @param $updateData
     * @param $playerId
     * @param $expireTime
     * @return void
     */
    public function setPlayerMonopoly($activityId, $batchNo, $playerId, $updateData, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_MONOPOLY, $activityId, $batchNo, $playerId));
        //投掷次数 重置次数
        foreach (['move_num', 'reset_times'] as $field) {
            if(!empty($updateData[$field])) {
                $this->redis->hIncrBy($key, $field, $updateData[$field]);
            }
            unset($updateData[$field]);
        }

        $this->redis->hMSet($key, $updateData);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 重载
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $updateData
     * @param $expireTime
     */
    public function reloadPlayerMonopoly($activityId, $batchNo, $playerId, $updateData, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_MONOPOLY, $activityId, $batchNo, $playerId));
        $this->redis->hMSet($key, $updateData);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 获取玩家当前所在的格子
     * @param $activityId
     * @param $batchNo
     * @param $resetTimes
     * @param $playerId
     * @return int
     */
    public function getPlayerCurrentMonopoly($activityId, $batchNo, $resetTimes, $playerId) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_MONOPOLY_CURRENT, $activityId, $batchNo, $resetTimes, $playerId));
        return $this->redis->hGetAll($key);
    }

    /**
     * 设置玩家当前骰子格子
     * @param $activityId
     * @param $batchNo
     * @param $resetTimes
     * @param $playerId
     * @param $updateData
     * @param $expireTime
     * @return void
     */
    public function setPlayerCurrentMonopoly($activityId, $batchNo, $resetTimes, $playerId, $updateData, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_MONOPOLY_CURRENT, $activityId, $batchNo, $resetTimes, $playerId));
        if(!empty($updateData['move_num'])) {
            $this->redis->hIncrBy($key, 'move_num', $updateData['move_num']);
            unset($updateData['move_num']);
        }
        $this->redis->hMSet($key, $updateData);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 重载
     * @param $activityId
     * @param $batchNo
     * @param $resetTimes
     * @param $playerId
     * @param $updateData
     * @param $expireTime
     */
    public function reloadPlayerCurrentMonopoly($activityId, $batchNo, $resetTimes, $playerId, $updateData, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_MONOPOLY_CURRENT, $activityId, $batchNo, $resetTimes, $playerId));
        $this->redis->hMSet($key, $updateData);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 获取奖池数量
     * @param $activityId
     * @param $batchNo
     * @param $monopolyId
     * @return int
     * @throws Exception
     */
    public function getMonopolyRewardNum($activityId, $batchNo, $monopolyId) {
        $key = tt_create_rkey(array(self::ACTIVITY_MONOPOLY_REWARD_NUM, $activityId, $batchNo, $monopolyId));
        return (int)$this->solidRedis->rawGet($key);
    }

    /**
     * 奖池key是否存在 不存在写入默认奖池数据
     * @param $activityId
     * @param $batchNo
     * @param $monopolyId
     * @return bool
     */
    public function hasMonopolyRewardNum($activityId, $batchNo, $monopolyId) {
        $key = tt_create_rkey(array(self::ACTIVITY_MONOPOLY_REWARD_NUM, $activityId, $batchNo, $monopolyId));
        return $this->solidRedis->exists($key);
    }

    /**
     * 累加全服奖池
     * @param $activityId
     * @param $batchNo
     * @param $monopolyId
     * @param $pond
     * @param $expireTime
     * @return void
     */
    public function setMonopolyRewardNum($activityId, $batchNo, $monopolyId, $pond, $expireTime) {
        $key = tt_create_rkey(array(self::ACTIVITY_MONOPOLY_REWARD_NUM, $activityId, $batchNo, $monopolyId));
        $this->solidRedis->set($key, $pond);
        $this->solidRedis->expire($key, $expireTime);
    }

    /**
     * 获取玩家领取奖励记录
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $scoreRankId
     * @return array|null
     */
    public function getPlayerReceivedMonopolyReward($activityId, $batchNo, $playerId, $scoreRankId) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_MONOPOLY_REWARD, $activityId, $batchNo, $playerId, $scoreRankId));
        return $this->redis->hGet($key, 'create_time');
    }

    /**
     * 添加玩家投掷次数奖励
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $scoreRankId
     * @param $data
     * @param $expireTime
     * @return void
     */
    public function addPlayerReceivedMonopolyReward($activityId, $batchNo, $playerId, $scoreRankId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_MONOPOLY_REWARD, $activityId, $batchNo, $playerId, $scoreRankId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 获取玩家强手棋的等级
     * @param $activityId
     * @param $batchNo
     * @param $resetTimes
     * @param $monopolyDetailId
     * @param $playerId
     * @return int
     */
    public function getPlayerMonopolyLevel($activityId, $batchNo, $resetTimes, $monopolyDetailId, $playerId) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_MONOPOLY_DETAIL_LEVEL, $activityId, $batchNo, $resetTimes, $playerId, $monopolyDetailId));
        return (int)$this->redis->hGet($key, 'level');
    }

    /**
     * 升级玩家格子等级
     * @param $activityId
     * @param $batchNo
     * @param $resetTimes
     * @param $monopolyDetailId
     * @param $playerId
     * @param $updateData
     * @param $expireTime
     * @return void
     */
    public function setPlayerMonopolyLevel($activityId, $batchNo, $resetTimes, $monopolyDetailId, $playerId, $updateData, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_MONOPOLY_DETAIL_LEVEL, $activityId, $batchNo, $resetTimes, $playerId, $monopolyDetailId));
        if(!empty($updateData['level'])) {
            $this->redis->hIncrBy($key, 'level', $updateData['level']);
            unset($updateData['level']);
        }
        $this->redis->hMSet($key, $updateData);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 重载
     * @param $activityId
     * @param $batchNo
     * @param $resetTimes
     * @param $monopolyDetailId
     * @param $playerId
     * @param $updateData
     * @param $expireTime
     */
    public function reloadPlayerMonopolyLevel($activityId, $batchNo, $resetTimes, $monopolyDetailId, $playerId, $updateData, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_MONOPOLY_DETAIL_LEVEL, $activityId, $batchNo, $resetTimes, $playerId, $monopolyDetailId));
        $this->redis->hMSet($key, $updateData);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 记录玩家每次掷骰子详情
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $moveNum
     * @param $data
     * @param $expireTime
     * @return void
     */
    public function setPlayerMonopolyMoveDetail($activityId, $batchNo, $playerId, $moveNum, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_MONOPOLY_DETAIL, $activityId, $batchNo, $playerId, $moveNum));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc 添加抽卡广播列表
     * @param $activityId
     * @param $batchNo
     * @param $value    string      广播值
     * @param $stop     int
     * @param $expireTime
     */
    public function addMonopolyNoticeList($activityId, $batchNo, $value, $stop, $expireTime){
        $key = tt_create_rkey(array(self::ACTIVITY_MONOPOLY_NOTICE_LIST_KEY, $activityId, $batchNo));
        $this->solidRedis->lPush($key, $value);
        $this->solidRedis->lTrim($key, 0, $stop); // 保留10条
        $this->solidRedis->expire($key, $expireTime);
    }

    /**
     * @desc 获得抽卡广播列表
     * @result array
     * @param $activityId
     * @param $batchNo
     * @return array
     * @throws Exception
     */
    public function getMonopolyNoticeList($activityId, $batchNo) {
        $key = tt_create_rkey(array(self::ACTIVITY_MONOPOLY_NOTICE_LIST_KEY, $activityId, $batchNo));
        return $this->solidRedis->lRange($key, 0, -1);
    }
}
