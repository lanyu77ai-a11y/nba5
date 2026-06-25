<?php
class Model_Reload_Title extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        $key = tt_create_rkey([Model_Redis_Title::TABLE_PLAYER_TITLE_BATTLE, $playerId]);
        $this->redis->expireAt($key, $expireTime);
        $this->commitMulti();
        $titleList = Static_Data::getTitleList();
        foreach ($titleList as $title){
            $key = tt_create_rkey([Model_Redis_Title::PLAYER_TITLES, $playerId]);
            $this->redis->expireAt($key, $expireTime);
            $this->commitMulti();

            $key = tt_create_rkey([Model_Redis_Title::TABLE_PLAYER_TITLE, $playerId, $title['id']]);
            $this->redis->expireAt($key, $expireTime);
            $this->commitMulti();
        }
        $this->commitMulti();
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     */
    public function reload($playerId, $expireTime) {
        $playerTitleList = Dao('Game_PlayerTitle')->query('player_id=?', $playerId);
        foreach ($playerTitleList as $playerTitle){
            unset($playerTitle['id']);
            Redis('Title')->setTitleList($playerId, $playerTitle['title_id'], $expireTime);
            Redis('Title')->setTitle($playerId, $playerTitle['title_id'], $playerTitle, $expireTime);
            $this->commitMulti();
        }
        $playerTitleBattle = Dao('Game_PlayerTitleBattle')->find('player_id=?', $playerId);
        if(!empty($playerTitleBattle)){
            unset($playerTitleBattle['id']);
            Redis('Title')->setTitleBattle($playerId, $playerTitleBattle, $expireTime);
            $this->commitMulti();
        }
        $this->commitMulti();
    }
}