<?php
class Model_Redis_Ad extends Model_Redis_Base {
    const TABLE_AD = 'player_ad_batch';

    const AD_DIALOG = 'player_ad_dialog';

    /*
     * 获取观影记录
     */
    public function getPlayerAdInfo($playerId, $adId, $batch, $field=[]){
        $key = tt_create_rkey([self::TABLE_AD, $playerId, $adId, $batch]);
        if(empty($field)){
            return $this->redis->hGetAll($key);
        }
        return $this->getInfoByKey($key, $field);
    }

    /*
     * 批量获取观影记录
     */
    public function pipePlayerAdInfo($playerId, $adIds, $batch, $field){
        $keys = [];
        foreach ($adIds as $adId){
            $keys[] = tt_create_rkey([self::TABLE_AD, $playerId, $adId, $batch]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /*
     * 观影次数
     */
    public function incrPlayerAdInfo($playerId, $adId, $batch, $field, $value){
        $key = tt_create_rkey([self::TABLE_AD, $playerId, $adId, $batch]);
        return $this->redis->hIncrBy($key, $field, $value);
    }

    /*
     * 保存观影记录
     */
    public function savePlayerAdInfo($playerId, $adId, $batch, $data, $playerExpireTime){
        $key = tt_create_rkey([self::TABLE_AD, $playerId, $adId, $batch]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /*
     * 获取点击次数
     */
    public function getPlayerAdDialogNum($playerId, $dayBatch){
        $key = tt_create_rkey([self::AD_DIALOG, $playerId, $dayBatch]);
        return (int)$this->getInfoByKey($key, ['num'])['num'];
    }

    /*
     * 保存点击次数
     */
    public function setPlayerAdDialogNum($playerId, $dayBatch, $num){
        $key = tt_create_rkey([self::AD_DIALOG, $playerId, $dayBatch]);
        $this->redis->hIncrBy($key, 'num', $num);
        $this->redis->expire($key, 86400*2);
    }

}
