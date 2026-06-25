<?php
class Model_Reload_Achievement extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {

        //玩家成就类型表
        foreach (array(
            Model_User_Achievement::TYPE_CAREER_HONOR_TIME,
                     Model_User_Achievement::TYPE_CAREER_STAR_HONOR,
                     Model_User_Achievement::TYPE_CAREER_GROWING_UP,
                     Model_User_Achievement::TYPE_CAREER_COLLECT,
                     Model_User_Achievement::TYPE_SEASON_OVERALL,
                     Model_User_Achievement::TYPE_SEASON_REGULAR,
                     Model_User_Achievement::TYPE_SEASON_PLAYOFF,
                     Model_User_Achievement::TYPE_SEASON_FINALS,
                     Model_User_Achievement::TYPE_TEAM_SKIN,
                     Model_User_Achievement::TYPE_SEASON_MID_OVERALL,
                     Model_User_Achievement::TYPE_SEASON_ALLSTAR,
                     Model_User_Achievement::TYPE_TEAM_TRAIN,
                     ) as $type){
            $playerAchievementLevelKey = tt_create_rkey(array(Model_Redis_Achievement::PLAYER_ACHIEVEMENT_LEVEL_KEY, $playerId, $type));
            $this->redis->expireAt($playerAchievementLevelKey, $expireTime);
        }

        //玩家成就子类型表
        $start = 0;
        while (true) {
            $playerAchievementSubtypeList = Dao("Game_PlayerAchievementSubtype")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerAchievementSubtypeList)) {
                break;
            }

            foreach ($playerAchievementSubtypeList as $row){
                if(empty($row['player_id'])) {
                    continue;
                }

                //玩家成就子类型表
                $playerAchievementSubtypeKey = tt_create_rkey(array(Model_Redis_Achievement::PLAYER_ACHIEVEMENT_SUBTYPE_KEY, $playerId, $row['subtype'], $row['condition1'], $row['condition2']));
                $this->redis->expireAt($playerAchievementSubtypeKey, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家成就奖励表
        $start = 0;
        while (true) {
            $playerAchievementRewardList = Dao("Game_PlayerAchievementReward")->query('player_id = ?', array($playerId), 'achievement_task_id', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerAchievementRewardList)) {
                break;
            }

            foreach ($playerAchievementRewardList as $row){
                if(empty($row['achievement_task_id'])) {
                    continue;
                }

                //玩家成就奖励表
                $playerAchievementRewardKey = tt_create_rkey(array(Model_Redis_Achievement::PLAYER_ACHIEVEMENT_REWARD_KEY, $playerId, $row['achievement_task_id']));
                $this->redis->expireAt($playerAchievementRewardKey, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家成就等级奖励表
        $start = 0;
        while (true) {
            $playerAchievementLevelRewardList = Dao("Game_PlayerAchievementLevelReward")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerAchievementLevelRewardList)) {
                break;
            }

            foreach ($playerAchievementLevelRewardList as $row){
                if(empty($row['player_id'])) {
                    continue;
                }

                //玩家成就等级奖励表
                $playerAchievementLevelRewardKey = tt_create_rkey(array(Model_Redis_Achievement::PLAYER_ACHIEVEMENT_LEVEL_REWARD_KEY, $playerId, $row['type'], $row['level']));
                $this->redis->expireAt($playerAchievementLevelRewardKey, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家成就子类型唯一数据记录表
        $start = 0;
        while (true) {
            $list = Dao("Game_PlayerAchievementSubtypeUnique")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($list)) {
                break;
            }

            foreach ($list as $row){
                if(empty($row['player_id'])) {
                    continue;
                }

                $key = tt_create_rkey(array(Model_Redis_Achievement::PLAYER_ACHIEVEMENT_SUBTYPE_UNIQUE_KEY, $playerId, $row['subtype'], $row['data_id']));
                $this->redis->expireAt($key, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        $this->commitMulti();
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime) {
        /** @var Model_Redis_Achievement $redisAchievement */
        $redisAchievement = Redis('Achievement');

        //玩家成就类型等级表
        $start = 0;
        while (true) {
            $playerAchievementLevelList = Dao("Game_PlayerAchievementLevel")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerAchievementLevelList)) {
                break;
            }

            foreach ($playerAchievementLevelList as $row) {
                if (empty($row['player_id'])) {
                    continue;
                }
                unset($row['id']);
                $redisAchievement->reloadPlayerAchievementLevelInfo($playerId, $row['type'], $row, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家成就子类型表
        $start = 0;
        while (true) {
            $playerAchievementSubtypeList = Dao("Game_PlayerAchievementSubtype")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerAchievementSubtypeList)) {
                break;
            }

            foreach ($playerAchievementSubtypeList as $row){
                if(empty($row['player_id'])) {
                    continue;
                }
                unset($row['id']);
                $redisAchievement->setPlayerAchievementSubTypeInfo($playerId, $row['subtype'], $row['condition1'], $row['condition2'], $row, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家成就奖励表
        $start = 0;
        while (true) {
            $playerAchievementRewardList = Dao("Game_PlayerAchievementReward")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerAchievementRewardList)) {
                break;
            }

            foreach ($playerAchievementRewardList as $row){
                if(empty($row['achievement_task_id'])) {
                    continue;
                }
                //玩家成就奖励表
                unset($row['id']);
                $redisAchievement->setPlayerAchievementRewardInfo($playerId, $row['achievement_task_id'], $row, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家成就等级奖励表
        $start = 0;
        while (true) {
            $playerAchievementLevelRewardList = Dao("Game_PlayerAchievementLevelReward")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerAchievementLevelRewardList)) {
                break;
            }

            foreach ($playerAchievementLevelRewardList as $row){
                if(empty($row['player_id'])) {
                    continue;
                }

                //玩家成就等级奖励表
                unset($row['id']);
                $redisAchievement->setPlayerAchievementLevelRewardInfo($playerId, $row['type'], $row['level'], $row, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }


        //玩家成就子类型唯一数据记录表
        $start = 0;
        while (true) {
            $list = Dao("Game_PlayerAchievementSubtypeUnique")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($list)) {
                break;
            }

            foreach ($list as $row){
                if(empty($row['player_id'])) {
                    continue;
                }

                //设置玩家成就子类型唯一数据记录
                unset($row['id']);
                $redisAchievement->reloadPlayerAchievementSubtypeUniqueInfo($playerId, $row['subtype'], $row['data_id'], $row, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

    }
}