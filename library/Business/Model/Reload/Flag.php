<?php
class Model_Reload_Flag extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        //玩家红点
        $key = tt_create_rkey(array(Model_Redis_Flag::TABLE_PLAYER_FLAG, $playerId));
        $this->redis->expireAt($key, $expireTime);

        $key = tt_create_rkey(array(Model_Redis_Flag::TABLE_PLAYER_FLAG_TIME, $playerId));
        $this->redis->expireAt($key, $expireTime);

        $this->activityList($playerId, $expireTime);

        $key = tt_create_rkey(array(Model_Redis_StadiumFlag::TABLE_PLAYER_STADIUM_FLAG_TIME, $playerId));
        $this->redis->expireAt($key, $expireTime);

        $this->commitMulti();
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime) {
        /** @var Model_Redis_Flag $redisFlag */
        $redisFlag = Redis('Flag');

        //玩家红点表
        $playerFlagInfo = Dao("Game_PlayerFlag")->find('id = ?', array($playerId));
        if (!empty($playerFlagInfo)){
            $redisFlag->setPlayerFlag($playerId, $playerFlagInfo, $expireTime);
            $this->commitMulti();
        }

        $item = Dao("Game_PlayerFlagTime")->find('id = ?', array($playerId));
        if (!empty($item)){
            $redisFlag->setPlayerFlagTime($playerId, $item, $expireTime);
            $this->commitMulti();
        }

        $this->activityList($playerId, $expireTime);

        $item = Dao("Game_PlayerStadiumFlag")->find('id = ?', array($playerId));
        if (!empty($item)){
            Redis('StadiumFlag')->setPlayerFlagTime($playerId, $item, $expireTime);
            $this->commitMulti();
        }
    }

    private function activityList($playerId, $expireTime) {
        $start = 0;
        while(true) {
            $list = Dao("Game_PlayerFlagActivity")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($list)){
                break;
            }
            foreach ($list as $item) {
                unset($item['id']);
                Redis('Flag')->setPlayerActivity($playerId, $item['activity_id'], $item, $expireTime);
                $this->commitMulti();

                if ($item['num'] > 0) {
                    Redis('Flag')->addPlayerFlagActivityList($playerId, $item['activity_id'], $expireTime);
                }
            }
            $start += self::PAGE_LIMIT;
        }
    }
}