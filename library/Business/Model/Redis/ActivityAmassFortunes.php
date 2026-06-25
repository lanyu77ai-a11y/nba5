<?php

class Model_Redis_ActivityAmassFortunes extends Model_Redis_Base {
    /**
     * 玩家参与招财进宝表
     */
    const TABLE_PLAYER_ACTIVITY_AMASS_FORTUNES = 'player_activity_amass_fortunes';

    //中将名单
    const PLAYER_ACTIVITY_AMASS_FORTUNES_ROLL_LIST = 'player_activity_amass_fortunes_roll_list';


    /**
     * [getPlayerActivityAmassFortunes 获取参与招财进宝记录]
     * @param $playerId
     * @param $gachaponId
     * @param array $field
     * @return array|bool|int|string
     * @Author: Lvzhaoxing
     * @Time: 2024/1/22   13:21
     */
    public function getPlayerActivityAmassFortunes($playerId,$activityId, $field=[]){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_AMASS_FORTUNES, $playerId, $activityId]);
        return $this->getInfoByKey($key, $field);
    }


    /**
     * [setPlayerActivityAmassFortunes 保存参与招财进宝记录]
     * @param $playerId
     * @param $field
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/1/22   15:25
     */
    public function setPlayerActivityAmassFortunes($playerId, $activityId, $field, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_AMASS_FORTUNES, $playerId, $activityId]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * [pushPlayerActivityAmassFortunesRollList 中奖名单]
     * @param $serverId
     * @param $activityId
     * @param $value json_encode["player_name":"xx", "send_buy_num":97]
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2024/1/25   16:07
     */
    public function pushPlayerActivityAmassFortunesRollList($serverId, $activityId, $value, $expireTime){
        $key = tt_create_rkey([self::PLAYER_ACTIVITY_AMASS_FORTUNES_ROLL_LIST, $serverId, $activityId]);
        $this->solidRedis->lPush($key, $value);
        $this->solidRedis->expireAt($key, $expireTime+7*86400);
    }

    /**
     * [rangePlayerActivityAmassFortunesRollList 获取中奖名单]
     * @param $serverId
     * @param $activityId
     * @return array
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/1/25   16:20
     */
    public function rangePlayerActivityAmassFortunesRollList($serverId, $activityId){
        $key = tt_create_rkey([self::PLAYER_ACTIVITY_AMASS_FORTUNES_ROLL_LIST, $serverId, $activityId]);
        return $this->solidRedis->lRange($key, 0, 9);
    }
}
