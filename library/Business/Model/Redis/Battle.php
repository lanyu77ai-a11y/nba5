<?php
class Model_Redis_Battle extends Model_Redis_Base {

    const PLAYER_BATTLE_KEY                  = 'player_battle';
    const PLAYER_BATTLE_DETAIL_KEY           = 'player_battle_detail';
    const PLAYER_BATTLE_CARD_MEMBER_KEY      = 'player_battle_card_member';
    const PLAYER_BATTLE_CARD_MEMBER_LIST_KEY = 'player_battle_card_member_list';
    const PLAYER_BATTLE_BARRIER_KEY          = 'player_battle_barrier';
    const PLAYER_BATTLE_BARRIER_STAR_KEY     = 'player_battle_barrier_star';
    const PLAYER_BATTLE_STAR_REWARD_KEY      = 'player_battle_star_reward';
    const PLAYER_BATTLE_PASSPORT_KEY         = 'player_battle_passport';
    const PLAYER_BATTLE_PASSPORT_REWARD_KEY  = 'player_battle_passport_reward';

    /**
     * @desc    获取玩家血战到底信息
     * @param   $playerId
     * @param   $fields    array
     * @return  array|bool|int|string
     * @date    2019-12-5
     */
    public function getPlayerBattleInfo($playerId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_BATTLE_KEY, $playerId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家血战到底信息
     * @param   $playerId
     * @param   $data      array    要设置的数据
     * @param   $expireTime
     * @date    2019-12-5
     */
    public function setPlayerBattleInfo($playerId, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_BATTLE_KEY, $playerId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc    重载玩家血战到底信息
     * @param   $playerId
     * @param   $data      array    要设置的数据
     * @param   $expireTime
     * @date    2019-12-5
     */
    public function reloadPlayerBattleInfo($playerId, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_BATTLE_KEY, $playerId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc    获取玩家血战到底详细信息
     * @param   $playerId
     * @param   $day      int    日期
     * @param   $times    int    次数
     * @param   $fields    array
     * @return  array|bool|int|string
     * @date    2019-12-5
     */
    public function getPlayerBattleDetailInfo($playerId, $day, $times, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_BATTLE_DETAIL_KEY, $playerId, $day, $times));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家血战到底详细信息
     * @param   $playerId
     * @param   $day      int    日期
     * @param   $times    int    次数
     * @param   $data      array    要设置的数据
     * @param   $expireTime
     * @date    2019-12-5
     */
    public function setPlayerBattleDetailInfo($playerId, $day, $times, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_BATTLE_DETAIL_KEY, $playerId, $day, $times));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc    获取玩家血战到底卡牌信息
     * @param   $playerId
     * @param   $day      int    日期
     * @param   $times    int    次数
     * @param   $cardMemberId
     * @param   $fields    array
     * @return  array|bool|int|string
     * @date    2019-12-5
     */
    public function getPlayerBattleCardInfo($playerId, $day, $times, $cardMemberId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_BATTLE_CARD_MEMBER_KEY, $playerId, $day, $times, $cardMemberId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家血战到底卡牌信息
     * @param   $playerId
     * @param   $day            int    日期
     * @param   $times          int    次数
     * @param   $cardMemberId
     * @param   $data            array   要设置的数据
     * @date    2019-12-5
     */
    public function setPlayerBattleCardInfo($playerId, $day, $times, $cardMemberId, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_BATTLE_CARD_MEMBER_KEY, $playerId, $day, $times, $cardMemberId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc 设置玩家挑战卡牌列表
     * @param $playerId
     * @param $day
     * @param $times
     * @param $cardMemberId
     * @param $expireTime
     * @return void
     */
    public function addPlayerBattleCardList($playerId, $day, $times, $cardMemberId, $expireTime) {
        $key = tt_create_rkey(array(self::PLAYER_BATTLE_CARD_MEMBER_LIST_KEY, $playerId, $day, $times));
        $this->redis->zAdd($key, $cardMemberId, $cardMemberId);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc 获取玩家挑战卡牌列表
     * @param $playerId
     * @param $day
     * @param $times
     * @return array|null
     */
    public function getPlayerBattleCardList($playerId, $day, $times) {
        $key = tt_create_rkey(array(self::PLAYER_BATTLE_CARD_MEMBER_LIST_KEY, $playerId, $day, $times));
        return $this->redis->zRange($key, 0, -1);
    }

    /**
     * @desc    获取玩家血战到底关卡信息
     * @param   $playerId
     * @param   $day             int     日期
     * @param   $times           int     次数
     * @param   $barrierNo       int     关卡号
     * @param   $fields    array
     * @return  array|bool|int|string
     * @date    2019-12-6
     */
    public function getPlayerBattleBarrierInfo($playerId, $day, $times, $barrierNo, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_BATTLE_BARRIER_KEY, $playerId, $day, $times, $barrierNo));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家血战到底关卡信息
     * @param   $playerId
     * @param   $day             int     日期
     * @param   $times           int     次数
     * @param   $barrierNo       int     关卡号
     * @param   $data            array   要设置的数据
     * @date    2019-12-6
     */
    public function setPlayerBattleBarrierInfo($playerId, $day, $times, $barrierNo, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_BATTLE_BARRIER_KEY, $playerId, $day, $times, $barrierNo));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc    获取玩家血战到底关卡星数信息
     * @param   $playerId
     * @param   $day             int     日期
     * @param   $times           int     次数
     * @param   $barrierNo       int     关卡号
     * @param   $fields    array
     * @return  array|bool|int|string
     * @date    2022-07-01
     */
    public function getPlayerBattleBarrierStarInfo($playerId, $day, $times, $barrierNo, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_BATTLE_BARRIER_STAR_KEY, $playerId, $day, $times, $barrierNo));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }
    /**
     * @desc    设置玩家血战到底关卡星数信息
     * @param   $playerId
     * @param   $day             int     日期
     * @param   $times           int     次数
     * @param   $barrierNo       int     关卡号
     * @param   $data            array   要设置的数据
     * @param   $expireTime
     * @date    2022-07-01
     */
    public function setPlayerBattleBarrierStarInfo($playerId, $day, $times, $barrierNo, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_BATTLE_BARRIER_STAR_KEY, $playerId, $day, $times, $barrierNo));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc    获取玩家血战到底星级奖励信息
     * @param   $playerId
     * @param   $day             int     日期
     * @param   $times           int     次数
     * @param   $starRewardId    int     奖励主键ID
     * @param   $fields    array
     * @return  array|bool|int|string
     * @date    2019-12-7
     */
    public function getPlayerStarRewardInfo($playerId, $day, $times, $starRewardId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_BATTLE_STAR_REWARD_KEY, $playerId, $day, $times, $starRewardId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家血战到底星级奖励信息
     * @param   $playerId
     * @param   $day             int     日期
     * @param   $times           int     次数
     * @param   $starRewardId    int     奖励主键ID
     * @param   $data            array   要设置的数据
     * @date    2019-12-7
     */
    public function setPlayerStarRewardInfo($playerId, $day, $times, $starRewardId, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_BATTLE_STAR_REWARD_KEY, $playerId, $day, $times, $starRewardId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc    获取玩家血战到底通行证信息
     * @param   $playerId  int  玩家ID
     * @param   $period    int  期次
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerBattlePassportInfo($playerId, $period, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_BATTLE_PASSPORT_KEY, $playerId, $period));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家血战到底通行证信息
     * @param   $playerId      int      玩家ID
     * @param   $period        int      期次
     * @param   $data          array    要设置的信息
     * @param   $expireTime    int      有效期
     */
    public function setPlayerBattlePassportInfo($playerId, $period, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_BATTLE_PASSPORT_KEY, $playerId, $period));

        if(!empty($data)) {
            foreach (['star_num'] as $field) {
                if(!empty($data[$field])) {
                    $this->redis->hIncrBy($key, $field, $data[$field]);
                }
                unset($data[$field]);
            }
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc    重载玩家血战到底通行证信息
     * @param   $playerId      int      玩家ID
     * @param   $period        int      期次
     * @param   $data          array    要设置的信息
     * @param   $expireTime    int      有效期
     */
    public function reloadPlayerBattlePassportInfo($playerId, $period, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_BATTLE_PASSPORT_KEY, $playerId, $period));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc 获取玩家通行证领取信息
     * @param $playerId
     * @param $period
     * @param $rewardId
     * @param $fields
     * @return array|false|void
     * @throws Exception
     */
    public function getPlayerBattlePassportRewardInfo($playerId, $period, $rewardId, $fields = []){
        $key = tt_create_rkey([self::PLAYER_BATTLE_PASSPORT_REWARD_KEY, $playerId, $period, $rewardId]);
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc 设置玩家通行证奖励信息
     * @param $playerId
     * @param $period
     * @param $rewardId
     * @param $data
     * @param $expireTime
     * @return void
     */
    public function setPlayerBattlePassportRewardInfo($playerId, $period, $rewardId, $data, $expireTime) {
        $key = tt_create_rkey([self::PLAYER_BATTLE_PASSPORT_REWARD_KEY, $playerId, $period, $rewardId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc 重载玩家通行证奖励信息
     * @param $playerId
     * @param $period
     * @param $rewardId
     * @param $data
     * @param $expireTime
     * @return void
     */
    public function reloadPlayerBattlePassportRewardInfo($playerId, $period, $rewardId, $data, $expireTime) {
        $key = tt_create_rkey([self::PLAYER_BATTLE_PASSPORT_REWARD_KEY, $playerId, $period, $rewardId]);
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $expireTime);
    }
}
