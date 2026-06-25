<?php
class Model_Redis_Rank extends Model_Redis_Base {

    /**
     * 玩家段位战力集合（排行）
     */
    const RANK_SHOW_DATA_COLLECTION = 'rank_show_data_collection';

    /**
     * 玩家临时信息
     */
    const RANK_TEMP_PLAYER_INFO = 'rank_team_player_info';

    /**
     * 添加限时榜单
     * @param $rankKind
     * @param $childKind
     * @param $playerId
     * @param $score
     */
    public function addRankShowDataCollection($serverId, $rankKind, $childKind, $playerId, $score) {
        $key = tt_create_rkey([self::RANK_SHOW_DATA_COLLECTION, $serverId, $rankKind, $childKind]);
        $this->solidRedis->zAdd($key, $score, $playerId);
    }

    /**
     * 删除
     * @param $rankKind
     * @param $childKind
     */
    public function deleteRankShowDataCollection($serverId, $rankKind, $childKind) {
        $key = tt_create_rkey([self::RANK_SHOW_DATA_COLLECTION, $serverId, $rankKind, $childKind]);
        $this->solidRedis->delete($key);
    }

    /**
     * @param $rankKind
     * @param $childKind
     * @return array|void
     */
    public function getRankShowDataCollectionList($serverId, $rankKind, $childKind, $limit = 99) {
        $key = tt_create_rkey([self::RANK_SHOW_DATA_COLLECTION, $serverId, $rankKind, $childKind]);
        return $this->solidRedis->zRevRange($key, 0, $limit, true);
    }

    /**
     * 玩家详情快照
     * @param $rankKind
     * @param $playerId
     * @param $playerInfo
     */
    public function addTempPlayerInfo($rankKind, $playerId, $playerInfo) {
        $key = tt_create_rkey([self::RANK_TEMP_PLAYER_INFO, $rankKind, $playerId]);
        foreach (['titles', 'society_image'] as $field) {
            if(!empty($playerInfo[$field])) {
                $playerInfo[$field] = json_encode($playerInfo[$field]);
            }
        }
        $this->solidRedis->hMSet($key, $playerInfo);
        $this->solidRedis->expire($key, 86400);
    }

    /**
     * 获取玩家详情快照
     * @param $rankKind
     * @param $playerId
     * @return array|bool|int|string
     */
    public function getTempPlayerInfo($rankKind, $playerId) {
        $key = tt_create_rkey([self::RANK_TEMP_PLAYER_INFO, $rankKind, $playerId]);
        $playerInfo = $this->solidRedis->hGetAll($key);
        foreach (['titles', 'society_image'] as $field) {
            if(!empty($playerInfo[$field])) {
                $playerInfo[$field] = json_decode($playerInfo[$field], true);
            }
        }
        return $playerInfo;
    }
}