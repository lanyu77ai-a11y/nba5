<?php

class Dao_Static_NoticeLogin extends Dao_Static_Base {
    /**
     * 设置表名建立Dao与表的关系
     * @return string 表名称
     */
    protected function assignTableName() {
        return "notice_login";
    }

    /**
     * [getNoticeLoginList 获取列表]
     * @Author: Lvzhaoxing
     * @Time: 2023/11/3   11:52
     */
    public function getNoticeLoginList($field='*', $serverId=0, $andWhere='', $order='id ASC'){
        $serverIds = [C('APP_INFO.server_id'), $serverId];
        $serverIds = implode(',', $serverIds);

        $relationType = Constant_Param::SERVER_RELATION_LOGIN_NOTICE_TYPE;
        $mField = 'm.*';
        if($field != '*'){
            $fieldArr = array_map(function ($value){
                return 'm.'.trim($value);
            }, explode(',', $field));
            $mField = implode(',', $fieldArr);
        }

        $list = Dao('Static_NoticeLogin')->querySql("SELECT
            $field 
        FROM
            (
                SELECT
                    $mField
                FROM
                    notice_login as m
                WHERE
                    m.state = 1 
                    AND m.server_type = 1
                    $andWhere
                UNION ALL
                SELECT
                    $mField 
                FROM
                    notice_login AS m
                    INNER JOIN server_relation AS s ON s.server_id IN ( $serverIds ) 
                    AND s.type = $relationType 
                    AND s.relation_id = m.id 
                    AND s.state = 1 
                WHERE
                    m.state = 1 
                    AND m.server_type = 2
                     $andWhere
            ) AS l 
        ORDER BY
            $order
    ");





        return $list;
    }
}