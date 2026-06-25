<?php
class Model_Redis_CoachLineup extends Model_Redis_Base {
    //玩家阵容表
    const TABLE_PLAYER_LINEUP       = 'player_coach_lineup';

    //玩家阵容卡牌表
    const TABLE_PLAYER_LINEUP_CARDS = 'player_coach_lineup_cards';

    //玩家阵容列表
    const TABLE_PLAYER_LINEUP_LIST  = 'player_coach_lineup_list';

    //玩家卡牌所在阵容集合
    const PLAYER_CARDS_LINEUP_LIST  = 'player_coach_cards_lineup_list';

    /**
     * @desc 获取阵容信息
     * @param $id
     * @param array $fields
     * @return int|mixed
     */
    public function getLineupInfo($id, array $fields = array()){
        $playerLineupKey = tt_create_rkey(array(self::TABLE_PLAYER_LINEUP, $id));
        return $this->getInfoByKey($playerLineupKey, $fields);
    }

    public function getLineupInfos($ids, array $fields = array()){
        $keys = [];
        foreach ($ids as $id) {
            $keys[] = tt_create_rkey(array(self::TABLE_PLAYER_LINEUP, $id));
        }
        return $this->redis->pipeline($keys, 'hMGet', $fields);
    }

    public function pGetLineupInfo($id, array $hashKeys) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_LINEUP, $id));
        $this->redis->addPipelineKeys($key, $hashKeys);
    }

    /**
     * @desc 保存玩家阵容信息
     * @param $id
     * @param $fields
     * @param $expireTime
     * @return int|mixed
     */
    public function setLineupInfo($id, $fields, $expireTime = 0){
        $playerLineupKey = tt_create_rkey(array(self::TABLE_PLAYER_LINEUP, $id));
        $this->redis->hMSet($playerLineupKey, $fields);
        if($expireTime) {
            $this->redis->expireAt($playerLineupKey , $expireTime);
        }
    }

    /**
     * @desc 获取阵容指定位置卡牌信息
     * @param $lineupId int 阵容id
     * @param $pos      int 位置
     * @param array $fields
     * @return int|mixed
     */
    public function getLineupCardsInfo($lineupId, $pos, array $fields = array()){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_LINEUP_CARDS, $lineupId, $pos));
        return $this->getInfoByKey($key, $fields);
    }

    /**
     * @param $lineupId
     * @param $poss
     * @param array $fields
     * @return array|false|null
     * @throws Exception
     */
    public function getLineupCardsInfos($lineupId, $poss, array $fields=[]) {
        $keys = [];
        foreach ($poss as $pos) {
            $keys[] = tt_create_rkey(array(self::TABLE_PLAYER_LINEUP_CARDS, $lineupId, $pos));
        }
        if (empty($fields)){
            return $this->redis->pipeline($keys, 'hGetAll');
        }else{
            return $this->redis->pipeline($keys, 'hMGet', $fields);
        }
    }

    /**
     * @desc 设置阵容指定位置卡牌信息
     * @param $lineupId int 阵容id
     * @param $pos      int 阵容位置
     * @param $fields
     * @param $expireTime
     * @return int|mixed
     */
    public function setLineupCardsInfo($lineupId, $pos, $fields, $expireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_LINEUP_CARDS, $lineupId, $pos));
        $this->redis->hMSet($key, $fields);
        if($expireTime) {
            $this->redis->expireAt($key , $expireTime);
        }
    }

    /**
     * @desc 删除阵容指定位置卡牌信息
     * @param $lineupId int 阵容id
     * @param $pos      int 阵容位置
     * @return int|mixed
     */
    public function delLineupCardsInfo($lineupId, $pos){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_LINEUP_CARDS, $lineupId, $pos));
        $this->redis->delete($key);
    }

    /**
     * @desc 获取玩家类型阵容列表
     * @param $playerId
     * @param $type
     * @param $score
     * @param $member
     * @param $expireTime
     * @return array|void
     */
    public function setPlayerTypeLineupList($playerId, $type, $score, $member, $expireTime){
        $typeLineupListKey = tt_create_rkey(array(self::TABLE_PLAYER_LINEUP_LIST, $playerId, $type));
        $this->redis->zAdd($typeLineupListKey, $score, $member);
        if($expireTime) {
            $this->redis->expireAt($typeLineupListKey, $expireTime);
        }

    }

    /**
     * @desc获取玩家类型阵容列表
     * @param $playerId
     * @param $type
     * @param $withScores
     * @return array|void
     */
    public function getPlayerTypeLineupList($playerId, $type, $withScores = false){
        $typeLineupListKey = tt_create_rkey(array(self::TABLE_PLAYER_LINEUP_LIST, $playerId, $type));
        $result = $this->redis->zRange($typeLineupListKey, 0, -1, $withScores);
        return $result;
    }


    /**
     * @desc 获取玩家卡牌所在阵容列表
     * @param $playerId
     * @param $playerCardsId
     * @return array|bool|int|string
     */
    public function getPlayerCardsLineupList($playerId, $playerCardsId){
        $key = tt_create_rkey(array(self::PLAYER_CARDS_LINEUP_LIST, $playerId));
        return $this->redis->hGet($key, $playerCardsId, true);
    }

    /**
     * @desc 保存玩家卡牌所在阵容列表
     * @param $playerId
     * @param $playerCardsId
     * @param $lineupList
     * @param $expireTime
     * @return array|bool|int|string
     */
    public function setPlayerCardsLineupList($playerId, $playerCardsId, $lineupList, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_CARDS_LINEUP_LIST, $playerId));
        $this->redis->hSet($key, $playerCardsId, $lineupList, true);
        if($expireTime) {
            $this->redis->expireAt($key, $expireTime);
        }
    }

    /**
     * @desc 删除玩家卡牌所在阵容列表
     * @param $playerId
     * @param $playerCardsId
     * @return array|bool|int|string
     */
    public function delPlayerCardsLineupList($playerId, $playerCardsId){
        $key = tt_create_rkey(array(self::PLAYER_CARDS_LINEUP_LIST, $playerId));
        $this->redis->hDel($key, $playerCardsId);
    }
}
