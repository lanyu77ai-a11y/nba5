<?php

/**
 * 转盘明细
 */
class Model_Admin_WheelDetail extends Dao_Static_WheelDetail {
    //id从这里自增
    private $maxId = 1000001;
    /**
     * [validData 数据校验]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/3/21   17:45
     */
    public function validData($data){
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
    public function saveData($data){
        $detail = Dao('Static_WheelDetail');
        $detailRow = $detail->find('wheel_id=? and detail_index=?', [$data['wheel_id'], $data['detail_index']]);
        $saveData = [
            'wheel_id' => $data['wheel_id']??(!empty($detailRow)?$detailRow['wheel_id']:0),
            'detail_index' => $data['detail_index']??(!empty($detailRow)?$detailRow['detail_index']:''),
            'title' => $data['title']??(!empty($detailRow)?$detailRow['title']:''),
            'reward_detail_id' => $data['reward_detail_id']??(!empty($detailRow)?$detailRow['reward_detail_id']:0),
            'is_none' => $data['is_none']??(!empty($detailRow)?$detailRow['is_none']:0),
            'type' => $data['type']??(!empty($detailRow)?$detailRow['type']:0),
            'weight' => $data['weight']??(!empty($detailRow)?$detailRow['weight']:0),
            'is_reward_show' => $data['is_reward_show']??(!empty($detailRow)?$detailRow['is_reward_show']:0),
            'circle' => $data['circle']??(!empty($detailRow)?$detailRow['circle']:0),
            'circle_limit' => $data['circle_limit']??(!empty($detailRow)?$detailRow['circle_limit']:0),
            'image' => $data['image']??(!empty($detailRow)?$detailRow['image']:''),
            'description' => $data['description']??(!empty($detailRow)?$detailRow['description']:''),
            'sort' => $data['sort']??(!empty($detailRow)?$detailRow['sort']:0),
            'add_weight' => $data['add_weight']??(!empty($detailRow)?$detailRow['add_weight']:0),
            'valid_time' => $data['valid_time']??(!empty($detailRow)?$detailRow['valid_time']:0),
        ];
       
    	if(!empty($detailRow)){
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
    }
}
