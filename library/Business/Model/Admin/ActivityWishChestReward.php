<?php

/**
 * 许愿宝匣
 */
class Model_Admin_ActivityWishChestReward extends Dao_Static_ActivityWishChestReward {
    /**
     * [validData 数据校验]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/3/21   17:45
     */
    public function validData($data, &$row){
        $row = $this->find('id=?', [$data['id']??0]);
        $errorMeg = M('Admin_Validate')->validData(['reward'=>$data['reward_detail_id']??0]);
        if(!empty($errorMeg)){
            E(-500,$errorMeg);
        }
    }
    /**
     * [saveData 保存活动明细数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @return   [type]             [description]
     */
    public function saveData($data, $detailRow){
        $saveData = [
            'activity_id' => $data['activity_id']??(!empty($detailRow)?$detailRow['activity_id']:0),
            'category_id' => $data['category_id']??(!empty($detailRow)?$detailRow['category_id']:0),
            'type' => $data['type']??(!empty($detailRow)?$detailRow['type']:0),
            'reward_detail_id' => $data['reward_detail_id']??(!empty($detailRow)?$detailRow['reward_detail_id']:0),
            'weight' => $data['weight']??(!empty($detailRow)?$detailRow['weight']:0),
            'bingo' => $data['bingo']??(!empty($detailRow)?$detailRow['bingo']:0),
            'sort' => $data['sort']??(!empty($detailRow)?$detailRow['sort']:0),
            'state' => $data['state']??(!empty($detailRow)?$detailRow['state']:0),
        ];
       
    	if(!empty($detailRow)){
            $bol = $this->update($saveData, "id=?", [$detailRow['id']]);
            if($bol === false){
                throw new Exception("修改数据失败");
            }
        }else{
            $id = $this->insert($saveData);
            if(!$id){
                throw new Exception("修改数据失败");
            }
        }
    }
}
