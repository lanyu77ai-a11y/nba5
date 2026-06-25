<?php
class Model_Redis_Preview extends Model_Redis_Base{

    const TABLE_PLAYER_PREVIEW = 'player_preview';//玩家领取记录

    /**
     * [getPlayerPreview 获取领奖记录]
     * @param $playerId
     * @param $previewId
     * @param $field
     * @return array|bool|int|string
     * @Time: 2025/3/25   17:59
     */
    public function getPlayerPreview($playerId, $previewId, $field){
        $key = tt_create_rkey([self::TABLE_PLAYER_PREVIEW, $playerId, $previewId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [pipePlayerPreview 批量获取领奖记录]
     * @param $playerId
     * @param $previewIds
     * @param $field
     * @return array|bool|int|string
     * @Time: 2025/3/25   18:00
     */

    public function pipePlayerPreview($playerId, $previewIds, $field){
        $keys = [];
        foreach ($previewIds as $previewId){
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_PREVIEW, $playerId, $previewId]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * [savePlayerPreview 保存领奖记录]
     * @param $playerId
     * @param $previewId
     * @param $data
     * @param $playerExpireTime
     * @Time: 2025/3/25   18:00
     */
    public function savePlayerPreview($playerId, $previewId, $data, $playerExpireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_PREVIEW, $playerId, $previewId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }
}