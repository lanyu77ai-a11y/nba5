<?php
class Model_Redis_Collect extends Model_Redis_Base {
    const TABLE_PLAYER_COLLECT = 'player_collect';

    const PLAYER_COLLECT_LIST = 'player_collect_list';

    public function getPlayerCollectList($playerId, $batchNo, $collectId) {
        $key = tt_create_rkey([self::PLAYER_COLLECT_LIST, $playerId, $batchNo, $collectId]);
        return $this->redis->sMembers($key);
    }

    public function setPlayerCollect($playerId, $batchNo, $collectId, $cardNums, $expireAtTime) {
        foreach ($cardNums as $cardId => $num) {
            $key = tt_create_rkey([self::TABLE_PLAYER_COLLECT, $playerId, $batchNo, $collectId, $cardId]);
            $this->redis->hIncrBy($key, 'num', $num);
            $this->redis->expireAt($key, $expireAtTime);
        }
    }

    public function setPlayerCollectList($playerId, $batchNo, $collectId, $cardNums, $expireAtTime) {
        $key = tt_create_rkey([self::PLAYER_COLLECT_LIST, $playerId, $batchNo, $collectId]);
        foreach ($cardNums as $cardId => $num) {
            $this->redis->sAdd($key, $cardId);
        }
        $this->redis->expireAt($key, $expireAtTime);
    }
}
