<?php

/**
 * @Notes:称号
 * @Interface Model_Admin_Title
 * @author: Lvzhaoxing
 * @Time: 2024/4/8   12:00
 */
class Model_Admin_Title extends Dao_Static_Title {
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
        $uptime = tt_time();
        $saveData = [
            'id'=> empty($id)?$data['id']: $id,
            'type'=> $data['type']??(!empty($row)?$row['type']:0),
            'title' => $data['title']??(!empty($row)?$row['title']:''),
            'image' => $data['image']??(!empty($row)?$row['image']:''),
            'quality' => $data['quality']??(!empty($row)?$row['quality']:1),
            'length' => $data['length']??(!empty($row)?$row['length']:0),
            'condition'  => $data['condition']??(!empty($row)?$row['condition']:''),
            'cost_type' => $data['cost_type']??(!empty($row)?$row['cost_type']:0),
            'cost_num' => $data['cost_num']??(!empty($row)?$row['cost_num']:0),
            'sort' => $data['sort']??(!empty($row)?$row['sort']:0),
            'valid_time' => $data['valid_time']??(!empty($row)?$row['valid_time']:0),
            'description' => $data['description']??(!empty($row)?$row['description']:''),
            'is_show' => $data['is_show']??(!empty($row)?$row['is_show']:0),
            'colors' => $data['colors']??(!empty($row)?$row['colors']:''),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
            'uptime' => $uptime,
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
        Static_ResetData::title($id);
    }
}
