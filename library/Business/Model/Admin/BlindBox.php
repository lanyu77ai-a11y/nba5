<?php

/**
 * 盲盒
 */
class Model_Admin_Blindbox extends Dao_Static_ActivityBlindBox {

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
        $errorMeg = M('Admin_Validate')->validData(['activity'=>$data['activity_id']??0, 'item'=>$data['cost_item_id']??0]);
        if(!empty($errorMeg)){
            E(-500,$errorMeg);
        }
    }

    /**
     * [saveDataBatch 批量复制]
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
            'type' => $data['type']??(!empty($row)?$row['type']:0),
            'name' => $data['name']??(!empty($row)?$row['name']:''),
            'banner_image' => $data['banner_image']??(!empty($row)?$row['banner_image']:''),
            'cost_type' => $data['cost_type']??(!empty($row)?$row['cost_type']:100),
            'cost_item_id' => $data['cost_item_id']??(!empty($row)?$row['cost_item_id']:0),
            'cost_num' => $data['cost_num']??(!empty($row)?$row['cost_num']:999999),
            'max_num' => $data['max_num']??(!empty($row)?$row['max_num']:0),
            'normal_bingo' => $data['normal_bingo']??(!empty($row)?$row['normal_bingo']:100),
            'debingo' => $data['debingo']??(!empty($row)?$row['debingo']:0),
            'blind_detail_ids' => $data['blind_detail_ids']??(!empty($row)?$row['blind_detail_ids']:''),
            'sort' => $data['sort']??(!empty($row)?$row['sort']:0),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
        ];
        $this->beginTransaction();
        try {
            if(!empty($row)){//编辑或者同步存在数据
                $bol = $this->updateById($id, $saveData);
                if($bol === false){
                    throw new Exception("修改数据失败");
                }
            }else{
                if(!empty($data['id'])){//自定义ID
                    $saveData['id'] = $id;
                }
                $id = $this->insert($saveData);
                if($id <= 0){
                    throw new Exception("新增活动失败");
                }
            }
            if(isset($data['detail_data']) && !empty($data['detail_data'])){//detail数据
                $detailData = json_decode($data['detail_data'], 1);
                $blindDetailIds = [];
                foreach ($detailData as $key => $value) {
                    $row = [];
                    $value['box_id'] = $id;
                    M('Admin_BlindBoxDetail')->validData($value, $row);
                    $detailId = M('Admin_BlindBoxDetail')->saveData($value, $row);
                    if(!empty($value['is_normal_bingo'])){
                        $blindDetailIds[] = $detailId;
                    }
                }
                $saveData['blind_detail_ids'] = implode('|', $blindDetailIds);
                $this->updateById($id, $saveData);
            }
            if(isset($data['detail2_data']) && !empty($data['detail2_data'])){//reward数据
                $detailData = json_decode($data['detail2_data'], 1);
                foreach ($detailData as $key => $value) {
                    $row = [];
                    $value['box_id'] = $id;
                    M('Admin_BlindBoxReward')->validData($value, $row);
                    M('Admin_BlindBoxReward')->saveData($value, $row);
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
        Static_ResetData::blindbox($id);
    }
}
