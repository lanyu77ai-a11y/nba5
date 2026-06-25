<?php
class Model_Redis_StarCareer extends Model_Redis_Base {
    const PLAYER_STAR_CAREER_MEMBER_STAGE_KEY = 'player_star_career_member_stage';//玩家球星生涯表
    const PLAYER_STAR_CAREER_MEMBER_STAGE_DETAIL_KEY = 'player_star_career_member_stage_detail';//玩家球星生涯详情表

    /**
     * @desc    获取玩家指定球员的球星生涯阶段信息
     * @param   $playerId        int 玩家ID
     * @param   $cardMemberId    int 球员ID
     * @param   $fields    array
     * @return  array|bool|int|string
     * @date    2019-11-19
     */
    public function getPlayerStarCareerMemberStageInfo($playerId, $cardMemberId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_STAR_CAREER_MEMBER_STAGE_KEY, $playerId, $cardMemberId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家指定球员的球星生涯阶段信息
     * @param   $playerId        int    玩家ID
     * @param   $cardMemberId    int    球员ID
     * @param   $data            array  要设置的数据
     * @param   $ttl             int    有效期
     * @date    2019-11-19
     */
    public function setPlayerStarCareerMemberStageInfo($playerId, $cardMemberId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_STAR_CAREER_MEMBER_STAGE_KEY, $playerId, $cardMemberId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    重载玩家指定球员的球星生涯阶段信息
     * @param   $playerId        int    玩家ID
     * @param   $cardMemberId    int    球员ID
     * @param   $data            array  要设置的数据
     * @param   $ttl             int    有效期
     * @date    2019-11-19
     */
    public function reloadPlayerStarCareerMemberStageInfo($playerId, $cardMemberId, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_STAR_CAREER_MEMBER_STAGE_KEY, $playerId, $cardMemberId));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    获取玩家指定球员的球星生涯阶段的累计数据
     * @param   $playerId        int    玩家ID
     * @param   $cardMemberId    int    球员ID
     * @param   $stageLevel      int    球员生涯所处阶段ID
     * @return  array|bool|int|string
     * @date    2019-11-19
     */
    public function getPlayerStarCareerMemberStageDetailInfo($playerId, $cardMemberId, $stageLevel){
        $key = tt_create_rkey(array(self::PLAYER_STAR_CAREER_MEMBER_STAGE_DETAIL_KEY, $playerId, $cardMemberId, $stageLevel));
        return $this->redis->hGetAll($key);
    }

    /**
     * @desc    设置玩家指定球员的球星生涯阶段的累计数据
     * @param   $playerId        int    玩家ID
     * @param   $cardMemberId    int    球员ID
     * @param   $stageLevel      int    球员生涯所处阶段ID
     * @param   $data            array  要设置的数据
     * @param   $ttl             int    有效期
     * @date    2019-11-19
     */
    public function setPlayerStarCareerMemberStageDetailInfo($playerId, $cardMemberId, $stageLevel, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_STAR_CAREER_MEMBER_STAGE_DETAIL_KEY, $playerId, $cardMemberId, $stageLevel));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $ttl);
    }

    /**
     * @desc    重载玩家指定球员的球星生涯阶段的累计数据
     * @param   $playerId        int    玩家ID
     * @param   $cardMemberId    int    球员ID
     * @param   $stageLevel      int    球员生涯所处阶段ID
     * @param   $data            array  要设置的数据
     * @param   $ttl             int    有效期
     * @date    2019-11-19
     */
    public function reloadPlayerStarCareerMemberStageDetailInfo($playerId, $cardMemberId, $stageLevel, $data, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_STAR_CAREER_MEMBER_STAGE_DETAIL_KEY, $playerId, $cardMemberId, $stageLevel));
        $this->redis->hMSet($key, $data);
        $this->redis->expireAt($key, $ttl);
    }
}
