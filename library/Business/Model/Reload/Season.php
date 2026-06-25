<?php
class Model_Reload_Season extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        $period = tt_monday_date_format();
        $seasonTeamId = Redis('Season')->getPlayerSeasonTeam($playerId, Model_User_Season::COMMON_TYPE, $period);
        if(!empty($seasonTeamId)) {
            $seasonTeamInfo = Redis('Season')->getSeasonTeamInfo($seasonTeamId, ['level']);
            if ($seasonTeamInfo['level']) {
                $honorRewardList = Static_Data::getSeasonRewardList($seasonTeamInfo['level'], Constant_Param::SEASON_REWARD_TYPE_MEMBER_HONOR);
                foreach ($honorRewardList as $honorRewardId => $honorReward) {
                    $key = tt_create_rkey([Model_Redis_Season::TABLE_PLAYER_SEASON_REWARD_PERIOD, $period, $playerId, $honorRewardId]);
                    $this->redis->expire($key, Model_User_Season::EXPIRE_TIME);

                    $key = tt_create_rkey([Model_Redis_Season::TABLE_PLAYER_SEASON_HONOR, $period, $playerId, $honorReward['num']]);
                    $this->redis->expire($key, Model_User_Season::EXPIRE_TIME);
                }
            }
        }

        $keys = [];
        $keys[] = tt_create_rkey([Model_Redis_Season::TABLE_PLAYER_SEASON, $playerId, Model_User_Season::COMMON_TYPE]);
        $keys[] = tt_create_rkey([Model_Redis_Season::PLAYER_SEASON_LIST, $playerId, Model_User_Season::COMMON_TYPE]);

        //赛报
        $nowTime = tt_time();
        $reportList = Redis('Season')->getSeasonReportList($playerId);
        if(!empty($reportList)) {
            //赛报
            $key = tt_create_rkey([Model_Redis_Season::SEASON_REPORT_LIST, $playerId]);
            $this->redis->expire($key, Constant_Param::FIGHT_REPORT_EXPIRE_SECONDS * 2);
            $reportIds = array();
            foreach ($reportList as $seasonReportId => $addTime) {
                if ($nowTime - $addTime > 7 * 86400) {
                    continue;
                }
                $reportIds[] = $seasonReportId;
            }

            foreach ($reportIds as $reportId) {
                $key = tt_create_rkey([Model_Redis_Season::TABLE_SEASON_REPORT, $reportId]);
                $this->redis->expire($key, Constant_Param::FIGHT_REPORT_EXPIRE_SECONDS * 2);

                $key = tt_create_rkey([Model_Redis_Season::TABLE_PLAYER_SEASON_REPORT, $playerId, $reportId]);
                $this->redis->expire($key, $expireTime);
            }
        }

        $date = date('Ymd');
        foreach ([Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN, Constant_Param::SEASON_REWARD_TYPE_DAILY_FAIL,
                     Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN_UNDERDOG,
                     Constant_Param::SEASON_REWARD_TYPE_DAILY_BUZZER_BEATER,
                     Constant_Param::SEASON_REWARD_TYPE_DAILY_WIN_OVER_TIME] as $type) {
            $key = tt_create_rkey([Model_Redis_Season::TABLE_PLAYER_SEASON_REWARD_DATE, $date, $playerId, $type]);
            $this->redis->expire($key, 86400 * 2);
        }
        $key = tt_create_rkey([Model_Redis_Season::TABLE_PLAYER_SEASON_DATE, $date, $playerId]);
        $this->redis->expire($key, 86400 * 2);

        foreach ([Constant_Param::SEASON_REWARD_TYPE_SEASON_REWARD,
                     Constant_Param::SEASON_REWARD_TYPE_WIN_TIMES,
                     Constant_Param::SEASON_REWARD_TYPE_PLAYOFF_ROUND,
                     Constant_Param::SEASON_REWARD_TYPE_MEMBER_HONOR,
                     Constant_Param::SEASON_REWARD_TYPE_ALLSTAR_SQUAD,
                     Constant_Param::SEASON_REWARD_TYPE_ALLSTAR_LINEUP,
                     Constant_Param::SEASON_REWARD_TYPE_ALLSTAR_VOTE,
                     Constant_Param::SEASON_REWARD_TYPE_ALLSTAR_NAME,
                     Constant_Param::SEASON_REWARD_TYPE_ALLSTAR_WIN,
                     Constant_Param::SEASON_REWARD_TYPE_MID_SEASON_REWARD,
                     Constant_Param::SEASON_REWARD_TYPE_MID_SEASON_GROUP_WIN,
                     Constant_Param::SEASON_REWARD_TYPE_MID_SEASON_GROUP_FIRST,
                     Constant_Param::SEASON_REWARD_TYPE_MID_SEASON_PLAYOFF_WIN,
                     Constant_Param::SEASON_REWARD_TYPE_MID_SEASON_NO_FAIL,
                 ] as $type) {
            $key = tt_create_rkey([Model_Redis_Season::TABLE_PLAYER_SEASON_REWARD, $period, $playerId, $type]);
            $this->redis->expire($key, Model_User_Season::EXPIRE_TIME);
        }

        foreach ($keys as $key) {
            $this->redis->expireAt($key, $expireTime);
        }
        $this->commitMulti();
        return true;
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     */
    public function reload($playerId, $expireTime) {
        $list = Dao("Game_PlayerSeason")->query('player_id = ?', [$playerId]);
        foreach ($list as $row) {
            unset($row['id']);
            Redis('Season')->setPlayerSeasonInfo($playerId, $row['type'], $row, $expireTime);
        }

        //查最多10个赛季的数据
        $minPeriod = tt_monday_date_format(-10);

        $listKey = tt_create_rkey([Model_Redis_Season::PLAYER_SEASON_LIST, $playerId, Model_User_Season::COMMON_TYPE]);
        $list = Dao("Game_SeasonTeam")->query('player_id = ? and period >= ? and season_type = ? ', [$playerId, $minPeriod, Model_User_Season::COMMON_TYPE], 'id, period');
        foreach ($list as $row) {
            $this->redis->zAdd($listKey, $row['id'], $row['period']);
        }
        $this->redis->expireAt($listKey, $expireTime);

        //赛报
        $nowTime = tt_time();
        $seasonReportList = Dao("Game_PlayerSeasonReport")->query('player_id = ?', [$playerId], 'id, season_report_id, view_time', 'id DESC');
        if(!empty($seasonReportList)) {
            foreach ($seasonReportList as $seasonReportInfo) {
                $reportInfo = Redis('Season')->getSeasonReportInfo($seasonReportInfo['season_report_id'], array('create_time'));
                if(empty($reportInfo['create_time']) || $nowTime - $reportInfo['create_time'] > 7 * 86400) {
                    break;
                }
                Redis('Season')->addSeasonReportList($playerId, $seasonReportInfo['season_report_id'], $reportInfo['create_time'], $expireTime);
            }
        }
        $this->commitMulti();
    }
}