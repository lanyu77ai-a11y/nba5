<?php
class Model_Reload_StarCareer extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        //玩家球星生涯阶段
        $start = 0;
        while (true) {
            $playerStarCareerMemberStageList = Dao("Game_PlayerStarCareerMemberStage")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerStarCareerMemberStageList)) {
                break;
            }
            foreach ($playerStarCareerMemberStageList as $row){
                if(empty($row['player_id'])) {
                    continue;
                }
                //玩家球星生涯表
                $key = tt_create_rkey(array(Model_Redis_StarCareer::PLAYER_STAR_CAREER_MEMBER_STAGE_KEY, $playerId, $row['card_member_id']));
                $this->redis->expireAt($key, $expireTime);
            }
            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家球星生涯详情表
        $start = 0;
        while (true) {
            $list = Dao("Game_PlayerStarCareerMemberStageDetail")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($list)) {
                break;
            }
            foreach ($list as $row){
                if(empty($row['player_id'])) {
                    continue;
                }
                //玩家球星生涯详情表
                $key = tt_create_rkey(array(Model_Redis_StarCareer::PLAYER_STAR_CAREER_MEMBER_STAGE_DETAIL_KEY, $playerId, $row['card_member_id'], $row['stage_level']));
                $this->redis->expireAt($key, $expireTime);
            }
            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }
        $this->commitMulti();
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime) {
        /** @var Model_Redis_StarCareer $redisStarCareer */
        $redisStarCareer = Redis('StarCareer');

        //玩家球星生涯阶段
        $start = 0;
        while (true) {
            $playerStarCareerMemberStageList = Dao("Game_PlayerStarCareerMemberStage")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerStarCareerMemberStageList)) {
                break;
            }
            foreach ($playerStarCareerMemberStageList as $row){
                if(empty($row['player_id'])) {
                    continue;
                }
                unset($row['id']);
                $redisStarCareer->reloadPlayerStarCareerMemberStageInfo($playerId, $row['card_member_id'], $row, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家球星生涯详情表
        $start = 0;
        while (true) {
            $PlayerStarCareerMemberStageDetailList = Dao("Game_PlayerStarCareerMemberStageDetail")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($PlayerStarCareerMemberStageDetailList)) {
                break;
            }

            foreach ($PlayerStarCareerMemberStageDetailList as $row){
                if(empty($row['player_id'])) {
                    continue;
                }
                unset($row['id']);
                $redisStarCareer->reloadPlayerStarCareerMemberStageDetailInfo($playerId, $row['card_member_id'], $row['stage_level'], $row, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }
    }
}