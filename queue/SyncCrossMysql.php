<?php
/**
 * 数据同步跨服DB
 */
Yaf_Loader::import(QUEUE_PATH.'SyncBase.php');
class SyncCrossMysql extends SyncBase {
    /**
     * 设置数据表字段
     */
    protected function init() {
        $this->checkInsertTables = C('REDIS_SYNC_CHECK_INSERT_CROSS_TABLES');
        $this->tableFields = include(DAEMON_LOG_PATH.'CrossTableFields.php');
        $this->redisConfig = C('REDIS.CROSS');
        $this->mysqlConnect(C("MYSQL.CROSS"));
        parent::init();
    }
}