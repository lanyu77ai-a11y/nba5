<?php
class Dao_Static_Team extends Dao_Static_Base {
    /**
     * 设置表名建立Dao与表的关系
     * @return string 表名称
     */
    protected function assignTableName() {
        return "team";
    }

    /**
     * @param mixed $type 1nba球队 2全明星球队
     * @return array
     */
    public function getTeamTidIdMap($type = null) {
        $condition = "";
        $values = array();
        if ($type !== null) {
            $condition = "type = ?";
            $values[] = $type;
        }
        $list = $this->query($condition, $values, "id, tid", "id"); // nba球队
        $result = array();
        foreach ($list as $v) {
            $result[$v["tid"]] = $v["id"];
        }
        return $result;
    }

}
