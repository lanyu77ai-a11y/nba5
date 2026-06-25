<?php
class Model_Reload_Arena extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $list = Dao("Game_PlayerArenaDayReward")->query('player_id = ?', array($playerId));
        if(!empty($list)) {
            foreach ($list as $info) {
                $key = tt_create_rkey(array(Model_Redis_Arena::PLAYER_ARENA_DAY_REWARD_INFO, $info['period'], $info['period_index'], $info['day'], $playerId, $info['arena_day_reward_id']));
                $this->redis->expireAt($key, $expireTime);
            }
            $this->commitMulti();
        }
        $list = Dao("Game_PlayerArenaSeasonReward")->query('player_id = ?', array($playerId));
        if(!empty($list)) {
            foreach ($list as $info) {
                $key = tt_create_rkey(array(Model_Redis_Arena::PLAYER_ARENA_SEASON_REWARD_INFO, $info['period'], $info['period_index'], $playerId, $info['arena_season_reward_id']));
                $this->redis->expireAt($key, $expireTime);
            }
            $this->commitMulti();
        }
        return true;
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     */
    public function reload($playerId, $expireTime){
        $list = Dao("Game_PlayerArenaDayReward")->query('player_id = ?', array($playerId));
        if(!empty($list)) {
            foreach ($list as $info) {
                unset($info['id']);
                Redis('Arena')->setPlayerDayRewardInfo($info['period'], $info['period_index'], $info['day'], $playerId, $info['arena_day_reward_id'], $info, $expireTime);
            }
            $this->commitMulti();
        }
        $list = Dao("Game_PlayerArenaSeasonReward")->query('player_id = ?', array($playerId));
        if(!empty($list)) {
            foreach ($list as $info) {
                unset($info['id']);
                Redis('Arena')->setPlayerSeasonRewardInfo($info['period'], $info['period_index'], $playerId, $info['arena_season_reward_id'], $info, $expireTime);
            }
            $this->commitMulti();
        }
        return true;
    }
}
