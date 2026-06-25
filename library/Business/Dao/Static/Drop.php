<?php

/**
 * @Notes:宝箱
 * @Interface Dao_Static_Drop
 * @author: Lvzhaoxing
 * @Time: 2023/3/23   18:00
 */
class Dao_Static_Drop extends Dao_Static_Base {
    /**
     * 设置表名建立Dao与表的关系
     * @return string 表名称
     */
    protected function assignTableName() {
        return "drop";
    }
}