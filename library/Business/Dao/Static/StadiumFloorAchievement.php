<?php

/**
 * @Notes:球馆地板成就
 * @Interface Dao_Static_StadiumFloorAchievement
 * @author: Lvzhaoxing
 * @Time: 2024/4/7   14:31
 */
class Dao_Static_StadiumFloorAchievement extends Dao_Static_Base {
    /**
     * 设置表名建立Dao与表的关系
     * @return string 表名称
     */
    protected function assignTableName() {
        return "stadium_floor_achievement";
    }

}
