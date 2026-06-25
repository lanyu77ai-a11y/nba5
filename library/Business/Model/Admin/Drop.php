<?php

/**
 * @Notes:宝箱
 * @Interface Model_Admin_Item
 * @author: Lvzhaoxing
 * @Time: 2023/4/17   18:06
 */
class Model_Admin_Drop extends Dao_Static_Item {

    private $dao = null;
    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_Drop');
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
        }

    }

    /**
     * [saveData 保存消息数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @param    [type]       $row  [空则是推送新增]
     * @return   [type]             [description]
     */
    public function saveData($data, $row){
        $saveData = [
            'name'=> $data['name']??(!empty($row)?$row['name']:''),
            'intro'=> $data['intro']??(!empty($row)?$row['intro']:''),
        ];
        $this->beginTransaction();
        try {
            if(!empty($row)){//编辑或者同步存在数据
                $bol = $this->dao->update($saveData, "id=?", [$row['id']]);
                if($bol === false){
                    throw new Exception("修改数据失败");
                }
                $id = $row['id']??0;
            }else{
                $id = $this->dao->insert($saveData);
                if(!$id){
                    throw new Exception("新增数据失败");
                }
            }
            if(isset($data['detail_data']) && !empty($data['detail_data'])){//detail数据
                $detailData = json_decode($data['detail_data'], 1);
                /** @Var Model_Admin_DropBase $dropBase*/
                $dropBase = M("Admin_DropBase");
                foreach ($detailData as $key => $value) {
                    $value['drop_id'] = $id;
                    $row = [];
                    $dropBase->validData($value, $row);
                    $dropBase->saveData($value, $row);
                }
            }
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
        Static_ResetData::dropbase($id);
    }
}
