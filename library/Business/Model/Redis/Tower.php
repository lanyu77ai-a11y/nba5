<?php
class Model_Redis_Tower extends Model_Redis_Base{
    /**
     * 玩家爬塔主表
     */
    const TABLE_PLAYER_TOWER = 'player_tower';

    /**
     * 玩家爬塔单期信息
     */
    const TABLE_PLAYER_TOWER_BATCH = 'player_tower_batch';

    /**
     * 玩家层级buff状态
     */
    const TABLE_PLAYER_TOWER_FLOOR = 'player_tower_floor';

    /**
     * 领取章节奖励
     */
    const TABLE_PLAYER_TOWER_CHAPTER_REWARD = 'player_tower_chapter_reward';

    /**
     * 玩家排行榜
     */
    const PLAYER_TOWER_RANK_LIST = 'player_tower_rank_list';

    /**
     * 通行证
     */
    const PLAYER_TOWER_PASSPORT_REWARD = 'player_tower_passport_reward';

    /**
     * 通行证玩家是否进过
     */
    const PLAYER_TOWER_PASSPORT_JOIN_LIST = 'player_tower_passport_join_list';


    /**
     * [getPlayerTower 获取玩家爬塔信息]
     * @param $playerId
     * @param $field
     * @return array|bool|int|string
     */
    public function getPlayerTower($playerId, $field){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_TOWER, $playerId));
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [setPlayerTower 保存玩家爬塔信息]
     * @param $playerId
     * @param $field
     * @param $expireTime
     */
    public function setPlayerTower($playerId, $field, $expireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_TOWER, $playerId));
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }


    /**
     * 获取玩家爬塔详细
     * @param $playerId
     * @param $batchNo
     * @param array $field
     * @return array|bool|int|string
     */
    public function getPlayerTowerBatch($playerId, $batchNo, $field){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_TOWER_BATCH, $playerId, $batchNo));
        return $this->getInfoByKey($key, $field);
    }

    /**
     * 添加玩家当期爬塔信息
     * @param $playerId
     * @param $batchNo
     * @param $data
     * @param $playerExpireTime
     */
    public function setPlayerTowerBatch($playerId, $batchNo, $data, $playerExpireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_TOWER_BATCH, $playerId, $batchNo));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /**
     * [getPlayerTowerFloor 获取随机的爬塔buff列表]
     * @param $playerId
     * @param $batchNo
     * @param $floor
     * @param $field
     * @return array|bool|int|string
     */
    public function getPlayerTowerFloor($playerId, $batchNo, $floor, $field){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_TOWER_FLOOR, $playerId, $batchNo, $floor));
        return $this->getInfoByKey($key, $field);
    }

    /**
     * 设置随机的爬塔buff列表
     * @param $playerId
     * @param $batchNo
     * @param $floor
     * @param $field
     * @param $playerExpireTime
     */
    public function setPlayerTowerFloor($playerId, $batchNo, $floor, $field, $playerExpireTime) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_TOWER_FLOOR, $playerId, $batchNo, $floor));
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $playerExpireTime);
    }


    /**
     * [getPlayerTowerChapterRewardInfo 获取领取的章节奖励]
     * @param $playerId
     * @param $chapterId
     * @param $field
     * @return array|bool|int|string
     */
    public function getPlayerTowerChapterRewardInfo($playerId, $chapterId, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_TOWER_CHAPTER_REWARD, $playerId, $chapterId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [pipePlayerTowerChapterReward 批量获取领取的章节奖励]
     * @param $playerId
     * @param $chapterIds
     * @param $field
     */
    public function pipePlayerTowerChapterReward($playerId, $chapterIds, $field){
        $keys = [];
        foreach ($chapterIds as $chapterId){
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_TOWER_CHAPTER_REWARD, $playerId, $chapterId]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * [savePlayerTowerChapterReward 保存玩家领取的章节奖励]
     * @param $playerId
     * @param $chapterId
     * @param $field
     */
    public function savePlayerTowerChapterReward($playerId, $chapterId, $field, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_TOWER_CHAPTER_REWARD, $playerId, $chapterId]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [savePlayerTowerRank 保存玩家排行名数据]
     * @param $serverId
     * @param $playerId
     * @param $towerId
     */
    public function savePlayerTowerRank($serverId, $playerId, $towerId) {
        $key = tt_create_rkey(array(self::PLAYER_TOWER_RANK_LIST, $serverId));
        $this->solidRedis->zAdd($key, $towerId, $playerId);
    }

    /**
     * [getPlayerPlayerTowerRankList 获取玩家排行名数据]
     * @param $serverId
     * @param $end
     * @return array|null
     */
    public function getPlayerPlayerTowerRankList($serverId, $end=-1) {
        $key = tt_create_rkey(array(self::PLAYER_TOWER_RANK_LIST, $serverId));
        return $this->solidRedis->zRevRange($key, 0, $end, true);
    }

    /**
     * ==================== 通行证 Start ====================
     */

    /**
     * 批量获取玩家等级领取详情
     * @param $batchNo
     * @param $levelIds
     * @param $playerId
     * @param $fields
     * @return array|false
     * @throws Exception
     */
    public function getPlayerTowerPassportInfos($batchNo, $levelIds, $playerId)
    {
        $keys = [];
        foreach ($levelIds as $levelId) {
            $keys[] = tt_create_rkey([self::PLAYER_TOWER_PASSPORT_REWARD, $batchNo, $levelId, $playerId]);
        }
        return $this->redis->pipeline($keys, 'hGetAll');
    }

    /**
     * 是否有领奖
     * @param $batchNo
     * @param $levelId
     * @param $playerId
     * @return bool
     */
    public function hasPlayerTowerPassportInfo($batchNo, $levelId, $playerId) {
        $key = tt_create_rkey([self::PLAYER_TOWER_PASSPORT_REWARD, $batchNo, $levelId, $playerId]);
        return $this->redis->exists($key);
    }

    /**
     * 添加玩家领取等级奖励
     * @param $batchNo
     * @param $levelId
     * @param $data
     * @param $playerId
     * @param $playerExpireTime
     */
    public function addPlayerTowerPassport($batchNo, $levelId, $data, $playerId, $playerExpireTime) {
        $key = tt_create_rkey([self::PLAYER_TOWER_PASSPORT_REWARD, $batchNo, $levelId, $playerId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /**
     * 记录玩家进入通行证
     * @param $batchNo
     * @param $playerId
     */
    public function addPlayerTowerPassportTime($batchNo, $playerId) {
        $key = tt_create_rkey([self::PLAYER_TOWER_PASSPORT_JOIN_LIST, $batchNo]);
        $this->solidRedis->sAdd($key, $playerId);
        $this->solidRedis->expire($key, 86400 * 8);
    }

    /**
     * 记录玩家进入通行证
     * @param $batchNo
     * @param $playerId
     * @return bool
     */
    public function getPlayerTowerPassportTime($batchNo, $playerId) {
        $key = tt_create_rkey([self::PLAYER_TOWER_PASSPORT_JOIN_LIST, $batchNo]);
        return $this->solidRedis->sIsMember($key, $playerId);
    }

}
