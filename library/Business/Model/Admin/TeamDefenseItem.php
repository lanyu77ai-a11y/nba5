<?php

/**
 * @Notes:球队保卫宝箱
 * @Interface Model_Admin_TeamDefenseItem
 * @author: Lvzhaoxing
 * @Time: 2023/7/26   17:49
 */
class Model_Admin_TeamDefenseItem extends Dao_Static_ActivityTeamDefenseItem {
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
        $errorMeg = M('Admin_Validate')->validData(['item'=>$data['item_id']??0,'activity'=>$data['activity_id']??0]);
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
     * [saveData 保存明细数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @return   [type]             [description]
     */
    public function saveData($data, $row){
        $id = intval($data['id']??0);
        $saveData = [
            'activity_id' => $data['activity_id']??(!empty($row)?$row['activity_id']:0),
            'item_id' => $data['item_id']??(!empty($row)?$row['item_id']:0),
            'type' => $data['type']??(!empty($row)?$row['type']:0),
            'score' => $data['score']??(!empty($row)?$row['score']:0),
            'cooling_time' => $data['cooling_time']??(!empty($row)?$row['cooling_time']:0),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
        ];
    	if(!empty($row)){
            $bol = $this->update($saveData, "id=?", [$id]);
            if($bol === false){
                E(-500,'修改数据失败');
            }
        }else{
            if(!empty($id)){//没有复合主键，只能根据id拿
                $saveData['id'] = $data['id'];
            }
            $id = $this->insert($saveData);
            if(!$id){
                E(-500,'插入数据失败');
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
        Static_ResetData::teamdefenseitem($id);
    }
}
