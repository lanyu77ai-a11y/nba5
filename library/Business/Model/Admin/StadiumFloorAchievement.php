<?php
/**
 * 地板成就
 */
class Model_Admin_StadiumFloorAchievement extends Dao_Static_StadiumFloorAchievement {
    /**
     * [validData 数据校验]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/3/21   17:45
     */
    public function validData($data, &$row){
        $row = $this->findById($data['id']??0);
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
        $errorMeg = M('Admin_Validate')->validData(['reward'=>$data['reward_detail_id']??0]);
        if(!empty($errorMeg)){
            E(-500,$errorMeg);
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
        $id = $data['id']??0;
        $saveData = [
            'item_type'=> $data['item_type']??(!empty($row)?$row['item_type']:0),
            'title' => $data['title']??(!empty($row)?$row['title']:''),
            'floor_num' => $data['floor_num']??(!empty($row)?$row['floor_num']:0),
            'reward_detail_id'=> $data['reward_detail_id']??(!empty($row)?$row['reward_detail_id']:0),
            'sort' => $data['sort']??(!empty($row)?$row['sort']:0),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
        ];
        $this->beginTransaction();
        try {
            if(!empty($row)){//编辑或者同步存在数据
                $bol = $this->update($saveData, "id=?", [$id]);
                if($bol === false){
                    throw new Exception("修改数据失败");
                }
            }else{
                $id = $this->insert($saveData);
                if(!$id){
                    throw new Exception("新增数据失败");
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
        Static_ResetData::stadiumFloorAchievement($id);
    }
}
