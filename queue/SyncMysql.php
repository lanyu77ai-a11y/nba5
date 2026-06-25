<?php
/**
 * 数据同步DB
 */
Yaf_Loader::import(QUEUE_PATH.'SyncBase.php');
class SyncMysql extends SyncBase {
    /**
     * 设置数据表字段
     */
    protected function init() {
        $this->checkInsertTables = C('REDIS_SYNC_CHECK_INSERT_TABLES');
        $this->tableFields = include(DAEMON_LOG_PATH.'TableFields.php');

        $this->mysqlConnect(C("MYSQL.DEFAULT"));
        parent::init();
    }
}