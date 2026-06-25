<?php
class Model_Redis_PassportCommon extends Model_Redis_Base {
    //通行证购买表
    const TABLE_PLAYER_PASSPORT_COMMON         = 'player_passport_common';
    //通行证奖励领取表
    const TABLE_PLAYER_PASSPORT_COMMON_REWARD  = 'player_passport_common_reward';


    /**
     * @desc    获取玩家血战到底通行证信息
     * @param   $playerId  int  玩家ID
     * @param   $period    int  期次
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerPassportInfo($playerId, $type, $period, $fields = array()){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_PASSPORT_COMMON, $playerId, $type, $period));
        return $this->getInfoByKey($key, $fields);
    }

    /**
     * @desc    设置玩家血战到底通行证信息
     * @param   $playerId      int      玩家ID
     * @param   $period        int      期次
     * @param   $data          array    要设置的信息
     * @param   $expireTime    int      有效期
     */
    public function setPlayerPassportInfo($playerId, $type, $period, $data, $expireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_PASSPORT_COMMON, $playerId, $type, $period));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc 获取玩家通行证领取信息
     * @param $playerId
     * @param $period
     * @param $rewardId
     * @param $fields
     * @return array|false|void
     * @throws Exception
     */
    public function getPlayerPassportRewardInfo($playerId, $period, $rewardId, $fields = []){
        $key = tt_create_rkey([self::TABLE_PLAYER_PASSPORT_COMMON_REWARD, $playerId, $period, $rewardId]);
        return $this->getInfoByKey($key, $fields);
    }

    /*
     * 批量获取玩家通行证领取信息
     */
    public function pipePlayerPassportReward($playerId, $period, $rewardIds, $field){
        $keys = [];
        foreach ($rewardIds as $rewardId){
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_PASSPORT_COMMON_REWARD, $playerId, $period, $rewardId]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * @desc 设置玩家通行证奖励信息
     * @param $playerId
     * @param $period
     * @param $rewardId
     * @param $data
     * @param $expireTime
     * @return void
     */
    public function setPlayerPassportRewardInfo($playerId, $period, $rewardId, $data, $expireTime) {
        $key = tt_create_rkey([self::TABLE_PLAYER_PASSPORT_COMMON_REWARD, $playerId, $period, $rewardId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

}
