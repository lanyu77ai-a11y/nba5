<?php
class Model_Redis_PlayerFantasy extends Model_Redis_Base {
    const FANTASY_PLAYER_ROOM_LIST_REWARD_KEY          = 'fantasy_player_room_list_reward';//玩家房间奖励列表(原 cache:room_list_reward)

    /**
     * @desc 获取玩家房间奖励数量
     * @param $serverId
     * @param $playerId
     * @return int
     */
    public function getPlayerRoomRewardTotal($serverId, $playerId){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_ROOM_LIST_REWARD_KEY, $serverId, $playerId));
        return $this->redis->zCard($key);
    }

    /**
     * @desc 获取玩家房间奖励列表
     * @param $serverId
     * @param $playerId
     * @param $start
     * @param $end
     * @return array|void
     */
    public function getPlayerRoomRewardList($serverId, $playerId, $start, $end){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_ROOM_LIST_REWARD_KEY, $serverId, $playerId));
        return $this->redis->zRange($key, $start, $end);
    }

    /**
     * @desc 添加玩家房间奖励列表
     * @param $serverId
     * @param $playerId
     * @param $index
     * @param $info
     * @param $ttl
     */
    public function addPlayerRoomRewardList($serverId, $playerId, $index, $info, $ttl){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_ROOM_LIST_REWARD_KEY, $serverId, $playerId));
        $this->redis->zAdd($key, $index, $info);
        $this->redis->expire($key, $ttl);
    }

    /**
     * @param $serverId
     * @param $playerId
     */
    public function deletePlayerRoomRewardList($serverId, $playerId){
        $key = tt_create_rkey(array(self::FANTASY_PLAYER_ROOM_LIST_REWARD_KEY, $serverId, $playerId));
        $this->redis->delete($key);
    }
}
