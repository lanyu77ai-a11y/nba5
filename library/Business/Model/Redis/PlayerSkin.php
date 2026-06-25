<?php
class Model_Redis_PlayerSkin extends Model_Redis_Base {
    /**
     * 玩家拥有的所有的皮肤列表 skinID:skinTime
     * @var string
     */
    const PLAYER_SKIN_LIST = 'player_skin_list';

    /**
     * 玩家皮肤装备列表 skinID:pCid
     * @var string
     */
    const PLAYER_SKIN_APPLY_LIST = 'player_skin_apply_list';

    /**
     * 玩家获取不同类型永久皮肤数量 skinType:typeNum
     * @var string
     */
    const PLAYER_SKIN_TYPE_PERMANENT_LIST = 'player_skin_type_permanent_list';

    /**
     * 玩家获取的不同类型不同位置皮肤 skinID:sort
     */
    const PLAYER_SKIN_TYPE_POS_LIST = 'player_skin_type_pos_list';

    /**
     * 玩家皮肤奖励领取信息
     * @var string
     */
    const PLAYER_SKIN_REWARD = 'player_skin_reward';

    /**
     * 玩家卡牌皮肤红点
     * @var string
     */
    const PLAYER_SKIN_RED = 'player_card_skin_red';

    /**
     * @param $playerId
     * @param $skinId
     * @return array|bool|int|string
     */
    public function getPlayerSkinList($skinId, $playerId) {
        $key = tt_create_rkey(array(self::PLAYER_SKIN_LIST, $playerId));
        return $this->redis->zScore($key, $skinId);
    }

    /**
     * @param $playerId
     * @param $itemId
     * @param array $fields
     * @param $expireTime
     */
    public function getPlayerSkinApplyList($skinId, $playerId) {
        $key = tt_create_rkey(array(self::PLAYER_SKIN_APPLY_LIST, $skinId, $playerId));
        return $this->redis->zScore($key, $skinId);
    }

    /**
     * @param $skinId
     * @param $playerId
     * @return int|void
     */
    public function remPlayerSkinApplyList($skinId, $playerId) {
        $key = tt_create_rkey(array(self::PLAYER_SKIN_APPLY_LIST, $skinId, $playerId));
        return $this->redis->zRem($key, $skinId);
    }

    /**
     * @param $playerId
     * @param $itemId
     * @param $num
     * @param $expireTime
     */
    public function addNum($skinId, $playerId) {
        $key = tt_create_rkey(array(self::PLAYER_SKIN_RED, $skinId, $playerId));
        $this->redis->hIncrBy($key, 'num', $num);
    }
}