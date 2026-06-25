<?php
class Dao_Game_SeasonTeam extends Dao_Game_Base {
    /**
     * 设置表名建立Dao与表的关系
     * @return string 表名称
     */
    protected function assignTableName() {
        return "season_team";
    }
}