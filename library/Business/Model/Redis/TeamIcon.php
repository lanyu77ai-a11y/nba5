<?php
class Model_Redis_TeamIcon extends Model_Redis_Base {

    //玩家球队图标详细表
    const TABLE_PLAYER_TEAM_ICON_DETAIL     = 'player_team_icon_detail';

    //玩家球队图标详细列表
    const KEY_PLAYER_TEAM_ICON_LIST         = 'player_team_icon_list';
    
    /**
     * @desc    获取玩家球队图标信息
     * @param   $playerId   int  玩家ID
     * @param   $teamIconId int  球队图标
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerTeamIconDetailInfo($playerId, $teamIconId, $fields = array()){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_TEAM_ICON_DETAIL, $playerId, $teamIconId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家球队图标信息
     * @param   $playerId      int      玩家ID
     * @param   $teamIconId    int      球队图标
     * @param   $data          array    要设置的信息
     * @param   $ttl           int      有效期
     */
    public function setPlayerTeamIconDetailInfo($playerId, $teamIconId, $data, $ttl){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_TEAM_ICON_DETAIL, $playerId, $teamIconId));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 添加玩家球队图标详细ID列表
     * @param $playerId
     * @param $teamIconId
     * @param $ttl
     */
    public function addPlayerTeamIconList($playerId, $teamIconId, $ttl) {
        $key = tt_create_rkey(array(self::KEY_PLAYER_TEAM_ICON_LIST, $playerId));
        $this->redis->zAdd($key, $teamIconId, $teamIconId);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc 获取玩家球队图标详细ID列表
     * @param $playerId
     * @param int $start
     * @param int $end
     * @return array|void
     */
    public function getPlayerTeamIconList($playerId, $start = 0, $end = -1) {
        $key = tt_create_rkey(array(self::KEY_PLAYER_TEAM_ICON_LIST, $playerId));
        return $this->redis->zRange($key, $start, $end);
    }
}
