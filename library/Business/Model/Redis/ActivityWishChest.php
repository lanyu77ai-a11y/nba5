<?php
class Model_Redis_ActivityWishChest extends Model_Redis_Base{
    //玩家许愿宝箱选择奖励key
    const PLAYER_ACTIVITY_WISH_CHEST_SELECT_REWARD_KEY = 'player_activity_wish_chest_select_reward';

    //玩家许愿宝箱key
    const PLAYER_ACTIVITY_WISH_CHEST_KEY = 'player_activity_wish_chest';

    /**
     * @desc 获取玩家许愿宝箱信息
     * @param $period       int     期次
     * @param $fields       array   字段信息
     * @param $playerId     int     玩家ID
     * @return array|bool|int|string
     */
    public function getPlayerWishChestInfo($playerId, $activityId, $period, $fields = array()) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_WISH_CHEST_KEY, $playerId, $activityId, $period));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc 设置玩家许愿宝箱信息
     * @param $period       int     期次
     * @param $fields       array   字段信息
     * @param $playerId     int     玩家ID
     * @param $expireTime   int     有效期
     */
    public function setPlayerWishChestInfo($playerId, $activityId, $period, $fields, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_WISH_CHEST_KEY, $playerId, $activityId, $period));
        if(!empty($fields)) {
            $this->redis->hMSet($key, $fields);
        }
        if (!empty($expireTime)){
            $this->redis->expire($key, $expireTime);
        }
    }

    /**
     * @desc 获取玩家许愿宝箱选择的奖励信息
     * @param $period       int     期次
     * @param $pos          int     宝箱位置
     * @param $fields       array   字段信息
     * @param $playerId     int     玩家ID
     * @return array|bool|int|string
     */
    public function getPlayerWishChestSelectRewardInfo($playerId, $activityId, $period, $pos, $fields = array()) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_WISH_CHEST_SELECT_REWARD_KEY, $playerId, $activityId, $period, $pos));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc 设置玩家许愿宝箱选择的奖励信息
     * @param $period       int     期次
     * @param $pos          int     宝箱位置
     * @param $fields       array   字段信息
     * @param $playerId     int     玩家ID
     * @param $expireTime   int     有效期
     */
    public function setPlayerWishChestSelectRewardInfo($playerId, $activityId, $period, $pos, $fields, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_WISH_CHEST_SELECT_REWARD_KEY, $playerId, $activityId, $period, $pos));

        if(!empty($fields)) {
            $this->redis->hMSet($key, $fields);
        }

        if (!empty($expireTime)){
            $this->redis->expire($key, $expireTime);
        }
    }
}