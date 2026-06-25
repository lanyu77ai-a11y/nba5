<?php
/**
 * 数据同步DB
 */
Yaf_Loader::import(QUEUE_PATH.'QueueBase.php');
class SyncBase extends QueueBase {
    const SYNC_MYSQL_QUEUE = 'sync_mysql:queue';

    //同步更新
    const SYNC_UPDATE = 1;

    //同步插入
    const SYNC_INSERT = 2;

    protected $tableFields = array();
    protected $checkInsertTables = array();

    /**
     * 同步Redis队列到Mysql
     * 接受每次队列提供的数据,匹配表名和数据
     */
    public function run($mod) {
        $queueName = tt_create_rkey(array(self::SYNC_MYSQL_QUEUE, $mod));
        $this->init();
        while(true) {
            pcntl_signal_dispatch();

            if($this->isStop()) {
                break;
            }

            try {
                $queue = $this->redis->blPop($queueName, $this->timeout);
                if($queue) {
                    unset($queue[0]);
                    $list = json_decode($queue[1], true);
                } else {
                    usleep(200000);
                    continue;
                }

                if($list) {
                    foreach($list as $data) {
                        $incrFields = $data['incr_fields'] ?? array();
                        unset($data['incr_fields']);
                        try {
                            $this->_sync($data, $incrFields);
                        } catch (Exception $e) {
                            echo $data['_table_name'] . ": " . $e->getMessage()."\n";
                        }
                    }
                }
            } catch (Exception $e) {
                echo $e->getMessage()."\n";
            }
        }
    }

    /**
     * 中间转换层,剔除表字段不存在的数据
     * @param $data
     * @param $incrFields
     */
    private function _sync($data, $incrFields = array()) {
        $table = $data['_table_name'];
        $syncState = $data['_sync_state'];
        $primaries = $data['_primaries'];

        if (!isset($this->tableFields[$table])) {
            return;
        }

        // 删除中间转换数据
        unset($data['_table_name'], $data['_sync_state'], $data['_primaries']);
        $data = $this->filter($table, $primaries, $data);

        //补充主键字段
        foreach($this->tableFields[$table]['primaries'] as $pos => $field) {
            if(!isset($data[$field])) {
                $data[$field] = $primaries[$pos];
            }
        }
        switch ($syncState) {
            case self::SYNC_INSERT:
                $this->syncInsert($table, $primaries, $data, $incrFields);
                break;
            case self::SYNC_UPDATE:
                $this->syncUpdate($table, $primaries, $data, $incrFields);
                break;
        }
    }

    /**
     * 过滤数据
     * @param $table
     * @param $primaries
     * @param $data
     * @return array
     */
    private function filter($table, $primaries, $data) {
        if(C('SYNC_DB_DEBUG')) {
            if (count($this->tableFields[$table]['primaries']) != count($primaries)) {
                echo 'table:' . $table . ' primaries(' . implode(',', $this->tableFields[$table]['conditions']) . ') values (' . implode(',', $primaries) . ')', "\n";
            }
        }

        // 过滤掉不在表字段定义中的数据（始终执行，不仅限于调试模式）
            foreach ($data as $key => $value) {
            if (!isset($this->tableFields[$table]['fields'][$key])) {
                    unset($data[$key]);
                if(C('SYNC_DB_DEBUG')) {
                    echo 'table:' . $table . ' ' . $key . ' not exists', "\n";
                }
            }
        }
        return $data;
    }

    /**
     * 更新数据(id一定是主键)
     * @param $table
     * @param $primaryValues
     * @param $data
     * @param $incrFields
     */
    private function syncUpdate($table, $primaryValues, $data, $incrFields = array()) {
        if(empty($this->tableFields[$table]['conditions'])) {
            return false;
        }
        $flag = false;
        $condition = implode(' and ', $this->tableFields[$table]['conditions']);
        $updateData = $data;
        foreach($this->tableFields[$table]['primaries'] as $pos => $field) {
            unset($updateData[$field]);
            $data[$field] = $primaryValues[$pos];
        }
        $result = $this->mysql->update($table, $updateData, $condition, $primaryValues, $incrFields);
        if (empty($result)) { // 没有更新(更新失败或无需更新数据)
            if(!empty($condition) && !empty($primaryValues)) {
                $list = $this->mysql->query($table, "id", $condition, $primaryValues);
                if (empty($list)) { // 判断是否有记录，无则改为插入操作
                    $result = $this->mysql->insert($table, $data, $incrFields);
                    if (false !== $result) { // 插入成功
                        $flag = true;
                    }
                } else { // 有记录但没有无需更新数据的情况
                    $flag = true;
                }
            }
        } else {
            $flag = true;
        }

        if (!$flag) {
            $this->_writeToError($table, $data);
        }
    }

    private function isUpdate($table, $primaryValues, &$condition) {
        $isUpdate = false;
        if(!empty($this->tableFields[$table]['conditions']) && !empty($primaryValues)) {
            $condition = implode(' and ', $this->tableFields[$table]['conditions']);
            $list = $this->mysql->query($table, "id", $condition, $primaryValues);
            if (!empty($list[0]) && !empty($list[0]["id"])) { // 是否存在记录，有则改为修改操作
                $isUpdate = true;
            }
        }
        return $isUpdate;
    }

    /**
     * 写入数据
     * @param $table
     * @param $primaryValues
     * @param $data
     * @param $incrFields
     */
    private function syncInsert($table, $primaryValues, $data, $incrFields = array()) {
        $flag = false;
        $isUpdate = false;
        $condition = '';
        if (isset($this->checkInsertTables[$table])) {
            $isUpdate = $this->isUpdate($table, $primaryValues, $condition);
        }

        if (!$isUpdate) {
            $result = $this->mysql->insert($table, $data, $incrFields);
            if (false === $result) { // 插入失败
                $isUpdate = $this->isUpdate($table, $primaryValues, $condition);
            } else {
                $flag = true;
            }
        }

        if ($isUpdate) {
            $updateData = $data;
            foreach($this->tableFields[$table]['primaries'] as $field) {
                unset($updateData[$field]);
            }
            $result = $this->mysql->update($table, $updateData, $condition, $primaryValues, $incrFields);
            if (false !== $result) { // 更新成功
                $flag = true;
            }
        }

        if (!$flag) {
            $this->_writeToError($table, $data);
        }
    }

    /**
     * 记录错误数据
     * @param $table
     * @param $data
     */
    private function _writeToError($table, $data) {
        $key = tt_create_rkey(array("error_sql_list", date("Ymd")));
        $this->redis->rPush($key, json_encode(array($table, $data)), true);
        $this->redis->expire($key, 86400 * 30);
        $this->redis->commitMulti();
    }
}