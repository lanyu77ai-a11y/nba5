<?php
class Model_Redis_ActivityCollectFont extends Model_Redis_Base {

    /**
     * 玩家集字活动详情
     */
    const PLAYER_ACTIVITY_COLLECT_FONT = 'player_activity_collect_font';

    /**
     * 获取兑换奖励次数
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $collectFontId
     * @return array|bool|int|string
     */
    public function getPlayerCollectExchange($activityId, $batchNo, $playerId, $collectFontId) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_COLLECT_FONT, $activityId, $batchNo, $playerId, $collectFontId));
        return (int)$this->redis->hGet($key, 'num');
    }

    /**
     * 添加兑换奖励次数
     * @param $activityId
     * @param $batchNo
     * @param $playerId
     * @param $collectFontId
     * @param $data
     * @param $expireTime
     */
    public function setPlayerCollectExchange($activityId, $batchNo, $playerId, $collectFontId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_COLLECT_FONT, $activityId, $batchNo, $playerId, $collectFontId));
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
     * @param $collectFontId
     * @param $data
     * @param $expireTime
     */
    public function reloadPlayerCollectExchange($activityId, $batchNo, $playerId, $collectFontId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_ACTIVITY_COLLECT_FONT, $activityId, $batchNo, $playerId, $collectFontId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }


}
