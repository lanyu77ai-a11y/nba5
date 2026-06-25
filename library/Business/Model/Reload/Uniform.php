<?php
//球衣重载
class Model_Reload_Uniform extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $playerListKey = tt_create_rkey(array(Model_Redis_Uniform::TABLE_PLAYER_UNIFORM_LIST, $playerId));
        $uniformList = $this->redis->sMembers($playerListKey);
        if(!empty($uniformList)){
            foreach ($uniformList as $uniformId){
                $uniformKey = tt_create_rkey(array(Model_Redis_Uniform::TABLE_PLAYER_UNIFORM, $playerId, $uniformId));
                $this->redis->expireAt($uniformKey, $expireTime);
            }
        }
        $this->redis->expireAt($playerListKey, $expireTime);
        //玩家详情
        $playerDetailKey = tt_create_rkey(array(Model_Redis_Uniform::TABLE_PLAYER_UNIFORM_DETAIL, $playerId));
        $this->redis->expireAt($playerDetailKey, $expireTime);
        $this->commitMulti();


        $seasonIds = Static_Data::getUniformSeasonList();
        if(!empty($seasonIds)){
            foreach ($seasonIds as $seasonId){
                //球衣主题娃娃机
                $themeIds = Static_Data::getUniformSeasonThemeList($seasonId);
                if(!empty($themeIds)){
                    foreach ($themeIds as $themeId){
                        $playerThemeKey = tt_create_rkey(array(Model_Redis_Uniform::TABLE_PLAYER_UNIFORM_THEME, $playerId, $themeId));
                        $this->redis->expireAt($playerThemeKey, $expireTime);
                    }
                }
                $this->commitMulti();

                //羁绊列表
                $typeNumList = Static_Data::getUniformYokeTypeNums($seasonId);
                if(!empty($typeNumList)){
                    foreach ($typeNumList as $type => $typeInfo){
                        $playerYokekey = tt_create_rkey(array(Model_Redis_Uniform::PLAYER_UNIFORM_YOKE, $playerId, $seasonId, $type));
                        $this->redis->expireAt($playerYokekey, $expireTime);
                    }
                }
                $this->commitMulti();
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
    public function reload($playerId, $expireTime){
        $playerUniformDetails = Dao("Game_Player")->querySql("SELECT *  FROM `player_uniform_detail` WHERE id = $playerId");
        if(!empty($playerUniformDetails)){
            $playerUniformDetail = current($playerUniformDetails);
            Redis('Uniform')->setPlayerUniformDetail($playerId, $playerUniformDetail, $expireTime);
        }
        $this->commitMulti();

        //玩家球衣列表
        $playerUniformList = Dao("Game_Player")->querySql("SELECT *  FROM `player_uniform` WHERE player_id = $playerId");
        if(!empty($playerUniformList)){
            foreach ($playerUniformList as $playerUniform){
                $savePlayerUniform = $playerUniform;
                unset($savePlayerUniform['id']);
                Redis('Uniform')->reloadPlayerUniformInfo($playerId, $savePlayerUniform['uniform_id'], $savePlayerUniform, $expireTime);
                //玩家球衣列表++
                Redis('Uniform')->addPlayerUniformPieceList($playerId, $savePlayerUniform['uniform_id'], $expireTime);
            }
        }
        $this->commitMulti();

        $nowTime = tt_time();
        //娃娃机主题
        $playerThemeList = Dao("Game_Player")->querySql("SELECT *  FROM `player_uniform_theme` WHERE player_id = $playerId and end_time >= $nowTime");
        if(!empty($playerThemeList)){
            foreach ($playerThemeList as $playerTheme){
                $saveTheme = $playerTheme;
                unset($saveTheme['id']);
                Redis('Uniform')->setPlayerUniformTheme($playerId, $saveTheme['uniform_theme_id'], $saveTheme, $expireTime);
            }
        }
        $this->commitMulti();

        //羁绊列表
        $playerYokeList = Dao("Game_PlayerStore")->querySql("SELECT *  FROM `player_uniform_yoke` WHERE player_id = $playerId");
        if(!empty($playerYokeList)){
            foreach ($playerYokeList as $playerYoke){
                $saveYoke = $playerYoke;
                unset($saveYoke['id']);
                Redis('Uniform')->setPlayerUniformYoke($playerId, $saveYoke['uniform_season_id'], $saveYoke['type'], $saveYoke, $expireTime);
            }
        }
        $this->commitMulti();
    }


}
