<?php

/**
 * 强手棋明细
 */
class Model_Admin_MonopolyDetail extends Dao_Static_ActivityMonopolyDetail {
    //id从这里自增
    private $maxId = 1000001;
    /**
     * [validData 数据校验]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/3/21   17:45
     */
    public function validData($data){
        $errorMeg = '';
        switch ($data['item_type']){
            case 100:
                $errorMeg = M('Admin_Validate')->validData(['item'=>$data['item_id']??0]);
                break;
            case 101:
                $errorMeg = M('Admin_Validate')->validData(['card'=>$data['item_id']??0]);
                break;
            case 102:
                $errorMeg = M('Admin_Validate')->validData(['card_piece'=>$data['item_id']??0]);
                break;
        }
        if(!empty($errorMeg)){
            throw new Exception($errorMeg);
        }
    }
    /**
     * [saveData 保存活动明细数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @return   [type]             [description]
     */
    public function saveData($data){
        $detail = Dao('Static_ActivityMonopolyDetail');
        $detailRow = $detail->find('monopoly_id=? and detail_index=?', [$data['monopoly_id'], $data['detail_index']]);
        $saveData = [
            'monopoly_id' => $data['monopoly_id']??(!empty($detailRow)?$detailRow['monopoly_id']:0),
            'detail_index' => $data['detail_index']??(!empty($detailRow)?$detailRow['detail_index']:''),
            'title' => $data['title']??(!empty($detailRow)?$detailRow['title']:''),
            'type' => $data['type']??(!empty($detailRow)?$detailRow['type']:0),
            'item_type' => $data['item_type']??(!empty($detailRow)?$detailRow['item_type']:0),
            'item_id' => $data['item_id']??(!empty($detailRow)?$detailRow['item_id']:0),
            'is_big' => $data['is_big']??(!empty($detailRow)?$detailRow['is_big']:0),
            'weight' => $data['weight']??(!empty($detailRow)?$detailRow['weight']:0),
            'is_reward_show' => $data['is_reward_show']??(!empty($detailRow)?$detailRow['is_reward_show']:0),
            //'image' => $data['image']??(!empty($detailRow)?$detailRow['image']:''),
            'description' => $data['description']??(!empty($detailRow)?$detailRow['description']:''),
            'sort' => $data['sort']??(!empty($detailRow)?$detailRow['sort']:0),
            'refer' => $data['refer']??(!empty($detailRow)?$detailRow['refer']:0),
            'is_end' => $data['is_end']??(!empty($detailRow)?$detailRow['is_end']:0),
        ];
       
    	if(!empty($detailRow)){
            $id = $detailRow['id'];
            $bol = $detail->update($saveData, "id=?", [$detailRow['id']]);
            if($bol === false){
                throw new Exception("修改数据失败");
            }
        }else{
            $maxId = $detail->getMaxId();
            if($maxId < $this->maxId){
                $saveData['id'] = $this->maxId;
            }
            $id = $detail->insert($saveData);
            if(!$id){
                throw new Exception("修改数据失败");
            }
        }
        return $id;
    }
}
