<?php

/**
 * 盲盒次数奖励
 */
class Model_Admin_BlindBoxReward extends Dao_Static_ActivityBlindBoxReward {
    /**
     * [validData 数据校验]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/3/21   17:45
     */
    public function validData($data, &$row){
        $row = $this->find('box_id=? and detail_index=?', [$data['box_id'], $data['detail_index']]);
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
            'box_id' => $data['box_id']??(!empty($detailRow)?$detailRow['box_id']:0),
            'detail_index' => $data['detail_index']??(!empty($detailRow)?$detailRow['detail_index']:0),
            'type' => $data['type']??(!empty($detailRow)?$detailRow['type']:0),
            'title' => $data['title']??(!empty($detailRow)?$detailRow['title']:''),
            'reward_detail_id' => $data['reward_detail_id']??(!empty($detailRow)?$detailRow['reward_detail_id']:0),
            'num' => $data['num']??(!empty($detailRow)?$detailRow['num']:9999),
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
