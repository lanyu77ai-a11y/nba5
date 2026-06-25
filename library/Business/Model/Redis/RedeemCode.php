<?php
class Model_Redis_RedeemCode extends Model_Redis_Base {

    /**
     * 兑换码使用详情(入库:solidRedis 不参与reload)
     * @var string
     */
    const REDEEM_CODE_TABLE = 'redeem_code';

    /**
     * 玩家使用兑换码详情(入库)
     * @var string
     */
    const PLAYER_REDEEM_CODE_TABLE = 'player_redeem_code';

    /**
     * 玩家使用兑换码记录(不入库)
     * @var string
     */
    const PLAYER_REDEEM_CODE_LIST = 'player_redeem_code_list';

    /**
     * 同渠道，同批次 单个玩家限制兑换次数(不入库 reload)
     */
    const  PLAYER_REDEEM_CODE_TIMES ='player_redeem_code_type_times';

    /**
     * 玩家新使用兑换码id
     * @param $playerId
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerRedeemCodeCreateId() {
        return $this->getCreateId(self::PLAYER_REDEEM_CODE_TABLE);
    }

    /**
     * 新增玩家使用兑换码记录
     * @param $playerId
     * @param bool $withscores
     * @return array|void
     */
    public function addPlayerRedeemCodeList($playerId, $playerRedeemId , $nowTime, $expireTime){
        $listKey = tt_create_rkey(array(self::PLAYER_REDEEM_CODE_LIST ,$playerId));
        $this->redis->zAdd($listKey, $nowTime,$playerRedeemId);
        //只保留最近3条
        $listCount = $this->redis->zCard($listKey);
        if($listCount >= 3){
            $this->redis->zRemRangeByRank($listKey, 0, $listCount - 3);
        }
        $this->redis->expireAt($listKey, $expireTime);
    }


    /**
     * 获取玩家使用兑换码记录
     * @param $playerId
     * @param bool $withscores
     * @return array|void
     */
   public function getPlayerRedeemCodeList($playerId, $withscores = false){
       $listKey = tt_create_rkey(array(self::PLAYER_REDEEM_CODE_LIST ,$playerId));
       $result = $this->redis->zRevRange($listKey, 0,-1,$withscores);
       return $result;
   }

    /**
     * 删除玩家使用兑换码记录
     * @param $playerId
     * @param bool $withscores
     * @return array|void
     */
    public function delPlayerRedeemCodeList($playerId, $playerRedeemId){
        $listKey = tt_create_rkey(array(self::PLAYER_REDEEM_CODE_LIST ,$playerId));
        $result = $this->redis->zRem($listKey, $playerRedeemId);
        return $result;
    }

    /**
     * 获取玩家使用单个兑换码详情
     * @param $playerId
     * @param bool $withscores
     * @return array|void
     */
    public function getPlayerRedeemCode($playerRedeemId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_REDEEM_CODE_TABLE, $playerRedeemId));
        return $this->getInfoByKey($key, $fields);
    }

    /**
     * 保存玩家使用单个兑换码详情
     * @param $playerId
     * @param bool $withscores
     * @return array|void
     */
    public function setPlayerRedeemCode($playerRedeemId, $fields , $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_REDEEM_CODE_TABLE, $playerRedeemId));
        $this->redis->hMSet($key , $fields);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     *  获取同渠道，同批次 单个玩家限制兑换次数
     * @param $playerId
     * @param $channel
     * @param $batch
     * @return int
     */
    public function getRedeemCodeTypeTimes($playerId, $channel, $batch){
        $key = tt_create_rkey(array(self::PLAYER_REDEEM_CODE_TIMES, $playerId));
        $result = (int)$this->redis->zScore($key, $channel.'_'.$batch);
        return $result;
    }

    /**
     * 同渠道，同批次 单个玩家限制兑换次数 ++
     * @param $playerId
     * @param $channel
     * @param $batch
     * @return int
     */
    public function addRedeemCodeTypeTimes($playerId, $channel, $batch , $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_REDEEM_CODE_TIMES, $playerId));
        $this->redis->zIncrBy($key, 1, $channel.'_'.$batch);
        $this->redis->expireAt($key, $expireTime);
    }


    /**
     * 兑换码使用次数
     * @param $staticRedeemCode
     * @return int
     */
    public function getRedeemCodeInfo($staticCodeId, $fields = array()){
        $key = tt_create_rkey(array(self::REDEEM_CODE_TABLE, $staticCodeId));
        return $this->getInfoByKey($key, $fields, true);
    }

    /**
     * 兑换码使用次数+1
     * @param $staticRedeemCode
     * @return int
     */
    public function addRedeemCodeUseTimes($staticCodeId, $maxTimes, $expireTime){
        $key = tt_create_rkey(array(self::REDEEM_CODE_TABLE, $staticCodeId));
        $info = $this->solidRedis->hMGetByMaster($key,array('used_times'));
        $usedTimes = (int)$info['used_times'];
        if($usedTimes + 1 > $maxTimes){
            $this->solidRedis->hSet($key , 'finish_time' , tt_time());
        }
        $this->solidRedis->hIncrBy($key, 'used_times', 1);
        $this->solidRedis->expireAt($key, $expireTime);
        return $usedTimes + 1;
    }

}
