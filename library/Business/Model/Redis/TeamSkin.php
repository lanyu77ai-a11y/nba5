<?php
class Model_Redis_TeamSkin extends Model_Redis_Base {

    //玩家球队皮肤表
    const TABLE_PLAYER_TEAM_SKIN            = 'player_team_skin';

    //玩家球队皮肤详细表
    const TABLE_PLAYER_TEAM_SKIN_DETAIL     = 'player_team_skin_detail';

    //玩家球队皮肤详细列表
    const KEY_PLAYER_TEAM_SKIN_LIST         = 'player_team_skin_list';

    /**
     * @desc 获取球队皮肤信息
     * @param $playerId int 玩家id
     * @param array $fields
     * @return int|mixed
     */
    public function getPlayerTeamSkinInfo($playerId, array $fields = array()){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_TEAM_SKIN, $playerId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc 保存球队皮肤信息
     * @param $playerId
     * @param $fields
     * @param $expireTime
     * @return int|mixed
     */
    public function setPlayerTeamSkinInfo($playerId, $fields, $expireTime){
        $playerLineupKey = tt_create_rkey(array(self::TABLE_PLAYER_TEAM_SKIN, $playerId));
        $this->redis->hMSet($playerLineupKey, $fields);
        $this->redis->expireAt($playerLineupKey , $expireTime);
    }

    /**
     * @desc    获取玩家球队皮肤信息
     * @param   $playerId   int  玩家ID
     * @param   $teamSkinId int  球队皮肤
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerTeamSkinDetailInfo($playerId, $teamSkinId, $fields = array()){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_TEAM_SKIN_DETAIL, $playerId, $teamSkinId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家球队皮肤信息
     * @param   $playerId      int      玩家ID
     * @param   $teamSkinId    int      球队皮肤
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerTeamSkinDetailInfo($playerId, $teamSkinId, $data, $ttl){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_TEAM_SKIN_DETAIL, $playerId, $teamSkinId));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 添加玩家球队皮肤详细ID列表
     * @param $playerId
     * @param $teamSkinId
     * @param $ttl
     */
    public function addPlayerTeamSkinList($playerId, $teamSkinId, $ttl) {
        $key = tt_create_rkey(array(self::KEY_PLAYER_TEAM_SKIN_LIST, $playerId));
        $this->redis->zAdd($key, $teamSkinId, $teamSkinId);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 获取玩家球队皮肤详细ID列表
     * @param $playerId
     * @param int $start
     * @param int $end
     * @return array|void
     */
    public function getPlayerTeamSkinList($playerId, $start = 0, $end = -1) {
        $key = tt_create_rkey(array(self::KEY_PLAYER_TEAM_SKIN_LIST, $playerId));
        return $this->redis->zRange($key, $start, $end);
    }
}
