<?php

/**
 * @Notes:道具自选包
 * @Interface Model_Admin_ItemPackage
 * @author: Lvzhaoxing
 * @Time: 2023/7/31   15:02
 */
class Model_Admin_ItemPackage extends Dao_Static_ItemPackage {
    /**
     * [validData 数据校验]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/3/21   17:45
     */
    public function validData($data, &$row){
        $row = Dao('Static_ItemPackage')->find('parent_item_id=? and detail_index=?', [$data['parent_item_id'], $data['detail_index']]);
        if($data['type'] == 100){
            $itemModel = Dao('Static_Item');
            if(empty($itemModel->findById($data['item_id']))){
                E(-500, '道具不存在:'.$data['item_id']);
            }
        }else if($data['type'] == 101){
            $cardModel = Dao('Static_Card');
            if(empty($cardModel->findById($data['item_id']))){
                E(-500, '卡牌不存在:'.$data['item_id']);
            }
        }
    }
    /**
     * [saveData 保存明细数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @return   [type]             [description]
     */
    public function saveData($data, $row){
        $detail = Dao('Static_ItemPackage');
        $saveData = [
            'parent_item_id' => $data['parent_item_id']??(!empty($row)?$row['parent_item_id']:0),
            'detail_index' => $data['detail_index']??(!empty($row)?$row['detail_index']:0),
            'version' => $data['version']??(!empty($row)?$row['version']:0),
            'type' => $data['type']??(!empty($row)?$row['type']:0),
            'item_id' => $data['item_id']??(!empty($row)?$row['item_id']:0),
            'title' => $data['title']??(!empty($row)?$row['title']:''),
            'num' => $data['num']??(!empty($row)?$row['num']:0),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
            'sort' => $data['sort']??(!empty($row)?$row['sort']:0),
        ];
        if(!empty($row)){
            $bol = $detail->update($saveData, "parent_item_id=? and detail_index=?", [$saveData['parent_item_id'], $saveData['detail_index']]);
            if($bol === false){
                throw new Exception("修改数据失败");
            }
        }else{

            $id = $detail->insert($saveData);
            if(!$id){
                throw new Exception("插入数据失败");
            }
        }
    }
}
