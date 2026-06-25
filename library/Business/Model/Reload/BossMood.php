<?php
class Model_Reload_BossMood extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_BOSS_MOOD)) {
            return false;
        }

        $period = date('Ymd');
        $yesterdayPeriod = date('Ymd', strtotime('-1 day'));
        foreach ([$period, $yesterdayPeriod] as $batch) {
            //玩家boss信息
            $key = tt_create_rkey([Model_Redis_BossMood::TABLE_PLAYER_BOSS_MOOD, $playerId, $batch]);
            $this->redis->expireAt($key, $expireTime);
            $this->commitMulti();
        }

    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     */
    public function reload($playerId, $expireTime) {
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_BOSS_MOOD)) {
            return false;
        }
        $yesterdayPeriod = date('Ymd', strtotime('-1 day'));

        //爬塔信息
        $playerBossList = Dao('Game_PlayerBossMood')->query('id=? and period>=?', [$playerId, $yesterdayPeriod], '*', 'id asc');
        foreach ($playerBossList as $playerBossInfo){
            unset($playerBossInfo['id']);
            Redis('BossMood')->savePlayerBossMood($playerId, $playerBossInfo['period'], $playerBossInfo, $expireTime);
            $this->commitMulti();
        }
        $this->commitMulti();


    }
}