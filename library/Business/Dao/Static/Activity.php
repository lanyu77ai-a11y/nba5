<?php

class Dao_Static_Activity extends Dao_Static_Base {
    /**
     * 设置表名建立Dao与表的关系
     * @return string 表名称
     */
    protected function assignTableName() {
        return "activity";
    }

    /**
     * [getActivityList 活动列表]
     * @return array|bool|int|string
     * @Author: Lvzhaoxing
     * @Time: 2023/11/2   10:42
     */
    public function getActivityList($field='*', $serverId=0, $andWhere='', $order='sort ASC'){
        $serverIds = [C('APP_INFO.server_id'), $serverId];
        $serverIds = implode(',', $serverIds);
        $relationType = Constant_Param::SERVER_RELATION_ACTIVITY;
        $mField = 'm.*';
        if($field != '*'){
            $fieldArr = array_map(function ($value){
                return 'm.'.trim($value);
            }, explode(',', $field));
            $mField = implode(',', $fieldArr);
        }
        $list = Dao('Static_Activity')->querySql("SELECT
                $field 
            FROM
                (
                    SELECT
                        $mField
                    FROM
                        activity as m
                    WHERE
                        m.state = 1 
                        AND m.server_type = 1 $andWhere
                    UNION ALL
                    SELECT
                        $mField 
                    FROM
                        activity AS m
                        INNER JOIN server_relation AS s ON s.server_id IN ( $serverIds ) 
                        AND s.type = $relationType 
                        AND s.relation_id = m.id 
                        AND s.state = 1 
                    WHERE
                        m.state = 1 
                        AND m.server_type = 2 $andWhere
                ) AS l 
            ORDER BY
                $order
        ");
        return $list;
    }
}