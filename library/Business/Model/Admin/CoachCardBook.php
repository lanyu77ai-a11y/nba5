<?php

/**
 * @Notes:教练卡册
 * @Interface Model_Admin_CoachCardBook
 * @author: Lvzhaoxing
 * @Time: 2024/7/11   13:43
 */
class Model_Admin_CoachCardBook extends Dao_Static_CoachCardBook {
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
        $errorMeg = M('Admin_Validate')->validData(['activity'=>$data['activity_id']??0]);
        if(!empty($errorMeg)){
            E(-500,$errorMeg);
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
            'type' => $data['type']??(!empty($row)?$row['type']:0),
            'title' => $data['title']??(!empty($row)?$row['title']:''),
            'image' => $data['image']??(!empty($row)?$row['image']:''),
            'sort' => $data['sort']??(!empty($row)?$row['sort']:0),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
            'image_arg' => $data['image_arg']??(!empty($row)?$row['image_arg']:''),
            'qualitys' => $data['qualitys']??(!empty($row)?$row['qualitys']:''),
            'uptime' => tt_time(),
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
                if($id <= 0){
                    throw new Exception("新增数据失败");
                }
            }
            if(isset($data['detail_data']) && !empty($data['detail_data'])){//detail数据
                $detailModel = M('Admin_CoachCardBookMember');
                $detail = json_decode($data['detail_data'], 1);
                foreach ($detail as $key => $value) {
                    $value['id'] = $value['id']>0 ? $value['id'] : 0;
                    $value['card_book_id'] = $id;
                    $row = [];
                    $detailModel->validData($value, $row);
                    $detailModel->saveData($value, $row);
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
        Static_ResetData::coachcardbook($id);
    }
}
