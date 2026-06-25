<?php

/**
 * mysql数据库操作
 * Created by liyang
 * Date: 2016-07-04 14:01
 */
require_once "Driver/DriverPDO.php";

class MysqlCore extends DriverPDO {
    /**
     * 构建mysql数据库连接字符串
     * @param array $config 默认来自配置文件，可自行配置host dbname  [port charset]
     * @return string
     */
    protected function buildDSN($config) {
        $result = "mysql:dbname={$config['dbname']};host={$config['host']}";
        if(!empty($config['port'])) {
            $result .= ";port={$config['port']}";
        }
        else if(!empty($config['socket'])){
            $result  .= ";unix_socket={$config['socket']}";
        }
        else {
            $result .= ";port=3306";
        }

        if(!empty($config['charset'])){
            $result  .= ";charset={$config['charset']}";
        }
        else { // 默认utf8
            $result  .= ';charset=utf8';
        }
        return $result;
    }

    /**
     * 获得字段
     * 需要 定义PROJECT_PATH
     * @param string $dbName
     * @param string $tableName
     * @return array
     */
    public function getFields($dbName, $tableName) {
        $this->initConnect();
        $sql   = 'SHOW COLUMNS FROM `'.$dbName.'`.' . $tableName;
        $fields = $this->querySql($sql, array());
        $result   =   array();
        if($fields) {
            foreach ($fields as $key => $val) {
                if(PDO::CASE_LOWER != $this->_linkId->getAttribute(PDO::ATTR_CASE)){
                    $val = array_change_key_case ( $val ,  CASE_LOWER );
                }
                $result[$val['field']] = array(
                    'name'    => $val['field'],
                    'type'    => $val['type'],
                    'notnull' => (bool) ($val['null'] === ''), // not null is empty, null is yes
                    'default' => $val['default'],
                    'primary' => (strtolower($val['key']) == 'pri'),
                    'autoinc' => (strtolower($val['extra']) == 'auto_increment'),
                );
            }
        }
        return $result;
    }

    /**
     * 分析sql
     * @param $sql
     * @param $params
     * @return array
     */
    protected function analyseSql($sql, $params) {
        while (strpos($sql, '?') > 0) {
            $sql = preg_replace('/\?/', "'" . array_shift($params) . "'", $sql, 1);
        }

        $explain = array();
        $stmt = $this->_linkId->query("EXPLAIN " . $sql);
        if ($stmt instanceof PDOStatement) {
            $explain = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $explain['sql'] = $sql;
            $stmt->closeCursor();
        }
        return $explain;
    }

    /**
     * 销毁
     */
    public function destroy() {
        parent::close();
    }
}