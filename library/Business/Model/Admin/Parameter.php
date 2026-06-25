<?php
/**
 * 参数设置
 */
class Model_Admin_Parameter extends Dao_Static_Base {
    private $dao = null;
    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_Parameter');
    }

    /**
     * [validData 数据校验]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/3/21   17:45
     */
    public function validData($data, &$row){
        $row = $this->dao->findById($data['id']??0);
        switch ($data['_action']){
            case 'add':
            case 'copy':
                if(!empty($row)){
                    E(-500,'当前ID已被占用：'.$data['id']);
                }
                break;
            case 'edit'://仅修改
                if(empty($row)){
                    E(-500,'数据不存在');
                }
                break;
            case 'sync'://存在则修改，不存在则新增
                break;
        }
    }

    /**
     * [saveData 保存数据]
     * @param $data
     * @return int|void
     * @Author: Lvzhaoxing
     * @Time: 2022/12/22   17:11
     */
    public function saveData($data, $row){
        $id = $data['id']??0;
        $saveData = [
            'value' => $data['value']??(!empty($row)?$row['value']:''),
            'channel_condition' => $data['channel_condition']??(!empty($row)?$row['channel_condition']:''),
            'server_type' => $data['server_type']??(!empty($row)?$row['server_type']:0),
        ];
        $this->beginTransaction();
        try {
            if(!empty($row)){//编辑或者同步存在数据
                $bol = $this->dao->update($saveData,"id=?", [$id]);
                if($bol === false){
                    throw new Exception('修改数据失败');
                }
            }else{
                $saveData['remark'] = $data['remark']??(!empty($row)?$row['remark']:'');
                $id = $this->dao->insert($saveData);
                if($id <= 0){
                    throw new Exception('新增数据失败');
                }
            }
            //区服限定

            /*$serverRelationList = json_decode($data['server_relation'], 1);
            foreach ($serverRelationList as &$info){
                $info['relation_id'] = $id;
            }
            if(empty($serverRelationList)){//全取消或未设定
                $serverRelationList = [['relation_id'=>$id]];
            }*/

            /** @Var Model_Admin_ServerRelation $serverRelationModel*/
            /*$serverRelationModel = M('Admin_ServerRelation');
            $serverRelationModel->saveData($serverRelationList, 5, $data['server_type']);*/
            $this->commit();
        } catch (Exception $e) {
            $this->rollBack();
            E(-500, '操作数据失败:'.$e->getMessage());
        }
        return ['id'=>$id];
    }

    /**
     * [clearCache 清除缓存]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $id [description]
     * @return   [type]           [description]
     */
    public function clearCache($id){
        Static_ResetData::param($id);
    }
}