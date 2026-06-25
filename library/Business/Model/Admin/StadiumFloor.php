<?php
/**
 * 地板
 */
class Model_Admin_StadiumFloor extends Dao_Static_StadiumFloor {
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
        $errorMeg = M('Admin_Validate')->validData(['item'=>$data['cost_item_id']??0, 'team'=>$data['team_id']??0, 'buff'=>$data['buff_id']??0]);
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
            'type'=> $data['type']??(!empty($row)?$row['type']:0),
            'title' => $data['title']??(!empty($row)?$row['title']:''),
            'short_title' => $data['short_title']??(!empty($row)?$row['short_title']:''),
            'buy_type' => $data['buy_type']??(!empty($row)?$row['buy_type']:0),
            'cost_type'=> $data['cost_type']??(!empty($row)?$row['cost_type']:0),
            'cost_item_id' => $data['cost_item_id']??(!empty($row)?$row['cost_item_id']:0),
            'cost_num'=> $data['cost_num']??(!empty($row)?$row['cost_num']:999999),
            'team_id' => $data['team_id']??(!empty($row)?$row['team_id']:0),
            'buff_id' => $data['buff_id']??(!empty($row)?$row['buff_id']:0),
            'sort' => $data['sort']??(!empty($row)?$row['sort']:0),
            'is_show' => $data['is_show']??(!empty($row)?$row['is_show']:0),
            'exp' => $data['exp']??(!empty($row)?$row['exp']:0),
        ];
        $this->beginTransaction();
        try {
            if(!empty($row)){//编辑或者同步存在数据
                $bol = $this->update($saveData, "id=?", [$id]);
                if($bol === false){
                    throw new Exception("修改数据失败");
                }
            }else{
                $saveData['last_create_time'] = tt_time();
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
        Static_ResetData::stadiumFloor($id);
    }
}
