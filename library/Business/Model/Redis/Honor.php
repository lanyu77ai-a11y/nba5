<?php
class Model_Redis_Honor extends Model_Redis_Base {

    //玩家荣誉表
    const PLAYER_HONOR_KEY                          = 'player_honor';
    //玩家荣誉子类型表
    const PLAYER_HONOR_SUBTYPE_KEY                  = 'player_honor_subtype';
    //玩家卡牌荣誉表
    const PLAYER_HONOR_CARDS_KEY                    = 'player_honor_cards';
    //玩家荣誉球员表
    const PLAYER_HONOR_CARD_MEMBER_KEY              = 'player_honor_card_member';
    //玩家荣誉详细表
    const PLAYER_HONOR_DETAIL_KEY                   = 'player_honor_detail';
    //玩家荣誉类型ID列表
    const PLAYER_HONOR_TYPE_ID_LIST_KEY             = 'player_honor_type_id_list';
    //玩家荣誉子类型ID列表
    const PLAYER_HONOR_SUBTYPE_ID_LIST_KEY          = 'player_honor_subtype_id_list';
    //玩家荣誉卡牌类型ID列表
    const PLAYER_HONOR_TYPE_CARDS_ID_LIST_KEY       = 'player_honor_type_cards_id_list';

    //玩家荣誉（排行）
    const PLAYER_HONOR_LIST                         = 'player_honor_list';

    //卡牌荣誉（排行）
    const PLAYER_CARD_HONOR_LIST                         = 'player_card_honor_list';

    /**
     * 卡牌信息快照（榜单显示）
     */
    const PLAYER_CARD_SNAP_INFO = 'player_card_snap_info';


    /**
     * 玩家不同段位赛季荣誉列表(API查找数据库， 7200秒过期)
     */
    const PLAYER_SEASON_LEVEL_HONOR_LIST = 'player_season_level_honor_list';


    /**
     * @desc    获取玩家荣誉信息
     * @param   $playerId      int  玩家ID
     * @param   $type          int  类型
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerHonorInfo($playerId, $type, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_HONOR_KEY, $playerId, $type));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家荣誉信息
     * @param   $playerId      int      玩家ID
     * @param   $type          int      类型
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerHonorInfo($playerId, $type, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_HONOR_KEY, $playerId, $type));

        if(isset($data['num'])) {
            if (!empty($data['num'])){
                $this->redis->hIncrBy($key, 'num', $data['num']);
            }
            unset($data['num']);
        }

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    设置玩家荣誉信息(从mysql重新载入用)
     * @param   $playerId      int      玩家ID
     * @param   $type          int      类型
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function reloadPlayerHonorInfo($playerId, $type, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_HONOR_KEY, $playerId, $type));

        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * 添加玩家荣誉列表(排行)
     * @param $serverId
     * @param $playerId
     * @param $type
     * @param $num
     */
    public function addPlayerHonor($serverId, $playerId, $type, $num){
        $key = tt_create_rkey(array(self::PLAYER_HONOR_LIST, $serverId, $type));
        $this->solidRedis->zAdd($key, $num, $playerId);
    }

    /**
     * 获取玩家类型荣誉值
     * @param $serverId
     * @param $playerId
     * @param int $type
     * @return int
     */
    public function getPlayerHonor($serverId, $playerId, $type = 0){
        $key = tt_create_rkey(array(self::PLAYER_HONOR_LIST, $serverId, $type));
        return (int)$this->solidRedis->zScore($key, $playerId);
    }

    /**
     * 获取玩家荣誉排行
     * @param $serverId
     * @param int $type
     * @param int $end
     * @return array|void
     */
    public function getPlayerHonorList($serverId, $type, $end = -1){
        $key = tt_create_rkey(array(self::PLAYER_HONOR_LIST, $serverId, $type));
        return $this->solidRedis->zRevRange($key, 0, $end, true);
    }

    public function expirePlayerHonorList($serverId, $type, $expire) {
        $key = tt_create_rkey(array(self::PLAYER_HONOR_LIST, $serverId, $type));
        $this->solidRedis->expire($key, $expire);
    }

    /**
     * 添加卡牌荣誉列表(排行)
     * @param $serverId
     * @param $playerCardId
     * @param $type
     * @param $num
     */
    public function addPlayerCardHonor($serverId, $playerCardId, $type, $num){
        $key = tt_create_rkey(array(self::PLAYER_CARD_HONOR_LIST, $serverId, $type));
        $this->solidRedis->zAdd($key, $num, $playerCardId);
    }

    /**
     * 获取卡牌荣誉值类型
     * @param $serverId
     * @param $playerCardId
     * @param int $type
     * @return int
     */
    public function getPlayerCardHonor($serverId, $playerCardId, $type = 0){
        $key = tt_create_rkey(array(self::PLAYER_CARD_HONOR_LIST, $serverId, $type));
        return (int)$this->solidRedis->zScore($key, $playerCardId);
    }

    /**
     * 获取球员荣誉排行
     * @param $serverId
     * @param int $type
     * @param int $end
     * @return array|void
     */
    public function getPlayerCardHonorList($serverId, $type, $end = -1){
        $key = tt_create_rkey(array(self::PLAYER_CARD_HONOR_LIST, $serverId, $type));
        return $this->solidRedis->zRevRange($key, 0, $end, true);
    }

    public function expirePlayerCardHonorList($serverId, $type, $expire) {
        $key = tt_create_rkey(array(self::PLAYER_CARD_HONOR_LIST, $serverId, $type));
        $this->solidRedis->expire($key, $expire);
    }

    /**
     * 保存玩家卡牌快照信息（榜单显示）
     * @param $playerCardId
     * @param $playerCardInfo
     */
    public function setPlayerCardSnapInfo($playerCardId, $playerCardInfo) {
        $key = tt_create_rkey(array(self::PLAYER_CARD_SNAP_INFO, $playerCardId));
        $this->solidRedis->set($key, $playerCardInfo);
        $this->solidRedis->expire($key, 3600 * 2);
    }

    /**
     * 保存玩家卡牌快照信息（榜单显示）
     * @param $playerCardId
     * @return array|bool|string
     */
    public function getPlayerCardSnapInfo($playerCardId) {
        $key = tt_create_rkey(array(self::PLAYER_CARD_SNAP_INFO, $playerCardId));
        return $this->solidRedis->get($key, true);
    }

    /**
     * @desc    获取玩家荣誉子类型信息
     * @param   $playerId      int  玩家ID
     * @param   $type          int  类型
     * @param   $subtype       int  子类型
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerHonorSubtypeInfo($playerId, $type, $subtype, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_HONOR_SUBTYPE_KEY, $playerId, $type, $subtype));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家荣誉子类型信息
     * @param   $playerId      int      玩家ID
     * @param   $type          int      类型
     * @param   $subtype       int      子类型
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerHonorSubtypeInfo($playerId, $type, $subtype, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_HONOR_SUBTYPE_KEY, $playerId, $type, $subtype));

        if(isset($data['num'])) {
            if (!empty($data['num'])){
                $this->redis->hIncrBy($key, 'num', $data['num']);
            }
            unset($data['num']);
        }

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    设置玩家荣誉子类型信息(从mysql重新载入用)
     * @param   $playerId      int      玩家ID
     * @param   $type          int      类型
     * @param   $subtype       int      子类型
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function reloadPlayerHonorSubtypeInfo($playerId, $type, $subtype, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_HONOR_SUBTYPE_KEY, $playerId, $type, $subtype));

        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    获取玩家卡牌荣誉信息
     * @param   $cardsId       int  玩家卡牌id
     * @param   $type          int  类型
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerHonorCardsInfo($cardsId, $type, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_HONOR_CARDS_KEY, $cardsId, $type));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家荣誉信息
     * @param   $cardsId       int  玩家卡牌id
     * @param   $type          int  类型
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerHonorCardsInfo($cardsId, $type, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_HONOR_CARDS_KEY, $cardsId, $type));

        if(isset($data['num'])) {
            if (!empty($data['num'])){
                $this->redis->hIncrBy($key, 'num', $data['num']);
            }
            unset($data['num']);
        }

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    设置玩家荣誉信息(从mysql重新载入用)
     * @param   $cardsId       int  玩家卡牌id
     * @param   $type          int  类型
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function reloadPlayerHonorCardsInfo($cardsId, $type, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_HONOR_CARDS_KEY, $cardsId, $type));

        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    删除玩家卡牌荣誉信息
     * @param   $cardsId       int  玩家卡牌id
     * @param   $type          int  类型
     * @return  array|bool|int|string
     */
    public function delPlayerHonorCardsInfo($cardsId, $type){
        $key = tt_create_rkey(array(self::PLAYER_HONOR_CARDS_KEY, $cardsId, $type));
        $this->redis->delete($key);
    }

    /**
     * @desc 获取新的荣誉详细id
     * @return int
     */
    public function getNewHonorDetailId() {
        return $this->getCreateId(self::PLAYER_HONOR_DETAIL_KEY);
    }

    /**
     * @desc    获取玩家荣誉信息
     * @param   $id        int  ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerHonorDetailInfo($id, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_HONOR_DETAIL_KEY, $id));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc 获取玩家荣誉信息(一次获取多个)
     * @param $ids
     * @param array $fields
     * @return array|false|null
     * @throws Exception
     */
    public function getPlayerHonorDetailInfoMore($ids, array $fields) {
        $keys = [];
        foreach ($ids as $id) {
            $keys[] = tt_create_rkey(array(self::PLAYER_HONOR_DETAIL_KEY, $id));
        }
        return $this->redis->pipeline($keys, 'hMGet', $fields);
    }

    /**
     * @desc    设置玩家荣誉信息
     * @param   $id            int      ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerHonorDetailInfo($id, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_HONOR_DETAIL_KEY, $id));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expire($key, $ttl);
    }

    /**
     * @desc    删除玩家荣誉信息
     * @param   $id  int  ID
     */
    public function delPlayerHonorDetailInfo($id){
        $key = tt_create_rkey(array(self::PLAYER_HONOR_DETAIL_KEY, $id));
        $this->redis->delete($key);
    }

    /**
     * @desc 添加玩家荣誉详细ID列表
     * @param $playerId
     * @param $type
     * @param $detailId
     * @param $ttl
     */
    public function addPlayerHonorTypeIdList($playerId, $type, $detailId, $ttl) {
        $key = tt_create_rkey(array(self::PLAYER_HONOR_TYPE_ID_LIST_KEY, $playerId, $type));
        $this->redis->zAdd($key, $detailId, $detailId);

        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 获取玩家荣誉详细ID列表
     * @param $playerId
     * @param $type
     * @param int $start
     * @param int $end
     * @return array|void
     */
    public function getPlayerHonorTypeIdList($playerId, $type, $start = 0, $end = -1) {
        $key = tt_create_rkey(array(self::PLAYER_HONOR_TYPE_ID_LIST_KEY, $playerId, $type));
        return $this->redis->zRevRange($key, $start, $end);
    }

    /**
     * @desc 添加玩家荣誉子类型详细ID列表
     * @param $playerId
     * @param $type
     * @param $subtype
     * @param $detailId
     * @param $ttl
     */
    public function addPlayerHonorSubtypeIdList($playerId, $type, $subtype, $detailId, $ttl) {
        $key = tt_create_rkey(array(self::PLAYER_HONOR_SUBTYPE_ID_LIST_KEY, $playerId, $type, $subtype));
        $this->redis->zAdd($key, $detailId, $detailId);

        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 获取玩家荣誉子类型详细ID列表
     * @param $playerId
     * @param $type
     * @param $subtype
     * @param int $start
     * @param int $end
     * @return array|void
     */
    public function getPlayerHonorSubtypeIdList($playerId, $type, $subtype, $start = 0, $end = -1) {
        $key = tt_create_rkey(array(self::PLAYER_HONOR_SUBTYPE_ID_LIST_KEY, $playerId, $type, $subtype));
        return $this->redis->zRevRange($key, $start, $end);
    }

    /**
     * @desc 添加玩家卡牌荣誉类别详细ID列表
     * @param $cardsId
     * @param $type
     * @param $detailId
     * @param $ttl
     */
    public function addPlayerHonorCardsTypeIdList($cardsId, $type, $detailId, $ttl) {
        $key = tt_create_rkey(array(self::PLAYER_HONOR_TYPE_CARDS_ID_LIST_KEY, $cardsId, $type));
        $this->redis->zAdd($key, $detailId, $detailId);

        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 获取玩家卡牌荣誉类别详细ID列表
     * @param $cardsId
     * @param $type
     * @param int $start
     * @param int $end
     * @return array|void
     */
    public function getPlayerHonorCardsTypeIdList($cardsId, $type, $start = 0, $end = -1) {
        $key = tt_create_rkey(array(self::PLAYER_HONOR_TYPE_CARDS_ID_LIST_KEY, $cardsId, $type));
        return $this->redis->zRevRange($key, $start, $end);
    }

    /**
     * @desc 删除玩家卡牌荣誉类别详细ID列表
     * @param $cardsId
     * @param $type
     * @return array|void
     */
    public function delPlayerHonorCardsTypeIdList($cardsId, $type) {
        $key = tt_create_rkey(array(self::PLAYER_HONOR_TYPE_CARDS_ID_LIST_KEY, $cardsId, $type));
        $this->redis->delete($key);
    }

    /**
     * @desc    获取玩家荣誉球员信息
     * @param   $playerId      int  玩家ID
     * @param   $type          int  类型
     * @param   $cardMemberId  int  球员ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerHonorCardMemberInfo($playerId, $type, $cardMemberId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_HONOR_CARD_MEMBER_KEY, $playerId, $type, $cardMemberId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家荣誉球员信息
     * @param   $playerId      int      玩家ID
     * @param   $type          int      类型
     * @param   $cardMemberId  int  球员ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerHonorCardMemberInfo($playerId, $type, $cardMemberId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_HONOR_CARD_MEMBER_KEY, $playerId, $type, $cardMemberId));

        if(isset($data['num'])) {
            if (!empty($data['num'])){
                $this->redis->hIncrBy($key, 'num', $data['num']);
            }
            unset($data['num']);
        }

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    设置玩家荣誉球员信息(从mysql重新载入用)
     * @param   $playerId      int      玩家ID
     * @param   $type          int      类型
     * @param   $cardMemberId  int  球员ID
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function reloadPlayerHonorCardMemberInfo($playerId, $type, $cardMemberId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_HONOR_CARD_MEMBER_KEY, $playerId, $type, $cardMemberId));

        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * 玩家赛季荣誉列表
     * @param $playerId
     * @param $type
     * @param $seasonLevel
     * @return array
     */
    public function getSeasonLevelHonorList($playerId, $type, $seasonLevel){
        $key = tt_create_rkey(array(self::PLAYER_SEASON_LEVEL_HONOR_LIST, $playerId, $type, $seasonLevel));
        $result = $this->redis->sMembers($key);
        return $result;
    }

    public function setSeasonLevelHonorList($playerId, $type, $seasonLevel, $season){
        $key = tt_create_rkey(array(self::PLAYER_SEASON_LEVEL_HONOR_LIST, $playerId, $type, $seasonLevel));
        $this->redis->sAdd($key, $season);
        $this->redis->expire($key, 7200);
    }
}
