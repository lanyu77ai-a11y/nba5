<?php
class Model_Redis_Guide extends Model_Redis_Base {

    /**
     * 引导表
     */
    const TABLE_GUIDE = 'player_guide';

    /**
     * 批量获取新手引导
     * @param $playerId
     * @param $guideIds
     * @return array
     * @throws Exception
     */
    public function getGuides($playerId, $guideIds){
        $keys = [];
        foreach ($guideIds as $guideId) {
            $keys[] = tt_create_rkey([self::TABLE_GUIDE, $playerId, $guideId]);
        }
        return $this->redis->pipeline($keys, 'hGet', 'finish_time');
    }

    /**
     * @param $playerId
     * @param $guideId
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getGuide($playerId, $guideId, $fields = array()) {
        $key = tt_create_rkey([self::TABLE_GUIDE, $playerId, $guideId]);
        return $this->getInfoByKey($key, $fields);
    }

    /**
     * @param $playerId
     * @param $guide
     * @param $fields
     * @param $expireTime
     */
    public function setGuide($playerId, $guide, $fields, $expireTime){
        $key = tt_create_rkey([self::TABLE_GUIDE, $playerId, $guide]);
        $this->redis->hMSet($key, $fields);
        $this->redis->expireAt($key, $expireTime);
    }
}