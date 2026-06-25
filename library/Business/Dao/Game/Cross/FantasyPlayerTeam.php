<?php
class Dao_Game_Cross_FantasyPlayerTeam extends Dao_Game_Cross_Base {
    /**
     * 设置表名建立Dao与表的关系
     * @return string 表名称
     */
    protected function assignTableName() {
        return "fantasy_player_team";
    }
}