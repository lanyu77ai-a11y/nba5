<?php
//赛季模式闯关
class Model_Redis_SeasonStage extends Model_Redis_Base {
    //玩家赛季闯关总信息 (已reload) (不用合服)
    const TABLE_PLAYER_SEASON_STAGE  = 'player_season_stage';

    //玩家赛季闯关单个章节信息(已reload) (不用合服)
    const TABLE_PLAYER_SEASON_STAGE_CHAPTER  = 'player_season_stage_chapter';

    //玩家赛季闯关单个章节单个球队信息(已reload) (不用合服)
    const TABLE_PLAYER_SEASON_STAGE_CHAPTER_TEAM  = 'player_season_stage_chapter_team';

    //玩家赛季闯关单个章节首通领奖信息(已reload) (不用合服)
    const TABLE_PLAYER_SEASON_STAGE_REWARD  = 'player_season_stage_chapter_reward';

    //玩家赛季闯关成就信息(已reload) (不用合服)
    const TABLE_PLAYER_SEASON_STAGE_ACHIEVEMENT = 'player_season_stage_achievement';

    //玩家赛季闯关历史记录(保留近30条)(已reload) (不用合服)
    const TABLE_PLAYER_SEASON_STAGE_HISTORY  = 'player_season_stage_chapter_history';

    //玩家单日体力购买次数
    const PLAYER_SEASON_STAGE_POWER_DAILY_BUY = 'player_season_stage_power_daily_buy';

    /**
     * 获取玩家赛季闯关信息
     * @param $id
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerSeasonStage($playerId, $fields = array()){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_SEASON_STAGE, $playerId));
        $result =  $this->getInfoByKey($key, $fields);
        return $result;
    }

    /**
     * 保存玩家赛季闯关信息
     * @param $id
     * @param array $fields
     * @return array|bool|int|string
     */
    public function setPlayerSeasonStage($playerId, $fields, $expireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_SEASON_STAGE, $playerId));
        $this->redis->hMSet($key , $fields);
        if($expireTime > 0){
            $this->redis->expireAt($key, $expireTime);
        }
    }

    /**
     * 获取玩家赛季闯关单章节信息
     * @param $id
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerChapter($playerId, $stageId ,$fields = array()){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_SEASON_STAGE_CHAPTER, $playerId, $stageId));
        $result =  $this->getInfoByKey($key, $fields);
        return $result;
    }

    /**
     * 保存玩家赛季闯关单章节信息
     * @param $id
     * @param array $fields
     * @return array|bool|int|string
     */
    public function setPlayerChapter($playerId, $stageId, $fields, $expireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_SEASON_STAGE_CHAPTER, $playerId, $stageId));
        $this->redis->hMSet($key , $fields);
        if($expireTime > 0){
            $this->redis->expireAt($key, $expireTime);
        }
    }


    /**
     * 获取玩家赛季闯关单章节信息
     * @param $id
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerChapterTeam($playerId, $stageId, $times ,$teamId, $fields = array()){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_SEASON_STAGE_CHAPTER_TEAM, $playerId, $stageId, $times, $teamId));
        $result =  $this->getInfoByKey($key, $fields);
        return $result;
    }

    //删除玩家历史赛季球队数据
    public function delPlayerChapterTeam($playerId, $stageId, $times ,$teamId){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_SEASON_STAGE_CHAPTER_TEAM, $playerId, $stageId, $times, $teamId));
        $this->redis->delete($key);
    }

    /**
     * 保存玩家赛季闯关单章节球队信息
     * @param $id
     * @param array $fields
     * @return array|bool|int|string
     */
    public function setChapterTeam($playerId, $stageId, $times, $teamId ,$fields, $expireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_SEASON_STAGE_CHAPTER_TEAM, $playerId, $stageId, $times, $teamId));
        $this->redis->hMSet($key , $fields);
        if($expireTime > 0){
            $this->redis->expireAt($key, $expireTime);
        }
    }

    //批量获取球队赛季列表
    public function pGetChapterTeams($playerId, $stageId, $times, $teamIds){
        $keys = array();
        foreach ($teamIds as $teamId){
            $key = tt_create_rkey(array(self::TABLE_PLAYER_SEASON_STAGE_CHAPTER_TEAM, $playerId, $stageId, $times, $teamId));
            $keys[] = $key;
        }
        return $this->redis->pipeline($keys, 'hGetAll');
    }

    //累加
    public function hincrChapterTeam($playerId, $stageId, $times, $teamId ,$field, $addNum , $expireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_SEASON_STAGE_CHAPTER_TEAM, $playerId, $stageId, $times, $teamId));
        $this->redis->hIncrBy($key , $field, $addNum);
        if($expireTime > 0){
            $this->redis->expireAt($key, $expireTime);
        }
    }

    /**
     * 获取玩家赛季闯关领奖信息
     * @param $id
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerChapterReward($playerId, $stageId, $fightNum, $fields = array()){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_SEASON_STAGE_REWARD, $playerId, $stageId, $fightNum));
        $result =  $this->getInfoByKey($key, $fields);
        return $result;
    }

    /**
     * 保存玩家赛季闯关领奖信息
     * @param $id
     * @param array $fields
     * @return array|bool|int|string
     */
    public function setPlayerChapterReward($playerId, $stageId, $fightNum, $fields, $expireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_SEASON_STAGE_REWARD, $playerId, $stageId, $fightNum));
        $this->redis->hMSet($key , $fields);
        if($expireTime > 0){
            $this->redis->expireAt($key, $expireTime);
        }
    }

    /**
     * 玩家历史记录,保留最近30条
     * @param $playerId
     * @param $stageId
     * @param $teamId
     * @param $addTime
     * @param $expireTime
     */
    public function addPlayerChapterHistory($playerId, $chapterTeamInfo, $expireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_SEASON_STAGE_HISTORY, $playerId));
        $this->redis->lPush($key, json_encode($chapterTeamInfo));
        $this->redis->lTrim($key, 0, 40 - 1);
        if($expireTime > 0){
            $this->redis->expireAt($key, $expireTime);
        }
    }

    /**
     * 获取玩家历史记录
     * @param $playerId
     * @return array
     * @throws Exception
     */
    public function getPlayerChapterHistory($playerId){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_SEASON_STAGE_HISTORY, $playerId));
        $list = $this->redis->lRange($key, 0, -1);
        return $list;
    }

    //获取玩家赛季闯关成就信息
    public function getPlayerSeasonStageAchieve($playerId, $season, $type, $subType,  $fields = array()){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_SEASON_STAGE_ACHIEVEMENT, $playerId, $season, $type, $subType));
        $result =  $this->getInfoByKey($key, $fields);
        return $result;
    }

    //保存玩家赛季成就
    public function setPlayerSeasonStageAchieve($playerId, $season, $type, $subType , $fields, $expireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_SEASON_STAGE_ACHIEVEMENT, $playerId, $season, $type, $subType));
        $this->redis->hMSet($key, $fields);
        if($expireTime > 0){
            $this->redis->expireAt($key, $expireTime);
        }
    }

    //玩家赛季成就数量++
    public function hincrPlayerSeasonStageAchieve($playerId, $season, $type, $subType, $addNum, $expireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_SEASON_STAGE_ACHIEVEMENT, $playerId, $season, $type, $subType));
        $this->redis->hIncrBy($key, 'num', $addNum);
        if($expireTime > 0){
            $this->redis->expireAt($key, $expireTime);
        }
    }

    /**
     * 获取玩家单日购买体力次数
     * @param $day
     * @param $playerId
     * @return int
     */
    public function getDayBuyPowerTimes($day, $playerId){
        $key = tt_create_rkey(array(self::PLAYER_SEASON_STAGE_POWER_DAILY_BUY, $day ));
        return (int)$this->redis->hGet($key, $playerId);
    }

    /**
     * 增加玩家单日购买体力次数
     * @param $day
     * @param $playerId
     * @param $num
     * @param $expireSecons
     */
    public function incrDayBuyPowerTimes($day, $playerId,  $num, $expireSecons){
        $key = tt_create_rkey(array(self::PLAYER_SEASON_STAGE_POWER_DAILY_BUY, $day ));
        $this->redis->hIncrBy($key, $playerId, $num);
        $this->redis->expire($key, $expireSecons);
    }
}
