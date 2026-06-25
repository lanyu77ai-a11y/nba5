<?php

abstract class Dao_Static_Cross_Base extends Dao_Base {
    /**
     * 设置表名建立Dao与表的关系
     * @return string 表名称
     */
    protected function assignTableName() {}

    /**
     * 架构函数
     * @param array $dbConfig 数据库连接配置
     */
    public function __construct($dbConfig = array()) {
        parent::__construct(empty($dbConfig) ? C("MYSQL.STATIC_CROSS") : $dbConfig);
        $this->setTrueTableName($this->assignTableName());
    }
}