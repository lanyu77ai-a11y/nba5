<?php
class Model_Reload_SocietyGvg extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $period = tt_monday_date_format();
        $pointsRewardList = Static_Data::getSocietyGvgPointsRewardList();
        foreach ($pointsRewardList as $type => $rewardList) {
            foreach ($rewardList as $matchType => $ids) {
                foreach ($ids as $id) {
                    $key = tt_create_rkey(array(Model_Redis_SocietyGvg::PLAYER_SOCIETY_GVG_LEAGUE_REWARD, $period, $playerId, $id));
                    $this->redis->expireAt($key, $expireTime);
                }
            }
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
        /** @var Model_Redis_Society $redisSociety */
        $redisSocietyGvg = Redis('SocietyGvg');
        $period = tt_monday_date_format();
        $receiveList = Dao("Game_PlayerSocietyGvgLeagueReward")->query('period = ? and player_id = ? ', array($period, $playerId));
        if(!empty($receiveList)) {
            foreach ($receiveList as $receiveInfo) {
                unset($receiveInfo['id']);
                $redisSocietyGvg->setPointsRewardInfo($period, $playerId, $receiveInfo['points_id'], $receiveInfo, $expireTime);
            }
        }
    }
}