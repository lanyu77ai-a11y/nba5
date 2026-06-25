<?php

/**
 * 转盘
 */
class Model_Admin_Wheel extends Dao_Static_Wheel {
    public function __construct() {
        parent::__construct();
    }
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
     * [saveData 保存活动数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @return   [type]             [description]
     */
    public function saveData($data, $row){
        $id = $data['id']??0;
        $saveData = [
            'activity_id' => $data['activity_id']??(!empty($row)?$row['activity_id']:0),
            'title_id' => $data['title_id']??(!empty($row)?$row['title_id']:''),
            'title' => $data['title']??(!empty($row)?$row['title']:''),
            'cost' => $data['cost']??(!empty($row)?$row['cost']:9999),
            'ten_cost' => $data['ten_cost']??(!empty($row)?$row['ten_cost']:9999),
            'cost_type' => $data['cost_type']??(!empty($row)?$row['cost_type']:0),
            'cost_item_id' => $data['cost_item_id']??(!empty($row)?$row['cost_item_id']:0),
            'init_time' => $data['init_time']??(!empty($row)?$row['init_time']:0),
            'type' => $data['type']??(!empty($row)?$row['type']:0),
            'lucky' => $data['lucky']??(!empty($row)?$row['lucky']:0),
            'max_num' => $data['max_num']??(!empty($row)?$row['max_num']:9999),
            'points_reward' => $data['points_reward']??(!empty($row)?$row['points_reward']:''),
            'sort' => $data['sort']??(!empty($row)?$row['sort']:0),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
            'ad_id' => $data['ad_id']??(!empty($row)?$row['ad_id']:0),
        ];
        $this->beginTransaction();
        try {
            if(!empty($row)){//编辑或者同步存在数据
                $saveData['update_time'] = time();
                $bol = $this->updateById($id, $saveData);
                if($bol === false){
                    throw new Exception("修改数据失败");
                }
            }else{
                if(!empty($data['id'])){//自定义ID
                    $saveData['id'] = $id;
                }
                $saveData['create_time'] = time();
                $id = $this->insert($saveData);
                if($id <= 0){
                    throw new Exception("新增活动失败");
                }
            }
            if(isset($data['detail_data']) && !empty($data['detail_data'])){//detail数据
                $detailData = json_decode($data['detail_data'], 1);
                foreach ($detailData as $key => $value) {
                    M('Admin_WheelDetail')->validData($value);
                    $value['wheel_id'] = $id;
                    M('Admin_WheelDetail')->saveData($value);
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
        Static_ResetData::wheel($id);
    }
}
