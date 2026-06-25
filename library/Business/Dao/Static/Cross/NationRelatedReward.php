<?php
class Dao_Static_Cross_NationRelatedReward extends Dao_Static_Cross_Base {
    /**
     * 设置表名建立Dao与表的关系
     * @return string 表名称
     */
    protected function assignTableName() {
        return "nation_related_reward";
    }
}