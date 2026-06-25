<?php

/**
 * Created by liyang
 * Date: 2016-07-04 10:32
 */
abstract class Dao_Base {
    //设置表名
    abstract protected function assignTableName();

    // 实际数据表名
    private $_trueTableName = '';

    /**
     * @var MysqlCore
     */
    protected $db =  null;

    /**
     * @var array
     * 表单字段=>数据库字段
     */
    protected $fields = array();

    /**
     * 架构函数
     * @param array $dbConfig 数据库连接配置
     */
    public function __construct(array $dbConfig = array()) {
        // 模型初始化
        $this->_initialize();
        $this->db = DB($dbConfig);
    }

    /**
     * 析构
     */
    function __destruct() {
        unset($this->db);
    }

    // 回调方法 初始化模型
    protected function _initialize() {}

    /**
     * 获得表名
     * @return string
     */
    public function getTrueTableName() {
        return $this->_trueTableName;
    }

    /**
     * 设置表名
     * @param $tableName
     */
    public function setTrueTableName($tableName) {
        $this->_trueTableName = $tableName;
        if($this->db) {
            $this->db->setTableName($tableName);
        }
    }

    /**
     * 获得数据库名称
     * @return mixed
     */
    public function getDbName() {
        return $this->db->getDbName();
    }

// ---------------------------------------------------------------------------------------------------------------------
    /**
     * 获得分页列表数据
     * 默认20条
     * @param string $condition 条件，带？匹配符
     * @param array $values 条件值
     * @param string|array $fields 查询字段 array("别名(字段为空，此key作为字段)" => "字段") 默认*。
     * @param string $orderBy 排序字段 默认不排序
     * 例：array("buyNum" => "count(id)"); array("eName" => "e_name"); id; id,e_name; id, e_name eName
     * @param int $start 起始记录
     * @param int $pageSize 分页记录数 0查询全部
     * @return array 数据列表
     */
    public function queryList($condition, $values, $fields = "*", $orderBy = "", $start = 0, $pageSize = 20) {
        return $this->db->query($this->_trueTableName, $fields, $condition, $values, $orderBy, $start, $pageSize);
    }

    /**
     * 获得数据集计数
     * @param string $condition 条件，带？匹配符
     * @param array $values 条件值
     * @param $countField $field 记录条数使用字段（不用*）
     * @return int
     */
    public function count($condition, $values, $countField = 'id') {
        $result = $this->db->query($this->_trueTableName, "count({$countField}) num",
            $condition, $values, "", 0, 1, false);
        if (!empty($result)) {
            $result = $result[0]["num"];
        }
        return $result;
    }

    /**
     * 获得数据统计
     * @param string $condition 条件，带？匹配符
     * @param array $values 条件值
     * @param $sumField
     * @return int
     */
    public function sum($condition, $values, $sumField) {
        $result = $this->db->query($this->_trueTableName, "sum({$sumField}) num",
            $condition, $values, "", 0, 1, false);
        if (!empty($result)) {
            $result = $result[0]["num"]?:0;
        }
        else {
            $result = 0;
        }
        return $result;
    }

    /**
     * 获得分页列表及计数
     * 默认20条
     * @param string $condition 条件，带%d %s等匹配符
     * @param string $values 条件值
     * @param string $orderBy 排序字段 默认不排序
     * @param int $start 起始记录
     * @param int $pageSize 分页记录数 0查询全部
     * @param string|array $fields 查询字段 array("别名(字段为空，此key作为字段)" => "字段") 默认*。
     * 例：array("buyNum" => "count(id)"); array("eName" => "e_name"); id; id,e_name; id, e_name eName
     * @param string $countField 记录条数使用字段（不用*）
     * @return array result=>数据列表 total=>记录数 start=>起始记录索引
     */
    public function queryListAndCount($condition, $values, $orderBy = "",
                                      $start = 0, $pageSize = 20, $fields = "*", $countField = 'id') {
        $count = $this->count($condition, $values, $countField);
        $result["result"] = $this->db->query($this->_trueTableName, $fields, $condition,
            $values, $orderBy, $start, $pageSize);
        $result["total"] = $count;
        $result["start"] = $start;
        return $result;
    }


    /**
     * 查询
     * 默认全部符合条件的数据
     * @param string $condition 使用?构建。比如 name like '%?%' and phone = '?'
     * @param array $values
     * @param string|array $fields 查询字段 array("别名(字段为空，此key作为字段)" => "字段") 默认*。
     * 例：array("buyNum" => "count(id)"); array("eName" => "e_name"); id; id,e_name; id, e_name eName
     * @param string $orderBy 排序字段及升降序语句
     * @param int $start 记录集开始索引，默认0
     * @param int $pageSize 小于等于0时，查询全部数据，默认20条
     * @param bool|false $isDistinct
     * @return array|bool|int|string
     */
    public function query($condition = "", $values = array(), $fields = "*", $orderBy = "", $start = 0, $pageSize = 0,
                          $isDistinct = false) {
        return $this->db->query($this->_trueTableName, $fields, $condition, $values, $orderBy,
            $start, $pageSize, $isDistinct);
    }

    /**
     * 单记录查询
     * @param $condition
     * @param $values
     * @param string|array $fields 查询字段 array("别名(字段为空，此key作为字段)" => "字段") 默认*。
     * 例：array("buyNum" => "count(id)"); array("eName" => "e_name"); id; id,e_name; id, e_name eName
     * @param $orderBy
     * @return mixed 数组或null
     */
    public function find($condition, $values, $fields = "*", $orderBy = "") {
        $result = $this->db->query($this->_trueTableName, $fields, $condition, $values, $orderBy, 0, 1, false);
        if (!empty($result)) {
            $result = $result[0];
        }
        return $result;
    }

    /**
     * 单记录查询
     * @param $id
     * @param string|array $fields 查询字段 array("别名(字段为空，此key作为字段)" => "字段") 默认*。
     * 例：array("buyNum" => "count(id)"); array("eName" => "e_name"); id; id,e_name; id, e_name eName
     * @return mixed 数组或null
     */
    public function findById($id, $fields = "*") {
        return $this->find("id=?", array($id), $fields);
    }

    /**
     * 根据获得唯一字段值
     * @param $id
     * @param string|array $field 查询字段 array("别名(字段为空，此key作为字段)" => "字段") 默认*。
     * 例：array("buyNum" => "count(id)"); array("eName" => "e_name"); id; id,e_name; id, e_name eName
     * @return mixed 数组或null
     */
    public function getById($id, $field) {
        return $this->get("id=?", array($id), $field);
    }

    /**
     * 获得唯一字段值
     * 未查询到数据返回null
     * @param $condition
     * @param $values
     * @param $field
     * @param string $orderBy
     * @return null|bool|int|string
     */
    public function get($condition, $values, $field, $orderBy = "") {
        $result = $this->db->query($this->_trueTableName, $field, $condition, $values, $orderBy, 0, 1, false);
        if (!empty($result)) {
            if (is_array($field)) {
                $field = array_values(array_flip($field));
                $result = $result[0][$field[0]];
            }
            else {
                $result = $result[0][$field];
            }
        }
        else {
            $result = null;
        }
        return $result;
    }

    /**
     * 获取主键最大值
     * @return int
     */
    public function getMaxId() {
        $result = $this->db->query($this->_trueTableName, "max(id) id");
        if (!empty($result)) {
            $result = $result[0]['id'];
        }
        else {
            $result = 0;
        }
        return $result;
    }

    /**
     * 插入
     * 实例：
     * insert("table_user", array("name"=>"xyz", "gender"=>null))
     * @param array $fieldValues 字段=>值
     * @return bool|string
     */
    public function insert($fieldValues) {
        return $this->db->insert($this->_trueTableName, $fieldValues);
    }

    /**
     * 修改
     * 示例：
     * update("table_user", array("name"=>"xyz", "gender"=>null), "id=? and status=?", array(1976, 1));
     * @param array $fieldValues 字段 => 值
     * @param string $condition 修改条件，不能为空，必须含?
     * @param array $values 条件含?对应用的值
     * @return int
     */
    public function update($fieldValues, $condition, $values) {
        return $this->db->update($this->_trueTableName, $fieldValues, $condition, $values);
    }

    /**
     * 根据id修改一条记录
     * @param array $fieldValues 字段 => 值
     * @param $id
     * @return bool|int
     */
    public function updateById($id, $fieldValues) {
        return $this->db->update($this->_trueTableName, $fieldValues, "id=?", array($id));
    }

    /**
     * 执行查询sql
     * @param $sql
     * @param array $params
     * @return array
     */
    public function querySql($sql, $params = array()) {
        return $this->db->querySql($sql, $params);
    }

    /**
     * 执行sql
     * @param $sql
     * @param array $params
     * @return array
     */
    public function executeSql($sql, $params = array()) {
        return $this->db->executeSql($sql, $params);
    }

    /**
     * 更新sql
     * 不推荐用
     * @param $sql
     * 例: 执行update member set state = 1 where id = 1
     * 调用updateSql("set state = ? where id = ?", array(1, 1))
     * @param array $values
     * @return false|int
     */
    public function updateSql($sql, $values = array()) {
        return $this->db->updateSql("update {$this->_trueTableName} " . $sql, $values);
    }

    /**
     * 插入sql
     * @param $sql
     * 例: 执行insert into member (id, state) values (1, 1)
     * insertSql("member (id, state) values (?, ?)", array(1, 1))
     * @param array $values
     * @return false|int
     */
    public function insertSql($sql, $values = array()) {
        return $this->db->insertSql("insert into {$this->_trueTableName} " . $sql, $values);
    }

    /**
     * 复制记录
     * @param $id
     * @return bool|string
     */
    public function copy($id) {
        $result = false;
        $data = $this->findById($id);
        if (!empty($data["id"])) {
            unset($data["id"]);
            $result = $this->insert($data) ;
        }
        return $result;
    }

    /**
     * 构造sql语句
     * @param string $fields
     * @param string $condition
     * @param string $orderBy
     * @param int $start
     * @param int $pageSize
     * @param bool|false $isDistinct
     * @return array|bool|int|string
     */
    public function buildQuerySql($fields = "*", $condition = "", $orderBy = "", $start = 0, $pageSize = 0,
                                  $isDistinct = false) {
        return $this->db->buildQuerySql($this->_trueTableName, $fields, $condition, $orderBy, $start, $pageSize,
            $isDistinct);
    }

    /**
     * 事务开始
     */
    public function beginTransaction() {
        return $this->db->beginTransaction();
    }

    /**
     * 事务提交
     */
    public function commit() {
        return $this->db->commit();
    }

    /**
     * 事务回滚
     */
    public function rollBack() {
        return $this->db->rollBack();
    }
}