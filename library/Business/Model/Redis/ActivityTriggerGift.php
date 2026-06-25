<?php
class Model_Redis_ActivityTriggerGift extends Model_Redis_Base {
    //玩家触发式礼包ID集合
    //const PLAYER_TRIGGER_GIFT_ID_LIST = 'player_trigger_gift_id_list';
    //玩家触发礼包类型集合
    //const PLAYER_TRIGGER_GIFT_TYPE_LIST = 'player_trigger_gift_type_list';
    //玩家触发式礼包
    const TABLE_PLAYER_TRIGGER_GIFT = 'player_trigger_gift';
    //玩家当前触发礼包ID
    //const TABLE_PLAYER_TRIGGER_TYPE = 'player_trigger_type';

    //玩家触发礼包已触发过的类型(类型(activity_detail.cond_type))
    //const PLAYER_TRIGGER_GIFT_COND_TYPE_LIST = 'player_trigger_gift_cond_type_list';


    const PLAYER_TYPE_TRIGGER_GIFT = 'player_type_trigger_gift';
    const PLAYER_TYPE_TRIGGER_GIFT_LIST = 'player_type_trigger_gift_list';
    //每日数量限制
    const PLAYER_TRIGGER_GIFT_TYPE_DAY = 'player_trigger_gift_type_day';


    /**
     * [getPlayerTriggerGiftIdList 获取玩家 触发ID集合]
     * @param $playerId
     * @return array
     * @Author: Lvzhaoxing
     * @Time: 2023/6/14   16:26
     */
//    public function getPlayerTriggerGiftIdList($playerId){
//        $key = tt_create_rkey([self::PLAYER_TRIGGER_GIFT_ID_LIST, $playerId]);
//        return $this->redis->sMembers($key);
//    }

    /**
     * [setPlayerTriggerGiftIdList 设置玩家 触发ID集合]
     * @param $playerId
     * @param $triggerId
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2023/6/14   16:24
     */
//    public function setPlayerTriggerGiftIdList($playerId, $triggerId, $expireTime){
//        $key = tt_create_rkey([self::PLAYER_TRIGGER_GIFT_ID_LIST, $playerId]);
//        $this->redis->sAdd($key, $triggerId);
//        $this->redis->expireAt($key, $expireTime);
//    }

    /**
     * @desc 获取玩家指定类型触发礼包id列表
     * @param $playerId
     * @param $activityDetailType
     * @param $start
     * @param $end
     * @return array|void
     */
//    public function getPlayerTriggerGiftTypeList($playerId, $activityDetailType, $start, $end){
//        $key = tt_create_rkey([self::PLAYER_TRIGGER_GIFT_TYPE_LIST, $playerId, $activityDetailType]);
//        return $this->redis->zRange($key, $start, $end, true);
//    }

    /**
     * @desc 设置玩家指定类型触发礼包id列表
     * @param $playerId
     * @param $activityDetailType
     * @param $activityDetailRefer
     * @param $triggerId
     * @param $expireTime
     */
//    public function setPlayerTriggerGiftTypeList($playerId, $activityDetailType, $activityDetailRefer, $triggerId, $expireTime){
//        $key = tt_create_rkey([self::PLAYER_TRIGGER_GIFT_TYPE_LIST, $playerId, $activityDetailType]);
//        $this->redis->zAdd($key, $activityDetailRefer, $triggerId);
//        $this->redis->expireAt($key, $expireTime);
//    }

    /**
     * @desc 删除玩家指定类型触发礼包id列表
     * @param $playerId
     * @param $activityDetailType
     * @param $triggerId
     */
//    public function remPlayerTriggerGiftTypeList($playerId, $activityDetailType, $triggerId){
//        $key = tt_create_rkey([self::PLAYER_TRIGGER_GIFT_TYPE_LIST, $playerId, $activityDetailType]);
//        $this->redis->zRem($key, $triggerId);
//    }


    /**
     * [getPlayerTriggerGiftList 批量获取玩家触发礼包]
     * @param $playerId
     * @param array $activityDetalIds
     * @return array|false|void
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/6/14   16:31
     */
    public function getPlayerTriggerGiftList($playerId, $triggerIds, $field){
        $keys= [];
        foreach ($triggerIds as $key=> $triggerId) {
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_TRIGGER_GIFT, $playerId, $triggerId]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $field);
    }

    /**
     * @desc 获取玩家触发礼包信息
     * @param $playerId
     * @param $triggerId
     * @param array $field
     * @return array|bool|int|string
     */
    public function getPlayerTriggerGift($playerId, $triggerId, $field=[]){
        $key = tt_create_rkey([self::TABLE_PLAYER_TRIGGER_GIFT, $playerId, $triggerId]);
        return $this->getInfoByKey($key, $field);
    }

    /**
     * [setPlayerTriggerGift 设置玩家触发礼包]
     * @param $playerId
     * @param $triggerId
     * @param array $field
     * @param $expireTime
     * @Author: Lvzhaoxing
     * @Time: 2023/6/14   15:46
     */
    public function setPlayerTriggerGift($playerId, $triggerId, $field, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_TRIGGER_GIFT, $playerId, $triggerId]);
        $this->redis->hMSet($key, $field);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc 获取玩家指定触发类型的当前触发礼包id
     * @param $playerId
     * @param $activityDetailType
     * @param array $field
     * @return array|bool|int|string
     */
//    public function getPlayerTriggerTypeInfo($playerId, $activityDetailType, $field=[]){
//        $key = tt_create_rkey([self::TABLE_PLAYER_TRIGGER_TYPE, $playerId, $activityDetailType]);
//        return $this->getInfoByKey($key, $field);
//    }

    /**
     * @desc 设置玩家指定触发类型的当前触发礼包id
     * @param $playerId
     * @param $activityDetailType
     * @param $field
     * @param $expireTime
     */
//    public function setPlayerTriggerType($playerId, $activityDetailType, $field, $expireTime){
//        $key = tt_create_rkey([self::TABLE_PLAYER_TRIGGER_TYPE, $playerId, $activityDetailType]);
//        $this->redis->hMSet($key, $field);
//        $this->redis->expireAt($key, $expireTime);
//    }

    /**
     * @desc 获取玩家触发礼包已触发过的类型
     * @param $playerId
     * @param int $start
     * @param int $end
     * @return array|void
     */
//    public function getPlayerTriggerGiftCondTypeList($playerId, $start = 0, $end = -1) {
//        $key = tt_create_rkey(array(self::PLAYER_TRIGGER_GIFT_COND_TYPE_LIST, $playerId));
//        return $this->redis->zRange($key, $start, $end);
//    }

    /**
     * @desc 设置玩家触发礼包已触发过的类型
     * @param $playerId
     * @param $condType
     * @param $expireTime
     */
//    public function setPlayerTriggerGiftCondTypeList($playerId, $condType, $expireTime){
//        $key = tt_create_rkey([self::PLAYER_TRIGGER_GIFT_COND_TYPE_LIST, $playerId]);
//        $this->redis->zAdd($key, $condType, $condType);
//        $this->redis->expireAt($key, $expireTime);
//    }

    /**
     * @desc 获取玩家单类型的礼包信息
     * @param $playerId
     * @param $activityDetailType
     * @param array $field
     * @return array|bool|int|string
     */
    public function getPlayerTypeTriggerGiftInfo($playerId, $type, $subType ,$field=[]){
        $key = tt_create_rkey([self::PLAYER_TYPE_TRIGGER_GIFT, $playerId, $type, $subType]);
        $result = $this->getInfoByKey($key, $field);
        return $result;
    }


    /**
     * 保存玩家单类型的礼包信息
     * @param $playerId
     * @param $type
     * @param $subType
     * @param $data
     */
    public function setPlayerTypeTriggerGiftInfo($playerId, $type, $subType, $data, $expireTime){
        $key = tt_create_rkey([self::PLAYER_TYPE_TRIGGER_GIFT, $playerId, $type, $subType]);
        $this->redis->hMSet($key, $data);
        if($expireTime > 0){
            $this->redis->expireAt($key, $expireTime);
        }
    }

    /**
     * 经验值++
     * @param $playerId
     * @param $type
     * @param $subType
     * @param $addExp
     * @param $expireTime
     */
    public function addPlayerTypeTriggerGiftNum($playerId, $type, $subType, $field, $addVal, $expireTime){
        $key = tt_create_rkey([self::PLAYER_TYPE_TRIGGER_GIFT, $playerId, $type, $subType]);
        $this->redis->hIncrBy($key, $field, $addVal);
        if($expireTime > 0){
            $this->redis->expireAt($key, $expireTime);
        }
    }

    /**
     * 触发礼包列表++
     * @param $playerId
     * @param $id
     * @param $score
     * @param $expireTime
     */
    public function addPlayerTypeTriggerGiftList($playerId, $id, $score, $expireTime){
        $key = tt_create_rkey([self::PLAYER_TYPE_TRIGGER_GIFT_LIST, $playerId]);
        $this->redis->zAdd($key, $score , $id);
        if($expireTime > 0){
            $this->redis->expireAt($key, $expireTime);
        }
    }


    /**
     * 获取玩家已触发列表
     * @param $playerId
     * @param $nowTime
     * @return array
     */
    public function getPlayerTypeTriggerGiftList($playerId, $nowTime){
        $key = tt_create_rkey([self::PLAYER_TYPE_TRIGGER_GIFT_LIST, $playerId]);
        if($nowTime > 0){
            $result = $this->redis->zRangeByScore($key, $nowTime ,"+inf");
        }else{
            $result = $this->redis->zRange($key, 0, -1);
        }
        return $result;
    }

    /**
     * 获取单类型单日触发数量
     * @param $playerId
     * @param $day
     * @param $type
     * @return int
     */
    public function triggerGiftPlayerTypeDay($playerId, $day, $type){
        $key = tt_create_rkey(array(self::PLAYER_TRIGGER_GIFT_TYPE_DAY, $playerId, $day));
        $result = (int)$this->solidRedis->hGet($key, $type);
        return $result;
    }

    /**
     * 单类型单日触发数量++
     * @param $playerId
     * @param $day
     * @param $type
     */
    public function addTriggerGiftPlayerTypeDay($playerId, $day , $type){
        $key = tt_create_rkey(array(self::PLAYER_TRIGGER_GIFT_TYPE_DAY, $playerId, $day));
        $this->solidRedis->hIncrBy($key, $type, 1);
        $this->solidRedis->expire($key, 86400*2);
    }

}
