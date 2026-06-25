<?php
class Model_Redis_ActivityTeamDefense extends Model_Redis_Base {

    /**
     * 玩家球队保卫战详情
     */
    const PLAYER_ACTIVITY_TEAM_DEFENSE_STAGE = 'player_activity_team_defense';

    /**
     * 玩家球队保卫位置卡牌升级详情列表
     */
    const PLAYER_TEAM_DEFENSE_POS_LEVEL = 'player_activity_team_defense_level';

    /**
     * 开宝箱冷却时间
     */
    const PLAYER_ACTIVITY_TEAM_DEFENSE_OPEN_BOX_COOL_TIME = 'player_activity_team_defense_open_box_cool_time';

    /**
     * 玩家球队保卫战领取奖励集合
     */
    const PLAYER_ACTIVITY_TEAM_DEFENSE_POINTS_REWARD = 'player_activity_team_defense_points_reward';

    /**
     * 玩家球队保卫战积分列表
     */
    const PLAYER_ACTIVITY_TEAM_DEFENSE_RANK_LIST = 'player_activity_team_defense_rank_list';

    /**
     *（玩家体力）
     */
    const PLAYER_ACTIVITY_TEAM_DEFENSE_CHALLENGE_INFO = 'player_activity_team_defense_challenge_detail';

    /**
     * 玩家关卡挂机列表
     */
    const PLAYER_ACTIVITY_TEAM_DEFENSE_HOOK_LIST_KEY = 'player_activity_team_defense_hook_list';

    /**
     * 玩家关卡挂机详情
     */
    const PLAYER_ACTIVITY_TEAM_DEFENSE_HOOK_KEY = 'player_activity_team_defense_hook';


    /**
     * 玩家关卡每日购买数量
     */
    const PLAYER_ACTIVITY_TEAM_DEFENSE_BUY_NUM_LIST = 'player_activity_team_buy_num_list';

    /**
     * 获取卡牌升级等级
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $pos
     * @param array $filed
     * @return array|bool|int|string
     */
    public function getPlayerUpdateCards($activityId, $batchNo, $playerId, $pos, $filed = array()) {
        $key = tt_create_rkey(array(self::PLAYER_TEAM_DEFENSE_POS_LEVEL, $activityId, $batchNo, $playerId, $pos));
        return $this->redis->hMGet($key, $filed);
    }

    /**
     * 添加玩家球队保卫卡牌升级信息
     * @param $activityId
     * @param $batchNo
     * @param $pos
     * @param $playerId
     * @param $data
     * @param $expireTime
     * @return void
     */
    public function addPlayerUpdateCards($activityId, $batchNo, $playerId, $pos, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_TEAM_DEFENSE_POS_LEVEL, $activityId, $batchNo, $playerId, $pos));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 删除球队保卫战玩家升级数据
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $pos
     */
    public function delPlayerUpdateCards($activityId, $batchNo, $playerId, $pos) {
        $key = tt_create_rkey(array(self::PLAYER_TEAM_DEFENSE_POS_LEVEL, $activityId, $batchNo, $playerId, $pos));
        $this->redis->delete($key);
    }

    /**
     * 获取玩家
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerTeamDefenseInfo($activityId, $batchNo, $playerId, $fields = array()) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TEAM_DEFENSE_STAGE, $activityId, $batchNo, $playerId));
        if (empty($fields)) {
            $playerTeamDefenseInfo = $this->redis->hGetAll($key);
        } else {
            $playerTeamDefenseInfo = $this->redis->hMGet($key, $fields);
        }
        return $playerTeamDefenseInfo;
    }

    /**
     * 是否第一次进
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @return bool
     */
    public function hasPlayerTeamDefenseInfo($activityId, $batchNo, $playerId) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TEAM_DEFENSE_STAGE, $activityId, $batchNo, $playerId));
        return $this->redis->exists($key);
    }

    /**
     * 添加玩家球队保卫详情
     * @param $activityId
     * @param $batchNo
     * @param $data
     * @param $playerId
     * @param $expireTime
     * @return void
     */
    public function setPlayerTeamDefenseInfo($activityId, $batchNo, $playerId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TEAM_DEFENSE_STAGE, $activityId, $batchNo, $playerId));

        //胜场数 积分 消耗积分 开启宝箱数量 挑战次数 赠送次数(每10分钟恢复的次数)
        foreach (['win_num', 'score', 'cost_score', 'open_box_num', 'challenge_times', 'give_times'] as $field) {
            if(!empty($data[$field])) {
                $this->redis->hIncrBy($key, $field, $data[$field]);
            }
            unset($data[$field]);
        }
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 重载
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $data
     * @param $expireTime
     */
    public function reloadPlayerTeamDefenseInfo($activityId, $batchNo, $playerId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TEAM_DEFENSE_STAGE, $activityId, $batchNo, $playerId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 添加开启宝箱时间
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $type
     * @param $expireTime
     * @return void
     */
    public function setPlayerOpenBoxTime($activityId, $batchNo, $playerId, $type, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TEAM_DEFENSE_OPEN_BOX_COOL_TIME, $activityId, $batchNo, $playerId));
        $this->redis->zAdd($key, tt_time(), $type);
        $this->redis->expire($key, $expireTime);
    }

    /**
     * 获取开启宝箱时间
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $type
     * @return float
     */
    public function getPlayerOpenBoxTime($activityId, $batchNo, $playerId, $type) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TEAM_DEFENSE_OPEN_BOX_COOL_TIME, $activityId, $batchNo, $playerId));
        return (int)$this->redis->zScore($key, $type);
    }

    /**
     * 清空冷却时间
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $type
     * @return void
     */
    public function remPlayerOpenBoxTime($activityId, $batchNo, $playerId, $type) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TEAM_DEFENSE_OPEN_BOX_COOL_TIME, $activityId, $batchNo, $playerId));
        $this->redis->zRem($key, $type);
    }

    /**
     * 根据ID获取是否领奖
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $pointsId
     * @return float
     */
    public function hasRewardDefenseReceived($activityId, $batchNo, $playerId, $pointsId) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TEAM_DEFENSE_POINTS_REWARD, $activityId, $batchNo, $playerId, $pointsId));
        return (int)$this->redis->hGet($key, 'num');
    }

    /**
     * 添加球队保卫战领奖记录
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $pointsId
     * @param $data
     * @param $expireTime
     * @return void
     */
    public function setPlayerDefenseReceivedReward($activityId, $batchNo, $playerId, $pointsId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TEAM_DEFENSE_POINTS_REWARD, $activityId, $batchNo, $playerId, $pointsId));
        foreach (['num'] as $field) {
            if(!empty($data[$field])) {
                $this->redis->hIncrBy($key, $field, $data[$field]);
            }
            unset($data[$field]);
        }
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 重载
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $pointsId
     * @param $data
     * @param $expireTime
     */
    public function reloadPlayerDefenseReceivedReward($activityId, $batchNo, $playerId, $pointsId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TEAM_DEFENSE_POINTS_REWARD, $activityId, $batchNo, $playerId, $pointsId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 等级排行
     * @param $activityId
     * @param $batchNo
     * @param $score
     * @param $serverId
     * @param $playerId
     * @param $type
     * @param $expireTime
     */
    public function addPlayerTeamDefenseRankList($activityId, $batchNo, $score, $serverId, $playerId, $type, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TEAM_DEFENSE_RANK_LIST, $serverId, $activityId, $batchNo, $type));
        $this->solidRedis->zAdd($key, $score, $playerId);
        $this->solidRedis->expire($key, $expireTime);
    }

    /**
     * 获取玩家当前等级
     * @param $activityId
     * @param $batchNo
     * @param $serverId
     * @param $playerId
     * @param $type
     * @return int
     */
    public function getPlayerTeamDefenseRankLevel($activityId, $batchNo, $serverId, $playerId, $type) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TEAM_DEFENSE_RANK_LIST, $serverId, $activityId, $batchNo, $type));
        return (int)$this->solidRedis->zScore($key, $playerId);
    }

    /**
     * @param $activityId
     * @param $serverId
     * @param $batchNo
     * @param $type
     * @return string
     */
    public function getRankKey($serverId, $activityId, $batchNo, $type) {
        return tt_create_rkey(array(self::PLAYER_ACTIVITY_TEAM_DEFENSE_RANK_LIST, $serverId, $activityId, $batchNo, $type));
    }

    /**
     * 获取玩家今日体力
     * @param $activityId
     * @param $batchNo
     * @param $date
     * @param $playerId
     * @return array|bool|int|string
     */
    public function getPlayerChallengeTimes($activityId, $batchNo, $playerId) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TEAM_DEFENSE_CHALLENGE_INFO, $activityId, $batchNo, $playerId));
        return (int)$this->redis->hGet($key, 'num');
    }

    /**
     * 获取每日体力详情
     * @param $activityId
     * @param $batchNo
     * @param $date
     * @param $playerId
     * @return array|bool|int|string
     */
    public function getPlayerChallengeDateInfo($activityId, $batchNo, $playerId) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TEAM_DEFENSE_CHALLENGE_INFO, $activityId, $batchNo, $playerId));
        return $this->redis->hGetAll($key);
    }


    /**
     * 玩家当前体力详情
     * @param $activityId
     * @param $batchNo
     * @param $date
     * @param $data
     * @param $playerId
     * @param $expireTime
     * @return void
     */
    public function setPlayerChallengeDateInfo($activityId, $batchNo, $data, $playerId, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TEAM_DEFENSE_CHALLENGE_INFO, $activityId, $batchNo, $playerId));
        //总次数 购买次数 恢复次数(每10分钟恢复的次数)
        foreach (['num', 'buy_num', 'give_times'] as $field) {
            if(!empty($data[$field])) {
                $this->redis->hIncrBy($key, $field, $data[$field]);
            }
            unset($data[$field]);
        }

        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 重载
     * @param $activityId
     * @param $batchNo
     * @param $date
     * @param $data
     * @param $playerId
     * @param $expireTime
     */
    public function reloadPlayerChallengeDateInfo($activityId, $batchNo, $data, $playerId, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TEAM_DEFENSE_CHALLENGE_INFO, $activityId, $batchNo, $playerId));
        $this->redis->hDel($key, 'date');
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc    添加玩家关卡挂机列表
     * @param $activityId
     * @param $batchNo
     * @param   $playerId         int      玩家ID
     * @param   $onHookPeriod     int      当前挂机批次号(开始时间)
     * @param   $stageId          int      关卡ID
     * @param   $stageStartTime        int      计算此关卡收益开始时间
     * @param   $expireTime
     * @return void
     */
    public function addPlayerActivityTeamDefenseOnHookList($activityId, $batchNo, $playerId, $onHookPeriod, $stageId, $stageStartTime, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TEAM_DEFENSE_HOOK_LIST_KEY, $activityId, $batchNo, $playerId, $onHookPeriod));
        $this->redis->zAdd($key, $stageId, $stageStartTime);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc 获取玩家关卡挂机列表
     * @param $activityId
     * @param $batchNo
     * @param   $playerId       int      玩家ID
     * @param   $onHookPeriod   int      当前挂机批次号(开始时间)
     * @return array|void
     */
    public function getPlayerActivityTeamDefenseOnHookList($activityId, $batchNo, $playerId, $onHookPeriod) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TEAM_DEFENSE_HOOK_LIST_KEY, $activityId, $batchNo, $playerId, $onHookPeriod));
        return $this->redis->zRange($key, 0, -1, true);
    }

    /**
     * @desc    设置玩家关卡挂机信息
     * @param $activityId
     * @param $batchNo
     * @param   $playerId           int      玩家ID
     * @param   $onHookStartTime    int      开始时间
     * @param   $data               array    要设置的信息
     * @param   $ttl                int      有效期
     */
    public function addPlayerActivityTeamDefenseOnHookInfo($activityId, $batchNo, $playerId, $onHookStartTime, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TEAM_DEFENSE_HOOK_KEY, $activityId, $batchNo, $playerId, $onHookStartTime));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * 玩家每日购买体力
     * @param $activityId
     * @param $batchNo
     * @param $date
     * @param $num
     * @param $playerId
     * @param $expireTime
     */
    public function addPlayerDateBuyList($activityId, $batchNo, $date, $num, $playerId, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TEAM_DEFENSE_BUY_NUM_LIST, $activityId, $batchNo, $date));
        $this->solidRedis->zIncrBy($key, $num, $playerId);
        $this->solidRedis->expire($key, $expireTime);
    }

    /**
     * @param $activityId
     * @param $batchNo
     * @param $date
     * @param $num
     * @param $playerId
     * @param $expireTime
     */
    public function addPlayerDateBuyNum($activityId, $batchNo, $date, $num, $playerId, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TEAM_DEFENSE_BUY_NUM_LIST, $activityId, $batchNo, $date));
        $this->solidRedis->zAdd($key, $num, $playerId);
        $this->solidRedis->expire($key, $expireTime);
    }

    /**
     * 获取每日购买体力
     * @param $activityId
     * @param $batchNo
     * @param $date
     * @param $playerId
     * @return int
     */
    public function getPlayerDateBuyList($activityId, $batchNo, $date, $playerId) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_TEAM_DEFENSE_BUY_NUM_LIST, $activityId, $batchNo, $date));
        return (int)$this->solidRedis->zScore($key, $playerId);
    }
}
