<?php
class Model_Redis_Lineup extends Model_Redis_Base {

    //玩家阵容表
    const TABLE_PLAYER_LINEUP       = 'player_lineup';

    //玩家阵容卡牌表
    const TABLE_PLAYER_LINEUP_CARDS = 'player_lineup_cards';

    //玩家阵容列表
    const TABLE_PLAYER_LINEUP_LIST  = 'player_lineup_list';

    //玩家卡牌所在阵容集合
    const PLAYER_CARDS_LINEUP_LIST  = 'player_cards_lineup_list';

    //阵容类型表
    const TABLE_PLAYER_LINEUP_TYPE  = 'player_lineup_type';

    //玩家阵容战力临界值
    const  PLAYER_TYPE_ABILITY_BOUNDARY = 'player_type_ability_boundary';

    //阵容战力分组玩家列表(每10位一个区间)
    const PLAYER_TYPE_ABILITY_RANGE = 'player_type_ability_range';


    //玩家阵容列表
    const TABLE_PLAYER_ACTIVITY_LINEUP_TYPE_LIST  = 'player_activity_lineup_type_list';

    //阵容类型表
    const TABLE_PLAYER_ACTIVITY_LINEUP_TYPE  = 'player_activity_lineup_type';

    //玩家活动阵容列表
    const TABLE_PLAYER_ACTIVITY_LINEUP_LIST  = 'player_activity_lineup_list';

    //玩家阵容临时缓存(从mysql拉取)
    const CACHE_PLAYER_LINEUP_KEY  = 'cache_player_lineup';
    //临时阵容数据(解决队列更新战力不及时，但玩家需要显示最新战力)
    const TMP_PLAYER_LINEUP       = 'tmp_player_lineup';
    const CACHE_PLAYER_LINEUP_TYPE_KEY  = 'cache_player_lineup_type';//玩家阵容类型临时缓存(从mysql拉取)

    /**
     * 玩家新阵容id
     * @return array|bool|int|string
     */
    public function getPlayerLineupCreateId() {
        return $this->getCreateId(self::TABLE_PLAYER_LINEUP);
    }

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

    public function getLineupInfos($ids, array $fields){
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
    public function setLineupInfo($id, $fields, $expireTime){
        $playerLineupKey = tt_create_rkey(array(self::TABLE_PLAYER_LINEUP, $id));
        $this->redis->hMSet($playerLineupKey, $fields);
        $this->redis->expireAt($playerLineupKey , $expireTime);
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
    public function getLineupCardsInfos($lineupId, $poss, array $fields) {
        $keys = [];
        foreach ($poss as $pos) {
            $keys[] = tt_create_rkey(array(self::TABLE_PLAYER_LINEUP_CARDS, $lineupId, $pos));
        }
        return $this->redis->pipeline($keys, 'hMGet', $fields);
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
        $this->redis->expireAt($key , $expireTime);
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
     * @param $playerId
     * @param $type
     * @param $subtype
     * @param $fields
     * @return array|bool|int|string
     */
    public function getPlayerLineupTypeInfo($playerId, $type, $subtype, $fields) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_LINEUP_TYPE, $playerId, $type, $subtype));
        return $this->getInfoByKey($key, $fields);
    }

    /**
     * @param $playerIds
     * @param $type
     * @param $subtype
     * @param $hashKeys
     * @return array|false|void
     * @throws Exception
     */
    public function getPlayerLineupTypeInfos($playerIds, $type, $subtype, $hashKeys) {
        $keys = [];
        foreach ($playerIds as $playerId) {
            $keys[] = tt_create_rkey(array(self::TABLE_PLAYER_LINEUP_TYPE, $playerId, $type, $subtype));
        }
        return $this->redis->pipeline($keys, 'hMGet', $hashKeys);
    }

    /**
     * @desc 设置阵容类型的阵容id
     * @param $playerId
     * @param $type
     * @param $subtype
     * @param $fields
     * @param $expireTime
     */
    public function setPlayerLineupTypeInfo($playerId, $type, $subtype, $fields, $expireTime) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_LINEUP_TYPE, $playerId, $type, $subtype));
        $this->redis->hMSet($key, $fields);
        $this->redis->expireAt($key, $expireTime);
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
        $this->redis->expireAt($typeLineupListKey, $expireTime);

    }

    public function remPlayerTypeLineupList($playerId, $lineType, $lineupId){
        $typeLineupListKey = tt_create_rkey(array(self::TABLE_PLAYER_LINEUP_LIST, $playerId, $lineType));
        $this->redis->zRem($typeLineupListKey, $lineupId);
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
        $this->redis->expireAt($key, $expireTime);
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

    /**
     * @desc 获取阵容列表的所有玩家卡牌ID
     * @param $playerId
     * @return array|bool|int|string
     */
    public function getAllLineupPlayerCardsList($playerId){
        $key = tt_create_rkey(array(self::PLAYER_CARDS_LINEUP_LIST, $playerId));
        return $this->redis->hGetAll($key);
    }

    //获取单个玩法类型战力临界值
    public function getPlayerAbilityBoundary($serverId, $type){
        $key = tt_create_rkey(array(self::PLAYER_TYPE_ABILITY_BOUNDARY, $serverId, $type));
        $result = $this->solidRedis->hGetAll($key);
        if(empty($result['min'])){
            $result['min'] = 0;
        }
        if(empty($result['max'])){
            $result['max'] = 0;
        }
        return $result;
    }

    //保存单个玩法类型战力临界值
    public function setPlayerAbilityBoundary($serverId, $type, $data){
        $key = tt_create_rkey(array(self::PLAYER_TYPE_ABILITY_BOUNDARY, $serverId, $type));
        $this->solidRedis->hMSet($key, $data);
    }

    //新增战力区间组玩家
    public function addPlayerAbilityRange($serverId, $type, $start, $end, $playerId, $ability){
        $key = tt_create_rkey(array(self::PLAYER_TYPE_ABILITY_RANGE, $serverId, $type, $start, $end));
        $this->solidRedis->zAdd($key, $ability, $playerId);
    }

    //删除战力区间组玩家
    public function remPlayerAbilityRange($serverId, $type, $start, $end, $playerId){
        $key = tt_create_rkey(array(self::PLAYER_TYPE_ABILITY_RANGE, $serverId,  $type, $start, $end));
        $this->solidRedis->zRem($key, $playerId);
    }

    //战力区间组玩家列表
    public function getPlayerAbilityRangeList($serverId, $type, $start, $end, $withScores = false){
        $key = tt_create_rkey(array(self::PLAYER_TYPE_ABILITY_RANGE, $serverId, $type, $start, $end));
        $result = $this->solidRedis->zrange($key, 0, -1, $withScores);
        return $result;
    }

    /**
     * @param $playerId
     * @param $activityId
     * @param $batchNo
     * @param $type
     * @param $subtype
     * @param $fields
     * @return array|bool|int|string
     */
    public function getPlayerActivityLineupTypeInfo($playerId, $activityId, $batchNo,$type, $subtype, $fields) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_ACTIVITY_LINEUP_TYPE, $playerId, $activityId, $batchNo, $type, $subtype));
        return $this->getInfoByKey($key, $fields);
    }

    /**
     * @param $playerIds
     * @param $type
     * @param $subtype
     * @param $hashKeys
     * @return array|false|void
     * @throws Exception
     */
    public function getPlayerActivityLineupTypeInfos($playerIds, $type, $subtype, $hashKeys) {
        $keys = [];
        foreach ($playerIds as $playerId) {
            $keys[] = tt_create_rkey(array(self::TABLE_PLAYER_ACTIVITY_LINEUP_TYPE, $playerId, $type, $subtype));
        }
        return $this->redis->pipeline($keys, 'hMGet', $hashKeys);
    }

    /**
     * @desc 设置阵容类型的阵容id
     * @param $playerId
     * @param $activityId
     * @param $batchNo
     * @param $type
     * @param $subtype
     * @param $fields
     * @param $expireTime
     */
    public function setPlayerActivityLineupTypeInfo($playerId, $activityId, $batchNo, $type, $subtype, $fields, $expireTime) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_ACTIVITY_LINEUP_TYPE, $playerId, $activityId, $batchNo, $type, $subtype));
        $this->redis->hMSet($key, $fields);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 清空
     * @param $playerId
     * @param $activityId
     * @param $batchNo
     * @param $type
     * @param $subtype
     */
    public function delPlayerActivityLineupTypeInfo($playerId, $activityId, $batchNo, $type, $subtype) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_ACTIVITY_LINEUP_TYPE, $playerId, $activityId, $batchNo, $type, $subtype));
        $this->redis->delete($key);
    }

    /**
     * @desc 获取玩家类型阵容列表
     * @param $playerId
     * @param $activityId
     * @param $batchNo
     * @param $type
     * @param $score
     * @param $member
     * @param $expireTime
     * @return array|void
     */
    public function setPlayerActivityTypeLineupList($playerId, $activityId, $batchNo, $type, $score, $member, $expireTime){
        $typeLineupListKey = tt_create_rkey(array(self::TABLE_PLAYER_ACTIVITY_LINEUP_TYPE_LIST, $playerId, $activityId, $batchNo, $type));
        $this->redis->zAdd($typeLineupListKey, $score, $member);
        $this->redis->expireAt($typeLineupListKey, $expireTime);

    }

    /**
     * @desc获取玩家类型阵容列表
     * @param $playerId
     * @param $activityId
     * @param $batchNo
     * @param $type
     * @param $member
     * @return array|void
     */
    public function remPlayerActivityTypeLineupList($playerId, $activityId, $batchNo, $type, $member){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_ACTIVITY_LINEUP_TYPE_LIST, $playerId, $activityId, $batchNo, $type));
        $this->redis->zRem($key, $member);
    }

    /**
     * 玩家活动阵容列表
     * @param $playerId
     * @param $data
     * @param $expireTime
     */
    public function setPlayerActivityLineupList($playerId, $data, $expireTime) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_ACTIVITY_LINEUP_LIST, $playerId));
        $this->redis->sAdd($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 获取玩家活动阵容列表
     * @param $playerId
     */
    public function getPlayerActivityLineupList($playerId) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_ACTIVITY_LINEUP_LIST, $playerId));
        return $this->redis->sMembers($key);
    }

    /**
     * 清除玩家活动阵容数据
     * @param $playerId
     * @param $data
     */
    public function remPlayerActivityLineupList($playerId, $data) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_ACTIVITY_LINEUP_LIST, $playerId));
        $this->redis->sRem($key, $data);
    }

    /**
     * 获取是否有
     * @param $playerId
     * @param $data
     */
    public function hasPlayerActivityLineupList($playerId, $data) {
        $key = tt_create_rkey(array(self::TABLE_PLAYER_ACTIVITY_LINEUP_LIST, $playerId));
        return (int)$this->redis->sIsMember($key, $data);
    }


    /**
     * @desc 获取阵容缓存信息
     * @param $lineupId
     * @return array|bool|int|string
     */
    public function getPlayerLineupInfoCache($lineupId){
        $key = tt_create_rkey(array(self::CACHE_PLAYER_LINEUP_KEY, $lineupId));
        return $this->redis->get($key, true);
    }

    /**
     * @desc 设置阵容缓存信息
     * @param $lineupId
     * @param $data
     * @param $ttl
     */
    public function setPlayerLineupInfoCache($lineupId, $data, $ttl){
        $key = tt_create_rkey(array(self::CACHE_PLAYER_LINEUP_KEY, $lineupId));
        $this->redis->set($key, $data, true);
        $this->redis->expire($key, $ttl);
    }

    /**
     * @desc 获取玩家阵容类型缓存
     * @param $playerId
     * @param $lineupType
     * @param $subtype
     * @return array|bool|string
     */
    public function getPlayerLineupTypeInfoCache($playerId, $lineupType, $subtype){
        $key = tt_create_rkey(array(self::CACHE_PLAYER_LINEUP_TYPE_KEY, $playerId, $lineupType, $subtype));
        return $this->redis->get($key, true);
    }

    /**
     * @desc 设置玩家阵容类型缓存
     * @param $playerId
     * @param $lineupType
     * @param $subtype
     * @param $data
     * @param $ttl
     * @return void
     */
    public function setPlayerLineupTypeInfoCache($playerId, $lineupType, $subtype, $data, $ttl){
        $key = tt_create_rkey(array(self::CACHE_PLAYER_LINEUP_TYPE_KEY, $playerId, $lineupType, $subtype));
        $this->redis->set($key, $data, true);
        $this->redis->expire($key, $ttl);
    }

    /**
     * 释放玩家使用完毕的阵容
     * @param int $playerId
     */
    public function triggerReleaseLineup($playerId, $lineupId){
        $data = array(
            'lineup_id'=>$lineupId,
            'player_id'=>$playerId,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'releaseLineup', $data);
    }

    /**
     * @desc 保存玩家临时阵容数据
     * @param $id
     * @param $fields
     * @param $ttl
     * @return int|mixed
     */
    public function setTmpLineupInfo($id, $fields, $ttl){
        $key = tt_create_rkey(array(self::TMP_PLAYER_LINEUP, $id));
        $this->redis->hMSet($key, $fields);
        $this->redis->expire($key , $ttl);
    }

    /**
     * @desc 移除玩家临时阵容数据
     * @param $id
     * @return int|mixed
     */
    public function delTmpLineupInfo($id){
        $key = tt_create_rkey(array(self::TMP_PLAYER_LINEUP, $id));
        $this->redis->delete($key);
    }

    /**
     * @desc 获取玩家临时阵容信息
     * @param $id
     * @param array $fields
     * @return int|mixed
     */
    public function getTmpLineupInfo($id, array $fields = array()){
        $key = tt_create_rkey(array(self::TMP_PLAYER_LINEUP, $id));
        return $this->getInfoByKey($key, $fields);
    }
}
