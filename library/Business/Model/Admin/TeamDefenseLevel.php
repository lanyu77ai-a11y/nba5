<?php

/**
 * @Notes:球队保卫等级
 * @Interface Model_Admin_TeamDefenseLevel
 * @author: Lvzhaoxing
 * @Time: 2023/7/26   17:49
 */
class Model_Admin_TeamDefenseLevel extends Dao_Static_ActivityTeamDefenseLevel {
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
        $errorMeg = M('Admin_Validate')->validData(['item'=>$data['exchange_item_id']??0]);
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
            'pos' => $data['pos']??(!empty($row)?$row['pos']:0),
            'level' => $data['level']??(!empty($row)?$row['level']:0),
            'exp' => $data['exp']??(!empty($row)?$row['exp']:0),
            'ability' => $data['ability']??(!empty($row)?$row['ability']:0),
            'exchange_item_id' => $data['exchange_item_id']??(!empty($row)?$row['exchange_item_id']:0),
            'next_level_id' => $data['next_level_id']??(!empty($row)?$row['next_level_id']:0),
            'exchange_num' => $data['exchange_num']??(!empty($row)?$row['exchange_num']:0),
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
        Static_ResetData::teamdefenselevel($id);
    }
}
