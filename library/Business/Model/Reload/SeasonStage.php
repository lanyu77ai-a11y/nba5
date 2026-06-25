<?php
//赛季PVE闯关
class Model_Reload_SeasonStage extends Model_Reload_Base {

    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     * @throws Exception
     */
    public function expired($playerId, $expireTime){
        $numList = Static_Data::getSeasonStageList();
        $teamIds = Static_Data::getTeamList();
        $playerSeasonStage = Redis('SeasonStage')->getPlayerSeasonStage($playerId);
        if($playerSeasonStage){
            $playerSeasonKey = tt_create_rkey(array(Model_Redis_SeasonStage::TABLE_PLAYER_SEASON_STAGE, $playerId));
            $this->redis->expireAt($playerSeasonKey, $expireTime);
            $this->commitMulti();
            foreach ($numList as $num =>$seasonStageId){
                $chapterKey = tt_create_rkey(array(Model_Redis_SeasonStage::TABLE_PLAYER_SEASON_STAGE_CHAPTER, $playerId, $seasonStageId));
                $this->redis->expireAt($chapterKey, $expireTime);

                $playerChapter = Redis('SeasonStage')->getPlayerChapter($playerId, $seasonStageId);
                $times = !empty($playerChapter['times'])?$playerChapter['times']:1;
                //章节30个球队信息
                foreach ($teamIds as $teamId){
                    $chapterTeamKey = tt_create_rkey(array(Model_Redis_SeasonStage::TABLE_PLAYER_SEASON_STAGE_CHAPTER_TEAM, $playerId, $seasonStageId, $times, $teamId));
                    $this->redis->expireAt($chapterTeamKey, $expireTime);
                }
                $this->commitMulti();

                //单个常规赛首通领奖信息
                for ($fightNum = 1; $fightNum <= 82; $fightNum ++){
                    $firstRewardkey = tt_create_rkey(array(Model_Redis_SeasonStage::TABLE_PLAYER_SEASON_STAGE_REWARD, $playerId, $seasonStageId, $fightNum));
                    $this->redis->expireAt($firstRewardkey, $expireTime);
                }
                $this->commitMulti();
            }
        }
        //玩家成就
        $typeList = Static_Data::getSeasonStageAchievementTypes();
        foreach ($typeList as $typeStr){
            list($season, $type, $subType) = explode(":", $typeStr);
            $playerAchievekey = tt_create_rkey(array(Model_Redis_SeasonStage::TABLE_PLAYER_SEASON_STAGE_ACHIEVEMENT, $playerId, $season, $type, $subType));
            $this->redis->expireAt($playerAchievekey, $expireTime);
            $this->commitMulti();
        }


        foreach ($numList as $num =>$seasonId){
            //成就类型 3=指定赛季季后赛进入第几轮(指定赛季)
            for ($round =1; $round <=5 ;$round ++){
                $playerAchievekey = tt_create_rkey(array(Model_Redis_SeasonStage::TABLE_PLAYER_SEASON_STAGE_ACHIEVEMENT, $playerId, $seasonId, Model_User_SeasonStage::ACHIEVE_TYPE_PLAYOFF_ROUND, $round));
                $this->redis->expireAt($playerAchievekey, $expireTime);
                $this->commitMulti();
            }
            //成就类型 5=指定球队获得冠军(指定球队)
            foreach ($teamIds as $teamId){
                $playerAchievekey = tt_create_rkey(array(Model_Redis_SeasonStage::TABLE_PLAYER_SEASON_STAGE_ACHIEVEMENT, $playerId, $seasonId, Model_User_SeasonStage::ACHIEVE_TYPE_TEAM_CHAMPION, $teamId));
                $this->redis->expireAt($playerAchievekey, $expireTime);
                $this->commitMulti();
            }
        }

        //玩家历史参与记录
        $playerHistoryKey = tt_create_rkey(array(Model_Redis_SeasonStage::TABLE_PLAYER_SEASON_STAGE_HISTORY, $playerId));
        $this->redis->expireAt($playerHistoryKey, $expireTime);
        $this->commitMulti();
        return true;
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     */
    public function reload($playerId, $expireTime){
        $playerSeason = Dao("Game_PlayerSeasonStage")->findById($playerId);
        if($playerSeason){
            Redis('SeasonStage')->setPlayerSeasonStage($playerId, $playerSeason, $expireTime);
        }
        $this->commitMulti();
        $playerChapters = Dao("Game_PlayerSeasonStageChapter")->query('player_id =?' , array($playerId));
        if($playerChapters){
            foreach ($playerChapters as $playerChapter){
                $saveChapter = $playerChapter;
                unset($saveChapter['id']);
                Redis('SeasonStage')->setPlayerChapter($playerId, $playerChapter['season_id'], $saveChapter, $expireTime);
                //本次30个球队信息都要加载
                $playerChapterTeams = Dao("Game_PlayerSeasonStageChapterTeam")->query('player_id =? and season_id =? and times =? ' , array($playerId, $playerChapter['season_id'], $playerChapter['times']));
                if($playerChapterTeams){
                    foreach ($playerChapterTeams as $playerChapterTeam){
                        $saveChapterTeam = $playerChapterTeam;
                        unset($saveChapterTeam['id']);
                        Redis('SeasonStage')->setChapterTeam($playerId, $saveChapterTeam['season_id'],$saveChapterTeam['times'], $saveChapterTeam['team_id'], $saveChapterTeam, $expireTime);
                    }
                }

                $this->commitMulti();
                //单章首通领奖信息
                $playerFirstRewards = Dao("Game_PlayerSeasonStageChapterReward")->query('player_id =? and season_id =? ' , array($playerId, $playerChapter['season_id']));
                if($playerFirstRewards){
                    foreach ($playerFirstRewards as $playerFirstReward){
                        $saveReward = $playerFirstReward;
                        unset($saveReward['id']);
                        Redis('SeasonStage')->setPlayerChapterReward($playerId, $saveReward['season_id'], $saveReward['num'], $saveReward, $expireTime);
                    }
                }
                $this->commitMulti();
            }
        }
        //成就
        $playerAchieves = Dao("Game_PlayerSeasonStageAchievement")->query('player_id =?' , array($playerId));
        if($playerAchieves){
            foreach ($playerAchieves as $playerAchieve){
                $saveAchieve = $playerAchieve;
                unset($saveAchieve['id']);
                Redis('SeasonStage')->setPlayerSeasonStageAchieve($playerId, $saveAchieve['season'], $saveAchieve['type'], $saveAchieve['sub_type'], $saveAchieve, $expireTime);
                $this->commitMulti();
            }
        }

        //历史记录,最近30条打满常规赛记录
        $playerHistorys = Dao("Game_PlayerSeasonStageChapterTeam")->query('player_id = ? and (win + lose >= 82) and join_time > ? and out_time > ?' , array($playerId, 0, 0), "*", 'join_time desc', 0, 30);
        if($playerHistorys){
            foreach ($playerHistorys as $playerHistory){
                if(empty($playerHistory['win_list'])){
                    continue;
                }
                $saveHistory = $playerHistory;
                unset($saveHistory['win_list']);
                Redis('SeasonStage')->addPlayerChapterHistory($playerId, $saveHistory, $expireTime);
            }
        }
        $this->commitMulti();
        return true;

    }

}
