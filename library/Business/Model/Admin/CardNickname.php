<?php

/**
 * @Notes:卡牌昵称
 * @Interface Model_Admin_CardNickname
 * @author: Lvzhaoxing
 * @Time: 2024/6/26   19:38
 */
class Model_Admin_CardNickname extends Dao_Static_CardNickname {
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
        $errorMeg = M('Admin_Validate')->validData(['template_card_member'=>$data['template_member_id']??0]);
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
        $uptime = tt_time();
        $saveData = [
            'id'=> empty($id)?$data['id']: $id,
            'name'=> $data['name']??(!empty($row)?$row['name']:''),
            'template_member_id'=> $data['template_member_id']??(!empty($row)?$row['template_member_id']:0),
            'cost' => $data['cost']??(!empty($row)?$row['cost']:''),
            'sort' => $data['sort']??(!empty($row)?$row['sort']:0),
            'state'=> $data['state']??(!empty($row)?$row['state']:0),
            'uptime' => $uptime,
        ];
        if(!empty($row)){//编辑或者同步存在数据
            $bol = $this->update($saveData, "id=?", [$id]);
            if($bol === false){
                E('修改数据失败');
            }
        }else{
            if(!empty($data['id'])){//自定义ID
                $saveData['id'] = $id;
            }
            $saveData['create_time'] = $uptime;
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
        Static_ResetData::cardNickname($id);
    }
}
