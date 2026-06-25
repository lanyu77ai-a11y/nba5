<?php

class Model_Admin_ActivityGiftOptional extends Dao_Static_ActivityGiftOptional {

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
        $errorMeg = M('Admin_Validate')->validData(['activity'=>$data['activity_id']??0,'reward'=>$data['reward']??0,'item@1'=>$data['optional_package_1']??0,'item@2'=>$data['optional_package_2']??0,'item@3'=>$data['optional_package_2']??0,'item@4'=>$data['optional_package_2']??0,'item@5'=>$data['optional_package_2']??0]);
        if(!empty($errorMeg)){
            E(-500,$errorMeg);
        }
    }

    /**
     * [saveDataBatch 批量复制新增]
     * @param $data
     * @param $row
     * @Author: Lvzhaoxing
     * @Time: 2023/10/16   17:48
     */
    public function saveDataBatch($data){
        $list = json_decode($data['data'], true);
        $this->beginTransaction();
        $ids = [];
        try {
            foreach ($list as $info){
                $row = [];
                $info['_action'] = $data['_action'];
                $this->validData($info, $row);
                $ids[] = $this->saveData($info, $row)['id'];
            }
            $this->commit();
        } catch (Exception $e) {
            $this->rollBack();
            E(-500, '操作数据失败:'.$e->getMessage());
        }
        return ['id'=>$ids];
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
            'title' => $data['title']??(!empty($row)?$row['title']:''),
            'activity_id' => $data['activity_id']??(!empty($row)?$row['activity_id']:0),
            'type' => $data['type']??(!empty($row)?$row['type']:0),
            'start_time' => $data['start_time']??(!empty($row)?$row['start_time']:0),
            'end_time' => $data['end_time']??(!empty($row)?$row['end_time']:0),
            'reward' => $data['reward']??(!empty($row)?$row['reward']:0),
            'optional_package_1' => $data['optional_package_1']??(!empty($row)?$row['optional_package_1']:0),
            'optional_package_2' => $data['optional_package_2']??(!empty($row)?$row['optional_package_2']:0),
            'optional_package_3' => $data['optional_package_3']??(!empty($row)?$row['optional_package_3']:0),
            'optional_package_4' => $data['optional_package_4']??(!empty($row)?$row['optional_package_4']:0),
            'optional_package_5' => $data['optional_package_5']??(!empty($row)?$row['optional_package_5']:0),
            'buy_type' => $data['buy_type']??(!empty($row)?$row['buy_type']:0),
            'init_price' => $data['init_price']??(!empty($row)?$row['init_price']:99999),
            'price' => $data['price']??(!empty($row)?$row['price']:99999),
            'loop_type' => $data['discount']??(!empty($row)?$row['loop_type']:0),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
            'sort' => $data['sort']??(!empty($row)?$row['sort']:0),
            'tag' => $data['tag']??(!empty($row)?$row['tag']:0),
            'limit_num' => $data['limit_num']??(!empty($row)?$row['limit_num']:0),
            'ad_id'=> $data['ad_id']??(!empty($row)?$row['ad_id']:0),
        ];
        if(!empty($row)){//编辑或者同步存在数据
            $bol = $this->update($saveData, "id=?", [$id]);
            if($bol === false){
                E("修改数据失败");
            }
        }else{
            if(!empty($data['id'])){//自定义ID
                $saveData['id'] = $id;
            }
            $id = $this->insert($saveData);
            if(!$id){
                E("新增数据失败");
            }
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
        Static_ResetData::activityGiftOptional($id);
    }
}
