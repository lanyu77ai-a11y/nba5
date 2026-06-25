<?php
class Model_Redis_PlayerBag extends Model_Redis_Base {
    /**
     * 玩家背包表
     * @var string
     */
    const TABLE_BAG = 'player_bag';

    /**
     * 玩家活动背包表
     */
    const TABLE_BAG_BATCH = 'player_bag_batch';

    /**
     * 玩家背包排序
     */
    const TABLE_BAG_SORT_LIST = 'player_bag_sort_list';


    /**
     * 玩家掉落手气值
     */
    const TABLE_DROP = 'player_drop';

    /**
     * @param $playerId
     * @param $itemId
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getBagInfo($playerId, $itemId, array $fields = array()) {
        $key = tt_create_rkey(array(self::TABLE_BAG, $playerId, $itemId));
        return $this->getInfoByKey($key, $fields);
    }

    /**
     * [pipePlayerBag 批量获取道具]
     * @param $playerId
     * @param $itemIds
     * @param $field
     * @return array|false|null
     * @throws Exception
     * @Time: 2025/1/6   11:49
     */
    public function pipePlayerBag($playerId, $itemIds, $field){
        $keys = [];
        foreach ($itemIds as $itemId){
            $keys[] = tt_create_rkey([self::TABLE_BAG, $playerId, $itemId]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * @param $playerId
     * @param $itemId
     * @param array $fields
     * @param $expireTime
     */
    public function setBagInfo($playerId, $itemId, array $fields, $expireTime) {
        $key = tt_create_rkey(array(self::TABLE_BAG, $playerId, $itemId));
        $this->redis->hMSet($key, $fields);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @param $playerId
     * @param $itemId
     * @param $num
     * @param $expireTime
     */
    public function addNum($playerId, $itemId, $num, $expireTime) {
        $key = tt_create_rkey(array(self::TABLE_BAG, $playerId, $itemId));
        $this->redis->hIncrBy($key, 'num', $num);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 删除道具信息
     * @param $playerId
     * @param $itemId
     * @return void
     */
    public function delBagInfo($playerId, $itemId) {
        $key = tt_create_rkey(array(self::TABLE_BAG, $playerId, $itemId));
        $this->redis->delete($key);
    }

    /**
     * @param $playerId
     * @param $itemId
     * @param $num
     * @param $expireTime
     */
    public function reduceNum($playerId, $itemId, $num, $expireTime) {
        $this->addNum($playerId, $itemId, -$num, $expireTime);
    }

    /**
     * @param $playerId
     * @param $itemId
     * @param $sort
     * @param $expireTime
     */
    public function addSort($playerId, $itemId, $sort, $expireTime) {
        $key = tt_create_rkey(array(self::TABLE_BAG_SORT_LIST, $playerId));
        $this->redis->zAdd($key, $sort, $itemId);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 获取道具列表（排序）
     * @param $playerId
     * @return array|void
     */
    public function getItemSortList($playerId, $withScores = false) {
        $key = tt_create_rkey(array(self::TABLE_BAG_SORT_LIST, $playerId));
        return $this->redis->zRange($key, 0, -1, $withScores);
    }

    /**
     * 设置玩家宝箱掉落手气值
     * @param $dropId
     * @param $playerId
     * @param $data
     * @param $expireTime
     */
    public function setDrop($playerId, $dropId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::TABLE_DROP, $playerId, $dropId));
        $this->redis->hMset($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 获得玩家宝箱掉落手气值
     * @param $dropId
     * @param $playerId
     * @param $fields
     * @return int
     */
    public function getDrop($playerId, $dropId, $fields) {
        $key = tt_create_rkey(array(self::TABLE_DROP, $playerId, $dropId));
        return $this->getInfoByKey($key, $fields);
    }

    /**
     * 删除背包道具（过期）
     * @param $playerId
     * @return array|void
     */
    public function deleteItem($playerId, $itemId) {
        $key = tt_create_rkey(array(self::TABLE_BAG_SORT_LIST, $playerId));
        $this->redis->zRem($key, $itemId);
        $playerBagkey = tt_create_rkey(array(self::TABLE_BAG, $playerId, $itemId));
        $this->redis->delete($playerBagkey);
    }

    /**
     * 批次号道具
     * @param $playerId
     * @param $itemId
     * @param $batchNo
     * @param $fields
     * @return array|bool|int|string
     */
    public function getBatchItemInfo($playerId, $itemId, $batchNo, $fields) {
        $key = tt_create_rkey([self::TABLE_BAG_BATCH, $playerId, $itemId, $batchNo]);
        return $this->redis->hMGet($key, $fields);
    }

    /**
     * [pipePlayerBag 批量获取批次号道具]
     * @param $playerId
     * @param $itemIds
     * @param $field
     * @return array|false|null
     * @throws Exception
     * @Time: 2025/1/6   11:49
     */
    public function pipePlayerBatchBag($playerId, $itemIds, $batchNo, $field){
        $keys = [];
        foreach ($itemIds as $itemId){
            $keys[] = tt_create_rkey([self::TABLE_BAG_BATCH, $playerId, $itemId, $batchNo]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * 批次号道具
     * @param $playerId
     * @param $itemId
     * @param $batchNo
     * @param $fields
     * @param $expireAtTime
     */
    public function setBatchItemInfo($playerId, $itemId, $batchNo, $fields, $expireAtTime) {
        $key = tt_create_rkey([self::TABLE_BAG_BATCH, $playerId, $itemId, $batchNo]);
        $this->redis->hMSet($key, $fields);
        $this->redis->expireAt($key, $expireAtTime);
    }

    /**
     * 批次号道具
     * @param $playerId
     * @param $itemId
     * @param $batchNo
     * @param $num
     * @param $expireAtTime
     */
    public function incrBatchItemNum($playerId, $itemId, $batchNo, $num, $expireAtTime) {
        $key = tt_create_rkey([self::TABLE_BAG_BATCH, $playerId, $itemId, $batchNo]);
        $this->redis->hIncrBy($key, 'num', $num);
        $this->redis->expireAt($key, $expireAtTime);
    }
}