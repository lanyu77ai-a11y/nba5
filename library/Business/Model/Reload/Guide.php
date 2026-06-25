<?php
class Model_Reload_Guide extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        $staticGuideIds = Static_Data::getGuideList();
        foreach ($staticGuideIds as $guideId) {
            $key = tt_create_rkey([Model_Redis_Guide::TABLE_GUIDE, $playerId, $guideId]);
            $this->redis->expireAt($key, $expireTime);
        }
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     */
    public function reload($playerId, $expireTime) {
        $list = Dao("Game_PlayerGuide")->query('player_id = ?', array($playerId));
        foreach ($list as $info) {
            unset($info['id']);
            Redis('Guide')->setGuide($playerId, $info['guide_id'], $info, $expireTime);
        }
    }
}