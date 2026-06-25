<?php

/**
 * @Notes:教练卡牌球员
 * @Interface Model_Admin_CoachCardBookMember
 * @author: Lvzhaoxing
 * @Time: 2024/7/11   13:42
 */
class Model_Admin_CoachCardBookMember extends Dao_Static_CoachCardBookMember {
    /**
     * [validData 数据校验]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/3/21   17:45
     */
    public function validData($data, &$row){
        $row = $this->find('card_id=?', [$data['card_id']]);
        $errorMeg = M('Admin_Validate')->validData(['reward'=>$data['reward_detail_id']??0, 'coach_card'=>$data['card_id']??0]);
        if(!empty($errorMeg)){
            throw new Exception($errorMeg);
        }

        if(isset($data['card_id']) && !empty($data['card_id']) && isset($data['id']) && $data['id'] <= 0){//编辑状态下不判定
            $count = Dao('Static_CoachCardBookMember')->count('card_id=?', [$data['card_id']]);
            if($count >= 1){
                throw new Exception("卡牌已存在:".$data['card_id']);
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
        $id = intval($row['id']??0);
        $detailRow = [];
        $saveData = [
            'card_book_id' => $data['card_book_id']??(!empty($detailRow)?$detailRow['card_book_id']:0),
            'card_id' => $data['card_id']??(!empty($detailRow)?$detailRow['card_id']:0),
            'reward_detail_id' => $data['reward_detail_id']??(!empty($detailRow)?$detailRow['reward_detail_id']:0),
            'state' => $data['state']??(!empty($detailRow)?$detailRow['state']:0),
            'sort' => $data['sort']??(!empty($detailRow)?$detailRow['sort']:0),
        ];
    	if(!empty($row)){
            $bol = $this->update($saveData, "id=?", [$id]);
            if($bol === false){

                throw new Exception("修改数据失败");
            }
        }else{
            if(!empty($id)){//没有复合主键，只能根据id拿
                $saveData['id'] = $data['id'];
            }
            $id = $this->insert($saveData);
            if(!$id){
                throw new Exception("插入数据失败");
            }
        }
    }
}
