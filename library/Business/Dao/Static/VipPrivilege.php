<?php
class Dao_Static_VipPrivilege extends Dao_Static_Base {
    /**
     * 设置表名建立Dao与表的关系
     * @return string 表名称
     */
    protected function assignTableName() {
        return "vip_privilege";
    }
}
