<?php

/**
 * @Notes:娃娃机奖励
 * @Interface Dao_Static_ActivityDollReward
 * @author: Lvzhaoxing
 * @Time: 2024/6/20   17:33
 */
class Dao_Static_ActivityDollReward extends Dao_Static_Base {
    /**
     * 设置表名建立Dao与表的关系
     * @return string 表名称
     */
    protected function assignTableName() {
        return "activity_doll_reward";
    }

}
