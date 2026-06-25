<?php
class Dao_Log_FightSnapshot extends Dao_Log_Base {
    /**
     * 设置表名建立Dao与表的关系
     * @return string 表名称
     */
    protected function assignTableName() {
        return "fight_snapshot";
    }
}