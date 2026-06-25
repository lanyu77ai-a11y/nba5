<?php
class Model_Reload_Advertising extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        $date = date('Ymd');
        //获取广告列表信息
        $list = Static_Data::getAdvertisingList();
        $expireTime = 86400 * 2;
        foreach ($list as $row) {
            $key = tt_create_rkey(array(Model_Redis_Advertising::TABLE_PLAYER_AD_DATE, $playerId, $row['id'], $date));
            $this->redis->expireAt($key, $expireTime);
        }

        $achievementList = Static_Data::getAdvertisingAchievementList();
        foreach ($achievementList as $row) {
            $key = tt_create_rkey(array(Model_Redis_Advertising::TABLE_PLAYER_AD_ACHIEVEMENT_DATE, $playerId, $row['id'], $date));
            $this->redis->expireAt($key, $expireTime);
        }

        $this->commitMulti();
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     */
    public function reload($playerId, $expireTime) {
        $date = date('Ymd');
        $list = Dao("Game_PlayerAdvertising")->query('player_id = ? and date = ?',[$playerId, $date]);
        foreach ($list as $row) {
            unset($row['id']);
            Redis('Advertising')->setAdDateInfo($row['player_id'], $row['ad_id'], $row['date'], $row);
        }

        $date = date('Ymd');
        $list = Dao("Game_PlayerAdvertisingAchievement")->query('player_id = ? and date = ?',[$playerId, $date]);
        foreach ($list as $row) {
            unset($row['id']);
            Redis('Advertising')->setAchievementInfo($row['player_id'], $row['date'], $row['achievement_id'], $row);
        }

        $this->commitMulti();
    }
}