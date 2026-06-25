<?php
class Model_Redis_Friends extends Model_Redis_Base {

    /**
     * 好友详情
     */
    const PLAYER_FRIEND = 'player_friend';

    /**
     * 好友列表
     */
    const PLAYER_FRIEND_LIST = 'player_friend_list';

    /**
     * 挑战列表表
     * @var string
     */
    const PLAYER_FRIEND_FIGHT = 'player_friend_fight';

    /**
     * 好友申请列表
     */
    const PLAYER_APPLY_FRIEND_LIST = 'player_apply_friend_list';

    /**
     * 好友系统等级
     */
    const PLAYER_FRIEND_INFO = 'player_friend_info';

    /**
     * 好友申请列表
     */
    const PLAYER_TAUNT_ID = 'player_taunt_id';

    /**
     * 玩家领取等级奖励记录
     */
    const PLAYER_FRIEND_REWARD = 'player_friend_reward';

    /**
     * 玩家领取等级奖励记录列表
     */
    const PLAYER_FRIEND_REWARD_LIST = 'player_friend_reward_list';

    /**
     * 好友每日挑战次数
     */
    const PLAYER_FRIEND_FIGHT_NUM = 'player_friend_fight_num';

    /**
     * 本周切磋列表
     * @var string
     */
    const PLAYER_FRIEND_MATCH_LIST = 'player_friend_match_list';

    /**
     * 战报列表（入库）
     */
    const PLAYER_FRIEND_MATCH = 'player_friend_match';

    /**
     * 每周数据统计
     * @var string
     */
    const PLAYER_FRIEND_RECORD =  'player_friend_record';

    /**
     * 推荐列表
     * @var string
     */
    const PLAYER_FRIEND_RECOMMEND_LIST =  'player_friend_recommend_list';

    /**
     * 每日已推荐列表
     * @var string
     */
    const PLAYER_FRIEND_DAY_RECOMMEND_LIST =  'player_friend_day_recommend_list';

    /**
     * 每日当前推荐战力区间
     * @var string
     */
    const PLAYER_FRIEND_RECOMMEND_ABILITY_INFO =  'player_friend_recommend_ability_info';


    //玩家名片信息临时缓存(从mysql拉取)
    const CACHE_PLAYER_NAME_CARD_KEY  = 'cache_player_name_card';

    //缓存玩家关系
    const CACHE_PLAYER_FRIEND_INFO_KEY  = 'cache_player_friend_info';

    /**
     * 添加玩家详情
     * @param $playerId
     * @param $otherPlayerId
     * @param $data
     * @param $playerExpireTime
     */
    public function setPlayerFriendInfo($playerId, $otherPlayerId, $data, $playerExpireTime) {
        $key = tt_create_rkey(array(self::PLAYER_FRIEND, $playerId, $otherPlayerId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /**
     * 获取玩家好友详情
     * @param $playerId
     * @param $otherPlayerId
     * @return array|bool|int|string
     */
    public function getPlayerFriendInfo($playerId, $otherPlayerId) {
        $key = tt_create_rkey(array(self::PLAYER_FRIEND, $playerId, $otherPlayerId));
        return $this->redis->hGetAll($key);
    }

    /**
     * 添加玩家详情
     * @param $playerId
     * @param $data
     * @param $playerExpireTime
     */
    public function setPlayerFriendSystemInfo($playerId, $data, $playerExpireTime) {
        $key = tt_create_rkey(array(self::PLAYER_FRIEND_INFO, $playerId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /**
     * 获取玩家好友系统等级
     * @param $playerId
     * @return array|bool|int|string
     */
    public function getPlayerFriendSystemInfo($playerId) {
        $key = tt_create_rkey(array(self::PLAYER_FRIEND_INFO, $playerId));
        return $this->redis->hGetAll($key);
    }

    /**
     * @param $playerId
     * @param $batchNo
     * @param $data
     * @param $playerExpireTime
     */
    public function addPlayerFightNum($playerId, $batchNo, $data, $playerExpireTime) {
        $key = tt_create_rkey(array(self::PLAYER_FRIEND_FIGHT_NUM, $playerId, $batchNo));
        if(isset($data['num'])) {
            if(!empty($data['num'])) {
                $this->redis->hIncrBy($key, 'num', $data['num']);
            }
            unset($data['num']);
        }
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /**
     * reload数据可读出直接进入redis
     * @param $playerId
     * @param $batchNo
     * @param $data
     * @param $playerExpireTime
     */
    public function reloadPlayerFightNum($playerId, $batchNo, $data, $playerExpireTime) {
        $key = tt_create_rkey(array(self::PLAYER_FRIEND_FIGHT_NUM, $playerId, $batchNo));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /**
     * @param $playerId
     * @param $batchNo
     * @return int
     */
    public function getPlayerFightNum($playerId, $batchNo, $field = '') {
        $key = tt_create_rkey(array(self::PLAYER_FRIEND_FIGHT_NUM, $playerId, $batchNo));
        return (int)$this->redis->hGet($key, $field);
    }

    /**
     * 添加好友
     * @param $playerId
     * @param $otherPlayerId
     * @param $nowTime
     * @param $playerExpireTime
     * @return void
     */
    public function addPlayerFriendList($playerId, $otherPlayerId, $nowTime, $playerExpireTime) {
        $key = tt_create_rkey(array(self::PLAYER_FRIEND_LIST, $playerId));
        $this->redis->zAdd($key, $nowTime, $otherPlayerId);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /**
     * 获取玩家好友列表
     * @param $playerId
     * @return array|void
     */
    public function getFriendsList($playerId) {
        $key = tt_create_rkey(array(self::PLAYER_FRIEND_LIST, $playerId));
        return $this->redis->zRange($key, 0, -1, true);
    }

    /**
     * 获取玩家好友列表
     * @param $playerId
     * @return int
     */
    public function getFriendsNum($playerId) {
        $key = tt_create_rkey(array(self::PLAYER_FRIEND_LIST, $playerId));
        return $this->redis->zCard($key);
    }

    /**
     * 获取玩家是否是好友
     * @param $playerId
     * @param $otherPlayerId
     * @return float
     */
    public function getPlayerIsFriend($playerId, $otherPlayerId) {
        $key = tt_create_rkey(array(self::PLAYER_FRIEND_LIST, $playerId));
        return (int)$this->redis->zScore($key, $otherPlayerId);
    }

    /**
     * 获取好友数量
     * @param $playerId
     * @return int
     */
    public function getPlayerFriendNum($playerId) {
        $key = tt_create_rkey(array(self::PLAYER_FRIEND_LIST, $playerId));
        return (int)$this->redis->zCard($key);
    }

    /**
     * 删除好友关系
     * @param $playerId
     * @param $otherPlayerId
     */
    public function remPlayerFriendList($playerId, $otherPlayerId) {
        $key = tt_create_rkey(array(self::PLAYER_FRIEND_LIST, $playerId));
        $this->redis->zRem($key, $otherPlayerId);
    }

    /**
     * 获取玩家挑战详情
     * @param $minPlayerId
     * @param $maxPlayerId
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerFightInfo($minPlayerId, $maxPlayerId, $fields = array()) {
        $key = tt_create_rkey(array(self::PLAYER_FRIEND_FIGHT, $minPlayerId, $maxPlayerId));
        if(!empty($fields)) {
            return $this->redis->hMGet($key, $fields);
        } else {
            return $this->redis->hGetAll($key);
        }
    }

    /**
     * 玩家挑战信息
     * @param $minPlayerId
     * @param $maxPlayerId
     * @param $data
     * @param $playerExpireTime
     */
    public function setPlayerFightInfo($minPlayerId, $maxPlayerId, $data, $playerExpireTime) {
        $key = tt_create_rkey(array(self::PLAYER_FRIEND_FIGHT, $minPlayerId, $maxPlayerId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /**
     * 好友申请列表
     * @param $playerId
     * @param $minTime
     * @param $maxTime
     * @return array|void
     */
    public function getPlayerApplyList($playerId, $minTime, $maxTime) {
        $key = tt_create_rkey(array(self::PLAYER_APPLY_FRIEND_LIST, $playerId));
        return $this->redis->zRangeByScore($key, $minTime, $maxTime, true);
    }

    /**
     * 添加好友申请列表
     * @param $otherPlayerId
     * @param $playerId
     * @param $playerExpireTime
     */
    public function addPlayerApplyList($otherPlayerId, $playerId, $playerExpireTime) {
        $key = tt_create_rkey(array(self::PLAYER_APPLY_FRIEND_LIST, $otherPlayerId));
        $this->redis->zAdd($key, tt_time(), $playerId);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /**
     * 清理申请好友过期数据
     * @param $playerId
     * @param $minTime
     * @param $maxTime
     */
    public function remPlayerApplyList($playerId, $minTime, $maxTime) {
        $key = tt_create_rkey(array(self::PLAYER_APPLY_FRIEND_LIST, $playerId));
        $this->redis->zRemRangeByScore($key, $minTime, $maxTime);
    }

    /**
     * 删除指定玩家申请列表
     * @param $playerId
     * @param $otherPlayerId
     */
    public function remPlayerApply($playerId, $otherPlayerId) {
        $key = tt_create_rkey(array(self::PLAYER_APPLY_FRIEND_LIST, $playerId));
        $this->redis->zRem($key, $otherPlayerId);
    }

    /**
     * 清空申请列表
     * @param $playerId
     */
    public function delPlayerApply($playerId) {
        $key = tt_create_rkey(array(self::PLAYER_APPLY_FRIEND_LIST, $playerId));
        $this->redis->unlink($key);
    }

    /**
     * 设置宣言ID
     * @param $playerId
     * @param $teamId
     * @param $tauntId
     * @param $playerExpireTime
     */
    public function setPlayerTauntId($playerId, $teamId, $tauntId, $playerExpireTime) {
        $key = tt_create_rkey(array(self::PLAYER_TAUNT_ID, $playerId, $teamId));
        $this->redis->set($key, $tauntId);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    /**
     * 获取玩家胜利宣言ID
     * @param $playerId
     * @param $teamId
     * @return array|bool|string
     */
    public function getPlayerTauntId($playerId, $teamId) {
        $key = tt_create_rkey(array(self::PLAYER_TAUNT_ID, $playerId, $teamId));
        return (int)$this->redis->get($key);
    }

    /**
     * 领取奖励记录
     * @param $playerId
     * @param $pointId
     * @param $fields
     * @return array|bool|int|string
     */
    public function getInfo($playerId, $pointId, $fields) {
        $key = tt_create_rkey([self::PLAYER_FRIEND_REWARD, $playerId, $pointId]);
        return $this->getInfoByKey($key, $fields);
    }

    /**
     * 批量获取领取奖励记录
     * @param $playerId
     * @param $pointIds
     * @param $fields
     * @return array
     * @throws Exception
     */
    public function getInfos($playerId, $pointIds, $fields) {
        $keys = [];
        foreach ($pointIds as $pointId) {
            $keys[] = tt_create_rkey([self::PLAYER_FRIEND_REWARD, $playerId, $pointId]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $fields);
    }

    /**
     * 添加领取记录
     * @param $playerId
     * @param $pointId
     * @param $fields
     * @param $expireTime
     */
    public function setInfo($playerId, $pointId, $fields, $expireTime) {
        $key = tt_create_rkey([self::PLAYER_FRIEND_REWARD, $playerId, $pointId]);
        $this->redis->hMSet($key, $fields);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @param $playerId
     * @return array
     */
    public function getList($playerId) {
        $key = tt_create_rkey([self::PLAYER_FRIEND_REWARD_LIST, $playerId]);
        return $this->redis->sMembers($key);
    }

    /**
     * @param $playerId
     * @param $pointId
     * @param $expireTime
     */
    public function addList($playerId, $pointId, $expireTime) {
        $key = tt_create_rkey([self::PLAYER_FRIEND_REWARD_LIST, $playerId]);
        $this->redis->sAdd($key, $pointId);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 添加周战报列表
     * @param $batchNo
     * @param $playerId
     * @param $matchId
     * @param $expireTime
     */
    public function addPlayerMatchList($batchNo, $playerId, $matchId, $expireTime) {
        $key = tt_create_rkey([self::PLAYER_FRIEND_MATCH_LIST, $batchNo, $playerId]);
        $this->redis->zAdd($key, tt_time(), $matchId);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 获取战报列表
     * @param $batchNo
     * @param $playerId
     * @param $start
     * @param $end
     * @return array
     */
    public function getPlayerMatchList($batchNo, $playerId, $start, $end) {
        $key = tt_create_rkey([self::PLAYER_FRIEND_MATCH_LIST, $batchNo, $playerId]);
        return $this->redis->zRange($key, $start, $end);
    }

    /**
     * 添加比赛列表（入库）
     * @param $batchNo
     * @param $playerId
     * @param $matchId
     * @param $data
     * @param $expireTime
     */
    public function addPlayerMatch($batchNo, $playerId, $matchId, $data, $expireTime) {
        $key = tt_create_rkey([self::PLAYER_FRIEND_MATCH, $batchNo, $playerId, $matchId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 获取比赛对应信息
     * @param $batchNo
     * @param $playerId
     * @param $matchId
     * @param array $field
     * @return array|bool|int|string
     */
    public function getPlayerMatch($batchNo, $playerId, $matchId, $field = array()) {
        $key = tt_create_rkey([self::PLAYER_FRIEND_MATCH, $batchNo, $playerId, $matchId]);
        if(!empty($field)) {
            return $this->redis->hMGet($key, $field);
        }
        return $this->redis->hGetAll($key);
    }

    /**
     * 玩家还有切磋战绩
     * @param $batchNo
     * @param $playerId
     * @param $data
     * @param $expireTime
     */
    public function addPlayerMatchRecord($batchNo, $playerId, $data, $expireTime) {
        $key = tt_create_rkey([self::PLAYER_FRIEND_RECORD, $batchNo, $playerId]);
        foreach (['win', 'lose'] as $field) {
            if(!empty($data[$field])) {
                $this->redis->hIncrBy($key, $field, $data[$field]);
            }
            unset($data[$field]);
        }
        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 重载
     * @param $batchNo
     * @param $playerId
     * @param $data
     * @param $expireTime
     */
    public function reloadPlayerMatchRecord($batchNo, $playerId, $data, $expireTime) {
        $key = tt_create_rkey([self::PLAYER_FRIEND_RECORD, $batchNo, $playerId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 获取比赛胜负场数
     * @param $batchNo
     * @param $playerId
     * @param array $field
     * @return array|bool|int|string
     */
    public function getPlayerMatchRecord($batchNo, $playerId, $field = array()) {
        $key = tt_create_rkey([self::PLAYER_FRIEND_RECORD, $batchNo, $playerId]);
        if(!empty($field)) {
            return $this->redis->hMGet($key, $field);
        }
        return $this->redis->hGetAll($key);
    }

    /**
     * 获取每日已推荐列表
     * @param $batchNo
     * @param $playerId
     * @return array|void
     */
    public function getDayRecommendFriendList($batchNo, $playerId) {
        $key = tt_create_rkey([self::PLAYER_FRIEND_DAY_RECOMMEND_LIST, $batchNo, $playerId]);
        return $this->redis->zRange($key, 0, -1, true);
    }

    /**
     * 添加已推荐玩家列表
     * @param $batchNo
     * @param $playerId
     * @param $recommendPlayerId
     * @return int|void
     */
    public function addDayRecommendFriendList($batchNo, $playerId, $recommendPlayerId) {
        $key = tt_create_rkey([self::PLAYER_FRIEND_DAY_RECOMMEND_LIST, $batchNo, $playerId]);
        $this->redis->zAdd($key, tt_time(), $recommendPlayerId);
        $this->redis->expire($key, 86400 * 2);
    }

    /**
     * 删除已推荐好友
     * @param $batchNo
     * @param $playerId
     * @param $recommendPlayerId
     */
    public function remDayRecommendFriendList($batchNo, $playerId, $recommendPlayerId) {
        $key = tt_create_rkey([self::PLAYER_FRIEND_DAY_RECOMMEND_LIST, $batchNo, $playerId]);
        $this->redis->zRem($key, $recommendPlayerId);
    }

    /**
     * 添加玩家当前的推荐列表
     * @param $playerId
     * @param $recommendPlayerId
     * @param $expireTime
     */
    public function addRecommendFriendList($playerId, $recommendPlayerId, $expireTime) {
        $key = tt_create_rkey([self::PLAYER_FRIEND_RECOMMEND_LIST, $playerId]);
        $this->redis->zAdd($key, tt_time(), $recommendPlayerId);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     *
     * @param $playerId
     * @return array|void
     */
    public function getRecommendFriendList($playerId) {
        $key = tt_create_rkey([self::PLAYER_FRIEND_RECOMMEND_LIST, $playerId]);
        return $this->redis->zRange($key, 0, -1);
    }

    /**
     * 删除推荐好友列表
     * @param $playerId
     * @param $recommendPlayerId
     */
    public function remRecommendFriend($playerId, $recommendPlayerId) {
        $key = tt_create_rkey([self::PLAYER_FRIEND_RECOMMEND_LIST, $playerId]);
        $this->redis->zRem($key, $recommendPlayerId);
    }

    /**
     * 推荐好友战力区间
     * @param $batchNo
     * @param $playerId
     * @param $range
     */
    public function addRecommendFriendAbilityRange($batchNo, $playerId, $range) {
        $key = tt_create_rkey([self::PLAYER_FRIEND_RECOMMEND_ABILITY_INFO, $batchNo, $playerId]);
        $this->redis->set($key, $range);
        $this->redis->expire($key, 86400 * 2);
    }

    /**
     * 获取推荐好友的战力区间
     * @param $batchNo
     * @param $playerId
     * @return array|bool|int|string
     */
    public function getRecommendFriendAbilityRange($batchNo, $playerId) {
        $key = tt_create_rkey([self::PLAYER_FRIEND_RECOMMEND_ABILITY_INFO, $batchNo, $playerId]);
        return $this->redis->get($key);
    }

    /**
     * 清除刷新战力区间
     * @param $batchNo
     * @param $playerId
     */
    public function delRecommendFriendAbilityRange($batchNo, $playerId) {
        $key = tt_create_rkey([self::PLAYER_FRIEND_RECOMMEND_ABILITY_INFO, $batchNo, $playerId]);
        $this->redis->delete($key);
    }

    /**
     * @desc 获取玩家名片信息临时缓存
     * @param $playerId
     * @param $lineupType
     * @param $isCenter
     * @return array|bool|string
     */
    public function getPlayerNameCardInfoCache($playerId, $lineupType, $isCenter){
        $key = tt_create_rkey(array(self::CACHE_PLAYER_NAME_CARD_KEY, $playerId, $lineupType, $isCenter));
        return $this->redis->get($key, true);
    }

    /**
     * @desc 设置玩家名片信息临时缓存
     * @param $playerId
     * @param $lineupType
     * @param $isCenter
     * @param $data
     * @param $ttl
     */
    public function setPlayerNameCardInfoCache($playerId, $lineupType, $isCenter, $data, $ttl){
        $key = tt_create_rkey(array(self::CACHE_PLAYER_NAME_CARD_KEY, $playerId, $lineupType, $isCenter));
        $this->redis->set($key, $data, true);
        $this->redis->expire($key, $ttl);
    }

    /**
     * 玩家关系
     * @param $playerId
     * @param $otherPlayerId
     * @param $isCenter
     * @param $data
     * @param $expireTime
     * @return void
     */
    public function setPlayerFriendInfoCache($playerId, $otherPlayerId, $isCenter, $data, $expireTime) {
        $key = tt_create_rkey(array(self::CACHE_PLAYER_FRIEND_INFO_KEY, $playerId, $otherPlayerId, $isCenter));
        $this->redis->set($key, $data, true);
        $this->redis->expire($key, $expireTime);
    }

    public function getPlayerFriendInfoCache($playerId, $otherPlayerId, $isCenter) {
        $key = tt_create_rkey(array(self::CACHE_PLAYER_FRIEND_INFO_KEY, $playerId, $otherPlayerId, $isCenter));
        return $this->redis->get($key, true);
    }

    public function deletePlayerFriendInfoCache($playerId, $otherPlayerId, $isCenter) {
        $key = tt_create_rkey(array(self::CACHE_PLAYER_FRIEND_INFO_KEY, $playerId, $otherPlayerId, $isCenter));
        $this->redis->delete($key);
    }
}