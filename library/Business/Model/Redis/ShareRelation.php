<?php

/**
 * @Notes:分享关系
 * @Interface Model_Redis_ShareRelation
 * @author: Lvzhaoxing
 * @Time: 2023/8/21   13:43
 */
class Model_Redis_ShareRelation extends Model_Redis_Base {

    const TABLE_PLAYER_SHARE_RELATION = 'player_share_relation';//分享关系表


    /**
     * [getShareRelationInfo 获取被邀请人的关系]
     * @param $playerId
     * @param $field
     * @return array|bool|int|string
     * @Author: Lvzhaoxing
     * @Time: 2023/8/21   14:08
     */
    public function getShareRelationInfo($playerId,$batchNo, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_SHARE_RELATION, $playerId, $batchNo]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [setShareRelation 保存被邀请人的关系]
     * @param $playerId
     * @param $field
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2023/8/21   14:10
     */
    public function setShareRelation($playerId, $batchNo, $field, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_SHARE_RELATION, $playerId, $batchNo]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }
}
