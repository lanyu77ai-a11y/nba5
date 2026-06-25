<?php
class Model_Redis_Skill extends Model_Redis_Base {

    const PLAYER_CARDS_SKILL_KEY = 'player_cards_skill';//玩家卡牌技能表
    const PLAYER_SKILL_KEY       = 'player_skill';//玩家技能表
    const PLAYER_SKILL_LIST_KEY  = 'player_skill_list';//玩家技能列表

    /**
     * @desc 获取新的玩家技能id
     * @return int
     */
    public function getNewPlayerSkillId() {
        return $this->getCreateId(self::PLAYER_SKILL_KEY);
    }

    /**
     * @desc    获取玩家卡牌技能信息
     * @param   $cardsId   int  玩家卡牌id
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerCardsSkillInfo($cardsId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_CARDS_SKILL_KEY, $cardsId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @param $cardsIds
     * @param $fields
     * @return array|false|null
     * @throws Exception
     */
    public function getPlayerCardsSkillInfos($cardsIds, $fields) {
        $keys = [];
        foreach ($cardsIds as $cardsId) {
            $keys[] = tt_create_rkey(array(self::PLAYER_CARDS_SKILL_KEY, $cardsId));
        }
        return $this->redis->pipeline($keys, 'hMGet', $fields);
    }

    /**
     * @desc    设置玩家卡牌技能信息
     * @param   $cardsId       int      玩家卡牌id
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerCardsSkillInfo($cardsId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_CARDS_SKILL_KEY, $cardsId));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }


    /**
     * @desc    删除玩家卡牌技能信息
     * @param   $cardsId       int      玩家卡牌id
     */
    public function delPlayerCardsSkillInfo($cardsId){
        $key = tt_create_rkey(array(self::PLAYER_CARDS_SKILL_KEY, $cardsId));
        $this->redis->delete($key);
    }

    /**
     * @desc    获取玩家技能信息
     * @param   $id        int  ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerSkillInfo($id, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_SKILL_KEY, $id));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    获取玩家技能信息s
     * @param   $ids       array  ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerSkillInfos($ids, $fields){
        $keys = [];
        foreach ($ids as $id) {
            $keys[] = tt_create_rkey(array(self::PLAYER_SKILL_KEY, $id));
        }
        return $this->redis->pipeline($keys, 'hMGet', $fields);
    }

    /**
     * @desc 获取玩家技能信息(一次获取多个)
     * @param $ids
     * @param array $fields
     * @return array|false|null
     * @throws Exception
     */
    public function getPlayerSkillInfoMore($ids, array $fields) {
        $keys = [];
        foreach ($ids as $id) {
            $keys[] = tt_create_rkey(array(self::PLAYER_SKILL_KEY, $id));
        }
        return $this->redis->pipeline($keys, 'hMGet', $fields);
    }

    /**
     * @desc    设置玩家技能信息
     * @param   $id            int      ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerSkillInfo($id, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_SKILL_KEY, $id));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    删除玩家技能信息
     * @param   $id  int  ID
     */
    public function delPlayerSkillInfo($id){
        $key = tt_create_rkey(array(self::PLAYER_SKILL_KEY, $id));
        $this->redis->delete($key);
    }

    /**
     * @desc 添加玩家技能列表
     * @param $playerId
     * @param $playerSkillId
     * @param $staticSkillId
     * @param $ttl
     */
    public function addPlayerSkillList($playerId, $playerSkillId, $staticSkillId, $ttl) {
        $key = tt_create_rkey(array(self::PLAYER_SKILL_LIST_KEY, $playerId));
        $this->redis->zAdd($key, $staticSkillId, $playerSkillId);

        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 获取玩家技能列表
     * @param $playerId
     * @param int $start
     * @param int $end
     * @return array|void
     */
    public function getPlayerSkillList($playerId, $start = 0, $end = -1) {
        $key = tt_create_rkey(array(self::PLAYER_SKILL_LIST_KEY, $playerId));
        return $this->redis->zRevRange($key, $start, $end);
    }

    /**
     * @desc 删除玩家技能列表
     * @param $playerId
     * @param $playerSkillId
     */
    public function remPlayerSkillList($playerId, $playerSkillId){
        $key = tt_create_rkey(array(self::PLAYER_SKILL_LIST_KEY, $playerId));
        $this->redis->zRem($key ,$playerSkillId);
    }
}
