<?php

/**
 * @Notes:卡牌皮肤
 * @Interface Model_Admin_CardSkin
 * @author: Lvzhaoxing
 * @Time: 2023/8/1   16:41
 */
class Model_Admin_CardSkin extends Dao_Static_CardSkin {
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
        $errorMeg = M('Admin_Validate')->validData(['card'=>$data['default_card_id']??0, 'item'=>$data['item_id']??0, 'template_card_member'=>$data['template_member_id']??0]);
        if(!empty($errorMeg)){
            E(-500,$errorMeg);
        }
        if($data['sell_type'] != 2){//非商城类型
            if(!empty($data['cost'])) {
                $cost = json_decode($data['cost'], true)[0];
                if ($cost[0] == 100) {
                    $errorMeg = M('Admin_Validate')->validData(['item' => $cost[1] ?? 0]);
                    if (!empty($errorMeg)) {
                        E(-500, $errorMeg);
                    }
                }
            }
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
            'type'=> $data['type']??(!empty($row)?$row['type']:0),
            'image'=> $data['image']??(!empty($row)?$row['image']:''),
            'desc'=> $data['desc']??(!empty($row)?$row['desc']:''),
            'default_card_id'=> $data['default_card_id']??(!empty($row)?$row['default_card_id']:0),
            'template_member_id'=> $data['template_member_id']??(!empty($row)?$row['template_member_id']:0),
            'sell_type'=> $data['sell_type']??(!empty($row)?$row['sell_type']:0),
            'cost' => $data['cost']??(!empty($row)?$row['cost']:''),
            'item_id' => $data['item_id']??(!empty($row)?$row['item_id']:0),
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
        Static_ResetData::cardskin($id);
    }
}
