<?php
//转盘
class Model_Redis_Wheel extends Model_Redis_Base{

    //玩家单个转盘信息
    const TABLE_PLAYER_WHEEL = 'player_wheel';
    //不reload
    const TABLE_PLAYER_WHEEL_LOG = 'player_wheel_log';

    //玩家转盘奖励记录
    const PLAYER_WHEEL_LOG_LIST = 'player_wheel_log_list';

    //上榜显示数据 solid
    const WHEEL_SHOW_LIST = 'wheel_show_list';

    //转盘周期限量条目数量  solid
    const WHEEL_DETAIL_NUM = 'wheel_detail_num';

    /**
     * 设置玩家转盘奖励记录
     * @param $field
     * @return int
     */
    public function setPlayerWheelLog($field){
        $logId = $this->getCreateId(self::TABLE_PLAYER_WHEEL_LOG);
        $key = tt_create_rkey([self::TABLE_PLAYER_WHEEL_LOG, $logId]);
        $this->redis->hMSet($key, $field);
        $this->redis->unlink($key);
        return $logId;
    }


    /**
     * 获取玩家转盘记录
     * @param $playerId
     * @param $wheelId
     * @param array $field
     * @return array|bool|int|string
     */
    public function getPlayerWheel($playerId, $wheelId, $field=[]){
        $key = tt_create_rkey([self::TABLE_PLAYER_WHEEL, $playerId, $wheelId]);
        $result = $this->getInfoByKey($key, $field);
        if(isset($result['progress_list'])){
            $result['progress_list'] = !empty($result['progress_list'])?json_decode($result['progress_list'], true):array();
        }
        return $result;
    }

    /**
     * 设置玩家转盘记录
     * @param $playerId
     * @param $wheelId
     * @param $fields
     * @param $expireTime
     */
    public function setPlayerWheel($playerId, $wheelId, $fields, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_WHEEL, $playerId, $wheelId]);
        $this->redis->hMSet($key, $fields);
        if($expireTime > 0){
            $this->redis->expireAt($key , $expireTime);
        }
    }

    /**
     * 上榜显示数据
     * @param $wheelId
     * @param $saveData
     */
    public function showPlayerWheel($wheelId, $saveData, $expireTime){
        $listKey = tt_create_rkey(array(self::WHEEL_SHOW_LIST, $wheelId));
        $this->solidRedis->lPush($listKey, json_encode($saveData));
        $this->solidRedis->lTrim($listKey, 0, 10);
        $this->redis->expireAt($listKey , $expireTime);
    }

    /**
     * 获取上榜显示数据
     * @param $wheelId
     * @return array
     * @throws Exception
     */
    public function getShowPlayerWheel($wheelId){
        $listKey = tt_create_rkey(array(self::WHEEL_SHOW_LIST, $wheelId)); // 获得指定大转盘的所有玩家奖励
        return $this->solidRedis->lRange($listKey, 0, -1);
    }

    /**
     * 设置当前玩家转盘奖励记录
     * @param $playerId
     * @param $wheelId
     * @param $fields
     * @param $expireTime
     */
    public function addThisPlayerWheelLog($playerId, $wheelId, $saveMember, $addTime, $expireTime){
        $key = tt_create_rkey([self::PLAYER_WHEEL_LOG_LIST, $playerId, $wheelId]);
        $this->redis->zAdd($key, $addTime, $saveMember);
        if($expireTime > 0){
            $this->redis->expireAt($key, $expireTime);
        }
    }

    /**
     * 只保留最近N条
     * 删除历史记录
     * @param $playerId
     * @param $wheelId
     * @param $remLength
     */
    public function remThisPlayerWheelLog($playerId, $wheelId, $remLength){
        $key = tt_create_rkey([self::PLAYER_WHEEL_LOG_LIST, $playerId, $wheelId]);
        $this->redis->zRemRangeByRank($key, 0, $remLength);
    }

    /**
     * 获取前玩家转盘奖励记录
     * @param $playerId
     * @param $wheelId
     * @return array
     * @throws Exception
     */
    public function getThisPlayerWheelLog($playerId, $wheelId){
        $key = tt_create_rkey([self::PLAYER_WHEEL_LOG_LIST, $playerId, $wheelId]);
        return $this->redis->zRevRange($key, 0, -1);
    }

    /**
     * 设置转盘周期限量条目数量
     * @param $detailId
     * @param $count
     * @param $expireTime
     */
    public function incrWheelDetailCircleLimitNum($wheelId, $detailId, $count, $expireTime){
        $key = tt_create_rkey([self::WHEEL_DETAIL_NUM, $wheelId]);
        $this->solidRedis->hIncrBy($key, $detailId, $count);
        if($expireTime > 0){
            $this->solidRedis->expire($key, $expireTime);
        }
    }

    /**
     * 获得转盘周期限量条目数量
     * @param $detailId
     * @return int
     */
    public function getWheelDetailCircleLimitNum($wheelId, $detailId) {
        $key = tt_create_rkey(array(self::WHEEL_DETAIL_NUM, $wheelId));
        return (int) $this->solidRedis->hGet($key, $detailId);
    }

}
