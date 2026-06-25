<?php
class Model_Reload_Battle extends Model_Reload_Base {
    /**
     * 登录加载(缓存延期)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $key = tt_create_rkey(array(Model_Redis_Battle::PLAYER_BATTLE_KEY, $playerId));
        $this->redis->expireAt($key, $expireTime);

        $period = tt_monday_date_format();
        $weekExpireTime = M('User_Battle')->getWeekExpireTime();

        $key = tt_create_rkey(array(Model_Redis_Battle::PLAYER_BATTLE_PASSPORT_KEY, $playerId, $period));
        $this->redis->expireAt($key, $weekExpireTime);

        //获取血战到底通行证奖励列表
        $rewardList = Static_Data::getBattlePassportRewardList();
        if (!empty($rewardList)){
            foreach ($rewardList as $rewardId){
                $key = tt_create_rkey([Model_Redis_Battle::PLAYER_BATTLE_PASSPORT_REWARD_KEY, $playerId, $period, $rewardId]);
                $this->redis->expireAt($key, $weekExpireTime);
            }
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
        /** @var Model_Redis_Battle $redisBattle */
        $redisBattle = Redis('Battle');

        $playerBattleInfo = Dao("Game_PlayerBattle")->find('id = ?', array($playerId));
        unset($playerBattleInfo['id']);
        $redisBattle->reloadPlayerBattleInfo($playerId, $playerBattleInfo, $expireTime);

        $period = tt_monday_date_format();
        $weekExpireTime = M('User_Battle')->getWeekExpireTime();

        $playerBattlePassportInfo = Dao("Game_PlayerBattlePassport")->find('player_id = ? AND period = ?', array($playerId, $period));
        unset($playerBattlePassportInfo['id']);
        $redisBattle->reloadPlayerBattlePassportInfo($playerId, $period, $playerBattlePassportInfo, $weekExpireTime);

        $start = 0;
        while (true) {
            $list = Dao("Game_PlayerBattlePassportReward")->query('player_id = ? AND period = ?', array($playerId, $period), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($list)) {
                break;
            }

            foreach ($list as $row) {
                if (empty($row['player_id'])) {
                    continue;
                }
                unset($row['id']);
                $redisBattle->reloadPlayerBattlePassportRewardInfo($playerId, $period, $row['reward_id'], $row, $weekExpireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }
    }
}
