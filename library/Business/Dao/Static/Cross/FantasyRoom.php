<?php
class Dao_Static_Cross_FantasyRoom extends Dao_Static_Cross_Base {
    /**
     * 设置表名建立Dao与表的关系
     * @return string 表名称
     */
    protected function assignTableName() {
        return "fantasy_room";
    }

    /**
     * 复制记录
     * @param $id
     * @return bool|int id值或false
     */
    public function copy($id,$new=array()){
        $result = false;
        $room = $this->findById($id); // 复制信息
        if (!empty($room)) {
            $result = false;
            $max = 10;
            while (false === $result && $max > 0) {
                $ids = $this->query("id > ?", array($id), "id", "id", 0, 1000);
                $nextId = $id + 1;
                $okFlag = false;
                foreach ($ids as $v) {
                    if ($v["id"] == $nextId) { // id存在
                        ++$nextId;
                    } else {
                        $okFlag = true;
                        break;
                    }
                }
                $remove = array("create_by", "update_by", "update_time", "player_num", "stake_num");
                if ($okFlag) { // 指定填坑id
                    $room["id"] = $nextId;
                } else { // 自增长
                    $remove[] = "id";
                }
                $room["state"] = 1;
                $room["create_time"] = tt_time();
                $len = count($remove);
                for ($i = 0; $i < $len; ++$i) {
                    unset($room[$remove[$i]]);
                }
                $room["create_time"] = tt_time();
                $result = $this->insert($room);
                --$max;
            }
        }
        return $result;
    }
}