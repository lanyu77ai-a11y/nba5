<?php
//玩家卡牌专精训练
class Model_Redis_CardTraining extends Model_Redis_Base {
    const PLAYER_CARD_TRAINING             = 'player_card_training';
    const PLAYER_CARD_TRAINING_CARD         = 'player_card_training_card';
    const PLAYER_CARD_TRAINING_ATTR         = 'player_card_training_attr';
    const PLATER_CARD_TRAINING_ATTR_TEMP_LIST   = 'player_card_training_attr_temp_list';//随机后的临时数据


    /**
     * @desc    获取玩家卡牌球员特训信息
     * @param   $fields         array
     * @return  array|bool|int|string
     */
    public function getPlayerTrainingInfo($playerId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_CARD_TRAINING, $playerId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }
    /**
     * @desc    设置玩家卡牌球员特训信息
     * @param   $data //要设置的数据
     */
    public function setPlayerTrainingInfo($playerId, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_CARD_TRAINING, $playerId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc    获取玩家卡牌球员特训属性信息
     * @param   $cardsId        int     玩家卡牌ID
     * @param   $areaId         int     球员特训区域ID
     * @param   $fields         array
     * @param   $playerId       int     玩家ID
     * @return  array|bool|int|string
     */
    public function getPlayerTrainingAttrInfo($cardsId, $areaId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_CARD_TRAINING_ATTR, $cardsId, $areaId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }
    /**
     * @desc    设置玩家卡牌球员特训属性信息
     * @param   $cardsId         int    玩家卡牌ID
     * @param   $areaId          int    球员特训区域ID
     * @param   $data            array  要设置的数据
     * @param   $playerId        int    玩家ID
     */
    public function setPlayerTrainingAttrInfo($cardsId, $areaId, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_CARD_TRAINING_ATTR, $cardsId, $areaId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc 清空玩家卡牌球员特训属性信息
     * @param $cardsId
     * @param $areaId
     */
    public function delPlayerTrainingAttrInfo($cardsId, $areaId){
        $key = tt_create_rkey(array(self::PLAYER_CARD_TRAINING_ATTR, $cardsId, $areaId));
        $this->redis->delete($key);
    }

    /**
     * @desc    获取玩家卡牌临时特训属性信息
     * @param   $cardsId        int 玩家卡牌ID
     * @param   $fields         array
     * @return  array|bool|int|string
     */
    public function getPlayerTempTrainingAttrInfo($cardsId, $fields = array()){
        $key = tt_create_rkey(array(self::PLATER_CARD_TRAINING_ATTR_TEMP_LIST, $cardsId));
        $result = $this->redis->get($key, $fields);
        if (!empty($result)){
            $result = json_decode($result, true);
        }
        return $result;
    }
    /**
     * @desc    设置玩家卡牌临时特训属性信息
     * @param   $cardsId         int 玩家卡牌ID
     * @param   $data            array   要设置的数据
     * @Ex
     */
    public function setPlayerTempTrainingAttrInfo($cardsId, $data){
        $key = tt_create_rkey(array(self::PLATER_CARD_TRAINING_ATTR_TEMP_LIST, $cardsId));
        $this->redis->set($key, json_encode($data));
        $this->redis->expire($key, 86400);//保留24小时
    }

    /**
     * @desc    删除玩家卡牌临时特训属性信息
     * @param   $cardsId         int 玩家卡牌ID
     */
    public function delPlayerTempTrainingAttrInfo($cardsId){
        $key = tt_create_rkey(array(self::PLATER_CARD_TRAINING_ATTR_TEMP_LIST, $cardsId));
        $this->redis->delete($key);
    }

    /**
     * @desc    获取玩家卡牌球员特训卡牌信息
     * @param   $cardsId        int 玩家卡牌ID
     * @param   $fields         array
     * @return  array|bool|int|string
     */
    public function getPlayerTrainingCardInfo($cardsId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_CARD_TRAINING_CARD, $cardsId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }
    /**
     * @desc    设置玩家卡牌球员特训卡牌信息
     * @param   $cardsId         int     玩家卡牌ID
     * @param   $data            array   要设置的数据
     */
    public function setPlayerTrainingCardInfo($cardsId, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_CARD_TRAINING_CARD, $cardsId));
        if(isset($data['total_used_count'])) {
            // total_used_count 是保底计数，沿用旧专精逻辑，每次提升自增。
            $this->redis->hIncrBy($key, 'total_used_count', $data['total_used_count']);
            unset($data['total_used_count']);
        }
        if(isset($data['return_rewards'])) {
            // return_rewards 存储累计原始消耗，格式为 rewards 三元组数组。
            // 这里做同类型同道具合并，避免每次提升都追加一条导致数据越来越长。
            // 返还比例不在 Redis 层计算，由业务层读取 parameter 743 后统一处理。
            $oldReturnRewards = $this->redis->hGet($key, 'return_rewards');
            $oldReturnRewards = !empty($oldReturnRewards) ? json_decode($oldReturnRewards, true) : array();
            $oldReturnRewards = !empty($oldReturnRewards) ? $oldReturnRewards : array();
            $returnRewards = is_array($data['return_rewards']) ? $data['return_rewards'] : json_decode($data['return_rewards'], true);
            $returnRewards = !empty($returnRewards) ? $returnRewards : array();
            foreach ($returnRewards as $reward) {
                list($itemType, $itemId, $num) = $reward;
                $found = false;
                foreach ($oldReturnRewards as &$oldReward) {
                    if ($oldReward[0] == $itemType && $oldReward[1] == $itemId) {
                        $oldReward[2] += $num;
                        $found = true;
                        break;
                    }
                }
                if (!$found) {
                    $oldReturnRewards[] = $reward;
                }
            }
            unset($oldReward);
            $data['return_rewards'] = json_encode($oldReturnRewards);
        }

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc 清空玩家卡牌球员特训卡牌信息
     * @param $cardsId
     */
    public function delPlayerTrainingCardInfo($cardsId){
        // 重置潜能和潜能继承清空来源卡时使用，避免 total_used_count/return_rewards 残留。
        $key = tt_create_rkey(array(self::PLAYER_CARD_TRAINING_CARD, $cardsId));
        $this->redis->delete($key);
    }

    public function reloadPlayerTrainingCardInfo($cardsId, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_CARD_TRAINING_CARD, $cardsId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

}
