<?php
class Model_Redis_Advertising extends Model_Redis_Base {
    /**
     * 玩家广告信息
     */
    const TABLE_PLAYER_AD_DATE      = 'player_advertising_date';
    const TABLE_PLAYER_AD_ACHIEVEMENT_DATE      = 'player_advertising_achievement_date';

    /**
     * 获取广告信息
     * @param $playerId
     * @param $adId
     * @param $date
     * @param $fields
     * @return array|bool|int|string
     */
    public function getAdDateInfo($playerId, $adId, $date, $fields)
    {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_AD_DATE, $playerId, $adId, $date));
        return $this->redis->hMGet($key, $fields);
    }

    /**
     * @desc    设置广告信息
     * @param $playerId
     * @param $adId
     * @param $date
     * @param $fields
     */
    public function setAdDateInfo($playerId, $adId, $date, $fields){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_AD_DATE, $playerId, $adId, $date));
        $this->redis->hMSet($key, $fields);
        $this->redis->expire($key, 86400 * 2);
    }

    public function getAchievementInfos($playerId, $date, $achievementIds, $fields)
    {
        $keys = [];
        foreach ($achievementIds as $achievementId) {
            $keys[] = tt_create_rkey(array(self::TABLE_PLAYER_AD_ACHIEVEMENT_DATE, $playerId, $achievementId, $date));
        }

        return $this->redis->pipeline($keys, 'hMGet', $fields);
    }

    public function setAchievementInfo($playerId, $date, $achievementId, $fields)
    {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_AD_ACHIEVEMENT_DATE, $playerId, $achievementId, $date));
        $this->redis->hMSet($key, $fields);
        $this->redis->expire($key, 86400 * 2);
    }
}