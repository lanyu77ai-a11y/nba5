<?php
/**
 * 数据库连接驱动
 * Created by liyang
 * Date: 2016-07-04 14:01
 */
abstract class DriverPDO {

    // 数据库连接参数配置
    // 根据连接参数配置不同切换数据库连接
    protected $config     = array(
        'type'              =>  '',     // 数据库类型
        'host'          =>  '127.0.0.1', // 服务器地址
        'dbname'          =>  '',          // 数据库名
        'user'          =>  '',      // 用户名
        'password'          =>  '',          // 密码
        'port'          =>  '3306',        // 端口
        'dsn'               =>  '', //
        'charset'           =>  'utf8mb4',      // 数据库编码默认采用utf8mb4
        'prefix'            =>  '',    // 数据库表前缀
        'debug'             =>  false, // 数据库调试模式
        'deploy'            =>  0, // 数据库部署方式:0 集中式(单一服务器),1 分布式(主从服务器)
        'rw_separate'       =>  false,       // 数据库读写是否分离 主从式有效
        'master_num'        =>  1, // 读写分离后 主服务器数量
        'slave_no'          =>  '', // 指定从服务器序号
        'db_like_fields'    =>  '',
    );

    /**
     * @var PDO
     */
    protected $_linkId    = null;

    /**
     * ping的有效期
     * @var int
     */
    private $_lastPingTime = 0;

    //ping时间间隔(15分钟)
    private $_pingValidity = 900;

    /**
     * 数据表名
     * @var null
     */
    protected $tableName = null;

    // PDO连接参数
    protected $options = array(
        PDO::ATTR_CASE              =>  PDO::CASE_NATURAL,
        PDO::ATTR_ERRMODE           =>  PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_ORACLE_NULLS      =>  PDO::NULL_NATURAL,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",
        PDO::ATTR_STRINGIFY_FETCHES =>  false,
        PDO::ATTR_TIMEOUT => 3,
    );

    /**
     * 构建数据库连接字符串
     * @param array $config
     * @return string
     */
    abstract protected function buildDSN($config);

    /**
     * 分析sql
     * @param $sql
     * @param $params
     * @return mixed
     */
    abstract protected function analyseSql($sql, $params);

    /**
     * 数据库配置
     * @param array $config 数据库配置数组
     */
    function __construct($config = array()) {
        $this->config = array_merge($this->config, $config);
    }

    function __destruct() {
        $this->close();
    }

    function close() {
        unset($this->_linkId);
        $this->_linkId = null;
        $this->_lastPingTime = 0;
    }

    function getDbName() {
        return $this->config["dbname"];
    }

    function getTableName() {
        return $this->tableName;
    }

    function setTableName($tableName) {
        $this->tableName = $tableName;
    }

    /**
     * 初始化数据库连接
     * @throws Exception
     */
    protected function initConnect() {
        $now = tt_time();
        if(!empty($this->_linkId)) {
            $pingRlt = $this->ping($now);
            if(empty($pingRlt)) {
                $this->close();
            }
        }
        if (empty($this->_linkId)) {
            if (version_compare(PHP_VERSION, '5.3.6', '<=')) {
                // 禁用模拟预处理语句
                $this->options[PDO::ATTR_EMULATE_PREPARES] = false;
            }

            $this->config['dsn'] = $this->buildDSN($this->config);
            $this->_linkId = new PDO($this->config['dsn'], $this->config['user'], $this->config['password'], $this->options);
            $this->_lastPingTime = $now + $this->_pingValidity;
        }
    }

    /**
     * 判断数据库连接是否有效
     * @param $now
     * @return bool
     */
    protected function ping($now){
        if($now > $this->_lastPingTime) {
            try{
                @$this->_linkId->getAttribute(PDO::ATTR_SERVER_INFO);
            } catch (PDOException $e) {
                if(strpos($e->getMessage(), 'MySQL server has gone away') !== false){
                    return false;
                }
            }
            $this->_lastPingTime = $now + $this->_pingValidity;
        }

        return true;
    }

// ---------------------------------------------------------------------------------------------------------------------
    /**
     * 执行操作的底层接口
     * @param $sql
     * @param array $params
     * @return PDOStatement
     * @throws Exception
     */
    protected function _executeSql($sql, &$params) {
        $result = false;
        $retries = 3;
        while ($retries > 0) {
            try {
                $this->initConnect();
                if (!is_array($params)) {
                    $params = array($params);
                }
                // 预编译 SQL
                $result = $this->_linkId->prepare($sql);
                if ($result) {
                    $result->execute($params);
                    $retries = 0;
                }
            }
            catch (Exception $e) {
                $this->close();
                $retries--;
                $result = false;
                if (C('PUBLISH_VERSION') < 15 && $retries <= 0) {
                    $tmp = str_replace('?', "'" . '%s' . "'", $sql);
                    $sqlStr = vsprintf($tmp, $params);
                    $table = $this->getTableName();
                    tt_debug("执行SQL(Table:" . $this->getDbName() . ($table ? "." . $table : "") . ",Sql:" . $sqlStr . ")：\n" . var_export($e->getTrace(), true));
                    throw $e;
                }
            }
        }

        return $result;
    }

    /**
     * 执行sql
     * @param $sql
     * @param array $params 替换值数组
     * @return PDOStatement
     * @throws Exception
     */
    public function executeSql($sql, $params = array()) {
        return $this->_executeSql($sql, $params);
    }

    /**
     * 执行查询sql
     * @param $sql
     * @param array $params 替换值数组
     * @return array
     * @throws Exception
     */
    public function querySql($sql, $params = array()) {
        $stmt = $this->_executeSql($sql, $params);
        if (!$stmt) {
            $result = false;
        }
        else {
            $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        return $result;
    }

    /**
     * 执行插入sql
     * @param $sql
     * @param array $params 替换值数组
     * @return bool|int 成功返回id，否则返回false，注意非自增长id，返回0
     * @throws Exception
     */
    public function insertSql($sql, $params = array()) {
        $stmt = $this->_executeSql($sql, $params);
        if (! $stmt) {
            $result = false;
        }
        else {
            $result = $this->_linkId->lastInsertId();
        }
        return $result;
    }

    /**
     * 执行更新Sql
     * @param $sql
     * @param array $params 替换值数组
     * @return bool|int 成功返回影响的记录数 失败返回false
     * @throws Exception
     */
    public function updateSql($sql, $params = array()) {
        $stmt = $this->_executeSql($sql, $params);
        if (!$stmt) {
            $result = false;
        }
        else {
            $result = $stmt->rowCount();
        }
        return $result;
    }

    /**
     * 查询
     * 默认全部记录
     * @param string $table
     * @param string|array $fields 查询字段 array("别名(字段为空，此key作为字段)" => "字段") 默认*。
     * 例：array("buyNum" => "count(id)"); array("eName" => "e_name"); id; id,e_name; id, e_name eName
     * @param string $condition 使用?构建。比如 name like '%?%' and phone = '?'
     * @param string $orderBy 排序字段及升降序语句
     * @param int $start 记录集开始索引，默认0
     * @param int $pageSize 小于等于0时，查询全部数据，默认20条
     * @param bool|false $isDistinct
     * @return array|bool|int|string
     */
    public function buildQuerySql($table, $fields, $condition = "", $orderBy = "", $start = 0, $pageSize = 0,
        $isDistinct = false) {
        $sql = "";
        // 构建字段
        if (is_array($fields)) {
            $oneFlag = true;
            foreach ($fields as $alias => $field) {
                $field = trim($field);
                if ($field === "") {
                    $sql .= $alias . ",";
                }
                else if ($oneFlag && $alias === 0) {
                    $sql .= implode(",", $fields);
                    break;
                }
                else {
                    if(!tt_is_by_preg("/[^a-zA-Z0-9_-]/", $field)){
                        $field = "`" . $field . "`";
                    }
                    $sql .= "{$field} as {$alias},";
                }
                $oneFlag = false;
            }
            $sql = rtrim($sql, ",");
            unset($fields);
        }
        else {
            if($fields){
                $fieldsList = explode(',', $fields);
                foreach($fieldsList as &$field){
                    $field = trim($field);
                    if(tt_is_by_preg("/[^a-zA-Z0-9_-]/", $field)){
                        continue;
                    }
                    $field = "`".$field . "`";
                }
                $fields = implode(',' , $fieldsList);
            }
            $sql .= $fields . " ";
        }

        if ($isDistinct) {
            $sql = "distinct " . $sql;
        }
        $sql = "select " . $sql . " from `" . trim($table).'`';
        if (!empty($condition)) {
            $sql .= " where {$condition} ";
        }
        if (!empty($orderBy)) {
            $orderByList = explode(',' , $orderBy);
            foreach($orderByList as &$row){
                $row = trim($row);
                $row = trim($row, "`");
                $explodeList = explode(' ' , $row);
                if(count($explodeList) == 1){
                    $row = "`". $row. "` asc";
                }else{
                    $orderField = trim($explodeList[0]);
                    $orderField = trim($orderField, "`");
                    $orderField= "`". $orderField . "`";
                    $row = $orderField .' ' .$explodeList[1];
                }
            }
            $orderBy = implode(',' , $orderByList);
            $sql .= " order by {$orderBy}";
        }
        if ($pageSize > 0) {
            $sql .= " limit {$start}, {$pageSize}";
        }
        return $sql;
    }

    /**
     * 查询
     * 默认全部记录
     * @param string $table
     * @param string|array $fields 查询字段 array("别名(字段为空，此key作为字段)" => "字段") 默认*。
     * 例：array("buyNum" => "count(id)"); array("eName" => "e_name"); id; id,e_name; id, e_name eName
     * @param string $condition 使用?构建。比如 name like '%?%' and phone = '?'
     * @param array $values
     * @param string $orderBy 排序字段及升降序语句
     * @param int $start 记录集开始索引，默认0
     * @param int $pageSize 小于等于0时，查询全部数据，默认20条
     * @param bool|false $isDistinct
     * @return array|bool|int|string
     */
    public function query($table, $fields, $condition = "", $values = array(), $orderBy = "", $start = 0, $pageSize = 0,
                          $isDistinct = false) {
        return $this->querySql($this->buildQuerySql($table, $fields, $condition, $orderBy, $start, $pageSize,
            $isDistinct), $values);
    }

    /**
     * 插入
     * 例: insert("table_user", array("name"=>"xyz", "gender"=>null))
     * @param $table
     * @param array $fieldValues 字段=>值
     * @param array $incrFields 字段名
     * @param int $operate 0 insert 1 replace
     * @return bool|string
     * @return bool|int
     * @throws Exception
     */
    public function insert($table, $fieldValues, $incrFields = array(), $operate = 0) {
        $sql = (empty($operate) ? "insert" : "replace") . " into `{$table}` (";
        // 构建
        $values = ") values (";
        $params = array();
        foreach ($fieldValues as $field => $value) {
            $sql .= "`" . $field . "`,";
            if(isset($incrFields[$field])) {
                $values .= "`$field` + ?,";
            } else {
                $values .= "?,";
            }
            $params[] = $value;
        }
        $sql = rtrim($sql, ",");
        $values = rtrim($values, ",");
        $sql .= $values . ")";
        $id = empty($fieldValues["id"]) ? 0 : $fieldValues["id"];
        unset($fieldValues);
        $result = $this->insertSql($sql, $params);
        if (false !== $result && empty($result)) {
            if (!empty($id)) {
                $result = $id;
            }
        }
        return $result;
    }

    /**
     * 修改
     * 例: update("table_user", array("name"=>"xyz", "gender"=>null), "id=? and status=?", array(1976, 1));
     * @param string $table 表名
     * @param array $fieldValues 字段 => 值
     * @param string $condition 修改条件，不能为空，必须含?
     * @param array $values 条件含?对应用的值
     * @param array $incrFields 要使用自增的字段名
     * @return int|false false表示执行失败
     */
    public function update($table, $fieldValues, $condition, $values, $incrFields = array()) {
//        $result = false;
//        if (false !== strpos($condition, "?")) {
            $sql = "update `{$table}` set ";
            $params = array();
            foreach ($fieldValues as $field => $value) {
                if(isset($incrFields[$field])) {
                    $sql .= "`{$field}`=`{$field}` + ?,";
                } else {
                    $sql .= "`{$field}`=?,";
                }
                $params[] = $value;
            }
            $sql = rtrim($sql, ",");
            if (!empty($condition)) {
                $sql .= " where {$condition}";
            }
            if (!is_array($values)) {
                if (null === $values || "" === $values) {
                    $values = array();
                }
                else {
                    $values = array($values);
                }
            }
            $params = array_merge($params, $values);
            unset($fieldValues);
            unset($values);
            $result = $this->updateSql($sql, $params);
//        }
        return $result;
    }

// ---------------------------------------------------------------------------------------------------------------------
    /**
     * 事务开始
     */
    public function beginTransaction() {
        try {
            $this->initConnect();
            $result = $this->_linkId->beginTransaction();
        } catch (Exception $e) {
            $result = false;
        }
        return $result;
    }

    /**
     * 事务提交
     */
    public function commit() {
        try {
            $this->initConnect();
            $result = $this->_linkId->commit();
        } catch (Exception $e) {
            $result = false;
        }
        return $result;
    }

    /**
     * 事务回滚
     */
    public function rollBack() {
        try {
            $this->initConnect();
            $result = $this->_linkId->rollBack();
        } catch (Exception $e) {
            $result = false;
        }
        return $result;
    }
}