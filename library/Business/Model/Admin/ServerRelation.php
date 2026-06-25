<?php

/**
 * @Notes:区服限定
 * @Interface Model_Admin_ServerRelation
 * @author: Lvzhaoxing
 * @Time: 2023/6/28   15:51
 */
class Model_Admin_ServerRelation extends Dao_Static_ServerRelation {
    private $dao = null;
    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_ServerRelation');
    }


    /**
     * [saveData 保存区服限定数据]
     * @param $data 二维数组
     * @param $type 表名标识
     * @param int $serverType（防止已存在某服数据后又修改成全服）
     * @Author: Lvzhaoxing
     * @Time: 2023/6/28   20:07
     */
    public function saveData($data, $type, $serverType=2){
        $relationId = $data[0]['relation_id'];
        //获取所有设置的区服
        $serverRelationList = $this->dao->query('type=? and relation_id=?', [$type, $relationId]);
        if(empty($serverRelationList) && $serverType==2){//第一次
            foreach ($data as $info){
                $info['state'] = 1;
                $info['create_time'] = tt_time();
                $this->dao->insert($info);
            }
        }else{//有新增+修改的
            $oldServerList = array_column($serverRelationList, 'server_id', 'id');
            $opServerList = array_column($data, 'server_id');//大小区都有
            $tmpOldServerList = [];
            foreach ($oldServerList as $id => $serverId){
                if(in_array($serverId, $opServerList)){
                    $this->dao->update(['state'=>1], 'id=?', [$id]);
                }else{
                    $this->dao->update(['state'=>0], 'id=?', [$id]);
                }
                $tmpOldServerList[] = $serverId;
            }
            //要新增的数据
            $newServerList = array_diff($opServerList, $tmpOldServerList);
            foreach ($newServerList as $serverId){
                $this->dao->insert(['state'=>1, 'create_time'=>tt_time(), 'server_id'=>$serverId, 'type'=>$type, 'relation_id'=>$relationId]);
            }
        }
    }
}
