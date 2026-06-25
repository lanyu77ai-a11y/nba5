<?php
/*
 * 球星对对碰
 */
class Model_Redis_ActivityStarMatch extends Model_Redis_Base{

    //玩家球星许愿表
    const TABLE_PLAYER_ACTIVITY_STAR_MATCH = 'player_activity_star_match';
    //玩家球星数据表
    const TABLE_PLAYER_ACTIVITY_STAR_MATCH_DATA = 'player_activity_star_match_data';

    /*
     * 获取玩家许愿球星
     */
    public function getPlayerStarMatchInfo($playerId, $activityId, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_STAR_MATCH, $playerId, $activityId]);
        return $this->getInfoByKey($key, $field);
    }

    /*
     * 保存玩家许愿球星
     */
    public function incrPlayerStarMatchInfo($playerId, $activityId, $field, $count, $playerExpireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_STAR_MATCH, $playerId, $activityId]);
        $this->redis->hIncrBy($key, $field, $count);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /*
     * 保存玩家许愿球星
     */
    public function savePlayerStarMatchInfo($playerId, $activityId, $data, $playerExpireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_STAR_MATCH, $playerId, $activityId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /*
     * 获取玩家球星数据
     */
    public function getPlayerStarMatchDataInfo($playerId, $activityId, $round, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_STAR_MATCH_DATA, $playerId, $activityId, $round]);
        return $this->getInfoByKey($key, $field);
    }

    /*
     * 批量获取玩家球星数据
     */
    public function pipePlayerStarMatchDataInfo($playerId, $activityId, $rounds, $field){
        $keys = [];
        foreach ($rounds as $round){
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_STAR_MATCH_DATA, $playerId, $activityId, $round]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /*
     * 保存玩家球星数据
     */
    public function savePlayerStarMatchDataInfo($playerId, $activityId, $round, $data, $playerExpireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_STAR_MATCH_DATA, $playerId, $activityId, $round]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /*
     * 保存玩家球星数据
     */
    public function incrPlayerStarMatchDataInfo($playerId, $activityId, $round, $field, $count, $playerExpireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_STAR_MATCH_DATA, $playerId, $activityId, $round]);
        $this->redis->hIncrBy($key, $field, $count);
        $this->redis->expireAt($key, $playerExpireTime);
    }


}
