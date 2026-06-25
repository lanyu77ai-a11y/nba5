<?php
/**
 * 幸运翻牌
 */
class Model_Admin_ActivityFlop extends Dao_Static_ActivityFlopReward {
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
                    E(-500,'当前ID已被占用：'.$data['id']??0);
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
     * [saveData 保存消息数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @return   [type]             [description]
     */
    public function saveData($data, $row){
        $id = $data['id']??0;
        $saveData = [
            'activity_id'=> $data['activity_id']??(!empty($row)?$row['activity_id']:0),
            'card_type_1'=> $data['card_type_1']??(!empty($row)?$row['card_type_1']:0),
            'card_type_2'=> $data['card_type_2']??(!empty($row)?$row['card_type_2']:0),
            'card_type_3'=> $data['card_type_3']??(!empty($row)?$row['card_type_3']:0),
            'reward_detail_id'=> $data['reward_detail_id']??(!empty($row)?$row['reward_detail_id']:0),
            'weight'=> $data['weight']??(!empty($row)?$row['weight']:0),
            'weight_10'=> $data['weight_10']??(!empty($row)?$row['weight_10']:0),
            'weight_50'=> $data['weight_50']??(!empty($row)?$row['weight_50']:0),
            'weight_200'=> $data['weight_200']??(!empty($row)?$row['weight_200']:0),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
        ];
        if(!empty($row)){//编辑或者同步存在数据
            $bol = $this->update($saveData, "id=?", [$id]);
            if($bol===false){
                E(-500, '修改数据失败');
            }
        }else{
            if(!empty($data['id'])){//自定义ID
                $saveData['id'] = $id;
            }
            $id = $this->insert($saveData);
            if(!$id){
                E(-500, '新增数据失败');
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
        Static_ResetData::activityFlop($id);
    }
}
