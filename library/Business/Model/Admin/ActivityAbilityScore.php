<?php

/**
 * @Notes:3V3传奇
 * @Interface Model_Admin_ActivityAbilityScore
 * @author: Lvzhaoxing
 * @Time: 2024/9/3   15:51
 */
class Model_Admin_ActivityAbilityScore extends Dao_Static_ActivityAbilityScore {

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
    }
    /**
     * [saveData 保存数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @return   [type]             [description]
     */
    public function saveData($data, $row){
        $id = $data['id']??0;
        $saveData = [
            'id' => $id,
            'min_ability'=> $data['min_ability']??(!empty($row)?$row['min_ability']:0),
            'max_ability'=> $data['max_ability']??(!empty($row)?$row['max_ability']:999999),
            'min_score'=> $data['min_score']??(!empty($row)?$row['min_score']:0),
            'max_score'=> $data['max_score']??(!empty($row)?$row['max_score']:999999),
            'min_assists'=> $data['min_assists']??(!empty($row)?$row['min_assists']:0),
            'max_assists'=> $data['max_assists']??(!empty($row)?$row['max_assists']:999999),
            'min_rebounds'=> $data['min_rebounds']??(!empty($row)?$row['min_rebounds']:0),
            'max_rebounds'=> $data['max_rebounds']??(!empty($row)?$row['max_rebounds']:999999),
            'min_steals'=> $data['min_steals']??(!empty($row)?$row['min_steals']:0),
            'max_steals'=> $data['max_steals']??(!empty($row)?$row['max_steals']:999999),
            'min_blocks'=> $data['min_blocks']??(!empty($row)?$row['min_blocks']:0),
            'max_blocks'=> $data['max_blocks']??(!empty($row)?$row['max_blocks']:999999),
            'min_fault'=> $data['min_fault']??(!empty($row)?$row['min_fault']:0),
            'max_fault'=> $data['max_fault']??(!empty($row)?$row['max_fault']:999999),
        ];
        $this->beginTransaction();
        try {
            if(!empty($row)){//编辑或者同步存在数据
                $bol = $this->update($saveData, "id=?", [$id]);
                if($bol === false){
                    throw new Exception("修改数据失败");
                }
            }else{
                if(!empty($data['id'])){//自定义ID
                    $saveData['id'] = $id;
                }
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
        Static_ResetData::activityablityscore($id);
    }
}
